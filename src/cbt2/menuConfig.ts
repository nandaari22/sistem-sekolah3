import type React from 'react';
import {
  Activity,
  BarChart3,
  BookMarked,
  BookOpen,
  Calendar,
  CalendarCheck,
  CheckSquare,
  ClipboardList,
  Clock,
  Database,
  DoorOpen,
  FileText,
  FlaskConical,
  FolderOpen,
  GraduationCap,
  HardDrive,
  IdCard,
  KeyRound,
  Layers,
  LayoutDashboard,
  Megaphone,
  Printer,
  School,
  Settings,
  Shield,
  Trophy,
  UserCheck,
  UserCog,
  Users,
} from 'lucide-react';
import type { MenuKey } from '../types.ts';

export type Cbt2Role = 'admin' | 'guru' | 'siswa';

export interface Cbt2SubmenuItem {
  key: MenuKey;
  route: string;
  label: string;
  group: string;
  audience: 'staff' | 'siswa' | 'both';
  roles: Cbt2Role[];
  icon: React.ComponentType<{ className?: string }>;
  tone: 'teal' | 'sky' | 'emerald' | 'blue' | 'cyan' | 'indigo' | 'violet' | 'amber' | 'rose' | 'orange';
}

export const CBT2_SUBITEMS: Cbt2SubmenuItem[] = [
  // Utama (Admin, Guru & Siswa)
  { key: 'ujian-cbt-2-dashboard', route: 'dashboard', label: 'Dashboard', group: 'Utama', audience: 'both', roles: ['admin', 'guru', 'siswa'], icon: LayoutDashboard, tone: 'teal' },
  { key: 'ujian-cbt-2-pengumuman', route: 'pengumuman', label: 'Pengumuman', group: 'Utama', audience: 'staff', roles: ['admin', 'guru'], icon: Megaphone, tone: 'amber' },

  // Portal Siswa
  { key: 'ujian-cbt-2-siswa-cbt', route: 'siswa/cbt', label: 'Ujian CBT', group: 'Portal Siswa', audience: 'siswa', roles: ['siswa'], icon: GraduationCap, tone: 'emerald' },
  { key: 'ujian-cbt-2-siswa-materi', route: 'siswa/materi', label: 'Materi Belajar', group: 'Portal Siswa', audience: 'siswa', roles: ['siswa'], icon: BookOpen, tone: 'indigo' },
  { key: 'ujian-cbt-2-siswa-tugas', route: 'siswa/tugas', label: 'Tugas', group: 'Portal Siswa', audience: 'siswa', roles: ['siswa'], icon: ClipboardList, tone: 'violet' },
  { key: 'ujian-cbt-2-siswa-nilai', route: 'siswa/nilai', label: 'Nilai & Hasil', group: 'Portal Siswa', audience: 'siswa', roles: ['siswa'], icon: Trophy, tone: 'amber' },
  { key: 'ujian-cbt-2-siswa-absensi', route: 'siswa/absensi', label: 'Kehadiran', group: 'Portal Siswa', audience: 'siswa', roles: ['siswa'], icon: UserCheck, tone: 'teal' },
  { key: 'ujian-cbt-2-siswa-catatan', route: 'siswa/catatan', label: 'Catatan Guru & Wali', group: 'Portal Siswa', audience: 'siswa', roles: ['siswa'], icon: Megaphone, tone: 'rose' },

  // Data E-Learning (Admin & Guru)
  { key: 'ujian-cbt-2-kelasmateri', route: 'kelasmateri/materi', label: 'Materi', group: 'Data E-Learning', audience: 'staff', roles: ['admin', 'guru'], icon: FileText, tone: 'cyan' },
  { key: 'ujian-cbt-2-kelastugas', route: 'kelasmateri/tugas', label: 'Tugas', group: 'Data E-Learning', audience: 'staff', roles: ['admin', 'guru'], icon: ClipboardList, tone: 'cyan' },
  { key: 'ujian-cbt-2-kelasmaterijadwal', route: 'kelasmaterijadwal', label: 'Jadwal Materi/Tugas', group: 'Data E-Learning', audience: 'staff', roles: ['admin', 'guru'], icon: Calendar, tone: 'cyan' },

  // Data Ujian (Admin & Guru; setup ruang/sesi/pengawas khusus Admin sesuai izin server)
  { key: 'ujian-cbt-2-cbtjenis', route: 'cbtjenis', label: 'Jenis Ujian', group: 'Data Ujian', audience: 'staff', roles: ['admin'], icon: Layers, tone: 'violet' },
  { key: 'ujian-cbt-2-cbtsesi', route: 'cbtsesi', label: 'Sesi', group: 'Data Ujian', audience: 'staff', roles: ['admin'], icon: Clock, tone: 'violet' },
  { key: 'ujian-cbt-2-cbtruang', route: 'cbtruang', label: 'Ruang', group: 'Data Ujian', audience: 'staff', roles: ['admin'], icon: DoorOpen, tone: 'violet' },
  { key: 'ujian-cbt-2-cbtsesisiswa', route: 'cbtsesisiswa', label: 'Atur Ruang/Sesi', group: 'Data Ujian', audience: 'staff', roles: ['admin'], icon: UserCheck, tone: 'violet' },
  { key: 'ujian-cbt-2-cbtnomorpeserta', route: 'cbtnomorpeserta', label: 'Nomor Peserta', group: 'Data Ujian', audience: 'staff', roles: ['admin'], icon: IdCard, tone: 'violet' },
  { key: 'ujian-cbt-2-cbtbanksoal', route: 'cbtbanksoal', label: 'Bank Soal', group: 'Data Ujian', audience: 'staff', roles: ['admin', 'guru'], icon: FolderOpen, tone: 'violet' },
  { key: 'ujian-cbt-2-cbtjadwal', route: 'cbtjadwal', label: 'Jadwal & Alokasi', group: 'Data Ujian', audience: 'staff', roles: ['admin', 'guru'], icon: Calendar, tone: 'violet' },
  { key: 'ujian-cbt-2-cbtpengawas', route: 'cbtpengawas', label: 'Atur Pengawas', group: 'Data Ujian', audience: 'staff', roles: ['admin'], icon: Shield, tone: 'violet' },
  { key: 'ujian-cbt-2-cbttoken', route: 'cbttoken', label: 'Token', group: 'Data Ujian', audience: 'staff', roles: ['admin', 'guru'], icon: KeyRound, tone: 'violet' },

  // Hasil E-Learning (Admin & Guru)
  { key: 'ujian-cbt-2-kelasstatus', route: 'kelasstatus', label: 'Nilai Harian', group: 'Hasil E-Learning', audience: 'staff', roles: ['admin', 'guru'], icon: CheckSquare, tone: 'emerald' },
  { key: 'ujian-cbt-2-kelasnilai', route: 'kelasnilai', label: 'Rekap Nilai', group: 'Hasil E-Learning', audience: 'staff', roles: ['admin', 'guru'], icon: Trophy, tone: 'emerald' },

  // Pelaksanaan Ujian (Admin & Guru)
  { key: 'ujian-cbt-2-cbtcetak', route: 'cbtcetak', label: 'Cetak & Kop', group: 'Pelaksanaan Ujian', audience: 'staff', roles: ['admin', 'guru'], icon: Printer, tone: 'rose' },
  { key: 'ujian-cbt-2-cbtstatus', route: 'cbtstatus', label: 'Status Siswa', group: 'Pelaksanaan Ujian', audience: 'staff', roles: ['admin', 'guru'], icon: Activity, tone: 'rose' },
  { key: 'ujian-cbt-2-cbtnilai', route: 'cbtnilai', label: 'Hasil & Koreksi', group: 'Pelaksanaan Ujian', audience: 'staff', roles: ['admin', 'guru'], icon: FileText, tone: 'rose' },
  { key: 'ujian-cbt-2-cbtanalisis', route: 'cbtanalisis', label: 'Analisis Soal', group: 'Pelaksanaan Ujian', audience: 'staff', roles: ['admin', 'guru'], icon: BarChart3, tone: 'rose' },
  { key: 'ujian-cbt-2-cbtrekap', route: 'cbtrekap', label: 'Rekap Nilai Ujian', group: 'Pelaksanaan Ujian', audience: 'staff', roles: ['admin', 'guru'], icon: Trophy, tone: 'rose' },
];

export function canRoleAccessCbt2Item(item: Cbt2SubmenuItem, role: Cbt2Role): boolean {
  return item.roles.includes(role);
}

export const CBT2_ROUTE_TO_MENU_KEY: Record<string, MenuKey> = CBT2_SUBITEMS.reduce(
  (acc, item) => {
    acc[item.route] = item.key;
    return acc;
  },
  {} as Record<string, MenuKey>
);

export const CBT2_MENU_KEY_TO_ROUTE: Record<string, string> = CBT2_SUBITEMS.reduce(
  (acc, item) => {
    acc[item.key] = item.route;
    return acc;
  },
  { 'ujian-cbt-2': 'dashboard' } as Record<string, string>
);

export function isCbt2MenuKey(key: string): boolean {
  return key === 'ujian-cbt-2' || key.startsWith('ujian-cbt-2-');
}
