import fs from 'fs';
import path from 'path';
import crypto from 'crypto';
import type {
  AuthSession,
  CbtSoal,
  CbtSoalSiswa,
  Cbt2Database,
  JodohkanData,
  RoleName,
} from '../src/cbt2/types/cbt2.ts';
import { createSeedDatabase } from './cbt2SeedData.ts';

const DATA_DIR = path.resolve(process.cwd(), 'data');
const STORE_PATH = path.join(DATA_DIR, 'cbt2-store.json');

let dbCache: Cbt2Database | null = null;
const sessions = new Map<string, { userId: number; role: RoleName; createdAt: number }>();

export function getDb(): Cbt2Database {
  if (dbCache) return dbCache;
  if (!fs.existsSync(DATA_DIR)) {
    fs.mkdirSync(DATA_DIR, { recursive: true });
  }
  if (fs.existsSync(STORE_PATH)) {
    try {
      const raw = fs.readFileSync(STORE_PATH, 'utf-8');
      dbCache = JSON.parse(raw) as Cbt2Database;
      return dbCache;
    } catch {
      // Fallback to fresh seed if corrupted
    }
  }
  dbCache = createSeedDatabase();
  saveDb();
  return dbCache;
}

export function saveDb(): void {
  if (!dbCache) return;
  if (!fs.existsSync(DATA_DIR)) {
    fs.mkdirSync(DATA_DIR, { recursive: true });
  }
  fs.writeFileSync(STORE_PATH, JSON.stringify(dbCache, null, 2), 'utf-8');
}

export function resetDb(): Cbt2Database {
  dbCache = createSeedDatabase();
  saveDb();
  return dbCache;
}

export function replaceDb(nextDb: Cbt2Database): Cbt2Database {
  dbCache = nextDb;
  saveDb();
  return dbCache;
}

export function nextId<T extends Record<string, any>>(items: T[], key: keyof T): number {
  let max = 0;
  for (const item of items) {
    const val = Number(item[key] ?? 0);
    if (val > max) max = val;
  }
  return max + 1;
}

export function createSession(userId: number, role: RoleName): string {
  const token = crypto.randomBytes(24).toString('hex');
  sessions.set(token, { userId, role, createdAt: Date.now() });
  return token;
}

export function getSessionMeta(token: string | undefined) {
  if (!token) return null;
  return sessions.get(token) ?? null;
}

export function deleteSession(token: string | undefined) {
  if (token) sessions.delete(token);
}

export function buildAuthSession(token: string, userId: number, role: RoleName): AuthSession | null {
  const db = getDb();
  const user = db.users.find((u) => u.id === userId);
  if (!user) return null;
  const { password_hash: _ignored, ...safeUser } = user;
  const profile = db.users_profile.find((p) => p.id_user === userId) ?? {
    id_user: userId,
    nama_lengkap: `${user.first_name} ${user.last_name}`.trim(),
    jabatan: role === 'admin' ? 'Administrator' : role === 'guru' ? 'Guru' : 'Siswa',
    level_access: role === 'admin' ? 1 : role === 'guru' ? 2 : 3,
    foto: role === 'siswa' ? '/cbt2/img/siswa.png' : '/cbt2/img/guru.png',
  };

  const activeTp = db.master_tp.find((t) => t.active === 1)?.id_tp ?? 3;
  const activeSmt = db.master_smt.find((s) => s.active === 1)?.id_smt ?? 1;

  let guruData: AuthSession['guru'] = undefined;
  let siswaData: AuthSession['siswa'] = undefined;

  if (role === 'guru') {
    const guru = db.master_guru.find((g) => g.id_user === userId || g.username === user.username);
    if (guru) {
      const jabatan = db.jabatan_guru.find(
        (j) => j.id_guru === guru.id_guru && j.id_tp === activeTp && j.id_smt === activeSmt
      ) ?? db.jabatan_guru.find((j) => j.id_guru === guru.id_guru);
      guruData = { ...guru, jabatan };
    }
  } else if (role === 'siswa') {
    const siswa = db.master_siswa.find(
      (s) => s.username.toLowerCase() === user.username.toLowerCase()
    );
    if (siswa) {
      const ks = db.kelas_siswa.find(
        (k) => k.id_siswa === siswa.id_siswa && k.id_tp === activeTp && k.id_smt === activeSmt
      ) ?? db.kelas_siswa.find((k) => k.id_siswa === siswa.id_siswa);
      const kelas = ks ? db.master_kelas.find((c) => c.id_kelas === ks.id_kelas) : undefined;
      const nomor = db.cbt_nomor_peserta.find((n) => n.id_siswa === siswa.id_siswa && n.id_tp === activeTp);
      const sesiSiswa = db.cbt_sesi_siswa.find((ss) => ss.siswa_id === siswa.id_siswa && ss.tp_id === activeTp);
      const ruang = sesiSiswa ? db.cbt_ruang.find((r) => r.id_ruang === sesiSiswa.ruang_id) : undefined;
      const sesi = sesiSiswa ? db.cbt_sesi.find((s) => s.id_sesi === sesiSiswa.sesi_id) : undefined;
      siswaData = {
        ...siswa,
        id_kelas: kelas?.id_kelas,
        nama_kelas: kelas?.nama_kelas ?? 'Belum Masuk Kelas',
        nomor_peserta: nomor?.nomor_peserta ?? '-',
        ruang,
        sesi,
      };
    }
  }

  return {
    token,
    role,
    user: safeUser,
    profile,
    guru: guruData,
    siswa: siswaData,
  };
}

export function nowTimestamp(): string {
  const d = new Date();
  const pad = (n: number) => String(n).padStart(2, '0');
  return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())} ${pad(d.getHours())}:${pad(d.getMinutes())}:${pad(d.getSeconds())}`;
}

export function recalculateExamScore(db: Cbt2Database, id_siswa: number, id_jadwal: number) {
  const jadwal = db.cbt_jadwal.find((j) => j.id_jadwal === id_jadwal);
  const bank = jadwal ? db.cbt_bank_soal.find((b) => b.id_bank === jadwal.id_bank) : undefined;
  if (!jadwal || !bank) return null;

  const soalSiswaList = db.cbt_soal_siswa.filter(
    (ss) => ss.id_siswa === id_siswa && ss.id_jadwal === id_jadwal
  );
  const allSoalMap = new Map<number, CbtSoal>(db.cbt_soal.map((s) => [s.id_soal, s]));

  let pgBenar = 0;
  let pgTotal = 0;
  let kompleksEarned = 0;
  let kompleksTotal = 0;
  let jodohkanEarned = 0;
  let jodohkanTotal = 0;
  let isianBenar = 0;
  let isianTotal = 0;
  let essaiEarned = 0;
  let essaiNeedsCorrection = false;

  for (const ss of soalSiswaList) {
    const soal = allSoalMap.get(ss.id_soal);
    if (!soal) continue;

    if (ss.jenis_soal === 1) {
      pgTotal++;
      if ((ss.jawaban_siswa || '').toUpperCase() === (ss.jawaban_benar || '').toUpperCase() && ss.jawaban_benar) {
        pgBenar++;
        ss.nilai_koreksi = '1';
      } else {
        ss.nilai_koreksi = '0';
      }
    } else if (ss.jenis_soal === 2) {
      kompleksTotal++;
      try {
        const expected = (JSON.parse(soal.jawaban || '[]') as string[]).map((x) => x.toUpperCase()).sort();
        const actual = (JSON.parse(ss.jawaban_siswa || '[]') as string[]).map((x) => x.toUpperCase()).sort();
        if (expected.length > 0) {
          const matches = actual.filter((a) => expected.includes(a)).length;
          const wrong = actual.filter((a) => !expected.includes(a)).length;
          const ratio = Math.max(0, (matches - wrong * 0.5) / expected.length);
          kompleksEarned += ratio;
          ss.nilai_koreksi = ratio.toFixed(2);
        }
      } catch {
        ss.nilai_koreksi = '0';
      }
    } else if (ss.jenis_soal === 3) {
      jodohkanTotal++;
      try {
        const parsed = JSON.parse(soal.jawaban || '{}') as JodohkanData;
        const actual = JSON.parse(ss.jawaban_siswa || '{}') as Record<string, string[]>;
        const keys = Object.keys(parsed.jawaban || {});
        if (keys.length > 0) {
          let pairMatches = 0;
          for (const k of keys) {
            const exp = (parsed.jawaban[k] || []).slice().sort().join(',');
            const act = (actual[k] || []).slice().sort().join(',');
            if (exp && exp === act) pairMatches++;
          }
          const ratio = pairMatches / keys.length;
          jodohkanEarned += ratio;
          ss.nilai_koreksi = ratio.toFixed(2);
        }
      } catch {
        ss.nilai_koreksi = '0';
      }
    } else if (ss.jenis_soal === 4) {
      isianTotal++;
      const exp = (soal.jawaban || '').trim().toLowerCase();
      const act = (ss.jawaban_siswa || '').trim().toLowerCase();
      if (exp && exp === act) {
        isianBenar++;
        ss.nilai_koreksi = '1';
      } else {
        ss.nilai_koreksi = '0';
      }
    } else if (ss.jenis_soal === 5) {
      if (ss.nilai_otomatis === 1) {
        essaiEarned += Number(ss.nilai_koreksi || 0);
      } else {
        essaiNeedsCorrection = true;
      }
    }
  }

  const pgNilai = pgTotal > 0 ? (pgBenar / pgTotal) * bank.bobot_pg : 0;
  const kompleksNilai = kompleksTotal > 0 ? (kompleksEarned / kompleksTotal) * bank.bobot_kompleks : 0;
  const jodohkanNilai = jodohkanTotal > 0 ? (jodohkanEarned / jodohkanTotal) * bank.bobot_jodohkan : 0;
  const isianNilai = isianTotal > 0 ? (isianBenar / isianTotal) * bank.bobot_isian : 0;

  let existing = db.cbt_nilai.find((n) => n.id_siswa === id_siswa && n.id_jadwal === id_jadwal);
  const essaiNilai = existing && !essaiNeedsCorrection ? Number(existing.essai_nilai || essaiEarned) : essaiEarned;

  if (!existing) {
    existing = {
      id_nilai: nextId(db.cbt_nilai, 'id_nilai'),
      pg_benar: pgBenar,
      pg_nilai: pgNilai.toFixed(2),
      essai_nilai: essaiNilai.toFixed(2),
      id_siswa,
      id_jadwal,
      kompleks_nilai: kompleksNilai.toFixed(2),
      jodohkan_nilai: jodohkanNilai.toFixed(2),
      isian_nilai: isianNilai.toFixed(2),
      dikoreksi: essaiNeedsCorrection ? 0 : 1,
      time_create: nowTimestamp(),
    };
    db.cbt_nilai.push(existing);
  } else {
    existing.pg_benar = pgBenar;
    existing.pg_nilai = pgNilai.toFixed(2);
    existing.kompleks_nilai = kompleksNilai.toFixed(2);
    existing.jodohkan_nilai = jodohkanNilai.toFixed(2);
    existing.isian_nilai = isianNilai.toFixed(2);
    if (soalSiswaList.some((s) => s.jenis_soal === 5 && s.nilai_otomatis === 1)) {
      existing.essai_nilai = essaiEarned.toFixed(2);
      existing.dikoreksi = 1;
    }
    existing.time_create = nowTimestamp();
  }

  return existing;
}

export function generateSqlBackup(db: Cbt2Database): string {
  const esc = (v: unknown) => {
    if (v === null || v === undefined) return 'NULL';
    if (typeof v === 'number') return Number.isFinite(v) ? String(v) : 'NULL';
    if (typeof v === 'boolean') return v ? '1' : '0';
    const s = typeof v === 'string' ? v : JSON.stringify(v);
    const escaped = s.replace(/[\0\n\r\x1a\\']/g, (char) => {
      switch (char) {
        case '\0': return '\\0';
        case '\n': return '\\n';
        case '\r': return '\\r';
        case '\x1a': return '\\Z';
        case '\\': return '\\\\';
        case '\'': return '\\\'';
        default: return char;
      }
    });
    return `'${escaped}'`;
  };
  const cleanIdent = (name: string) => name.replace(/[^a-zA-Z0-9_]/g, '');
  const lines: string[] = [
    '-- CBT2 SQL Backup Export (Full)',
    `-- Generated at ${nowTimestamp()}`,
    `-- School: ${db.setting?.sekolah || '-'}`,
    '',
    'SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";',
    'START TRANSACTION;',
    'SET NAMES utf8mb4;',
    'SET FOREIGN_KEY_CHECKS = 0;',
    '',
  ];

  for (const [rawKey, value] of Object.entries(db as unknown as Record<string, unknown>)) {
    const table = cleanIdent(rawKey);
    if (!table) continue;
    let rows: Record<string, unknown>[] = [];
    if (Array.isArray(value)) {
      rows = value.filter((r): r is Record<string, unknown> => Boolean(r && typeof r === 'object' && !Array.isArray(r)));
    } else if (value && typeof value === 'object') {
      rows = [value as Record<string, unknown>];
    } else {
      continue;
    }
    if (!rows.length) continue;

    const colSet = new Set<string>();
    for (const row of rows) {
      for (const k of Object.keys(row)) {
        const cleaned = cleanIdent(k);
        if (cleaned) colSet.add(cleaned);
      }
    }
    const cols = Array.from(colSet);
    if (!cols.length) continue;

    lines.push(`-- Data for ${table} (${rows.length} rows)`);
    for (const row of rows) {
      const vals = cols.map((c) => esc(row[c])).join(', ');
      lines.push(`INSERT INTO \`${table}\` (\`${cols.join('`, `')}\`) VALUES (${vals});`);
    }
    lines.push('');
  }
  lines.push('SET FOREIGN_KEY_CHECKS = 1;');
  lines.push('COMMIT;');
  lines.push('');
  return lines.join('\n');
}

