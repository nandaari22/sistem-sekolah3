import {
  AlertCircle,
  BookOpen,
  CheckCircle2,
  Clock3,
  ExternalLink,
  FileCheck2,
  Layers,
  Link2,
  Save,
  Search,
  Sparkles,
  Trash2,
  UserRound,
  X,
} from 'lucide-react';
import { useMemo, useState } from 'react';
import { api } from '../api.ts';
import type { SubjectItem, TeachingModuleItem, UserRole } from '../types.ts';
import { ConfirmDeleteModal } from './ConfirmDeleteModal.tsx';

interface TeachingModuleViewProps {
  subjects: SubjectItem[];
  teachingModules: TeachingModuleItem[];
  role: UserRole;
  isAdmin?: boolean;
  onRefresh: () => Promise<void>;
}

type StatusFilter = 'ALL' | 'LINKED' | 'EMPTY';

const CARD_PALETTES = [
  {
    bar: 'from-violet-500 via-purple-500 to-fuchsia-500',
    head: 'from-violet-50/90 via-purple-50/40 to-white',
    border: 'border-violet-200/75 hover:border-violet-400',
    iconBox: 'from-violet-500 to-fuchsia-600 shadow-violet-200/80',
    code: 'bg-violet-100/80 text-violet-800 border-violet-200',
    btn: 'from-violet-600 to-purple-600 hover:from-violet-700 hover:to-purple-700',
    open: 'bg-violet-50 text-violet-700 border-violet-200 hover:bg-violet-100',
    ring: 'focus:ring-violet-500 focus:border-violet-500',
  },
  {
    bar: 'from-sky-500 via-blue-500 to-indigo-500',
    head: 'from-sky-50/90 via-blue-50/40 to-white',
    border: 'border-sky-200/75 hover:border-sky-400',
    iconBox: 'from-sky-500 to-indigo-600 shadow-sky-200/80',
    code: 'bg-sky-100/80 text-sky-800 border-sky-200',
    btn: 'from-sky-600 to-blue-600 hover:from-sky-700 hover:to-blue-700',
    open: 'bg-sky-50 text-sky-700 border-sky-200 hover:bg-sky-100',
    ring: 'focus:ring-sky-500 focus:border-sky-500',
  },
  {
    bar: 'from-emerald-500 via-teal-500 to-cyan-500',
    head: 'from-emerald-50/90 via-teal-50/40 to-white',
    border: 'border-emerald-200/75 hover:border-emerald-400',
    iconBox: 'from-emerald-500 to-teal-600 shadow-emerald-200/80',
    code: 'bg-emerald-100/80 text-emerald-800 border-emerald-200',
    btn: 'from-emerald-600 to-teal-600 hover:from-emerald-700 hover:to-teal-700',
    open: 'bg-emerald-50 text-emerald-700 border-emerald-200 hover:bg-emerald-100',
    ring: 'focus:ring-emerald-500 focus:border-emerald-500',
  },
  {
    bar: 'from-amber-400 via-orange-500 to-rose-400',
    head: 'from-amber-50/90 via-orange-50/40 to-white',
    border: 'border-amber-200/75 hover:border-amber-400',
    iconBox: 'from-amber-500 to-orange-600 shadow-amber-200/80',
    code: 'bg-amber-100/80 text-amber-800 border-amber-200',
    btn: 'from-amber-500 to-orange-600 hover:from-amber-600 hover:to-orange-700',
    open: 'bg-amber-50 text-amber-800 border-amber-200 hover:bg-amber-100',
    ring: 'focus:ring-amber-500 focus:border-amber-500',
  },
  {
    bar: 'from-rose-500 via-pink-500 to-fuchsia-500',
    head: 'from-rose-50/90 via-pink-50/40 to-white',
    border: 'border-rose-200/75 hover:border-rose-400',
    iconBox: 'from-rose-500 to-pink-600 shadow-rose-200/80',
    code: 'bg-rose-100/80 text-rose-800 border-rose-200',
    btn: 'from-rose-500 to-pink-600 hover:from-rose-600 hover:to-pink-700',
    open: 'bg-rose-50 text-rose-700 border-rose-200 hover:bg-rose-100',
    ring: 'focus:ring-rose-500 focus:border-rose-500',
  },
  {
    bar: 'from-cyan-500 via-teal-500 to-indigo-500',
    head: 'from-cyan-50/90 via-teal-50/40 to-white',
    border: 'border-cyan-200/75 hover:border-cyan-400',
    iconBox: 'from-cyan-500 to-indigo-600 shadow-cyan-200/80',
    code: 'bg-cyan-100/80 text-cyan-800 border-cyan-200',
    btn: 'from-cyan-600 to-indigo-600 hover:from-cyan-700 hover:to-indigo-700',
    open: 'bg-cyan-50 text-cyan-700 border-cyan-200 hover:bg-cyan-100',
    ring: 'focus:ring-cyan-500 focus:border-cyan-500',
  },
];

export function TeachingModuleView({
  subjects,
  teachingModules,
  role,
  onRefresh,
}: TeachingModuleViewProps) {
  const [selectedSubjectFilter, setSelectedSubjectFilter] = useState<string>('ALL');
  const [statusFilter, setStatusFilter] = useState<StatusFilter>('ALL');
  const [searchQuery, setSearchQuery] = useState('');

  const [urlDrafts, setUrlDrafts] = useState<Record<string, string>>({});
  const [savingSubject, setSavingSubject] = useState<string | null>(null);
  const [deleteTargetSubject, setDeleteTargetSubject] = useState<string | null>(null);
  const [notice, setNotice] = useState('');
  const [error, setError] = useState('');

  const modulesMap = useMemo(() => {
    const map = new Map<string, TeachingModuleItem>();
    teachingModules.forEach((m) => {
      map.set(m.subject, m);
    });
    return map;
  }, [teachingModules]);

  const stats = useMemo(() => {
    const total = subjects.length;
    let linked = 0;
    subjects.forEach((s) => {
      const m = modulesMap.get(s.name);
      if (m?.fileUrl && m.fileUrl.trim() !== '') linked += 1;
    });
    const empty = Math.max(0, total - linked);
    const pct = total > 0 ? Math.round((linked / total) * 100) : 0;
    return { total, linked, empty, pct };
  }, [subjects, modulesMap]);

  const filteredSubjects = useMemo(() => {
    const q = searchQuery.trim().toLowerCase();
    return subjects.filter((subj) => {
      const mod = modulesMap.get(subj.name);
      const hasUrl = Boolean(mod?.fileUrl && mod.fileUrl.trim() !== '');
      const matchSubj = selectedSubjectFilter === 'ALL' || subj.name === selectedSubjectFilter;
      const matchStatus =
        statusFilter === 'ALL' ||
        (statusFilter === 'LINKED' && hasUrl) ||
        (statusFilter === 'EMPTY' && !hasUrl);
      const matchQ =
        !q ||
        subj.name.toLowerCase().includes(q) ||
        subj.code.toLowerCase().includes(q) ||
        subj.teacherName.toLowerCase().includes(q);
      return matchSubj && matchStatus && matchQ;
    });
  }, [subjects, modulesMap, selectedSubjectFilter, statusFilter, searchQuery]);

  function getDraftUrl(subjectName: string): string {
    if (urlDrafts[subjectName] !== undefined) {
      return urlDrafts[subjectName];
    }
    const existing = modulesMap.get(subjectName);
    return existing?.fileUrl || '';
  }

  function handleUrlChange(subjectName: string, val: string) {
    setUrlDrafts((prev) => ({ ...prev, [subjectName]: val }));
  }

  async function handleSaveUrl(subjectName: string) {
    const urlVal = getDraftUrl(subjectName).trim();
    setSavingSubject(subjectName);
    setError('');
    setNotice('');
    try {
      await api.saveTeachingModuleUrl({ subject: subjectName, fileUrl: urlVal });
      await onRefresh();
      setNotice(
        urlVal
          ? `Tautan modul ajar untuk ${subjectName} berhasil disimpan.`
          : `Tautan modul ajar untuk ${subjectName} dikosongkan.`
      );
    } catch (err) {
      setError(err instanceof Error ? err.message : 'Gagal menyimpan tautan modul ajar.');
    } finally {
      setSavingSubject(null);
    }
  }

  async function handleClearUrl(subjectName: string) {
    setUrlDrafts((prev) => ({ ...prev, [subjectName]: '' }));
    setSavingSubject(subjectName);
    setError('');
    setNotice('');
    try {
      await api.saveTeachingModuleUrl({ subject: subjectName, fileUrl: '' });
      await onRefresh();
      setNotice(`Tautan modul ajar untuk ${subjectName} telah dihapus.`);
    } catch (err) {
      setError(err instanceof Error ? err.message : 'Gagal menghapus tautan modul ajar.');
    } finally {
      setSavingSubject(null);
    }
  }

  return (
    <div className="space-y-6">
      {/* Hero Banner: Royal Violet – Fuchsia – Indigo Animated Gradient */}
      <section className="cbt-fade-up cbt-animated-gradient relative overflow-hidden bg-gradient-to-br from-violet-600 via-fuchsia-600 to-indigo-600 text-white rounded-3xl p-6 lg:px-8 lg:py-7 shadow-lg shadow-violet-900/15">
        <div
          aria-hidden="true"
          className="cbt-float-orb pointer-events-none absolute -right-14 -top-16 w-72 h-72 rounded-full bg-amber-300/25 blur-3xl"
        />
        <div
          aria-hidden="true"
          className="cbt-float-orb-reverse pointer-events-none absolute left-1/3 -bottom-24 w-64 h-64 rounded-full bg-cyan-300/25 blur-3xl"
        />
        <div
          aria-hidden="true"
          className="cbt-shimmer-sweep pointer-events-none absolute inset-y-0 w-1/2 bg-gradient-to-r from-transparent via-white/10 to-transparent"
        />

        <div className="relative z-10 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-6">
          <div className="space-y-3 max-w-2xl">
            <div className="flex flex-wrap items-center gap-x-2 gap-y-1 text-xs font-semibold text-fuchsia-100">
              <Sparkles className="w-4 h-4 text-amber-200 shrink-0" />
              <span>Perangkat Pembelajaran Digital</span>
              <span className="text-white/40">·</span>
              <span className="font-mono tabular-nums text-white">{stats.total} mapel</span>
              <span className="text-white/40">·</span>
              <span className="font-mono tabular-nums">{stats.linked} tersimpan</span>
              <span className="text-white/40">·</span>
              <span className="font-mono tabular-nums">{stats.pct}% lengkap</span>
            </div>

            <div className="flex items-start gap-3.5">
              <div className="hidden sm:flex w-12 h-12 rounded-2xl bg-white/15 backdrop-blur-sm border border-white/25 items-center justify-center shadow-inner shrink-0 mt-0.5">
                <BookOpen className="w-6 h-6 text-white" />
              </div>
              <div>
                <h2 className="text-2xl sm:text-3xl font-extrabold tracking-tight leading-tight">
                  Modul Ajar &amp; RPP Digital
                </h2>
                <p className="text-sm text-violet-50/95 leading-relaxed mt-1.5">
                  Kelola dan lampirkan tautan URL dokumen Modul Ajar (Google Drive, PDF, atau cloud
                  sekolah) secara rapi untuk setiap mata pelajaran.
                </p>
              </div>
            </div>
          </div>

          {/* Ringkasan Progress Bar di Hero */}
          <div className="w-full lg:w-72 bg-slate-950/20 backdrop-blur-md border border-white/25 rounded-2xl p-4 space-y-2.5 shrink-0">
            <div className="flex items-baseline justify-between gap-2">
              <span className="text-xs font-semibold text-fuchsia-100">Kelengkapan tautan</span>
              <span className="text-2xl font-extrabold font-mono tabular-nums text-white">
                {stats.pct}%
              </span>
            </div>
            <div className="h-2.5 w-full rounded-full bg-white/20 overflow-hidden">
              <div
                className="cbt-bar-grow h-full rounded-full bg-gradient-to-r from-amber-300 via-emerald-300 to-cyan-300 transition-all duration-500"
                style={{ width: `${stats.pct}%` }}
              />
            </div>
            <div className="flex items-center justify-between text-[11px] font-medium text-violet-100">
              <span className="font-mono tabular-nums">{stats.linked} terlampir</span>
              <span className="font-mono tabular-nums">{stats.empty} belum ada</span>
            </div>
          </div>
        </div>
      </section>

      {/* Inline Feedback Alerts */}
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
              <AlertCircle className="w-4 h-4" />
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

      {/* 4 Jewel KPI Cards */}
      <section className="cbt-fade-up cbt-stagger-1 grid grid-cols-2 lg:grid-cols-4 gap-3.5">
        <div className="relative overflow-hidden rounded-2xl border border-violet-200/80 bg-gradient-to-br from-violet-50/90 via-white to-purple-50/50 shadow-xs hover:-translate-y-0.5 hover:shadow-md transition-all">
          <div className="h-1.5 w-full bg-gradient-to-r from-violet-500 to-purple-600" />
          <div className="p-4 flex items-center gap-3.5">
            <div className="w-11 h-11 rounded-2xl bg-gradient-to-br from-violet-500 to-purple-600 text-white flex items-center justify-center shadow-sm shadow-violet-200 shrink-0">
              <Layers className="w-5 h-5" />
            </div>
            <div className="min-w-0">
              <div className="text-2xl font-extrabold font-mono tabular-nums text-violet-900 leading-none">
                {stats.total}
              </div>
              <div className="text-xs font-semibold text-slate-600 mt-1">Total Mata Pelajaran</div>
            </div>
          </div>
        </div>

        <div className="relative overflow-hidden rounded-2xl border border-emerald-200/80 bg-gradient-to-br from-emerald-50/90 via-white to-teal-50/50 shadow-xs hover:-translate-y-0.5 hover:shadow-md transition-all">
          <div className="h-1.5 w-full bg-gradient-to-r from-emerald-500 to-teal-500" />
          <div className="p-4 flex items-center gap-3.5">
            <div className="w-11 h-11 rounded-2xl bg-gradient-to-br from-emerald-500 to-teal-600 text-white flex items-center justify-center shadow-sm shadow-emerald-200 shrink-0">
              <FileCheck2 className="w-5 h-5" />
            </div>
            <div className="min-w-0">
              <div className="text-2xl font-extrabold font-mono tabular-nums text-emerald-900 leading-none">
                {stats.linked}
              </div>
              <div className="text-xs font-semibold text-slate-600 mt-1">Tautan Tersimpan</div>
            </div>
          </div>
        </div>

        <div className="relative overflow-hidden rounded-2xl border border-amber-200/80 bg-gradient-to-br from-amber-50/90 via-white to-orange-50/50 shadow-xs hover:-translate-y-0.5 hover:shadow-md transition-all">
          <div className="h-1.5 w-full bg-gradient-to-r from-amber-400 to-orange-500" />
          <div className="p-4 flex items-center gap-3.5">
            <div className="w-11 h-11 rounded-2xl bg-gradient-to-br from-amber-500 to-orange-500 text-white flex items-center justify-center shadow-sm shadow-amber-200 shrink-0">
              <Clock3 className="w-5 h-5" />
            </div>
            <div className="min-w-0">
              <div className="text-2xl font-extrabold font-mono tabular-nums text-amber-900 leading-none">
                {stats.empty}
              </div>
              <div className="text-xs font-semibold text-slate-600 mt-1">Belum Dilampirkan</div>
            </div>
          </div>
        </div>

        <div className="relative overflow-hidden rounded-2xl border border-fuchsia-200/80 bg-gradient-to-br from-fuchsia-50/90 via-white to-rose-50/50 shadow-xs hover:-translate-y-0.5 hover:shadow-md transition-all">
          <div className="h-1.5 w-full bg-gradient-to-r from-fuchsia-500 via-rose-500 to-indigo-500" />
          <div className="p-4 space-y-2">
            <div className="flex items-center gap-3">
              <div className="w-11 h-11 rounded-2xl bg-gradient-to-br from-fuchsia-500 to-rose-500 text-white flex items-center justify-center shadow-sm shadow-fuchsia-200 shrink-0">
                <Link2 className="w-5 h-5" />
              </div>
              <div className="min-w-0 flex-1">
                <div className="text-2xl font-extrabold font-mono tabular-nums text-fuchsia-900 leading-none">
                  {stats.pct}%
                </div>
                <div className="text-xs font-semibold text-slate-600 mt-1">Kelengkapan Modul</div>
              </div>
            </div>
          </div>
        </div>
      </section>

      {/* Filter Toolbar Card */}
      <section className="cbt-fade-up cbt-stagger-2 relative overflow-hidden bg-white border border-violet-100/90 rounded-3xl shadow-sm">
        <div
          aria-hidden="true"
          className="h-1.5 w-full bg-gradient-to-r from-violet-500 via-fuchsia-500 to-sky-500"
        />
        <div className="p-4 sm:p-5 flex flex-col lg:flex-row lg:items-center justify-between gap-3.5">
          <div className="flex flex-col sm:flex-row sm:items-center gap-2.5 flex-1">
            <select
              value={selectedSubjectFilter}
              onChange={(e) => setSelectedSubjectFilter(e.target.value)}
              className="px-3.5 py-2 text-xs font-semibold border border-violet-200 rounded-xl bg-violet-50/35 text-slate-800 focus:bg-white focus:outline-none focus:ring-2 focus:ring-violet-500 focus:border-violet-500"
            >
              <option value="ALL">Semua Mata Pelajaran ({subjects.length})</option>
              {subjects.map((s) => (
                <option key={s.id} value={s.name}>
                  {s.name}
                </option>
              ))}
            </select>

            <div className="inline-flex items-center p-1 rounded-xl bg-slate-100/90 border border-slate-200/80 gap-1 self-start">
              {(
                [
                  { key: 'ALL', label: 'Semua', active: 'from-violet-600 to-indigo-600' },
                  { key: 'LINKED', label: 'Tersimpan', active: 'from-emerald-500 to-teal-600' },
                  { key: 'EMPTY', label: 'Belum Ada', active: 'from-amber-500 to-orange-500' },
                ] as const
              ).map((opt) => {
                const active = statusFilter === opt.key;
                return (
                  <button
                    key={opt.key}
                    type="button"
                    onClick={() => setStatusFilter(opt.key)}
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

          <div className="flex flex-col sm:flex-row sm:items-center gap-3">
            <span className="text-xs font-medium text-slate-500 whitespace-nowrap">
              Menampilkan{' '}
              <strong className="font-mono tabular-nums text-violet-700">
                {filteredSubjects.length}
              </strong>{' '}
              dari <strong className="font-mono tabular-nums text-slate-800">{subjects.length}</strong>{' '}
              mapel
            </span>
            <div className="relative w-full sm:w-64">
              <Search className="w-4 h-4 text-violet-500 absolute left-3 top-1/2 -translate-y-1/2" />
              <input
                type="text"
                value={searchQuery}
                onChange={(e) => setSearchQuery(e.target.value)}
                placeholder="Cari mapel, kode, atau guru..."
                className="w-full pl-9 pr-3.5 py-2 text-xs font-medium border border-violet-200 rounded-xl bg-violet-50/25 focus:bg-white focus:outline-none focus:ring-2 focus:ring-violet-500 focus:border-violet-500"
              />
            </div>
          </div>
        </div>
      </section>

      {/* Subject Modules Grid */}
      {filteredSubjects.length === 0 ? (
        <div className="cbt-fade-up bg-white border border-violet-100 rounded-3xl p-10 text-center shadow-sm">
          <div className="w-14 h-14 rounded-2xl bg-gradient-to-br from-violet-100 to-fuchsia-100 text-violet-600 mx-auto flex items-center justify-center mb-3 shadow-inner">
            <FileCheck2 className="w-7 h-7" />
          </div>
          <h3 className="text-sm font-extrabold text-slate-900">Tidak Ada Mata Pelajaran</h3>
          <p className="text-xs text-slate-500 max-w-sm mx-auto mt-1">
            Belum ada mata pelajaran yang terdaftar atau sesuai dengan filter dan kata kunci
            pencarian Anda.
          </p>
        </div>
      ) : (
        <div className="cbt-fade-up cbt-stagger-3 grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
          {filteredSubjects.map((subj, idx) => {
            const mod = modulesMap.get(subj.name);
            const currentUrl = getDraftUrl(subj.name);
            const isSaving = savingSubject === subj.name;
            const hasSaved = Boolean(mod?.fileUrl && mod.fileUrl.trim() !== '');
            const palette = CARD_PALETTES[idx % CARD_PALETTES.length];

            return (
              <div
                key={subj.id}
                className={`group relative bg-white border ${palette.border} rounded-2xl overflow-hidden shadow-xs hover:shadow-lg hover:-translate-y-0.5 transition-all duration-200 flex flex-col justify-between`}
              >
                <div>
                  <div className={`h-1.5 w-full bg-gradient-to-r ${palette.bar}`} />

                  {/* Colored Card Header */}
                  <div className={`px-4 pt-4 pb-3 bg-gradient-to-br ${palette.head} border-b border-slate-100/80`}>
                    <div className="flex items-start justify-between gap-2.5">
                      <div className="flex items-start gap-3 min-w-0">
                        <div
                          className={`w-10 h-10 rounded-xl bg-gradient-to-br ${palette.iconBox} text-white flex items-center justify-center shadow-sm shrink-0 transition-transform duration-200 group-hover:scale-105`}
                        >
                          <BookOpen className="w-5 h-5" />
                        </div>
                        <div className="min-w-0">
                          <h3 className="text-sm font-extrabold text-slate-900 leading-snug line-clamp-2">
                            {subj.name}
                          </h3>
                          <p className="text-[11px] text-slate-600 flex items-center gap-1 mt-0.5 truncate">
                            <UserRound className="w-3 h-3 text-slate-400 shrink-0" />
                            <span className="truncate">{subj.teacherName || 'Guru Pengampu'}</span>
                          </p>
                        </div>
                      </div>
                      <span
                        className={`px-2 py-0.5 rounded-lg text-[11px] font-bold font-mono border shrink-0 ${palette.code}`}
                      >
                        {subj.code}
                      </span>
                    </div>

                    <div className="mt-2.5 flex items-center gap-2 text-[11px] font-medium text-slate-600">
                      <span className="font-mono tabular-nums">
                        KKTP <strong className="text-slate-900">{subj.kkm}</strong>
                      </span>
                      <span className="text-slate-300">·</span>
                      <span className="font-mono tabular-nums">
                        <strong className="text-slate-900">{subj.hoursPerWeek}</strong> JP / minggu
                      </span>
                    </div>
                  </div>

                  {/* URL Input Area */}
                  <div className="p-4 space-y-2">
                    <label className="block text-[11px] font-bold text-slate-700">
                      URL Modul Ajar (Google Drive / PDF)
                    </label>
                    <div className="flex items-center gap-2">
                      <input
                        type="url"
                        disabled={role !== 'guru'}
                        value={currentUrl}
                        onChange={(e) => handleUrlChange(subj.name, e.target.value)}
                        placeholder="https://drive.google.com/..."
                        className={`w-full px-3 py-2 text-xs font-medium border border-slate-300 rounded-xl bg-slate-50/70 focus:bg-white focus:outline-none focus:ring-2 ${palette.ring} disabled:opacity-60`}
                      />
                      {role === 'guru' && (
                        <button
                          type="button"
                          onClick={() => void handleSaveUrl(subj.name)}
                          disabled={isSaving}
                          className={`inline-flex items-center gap-1.5 px-3.5 py-2 text-xs font-bold text-white bg-gradient-to-r ${palette.btn} disabled:opacity-50 rounded-xl shadow-xs whitespace-nowrap shrink-0 transition-all cursor-pointer`}
                          title="Simpan Tautan URL"
                        >
                          <Save className="w-3.5 h-3.5" />
                          <span>{isSaving ? '...' : 'Simpan'}</span>
                        </button>
                      )}
                    </div>
                    {role !== 'guru' && (
                      <p className="text-[11px] text-slate-400">
                        Hanya guru yang dapat mengubah tautan dokumen.
                      </p>
                    )}
                  </div>
                </div>

                {/* Card Footer */}
                <div className="px-4 py-2.5 border-t border-slate-100 bg-slate-50/75 flex items-center justify-between gap-2 text-xs">
                  <div>
                    {hasSaved ? (
                      <span className="inline-flex items-center gap-1.5 text-emerald-700 font-bold text-[11px]">
                        <CheckCircle2 className="w-3.5 h-3.5 text-emerald-600 shrink-0" />
                        Tersimpan
                      </span>
                    ) : (
                      <span className="inline-flex items-center gap-1.5 text-amber-700/90 font-semibold text-[11px]">
                        <Clock3 className="w-3.5 h-3.5 text-amber-500 shrink-0" />
                        Belum ada tautan
                      </span>
                    )}
                  </div>

                  <div className="inline-flex items-center gap-1.5">
                    {hasSaved && mod?.fileUrl && (
                      <a
                        href={mod.fileUrl}
                        target="_blank"
                        rel="noopener noreferrer"
                        className={`inline-flex items-center gap-1 px-2.5 py-1 text-[11px] font-bold border rounded-lg whitespace-nowrap transition-colors ${palette.open}`}
                      >
                        Buka <ExternalLink className="w-3 h-3" />
                      </a>
                    )}
                    {role === 'guru' && hasSaved && (
                      <button
                        type="button"
                        onClick={() => setDeleteTargetSubject(subj.name)}
                        className="p-1.5 text-rose-500 bg-rose-50/70 hover:text-rose-700 hover:bg-rose-100 border border-rose-100 rounded-lg transition-colors cursor-pointer"
                        title="Hapus Tautan"
                      >
                        <Trash2 className="w-3.5 h-3.5" />
                      </button>
                    )}
                  </div>
                </div>
              </div>
            );
          })}
        </div>
      )}

      <ConfirmDeleteModal
        open={Boolean(deleteTargetSubject)}
        title="Hapus Tautan Modul Ajar"
        itemName={deleteTargetSubject || undefined}
        message="Apakah Anda yakin ingin menghapus tautan URL Modul Ajar untuk mata pelajaran ini?"
        loading={Boolean(deleteTargetSubject && savingSubject === deleteTargetSubject)}
        onCancel={() => {
          if (!savingSubject) setDeleteTargetSubject(null);
        }}
        onConfirm={async () => {
          if (!deleteTargetSubject) return;
          await handleClearUrl(deleteTargetSubject);
          setDeleteTargetSubject(null);
        }}
      />
    </div>
  );
}
