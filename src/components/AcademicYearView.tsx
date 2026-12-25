import {
  BookOpen,
  CalendarCheck2,
  CalendarRange,
  CheckCircle2,
  ClipboardCheck,
  Copy,
  Database,
  Edit3,
  FileSpreadsheet,
  GraduationCap,
  Layers,
  Plus,
  ShieldAlert,
  Sparkles,
  Trash2,
  UserCheck,
  Users,
  X,
} from 'lucide-react';
import { useMemo, useState } from 'react';
import { api } from '../api.ts';
import type {
  AcademicSemester,
  AcademicYearInitMode,
  AcademicYearPeriod,
  SchoolState,
} from '../types.ts';

interface AcademicYearViewProps {
  state: SchoolState;
  isAdmin: boolean;
  onRefresh: () => Promise<void>;
  onStateUpdated?: (nextState: SchoolState) => void;
}

const SUGGESTED_YEARS = ['2024/2025', '2025/2026', '2026/2027', '2027/2028', '2028/2029'];

function getInitModeLabel(mode: AcademicYearInitMode): string {
  switch (mode) {
    case 'copy-master':
      return 'Salin Data Master (Rekomendasi)';
    case 'copy-all':
      return 'Salin Seluruh Data Aplikasi';
    case 'empty':
      return 'Mulai Kosong (Akun & Pengaturan Tetap)';
  }
}

export function AcademicYearView({
  state,
  isAdmin,
  onRefresh,
  onStateUpdated,
}: AcademicYearViewProps) {
  const periods = useMemo(() => {
    const list = [...(state.academicYears || [])];
    list.sort((a, b) => {
      if (a.isActive !== b.isActive) return a.isActive ? -1 : 1;
      const yearCmp = b.year.localeCompare(a.year, 'id', { numeric: true, sensitivity: 'base' });
      if (yearCmp !== 0) return yearCmp;
      if (a.semester === b.semester) return 0;
      return a.semester === 'Ganjil' ? -1 : 1;
    });
    return list;
  }, [state.academicYears]);

  const activePeriod = useMemo(
    () =>
      periods.find((p) => p.id === state.activeAcademicYearId) ||
      periods.find((p) => p.isActive) ||
      periods[0],
    [periods, state.activeAcademicYearId]
  );

  const activeYear = activePeriod?.year || state.activeAcademicYear || '2026/2027';
  const activeSemester: AcademicSemester =
    activePeriod?.semester || state.activeSemester || 'Ganjil';

  const [busyId, setBusyId] = useState<string>('');
  const [notice, setNotice] = useState('');
  const [error, setError] = useState('');

  // Modal Create / Edit state
  const [showModal, setShowModal] = useState(false);
  const [editingId, setEditingId] = useState<string | null>(null);
  const [formYear, setFormYear] = useState('2026/2027');
  const [formSemester, setFormSemester] = useState<AcademicSemester>('Ganjil');
  const [formIsActive, setFormIsActive] = useState<boolean>(true);
  const [formDescription, setFormDescription] = useState('');
  const [formInitMode, setFormInitMode] = useState<AcademicYearInitMode>('copy-master');
  const [formSourcePeriodId, setFormSourcePeriodId] = useState<string>('');
  const [saving, setSaving] = useState(false);

  // Confirm delete state
  const [confirmDeleteId, setConfirmDeleteId] = useState<string | null>(null);

  const activeLiveStats = useMemo(
    () => ({
      classes: (state.classes || []).length,
      students: (state.students || []).filter((s) => s.status === 'Aktif').length,
      totalStudents: (state.students || []).length,
      homeroomTeachers: (state.homeroomTeachers || []).length,
      absences: (state.absences || []).length,
      grades: (state.grades || []).length,
      disciplineRecords: (state.disciplineRecords || []).length,
      journals: (state.journals || []).length,
      materials: (state.materials || []).length,
    }),
    [state]
  );

  const statCards = [
    {
      label: 'Kelas',
      val: activeLiveStats.classes,
      icon: GraduationCap,
      bar: 'from-indigo-500 to-violet-500',
      surface: 'from-indigo-50/90 via-white to-violet-50/50 border-indigo-200/75',
      iconBox: 'from-indigo-500 to-violet-600 shadow-indigo-200/80',
      num: 'text-indigo-800',
    },
    {
      label: 'Siswa Aktif',
      val: activeLiveStats.students,
      icon: Users,
      bar: 'from-teal-500 to-emerald-500',
      surface: 'from-teal-50/90 via-white to-emerald-50/50 border-teal-200/75',
      iconBox: 'from-teal-500 to-emerald-600 shadow-teal-200/80',
      num: 'text-teal-800',
    },
    {
      label: 'Wali Kelas',
      val: activeLiveStats.homeroomTeachers,
      icon: UserCheck,
      bar: 'from-cyan-500 to-sky-500',
      surface: 'from-cyan-50/90 via-white to-sky-50/50 border-cyan-200/75',
      iconBox: 'from-cyan-500 to-sky-600 shadow-cyan-200/80',
      num: 'text-cyan-800',
    },
    {
      label: 'Absensi',
      val: activeLiveStats.absences,
      icon: ClipboardCheck,
      bar: 'from-amber-400 to-orange-500',
      surface: 'from-amber-50/90 via-white to-orange-50/50 border-amber-200/75',
      iconBox: 'from-amber-500 to-orange-500 shadow-amber-200/80',
      num: 'text-amber-800',
    },
    {
      label: 'Data Nilai',
      val: activeLiveStats.grades,
      icon: FileSpreadsheet,
      bar: 'from-emerald-500 to-teal-500',
      surface: 'from-emerald-50/90 via-white to-teal-50/50 border-emerald-200/75',
      iconBox: 'from-emerald-500 to-teal-600 shadow-emerald-200/80',
      num: 'text-emerald-800',
    },
    {
      label: 'Kedisiplinan',
      val: activeLiveStats.disciplineRecords,
      icon: ShieldAlert,
      bar: 'from-rose-500 to-pink-500',
      surface: 'from-rose-50/90 via-white to-pink-50/50 border-rose-200/75',
      iconBox: 'from-rose-500 to-pink-600 shadow-rose-200/80',
      num: 'text-rose-800',
    },
    {
      label: 'Jurnal',
      val: activeLiveStats.journals,
      icon: CalendarCheck2,
      bar: 'from-orange-500 to-amber-500',
      surface: 'from-orange-50/90 via-white to-amber-50/50 border-orange-200/75',
      iconBox: 'from-orange-500 to-amber-500 shadow-orange-200/80',
      num: 'text-orange-800',
    },
    {
      label: 'Materi',
      val: activeLiveStats.materials,
      icon: BookOpen,
      bar: 'from-violet-500 to-fuchsia-500',
      surface: 'from-violet-50/90 via-white to-fuchsia-50/50 border-violet-200/75',
      iconBox: 'from-violet-500 to-fuchsia-600 shadow-violet-200/80',
      num: 'text-violet-800',
    },
  ];

  function suggestNextYear(baseYear: string): string {
    const match = baseYear.match(/^(\d{4})\s*\/\s*(\d{4})$/);
    if (!match) return '2027/2028';
    const y1 = Number(match[1]) + 1;
    const y2 = Number(match[2]) + 1;
    return `${y1}/${y2}`;
  }

  function openCreateModal(preset?: {
    year?: string;
    semester?: AcademicSemester;
    isActive?: boolean;
    initMode?: AcademicYearInitMode;
    sourcePeriodId?: string;
    description?: string;
  }) {
    const defaultNextSem: AcademicSemester = activeSemester === 'Ganjil' ? 'Genap' : 'Ganjil';
    const defaultNextYear =
      activeSemester === 'Genap' ? suggestNextYear(activeYear) : activeYear;
    const targetYear = preset?.year ?? defaultNextYear;
    const targetSem = preset?.semester ?? defaultNextSem;
    setEditingId(null);
    setFormYear(targetYear);
    setFormSemester(targetSem);
    setFormIsActive(preset?.isActive ?? true);
    setFormInitMode(preset?.initMode ?? 'copy-master');
    setFormSourcePeriodId(preset?.sourcePeriodId ?? activePeriod?.id ?? '');
    setFormDescription(
      preset?.description ?? `Semester ${targetSem} Tahun Pelajaran ${targetYear}`
    );
    setError('');
    setShowModal(true);
  }

  function openEditModal(period: AcademicYearPeriod) {
    setEditingId(period.id);
    setFormYear(period.year);
    setFormSemester(period.semester);
    setFormIsActive(period.isActive);
    setFormDescription(period.description || '');
    setError('');
    setShowModal(true);
  }

  async function applyServerStateUpdate(nextState?: SchoolState) {
    if (nextState && onStateUpdated) {
      onStateUpdated(nextState);
    } else {
      await onRefresh();
    }
  }

  async function handleQuickSwitchSemester(targetSemester: AcademicSemester) {
    if (!isAdmin) return;
    if (targetSemester === activeSemester) return;
    setError('');
    setNotice('');

    const existingTarget = periods.find(
      (p) =>
        p.year.trim().toLowerCase() === activeYear.trim().toLowerCase() &&
        p.semester === targetSemester
    );

    if (existingTarget) {
      setBusyId(existingTarget.id);
      try {
        const res = await api.activateAcademicYear(existingTarget.id);
        await applyServerStateUpdate(res.state);
        setNotice(
          `Seluruh data aplikasi beralih ke Tahun Pelajaran ${res.activeAcademicYear} Semester ${res.activeSemester}.`
        );
      } catch (err) {
        setError(err instanceof Error ? err.message : 'Gagal mengganti semester aktif.');
      } finally {
        setBusyId('');
      }
      return;
    }

    // Jika semester tujuan belum ada di tahun pelajaran aktif, buka modal konfirmasi pembuatan cepat
    openCreateModal({
      year: activeYear,
      semester: targetSemester,
      isActive: true,
      initMode: 'copy-master',
      sourcePeriodId: activePeriod?.id,
      description: `Semester ${targetSemester} Tahun Pelajaran ${activeYear}`,
    });
  }

  async function handleActivatePeriod(period: AcademicYearPeriod) {
    if (!isAdmin || period.isActive) return;
    setError('');
    setNotice('');
    setBusyId(period.id);
    try {
      const res = await api.activateAcademicYear(period.id);
      await applyServerStateUpdate(res.state);
      setNotice(
        `Tahun Pelajaran ${period.year} (${period.semester}) kini Aktif dan membawa seluruh data periodenya.`
      );
    } catch (err) {
      setError(err instanceof Error ? err.message : 'Gagal mengaktifkan tahun pelajaran.');
    } finally {
      setBusyId('');
    }
  }

  async function handleSubmitModal(e: React.FormEvent) {
    e.preventDefault();
    const cleanYear = formYear.trim();
    if (!cleanYear) {
      setError('Tahun Pelajaran wajib diisi (misal 2026/2027).');
      return;
    }
    setError('');
    setNotice('');
    setSaving(true);
    try {
      if (editingId) {
        const res = await api.updateAcademicYear(editingId, {
          year: cleanYear,
          semester: formSemester,
          isActive: formIsActive,
          description: formDescription.trim(),
        });
        await applyServerStateUpdate(res.state);
        setShowModal(false);
        setNotice(
          `Periode Tahun Pelajaran ${cleanYear} (${formSemester}) berhasil diperbarui${
            formIsActive ? ' dan diaktifkan.' : '.'
          }`
        );
      } else {
        const res = await api.createAcademicYear({
          year: cleanYear,
          semester: formSemester,
          isActive: formIsActive,
          description: formDescription.trim(),
          initMode: formInitMode,
          sourcePeriodId: formSourcePeriodId || undefined,
        });
        await applyServerStateUpdate(res.state);
        setShowModal(false);
        setNotice(
          `Tahun Pelajaran ${cleanYear} (${formSemester}) berhasil ditambahkan${
            formIsActive ? ' dan langsung diaktifkan untuk seluruh aplikasi.' : '.'
          }`
        );
      }
    } catch (err) {
      setError(err instanceof Error ? err.message : 'Gagal menyimpan Tahun Pelajaran.');
    } finally {
      setSaving(false);
    }
  }

  async function handleDeletePeriod(period: AcademicYearPeriod) {
    if (!isAdmin || period.isActive) return;
    setError('');
    setNotice('');
    setBusyId(period.id);
    try {
      await api.deleteAcademicYear(period.id);
      await onRefresh();
      setConfirmDeleteId(null);
      setNotice(`Periode ${period.year} (${period.semester}) telah dihapus.`);
    } catch (err) {
      setError(err instanceof Error ? err.message : 'Gagal menghapus periode tahun pelajaran.');
    } finally {
      setBusyId('');
    }
  }

  return (
    <div className="space-y-6">
      {/* Hero Banner: Royal Indigo – Blue – Teal Animated Gradient */}
      <section className="cbt-fade-up cbt-animated-gradient relative overflow-hidden bg-gradient-to-br from-indigo-600 via-blue-600 to-teal-500 text-white rounded-3xl p-6 lg:px-8 lg:py-7 shadow-lg shadow-indigo-900/15">
        <div
          aria-hidden="true"
          className="cbt-float-orb pointer-events-none absolute -right-14 -top-16 w-72 h-72 rounded-full bg-cyan-300/25 blur-3xl"
        />
        <div
          aria-hidden="true"
          className="cbt-float-orb-reverse pointer-events-none absolute left-1/3 -bottom-24 w-64 h-64 rounded-full bg-amber-300/20 blur-3xl"
        />
        <div
          aria-hidden="true"
          className="cbt-shimmer-sweep pointer-events-none absolute inset-y-0 w-1/2 bg-gradient-to-r from-transparent via-white/10 to-transparent"
        />

        <div className="relative z-10 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-6">
          <div className="space-y-3 max-w-2xl">
            <div className="flex flex-wrap items-center gap-x-2 gap-y-1 text-xs font-semibold text-cyan-100">
              <CheckCircle2 className="w-4 h-4 text-emerald-300 shrink-0" />
              <span>Periode Aktif</span>
              <span className="text-white/40">·</span>
              <span className="font-mono tabular-nums text-white">{activeYear}</span>
              <span className="text-white/40">·</span>
              <span>Semester {activeSemester}</span>
              <span className="text-white/40">·</span>
              <span className="font-mono tabular-nums">{periods.length} periode tersimpan</span>
            </div>

            <div className="flex items-start gap-3.5">
              <div className="hidden sm:flex w-12 h-12 rounded-2xl bg-white/15 backdrop-blur-sm border border-white/25 items-center justify-center shadow-inner shrink-0 mt-0.5">
                <CalendarRange className="w-6 h-6 text-white" />
              </div>
              <div>
                <h2 className="text-2xl sm:text-3xl font-extrabold tracking-tight leading-tight">
                  Tahun Pelajaran {activeYear}
                  <span className="text-cyan-200 font-bold"> · Sem. {activeSemester}</span>
                </h2>
                <p className="text-sm text-indigo-50/95 leading-relaxed mt-1.5">
                  Mengendalikan seluruh data aplikasi — Wali Kelas, Kelas, Siswa, Absensi, Nilai,
                  Materi, Kedisiplinan, Jadwal, Jurnal, Rapor STS, Rapor Semester, hingga Analisis
                  TKA — sesuai periode aktif.
                </p>
              </div>
            </div>
          </div>

          {/* Kontrol Cepat Semester Ganjil / Genap + Tombol Tambah */}
          <div className="flex flex-col sm:flex-row lg:flex-col items-stretch sm:items-center lg:items-end gap-3 shrink-0">
            <div className="bg-slate-950/20 backdrop-blur-md border border-white/25 rounded-2xl p-2 space-y-1.5">
              <div className="px-2 text-[11px] font-semibold text-cyan-100">
                Ganti cepat semester ({activeYear})
              </div>
              <div className="grid grid-cols-2 gap-1.5">
                {(['Ganjil', 'Genap'] as AcademicSemester[]).map((sem) => {
                  const selected = activeSemester === sem;
                  const existsForSem = periods.some(
                    (p) =>
                      p.year.trim().toLowerCase() === activeYear.trim().toLowerCase() &&
                      p.semester === sem
                  );
                  return (
                    <button
                      key={sem}
                      type="button"
                      disabled={!isAdmin || Boolean(busyId)}
                      onClick={() => void handleQuickSwitchSemester(sem)}
                      className={`px-4 py-2 rounded-xl text-xs font-bold whitespace-nowrap shrink-0 transition-all flex items-center justify-center gap-1.5 cursor-pointer disabled:cursor-default ${
                        selected
                          ? 'bg-white text-indigo-800 shadow-md shadow-indigo-950/15'
                          : 'bg-white/10 text-white hover:bg-white/25 border border-white/20'
                      }`}
                      title={
                        !isAdmin
                          ? 'Hanya Admin yang dapat mengganti semester aktif'
                          : selected
                          ? `Semester ${sem} sedang aktif`
                          : existsForSem
                          ? `Aktifkan Semester ${sem} untuk ${activeYear}`
                          : `Buat & aktifkan Semester ${sem} untuk ${activeYear}`
                      }
                    >
                      <span>Semester {sem}</span>
                      {selected && <CheckCircle2 className="w-3.5 h-3.5 text-emerald-600" />}
                    </button>
                  );
                })}
              </div>
            </div>

            {isAdmin && (
              <button
                type="button"
                onClick={() => openCreateModal()}
                className="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl bg-gradient-to-r from-amber-300 via-yellow-200 to-emerald-200 hover:from-amber-200 hover:to-emerald-100 text-indigo-950 text-xs font-extrabold whitespace-nowrap shrink-0 shadow-md shadow-indigo-950/20 transition-all cursor-pointer"
              >
                <Plus className="w-4 h-4 stroke-[2.5]" />
                <span>Tambah Tahun Pelajaran</span>
              </button>
            )}
          </div>
        </div>
      </section>

      {/* Alerts */}
      {notice && (
        <div className="cbt-fade-up flex items-center justify-between gap-3 px-4 py-3 rounded-2xl bg-gradient-to-r from-emerald-50 to-teal-50 border border-emerald-200 text-emerald-900 text-sm font-medium shadow-xs">
          <span className="flex items-center gap-2.5">
            <span className="w-7 h-7 rounded-lg bg-emerald-500 text-white flex items-center justify-center shrink-0">
              <CheckCircle2 className="w-4 h-4" />
            </span>
            <span>{notice}</span>
          </span>
          <button
            type="button"
            onClick={() => setNotice('')}
            className="p-1.5 rounded-lg text-emerald-700 hover:bg-emerald-100/80 cursor-pointer"
          >
            <X className="w-4 h-4" />
          </button>
        </div>
      )}

      {error && (
        <div className="cbt-fade-up flex items-center justify-between gap-3 px-4 py-3 rounded-2xl bg-gradient-to-r from-rose-50 to-pink-50 border border-rose-200 text-rose-900 text-sm font-medium shadow-xs">
          <span className="flex items-center gap-2.5">
            <span className="w-7 h-7 rounded-lg bg-rose-500 text-white flex items-center justify-center shrink-0">
              <ShieldAlert className="w-4 h-4" />
            </span>
            <span>{error}</span>
          </span>
          <button
            type="button"
            onClick={() => setError('')}
            className="p-1.5 rounded-lg text-rose-700 hover:bg-rose-100/80 cursor-pointer"
          >
            <X className="w-4 h-4" />
          </button>
        </div>
      )}

      {/* Ringkasan Cakupan Data Periode Aktif — 8 Jewel Mini-Cards */}
      <section className="cbt-fade-up cbt-stagger-1 relative overflow-hidden bg-white border border-indigo-100/90 rounded-3xl shadow-sm">
        <div
          aria-hidden="true"
          className="h-1.5 w-full bg-gradient-to-r from-indigo-500 via-sky-500 to-emerald-500"
        />
        <div className="p-5 sm:p-6 space-y-4">
          <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
            <div className="flex items-center gap-3">
              <div className="w-9 h-9 rounded-xl bg-gradient-to-br from-indigo-500 to-cyan-500 text-white flex items-center justify-center shadow-sm shadow-indigo-200 shrink-0">
                <Database className="w-4 h-4" />
              </div>
              <div>
                <h3 className="text-sm sm:text-base font-extrabold text-slate-900">
                  Data Terbawa pada Periode Aktif
                </h3>
                <p className="text-xs text-slate-500 mt-0.5">
                  <span className="font-mono font-semibold text-indigo-700">{activeYear}</span>
                  {' · '}Semester {activeSemester}
                  {activePeriod?.description ? ` · ${activePeriod.description}` : ''}
                </p>
              </div>
            </div>
            <div className="text-xs font-medium text-slate-500 sm:text-right">
              Otomatis tersinkron ke seluruh modul sekolah
            </div>
          </div>

          <div className="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-8 gap-3">
            {statCards.map((stat) => {
              const Icon = stat.icon;
              return (
                <div
                  key={stat.label}
                  className={`group relative overflow-hidden rounded-2xl border bg-gradient-to-br ${stat.surface} transition-all duration-200 hover:-translate-y-0.5 hover:shadow-md`}
                >
                  <div className={`h-1 w-full bg-gradient-to-r ${stat.bar}`} />
                  <div className="p-3.5 flex flex-col gap-2">
                    <div
                      className={`w-8 h-8 rounded-xl bg-gradient-to-br ${stat.iconBox} text-white flex items-center justify-center shadow-sm transition-transform duration-200 group-hover:scale-105`}
                    >
                      <Icon className="w-4 h-4" />
                    </div>
                    <div
                      className={`text-xl font-extrabold font-mono tabular-nums leading-none ${stat.num}`}
                    >
                      {stat.val}
                    </div>
                    <div className="text-[11px] font-semibold text-slate-600 leading-tight">
                      {stat.label}
                    </div>
                  </div>
                </div>
              );
            })}
          </div>
        </div>
      </section>

      {/* Daftar Semua Periode Tahun Pelajaran & Semester */}
      <section className="cbt-fade-up cbt-stagger-2 relative overflow-hidden bg-white border border-indigo-100/90 rounded-3xl shadow-sm">
        <div
          aria-hidden="true"
          className="h-1.5 w-full bg-gradient-to-r from-blue-500 via-indigo-500 to-violet-500"
        />
        <div className="p-5 sm:p-6 space-y-4">
          <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
            <div className="flex items-center gap-3">
              <div className="w-9 h-9 rounded-xl bg-gradient-to-br from-blue-500 to-violet-600 text-white flex items-center justify-center shadow-sm shadow-blue-200 shrink-0">
                <CalendarRange className="w-4 h-4" />
              </div>
              <div>
                <h3 className="text-sm sm:text-base font-extrabold text-slate-900">
                  Daftar Tahun Pelajaran &amp; Semester
                </h3>
                <p className="text-xs text-slate-500 mt-0.5">
                  Klik <strong className="text-indigo-700">Aktifkan</strong> untuk mengalihkan
                  seluruh data aplikasi ke periode yang dipilih.
                </p>
              </div>
            </div>
            {!isAdmin && (
              <span className="text-xs font-semibold text-amber-800 bg-amber-50 border border-amber-200 px-3 py-1 rounded-xl whitespace-nowrap shrink-0">
                Mode lihat · Khusus administrator
              </span>
            )}
          </div>

          <div className="overflow-x-auto border border-indigo-100 rounded-2xl bg-white shadow-2xs">
            <table className="w-full text-left border-collapse">
              <thead>
                <tr className="bg-gradient-to-r from-indigo-600 via-blue-600 to-teal-600 text-white text-xs font-bold">
                  <th className="py-3 px-4 whitespace-nowrap">Tahun Pelajaran</th>
                  <th className="py-3 px-3 whitespace-nowrap">Semester</th>
                  <th className="py-3 px-3 whitespace-nowrap">Status</th>
                  <th className="py-3 px-3 whitespace-nowrap">Ringkasan Data</th>
                  <th className="py-3 px-3 whitespace-nowrap hidden md:table-cell">Diperbarui</th>
                  {isAdmin && <th className="py-3 px-4 text-right whitespace-nowrap">Aksi</th>}
                </tr>
              </thead>
              <tbody className="divide-y divide-indigo-50 text-xs">
                {periods.map((period) => {
                  const stats = period.isActive
                    ? {
                        classes: activeLiveStats.classes,
                        students: activeLiveStats.totalStudents,
                        homeroomTeachers: activeLiveStats.homeroomTeachers,
                        absences: activeLiveStats.absences,
                        grades: activeLiveStats.grades,
                        disciplineRecords: activeLiveStats.disciplineRecords,
                        journals: activeLiveStats.journals,
                        materials: activeLiveStats.materials,
                      }
                    : period.stats;
                  const isBusy = busyId === period.id;

                  return (
                    <tr
                      key={period.id}
                      className={
                        period.isActive
                          ? 'bg-gradient-to-r from-emerald-50/80 via-teal-50/40 to-white hover:from-emerald-50 hover:via-teal-50/60 transition-colors'
                          : 'even:bg-indigo-50/20 hover:bg-sky-50/55 transition-colors'
                      }
                    >
                      <td className="py-3 px-4 align-middle">
                        <div className="flex items-center gap-2.5">
                          <span
                            className={`w-2.5 h-2.5 rounded-full shrink-0 ${
                              period.isActive
                                ? 'bg-gradient-to-br from-emerald-400 to-teal-600 shadow-xs shadow-emerald-300'
                                : 'bg-slate-300'
                            }`}
                          />
                          <div className="min-w-0">
                            <div className="font-extrabold text-slate-900 font-mono tabular-nums text-sm">
                              {period.year}
                            </div>
                            {period.description && (
                              <div className="text-[11px] text-slate-500 truncate max-w-[240px]">
                                {period.description}
                              </div>
                            )}
                          </div>
                        </div>
                      </td>
                      <td className="py-3 px-3 align-middle whitespace-nowrap">
                        <span
                          className={`inline-flex items-center px-2.5 py-1 rounded-lg text-[11px] font-bold border ${
                            period.semester === 'Ganjil'
                              ? 'bg-gradient-to-r from-sky-50 to-cyan-50 text-sky-800 border-sky-200'
                              : 'bg-gradient-to-r from-violet-50 to-fuchsia-50 text-violet-800 border-violet-200'
                          }`}
                        >
                          {period.semester}
                        </span>
                      </td>
                      <td className="py-3 px-3 align-middle whitespace-nowrap">
                        <span
                          className={`inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-[11px] font-bold border ${
                            period.isActive
                              ? 'bg-gradient-to-r from-emerald-50 to-teal-50 text-emerald-800 border-emerald-300'
                              : 'bg-slate-100/90 text-slate-600 border-slate-200'
                          }`}
                        >
                          {period.isActive && (
                            <CheckCircle2 className="w-3.5 h-3.5 text-emerald-600" />
                          )}
                          {period.isActive ? 'Aktif' : 'Nonaktif'}
                        </span>
                      </td>
                      <td className="py-3 px-3 align-middle whitespace-nowrap">
                        {stats ? (
                          <div className="inline-flex items-center gap-2 text-[11px] font-mono tabular-nums text-slate-700">
                            <span>
                              <strong className="text-indigo-700">{stats.classes}</strong> Kls
                            </span>
                            <span className="text-slate-300">·</span>
                            <span>
                              <strong className="text-teal-700">{stats.students}</strong> Sis
                            </span>
                            <span className="text-slate-300">·</span>
                            <span>
                              <strong className="text-emerald-700">{stats.grades}</strong> Nil
                            </span>
                          </div>
                        ) : (
                          <span className="text-[11px] text-slate-400">—</span>
                        )}
                      </td>
                      <td className="py-3 px-3 align-middle whitespace-nowrap text-[11px] text-slate-600 hidden md:table-cell">
                        {new Date(period.updatedAt).toLocaleDateString('id-ID', {
                          day: 'numeric',
                          month: 'short',
                          year: 'numeric',
                        })}
                      </td>
                      {isAdmin && (
                        <td className="py-3 px-4 align-middle whitespace-nowrap">
                          <div className="flex items-center justify-end gap-1.5">
                            {!period.isActive && (
                              <button
                                type="button"
                                disabled={Boolean(busyId)}
                                onClick={() => void handleActivatePeriod(period)}
                                className="px-3 py-1.5 rounded-lg text-[11px] font-bold whitespace-nowrap shrink-0 bg-gradient-to-r from-emerald-500 to-teal-600 hover:from-emerald-600 hover:to-teal-700 text-white shadow-xs transition-all cursor-pointer disabled:opacity-50 mr-1"
                              >
                                {isBusy ? 'Memuat...' : 'Aktifkan'}
                              </button>
                            )}
                            <button
                              type="button"
                              onClick={() =>
                                openCreateModal({
                                  year:
                                    period.semester === 'Ganjil'
                                      ? period.year
                                      : suggestNextYear(period.year),
                                  semester: period.semester === 'Ganjil' ? 'Genap' : 'Ganjil',
                                  isActive: false,
                                  initMode: 'copy-all',
                                  sourcePeriodId: period.id,
                                })
                              }
                              title="Duplikat periode ini ke periode baru"
                              className="p-2 rounded-lg text-indigo-600 bg-indigo-50/70 hover:bg-indigo-100 border border-indigo-100 transition-colors cursor-pointer"
                            >
                              <Copy className="w-3.5 h-3.5" />
                            </button>
                            <button
                              type="button"
                              onClick={() => openEditModal(period)}
                              title="Edit tahun pelajaran / semester / status"
                              className="p-2 rounded-lg text-sky-600 bg-sky-50/70 hover:bg-sky-100 border border-sky-100 transition-colors cursor-pointer"
                            >
                              <Edit3 className="w-3.5 h-3.5" />
                            </button>
                            {!period.isActive && periods.length > 1 &&
                              (confirmDeleteId === period.id ? (
                                <div className="flex items-center gap-1 ml-1">
                                  <button
                                    type="button"
                                    disabled={isBusy}
                                    onClick={() => void handleDeletePeriod(period)}
                                    className="px-2.5 py-1 rounded-lg text-[11px] font-bold whitespace-nowrap bg-rose-600 text-white hover:bg-rose-700 cursor-pointer"
                                  >
                                    Hapus
                                  </button>
                                  <button
                                    type="button"
                                    onClick={() => setConfirmDeleteId(null)}
                                    className="px-2.5 py-1 rounded-lg text-[11px] font-semibold whitespace-nowrap bg-slate-100 text-slate-700 hover:bg-slate-200 cursor-pointer"
                                  >
                                    Batal
                                  </button>
                                </div>
                              ) : (
                                <button
                                  type="button"
                                  onClick={() => setConfirmDeleteId(period.id)}
                                  title="Hapus periode"
                                  className="p-2 rounded-lg text-rose-500 bg-rose-50/70 hover:bg-rose-100 border border-rose-100 transition-colors cursor-pointer"
                                >
                                  <Trash2 className="w-3.5 h-3.5" />
                                </button>
                              ))}
                          </div>
                        </td>
                      )}
                    </tr>
                  );
                })}
              </tbody>
            </table>
          </div>
        </div>
      </section>

      {/* Modal Tambah / Edit Tahun Pelajaran */}
      {showModal && (
        <div className="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/50 backdrop-blur-xs">
          <div className="w-full max-w-xl bg-white rounded-3xl border border-indigo-100 shadow-2xl overflow-hidden max-h-[92vh] flex flex-col">
            <div
              aria-hidden="true"
              className="h-1.5 w-full bg-gradient-to-r from-indigo-500 via-sky-500 to-emerald-500 shrink-0"
            />
            <div className="px-6 py-4 border-b border-indigo-100/80 flex items-center justify-between bg-gradient-to-r from-indigo-50/90 via-sky-50/70 to-teal-50/60 shrink-0">
              <div className="flex items-center gap-3">
                <div className="w-10 h-10 rounded-xl bg-gradient-to-br from-indigo-600 to-teal-500 text-white flex items-center justify-center shadow-sm shadow-indigo-200 shrink-0">
                  <CalendarRange className="w-5 h-5" />
                </div>
                <div>
                  <h3 className="text-base font-extrabold text-slate-900">
                    {editingId
                      ? 'Edit Periode Tahun Pelajaran'
                      : 'Tambah Tahun Pelajaran & Semester'}
                  </h3>
                  <p className="text-xs text-slate-600">
                    Atur tahun pelajaran, pilihan semester Ganjil/Genap, dan status aktif aplikasi.
                  </p>
                </div>
              </div>
              <button
                type="button"
                onClick={() => setShowModal(false)}
                className="p-2 rounded-xl text-slate-500 hover:text-slate-800 hover:bg-white/90 transition-colors cursor-pointer"
              >
                <X className="w-5 h-5" />
              </button>
            </div>

            <form onSubmit={handleSubmitModal} className="p-6 space-y-5 overflow-y-auto">
              {/* Tahun Pelajaran */}
              <div className="space-y-2">
                <label className="block text-xs font-bold text-slate-800">Tahun Pelajaran</label>
                <input
                  type="text"
                  value={formYear}
                  onChange={(e) => setFormYear(e.target.value)}
                  placeholder="Contoh: 2026/2027"
                  className="w-full px-3.5 py-2.5 text-sm font-bold font-mono rounded-xl border border-indigo-200 bg-indigo-50/20 focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500"
                  required
                />
                <div className="flex flex-wrap gap-1.5">
                  {SUGGESTED_YEARS.map((yr) => (
                    <button
                      key={yr}
                      type="button"
                      onClick={() => setFormYear(yr)}
                      className={`px-3 py-1 rounded-lg text-xs font-bold font-mono border transition-all cursor-pointer ${
                        formYear.trim() === yr
                          ? 'bg-gradient-to-r from-indigo-600 to-blue-600 text-white border-indigo-600 shadow-xs'
                          : 'bg-slate-50 text-slate-600 border-slate-200 hover:border-indigo-300 hover:text-indigo-700 hover:bg-indigo-50/60'
                      }`}
                    >
                      {yr}
                    </button>
                  ))}
                </div>
              </div>

              {/* Pilihan Semester: Ganjil / Genap */}
              <div className="space-y-2">
                <label className="block text-xs font-bold text-slate-800">Pilihan Semester</label>
                <div className="grid grid-cols-2 gap-3">
                  {(['Ganjil', 'Genap'] as AcademicSemester[]).map((sem) => {
                    const selected = formSemester === sem;
                    const activeClasses =
                      sem === 'Ganjil'
                        ? 'border-sky-500 bg-gradient-to-br from-sky-50 to-cyan-50/70 ring-1 ring-sky-300 shadow-xs'
                        : 'border-violet-500 bg-gradient-to-br from-violet-50 to-fuchsia-50/70 ring-1 ring-violet-300 shadow-xs';
                    const checkColor = sem === 'Ganjil' ? 'text-sky-600' : 'text-violet-600';
                    const titleColor = sem === 'Ganjil' ? 'text-sky-950' : 'text-violet-950';
                    return (
                      <button
                        key={sem}
                        type="button"
                        onClick={() => setFormSemester(sem)}
                        className={`p-3.5 rounded-2xl border text-left transition-all cursor-pointer ${
                          selected
                            ? activeClasses
                            : 'border-slate-200 bg-white hover:border-indigo-200 hover:bg-slate-50/60'
                        }`}
                      >
                        <div className="flex items-center justify-between">
                          <span
                            className={`text-sm font-extrabold ${
                              selected ? titleColor : 'text-slate-800'
                            }`}
                          >
                            Semester {sem}
                          </span>
                          {selected && <CheckCircle2 className={`w-4 h-4 ${checkColor}`} />}
                        </div>
                        <p className="text-[11px] text-slate-600 mt-0.5">
                          {sem === 'Ganjil'
                            ? 'Periode Juli – Desember (Sem. 1)'
                            : 'Periode Januari – Juni (Sem. 2)'}
                        </p>
                      </button>
                    );
                  })}
                </div>
              </div>

              {/* Pilihan Status Aktif / Nonaktif */}
              <div className="space-y-2">
                <label className="block text-xs font-bold text-slate-800">
                  Status Aktivasi Periode
                </label>
                <div className="grid grid-cols-2 gap-3">
                  <button
                    type="button"
                    onClick={() => setFormIsActive(true)}
                    className={`p-3.5 rounded-2xl border text-left transition-all cursor-pointer ${
                      formIsActive
                        ? 'border-emerald-500 bg-gradient-to-br from-emerald-50 to-teal-50/70 ring-1 ring-emerald-300 shadow-xs'
                        : 'border-slate-200 bg-white hover:border-emerald-200'
                    }`}
                  >
                    <div className="flex items-center justify-between">
                      <span className="text-sm font-extrabold text-emerald-900">Aktif</span>
                      {formIsActive && <CheckCircle2 className="w-4 h-4 text-emerald-600" />}
                    </div>
                    <p className="text-[11px] text-slate-600 mt-0.5">
                      Langsung gunakan seluruh data periode ini sekarang
                    </p>
                  </button>

                  <button
                    type="button"
                    disabled={Boolean(editingId && editingId === activePeriod?.id)}
                    onClick={() => setFormIsActive(false)}
                    className={`p-3.5 rounded-2xl border text-left transition-all cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed ${
                      !formIsActive
                        ? 'border-slate-500 bg-slate-100 ring-1 ring-slate-300 shadow-xs'
                        : 'border-slate-200 bg-white hover:border-slate-300'
                    }`}
                  >
                    <div className="flex items-center justify-between">
                      <span className="text-sm font-extrabold text-slate-900">Nonaktif</span>
                      {!formIsActive && <CheckCircle2 className="w-4 h-4 text-slate-600" />}
                    </div>
                    <p className="text-[11px] text-slate-600 mt-0.5">
                      {editingId && editingId === activePeriod?.id
                        ? 'Periode aktif tidak bisa dinonaktifkan langsung'
                        : 'Simpan sebagai arsip atau persiapan periode berikutnya'}
                    </p>
                  </button>
                </div>
              </div>

              {/* Sumber & Mode Pembawaan Data Awal (Khusus Buat Baru) */}
              {!editingId && (
                <div className="space-y-3 p-4 rounded-2xl bg-gradient-to-br from-indigo-50/60 via-sky-50/40 to-teal-50/40 border border-indigo-100">
                  <div className="text-xs font-extrabold text-slate-800 flex items-center gap-1.5">
                    <Layers className="w-4 h-4 text-indigo-600" />
                    <span>Pengaturan Data yang Dibawa</span>
                  </div>

                  <div className="space-y-2">
                    {(
                      [
                        {
                          key: 'copy-master',
                          desc: 'Membawa Wali Kelas, Kelas, Siswa, Mata Pelajaran, Jadwal, Materi & Aturan Kedisiplinan. Absensi, Nilai, Jurnal & Rapor dimulai bersih.',
                          icon: Sparkles,
                          selClass: 'border-indigo-500 bg-white ring-1 ring-indigo-300 shadow-xs',
                          iconSel: 'text-indigo-600',
                        },
                        {
                          key: 'copy-all',
                          desc: 'Mendukung duplikasi penuh: seluruh data tanpa terkecuali disalin ke periode baru.',
                          icon: Copy,
                          selClass: 'border-sky-500 bg-white ring-1 ring-sky-300 shadow-xs',
                          iconSel: 'text-sky-600',
                        },
                        {
                          key: 'empty',
                          desc: 'Memulai data akademik dari kosong. Akun pengguna dan identitas sekolah tetap dipertahankan.',
                          icon: Database,
                          selClass: 'border-amber-500 bg-white ring-1 ring-amber-300 shadow-xs',
                          iconSel: 'text-amber-600',
                        },
                      ] as const
                    ).map((opt) => {
                      const Icon = opt.icon;
                      const selected = formInitMode === opt.key;
                      return (
                        <button
                          key={opt.key}
                          type="button"
                          onClick={() => setFormInitMode(opt.key)}
                          className={`w-full p-3 rounded-xl border text-left transition-all flex items-start gap-3 cursor-pointer ${
                            selected
                              ? opt.selClass
                              : 'border-slate-200/90 bg-white/75 hover:border-indigo-200 hover:bg-white'
                          }`}
                        >
                          <Icon
                            className={`w-4 h-4 mt-0.5 shrink-0 ${
                              selected ? opt.iconSel : 'text-slate-400'
                            }`}
                          />
                          <div className="min-w-0 flex-1">
                            <div className="text-xs font-extrabold text-slate-900">
                              {getInitModeLabel(opt.key)}
                            </div>
                            <div className="text-[11px] text-slate-600 mt-0.5 leading-relaxed">
                              {opt.desc}
                            </div>
                          </div>
                        </button>
                      );
                    })}
                  </div>

                  {formInitMode !== 'empty' && periods.length > 0 && (
                    <div className="pt-1">
                      <label className="block text-[11px] font-bold text-slate-700 mb-1">
                        Sumber Data Awal
                      </label>
                      <select
                        value={formSourcePeriodId}
                        onChange={(e) => setFormSourcePeriodId(e.target.value)}
                        className="w-full px-3 py-2 text-xs font-semibold rounded-xl border border-indigo-200 bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500"
                      >
                        {periods.map((p) => (
                          <option key={p.id} value={p.id}>
                            {p.year} — Semester {p.semester}
                            {p.isActive ? ' (Sedang Aktif)' : ''}
                          </option>
                        ))}
                      </select>
                    </div>
                  )}
                </div>
              )}

              {/* Keterangan */}
              <div className="space-y-1.5">
                <label className="block text-xs font-bold text-slate-800">
                  Keterangan (Opsional)
                </label>
                <input
                  type="text"
                  value={formDescription}
                  onChange={(e) => setFormDescription(e.target.value)}
                  placeholder="Contoh: Semester Genap Kurikulum Merdeka"
                  className="w-full px-3.5 py-2.5 text-sm rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500"
                />
              </div>

              {error && (
                <div className="p-3 rounded-xl bg-rose-50 border border-rose-200 text-xs font-semibold text-rose-700">
                  {error}
                </div>
              )}

              <div className="flex items-center justify-end gap-2.5 pt-3 border-t border-slate-100">
                <button
                  type="button"
                  onClick={() => setShowModal(false)}
                  className="px-4 py-2 rounded-xl text-xs font-bold whitespace-nowrap text-slate-700 bg-slate-100 hover:bg-slate-200 transition-colors cursor-pointer"
                >
                  Batal
                </button>
                <button
                  type="submit"
                  disabled={saving}
                  className="px-5 py-2 rounded-xl text-xs font-extrabold whitespace-nowrap text-white bg-gradient-to-r from-indigo-600 via-blue-600 to-teal-600 hover:from-indigo-700 hover:via-blue-700 hover:to-teal-700 shadow-sm transition-all cursor-pointer disabled:opacity-60"
                >
                  {saving
                    ? 'Menyimpan...'
                    : editingId
                    ? 'Simpan Perubahan'
                    : formIsActive
                    ? 'Simpan & Aktifkan'
                    : 'Simpan Periode'}
                </button>
              </div>
            </form>
          </div>
        </div>
      )}
    </div>
  );
}
