import {
  Award,
  CheckCircle2,
  DatabaseZap,
  Download,
  Edit3,
  FileSpreadsheet,
  GraduationCap,
  Lock,
  Phone,
  Plus,
  Search,
  Sparkles,
  Trash2,
  UserCheck,
  Users,
  X,
} from 'lucide-react';
import { useMemo, useState } from 'react';
import * as XLSX from 'xlsx';
import { api } from '../api.ts';
import type { AcademicYearPeriod, ClassRoom, Student, UserRole } from '../types.ts';
import { PromotePullModal } from './PromotePullModal.tsx';
import { ConfirmDeleteModal } from './ConfirmDeleteModal.tsx';

interface StudentsViewProps {
  classes: ClassRoom[];
  students: Student[];
  academicYears?: AcademicYearPeriod[];
  activeAcademicYearId?: string;
  activeAcademicYear?: string;
  initialClassFilter?: string;
  lockSelection?: boolean;
  role?: UserRole;
  isAdmin?: boolean;
  isReadOnlyRole?: boolean;
  onRefresh: () => Promise<void>;
}

export function StudentsView({
  classes,
  students,
  academicYears = [],
  activeAcademicYearId,
  activeAcademicYear = '2026/2027',
  initialClassFilter = 'ALL',
  lockSelection = false,
  role = 'guru',
  isAdmin = false,
  isReadOnlyRole = false,
  onRefresh,
}: StudentsViewProps) {
  const isReadOnly = Boolean(isReadOnlyRole || role === 'siswa');
  const lockTooltip = 'Terkunci · Akun Siswa & Sekretaris hanya dapat melihat data';
  const lockedClassObj = useMemo(
    () =>
      initialClassFilter !== 'ALL'
        ? classes.find((c) => c.id === initialClassFilter)
        : undefined,
    [classes, initialClassFilter]
  );
  const lockClassSelection = Boolean(lockSelection && lockedClassObj);

  const initialGrade =
    initialClassFilter !== 'ALL'
      ? classes.find((c) => c.id === initialClassFilter)?.gradeLevel?.trim() || ''
      : classes[0]?.gradeLevel?.trim() || '';
  const [gradeFilter, setGradeFilter] = useState<string>(initialGrade);
  const [classFilter, setClassFilter] = useState(initialClassFilter);
  const [search, setSearch] = useState('');
  const [showForm, setShowForm] = useState(false);
  const [editingId, setEditingId] = useState<string | null>(null);

  const [nis, setNis] = useState('');
  const [nisn, setNisn] = useState('');
  const [name, setName] = useState('');
  const [classId, setClassId] = useState(classes[0]?.id || '');
  const [gender, setGender] = useState<'L' | 'P'>('L');
  const [parentPhone, setParentPhone] = useState('');
  const [status, setStatus] = useState<'Aktif' | 'Pindah' | 'Lulus'>('Aktif');
  const [saving, setSaving] = useState(false);
  const [error, setError] = useState('');
  const [importing, setImporting] = useState(false);
  const [importNotice, setImportNotice] = useState('');
  const [importTone, setImportTone] = useState<'success' | 'warning'>('success');
  const [confirmDeleteAll, setConfirmDeleteAll] = useState(false);
  const [deletingAll, setDeletingAll] = useState(false);
  const [showPromoteModal, setShowPromoteModal] = useState(false);

  function openAdd() {
    if (isReadOnly) return;
    setEditingId(null);
    setNis('');
    setNisn('');
    setName('');
    setClassId(
      lockClassSelection && lockedClassObj
        ? lockedClassObj.id
        : classFilter !== 'ALL'
        ? classFilter
        : classes[0]?.id || ''
    );
    setGender('L');
    setParentPhone('');
    setStatus('Aktif');
    setError('');
    setShowForm(true);
  }

  function openEdit(stu: Student) {
    if (isReadOnly) return;
    setEditingId(stu.id);
    setNis(stu.nis);
    setNisn(stu.nisn || '');
    setName(stu.name);
    setClassId(lockClassSelection && lockedClassObj ? lockedClassObj.id : stu.classId);
    setGender(stu.gender);
    setParentPhone(stu.parentPhone);
    setStatus(stu.status);
    setError('');
    setShowForm(true);
  }

  async function handleSubmit(e: React.FormEvent) {
    e.preventDefault();
    if (isReadOnly) return;
    setError('');
    setSaving(true);
    try {
      const effectiveFormClassId =
        lockClassSelection && lockedClassObj ? lockedClassObj.id : classId;
      const payload = {
        nis,
        nisn,
        name,
        classId: effectiveFormClassId,
        gender,
        parentPhone,
        status,
      };
      if (editingId) {
        await api.updateStudent(editingId, payload);
      } else {
        await api.createStudent(payload);
      }
      await onRefresh();
      setShowForm(false);
    } catch (err) {
      setError(err instanceof Error ? err.message : 'Gagal menyimpan data siswa.');
    } finally {
      setSaving(false);
    }
  }

  const [deleteTarget, setDeleteTarget] = useState<Student | null>(null);
  const [deletingSingle, setDeletingSingle] = useState(false);

  function handleDelete(stu: Student) {
    if (isReadOnly) return;
    setDeleteTarget(stu);
  }

  async function confirmDeleteSingle() {
    if (isReadOnly || !deleteTarget) return;
    setDeletingSingle(true);
    try {
      await api.deleteStudent(deleteTarget.id);
      setDeleteTarget(null);
      await onRefresh();
      setImportTone('success');
      setImportNotice(`Data siswa "${deleteTarget.name}" berhasil dihapus.`);
    } finally {
      setDeletingSingle(false);
    }
  }

  async function handleDeleteAll() {
    if (isReadOnly) return;
    setDeletingAll(true);
    try {
      const res = await api.deleteAllStudents();
      await onRefresh();
      setConfirmDeleteAll(false);
      setShowForm(false);
      setImportTone('success');
      setImportNotice(`Berhasil menghapus semua data siswa (${res.deletedCount} siswa).`);
    } catch (err) {
      setImportTone('warning');
      setImportNotice(
        err instanceof Error ? err.message : 'Gagal menghapus semua data siswa.'
      );
    } finally {
      setDeletingAll(false);
    }
  }

  function handleDownloadTemplate() {
    if (isReadOnly) return;
    const defaultClassName =
      (classFilter !== 'ALL'
        ? classes.find((c) => c.id === classFilter)?.name
        : classes[0]?.name) || 'X-A Merdeka';
    const sampleRows = [
      {
        NIS: '20261051',
        NISN: '0081234561',
        'Nama Lengkap Siswa': 'Ahmad Pratama',
        Kelas: defaultClassName,
        'L/P': 'L',
        'No. Telepon Orang Tua / Wali': '0812-3344-5566',
        Status: 'Aktif',
      },
      {
        NIS: '20261052',
        NISN: '0081234562',
        'Nama Lengkap Siswa': 'Nadia Putri Lestari',
        Kelas: defaultClassName,
        'L/P': 'P',
        'No. Telepon Orang Tua / Wali': '0813-7788-9900',
        Status: 'Aktif',
      },
    ];
    const ws = XLSX.utils.json_to_sheet(sampleRows);
    ws['!cols'] = [
      { wch: 14 },
      { wch: 16 },
      { wch: 28 },
      { wch: 18 },
      { wch: 8 },
      { wch: 28 },
      { wch: 12 },
    ];
    const wb = XLSX.utils.book_new();
    XLSX.utils.book_append_sheet(wb, ws, 'Template Data Siswa');
    XLSX.writeFile(wb, 'template-data-siswa.xlsx');
  }

  async function handleImportExcel(e: React.ChangeEvent<HTMLInputElement>) {
    if (isReadOnly) {
      e.target.value = '';
      return;
    }
    const file = e.target.files?.[0];
    e.target.value = '';
    if (!file) return;

    if (classes.length === 0) {
      setImportTone('warning');
      setImportNotice('Buat data kelas terlebih dahulu sebelum mengimpor siswa.');
      return;
    }

    const ext = file.name.split('.').pop()?.toLowerCase() || '';
    if (!['xlsx', 'xls', 'csv'].includes(ext)) {
      setImportTone('warning');
      setImportNotice('Format file harus berupa Excel (.xlsx, .xls) atau CSV (.csv).');
      return;
    }

    if (file.size > 5 * 1024 * 1024) {
      setImportTone('warning');
      setImportNotice('Ukuran file maksimal 5 MB.');
      return;
    }

    setImporting(true);
    setImportNotice('');
    try {
      const buffer = await file.arrayBuffer();
      const workbook = XLSX.read(buffer, { type: 'array' });
      const firstSheet = workbook.SheetNames[0];
      if (!firstSheet) {
        setImportTone('warning');
        setImportNotice('File Excel tidak memiliki lembar kerja (sheet).');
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
      let colNis = -1;
      let colNisn = -1;
      let colName = -1;
      let colClass = -1;
      let colGender = -1;
      let colPhone = -1;
      let colStatus = -1;

      const scanLimit = Math.min(rows.length, 15);
      for (let i = 0; i < scanLimit; i++) {
        const row = rows[i];
        if (!Array.isArray(row)) continue;
        const headers = row.map(norm);

        const nisIdx = headers.findIndex(
          (h) =>
            h === 'nis' ||
            h === 'no induk' ||
            h === 'no. induk' ||
            h === 'nis / nisn' ||
            h === 'nis/nisn'
        );
        const nisnIdx = headers.findIndex((h) => h === 'nisn');
        const resolvedNisIdx = nisIdx !== -1 ? nisIdx : nisnIdx;
        const nameIdx = headers.findIndex(
          (h) =>
            h === 'nama' ||
            h === 'nama siswa' ||
            h === 'nama lengkap' ||
            h === 'nama lengkap siswa' ||
            h === 'nama peserta didik'
        );

        if (resolvedNisIdx !== -1 && nameIdx !== -1) {
          headerIdx = i;
          colNis = resolvedNisIdx;
          colNisn = nisnIdx !== resolvedNisIdx ? nisnIdx : -1;
          colName = nameIdx;
          colClass = headers.findIndex(
            (h) => h === 'kelas' || h === 'nama kelas' || h === 'rombel'
          );
          colGender = headers.findIndex(
            (h) =>
              h === 'l/p' ||
              h === 'jk' ||
              h === 'jenis kelamin' ||
              h === 'gender' ||
              h === 'kelamin'
          );
          colPhone = headers.findIndex(
            (h) =>
              h === 'no. telepon orang tua / wali' ||
              h === 'kontak wali' ||
              h === 'kontak' ||
              h === 'no. telepon' ||
              h === 'no telepon' ||
              h === 'telepon' ||
              h === 'no hp' ||
              h === 'hp' ||
              h === 'wa'
          );
          colStatus = headers.findIndex((h) => h === 'status');
          break;
        }
      }

      if (headerIdx === -1 || colNis === -1 || colName === -1) {
        setImportTone('warning');
        setImportNotice(
          'Header kolom tidak dikenali. Pastikan file Excel memiliki kolom "NIS", "NISN" (opsional), dan "Nama Lengkap Siswa" (atau "Nama Siswa"). Gunakan Template Excel sebagai acuan.'
        );
        return;
      }

      const classByName = new Map<string, ClassRoom>();
      for (const cls of classes) {
        classByName.set(cls.name.trim().toLowerCase().replace(/\s+/g, ' '), cls);
      }
      const fallbackClassId =
        classFilter !== 'ALL' ? classFilter : classes[0]?.id || '';

      const records: Array<Omit<Student, 'id'>> = [];
      let skippedCount = 0;

      for (let i = headerIdx + 1; i < rows.length; i++) {
        const row = rows[i];
        if (!Array.isArray(row)) continue;

        const rawNis = String(row[colNis] ?? '').trim();
        const rawNisn = colNisn !== -1 ? String(row[colNisn] ?? '').trim() : '';
        const rawName = String(row[colName] ?? '').trim();
        if (!rawNis && !rawName) continue;
        if (!rawNis || !rawName) {
          skippedCount += 1;
          continue;
        }

        const rawClass = colClass !== -1 ? norm(row[colClass]) : '';
        let resolvedClassId = fallbackClassId;
        if (rawClass) {
          const matchedCls = classByName.get(rawClass);
          if (!matchedCls) {
            skippedCount += 1;
            continue;
          }
          resolvedClassId = matchedCls.id;
        }
        if (!resolvedClassId) {
          skippedCount += 1;
          continue;
        }

        const rawGender = colGender !== -1 ? norm(row[colGender]) : '';
        const parsedGender: 'L' | 'P' =
          rawGender === 'p' || rawGender.startsWith('perempuan') || rawGender === 'wanita'
            ? 'P'
            : 'L';

        const rawPhone = colPhone !== -1 ? String(row[colPhone] ?? '').trim() : '';
        const rawStatus = colStatus !== -1 ? norm(row[colStatus]) : '';
        const parsedStatus: 'Aktif' | 'Pindah' | 'Lulus' =
          rawStatus === 'pindah'
            ? 'Pindah'
            : rawStatus === 'lulus'
            ? 'Lulus'
            : 'Aktif';

        records.push({
          nis: rawNis,
          ...(colNisn !== -1 ? { nisn: rawNisn } : {}),
          name: rawName,
          classId: resolvedClassId,
          gender: parsedGender,
          parentPhone: rawPhone || '-',
          status: parsedStatus,
        });
      }

      if (records.length === 0) {
        setImportTone('warning');
        setImportNotice(
          `Tidak ditemukan baris data siswa yang valid pada file "${file.name}"${
            skippedCount > 0
              ? ` (${skippedCount} baris dilewati — periksa NIS, Nama, dan nama Kelas)`
              : ''
          }.`
        );
        return;
      }

      const result = await api.importStudentsBulk(records);
      await onRefresh();
      setImportTone('success');
      setImportNotice(
        `Berhasil mengimpor ${result.total} data siswa (${result.createdCount} baru, ${result.updatedCount} diperbarui${
          skippedCount > 0 ? `, ${skippedCount} baris dilewati karena kelas/NIS tidak sesuai` : ''
        }).`
      );
    } catch (err) {
      setImportTone('warning');
      setImportNotice(
        err instanceof Error
          ? err.message
          : 'Gagal membaca file Excel. Pastikan format file .xlsx, .xls, atau .csv valid.'
      );
    } finally {
      setImporting(false);
    }
  }

  const gradeLevelOptions = useMemo(() => {
    const levels = Array.from(
      new Set(classes.map((c) => c.gradeLevel?.trim() || 'Lainnya'))
    );
    const rank = (lvl: string): number => {
      const upper = lvl.toUpperCase();
      const romanMatch = upper.match(/\b(XII|XI|X|IX|VIII|VII|VI|V|IV|III|II|I)\b/);
      if (romanMatch) {
        const map: Record<string, number> = {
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
        return map[romanMatch[1]] ?? 99;
      }
      const numMatch = upper.match(/\d+/);
      if (numMatch) return Number(numMatch[0]);
      return 999;
    };
    return levels.sort((a, b) => rank(a) - rank(b) || a.localeCompare(b, 'id'));
  }, [classes]);

  const effectiveGradeFilter = lockClassSelection && lockedClassObj
    ? lockedClassObj.gradeLevel?.trim() || 'Lainnya'
    : gradeLevelOptions.includes(gradeFilter)
    ? gradeFilter
    : gradeLevelOptions[0] || '';

  const classesInSelectedGrade = useMemo(() => {
    if (!effectiveGradeFilter) return classes;
    return classes.filter(
      (c) => (c.gradeLevel?.trim() || 'Lainnya') === effectiveGradeFilter
    );
  }, [classes, effectiveGradeFilter]);

  const effectiveClassFilter =
    classFilter === 'ALL' || classesInSelectedGrade.some((c) => c.id === classFilter)
      ? classFilter
      : 'ALL';

  const gradeClassIdSet = useMemo(
    () => new Set(classesInSelectedGrade.map((c) => c.id)),
    [classesInSelectedGrade]
  );

  const studentCountInSelectedGrade = useMemo(
    () => students.filter((s) => gradeClassIdSet.has(s.classId)).length,
    [students, gradeClassIdSet]
  );

  const filtered = students.filter((s) => {
    const matchClass =
      effectiveClassFilter !== 'ALL'
        ? s.classId === effectiveClassFilter
        : effectiveGradeFilter === 'ALL' || gradeClassIdSet.has(s.classId);
    const q = search.trim().toLowerCase();
    const matchSearch =
      !q ||
      s.name.toLowerCase().includes(q) ||
      s.nis.toLowerCase().includes(q) ||
      (s.nisn || '').toLowerCase().includes(q);
    return matchClass && matchSearch;
  });

  const totalStudents = students.length;
  const activeStudents = useMemo(
    () => students.filter((s) => s.status === 'Aktif').length,
    [students]
  );
  const maleStudents = useMemo(
    () => students.filter((s) => s.gender === 'L').length,
    [students]
  );
  const femaleStudents = useMemo(
    () => students.filter((s) => s.gender === 'P').length,
    [students]
  );
  const activePct = totalStudents > 0 ? Math.round((activeStudents / totalStudents) * 100) : 0;

  const getStudentInitials = (fullName: string) => {
    const parts = fullName.trim().split(/\s+/).filter(Boolean);
    if (parts.length === 0) return 'S';
    if (parts.length === 1) return parts[0].slice(0, 2).toUpperCase();
    return (parts[0][0] + parts[parts.length - 1][0]).toUpperCase();
  };

  const getStudentAvatarGrad = (seed: string, stuGender: 'L' | 'P') => {
    const maleGrads = [
      'from-blue-500 to-indigo-600',
      'from-cyan-500 to-teal-600',
      'from-sky-500 to-blue-600',
      'from-emerald-500 to-teal-600',
    ];
    const femaleGrads = [
      'from-rose-500 to-pink-600',
      'from-fuchsia-500 to-purple-600',
      'from-amber-500 to-rose-500',
      'from-violet-500 to-fuchsia-600',
    ];
    const list = stuGender === 'P' ? femaleGrads : maleGrads;
    let hash = 0;
    for (let i = 0; i < seed.length; i += 1) {
      hash = (hash * 31 + seed.charCodeAt(i)) >>> 0;
    }
    return list[hash % list.length];
  };

  return (
    <div className="space-y-4">
      {/* Vibrant Animated Emerald-Teal-Cyan Hero Header */}
      <div className="relative overflow-hidden rounded-2xl bg-gradient-to-br from-emerald-600 via-teal-600 to-cyan-600 cbt-animated-gradient text-white shadow-lg shadow-teal-900/15 cbt-fade-up">
        <div
          className="pointer-events-none absolute -top-12 -right-12 w-56 h-56 rounded-full bg-amber-300/25 blur-3xl cbt-float-orb"
          aria-hidden="true"
        />
        <div
          className="pointer-events-none absolute -bottom-14 -left-10 w-52 h-52 rounded-full bg-sky-300/25 blur-3xl cbt-float-orb-reverse"
          aria-hidden="true"
        />
        <div
          className="pointer-events-none absolute inset-0 bg-gradient-to-r from-transparent via-white/10 to-transparent cbt-shimmer-sweep"
          aria-hidden="true"
        />

        <div className="relative p-5 sm:px-6 sm:py-5 flex flex-col gap-4">
          {/* Top: Judul & Keterangan */}
          <div className="flex flex-col md:flex-row md:items-center md:justify-between gap-3">
            <div className="flex items-start gap-3.5">
              <div className="w-11 h-11 rounded-xl bg-white/15 backdrop-blur-md border border-white/25 flex items-center justify-center shrink-0 shadow-sm">
                <GraduationCap className="w-6 h-6 text-amber-200" />
              </div>
              <div>
                <div className="flex flex-wrap items-center gap-2">
                  <h2 className="text-xl sm:text-2xl font-extrabold tracking-tight text-white">
                    Data Siswa
                  </h2>
                  <span className="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-white/15 border border-white/25 text-[11px] font-semibold text-amber-100">
                    <Sparkles className="w-3 h-3 text-amber-200" />
                    TA {activeAcademicYear}
                  </span>
                </div>
                <p className="text-xs sm:text-sm text-emerald-50/90 mt-1">
                  Direktori induk peserta didik per tingkat kelas lengkap dengan NIS, NISN, status akademik, dan kontak wali murid.
                </p>
              </div>
            </div>

            <div className="flex flex-wrap items-center gap-4 text-xs text-white/90 shrink-0">
              <div className="flex items-center gap-1.5">
                <Users className="w-4 h-4 text-amber-200" />
                <span className="font-mono tabular-nums font-bold text-white">{totalStudents}</span>
                <span className="text-emerald-100">Siswa</span>
              </div>
              <div className="h-3.5 w-px bg-white/25" />
              <div className="flex items-center gap-1.5">
                <UserCheck className="w-4 h-4 text-cyan-200" />
                <span className="font-mono tabular-nums font-bold text-white">{classes.length}</span>
                <span className="text-emerald-100">Rombel</span>
              </div>
            </div>
          </div>

          {/* Bottom: Summary & Tombol Fungsi di Bawah */}
          <div className="border-t border-white/20 pt-3.5 flex flex-wrap items-center justify-between gap-2.5">
            <div className="text-xs font-mono tabular-nums font-medium text-emerald-50/95">
              Menampilkan <span className="font-bold text-white">{filtered.length}</span> dari{' '}
              <span className="font-bold text-white">{totalStudents}</span> siswa terdaftar
            </div>

            <div className="flex flex-wrap items-center gap-2">
              {isReadOnly ? (
                <>
                  <button
                    type="button"
                    disabled
                    title={lockTooltip}
                    className="inline-flex items-center gap-1.5 px-3 py-2 text-xs font-semibold text-white/60 bg-white/10 border border-white/15 rounded-xl whitespace-nowrap shrink-0 cursor-not-allowed opacity-75"
                  >
                    <Lock className="w-3.5 h-3.5" />
                    Template Excel
                  </button>
                  <button
                    type="button"
                    disabled
                    title={lockTooltip}
                    className="inline-flex items-center gap-1.5 px-3.5 py-2 text-xs font-semibold text-white/60 bg-white/10 border border-white/15 rounded-xl whitespace-nowrap shrink-0 cursor-not-allowed opacity-75"
                  >
                    <Lock className="w-4 h-4" />
                    Impor Excel
                  </button>
                  {!lockClassSelection && academicYears.length > 0 && (
                    <button
                      type="button"
                      disabled
                      title={lockTooltip}
                      className="inline-flex items-center gap-1.5 px-3.5 py-2 text-xs font-semibold text-white/60 bg-white/10 border border-white/15 rounded-xl whitespace-nowrap shrink-0 cursor-not-allowed opacity-75"
                    >
                      <Lock className="w-3.5 h-3.5" />
                      Tarik Data
                    </button>
                  )}
                  <button
                    type="button"
                    disabled
                    title={lockTooltip}
                    className="inline-flex items-center gap-1.5 px-4 py-2 text-xs font-bold text-white/60 bg-white/10 border border-white/15 rounded-xl whitespace-nowrap shrink-0 cursor-not-allowed opacity-75"
                  >
                    <Lock className="w-4 h-4" />
                    Tambah Siswa
                  </button>
                  <button
                    type="button"
                    disabled
                    title={lockTooltip}
                    className="inline-flex items-center gap-1.5 px-3.5 py-2 text-xs font-semibold text-white/60 bg-white/10 border border-white/15 rounded-xl whitespace-nowrap shrink-0 cursor-not-allowed opacity-75"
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
                    className="inline-flex items-center gap-1.5 px-3 py-2 text-xs font-semibold text-white bg-white/15 hover:bg-white/25 border border-white/25 backdrop-blur-sm rounded-xl transition-all whitespace-nowrap shrink-0 cursor-pointer"
                  >
                    <Download className="w-3.5 h-3.5 text-amber-200" />
                    Template Excel
                  </button>
                  <label
                    className={`inline-flex items-center gap-1.5 px-3.5 py-2 text-xs font-semibold text-emerald-950 bg-emerald-100 hover:bg-white border border-emerald-200/80 rounded-xl shadow-xs transition-all whitespace-nowrap shrink-0 ${
                      importing || classes.length === 0
                        ? 'opacity-50 pointer-events-none'
                        : 'cursor-pointer'
                    }`}
                  >
                    <FileSpreadsheet className="w-4 h-4 text-emerald-700" />
                    <span>{importing ? 'Mengimpor...' : 'Impor Excel'}</span>
                    <input
                      type="file"
                      accept=".xlsx,.xls,.csv"
                      disabled={importing || classes.length === 0}
                      onChange={handleImportExcel}
                      className="hidden"
                    />
                  </label>
                  {!lockClassSelection && academicYears.length > 0 && (
                    <button
                      type="button"
                      onClick={() => setShowPromoteModal(true)}
                      className="inline-flex items-center gap-1.5 px-3.5 py-2 text-xs font-semibold text-amber-950 bg-amber-100 hover:bg-white border border-amber-200 rounded-xl shadow-xs transition-all whitespace-nowrap shrink-0 cursor-pointer"
                    >
                      <DatabaseZap className="w-3.5 h-3.5 text-amber-700" />
                      Tarik Data
                    </button>
                  )}
                  <button
                    type="button"
                    onClick={openAdd}
                    disabled={classes.length === 0}
                    className="nav-cta-shimmer inline-flex items-center gap-1.5 px-4 py-2 text-xs font-bold text-white bg-gradient-to-r from-amber-500 via-orange-500 to-rose-500 hover:from-amber-400 hover:to-rose-500 disabled:opacity-50 rounded-xl shadow-md shadow-amber-900/25 transition-all whitespace-nowrap shrink-0 cursor-pointer"
                  >
                    <Plus className="w-4 h-4" />
                    Tambah Siswa
                  </button>
                  {isAdmin && (
                    <button
                      type="button"
                      onClick={() => setConfirmDeleteAll(true)}
                      disabled={students.length === 0 || deletingAll}
                      className="inline-flex items-center gap-1.5 px-3.5 py-2 text-xs font-semibold text-white bg-rose-500/85 hover:bg-rose-500 border border-rose-300/40 disabled:opacity-50 rounded-xl shadow-xs transition-all whitespace-nowrap shrink-0 cursor-pointer"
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

        <div className="h-1 w-full bg-gradient-to-r from-amber-400 via-rose-500 via-violet-500 to-sky-400" />
      </div>

      {isReadOnly && (
        <div className="bg-amber-50/90 border border-amber-200 rounded-2xl px-4 py-2.5 flex items-center gap-2.5 text-xs text-amber-900 shadow-2xs">
          <Lock className="w-4 h-4 text-amber-600 shrink-0" />
          <span>
            <strong>Mode Lihat Saja (Akun Siswa &amp; Sekretaris):</strong> Seluruh tombol fungsi pada menu Data Siswa dikunci. Anda hanya dapat melihat dan mencari daftar peserta didik.
          </span>
        </div>
      )}

      {/* Compact 4-Column KPI Strip */}
      <div className="grid grid-cols-2 xl:grid-cols-4 gap-2.5">
        <div className="bg-white border border-emerald-200/80 rounded-xl px-3.5 py-2.5 shadow-xs flex items-center justify-between gap-2.5 hover:border-emerald-300 transition-colors">
          <div className="min-w-0">
            <div className="text-[11px] font-semibold text-emerald-700 truncate">Total Siswa</div>
            <div className="text-xl font-extrabold text-slate-900 font-mono tabular-nums leading-tight mt-0.5">
              {totalStudents}
            </div>
            <div className="text-[11px] text-slate-500 truncate">Di {classes.length} kelas</div>
          </div>
          <div className="w-8 h-8 rounded-lg bg-gradient-to-br from-emerald-500 to-teal-600 text-white flex items-center justify-center shrink-0 shadow-xs">
            <Users className="w-4 h-4" />
          </div>
        </div>

        <div className="bg-white border border-cyan-200/80 rounded-xl px-3.5 py-2.5 shadow-xs flex flex-col justify-center gap-1.5 hover:border-cyan-300 transition-colors">
          <div className="flex items-center justify-between gap-2">
            <div className="min-w-0">
              <div className="text-[11px] font-semibold text-cyan-700 truncate">Siswa Aktif</div>
              <div className="flex items-baseline gap-1.5 mt-0.5">
                <span className="text-xl font-extrabold text-slate-900 font-mono tabular-nums leading-tight">
                  {activeStudents}
                </span>
                <span className="text-[11px] font-mono font-bold text-cyan-700">{activePct}%</span>
              </div>
            </div>
            <div className="w-8 h-8 rounded-lg bg-gradient-to-br from-cyan-500 to-sky-600 text-white flex items-center justify-center shrink-0 shadow-xs">
              <CheckCircle2 className="w-4 h-4" />
            </div>
          </div>
          <div className="h-1.5 w-full bg-cyan-100 rounded-md overflow-hidden">
            <div
              className="h-full bg-gradient-to-r from-emerald-500 to-cyan-500 transition-all duration-500"
              style={{ width: `${activePct}%` }}
            />
          </div>
        </div>

        <div className="bg-white border border-indigo-200/80 rounded-xl px-3.5 py-2.5 shadow-xs flex items-center justify-between gap-2.5 hover:border-indigo-300 transition-colors">
          <div className="min-w-0">
            <div className="text-[11px] font-semibold text-indigo-700 truncate">Laki-laki (L)</div>
            <div className="text-xl font-extrabold text-slate-900 font-mono tabular-nums leading-tight mt-0.5">
              {maleStudents}
            </div>
            <div className="text-[11px] text-slate-500 truncate">
              {totalStudents > 0 ? Math.round((maleStudents / totalStudents) * 100) : 0}% siswa
            </div>
          </div>
          <div className="w-8 h-8 rounded-lg bg-gradient-to-br from-indigo-500 to-blue-600 text-white flex items-center justify-center shrink-0 shadow-xs">
            <span className="text-xs font-extrabold">L</span>
          </div>
        </div>

        <div className="bg-white border border-rose-200/80 rounded-xl px-3.5 py-2.5 shadow-xs flex items-center justify-between gap-2.5 hover:border-rose-300 transition-colors">
          <div className="min-w-0">
            <div className="text-[11px] font-semibold text-rose-700 truncate">Perempuan (P)</div>
            <div className="text-xl font-extrabold text-slate-900 font-mono tabular-nums leading-tight mt-0.5">
              {femaleStudents}
            </div>
            <div className="text-[11px] text-slate-500 truncate">
              {totalStudents > 0 ? Math.round((femaleStudents / totalStudents) * 100) : 0}% siswi
            </div>
          </div>
          <div className="w-8 h-8 rounded-lg bg-gradient-to-br from-rose-500 to-pink-600 text-white flex items-center justify-center shrink-0 shadow-xs">
            <span className="text-xs font-extrabold">P</span>
          </div>
        </div>
      </div>

      {confirmDeleteAll && isAdmin && !isReadOnly && (
        <div className="bg-rose-50 border border-rose-200 rounded-2xl p-4 sm:px-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 shadow-xs">
          <div className="text-xs text-rose-900">
            <span className="font-bold">Konfirmasi Hapus Semua Data Siswa: </span>
            Seluruh {students.length} data siswa akan dihapus beserta catatan absensi, nilai, pelanggaran, dan rapor STS siswa terkait. Tindakan ini tidak dapat dibatalkan.
          </div>
          <div className="flex items-center gap-2 shrink-0">
            <button
              type="button"
              onClick={() => setConfirmDeleteAll(false)}
              disabled={deletingAll}
              className="px-3 py-1.5 text-xs font-semibold text-slate-700 bg-white hover:bg-slate-100 border border-slate-300 rounded-lg cursor-pointer"
            >
              Batal
            </button>
            <button
              type="button"
              onClick={() => void handleDeleteAll()}
              disabled={deletingAll}
              className="inline-flex items-center gap-1.5 px-3.5 py-1.5 text-xs font-semibold text-white bg-rose-600 hover:bg-rose-700 disabled:opacity-50 rounded-lg cursor-pointer"
            >
              <Trash2 className="w-3.5 h-3.5" />
              {deletingAll ? 'Menghapus...' : 'Ya, Hapus Semua'}
            </button>
          </div>
        </div>
      )}

      {importNotice && (
        <div
          className={`rounded-xl border px-4 py-3 text-xs flex items-center justify-between gap-3 ${
            importTone === 'success'
              ? 'bg-emerald-50 border-emerald-200 text-emerald-900'
              : 'bg-amber-50 border-amber-200 text-amber-900'
          }`}
        >
          <span className="font-medium">{importNotice}</span>
          <button
            type="button"
            onClick={() => setImportNotice('')}
            aria-label="Tutup pemberitahuan"
            className="p-1 hover:bg-black/5 rounded-md cursor-pointer shrink-0"
          >
            <X className="w-3.5 h-3.5" />
          </button>
        </div>
      )}

      {/* Filters Toolbar: Pilih Tingkat -> Pilih Kelas + Pencarian */}
      <div className="bg-white border border-teal-200/80 rounded-2xl overflow-hidden shadow-xs">
        <div className="h-1 w-full bg-gradient-to-r from-emerald-500 via-teal-500 to-cyan-500" />
        <div className="p-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 items-end">
          <div className="lg:col-span-4">
            <label
              htmlFor="students-grade-filter"
              className="block text-xs font-semibold text-teal-900 mb-1.5"
            >
              <span className="inline-flex items-center gap-1.5">
                <span>1. Pilih Tingkat Kelas</span>
                {lockClassSelection && (
                  <span className="inline-flex items-center gap-0.5 text-[10px] font-semibold text-amber-800 bg-amber-50 border border-amber-200 px-1.5 py-0.5 rounded-md">
                    <Lock className="w-2.5 h-2.5" />
                    Terkunci
                  </span>
                )}
              </span>
            </label>
            <select
              id="students-grade-filter"
              value={effectiveGradeFilter}
              disabled={lockClassSelection}
              onChange={(e) => {
                setGradeFilter(e.target.value);
                setClassFilter('ALL');
              }}
              className="w-full px-3 py-2 text-sm border border-teal-200 rounded-xl bg-teal-50/30 text-slate-800 font-medium disabled:bg-slate-100 disabled:text-slate-600 disabled:opacity-80 focus:outline-none focus:ring-2 focus:ring-teal-500 focus:bg-white transition-colors"
            >
              {gradeLevelOptions.map((lvl) => {
                const lvlClassIds = new Set(
                  classes
                    .filter((c) => (c.gradeLevel?.trim() || 'Lainnya') === lvl)
                    .map((c) => c.id)
                );
                const count = students.filter((s) => lvlClassIds.has(s.classId)).length;
                return (
                  <option key={lvl} value={lvl}>
                    {lvl} ({count} siswa)
                  </option>
                );
              })}
            </select>
          </div>

          <div className="lg:col-span-4">
            <label
              htmlFor="students-class-filter"
              className="block text-xs font-semibold text-teal-900 mb-1.5"
            >
              <span className="inline-flex items-center gap-1.5">
                <span>2. Pilih Kelas</span>
                {lockClassSelection && (
                  <span className="inline-flex items-center gap-0.5 text-[10px] font-semibold text-amber-800 bg-amber-50 border border-amber-200 px-1.5 py-0.5 rounded-md">
                    <Lock className="w-2.5 h-2.5" />
                    Terkunci
                  </span>
                )}
              </span>
            </label>
            <select
              id="students-class-filter"
              value={lockClassSelection && lockedClassObj ? lockedClassObj.id : effectiveClassFilter}
              disabled={lockClassSelection}
              onChange={(e) => setClassFilter(e.target.value)}
              className="w-full px-3 py-2 text-sm border border-teal-200 rounded-xl bg-teal-50/30 text-slate-800 font-medium disabled:bg-slate-100 disabled:text-slate-600 disabled:opacity-80 focus:outline-none focus:ring-2 focus:ring-teal-500 focus:bg-white transition-colors"
            >
              {!lockClassSelection && (
                <option value="ALL">
                  {effectiveGradeFilter === 'ALL'
                    ? `Semua Kelas (${students.length} siswa)`
                    : `Semua Kelas ${effectiveGradeFilter} (${studentCountInSelectedGrade} siswa)`}
                </option>
              )}
              {classesInSelectedGrade.map((cls) => {
                const count = students.filter((s) => s.classId === cls.id).length;
                return (
                  <option key={cls.id} value={cls.id}>
                    {cls.name} ({count} siswa)
                  </option>
                );
              })}
            </select>
          </div>

          <div className="sm:col-span-2 lg:col-span-4">
            <label
              htmlFor="students-search-input"
              className="block text-xs font-semibold text-teal-900 mb-1.5"
            >
              Cari Siswa (<span className="font-mono text-emerald-700">{filtered.length}</span> ditampilkan)
            </label>
            <div className="relative">
              <Search className="w-4 h-4 text-teal-600 absolute left-3 top-1/2 -translate-y-1/2" />
              <input
                id="students-search-input"
                type="text"
                value={search}
                onChange={(e) => setSearch(e.target.value)}
                placeholder="Cari nama, NIS, atau NISN siswa..."
                className="w-full pl-9 pr-8 py-2 text-sm border border-teal-200 rounded-xl bg-teal-50/20 focus:outline-none focus:ring-2 focus:ring-teal-500 focus:bg-white transition-colors"
              />
              {search && (
                <button
                  type="button"
                  onClick={() => setSearch('')}
                  aria-label="Hapus pencarian"
                  className="absolute right-2.5 top-1/2 -translate-y-1/2 p-0.5 text-slate-400 hover:text-slate-700 rounded-md cursor-pointer"
                >
                  <X className="w-3.5 h-3.5" />
                </button>
              )}
            </div>
          </div>
        </div>
      </div>

      {showForm && !isReadOnly && (
        <form
          onSubmit={handleSubmit}
          className="bg-white border border-teal-200/90 rounded-2xl overflow-hidden shadow-md shadow-teal-900/5 cbt-fade-up"
        >
          <div className="h-1.5 w-full bg-gradient-to-r from-emerald-500 via-teal-500 to-cyan-500" />
          <div className="p-5 sm:p-6 space-y-4">
            <div className="flex items-center justify-between border-b border-slate-100 pb-3">
              <div className="flex items-center gap-2.5">
                <div className="w-8 h-8 rounded-lg bg-gradient-to-br from-emerald-500 to-teal-600 text-white flex items-center justify-center shadow-xs">
                  {editingId ? <Edit3 className="w-4 h-4" /> : <Plus className="w-4 h-4" />}
                </div>
                <h3 className="text-base font-bold text-slate-900">
                  {editingId ? 'Ubah Data Siswa' : 'Tambah Siswa Baru'}
                </h3>
              </div>
              <button
                type="button"
                onClick={() => setShowForm(false)}
                className="inline-flex items-center gap-1 px-2.5 py-1 text-xs font-semibold text-slate-600 hover:text-slate-900 hover:bg-slate-100 rounded-lg transition-colors cursor-pointer"
              >
                <X className="w-3.5 h-3.5" />
                Tutup
              </button>
            </div>
            {error && (
              <div className="text-sm text-rose-700 bg-rose-50 border border-rose-200 rounded-xl px-4 py-2.5">
                {error}
              </div>
            )}
            <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-12 gap-4">
              <div className="lg:col-span-3">
                <label className="block text-xs font-semibold text-slate-700 mb-1.5">NIS</label>
                <input
                  type="text"
                  required
                  placeholder="20261099"
                  value={nis}
                  onChange={(e) => setNis(e.target.value)}
                  className="w-full px-3 py-2 text-sm border border-slate-300 rounded-xl font-mono focus:outline-none focus:ring-2 focus:ring-teal-500"
                />
              </div>
              <div className="lg:col-span-3">
                <label className="block text-xs font-semibold text-slate-700 mb-1.5">NISN</label>
                <input
                  type="text"
                  placeholder="0081234567"
                  value={nisn}
                  onChange={(e) => setNisn(e.target.value)}
                  className="w-full px-3 py-2 text-sm border border-slate-300 rounded-xl font-mono focus:outline-none focus:ring-2 focus:ring-teal-500"
                />
              </div>
              <div className="md:col-span-2 lg:col-span-6">
                <label className="block text-xs font-semibold text-slate-700 mb-1.5">
                  Nama Lengkap Siswa
                </label>
                <input
                  type="text"
                  required
                  placeholder="Nama lengkap sesuai absen"
                  value={name}
                  onChange={(e) => setName(e.target.value)}
                  className="w-full px-3 py-2 text-sm border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-teal-500"
                />
              </div>
              <div className="lg:col-span-3">
                <label className="block text-xs font-semibold text-slate-700 mb-1.5">
                  <span className="inline-flex items-center gap-1.5">
                    <span>Kelas</span>
                    {lockClassSelection && (
                      <span className="inline-flex items-center gap-0.5 text-[10px] font-semibold text-amber-800 bg-amber-50 border border-amber-200 px-1.5 py-0.5 rounded-md">
                        <Lock className="w-2.5 h-2.5" />
                        Terkunci
                      </span>
                    )}
                  </span>
                </label>
                <select
                  value={lockClassSelection && lockedClassObj ? lockedClassObj.id : classId}
                  disabled={lockClassSelection}
                  onChange={(e) => setClassId(e.target.value)}
                  className="w-full px-3 py-2 text-sm border border-slate-300 rounded-xl bg-white disabled:bg-slate-100 disabled:text-slate-600 disabled:opacity-80 disabled:cursor-not-allowed focus:outline-none focus:ring-2 focus:ring-teal-500"
                >
                  {lockClassSelection && lockedClassObj ? (
                    <option value={lockedClassObj.id}>{lockedClassObj.name}</option>
                  ) : (
                    classes.map((c) => (
                      <option key={c.id} value={c.id}>
                        {c.name}
                      </option>
                    ))
                  )}
                </select>
              </div>
              <div className="lg:col-span-3">
                <label className="block text-xs font-semibold text-slate-700 mb-1.5">
                  Jenis Kelamin
                </label>
                <select
                  value={gender}
                  onChange={(e) => setGender(e.target.value as 'L' | 'P')}
                  className="w-full px-3 py-2 text-sm border border-slate-300 rounded-xl bg-white focus:outline-none focus:ring-2 focus:ring-teal-500"
                >
                  <option value="L">Laki-laki (L)</option>
                  <option value="P">Perempuan (P)</option>
                </select>
              </div>
              <div className="lg:col-span-3">
                <label className="block text-xs font-semibold text-slate-700 mb-1.5">
                  No. Telepon Orang Tua / Wali
                </label>
                <input
                  type="text"
                  placeholder="0812-xxxx-xxxx"
                  value={parentPhone}
                  onChange={(e) => setParentPhone(e.target.value)}
                  className="w-full px-3 py-2 text-sm border border-slate-300 rounded-xl font-mono focus:outline-none focus:ring-2 focus:ring-teal-500"
                />
              </div>
              <div className="lg:col-span-3">
                <label className="block text-xs font-semibold text-slate-700 mb-1.5">Status</label>
                <select
                  value={status}
                  onChange={(e) => setStatus(e.target.value as 'Aktif' | 'Pindah' | 'Lulus')}
                  className="w-full px-3 py-2 text-sm border border-slate-300 rounded-xl bg-white focus:outline-none focus:ring-2 focus:ring-teal-500"
                >
                  <option value="Aktif">Aktif</option>
                  <option value="Pindah">Pindah</option>
                  <option value="Lulus">Lulus</option>
                </select>
              </div>
            </div>
            <div className="flex items-center justify-end gap-3 pt-2">
              <button
                type="button"
                onClick={() => setShowForm(false)}
                className="px-4 py-2 text-sm font-medium text-slate-700 bg-slate-100 hover:bg-slate-200 rounded-xl transition-colors cursor-pointer"
              >
                Batal
              </button>
              <button
                type="submit"
                disabled={saving}
                className="px-4 py-2 text-sm font-bold text-white bg-gradient-to-r from-emerald-600 via-teal-600 to-cyan-600 hover:from-emerald-700 hover:to-cyan-700 disabled:opacity-50 rounded-xl shadow-sm transition-all cursor-pointer"
              >
                {saving ? 'Menyimpan...' : editingId ? 'Simpan Perubahan' : 'Simpan Siswa'}
              </button>
            </div>
          </div>
        </form>
      )}

      {/* Students Table */}
      <div className="bg-white border border-teal-200/80 rounded-2xl overflow-hidden shadow-sm">
        <div className="h-1 w-full bg-gradient-to-r from-emerald-500 via-cyan-500 to-indigo-500" />
        <div className="px-5 py-3 bg-gradient-to-r from-emerald-50/70 via-white to-cyan-50/60 border-b border-teal-100 flex flex-wrap items-center justify-between gap-2">
          <div className="flex items-center gap-2 text-xs font-bold text-teal-950">
            <GraduationCap className="w-4 h-4 text-teal-600" />
            <span>Daftar Peserta Didik</span>
          </div>
          <div className="text-xs font-mono tabular-nums text-teal-800">
            Menampilkan <span className="font-bold">{filtered.length}</span> siswa
          </div>
        </div>

        <div className="overflow-x-auto">
          <table className="w-full text-sm">
            <thead>
              <tr className="bg-gradient-to-r from-emerald-600 via-teal-600 to-cyan-600 text-left text-xs font-bold text-white uppercase tracking-wider">
                <th className="py-3.5 px-5 w-14">No</th>
                <th className="py-3.5 px-4">NIS</th>
                <th className="py-3.5 px-4">NISN</th>
                <th className="py-3.5 px-4">Nama Siswa</th>
                <th className="py-3.5 px-4">Kelas</th>
                <th className="py-3.5 px-4">L/P</th>
                <th className="py-3.5 px-4">Kontak Wali</th>
                <th className="py-3.5 px-4">Status</th>
                <th className="py-3.5 px-5 text-right">Aksi</th>
              </tr>
            </thead>
            <tbody className="divide-y divide-slate-100">
              {filtered.map((stu, idx) => {
                const clsName =
                  classes.find((c) => c.id === stu.classId)?.name || '—';
                const initials = getStudentInitials(stu.name);
                const avatarGrad = getStudentAvatarGrad(stu.name + stu.nis, stu.gender);
                return (
                  <tr
                    key={stu.id}
                    className={`hover:bg-teal-50/55 transition-colors ${
                      idx % 2 === 1 ? 'bg-slate-50/45' : 'bg-white'
                    }`}
                  >
                    <td className="py-3 px-5 font-mono tabular-nums text-xs font-bold text-slate-400">
                      {idx + 1}
                    </td>
                    <td className="py-3 px-4 font-mono tabular-nums text-xs font-bold text-teal-800">
                      {stu.nis}
                    </td>
                    <td className="py-3 px-4 font-mono tabular-nums text-xs text-slate-600">
                      {stu.nisn || '—'}
                    </td>
                    <td className="py-3 px-4">
                      <div className="flex items-center gap-2.5">
                        <div
                          className={`w-8 h-8 rounded-lg bg-gradient-to-br ${avatarGrad} text-white text-xs font-extrabold flex items-center justify-center shrink-0 shadow-xs`}
                        >
                          {initials}
                        </div>
                        <span className="font-semibold text-slate-900">{stu.name}</span>
                      </div>
                    </td>
                    <td className="py-3 px-4">
                      <span className="inline-flex items-center px-2 py-0.5 rounded-lg bg-teal-50 border border-teal-200/80 text-xs font-semibold text-teal-800">
                        {clsName}
                      </span>
                    </td>
                    <td className="py-3 px-4">
                      <span
                        className={`inline-flex items-center justify-center w-6 h-6 rounded-md font-mono text-xs font-bold ${
                          stu.gender === 'P'
                            ? 'bg-rose-50 text-rose-700 border border-rose-200'
                            : 'bg-indigo-50 text-indigo-700 border border-indigo-200'
                        }`}
                      >
                        {stu.gender}
                      </span>
                    </td>
                    <td className="py-3 px-4 font-mono tabular-nums text-xs text-slate-600">
                      <span className="inline-flex items-center gap-1.5">
                        <Phone className="w-3.5 h-3.5 text-teal-500 shrink-0" />
                        <span>{stu.parentPhone}</span>
                      </span>
                    </td>
                    <td className="py-3 px-4">
                      <span
                        className={`inline-flex items-center gap-1 text-xs font-bold ${
                          stu.status === 'Aktif'
                            ? 'text-emerald-700'
                            : stu.status === 'Pindah'
                            ? 'text-amber-700'
                            : 'text-indigo-700'
                        }`}
                      >
                        {stu.status === 'Aktif' ? (
                          <CheckCircle2 className="w-3.5 h-3.5" />
                        ) : stu.status === 'Lulus' ? (
                          <Award className="w-3.5 h-3.5" />
                        ) : null}
                        {stu.status}
                      </span>
                    </td>
                    <td className="py-3 px-5 text-right">
                      <div className="inline-flex items-center gap-1">
                        {isReadOnly ? (
                          <>
                            <button
                              type="button"
                              disabled
                              title={lockTooltip}
                              className="p-1.5 text-slate-400 bg-slate-100 border border-slate-200 rounded-lg cursor-not-allowed opacity-75"
                            >
                              <Lock className="w-4 h-4" />
                            </button>
                            <button
                              type="button"
                              disabled
                              title={lockTooltip}
                              className="p-1.5 text-slate-400 bg-slate-100 border border-slate-200 rounded-lg cursor-not-allowed opacity-75"
                            >
                              <Lock className="w-4 h-4" />
                            </button>
                          </>
                        ) : (
                          <>
                            <button
                              type="button"
                              onClick={() => openEdit(stu)}
                              title="Edit Siswa"
                              className="p-1.5 text-teal-700 hover:text-teal-950 hover:bg-teal-100/70 rounded-lg transition-colors cursor-pointer"
                            >
                              <Edit3 className="w-4 h-4" />
                            </button>
                            {isAdmin && (
                              <button
                                type="button"
                                onClick={() => handleDelete(stu)}
                                title="Hapus Siswa"
                                className="p-1.5 text-rose-600 hover:text-rose-800 hover:bg-rose-100/70 rounded-lg transition-colors cursor-pointer"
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
              {filtered.length === 0 && (
                <tr>
                  <td colSpan={9} className="py-14 px-6 text-center">
                    <div className="inline-flex flex-col items-center gap-2 max-w-sm">
                      <div className="w-12 h-12 rounded-2xl bg-gradient-to-br from-emerald-100 to-cyan-100 text-teal-700 flex items-center justify-center">
                        <Users className="w-6 h-6" />
                      </div>
                      <div className="text-sm font-bold text-slate-800">
                        Data siswa tidak ditemukan
                      </div>
                      <div className="text-xs text-slate-500">
                        Tidak ada siswa yang sesuai dengan filter tingkat, kelas, atau kata kunci pencarian saat ini.
                      </div>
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
          setImportTone('success');
          setImportNotice(message);
        }}
        onRefresh={onRefresh}
      />

      <ConfirmDeleteModal
        open={Boolean(deleteTarget) && !isReadOnly}
        title="Hapus Data Siswa"
        itemName={deleteTarget ? `${deleteTarget.name} (NIS: ${deleteTarget.nis || '-'})` : undefined}
        message="Apakah Anda yakin ingin menghapus data peserta didik ini?"
        loading={deletingSingle}
        onCancel={() => {
          if (!deletingSingle) setDeleteTarget(null);
        }}
        onConfirm={confirmDeleteSingle}
      />
    </div>
  );
}
