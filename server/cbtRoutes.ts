import fs from 'fs';
import path from 'path';
import { fileURLToPath } from 'url';
import express from 'express';

import { createSeedDatabase } from '../src/components/cbt/seedData.ts';
import type { BeeSmartDatabase, CbtJawaban, CbtKelas, CbtMapel, CbtSiswa, CbtSoal } from '../src/components/cbt/types.ts';
import type { ClassRoom, DeletedArchiveItem, LoginAppearanceSettings, Student, StsReportSettings, SubjectItem } from '../src/types.ts';
import { withNormalizedSettings } from '../src/utils/kopDefaults.ts';

export interface SchoolMasterSnapshot {
  classes: ClassRoom[];
  students: Student[];
  subjectItems: SubjectItem[];
  subjects: string[];
  activeAcademicYear?: string;
  stsSettings?: Partial<StsReportSettings>;
  loginSettings?: Partial<LoginAppearanceSettings>;
}

let masterProvider: (() => SchoolMasterSnapshot) | null = null;
let archiveCallback: ((input: Omit<DeletedArchiveItem, 'id' | 'deletedAt'>) => void) | null = null;

function slugMapelCode(name: string, idx: number): string {
  const cleaned = name
    .toUpperCase()
    .replace(/[^A-Z0-9]+/g, '')
    .slice(0, 6);
  return `${cleaned || 'MAPEL'}${String(idx + 1).padStart(2, '0')}`;
}

function normalizeTargetKelas(raw: unknown, fallback = 'ALL'): string {
  const parts = Array.isArray(raw)
    ? raw.map((x) => String(x || '').trim())
    : String(raw ?? '')
        .split(/[,;]+/)
        .map((x) => x.trim());
  const cleaned: string[] = [];
  const seen = new Set<string>();
  for (const part of parts) {
    if (!part) continue;
    const upper = part.toUpperCase();
    if (upper === 'ALL' || upper === 'SEMUA') return 'ALL';
    if (!seen.has(upper)) {
      seen.add(upper);
      cleaned.push(part);
    }
  }
  return cleaned.length > 0 ? cleaned.join(', ') : fallback;
}

function examMatchesStudentKelas(examKelas: unknown, studentKelas: unknown): boolean {
  const raw = String(examKelas ?? '').trim();
  if (!raw) return true;
  const student = String(studentKelas ?? '').trim().toUpperCase();
  const tokens = raw
    .split(/[,;]+/)
    .map((x) => x.trim().toUpperCase())
    .filter(Boolean);
  if (tokens.length === 0 || tokens.includes('ALL') || tokens.includes('SEMUA')) return true;
  return student !== '' && tokens.includes(student);
}

function syncFromSchoolMaster(forceSave = false): { kelas: number; mapel: number; siswa: number } {
  if (!masterProvider) {
    return { kelas: db.cbt_kelas.length, mapel: db.cbt_mapel.length, siswa: db.cbt_siswa.length };
  }
  const master = masterProvider();
  const today = new Date().toISOString().slice(0, 10);
  const normSts = withNormalizedSettings(master.stsSettings, today);
  const schoolName = normSts.schoolName || master.loginSettings?.schoolName || db.cbt_admin[0]?.XSekolah || 'SMP NEGERI 4 TULUNGAGUNG';
  const schoolLogo = master.loginSettings?.logoUrl || master.loginSettings?.websiteLogoUrl || normSts.logoRight || normSts.logoLeft || '';
  const npsnMatch = String(normSts.kopLines?.line4?.text || '').match(/[0-9]{6,12}/);
  const schoolCode = npsnMatch ? npsnMatch[0] : (db.cbt_admin[0]?.XKodeSekolah || 'SMP');
  const activeSetId = master.activeAcademicYear || db.cbt_setid.find((s) => s.XStatus === '1')?.XKodeAY || '2026/2027';

  let adminChanged = false;
  if (db.cbt_admin.length > 0) {
    const adm = db.cbt_admin[0];
    const nextAdmin = {
      ...adm,
      XSekolah: schoolName,
      XAlamat: normSts.schoolAddress || normSts.kopLines?.line5?.text || adm.XAlamat,
      XKepSek: normSts.principalName || adm.XKepSek,
      XNIPKepsek: normSts.principalNip || adm.XNIPKepsek,
      XKodeSekolah: schoolCode,
      ...(schoolLogo ? { XLogo: schoolLogo } : {}),
    };
    if (JSON.stringify(adm) !== JSON.stringify(nextAdmin)) {
      db.cbt_admin[0] = nextAdmin;
      adminChanged = true;
    }
  }

  const classById = new Map<string, ClassRoom>();
  for (const c of master.classes || []) {
    classById.set(c.id, c);
  }

  const nextKelas: CbtKelas[] = (master.classes || []).map((c, idx) => ({
    Urut: idx + 1,
    XKodeLevel: c.gradeLevel || 'ALL',
    XNamaKelas: c.name,
    XKodeJurusan: 'UMUM',
    XKodeKelas: c.name,
    XStatusKelas: '1',
    XKodeSekolah: schoolCode,
  }));

  const sourceSubjects: Array<{ code: string; name: string; kkm: number }> =
    (master.subjectItems || []).length > 0
      ? master.subjectItems.map((s, idx) => ({
          code: (s.code || slugMapelCode(s.name, idx)).trim().toUpperCase(),
          name: s.name.trim(),
          kkm: Number(s.kkm) || 75,
        }))
      : (master.subjects || []).map((name, idx) => ({
          code: slugMapelCode(name, idx),
          name: String(name).trim(),
          kkm: 75,
        }));

  const nextMapel: CbtMapel[] = sourceSubjects.map((s, idx) => ({
    Urut: idx + 1,
    XKodeKelas: 'ALL',
    XKodeMapel: s.code,
    XNamaMapel: s.name,
    XPersenUH: 70,
    XPersenUTS: 10,
    XPersenUAS: 20,
    XKKM: s.kkm,
    XMapelAgama: 'N',
    XKodeSekolah: schoolCode,
    XTglBuat: today,
  }));

  const existingStudentByKey = new Map<string, CbtSiswa>();
  for (const es of db.cbt_siswa) {
    existingStudentByKey.set(String(es.XNomerUjian || '').toLowerCase(), es);
    existingStudentByKey.set(String(es.XNIK || '').toLowerCase(), es);
  }

  const nextSiswa: CbtSiswa[] = (master.students || []).map((s, idx) => {
    const cls = classById.get(s.classId);
    const nisKey = (s.nis || s.id).trim();
    const prev =
      existingStudentByKey.get(nisKey.toLowerCase()) ||
      existingStudentByKey.get(String(s.nis || '').toLowerCase());
    const preservedNomer = prev?.XNomerUjian ? String(prev.XNomerUjian).trim() : '';
    const nomer = preservedNomer || nisKey;
    return {
      Urut: idx + 1,
      XNomerUjian: nomer,
      XNIK: nisKey,
      XKodeJurusan: 'UMUM',
      XNamaSiswa: s.name,
      XKodeKelas: cls?.name || prev?.XKodeKelas || 'UMUM',
      XKodeLevel: cls?.gradeLevel || prev?.XKodeLevel || 'ALL',
      XJenisKelamin: s.gender === 'P' ? 'P' : 'L',
      XPassword: prev?.XPassword && prev.XPassword !== 'AUTO' ? prev.XPassword : '123456',
      XFoto: prev?.XFoto || 'nouser.png',
      XAgama: prev?.XAgama || 'ISLAM',
      XSetId: activeSetId,
      XSesi: prev?.XSesi || 1,
      XRuang: prev?.XRuang || 'RUANG-1',
      XKodeSekolah: schoolCode,
      XPilihan: prev?.XPilihan || '',
    };
  });

  const changed =
    forceSave ||
    adminChanged ||
    JSON.stringify(db.cbt_kelas) !== JSON.stringify(nextKelas) ||
    JSON.stringify(db.cbt_mapel.map((m) => ({ c: m.XKodeMapel, n: m.XNamaMapel, k: m.XKKM }))) !==
      JSON.stringify(nextMapel.map((m) => ({ c: m.XKodeMapel, n: m.XNamaMapel, k: m.XKKM }))) ||
    JSON.stringify(db.cbt_siswa.map((s) => ({ u: s.XNomerUjian, n: s.XNamaSiswa, k: s.XKodeKelas, g: s.XJenisKelamin }))) !==
      JSON.stringify(nextSiswa.map((s) => ({ u: s.XNomerUjian, n: s.XNamaSiswa, k: s.XKodeKelas, g: s.XJenisKelamin })));

  if (nextKelas.length > 0) db.cbt_kelas = nextKelas;
  if (nextMapel.length > 0) db.cbt_mapel = nextMapel;
  if (nextSiswa.length > 0) db.cbt_siswa = nextSiswa;
  if (changed) {
    saveDatabase();
  }
  return { kelas: db.cbt_kelas.length, mapel: db.cbt_mapel.length, siswa: db.cbt_siswa.length };
}


const __filename = fileURLToPath(import.meta.url);
const __dirname = path.dirname(__filename);

const DATA_DIR = path.join(__dirname, '..', 'data');
const DB_FILE = path.join(DATA_DIR, 'cbt_database.json');

function normalizeCbtDatabase(raw: unknown): BeeSmartDatabase {
  const seed = createSeedDatabase();
  const src = (raw && typeof raw === 'object' && !Array.isArray(raw) ? raw : {}) as Partial<BeeSmartDatabase>;
  const pickArray = <T>(incoming: unknown, fallback: T[], useFallbackWhenEmpty = false): T[] => {
    if (!Array.isArray(incoming)) return fallback;
    if (useFallbackWhenEmpty && incoming.length === 0) return fallback;
    return incoming as T[];
  };
  const siswaUjian = pickArray(src.cbt_siswa_ujian, seed.cbt_siswa_ujian).filter(
    (s) => s && s.XNomerUjian && s.XNomerUjian !== 'admin' && !/^u01[35]$/i.test(s.XNomerUjian)
  );
  const jawaban = pickArray(src.cbt_jawaban, seed.cbt_jawaban).filter(
    (j) => j && j.XUserJawab && j.XUserJawab !== 'admin' && !/^u01[35]$/i.test(j.XUserJawab)
  );
  return {
    cbt_admin: pickArray(src.cbt_admin, seed.cbt_admin, true),
    cbt_user: pickArray(src.cbt_user, seed.cbt_user, true),
    cbt_setid: pickArray(src.cbt_setid, seed.cbt_setid, true),
    cbt_tes: pickArray(src.cbt_tes, seed.cbt_tes, true),
    server_sekolah: pickArray(src.server_sekolah, seed.server_sekolah, true),
    cbt_kelas: pickArray(src.cbt_kelas, seed.cbt_kelas),
    cbt_mapel: pickArray(src.cbt_mapel, seed.cbt_mapel),
    cbt_siswa: pickArray(src.cbt_siswa, seed.cbt_siswa),
    cbt_paketsoal: pickArray(src.cbt_paketsoal, seed.cbt_paketsoal),
    cbt_soal: pickArray(src.cbt_soal, seed.cbt_soal),
    cbt_tugas: pickArray(src.cbt_tugas, seed.cbt_tugas),
    cbt_ujian: pickArray(src.cbt_ujian, seed.cbt_ujian),
    cbt_siswa_ujian: siswaUjian,
    cbt_jawaban: jawaban,
    cbt_nilai: pickArray(src.cbt_nilai, seed.cbt_nilai),
    cbt_upload_file: pickArray(src.cbt_upload_file, seed.cbt_upload_file),
  };
}

let db: BeeSmartDatabase = loadDatabase();

function loadDatabase(): BeeSmartDatabase {
  try {
    if (fs.existsSync(DB_FILE)) {
      const raw = fs.readFileSync(DB_FILE, 'utf-8');
      const parsed = JSON.parse(raw) as BeeSmartDatabase;
      if (parsed && Array.isArray(parsed.cbt_admin) && Array.isArray(parsed.cbt_siswa)) {
        return normalizeCbtDatabase(parsed);
      }
    }
  } catch (err) {
    console.warn('[BeeSmart] Failed to load JSON snapshot, using seed:', err);
  }
  const seed = createSeedDatabase();
  saveDatabase(seed);
  return seed;
}

function saveDatabase(data: BeeSmartDatabase = db) {
  try {
    if (!fs.existsSync(DATA_DIR)) {
      fs.mkdirSync(DATA_DIR, { recursive: true });
    }
    fs.writeFileSync(DB_FILE, JSON.stringify(data, null, 2), 'utf-8');
  } catch (err) {
    console.warn('[BeeSmart] Failed to persist JSON snapshot:', err);
  }
}

export function getCbtDatabaseSnapshot(): BeeSmartDatabase {
  if (masterProvider) {
    syncFromSchoolMaster();
  }
  return JSON.parse(JSON.stringify(db)) as BeeSmartDatabase;
}

export function replaceCbtDatabase(incoming: unknown, syncWithMaster = true): BeeSmartDatabase {
  if (!incoming || typeof incoming !== 'object' || Array.isArray(incoming)) {
    throw new Error('Format database CBT tidak valid.');
  }
  const src = incoming as Record<string, unknown>;
  const hasCbtStructure =
    Array.isArray(src.cbt_admin) ||
    Array.isArray(src.cbt_siswa) ||
    Array.isArray(src.cbt_paketsoal) ||
    Array.isArray(src.cbt_soal) ||
    Array.isArray(src.cbt_ujian) ||
    Array.isArray(src.cbt_nilai);
  if (!hasCbtStructure) {
    throw new Error('Struktur tabel CBT (cbt_admin/cbt_siswa/cbt_paketsoal) tidak ditemukan.');
  }
  db = normalizeCbtDatabase(src);
  saveDatabase(db);
  if (syncWithMaster && masterProvider) {
    syncFromSchoolMaster(true);
  }
  return JSON.parse(JSON.stringify(db)) as BeeSmartDatabase;
}

function nextId<T extends { Urut?: number; Urutan?: number }>(list: T[], field: 'Urut' | 'Urutan' = 'Urut'): number {
  let max = 0;
  for (const item of list) {
    const val = Number(item[field] || 0);
    if (val > max) max = val;
  }
  return max + 1;
}

function generateToken(len = 5): string {
  // Sesuai panel/pages/ambil_token.php
  const chars = 'ABCDEFGHIJKLMOPQRSTUVXWYZ';
  let out = '';
  for (let i = 0; i < len; i++) {
    out += chars.charAt(Math.floor(Math.random() * chars.length));
  }
  return out;
}

function shuffle<T>(arr: T[]): T[] {
  const copy = [...arr];
  for (let i = copy.length - 1; i > 0; i--) {
    const j = Math.floor(Math.random() * (i + 1));
    [copy[i], copy[j]] = [copy[j], copy[i]];
  }
  return copy;
}

function nowTimeStr(): string {
  return new Date().toTimeString().slice(0, 8);
}

function todayDateStr(): string {
  const d = new Date();
  return [
    d.getFullYear(),
    String(d.getMonth() + 1).padStart(2, '0'),
    String(d.getDate()).padStart(2, '0'),
  ].join('-');
}

function normalizeTimeHms(raw: unknown, fallback = '07:00:00'): string {
  const s = String(raw ?? '').trim();
  if (!s) return fallback;
  const match = s.match(/^(\d{1,2}):(\d{2})(?::(\d{2}))?$/);
  if (!match) return fallback;
  const hh = String(Math.min(23, Math.max(0, Number(match[1])))).padStart(2, '0');
  const mm = String(Math.min(59, Math.max(0, Number(match[2])))).padStart(2, '0');
  const ss = String(Math.min(59, Math.max(0, Number(match[3] || 0)))).padStart(2, '0');
  return `${hh}:${mm}:${ss}`;
}

function normalizeDateIso(raw: unknown, fallback: string): string {
  const s = String(raw ?? '').trim();
  return /^\d{4}-\d{2}-\d{2}$/.test(s) ? s : fallback;
}

function formatDateIdShort(iso: string): string {
  const m = String(iso || '').trim().match(/^(\d{4})-(\d{2})-(\d{2})$/);
  return m ? `${m[3]}/${m[2]}/${m[1]}` : iso;
}

type ExamScheduleState = 'upcoming' | 'open' | 'ended' | 'inactive';

function evaluateExamSchedule(exam: {
  XStatusUjian?: string;
  XTglUjian?: string;
  XJamUjian?: string;
  XTglSelesai?: string;
  XBatasMasuk?: string;
}): { state: ExamScheduleState; startDate: string; startTime: string; endDate: string; endTime: string; message: string } {
  const today = todayDateStr();
  const startDate = normalizeDateIso(exam.XTglUjian, today);
  const startTime = normalizeTimeHms(exam.XJamUjian, '00:00:00');
  const endDate = normalizeDateIso(exam.XTglSelesai || exam.XTglUjian, startDate);
  const endTime = normalizeTimeHms(exam.XBatasMasuk, '23:59:00');
  if (exam.XStatusUjian !== '1') {
    return { state: 'inactive', startDate, startTime, endDate, endTime, message: 'Jadwal ujian belum diaktifkan.' };
  }
  const nowKey = `${todayDateStr()} ${nowTimeStr()}`;
  const startKey = `${startDate} ${startTime}`;
  const endKey = `${endDate} ${endTime}`;
  if (nowKey < startKey) {
    return {
      state: 'upcoming',
      startDate,
      startTime,
      endDate,
      endTime,
      message: `Ujian belum dimulai. Jadwal dibuka mulai ${formatDateIdShort(startDate)} pukul ${startTime.slice(0, 5)}.`,
    };
  }
  if (nowKey > endKey) {
    return {
      state: 'ended',
      startDate,
      startTime,
      endDate,
      endTime,
      message: `Waktu jadwal ujian telah berakhir pada ${formatDateIdShort(endDate)} pukul ${endTime.slice(0, 5)}.`,
    };
  }
  return { state: 'open', startDate, startTime, endDate, endTime, message: '' };
}

function normalizeOptionalLimit(raw: unknown): number | null {
  if (raw === null || raw === undefined || raw === '') return null;
  const num = Number(raw);
  if (!Number.isFinite(num) || num < 0) return null;
  return Math.floor(num);
}

function syncPaketCounts(kodeSoal: string) {
  const paket = db.cbt_paketsoal.find((p) => p.XKodeSoal === kodeSoal);
  if (!paket) return;
  const items = db.cbt_soal.filter((s) => s.XKodeSoal === kodeSoal);
  paket.XPilGanda = items.filter((s) => s.XJenisSoal === 1).length;
  paket.XEsai = items.filter((s) => s.XJenisSoal === 2).length;
  paket.XJumSoal = items.length;
  paket.JumUjian = items.length;
}

const router = express.Router();
router.use(express.json({ limit: '10mb' }));

// Public bootstrap info
router.get('/bootstrap', (_req, res) => {
  db = loadDatabase();
  syncFromSchoolMaster();
  const master = masterProvider ? masterProvider() : null;
  const school = db.cbt_admin[0];
  const activeSetId = db.cbt_setid.find((s) => s.XStatus === '1') || db.cbt_setid[0];
  const activeExams = db.cbt_ujian.filter((u) => u.XStatusUjian === '1');
  const today = new Date().toISOString().slice(0, 10);
  res.json({
    school,
    stsSettings: withNormalizedSettings(master?.stsSettings, today),
    loginLogoUrl: master?.loginSettings?.logoUrl || master?.loginSettings?.websiteLogoUrl || '',
    activeAcademicYear: master?.activeAcademicYear || activeSetId?.XKodeAY || '2026/2027',
    activeSetId,
    serverSekolah: db.server_sekolah[0],
    tesTypes: db.cbt_tes,
    activeExams: activeExams.map((u) => ({
      ...u,
      XNamaMapel: db.cbt_mapel.find((m) => m.XKodeMapel === u.XKodeMapel)?.XNamaMapel || u.XKodeMapel,
    })),
    counts: {
      kelas: db.cbt_kelas.length,
      mapel: db.cbt_mapel.length,
      siswa: db.cbt_siswa.length,
      paketsoal: db.cbt_paketsoal.length,
      soal: db.cbt_soal.length,
      ujian: db.cbt_ujian.length,
      ujianAktif: activeExams.length,
      pesertaAktif: db.cbt_siswa_ujian.filter((s) => s.XStatusUjian === '1').length,
      pesertaSelesai: db.cbt_siswa_ujian.filter((s) => s.XStatusUjian === '9').length,
      jawaban: db.cbt_jawaban.length,
      nilai: db.cbt_nilai.length,
      tugas: db.cbt_tugas.length,
      uploadFile: db.cbt_upload_file.length,
      users: db.cbt_user.length,
    },
  });
});

// Full DB export & restore/reset
router.get('/db', (_req, res) => {
  res.json(getCbtDatabaseSnapshot());
});

router.post('/db/reset', (req, res) => {
  if (archiveCallback) {
    const tables: Record<string, unknown[]> = {};
    let totalItems = 0;
    for (const [k, v] of Object.entries(db)) {
      if (Array.isArray(v) && v.length > 0 && k !== 'cbt_admin') {
        tables[k] = v;
        totalItems += v.length;
      }
    }
    if (totalItems > 0) {
      const actor = String(req.headers['x-actor-name'] || req.headers['x-actor-role'] || 'Admin').trim() || 'Admin';
      archiveCallback({
        entityType: 'cbt_archive',
        categoryLabel: 'CBT 1 - Reset Database',
        title: 'Snapshot Database CBT 1 (Sebelum Reset)',
        detail: `${Object.keys(tables).length} tabel, ${totalItems} baris data`,
        itemCount: totalItems,
        deletedBy: actor,
        payload: { tables },
      });
    }
  }
  db = createSeedDatabase();
  saveDatabase();
  res.json({ ok: true, db });
});

router.post('/db/restore', (req, res) => {
  const incoming = req.body as BeeSmartDatabase;
  if (!incoming || !Array.isArray(incoming.cbt_admin) || !Array.isArray(incoming.cbt_siswa)) {
    return res.status(400).json({ error: 'Format file backup JSON tidak valid.' });
  }
  if (archiveCallback) {
    const tables: Record<string, unknown[]> = {};
    let totalItems = 0;
    for (const [k, v] of Object.entries(db)) {
      if (Array.isArray(v) && v.length > 0 && k !== 'cbt_admin') {
        tables[k] = v;
        totalItems += v.length;
      }
    }
    if (totalItems > 0) {
      const actor = String(req.headers['x-actor-name'] || req.headers['x-actor-role'] || 'Admin').trim() || 'Admin';
      archiveCallback({
        entityType: 'cbt_archive',
        categoryLabel: 'CBT 1 - Restore Database',
        title: 'Snapshot Database CBT 1 (Sebelum Restore)',
        detail: `${Object.keys(tables).length} tabel, ${totalItems} baris data`,
        itemCount: totalItems,
        deletedBy: actor,
        payload: { tables },
      });
    }
  }
  replaceCbtDatabase(incoming, false);
  res.json({ ok: true });
});

// Authentication
router.post('/auth/admin', (req, res) => {
  const { username, password, role } = req.body || {};
  const loginVal = role === 'guru' ? 0 : 1;
  const user = db.cbt_user.find(
    (u) =>
      u.Username === String(username || '').trim() &&
      u.Password === String(password || '').trim() &&
      u.Status === '1' &&
      (role ? u.login === loginVal : true)
  );
  if (!user) {
    return res.status(401).json({ error: 'Username, Password, atau hak akses tidak sesuai.' });
  }
  const activeSetId = db.cbt_setid.find((s) => s.XStatus === '1') || db.cbt_setid[0];
  res.json({
    user: {
      Urut: user.Urut,
      Username: user.Username,
      Nama: user.Nama || user.Username,
      NIP: user.NIP,
      login: user.login,
      role: user.login === 1 ? 'admin' : 'guru',
    },
    tahunAjaran: activeSetId?.XKodeAY || '2016/2017',
    kodeSekolah: db.cbt_admin[0]?.XKodeSekolah || 'P9999991',
  });
});

router.post('/auth/student', (req, res) => {
  const { username, password } = req.body || {};
  const student = db.cbt_siswa.find(
    (s) =>
      s.XNomerUjian.toLowerCase() === String(username || '').trim().toLowerCase() &&
      s.XPassword === String(password || '').trim()
  );
  if (!student) {
    return res.status(401).json({ error: 'Nomor Ujian atau Password peserta salah.' });
  }
  const activeExam = db.cbt_ujian.find(
    (u) =>
      u.XStatusUjian === '1' &&
      examMatchesStudentKelas(u.XKodeKelas, student.XKodeKelas) &&
      (u.XKodeJurusan === 'ALL' || u.XKodeJurusan === student.XKodeJurusan)
  );
  const existingAttempt = activeExam
    ? db.cbt_siswa_ujian.find(
        (su) => su.XNomerUjian === student.XNomerUjian && su.XTokenUjian === activeExam.XTokenUjian
      )
    : undefined;
  const mapelName = activeExam
    ? db.cbt_mapel.find((m) => m.XKodeMapel === activeExam.XKodeMapel)?.XNamaMapel || activeExam.XKodeMapel
    : '';
  const paket = activeExam
    ? db.cbt_paketsoal.find((p) => p.XKodeSoal === activeExam.XKodeSoal)
    : undefined;

  const activePgLimit = activeExam
    ? normalizeOptionalLimit(activeExam.XTampilPilGanda ?? paket?.XTampilPilGanda)
    : null;
  const activeEsaiLimit = activeExam
    ? normalizeOptionalLimit(activeExam.XTampilEsai ?? paket?.XTampilEsai)
    : null;
  const effectivePgCount = activeExam
    ? activePgLimit !== null
      ? Math.min(Number(paket?.XPilGanda ?? activeExam.XPilGanda ?? 0), activePgLimit)
      : Number(paket?.XPilGanda ?? activeExam.XPilGanda ?? 0)
    : 0;
  const effectiveEsaiCount = activeExam
    ? activeEsaiLimit !== null
      ? Math.min(Number(paket?.XEsai ?? activeExam.XEsai ?? 0), activeEsaiLimit)
      : Number(paket?.XEsai ?? activeExam.XEsai ?? 0)
    : 0;

  const activeSched = activeExam ? evaluateExamSchedule(activeExam) : null;

  res.json({
    student,
    activeExam: activeExam
      ? {
          ...activeExam,
          XTglSelesai: activeSched?.endDate || activeExam.XTglSelesai || activeExam.XTglUjian,
          XPilGanda: effectivePgCount,
          XEsai: effectiveEsaiCount,
          XJumSoal: effectivePgCount + effectiveEsaiCount,
          XNamaMapel: mapelName,
          XPaketSoal: paket?.XPaketSoal || activeExam.XKodeSoal,
          scheduleStatus: activeSched?.state || 'open',
        }
      : null,
    attemptStatus: existingAttempt?.XStatusUjian || '0',
  });
});

// Student exam confirmation
router.post('/exam/confirm', (req, res) => {
  const { nomerUjian, token } = req.body || {};
  const student = db.cbt_siswa.find((s) => s.XNomerUjian === nomerUjian);
  if (!student) return res.status(404).json({ error: 'Peserta tidak ditemukan.' });

  const exam = db.cbt_ujian.find(
    (u) =>
      u.XStatusUjian === '1' &&
      u.XTokenUjian.toUpperCase() === String(token || '').trim().toUpperCase() &&
      examMatchesStudentKelas(u.XKodeKelas, student.XKodeKelas) &&
      (!u.XKodeJurusan || u.XKodeJurusan === 'ALL' || u.XKodeJurusan === 'UMUM' || u.XKodeJurusan === student.XKodeJurusan)
  );
  if (!exam) {
    return res.status(400).json({ error: 'Token tidak valid atau ujian belum aktif untuk kelas Anda.' });
  }
  const existing = db.cbt_siswa_ujian.find(
    (su) => su.XNomerUjian === student.XNomerUjian && su.XTokenUjian === exam.XTokenUjian
  );
  if (existing && existing.XStatusUjian === '9') {
    return res.status(409).json({ error: 'Status Tes sudah SELESAI untuk token ini.' });
  }
  const schedCheck = evaluateExamSchedule(exam);
  if (schedCheck.state === 'upcoming' || schedCheck.state === 'ended') {
    return res.status(403).json({ error: schedCheck.message });
  }
  res.json({ ok: true, exam });
});

// Save remaining timer heartbeat
router.post('/exam/heartbeat', (req, res) => {
  const { nomerUjian, token, sisaWaktu } = req.body || {};
  const attempt = db.cbt_siswa_ujian.find(
    (su) =>
      su.XNomerUjian === String(nomerUjian || '').trim() &&
      su.XTokenUjian.toUpperCase() === String(token || '').trim().toUpperCase() &&
      su.XStatusUjian === '1'
  );
  if (!attempt) return res.json({ ok: false });
  if (sisaWaktu) attempt.XSisaWaktu = String(sisaWaktu).slice(0, 8);
  attempt.XLastUpdate = nowTimeStr();
  saveDatabase();
  res.json({ ok: true });
});

// Student exam start / resume
router.post('/exam/start', (req, res) => {
  const { nomerUjian, token } = req.body || {};
  const student = db.cbt_siswa.find((s) => s.XNomerUjian === nomerUjian);
  const exam = db.cbt_ujian.find(
    (u) => u.XTokenUjian.toUpperCase() === String(token || '').trim().toUpperCase() && u.XStatusUjian === '1'
  );
  if (!student || !exam) {
    return res.status(400).json({ error: 'Peserta atau ujian aktif tidak ditemukan.' });
  }

  let attempt = db.cbt_siswa_ujian.find(
    (su) => su.XNomerUjian === student.XNomerUjian && su.XTokenUjian === exam.XTokenUjian
  );
  if (attempt && attempt.XStatusUjian === '9') {
    return res.status(409).json({ error: 'Status Tes sudah SELESAI untuk token ini. Hubungi proktor/admin untuk reset login.' });
  }
  const startSched = evaluateExamSchedule(exam);
  if (startSched.state === 'upcoming' || startSched.state === 'ended') {
    return res.status(403).json({ error: startSched.message });
  }

  if (!attempt) {
    const paket = db.cbt_paketsoal.find((p) => p.XKodeSoal === exam.XKodeSoal);
    const limitPg = normalizeOptionalLimit(exam.XTampilPilGanda ?? paket?.XTampilPilGanda);
    const limitEsai = normalizeOptionalLimit(exam.XTampilEsai ?? paket?.XTampilEsai);
    const soalAll = db.cbt_soal.filter((s) => s.XKodeSoal === exam.XKodeSoal);
    const pgFixed = soalAll.filter((s) => s.XJenisSoal === 1 && s.XAcakSoal === 'T');
    const pgRand = soalAll.filter((s) => s.XJenisSoal === 1 && s.XAcakSoal !== 'T');
    const esaiFixed = soalAll.filter((s) => s.XJenisSoal === 2 && s.XAcakSoal === 'T');
    const esaiRand = soalAll.filter((s) => s.XJenisSoal === 2 && s.XAcakSoal !== 'T');

    let orderedPg = exam.XAcakSoal === 'Y' ? [...pgFixed, ...shuffle(pgRand)] : soalAll.filter((s) => s.XJenisSoal === 1);
    let orderedEsai = exam.XAcakSoal === 'Y' ? [...esaiFixed, ...shuffle(esaiRand)] : soalAll.filter((s) => s.XJenisSoal === 2);
    if (limitPg !== null) {
      orderedPg = orderedPg.slice(0, limitPg);
    }
    if (limitEsai !== null) {
      orderedEsai = orderedEsai.slice(0, limitEsai);
    }
    const chosenQuestions: CbtSoal[] = [...orderedPg, ...orderedEsai];

    const now = nowTimeStr();
    const today = todayDateStr();
    attempt = {
      Urut: nextId(db.cbt_siswa_ujian),
      XNomerUjian: student.XNomerUjian,
      XNISN: student.XNIK,
      XKodeKelas: student.XKodeKelas,
      XKodeMapel: exam.XKodeMapel,
      XKodeSoal: exam.XKodeSoal,
      XPilGanda: orderedPg.length,
      XEsai: orderedEsai.length,
      XJumSoal: chosenQuestions.length,
      XTglUjian: `${today} ${now}`,
      XJamUjian: exam.XJamUjian,
      XMulaiUjian: now,
      XLastUpdate: now,
      XSisaWaktu: exam.XLamaUjian || '01:00:00',
      XLamaUjian: exam.XLamaUjian || '01:00:00',
      XTargetUjian: exam.XBatasMasuk || '23:59:00',
      XTokenUjian: exam.XTokenUjian,
      XSelesaiUjian: '',
      XSetId: exam.XSetId,
      XKodeUjian: exam.XKodeUjian,
      XSesi: student.XSesi,
      XStatusUjian: '1',
      XKodeSekolah: student.XKodeSekolah,
      XGetIP: req.ip || '127.0.0.1',
    };
    db.cbt_siswa_ujian.push(attempt);

    chosenQuestions.forEach((q, idx) => {
      const optCount = Math.min(5, Math.max(2, exam.XJumPilihan || 4));
      const baseOpts = [1, 2, 3, 4, 5].slice(0, optCount);
      const finalOpts = q.XJenisSoal === 1 && q.XAcakOpsi === 'Y' ? shuffle(baseOpts) : baseOpts;
      const row: CbtJawaban = {
        Urutan: nextId(db.cbt_jawaban, 'Urutan'),
        Urut: idx + 1,
        XNomerSoal: q.XNomerSoal,
        XKodeUjian: exam.XKodeUjian,
        XKodeKelas: student.XKodeKelas,
        XKodeJurusan: student.XKodeJurusan,
        XKodeMapel: exam.XKodeMapel,
        XKodeSoal: exam.XKodeSoal,
        XJenisSoal: q.XJenisSoal,
        XTokenUjian: exam.XTokenUjian,
        XA: finalOpts[0] || 0,
        XB: finalOpts[1] || 0,
        XC: finalOpts[2] || 0,
        XD: finalOpts[3] || 0,
        XE: finalOpts[4] || 0,
        XJawaban: '',
        XTemp: '',
        XJawabanEsai: '',
        XKodeJawab: '',
        XNilaiJawab: '',
        XNilai: 0,
        XNilaiEsai: 0,
        XRagu: '0',
        XMulai: 0,
        XPutar: 0,
        XMulaiV: 0,
        XPutarV: 0,
        XTglJawab: today,
        XJamJawab: now,
        XKunciJawaban: q.XKunciJawaban,
        XUserJawab: student.XNomerUjian,
        Campur: exam.XTokenUjian,
        XSetId: exam.XSetId,
        XSemester: exam.XSemester,
        XUserPeriksa: '',
        XTglPeriksa: '',
        XJamPeriksa: '',
      };
      db.cbt_jawaban.push(row);
    });
    saveDatabase();
  }

  const answers = db.cbt_jawaban
    .filter((j) => j.XUserJawab === student.XNomerUjian && j.XTokenUjian === exam.XTokenUjian)
    .sort((a, b) => a.Urut - b.Urut);

  const items = answers.map((ans) => {
    const q = db.cbt_soal.find((s) => s.XKodeSoal === ans.XKodeSoal && s.XNomerSoal === ans.XNomerSoal);
    const getOptText = (num: number) => {
      if (num === 1) return q?.XJawab1 || '';
      if (num === 2) return q?.XJawab2 || '';
      if (num === 3) return q?.XJawab3 || '';
      if (num === 4) return q?.XJawab4 || '';
      if (num === 5) return q?.XJawab5 || '';
      return '';
    };
    const getOptImage = (num: number) => {
      if (num === 1) return q?.XGambarJawab1 || '';
      if (num === 2) return q?.XGambarJawab2 || '';
      if (num === 3) return q?.XGambarJawab3 || '';
      if (num === 4) return q?.XGambarJawab4 || '';
      if (num === 5) return q?.XGambarJawab5 || '';
      return '';
    };
    const options =
      ans.XJenisSoal === 1
        ? ([
            { letter: 'A', num: ans.XA, text: getOptText(ans.XA), image: getOptImage(ans.XA) },
            { letter: 'B', num: ans.XB, text: getOptText(ans.XB), image: getOptImage(ans.XB) },
            { letter: 'C', num: ans.XC, text: getOptText(ans.XC), image: getOptImage(ans.XC) },
            { letter: 'D', num: ans.XD, text: getOptText(ans.XD), image: getOptImage(ans.XD) },
            { letter: 'E', num: ans.XE, text: getOptText(ans.XE), image: getOptImage(ans.XE) },
          ].filter((o) => o.num > 0 && (o.text !== '' || o.image !== '')))
        : [];

    return {
      answer: ans,
      question: q
        ? {
            Urut: q.Urut,
            XNomerSoal: q.XNomerSoal,
            XJenisSoal: q.XJenisSoal,
            XTanya: q.XTanya,
            XAudioTanya: q.XAudioTanya,
            XVideoTanya: q.XVideoTanya,
            XGambarTanya: q.XGambarTanya,
            XKategori: q.XKategori,
          }
        : null,
      options,
    };
  });

  const mapelName = db.cbt_mapel.find((m) => m.XKodeMapel === exam.XKodeMapel)?.XNamaMapel || exam.XKodeMapel;
  res.json({ attempt, exam: { ...exam, XNamaMapel: mapelName }, items });
});

// Save answer (MC or Essay) - mirrors simpan.php
router.post('/exam/save-answer', (req, res) => {
  const { nomerUjian, token, urut, jawaban } = req.body || {};
  const row = db.cbt_jawaban.find(
    (j) => j.XUserJawab === nomerUjian && j.XTokenUjian === token && j.Urut === Number(urut)
  );
  if (!row) return res.status(404).json({ error: 'Baris jawaban tidak ditemukan.' });

  const now = nowTimeStr();
  const today = todayDateStr();
  if (row.XJenisSoal === 2) {
    row.XJawabanEsai = String(jawaban ?? '');
    row.XTglJawab = today;
    row.XJamJawab = now;
  } else {
    const letter = String(jawaban || '').toUpperCase() as 'A' | 'B' | 'C' | 'D' | 'E';
    const mappedNum = row[`X${letter}` as 'XA' | 'XB' | 'XC' | 'XD' | 'XE'];
    row.XJawaban = letter;
    row.XKodeJawab = `X${letter}`;
    row.XNilaiJawab = String(mappedNum || '');
    row.XNilai = String(mappedNum || '') === String(row.XKunciJawaban) ? 1 : 0;
    row.XTglJawab = today;
    row.XJamJawab = now;
  }
  const attempt = db.cbt_siswa_ujian.find((su) => su.XNomerUjian === nomerUjian && su.XTokenUjian === token);
  if (attempt) attempt.XLastUpdate = now;
  saveDatabase();
  res.json({ ok: true, answer: row });
});

// Save ragu-ragu - mirrors simpanragu.php
router.post('/exam/save-ragu', (req, res) => {
  const { nomerUjian, token, urut, ragu } = req.body || {};
  const row = db.cbt_jawaban.find(
    (j) => j.XUserJawab === nomerUjian && j.XTokenUjian === token && j.Urut === Number(urut)
  );
  if (!row) return res.status(404).json({ error: 'Baris jawaban tidak ditemukan.' });
  row.XRagu = ragu ? '1' : '0';
  saveDatabase();
  res.json({ ok: true, answer: row });
});

// Finish exam - mirrors akhir.php / selesai.php
router.post('/exam/finish', (req, res) => {
  const { nomerUjian, token } = req.body || {};
  const attempt = db.cbt_siswa_ujian.find((su) => su.XNomerUjian === nomerUjian && su.XTokenUjian === token);
  if (!attempt) return res.status(404).json({ error: 'Sesi ujian peserta tidak ditemukan.' });

  const now = nowTimeStr();
  const today = todayDateStr();
  attempt.XStatusUjian = '9';
  attempt.XSelesaiUjian = now;
  attempt.XLastUpdate = now;

  const ansRows = db.cbt_jawaban.filter((j) => j.XUserJawab === nomerUjian && j.XTokenUjian === token);
  const pgRows = ansRows.filter((j) => j.XJenisSoal === 1);
  const esaiRows = ansRows.filter((j) => j.XJenisSoal === 2);
  const benar = pgRows.filter((j) => j.XNilai === 1).length;
  const salah = pgRows.length - benar;
  const nilaiPg = pgRows.length > 0 ? Math.round((benar / pgRows.length) * 10000) / 100 : 0;
  const paket = db.cbt_paketsoal.find((p) => p.XKodeSoal === attempt.XKodeSoal);
  const persenPil = paket ? paket.XPersenPil : 100;
  const persenEsai = paket ? paket.XPersenEsai : 0;
  const esaiScore =
    esaiRows.length > 0
      ? esaiRows.reduce((acc, r) => acc + (Number(r.XNilaiEsai) || 0), 0) / esaiRows.length
      : 0;
  const totalNilai =
    esaiRows.length > 0 && persenEsai > 0
      ? Math.round(((nilaiPg * persenPil) / 100 + (esaiScore * persenEsai) / 100) * 100) / 100
      : nilaiPg;

  const existing = db.cbt_nilai.find(
    (n) => n.XNomerUjian === nomerUjian && n.XTokenUjian === token && n.XKodeSoal === attempt.XKodeSoal
  );
  let nilaiRow;
  if (existing) {
    existing.XJumSoal = ansRows.length;
    existing.XBenar = benar;
    existing.XSalah = salah;
    existing.XNilai = nilaiPg;
    existing.XPersenPil = persenPil;
    existing.XPersenEsai = persenEsai;
    existing.XEsai = Math.round(esaiScore * 100) / 100;
    existing.XTotalNilai = totalNilai;
    nilaiRow = existing;
  } else {
    nilaiRow = {
      Urut: nextId(db.cbt_nilai),
      XNomerUjian: nomerUjian,
      XNIK: attempt.XNISN,
      XKodeUjian: attempt.XKodeUjian,
      XTokenUjian: token,
      XTgl: today,
      XJumSoal: ansRows.length,
      XBenar: benar,
      XSalah: salah,
      XNilai: nilaiPg,
      XPersenPil: persenPil,
      XPersenEsai: persenEsai,
      XEsai: Math.round(esaiScore * 100) / 100,
      XTotalNilai: totalNilai,
      XKodeMapel: attempt.XKodeMapel,
      XKodeKelas: attempt.XKodeKelas,
      XKodeSoal: attempt.XKodeSoal,
      XSetId: attempt.XSetId,
      XSemester: 1,
    };
    db.cbt_nilai.push(nilaiRow);
  }
  saveDatabase();
  res.json({ ok: true, attempt, nilai: nilaiRow });
});

// Admin CRUD: School identity
router.get('/admin/school', (_req, res) => res.json(db.cbt_admin[0] || null));
router.put('/admin/school', (req, res) => {
  const lockedKepsek = db.cbt_admin[0]?.XKepSek;
  const lockedNipKepsek = db.cbt_admin[0]?.XNIPKepsek;
  if (!db.cbt_admin[0]) {
    db.cbt_admin.push({ ...req.body, Urut: 1 });
  } else {
    db.cbt_admin[0] = {
      ...db.cbt_admin[0],
      ...req.body,
      ...(lockedKepsek !== undefined ? { XKepSek: lockedKepsek } : {}),
      ...(lockedNipKepsek !== undefined ? { XNIPKepsek: lockedNipKepsek } : {}),
    };
  }
  saveDatabase();
  res.json(db.cbt_admin[0]);
});

// Standalone settings for Proktor & Pengawas Ruang (Kepala Sekolah remains locked to live app master)
router.put('/berita-acara/petugas', (req, res) => {
  const { proktorName, proktorNip, pengawasName, pengawasNip, ujianUrut } = req.body || {};
  const cleanProktor = String(proktorName ?? '').trim();
  const cleanProktorNip = String(proktorNip ?? '').trim();
  const cleanPengawas = String(pengawasName ?? '').trim();
  const cleanPengawasNip = String(pengawasNip ?? '').trim();

  if (db.cbt_admin[0]) {
    db.cbt_admin[0] = {
      ...db.cbt_admin[0],
      XAdmin: cleanProktor,
      XNIPAdmin: cleanProktorNip,
      XPengawas: cleanPengawas,
      XNIPPengawas: cleanPengawasNip,
    };
  }

  let updatedUjian = null;
  if (ujianUrut !== undefined && ujianUrut !== null && Number(ujianUrut) > 0) {
    const idx = db.cbt_ujian.findIndex((u) => u.Urut === Number(ujianUrut));
    if (idx >= 0) {
      db.cbt_ujian[idx] = {
        ...db.cbt_ujian[idx],
        XPengawas: cleanPengawas,
        XNIPPengawas: cleanPengawasNip,
      };
      updatedUjian = db.cbt_ujian[idx];
    }
  }

  saveDatabase();
  res.json({ ok: true, school: db.cbt_admin[0] || null, ujian: updatedUjian });
});

// Admin CRUD: Users
router.get('/users', (_req, res) => res.json(db.cbt_user));
router.post('/users', (req, res) => {
  const row = { ...req.body, Urut: nextId(db.cbt_user) };
  db.cbt_user.push(row);
  saveDatabase();
  res.json(row);
});
router.put('/users/:urut', (req, res) => {
  const idx = db.cbt_user.findIndex((u) => u.Urut === Number(req.params.urut));
  if (idx < 0) return res.status(404).json({ error: 'Not found' });
  db.cbt_user[idx] = { ...db.cbt_user[idx], ...req.body };
  saveDatabase();
  res.json(db.cbt_user[idx]);
});
router.delete('/users/:urut', (req, res) => {
  const item = db.cbt_user.find((u) => u.Urut === Number(req.params.urut));
  if (item && archiveCallback) {
    archiveCallback({
      entityType: 'cbt_archive',
      categoryLabel: 'CBT 1 - Pengguna',
      title: item.Nama || item.Username,
      detail: `Username: ${item.Username}`,
      itemCount: 1,
      deletedBy: 'Admin',
      payload: { tables: { cbt_user: [item] } },
    });
  }
  db.cbt_user = db.cbt_user.filter((u) => u.Urut !== Number(req.params.urut));
  saveDatabase();
  res.json({ ok: true });
});

// Admin CRUD: Tahun Ajaran (cbt_setid)
router.get('/setid', (_req, res) => res.json(db.cbt_setid));
router.post('/setid/:urut/activate', (req, res) => {
  const target = Number(req.params.urut);
  db.cbt_setid.forEach((s) => {
    s.XStatus = s.Urut === target ? '1' : '0';
  });
  saveDatabase();
  res.json(db.cbt_setid);
});

// Admin CRUD: Kelas (auto-synced from active school app master data)
router.get('/kelas', (_req, res) => {
  syncFromSchoolMaster();
  res.json(db.cbt_kelas);
});
router.post('/kelas', (req, res) => {
  const row = {
    ...req.body,
    XKodeJurusan: req.body.XKodeJurusan || 'UMUM',
    Urut: nextId(db.cbt_kelas),
    XStatusKelas: req.body.XStatusKelas || '1',
    XKodeSekolah: db.cbt_admin[0]?.XKodeSekolah || 'P9999991',
  };
  db.cbt_kelas.push(row);
  saveDatabase();
  res.json(row);
});
router.put('/kelas/:urut', (req, res) => {
  const idx = db.cbt_kelas.findIndex((k) => k.Urut === Number(req.params.urut));
  if (idx < 0) return res.status(404).json({ error: 'Not found' });
  db.cbt_kelas[idx] = { ...db.cbt_kelas[idx], ...req.body };
  saveDatabase();
  res.json(db.cbt_kelas[idx]);
});
router.delete('/kelas/:urut', (req, res) => {
  const item = db.cbt_kelas.find((k) => k.Urut === Number(req.params.urut));
  if (item && archiveCallback) {
    archiveCallback({
      entityType: 'cbt_archive',
      categoryLabel: 'CBT 1 - Kelas',
      title: item.XNamaKelas || item.XKodeKelas,
      detail: `Tingkat: ${item.XKodeLevel || '-'}`,
      itemCount: 1,
      deletedBy: 'Admin',
      payload: { tables: { cbt_kelas: [item] } },
    });
  }
  db.cbt_kelas = db.cbt_kelas.filter((k) => k.Urut !== Number(req.params.urut));
  saveDatabase();
  res.json({ ok: true });
});

// Admin CRUD: Mapel (auto-synced from active school app master data)
router.get('/mapel', (_req, res) => {
  syncFromSchoolMaster();
  res.json(db.cbt_mapel);
});
router.post('/mapel', (req, res) => {
  const row = {
    ...req.body,
    Urut: nextId(db.cbt_mapel),
    XTglBuat: todayDateStr(),
    XKodeSekolah: db.cbt_admin[0]?.XKodeSekolah || 'P9999991',
  };
  db.cbt_mapel.push(row);
  saveDatabase();
  res.json(row);
});
router.put('/mapel/:urut', (req, res) => {
  const idx = db.cbt_mapel.findIndex((m) => m.Urut === Number(req.params.urut));
  if (idx < 0) return res.status(404).json({ error: 'Not found' });
  db.cbt_mapel[idx] = { ...db.cbt_mapel[idx], ...req.body };
  saveDatabase();
  res.json(db.cbt_mapel[idx]);
});
router.delete('/mapel/:urut', (req, res) => {
  const item = db.cbt_mapel.find((m) => m.Urut === Number(req.params.urut));
  if (item && archiveCallback) {
    archiveCallback({
      entityType: 'cbt_archive',
      categoryLabel: 'CBT 1 - Mapel',
      title: item.XNamaMapel || item.XKodeMapel,
      detail: `Kode: ${item.XKodeMapel}`,
      itemCount: 1,
      deletedBy: 'Admin',
      payload: { tables: { cbt_mapel: [item] } },
    });
  }
  db.cbt_mapel = db.cbt_mapel.filter((m) => m.Urut !== Number(req.params.urut));
  saveDatabase();
  res.json({ ok: true });
});

// Admin CRUD: Siswa (auto-synced from active school app master data)
router.get('/siswa', (_req, res) => {
  syncFromSchoolMaster();
  res.json(db.cbt_siswa);
});
router.post('/siswa', (req, res) => {
  const activeSetId = db.cbt_setid.find((s) => s.XStatus === '1')?.XKodeAY || '2016/2017';
  const row = {
    ...req.body,
    XPassword: req.body.XPassword || '123456',
    XKodeJurusan: req.body.XKodeJurusan || 'UMUM',
    Urut: nextId(db.cbt_siswa),
    XFoto: req.body.XFoto || 'nouser.png',
    XSetId: req.body.XSetId || activeSetId,
    XKodeSekolah: db.cbt_admin[0]?.XKodeSekolah || 'P9999991',
  };
  db.cbt_siswa.push(row);
  saveDatabase();
  res.json(row);
});
router.put('/siswa/:urut', (req, res) => {
  const idx = db.cbt_siswa.findIndex((s) => s.Urut === Number(req.params.urut));
  if (idx < 0) return res.status(404).json({ error: 'Not found' });
  db.cbt_siswa[idx] = { ...db.cbt_siswa[idx], ...req.body };
  saveDatabase();
  res.json(db.cbt_siswa[idx]);
});
router.delete('/siswa/:urut', (req, res) => {
  const item = db.cbt_siswa.find((s) => s.Urut === Number(req.params.urut));
  if (item && archiveCallback) {
    archiveCallback({
      entityType: 'cbt_archive',
      categoryLabel: 'CBT 1 - Siswa',
      title: item.XNamaSiswa || item.XNomerUjian,
      detail: `NIS: ${item.XNIK || '-'}, Kelas: ${item.XKodeKelas || '-'}`,
      itemCount: 1,
      deletedBy: 'Admin',
      payload: { tables: { cbt_siswa: [item] } },
    });
  }
  db.cbt_siswa = db.cbt_siswa.filter((s) => s.Urut !== Number(req.params.urut));
  saveDatabase();
  res.json({ ok: true });
});
router.post('/siswa/generate-nomer', (req, res) => {
  const prefix = String(req.body?.prefix ?? 'U-26-').trim().toUpperCase();
  const startNumber = Math.max(1, Math.min(99999, Number(req.body?.startNumber) || 1));
  const digits = Math.max(2, Math.min(6, Number(req.body?.digits) || 3));
  const mode = req.body?.mode === 'per_kelas' ? 'per_kelas' : 'global';
  const sortBy = req.body?.sortBy === 'nama' ? 'nama' : req.body?.sortBy === 'nis' ? 'nis' : 'kelas_nama';
  const targetKelas = String(req.body?.targetKelas || 'ALL').trim();

  const compactClassCode = (rawKelas: string): string => {
    const cleaned = String(rawKelas || 'UMUM')
      .toUpperCase()
      .replace(/\b(MERDEKA|KELAS|KLS|REGULER|UNGGULAN)\b/g, '')
      .replace(/[^A-Z0-9]/g, '');
    return cleaned || 'UMUM';
  };

  const isTarget = (s: CbtSiswa) =>
    !targetKelas ||
    targetKelas.toUpperCase() === 'ALL' ||
    String(s.XKodeKelas || '').trim().toUpperCase() === targetKelas.toUpperCase();

  const targets = db.cbt_siswa.filter(isTarget);
  if (targets.length === 0) {
    return res.status(400).json({ error: 'Tidak ada peserta yang sesuai dengan kelas pilihan.' });
  }

  const sortedTargets = [...targets].sort((a, b) => {
    if (sortBy === 'nama') {
      return String(a.XNamaSiswa || '').localeCompare(String(b.XNamaSiswa || ''), 'id', { numeric: true });
    }
    if (sortBy === 'nis') {
      return String(a.XNIK || '').localeCompare(String(b.XNIK || ''), 'id', { numeric: true });
    }
    const cmpKelas = String(a.XKodeKelas || '').localeCompare(String(b.XKodeKelas || ''), 'id', { numeric: true });
    if (cmpKelas !== 0) return cmpKelas;
    return String(a.XNamaSiswa || '').localeCompare(String(b.XNamaSiswa || ''), 'id', { numeric: true });
  });

  const usedNumbers = new Set<string>(
    db.cbt_siswa.filter((s) => !isTarget(s)).map((s) => String(s.XNomerUjian || '').trim().toUpperCase()).filter(Boolean)
  );
  const classCounters = new Map<string, number>();
  let globalSeq = startNumber;
  const renameMap = new Map<string, string>();
  const newNomerByUrut = new Map<number, string>();

  for (const stu of sortedTargets) {
    const clsKey = String(stu.XKodeKelas || 'UMUM').trim().toUpperCase();
    let candidate = '';
    if (mode === 'per_kelas') {
      const slug = compactClassCode(stu.XKodeKelas || 'UMUM');
      let seq = classCounters.get(clsKey) ?? startNumber;
      do {
        candidate = `${prefix}${slug}-${String(seq).padStart(digits, '0')}`;
        seq++;
      } while (usedNumbers.has(candidate.toUpperCase()));
      classCounters.set(clsKey, seq);
    } else {
      do {
        candidate = `${prefix}${String(globalSeq).padStart(digits, '0')}`;
        globalSeq++;
      } while (usedNumbers.has(candidate.toUpperCase()));
    }
    usedNumbers.add(candidate.toUpperCase());
    newNomerByUrut.set(stu.Urut, candidate);
    const oldNomer = String(stu.XNomerUjian || '').trim();
    if (oldNomer && oldNomer !== candidate) {
      renameMap.set(oldNomer, candidate);
    }
  }

  db.cbt_siswa = db.cbt_siswa.map((s) => {
    const nextNomer = newNomerByUrut.get(s.Urut);
    return nextNomer ? { ...s, XNomerUjian: nextNomer } : s;
  });

  if (renameMap.size > 0) {
    db.cbt_siswa_ujian = db.cbt_siswa_ujian.map((su) => {
      const mapped = renameMap.get(String(su.XNomerUjian || '').trim());
      return mapped ? { ...su, XNomerUjian: mapped } : su;
    });
    db.cbt_jawaban = db.cbt_jawaban.map((j) => {
      const mappedUser = renameMap.get(String(j.XUserJawab || '').trim());
      return mappedUser ? { ...j, XUserJawab: mappedUser } : j;
    });
    db.cbt_nilai = db.cbt_nilai.map((n) => {
      const mapped = renameMap.get(String(n.XNomerUjian || '').trim());
      return mapped ? { ...n, XNomerUjian: mapped } : n;
    });
  }

  saveDatabase();
  res.json({ ok: true, updatedCount: newNomerByUrut.size, siswa: db.cbt_siswa });
});

// Admin CRUD: Paket Soal
router.get('/paketsoal', (_req, res) => res.json(db.cbt_paketsoal));
router.post('/paketsoal', (req, res) => {
  const activeSetId = db.cbt_setid.find((s) => s.XStatus === '1')?.XKodeAY || '2016/2017';
  const normalizedKelas = normalizeTargetKelas(req.body?.XKodeKelas);
  if (!normalizedKelas) {
    return res.status(400).json({ error: 'Pilih minimal satu kelas sasaran.' });
  }
  const row = {
    ...req.body,
    XKodeKelas: normalizedKelas,
    Urut: nextId(db.cbt_paketsoal),
    XPilGanda: 0,
    XEsai: 0,
    XBatasPilGanda: normalizeOptionalLimit(req.body?.XBatasPilGanda),
    XBatasEsai: normalizeOptionalLimit(req.body?.XBatasEsai),
    XTampilPilGanda: normalizeOptionalLimit(req.body?.XTampilPilGanda),
    XTampilEsai: normalizeOptionalLimit(req.body?.XTampilEsai),
    XJumSoal: 0,
    JumUjian: 0,
    XSetId: activeSetId,
    XTglBuat: todayDateStr(),
    XKodeSekolah: db.cbt_admin[0]?.XKodeSekolah || 'P9999991',
    XStatusSoal: req.body.XStatusSoal || 'Y',
  };
  db.cbt_paketsoal.push(row);
  saveDatabase();
  res.json(row);
});
router.put('/paketsoal/:urut', (req, res) => {
  const idx = db.cbt_paketsoal.findIndex((p) => p.Urut === Number(req.params.urut));
  if (idx < 0) return res.status(404).json({ error: 'Not found' });
  const nextBody = { ...req.body };
  if (nextBody.XKodeKelas !== undefined) {
    const normalizedKelas = normalizeTargetKelas(nextBody.XKodeKelas);
    if (!normalizedKelas) {
      return res.status(400).json({ error: 'Pilih minimal satu kelas sasaran.' });
    }
    nextBody.XKodeKelas = normalizedKelas;
  }
  if ('XBatasPilGanda' in nextBody) nextBody.XBatasPilGanda = normalizeOptionalLimit(nextBody.XBatasPilGanda);
  if ('XBatasEsai' in nextBody) nextBody.XBatasEsai = normalizeOptionalLimit(nextBody.XBatasEsai);
  if ('XTampilPilGanda' in nextBody) nextBody.XTampilPilGanda = normalizeOptionalLimit(nextBody.XTampilPilGanda);
  if ('XTampilEsai' in nextBody) nextBody.XTampilEsai = normalizeOptionalLimit(nextBody.XTampilEsai);
  db.cbt_paketsoal[idx] = { ...db.cbt_paketsoal[idx], ...nextBody };
  saveDatabase();
  res.json(db.cbt_paketsoal[idx]);
});
router.delete('/paketsoal/:urut', (req, res) => {
  const paket = db.cbt_paketsoal.find((p) => p.Urut === Number(req.params.urut));
  if (paket && archiveCallback) {
    const soalList = db.cbt_soal.filter((s) => s.XKodeSoal === paket.XKodeSoal);
    archiveCallback({
      entityType: 'cbt_archive',
      categoryLabel: 'CBT 1 - Paket Soal',
      title: paket.XPaketSoal || paket.XKodeSoal,
      detail: `Paket soal ${paket.XKodeSoal} (${soalList.length} soal)`,
      itemCount: 1 + soalList.length,
      deletedBy: 'Admin',
      payload: { tables: { cbt_paketsoal: [paket], cbt_soal: soalList } },
    });
  }
  db.cbt_paketsoal = db.cbt_paketsoal.filter((p) => p.Urut !== Number(req.params.urut));
  if (paket) {
    db.cbt_soal = db.cbt_soal.filter((s) => s.XKodeSoal !== paket.XKodeSoal);
  }
  saveDatabase();
  res.json({ ok: true });
});

// Admin CRUD: Soal
router.get('/soal', (req, res) => {
  const kodeSoal = req.query.kodeSoal as string | undefined;
  const rows = kodeSoal ? db.cbt_soal.filter((s) => s.XKodeSoal === kodeSoal) : db.cbt_soal;
  res.json(rows.sort((a, b) => a.XNomerSoal - b.XNomerSoal));
});
router.post('/soal', (req, res) => {
  const kodeSoal = req.body.XKodeSoal;
  const jenis = Number(req.body.XJenisSoal) === 2 ? 2 : 1;
  const paket = db.cbt_paketsoal.find((p) => p.XKodeSoal === kodeSoal);
  const samePaket = db.cbt_soal.filter((s) => s.XKodeSoal === kodeSoal);
  if (paket) {
    if (jenis === 1) {
      const limitPg = normalizeOptionalLimit(paket.XBatasPilGanda);
      const countPg = samePaket.filter((s) => s.XJenisSoal === 1).length;
      if (limitPg !== null && countPg >= limitPg) {
        return res.status(400).json({
          error: `Batas soal Pilihan Ganda yang terbuat untuk paket ini sudah tercapai (maksimal ${limitPg} soal).`,
        });
      }
    } else {
      const limitEsai = normalizeOptionalLimit(paket.XBatasEsai);
      const countEsai = samePaket.filter((s) => s.XJenisSoal === 2).length;
      if (limitEsai !== null && countEsai >= limitEsai) {
        return res.status(400).json({
          error: `Batas soal Isian / Esai yang terbuat untuk paket ini sudah tercapai (maksimal ${limitEsai} soal).`,
        });
      }
    }
  }
  const nextNo = samePaket.reduce((m, s) => Math.max(m, s.XNomerSoal), 0) + 1;
  const row: CbtSoal = {
    Urut: nextId(db.cbt_soal),
    XKodeMapel: req.body.XKodeMapel || '',
    XKodeSoal: kodeSoal,
    XJenisSoal: jenis,
    XKodeKelas: req.body.XKodeKelas || 'ALL',
    XLevel: req.body.XLevel || 'XI',
    XNomerSoal: Number(req.body.XNomerSoal || nextNo),
    XRagu: '',
    XTanya: req.body.XTanya || '',
    XAudioTanya: req.body.XAudioTanya || '',
    XVideoTanya: req.body.XVideoTanya || '',
    XGambarTanya: req.body.XGambarTanya || '',
    XJawab1: req.body.XJawab1 || '',
    XJawab2: req.body.XJawab2 || '',
    XJawab3: req.body.XJawab3 || '',
    XJawab4: req.body.XJawab4 || '',
    XJawab5: req.body.XJawab5 || '',
    XGambarJawab1: req.body.XGambarJawab1 || '',
    XGambarJawab2: req.body.XGambarJawab2 || '',
    XGambarJawab3: req.body.XGambarJawab3 || '',
    XGambarJawab4: req.body.XGambarJawab4 || '',
    XGambarJawab5: req.body.XGambarJawab5 || '',
    XKunciJawaban: String(req.body.XKunciJawaban || '1'),
    XKategori: Number(req.body.XKategori || 1),
    XAcakSoal: req.body.XAcakSoal === 'T' ? 'T' : 'A',
    XAcakOpsi: req.body.XAcakOpsi === 'Y' ? 'Y' : 'T',
    XAgama: req.body.XAgama || '',
    XKodeSekolah: db.cbt_admin[0]?.XKodeSekolah || 'P9999991',
  };
  db.cbt_soal.push(row);
  syncPaketCounts(kodeSoal);
  saveDatabase();
  res.json(row);
});
router.put('/soal/:urut', (req, res) => {
  const idx = db.cbt_soal.findIndex((s) => s.Urut === Number(req.params.urut));
  if (idx < 0) return res.status(404).json({ error: 'Not found' });
  const prevRow = db.cbt_soal[idx];
  const nextJenis = req.body.XJenisSoal !== undefined ? (Number(req.body.XJenisSoal) === 2 ? 2 : 1) : prevRow.XJenisSoal;
  if (nextJenis !== prevRow.XJenisSoal) {
    const paket = db.cbt_paketsoal.find((p) => p.XKodeSoal === prevRow.XKodeSoal);
    const samePaket = db.cbt_soal.filter((s) => s.XKodeSoal === prevRow.XKodeSoal && s.Urut !== prevRow.Urut);
    if (paket) {
      if (nextJenis === 1) {
        const limitPg = normalizeOptionalLimit(paket.XBatasPilGanda);
        const countPg = samePaket.filter((s) => s.XJenisSoal === 1).length;
        if (limitPg !== null && countPg >= limitPg) {
          return res.status(400).json({
            error: `Batas soal Pilihan Ganda yang terbuat sudah tercapai (maksimal ${limitPg} soal).`,
          });
        }
      } else {
        const limitEsai = normalizeOptionalLimit(paket.XBatasEsai);
        const countEsai = samePaket.filter((s) => s.XJenisSoal === 2).length;
        if (limitEsai !== null && countEsai >= limitEsai) {
          return res.status(400).json({
            error: `Batas soal Isian / Esai yang terbuat sudah tercapai (maksimal ${limitEsai} soal).`,
          });
        }
      }
    }
  }
  db.cbt_soal[idx] = { ...prevRow, ...req.body, XJenisSoal: nextJenis };
  syncPaketCounts(db.cbt_soal[idx].XKodeSoal);
  saveDatabase();
  res.json(db.cbt_soal[idx]);
});
router.delete('/soal/:urut', (req, res) => {
  const target = db.cbt_soal.find((s) => s.Urut === Number(req.params.urut));
  if (target && archiveCallback) {
    archiveCallback({
      entityType: 'cbt_archive',
      categoryLabel: 'CBT 1 - Soal',
      title: `Soal ${target.XNomerSoal} (${target.XKodeSoal})`,
      detail: target.XTanya ? target.XTanya.replace(/<[^>]*>/g, '').slice(0, 100) : '',
      itemCount: 1,
      deletedBy: 'Admin',
      payload: { tables: { cbt_soal: [target] } },
    });
  }
  db.cbt_soal = db.cbt_soal.filter((s) => s.Urut !== Number(req.params.urut));
  if (target) syncPaketCounts(target.XKodeSoal);
  saveDatabase();
  res.json({ ok: true });
});
router.post('/soal/import', (req, res) => {
  const kodeSoal = String(req.body?.XKodeSoal || '').trim();
  const items = Array.isArray(req.body?.items) ? req.body.items : [];
  if (!kodeSoal) {
    return res.status(400).json({ error: 'Kode paket soal wajib dipilih.' });
  }
  if (items.length === 0) {
    return res.status(400).json({ error: 'Tidak ada butir soal untuk diimpor.' });
  }
  const paket = db.cbt_paketsoal.find((p) => p.XKodeSoal === kodeSoal);
  const samePaket = db.cbt_soal.filter((s) => s.XKodeSoal === kodeSoal);
  const limitPg = normalizeOptionalLimit(paket?.XBatasPilGanda);
  const limitEsai = normalizeOptionalLimit(paket?.XBatasEsai);
  let pgRemaining = limitPg !== null ? Math.max(0, limitPg - samePaket.filter((s) => s.XJenisSoal === 1).length) : Infinity;
  let esaiRemaining = limitEsai !== null ? Math.max(0, limitEsai - samePaket.filter((s) => s.XJenisSoal === 2).length) : Infinity;

  let nextNo = samePaket.reduce((m, s) => Math.max(m, Number(s.XNomerSoal) || 0), 0) + 1;
  const schoolCode = db.cbt_admin[0]?.XKodeSekolah || 'P9999991';
  const inserted: CbtSoal[] = [];
  let skippedByLimit = 0;

  for (const item of items) {
    const tanya = String(item?.XTanya || '').trim();
    if (!tanya) continue;
    const jenis = Number(item?.XJenisSoal) === 2 ? 2 : 1;
    if (jenis === 1) {
      if (pgRemaining <= 0) {
        skippedByLimit++;
        continue;
      }
      if (Number.isFinite(pgRemaining)) pgRemaining--;
    } else {
      if (esaiRemaining <= 0) {
        skippedByLimit++;
        continue;
      }
      if (Number.isFinite(esaiRemaining)) esaiRemaining--;
    }
    const requestedNo = Number(item?.XNomerSoal);
    const nomer = Number.isFinite(requestedNo) && requestedNo > 0 ? requestedNo : nextNo;
    nextNo = Math.max(nextNo, nomer) + 1;

    const row: CbtSoal = {
      Urut: nextId(db.cbt_soal),
      XKodeMapel: String(item?.XKodeMapel || paket?.XKodeMapel || ''),
      XKodeSoal: kodeSoal,
      XJenisSoal: jenis,
      XKodeKelas: String(item?.XKodeKelas || paket?.XKodeKelas || 'ALL'),
      XLevel: String(item?.XLevel || paket?.XLevel || 'XI'),
      XNomerSoal: nomer,
      XRagu: '',
      XTanya: tanya,
      XAudioTanya: String(item?.XAudioTanya || '').trim(),
      XVideoTanya: String(item?.XVideoTanya || '').trim(),
      XGambarTanya: String(item?.XGambarTanya || '').trim(),
      XJawab1: jenis === 1 ? String(item?.XJawab1 || '') : '',
      XJawab2: jenis === 1 ? String(item?.XJawab2 || '') : '',
      XJawab3: jenis === 1 ? String(item?.XJawab3 || '') : '',
      XJawab4: jenis === 1 ? String(item?.XJawab4 || '') : '',
      XJawab5: jenis === 1 ? String(item?.XJawab5 || '') : '',
      XGambarJawab1: jenis === 1 ? String(item?.XGambarJawab1 || '').trim() : '',
      XGambarJawab2: jenis === 1 ? String(item?.XGambarJawab2 || '').trim() : '',
      XGambarJawab3: jenis === 1 ? String(item?.XGambarJawab3 || '').trim() : '',
      XGambarJawab4: jenis === 1 ? String(item?.XGambarJawab4 || '').trim() : '',
      XGambarJawab5: jenis === 1 ? String(item?.XGambarJawab5 || '').trim() : '',
      XKunciJawaban: jenis === 1 ? String(item?.XKunciJawaban || '1') : '',
      XKategori: Number(item?.XKategori || 1),
      XAcakSoal: item?.XAcakSoal === 'T' ? 'T' : 'A',
      XAcakOpsi: item?.XAcakOpsi === 'T' ? 'T' : 'Y',
      XAgama: String(item?.XAgama || ''),
      XKodeSekolah: schoolCode,
    };
    db.cbt_soal.push(row);
    inserted.push(row);
  }

  if (inserted.length === 0 && skippedByLimit > 0) {
    return res.status(400).json({
      error: `Batas soal terbuat pada paket ${kodeSoal} sudah penuh (PG maks: ${limitPg ?? 'tanpa batas'}, Isian maks: ${limitEsai ?? 'tanpa batas'}).`,
    });
  }

  syncPaketCounts(kodeSoal);
  saveDatabase();
  res.json({ ok: true, insertedCount: inserted.length, skippedByLimit, items: inserted });
});

// Admin CRUD: Nilai Tugas
router.get('/tugas', (_req, res) => res.json(db.cbt_tugas));
router.post('/tugas', (req, res) => {
  const row = { ...req.body, Urut: nextId(db.cbt_tugas) };
  db.cbt_tugas.push(row);
  saveDatabase();
  res.json(row);
});
router.delete('/tugas/:urut', (req, res) => {
  const item = db.cbt_tugas.find((t) => t.Urut === Number(req.params.urut));
  if (item && archiveCallback) {
    archiveCallback({
      entityType: 'cbt_archive',
      categoryLabel: 'CBT 1 - Tugas',
      title: `${item.XKodeMapel || 'Tugas'} - ${item.XNIK || item.XKodeKelas || item.Urut}`,
      detail: `Mapel: ${item.XKodeMapel}`,
      itemCount: 1,
      deletedBy: 'Admin',
      payload: { tables: { cbt_tugas: [item] } },
    });
  }
  db.cbt_tugas = db.cbt_tugas.filter((t) => t.Urut !== Number(req.params.urut));
  saveDatabase();
  res.json({ ok: true });
});

// Admin CRUD: Jadwal Ujian
router.get('/ujian', (_req, res) => res.json(db.cbt_ujian));
router.post('/ujian', (req, res) => {
  const paket = db.cbt_paketsoal.find((p) => p.XKodeSoal === req.body.XKodeSoal);
  const activeSetId = db.cbt_setid.find((s) => s.XStatus === '1')?.XKodeAY || '2016/2017';
  const tampilPg = normalizeOptionalLimit(req.body?.XTampilPilGanda ?? paket?.XTampilPilGanda);
  const tampilEsai = normalizeOptionalLimit(req.body?.XTampilEsai ?? paket?.XTampilEsai);
  const rawPg = paket?.XPilGanda || 0;
  const rawEsai = paket?.XEsai || 0;
  const effectivePg = tampilPg !== null ? Math.min(rawPg, tampilPg) : rawPg;
  const effectiveEsai = tampilEsai !== null ? Math.min(rawEsai, tampilEsai) : rawEsai;
  const startDate = normalizeDateIso(req.body.XTglUjian, todayDateStr());
  const startTime = normalizeTimeHms(req.body.XJamUjian, '07:00:00');
  const endDate = normalizeDateIso(req.body.XTglSelesai || req.body.XTglUjian, startDate);
  const endTime = normalizeTimeHms(req.body.XBatasMasuk, '23:59:00');
  if (`${endDate} ${endTime}` < `${startDate} ${startTime}`) {
    return res.status(400).json({ error: 'Tanggal dan waktu akhir tidak boleh lebih awal dari tanggal dan waktu mulai.' });
  }
  const row = {
    Urut: nextId(db.cbt_ujian),
    XKodeUjian: req.body.XKodeUjian || 'UH',
    XSemester: Number(req.body.XSemester || 1),
    XLevel: req.body.XLevel || paket?.XLevel || 'XI',
    XKodeKelas: normalizeTargetKelas(req.body.XKodeKelas, paket?.XKodeKelas || 'ALL'),
    XKodeJurusan: req.body.XKodeJurusan || paket?.XKodeJurusan || 'ALL',
    XKodeMapel: paket?.XKodeMapel || req.body.XKodeMapel || '',
    XKodeSoal: req.body.XKodeSoal,
    XLambat: req.body.XLambat || '0',
    XJumPilihan: paket?.XJumPilihan || 4,
    XJumSoal: effectivePg + effectiveEsai,
    XPilGanda: effectivePg,
    XEsai: effectiveEsai,
    XTampilPilGanda: tampilPg,
    XTampilEsai: tampilEsai,
    XAcakSoal: req.body.XAcakSoal || paket?.XAcakSoal || 'Y',
    XTglUjian: startDate,
    XJamUjian: startTime,
    XTglSelesai: endDate,
    XBatasMasuk: endTime,
    XSisaWaktu: req.body.XLamaUjian || '01:00:00',
    XLamaUjian: req.body.XLamaUjian || '01:00:00',
    XIdleTime: Number(req.body.XIdleTime || 0),
    XTokenUjian: (req.body.XTokenUjian || generateToken(5)).toUpperCase(),
    XGuru: req.body.XGuru || 'admin',
    XTglBuat: todayDateStr(),
    XSetId: activeSetId,
    XStatusUjian: req.body.XStatusUjian || '1',
    XPengawas: req.body.XPengawas || db.cbt_admin[0]?.XPengawas || '',
    XNIPPengawas: req.body.XNIPPengawas || db.cbt_admin[0]?.XNIPPengawas || '',
    XSesi: Number(req.body.XSesi || 1),
    XKodeSekolah: db.cbt_admin[0]?.XKodeSekolah || 'P9999991',
  };
  db.cbt_ujian.push(row);
  saveDatabase();
  res.json(row);
});
router.put('/ujian/:urut', (req, res) => {
  const idx = db.cbt_ujian.findIndex((u) => u.Urut === Number(req.params.urut));
  if (idx < 0) return res.status(404).json({ error: 'Not found' });
  const existing = db.cbt_ujian[idx];
  const patch = { ...req.body };
  if (patch.XKodeKelas !== undefined) {
    patch.XKodeKelas = normalizeTargetKelas(patch.XKodeKelas, existing.XKodeKelas || 'ALL');
  }
  const hasSchedulePatch =
    patch.XTglUjian !== undefined ||
    patch.XJamUjian !== undefined ||
    patch.XTglSelesai !== undefined ||
    patch.XBatasMasuk !== undefined;
  if (hasSchedulePatch) {
    const startDate = normalizeDateIso(patch.XTglUjian ?? existing.XTglUjian, todayDateStr());
    const startTime = normalizeTimeHms(patch.XJamUjian ?? existing.XJamUjian, '07:00:00');
    const endDate = normalizeDateIso(
      patch.XTglSelesai ?? existing.XTglSelesai ?? startDate,
      startDate
    );
    const endTime = normalizeTimeHms(patch.XBatasMasuk ?? existing.XBatasMasuk, '23:59:00');
    if (`${endDate} ${endTime}` < `${startDate} ${startTime}`) {
      return res.status(400).json({ error: 'Tanggal dan waktu akhir tidak boleh lebih awal dari tanggal dan waktu mulai.' });
    }
    patch.XTglUjian = startDate;
    patch.XJamUjian = startTime;
    patch.XTglSelesai = endDate;
    patch.XBatasMasuk = endTime;
  }
  db.cbt_ujian[idx] = { ...existing, ...patch };
  saveDatabase();
  res.json(db.cbt_ujian[idx]);
});
router.post('/ujian/:urut/token', (req, res) => {
  const idx = db.cbt_ujian.findIndex((u) => u.Urut === Number(req.params.urut));
  if (idx < 0) return res.status(404).json({ error: 'Not found' });
  db.cbt_ujian[idx].XTokenUjian = generateToken(5);
  saveDatabase();
  res.json(db.cbt_ujian[idx]);
});
router.delete('/ujian/:urut', (req, res) => {
  const item = db.cbt_ujian.find((u) => u.Urut === Number(req.params.urut));
  if (item && archiveCallback) {
    archiveCallback({
      entityType: 'cbt_archive',
      categoryLabel: 'CBT 1 - Ujian',
      title: item.XKodeUjian || item.XKodeMapel,
      detail: `Token: ${item.XTokenUjian}`,
      itemCount: 1,
      deletedBy: 'Admin',
      payload: { tables: { cbt_ujian: [item] } },
    });
  }
  db.cbt_ujian = db.cbt_ujian.filter((u) => u.Urut !== Number(req.params.urut));
  saveDatabase();
  res.json({ ok: true });
});

// Status Peserta & Reset Login
router.get('/peserta', (_req, res) => {
  db = loadDatabase();
  const rows = db.cbt_siswa_ujian.map((su) => {
    const sis = db.cbt_siswa.find((s) => s.XNomerUjian === su.XNomerUjian);
    const ans = db.cbt_jawaban.filter((j) => j.XUserJawab === su.XNomerUjian && j.XTokenUjian === su.XTokenUjian);
    const answered = ans.filter((j) => j.XJawaban !== '' || j.XJawabanEsai !== '').length;
    return {
      ...su,
      XNamaSiswa: sis?.XNamaSiswa || su.XNomerUjian,
      XRuang: sis?.XRuang || '-',
      terjawab: answered,
    };
  });
  res.json(rows);
});
router.post('/peserta/clear', (req, res) => {
  const removedPeserta = [...db.cbt_siswa_ujian];
  const removedJawaban = [...db.cbt_jawaban];
  if ((removedPeserta.length > 0 || removedJawaban.length > 0) && archiveCallback) {
    const actor = String(req.headers['x-actor-name'] || req.headers['x-actor-role'] || 'Admin').trim() || 'Admin';
    archiveCallback({
      entityType: 'cbt_archive',
      categoryLabel: 'CBT 1 - Status Peserta',
      title: `Kosongkan Status Peserta (${removedPeserta.length} peserta)`,
      detail: `${removedPeserta.length} sesi ujian & ${removedJawaban.length} jawaban`,
      itemCount: removedPeserta.length + removedJawaban.length,
      deletedBy: actor,
      payload: {
        tables: {
          cbt_siswa_ujian: removedPeserta,
          cbt_jawaban: removedJawaban,
        },
      },
    });
  }
  db.cbt_siswa_ujian = [];
  db.cbt_jawaban = [];
  saveDatabase();
  res.json({ ok: true });
});
router.post('/peserta/:urut/reset', (req, res) => {
  const target = db.cbt_siswa_ujian.find((su) => su.Urut === Number(req.params.urut));
  if (!target) return res.status(404).json({ error: 'Not found' });
  const removedJawaban = db.cbt_jawaban.filter(
    (j) => j.XUserJawab === target.XNomerUjian && j.XTokenUjian === target.XTokenUjian
  );
  const removedNilai = db.cbt_nilai.filter(
    (n) => n.XNomerUjian === target.XNomerUjian && n.XTokenUjian === target.XTokenUjian
  );
  if (archiveCallback) {
    const sis = db.cbt_siswa.find((s) => s.XNomerUjian === target.XNomerUjian);
    const actor = String(req.headers['x-actor-name'] || req.headers['x-actor-role'] || 'Admin').trim() || 'Admin';
    archiveCallback({
      entityType: 'cbt_archive',
      categoryLabel: 'CBT 1 - Reset Peserta',
      title: `${sis?.XNamaSiswa || target.XNomerUjian} (${target.XTokenUjian})`,
      detail: `${removedJawaban.length} jawaban & ${removedNilai.length} nilai`,
      itemCount: 1 + removedJawaban.length + removedNilai.length,
      deletedBy: actor,
      payload: {
        tables: {
          cbt_siswa_ujian: [target],
          cbt_jawaban: removedJawaban,
          cbt_nilai: removedNilai,
        },
      },
    });
  }
  db.cbt_siswa_ujian = db.cbt_siswa_ujian.filter((su) => su.Urut !== target.Urut);
  db.cbt_jawaban = db.cbt_jawaban.filter(
    (j) => !(j.XUserJawab === target.XNomerUjian && j.XTokenUjian === target.XTokenUjian)
  );
  db.cbt_nilai = db.cbt_nilai.filter(
    (n) => !(n.XNomerUjian === target.XNomerUjian && n.XTokenUjian === target.XTokenUjian)
  );
  saveDatabase();
  res.json({ ok: true });
});
router.post('/peserta/:urut/finish', (req, res) => {
  const target = db.cbt_siswa_ujian.find((su) => su.Urut === Number(req.params.urut));
  if (!target) return res.status(404).json({ error: 'Not found' });
  target.XStatusUjian = '9';
  target.XSelesaiUjian = nowTimeStr();
  saveDatabase();
  res.json({ ok: true });
});

// Hasil Nilai & Pemeriksaan Jawaban Esai
router.get('/nilai', (_req, res) => {
  const rows = db.cbt_nilai.map((n) => {
    const sis = db.cbt_siswa.find((s) => s.XNomerUjian === n.XNomerUjian);
    const mapel = db.cbt_mapel.find((m) => m.XKodeMapel === n.XKodeMapel);
    return {
      ...n,
      XNamaSiswa: sis?.XNamaSiswa || n.XNomerUjian,
      XNamaMapel: mapel?.XNamaMapel || n.XKodeMapel,
      XKKM: mapel?.XKKM ?? 75,
    };
  });
  res.json(rows);
});

router.delete('/nilai', (req, res) => {
  const actorRole = String(req.headers['x-actor-role'] || '').trim().toLowerCase();
  if (actorRole === 'siswa') {
    return res.status(403).json({ error: 'Akses ditolak.' });
  }
  const kodeKelas = String(req.query.kodeKelas ?? req.body?.kodeKelas ?? '').trim();
  const targetUpper = kodeKelas.toUpperCase();
  const removedNilai = kodeKelas
    ? db.cbt_nilai.filter((n) => String(n.XKodeKelas || '').trim().toUpperCase() === targetUpper)
    : [...db.cbt_nilai];
  if (removedNilai.length > 0 && archiveCallback) {
    const actor = String(req.headers['x-actor-name'] || req.headers['x-actor-role'] || 'Admin').trim() || 'Admin';
    archiveCallback({
      entityType: 'cbt_archive',
      categoryLabel: 'CBT 1 - Hasil Nilai',
      title: kodeKelas ? `Hapus Nilai Kelas ${kodeKelas} (${removedNilai.length} data)` : `Hapus Semua Nilai (${removedNilai.length} data)`,
      detail: kodeKelas ? `Kelas: ${kodeKelas}` : 'Seluruh hasil ujian CBT 1',
      itemCount: removedNilai.length,
      deletedBy: actor,
      payload: { tables: { cbt_nilai: removedNilai } },
    });
  }
  const before = db.cbt_nilai.length;
  if (kodeKelas) {
    db.cbt_nilai = db.cbt_nilai.filter((n) => String(n.XKodeKelas || '').trim().toUpperCase() !== targetUpper);
  } else {
    db.cbt_nilai = [];
  }
  const deletedCount = before - db.cbt_nilai.length;
  saveDatabase();
  res.json({ ok: true, deletedCount });
});

router.get('/jawaban', (req, res) => {
  const { nomerUjian, token } = req.query;
  const rows = db.cbt_jawaban
    .filter((j) => j.XUserJawab === String(nomerUjian) && j.XTokenUjian === String(token))
    .sort((a, b) => a.Urut - b.Urut)
    .map((j) => ({
      ...j,
      soal: db.cbt_soal.find((s) => s.XKodeSoal === j.XKodeSoal && s.XNomerSoal === j.XNomerSoal) || null,
    }));
  res.json(rows);
});

router.post('/jawaban/:urutan/nilai-esai', (req, res) => {
  const row = db.cbt_jawaban.find((j) => j.Urutan === Number(req.params.urutan));
  if (!row) return res.status(404).json({ error: 'Not found' });
  row.XNilaiEsai = Number(req.body.nilaiEsai || 0);
  row.XUserPeriksa = req.body.pemeriksa || 'admin';
  row.XTglPeriksa = todayDateStr();
  row.XJamPeriksa = nowTimeStr();

  // Recalculate cbt_nilai
  const all = db.cbt_jawaban.filter((j) => j.XUserJawab === row.XUserJawab && j.XTokenUjian === row.XTokenUjian);
  const pg = all.filter((j) => j.XJenisSoal === 1);
  const esai = all.filter((j) => j.XJenisSoal === 2);
  const benar = pg.filter((j) => j.XNilai === 1).length;
  const nilaiPg = pg.length > 0 ? Math.round((benar / pg.length) * 10000) / 100 : 0;
  const nilaiEsaiAvg = esai.length > 0 ? esai.reduce((a, b) => a + Number(b.XNilaiEsai || 0), 0) / esai.length : 0;
  const nilaiRecord = db.cbt_nilai.find((n) => n.XNomerUjian === row.XUserJawab && n.XTokenUjian === row.XTokenUjian);
  if (nilaiRecord) {
    nilaiRecord.XEsai = Math.round(nilaiEsaiAvg * 100) / 100;
    nilaiRecord.XTotalNilai =
      Math.round(((nilaiPg * nilaiRecord.XPersenPil) / 100 + (nilaiEsaiAvg * nilaiRecord.XPersenEsai) / 100) * 100) / 100;
  }
  saveDatabase();
  res.json({ ok: true, row, nilaiRecord });
});

// Item Analysis (analisa_butirsoal.php)
router.get('/analisa/:kodeSoal', (req, res) => {
  const kodeSoal = req.params.kodeSoal;
  const kodeKelas = String(req.query.kodeKelas || '').trim();
  const studentClassMap = new Map<string, string>();
  db.cbt_siswa.forEach((s) => {
    studentClassMap.set(s.XNomerUjian, s.XKodeKelas);
  });
  const soalList = db.cbt_soal.filter((s) => s.XKodeSoal === kodeSoal).sort((a, b) => a.XNomerSoal - b.XNomerSoal);
  const analysis = soalList.map((q) => {
    const responses = db.cbt_jawaban.filter((j) => {
      if (j.XKodeSoal !== kodeSoal || j.XNomerSoal !== q.XNomerSoal) return false;
      if (!kodeKelas || kodeKelas === 'ALL') return true;
      const cls = String(j.XKodeKelas || studentClassMap.get(j.XUserJawab) || '').trim();
      return cls === kodeKelas;
    });
    const total = responses.length;
    const benar = responses.filter((r) => r.XNilai === 1).length;
    const salah = responses.filter((r) => r.XNilai === 0 && r.XJawaban !== '').length;
    const kosong = responses.filter((r) => r.XJawaban === '' && r.XJawabanEsai === '').length;
    const tingkatKesukaran = total > 0 ? Math.round((benar / total) * 100) / 100 : 0;
    const kategoriOtomatis =
      total === 0 ? 'Belum Ada Data' : tingkatKesukaran >= 0.7 ? 'Mudah' : tingkatKesukaran >= 0.3 ? 'Sedang' : 'Sukar';
    return {
      Urut: q.Urut,
      XNomerSoal: q.XNomerSoal,
      XJenisSoal: q.XJenisSoal,
      XTanya: q.XTanya,
      XKunciJawaban: q.XKunciJawaban,
      totalRespon: total,
      benar,
      salah,
      kosong,
      tingkatKesukaran,
      kategoriOtomatis,
    };
  });
  res.json(analysis);
});

// Upload file metadata list
router.get('/files', (_req, res) => res.json(db.cbt_upload_file));
router.post('/files', (req, res) => {
  const namaFile = String(req.body?.XNamaFile || '').trim();
  if (!namaFile) {
    return res.status(400).json({ error: 'Nama file atau URL wajib diisi.' });
  }
  const folder = String(req.body?.XFolder || 'pictures').trim() || 'pictures';
  const row = {
    Urut: nextId(db.cbt_upload_file),
    XNamaFile: namaFile,
    XFolder: folder,
    XCreated: todayDateStr(),
  };
  db.cbt_upload_file.push(row);
  saveDatabase();
  res.json(row);
});
router.put('/files/:urut', (req, res) => {
  const urut = Number(req.params.urut);
  const idx = db.cbt_upload_file.findIndex((f) => f.Urut === urut);
  if (idx === -1) {
    return res.status(404).json({ error: 'File pendukung tidak ditemukan.' });
  }
  const namaFile = String(req.body?.XNamaFile || '').trim();
  if (!namaFile) {
    return res.status(400).json({ error: 'Nama file atau URL wajib diisi.' });
  }
  const folder = String(req.body?.XFolder || db.cbt_upload_file[idx].XFolder || 'pictures').trim() || 'pictures';
  const updated = {
    ...db.cbt_upload_file[idx],
    XNamaFile: namaFile,
    XFolder: folder,
    XCreated: todayDateStr(),
  };
  db.cbt_upload_file[idx] = updated;
  saveDatabase();
  res.json(updated);
});
router.delete('/files/:urut', (req, res) => {
  const item = db.cbt_upload_file.find((f) => f.Urut === Number(req.params.urut));
  if (item && archiveCallback) {
    archiveCallback({
      entityType: 'cbt_archive',
      categoryLabel: 'CBT 1 - File Upload',
      title: item.XNamaFile || 'File',
      detail: `Path: ${item.XFolder || '-'}`,
      itemCount: 1,
      deletedBy: 'Admin',
      payload: { tables: { cbt_upload_file: [item] } },
    });
  }
  db.cbt_upload_file = db.cbt_upload_file.filter((f) => f.Urut !== Number(req.params.urut));
  saveDatabase();
  res.json({ ok: true });
});


// Manual sync trigger for Sistem CBT tabs
router.post('/sync-master', (_req, res) => {
  const counts = syncFromSchoolMaster(true);
  res.json({ ok: true, counts });
});

// Passwordless participant lookup/auto-provisioning for logged-in school portal users
router.post('/auto-student', (req, res) => {
  syncFromSchoolMaster();
  const { nomerUjian, nis, name, className, gender, isPreview } = req.body || {};
  const normNomer = String(nomerUjian || '').trim().toLowerCase();
  const normNis = String(nis || '').trim().toLowerCase();
  const normName = String(name || '').trim().toLowerCase();

  let student: CbtSiswa | undefined;
  if (normNomer) {
    student = db.cbt_siswa.find((s) => s.XNomerUjian.toLowerCase() === normNomer);
  }
  if (!student && !isPreview && normNis) {
    student = db.cbt_siswa.find(
      (s) => s.XNIK.toLowerCase() === normNis || s.XNomerUjian.toLowerCase() === normNis
    );
  }
  if (!student && !isPreview && normName) {
    student = db.cbt_siswa.find((s) => s.XNamaSiswa.trim().toLowerCase() === normName);
  }
  if (!student && isPreview) {
    student =
      db.cbt_siswa.find((s) => String(s.XKodeKelas || '').trim().toUpperCase() !== 'UMUM') ||
      db.cbt_siswa[0];
  }
  if (!student && !isPreview && (normNis || normName)) {
    const newUrut = nextId(db.cbt_siswa);
    const created: CbtSiswa = {
      Urut: newUrut,
      XNomerUjian: String(nis || `CBT-${String(newUrut).padStart(3, '0')}`).trim(),
      XNIK: String(nis || `NIS-${String(newUrut).padStart(3, '0')}`).trim(),
      XSesi: 1,
      XRuang: 'RUANG-1',
      XKodeLevel: 'ALL',
      XKodeKelas: String(className || '').trim(),
      XNamaSiswa: String(name || 'Peserta Didik').trim(),
      XPassword: 'AUTO',
      XJenisKelamin: String(gender || '').toUpperCase() === 'P' ? 'P' : 'L',
      XFoto: 'nouser.png',
      XKodeJurusan: 'ALL',
      XAgama: 'ISLAM',
      XKodeSekolah: db.cbt_admin[0]?.XKodeSekolah || 'SMP',
      XSetId: db.cbt_setid.find((x) => x.XStatus === '1')?.XKodeAY || '2025/2026',
      XPilihan: '',
    };
    db.cbt_siswa.push(created);
    saveDatabase();
    student = created;
  }
  if (!student) {
    student =
      db.cbt_siswa.find((s) => String(s.XKodeKelas || '').trim().toUpperCase() !== 'UMUM') ||
      db.cbt_siswa[0];
  }
  if (!student) {
    return res.status(404).json({ error: 'Belum ada data peserta ujian CBT.' });
  }

  const matchingExams = db.cbt_ujian.filter(
    (u) =>
      u.XStatusUjian === '1' &&
      examMatchesStudentKelas(u.XKodeKelas, student!.XKodeKelas) &&
      (!u.XKodeJurusan || u.XKodeJurusan === 'ALL' || u.XKodeJurusan === 'UMUM' || u.XKodeJurusan === student!.XKodeJurusan)
  );
  const enrichedExams = (matchingExams.length > 0 ? matchingExams : db.cbt_ujian.filter((u) => u.XStatusUjian === '1')).map((u) => {
    const mapelName = db.cbt_mapel.find((m) => m.XKodeMapel === u.XKodeMapel)?.XNamaMapel || u.XKodeMapel;
    const paket = db.cbt_paketsoal.find((p) => p.XKodeSoal === u.XKodeSoal);
    const attempt = db.cbt_siswa_ujian.find(
      (su) => su.XNomerUjian === student!.XNomerUjian && su.XTokenUjian === u.XTokenUjian
    );
    const sched = evaluateExamSchedule(u);
    return {
      ...u,
      XTglSelesai: sched.endDate,
      XNamaMapel: mapelName,
      XPaketSoal: paket?.XPaketSoal || u.XKodeSoal,
      attemptStatus: attempt?.XStatusUjian || '0',
      scheduleStatus: sched.state,
    };
  });

  const activeExam =
    enrichedExams.find((ex) => ex.attemptStatus === '1') ||
    enrichedExams.find((ex) => ex.scheduleStatus === 'open') ||
    enrichedExams[0] ||
    null;

  res.json({
    student,
    activeExam,
    activeExams: enrichedExams,
    attemptStatus: activeExam?.attemptStatus || '0',
    students: db.cbt_siswa,
  });
});

export function registerCbtRoutes(
  app: express.Express,
  provider?: () => SchoolMasterSnapshot,
  archive?: (input: Omit<DeletedArchiveItem, 'id' | 'deletedAt'>) => void
) {
  if (provider) {
    masterProvider = provider;
    syncFromSchoolMaster(true);
  }
  if (archive) {
    archiveCallback = archive;
  }
  app.use('/api/cbt', router);
}
