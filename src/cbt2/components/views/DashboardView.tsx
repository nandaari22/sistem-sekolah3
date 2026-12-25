import React, { useEffect, useState } from 'react';
import {
  Activity,
  ArrowRight,
  BarChart3,
  BookOpen,
  Calendar,
  CalendarCheck,
  CheckCircle2,
  ClipboardList,
  Clock,
  DoorOpen,
  ExternalLink,
  FileText,
  FolderOpen,
  GraduationCap,
  IdCard,
  ImagePlus,
  KeyRound,
  Lock,
  LogOut,
  Megaphone,
  MessageSquare,
  Play,
  Printer,
  RefreshCw,
  RotateCcw,
  ShieldAlert,
  Sparkles,
  Trophy,
  UserCheck,
  Users,
  X,
} from 'lucide-react';
import { api } from '../../../api';
import type { MediaLibraryItem } from '../../../types';
import { readAndResizeImageFile, resolveMediaAssetUrl } from '../../../utils/loginDefaults';
import type { AuthSession, Cbt2Database } from '../../types/cbt2';
import { apiFetch } from '../../lib/api';
import {
  CBT2_DRIVE_FOLDER_ID,
  getDefaultStudentAvatar,
  resolveStudentProfilePhoto,
} from '../../lib/studentPhoto';
import {
  formatShortDateId,
  getActiveStudentJadwal,
  getJadwalPhase,
  getMatchingBankClasses,
  getTodayLocalIso,
} from '../../lib/jadwalSync';

interface DashboardViewProps {
  session: AuthSession;
  db: Cbt2Database;
  onNavigate: (route: string) => void;
  onRefresh: () => Promise<void>;
  isClassAccount?: boolean;
  accountLabel?: string;
  onLogout?: () => void;
}

function useLiveClock() {
  const [now, setNow] = useState(() => new Date());
  useEffect(() => {
    const id = setInterval(() => setNow(new Date()), 1000);
    return () => clearInterval(id);
  }, []);
  const timeText = now.toLocaleTimeString('id-ID', {
    hour: '2-digit',
    minute: '2-digit',
    second: '2-digit',
  });
  const dateText = now.toLocaleDateString('id-ID', {
    weekday: 'long',
    day: 'numeric',
    month: 'long',
    year: 'numeric',
  });
  return {
    timeText,
    dateText,
    todayIso: getTodayLocalIso(now),
  };
}

function getGreeting(): string {
  const hour = new Date().getHours();
  if (hour < 11) return 'Selamat Pagi';
  if (hour < 15) return 'Selamat Siang';
  if (hour < 18) return 'Selamat Sore';
  return 'Selamat Malam';
}

const BAR_COLORS = [
  'from-teal-500 to-emerald-400',
  'from-sky-500 to-cyan-400',
  'from-violet-500 to-purple-400',
  'from-amber-500 to-orange-400',
  'from-rose-500 to-pink-400',
  'from-indigo-500 to-blue-400',
];

export const DashboardView: React.FC<DashboardViewProps> = ({
  session,
  db,
  onNavigate,
  onRefresh,
  isClassAccount = false,
  accountLabel,
  onLogout,
}) => {
  const { timeText, dateText, todayIso } = useLiveClock();
  const [refreshingToken, setRefreshingToken] = useState(false);
  const [syncingJadwal, setSyncingJadwal] = useState(false);
  const [selectedJadwalId, setSelectedJadwalId] = useState<string>('ALL');
  const [photoModalOpen, setPhotoModalOpen] = useState(false);
  const [mediaDriveFolderId, setMediaDriveFolderId] = useState(CBT2_DRIVE_FOLDER_ID);
  const [mediaItems, setMediaItems] = useState<MediaLibraryItem[]>([]);
  const [mediaLoading, setMediaLoading] = useState(false);
  const [mediaSaving, setMediaSaving] = useState(false);
  const [mediaUploading, setMediaUploading] = useState(false);
  const [mediaError, setMediaError] = useState('');
  const [mediaNotice, setMediaNotice] = useState('');
  const [photoToast, setPhotoToast] = useState('');

  const loadStudentMediaLibrary = async () => {
    setMediaLoading(true);
    setMediaError('');
    setMediaNotice('');
    try {
      const res = await api.getMediaLibrary();
      setMediaItems(res.items || []);
      if (res.driveFolderId) setMediaDriveFolderId(res.driveFolderId);
      if (res.message) setMediaNotice(res.message);
    } catch (err) {
      setMediaError(
        err instanceof Error ? err.message : 'Gagal memuat folder Google Drive tersimpan.'
      );
    } finally {
      setMediaLoading(false);
    }
  };

  const openStudentPhotoModal = () => {
    setPhotoModalOpen(true);
    void loadStudentMediaLibrary();
  };

  const saveStudentPhoto = async (url: string) => {
    if (mediaSaving) return;
    setMediaSaving(true);
    setMediaError('');
    try {
      await apiFetch('/api/siswa/foto', {
        method: 'POST',
        body: JSON.stringify({ foto: url }),
      });
      await onRefresh();
      setPhotoModalOpen(false);
      setPhotoToast(
        url
          ? 'Foto profil siswa dari Google Drive berhasil disimpan.'
          : 'Foto profil siswa dikembalikan ke default.'
      );
      window.setTimeout(() => setPhotoToast(''), 3500);
    } catch (err) {
      setMediaError(err instanceof Error ? err.message : 'Gagal menyimpan foto profil siswa.');
    } finally {
      setMediaSaving(false);
    }
  };

  const handleStudentMediaUpload = async (e: React.ChangeEvent<HTMLInputElement>) => {
    const file = e.target.files?.[0];
    e.target.value = '';
    if (!file) return;
    setMediaUploading(true);
    setMediaError('');
    try {
      const resized = await readAndResizeImageFile(file, {
        maxWidth: 800,
        maxHeight: 1000,
        preserveAlpha: false,
      });
      const uploaded = await api.uploadMediaImage({
        filename: file.name,
        dataUrl: resized,
        category: 'umum',
      });
      if (uploaded?.item?.url) {
        await saveStudentPhoto(uploaded.item.url);
      } else {
        await loadStudentMediaLibrary();
      }
    } catch (err) {
      setMediaError(err instanceof Error ? err.message : 'Gagal mengunggah gambar ke Google Drive.');
    } finally {
      setMediaUploading(false);
    }
  };

  const handleSyncJadwal = async () => {
    setSyncingJadwal(true);
    try {
      await onRefresh();
    } finally {
      setSyncingJadwal(false);
    }
  };

  const activeTp = db.master_tp.find((t) => t.active === 1);
  const activeSmt = db.master_smt.find((s) => s.active === 1);
  const activeJadwal = db.cbt_jadwal.filter((j) => j.status === 1);

  const handleRegenerateToken = async () => {
    setRefreshingToken(true);
    try {
      await apiFetch('/api/cbt/token', {
        method: 'POST',
        body: JSON.stringify({ regenerate: true }),
      });
      await onRefresh();
    } finally {
      setRefreshingToken(false);
    }
  };

  // --- SISWA & AKUN KELAS DASHBOARD ---
  if (session.role === 'siswa' || isClassAccount) {
    const siswa = session.role === 'siswa' ? session.siswa : undefined;
    const liveSiswaRow = siswa
      ? db.master_siswa.find((s) => s.id_siswa === siswa.id_siswa)
      : undefined;
    const currentRawPhoto = (liveSiswaRow?.foto ?? siswa?.foto ?? '').trim();
    const studentPhotoUrl = resolveStudentProfilePhoto(
      currentRawPhoto,
      liveSiswaRow?.jenis_kelamin ?? siswa?.jenis_kelamin,
      db.cbt_kop_kartu
    );
    const defaultStudentAvatar = getDefaultStudentAvatar(
      liveSiswaRow?.jenis_kelamin ?? siswa?.jenis_kelamin
    );
    const myJadwal = getActiveStudentJadwal(db, siswa);
    const myFinishedCount = db.cbt_durasi_siswa.filter(
      (d) => d.id_siswa === siswa?.id_siswa && d.status === 2
    ).length;
    const myRunningCount = db.cbt_durasi_siswa.filter(
      (d) => d.id_siswa === siswa?.id_siswa && d.status === 1
    ).length;
    const myAvgNilai = (() => {
      const list = db.cbt_nilai.filter((n) => n.id_siswa === siswa?.id_siswa);
      if (list.length === 0) return null;
      const sum = list.reduce(
        (acc, n) =>
          acc +
          Number(n.pg_nilai || 0) +
          Number(n.kompleks_nilai || 0) +
          Number(n.jodohkan_nilai || 0) +
          Number(n.isian_nilai || 0) +
          Number(n.essai_nilai || 0),
        0
      );
      return (sum / list.length).toFixed(1);
    })();

    const siswaMenu = [
      {
        title: 'Ujian CBT',
        subtitle: isClassAccount ? 'Terkunci (Akun Kelas)' : `${myJadwal.length} ujian aktif`,
        route: 'siswa/cbt',
        icon: isClassAccount ? Lock : GraduationCap,
        gradient: isClassAccount ? 'from-rose-500 to-amber-500' : 'from-emerald-500 to-teal-500',
        soft: isClassAccount
          ? 'from-rose-50 to-amber-50 border-rose-200/80 hover:border-rose-400'
          : 'from-emerald-50 to-teal-50 border-emerald-200/80 hover:border-emerald-400',
      },
      {
        title: 'Materi Belajar',
        subtitle: `${db.kelas_materi.filter((m) => m.jenis === 1).length} materi`,
        route: 'siswa/materi',
        icon: BookOpen,
        gradient: 'from-indigo-500 to-blue-500',
        soft: 'from-indigo-50 to-blue-50 border-indigo-200/80 hover:border-indigo-400',
      },
      {
        title: 'Tugas',
        subtitle: `${db.kelas_materi.filter((m) => m.jenis === 2).length} tugas`,
        route: 'siswa/tugas',
        icon: ClipboardList,
        gradient: 'from-violet-500 to-purple-500',
        soft: 'from-violet-50 to-purple-50 border-violet-200/80 hover:border-violet-400',
      },
      {
        title: 'Nilai & Hasil',
        subtitle: isClassAccount ? 'Butuh Akun Siswa' : myAvgNilai ? `Rata-rata ${myAvgNilai}` : 'Lihat skor',
        route: 'siswa/nilai',
        icon: isClassAccount ? Lock : Trophy,
        gradient: isClassAccount ? 'from-rose-500 to-orange-500' : 'from-amber-500 to-orange-500',
        soft: isClassAccount
          ? 'from-rose-50 to-orange-50 border-rose-200/80 hover:border-rose-400'
          : 'from-amber-50 to-orange-50 border-amber-200/80 hover:border-amber-400',
      },
      {
        title: 'Kehadiran',
        subtitle: 'Rekap presensi',
        route: 'siswa/absensi',
        icon: UserCheck,
        gradient: 'from-cyan-500 to-sky-500',
        soft: 'from-cyan-50 to-sky-50 border-cyan-200/80 hover:border-cyan-400',
      },
      {
        title: 'Catatan Guru',
        subtitle: 'Pesan & arahan',
        route: 'siswa/catatan',
        icon: MessageSquare,
        gradient: 'from-rose-500 to-pink-500',
        soft: 'from-rose-50 to-pink-50 border-rose-200/80 hover:border-rose-400',
      },
    ];

    return (
      <div className="space-y-3">
        {/* Vibrant Student Hero */}
        <section className="relative overflow-hidden rounded-xl bg-gradient-to-br from-teal-600 via-cyan-600 to-indigo-600 cbt-animated-gradient text-white px-4 py-3.5 shadow-md cbt-fade-up">
          <span
            aria-hidden="true"
            className="pointer-events-none absolute -top-12 -right-12 w-48 h-48 rounded-full bg-white/15 blur-2xl cbt-float-orb"
          />
          <span
            aria-hidden="true"
            className="pointer-events-none absolute -bottom-16 left-1/4 w-56 h-56 rounded-full bg-emerald-300/20 blur-2xl cbt-float-orb-reverse"
          />
          <div
            aria-hidden="true"
            className="pointer-events-none absolute inset-y-0 w-1/3 bg-gradient-to-r from-transparent via-white/15 to-transparent cbt-shimmer-sweep"
          />

          <div className="relative flex flex-col lg:flex-row lg:items-center justify-between gap-3">
            <div className="flex items-center gap-3">
              <div className="relative shrink-0 group">
                <img
                  src={studentPhotoUrl}
                  alt={siswa?.nama || session.profile.nama_lengkap}
                  onError={(e) => {
                    if (
                      e.currentTarget.src !== defaultStudentAvatar &&
                      !e.currentTarget.src.endsWith(defaultStudentAvatar)
                    ) {
                      e.currentTarget.src = defaultStudentAvatar;
                    }
                  }}
                  onClick={!isClassAccount ? openStudentPhotoModal : undefined}
                  className={`w-16 h-16 rounded-2xl object-cover ring-2 ring-white/60 shadow-md bg-white/20 ${
                    !isClassAccount ? 'cursor-pointer transition-transform group-hover:scale-[1.03]' : ''
                  }`}
                  referrerPolicy="no-referrer"
                />
                {!isClassAccount ? (
                  <button
                    type="button"
                    onClick={openStudentPhotoModal}
                    title="Ganti foto profil dari Galeri Google Drive"
                    aria-label="Ganti foto profil dari Galeri Google Drive"
                    className="absolute -bottom-1.5 -right-1.5 w-7 h-7 rounded-lg bg-white text-indigo-700 hover:bg-indigo-50 ring-2 ring-white shadow-md flex items-center justify-center transition-transform hover:scale-105 cursor-pointer"
                  >
                    <FolderOpen className="w-3.5 h-3.5" />
                  </button>
                ) : (
                  <span className="absolute -bottom-1 -right-1 w-4 h-4 rounded-full bg-amber-400 ring-2 ring-white" />
                )}
              </div>
              <div className="min-w-0">
                <div className="text-xs font-medium text-teal-100 flex items-center gap-1.5">
                  {isClassAccount ? <Lock className="w-3.5 h-3.5 text-amber-200" /> : <Sparkles className="w-3.5 h-3.5" />}
                  <span>
                    {isClassAccount
                      ? 'Akses Ujian Terkunci · Login Menggunakan Akun Kelas'
                      : `${getGreeting()}, Semangat Belajar & Ujian!`}
                  </span>
                </div>
                <h1 className="font-display text-xl sm:text-2xl font-bold tracking-tight mt-0.5 truncate">
                  {isClassAccount
                    ? accountLabel || 'Akun Kelas'
                    : siswa?.nama || session.profile.nama_lengkap}
                </h1>
                {isClassAccount ? (
                  <div className="text-xs text-amber-100 mt-1.5">
                    Anda tidak dapat melanjutkan ujian dengan akun kelas. Harus keluar dan login menggunakan{' '}
                    <strong className="text-white">Akun Siswa</strong>.
                  </div>
                ) : (
                  <div className="text-xs text-white/90 mt-1.5 flex flex-wrap items-center gap-x-3 gap-y-1 tabular-nums">
                    <span>NIS: <strong>{siswa?.nis || '-'}</strong></span>
                    <span>Kelas: <strong>{siswa?.nama_kelas || '-'}</strong></span>
                    <span>No. Peserta: <strong className="font-mono">{siswa?.nomor_peserta || '-'}</strong></span>
                    {siswa?.ruang && (
                      <span>
                        {siswa.ruang.nama_ruang} ({siswa.sesi?.nama_sesi || '-'})
                      </span>
                    )}
                  </div>
                )}
              </div>
            </div>

            <div className="flex flex-wrap items-center gap-3 shrink-0">
              <div className="px-4 py-2.5 rounded-xl bg-white/15 backdrop-blur-sm border border-white/25 text-right">
                <div className="font-mono text-lg font-bold leading-none tabular-nums">
                  {timeText}
                </div>
                <div className="text-[11px] text-white/85 mt-1">{dateText}</div>
              </div>
              {isClassAccount && onLogout ? (
                <button
                  type="button"
                  onClick={onLogout}
                  className="px-4 py-3 bg-white text-rose-700 hover:bg-rose-50 text-xs font-bold rounded-xl shadow-md flex items-center gap-2 transition-all hover:-translate-y-0.5 whitespace-nowrap shrink-0 cursor-pointer"
                >
                  <LogOut className="w-4 h-4" />
                  <span>Keluar &amp; Login Akun Siswa</span>
                </button>
              ) : (
                <button
                  type="button"
                  onClick={() => onNavigate('siswa/cbt')}
                  className="px-4 py-3 bg-white text-teal-700 hover:bg-teal-50 text-xs font-bold rounded-xl shadow-md flex items-center gap-2 transition-all hover:-translate-y-0.5 whitespace-nowrap shrink-0 cursor-pointer"
                >
                  {isClassAccount ? <Lock className="w-4 h-4 text-rose-600" /> : <GraduationCap className="w-4 h-4" />}
                  <span>{isClassAccount ? 'Ujian Terkunci' : 'Mulai Ujian'}</span>
                  <ArrowRight className="w-4 h-4" />
                </button>
              )}
            </div>
          </div>
        </section>

        {isClassAccount && (
          <div
            role="alert"
            className="rounded-2xl bg-gradient-to-r from-rose-50 via-amber-50 to-orange-50 border border-rose-200 px-4 py-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-4 shadow-sm cbt-fade-up"
          >
            <div className="flex items-start gap-3 min-w-0">
              <div className="w-10 h-10 rounded-xl bg-gradient-to-br from-rose-500 to-amber-500 text-white flex items-center justify-center shrink-0 shadow-xs">
                <ShieldAlert className="w-5 h-5" />
              </div>
              <div className="min-w-0">
                <div className="font-display text-sm font-bold text-rose-950 flex items-center gap-1.5">
                  <Lock className="w-3.5 h-3.5 text-rose-600 shrink-0" />
                  <span>Ujian Dikunci — Tidak Bisa Melanjutkan dengan Akun Kelas</span>
                </div>
                <p className="text-xs text-slate-700 mt-0.5 leading-relaxed">
                  Untuk mengerjakan atau melanjutkan ujian di Ujian CBT 2, Anda wajib keluar dari akun kelas dan login kembali menggunakan{' '}
                  <strong className="text-slate-900">Akun Siswa</strong> masing-masing.
                </p>
              </div>
            </div>
            {onLogout && (
              <button
                type="button"
                onClick={onLogout}
                className="px-4 py-2.5 bg-gradient-to-r from-rose-600 to-orange-500 hover:from-rose-700 hover:to-orange-600 text-white text-xs font-bold rounded-xl shadow-sm flex items-center gap-1.5 whitespace-nowrap shrink-0 cursor-pointer"
              >
                <LogOut className="w-3.5 h-3.5" />
                <span>Keluar &amp; Login Akun Siswa</span>
              </button>
            )}
          </div>
        )}

        {/* Student Quick Stats */}
        <div className="grid grid-cols-2 lg:grid-cols-4 gap-3">
          <div className="rounded-xl bg-gradient-to-br from-emerald-500 to-teal-600 text-white p-3.5 shadow-sm transition-transform hover:-translate-y-0.5 cbt-fade-up cbt-stagger-1">
            <div className="flex items-center justify-between text-emerald-100 text-xs font-medium">
              <span>Ujian Aktif</span>
              <GraduationCap className="w-4 h-4" />
            </div>
            <div className="font-display text-2xl font-bold mt-1.5 tabular-nums">
              {myJadwal.length}
            </div>
            <div className="text-[11px] text-emerald-100 mt-0.5">Tersedia untuk kelasmu</div>
          </div>
          <div className="rounded-xl bg-gradient-to-br from-amber-500 to-orange-500 text-white p-3.5 shadow-sm transition-transform hover:-translate-y-0.5 cbt-fade-up cbt-stagger-2">
            <div className="flex items-center justify-between text-amber-100 text-xs font-medium">
              <span>Sedang Dikerjakan</span>
              <Activity className="w-4 h-4" />
            </div>
            <div className="font-display text-2xl font-bold mt-1.5 tabular-nums">
              {myRunningCount}
            </div>
            <div className="text-[11px] text-amber-100 mt-0.5">Lanjutkan sebelum habis</div>
          </div>
          <div className="rounded-xl bg-gradient-to-br from-sky-500 to-indigo-600 text-white p-3.5 shadow-sm transition-transform hover:-translate-y-0.5 cbt-fade-up cbt-stagger-3">
            <div className="flex items-center justify-between text-sky-100 text-xs font-medium">
              <span>Ujian Selesai</span>
              <CheckCircle2 className="w-4 h-4" />
            </div>
            <div className="font-display text-2xl font-bold mt-1.5 tabular-nums">
              {myFinishedCount}
            </div>
            <div className="text-[11px] text-sky-100 mt-0.5">Sudah dikumpulkan</div>
          </div>
          <div className="rounded-xl bg-gradient-to-br from-violet-500 to-fuchsia-600 text-white p-3.5 shadow-sm transition-transform hover:-translate-y-0.5 cbt-fade-up cbt-stagger-4">
            <div className="flex items-center justify-between text-violet-100 text-xs font-medium">
              <span>Rata-rata Nilai</span>
              <Trophy className="w-4 h-4" />
            </div>
            <div className="font-display text-2xl font-bold mt-1.5 tabular-nums">
              {myAvgNilai ?? '-'}
            </div>
            <div className="text-[11px] text-violet-100 mt-0.5">
              TP {activeTp?.tahun || '-'} ({activeSmt?.smt || '-'})
            </div>
          </div>
        </div>

        {/* Menu Utama Siswa (disembunyikan untuk akun kelas agar hanya menu Dashboard yang tampil) */}
        {!isClassAccount && (
          <section className="bg-white border border-slate-200 rounded-xl p-3 sm:p-3.5 shadow-xs cbt-fade-up cbt-stagger-2">
            <div className="flex items-center justify-between mb-3">
              <h2 className="font-display text-sm sm:text-base font-bold text-slate-900">Menu Utama Siswa</h2>
              <span className="text-xs text-slate-500">Pilih layanan belajarmu</span>
            </div>
            <div className="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-2.5">
              {siswaMenu.map((m) => {
                const Icon = m.icon;
                return (
                  <button
                    key={m.route}
                    type="button"
                    onClick={() => onNavigate(m.route)}
                    className={`group p-3 rounded-xl bg-gradient-to-br ${m.soft} border flex flex-col items-center gap-2 transition-all duration-200 hover:-translate-y-0.5 hover:shadow-sm cursor-pointer`}
                  >
                    <div
                      className={`w-10 h-10 rounded-xl bg-gradient-to-br ${m.gradient} text-white flex items-center justify-center shadow-xs transition-transform duration-200 group-hover:scale-105`}
                    >
                      <Icon className="w-5 h-5" />
                    </div>
                    <div className="text-center">
                      <div className="text-xs font-bold text-slate-900">{m.title}</div>
                      <div className="text-[11px] text-slate-500 mt-0.5">{m.subtitle}</div>
                    </div>
                  </button>
                );
              })}
            </div>
          </section>
        )}

        {/* Exam Schedule & Announcements */}
        <div className="grid grid-cols-1 lg:grid-cols-12 gap-3">
          <section className="lg:col-span-7 bg-white border border-slate-200 rounded-xl overflow-hidden shadow-xs cbt-fade-up cbt-stagger-3">
            <div className="h-1 w-full bg-gradient-to-r from-teal-500 via-cyan-500 to-indigo-500" />
            <div className="p-3 sm:p-3.5">
              <div className="flex flex-wrap items-center justify-between gap-3 mb-4">
                <div className="flex items-center gap-3 min-w-0">
                  <span className="w-10 h-10 rounded-xl bg-gradient-to-br from-teal-500 to-indigo-600 text-white flex items-center justify-center shrink-0 shadow-sm">
                    <Calendar className="w-5 h-5" />
                  </span>
                  <div className="min-w-0">
                    <h2 className="font-display text-base font-bold text-slate-900">
                      Jadwal Ujian CBT Berlangsung
                    </h2>
                    <p className="text-xs text-slate-500 mt-0.5 tabular-nums truncate">
                      {isClassAccount
                        ? `${myJadwal.length} jadwal aktif · Wajib login Akun Siswa`
                        : `${myJadwal.length} jadwal aktif tersinkron · Kelas ${siswa?.nama_kelas || '-'}`}
                    </p>
                  </div>
                </div>
                <div className="flex items-center gap-2 shrink-0">
                  <button
                    type="button"
                    disabled={syncingJadwal}
                    onClick={() => void handleSyncJadwal()}
                    className="px-3 py-1.5 text-xs font-semibold text-teal-800 bg-teal-50 hover:bg-teal-100 border border-teal-200 rounded-lg inline-flex items-center gap-1.5 cursor-pointer disabled:opacity-60 whitespace-nowrap"
                    title="Sinkronkan jadwal terbaru"
                  >
                    <RefreshCw className={`w-3.5 h-3.5 ${syncingJadwal ? 'animate-spin' : ''}`} />
                    <span>Sinkronkan</span>
                  </button>
                  {!isClassAccount && (
                    <button
                      type="button"
                      onClick={() => onNavigate('siswa/cbt')}
                      className="px-3 py-1.5 text-xs font-semibold text-white bg-gradient-to-r from-teal-600 to-cyan-600 hover:from-teal-700 hover:to-cyan-700 rounded-lg shadow-xs whitespace-nowrap cursor-pointer"
                    >
                      Lihat Semua
                    </button>
                  )}
                </div>
              </div>
              {myJadwal.length === 0 ? (
                <div className="py-7 text-center bg-gradient-to-br from-slate-50 to-cyan-50/40 rounded-xl border border-dashed border-slate-200">
                  <GraduationCap className="w-7 h-7 mx-auto text-teal-400 mb-1.5" />
                  <p className="text-xs text-slate-600 font-medium">
                    Belum ada Jadwal Ujian CBT Berlangsung untuk kelas {siswa?.nama_kelas || 'kamu'} saat ini.
                  </p>
                </div>
              ) : (
                <div className="space-y-2.5">
                  {myJadwal.slice(0, 5).map((j, idx) => {
                    const bank = db.cbt_bank_soal.find((b) => b.id_bank === j.id_bank);
                    const mapel = db.master_mapel.find((m) => m.id_mapel === bank?.bank_mapel_id);
                    const jenis = db.cbt_jenis.find((jn) => jn.id_jenis === j.id_jenis);
                    const dur = db.cbt_durasi_siswa.find(
                      (d) => d.id_siswa === siswa?.id_siswa && d.id_jadwal === j.id_jadwal
                    );
                    const done = dur?.status === 2 && j.ulang === 0;
                    const phase = getJadwalPhase(j, todayIso);
                    const barGrad = BAR_COLORS[idx % BAR_COLORS.length];
                    return (
                      <div
                        key={j.id_jadwal}
                        className="group relative overflow-hidden rounded-xl border border-slate-200/90 hover:border-teal-300 bg-gradient-to-r from-slate-50/80 via-white to-white hover:shadow-sm transition-all duration-200 hover:-translate-y-0.5"
                      >
                        <div className={`h-1 w-full bg-gradient-to-r ${barGrad}`} />
                        <div className="p-3 flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">
                          <div className="flex items-center gap-3 min-w-0">
                            <span
                              className={`w-10 h-10 rounded-xl bg-gradient-to-br ${barGrad} text-white flex items-center justify-center shrink-0 shadow-xs transition-transform duration-200 group-hover:scale-105`}
                            >
                              <BookOpen className="w-4 h-4" />
                            </span>
                            <div className="min-w-0">
                              <div className="flex flex-wrap items-center gap-x-2 gap-y-0.5 text-[11px] text-slate-500 tabular-nums">
                                <span className="font-bold text-teal-700">
                                  {jenis?.nama_jenis || 'Ujian'}
                                </span>
                                <span>·</span>
                                <span
                                  className={`inline-flex items-center gap-1 font-semibold ${
                                    phase === 'berlangsung'
                                      ? 'text-emerald-700'
                                      : phase === 'akan_datang'
                                        ? 'text-sky-700'
                                        : 'text-amber-700'
                                  }`}
                                >
                                  <CalendarCheck className="w-3 h-3" />
                                  {phase === 'berlangsung'
                                    ? 'Berlangsung'
                                    : phase === 'akan_datang'
                                      ? 'Akan Datang'
                                      : 'Berakhir'}
                                </span>
                              </div>
                              <div className="text-sm font-bold text-slate-900 truncate mt-0.5">
                                {mapel?.nama_mapel || bank?.bank_nama || '-'}
                              </div>
                              <div className="text-[11px] text-slate-500 mt-0.5 tabular-nums">
                                {formatShortDateId(j.tgl_mulai)} s/d {formatShortDateId(j.tgl_selesai)} ·{' '}
                                {j.durasi_ujian} mnt · {j.token === 1 ? 'Pakai Token' : 'Tanpa Token'}
                              </div>
                            </div>
                          </div>
                          <button
                            type="button"
                            disabled={isClassAccount}
                            onClick={() => {
                              if (!isClassAccount) onNavigate('siswa/cbt');
                            }}
                            className={`px-3.5 py-2 text-xs font-bold text-white rounded-xl shrink-0 inline-flex items-center justify-center gap-1.5 whitespace-nowrap shadow-xs transition-all ${
                              isClassAccount
                                ? 'bg-rose-600/90 cursor-not-allowed'
                                : done
                                  ? 'bg-slate-600 hover:bg-slate-700 cursor-pointer'
                                  : 'bg-gradient-to-r from-teal-600 to-emerald-600 hover:from-teal-700 hover:to-emerald-700 cursor-pointer'
                            }`}
                          >
                            {isClassAccount ? <Lock className="w-3.5 h-3.5" /> : !done && <Play className="w-3.5 h-3.5" />}
                            <span>
                              {isClassAccount
                                ? 'Terkunci'
                                : done
                                  ? 'Selesai'
                                  : dur?.status === 1
                                    ? 'Lanjutkan'
                                    : 'Kerjakan'}
                            </span>
                          </button>
                        </div>
                      </div>
                    );
                  })}
                </div>
              )}
            </div>
          </section>

          <section className="lg:col-span-5 bg-white border border-slate-200 rounded-xl p-3 sm:p-3.5 shadow-xs cbt-fade-up cbt-stagger-4">
            <div className="flex items-center justify-between mb-3">
              <h2 className="font-display text-sm sm:text-base font-bold text-slate-900 flex items-center gap-2">
                <Megaphone className="w-4 h-4 text-amber-500" />
                Pengumuman Terbaru
              </h2>
            </div>
            <div className="space-y-2.5">
              {(() => {
                const visiblePosts = db.post
                  .filter((p) => {
                    const k = String(p.kepada || '').trim().toLowerCase();
                    return k === '' || k === 'all' || k === 'semua' || k.includes('siswa') || k.includes('peserta');
                  })
                  .slice(0, 4);
                if (visiblePosts.length === 0) {
                  return <p className="text-xs text-slate-500 py-6 text-center">Belum ada pengumuman untuk peserta didik.</p>;
                }
                return visiblePosts.map((p, idx) => {
                  const author = db.users_profile.find((u) => u.id_user === p.dari);
                  const topBar = BAR_COLORS[idx % BAR_COLORS.length];
                  return (
                    <div
                      key={p.id_post}
                      className="rounded-xl bg-gradient-to-b from-amber-50/30 to-white border border-slate-200/90 overflow-hidden"
                    >
                      <div className={`h-1 w-full bg-gradient-to-r ${topBar}`} />
                      <div className="p-3.5">
                        <div className="flex items-center justify-between gap-2 text-[11px] text-slate-500 mb-1">
                          <span className="font-bold text-slate-800 truncate">
                            {author?.nama_lengkap || 'Admin'}
                          </span>
                          <span className="tabular-nums shrink-0">{p.tanggal}</span>
                        </div>
                        <p className="text-xs text-slate-700 leading-relaxed">{p.text}</p>
                      </div>
                    </div>
                  );
                });
              })()}
            </div>
          </section>
        </div>

        {photoToast && (
          <div className="px-3.5 py-2 bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-medium rounded-lg flex items-center justify-between gap-2">
            <div className="flex items-center gap-2">
              <CheckCircle2 className="w-3.5 h-3.5 text-emerald-600 shrink-0" />
              <span>{photoToast}</span>
            </div>
            <button
              type="button"
              onClick={() => setPhotoToast('')}
              className="text-emerald-700 hover:text-emerald-900 cursor-pointer"
              aria-label="Tutup pemberitahuan"
            >
              <X className="w-3.5 h-3.5" />
            </button>
          </div>
        )}

        {photoModalOpen && (
          <div
            className="fixed inset-0 z-[60] bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4"
            onClick={(e) => {
              if (e.target === e.currentTarget && !mediaSaving) setPhotoModalOpen(false);
            }}
          >
            <div className="bg-white rounded-2xl shadow-2xl border border-indigo-100 max-w-3xl w-full overflow-hidden flex flex-col max-h-[86vh]">
              <div className="px-5 py-3.5 bg-gradient-to-r from-indigo-600 via-blue-600 to-cyan-600 text-white flex flex-wrap items-center justify-between gap-3">
                <div className="min-w-0">
                  <h3 className="text-sm sm:text-base font-bold flex items-center gap-2">
                    <FolderOpen className="w-4.5 h-4.5 shrink-0" />
                    <span>Galeri Folder Tersimpan (Google Drive)</span>
                  </h3>
                  <p className="text-[11px] text-cyan-100 mt-0.5 truncate">
                    Pilih foto profil siswa · Folder ID:{' '}
                    <span className="font-mono font-semibold">{mediaDriveFolderId}</span>
                  </p>
                </div>
                <div className="flex items-center gap-1.5 shrink-0">
                  <a
                    href={`https://drive.google.com/drive/folders/${encodeURIComponent(mediaDriveFolderId)}`}
                    target="_blank"
                    rel="noopener noreferrer"
                    className="inline-flex items-center gap-1 text-[11px] font-semibold px-2.5 py-1.5 rounded-lg bg-white/15 hover:bg-white/25 text-white whitespace-nowrap"
                  >
                    <ExternalLink className="w-3.5 h-3.5" />
                    <span>Buka Drive</span>
                  </a>
                  <button
                    type="button"
                    onClick={() => void loadStudentMediaLibrary()}
                    disabled={mediaLoading}
                    className="inline-flex items-center gap-1 text-[11px] font-semibold px-2.5 py-1.5 rounded-lg bg-white/15 hover:bg-white/25 text-white whitespace-nowrap cursor-pointer disabled:opacity-60"
                  >
                    <RefreshCw className={`w-3.5 h-3.5 ${mediaLoading ? 'animate-spin' : ''}`} />
                    <span>Muat Ulang</span>
                  </button>
                  <button
                    type="button"
                    onClick={() => setPhotoModalOpen(false)}
                    disabled={mediaSaving}
                    className="p-1.5 rounded-lg bg-white/10 hover:bg-white/20 text-white cursor-pointer disabled:opacity-60"
                    aria-label="Tutup modal"
                  >
                    <X className="w-4 h-4" />
                  </button>
                </div>
              </div>

              <div className="p-4 overflow-y-auto space-y-3 flex-1 bg-slate-50/40">
                {mediaNotice && (
                  <div className="text-xs text-amber-800 bg-amber-50 border border-amber-200 rounded-xl px-3.5 py-2.5 leading-relaxed">
                    {mediaNotice}
                  </div>
                )}
                {mediaError && (
                  <div className="text-xs text-rose-700 bg-rose-50 border border-rose-200 rounded-xl px-3.5 py-2.5">
                    {mediaError}
                  </div>
                )}

                {session.role !== 'siswa' && (
                  <div className="flex flex-wrap items-center justify-between gap-2.5 p-3 rounded-xl bg-indigo-50/70 border border-indigo-200/80">
                    <div>
                      <span className="text-xs font-bold text-indigo-950 block">
                        Unggah Gambar Baru ke Google Drive
                      </span>
                      <span className="text-[11px] text-slate-600">
                        Folder Drive ID: <span className="font-mono">{mediaDriveFolderId}</span>
                      </span>
                    </div>
                    <div>
                      <input
                        type="file"
                        accept="image/png,image/jpeg,image/webp,image/gif"
                        onChange={(e) => void handleStudentMediaUpload(e)}
                        disabled={mediaUploading || mediaSaving}
                        className="hidden"
                        id="cbt2-student-dash-media-upload"
                      />
                      <label
                        htmlFor="cbt2-student-dash-media-upload"
                        className={`inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-white bg-gradient-to-r from-indigo-600 to-blue-600 hover:from-indigo-700 hover:to-blue-700 rounded-lg shadow-xs cursor-pointer whitespace-nowrap ${
                          mediaUploading || mediaSaving ? 'opacity-60 pointer-events-none' : ''
                        }`}
                      >
                        <ImagePlus className="w-3.5 h-3.5" />
                        <span>{mediaUploading ? 'Mengunggah...' : 'Pilih File & Unggah'}</span>
                      </label>
                    </div>
                  </div>
                )}

                {mediaLoading ? (
                  <div className="py-14 text-center text-sm text-slate-500">
                    Memuat galeri dari Google Drive...
                  </div>
                ) : mediaItems.length === 0 ? (
                  <div className="py-14 text-center text-sm text-slate-500">
                    Belum ada file gambar terbaca di folder Google Drive ini.
                  </div>
                ) : (
                  <div className="grid grid-cols-2 sm:grid-cols-3 gap-3">
                    {mediaItems.map((item) => {
                      const resolvedItemUrl = resolveMediaAssetUrl(item.url);
                      const isSelected =
                        currentRawPhoto === item.url || studentPhotoUrl === resolvedItemUrl;
                      return (
                        <div
                          key={item.fileId || item.filename}
                          onClick={() => void saveStudentPhoto(item.url)}
                          className={`group rounded-xl border p-2.5 flex flex-col gap-2 bg-white hover:shadow-md transition-all cursor-pointer ${
                            isSelected
                              ? 'border-indigo-500 bg-indigo-50/40 ring-2 ring-indigo-200'
                              : 'border-slate-200 hover:border-indigo-400'
                          } ${mediaSaving ? 'opacity-60 pointer-events-none' : ''}`}
                        >
                          <div className="h-28 rounded-lg bg-slate-50 border border-slate-100 overflow-hidden flex items-center justify-center p-1">
                            <img
                              src={resolvedItemUrl}
                              alt={item.filename}
                              className="max-h-full max-w-full object-contain group-hover:scale-105 transition-transform"
                              referrerPolicy="no-referrer"
                            />
                          </div>
                          <div className="min-w-0 space-y-0.5">
                            <span
                              className="text-xs font-bold text-slate-900 truncate block"
                              title={item.filename}
                            >
                              {item.filename}
                            </span>
                            <div className="flex items-center justify-between text-[10px] text-slate-500 tabular-nums">
                              <span>{(item.sizeBytes / 1024).toFixed(1)} KB</span>
                              <span className="text-emerald-600 font-semibold">Tersedia</span>
                            </div>
                          </div>
                          <button
                            type="button"
                            onClick={(e) => {
                              e.stopPropagation();
                              void saveStudentPhoto(item.url);
                            }}
                            disabled={mediaSaving}
                            className={`w-full px-2.5 py-1.5 text-[11px] font-semibold text-white rounded-lg text-center cursor-pointer ${
                              isSelected
                                ? 'bg-emerald-600 hover:bg-emerald-700'
                                : 'bg-indigo-600 hover:bg-indigo-700'
                            }`}
                          >
                            {isSelected ? 'Terpilih' : 'Pilih'}
                          </button>
                        </div>
                      );
                    })}
                  </div>
                )}
              </div>

              <div className="px-4 py-2.5 bg-white border-t border-slate-200 flex items-center justify-between gap-2">
                <button
                  type="button"
                  onClick={() => void saveStudentPhoto('')}
                  disabled={mediaSaving}
                  className="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-rose-700 bg-rose-50 hover:bg-rose-100 rounded-lg cursor-pointer disabled:opacity-50"
                >
                  <RotateCcw className="w-3.5 h-3.5" />
                  <span>Reset ke Default</span>
                </button>
                <button
                  type="button"
                  onClick={() => setPhotoModalOpen(false)}
                  disabled={mediaSaving}
                  className="px-3.5 py-1.5 text-xs font-semibold text-slate-700 bg-slate-100 hover:bg-slate-200 rounded-lg cursor-pointer disabled:opacity-50"
                >
                  Tutup
                </button>
              </div>
            </div>
          </div>
        )}
      </div>
    );
  }

  // --- ADMIN & GURU DASHBOARD ---
  const isAdmin = session.role === 'admin';
  const siswaUjianCount = db.cbt_durasi_siswa.filter((d) => d.status === 1).length;
  const siswaSelesaiCount = db.cbt_durasi_siswa.filter((d) => d.status === 2).length;
  const totalPeserta = db.master_siswa.length;

  const scheduledExamStats = db.cbt_jadwal
    .map((j) => {
      const bank = db.cbt_bank_soal.find((b) => b.id_bank === j.id_bank);
      const mapel = bank ? db.master_mapel.find((m) => m.id_mapel === bank.bank_mapel_id) : undefined;
      const jenis = db.cbt_jenis.find((jn) => jn.id_jenis === j.id_jenis);
      const targetClasses = getMatchingBankClasses(bank, db.master_kelas);
      const durRows = db.cbt_durasi_siswa.filter((d) => d.id_jadwal === j.id_jadwal);
      const statusBySiswa = new Map<number, number>();
      for (const d of durRows) {
        const prev = statusBySiswa.get(d.id_siswa) ?? 0;
        if (d.status > prev) statusBySiswa.set(d.id_siswa, d.status);
      }

      const uniqueIds = new Set<number>();
      const classRows = targetClasses.map((k) => {
        const rawIds =
          Array.isArray(k.jumlah_siswa) && k.jumlah_siswa.length > 0
            ? k.jumlah_siswa
            : db.kelas_siswa.filter((ks) => ks.id_kelas === k.id_kelas).map((ks) => ks.id_siswa);
        const classIds = Array.from(new Set(rawIds));
        let doneInClass = 0;
        let runningInClass = 0;
        for (const sid of classIds) {
          uniqueIds.add(sid);
          const st = statusBySiswa.get(sid);
          if (st === 2) doneInClass++;
          else if (st === 1) runningInClass++;
        }
        return {
          idKelas: k.id_kelas,
          namaKelas: k.nama_kelas,
          jumlahSiswa: classIds.length,
          selesai: doneInClass,
          berjalan: runningInClass,
        };
      });

      const totalSiswa = uniqueIds.size;
      const selesai = durRows.filter((d) => d.status === 2).length;
      const berjalan = durRows.filter((d) => d.status === 1).length;
      const belum = Math.max(0, totalSiswa - selesai - berjalan);

      return {
        idJadwal: j.id_jadwal,
        status: j.status,
        namaMapel: mapel?.nama_mapel || bank?.bank_nama || bank?.bank_kode || `Jadwal #${j.id_jadwal}`,
        kodeBank: bank?.bank_kode || '',
        kodeJenis: jenis?.kode_jenis || jenis?.nama_jenis || 'Ujian',
        tglMulai: j.tgl_mulai,
        tglSelesai: j.tgl_selesai,
        classRows,
        uniqueIds,
        totalSiswa,
        selesai,
        berjalan,
        belum,
      };
    })
    .sort((a, b) => {
      if (a.status !== b.status) return b.status - a.status;
      return String(b.tglMulai || '').localeCompare(String(a.tglMulai || ''));
    });

  const allScheduledIds = new Set<number>();
  for (const row of scheduledExamStats) {
    for (const sid of row.uniqueIds) allScheduledIds.add(sid);
  }
  const totalScheduledUnique = allScheduledIds.size;
  const activeSelectedJadwal =
    selectedJadwalId !== 'ALL'
      ? scheduledExamStats.find((s) => String(s.idJadwal) === selectedJadwalId) || null
      : null;

  const quickActions = isAdmin
    ? [
        { label: 'Atur Ruang/Sesi', route: 'cbtsesisiswa', icon: DoorOpen, gradient: 'from-violet-500 to-purple-600' },
        { label: 'Nomor Peserta', route: 'cbtnomorpeserta', icon: IdCard, gradient: 'from-indigo-500 to-blue-600' },
        { label: 'Bank Soal', route: 'cbtbanksoal', icon: FolderOpen, gradient: 'from-teal-500 to-emerald-600' },
        { label: 'Jadwal & Alokasi', route: 'cbtjadwal', icon: Calendar, gradient: 'from-sky-500 to-cyan-600' },
        { label: 'Status Siswa', route: 'cbtstatus', icon: Activity, gradient: 'from-rose-500 to-pink-600' },
        { label: 'Hasil & Koreksi', route: 'cbtnilai', icon: FileText, gradient: 'from-amber-500 to-orange-600' },
        { label: 'Cetak & Kop', route: 'cbtcetak', icon: Printer, gradient: 'from-fuchsia-500 to-pink-600' },
        { label: 'Rekap Nilai', route: 'cbtrekap', icon: Trophy, gradient: 'from-emerald-500 to-green-600' },
      ]
    : [
        { label: 'Bank Soal', route: 'cbtbanksoal', icon: FolderOpen, gradient: 'from-teal-500 to-emerald-600' },
        { label: 'Jadwal & Alokasi', route: 'cbtjadwal', icon: Calendar, gradient: 'from-sky-500 to-cyan-600' },
        { label: 'Materi', route: 'kelasmateri/materi', icon: BookOpen, gradient: 'from-indigo-500 to-blue-600' },
        { label: 'Tugas', route: 'kelasmateri/tugas', icon: ClipboardList, gradient: 'from-violet-500 to-purple-600' },
        { label: 'Status Siswa', route: 'cbtstatus', icon: Activity, gradient: 'from-rose-500 to-pink-600' },
        { label: 'Hasil & Koreksi', route: 'cbtnilai', icon: FileText, gradient: 'from-amber-500 to-orange-600' },
        { label: 'Analisis Soal', route: 'cbtanalisis', icon: BarChart3, gradient: 'from-fuchsia-500 to-pink-600' },
        { label: 'Rekap Nilai', route: 'cbtrekap', icon: Trophy, gradient: 'from-emerald-500 to-green-600' },
      ];

  return (
    <div className="space-y-3">
      {/* Animated Colorful Hero Banner */}
      <section className="relative overflow-hidden rounded-xl bg-gradient-to-br from-indigo-600 via-teal-600 to-emerald-600 cbt-animated-gradient text-white px-4 py-3.5 shadow-md cbt-fade-up">
        <span
          aria-hidden="true"
          className="pointer-events-none absolute -top-16 -right-10 w-56 h-56 rounded-full bg-white/15 blur-2xl cbt-float-orb"
        />
        <span
          aria-hidden="true"
          className="pointer-events-none absolute -bottom-16 left-1/3 w-64 h-64 rounded-full bg-sky-300/20 blur-2xl cbt-float-orb-reverse"
        />
        <div
          aria-hidden="true"
          className="pointer-events-none absolute inset-y-0 w-1/3 bg-gradient-to-r from-transparent via-white/15 to-transparent cbt-shimmer-sweep"
        />

        <div className="relative flex flex-col lg:flex-row lg:items-center justify-between gap-3">
          <div className="space-y-1">
            <div className="inline-flex items-center gap-1.5 text-xs font-medium text-teal-100">
              <Sparkles className="w-3.5 h-3.5" />
              <span>
                {getGreeting()} · {isAdmin ? 'Panel Administrator' : session.profile.jabatan || 'Panel Guru'}
              </span>
            </div>
            <h1 className="font-display text-2xl sm:text-3xl font-bold tracking-tight">
              {session.profile.nama_lengkap}
            </h1>
            <p className="text-xs sm:text-sm text-white/85 tabular-nums">
              Tahun Pelajaran {activeTp?.tahun || '-'} ({activeSmt?.nama_smt || activeSmt?.smt || '-'}) ·{' '}
              {db.master_kelas.length} Kelas · {totalPeserta} Peserta Aktif · {activeJadwal.length} Jadwal Ujian Berlangsung
            </p>
          </div>

          <div className="flex flex-wrap items-center gap-3 shrink-0">
            <div className="px-4 py-2.5 rounded-xl bg-white/15 backdrop-blur-sm border border-white/25 text-right">
              <div className="font-mono text-xl font-bold leading-none tabular-nums">
                {timeText}
              </div>
              <div className="text-[11px] text-white/85 mt-1">{dateText}</div>
            </div>
            <button
              type="button"
              onClick={() => onNavigate('cbtstatus')}
              className="px-4 py-3 bg-white text-teal-700 hover:bg-teal-50 text-xs font-bold rounded-xl shadow-md flex items-center gap-2 transition-all hover:-translate-y-0.5 cursor-pointer"
            >
              <Activity className="w-4 h-4" />
              <span>Monitor Ujian</span>
              <ArrowRight className="w-4 h-4" />
            </button>
          </div>
        </div>
      </section>

      {/* Vibrant KPI Cards */}
      <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
        <button
          type="button"
          onClick={() => onNavigate(isAdmin ? 'cbtsesisiswa' : 'cbtstatus')}
          className="group relative overflow-hidden rounded-xl bg-gradient-to-br from-sky-500 to-blue-600 text-white p-3 sm:p-3.5 text-left shadow-sm transition-all hover:-translate-y-0.5 hover:shadow-md cursor-pointer cbt-fade-up cbt-stagger-1"
        >
          <span
            aria-hidden="true"
            className="absolute -right-6 -bottom-6 w-20 h-20 rounded-full bg-white/10 transition-transform group-hover:scale-125"
          />
          <div className="flex items-center justify-between text-sky-100 text-xs font-semibold">
            <span>Peserta Aktif</span>
            <span className="w-8 h-8 rounded-lg bg-white/20 flex items-center justify-center">
              <Users className="w-4 h-4" />
            </span>
          </div>
          <div className="font-display text-2xl font-bold mt-1.5 tabular-nums">
            {totalPeserta}
          </div>
          <div className="text-[11px] text-sky-100 mt-0.5 tabular-nums">
            {db.master_kelas.length} Rombongan Belajar · {db.cbt_ruang.length} Ruang
          </div>
        </button>

        <button
          type="button"
          onClick={() => onNavigate('cbtbanksoal')}
          className="group relative overflow-hidden rounded-xl bg-gradient-to-br from-violet-500 to-purple-600 text-white p-3 sm:p-3.5 text-left shadow-sm transition-all hover:-translate-y-0.5 hover:shadow-md cursor-pointer cbt-fade-up cbt-stagger-2"
        >
          <span
            aria-hidden="true"
            className="absolute -right-6 -bottom-6 w-20 h-20 rounded-full bg-white/10 transition-transform group-hover:scale-125"
          />
          <div className="flex items-center justify-between text-violet-100 text-xs font-semibold">
            <span>Bank Soal &amp; Butir</span>
            <span className="w-8 h-8 rounded-lg bg-white/20 flex items-center justify-center">
              <FolderOpen className="w-4 h-4" />
            </span>
          </div>
          <div className="font-display text-2xl font-bold mt-1.5 tabular-nums">
            {db.cbt_bank_soal.length}
          </div>
          <div className="text-[11px] text-violet-100 mt-0.5 tabular-nums">
            {db.cbt_soal.length} Total Soal · {db.master_guru.length} Guru
          </div>
        </button>

        <button
          type="button"
          onClick={() => onNavigate('cbtjadwal')}
          className="group relative overflow-hidden rounded-xl bg-gradient-to-br from-emerald-500 to-teal-600 text-white p-3 sm:p-3.5 text-left shadow-sm transition-all hover:-translate-y-0.5 hover:shadow-md cursor-pointer cbt-fade-up cbt-stagger-3"
        >
          <span
            aria-hidden="true"
            className="absolute -right-6 -bottom-6 w-20 h-20 rounded-full bg-white/10 transition-transform group-hover:scale-125"
          />
          <div className="flex items-center justify-between text-emerald-100 text-xs font-semibold">
            <span>Jadwal &amp; Pelaksanaan</span>
            <span className="w-8 h-8 rounded-lg bg-white/20 flex items-center justify-center">
              <Calendar className="w-4 h-4" />
            </span>
          </div>
          <div className="font-display text-2xl font-bold mt-1.5 tabular-nums">
            {activeJadwal.length}
          </div>
          <div className="text-[11px] text-emerald-100 mt-0.5 tabular-nums">
            {siswaUjianCount} sedang ujian · {siswaSelesaiCount} selesai
          </div>
        </button>

        <div className="relative overflow-hidden rounded-xl bg-gradient-to-br from-amber-500 via-orange-500 to-rose-500 text-white p-3 sm:p-3.5 shadow-sm flex flex-col justify-between cbt-fade-up cbt-stagger-4">
          <span
            aria-hidden="true"
            className="absolute -right-6 -bottom-6 w-20 h-20 rounded-full bg-white/10"
          />
          <div className="relative flex items-center justify-between text-amber-50 text-xs font-semibold">
            <span>Token Ujian Aktif</span>
            <span className="w-8 h-8 rounded-lg bg-white/20 flex items-center justify-center">
              <KeyRound className="w-4 h-4" />
            </span>
          </div>
          <div className="relative flex items-center justify-between gap-2 my-1">
            <span className="font-mono text-2xl font-bold tracking-widest tabular-nums">
              {db.cbt_token.token}
            </span>
            <button
              type="button"
              disabled={refreshingToken}
              onClick={handleRegenerateToken}
              className="p-2 bg-white/20 hover:bg-white/30 rounded-lg transition-colors cursor-pointer disabled:opacity-60"
              title="Acak Token Baru"
            >
              <RefreshCw className={`w-4 h-4 ${refreshingToken ? 'animate-spin' : ''}`} />
            </button>
          </div>
          <div className="relative text-[11px] text-amber-50/90 tabular-nums">
            Diperbarui: {db.cbt_token.updated}
          </div>
        </div>
      </div>

      {/* Quick Actions Grid */}
      <section className="bg-white border border-slate-200 rounded-xl p-3 sm:p-3.5 shadow-xs cbt-fade-up cbt-stagger-2">
        <div className="flex items-center justify-between mb-3">
          <h2 className="font-display text-sm sm:text-base font-bold text-slate-900">Akses Cepat</h2>
          <span className="text-xs text-slate-500">{isAdmin ? 'Pintasan Administrator' : 'Pintasan Guru'}</span>
        </div>
        <div className="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-8 gap-2.5">
          {quickActions.map((act) => {
            const Icon = act.icon;
            return (
              <button
                key={act.route}
                type="button"
                onClick={() => onNavigate(act.route)}
                className="group p-2.5 rounded-xl border border-slate-200/80 hover:border-teal-300 bg-slate-50/60 hover:bg-white flex flex-col items-center gap-1.5 transition-all duration-200 hover:-translate-y-0.5 hover:shadow-sm cursor-pointer"
              >
                <span
                  className={`w-9 h-9 rounded-lg bg-gradient-to-br ${act.gradient} text-white flex items-center justify-center shadow-xs transition-transform duration-200 group-hover:scale-105`}
                >
                  <Icon className="w-4 h-4" />
                </span>
                <span className="text-[11px] font-semibold text-slate-700 group-hover:text-slate-900 text-center leading-tight">
                  {act.label}
                </span>
              </button>
            );
          })}
        </div>
      </section>

      {/* Main Content Grid: Jadwal Aktif + Sebaran Kelas & Progres */}
      <div className="grid grid-cols-1 lg:grid-cols-12 gap-3">
        <section className="lg:col-span-7 bg-white border border-slate-200 rounded-xl overflow-hidden shadow-xs cbt-fade-up cbt-stagger-3">
          <div className="h-1 w-full bg-gradient-to-r from-indigo-500 via-sky-500 to-teal-500" />
          <div className="p-3 sm:p-3.5">
            <div className="flex flex-wrap items-center justify-between gap-2.5 mb-3">
              <div className="flex items-center gap-3 min-w-0">
                <span className="w-10 h-10 rounded-xl bg-gradient-to-br from-sky-500 to-teal-600 text-white flex items-center justify-center shrink-0 shadow-sm">
                  <Calendar className="w-5 h-5" />
                </span>
                <div className="min-w-0">
                  <h2 className="font-display text-base font-bold text-slate-900">
                    Jadwal Ujian CBT Berlangsung
                  </h2>
                  <p className="text-xs text-slate-500 mt-0.5 tabular-nums">
                    {activeJadwal.length} jadwal aktif tersinkron · {db.cbt_sesi.length} sesi · {formatShortDateId(todayIso)}
                  </p>
                </div>
              </div>
              <div className="flex items-center gap-2 shrink-0">
                <button
                  type="button"
                  onClick={() => onNavigate('cbtjadwal')}
                  className="px-3 py-1.5 text-xs font-semibold text-teal-800 bg-teal-50 hover:bg-teal-100 border border-teal-200 rounded-lg whitespace-nowrap cursor-pointer"
                >
                  Kelola Jadwal
                </button>
                <button
                  type="button"
                  onClick={() => onNavigate('cbtstatus')}
                  className="px-3 py-1.5 text-xs font-semibold text-white bg-gradient-to-r from-teal-600 to-cyan-600 hover:from-teal-700 hover:to-cyan-700 rounded-lg shadow-sm whitespace-nowrap cursor-pointer"
                >
                  Monitor Status Siswa
                </button>
              </div>
            </div>

            {activeJadwal.length === 0 ? (
              <div className="py-10 text-center text-xs text-slate-500 bg-slate-50 rounded-xl border border-dashed border-slate-200">
                <Calendar className="w-8 h-8 mx-auto text-slate-300 mb-2" />
                Belum ada jadwal ujian aktif saat ini.
              </div>
            ) : (
              <div className="space-y-2.5">
                {activeJadwal.map((j, idx) => {
                  const bank = db.cbt_bank_soal.find((b) => b.id_bank === j.id_bank);
                  const mapel = db.master_mapel.find((m) => m.id_mapel === bank?.bank_mapel_id);
                  const jenis = db.cbt_jenis.find((jn) => jn.id_jenis === j.id_jenis);
                  const targetClasses = getMatchingBankClasses(bank, db.master_kelas);
                  const targetIds = new Set<number>();
                  for (const k of targetClasses) {
                    for (const sid of k.jumlah_siswa) targetIds.add(sid);
                  }
                  const targetTotal = targetIds.size > 0 ? targetIds.size : Math.max(totalPeserta, 1);
                  const durRows = db.cbt_durasi_siswa.filter((d) => d.id_jadwal === j.id_jadwal);
                  const runningNow = durRows.filter((d) => d.status === 1).length;
                  const doneNow = durRows.filter((d) => d.status === 2).length;
                  const runningPct = Math.min(100, Math.round((runningNow / targetTotal) * 100));
                  const donePct = Math.min(100, Math.round((doneNow / targetTotal) * 100));
                  const phase = getJadwalPhase(j, todayIso);
                  const barGrad = BAR_COLORS[idx % BAR_COLORS.length];

                  return (
                    <div
                      key={j.id_jadwal}
                      className="group relative overflow-hidden rounded-xl border border-slate-200/90 hover:border-teal-300 bg-gradient-to-r from-slate-50/75 via-white to-white hover:shadow-sm transition-all duration-200"
                    >
                      <div className={`h-1 w-full bg-gradient-to-r ${barGrad}`} />
                      <div className="p-3 space-y-2">
                        <div className="flex flex-wrap items-start justify-between gap-3">
                          <div className="flex items-start gap-3 min-w-0">
                            <span
                              className={`w-9 h-9 rounded-xl bg-gradient-to-br ${barGrad} text-white flex items-center justify-center shrink-0 shadow-xs`}
                            >
                              <CalendarCheck className="w-4 h-4" />
                            </span>
                            <div className="min-w-0">
                              <div className="flex flex-wrap items-center gap-x-2 gap-y-0.5 text-[11px] text-slate-500 tabular-nums">
                                <span className="font-mono font-bold text-slate-800">
                                  {bank?.bank_kode || '-'}
                                </span>
                                <span>·</span>
                                <span className="font-semibold text-teal-700">
                                  {jenis?.kode_jenis || '-'}
                                </span>
                                <span>·</span>
                                <span
                                  className={`font-semibold ${
                                    phase === 'berlangsung'
                                      ? 'text-emerald-700'
                                      : phase === 'akan_datang'
                                        ? 'text-sky-700'
                                        : 'text-amber-700'
                                  }`}
                                >
                                  {phase === 'berlangsung'
                                    ? 'Berlangsung'
                                    : phase === 'akan_datang'
                                      ? 'Akan Datang'
                                      : 'Berakhir'}
                                </span>
                              </div>
                              <div className="text-sm font-bold text-slate-900 truncate mt-0.5">
                                {mapel?.nama_mapel || bank?.bank_nama || '-'}
                              </div>
                              <div className="text-[11px] text-slate-500 truncate mt-0.5">
                                {targetClasses.map((k) => k.nama_kelas).join(', ') ||
                                  `Tingkat ${bank?.bank_level || '-'}`}
                              </div>
                            </div>
                          </div>

                          <div className="text-right shrink-0 tabular-nums">
                            <div className="font-mono text-xs font-bold text-teal-700">
                              {j.durasi_ujian} Menit
                            </div>
                            <div className="text-[11px] text-slate-500 mt-0.5">
                              {formatShortDateId(j.tgl_mulai)} s/d {formatShortDateId(j.tgl_selesai)}
                            </div>
                          </div>
                        </div>

                        <div className="space-y-1">
                          <div className="flex items-center justify-between text-[11px] text-slate-600 tabular-nums">
                            <span>
                              {runningNow} sedang ujian · {doneNow} selesai dari {targetTotal} siswa
                            </span>
                            <span className="font-mono font-bold text-slate-800">
                              {Math.min(100, runningPct + donePct)}%
                            </span>
                          </div>
                          <div className="h-1.5 w-full rounded-full bg-slate-100 overflow-hidden flex">
                            {donePct > 0 && (
                              <div
                                style={{ width: `${donePct}%` }}
                                className="h-full bg-gradient-to-r from-emerald-500 to-teal-500 cbt-bar-grow"
                              />
                            )}
                            {runningPct > 0 && (
                              <div
                                style={{ width: `${runningPct}%` }}
                                className="h-full bg-gradient-to-r from-amber-400 to-orange-500 cbt-bar-grow"
                              />
                            )}
                          </div>
                        </div>
                      </div>
                    </div>
                  );
                })}
              </div>
            )}
          </div>
        </section>

        {/* Scheduled Exam Participant Distribution */}
        <section className="lg:col-span-5 bg-white border border-slate-200 rounded-xl overflow-hidden shadow-xs flex flex-col cbt-fade-up cbt-stagger-4">
          <div className="h-1 w-full bg-gradient-to-r from-emerald-500 via-teal-500 to-cyan-500 shrink-0" />
          <div className="p-3 sm:p-3.5 flex flex-col flex-1 min-h-0 gap-3">
            <div className="flex items-start justify-between gap-2 shrink-0">
              <div className="flex items-center gap-2.5 min-w-0">
                <span className="w-9 h-9 rounded-xl bg-gradient-to-br from-emerald-500 to-teal-600 text-white flex items-center justify-center shrink-0 shadow-xs">
                  <Users className="w-4 h-4" />
                </span>
                <div className="min-w-0">
                  <h2 className="font-display text-sm sm:text-base font-bold text-slate-900 leading-tight truncate">
                    Sebaran Peserta &amp; Progres
                  </h2>
                  <p className="text-[11px] text-slate-500 mt-0.5 tabular-nums">
                    {activeSelectedJadwal
                      ? `${activeSelectedJadwal.totalSiswa} siswa · ${activeSelectedJadwal.classRows.length} kelas terjadwal`
                      : `${scheduledExamStats.length} ujian terjadwal · ${totalScheduledUnique} peserta`}
                  </p>
                </div>
              </div>
              <Clock className="w-4 h-4 text-teal-600 shrink-0 mt-1" />
            </div>

            {scheduledExamStats.length > 0 && (
              <div className="shrink-0">
                <select
                  value={activeSelectedJadwal ? String(activeSelectedJadwal.idJadwal) : 'ALL'}
                  onChange={(e) => setSelectedJadwalId(e.target.value)}
                  className="w-full px-2.5 py-1.5 text-xs font-medium text-slate-700 bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-teal-500/25 focus:border-teal-500 cursor-pointer"
                >
                  <option value="ALL">Semua Ujian Terjadwal ({scheduledExamStats.length})</option>
                  {scheduledExamStats.map((ex) => (
                    <option key={ex.idJadwal} value={String(ex.idJadwal)}>
                      {ex.namaMapel} ({ex.kodeJenis}) — {ex.totalSiswa} siswa
                    </option>
                  ))}
                </select>
              </div>
            )}

            <div className="max-h-[320px] overflow-y-auto pr-1 space-y-2.5 flex-1">
              {scheduledExamStats.length === 0 ? (
                <div className="py-8 px-3 text-center text-xs text-slate-500 bg-slate-50 rounded-xl border border-dashed border-slate-200 space-y-2">
                  <Calendar className="w-6 h-6 mx-auto text-slate-300" />
                  <p className="font-medium text-slate-600">Belum ada ujian yang dijadwalkan.</p>
                  <button
                    type="button"
                    onClick={() => onNavigate('cbtjadwal')}
                    className="px-3 py-1.5 text-[11px] font-semibold text-teal-800 bg-teal-50 hover:bg-teal-100 border border-teal-200 rounded-lg cursor-pointer"
                  >
                    Kelola Jadwal Ujian
                  </button>
                </div>
              ) : activeSelectedJadwal ? (
                (() => {
                  const maxClassInExam = Math.max(
                    ...activeSelectedJadwal.classRows.map((c) => c.jumlahSiswa),
                    1
                  );
                  return (
                    <>
                      <div className="rounded-lg bg-slate-50 border border-slate-200/80 p-2.5 space-y-1.5">
                        <div className="flex items-start justify-between gap-2">
                          <div className="min-w-0">
                            <div className="text-xs font-bold text-slate-900 truncate">
                              {activeSelectedJadwal.namaMapel}
                            </div>
                            <div className="text-[11px] text-slate-500 tabular-nums mt-0.5">
                              {activeSelectedJadwal.kodeJenis} · {formatShortDateId(activeSelectedJadwal.tglMulai)} s/d {formatShortDateId(activeSelectedJadwal.tglSelesai)}
                            </div>
                          </div>
                          <span className="font-mono text-xs font-bold text-teal-700 tabular-nums shrink-0">
                            {activeSelectedJadwal.totalSiswa} siswa
                          </span>
                        </div>
                        <div className="text-[11px] text-slate-600 tabular-nums">
                          {activeSelectedJadwal.selesai} selesai · {activeSelectedJadwal.berjalan} berjalan · {activeSelectedJadwal.belum} belum
                        </div>
                      </div>

                      {activeSelectedJadwal.classRows.length === 0 ? (
                        <div className="py-5 px-3 text-center text-xs text-slate-500 bg-slate-50 rounded-lg border border-dashed border-slate-200">
                          Belum ada kelas yang dialokasikan pada ujian ini.
                        </div>
                      ) : (
                        activeSelectedJadwal.classRows.map((c, idx) => {
                          const widthPct =
                            c.jumlahSiswa > 0 ? Math.max(8, Math.round((c.jumlahSiswa / maxClassInExam) * 100)) : 0;
                          const grad = BAR_COLORS[idx % BAR_COLORS.length];
                          return (
                            <div key={c.idKelas} className="space-y-1">
                              <div className="flex items-center justify-between text-xs gap-2">
                                <span className="font-semibold text-slate-800 truncate">{c.namaKelas}</span>
                                <span className="font-mono font-bold text-slate-700 tabular-nums shrink-0">
                                  {c.jumlahSiswa} siswa
                                </span>
                              </div>
                              <div className="h-2 w-full rounded-full bg-slate-100 overflow-hidden">
                                {widthPct > 0 && (
                                  <div
                                    className={`h-full rounded-full bg-gradient-to-r ${grad} cbt-bar-grow`}
                                    style={{ width: `${widthPct}%` }}
                                  />
                                )}
                              </div>
                              <div className="text-[11px] text-slate-500 tabular-nums">
                                {c.selesai} selesai · {c.berjalan} berjalan · {Math.max(0, c.jumlahSiswa - c.selesai - c.berjalan)} belum
                              </div>
                            </div>
                          );
                        })
                      )}
                    </>
                  );
                })()
              ) : (
                scheduledExamStats.map((ex, idx) => {
                  const denom = Math.max(ex.totalSiswa, 1);
                  const donePct = ex.totalSiswa > 0 ? Math.min(100, Math.round((ex.selesai / denom) * 100)) : 0;
                  const runPct = ex.totalSiswa > 0 ? Math.min(100 - donePct, Math.round((ex.berjalan / denom) * 100)) : 0;
                  const accent = BAR_COLORS[idx % BAR_COLORS.length];
                  return (
                    <button
                      key={ex.idJadwal}
                      type="button"
                      onClick={() => setSelectedJadwalId(String(ex.idJadwal))}
                      className="w-full text-left rounded-lg border border-slate-200/90 hover:border-teal-300 bg-slate-50/50 hover:bg-white p-2.5 space-y-1.5 transition-colors cursor-pointer"
                    >
                      <div className="flex items-start justify-between gap-2">
                        <div className="min-w-0">
                          <div className="flex items-center gap-1.5 text-[11px] text-slate-500 tabular-nums">
                            <span className="font-bold text-teal-700">{ex.kodeJenis}</span>
                            <span>·</span>
                            <span className={ex.status === 1 ? 'text-emerald-700 font-semibold' : 'text-slate-500'}>
                              {ex.status === 1 ? 'Aktif' : 'Nonaktif'}
                            </span>
                          </div>
                          <div className="text-xs font-bold text-slate-900 truncate mt-0.5">
                            {ex.namaMapel}
                          </div>
                        </div>
                        <span className="font-mono text-xs font-bold text-slate-800 tabular-nums shrink-0">
                          {ex.totalSiswa} siswa
                        </span>
                      </div>

                      <div className="text-[11px] text-slate-500 truncate tabular-nums">
                        {ex.classRows.length > 0
                          ? ex.classRows.map((c) => `${c.namaKelas}: ${c.jumlahSiswa}`).join(' · ')
                          : 'Belum ada kelas target'}
                      </div>

                      <div className="h-1.5 w-full rounded-full bg-slate-200/70 overflow-hidden flex">
                        {donePct > 0 && (
                          <div
                            className={`h-full bg-gradient-to-r ${accent} cbt-bar-grow`}
                            style={{ width: `${donePct}%` }}
                          />
                        )}
                        {runPct > 0 && (
                          <div
                            className="h-full bg-gradient-to-r from-amber-400 to-orange-500 cbt-bar-grow"
                            style={{ width: `${runPct}%` }}
                          />
                        )}
                      </div>

                      <div className="flex items-center justify-between text-[11px] text-slate-500 tabular-nums">
                        <span>
                          {ex.selesai} selesai · {ex.berjalan} berjalan · {ex.belum} belum
                        </span>
                        <span className="font-mono shrink-0 ml-2">
                          {formatShortDateId(ex.tglMulai)}
                        </span>
                      </div>
                    </button>
                  );
                })
              )}
            </div>
          </div>
        </section>
      </div>

      {/* Pengumuman Terbaru */}
      <section className="bg-white border border-slate-200 rounded-xl p-3 sm:p-3.5 shadow-xs cbt-fade-up cbt-stagger-3">
        <div className="flex items-center justify-between mb-3">
          <h2 className="font-display text-sm sm:text-base font-bold text-slate-900 flex items-center gap-2">
            <Megaphone className="w-4 h-4 text-amber-500" />
            Pengumuman Terbaru
          </h2>
          <button
            type="button"
            onClick={() => onNavigate('pengumuman')}
            className="text-xs font-semibold text-teal-700 hover:underline cursor-pointer"
          >
            Kelola Pengumuman
          </button>
        </div>
        <div className="grid grid-cols-1 md:grid-cols-2 gap-3">
          {(() => {
            const visiblePosts = db.post
              .filter((p) => {
                if (isAdmin) return true;
                const k = String(p.kepada || '').trim().toLowerCase();
                return k === '' || k === 'all' || k === 'semua' || k.includes('guru');
              })
              .slice(0, 4);
            if (visiblePosts.length === 0) {
              return <p className="text-xs text-slate-500 py-6 text-center md:col-span-2">Belum ada pengumuman.</p>;
            }
            return visiblePosts.map((p, idx) => {
              const author = db.users_profile.find((u) => u.id_user === p.dari);
              const accent = BAR_COLORS[idx % BAR_COLORS.length];
              const k = String(p.kepada || '').trim().toLowerCase();
              const targetLabel = k.includes('guru')
                ? 'Khusus Guru'
                : k.includes('siswa') || k.includes('peserta')
                ? 'Khusus Siswa'
                : 'Semua Pengguna';
              return (
                <div
                  key={p.id_post}
                  className="bg-gradient-to-b from-slate-50/70 to-white border border-slate-200/90 rounded-xl overflow-hidden hover:border-teal-300 transition-colors"
                >
                  <div className={`h-1 w-full bg-gradient-to-r ${accent}`} />
                  <div className="p-3.5">
                    <div className="flex items-center justify-between gap-2 text-xs text-slate-500 mb-1">
                      <span className="font-bold text-slate-800 truncate">
                        {author?.nama_lengkap || 'Admin'} · <span className="font-medium text-teal-700">{targetLabel}</span>
                      </span>
                      <span className="tabular-nums shrink-0">{p.tanggal}</span>
                    </div>
                    <p className="text-xs text-slate-700 leading-relaxed">{p.text}</p>
                  </div>
                </div>
              );
            });
          })()}
        </div>
      </section>
    </div>
  );
};
