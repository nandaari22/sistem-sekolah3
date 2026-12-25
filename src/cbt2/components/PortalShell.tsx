import React, { useState } from 'react';
import {
  LayoutDashboard,
  Database,
  CalendarCheck,
  BookOpen,
  FlaskConical,
  Users,
  School,
  Trophy,
  UserCheck,
  Calendar,
  FileText,
  ClipboardList,
  GraduationCap,
  Clock,
  DoorOpen,
  IdCard,
  FolderOpen,
  KeyRound,
  Megaphone,
  Printer,
  Activity,
  BarChart3,
  BookMarked,
  Settings,
  UserCog,
  HardDrive,
  LogOut,
  ChevronDown,
  ChevronRight,
  Menu,
  X,
  User,
  Shield,
  Scale,
  CheckSquare,
  HeartPulse,
  Award,
  Layers,
} from 'lucide-react';
import type { AuthSession, Cbt2Database } from '../types/cbt2';
import { getDefaultStudentAvatar, resolveStudentProfilePhoto } from '../lib/studentPhoto';

export interface NavItem {
  id: string;
  label: string;
  icon: React.ReactNode;
  cbtOnly?: boolean;
  waliOnly?: boolean;
  children?: Array<{ id: string; label: string; icon: React.ReactNode; cbtOnly?: boolean }>;
}

export interface NavSection {
  header: string;
  cbtOnly?: boolean;
  waliOnly?: boolean;
  items: NavItem[];
}

interface PortalShellProps {
  session: AuthSession;
  db: Cbt2Database;
  activeRoute: string;
  onNavigate: (route: string) => void;
  onLogout: () => void;
  cbtMode: boolean;
  onToggleCbtMode: () => void;
  isClassAccount?: boolean;
  hideSidebar?: boolean;
  children: React.ReactNode;
}

export const PortalShell: React.FC<PortalShellProps> = ({
  session,
  db,
  activeRoute,
  onNavigate,
  onLogout,
  cbtMode,
  onToggleCbtMode,
  isClassAccount = false,
  hideSidebar = false,
  children,
}) => {
  const [sidebarOpen, setSidebarOpen] = useState(false);
  const [openMenus, setOpenMenus] = useState<Record<string, boolean>>({
    'data-umum': true,
    'data-ujian': true,
    'pelaksanaan-ujian': true,
  });

  const activeTp = db.master_tp.find((t) => t.active === 1);
  const activeSmt = db.master_smt.find((s) => s.active === 1);
  const isWali = session.role === 'guru' && session.guru?.jabatan?.id_jabatan === 4;

  const toggleGroup = (id: string) => {
    setOpenMenus((prev) => ({ ...prev, [id]: !prev[id] }));
  };

  const adminSections: NavSection[] = [
    {
      header: 'HOME',
      cbtOnly: true,
      items: [
        { id: 'dashboard', label: 'Dashboard', icon: <LayoutDashboard className="w-4 h-4" />, cbtOnly: true },
        {
          id: 'data-elearning',
          label: 'Data E-Learning',
          icon: <BookMarked className="w-4 h-4" />,
          cbtOnly: false,
          children: [
            { id: 'kelasmateri/materi', label: 'Materi', icon: <FileText className="w-3.5 h-3.5" /> },
            { id: 'kelasmateri/tugas', label: 'Tugas', icon: <ClipboardList className="w-3.5 h-3.5" /> },
            { id: 'kelasmaterijadwal', label: 'Jadwal Materi/Tugas', icon: <Calendar className="w-3.5 h-3.5" /> },
          ],
        },
        {
          id: 'data-ujian',
          label: 'Data Ujian',
          icon: <GraduationCap className="w-4 h-4" />,
          cbtOnly: true,
          children: [
            { id: 'cbtjenis', label: 'Jenis Ujian', icon: <Layers className="w-3.5 h-3.5" /> },
            { id: 'cbtsesi', label: 'Sesi', icon: <Clock className="w-3.5 h-3.5" /> },
            { id: 'cbtruang', label: 'Ruang', icon: <DoorOpen className="w-3.5 h-3.5" /> },
            { id: 'cbtsesisiswa', label: 'Atur Ruang/Sesi', icon: <UserCheck className="w-3.5 h-3.5" /> },
            { id: 'cbtnomorpeserta', label: 'Nomor Peserta', icon: <IdCard className="w-3.5 h-3.5" /> },
            { id: 'cbtbanksoal', label: 'Bank Soal', icon: <FolderOpen className="w-3.5 h-3.5" /> },
            { id: 'cbtjadwal', label: 'Jadwal & Alokasi', icon: <Calendar className="w-3.5 h-3.5" /> },
            { id: 'cbtpengawas', label: 'Atur Pengawas', icon: <Shield className="w-3.5 h-3.5" /> },
            { id: 'cbttoken', label: 'Token', icon: <KeyRound className="w-3.5 h-3.5" /> },
          ],
        },
        { id: 'pengumuman', label: 'Pengumuman', icon: <Megaphone className="w-4 h-4" />, cbtOnly: true },
      ],
    },
    {
      header: 'PELAKSANAAN',
      cbtOnly: true,
      items: [
        {
          id: 'hasil-elearning',
          label: 'Hasil E-Learning',
          icon: <ClipboardList className="w-4 h-4" />,
          cbtOnly: false,
          children: [
            { id: 'kelasstatus', label: 'Nilai Harian', icon: <CheckSquare className="w-3.5 h-3.5" /> },
            { id: 'kelasnilai', label: 'Rekap Nilai', icon: <Trophy className="w-3.5 h-3.5" /> },
          ],
        },
        {
          id: 'pelaksanaan-ujian',
          label: 'Pelaksanaan Ujian',
          icon: <Activity className="w-4 h-4" />,
          cbtOnly: true,
          children: [
            { id: 'cbtcetak', label: 'Cetak & Kop', icon: <Printer className="w-3.5 h-3.5" /> },
            { id: 'cbtstatus', label: 'Status Siswa', icon: <Activity className="w-3.5 h-3.5" /> },
            { id: 'cbtnilai', label: 'Hasil & Koreksi', icon: <FileText className="w-3.5 h-3.5" /> },
            { id: 'cbtanalisis', label: 'Analisis Soal', icon: <BarChart3 className="w-3.5 h-3.5" /> },
            { id: 'cbtrekap', label: 'Rekap Nilai Ujian', icon: <Trophy className="w-3.5 h-3.5" /> },
          ],
        },
      ],
    },
  ];

  const guruSections: NavSection[] = [
    {
      header: 'HOME',
      cbtOnly: true,
      items: [
        { id: 'dashboard', label: 'Beranda', icon: <LayoutDashboard className="w-4 h-4" />, cbtOnly: true },
        { id: 'guruview', label: 'Profil Guru', icon: <User className="w-4 h-4" />, cbtOnly: true },
        { id: 'pengumuman', label: 'Pengumuman', icon: <Megaphone className="w-4 h-4" />, cbtOnly: true },
        {
          id: 'wali-kelas',
          label: 'Wali Kelas',
          icon: <Users className="w-4 h-4" />,
          cbtOnly: true,
          waliOnly: true,
          children: [
            { id: 'walisiswa', label: 'Siswa Kelas', icon: <Users className="w-3.5 h-3.5" /> },
            { id: 'walistruktur', label: 'Struktur Organisasi', icon: <Layers className="w-3.5 h-3.5" /> },
            { id: 'walicatatan', label: 'Catatan Wali', icon: <FileText className="w-3.5 h-3.5" /> },
          ],
        },
        {
          id: 'guru-elearning',
          label: 'E-Learning',
          icon: <BookMarked className="w-4 h-4" />,
          cbtOnly: false,
          children: [
            { id: 'kelasjadwal', label: 'Jadwal Pelajaran', icon: <Calendar className="w-3.5 h-3.5" /> },
            { id: 'kelasmateri/materi', label: 'Materi', icon: <FileText className="w-3.5 h-3.5" /> },
            { id: 'kelasmateri/tugas', label: 'Tugas', icon: <ClipboardList className="w-3.5 h-3.5" /> },
            { id: 'kelasmaterijadwal', label: 'Jadwal Materi/Tugas', icon: <Calendar className="w-3.5 h-3.5" /> },
            { id: 'kelasstatus', label: 'Nilai Harian', icon: <CheckSquare className="w-3.5 h-3.5" /> },
            { id: 'kelasnilai', label: 'Rekap Nilai', icon: <Trophy className="w-3.5 h-3.5" /> },
            { id: 'kelascatatan', label: 'Catatan Guru', icon: <FileText className="w-3.5 h-3.5" /> },
          ],
        },
        {
          id: 'guru-ujian',
          label: 'Ulangan / Ujian',
          icon: <GraduationCap className="w-4 h-4" />,
          cbtOnly: true,
          children: [
            { id: 'cbtbanksoal', label: 'Bank Soal', icon: <FolderOpen className="w-3.5 h-3.5" /> },
            { id: 'cbtjadwal', label: 'Jadwal Ujian', icon: <Calendar className="w-3.5 h-3.5" /> },
            { id: 'cbtcetak', label: 'Cetak & Kop', icon: <Printer className="w-3.5 h-3.5" /> },
            { id: 'cbtstatus', label: 'Status Siswa', icon: <Activity className="w-3.5 h-3.5" /> },
            { id: 'cbtnilai', label: 'Hasil & Koreksi', icon: <FileText className="w-3.5 h-3.5" /> },
            { id: 'cbtanalisis', label: 'Analisis Soal', icon: <BarChart3 className="w-3.5 h-3.5" /> },
            { id: 'cbtrekap', label: 'Rekap Nilai', icon: <Trophy className="w-3.5 h-3.5" /> },
          ],
        },
      ],
    },
    {
      header: 'PENILAIAN RAPOR',
      cbtOnly: false,
      items: [
        { id: 'rapor/raporkkm', label: 'KKM dan Bobot', icon: <Scale className="w-4 h-4" /> },
        { id: 'rapor/raporkikd', label: 'Indikator KI/KD', icon: <BookOpen className="w-4 h-4" /> },
        { id: 'rapor/rapornilai', label: 'Input Nilai Mapel', icon: <CheckSquare className="w-4 h-4" /> },
        {
          id: 'input-wali',
          label: 'Input Wali Kelas',
          icon: <UserCheck className="w-4 h-4" />,
          waliOnly: true,
          children: [
            { id: 'rapor/raporsikap', label: 'Sikap Spiritual & Sosial', icon: <HeartPulse className="w-3.5 h-3.5" /> },
            { id: 'rapor/raporprestasi', label: 'Prestasi & Fisik', icon: <Award className="w-3.5 h-3.5" /> },
            { id: 'rapor/raporcatatan', label: 'Kehadiran, Catatan & Kenaikan', icon: <FileText className="w-3.5 h-3.5" /> },
          ],
        },
      ],
    },
    {
      header: 'CETAK & ARSIP',
      cbtOnly: false,
      waliOnly: true,
      items: [
        { id: 'rapor/cetak', label: 'Cetak Rapor, Ledger & DKN', icon: <Printer className="w-4 h-4" /> },
        { id: 'bukurapor', label: 'Arsip Rapor', icon: <BookMarked className="w-4 h-4" /> },
      ],
    },
  ];

  const siswaSections: NavSection[] = [
    {
      header: 'PORTAL SISWA',
      cbtOnly: true,
      items: [
        { id: 'dashboard', label: 'Beranda', icon: <LayoutDashboard className="w-4 h-4" />, cbtOnly: true },
        { id: 'siswa/cbt', label: 'Ujian CBT', icon: <GraduationCap className="w-4 h-4" />, cbtOnly: true },
        { id: 'siswa/materi', label: 'Materi Belajar', icon: <BookOpen className="w-4 h-4" />, cbtOnly: false },
        { id: 'siswa/tugas', label: 'Tugas', icon: <ClipboardList className="w-4 h-4" />, cbtOnly: false },
        { id: 'siswa/nilai', label: 'Nilai & Hasil', icon: <Trophy className="w-4 h-4" />, cbtOnly: true },
        { id: 'siswa/absensi', label: 'Kehadiran', icon: <UserCheck className="w-4 h-4" />, cbtOnly: false },
        { id: 'siswa/catatan', label: 'Catatan Guru & Wali', icon: <Megaphone className="w-4 h-4" />, cbtOnly: false },
      ],
    },
  ];

  const sections: NavSection[] = isClassAccount
    ? [
        {
          header: 'UTAMA',
          cbtOnly: true,
          items: [
            { id: 'dashboard', label: 'Dashboard', icon: <LayoutDashboard className="w-4 h-4" />, cbtOnly: true },
          ],
        },
      ]
    : session.role === 'admin'
      ? adminSections
      : session.role === 'guru'
        ? guruSections
        : siswaSections;

  const routeLabel = (() => {
    for (const sec of sections) {
      for (const item of sec.items) {
        if (item.id === activeRoute) return item.label;
        if (item.children) {
          const sub = item.children.find((c) => c.id === activeRoute);
          if (sub) return `${item.label} / ${sub.label}`;
        }
      }
    }
    return 'Dashboard';
  })();

  return (
    <div className="relative min-h-[calc(100vh-5rem)] bg-slate-50 border border-slate-200 rounded-2xl overflow-hidden shadow-sm flex">
      {/* Mobile Overlay */}
      {!hideSidebar && sidebarOpen && (
        <div
          className="absolute inset-0 bg-slate-900/40 z-30 lg:hidden no-print"
          onClick={() => setSidebarOpen(false)}
        />
      )}

      {/* Sidebar */}
      {!hideSidebar && (
      <aside
        className={`absolute lg:static top-0 bottom-0 left-0 z-40 lg:z-auto w-[264px] shrink-0 bg-white border-r border-slate-200 flex flex-col transition-transform duration-200 no-print ${
          sidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'
        }`}
      >
        <div className="px-4 py-3.5 border-b border-slate-200 flex items-center justify-between">
          <button
            type="button"
            onClick={() => onNavigate('dashboard')}
            className="flex items-center gap-2.5 text-left cursor-pointer"
          >
            <img
              src={db.setting.logo_kiri || '/cbt2/img/cbt2.svg'}
              alt="Logo"
              className="w-7 h-7 object-contain"
              referrerPolicy="no-referrer"
            />
            <span className="font-display font-bold text-base text-slate-900 whitespace-nowrap">
              {db.setting.nama_aplikasi || 'CBT2'}
            </span>
          </button>
          <button
            type="button"
            onClick={() => setSidebarOpen(false)}
            className="lg:hidden p-1 text-slate-500 hover:text-slate-900"
          >
            <X className="w-5 h-5" />
          </button>
        </div>

        {/* User Info */}
        <div className="px-4 py-3 border-b border-slate-200 flex items-center gap-3">
          {(() => {
            const liveSiswa =
              session.role === 'siswa'
                ? db.master_siswa.find((s) => s.id_siswa === session.siswa?.id_siswa) || session.siswa
                : undefined;
            const avatarSrc =
              session.role === 'siswa'
                ? resolveStudentProfilePhoto(liveSiswa?.foto, liveSiswa?.jenis_kelamin, db.cbt_kop_kartu)
                : session.profile.foto || '/cbt2/profiles/user.jpg';
            return (
              <img
                src={avatarSrc}
                alt={session.profile.nama_lengkap}
                onError={(e) => {
                  const fallback =
                    session.role === 'siswa'
                      ? getDefaultStudentAvatar(liveSiswa?.jenis_kelamin)
                      : '/cbt2/profiles/user.jpg';
                  if (e.currentTarget.src !== fallback && !e.currentTarget.src.endsWith(fallback)) {
                    e.currentTarget.src = fallback;
                  }
                }}
                className="w-9 h-9 rounded-full object-cover border border-slate-200 bg-slate-100"
                referrerPolicy="no-referrer"
              />
            );
          })()}
          <div className="min-w-0 flex-1">
            <div className="text-xs font-semibold text-slate-900 truncate">
              {session.profile.nama_lengkap}
            </div>
            <div className="text-[11px] text-slate-500 truncate">
              {session.role === 'siswa'
                ? `${session.siswa?.nama_kelas || '-'} · ${session.siswa?.nis || ''}`
                : session.profile.jabatan}
            </div>
          </div>
        </div>

        {/* Menu List */}
        <nav className="flex-1 overflow-y-auto px-3 py-3 space-y-4">
          {sections.map((sec) => {
            if (cbtMode && sec.cbtOnly === false) return null;
            if (sec.waliOnly && !isWali && session.role === 'guru') return null;

            return (
              <div key={sec.header}>
                <div className="px-2.5 mb-1.5 text-[11px] font-semibold tracking-wider text-slate-400">
                  {sec.header}
                </div>
                <div className="space-y-0.5">
                  {sec.items.map((item) => {
                    if (cbtMode && item.cbtOnly === false) return null;
                    if (item.waliOnly && !isWali && session.role === 'guru') return null;

                    if (item.children) {
                      const isChildActive = item.children.some((c) => c.id === activeRoute);
                      const isOpen = openMenus[item.id] ?? isChildActive;
                      return (
                        <div key={item.id}>
                          <button
                            type="button"
                            onClick={() => toggleGroup(item.id)}
                            className={`w-full flex items-center justify-between px-2.5 py-2 text-xs font-medium rounded-lg transition-colors cursor-pointer ${
                              isChildActive
                                ? 'bg-teal-50 text-teal-800'
                                : 'text-slate-700 hover:bg-slate-100'
                            }`}
                          >
                            <span className="flex items-center gap-2.5 whitespace-nowrap">
                              {item.icon}
                              <span>{item.label}</span>
                            </span>
                            {isOpen ? (
                              <ChevronDown className="w-3.5 h-3.5 text-slate-400" />
                            ) : (
                              <ChevronRight className="w-3.5 h-3.5 text-slate-400" />
                            )}
                          </button>
                          {isOpen && (
                            <div className="mt-0.5 ml-3 pl-3 border-l border-slate-200 space-y-0.5">
                              {item.children.map((sub) => {
                                const active = activeRoute === sub.id;
                                return (
                                  <button
                                    key={sub.id}
                                    type="button"
                                    onClick={() => {
                                      onNavigate(sub.id);
                                      setSidebarOpen(false);
                                    }}
                                    className={`w-full flex items-center gap-2 px-2.5 py-1.5 text-xs rounded-md transition-colors cursor-pointer whitespace-nowrap ${
                                      active
                                        ? 'bg-teal-700 text-white font-medium'
                                        : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900'
                                    }`}
                                  >
                                    {sub.icon}
                                    <span className="truncate">{sub.label}</span>
                                  </button>
                                );
                              })}
                            </div>
                          )}
                        </div>
                      );
                    }

                    const active = activeRoute === item.id;
                    return (
                      <button
                        key={item.id}
                        type="button"
                        onClick={() => {
                          onNavigate(item.id);
                          setSidebarOpen(false);
                        }}
                        className={`w-full flex items-center gap-2.5 px-2.5 py-2 text-xs font-medium rounded-lg transition-colors cursor-pointer whitespace-nowrap ${
                          active
                            ? 'bg-teal-700 text-white'
                            : 'text-slate-700 hover:bg-slate-100 hover:text-slate-900'
                        }`}
                      >
                        {item.icon}
                        <span>{item.label}</span>
                      </button>
                    );
                  })}
                </div>
              </div>
            );
          })}
        </nav>

        <div className="p-3 border-t border-slate-200 space-y-2">
          {session.role !== 'siswa' && (
            <button
              type="button"
              onClick={onToggleCbtMode}
              className="w-full px-3 py-2 text-xs font-medium border border-slate-200 rounded-lg hover:bg-slate-50 text-slate-700 flex items-center justify-between cursor-pointer"
            >
              <span>Mode Tampilan</span>
              <span className="font-mono text-[11px] font-semibold text-teal-700">
                {cbtMode ? 'CBT Only' : 'Lengkap'}
              </span>
            </button>
          )}
          <button
            type="button"
            onClick={onLogout}
            className="w-full px-3 py-2 text-xs font-medium text-slate-700 hover:bg-slate-100 rounded-lg flex items-center gap-2 transition-colors cursor-pointer"
          >
            <LogOut className="w-4 h-4" />
            <span>Kembali ke Beranda</span>
          </button>
        </div>
      </aside>
      )}

      {/* Main Content */}
      <div className="flex-1 min-w-0 flex flex-col">
        <main className="flex-1 p-2.5 sm:p-3 max-w-[1440px] w-full mx-auto">{children}</main>
      </div>
    </div>
  );
};
