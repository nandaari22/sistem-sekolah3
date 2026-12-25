import React, { useMemo, useState } from 'react';
import {
  BookOpen,
  Calendar,
  Check,
  CheckCircle2,
  ClipboardList,
  Edit3,
  ExternalLink,
  Eye,
  EyeOff,
  Link2,
  Plus,
  RotateCcw,
  Search,
  Send,
  Trash2,
  Users,
  X,
} from 'lucide-react';
import type { AuthSession, Cbt2Database, KelasMateri } from '../../types/cbt2';
import { apiFetch } from '../../lib/api';

interface MateriTugasViewProps {
  mode: 'materi' | 'tugas';
  session: AuthSession;
  db: Cbt2Database;
  onRefresh: () => Promise<void>;
}

const SUBJECT_THEMES = [
  {
    topBar: 'from-cyan-500 via-sky-500 to-indigo-600',
    iconBg: 'from-cyan-600 to-blue-600',
    border: 'border-sky-200/90 hover:border-sky-300',
    accentText: 'text-sky-700',
    softBg: 'bg-sky-50/60',
  },
  {
    topBar: 'from-violet-500 via-purple-500 to-fuchsia-600',
    iconBg: 'from-violet-600 to-fuchsia-600',
    border: 'border-violet-200/90 hover:border-violet-300',
    accentText: 'text-violet-700',
    softBg: 'bg-violet-50/60',
  },
  {
    topBar: 'from-emerald-500 via-teal-500 to-cyan-600',
    iconBg: 'from-emerald-600 to-teal-600',
    border: 'border-emerald-200/90 hover:border-emerald-300',
    accentText: 'text-emerald-700',
    softBg: 'bg-emerald-50/60',
  },
  {
    topBar: 'from-amber-500 via-orange-500 to-rose-500',
    iconBg: 'from-amber-500 to-orange-600',
    border: 'border-amber-200/90 hover:border-amber-300',
    accentText: 'text-amber-700',
    softBg: 'bg-amber-50/60',
  },
  {
    topBar: 'from-rose-500 via-pink-500 to-fuchsia-600',
    iconBg: 'from-rose-500 to-pink-600',
    border: 'border-rose-200/90 hover:border-rose-300',
    accentText: 'text-rose-700',
    softBg: 'bg-rose-50/60',
  },
  {
    topBar: 'from-indigo-500 via-blue-600 to-cyan-500',
    iconBg: 'from-indigo-600 to-blue-600',
    border: 'border-indigo-200/90 hover:border-indigo-300',
    accentText: 'text-indigo-700',
    softBg: 'bg-indigo-50/60',
  },
];

function getSubjectTheme(idMapel: number) {
  return SUBJECT_THEMES[Math.abs(idMapel || 0) % SUBJECT_THEMES.length];
}

function stripHtml(html: string): string {
  return String(html || '')
    .replace(/<[^>]*>/g, ' ')
    .replace(/\s+/g, ' ')
    .trim();
}

export const MateriTugasView: React.FC<MateriTugasViewProps> = ({
  mode,
  session,
  db,
  onRefresh,
}) => {
  const isTugas = mode === 'tugas';
  const jenisTarget: 1 | 2 = isTugas ? 2 : 1;
  const isStaff = session.role !== 'siswa';

  const [searchQuery, setSearchQuery] = useState('');
  const [filterMapel, setFilterMapel] = useState<number>(0);
  const [filterKelas, setFilterKelas] = useState<number>(0);
  const [filterStatus, setFilterStatus] = useState<'all' | 'active' | 'draft'>('all');

  const [modalItem, setModalItem] = useState<Partial<KelasMateri> | null>(null);
  const [confirmDeleteId, setConfirmDeleteId] = useState<number | null>(null);
  const [submitText, setSubmitText] = useState<Record<string, string>>({});
  const [busyKey, setBusyKey] = useState<string | null>(null);
  const [feedback, setFeedback] = useState<{ type: 'success' | 'error'; text: string } | null>(null);

  const showNotice = (type: 'success' | 'error', text: string) => {
    setFeedback({ type, text });
    window.setTimeout(() => {
      setFeedback((prev) => (prev?.text === text ? null : prev));
    }, 4000);
  };

  const baseItems = useMemo(() => {
    return db.kelas_materi.filter((m) => {
      if (m.jenis !== jenisTarget) return false;
      if (!isStaff) {
        const myClassId = session.siswa?.id_kelas || 0;
        const targetClasses = Array.isArray(m.materi_kelas) ? m.materi_kelas : [];
        if (m.status === 0) return false;
        if (targetClasses.length > 0 && myClassId > 0 && !targetClasses.includes(myClassId)) {
          return false;
        }
      }
      return true;
    });
  }, [db.kelas_materi, jenisTarget, isStaff, session.siswa?.id_kelas]);

  const getStudentLog = (item: KelasMateri) => {
    if (!session.siswa) return null;
    const kjm = db.kelas_jadwal_materi.find(
      (k) => k.id_materi === item.id_materi && (!session.siswa?.id_kelas || k.id_kelas === session.siswa.id_kelas)
    );
    const logKey = kjm?.id_kjm || `materi-${item.id_materi}`;
    return {
      logKey,
      log:
        db.log_materi.find(
          (l) =>
            l.id_siswa === session.siswa?.id_siswa &&
            (l.id_materi === logKey ||
              l.id_materi === `materi-${item.id_materi}` ||
              l.id_materi === `kjm-${item.id_materi}-${session.siswa?.id_kelas}`)
        ) || null,
    };
  };

  const filteredItems = useMemo(() => {
    const q = searchQuery.trim().toLowerCase();
    return baseItems.filter((item) => {
      if (filterMapel > 0 && item.id_mapel !== filterMapel) return false;
      if (isStaff && filterKelas > 0) {
        const classes = Array.isArray(item.materi_kelas) ? item.materi_kelas : [];
        if (!classes.includes(filterKelas)) return false;
      }
      if (filterStatus !== 'all') {
        if (isStaff) {
          if (filterStatus === 'active' && item.status === 0) return false;
          if (filterStatus === 'draft' && item.status !== 0) return false;
        } else {
          const st = getStudentLog(item);
          const completed = Boolean(st?.log);
          if (filterStatus === 'active' && !completed) return false;
          if (filterStatus === 'draft' && completed) return false;
        }
      }
      if (!q) return true;
      const mapel = db.master_mapel.find((m) => m.id_mapel === item.id_mapel);
      const guru = db.master_guru.find((g) => g.id_guru === item.id_guru);
      const guruName = (item.nama_guru || guru?.nama_guru || '').toLowerCase();
      return (
        item.judul_materi.toLowerCase().includes(q) ||
        String(item.kode_materi || '').toLowerCase().includes(q) ||
        stripHtml(item.isi_materi).toLowerCase().includes(q) ||
        String(mapel?.nama_mapel || '').toLowerCase().includes(q) ||
        guruName.includes(q)
      );
    });
  }, [baseItems, searchQuery, filterMapel, filterKelas, filterStatus, isStaff, db.master_mapel, db.master_guru, db.log_materi, db.kelas_jadwal_materi, session.siswa]);

  const stats = useMemo(() => {
    const total = baseItems.length;
    if (isStaff) {
      const aktif = baseItems.filter((m) => m.status !== 0).length;
      const scheduledIds = new Set(db.kelas_jadwal_materi.map((k) => k.id_materi));
      const terjadwal = baseItems.filter((m) => scheduledIds.has(m.id_materi)).length;
      return {
        col1Label: isTugas ? 'Total Tugas' : 'Total Materi',
        col1Val: total,
        col2Label: 'Aktif / Tayang',
        col2Val: aktif,
        col3Label: 'Terjadwal',
        col3Val: terjadwal,
      };
    }
    let selesai = 0;
    let dinilai = 0;
    for (const item of baseItems) {
      const st = getStudentLog(item);
      if (st?.log) {
        selesai++;
        if (st.log.nilai) dinilai++;
      }
    }
    return {
      col1Label: isTugas ? 'Tugas Kelas' : 'Materi Kelas',
      col1Val: total,
      col2Label: isTugas ? 'Terkumpul' : 'Sudah Dibaca',
      col2Val: selesai,
      col3Label: isTugas ? 'Dinilai' : 'Belum Dibaca',
      col3Val: isTugas ? dinilai : Math.max(0, total - selesai),
    };
  }, [baseItems, isStaff, isTugas, db.kelas_jadwal_materi, db.log_materi, session.siswa]);

  const openCreateModal = () => {
    setModalItem({
      judul_materi: '',
      isi_materi: '',
      id_mapel: db.master_mapel.find((m) => m.status === 1)?.id_mapel || 8,
      id_guru: session.guru?.id_guru || db.master_guru[0]?.id_guru || 1,
      nama_guru: session.guru?.nama_guru || session.profile?.nama_lengkap || '',
      materi_kelas: db.master_kelas[0]?.id_kelas ? [db.master_kelas[0].id_kelas] : [1],
      link_file: '',
      jenis: jenisTarget,
      status: 1,
    });
  };

  const handleSaveModal = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!modalItem || !isStaff) return;
    setBusyKey('save-modal');
    try {
      await apiFetch('/api/kelas/materi', {
        method: 'POST',
        body: JSON.stringify(modalItem),
      });
      setModalItem(null);
      await onRefresh();
      showNotice(
        'success',
        modalItem.id_materi
          ? `${isTugas ? 'Tugas' : 'Materi'} berhasil diperbarui.`
          : `${isTugas ? 'Tugas' : 'Materi'} baru berhasil ditambahkan.`
      );
    } catch (err) {
      showNotice('error', err instanceof Error ? err.message : 'Gagal menyimpan data.');
    } finally {
      setBusyKey(null);
    }
  };

  const handleToggleStatus = async (item: KelasMateri) => {
    if (!isStaff) return;
    setBusyKey(`status-${item.id_materi}`);
    try {
      const nextStatus = item.status === 0 ? 1 : 0;
      await apiFetch('/api/kelas/materi', {
        method: 'POST',
        body: JSON.stringify({ ...item, status: nextStatus }),
      });
      await onRefresh();
      showNotice(
        'success',
        nextStatus === 1 ? 'Konten diaktifkan dan siap tayang.' : 'Konten diubah menjadi nonaktif.'
      );
    } catch (err) {
      showNotice('error', err instanceof Error ? err.message : 'Gagal mengubah status.');
    } finally {
      setBusyKey(null);
    }
  };

  const handleDeleteItem = async (idMateri: number) => {
    if (!isStaff) return;
    setBusyKey(`del-${idMateri}`);
    try {
      await apiFetch(`/api/kelas/materi/${idMateri}`, { method: 'DELETE' });
      setConfirmDeleteId(null);
      await onRefresh();
      showNotice('success', `${isTugas ? 'Tugas' : 'Materi'} berhasil dihapus.`);
    } catch (err) {
      showNotice('error', err instanceof Error ? err.message : 'Gagal menghapus data.');
    } finally {
      setBusyKey(null);
    }
  };

  const handleStudentSubmit = async (item: KelasMateri, logKey: string, initialText = '') => {
    if (!session.siswa) return;
    const textVal = (submitText[logKey] ?? initialText).trim();
    setBusyKey(`submit-${item.id_materi}`);
    try {
      await apiFetch('/api/kelas/log-materi', {
        method: 'POST',
        body: JSON.stringify({
          id_siswa: session.siswa.id_siswa,
          id_materi: logKey,
          id_mapel: item.id_mapel,
          log_type: isTugas ? 2 : 1,
          log_desc: isTugas ? `Mengumpulkan tugas ${item.judul_materi}` : `Membaca materi ${item.judul_materi}`,
          text: textVal || 'Sudah dibaca dan dipahami.',
        }),
      });
      await onRefresh();
      showNotice(
        'success',
        isTugas ? 'Jawaban tugas berhasil dikirim.' : 'Materi ditandai sudah dipelajari.'
      );
    } catch (err) {
      showNotice('error', err instanceof Error ? err.message : 'Gagal mengirim respon.');
    } finally {
      setBusyKey(null);
    }
  };

  const heroGradient = isTugas
    ? 'from-violet-600 via-indigo-600 to-fuchsia-600'
    : 'from-cyan-600 via-sky-600 to-indigo-600';

  return (
    <div className="space-y-3">
      {/* Hero Banner */}
      <section
        className={`relative overflow-hidden rounded-xl bg-gradient-to-br ${heroGradient} cbt-animated-gradient text-white px-4 py-3.5 shadow-md cbt-fade-up`}
      >
        <span
          aria-hidden="true"
          className="pointer-events-none absolute -top-12 -right-10 w-52 h-52 rounded-full bg-white/15 blur-2xl cbt-float-orb"
        />
        <span
          aria-hidden="true"
          className="pointer-events-none absolute -bottom-16 left-1/3 w-48 h-48 rounded-full bg-cyan-200/20 blur-2xl cbt-float-orb-reverse"
        />
        <div className="relative z-10 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
          <div className="flex items-start gap-3 max-w-2xl">
            <div className="w-10 h-10 rounded-xl bg-white/15 border border-white/25 backdrop-blur-xs flex items-center justify-center shrink-0 shadow-xs">
              {isTugas ? <ClipboardList className="w-5 h-5 text-violet-100" /> : <BookOpen className="w-5 h-5 text-cyan-100" />}
            </div>
            <div className="space-y-1 min-w-0">
              <div className="text-xs font-semibold text-white/90">
                Ujian CBT 2 · {isStaff ? 'Data E-Learning' : 'Portal Siswa'}
              </div>
              <h2 className="font-display text-lg sm:text-2xl font-extrabold tracking-tight text-white [text-wrap:balance]">
                {isTugas ? 'Tugas Pembelajaran CBT 2' : 'Materi Belajar CBT 2'}
              </h2>
              <p className="text-xs text-white/90 leading-relaxed">
                {isStaff
                  ? isTugas
                    ? 'Kelola instruksi penugasan, tentukan target kelas, dan pantau progres pengumpulan peserta didik.'
                    : 'Susun bahan ajar digital, lampirkan tautan referensi, dan distribusikan langsung ke kelas tujuan.'
                  : isTugas
                  ? 'Kerjakan dan kumpulkan tugas dari guru mata pelajaran serta pantau nilai dan catatan evaluasi.'
                  : 'Pelajari bahan ajar yang tersedia untuk kelas Anda dan tandai materi yang telah selesai dipahami.'}
              </p>
            </div>
          </div>

          <div className="flex flex-wrap items-center gap-2.5 shrink-0">
            <div className="grid grid-cols-3 gap-2">
              <div className="rounded-xl bg-white/15 backdrop-blur-xs border border-white/25 px-3 py-2 text-center min-w-[78px]">
                <div className="text-lg sm:text-xl font-extrabold tabular-nums text-white">{stats.col1Val}</div>
                <div className="text-[11px] font-medium text-white/85 mt-0.5">{stats.col1Label}</div>
              </div>
              <div className="rounded-xl bg-white/15 backdrop-blur-xs border border-white/25 px-3 py-2 text-center min-w-[78px]">
                <div className="text-lg sm:text-xl font-extrabold tabular-nums text-white">{stats.col2Val}</div>
                <div className="text-[11px] font-medium text-white/85 mt-0.5">{stats.col2Label}</div>
              </div>
              <div className="rounded-xl bg-white/15 backdrop-blur-xs border border-white/25 px-3 py-2 text-center min-w-[78px]">
                <div className="text-lg sm:text-xl font-extrabold tabular-nums text-white">{stats.col3Val}</div>
                <div className="text-[11px] font-medium text-white/85 mt-0.5">{stats.col3Label}</div>
              </div>
            </div>

            {isStaff && (
              <button
                type="button"
                onClick={openCreateModal}
                className="px-3.5 py-2.5 bg-white text-slate-900 hover:bg-slate-50 text-xs font-bold rounded-xl inline-flex items-center gap-1.5 shadow-sm transition-colors cursor-pointer whitespace-nowrap shrink-0"
              >
                <Plus className="w-4 h-4" />
                <span>Tambah {isTugas ? 'Tugas' : 'Materi'}</span>
              </button>
            )}
          </div>
        </div>
      </section>

      {feedback && (
        <div
          role="status"
          className={`flex items-center gap-2 px-3.5 py-2.5 rounded-xl border text-xs font-medium cbt-fade-up ${
            feedback.type === 'error'
              ? 'bg-rose-50 border-rose-200 text-rose-800'
              : 'bg-emerald-50 border-emerald-200 text-emerald-800'
          }`}
        >
          <CheckCircle2 className="w-4 h-4 shrink-0" />
          <span>{feedback.text}</span>
        </div>
      )}

      {/* Filter & Search Bar */}
      <section className="bg-white border border-slate-200 rounded-xl p-3 shadow-xs space-y-2.5 cbt-fade-up cbt-stagger-1">
        <div className="flex flex-wrap items-center justify-between gap-2.5">
          <div className="flex flex-wrap items-center gap-1 p-1 bg-slate-100 rounded-xl">
            {(isStaff
              ? [
                  { id: 'all', label: `Semua (${baseItems.length})` },
                  { id: 'active', label: `Aktif (${baseItems.filter((i) => i.status !== 0).length})` },
                  { id: 'draft', label: `Nonaktif (${baseItems.filter((i) => i.status === 0).length})` },
                ]
              : [
                  { id: 'all', label: `Semua (${baseItems.length})` },
                  { id: 'active', label: isTugas ? 'Sudah Dikumpul' : 'Sudah Dibaca' },
                  { id: 'draft', label: isTugas ? 'Belum Dikumpul' : 'Belum Dibaca' },
                ]
            ).map((tab) => (
              <button
                key={tab.id}
                type="button"
                onClick={() => setFilterStatus(tab.id as 'all' | 'active' | 'draft')}
                className={`px-3 py-1.5 text-xs font-semibold rounded-lg transition-all cursor-pointer whitespace-nowrap shrink-0 tabular-nums ${
                  filterStatus === tab.id
                    ? 'bg-white text-slate-900 shadow-xs'
                    : 'text-slate-600 hover:text-slate-900'
                }`}
              >
                {tab.label}
              </button>
            ))}
          </div>

          <div className="flex flex-wrap items-center gap-2 flex-1 justify-end min-w-[240px]">
            <select
              value={filterMapel}
              onChange={(e) => setFilterMapel(Number(e.target.value))}
              className="px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-sky-500"
            >
              <option value={0}>Semua Mapel</option>
              {db.master_mapel
                .filter((m) => m.status === 1)
                .map((m) => (
                  <option key={m.id_mapel} value={m.id_mapel}>
                    {m.nama_mapel}
                  </option>
                ))}
            </select>

            {isStaff && (
              <select
                value={filterKelas}
                onChange={(e) => setFilterKelas(Number(e.target.value))}
                className="px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-sky-500"
              >
                <option value={0}>Semua Kelas</option>
                {db.master_kelas.map((k) => (
                  <option key={k.id_kelas} value={k.id_kelas}>
                    Kelas {k.nama_kelas}
                  </option>
                ))}
              </select>
            )}

            <div className="relative flex-1 min-w-[200px] max-w-xs">
              <Search className="w-3.5 h-3.5 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" />
              <input
                type="text"
                value={searchQuery}
                onChange={(e) => setSearchQuery(e.target.value)}
                placeholder={`Cari ${isTugas ? 'tugas' : 'materi'}, kode, atau guru...`}
                className="w-full pl-8 pr-3 py-2 text-xs bg-slate-50 focus:bg-white border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-sky-500"
              />
            </div>
          </div>
        </div>
      </section>

      {/* Cards Grid */}
      {baseItems.length === 0 ? (
        <div className="bg-white border border-dashed border-sky-300 rounded-xl p-4 text-center space-y-2 cbt-fade-up cbt-stagger-2">
          <div
            className={`w-10 h-10 rounded-xl bg-gradient-to-br ${heroGradient} text-white mx-auto flex items-center justify-center shadow-xs`}
          >
            {isTugas ? <ClipboardList className="w-5 h-5" /> : <BookOpen className="w-5 h-5" />}
          </div>
          <h3 className="font-display text-sm font-bold text-slate-900">
            Belum Ada {isTugas ? 'Tugas' : 'Materi'}
          </h3>
          <p className="text-xs text-slate-500 max-w-md mx-auto leading-relaxed">
            {isStaff
              ? `Mulai buat ${isTugas ? 'tugas' : 'materi belajar'} baru agar dapat dijadwalkan dan diakses langsung oleh siswa.`
              : `Belum ada ${isTugas ? 'tugas' : 'materi'} yang dibagikan untuk kelas Anda saat ini.`}
          </p>
          {isStaff && (
            <button
              type="button"
              onClick={openCreateModal}
              className="px-3.5 py-2 text-xs font-semibold text-white bg-sky-600 hover:bg-sky-700 rounded-lg inline-flex items-center gap-1.5 cursor-pointer"
            >
              <Plus className="w-3.5 h-3.5" />
              <span>Tambah {isTugas ? 'Tugas' : 'Materi'} Pertama</span>
            </button>
          )}
        </div>
      ) : filteredItems.length === 0 ? (
        <div className="bg-white border border-slate-200 rounded-xl p-3.5 text-center space-y-2.5">
          <p className="text-xs text-slate-600">
            Tidak ada {isTugas ? 'tugas' : 'materi'} yang sesuai dengan filter atau kata kunci pencarian.
          </p>
          <button
            type="button"
            onClick={() => {
              setSearchQuery('');
              setFilterMapel(0);
              setFilterKelas(0);
              setFilterStatus('all');
            }}
            className="px-3 py-1.5 text-xs font-semibold text-sky-800 bg-sky-50 hover:bg-sky-100 border border-sky-200 rounded-lg inline-flex items-center gap-1.5 cursor-pointer"
          >
            <RotateCcw className="w-3.5 h-3.5" />
            <span>Reset Filter</span>
          </button>
        </div>
      ) : (
        <div className="grid grid-cols-1 xl:grid-cols-2 gap-3 cbt-fade-up cbt-stagger-2">
          {filteredItems.map((item) => {
            const theme = getSubjectTheme(item.id_mapel);
            const mapel = db.master_mapel.find((m) => m.id_mapel === item.id_mapel);
            const guru = db.master_guru.find((g) => g.id_guru === item.id_guru);
            const schedules = db.kelas_jadwal_materi.filter((k) => k.id_materi === item.id_materi);
            const targetClassNames = (item.materi_kelas || [])
              .map((cid) => db.master_kelas.find((k) => k.id_kelas === cid)?.nama_kelas)
              .filter(Boolean);

            const studentInfo = !isStaff ? getStudentLog(item) : null;
            const myLog = studentInfo?.log || null;
            const logKey = studentInfo?.logKey || `materi-${item.id_materi}`;

            const activityCount = db.log_materi.filter(
              (l) =>
                l.id_materi === `materi-${item.id_materi}` ||
                l.id_materi.startsWith(`kjm-${item.id_materi}-`) ||
                schedules.some((s) => s.id_kjm === l.id_materi)
            ).length;

            const isConfirmDelete = confirmDeleteId === item.id_materi;

            return (
              <article
                key={item.id_materi}
                className={`bg-white border ${theme.border} rounded-xl overflow-hidden shadow-xs flex flex-col justify-between transition-colors`}
              >
                <div>
                  <div className={`h-1 w-full bg-gradient-to-r ${theme.topBar}`} />
                  <div className="p-3 sm:p-3.5 space-y-2.5">
                    {/* Card Header */}
                    <div className="flex items-start justify-between gap-3">
                      <div className="flex items-start gap-3 min-w-0">
                        <div
                          className={`w-10 h-10 rounded-xl bg-gradient-to-br ${theme.iconBg} text-white flex items-center justify-center shrink-0 shadow-xs`}
                        >
                          {isTugas ? <ClipboardList className="w-5 h-5" /> : <BookOpen className="w-5 h-5" />}
                        </div>
                        <div className="min-w-0 space-y-1">
                          <div className="flex flex-wrap items-center gap-x-2 gap-y-0.5 text-xs text-slate-500">
                            <span className={`font-bold ${theme.accentText}`}>
                              {mapel?.nama_mapel || 'Mata Pelajaran'}
                            </span>
                            <span aria-hidden="true">·</span>
                            <span className="font-mono text-[11px] text-slate-600 tabular-nums">
                              {item.kode_materi}
                            </span>
                            <span aria-hidden="true">·</span>
                            <span className={item.status === 0 ? 'text-amber-700 font-semibold' : 'text-emerald-700 font-semibold'}>
                              {item.status === 0 ? 'Nonaktif' : 'Aktif'}
                            </span>
                          </div>
                          <h3 className="font-display text-base font-bold text-slate-900 leading-snug">
                            {item.judul_materi}
                          </h3>
                          <div className="flex flex-wrap items-center gap-x-2 gap-y-0.5 text-xs text-slate-500 tabular-nums">
                            <span>{item.nama_guru?.trim() || guru?.nama_guru || 'Guru Pengampu'}</span>
                            <span aria-hidden="true">·</span>
                            <span>{item.tgl_mulai || item.created_on}</span>
                          </div>
                        </div>
                      </div>

                      {isStaff && (
                        <div className="flex items-center gap-1 shrink-0">
                          <button
                            type="button"
                            disabled={busyKey === `status-${item.id_materi}`}
                            onClick={() => void handleToggleStatus(item)}
                            title={item.status === 0 ? 'Aktifkan konten' : 'Nonaktifkan konten'}
                            className="p-2 text-slate-500 hover:text-emerald-700 hover:bg-emerald-50 rounded-lg transition-colors cursor-pointer"
                          >
                            {item.status === 0 ? <EyeOff className="w-4 h-4" /> : <Eye className="w-4 h-4" />}
                          </button>
                          <button
                            type="button"
                            onClick={() => {
                              setConfirmDeleteId(null);
                              const existingGuru = db.master_guru.find((g) => g.id_guru === item.id_guru);
                              setModalItem({
                                ...item,
                                nama_guru: item.nama_guru ?? existingGuru?.nama_guru ?? '',
                              });
                            }}
                            title={`Edit ${isTugas ? 'tugas' : 'materi'}`}
                            className="p-2 text-slate-500 hover:text-indigo-700 hover:bg-indigo-50 rounded-lg transition-colors cursor-pointer"
                          >
                            <Edit3 className="w-4 h-4" />
                          </button>
                          {isConfirmDelete ? (
                            <div className="flex items-center gap-1 pl-1">
                              <button
                                type="button"
                                disabled={busyKey === `del-${item.id_materi}`}
                                onClick={() => void handleDeleteItem(item.id_materi)}
                                className="px-2.5 py-1.5 text-[11px] font-semibold bg-rose-600 hover:bg-rose-700 text-white rounded-lg cursor-pointer whitespace-nowrap shrink-0"
                              >
                                Hapus
                              </button>
                              <button
                                type="button"
                                onClick={() => setConfirmDeleteId(null)}
                                className="px-2 py-1.5 text-[11px] font-medium text-slate-600 hover:bg-slate-100 rounded-lg cursor-pointer"
                              >
                                Batal
                              </button>
                            </div>
                          ) : (
                            <button
                              type="button"
                              onClick={() => setConfirmDeleteId(item.id_materi)}
                              title={`Hapus ${isTugas ? 'tugas' : 'materi'}`}
                              className="p-2 text-slate-500 hover:text-rose-600 hover:bg-rose-50 rounded-lg transition-colors cursor-pointer"
                            >
                              <Trash2 className="w-4 h-4" />
                            </button>
                          )}
                        </div>
                      )}
                    </div>

                    {/* Content Body */}
                    <div
                      className="text-sm text-slate-700 leading-relaxed prose prose-sm max-w-none"
                      dangerouslySetInnerHTML={{
                        __html: item.isi_materi || '<p class="text-slate-400">Tidak ada deskripsi tambahan.</p>',
                      }}
                    />

                    {/* Optional External Link */}
                    {item.link_file && (
                      <div className={`px-3.5 py-2.5 rounded-xl border border-slate-200/80 ${theme.softBg} flex items-center justify-between gap-3`}>
                        <div className="flex items-center gap-2 min-w-0 text-xs text-slate-700">
                          <Link2 className={`w-4 h-4 shrink-0 ${theme.accentText}`} />
                          <span className="truncate">{item.link_file}</span>
                        </div>
                        <a
                          href={item.link_file}
                          target="_blank"
                          rel="noopener noreferrer"
                          className={`px-2.5 py-1 text-[11px] font-semibold bg-white border border-slate-200 rounded-lg inline-flex items-center gap-1 hover:bg-slate-50 shrink-0 ${theme.accentText}`}
                        >
                          <span>Buka</span>
                          <ExternalLink className="w-3 h-3" />
                        </a>
                      </div>
                    )}

                    {/* Class & Schedule Meta Line */}
                    <div className="flex flex-wrap items-center gap-x-4 gap-y-1.5 pt-2 border-t border-slate-100 text-xs text-slate-600">
                      <span className="inline-flex items-center gap-1.5">
                        <Users className="w-3.5 h-3.5 text-slate-400" />
                        <span>
                          Kelas:{' '}
                          <strong className="text-slate-800">
                            {targetClassNames.length > 0 ? targetClassNames.join(', ') : 'Semua Kelas'}
                          </strong>
                        </span>
                      </span>
                      <span className="inline-flex items-center gap-1.5 tabular-nums">
                        <Calendar className="w-3.5 h-3.5 text-slate-400" />
                        <span>
                          Jadwal Tayang:{' '}
                          <strong className="text-slate-800">
                            {schedules.length > 0
                              ? schedules.map((s) => s.jadwal_materi).slice(0, 2).join(', ')
                              : 'Belum dijadwalkan'}
                          </strong>
                        </span>
                      </span>
                      {isStaff && (
                        <span className="tabular-nums text-slate-500">
                          · {activityCount} aktivitas siswa
                        </span>
                      )}
                    </div>
                  </div>
                </div>

                {/* Student Action Footer */}
                {!isStaff && session.siswa && (
                  <div className="px-3.5 sm:px-4 pb-3.5 pt-2.5 border-t border-slate-100 bg-slate-50/50 space-y-2">
                    {myLog ? (
                      <div className="p-3.5 bg-emerald-50/80 border border-emerald-200 rounded-xl text-xs space-y-1.5">
                        <div className="flex items-center justify-between font-bold text-emerald-900">
                          <span className="inline-flex items-center gap-1.5">
                            <CheckCircle2 className="w-4 h-4 text-emerald-600" />
                            <span>{isTugas ? 'Tugas Terkumpul' : 'Sudah Dipelajari'}</span>
                          </span>
                          {myLog.nilai ? (
                            <span className="font-mono font-bold text-emerald-800 tabular-nums">
                              Nilai: {myLog.nilai}
                            </span>
                          ) : (
                            <span className="text-[11px] font-medium text-emerald-700 tabular-nums">
                              {myLog.finish_time}
                            </span>
                          )}
                        </div>
                        {myLog.text && (
                          <p className="text-slate-700 leading-relaxed">
                            <strong className="text-slate-800">Respon Anda:</strong> {myLog.text}
                          </p>
                        )}
                        {myLog.catatan && (
                          <p className="text-slate-600">
                            <strong className="text-slate-800">Catatan Guru:</strong> {myLog.catatan}
                          </p>
                        )}
                      </div>
                    ) : (
                      <div className="flex flex-col sm:flex-row gap-2">
                        {isTugas && (
                          <input
                            type="text"
                            value={submitText[logKey] || ''}
                            onChange={(e) => setSubmitText({ ...submitText, [logKey]: e.target.value })}
                            placeholder="Tulis jawaban atau ringkasan penyelesaian tugas..."
                            className="flex-1 px-3.5 py-2 text-xs bg-white border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-violet-500"
                          />
                        )}
                        <button
                          type="button"
                          disabled={busyKey === `submit-${item.id_materi}`}
                          onClick={() => void handleStudentSubmit(item, logKey)}
                          className={`px-4 py-2 text-white text-xs font-semibold rounded-xl inline-flex items-center justify-center gap-1.5 transition-colors cursor-pointer whitespace-nowrap shrink-0 ${
                            isTugas
                              ? 'bg-gradient-to-r from-violet-600 to-indigo-600 hover:from-violet-700 hover:to-indigo-700'
                              : 'bg-gradient-to-r from-cyan-600 to-sky-600 hover:from-cyan-700 hover:to-sky-700'
                          }`}
                        >
                          <Send className="w-3.5 h-3.5" />
                          <span>
                            {busyKey === `submit-${item.id_materi}`
                              ? 'Mengirim...'
                              : isTugas
                              ? 'Kumpulkan Tugas'
                              : 'Tandai Sudah Dipelajari'}
                          </span>
                        </button>
                      </div>
                    )}
                  </div>
                )}
              </article>
            );
          })}
        </div>
      )}

      {/* Modal Tambah / Edit Materi atau Tugas */}
      {modalItem && (
        <div className="fixed inset-0 bg-slate-900/55 backdrop-blur-[2px] z-50 flex items-center justify-center p-4">
          <div className="bg-white rounded-2xl border border-slate-200 max-w-xl w-full overflow-hidden shadow-xl">
            <div className={`bg-gradient-to-r ${heroGradient} px-6 py-4 text-white flex items-center justify-between`}>
              <div className="flex items-center gap-2.5">
                {isTugas ? <ClipboardList className="w-5 h-5" /> : <BookOpen className="w-5 h-5" />}
                <h3 className="font-display text-base font-bold">
                  {modalItem.id_materi
                    ? `Edit ${isTugas ? 'Tugas' : 'Materi'}`
                    : `Tambah ${isTugas ? 'Tugas' : 'Materi'} Baru`}
                </h3>
              </div>
              <button
                type="button"
                onClick={() => setModalItem(null)}
                className="p-1.5 rounded-lg bg-white/15 hover:bg-white/25 text-white cursor-pointer"
              >
                <X className="w-4 h-4" />
              </button>
            </div>

            <form onSubmit={(e) => void handleSaveModal(e)} className="p-4 space-y-4 max-h-[82vh] overflow-y-auto">
              <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                  <label className="block text-xs font-semibold text-slate-700 mb-1">Mata Pelajaran</label>
                  <select
                    value={modalItem.id_mapel || 8}
                    onChange={(e) => setModalItem({ ...modalItem, id_mapel: Number(e.target.value) })}
                    className="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-300 rounded-xl"
                  >
                    {db.master_mapel
                      .filter((m) => m.status === 1)
                      .map((m) => (
                        <option key={m.id_mapel} value={m.id_mapel}>
                          {m.nama_mapel}
                        </option>
                      ))}
                  </select>
                </div>

                <div>
                  <label className="block text-xs font-semibold text-slate-700 mb-1">Guru Pengampu</label>
                  <input
                    type="text"
                    value={modalItem.nama_guru ?? ''}
                    onChange={(e) => setModalItem({ ...modalItem, nama_guru: e.target.value })}
                    placeholder="Ketik nama guru pengampu..."
                    className="w-full px-3.5 py-2 text-xs bg-white border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-sky-500"
                  />
                </div>
              </div>

              <div className="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div className="sm:col-span-2">
                  <label className="block text-xs font-semibold text-slate-700 mb-1">
                    Judul {isTugas ? 'Tugas' : 'Materi'}
                  </label>
                  <input
                    type="text"
                    required
                    value={modalItem.judul_materi || ''}
                    onChange={(e) => setModalItem({ ...modalItem, judul_materi: e.target.value })}
                    placeholder={isTugas ? 'Contoh: Latihan Soal Bab 1' : 'Contoh: Pengantar Aljabar Dasar'}
                    className="w-full px-3.5 py-2 text-xs bg-white border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-sky-500"
                  />
                </div>
                <div>
                  <label className="block text-xs font-semibold text-slate-700 mb-1">Status Tayang</label>
                  <select
                    value={modalItem.status ?? 1}
                    onChange={(e) => setModalItem({ ...modalItem, status: Number(e.target.value) })}
                    className="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-300 rounded-xl"
                  >
                    <option value={1}>Aktif</option>
                    <option value={0}>Nonaktif / Draft</option>
                  </select>
                </div>
              </div>

              <div>
                <label className="block text-xs font-semibold text-slate-700 mb-1">
                  Isi / Instruksi Pembelajaran
                </label>
                <textarea
                  rows={4}
                  required
                  value={modalItem.isi_materi || ''}
                  onChange={(e) => setModalItem({ ...modalItem, isi_materi: e.target.value })}
                  placeholder="Tuliskan ringkasan materi atau petunjuk pengerjaan tugas..."
                  className="w-full px-3.5 py-2 text-xs bg-white border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-sky-500 leading-relaxed"
                />
              </div>

              <div>
                <label className="block text-xs font-semibold text-slate-700 mb-1">
                  Tautan Referensi / Video (Opsional)
                </label>
                <input
                  type="url"
                  value={modalItem.link_file || ''}
                  onChange={(e) => setModalItem({ ...modalItem, link_file: e.target.value })}
                  placeholder="https://..."
                  className="w-full px-3.5 py-2 text-xs bg-white border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-sky-500"
                />
              </div>

              <div>
                <label className="block text-xs font-semibold text-slate-700 mb-1.5">Kelas Target</label>
                <div className="flex flex-wrap gap-2">
                  {db.master_kelas.map((k) => {
                    const checked = (modalItem.materi_kelas || []).includes(k.id_kelas);
                    return (
                      <label
                        key={k.id_kelas}
                        className={`flex items-center gap-1.5 text-xs border px-3 py-1.5 rounded-xl cursor-pointer transition-colors ${
                          checked
                            ? 'bg-sky-50 border-sky-300 text-sky-900 font-semibold'
                            : 'bg-white border-slate-200 text-slate-700 hover:bg-slate-50'
                        }`}
                      >
                        <input
                          type="checkbox"
                          checked={checked}
                          onChange={(e) => {
                            const prev = modalItem.materi_kelas || [];
                            const next = e.target.checked
                              ? [...prev, k.id_kelas]
                              : prev.filter((id) => id !== k.id_kelas);
                            setModalItem({ ...modalItem, materi_kelas: next });
                          }}
                        />
                        <span>{k.nama_kelas}</span>
                      </label>
                    );
                  })}
                </div>
              </div>

              <div className="flex justify-end gap-2 pt-3 border-t border-slate-200">
                <button
                  type="button"
                  onClick={() => setModalItem(null)}
                  className="px-4 py-2 text-xs font-semibold text-slate-700 bg-slate-100 hover:bg-slate-200 rounded-xl cursor-pointer"
                >
                  Batal
                </button>
                <button
                  type="submit"
                  disabled={busyKey === 'save-modal'}
                  className={`px-4 py-2 text-xs font-semibold text-white rounded-xl inline-flex items-center gap-1.5 cursor-pointer bg-gradient-to-r ${heroGradient}`}
                >
                  <Check className="w-3.5 h-3.5" />
                  <span>{busyKey === 'save-modal' ? 'Menyimpan...' : 'Simpan'}</span>
                </button>
              </div>
            </form>
          </div>
        </div>
      )}
    </div>
  );
};
