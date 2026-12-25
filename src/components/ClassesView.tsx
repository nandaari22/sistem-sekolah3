import {
  CheckCircle2,
  DatabaseZap,
  Download,
  Edit3,
  FileSpreadsheet,
  GraduationCap,
  Layers,
  Lock,
  Plus,
  School,
  Trash2,
  Users,
  X,
} from 'lucide-react';
import { useMemo, useState } from 'react';
import * as XLSX from 'xlsx';
import { api } from '../api.ts';
import type { AcademicYearPeriod, ClassRoom, Student, UserRole } from '../types.ts';
import { PromotePullModal } from './PromotePullModal.tsx';
import { ConfirmDeleteModal } from './ConfirmDeleteModal.tsx';

const STANDARD_GRADE_LEVELS = [
  'Kelas VII',
  'Kelas VIII',
  'Kelas IX',
  'Kelas X',
  'Kelas XI',
  'Kelas XII',
];

function normalizeGradeLevel(rawGrade: string, className: string): string {
  const map: Record<string, string> = {
    '7': 'Kelas VII',
    vii: 'Kelas VII',
    '8': 'Kelas VIII',
    viii: 'Kelas VIII',
    '9': 'Kelas IX',
    ix: 'Kelas IX',
    '10': 'Kelas X',
    x: 'Kelas X',
    '11': 'Kelas XI',
    xi: 'Kelas XI',
    '12': 'Kelas XII',
    xii: 'Kelas XII',
  };
  const clean = rawGrade.trim();
  if (clean) {
    const m = clean.match(/^(?:kelas\s+)?(vii|viii|ix|x|xi|xii|7|8|9|10|11|12)$/i);
    if (m) {
      return map[m[1].toLowerCase()] || clean;
    }
    return clean;
  }
  const clsMatch = className.trim().match(/^(xii|xi|x|ix|viii|vii|12|11|10|9|8|7)\b/i);
  if (clsMatch) {
    return map[clsMatch[1].toLowerCase()] || 'Kelas X';
  }
  return 'Kelas X';
}

const ROMAN_GRADE_RANK: Record<string, number> = {
  I: 1,
  II: 2,
  III: 3,
  IV: 4,
  V: 5,
  VI: 6,
  VII: 7,
  VIII: 8,
  IX: 9,
  X: 10,
  XI: 11,
  XII: 12,
};

function getClassSortRank(cls: ClassRoom): number {
  const sources = [cls.gradeLevel || '', cls.name || ''];
  for (const src of sources) {
    const upper = src.toUpperCase();
    const roman = upper.match(/\b(XII|XI|X|IX|VIII|VII|VI|V|IV|III|II|I)\b/);
    if (roman && ROMAN_GRADE_RANK[roman[1]]) {
      return ROMAN_GRADE_RANK[roman[1]];
    }
    const num = upper.match(/\d+/);
    if (num) {
      return parseInt(num[0], 10);
    }
  }
  return 999;
}

function compareClassSmallestFirst(a: ClassRoom, b: ClassRoom): number {
  const rankDiff = getClassSortRank(a) - getClassSortRank(b);
  if (rankDiff !== 0) return rankDiff;
  const nameDiff = a.name.localeCompare(b.name, 'id', { numeric: true, sensitivity: 'base' });
  if (nameDiff !== 0) return nameDiff;
  return a.academicYear.localeCompare(b.academicYear, 'id', { numeric: true, sensitivity: 'base' });
}

function getGradeVisualTheme(gradeLevel: string): {
  badgeGrad: string;
  gradeText: string;
} {
  const rank = getClassSortRank({
    id: '',
    name: '',
    gradeLevel,
    homeroomTeacher: '',
    academicYear: '',
    capacity: 32,
  });
  switch (rank) {
    case 7:
      return { badgeGrad: 'from-emerald-500 to-teal-600', gradeText: 'text-emerald-700' };
    case 8:
      return { badgeGrad: 'from-sky-500 to-blue-600', gradeText: 'text-sky-700' };
    case 9:
      return { badgeGrad: 'from-amber-500 to-orange-600', gradeText: 'text-amber-700' };
    case 10:
      return { badgeGrad: 'from-indigo-500 to-blue-600', gradeText: 'text-indigo-700' };
    case 11:
      return { badgeGrad: 'from-violet-500 to-purple-600', gradeText: 'text-violet-700' };
    case 12:
      return { badgeGrad: 'from-rose-500 to-pink-600', gradeText: 'text-rose-700' };
    default:
      return { badgeGrad: 'from-indigo-500 to-violet-600', gradeText: 'text-indigo-700' };
  }
}

function getClassShortCode(name: string): string {
  const trimmed = name.trim();
  if (!trimmed) return 'KL';
  const compact = trimmed.replace(/\s+/g, '');
  if (compact.length <= 4) return compact.toUpperCase();
  const token = trimmed.split(/\s+/)[0];
  return token.slice(0, 4).toUpperCase();
}

interface ClassesViewProps {
  classes: ClassRoom[];
  students: Student[];
  activeAcademicYear?: string;
  academicYears?: AcademicYearPeriod[];
  activeAcademicYearId?: string;
  role?: UserRole;
  isAdmin?: boolean;
  isReadOnlyRole?: boolean;
  onRefresh: () => Promise<void>;
  onSelectClassForStudents: (classId: string) => void;
}

export function ClassesView({
  classes,
  students,
  activeAcademicYear = '2026/2027',
  academicYears = [],
  activeAcademicYearId,
  role = 'guru',
  isAdmin = false,
  isReadOnlyRole = false,
  onRefresh,
  onSelectClassForStudents,
}: ClassesViewProps) {
  const isReadOnly = Boolean(isReadOnlyRole || role === 'siswa');
  const lockTooltip = 'Terkunci · Akun Siswa & Sekretaris hanya dapat melihat data';
  const [showForm, setShowForm] = useState(false);
  const [editingId, setEditingId] = useState<string | null>(null);
  const [name, setName] = useState('');
  const [gradeLevel, setGradeLevel] = useState('Kelas X');
  const [academicYear, setAcademicYear] = useState(activeAcademicYear);
  const [capacity, setCapacity] = useState('32');
  const [saving, setSaving] = useState(false);
  const [error, setError] = useState('');
  const [confirmDeleteAll, setConfirmDeleteAll] = useState(false);
  const [deletingAll, setDeletingAll] = useState(false);
  const [importing, setImporting] = useState(false);
  const [notice, setNotice] = useState('');
  const [noticeTone, setNoticeTone] = useState<'success' | 'warning'>('success');
  const [showPromoteModal, setShowPromoteModal] = useState(false);
  const [gradeFilter, setGradeFilter] = useState('ALL');

  const sortedClasses = useMemo(
    () => [...classes].sort(compareClassSmallestFirst),
    [classes]
  );

  const availableGradeLevels = useMemo(() => {
    const seen = new Set<string>();
    const list: string[] = [];
    for (const c of sortedClasses) {
      const g = (c.gradeLevel || '').trim();
      if (g && !seen.has(g)) {
        seen.add(g);
        list.push(g);
      }
    }
    return list;
  }, [sortedClasses]);

  const filteredClasses = useMemo(() => {
    return sortedClasses.filter((cls) => gradeFilter === 'ALL' || cls.gradeLevel === gradeFilter);
  }, [sortedClasses, gradeFilter]);

  const classStats = useMemo(() => {
    const classIdSet = new Set(classes.map((c) => c.id));
    const activeStudents = students.filter(
      (s) => classIdSet.has(s.classId) && s.status === 'Aktif'
    ).length;
    const totalCapacity = classes.reduce((sum, c) => sum + Math.max(0, c.capacity || 0), 0);
    const availableSeats = Math.max(0, totalCapacity - activeStudents);
    const fillPct = totalCapacity > 0 ? Math.min(100, Math.round((activeStudents / totalCapacity) * 100)) : 0;
    return {
      totalClasses: classes.length,
      activeStudents,
      totalCapacity,
      availableSeats,
      fillPct,
    };
  }, [classes, students]);

  function openAdd() {
    if (isReadOnly) return;
    setEditingId(null);
    setName('');
    setGradeLevel('Kelas X');
    setAcademicYear(activeAcademicYear);
    setCapacity('32');
    setError('');
    setShowForm(true);
  }

  function openEdit(cls: ClassRoom) {
    if (isReadOnly) return;
    setEditingId(cls.id);
    setName(cls.name);
    setGradeLevel(cls.gradeLevel);
    setAcademicYear(cls.academicYear);
    setCapacity(String(cls.capacity));
    setError('');
    setShowForm(true);
  }

  async function handleSubmit(e: React.FormEvent) {
    e.preventDefault();
    if (isReadOnly) return;
    setError('');
    setSaving(true);
    try {
      if (editingId) {
        await api.updateClass(editingId, {
          name,
          gradeLevel,
          academicYear,
          capacity: Number(capacity) || 32,
        });
      } else {
        await api.createClass({
          name,
          gradeLevel,
          homeroomTeacher: '',
          academicYear,
          capacity: Number(capacity) || 32,
        });
      }
      await onRefresh();
      setShowForm(false);
    } catch (err) {
      setError(err instanceof Error ? err.message : 'Gagal menyimpan kelas.');
    } finally {
      setSaving(false);
    }
  }

  const [deleteTarget, setDeleteTarget] = useState<ClassRoom | null>(null);
  const [deletingSingle, setDeletingSingle] = useState(false);

  async function handleDelete(cls: ClassRoom) {
    if (isReadOnly) return;
    setDeleteTarget(cls);
  }

  async function confirmDeleteSingle() {
    if (isReadOnly || !deleteTarget) return;
    setDeletingSingle(true);
    try {
      await api.deleteClass(deleteTarget.id);
      setDeleteTarget(null);
      await onRefresh();
      setNoticeTone('success');
      setNotice(`Kelas "${deleteTarget.name}" berhasil dihapus.`);
    } finally {
      setDeletingSingle(false);
    }
  }

  async function handleDeleteAll() {
    if (isReadOnly) return;
    setDeletingAll(true);
    try {
      const res = await api.deleteAllClasses();
      await onRefresh();
      setConfirmDeleteAll(false);
      setShowForm(false);
      setNoticeTone('success');
      setNotice(`Berhasil menghapus semua data kelas (${res.deletedCount} kelas).`);
    } catch (err) {
      setNoticeTone('warning');
      setNotice(err instanceof Error ? err.message : 'Gagal menghapus semua data kelas.');
    } finally {
      setDeletingAll(false);
    }
  }

  function handleDownloadTemplate() {
    if (isReadOnly) return;
    const sampleRows = [
      {
        'Nama Kelas': 'X-A Merdeka',
        Tingkat: 'Kelas X',
        'Tahun Ajaran': '2026/2027',
        'Kapasitas Maksimal': 32,
      },
      {
        'Nama Kelas': 'X-B Merdeka',
        Tingkat: 'Kelas X',
        'Tahun Ajaran': '2026/2027',
        'Kapasitas Maksimal': 32,
      },
      {
        'Nama Kelas': 'XI-A Merdeka',
        Tingkat: 'Kelas XI',
        'Tahun Ajaran': '2026/2027',
        'Kapasitas Maksimal': 34,
      },
    ];
    const ws = XLSX.utils.json_to_sheet(sampleRows);
    ws['!cols'] = [{ wch: 20 }, { wch: 16 }, { wch: 16 }, { wch: 20 }];
    const wb = XLSX.utils.book_new();
    XLSX.utils.book_append_sheet(wb, ws, 'Template Data Kelas');
    XLSX.writeFile(wb, 'template-data-kelas.xlsx');
  }

  async function handleImportExcel(e: React.ChangeEvent<HTMLInputElement>) {
    if (isReadOnly) {
      e.target.value = '';
      return;
    }
    const file = e.target.files?.[0];
    e.target.value = '';
    if (!file) return;

    const ext = file.name.split('.').pop()?.toLowerCase() || '';
    if (!['xlsx', 'xls', 'csv'].includes(ext)) {
      setNoticeTone('warning');
      setNotice('Format file harus berupa Excel (.xlsx, .xls) atau CSV (.csv).');
      return;
    }

    if (file.size > 5 * 1024 * 1024) {
      setNoticeTone('warning');
      setNotice('Ukuran file maksimal 5 MB.');
      return;
    }

    setImporting(true);
    setNotice('');
    try {
      const buffer = await file.arrayBuffer();
      const workbook = XLSX.read(buffer, { type: 'array' });
      const firstSheet = workbook.SheetNames[0];
      if (!firstSheet) {
        setNoticeTone('warning');
        setNotice('File Excel tidak memiliki lembar kerja (sheet).');
        return;
      }

      const sheet = workbook.Sheets[firstSheet];
      const rows = XLSX.utils.sheet_to_json<unknown[]>(sheet, {
        header: 1,
        defval: '',
      });

      const norm = (val: unknown) =>
        String(val ?? '')
          .trim()
          .toLowerCase()
          .replace(/\s+/g, ' ');

      let headerIdx = -1;
      let colName = -1;
      let colGrade = -1;
      let colYear = -1;
      let colCapacity = -1;
      let colHomeroom = -1;

      const scanLimit = Math.min(rows.length, 15);
      for (let i = 0; i < scanLimit; i++) {
        const row = rows[i];
        if (!Array.isArray(row)) continue;
        const headers = row.map(norm);

        const nameIdx = headers.findIndex(
          (h) =>
            h === 'nama kelas' ||
            h === 'kelas' ||
            h === 'rombongan belajar' ||
            h === 'rombel' ||
            h === 'nama rombel' ||
            h === 'kode kelas' ||
            h === 'nama'
        );
        if (nameIdx !== -1) {
          headerIdx = i;
          colName = nameIdx;
          colGrade = headers.findIndex(
            (h) =>
              h === 'tingkat' ||
              h === 'jenjang' ||
              h === 'tingkatan' ||
              h === 'tingkat kelas' ||
              h === 'kelas tingkat' ||
              h === 'level' ||
              h === 'fase'
          );
          colYear = headers.findIndex(
            (h) =>
              h === 'tahun ajaran' ||
              h === 'thn ajaran' ||
              h === 'tapel' ||
              h === 'ta' ||
              h === 'tahun' ||
              h === 'academic year' ||
              h === 'periode'
          );
          colCapacity = headers.findIndex(
            (h) =>
              h === 'kapasitas maksimal' ||
              h === 'kapasitas' ||
              h === 'kuota' ||
              h === 'daya tampung' ||
              h === 'maksimal siswa' ||
              h === 'jumlah maksimal' ||
              h === 'max siswa' ||
              h === 'capacity'
          );
          colHomeroom = headers.findIndex(
            (h) =>
              h === 'wali kelas' ||
              h === 'nama wali kelas' ||
              h === 'walikelas' ||
              h === 'homeroom teacher'
          );
          break;
        }
      }

      if (headerIdx === -1 || colName === -1) {
        setNoticeTone('warning');
        setNotice(
          'Header kolom tidak dikenali. Pastikan ada kolom "Nama Kelas". Gunakan tombol Template Excel sebagai acuan.'
        );
        return;
      }

      const records: Array<Omit<ClassRoom, 'id'>> = [];
      let skippedCount = 0;

      for (let i = headerIdx + 1; i < rows.length; i++) {
        const row = rows[i];
        if (!Array.isArray(row)) continue;
        const rawName = String(row[colName] ?? '').trim();
        if (!rawName) {
          const hasOtherData = row.some((cell) => String(cell ?? '').trim() !== '');
          if (hasOtherData) skippedCount += 1;
          continue;
        }

        const rawGrade = colGrade !== -1 ? String(row[colGrade] ?? '').trim() : '';
        const rawYear = colYear !== -1 ? String(row[colYear] ?? '').trim() : '';
        const rawCap = colCapacity !== -1 ? String(row[colCapacity] ?? '').trim() : '';
        const rawHomeroom = colHomeroom !== -1 ? String(row[colHomeroom] ?? '').trim() : '';

        const numericCap = Number(rawCap.replace(/[^\d.-]/g, ''));
        const parsedCap =
          Number.isFinite(numericCap) && numericCap > 0
            ? Math.min(60, Math.max(1, Math.round(numericCap)))
            : 32;

        records.push({
          name: rawName,
          gradeLevel: normalizeGradeLevel(rawGrade, rawName),
          homeroomTeacher: rawHomeroom,
          academicYear: rawYear || '2026/2027',
          capacity: parsedCap,
        });
      }

      if (records.length === 0) {
        setNoticeTone('warning');
        setNotice(`Tidak ditemukan baris data kelas yang valid pada file "${file.name}".`);
        return;
      }

      const result = await api.importClassesBulk(records);
      await onRefresh();
      setNoticeTone('success');
      setNotice(
        `Berhasil mengimpor ${result.total} data kelas (${result.createdCount} baru, ${result.updatedCount} diperbarui${
          skippedCount > 0 ? `, ${skippedCount} baris dilewati` : ''
        }).`
      );
    } catch (err) {
      setNoticeTone('warning');
      setNotice(
        err instanceof Error
          ? err.message
          : 'Gagal membaca file Excel. Pastikan format file .xlsx, .xls, atau .csv valid.'
      );
    } finally {
      setImporting(false);
    }
  }

  return (
    <div className="space-y-4">
      {/* Animated Colorful Hero Header */}
      <section className="relative overflow-hidden rounded-3xl shadow-xl shadow-indigo-900/10 cbt-fade-up">
        <div className="relative bg-gradient-to-br from-violet-600 via-indigo-600 to-sky-500 cbt-animated-gradient px-5 py-5 sm:px-6 sm:py-5 text-white">
          <div
            aria-hidden="true"
            className="pointer-events-none absolute -top-16 -right-12 w-64 h-64 rounded-full bg-fuchsia-400/25 blur-3xl cbt-float-orb"
          />
          <div
            aria-hidden="true"
            className="pointer-events-none absolute -bottom-20 -left-12 w-60 h-60 rounded-full bg-emerald-300/20 blur-3xl cbt-float-orb-reverse"
          />
          <div
            aria-hidden="true"
            className="pointer-events-none absolute inset-y-0 left-0 w-1/3 bg-gradient-to-r from-transparent via-white/10 to-transparent -skew-x-12 cbt-shimmer-sweep"
          />

          <div className="relative flex flex-col gap-4">
            {/* Top: Title & Description Only */}
            <div className="flex items-start gap-3.5 max-w-3xl">
              <div className="w-11 h-11 rounded-2xl bg-white/18 border border-white/25 backdrop-blur-sm flex items-center justify-center shadow-inner shrink-0">
                <School className="w-5 h-5 text-white" />
              </div>
              <div className="min-w-0">
                <h2 className="text-xl sm:text-2xl font-extrabold tracking-tight leading-tight text-white [text-wrap:balance]">
                  Data Kelas
                </h2>
                <p className="text-xs sm:text-sm text-indigo-50/95 mt-0.5 leading-relaxed">
                  Kelola daftar rombongan belajar, tingkat kelas, dan kapasitas ruang belajar di tahun pelajaran aktif.
                </p>
                <div className="flex flex-wrap items-center gap-x-2.5 gap-y-1 text-xs font-medium text-white/85 mt-1.5 tabular-nums">
                  <span>{classStats.totalClasses} rombel terdaftar</span>
                  <span aria-hidden="true">·</span>
                  <span>{classStats.activeStudents} siswa aktif</span>
                  <span aria-hidden="true">·</span>
                  <span>
                    {classStats.fillPct}% terisi dari {classStats.totalCapacity} kursi
                  </span>
                </div>
              </div>
            </div>

            {/* Bottom: Filter & Function Buttons */}
            <div className="pt-3.5 border-t border-white/20 flex flex-col xl:flex-row xl:items-center xl:justify-between gap-2.5">
              <div className="flex flex-wrap items-center gap-2">
                {availableGradeLevels.length > 0 && (
                  <div className="inline-flex flex-wrap items-center gap-1 p-1 bg-white/15 border border-white/20 backdrop-blur-sm rounded-xl w-fit">
                    {availableGradeLevels.map((lvl) => (
                      <button
                        key={lvl}
                        type="button"
                        onClick={() => setGradeFilter((prev) => (prev === lvl ? 'ALL' : lvl))}
                        className={`px-3 py-1.5 text-xs font-semibold rounded-lg transition-all whitespace-nowrap cursor-pointer ${
                          gradeFilter === lvl
                            ? 'bg-white text-indigo-800 shadow-sm'
                            : 'text-white/90 hover:text-white hover:bg-white/15'
                        }`}
                      >
                        {lvl}
                      </button>
                    ))}
                  </div>
                )}
              </div>

              <div className="flex flex-wrap items-center gap-2 shrink-0">
                {isReadOnly ? (
                  <>
                    <button
                      type="button"
                      disabled
                      title={lockTooltip}
                      className="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-white/60 bg-white/10 border border-white/15 rounded-xl whitespace-nowrap shrink-0 cursor-not-allowed opacity-75"
                    >
                      <Lock className="w-3.5 h-3.5" />
                      Template Excel
                    </button>
                    <button
                      type="button"
                      disabled
                      title={lockTooltip}
                      className="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-white/60 bg-white/10 border border-white/15 rounded-xl whitespace-nowrap shrink-0 cursor-not-allowed opacity-75"
                    >
                      <Lock className="w-3.5 h-3.5" />
                      Impor Excel
                    </button>
                    {academicYears.length > 0 && (
                      <button
                        type="button"
                        disabled
                        title={lockTooltip}
                        className="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-white/60 bg-white/10 border border-white/15 rounded-xl whitespace-nowrap shrink-0 cursor-not-allowed opacity-75"
                      >
                        <Lock className="w-3.5 h-3.5" />
                        Tarik Data
                      </button>
                    )}
                    <button
                      type="button"
                      disabled
                      title={lockTooltip}
                      className="inline-flex items-center gap-1.5 px-3.5 py-1.5 text-xs font-bold text-white/60 bg-white/10 border border-white/15 rounded-xl whitespace-nowrap shrink-0 cursor-not-allowed opacity-75"
                    >
                      <Lock className="w-3.5 h-3.5" />
                      Tambah Kelas
                    </button>
                    <button
                      type="button"
                      disabled
                      title={lockTooltip}
                      className="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-white/60 bg-white/10 border border-white/15 rounded-xl whitespace-nowrap shrink-0 cursor-not-allowed opacity-75"
                    >
                      <Lock className="w-3.5 h-3.5" />
                      Hapus Semua
                    </button>
                  </>
                ) : (
                  <>
                    <button
                      type="button"
                      onClick={handleDownloadTemplate}
                      className="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-white bg-white/15 hover:bg-white/25 border border-white/25 backdrop-blur-sm rounded-xl transition-all whitespace-nowrap shrink-0 cursor-pointer"
                    >
                      <Download className="w-3.5 h-3.5" />
                      Template Excel
                    </button>
                    <label
                      className={`inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-white bg-emerald-500/90 hover:bg-emerald-400 border border-white/25 rounded-xl shadow-md shadow-emerald-950/20 transition-all whitespace-nowrap shrink-0 ${
                        importing ? 'opacity-60 pointer-events-none' : 'cursor-pointer'
                      }`}
                    >
                      <FileSpreadsheet className="w-3.5 h-3.5" />
                      <span>{importing ? 'Mengimpor...' : 'Impor Excel'}</span>
                      <input
                        type="file"
                        accept=".xlsx,.xls,.csv"
                        disabled={importing}
                        onChange={handleImportExcel}
                        className="hidden"
                      />
                    </label>
                    {academicYears.length > 0 && (
                      <button
                        type="button"
                        onClick={() => setShowPromoteModal(true)}
                        className="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-white bg-amber-500/90 hover:bg-amber-400 border border-white/25 rounded-xl shadow-md shadow-amber-950/20 transition-all whitespace-nowrap shrink-0 cursor-pointer"
                      >
                        <DatabaseZap className="w-3.5 h-3.5" />
                        Tarik Data
                      </button>
                    )}
                    <button
                      type="button"
                      onClick={openAdd}
                      className="relative overflow-hidden nav-cta-shimmer inline-flex items-center gap-1.5 px-3.5 py-1.5 text-xs font-bold text-white bg-gradient-to-r from-amber-500 via-orange-500 to-rose-500 hover:from-amber-400 hover:to-rose-400 border border-white/25 rounded-xl shadow-md shadow-orange-950/25 transition-all whitespace-nowrap shrink-0 cursor-pointer"
                    >
                      <Plus className="w-3.5 h-3.5" />
                      Tambah Kelas
                    </button>
                    {isAdmin && (
                      <button
                        type="button"
                        onClick={() => setConfirmDeleteAll(true)}
                        disabled={classes.length === 0 || deletingAll}
                        className="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-white bg-rose-500/80 hover:bg-rose-500 border border-white/25 disabled:opacity-45 rounded-xl transition-all whitespace-nowrap shrink-0 cursor-pointer"
                      >
                        <Trash2 className="w-3.5 h-3.5" />
                        Hapus Semua
                      </button>
                    )}
                  </>
                )}
              </div>
            </div>
          </div>
        </div>
        <div
          aria-hidden="true"
          className="h-1 w-full bg-gradient-to-r from-emerald-400 via-amber-400 via-rose-500 to-violet-500"
        />
      </section>

      {isReadOnly && (
        <div className="bg-amber-50/90 border border-amber-200 rounded-2xl px-4 py-2.5 flex items-center gap-2.5 text-xs text-amber-900 shadow-2xs">
          <Lock className="w-4 h-4 text-amber-600 shrink-0" />
          <span>
            <strong>Mode Lihat Saja (Akun Siswa &amp; Sekretaris):</strong> Seluruh tombol fungsi pada menu Data Kelas dikunci. Anda hanya dapat melihat daftar kelas.
          </span>
        </div>
      )}

      {confirmDeleteAll && isAdmin && !isReadOnly && (
        <div className="bg-rose-50 border border-rose-200 rounded-2xl p-4 sm:px-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 shadow-xs">
          <div className="text-xs text-rose-900 leading-relaxed">
            <span className="font-bold">Konfirmasi Hapus Semua Data Kelas: </span>
            Seluruh {classes.length} data kelas akan dihapus beserta data siswa, absensi, nilai, pelanggaran, dan rapor STS yang terhubung ke kelas tersebut. Tindakan ini tidak dapat dibatalkan.
          </div>
          <div className="flex items-center gap-2 shrink-0">
            <button
              type="button"
              onClick={() => setConfirmDeleteAll(false)}
              disabled={deletingAll}
              className="px-3.5 py-2 text-xs font-semibold text-slate-700 bg-white hover:bg-slate-100 border border-slate-300 rounded-xl cursor-pointer whitespace-nowrap"
            >
              Batal
            </button>
            <button
              type="button"
              onClick={() => void handleDeleteAll()}
              disabled={deletingAll}
              className="inline-flex items-center gap-1.5 px-3.5 py-2 text-xs font-semibold text-white bg-rose-600 hover:bg-rose-700 disabled:opacity-50 rounded-xl cursor-pointer whitespace-nowrap"
            >
              <Trash2 className="w-3.5 h-3.5" />
              {deletingAll ? 'Menghapus...' : 'Ya, Hapus Semua'}
            </button>
          </div>
        </div>
      )}

      {notice && (
        <div
          className={`rounded-2xl border px-4 py-3 text-xs flex items-center justify-between gap-3 shadow-xs ${
            noticeTone === 'success'
              ? 'bg-emerald-50 border-emerald-200 text-emerald-900'
              : 'bg-amber-50 border-amber-200 text-amber-900'
          }`}
        >
          <span className="font-semibold">{notice}</span>
          <button
            type="button"
            onClick={() => setNotice('')}
            aria-label="Tutup pemberitahuan"
            className="p-1 hover:bg-black/5 rounded-lg cursor-pointer shrink-0"
          >
            <X className="w-3.5 h-3.5" />
          </button>
        </div>
      )}

      {/* 4-Column Compact Vibrant KPI Strip */}
      <div className="grid grid-cols-2 xl:grid-cols-4 gap-2.5">
        <div className="group bg-white border border-violet-200/80 rounded-xl overflow-hidden shadow-xs hover:shadow-sm hover:-translate-y-0.5 transition-all">
          <div className="h-1 bg-gradient-to-r from-violet-500 to-indigo-500" />
          <div className="px-3.5 py-2.5">
            <div className="flex items-center justify-between gap-2">
              <div className="min-w-0">
                <div className="text-[11px] font-semibold text-violet-800 truncate">Total Rombel</div>
                <div className="text-xl font-extrabold text-slate-900 font-mono tabular-nums leading-tight mt-0.5">
                  {classStats.totalClasses}
                </div>
              </div>
              <div className="w-8 h-8 rounded-lg bg-gradient-to-br from-violet-500 to-indigo-500 text-white flex items-center justify-center shadow-xs shrink-0">
                <School className="w-4 h-4" />
              </div>
            </div>
            <div className="text-[11px] text-slate-500 mt-3 truncate">
              {availableGradeLevels.length} tingkat kelas aktif
            </div>
          </div>
        </div>

        <div className="group bg-white border border-sky-200/80 rounded-xl overflow-hidden shadow-xs hover:shadow-sm hover:-translate-y-0.5 transition-all">
          <div className="h-1 bg-gradient-to-r from-sky-500 to-blue-500" />
          <div className="px-3.5 py-2.5">
            <div className="flex items-center justify-between gap-2">
              <div className="min-w-0">
                <div className="text-[11px] font-semibold text-sky-800 truncate">Siswa Aktif</div>
                <div className="text-xl font-extrabold text-slate-900 font-mono tabular-nums leading-tight mt-0.5">
                  {classStats.activeStudents}
                </div>
              </div>
              <div className="w-8 h-8 rounded-lg bg-gradient-to-br from-sky-500 to-blue-500 text-white flex items-center justify-center shadow-xs shrink-0">
                <GraduationCap className="w-4 h-4" />
              </div>
            </div>
            <div className="text-[11px] text-slate-500 mt-3 truncate">
              Terdaftar di rombongan belajar
            </div>
          </div>
        </div>

        <div className="group bg-white border border-emerald-200/80 rounded-xl overflow-hidden shadow-xs hover:shadow-sm hover:-translate-y-0.5 transition-all">
          <div className="h-1 bg-gradient-to-r from-emerald-500 to-teal-500" />
          <div className="px-3.5 py-2.5">
            <div className="flex items-center justify-between gap-2">
              <div className="min-w-0">
                <div className="text-[11px] font-semibold text-emerald-800 truncate">Daya Tampung</div>
                <div className="text-xl font-extrabold text-slate-900 font-mono tabular-nums leading-tight mt-0.5">
                  {classStats.totalCapacity}
                </div>
              </div>
              <div className="w-8 h-8 rounded-lg bg-gradient-to-br from-emerald-500 to-teal-500 text-white flex items-center justify-center shadow-xs shrink-0">
                <Layers className="w-4 h-4" />
              </div>
            </div>
            <div className="mt-2">
              <div className="h-1 w-full rounded-full bg-emerald-100 overflow-hidden">
                <div
                  className="h-full rounded-full bg-gradient-to-r from-emerald-500 to-teal-500 transition-all duration-300"
                  style={{ width: `${classStats.fillPct}%` }}
                />
              </div>
              <div className="text-[11px] text-slate-500 mt-1 tabular-nums truncate">
                Okupansi {classStats.fillPct}% terpakai
              </div>
            </div>
          </div>
        </div>

        <div className="group bg-white border border-amber-200/80 rounded-xl overflow-hidden shadow-xs hover:shadow-sm hover:-translate-y-0.5 transition-all">
          <div className="h-1 bg-gradient-to-r from-amber-500 to-orange-500" />
          <div className="px-3.5 py-2.5">
            <div className="flex items-center justify-between gap-2">
              <div className="min-w-0">
                <div className="text-[11px] font-semibold text-amber-800 truncate">Sisa Kursi Tersedia</div>
                <div className="text-xl font-extrabold text-slate-900 font-mono tabular-nums leading-tight mt-0.5">
                  {classStats.availableSeats}
                </div>
              </div>
              <div className="w-8 h-8 rounded-lg bg-gradient-to-br from-amber-500 to-orange-500 text-white flex items-center justify-center shadow-xs shrink-0">
                <CheckCircle2 className="w-4 h-4" />
              </div>
            </div>
            <div className="text-[11px] text-slate-500 mt-3 truncate">
              {classStats.availableSeats > 0 ? 'Kuota kursi masih terbuka' : 'Semua kursi telah penuh'}
            </div>
          </div>
        </div>
      </div>

      {showForm && !isReadOnly && (
        <form
          onSubmit={handleSubmit}
          className="bg-white border border-indigo-200/90 rounded-2xl overflow-hidden shadow-md shadow-indigo-900/5 cbt-fade-up"
        >
          <div className="h-1.5 w-full bg-gradient-to-r from-violet-500 via-indigo-500 to-sky-500" />
          <div className="p-6 space-y-5">
            <div className="flex items-center justify-between border-b border-slate-100 pb-4">
              <div className="flex items-center gap-3">
                <div className="w-9 h-9 rounded-xl bg-gradient-to-br from-violet-500 to-sky-500 text-white flex items-center justify-center shadow-xs shrink-0">
                  <School className="w-4 h-4" />
                </div>
                <div>
                  <h3 className="text-base font-bold text-slate-900">
                    {editingId ? 'Ubah Data Kelas' : 'Tambah Kelas Baru'}
                  </h3>
                  <p className="text-xs text-slate-500">
                    Atur nama rombel, tingkat, tahun ajaran, dan kapasitas ruang belajar.
                  </p>
                </div>
              </div>
              <button
                type="button"
                onClick={() => setShowForm(false)}
                className="inline-flex items-center gap-1 px-3 py-1.5 text-xs font-semibold text-slate-600 hover:text-slate-900 hover:bg-slate-100 rounded-lg cursor-pointer transition-colors"
              >
                <X className="w-3.5 h-3.5" />
                Tutup
              </button>
            </div>
            {error && (
              <div className="text-sm font-medium text-rose-700 bg-rose-50 border border-rose-200 rounded-xl px-4 py-2.5">
                {error}
              </div>
            )}
            <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
              <div>
                <label className="block text-xs font-semibold text-slate-700 mb-1.5">
                  Nama Kelas
                </label>
                <input
                  type="text"
                  required
                  placeholder="Contoh: X-C Merdeka"
                  value={name}
                  onChange={(e) => setName(e.target.value)}
                  className="w-full px-3.5 py-2.5 text-sm border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500"
                />
              </div>
              <div>
                <label className="block text-xs font-semibold text-slate-700 mb-1.5">
                  Tingkat
                </label>
                <select
                  value={gradeLevel}
                  onChange={(e) => setGradeLevel(e.target.value)}
                  className="w-full px-3.5 py-2.5 text-sm border border-slate-300 rounded-xl bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500"
                >
                  {STANDARD_GRADE_LEVELS.map((lvl) => (
                    <option key={lvl} value={lvl}>
                      {lvl}
                    </option>
                  ))}
                  {!STANDARD_GRADE_LEVELS.includes(gradeLevel) && gradeLevel && (
                    <option value={gradeLevel}>{gradeLevel}</option>
                  )}
                </select>
              </div>
              <div>
                <label className="block text-xs font-semibold text-slate-700 mb-1.5">
                  Tahun Ajaran
                </label>
                <input
                  type="text"
                  value={academicYear}
                  onChange={(e) => setAcademicYear(e.target.value)}
                  className="w-full px-3.5 py-2.5 text-sm border border-slate-300 rounded-xl font-mono focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500"
                />
              </div>
              <div>
                <label className="block text-xs font-semibold text-slate-700 mb-1.5">
                  Kapasitas Maksimal
                </label>
                <input
                  type="number"
                  min={1}
                  max={60}
                  value={capacity}
                  onChange={(e) => setCapacity(e.target.value)}
                  className="w-full px-3.5 py-2.5 text-sm border border-slate-300 rounded-xl font-mono focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500"
                />
              </div>
            </div>
            <div className="flex items-center justify-end gap-3 pt-2 border-t border-slate-100">
              <button
                type="button"
                onClick={() => setShowForm(false)}
                className="px-4 py-2 text-xs font-semibold text-slate-700 bg-slate-100 hover:bg-slate-200 rounded-xl transition-colors cursor-pointer whitespace-nowrap"
              >
                Batal
              </button>
              <button
                type="submit"
                disabled={saving}
                className="relative overflow-hidden nav-cta-shimmer px-5 py-2 text-xs font-bold text-white bg-gradient-to-r from-violet-600 via-indigo-600 to-sky-500 hover:from-violet-700 hover:to-sky-600 disabled:opacity-50 rounded-xl shadow-md shadow-indigo-500/20 transition-all cursor-pointer whitespace-nowrap"
              >
                {saving ? 'Menyimpan...' : editingId ? 'Simpan Perubahan' : 'Simpan Kelas'}
              </button>
            </div>
          </div>
        </form>
      )}

      {/* Vibrant Data Table Card */}
      <div className="bg-white border border-slate-200/80 rounded-2xl overflow-hidden shadow-sm">
        <div className="h-1.5 w-full bg-gradient-to-r from-violet-500 via-indigo-500 via-sky-500 to-emerald-500" />
        <div className="px-5 py-3 sm:px-6 flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 bg-slate-50/60">
          <div className="flex items-center gap-2 text-xs text-slate-600">
            <span className="font-bold text-slate-900">Daftar Rombongan Belajar</span>
            <span aria-hidden="true">·</span>
            <span className="tabular-nums">
              Menampilkan {filteredClasses.length} dari {classes.length} kelas
            </span>
          </div>
          {gradeFilter !== 'ALL' && (
            <button
              type="button"
              onClick={() => setGradeFilter('ALL')}
              className="text-xs font-semibold text-indigo-700 hover:text-indigo-900 cursor-pointer whitespace-nowrap"
            >
              Reset Filter
            </button>
          )}
        </div>

        <div className="overflow-x-auto">
          <table className="w-full text-sm">
            <thead>
              <tr className="bg-gradient-to-r from-violet-600 via-indigo-600 to-sky-600 text-left text-xs font-semibold text-white">
                <th className="py-3.5 px-6 whitespace-nowrap">Nama Kelas</th>
                <th className="py-3.5 px-4 whitespace-nowrap">Tingkat</th>
                <th className="py-3.5 px-4 whitespace-nowrap">Tahun Ajaran</th>
                <th className="py-3.5 px-4 text-right whitespace-nowrap">Okupansi Siswa</th>
                <th className="py-3.5 px-6 text-right whitespace-nowrap">Aksi</th>
              </tr>
            </thead>
            <tbody className="divide-y divide-slate-100">
              {filteredClasses.map((cls) => {
                const count = students.filter(
                  (s) => s.classId === cls.id && s.status === 'Aktif'
                ).length;
                const safeCap = Math.max(1, cls.capacity);
                const fillPct = Math.min(100, Math.round((count / safeCap) * 100));
                const barGradient =
                  fillPct >= 95
                    ? 'from-rose-500 to-pink-500'
                    : fillPct >= 75
                      ? 'from-amber-500 to-orange-500'
                      : 'from-emerald-500 to-teal-500';
                const pctTextColor =
                  fillPct >= 95
                    ? 'text-rose-700'
                    : fillPct >= 75
                      ? 'text-amber-700'
                      : 'text-emerald-700';
                const theme = getGradeVisualTheme(cls.gradeLevel);
                const shortCode = getClassShortCode(cls.name);
                return (
                  <tr
                    key={cls.id}
                    className="even:bg-slate-50/45 hover:bg-indigo-50/50 transition-colors"
                  >
                    <td className="py-3.5 px-6 whitespace-nowrap">
                      <div className="flex items-center gap-3">
                        <div
                          className={`w-10 h-10 rounded-xl bg-gradient-to-br ${theme.badgeGrad} text-white text-[11px] font-extrabold flex items-center justify-center shadow-xs shrink-0 tracking-tight`}
                        >
                          {shortCode}
                        </div>
                        <div className="font-bold text-slate-900">{cls.name}</div>
                      </div>
                    </td>
                    <td className={`py-3.5 px-4 font-bold whitespace-nowrap ${theme.gradeText}`}>
                      {cls.gradeLevel}
                    </td>
                    <td className="py-3.5 px-4 font-mono tabular-nums text-xs text-slate-600 whitespace-nowrap">
                      {cls.academicYear}
                    </td>
                    <td className="py-3.5 px-4 text-right font-mono tabular-nums text-slate-900 whitespace-nowrap">
                      <div className="inline-flex flex-col items-end gap-1">
                        <div className="flex items-center gap-2 text-xs">
                          <span className={`font-bold ${pctTextColor}`}>{fillPct}%</span>
                          <span className="font-semibold text-slate-800">
                            {count} / {cls.capacity}
                          </span>
                        </div>
                        <span className="w-24 h-1.5 bg-slate-100 rounded-full overflow-hidden">
                          <span
                            className={`block h-full bg-gradient-to-r ${barGradient} rounded-full transition-all duration-300`}
                            style={{ width: `${fillPct}%` }}
                          />
                        </span>
                      </div>
                    </td>
                    <td className="py-3.5 px-6 text-right whitespace-nowrap">
                      <div className="inline-flex items-center justify-end gap-1.5">
                        {isReadOnly ? (
                          <>
                            <button
                              type="button"
                              disabled
                              title={lockTooltip}
                              className="inline-flex items-center gap-1 px-3 py-1.5 text-xs font-semibold text-slate-400 bg-slate-100 border border-slate-200 rounded-lg cursor-not-allowed opacity-75 whitespace-nowrap"
                            >
                              <Lock className="w-3.5 h-3.5" />
                              Siswa
                            </button>
                            <button
                              type="button"
                              disabled
                              title={lockTooltip}
                              className="p-2 text-slate-400 bg-slate-100 border border-slate-200 rounded-lg cursor-not-allowed opacity-75"
                            >
                              <Lock className="w-4 h-4" />
                            </button>
                            <button
                              type="button"
                              disabled
                              title={lockTooltip}
                              className="p-2 text-slate-400 bg-slate-100 border border-slate-200 rounded-lg cursor-not-allowed opacity-75"
                            >
                              <Lock className="w-4 h-4" />
                            </button>
                          </>
                        ) : (
                          <>
                            <button
                              type="button"
                              onClick={() => onSelectClassForStudents(cls.id)}
                              title="Lihat Siswa"
                              className="inline-flex items-center gap-1 px-3 py-1.5 text-xs font-semibold text-indigo-700 bg-indigo-50 hover:bg-indigo-100 rounded-lg transition-colors cursor-pointer whitespace-nowrap"
                            >
                              <Users className="w-3.5 h-3.5" />
                              Siswa
                            </button>
                            <button
                              type="button"
                              onClick={() => openEdit(cls)}
                              title="Edit Kelas"
                              className="p-2 text-violet-700 hover:text-violet-900 bg-violet-50/70 hover:bg-violet-100 rounded-lg transition-colors cursor-pointer"
                            >
                              <Edit3 className="w-4 h-4" />
                            </button>
                            {isAdmin && (
                              <button
                                type="button"
                                onClick={() => handleDelete(cls)}
                                title="Hapus Kelas"
                                className="p-2 text-rose-600 hover:text-rose-800 bg-rose-50/70 hover:bg-rose-100 rounded-lg transition-colors cursor-pointer"
                              >
                                <Trash2 className="w-4 h-4" />
                              </button>
                            )}
                          </>
                        )}
                      </div>
                    </td>
                  </tr>
                );
              })}
              {filteredClasses.length === 0 && (
                <tr>
                  <td colSpan={5} className="py-14 px-6 text-center">
                    <div className="flex flex-col items-center justify-center max-w-sm mx-auto gap-3">
                      <div className="w-12 h-12 rounded-2xl bg-gradient-to-br from-violet-100 to-sky-100 text-indigo-700 flex items-center justify-center">
                        <School className="w-6 h-6" />
                      </div>
                      <div>
                        <div className="text-sm font-bold text-slate-800">
                          Data kelas tidak ditemukan
                        </div>
                        <p className="text-xs text-slate-500 mt-1">
                          {classes.length === 0
                            ? 'Tambahkan rombongan belajar pertama atau impor dari file Excel untuk memulai.'
                            : 'Pilih tingkat kelas lainnya untuk menampilkan data.'}
                        </p>
                      </div>
                      {classes.length === 0 ? (
                        isReadOnly ? (
                          <button
                            type="button"
                            disabled
                            title={lockTooltip}
                            className="inline-flex items-center gap-1.5 px-4 py-2 text-xs font-bold text-slate-400 bg-slate-100 border border-slate-200 rounded-xl cursor-not-allowed opacity-75 whitespace-nowrap"
                          >
                            <Lock className="w-4 h-4" />
                            Tambah Kelas Pertama
                          </button>
                        ) : (
                          <button
                            type="button"
                            onClick={openAdd}
                            className="inline-flex items-center gap-1.5 px-4 py-2 text-xs font-bold text-white bg-gradient-to-r from-violet-600 to-sky-500 hover:from-violet-700 hover:to-sky-600 rounded-xl shadow-xs cursor-pointer whitespace-nowrap"
                          >
                            <Plus className="w-4 h-4" />
                            Tambah Kelas Pertama
                          </button>
                        )
                      ) : (
                        gradeFilter !== 'ALL' && (
                          <button
                            type="button"
                            onClick={() => setGradeFilter('ALL')}
                            className="px-4 py-2 text-xs font-semibold text-indigo-800 bg-indigo-50 hover:bg-indigo-100 rounded-xl cursor-pointer whitespace-nowrap"
                          >
                            Tampilkan Semua Kelas
                          </button>
                        )
                      )}
                    </div>
                  </td>
                </tr>
              )}
            </tbody>
          </table>
        </div>
      </div>

      <PromotePullModal
        open={showPromoteModal && !isReadOnly}
        onClose={() => setShowPromoteModal(false)}
        academicYears={academicYears}
        activeAcademicYearId={activeAcademicYearId}
        activeAcademicYear={activeAcademicYear}
        currentClassCount={classes.length}
        currentStudentCount={students.length}
        onSuccess={(message) => {
          setNoticeTone('success');
          setNotice(message);
        }}
        onRefresh={onRefresh}
      />

      <ConfirmDeleteModal
        open={Boolean(deleteTarget) && !isReadOnly}
        title="Hapus Data Kelas"
        itemName={deleteTarget ? `${deleteTarget.name} (${deleteTarget.gradeLevel})` : undefined}
        message="Apakah Anda yakin ingin menghapus data kelas ini? Data siswa yang terkait mungkin terpengaruh."
        loading={deletingSingle}
        onCancel={() => {
          if (!deletingSingle) setDeleteTarget(null);
        }}
        onConfirm={confirmDeleteSingle}
      />
    </div>
  );
}
