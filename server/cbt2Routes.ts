import type express from 'express';
import fs from 'fs';
import path from 'path';
import bcrypt from 'bcryptjs';
import type {
  CbtDurasiSiswa,
  CbtSoalSiswa,
  Cbt2Database,
  JabatanGuru,
  MasterGuru,
  MasterKelas,
  MasterMapel,
  MasterSiswa,
  RoleName,
  UserAccount as Cbt2UserAccount,
  UserGroup,
  UserProfile,
} from '../src/cbt2/types/cbt2.ts';
import type {
  AcademicSemester,
  AcademicYearPeriod,
  ClassRoom,
  DeletedArchiveItem,
  HomeroomTeacher,
  LoginAppearanceSettings,
  StsReportSettings,
  Student,
  SubjectItem,
  UserAccount as MainUserAccount,
} from '../src/types.ts';
import { resolveKopLines } from '../src/utils/kopDefaults.ts';
import {
  buildAuthSession,
  createSession,
  deleteSession,
  generateSqlBackup,
  getDb,
  getSessionMeta,
  nextId,
  nowTimestamp,
  recalculateExamScore,
  replaceDb,
  resetDb,
  saveDb,
} from './cbt2Store.ts';
import { parseDocumentToQuestions, type ParsedDocQuestion } from './cbt2DocxImport.ts';

export interface Cbt2SchoolMasterSnapshot {
  classes: ClassRoom[];
  students: Student[];
  users?: MainUserAccount[];
  homeroomTeachers?: HomeroomTeacher[];
  subjectItems?: SubjectItem[];
  subjects?: string[];
  academicYears?: AcademicYearPeriod[];
  activeAcademicYear?: string;
  activeSemester?: AcademicSemester;
  stsSettings?: StsReportSettings;
  loginSettings?: LoginAppearanceSettings;
}

let masterProvider: (() => Cbt2SchoolMasterSnapshot) | null = null;
let archiveCallback: ((input: Omit<DeletedArchiveItem, 'id' | 'deletedAt'>) => void) | null = null;

function parseGradeLevelNum(raw: string | undefined): number {
  const s = String(raw || '').toUpperCase();
  if (/\bXII\b/.test(s) || /\b12\b/.test(s)) return 12;
  if (/\bXI\b/.test(s) || /\b11\b/.test(s)) return 11;
  if (/\bX\b/.test(s) || /\b10\b/.test(s)) return 10;
  if (/\bIX\b/.test(s) || /\b9\b/.test(s)) return 9;
  if (/\bVIII\b/.test(s) || /\b8\b/.test(s)) return 8;
  if (/\bVII\b/.test(s) || /\b7\b/.test(s)) return 7;
  const m = s.match(/\d+/);
  return m ? Number(m[0]) : 10;
}

function normalizeUsername(raw: string, fallback: string): string {
  const cleaned = String(raw || '')
    .trim()
    .toLowerCase()
    .replace(/[^a-z0-9._-]+/g, '');
  return cleaned || fallback;
}

function splitNameParts(fullName: string): { first: string; last: string } {
  const trimmed = String(fullName || '').trim() || 'User';
  const parts = trimmed.split(/\s+/);
  if (parts.length === 1) return { first: parts[0], last: '' };
  return { first: parts[0], last: parts.slice(1).join(' ') };
}

function ensureGroupIds(db: Cbt2Database) {
  const adminGroup = db.groups.find((g) => g.name === 'admin')?.id ?? 1;
  const guruGroup = db.groups.find((g) => g.name === 'guru')?.id ?? 2;
  const siswaGroup = db.groups.find((g) => g.name === 'siswa')?.id ?? 3;
  return { adminGroup, guruGroup, siswaGroup };
}

function syncFromSchoolMaster(
  forceSave = false
): { kelas: number; siswa: number; guru: number; mapel: number; users: number } {
  const db = getDb();
  if (!masterProvider) {
    return {
      kelas: db.master_kelas.length,
      siswa: db.master_siswa.length,
      guru: db.master_guru.length,
      mapel: db.master_mapel.length,
      users: db.users.length,
    };
  }
  const master = masterProvider();
  const mainClasses = Array.isArray(master.classes) ? master.classes : [];
  const mainStudents = (Array.isArray(master.students) ? master.students : []).filter(
    (s) => !s.status || s.status === 'Aktif'
  );
  const mainUsers = Array.isArray(master.users) ? master.users : [];
  const mainTeachers = (Array.isArray(master.homeroomTeachers) ? master.homeroomTeachers : []).filter(
    (t) => !t.status || t.status === 'Aktif'
  );
  const rawSubjectItems = (Array.isArray(master.subjectItems) ? master.subjectItems : []).filter(
    (s) => !s.status || s.status === 'Aktif'
  );
  const mainSubjects: Array<{ name: string; code?: string; group?: string }> =
    rawSubjectItems.length > 0
      ? rawSubjectItems
      : (Array.isArray(master.subjects) ? master.subjects : [])
          .map((name, idx) => ({
            name: String(name || '').trim(),
            code: `MP-${String(idx + 1).padStart(2, '0')}`,
            group: 'Umum',
          }))
          .filter((s) => s.name !== '');

  if (
    mainClasses.length === 0 &&
    mainStudents.length === 0 &&
    mainUsers.length === 0 &&
    mainTeachers.length === 0 &&
    mainSubjects.length === 0
  ) {
    return {
      kelas: db.master_kelas.length,
      siswa: db.master_siswa.length,
      guru: db.master_guru.length,
      mapel: db.master_mapel.length,
      users: db.users.length,
    };
  }

  const prevTpSig = JSON.stringify(db.master_tp);
  const prevSmtSig = JSON.stringify(db.master_smt);
  const prevActiveTp = db.master_tp.find((t) => t.active === 1)?.id_tp ?? 3;

  // 0. Sync master_tp & master_smt from main app academic years & active semester
  const mainAcademicYears = Array.isArray(master.academicYears) ? master.academicYears : [];
  const mainActivePeriod = mainAcademicYears.find((p) => p.isActive);
  const targetYear = String(
    master.activeAcademicYear || mainActivePeriod?.year || ''
  ).trim();
  const targetSemester: AcademicSemester | '' =
    master.activeSemester === 'Genap' || master.activeSemester === 'Ganjil'
      ? master.activeSemester
      : mainActivePeriod?.semester === 'Genap' || mainActivePeriod?.semester === 'Ganjil'
      ? mainActivePeriod.semester
      : '';

  const nextMasterTp = db.master_tp.map((t) => ({ ...t }));
  const tpByYear = new Map<string, number>();
  let maxTpId = 0;
  for (const t of nextMasterTp) {
    tpByYear.set(String(t.tahun || '').trim().toLowerCase(), t.id_tp);
    if (t.id_tp > maxTpId) maxTpId = t.id_tp;
  }

  const allYearNames = Array.from(
    new Set(
      [
        ...mainAcademicYears.map((p) => String(p.year || '').trim()),
        targetYear,
      ].filter(Boolean)
    )
  );
  for (const yr of allYearNames) {
    const key = yr.toLowerCase();
    if (!tpByYear.has(key)) {
      maxTpId += 1;
      nextMasterTp.push({ id_tp: maxTpId, tahun: yr, active: 0 });
      tpByYear.set(key, maxTpId);
    }
  }

  if (targetYear) {
    const activeYearKey = targetYear.toLowerCase();
    for (const t of nextMasterTp) {
      t.active = String(t.tahun || '').trim().toLowerCase() === activeYearKey ? 1 : 0;
    }
  }

  const nextMasterSmt = db.master_smt.map((s) => ({ ...s }));
  if (targetSemester) {
    for (const s of nextMasterSmt) {
      const smtName = String(s.smt || '').trim().toLowerCase();
      const isMatch =
        targetSemester === 'Genap'
          ? smtName.includes('genap') || s.id_smt === 2
          : smtName.includes('ganjil') || s.id_smt === 1;
      s.active = isMatch ? 1 : 0;
    }
  }

  const activeTp = nextMasterTp.find((t) => t.active === 1)?.id_tp ?? prevActiveTp;
  const activeSmt = nextMasterSmt.find((s) => s.active === 1)?.id_smt ?? 1;
  const defaultRuangId = db.cbt_ruang[0]?.id_ruang ?? 1;
  const defaultSesiId = db.cbt_sesi[0]?.id_sesi ?? 1;
  const { adminGroup, guruGroup, siswaGroup } = ensureGroupIds(db);

  // Snapshot signatures for change detection
  const prevKelasSig = JSON.stringify(db.master_kelas.map((k) => [k.id_kelas, k.nama_kelas, k.guru_id, k.jumlah_siswa]));
  const prevSiswaSig = JSON.stringify(db.master_siswa.map((s) => [s.id_siswa, s.nis, s.nama, s.username]));
  const prevSesiSig = JSON.stringify(db.cbt_sesi_siswa);
  const prevGuruSig = JSON.stringify(db.master_guru.map((g) => [g.id_guru, g.id_user, g.nip, g.nama_guru, g.username]));
  const prevMapelSig = JSON.stringify(db.master_mapel.map((m) => [m.id_mapel, m.kode, m.nama_mapel, m.status]));
  const prevUserSig = JSON.stringify(db.users.map((u) => [u.id, u.username, u.first_name, u.last_name, u.active]));
  const prevUgSig = JSON.stringify(db.users_groups.map((ug) => [ug.user_id, ug.group_id]));
  const prevJabatanSig = JSON.stringify(db.jabatan_guru);
  const prevNomorSig = JSON.stringify(db.cbt_nomor_peserta);

  // 1. Strictly sync master_mapel with main app subjects (preserve existing IDs & remap removed references)
  const existingMapelByName = new Map<string, MasterMapel>();
  const existingMapelByKode = new Map<string, MasterMapel>();
  const oldMapelById = new Map<number, MasterMapel>();
  let maxMapelId = 0;
  for (const mm of db.master_mapel) {
    oldMapelById.set(mm.id_mapel, mm);
    const nameKey = String(mm.nama_mapel || '').trim().toLowerCase();
    const kodeKey = String(mm.kode || '').trim().toLowerCase();
    if (nameKey) existingMapelByName.set(nameKey, mm);
    if (kodeKey) existingMapelByKode.set(kodeKey, mm);
    if (mm.id_mapel > maxMapelId) maxMapelId = mm.id_mapel;
  }

  const usedMapelIds = new Set<number>();
  const nextMasterMapel: MasterMapel[] = [];
  if (mainSubjects.length > 0) {
    mainSubjects.forEach((sub, idx) => {
      const nameKey = String(sub.name || '').trim().toLowerCase();
      const kodeKey = String(sub.code || '').trim().toLowerCase();
      if (!nameKey) return;
      const existing =
        existingMapelByName.get(nameKey) ||
        (kodeKey ? existingMapelByKode.get(kodeKey) : undefined);
      let idMapel = existing && !usedMapelIds.has(existing.id_mapel) ? existing.id_mapel : 0;
      if (!idMapel) {
        maxMapelId += 1;
        idMapel = maxMapelId;
      }
      usedMapelIds.add(idMapel);
      const kelompok =
        existing?.kelompok ||
        (sub.group?.includes('Bahasa') ? 'A' : sub.group?.includes('MIPA') ? 'B' : 'A');
      nextMasterMapel.push({
        id_mapel: idMapel,
        nama_mapel: sub.name.trim(),
        kode: sub.code?.trim() || existing?.kode || sub.name.trim().slice(0, 6).toUpperCase(),
        kelompok,
        bobot_p: existing?.bobot_p ?? 60,
        bobot_k: existing?.bobot_k ?? 40,
        jenjang: existing?.jenjang ?? 0,
        urutan: idx + 1,
        status: 1,
        deletable: 1,
        urutan_tampil: idx + 1,
      });
    });
  } else {
    nextMasterMapel.push(...db.master_mapel);
  }

  const mapelByName = new Map<string, MasterMapel>();
  const validMapelIds = new Set<number>();
  for (const mm of nextMasterMapel) {
    validMapelIds.add(mm.id_mapel);
    mapelByName.set(String(mm.nama_mapel || '').trim().toLowerCase(), mm);
  }

  const resolveMappedMapelId = (oldId: number): number => {
    if (validMapelIds.has(oldId)) return oldId;
    if (nextMasterMapel.length === 0) return oldId;
    const oldObj = oldMapelById.get(oldId);
    if (oldObj) {
      const oldKodePrefix = String(oldObj.kode || '').trim().toLowerCase().split('-')[0];
      const byPrefix = nextMasterMapel.find((nm) => {
        const nk = String(nm.kode || '').trim().toLowerCase();
        return oldKodePrefix !== '' && (nk === oldKodePrefix || nk.startsWith(oldKodePrefix + '-') || nk.startsWith(oldKodePrefix));
      });
      if (byPrefix) return byPrefix.id_mapel;
      const oldNameLower = String(oldObj.nama_mapel || '').trim().toLowerCase();
      const byNamePart = nextMasterMapel.find((nm) => {
        const nn = String(nm.nama_mapel || '').trim().toLowerCase();
        return nn.includes(oldNameLower) || oldNameLower.includes(nn);
      });
      if (byNamePart) return byNamePart.id_mapel;
    }
    return nextMasterMapel[0].id_mapel;
  };

  // 2. Sync master_kelas (preserve existing id_kelas when names match)
  const existingKelasByName = new Map<string, MasterKelas>();
  let maxKelasId = 0;
  for (const mk of db.master_kelas) {
    existingKelasByName.set(String(mk.nama_kelas || '').trim().toLowerCase(), mk);
    if (mk.id_kelas > maxKelasId) maxKelasId = mk.id_kelas;
  }

  const classIdMap = new Map<string, number>();
  const usedKelasIds = new Set<number>();
  const nextMasterKelas: MasterKelas[] = mainClasses.map((c) => {
    const key = String(c.name || '').trim().toLowerCase();
    const existing = existingKelasByName.get(key);
    let numericId = existing && !usedKelasIds.has(existing.id_kelas) ? existing.id_kelas : 0;
    if (!numericId) {
      maxKelasId += 1;
      numericId = maxKelasId;
    }
    usedKelasIds.add(numericId);
    classIdMap.set(c.id, numericId);
    const levelId = parseGradeLevelNum(c.gradeLevel || c.name);
    return {
      id_kelas: numericId,
      id_tp: activeTp,
      id_smt: activeSmt,
      nama_kelas: c.name,
      kode_kelas: c.name.replace(/\s+/g, '-').toUpperCase().slice(0, 12),
      jurusan_id: existing?.jurusan_id ?? 0,
      level_id: levelId,
      guru_id: existing?.guru_id ?? 1,
      siswa_id: existing?.siswa_id ?? null,
      jumlah_siswa: [],
      set_siswa: '1',
    };
  });

  // Helper to upsert users, users_groups, users_profile while preserving IDs and password_hash
  const existingUsersByUsername = new Map<string, Cbt2UserAccount>();
  let maxUserId = 0;
  for (const u of db.users) {
    existingUsersByUsername.set(String(u.username || '').trim().toLowerCase(), u);
    if (u.id > maxUserId) maxUserId = u.id;
  }
  const existingUgByUserId = new Map<number, UserGroup>();
  let maxUgId = 0;
  for (const ug of db.users_groups) {
    existingUgByUserId.set(ug.user_id, ug);
    if (ug.id > maxUgId) maxUgId = ug.id;
  }
  const existingProfileByUserId = new Map<number, UserProfile>();
  for (const pf of db.users_profile) {
    existingProfileByUserId.set(pf.id_user, pf);
  }

  const nextUsersById = new Map<number, Cbt2UserAccount>(db.users.map((u) => [u.id, { ...u }]));
  const nextUgByUserId = new Map<number, UserGroup>(existingUgByUserId);
  const nextProfileByUserId = new Map<number, UserProfile>(existingProfileByUserId);
  const nowSec = Math.floor(Date.now() / 1000);

  const upsertSyncedUser = (opts: {
    username: string;
    fullName: string;
    role: RoleName;
    email?: string;
    phone?: string;
    jabatanLabel?: string;
    foto?: string;
    rawPassword?: string;
  }): Cbt2UserAccount => {
    const uname = normalizeUsername(opts.username, `${opts.role}${maxUserId + 1}`);
    const existing = existingUsersByUsername.get(uname);
    const { first, last } = splitNameParts(opts.fullName);
    const groupId = opts.role === 'admin' ? adminGroup : opts.role === 'guru' ? guruGroup : siswaGroup;
    const levelAccess = opts.role === 'admin' ? 1 : opts.role === 'guru' ? 2 : 3;

    let account: Cbt2UserAccount;
    if (existing) {
      let nextHash = existing.password_hash;
      // Avoid rehashing on every request; only hash when no hash exists yet
      if (!nextHash && opts.rawPassword && opts.rawPassword.trim()) {
        nextHash = bcrypt.hashSync(opts.rawPassword.trim(), 8);
      }
      account = {
        ...nextUsersById.get(existing.id)!,
        username: existing.username,
        first_name: first,
        last_name: last,
        email: opts.email || existing.email || `${uname}@sekolah.sch.id`,
        phone: opts.phone || existing.phone || '',
        active: 1,
        password_hash: nextHash,
      };
      nextUsersById.set(existing.id, account);
    } else {
      maxUserId += 1;
      const hash =
        opts.rawPassword && opts.rawPassword.trim()
          ? bcrypt.hashSync(opts.rawPassword.trim(), 8)
          : '';
      account = {
        id: maxUserId,
        username: uname,
        email: opts.email || `${uname}@sekolah.sch.id`,
        password_hash: hash,
        first_name: first,
        last_name: last,
        company: 'synced-main',
        phone: opts.phone || '',
        active: 1,
        created_on: nowSec,
        last_login: null,
      };
      nextUsersById.set(account.id, account);
      existingUsersByUsername.set(uname, account);
    }

    const prevUg = nextUgByUserId.get(account.id);
    if (prevUg) {
      nextUgByUserId.set(account.id, { ...prevUg, group_id: groupId });
    } else {
      maxUgId += 1;
      nextUgByUserId.set(account.id, { id: maxUgId, user_id: account.id, group_id: groupId });
    }

    const prevProfile = nextProfileByUserId.get(account.id);
    nextProfileByUserId.set(account.id, {
      id_user: account.id,
      nama_lengkap: opts.fullName,
      jabatan:
        opts.jabatanLabel ||
        prevProfile?.jabatan ||
        (opts.role === 'admin' ? 'Administrator' : opts.role === 'guru' ? 'Guru' : 'Siswa'),
      level_access: levelAccess,
      foto:
        prevProfile?.foto ||
        opts.foto ||
        (opts.role === 'siswa' ? '/cbt2/img/siswa.png' : '/cbt2/img/guru.png'),
    });

    return account;
  };

  // 3. Sync Admin accounts from main app
  const mainAdminUsers = mainUsers.filter((u) => u.role === 'admin');
  for (const au of mainAdminUsers) {
    upsertSyncedUser({
      username: au.username,
      fullName: au.name,
      role: 'admin',
      jabatanLabel: 'Administrator',
      rawPassword: au.password,
    });
  }

  // 4. Sync Guru accounts from main app users (role='guru') and homeroomTeachers
  const existingGuruByNip = new Map<string, MasterGuru>();
  const existingGuruByName = new Map<string, MasterGuru>();
  const existingGuruByUsername = new Map<string, MasterGuru>();
  let maxGuruId = 0;
  for (const g of db.master_guru) {
    const nipKey = String(g.nip || '').trim().toLowerCase();
    const nameKey = String(g.nama_guru || '').trim().toLowerCase();
    const unameKey = String(g.username || '').trim().toLowerCase();
    if (nipKey) existingGuruByNip.set(nipKey, g);
    if (nameKey) existingGuruByName.set(nameKey, g);
    if (unameKey) existingGuruByUsername.set(unameKey, g);
    if (g.id_guru > maxGuruId) maxGuruId = g.id_guru;
  }

  const nextMasterGuru: MasterGuru[] = [];
  const usedGuruIds = new Set<number>();
  const usedGuruUsernames = new Set<string>();
  const guruByName = new Map<string, MasterGuru>();
  const nextJabatanActiveTp: JabatanGuru[] = [];

  const mainGuruUsers = mainUsers.filter((u) => u.role === 'guru');
  const findGuruUserMatch = (teacherName: string, teacherEmail?: string): MainUserAccount | undefined => {
    const nKey = String(teacherName || '').trim().toLowerCase();
    const eKey = String(teacherEmail || '').trim().toLowerCase();
    return mainGuruUsers.find(
      (u) =>
        String(u.name || '').trim().toLowerCase() === nKey ||
        (eKey && eKey.startsWith(String(u.username || '').trim().toLowerCase()))
    );
  };

  const classByHomeroomName = new Map<string, string>();
  for (const mc of mainClasses) {
    const htName = String(mc.homeroomTeacher || '').trim().toLowerCase();
    if (htName && !classByHomeroomName.has(htName)) {
      classByHomeroomName.set(htName, mc.id);
    }
  }

  const registerGuruRecord = (opts: {
    name: string;
    nip?: string;
    email?: string;
    phone?: string;
    subjectSpecialty?: string;
    classId?: string;
    fromHomeroomMenu?: boolean;
    mainUser?: MainUserAccount;
  }) => {
    const nipKey = String(opts.nip || '').trim().toLowerCase();
    const nameKey = String(opts.name || '').trim().toLowerCase();
    const mainUnameKey = opts.mainUser ? normalizeUsername(opts.mainUser.username, '') : '';
    const existing =
      (mainUnameKey && existingGuruByUsername.get(mainUnameKey)) ||
      (nipKey && existingGuruByNip.get(nipKey)) ||
      existingGuruByName.get(nameKey);

    let numericId = existing && !usedGuruIds.has(existing.id_guru) ? existing.id_guru : 0;
    if (!numericId) {
      maxGuruId += 1;
      numericId = maxGuruId;
    }
    usedGuruIds.add(numericId);

    const fallbackUname = `guru${numericId}`;
    const desiredUname = opts.mainUser
      ? normalizeUsername(opts.mainUser.username, fallbackUname)
      : existing?.username
      ? normalizeUsername(existing.username, fallbackUname)
      : fallbackUname;
    const username = usedGuruUsernames.has(desiredUname) ? fallbackUname : desiredUname;
    usedGuruUsernames.add(username);

    const resolvedMainClassId = opts.classId || classByHomeroomName.get(nameKey) || '';
    const mappedKelasId = resolvedMainClassId ? classIdMap.get(resolvedMainClassId) ?? 0 : 0;
    const isWali = Boolean(opts.fromHomeroomMenu) || mappedKelasId > 0;
    const userAcct = upsertSyncedUser({
      username,
      fullName: opts.name,
      role: 'guru',
      email: opts.email,
      phone: opts.phone,
      jabatanLabel: isWali ? 'Wali Kelas' : 'Guru Mata Pelajaran',
      rawPassword: opts.mainUser?.password,
    });

    const prevTugas = String(existing?.tgs_tambahan || '').trim();
    const nextTugas = isWali
      ? 'Wali Kelas'
      : prevTugas.toLowerCase() === 'wali kelas'
        ? ''
        : prevTugas;

    const guruRec: MasterGuru = {
      id_guru: numericId,
      id_user: userAcct.id,
      nip: opts.nip || existing?.nip || '',
      nama_guru: opts.name,
      email: opts.email || existing?.email || userAcct.email,
      kode_guru: existing?.kode_guru || `G${String(numericId).padStart(2, '0')}`,
      username: userAcct.username,
      password: '',
      no_ktp: existing?.no_ktp || '',
      tempat_lahir: existing?.tempat_lahir || '',
      tgl_lahir: existing?.tgl_lahir || '',
      jenis_kelamin: existing?.jenis_kelamin || 'L',
      agama: existing?.agama || '',
      no_hp: opts.phone || existing?.no_hp || '',
      alamat_jalan: existing?.alamat_jalan || '',
      rt_rw: existing?.rt_rw || '',
      dusun: existing?.dusun || '',
      kelurahan: existing?.kelurahan || '',
      kecamatan: existing?.kecamatan || '',
      kabupaten: existing?.kabupaten || '',
      provinsi: existing?.provinsi || '',
      kode_pos: existing?.kode_pos ?? null,
      kewarganegaraan: existing?.kewarganegaraan || 'WNI',
      nuptk: existing?.nuptk || '',
      jenis_ptk: existing?.jenis_ptk || 'Guru Mapel',
      tgs_tambahan: nextTugas,
      status_pegawai: existing?.status_pegawai || 'GTY',
      status_aktif: 'Aktif',
      status_nikah: existing?.status_nikah || '',
      tmt: existing?.tmt || '',
      keahlian_isyarat: existing?.keahlian_isyarat || '',
      npwp: existing?.npwp || '',
      foto: existing?.foto || '/cbt2/img/guru.png',
    };
    nextMasterGuru.push(guruRec);
    guruByName.set(nameKey, guruRec);

    // Build jabatan_guru for active TP/SMT
    const specKey = String(opts.subjectSpecialty || '').trim().toLowerCase();
    const matchedMapel =
      (specKey && mapelByName.get(specKey)) ||
      nextMasterMapel.find((m) => m.status === 1);
    const kelasList =
      mappedKelasId > 0
        ? [mappedKelasId]
        : nextMasterKelas.map((k) => k.id_kelas);
    nextJabatanActiveTp.push({
      id_jabatan_guru: `${numericId}-${activeTp}-${activeSmt}`,
      id_guru: numericId,
      id_jabatan: isWali ? 4 : 5,
      id_kelas: mappedKelasId,
      mapel_kelas: matchedMapel
        ? [{ id_mapel: matchedMapel.id_mapel, nama_mapel: matchedMapel.nama_mapel, kelas_id: kelasList }]
        : [],
      ekstra_kelas: [],
      id_tp: activeTp,
      id_smt: activeSmt,
    });
  };

  const matchedMainGuruIds = new Set<string>();
  for (const t of mainTeachers) {
    const matchedUser = findGuruUserMatch(t.name, t.email);
    if (matchedUser) matchedMainGuruIds.add(matchedUser.id);
    registerGuruRecord({
      name: t.name,
      nip: t.nip,
      email: t.email,
      phone: t.phone,
      subjectSpecialty: t.subjectSpecialty,
      classId: t.classId,
      fromHomeroomMenu: true,
      mainUser: matchedUser,
    });
  }
  for (const gu of mainGuruUsers) {
    if (matchedMainGuruIds.has(gu.id)) continue;
    registerGuruRecord({
      name: gu.name,
      mainUser: gu,
    });
  }

  // Link master_kelas[i].guru_id to matching homeroom teacher
  for (const mk of nextMasterKelas) {
    const mainCls = mainClasses.find((c) => classIdMap.get(c.id) === mk.id_kelas);
    if (mainCls?.homeroomTeacher) {
      const matchedGuru = guruByName.get(mainCls.homeroomTeacher.trim().toLowerCase());
      if (matchedGuru) {
        mk.guru_id = matchedGuru.id_guru;
      }
    }
  }

  // 5. Sync Siswa accounts & master_siswa (prefer mainUsers studentId mapping)
  const mainSiswaUserByStudentId = new Map<string, MainUserAccount>();
  for (const su of mainUsers) {
    if (su.role === 'siswa' && su.studentId) {
      mainSiswaUserByStudentId.set(su.studentId, su);
    }
  }

  const existingByNis = new Map<string, MasterSiswa>();
  const existingByName = new Map<string, MasterSiswa>();
  let maxSiswaId = 0;
  for (const ms of db.master_siswa) {
    const nisKey = String(ms.nis || '').trim().toLowerCase();
    const nameKey = String(ms.nama || '').trim().toLowerCase();
    if (nisKey) existingByNis.set(nisKey, ms);
    if (nameKey) existingByName.set(nameKey, ms);
    if (ms.id_siswa > maxSiswaId) maxSiswaId = ms.id_siswa;
  }

  const usedSiswaIds = new Set<number>();
  const nextMasterSiswa: MasterSiswa[] = [];
  const nextKelasSiswaForActiveTp: Cbt2Database['kelas_siswa'] = [];
  const studentsByKelasId = new Map<number, number[]>();

  let nextKelasSiswaId =
    db.kelas_siswa.reduce((max, item) => Math.max(max, Number(item.id_kelas_siswa || 0)), 0) + 1;

  for (const stu of mainStudents) {
    const nisKey = String(stu.nis || '').trim().toLowerCase();
    const nameKey = String(stu.name || '').trim().toLowerCase();
    const existing = (nisKey && existingByNis.get(nisKey)) || existingByName.get(nameKey);
    let numericId = existing && !usedSiswaIds.has(existing.id_siswa) ? existing.id_siswa : 0;
    if (!numericId) {
      maxSiswaId += 1;
      numericId = maxSiswaId;
    }
    usedSiswaIds.add(numericId);

    const kelasId = classIdMap.get(stu.classId) ?? nextMasterKelas[0]?.id_kelas ?? 1;
    const gender: 'L' | 'P' = stu.gender === 'P' ? 'P' : 'L';
    const kelasObj = nextMasterKelas.find((k) => k.id_kelas === kelasId);
    const linkedMainUser = mainSiswaUserByStudentId.get(stu.id);
    const desiredSiswaUsername = linkedMainUser
      ? normalizeUsername(linkedMainUser.username, `siswa${stu.nis || numericId}`)
      : existing?.username || `siswa${stu.nis || numericId}`;
    const foto = existing?.foto || (gender === 'P' ? '/cbt2/img/siswa-p.png' : '/cbt2/img/siswa-l.png');

    const siswaUserAcct = upsertSyncedUser({
      username: desiredSiswaUsername,
      fullName: stu.name,
      role: 'siswa',
      phone: stu.parentPhone,
      jabatanLabel: `Siswa ${kelasObj?.nama_kelas || ''}`.trim(),
      foto,
      rawPassword: linkedMainUser?.password,
    });

    nextMasterSiswa.push({
      id_siswa: numericId,
      nisn: stu.nisn || existing?.nisn || '',
      nis: stu.nis || existing?.nis || String(numericId),
      nama: stu.name,
      jenis_kelamin: gender,
      username: siswaUserAcct.username,
      password: '',
      kelas_awal: kelasObj?.level_id ?? existing?.kelas_awal ?? 10,
      tahun_masuk: existing?.tahun_masuk || String(new Date().getFullYear()),
      sekolah_asal: existing?.sekolah_asal || '',
      tempat_lahir: existing?.tempat_lahir || '',
      tanggal_lahir: existing?.tanggal_lahir || '',
      agama: existing?.agama || '',
      hp: stu.parentPhone || existing?.hp || '',
      email: existing?.email || '',
      foto,
      anak_ke: existing?.anak_ke ?? null,
      status_keluarga: existing?.status_keluarga || '1',
      alamat: existing?.alamat || '',
      rt: existing?.rt || '',
      rw: existing?.rw || '',
      kelurahan: existing?.kelurahan || '',
      kecamatan: existing?.kecamatan || '',
      kabupaten: existing?.kabupaten || '',
      provinsi: existing?.provinsi || '',
      kode_pos: existing?.kode_pos ?? 0,
      nama_ayah: existing?.nama_ayah || '',
      tgl_lahir_ayah: existing?.tgl_lahir_ayah || '',
      pendidikan_ayah: existing?.pendidikan_ayah || '',
      pekerjaan_ayah: existing?.pekerjaan_ayah || '',
      nohp_ayah: existing?.nohp_ayah || '',
      alamat_ayah: existing?.alamat_ayah || '',
      nama_ibu: existing?.nama_ibu || '',
      tgl_lahir_ibu: existing?.tgl_lahir_ibu || '',
      pendidikan_ibu: existing?.pendidikan_ibu || '',
      pekerjaan_ibu: existing?.pekerjaan_ibu || '',
      nohp_ibu: existing?.nohp_ibu || '',
      alamat_ibu: existing?.alamat_ibu || '',
      nama_wali: existing?.nama_wali || '',
      tgl_lahir_wali: existing?.tgl_lahir_wali || '',
      pendidikan_wali: existing?.pendidikan_wali || '',
      pekerjaan_wali: existing?.pekerjaan_wali || '',
      nohp_wali: existing?.nohp_wali || '',
      alamat_wali: existing?.alamat_wali || '',
      nik: existing?.nik || '',
      warga_negara: existing?.warga_negara || 'WNI',
      uid: `uid-main-${stu.id}`,
      active: 1,
    });

    nextKelasSiswaForActiveTp.push({
      id_kelas_siswa: nextKelasSiswaId++,
      id_tp: activeTp,
      id_smt: activeSmt,
      id_siswa: numericId,
      id_kelas: kelasId,
    });

    const list = studentsByKelasId.get(kelasId) || [];
    list.push(numericId);
    studentsByKelasId.set(kelasId, list);
  }

  for (const mk of nextMasterKelas) {
    const list = studentsByKelasId.get(mk.id_kelas) || [];
    mk.jumlah_siswa = list;
    mk.siswa_id = list[0] ?? null;
  }

  // Keep existing nomor_peserta (carrying over from previous active TP when TP changes)
  const nextNomorPeserta = [...db.cbt_nomor_peserta];
  for (const ms of nextMasterSiswa) {
    const hasNum = nextNomorPeserta.some((n) => n.id_siswa === ms.id_siswa && n.id_tp === activeTp);
    if (!hasNum) {
      const prevTpNum =
        prevActiveTp !== activeTp
          ? nextNomorPeserta.find((n) => n.id_siswa === ms.id_siswa && n.id_tp === prevActiveTp)
          : undefined;
      const ks = nextKelasSiswaForActiveTp.find((k) => k.id_siswa === ms.id_siswa);
      const kelasCode = (nextMasterKelas.find((k) => k.id_kelas === ks?.id_kelas)?.kode_kelas || 'KLS')
        .replace(/[^A-Z0-9]/g, '')
        .slice(0, 4);
      nextNomorPeserta.push({
        id_nomor: nextId(nextNomorPeserta, 'id_nomor'),
        id_siswa: ms.id_siswa,
        id_tp: activeTp,
        id_smt: activeSmt,
        nomor_peserta:
          prevTpNum?.nomor_peserta ||
          `CBT-${activeTp}-${kelasCode}-${String(ms.id_siswa).padStart(3, '0')}`,
      });
    }
  }

  // Keep existing ruang/sesi assignments (carrying over from previous active TP when TP changes)
  const existingSesiBySiswa = new Map<number, { ruang_id: number; sesi_id: number }>();
  if (prevActiveTp !== activeTp) {
    for (const ss of db.cbt_sesi_siswa) {
      if (ss.tp_id === prevActiveTp) {
        existingSesiBySiswa.set(ss.siswa_id, { ruang_id: ss.ruang_id, sesi_id: ss.sesi_id });
      }
    }
  }
  for (const ss of db.cbt_sesi_siswa) {
    if (ss.tp_id === activeTp) {
      existingSesiBySiswa.set(ss.siswa_id, { ruang_id: ss.ruang_id, sesi_id: ss.sesi_id });
    }
  }
  const otherTpSesi = db.cbt_sesi_siswa.filter((ss) => ss.tp_id !== activeTp);
  const nextSesiActiveTp = nextMasterSiswa.map((ms) => {
    const prev = existingSesiBySiswa.get(ms.id_siswa);
    const ks = nextKelasSiswaForActiveTp.find((k) => k.id_siswa === ms.id_siswa);
    const validRuang =
      prev && db.cbt_ruang.some((r) => r.id_ruang === prev.ruang_id)
        ? prev.ruang_id
        : defaultRuangId;
    const validSesi =
      prev && db.cbt_sesi.some((se) => se.id_sesi === prev.sesi_id)
        ? prev.sesi_id
        : defaultSesiId;
    return {
      siswa_id: ms.id_siswa,
      kelas_id: ks?.id_kelas ?? nextMasterKelas[0]?.id_kelas ?? 1,
      ruang_id: validRuang,
      sesi_id: validSesi,
      tp_id: activeTp,
      smt_id: activeSmt,
    };
  });

  const nextSesiAll = [...otherTpSesi, ...nextSesiActiveTp];
  const nextUsersArr = Array.from(nextUsersById.values());
  const nextUgArr = Array.from(nextUgByUserId.values());
  const nextProfileArr = Array.from(nextProfileByUserId.values());
  const nextJabatanAll = [
    ...db.jabatan_guru.filter((j) => !(j.id_tp === activeTp && j.id_smt === activeSmt)),
    ...nextJabatanActiveTp,
  ];

  let changed =
    forceSave ||
    prevTpSig !== JSON.stringify(nextMasterTp) ||
    prevSmtSig !== JSON.stringify(nextMasterSmt) ||
    prevKelasSig !== JSON.stringify(nextMasterKelas.map((k) => [k.id_kelas, k.nama_kelas, k.guru_id, k.jumlah_siswa])) ||
    prevSiswaSig !== JSON.stringify(nextMasterSiswa.map((s) => [s.id_siswa, s.nis, s.nama, s.username])) ||
    prevSesiSig !== JSON.stringify(nextSesiAll) ||
    prevGuruSig !== JSON.stringify(nextMasterGuru.map((g) => [g.id_guru, g.id_user, g.nip, g.nama_guru, g.username])) ||
    prevMapelSig !== JSON.stringify(nextMasterMapel.map((m) => [m.id_mapel, m.kode, m.nama_mapel, m.status])) ||
    prevUserSig !== JSON.stringify(nextUsersArr.map((u) => [u.id, u.username, u.first_name, u.last_name, u.active])) ||
    prevUgSig !== JSON.stringify(nextUgArr.map((ug) => [ug.user_id, ug.group_id])) ||
    prevJabatanSig !== JSON.stringify(nextJabatanAll) ||
    prevNomorSig !== JSON.stringify(nextNomorPeserta);

  // Sync level_kelas with actual grade levels in master_kelas
  const levelNums = Array.from(
    new Set(nextMasterKelas.map((k) => Number(k.level_id)).filter((n) => Number.isFinite(n) && n > 0))
  ).sort((a, b) => a - b);
  const nextLevelKelas =
    levelNums.length > 0
      ? levelNums.map((lvl, idx) => ({ id_level: idx + 1, level: String(lvl) }))
      : db.level_kelas;

  // Keep bank_kelas synchronized if stale IDs no longer exist in nextMasterKelas
  const validKelasIdSet = new Set(nextMasterKelas.map((k) => k.id_kelas));
  for (const bank of db.cbt_bank_soal) {
    if (nextMasterMapel.length > 0 && !validMapelIds.has(bank.bank_mapel_id)) {
      bank.bank_mapel_id = resolveMappedMapelId(bank.bank_mapel_id);
      changed = true;
    }
    const currentIds = Array.isArray(bank.bank_kelas) ? bank.bank_kelas : [];
    const validIds = currentIds.filter((id) => validKelasIdSet.has(id));
    if (validIds.length === 0 && nextMasterKelas.length > 0) {
      const levelMatchIds = nextMasterKelas
        .filter((k) => String(k.level_id) === String(bank.bank_level).trim())
        .map((k) => k.id_kelas);
      bank.bank_kelas =
        levelMatchIds.length > 0 ? levelMatchIds : nextMasterKelas.map((k) => k.id_kelas);
      changed = true;
    } else if (validIds.length !== currentIds.length) {
      bank.bank_kelas = validIds;
      changed = true;
    }
  }

  // Remap dangling subject IDs in materi, jadwal materi, and rekap
  if (nextMasterMapel.length > 0) {
    for (const km of db.kelas_materi) {
      if (!validMapelIds.has(km.id_mapel)) {
        km.id_mapel = resolveMappedMapelId(km.id_mapel);
        changed = true;
      }
    }
    for (const kjm of db.kelas_jadwal_materi) {
      if (!validMapelIds.has(kjm.id_mapel)) {
        kjm.id_mapel = resolveMappedMapelId(kjm.id_mapel);
        changed = true;
      }
    }
    for (const rk of db.cbt_rekap) {
      if (!validMapelIds.has(rk.id_mapel)) {
        const nextIdVal = resolveMappedMapelId(rk.id_mapel);
        const mapped = nextMasterMapel.find((m) => m.id_mapel === nextIdVal);
        rk.id_mapel = nextIdVal;
        if (mapped) {
          rk.nama_mapel = mapped.nama_mapel;
          rk.kode = mapped.kode;
        }
        changed = true;
      }
    }
    for (const rkn of db.cbt_rekap_nilai) {
      if (!validMapelIds.has(rkn.id_mapel)) {
        rkn.id_mapel = resolveMappedMapelId(rkn.id_mapel);
        changed = true;
      }
    }
  }

  db.master_tp = nextMasterTp;
  db.master_smt = nextMasterSmt;
  db.master_mapel = nextMasterMapel;
  db.master_kelas = nextMasterKelas;
  db.level_kelas = nextLevelKelas;
  db.master_guru = nextMasterGuru.length > 0 ? nextMasterGuru : db.master_guru;
  db.jabatan_guru = nextJabatanAll;
  db.master_siswa = nextMasterSiswa;
  db.kelas_siswa = [
    ...db.kelas_siswa.filter((k) => !(k.id_tp === activeTp && k.id_smt === activeSmt)),
    ...nextKelasSiswaForActiveTp,
  ];
  db.cbt_nomor_peserta = nextNomorPeserta;
  db.cbt_sesi_siswa = nextSesiAll;
  db.users = nextUsersArr;
  db.users_groups = nextUgArr;
  db.users_profile = nextProfileArr;

  // Sync Kop Dokumen Ujian & school letterhead metadata from Cetak Rapor STS (stsSettings)
  if (master.stsSettings) {
    const sts = master.stsSettings;
    const kop = resolveKopLines(sts.kopLines);
    const h1 = String(kop.line1.text || kop.line2.text || 'PEMERINTAH KABUPATEN').trim();
    const h2 = String(kop.line2.text || sts.schoolName || kop.line3.text || db.setting.sekolah).trim();
    const h3 = String(kop.line3.text || sts.schoolName || db.setting.sekolah).trim();
    const h4Parts = [kop.line5.text || sts.schoolAddress || '', kop.line6.text || sts.city || ''].filter(Boolean);
    const h4 = h4Parts.join(' · ').trim();
    const nextLogoLeft = String(
      sts.logoLeft || master.loginSettings?.logoUrl || master.loginSettings?.websiteLogoUrl || db.setting.logo_kiri || ''
    ).trim();
    const nextLogoRight = String(sts.logoRight || db.setting.logo_kanan || '').trim();
    const nextSekolah = String(sts.schoolName || kop.line3.text || db.setting.sekolah).trim();
    const nextAlamat = String(sts.schoolAddress || kop.line5.text || db.setting.alamat).trim();
    const nextKota = String(sts.city || db.setting.kota).trim();
    const nextKepsek = String(sts.principalName || db.setting.kepsek).trim();
    const nextNip = String(sts.principalNip || db.setting.nip).trim();

    const prevKopSig = JSON.stringify([
      db.cbt_kop_kartu.header_1, db.cbt_kop_kartu.header_2, db.cbt_kop_kartu.header_3, db.cbt_kop_kartu.header_4,
      db.setting.sekolah, db.setting.alamat, db.setting.kota, db.setting.kepsek, db.setting.nip,
      db.setting.logo_kiri, db.setting.logo_kanan,
    ]);
    db.cbt_kop_kartu = { ...db.cbt_kop_kartu, header_1: h1, header_2: h2, header_3: h3, header_4: h4 };
    db.cbt_kop_absensi = { ...db.cbt_kop_absensi, header_1: h1, header_2: h2, header_3: h3, header_4: h4 };
    db.cbt_kop_berita = { ...db.cbt_kop_berita, header_1: h1, header_2: h2, header_3: h3, header_4: h4 };
    db.setting = {
      ...db.setting,
      sekolah: nextSekolah,
      alamat: nextAlamat,
      kota: nextKota,
      kepsek: nextKepsek,
      nip: nextNip,
      logo_kiri: nextLogoLeft,
      logo_kanan: nextLogoRight,
    };
    const nextKopSig = JSON.stringify([
      db.cbt_kop_kartu.header_1, db.cbt_kop_kartu.header_2, db.cbt_kop_kartu.header_3, db.cbt_kop_kartu.header_4,
      db.setting.sekolah, db.setting.alamat, db.setting.kota, db.setting.kepsek, db.setting.nip,
      db.setting.logo_kiri, db.setting.logo_kanan,
    ]);
    if (prevKopSig !== nextKopSig) changed = true;
  }

  if (changed) {
    saveDb();
  }
  return {
    kelas: nextMasterKelas.length,
    siswa: nextMasterSiswa.length,
    guru: db.master_guru.length,
    mapel: db.master_mapel.length,
    users: db.users.length,
  };
}

export function getCbt2DatabaseSnapshot(): Cbt2Database {
  return JSON.parse(JSON.stringify(getDb())) as Cbt2Database;
}

export function replaceCbt2Database(incoming: unknown, resyncMaster = true): Cbt2Database {
  if (!incoming || typeof incoming !== 'object' || Array.isArray(incoming)) {
    throw new Error('Format database CBT 2 tidak valid.');
  }
  const raw = incoming as Record<string, unknown>;
  const hasSignature =
    Boolean(raw.setting && typeof raw.setting === 'object' && !Array.isArray(raw.setting)) ||
    Array.isArray(raw.cbt_bank_soal) ||
    Array.isArray(raw.cbt_jadwal) ||
    Array.isArray(raw.master_mapel) ||
    Array.isArray(raw.kelas_materi);
  if (!hasSignature) {
    throw new Error('Format file backup JSON CBT 2 tidak valid.');
  }
  const current = getDb() as unknown as Record<string, unknown>;
  const merged: Record<string, unknown> = {};
  for (const key of Object.keys(current)) {
    const incomingVal = raw[key];
    const currentVal = current[key];
    if (Array.isArray(currentVal)) {
      merged[key] = Array.isArray(incomingVal) ? incomingVal : [];
    } else if (currentVal && typeof currentVal === 'object') {
      merged[key] =
        incomingVal && typeof incomingVal === 'object' && !Array.isArray(incomingVal)
          ? { ...(currentVal as Record<string, unknown>), ...(incomingVal as Record<string, unknown>) }
          : currentVal;
    } else {
      merged[key] = incomingVal !== undefined ? incomingVal : currentVal;
    }
  }
  for (const [key, val] of Object.entries(raw)) {
    if (!(key in merged)) {
      merged[key] = val;
    }
  }
  replaceDb(merged as unknown as Cbt2Database);
  if (resyncMaster && masterProvider) {
    syncFromSchoolMaster(true);
  }
  return getDb();
}

function extractToken(req: express.Request): string | undefined {
  const auth = req.headers.authorization;
  if (auth && auth.startsWith('Bearer ')) {
    return auth.slice(7).trim();
  }
  return undefined;
}

function resolveUserForRole(
  requestedRole: string | undefined,
  usernameHint?: string | undefined,
  studentIdHint?: string | undefined
): { userId: number; role: RoleName } {
  const db = getDb();
  const normalized = String(requestedRole || '').trim().toLowerCase();
  const targetRole: RoleName =
    normalized === 'siswa' ? 'siswa' : normalized === 'guru' ? 'guru' : 'admin';
  const { adminGroup, guruGroup, siswaGroup } = ensureGroupIds(db);
  const targetGroupId =
    targetRole === 'admin' ? adminGroup : targetRole === 'guru' ? guruGroup : siswaGroup;

  const allowedUserIds = new Set(
    db.users_groups.filter((item) => item.group_id === targetGroupId).map((item) => item.user_id)
  );
  const groupUsers = db.users.filter((u) => allowedUserIds.has(u.id) && u.active !== 0);

  if (targetRole === 'siswa' && studentIdHint) {
    const cleanSid = String(studentIdHint).trim();
    const matchedSiswa = db.master_siswa.find((ms) => ms.uid === `uid-main-${cleanSid}`);
    if (matchedSiswa) {
      const bySiswaUsername = groupUsers.find(
        (u) => u.username.toLowerCase() === matchedSiswa.username.toLowerCase()
      );
      if (bySiswaUsername) {
        return { userId: bySiswaUsername.id, role: 'siswa' };
      }
    }
  }

  if (usernameHint) {
    const cleanUname = String(usernameHint).trim().toLowerCase();
    const byUsername = groupUsers.find((u) => u.username.toLowerCase() === cleanUname);
    if (byUsername) {
      return { userId: byUsername.id, role: targetRole };
    }
  }

  if (targetRole === 'guru') {
    // Prefer a user linked to a synced master_guru
    const linkedGuruUser = groupUsers.find((u) =>
      db.master_guru.some((g) => g.id_user === u.id || g.username === u.username)
    );
    if (linkedGuruUser) return { userId: linkedGuruUser.id, role: 'guru' };
  }

  if (groupUsers.length > 0) {
    return { userId: groupUsers[0].id, role: targetRole };
  }

  const fallbackUser = db.users[0];
  return { userId: fallbackUser?.id ?? 1, role: targetRole };
}

function getClientSession(req: express.Request) {
  const token = extractToken(req);
  const meta = getSessionMeta(token);
  if (meta && token) return { token, ...meta };
  // Auto-resolve session strictly within requested role without requiring login page
  const fallback = resolveUserForRole(
    typeof req.headers['x-cbt2-role'] === 'string' ? req.headers['x-cbt2-role'] : undefined,
    typeof req.headers['x-cbt2-username'] === 'string' ? req.headers['x-cbt2-username'] : undefined,
    typeof req.headers['x-cbt2-student-id'] === 'string' ? req.headers['x-cbt2-student-id'] : undefined
  );
  const autoToken = createSession(fallback.userId, fallback.role);
  return { token: autoToken, userId: fallback.userId, role: fallback.role };
}

function resolveSessionSiswaId(meta: { userId: number; role: RoleName }, requestedId: number): number | null {
  if (meta.role !== 'siswa') return requestedId;
  const db = getDb();
  const user = db.users.find((u) => u.id === meta.userId);
  if (!user) return null;
  const siswa = db.master_siswa.find((s) => s.username.toLowerCase() === user.username.toLowerCase());
  return siswa ? siswa.id_siswa : null;
}

function resolveSiswaKelasIds(db: Cbt2Database, siswaId: number | null): Set<number> {
  const result = new Set<number>();
  if (!siswaId || siswaId <= 0) return result;
  const activeTp = db.master_tp.find((t) => t.active === 1)?.id_tp ?? 0;
  const activeSmt = db.master_smt.find((s) => s.active === 1)?.id_smt ?? 0;

  for (const ks of db.kelas_siswa || []) {
    if (
      Number(ks.id_siswa) === siswaId &&
      Number(ks.id_kelas) > 0 &&
      (activeTp === 0 || Number(ks.id_tp) === activeTp) &&
      (activeSmt === 0 || Number(ks.id_smt) === activeSmt)
    ) {
      result.add(Number(ks.id_kelas));
    }
  }
  if (result.size === 0) {
    for (const ks of db.kelas_siswa || []) {
      if (Number(ks.id_siswa) === siswaId && Number(ks.id_kelas) > 0) {
        result.add(Number(ks.id_kelas));
      }
    }
  }
  if (result.size === 0) {
    for (const mk of db.master_kelas || []) {
      if (Array.isArray(mk.jumlah_siswa) && mk.jumlah_siswa.map(Number).includes(siswaId)) {
        result.add(Number(mk.id_kelas));
      }
    }
  }
  return result;
}

function filterCatatanForStudent<T extends { id_kelas?: number | null; id_siswa?: number | null; type?: number }>(
  db: Cbt2Database,
  rows: T[] | undefined,
  siswaId: number | null
): T[] {
  if (!Array.isArray(rows) || !siswaId || siswaId <= 0) return [];
  const kelasIds = resolveSiswaKelasIds(db, siswaId);
  if (kelasIds.size === 0) return [];
  return rows.filter((c) => {
    const noteKelasId = Number(c.id_kelas || 0);
    const noteSiswaId = Number(c.id_siswa || 0);
    const noteType = Number(c.type || 0);
    // Strict class isolation: note must belong to the student's class (other classes cannot read).
    if (noteKelasId <= 0 || !kelasIds.has(noteKelasId)) {
      return false;
    }
    if (noteSiswaId > 0) {
      return noteSiswaId === siswaId;
    }
    return noteType === 1 || noteSiswaId === 0;
  });
}

function autoFinishDurasi(db: Cbt2Database, durasi: CbtDurasiSiswa, reason: string) {
  durasi.status = 2;
  durasi.selesai = nowTimestamp();
  durasi.auto_finish_reason = reason;
  durasi.exam_session_id = '';
  durasi.hidden_since_ms = null;
  const nilai = recalculateExamScore(db, durasi.id_siswa, durasi.id_jadwal);
  db.log_ujian.unshift({
    id_log: nextId(db.log_ujian, 'id_log'),
    log_time: nowTimestamp(),
    id_siswa: durasi.id_siswa,
    id_jadwal: durasi.id_jadwal,
    log_type: 2,
    log_desc: `Ujian selesai otomatis: ${reason}`,
    address: '127.0.0.1',
    agent: 'Browser',
    device: 'Web',
    reset: 0,
    finish_time: nowTimestamp(),
  });
  return { durasi, nilai, reason };
}

function enforceActiveExamGuards(
  db: Cbt2Database,
  idSiswa: number,
  incomingTabId: string,
  targetJadwalId?: number
): { durasi: CbtDurasiSiswa; reason: string } | null {
  let triggered: { durasi: CbtDurasiSiswa; reason: string } | null = null;
  for (const d of db.cbt_durasi_siswa) {
    if (d.id_siswa !== idSiswa || d.status !== 1 || d.reset !== 0) continue;
    if (d.exam_session_id && incomingTabId && d.exam_session_id !== incomingTabId) {
      const reason = 'Terdeteksi berpindah ke browser atau tab baru saat ujian berlangsung. Ujian dianggap selesai.';
      autoFinishDurasi(db, d, reason);
      if (!targetJadwalId || d.id_jadwal === targetJadwalId) {
        triggered = { durasi: d, reason };
      }
    }
  }
  return triggered;
}

function shuffle<T>(arr: T[]): T[] {
  const copy = [...arr];
  for (let i = copy.length - 1; i > 0; i--) {
    const j = Math.floor(Math.random() * (i + 1));
    [copy[i], copy[j]] = [copy[j], copy[i]];
  }
  return copy;
}

function syncBankQuestionCounts(db: Cbt2Database, bankId: number): void {
  const bank = db.cbt_bank_soal.find((bk) => bk.id_bank === bankId);
  if (!bank) return;
  const bSoals = db.cbt_soal.filter((s) => s.bank_id === bank.id_bank);
  bank.jml_soal = bSoals.filter((s) => s.jenis === 1).length;
  bank.jml_kompleks = bSoals.filter((s) => s.jenis === 2).length;
  bank.jml_jodohkan = bSoals.filter((s) => s.jenis === 3).length;
  bank.jml_isian = bSoals.filter((s) => s.jenis === 4).length;
  bank.jml_esai = bSoals.filter((s) => s.jenis === 5).length;

  const activeSoals = bSoals.filter((s) => Number(s.tampilkan ?? 1) === 1);
  const a1 = activeSoals.filter((s) => s.jenis === 1).length;
  const a2 = activeSoals.filter((s) => s.jenis === 2).length;
  const a3 = activeSoals.filter((s) => s.jenis === 3).length;
  const a4 = activeSoals.filter((s) => s.jenis === 4).length;
  const a5 = activeSoals.filter((s) => s.jenis === 5).length;
  const syncTampil = (cur: number, avail: number) => (cur <= 0 || cur > avail ? avail : cur);
  bank.tampil_pg = syncTampil(Number(bank.tampil_pg || 0), a1);
  bank.tampil_kompleks = syncTampil(Number(bank.tampil_kompleks || 0), a2);
  bank.tampil_jodohkan = syncTampil(Number(bank.tampil_jodohkan || 0), a3);
  bank.tampil_isian = syncTampil(Number(bank.tampil_isian || 0), a4);
  bank.tampil_esai = syncTampil(Number(bank.tampil_esai || 0), a5);
}

let tokenCheckInterval: ReturnType<typeof setInterval> | null = null;

function generateTokenString(): string {
  const chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
  let tok = '';
  for (let i = 0; i < 6; i++) tok += chars[Math.floor(Math.random() * chars.length)];
  return tok;
}

function parseCbt2Timestamp(raw: string | undefined): number {
  if (!raw) return 0;
  const isoLike = String(raw).trim().replace(' ', 'T');
  const parsed = Date.parse(isoLike);
  return Number.isNaN(parsed) ? 0 : parsed;
}

function maybeRotateAutoToken(): boolean {
  const db = getDb();
  const tok = db.cbt_token;
  if (!tok || tok.auto !== 1) return false;
  const intervalMinutes = Number(tok.jarak || 0);
  if (!Number.isFinite(intervalMinutes) || intervalMinutes <= 0) return false;
  const lastMs =
    typeof tok.updated_ms === 'number' && Number.isFinite(tok.updated_ms) && tok.updated_ms > 0
      ? tok.updated_ms
      : parseCbt2Timestamp(tok.updated);
  if (lastMs > 0 && Date.now() - lastMs < intervalMinutes * 60_000) return false;
  tok.token = generateTokenString();
  tok.updated = nowTimestamp();
  tok.updated_ms = Date.now();
  saveDb();
  return true;
}

let unifiedSqlProvider: (() => string) | null = null;

export function registerCbt2Routes(
  app: express.Express,
  provider?: () => Cbt2SchoolMasterSnapshot,
  archive?: (input: Omit<DeletedArchiveItem, 'id' | 'deletedAt'>) => void,
  sqlProvider?: () => string
): void {
  if (provider) {
    masterProvider = provider;
  }
  if (archive) {
    archiveCallback = archive;
  }
  if (sqlProvider) {
    unifiedSqlProvider = sqlProvider;
  }
  // Ensure DB is initialized and synced with main app classes & students
  getDb();
  syncFromSchoolMaster(true);
  if (tokenCheckInterval) {
    clearInterval(tokenCheckInterval);
  }
  tokenCheckInterval = setInterval(() => {
    try {
      maybeRotateAutoToken();
    } catch {
      // ignore
    }
  }, 30_000);

  app.post('/api/cbt2/sync-master', (_req, res) => {
    const counts = syncFromSchoolMaster(true);
    return res.json({ ok: true, ...counts });
  });

  app.get('/api/cbt2/counts', (_req, res) => {
    const db = getDb();
    return res.json({
      counts: {
        kelas: Array.isArray(db.master_kelas) ? db.master_kelas.length : 0,
        mapel: Array.isArray(db.master_mapel) ? db.master_mapel.length : 0,
        siswa: Array.isArray(db.master_siswa) ? db.master_siswa.length : 0,
        guru: Array.isArray(db.master_guru) ? db.master_guru.length : 0,
        bankSoal: Array.isArray(db.cbt_bank_soal) ? db.cbt_bank_soal.length : 0,
        soal: Array.isArray(db.cbt_soal) ? db.cbt_soal.length : 0,
        jadwal: Array.isArray(db.cbt_jadwal) ? db.cbt_jadwal.length : 0,
        nilai: Array.isArray(db.cbt_nilai) ? db.cbt_nilai.length : 0,
        rekapNilai: Array.isArray(db.cbt_rekap_nilai) ? db.cbt_rekap_nilai.length : 0,
        materi: Array.isArray(db.kelas_materi) ? db.kelas_materi.length : 0,
        jadwalMateri: Array.isArray(db.kelas_jadwal_materi) ? db.kelas_jadwal_materi.length : 0,
        pengumuman: Array.isArray(db.post) ? db.post.length : 0,
        ruang: Array.isArray(db.cbt_ruang) ? db.cbt_ruang.length : 0,
        sesi: Array.isArray(db.cbt_sesi) ? db.cbt_sesi.length : 0,
      },
    });
  });

  // Seamless auto-session endpoint synced with main app account (replaces login page)
  app.post('/api/cbt2/auth/auto', (req, res) => {
    syncFromSchoolMaster();
    const roleHint =
      typeof req.body?.role === 'string'
        ? req.body.role
        : typeof req.headers['x-cbt2-role'] === 'string'
        ? req.headers['x-cbt2-role']
        : 'admin';
    const usernameHint =
      typeof req.body?.username === 'string'
        ? req.body.username
        : typeof req.headers['x-cbt2-username'] === 'string'
        ? req.headers['x-cbt2-username']
        : undefined;
    const studentIdHint =
      typeof req.body?.studentId === 'string'
        ? req.body.studentId
        : typeof req.headers['x-cbt2-student-id'] === 'string'
        ? req.headers['x-cbt2-student-id']
        : undefined;
    const target = resolveUserForRole(roleHint, usernameHint, studentIdHint);
    const token = createSession(target.userId, target.role);
    const session = buildAuthSession(token, target.userId, target.role);
    if (!session) {
      return res.status(500).json({ error: 'Gagal menyiapkan sesi Ujian CBT 2.' });
    }
    return res.json(session);
  });

  // --- AUTH ---
  app.post('/api/cbt2/auth/login', (req, res) => {
    const { username, password } = req.body as { username?: string; password?: string };
    if (!username || !password) {
      return res.status(400).json({ error: 'Username dan password wajib diisi.' });
    }
    const db = getDb();
    const user = db.users.find(
      (u) => u.username.toLowerCase() === username.trim().toLowerCase() || u.email.toLowerCase() === username.trim().toLowerCase()
    );
    if (!user || user.active === 0) {
      return res.status(401).json({ error: 'Akun tidak ditemukan atau tidak aktif.' });
    }
    const valid = bcrypt.compareSync(password, user.password_hash);
    if (!valid) {
      return res.status(401).json({ error: 'Password salah.' });
    }
    const ug = db.users_groups.find((g) => g.user_id === user.id);
    const grp = db.groups.find((g) => g.id === ug?.group_id);
    const role: RoleName = grp?.name ?? 'siswa';

    user.last_login = Math.floor(Date.now() / 1000);
    db.log.unshift({
      id_log: nextId(db.log, 'id_log'),
      log_time: nowTimestamp(),
      id_user: user.id,
      id_group: grp?.id ?? 3,
      name_group: role,
      log_type: 1,
      log_desc: `Login berhasil (${user.username})`,
      address: req.ip || '127.0.0.1',
      agent: req.headers['user-agent'] || 'Web',
      device: 'Browser',
    });
    if (db.log.length > 200) db.log.length = 200;
    saveDb();

    const token = createSession(user.id, role);
    const session = buildAuthSession(token, user.id, role);
    return res.json(session);
  });

  app.post('/api/cbt2/auth/logout', (req, res) => {
    deleteSession(extractToken(req));
    res.json({ ok: true });
  });

  app.get('/api/cbt2/auth/me', (req, res) => {
    const meta = getClientSession(req);
    if (!meta) return res.status(401).json({ error: 'Sesi tidak valid.' });
    const session = buildAuthSession(meta.token, meta.userId, meta.role);
    if (!session) return res.status(401).json({ error: 'Pengguna tidak ditemukan.' });
    return res.json(session);
  });

  // --- BOOTSTRAP & PUBLIC INFO ---
  app.get('/api/cbt2/public-info', (_req, res) => {
    const db = getDb();
    res.json({
      setting: db.setting,
      running_text: db.running_text,
      tp_active: db.master_tp.find((t) => t.active === 1),
      smt_active: db.master_smt.find((s) => s.active === 1),
    });
  });

  app.get('/api/cbt2/bootstrap', (req, res) => {
    const meta = getClientSession(req);
    if (!meta) return res.status(401).json({ error: 'Unauthorized' });
    syncFromSchoolMaster();
    maybeRotateAutoToken();
    const db = getDb();
    if (meta.role === 'siswa' && req.headers['x-cbt2-class-account'] !== '1') {
      const siswaId = resolveSessionSiswaId(meta, 0);
      const tabId = typeof req.headers['x-cbt2-tab-id'] === 'string' ? req.headers['x-cbt2-tab-id'].trim() : '';
      if (siswaId && enforceActiveExamGuards(db, siswaId, tabId)) {
        saveDb();
      }
    }
    // Build authoritative Wali Kelas list directly from main app's Data Wali Kelas menu
    const master = masterProvider ? masterProvider() : undefined;
    let homeroomTeachersList:
      | Array<{
          id: string;
          id_guru: number;
          nip: string;
          name: string;
          subjectSpecialty: string;
          classId: string;
          kelasName: string;
          status: string;
        }>
      | undefined;

    if (master && Array.isArray(master.homeroomTeachers)) {
      const mainClasses = Array.isArray(master.classes) ? master.classes : [];
      homeroomTeachersList = master.homeroomTeachers
        .filter((ht) => !ht.status || ht.status === 'Aktif')
        .map((ht) => {
          const htName = String(ht.name || '').trim();
          const htNip = String(ht.nip || '').trim();
          const matchedGuru =
            (htNip && htNip !== '-'
              ? db.master_guru.find(
                  (g) => String(g.nip || '').trim().toLowerCase() === htNip.toLowerCase()
                )
              : undefined) ||
            db.master_guru.find(
              (g) => String(g.nama_guru || '').trim().toLowerCase() === htName.toLowerCase()
            );
          const matchedClass =
            (ht.classId ? mainClasses.find((c) => c.id === ht.classId) : undefined) ||
            mainClasses.find(
              (c) => String(c.homeroomTeacher || '').trim().toLowerCase() === htName.toLowerCase()
            );
          return {
            id: ht.id,
            id_guru: matchedGuru?.id_guru ?? 0,
            nip: htNip,
            name: htName,
            subjectSpecialty: String(ht.subjectSpecialty || ''),
            classId: String(ht.classId || matchedClass?.id || ''),
            kelasName: String(matchedClass?.name || ''),
            status: String(ht.status || 'Aktif'),
          };
        })
        .filter((item) => item.name !== '' && item.id_guru > 0);
    }

    // Strip password hashes before sending to client
    const safeUsers = db.users.map(({ password_hash: _p, ...u }) => u);
    const isStudentSession = meta.role === 'siswa';
    const sessionSiswaId = isStudentSession ? resolveSessionSiswaId(meta, 0) : null;
    return res.json({
      ...db,
      ...(isStudentSession
        ? {
            kelas_catatan_mapel: filterCatatanForStudent(db, db.kelas_catatan_mapel, sessionSiswaId),
            kelas_catatan_wali: filterCatatanForStudent(db, db.kelas_catatan_wali, sessionSiswaId),
          }
        : {}),
      ...(homeroomTeachersList !== undefined ? { homeroom_teachers: homeroomTeachersList } : {}),
      users: safeUsers,
    });
  });

  app.get('/api/cbt2/master-sql', (req, res) => {
    const meta = getClientSession(req);
    if (!meta) return res.status(401).json({ error: 'Unauthorized' });
    const sqlPath = path.resolve(process.cwd(), 'database/sistem_kelas_sekolah_digital.sql');
    const sql = unifiedSqlProvider
      ? unifiedSqlProvider()
      : fs.existsSync(sqlPath)
      ? fs.readFileSync(sqlPath, 'utf-8')
      : '';
    const tables: string[] = [];
    const seen = new Set<string>();
    const createRe = /^CREATE TABLE(?: IF NOT EXISTS)? `([^`]+)`/gim;
    let match: RegExpExecArray | null;
    while ((match = createRe.exec(sql)) !== null) {
      if (!seen.has(match[1])) {
        seen.add(match[1]);
        tables.push(match[1]);
      }
    }
    res.json({
      tableCount: tables.length,
      tables,
      sqlPreview: sql.slice(0, 35000),
      totalSqlBytes: Buffer.byteLength(sql, 'utf-8'),
    });
  });

  // --- DATA UMUM: TAHUN PELAJARAN & SEMESTER ---
  app.post('/api/cbt2/tp', (req, res) => {
    const meta = getClientSession(req);
    if (!meta || meta.role !== 'admin') return res.status(403).json({ error: 'Forbidden' });
    const db = getDb();
    const { id_tp, tahun, active } = req.body;
    if (active === 1) {
      db.master_tp.forEach((t) => (t.active = 0));
    }
    if (id_tp) {
      const item = db.master_tp.find((t) => t.id_tp === Number(id_tp));
      if (!item) return res.status(404).json({ error: 'Not found' });
      item.tahun = tahun ?? item.tahun;
      if (active !== undefined) item.active = Number(active);
    } else {
      db.master_tp.push({ id_tp: nextId(db.master_tp, 'id_tp'), tahun, active: Number(active ?? 0) });
    }
    saveDb();
    res.json(db.master_tp);
  });

  app.post('/api/cbt2/tp/activate/:id', (req, res) => {
    const meta = getClientSession(req);
    if (!meta || meta.role !== 'admin') return res.status(403).json({ error: 'Forbidden' });
    const db = getDb();
    const id = Number(req.params.id);
    db.master_tp.forEach((t) => (t.active = t.id_tp === id ? 1 : 0));
    saveDb();
    res.json(db.master_tp);
  });

  app.delete('/api/cbt2/tp/:id', (req, res) => {
    const meta = getClientSession(req);
    if (!meta || meta.role !== 'admin') return res.status(403).json({ error: 'Forbidden' });
    const db = getDb();
    const id = Number(req.params.id);
    const item = db.master_tp.find((t) => t.id_tp === id);
    if (item && archiveCallback) {
      archiveCallback({
        entityType: 'cbt2_archive',
        categoryLabel: 'CBT 2 - Tahun Pelajaran',
        title: item.tahun || `TP #${id}`,
        detail: item.active === 1 ? 'Status: Aktif' : 'Status: Nonaktif',
        itemCount: 1,
        deletedBy: meta.role,
        payload: { tables: { master_tp: [item] } },
      });
    }
    db.master_tp = db.master_tp.filter((t) => t.id_tp !== id);
    saveDb();
    res.json(db.master_tp);
  });

  app.post('/api/cbt2/smt/activate/:id', (req, res) => {
    const meta = getClientSession(req);
    if (!meta || meta.role !== 'admin') return res.status(403).json({ error: 'Forbidden' });
    const db = getDb();
    const id = Number(req.params.id);
    db.master_smt.forEach((s) => (s.active = s.id_smt === id ? 1 : 0));
    saveDb();
    res.json(db.master_smt);
  });

  // --- MAPEL, JURUSAN, EKSTRA ---
  app.post('/api/cbt2/mapel', (req, res) => {
    const meta = getClientSession(req);
    if (!meta || meta.role !== 'admin') return res.status(403).json({ error: 'Forbidden' });
    const db = getDb();
    const b = req.body;
    if (b.id_mapel) {
      const idx = db.master_mapel.findIndex((m) => m.id_mapel === Number(b.id_mapel));
      if (idx >= 0) db.master_mapel[idx] = { ...db.master_mapel[idx], ...b, id_mapel: Number(b.id_mapel) };
    } else {
      db.master_mapel.push({
        id_mapel: nextId(db.master_mapel, 'id_mapel'),
        nama_mapel: b.nama_mapel,
        kode: b.kode,
        kelompok: b.kelompok || 'A',
        bobot_p: Number(b.bobot_p ?? 0),
        bobot_k: Number(b.bobot_k ?? 0),
        jenjang: Number(b.jenjang ?? 1),
        urutan: Number(b.urutan ?? 1),
        status: Number(b.status ?? 1),
        deletable: 1,
        urutan_tampil: Number(b.urutan_tampil ?? db.master_mapel.length + 1),
      });
    }
    saveDb();
    res.json(db.master_mapel);
  });

  app.delete('/api/cbt2/mapel/:id', (req, res) => {
    const meta = getClientSession(req);
    if (!meta || meta.role !== 'admin') return res.status(403).json({ error: 'Forbidden' });
    const db = getDb();
    const id = Number(req.params.id);
    const item = db.master_mapel.find((m) => m.id_mapel === id);
    if (item && archiveCallback) {
      archiveCallback({
        entityType: 'cbt2_archive',
        categoryLabel: 'CBT 2 - Mata Pelajaran',
        title: item.nama_mapel || item.kode,
        detail: `Kode: ${item.kode}`,
        itemCount: 1,
        deletedBy: meta.role,
        payload: { tables: { master_mapel: [item] } },
      });
    }
    db.master_mapel = db.master_mapel.filter((m) => m.id_mapel !== id);
    saveDb();
    res.json(db.master_mapel);
  });

  app.post('/api/cbt2/jurusan', (req, res) => {
    const meta = getClientSession(req);
    if (!meta || meta.role !== 'admin') return res.status(403).json({ error: 'Forbidden' });
    const db = getDb();
    const b = req.body;
    if (b.id_jurusan !== undefined && b.id_jurusan !== null && b.id_jurusan !== '') {
      const idx = db.master_jurusan.findIndex((j) => j.id_jurusan === Number(b.id_jurusan));
      if (idx >= 0) db.master_jurusan[idx] = { ...db.master_jurusan[idx], ...b };
    } else {
      db.master_jurusan.push({
        id_jurusan: nextId(db.master_jurusan, 'id_jurusan'),
        nama_jurusan: b.nama_jurusan,
        kode_jurusan: b.kode_jurusan,
        mapel_peminatan: b.mapel_peminatan ?? null,
        status: Number(b.status ?? 1),
        deletable: 1,
      });
    }
    saveDb();
    res.json(db.master_jurusan);
  });

  app.delete('/api/cbt2/jurusan/:id', (req, res) => {
    const meta = getClientSession(req);
    if (!meta || meta.role !== 'admin') return res.status(403).json({ error: 'Forbidden' });
    const db = getDb();
    const id = Number(req.params.id);
    const item = db.master_jurusan.find((j) => j.id_jurusan === id);
    if (item && archiveCallback) {
      archiveCallback({
        entityType: 'cbt2_archive',
        categoryLabel: 'CBT 2 - Jurusan',
        title: item.nama_jurusan || item.kode_jurusan || `Jurusan #${id}`,
        detail: `Kode: ${item.kode_jurusan || '-'}`,
        itemCount: 1,
        deletedBy: meta.role,
        payload: { tables: { master_jurusan: [item] } },
      });
    }
    db.master_jurusan = db.master_jurusan.filter((j) => j.id_jurusan !== id);
    saveDb();
    res.json(db.master_jurusan);
  });

  app.post('/api/cbt2/ekstra', (req, res) => {
    const meta = getClientSession(req);
    if (!meta || meta.role !== 'admin') return res.status(403).json({ error: 'Forbidden' });
    const db = getDb();
    const b = req.body;
    if (b.id_ekstra) {
      const idx = db.master_ekstra.findIndex((e) => e.id_ekstra === Number(b.id_ekstra));
      if (idx >= 0) db.master_ekstra[idx] = { ...db.master_ekstra[idx], ...b };
    } else {
      db.master_ekstra.push({
        id_ekstra: nextId(db.master_ekstra, 'id_ekstra'),
        nama_ekstra: b.nama_ekstra,
        kode_ekstra: b.kode_ekstra,
      });
    }
    saveDb();
    res.json(db.master_ekstra);
  });

  app.delete('/api/cbt2/ekstra/:id', (req, res) => {
    const meta = getClientSession(req);
    if (!meta || meta.role !== 'admin') return res.status(403).json({ error: 'Forbidden' });
    const db = getDb();
    const id = Number(req.params.id);
    const item = db.master_ekstra.find((e) => e.id_ekstra === id);
    if (item && archiveCallback) {
      archiveCallback({
        entityType: 'cbt2_archive',
        categoryLabel: 'CBT 2 - Ekstrakurikuler',
        title: item.nama_ekstra || item.kode_ekstra || `Ekstra #${id}`,
        detail: `Kode: ${item.kode_ekstra || '-'}`,
        itemCount: 1,
        deletedBy: meta.role,
        payload: { tables: { master_ekstra: [item] } },
      });
    }
    db.master_ekstra = db.master_ekstra.filter((e) => e.id_ekstra !== id);
    saveDb();
    res.json(db.master_ekstra);
  });

  // --- KELAS / ROMBEL ---
  app.post('/api/cbt2/kelas', (req, res) => {
    const meta = getClientSession(req);
    if (!meta || meta.role === 'siswa') return res.status(403).json({ error: 'Forbidden' });
    const db = getDb();
    const b = req.body;
    const activeTp = db.master_tp.find((t) => t.active === 1)?.id_tp ?? 3;
    const activeSmt = db.master_smt.find((s) => s.active === 1)?.id_smt ?? 1;
    let id_kelas = Number(b.id_kelas || 0);
    if (id_kelas) {
      const idx = db.master_kelas.findIndex((k) => k.id_kelas === id_kelas);
      if (idx >= 0) db.master_kelas[idx] = { ...db.master_kelas[idx], ...b, id_kelas };
    } else {
      id_kelas = nextId(db.master_kelas, 'id_kelas');
      db.master_kelas.push({
        id_kelas,
        id_tp: Number(b.id_tp ?? activeTp),
        id_smt: Number(b.id_smt ?? activeSmt),
        nama_kelas: b.nama_kelas,
        kode_kelas: b.kode_kelas || b.nama_kelas,
        jurusan_id: Number(b.jurusan_id ?? 0),
        level_id: Number(b.level_id ?? 7),
        guru_id: Number(b.guru_id ?? 0),
        siswa_id: b.siswa_id ? Number(b.siswa_id) : null,
        jumlah_siswa: Array.isArray(b.jumlah_siswa) ? b.jumlah_siswa : [],
        set_siswa: '1',
      });
    }
    // Sync kelas_siswa when jumlah_siswa provided
    if (Array.isArray(b.jumlah_siswa)) {
      const removedKelasSiswa = db.kelas_siswa.filter(
        (ks) => ks.id_kelas === id_kelas && ks.id_tp === activeTp && ks.id_smt === activeSmt
      );
      if (removedKelasSiswa.length > 0 && archiveCallback) {
        const nextSet = new Set((b.jumlah_siswa as number[]).map(Number));
        const dropped = removedKelasSiswa.filter((ks) => !nextSet.has(Number(ks.id_siswa)));
        if (dropped.length > 0) {
          archiveCallback({
            entityType: 'cbt2_archive',
            categoryLabel: 'CBT 2 - Relasi Kelas Siswa',
            title: `Lepas ${dropped.length} siswa dari kelas ${b.nama_kelas || id_kelas}`,
            detail: `TP ${activeTp} / Smt ${activeSmt}`,
            itemCount: dropped.length,
            deletedBy: meta.role,
            payload: { tables: { kelas_siswa: dropped } },
          });
        }
      }
      db.kelas_siswa = db.kelas_siswa.filter(
        (ks) => !(ks.id_kelas === id_kelas && ks.id_tp === activeTp && ks.id_smt === activeSmt)
      );
      for (const sid of b.jumlah_siswa as number[]) {
        db.kelas_siswa.push({
          id_kelas_siswa: nextId(db.kelas_siswa, 'id_kelas_siswa'),
          id_tp: activeTp,
          id_smt: activeSmt,
          id_siswa: Number(sid),
          id_kelas,
        });
      }
    }
    saveDb();
    res.json({ master_kelas: db.master_kelas, kelas_siswa: db.kelas_siswa });
  });

  app.delete('/api/cbt2/kelas/:id', (req, res) => {
    const meta = getClientSession(req);
    if (!meta || meta.role !== 'admin') return res.status(403).json({ error: 'Forbidden' });
    const db = getDb();
    const id = Number(req.params.id);
    const item = db.master_kelas.find((k) => k.id_kelas === id);
    const relatedKelasSiswa = db.kelas_siswa.filter((ks) => ks.id_kelas === id);
    if (item && archiveCallback) {
      archiveCallback({
        entityType: 'cbt2_archive',
        categoryLabel: 'CBT 2 - Kelas',
        title: item.nama_kelas || item.kode_kelas,
        detail: `Tingkat: ${item.level_id} (${relatedKelasSiswa.length} relasi siswa)`,
        itemCount: 1 + relatedKelasSiswa.length,
        deletedBy: meta.role,
        payload: { tables: { master_kelas: [item], kelas_siswa: relatedKelasSiswa } },
      });
    }
    db.master_kelas = db.master_kelas.filter((k) => k.id_kelas !== id);
    db.kelas_siswa = db.kelas_siswa.filter((ks) => ks.id_kelas !== id);
    saveDb();
    res.json({ master_kelas: db.master_kelas, kelas_siswa: db.kelas_siswa });
  });

  // --- SISWA ---
  app.post('/api/cbt2/siswa', (req, res) => {
    const meta = getClientSession(req);
    if (!meta || meta.role === 'siswa') return res.status(403).json({ error: 'Forbidden' });
    const db = getDb();
    const b = req.body;
    const activeTp = db.master_tp.find((t) => t.active === 1)?.id_tp ?? 3;
    const activeSmt = db.master_smt.find((s) => s.active === 1)?.id_smt ?? 1;
    let id_siswa = Number(b.id_siswa || 0);
    if (id_siswa) {
      const idx = db.master_siswa.findIndex((s) => s.id_siswa === id_siswa);
      if (idx >= 0) db.master_siswa[idx] = { ...db.master_siswa[idx], ...b, id_siswa };
    } else {
      id_siswa = nextId(db.master_siswa, 'id_siswa');
      const username = b.username || `siswa${id_siswa}`;
      const newSiswa = {
        id_siswa,
        nisn: b.nisn || `009${String(id_siswa).padStart(7, '0')}`,
        nis: b.nis || `2223${String(id_siswa).padStart(5, '0')}`,
        nama: b.nama,
        jenis_kelamin: (b.jenis_kelamin || 'L') as 'L' | 'P',
        username,
        password: '',
        kelas_awal: Number(b.kelas_awal ?? 7),
        tahun_masuk: b.tahun_masuk || '2022',
        sekolah_asal: b.sekolah_asal || '',
        tempat_lahir: b.tempat_lahir || '',
        tanggal_lahir: b.tanggal_lahir || '',
        agama: b.agama || 'Islam',
        hp: b.hp || '',
        email: b.email || `${username}@siswa.cbt2.sch.id`,
        foto: b.jenis_kelamin === 'P' ? '/cbt2/img/siswa-p.png' : '/cbt2/img/siswa-l.png',
        anak_ke: b.anak_ke ? Number(b.anak_ke) : 1,
        status_keluarga: '1',
        alamat: b.alamat || '',
        rt: b.rt || '',
        rw: b.rw || '',
        kelurahan: b.kelurahan || '',
        kecamatan: b.kecamatan || '',
        kabupaten: b.kabupaten || '',
        provinsi: b.provinsi || '',
        kode_pos: b.kode_pos ? Number(b.kode_pos) : null,
        nama_ayah: b.nama_ayah || '', tgl_lahir_ayah: '', pendidikan_ayah: '', pekerjaan_ayah: '', nohp_ayah: '', alamat_ayah: '',
        nama_ibu: b.nama_ibu || '', tgl_lahir_ibu: '', pendidikan_ibu: '', pekerjaan_ibu: '', nohp_ibu: '', alamat_ibu: '',
        nama_wali: b.nama_wali || '', tgl_lahir_wali: '', pendidikan_wali: '', pekerjaan_wali: '', nohp_wali: '', alamat_wali: '',
        nik: b.nik || '', warga_negara: 'WNI', uid: `uid-siswa-${id_siswa}`, active: 1,
      };
      db.master_siswa.push(newSiswa);
      // Also create user account automatically
      const newUserId = nextId(db.users, 'id');
      db.users.push({
        id: newUserId,
        username,
        email: newSiswa.email,
        password_hash: bcrypt.hashSync(b.raw_password || 'siswa123', 8),
        first_name: newSiswa.nama.split(' ')[0],
        last_name: newSiswa.nama.split(' ').slice(1).join(' '),
        company: '',
        phone: newSiswa.hp,
        active: 1,
        created_on: Math.floor(Date.now() / 1000),
        last_login: null,
      });
      db.users_groups.push({ id: nextId(db.users_groups, 'id'), user_id: newUserId, group_id: 3 });
    }
    if (b.id_kelas) {
      const id_kelas = Number(b.id_kelas);
      const replacedKelasSiswa = db.kelas_siswa.filter(
        (ks) => ks.id_siswa === id_siswa && ks.id_tp === activeTp && ks.id_smt === activeSmt && ks.id_kelas !== id_kelas
      );
      if (replacedKelasSiswa.length > 0 && archiveCallback) {
        archiveCallback({
          entityType: 'cbt2_archive',
          categoryLabel: 'CBT 2 - Relasi Kelas Siswa',
          title: `Pindah kelas siswa #${id_siswa}`,
          detail: `Relasi kelas lama diganti ke kelas #${id_kelas}`,
          itemCount: replacedKelasSiswa.length,
          deletedBy: meta.role,
          payload: { tables: { kelas_siswa: replacedKelasSiswa } },
        });
      }
      db.kelas_siswa = db.kelas_siswa.filter((ks) => !(ks.id_siswa === id_siswa && ks.id_tp === activeTp && ks.id_smt === activeSmt));
      db.kelas_siswa.push({
        id_kelas_siswa: nextId(db.kelas_siswa, 'id_kelas_siswa'),
        id_tp: activeTp,
        id_smt: activeSmt,
        id_siswa,
        id_kelas,
      });
      const kls = db.master_kelas.find((k) => k.id_kelas === id_kelas);
      if (kls && !kls.jumlah_siswa.includes(id_siswa)) {
        kls.jumlah_siswa.push(id_siswa);
      }
    }
    saveDb();
    res.json({ master_siswa: db.master_siswa, kelas_siswa: db.kelas_siswa });
  });

  app.post('/api/cbt2/siswa/bulk-import', (req, res) => {
    const meta = getClientSession(req);
    if (!meta || meta.role !== 'admin') return res.status(403).json({ error: 'Forbidden' });
    const db = getDb();
    const rows = (req.body.rows || []) as Array<Record<string, any>>;
    let imported = 0;
    for (const r of rows) {
      if (!r.nama) continue;
      const id_siswa = nextId(db.master_siswa, 'id_siswa');
      const username = String(r.username || `siswa${id_siswa}`);
      db.master_siswa.push({
        id_siswa,
        nisn: String(r.nisn || `009${String(id_siswa).padStart(7, '0')}`),
        nis: String(r.nis || `2223${String(id_siswa).padStart(5, '0')}`),
        nama: String(r.nama),
        jenis_kelamin: (String(r.jenis_kelamin || 'L').toUpperCase().startsWith('P') ? 'P' : 'L'),
        username,
        password: '',
        kelas_awal: Number(r.kelas_awal || 7),
        tahun_masuk: String(r.tahun_masuk || '2022'),
        sekolah_asal: String(r.sekolah_asal || ''),
        tempat_lahir: String(r.tempat_lahir || ''),
        tanggal_lahir: String(r.tanggal_lahir || ''),
        agama: String(r.agama || 'Islam'),
        hp: String(r.hp || ''),
        email: String(r.email || `${username}@siswa.cbt2.sch.id`),
        foto: String(r.jenis_kelamin || 'L').toUpperCase().startsWith('P') ? '/cbt2/img/siswa-p.png' : '/cbt2/img/siswa-l.png',
        anak_ke: 1, status_keluarga: '1', alamat: String(r.alamat || ''), rt: '', rw: '', kelurahan: '', kecamatan: '', kabupaten: '', provinsi: '', kode_pos: null,
        nama_ayah: String(r.nama_ayah || ''), tgl_lahir_ayah: '', pendidikan_ayah: '', pekerjaan_ayah: '', nohp_ayah: '', alamat_ayah: '',
        nama_ibu: String(r.nama_ibu || ''), tgl_lahir_ibu: '', pendidikan_ibu: '', pekerjaan_ibu: '', nohp_ibu: '', alamat_ibu: '',
        nama_wali: '', tgl_lahir_wali: '', pendidikan_wali: '', pekerjaan_wali: '', nohp_wali: '', alamat_wali: '',
        nik: String(r.nik || ''), warga_negara: 'WNI', uid: `uid-siswa-${id_siswa}`, active: 1,
      });
      const newUserId = nextId(db.users, 'id');
      db.users.push({
        id: newUserId,
        username,
        email: `${username}@siswa.cbt2.sch.id`,
        password_hash: bcrypt.hashSync('siswa123', 8),
        first_name: String(r.nama),
        last_name: '',
        company: '',
        phone: String(r.hp || ''),
        active: 1,
        created_on: Math.floor(Date.now() / 1000),
        last_login: null,
      });
      db.users_groups.push({ id: nextId(db.users_groups, 'id'), user_id: newUserId, group_id: 3 });
      imported++;
    }
    saveDb();
    res.json({ imported, master_siswa: db.master_siswa });
  });

  app.delete('/api/cbt2/siswa/:id', (req, res) => {
    const meta = getClientSession(req);
    if (!meta || meta.role !== 'admin') return res.status(403).json({ error: 'Forbidden' });
    const db = getDb();
    const id = Number(req.params.id);
    const item = db.master_siswa.find((s) => s.id_siswa === id);
    const relatedKelasSiswa = db.kelas_siswa.filter((ks) => ks.id_siswa === id);
    if (item && archiveCallback) {
      archiveCallback({
        entityType: 'cbt2_archive',
        categoryLabel: 'CBT 2 - Siswa',
        title: item.nama || item.nis,
        detail: `NIS: ${item.nis}, NISN: ${item.nisn || '-'}`,
        itemCount: 1 + relatedKelasSiswa.length,
        deletedBy: meta.role,
        payload: { tables: { master_siswa: [item], kelas_siswa: relatedKelasSiswa } },
      });
    }
    db.master_siswa = db.master_siswa.filter((s) => s.id_siswa !== id);
    db.kelas_siswa = db.kelas_siswa.filter((ks) => ks.id_siswa !== id);
    saveDb();
    res.json(db.master_siswa);
  });

  // --- GURU ---
  app.post('/api/cbt2/guru', (req, res) => {
    const meta = getClientSession(req);
    if (!meta || meta.role === 'siswa') return res.status(403).json({ error: 'Forbidden' });
    const db = getDb();
    const b = req.body;
    const activeTp = db.master_tp.find((t) => t.active === 1)?.id_tp ?? 3;
    const activeSmt = db.master_smt.find((s) => s.active === 1)?.id_smt ?? 1;
    let id_guru = Number(b.id_guru || 0);
    if (id_guru) {
      const idx = db.master_guru.findIndex((g) => g.id_guru === id_guru);
      if (idx >= 0) db.master_guru[idx] = { ...db.master_guru[idx], ...b, id_guru };
    } else {
      id_guru = nextId(db.master_guru, 'id_guru');
      const username = b.username || `guru${id_guru}`;
      const newUserId = nextId(db.users, 'id');
      db.users.push({
        id: newUserId,
        username,
        email: b.email || `${username}@cbt2.sch.id`,
        password_hash: bcrypt.hashSync(b.raw_password || 'guru123', 8),
        first_name: b.nama_guru,
        last_name: '',
        company: db.setting.sekolah,
        phone: b.no_hp || '',
        active: 1,
        created_on: Math.floor(Date.now() / 1000),
        last_login: null,
      });
      db.users_groups.push({ id: nextId(db.users_groups, 'id'), user_id: newUserId, group_id: 2 });
      db.users_profile.push({
        id_user: newUserId,
        nama_lengkap: b.nama_guru,
        jabatan: b.tgs_tambahan || 'Guru Mapel',
        level_access: 2,
        foto: '/cbt2/img/guru.png',
      });
      db.master_guru.push({
        id_guru,
        id_user: newUserId,
        nip: b.nip || '',
        nama_guru: b.nama_guru,
        email: b.email || `${username}@cbt2.sch.id`,
        kode_guru: b.kode_guru || `GR${String(id_guru).padStart(2, '0')}`,
        username,
        password: '',
        no_ktp: b.no_ktp || '', tempat_lahir: b.tempat_lahir || '', tgl_lahir: b.tgl_lahir || '',
        jenis_kelamin: b.jenis_kelamin || 'L', agama: b.agama || 'Islam', no_hp: b.no_hp || '',
        alamat_jalan: b.alamat_jalan || '', rt_rw: '', dusun: '', kelurahan: '', kecamatan: '', kabupaten: '', provinsi: '',
        kode_pos: null, kewarganegaraan: 'WNI', nuptk: b.nuptk || '', jenis_ptk: 'Guru Mapel',
        tgs_tambahan: b.tgs_tambahan || '', status_pegawai: b.status_pegawai || 'PNS', status_aktif: 'Aktif',
        status_nikah: '', tmt: '', keahlian_isyarat: 'Tidak', npwp: '', foto: '/cbt2/img/guru.png',
      });
    }
    if (b.id_jabatan) {
      const jid = `${id_guru}-${activeTp}-${activeSmt}`;
      const jIdx = db.jabatan_guru.findIndex((j) => j.id_jabatan_guru === jid);
      const jObj = {
        id_jabatan_guru: jid,
        id_guru,
        id_jabatan: Number(b.id_jabatan),
        id_kelas: Number(b.id_kelas_wali || 0),
        mapel_kelas: Array.isArray(b.mapel_kelas) ? b.mapel_kelas : [],
        ekstra_kelas: Array.isArray(b.ekstra_kelas) ? b.ekstra_kelas : [],
        id_tp: activeTp,
        id_smt: activeSmt,
      };
      if (jIdx >= 0) db.jabatan_guru[jIdx] = jObj;
      else db.jabatan_guru.push(jObj);
    }
    saveDb();
    res.json({ master_guru: db.master_guru, jabatan_guru: db.jabatan_guru });
  });

  app.delete('/api/cbt2/guru/:id', (req, res) => {
    const meta = getClientSession(req);
    if (!meta || meta.role !== 'admin') return res.status(403).json({ error: 'Forbidden' });
    const db = getDb();
    const id = Number(req.params.id);
    const item = db.master_guru.find((g) => g.id_guru === id);
    const relatedJabatan = db.jabatan_guru.filter((j) => j.id_guru === id);
    if (item && archiveCallback) {
      archiveCallback({
        entityType: 'cbt2_archive',
        categoryLabel: 'CBT 2 - Guru',
        title: item.nama_guru || item.username,
        detail: `NIP: ${item.nip || '-'}`,
        itemCount: 1 + relatedJabatan.length,
        deletedBy: meta.role,
        payload: { tables: { master_guru: [item], jabatan_guru: relatedJabatan } },
      });
    }
    db.master_guru = db.master_guru.filter((g) => g.id_guru !== id);
    db.jabatan_guru = db.jabatan_guru.filter((j) => j.id_guru !== id);
    saveDb();
    res.json(db.master_guru);
  });

  // --- E-LEARNING: JADWAL, MATERI, TUGAS, CATATAN, STRUKTUR ---
  app.post('/api/cbt2/kelas/jadwal', (req, res) => {
    const meta = getClientSession(req);
    if (!meta || meta.role === 'siswa') return res.status(403).json({ error: 'Forbidden' });
    const db = getDb();
    const { kbm, slots } = req.body;
    if (kbm) {
      const idx = db.kelas_jadwal_kbm.findIndex(
        (k) => k.id_kelas === kbm.id_kelas && k.id_tp === kbm.id_tp && k.id_smt === kbm.id_smt
      );
      if (idx >= 0) db.kelas_jadwal_kbm[idx] = { ...db.kelas_jadwal_kbm[idx], ...kbm };
      else db.kelas_jadwal_kbm.push({ ...kbm, id_kbm: nextId(db.kelas_jadwal_kbm, 'id_kbm') });
    }
    if (Array.isArray(slots)) {
      for (const s of slots) {
        const idx = db.kelas_jadwal_mapel.findIndex(
          (m) =>
            m.id_kelas === s.id_kelas &&
            m.id_hari === s.id_hari &&
            m.jam_ke === s.jam_ke &&
            m.id_tp === s.id_tp &&
            m.id_smt === s.id_smt
        );
        if (idx >= 0) db.kelas_jadwal_mapel[idx].id_mapel = Number(s.id_mapel);
        else {
          db.kelas_jadwal_mapel.push({
            id_jadwal: nextId(db.kelas_jadwal_mapel, 'id_jadwal'),
            id_tp: s.id_tp,
            id_smt: s.id_smt,
            id_kelas: s.id_kelas,
            id_hari: s.id_hari,
            jam_ke: s.jam_ke,
            id_mapel: Number(s.id_mapel),
          });
        }
      }
    }
    saveDb();
    res.json({ kelas_jadwal_kbm: db.kelas_jadwal_kbm, kelas_jadwal_mapel: db.kelas_jadwal_mapel });
  });

  app.post('/api/cbt2/kelas/materi', (req, res) => {
    const meta = getClientSession(req);
    if (!meta || meta.role === 'siswa') return res.status(403).json({ error: 'Forbidden' });
    const db = getDb();
    const b = req.body || {};
    const judul = typeof b.judul_materi === 'string' ? b.judul_materi.trim() : '';
    if (!judul) return res.status(400).json({ error: 'Judul materi/tugas wajib diisi.' });
    const activeTp = db.master_tp.find((t) => t.active === 1)?.id_tp ?? 3;
    const activeSmt = db.master_smt.find((s) => s.active === 1)?.id_smt ?? 1;
    const mapel = db.master_mapel.find((m) => m.id_mapel === Number(b.id_mapel));
    const parsedKelas: number[] = Array.isArray(b.materi_kelas)
      ? Array.from(new Set<number>(b.materi_kelas.map((x: unknown) => Number(x)).filter((n: number) => Number.isFinite(n) && n > 0)))
      : [1];
    if (b.id_materi) {
      const idx = db.kelas_materi.findIndex((m) => m.id_materi === Number(b.id_materi));
      if (idx >= 0) {
        const existing = db.kelas_materi[idx];
        db.kelas_materi[idx] = {
          ...existing,
          ...b,
          judul_materi: judul,
          isi_materi: typeof b.isi_materi === 'string' ? b.isi_materi : existing.isi_materi,
          id_mapel: Number(b.id_mapel || existing.id_mapel),
          id_guru: Number(b.id_guru || existing.id_guru),
          nama_guru: typeof b.nama_guru === 'string' ? b.nama_guru.trim() : (existing.nama_guru ?? ''),
          materi_kelas: parsedKelas.length > 0 ? parsedKelas : existing.materi_kelas,
          link_file: typeof b.link_file === 'string' ? b.link_file.trim() : existing.link_file,
          status: b.status !== undefined ? Number(b.status) : existing.status,
          kode_mapel: mapel?.kode ?? existing.kode_mapel,
          updated_on: nowTimestamp(),
        };
      }
    } else {
      const id_materi = nextId(db.kelas_materi, 'id_materi');
      const jenis = Number(b.jenis ?? 1) === 2 ? 2 : 1;
      db.kelas_materi.push({
        id_materi,
        id_tp: activeTp,
        id_smt: activeSmt,
        kode_materi: b.kode_materi || `${jenis === 2 ? 'TUG' : 'MAT'}-${mapel?.kode ?? 'MP'}-${String(id_materi).padStart(2, '0')}`,
        id_guru: Number(b.id_guru || 1),
        nama_guru: typeof b.nama_guru === 'string' ? b.nama_guru.trim() : '',
        materi_kelas: parsedKelas.length > 0 ? parsedKelas : [1],
        id_mapel: Number(b.id_mapel || 8),
        kode_mapel: mapel?.kode ?? 'MTK',
        judul_materi: judul,
        isi_materi: typeof b.isi_materi === 'string' ? b.isi_materi : '',
        file: Array.isArray(b.file) ? b.file : [],
        link_file: typeof b.link_file === 'string' ? b.link_file.trim() : '',
        tgl_mulai: b.tgl_mulai || nowTimestamp(),
        created_on: nowTimestamp(),
        updated_on: nowTimestamp(),
        status: Number(b.status ?? 1),
        youtube: typeof b.youtube === 'string' ? b.youtube.trim() : '',
        jenis: jenis as 1 | 2,
      });
    }
    saveDb();
    res.json(db.kelas_materi);
  });

  app.delete('/api/cbt2/kelas/materi/:id', (req, res) => {
    const meta = getClientSession(req);
    if (!meta || meta.role === 'siswa') return res.status(403).json({ error: 'Forbidden' });
    const db = getDb();
    const id = Number(req.params.id);
    const item = db.kelas_materi.find((m) => m.id_materi === id);
    const relatedJadwal = db.kelas_jadwal_materi.filter((k) => k.id_materi === id);
    if (item && archiveCallback) {
      archiveCallback({
        entityType: 'cbt2_archive',
        categoryLabel: item.jenis === 2 ? 'CBT 2 - Tugas' : 'CBT 2 - Materi',
        title: item.judul_materi || item.kode_materi || `Materi #${id}`,
        detail: `Kode: ${item.kode_materi || '-'} (${relatedJadwal.length} jadwal)`,
        itemCount: 1 + relatedJadwal.length,
        deletedBy: meta.role,
        payload: { tables: { kelas_materi: [item], kelas_jadwal_materi: relatedJadwal } },
      });
    }
    db.kelas_materi = db.kelas_materi.filter((m) => m.id_materi !== id);
    db.kelas_jadwal_materi = db.kelas_jadwal_materi.filter((k) => k.id_materi !== id);
    saveDb();
    res.json({ kelas_materi: db.kelas_materi, kelas_jadwal_materi: db.kelas_jadwal_materi });
  });

  app.post('/api/cbt2/kelas/jadwal-materi', (req, res) => {
    const meta = getClientSession(req);
    if (!meta || meta.role === 'siswa') return res.status(403).json({ error: 'Forbidden' });
    const db = getDb();
    const b = req.body || {};
    const idMateri = Number(b.id_materi);
    const rawKelasList: unknown[] = Array.isArray(b.id_kelas_list)
      ? b.id_kelas_list
      : b.id_kelas !== undefined
        ? [b.id_kelas]
        : [];
    const idKelasList: number[] = Array.from(
      new Set<number>(
        rawKelasList
          .map((val) => Number(val))
          .filter((num) => Number.isFinite(num) && num > 0)
      )
    );
    const jadwalTgl = typeof b.jadwal_materi === 'string' ? b.jadwal_materi.trim() : '';
    const tglKey = jadwalTgl.slice(0, 10);
    if (!idMateri || idKelasList.length === 0 || !tglKey) {
      return res.status(400).json({ error: 'Materi/tugas, minimal satu kelas tujuan, dan tanggal jadwal wajib diisi.' });
    }

    const mat = db.kelas_materi.find((m) => m.id_materi === idMateri);
    const activeTp = db.master_tp.find((t) => t.active === 1)?.id_tp ?? 3;
    const activeSmt = db.master_smt.find((s) => s.active === 1)?.id_smt ?? 1;
    const idMapel = Number(b.id_mapel || mat?.id_mapel || 0);
    const jenis = (Number(b.jenis ?? mat?.jenis ?? 1) === 2 ? 2 : 1) as 1 | 2;
    const editKjm = typeof b.id_kjm === 'string' && b.id_kjm.trim() ? b.id_kjm.trim() : '';
    const rawReplaceIds: unknown[] = Array.isArray(b.replace_kjm_ids) ? b.replace_kjm_ids : [];
    const replaceIdSet = new Set<string>(
      rawReplaceIds.map((v) => String(v || '').trim()).filter(Boolean)
    );
    if (editKjm) replaceIdSet.add(editKjm);

    const existingGroupRows = db.kelas_jadwal_materi.filter(
      (k) =>
        replaceIdSet.has(String(k.id_kjm)) ||
        (k.id_materi === idMateri && String(k.jadwal_materi || '').slice(0, 10) === tglKey)
    );
    const preservedIdByKelas = new Map<number, string>();
    for (const row of existingGroupRows) {
      if (!preservedIdByKelas.has(row.id_kelas)) {
        preservedIdByKelas.set(row.id_kelas, String(row.id_kjm));
      }
    }

    const removeSet = new Set<string>(existingGroupRows.map((r) => String(r.id_kjm)));
    const remainingRows = db.kelas_jadwal_materi.filter((k) => !removeSet.has(String(k.id_kjm)));
    const now = Date.now();

    const nextGroupRows = idKelasList.map((idKelas, idxPos) => ({
      id_kjm: preservedIdByKelas.get(idKelas) || `kjm-${idMateri}-${idKelas}-${now}-${idxPos}`,
      id_tp: activeTp,
      id_smt: activeSmt,
      id_materi: idMateri,
      id_mapel: idMapel,
      id_kelas: idKelas,
      jadwal_materi: jadwalTgl,
      jenis,
    }));

    db.kelas_jadwal_materi = [...remainingRows, ...nextGroupRows];
    saveDb();
    res.json(db.kelas_jadwal_materi);
  });

  app.post('/api/cbt2/kelas/jadwal-materi/delete-group', (req, res) => {
    const meta = getClientSession(req);
    if (!meta || meta.role === 'siswa') return res.status(403).json({ error: 'Forbidden' });
    const db = getDb();
    const rawIds: unknown[] = Array.isArray(req.body?.id_kjm_list) ? req.body.id_kjm_list : [];
    const idSet = new Set<string>(rawIds.map((v) => String(v || '').trim()).filter(Boolean));
    if (idSet.size === 0) {
      return res.status(400).json({ error: 'Daftar jadwal yang dihapus tidak boleh kosong.' });
    }
    const removed = db.kelas_jadwal_materi.filter((k) => idSet.has(String(k.id_kjm)));
    if (removed.length > 0 && archiveCallback) {
      const mat = db.kelas_materi.find((m) => m.id_materi === removed[0].id_materi);
      archiveCallback({
        entityType: 'cbt2_archive',
        categoryLabel: 'CBT 2 - Jadwal Materi/Tugas',
        title: `${mat?.judul_materi || `Materi #${removed[0].id_materi}`} (${removed.length} kelas)`,
        detail: `Tanggal: ${String(removed[0].jadwal_materi || '').slice(0, 10) || '-'}`,
        itemCount: removed.length,
        deletedBy: meta.role,
        payload: { tables: { kelas_jadwal_materi: removed } },
      });
    }
    db.kelas_jadwal_materi = db.kelas_jadwal_materi.filter((k) => !idSet.has(String(k.id_kjm)));
    saveDb();
    res.json(db.kelas_jadwal_materi);
  });

  app.delete('/api/cbt2/kelas/jadwal-materi/:id', (req, res) => {
    const meta = getClientSession(req);
    if (!meta || meta.role === 'siswa') return res.status(403).json({ error: 'Forbidden' });
    const db = getDb();
    const id = String(req.params.id || '').trim();
    const item = db.kelas_jadwal_materi.find((k) => String(k.id_kjm) === id);
    if (item && archiveCallback) {
      const mat = db.kelas_materi.find((m) => m.id_materi === item.id_materi);
      archiveCallback({
        entityType: 'cbt2_archive',
        categoryLabel: 'CBT 2 - Jadwal Materi/Tugas',
        title: mat?.judul_materi || `Jadwal ${id}`,
        detail: `Tanggal: ${String(item.jadwal_materi || '').slice(0, 10) || '-'}`,
        itemCount: 1,
        deletedBy: meta.role,
        payload: { tables: { kelas_jadwal_materi: [item] } },
      });
    }
    db.kelas_jadwal_materi = db.kelas_jadwal_materi.filter((k) => String(k.id_kjm) !== id);
    saveDb();
    res.json(db.kelas_jadwal_materi);
  });

  app.post('/api/cbt2/kelas/log-materi', (req, res) => {
    const meta = getClientSession(req);
    if (!meta) return res.status(401).json({ error: 'Unauthorized' });
    const db = getDb();
    const b = req.body;
    const existing = db.log_materi.find(
      (l) => l.id_siswa === Number(b.id_siswa) && l.id_materi === String(b.id_materi)
    );
    if (existing) {
      if (b.text !== undefined) existing.text = b.text;
      if (b.nilai !== undefined) existing.nilai = String(b.nilai);
      if (b.catatan !== undefined) existing.catatan = b.catatan;
      if (b.log_type !== undefined) existing.log_type = Number(b.log_type);
      existing.finish_time = nowTimestamp();
    } else {
      db.log_materi.push({
        id_log: `log-${b.id_siswa}-${Date.now()}`,
        log_time: nowTimestamp(),
        id_siswa: Number(b.id_siswa),
        jam_ke: Number(b.jam_ke ?? 1),
        id_materi: String(b.id_materi),
        id_mapel: Number(b.id_mapel ?? 0),
        log_type: Number(b.log_type ?? 2),
        log_desc: b.log_desc || 'Mengakses / mengumpulkan tugas',
        text: b.text || '',
        file: b.file || [],
        nilai: b.nilai !== undefined ? String(b.nilai) : '',
        catatan: b.catatan || '',
        address: req.ip || '127.0.0.1',
        agent: 'Browser',
        device: 'Web',
        finish_time: nowTimestamp(),
      });
    }
    saveDb();
    res.json(db.log_materi);
  });

  app.post('/api/cbt2/kelas/log-materi/reset', (req, res) => {
    const meta = getClientSession(req);
    if (!meta || meta.role === 'siswa') return res.status(403).json({ error: 'Forbidden' });
    const db = getDb();
    const b = (req.body || {}) as { id_mapel?: number; id_kelas?: number | null; scope?: 'kelas' | 'all' };

    const reqMapelId = Number(b.id_mapel || 0);
    const matematikaMapels = db.master_mapel.filter(
      (m) =>
        /matematika/i.test(String(m.nama_mapel || '')) ||
        /^(mat|mtk)\b/i.test(String(m.kode || ''))
    );

    const targetMapelIds = new Set<number>();
    if (reqMapelId > 0) {
      targetMapelIds.add(reqMapelId);
    } else if (matematikaMapels.length > 0) {
      for (const m of matematikaMapels) targetMapelIds.add(Number(m.id_mapel));
    } else {
      targetMapelIds.add(8);
    }

    const reqKelasId = Number(b.id_kelas || 0);
    const scopeMode = b.scope === 'kelas' && reqKelasId > 0 ? 'kelas' : 'all';
    const studentIdSet = new Set<number>();
    let kelasLabel = '';

    if (scopeMode === 'kelas') {
      const activeTp = db.master_tp.find((t) => t.active === 1)?.id_tp ?? 3;
      const kelasObj = db.master_kelas.find((k) => Number(k.id_kelas) === reqKelasId);
      kelasLabel = kelasObj?.nama_kelas ? ` (${kelasObj.nama_kelas})` : ` (Kelas #${reqKelasId})`;
      const tpRows = db.kelas_siswa.filter((ks) => Number(ks.id_kelas) === reqKelasId && Number(ks.id_tp) === activeTp);
      const sourceRows = tpRows.length > 0 ? tpRows : db.kelas_siswa.filter((ks) => Number(ks.id_kelas) === reqKelasId);
      for (const ks of sourceRows) {
        if (Number(ks.id_siswa) > 0) studentIdSet.add(Number(ks.id_siswa));
      }
      if (kelasObj && Array.isArray(kelasObj.jumlah_siswa)) {
        for (const sid of kelasObj.jumlah_siswa) {
          if (Number(sid) > 0) studentIdSet.add(Number(sid));
        }
      }
    }

    const removedLogs = db.log_materi.filter((l) => {
      if (!targetMapelIds.has(Number(l.id_mapel || 0))) return false;
      if (scopeMode === 'kelas') return studentIdSet.has(Number(l.id_siswa || 0));
      return true;
    });

    if (removedLogs.length > 0) {
      const mapelObj = db.master_mapel.find((m) => targetMapelIds.has(Number(m.id_mapel)));
      const mapelName = mapelObj?.nama_mapel || 'Matematika';
      if (archiveCallback) {
        archiveCallback({
          entityType: 'cbt2_archive',
          categoryLabel: 'CBT 2 - Reset Nilai Harian',
          title: `Nilai Harian ${mapelName}${scopeMode === 'kelas' ? kelasLabel : ' (Semua Kelas)'}`,
          detail: `${removedLogs.length} data nilai harian direset`,
          itemCount: removedLogs.length,
          deletedBy: meta.role,
          payload: { tables: { log_materi: removedLogs } },
        });
      }
      const removedIds = new Set(removedLogs.map((l) => String(l.id_log)));
      db.log_materi = db.log_materi.filter((l) => !removedIds.has(String(l.id_log)));
      saveDb();
    }

    res.json({
      ok: true,
      resetCount: removedLogs.length,
      scope: scopeMode,
      log_materi: db.log_materi,
    });
  });

  app.post('/api/cbt2/kelas/catatan', (req, res) => {
    const meta = getClientSession(req);
    if (!meta || meta.role === 'siswa') return res.status(403).json({ error: 'Forbidden' });
    const db = getDb();
    const b = req.body || {};
    const targetKelasId = Number(b.id_kelas || 0);
    const targetKelas = db.master_kelas.find((k) => Number(k.id_kelas) === targetKelasId);
    if (!targetKelas || targetKelasId <= 0) {
      return res.status(400).json({ error: 'Kelas tujuan wajib dipilih dengan benar.' });
    }
    const text = String(b.text || '').trim();
    if (!text) {
      return res.status(400).json({ error: 'Isi catatan tidak boleh kosong.' });
    }
    const requestedSiswaId = b.id_siswa ? Number(b.id_siswa) : 0;
    let targetSiswaId: number | null = null;
    if (requestedSiswaId > 0) {
      const siswaKelasIds = resolveSiswaKelasIds(db, requestedSiswaId);
      if (!siswaKelasIds.has(targetKelasId)) {
        return res.status(400).json({ error: 'Siswa yang dipilih tidak terdaftar di kelas tujuan tersebut.' });
      }
      targetSiswaId = requestedSiswaId;
    }
    const noteType = targetSiswaId ? 2 : 1;
    const rawLevel = String(b.level ?? '1');
    const level = ['1', '2', '3', '4'].includes(rawLevel) ? rawLevel : '1';
    const activeTp = db.master_tp.find((t) => t.active === 1)?.id_tp ?? 3;
    const activeSmt = db.master_smt.find((s) => s.active === 1)?.id_smt ?? 1;
    if (b.scope === 'wali') {
      db.kelas_catatan_wali.unshift({
        id_catatan: nextId(db.kelas_catatan_wali, 'id_catatan'),
        id_tp: activeTp, id_smt: activeSmt,
        type: noteType,
        level,
        tgl: nowTimestamp(),
        id_siswa: targetSiswaId,
        id_kelas: targetKelasId,
        text,
        readed: '0', reading: [], jml: 0,
      });
    } else {
      db.kelas_catatan_mapel.unshift({
        id_catatan: nextId(db.kelas_catatan_mapel, 'id_catatan'),
        id_tp: activeTp, id_smt: activeSmt,
        type: noteType,
        id_siswa: targetSiswaId,
        id_mapel: Number(b.id_mapel ?? 8),
        id_kelas: targetKelasId,
        id_guru: Number(b.id_guru ?? 1),
        level,
        tgl: nowTimestamp(),
        text,
        readed: '0', reading: [], jml: 0,
      });
    }
    saveDb();
    res.json({ ok: true, kelas_catatan_mapel: db.kelas_catatan_mapel, kelas_catatan_wali: db.kelas_catatan_wali });
  });

  app.delete('/api/cbt2/kelas/catatan/:scope/:id', (req, res) => {
    const meta = getClientSession(req);
    if (!meta || meta.role === 'siswa') return res.status(403).json({ error: 'Forbidden' });
    const db = getDb();
    const id = Number(req.params.id);
    if (req.params.scope === 'wali') {
      const item = db.kelas_catatan_wali.find((c) => c.id_catatan === id);
      if (item && archiveCallback) {
        archiveCallback({
          entityType: 'cbt2_archive',
          categoryLabel: 'CBT 2 - Catatan Wali',
          title: `Catatan Wali #${id}`,
          detail: String(item.text || '').slice(0, 100),
          itemCount: 1,
          deletedBy: meta.role,
          payload: { tables: { kelas_catatan_wali: [item] } },
        });
      }
      db.kelas_catatan_wali = db.kelas_catatan_wali.filter((c) => c.id_catatan !== id);
    } else {
      const item = db.kelas_catatan_mapel.find((c) => c.id_catatan === id);
      if (item && archiveCallback) {
        archiveCallback({
          entityType: 'cbt2_archive',
          categoryLabel: 'CBT 2 - Catatan Mapel',
          title: `Catatan Mapel #${id}`,
          detail: String(item.text || '').slice(0, 100),
          itemCount: 1,
          deletedBy: meta.role,
          payload: { tables: { kelas_catatan_mapel: [item] } },
        });
      }
      db.kelas_catatan_mapel = db.kelas_catatan_mapel.filter((c) => c.id_catatan !== id);
    }
    saveDb();
    res.json({ kelas_catatan_mapel: db.kelas_catatan_mapel, kelas_catatan_wali: db.kelas_catatan_wali });
  });

  app.post('/api/cbt2/kelas/struktur', (req, res) => {
    const meta = getClientSession(req);
    if (!meta || meta.role === 'siswa') return res.status(403).json({ error: 'Forbidden' });
    const db = getDb();
    const b = req.body;
    const idx = db.kelas_struktur.findIndex((s) => s.id_kelas === Number(b.id_kelas));
    if (idx >= 0) db.kelas_struktur[idx] = b;
    else db.kelas_struktur.push(b);
    saveDb();
    res.json(db.kelas_struktur);
  });

  // --- CBT MASTER & CONFIG ---
  app.post('/api/cbt2/cbt/jenis', (req, res) => {
    const meta = getClientSession(req);
    if (!meta || meta.role !== 'admin') return res.status(403).json({ error: 'Forbidden' });
    const db = getDb();
    const b = req.body;
    if (b.id_jenis) {
      const idx = db.cbt_jenis.findIndex((j) => j.id_jenis === Number(b.id_jenis));
      if (idx >= 0) db.cbt_jenis[idx] = { ...db.cbt_jenis[idx], ...b };
    } else {
      db.cbt_jenis.push({ id_jenis: nextId(db.cbt_jenis, 'id_jenis'), nama_jenis: b.nama_jenis, kode_jenis: b.kode_jenis });
    }
    saveDb();
    res.json(db.cbt_jenis);
  });

  app.delete('/api/cbt2/cbt/jenis/:id', (req, res) => {
    const meta = getClientSession(req);
    if (!meta || meta.role !== 'admin') return res.status(403).json({ error: 'Forbidden' });
    const db = getDb();
    const id = Number(req.params.id);
    const item = db.cbt_jenis.find((j) => j.id_jenis === id);
    if (item && archiveCallback) {
      archiveCallback({
        entityType: 'cbt2_archive',
        categoryLabel: 'CBT 2 - Jenis Ujian',
        title: item.nama_jenis || item.kode_jenis || `Jenis #${id}`,
        detail: `Kode: ${item.kode_jenis || '-'}`,
        itemCount: 1,
        deletedBy: meta.role,
        payload: { tables: { cbt_jenis: [item] } },
      });
    }
    db.cbt_jenis = db.cbt_jenis.filter((j) => j.id_jenis !== id);
    saveDb();
    res.json(db.cbt_jenis);
  });

  app.post('/api/cbt2/cbt/sesi', (req, res) => {
    const meta = getClientSession(req);
    if (!meta || meta.role !== 'admin') return res.status(403).json({ error: 'Forbidden' });
    const db = getDb();
    const b = req.body;
    if (b.id_sesi) {
      const idx = db.cbt_sesi.findIndex((s) => s.id_sesi === Number(b.id_sesi));
      if (idx >= 0) db.cbt_sesi[idx] = { ...db.cbt_sesi[idx], ...b };
    } else {
      db.cbt_sesi.push({
        id_sesi: nextId(db.cbt_sesi, 'id_sesi'),
        nama_sesi: b.nama_sesi,
        kode_sesi: b.kode_sesi,
        waktu_mulai: b.waktu_mulai,
        waktu_akhir: b.waktu_akhir,
        aktif: Number(b.aktif ?? 1),
      });
    }
    saveDb();
    res.json(db.cbt_sesi);
  });

  app.delete('/api/cbt2/cbt/sesi/:id', (req, res) => {
    const meta = getClientSession(req);
    if (!meta || meta.role !== 'admin') return res.status(403).json({ error: 'Forbidden' });
    const db = getDb();
    const id = Number(req.params.id);
    const item = db.cbt_sesi.find((s) => s.id_sesi === id);
    if (item && archiveCallback) {
      archiveCallback({
        entityType: 'cbt2_archive',
        categoryLabel: 'CBT 2 - Sesi Ujian',
        title: item.nama_sesi || item.kode_sesi || `Sesi #${id}`,
        detail: `${item.waktu_mulai || '-'} s/d ${item.waktu_akhir || '-'}`,
        itemCount: 1,
        deletedBy: meta.role,
        payload: { tables: { cbt_sesi: [item] } },
      });
    }
    db.cbt_sesi = db.cbt_sesi.filter((s) => s.id_sesi !== id);
    saveDb();
    res.json(db.cbt_sesi);
  });

  app.post('/api/cbt2/cbt/ruang', (req, res) => {
    const meta = getClientSession(req);
    if (!meta || meta.role !== 'admin') return res.status(403).json({ error: 'Forbidden' });
    const db = getDb();
    const b = req.body;
    if (b.id_ruang) {
      const idx = db.cbt_ruang.findIndex((r) => r.id_ruang === Number(b.id_ruang));
      if (idx >= 0) db.cbt_ruang[idx] = { ...db.cbt_ruang[idx], ...b };
    } else {
      db.cbt_ruang.push({ id_ruang: nextId(db.cbt_ruang, 'id_ruang'), nama_ruang: b.nama_ruang, kode_ruang: b.kode_ruang });
    }
    saveDb();
    res.json(db.cbt_ruang);
  });

  app.delete('/api/cbt2/cbt/ruang/:id', (req, res) => {
    const meta = getClientSession(req);
    if (!meta || meta.role !== 'admin') return res.status(403).json({ error: 'Forbidden' });
    const db = getDb();
    const id = Number(req.params.id);
    const item = db.cbt_ruang.find((r) => r.id_ruang === id);
    if (item && archiveCallback) {
      archiveCallback({
        entityType: 'cbt2_archive',
        categoryLabel: 'CBT 2 - Ruang Ujian',
        title: item.nama_ruang || item.kode_ruang || `Ruang #${id}`,
        detail: `Kode: ${item.kode_ruang || '-'}`,
        itemCount: 1,
        deletedBy: meta.role,
        payload: { tables: { cbt_ruang: [item] } },
      });
    }
    db.cbt_ruang = db.cbt_ruang.filter((r) => r.id_ruang !== id);
    saveDb();
    res.json(db.cbt_ruang);
  });

  app.post('/api/cbt2/cbt/sesi-siswa', (req, res) => {
    const meta = getClientSession(req);
    if (!meta || meta.role !== 'admin') return res.status(403).json({ error: 'Forbidden' });
    const db = getDb();
    const activeTp = db.master_tp.find((t) => t.active === 1)?.id_tp ?? 3;
    const activeSmt = db.master_smt.find((s) => s.active === 1)?.id_smt ?? 1;
    const { items } = req.body as { items: Array<{ siswa_id: number; kelas_id: number; ruang_id: number; sesi_id: number }> };
    for (const item of items) {
      const idx = db.cbt_sesi_siswa.findIndex((ss) => ss.siswa_id === item.siswa_id && ss.tp_id === activeTp);
      const record = { ...item, tp_id: activeTp, smt_id: activeSmt };
      if (idx >= 0) db.cbt_sesi_siswa[idx] = record;
      else db.cbt_sesi_siswa.push(record);
    }
    saveDb();
    res.json(db.cbt_sesi_siswa);
  });

  app.post('/api/cbt2/cbt/nomor-peserta', (req, res) => {
    const meta = getClientSession(req);
    if (!meta || meta.role !== 'admin') return res.status(403).json({ error: 'Forbidden' });
    const db = getDb();
    const activeTp = db.master_tp.find((t) => t.active === 1)?.id_tp ?? 3;
    const activeSmt = db.master_smt.find((s) => s.active === 1)?.id_smt ?? 1;
    const { items } = req.body as { items: Array<{ id_siswa: number; nomor_peserta: string }> };
    for (const item of items) {
      const idx = db.cbt_nomor_peserta.findIndex((n) => n.id_siswa === item.id_siswa && n.id_tp === activeTp);
      if (idx >= 0) db.cbt_nomor_peserta[idx].nomor_peserta = item.nomor_peserta;
      else {
        db.cbt_nomor_peserta.push({
          id_nomor: nextId(db.cbt_nomor_peserta, 'id_nomor'),
          id_siswa: item.id_siswa,
          id_tp: activeTp,
          id_smt: activeSmt,
          nomor_peserta: item.nomor_peserta,
        });
      }
    }
    saveDb();
    res.json(db.cbt_nomor_peserta);
  });

  // --- BANK SOAL & SOAL ---
  app.post('/api/cbt2/cbt/bank-soal', (req, res) => {
    const meta = getClientSession(req);
    if (!meta || meta.role === 'siswa') return res.status(403).json({ error: 'Forbidden' });
    const db = getDb();
    const b = req.body;
    const activeTp = db.master_tp.find((t) => t.active === 1)?.id_tp ?? 3;
    const activeSmt = db.master_smt.find((s) => s.active === 1)?.id_smt ?? 1;
    if (b.id_bank) {
      const idx = db.cbt_bank_soal.findIndex((x) => x.id_bank === Number(b.id_bank));
      if (idx >= 0) {
        const prev = db.cbt_bank_soal[idx];
        db.cbt_bank_soal[idx] = {
          ...prev,
          ...b,
          bobot_pg: Math.max(0, Number(b.bobot_pg ?? prev.bobot_pg ?? 0)),
          bobot_kompleks: Math.max(0, Number(b.bobot_kompleks ?? prev.bobot_kompleks ?? 0)),
          bobot_jodohkan: Math.max(0, Number(b.bobot_jodohkan ?? prev.bobot_jodohkan ?? 0)),
          bobot_isian: Math.max(0, Number(b.bobot_isian ?? prev.bobot_isian ?? 0)),
          bobot_esai: Math.max(0, Number(b.bobot_esai ?? prev.bobot_esai ?? 0)),
          date: nowTimestamp(),
        };
      }
    } else {
      const id_bank = nextId(db.cbt_bank_soal, 'id_bank');
      const authGuru =
        meta.role === 'guru'
          ? db.master_guru.find((g) => g.id_user === meta.userId)
          : undefined;
      const requestedLevel = String(b.bank_level ?? (db.level_kelas[0]?.level || '7'));
      const levelKelasIds = db.master_kelas
        .filter((k) => String(k.level_id) === requestedLevel.trim())
        .map((k) => k.id_kelas);
      const fallbackKelasIds =
        levelKelasIds.length > 0
          ? levelKelasIds
          : db.master_kelas.map((k) => k.id_kelas);
      const resolvedBankKelas =
        Array.isArray(b.bank_kelas) && b.bank_kelas.length > 0
          ? b.bank_kelas.map((id: unknown) => Number(id)).filter((id: number) => Number.isFinite(id) && id > 0)
          : fallbackKelasIds.length > 0
            ? fallbackKelasIds
            : [1];
      db.cbt_bank_soal.push({
        id_bank,
        bank_jenis_id: Number(b.bank_jenis_id ?? 3),
        bank_kode: b.bank_kode || `BANK-${id_bank}`,
        bank_level: requestedLevel,
        bank_kelas: resolvedBankKelas,
        bank_mapel_id: Number(b.bank_mapel_id ?? 8),
        bank_jurusan_id: Number(b.bank_jurusan_id ?? 0),
        bank_guru_id: Number(b.bank_guru_id || 0) > 0 ? Number(b.bank_guru_id) : (authGuru?.id_guru ?? db.master_guru[0]?.id_guru ?? 1),
        bank_nama: b.bank_nama || b.bank_kode,
        kkm: Number(b.kkm ?? 75),
        jml_soal: Number(b.jml_soal ?? 0),
        jml_esai: Number(b.jml_esai ?? 0),
        tampil_pg: Number(b.tampil_pg ?? 0),
        tampil_esai: Number(b.tampil_esai ?? 0),
        bobot_pg: Number(b.bobot_pg ?? 60),
        bobot_esai: Number(b.bobot_esai ?? 40),
        opsi: Number(b.opsi ?? 4),
        date: nowTimestamp(),
        status: Number(b.status ?? 1),
        soal_agama: b.soal_agama || '-',
        id_tp: activeTp,
        id_smt: activeSmt,
        deskripsi: b.deskripsi || '',
        jml_kompleks: Number(b.jml_kompleks ?? 0),
        tampil_kompleks: Number(b.tampil_kompleks ?? 0),
        bobot_kompleks: Number(b.bobot_kompleks ?? 0),
        jml_jodohkan: Number(b.jml_jodohkan ?? 0),
        tampil_jodohkan: Number(b.tampil_jodohkan ?? 0),
        bobot_jodohkan: Number(b.bobot_jodohkan ?? 0),
        jml_isian: Number(b.jml_isian ?? 0),
        tampil_isian: Number(b.tampil_isian ?? 0),
        bobot_isian: Number(b.bobot_isian ?? 0),
        status_soal: 1,
      });
    }
    saveDb();
    res.json(db.cbt_bank_soal);
  });

  app.delete('/api/cbt2/cbt/bank-soal/:id', (req, res) => {
    const meta = getClientSession(req);
    if (!meta || meta.role === 'siswa') return res.status(403).json({ error: 'Forbidden' });
    const db = getDb();
    const id = Number(req.params.id);
    const bank = db.cbt_bank_soal.find((b) => b.id_bank === id);
    if (bank && archiveCallback) {
      const soals = db.cbt_soal.filter((s) => s.bank_id === id);
      archiveCallback({
        entityType: 'cbt2_archive',
        categoryLabel: 'CBT 2 - Bank Soal',
        title: bank.bank_nama || bank.bank_kode || `Bank Soal #${id}`,
        detail: `Kode: ${bank.bank_kode} (${soals.length} soal)`,
        itemCount: 1 + soals.length,
        deletedBy: meta.role,
        payload: { tables: { cbt_bank_soal: [bank], cbt_soal: soals } },
      });
    }
    db.cbt_bank_soal = db.cbt_bank_soal.filter((b) => b.id_bank !== id);
    db.cbt_soal = db.cbt_soal.filter((s) => s.bank_id !== id);
    saveDb();
    res.json({ cbt_bank_soal: db.cbt_bank_soal, cbt_soal: db.cbt_soal });
  });

  app.post('/api/cbt2/cbt/soal', (req, res) => {
    const meta = getClientSession(req);
    if (!meta || meta.role === 'siswa') return res.status(403).json({ error: 'Forbidden' });
    const db = getDb();
    const b = req.body;
    const nowSec = Math.floor(Date.now() / 1000);
    if (b.id_soal) {
      const idx = db.cbt_soal.findIndex((s) => s.id_soal === Number(b.id_soal));
      if (idx >= 0) db.cbt_soal[idx] = { ...db.cbt_soal[idx], ...b, updated_on: nowSec };
    } else {
      const bank = db.cbt_bank_soal.find((bk) => bk.id_bank === Number(b.bank_id));
      const sameTypeCount = db.cbt_soal.filter((s) => s.bank_id === Number(b.bank_id) && s.jenis === Number(b.jenis)).length;
      db.cbt_soal.push({
        id_soal: nextId(db.cbt_soal, 'id_soal'),
        bank_id: Number(b.bank_id),
        mapel_id: bank?.bank_mapel_id ?? Number(b.mapel_id ?? 8),
        jenis: Number(b.jenis) as 1 | 2 | 3 | 4 | 5,
        nomor_soal: Number(b.nomor_soal ?? sameTypeCount + 1),
        file: b.file || null, file1: b.file1 || null, tipe_file: b.tipe_file || null,
        soal: b.soal,
        opsi_a: b.opsi_a || '', opsi_b: b.opsi_b || '', opsi_c: b.opsi_c || '', opsi_d: b.opsi_d || '', opsi_e: b.opsi_e || '',
        file_a: b.file_a || null, file_b: b.file_b || null, file_c: b.file_c || null, file_d: b.file_d || null, file_e: b.file_e || null,
        jawaban: b.jawaban || '',
        created_on: nowSec, updated_on: nowSec,
        tampilkan: Number(b.tampilkan ?? 1),
        deskripsi: b.deskripsi || '',
        kesulitan: Number(b.kesulitan ?? 2),
        timer: Number(b.timer ?? 0), timer_menit: Number(b.timer_menit ?? 0),
      });
    }
    // Sync counts on bank
    syncBankQuestionCounts(db, Number(b.bank_id));
    saveDb();
    res.json({ cbt_soal: db.cbt_soal, cbt_bank_soal: db.cbt_bank_soal });
  });

  app.get('/api/cbt2/cbt/format-doc/:kind', (req, res) => {
    const kind = String(req.params.kind || '').toLowerCase();
    const filename = kind === 'pg' ? 'format_soal.docx' : kind === 'akm' ? 'format_soal_akm.docx' : '';
    if (!filename) return res.status(404).json({ error: 'Format dokumen tidak ditemukan.' });
    const filePath = path.resolve(process.cwd(), 'public', 'cbt2', 'format', filename);
    if (!fs.existsSync(filePath)) {
      return res.status(404).json({ error: 'File template tidak tersedia di server.' });
    }
    res.setHeader(
      'Content-Type',
      'application/vnd.openxmlformats-officedocument.wordprocessingml.document'
    );
    res.setHeader('Content-Disposition', `attachment; filename="${filename}"`);
    return res.sendFile(filePath);
  });

  app.post('/api/cbt2/cbt/bank-soal/preview-doc', async (req, res) => {
    const meta = getClientSession(req);
    if (!meta || meta.role === 'siswa') return res.status(403).json({ error: 'Forbidden' });
    try {
      const { fileName, fileBase64 } = req.body as { fileName?: string; fileBase64?: string };
      if (!fileName || !fileBase64) {
        return res.status(400).json({ error: 'File dokumen belum dipilih.' });
      }
      const cleanB64 = String(fileBase64).includes(',')
        ? String(fileBase64).split(',').pop() || ''
        : String(fileBase64);
      const buffer = Buffer.from(cleanB64, 'base64');
      if (buffer.length === 0) {
        return res.status(400).json({ error: 'Isi file kosong atau tidak valid.' });
      }
      if (buffer.length > 15 * 1024 * 1024) {
        return res.status(400).json({ error: 'Ukuran file maksimal 15 MB.' });
      }
      const result = await parseDocumentToQuestions(String(fileName), buffer);
      return res.json(result);
    } catch (err) {
      const message = err instanceof Error ? err.message : 'Gagal membaca file dokumen.';
      return res.status(400).json({ error: message });
    }
  });

  app.post('/api/cbt2/cbt/bank-soal/:id/import-doc', async (req, res) => {
    const meta = getClientSession(req);
    if (!meta || meta.role === 'siswa') return res.status(403).json({ error: 'Forbidden' });
    const db = getDb();
    const bankId = Number(req.params.id);
    const bank = db.cbt_bank_soal.find((bk) => bk.id_bank === bankId);
    if (!bank) return res.status(404).json({ error: 'Bank soal tidak ditemukan.' });

    try {
      const body = req.body as {
        mode?: 'append' | 'replace';
        items?: ParsedDocQuestion[];
        fileName?: string;
        fileBase64?: string;
      };
      let parsedItems = Array.isArray(body.items) ? body.items : [];
      if (parsedItems.length === 0 && body.fileName && body.fileBase64) {
        const cleanB64 = String(body.fileBase64).includes(',')
          ? String(body.fileBase64).split(',').pop() || ''
          : String(body.fileBase64);
        const buffer = Buffer.from(cleanB64, 'base64');
        const parsed = await parseDocumentToQuestions(String(body.fileName), buffer);
        parsedItems = parsed.items;
      }

      if (parsedItems.length === 0) {
        return res.status(400).json({ error: 'Tidak ada soal yang dipilih untuk diimpor.' });
      }

      if (body.mode === 'replace') {
        const replacedSoals = db.cbt_soal.filter((s) => s.bank_id === bankId);
        if (replacedSoals.length > 0 && archiveCallback) {
          archiveCallback({
            entityType: 'cbt2_archive',
            categoryLabel: 'CBT 2 - Soal (Diganti Import)',
            title: `Ganti ${replacedSoals.length} soal pada ${bank.bank_nama || bank.bank_kode}`,
            detail: `Bank ID: ${bankId}`,
            itemCount: replacedSoals.length,
            deletedBy: meta.role,
            payload: { tables: { cbt_soal: replacedSoals } },
          });
        }
        db.cbt_soal = db.cbt_soal.filter((s) => s.bank_id !== bankId);
        bank.tampil_pg = 0;
        bank.tampil_kompleks = 0;
        bank.tampil_jodohkan = 0;
        bank.tampil_isian = 0;
        bank.tampil_esai = 0;
      }

      const nowSec = Math.floor(Date.now() / 1000);
      let nextSoalId = nextId(db.cbt_soal, 'id_soal');
      const countByJenis: Record<number, number> = {
        1: db.cbt_soal.filter((s) => s.bank_id === bankId && s.jenis === 1).length,
        2: db.cbt_soal.filter((s) => s.bank_id === bankId && s.jenis === 2).length,
        3: db.cbt_soal.filter((s) => s.bank_id === bankId && s.jenis === 3).length,
        4: db.cbt_soal.filter((s) => s.bank_id === bankId && s.jenis === 4).length,
        5: db.cbt_soal.filter((s) => s.bank_id === bankId && s.jenis === 5).length,
      };

      let imported = 0;
      for (const item of parsedItems) {
        const jenisNum = Number(item.jenis);
        const jenis = (jenisNum >= 1 && jenisNum <= 5 ? jenisNum : 1) as 1 | 2 | 3 | 4 | 5;
        const soalText = String(item.soal || '').trim();
        if (!soalText) continue;

        countByJenis[jenis] = (countByJenis[jenis] || 0) + 1;
        db.cbt_soal.push({
          id_soal: nextSoalId++,
          bank_id: bankId,
          mapel_id: bank.bank_mapel_id,
          jenis,
          nomor_soal: countByJenis[jenis],
          file: null,
          file1: null,
          tipe_file: null,
          soal: soalText,
          opsi_a: String(item.opsi_a || ''),
          opsi_b: String(item.opsi_b || ''),
          opsi_c: String(item.opsi_c || ''),
          opsi_d: String(item.opsi_d || ''),
          opsi_e: String(item.opsi_e || ''),
          file_a: null,
          file_b: null,
          file_c: null,
          file_d: null,
          file_e: null,
          jawaban: String(item.jawaban || ''),
          created_on: nowSec,
          updated_on: nowSec,
          tampilkan: 1,
          deskripsi: '',
          kesulitan: 2,
          timer: 0,
          timer_menit: 0,
        });
        imported++;
      }

      syncBankQuestionCounts(db, bankId);
      saveDb();
      return res.json({
        imported,
        cbt_soal: db.cbt_soal,
        cbt_bank_soal: db.cbt_bank_soal,
      });
    } catch (err) {
      const message = err instanceof Error ? err.message : 'Gagal mengimpor soal dari dokumen.';
      return res.status(400).json({ error: message });
    }
  });

  app.delete('/api/cbt2/cbt/soal/:id', (req, res) => {
    const meta = getClientSession(req);
    if (!meta || meta.role === 'siswa') return res.status(403).json({ error: 'Forbidden' });
    const db = getDb();
    const id = Number(req.params.id);
    const target = db.cbt_soal.find((s) => s.id_soal === id);
    if (target && archiveCallback) {
      archiveCallback({
        entityType: 'cbt2_archive',
        categoryLabel: 'CBT 2 - Soal',
        title: `Soal #${id} (Bank #${target.bank_id})`,
        detail: target.soal ? target.soal.replace(/<[^>]*>/g, '').slice(0, 100) : '',
        itemCount: 1,
        deletedBy: meta.role,
        payload: { tables: { cbt_soal: [target] } },
      });
    }
    db.cbt_soal = db.cbt_soal.filter((s) => s.id_soal !== id);
    if (target) {
      syncBankQuestionCounts(db, target.bank_id);
    }
    saveDb();
    res.json(db.cbt_soal);
  });

  // --- JADWAL UJIAN, TOKEN, PENGAWAS, KOP ---
  app.post('/api/cbt2/cbt/jadwal', (req, res) => {
    const meta = getClientSession(req);
    if (!meta || meta.role === 'siswa') return res.status(403).json({ error: 'Forbidden' });
    const db = getDb();
    const b = req.body;
    const activeTp = db.master_tp.find((t) => t.active === 1)?.id_tp ?? 3;
    const activeSmt = db.master_smt.find((s) => s.active === 1)?.id_smt ?? 1;
    if (b.id_jadwal) {
      const idx = db.cbt_jadwal.findIndex((j) => j.id_jadwal === Number(b.id_jadwal));
      if (idx >= 0) db.cbt_jadwal[idx] = { ...db.cbt_jadwal[idx], ...b };
    } else {
      db.cbt_jadwal.push({
        id_jadwal: nextId(db.cbt_jadwal, 'id_jadwal'),
        id_tp: activeTp, id_smt: activeSmt,
        id_bank: Number(b.id_bank),
        id_jenis: Number(b.id_jenis ?? 3),
        tgl_mulai: b.tgl_mulai, tgl_selesai: b.tgl_selesai,
        durasi_ujian: Number(b.durasi_ujian ?? 90),
        pengawas: Array.isArray(b.pengawas) ? b.pengawas : [],
        acak_soal: Number(b.acak_soal ?? 1), acak_opsi: Number(b.acak_opsi ?? 1),
        hasil_tampil: Number(b.hasil_tampil ?? 1), token: Number(b.token ?? 1),
        status: Number(b.status ?? 1), ulang: Number(b.ulang ?? 0),
        reset_login: Number(b.reset_login ?? 0), rekap: 0,
        jam_ke: Number(b.jam_ke ?? 1), jarak: Number(b.jarak ?? 0),
        time_create: nowTimestamp(),
      });
    }
    saveDb();
    res.json(db.cbt_jadwal);
  });

  app.delete('/api/cbt2/cbt/jadwal/:id', (req, res) => {
    const meta = getClientSession(req);
    if (!meta || meta.role === 'siswa') return res.status(403).json({ error: 'Forbidden' });
    const db = getDb();
    const id = Number(req.params.id);
    const item = db.cbt_jadwal.find((j) => j.id_jadwal === id);
    if (item && archiveCallback) {
      archiveCallback({
        entityType: 'cbt2_archive',
        categoryLabel: 'CBT 2 - Jadwal Ujian',
        title: `Jadwal Ujian #${id} (Bank #${item.id_bank})`,
        detail: `Mulai: ${item.tgl_mulai}, Selesai: ${item.tgl_selesai}`,
        itemCount: 1,
        deletedBy: meta.role,
        payload: { tables: { cbt_jadwal: [item] } },
      });
    }
    db.cbt_jadwal = db.cbt_jadwal.filter((j) => j.id_jadwal !== id);
    saveDb();
    res.json(db.cbt_jadwal);
  });

  app.post('/api/cbt2/cbt/token', (req, res) => {
    const meta = getClientSession(req);
    if (!meta || meta.role === 'siswa') return res.status(403).json({ error: 'Forbidden' });
    const db = getDb();
    const { regenerate, auto, jarak, customToken } = req.body as {
      regenerate?: boolean;
      auto?: number | boolean;
      jarak?: number;
      customToken?: string;
    };
    let shouldResetTimestamp = false;
    if (regenerate) {
      db.cbt_token.token = generateTokenString();
      shouldResetTimestamp = true;
    } else if (customToken && String(customToken).trim()) {
      db.cbt_token.token = String(customToken).trim().toUpperCase().replace(/[^A-Z0-9]/g, '').slice(0, 6);
      shouldResetTimestamp = true;
    }
    if (auto !== undefined) {
      const nextAuto = auto === true || Number(auto) === 1 ? 1 : 0;
      if (nextAuto !== db.cbt_token.auto) shouldResetTimestamp = true;
      db.cbt_token.auto = nextAuto;
    }
    if (jarak !== undefined) {
      const parsedJarak = Math.max(1, Math.min(240, Number(jarak) || 5));
      if (parsedJarak !== db.cbt_token.jarak) shouldResetTimestamp = true;
      db.cbt_token.jarak = parsedJarak;
    }
    if (shouldResetTimestamp || !db.cbt_token.updated) {
      db.cbt_token.updated = nowTimestamp();
      db.cbt_token.updated_ms = Date.now();
    } else if (!db.cbt_token.updated_ms) {
      db.cbt_token.updated_ms = parseCbt2Timestamp(db.cbt_token.updated) || Date.now();
    }
    saveDb();
    res.json(db.cbt_token);
  });

  app.post('/api/cbt2/cbt/pengawas', (req, res) => {
    const meta = getClientSession(req);
    if (!meta || meta.role !== 'admin') return res.status(403).json({ error: 'Forbidden' });
    const db = getDb();
    const b = req.body;
    const activeTp = db.master_tp.find((t) => t.active === 1)?.id_tp ?? 3;
    const activeSmt = db.master_smt.find((s) => s.active === 1)?.id_smt ?? 1;
    const id_pengawas = `${b.id_jadwal}-${b.id_ruang}-${b.id_sesi}`;
    const idx = db.cbt_pengawas.findIndex((p) => p.id_pengawas === id_pengawas);
    const item = {
      id_pengawas,
      id_jadwal: Number(b.id_jadwal),
      id_tp: activeTp, id_smt: activeSmt,
      id_ruang: Number(b.id_ruang), id_sesi: Number(b.id_sesi),
      id_guru: Array.isArray(b.id_guru) ? b.id_guru.map(Number) : [],
    };
    if (idx >= 0) db.cbt_pengawas[idx] = item;
    else db.cbt_pengawas.push(item);
    saveDb();
    res.json(db.cbt_pengawas);
  });

  app.post('/api/cbt2/cbt/kop', (req, res) => {
    const meta = getClientSession(req);
    if (!meta || meta.role === 'siswa') return res.status(403).json({ error: 'Forbidden' });
    const db = getDb();
    const b = req.body || {};
    if (b.jenis === 'all') {
      const proktor = typeof b.proktor === 'string' ? b.proktor.trim() : undefined;
      const proktor_nip = typeof b.proktor_nip === 'string' ? b.proktor_nip.trim() : undefined;
      const pengawas_1 = typeof b.pengawas_1 === 'string' ? b.pengawas_1.trim() : undefined;
      const pengawas_1_nip = typeof b.pengawas_1_nip === 'string' ? b.pengawas_1_nip.trim() : undefined;
      const patch: Record<string, string> = {};
      if (proktor !== undefined) patch.proktor = proktor;
      if (proktor_nip !== undefined) patch.proktor_nip = proktor_nip;
      if (pengawas_1 !== undefined) patch.pengawas_1 = pengawas_1;
      if (pengawas_1_nip !== undefined) patch.pengawas_1_nip = pengawas_1_nip;
      if (Object.keys(patch).length > 0) {
        db.cbt_kop_absensi = { ...db.cbt_kop_absensi, ...patch };
        db.cbt_kop_berita = { ...db.cbt_kop_berita, ...patch };
      }
      const kartuPatch: Record<string, string> = {};
      if (typeof b.foto_profil_l === 'string') kartuPatch.foto_profil_l = b.foto_profil_l.trim();
      if (typeof b.foto_profil_p === 'string') kartuPatch.foto_profil_p = b.foto_profil_p.trim();
      if (Object.keys(kartuPatch).length > 0) {
        db.cbt_kop_kartu = { ...db.cbt_kop_kartu, ...kartuPatch };
      }
    } else if (b.jenis === 'kartu') {
      db.cbt_kop_kartu = { ...db.cbt_kop_kartu, ...b };
    } else if (b.jenis === 'absensi') {
      db.cbt_kop_absensi = { ...db.cbt_kop_absensi, ...b };
    } else if (b.jenis === 'berita') {
      db.cbt_kop_berita = { ...db.cbt_kop_berita, ...b };
    }
    saveDb();
    res.json({
      cbt_kop_kartu: db.cbt_kop_kartu,
      cbt_kop_absensi: db.cbt_kop_absensi,
      cbt_kop_berita: db.cbt_kop_berita,
    });
  });

  app.post('/api/cbt2/siswa/foto', (req, res) => {
    const meta = getClientSession(req);
    if (!meta) return res.status(401).json({ error: 'Unauthorized' });
    const db = getDb();
    const b = (req.body || {}) as { foto?: unknown; id_siswa?: unknown; target?: unknown };
    const rawFoto = typeof b.foto === 'string' ? b.foto.trim() : '';
    if (rawFoto !== '') {
      const safeUrl =
        rawFoto.startsWith('/') ||
        /^https?:\/\//i.test(rawFoto) ||
        /^data:image\/(png|jpeg|jpg|webp|gif);base64,/i.test(rawFoto);
      if (!safeUrl || rawFoto.length > 2_800_000) {
        return res.status(400).json({ error: 'URL foto profil tidak valid.' });
      }
    }

    if (meta.role === 'siswa') {
      if (req.headers['x-cbt2-class-account'] === '1') {
        return res.status(403).json({ error: 'Akun kelas tidak dapat mengubah foto profil siswa.' });
      }
      const siswaId = resolveSessionSiswaId(meta, 0);
      if (!siswaId) return res.status(404).json({ error: 'Data siswa tidak ditemukan.' });
      const idx = db.master_siswa.findIndex((s) => s.id_siswa === siswaId);
      if (idx < 0) return res.status(404).json({ error: 'Data siswa tidak ditemukan.' });
      db.master_siswa[idx].foto = rawFoto;
      const prof = db.users_profile.find((p) => p.id_user === meta.userId);
      if (prof) prof.foto = rawFoto;
      saveDb();
      return res.json({ ok: true, id_siswa: siswaId, foto: rawFoto });
    }

    const targetSiswaId = Number(b.id_siswa || 0);
    if (targetSiswaId > 0) {
      const idx = db.master_siswa.findIndex((s) => s.id_siswa === targetSiswaId);
      if (idx < 0) return res.status(404).json({ error: 'Data siswa tidak ditemukan.' });
      db.master_siswa[idx].foto = rawFoto;
      saveDb();
      return res.json({ ok: true, id_siswa: targetSiswaId, foto: rawFoto });
    }

    const targetJk = String(b.target || '').toUpperCase();
    if (targetJk === 'P') {
      db.cbt_kop_kartu = { ...db.cbt_kop_kartu, foto_profil_p: rawFoto };
    } else if (targetJk === 'L') {
      db.cbt_kop_kartu = { ...db.cbt_kop_kartu, foto_profil_l: rawFoto };
    } else {
      db.cbt_kop_kartu = { ...db.cbt_kop_kartu, foto_profil_l: rawFoto, foto_profil_p: rawFoto };
    }
    saveDb();
    return res.json({ ok: true, cbt_kop_kartu: db.cbt_kop_kartu });
  });

  // --- PELAKSANAAN UJIAN: STATUS, RESET, KOREKSI, REKAP ---
  app.post('/api/cbt2/cbt/reset-siswa', (req, res) => {
    const meta = getClientSession(req);
    if (!meta || meta.role === 'siswa') return res.status(403).json({ error: 'Forbidden' });
    const db = getDb();
    const { id_siswa, id_jadwal, mode } = req.body as { id_siswa: number; id_jadwal: number; mode: 'izinkan' | 'reset_waktu' | 'ulangi' };
    const durIdx = db.cbt_durasi_siswa.findIndex((d) => d.id_siswa === id_siswa && d.id_jadwal === id_jadwal);
    if (mode === 'ulangi') {
      const removedDurasi = durIdx >= 0 ? [db.cbt_durasi_siswa[durIdx]] : [];
      const removedSoalSiswa = db.cbt_soal_siswa.filter((s) => s.id_siswa === id_siswa && s.id_jadwal === id_jadwal);
      const removedNilai = db.cbt_nilai.filter((n) => n.id_siswa === id_siswa && n.id_jadwal === id_jadwal);
      if ((removedDurasi.length > 0 || removedSoalSiswa.length > 0 || removedNilai.length > 0) && archiveCallback) {
        const siswa = db.master_siswa.find((s) => s.id_siswa === id_siswa);
        archiveCallback({
          entityType: 'cbt2_archive',
          categoryLabel: 'CBT 2 - Reset Peserta',
          title: `${siswa?.nama || `Siswa #${id_siswa}`} (Jadwal #${id_jadwal})`,
          detail: `${removedSoalSiswa.length} jawaban & ${removedNilai.length} nilai`,
          itemCount: removedDurasi.length + removedSoalSiswa.length + removedNilai.length,
          deletedBy: meta.role,
          payload: {
            tables: {
              cbt_durasi_siswa: removedDurasi,
              cbt_soal_siswa: removedSoalSiswa,
              cbt_nilai: removedNilai,
            },
          },
        });
      }
      if (durIdx >= 0) db.cbt_durasi_siswa.splice(durIdx, 1);
      db.cbt_soal_siswa = db.cbt_soal_siswa.filter((s) => !(s.id_siswa === id_siswa && s.id_jadwal === id_jadwal));
      db.cbt_nilai = db.cbt_nilai.filter((n) => !(n.id_siswa === id_siswa && n.id_jadwal === id_jadwal));
    } else if (durIdx >= 0) {
      db.cbt_durasi_siswa[durIdx].status = 1;
      db.cbt_durasi_siswa[durIdx].reset = mode === 'reset_waktu' ? 1 : 2;
      if (mode === 'reset_waktu') db.cbt_durasi_siswa[durIdx].lama_ujian = '00:00:00';
      db.cbt_durasi_siswa[durIdx].selesai = '';
      db.cbt_durasi_siswa[durIdx].exam_session_id = '';
      db.cbt_durasi_siswa[durIdx].hidden_since_ms = null;
      db.cbt_durasi_siswa[durIdx].auto_finish_reason = '';
    }
    db.log_ujian.unshift({
      id_log: nextId(db.log_ujian, 'id_log'),
      log_time: nowTimestamp(),
      id_siswa, id_jadwal, log_type: 3,
      log_desc: `Pengawas/Admin melakukan ${mode}`,
      address: req.ip || '127.0.0.1', agent: 'Admin', device: 'Web', reset: 1, finish_time: '',
    });
    saveDb();
    res.json({
      cbt_durasi_siswa: db.cbt_durasi_siswa,
      cbt_nilai: db.cbt_nilai,
      log_ujian: db.log_ujian,
    });
  });

  app.post('/api/cbt2/cbt/koreksi', (req, res) => {
    const meta = getClientSession(req);
    if (!meta || meta.role === 'siswa') return res.status(403).json({ error: 'Forbidden' });
    const db = getDb();
    const { id_siswa, id_jadwal, updates } = req.body as {
      id_siswa: number;
      id_jadwal: number;
      updates: Array<{ id_soal_siswa: string; nilai_koreksi: string }>;
    };
    for (const u of updates) {
      const ss = db.cbt_soal_siswa.find((s) => s.id_soal_siswa === u.id_soal_siswa);
      if (ss) {
        ss.nilai_koreksi = String(u.nilai_koreksi);
        ss.nilai_otomatis = 1;
      }
    }
    const nilai = recalculateExamScore(db, id_siswa, id_jadwal);
    saveDb();
    res.json({ nilai, cbt_soal_siswa: db.cbt_soal_siswa, cbt_nilai: db.cbt_nilai });
  });

  app.post('/api/cbt2/cbt/rekap/:id_jadwal', (req, res) => {
    const meta = getClientSession(req);
    if (!meta || meta.role === 'siswa') return res.status(403).json({ error: 'Forbidden' });
    const db = getDb();
    const id_jadwal = Number(req.params.id_jadwal);
    const jadwal = db.cbt_jadwal.find((j) => j.id_jadwal === id_jadwal);
    const bank = jadwal ? db.cbt_bank_soal.find((b) => b.id_bank === jadwal.id_bank) : undefined;
    if (!jadwal || !bank) return res.status(404).json({ error: 'Jadwal tidak ditemukan' });

    const tp = db.master_tp.find((t) => t.id_tp === jadwal.id_tp)?.tahun ?? '2022/2023';
    const smt = db.master_smt.find((s) => s.id_smt === jadwal.id_smt)?.smt ?? 'Ganjil';
    const jenis = db.cbt_jenis.find((j) => j.id_jenis === jadwal.id_jenis);
    const mapel = db.master_mapel.find((m) => m.id_mapel === bank.bank_mapel_id);
    const guru = db.master_guru.find((g) => g.id_guru === bank.bank_guru_id);
    const kelasNames = bank.bank_kelas
      .map((kid) => db.master_kelas.find((k) => k.id_kelas === kid)?.nama_kelas)
      .filter(Boolean)
      .join(', ');

    const replacedRekap = db.cbt_rekap.filter((r) => r.id_jadwal === id_jadwal);
    const replacedRekapNilai = db.cbt_rekap_nilai.filter((rn) => rn.id_jadwal === id_jadwal);
    if ((replacedRekap.length > 0 || replacedRekapNilai.length > 0) && archiveCallback) {
      archiveCallback({
        entityType: 'cbt2_archive',
        categoryLabel: 'CBT 2 - Rekap Nilai (Diganti)',
        title: `Perbarui Rekap ${bank.bank_kode || bank.bank_nama || `Jadwal #${id_jadwal}`}`,
        detail: `${replacedRekap.length} rekap & ${replacedRekapNilai.length} nilai lama disimpan`,
        itemCount: replacedRekap.length + replacedRekapNilai.length,
        deletedBy: meta.role,
        payload: {
          tables: {
            cbt_rekap: replacedRekap,
            cbt_rekap_nilai: replacedRekapNilai,
          },
        },
      });
    }

    db.cbt_rekap = db.cbt_rekap.filter((r) => r.id_jadwal !== id_jadwal);
    db.cbt_rekap.push({
      id_rekap: nextId(db.cbt_rekap, 'id_rekap'),
      id_tp: jadwal.id_tp, tp, id_smt: jadwal.id_smt, smt,
      id_jadwal, id_jenis: jadwal.id_jenis, kode_jenis: jenis?.kode_jenis ?? 'PAS',
      id_bank: bank.id_bank, bank_kelas: bank.bank_kelas, bank_kode: bank.bank_kode,
      bank_level: Number(bank.bank_level), id_mapel: bank.bank_mapel_id,
      nama_mapel: mapel?.nama_mapel ?? '', kode: mapel?.kode ?? '',
      tgl_mulai: jadwal.tgl_mulai, tgl_selesai: jadwal.tgl_selesai,
      tampil_pg: bank.tampil_pg, tampil_esai: bank.tampil_esai,
      bobot_pg: bank.bobot_pg, bobot_esai: bank.bobot_esai,
      id_guru: bank.bank_guru_id, nama_guru: guru?.nama_guru ?? '',
      nama_kelas: kelasNames,
    });

    db.cbt_rekap_nilai = db.cbt_rekap_nilai.filter((rn) => rn.id_jadwal !== id_jadwal);
    const nilaiList = db.cbt_nilai.filter((n) => n.id_jadwal === id_jadwal);
    for (const n of nilaiList) {
      const siswa = db.master_siswa.find((s) => s.id_siswa === n.id_siswa);
      const ks = db.kelas_siswa.find((k) => k.id_siswa === n.id_siswa && k.id_tp === jadwal.id_tp);
      const kelas = db.master_kelas.find((c) => c.id_kelas === ks?.id_kelas);
      const dur = db.cbt_durasi_siswa.find((d) => d.id_siswa === n.id_siswa && d.id_jadwal === id_jadwal);
      const nop = db.cbt_nomor_peserta.find((np) => np.id_siswa === n.id_siswa && np.id_tp === jadwal.id_tp);
      const total =
        Number(n.pg_nilai) +
        Number(n.kompleks_nilai) +
        Number(n.jodohkan_nilai) +
        Number(n.isian_nilai) +
        Number(n.essai_nilai);
      db.cbt_rekap_nilai.push({
        id_rekap_nilai: nextId(db.cbt_rekap_nilai, 'id_rekap_nilai'),
        id_jadwal, id_tp: jadwal.id_tp, tp, id_smt: jadwal.id_smt, smt,
        id_jenis: jadwal.id_jenis, kode_jenis: jenis?.kode_jenis ?? 'PAS',
        id_bank: bank.id_bank, id_mapel: bank.bank_mapel_id, id_siswa: n.id_siswa,
        id_kelas: kelas?.id_kelas ?? 0, kelas: kelas?.nama_kelas ?? '-',
        mulai: dur?.mulai ?? '', selesai: dur?.selesai ?? '', durasi: dur?.lama_ujian ?? '00:00:00',
        bobot_pg: bank.bobot_pg, nilai_pg: n.pg_nilai,
        bobot_esai: bank.bobot_esai, nilai_esai: n.essai_nilai,
        kompleks_nilai: n.kompleks_nilai, jodohkan_nilai: n.jodohkan_nilai, isian_nilai: n.isian_nilai,
        total_nilai: total.toFixed(2),
        id_guru: bank.bank_guru_id, nama_siswa: siswa?.nama ?? '', no_peserta: nop?.nomor_peserta ?? '-',
        time_create: nowTimestamp(),
      });
    }
    jadwal.rekap = 1;
    saveDb();
    res.json({ cbt_rekap: db.cbt_rekap, cbt_rekap_nilai: db.cbt_rekap_nilai, cbt_jadwal: db.cbt_jadwal });
  });

  // --- PORTAL SISWA: UJIAN ENGINE ---
  app.post('/api/cbt2/siswa/ujian/start', (req, res) => {
    if (req.headers['x-cbt2-class-account'] === '1') {
      return res.status(403).json({
        error: 'Akun kelas dikunci dan tidak dapat melanjutkan ujian. Anda harus keluar dan login menggunakan Akun Siswa.',
      });
    }
    const meta = getClientSession(req);
    if (!meta) return res.status(401).json({ error: 'Unauthorized' });
    const db = getDb();
    const { id_siswa: reqSiswaId, id_jadwal, token } = req.body as {
      id_siswa: number;
      id_jadwal: number;
      token?: string;
    };
    const id_siswa = resolveSessionSiswaId(meta, Number(reqSiswaId));
    if (!id_siswa) return res.status(403).json({ error: 'Akses peserta ujian tidak valid.' });
    const jadwal = db.cbt_jadwal.find((j) => j.id_jadwal === id_jadwal);
    if (!jadwal) return res.status(404).json({ error: 'Jadwal ujian tidak ditemukan.' });
    const bank = db.cbt_bank_soal.find((b) => b.id_bank === jadwal.id_bank);
    if (!bank) return res.status(404).json({ error: 'Bank soal tidak ditemukan.' });

    if (jadwal.token === 1) {
      maybeRotateAutoToken();
      if (!token || token.trim().toUpperCase() !== db.cbt_token.token.toUpperCase()) {
        return res.status(400).json({ error: 'Token ujian tidak valid. Silakan periksa kembali token dari pengawas.' });
      }
    }

    const tabId = typeof req.headers['x-cbt2-tab-id'] === 'string' ? req.headers['x-cbt2-tab-id'].trim() : '';
    const guardHit = enforceActiveExamGuards(db, id_siswa, tabId, id_jadwal);
    if (guardHit) {
      saveDb();
      return res.status(409).json({
        error: guardHit.reason,
        autoFinished: true,
        durasi: guardHit.durasi,
      });
    }

    let durasi = db.cbt_durasi_siswa.find((d) => d.id_siswa === id_siswa && d.id_jadwal === id_jadwal);
    if (durasi && durasi.status === 2 && jadwal.ulang === 0) {
      return res.status(400).json({ error: durasi.auto_finish_reason || 'Anda sudah menyelesaikan ujian ini.' });
    }

    if (!durasi || (durasi.status === 2 && jadwal.ulang === 1)) {
      if (durasi && jadwal.ulang === 1) {
        const oldDurasi = db.cbt_durasi_siswa.filter((d) => d.id_siswa === id_siswa && d.id_jadwal === id_jadwal);
        const oldSoalSiswa = db.cbt_soal_siswa.filter((s) => s.id_siswa === id_siswa && s.id_jadwal === id_jadwal);
        if ((oldDurasi.length > 0 || oldSoalSiswa.length > 0) && archiveCallback) {
          const siswa = db.master_siswa.find((s) => s.id_siswa === id_siswa);
          archiveCallback({
            entityType: 'cbt2_archive',
            categoryLabel: 'CBT 2 - Ulang Ujian',
            title: `${siswa?.nama || `Siswa #${id_siswa}`} (Jadwal #${id_jadwal})`,
            detail: `${oldSoalSiswa.length} jawaban sebelumnya diarsipkan saat mengulang ujian`,
            itemCount: oldDurasi.length + oldSoalSiswa.length,
            deletedBy: meta.role,
            payload: { tables: { cbt_durasi_siswa: oldDurasi, cbt_soal_siswa: oldSoalSiswa } },
          });
        }
        db.cbt_durasi_siswa = db.cbt_durasi_siswa.filter((d) => !(d.id_siswa === id_siswa && d.id_jadwal === id_jadwal));
        db.cbt_soal_siswa = db.cbt_soal_siswa.filter((s) => !(s.id_siswa === id_siswa && s.id_jadwal === id_jadwal));
      }
      durasi = {
        id_durasi: nextId(db.cbt_durasi_siswa, 'id_durasi'),
        id_siswa, id_jadwal, status: 1,
        lama_ujian: '00:00:00', mulai: nowTimestamp(), selesai: '', reset: 0, time_create: nowTimestamp(),
        exam_session_id: tabId,
        hidden_since_ms: null,
        auto_finish_reason: '',
      };
      db.cbt_durasi_siswa.push(durasi);
    } else {
      if (durasi.status === 0) {
        durasi.status = 1;
        durasi.mulai = nowTimestamp();
      }
      durasi.exam_session_id = tabId;
      durasi.hidden_since_ms = null;
      durasi.auto_finish_reason = '';
      durasi.reset = 0;
    }

    // Generate cbt_soal_siswa if not created yet
    let soalSiswa = db.cbt_soal_siswa.filter((s) => s.id_siswa === id_siswa && s.id_jadwal === id_jadwal);
    if (soalSiswa.length === 0) {
      const bankSoals = db.cbt_soal.filter((s) => s.bank_id === bank.id_bank && s.tampilkan === 1);
      const pg = (jadwal.acak_soal ? shuffle(bankSoals.filter((s) => s.jenis === 1)) : bankSoals.filter((s) => s.jenis === 1)).slice(0, bank.tampil_pg || 999);
      const komp = (jadwal.acak_soal ? shuffle(bankSoals.filter((s) => s.jenis === 2)) : bankSoals.filter((s) => s.jenis === 2)).slice(0, bank.tampil_kompleks || 999);
      const jod = (jadwal.acak_soal ? shuffle(bankSoals.filter((s) => s.jenis === 3)) : bankSoals.filter((s) => s.jenis === 3)).slice(0, bank.tampil_jodohkan || 999);
      const isi = (jadwal.acak_soal ? shuffle(bankSoals.filter((s) => s.jenis === 4)) : bankSoals.filter((s) => s.jenis === 4)).slice(0, bank.tampil_isian || 999);
      const esai = (jadwal.acak_soal ? shuffle(bankSoals.filter((s) => s.jenis === 5)) : bankSoals.filter((s) => s.jenis === 5)).slice(0, bank.tampil_esai || 999);

      const ordered = [...pg, ...komp, ...jod, ...isi, ...esai];
      const baseLetters = bank.opsi === 5 ? ['A', 'B', 'C', 'D', 'E'] : bank.opsi === 3 ? ['A', 'B', 'C'] : ['A', 'B', 'C', 'D'];

      ordered.forEach((soal, idx) => {
        const aliasLetters = jadwal.acak_opsi && soal.jenis === 1 ? shuffle(baseLetters) : baseLetters;
        const ss: CbtSoalSiswa = {
          id_soal_siswa: `${id_siswa}-${id_jadwal}-${soal.id_soal}`,
          id_bank: bank.id_bank,
          id_jadwal,
          id_soal: soal.id_soal,
          id_siswa,
          jenis_soal: soal.jenis,
          no_soal_alias: idx + 1,
          opsi_alias_a: aliasLetters[0] || '',
          opsi_alias_b: aliasLetters[1] || '',
          opsi_alias_c: aliasLetters[2] || '',
          opsi_alias_d: aliasLetters[3] || '',
          opsi_alias_e: aliasLetters[4] || '',
          jawaban_alias: '',
          jawaban_siswa: '',
          jawaban_benar: soal.jawaban,
          point_essai: 0,
          soal_end: 0,
          point_soal: '0',
          nilai_koreksi: '0',
          nilai_otomatis: 0,
          time_create: nowTimestamp(),
        };
        db.cbt_soal_siswa.push(ss);
      });
      soalSiswa = db.cbt_soal_siswa.filter((s) => s.id_siswa === id_siswa && s.id_jadwal === id_jadwal);
    }

    db.log_ujian.unshift({
      id_log: nextId(db.log_ujian, 'id_log'),
      log_time: nowTimestamp(),
      id_siswa, id_jadwal, log_type: 1,
      log_desc: `Memulai ujian ${bank.bank_kode}`,
      address: req.ip || '127.0.0.1', agent: 'Browser', device: 'Web', reset: 0, finish_time: '',
    });
    saveDb();

    const soalMap = new Map(db.cbt_soal.map((s) => [s.id_soal, s]));
    const items = soalSiswa
      .sort((a, b) => a.no_soal_alias - b.no_soal_alias)
      .map((ss) => {
        const s = soalMap.get(ss.id_soal)!;
        return {
          ...ss,
          soal_html: s?.soal ?? '',
          file: s?.file ?? null,
          opsi_a: s?.opsi_a ?? '',
          opsi_b: s?.opsi_b ?? '',
          opsi_c: s?.opsi_c ?? '',
          opsi_d: s?.opsi_d ?? '',
          opsi_e: s?.opsi_e ?? '',
          file_a: s?.file_a ?? null,
          file_b: s?.file_b ?? null,
          file_c: s?.file_c ?? null,
          file_d: s?.file_d ?? null,
          file_e: s?.file_e ?? null,
          jodohkan_data: s?.jenis === 3 ? JSON.parse(s.jawaban || '{}') : null,
        };
      });

    res.json({ durasi, jadwal, bank, items });
  });

  app.post('/api/cbt2/siswa/ujian/answer', (req, res) => {
    if (req.headers['x-cbt2-class-account'] === '1') {
      return res.status(403).json({
        error: 'Akun kelas dikunci dan tidak dapat melanjutkan ujian. Anda harus keluar dan login menggunakan Akun Siswa.',
      });
    }
    const meta = getClientSession(req);
    if (!meta) return res.status(401).json({ error: 'Unauthorized' });
    const db = getDb();
    const { id_soal_siswa, jawaban_siswa, jawaban_alias, soal_end, lama_ujian, id_siswa: reqSiswaId, id_jadwal } = req.body;
    const scopedSiswaId = resolveSessionSiswaId(meta, Number(reqSiswaId || 0));
    if (meta.role === 'siswa' && !scopedSiswaId) {
      return res.status(403).json({ error: 'Akses peserta ujian tidak valid.' });
    }
    const tabId = typeof req.headers['x-cbt2-tab-id'] === 'string' ? req.headers['x-cbt2-tab-id'].trim() : '';
    const effectiveSiswaId = scopedSiswaId ?? Number(reqSiswaId || 0);
    if (effectiveSiswaId) {
      const guardHit = enforceActiveExamGuards(db, effectiveSiswaId, tabId, Number(id_jadwal || 0));
      if (guardHit) {
        saveDb();
        return res.status(409).json({
          error: guardHit.reason,
          autoFinished: true,
          durasi: guardHit.durasi,
        });
      }
    }
    const ss = db.cbt_soal_siswa.find((s) => s.id_soal_siswa === id_soal_siswa);
    if (ss) {
      if (meta.role === 'siswa' && ss.id_siswa !== scopedSiswaId) {
        return res.status(403).json({ error: 'Tidak dapat mengubah jawaban peserta lain.' });
      }
      if (jawaban_siswa !== undefined) ss.jawaban_siswa = String(jawaban_siswa);
      if (jawaban_alias !== undefined) ss.jawaban_alias = String(jawaban_alias);
      if (soal_end !== undefined) ss.soal_end = Number(soal_end);
      ss.time_create = nowTimestamp();
    }
    const id_siswa = effectiveSiswaId;
    if (lama_ujian && id_siswa && id_jadwal) {
      const dur = db.cbt_durasi_siswa.find((d) => d.id_siswa === Number(id_siswa) && d.id_jadwal === Number(id_jadwal));
      if (dur) dur.lama_ujian = lama_ujian;
    }
    saveDb();
    res.json({ ok: true, ss });
  });

  app.post('/api/cbt2/siswa/ujian/sleep-state', (req, res) => {
    if (req.headers['x-cbt2-class-account'] === '1') {
      return res.status(403).json({ error: 'Akun kelas dikunci.' });
    }
    const meta = getClientSession(req);
    if (!meta) return res.status(401).json({ error: 'Unauthorized' });
    const db = getDb();
    const { id_siswa: reqSiswaId, id_jadwal, hidden_since_ms } = req.body as {
      id_siswa: number;
      id_jadwal: number;
      hidden_since_ms: number | null;
    };
    const id_siswa = resolveSessionSiswaId(meta, Number(reqSiswaId));
    if (!id_siswa) return res.status(403).json({ error: 'Akses peserta ujian tidak valid.' });
    const dur = db.cbt_durasi_siswa.find((d) => d.id_siswa === id_siswa && d.id_jadwal === Number(id_jadwal));
    if (!dur || dur.status !== 1) {
      return res.json({ ok: true, autoFinished: dur?.status === 2, reason: dur?.auto_finish_reason || '' });
    }
    const nowMs = Date.now();
    if (hidden_since_ms === null) {
      dur.hidden_since_ms = null;
    } else if (!dur.hidden_since_ms) {
      dur.hidden_since_ms = Math.min(Number(hidden_since_ms) || nowMs, nowMs);
    }
    saveDb();
    return res.json({ ok: true, autoFinished: false });
  });

  app.post('/api/cbt2/siswa/ujian/finish', (req, res) => {
    if (req.headers['x-cbt2-class-account'] === '1') {
      return res.status(403).json({
        error: 'Akun kelas dikunci dan tidak dapat melanjutkan ujian. Anda harus keluar dan login menggunakan Akun Siswa.',
      });
    }
    const meta = getClientSession(req);
    if (!meta) return res.status(401).json({ error: 'Unauthorized' });
    const db = getDb();
    const { id_siswa: reqSiswaId, id_jadwal, lama_ujian, reason } = req.body as {
      id_siswa: number;
      id_jadwal: number;
      lama_ujian?: string;
      reason?: string;
    };
    const id_siswa = resolveSessionSiswaId(meta, Number(reqSiswaId));
    if (!id_siswa) return res.status(403).json({ error: 'Akses peserta ujian tidak valid.' });
    const dur = db.cbt_durasi_siswa.find((d) => d.id_siswa === id_siswa && d.id_jadwal === id_jadwal);
    if (dur) {
      dur.status = 2;
      dur.selesai = nowTimestamp();
      dur.exam_session_id = '';
      dur.hidden_since_ms = null;
      if (reason) dur.auto_finish_reason = reason;
      if (lama_ujian) dur.lama_ujian = lama_ujian;
    }
    const nilai = recalculateExamScore(db, id_siswa, id_jadwal);
    db.log_ujian.unshift({
      id_log: nextId(db.log_ujian, 'id_log'),
      log_time: nowTimestamp(),
      id_siswa, id_jadwal, log_type: 2,
      log_desc: reason ? `Ujian selesai otomatis: ${reason}` : 'Menyelesaikan ujian',
      address: req.ip || '127.0.0.1', agent: 'Browser', device: 'Web', reset: 0, finish_time: nowTimestamp(),
    });
    saveDb();
    res.json({ durasi: dur, nilai });
  });

  // --- RAPOR & BUKU INDUK ---
  app.post('/api/cbt2/rapor/setting', (req, res) => {
    const meta = getClientSession(req);
    if (!meta || meta.role !== 'admin') return res.status(403).json({ error: 'Forbidden' });
    const db = getDb();
    const b = req.body;
    const idx = db.rapor_admin_setting.findIndex((s) => s.id_tp === b.id_tp && s.id_smt === b.id_smt);
    if (idx >= 0) db.rapor_admin_setting[idx] = { ...db.rapor_admin_setting[idx], ...b };
    else db.rapor_admin_setting.push({ ...b, id_setting: nextId(db.rapor_admin_setting, 'id_setting') });
    saveDb();
    res.json(db.rapor_admin_setting);
  });

  app.post('/api/cbt2/rapor/kkm', (req, res) => {
    const meta = getClientSession(req);
    if (!meta || meta.role === 'siswa') return res.status(403).json({ error: 'Forbidden' });
    const db = getDb();
    const b = req.body;
    const idx = db.rapor_kkm.findIndex(
      (k) => k.id_kelas === Number(b.id_kelas) && k.id_mapel === Number(b.id_mapel) && k.id_tp === Number(b.id_tp) && k.id_smt === Number(b.id_smt)
    );
    if (idx >= 0) db.rapor_kkm[idx] = { ...db.rapor_kkm[idx], ...b };
    else db.rapor_kkm.push({ ...b, id_kkm: nextId(db.rapor_kkm, 'id_kkm') });
    saveDb();
    res.json(db.rapor_kkm);
  });

  app.post('/api/cbt2/rapor/kikd', (req, res) => {
    const meta = getClientSession(req);
    if (!meta || meta.role === 'siswa') return res.status(403).json({ error: 'Forbidden' });
    const db = getDb();
    const b = req.body;
    if (b.id_kikd) {
      const idx = db.rapor_kikd.findIndex((k) => k.id_kikd === Number(b.id_kikd));
      if (idx >= 0) db.rapor_kikd[idx] = { ...db.rapor_kikd[idx], ...b };
    } else {
      db.rapor_kikd.push({ ...b, id_kikd: nextId(db.rapor_kikd, 'id_kikd') });
    }
    saveDb();
    res.json(db.rapor_kikd);
  });

  app.post('/api/cbt2/rapor/nilai', (req, res) => {
    const meta = getClientSession(req);
    if (!meta || meta.role === 'siswa') return res.status(403).json({ error: 'Forbidden' });
    const db = getDb();
    const { type, item } = req.body;
    if (type === 'harian') {
      const idx = db.rapor_nilai_harian.findIndex(
        (n) => n.id_siswa === item.id_siswa && n.id_mapel === item.id_mapel && n.id_tp === item.id_tp && n.id_smt === item.id_smt
      );
      if (idx >= 0) db.rapor_nilai_harian[idx] = { ...db.rapor_nilai_harian[idx], ...item };
      else db.rapor_nilai_harian.push({ ...item, id_nilai_harian: nextId(db.rapor_nilai_harian, 'id_nilai_harian') });
    } else if (type === 'pts') {
      const idx = db.rapor_nilai_pts.findIndex(
        (n) => n.id_siswa === item.id_siswa && n.id_mapel === item.id_mapel && n.id_tp === item.id_tp && n.id_smt === item.id_smt
      );
      if (idx >= 0) db.rapor_nilai_pts[idx] = { ...db.rapor_nilai_pts[idx], ...item };
      else db.rapor_nilai_pts.push({ ...item, id_nilai_pts: nextId(db.rapor_nilai_pts, 'id_nilai_pts') });
    } else if (type === 'akhir') {
      const idx = db.rapor_nilai_akhir.findIndex(
        (n) => n.id_siswa === item.id_siswa && n.id_mapel === item.id_mapel && n.id_tp === item.id_tp && n.id_smt === item.id_smt
      );
      if (idx >= 0) db.rapor_nilai_akhir[idx] = { ...db.rapor_nilai_akhir[idx], ...item };
      else db.rapor_nilai_akhir.push({ ...item, id_nilai_akhir: nextId(db.rapor_nilai_akhir, 'id_nilai_akhir') });
    } else if (type === 'ekstra') {
      const idx = db.rapor_nilai_ekstra.findIndex(
        (n) => n.id_siswa === item.id_siswa && n.id_ekstra === item.id_ekstra && n.id_tp === item.id_tp && n.id_smt === item.id_smt
      );
      if (idx >= 0) db.rapor_nilai_ekstra[idx] = { ...db.rapor_nilai_ekstra[idx], ...item };
      else db.rapor_nilai_ekstra.push({ ...item, id_nilai_ekstra: nextId(db.rapor_nilai_ekstra, 'id_nilai_ekstra') });
    }
    saveDb();
    res.json({
      rapor_nilai_harian: db.rapor_nilai_harian,
      rapor_nilai_pts: db.rapor_nilai_pts,
      rapor_nilai_akhir: db.rapor_nilai_akhir,
      rapor_nilai_ekstra: db.rapor_nilai_ekstra,
    });
  });

  app.post('/api/cbt2/rapor/wali-input', (req, res) => {
    const meta = getClientSession(req);
    if (!meta || meta.role === 'siswa') return res.status(403).json({ error: 'Forbidden' });
    const db = getDb();
    const { kind, item } = req.body;
    if (kind === 'sikap') {
      const idx = db.rapor_nilai_sikap.findIndex(
        (s) => s.id_siswa === item.id_siswa && s.jenis === item.jenis && s.id_tp === item.id_tp && s.id_smt === item.id_smt
      );
      if (idx >= 0) db.rapor_nilai_sikap[idx] = { ...db.rapor_nilai_sikap[idx], ...item };
      else db.rapor_nilai_sikap.push({ ...item, id_nilai_sikap: nextId(db.rapor_nilai_sikap, 'id_nilai_sikap') });
    } else if (kind === 'prestasi') {
      const idx = db.rapor_prestasi.findIndex(
        (p) => p.id_siswa === item.id_siswa && p.id_tp === item.id_tp && p.id_smt === item.id_smt
      );
      if (idx >= 0) db.rapor_prestasi[idx] = { ...db.rapor_prestasi[idx], ...item };
      else db.rapor_prestasi.push({ ...item, id_ranking: nextId(db.rapor_prestasi, 'id_ranking') });
    } else if (kind === 'fisik') {
      const idx = db.rapor_fisik.findIndex(
        (f) => f.id_siswa === item.id_siswa && f.id_tp === item.id_tp && f.id_smt === item.id_smt
      );
      if (idx >= 0) db.rapor_fisik[idx] = { ...db.rapor_fisik[idx], ...item };
      else db.rapor_fisik.push({ ...item, id_fisik: nextId(db.rapor_fisik, 'id_fisik') });
    } else if (kind === 'catatan') {
      const idx = db.rapor_catatan_wali.findIndex(
        (c) => c.id_siswa === item.id_siswa && c.id_tp === item.id_tp && c.id_smt === item.id_smt
      );
      if (idx >= 0) db.rapor_catatan_wali[idx] = { ...db.rapor_catatan_wali[idx], ...item };
      else db.rapor_catatan_wali.push({ ...item, id_catatan_wali: nextId(db.rapor_catatan_wali, 'id_catatan_wali') });
    } else if (kind === 'naik') {
      const idx = db.rapor_naik.findIndex(
        (n) => n.id_siswa === item.id_siswa && n.id_tp === item.id_tp && n.id_smt === item.id_smt
      );
      if (idx >= 0) db.rapor_naik[idx] = { ...db.rapor_naik[idx], ...item };
      else db.rapor_naik.push({ ...item, id_naik: nextId(db.rapor_naik, 'id_naik') });
    }
    saveDb();
    res.json({
      rapor_nilai_sikap: db.rapor_nilai_sikap,
      rapor_prestasi: db.rapor_prestasi,
      rapor_fisik: db.rapor_fisik,
      rapor_catatan_wali: db.rapor_catatan_wali,
      rapor_naik: db.rapor_naik,
    });
  });

  app.post('/api/cbt2/buku-induk', (req, res) => {
    const meta = getClientSession(req);
    if (!meta || meta.role !== 'admin') return res.status(403).json({ error: 'Forbidden' });
    const db = getDb();
    const b = req.body;
    const idx = db.buku_induk.findIndex((i) => i.id_siswa === Number(b.id_siswa));
    if (idx >= 0) db.buku_induk[idx] = { ...db.buku_induk[idx], ...b };
    else db.buku_induk.push({ ...b, id_siswa: b.id_siswa ? Number(b.id_siswa) : nextId(db.buku_induk, 'id_siswa') });
    saveDb();
    res.json(db.buku_induk);
  });

  // --- PENGUMUMAN & RUNNING TEXT ---
  app.post('/api/cbt2/pengumuman', (req, res) => {
    const meta = getClientSession(req);
    if (!meta || meta.role === 'siswa') return res.status(403).json({ error: 'Forbidden' });
    const db = getDb();
    const rawText = typeof req.body?.text === 'string' ? req.body.text.trim() : '';
    if (!rawText) return res.status(400).json({ error: 'Isi pengumuman tidak boleh kosong.' });
    const kepada = typeof req.body?.kepada === 'string' && req.body.kepada.trim() ? req.body.kepada.trim() : 'all';
    const ts = nowTimestamp();
    db.post.unshift({
      id_post: nextId(db.post, 'id_post'),
      dari: meta.userId,
      dari_group: meta.role === 'admin' ? 1 : 2,
      kepada,
      text: rawText,
      tanggal: ts,
      updated: ts,
    });
    saveDb();
    res.json(db.post);
  });

  app.put('/api/cbt2/pengumuman/:id', (req, res) => {
    const meta = getClientSession(req);
    if (!meta || meta.role === 'siswa') return res.status(403).json({ error: 'Forbidden' });
    const db = getDb();
    const id = Number(req.params.id);
    const post = db.post.find((p) => p.id_post === id);
    if (!post) return res.status(404).json({ error: 'Pengumuman tidak ditemukan.' });
    const rawText = typeof req.body?.text === 'string' ? req.body.text.trim() : '';
    if (!rawText) return res.status(400).json({ error: 'Isi pengumuman tidak boleh kosong.' });
    post.text = rawText;
    if (typeof req.body?.kepada === 'string' && req.body.kepada.trim()) {
      post.kepada = req.body.kepada.trim();
    }
    post.updated = nowTimestamp();
    saveDb();
    res.json(db.post);
  });

  app.delete('/api/cbt2/pengumuman/:id', (req, res) => {
    const meta = getClientSession(req);
    if (!meta || meta.role === 'siswa') return res.status(403).json({ error: 'Forbidden' });
    const db = getDb();
    const id = Number(req.params.id);
    const item = db.post.find((p) => p.id_post === id);
    const relatedComments = db.post_comments.filter((c) => c.id_post === id);
    if (item && archiveCallback) {
      archiveCallback({
        entityType: 'cbt2_archive',
        categoryLabel: 'CBT 2 - Pengumuman',
        title: `Pengumuman #${id}`,
        detail: `${String(item.text || '').replace(/<[^>]*>/g, '').slice(0, 90)} (${relatedComments.length} komentar)`,
        itemCount: 1 + relatedComments.length,
        deletedBy: meta.role,
        payload: { tables: { post: [item], post_comments: relatedComments } },
      });
    }
    db.post = db.post.filter((p) => p.id_post !== id);
    db.post_comments = db.post_comments.filter((c) => c.id_post !== id);
    saveDb();
    res.json(db.post);
  });

  app.post('/api/cbt2/pengumuman/comment', (req, res) => {
    const meta = getClientSession(req);
    if (!meta) return res.status(401).json({ error: 'Unauthorized' });
    const db = getDb();
    const postId = Number(req.body?.id_post);
    const rawText = typeof req.body?.text === 'string' ? req.body.text.trim() : '';
    if (!rawText) return res.status(400).json({ error: 'Tanggapan tidak boleh kosong.' });
    if (!db.post.some((p) => p.id_post === postId)) {
      return res.status(404).json({ error: 'Pengumuman tidak ditemukan.' });
    }
    db.post_comments.push({
      id_comment: nextId(db.post_comments, 'id_comment'),
      id_post: postId,
      dari: meta.userId,
      dari_group: meta.role === 'admin' ? 1 : meta.role === 'guru' ? 2 : 3,
      text: rawText,
      tanggal: nowTimestamp(),
      type: '1',
    });
    saveDb();
    res.json(db.post_comments);
  });

  app.delete('/api/cbt2/pengumuman/comment/:id', (req, res) => {
    const meta = getClientSession(req);
    if (!meta) return res.status(401).json({ error: 'Unauthorized' });
    const db = getDb();
    const commentId = Number(req.params.id);
    const comment = db.post_comments.find((c) => c.id_comment === commentId);
    if (!comment) return res.status(404).json({ error: 'Komentar tidak ditemukan.' });
    if (meta.role === 'siswa' && comment.dari !== meta.userId) {
      return res.status(403).json({ error: 'Forbidden' });
    }
    if (archiveCallback) {
      archiveCallback({
        entityType: 'cbt2_archive',
        categoryLabel: 'CBT 2 - Komentar Pengumuman',
        title: `Komentar #${commentId} (Post #${comment.id_post})`,
        detail: String(comment.text || '').slice(0, 100),
        itemCount: 1,
        deletedBy: meta.role,
        payload: { tables: { post_comments: [comment] } },
      });
    }
    db.post_comments = db.post_comments.filter((c) => c.id_comment !== commentId);
    saveDb();
    res.json(db.post_comments);
  });

  app.post('/api/cbt2/running-text', (req, res) => {
    const meta = getClientSession(req);
    if (!meta || meta.role !== 'admin') return res.status(403).json({ error: 'Forbidden' });
    const db = getDb();
    const text = typeof req.body?.text === 'string' ? req.body.text.trim() : '';
    if (!text) {
      if (db.running_text.length > 0 && archiveCallback) {
        archiveCallback({
          entityType: 'cbt2_archive',
          categoryLabel: 'CBT 2 - Running Text',
          title: 'Running Text Dikosongkan',
          detail: db.running_text[0].text || '',
          itemCount: db.running_text.length,
          deletedBy: meta.role,
          payload: { tables: { running_text: [...db.running_text] } },
        });
      }
      db.running_text = [];
    } else if (db.running_text.length > 0) {
      db.running_text[0].text = text;
    } else {
      db.running_text.push({ id_text: 1, text });
    }
    saveDb();
    res.json(db.running_text);
  });

  // --- PENGATURAN, USERS & DATABASE MANAGER ---
  app.post('/api/cbt2/settings', (req, res) => {
    const meta = getClientSession(req);
    if (!meta || meta.role !== 'admin') return res.status(403).json({ error: 'Forbidden' });
    const db = getDb();
    db.setting = { ...db.setting, ...req.body };
    saveDb();
    res.json(db.setting);
  });

  app.post('/api/cbt2/users/toggle-active/:id', (req, res) => {
    const meta = getClientSession(req);
    if (!meta || meta.role !== 'admin') return res.status(403).json({ error: 'Forbidden' });
    const db = getDb();
    const user = db.users.find((u) => u.id === Number(req.params.id));
    if (user) {
      user.active = user.active === 1 ? 0 : 1;
      saveDb();
    }
    res.json(db.users.map(({ password_hash: _p, ...u }) => u));
  });

  app.post('/api/cbt2/users/reset-password/:id', (req, res) => {
    const meta = getClientSession(req);
    if (!meta || meta.role !== 'admin') return res.status(403).json({ error: 'Forbidden' });
    const db = getDb();
    const user = db.users.find((u) => u.id === Number(req.params.id));
    const { password } = req.body as { password: string };
    if (user && password) {
      user.password_hash = bcrypt.hashSync(password, 8);
      saveDb();
    }
    res.json({ ok: true });
  });

  app.post('/api/cbt2/users/create-admin', (req, res) => {
    const meta = getClientSession(req);
    if (!meta || meta.role !== 'admin') return res.status(403).json({ error: 'Forbidden' });
    const db = getDb();
    const { username, nama_lengkap, email, password } = req.body;
    const id = nextId(db.users, 'id');
    db.users.push({
      id,
      username,
      email: email || `${username}@cbt2.sch.id`,
      password_hash: bcrypt.hashSync(password || 'admin123', 8),
      first_name: nama_lengkap,
      last_name: '',
      company: db.setting.sekolah,
      phone: '',
      active: 1,
      created_on: Math.floor(Date.now() / 1000),
      last_login: null,
    });
    db.users_groups.push({ id: nextId(db.users_groups, 'id'), user_id: id, group_id: 1 });
    db.users_profile.push({ id_user: id, nama_lengkap, jabatan: 'Administrator', level_access: 1, foto: '/cbt2/profiles/user.jpg' });
    saveDb();
    res.json(db.users.map(({ password_hash: _p, ...u }) => u));
  });

  app.get('/api/cbt2/db/backup', (req, res) => {
    const meta = getClientSession(req);
    if (!meta || meta.role !== 'admin') return res.status(403).json({ error: 'Forbidden' });
    const db = getDb();
    res.setHeader('Content-Disposition', 'attachment; filename="cbt2-backup.json"');
    res.json(db);
  });

  app.get('/api/cbt2/db/backup-sql', (req, res) => {
    const meta = getClientSession(req);
    if (!meta || meta.role !== 'admin') return res.status(403).json({ error: 'Forbidden' });
    const sqlPath = path.resolve(process.cwd(), 'database/sistem_kelas_sekolah_digital.sql');
    const sql = unifiedSqlProvider
      ? unifiedSqlProvider()
      : fs.existsSync(sqlPath)
      ? fs.readFileSync(sqlPath, 'utf-8')
      : generateSqlBackup(getDb());
    try {
      const sqlDir = path.dirname(sqlPath);
      if (!fs.existsSync(sqlDir)) {
        fs.mkdirSync(sqlDir, { recursive: true });
      }
      fs.writeFileSync(sqlPath, sql, 'utf-8');
    } catch {}
    res.setHeader('Content-Type', 'application/sql; charset=utf-8');
    res.setHeader('Content-Disposition', 'attachment; filename="sistem_kelas_sekolah_digital.sql"');
    res.send(sql);
  });

  app.post('/api/cbt2/db/restore', (req, res) => {
    const meta = getClientSession(req);
    if (!meta || meta.role !== 'admin') return res.status(403).json({ error: 'Forbidden' });
    try {
      const currentDb = getDb();
      if (archiveCallback) {
        const tables: Record<string, unknown[]> = {};
        let totalItems = 0;
        for (const [k, v] of Object.entries(currentDb)) {
          if (Array.isArray(v) && v.length > 0) {
            tables[k] = v;
            totalItems += v.length;
          }
        }
        if (totalItems > 0) {
          archiveCallback({
            entityType: 'cbt2_archive',
            categoryLabel: 'CBT 2 - Restore Database',
            title: 'Snapshot Database CBT 2 (Sebelum Restore)',
            detail: `${Object.keys(tables).length} tabel, ${totalItems} baris data`,
            itemCount: totalItems,
            deletedBy: meta.role,
            payload: { tables },
          });
        }
      }
      const next = replaceCbt2Database(req.body, true);
      res.json({ ok: true, db: { ...next, users: next.users.map(({ password_hash: _p, ...u }) => u) } });
    } catch (err) {
      res.status(400).json({ error: err instanceof Error ? err.message : 'Format file backup JSON CBT2 tidak valid.' });
    }
  });

  app.post('/api/cbt2/db/reset', (req, res) => {
    const meta = getClientSession(req);
    if (!meta || meta.role !== 'admin') return res.status(403).json({ error: 'Forbidden' });
    const currentDb = getDb();
    if (archiveCallback) {
      const tables: Record<string, unknown[]> = {};
      let totalItems = 0;
      for (const [k, v] of Object.entries(currentDb)) {
        if (Array.isArray(v) && v.length > 0) {
          tables[k] = v;
          totalItems += v.length;
        }
      }
      if (totalItems > 0) {
        archiveCallback({
          entityType: 'cbt2_archive',
          categoryLabel: 'CBT 2 - Reset Database',
          title: 'Snapshot Database CBT 2 (Sebelum Reset)',
          detail: `${Object.keys(tables).length} tabel, ${totalItems} baris data`,
          itemCount: totalItems,
          deletedBy: meta.role,
          payload: { tables },
        });
      }
    }
    const next = resetDb();
    res.json({ ok: true, db: { ...next, users: next.users.map(({ password_hash: _p, ...u }) => u) } });
  });

  app.post('/api/cbt2/db/clear-table', (req, res) => {
    const meta = getClientSession(req);
    if (!meta || meta.role !== 'admin') return res.status(403).json({ error: 'Forbidden' });
    const db = getDb();
    const { table } = req.body as { table: keyof Cbt2Database };
    if (Array.isArray(db[table])) {
      const rows = [...(db[table] as unknown[])];
      if (rows.length > 0 && archiveCallback) {
        archiveCallback({
          entityType: 'cbt2_archive',
          categoryLabel: 'CBT 2 - Kosongkan Tabel',
          title: `Tabel ${String(table)} (${rows.length} baris)`,
          detail: `Seluruh isi tabel ${String(table)} sebelum dikosongkan`,
          itemCount: rows.length,
          deletedBy: meta.role,
          payload: { tables: { [String(table)]: rows } },
        });
      }
      (db[table] as unknown[]).length = 0;
      saveDb();
      return res.json({ ok: true });
    }
    return res.status(400).json({ error: 'Tabel tidak dapat dikosongkan.' });
  });

}
