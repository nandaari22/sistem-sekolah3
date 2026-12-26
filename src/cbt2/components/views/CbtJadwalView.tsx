import React, { useEffect, useMemo, useState } from 'react';
import {
  Activity,
  Calendar,
  CalendarCheck,
  CheckCircle2,
  Clock,
  Edit2,
  Filter,
  KeyRound,
  Layers,
  PauseCircle,
  Plus,
  RefreshCw,
  Search,
  ShieldCheck,
  Sparkles,
  Trash2,
  Users,
  X,
} from 'lucide-react';
import type { CbtJadwal, Cbt2Database } from '../../types/cbt2';
import { apiFetch } from '../../lib/api';
import {
  addDaysLocalIso,
  formatShortDateId,
  getJadwalPhase,
  getMatchingBankClasses,
  getTodayLocalIso,
  type JadwalPhase,
} from '../../lib/jadwalSync';

interface CbtJadwalViewProps {
  db: Cbt2Database;
  onRefresh: () => Promise<void>;
}

const PHASE_META: Record<
  JadwalPhase,
  {
    label: string;
    shortLabel: string;
    stripGrad: string;
    iconGrad: string;
    barClass: string;
    dotClass: string;
    textClass: string;
    surfaceClass: string;
  }
> = {
  berlangsung: {
    label: 'Berlangsung Saat Ini',
    shortLabel: 'Berlangsung',
    stripGrad: 'from-emerald-500 via-teal-500 to-cyan-500',
    iconGrad: 'from-emerald-500 to-teal-600',
    barClass: 'from-emerald-500 to-teal-400',
    dotClass: 'bg-emerald-500',
    textClass: 'text-emerald-700',
    surfaceClass: 'bg-emerald-50/70 border-emerald-200/80 text-emerald-900',
  },
  akan_datang: {
    label: 'Akan Datang',
    shortLabel: 'Akan Datang',
    stripGrad: 'from-sky-500 via-blue-500 to-indigo-500',
    iconGrad: 'from-sky-500 to-indigo-600',
    barClass: 'from-sky-500 to-indigo-400',
    dotClass: 'bg-sky-500',
    textClass: 'text-sky-700',
    surfaceClass: 'bg-sky-50/70 border-sky-200/80 text-sky-900',
  },
  berakhir: {
    label: 'Sudah Berakhir',
    shortLabel: 'Berakhir',
    stripGrad: 'from-amber-500 via-orange-500 to-rose-500',
    iconGrad: 'from-amber-500 to-orange-600',
    barClass: 'from-amber-500 to-orange-400',
    dotClass: 'bg-amber-500',
    textClass: 'text-amber-700',
    surfaceClass: 'bg-amber-50/70 border-amber-200/80 text-amber-900',
  },
  nonaktif: {
    label: 'Nonaktif (Draft)',
    shortLabel: 'Nonaktif',
    stripGrad: 'from-slate-400 via-slate-500 to-slate-600',
    iconGrad: 'from-slate-500 to-slate-600',
    barClass: 'from-slate-400 to-slate-500',
    dotClass: 'bg-slate-400',
    textClass: 'text-slate-600',
    surfaceClass: 'bg-slate-100/80 border-slate-200 text-slate-700',
  },
};

const CARD_STRIP_ACCENTS = [
  'from-teal-500 via-emerald-500 to-cyan-500',
  'from-indigo-500 via-violet-500 to-purple-500',
  'from-sky-500 via-blue-500 to-cyan-500',
  'from-amber-500 via-orange-500 to-rose-500',
  'from-fuchsia-500 via-pink-500 to-rose-500',
];

function useLiveClock() {
  const [now, setNow] = useState(() => new Date());
  useEffect(() => {
    const id = setInterval(() => setNow(new Date()), 1000);
    return () => clearInterval(id);
  }, []);
  return {
    todayIso: getTodayLocalIso(now),
    timeText: now.toLocaleTimeString('id-ID', {
      hour: '2-digit',
      minute: '2-digit',
      second: '2-digit',
    }),
    dateText: now.toLocaleDateString('id-ID', {
      weekday: 'long',
      day: 'numeric',
      month: 'long',
      year: 'numeric',
    }),
  };
}

function getRelativeDayLabel(j: CbtJadwal, todayIso: string): string {
  const phase = getJadwalPhase(j, todayIso);
  if (phase === 'nonaktif') return 'Belum ditayangkan ke akun siswa';
  const parseUtc = (iso: string) => {
    const [y, m, d] = iso.split('-').map(Number);
    return Date.UTC(y, m - 1, d);
  };
  const todayMs = parseUtc(todayIso);
  if (phase === 'akan_datang' && j.tgl_mulai) {
    const diff = Math.max(1, Math.round((parseUtc(j.tgl_mulai) - todayMs) / 86_400_000));
    return `Dimulai ${diff} hari lagi`;
  }
  if (phase === 'berakhir' && j.tgl_selesai) {
    const diff = Math.max(1, Math.round((todayMs - parseUtc(j.tgl_selesai)) / 86_400_000));
    return `Selesai ${diff} hari yang lalu`;
  }
  if (j.tgl_selesai) {
    const rem = Math.round((parseUtc(j.tgl_selesai) - todayMs) / 86_400_000);
    if (rem === 0) return 'Berakhir hari ini';
    return `Aktif berlangsung · Sisa ${rem} hari`;
  }
  return 'Sedang berlangsung saat ini';
}

export const CbtJadwalView: React.FC<CbtJadwalViewProps> = ({ db, onRefresh }) => {
  const { todayIso, timeText, dateText } = useLiveClock();
  const activeTp = db.master_tp.find((t) => t.active === 1);
  const activeSmt = db.master_smt.find((s) => s.active === 1);

  const [msg, setMsg] = useState('');
  const [syncing, setSyncing] = useState(false);
  const [searchQuery, setSearchQuery] = useState('');
  const [phaseFilter, setPhaseFilter] = useState<'all' | JadwalPhase>('all');
  const [jenisFilter, setJenisFilter] = useState<string>('all');
  const [jadwalModal, setJadwalModal] = useState<Partial<CbtJadwal> | null>(null);

  const notify = (m: string) => {
    setMsg(m);
    setTimeout(() => setMsg(''), 3500);
  };

  const handleSync = async () => {
    setSyncing(true);
    try {
      await onRefresh();
      notify('Jadwal ujian disinkronkan dengan waktu saat ini.');
    } finally {
      setSyncing(false);
    }
  };

  const { enrichedJadwal, phaseCounts, runningExamStudents, finishedExamStudents } = useMemo(() => {
    const counts: Record<JadwalPhase, number> = {
      berlangsung: 0,
      akan_datang: 0,
      berakhir: 0,
      nonaktif: 0,
    };

    const items = db.cbt_jadwal.map((j) => {
      const bank = db.cbt_bank_soal.find((b) => b.id_bank === j.id_bank);
      const mapel = db.master_mapel.find((m) => m.id_mapel === bank?.bank_mapel_id);
      const guru = db.master_guru.find((g) => g.id_guru === bank?.bank_guru_id);
      const jenis = db.cbt_jenis.find((jn) => jn.id_jenis === j.id_jenis);
      const targetClasses = getMatchingBankClasses(bank, db.master_kelas);
      const phase = getJadwalPhase(j, todayIso);
      counts[phase] += 1;

      const targetSiswaIds = new Set<number>();
      for (const kls of targetClasses) {
        for (const sid of kls.jumlah_siswa) targetSiswaIds.add(sid);
      }
      const totalTargetSiswa =
        targetSiswaIds.size > 0 ? targetSiswaIds.size : Math.max(db.master_siswa.length, 1);

      const durRows = db.cbt_durasi_siswa.filter((d) => d.id_jadwal === j.id_jadwal);
      const sedangUjian = durRows.filter((d) => d.status === 1).length;
      const selesaiUjian = durRows.filter((d) => d.status === 2).length;
      const totalQ = bank
        ? (() => {
            const activeSoals = db.cbt_soal.filter(
              (s) => s.bank_id === bank.id_bank && Number(s.tampilkan ?? 1) === 1
            );
            const pick = (avail: number, limit: number) => (limit > 0 ? Math.min(limit, avail) : avail);
            return (
              pick(activeSoals.filter((s) => s.jenis === 1).length, Number(bank.tampil_pg || 0)) +
              pick(activeSoals.filter((s) => s.jenis === 2).length, Number(bank.tampil_kompleks || 0)) +
              pick(activeSoals.filter((s) => s.jenis === 3).length, Number(bank.tampil_jodohkan || 0)) +
              pick(activeSoals.filter((s) => s.jenis === 4).length, Number(bank.tampil_isian || 0)) +
              pick(activeSoals.filter((s) => s.jenis === 5).length, Number(bank.tampil_esai || 0))
            );
          })()
        : 0;

      return {
        jadwal: j,
        bank,
        mapel,
        guru,
        jenis,
        targetClasses,
        phase,
        totalTargetSiswa,
        sedangUjian,
        selesaiUjian,
        totalQ,
      };
    });

    // Sort: berlangsung first, then akan_datang, nonaktif, berakhir
    const order: Record<JadwalPhase, number> = {
      berlangsung: 0,
      akan_datang: 1,
      nonaktif: 2,
      berakhir: 3,
    };
    items.sort((a, b) => order[a.phase] - order[b.phase] || b.jadwal.id_jadwal - a.jadwal.id_jadwal);

    const running = db.cbt_durasi_siswa.filter((d) => d.status === 1).length;
    const finished = db.cbt_durasi_siswa.filter((d) => d.status === 2).length;

    return {
      enrichedJadwal: items,
      phaseCounts: counts,
      runningExamStudents: running,
      finishedExamStudents: finished,
    };
  }, [
    db.cbt_jadwal,
    db.cbt_bank_soal,
    db.master_mapel,
    db.master_guru,
    db.cbt_jenis,
    db.master_kelas,
    db.master_siswa.length,
    db.cbt_durasi_siswa,
    todayIso,
  ]);

  const filteredJadwal = useMemo(() => {
    const q = searchQuery.trim().toLowerCase();
    return enrichedJadwal.filter((item) => {
      if (phaseFilter !== 'all' && item.phase !== phaseFilter) return false;
      if (jenisFilter !== 'all' && String(item.jadwal.id_jenis) !== jenisFilter) return false;
      if (!q) return true;
      const hay = [
        item.bank?.bank_kode,
        item.bank?.bank_nama,
        item.mapel?.nama_mapel,
        item.guru?.nama_guru,
        item.jenis?.kode_jenis,
        item.jenis?.nama_jenis,
        ...item.targetClasses.map((k) => k.nama_kelas),
      ]
        .filter(Boolean)
        .join(' ')
        .toLowerCase();
      return hay.includes(q);
    });
  }, [enrichedJadwal, phaseFilter, jenisFilter, searchQuery]);

  const totalJadwal = db.cbt_jadwal.length;
  const activeSyncedCount = db.cbt_jadwal.filter((j) => j.status === 1).length;
  const hasActiveFilters =
    searchQuery.trim() !== '' || phaseFilter !== 'all' || jenisFilter !== 'all';

  const openCreateModal = () => {
    setJadwalModal({
      id_bank: db.cbt_bank_soal[0]?.id_bank || 1,
      id_jenis: db.cbt_jenis[0]?.id_jenis || 3,
      tgl_mulai: todayIso,
      tgl_selesai: addDaysLocalIso(todayIso, 14),
      durasi_ujian: 90,
      acak_soal: 1,
      acak_opsi: 1,
      hasil_tampil: 1,
      token: 1,
      status: 1,
      ulang: 0,
      reset_login: 1,
    });
  };

  return (
    <div className="space-y-3">
      {msg && (
        <div className="px-3.5 py-2 bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-medium rounded-xl flex items-center gap-2 cbt-fade-up">
          <CheckCircle2 className="w-4 h-4 text-emerald-600 shrink-0" />
          <span>{msg}</span>
        </div>
      )}

      {/* Vibrant Animated Hero Banner */}
      <section className="relative overflow-hidden rounded-xl bg-gradient-to-br from-indigo-600 via-sky-600 to-teal-500 cbt-animated-gradient text-white px-4 py-3.5 shadow-md cbt-fade-up">
        <span
          aria-hidden="true"
          className="pointer-events-none absolute -top-16 -right-10 w-56 h-56 rounded-full bg-white/15 blur-2xl cbt-float-orb"
        />
        <span
          aria-hidden="true"
          className="pointer-events-none absolute -bottom-16 left-1/3 w-64 h-64 rounded-full bg-emerald-300/20 blur-2xl cbt-float-orb-reverse"
        />
        <div
          aria-hidden="true"
          className="pointer-events-none absolute inset-y-0 w-1/3 bg-gradient-to-r from-transparent via-white/15 to-transparent cbt-shimmer-sweep"
        />

        <div className="relative flex flex-col lg:flex-row lg:items-center justify-between gap-3">
          <div className="space-y-1 min-w-0">
            <div className="inline-flex items-center gap-1.5 text-xs font-medium text-sky-100">
              <Sparkles className="w-3.5 h-3.5 shrink-0" />
              <span className="tabular-nums">
                Tahun Pelajaran {activeTp?.tahun || '-'} ({activeSmt?.nama_smt || activeSmt?.smt || '-'}) · Waktu Aktual
              </span>
            </div>
            <h2 className="font-display text-xl sm:text-2xl font-bold tracking-tight">
              Jadwal Ujian CBT Berlangsung
            </h2>
            <p className="text-xs sm:text-sm text-white/85 tabular-nums">
              {phaseCounts.berlangsung} Berlangsung Saat Ini · {activeSyncedCount} Tersinkron ke Akun Siswa ·{' '}
              {db.cbt_sesi.length} Sesi Pelaksanaan · {runningExamStudents} Siswa Sedang Ujian
            </p>
          </div>

          <div className="flex flex-wrap items-center gap-3 shrink-0">
            <div className="px-4 py-2.5 rounded-xl bg-white/15 backdrop-blur-sm border border-white/25 text-right">
              <div className="font-mono text-lg font-bold leading-none tabular-nums">
                {timeText}
              </div>
              <div className="text-[11px] text-white/85 mt-1">{dateText}</div>
            </div>
            <button
              type="button"
              disabled={syncing}
              onClick={() => void handleSync()}
              className="px-3.5 py-3 bg-white/15 hover:bg-white/25 border border-white/30 text-white text-xs font-bold rounded-xl backdrop-blur-sm flex items-center gap-1.5 transition-all whitespace-nowrap shrink-0 cursor-pointer disabled:opacity-60"
            >
              <RefreshCw className={`w-4 h-4 ${syncing ? 'animate-spin' : ''}`} />
              <span>Sinkronkan</span>
            </button>
            <button
              type="button"
              onClick={openCreateModal}
              className="px-4 py-3 bg-white text-teal-700 hover:bg-teal-50 text-xs font-bold rounded-xl shadow-md flex items-center gap-2 transition-all hover:-translate-y-0.5 whitespace-nowrap shrink-0 cursor-pointer"
            >
              <Plus className="w-4 h-4" />
              <span>Tambah Jadwal</span>
            </button>
          </div>
        </div>
      </section>

      {/* 4 Vibrant KPI Summary Cards */}
      <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
        <div className="group relative overflow-hidden rounded-xl bg-gradient-to-br from-emerald-500 to-teal-600 text-white p-3 sm:p-3.5 shadow-sm transition-all hover:-translate-y-0.5 hover:shadow-md cbt-fade-up cbt-stagger-1">
          <span
            aria-hidden="true"
            className="absolute -right-6 -bottom-6 w-20 h-20 rounded-full bg-white/10 transition-transform group-hover:scale-125"
          />
          <div className="flex items-center justify-between text-emerald-100 text-xs font-semibold">
            <span>Berlangsung Saat Ini</span>
            <span className="w-8 h-8 rounded-lg bg-white/20 flex items-center justify-center">
              <CalendarCheck className="w-4 h-4" />
            </span>
          </div>
          <div className="font-display text-2xl font-bold mt-1.5 tabular-nums">
            {phaseCounts.berlangsung}
          </div>
          <div className="text-[11px] text-emerald-100 mt-0.5 tabular-nums">
            Aktif untuk tanggal {formatShortDateId(todayIso)}
          </div>
        </div>

        <div className="group relative overflow-hidden rounded-xl bg-gradient-to-br from-sky-500 to-blue-600 text-white p-3 sm:p-3.5 shadow-sm transition-all hover:-translate-y-0.5 hover:shadow-md cbt-fade-up cbt-stagger-2">
          <span
            aria-hidden="true"
            className="absolute -right-6 -bottom-6 w-20 h-20 rounded-full bg-white/10 transition-transform group-hover:scale-125"
          />
          <div className="flex items-center justify-between text-sky-100 text-xs font-semibold">
            <span>Tersinkron ke Siswa</span>
            <span className="w-8 h-8 rounded-lg bg-white/20 flex items-center justify-center">
              <Users className="w-4 h-4" />
            </span>
          </div>
          <div className="font-display text-2xl font-bold mt-1.5 tabular-nums">
            {activeSyncedCount}
          </div>
          <div className="text-[11px] text-sky-100 mt-0.5 tabular-nums">
            Dari {totalJadwal} total jadwal ujian · {db.master_kelas.length} kelas
          </div>
        </div>

        <div className="group relative overflow-hidden rounded-xl bg-gradient-to-br from-violet-500 to-purple-600 text-white p-3 sm:p-3.5 shadow-sm transition-all hover:-translate-y-0.5 hover:shadow-md cbt-fade-up cbt-stagger-3">
          <span
            aria-hidden="true"
            className="absolute -right-6 -bottom-6 w-20 h-20 rounded-full bg-white/10 transition-transform group-hover:scale-125"
          />
          <div className="flex items-center justify-between text-violet-100 text-xs font-semibold">
            <span>Aktivitas Peserta Live</span>
            <span className="w-8 h-8 rounded-lg bg-white/20 flex items-center justify-center">
              <Activity className="w-4 h-4" />
            </span>
          </div>
          <div className="font-display text-2xl font-bold mt-1.5 tabular-nums">
            {runningExamStudents}
          </div>
          <div className="text-[11px] text-violet-100 mt-0.5 tabular-nums">
            Sedang mengerjakan · {finishedExamStudents} selesai
          </div>
        </div>

        <div className="group relative overflow-hidden rounded-xl bg-gradient-to-br from-amber-500 via-orange-500 to-rose-500 text-white p-3 sm:p-3.5 shadow-sm transition-all hover:-translate-y-0.5 hover:shadow-md cbt-fade-up cbt-stagger-4">
          <span
            aria-hidden="true"
            className="absolute -right-6 -bottom-6 w-20 h-20 rounded-full bg-white/10 transition-transform group-hover:scale-125"
          />
          <div className="flex items-center justify-between text-amber-50 text-xs font-semibold">
            <span>Mendatang &amp; Selesai</span>
            <span className="w-8 h-8 rounded-lg bg-white/20 flex items-center justify-center">
              <Clock className="w-4 h-4" />
            </span>
          </div>
          <div className="font-display text-2xl font-bold mt-1.5 tabular-nums">
            {phaseCounts.akan_datang + phaseCounts.berakhir}
          </div>
          <div className="text-[11px] text-amber-50 mt-0.5 tabular-nums">
            {phaseCounts.akan_datang} akan datang · {phaseCounts.nonaktif} nonaktif
          </div>
        </div>
      </div>

      {/* Phase Distribution & Search Filter Bar */}
      <section className="bg-white border border-slate-200 rounded-xl p-3 sm:p-3.5 shadow-xs space-y-3 cbt-fade-up cbt-stagger-2">
        <div className="flex flex-col lg:flex-row lg:items-center justify-between gap-3">
          <div>
            <h3 className="font-display text-sm font-bold text-slate-900">
              Distribusi Status Jadwal &amp; Pencarian Cepat
            </h3>
            <p className="text-xs text-slate-500 mt-0.5 tabular-nums">
              Menampilkan {filteredJadwal.length} dari {totalJadwal} jadwal ujian · Status dihitung otomatis sesuai tanggal hari ini
            </p>
          </div>
          <div className="flex flex-wrap items-center gap-3 text-xs text-slate-600 tabular-nums">
            {(['berlangsung', 'akan_datang', 'berakhir', 'nonaktif'] as const).map((ph) => (
              <span key={ph} className="inline-flex items-center gap-1.5 font-medium">
                <span className={`w-2.5 h-2.5 rounded-full ${PHASE_META[ph].dotClass}`} />
                <span>
                  {PHASE_META[ph].shortLabel}:{' '}
                  <strong className="text-slate-900">{phaseCounts[ph]}</strong>
                </span>
              </span>
            ))}
          </div>
        </div>

        <div className="h-3 w-full bg-slate-100 rounded-full overflow-hidden flex">
          {totalJadwal === 0 ? (
            <div className="h-full w-full bg-slate-200/70" />
          ) : (
            (['berlangsung', 'akan_datang', 'berakhir', 'nonaktif'] as const).map((ph) => {
              const count = phaseCounts[ph];
              if (count === 0) return null;
              const pct = (count / totalJadwal) * 100;
              return (
                <div
                  key={ph}
                  style={{ width: `${pct}%` }}
                  className={`h-full bg-gradient-to-r ${PHASE_META[ph].barClass} cbt-bar-grow`}
                  title={`${PHASE_META[ph].label}: ${count} jadwal`}
                />
              );
            })
          )}
        </div>

        <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-2.5 pt-1">
          <div className="relative lg:col-span-6">
            <Search className="w-3.5 h-3.5 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" />
            <input
              type="text"
              value={searchQuery}
              onChange={(e) => setSearchQuery(e.target.value)}
              placeholder="Cari kode bank, mata pelajaran, guru, atau kelas target..."
              className="w-full pl-8 pr-8 py-2 text-xs bg-slate-50 focus:bg-white border border-slate-200 focus:border-teal-400 rounded-xl outline-none transition-colors"
            />
            {searchQuery && (
              <button
                type="button"
                onClick={() => setSearchQuery('')}
                className="absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 cursor-pointer"
              >
                <X className="w-3.5 h-3.5" />
              </button>
            )}
          </div>

          <div className="lg:col-span-3">
            <select
              value={phaseFilter}
              onChange={(e) => setPhaseFilter(e.target.value as 'all' | JadwalPhase)}
              className="w-full px-3 py-2 text-xs bg-slate-50 focus:bg-white border border-slate-200 focus:border-teal-400 rounded-xl outline-none"
            >
              <option value="all">Semua Status Jadwal</option>
              <option value="berlangsung">Berlangsung Saat Ini</option>
              <option value="akan_datang">Akan Datang</option>
              <option value="berakhir">Sudah Berakhir</option>
              <option value="nonaktif">Nonaktif (Draft)</option>
            </select>
          </div>

          <div className="lg:col-span-3 flex items-center gap-1.5">
            <select
              value={jenisFilter}
              onChange={(e) => setJenisFilter(e.target.value)}
              className="w-full px-3 py-2 text-xs bg-slate-50 focus:bg-white border border-slate-200 focus:border-teal-400 rounded-xl outline-none"
            >
              <option value="all">Semua Jenis Ujian</option>
              {db.cbt_jenis.map((jn) => (
                <option key={jn.id_jenis} value={String(jn.id_jenis)}>
                  {jn.kode_jenis} - {jn.nama_jenis}
                </option>
              ))}
            </select>
            {hasActiveFilters && (
              <button
                type="button"
                onClick={() => {
                  setSearchQuery('');
                  setPhaseFilter('all');
                  setJenisFilter('all');
                }}
                className="p-2 text-slate-600 hover:text-rose-600 bg-slate-100 hover:bg-rose-50 rounded-xl shrink-0 cursor-pointer"
                title="Reset Filter"
              >
                <Filter className="w-3.5 h-3.5" />
              </button>
            )}
          </div>
        </div>
      </section>

      {/* Jadwal Cards Grid */}
      {filteredJadwal.length === 0 ? (
        <section className="bg-white border border-slate-200 rounded-xl p-4 text-center space-y-2.5 cbt-fade-up">
          <div className="w-10 h-10 rounded-xl bg-gradient-to-br from-sky-500 to-teal-500 text-white flex items-center justify-center mx-auto shadow-sm">
            <Calendar className="w-5 h-5" />
          </div>
          <h3 className="font-display text-sm font-bold text-slate-900">
            {totalJadwal === 0
              ? 'Belum Ada Jadwal Ujian CBT'
              : 'Tidak Ada Jadwal yang Cocok dengan Filter'}
          </h3>
          <p className="text-xs text-slate-500 max-w-md mx-auto">
            {totalJadwal === 0
              ? 'Klik Tambah Jadwal untuk menjadwalkan bank soal agar langsung tampil dan tersinkron di akun siswa.'
              : 'Ubah kata kunci pencarian atau reset filter untuk melihat jadwal lainnya.'}
          </p>
        </section>
      ) : (
        <div className="grid grid-cols-1 lg:grid-cols-2 gap-3">
          {filteredJadwal.map((item, idx) => {
            const {
              jadwal: j,
              bank,
              mapel,
              guru,
              jenis,
              targetClasses,
              phase,
              totalTargetSiswa,
              sedangUjian,
              selesaiUjian,
              totalQ,
            } = item;
            const meta = PHASE_META[phase];
            const stripGrad =
              phase === 'berlangsung'
                ? CARD_STRIP_ACCENTS[idx % CARD_STRIP_ACCENTS.length]
                : meta.stripGrad;
            const targetLabel =
              targetClasses.length > 0
                ? targetClasses.map((k) => k.nama_kelas).join(', ')
                : `Tingkat ${bank?.bank_level || '-'}`;
            const runningPct = Math.min(100, Math.round((sedangUjian / totalTargetSiswa) * 100));
            const donePct = Math.min(100, Math.round((selesaiUjian / totalTargetSiswa) * 100));
            const staggerClass =
              idx === 0
                ? 'cbt-stagger-1'
                : idx === 1
                  ? 'cbt-stagger-2'
                  : idx === 2
                    ? 'cbt-stagger-3'
                    : 'cbt-stagger-4';

            return (
              <article
                key={j.id_jadwal}
                className={`group bg-white border border-slate-200/90 hover:border-teal-300 rounded-xl overflow-hidden shadow-xs hover:shadow-md transition-all duration-200 hover:-translate-y-0.5 flex flex-col justify-between cbt-fade-up ${staggerClass}`}
              >
                <div>
                  <div className={`h-1 w-full bg-gradient-to-r ${stripGrad}`} />
                  <div className="p-3 sm:p-3.5 space-y-2.5">
                    {/* Card Header */}
                    <div className="flex items-start justify-between gap-3">
                      <div className="flex items-start gap-3 min-w-0">
                        <span
                          className={`w-11 h-11 rounded-xl bg-gradient-to-br ${meta.iconGrad} text-white flex items-center justify-center shrink-0 shadow-sm transition-transform duration-200 group-hover:scale-105`}
                        >
                          <Calendar className="w-5 h-5" />
                        </span>
                        <div className="min-w-0">
                          <div className="flex flex-wrap items-center gap-x-2 gap-y-0.5 text-[11px] text-slate-500 tabular-nums">
                            <span className="font-mono font-bold text-slate-800">
                              {jenis?.kode_jenis || 'CBT'}
                            </span>
                            <span>·</span>
                            <span className="font-mono font-semibold text-teal-700">
                              {bank?.bank_kode || '-'}
                            </span>
                            <span>·</span>
                            <span>{totalQ} Butir</span>
                            <span>·</span>
                            <span className="font-semibold text-slate-700">
                              {j.durasi_ujian} Menit
                            </span>
                          </div>
                          <h3 className="font-display text-base font-bold text-slate-900 mt-0.5 truncate">
                            {mapel?.nama_mapel || bank?.bank_nama || 'Ujian CBT'}
                          </h3>
                          <p className="text-xs text-slate-600 truncate">
                            {bank?.bank_nama || '-'} · {guru?.nama_guru || 'Guru Pengampu'}
                          </p>
                          <p className="text-[11px] text-teal-700 font-medium mt-0.5 truncate">
                            Kelas Target: {targetLabel}
                          </p>
                        </div>
                      </div>

                      <div className="text-right shrink-0">
                        <div
                          className={`inline-flex items-center gap-1 text-xs font-bold ${meta.textClass}`}
                        >
                          {phase === 'berlangsung' ? (
                            <CalendarCheck className="w-3.5 h-3.5" />
                          ) : phase === 'akan_datang' ? (
                            <Clock className="w-3.5 h-3.5" />
                          ) : phase === 'berakhir' ? (
                            <CheckCircle2 className="w-3.5 h-3.5" />
                          ) : (
                            <PauseCircle className="w-3.5 h-3.5" />
                          )}
                          <span>{meta.shortLabel}</span>
                        </div>
                        <div className="text-[11px] text-slate-500 mt-0.5 tabular-nums">
                          {j.durasi_ujian} mnt
                        </div>
                      </div>
                    </div>

                    {/* Period & Countdown Strip */}
                    <div
                      className={`px-3.5 py-2.5 rounded-xl border flex flex-wrap items-center justify-between gap-2 text-xs ${meta.surfaceClass}`}
                    >
                      <div className="font-medium tabular-nums flex items-center gap-1.5">
                        <Clock className="w-3.5 h-3.5 shrink-0" />
                        <span>
                          {formatShortDateId(j.tgl_mulai)} s/d {formatShortDateId(j.tgl_selesai)}
                        </span>
                      </div>
                      <span className="text-[11px] font-semibold tabular-nums">
                        {getRelativeDayLabel(j, todayIso)}
                      </span>
                    </div>

                    {/* Live Participation Progress Bar */}
                    <div className="space-y-1.5">
                      <div className="flex items-center justify-between text-[11px] text-slate-600 tabular-nums">
                        <span className="font-medium flex items-center gap-1">
                          <Layers className="w-3.5 h-3.5 text-teal-600" />
                          Progres Peserta ({sedangUjian} mengerjakan · {selesaiUjian} selesai /{' '}
                          {totalTargetSiswa} target)
                        </span>
                        <span className="font-mono font-bold text-slate-800">
                          {Math.min(100, runningPct + donePct)}%
                        </span>
                      </div>
                      <div className="h-2 w-full rounded-full bg-slate-100 overflow-hidden flex">
                        {donePct > 0 && (
                          <div
                            style={{ width: `${donePct}%` }}
                            className="h-full bg-gradient-to-r from-emerald-500 to-teal-500 cbt-bar-grow"
                            title={`Selesai: ${selesaiUjian} siswa`}
                          />
                        )}
                        {runningPct > 0 && (
                          <div
                            style={{ width: `${runningPct}%` }}
                            className="h-full bg-gradient-to-r from-amber-400 to-orange-500 cbt-bar-grow"
                            title={`Sedang mengerjakan: ${sedangUjian} siswa`}
                          />
                        )}
                      </div>
                    </div>

                    {/* Security / Exam Configuration Meta */}
                    <div className="flex flex-wrap items-center gap-x-3 gap-y-1 text-[11px] text-slate-600">
                      <span className="inline-flex items-center gap-1 font-medium">
                        <KeyRound className="w-3 h-3 text-amber-600" />
                        {j.token === 1 ? 'Wajib Token' : 'Tanpa Token'}
                      </span>
                      <span>·</span>
                      <span>{j.acak_soal === 1 ? 'Acak Soal' : 'Soal Urut'}</span>
                      <span>·</span>
                      <span>{j.acak_opsi === 1 ? 'Acak Opsi' : 'Opsi Tetap'}</span>
                      {j.reset_login === 1 && (
                        <>
                          <span>·</span>
                          <span className="inline-flex items-center gap-1 text-indigo-700 font-medium">
                            <ShieldCheck className="w-3 h-3" />
                            Anti-Pindah Tab
                          </span>
                        </>
                      )}
                    </div>
                  </div>
                </div>

                {/* Action Footer */}
                <div className="px-3.5 sm:px-4 py-2.5 bg-slate-50/75 border-t border-slate-100 flex flex-wrap items-center justify-between gap-2">
                  <button
                    type="button"
                    onClick={async () => {
                      const nextStatus = j.status === 1 ? 0 : 1;
                      await apiFetch('/api/cbt/jadwal', {
                        method: 'POST',
                        body: JSON.stringify({ ...j, status: nextStatus }),
                      });
                      await onRefresh();
                      notify(
                        nextStatus === 1
                          ? `Jadwal ${bank?.bank_kode || ''} diaktifkan & disinkronkan ke akun siswa.`
                          : `Jadwal ${bank?.bank_kode || ''} dinonaktifkan.`
                      );
                    }}
                    className={`px-3 py-1.5 rounded-lg text-xs font-semibold border transition-colors whitespace-nowrap shrink-0 cursor-pointer ${
                      j.status === 1
                        ? 'bg-emerald-50 text-emerald-700 border-emerald-200 hover:bg-emerald-100'
                        : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-100'
                    }`}
                  >
                    {j.status === 1 ? '● Aktif di Siswa' : '○ Nonaktif'}
                  </button>

                  <div className="flex items-center gap-1.5 whitespace-nowrap shrink-0">
                    <button
                      type="button"
                      onClick={() => setJadwalModal(j)}
                      className="px-3 py-1.5 bg-white border border-slate-200 hover:border-teal-300 text-slate-700 hover:text-teal-700 text-xs font-semibold rounded-lg inline-flex items-center gap-1.5 transition-colors cursor-pointer"
                    >
                      <Edit2 className="w-3.5 h-3.5" />
                      <span>Edit</span>
                    </button>
                    <button
                      type="button"
                      onClick={async () => {
                        await apiFetch(`/api/cbt/jadwal/${j.id_jadwal}`, { method: 'DELETE' });
                        await onRefresh();
                        notify(`Jadwal ${bank?.bank_kode || ''} dihapus.`);
                      }}
                      className="p-1.5 text-rose-600 hover:bg-rose-50 rounded-lg transition-colors cursor-pointer"
                      title="Hapus Jadwal"
                    >
                      <Trash2 className="w-3.5 h-3.5" />
                    </button>
                  </div>
                </div>
              </article>
            );
          })}
        </div>
      )}

      {/* Modal Tambah / Edit Jadwal */}
      {jadwalModal && (
        <div className="fixed inset-0 bg-slate-900/55 backdrop-blur-xs z-50 flex items-center justify-center p-4">
          <div className="bg-white rounded-2xl border border-slate-200 max-w-lg w-full overflow-hidden shadow-xl cbt-fade-up">
            <div className="px-6 py-4 bg-gradient-to-r from-indigo-600 via-sky-600 to-teal-500 text-white flex items-center justify-between">
              <div className="flex items-center gap-2">
                <Calendar className="w-4 h-4" />
                <h3 className="font-display text-base font-bold">
                  {jadwalModal.id_jadwal ? 'Edit Jadwal Ujian CBT' : 'Tambah Jadwal Ujian CBT'}
                </h3>
              </div>
              <button
                type="button"
                onClick={() => setJadwalModal(null)}
                className="p-1.5 rounded-lg bg-white/15 hover:bg-white/25 text-white cursor-pointer"
              >
                <X className="w-4 h-4" />
              </button>
            </div>
            <form
              onSubmit={async (e) => {
                e.preventDefault();
                await apiFetch('/api/cbt/jadwal', {
                  method: 'POST',
                  body: JSON.stringify(jadwalModal),
                });
                setJadwalModal(null);
                await onRefresh();
                notify('Jadwal ujian disimpan & disinkronkan ke akun siswa.');
              }}
              className="p-4 space-y-4"
            >
              <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                  <label className="block text-xs font-semibold text-slate-700 mb-1">
                    Bank Soal
                  </label>
                  <select
                    value={jadwalModal.id_bank || 1}
                    onChange={(e) =>
                      setJadwalModal({ ...jadwalModal, id_bank: Number(e.target.value) })
                    }
                    className="w-full px-3 py-2 text-xs border border-slate-300 rounded-xl focus:border-teal-500 outline-none"
                  >
                    {db.cbt_bank_soal.map((b) => (
                      <option key={b.id_bank} value={b.id_bank}>
                        {b.bank_kode} - {b.bank_nama}
                      </option>
                    ))}
                  </select>
                </div>
                <div>
                  <label className="block text-xs font-semibold text-slate-700 mb-1">
                    Jenis Ujian
                  </label>
                  <select
                    value={jadwalModal.id_jenis || 3}
                    onChange={(e) =>
                      setJadwalModal({ ...jadwalModal, id_jenis: Number(e.target.value) })
                    }
                    className="w-full px-3 py-2 text-xs border border-slate-300 rounded-xl focus:border-teal-500 outline-none"
                  >
                    {db.cbt_jenis.map((jn) => (
                      <option key={jn.id_jenis} value={jn.id_jenis}>
                        {jn.kode_jenis} - {jn.nama_jenis}
                      </option>
                    ))}
                  </select>
                </div>
              </div>

              <div className="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div>
                  <label className="block text-xs font-semibold text-slate-700 mb-1">
                    Tgl Mulai
                  </label>
                  <input
                    type="date"
                    required
                    value={jadwalModal.tgl_mulai || todayIso}
                    onChange={(e) =>
                      setJadwalModal({ ...jadwalModal, tgl_mulai: e.target.value })
                    }
                    className="w-full px-2.5 py-2 text-xs border border-slate-300 rounded-xl focus:border-teal-500 outline-none"
                  />
                </div>
                <div>
                  <label className="block text-xs font-semibold text-slate-700 mb-1">
                    Tgl Selesai
                  </label>
                  <input
                    type="date"
                    required
                    value={jadwalModal.tgl_selesai || addDaysLocalIso(todayIso, 14)}
                    onChange={(e) =>
                      setJadwalModal({ ...jadwalModal, tgl_selesai: e.target.value })
                    }
                    className="w-full px-2.5 py-2 text-xs border border-slate-300 rounded-xl focus:border-teal-500 outline-none"
                  />
                </div>
                <div>
                  <label className="block text-xs font-semibold text-slate-700 mb-1">
                    Durasi (menit)
                  </label>
                  <input
                    type="number"
                    min={10}
                    required
                    value={jadwalModal.durasi_ujian || 90}
                    onChange={(e) =>
                      setJadwalModal({ ...jadwalModal, durasi_ujian: Number(e.target.value) })
                    }
                    className="w-full px-2.5 py-2 text-xs border border-slate-300 rounded-xl focus:border-teal-500 outline-none"
                  />
                </div>
              </div>

              <div className="grid grid-cols-1 sm:grid-cols-2 gap-2.5 text-xs pt-1 bg-slate-50 p-3.5 rounded-xl border border-slate-200/80">
                {[
                  ['status', 'Aktifkan Jadwal (Tampil di Siswa)'],
                  ['token', 'Wajib Token'],
                  ['acak_soal', 'Acak Urutan Soal'],
                  ['acak_opsi', 'Acak Opsi Jawaban'],
                  ['hasil_tampil', 'Tampilkan Nilai ke Siswa'],
                  ['ulang', 'Izinkan Ujian Ulang'],
                  ['reset_login', 'Deteksi Pindah Tab / Split-Screen'],
                ].map(([k, lbl]) => (
                  <label key={k} className="flex items-center gap-2 cursor-pointer text-slate-700">
                    <input
                      type="checkbox"
                      checked={Number(jadwalModal[k as keyof CbtJadwal] ?? 0) === 1}
                      onChange={(e) =>
                        setJadwalModal({ ...jadwalModal, [k]: e.target.checked ? 1 : 0 })
                      }
                    />
                    <span>{lbl}</span>
                  </label>
                ))}
              </div>

              <div className="flex justify-end gap-2 pt-3 border-t border-slate-200">
                <button
                  type="button"
                  onClick={() => setJadwalModal(null)}
                  className="px-4 py-2 text-xs font-medium border border-slate-200 hover:bg-slate-50 rounded-xl cursor-pointer"
                >
                  Batal
                </button>
                <button
                  type="submit"
                  className="px-4 py-2 text-xs font-bold bg-gradient-to-r from-teal-600 to-cyan-600 hover:from-teal-700 hover:to-cyan-700 text-white rounded-xl shadow-xs cursor-pointer"
                >
                  Simpan Jadwal
                </button>
              </div>
            </form>
          </div>
        </div>
      )}
    </div>
  );
};
