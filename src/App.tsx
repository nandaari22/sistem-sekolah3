import {
  AlertTriangle,
  ArchiveRestore,
  Award,
  BarChart3,
  Bell,
  BookCheck,
  BookMarked,
  Calculator,
  CalendarDays,
  CalendarRange,
  CalendarX2,
  CheckCircle2,
  ChevronDown,
  ClipboardCheck,
  ClipboardList,
  Clock,
  FileCheck2,
  FileSpreadsheet,
  Globe,
  GraduationCap,
  LayoutDashboard,
  Lock,
  Menu,
  MessageSquare,
  MessageSquareHeart,
  MonitorCheck,
  PlusCircle,
  Printer,
  Send,
  Shield,
  ShieldAlert,
  Table2,
  Tags,
  Trophy,
  UserCheck,
  UserX,
  Users,
  X,
} from 'lucide-react';
import { Suspense, lazy, useCallback, useEffect, useRef, useState } from 'react';
import { api } from './api.ts';
import type { AttendanceSection } from './components/AttendanceView.tsx';
import type { CurhatSection } from './components/CurhatView.tsx';
import type { DisciplineSection } from './components/DisciplineView.tsx';
import type { GradingSection } from './components/GradingView.tsx';
import { LoginView } from './components/LoginView.tsx';
import type { RaportSemesterSection } from './components/RaportSemesterView.tsx';
import type { RaportStsSection } from './components/RaportStsView.tsx';
import type { TkaSection } from './components/TkaAnalysisView.tsx';
import {
  CBT2_MENU_KEY_TO_ROUTE,
  CBT2_ROUTE_TO_MENU_KEY,
  CBT2_SUBITEMS,
  canRoleAccessCbt2Item,
  isCbt2MenuKey,
} from './cbt2/menuConfig.ts';
import type {
  MenuKey,
  OnlinePresenceEntry,
  OnlinePresenceResponse,
  SchoolState,
  UserAccount,
  UserRole,
} from './types.ts';
import {
  getStoredNextAutoBackupAt,
  getTimerDurationMs,
  isMatchingScheduleDay,
  setStoredNextAutoBackupAt,
} from './utils/backupDownload.ts';
import { withNormalizedSettings } from './utils/kopDefaults.ts';
import { normalizeLoginSettings, resolveMediaAssetUrl } from './utils/loginDefaults.ts';
import {
  formatPresenceRoleLabel,
  getPresenceAccountKey,
  getPresenceEntryKey,
  isSamePresenceAccount,
  isSelfPresenceEntry,
} from './utils/presenceHelpers.ts';

function isDynamicImportFetchError(err: unknown): boolean {
  const msg = err instanceof Error ? err.message : String(err ?? '');
  return /failed to fetch dynamically imported module|importing a module script failed|error loading dynamically imported module|loading chunk/i.test(
    msg
  );
}

function lazyWithRetry<T extends React.ComponentType<any>>(
  importer: () => Promise<{ default: T }>
) {
  return lazy(async () => {
    let lastError: unknown;
    const delays = [250, 700, 1400];
    for (let attempt = 0; attempt <= delays.length; attempt += 1) {
      try {
        return await importer();
      } catch (err) {
        lastError = err;
        if (!isDynamicImportFetchError(err) || attempt === delays.length) {
          break;
        }
        await new Promise((resolve) => window.setTimeout(resolve, delays[attempt]));
      }
    }
    if (isDynamicImportFetchError(lastError)) {
      try {
        const key = 'sksd_dynamic_import_reload_at';
        const lastReload = Number(sessionStorage.getItem(key) || '0');
        if (!lastReload || Date.now() - lastReload > 10_000) {
          sessionStorage.setItem(key, String(Date.now()));
          window.location.reload();
          return new Promise<{ default: T }>(() => {});
        }
      } catch {
        // ignore sessionStorage failure
      }
    }
    throw lastError;
  });
}

const AcademicYearView = lazyWithRetry(() => import('./components/AcademicYearView.tsx').then((m) => ({ default: m.AcademicYearView })));
const ActiveAccountsView = lazyWithRetry(() => import('./components/ActiveAccountsView.tsx').then((m) => ({ default: m.ActiveAccountsView })));
const AttendanceView = lazyWithRetry(() => import('./components/AttendanceView.tsx').then((m) => ({ default: m.AttendanceView })));
const BackupRestoreView = lazyWithRetry(() => import('./components/BackupRestoreView.tsx').then((m) => ({ default: m.BackupRestoreView })));
const ClassesView = lazyWithRetry(() => import('./components/ClassesView.tsx').then((m) => ({ default: m.ClassesView })));
const CurhatView = lazyWithRetry(() => import('./components/CurhatView.tsx').then((m) => ({ default: m.CurhatView })));
const DashboardView = lazyWithRetry(() => import('./components/DashboardView.tsx').then((m) => ({ default: m.DashboardView })));
const DisciplineView = lazyWithRetry(() => import('./components/DisciplineView.tsx').then((m) => ({ default: m.DisciplineView })));
const GradingView = lazyWithRetry(() => import('./components/GradingView.tsx').then((m) => ({ default: m.GradingView })));
const HomeroomTeachersView = lazyWithRetry(() => import('./components/HomeroomTeachersView.tsx').then((m) => ({ default: m.HomeroomTeachersView })));
const RaportSemesterView = lazyWithRetry(() => import('./components/RaportSemesterView.tsx').then((m) => ({ default: m.RaportSemesterView })));
const RaportStsView = lazyWithRetry(() => import('./components/RaportStsView.tsx').then((m) => ({ default: m.RaportStsView })));
const ScheduleView = lazyWithRetry(() => import('./components/ScheduleView.tsx').then((m) => ({ default: m.ScheduleView })));
const StudentsView = lazyWithRetry(() => import('./components/StudentsView.tsx').then((m) => ({ default: m.StudentsView })));
const SubjectsView = lazyWithRetry(() => import('./components/SubjectsView.tsx').then((m) => ({ default: m.SubjectsView })));
const TeachingJournalView = lazyWithRetry(() => import('./components/TeachingJournalView.tsx').then((m) => ({ default: m.TeachingJournalView })));
const TeachingModuleView = lazyWithRetry(() => import('./components/TeachingModuleView.tsx').then((m) => ({ default: m.TeachingModuleView })));
const TkaAnalysisView = lazyWithRetry(() => import('./components/TkaAnalysisView.tsx').then((m) => ({ default: m.TkaAnalysisView })));
const UjianCbtView = lazyWithRetry(() => import('./components/UjianCbtView.tsx').then((m) => ({ default: m.UjianCbtView })));
const UjianCbt2App = lazyWithRetry(() => import('./cbt2/UjianCbt2App.tsx').then((m) => ({ default: m.UjianCbt2App })));
const UsersAdminView = lazyWithRetry(() => import('./components/UsersAdminView.tsx').then((m) => ({ default: m.UsersAdminView })));

type NavTone =
  | 'sky'
  | 'emerald'
  | 'blue'
  | 'cyan'
  | 'indigo'
  | 'teal'
  | 'amber'
  | 'orange'
  | 'rose'
  | 'red'
  | 'violet'
  | 'fuchsia'
  | 'pink';

const NAV_TONE_STYLES: Record<
  NavTone,
  {
    activeRow: string;
    hoverRow: string;
    chipActive: string;
    chipIdle: string;
    subActive: string;
    subLine: string;
  }
> = {
  sky: {
    activeRow: 'bg-gradient-to-r from-sky-500 to-blue-600 text-white shadow-md shadow-sky-500/25 border border-sky-400/60',
    hoverRow: 'text-slate-700 border border-transparent hover:bg-sky-50/90 hover:text-sky-900',
    chipActive: 'bg-white/20 text-white shadow-inner',
    chipIdle: 'bg-sky-100/90 text-sky-600',
    subActive: 'bg-gradient-to-r from-sky-500 to-blue-500 text-white shadow-sm shadow-sky-500/20',
    subLine: 'from-sky-300 via-blue-200 to-transparent',
  },
  emerald: {
    activeRow: 'bg-gradient-to-r from-emerald-500 to-teal-600 text-white shadow-md shadow-emerald-500/25 border border-emerald-400/60',
    hoverRow: 'text-slate-700 border border-transparent hover:bg-emerald-50/90 hover:text-emerald-900',
    chipActive: 'bg-white/20 text-white shadow-inner',
    chipIdle: 'bg-emerald-100/90 text-emerald-600',
    subActive: 'bg-gradient-to-r from-emerald-500 to-teal-500 text-white shadow-sm shadow-emerald-500/20',
    subLine: 'from-emerald-300 via-teal-200 to-transparent',
  },
  blue: {
    activeRow: 'bg-gradient-to-r from-blue-500 to-indigo-600 text-white shadow-md shadow-blue-500/25 border border-blue-400/60',
    hoverRow: 'text-slate-700 border border-transparent hover:bg-blue-50/90 hover:text-blue-900',
    chipActive: 'bg-white/20 text-white shadow-inner',
    chipIdle: 'bg-blue-100/90 text-blue-600',
    subActive: 'bg-gradient-to-r from-blue-500 to-indigo-500 text-white shadow-sm shadow-blue-500/20',
    subLine: 'from-blue-300 via-indigo-200 to-transparent',
  },
  cyan: {
    activeRow: 'bg-gradient-to-r from-cyan-500 to-sky-600 text-white shadow-md shadow-cyan-500/25 border border-cyan-400/60',
    hoverRow: 'text-slate-700 border border-transparent hover:bg-cyan-50/90 hover:text-cyan-900',
    chipActive: 'bg-white/20 text-white shadow-inner',
    chipIdle: 'bg-cyan-100/90 text-cyan-600',
    subActive: 'bg-gradient-to-r from-cyan-500 to-sky-500 text-white shadow-sm shadow-cyan-500/20',
    subLine: 'from-cyan-300 via-sky-200 to-transparent',
  },
  indigo: {
    activeRow: 'bg-gradient-to-r from-indigo-500 to-violet-600 text-white shadow-md shadow-indigo-500/25 border border-indigo-400/60',
    hoverRow: 'text-slate-700 border border-transparent hover:bg-indigo-50/90 hover:text-indigo-900',
    chipActive: 'bg-white/20 text-white shadow-inner',
    chipIdle: 'bg-indigo-100/90 text-indigo-600',
    subActive: 'bg-gradient-to-r from-indigo-500 to-violet-500 text-white shadow-sm shadow-indigo-500/20',
    subLine: 'from-indigo-300 via-violet-200 to-transparent',
  },
  teal: {
    activeRow: 'bg-gradient-to-r from-teal-500 to-emerald-600 text-white shadow-md shadow-teal-500/25 border border-teal-400/60',
    hoverRow: 'text-slate-700 border border-transparent hover:bg-teal-50/90 hover:text-teal-900',
    chipActive: 'bg-white/20 text-white shadow-inner',
    chipIdle: 'bg-teal-100/90 text-teal-600',
    subActive: 'bg-gradient-to-r from-teal-500 to-emerald-500 text-white shadow-sm shadow-teal-500/20',
    subLine: 'from-teal-300 via-emerald-200 to-transparent',
  },
  amber: {
    activeRow: 'bg-gradient-to-r from-amber-500 to-orange-500 text-white shadow-md shadow-amber-500/25 border border-amber-400/60',
    hoverRow: 'text-slate-700 border border-transparent hover:bg-amber-50/90 hover:text-amber-900',
    chipActive: 'bg-white/20 text-white shadow-inner',
    chipIdle: 'bg-amber-100/90 text-amber-600',
    subActive: 'bg-gradient-to-r from-amber-500 to-orange-500 text-white shadow-sm shadow-amber-500/20',
    subLine: 'from-amber-300 via-orange-200 to-transparent',
  },
  orange: {
    activeRow: 'bg-gradient-to-r from-orange-500 to-rose-500 text-white shadow-md shadow-orange-500/25 border border-orange-400/60',
    hoverRow: 'text-slate-700 border border-transparent hover:bg-orange-50/90 hover:text-orange-900',
    chipActive: 'bg-white/20 text-white shadow-inner',
    chipIdle: 'bg-orange-100/90 text-orange-600',
    subActive: 'bg-gradient-to-r from-orange-500 to-rose-500 text-white shadow-sm shadow-orange-500/20',
    subLine: 'from-orange-300 via-rose-200 to-transparent',
  },
  rose: {
    activeRow: 'bg-gradient-to-r from-rose-500 to-pink-600 text-white shadow-md shadow-rose-500/25 border border-rose-400/60',
    hoverRow: 'text-slate-700 border border-transparent hover:bg-rose-50/90 hover:text-rose-900',
    chipActive: 'bg-white/20 text-white shadow-inner',
    chipIdle: 'bg-rose-100/90 text-rose-600',
    subActive: 'bg-gradient-to-r from-rose-500 to-pink-500 text-white shadow-sm shadow-rose-500/20',
    subLine: 'from-rose-300 via-pink-200 to-transparent',
  },
  red: {
    activeRow: 'bg-gradient-to-r from-red-500 to-orange-500 text-white shadow-md shadow-red-500/25 border border-red-400/60',
    hoverRow: 'text-slate-700 border border-transparent hover:bg-red-50/90 hover:text-red-900',
    chipActive: 'bg-white/20 text-white shadow-inner',
    chipIdle: 'bg-red-100/90 text-red-600',
    subActive: 'bg-gradient-to-r from-red-500 to-orange-500 text-white shadow-sm shadow-red-500/20',
    subLine: 'from-red-300 via-orange-200 to-transparent',
  },
  violet: {
    activeRow: 'bg-gradient-to-r from-violet-500 to-purple-600 text-white shadow-md shadow-violet-500/25 border border-violet-400/60',
    hoverRow: 'text-slate-700 border border-transparent hover:bg-violet-50/90 hover:text-violet-900',
    chipActive: 'bg-white/20 text-white shadow-inner',
    chipIdle: 'bg-violet-100/90 text-violet-600',
    subActive: 'bg-gradient-to-r from-violet-500 to-purple-500 text-white shadow-sm shadow-violet-500/20',
    subLine: 'from-violet-300 via-purple-200 to-transparent',
  },
  fuchsia: {
    activeRow: 'bg-gradient-to-r from-fuchsia-500 to-pink-600 text-white shadow-md shadow-fuchsia-500/25 border border-fuchsia-400/60',
    hoverRow: 'text-slate-700 border border-transparent hover:bg-fuchsia-50/90 hover:text-fuchsia-900',
    chipActive: 'bg-white/20 text-white shadow-inner',
    chipIdle: 'bg-fuchsia-100/90 text-fuchsia-600',
    subActive: 'bg-gradient-to-r from-fuchsia-500 to-pink-500 text-white shadow-sm shadow-fuchsia-500/20',
    subLine: 'from-fuchsia-300 via-pink-200 to-transparent',
  },
  pink: {
    activeRow: 'bg-gradient-to-r from-pink-500 to-rose-500 text-white shadow-md shadow-pink-500/25 border border-pink-400/60',
    hoverRow: 'text-slate-700 border border-transparent hover:bg-pink-50/90 hover:text-pink-900',
    chipActive: 'bg-white/20 text-white shadow-inner',
    chipIdle: 'bg-pink-100/90 text-pink-600',
    subActive: 'bg-gradient-to-r from-pink-500 to-rose-500 text-white shadow-sm shadow-pink-500/20',
    subLine: 'from-pink-300 via-rose-200 to-transparent',
  },
};

function inferNavTone(idleIcon: string): NavTone {
  if (idleIcon.includes('emerald')) return 'emerald';
  if (idleIcon.includes('teal')) return 'teal';
  if (idleIcon.includes('cyan')) return 'cyan';
  if (idleIcon.includes('sky')) return 'sky';
  if (idleIcon.includes('blue')) return 'blue';
  if (idleIcon.includes('indigo')) return 'indigo';
  if (idleIcon.includes('violet')) return 'violet';
  if (idleIcon.includes('fuchsia')) return 'fuchsia';
  if (idleIcon.includes('pink')) return 'pink';
  if (idleIcon.includes('rose')) return 'rose';
  if (idleIcon.includes('red')) return 'red';
  if (idleIcon.includes('orange')) return 'orange';
  if (idleIcon.includes('amber')) return 'amber';
  return 'indigo';
}

interface NavItem {
  key: MenuKey;
  label: string;
  icon: React.ComponentType<{ className?: string }>;
  activeBg: string;
  activeIcon: string;
  idleIcon: string;
}

const PRIMARY_NAV_ITEMS: NavItem[] = [
  {
    key: 'dashboard',
    label: 'Dashboard',
    icon: LayoutDashboard,
    activeBg: 'bg-gradient-to-r from-sky-50 to-blue-50 text-sky-900 border border-sky-200',
    activeIcon: 'text-sky-600',
    idleIcon: 'text-sky-500',
  },
  {
    key: 'daftar-akun-aktif',
    label: 'Daftar Akun Aktif',
    icon: UserCheck,
    activeBg: 'bg-gradient-to-r from-emerald-50 to-teal-50 text-emerald-900 border border-emerald-200',
    activeIcon: 'text-emerald-600',
    idleIcon: 'text-emerald-500',
  },
  {
    key: 'tahun-pelajaran',
    label: 'Tahun Pelajaran',
    icon: CalendarRange,
    activeBg: 'bg-gradient-to-r from-blue-50 to-indigo-50 text-blue-900 border border-blue-200',
    activeIcon: 'text-blue-600',
    idleIcon: 'text-blue-500',
  },
  {
    key: 'walikelas',
    label: 'Wali Kelas',
    icon: UserCheck,
    activeBg: 'bg-gradient-to-r from-cyan-50 to-sky-50 text-cyan-900 border border-cyan-200',
    activeIcon: 'text-cyan-600',
    idleIcon: 'text-cyan-500',
  },
  {
    key: 'kelas',
    label: 'Data Kelas',
    icon: GraduationCap,
    activeBg: 'bg-gradient-to-r from-indigo-50 to-violet-50 text-indigo-900 border border-indigo-200',
    activeIcon: 'text-indigo-600',
    idleIcon: 'text-indigo-500',
  },
  {
    key: 'siswa',
    label: 'Data Siswa',
    icon: Users,
    activeBg: 'bg-gradient-to-r from-teal-50 to-cyan-50 text-teal-900 border border-teal-200',
    activeIcon: 'text-teal-600',
    idleIcon: 'text-teal-500',
  },
];

const ATTENDANCE_SUBITEMS: Array<{
  key:
    | 'absensi-ketidakhadiran'
    | 'absensi-daftar-tidak-hadir'
    | 'absensi-masuk-semua'
    | 'absensi-data-masuk-semua'
    | 'absensi-status-hari-ini'
    | 'absensi-kalender'
    | 'absensi-rekap'
    | 'absensi-rekap-bulanan'
    | 'absensi-rekap-tahunan'
    | 'absensi-mbolos-input'
    | 'absensi-mbolos-riwayat'
    | 'absensi-mbolos-harian'
    | 'absensi-mbolos-bulanan'
    | 'absensi-mbolos-tahunan';
  section: AttendanceSection;
  group: 'Absensi Siswa' | 'Absensi Siswa Mbolos';
  label: string;
  icon: React.ComponentType<{ className?: string }>;
  activeBg: string;
  activeIcon: string;
  idleIcon: string;
}> = [
  {
    key: 'absensi-ketidakhadiran',
    section: 'ketidakhadiran',
    group: 'Absensi Siswa',
    label: 'Sakit / Izin / Alpha',
    icon: UserX,
    activeBg: 'bg-gradient-to-r from-amber-50 to-orange-50 text-amber-900 border border-amber-200',
    activeIcon: 'text-amber-600',
    idleIcon: 'text-amber-500',
  },
  {
    key: 'absensi-daftar-tidak-hadir',
    section: 'daftar-tidak-hadir',
    group: 'Absensi Siswa',
    label: 'Daftar Siswa Tidak Hadir',
    icon: FileCheck2,
    activeBg: 'bg-gradient-to-r from-orange-50 to-rose-50 text-orange-900 border border-orange-200',
    activeIcon: 'text-orange-600',
    idleIcon: 'text-orange-500',
  },
  {
    key: 'absensi-masuk-semua',
    section: 'masuk-semua',
    group: 'Absensi Siswa',
    label: 'Kelas Masuk Semua',
    icon: CheckCircle2,
    activeBg: 'bg-gradient-to-r from-emerald-50 to-teal-50 text-emerald-900 border border-emerald-200',
    activeIcon: 'text-emerald-600',
    idleIcon: 'text-emerald-500',
  },
  {
    key: 'absensi-data-masuk-semua',
    section: 'data-masuk-semua',
    group: 'Absensi Siswa',
    label: 'Data Kelas Masuk Semua',
    icon: Table2,
    activeBg: 'bg-gradient-to-r from-teal-50 to-cyan-50 text-teal-900 border border-teal-200',
    activeIcon: 'text-teal-600',
    idleIcon: 'text-teal-500',
  },
  {
    key: 'absensi-status-hari-ini',
    section: 'status-hari-ini',
    group: 'Absensi Siswa',
    label: 'Status Kelas Hari Ini',
    icon: ClipboardCheck,
    activeBg: 'bg-gradient-to-r from-indigo-50 to-sky-50 text-indigo-900 border border-indigo-200',
    activeIcon: 'text-indigo-600',
    idleIcon: 'text-indigo-500',
  },
  {
    key: 'absensi-kalender',
    section: 'kalender',
    group: 'Absensi Siswa',
    label: 'Tampilan Kalender',
    icon: CalendarDays,
    activeBg: 'bg-gradient-to-r from-orange-50 to-amber-50 text-orange-900 border border-orange-200',
    activeIcon: 'text-orange-600',
    idleIcon: 'text-orange-500',
  },
  {
    key: 'absensi-rekap',
    section: 'rekap',
    group: 'Absensi Siswa',
    label: 'Rekap Per Siswa',
    icon: ClipboardList,
    activeBg: 'bg-gradient-to-r from-sky-50 to-indigo-50 text-sky-900 border border-sky-200',
    activeIcon: 'text-sky-600',
    idleIcon: 'text-sky-500',
  },
  {
    key: 'absensi-rekap-bulanan',
    section: 'rekap-bulanan',
    group: 'Absensi Siswa',
    label: 'Rekap Bulanan',
    icon: CalendarRange,
    activeBg: 'bg-gradient-to-r from-cyan-50 to-blue-50 text-cyan-900 border border-cyan-200',
    activeIcon: 'text-cyan-600',
    idleIcon: 'text-cyan-500',
  },
  {
    key: 'absensi-rekap-tahunan',
    section: 'rekap-tahunan',
    group: 'Absensi Siswa',
    label: 'Rekap Tahunan',
    icon: BarChart3,
    activeBg: 'bg-gradient-to-r from-violet-50 to-indigo-50 text-violet-900 border border-violet-200',
    activeIcon: 'text-violet-600',
    idleIcon: 'text-violet-500',
  },
  {
    key: 'absensi-mbolos-input',
    section: 'mbolos-input',
    group: 'Absensi Siswa Mbolos',
    label: 'Input Siswa Mbolos',
    icon: AlertTriangle,
    activeBg: 'bg-gradient-to-r from-rose-50 to-red-50 text-rose-900 border border-rose-200',
    activeIcon: 'text-rose-600',
    idleIcon: 'text-rose-500',
  },
  {
    key: 'absensi-mbolos-riwayat',
    section: 'mbolos-riwayat',
    group: 'Absensi Siswa Mbolos',
    label: 'Riwayat Catatan Siswa Mbolos',
    icon: ClipboardList,
    activeBg: 'bg-gradient-to-r from-rose-50 to-orange-50 text-rose-900 border border-rose-200',
    activeIcon: 'text-rose-600',
    idleIcon: 'text-rose-500',
  },
  {
    key: 'absensi-mbolos-harian',
    section: 'mbolos-harian',
    group: 'Absensi Siswa Mbolos',
    label: 'Rekap Mbolos Harian',
    icon: Clock,
    activeBg: 'bg-gradient-to-r from-red-50 to-orange-50 text-red-900 border border-red-200',
    activeIcon: 'text-red-600',
    idleIcon: 'text-red-500',
  },
  {
    key: 'absensi-mbolos-bulanan',
    section: 'mbolos-bulanan',
    group: 'Absensi Siswa Mbolos',
    label: 'Rekap Mbolos Bulanan',
    icon: CalendarRange,
    activeBg: 'bg-gradient-to-r from-orange-50 to-rose-50 text-orange-900 border border-orange-200',
    activeIcon: 'text-orange-600',
    idleIcon: 'text-orange-500',
  },
  {
    key: 'absensi-mbolos-tahunan',
    section: 'mbolos-tahunan',
    group: 'Absensi Siswa Mbolos',
    label: 'Rekap Mbolos Tahunan',
    icon: BarChart3,
    activeBg: 'bg-gradient-to-r from-fuchsia-50 to-rose-50 text-fuchsia-900 border border-fuchsia-200',
    activeIcon: 'text-fuchsia-600',
    idleIcon: 'text-fuchsia-500',
  },
];

const SECONDARY_NAV_ITEMS: NavItem[] = [
  {
    key: 'mapel',
    label: 'Mata Pelajaran',
    icon: BookMarked,
    activeBg: 'bg-gradient-to-r from-sky-50 to-indigo-50 text-sky-900 border border-sky-200',
    activeIcon: 'text-sky-600',
    idleIcon: 'text-sky-500',
  },
  {
    key: 'jadwal',
    label: 'Jadwal Pelajaran',
    icon: CalendarDays,
    activeBg: 'bg-gradient-to-r from-teal-50 to-emerald-50 text-teal-900 border border-teal-200',
    activeIcon: 'text-teal-600',
    idleIcon: 'text-teal-500',
  },
  {
    key: 'jurnal',
    label: 'Jurnal Mengajar',
    icon: ClipboardCheck,
    activeBg: 'bg-gradient-to-r from-orange-50 to-amber-50 text-orange-900 border border-orange-200',
    activeIcon: 'text-orange-600',
    idleIcon: 'text-orange-500',
  },
  {
    key: 'modul-ajar',
    label: 'Modul Ajar',
    icon: BookCheck,
    activeBg: 'bg-gradient-to-r from-indigo-50 to-purple-50 text-indigo-900 border border-indigo-200',
    activeIcon: 'text-indigo-600',
    idleIcon: 'text-indigo-500',
  },
];

const CBT_SUBITEMS: Array<{
  key: MenuKey;
  label: string;
  group: string;
  icon: React.ComponentType<{ className?: string }>;
  activeBg: string;
  activeIcon: string;
  idleIcon: string;
}> = [
  { key: 'ujian-cbt-dashboard', label: 'Dashboard CBT', group: 'Utama', icon: LayoutDashboard, activeBg: 'bg-gradient-to-r from-amber-50 to-yellow-50 text-amber-900 border border-amber-200', activeIcon: 'text-amber-600', idleIcon: 'text-amber-500' },
  { key: 'ujian-cbt-peserta', label: 'Portal Ujian Siswa', group: 'Utama', icon: MonitorCheck, activeBg: 'bg-gradient-to-r from-emerald-50 to-teal-50 text-emerald-900 border border-emerald-200', activeIcon: 'text-emerald-600', idleIcon: 'text-emerald-500' },
  { key: 'ujian-cbt-upl-kelas', label: 'Daftar Kelas CBT', group: 'Sistem', icon: GraduationCap, activeBg: 'bg-gradient-to-r from-indigo-50 to-blue-50 text-indigo-900 border border-indigo-200', activeIcon: 'text-indigo-600', idleIcon: 'text-indigo-500' },
  { key: 'ujian-cbt-upl-mapel', label: 'Mata Pelajaran CBT', group: 'Sistem', icon: BookMarked, activeBg: 'bg-gradient-to-r from-indigo-50 to-blue-50 text-indigo-900 border border-indigo-200', activeIcon: 'text-indigo-600', idleIcon: 'text-indigo-500' },
  { key: 'ujian-cbt-upl-siswa', label: 'Daftar Siswa CBT', group: 'Sistem', icon: UserCheck, activeBg: 'bg-gradient-to-r from-indigo-50 to-blue-50 text-indigo-900 border border-indigo-200', activeIcon: 'text-indigo-600', idleIcon: 'text-indigo-500' },
  { key: 'ujian-cbt-daftar-soal', label: 'Bank Soal', group: 'Bank Soal', icon: FileSpreadsheet, activeBg: 'bg-gradient-to-r from-violet-50 to-purple-50 text-violet-900 border border-violet-200', activeIcon: 'text-violet-600', idleIcon: 'text-violet-500' },
  { key: 'ujian-cbt-upl-filesoal', label: 'File Pendukung Soal', group: 'Bank Soal', icon: Tags, activeBg: 'bg-gradient-to-r from-violet-50 to-purple-50 text-violet-900 border border-violet-200', activeIcon: 'text-violet-600', idleIcon: 'text-violet-500' },
  { key: 'ujian-cbt-cetak-kartu', label: 'Cetak Kartu Ujian', group: 'Cetak', icon: Printer, activeBg: 'bg-gradient-to-r from-teal-50 to-emerald-50 text-teal-900 border border-teal-200', activeIcon: 'text-teal-600', idleIcon: 'text-teal-500' },
  { key: 'ujian-cbt-cetak-absen', label: 'Cetak Daftar Hadir', group: 'Cetak', icon: ClipboardCheck, activeBg: 'bg-gradient-to-r from-teal-50 to-emerald-50 text-teal-900 border border-teal-200', activeIcon: 'text-teal-600', idleIcon: 'text-teal-500' },
  { key: 'ujian-cbt-berita-acara', label: 'Berita Acara Ujian', group: 'Cetak', icon: FileCheck2, activeBg: 'bg-gradient-to-r from-teal-50 to-emerald-50 text-teal-900 border border-teal-200', activeIcon: 'text-teal-600', idleIcon: 'text-teal-500' },
  { key: 'ujian-cbt-hasil-peserta', label: 'Hasil & Daftar Nilai', group: 'Cetak', icon: Award, activeBg: 'bg-gradient-to-r from-teal-50 to-emerald-50 text-teal-900 border border-teal-200', activeIcon: 'text-teal-600', idleIcon: 'text-teal-500' },
  { key: 'ujian-cbt-daftar-tesbaru', label: 'Setting Ujian & Token', group: 'Status Tes & Analisa', icon: CalendarDays, activeBg: 'bg-gradient-to-r from-rose-50 to-orange-50 text-rose-900 border border-rose-200', activeIcon: 'text-rose-600', idleIcon: 'text-rose-500' },
  { key: 'ujian-cbt-daftar-peserta', label: 'Status & Reset Peserta', group: 'Status Tes & Analisa', icon: Clock, activeBg: 'bg-gradient-to-r from-rose-50 to-orange-50 text-rose-900 border border-rose-200', activeIcon: 'text-rose-600', idleIcon: 'text-rose-500' },
  { key: 'ujian-cbt-analisa', label: 'Analisa Butir Soal', group: 'Status Tes & Analisa', icon: BarChart3, activeBg: 'bg-gradient-to-r from-rose-50 to-orange-50 text-rose-900 border border-rose-200', activeIcon: 'text-rose-600', idleIcon: 'text-rose-500' },
];

const GRADING_SUBITEMS: Array<{
  key: 'penilaian-input' | 'penilaian-rekap';
  section: GradingSection;
  label: string;
  icon: React.ComponentType<{ className?: string }>;
  activeBg: string;
  activeIcon: string;
  idleIcon: string;
}> = [
  {
    key: 'penilaian-input',
    section: 'input',
    label: 'Input Data Nilai Guru',
    icon: FileSpreadsheet,
    activeBg: 'bg-gradient-to-r from-emerald-50 to-teal-50 text-emerald-900 border border-emerald-200',
    activeIcon: 'text-emerald-600',
    idleIcon: 'text-emerald-500',
  },
  {
    key: 'penilaian-rekap',
    section: 'rekap',
    label: 'Rekap Data Nilai',
    icon: Table2,
    activeBg: 'bg-gradient-to-r from-teal-50 to-sky-50 text-teal-900 border border-teal-200',
    activeIcon: 'text-teal-600',
    idleIcon: 'text-teal-500',
  },
];

const CURHAT_SUBITEMS: Array<{
  key: 'curhat-tulis' | 'curhat-daftar';
  section: CurhatSection;
  label: string;
  icon: React.ComponentType<{ className?: string }>;
  activeBg: string;
  activeIcon: string;
  idleIcon: string;
}> = [
  {
    key: 'curhat-tulis',
    section: 'tulis',
    label: 'Tulis Curhat Baru',
    icon: Send,
    activeBg: 'bg-gradient-to-r from-rose-50 to-pink-50 text-rose-900 border border-rose-200',
    activeIcon: 'text-rose-600',
    idleIcon: 'text-rose-500',
  },
  {
    key: 'curhat-daftar',
    section: 'daftar',
    label: 'Daftar Ruang Curhat',
    icon: ClipboardList,
    activeBg: 'bg-gradient-to-r from-pink-50 to-indigo-50 text-pink-900 border border-pink-200',
    activeIcon: 'text-pink-600',
    idleIcon: 'text-pink-500',
  },
];

const NAV_ITEMS: NavItem[] = [...PRIMARY_NAV_ITEMS, ...SECONDARY_NAV_ITEMS];

const DISCIPLINE_SUBITEMS: Array<{
  key:
    | 'kedisiplinan-kategori'
    | 'kedisiplinan-catat'
    | 'kedisiplinan-harian'
    | 'kedisiplinan-bulanan'
    | 'kedisiplinan-tahunan'
    | 'kedisiplinan-tindak-lanjut'
    | 'kedisiplinan-point';
  section: DisciplineSection;
  label: string;
  icon: React.ComponentType<{ className?: string }>;
  activeBg: string;
  activeIcon: string;
  idleIcon: string;
}> = [
  {
    key: 'kedisiplinan-kategori',
    section: 'kategori',
    label: 'Kategori Pelanggaran',
    icon: Tags,
    activeBg: 'bg-gradient-to-r from-fuchsia-50 to-rose-50 text-fuchsia-900 border border-fuchsia-200',
    activeIcon: 'text-fuchsia-600',
    idleIcon: 'text-fuchsia-500',
  },
  {
    key: 'kedisiplinan-catat',
    section: 'catat',
    label: 'Catat Pelanggaran Siswa',
    icon: PlusCircle,
    activeBg: 'bg-gradient-to-r from-red-50 to-orange-50 text-red-900 border border-red-200',
    activeIcon: 'text-red-600',
    idleIcon: 'text-red-500',
  },
  {
    key: 'kedisiplinan-harian',
    section: 'harian',
    label: 'Rekap Pelanggaran Harian',
    icon: CalendarDays,
    activeBg: 'bg-gradient-to-r from-rose-50 to-red-50 text-rose-900 border border-rose-200',
    activeIcon: 'text-rose-600',
    idleIcon: 'text-rose-500',
  },
  {
    key: 'kedisiplinan-bulanan',
    section: 'bulanan',
    label: 'Rekap Pelanggaran Bulanan',
    icon: CalendarRange,
    activeBg: 'bg-gradient-to-r from-orange-50 to-amber-50 text-orange-900 border border-orange-200',
    activeIcon: 'text-orange-600',
    idleIcon: 'text-orange-500',
  },
  {
    key: 'kedisiplinan-tahunan',
    section: 'tahunan',
    label: 'Rekap Pelanggaran Tahunan',
    icon: BarChart3,
    activeBg: 'bg-gradient-to-r from-amber-50 to-rose-50 text-amber-900 border border-amber-200',
    activeIcon: 'text-amber-600',
    idleIcon: 'text-amber-500',
  },
  {
    key: 'kedisiplinan-tindak-lanjut',
    section: 'tindak-lanjut',
    label: 'Tindak Lanjut',
    icon: ClipboardList,
    activeBg: 'bg-gradient-to-r from-amber-50 to-orange-50 text-amber-900 border border-amber-200',
    activeIcon: 'text-amber-600',
    idleIcon: 'text-amber-500',
  },
  {
    key: 'kedisiplinan-point',
    section: 'point',
    label: 'Data Point',
    icon: Award,
    activeBg: 'bg-gradient-to-r from-indigo-50 to-violet-50 text-indigo-900 border border-indigo-200',
    activeIcon: 'text-indigo-600',
    idleIcon: 'text-indigo-500',
  },
];

const RAPORT_STS_SUBITEMS: Array<{
  key: 'raport-sts-nilai' | 'raport-sts-ketidakhadiran' | 'raport-sts-cetak';
  section: RaportStsSection;
  label: string;
  icon: React.ComponentType<{ className?: string }>;
  activeBg: string;
  activeIcon: string;
  idleIcon: string;
}> = [
  {
    key: 'raport-sts-nilai',
    section: 'nilai',
    label: 'Input Data Nilai STS',
    icon: BookCheck,
    activeBg: 'bg-gradient-to-r from-violet-50 to-indigo-50 text-violet-900 border border-violet-200',
    activeIcon: 'text-violet-600',
    idleIcon: 'text-violet-500',
  },
  {
    key: 'raport-sts-ketidakhadiran',
    section: 'ketidakhadiran',
    label: 'Input Ketidakhadiran',
    icon: CalendarX2,
    activeBg: 'bg-gradient-to-r from-amber-50 to-orange-50 text-amber-900 border border-amber-200',
    activeIcon: 'text-amber-600',
    idleIcon: 'text-amber-500',
  },
  {
    key: 'raport-sts-cetak',
    section: 'cetak',
    label: 'Cetak Rapor STS',
    icon: Printer,
    activeBg: 'bg-gradient-to-r from-emerald-50 to-teal-50 text-emerald-900 border border-emerald-200',
    activeIcon: 'text-emerald-600',
    idleIcon: 'text-emerald-500',
  },
];

const RAPORT_SEMESTER_SUBITEMS: Array<{
  key:
    | 'raport-semester-input'
    | 'raport-semester-rekap'
    | 'raport-semester-peringkat'
    | 'raport-semester-peringkat-global';
  section: RaportSemesterSection;
  label: string;
  icon: React.ComponentType<{ className?: string }>;
  activeBg: string;
  activeIcon: string;
  idleIcon: string;
}> = [
  {
    key: 'raport-semester-input',
    section: 'input',
    label: 'Input Data Nilai',
    icon: BookCheck,
    activeBg: 'bg-gradient-to-r from-teal-50 to-emerald-50 text-teal-900 border border-teal-200',
    activeIcon: 'text-teal-600',
    idleIcon: 'text-teal-500',
  },
  {
    key: 'raport-semester-rekap',
    section: 'rekap',
    label: 'Rekap Nilai',
    icon: Table2,
    activeBg: 'bg-gradient-to-r from-emerald-50 to-sky-50 text-emerald-900 border border-emerald-200',
    activeIcon: 'text-emerald-600',
    idleIcon: 'text-emerald-500',
  },
  {
    key: 'raport-semester-peringkat',
    section: 'peringkat',
    label: 'Data Peringkat Kelas',
    icon: Trophy,
    activeBg: 'bg-gradient-to-r from-amber-50 to-yellow-50 text-amber-900 border border-amber-200',
    activeIcon: 'text-amber-600',
    idleIcon: 'text-amber-500',
  },
  {
    key: 'raport-semester-peringkat-global',
    section: 'peringkat-global',
    label: 'Peringkat Global',
    icon: Globe,
    activeBg: 'bg-gradient-to-r from-indigo-50 to-amber-50 text-indigo-900 border border-indigo-200',
    activeIcon: 'text-indigo-600',
    idleIcon: 'text-indigo-500',
  },
];

const TKA_SUBITEMS: Array<{
  key: 'analisis-tka-input' | 'analisis-tka-tka' | 'analisis-tka-rekap' | 'analisis-tka-peringkat';
  section: TkaSection;
  label: string;
  icon: React.ComponentType<{ className?: string }>;
  activeBg: string;
  activeIcon: string;
  idleIcon: string;
}> = [
  {
    key: 'analisis-tka-input',
    section: 'input',
    label: 'Input Data Nilai',
    icon: Calculator,
    activeBg: 'bg-gradient-to-r from-blue-50 to-indigo-50 text-blue-900 border border-blue-200',
    activeIcon: 'text-blue-600',
    idleIcon: 'text-blue-500',
  },
  {
    key: 'analisis-tka-tka',
    section: 'tka',
    label: 'Input Nilai TKA',
    icon: Award,
    activeBg: 'bg-gradient-to-r from-sky-50 to-emerald-50 text-sky-900 border border-sky-200',
    activeIcon: 'text-sky-600',
    idleIcon: 'text-sky-500',
  },
  {
    key: 'analisis-tka-rekap',
    section: 'rekap',
    label: 'Rekap Nilai',
    icon: Table2,
    activeBg: 'bg-gradient-to-r from-indigo-50 to-sky-50 text-indigo-900 border border-indigo-200',
    activeIcon: 'text-indigo-600',
    idleIcon: 'text-indigo-500',
  },
  {
    key: 'analisis-tka-peringkat',
    section: 'peringkat',
    label: 'Peringkat Global',
    icon: Trophy,
    activeBg: 'bg-gradient-to-r from-amber-50 to-yellow-50 text-amber-900 border border-amber-200',
    activeIcon: 'text-amber-600',
    idleIcon: 'text-amber-500',
  },
];

function normalizeLegacyMenuKey(key: MenuKey): MenuKey {
  if (key === 'curhat') return 'curhat-tulis';
  if (key === 'penilaian') return 'penilaian-input';
  if (key === 'kedisiplinan-pelanggaran') return 'kedisiplinan-catat';
  if (key === 'ujian-cbt') return 'ujian-cbt-dashboard';
  if (key === 'ujian-cbt-2') return 'ujian-cbt-2-dashboard';
  return key;
}

function getDefaultMenuForUser(_u: UserAccount | null): MenuKey {
  return 'dashboard';
}

function getOrCreatePresenceSessionId(): string {
  const key = 'ruangkelas_presence_sid';
  try {
    const existing = window.sessionStorage.getItem(key);
    if (existing && /^[A-Za-z0-9._-]{8,64}$/.test(existing)) {
      return existing;
    }
    const generated =
      typeof crypto !== 'undefined' && typeof crypto.randomUUID === 'function'
        ? `sid-${crypto.randomUUID()}`
        : `sid-${Date.now().toString(36)}-${Math.random().toString(36).slice(2, 10)}`;
    window.sessionStorage.setItem(key, generated);
    return generated;
  } catch {
    return `sid-${Date.now().toString(36)}-${Math.random().toString(36).slice(2, 10)}`;
  }
}

export default function App() {
  const [presenceSessionId] = useState<string>(() => getOrCreatePresenceSessionId());
  const [currentUser, setCurrentUser] = useState<UserAccount | null>(() => {
    try {
      const saved = localStorage.getItem('ruangkelas_user');
      if (!saved) return null;
      const parsed = JSON.parse(saved) as Partial<UserAccount> | null;
      if (
        parsed &&
        typeof parsed === 'object' &&
        typeof parsed.id === 'string' &&
        parsed.id.trim() !== '' &&
        typeof parsed.role === 'string' &&
        parsed.role.trim() !== ''
      ) {
        return parsed as UserAccount;
      }
      localStorage.removeItem('ruangkelas_user');
      return null;
    } catch {
      return null;
    }
  });

  const [activeMenu, setActiveMenu] = useState<MenuKey>(() => getDefaultMenuForUser(currentUser));
  const role: UserRole =
    currentUser?.role === 'admin' || currentUser?.role === 'sekretaris'
      ? 'guru'
      : currentUser?.role || 'guru';
  const isReadOnlyStudentOrSecretary =
    currentUser?.role === 'siswa' || currentUser?.role === 'sekretaris';
  const [state, setState] = useState<SchoolState | null>(null);
  const [loginData, setLoginData] = useState<{
    classes: SchoolState['classes'];
    students: SchoolState['students'];
    users: SchoolState['users'];
    loginSettings?: SchoolState['loginSettings'];
    schoolCity?: string;
  } | null>(null);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState('');
  const [mobileMenuOpen, setMobileMenuOpen] = useState(false);
  const [cbtExamLocked, setCbtExamLocked] = useState(false);
  const [studentClassFilter, setStudentClassFilter] = useState<string>('ALL');
  const [attendanceMenuOpen, setAttendanceMenuOpen] = useState(() =>
    getDefaultMenuForUser(currentUser).startsWith('absensi-')
  );
  const [gradingMenuOpen, setGradingMenuOpen] = useState(() =>
    getDefaultMenuForUser(currentUser).startsWith('penilaian-')
  );
  const [curhatMenuOpen, setCurhatMenuOpen] = useState(() =>
    getDefaultMenuForUser(currentUser).startsWith('curhat-')
  );
  const [disciplineMenuOpen, setDisciplineMenuOpen] = useState(() =>
    getDefaultMenuForUser(currentUser).startsWith('kedisiplinan-')
  );
  const [raportStsMenuOpen, setRaportStsMenuOpen] = useState(() =>
    getDefaultMenuForUser(currentUser).startsWith('raport-sts-')
  );
  const [raportSemesterMenuOpen, setRaportSemesterMenuOpen] = useState(() =>
    getDefaultMenuForUser(currentUser).startsWith('raport-semester-')
  );
  const [tkaMenuOpen, setTkaMenuOpen] = useState(() =>
    getDefaultMenuForUser(currentUser).startsWith('analisis-tka-')
  );
  const [cbtMenuOpen, setCbtMenuOpen] = useState(() => {
    const def = getDefaultMenuForUser(currentUser);
    return def === 'ujian-cbt' || (def.startsWith('ujian-cbt-') && !isCbt2MenuKey(def));
  });
  const [cbt2MenuOpen, setCbt2MenuOpen] = useState(() =>
    isCbt2MenuKey(getDefaultMenuForUser(currentUser))
  );
  const autoBackupRunningRef = useRef(false);
  const [activeYearNotifVisible, setActiveYearNotifVisible] = useState(false);
  const [activeYearNotifReason, setActiveYearNotifReason] = useState<'active' | 'changed'>('active');
  const lastNotifiedPeriodRef = useRef<string>('');
  const activeYearNotifTimerRef = useRef<number | null>(null);

  const [presence, setPresence] = useState<OnlinePresenceResponse | null>(null);
  const [presenceLoading, setPresenceLoading] = useState(false);
  const [activeUsersNotifVisible, setActiveUsersNotifVisible] = useState(false);
  const [activeUsersNotifReason, setActiveUsersNotifReason] = useState<'login' | 'joined' | 'manual'>('login');
  const [newlyJoinedUsers, setNewlyJoinedUsers] = useState<OnlinePresenceEntry[]>([]);
  const activeUsersNotifTimerRef = useRef<number | null>(null);
  const hasShownInitialPresenceNotifRef = useRef(false);
  const lastPresenceUserKeyRef = useRef('');
  const prevPresenceKeysRef = useRef<Set<string>>(new Set());
  const newlyJoinedMapRef = useRef<Map<string, { entry: OnlinePresenceEntry; joinedAt: number }>>(new Map());
  const classesRef = useRef(state?.classes);
  classesRef.current = state?.classes;
  const presenceInFlightRef = useRef(false);

  const activeAcademicPeriod =
    state?.academicYears?.find((p) => p.id === state.activeAcademicYearId) ||
    state?.academicYears?.find((p) => p.isActive);
  const activeAcademicYearValue =
    activeAcademicPeriod?.year || state?.activeAcademicYear || '';
  const activeSemesterValue =
    activeAcademicPeriod?.semester || state?.activeSemester || 'Ganjil';

  const clearActiveYearNotifTimer = useCallback(() => {
    if (activeYearNotifTimerRef.current !== null) {
      window.clearTimeout(activeYearNotifTimerRef.current);
      activeYearNotifTimerRef.current = null;
    }
  }, []);

  const scheduleActiveYearNotifDismiss = useCallback(
    (delayMs = 8000) => {
      clearActiveYearNotifTimer();
      activeYearNotifTimerRef.current = window.setTimeout(() => {
        setActiveYearNotifVisible(false);
        activeYearNotifTimerRef.current = null;
      }, delayMs);
    },
    [clearActiveYearNotifTimer]
  );

  const showActiveYearNotif = useCallback(
    (reason: 'active' | 'changed' = 'active') => {
      setActiveYearNotifReason(reason);
      setActiveYearNotifVisible(true);
      scheduleActiveYearNotifDismiss(8000);
    },
    [scheduleActiveYearNotifDismiss]
  );

  const dismissActiveYearNotif = useCallback(() => {
    clearActiveYearNotifTimer();
    setActiveYearNotifVisible(false);
  }, [clearActiveYearNotifTimer]);

  const clearActiveUsersNotifTimer = useCallback(() => {
    if (activeUsersNotifTimerRef.current !== null) {
      window.clearTimeout(activeUsersNotifTimerRef.current);
      activeUsersNotifTimerRef.current = null;
    }
  }, []);

  const scheduleActiveUsersNotifDismiss = useCallback(
    (delayMs = 10000) => {
      clearActiveUsersNotifTimer();
      activeUsersNotifTimerRef.current = window.setTimeout(() => {
        setActiveUsersNotifVisible(false);
        activeUsersNotifTimerRef.current = null;
      }, delayMs);
    },
    [clearActiveUsersNotifTimer]
  );

  const showActiveUsersNotif = useCallback(
    (reason: 'login' | 'joined' | 'manual' = 'manual', joined: OnlinePresenceEntry[] = []) => {
      if (!currentUser) return;
      setActiveUsersNotifReason(reason);
      if (reason === 'joined' && joined.length > 0) {
        setNewlyJoinedUsers(joined);
      } else if (reason === 'login') {
        setNewlyJoinedUsers([]);
      }
      setActiveUsersNotifVisible(true);
      scheduleActiveUsersNotifDismiss(10000);
    },
    [currentUser, scheduleActiveUsersNotifDismiss]
  );

  const dismissActiveUsersNotif = useCallback(() => {
    clearActiveUsersNotifTimer();
    setActiveUsersNotifVisible(false);
  }, [clearActiveUsersNotifTimer]);

  useEffect(() => {
    return () => {
      clearActiveYearNotifTimer();
      clearActiveUsersNotifTimer();
    };
  }, [clearActiveYearNotifTimer, clearActiveUsersNotifTimer]);

  useEffect(() => {
    if (!currentUser) {
      lastNotifiedPeriodRef.current = '';
      clearActiveYearNotifTimer();
      setActiveYearNotifVisible(false);
      return;
    }
    if (!activeAcademicYearValue) return;

    const periodKey = `${currentUser.id}|${state?.activeAcademicYearId || ''}|${activeAcademicYearValue}|${activeSemesterValue}`;
    if (lastNotifiedPeriodRef.current === periodKey) return;

    const prevUserPrefix = `${currentUser.id}|`;
    const isPeriodSwitch =
      lastNotifiedPeriodRef.current !== '' &&
      lastNotifiedPeriodRef.current.startsWith(prevUserPrefix);
    lastNotifiedPeriodRef.current = periodKey;
    showActiveYearNotif(isPeriodSwitch ? 'changed' : 'active');
  }, [
    currentUser,
    state?.activeAcademicYearId,
    activeAcademicYearValue,
    activeSemesterValue,
    clearActiveYearNotifTimer,
    showActiveYearNotif,
  ]);

  const fetchState = useCallback(async () => {
    try {
      if (!currentUser) {
        const light = await api.getLoginState();
        setLoginData(light);
      } else {
        const data = await api.getState();
        setState(data);
        setLoginData(null);
        const latestSelf = (data.users || []).find((u) => u.id === currentUser.id);
        if (latestSelf && latestSelf.role === 'sekretaris') {
          const changed =
            latestSelf.classId !== currentUser.classId ||
            Boolean(latestSelf.lockLoginSelection) !== Boolean(currentUser.lockLoginSelection) ||
            latestSelf.name !== currentUser.name;
          if (changed) {
            setCurrentUser(latestSelf);
            localStorage.setItem('ruangkelas_user', JSON.stringify(latestSelf));
            if (latestSelf.lockLoginSelection && latestSelf.classId) {
              setStudentClassFilter(latestSelf.classId);
            }
          }
        }
      }
      setError('');
    } catch (err) {
      setError(err instanceof Error ? err.message : 'Gagal memuat data sekolah.');
    } finally {
      setLoading(false);
    }
  }, [currentUser]);

  useEffect(() => {
    void fetchState();
  }, [fetchState]);

  const silentSyncState = useCallback(async () => {
    if (!currentUser) return;
    try {
      const data = await api.getState();
      setState((prev) => {
        if (prev && JSON.stringify(prev) === JSON.stringify(data)) {
          return prev;
        }
        return data;
      });
    } catch {
      // Abaikan kesalahan sementara saat sinkronisasi latar belakang
    }
  }, [currentUser]);

  useEffect(() => {
    if (!currentUser) return;
    if (normalizeLegacyMenuKey(activeMenu) !== 'dashboard') return;

    let lastSyncAt = Date.now();
    const runSync = (force = false) => {
      const now = Date.now();
      if (!force && now - lastSyncAt < 4000) return;
      lastSyncAt = now;
      void silentSyncState();
    };

    runSync(true);
    const timer = window.setInterval(() => runSync(true), 15000);
    const onFocusOrVisible = () => {
      if (document.visibilityState === 'visible') {
        runSync(false);
      }
    };
    window.addEventListener('focus', onFocusOrVisible);
    document.addEventListener('visibilitychange', onFocusOrVisible);
    return () => {
      window.clearInterval(timer);
      window.removeEventListener('focus', onFocusOrVisible);
      document.removeEventListener('visibilitychange', onFocusOrVisible);
    };
  }, [currentUser, activeMenu, silentSyncState]);

  const refreshPresence = useCallback(async () => {
    if (!currentUser) return;
    setPresenceLoading(true);
    try {
      const res = await api.getPresence();
      setPresence(res);
      const allEntries = [...(res.staff || []), ...(res.student || [])];
      const nextKeys = new Set(allEntries.map((entry) => getPresenceEntryKey(entry)));

      if (!hasShownInitialPresenceNotifRef.current) {
        hasShownInitialPresenceNotifRef.current = true;
        prevPresenceKeysRef.current = nextKeys;
        newlyJoinedMapRef.current.clear();
        const sessUserKey = `${currentUser.id}|${currentUser.role}`;
        if (currentUser.role === 'admin') {
          showActiveUsersNotif('login', []);
        } else {
          try {
            const sessKey = 'sksd_react_notified_active_users_v1';
            if (window.sessionStorage.getItem(sessKey) !== sessUserKey) {
              window.sessionStorage.setItem(sessKey, sessUserKey);
              showActiveUsersNotif('login', []);
            }
          } catch {
            showActiveUsersNotif('login', []);
          }
        }
      } else {
        const nowMs = Date.now();
        const joined = allEntries.filter((entry) => {
          const key = getPresenceEntryKey(entry);
          return (
            Boolean(key) &&
            !prevPresenceKeysRef.current.has(key) &&
            !isSelfPresenceEntry(entry, currentUser, classesRef.current, res.clientIp)
          );
        });
        prevPresenceKeysRef.current = nextKeys;

        joined.forEach((entry) => {
          const key = getPresenceEntryKey(entry);
          if (key) {
            newlyJoinedMapRef.current.set(key, { entry, joinedAt: nowMs });
          }
        });

        for (const [k, item] of newlyJoinedMapRef.current.entries()) {
          if (!nextKeys.has(k) || nowMs - item.joinedAt > 25000) {
            newlyJoinedMapRef.current.delete(k);
          }
        }

        const activeRecent: OnlinePresenceEntry[] = [];
        for (const entry of allEntries) {
          const key = getPresenceEntryKey(entry);
          if (key && newlyJoinedMapRef.current.has(key)) {
            activeRecent.push(entry);
          }
        }

        if (joined.length > 0 && currentUser.role === 'admin') {
          showActiveUsersNotif('joined', activeRecent);
        } else {
          setNewlyJoinedUsers((prev) => {
            if (prev.length === 0 && activeRecent.length === 0) return prev;
            const prevKeys = prev.map((e) => getPresenceEntryKey(e)).join('|');
            const nextRecentKeys = activeRecent.map((e) => getPresenceEntryKey(e)).join('|');
            if (prevKeys === nextRecentKeys && prev.length === activeRecent.length) {
              return activeRecent.length === 0 ? prev : activeRecent;
            }
            return activeRecent;
          });
        }
      }
    } catch {
      // ignore transient network errors during background presence refresh
    } finally {
      setPresenceLoading(false);
    }
  }, [currentUser, showActiveUsersNotif]);

  useEffect(() => {
    if (!currentUser) {
      lastPresenceUserKeyRef.current = '';
      setPresence(null);
      setNewlyJoinedUsers([]);
      newlyJoinedMapRef.current.clear();
      hasShownInitialPresenceNotifRef.current = false;
      prevPresenceKeysRef.current = new Set();
      clearActiveUsersNotifTimer();
      setActiveUsersNotifVisible(false);
      return;
    }

    const userKey = `${currentUser.id}|${currentUser.role}`;
    if (lastPresenceUserKeyRef.current !== userKey) {
      lastPresenceUserKeyRef.current = userKey;
      hasShownInitialPresenceNotifRef.current = false;
      prevPresenceKeysRef.current = new Set();
      newlyJoinedMapRef.current.clear();
    }

    const normalizedMenu = normalizeLegacyMenuKey(activeMenu);
    const activeMenuDisplay =
      normalizedMenu === 'users-admin'
        ? 'Administrator Sistem'
        : normalizedMenu === 'backup-restore'
        ? 'Backup & Restore'
        : NAV_ITEMS.find((n) => n.key === normalizedMenu)?.label ||
          ATTENDANCE_SUBITEMS.find((s) => s.key === normalizedMenu)?.label ||
          GRADING_SUBITEMS.find((s) => s.key === normalizedMenu)?.label ||
          CURHAT_SUBITEMS.find((s) => s.key === normalizedMenu)?.label ||
          DISCIPLINE_SUBITEMS.find((s) => s.key === normalizedMenu)?.label ||
          RAPORT_STS_SUBITEMS.find((s) => s.key === normalizedMenu)?.label ||
          RAPORT_SEMESTER_SUBITEMS.find((s) => s.key === normalizedMenu)?.label ||
          TKA_SUBITEMS.find((s) => s.key === normalizedMenu)?.label ||
          CBT_SUBITEMS.find((s) => s.key === normalizedMenu)?.label ||
          'Dashboard';

    let cancelled = false;

    const pushHeartbeatAndRefresh = async () => {
      if (presenceInFlightRef.current) return;
      presenceInFlightRef.current = true;
      try {
        try {
          await api.sendPresenceHeartbeat({
            sessionId: presenceSessionId,
            user: {
              id: currentUser.id,
              username: currentUser.username,
              name: currentUser.name,
              role: currentUser.role,
              classId: currentUser.classId,
              studentId: currentUser.studentId,
            },
            activeMenuLabel: activeMenuDisplay,
          });
        } catch {
          // ignore transient network errors on background heartbeat
        }
        if (!cancelled) {
          await refreshPresence();
        }
      } finally {
        presenceInFlightRef.current = false;
      }
    };

    void pushHeartbeatAndRefresh();
    const timer = window.setInterval(() => {
      void pushHeartbeatAndRefresh();
    }, 5000);

    const handleVisibilityOrFocus = () => {
      if (document.visibilityState === 'visible') {
        void pushHeartbeatAndRefresh();
      }
    };

    const handleLeaveBeacon = () => {
      try {
        if (typeof navigator !== 'undefined' && typeof navigator.sendBeacon === 'function') {
          navigator.sendBeacon(
            '/api/presence/leave',
            new Blob([JSON.stringify({ sessionId: presenceSessionId })], {
              type: 'application/json',
            })
          );
        }
      } catch {
        // ignore beacon failure
      }
    };

    document.addEventListener('visibilitychange', handleVisibilityOrFocus);
    window.addEventListener('focus', handleVisibilityOrFocus);
    window.addEventListener('pagehide', handleLeaveBeacon);
    return () => {
      cancelled = true;
      window.clearInterval(timer);
      document.removeEventListener('visibilitychange', handleVisibilityOrFocus);
      window.removeEventListener('focus', handleVisibilityOrFocus);
      window.removeEventListener('pagehide', handleLeaveBeacon);
    };
  }, [currentUser, activeMenu, presenceSessionId, refreshPresence, showActiveUsersNotif, clearActiveUsersNotifTimer]);

  // Background scheduler untuk Backup Otomatis (Admin)
  useEffect(() => {
    if (currentUser?.role !== 'admin') return;
    const cfg = state?.autoBackupSettings;
    if (!cfg || !cfg.enabled) return;

    const timerMs = getTimerDurationMs(cfg);
    const existingNext = getStoredNextAutoBackupAt();
    if (!existingNext) {
      const lastMs = cfg.lastBackupAt ? new Date(cfg.lastBackupAt).getTime() : 0;
      const computedNext =
        lastMs && !Number.isNaN(lastMs) ? Math.max(Date.now() + 1000, lastMs + timerMs) : Date.now() + timerMs;
      setStoredNextAutoBackupAt(computedNext);
    }

    const runCheck = async () => {
      if (autoBackupRunningRef.current) return;
      if (!isMatchingScheduleDay(cfg.scheduleDay)) return;
      const targetAt = getStoredNextAutoBackupAt();
      if (!targetAt || Date.now() < targetAt) return;

      autoBackupRunningRef.current = true;
      setStoredNextAutoBackupAt(Date.now() + timerMs);
      try {
        if (cfg.driveUrl.trim()) {
          const res = await api.sendBackupToDrive({
            driveUrl: cfg.driveUrl.trim(),
            driveFolderId: cfg.driveFolderId || '',
            triggerSource: 'auto',
          });
          setState((prev) =>
            prev ? { ...prev, autoBackupSettings: res.settings } : prev
          );
        } else {
          setState((prev) =>
            prev?.autoBackupSettings
              ? {
                  ...prev,
                  autoBackupSettings: {
                    ...prev.autoBackupSettings,
                    connectionStatus: 'disconnected',
                    lastStatusMessage:
                      'Terputus Hubungan — URL Drive belum diatur untuk backup otomatis.',
                  },
                }
              : prev
          );
        }
      } catch (err) {
        const msg = err instanceof Error ? err.message : 'Gagal menjalankan backup otomatis.';
        setState((prev) =>
          prev?.autoBackupSettings
            ? {
                ...prev,
                autoBackupSettings: {
                  ...prev.autoBackupSettings,
                  connectionStatus: 'disconnected',
                  lastStatusMessage: `Terputus Hubungan — ${msg}`,
                },
              }
            : prev
        );
      } finally {
        autoBackupRunningRef.current = false;
      }
    };

    const timer = window.setInterval(() => {
      void runCheck();
    }, 5000);
    return () => window.clearInterval(timer);
  }, [currentUser?.role, state?.autoBackupSettings]);

  useEffect(() => {
    if (!currentUser) {
      setCbtExamLocked(false);
      return;
    }
    const candidate = normalizeLegacyMenuKey(activeMenu);
    const onAnyCbt = candidate === 'ujian-cbt' || candidate.startsWith('ujian-cbt-');
    if (!onAnyCbt) {
      setCbtExamLocked(false);
    }
  }, [currentUser, activeMenu]);

  function syncSubmenuState(targetMenu: MenuKey) {
    setAttendanceMenuOpen(targetMenu.startsWith('absensi-'));
    setGradingMenuOpen(targetMenu.startsWith('penilaian-'));
    setCurhatMenuOpen(targetMenu.startsWith('curhat-'));
    setDisciplineMenuOpen(targetMenu.startsWith('kedisiplinan-'));
    setRaportStsMenuOpen(targetMenu.startsWith('raport-sts-'));
    setRaportSemesterMenuOpen(targetMenu.startsWith('raport-semester-'));
    setTkaMenuOpen(targetMenu.startsWith('analisis-tka-'));
    setCbtMenuOpen(
      targetMenu === 'ujian-cbt' ||
        (targetMenu.startsWith('ujian-cbt-') && !isCbt2MenuKey(targetMenu))
    );
    setCbt2MenuOpen(isCbt2MenuKey(targetMenu));
  }

  function handleNavigate(menu: MenuKey) {
    const targetMenu: MenuKey = normalizeLegacyMenuKey(menu);
    setActiveMenu(targetMenu);
    syncSubmenuState(targetMenu);
    setMobileMenuOpen(false);
  }

  function handleLogout() {
    void api.leavePresence(presenceSessionId).catch(() => {});
    setCbtExamLocked(false);
    dismissActiveYearNotif();
    dismissActiveUsersNotif();
    newlyJoinedMapRef.current.clear();
    prevPresenceKeysRef.current = new Set();
    hasShownInitialPresenceNotifRef.current = false;
    lastNotifiedPeriodRef.current = '';
    setCurrentUser(null);
    setState(null);
    setActiveMenu('dashboard');
    syncSubmenuState('dashboard');
    localStorage.removeItem('ruangkelas_user');
    try {
      window.sessionStorage.removeItem('sksd_react_notified_active_users_v1');
    } catch {
      // ignore storage errors
    }
  }

  function handleSelectClassForStudents(classId: string) {
    if (isLoginSelectionLocked && currentUser?.classId) {
      setStudentClassFilter(currentUser.classId);
      handleNavigate('siswa');
      return;
    }
    setStudentClassFilter(classId);
    handleNavigate('siswa');
  }

  const resolvedWebsiteLogoUrl = resolveMediaAssetUrl(
    state?.loginSettings?.websiteLogoUrl ?? loginData?.loginSettings?.websiteLogoUrl ?? ''
  );
  const resolvedAdminMenuLogoUrl = resolveMediaAssetUrl(
    state?.loginSettings?.websiteLogoUrl || state?.loginSettings?.logoUrl || ''
  );

  useEffect(() => {
    const existing = document.querySelector<HTMLLinkElement>('link[data-app-favicon="true"]');
    if (resolvedWebsiteLogoUrl) {
      const link = existing || document.createElement('link');
      link.rel = 'icon';
      link.setAttribute('data-app-favicon', 'true');
      link.href = resolvedWebsiteLogoUrl;
      if (!existing) {
        document.head.appendChild(link);
      }
    } else if (existing) {
      existing.remove();
    }
  }, [resolvedWebsiteLogoUrl]);

  if (!currentUser) {
    return (
      <LoginView
        classes={loginData?.classes || state?.classes || []}
        students={loginData?.students || state?.students || []}
        studentPortalUsers={
          loginData?.users ||
          (state?.users || []).filter((u) => u.role === 'siswa')
        }
        loadingData={loading}
        loginSettings={loginData?.loginSettings || state?.loginSettings}
        schoolCity={loginData?.schoolCity || state?.stsSettings?.city}
        onLoginSuccess={(u) => {
          setLoading(true);
          setCurrentUser(u);
          if ((u.role === 'siswa' || u.role === 'sekretaris') && u.lockLoginSelection && u.classId) {
            setStudentClassFilter(u.classId);
          }
          localStorage.setItem('ruangkelas_user', JSON.stringify(u));
          const defaultMenu = getDefaultMenuForUser(u);
          setActiveMenu(defaultMenu);
          syncSubmenuState(defaultMenu);
        }}
      />
    );
  }

  const isStudentPortal = currentUser.role === 'siswa';
  const isClassAccount =
    (isStudentPortal && !currentUser.studentId) || currentUser.role === 'sekretaris';
  const isLoginSelectionLocked =
    (isStudentPortal && Boolean(currentUser.lockLoginSelection)) ||
    (currentUser.role === 'sekretaris' &&
      Boolean(currentUser.lockLoginSelection && currentUser.classId));

  function isMenuAllowed(key: string): boolean {
    if (currentUser?.role === 'admin') return true;
    if (key === 'dashboard') return true;
    if (key === 'users-admin' || key === 'backup-restore' || key === 'daftar-akun-aktif') return false;
    const allowed = currentUser?.allowedMenus;
    if (!allowed || allowed.length === 0) {
      if (isCbt2MenuKey(key) && isClassAccount) {
        return key === 'ujian-cbt-2' || key === 'ujian-cbt-2-dashboard';
      }
      if (isStudentPortal) {
        if (isCbt2MenuKey(key)) {
          if (key === 'ujian-cbt-2') return true;
          const sub = CBT2_SUBITEMS.find((s) => s.key === key);
          return Boolean(sub && canRoleAccessCbt2Item(sub, 'siswa'));
        }
        return (
          key === 'dashboard' ||
          key === 'raport-sts-cetak' ||
          (key === 'catatan-guru-wali' && !isClassAccount) ||
          key === 'analisis-tka-tka' ||
          key === 'curhat' ||
          key === 'curhat-tulis' ||
          key === 'curhat-daftar' ||
          key === 'ujian-cbt' ||
          key === 'ujian-cbt-peserta'
        );
      }
      return true;
    }
    if (key === 'absensi-daftar-tidak-hadir') {
      return (
        allowed.includes('absensi-daftar-tidak-hadir') ||
        allowed.includes('absensi-ketidakhadiran')
      );
    }
    if (key === 'absensi-data-masuk-semua') {
      return (
        allowed.includes('absensi-data-masuk-semua') ||
        allowed.includes('absensi-masuk-semua')
      );
    }
    if (key === 'absensi-mbolos-riwayat') {
      return (
        allowed.includes('absensi-mbolos-riwayat') ||
        allowed.includes('absensi-mbolos-input')
      );
    }
    if (key === 'raport-semester-peringkat-global') {
      return (
        allowed.includes('raport-semester-peringkat-global') ||
        allowed.includes('raport-semester-peringkat')
      );
    }
    if (key === 'penilaian') {
      return (
        allowed.includes('penilaian') ||
        allowed.includes('penilaian-input') ||
        allowed.includes('penilaian-rekap')
      );
    }
    if (key === 'penilaian-input') {
      return allowed.includes('penilaian') || allowed.includes('penilaian-input');
    }
    if (key === 'penilaian-rekap') {
      return allowed.includes('penilaian') || allowed.includes('penilaian-rekap');
    }
    if (key === 'curhat') {
      return (
        allowed.includes('curhat') ||
        allowed.includes('curhat-tulis') ||
        allowed.includes('curhat-daftar')
      );
    }
    if (key === 'curhat-tulis') {
      return allowed.includes('curhat') || allowed.includes('curhat-tulis');
    }
    if (key === 'curhat-daftar') {
      return allowed.includes('curhat') || allowed.includes('curhat-daftar');
    }
    if (
      key === 'kedisiplinan-catat' ||
      key === 'kedisiplinan-harian' ||
      key === 'kedisiplinan-bulanan' ||
      key === 'kedisiplinan-tahunan'
    ) {
      return allowed.includes('kedisiplinan-pelanggaran') || allowed.includes(key as MenuKey);
    }
    if (key === 'kedisiplinan-pelanggaran') {
      return (
        allowed.includes('kedisiplinan-pelanggaran') ||
        allowed.includes('kedisiplinan-catat') ||
        allowed.includes('kedisiplinan-harian') ||
        allowed.includes('kedisiplinan-bulanan') ||
        allowed.includes('kedisiplinan-tahunan')
      );
    }
    if (key === 'ujian-cbt') {
      if (isStudentPortal) {
        return allowed.includes('ujian-cbt') || allowed.includes('ujian-cbt-peserta');
      }
      return (
        allowed.includes('ujian-cbt') ||
        CBT_SUBITEMS.some((s) => allowed.includes(s.key))
      );
    }
    if (isCbt2MenuKey(key)) {
      const cbt2Role = isStudentPortal ? 'siswa' : 'guru';
      if (isClassAccount) {
        if (key !== 'ujian-cbt-2' && key !== 'ujian-cbt-2-dashboard') return false;
        return (
          allowed.includes('ujian-cbt-2') ||
          allowed.includes('ujian-cbt-2-dashboard') ||
          CBT2_SUBITEMS.some((s) => canRoleAccessCbt2Item(s, cbt2Role) && allowed.includes(s.key))
        );
      }
      if (key === 'ujian-cbt-2') {
        return (
          allowed.includes('ujian-cbt-2') ||
          CBT2_SUBITEMS.some((s) => canRoleAccessCbt2Item(s, cbt2Role) && allowed.includes(s.key))
        );
      }
      const sub = CBT2_SUBITEMS.find((s) => s.key === key);
      if (sub && !canRoleAccessCbt2Item(sub, cbt2Role)) return false;
      return (
        allowed.includes('ujian-cbt-2') ||
        allowed.includes(key as MenuKey)
      );
    }
    if (key.startsWith('ujian-cbt-')) {
      if (isStudentPortal) {
        return (
          key === 'ujian-cbt-peserta' &&
          (allowed.includes('ujian-cbt') || allowed.includes('ujian-cbt-peserta'))
        );
      }
      return allowed.includes('ujian-cbt') || allowed.includes(key as MenuKey);
    }
    if (key === 'catatan-guru-wali') {
      if (isClassAccount) return false;
      return allowed.includes('catatan-guru-wali') || allowed.includes('ujian-cbt-2-siswa-catatan');
    }
    return allowed.includes(key as MenuKey);
  }

  const candidateMenu: MenuKey = normalizeLegacyMenuKey(activeMenu);
  const effectiveMenu: MenuKey = isMenuAllowed(candidateMenu)
    ? candidateMenu
    : getDefaultMenuForUser(currentUser);

  const isAttendanceActive = effectiveMenu.startsWith('absensi-');
  const activeAttendanceItem = ATTENDANCE_SUBITEMS.find((s) => s.key === effectiveMenu);
  const isGradingActive = effectiveMenu.startsWith('penilaian-');
  const activeGradingItem = GRADING_SUBITEMS.find((s) => s.key === effectiveMenu);
  const isCurhatActive = effectiveMenu.startsWith('curhat-');
  const activeCurhatItem = CURHAT_SUBITEMS.find((s) => s.key === effectiveMenu);
  const isDisciplineActive = effectiveMenu.startsWith('kedisiplinan-');
  const activeDisciplineItem = DISCIPLINE_SUBITEMS.find((s) => s.key === effectiveMenu);
  const isRaportStsActive = effectiveMenu.startsWith('raport-sts-');
  const activeRaportStsItem = RAPORT_STS_SUBITEMS.find((s) => s.key === effectiveMenu);
  const isCatatanGuruWaliActive = effectiveMenu === 'catatan-guru-wali';
  const isRaportSemesterActive = effectiveMenu.startsWith('raport-semester-');
  const activeRaportSemesterItem = RAPORT_SEMESTER_SUBITEMS.find((s) => s.key === effectiveMenu);
  const isTkaActive = effectiveMenu.startsWith('analisis-tka-');
  const activeTkaItem = TKA_SUBITEMS.find((s) => s.key === effectiveMenu);
  const isCbt2Active = isCbt2MenuKey(effectiveMenu);
  const activeCbt2Item =
    CBT2_SUBITEMS.find((s) => s.key === effectiveMenu) ||
    (effectiveMenu === 'ujian-cbt-2' ? CBT2_SUBITEMS[0] : undefined);
  const isCbtActive =
    effectiveMenu === 'ujian-cbt' ||
    (effectiveMenu.startsWith('ujian-cbt-') && !isCbt2MenuKey(effectiveMenu));
  const activeCbtItem = CBT_SUBITEMS.find((s) => s.key === effectiveMenu) || (effectiveMenu === 'ujian-cbt' ? (isStudentPortal ? CBT_SUBITEMS.find((s) => s.key === 'ujian-cbt-peserta') : CBT_SUBITEMS[0]) : undefined);
  const activeNavLabel =
    effectiveMenu === 'users-admin'
      ? 'Administrator Sistem'
      : effectiveMenu === 'backup-restore'
      ? 'Backup & Restore'
      : effectiveMenu === 'catatan-guru-wali'
      ? 'Catatan Guru & Wali'
      : NAV_ITEMS.find((n) => n.key === effectiveMenu)?.label ||
        (activeAttendanceItem
          ? `Absensi / ${activeAttendanceItem.label}`
          : activeGradingItem
          ? `Penilaian Guru / ${activeGradingItem.label}`
          : activeCurhatItem
          ? `Ruang Curhat / ${activeCurhatItem.label}`
          : activeDisciplineItem
          ? `Kedisiplinan / ${activeDisciplineItem.label}`
          : activeRaportStsItem
          ? `Raport-STS / ${activeRaportStsItem.label}`
          : activeRaportSemesterItem
          ? `Raport-Semester / ${activeRaportSemesterItem.label}`
          : activeTkaItem
          ? `Analisis Nilai TKA / ${activeTkaItem.label}`
          : isCbt2Active
          ? activeCbt2Item
            ? activeCbt2Item.label
            : 'Dashboard'
          : activeCbtItem
          ? activeCbtItem.label
          : 'Dashboard');

  const appearanceSettings = normalizeLoginSettings(state?.loginSettings);
  const appBgUrl = resolveMediaAssetUrl(appearanceSettings.appBackgroundUrl);
  const appBgTransparency = Math.max(
    1,
    Math.min(100, Number(appearanceSettings.appBackgroundOpacity ?? 80))
  );
  const appBgLayerOpacity = Number(((100 - appBgTransparency) / 100).toFixed(2));

  return (
    <div className="relative min-h-screen text-slate-900 flex">
      {/* Global Background Layer — Semua Tampilan (Transparansi 1%–100%) */}
      <div
        aria-hidden="true"
        className="print:hidden fixed inset-0 z-0 pointer-events-none bg-[#f8fafc] overflow-hidden"
      >
        {appBgUrl ? (
          <img
            src={appBgUrl}
            alt=""
            className="w-full h-full object-cover"
            style={{ opacity: appBgLayerOpacity }}
          />
        ) : (
          <div
            className="w-full h-full"
            style={{
              opacity: appBgLayerOpacity,
              backgroundImage:
                'radial-gradient(at 0% 0%, rgba(99, 102, 241, 0.34) 0px, transparent 52%), radial-gradient(at 100% 0%, rgba(14, 165, 233, 0.32) 0px, transparent 50%), radial-gradient(at 100% 100%, rgba(244, 63, 94, 0.24) 0px, transparent 50%), radial-gradient(at 0% 100%, rgba(16, 185, 129, 0.26) 0px, transparent 50%)',
            }}
          />
        )}
      </div>

      {/* Mobile Drawer Backdrop */}
      {mobileMenuOpen && !cbtExamLocked && (
        <div
          className="fixed inset-0 z-40 bg-slate-900/25 backdrop-blur-xs lg:hidden"
          onClick={() => setMobileMenuOpen(false)}
        />
      )}

      {/* Left Sidebar — Auto-hidden during active CBT exam */}
      {!cbtExamLocked && (
      <aside
        className={`print:hidden fixed lg:sticky lg:top-0 lg:h-screen overflow-y-auto nav-sidebar-scroll shrink-0 inset-y-0 left-0 z-50 w-64 bg-gradient-to-b from-white via-indigo-50/45 to-sky-50/60 backdrop-blur-xl text-slate-800 border-r border-indigo-100/90 shadow-[4px_0_24px_rgba(99,102,241,0.07)] flex flex-col justify-between transition-transform duration-200 lg:translate-x-0 ${
          mobileMenuOpen ? 'translate-x-0' : '-translate-x-full'
        }`}
      >
        <div>
          <div className="h-1 bg-gradient-to-r from-indigo-500 via-sky-500 via-emerald-500 via-amber-500 to-rose-500 cbt-animated-gradient" />
          <div className="h-16 px-5 border-b border-indigo-100/80 bg-white/75 backdrop-blur-sm flex items-center justify-between gap-2">
            <button
              onClick={() => handleNavigate('dashboard')}
              className="flex items-center gap-2.5 min-w-0 text-left cursor-pointer group"
            >
              {appearanceSettings.websiteLogoUrl ? (
                <div className="w-9 h-9 rounded-xl bg-gradient-to-br from-indigo-500 via-sky-500 to-teal-500 p-[2px] shadow-md shadow-indigo-500/20 shrink-0 transition-transform duration-200 group-hover:scale-105 group-hover:-rotate-3">
                  <img
                    src={resolveMediaAssetUrl(appearanceSettings.websiteLogoUrl)}
                    alt="Logo Website"
                    className="w-full h-full rounded-[10px] object-contain bg-white p-0.5"
                  />
                </div>
              ) : (
                <div className="w-9 h-9 rounded-xl bg-gradient-to-br from-indigo-500 via-sky-500 to-teal-500 text-white flex items-center justify-center shadow-md shadow-indigo-500/25 shrink-0 transition-transform duration-200 group-hover:scale-105 group-hover:-rotate-3">
                  <GraduationCap className="w-5 h-5" />
                </div>
              )}
              <span className="text-lg font-extrabold tracking-tight bg-gradient-to-r from-indigo-700 via-sky-600 to-teal-600 bg-clip-text text-transparent cbt-animated-gradient truncate">
                {state?.loginSettings?.appName || 'RuangKelas'}
              </span>
            </button>
            <button
              onClick={() => setMobileMenuOpen(false)}
              aria-label="Tutup menu"
              className="p-1.5 rounded-lg text-slate-500 hover:text-rose-600 hover:bg-rose-50 lg:hidden cursor-pointer transition-colors"
            >
              <X className="w-5 h-5" />
            </button>
          </div>

          <nav className="p-3 space-y-1" aria-label="Menu Utama">
            <>
              {PRIMARY_NAV_ITEMS.some((item) => isMenuAllowed(item.key)) && (
                <div className="px-2.5 pt-1 pb-1 text-[11px] font-semibold text-indigo-500/90 tracking-wide">
                  Utama
                </div>
              )}
              {PRIMARY_NAV_ITEMS.filter((item) => isMenuAllowed(item.key)).map((item) => {
                const Icon = item.icon;
                const isActive = effectiveMenu === item.key;
                const tone = NAV_TONE_STYLES[inferNavTone(item.idleIcon)];
                return (
                  <button
                    key={item.key}
                    onClick={() => handleNavigate(item.key)}
                    className={`nav-item w-full flex items-center gap-3 px-2.5 py-2 text-sm font-medium rounded-xl whitespace-nowrap cursor-pointer ${
                      isActive ? `${tone.activeRow} nav-item-active font-semibold` : tone.hoverRow
                    }`}
                  >
                    <span
                      className={`nav-icon-chip w-8 h-8 rounded-lg flex items-center justify-center shrink-0 ${
                        isActive ? tone.chipActive : tone.chipIdle
                      }`}
                    >
                      <Icon className="w-4 h-4 shrink-0" />
                    </span>
                    <span className="truncate">{item.label}</span>
                  </button>
                );
              })}

              {/* Menu Absensi + Sub-menu menjorok ke dalam */}
              {ATTENDANCE_SUBITEMS.some((sub) => isMenuAllowed(sub.key)) && (
                <div className="pt-0.5">
                  <button
                    type="button"
                    onClick={() => {
                      const firstSub = ATTENDANCE_SUBITEMS.find((sub) => isMenuAllowed(sub.key));
                      if (!attendanceMenuOpen) {
                        setAttendanceMenuOpen(true);
                        setGradingMenuOpen(false);
                        setCurhatMenuOpen(false);
                        setDisciplineMenuOpen(false);
                        setRaportStsMenuOpen(false);
                        setRaportSemesterMenuOpen(false);
                        setTkaMenuOpen(false);
                        setCbtMenuOpen(false);
                        setCbt2MenuOpen(false);
                        if (!isAttendanceActive && firstSub) {
                          handleNavigate(firstSub.key);
                        }
                      } else if (!isAttendanceActive && firstSub) {
                        handleNavigate(firstSub.key);
                      } else {
                        setAttendanceMenuOpen(false);
                      }
                    }}
                    aria-expanded={attendanceMenuOpen}
                    className={`nav-item w-full flex items-center justify-between gap-2 px-2.5 py-2 text-sm font-medium rounded-xl whitespace-nowrap cursor-pointer ${
                      isAttendanceActive
                        ? `${NAV_TONE_STYLES.amber.activeRow} nav-item-active font-semibold`
                        : NAV_TONE_STYLES.amber.hoverRow
                    }`}
                  >
                    <span className="flex items-center gap-3 min-w-0">
                      <span
                        className={`nav-icon-chip w-8 h-8 rounded-lg flex items-center justify-center shrink-0 ${
                          isAttendanceActive
                            ? NAV_TONE_STYLES.amber.chipActive
                            : NAV_TONE_STYLES.amber.chipIdle
                        }`}
                      >
                        <ClipboardCheck className="w-4 h-4 shrink-0" />
                      </span>
                      <span className="truncate">Absensi</span>
                    </span>
                    <ChevronDown
                      className={`w-4 h-4 shrink-0 transition-transform duration-200 ${
                        isAttendanceActive ? 'text-white/90' : 'text-amber-500'
                      } ${attendanceMenuOpen ? 'rotate-0' : '-rotate-90'}`}
                    />
                  </button>

                  {attendanceMenuOpen && (
                    <div className="nav-submenu-enter relative ml-4 pl-2.5 space-y-1 mt-1 pb-0.5">
                      <span
                        aria-hidden="true"
                        className={`absolute left-0 top-1 bottom-1 w-0.5 rounded-full bg-gradient-to-b ${NAV_TONE_STYLES.amber.subLine}`}
                      />
                      {Array.from(
                        new Set(
                          ATTENDANCE_SUBITEMS.filter((sub) => isMenuAllowed(sub.key)).map(
                            (sub) => sub.group,
                          ),
                        ),
                      ).map((grp, grpIdx) => (
                        <div
                          key={grp}
                          className={`space-y-0.5 ${grpIdx > 0 ? 'pt-1 mt-1 border-t border-amber-200/70' : ''}`}
                        >
                          <div className="px-1.5 py-0.5 text-[10px] font-bold uppercase tracking-wide text-amber-700/90">
                            {grp}
                          </div>
                          {ATTENDANCE_SUBITEMS.filter(
                            (sub) => sub.group === grp && isMenuAllowed(sub.key),
                          ).map((sub) => {
                            const SubIcon = sub.icon;
                            const isSubActive = effectiveMenu === sub.key;
                            const subTone = NAV_TONE_STYLES[inferNavTone(sub.idleIcon)];
                            return (
                              <button
                                key={sub.key}
                                type="button"
                                onClick={() => handleNavigate(sub.key)}
                                className={`nav-item w-full flex items-center gap-2 px-1.5 py-1 text-[11.5px] font-medium rounded-lg whitespace-nowrap cursor-pointer ${
                                  isSubActive
                                    ? `${subTone.subActive} nav-item-active font-semibold shadow-2xs`
                                    : 'text-slate-700 hover:bg-gradient-to-r hover:from-white hover:to-amber-50/70 hover:text-slate-900 hover:shadow-2xs'
                                }`}
                              >
                                <span
                                  className={`nav-icon-chip w-5 h-5 rounded-md flex items-center justify-center shrink-0 ${
                                    isSubActive ? subTone.chipActive : subTone.chipIdle
                                  }`}
                                >
                                  <SubIcon className="w-3 h-3 shrink-0" />
                                </span>
                                <span className="truncate">{sub.label}</span>
                              </button>
                            );
                          })}
                        </div>
                      ))}
                    </div>
                  )}
                </div>
              )}

              {(SECONDARY_NAV_ITEMS.some((item) => isMenuAllowed(item.key)) ||
                GRADING_SUBITEMS.some((sub) => isMenuAllowed(sub.key)) ||
                CURHAT_SUBITEMS.some((sub) => isMenuAllowed(sub.key)) ||
                DISCIPLINE_SUBITEMS.some((sub) => isMenuAllowed(sub.key))) && (
                <div className="px-2.5 pt-3 pb-1 text-[11px] font-semibold text-teal-600/90 tracking-wide border-t border-indigo-100/70 mt-2">
                  Akademik &amp; Pembinaan
                </div>
              )}

              {SECONDARY_NAV_ITEMS.filter((item) => isMenuAllowed(item.key)).map((item) => {
                const Icon = item.icon;
                const isActive = effectiveMenu === item.key;
                const tone = NAV_TONE_STYLES[inferNavTone(item.idleIcon)];
                return (
                  <button
                    key={item.key}
                    onClick={() => handleNavigate(item.key)}
                    className={`nav-item w-full flex items-center gap-3 px-2.5 py-2 text-sm font-medium rounded-xl whitespace-nowrap cursor-pointer ${
                      isActive ? `${tone.activeRow} nav-item-active font-semibold` : tone.hoverRow
                    }`}
                  >
                    <span
                      className={`nav-icon-chip w-8 h-8 rounded-lg flex items-center justify-center shrink-0 ${
                        isActive ? tone.chipActive : tone.chipIdle
                      }`}
                    >
                      <Icon className="w-4 h-4 shrink-0" />
                    </span>
                    <span className="truncate">{item.label}</span>
                  </button>
                );
              })}

              {/* Menu Penilaian Guru + Sub-menu menjorok ke dalam */}
              {GRADING_SUBITEMS.some((sub) => isMenuAllowed(sub.key)) && (
                <div className="pt-0.5">
                  <button
                    type="button"
                    onClick={() => {
                      const firstSub = GRADING_SUBITEMS.find((sub) => isMenuAllowed(sub.key));
                      if (!gradingMenuOpen) {
                        setAttendanceMenuOpen(false);
                        setGradingMenuOpen(true);
                        setCurhatMenuOpen(false);
                        setDisciplineMenuOpen(false);
                        setRaportStsMenuOpen(false);
                        setRaportSemesterMenuOpen(false);
                        setTkaMenuOpen(false);
                        setCbtMenuOpen(false);
                        setCbt2MenuOpen(false);
                        if (!isGradingActive && firstSub) {
                          handleNavigate(firstSub.key);
                        }
                      } else if (!isGradingActive && firstSub) {
                        handleNavigate(firstSub.key);
                      } else {
                        setGradingMenuOpen(false);
                      }
                    }}
                    aria-expanded={gradingMenuOpen}
                    className={`nav-item w-full flex items-center justify-between gap-2 px-2.5 py-2 text-sm font-medium rounded-xl whitespace-nowrap cursor-pointer ${
                      isGradingActive
                        ? `${NAV_TONE_STYLES.emerald.activeRow} nav-item-active font-semibold`
                        : NAV_TONE_STYLES.emerald.hoverRow
                    }`}
                  >
                    <span className="flex items-center gap-3 min-w-0">
                      <span
                        className={`nav-icon-chip w-8 h-8 rounded-lg flex items-center justify-center shrink-0 ${
                          isGradingActive
                            ? NAV_TONE_STYLES.emerald.chipActive
                            : NAV_TONE_STYLES.emerald.chipIdle
                        }`}
                      >
                        <FileSpreadsheet className="w-4 h-4 shrink-0" />
                      </span>
                      <span className="truncate">Penilaian Guru</span>
                    </span>
                    <ChevronDown
                      className={`w-4 h-4 shrink-0 transition-transform duration-200 ${
                        isGradingActive ? 'text-white/90' : 'text-emerald-500'
                      } ${gradingMenuOpen ? 'rotate-0' : '-rotate-90'}`}
                    />
                  </button>

                  {gradingMenuOpen && (
                    <div className="nav-submenu-enter relative ml-4 pl-2.5 space-y-0.5 mt-1 pb-0.5">
                      <span
                        aria-hidden="true"
                        className={`absolute left-0 top-1 bottom-1 w-0.5 rounded-full bg-gradient-to-b ${NAV_TONE_STYLES.emerald.subLine}`}
                      />
                      {GRADING_SUBITEMS.filter((sub) => isMenuAllowed(sub.key)).map((sub) => {
                        const SubIcon = sub.icon;
                        const isSubActive = effectiveMenu === sub.key;
                        const subTone = NAV_TONE_STYLES[inferNavTone(sub.idleIcon)];
                        return (
                          <button
                            key={sub.key}
                            type="button"
                            onClick={() => handleNavigate(sub.key)}
                            className={`nav-item w-full flex items-center gap-2 px-1.5 py-1 text-[11.5px] font-medium rounded-lg whitespace-nowrap cursor-pointer ${
                              isSubActive
                                ? `${subTone.subActive} nav-item-active font-semibold shadow-2xs`
                                : 'text-slate-700 hover:bg-gradient-to-r hover:from-white hover:to-emerald-50/70 hover:text-slate-900 hover:shadow-2xs'
                            }`}
                          >
                            <span
                              className={`nav-icon-chip w-5 h-5 rounded-md flex items-center justify-center shrink-0 ${
                                isSubActive ? subTone.chipActive : subTone.chipIdle
                              }`}
                            >
                              <SubIcon className="w-3 h-3 shrink-0" />
                            </span>
                            <span className="truncate">{sub.label}</span>
                          </button>
                        );
                      })}
                    </div>
                  )}
                </div>
              )}

              {/* Menu Ruang Curhat + Sub-menu menjorok ke dalam */}
              {CURHAT_SUBITEMS.some((sub) => isMenuAllowed(sub.key)) && (
                <div className="pt-0.5">
                  <button
                    type="button"
                    onClick={() => {
                      const firstSub = CURHAT_SUBITEMS.find((sub) => isMenuAllowed(sub.key));
                      if (!curhatMenuOpen) {
                        setAttendanceMenuOpen(false);
                        setGradingMenuOpen(false);
                        setCurhatMenuOpen(true);
                        setDisciplineMenuOpen(false);
                        setRaportStsMenuOpen(false);
                        setRaportSemesterMenuOpen(false);
                        setTkaMenuOpen(false);
                        setCbtMenuOpen(false);
                        setCbt2MenuOpen(false);
                        if (!isCurhatActive && firstSub) {
                          handleNavigate(firstSub.key);
                        }
                      } else if (!isCurhatActive && firstSub) {
                        handleNavigate(firstSub.key);
                      } else {
                        setCurhatMenuOpen(false);
                      }
                    }}
                    aria-expanded={curhatMenuOpen}
                    className={`nav-item w-full flex items-center justify-between gap-2 px-2.5 py-2 text-sm font-medium rounded-xl whitespace-nowrap cursor-pointer ${
                      isCurhatActive
                        ? `${NAV_TONE_STYLES.rose.activeRow} nav-item-active font-semibold`
                        : NAV_TONE_STYLES.rose.hoverRow
                    }`}
                  >
                    <span className="flex items-center gap-3 min-w-0">
                      <span
                        className={`nav-icon-chip w-8 h-8 rounded-lg flex items-center justify-center shrink-0 ${
                          isCurhatActive
                            ? NAV_TONE_STYLES.rose.chipActive
                            : NAV_TONE_STYLES.rose.chipIdle
                        }`}
                      >
                        <MessageSquareHeart className="w-4 h-4 shrink-0" />
                      </span>
                      <span className="truncate">Ruang Curhat</span>
                    </span>
                    <ChevronDown
                      className={`w-4 h-4 shrink-0 transition-transform duration-200 ${
                        isCurhatActive ? 'text-white/90' : 'text-rose-500'
                      } ${curhatMenuOpen ? 'rotate-0' : '-rotate-90'}`}
                    />
                  </button>

                  {curhatMenuOpen && (
                    <div className="nav-submenu-enter relative ml-5 pl-3.5 space-y-1 mt-1.5 pb-1">
                      <span
                        aria-hidden="true"
                        className={`absolute left-0 top-1 bottom-1 w-0.5 rounded-full bg-gradient-to-b ${NAV_TONE_STYLES.rose.subLine}`}
                      />
                      {CURHAT_SUBITEMS.filter((sub) => isMenuAllowed(sub.key)).map((sub) => {
                        const SubIcon = sub.icon;
                        const isSubActive = effectiveMenu === sub.key;
                        const subTone = NAV_TONE_STYLES[inferNavTone(sub.idleIcon)];
                        return (
                          <button
                            key={sub.key}
                            type="button"
                            onClick={() => handleNavigate(sub.key)}
                            className={`nav-item w-full flex items-center gap-2.5 px-2 py-1.5 text-xs font-medium rounded-lg whitespace-nowrap cursor-pointer ${
                              isSubActive
                                ? `${subTone.subActive} nav-item-active font-semibold`
                                : 'text-slate-600 hover:bg-white/90 hover:text-slate-900 hover:shadow-xs'
                            }`}
                          >
                            <span
                              className={`nav-icon-chip w-6 h-6 rounded-md flex items-center justify-center shrink-0 ${
                                isSubActive ? subTone.chipActive : subTone.chipIdle
                              }`}
                            >
                              <SubIcon className="w-3.5 h-3.5 shrink-0" />
                            </span>
                            <span className="truncate">{sub.label}</span>
                          </button>
                        );
                      })}
                    </div>
                  )}
                </div>
              )}

              {/* Menu Kedisiplinan + Sub-menu menjorok ke dalam */}
              {DISCIPLINE_SUBITEMS.some((sub) => isMenuAllowed(sub.key)) && (
                <div className="pt-0.5">
                  <button
                    type="button"
                    onClick={() => {
                      const firstSub = DISCIPLINE_SUBITEMS.find((sub) => isMenuAllowed(sub.key));
                      if (!disciplineMenuOpen) {
                        setAttendanceMenuOpen(false);
                        setGradingMenuOpen(false);
                        setCurhatMenuOpen(false);
                        setDisciplineMenuOpen(true);
                        setRaportStsMenuOpen(false);
                        setRaportSemesterMenuOpen(false);
                        setTkaMenuOpen(false);
                        setCbtMenuOpen(false);
                        setCbt2MenuOpen(false);
                        if (!isDisciplineActive && firstSub) {
                          handleNavigate(firstSub.key);
                        }
                      } else if (!isDisciplineActive && firstSub) {
                        handleNavigate(firstSub.key);
                      } else {
                        setDisciplineMenuOpen(false);
                      }
                    }}
                    aria-expanded={disciplineMenuOpen}
                    className={`nav-item w-full flex items-center justify-between gap-2 px-2.5 py-2 text-sm font-medium rounded-xl whitespace-nowrap cursor-pointer ${
                      isDisciplineActive
                        ? `${NAV_TONE_STYLES.red.activeRow} nav-item-active font-semibold`
                        : NAV_TONE_STYLES.red.hoverRow
                    }`}
                  >
                    <span className="flex items-center gap-3 min-w-0">
                      <span
                        className={`nav-icon-chip w-8 h-8 rounded-lg flex items-center justify-center shrink-0 ${
                          isDisciplineActive
                            ? NAV_TONE_STYLES.red.chipActive
                            : NAV_TONE_STYLES.red.chipIdle
                        }`}
                      >
                        <ShieldAlert className="w-4 h-4 shrink-0" />
                      </span>
                      <span className="truncate">Kedisiplinan</span>
                    </span>
                    <ChevronDown
                      className={`w-4 h-4 shrink-0 transition-transform duration-200 ${
                        isDisciplineActive ? 'text-white/90' : 'text-red-500'
                      } ${disciplineMenuOpen ? 'rotate-0' : '-rotate-90'}`}
                    />
                  </button>

                  {disciplineMenuOpen && (
                    <div className="nav-submenu-enter relative ml-5 pl-3.5 space-y-1 mt-1.5 pb-1">
                      <span
                        aria-hidden="true"
                        className={`absolute left-0 top-1 bottom-1 w-0.5 rounded-full bg-gradient-to-b ${NAV_TONE_STYLES.red.subLine}`}
                      />
                      {DISCIPLINE_SUBITEMS.filter((sub) => isMenuAllowed(sub.key)).map((sub) => {
                        const SubIcon = sub.icon;
                        const isSubActive = effectiveMenu === sub.key;
                        const subTone = NAV_TONE_STYLES[inferNavTone(sub.idleIcon)];
                        return (
                          <button
                            key={sub.key}
                            type="button"
                            onClick={() => handleNavigate(sub.key)}
                            className={`nav-item w-full flex items-center gap-2.5 px-2 py-1.5 text-xs font-medium rounded-lg whitespace-nowrap cursor-pointer ${
                              isSubActive
                                ? `${subTone.subActive} nav-item-active font-semibold`
                                : 'text-slate-600 hover:bg-white/90 hover:text-slate-900 hover:shadow-xs'
                            }`}
                          >
                            <span
                              className={`nav-icon-chip w-6 h-6 rounded-md flex items-center justify-center shrink-0 ${
                                isSubActive ? subTone.chipActive : subTone.chipIdle
                              }`}
                            >
                              <SubIcon className="w-3.5 h-3.5 shrink-0" />
                            </span>
                            <span className="truncate">{sub.label}</span>
                          </button>
                        );
                      })}
                    </div>
                  )}
                </div>
              )}

              {(RAPORT_STS_SUBITEMS.some((sub) => isMenuAllowed(sub.key)) ||
                isMenuAllowed('catatan-guru-wali') ||
                RAPORT_SEMESTER_SUBITEMS.some((sub) => isMenuAllowed(sub.key)) ||
                TKA_SUBITEMS.some((sub) => isMenuAllowed(sub.key)) ||
                CBT_SUBITEMS.some((sub) => isMenuAllowed(sub.key)) ||
                CBT2_SUBITEMS.some((sub) => isMenuAllowed(sub.key))) && (
                <div className="px-2.5 pt-3 pb-1 text-[11px] font-semibold text-violet-600/90 tracking-wide border-t border-indigo-100/70 mt-2">
                  Evaluasi &amp; Ujian
                </div>
              )}

              {/* Menu Raport-STS + Sub-menu menjorok ke dalam */}
              {RAPORT_STS_SUBITEMS.some((sub) => isMenuAllowed(sub.key)) && (
                <div className="pt-0.5">
                  <button
                    type="button"
                    onClick={() => {
                      const firstSub = RAPORT_STS_SUBITEMS.find((sub) => isMenuAllowed(sub.key));
                      if (!raportStsMenuOpen) {
                        setAttendanceMenuOpen(false);
                        setGradingMenuOpen(false);
                        setCurhatMenuOpen(false);
                        setDisciplineMenuOpen(false);
                        setRaportStsMenuOpen(true);
                        setRaportSemesterMenuOpen(false);
                        setTkaMenuOpen(false);
                        setCbtMenuOpen(false);
                        setCbt2MenuOpen(false);
                        if (!isRaportStsActive && firstSub) {
                          handleNavigate(firstSub.key);
                        }
                      } else if (!isRaportStsActive && firstSub) {
                        handleNavigate(firstSub.key);
                      } else {
                        setRaportStsMenuOpen(false);
                      }
                    }}
                    aria-expanded={raportStsMenuOpen}
                    className={`nav-item w-full flex items-center justify-between gap-2 px-2.5 py-2 text-sm font-medium rounded-xl whitespace-nowrap cursor-pointer ${
                      isRaportStsActive
                        ? `${NAV_TONE_STYLES.violet.activeRow} nav-item-active font-semibold`
                        : NAV_TONE_STYLES.violet.hoverRow
                    }`}
                  >
                    <span className="flex items-center gap-3 min-w-0">
                      <span
                        className={`nav-icon-chip w-8 h-8 rounded-lg flex items-center justify-center shrink-0 ${
                          isRaportStsActive
                            ? NAV_TONE_STYLES.violet.chipActive
                            : NAV_TONE_STYLES.violet.chipIdle
                        }`}
                      >
                        <FileCheck2 className="w-4 h-4 shrink-0" />
                      </span>
                      <span className="truncate">Raport-STS</span>
                    </span>
                    <ChevronDown
                      className={`w-4 h-4 shrink-0 transition-transform duration-200 ${
                        isRaportStsActive ? 'text-white/90' : 'text-violet-500'
                      } ${raportStsMenuOpen ? 'rotate-0' : '-rotate-90'}`}
                    />
                  </button>

                  {raportStsMenuOpen && (
                    <div className="nav-submenu-enter relative ml-4 pl-2.5 space-y-0.5 mt-1 pb-0.5">
                      <span
                        aria-hidden="true"
                        className={`absolute left-0 top-1 bottom-1 w-0.5 rounded-full bg-gradient-to-b ${NAV_TONE_STYLES.violet.subLine}`}
                      />
                      {RAPORT_STS_SUBITEMS.filter((sub) => isMenuAllowed(sub.key)).map((sub) => {
                        const SubIcon = sub.icon;
                        const isSubActive = effectiveMenu === sub.key;
                        const subTone = NAV_TONE_STYLES[inferNavTone(sub.idleIcon)];
                        return (
                          <button
                            key={sub.key}
                            type="button"
                            onClick={() => handleNavigate(sub.key)}
                            className={`nav-item w-full flex items-center gap-2 px-1.5 py-1 text-[11.5px] font-medium rounded-lg whitespace-nowrap cursor-pointer ${
                              isSubActive
                                ? `${subTone.subActive} nav-item-active font-semibold shadow-2xs`
                                : 'text-slate-700 hover:bg-gradient-to-r hover:from-white hover:to-violet-50/70 hover:text-slate-900 hover:shadow-2xs'
                            }`}
                          >
                            <span
                              className={`nav-icon-chip w-5 h-5 rounded-md flex items-center justify-center shrink-0 ${
                                isSubActive ? subTone.chipActive : subTone.chipIdle
                              }`}
                            >
                              <SubIcon className="w-3 h-3 shrink-0" />
                            </span>
                            <span className="truncate">{sub.label}</span>
                          </button>
                        );
                      })}
                    </div>
                  )}
                </div>
              )}

              {/* Menu Catatan Guru & Wali (sisipan tepat di bawah Raport-STS) */}
              {isMenuAllowed('catatan-guru-wali') && !isClassAccount && (
                <div className="pt-0.5">
                  <button
                    type="button"
                    onClick={() => {
                      setAttendanceMenuOpen(false);
                      setGradingMenuOpen(false);
                      setCurhatMenuOpen(false);
                      setDisciplineMenuOpen(false);
                      setRaportStsMenuOpen(false);
                      setRaportSemesterMenuOpen(false);
                      setTkaMenuOpen(false);
                      setCbtMenuOpen(false);
                      setCbt2MenuOpen(false);
                      handleNavigate('catatan-guru-wali');
                    }}
                    className={`nav-item w-full flex items-center gap-3 px-2.5 py-2 text-sm font-medium rounded-xl whitespace-nowrap cursor-pointer ${
                      isCatatanGuruWaliActive
                        ? `${NAV_TONE_STYLES.rose.activeRow} nav-item-active font-semibold`
                        : NAV_TONE_STYLES.rose.hoverRow
                    }`}
                  >
                    <span
                      className={`nav-icon-chip w-8 h-8 rounded-lg flex items-center justify-center shrink-0 ${
                        isCatatanGuruWaliActive
                          ? NAV_TONE_STYLES.rose.chipActive
                          : NAV_TONE_STYLES.rose.chipIdle
                      }`}
                    >
                      <MessageSquare className="w-4 h-4 shrink-0" />
                    </span>
                    <span className="truncate">Catatan Guru &amp; Wali</span>
                  </button>
                </div>
              )}

              {/* Menu Raport-Semester + Sub-menu menjorok ke dalam (11 Mapel dari Data Mata Pelajaran) */}
              {RAPORT_SEMESTER_SUBITEMS.some((sub) => isMenuAllowed(sub.key)) && (
                <div className="pt-0.5">
                  <button
                    type="button"
                    onClick={() => {
                      const firstSub = RAPORT_SEMESTER_SUBITEMS.find((sub) => isMenuAllowed(sub.key));
                      if (!raportSemesterMenuOpen) {
                        setAttendanceMenuOpen(false);
                        setGradingMenuOpen(false);
                        setCurhatMenuOpen(false);
                        setDisciplineMenuOpen(false);
                        setRaportStsMenuOpen(false);
                        setRaportSemesterMenuOpen(true);
                        setTkaMenuOpen(false);
                        setCbtMenuOpen(false);
                        setCbt2MenuOpen(false);
                        if (!isRaportSemesterActive && firstSub) {
                          handleNavigate(firstSub.key);
                        }
                      } else if (!isRaportSemesterActive && firstSub) {
                        handleNavigate(firstSub.key);
                      } else {
                        setRaportSemesterMenuOpen(false);
                      }
                    }}
                    aria-expanded={raportSemesterMenuOpen}
                    className={`nav-item w-full flex items-center justify-between gap-2 px-2.5 py-2 text-sm font-medium rounded-xl whitespace-nowrap cursor-pointer ${
                      isRaportSemesterActive
                        ? `${NAV_TONE_STYLES.teal.activeRow} nav-item-active font-semibold`
                        : NAV_TONE_STYLES.teal.hoverRow
                    }`}
                  >
                    <span className="flex items-center gap-3 min-w-0">
                      <span
                        className={`nav-icon-chip w-8 h-8 rounded-lg flex items-center justify-center shrink-0 ${
                          isRaportSemesterActive
                            ? NAV_TONE_STYLES.teal.chipActive
                            : NAV_TONE_STYLES.teal.chipIdle
                        }`}
                      >
                        <GraduationCap className="w-4 h-4 shrink-0" />
                      </span>
                      <span className="truncate">Raport-Semester</span>
                    </span>
                    <ChevronDown
                      className={`w-4 h-4 shrink-0 transition-transform duration-200 ${
                        isRaportSemesterActive ? 'text-white/90' : 'text-teal-500'
                      } ${raportSemesterMenuOpen ? 'rotate-0' : '-rotate-90'}`}
                    />
                  </button>

                  {raportSemesterMenuOpen && (
                    <div className="nav-submenu-enter relative ml-4 pl-2.5 space-y-0.5 mt-1 pb-0.5">
                      <span
                        aria-hidden="true"
                        className={`absolute left-0 top-1 bottom-1 w-0.5 rounded-full bg-gradient-to-b ${NAV_TONE_STYLES.teal.subLine}`}
                      />
                      {RAPORT_SEMESTER_SUBITEMS.filter((sub) => isMenuAllowed(sub.key)).map((sub) => {
                        const SubIcon = sub.icon;
                        const isSubActive = effectiveMenu === sub.key;
                        const subTone = NAV_TONE_STYLES[inferNavTone(sub.idleIcon)];
                        return (
                          <button
                            key={sub.key}
                            type="button"
                            onClick={() => handleNavigate(sub.key)}
                            className={`nav-item w-full flex items-center gap-2 px-1.5 py-1 text-[11.5px] font-medium rounded-lg whitespace-nowrap cursor-pointer ${
                              isSubActive
                                ? `${subTone.subActive} nav-item-active font-semibold shadow-2xs`
                                : 'text-slate-700 hover:bg-gradient-to-r hover:from-white hover:to-teal-50/70 hover:text-slate-900 hover:shadow-2xs'
                            }`}
                          >
                            <span
                              className={`nav-icon-chip w-5 h-5 rounded-md flex items-center justify-center shrink-0 ${
                                isSubActive ? subTone.chipActive : subTone.chipIdle
                              }`}
                            >
                              <SubIcon className="w-3 h-3 shrink-0" />
                            </span>
                            <span className="truncate">{sub.label}</span>
                          </button>
                        );
                      })}
                    </div>
                  )}
                </div>
              )}

              {/* Menu Analisis Nilai TKA + Sub-menu menjorok ke dalam (di bawah Raport-Semester) */}
              {TKA_SUBITEMS.some((sub) => isMenuAllowed(sub.key)) && (
                <div className="pt-0.5">
                  <button
                    type="button"
                    onClick={() => {
                      const firstSub = TKA_SUBITEMS.find((sub) => isMenuAllowed(sub.key));
                      if (!tkaMenuOpen) {
                        setAttendanceMenuOpen(false);
                        setGradingMenuOpen(false);
                        setCurhatMenuOpen(false);
                        setDisciplineMenuOpen(false);
                        setRaportStsMenuOpen(false);
                        setRaportSemesterMenuOpen(false);
                        setTkaMenuOpen(true);
                        setCbtMenuOpen(false);
                        setCbt2MenuOpen(false);
                        if (!isTkaActive && firstSub) {
                          handleNavigate(firstSub.key);
                        }
                      } else if (!isTkaActive && firstSub) {
                        handleNavigate(firstSub.key);
                      } else {
                        setTkaMenuOpen(false);
                      }
                    }}
                    aria-expanded={tkaMenuOpen}
                    className={`nav-item w-full flex items-center justify-between gap-2 px-2.5 py-2 text-sm font-medium rounded-xl whitespace-nowrap cursor-pointer ${
                      isTkaActive
                        ? `${NAV_TONE_STYLES.blue.activeRow} nav-item-active font-semibold`
                        : NAV_TONE_STYLES.blue.hoverRow
                    }`}
                  >
                    <span className="flex items-center gap-3 min-w-0">
                      <span
                        className={`nav-icon-chip w-8 h-8 rounded-lg flex items-center justify-center shrink-0 ${
                          isTkaActive
                            ? NAV_TONE_STYLES.blue.chipActive
                            : NAV_TONE_STYLES.blue.chipIdle
                        }`}
                      >
                        <BarChart3 className="w-4 h-4 shrink-0" />
                      </span>
                      <span className="truncate">Analisis Nilai TKA</span>
                    </span>
                    <ChevronDown
                      className={`w-4 h-4 shrink-0 transition-transform duration-200 ${
                        isTkaActive ? 'text-white/90' : 'text-blue-500'
                      } ${tkaMenuOpen ? 'rotate-0' : '-rotate-90'}`}
                    />
                  </button>

                  {tkaMenuOpen && (
                    <div className="nav-submenu-enter relative ml-4 pl-2.5 space-y-0.5 mt-1 pb-0.5">
                      <span
                        aria-hidden="true"
                        className={`absolute left-0 top-1 bottom-1 w-0.5 rounded-full bg-gradient-to-b ${NAV_TONE_STYLES.blue.subLine}`}
                      />
                      {TKA_SUBITEMS.filter((sub) => isMenuAllowed(sub.key)).map((sub) => {
                        const SubIcon = sub.icon;
                        const isSubActive = effectiveMenu === sub.key;
                        const subTone = NAV_TONE_STYLES[inferNavTone(sub.idleIcon)];
                        return (
                          <button
                            key={sub.key}
                            type="button"
                            onClick={() => handleNavigate(sub.key)}
                            className={`nav-item w-full flex items-center gap-2 px-1.5 py-1 text-[11.5px] font-medium rounded-lg whitespace-nowrap cursor-pointer ${
                              isSubActive
                                ? `${subTone.subActive} nav-item-active font-semibold shadow-2xs`
                                : 'text-slate-700 hover:bg-gradient-to-r hover:from-white hover:to-blue-50/70 hover:text-slate-900 hover:shadow-2xs'
                            }`}
                          >
                            <span
                              className={`nav-icon-chip w-5 h-5 rounded-md flex items-center justify-center shrink-0 ${
                                isSubActive ? subTone.chipActive : subTone.chipIdle
                              }`}
                            >
                              <SubIcon className="w-3 h-3 shrink-0" />
                            </span>
                            <span className="truncate">{sub.label}</span>
                          </button>
                        );
                      })}
                    </div>
                  )}
                </div>
              )}

              {/* Menu Ujian CBT + Semua sub-menu dari BeeSmart CBTq */}
              {CBT_SUBITEMS.some((sub) => isMenuAllowed(sub.key)) && (
                <div className="pt-0.5">
                  <button
                    type="button"
                    onClick={() => {
                      const visible = CBT_SUBITEMS.filter((sub) => isMenuAllowed(sub.key));
                      const firstSub = isStudentPortal
                        ? visible.find((s) => s.key === 'ujian-cbt-peserta') || visible[0]
                        : visible[0];
                      if (!cbtMenuOpen) {
                        setAttendanceMenuOpen(false);
                        setGradingMenuOpen(false);
                        setCurhatMenuOpen(false);
                        setDisciplineMenuOpen(false);
                        setRaportStsMenuOpen(false);
                        setRaportSemesterMenuOpen(false);
                        setTkaMenuOpen(false);
                        setCbtMenuOpen(true);
                        setCbt2MenuOpen(false);
                        if (!isCbtActive && firstSub) {
                          handleNavigate(firstSub.key);
                        }
                      } else if (!isCbtActive && firstSub) {
                        handleNavigate(firstSub.key);
                      } else {
                        setCbtMenuOpen(false);
                      }
                    }}
                    aria-expanded={cbtMenuOpen}
                    className={`nav-item w-full flex items-center justify-between gap-2 px-2.5 py-2 text-sm font-medium rounded-xl whitespace-nowrap cursor-pointer ${
                      isCbtActive
                        ? `${NAV_TONE_STYLES.amber.activeRow} nav-item-active font-semibold`
                        : NAV_TONE_STYLES.amber.hoverRow
                    }`}
                  >
                    <span className="flex items-center gap-3 min-w-0">
                      <span
                        className={`nav-icon-chip w-8 h-8 rounded-lg flex items-center justify-center shrink-0 ${
                          isCbtActive
                            ? NAV_TONE_STYLES.amber.chipActive
                            : NAV_TONE_STYLES.amber.chipIdle
                        }`}
                      >
                        <MonitorCheck className="w-4 h-4 shrink-0" />
                      </span>
                      <span className="truncate">Ujian CBT</span>
                    </span>
                    <ChevronDown
                      className={`w-4 h-4 shrink-0 transition-transform duration-200 ${
                        isCbtActive ? 'text-white/90' : 'text-amber-500'
                      } ${cbtMenuOpen ? 'rotate-0' : '-rotate-90'}`}
                    />
                  </button>

                  {cbtMenuOpen && (
                    <div className="nav-submenu-enter relative ml-5 pl-3.5 space-y-2 mt-1.5 pb-1">
                      <span
                        aria-hidden="true"
                        className={`absolute left-0 top-1 bottom-1 w-0.5 rounded-full bg-gradient-to-b ${NAV_TONE_STYLES.amber.subLine}`}
                      />
                      {Array.from(new Set(CBT_SUBITEMS.filter((s) => isMenuAllowed(s.key)).map((s) => s.group))).map((grp) => (
                        <div key={grp} className="space-y-0.5">
                          <div className="px-2 pt-1 text-[11px] font-semibold text-amber-600/80">
                            {grp}
                          </div>
                          {CBT_SUBITEMS.filter((s) => s.group === grp && isMenuAllowed(s.key)).map((sub) => {
                            const SubIcon = sub.icon;
                            const isSubActive =
                              effectiveMenu === sub.key ||
                              (effectiveMenu === 'ujian-cbt' && activeCbtItem?.key === sub.key);
                            const subTone = NAV_TONE_STYLES[inferNavTone(sub.idleIcon)];
                            return (
                              <button
                                key={sub.key}
                                type="button"
                                onClick={() => handleNavigate(sub.key)}
                                className={`nav-item w-full flex items-center gap-2.5 px-2 py-1.5 text-xs font-medium rounded-lg whitespace-nowrap cursor-pointer ${
                                  isSubActive
                                    ? `${subTone.subActive} nav-item-active font-semibold`
                                    : 'text-slate-600 hover:bg-white/90 hover:text-slate-900 hover:shadow-xs'
                                }`}
                              >
                                <span
                                  className={`nav-icon-chip w-6 h-6 rounded-md flex items-center justify-center shrink-0 ${
                                    isSubActive ? subTone.chipActive : subTone.chipIdle
                                  }`}
                                >
                                  <SubIcon className="w-3.5 h-3.5 shrink-0" />
                                </span>
                                <span className="truncate">{sub.label}</span>
                              </button>
                            );
                          })}
                        </div>
                      ))}
                    </div>
                  )}
                </div>
              )}

              {/* Menu Baru: Ujian CBT 2 (Semua Menu CBT2 sebagai Sub Menu) */}
              {(() => {
                const cbt2Role =
                  currentUser.role === 'admin'
                    ? 'admin'
                    : currentUser.role === 'siswa'
                    ? 'siswa'
                    : 'guru';
                const visibleCbt2 = CBT2_SUBITEMS.filter(
                  (sub) =>
                    (!isClassAccount || sub.key === 'ujian-cbt-2-dashboard') &&
                    canRoleAccessCbt2Item(sub, cbt2Role) &&
                    isMenuAllowed(sub.key)
                );
                if (visibleCbt2.length === 0) return null;
                const groups = Array.from(new Set(visibleCbt2.map((s) => s.group)));
                return (
                  <div className="pt-0.5">
                    <button
                      type="button"
                      onClick={() => {
                        const firstSub = visibleCbt2[0];
                        if (!cbt2MenuOpen) {
                          setAttendanceMenuOpen(false);
                          setGradingMenuOpen(false);
                          setCurhatMenuOpen(false);
                          setDisciplineMenuOpen(false);
                          setRaportStsMenuOpen(false);
                          setRaportSemesterMenuOpen(false);
                          setTkaMenuOpen(false);
                          setCbtMenuOpen(false);
                          setCbt2MenuOpen(true);
                          if (!isCbt2Active && firstSub) {
                            handleNavigate(firstSub.key);
                          }
                        } else if (!isCbt2Active && firstSub) {
                          handleNavigate(firstSub.key);
                        } else {
                          setCbt2MenuOpen(false);
                        }
                      }}
                      aria-expanded={cbt2MenuOpen}
                      className={`nav-item w-full flex items-center justify-between gap-2 px-2.5 py-2 text-sm font-medium rounded-xl whitespace-nowrap cursor-pointer ${
                        isCbt2Active
                          ? `${NAV_TONE_STYLES.teal.activeRow} nav-item-active font-semibold`
                          : NAV_TONE_STYLES.teal.hoverRow
                      }`}
                    >
                      <span className="flex items-center gap-3 min-w-0">
                        <span
                          className={`nav-icon-chip w-8 h-8 rounded-lg flex items-center justify-center shrink-0 ${
                            isCbt2Active
                              ? NAV_TONE_STYLES.teal.chipActive
                              : NAV_TONE_STYLES.teal.chipIdle
                          }`}
                        >
                          <MonitorCheck className="w-4 h-4 shrink-0" />
                        </span>
                        <span className="truncate">Ujian CBT 2</span>
                      </span>
                      <ChevronDown
                        className={`w-4 h-4 shrink-0 transition-transform duration-200 ${
                          isCbt2Active ? 'text-white/90' : 'text-teal-500'
                        } ${cbt2MenuOpen ? 'rotate-0' : '-rotate-90'}`}
                      />
                    </button>

                    {cbt2MenuOpen && (
                      <div className="nav-submenu-enter relative ml-5 pl-3.5 space-y-2 mt-1.5 pb-1">
                        <span
                          aria-hidden="true"
                          className={`absolute left-0 top-1 bottom-1 w-0.5 rounded-full bg-gradient-to-b ${NAV_TONE_STYLES.teal.subLine}`}
                        />
                        {groups.map((grp) => (
                          <div key={grp} className="space-y-0.5">
                            <div className="px-2 pt-1 text-[11px] font-semibold text-teal-600/80">
                              {grp}
                            </div>
                            {visibleCbt2
                              .filter((s) => s.group === grp)
                              .map((sub) => {
                                const SubIcon = sub.icon;
                                const isSubActive =
                                  effectiveMenu === sub.key ||
                                  (effectiveMenu === 'ujian-cbt-2' &&
                                    activeCbt2Item?.key === sub.key);
                                const subTone = NAV_TONE_STYLES[sub.tone];
                                return (
                                  <button
                                    key={sub.key}
                                    type="button"
                                    onClick={() => handleNavigate(sub.key)}
                                    className={`nav-item w-full flex items-center gap-2.5 px-2 py-1.5 text-xs font-medium rounded-lg whitespace-nowrap cursor-pointer ${
                                      isSubActive
                                        ? `${subTone.subActive} nav-item-active font-semibold`
                                        : 'text-slate-600 hover:bg-white/90 hover:text-slate-900 hover:shadow-xs'
                                    }`}
                                  >
                                    <span
                                      className={`nav-icon-chip w-6 h-6 rounded-md flex items-center justify-center shrink-0 ${
                                        isSubActive ? subTone.chipActive : subTone.chipIdle
                                      }`}
                                    >
                                      <SubIcon className="w-3.5 h-3.5 shrink-0" />
                                    </span>
                                    <span className="truncate">{sub.label}</span>
                                  </button>
                                );
                              })}
                          </div>
                        ))}
                      </div>
                    )}
                  </div>
                );
              })()}

              {/* Menu Paling Bawah Sendiri: Backup & Restore + Administrator Sistem */}
              {currentUser?.role === 'admin' && (
                <div className="pt-3 mt-2 border-t border-indigo-100/80 space-y-1">
                  <div className="px-2.5 pb-1 text-[11px] font-semibold text-rose-500/90 tracking-wide">
                    Sistem
                  </div>
                  <button
                    onClick={() => handleNavigate('backup-restore')}
                    className={`nav-item w-full flex items-center gap-3 px-2.5 py-2 text-sm font-semibold rounded-xl whitespace-nowrap cursor-pointer ${
                      effectiveMenu === 'backup-restore'
                        ? `${NAV_TONE_STYLES.emerald.activeRow} nav-item-active`
                        : 'text-emerald-800 border border-transparent hover:bg-emerald-50/90 hover:text-emerald-950'
                    }`}
                  >
                    <span
                      className={`nav-icon-chip w-8 h-8 rounded-lg flex items-center justify-center shrink-0 ${
                        effectiveMenu === 'backup-restore'
                          ? NAV_TONE_STYLES.emerald.chipActive
                          : 'bg-emerald-100 text-emerald-600'
                      }`}
                    >
                      <ArchiveRestore className="w-4 h-4 shrink-0" />
                    </span>
                    <span className="truncate">Backup &amp; Restore</span>
                  </button>
                  <button
                    onClick={() => handleNavigate('users-admin')}
                    className={`nav-item w-full flex items-center gap-3 px-2.5 py-2 text-sm font-semibold rounded-xl whitespace-nowrap cursor-pointer ${
                      effectiveMenu === 'users-admin'
                        ? `${NAV_TONE_STYLES.rose.activeRow} nav-item-active`
                        : 'text-rose-800 border border-transparent hover:bg-rose-50/90 hover:text-rose-950'
                    }`}
                  >
                    <span
                      className={`nav-icon-chip w-8 h-8 rounded-lg flex items-center justify-center shrink-0 ${
                        effectiveMenu === 'users-admin'
                          ? NAV_TONE_STYLES.rose.chipActive
                          : 'bg-rose-100 text-rose-600'
                      }`}
                    >
                      {resolvedAdminMenuLogoUrl ? (
                        <img
                          src={resolvedAdminMenuLogoUrl}
                          alt="Logo"
                          className="w-5 h-5 rounded-full object-cover shrink-0 border border-white/70"
                        />
                      ) : (
                        <Shield className="w-4 h-4 shrink-0" />
                      )}
                    </span>
                    <span className="truncate">Administrator Sistem</span>
                  </button>
                </div>
              )}
            </>
          </nav>
        </div>

        {/* Sidebar Footer: User Info */}
        <div className="relative p-4 border-t border-indigo-100/80 bg-gradient-to-br from-indigo-50/80 via-white/90 to-sky-50/80">
          <div className="h-0.5 absolute inset-x-0 top-0 bg-gradient-to-r from-indigo-400 via-sky-400 to-teal-400 opacity-70" />
          <div className="flex items-center gap-3">
            <div className="w-10 h-10 rounded-xl bg-gradient-to-br from-indigo-500 via-sky-500 to-teal-500 text-white font-bold text-sm flex items-center justify-center shadow-md shadow-indigo-500/20 shrink-0">
              {(currentUser?.name || 'U').trim().charAt(0).toUpperCase()}
            </div>
            <div className="min-w-0 flex-1 space-y-0.5">
              <div className="text-[11px] font-medium text-slate-500 leading-tight">Masuk sebagai</div>
              <div className="text-sm font-bold text-slate-900 truncate leading-tight">{currentUser?.name}</div>
              <div className="flex flex-wrap items-center gap-1.5 text-[11px] font-semibold text-indigo-700 leading-tight">
                <span className={isStudentPortal ? 'text-teal-700' : currentUser?.role === 'sekretaris' ? 'text-emerald-700' : 'text-indigo-700'}>
                  {currentUser?.role === 'admin'
                    ? 'Admin · Total Akses'
                    : currentUser?.role === 'sekretaris'
                    ? 'Sekretaris Kelas'
                    : isStudentPortal
                    ? 'Peserta Didik'
                    : currentUser?.role}
                </span>
                {isLoginSelectionLocked && (
                  <span
                    title={
                      currentUser?.role === 'sekretaris'
                        ? 'Pilihan tingkat & kelas dikunci sesuai pengaturan akun Sekretaris Kelas'
                        : 'Pilihan kelas dan identitas saat login dikunci untuk akun portal ini'
                    }
                    className="inline-flex items-center gap-0.5 text-amber-700"
                  >
                    <span aria-hidden="true" className="text-slate-300">·</span>
                    <Lock className="w-2.5 h-2.5" />
                    Terkunci
                  </span>
                )}
              </div>
            </div>
          </div>
        </div>
      </aside>
      )}

      {/* Main Content Shell */}
      <div className="relative z-10 flex-1 min-w-0 flex flex-col">
        {/* Top Bar + Active Academic Year Notice Beside Menu (Auto-hidden during active CBT exam) */}
        {!cbtExamLocked && (
        <header className="print:hidden relative h-16 bg-white/90 backdrop-blur-xl px-4 sm:px-8 flex items-center justify-between gap-4 sticky top-0 z-30 shadow-[0_2px_16px_rgba(99,102,241,0.06)]">
          <div
            aria-hidden="true"
            className="h-[2px] absolute inset-x-0 bottom-0 bg-gradient-to-r from-indigo-500 via-sky-500 via-emerald-500 via-amber-500 to-rose-500 cbt-animated-gradient opacity-80"
          />
          <div className="flex items-center gap-3 min-w-0">
            <button
              onClick={() => setMobileMenuOpen(true)}
              aria-label="Buka navigasi"
              className="p-2 -ml-2 rounded-xl bg-indigo-50/80 text-indigo-700 hover:bg-indigo-100 hover:scale-105 active:scale-95 transition-all lg:hidden cursor-pointer shrink-0"
            >
              <Menu className="w-5 h-5" />
            </button>
            <div className="flex items-center gap-2 text-sm truncate">
              <span className="font-bold bg-gradient-to-r from-indigo-600 to-sky-600 bg-clip-text text-transparent hidden sm:inline whitespace-nowrap shrink-0">
                {isStudentPortal
                  ? 'Portal Peserta Didik'
                  : currentUser?.role === 'sekretaris'
                  ? 'Portal Sekretaris Kelas'
                  : state?.loginSettings?.appName || 'RuangKelas'}
              </span>
              <span className="text-slate-300 hidden sm:inline">/</span>
              <h1 className="font-semibold text-slate-900 truncate">{activeNavLabel}</h1>
            </div>
          </div>

          <div className="flex items-center gap-2 sm:gap-2.5 shrink-0">
            {currentUser && (
              <button
                type="button"
                onClick={() => {
                  if (activeUsersNotifVisible) {
                    dismissActiveUsersNotif();
                  } else {
                    showActiveUsersNotif('manual', []);
                  }
                }}
                aria-label="Tampilkan notifikasi akun sedang aktif"
                title="Lihat pemberitahuan akun yang sedang aktif saat ini"
                className="relative inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-gradient-to-r from-emerald-50 to-teal-50 hover:from-emerald-100 hover:to-teal-100 text-emerald-800 border border-emerald-200/80 text-xs font-semibold transition-all duration-150 hover:-translate-y-0.5 active:scale-95 cursor-pointer shrink-0 whitespace-nowrap"
              >
                <span className="w-2 h-2 rounded-full bg-emerald-500 animate-pulse shrink-0" />
                <Users className="w-3.5 h-3.5 shrink-0 text-emerald-600" />
                <span className="hidden md:inline">Akun Aktif</span>
                <span className="px-1.5 py-0.5 rounded-md bg-emerald-600 text-white text-[10px] font-bold font-mono tabular-nums leading-none">
                  {presence?.totalOnline ?? 1}
                </span>
              </button>
            )}
            {activeAcademicYearValue && (
              <button
                type="button"
                onClick={() => showActiveYearNotif('active')}
                aria-label="Tampilkan notifikasi tahun pelajaran aktif"
                title="Tampilkan notifikasi Tahun Pelajaran aktif"
                className="relative inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-gradient-to-r from-indigo-50 to-sky-50 hover:from-indigo-100 hover:to-sky-100 text-indigo-700 border border-indigo-200/80 text-xs font-semibold transition-all duration-150 hover:-translate-y-0.5 active:scale-95 cursor-pointer shrink-0 whitespace-nowrap"
              >
                <Bell className="w-3.5 h-3.5 shrink-0 text-indigo-600" />
                <span className="hidden sm:inline">Info Periode</span>
              </button>
            )}
            <button
              onClick={handleLogout}
              className="px-3 py-1.5 text-xs font-semibold text-rose-700 bg-rose-50 hover:bg-rose-100 border border-rose-200/80 rounded-xl transition-all duration-150 hover:-translate-y-0.5 active:scale-95 cursor-pointer whitespace-nowrap shrink-0"
            >
              Keluar
            </button>
            <button
              onClick={() =>
                handleNavigate(
                  isStudentPortal
                    ? isCurhatActive && isMenuAllowed('raport-sts-cetak')
                      ? 'raport-sts-cetak'
                      : isMenuAllowed('curhat-tulis')
                      ? 'curhat-tulis'
                      : isMenuAllowed('raport-sts-cetak')
                      ? 'raport-sts-cetak'
                      : getDefaultMenuForUser(currentUser)
                    : currentUser?.role === 'sekretaris' && !isMenuAllowed('penilaian')
                    ? 'absensi-ketidakhadiran'
                    : role === 'guru'
                    ? isMenuAllowed('penilaian-input')
                      ? 'penilaian-input'
                      : 'penilaian-rekap'
                    : 'curhat-tulis'
                )
              }
              className="nav-cta-shimmer px-4 py-2 text-xs font-semibold text-white bg-gradient-to-r from-indigo-600 via-sky-500 to-teal-500 cbt-animated-gradient rounded-xl shadow-md shadow-indigo-500/25 hover:shadow-lg hover:shadow-indigo-500/30 hover:-translate-y-0.5 active:scale-95 transition-all whitespace-nowrap shrink-0 cursor-pointer"
            >
              {isStudentPortal
                ? isCurhatActive && isMenuAllowed('raport-sts-cetak')
                  ? 'Cetak Rapor STS'
                  : isMenuAllowed('curhat-tulis')
                  ? 'Buka Ruang Curhat'
                  : isMenuAllowed('raport-sts-cetak')
                  ? 'Cetak Rapor STS'
                  : 'Buka Portal'
                : currentUser?.role === 'sekretaris' && !isMenuAllowed('penilaian')
                ? 'Input Absensi'
                : role === 'guru'
                ? 'Buka Penilaian'
                : 'Tulis Curhat'}
            </button>
          </div>
        </header>
        )}

        {/* Main Viewport */}
        <main
          className={`flex-1 print:p-0 w-full mx-auto ${
            cbtExamLocked
              ? 'p-0 max-w-none'
              : isAttendanceActive || isRaportStsActive || isCatatanGuruWaliActive || isGradingActive || isRaportSemesterActive || isTkaActive
              ? 'max-w-[1440px] p-2.5 sm:p-3 lg:p-4'
              : 'max-w-[1440px] p-4 sm:p-6 lg:p-8'
          }`}
        >
          {loading && !state ? (
            <div className="space-y-4">
              <div className="h-32 bg-white/80 border border-indigo-100 rounded-xl animate-pulse" />
              <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                {[1, 2, 3, 4].map((i) => (
                  <div
                    key={i}
                    className="h-28 bg-white/80 border border-indigo-100 rounded-xl animate-pulse"
                  />
                ))}
              </div>
            </div>
          ) : error && !state ? (
            <div className="bg-white border border-rose-200 rounded-xl p-8 text-center space-y-3">
              <p className="text-sm font-semibold text-rose-700">{error}</p>
              <button
                onClick={() => void fetchState()}
                className="px-4 py-2 text-xs font-semibold text-white bg-gradient-to-r from-indigo-600 to-blue-600 hover:from-indigo-700 hover:to-blue-700 rounded-lg cursor-pointer"
              >
                Muat Ulang Data
              </button>
            </div>
          ) : state ? (
            <Suspense
              fallback={
                <div className="space-y-4">
                  <div className="h-32 bg-white/80 border border-indigo-100 rounded-xl animate-pulse" />
                  <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    {[1, 2, 3, 4].map((i) => (
                      <div
                        key={i}
                        className="h-28 bg-white/80 border border-indigo-100 rounded-xl animate-pulse"
                      />
                    ))}
                  </div>
                </div>
              }
            >
              {effectiveMenu === 'backup-restore' && currentUser?.role === 'admin' && (
                <BackupRestoreView
                  state={state}
                  onRefresh={fetchState}
                />
              )}
              {effectiveMenu === 'users-admin' && currentUser?.role === 'admin' && (
                <UsersAdminView
                  users={state.users || []}
                  classes={state.classes || []}
                  students={state.students || []}
                  loginSettings={state.loginSettings}
                  currentUserId={currentUser.id}
                  onCurrentUserUpdated={(updatedUser) => {
                    setCurrentUser(updatedUser);
                    if (
                      (updatedUser.role === 'siswa' || updatedUser.role === 'sekretaris') &&
                      updatedUser.lockLoginSelection &&
                      updatedUser.classId
                    ) {
                      setStudentClassFilter(updatedUser.classId);
                    }
                    localStorage.setItem('ruangkelas_user', JSON.stringify(updatedUser));
                  }}
                  onRefresh={fetchState}
                />
              )}
              {effectiveMenu === 'tahun-pelajaran' && isMenuAllowed('tahun-pelajaran') && (
                <AcademicYearView
                  state={state}
                  isAdmin={currentUser?.role === 'admin'}
                  onRefresh={fetchState}
                  onStateUpdated={(nextState) => setState(nextState)}
                />
              )}
              {effectiveMenu === 'dashboard' && isMenuAllowed('dashboard') && (
                <DashboardView
                  key={`dash-${state.activeAcademicYearId || 'default'}`}
                  state={state}
                  role={role}
                  isAdmin={currentUser?.role === 'admin'}
                  onNavigate={handleNavigate}
                  canNavigate={(menu) => isMenuAllowed(menu)}
                />
              )}
              {effectiveMenu === 'daftar-akun-aktif' && currentUser?.role === 'admin' && (
                <ActiveAccountsView
                  classes={state.classes}
                  currentUser={currentUser}
                  presence={presence}
                  presenceLoading={presenceLoading}
                  onShowActiveUsersNotif={() => showActiveUsersNotif('manual', [])}
                  newlyJoinedUsers={newlyJoinedUsers}
                />
              )}
              {effectiveMenu === 'walikelas' && isMenuAllowed('walikelas') && (
                <HomeroomTeachersView
                  key={`wk-${state.activeAcademicYearId || 'default'}`}
                  homeroomTeachers={state.homeroomTeachers || []}
                  classes={state.classes}
                  students={state.students}
                  subjects={state.subjects}
                  role={role}
                  isAdmin={currentUser?.role === 'admin'}
                  isReadOnlyRole={isReadOnlyStudentOrSecretary}
                  onRefresh={fetchState}
                  onSelectClassForStudents={handleSelectClassForStudents}
                />
              )}
              {effectiveMenu === 'kelas' && isMenuAllowed('kelas') && (
                <ClassesView
                  key={`cls-${state.activeAcademicYearId || 'default'}`}
                  classes={state.classes}
                  students={state.students}
                  activeAcademicYear={state.activeAcademicYear}
                  academicYears={state.academicYears || []}
                  activeAcademicYearId={state.activeAcademicYearId}
                  role={role}
                  isAdmin={currentUser?.role === 'admin'}
                  isReadOnlyRole={isReadOnlyStudentOrSecretary}
                  onRefresh={fetchState}
                  onSelectClassForStudents={handleSelectClassForStudents}
                />
              )}
              {effectiveMenu === 'siswa' && isMenuAllowed('siswa') && (
                <StudentsView
                  key={
                    `${state.activeAcademicYearId || 'default'}-` +
                    (isLoginSelectionLocked && currentUser.classId
                      ? `locked-${currentUser.classId}`
                      : studentClassFilter)
                  }
                  classes={state.classes}
                  students={state.students}
                  academicYears={state.academicYears || []}
                  activeAcademicYearId={state.activeAcademicYearId}
                  activeAcademicYear={state.activeAcademicYear}
                  initialClassFilter={
                    isLoginSelectionLocked && currentUser.classId
                      ? currentUser.classId
                      : studentClassFilter
                  }
                  lockSelection={isLoginSelectionLocked}
                  role={role}
                  isAdmin={currentUser?.role === 'admin'}
                  isReadOnlyRole={isReadOnlyStudentOrSecretary}
                  onRefresh={fetchState}
                />
              )}
              {isAttendanceActive && activeAttendanceItem && isMenuAllowed(activeAttendanceItem.key) && (
                <AttendanceView
                  section={activeAttendanceItem.section}
                  classes={state.classes}
                  students={state.students}
                  homeroomTeachers={state.homeroomTeachers}
                  absences={state.absences}
                  fullAttendance={state.fullAttendance}
                  truancies={state.truancies || []}
                  subjects={state.subjects || []}
                  subjectItems={state.subjectItems || []}
                  isAdmin={currentUser?.role === 'admin'}
                  initialClassId={currentUser.classId}
                  initialStudentId={currentUser.studentId}
                  lockSelection={isLoginSelectionLocked}
                  onNavigateSection={(sec) => {
                    const target = ATTENDANCE_SUBITEMS.find((s) => s.section === sec);
                    if (target) handleNavigate(target.key);
                  }}
                  onRefresh={fetchState}
                />
              )}
              {effectiveMenu === 'mapel' && isMenuAllowed('mapel') && (
                <SubjectsView
                  subjectItems={state.subjectItems || []}
                  materials={state.materials}
                  grades={state.grades}
                  role={role}
                  isAdmin={currentUser?.role === 'admin'}
                  onRefresh={fetchState}
                  onNavigate={handleNavigate}
                />
              )}
              {effectiveMenu === 'jadwal' && isMenuAllowed('jadwal') && (
                <ScheduleView
                  classes={state.classes}
                  subjects={state.subjectItems || []}
                  schedules={state.schedules || []}
                  role={role}
                  isAdmin={currentUser?.role === 'admin'}
                  isReadOnlyRole={isReadOnlyStudentOrSecretary}
                  initialClassId={currentUser.classId}
                  lockSelection={isLoginSelectionLocked}
                  onRefresh={fetchState}
                />
              )}
              {effectiveMenu === 'jurnal' && isMenuAllowed('jurnal') && (
                <TeachingJournalView
                  classes={state.classes}
                  subjects={state.subjectItems || []}
                  journals={state.journals || []}
                  role={role}
                  isAdmin={currentUser?.role === 'admin'}
                  onRefresh={fetchState}
                />
              )}
              {effectiveMenu === 'modul-ajar' && isMenuAllowed('modul-ajar') && (
                <TeachingModuleView
                  subjects={state.subjectItems || []}
                  teachingModules={state.teachingModules || []}
                  role={role}
                  isAdmin={currentUser?.role === 'admin'}
                  onRefresh={fetchState}
                />
              )}
              {isCbtActive && isMenuAllowed(activeCbtItem?.key || 'ujian-cbt-dashboard') && (
                <UjianCbtView
                  key={currentUser.id}
                  currentUser={currentUser}
                  students={state.students}
                  classes={state.classes}
                  stsSettings={withNormalizedSettings(
                    state.stsSettings,
                    new Date().toISOString().slice(0, 10)
                  )}
                  loginLogoUrl={state.loginSettings?.logoUrl || state.loginSettings?.websiteLogoUrl || ''}
                  activeAcademicYear={state.activeAcademicYear}
                  activeMenuKey={isStudentPortal ? 'ujian-cbt-peserta' : (activeCbtItem?.key || 'ujian-cbt-dashboard')}
                  onNavigate={handleNavigate}
                  onLogout={handleLogout}
                  onExamActiveChange={(locked) => {
                    setCbtExamLocked(locked);
                    if (locked) setMobileMenuOpen(false);
                  }}
                />
              )}
              {isCbt2Active && isMenuAllowed(effectiveMenu) && (
                <UjianCbt2App
                  key={currentUser.id}
                  role={role}
                  user={currentUser}
                  activeAcademicYear={state.activeAcademicYear}
                  activeSemester={state.activeSemester}
                  stsSettings={withNormalizedSettings(
                    state.stsSettings,
                    new Date().toISOString().slice(0, 10)
                  )}
                  loginLogoUrl={state.loginSettings?.logoUrl || state.loginSettings?.websiteLogoUrl || ''}
                  route={isClassAccount ? 'dashboard' : (CBT2_MENU_KEY_TO_ROUTE[effectiveMenu] || 'dashboard')}
                  onRouteChange={(nextRoute) => {
                    const normalizedRoute = nextRoute.startsWith('cbtphp') ? 'cbtphp' : nextRoute;
                    const mappedKey = CBT2_ROUTE_TO_MENU_KEY[isClassAccount ? 'dashboard' : normalizedRoute];
                    if (mappedKey) {
                      handleNavigate(mappedKey);
                    }
                  }}
                  onExit={() => handleNavigate('dashboard')}
                  onLogout={handleLogout}
                  onExamActiveChange={(locked) => {
                    setCbtExamLocked(locked);
                    if (locked) setMobileMenuOpen(false);
                  }}
                />
              )}
              {isGradingActive && activeGradingItem && isMenuAllowed(activeGradingItem.key) && (
                <GradingView
                  key={`${currentUser.id}-${activeGradingItem.section}`}
                  section={activeGradingItem.section}
                  classes={state.classes}
                  students={state.students}
                  subjects={state.subjects}
                  subjectItems={state.subjectItems || []}
                  grades={state.grades}
                  katrolConfigs={state.katrolConfigs}
                  stsSettings={withNormalizedSettings(
                    state.stsSettings,
                    new Date().toISOString().slice(0, 10)
                  )}
                  role={role}
                  initialClassId={currentUser.classId}
                  initialStudentId={currentUser.studentId}
                  lockSelection={isLoginSelectionLocked}
                  onRefresh={fetchState}
                />
              )}
              {isCurhatActive && activeCurhatItem && isMenuAllowed(activeCurhatItem.key) && (
                <CurhatView
                  section={activeCurhatItem.section}
                  classes={state.classes}
                  students={state.students}
                  curhatList={state.curhat}
                  role={role}
                  isAdmin={currentUser?.role === 'admin'}
                  defaultClassId={currentUser.classId}
                  defaultStudentName={currentUser.studentId ? currentUser.name : ''}
                  lockSelection={isLoginSelectionLocked}
                  onNavigateSection={(sec) =>
                    handleNavigate(sec === 'tulis' ? 'curhat-tulis' : 'curhat-daftar')
                  }
                  onRefresh={fetchState}
                />
              )}
              {isDisciplineActive && activeDisciplineItem && isMenuAllowed(activeDisciplineItem.key) && (
                <DisciplineView
                  section={activeDisciplineItem.section}
                  classes={state.classes}
                  students={state.students}
                  violationRules={state.violationRules || []}
                  disciplineRecords={state.disciplineRecords || []}
                  role={role}
                  isAdmin={currentUser?.role === 'admin'}
                  initialClassId={currentUser.classId}
                  initialStudentId={currentUser.studentId}
                  lockSelection={isLoginSelectionLocked}
                  hasEvidenceDriveConfig={Boolean(
                    (
                      state.autoBackupSettings?.evidenceDriveUrl ||
                      state.autoBackupSettings?.driveUrl ||
                      ''
                    ).trim()
                  )}
                  evidenceFolderId={state.autoBackupSettings?.evidenceDriveFolderId}
                  onNavigateSection={(sec) => {
                    const target = DISCIPLINE_SUBITEMS.find((s) => s.section === sec);
                    if (target) handleNavigate(target.key);
                  }}
                  onRefresh={fetchState}
                />
              )}
              {isRaportStsActive && activeRaportStsItem && isMenuAllowed(activeRaportStsItem.key) && (
                <RaportStsView
                  key={`${currentUser.id}-${activeRaportStsItem.section}-${state.activeAcademicYearId || 'default'}`}
                  section={activeRaportStsItem.section}
                  classes={state.classes}
                  students={state.students}
                  subjects={state.subjects}
                  homeroomTeachers={state.homeroomTeachers || []}
                  absences={state.absences}
                  stsScores={state.stsScores || []}
                  stsAttendance={state.stsAttendance || []}
                  stsSettings={withNormalizedSettings(
                    state.stsSettings,
                    new Date().toISOString().slice(0, 10)
                  )}
                  activeAcademicYear={state.activeAcademicYear}
                  activeSemester={state.activeSemester}
                  role={role}
                  initialClassId={currentUser.classId}
                  initialStudentId={currentUser.studentId}
                  lockSelection={isLoginSelectionLocked}
                  onRefresh={fetchState}
                />
              )}
              {isCatatanGuruWaliActive && isMenuAllowed('catatan-guru-wali') && !isClassAccount && (
                <UjianCbt2App
                  key={`${currentUser.id}-catatan-guru-wali`}
                  role={role}
                  user={currentUser}
                  activeAcademicYear={state.activeAcademicYear}
                  activeSemester={state.activeSemester}
                  stsSettings={withNormalizedSettings(
                    state.stsSettings,
                    new Date().toISOString().slice(0, 10)
                  )}
                  loginLogoUrl={state.loginSettings?.logoUrl || state.loginSettings?.websiteLogoUrl || ''}
                  route="catatan-guru-wali"
                  onExit={() => handleNavigate('dashboard')}
                  onLogout={handleLogout}
                />
              )}
              {isRaportSemesterActive && activeRaportSemesterItem && isMenuAllowed(activeRaportSemesterItem.key) && (
                <RaportSemesterView
                  key={`${currentUser.id}-${activeRaportSemesterItem.section}-${state.activeAcademicYearId || 'default'}`}
                  section={activeRaportSemesterItem.section}
                  classes={state.classes}
                  students={state.students}
                  subjectItems={state.subjectItems || []}
                  subjects={state.subjects || []}
                  semesterScores={state.semesterScores || []}
                  homeroomTeachers={state.homeroomTeachers || []}
                  stsSettings={withNormalizedSettings(
                    state.stsSettings,
                    new Date().toISOString().slice(0, 10)
                  )}
                  activeAcademicYear={state.activeAcademicYear}
                  activeSemester={state.activeSemester}
                  role={role}
                  initialClassId={currentUser.classId}
                  initialStudentId={currentUser.studentId}
                  lockSelection={isLoginSelectionLocked}
                  onNavigate={handleNavigate}
                  onRefresh={fetchState}
                />
              )}
              {isTkaActive && activeTkaItem && isMenuAllowed(activeTkaItem.key) && (
                <TkaAnalysisView
                  key={`${currentUser.id}-${activeTkaItem.section}-${state.activeAcademicYearId || 'default'}`}
                  section={activeTkaItem.section}
                  classes={state.classes}
                  students={state.students}
                  tkaScores={state.tkaScores || []}
                  tkaCustomSubjects={state.tkaCustomSubjects || []}
                  stsSettings={withNormalizedSettings(
                    state.stsSettings,
                    new Date().toISOString().slice(0, 10)
                  )}
                  academicYears={state.academicYears || []}
                  activeAcademicYearId={state.activeAcademicYearId}
                  activeAcademicYear={state.activeAcademicYear}
                  role={role}
                  initialClassId={currentUser.classId}
                  initialStudentId={currentUser.studentId}
                  lockSelection={isLoginSelectionLocked}
                  onRefresh={fetchState}
                />
              )}
            </Suspense>
          ) : null}
        </main>
      </div>

      {/* Tumpukan Notifikasi Popup (Akun Aktif + Tahun Pelajaran Aktif) */}
      {!cbtExamLocked && ((Boolean(currentUser) && activeUsersNotifVisible) || (activeYearNotifVisible && Boolean(activeAcademicYearValue))) && (
        <div className="print:hidden fixed bottom-5 right-5 z-50 w-[calc(100vw-2rem)] max-w-sm flex flex-col gap-3 pointer-events-none">
          {/* Notifikasi Pemberitahuan Akun Sedang Aktif */}
          {Boolean(currentUser) && activeUsersNotifVisible && currentUser && (
            <div
              role="status"
              aria-live="polite"
              onMouseEnter={clearActiveUsersNotifTimer}
              onMouseLeave={() => scheduleActiveUsersNotifDismiss(7000)}
              className="pointer-events-auto bg-white/95 backdrop-blur-md rounded-2xl border border-emerald-200 shadow-2xl overflow-hidden"
            >
              <div className="h-1.5 bg-gradient-to-r from-emerald-500 via-teal-500 to-indigo-500" />
              <div className="p-4 flex items-start gap-3">
                <div className="w-10 h-10 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-700 flex items-center justify-center shrink-0 relative">
                  <UserCheck className="w-5 h-5" />
                  <span className="absolute -top-0.5 -right-0.5 flex h-2.5 w-2.5">
                    <span className="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75" />
                    <span className="relative inline-flex rounded-full h-2.5 w-2.5 bg-emerald-500 border border-white" />
                  </span>
                </div>
                <div className="min-w-0 flex-1">
                  <div className="flex items-center justify-between gap-2">
                    <div className="flex items-center gap-1.5 min-w-0">
                      <span className="text-[11px] font-bold uppercase tracking-wider text-emerald-700 truncate">
                        {activeUsersNotifReason === 'joined'
                          ? 'Akun Baru Sedang Aktif'
                          : 'Akun Sedang Aktif Saat Ini'}
                      </span>
                      <span className="inline-flex items-center gap-1 px-1.5 py-0.5 rounded-md text-[10px] font-bold font-mono tabular-nums bg-emerald-50 text-emerald-700 border border-emerald-200 shrink-0">
                        {presence?.totalOnline ?? 1} Aktif
                      </span>
                    </div>
                    <button
                      type="button"
                      onClick={dismissActiveUsersNotif}
                      aria-label="Tutup notifikasi akun aktif"
                      className="p-1 -mr-1 -mt-1 text-slate-400 hover:text-slate-700 hover:bg-slate-100 rounded-lg transition-colors cursor-pointer shrink-0"
                    >
                      <X className="w-4 h-4" />
                    </button>
                  </div>

                  {activeUsersNotifReason === 'joined' && newlyJoinedUsers.length > 0 && (
                    <p className="mt-1 text-xs font-semibold text-emerald-900 bg-emerald-50 border border-emerald-200/80 rounded-lg px-2 py-1 leading-snug">
                      Baru masuk:{' '}
                      {newlyJoinedUsers
                        .map(
                          (u) =>
                            `${u.name} (${formatPresenceRoleLabel(u.role)}${u.className ? ` · ${u.className}` : ''}${u.activeMenuLabel ? ` · Membuka ${u.activeMenuLabel}` : ''})`
                        )
                        .join(', ')}
                    </p>
                  )}

                  {(() => {
                    const combined = [...(presence?.staff || []), ...(presence?.student || [])];
                    if (combined.length === 0) {
                      return (
                        <p className="mt-1.5 text-xs text-slate-600">
                          Anda sedang login sebagai <span className="font-semibold text-slate-900">{currentUser.name}</span> · Status aktif terpantau.
                        </p>
                      );
                    }
                    const sessionCounts = new Map<string, number>();
                    for (const item of combined) {
                      const accKey = getPresenceAccountKey(item);
                      sessionCounts.set(accKey, (sessionCounts.get(accKey) || 0) + 1);
                    }
                    return (
                      <ul className="mt-2 space-y-1.5 max-h-44 overflow-y-auto pr-1">
                        {combined.map((entry, idx) => {
                          const isSelf = isSelfPresenceEntry(entry, currentUser, state?.classes, presence?.clientIp);
                          const isSameAccOtherSession =
                            !isSelf && isSamePresenceAccount(entry, currentUser, state?.classes);
                          const isMultiSession = (sessionCounts.get(getPresenceAccountKey(entry)) || 1) > 1;
                          const roleTag = formatPresenceRoleLabel(entry.role);
                          const keterangan = isSelf
                            ? 'Sesi Anda saat ini'
                            : isSameAccOtherSession
                            ? 'Aktif di sesi lain'
                            : 'Sedang aktif';
                          return (
                            <li
                              key={`notif-active-${getPresenceEntryKey(entry)}-${idx}`}
                              className={`flex items-center justify-between gap-2 rounded-lg px-2.5 py-1.5 border text-xs ${
                                isSelf
                                  ? 'bg-indigo-50/75 border-indigo-200 text-indigo-950'
                                  : isMultiSession || isSameAccOtherSession
                                  ? 'bg-amber-50/80 border-amber-300 text-amber-950'
                                  : 'bg-slate-50/80 border-slate-200/80 text-slate-800'
                              }`}
                            >
                              <div className="min-w-0">
                                <div className="flex items-center gap-1.5 min-w-0">
                                  <span
                                    className={`w-1.5 h-1.5 rounded-full shrink-0 ${
                                      entry.portal === 'staff' ? 'bg-emerald-500' : 'bg-teal-500'
                                    }`}
                                  />
                                  <span className="font-semibold truncate">{entry.name}</span>
                                  {isSelf && (
                                    <span className="px-1 py-0.5 rounded bg-indigo-600 text-white text-[9px] font-bold shrink-0">
                                      Anda
                                    </span>
                                  )}
                                  {!isSelf && (isMultiSession || isSameAccOtherSession) && (
                                    <span className="px-1 py-0.5 rounded bg-amber-600 text-white text-[9px] font-bold shrink-0">
                                      Sesi Lain
                                    </span>
                                  )}
                                </div>
                                <div className="text-[10px] text-slate-500 truncate pl-3">
                                  {entry.activeMenuLabel ? `Menu: ${entry.activeMenuLabel} · ` : ''}
                                  <span className="text-slate-600">Ket: {keterangan}</span>
                                </div>
                              </div>
                              <span
                                className={`px-1.5 py-0.5 rounded text-[10px] font-semibold shrink-0 border ${
                                  entry.portal === 'staff'
                                    ? 'bg-white text-indigo-700 border-indigo-200'
                                    : 'bg-teal-50 text-teal-700 border-teal-200'
                                }`}
                              >
                                {roleTag}
                                {entry.className ? ` · ${entry.className}` : ''}
                              </span>
                            </li>
                          );
                        })}
                      </ul>
                    );
                  })()}

                  <div className="mt-3 flex items-center gap-2">
                    {isMenuAllowed('daftar-akun-aktif') && effectiveMenu !== 'daftar-akun-aktif' && (
                      <button
                        type="button"
                        onClick={() => {
                          dismissActiveUsersNotif();
                          handleNavigate('daftar-akun-aktif');
                        }}
                        className="px-2.5 py-1.5 rounded-lg text-[11px] font-semibold bg-emerald-600 hover:bg-emerald-700 text-white transition-colors cursor-pointer"
                      >
                        Buka Daftar Akun Aktif
                      </button>
                    )}
                    <button
                      type="button"
                      onClick={dismissActiveUsersNotif}
                      className="px-2.5 py-1.5 rounded-lg text-[11px] font-semibold bg-slate-100 hover:bg-slate-200 text-slate-700 transition-colors cursor-pointer"
                    >
                      Tutup
                    </button>
                  </div>
                </div>
              </div>
            </div>
          )}

          {/* Notifikasi Popup Tahun Pelajaran Aktif */}
          {activeYearNotifVisible && activeAcademicYearValue && (
            <div
              role="status"
              aria-live="polite"
              onMouseEnter={clearActiveYearNotifTimer}
              onMouseLeave={() => scheduleActiveYearNotifDismiss(6000)}
              className="pointer-events-auto bg-white/95 backdrop-blur-md rounded-2xl border border-indigo-200 shadow-2xl overflow-hidden"
            >
              <div className="h-1.5 bg-gradient-to-r from-indigo-600 via-blue-600 to-emerald-500" />
              <div className="p-4 flex items-start gap-3">
                <div className="w-10 h-10 rounded-xl bg-indigo-50 border border-indigo-200 text-indigo-600 flex items-center justify-center shrink-0">
                  <CalendarRange className="w-5 h-5" />
                </div>
                <div className="min-w-0 flex-1">
                  <div className="flex items-center justify-between gap-2">
                    <div className="flex items-center gap-1.5 min-w-0">
                      <span className="text-[11px] font-bold uppercase tracking-wider text-indigo-600 truncate">
                        {activeYearNotifReason === 'changed'
                          ? 'Periode Aktif Diperbarui'
                          : 'Tahun Pelajaran Sedang Aktif'}
                      </span>
                      <span className="inline-flex items-center gap-1 px-1.5 py-0.5 rounded-md text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200 shrink-0">
                        <span className="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse" />
                        AKTIF
                      </span>
                    </div>
                    <button
                      type="button"
                      onClick={dismissActiveYearNotif}
                      aria-label="Tutup notifikasi tahun pelajaran aktif"
                      className="p-1 -mr-1 -mt-1 text-slate-400 hover:text-slate-700 hover:bg-slate-100 rounded-lg transition-colors cursor-pointer shrink-0"
                    >
                      <X className="w-4 h-4" />
                    </button>
                  </div>
                  <p className="mt-1 text-sm font-bold text-slate-900 leading-snug">
                    Tahun Pelajaran {activeAcademicYearValue} · Semester {activeSemesterValue}
                  </p>
                  <div className="mt-3 flex items-center gap-2">
                    {isMenuAllowed('tahun-pelajaran') && activeMenu !== 'tahun-pelajaran' && (
                      <button
                        type="button"
                        onClick={() => {
                          dismissActiveYearNotif();
                          handleNavigate('tahun-pelajaran');
                        }}
                        className="px-2.5 py-1.5 rounded-lg text-[11px] font-semibold bg-indigo-600 hover:bg-indigo-700 text-white transition-colors cursor-pointer"
                      >
                        Kelola Periode
                      </button>
                    )}
                    <button
                      type="button"
                      onClick={dismissActiveYearNotif}
                      className="px-2.5 py-1.5 rounded-lg text-[11px] font-semibold bg-slate-100 hover:bg-slate-200 text-slate-700 transition-colors cursor-pointer"
                    >
                      Tutup
                    </button>
                  </div>
                </div>
              </div>
            </div>
          )}
        </div>
      )}
    </div>
  );
}
