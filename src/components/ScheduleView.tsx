import {
  BookOpen,
  CalendarDays,
  Check,
  Clock,
  Download,
  Edit3,
  Lock,
  MapPin,
  Plus,
  Printer,
  Search,
  Trash2,
  UserCheck,
  X,
} from 'lucide-react';
import { useMemo, useState } from 'react';
import * as XLSX from 'xlsx';
import { api } from '../api.ts';
import type { ClassRoom, ScheduleItem, SubjectItem, UserRole } from '../types.ts';
import { ConfirmDeleteModal } from './ConfirmDeleteModal.tsx';

interface ScheduleViewProps {
  classes: ClassRoom[];
  subjects: SubjectItem[];
  schedules: ScheduleItem[];
  role: UserRole;
  isAdmin?: boolean;
  isReadOnlyRole?: boolean;
  initialClassId?: string;
  lockSelection?: boolean;
  onRefresh: () => Promise<void>;
}

type DayName = 'Senin' | 'Selasa' | 'Rabu' | 'Kamis' | 'Jumat' | 'Sabtu';

const DAYS: DayName[] = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];

const DAY_THEMES: Record<
  DayName,
  {
    activeBtn: string;
    headerGrad: string;
    border: string;
    badgeBg: string;
    timeText: string;
    rowHover: string;
  }
> = {
  Senin: {
    activeBtn: 'bg-gradient-to-r from-indigo-600 to-blue-600 text-white shadow-sm',
    headerGrad: 'from-indigo-600 via-blue-600 to-cyan-600',
    border: 'border-indigo-200/80',
    badgeBg: 'bg-indigo-50 text-indigo-800 border-indigo-200',
    timeText: 'text-indigo-800 bg-indigo-50/90 border-indigo-200/80',
    rowHover: 'hover:bg-indigo-50/35',
  },
  Selasa: {
    activeBtn: 'bg-gradient-to-r from-teal-600 to-emerald-600 text-white shadow-sm',
    headerGrad: 'from-teal-600 via-emerald-600 to-cyan-600',
    border: 'border-teal-200/80',
    badgeBg: 'bg-teal-50 text-teal-800 border-teal-200',
    timeText: 'text-teal-800 bg-teal-50/90 border-teal-200/80',
    rowHover: 'hover:bg-teal-50/35',
  },
  Rabu: {
    activeBtn: 'bg-gradient-to-r from-amber-500 to-orange-500 text-white shadow-sm',
    headerGrad: 'from-amber-500 via-orange-500 to-rose-500',
    border: 'border-amber-200/80',
    badgeBg: 'bg-amber-50 text-amber-900 border-amber-200',
    timeText: 'text-amber-900 bg-amber-50/90 border-amber-200/80',
    rowHover: 'hover:bg-amber-50/35',
  },
  Kamis: {
    activeBtn: 'bg-gradient-to-r from-violet-600 to-fuchsia-600 text-white shadow-sm',
    headerGrad: 'from-violet-600 via-purple-600 to-fuchsia-600',
    border: 'border-violet-200/80',
    badgeBg: 'bg-violet-50 text-violet-800 border-violet-200',
    timeText: 'text-violet-800 bg-violet-50/90 border-violet-200/80',
    rowHover: 'hover:bg-violet-50/35',
  },
  Jumat: {
    activeBtn: 'bg-gradient-to-r from-sky-600 to-cyan-600 text-white shadow-sm',
    headerGrad: 'from-sky-600 via-cyan-600 to-teal-500',
    border: 'border-sky-200/80',
    badgeBg: 'bg-sky-50 text-sky-800 border-sky-200',
    timeText: 'text-sky-800 bg-sky-50/90 border-sky-200/80',
    rowHover: 'hover:bg-sky-50/35',
  },
  Sabtu: {
    activeBtn: 'bg-gradient-to-r from-rose-500 to-pink-600 text-white shadow-sm',
    headerGrad: 'from-rose-600 via-pink-600 to-orange-500',
    border: 'border-rose-200/80',
    badgeBg: 'bg-rose-50 text-rose-800 border-rose-200',
    timeText: 'text-rose-800 bg-rose-50/90 border-rose-200/80',
    rowHover: 'hover:bg-rose-50/35',
  },
};

const SUBJECT_SWATCHES = [
  { iconBg: 'bg-gradient-to-br from-indigo-500 to-blue-600 text-white', numBg: 'bg-indigo-100 text-indigo-800' },
  { iconBg: 'bg-gradient-to-br from-emerald-500 to-teal-600 text-white', numBg: 'bg-emerald-100 text-emerald-800' },
  { iconBg: 'bg-gradient-to-br from-amber-500 to-orange-500 text-white', numBg: 'bg-amber-100 text-amber-900' },
  { iconBg: 'bg-gradient-to-br from-violet-500 to-fuchsia-600 text-white', numBg: 'bg-violet-100 text-violet-800' },
  { iconBg: 'bg-gradient-to-br from-sky-500 to-cyan-600 text-white', numBg: 'bg-sky-100 text-sky-800' },
  { iconBg: 'bg-gradient-to-br from-rose-500 to-pink-600 text-white', numBg: 'bg-rose-100 text-rose-800' },
];

function getSubjectSwatch(subject: string) {
  let hash = 0;
  for (let i = 0; i < subject.length; i++) {
    hash = (hash * 31 + subject.charCodeAt(i)) >>> 0;
  }
  return SUBJECT_SWATCHES[hash % SUBJECT_SWATCHES.length];
}

export function ScheduleView({
  classes,
  subjects,
  schedules,
  role,
  isAdmin = false,
  isReadOnlyRole = false,
  initialClassId,
  lockSelection = false,
  onRefresh,
}: ScheduleViewProps) {
  const isReadOnly = Boolean(isReadOnlyRole || role === 'siswa');
  const canEdit = !isReadOnly && (role === 'guru' || isAdmin);
  const lockTooltip = 'Terkunci · Akun Siswa & Sekretaris hanya dapat melihat jadwal';
  const gradeLevelOptions = useMemo(() => {
    const levels = Array.from(
      new Set(classes.map((c) => c.gradeLevel?.trim() || 'Lainnya'))
    );
    const rank = (lvl: string) => {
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

  const lockedClassObj = useMemo(
    () => (initialClassId ? classes.find((c) => c.id === initialClassId) : undefined),
    [classes, initialClassId]
  );
  const lockClassSelection = Boolean(lockSelection && lockedClassObj);

  const [selectedGradeLevel, setSelectedGradeLevel] = useState<string>(
    () =>
      lockedClassObj?.gradeLevel?.trim() ||
      classes[0]?.gradeLevel?.trim() ||
      gradeLevelOptions[0] ||
      ''
  );
  const [selectedClassId, setSelectedClassId] = useState<string>(
    lockedClassObj?.id || classes[0]?.id || ''
  );
  const [selectedDay, setSelectedDay] = useState<DayName>('Senin');
  const [searchQuery, setSearchQuery] = useState('');

  const [showModal, setShowModal] = useState(false);
  const [editingId, setEditingId] = useState<string | null>(null);
  const [timeSlot, setTimeSlot] = useState('07:00 - 08:30');
  const [subjectName, setSubjectName] = useState(subjects[0]?.name || 'Matematika');
  const [teacherName, setTeacherName] = useState(subjects[0]?.teacherName || 'Guru Pengampu');
  const [room, setRoom] = useState('');
  const [saving, setSaving] = useState(false);
  const [error, setError] = useState('');
  const [confirmDeleteAll, setConfirmDeleteAll] = useState(false);
  const [deletingAll, setDeletingAll] = useState(false);
  const [notice, setNotice] = useState('');
  const [noticeTone, setNoticeTone] = useState<'success' | 'error'>('success');

  const effectiveGradeLevel = lockClassSelection
    ? lockedClassObj?.gradeLevel?.trim() || 'Lainnya'
    : gradeLevelOptions.includes(selectedGradeLevel)
    ? selectedGradeLevel
    : gradeLevelOptions[0] || '';

  const classesByGrade = useMemo(() => {
    if (!effectiveGradeLevel) return classes;
    return classes.filter(
      (c) => (c.gradeLevel?.trim() || 'Lainnya') === effectiveGradeLevel
    );
  }, [classes, effectiveGradeLevel]);

  const effectiveClassId =
    lockClassSelection && lockedClassObj
      ? lockedClassObj.id
      : classesByGrade.some((c) => c.id === selectedClassId)
      ? selectedClassId
      : classesByGrade[0]?.id || '';

  const currentClass = useMemo(
    () => classes.find((c) => c.id === effectiveClassId),
    [classes, effectiveClassId]
  );

  const classSchedules = useMemo(() => {
    return schedules.filter((s) => s.classId === effectiveClassId);
  }, [schedules, effectiveClassId]);

  const dayCounts = useMemo(() => {
    const counts: Record<DayName, number> = {
      Senin: 0,
      Selasa: 0,
      Rabu: 0,
      Kamis: 0,
      Jumat: 0,
      Sabtu: 0,
    };
    for (const s of classSchedules) {
      if (s.day in counts) {
        counts[s.day as DayName] += 1;
      }
    }
    return counts;
  }, [classSchedules]);

  const filteredSchedules = useMemo(() => {
    const q = searchQuery.trim().toLowerCase();
    return classSchedules
      .filter((s) => {
        if (s.day !== selectedDay) return false;
        if (!q) return true;
        return `${s.subject} ${s.teacherName} ${s.timeSlot} ${s.room}`.toLowerCase().includes(q);
      })
      .sort((a, b) => a.timeSlot.localeCompare(b.timeSlot));
  }, [classSchedules, selectedDay, searchQuery]);

  const uniqueSubjectsCount = useMemo(
    () => new Set(classSchedules.map((s) => s.subject.trim()).filter(Boolean)).size,
    [classSchedules]
  );

  const uniqueTeachersCount = useMemo(
    () => new Set(classSchedules.map((s) => s.teacherName.trim()).filter(Boolean)).size,
    [classSchedules]
  );

  const dayTheme = DAY_THEMES[selectedDay];

  function openAdd() {
    if (isReadOnly) return;
    setEditingId(null);
    setTimeSlot('07:00 - 08:30');
    setSubjectName(subjects[0]?.name || 'Matematika');
    setTeacherName(subjects[0]?.teacherName || 'Guru Pengampu');
    setRoom(currentClass ? `Ruang ${currentClass.name}` : 'Ruang Kelas');
    setError('');
    setShowModal(true);
  }

  function openEdit(item: ScheduleItem) {
    if (isReadOnly) return;
    setEditingId(item.id);
    setTimeSlot(item.timeSlot);
    setSubjectName(item.subject);
    setTeacherName(item.teacherName);
    setRoom(item.room);
    setError('');
    setShowModal(true);
  }

  async function handleSubmit(e: React.FormEvent) {
    e.preventDefault();
    if (isReadOnly) return;
    setError('');
    setSaving(true);
    try {
      const payload = {
        classId: effectiveClassId,
        day: selectedDay,
        timeSlot: timeSlot.trim() || '07:00 - 08:30',
        subject: subjectName.trim() || 'Mata Pelajaran',
        teacherName: teacherName.trim() || 'Guru Pengampu',
        room: room.trim() || (currentClass ? `Ruang ${currentClass.name}` : 'Ruang Kelas'),
      };
      if (editingId) {
        await api.updateSchedule(editingId, payload);
      } else {
        await api.createSchedule(payload);
      }
      setShowModal(false);
      await onRefresh();
    } catch (err) {
      setError(err instanceof Error ? err.message : 'Gagal menyimpan jadwal pelajaran.');
    } finally {
      setSaving(false);
    }
  }

  const [deleteTarget, setDeleteTarget] = useState<ScheduleItem | null>(null);
  const [deletingSingle, setDeletingSingle] = useState(false);

  function handleDelete(item: ScheduleItem) {
    if (isReadOnly) return;
    setDeleteTarget(item);
  }

  async function confirmDeleteSchedule() {
    if (isReadOnly || !deleteTarget) return;
    setDeletingSingle(true);
    try {
      await api.deleteSchedule(deleteTarget.id);
      setDeleteTarget(null);
      await onRefresh();
    } finally {
      setDeletingSingle(false);
    }
  }

  async function handleDeleteAll() {
    if (isReadOnly) return;
    setDeletingAll(true);
    setNotice('');
    try {
      const res = await api.deleteAllSchedules();
      setConfirmDeleteAll(false);
      await onRefresh();
      setNoticeTone('success');
      setNotice(
        res.deletedCount > 0
          ? `Berhasil menghapus semua (${res.deletedCount}) sesi jadwal pelajaran KBM.`
          : 'Tidak ada jadwal pelajaran yang dihapus.'
      );
    } catch (err) {
      setNoticeTone('error');
      setNotice(err instanceof Error ? err.message : 'Gagal menghapus semua jadwal pelajaran.');
    } finally {
      setDeletingAll(false);
    }
  }

  function handleExportExcel() {
    if (isReadOnly) return;
    const data = filteredSchedules.map((s, idx) => ({
      No: idx + 1,
      Hari: s.day,
      Kelas: currentClass?.name || '-',
      Waktu: s.timeSlot,
      'Mata Pelajaran': s.subject,
      'Guru Pengampu': s.teacherName,
      Ruangan: s.room,
    }));
    const worksheet = XLSX.utils.json_to_sheet(data);
    const workbook = XLSX.utils.book_new();
    XLSX.utils.book_append_sheet(workbook, worksheet, 'Jadwal Pelajaran');
    XLSX.writeFile(workbook, `Jadwal_${currentClass?.name || 'Kelas'}_${selectedDay}.xlsx`);
  }

  function handlePrint() {
    if (isReadOnly) return;
    window.print();
  }

  return (
    <div className="space-y-3.5">
      {/* Vibrant Hero Banner */}
      <section className="relative overflow-hidden bg-gradient-to-br from-teal-600 via-emerald-600 to-cyan-600 cbt-animated-gradient text-white rounded-2xl p-4 lg:px-5 lg:py-4 shadow-md cbt-fade-up no-print">
        <div
          aria-hidden="true"
          className="pointer-events-none absolute -right-14 -top-14 w-64 h-64 rounded-full bg-amber-300/20 blur-3xl cbt-float-orb"
        />
        <div
          aria-hidden="true"
          className="pointer-events-none absolute right-48 -bottom-20 w-56 h-56 rounded-full bg-sky-300/25 blur-3xl cbt-float-orb-reverse"
        />

        <div className="relative flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
          <div className="flex items-start gap-3">
            <span className="p-2.5 rounded-xl bg-white/20 backdrop-blur-sm text-white shrink-0 shadow-xs">
              <CalendarDays className="w-5 h-5" />
            </span>
            <div>
              <p className="text-[11px] font-medium text-emerald-100">
                Akademik &amp; Pembelajaran · {currentClass?.name || 'Semua Kelas'}
              </p>
              <h2 className="text-xl sm:text-2xl font-bold text-white tracking-tight leading-tight">
                Jadwal Pelajaran KBM
              </h2>
              <p className="text-xs sm:text-sm text-emerald-50/90 mt-0.5 leading-snug max-w-2xl">
                Kelola jadwal pelajaran mingguan per kelas, waktu KBM, guru pengampu, dan ruang belajar.
              </p>
            </div>
          </div>

          <div className="flex flex-wrap items-center gap-2 shrink-0">
            {isReadOnly ? (
              <>
                <button
                  type="button"
                  disabled
                  title={lockTooltip}
                  className="inline-flex items-center gap-1.5 px-3.5 py-2 text-xs font-bold text-white/60 bg-white/10 border border-white/15 rounded-xl whitespace-nowrap shrink-0 cursor-not-allowed opacity-75"
                >
                  <Lock className="w-3.5 h-3.5" />
                  Tambah Jadwal
                </button>
                <button
                  type="button"
                  disabled
                  title={lockTooltip}
                  className="inline-flex items-center gap-1.5 px-3 py-2 text-xs font-semibold text-white/60 bg-white/10 border border-white/15 rounded-xl whitespace-nowrap shrink-0 cursor-not-allowed opacity-75"
                >
                  <Lock className="w-3.5 h-3.5" />
                  Ekspor Excel
                </button>
                <button
                  type="button"
                  disabled
                  title={lockTooltip}
                  className="inline-flex items-center gap-1.5 px-3 py-2 text-xs font-semibold text-white/60 bg-white/10 border border-white/15 rounded-xl whitespace-nowrap shrink-0 cursor-not-allowed opacity-75"
                >
                  <Lock className="w-3.5 h-3.5" />
                  Cetak
                </button>
                <button
                  type="button"
                  disabled
                  title={lockTooltip}
                  className="inline-flex items-center gap-1.5 px-3 py-2 text-xs font-semibold text-white/60 bg-white/10 border border-white/15 rounded-xl whitespace-nowrap shrink-0 cursor-not-allowed opacity-75"
                >
                  <Lock className="w-3.5 h-3.5" />
                  Hapus Semua
                </button>
              </>
            ) : (
              <>
                {canEdit && (
                  <button
                    type="button"
                    onClick={openAdd}
                    disabled={!effectiveClassId}
                    className="inline-flex items-center gap-1.5 px-3.5 py-2 text-xs font-bold text-teal-950 bg-white hover:bg-emerald-50 disabled:opacity-50 rounded-xl shadow-xs transition-colors whitespace-nowrap shrink-0 cursor-pointer"
                  >
                    <Plus className="w-4 h-4" />
                    Tambah Jadwal
                  </button>
                )}
                <button
                  type="button"
                  onClick={handleExportExcel}
                  className="inline-flex items-center gap-1.5 px-3 py-2 text-xs font-semibold text-white bg-white/15 hover:bg-white/25 border border-white/25 rounded-xl transition-colors whitespace-nowrap shrink-0 cursor-pointer"
                >
                  <Download className="w-3.5 h-3.5" />
                  Ekspor Excel
                </button>
                <button
                  type="button"
                  onClick={handlePrint}
                  className="inline-flex items-center gap-1.5 px-3 py-2 text-xs font-semibold text-white bg-white/15 hover:bg-white/25 border border-white/25 rounded-xl transition-colors whitespace-nowrap shrink-0 cursor-pointer"
                >
                  <Printer className="w-3.5 h-3.5" />
                  Cetak
                </button>
                {isAdmin && (
                  <button
                    type="button"
                    onClick={() => {
                      setNotice('');
                      setConfirmDeleteAll(true);
                    }}
                    disabled={schedules.length === 0 || deletingAll}
                    className="inline-flex items-center gap-1.5 px-3 py-2 text-xs font-semibold text-white bg-rose-500/85 hover:bg-rose-600 border border-rose-300/40 disabled:opacity-50 rounded-xl shadow-xs transition-colors whitespace-nowrap shrink-0 cursor-pointer"
                  >
                    <Trash2 className="w-3.5 h-3.5" />
                    Hapus Semua
                  </button>
                )}
              </>
            )}
          </div>
        </div>
      </section>

      {isReadOnly && (
        <div className="bg-amber-50/90 border border-amber-200 rounded-2xl px-4 py-2.5 flex items-center gap-2.5 text-xs text-amber-900 shadow-2xs no-print">
          <Lock className="w-4 h-4 text-amber-600 shrink-0" />
          <span>
            <strong>Mode Lihat Saja (Akun Siswa &amp; Sekretaris):</strong> Seluruh tombol fungsi pada Jadwal Pelajaran dikunci, <strong>kecuali tombol nama hari (Senin–Sabtu)</strong> yang tetap aktif untuk melihat jadwal harian.
          </span>
        </div>
      )}

      {/* Compact Colorful Summary KPI Strip */}
      <section className="grid grid-cols-2 lg:grid-cols-4 gap-2.5 cbt-fade-up cbt-stagger-1 no-print">
        <div className="rounded-xl border border-teal-200/90 bg-gradient-to-br from-teal-50 via-emerald-50/80 to-cyan-50/70 px-3.5 py-2.5 flex items-center justify-between gap-2">
          <div>
            <div className="text-[11px] font-semibold text-teal-800">Total Sesi Kelas</div>
            <div className="text-lg sm:text-xl font-bold text-teal-950 font-mono tabular-nums leading-tight">
              {classSchedules.length}
            </div>
            <div className="text-[11px] text-teal-800/80 truncate">
              {currentClass?.name || 'Pilih kelas'} · seminggu
            </div>
          </div>
          <span className="p-2 rounded-lg bg-gradient-to-br from-teal-500 to-emerald-600 text-white shrink-0">
            <CalendarDays className="w-4 h-4" />
          </span>
        </div>

        <div className="rounded-xl border border-indigo-200/90 bg-gradient-to-br from-indigo-50 via-blue-50/80 to-sky-50/70 px-3.5 py-2.5 flex items-center justify-between gap-2">
          <div>
            <div className="text-[11px] font-semibold text-indigo-800">Sesi Hari {selectedDay}</div>
            <div className="text-lg sm:text-xl font-bold text-indigo-950 font-mono tabular-nums leading-tight">
              {filteredSchedules.length}
            </div>
            <div className="text-[11px] text-indigo-800/80 truncate">
              Jam pelajaran aktif
            </div>
          </div>
          <span className="p-2 rounded-lg bg-gradient-to-br from-indigo-500 to-blue-600 text-white shrink-0">
            <Clock className="w-4 h-4" />
          </span>
        </div>

        <div className="rounded-xl border border-amber-200/90 bg-gradient-to-br from-amber-50 via-orange-50/80 to-yellow-50/70 px-3.5 py-2.5 flex items-center justify-between gap-2">
          <div>
            <div className="text-[11px] font-semibold text-amber-800">Mata Pelajaran</div>
            <div className="text-lg sm:text-xl font-bold text-amber-950 font-mono tabular-nums leading-tight">
              {uniqueSubjectsCount}
            </div>
            <div className="text-[11px] text-amber-800/80 truncate">
              Mapel terjadwal di kelas
            </div>
          </div>
          <span className="p-2 rounded-lg bg-gradient-to-br from-amber-500 to-orange-500 text-white shrink-0">
            <BookOpen className="w-4 h-4" />
          </span>
        </div>

        <div className="rounded-xl border border-violet-200/90 bg-gradient-to-br from-violet-50 via-purple-50/80 to-fuchsia-50/70 px-3.5 py-2.5 flex items-center justify-between gap-2">
          <div>
            <div className="text-[11px] font-semibold text-violet-800">Guru Pengampu</div>
            <div className="text-lg sm:text-xl font-bold text-violet-950 font-mono tabular-nums leading-tight">
              {uniqueTeachersCount}
            </div>
            <div className="text-[11px] text-violet-800/80 truncate">
              Tenaga pengajar aktif
            </div>
          </div>
          <span className="p-2 rounded-lg bg-gradient-to-br from-violet-500 to-fuchsia-600 text-white shrink-0">
            <UserCheck className="w-4 h-4" />
          </span>
        </div>
      </section>

      {/* Filter Kelas & Hari KBM Bar */}
      <section className="bg-white border border-teal-200/80 rounded-2xl p-3.5 sm:p-4 space-y-3 shadow-xs cbt-fade-up cbt-stagger-2 no-print">
        <div className="flex flex-col md:flex-row md:items-end justify-between gap-3">
          <div className="flex flex-wrap items-end gap-2.5">
            <div className="flex flex-col gap-1">
              <label
                htmlFor="schedule-grade-level"
                className="text-[11px] font-semibold text-slate-600 inline-flex items-center gap-1"
              >
                <span>Tingkat Kelas</span>
                {lockClassSelection && (
                  <span className="inline-flex items-center gap-0.5 text-[10px] font-semibold text-amber-800 bg-amber-50 border border-amber-200 px-1.5 py-0.5 rounded-md">
                    <Lock className="w-2.5 h-2.5" />
                    Terkunci
                  </span>
                )}
              </label>
              <select
                id="schedule-grade-level"
                value={effectiveGradeLevel}
                disabled={lockClassSelection}
                onChange={(e) => {
                  const nextGrade = e.target.value;
                  setSelectedGradeLevel(nextGrade);
                  const nextList = classes.filter(
                    (c) => (c.gradeLevel?.trim() || 'Lainnya') === nextGrade
                  );
                  if (nextList.length > 0 && !nextList.some((c) => c.id === selectedClassId)) {
                    setSelectedClassId(nextList[0].id);
                  }
                }}
                aria-label="Pilih Kelas Tingkat Jadwal"
                className="px-3 py-1.5 text-xs font-semibold border border-teal-200 rounded-xl bg-teal-50/40 text-slate-800 disabled:bg-slate-100 disabled:text-slate-600 disabled:opacity-80 focus:outline-none focus:ring-2 focus:ring-teal-500 min-w-[145px]"
              >
                {gradeLevelOptions.map((lvl) => (
                  <option key={lvl} value={lvl}>
                    {lvl}
                  </option>
                ))}
              </select>
            </div>

            <div className="flex flex-col gap-1">
              <label
                htmlFor="schedule-class-choice"
                className="text-[11px] font-semibold text-slate-600 inline-flex items-center gap-1"
              >
                <span>Pilih Kelas</span>
                {lockClassSelection && (
                  <span className="inline-flex items-center gap-0.5 text-[10px] font-semibold text-amber-800 bg-amber-50 border border-amber-200 px-1.5 py-0.5 rounded-md">
                    <Lock className="w-2.5 h-2.5" />
                    Terkunci
                  </span>
                )}
              </label>
              <select
                id="schedule-class-choice"
                value={effectiveClassId}
                onChange={(e) => setSelectedClassId(e.target.value)}
                disabled={lockClassSelection || classesByGrade.length === 0}
                aria-label="Pilih Kelas Jadwal"
                className="px-3 py-1.5 text-xs font-semibold border border-teal-200 rounded-xl bg-teal-50/40 text-slate-800 disabled:bg-slate-100 disabled:text-slate-600 disabled:opacity-80 focus:outline-none focus:ring-2 focus:ring-teal-500 min-w-[165px]"
              >
                {classesByGrade.length === 0 && <option value="">Belum ada kelas</option>}
                {classesByGrade.map((c) => (
                  <option key={c.id} value={c.id}>
                    {c.name} ({c.gradeLevel})
                  </option>
                ))}
              </select>
            </div>
          </div>

          <div className="relative w-full md:w-72">
            <Search className="w-3.5 h-3.5 text-teal-600 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" />
            <input
              type="text"
              value={searchQuery}
              onChange={(e) => setSearchQuery(e.target.value)}
              placeholder="Cari mapel, guru, atau ruangan..."
              className="w-full pl-8 pr-3 py-1.5 text-xs border border-slate-200 rounded-xl bg-slate-50/70 focus:bg-white focus:outline-none focus:ring-2 focus:ring-teal-500 transition-colors"
            />
          </div>
        </div>

        <div className="pt-2.5 border-t border-slate-100 flex flex-wrap items-center justify-between gap-2">
          <div className="flex flex-wrap items-center gap-1.5">
            {DAYS.map((day) => {
              const isSelected = selectedDay === day;
              const count = dayCounts[day];
              return (
                <button
                  key={day}
                  type="button"
                  onClick={() => setSelectedDay(day)}
                  className={`inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-bold rounded-xl transition-all whitespace-nowrap shrink-0 cursor-pointer ${
                    isSelected
                      ? DAY_THEMES[day].activeBtn
                      : 'bg-slate-50 hover:bg-slate-100 text-slate-700 border border-slate-200/80'
                  }`}
                >
                  <span>{day}</span>
                  <span
                    className={`font-mono tabular-nums text-[10px] px-1.5 py-0.5 rounded-md ${
                      isSelected ? 'bg-white/25 text-white' : 'bg-white text-slate-600 border border-slate-200/70'
                    }`}
                  >
                    {count}
                  </span>
                </button>
              );
            })}
          </div>
        </div>
      </section>

      {confirmDeleteAll && isAdmin && !isReadOnly && (
        <div className="bg-rose-50 border border-rose-200 rounded-2xl p-3.5 sm:px-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2.5 shadow-xs">
          <div className="text-xs text-rose-900">
            <span className="font-bold">Konfirmasi Hapus Semua Jadwal Pelajaran KBM: </span>
            Seluruh {schedules.length} sesi jadwal pelajaran di semua kelas dan hari akan dihapus.
            Tindakan ini dapat dipulihkan melalui Arsip Data Terhapus.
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

      {notice && (
        <div
          className={`rounded-xl border px-4 py-2.5 text-xs flex items-center justify-between gap-3 ${
            noticeTone === 'success'
              ? 'bg-emerald-50 border-emerald-200 text-emerald-900'
              : 'bg-rose-50 border-rose-200 text-rose-900'
          }`}
        >
          <span className="font-medium">{notice}</span>
          <button
            type="button"
            onClick={() => setNotice('')}
            className="text-xs font-semibold underline cursor-pointer shrink-0"
          >
            Tutup
          </button>
        </div>
      )}

      {/* Colorful Schedule Table */}
      <section className={`bg-white border ${dayTheme.border} rounded-2xl overflow-hidden shadow-xs cbt-fade-up cbt-stagger-3`}>
        <div className={`px-4 py-3 bg-gradient-to-r ${dayTheme.headerGrad} text-white flex flex-wrap items-center justify-between gap-2.5`}>
          <div>
            <h3 className="text-sm sm:text-base font-bold text-white leading-tight">
              Jadwal Hari {selectedDay} — {currentClass?.name || 'Kelas'}
            </h3>
            <p className="text-[11px] text-white/85 mt-0.5">
              Daftar jam pelajaran dan guru pengampu yang bertugas pada hari {selectedDay}.
            </p>
          </div>
          <span className="text-xs font-mono font-bold tabular-nums px-2.5 py-1 rounded-lg bg-white/20 text-white border border-white/25 whitespace-nowrap">
            {filteredSchedules.length} Sesi Pelajaran
          </span>
        </div>

        <div className="overflow-x-auto">
          <table className="w-full text-sm">
            <thead>
              <tr className="border-b border-slate-100 bg-slate-50/90 text-left text-xs font-semibold text-slate-700">
                <th className="py-2.5 px-3.5 text-center w-12">No</th>
                <th className="py-2.5 px-3.5 w-40 whitespace-nowrap">Waktu (Jam)</th>
                <th className="py-2.5 px-3.5 min-w-[200px]">Mata Pelajaran</th>
                <th className="py-2.5 px-3.5 min-w-[180px]">Guru Pengampu</th>
                <th className="py-2.5 px-3.5 w-36 whitespace-nowrap">Ruangan</th>
                {(canEdit || isReadOnly) && (
                  <th className="py-2.5 px-3.5 text-center w-24 no-print">Aksi</th>
                )}
              </tr>
            </thead>
            <tbody className="divide-y divide-slate-100">
              {filteredSchedules.map((item, idx) => {
                const swatch = getSubjectSwatch(item.subject);
                return (
                  <tr key={item.id} className={`${dayTheme.rowHover} transition-colors`}>
                    <td className="py-2.5 px-3.5 text-center">
                      <span
                        className={`inline-flex items-center justify-center w-6 h-6 rounded-lg text-[11px] font-bold font-mono tabular-nums ${swatch.numBg}`}
                      >
                        {idx + 1}
                      </span>
                    </td>
                    <td className="py-2.5 px-3.5 whitespace-nowrap">
                      <span
                        className={`inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg border font-mono tabular-nums text-xs font-bold ${dayTheme.timeText}`}
                      >
                        <Clock className="w-3 h-3 shrink-0" />
                        {item.timeSlot}
                      </span>
                    </td>
                    <td className="py-2.5 px-3.5">
                      <div className="flex items-center gap-2.5">
                        <span
                          className={`w-7 h-7 rounded-lg flex items-center justify-center shrink-0 shadow-2xs ${swatch.iconBg}`}
                        >
                          <BookOpen className="w-3.5 h-3.5" />
                        </span>
                        <span className="font-bold text-slate-900 text-xs sm:text-sm">
                          {item.subject}
                        </span>
                      </div>
                    </td>
                    <td className="py-2.5 px-3.5 text-xs sm:text-sm font-medium text-slate-700">
                      {item.teacherName}
                    </td>
                    <td className="py-2.5 px-3.5 whitespace-nowrap">
                      <span className="inline-flex items-center gap-1 text-xs font-mono text-slate-700 bg-slate-100/90 px-2 py-0.5 rounded-md">
                        <MapPin className="w-3 h-3 text-slate-500 shrink-0" />
                        {item.room}
                      </span>
                    </td>
                    {(canEdit || isReadOnly) && (
                      <td className="py-2.5 px-3.5 text-center no-print">
                        <div className="flex items-center justify-center gap-1">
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
                                onClick={() => openEdit(item)}
                                title="Edit Jadwal"
                                className="p-1.5 text-indigo-600 hover:bg-indigo-50 rounded-lg transition-colors cursor-pointer"
                              >
                                <Edit3 className="w-4 h-4" />
                              </button>
                              <button
                                type="button"
                                onClick={() => handleDelete(item)}
                                title="Hapus Jadwal"
                                className="p-1.5 text-rose-600 hover:bg-rose-50 rounded-lg transition-colors cursor-pointer"
                              >
                                <Trash2 className="w-4 h-4" />
                              </button>
                            </>
                          )}
                        </div>
                      </td>
                    )}
                  </tr>
                );
              })}
              {filteredSchedules.length === 0 && (
                <tr>
                  <td
                    colSpan={canEdit || isReadOnly ? 6 : 5}
                    className="py-10 px-4 text-center"
                  >
                    <div className="w-11 h-11 rounded-2xl bg-gradient-to-br from-teal-500 to-emerald-500 text-white flex items-center justify-center mx-auto mb-2.5 shadow-sm">
                      <CalendarDays className="w-5 h-5" />
                    </div>
                    <div className="text-sm font-bold text-slate-900">
                      Belum ada jadwal pelajaran untuk hari {selectedDay} di kelas {currentClass?.name || ''}
                    </div>
                    <p className="text-xs text-slate-500 mt-1">
                      {searchQuery.trim()
                        ? 'Coba ubah kata kunci pencarian atau pilih hari KBM lainnya.'
                        : 'Tambahkan sesi pelajaran baru untuk menyusun jadwal kelas ini.'}
                    </p>
                    {(canEdit || isReadOnly) && effectiveClassId && !searchQuery.trim() && (
                      isReadOnly ? (
                        <button
                          type="button"
                          disabled
                          title={lockTooltip}
                          className="mt-3 inline-flex items-center gap-1.5 px-3.5 py-1.5 text-xs font-semibold text-slate-400 bg-slate-100 border border-slate-200 rounded-xl cursor-not-allowed opacity-75"
                        >
                          <Lock className="w-3.5 h-3.5" />
                          Tambah Jadwal Hari {selectedDay}
                        </button>
                      ) : (
                        <button
                          type="button"
                          onClick={openAdd}
                          className="mt-3 inline-flex items-center gap-1.5 px-3.5 py-1.5 text-xs font-semibold text-white bg-gradient-to-r from-teal-600 to-emerald-600 hover:from-teal-700 hover:to-emerald-700 rounded-xl shadow-xs cursor-pointer"
                        >
                          <Plus className="w-3.5 h-3.5" />
                          Tambah Jadwal Hari {selectedDay}
                        </button>
                      )
                    )}
                  </td>
                </tr>
              )}
            </tbody>
          </table>
        </div>
      </section>

      {/* Modal Add / Edit */}
      {showModal && canEdit && (
        <div className="fixed inset-0 z-50 bg-slate-900/35 backdrop-blur-xs flex items-center justify-center p-4 no-print">
          <div className="bg-white border border-slate-200 rounded-2xl max-w-lg w-full overflow-hidden shadow-xl animate-in fade-in zoom-in-95 duration-150">
            <div className="px-5 py-3.5 bg-gradient-to-r from-teal-600 to-emerald-600 text-white flex items-center justify-between">
              <h3 className="text-sm sm:text-base font-bold">
                {editingId ? 'Edit Jadwal Pelajaran' : 'Tambah Jadwal Pelajaran'} — {selectedDay} ({currentClass?.name})
              </h3>
              <button
                type="button"
                onClick={() => setShowModal(false)}
                className="p-1 text-white/80 hover:text-white rounded-lg transition-colors cursor-pointer"
              >
                <X className="w-5 h-5" />
              </button>
            </div>

            <form onSubmit={handleSubmit} className="p-5 space-y-3.5">
              {error && (
                <div className="text-xs font-medium text-rose-800 bg-rose-50 border border-rose-200 rounded-xl px-3 py-2">
                  {error}
                </div>
              )}

              <div>
                <label className="block text-xs font-semibold text-slate-700 mb-1">
                  Waktu / Jam Pelajaran
                </label>
                <input
                  type="text"
                  required
                  value={timeSlot}
                  onChange={(e) => setTimeSlot(e.target.value)}
                  placeholder="Contoh: 07:00 - 08:30 (Jam Ke 1-2)"
                  className="w-full px-3 py-2 text-xs font-mono border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-teal-500"
                />
              </div>

              <div>
                <label className="block text-xs font-semibold text-slate-700 mb-1">
                  Mata Pelajaran
                </label>
                <select
                  value={subjectName}
                  onChange={(e) => {
                    const val = e.target.value;
                    setSubjectName(val);
                    const matchedSubj = subjects.find((s) => s.name === val);
                    if (matchedSubj?.teacherName) {
                      setTeacherName(matchedSubj.teacherName);
                    }
                  }}
                  className="w-full px-3 py-2 text-xs font-semibold border border-slate-300 rounded-xl bg-white focus:outline-none focus:ring-2 focus:ring-teal-500"
                >
                  {subjects.map((s) => (
                    <option key={s.id} value={s.name}>
                      {s.name} ({s.group})
                    </option>
                  ))}
                  {!subjects.some((s) => s.name === subjectName) && (
                    <option value={subjectName}>{subjectName}</option>
                  )}
                </select>
              </div>

              <div>
                <label className="block text-xs font-semibold text-slate-700 mb-1">
                  Guru Pengampu
                </label>
                <input
                  type="text"
                  required
                  value={teacherName}
                  onChange={(e) => setTeacherName(e.target.value)}
                  placeholder="Nama lengkap guru pengampu..."
                  className="w-full px-3 py-2 text-xs border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-teal-500"
                />
              </div>

              <div>
                <label className="block text-xs font-semibold text-slate-700 mb-1">
                  Ruangan
                </label>
                <input
                  type="text"
                  required
                  value={room}
                  onChange={(e) => setRoom(e.target.value)}
                  placeholder="Contoh: Ruang X-A / Lab Komputer"
                  className="w-full px-3 py-2 text-xs border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-teal-500"
                />
              </div>

              <div className="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
                <button
                  type="button"
                  onClick={() => setShowModal(false)}
                  className="px-4 py-2 text-xs font-semibold text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-xl cursor-pointer"
                >
                  Batal
                </button>
                <button
                  type="submit"
                  disabled={saving}
                  className="inline-flex items-center gap-1.5 px-4 py-2 text-xs font-semibold text-white bg-gradient-to-r from-teal-600 to-emerald-600 hover:from-teal-700 hover:to-emerald-700 disabled:opacity-50 rounded-xl shadow-xs cursor-pointer"
                >
                  <Check className="w-4 h-4" />
                  {saving ? 'Menyimpan...' : 'Simpan Jadwal'}
                </button>
              </div>
            </form>
          </div>
        </div>
      )}

      <ConfirmDeleteModal
        open={Boolean(deleteTarget) && !isReadOnly}
        title="Hapus Sesi Jadwal Pelajaran"
        itemName={
          deleteTarget
            ? `${deleteTarget.day} · ${deleteTarget.timeSlot} (${deleteTarget.subject})`
            : undefined
        }
        message="Apakah Anda yakin ingin menghapus jadwal pelajaran ini?"
        loading={deletingSingle}
        onCancel={() => {
          if (!deletingSingle) setDeleteTarget(null);
        }}
        onConfirm={confirmDeleteSchedule}
      />
    </div>
  );
}
