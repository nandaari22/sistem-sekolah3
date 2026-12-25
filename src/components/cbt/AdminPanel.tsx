import React, { useEffect, useRef, useState } from 'react';
import {
  Home,
  Building2,
  Settings,
  Briefcase,
  Printer,
  Edit,
  Users,
  RefreshCw,
  BarChart3,
  Trash2,
  KeyRound,
  CheckCircle2,
  Search,
  Plus,
  ArrowRight,
  Clock,
  AlertTriangle,
  Loader2,
  ChevronDown,
  Check,
  X,
  Wand2,
  Copy,
  Activity,
  BookOpen,
  Award,
  CalendarDays,
} from 'lucide-react';
import { apiFetch } from './api.ts';
import { AdminBankSoal } from './AdminBankSoal.tsx';
import { AdminPrintAndAnalisa } from './AdminPrintAndAnalisa.tsx';
import { ConfirmDeleteModal } from '../ConfirmDeleteModal.tsx';
import type {
  CbtAdmin,
  CbtKelas,
  CbtMapel,
  CbtNilai,
  CbtPaketSoal,
  CbtSetId,
  CbtSiswa,
  CbtSiswaUjian,
  CbtTes,
  CbtTugas,
  CbtUjian,
  CbtUploadFile,
} from './types.ts';
import type { StsReportSettings } from '../../types.ts';

export type AdminTab =
  | 'dashboard'
  | 'upl_kelas'
  | 'upl_mapel'
  | 'upl_siswa'
  | 'daftar_soal'
  | 'upl_filesoal'
  | 'cetak_kartu'
  | 'cetak_absen'
  | 'berita_acara'
  | 'hasil_peserta'
  | 'daftar_tesbaru'
  | 'daftar_peserta'
  | 'analisa';

interface Props {
  school: CbtAdmin | null;
  stsSettings?: StsReportSettings;
  loginLogoUrl?: string;
  activeAcademicYear?: string;
  initialUser?: { Username: string; Nama: string; role: string } | null;
  activeTab?: AdminTab;
  onTabChange?: (tab: AdminTab) => void;
  hideSidebar?: boolean;
  onBackPortal?: () => void;
  onDataChanged: () => void;
}

const TAB_LABELS: Record<AdminTab, string> = {
  dashboard: 'Dashboard',
  upl_kelas: 'Daftar Kelas CBT',
  upl_mapel: 'Mata Pelajaran CBT',
  upl_siswa: 'Daftar Siswa CBT',
  daftar_soal: 'Bank Soal',
  upl_filesoal: 'File Pendukung Soal',
  cetak_kartu: 'Cetak Kartu Ujian',
  cetak_absen: 'Cetak Daftar Hadir',
  berita_acara: 'Berita Acara Ujian',
  hasil_peserta: 'Hasil Peserta & Daftar Nilai',
  daftar_tesbaru: 'Setting & Jadwal Tes',
  daftar_peserta: 'Status Peserta & Reset Login',
  analisa: 'Analisa Butir Soal',
};

const TAB_DESCRIPTIONS: Record<AdminTab, string> = {
  dashboard: '',
  upl_kelas: 'Daftar rombongan belajar yang tersinkronisasi dari data kelas aplikasi utama.',
  upl_mapel: 'Daftar mata pelajaran beserta bobot penilaian dan standar KKM untuk CBT.',
  upl_siswa: 'Data peserta ujian yang tersinkronisasi langsung dengan data siswa aktif.',
  daftar_soal: '',
  upl_filesoal: 'Daftar referensi media pendukung seperti gambar, audio, dan video soal.',
  cetak_kartu: 'Pratinjau dan cetak kartu login peserta ujian per kelas atau seluruh siswa.',
  cetak_absen: 'Format daftar hadir peserta ujian siap cetak dengan ruang tanda tangan.',
  berita_acara: 'Dokumen berita acara pelaksanaan ujian untuk kebutuhan administrasi ruang.',
  hasil_peserta: 'Rekap hasil pengerjaan peserta, ekspor data, dan pemeriksaan jawaban esai.',
  daftar_tesbaru: 'Atur jadwal pelaksanaan tes, kelas sasaran, durasi, serta token ujian.',
  daftar_peserta: 'Pantau progres peserta yang sedang mengerjakan dan lakukan reset bila diperlukan.',
  analisa: 'Evaluasi tingkat kesukaran dan sebaran jawaban tiap butir soal.',
};

const inputCls =
  'w-full bg-slate-50/70 focus:bg-white border border-slate-200 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100 rounded-xl px-3 py-2 text-sm text-slate-800 placeholder:text-slate-400 outline-none transition-all';

const labelCls = 'block text-xs font-medium text-slate-600 mb-1.5';

const primaryBtnCls =
  'inline-flex items-center justify-center gap-1.5 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold px-4 py-2 rounded-xl transition-colors whitespace-nowrap shrink-0 cursor-pointer disabled:opacity-60';

function isValidStudentParticipant(nomerUjian: string, nama: string) {
  const n = String(nomerUjian || '').trim().toLowerCase();
  const name = String(nama || '').trim().toLowerCase();
  if (!n || n === 'admin' || name === 'admin') return false;
  if (/^u01[35]$/.test(n) || /^u01[35]$/.test(name)) return false;
  return true;
}

export const AdminPanel: React.FC<Props> = ({
  school,
  stsSettings,
  loginLogoUrl,
  activeAcademicYear,
  initialUser,
  activeTab,
  onTabChange,
  hideSidebar = false,
  onBackPortal,
  onDataChanged,
}) => {
  const adminUser = initialUser || { Username: 'admin', Nama: 'Administrator', role: 'admin' };

  const [internalTab, setInternalTab] = useState<AdminTab>(activeTab || 'dashboard');
  const tab = activeTab ?? internalTab;
  const setTab = (next: AdminTab) => {
    setInternalTab(next);
    if (onTabChange) {
      onTabChange(next);
    }
  };
  useEffect(() => {
    if (activeTab) {
      setInternalTab(activeTab);
    }
  }, [activeTab]);
  const [toast, setToast] = useState('');

  // Data states
  const [setids, setSetids] = useState<CbtSetId[]>([]);
  const [kelas, setKelas] = useState<CbtKelas[]>([]);
  const [mapel, setMapel] = useState<CbtMapel[]>([]);
  const [siswa, setSiswa] = useState<CbtSiswa[]>([]);
  const [paketsoal, setPaketsoal] = useState<CbtPaketSoal[]>([]);
  const [tugas, setTugas] = useState<CbtTugas[]>([]);
  const [ujian, setUjian] = useState<CbtUjian[]>([]);
  const [tesTypes, setTesTypes] = useState<CbtTes[]>([]);
  const [peserta, setPeserta] = useState<(CbtSiswaUjian & { XNamaSiswa?: string; XRuang?: string; terjawab?: number })[]>([]);
  const [nilai, setNilai] = useState<(CbtNilai & { XNamaSiswa?: string; XNamaMapel?: string; XKKM?: number })[]>([]);
  const [files, setFiles] = useState<CbtUploadFile[]>([]);
  const [syncing, setSyncing] = useState(false);
  const [loading, setLoading] = useState(true);
  const [hasLoaded, setHasLoaded] = useState(false);
  const [loadError, setLoadError] = useState('');
  const [deleteConfirm, setDeleteConfirm] = useState<{
    title: string;
    itemName: string;
    message: string;
    warningText?: string;
    confirmLabel?: string;
    onConfirm: () => Promise<void>;
  } | null>(null);
  const [deletingAction, setDeletingAction] = useState(false);

  // Inline create forms
  const [newMapel, setNewMapel] = useState({
    XKodeMapel: '',
    XNamaMapel: '',
    XPersenUH: 70,
    XPersenUTS: 10,
    XPersenUAS: 20,
    XKKM: 75,
    XMapelAgama: 'N',
  });
  const getLocalTodayIso = () => {
    const d = new Date();
    return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
  };
  const toTimeInputVal = (raw?: string | null, fallback = '07:00') => {
    const m = String(raw || '').trim().match(/^(\d{1,2}):(\d{2})/);
    if (!m) return fallback;
    return `${String(Math.min(23, Math.max(0, Number(m[1])))).padStart(2, '0')}:${String(Math.min(59, Math.max(0, Number(m[2])))).padStart(2, '0')}`;
  };
  const toTimeHmsVal = (raw?: string | null, fallback = '07:00:00') => {
    const m = String(raw || '').trim().match(/^(\d{1,2}):(\d{2})(?::(\d{2}))?$/);
    if (!m) return fallback;
    return `${String(Math.min(23, Math.max(0, Number(m[1])))).padStart(2, '0')}:${String(Math.min(59, Math.max(0, Number(m[2])))).padStart(2, '0')}:${String(Math.min(59, Math.max(0, Number(m[3] || 0)))).padStart(2, '0')}`;
  };
  const formatDateId = (iso?: string | null) => {
    const m = String(iso || '').trim().match(/^(\d{4})-(\d{2})-(\d{2})$/);
    return m ? `${m[3]}/${m[2]}/${m[1]}` : String(iso || '-');
  };
  const getUjianScheduleBadge = (u: CbtUjian): { label: string; cls: string; state: 'open' | 'upcoming' | 'ended' | 'inactive' } => {
    if (u.XStatusUjian !== '1') {
      return { label: 'Selesai / Nonaktif', cls: 'text-slate-500', state: 'inactive' };
    }
    const now = new Date();
    const nowKey = `${getLocalTodayIso()} ${String(now.getHours()).padStart(2, '0')}:${String(now.getMinutes()).padStart(2, '0')}:${String(now.getSeconds()).padStart(2, '0')}`;
    const startDate = u.XTglUjian || getLocalTodayIso();
    const startTime = toTimeHmsVal(u.XJamUjian, '00:00:00');
    const endDate = (u.XTglSelesai || '').trim() || startDate;
    const endTime = toTimeHmsVal(u.XBatasMasuk, '23:59:00');
    if (nowKey < `${startDate} ${startTime}`) {
      return { label: 'Aktif · Belum Mulai', cls: 'text-amber-700', state: 'upcoming' };
    }
    if (nowKey > `${endDate} ${endTime}`) {
      return { label: 'Aktif · Jadwal Berakhir', cls: 'text-rose-600', state: 'ended' };
    }
    return { label: 'Aktif · Dibuka', cls: 'text-emerald-700', state: 'open' };
  };

  const [newUjian, setNewUjian] = useState(() => {
    const todayIso = getLocalTodayIso();
    return {
      XKodeUjian: 'UH',
      XKodeSoal: '',
      XKodeKelas: '',
      XTglUjian: todayIso,
      XJamUjian: '07:00',
      XTglSelesai: todayIso,
      XBatasMasuk: '23:59',
      XLamaUjian: '01:00:00',
      XSesi: 1,
      XAcakSoal: 'Y',
    };
  });
  const [ujianTingkat, setUjianTingkat] = useState('');
  const [selectedUjianKelas, setSelectedUjianKelas] = useState<string[]>([]);
  const [kelasPickerOpen, setKelasPickerOpen] = useState(false);
  const [kelasPickerError, setKelasPickerError] = useState('');
  const [ujianScheduleError, setUjianScheduleError] = useState('');
  const [editUjianModal, setEditUjianModal] = useState<{
    Urut: number;
    XKodeSoal: string;
    XKodeUjian: string;
    XTglUjian: string;
    XJamUjian: string;
    XTglSelesai: string;
    XBatasMasuk: string;
    XLamaUjian: string;
    XSesi: number;
    tingkat: string;
    kelasCodes: string[];
  } | null>(null);
  const [editUjianError, setEditUjianError] = useState('');
  const [editUjianSaving, setEditUjianSaving] = useState(false);
  const kelasPickerRef = useRef<HTMLDivElement | null>(null);
  const [siswaSearch, setSiswaSearch] = useState('');
  const [genNomerOpen, setGenNomerOpen] = useState(false);
  const [genNomerLoading, setGenNomerLoading] = useState(false);
  const [genNomerForm, setGenNomerForm] = useState({
    targetKelas: 'ALL',
    prefix: 'U-26-',
    mode: 'global' as 'global' | 'per_kelas',
    startNumber: 1,
    digits: 3,
    sortBy: 'kelas_nama' as 'kelas_nama' | 'nama' | 'nis',
  });
  const [pesertaTingkat, setPesertaTingkat] = useState('');
  const [pesertaKelas, setPesertaKelas] = useState('');
  const [pesertaStatusFilter, setPesertaStatusFilter] = useState<'ALL' | 'Mengerjakan' | 'Selesai' | 'Belum Ujian'>('ALL');
  const [pesertaSearch, setPesertaSearch] = useState('');
  const [copiedToken, setCopiedToken] = useState('');
  const [ujianStatusFilter, setUjianStatusFilter] = useState<'ALL' | 'open' | 'upcoming' | 'ended' | 'inactive' | 'closed'>('ALL');
  const [ujianSearch, setUjianSearch] = useState('');

  useEffect(() => {
    if (!kelasPickerOpen) return;
    const handleOutside = (e: MouseEvent) => {
      if (kelasPickerRef.current && !kelasPickerRef.current.contains(e.target as Node)) {
        setKelasPickerOpen(false);
      }
    };
    document.addEventListener('mousedown', handleOutside);
    return () => document.removeEventListener('mousedown', handleOutside);
  }, [kelasPickerOpen]);

  const parseTargetKelasList = (raw?: string | null): string[] => {
    const s = String(raw || '').trim();
    if (!s) return [];
    const upper = s.toUpperCase();
    if (upper === 'ALL' || upper === 'SEMUA') return ['ALL'];
    const seen = new Set<string>();
    const out: string[] = [];
    for (const part of s.split(/[,;]+/)) {
      const t = part.trim();
      if (!t) continue;
      const k = t.toUpperCase();
      if (!seen.has(k)) {
        seen.add(k);
        out.push(t);
      }
    }
    return out;
  };

  const getKelasDisplayName = (kode: string): string => {
    if (kode.toUpperCase() === 'ALL' || kode.toUpperCase() === 'SEMUA') return 'Semua Kelas';
    const found = kelas.find((k) => k.XKodeKelas === kode);
    return found?.XNamaKelas || kode;
  };

  const formatTargetKelasText = (raw?: string | null): string => {
    const list = parseTargetKelasList(raw);
    if (list.length === 0) return '-';
    if (list.includes('ALL')) return 'Semua Kelas';
    return list.map((code) => getKelasDisplayName(code)).join(', ');
  };

  const flash = (msg: string) => {
    setToast(msg);
    setTimeout(() => setToast(''), 3000);
  };

  const loadAll = async (notifyParent: boolean | unknown = false) => {
    const shouldNotify = notifyParent === true;
    setLoadError('');
    if (!hasLoaded) {
      setLoading(true);
    }
    try {
      const [boot, st, k, m, sw, pk, tg, uj, ps, nl, fl] = await Promise.all([
        apiFetch<any>('/api/bootstrap'),
        apiFetch<CbtSetId[]>('/api/setid'),
        apiFetch<CbtKelas[]>('/api/kelas'),
        apiFetch<CbtMapel[]>('/api/mapel'),
        apiFetch<CbtSiswa[]>('/api/siswa'),
        apiFetch<CbtPaketSoal[]>('/api/paketsoal'),
        apiFetch<CbtTugas[]>('/api/tugas'),
        apiFetch<CbtUjian[]>('/api/ujian'),
        apiFetch<any[]>('/api/peserta'),
        apiFetch<any[]>('/api/nilai'),
        apiFetch<CbtUploadFile[]>('/api/files'),
      ]);
      setTesTypes(boot.tesTypes || []);
      setSetids(st);
      setKelas(k);
      setMapel(m);
      setSiswa(sw);
      setPaketsoal(pk);
      setTugas(tg);
      setUjian(uj);
      setPeserta(ps);
      setNilai(nl);
      setFiles(fl);
      if (pk.length > 0 && !newUjian.XKodeSoal) {
        setNewUjian((prev) => ({ ...prev, XKodeSoal: pk[0].XKodeSoal }));
      }
      setHasLoaded(true);
      if (shouldNotify) {
        onDataChanged();
      }
    } catch (err: any) {
      setLoadError(err?.message || 'Gagal memuat data Ujian CBT. Silakan coba lagi.');
    } finally {
      setLoading(false);
    }
  };

  const handleSyncMaster = async () => {
    setSyncing(true);
    try {
      const res = await apiFetch<{ counts?: { kelas: number; mapel: number; siswa: number } }>('/api/sync-master', {
        method: 'POST',
      });
      await loadAll(true);
      flash(
        `Data tersinkron (${res.counts?.kelas ?? 0} kelas, ${res.counts?.mapel ?? 0} mapel, ${res.counts?.siswa ?? 0} siswa).`
      );
    } catch (err: any) {
      flash(err?.message || 'Gagal menyinkronkan data.');
    } finally {
      setSyncing(false);
    }
  };

  const handleClearPeserta = async () => {
    try {
      await apiFetch('/api/peserta/clear', { method: 'POST' });
      await loadAll(true);
      flash('Seluruh sesi peserta aktif berhasil dikosongkan.');
    } catch {
      flash('Gagal mengosongkan sesi peserta.');
    }
  };

  const handleCopyToken = async (token: string) => {
    const clean = String(token || '').trim();
    if (!clean) return;
    try {
      if (navigator.clipboard && typeof navigator.clipboard.writeText === 'function') {
        await navigator.clipboard.writeText(clean);
      } else {
        throw new Error('Clipboard unavailable');
      }
    } catch {
      const ta = document.createElement('textarea');
      ta.value = clean;
      ta.setAttribute('readonly', '');
      ta.style.position = 'fixed';
      ta.style.opacity = '0';
      document.body.appendChild(ta);
      ta.select();
      try {
        document.execCommand('copy');
      } finally {
        ta.remove();
      }
    }
    setCopiedToken(clean);
    flash(`Token ${clean} berhasil disalin.`);
    setTimeout(() => {
      setCopiedToken((prev) => (prev === clean ? '' : prev));
    }, 1800);
  };

  useEffect(() => {
    void loadAll(false);
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [adminUser.Username]);

  const menuGroups: { label: string; icon: React.ReactNode; items: { id: AdminTab; label: string }[] }[] = [
    {
      label: 'Sistem',
      icon: <Settings className="w-4 h-4" />,
      items: [
        { id: 'upl_kelas', label: 'Daftar Kelas CBT' },
        { id: 'upl_mapel', label: 'Mata Pelajaran CBT' },
        { id: 'upl_siswa', label: 'Daftar Siswa CBT' },
      ],
    },
    {
      label: 'Bank Soal',
      icon: <Briefcase className="w-4 h-4" />,
      items: [
        { id: 'daftar_soal', label: 'Bank Soal' },
        { id: 'upl_filesoal', label: 'File Pendukung Soal' },
      ],
    },
    {
      label: 'Cetak',
      icon: <Printer className="w-4 h-4" />,
      items: [
        { id: 'cetak_kartu', label: 'Kartu Ujian' },
        { id: 'cetak_absen', label: 'Daftar Hadir' },
        { id: 'berita_acara', label: 'Berita Acara' },
        { id: 'hasil_peserta', label: 'Daftar Nilai' },
      ],
    },
    {
      label: 'Status Tes',
      icon: <Edit className="w-4 h-4" />,
      items: [
        { id: 'daftar_tesbaru', label: 'Setting Ujian & Token' },
        { id: 'daftar_peserta', label: 'Status & Reset Peserta' },
      ],
    },
  ];

  const filteredSiswaList = siswa.filter(
    (s) =>
      s.XNamaSiswa.toLowerCase().includes(siswaSearch.toLowerCase()) ||
      s.XNomerUjian.toLowerCase().includes(siswaSearch.toLowerCase()) ||
      s.XKodeKelas.toLowerCase().includes(siswaSearch.toLowerCase())
  );

  const getClassTingkat = (k: Pick<CbtKelas, 'XKodeLevel' | 'XKodeKelas' | 'XNamaKelas'>) => {
    const raw = String(k.XKodeLevel || '').trim();
    if (raw && raw.toUpperCase() !== 'ALL') return raw;
    const name = String(k.XNamaKelas || k.XKodeKelas || '').trim();
    const match = name.match(/^(Kelas\s*)?(\d+|VII|VIII|IX|X|XI|XII)\b/i);
    if (match) return match[2].toUpperCase();
    return name || 'Umum';
  };

  const pesertaTingkatList = Array.from(new Set(kelas.map(getClassTingkat))).sort((a, b) =>
    a.localeCompare(b, 'id', { numeric: true })
  );
  const activePesertaTingkat = pesertaTingkatList.includes(pesertaTingkat)
    ? pesertaTingkat
    : pesertaTingkatList[0] || '';
  const pesertaKelasOptions = kelas.filter((k) => getClassTingkat(k) === activePesertaTingkat);
  const activePesertaKelas = pesertaKelasOptions.some((k) => k.XKodeKelas === pesertaKelas)
    ? pesertaKelas
    : pesertaKelasOptions[0]?.XKodeKelas || '';
  const filteredPeserta = peserta.filter((p) =>
    activePesertaKelas ? p.XKodeKelas === activePesertaKelas : false
  );

  const activeUjianTingkat = pesertaTingkatList.includes(ujianTingkat)
    ? ujianTingkat
    : pesertaTingkatList[0] || '';
  const ujianKelasOptions = kelas.filter((k) => getClassTingkat(k) === activeUjianTingkat);
  const validSelectedUjianKelas = selectedUjianKelas.filter((code) =>
    ujianKelasOptions.some((k) => k.XKodeKelas === code)
  );

  const activeYear = activeAcademicYear || setids.find((s) => s.XStatus === '1')?.XKodeAY || '2026/2027';
  const activeExams = ujian.filter((u) => u.XStatusUjian === '1');

  const renderSyncBar = (sourceLabel: string) => (
    <div className="bg-sky-50/80 px-4 py-3 rounded-xl flex flex-wrap items-center justify-between gap-3">
      <p className="text-sm text-sky-900">
        Tersinkronisasi otomatis dengan menu <strong className="font-semibold">{sourceLabel}</strong> aplikasi saat ini.
      </p>
      <button
        type="button"
        onClick={handleSyncMaster}
        disabled={syncing}
        className="inline-flex items-center gap-1.5 bg-white hover:bg-sky-100/70 text-sky-700 font-semibold text-xs px-3.5 py-2 rounded-lg shadow-xs transition-colors whitespace-nowrap shrink-0 cursor-pointer disabled:opacity-60"
      >
        <RefreshCw className={`w-3.5 h-3.5 ${syncing ? 'animate-spin' : ''}`} />
        {syncing ? 'Menyinkronkan...' : 'Sinkronkan Sekarang'}
      </button>
    </div>
  );

  const ujianStats = ujian.reduce(
    (acc, u) => {
      const st = getUjianScheduleBadge(u).state;
      acc.total += 1;
      if (st === 'open') acc.open += 1;
      else if (st === 'upcoming') acc.upcoming += 1;
      else if (st === 'ended') acc.ended += 1;
      else acc.inactive += 1;
      return acc;
    },
    { total: 0, open: 0, upcoming: 0, ended: 0, inactive: 0 }
  );
  const ujianClosedCount = ujianStats.ended + ujianStats.inactive;
  const filteredUjianList = ujian.filter((u) => {
    const st = getUjianScheduleBadge(u).state;
    const matchStatus =
      ujianStatusFilter === 'ALL'
        ? true
        : ujianStatusFilter === 'closed'
        ? st === 'ended' || st === 'inactive'
        : st === ujianStatusFilter;
    if (!matchStatus) return false;
    const q = ujianSearch.trim().toLowerCase();
    if (!q) return true;
    const mapelName = mapel.find((m) => m.XKodeMapel === u.XKodeMapel)?.XNamaMapel || u.XKodeMapel || '';
    const kelasTxt = formatTargetKelasText(u.XKodeKelas);
    return (
      String(u.XKodeUjian || '').toLowerCase().includes(q) ||
      String(u.XKodeSoal || '').toLowerCase().includes(q) ||
      mapelName.toLowerCase().includes(q) ||
      String(u.XTokenUjian || '').toLowerCase().includes(q) ||
      kelasTxt.toLowerCase().includes(q)
    );
  });

  const pesertaClassRows = siswa
    .filter((s) => isValidStudentParticipant(s.XNomerUjian, s.XNamaSiswa))
    .filter((s) => (activePesertaKelas ? s.XKodeKelas === activePesertaKelas : true))
    .map((s) => {
      const attempt = peserta.find((p) => p.XNomerUjian === s.XNomerUjian);
      const answered = attempt ? Number(attempt.terjawab ?? 0) : 0;
      const totalQ = attempt ? Number(attempt.XJumSoal ?? 0) : 0;
      const pct = totalQ > 0 ? Math.min(100, Math.round((answered / totalQ) * 100)) : 0;
      const status: 'Mengerjakan' | 'Selesai' | 'Belum Ujian' = attempt
        ? attempt.XStatusUjian === '9'
          ? 'Selesai'
          : 'Mengerjakan'
        : 'Belum Ujian';
      return {
        student: s,
        attempt,
        status,
        answered,
        totalQ,
        pct,
        progress: attempt ? `${answered} / ${totalQ}` : '-',
        token: attempt?.XTokenUjian || '-',
        soal: attempt?.XKodeSoal || '-',
      };
    });
  const pesertaStats = pesertaClassRows.reduce(
    (acc, row) => {
      acc.total += 1;
      if (row.status === 'Mengerjakan') acc.working += 1;
      else if (row.status === 'Selesai') acc.done += 1;
      else acc.idle += 1;
      return acc;
    },
    { total: 0, working: 0, done: 0, idle: 0 }
  );
  const pesertaFilteredRows = pesertaClassRows.filter((row) => {
    if (pesertaStatusFilter !== 'ALL' && row.status !== pesertaStatusFilter) return false;
    const q = pesertaSearch.trim().toLowerCase();
    if (!q) return true;
    return (
      String(row.student.XNomerUjian || '').toLowerCase().includes(q) ||
      String(row.student.XNamaSiswa || '').toLowerCase().includes(q) ||
      String(row.student.XKodeKelas || '').toLowerCase().includes(q) ||
      String(row.soal || '').toLowerCase().includes(q) ||
      String(row.token || '').toLowerCase().includes(q)
    );
  });

  const usesCustomHero =
    tab === 'daftar_tesbaru' ||
    tab === 'daftar_peserta' ||
    tab === 'analisa' ||
    tab === 'hasil_peserta';

  return (
    <div className={usesCustomHero ? 'space-y-4' : 'space-y-5'}>
      {/* Clean Contextual Header Bar / Vibrant Hero */}
      {tab === 'daftar_tesbaru' ? (
        <div className="no-print relative overflow-hidden rounded-2xl bg-gradient-to-br from-rose-600 via-orange-500 to-amber-500 cbt-animated-gradient text-white px-4 py-3.5 md:px-5 md:py-4 shadow-md cbt-fade-up">
          <div aria-hidden="true" className="pointer-events-none absolute -top-14 -right-10 w-56 h-56 rounded-full bg-white/15 blur-2xl cbt-float-orb" />
          <div aria-hidden="true" className="pointer-events-none absolute -bottom-16 left-1/4 w-48 h-48 rounded-full bg-yellow-300/20 blur-2xl cbt-float-orb-reverse" />
          <div aria-hidden="true" className="pointer-events-none absolute inset-y-0 left-0 w-1/3 bg-gradient-to-r from-transparent via-white/10 to-transparent -skew-x-12 cbt-shimmer-sweep" />
          <div className="relative flex flex-wrap items-center justify-between gap-3">
            <div className="flex items-start gap-3 min-w-0 max-w-2xl">
              <div className="w-10 h-10 rounded-xl bg-white/20 border border-white/30 backdrop-blur-xs flex items-center justify-center shrink-0 mt-0.5 shadow-xs">
                <CalendarDays className="w-5 h-5 text-white" />
              </div>
              <div className="min-w-0 space-y-0.5">
                <div className="flex flex-wrap items-center gap-2 text-[11px] font-medium text-rose-100">
                  <span>Manajemen Ujian CBT</span>
                  <span aria-hidden="true">·</span>
                  <span className="font-mono tabular-nums">{ujianStats.total} jadwal</span>
                  <span aria-hidden="true">·</span>
                  <span className="font-mono tabular-nums">{ujianStats.open} dibuka</span>
                  <span aria-hidden="true">·</span>
                  <span className="font-mono tabular-nums">{paketsoal.length} paket soal</span>
                </div>
                <h2 className="text-lg md:text-xl font-bold tracking-tight text-white font-display">
                  {TAB_LABELS[tab]}
                </h2>
                <p className="text-xs text-orange-50/95 leading-snug">
                  {TAB_DESCRIPTIONS[tab]}
                </p>
              </div>
            </div>

            <div className="flex flex-wrap items-center gap-2 shrink-0">
              {toast && (
                <div className="text-xs font-semibold text-emerald-900 bg-white/95 px-3 py-1.5 rounded-xl flex items-center gap-1.5 shadow-xs">
                  <CheckCircle2 className="w-3.5 h-3.5 text-emerald-600 shrink-0" />
                  <span>{toast}</span>
                </div>
              )}
              <button
                type="button"
                onClick={() => setTab('daftar_peserta')}
                className="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-white bg-white/15 hover:bg-white/25 border border-white/25 rounded-xl backdrop-blur-xs transition-colors whitespace-nowrap shrink-0 cursor-pointer"
              >
                <Users className="w-3.5 h-3.5" />
                Status Peserta
              </button>
              <button
                type="button"
                onClick={() => setTab('daftar_soal')}
                className="inline-flex items-center gap-1.5 px-3.5 py-1.5 text-xs font-bold text-rose-700 bg-white hover:bg-rose-50 rounded-xl shadow-sm transition-colors whitespace-nowrap shrink-0 cursor-pointer"
              >
                <BookOpen className="w-3.5 h-3.5" />
                Bank Soal
              </button>
            </div>
          </div>
        </div>
      ) : tab === 'daftar_peserta' ? (
        <div className="no-print relative overflow-hidden rounded-3xl bg-gradient-to-br from-cyan-600 via-blue-600 to-indigo-600 cbt-animated-gradient text-white px-5 py-4 md:px-6 md:py-5 shadow-lg shadow-blue-900/15 cbt-fade-up">
          <div aria-hidden="true" className="pointer-events-none absolute -top-16 -right-10 w-64 h-64 rounded-full bg-emerald-300/25 blur-3xl cbt-float-orb" />
          <div aria-hidden="true" className="pointer-events-none absolute -bottom-20 left-1/4 w-56 h-56 rounded-full bg-amber-300/20 blur-3xl cbt-float-orb-reverse" />
          <div aria-hidden="true" className="pointer-events-none absolute inset-y-0 left-0 w-1/3 bg-gradient-to-r from-transparent via-white/10 to-transparent -skew-x-12 cbt-shimmer-sweep" />
          <div className="relative flex flex-wrap items-center justify-between gap-4">
            <div className="flex items-start gap-3.5 min-w-0 max-w-2xl">
              <div className="w-11 h-11 rounded-2xl bg-white/18 border border-white/30 backdrop-blur-xs flex items-center justify-center shrink-0 mt-0.5 shadow-inner">
                <Activity className="w-5 h-5 text-white" />
              </div>
              <div className="min-w-0 space-y-1">
                <div className="flex flex-wrap items-center gap-x-2 gap-y-0.5 text-xs font-semibold text-cyan-100">
                  <span>Monitoring Ujian CBT</span>
                  <span aria-hidden="true" className="text-white/40">·</span>
                  <span className="font-mono tabular-nums text-white">{pesertaStats.total} peserta</span>
                  <span aria-hidden="true" className="text-white/40">·</span>
                  <span className="font-mono tabular-nums">{pesertaStats.working} mengerjakan</span>
                  <span aria-hidden="true" className="text-white/40">·</span>
                  <span className="font-mono tabular-nums">{pesertaStats.done} selesai</span>
                </div>
                <h2 className="text-xl md:text-2xl font-extrabold tracking-tight text-white">
                  {TAB_LABELS[tab]}
                </h2>
                <p className="text-xs text-sky-50/95 leading-relaxed">
                  {TAB_DESCRIPTIONS[tab]}
                </p>
              </div>
            </div>

            <div className="flex flex-wrap items-center gap-2 shrink-0">
              {toast && (
                <div className="text-xs font-semibold text-emerald-900 bg-white/95 px-3 py-1.5 rounded-xl flex items-center gap-1.5 shadow-xs">
                  <CheckCircle2 className="w-3.5 h-3.5 text-emerald-600 shrink-0" />
                  <span>{toast}</span>
                </div>
              )}
              <button
                type="button"
                onClick={() => setTab('daftar_tesbaru')}
                className="inline-flex items-center gap-1.5 px-3.5 py-2 text-xs font-semibold text-white bg-white/15 hover:bg-white/25 border border-white/25 rounded-xl backdrop-blur-xs transition-colors whitespace-nowrap shrink-0 cursor-pointer"
              >
                <CalendarDays className="w-3.5 h-3.5" />
                Setting Ujian
              </button>
              <button
                type="button"
                onClick={loadAll}
                className="inline-flex items-center gap-1.5 px-3.5 py-2 text-xs font-bold text-indigo-800 bg-white hover:bg-cyan-50 rounded-xl shadow-sm transition-colors whitespace-nowrap shrink-0 cursor-pointer"
              >
                <RefreshCw className="w-3.5 h-3.5" />
                Muat Ulang
              </button>
              {peserta.length > 0 && (
                <button
                  type="button"
                  onClick={() =>
                    setDeleteConfirm({
                      title: 'Kosongkan Sesi Peserta',
                      itemName: `${peserta.length} sesi peserta aktif`,
                      message: 'Apakah Anda yakin ingin mengosongkan seluruh sesi peserta ujian yang sedang berjalan?',
                      warningText: 'Seluruh status pengerjaan peserta saat ini akan direset dan peserta harus masuk kembali jika ujian masih dibuka.',
                      confirmLabel: 'Ya, Kosongkan',
                      onConfirm: handleClearPeserta,
                    })
                  }
                  className="inline-flex items-center gap-1.5 px-3.5 py-2 text-xs font-bold text-white bg-rose-500/90 hover:bg-rose-600 border border-rose-300/40 rounded-xl shadow-sm transition-colors whitespace-nowrap shrink-0 cursor-pointer"
                >
                  <Trash2 className="w-3.5 h-3.5" />
                  Kosongkan Sesi
                </button>
              )}
            </div>
          </div>
        </div>
      ) : tab === 'dashboard' || tab === 'daftar_soal' || tab === 'upl_filesoal' || tab === 'analisa' || tab === 'hasil_peserta' ? null : (
        <div className="no-print bg-white rounded-2xl shadow-sm px-5 py-4 md:px-6 md:py-5 flex flex-wrap items-center justify-between gap-4">
          <div className="min-w-0">
            <h2 className="text-xl md:text-2xl font-bold text-slate-900 font-display tracking-tight">
              {TAB_LABELS[tab]}
            </h2>
            <p className="text-sm text-slate-500 mt-0.5 max-w-2xl">
              {TAB_DESCRIPTIONS[tab]}
            </p>
          </div>

          {toast && (
            <div className="flex items-center gap-2.5 shrink-0">
              <div className="text-xs font-medium text-emerald-700 bg-emerald-50 px-3 py-2 rounded-xl flex items-center gap-1.5">
                <CheckCircle2 className="w-3.5 h-3.5 shrink-0" />
                <span>{toast}</span>
              </div>
            </div>
          )}
        </div>
      )}

      <div className="flex flex-col lg:flex-row gap-5 items-start">
        {/* Optional Standalone Sidebar (hidden when driven by portal sub-menus) */}
        {!hideSidebar && (
          <aside className="no-print w-full lg:w-60 shrink-0 bg-white rounded-2xl shadow-sm p-3 text-sm space-y-1">
            <button
              type="button"
              onClick={() => setTab('dashboard')}
              className={`w-full text-left px-3 py-2 rounded-xl font-medium flex items-center gap-2.5 transition-colors cursor-pointer ${
                tab === 'dashboard'
                  ? 'bg-indigo-50 text-indigo-700 font-semibold'
                  : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900'
              }`}
            >
              <Home className="w-4 h-4" /> Dashboard
            </button>

            {menuGroups.map((g) => (
              <div key={g.label} className="pt-2">
                <div className="px-3 py-1.5 text-xs font-semibold text-slate-400 flex items-center gap-2">
                  {g.icon} {g.label}
                </div>
                <div className="space-y-0.5 mt-0.5">
                  {g.items.map((it) => (
                    <button
                      type="button"
                      key={it.id}
                      onClick={() => setTab(it.id)}
                      className={`w-full text-left px-3 py-1.5 pl-9 rounded-xl transition-colors text-xs cursor-pointer ${
                        tab === it.id
                          ? 'bg-indigo-50 text-indigo-700 font-semibold'
                          : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900'
                      }`}
                    >
                      {it.label}
                    </button>
                  ))}
                </div>
              </div>
            ))}

            <button
              type="button"
              onClick={() => setTab('analisa')}
              className={`w-full text-left px-3 py-2 rounded-xl font-medium flex items-center gap-2.5 mt-2 transition-colors cursor-pointer ${
                tab === 'analisa'
                  ? 'bg-indigo-50 text-indigo-700 font-semibold'
                  : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900'
              }`}
            >
              <BarChart3 className="w-4 h-4" /> Analisa Soal
            </button>
          </aside>
        )}

        {/* Main Content Surface */}
        <main
          className={
            usesCustomHero
              ? 'flex-1 w-full min-w-0'
              : 'flex-1 w-full bg-white rounded-2xl shadow-sm p-5 md:p-6 min-w-0'
          }
        >
          {loading && !hasLoaded ? (
            <div className="space-y-5 animate-pulse" aria-busy="true">
              <div className="flex items-center gap-2.5 text-slate-500">
                <Loader2 className="w-5 h-5 animate-spin text-indigo-600" />
                <span className="text-sm font-medium">Memuat data {TAB_LABELS[tab]}...</span>
              </div>
              <div className="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-3">
                <div className="h-24 rounded-2xl bg-slate-100" />
                <div className="h-24 rounded-2xl bg-slate-100" />
                <div className="h-24 rounded-2xl bg-slate-100" />
                <div className="h-24 rounded-2xl bg-slate-100" />
              </div>
              <div className="h-48 rounded-2xl bg-slate-100" />
            </div>
          ) : loadError && !hasLoaded ? (
            <div className="bg-rose-50/70 border border-rose-200 rounded-2xl p-6 md:p-8 text-center max-w-xl mx-auto my-4 space-y-4">
              <div className="w-12 h-12 rounded-2xl bg-rose-100 text-rose-600 flex items-center justify-center mx-auto">
                <AlertTriangle className="w-6 h-6" />
              </div>
              <div className="space-y-1">
                <h3 className="text-base font-bold text-slate-900">Gagal Memuat Tampilan CBT</h3>
                <p className="text-sm text-rose-800">{loadError}</p>
              </div>
              <button
                type="button"
                onClick={() => { void loadAll(false); }}
                className="inline-flex items-center gap-1.5 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold px-4 py-2.5 rounded-xl transition-colors cursor-pointer"
              >
                <RefreshCw className="w-3.5 h-3.5" />
                Coba Lagi
              </button>
            </div>
          ) : (
            <>
              {loadError && (
                <div className="mb-4 bg-rose-50 border border-rose-200 text-rose-800 rounded-xl px-4 py-3 text-sm flex flex-wrap items-center justify-between gap-2">
                  <span className="inline-flex items-center gap-2">
                    <AlertTriangle className="w-4 h-4 shrink-0" />
                    <span>{loadError}</span>
                  </span>
                  <button
                    type="button"
                    onClick={() => { void loadAll(false); }}
                    className="inline-flex items-center gap-1 bg-white hover:bg-rose-100 border border-rose-200 text-rose-700 text-xs font-semibold px-3 py-1.5 rounded-lg cursor-pointer"
                  >
                    <RefreshCw className="w-3.5 h-3.5" />
                    Muat Ulang
                  </button>
                </div>
              )}
              {tab === 'dashboard' && toast && (
                <div className="mb-4 text-xs font-medium text-emerald-700 bg-emerald-50 border border-emerald-200 px-3.5 py-2.5 rounded-xl flex items-center gap-2">
                  <CheckCircle2 className="w-4 h-4 shrink-0 text-emerald-600" />
                  <span>{toast}</span>
                </div>
              )}
          {/* DASHBOARD */}
          {tab === 'dashboard' && (() => {
            const activePesertaList = peserta.filter(
              (p) => p.XStatusUjian === '1' && isValidStudentParticipant(p.XNomerUjian || '', p.XNamaSiswa || '')
            );
            const finishedPesertaCount = peserta.filter(
              (p) => p.XStatusUjian === '9' && isValidStudentParticipant(p.XNomerUjian || '', p.XNamaSiswa || '')
            ).length;
            const totalSoalBank = paketsoal.reduce(
              (sum, pk) => sum + Number(pk.XJumSoal || Number(pk.XPilGanda || 0) + Number(pk.XEsai || 0)),
              0
            );
            const siswaWithNomer = siswa.filter((s) => String(s.XNomerUjian || '').trim() !== '').length;
            const readinessPct = siswa.length > 0 ? Math.round((siswaWithNomer / siswa.length) * 100) : 0;
            const sesiTotal = activePesertaList.length + finishedPesertaCount;
            const finishedPct = sesiTotal > 0 ? Math.round((finishedPesertaCount / sesiTotal) * 100) : 0;
            const avgNilai =
              nilai.length > 0
                ? Math.round(
                    (nilai.reduce((sum, n) => sum + Number(n.XTotalNilai ?? n.XNilai ?? 0), 0) / nilai.length) * 10
                  ) / 10
                : 0;
            const tokenThemes = [
              {
                card: 'from-indigo-50/90 via-blue-50/60 to-white border-indigo-200/80 hover:border-indigo-300',
                badge: 'bg-gradient-to-r from-indigo-600 to-blue-600 text-white',
                code: 'text-indigo-700',
                clock: 'text-indigo-500',
              },
              {
                card: 'from-emerald-50/90 via-teal-50/60 to-white border-emerald-200/80 hover:border-emerald-300',
                badge: 'bg-gradient-to-r from-emerald-600 to-teal-600 text-white',
                code: 'text-emerald-700',
                clock: 'text-emerald-500',
              },
              {
                card: 'from-rose-50/90 via-pink-50/50 to-white border-rose-200/80 hover:border-rose-300',
                badge: 'bg-gradient-to-r from-rose-600 to-pink-600 text-white',
                code: 'text-rose-700',
                clock: 'text-rose-500',
              },
              {
                card: 'from-violet-50/90 via-purple-50/60 to-white border-violet-200/80 hover:border-violet-300',
                badge: 'bg-gradient-to-r from-violet-600 to-purple-600 text-white',
                code: 'text-violet-700',
                clock: 'text-violet-500',
              },
            ];

            return (
              <div className="space-y-5">
                {/* Vibrant Animated Gradient Hero Banner */}
                <div className="relative overflow-hidden rounded-2xl bg-gradient-to-br from-indigo-600 via-violet-600 to-cyan-500 cbt-animated-gradient text-white p-5 md:p-6 shadow-md cbt-fade-up">
                  <div
                    aria-hidden="true"
                    className="pointer-events-none absolute -top-12 -right-10 w-52 h-52 rounded-full bg-white/15 blur-2xl cbt-float-orb"
                  />
                  <div
                    aria-hidden="true"
                    className="pointer-events-none absolute -bottom-14 left-1/3 w-48 h-48 rounded-full bg-cyan-300/20 blur-2xl cbt-float-orb-reverse"
                  />
                  <div
                    aria-hidden="true"
                    className="pointer-events-none absolute inset-y-0 left-0 w-1/3 bg-gradient-to-r from-transparent via-white/10 to-transparent -skew-x-12 cbt-shimmer-sweep"
                  />

                  <div className="relative flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
                    <div className="min-w-0 space-y-1.5">
                      <div className="text-xs font-medium text-indigo-100/95 flex flex-wrap items-center gap-x-2 gap-y-0.5">
                        <span className="font-semibold text-white">
                          {stsSettings?.schoolName || school?.XSekolah || 'Sistem Kelas Sekolah Digital'}
                        </span>
                        <span aria-hidden="true">&middot;</span>
                        <span className="tabular-nums">Tahun Ajaran {activeYear}</span>
                      </div>
                      <h3 className="text-xl md:text-2xl font-extrabold tracking-tight font-display text-white [text-wrap:balance]">
                        Pusat Kendali Ujian CBT
                      </h3>
                      <p className="text-xs md:text-sm text-indigo-50/95 tabular-nums flex flex-wrap items-center gap-x-2 gap-y-0.5">
                        <span>{activeExams.length} jadwal ujian aktif</span>
                        <span aria-hidden="true">&middot;</span>
                        <span>{activePesertaList.length} peserta sedang mengerjakan</span>
                        <span aria-hidden="true">&middot;</span>
                        <span>{nilai.length} nilai terekam</span>
                      </p>
                    </div>

                    <div className="flex flex-wrap items-center gap-2.5 shrink-0">
                      <button
                        type="button"
                        onClick={handleSyncMaster}
                        disabled={syncing}
                        className="inline-flex items-center justify-center gap-1.5 bg-white/15 hover:bg-white/25 text-white border border-white/25 backdrop-blur-xs text-xs font-semibold px-3.5 py-2.5 rounded-xl transition-all duration-200 whitespace-nowrap shrink-0 cursor-pointer disabled:opacity-60"
                      >
                        <RefreshCw className={`w-3.5 h-3.5 ${syncing ? 'animate-spin' : ''}`} />
                        <span>{syncing ? 'Menyinkronkan...' : 'Sinkron Data'}</span>
                      </button>
                      <button
                        type="button"
                        onClick={() => setTab('daftar_tesbaru')}
                        className="inline-flex items-center justify-center gap-1.5 bg-white hover:bg-indigo-50 text-indigo-700 text-xs font-bold px-4 py-2.5 rounded-xl shadow-sm transition-all duration-200 hover:-translate-y-0.5 whitespace-nowrap shrink-0 cursor-pointer"
                      >
                        <Plus className="w-4 h-4" />
                        <span>Buat Jadwal Tes</span>
                      </button>
                    </div>
                  </div>
                </div>

                {/* 4-column Jewel-Toned Animated KPI Metric Row */}
                <div className="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-3.5">
                  <button
                    type="button"
                    onClick={() => setTab('upl_siswa')}
                    className="group relative overflow-hidden text-left bg-gradient-to-br from-indigo-50 via-blue-50 to-violet-100/80 hover:from-indigo-100/90 hover:to-violet-100 p-4 rounded-2xl border border-indigo-200/80 hover:border-indigo-300 shadow-xs hover:shadow-md transition-all duration-200 hover:-translate-y-1 active:scale-[0.99] cursor-pointer cbt-fade-up cbt-stagger-1"
                  >
                    <div className="flex items-center justify-between mb-3">
                      <span className="w-10 h-10 rounded-xl bg-gradient-to-br from-indigo-600 to-violet-600 text-white shadow-sm flex items-center justify-center transition-transform duration-200 group-hover:scale-110 group-hover:-rotate-3">
                        <Users className="w-4.5 h-4.5" />
                      </span>
                      <ArrowRight className="w-4 h-4 text-indigo-500 transition-transform duration-200 group-hover:translate-x-1" />
                    </div>
                    <div className="text-2xl font-extrabold text-indigo-950 font-display tabular-nums">
                      {siswa.length}
                    </div>
                    <div className="text-xs font-bold text-indigo-800 mt-0.5">Daftar Peserta CBT</div>
                    <div className="text-[11px] text-indigo-700/80 mt-0.5 tabular-nums">
                      {siswaWithNomer} memiliki nomor ujian
                    </div>
                    <div className="mt-3 h-1.5 w-full rounded-full bg-indigo-200/70 overflow-hidden">
                      <div
                        className="h-full rounded-full bg-gradient-to-r from-indigo-600 to-violet-500 cbt-bar-grow"
                        style={{ width: `${Math.max(12, readinessPct)}%` }}
                      />
                    </div>
                  </button>

                  <button
                    type="button"
                    onClick={() => setTab('upl_kelas')}
                    className="group relative overflow-hidden text-left bg-gradient-to-br from-emerald-50 via-teal-50 to-cyan-100/80 hover:from-emerald-100/90 hover:to-cyan-100 p-4 rounded-2xl border border-emerald-200/80 hover:border-emerald-300 shadow-xs hover:shadow-md transition-all duration-200 hover:-translate-y-1 active:scale-[0.99] cursor-pointer cbt-fade-up cbt-stagger-2"
                  >
                    <div className="flex items-center justify-between mb-3">
                      <span className="w-10 h-10 rounded-xl bg-gradient-to-br from-emerald-500 to-teal-600 text-white shadow-sm flex items-center justify-center transition-transform duration-200 group-hover:scale-110 group-hover:-rotate-3">
                        <Building2 className="w-4.5 h-4.5" />
                      </span>
                      <ArrowRight className="w-4 h-4 text-emerald-500 transition-transform duration-200 group-hover:translate-x-1" />
                    </div>
                    <div className="text-2xl font-extrabold text-emerald-950 font-display tabular-nums">
                      {kelas.length} <span className="text-emerald-400 font-normal">/</span> {mapel.length}
                    </div>
                    <div className="text-xs font-bold text-emerald-800 mt-0.5">Kelas &amp; Mata Pelajaran</div>
                    <div className="text-[11px] text-emerald-700/80 mt-0.5 tabular-nums">
                      {kelas.length} rombel &middot; {mapel.length} mapel aktif
                    </div>
                    <div className="mt-3 h-1.5 w-full rounded-full bg-emerald-200/70 overflow-hidden">
                      <div
                        className="h-full rounded-full bg-gradient-to-r from-emerald-500 to-teal-500 cbt-bar-grow"
                        style={{ width: `${kelas.length > 0 && mapel.length > 0 ? 100 : 35}%` }}
                      />
                    </div>
                  </button>

                  <button
                    type="button"
                    onClick={() => setTab('daftar_soal')}
                    className="group relative overflow-hidden text-left bg-gradient-to-br from-amber-50 via-orange-50 to-rose-100/70 hover:from-amber-100/90 hover:to-rose-100/80 p-4 rounded-2xl border border-amber-200/80 hover:border-amber-300 shadow-xs hover:shadow-md transition-all duration-200 hover:-translate-y-1 active:scale-[0.99] cursor-pointer cbt-fade-up cbt-stagger-3"
                  >
                    <div className="flex items-center justify-between mb-3">
                      <span className="w-10 h-10 rounded-xl bg-gradient-to-br from-amber-500 to-orange-600 text-white shadow-sm flex items-center justify-center transition-transform duration-200 group-hover:scale-110 group-hover:-rotate-3">
                        <Briefcase className="w-4.5 h-4.5" />
                      </span>
                      <ArrowRight className="w-4 h-4 text-amber-500 transition-transform duration-200 group-hover:translate-x-1" />
                    </div>
                    <div className="text-2xl font-extrabold text-amber-950 font-display tabular-nums">
                      {paketsoal.length}
                    </div>
                    <div className="text-xs font-bold text-amber-900 mt-0.5">Paket Bank Soal</div>
                    <div className="text-[11px] text-amber-800/80 mt-0.5 tabular-nums">
                      {totalSoalBank} butir soal tersedia
                    </div>
                    <div className="mt-3 h-1.5 w-full rounded-full bg-amber-200/70 overflow-hidden">
                      <div
                        className="h-full rounded-full bg-gradient-to-r from-amber-500 to-orange-500 cbt-bar-grow"
                        style={{ width: `${paketsoal.length > 0 ? 100 : 20}%` }}
                      />
                    </div>
                  </button>

                  <button
                    type="button"
                    onClick={() => setTab('daftar_tesbaru')}
                    className="group relative overflow-hidden text-left bg-gradient-to-br from-sky-50 via-cyan-50 to-blue-100/80 hover:from-sky-100/90 hover:to-blue-100 p-4 rounded-2xl border border-sky-200/80 hover:border-sky-300 shadow-xs hover:shadow-md transition-all duration-200 hover:-translate-y-1 active:scale-[0.99] cursor-pointer cbt-fade-up cbt-stagger-4"
                  >
                    <div className="flex items-center justify-between mb-3">
                      <span className="w-10 h-10 rounded-xl bg-gradient-to-br from-sky-500 to-blue-600 text-white shadow-sm flex items-center justify-center transition-transform duration-200 group-hover:scale-110 group-hover:-rotate-3">
                        <KeyRound className="w-4.5 h-4.5" />
                      </span>
                      <ArrowRight className="w-4 h-4 text-sky-500 transition-transform duration-200 group-hover:translate-x-1" />
                    </div>
                    <div className="text-2xl font-extrabold text-sky-950 font-display tabular-nums">
                      {activeExams.length}
                    </div>
                    <div className="text-xs font-bold text-sky-800 mt-0.5">Ujian Aktif Saat Ini</div>
                    <div className="text-[11px] text-sky-700/80 mt-0.5 tabular-nums">
                      {activePesertaList.length} peserta aktif mengerjakan
                    </div>
                    <div className="mt-3 h-1.5 w-full rounded-full bg-sky-200/70 overflow-hidden">
                      <div
                        className="h-full rounded-full bg-gradient-to-r from-sky-500 to-cyan-500 cbt-bar-grow"
                        style={{ width: `${activeExams.length > 0 ? 100 : 18}%` }}
                      />
                    </div>
                  </button>
                </div>

                {/* Mid Row: Active Exam Tokens + Readiness & Score Summary */}
                <div className="grid grid-cols-1 xl:grid-cols-12 gap-4 items-stretch cbt-fade-up cbt-stagger-2">
                  <div className="xl:col-span-7 bg-slate-50/70 rounded-2xl border border-slate-200/80 p-4 md:p-5 flex flex-col justify-between">
                    <div>
                      <div className="flex flex-wrap items-center justify-between gap-2 mb-3">
                        <div>
                          <h3 className="text-sm font-bold text-slate-900 font-display">Token Ujian Aktif</h3>
                          <p className="text-xs text-slate-500">
                            Bagikan atau salin token berikut kepada peserta didik saat sesi dimulai.
                          </p>
                        </div>
                        <button
                          type="button"
                          onClick={() => setTab('daftar_tesbaru')}
                          className="text-xs font-semibold text-indigo-600 hover:text-indigo-700 inline-flex items-center gap-1 cursor-pointer whitespace-nowrap shrink-0"
                        >
                          Kelola Jadwal <ArrowRight className="w-3.5 h-3.5" />
                        </button>
                      </div>

                      {activeExams.length === 0 ? (
                        <div className="bg-gradient-to-br from-indigo-50/80 via-white to-cyan-50/80 rounded-xl px-5 py-8 text-center border border-indigo-100">
                          <p className="text-sm font-semibold text-slate-800">Belum ada jadwal ujian yang aktif.</p>
                          <p className="text-xs text-slate-500 mt-1">
                            Buat jadwal baru untuk menghasilkan token ujian otomatis bagi peserta.
                          </p>
                          <button
                            type="button"
                            onClick={() => setTab('daftar_tesbaru')}
                            className="inline-flex items-center justify-center gap-1.5 bg-gradient-to-r from-indigo-600 to-violet-600 hover:from-indigo-700 hover:to-violet-700 text-white text-xs font-semibold px-4 py-2 rounded-xl shadow-xs transition-all duration-200 hover:-translate-y-0.5 mt-3.5 whitespace-nowrap shrink-0 cursor-pointer"
                          >
                            <Plus className="w-3.5 h-3.5" /> Buat Jadwal Ujian
                          </button>
                        </div>
                      ) : (
                        <div className="space-y-2.5">
                          {activeExams.map((u, idx) => {
                            const mapelName =
                              mapel.find((m) => m.XKodeMapel === u.XKodeMapel)?.XNamaMapel || u.XKodeMapel;
                            const theme = tokenThemes[idx % tokenThemes.length];
                            const isCopied = copiedToken === String(u.XTokenUjian || '').trim();
                            return (
                              <div
                                key={u.Urut}
                                className={`px-4 py-3.5 bg-gradient-to-r ${theme.card} rounded-xl border flex flex-wrap items-center justify-between gap-3 transition-all duration-200 hover:-translate-y-0.5 hover:shadow-sm`}
                              >
                                <div className="min-w-0">
                                  <div className="font-bold text-sm text-slate-900 flex items-center gap-2">
                                    <span className={`px-2 py-0.5 rounded-lg text-[10px] font-bold ${theme.badge}`}>
                                      {u.XKodeUjian}
                                    </span>
                                    <span className="truncate">{mapelName}</span>
                                  </div>
                                  <div className="text-xs text-slate-600 mt-1 flex flex-wrap items-center gap-x-2 gap-y-0.5">
                                    <span className={`font-mono font-semibold ${theme.code}`}>{u.XKodeSoal}</span>
                                    <span aria-hidden="true">&middot;</span>
                                    <span>Kelas {formatTargetKelasText(u.XKodeKelas)}</span>
                                    <span aria-hidden="true">&middot;</span>
                                    <span className="tabular-nums text-slate-700">
                                      {formatDateId(u.XTglUjian)} {toTimeInputVal(u.XJamUjian, '07:00')} &ndash;{' '}
                                      {formatDateId(u.XTglSelesai || u.XTglUjian)} {toTimeInputVal(u.XBatasMasuk, '23:59')}
                                    </span>
                                    <span aria-hidden="true">&middot;</span>
                                    <span className="inline-flex items-center gap-1 tabular-nums text-slate-700">
                                      <Clock className={`w-3 h-3 ${theme.clock}`} /> {u.XLamaUjian}
                                    </span>
                                  </div>
                                </div>
                                <div className="flex items-center gap-2 shrink-0">
                                  <div className="bg-gradient-to-r from-amber-100 via-yellow-50 to-orange-100 border border-amber-300 text-amber-950 font-mono font-black text-base px-3.5 py-1.5 rounded-xl tracking-widest tabular-nums shadow-xs">
                                    {u.XTokenUjian}
                                  </div>
                                  <button
                                    type="button"
                                    onClick={() => handleCopyToken(u.XTokenUjian)}
                                    className={`inline-flex items-center gap-1 px-3 py-2 rounded-xl text-xs font-semibold border transition-all duration-200 whitespace-nowrap shrink-0 cursor-pointer ${
                                      isCopied
                                        ? 'bg-emerald-600 border-emerald-600 text-white'
                                        : 'bg-white hover:bg-slate-50 border-slate-200 text-slate-700'
                                    }`}
                                    title="Salin token ujian"
                                  >
                                    {isCopied ? <Check className="w-3.5 h-3.5" /> : <Copy className="w-3.5 h-3.5" />}
                                    <span>{isCopied ? 'Tersalin' : 'Salin'}</span>
                                  </button>
                                </div>
                              </div>
                            );
                          })}
                        </div>
                      )}
                    </div>
                  </div>

                  {/* Right: Readiness & Score Distribution Bars */}
                  <div className="xl:col-span-5 bg-gradient-to-br from-slate-50 via-indigo-50/40 to-cyan-50/50 rounded-2xl border border-slate-200/80 p-4 md:p-5 flex flex-col justify-between gap-4">
                    <div className="space-y-4">
                      <div className="flex items-center justify-between gap-2">
                        <div>
                          <h3 className="text-sm font-bold text-slate-900 font-display">Ringkasan Pelaksanaan</h3>
                          <p className="text-xs text-slate-500">Progres kesiapan peserta dan capaian nilai real-time.</p>
                        </div>
                        <span className="w-8 h-8 rounded-xl bg-gradient-to-br from-indigo-600 to-cyan-500 text-white flex items-center justify-center shrink-0">
                          <Activity className="w-4 h-4" />
                        </span>
                      </div>

                      <div className="space-y-3.5">
                        <div>
                          <div className="flex items-center justify-between text-xs mb-1.5">
                            <span className="font-semibold text-slate-700">Kesiapan Nomor Ujian</span>
                            <span className="font-mono font-bold text-indigo-700 tabular-nums">
                              {siswaWithNomer} / {siswa.length} ({readinessPct}%)
                            </span>
                          </div>
                          <div className="h-2.5 w-full rounded-full bg-slate-200/80 overflow-hidden">
                            <div
                              className="h-full rounded-full bg-gradient-to-r from-indigo-600 via-blue-500 to-cyan-400 cbt-bar-grow"
                              style={{ width: `${readinessPct}%` }}
                            />
                          </div>
                        </div>

                        <div>
                          <div className="flex items-center justify-between text-xs mb-1.5">
                            <span className="font-semibold text-slate-700">Penyelesaian Sesi Ujian</span>
                            <span className="font-mono font-bold text-emerald-700 tabular-nums">
                              {finishedPesertaCount} selesai &middot; {activePesertaList.length} aktif
                            </span>
                          </div>
                          <div className="h-2.5 w-full rounded-full bg-slate-200/80 overflow-hidden">
                            <div
                              className="h-full rounded-full bg-gradient-to-r from-emerald-500 to-teal-400 cbt-bar-grow"
                              style={{ width: `${sesiTotal > 0 ? Math.max(8, finishedPct) : 0}%` }}
                            />
                          </div>
                        </div>

                        <div>
                          <div className="flex items-center justify-between text-xs mb-1.5">
                            <span className="font-semibold text-slate-700">Rata-rata Nilai Tersimpan</span>
                            <span className="font-mono font-bold text-amber-700 tabular-nums">
                              {avgNilai} ({nilai.length} nilai)
                            </span>
                          </div>
                          <div className="h-2.5 w-full rounded-full bg-slate-200/80 overflow-hidden">
                            <div
                              className="h-full rounded-full bg-gradient-to-r from-amber-500 via-orange-500 to-rose-500 cbt-bar-grow"
                              style={{ width: `${Math.min(100, Math.max(0, avgNilai))}%` }}
                            />
                          </div>
                        </div>
                      </div>
                    </div>

                    <div className="pt-3 border-t border-slate-200/70 flex items-center justify-between gap-2">
                      <span className="text-xs text-slate-600 tabular-nums">
                        {files.length} file media &middot; {tugas.length} nilai tugas
                      </span>
                      <button
                        type="button"
                        onClick={() => setTab('hasil_peserta')}
                        className="inline-flex items-center gap-1 text-xs font-bold text-emerald-700 hover:text-emerald-800 whitespace-nowrap shrink-0 cursor-pointer"
                      >
                        Buka Rekap Nilai <ArrowRight className="w-3.5 h-3.5" />
                      </button>
                    </div>
                  </div>
                </div>

                {/* Peserta Sedang Mengerjakan (Sesuai Status & Reset Peserta) */}
                <div className="cbt-fade-up cbt-stagger-3">
                  <div className="flex flex-wrap items-center justify-between gap-2 mb-2.5">
                    <div>
                      <h3 className="text-sm font-bold text-slate-900 font-display">Peserta Sedang Mengerjakan Ujian</h3>
                      <p className="text-xs text-slate-500">
                        Daftar real-time peserta yang aktif ujian (Sinkron dengan menu Status &amp; Reset Peserta).
                      </p>
                    </div>
                    <div className="flex items-center gap-2">
                      {activePesertaList.length > 0 && (
                        <button
                          type="button"
                          onClick={handleClearPeserta}
                          className="text-xs font-semibold text-rose-600 hover:text-rose-700 bg-rose-50 hover:bg-rose-100 px-3 py-1.5 rounded-lg transition-colors cursor-pointer whitespace-nowrap shrink-0"
                        >
                          Kosongkan Sesi
                        </button>
                      )}
                      <button
                        type="button"
                        onClick={() => setTab('daftar_peserta')}
                        className="text-xs font-semibold text-indigo-600 hover:text-indigo-700 inline-flex items-center gap-1 cursor-pointer whitespace-nowrap shrink-0"
                      >
                        Buka Status Peserta <ArrowRight className="w-3.5 h-3.5" />
                      </button>
                    </div>
                  </div>

                  {activePesertaList.length === 0 ? (
                    <div className="bg-gradient-to-r from-slate-50 via-sky-50/40 to-slate-50 rounded-2xl px-5 py-6 text-center border border-slate-200/70 text-xs text-slate-600">
                      Belum ada peserta yang berstatus aktif mengerjakan ujian saat ini.
                    </div>
                  ) : (
                    <div className="bg-white rounded-2xl border border-slate-200/80 overflow-x-auto shadow-2xs">
                      <table className="w-full text-xs text-left">
                        <thead className="bg-gradient-to-r from-slate-50 via-indigo-50/50 to-cyan-50/50 text-slate-600 font-semibold border-b border-slate-200/70">
                          <tr>
                            <th className="px-4 py-3">No. Ujian</th>
                            <th className="px-4 py-3">Nama Peserta</th>
                            <th className="px-4 py-3">Kelas</th>
                            <th className="px-4 py-3">Token / Soal</th>
                            <th className="px-4 py-3 text-right">Progres Pengerjaan</th>
                          </tr>
                        </thead>
                        <tbody className="divide-y divide-slate-100">
                          {activePesertaList.slice(0, 5).map((p) => {
                            const answered = Number(p.terjawab ?? 0);
                            const totalQ = Math.max(1, Number(p.XJumSoal || 1));
                            const pct = Math.min(100, Math.round((answered / totalQ) * 100));
                            return (
                              <tr key={p.Urut} className="hover:bg-indigo-50/30 transition-colors">
                                <td className="px-4 py-3 font-mono font-semibold text-indigo-700 tabular-nums">
                                  {p.XNomerUjian}
                                </td>
                                <td className="px-4 py-3 font-semibold text-slate-900">{p.XNamaSiswa}</td>
                                <td className="px-4 py-3 text-slate-600">{p.XKodeKelas}</td>
                                <td className="px-4 py-3 font-mono text-slate-600">
                                  {p.XTokenUjian} ({p.XKodeSoal})
                                </td>
                                <td className="px-4 py-3 text-right">
                                  <div className="inline-flex items-center justify-end gap-2.5">
                                    <div className="w-20 h-2 rounded-full bg-slate-200/80 overflow-hidden hidden sm:block">
                                      <div
                                        className="h-full rounded-full bg-gradient-to-r from-emerald-500 to-cyan-500 cbt-bar-grow"
                                        style={{ width: `${pct}%` }}
                                      />
                                    </div>
                                    <span className="font-bold text-emerald-700 tabular-nums">
                                      {answered} / {p.XJumSoal}
                                    </span>
                                  </div>
                                </td>
                              </tr>
                            );
                          })}
                        </tbody>
                      </table>
                    </div>
                  )}
                </div>

                {/* Vibrant Colorful Quick Navigation Cards */}
                <div className="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-3 pt-1 cbt-fade-up cbt-stagger-4">
                  <button
                    type="button"
                    onClick={() => setTab('daftar_soal')}
                    className="group text-left p-4 rounded-2xl bg-gradient-to-br from-violet-50 via-purple-50/70 to-white hover:from-violet-100/80 hover:to-purple-50 border border-violet-200/80 hover:border-violet-300 transition-all duration-200 hover:-translate-y-0.5 hover:shadow-sm cursor-pointer"
                  >
                    <div className="flex items-center justify-between gap-2">
                      <span className="w-8 h-8 rounded-xl bg-gradient-to-br from-violet-600 to-purple-600 text-white flex items-center justify-center transition-transform duration-200 group-hover:scale-110">
                        <BookOpen className="w-4 h-4" />
                      </span>
                      <ArrowRight className="w-4 h-4 text-violet-500 transition-transform duration-200 group-hover:translate-x-1" />
                    </div>
                    <div className="text-xs font-bold text-slate-900 group-hover:text-violet-800 mt-3">
                      Kelola Bank Soal
                    </div>
                    <div className="text-xs text-slate-600 mt-0.5 tabular-nums">
                      {paketsoal.length} paket &middot; {totalSoalBank} soal
                    </div>
                  </button>

                  <button
                    type="button"
                    onClick={() => setTab('daftar_peserta')}
                    className="group text-left p-4 rounded-2xl bg-gradient-to-br from-indigo-50 via-blue-50/70 to-white hover:from-indigo-100/80 hover:to-blue-50 border border-indigo-200/80 hover:border-indigo-300 transition-all duration-200 hover:-translate-y-0.5 hover:shadow-sm cursor-pointer"
                  >
                    <div className="flex items-center justify-between gap-2">
                      <span className="w-8 h-8 rounded-xl bg-gradient-to-br from-indigo-600 to-blue-600 text-white flex items-center justify-center transition-transform duration-200 group-hover:scale-110">
                        <Users className="w-4 h-4" />
                      </span>
                      <ArrowRight className="w-4 h-4 text-indigo-500 transition-transform duration-200 group-hover:translate-x-1" />
                    </div>
                    <div className="text-xs font-bold text-slate-900 group-hover:text-indigo-800 mt-3">
                      Status &amp; Reset Peserta
                    </div>
                    <div className="text-xs text-slate-600 mt-0.5 tabular-nums">
                      {peserta.length} riwayat sesi tercatat
                    </div>
                  </button>

                  <button
                    type="button"
                    onClick={() => setTab('hasil_peserta')}
                    className="group text-left p-4 rounded-2xl bg-gradient-to-br from-emerald-50 via-teal-50/70 to-white hover:from-emerald-100/80 hover:to-teal-50 border border-emerald-200/80 hover:border-emerald-300 transition-all duration-200 hover:-translate-y-0.5 hover:shadow-sm cursor-pointer"
                  >
                    <div className="flex items-center justify-between gap-2">
                      <span className="w-8 h-8 rounded-xl bg-gradient-to-br from-emerald-600 to-teal-600 text-white flex items-center justify-center transition-transform duration-200 group-hover:scale-110">
                        <Award className="w-4 h-4" />
                      </span>
                      <ArrowRight className="w-4 h-4 text-emerald-500 transition-transform duration-200 group-hover:translate-x-1" />
                    </div>
                    <div className="text-xs font-bold text-slate-900 group-hover:text-emerald-800 mt-3">
                      Hasil &amp; Daftar Nilai
                    </div>
                    <div className="text-xs text-slate-600 mt-0.5 tabular-nums">
                      {nilai.length} nilai ujian tersimpan
                    </div>
                  </button>

                  <button
                    type="button"
                    onClick={() => setTab('analisa')}
                    className="group text-left p-4 rounded-2xl bg-gradient-to-br from-amber-50 via-orange-50/70 to-white hover:from-amber-100/80 hover:to-orange-50 border border-amber-200/80 hover:border-amber-300 transition-all duration-200 hover:-translate-y-0.5 hover:shadow-sm cursor-pointer"
                  >
                    <div className="flex items-center justify-between gap-2">
                      <span className="w-8 h-8 rounded-xl bg-gradient-to-br from-amber-500 to-rose-500 text-white flex items-center justify-center transition-transform duration-200 group-hover:scale-110">
                        <BarChart3 className="w-4 h-4" />
                      </span>
                      <ArrowRight className="w-4 h-4 text-amber-500 transition-transform duration-200 group-hover:translate-x-1" />
                    </div>
                    <div className="text-xs font-bold text-slate-900 group-hover:text-amber-800 mt-3">
                      Analisa Butir Soal
                    </div>
                    <div className="text-xs text-slate-600 mt-0.5">
                      Cek tingkat kesukaran tiap paket
                    </div>
                  </button>
                </div>
              </div>
            );
          })()}

          {/* DAFTAR KELAS */}
          {tab === 'upl_kelas' && (
            <div className="space-y-5">
              {renderSyncBar('Data Kelas')}

              <div className="overflow-x-auto">
                <table className="w-full text-sm text-left">
                  <thead className="bg-slate-50/90 text-slate-500 text-xs font-semibold">
                    <tr>
                      <th className="px-4 py-3 rounded-l-xl">Kode Kelas</th>
                      <th className="px-4 py-3">Tingkat</th>
                      <th className="px-4 py-3">Nama Kelas</th>
                      <th className="px-4 py-3 text-right rounded-r-xl">Aksi</th>
                    </tr>
                  </thead>
                  <tbody className="divide-y divide-slate-100">
                    {kelas.length === 0 ? (
                      <tr>
                        <td colSpan={4} className="px-4 py-10 text-center text-sm text-slate-500">
                          Belum ada data kelas CBT. Klik Sinkronkan Sekarang untuk menarik data kelas.
                        </td>
                      </tr>
                    ) : (
                      kelas.map((k) => (
                        <tr key={k.Urut} className="hover:bg-slate-50/70 transition-colors">
                          <td className="px-4 py-3.5 font-mono text-xs font-semibold text-indigo-700">
                            {k.XKodeKelas}
                          </td>
                          <td className="px-4 py-3.5 text-slate-600">{k.XKodeLevel}</td>
                          <td className="px-4 py-3.5 font-medium text-slate-900">{k.XNamaKelas}</td>
                          <td className="px-4 py-3.5 text-right">
                            <button
                              type="button"
                              onClick={() =>
                                setDeleteConfirm({
                                  title: 'Hapus Kelas CBT',
                                  itemName: `${k.XKodeKelas} — ${k.XNamaKelas || k.XKodeLevel}`,
                                  message: 'Apakah Anda yakin ingin menghapus kelas ini dari daftar CBT?',
                                  onConfirm: async () => {
                                    await apiFetch(`/api/kelas/${k.Urut}`, { method: 'DELETE' });
                                    await loadAll();
                                    flash('Kelas berhasil dihapus.');
                                  },
                                })
                              }
                              className="p-2 text-slate-400 hover:text-rose-600 hover:bg-rose-50 rounded-lg transition-colors cursor-pointer"
                              title="Hapus kelas"
                            >
                              <Trash2 className="w-4 h-4" />
                            </button>
                          </td>
                        </tr>
                      ))
                    )}
                  </tbody>
                </table>
              </div>
            </div>
          )}

          {/* MATA PELAJARAN */}
          {tab === 'upl_mapel' && (
            <div className="space-y-5">
              {renderSyncBar('Mata Pelajaran')}

              <form
                onSubmit={async (e) => {
                  e.preventDefault();
                  await apiFetch('/api/mapel', { method: 'POST', body: JSON.stringify({ ...newMapel, XKodeKelas: 'ALL' }) });
                  setNewMapel({ ...newMapel, XKodeMapel: '', XNamaMapel: '' });
                  await loadAll();
                  flash('Mata pelajaran berhasil ditambahkan.');
                }}
                className="grid grid-cols-2 md:grid-cols-7 gap-3 items-end pb-5 border-b border-slate-100"
              >
                <div>
                  <label className={labelCls}>Kode</label>
                  <input
                    placeholder="MAT-01"
                    value={newMapel.XKodeMapel}
                    onChange={(e) => setNewMapel({ ...newMapel, XKodeMapel: e.target.value.toUpperCase() })}
                    className={inputCls}
                    required
                  />
                </div>
                <div className="col-span-2">
                  <label className={labelCls}>Nama Mata Pelajaran</label>
                  <input
                    placeholder="Matematika"
                    value={newMapel.XNamaMapel}
                    onChange={(e) => setNewMapel({ ...newMapel, XNamaMapel: e.target.value })}
                    className={inputCls}
                    required
                  />
                </div>
                <div>
                  <label className={labelCls}>Bobot UH (%)</label>
                  <input
                    type="number"
                    value={newMapel.XPersenUH}
                    onChange={(e) => setNewMapel({ ...newMapel, XPersenUH: Number(e.target.value) })}
                    className={`${inputCls} tabular-nums`}
                  />
                </div>
                <div>
                  <label className={labelCls}>Bobot UTS (%)</label>
                  <input
                    type="number"
                    value={newMapel.XPersenUTS}
                    onChange={(e) => setNewMapel({ ...newMapel, XPersenUTS: Number(e.target.value) })}
                    className={`${inputCls} tabular-nums`}
                  />
                </div>
                <div>
                  <label className={labelCls}>KKM</label>
                  <input
                    type="number"
                    value={newMapel.XKKM}
                    onChange={(e) => setNewMapel({ ...newMapel, XKKM: Number(e.target.value) })}
                    className={`${inputCls} tabular-nums`}
                  />
                </div>
                <button type="submit" className={primaryBtnCls}>
                  <Plus className="w-4 h-4" /> Tambah
                </button>
              </form>

              <div className="overflow-x-auto">
                <table className="w-full text-sm text-left">
                  <thead className="bg-slate-50/90 text-slate-500 text-xs font-semibold">
                    <tr>
                      <th className="px-4 py-3 rounded-l-xl">Kode</th>
                      <th className="px-4 py-3">Mata Pelajaran</th>
                      <th className="px-4 py-3 text-right">Bobot UH</th>
                      <th className="px-4 py-3 text-right">Bobot UTS</th>
                      <th className="px-4 py-3 text-right">Bobot UAS</th>
                      <th className="px-4 py-3 text-right">KKM</th>
                      <th className="px-4 py-3 text-right rounded-r-xl">Aksi</th>
                    </tr>
                  </thead>
                  <tbody className="divide-y divide-slate-100">
                    {mapel.length === 0 ? (
                      <tr>
                        <td colSpan={7} className="px-4 py-10 text-center text-sm text-slate-500">
                          Belum ada data mata pelajaran CBT.
                        </td>
                      </tr>
                    ) : (
                      mapel.map((m) => (
                        <tr key={m.Urut} className="hover:bg-slate-50/70 transition-colors">
                          <td className="px-4 py-3.5 font-mono text-xs font-semibold text-indigo-700">
                            {m.XKodeMapel}
                          </td>
                          <td className="px-4 py-3.5 font-medium text-slate-900">{m.XNamaMapel}</td>
                          <td className="px-4 py-3.5 text-right text-slate-600 tabular-nums">
                            {m.XPersenUH}%
                          </td>
                          <td className="px-4 py-3.5 text-right text-slate-600 tabular-nums">
                            {m.XPersenUTS}%
                          </td>
                          <td className="px-4 py-3.5 text-right text-slate-600 tabular-nums">
                            {m.XPersenUAS}%
                          </td>
                          <td className="px-4 py-3.5 text-right font-semibold text-slate-900 tabular-nums">
                            {m.XKKM}
                          </td>
                          <td className="px-4 py-3.5 text-right">
                            <button
                              type="button"
                              onClick={() =>
                                setDeleteConfirm({
                                  title: 'Hapus Mata Pelajaran CBT',
                                  itemName: `${m.XKodeMapel} — ${m.XNamaMapel}`,
                                  message: 'Apakah Anda yakin ingin menghapus mata pelajaran CBT ini?',
                                  onConfirm: async () => {
                                    await apiFetch(`/api/mapel/${m.Urut}`, { method: 'DELETE' });
                                    await loadAll();
                                    flash('Mata pelajaran berhasil dihapus.');
                                  },
                                })
                              }
                              className="p-2 text-slate-400 hover:text-rose-600 hover:bg-rose-50 rounded-lg transition-colors cursor-pointer"
                              title="Hapus mata pelajaran"
                            >
                              <Trash2 className="w-4 h-4" />
                            </button>
                          </td>
                        </tr>
                      ))
                    )}
                  </tbody>
                </table>
              </div>
            </div>
          )}

          {/* DAFTAR SISWA */}
          {tab === 'upl_siswa' && (
            <div className="space-y-5">
              {renderSyncBar('Data Siswa')}

              <div className="flex flex-wrap items-center justify-between gap-3">
                <p className="text-xs font-medium text-slate-500 tabular-nums">
                  Menampilkan <strong className="text-slate-800">{filteredSiswaList.length}</strong> dari {siswa.length} peserta
                </p>
                <div className="flex flex-wrap items-center gap-2.5 w-full sm:w-auto">
                  <button
                    type="button"
                    onClick={() => setGenNomerOpen(true)}
                    disabled={siswa.length === 0}
                    className="inline-flex items-center gap-1.5 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold px-3.5 py-2 rounded-xl shadow-xs transition-colors whitespace-nowrap shrink-0 cursor-pointer disabled:opacity-50"
                  >
                    <Wand2 className="w-3.5 h-3.5" />
                    <span>Generate No. Ujian</span>
                  </button>
                  <div className="relative flex-1 sm:w-72">
                    <Search className="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" />
                    <input
                      type="text"
                      value={siswaSearch}
                      onChange={(e) => setSiswaSearch(e.target.value)}
                      placeholder="Cari nama, no. ujian, atau kelas..."
                      className={`${inputCls} pl-9 py-2 text-xs`}
                    />
                  </div>
                </div>
              </div>

              <div className="overflow-x-auto max-h-[540px] overflow-y-auto portal-online-scroll">
                <table className="w-full text-sm text-left">
                  <thead className="bg-slate-50/95 backdrop-blur-xs text-slate-500 text-xs font-semibold sticky top-0">
                    <tr>
                      <th className="px-4 py-3 rounded-l-xl">No. Ujian</th>
                      <th className="px-4 py-3">NIS</th>
                      <th className="px-4 py-3">Nama Peserta</th>
                      <th className="px-4 py-3">L/P</th>
                      <th className="px-4 py-3">Kelas</th>
                      <th className="px-4 py-3 text-right rounded-r-xl">Aksi</th>
                    </tr>
                  </thead>
                  <tbody className="divide-y divide-slate-100">
                    {filteredSiswaList.length === 0 ? (
                      <tr>
                        <td colSpan={6} className="px-4 py-10 text-center text-sm text-slate-500">
                          Tidak ada peserta yang sesuai dengan pencarian.
                        </td>
                      </tr>
                    ) : (
                      filteredSiswaList.map((s) => (
                        <tr key={s.Urut} className="hover:bg-slate-50/70 transition-colors">
                          <td className="px-4 py-3 font-mono text-xs font-semibold text-indigo-700 tabular-nums">
                            {s.XNomerUjian}
                          </td>
                          <td className="px-4 py-3 font-mono text-xs text-slate-600 tabular-nums">{s.XNIK}</td>
                          <td className="px-4 py-3 font-medium text-slate-900">{s.XNamaSiswa}</td>
                          <td className="px-4 py-3 text-slate-600">{s.XJenisKelamin}</td>
                          <td className="px-4 py-3 text-slate-700">{s.XKodeKelas}</td>
                          <td className="px-4 py-3 text-right">
                            <button
                              type="button"
                              onClick={() =>
                                setDeleteConfirm({
                                  title: 'Hapus Peserta CBT',
                                  itemName: `${s.XNamaSiswa} (${s.XNomerUjian} · ${s.XKodeKelas})`,
                                  message: 'Apakah Anda yakin ingin menghapus data peserta ujian ini?',
                                  onConfirm: async () => {
                                    await apiFetch(`/api/siswa/${s.Urut}`, { method: 'DELETE' });
                                    await loadAll();
                                    flash('Peserta berhasil dihapus.');
                                  },
                                })
                              }
                              className="p-1.5 text-slate-400 hover:text-rose-600 hover:bg-rose-50 rounded-lg transition-colors cursor-pointer"
                              title="Hapus peserta"
                            >
                              <Trash2 className="w-4 h-4" />
                            </button>
                          </td>
                        </tr>
                      ))
                    )}
                  </tbody>
                </table>
              </div>
            </div>
          )}

          {/* BANK SOAL GROUP */}
          {(tab === 'daftar_soal' || tab === 'upl_filesoal') && (
            <AdminBankSoal
              tab={tab}
              kelas={kelas}
              mapel={mapel}
              paketsoal={paketsoal}
              tugas={tugas}
              files={files}
              onRefresh={loadAll}
            />
          )}

          {/* SETTING UJIAN & TOKEN */}
          {tab === 'daftar_tesbaru' && (
            <div className="space-y-3.5">
              {/* 4-Column Interactive KPI Filter Strip */}
              <div className="grid grid-cols-2 lg:grid-cols-4 gap-2.5 sm:gap-3">
                {[
                  {
                    key: 'ALL' as const,
                    label: 'Total Jadwal',
                    value: ujianStats.total,
                    pct: ujianStats.total > 0 ? 100 : 8,
                    card: 'from-indigo-50 via-violet-50/70 to-blue-100/60 border-indigo-200/80',
                    iconBg: 'from-indigo-500 to-violet-600',
                    barBg: 'bg-indigo-200/70',
                    barFill: 'from-indigo-500 to-violet-600',
                    titleCls: 'text-indigo-800',
                    ring: 'ring-2 ring-indigo-500 border-indigo-400',
                    Icon: CalendarDays,
                  },
                  {
                    key: 'open' as const,
                    label: 'Aktif · Dibuka',
                    value: ujianStats.open,
                    pct: ujianStats.total > 0 ? Math.max(8, Math.round((ujianStats.open / ujianStats.total) * 100)) : 8,
                    card: 'from-emerald-50 via-teal-50/70 to-cyan-100/60 border-emerald-200/80',
                    iconBg: 'from-emerald-500 to-teal-600',
                    barBg: 'bg-emerald-200/70',
                    barFill: 'from-emerald-500 to-teal-600',
                    titleCls: 'text-emerald-800',
                    ring: 'ring-2 ring-emerald-500 border-emerald-400',
                    Icon: CheckCircle2,
                  },
                  {
                    key: 'upcoming' as const,
                    label: 'Belum Mulai',
                    value: ujianStats.upcoming,
                    pct: ujianStats.total > 0 ? Math.max(8, Math.round((ujianStats.upcoming / ujianStats.total) * 100)) : 8,
                    card: 'from-amber-50 via-orange-50/70 to-yellow-100/60 border-amber-200/80',
                    iconBg: 'from-amber-500 to-orange-600',
                    barBg: 'bg-amber-200/70',
                    barFill: 'from-amber-500 to-orange-600',
                    titleCls: 'text-amber-800',
                    ring: 'ring-2 ring-amber-500 border-amber-400',
                    Icon: Clock,
                  },
                  {
                    key: 'closed' as const,
                    label: 'Berakhir / Nonaktif',
                    value: ujianClosedCount,
                    pct: ujianStats.total > 0 ? Math.max(8, Math.round((ujianClosedCount / ujianStats.total) * 100)) : 8,
                    card: 'from-rose-50 via-pink-50/70 to-red-100/50 border-rose-200/80',
                    iconBg: 'from-rose-500 to-red-600',
                    barBg: 'bg-rose-200/70',
                    barFill: 'from-rose-500 to-red-600',
                    titleCls: 'text-rose-800',
                    ring: 'ring-2 ring-rose-500 border-rose-400',
                    Icon: AlertTriangle,
                  },
                ].map((kpi, idx) => {
                  const KpiIcon = kpi.Icon;
                  const active = ujianStatusFilter === kpi.key;
                  return (
                    <button
                      key={kpi.key}
                      type="button"
                      aria-pressed={active}
                      onClick={() =>
                        setUjianStatusFilter((prev) => (prev === kpi.key && kpi.key !== 'ALL' ? 'ALL' : kpi.key))
                      }
                      className={`text-left bg-gradient-to-br ${kpi.card} border rounded-2xl px-3.5 py-3 shadow-xs hover:shadow-sm transition-all cursor-pointer cbt-fade-up cbt-stagger-${idx + 1} ${
                        active ? kpi.ring : ''
                      }`}
                    >
                      <div className="flex items-start justify-between gap-2">
                        <div className="min-w-0">
                          <div className={`text-xs font-semibold truncate ${kpi.titleCls}`}>{kpi.label}</div>
                          <div className="text-xl font-bold text-slate-900 font-mono tabular-nums mt-0.5">
                            {kpi.value}
                          </div>
                        </div>
                        <span className={`p-2 rounded-xl bg-gradient-to-br ${kpi.iconBg} text-white shadow-xs shrink-0`}>
                          <KpiIcon className="w-4 h-4" />
                        </span>
                      </div>
                      <div className={`mt-2 h-1.5 w-full rounded-full ${kpi.barBg} overflow-hidden`}>
                        <div
                          className={`h-full rounded-full bg-gradient-to-r ${kpi.barFill} cbt-bar-grow`}
                          style={{ width: `${Math.min(100, kpi.pct)}%` }}
                        />
                      </div>
                    </button>
                  );
                })}
              </div>

              {/* Form Card: Aktifkan Jadwal Tes Baru */}
              <form
                onSubmit={async (e) => {
                  e.preventDefault();
                  if (!activeUjianTingkat) {
                    setKelasPickerError('Belum ada tingkat kelas yang tersedia.');
                    return;
                  }
                  if (validSelectedUjianKelas.length === 0) {
                    setKelasPickerError(`Pilih minimal satu kelas pada tingkat ${activeUjianTingkat}.`);
                    setKelasPickerOpen(true);
                    return;
                  }
                  setKelasPickerError('');
                  setUjianScheduleError('');
                  setKelasPickerOpen(false);
                  const startDate = newUjian.XTglUjian || getLocalTodayIso();
                  const startTime = toTimeHmsVal(newUjian.XJamUjian, '07:00:00');
                  const endDate = newUjian.XTglSelesai || startDate;
                  const endTime = toTimeHmsVal(newUjian.XBatasMasuk, '23:59:00');
                  if (`${endDate} ${endTime}` < `${startDate} ${startTime}`) {
                    setUjianScheduleError(
                      'Tanggal dan waktu akhir tidak boleh lebih awal dari tanggal dan waktu mulai.'
                    );
                    return;
                  }
                  try {
                    await apiFetch('/api/ujian', {
                      method: 'POST',
                      body: JSON.stringify({
                        ...newUjian,
                        XTglUjian: startDate,
                        XJamUjian: startTime,
                        XTglSelesai: endDate,
                        XBatasMasuk: endTime,
                        XLevel: activeUjianTingkat,
                        XKodeKelas: validSelectedUjianKelas.join(', '),
                      }),
                    });
                    await loadAll();
                    flash('Jadwal ujian baru berhasil diaktifkan.');
                  } catch (err: any) {
                    setUjianScheduleError(err?.message || 'Gagal menyimpan jadwal ujian.');
                  }
                }}
                className="bg-white border border-orange-200/80 rounded-2xl shadow-sm overflow-visible cbt-fade-up cbt-stagger-2"
              >
                <div className="h-1 bg-gradient-to-r from-rose-500 via-orange-500 to-amber-400 rounded-t-2xl" />
                <div className="px-4 py-2.5 bg-gradient-to-r from-rose-50/85 via-orange-50/55 to-amber-50/45 border-b border-orange-100 flex flex-wrap items-center justify-between gap-2">
                  <div className="flex items-center gap-2.5">
                    <span className="w-7 h-7 rounded-lg bg-gradient-to-br from-rose-500 to-orange-500 text-white flex items-center justify-center shrink-0 shadow-xs">
                      <Plus className="w-4 h-4" />
                    </span>
                    <div>
                      <h3 className="text-sm font-bold text-slate-900">Aktifkan Jadwal Tes &amp; Token Baru</h3>
                      <p className="text-[11px] text-slate-600">Pilih jenis tes, paket soal, sasaran kelas, dan rentang waktu ujian.</p>
                    </div>
                  </div>
                  <span className="text-[11px] font-medium text-orange-800 font-mono tabular-nums">
                    Token otomatis 5 huruf saat diaktifkan
                  </span>
                </div>

                <div className="p-4 space-y-3">
                  <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-2.5 items-end">
                    <div>
                      <label className="block text-[11px] font-semibold text-rose-900 mb-1">Jenis Tes</label>
                      <select
                        value={newUjian.XKodeUjian}
                        onChange={(e) => setNewUjian({ ...newUjian, XKodeUjian: e.target.value })}
                        className="w-full bg-rose-50/35 border border-orange-200/90 px-3 py-2 rounded-xl text-xs sm:text-sm outline-none focus:bg-white focus:border-orange-500 focus:ring-2 focus:ring-orange-100"
                      >
                        {tesTypes.map((t) => (
                          <option key={t.Urut} value={t.XKodeUjian}>
                            {t.XKodeUjian} - {t.XNamaUjian}
                          </option>
                        ))}
                      </select>
                    </div>
                    <div>
                      <label className="block text-[11px] font-semibold text-rose-900 mb-1">Paket Soal</label>
                      <select
                        value={newUjian.XKodeSoal}
                        onChange={(e) => setNewUjian({ ...newUjian, XKodeSoal: e.target.value })}
                        className="w-full bg-rose-50/35 border border-orange-200/90 px-3 py-2 rounded-xl text-xs sm:text-sm outline-none focus:bg-white focus:border-orange-500 focus:ring-2 focus:ring-orange-100"
                      >
                        {paketsoal.map((p) => (
                          <option key={p.Urut} value={p.XKodeSoal}>
                            {p.XKodeSoal}
                          </option>
                        ))}
                      </select>
                    </div>
                    <div>
                      <label className="block text-[11px] font-semibold text-rose-900 mb-1">Tingkat Kelas</label>
                      <select
                        value={activeUjianTingkat}
                        onChange={(e) => {
                          setUjianTingkat(e.target.value);
                          setSelectedUjianKelas([]);
                          setKelasPickerError('');
                          setKelasPickerOpen(false);
                        }}
                        className="w-full bg-rose-50/35 border border-orange-200/90 px-3 py-2 rounded-xl text-xs sm:text-sm outline-none focus:bg-white focus:border-orange-500 focus:ring-2 focus:ring-orange-100"
                        required
                      >
                        {pesertaTingkatList.length === 0 && (
                          <option value="" disabled>
                            Belum ada tingkat
                          </option>
                        )}
                        {pesertaTingkatList.map((lvl) => (
                          <option key={lvl} value={lvl}>
                            {lvl}
                          </option>
                        ))}
                      </select>
                    </div>
                    <div className="relative" ref={kelasPickerRef}>
                      <label className="block text-[11px] font-semibold text-rose-900 mb-1">Kelas Sasaran</label>
                      <button
                        type="button"
                        disabled={!activeUjianTingkat || ujianKelasOptions.length === 0}
                        onClick={() => {
                          setKelasPickerOpen((open) => !open);
                          setKelasPickerError('');
                        }}
                        className={`w-full bg-rose-50/35 border px-3 py-2 rounded-xl text-xs sm:text-sm outline-none focus:bg-white focus:border-orange-500 focus:ring-2 focus:ring-orange-100 flex items-center justify-between gap-2 text-left cursor-pointer disabled:opacity-60 disabled:cursor-not-allowed ${
                          kelasPickerError ? 'border-rose-400 bg-rose-50/70' : 'border-orange-200/90'
                        }`}
                      >
                        <span
                          className={`truncate ${
                            validSelectedUjianKelas.length === 0 ? 'text-slate-400' : 'text-slate-800 font-semibold'
                          }`}
                        >
                          {validSelectedUjianKelas.length === 0
                            ? activeUjianTingkat
                              ? `Pilih Kelas (${activeUjianTingkat})`
                              : 'Pilih Tingkat dulu'
                            : ujianKelasOptions.length > 0 &&
                                validSelectedUjianKelas.length === ujianKelasOptions.length
                              ? `Semua Kelas ${activeUjianTingkat} (${validSelectedUjianKelas.length})`
                              : validSelectedUjianKelas.length === 1
                                ? getKelasDisplayName(validSelectedUjianKelas[0])
                                : `${validSelectedUjianKelas.length} kelas dipilih`}
                        </span>
                        <ChevronDown
                          className={`w-4 h-4 text-orange-500 shrink-0 transition-transform ${
                            kelasPickerOpen ? 'rotate-180' : ''
                          }`}
                        />
                      </button>

                      {kelasPickerOpen && (
                        <div className="absolute z-40 left-0 right-0 mt-1.5 min-w-[220px] bg-white border border-orange-200 rounded-xl shadow-lg overflow-hidden">
                          {ujianKelasOptions.length > 0 && (
                            <div className="flex items-center justify-between gap-2 px-3 py-2 bg-orange-50/70 border-b border-orange-100 text-[11px] font-semibold">
                              <button
                                type="button"
                                onClick={() => {
                                  setSelectedUjianKelas(ujianKelasOptions.map((k) => k.XKodeKelas));
                                  setKelasPickerError('');
                                }}
                                className="text-orange-700 hover:text-orange-900 cursor-pointer"
                              >
                                Pilih Semua ({activeUjianTingkat})
                              </button>
                              <button
                                type="button"
                                onClick={() => setSelectedUjianKelas([])}
                                className="text-slate-500 hover:text-rose-600 cursor-pointer"
                              >
                                Reset
                              </button>
                            </div>
                          )}
                          <div className="max-h-56 overflow-y-auto py-1">
                            {ujianKelasOptions.length === 0 ? (
                              <div className="px-3 py-3 text-xs text-slate-400 text-center">
                                Belum ada kelas pada tingkat ini
                              </div>
                            ) : (
                              ujianKelasOptions.map((k) => {
                                const checked = validSelectedUjianKelas.includes(k.XKodeKelas);
                                return (
                                  <button
                                    key={k.Urut}
                                    type="button"
                                    onClick={() => {
                                      setKelasPickerError('');
                                      setSelectedUjianKelas((prev) =>
                                        prev.includes(k.XKodeKelas)
                                          ? prev.filter((item) => item !== k.XKodeKelas)
                                          : [...prev, k.XKodeKelas]
                                      );
                                    }}
                                    className={`w-full flex items-center gap-2.5 px-3 py-2 text-left text-xs transition-colors cursor-pointer ${
                                      checked
                                        ? 'bg-orange-50 text-orange-900 font-semibold'
                                        : 'text-slate-700 hover:bg-slate-50'
                                    }`}
                                  >
                                    <span
                                      className={`w-4 h-4 rounded-md border flex items-center justify-center shrink-0 transition-colors ${
                                        checked
                                          ? 'bg-gradient-to-br from-rose-500 to-orange-500 border-orange-500 text-white'
                                          : 'border-slate-300 bg-white'
                                      }`}
                                    >
                                      {checked && <Check className="w-3 h-3" />}
                                    </span>
                                    <span className="truncate">{k.XNamaKelas || k.XKodeKelas}</span>
                                  </button>
                                );
                              })
                            )}
                          </div>
                        </div>
                      )}
                    </div>
                  </div>

                  <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-2.5 items-end">
                    <div>
                      <label className="block text-[11px] font-semibold text-orange-900 mb-1">Tanggal Mulai</label>
                      <input
                        type="date"
                        value={newUjian.XTglUjian}
                        onChange={(e) => {
                          const nextStart = e.target.value;
                          setUjianScheduleError('');
                          setNewUjian((prev) => ({
                            ...prev,
                            XTglUjian: nextStart,
                            XTglSelesai:
                              !prev.XTglSelesai ||
                              prev.XTglSelesai === prev.XTglUjian ||
                              prev.XTglSelesai < nextStart
                                ? nextStart
                                : prev.XTglSelesai,
                          }));
                        }}
                        className="w-full bg-orange-50/30 border border-orange-200/90 px-3 py-2 rounded-xl text-xs sm:text-sm tabular-nums outline-none focus:bg-white focus:border-orange-500 focus:ring-2 focus:ring-orange-100"
                        required
                      />
                    </div>
                    <div>
                      <label className="block text-[11px] font-semibold text-orange-900 mb-1">Waktu Mulai</label>
                      <input
                        type="time"
                        value={newUjian.XJamUjian}
                        onChange={(e) => {
                          setUjianScheduleError('');
                          setNewUjian({ ...newUjian, XJamUjian: e.target.value });
                        }}
                        className="w-full bg-orange-50/30 border border-orange-200/90 px-3 py-2 rounded-xl text-xs sm:text-sm tabular-nums outline-none focus:bg-white focus:border-orange-500 focus:ring-2 focus:ring-orange-100"
                        required
                      />
                    </div>
                    <div>
                      <label className="block text-[11px] font-semibold text-orange-900 mb-1">Tanggal Akhir</label>
                      <input
                        type="date"
                        min={newUjian.XTglUjian || undefined}
                        value={newUjian.XTglSelesai}
                        onChange={(e) => {
                          setUjianScheduleError('');
                          setNewUjian({ ...newUjian, XTglSelesai: e.target.value });
                        }}
                        className="w-full bg-orange-50/30 border border-orange-200/90 px-3 py-2 rounded-xl text-xs sm:text-sm tabular-nums outline-none focus:bg-white focus:border-orange-500 focus:ring-2 focus:ring-orange-100"
                        required
                      />
                    </div>
                    <div>
                      <label className="block text-[11px] font-semibold text-orange-900 mb-1">Waktu Akhir</label>
                      <input
                        type="time"
                        value={newUjian.XBatasMasuk}
                        onChange={(e) => {
                          setUjianScheduleError('');
                          setNewUjian({ ...newUjian, XBatasMasuk: e.target.value });
                        }}
                        className="w-full bg-orange-50/30 border border-orange-200/90 px-3 py-2 rounded-xl text-xs sm:text-sm tabular-nums outline-none focus:bg-white focus:border-orange-500 focus:ring-2 focus:ring-orange-100"
                        required
                      />
                    </div>
                    <div>
                      <label className="block text-[11px] font-semibold text-orange-900 mb-1">Durasi</label>
                      <input
                        type="text"
                        value={newUjian.XLamaUjian}
                        onChange={(e) => setNewUjian({ ...newUjian, XLamaUjian: e.target.value })}
                        placeholder="01:00:00"
                        className="w-full bg-orange-50/30 border border-orange-200/90 px-3 py-2 rounded-xl text-xs sm:text-sm font-mono tabular-nums outline-none focus:bg-white focus:border-orange-500 focus:ring-2 focus:ring-orange-100"
                      />
                    </div>
                    <button
                      type="submit"
                      className="inline-flex items-center justify-center gap-1.5 px-4 py-2 bg-gradient-to-r from-rose-600 via-orange-500 to-amber-500 hover:from-rose-700 hover:via-orange-600 hover:to-amber-600 text-white text-xs sm:text-sm font-bold rounded-xl shadow-xs transition-all cursor-pointer whitespace-nowrap"
                    >
                      <Plus className="w-4 h-4 shrink-0" /> Aktifkan Tes
                    </button>
                  </div>

                  {kelasPickerError && (
                    <p className="text-xs font-medium text-rose-600">{kelasPickerError}</p>
                  )}
                  {ujianScheduleError && (
                    <p className="text-xs font-medium text-rose-600">{ujianScheduleError}</p>
                  )}

                  {validSelectedUjianKelas.length > 0 && (
                    <div className="flex flex-wrap items-center gap-1.5 pt-1">
                      <span className="text-[11px] font-medium text-slate-500 mr-1">
                        Target tingkat {activeUjianTingkat} ({validSelectedUjianKelas.length} kelas):
                      </span>
                      {validSelectedUjianKelas.map((code) => (
                        <button
                          key={code}
                          type="button"
                          onClick={() =>
                            setSelectedUjianKelas((prev) => prev.filter((item) => item !== code))
                          }
                          className="inline-flex items-center gap-1 bg-orange-50 hover:bg-rose-50 text-orange-800 hover:text-rose-700 border border-orange-200/80 px-2 py-0.5 rounded-lg text-xs font-semibold transition-colors cursor-pointer"
                          title={`Hapus ${getKelasDisplayName(code)}`}
                        >
                          <span>{getKelasDisplayName(code)}</span>
                          <X className="w-3 h-3" />
                        </button>
                      ))}
                    </div>
                  )}
                </div>
              </form>

              {/* Master Table Card: Daftar Jadwal & Token Ujian */}
              <div className="bg-white border border-indigo-200/80 rounded-2xl shadow-sm overflow-hidden cbt-fade-up cbt-stagger-3">
                <div className="h-1 bg-gradient-to-r from-indigo-500 via-sky-500 to-emerald-500" />
                <div className="px-4 py-3 bg-gradient-to-r from-indigo-50/75 via-sky-50/45 to-emerald-50/35 border-b border-indigo-100 flex flex-col lg:flex-row lg:items-center justify-between gap-2.5">
                  <div className="flex items-center gap-2.5 min-w-0">
                    <span className="w-8 h-8 rounded-xl bg-gradient-to-br from-indigo-500 to-sky-600 text-white flex items-center justify-center shrink-0 shadow-xs">
                      <KeyRound className="w-4 h-4" />
                    </span>
                    <div className="min-w-0">
                      <h3 className="text-sm font-bold text-slate-900">Daftar Jadwal Ujian &amp; Token Aktif</h3>
                      <p className="text-[11px] text-slate-600 truncate">
                        Menampilkan{' '}
                        <span className="font-mono tabular-nums font-semibold text-indigo-800">
                          {filteredUjianList.length}
                        </span>{' '}
                        dari <span className="font-mono tabular-nums font-semibold">{ujian.length}</span> jadwal ujian.
                      </p>
                    </div>
                  </div>

                  <div className="flex flex-wrap items-center gap-2">
                    <div className="inline-flex flex-wrap items-center gap-1 p-1 bg-slate-100/90 border border-slate-200/80 rounded-xl">
                      {(
                        [
                          { id: 'ALL', label: `Semua (${ujianStats.total})`, activeGrad: 'from-indigo-600 to-violet-600' },
                          { id: 'open', label: `Dibuka (${ujianStats.open})`, activeGrad: 'from-emerald-500 to-teal-600' },
                          { id: 'upcoming', label: `Belum Mulai (${ujianStats.upcoming})`, activeGrad: 'from-amber-500 to-orange-500' },
                          { id: 'ended', label: `Berakhir (${ujianStats.ended})`, activeGrad: 'from-rose-500 to-red-600' },
                          { id: 'inactive', label: `Nonaktif (${ujianStats.inactive})`, activeGrad: 'from-slate-600 to-slate-700' },
                        ] as const
                      ).map((ft) => {
                        const isActive = ujianStatusFilter === ft.id;
                        return (
                          <button
                            key={ft.id}
                            type="button"
                            onClick={() => setUjianStatusFilter(ft.id)}
                            className={`px-2.5 py-1 text-xs font-semibold rounded-lg transition-all cursor-pointer whitespace-nowrap shrink-0 ${
                              isActive
                                ? `bg-gradient-to-r ${ft.activeGrad} text-white shadow-xs`
                                : 'text-slate-600 hover:bg-white/80 hover:text-slate-900'
                            }`}
                          >
                            {ft.label}
                          </button>
                        );
                      })}
                    </div>

                    <div className="relative w-full sm:w-56">
                      <Search className="w-3.5 h-3.5 text-indigo-500 absolute left-2.5 top-1/2 -translate-y-1/2 pointer-events-none" />
                      <input
                        type="text"
                        value={ujianSearch}
                        onChange={(e) => setUjianSearch(e.target.value)}
                        placeholder="Cari paket, mapel, token..."
                        aria-label="Cari jadwal ujian"
                        className="w-full pl-8 pr-7 py-1.5 text-xs bg-white border border-indigo-200/90 rounded-lg outline-none focus:ring-2 focus:ring-indigo-400 text-slate-800 placeholder:text-slate-400"
                      />
                      {ujianSearch && (
                        <button
                          type="button"
                          onClick={() => setUjianSearch('')}
                          aria-label="Bersihkan pencarian"
                          className="absolute right-2 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 cursor-pointer"
                        >
                          <X className="w-3.5 h-3.5" />
                        </button>
                      )}
                    </div>
                  </div>
                </div>

                <div className="overflow-x-auto">
                  <table className="w-full text-xs sm:text-sm text-left">
                    <thead>
                      <tr className="border-b border-indigo-100 bg-gradient-to-r from-indigo-50/70 via-sky-50/60 to-emerald-50/45 text-[11px] font-semibold text-indigo-950">
                        <th className="py-2.5 px-3">Jenis</th>
                        <th className="py-2.5 px-3">Paket &amp; Mapel</th>
                        <th className="py-2.5 px-3">Kelas Sasaran</th>
                        <th className="py-2.5 px-3">Jadwal &amp; Durasi</th>
                        <th className="py-2.5 px-3">Token</th>
                        <th className="py-2.5 px-3">Status</th>
                        <th className="py-2.5 px-3 text-right">Aksi</th>
                      </tr>
                    </thead>
                    <tbody className="divide-y divide-slate-100">
                      {filteredUjianList.length === 0 ? (
                        <tr>
                          <td
                            colSpan={7}
                            className="px-4 py-10 text-center text-xs text-slate-500 bg-gradient-to-r from-indigo-50/30 via-slate-50/40 to-emerald-50/30"
                          >
                            {ujian.length === 0
                              ? 'Belum ada jadwal ujian dibuat.'
                              : 'Tidak ada jadwal ujian yang sesuai dengan filter atau pencarian.'}
                          </td>
                        </tr>
                      ) : (
                        filteredUjianList.map((u) => {
                          const badge = getUjianScheduleBadge(u);
                          const tok = String(u.XTokenUjian || '').trim();
                          const isCopied = copiedToken === tok && tok !== '';
                          const typeUpper = String(u.XKodeUjian || '').toUpperCase();
                          const typeColor =
                            typeUpper.includes('UAS') || typeUpper.includes('PAT')
                              ? 'text-rose-700'
                              : typeUpper.includes('UTS') || typeUpper.includes('PTS')
                              ? 'text-indigo-700'
                              : 'text-sky-700';
                          const rowHover =
                            badge.state === 'open'
                              ? 'hover:bg-emerald-50/45'
                              : badge.state === 'upcoming'
                              ? 'hover:bg-amber-50/45'
                              : badge.state === 'ended'
                              ? 'hover:bg-rose-50/40'
                              : 'hover:bg-slate-50/80';

                          return (
                            <tr key={u.Urut} className={`${rowHover} transition-colors`}>
                              <td className="py-2.5 px-3 whitespace-nowrap">
                                <span className={`font-bold text-xs sm:text-[13px] ${typeColor}`}>
                                  {u.XKodeUjian}
                                </span>
                              </td>
                              <td className="py-2.5 px-3">
                                <div className="font-mono text-xs font-bold text-slate-900">
                                  {u.XKodeSoal}
                                </div>
                                <div className="text-[11px] text-slate-500">
                                  {mapel.find((m) => m.XKodeMapel === u.XKodeMapel)?.XNamaMapel || u.XKodeMapel}
                                </div>
                              </td>
                              <td className="py-2.5 px-3 text-xs text-slate-700 max-w-[210px]">
                                {formatTargetKelasText(u.XKodeKelas)}
                              </td>
                              <td className="py-2.5 px-3 text-[11px] sm:text-xs text-slate-600 tabular-nums space-y-0.5 whitespace-nowrap">
                                <div>
                                  <span className="text-slate-400">Mulai:</span>{' '}
                                  <span className="font-semibold text-slate-800">
                                    {formatDateId(u.XTglUjian)} · {toTimeInputVal(u.XJamUjian, '07:00')}
                                  </span>
                                </div>
                                <div>
                                  <span className="text-slate-400">Akhir:</span>{' '}
                                  <span className="font-semibold text-slate-800">
                                    {formatDateId(u.XTglSelesai || u.XTglUjian)} ·{' '}
                                    {toTimeInputVal(u.XBatasMasuk, '23:59')}
                                  </span>
                                </div>
                                <div className="text-[11px] text-indigo-700 font-mono font-medium">
                                  Durasi {u.XLamaUjian}
                                </div>
                              </td>
                              <td className="py-2.5 px-3 whitespace-nowrap">
                                <div className="inline-flex items-center gap-1.5">
                                  <span className="font-mono font-extrabold text-sm tracking-widest text-amber-900 bg-gradient-to-r from-amber-100 to-orange-100 border border-amber-200/90 px-2.5 py-1 rounded-lg tabular-nums">
                                    {u.XTokenUjian}
                                  </span>
                                  <button
                                    type="button"
                                    onClick={() => handleCopyToken(tok)}
                                    title={isCopied ? 'Token disalin' : 'Salin token'}
                                    aria-label={`Salin token ${tok}`}
                                    className={`p-1.5 rounded-lg border transition-colors cursor-pointer ${
                                      isCopied
                                        ? 'bg-emerald-600 border-emerald-600 text-white'
                                        : 'bg-white hover:bg-amber-50 border-amber-200/80 text-amber-700'
                                    }`}
                                  >
                                    {isCopied ? <Check className="w-3.5 h-3.5" /> : <Copy className="w-3.5 h-3.5" />}
                                  </button>
                                </div>
                              </td>
                              <td className="py-2.5 px-3 whitespace-nowrap">
                                <span className={`text-xs font-bold ${badge.cls}`}>{badge.label}</span>
                              </td>
                              <td className="py-2.5 px-3 text-right whitespace-nowrap">
                                <div className="inline-flex items-center gap-1">
                                  <button
                                    type="button"
                                    onClick={() => {
                                      const existingParsed = parseTargetKelasList(u.XKodeKelas);
                                      const firstMatched =
                                        existingParsed.length > 0 && !existingParsed.includes('ALL')
                                          ? kelas.find((k) => k.XKodeKelas === existingParsed[0])
                                          : null;
                                      const resolvedTingkat =
                                        (firstMatched ? getClassTingkat(firstMatched) : '') ||
                                        (pesertaTingkatList.includes(u.XLevel) ? u.XLevel : '') ||
                                        (pesertaTingkatList[0] || '');
                                      const resolvedCodes = existingParsed.includes('ALL')
                                        ? kelas
                                            .filter((k) => getClassTingkat(k) === resolvedTingkat)
                                            .map((k) => k.XKodeKelas)
                                        : existingParsed;
                                      setEditUjianError('');
                                      setEditUjianModal({
                                        Urut: u.Urut,
                                        XKodeSoal: u.XKodeSoal,
                                        XKodeUjian: u.XKodeUjian || 'UH',
                                        XTglUjian: u.XTglUjian || getLocalTodayIso(),
                                        XJamUjian: toTimeInputVal(u.XJamUjian, '07:00'),
                                        XTglSelesai: (u.XTglSelesai || '').trim() || u.XTglUjian || getLocalTodayIso(),
                                        XBatasMasuk: toTimeInputVal(u.XBatasMasuk, '23:59'),
                                        XLamaUjian: u.XLamaUjian || '01:00:00',
                                        XSesi: Number(u.XSesi || 1),
                                        tingkat: resolvedTingkat,
                                        kelasCodes: resolvedCodes,
                                      });
                                    }}
                                    className="px-2.5 py-1.5 bg-indigo-50 hover:bg-indigo-600 text-indigo-700 hover:text-white border border-indigo-200/80 text-xs font-semibold rounded-lg transition-colors cursor-pointer"
                                  >
                                    Edit
                                  </button>
                                  <button
                                    type="button"
                                    onClick={async () => {
                                      await apiFetch(`/api/ujian/${u.Urut}/token`, { method: 'POST' });
                                      await loadAll();
                                      flash('Token baru berhasil dibuat.');
                                    }}
                                    className="inline-flex items-center gap-1 bg-amber-50 hover:bg-amber-500 text-amber-800 hover:text-white border border-amber-200/80 text-xs font-semibold px-2.5 py-1.5 rounded-lg transition-colors cursor-pointer"
                                    title="Acak Token Baru"
                                  >
                                    <RefreshCw className="w-3 h-3" /> Token
                                  </button>
                                  <button
                                    type="button"
                                    onClick={async () => {
                                      await apiFetch(`/api/ujian/${u.Urut}`, {
                                        method: 'PUT',
                                        body: JSON.stringify({ XStatusUjian: u.XStatusUjian === '1' ? '9' : '1' }),
                                      });
                                      await loadAll();
                                    }}
                                    className={`text-xs font-semibold px-2.5 py-1.5 rounded-lg border transition-colors cursor-pointer ${
                                      u.XStatusUjian === '1'
                                        ? 'bg-slate-50 hover:bg-slate-700 text-slate-700 hover:text-white border-slate-200'
                                        : 'bg-emerald-50 hover:bg-emerald-600 text-emerald-700 hover:text-white border-emerald-200'
                                    }`}
                                  >
                                    {u.XStatusUjian === '1' ? 'Tutup' : 'Aktifkan'}
                                  </button>
                                  <button
                                    type="button"
                                    onClick={() =>
                                      setDeleteConfirm({
                                        title: 'Hapus Jadwal Ujian',
                                        itemName: `Token ${u.XTokenUjian} · ${u.XKodeSoal} (${formatTargetKelasText(u.XKodeKelas)})`,
                                        message: 'Apakah Anda yakin ingin menghapus jadwal ujian ini?',
                                        onConfirm: async () => {
                                          await apiFetch(`/api/ujian/${u.Urut}`, { method: 'DELETE' });
                                          await loadAll();
                                          flash('Jadwal ujian dihapus.');
                                        },
                                      })
                                    }
                                    className="p-1.5 text-rose-600 bg-rose-50 hover:bg-rose-600 hover:text-white border border-rose-200/80 rounded-lg transition-colors cursor-pointer"
                                    title="Hapus jadwal"
                                  >
                                    <Trash2 className="w-3.5 h-3.5" />
                                  </button>
                                </div>
                              </td>
                            </tr>
                          );
                        })
                      )}
                    </tbody>
                  </table>
                </div>
              </div>
            </div>
          )}

          {/* STATUS PESERTA & RESET LOGIN */}
          {tab === 'daftar_peserta' && (() => {
            const donePct = pesertaStats.total > 0 ? Math.round((pesertaStats.done / pesertaStats.total) * 100) : 0;
            const workPct = pesertaStats.total > 0 ? Math.round((pesertaStats.working / pesertaStats.total) * 100) : 0;
            const idlePct = Math.max(0, 100 - donePct - workPct);

            return (
              <div className="space-y-4">
                {/* 4 Jewel KPI Cards */}
                <div className="cbt-fade-up cbt-stagger-1 grid grid-cols-2 lg:grid-cols-4 gap-3.5">
                  <div className="relative overflow-hidden rounded-2xl border border-indigo-200/80 bg-gradient-to-br from-indigo-50/90 via-white to-blue-50/50 shadow-xs hover:-translate-y-0.5 hover:shadow-md transition-all">
                    <div className="h-1.5 w-full bg-gradient-to-r from-indigo-500 to-blue-600" />
                    <div className="p-4 flex items-center gap-3.5">
                      <div className="w-11 h-11 rounded-2xl bg-gradient-to-br from-indigo-500 to-blue-600 text-white flex items-center justify-center shadow-sm shadow-indigo-200 shrink-0">
                        <Users className="w-5 h-5" />
                      </div>
                      <div className="min-w-0">
                        <div className="text-2xl font-extrabold font-mono tabular-nums text-indigo-900 leading-none">
                          {pesertaStats.total}
                        </div>
                        <div className="text-xs font-semibold text-slate-600 mt-1">Total Peserta</div>
                      </div>
                    </div>
                  </div>

                  <div className="relative overflow-hidden rounded-2xl border border-amber-200/80 bg-gradient-to-br from-amber-50/90 via-white to-orange-50/50 shadow-xs hover:-translate-y-0.5 hover:shadow-md transition-all">
                    <div className="h-1.5 w-full bg-gradient-to-r from-amber-400 to-orange-500" />
                    <div className="p-4 flex items-center gap-3.5">
                      <div className="w-11 h-11 rounded-2xl bg-gradient-to-br from-amber-500 to-orange-500 text-white flex items-center justify-center shadow-sm shadow-amber-200 shrink-0">
                        <Activity className="w-5 h-5" />
                      </div>
                      <div className="min-w-0">
                        <div className="text-2xl font-extrabold font-mono tabular-nums text-amber-900 leading-none">
                          {pesertaStats.working}
                        </div>
                        <div className="text-xs font-semibold text-slate-600 mt-1">Mengerjakan</div>
                      </div>
                    </div>
                  </div>

                  <div className="relative overflow-hidden rounded-2xl border border-emerald-200/80 bg-gradient-to-br from-emerald-50/90 via-white to-teal-50/50 shadow-xs hover:-translate-y-0.5 hover:shadow-md transition-all">
                    <div className="h-1.5 w-full bg-gradient-to-r from-emerald-500 to-teal-500" />
                    <div className="p-4 flex items-center gap-3.5">
                      <div className="w-11 h-11 rounded-2xl bg-gradient-to-br from-emerald-500 to-teal-600 text-white flex items-center justify-center shadow-sm shadow-emerald-200 shrink-0">
                        <CheckCircle2 className="w-5 h-5" />
                      </div>
                      <div className="min-w-0">
                        <div className="text-2xl font-extrabold font-mono tabular-nums text-emerald-900 leading-none">
                          {pesertaStats.done}
                        </div>
                        <div className="text-xs font-semibold text-slate-600 mt-1">Selesai</div>
                      </div>
                    </div>
                  </div>

                  <div className="relative overflow-hidden rounded-2xl border border-sky-200/80 bg-gradient-to-br from-sky-50/90 via-white to-slate-50/70 shadow-xs hover:-translate-y-0.5 hover:shadow-md transition-all">
                    <div className="h-1.5 w-full bg-gradient-to-r from-sky-400 to-slate-400" />
                    <div className="p-4 flex items-center gap-3.5">
                      <div className="w-11 h-11 rounded-2xl bg-gradient-to-br from-sky-500 to-slate-600 text-white flex items-center justify-center shadow-sm shadow-sky-200 shrink-0">
                        <Clock className="w-5 h-5" />
                      </div>
                      <div className="min-w-0">
                        <div className="text-2xl font-extrabold font-mono tabular-nums text-slate-800 leading-none">
                          {pesertaStats.idle}
                        </div>
                        <div className="text-xs font-semibold text-slate-600 mt-1">Belum Ujian</div>
                      </div>
                    </div>
                  </div>
                </div>

                {/* Filter & Distribusi Card */}
                <div className="cbt-fade-up cbt-stagger-2 relative overflow-hidden bg-white border border-blue-100/90 rounded-3xl shadow-sm">
                  <div aria-hidden="true" className="h-1.5 w-full bg-gradient-to-r from-cyan-500 via-blue-500 to-emerald-500" />
                  <div className="p-4 sm:p-5 space-y-3.5">
                    <div className="flex flex-col xl:flex-row xl:items-center justify-between gap-3">
                      <div className="flex flex-wrap items-center gap-2.5">
                        <div className="flex items-center gap-2">
                          <label className="text-xs font-bold text-slate-700">Tingkat</label>
                          <select
                            value={activePesertaTingkat}
                            onChange={(e) => {
                              const nextLvl = e.target.value;
                              setPesertaTingkat(nextLvl);
                              const nextClasses = kelas.filter((k) => getClassTingkat(k) === nextLvl);
                              setPesertaKelas(nextClasses[0]?.XKodeKelas || '');
                            }}
                            className="bg-cyan-50/40 focus:bg-white border border-cyan-200 focus:border-blue-500 focus:ring-2 focus:ring-blue-100 rounded-xl px-3 py-2 text-xs font-semibold text-slate-800 outline-none transition-all"
                          >
                            {pesertaTingkatList.length === 0 && (
                              <option value="" disabled>
                                Belum ada tingkat
                              </option>
                            )}
                            {pesertaTingkatList.map((lvl) => (
                              <option key={lvl} value={lvl}>
                                {lvl}
                              </option>
                            ))}
                          </select>
                        </div>

                        <div className="flex items-center gap-2">
                          <label className="text-xs font-bold text-slate-700">Kelas</label>
                          <select
                            value={activePesertaKelas}
                            onChange={(e) => setPesertaKelas(e.target.value)}
                            className="bg-cyan-50/40 focus:bg-white border border-cyan-200 focus:border-blue-500 focus:ring-2 focus:ring-blue-100 rounded-xl px-3 py-2 text-xs font-semibold text-slate-800 outline-none transition-all"
                          >
                            {pesertaKelasOptions.length === 0 && (
                              <option value="" disabled>
                                Belum ada kelas
                              </option>
                            )}
                            {pesertaKelasOptions.map((k) => (
                              <option key={k.Urut} value={k.XKodeKelas}>
                                {k.XNamaKelas || k.XKodeKelas}
                              </option>
                            ))}
                          </select>
                        </div>

                        <div className="inline-flex flex-wrap items-center p-1 rounded-xl bg-slate-100/90 border border-slate-200/80 gap-1">
                          {(
                            [
                              { key: 'ALL', label: 'Semua', active: 'from-blue-600 to-indigo-600' },
                              { key: 'Mengerjakan', label: 'Mengerjakan', active: 'from-amber-500 to-orange-500' },
                              { key: 'Selesai', label: 'Selesai', active: 'from-emerald-500 to-teal-600' },
                              { key: 'Belum Ujian', label: 'Belum Ujian', active: 'from-slate-500 to-slate-700' },
                            ] as const
                          ).map((opt) => {
                            const active = pesertaStatusFilter === opt.key;
                            return (
                              <button
                                key={opt.key}
                                type="button"
                                onClick={() => setPesertaStatusFilter(opt.key)}
                                className={`px-3 py-1.5 rounded-lg text-xs font-bold whitespace-nowrap shrink-0 transition-all cursor-pointer ${
                                  active
                                    ? `bg-gradient-to-r ${opt.active} text-white shadow-xs`
                                    : 'text-slate-600 hover:text-slate-900 hover:bg-white/70'
                                }`}
                              >
                                {opt.label}
                              </button>
                            );
                          })}
                        </div>
                      </div>

                      <div className="relative w-full xl:w-72">
                        <Search className="w-4 h-4 text-blue-500 absolute left-3 top-1/2 -translate-y-1/2" />
                        <input
                          type="text"
                          value={pesertaSearch}
                          onChange={(e) => setPesertaSearch(e.target.value)}
                          placeholder="Cari nama, no. ujian, token..."
                          className="w-full pl-9 pr-3.5 py-2 text-xs font-medium border border-blue-200 rounded-xl bg-sky-50/30 focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                        />
                      </div>
                    </div>

                    {/* Stacked Progress Distribution Bar */}
                    {pesertaStats.total > 0 && (
                      <div className="space-y-1.5 pt-1">
                        <div className="h-2.5 w-full rounded-full bg-slate-100 overflow-hidden flex">
                          {donePct > 0 && (
                            <div
                              className="cbt-bar-grow h-full bg-gradient-to-r from-emerald-500 to-teal-500"
                              style={{ width: `${donePct}%` }}
                              title={`Selesai: ${pesertaStats.done} (${donePct}%)`}
                            />
                          )}
                          {workPct > 0 && (
                            <div
                              className="cbt-bar-grow h-full bg-gradient-to-r from-amber-400 to-orange-500"
                              style={{ width: `${workPct}%` }}
                              title={`Mengerjakan: ${pesertaStats.working} (${workPct}%)`}
                            />
                          )}
                          {idlePct > 0 && (
                            <div
                              className="h-full bg-slate-200"
                              style={{ width: `${idlePct}%` }}
                              title={`Belum Ujian: ${pesertaStats.idle}`}
                            />
                          )}
                        </div>
                        <div className="flex flex-wrap items-center justify-between gap-2 text-[11px] font-medium text-slate-600">
                          <span className="inline-flex flex-wrap items-center gap-x-3 gap-y-1">
                            <span className="inline-flex items-center gap-1.5">
                              <span className="w-2.5 h-2.5 rounded-full bg-emerald-500" />
                              Selesai <strong className="font-mono tabular-nums text-emerald-700">{donePct}%</strong>
                            </span>
                            <span className="inline-flex items-center gap-1.5">
                              <span className="w-2.5 h-2.5 rounded-full bg-amber-500" />
                              Mengerjakan <strong className="font-mono tabular-nums text-amber-700">{workPct}%</strong>
                            </span>
                            <span className="inline-flex items-center gap-1.5">
                              <span className="w-2.5 h-2.5 rounded-full bg-slate-300" />
                              Belum Ujian <strong className="font-mono tabular-nums text-slate-700">{pesertaStats.idle}</strong>
                            </span>
                          </span>
                          <span className="font-mono tabular-nums text-slate-500">
                            Menampilkan <strong className="text-blue-700">{pesertaFilteredRows.length}</strong> / {pesertaStats.total} peserta
                            {activePesertaKelas ? ` · ${activePesertaKelas}` : ''}
                          </span>
                        </div>
                      </div>
                    )}
                  </div>
                </div>

                {/* Colorful Table Card */}
                <div className="cbt-fade-up cbt-stagger-3 relative overflow-hidden bg-white border border-blue-100/90 rounded-3xl shadow-sm">
                  <div aria-hidden="true" className="h-1.5 w-full bg-gradient-to-r from-blue-500 via-cyan-500 to-teal-500" />
                  <div className="p-4 sm:p-5">
                    <div className="overflow-x-auto border border-blue-100 rounded-2xl bg-white">
                      <table className="w-full text-sm text-left border-collapse">
                        <thead>
                          <tr className="bg-gradient-to-r from-cyan-600 via-blue-600 to-indigo-600 text-white text-xs font-bold">
                            <th className="px-4 py-3 whitespace-nowrap">No. Ujian</th>
                            <th className="px-4 py-3 whitespace-nowrap">Nama Peserta</th>
                            <th className="px-3 py-3 whitespace-nowrap">Kelas</th>
                            <th className="px-3 py-3 whitespace-nowrap">Soal</th>
                            <th className="px-3 py-3 whitespace-nowrap">Token</th>
                            <th className="px-3 py-3 whitespace-nowrap">Progres</th>
                            <th className="px-3 py-3 whitespace-nowrap">Status</th>
                            <th className="px-4 py-3 text-right whitespace-nowrap">Aksi</th>
                          </tr>
                        </thead>
                        <tbody className="divide-y divide-slate-100 text-xs">
                          {pesertaFilteredRows.length === 0 ? (
                            <tr>
                              <td colSpan={8} className="px-4 py-12 text-center text-sm text-slate-500">
                                Belum ada data peserta yang sesuai untuk filter ini.
                              </td>
                            </tr>
                          ) : (
                            pesertaFilteredRows.map(({ student, attempt, status, progress, pct, token, soal }) => {
                              const rowCls =
                                status === 'Mengerjakan'
                                  ? 'bg-amber-50/45 hover:bg-amber-50/85 transition-colors'
                                  : status === 'Selesai'
                                  ? 'bg-emerald-50/45 hover:bg-emerald-50/85 transition-colors'
                                  : 'even:bg-slate-50/45 hover:bg-sky-50/55 transition-colors';
                              const barColor =
                                status === 'Selesai'
                                  ? 'from-emerald-500 to-teal-500'
                                  : 'from-amber-400 to-orange-500';
                              return (
                                <tr key={student.Urut} className={rowCls}>
                                  <td className="px-4 py-3 font-mono text-xs font-extrabold text-indigo-700 tabular-nums whitespace-nowrap">
                                    {student.XNomerUjian}
                                  </td>
                                  <td className="px-4 py-3">
                                    <div className="flex items-center gap-2.5">
                                      <span
                                        className={`w-2.5 h-2.5 rounded-full shrink-0 ${
                                          status === 'Selesai'
                                            ? 'bg-emerald-500'
                                            : status === 'Mengerjakan'
                                            ? 'bg-amber-500'
                                            : 'bg-slate-300'
                                        }`}
                                      />
                                      <span className="font-bold text-slate-900">{student.XNamaSiswa}</span>
                                    </div>
                                  </td>
                                  <td className="px-3 py-3 text-slate-700 font-semibold whitespace-nowrap">
                                    {student.XKodeKelas || '-'}
                                  </td>
                                  <td className="px-3 py-3 font-mono text-slate-600 whitespace-nowrap">
                                    {soal || '-'}
                                  </td>
                                  <td className="px-3 py-3 whitespace-nowrap">
                                    {token && token !== '-' ? (
                                      <span className="inline-flex items-center px-2 py-0.5 rounded-lg bg-amber-100/80 border border-amber-200 font-mono text-[11px] font-extrabold text-amber-900 tracking-wider tabular-nums">
                                        {token}
                                      </span>
                                    ) : (
                                      <span className="text-slate-400">-</span>
                                    )}
                                  </td>
                                  <td className="px-3 py-3 whitespace-nowrap">
                                    {attempt ? (
                                      <div className="w-24 space-y-1">
                                        <div className="flex items-center justify-between text-[11px] font-mono tabular-nums">
                                          <strong className="text-slate-800">{progress}</strong>
                                          <span className="text-slate-500">{pct}%</span>
                                        </div>
                                        <div className="h-1.5 w-full rounded-full bg-slate-200/80 overflow-hidden">
                                          <div
                                            className={`h-full rounded-full bg-gradient-to-r ${barColor}`}
                                            style={{ width: `${pct}%` }}
                                          />
                                        </div>
                                      </div>
                                    ) : (
                                      <span className="text-slate-400 font-mono">-</span>
                                    )}
                                  </td>
                                  <td className="px-3 py-3 whitespace-nowrap">
                                    <span
                                      className={`inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-[11px] font-bold border ${
                                        status === 'Mengerjakan'
                                          ? 'bg-gradient-to-r from-amber-50 to-orange-50 text-amber-800 border-amber-200'
                                          : status === 'Selesai'
                                          ? 'bg-gradient-to-r from-emerald-50 to-teal-50 text-emerald-800 border-emerald-200'
                                          : 'bg-slate-100/90 text-slate-500 border-slate-200'
                                      }`}
                                    >
                                      {status === 'Selesai' && <CheckCircle2 className="w-3 h-3 text-emerald-600" />}
                                      {status === 'Mengerjakan' && <Activity className="w-3 h-3 text-amber-600" />}
                                      {status === 'Belum Ujian' && <Clock className="w-3 h-3 text-slate-400" />}
                                      {status}
                                    </span>
                                  </td>
                                  <td className="px-4 py-3 text-right whitespace-nowrap">
                                    <div className="inline-flex items-center gap-1.5">
                                      {attempt && attempt.XStatusUjian === '1' && (
                                        <button
                                          type="button"
                                          onClick={async () => {
                                            await apiFetch(`/api/peserta/${attempt.Urut}/finish`, { method: 'POST' });
                                            await loadAll();
                                            flash(`Peserta ${student.XNomerUjian} diselesaikan.`);
                                          }}
                                          className="bg-gradient-to-r from-emerald-500 to-teal-600 hover:from-emerald-600 hover:to-teal-700 text-white text-[11px] font-bold px-3 py-1.5 rounded-lg shadow-xs whitespace-nowrap transition-all cursor-pointer"
                                        >
                                          Selesai
                                        </button>
                                      )}
                                      {attempt && (
                                        <button
                                          type="button"
                                          onClick={() =>
                                            setDeleteConfirm({
                                              title: 'Reset Sesi Peserta Ujian',
                                              itemName: `${student.XNamaSiswa} (${student.XNomerUjian} · Token ${attempt.XTokenUjian})`,
                                              message: 'Apakah Anda yakin ingin mereset status login / sesi peserta ujian ini?',
                                              warningText: 'Data sesi peserta yang sedang berlangsung akan dihapus sehingga peserta harus masuk kembali.',
                                              confirmLabel: 'Ya, Reset',
                                              onConfirm: async () => {
                                                await apiFetch(`/api/peserta/${attempt.Urut}/reset`, { method: 'POST' });
                                                await loadAll();
                                                flash(`Login peserta ${student.XNomerUjian} berhasil direset.`);
                                              },
                                            })
                                          }
                                          className="bg-rose-50 hover:bg-rose-600 hover:text-white text-rose-700 border border-rose-200 text-[11px] font-bold px-3 py-1.5 rounded-lg whitespace-nowrap transition-all cursor-pointer"
                                        >
                                          Reset
                                        </button>
                                      )}
                                      {!attempt && (
                                        <span className="text-[11px] text-slate-400 italic">Belum mulai</span>
                                      )}
                                    </div>
                                  </td>
                                </tr>
                              );
                            })
                          )}
                        </tbody>
                      </table>
                    </div>
                  </div>
                </div>
              </div>
            );
          })()}

          {/* CETAK & ANALISA GROUP */}
          {(tab === 'cetak_kartu' ||
            tab === 'cetak_absen' ||
            tab === 'berita_acara' ||
            tab === 'hasil_peserta' ||
            tab === 'analisa') && (
            <AdminPrintAndAnalisa
              tab={tab}
              school={school}
              stsSettings={stsSettings}
              loginLogoUrl={loginLogoUrl}
              activeAcademicYear={activeYear}
              kelas={kelas}
              mapel={mapel}
              siswa={siswa}
              paketsoal={paketsoal}
              ujian={ujian}
              nilai={nilai}
              onRefresh={loadAll}
            />
          )}
            </>
          )}
        </main>
      </div>

      {genNomerOpen && (() => {
        const compactCls = (raw: string) =>
          String(raw || 'UMUM')
            .toUpperCase()
            .replace(/\b(MERDEKA|KELAS|KLS|REGULER|UNGGULAN)\b/g, '')
            .replace(/[^A-Z0-9]/g, '') || 'UMUM';
        const targetList = siswa
          .filter(
            (s) =>
              genNomerForm.targetKelas === 'ALL' ||
              String(s.XKodeKelas || '').trim().toUpperCase() === genNomerForm.targetKelas.toUpperCase()
          )
          .sort((a, b) => {
            if (genNomerForm.sortBy === 'nama') {
              return String(a.XNamaSiswa || '').localeCompare(String(b.XNamaSiswa || ''), 'id', { numeric: true });
            }
            if (genNomerForm.sortBy === 'nis') {
              return String(a.XNIK || '').localeCompare(String(b.XNIK || ''), 'id', { numeric: true });
            }
            const ck = String(a.XKodeKelas || '').localeCompare(String(b.XKodeKelas || ''), 'id', { numeric: true });
            return ck !== 0
              ? ck
              : String(a.XNamaSiswa || '').localeCompare(String(b.XNamaSiswa || ''), 'id', { numeric: true });
          });
        const prefixVal = genNomerForm.prefix.trim().toUpperCase();
        const startVal = Math.max(1, Number(genNomerForm.startNumber) || 1);
        const digitVal = Math.max(2, Math.min(6, Number(genNomerForm.digits) || 3));
        const clsCounters = new Map<string, number>();
        let gSeq = startVal;
        const previewRows = targetList.slice(0, 3).map((stu) => {
          let code = '';
          if (genNomerForm.mode === 'per_kelas') {
            const kKey = String(stu.XKodeKelas || 'UMUM').trim().toUpperCase();
            const seq = clsCounters.get(kKey) ?? startVal;
            code = `${prefixVal}${compactCls(stu.XKodeKelas || 'UMUM')}-${String(seq).padStart(digitVal, '0')}`;
            clsCounters.set(kKey, seq + 1);
          } else {
            code = `${prefixVal}${String(gSeq).padStart(digitVal, '0')}`;
            gSeq++;
          }
          return { name: stu.XNamaSiswa, kelas: stu.XKodeKelas, code };
        });

        return (
          <div
            className="fixed inset-0 z-[110] bg-slate-900/45 backdrop-blur-[2px] flex items-center justify-center p-4"
            onClick={(e) => {
              if (e.target === e.currentTarget && !genNomerLoading) setGenNomerOpen(false);
            }}
          >
            <form
              onSubmit={async (e) => {
                e.preventDefault();
                setGenNomerLoading(true);
                try {
                  const res = await apiFetch<{ ok?: boolean; updatedCount?: number }>('/api/siswa/generate-nomer', {
                    method: 'POST',
                    body: JSON.stringify(genNomerForm),
                  });
                  setGenNomerOpen(false);
                  await loadAll();
                  flash(`Nomor ujian berhasil dibuat untuk ${res.updatedCount ?? targetList.length} peserta.`);
                } catch (err: any) {
                  flash(err?.message || 'Gagal membuat nomor ujian.');
                } finally {
                  setGenNomerLoading(false);
                }
              }}
              className="w-full max-w-lg bg-white rounded-2xl shadow-2xl border border-slate-200 overflow-hidden"
            >
              <div className="px-6 py-4 border-b border-slate-100 flex items-start justify-between gap-3">
                <div>
                  <h3 className="text-base font-bold text-slate-900">Generate Nomor Ujian Peserta</h3>
                  <p className="text-xs text-slate-500 mt-0.5">
                    Buat nomor ujian otomatis secara seragam untuk seluruh peserta atau per kelas.
                  </p>
                </div>
                <button
                  type="button"
                  onClick={() => !genNomerLoading && setGenNomerOpen(false)}
                  className="p-1 text-slate-400 hover:text-slate-700 rounded-lg cursor-pointer"
                >
                  <X className="w-4 h-4" />
                </button>
              </div>

              <div className="p-6 space-y-4">
                <div className="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                  <div>
                    <label className={labelCls}>Kelas Sasaran</label>
                    <select
                      value={genNomerForm.targetKelas}
                      onChange={(e) => setGenNomerForm({ ...genNomerForm, targetKelas: e.target.value })}
                      className={inputCls}
                    >
                      <option value="ALL">Semua Kelas ({siswa.length} peserta)</option>
                      {kelas.map((k) => {
                        const cnt = siswa.filter((s) => s.XKodeKelas === k.XKodeKelas).length;
                        return (
                          <option key={k.Urut} value={k.XKodeKelas}>
                            {k.XNamaKelas || k.XKodeKelas} ({cnt} peserta)
                          </option>
                        );
                      })}
                    </select>
                  </div>
                  <div>
                    <label className={labelCls}>Mode Penomoran</label>
                    <select
                      value={genNomerForm.mode}
                      onChange={(e) =>
                        setGenNomerForm({
                          ...genNomerForm,
                          mode: e.target.value === 'per_kelas' ? 'per_kelas' : 'global',
                        })
                      }
                      className={inputCls}
                    >
                      <option value="global">Urut Global (Prefix + No. Urut)</option>
                      <option value="per_kelas">Per Kelas (Reset tiap kelas)</option>
                    </select>
                  </div>
                  <div>
                    <label className={labelCls}>Awalan / Prefix</label>
                    <input
                      type="text"
                      value={genNomerForm.prefix}
                      onChange={(e) => setGenNomerForm({ ...genNomerForm, prefix: e.target.value.toUpperCase() })}
                      placeholder="U-26-"
                      className={`${inputCls} font-mono uppercase`}
                    />
                  </div>
                  <div>
                    <label className={labelCls}>Urutan Peserta</label>
                    <select
                      value={genNomerForm.sortBy}
                      onChange={(e) =>
                        setGenNomerForm({
                          ...genNomerForm,
                          sortBy: (e.target.value as 'kelas_nama' | 'nama' | 'nis') || 'kelas_nama',
                        })
                      }
                      className={inputCls}
                    >
                      <option value="kelas_nama">Kelas lalu Nama</option>
                      <option value="nama">Nama Peserta (A-Z)</option>
                      <option value="nis">NIS</option>
                    </select>
                  </div>
                  <div>
                    <label className={labelCls}>Nomor Awal</label>
                    <input
                      type="number"
                      min={1}
                      max={99999}
                      value={genNomerForm.startNumber}
                      onChange={(e) =>
                        setGenNomerForm({ ...genNomerForm, startNumber: Math.max(1, Number(e.target.value) || 1) })
                      }
                      className={`${inputCls} tabular-nums`}
                    />
                  </div>
                  <div>
                    <label className={labelCls}>Jumlah Digit Urut</label>
                    <select
                      value={genNomerForm.digits}
                      onChange={(e) => setGenNomerForm({ ...genNomerForm, digits: Number(e.target.value) || 3 })}
                      className={inputCls}
                    >
                      <option value={2}>2 Digit (01, 02)</option>
                      <option value={3}>3 Digit (001, 002)</option>
                      <option value={4}>4 Digit (0001, 0002)</option>
                    </select>
                  </div>
                </div>

                <div className="bg-slate-50 border border-slate-200/80 rounded-xl p-3.5 space-y-2">
                  <div className="flex items-center justify-between text-xs">
                    <span className="font-semibold text-slate-700">Pratinjau Nomor Ujian</span>
                    <span className="text-indigo-700 font-semibold tabular-nums">
                      {targetList.length} peserta akan diperbarui
                    </span>
                  </div>
                  {previewRows.length === 0 ? (
                    <p className="text-xs text-slate-400">Tidak ada peserta pada kelas sasaran ini.</p>
                  ) : (
                    <div className="space-y-1.5">
                      {previewRows.map((p, idx) => (
                        <div key={idx} className="flex items-center justify-between gap-2 text-xs">
                          <span className="text-slate-700 truncate">
                            {p.name} <span className="text-slate-400">({p.kelas})</span>
                          </span>
                          <span className="font-mono font-semibold text-indigo-700 bg-indigo-50 px-2 py-0.5 rounded-md shrink-0 tabular-nums">
                            {p.code}
                          </span>
                        </div>
                      ))}
                    </div>
                  )}
                </div>
              </div>

              <div className="px-6 py-4 bg-slate-50 border-t border-slate-100 flex items-center justify-end gap-2.5">
                <button
                  type="button"
                  onClick={() => !genNomerLoading && setGenNomerOpen(false)}
                  className="px-4 py-2 text-xs font-semibold text-slate-700 bg-white hover:bg-slate-100 border border-slate-300 rounded-xl cursor-pointer"
                >
                  Batal
                </button>
                <button
                  type="submit"
                  disabled={genNomerLoading || targetList.length === 0}
                  className="inline-flex items-center gap-1.5 px-4 py-2 text-xs font-semibold text-white bg-indigo-600 hover:bg-indigo-700 rounded-xl shadow-xs cursor-pointer disabled:opacity-50"
                >
                  {genNomerLoading ? <Loader2 className="w-3.5 h-3.5 animate-spin" /> : <Wand2 className="w-3.5 h-3.5" />}
                  <span>{genNomerLoading ? 'Memproses...' : 'Generate Sekarang'}</span>
                </button>
              </div>
            </form>
          </div>
        );
      })()}

      {editUjianModal && (() => {
        const editKelasOpts = kelas.filter((k) => getClassTingkat(k) === editUjianModal.tingkat);
        return (
          <div className="fixed inset-0 z-[110] bg-slate-900/45 backdrop-blur-[2px] flex items-center justify-center p-4">
            <form
              onSubmit={async (e) => {
                e.preventDefault();
                if (!editUjianModal.tingkat || editUjianModal.kelasCodes.length === 0) {
                  setEditUjianError(
                    editUjianModal.tingkat
                      ? `Pilih minimal satu kelas pada tingkat ${editUjianModal.tingkat}.`
                      : 'Pilih minimal satu kelas sasaran.'
                  );
                  return;
                }
                const startDate = editUjianModal.XTglUjian || getLocalTodayIso();
                const startTime = toTimeHmsVal(editUjianModal.XJamUjian, '07:00:00');
                const endDate = editUjianModal.XTglSelesai || startDate;
                const endTime = toTimeHmsVal(editUjianModal.XBatasMasuk, '23:59:00');
                if (`${endDate} ${endTime}` < `${startDate} ${startTime}`) {
                  setEditUjianError(
                    'Tanggal dan waktu akhir tidak boleh lebih awal dari tanggal dan waktu mulai.'
                  );
                  return;
                }
                setEditUjianSaving(true);
                setEditUjianError('');
                try {
                  await apiFetch(`/api/ujian/${editUjianModal.Urut}`, {
                    method: 'PUT',
                    body: JSON.stringify({
                      XKodeUjian: editUjianModal.XKodeUjian,
                      XTglUjian: startDate,
                      XJamUjian: startTime,
                      XTglSelesai: endDate,
                      XBatasMasuk: endTime,
                      XLamaUjian: editUjianModal.XLamaUjian,
                      XSesi: editUjianModal.XSesi,
                      XLevel: editUjianModal.tingkat,
                      XKodeKelas: editUjianModal.kelasCodes.join(', '),
                    }),
                  });
                  setEditUjianModal(null);
                  await loadAll();
                  flash('Jadwal ujian berhasil diperbarui.');
                } catch (err: any) {
                  setEditUjianError(err?.message || 'Gagal memperbarui jadwal ujian.');
                } finally {
                  setEditUjianSaving(false);
                }
              }}
              className="bg-white rounded-2xl shadow-2xl border border-slate-200 max-w-xl w-full max-h-[90vh] flex flex-col overflow-hidden"
            >
              <div className="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                <h4 className="font-bold text-base text-slate-900">
                  Edit Jadwal Ujian ({editUjianModal.XKodeSoal})
                </h4>
                <button
                  type="button"
                  onClick={() => !editUjianSaving && setEditUjianModal(null)}
                  className="p-1 text-slate-400 hover:text-slate-700 rounded-lg cursor-pointer"
                >
                  <X className="w-4 h-4" />
                </button>
              </div>
              <div className="p-6 overflow-y-auto space-y-4">
                <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
                  <div>
                    <label className="block text-xs font-medium text-slate-600 mb-1">Tanggal Mulai</label>
                    <input
                      type="date"
                      value={editUjianModal.XTglUjian}
                      onChange={(e) => {
                        const nextStart = e.target.value;
                        setEditUjianError('');
                        setEditUjianModal((prev) =>
                          prev
                            ? {
                                ...prev,
                                XTglUjian: nextStart,
                                XTglSelesai:
                                  !prev.XTglSelesai ||
                                  prev.XTglSelesai === prev.XTglUjian ||
                                  prev.XTglSelesai < nextStart
                                    ? nextStart
                                    : prev.XTglSelesai,
                              }
                            : null
                        );
                      }}
                      className={`${inputCls} tabular-nums`}
                      required
                    />
                  </div>
                  <div>
                    <label className="block text-xs font-medium text-slate-600 mb-1">Waktu Mulai</label>
                    <input
                      type="time"
                      value={editUjianModal.XJamUjian}
                      onChange={(e) => {
                        setEditUjianError('');
                        setEditUjianModal((prev) => (prev ? { ...prev, XJamUjian: e.target.value } : null));
                      }}
                      className={`${inputCls} tabular-nums`}
                      required
                    />
                  </div>
                  <div>
                    <label className="block text-xs font-medium text-slate-600 mb-1">Tanggal Akhir</label>
                    <input
                      type="date"
                      min={editUjianModal.XTglUjian || undefined}
                      value={editUjianModal.XTglSelesai}
                      onChange={(e) => {
                        setEditUjianError('');
                        setEditUjianModal((prev) => (prev ? { ...prev, XTglSelesai: e.target.value } : null));
                      }}
                      className={`${inputCls} tabular-nums`}
                      required
                    />
                  </div>
                  <div>
                    <label className="block text-xs font-medium text-slate-600 mb-1">Waktu Akhir</label>
                    <input
                      type="time"
                      value={editUjianModal.XBatasMasuk}
                      onChange={(e) => {
                        setEditUjianError('');
                        setEditUjianModal((prev) => (prev ? { ...prev, XBatasMasuk: e.target.value } : null));
                      }}
                      className={`${inputCls} tabular-nums`}
                      required
                    />
                  </div>
                  <div>
                    <label className="block text-xs font-medium text-slate-600 mb-1">Durasi</label>
                    <input
                      type="text"
                      value={editUjianModal.XLamaUjian}
                      onChange={(e) =>
                        setEditUjianModal((prev) => (prev ? { ...prev, XLamaUjian: e.target.value } : null))
                      }
                      className={`${inputCls} font-mono tabular-nums`}
                    />
                  </div>
                  <div>
                    <label className="block text-xs font-medium text-slate-600 mb-1">Tingkat Kelas</label>
                    <select
                      value={editUjianModal.tingkat}
                      onChange={(e) => {
                        const lvl = e.target.value;
                        setEditUjianError('');
                        setEditUjianModal((prev) =>
                          prev ? { ...prev, tingkat: lvl, kelasCodes: [] } : null
                        );
                      }}
                      className={inputCls}
                    >
                      {pesertaTingkatList.length === 0 ? (
                        <option value="" disabled>
                          Belum ada tingkat
                        </option>
                      ) : (
                        pesertaTingkatList.map((lvl) => (
                          <option key={lvl} value={lvl}>
                            {lvl}
                          </option>
                        ))
                      )}
                    </select>
                  </div>
                </div>

                <div>
                  <div className="flex items-center justify-between gap-2 mb-1.5">
                    <label className="block text-xs font-medium text-slate-600">
                      Kelas Sasaran ({editUjianModal.kelasCodes.length} dipilih)
                    </label>
                    {editKelasOpts.length > 0 && (
                      <div className="flex items-center gap-3 text-[11px] font-semibold">
                        <button
                          type="button"
                          onClick={() => {
                            setEditUjianError('');
                            setEditUjianModal((prev) =>
                              prev ? { ...prev, kelasCodes: editKelasOpts.map((k) => k.XKodeKelas) } : null
                            );
                          }}
                          className="text-indigo-600 hover:text-indigo-700 cursor-pointer"
                        >
                          Pilih Semua ({editUjianModal.tingkat})
                        </button>
                        <button
                          type="button"
                          onClick={() =>
                            setEditUjianModal((prev) => (prev ? { ...prev, kelasCodes: [] } : null))
                          }
                          className="text-slate-500 hover:text-rose-600 cursor-pointer"
                        >
                          Reset
                        </button>
                      </div>
                    )}
                  </div>
                  <div className="grid grid-cols-2 sm:grid-cols-3 gap-1.5 max-h-44 overflow-y-auto p-2 bg-slate-50 border border-slate-200 rounded-xl">
                    {editKelasOpts.length === 0 ? (
                      <div className="col-span-full text-xs text-slate-400 text-center py-2">
                        Belum ada kelas pada tingkat ini
                      </div>
                    ) : (
                      editKelasOpts.map((k) => {
                        const checked = editUjianModal.kelasCodes.includes(k.XKodeKelas);
                        return (
                          <label
                            key={k.Urut}
                            className={`flex items-center gap-2 px-2.5 py-1.5 rounded-lg text-xs cursor-pointer transition-colors ${
                              checked
                                ? 'bg-indigo-50 text-indigo-800 font-semibold border border-indigo-200/80'
                                : 'bg-white text-slate-700 border border-slate-200/70 hover:bg-slate-50'
                            }`}
                          >
                            <input
                              type="checkbox"
                              checked={checked}
                              onChange={(ev) => {
                                const on = ev.target.checked;
                                setEditUjianError('');
                                setEditUjianModal((prev) =>
                                  prev
                                    ? {
                                        ...prev,
                                        kelasCodes: on
                                          ? Array.from(new Set([...prev.kelasCodes, k.XKodeKelas]))
                                          : prev.kelasCodes.filter((c) => c !== k.XKodeKelas),
                                      }
                                    : null
                                );
                              }}
                              className="accent-indigo-600 rounded"
                            />
                            <span className="truncate">{k.XNamaKelas || k.XKodeKelas}</span>
                          </label>
                        );
                      })
                    )}
                  </div>
                </div>

                {editUjianError && (
                  <p className="text-xs font-medium text-rose-600">{editUjianError}</p>
                )}
              </div>
              <div className="flex justify-end gap-2 px-6 py-4 border-t border-slate-100 bg-slate-50/60">
                <button
                  type="button"
                  onClick={() => !editUjianSaving && setEditUjianModal(null)}
                  className="px-4 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-100 rounded-xl cursor-pointer"
                >
                  Batal
                </button>
                <button
                  type="submit"
                  disabled={editUjianSaving}
                  className="px-4 py-2 text-xs font-semibold text-white bg-indigo-600 hover:bg-indigo-700 rounded-xl cursor-pointer disabled:opacity-50"
                >
                  {editUjianSaving ? 'Menyimpan...' : 'Simpan'}
                </button>
              </div>
            </form>
          </div>
        );
      })()}

      <ConfirmDeleteModal
        open={Boolean(deleteConfirm)}
        title={deleteConfirm?.title}
        itemName={deleteConfirm?.itemName}
        message={deleteConfirm?.message}
        warningText={deleteConfirm?.warningText}
        confirmLabel={deleteConfirm?.confirmLabel}
        loading={deletingAction}
        onCancel={() => {
          if (!deletingAction) setDeleteConfirm(null);
        }}
        onConfirm={async () => {
          if (!deleteConfirm) return;
          setDeletingAction(true);
          try {
            await deleteConfirm.onConfirm();
            setDeleteConfirm(null);
          } finally {
            setDeletingAction(false);
          }
        }}
      />
    </div>
  );
};
