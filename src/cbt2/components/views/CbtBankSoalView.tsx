import React, { useEffect, useMemo, useRef, useState } from 'react';
import {
  ArrowLeft,
  BookOpen,
  CalendarCheck,
  CheckCircle2,
  Cloud,
  Edit2,
  ExternalLink,
  Filter,
  FolderOpen,
  ImagePlus,
  Layers,
  Loader2,
  Plus,
  RefreshCw,
  Search,
  Sigma,
  Sparkles,
  Trash2,
  Upload,
  Users,
  X,
} from 'lucide-react';
import type {
  CbtBankSoal,
  CbtSoal,
  Cbt2Database,
  JodohkanData,
} from '../../types/cbt2';
import type { MediaLibraryItem } from '../../../types';
import { api } from '../../../api';
import { resolveMediaAssetUrl } from '../../../utils/loginDefaults';
import { CBT2_DRIVE_FOLDER_ID } from '../../lib/studentPhoto';
import { apiFetch } from '../../lib/api';
import { getMatchingBankClasses, parseLevelKey } from '../../lib/jadwalSync';
import { MathEquationModal, MathText, hasMathFormula } from '../../../components/cbt/MathText';
import { MathRichContent, getWaliKelasOptions } from '../CbtMathText';
import { MenjodohkanLineBoard } from '../MenjodohkanLineBoard';
import { BankSoalDocImportModal } from './BankSoalDocImportModal';

interface CbtBankSoalViewProps {
  db: Cbt2Database;
  onRefresh: () => Promise<void>;
}

const JENIS_META: Record<
  1 | 2 | 3 | 4 | 5,
  {
    label: string;
    short: string;
    barClass: string;
    dotClass: string;
    headerClass: string;
    accentText: string;
  }
> = {
  1: {
    label: 'Pilihan Ganda',
    short: 'PG',
    barClass: 'from-sky-500 to-cyan-400',
    dotClass: 'bg-sky-500',
    headerClass: 'bg-gradient-to-r from-sky-50 via-cyan-50/70 to-white border-sky-200/80',
    accentText: 'text-sky-700',
  },
  2: {
    label: 'PG Kompleks',
    short: 'Komp',
    barClass: 'from-violet-500 to-purple-400',
    dotClass: 'bg-violet-500',
    headerClass: 'bg-gradient-to-r from-violet-50 via-purple-50/70 to-white border-violet-200/80',
    accentText: 'text-violet-700',
  },
  3: {
    label: 'Menjodohkan',
    short: 'Jodoh',
    barClass: 'from-amber-500 to-orange-400',
    dotClass: 'bg-amber-500',
    headerClass: 'bg-gradient-to-r from-amber-50 via-orange-50/70 to-white border-amber-200/80',
    accentText: 'text-amber-700',
  },
  4: {
    label: 'Isian Singkat',
    short: 'Isian',
    barClass: 'from-emerald-500 to-teal-400',
    dotClass: 'bg-emerald-500',
    headerClass: 'bg-gradient-to-r from-emerald-50 via-teal-50/70 to-white border-emerald-200/80',
    accentText: 'text-emerald-700',
  },
  5: {
    label: 'Uraian / Esai',
    short: 'Esai',
    barClass: 'from-rose-500 to-pink-400',
    dotClass: 'bg-rose-500',
    headerClass: 'bg-gradient-to-r from-rose-50 via-pink-50/70 to-white border-rose-200/80',
    accentText: 'text-rose-700',
  },
};

const BANK_STRIP_GRADIENTS = [
  'from-teal-500 via-cyan-500 to-sky-500',
  'from-indigo-500 via-violet-500 to-purple-500',
  'from-emerald-500 via-teal-500 to-cyan-500',
  'from-amber-500 via-orange-500 to-rose-500',
  'from-sky-500 via-blue-500 to-indigo-500',
  'from-rose-500 via-pink-500 to-fuchsia-500',
];

const BANK_ICON_GRADIENTS = [
  'from-teal-500 to-cyan-600',
  'from-indigo-500 to-violet-600',
  'from-emerald-500 to-teal-600',
  'from-amber-500 to-orange-600',
  'from-sky-500 to-blue-600',
  'from-rose-500 to-pink-600',
];

function useLiveClock() {
  const [now, setNow] = useState(() => new Date());
  useEffect(() => {
    const id = setInterval(() => setNow(new Date()), 1000);
    return () => clearInterval(id);
  }, []);
  return {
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

function stripHtml(html: string): string {
  return String(html || '')
    .replace(/<[^>]+>/g, ' ')
    .replace(/&nbsp;/gi, ' ')
    .replace(/\s+/g, ' ')
    .trim();
}

export const CbtBankSoalView: React.FC<CbtBankSoalViewProps> = ({ db, onRefresh }) => {
  const { timeText, dateText } = useLiveClock();
  const activeTp = db.master_tp.find((t) => t.active === 1);
  const activeSmt = db.master_smt.find((s) => s.active === 1);

  const [msg, setMsg] = useState('');
  const [selectedBankId, setSelectedBankId] = useState<number | null>(null);
  const [bankModal, setBankModal] = useState<Partial<CbtBankSoal> | null>(null);
  const [docImportBank, setDocImportBank] = useState<CbtBankSoal | null>(null);
  const [soalModal, setSoalModal] = useState<Partial<CbtSoal> | null>(null);

  // List filters
  const [searchQuery, setSearchQuery] = useState('');
  const [mapelFilter, setMapelFilter] = useState<string>('all');
  const [levelFilter, setLevelFilter] = useState<string>('all');
  const [scheduleFilter, setScheduleFilter] = useState<'all' | 'scheduled' | 'ready'>('all');

  // Inside Kelola Soal filters
  const [soalSearch, setSoalSearch] = useState('');
  const [soalTypeFilter, setSoalTypeFilter] = useState<0 | 1 | 2 | 3 | 4 | 5>(0);

  // Jodohkan & Kompleks editor state inside soalModal
  const [jodohKiri, setJodohKiri] = useState<string[]>(['Pernyataan 1', 'Pernyataan 2']);
  const [jodohKanan, setJodohKanan] = useState<string[]>(['Pasangan A', 'Pasangan B']);
  const [jodohMap, setJodohMap] = useState<Record<string, string[]>>({ '0': ['0'], '1': ['1'] });
  const [kompleksAns, setKompleksAns] = useState<string[]>(['A']);

  // Math equation modal target state
  const [mathTarget, setMathTarget] = useState<{
    field: 'soal' | 'opsi_a' | 'opsi_b' | 'opsi_c' | 'opsi_d' | 'opsi_e' | 'jawaban' | 'jodoh_kiri' | 'jodoh_kanan';
    idx?: number;
    label: string;
  } | null>(null);
  const soalTextareaRef = useRef<HTMLTextAreaElement>(null);

  // Google Drive media library state
  const [uploadingImgTarget, setUploadingImgTarget] = useState<string | null>(null);
  const [imgUploadErr, setImgUploadErr] = useState('');
  const [drivePickerTarget, setDrivePickerTarget] = useState<{
    label: string;
    currentValue: string;
    onSelect: (url: string) => void;
  } | null>(null);
  const [driveItems, setDriveItems] = useState<MediaLibraryItem[]>([]);
  const [driveFolderId, setDriveFolderId] = useState<string>(CBT2_DRIVE_FOLDER_ID);
  const [driveLoading, setDriveLoading] = useState(false);
  const [driveUploading, setDriveUploading] = useState(false);
  const [driveError, setDriveError] = useState('');
  const [driveNotice, setDriveNotice] = useState('');

  const notify = (m: string) => {
    setMsg(m);
    setTimeout(() => setMsg(''), 3500);
  };

  const extractDriveFileId = (raw?: string | null): string => {
    const s = String(raw || '').trim();
    const m1 = s.match(/\/api\/media-library\/drive\/([A-Za-z0-9_-]+)/i);
    if (m1?.[1]) return m1[1];
    const m2 = s.match(/[?&]id=([A-Za-z0-9_-]+)/i);
    if (m2?.[1] && s.includes('media_drive_file')) return m2[1];
    return '';
  };

  const readFileAsDataUrl = (file: File): Promise<string> =>
    new Promise((resolve, reject) => {
      const reader = new FileReader();
      reader.onload = () => resolve(String(reader.result || ''));
      reader.onerror = () => reject(new Error('Gagal membaca berkas gambar.'));
      reader.readAsDataURL(file);
    });

  const uploadImageToDrive = async (
    file: File,
    labelPrefix: string
  ): Promise<{ url: string; filename: string; driveUrl?: string }> => {
    const allowed = /^image\/(png|jpeg|jpg|webp|gif)$/i;
    if (!allowed.test(file.type) && !/\.(png|jpe?g|webp|gif)$/i.test(file.name)) {
      throw new Error('Format gambar harus PNG, JPG, WEBP, atau GIF.');
    }
    if (file.size > 4.5 * 1024 * 1024) {
      throw new Error('Ukuran gambar maksimal 4,5 MB.');
    }
    const dataUrl = await readFileAsDataUrl(file);
    const safeName = `${labelPrefix}_${file.name}`.replace(/[^a-zA-Z0-9._-]+/g, '_');
    const res = await fetch('/api/media-library', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        filename: safeName,
        dataUrl,
        category: 'cbt2',
      }),
    });
    const payload = await res.json().catch(() => ({}));
    if (!res.ok || !payload?.ok || !payload?.item?.url) {
      throw new Error(payload?.error || `Gagal mengunggah gambar ke Google Drive (${res.status}).`);
    }
    return {
      url: String(payload.item.url),
      filename: String(payload.item.filename || safeName),
      driveUrl: payload.item.driveUrl ? String(payload.item.driveUrl) : undefined,
    };
  };

  const loadDriveGallery = async () => {
    setDriveLoading(true);
    setDriveError('');
    setDriveNotice('');
    try {
      const res = await api.getMediaLibrary();
      if (res.driveFolderId) {
        setDriveFolderId(res.driveFolderId);
      }
      if (res.message) {
        setDriveNotice(res.message);
      }
      setDriveItems(Array.isArray(res.items) ? res.items : []);
    } catch (err: any) {
      setDriveError(err?.message || 'Gagal memuat galeri Google Drive.');
    } finally {
      setDriveLoading(false);
    }
  };

  const openDriveGallery = (target: {
    label: string;
    currentValue: string;
    onSelect: (url: string) => void;
  }) => {
    setDrivePickerTarget(target);
    void loadDriveGallery();
  };

  const handleModalDriveUpload = async (file: File | undefined | null) => {
    if (!file || !drivePickerTarget) return;
    setDriveUploading(true);
    setDriveError('');
    try {
      const uploaded = await uploadImageToDrive(file, 'cbt2_soal');
      await loadDriveGallery();
      drivePickerTarget.onSelect(uploaded.url);
      setDrivePickerTarget((prev) => (prev ? { ...prev, currentValue: uploaded.url } : null));
      notify('Gambar berhasil disimpan ke Google Drive.');
    } catch (err: any) {
      setDriveError(err?.message || 'Gagal mengunggah gambar ke Google Drive.');
    } finally {
      setDriveUploading(false);
    }
  };

  const handleImageFileSelect = async (
    file: File | undefined | null,
    targetKey: string,
    onLoaded: (driveUrl: string) => void
  ) => {
    if (!file) return;
    setImgUploadErr('');
    setUploadingImgTarget(targetKey);
    try {
      const uploaded = await uploadImageToDrive(file, `cbt2_${targetKey}`);
      onLoaded(uploaded.url);
      notify('Gambar berhasil disimpan ke Google Drive.');
    } catch (err: any) {
      const errText = err?.message || 'Gagal mengunggah gambar ke Google Drive.';
      setImgUploadErr(errText);
      notify(errText);
    } finally {
      setUploadingImgTarget(null);
    }
  };

  const waliKelasOptions = useMemo(() => getWaliKelasOptions(db), [db]);

  const handleInsertMath = (wrappedLatex: string) => {
    if (!mathTarget || !soalModal) return;
    if (mathTarget.field === 'soal') {
      const el = soalTextareaRef.current;
      const cur = soalModal.soal || '';
      if (el) {
        const start = el.selectionStart ?? cur.length;
        const end = el.selectionEnd ?? cur.length;
        const next = cur.slice(0, start) + wrappedLatex + cur.slice(end);
        setSoalModal({ ...soalModal, soal: next });
        window.requestAnimationFrame(() => {
          el.focus();
          const pos = start + wrappedLatex.length;
          el.setSelectionRange(pos, pos);
        });
      } else {
        setSoalModal({ ...soalModal, soal: cur + wrappedLatex });
      }
      return;
    }
    const appendWithSpace = (existing: string, snippet: string) => {
      const base = existing || '';
      if (!base) return snippet;
      const needsSpace = !/\s$/.test(base) && !/^\s/.test(snippet);
      return `${base}${needsSpace ? ' ' : ''}${snippet}`;
    };
    if (mathTarget.field === 'jawaban') {
      setSoalModal({ ...soalModal, jawaban: appendWithSpace(soalModal.jawaban || '', wrappedLatex) });
      return;
    }
    if (mathTarget.field === 'jodoh_kiri') {
      if (typeof mathTarget.idx === 'number') {
        const next = [...jodohKiri];
        next[mathTarget.idx] = appendWithSpace(next[mathTarget.idx] || '', wrappedLatex);
        setJodohKiri(next);
      }
      return;
    }
    if (mathTarget.field === 'jodoh_kanan') {
      if (typeof mathTarget.idx === 'number') {
        const next = [...jodohKanan];
        next[mathTarget.idx] = appendWithSpace(next[mathTarget.idx] || '', wrappedLatex);
        setJodohKanan(next);
      }
      return;
    }
    const key = mathTarget.field;
    const prevVal = (soalModal[key] as string) || '';
    setSoalModal({ ...soalModal, [key]: appendWithSpace(prevVal, wrappedLatex) });
  };

  // Precompute live soal counts grouped by bank_id and jenis
  const { soalByBank, globalTypeCounts, scheduledBankIds } = useMemo(() => {
    const byBank = new Map<
      number,
      { total: number; counts: Record<1 | 2 | 3 | 4 | 5, number> }
    >();
    const globalCounts: Record<1 | 2 | 3 | 4 | 5, number> = { 1: 0, 2: 0, 3: 0, 4: 0, 5: 0 };

    for (const s of db.cbt_soal) {
      const jenis = ([1, 2, 3, 4, 5].includes(s.jenis) ? s.jenis : 1) as 1 | 2 | 3 | 4 | 5;
      globalCounts[jenis] += 1;
      let entry = byBank.get(s.bank_id);
      if (!entry) {
        entry = { total: 0, counts: { 1: 0, 2: 0, 3: 0, 4: 0, 5: 0 } };
        byBank.set(s.bank_id, entry);
      }
      entry.total += 1;
      entry.counts[jenis] += 1;
    }

    const scheduled = new Set<number>(
      db.cbt_jadwal.filter((j) => j.status === 1).map((j) => j.id_bank)
    );

    return {
      soalByBank: byBank,
      globalTypeCounts: globalCounts,
      scheduledBankIds: scheduled,
    };
  }, [db.cbt_soal, db.cbt_jadwal]);

  const selectedBank = useMemo(
    () => db.cbt_bank_soal.find((b) => b.id_bank === selectedBankId) || null,
    [db.cbt_bank_soal, selectedBankId]
  );

  // =====================================================================
  // KELOLA SOAL VIEW (INSIDE A BANK SOAL)
  // =====================================================================
  if (selectedBank) {
    const bankSoals = db.cbt_soal.filter((s) => s.bank_id === selectedBank.id_bank);
    const mapel = db.master_mapel.find((m) => m.id_mapel === selectedBank.bank_mapel_id);
    const guru = db.master_guru.find((g) => g.id_guru === selectedBank.bank_guru_id);
    const bankCounts = soalByBank.get(selectedBank.id_bank)?.counts || {
      1: 0,
      2: 0,
      3: 0,
      4: 0,
      5: 0,
    };
    const totalInBank = bankSoals.length;

    const normalizedSoalQuery = soalSearch.trim().toLowerCase();
    const visibleSoals = bankSoals.filter((s) => {
      if (soalTypeFilter !== 0 && s.jenis !== soalTypeFilter) return false;
      if (!normalizedSoalQuery) return true;
      const text = [
        stripHtml(s.soal),
        stripHtml(s.opsi_a),
        stripHtml(s.opsi_b),
        stripHtml(s.opsi_c),
        stripHtml(s.opsi_d),
        stripHtml(s.opsi_e),
        s.jawaban,
      ]
        .join(' ')
        .toLowerCase();
      return text.includes(normalizedSoalQuery);
    });

    return (
      <div className="space-y-3">
        {msg && (
          <div className="px-3.5 py-2 bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-medium rounded-xl flex items-center gap-2 cbt-fade-up">
            <CheckCircle2 className="w-4 h-4 text-emerald-600 shrink-0" />
            <span>{msg}</span>
          </div>
        )}

        {/* Vibrant Bank Header Banner */}
        <section className="relative overflow-hidden rounded-xl bg-gradient-to-br from-indigo-600 via-teal-600 to-emerald-600 cbt-animated-gradient text-white px-4 py-3.5 shadow-md cbt-fade-up">
          <span
            aria-hidden="true"
            className="pointer-events-none absolute -top-14 -right-12 w-52 h-52 rounded-full bg-white/15 blur-2xl cbt-float-orb"
          />
          <span
            aria-hidden="true"
            className="pointer-events-none absolute -bottom-16 left-1/3 w-60 h-60 rounded-full bg-cyan-300/20 blur-2xl cbt-float-orb-reverse"
          />
          <div
            aria-hidden="true"
            className="pointer-events-none absolute inset-y-0 w-1/3 bg-gradient-to-r from-transparent via-white/15 to-transparent cbt-shimmer-sweep"
          />

          <div className="relative flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div className="flex items-start gap-3 min-w-0">
              <button
                type="button"
                onClick={() => {
                  setSelectedBankId(null);
                  setSoalSearch('');
                  setSoalTypeFilter(0);
                }}
                className="p-2.5 rounded-xl bg-white/15 hover:bg-white/25 border border-white/25 text-white transition-colors shrink-0 cursor-pointer"
                title="Kembali ke Daftar Bank Soal"
              >
                <ArrowLeft className="w-4 h-4" />
              </button>
              <div className="min-w-0">
                <div className="text-xs font-medium text-teal-100 flex flex-wrap items-center gap-x-2 gap-y-0.5 tabular-nums">
                  <span className="font-mono font-bold text-white">{selectedBank.bank_kode}</span>
                  <span>·</span>
                  <span>{mapel?.nama_mapel || 'Mata Pelajaran'}</span>
                  <span>·</span>
                  <span>Tingkat {selectedBank.bank_level}</span>
                  <span>·</span>
                  <span>
                    TP {activeTp?.tahun || '-'} ({activeSmt?.nama_smt || activeSmt?.smt || '-'})
                  </span>
                </div>
                <h2 className="font-display text-xl sm:text-2xl font-bold tracking-tight mt-0.5 truncate">
                  {selectedBank.bank_nama}
                </h2>
                <p className="text-xs text-white/85 mt-1 tabular-nums">
                  Pengajar: {guru?.nama_guru || '-'} · KKM {selectedBank.kkm} · {selectedBank.opsi} Opsi PG ·{' '}
                  <strong className="text-white">{totalInBank} Butir Soal</strong>
                </p>
              </div>
            </div>

            <div className="flex flex-wrap items-center gap-2 shrink-0">
              <button
                type="button"
                onClick={() => {
                  setKompleksAns(['A']);
                  setJodohKiri(['Pernyataan 1', 'Pernyataan 2']);
                  setJodohKanan(['Pasangan A', 'Pasangan B']);
                  setJodohMap({ '0': ['0'], '1': ['1'] });
                  setSoalModal({
                    bank_id: selectedBank.id_bank,
                    jenis: 1,
                    soal: '',
                    file: null,
                    opsi_a: '',
                    opsi_b: '',
                    opsi_c: '',
                    opsi_d: '',
                    opsi_e: '',
                    file_a: null,
                    file_b: null,
                    file_c: null,
                    file_d: null,
                    file_e: null,
                    jawaban: 'A',
                    tampilkan: 1,
                  });
                }}
                className="px-4 py-2.5 bg-white text-teal-700 hover:bg-teal-50 text-xs font-bold rounded-xl shadow-md flex items-center gap-1.5 transition-all hover:-translate-y-0.5 whitespace-nowrap shrink-0 cursor-pointer"
              >
                <Plus className="w-4 h-4" /> Buat Soal Baru
              </button>
            </div>
          </div>
        </section>

        {/* Live 5-Type Composition + Filter Tabs */}
        <section className="bg-white border border-slate-200 rounded-xl p-3 sm:p-3.5 shadow-xs space-y-3 cbt-fade-up cbt-stagger-1">
          <div className="flex flex-col md:flex-row md:items-center justify-between gap-3">
            <div>
              <h3 className="font-display text-sm font-bold text-slate-900">
                Komposisi &amp; Filter Tipe Soal AKM
              </h3>
              <p className="text-xs text-slate-500 mt-0.5 tabular-nums">
                Menampilkan {visibleSoals.length} dari {totalInBank} butir soal
              </p>
            </div>
            <div className="relative w-full md:w-72">
              <Search className="w-3.5 h-3.5 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" />
              <input
                type="text"
                value={soalSearch}
                onChange={(e) => setSoalSearch(e.target.value)}
                placeholder="Cari isi soal atau kunci jawaban..."
                className="w-full pl-8 pr-8 py-2 text-xs bg-slate-50 focus:bg-white border border-slate-200 focus:border-teal-400 rounded-xl outline-none transition-colors"
              />
              {soalSearch && (
                <button
                  type="button"
                  onClick={() => setSoalSearch('')}
                  className="absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 cursor-pointer"
                >
                  <X className="w-3.5 h-3.5" />
                </button>
              )}
            </div>
          </div>

          {/* Animated Segmented Bar */}
          <div className="h-3 w-full bg-slate-100 rounded-full overflow-hidden flex">
            {totalInBank === 0 ? (
              <div className="h-full w-full bg-slate-200/70" />
            ) : (
              ([1, 2, 3, 4, 5] as const).map((j) => {
                const count = bankCounts[j];
                if (count === 0) return null;
                const pct = (count / totalInBank) * 100;
                return (
                  <div
                    key={j}
                    style={{ width: `${pct}%` }}
                    className={`h-full bg-gradient-to-r ${JENIS_META[j].barClass} cbt-bar-grow`}
                    title={`${JENIS_META[j].label}: ${count} soal`}
                  />
                );
              })
            )}
          </div>

          {/* Interactive Filter Tabs */}
          <div className="flex flex-wrap items-center gap-2">
            <button
              type="button"
              onClick={() => setSoalTypeFilter(0)}
              className={`px-3 py-1.5 rounded-xl text-xs font-semibold transition-all whitespace-nowrap shrink-0 cursor-pointer ${
                soalTypeFilter === 0
                  ? 'bg-slate-900 text-white shadow-sm'
                  : 'bg-slate-100 text-slate-700 hover:bg-slate-200'
              }`}
            >
              Semua ({totalInBank})
            </button>
            {([1, 2, 3, 4, 5] as const).map((j) => {
              const meta = JENIS_META[j];
              const active = soalTypeFilter === j;
              return (
                <button
                  key={j}
                  type="button"
                  onClick={() => setSoalTypeFilter(j)}
                  className={`px-3 py-1.5 rounded-xl text-xs font-semibold transition-all flex items-center gap-1.5 whitespace-nowrap shrink-0 cursor-pointer ${
                    active
                      ? `bg-gradient-to-r ${meta.barClass} text-white shadow-sm`
                      : 'bg-slate-100 text-slate-700 hover:bg-slate-200'
                  }`}
                >
                  <span
                    className={`w-2 h-2 rounded-full ${active ? 'bg-white' : meta.dotClass}`}
                  />
                  <span>
                    {meta.label} ({bankCounts[j]})
                  </span>
                </button>
              );
            })}
          </div>
        </section>

        {/* Questions List */}
        {visibleSoals.length === 0 ? (
          <div className="bg-white border border-slate-200 rounded-xl p-4 text-center space-y-2 cbt-fade-up">
            <div className="w-10 h-10 rounded-xl bg-gradient-to-br from-teal-500 to-cyan-500 text-white flex items-center justify-center mx-auto shadow-sm">
              <BookOpen className="w-5 h-5" />
            </div>
            <h4 className="font-display text-sm font-bold text-slate-900">
              {totalInBank === 0
                ? 'Belum ada butir soal pada bank ini'
                : 'Tidak ada soal yang cocok dengan filter'}
            </h4>
            <p className="text-xs text-slate-500">
              {totalInBank === 0
                ? 'Klik tombol Buat Soal Baru di kanan atas untuk menambahkan butir soal.'
                : 'Coba ubah kata kunci pencarian atau pilih tab Semua.'}
            </p>
          </div>
        ) : (
          <div className="space-y-3">
            {visibleSoals.map((s, idx) => {
              const meta = JENIS_META[s.jenis] || JENIS_META[1];
              let kompleksKeys: string[] = [];
              let jodohParsed: JodohkanData | null = null;
              if (s.jenis === 2) {
                try {
                  kompleksKeys = (JSON.parse(s.jawaban || '[]') as string[]).map((x) =>
                    x.toUpperCase()
                  );
                } catch {
                  kompleksKeys = [];
                }
              } else if (s.jenis === 3) {
                try {
                  jodohParsed = JSON.parse(s.jawaban || '{}') as JodohkanData;
                } catch {
                  jodohParsed = null;
                }
              }

              return (
                <article
                  key={s.id_soal}
                  className="bg-white border border-slate-200/90 hover:border-teal-300 rounded-xl overflow-hidden shadow-xs transition-all duration-200 hover:shadow-md cbt-fade-up"
                >
                  <div
                    className={`px-4 py-2.5 border-b flex items-center justify-between gap-2.5 ${meta.headerClass}`}
                  >
                    <div className="flex items-center gap-2 text-xs">
                      <span
                        className={`w-6 h-6 rounded-lg bg-gradient-to-br ${meta.barClass} text-white font-mono font-bold text-[11px] flex items-center justify-center shadow-xs tabular-nums`}
                      >
                        {idx + 1}
                      </span>
                      <span className={`font-semibold ${meta.accentText}`}>{meta.label}</span>
                      <span className="text-slate-300">·</span>
                      <span className="text-slate-500 font-mono tabular-nums">
                        No. {s.nomor_soal || idx + 1}
                      </span>
                    </div>
                    <div className="flex items-center gap-1 shrink-0">
                      <button
                        type="button"
                        onClick={() => {
                          if (s.jenis === 2) {
                            try {
                              setKompleksAns(JSON.parse(s.jawaban || '[]'));
                            } catch {
                              setKompleksAns(['A']);
                            }
                          } else if (s.jenis === 3) {
                            try {
                              const jd = JSON.parse(s.jawaban || '{}') as JodohkanData;
                              if (Array.isArray(jd.kiri) && jd.kiri.length > 0) {
                                setJodohKiri(jd.kiri);
                                setJodohKanan(
                                  Array.isArray(jd.kanan) && jd.kanan.length > 0 ? jd.kanan : ['Pasangan A']
                                );
                                setJodohMap(jd.jawaban || {});
                              } else if (jd.jawaban && typeof jd.jawaban === 'object' && Object.keys(jd.jawaban).length > 0) {
                                const keys = Object.keys(jd.jawaban);
                                const rights = keys.map((k) => {
                                  const v = jd.jawaban[k];
                                  return Array.isArray(v) ? String(v[0] || '') : String(v || '');
                                });
                                const nextMap: Record<string, string[]> = {};
                                keys.forEach((_, i) => { nextMap[String(i)] = [String(i)]; });
                                setJodohKiri(keys);
                                setJodohKanan(rights);
                                setJodohMap(nextMap);
                              } else {
                                setJodohKiri(['Pernyataan 1', 'Pernyataan 2']);
                                setJodohKanan(['Pasangan A', 'Pasangan B']);
                                setJodohMap({ '0': ['0'], '1': ['1'] });
                              }
                            } catch {
                              setJodohKiri(['Pernyataan 1', 'Pernyataan 2']);
                              setJodohKanan(['Pasangan A', 'Pasangan B']);
                              setJodohMap({ '0': ['0'], '1': ['1'] });
                            }
                          }
                          setSoalModal(s);
                        }}
                        className="px-2.5 py-1.5 rounded-lg text-xs font-medium text-slate-700 hover:text-teal-700 hover:bg-white/80 flex items-center gap-1 transition-colors cursor-pointer"
                        title="Edit Soal"
                      >
                        <Edit2 className="w-3.5 h-3.5" />
                        <span>Edit</span>
                      </button>
                      <button
                        type="button"
                        onClick={async () => {
                          await apiFetch(`/api/cbt/soal/${s.id_soal}`, { method: 'DELETE' });
                          await onRefresh();
                          notify('Butir soal dihapus.');
                        }}
                        className="p-1.5 rounded-lg text-rose-600 hover:bg-rose-50 transition-colors cursor-pointer"
                        title="Hapus Soal"
                      >
                        <Trash2 className="w-3.5 h-3.5" />
                      </button>
                    </div>
                  </div>

                  <div className="p-3 sm:p-3.5 space-y-2.5">
                    <MathRichContent
                      content={s.soal}
                      className="text-sm text-slate-900 leading-relaxed [&_img]:max-h-52 [&_img]:rounded-lg [&_img]:my-1.5"
                    />

                    {s.file && (
                      <div className="pt-1">
                        <img
                          src={resolveMediaAssetUrl(s.file)}
                          alt="Gambar Stimulus Soal"
                          className="max-h-60 rounded-xl border border-slate-200 bg-slate-50 object-contain"
                          referrerPolicy="no-referrer"
                        />
                      </div>
                    )}

                    {(() => {
                      const optsWithContent = (['A', 'B', 'C', 'D', 'E'] as const)
                        .map((opt) => ({
                          opt,
                          val: (s[`opsi_${opt.toLowerCase()}` as keyof CbtSoal] as string) || '',
                          img: (s[`file_${opt.toLowerCase()}` as keyof CbtSoal] as string) || '',
                        }))
                        .filter((item) => item.val.trim() !== '' || item.img.trim() !== '');
                      if (optsWithContent.length === 0) return null;
                      return (
                        <div className="grid grid-cols-1 sm:grid-cols-2 gap-2 text-xs text-slate-700 pt-1">
                          {optsWithContent.map(({ opt, val, img }) => {
                            const isAns =
                              s.jenis === 1
                                ? s.jawaban.toUpperCase() === opt
                                : s.jenis === 2
                                  ? kompleksKeys.includes(opt)
                                  : false;
                            return (
                              <div
                                key={opt}
                                className={`px-3 py-2 rounded-xl border flex items-start gap-2 transition-colors ${
                                  isAns
                                    ? 'border-emerald-400 bg-gradient-to-r from-emerald-50 to-teal-50/70 font-semibold text-emerald-950'
                                    : 'border-slate-200 bg-slate-50/60'
                                }`}
                              >
                                <span
                                  className={`font-mono font-bold shrink-0 ${
                                    isAns ? 'text-emerald-700' : 'text-slate-600'
                                  }`}
                                >
                                  {opt}.
                                </span>
                                <div className="min-w-0 flex-1 space-y-1.5">
                                  {val && (
                                    <MathRichContent
                                      content={val}
                                      className="[&_p]:inline [&_img]:max-h-24 [&_img]:rounded min-w-0"
                                    />
                                  )}
                                  {img && (
                                    <img
                                      src={resolveMediaAssetUrl(img)}
                                      alt={`Gambar opsi ${opt}`}
                                      className="max-h-28 rounded-lg border border-slate-200 bg-white object-contain"
                                      referrerPolicy="no-referrer"
                                    />
                                  )}
                                </div>
                              </div>
                            );
                          })}
                        </div>
                      );
                    })()}

                    {s.jenis === 3 && jodohParsed && (
                      <div className="text-xs text-slate-700 bg-amber-50/70 border border-amber-200/80 px-3.5 py-2.5 rounded-xl space-y-2">
                        <div className="text-[10px] font-bold uppercase tracking-wide text-amber-800">
                          Pasangan Kunci Menjodohkan
                        </div>
                        {(jodohParsed.kiri || []).map((kiriLabel, kIdx) => {
                          const pairs = (jodohParsed?.jawaban?.[String(kIdx)] || [])
                            .map((rIdx) => jodohParsed?.kanan?.[Number(rIdx)])
                            .filter(Boolean);
                          return (
                            <div
                              key={kIdx}
                              className="flex flex-wrap items-center gap-2 bg-white/80 border border-amber-200/70 rounded-lg px-2.5 py-1.5"
                            >
                              <span className="inline-flex items-center justify-center w-5 h-5 rounded-md bg-teal-600 text-white font-mono text-[10px] font-bold shrink-0">
                                {kIdx + 1}
                              </span>
                              <span className="font-medium text-slate-900 overflow-x-auto max-w-full">
                                <MathRichContent content={kiriLabel} />
                              </span>
                              <span className="text-amber-500 font-bold shrink-0">→</span>
                              {pairs.length > 0 ? (
                                pairs.map((pairText, pIdx) => (
                                  <span
                                    key={pIdx}
                                    className="font-semibold text-amber-950 bg-amber-100/80 border border-amber-200 rounded-md px-2 py-0.5 overflow-x-auto max-w-full"
                                  >
                                    <MathRichContent content={pairText} />
                                  </span>
                                ))
                              ) : (
                                <span className="text-slate-400 italic">-</span>
                              )}
                            </div>
                          );
                        })}
                      </div>
                    )}

                    {(s.jenis === 4 || s.jenis === 5) && (
                      <div className="text-xs text-emerald-900 bg-emerald-50/70 border border-emerald-200/70 px-3.5 py-2 rounded-xl flex items-start gap-1.5">
                        <span className="font-mono font-bold shrink-0">Kunci:</span>
                        <MathRichContent content={s.jawaban || '-'} className="min-w-0" />
                      </div>
                    )}
                  </div>
                </article>
              );
            })}
          </div>
        )}

        {docImportBank && (
          <BankSoalDocImportModal
            bank={docImportBank}
            onClose={() => setDocImportBank(null)}
            onImported={async (count) => {
              setDocImportBank(null);
              await onRefresh();
              notify(`${count} butir soal berhasil diimpor dari dokumen.`);
            }}
          />
        )}

        {soalModal && (
          <div className="fixed inset-0 bg-slate-900/55 backdrop-blur-xs z-50 flex items-center justify-center p-4 overflow-y-auto">
            <div className="bg-white rounded-2xl border border-slate-200 max-w-3xl w-full max-h-[92vh] flex flex-col overflow-hidden shadow-xl my-auto cbt-fade-up">
              <div className="px-6 py-3.5 bg-gradient-to-r from-teal-600 to-indigo-600 text-white flex items-center justify-between shrink-0">
                <h3 className="font-display text-base font-bold">
                  {soalModal.id_soal ? 'Edit Butir Soal' : 'Tambah Butir Soal (5 Tipe AKM)'}
                </h3>
                <button
                  type="button"
                  onClick={() => setSoalModal(null)}
                  className="p-1.5 rounded-lg bg-white/15 hover:bg-white/25 text-white cursor-pointer"
                >
                  <X className="w-4 h-4" />
                </button>
              </div>
              <form
                onSubmit={async (e) => {
                  e.preventDefault();
                  const payload = { ...soalModal };
                  if ((payload.jenis || 1) >= 3) {
                    payload.opsi_a = '';
                    payload.opsi_b = '';
                    payload.opsi_c = '';
                    payload.opsi_d = '';
                    payload.opsi_e = '';
                    payload.file_a = null;
                    payload.file_b = null;
                    payload.file_c = null;
                    payload.file_d = null;
                    payload.file_e = null;
                  }
                  if (payload.jenis === 2) payload.jawaban = JSON.stringify(kompleksAns);
                  if (payload.jenis === 3) {
                    payload.jawaban = JSON.stringify({
                      model: '1',
                      type: '1',
                      kiri: jodohKiri,
                      kanan: jodohKanan,
                      jawaban: jodohMap,
                    });
                  }
                  await apiFetch('/api/cbt/soal', {
                    method: 'POST',
                    body: JSON.stringify(payload),
                  });
                  setSoalModal(null);
                  await onRefresh();
                  notify('Soal berhasil disimpan.');
                }}
                className="p-4 space-y-4 overflow-y-auto flex-1"
              >
                <div className="grid grid-cols-1 sm:grid-cols-2 gap-3 items-end">
                  <div>
                    <label className="block text-xs font-semibold text-slate-700 mb-1">
                      Tipe Soal
                    </label>
                    <select
                      value={soalModal.jenis || 1}
                      onChange={(e) => {
                        const nextJenis = Number(e.target.value) as 1 | 2 | 3 | 4 | 5;
                        if (nextJenis === 3 && (jodohKiri.length === 0 || jodohKanan.length === 0)) {
                          setJodohKiri(['Pernyataan 1', 'Pernyataan 2']);
                          setJodohKanan(['Pasangan A', 'Pasangan B']);
                          setJodohMap({ '0': ['0'], '1': ['1'] });
                        }
                        setSoalModal({
                          ...soalModal,
                          jenis: nextJenis,
                        });
                      }}
                      className="w-full px-3 py-2 text-xs border border-slate-300 rounded-xl focus:border-teal-500 outline-none"
                    >
                      <option value={1}>1. Pilihan Ganda</option>
                      <option value={2}>2. Pilihan Ganda Kompleks (Multi Jawaban)</option>
                      <option value={3}>3. Menjodohkan</option>
                      <option value={4}>4. Isian Singkat</option>
                      <option value={5}>5. Uraian / Esai</option>
                    </select>
                  </div>
                  <div className="text-[11px] text-slate-500 bg-indigo-50/70 border border-indigo-200/70 rounded-xl px-3 py-2 leading-snug">
                    Gunakan tombol <strong className="text-indigo-700">Σ Rumus</strong> atau bungkus LaTeX dengan{' '}
                    <code className="font-mono bg-white px-1 rounded">$...$</code> /{' '}
                    <code className="font-mono bg-white px-1 rounded">$$...$$</code> agar tampil sebagai equation.
                  </div>
                </div>

                {/* Question Text + Equation Button + Live Preview */}
                <div className="space-y-2">
                  <div className="flex flex-wrap items-center justify-between gap-2">
                    <label className="block text-xs font-semibold text-slate-700">
                      Pertanyaan / Stimulus Soal
                    </label>
                    <button
                      type="button"
                      onClick={() =>
                        setMathTarget({ field: 'soal', label: 'Pertanyaan / Stimulus Soal' })
                      }
                      className="px-2.5 py-1 text-[11px] font-bold bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-200 rounded-lg inline-flex items-center gap-1 cursor-pointer transition-colors"
                    >
                      <Sigma className="w-3.5 h-3.5" />
                      <span>Sisipkan Rumus Matematika</span>
                    </button>
                  </div>
                  <textarea
                    ref={soalTextareaRef}
                    rows={3}
                    required
                    value={soalModal.soal || ''}
                    onChange={(e) => setSoalModal({ ...soalModal, soal: e.target.value })}
                    placeholder="Tuliskan pertanyaan... Contoh rumus: Tentukan nilai dari $\frac{a+b}{2}$ atau $$\sqrt{x^2+y^2}$$"
                    className="w-full px-3 py-2 text-xs border border-slate-300 rounded-xl focus:border-teal-500 outline-none"
                  />
                  {hasMathFormula(soalModal.soal) && (
                    <div className="bg-gradient-to-br from-indigo-50/60 to-sky-50/50 border border-indigo-200/80 rounded-xl px-3.5 py-2.5 space-y-1">
                      <div className="text-[10px] font-bold text-indigo-700 uppercase tracking-wide">
                        Pratinjau Equation Pertanyaan
                      </div>
                      <MathRichContent
                        content={soalModal.soal}
                        className="text-sm text-slate-900 leading-relaxed"
                      />
                    </div>
                  )}
                </div>

                {/* Question Stimulus Image Input (Available for ALL 5 types, stored in Google Drive) */}
                <div className="p-3 bg-slate-50/80 border border-slate-200 rounded-xl space-y-2">
                  <div className="flex flex-wrap items-center justify-between gap-2">
                    <label className="text-xs font-semibold text-slate-700 inline-flex items-center gap-1.5">
                      <ImagePlus className="w-3.5 h-3.5 text-teal-700" />
                      <span>Gambar Soal / Stimulus (Google Drive)</span>
                    </label>
                    <div className="flex flex-wrap items-center gap-1.5">
                      <button
                        type="button"
                        onClick={() =>
                          openDriveGallery({
                            label: 'Gambar Soal / Stimulus',
                            currentValue: soalModal.file || '',
                            onSelect: (url) =>
                              setSoalModal((prev) => (prev ? { ...prev, file: url } : prev)),
                          })
                        }
                        className="px-2.5 py-1 text-[11px] font-semibold bg-white hover:bg-indigo-50 text-indigo-700 border border-indigo-200 rounded-lg inline-flex items-center gap-1 cursor-pointer transition-colors"
                      >
                        <FolderOpen className="w-3 h-3" />
                        <span>Galeri Drive</span>
                      </button>
                      <label
                        className={`px-2.5 py-1 text-[11px] font-semibold border rounded-lg inline-flex items-center gap-1 transition-colors ${
                          uploadingImgTarget === 'soal'
                            ? 'bg-teal-50 text-teal-600 border-teal-200 pointer-events-none'
                            : 'bg-teal-600 hover:bg-teal-700 text-white border-teal-600 cursor-pointer'
                        }`}
                      >
                        {uploadingImgTarget === 'soal' ? (
                          <Loader2 className="w-3 h-3 animate-spin" />
                        ) : (
                          <Upload className="w-3 h-3" />
                        )}
                        <span>{uploadingImgTarget === 'soal' ? 'Mengunggah...' : 'Upload ke Drive'}</span>
                        <input
                          type="file"
                          accept="image/png,image/jpeg,image/webp,image/gif"
                          disabled={uploadingImgTarget !== null}
                          className="hidden"
                          onChange={(e) => {
                            const f = e.target.files?.[0];
                            void handleImageFileSelect(f, 'soal', (url) =>
                              setSoalModal((prev) => (prev ? { ...prev, file: url } : prev))
                            );
                            e.target.value = '';
                          }}
                        />
                      </label>
                    </div>
                  </div>
                  {imgUploadErr && (
                    <div className="text-[11px] font-medium text-rose-700 bg-rose-50 border border-rose-200 rounded-lg px-2.5 py-1.5">
                      {imgUploadErr}
                    </div>
                  )}
                  <div className="flex items-center gap-2">
                    <input
                      type="text"
                      value={soalModal.file || ''}
                      onChange={(e) =>
                        setSoalModal({ ...soalModal, file: e.target.value || null })
                      }
                      placeholder="URL gambar Google Drive atau tempel tautan https://..."
                      className="flex-1 px-3 py-1.5 text-xs bg-white border border-slate-300 rounded-lg focus:border-teal-500 outline-none"
                    />
                    {soalModal.file && (
                      <button
                        type="button"
                        onClick={() => setSoalModal({ ...soalModal, file: null })}
                        className="px-2.5 py-1.5 text-[11px] font-semibold text-rose-600 hover:bg-rose-50 border border-rose-200 rounded-lg cursor-pointer shrink-0"
                      >
                        Hapus
                      </button>
                    )}
                  </div>
                  {soalModal.file && (() => {
                    const driveId = extractDriveFileId(soalModal.file);
                    return (
                      <div className="pt-1 flex flex-wrap items-center gap-3">
                        <img
                          src={resolveMediaAssetUrl(soalModal.file)}
                          alt="Pratinjau Gambar Soal"
                          className="max-h-44 rounded-lg border border-slate-200 bg-white object-contain"
                          referrerPolicy="no-referrer"
                        />
                        {driveId && (
                          <div className="flex flex-col gap-1 text-[11px]">
                            <span className="inline-flex items-center gap-1 font-medium text-emerald-700">
                              <Cloud className="w-3.5 h-3.5 shrink-0" />
                              Tersimpan di Google Drive
                            </span>
                            <a
                              href={`https://drive.google.com/file/d/${encodeURIComponent(driveId)}/view`}
                              target="_blank"
                              rel="noopener noreferrer"
                              className="inline-flex items-center gap-1 text-indigo-600 hover:underline font-medium"
                            >
                              Buka di Drive <ExternalLink className="w-3 h-3" />
                            </a>
                          </div>
                        )}
                      </div>
                    );
                  })()}
                </div>

                {/* Opsi A-E + Gambar + Rumus Matematika (Hanya untuk Pilihan Ganda & PG Kompleks) */}
                {(soalModal.jenis === 1 || soalModal.jenis === 2) && (
                  <div className="space-y-2.5 p-3.5 bg-slate-50/70 border border-slate-200 rounded-xl">
                    <div className="flex flex-wrap items-center justify-between gap-1">
                      <div className="text-xs font-semibold text-slate-800">
                        {soalModal.jenis === 1
                          ? 'Opsi Pilihan A–E, Gambar & Kunci Jawaban'
                          : 'Opsi Pilihan A–E, Gambar & Jawaban Benar (Centang Minimal 1)'}
                      </div>
                    </div>
                    {(['a', 'b', 'c', 'd', 'e'] as const).map((k) => {
                      const letter = k.toUpperCase();
                      const opsiKey = `opsi_${k}` as 'opsi_a' | 'opsi_b' | 'opsi_c' | 'opsi_d' | 'opsi_e';
                      const fileKey = `file_${k}` as 'file_a' | 'file_b' | 'file_c' | 'file_d' | 'file_e';
                      const optVal = (soalModal[opsiKey] as string) || '';
                      const optImg = (soalModal[fileKey] as string) || '';
                      return (
                        <div
                          key={k}
                          className="p-2.5 bg-white border border-slate-200 rounded-xl space-y-2"
                        >
                          <div className="flex items-center gap-2">
                            {soalModal.jenis === 1 && (
                              <input
                                type="radio"
                                name="kunci_pg"
                                checked={(soalModal.jawaban || 'A').toUpperCase() === letter}
                                onChange={() => setSoalModal({ ...soalModal, jawaban: letter })}
                                title={`Set ${letter} sebagai kunci`}
                              />
                            )}
                            {soalModal.jenis === 2 && (
                              <input
                                type="checkbox"
                                checked={kompleksAns.includes(letter)}
                                onChange={(e) => {
                                  const next = e.target.checked
                                    ? [...kompleksAns, letter]
                                    : kompleksAns.filter((x) => x !== letter);
                                  setKompleksAns(next);
                                }}
                                title={`Centang jika ${letter} benar`}
                              />
                            )}
                            <span className="w-6 text-xs font-mono font-bold text-slate-700 shrink-0">
                              {letter}.
                            </span>
                            <input
                              type="text"
                              value={optVal}
                              onChange={(e) =>
                                setSoalModal({ ...soalModal, [opsiKey]: e.target.value })
                              }
                              placeholder={`Teks pilihan ${letter}${k === 'e' ? ' (opsional)' : ''}`}
                              className="flex-1 min-w-0 px-3 py-1.5 text-xs border border-slate-300 rounded-lg focus:border-teal-500 outline-none"
                            />
                            <button
                              type="button"
                              onClick={() =>
                                setMathTarget({ field: opsiKey, label: `Opsi ${letter}` })
                              }
                              className="px-2 py-1.5 text-[11px] font-bold bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-200 rounded-lg inline-flex items-center gap-1 cursor-pointer shrink-0"
                              title={`Sisipkan rumus ke Opsi ${letter}`}
                            >
                              <Sigma className="w-3.5 h-3.5" />
                              <span className="hidden sm:inline">Rumus</span>
                            </button>
                            <button
                              type="button"
                              onClick={() =>
                                openDriveGallery({
                                  label: `Gambar Opsi ${letter}`,
                                  currentValue: optImg,
                                  onSelect: (url) =>
                                    setSoalModal((prev) =>
                                      prev ? { ...prev, [fileKey]: url } : prev
                                    ),
                                })
                              }
                              className="px-2 py-1.5 text-[11px] font-semibold bg-white hover:bg-indigo-50 text-indigo-700 border border-indigo-200 rounded-lg inline-flex items-center gap-1 cursor-pointer shrink-0"
                              title={`Pilih gambar Opsi ${letter} dari Google Drive`}
                            >
                              <FolderOpen className="w-3.5 h-3.5" />
                              <span className="hidden md:inline">Galeri</span>
                            </button>
                            <label
                              className={`px-2 py-1.5 text-[11px] font-semibold border rounded-lg inline-flex items-center gap-1 shrink-0 ${
                                uploadingImgTarget === `opsi_${k}`
                                  ? 'bg-teal-50 text-teal-600 border-teal-200 pointer-events-none'
                                  : 'bg-slate-50 hover:bg-teal-50 text-teal-700 border-slate-300 hover:border-teal-300 cursor-pointer'
                              }`}
                              title={`Upload gambar Opsi ${letter} ke Google Drive`}
                            >
                              {uploadingImgTarget === `opsi_${k}` ? (
                                <Loader2 className="w-3.5 h-3.5 animate-spin" />
                              ) : (
                                <ImagePlus className="w-3.5 h-3.5" />
                              )}
                              <span className="hidden sm:inline">
                                {uploadingImgTarget === `opsi_${k}` ? 'Proses...' : 'Upload'}
                              </span>
                              <input
                                type="file"
                                accept="image/png,image/jpeg,image/webp,image/gif"
                                disabled={uploadingImgTarget !== null}
                                className="hidden"
                                onChange={(e) => {
                                  const f = e.target.files?.[0];
                                  void handleImageFileSelect(f, `opsi_${k}`, (url) =>
                                    setSoalModal((prev) =>
                                      prev ? { ...prev, [fileKey]: url } : prev
                                    )
                                  );
                                  e.target.value = '';
                                }}
                              />
                            </label>
                          </div>

                          {hasMathFormula(optVal) && (
                            <div className="ml-6 px-2.5 py-1.5 bg-indigo-50/60 border border-indigo-200/80 rounded-lg text-xs text-slate-900">
                              <MathRichContent content={optVal} />
                            </div>
                          )}

                          {optImg && (() => {
                            const optDriveId = extractDriveFileId(optImg);
                            return (
                              <div className="ml-6 flex flex-wrap items-center gap-2.5">
                                <img
                                  src={resolveMediaAssetUrl(optImg)}
                                  alt={`Pratinjau Opsi ${letter}`}
                                  className="max-h-24 rounded-lg border border-slate-200 bg-slate-50 object-contain"
                                  referrerPolicy="no-referrer"
                                />
                                <div className="flex flex-col gap-1">
                                  {optDriveId && (
                                    <span className="inline-flex items-center gap-1 text-[10px] font-medium text-emerald-700">
                                      <Cloud className="w-3 h-3 shrink-0" />
                                      Google Drive
                                    </span>
                                  )}
                                  <button
                                    type="button"
                                    onClick={() => setSoalModal({ ...soalModal, [fileKey]: null })}
                                    className="px-2 py-1 text-[11px] font-semibold text-rose-600 hover:bg-rose-50 border border-rose-200 rounded-lg cursor-pointer"
                                  >
                                    Hapus Gambar
                                  </button>
                                </div>
                              </div>
                            );
                          })()}
                        </div>
                      );
                    })}
                  </div>
                )}

                {soalModal.jenis === 3 && (
                  <MenjodohkanLineBoard
                    mode="editor"
                    kiri={jodohKiri}
                    kanan={jodohKanan}
                    valueMap={jodohMap}
                    onChangeMap={setJodohMap}
                    onChangeKiri={setJodohKiri}
                    onChangeKanan={setJodohKanan}
                    onOpenMath={(side, idx) =>
                      setMathTarget({
                        field: side === 'kiri' ? 'jodoh_kiri' : 'jodoh_kanan',
                        idx,
                        label: `${side === 'kiri' ? 'Menjodohkan Kiri' : 'Menjodohkan Kanan'} #${idx + 1}`,
                      })
                    }
                  />
                )}

                {(soalModal.jenis === 4 || soalModal.jenis === 5) && (
                  <div className="space-y-1.5">
                    <div className="flex items-center justify-between gap-2">
                      <label className="block text-xs font-semibold text-slate-700">
                        {soalModal.jenis === 4
                          ? 'Kunci Jawaban Singkat (Auto-grade)'
                          : 'Pedoman Jawaban Esai'}
                      </label>
                      <button
                        type="button"
                        onClick={() =>
                          setMathTarget({
                            field: 'jawaban',
                            label: soalModal.jenis === 4 ? 'Kunci Jawaban Singkat' : 'Pedoman Jawaban Esai',
                          })
                        }
                        className="px-2 py-1 text-[11px] font-bold bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-200 rounded-lg inline-flex items-center gap-1 cursor-pointer"
                      >
                        <Sigma className="w-3 h-3" />
                        <span>Rumus</span>
                      </button>
                    </div>
                    <input
                      type="text"
                      value={soalModal.jawaban || ''}
                      onChange={(e) => setSoalModal({ ...soalModal, jawaban: e.target.value })}
                      className="w-full px-3 py-2 text-xs border border-slate-300 rounded-xl focus:border-teal-500 outline-none"
                    />
                    {hasMathFormula(soalModal.jawaban) && (
                      <div className="px-3 py-1.5 bg-indigo-50/60 border border-indigo-200/80 rounded-lg text-xs text-slate-900">
                        <MathRichContent content={soalModal.jawaban} />
                      </div>
                    )}
                  </div>
                )}

                <div className="flex justify-end gap-2 pt-3 border-t border-slate-200">
                  <button
                    type="button"
                    onClick={() => setSoalModal(null)}
                    className="px-4 py-2 text-xs font-medium border border-slate-200 hover:bg-slate-50 rounded-xl cursor-pointer"
                  >
                    Batal
                  </button>
                  <button
                    type="submit"
                    className="px-4 py-2 text-xs font-bold bg-gradient-to-r from-teal-600 to-emerald-600 hover:from-teal-700 hover:to-emerald-700 text-white rounded-xl shadow-sm cursor-pointer"
                  >
                    Simpan Soal
                  </button>
                </div>
              </form>
            </div>
          </div>
        )}

        <MathEquationModal
          open={mathTarget !== null}
          targetLabel={mathTarget?.label || ''}
          onClose={() => setMathTarget(null)}
          onInsert={handleInsertMath}
        />
      </div>
    );
  }

  // =====================================================================
  // BANK SOAL UJIAN LIST VIEW
  // =====================================================================
  const totalBanks = db.cbt_bank_soal.length;
  const totalQuestions = db.cbt_soal.length;
  const activeBanksCount = db.cbt_bank_soal.filter((b) => b.status === 1).length;
  const banksWithQuestions = db.cbt_bank_soal.filter(
    (b) => (soalByBank.get(b.id_bank)?.total || 0) > 0
  ).length;
  const readinessPct = totalBanks > 0 ? Math.round((banksWithQuestions / totalBanks) * 100) : 0;

  const distinctMapelIds = new Set(db.cbt_bank_soal.map((b) => b.bank_mapel_id));
  const distinctGuruIds = new Set(db.cbt_bank_soal.map((b) => b.bank_guru_id));
  const akmNonPgTotal =
    globalTypeCounts[2] + globalTypeCounts[3] + globalTypeCounts[4] + globalTypeCounts[5];

  const availableLevels = Array.from(
    new Set([
      ...db.level_kelas.map((l) => String(l.level)),
      ...db.cbt_bank_soal.map((b) => String(b.bank_level)),
    ])
  ).sort();

  const normalizedQuery = searchQuery.trim().toLowerCase();
  const filteredBanks = db.cbt_bank_soal.filter((b) => {
    const mapel = db.master_mapel.find((m) => m.id_mapel === b.bank_mapel_id);
    const guru = db.master_guru.find((g) => g.id_guru === b.bank_guru_id);
    if (mapelFilter !== 'all' && String(b.bank_mapel_id) !== mapelFilter) return false;
    if (levelFilter !== 'all' && String(b.bank_level) !== levelFilter) return false;
    const isScheduled = scheduledBankIds.has(b.id_bank);
    const hasQuestions = (soalByBank.get(b.id_bank)?.total || 0) > 0;
    if (scheduleFilter === 'scheduled' && !isScheduled) return false;
    if (scheduleFilter === 'ready' && !hasQuestions) return false;
    if (!normalizedQuery) return true;
    return [b.bank_kode, b.bank_nama, mapel?.nama_mapel || '', guru?.nama_guru || '']
      .join(' ')
      .toLowerCase()
      .includes(normalizedQuery);
  });

  const hasActiveFilters =
    searchQuery.trim() !== '' ||
    mapelFilter !== 'all' ||
    levelFilter !== 'all' ||
    scheduleFilter !== 'all';

  return (
    <div className="space-y-3">
      {msg && (
        <div className="px-3.5 py-2 bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-medium rounded-xl flex items-center gap-2 cbt-fade-up">
          <CheckCircle2 className="w-4 h-4 text-emerald-600 shrink-0" />
          <span>{msg}</span>
        </div>
      )}

      {/* Vibrant Animated Hero Banner */}
      <section className="relative overflow-hidden rounded-xl bg-gradient-to-br from-teal-600 via-cyan-600 to-indigo-600 cbt-animated-gradient text-white px-4 py-3.5 shadow-md cbt-fade-up">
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
            <div className="inline-flex items-center gap-1.5 text-xs font-medium text-teal-100">
              <Sparkles className="w-3.5 h-3.5 shrink-0" />
              <span className="tabular-nums">
                Tahun Pelajaran {activeTp?.tahun || '-'} ({activeSmt?.nama_smt || activeSmt?.smt || '-'})
              </span>
            </div>
            <h2 className="font-display text-xl sm:text-2xl font-bold tracking-tight">
              Bank Soal Ujian
            </h2>
            <p className="text-xs sm:text-sm text-white/85 tabular-nums">
              {totalBanks} Bank Soal · {totalQuestions} Butir Soal Terhimpun ·{' '}
              {distinctMapelIds.size} Mata Pelajaran · Kelola 5 Tipe Soal AKM &amp; Impor Dokumen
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
              onClick={() => {
                void onRefresh();
                const defaultLevel =
                  availableLevels[0] || String(db.master_kelas[0]?.level_id || '7');
                const matchedIds = db.master_kelas
                  .filter((k) => parseLevelKey(k.level_id) === parseLevelKey(defaultLevel))
                  .map((k) => k.id_kelas);
                const fallbackIds = db.master_kelas.map((k) => k.id_kelas);
                setBankModal({
                  bank_kode: '',
                  bank_nama: '',
                  bank_mapel_id: db.master_mapel.find((m) => m.status === 1)?.id_mapel ?? 8,
                  bank_guru_id: waliKelasOptions[0]?.guru.id_guru ?? 0,
                  bank_level: defaultLevel,
                  bank_kelas: matchedIds.length > 0 ? matchedIds : fallbackIds.length > 0 ? fallbackIds : [1],
                  kkm: 75,
                  bobot_pg: 50,
                  bobot_kompleks: 15,
                  bobot_jodohkan: 15,
                  bobot_isian: 10,
                  bobot_esai: 10,
                  opsi: 4,
                  status: 1,
                });
              }}
              className="px-4 py-3 bg-white text-teal-700 hover:bg-teal-50 text-xs font-bold rounded-xl shadow-md flex items-center gap-2 transition-all hover:-translate-y-0.5 whitespace-nowrap shrink-0 cursor-pointer"
            >
              <Plus className="w-4 h-4" />
              <span>Buat Bank Soal</span>
            </button>
          </div>
        </div>
      </section>

      {/* Vibrant KPI Summary Cards */}
      <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
        <div className="group relative overflow-hidden rounded-xl bg-gradient-to-br from-sky-500 to-blue-600 text-white p-3 sm:p-3.5 shadow-sm transition-all hover:-translate-y-0.5 hover:shadow-md cbt-fade-up cbt-stagger-1">
          <span
            aria-hidden="true"
            className="absolute -right-6 -bottom-6 w-20 h-20 rounded-full bg-white/10 transition-transform group-hover:scale-125"
          />
          <div className="flex items-center justify-between text-sky-100 text-xs font-semibold">
            <span>Total Bank Soal</span>
            <span className="w-8 h-8 rounded-lg bg-white/20 flex items-center justify-center">
              <FolderOpen className="w-4 h-4" />
            </span>
          </div>
          <div className="font-display text-2xl font-bold mt-1.5 tabular-nums">{totalBanks}</div>
          <div className="text-[11px] text-sky-100 mt-0.5 tabular-nums">
            {activeBanksCount} aktif · {scheduledBankIds.size} terjadwal ujian
          </div>
        </div>

        <div className="group relative overflow-hidden rounded-xl bg-gradient-to-br from-violet-500 to-purple-600 text-white p-3 sm:p-3.5 shadow-sm transition-all hover:-translate-y-0.5 hover:shadow-md cbt-fade-up cbt-stagger-2">
          <span
            aria-hidden="true"
            className="absolute -right-6 -bottom-6 w-20 h-20 rounded-full bg-white/10 transition-transform group-hover:scale-125"
          />
          <div className="flex items-center justify-between text-violet-100 text-xs font-semibold">
            <span>Total Butir Soal</span>
            <span className="w-8 h-8 rounded-lg bg-white/20 flex items-center justify-center">
              <Layers className="w-4 h-4" />
            </span>
          </div>
          <div className="font-display text-2xl font-bold mt-1.5 tabular-nums">
            {totalQuestions}
          </div>
          <div className="text-[11px] text-violet-100 mt-0.5 tabular-nums">
            {globalTypeCounts[1]} PG · {akmNonPgTotal} AKM &amp; Esai
          </div>
        </div>

        <div className="group relative overflow-hidden rounded-xl bg-gradient-to-br from-emerald-500 to-teal-600 text-white p-3 sm:p-3.5 shadow-sm transition-all hover:-translate-y-0.5 hover:shadow-md cbt-fade-up cbt-stagger-3">
          <span
            aria-hidden="true"
            className="absolute -right-6 -bottom-6 w-20 h-20 rounded-full bg-white/10 transition-transform group-hover:scale-125"
          />
          <div className="flex items-center justify-between text-emerald-100 text-xs font-semibold">
            <span>Mapel &amp; Penyusun</span>
            <span className="w-8 h-8 rounded-lg bg-white/20 flex items-center justify-center">
              <Users className="w-4 h-4" />
            </span>
          </div>
          <div className="font-display text-2xl font-bold mt-1.5 tabular-nums">
            {distinctMapelIds.size}
          </div>
          <div className="text-[11px] text-emerald-100 mt-0.5 tabular-nums">
            {distinctGuruIds.size} Guru Penyusun · {availableLevels.length} Tingkat
          </div>
        </div>

        <div className="group relative overflow-hidden rounded-xl bg-gradient-to-br from-amber-500 via-orange-500 to-rose-500 text-white p-3 sm:p-3.5 shadow-sm transition-all hover:-translate-y-0.5 hover:shadow-md cbt-fade-up cbt-stagger-4">
          <span
            aria-hidden="true"
            className="absolute -right-6 -bottom-6 w-20 h-20 rounded-full bg-white/10 transition-transform group-hover:scale-125"
          />
          <div className="flex items-center justify-between text-amber-50 text-xs font-semibold">
            <span>Kesiapan Bank Soal</span>
            <span className="w-8 h-8 rounded-lg bg-white/20 flex items-center justify-center">
              <CalendarCheck className="w-4 h-4" />
            </span>
          </div>
          <div className="font-display text-2xl font-bold mt-1.5 tabular-nums">
            {readinessPct}%
          </div>
          <div className="text-[11px] text-amber-50 mt-0.5 tabular-nums">
            {banksWithQuestions} dari {totalBanks} bank berisi butir soal
          </div>
        </div>
      </div>

      {/* Live 5-Type Composition & Filter Bar */}
      <section className="bg-white border border-slate-200 rounded-xl p-3 sm:p-3.5 shadow-xs space-y-3 cbt-fade-up cbt-stagger-2">
        <div className="flex flex-col lg:flex-row lg:items-center justify-between gap-3">
          <div>
            <h3 className="font-display text-sm font-bold text-slate-900">
              Sebaran 5 Tipe Soal AKM &amp; Pencarian
            </h3>
            <p className="text-xs text-slate-500 mt-0.5 tabular-nums">
              Menampilkan {filteredBanks.length} dari {totalBanks} bank soal aktif pada semester ini
            </p>
          </div>
          <div className="flex flex-wrap items-center gap-3 text-xs text-slate-600 tabular-nums">
            {([1, 2, 3, 4, 5] as const).map((j) => (
              <span key={j} className="inline-flex items-center gap-1.5 font-medium">
                <span className={`w-2.5 h-2.5 rounded-full ${JENIS_META[j].dotClass}`} />
                <span>
                  {JENIS_META[j].short}: <strong className="text-slate-900">{globalTypeCounts[j]}</strong>
                </span>
              </span>
            ))}
          </div>
        </div>

        <div className="h-3 w-full bg-slate-100 rounded-full overflow-hidden flex">
          {totalQuestions === 0 ? (
            <div className="h-full w-full bg-slate-200/70" />
          ) : (
            ([1, 2, 3, 4, 5] as const).map((j) => {
              const count = globalTypeCounts[j];
              if (count === 0) return null;
              const pct = (count / totalQuestions) * 100;
              return (
                <div
                  key={j}
                  style={{ width: `${pct}%` }}
                  className={`h-full bg-gradient-to-r ${JENIS_META[j].barClass} cbt-bar-grow`}
                  title={`${JENIS_META[j].label}: ${count} soal`}
                />
              );
            })
          )}
        </div>

        <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-2.5 pt-1">
          <div className="relative lg:col-span-5">
            <Search className="w-3.5 h-3.5 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" />
            <input
              type="text"
              value={searchQuery}
              onChange={(e) => setSearchQuery(e.target.value)}
              placeholder="Cari kode bank, nama bank, mapel, atau guru..."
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
              value={mapelFilter}
              onChange={(e) => setMapelFilter(e.target.value)}
              className="w-full px-3 py-2 text-xs bg-slate-50 focus:bg-white border border-slate-200 focus:border-teal-400 rounded-xl outline-none"
            >
              <option value="all">Semua Mata Pelajaran</option>
              {db.master_mapel
                .filter((m) => m.status === 1)
                .map((m) => (
                  <option key={m.id_mapel} value={String(m.id_mapel)}>
                    {m.nama_mapel}
                  </option>
                ))}
            </select>
          </div>

          <div className="lg:col-span-2">
            <select
              value={levelFilter}
              onChange={(e) => setLevelFilter(e.target.value)}
              className="w-full px-3 py-2 text-xs bg-slate-50 focus:bg-white border border-slate-200 focus:border-teal-400 rounded-xl outline-none"
            >
              <option value="all">Semua Tingkat</option>
              {availableLevels.map((lvl) => (
                <option key={lvl} value={lvl}>
                  Tingkat {lvl}
                </option>
              ))}
            </select>
          </div>

          <div className="lg:col-span-2 flex items-center gap-1.5">
            <select
              value={scheduleFilter}
              onChange={(e) =>
                setScheduleFilter(e.target.value as 'all' | 'scheduled' | 'ready')
              }
              className="w-full px-3 py-2 text-xs bg-slate-50 focus:bg-white border border-slate-200 focus:border-teal-400 rounded-xl outline-none"
            >
              <option value="all">Semua Status</option>
              <option value="scheduled">Terjadwal Ujian</option>
              <option value="ready">Sudah Ada Soal</option>
            </select>
            {hasActiveFilters && (
              <button
                type="button"
                onClick={() => {
                  setSearchQuery('');
                  setMapelFilter('all');
                  setLevelFilter('all');
                  setScheduleFilter('all');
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

      {/* Bank Soal Cards Grid */}
      {filteredBanks.length === 0 ? (
        <section className="bg-white border border-slate-200 rounded-xl p-4 text-center space-y-2 cbt-fade-up">
          <div className="w-10 h-10 rounded-xl bg-gradient-to-br from-cyan-500 to-indigo-500 text-white flex items-center justify-center mx-auto shadow-sm">
            <FolderOpen className="w-5 h-5" />
          </div>
          <h3 className="font-display text-sm font-bold text-slate-900">
            {totalBanks === 0
              ? 'Belum ada Bank Soal Ujian'
              : 'Tidak ada Bank Soal yang sesuai filter'}
          </h3>
          <p className="text-xs text-slate-500">
            {totalBanks === 0
              ? 'Klik Buat Bank Soal untuk membuat bank soal baru pada tahun pelajaran aktif.'
              : 'Silakan ubah pencarian atau reset filter untuk melihat semua bank soal.'}
          </p>
        </section>
      ) : (
        <div className="grid grid-cols-1 lg:grid-cols-2 gap-3">
          {filteredBanks.map((b, idx) => {
            const mapel = db.master_mapel.find((m) => m.id_mapel === b.bank_mapel_id);
            const guru = db.master_guru.find((g) => g.id_guru === b.bank_guru_id);
            const stats = soalByBank.get(b.id_bank) || {
              total: 0,
              counts: { 1: 0, 2: 0, 3: 0, 4: 0, 5: 0 },
            };
            const targetClasses = getMatchingBankClasses(b, db.master_kelas);
            const targetLabel =
              targetClasses.length > 0
                ? targetClasses.map((k) => k.nama_kelas).join(', ')
                : `Tingkat ${b.bank_level}`;
            const isScheduled = scheduledBankIds.has(b.id_bank);
            const stripGrad = BANK_STRIP_GRADIENTS[idx % BANK_STRIP_GRADIENTS.length];
            const iconGrad = BANK_ICON_GRADIENTS[idx % BANK_ICON_GRADIENTS.length];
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
                key={b.id_bank}
                className={`group bg-white border border-slate-200/90 hover:border-teal-300 rounded-xl overflow-hidden shadow-xs hover:shadow-md transition-all duration-200 hover:-translate-y-0.5 flex flex-col justify-between cbt-fade-up ${staggerClass}`}
              >
                <div>
                  <div className={`h-1 w-full bg-gradient-to-r ${stripGrad}`} />
                  <div className="p-3 sm:p-3.5 space-y-2.5">
                    {/* Header row */}
                    <div className="flex items-start justify-between gap-3">
                      <div className="flex items-start gap-3 min-w-0">
                        <span
                          className={`w-10 h-10 rounded-xl bg-gradient-to-br ${iconGrad} text-white flex items-center justify-center shrink-0 shadow-sm transition-transform duration-200 group-hover:scale-105`}
                        >
                          <BookOpen className="w-5 h-5" />
                        </span>
                        <div className="min-w-0">
                          <div className="flex flex-wrap items-center gap-x-2 gap-y-0.5 text-[11px] text-slate-500 tabular-nums">
                            <span className="font-mono font-bold text-slate-800">
                              {b.bank_kode}
                            </span>
                            <span>·</span>
                            <span className="font-medium text-teal-700">
                              {mapel?.nama_mapel || 'Mapel'}
                            </span>
                            <span>·</span>
                            <span>Tingkat {b.bank_level}</span>
                          </div>
                          <h3 className="font-display text-base font-bold text-slate-900 mt-0.5 truncate">
                            {b.bank_nama}
                          </h3>
                          <p className="text-xs text-slate-500 mt-0.5 truncate">
                            Pengajar: {guru?.nama_guru || '-'} · KKM {b.kkm} · {b.opsi} Opsi PG
                          </p>
                          <p className="text-[11px] text-teal-700 font-medium mt-0.5 truncate">
                            Target: {targetLabel}
                          </p>
                        </div>
                      </div>

                      <div className="text-right shrink-0">
                        <div className="font-display text-2xl font-bold text-slate-900 leading-none tabular-nums">
                          {stats.total}
                        </div>
                        <div className="text-[11px] text-slate-500 mt-1">Butir Soal</div>
                      </div>
                    </div>

                    {/* Live Question Composition Meter */}
                    <div className="space-y-2">
                      <div className="h-2 w-full bg-slate-100 rounded-full overflow-hidden flex">
                        {stats.total === 0 ? (
                          <div className="h-full w-full bg-slate-200/70" />
                        ) : (
                          ([1, 2, 3, 4, 5] as const).map((j) => {
                            const c = stats.counts[j];
                            if (c === 0) return null;
                            return (
                              <div
                                key={j}
                                style={{ width: `${(c / stats.total) * 100}%` }}
                                className={`h-full bg-gradient-to-r ${JENIS_META[j].barClass} cbt-bar-grow`}
                              />
                            );
                          })
                        )}
                      </div>
                      <div className="grid grid-cols-5 gap-1.5 text-center">
                        {([1, 2, 3, 4, 5] as const).map((j) => {
                          const bobotVal =
                            j === 1
                              ? Number(b.bobot_pg ?? 0)
                              : j === 2
                                ? Number(b.bobot_kompleks ?? 0)
                                : j === 3
                                  ? Number(b.bobot_jodohkan ?? 0)
                                  : j === 4
                                    ? Number(b.bobot_isian ?? 0)
                                    : Number(b.bobot_esai ?? 0);
                          return (
                            <div
                              key={j}
                              className="py-1.5 px-1 rounded-lg bg-slate-50/90 border border-slate-100"
                            >
                              <div className="text-[10px] font-medium text-slate-500">
                                {JENIS_META[j].short}
                              </div>
                              <div
                                className={`font-mono text-xs font-bold tabular-nums mt-0.5 ${
                                  stats.counts[j] > 0 ? JENIS_META[j].accentText : 'text-slate-400'
                                }`}
                              >
                                {stats.counts[j]}
                              </div>
                              <div className="text-[10px] font-mono text-slate-500 tabular-nums mt-0.5">
                                {bobotVal}%
                              </div>
                            </div>
                          );
                        })}
                      </div>
                    </div>
                  </div>
                </div>

                {/* Action Footer */}
                <div className="px-3.5 sm:px-4 py-2.5 bg-slate-50/70 border-t border-slate-100 flex flex-wrap items-center justify-between gap-2">
                  <div className="text-[11px] font-medium tabular-nums">
                    {isScheduled ? (
                      <span className="text-emerald-700 font-semibold">● Terjadwal di Ujian</span>
                    ) : stats.total > 0 ? (
                      <span className="text-sky-700 font-semibold">● Siap Dijadwalkan</span>
                    ) : (
                      <span className="text-amber-700 font-semibold">● Belum Ada Butir Soal</span>
                    )}
                  </div>

                  <div className="flex items-center gap-1.5 whitespace-nowrap shrink-0">
                    <button
                      type="button"
                      onClick={() => setDocImportBank(b)}
                      className="px-2.5 py-1.5 bg-amber-50 text-amber-800 border border-amber-200 hover:bg-amber-100 text-xs font-semibold rounded-lg inline-flex items-center gap-1 transition-colors cursor-pointer"
                    >
                      <Upload className="w-3.5 h-3.5" />
                      <span>Impor</span>
                    </button>
                    <button
                      type="button"
                      onClick={() => setSelectedBankId(b.id_bank)}
                      className="px-3 py-1.5 bg-gradient-to-r from-teal-600 to-emerald-600 hover:from-teal-700 hover:to-emerald-700 text-white text-xs font-semibold rounded-lg shadow-xs transition-all cursor-pointer"
                    >
                      Kelola Soal
                    </button>
                    <button
                      type="button"
                      onClick={() =>
                        setBankModal({
                          ...b,
                          bobot_pg: Number(b.bobot_pg ?? 0),
                          bobot_kompleks: Number(b.bobot_kompleks ?? 0),
                          bobot_jodohkan: Number(b.bobot_jodohkan ?? 0),
                          bobot_isian: Number(b.bobot_isian ?? 0),
                          bobot_esai: Number(b.bobot_esai ?? 0),
                        })
                      }
                      className="p-1.5 text-slate-600 hover:text-teal-700 hover:bg-white rounded-lg transition-colors cursor-pointer"
                      title="Edit Bank Soal"
                    >
                      <Edit2 className="w-3.5 h-3.5" />
                    </button>
                    <button
                      type="button"
                      onClick={async () => {
                        await apiFetch(`/api/cbt/bank-soal/${b.id_bank}`, { method: 'DELETE' });
                        await onRefresh();
                        notify(`Bank soal ${b.bank_kode} dihapus.`);
                      }}
                      className="p-1.5 text-rose-600 hover:bg-rose-50 rounded-lg transition-colors cursor-pointer"
                      title="Hapus Bank Soal"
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

      {bankModal && (() => {
        const bPg = Number(bankModal.bobot_pg ?? 0);
        const bKomp = Number(bankModal.bobot_kompleks ?? 0);
        const bJodoh = Number(bankModal.bobot_jodohkan ?? 0);
        const bIsian = Number(bankModal.bobot_isian ?? 0);
        const bEsai = Number(bankModal.bobot_esai ?? 0);
        const totalBobot = bPg + bKomp + bJodoh + bIsian + bEsai;
        const isBalanced = Math.abs(totalBobot - 100) < 0.01;
        return (
        <div className="fixed inset-0 bg-slate-900/55 backdrop-blur-xs z-50 flex items-center justify-center p-4">
          <div className="bg-white rounded-2xl border border-slate-200 max-w-xl w-full max-h-[90vh] flex flex-col overflow-hidden shadow-xl cbt-fade-up">
            <div className="px-5 py-3.5 bg-gradient-to-r from-teal-600 to-cyan-600 text-white flex items-center justify-between shrink-0">
              <h3 className="font-display text-base font-bold">
                {bankModal.id_bank ? 'Edit Bank Soal' : 'Buat Bank Soal Baru'}
              </h3>
              <button
                type="button"
                onClick={() => setBankModal(null)}
                className="p-1.5 rounded-lg bg-white/15 hover:bg-white/25 text-white cursor-pointer"
              >
                <X className="w-4 h-4" />
              </button>
            </div>
            <form
              onSubmit={async (e) => {
                e.preventDefault();
                await apiFetch('/api/cbt/bank-soal', {
                  method: 'POST',
                  body: JSON.stringify({
                    ...bankModal,
                    bobot_pg: Math.max(0, Number(bankModal.bobot_pg ?? 0)),
                    bobot_kompleks: Math.max(0, Number(bankModal.bobot_kompleks ?? 0)),
                    bobot_jodohkan: Math.max(0, Number(bankModal.bobot_jodohkan ?? 0)),
                    bobot_isian: Math.max(0, Number(bankModal.bobot_isian ?? 0)),
                    bobot_esai: Math.max(0, Number(bankModal.bobot_esai ?? 0)),
                  }),
                });
                setBankModal(null);
                await onRefresh();
                notify('Bank soal dan bobot nilai berhasil disimpan.');
              }}
              className="p-3.5 space-y-3 overflow-y-auto"
            >
              <div className="grid grid-cols-2 gap-3">
                <div>
                  <label className="block text-xs font-semibold text-slate-700 mb-1">
                    Kode Bank Soal
                  </label>
                  <input
                    type="text"
                    required
                    value={bankModal.bank_kode || ''}
                    onChange={(e) =>
                      setBankModal({ ...bankModal, bank_kode: e.target.value.toUpperCase() })
                    }
                    className="w-full px-3 py-2 text-xs font-mono border border-slate-300 rounded-xl focus:border-teal-500 outline-none"
                  />
                </div>
                <div>
                  <label className="block text-xs font-semibold text-slate-700 mb-1">
                    Mata Pelajaran
                  </label>
                  <select
                    value={bankModal.bank_mapel_id || 8}
                    onChange={(e) =>
                      setBankModal({ ...bankModal, bank_mapel_id: Number(e.target.value) })
                    }
                    className="w-full px-3 py-2 text-xs border border-slate-300 rounded-xl focus:border-teal-500 outline-none"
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
              </div>
              <div>
                <label className="block text-xs font-semibold text-slate-700 mb-1">
                  Nama Bank Soal
                </label>
                <input
                  type="text"
                  required
                  value={bankModal.bank_nama || ''}
                  onChange={(e) => setBankModal({ ...bankModal, bank_nama: e.target.value })}
                  className="w-full px-3 py-2 text-xs border border-slate-300 rounded-xl focus:border-teal-500 outline-none"
                />
              </div>
              <div className="grid grid-cols-2 sm:grid-cols-4 gap-3">
                <div className="col-span-2">
                  <label className="block text-xs font-semibold text-slate-700 mb-1">
                    Data Pengajar{' '}
                    <span className="text-[10px] font-normal text-teal-700">(Sinkron Data Wali Kelas)</span>
                  </label>
                  <select
                    value={bankModal.bank_guru_id || waliKelasOptions[0]?.guru.id_guru || ''}
                    onChange={(e) =>
                      setBankModal({ ...bankModal, bank_guru_id: Number(e.target.value) })
                    }
                    className="w-full px-3 py-2 text-xs border border-slate-300 rounded-xl focus:border-teal-500 outline-none"
                  >
                    {waliKelasOptions.length === 0 ? (
                      <option value="">-- Belum ada data pengajar di menu Data Wali Kelas --</option>
                    ) : (
                      waliKelasOptions.map((wk) => (
                        <option key={wk.guru.id_guru} value={wk.guru.id_guru}>
                          {wk.label}
                        </option>
                      ))
                    )}
                    {Boolean(bankModal.id_bank) &&
                      Boolean(bankModal.bank_guru_id) &&
                      !waliKelasOptions.some((wk) => wk.guru.id_guru === bankModal.bank_guru_id) && (() => {
                        const prevGuru = db.master_guru.find((g) => g.id_guru === bankModal.bank_guru_id);
                        return prevGuru ? (
                          <option value={prevGuru.id_guru}>{prevGuru.nama_guru} (Pengajar)</option>
                        ) : null;
                      })()}
                  </select>
                </div>
                <div>
                  <label className="block text-xs font-semibold text-slate-700 mb-1">
                    Level Kelas
                  </label>
                  <select
                    value={bankModal.bank_level || availableLevels[0] || '7'}
                    onChange={(e) => {
                      const nextLevel = e.target.value;
                      if (!bankModal.id_bank) {
                        const matchedIds = db.master_kelas
                          .filter((k) => parseLevelKey(k.level_id) === parseLevelKey(nextLevel))
                          .map((k) => k.id_kelas);
                        setBankModal({
                          ...bankModal,
                          bank_level: nextLevel,
                          bank_kelas:
                            matchedIds.length > 0
                              ? matchedIds
                              : db.master_kelas.map((k) => k.id_kelas),
                        });
                      } else {
                        setBankModal({ ...bankModal, bank_level: nextLevel });
                      }
                    }}
                    className="w-full px-3 py-2 text-xs border border-slate-300 rounded-xl focus:border-teal-500 outline-none"
                  >
                    {availableLevels.map((lvl) => (
                      <option key={lvl} value={lvl}>
                        Tingkat {lvl}
                      </option>
                    ))}
                  </select>
                </div>
                <div>
                  <label className="block text-xs font-semibold text-slate-700 mb-1">
                    Opsi PG
                  </label>
                  <select
                    value={bankModal.opsi || 4}
                    onChange={(e) =>
                      setBankModal({ ...bankModal, opsi: Number(e.target.value) })
                    }
                    className="w-full px-3 py-2 text-xs border border-slate-300 rounded-xl focus:border-teal-500 outline-none"
                  >
                    <option value={3}>3 Opsi (A-C)</option>
                    <option value={4}>4 Opsi (A-D)</option>
                    <option value={5}>5 Opsi (A-E)</option>
                  </select>
                </div>
              </div>
              {db.master_kelas.length > 0 && (
                <div className="space-y-2">
                  <div className="flex flex-wrap items-center justify-between gap-2">
                    <label className="block text-xs font-semibold text-slate-700">
                      Target Kelas Peserta ({(bankModal.bank_kelas || []).length} dipilih)
                    </label>
                    <div className="flex items-center gap-2 text-[11px]">
                      <button
                        type="button"
                        onClick={() => {
                          const lvlKey = parseLevelKey(bankModal.bank_level);
                          const matchedIds = db.master_kelas
                            .filter((k) => parseLevelKey(k.level_id) === lvlKey)
                            .map((k) => k.id_kelas);
                          setBankModal({
                            ...bankModal,
                            bank_kelas:
                              matchedIds.length > 0
                                ? matchedIds
                                : db.master_kelas.map((k) => k.id_kelas),
                          });
                        }}
                        className="text-teal-700 hover:underline font-semibold cursor-pointer"
                      >
                        Semua Tingkat {bankModal.bank_level || ''}
                      </button>
                      <span className="text-slate-300">·</span>
                      <button
                        type="button"
                        onClick={() =>
                          setBankModal({
                            ...bankModal,
                            bank_kelas: db.master_kelas.map((k) => k.id_kelas),
                          })
                        }
                        className="text-slate-600 hover:underline font-medium cursor-pointer"
                      >
                        Semua Kelas
                      </button>
                    </div>
                  </div>
                  <div className="grid grid-cols-2 sm:grid-cols-3 gap-2 max-h-32 overflow-y-auto p-2.5 bg-slate-50 border border-slate-200 rounded-xl">
                    {db.master_kelas.map((k) => {
                      const selectedIds = Array.isArray(bankModal.bank_kelas)
                        ? bankModal.bank_kelas
                        : [];
                      const checked = selectedIds.includes(k.id_kelas);
                      return (
                        <label
                          key={k.id_kelas}
                          className={`flex items-center gap-2 px-2.5 py-1.5 rounded-lg border text-xs cursor-pointer transition-colors ${
                            checked
                              ? 'bg-teal-50 border-teal-300 text-teal-900 font-semibold'
                              : 'bg-white border-slate-200 text-slate-600 hover:border-slate-300'
                          }`}
                        >
                          <input
                            type="checkbox"
                            checked={checked}
                            onChange={(e) => {
                              const nextIds = e.target.checked
                                ? Array.from(new Set([...selectedIds, k.id_kelas]))
                                : selectedIds.filter((id) => id !== k.id_kelas);
                              setBankModal({ ...bankModal, bank_kelas: nextIds });
                            }}
                          />
                          <span className="truncate">{k.nama_kelas}</span>
                        </label>
                      );
                    })}
                  </div>
                </div>
              )}
              {/* Bobot Nilai per Kategori Soal */}
              <div className="rounded-xl border border-slate-200 bg-gradient-to-br from-slate-50/90 to-white p-3 space-y-2.5">
                <div className="flex flex-wrap items-center justify-between gap-2">
                  <div>
                    <div className="text-xs font-bold text-slate-800">
                      Bobot Nilai per Kategori Soal (%)
                    </div>
                    <p className="text-[11px] text-slate-500">
                      Atur persentase bobot nilai untuk setiap tipe soal (ideal total 100%).
                    </p>
                  </div>
                  <span
                    className={`font-mono text-xs font-bold tabular-nums ${
                      isBalanced ? 'text-emerald-700' : 'text-amber-700'
                    }`}
                  >
                    Total: {totalBobot}%
                  </span>
                </div>
                <div className="grid grid-cols-2 sm:grid-cols-5 gap-2">
                  {(
                    [
                      { key: 'bobot_pg', label: 'PG', accent: 'focus:border-sky-500 text-sky-700', val: bPg },
                      { key: 'bobot_kompleks', label: 'PG Kompleks', accent: 'focus:border-violet-500 text-violet-700', val: bKomp },
                      { key: 'bobot_jodohkan', label: 'Menjodohkan', accent: 'focus:border-amber-500 text-amber-700', val: bJodoh },
                      { key: 'bobot_isian', label: 'Isian Singkat', accent: 'focus:border-emerald-500 text-emerald-700', val: bIsian },
                      { key: 'bobot_esai', label: 'Uraian / Esai', accent: 'focus:border-rose-500 text-rose-700', val: bEsai },
                    ] as const
                  ).map((item) => (
                    <div key={item.key} className="space-y-1">
                      <label className={`block text-[11px] font-semibold truncate ${item.accent.split(' ')[1]}`}>
                        {item.label}
                      </label>
                      <div className="relative">
                        <input
                          type="number"
                          min={0}
                          max={100}
                          step="1"
                          value={item.val}
                          onChange={(e) =>
                            setBankModal({
                              ...bankModal,
                              [item.key]: Math.max(0, Math.min(100, Number(e.target.value) || 0)),
                            })
                          }
                          className={`w-full pl-2.5 pr-6 py-1.5 text-xs font-mono font-bold tabular-nums bg-white border border-slate-300 rounded-lg outline-none ${item.accent.split(' ')[0]}`}
                        />
                        <span className="absolute right-2 top-1/2 -translate-y-1/2 text-[10px] font-semibold text-slate-400 pointer-events-none">
                          %
                        </span>
                      </div>
                    </div>
                  ))}
                </div>
                {!isBalanced && (
                  <div className="flex items-center justify-between gap-2 text-[11px] text-amber-700 bg-amber-50 border border-amber-200 rounded-lg px-2.5 py-1.5">
                    <span>Total bobot saat ini {totalBobot}%. Disarankan total = 100%.</span>
                    <button
                      type="button"
                      onClick={() =>
                        setBankModal({
                          ...bankModal,
                          bobot_pg: 20,
                          bobot_kompleks: 20,
                          bobot_jodohkan: 20,
                          bobot_isian: 20,
                          bobot_esai: 20,
                        })
                      }
                      className="font-semibold underline hover:text-amber-900 whitespace-nowrap cursor-pointer"
                    >
                      Bagi Rata 20%
                    </button>
                  </div>
                )}
              </div>

              <div className="flex justify-end gap-2 pt-3 border-t border-slate-200">
                <button
                  type="button"
                  onClick={() => setBankModal(null)}
                  className="px-4 py-2 text-xs font-medium border border-slate-200 hover:bg-slate-50 rounded-xl cursor-pointer"
                >
                  Batal
                </button>
                <button
                  type="submit"
                  className="px-4 py-2 text-xs font-bold bg-gradient-to-r from-teal-600 to-emerald-600 hover:from-teal-700 hover:to-emerald-700 text-white rounded-xl shadow-sm cursor-pointer"
                >
                  Simpan Bank Soal
                </button>
              </div>
            </form>
          </div>
        </div>
        );
      })()}

      {drivePickerTarget && (
        <div
          className="fixed inset-0 z-[70] bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4"
          onClick={(e) => {
            if (e.target === e.currentTarget) setDrivePickerTarget(null);
          }}
        >
          <div className="bg-white rounded-2xl shadow-2xl border border-slate-200 w-full max-w-3xl max-h-[85vh] flex flex-col overflow-hidden">
            <div className="px-5 py-3.5 bg-gradient-to-r from-indigo-600 via-blue-600 to-teal-600 text-white flex items-center justify-between gap-3 shrink-0">
              <div className="min-w-0">
                <h3 className="text-sm font-bold truncate">
                  Galeri Folder Tersimpan (Google Drive)
                </h3>
                <p className="text-[11px] text-white/85 truncate font-mono">
                  Folder ID: {driveFolderId} · {drivePickerTarget.label}
                </p>
              </div>
              <button
                type="button"
                onClick={() => setDrivePickerTarget(null)}
                className="p-1.5 rounded-lg bg-white/15 hover:bg-white/25 text-white cursor-pointer shrink-0"
                aria-label="Tutup galeri"
              >
                <X className="w-4 h-4" />
              </button>
            </div>

            <div className="px-5 py-3 bg-slate-50 border-b border-slate-200 flex flex-wrap items-center justify-between gap-2 shrink-0">
              <div className="flex flex-wrap items-center gap-2">
                <a
                  href={`https://drive.google.com/drive/folders/${encodeURIComponent(driveFolderId)}`}
                  target="_blank"
                  rel="noopener noreferrer"
                  className="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold bg-white hover:bg-indigo-50 text-indigo-700 border border-indigo-200 rounded-lg transition-colors"
                >
                  <ExternalLink className="w-3.5 h-3.5" />
                  Buka Drive
                </a>
                <button
                  type="button"
                  onClick={() => void loadDriveGallery()}
                  disabled={driveLoading}
                  className="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold bg-white hover:bg-slate-100 text-slate-700 border border-slate-200 rounded-lg cursor-pointer disabled:opacity-60"
                >
                  <RefreshCw className={`w-3.5 h-3.5 ${driveLoading ? 'animate-spin' : ''}`} />
                  Muat Ulang
                </button>
              </div>
              <label
                className={`inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold rounded-lg text-white transition-colors ${
                  driveUploading
                    ? 'bg-teal-400 pointer-events-none'
                    : 'bg-teal-600 hover:bg-teal-700 cursor-pointer'
                }`}
              >
                {driveUploading ? (
                  <Loader2 className="w-3.5 h-3.5 animate-spin" />
                ) : (
                  <Upload className="w-3.5 h-3.5" />
                )}
                <span>{driveUploading ? 'Mengunggah...' : 'Upload Gambar Baru'}</span>
                <input
                  type="file"
                  accept="image/png,image/jpeg,image/webp,image/gif"
                  disabled={driveUploading}
                  className="hidden"
                  onChange={(e) => {
                    const f = e.target.files?.[0];
                    void handleModalDriveUpload(f);
                    e.target.value = '';
                  }}
                />
              </label>
            </div>

            <div className="p-5 overflow-y-auto flex-1 space-y-3">
              {driveNotice && (
                <div className="px-3.5 py-2.5 rounded-xl bg-amber-50 border border-amber-200 text-xs text-amber-800">
                  {driveNotice}
                </div>
              )}
              {driveError && (
                <div className="px-3.5 py-2.5 rounded-xl bg-rose-50 border border-rose-200 text-xs text-rose-700 font-medium">
                  {driveError}
                </div>
              )}
              {driveLoading ? (
                <div className="py-12 text-center text-xs text-slate-500 flex flex-col items-center gap-2">
                  <Loader2 className="w-6 h-6 animate-spin text-indigo-600" />
                  <span>Memuat gambar dari Google Drive...</span>
                </div>
              ) : driveItems.length === 0 ? (
                <div className="py-12 text-center text-xs text-slate-500 bg-slate-50 border border-dashed border-slate-300 rounded-xl">
                  Belum ada gambar tersimpan di folder Google Drive ini.
                </div>
              ) : (
                <div className="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-3">
                  {driveItems.map((item) => {
                    const itemUrl = item.url;
                    const isSelected =
                      resolveMediaAssetUrl(drivePickerTarget.currentValue) ===
                      resolveMediaAssetUrl(itemUrl);
                    return (
                      <div
                        key={item.fileId || item.filename}
                        className={`rounded-xl border p-2 flex flex-col gap-2 bg-white transition-all ${
                          isSelected
                            ? 'border-emerald-500 ring-2 ring-emerald-200'
                            : 'border-slate-200 hover:border-indigo-300'
                        }`}
                      >
                        <div className="aspect-square rounded-lg bg-slate-50 border border-slate-100 overflow-hidden flex items-center justify-center">
                          <img
                            src={resolveMediaAssetUrl(itemUrl)}
                            alt={item.filename}
                            loading="lazy"
                            referrerPolicy="no-referrer"
                            className="w-full h-full object-contain"
                          />
                        </div>
                        <div className="min-w-0">
                          <div className="text-[11px] font-medium text-slate-700 truncate" title={item.filename}>
                            {item.filename}
                          </div>
                        </div>
                        <button
                          type="button"
                          onClick={() => {
                            drivePickerTarget.onSelect(itemUrl);
                            setDrivePickerTarget(null);
                            notify('Gambar dari Google Drive diterapkan.');
                          }}
                          className={`w-full px-2.5 py-1.5 text-[11px] font-semibold text-white rounded-lg cursor-pointer ${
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
          </div>
        </div>
      )}

      {docImportBank && (
        <BankSoalDocImportModal
          bank={docImportBank}
          onClose={() => setDocImportBank(null)}
          onImported={async (count) => {
            const targetId = docImportBank.id_bank;
            setDocImportBank(null);
            setSelectedBankId(targetId);
            await onRefresh();
            notify(`${count} butir soal berhasil diimpor dari dokumen.`);
          }}
        />
      )}
    </div>
  );
};
