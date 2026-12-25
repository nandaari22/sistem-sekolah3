import { useMemo } from 'react';
import {
  ArrowRight,
  Award,
  BarChart3,
  CalendarCheck2,
  CheckCircle2,
  ClipboardCheck,
  Crown,
  GraduationCap,
  MessageSquareHeart,
  ShieldAlert,
  Trophy,
  Users,
  Wifi,
  WifiOff,
} from 'lucide-react';
import type {
  MenuKey,
  SchoolState,
  Student,
  UserRole,
} from '../types.ts';

interface DashboardViewProps {
  state: SchoolState;
  role: UserRole;
  isAdmin?: boolean;
  onNavigate: (menu: MenuKey) => void;
  canNavigate?: (menu: MenuKey) => boolean;
}

const RANK_STYLES = [
  {
    card: 'bg-gradient-to-br from-amber-100/90 via-yellow-50 to-orange-50/90 border-amber-300 hover:border-amber-400',
    medal: 'bg-gradient-to-br from-amber-500 to-orange-500 text-white shadow-xs',
    bar: 'bg-gradient-to-r from-amber-500 to-orange-500',
    score: 'text-amber-900',
    label: 'Juara 1',
  },
  {
    card: 'bg-gradient-to-br from-sky-100/80 via-blue-50 to-indigo-50/80 border-sky-300 hover:border-sky-400',
    medal: 'bg-gradient-to-br from-sky-500 to-blue-600 text-white shadow-xs',
    bar: 'bg-gradient-to-r from-sky-500 to-blue-600',
    score: 'text-sky-900',
    label: 'Juara 2',
  },
  {
    card: 'bg-gradient-to-br from-orange-100/80 via-amber-50/80 to-rose-50/80 border-orange-300 hover:border-orange-400',
    medal: 'bg-gradient-to-br from-orange-500 to-rose-500 text-white shadow-xs',
    bar: 'bg-gradient-to-r from-orange-500 to-rose-500',
    score: 'text-orange-900',
    label: 'Juara 3',
  },
  {
    card: 'bg-gradient-to-br from-indigo-50/90 via-white to-violet-50/80 border-indigo-200 hover:border-indigo-300',
    medal: 'bg-gradient-to-br from-indigo-500 to-violet-600 text-white',
    bar: 'bg-gradient-to-r from-indigo-500 to-violet-500',
    score: 'text-indigo-900',
    label: '4',
  },
  {
    card: 'bg-gradient-to-br from-teal-50/90 via-white to-emerald-50/80 border-teal-200 hover:border-teal-300',
    medal: 'bg-gradient-to-br from-teal-500 to-emerald-600 text-white',
    bar: 'bg-gradient-to-r from-teal-500 to-emerald-500',
    score: 'text-teal-900',
    label: '5',
  },
];

const LEVEL_HEADER_STYLES = [
  'from-indigo-600 to-blue-600',
  'from-teal-600 to-emerald-600',
  'from-violet-600 to-fuchsia-600',
  'from-sky-600 to-cyan-600',
];

const VIOLATION_HEADER_STYLES = [
  'bg-gradient-to-r from-rose-500 to-orange-500 text-white',
  'bg-gradient-to-r from-pink-600 to-rose-500 text-white',
  'bg-gradient-to-r from-amber-500 to-rose-500 text-white',
  'bg-gradient-to-r from-red-600 to-amber-500 text-white',
];

export function DashboardView({
  state,
  role,
  isAdmin = false,
  onNavigate,
  canNavigate,
}: DashboardViewProps) {
  const today = new Date().toISOString().slice(0, 10);
  const formattedToday = new Date().toLocaleDateString('id-ID', {
    weekday: 'long',
    day: 'numeric',
    month: 'long',
    year: 'numeric',
  });

  const allowNav = (menu: MenuKey) => (canNavigate ? canNavigate(menu) : true);

  const students = state?.students || [];
  const absences = state?.absences || [];
  const fullAttendance = state?.fullAttendance || [];
  const curhat = state?.curhat || [];
  const homeroomTeachers = state?.homeroomTeachers || [];
  const classes = state?.classes || [];
  const disciplineRecords = state?.disciplineRecords || [];

  const activeStudents = students.filter((s) => s.status === 'Aktif');
  const todayAbsences = absences.filter((a) => a.date === today);
  const todayFullClasses = fullAttendance.filter((f) => f.date === today);
  const pendingCurhat = curhat.filter((c) => c.status === 'Menunggu');

  const sakitCount = todayAbsences.filter((a) => a.status === 'Sakit').length;
  const izinCount = todayAbsences.filter((a) => a.status === 'Izin').length;
  const alphaCount = todayAbsences.filter((a) => a.status === 'Alpha').length;

  const uniqueAbsentStudentCount = new Set(
    todayAbsences.map((a) => a.studentId || `${a.classId}-${a.id}`)
  ).size;
  const presentTodayCount = Math.max(0, activeStudents.length - uniqueAbsentStudentCount);
  const attendanceRate =
    activeStudents.length > 0
      ? Math.max(0, Math.min(100, Math.round((presentTodayCount / activeStudents.length) * 1000) / 10))
      : 100;

  const ringRadius = 40;
  const ringCircumference = 2 * Math.PI * ringRadius;
  const ringDashOffset = ringCircumference - (attendanceRate / 100) * ringCircumference;

  const teacherByClassId = new Map<string, string>();
  for (const t of homeroomTeachers) {
    if (t.classId) teacherByClassId.set(t.classId, t.name);
  }

  const classStats = classes.map((cls) => {
    const classStudents = activeStudents.filter((s) => s.classId === cls.id);
    const absToday = todayAbsences.filter((a) => a.classId === cls.id);
    const sCount = absToday.filter((a) => a.status === 'Sakit').length;
    const iCount = absToday.filter((a) => a.status === 'Izin').length;
    const aCount = absToday.filter((a) => a.status === 'Alpha').length;
    const isFullToday = todayFullClasses.some((f) => f.classId === cls.id);
    const studentCount = classStudents.length;
    const absTodayCount = absToday.length;
    const absentPct =
      studentCount > 0 ? Math.round((absTodayCount / studentCount) * 1000) / 10 : 0;
    const waliName =
      teacherByClassId.get(cls.id) || cls.homeroomTeacher?.trim() || '—';

    return {
      cls,
      waliName,
      studentCount,
      absTodayCount,
      sCount,
      iCount,
      aCount,
      isFullToday,
      absentPct,
    };
  });

  const classesWithAbsences = classStats
    .filter((c) => c.absTodayCount > 0)
    .sort((a, b) => {
      if (b.absTodayCount !== a.absTodayCount) return b.absTodayCount - a.absTodayCount;
      if (b.aCount !== a.aCount) return b.aCount - a.aCount;
      return a.cls.name.localeCompare(b.cls.name, 'id', {
        numeric: true,
        sensitivity: 'base',
      });
    });

  const top6AbsenceClasses = classesWithAbsences.slice(0, 6);
  const maxTopAbsence = top6AbsenceClasses[0]?.absTodayCount || 1;
  const recordedClassesCount = classStats.filter(
    (c) => c.absTodayCount > 0 || c.isFullToday
  ).length;
  const unrecordedClassesCount = Math.max(0, classes.length - recordedClassesCount);

  const studentSemAvgMap = useMemo(() => {
    const map = new Map<string, number>();
    for (const sc of state?.semesterScores || []) {
      const vals = Object.values(sc.scores).filter(
        (v): v is number => typeof v === 'number' && !Number.isNaN(v)
      );
      if (vals.length > 0) {
        map.set(sc.studentId, vals.reduce((a, b) => a + b, 0) / vals.length);
      }
    }
    return map;
  }, [state?.semesterScores]);

  const gradeLevelRankings = useMemo(() => {
    const parseOrder = (label: string): number => {
      const upper = label.toUpperCase();
      const roman = upper.match(/\b(XII|XI|X|IX|VIII|VII)\b/);
      if (roman) {
        const m: Record<string, number> = { VII: 7, VIII: 8, IX: 9, X: 10, XI: 11, XII: 12 };
        return m[roman[1]] ?? 99;
      }
      const num = upper.match(/\b(12|11|10|9|8|7)\b/);
      return num ? Number(num[1]) : 999;
    };

    const levels = Array.from(
      new Set(classes.map((c) => c.gradeLevel?.trim() || 'Lainnya'))
    ).sort((a, b) => {
      const diff = parseOrder(a) - parseOrder(b);
      if (diff !== 0) return diff;
      return a.localeCompare(b, 'id', { numeric: true });
    });

    const result: Array<{
      level: string;
      topStudents: Array<{ stu: Student; clsName: string; avg: number; rank: number }>;
    }> = [];

    for (const lvl of levels) {
      const lvlClassIds = new Set(
        classes
          .filter((c) => (c.gradeLevel?.trim() || 'Lainnya') === lvl)
          .map((c) => c.id)
      );
      const lvlStudents = activeStudents.filter((s) => lvlClassIds.has(s.classId));
      const ranked = lvlStudents
        .map((stu) => ({
          stu,
          clsName: classes.find((c) => c.id === stu.classId)?.name || 'Kelas',
          avg: studentSemAvgMap.get(stu.id) ?? 0,
        }))
        .filter((item) => item.avg > 0)
        .sort((a, b) => b.avg - a.avg)
        .slice(0, 5)
        .map((item, idx) => ({ ...item, rank: idx + 1 }));

      if (ranked.length > 0) {
        result.push({ level: lvl, topStudents: ranked });
      }
    }
    return result;
  }, [classes, activeStudents, studentSemAvgMap]);

  const topViolationByGradeLevel = useMemo(() => {
    const parseGradeOrder = (label: string): number => {
      const upper = label.toUpperCase();
      const romanMatch = upper.match(/\b(XII|XI|X|IX|VIII|VII)\b/);
      if (romanMatch) {
        const map: Record<string, number> = { VII: 7, VIII: 8, IX: 9, X: 10, XI: 11, XII: 12 };
        return map[romanMatch[1]] ?? 99;
      }
      const numMatch = upper.match(/\b(12|11|10|9|8|7)\b/);
      if (numMatch) return Number(numMatch[1]);
      return 999;
    };

    const pointMap = new Map<string, number>();
    const incidentMap = new Map<string, number>();
    for (const rec of disciplineRecords) {
      const cur = pointMap.get(rec.studentId) || 0;
      pointMap.set(rec.studentId, cur + (Number(rec.points) || 0));
      incidentMap.set(rec.studentId, (incidentMap.get(rec.studentId) || 0) + 1);
    }

    const classById = new Map(classes.map((c) => [c.id, c]));
    const levels = Array.from(
      new Set(classes.map((c) => c.gradeLevel?.trim() || 'Lainnya'))
    ).sort((a, b) => {
      const orderDiff = parseGradeOrder(a) - parseGradeOrder(b);
      if (orderDiff !== 0) return orderDiff;
      return a.localeCompare(b, 'id', { numeric: true });
    });

    return levels.map((level) => {
      const levelClassIds = new Set(
        classes
          .filter((c) => (c.gradeLevel?.trim() || 'Lainnya') === level)
          .map((c) => c.id)
      );
      const levelStudents = activeStudents.filter((s) => levelClassIds.has(s.classId));
      const rankedAll = levelStudents
        .map((stu) => ({
          stu,
          clsName: classById.get(stu.classId)?.name || 'Kelas',
          points: pointMap.get(stu.id) || 0,
          incidents: incidentMap.get(stu.id) || 0,
        }))
        .filter((item) => item.points > 0)
        .sort((a, b) => {
          if (b.points !== a.points) return b.points - a.points;
          if (b.incidents !== a.incidents) return b.incidents - a.incidents;
          return a.stu.name.localeCompare(b.stu.name, 'id');
        });

      const totalPoints = rankedAll.reduce((sum, item) => sum + item.points, 0);
      const topStudents = rankedAll.slice(0, 5).map((item, idx) => ({
        ...item,
        rank: idx + 1,
      }));

      return {
        level,
        totalPoints,
        maxPoints: topStudents[0]?.points || 1,
        violatorCount: rankedAll.length,
        topStudents,
      };
    });
  }, [disciplineRecords, activeStudents, classes]);

  const hasAnyViolations = topViolationByGradeLevel.some((g) => g.topStudents.length > 0);

  const allQuickActions: Array<{
    menu: MenuKey;
    label: string;
    desc: string;
    icon: typeof BarChart3;
    tileClass: string;
    iconClass: string;
  }> = [
    {
      menu: 'absensi-status-hari-ini',
      label: 'Status Kelas',
      desc: 'Pantau hari ini',
      icon: CalendarCheck2,
      tileClass: 'bg-gradient-to-br from-indigo-50 to-blue-50/80 border-indigo-200/80 hover:border-indigo-400 text-indigo-950',
      iconClass: 'bg-gradient-to-br from-indigo-500 to-blue-600 text-white',
    },
    {
      menu: 'absensi-ketidakhadiran',
      label: 'Catat Absensi',
      desc: 'Sakit, izin, alpha',
      icon: ClipboardCheck,
      tileClass: 'bg-gradient-to-br from-amber-50 to-orange-50/80 border-amber-200/80 hover:border-amber-400 text-amber-950',
      iconClass: 'bg-gradient-to-br from-amber-500 to-orange-500 text-white',
    },
    {
      menu: 'absensi-masuk-semua',
      label: 'Masuk Semua',
      desc: 'Hadir penuh 100%',
      icon: CheckCircle2,
      tileClass: 'bg-gradient-to-br from-emerald-50 to-teal-50/80 border-emerald-200/80 hover:border-emerald-400 text-emerald-950',
      iconClass: 'bg-gradient-to-br from-emerald-500 to-teal-600 text-white',
    },
    {
      menu: 'raport-semester-peringkat' as MenuKey,
      label: 'Peringkat Global',
      desc: 'Raport semester',
      icon: Trophy,
      tileClass: 'bg-gradient-to-br from-violet-50 to-fuchsia-50/80 border-violet-200/80 hover:border-violet-400 text-violet-950',
      iconClass: 'bg-gradient-to-br from-violet-500 to-fuchsia-600 text-white',
    },
    {
      menu: 'kedisiplinan-point' as MenuKey,
      label: 'Poin Pelanggaran',
      desc: 'Rekap tata tertib',
      icon: ShieldAlert,
      tileClass: 'bg-gradient-to-br from-rose-50 to-orange-50/80 border-rose-200/80 hover:border-rose-400 text-rose-950',
      iconClass: 'bg-gradient-to-br from-rose-500 to-orange-500 text-white',
    },
    {
      menu: 'curhat-daftar',
      label: 'Ruang Curhat',
      desc: 'Aspirasi siswa',
      icon: MessageSquareHeart,
      tileClass: 'bg-gradient-to-br from-pink-50 to-rose-50/80 border-pink-200/80 hover:border-pink-400 text-pink-950',
      iconClass: 'bg-gradient-to-br from-pink-500 to-rose-600 text-white',
    },
  ];
  const quickActions = allQuickActions.filter((item) => allowNav(item.menu));

  return (
    <div className="space-y-3.5">
      {/* Hero Summary Band with Live Attendance Ring */}
      <section className="relative overflow-hidden bg-gradient-to-br from-indigo-600 via-violet-600 to-teal-500 cbt-animated-gradient text-white rounded-2xl p-4 lg:px-5 lg:py-4 shadow-md cbt-fade-up">
        <div
          aria-hidden="true"
          className="pointer-events-none absolute -right-14 -top-16 w-72 h-72 rounded-full bg-cyan-300/25 blur-3xl cbt-float-orb"
        />
        <div
          aria-hidden="true"
          className="pointer-events-none absolute right-52 -bottom-24 w-64 h-64 rounded-full bg-rose-400/25 blur-3xl cbt-float-orb-reverse"
        />
        <div
          aria-hidden="true"
          className="pointer-events-none absolute -left-12 -bottom-16 w-52 h-52 rounded-full bg-amber-300/20 blur-3xl cbt-float-orb"
        />

        <div className="relative flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
          <div className="space-y-1.5 max-w-3xl">
            <div className="flex flex-wrap items-center gap-2.5">
              <p className="text-xs font-medium text-indigo-100">
                {role === 'guru' ? 'Workspace Administrasi Guru' : 'Portal Belajar Siswa'} ·{' '}
                {formattedToday}
              </p>
              {isAdmin &&
                state.autoBackupSettings?.enabled &&
                (state.autoBackupSettings.connectionStatus === 'connected' ? (
                  <span
                    role="status"
                    title={state.autoBackupSettings.lastStatusMessage || 'Backup Otomatis Terhubung'}
                    className="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-md bg-emerald-500 text-white text-[11px] font-bold shadow-xs"
                  >
                    <Wifi className="w-3.5 h-3.5 shrink-0" />
                    <span>Terhubung</span>
                  </span>
                ) : (
                  <span
                    role="status"
                    title={
                      state.autoBackupSettings.lastStatusMessage ||
                      'Backup Otomatis Terputus Hubungan'
                    }
                    className="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-md bg-amber-400 text-amber-950 text-[11px] font-bold shadow-xs"
                  >
                    <WifiOff className="w-3.5 h-3.5 shrink-0" />
                    <span>Terputus Hubungan</span>
                  </span>
                ))}
            </div>

            <h2 className="text-xl sm:text-2xl font-bold text-white tracking-tight text-balance leading-tight">
              {role === 'guru'
                ? 'Ringkasan Operasional Kelas, Absensi & Penilaian'
                : 'Selamat Datang di Portal Belajar & Ruang Aman Siswa'}
            </h2>
            <p className="text-xs sm:text-sm text-indigo-50/90 leading-snug max-w-2xl">
              {role === 'guru'
                ? 'Pantau ketidakhadiran harian, arsip kelas masuk penuh, rekap nilai Tugas 1–7, PH 1–6, katrol STS/SAS, sikap karakter, kedisiplinan siswa, serta aspirasi siswa dalam satu tampilan.'
                : 'Akses modul pembelajaran terbaru dari guru mata pelajaran dan sampaikan cerita atau kendala belajarmu secara aman melalui Ruang Curhat Siswa.'}
            </p>
          </div>

          {/* Real-Data Circular Attendance Ring */}
          <div className="shrink-0 flex items-center gap-3 bg-white/15 backdrop-blur-md border border-white/25 rounded-xl px-3.5 py-2.5 self-start lg:self-center">
            <div className="relative w-[72px] h-[72px] shrink-0">
              <svg viewBox="0 0 100 100" className="w-full h-full -rotate-90" aria-hidden="true">
                <circle
                  cx="50"
                  cy="50"
                  r={ringRadius}
                  fill="none"
                  stroke="rgba(255,255,255,0.22)"
                  strokeWidth="10"
                />
                <circle
                  cx="50"
                  cy="50"
                  r={ringRadius}
                  fill="none"
                  stroke="#6ee7b7"
                  strokeWidth="10"
                  strokeLinecap="round"
                  strokeDasharray={ringCircumference}
                  strokeDashoffset={ringDashOffset}
                  className="transition-all duration-700"
                />
              </svg>
              <div className="absolute inset-0 flex flex-col items-center justify-center text-center">
                <span className="text-sm font-bold font-mono tabular-nums text-white leading-none">
                  {attendanceRate.toFixed(activeStudents.length > 0 && attendanceRate % 1 !== 0 ? 1 : 0)}%
                </span>
                <span className="text-[9px] font-medium text-emerald-100 mt-0.5">Hadir</span>
              </div>
            </div>
            <div className="space-y-0.5 text-left">
              <div className="text-[11px] font-semibold text-white">Kehadiran Hari Ini</div>
              <div className="text-xs font-bold font-mono tabular-nums text-emerald-100">
                {presentTodayCount} / {activeStudents.length} siswa
              </div>
              <div className="text-[11px] text-indigo-100/90 tabular-nums">
                Sakit {sakitCount} · Izin {izinCount} · Alpha {alphaCount}
              </div>
            </div>
          </div>
        </div>
      </section>

      {/* 4-Column Vibrant KPI Row */}
      <section className="grid grid-cols-2 lg:grid-cols-4 gap-2.5">
        <button
          type="button"
          onClick={() => allowNav('kelas') && onNavigate('kelas')}
          className="group relative overflow-hidden text-left bg-gradient-to-br from-indigo-50 via-blue-50/80 to-cyan-50/80 border border-indigo-200/90 hover:border-indigo-400 rounded-xl p-3 sm:p-3.5 flex flex-col justify-between gap-2 transition-all duration-200 hover:-translate-y-0.5 hover:shadow-md cursor-pointer cbt-fade-up cbt-stagger-1"
        >
          <div className="flex items-start justify-between gap-2">
            <span className="text-xs font-semibold text-indigo-900 leading-snug">
              Total Rombongan Belajar
            </span>
            <span className="p-2 rounded-lg bg-gradient-to-br from-indigo-500 to-blue-600 text-white shadow-sm shrink-0 transition-transform duration-200 group-hover:scale-105">
              <GraduationCap className="w-4 h-4" />
            </span>
          </div>
          <div>
            <div className="text-xl sm:text-2xl font-bold text-indigo-950 font-mono tabular-nums leading-tight">
              {classes.length}
            </div>
            <p className="text-[11px] text-indigo-800/80 mt-0.5 tabular-nums">
              {activeStudents.length} siswa aktif terdaftar
            </p>
          </div>
        </button>

        <button
          type="button"
          onClick={() => allowNav('absensi-ketidakhadiran') && onNavigate('absensi-ketidakhadiran')}
          className="group relative overflow-hidden text-left bg-gradient-to-br from-amber-50 via-orange-50/80 to-yellow-50/80 border border-amber-200/90 hover:border-amber-400 rounded-xl p-3 sm:p-3.5 flex flex-col justify-between gap-2 transition-all duration-200 hover:-translate-y-0.5 hover:shadow-md cursor-pointer cbt-fade-up cbt-stagger-2"
        >
          <div className="flex items-start justify-between gap-2">
            <span className="text-xs font-semibold text-amber-900 leading-snug">
              Ketidakhadiran Hari Ini
            </span>
            <span className="p-2 rounded-lg bg-gradient-to-br from-amber-500 to-orange-500 text-white shadow-sm shrink-0 transition-transform duration-200 group-hover:scale-105">
              <Users className="w-4 h-4" />
            </span>
          </div>
          <div>
            <div className="text-xl sm:text-2xl font-bold text-amber-950 font-mono tabular-nums leading-tight">
              {todayAbsences.length}
            </div>
            <p className="text-[11px] text-amber-800/85 mt-0.5 tabular-nums">
              Sakit {sakitCount} · Izin {izinCount} · Alpha {alphaCount}
            </p>
          </div>
        </button>

        <button
          type="button"
          onClick={() => allowNav('absensi-masuk-semua') && onNavigate('absensi-masuk-semua')}
          className="group relative overflow-hidden text-left bg-gradient-to-br from-emerald-50 via-teal-50/80 to-cyan-50/80 border border-emerald-200/90 hover:border-emerald-400 rounded-xl p-3 sm:p-3.5 flex flex-col justify-between gap-2 transition-all duration-200 hover:-translate-y-0.5 hover:shadow-md cursor-pointer cbt-fade-up cbt-stagger-3"
        >
          <div className="flex items-start justify-between gap-2">
            <span className="text-xs font-semibold text-emerald-900 leading-snug">
              Kelas Masuk Semua
            </span>
            <span className="p-2 rounded-lg bg-gradient-to-br from-emerald-500 to-teal-600 text-white shadow-sm shrink-0 transition-transform duration-200 group-hover:scale-105">
              <CheckCircle2 className="w-4 h-4" />
            </span>
          </div>
          <div>
            <div className="text-xl sm:text-2xl font-bold text-emerald-950 font-mono tabular-nums leading-tight">
              {fullAttendance.length}
            </div>
            <p className="text-[11px] text-emerald-800/85 mt-0.5 tabular-nums">
              {todayFullClasses.length} kelas hadir 100% hari ini
            </p>
          </div>
        </button>

        <button
          type="button"
          onClick={() => allowNav('curhat-daftar') && onNavigate('curhat-daftar')}
          className="group relative overflow-hidden text-left bg-gradient-to-br from-rose-50 via-pink-50/80 to-fuchsia-50/80 border border-rose-200/90 hover:border-rose-400 rounded-xl p-3 sm:p-3.5 flex flex-col justify-between gap-2 transition-all duration-200 hover:-translate-y-0.5 hover:shadow-md cursor-pointer cbt-fade-up cbt-stagger-4"
        >
          <div className="flex items-start justify-between gap-2">
            <span className="text-xs font-semibold text-rose-900 leading-snug">
              Antrean Ruang Curhat
            </span>
            <span className="p-2 rounded-lg bg-gradient-to-br from-rose-500 to-pink-600 text-white shadow-sm shrink-0 transition-transform duration-200 group-hover:scale-105">
              <MessageSquareHeart className="w-4 h-4" />
            </span>
          </div>
          <div>
            <div className="text-xl sm:text-2xl font-bold text-rose-950 font-mono tabular-nums leading-tight">
              {pendingCurhat.length}
            </div>
            <p className="text-[11px] text-rose-800/85 mt-0.5 tabular-nums">
              Menunggu balasan · {curhat.length} total pesan
            </p>
          </div>
        </button>
      </section>

      {/* Colorful Quick Navigation Strip */}
      {quickActions.length > 0 && (
        <section className="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-2 cbt-fade-up cbt-stagger-2">
          {quickActions.map((action) => {
            const Icon = action.icon;
            return (
              <button
                key={action.menu}
                type="button"
                onClick={() => onNavigate(action.menu)}
                className={`group flex items-center gap-2 p-2.5 rounded-xl border transition-all duration-150 hover:-translate-y-0.5 hover:shadow-xs cursor-pointer text-left ${action.tileClass}`}
              >
                <span
                  className={`w-8 h-8 rounded-lg flex items-center justify-center shrink-0 shadow-xs transition-transform duration-150 group-hover:scale-105 ${action.iconClass}`}
                >
                  <Icon className="w-4 h-4" />
                </span>
                <div className="min-w-0">
                  <div className="text-xs font-bold truncate leading-tight">{action.label}</div>
                  <div className="text-[10px] opacity-75 truncate">{action.desc}</div>
                </div>
              </button>
            );
          })}
        </section>
      )}

      {/* 1. Status Kelas Hari Ini — Statistik 6 Besar Ketidakhadiran Terbanyak */}
      <section className="bg-white border border-indigo-200/80 rounded-2xl overflow-hidden shadow-xs cbt-fade-up cbt-stagger-2">
        <div className="px-4 py-3 bg-gradient-to-r from-indigo-600 via-blue-600 to-cyan-600 text-white flex flex-wrap items-center justify-between gap-2.5">
          <div className="flex items-start gap-2.5">
            <span className="p-1.5 rounded-lg bg-white/20 text-white shrink-0 mt-0.5">
              <BarChart3 className="w-4 h-4" />
            </span>
            <div>
              <h3 className="text-sm sm:text-base font-bold text-white leading-tight">Status Kelas Hari Ini</h3>
              <p className="text-[11px] text-sky-100 mt-0.5">
                Statistik 6 besar kelas dengan jumlah ketidakhadiran terbanyak · {today}
              </p>
            </div>
          </div>
          <div className="flex flex-wrap items-center gap-2">
            {allowNav('absensi-status-hari-ini') && (
              <button
                type="button"
                onClick={() => onNavigate('absensi-status-hari-ini')}
                className="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-indigo-900 bg-white hover:bg-indigo-50 rounded-lg transition-colors whitespace-nowrap shrink-0 cursor-pointer shadow-xs"
              >
                Detail Status Kelas
                <ArrowRight className="w-3.5 h-3.5" />
              </button>
            )}
            {allowNav('absensi-ketidakhadiran') && (
              <button
                type="button"
                onClick={() => onNavigate('absensi-ketidakhadiran')}
                className="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-amber-950 bg-amber-300 hover:bg-amber-200 rounded-lg transition-colors whitespace-nowrap shrink-0 cursor-pointer shadow-xs"
              >
                Catat Absensi
                <ArrowRight className="w-3.5 h-3.5" />
              </button>
            )}
          </div>
        </div>

        <div className="p-3.5 sm:p-4 space-y-3">
          {/* Ringkasan Statistik Harian */}
          <div className="grid grid-cols-2 lg:grid-cols-4 gap-2">
            <div className="rounded-xl border border-amber-200/90 bg-gradient-to-br from-amber-50 to-orange-50/60 px-3 py-2.5">
              <div className="text-[11px] font-semibold text-amber-800">Total Tidak Hadir</div>
              <div className="mt-0.5 text-xl font-bold text-amber-950 font-mono tabular-nums">
                {todayAbsences.length}
                <span className="ml-1 text-xs font-normal text-amber-800/75">siswa</span>
              </div>
              <div className="mt-0.5 text-[11px] text-amber-900/75 tabular-nums">
                Sakit {sakitCount} · Izin {izinCount} · Alpha {alphaCount}
              </div>
            </div>

            <div className="rounded-xl border border-rose-200/90 bg-gradient-to-br from-rose-50 to-pink-50/60 px-3 py-2.5">
              <div className="text-[11px] font-semibold text-rose-800">Kelas Ada Absen</div>
              <div className="mt-0.5 text-xl font-bold text-rose-950 font-mono tabular-nums">
                {classesWithAbsences.length}
                <span className="ml-1 text-xs font-normal text-rose-800/75">
                  / {classes.length} kelas
                </span>
              </div>
              <div className="mt-0.5 text-[11px] text-rose-900/75 tabular-nums">
                {classes.length > 0
                  ? `${Math.round((classesWithAbsences.length / classes.length) * 100)}% dari rombel`
                  : 'Belum ada rombel'}
              </div>
            </div>

            <div className="rounded-xl border border-emerald-200/90 bg-gradient-to-br from-emerald-50 to-teal-50/60 px-3 py-2.5">
              <div className="text-[11px] font-semibold text-emerald-800">Masuk Semua (100%)</div>
              <div className="mt-0.5 text-xl font-bold text-emerald-950 font-mono tabular-nums">
                {todayFullClasses.length}
                <span className="ml-1 text-xs font-normal text-emerald-800/75">kelas</span>
              </div>
              <div className="mt-0.5 text-[11px] text-emerald-900/75 tabular-nums">
                {classes.length > 0
                  ? `${Math.round((todayFullClasses.length / classes.length) * 100)}% hadir penuh`
                  : 'Belum ada data'}
              </div>
            </div>

            <div className="rounded-xl border border-sky-200/90 bg-gradient-to-br from-sky-50 to-indigo-50/60 px-3 py-2.5">
              <div className="text-[11px] font-semibold text-sky-800">Belum Dicatat</div>
              <div className="mt-0.5 text-xl font-bold text-sky-950 font-mono tabular-nums">
                {unrecordedClassesCount}
                <span className="ml-1 text-xs font-normal text-sky-800/75">kelas</span>
              </div>
              <div className="mt-0.5 text-[11px] text-sky-900/75">Menunggu input hari ini</div>
            </div>
          </div>

          {/* Grafik Batang Statistik 6 Besar */}
          <div className="space-y-2">
            <div className="flex flex-wrap items-center justify-between gap-2">
              <h4 className="text-xs font-bold text-slate-700">
                6 Besar Kelas Tidak Hadir Terbanyak
              </h4>
              <div className="flex items-center gap-3.5 text-[11px] font-semibold text-slate-600">
                <span className="inline-flex items-center gap-1.5">
                  <span className="w-2.5 h-2.5 rounded-sm bg-gradient-to-r from-amber-400 to-orange-400" />
                  Sakit
                </span>
                <span className="inline-flex items-center gap-1.5">
                  <span className="w-2.5 h-2.5 rounded-sm bg-gradient-to-r from-sky-400 to-blue-500" />
                  Izin
                </span>
                <span className="inline-flex items-center gap-1.5">
                  <span className="w-2.5 h-2.5 rounded-sm bg-gradient-to-r from-rose-500 to-red-500" />
                  Alpha
                </span>
              </div>
            </div>

            {top6AbsenceClasses.length > 0 ? (
              <div className="grid grid-cols-1 md:grid-cols-2 gap-2">
                {top6AbsenceClasses.map((item, idx) => {
                  const totalBarPct = Math.max(
                    6,
                    Math.round((item.absTodayCount / maxTopAbsence) * 1000) / 10
                  );
                  const sBar = (item.sCount / item.absTodayCount) * totalBarPct;
                  const iBar = (item.iCount / item.absTodayCount) * totalBarPct;
                  const aBar = (item.aCount / item.absTodayCount) * totalBarPct;

                  const rankBadge =
                    idx === 0
                      ? 'bg-gradient-to-br from-rose-500 to-red-600 text-white'
                      : idx === 1
                      ? 'bg-gradient-to-br from-orange-500 to-amber-500 text-white'
                      : idx === 2
                      ? 'bg-gradient-to-br from-amber-400 to-yellow-500 text-amber-950'
                      : 'bg-gradient-to-br from-indigo-500 to-blue-500 text-white';

                  return (
                    <div
                      key={item.cls.id}
                      className="rounded-xl border border-slate-200/90 bg-gradient-to-br from-slate-50/70 via-white to-indigo-50/30 px-3 py-2.5 hover:border-indigo-300 transition-colors"
                    >
                      <div className="flex items-start justify-between gap-2.5 mb-1.5">
                        <div className="flex items-center gap-2.5 min-w-0">
                          <span
                            className={`w-6 h-6 rounded-lg text-[11px] font-bold font-mono tabular-nums inline-flex items-center justify-center shrink-0 shadow-xs ${rankBadge}`}
                          >
                            {idx + 1}
                          </span>
                          <div className="min-w-0 leading-tight">
                            <div className="text-xs font-bold text-slate-900 truncate">
                              {item.cls.name}
                              <span className="ml-1.5 text-[11px] font-medium text-indigo-600">
                                {item.cls.gradeLevel}
                              </span>
                            </div>
                            <div className="text-[11px] text-slate-500 truncate">
                              Wali: {item.waliName} · {item.studentCount} siswa aktif
                            </div>
                          </div>
                        </div>

                        <div className="text-right shrink-0 leading-tight">
                          <div className="text-xs font-bold text-slate-900 font-mono tabular-nums">
                            {item.absTodayCount}{' '}
                            <span className="text-[11px] font-semibold text-amber-700">
                              ({item.absentPct}%)
                            </span>
                          </div>
                          <div className="text-[10px] font-mono tabular-nums text-slate-500">
                            S:{item.sCount} · I:{item.iCount} · A:{item.aCount}
                          </div>
                        </div>
                      </div>

                      <div
                        className="w-full h-2.5 bg-slate-200/80 rounded-full overflow-hidden flex"
                        title={`${item.cls.name}: Sakit ${item.sCount}, Izin ${item.iCount}, Alpha ${item.aCount}`}
                        aria-label={`${item.cls.name} ${item.absTodayCount} tidak hadir`}
                      >
                        {sBar > 0 && (
                          <div
                            className="h-full bg-gradient-to-r from-amber-400 to-orange-400 cbt-bar-grow"
                            style={{ width: `${sBar}%` }}
                          />
                        )}
                        {iBar > 0 && (
                          <div
                            className="h-full bg-gradient-to-r from-sky-400 to-blue-500 cbt-bar-grow"
                            style={{ width: `${iBar}%` }}
                          />
                        )}
                        {aBar > 0 && (
                          <div
                            className="h-full bg-gradient-to-r from-rose-500 to-red-500 cbt-bar-grow"
                            style={{ width: `${aBar}%` }}
                          />
                        )}
                      </div>
                    </div>
                  );
                })}
              </div>
            ) : (
              <div className="rounded-xl border border-emerald-200 bg-gradient-to-br from-emerald-50 via-teal-50/70 to-cyan-50/60 py-5 px-4 text-center">
                <div className="w-10 h-10 rounded-xl bg-gradient-to-br from-emerald-500 to-teal-500 text-white flex items-center justify-center mx-auto mb-2 shadow-sm">
                  <CheckCircle2 className="w-5 h-5" />
                </div>
                <div className="text-sm font-bold text-emerald-950">
                  Belum ada siswa tidak hadir yang tercatat hari ini
                </div>
                <p className="text-xs text-emerald-800/80 mt-0.5">
                  {classes.length > 0
                    ? `${todayFullClasses.length} dari ${classes.length} kelas telah ditandai masuk semua (100%).`
                    : 'Belum ada data kelas terdaftar.'}
                </p>
              </div>
            )}
          </div>

          {/* Proporsi Komposisi Ketidakhadiran Hari Ini */}
          {todayAbsences.length > 0 && (
            <div className="pt-2.5 border-t border-slate-100 space-y-1.5">
              <div className="flex flex-wrap items-center justify-between gap-2 text-xs">
                <span className="font-bold text-slate-800">
                  Proporsi Ketidakhadiran Sekolah Hari Ini
                </span>
                <span className="font-mono tabular-nums text-slate-600">
                  <span className="text-amber-700 font-semibold">
                    Sakit {Math.round((sakitCount / todayAbsences.length) * 100)}%
                  </span>{' '}
                  ·{' '}
                  <span className="text-sky-700 font-semibold">
                    Izin {Math.round((izinCount / todayAbsences.length) * 100)}%
                  </span>{' '}
                  ·{' '}
                  <span className="text-rose-700 font-semibold">
                    Alpha {Math.round((alphaCount / todayAbsences.length) * 100)}%
                  </span>
                </span>
              </div>
              <div className="w-full h-2.5 bg-slate-100 rounded-full overflow-hidden flex">
                {sakitCount > 0 && (
                  <div
                    className="h-full bg-gradient-to-r from-amber-400 to-orange-400 cbt-bar-grow"
                    style={{ width: `${(sakitCount / todayAbsences.length) * 100}%` }}
                  />
                )}
                {izinCount > 0 && (
                  <div
                    className="h-full bg-gradient-to-r from-sky-400 to-blue-500 cbt-bar-grow"
                    style={{ width: `${(izinCount / todayAbsences.length) * 100}%` }}
                  />
                )}
                {alphaCount > 0 && (
                  <div
                    className="h-full bg-gradient-to-r from-rose-500 to-red-500 cbt-bar-grow"
                    style={{ width: `${(alphaCount / todayAbsences.length) * 100}%` }}
                  />
                )}
              </div>
            </div>
          )}
        </div>
      </section>

      {/* 2. Statistik Peringkat 1–5 Setiap Semester per Jenjang Tingkat Kelas */}
      <section className="bg-white border border-amber-200/80 rounded-2xl overflow-hidden shadow-xs cbt-fade-up cbt-stagger-3">
        <div className="px-4 py-3 bg-gradient-to-r from-amber-500 via-orange-500 to-rose-500 text-white flex flex-wrap items-center justify-between gap-2.5">
          <div className="flex items-start gap-2.5">
            <span className="p-1.5 rounded-lg bg-white/20 text-white shrink-0 mt-0.5">
              <Award className="w-4 h-4" />
            </span>
            <div>
              <h3 className="text-sm sm:text-base font-bold text-white leading-tight">
                Statistik Peringkat 1–5 Setiap Semester (Per Jenjang Tingkat Kelas)
              </h3>
              <p className="text-[11px] text-amber-50 mt-0.5">
                Daftar 5 besar peringkat siswa berdasarkan rerata nilai raport semester tiap jenjang tingkat kelas.
              </p>
            </div>
          </div>
          {allowNav('raport-semester-peringkat' as MenuKey) && (
            <button
              type="button"
              onClick={() => onNavigate('raport-semester-peringkat' as MenuKey)}
              className="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-amber-950 bg-white hover:bg-amber-50 rounded-lg transition-colors whitespace-nowrap shrink-0 cursor-pointer shadow-xs"
            >
              Lihat Data Peringkat
              <ArrowRight className="w-3.5 h-3.5" />
            </button>
          )}
        </div>

        <div className="p-3.5 sm:p-4 space-y-3">
          {gradeLevelRankings.length > 0 ? (
            gradeLevelRankings.map((group, gIdx) => {
              const headerGrad = LEVEL_HEADER_STYLES[gIdx % LEVEL_HEADER_STYLES.length];
              return (
                <div key={group.level} className="space-y-2">
                  <div className="flex flex-wrap items-center justify-between gap-2 pb-1.5 border-b border-slate-100">
                    <div className="flex items-center gap-2">
                      <span
                        className={`inline-flex items-center px-2.5 py-0.5 rounded-md bg-gradient-to-r text-white text-[11px] font-bold shadow-xs ${headerGrad}`}
                      >
                        Jenjang {group.level}
                      </span>
                      <span className="text-[11px] font-medium text-slate-500">
                        Top 5 Peringkat Semester
                      </span>
                    </div>
                  </div>

                  <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-2">
                    {group.topStudents.map((item, idx) => {
                      const style = RANK_STYLES[idx] || RANK_STYLES[4];
                      const barWidth = Math.max(8, Math.min(100, item.avg));
                      return (
                        <div
                          key={item.stu.id}
                          className={`rounded-xl border p-2.5 flex flex-col justify-between gap-1.5 transition-all duration-150 hover:-translate-y-0.5 hover:shadow-xs min-w-0 ${style.card}`}
                        >
                          <div className="flex items-center justify-between gap-1.5">
                            <span
                              className={`inline-flex items-center gap-1 px-1.5 py-0.5 rounded-md text-[10px] font-bold font-mono tabular-nums shrink-0 ${style.medal}`}
                            >
                              {idx === 0 && <Crown className="w-3 h-3 shrink-0" />}
                              {item.rank}
                            </span>
                            <span
                              className="text-[10px] font-semibold text-slate-600 truncate max-w-[90px]"
                              title={item.clsName}
                            >
                              {item.clsName}
                            </span>
                          </div>

                          <div className="min-w-0 leading-tight">
                            <div
                              className="text-xs font-bold text-slate-900 truncate"
                              title={item.stu.name}
                            >
                              {item.stu.name}
                            </div>
                            <div className="text-[10px] font-mono text-slate-500 truncate tabular-nums">
                              NIS {item.stu.nis}
                            </div>
                          </div>

                          <div className="space-y-1 pt-1.5 border-t border-black/5">
                            <div
                              className={`flex items-center justify-between text-[11px] font-mono font-bold tabular-nums ${style.score}`}
                            >
                              <span>Rerata</span>
                              <span>{item.avg.toFixed(1)}</span>
                            </div>
                            <div className="w-full h-1.5 bg-white/80 rounded-full overflow-hidden">
                              <div
                                className={`h-full rounded-full cbt-bar-grow ${style.bar}`}
                                style={{ width: `${barWidth}%` }}
                              />
                            </div>
                          </div>
                        </div>
                      );
                    })}
                  </div>
                </div>
              );
            })
          ) : (
            <div className="rounded-xl border border-amber-200 bg-gradient-to-br from-amber-50 to-yellow-50/60 p-5 text-center">
              <div className="w-10 h-10 rounded-xl bg-gradient-to-br from-amber-500 to-orange-500 text-white flex items-center justify-center mx-auto mb-2 shadow-sm">
                <Trophy className="w-5 h-5" />
              </div>
              <div className="text-sm font-bold text-amber-950">
                Belum ada data nilai raport semester
              </div>
              <p className="text-xs text-amber-800/80 mt-0.5">
                Peringkat 1–5 setiap jenjang kelas akan tampil otomatis setelah nilai raport semester diinput.
              </p>
            </div>
          )}
        </div>
      </section>

      {/* 3. Statistik Poin Pelanggaran Terbanyak (Top 1–5) per Tingkat Kelas */}
      <section className="bg-white border border-rose-200/80 rounded-2xl overflow-hidden shadow-xs cbt-fade-up cbt-stagger-4">
        <div className="px-4 py-3 bg-gradient-to-r from-rose-600 via-red-500 to-orange-500 text-white flex flex-wrap items-center justify-between gap-2.5">
          <div className="flex items-start gap-2.5">
            <span className="p-1.5 rounded-lg bg-white/20 text-white shrink-0 mt-0.5">
              <ShieldAlert className="w-4 h-4" />
            </span>
            <div>
              <h3 className="text-sm sm:text-base font-bold text-white leading-tight">
                Statistik Poin Pelanggaran Terbanyak (Top 1–5) · Per Tingkat Kelas
              </h3>
              <p className="text-[11px] text-rose-50 mt-0.5">
                Daftar 5 besar akumulasi poin pelanggaran tertinggi di tiap tingkat kelas.
              </p>
            </div>
          </div>
          {allowNav('kedisiplinan-point' as MenuKey) && (
            <button
              type="button"
              onClick={() => onNavigate('kedisiplinan-point' as MenuKey)}
              className="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-rose-900 bg-white hover:bg-rose-50 rounded-lg transition-colors whitespace-nowrap shrink-0 cursor-pointer shadow-xs"
            >
              Lihat Rekap Poin
              <ArrowRight className="w-3.5 h-3.5" />
            </button>
          )}
        </div>

        <div className="p-3.5 sm:p-4">
          {topViolationByGradeLevel.length > 0 && hasAnyViolations ? (
            <div
              className={`grid grid-cols-1 gap-2.5 ${
                topViolationByGradeLevel.length === 2
                  ? 'md:grid-cols-2'
                  : topViolationByGradeLevel.length >= 3
                  ? 'md:grid-cols-2 xl:grid-cols-3'
                  : ''
              }`}
            >
              {topViolationByGradeLevel.map((group, gIdx) => {
                const hdrStyle = VIOLATION_HEADER_STYLES[gIdx % VIOLATION_HEADER_STYLES.length];
                return (
                  <div
                    key={group.level}
                    className="rounded-xl border border-rose-200/90 bg-white overflow-hidden flex flex-col"
                  >
                    <div className={`px-3 py-2 flex items-center justify-between gap-2 ${hdrStyle}`}>
                      <span className="text-xs font-bold">{group.level}</span>
                      <span className="text-[11px] font-semibold font-mono tabular-nums text-white/95">
                        {group.topStudents.length > 0
                          ? `${group.violatorCount} siswa · ${group.totalPoints} pt`
                          : '0 pelanggaran'}
                      </span>
                    </div>

                    {group.topStudents.length > 0 ? (
                      <div className="divide-y divide-rose-100/80">
                        {group.topStudents.map((item) => {
                          const barPct = Math.max(
                            10,
                            Math.round((item.points / group.maxPoints) * 100)
                          );
                          const rankCls =
                            item.rank === 1
                              ? 'bg-gradient-to-br from-rose-600 to-red-600 text-white'
                              : item.rank === 2
                              ? 'bg-gradient-to-br from-orange-500 to-rose-500 text-white'
                              : item.rank === 3
                              ? 'bg-gradient-to-br from-amber-400 to-orange-500 text-white'
                              : 'bg-slate-200 text-slate-700';
                          return (
                            <div
                              key={item.stu.id}
                              className="px-3 py-2 hover:bg-rose-50/40 transition-colors space-y-1"
                            >
                              <div className="flex items-center justify-between gap-2">
                                <div className="flex items-center gap-2 min-w-0">
                                  <span
                                    className={`w-5 h-5 rounded-md text-[10px] font-bold font-mono tabular-nums inline-flex items-center justify-center shrink-0 ${rankCls}`}
                                  >
                                    {item.rank}
                                  </span>
                                  <div className="min-w-0 leading-tight">
                                    <div className="text-xs font-bold text-slate-900 truncate">
                                      {item.stu.name}
                                    </div>
                                    <div className="text-[10px] font-mono text-slate-500 truncate tabular-nums">
                                      {item.clsName} · NIS {item.stu.nis}
                                    </div>
                                  </div>
                                </div>
                                <span className="shrink-0 text-xs font-bold font-mono tabular-nums text-rose-700">
                                  +{item.points} pt
                                </span>
                              </div>
                              <div className="w-full h-1.5 bg-rose-100 rounded-full overflow-hidden">
                                <div
                                  className="h-full rounded-full bg-gradient-to-r from-rose-500 to-orange-400 cbt-bar-grow"
                                  style={{ width: `${barPct}%` }}
                                />
                              </div>
                            </div>
                          );
                        })}
                      </div>
                    ) : (
                      <div className="px-3 py-4 text-center text-xs font-medium text-emerald-800 bg-gradient-to-br from-emerald-50 to-teal-50/60 flex-1 flex items-center justify-center">
                        Bersih · Belum ada poin pelanggaran pada {group.level}.
                      </div>
                    )}
                  </div>
                );
              })}
            </div>
          ) : (
            <div className="p-5 text-center rounded-xl border border-emerald-200 bg-gradient-to-br from-emerald-50 via-teal-50/70 to-cyan-50/60">
              <div className="w-10 h-10 rounded-xl bg-gradient-to-br from-emerald-500 to-teal-500 text-white flex items-center justify-center mx-auto mb-2 shadow-sm">
                <CheckCircle2 className="w-5 h-5" />
              </div>
              <div className="text-sm font-bold text-emerald-950">
                Bersih! Belum ada siswa yang tercatat memiliki poin pelanggaran
              </div>
              <p className="text-xs text-emerald-800/80 mt-0.5">
                Seluruh jenjang kelas saat ini berada dalam kondisi disiplin yang baik.
              </p>
            </div>
          )}
        </div>
      </section>
    </div>
  );
}
