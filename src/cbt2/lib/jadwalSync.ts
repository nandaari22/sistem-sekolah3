import type {
  AuthSession,
  CbtBankSoal,
  CbtJadwal,
  Cbt2Database,
  MasterKelas,
} from '../types/cbt2';

export function parseLevelKey(raw: string | number | undefined): string {
  const s = String(raw || '').trim().toUpperCase();
  if (!s) return '';
  if (/^(XII|12)\b/.test(s) || /\b12\b/.test(s)) return '12';
  if (/^(XI|11)\b/.test(s) || /\b11\b/.test(s)) return '11';
  if (/^(X|10)\b/.test(s) || /\b10\b/.test(s)) return '10';
  if (/^(IX|9)\b/.test(s) || /\b9\b/.test(s)) return '9';
  if (/^(VIII|8)\b/.test(s) || /\b8\b/.test(s)) return '8';
  if (/^(VII|7)\b/.test(s) || /\b7\b/.test(s)) return '7';
  return s.replace(/^TINGKAT\s*/i, '').trim();
}

export function getMatchingBankClasses(
  bank: CbtBankSoal | undefined,
  masterKelas: MasterKelas[]
): MasterKelas[] {
  if (!bank) return [];
  const validById = new Map(masterKelas.map((k) => [k.id_kelas, k]));
  const explicit = (Array.isArray(bank.bank_kelas) ? bank.bank_kelas : [])
    .map((id) => validById.get(id))
    .filter((k): k is MasterKelas => Boolean(k));
  if (explicit.length > 0) return explicit;

  const bankLvl = parseLevelKey(bank.bank_level);
  if (bankLvl) {
    const byLevel = masterKelas.filter((k) => parseLevelKey(k.level_id) === bankLvl);
    if (byLevel.length > 0) return byLevel;
  }
  return masterKelas;
}

export function isJadwalVisibleToStudent(
  jadwal: CbtJadwal,
  bank: CbtBankSoal | undefined,
  siswa: AuthSession['siswa'] | undefined,
  masterKelas: MasterKelas[]
): boolean {
  if (jadwal.status !== 1 || !bank) return false;
  if (!siswa?.id_kelas) return true;
  const targetClasses = getMatchingBankClasses(bank, masterKelas);
  if (targetClasses.length === 0) return true;
  return targetClasses.some((k) => k.id_kelas === siswa.id_kelas);
}

export function getActiveStudentJadwal(
  db: Cbt2Database,
  siswa: AuthSession['siswa'] | undefined
): CbtJadwal[] {
  return db.cbt_jadwal.filter((j) => {
    const bank = db.cbt_bank_soal.find((b) => b.id_bank === j.id_bank);
    return isJadwalVisibleToStudent(j, bank, siswa, db.master_kelas);
  });
}

export type JadwalPhase = 'berlangsung' | 'akan_datang' | 'berakhir' | 'nonaktif';

export function getTodayLocalIso(now: Date = new Date()): string {
  const y = now.getFullYear();
  const m = String(now.getMonth() + 1).padStart(2, '0');
  const d = String(now.getDate()).padStart(2, '0');
  return `${y}-${m}-${d}`;
}

export function addDaysLocalIso(baseIso: string, days: number): string {
  const parts = String(baseIso || '').split('-').map(Number);
  const dt =
    parts.length === 3 && parts.every((n) => Number.isFinite(n))
      ? new Date(parts[0], parts[1] - 1, parts[2])
      : new Date();
  dt.setDate(dt.getDate() + days);
  return getTodayLocalIso(dt);
}

export function getJadwalPhase(
  jadwal: Pick<CbtJadwal, 'status' | 'tgl_mulai' | 'tgl_selesai'>,
  todayIso: string = getTodayLocalIso()
): JadwalPhase {
  if (jadwal.status !== 1) return 'nonaktif';
  if (jadwal.tgl_mulai && jadwal.tgl_mulai > todayIso) return 'akan_datang';
  if (jadwal.tgl_selesai && jadwal.tgl_selesai < todayIso) return 'berakhir';
  return 'berlangsung';
}

export function formatShortDateId(iso: string): string {
  const parts = String(iso || '').split('-').map(Number);
  if (parts.length !== 3 || parts.some((n) => !Number.isFinite(n))) return iso || '-';
  const dt = new Date(parts[0], parts[1] - 1, parts[2]);
  return dt.toLocaleDateString('id-ID', {
    day: 'numeric',
    month: 'short',
    year: 'numeric',
  });
}

