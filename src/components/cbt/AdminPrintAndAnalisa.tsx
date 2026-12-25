import React, { useEffect, useState } from 'react';
import { Printer, BarChart3, Download, CheckCircle2, X, SlidersHorizontal, Save, Lock, Trash2, AlertTriangle, Search, Target, TrendingUp, Award, FileEdit, Users } from 'lucide-react';
import { apiFetch } from './api.ts';
import { MathText } from './MathText.tsx';
import type { CbtAdmin, CbtKelas, CbtMapel, CbtNilai, CbtPaketSoal, CbtSiswa, CbtUjian } from './types.ts';
import type { KopLineConfig, StsKopLines, StsReportSettings } from '../../types.ts';
import { resolveKopLines } from '../../utils/kopDefaults.ts';
import { DEFAULT_LOGIN_LOGO_URL, resolveMediaAssetUrl } from '../../utils/loginDefaults.ts';

interface AnalisaRow {
  Urut: number;
  XNomerSoal: number;
  XJenisSoal: number;
  XTanya: string;
  XKunciJawaban: string;
  totalRespon: number;
  benar: number;
  salah: number;
  kosong: number;
  tingkatKesukaran: number;
  kategoriOtomatis: string;
}

interface NilaiRow extends CbtNilai {
  XNamaSiswa?: string;
  XNamaMapel?: string;
  XKKM?: number;
}

interface Props {
  tab: 'cetak_kartu' | 'cetak_absen' | 'berita_acara' | 'hasil_peserta' | 'analisa';
  school: CbtAdmin | null;
  stsSettings?: StsReportSettings;
  loginLogoUrl?: string;
  activeAcademicYear?: string;
  kelas: CbtKelas[];
  mapel: CbtMapel[];
  siswa: CbtSiswa[];
  paketsoal: CbtPaketSoal[];
  ujian: CbtUjian[];
  nilai: NilaiRow[];
  onRefresh: () => void;
}

const selectCls =
  'bg-slate-50/70 focus:bg-white border border-slate-200 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100 rounded-xl px-3 py-2 text-sm text-slate-800 outline-none transition-all';

const primaryBtnCls =
  'inline-flex items-center justify-center gap-1.5 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold px-4 py-2 rounded-xl transition-colors whitespace-nowrap shrink-0 cursor-pointer';

function toPt(size?: number): string {
  const n = Number(size) || 12;
  return `${Math.round(n * 0.75 * 10) / 10}pt`;
}

function KopTextLine({ line }: { line: KopLineConfig }) {
  if (!line.text) return null;
  return (
    <div
      style={{
        fontSize: toPt(line.fontSize),
        marginBottom: `${line.spacingAfter ?? 0.5}mm`,
      }}
      className={`leading-[1.22] ${line.fontWeight === 'bold' ? 'font-bold' : 'font-normal'} ${
        line.fontStyle === 'italic' ? 'italic' : 'not-italic'
      }`}
    >
      {line.text}
    </div>
  );
}

function SchoolLogoImg({
  src,
  alt,
  className,
  fallbackText = 'LOGO',
}: {
  src: string;
  alt: string;
  className: string;
  fallbackText?: string;
}) {
  const [failed, setFailed] = useState(false);

  useEffect(() => {
    setFailed(false);
  }, [src]);

  if (!src || failed) {
    return (
      <div
        className={`${className} rounded-xl bg-indigo-50 text-indigo-700 font-display font-bold text-[10px] flex items-center justify-center shrink-0`}
      >
        {fallbackText}
      </div>
    );
  }

  return (
    <img
      src={src}
      alt={alt}
      referrerPolicy="no-referrer"
      onError={() => setFailed(true)}
      className={`${className} object-contain shrink-0`}
    />
  );
}

function KopSekolahCbt({
  kop,
  logoLeft,
  logoRight,
}: {
  kop: StsKopLines;
  logoLeft: string;
  logoRight: string;
}) {
  return (
    <header className="mb-5">
      <div className="flex items-center justify-between gap-4">
        <div className="w-[19mm] h-[19mm] shrink-0 flex items-center justify-center">
          <SchoolLogoImg src={logoLeft} alt="Logo Sekolah" className="max-w-[19mm] max-h-[19mm] w-auto h-auto" />
        </div>

        <div className="flex-1 text-center text-slate-900 leading-[1.22]">
          <KopTextLine line={kop.line1} />
          <KopTextLine line={kop.line2} />
          <KopTextLine line={kop.line3} />
          {(kop.line4.text || kop.line4.secondaryText) && (
            <div
              style={{
                fontSize: toPt(kop.line4.fontSize),
                marginBottom: `${kop.line4.spacingAfter ?? 0.5}mm`,
              }}
              className={`flex items-center justify-between gap-4 w-full max-w-[115mm] mx-auto leading-[1.22] ${
                kop.line4.fontWeight === 'bold' ? 'font-bold' : 'font-normal'
              } ${kop.line4.fontStyle === 'italic' ? 'italic' : 'not-italic'}`}
            >
              <span>{kop.line4.text}</span>
              <span>{kop.line4.secondaryText}</span>
            </div>
          )}
          <KopTextLine line={kop.line5} />
          <KopTextLine line={kop.line6} />
        </div>

        <div className="w-[19mm] h-[19mm] shrink-0 flex items-center justify-center">
          {logoRight && (
            <SchoolLogoImg
              src={logoRight}
              alt="Logo Kanan Sekolah"
              className="max-w-[19mm] max-h-[19mm] w-auto h-auto"
              fallbackText=""
            />
          )}
        </div>
      </div>

      {/* Garis Ganda Kop sesuai format Cetak Rapor STS */}
      <div style={{ marginTop: `${kop.line6.spacingAfter ?? 1.8}mm` }}>
        <div className="border-t-2 border-slate-800" />
        <div className="mt-[2px] border-t border-slate-600" />
      </div>
    </header>
  );
}

export const AdminPrintAndAnalisa: React.FC<Props> = ({
  tab,
  school,
  stsSettings,
  loginLogoUrl,
  activeAcademicYear,
  kelas,
  mapel,
  siswa,
  paketsoal,
  ujian,
  nilai,
  onRefresh,
}) => {
  const [filterTingkat, setFilterTingkat] = useState('');
  const [filterKelasByTingkat, setFilterKelasByTingkat] = useState('');
  const [selectedUjianUrut, setSelectedUjianUrut] = useState<number>(ujian[0]?.Urut || 0);
  const [selectedPaket, setSelectedPaket] = useState<string>(paketsoal[0]?.XKodeSoal || '');
  const [analisaRows, setAnalisaRows] = useState<AnalisaRow[]>([]);
  const [analisaCatFilter, setAnalisaCatFilter] = useState<'ALL' | 'mudah' | 'sedang' | 'sukar'>('ALL');
  const [analisaSearch, setAnalisaSearch] = useState('');
  const [nilaiStatusFilter, setNilaiStatusFilter] = useState<'ALL' | 'tuntas' | 'remedial'>('ALL');
  const [nilaiSearch, setNilaiSearch] = useState('');
  const [catatanBerita, setCatatanBerita] = useState('Pelaksanaan ujian berjalan tertib, aman, dan lancar.');
  const [gradingTarget, setGradingTarget] = useState<NilaiRow | null>(null);
  const [jawabanRows, setJawabanRows] = useState<any[]>([]);
  const [showPetugasSettings, setShowPetugasSettings] = useState(false);
  const [proktorName, setProktorName] = useState(school?.XAdmin || '');
  const [proktorNip, setProktorNip] = useState(school?.XNIPAdmin || '');
  const [pengawasName, setPengawasName] = useState('');
  const [pengawasNip, setPengawasNip] = useState('');
  const [savingPetugas, setSavingPetugas] = useState(false);
  const [petugasSavedMsg, setPetugasSavedMsg] = useState('');
  const [petugasError, setPetugasError] = useState('');
  const [deleteAllOpen, setDeleteAllOpen] = useState(false);
  const [deleteAllScope, setDeleteAllScope] = useState<'class' | 'all'>('class');
  const [deletingAll, setDeletingAll] = useState(false);
  const [nilaiNotice, setNilaiNotice] = useState<{ type: 'ok' | 'err'; text: string } | null>(null);

  // Identitas sekolah & Kop surat tersinkronisasi dari Cetak Rapor STS / Pengaturan Aplikasi
  const kop = resolveKopLines(stsSettings?.kopLines);
  const logoLeft = resolveMediaAssetUrl(
    stsSettings?.logoLeft || loginLogoUrl || DEFAULT_LOGIN_LOGO_URL
  );
  const logoRight = resolveMediaAssetUrl(stsSettings?.logoRight || '');
  const schoolName = stsSettings?.schoolName || kop.line3.text || school?.XSekolah || 'SMP NEGERI 4 TULUNGAGUNG';
  const schoolAddress = stsSettings?.schoolAddress || kop.line5.text || school?.XAlamat || '';
  const schoolCity = stsSettings?.city || 'Tulungagung';
  const principalName = stsSettings?.principalName || school?.XKepSek || '-';
  const principalNip = stsSettings?.principalNip || school?.XNIPKepsek || '-';
  const npsnNssLabel = [kop.line4.text, kop.line4.secondaryText].filter(Boolean).join(' · ') || school?.XKodeSekolah || '-';
  const displayAcademicYear = activeAcademicYear || siswa[0]?.XSetId || '2026/2027';

  const getClassTingkat = (k: Pick<CbtKelas, 'XKodeLevel' | 'XKodeKelas' | 'XNamaKelas'>) => {
    const raw = String(k.XKodeLevel || '').trim();
    if (raw && raw.toUpperCase() !== 'ALL') return raw;
    const name = String(k.XNamaKelas || k.XKodeKelas || '').trim();
    const match = name.match(/^(Kelas\s*)?(\d+|VII|VIII|IX|X|XI|XII)\b/i);
    if (match) return match[2].toUpperCase();
    return name || 'Umum';
  };

  const tingkatOptions = Array.from(new Set(kelas.map(getClassTingkat))).sort((a, b) =>
    a.localeCompare(b, 'id', { numeric: true })
  );
  const activeTingkatFilter = tingkatOptions.includes(filterTingkat)
    ? filterTingkat
    : tingkatOptions[0] || '';
  const kelasInTingkat = kelas.filter((k) => getClassTingkat(k) === activeTingkatFilter);
  const activeKelasFilter = kelasInTingkat.some((k) => k.XKodeKelas === filterKelasByTingkat)
    ? filterKelasByTingkat
    : kelasInTingkat[0]?.XKodeKelas || '';

  const filteredNilai = nilai.filter((n) =>
    activeKelasFilter ? n.XKodeKelas === activeKelasFilter : false
  );

  const analisaPaketOptions = paketsoal.filter((p) => {
    if (!activeKelasFilter) return true;
    const pTokens = String(p.XKodeKelas || '')
      .split(/[,;]+/)
      .map((x) => x.trim().toUpperCase())
      .filter(Boolean);
    if (pTokens.includes('ALL') || pTokens.includes('SEMUA') || pTokens.includes(activeKelasFilter.toUpperCase())) {
      return true;
    }
    return ujian.some((u) => {
      if (u.XKodeSoal !== p.XKodeSoal) return false;
      const tokens = String(u.XKodeKelas || '')
        .split(/[,;]+/)
        .map((x) => x.trim().toUpperCase())
        .filter(Boolean);
      return tokens.length === 0 || tokens.includes('ALL') || tokens.includes('SEMUA') || tokens.includes(activeKelasFilter.toUpperCase());
    });
  });
  const activeAnalisaPaket = analisaPaketOptions.some((p) => p.XKodeSoal === selectedPaket)
    ? selectedPaket
    : analisaPaketOptions[0]?.XKodeSoal || '';

  useEffect(() => {
    if (ujian.length > 0 && !selectedUjianUrut) setSelectedUjianUrut(ujian[0].Urut);
  }, [ujian, selectedUjianUrut]);

  useEffect(() => {
    if (analisaPaketOptions.length > 0 && !analisaPaketOptions.some((p) => p.XKodeSoal === selectedPaket)) {
      setSelectedPaket(analisaPaketOptions[0].XKodeSoal);
    }
  }, [analisaPaketOptions, selectedPaket]);

  useEffect(() => {
    if (tab === 'analisa' && activeAnalisaPaket) {
      const qs = activeKelasFilter ? `?kodeKelas=${encodeURIComponent(activeKelasFilter)}` : '';
      apiFetch<AnalisaRow[]>(`/api/analisa/${encodeURIComponent(activeAnalisaPaket)}${qs}`)
        .then(setAnalisaRows)
        .catch(() => setAnalisaRows([]));
    } else if (tab === 'analisa' && !activeAnalisaPaket) {
      setAnalisaRows([]);
    }
  }, [tab, activeAnalisaPaket, activeKelasFilter]);

  const filteredSiswaKartu = activeKelasFilter
    ? siswa.filter((s) => s.XKodeKelas === activeKelasFilter)
    : [];
  const activeUjian = ujian.find((u) => u.Urut === selectedUjianUrut) || ujian[0];

  useEffect(() => {
    setProktorName(school?.XAdmin || '');
    setProktorNip(school?.XNIPAdmin || '');
  }, [school?.XAdmin, school?.XNIPAdmin]);

  useEffect(() => {
    setPengawasName(activeUjian?.XPengawas || school?.XPengawas || '');
    setPengawasNip(activeUjian?.XNIPPengawas || school?.XNIPPengawas || '');
  }, [activeUjian?.Urut, activeUjian?.XPengawas, activeUjian?.XNIPPengawas, school?.XPengawas, school?.XNIPPengawas]);

  useEffect(() => {
    if (tab === 'berita_acara') {
      setShowPetugasSettings(false);
    }
  }, [tab]);

  const handleSavePetugas = async (e: React.FormEvent) => {
    e.preventDefault();
    setSavingPetugas(true);
    setPetugasSavedMsg('');
    setPetugasError('');
    try {
      await apiFetch('/api/berita-acara/petugas', {
        method: 'PUT',
        body: JSON.stringify({
          proktorName: proktorName.trim(),
          proktorNip: proktorNip.trim(),
          pengawasName: pengawasName.trim(),
          pengawasNip: pengawasNip.trim(),
          ujianUrut: activeUjian?.Urut || null,
        }),
      });
      setPetugasSavedMsg('Data Proktor & Pengawas Ruang berhasil disimpan.');
      onRefresh();
    } catch (err) {
      setPetugasError(err instanceof Error ? err.message : 'Gagal menyimpan pengaturan petugas.');
    } finally {
      setSavingPetugas(false);
    }
  };

  const openEssayGrading = async (row: NilaiRow) => {
    setGradingTarget(row);
    const data = await apiFetch<any[]>(
      `/api/jawaban?nomerUjian=${encodeURIComponent(row.XNomerUjian)}&token=${encodeURIComponent(row.XTokenUjian)}`
    );
    setJawabanRows(data);
  };

  const saveEssayScore = async (urutan: number, nilaiEsai: number) => {
    await apiFetch(`/api/jawaban/${urutan}/nilai-esai`, {
      method: 'POST',
      body: JSON.stringify({ nilaiEsai, pemeriksa: 'admin' }),
    });
    if (gradingTarget) {
      const updated = await apiFetch<any[]>(
        `/api/jawaban?nomerUjian=${encodeURIComponent(gradingTarget.XNomerUjian)}&token=${encodeURIComponent(gradingTarget.XTokenUjian)}`
      );
      setJawabanRows(updated);
    }
    onRefresh();
  };

  const openDeleteAllModal = () => {
    setDeleteAllScope(activeKelasFilter && filteredNilai.length > 0 ? 'class' : 'all');
    setDeleteAllOpen(true);
  };

  const handleConfirmDeleteAllNilai = async () => {
    const scopeKelas = deleteAllScope === 'class' ? activeKelasFilter : '';
    setDeletingAll(true);
    setNilaiNotice(null);
    try {
      const resp = await apiFetch<{ ok: boolean; deletedCount?: number }>('/api/nilai', {
        method: 'DELETE',
        body: JSON.stringify({ kodeKelas: scopeKelas }),
      });
      const count = resp?.deletedCount ?? 0;
      setDeleteAllOpen(false);
      setNilaiNotice({
        type: 'ok',
        text: scopeKelas
          ? `${count} data nilai kelas ${scopeKelas} berhasil dihapus.`
          : `${count} data nilai dari semua kelas berhasil dihapus.`,
      });
      onRefresh();
    } catch (err) {
      setDeleteAllOpen(false);
      setNilaiNotice({
        type: 'err',
        text: err instanceof Error ? err.message : 'Gagal menghapus data nilai.',
      });
    } finally {
      setDeletingAll(false);
    }
  };

  const exportNilaiCsv = () => {
    const header = ['No Ujian', 'NIS', 'Nama Siswa', 'Kelas', 'Mata Pelajaran', 'Kode Soal', 'Token', 'Benar', 'Salah', 'Nilai PG', 'Nilai Esai', 'Total Nilai'];
    const rows = filteredNilai.map((n) => [
      n.XNomerUjian,
      n.XNIK,
      `"${n.XNamaSiswa || ''}"`,
      n.XKodeKelas,
      `"${n.XNamaMapel || n.XKodeMapel || '-'}"`,
      n.XKodeSoal || '-',
      n.XTokenUjian,
      n.XBenar,
      n.XSalah,
      n.XNilai,
      n.XEsai,
      n.XTotalNilai,
    ]);
    const csv = [header.join(','), ...rows.map((r) => r.join(','))].join('\n');
    const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
    const a = document.createElement('a');
    a.href = URL.createObjectURL(blob);
    a.download = `daftar_nilai_cbt_${activeKelasFilter || 'kelas'}.csv`;
    a.click();
  };

  // CETAK KARTU UJIAN
  if (tab === 'cetak_kartu') {
    return (
      <div className="space-y-5">
        <div className="no-print flex flex-wrap items-center justify-between gap-3 pb-4 border-b border-slate-100">
          <div className="flex flex-wrap items-center gap-3">
            <div className="flex items-center gap-2">
              <label className="text-xs font-semibold text-slate-600">Tingkat Kelas</label>
              <select
                value={activeTingkatFilter}
                onChange={(e) => {
                  const nextLvl = e.target.value;
                  setFilterTingkat(nextLvl);
                  const nextClasses = kelas.filter((k) => getClassTingkat(k) === nextLvl);
                  setFilterKelasByTingkat(nextClasses[0]?.XKodeKelas || '');
                }}
                className={selectCls}
              >
                {tingkatOptions.length === 0 && (
                  <option value="" disabled>
                    Belum ada tingkat
                  </option>
                )}
                {tingkatOptions.map((lvl) => (
                  <option key={lvl} value={lvl}>
                    {lvl}
                  </option>
                ))}
              </select>
            </div>

            <div className="flex items-center gap-2">
              <label className="text-xs font-semibold text-slate-600">Kelas</label>
              <select
                value={activeKelasFilter}
                onChange={(e) => setFilterKelasByTingkat(e.target.value)}
                className={selectCls}
              >
                {kelasInTingkat.length === 0 && (
                  <option value="" disabled>
                    Belum ada kelas
                  </option>
                )}
                {kelasInTingkat.map((k) => (
                  <option key={k.Urut} value={k.XKodeKelas}>
                    {k.XNamaKelas || k.XKodeKelas}
                  </option>
                ))}
              </select>
            </div>
          </div>
          <button
            type="button"
            onClick={() => window.print()}
            disabled={filteredSiswaKartu.length === 0}
            className={`${primaryBtnCls} disabled:opacity-50`}
          >
            <Printer className="w-4 h-4" /> Cetak Kartu Ujian
          </button>
        </div>

        <div className="print-area grid sm:grid-cols-2 gap-4">
          {filteredSiswaKartu.length === 0 ? (
            <div className="sm:col-span-2 bg-slate-50/70 border border-slate-200/80 rounded-2xl px-6 py-10 text-center text-sm text-slate-500">
              Belum ada peserta ujian pada kelas yang dipilih.
            </div>
          ) : (
            filteredSiswaKartu.map((s) => (
            <div
              key={s.Urut}
              className="bg-slate-50/50 print:bg-white rounded-2xl print:rounded-none p-5 break-inside-avoid border border-slate-200/80 print:border-slate-400"
            >
              {/* Kop Kartu Ujian mengikuti data Cetak Rapor STS */}
              <div className="pb-2 mb-2.5">
                <div className="flex items-center gap-3">
                  <SchoolLogoImg
                    src={logoLeft}
                    alt="Logo Sekolah"
                    className="w-12 h-12"
                  />
                  <div className="min-w-0 flex-1 text-center leading-tight">
                    {kop.line1.text && (
                      <div className="text-[9px] font-bold text-slate-700 truncate">
                        {kop.line1.text}
                      </div>
                    )}
                    <div className="text-[10px] font-bold text-slate-800 truncate">
                      {kop.line2.text || 'DINAS PENDIDIKAN'}
                    </div>
                    <div className="font-bold text-xs text-slate-900 font-display truncate">
                      {schoolName}
                    </div>
                    {schoolAddress && (
                      <div className="text-[9.5px] text-slate-600 truncate">
                        {schoolAddress}
                      </div>
                    )}
                    {schoolCity && (
                      <div className="text-[9.5px] font-semibold text-slate-700 truncate">
                        {schoolCity}
                      </div>
                    )}
                  </div>
                  {logoRight ? (
                    <SchoolLogoImg
                      src={logoRight}
                      alt="Logo Kanan Sekolah"
                      className="w-12 h-12"
                      fallbackText=""
                    />
                  ) : (
                    <div className="w-8 shrink-0" />
                  )}
                </div>
                <div className="mt-2">
                  <div className="border-t-2 border-slate-800" />
                  <div className="mt-[2px] border-t border-slate-600" />
                </div>
                <div className="text-center text-[10px] font-bold text-slate-800 uppercase tracking-wide mt-1.5">
                  Kartu Peserta Ujian CBT &middot; TA {s.XSetId || displayAcademicYear}
                </div>
              </div>

              <div className="grid grid-cols-[105px_1fr] gap-y-1.5 text-xs pt-1">
                <span className="text-slate-500">Nama Peserta</span>
                <span className="font-semibold text-slate-900">{s.XNamaSiswa}</span>
                <span className="text-slate-500">NIS / Kelas</span>
                <span className="text-slate-700 tabular-nums">
                  {s.XNIK} &middot; {s.XKodeKelas}
                </span>
                <span className="text-slate-500">Jenis Kelamin</span>
                <span className="text-slate-700">
                  {String(s.XJenisKelamin || '').trim().toUpperCase() === 'P' ||
                  String(s.XJenisKelamin || '').trim().toUpperCase() === 'PEREMPUAN'
                    ? 'Perempuan'
                    : String(s.XJenisKelamin || '').trim().toUpperCase() === 'L' ||
                      String(s.XJenisKelamin || '').trim().toUpperCase() === 'LAKI-LAKI'
                    ? 'Laki-laki'
                    : '-'}
                </span>
                <span className="text-slate-500">Username / No.</span>
                <span className="font-mono font-bold text-indigo-700 tabular-nums">{s.XNomerUjian}</span>
                <span className="text-slate-500">Password</span>
                <span className="font-mono font-bold text-slate-900 tabular-nums">{s.XPassword}</span>
              </div>

              <div className="mt-4 pt-3 border-t border-slate-200/70 flex items-end justify-end text-[10px] text-slate-500">
                <div className="text-center shrink-0">
                  <div>{schoolCity}, ........................</div>
                  <div>Kepala Sekolah</div>
                  <div className="h-6" />
                  <div className="font-semibold text-slate-800 underline">{principalName}</div>
                  <div className="tabular-nums">NIP. {principalNip}</div>
                </div>
              </div>
            </div>
          ))
          )}
        </div>
      </div>
    );
  }

  // DAFTAR HADIR
  if (tab === 'cetak_absen') {
    const selectedKelasObj = kelasInTingkat.find((k) => k.XKodeKelas === activeKelasFilter) || null;
    const selectedKelasLabel = selectedKelasObj
      ? selectedKelasObj.XNamaKelas || selectedKelasObj.XKodeKelas
      : activeKelasFilter || '-';
    return (
      <div className="space-y-5">
        <div className="no-print flex flex-wrap items-center justify-between gap-3 pb-4 border-b border-slate-100">
          <div className="flex flex-wrap items-center gap-3">
            <div className="flex items-center gap-2">
              <label className="text-xs font-semibold text-slate-600">Tingkat Kelas</label>
              <select
                value={activeTingkatFilter}
                onChange={(e) => {
                  const nextLvl = e.target.value;
                  setFilterTingkat(nextLvl);
                  const nextClasses = kelas.filter((k) => getClassTingkat(k) === nextLvl);
                  setFilterKelasByTingkat(nextClasses[0]?.XKodeKelas || '');
                }}
                className={selectCls}
              >
                {tingkatOptions.length === 0 && (
                  <option value="" disabled>
                    Belum ada tingkat
                  </option>
                )}
                {tingkatOptions.map((lvl) => (
                  <option key={lvl} value={lvl}>
                    {lvl}
                  </option>
                ))}
              </select>
            </div>

            <div className="flex items-center gap-2">
              <label className="text-xs font-semibold text-slate-600">Kelas</label>
              <select
                value={activeKelasFilter}
                onChange={(e) => setFilterKelasByTingkat(e.target.value)}
                className={selectCls}
              >
                {kelasInTingkat.length === 0 && (
                  <option value="" disabled>
                    Belum ada kelas
                  </option>
                )}
                {kelasInTingkat.map((k) => (
                  <option key={k.Urut} value={k.XKodeKelas}>
                    {k.XNamaKelas || k.XKodeKelas}
                  </option>
                ))}
              </select>
            </div>
          </div>
          <button
            type="button"
            onClick={() => window.print()}
            disabled={filteredSiswaKartu.length === 0}
            className={`${primaryBtnCls} disabled:opacity-50`}
          >
            <Printer className="w-4 h-4" /> Cetak Daftar Hadir
          </button>
        </div>

        <div className="print-area space-y-5 max-w-4xl mx-auto">
          <KopSekolahCbt kop={kop} logoLeft={logoLeft} logoRight={logoRight} />

          <div className="text-center">
            <h3 className="font-bold text-base text-slate-900 font-display uppercase">
              Daftar Hadir Peserta Ujian CBT
            </h3>
            <p className="text-xs text-slate-600 mt-1 tabular-nums">
              Tahun Pelajaran {displayAcademicYear}
              <span className="mx-2 text-slate-300">&middot;</span>
              Kelas: {selectedKelasLabel}
            </p>
          </div>

          <div className="overflow-x-auto">
            <table className="w-full text-sm text-left">
              <thead className="bg-slate-50/90 text-slate-600 text-xs font-semibold">
                <tr>
                  <th className="px-4 py-3 rounded-l-xl w-14 text-center">No</th>
                  <th className="px-4 py-3">No. Ujian</th>
                  <th className="px-4 py-3">Nama Peserta</th>
                  <th className="px-4 py-3">Kelas</th>
                  <th className="px-4 py-3 rounded-r-xl w-48">Tanda Tangan</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-slate-100">
                {filteredSiswaKartu.length === 0 ? (
                  <tr>
                    <td colSpan={5} className="px-4 py-10 text-center text-sm text-slate-500">
                      Belum ada peserta ujian pada kelas yang dipilih.
                    </td>
                  </tr>
                ) : (
                  filteredSiswaKartu.map((s, idx) => (
                    <tr key={s.Urut}>
                      <td className="px-4 py-3.5 text-center text-slate-500 tabular-nums">{idx + 1}</td>
                      <td className="px-4 py-3.5 font-mono text-xs font-semibold text-indigo-700 tabular-nums">
                        {s.XNomerUjian}
                      </td>
                      <td className="px-4 py-3.5 font-medium text-slate-900">{s.XNamaSiswa}</td>
                      <td className="px-4 py-3.5 text-slate-600">{s.XKodeKelas}</td>
                      <td className="px-4 py-3.5 text-xs text-slate-400">
                        <div className={idx % 2 === 0 ? 'text-left' : 'text-right'}>
                          {idx + 1}. ........................
                        </div>
                      </td>
                    </tr>
                  ))
                )}
              </tbody>
            </table>
          </div>

          <div className="pt-6 grid grid-cols-2 gap-8 text-center text-xs text-slate-600">
            <div>
              <div>Pengawas Ruang</div>
              <div className="h-14" />
              <div className="font-semibold text-slate-900 underline">
                {pengawasName.trim() || '( ................................ )'}
              </div>
              <div className="tabular-nums">NIP. {pengawasNip.trim() || '-'}</div>
            </div>
            <div>
              <div>{schoolCity}, ........................</div>
              <div>Kepala Sekolah</div>
              <div className="h-10" />
              <div className="font-semibold text-slate-900 underline">{principalName}</div>
              <div className="tabular-nums">NIP. {principalNip}</div>
            </div>
          </div>
        </div>
      </div>
    );
  }

  // BERITA ACARA
  if (tab === 'berita_acara') {
    const mapelName = activeUjian
      ? mapel.find((m) => m.XKodeMapel === activeUjian.XKodeMapel)?.XNamaMapel || activeUjian.XKodeMapel
      : '-';
    const selectedKelasObj = kelasInTingkat.find((k) => k.XKodeKelas === activeKelasFilter) || null;
    const selectedKelasLabel = selectedKelasObj
      ? selectedKelasObj.XNamaKelas || selectedKelasObj.XKodeKelas
      : activeKelasFilter || '-';
    const beritaPesertaCount = activeKelasFilter
      ? siswa.filter((s) => s.XKodeKelas === activeKelasFilter).length
      : 0;
    return (
      <div className="space-y-5">
        <div className="no-print flex flex-wrap items-center justify-between gap-3 pb-4 border-b border-slate-100">
          <div className="flex flex-wrap items-center gap-3">
            <div className="flex items-center gap-2">
              <label className="text-xs font-semibold text-slate-600">Tingkat Kelas</label>
              <select
                value={activeTingkatFilter}
                onChange={(e) => {
                  const nextLvl = e.target.value;
                  setFilterTingkat(nextLvl);
                  const nextClasses = kelas.filter((k) => getClassTingkat(k) === nextLvl);
                  setFilterKelasByTingkat(nextClasses[0]?.XKodeKelas || '');
                }}
                className={selectCls}
              >
                {tingkatOptions.length === 0 && (
                  <option value="" disabled>
                    Belum ada tingkat
                  </option>
                )}
                {tingkatOptions.map((lvl) => (
                  <option key={lvl} value={lvl}>
                    {lvl}
                  </option>
                ))}
              </select>
            </div>

            <div className="flex items-center gap-2">
              <label className="text-xs font-semibold text-slate-600">Kelas</label>
              <select
                value={activeKelasFilter}
                onChange={(e) => setFilterKelasByTingkat(e.target.value)}
                className={selectCls}
              >
                {kelasInTingkat.length === 0 && (
                  <option value="" disabled>
                    Belum ada kelas
                  </option>
                )}
                {kelasInTingkat.map((k) => (
                  <option key={k.Urut} value={k.XKodeKelas}>
                    {k.XNamaKelas || k.XKodeKelas}
                  </option>
                ))}
              </select>
            </div>

            <div className="flex items-center gap-2">
              <label className="text-xs font-semibold text-slate-600">Jadwal Ujian</label>
              <select
                value={selectedUjianUrut}
                onChange={(e) => setSelectedUjianUrut(Number(e.target.value))}
                className={selectCls}
              >
                {ujian.map((u) => (
                  <option key={u.Urut} value={u.Urut}>
                    {u.XKodeUjian} - {u.XKodeSoal} ({u.XTokenUjian})
                  </option>
                ))}
              </select>
            </div>
          </div>
          <div className="flex flex-wrap items-center gap-2">
            <button
              type="button"
              onClick={() => setShowPetugasSettings((v) => !v)}
              className="inline-flex items-center gap-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 text-sm font-semibold px-3.5 py-2 rounded-xl transition-colors whitespace-nowrap shrink-0 cursor-pointer"
            >
              <SlidersHorizontal className="w-4 h-4" />
              {showPetugasSettings ? 'Tutup Setingan Petugas' : 'Setingan Proktor & Pengawas'}
            </button>
            <button type="button" onClick={() => window.print()} className={primaryBtnCls}>
              <Printer className="w-4 h-4" /> Cetak Berita Acara
            </button>
          </div>
        </div>

        {showPetugasSettings && (
          <form
            onSubmit={handleSavePetugas}
            className="no-print bg-slate-50/80 border border-slate-200/80 rounded-2xl p-5 space-y-4"
          >
            <div className="flex flex-wrap items-center justify-between gap-2">
              <div>
                <h4 className="text-sm font-bold text-slate-900 font-display">
                  Setingan Mandiri Proktor &amp; Pengawas Ruang
                </h4>
                <p className="text-xs text-slate-500 mt-0.5">
                  Data di bawah disimpan mandiri untuk dokumen Berita Acara Ujian. Perubahan langsung tampil pada pratinjau.
                </p>
              </div>
              <button
                type="submit"
                disabled={savingPetugas}
                className="inline-flex items-center gap-1.5 bg-emerald-600 hover:bg-emerald-700 disabled:opacity-60 text-white text-xs font-semibold px-4 py-2 rounded-xl transition-colors whitespace-nowrap shrink-0 cursor-pointer"
              >
                <Save className="w-3.5 h-3.5" />
                {savingPetugas ? 'Menyimpan...' : 'Simpan Setingan'}
              </button>
            </div>

            <div className="grid md:grid-cols-3 gap-4">
              <div className="bg-white rounded-xl p-4 border border-slate-200/70 space-y-3">
                <div className="text-xs font-bold text-indigo-700 uppercase tracking-wide">Data Proktor</div>
                <div>
                  <label className="block text-xs font-medium text-slate-600 mb-1">Nama Proktor</label>
                  <input
                    type="text"
                    value={proktorName}
                    onChange={(e) => { setProktorName(e.target.value); setPetugasSavedMsg(''); }}
                    placeholder="Masukkan nama proktor"
                    className="w-full bg-slate-50 focus:bg-white border border-slate-200 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100 rounded-xl px-3 py-2 text-sm text-slate-800 outline-none transition-all"
                  />
                </div>
                <div>
                  <label className="block text-xs font-medium text-slate-600 mb-1">NIP Proktor</label>
                  <input
                    type="text"
                    value={proktorNip}
                    onChange={(e) => { setProktorNip(e.target.value); setPetugasSavedMsg(''); }}
                    placeholder="Masukkan NIP proktor (atau -)"
                    className="w-full bg-slate-50 focus:bg-white border border-slate-200 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100 rounded-xl px-3 py-2 text-sm text-slate-800 tabular-nums outline-none transition-all"
                  />
                </div>
              </div>

              <div className="bg-white rounded-xl p-4 border border-slate-200/70 space-y-3">
                <div className="text-xs font-bold text-indigo-700 uppercase tracking-wide">Data Pengawas Ruang</div>
                <div>
                  <label className="block text-xs font-medium text-slate-600 mb-1">Nama Pengawas Ruang</label>
                  <input
                    type="text"
                    value={pengawasName}
                    onChange={(e) => { setPengawasName(e.target.value); setPetugasSavedMsg(''); }}
                    placeholder="Masukkan nama pengawas ruang"
                    className="w-full bg-slate-50 focus:bg-white border border-slate-200 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100 rounded-xl px-3 py-2 text-sm text-slate-800 outline-none transition-all"
                  />
                </div>
                <div>
                  <label className="block text-xs font-medium text-slate-600 mb-1">NIP Pengawas Ruang</label>
                  <input
                    type="text"
                    value={pengawasNip}
                    onChange={(e) => { setPengawasNip(e.target.value); setPetugasSavedMsg(''); }}
                    placeholder="Masukkan NIP pengawas (atau -)"
                    className="w-full bg-slate-50 focus:bg-white border border-slate-200 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100 rounded-xl px-3 py-2 text-sm text-slate-800 tabular-nums outline-none transition-all"
                  />
                </div>
              </div>

              <div className="bg-slate-100/80 rounded-xl p-4 border border-slate-200/80 space-y-3">
                <div className="flex items-center justify-between gap-2">
                  <span className="text-xs font-bold text-slate-600 uppercase tracking-wide">Kepala Sekolah</span>
                  <span className="inline-flex items-center gap-1 text-[11px] font-semibold text-amber-700">
                    <Lock className="w-3 h-3" /> Terkunci
                  </span>
                </div>
                <div>
                  <label className="block text-xs font-medium text-slate-500 mb-1">Nama Kepala Sekolah</label>
                  <input
                    type="text"
                    value={principalName}
                    readOnly
                    disabled
                    className="w-full bg-white/70 border border-slate-200 rounded-xl px-3 py-2 text-sm text-slate-600 cursor-not-allowed"
                  />
                </div>
                <div>
                  <label className="block text-xs font-medium text-slate-500 mb-1">NIP Kepala Sekolah</label>
                  <input
                    type="text"
                    value={principalNip}
                    readOnly
                    disabled
                    className="w-full bg-white/70 border border-slate-200 rounded-xl px-3 py-2 text-sm text-slate-600 tabular-nums cursor-not-allowed"
                  />
                </div>
                <p className="text-[11px] text-slate-500 leading-snug">
                  Terkunci otomatis mengikuti data aplikasi saat ini (Cetak Rapor STS).
                </p>
              </div>
            </div>

            {petugasSavedMsg && (
              <div className="inline-flex items-center gap-1.5 text-xs font-semibold text-emerald-700">
                <CheckCircle2 className="w-4 h-4" /> {petugasSavedMsg}
              </div>
            )}
            {petugasError && (
              <div className="text-xs font-semibold text-rose-600">{petugasError}</div>
            )}
          </form>
        )}

        <div className="print-area max-w-4xl mx-auto space-y-6 py-2">
          <KopSekolahCbt kop={kop} logoLeft={logoLeft} logoRight={logoRight} />

          <div className="text-center">
            <h3 className="font-bold text-base text-slate-900 font-display uppercase">
              Berita Acara Pelaksanaan Ujian CBT
            </h3>
            <p className="text-xs text-slate-600 mt-1 tabular-nums">
              Tahun Pelajaran {displayAcademicYear}
            </p>
          </div>

          <p className="text-sm text-slate-700 leading-relaxed">
            Pada hari ini tanggal <strong className="text-slate-900">{activeUjian?.XTglUjian || '-'}</strong>
            {activeUjian?.XTglSelesai && activeUjian.XTglSelesai !== activeUjian.XTglUjian ? (
              <>
                {' '}s/d <strong className="text-slate-900">{activeUjian.XTglSelesai}</strong>
              </>
            ) : null}
            , bertempat di <strong className="text-slate-900">{schoolName}</strong> ({schoolCity}), telah diselenggarakan Ujian Berbasis
            Komputer (CBT) untuk mata pelajaran <strong className="text-slate-900">{mapelName}</strong> kelas{' '}
            <strong className="text-slate-900">{selectedKelasLabel}</strong> (Kode Soal:{' '}
            <span className="font-mono">{activeUjian?.XKodeSoal || '-'}</span>) pada pukul{' '}
            <strong className="text-slate-900 tabular-nums">
              {String(activeUjian?.XJamUjian || '-').slice(0, 5)}
              {activeUjian?.XBatasMasuk ? ` - ${String(activeUjian.XBatasMasuk).slice(0, 5)}` : ''}
            </strong>{' '}
            dengan alokasi waktu <strong className="text-slate-900 tabular-nums">{activeUjian?.XLamaUjian || '-'}</strong>.
          </p>

          <dl className="divide-y divide-slate-100 bg-slate-50/70 rounded-2xl px-5 py-2 text-sm">
            <div className="py-3 grid sm:grid-cols-3 gap-2">
              <dt className="text-slate-500 font-medium">Nama Sekolah</dt>
              <dd className="sm:col-span-2 text-slate-900 font-semibold">{schoolName}</dd>
            </div>
            <div className="py-3 grid sm:grid-cols-3 gap-2">
              <dt className="text-slate-500 font-medium">Alamat Sekolah</dt>
              <dd className="sm:col-span-2 text-slate-800">{schoolAddress || '-'}</dd>
            </div>
            <div className="py-3 grid sm:grid-cols-3 gap-2">
              <dt className="text-slate-500 font-medium">NPSN / NSS</dt>
              <dd className="sm:col-span-2 text-slate-800 tabular-nums">{npsnNssLabel}</dd>
            </div>
            <div className="py-3 grid sm:grid-cols-3 gap-2">
              <dt className="text-slate-500 font-medium">Token Ujian</dt>
              <dd className="sm:col-span-2 font-mono font-bold text-amber-800 tracking-widest">
                {activeUjian?.XTokenUjian || '-'}
              </dd>
            </div>
            <div className="py-3 grid sm:grid-cols-3 gap-2">
              <dt className="text-slate-500 font-medium">Sesi / Kelas</dt>
              <dd className="sm:col-span-2 text-slate-800 tabular-nums">
                Sesi {activeUjian?.XSesi || 1} &middot; {selectedKelasLabel}
              </dd>
            </div>
            <div className="py-3 grid sm:grid-cols-3 gap-2">
              <dt className="text-slate-500 font-medium">Peserta Terdaftar</dt>
              <dd className="sm:col-span-2 text-slate-800 tabular-nums">{beritaPesertaCount} peserta</dd>
            </div>
          </dl>

          <div>
            <label className="block text-xs font-semibold text-slate-600 mb-2">
              Catatan Selama Pelaksanaan Ujian
            </label>
            <textarea
              value={catatanBerita}
              onChange={(e) => setCatatanBerita(e.target.value)}
              rows={3}
              className="w-full bg-slate-50/70 focus:bg-white border border-slate-200 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100 rounded-xl p-3 text-sm text-slate-800 outline-none transition-all"
            />
          </div>

          <div className="pt-6 space-y-8 text-center text-xs text-slate-600">
            <div className="grid grid-cols-2 gap-8">
              <div>
                <div>Proktor</div>
                <div className="h-14" />
                <div className="font-semibold text-slate-900 underline">
                  {proktorName.trim() || '( ................................ )'}
                </div>
                <div className="tabular-nums">NIP. {proktorNip.trim() || '-'}</div>
              </div>
              <div>
                <div>Pengawas Ruang</div>
                <div className="h-14" />
                <div className="font-semibold text-slate-900 underline">
                  {pengawasName.trim() || '( ................................ )'}
                </div>
                <div className="tabular-nums">NIP. {pengawasNip.trim() || '-'}</div>
              </div>
            </div>

            <div className="flex justify-center">
              <div className="min-w-[220px]">
                <div>Mengetahui,</div>
                <div>Kepala Sekolah</div>
                <div className="h-14" />
                <div className="font-semibold text-slate-900 underline">{principalName}</div>
                <div className="tabular-nums">NIP. {principalNip}</div>
              </div>
            </div>
          </div>
        </div>
      </div>
    );
  }

  // HASIL PESERTA & KOREKSI ESAI
  if (tab === 'hasil_peserta') {
    const nilaiStats = filteredNilai.reduce(
      (acc, n) => {
        const total = Number(n.XTotalNilai) || 0;
        const kkm = Number(n.XKKM ?? 75);
        acc.total += 1;
        acc.sum += total;
        if (total >= kkm) acc.tuntas += 1;
        else acc.remedial += 1;
        return acc;
      },
      { total: 0, sum: 0, tuntas: 0, remedial: 0 }
    );
    const avgNilai = nilaiStats.total > 0 ? (nilaiStats.sum / nilaiStats.total).toFixed(1) : '0.0';
    const tuntasPct = nilaiStats.total > 0 ? Math.round((nilaiStats.tuntas / nilaiStats.total) * 100) : 0;
    const remedialPct = nilaiStats.total > 0 ? Math.max(0, 100 - tuntasPct) : 0;

    const visibleNilai = filteredNilai.filter((n) => {
      const tuntas = (Number(n.XTotalNilai) || 0) >= Number(n.XKKM ?? 75);
      if (nilaiStatusFilter === 'tuntas' && !tuntas) return false;
      if (nilaiStatusFilter === 'remedial' && tuntas) return false;
      const q = nilaiSearch.trim().toLowerCase();
      if (!q) return true;
      return (
        String(n.XNomerUjian || '').toLowerCase().includes(q) ||
        String(n.XNamaSiswa || '').toLowerCase().includes(q) ||
        String(n.XNamaMapel || n.XKodeMapel || '').toLowerCase().includes(q) ||
        String(n.XKodeSoal || '').toLowerCase().includes(q)
      );
    });

    return (
      <div className="space-y-4">
        {/* Hero Banner: Emerald – Teal – Indigo Animated Gradient */}
        <div className="no-print relative overflow-hidden rounded-3xl bg-gradient-to-br from-emerald-600 via-teal-600 to-indigo-600 cbt-animated-gradient text-white px-5 py-5 md:px-6 md:py-6 shadow-lg shadow-emerald-900/15 cbt-fade-up">
          <div aria-hidden="true" className="pointer-events-none absolute -top-16 -right-10 w-64 h-64 rounded-full bg-amber-300/25 blur-3xl cbt-float-orb" />
          <div aria-hidden="true" className="pointer-events-none absolute -bottom-20 left-1/4 w-56 h-56 rounded-full bg-cyan-300/25 blur-3xl cbt-float-orb-reverse" />
          <div aria-hidden="true" className="pointer-events-none absolute inset-y-0 left-0 w-1/3 bg-gradient-to-r from-transparent via-white/10 to-transparent -skew-x-12 cbt-shimmer-sweep" />

          <div className="relative flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <div className="flex items-start gap-3.5 min-w-0 max-w-2xl">
              <div className="w-11 h-11 rounded-2xl bg-white/18 border border-white/30 backdrop-blur-xs flex items-center justify-center shrink-0 mt-0.5 shadow-inner">
                <Award className="w-5 h-5 text-white" />
              </div>
              <div className="min-w-0 space-y-1">
                <div className="flex flex-wrap items-center gap-x-2 gap-y-0.5 text-xs font-semibold text-emerald-100">
                  <span>Rekap Ujian CBT</span>
                  <span aria-hidden="true" className="text-white/40">·</span>
                  <span className="font-mono tabular-nums text-white">{nilaiStats.total} hasil</span>
                  <span aria-hidden="true" className="text-white/40">·</span>
                  <span className="font-mono tabular-nums">{nilaiStats.tuntas} tuntas</span>
                  <span aria-hidden="true" className="text-white/40">·</span>
                  <span className="font-mono tabular-nums">{nilaiStats.remedial} remedial</span>
                  {activeKelasFilter && (
                    <>
                      <span aria-hidden="true" className="text-white/40">·</span>
                      <span>Kelas {activeKelasFilter}</span>
                    </>
                  )}
                </div>
                <h2 className="text-xl md:text-2xl font-extrabold tracking-tight text-white">
                  Hasil Peserta &amp; Daftar Nilai
                </h2>
                <p className="text-xs text-emerald-50/95 leading-relaxed">
                  Pantau nilai PG, esai, ketuntasan KKM, ekspor rekap CSV, cetak daftar nilai, dan periksa jawaban esai peserta.
                </p>
              </div>
            </div>

            <div className="flex flex-wrap items-center gap-2 shrink-0">
              {nilai.length > 0 && (
                <button
                  type="button"
                  onClick={openDeleteAllModal}
                  className="inline-flex items-center gap-1.5 px-3.5 py-2 text-xs font-bold text-white bg-rose-500/90 hover:bg-rose-600 border border-rose-300/40 rounded-xl shadow-sm transition-colors whitespace-nowrap shrink-0 cursor-pointer"
                >
                  <Trash2 className="w-3.5 h-3.5" /> Hapus Semua
                </button>
              )}
              <button
                type="button"
                onClick={exportNilaiCsv}
                className="inline-flex items-center gap-1.5 px-3.5 py-2 text-xs font-bold text-emerald-950 bg-gradient-to-r from-amber-300 to-emerald-200 hover:from-amber-200 hover:to-emerald-100 rounded-xl shadow-sm transition-colors whitespace-nowrap shrink-0 cursor-pointer"
              >
                <Download className="w-3.5 h-3.5" /> Export CSV
              </button>
              <button
                type="button"
                onClick={() => window.print()}
                className="inline-flex items-center gap-1.5 px-3.5 py-2 text-xs font-bold text-indigo-900 bg-white hover:bg-emerald-50 rounded-xl shadow-sm transition-colors whitespace-nowrap shrink-0 cursor-pointer"
              >
                <Printer className="w-3.5 h-3.5" /> Cetak
              </button>
            </div>
          </div>
        </div>

        {/* Print-only Heading */}
        <div className="hidden print:block pb-3 border-b border-slate-300">
          <h2 className="text-lg font-bold text-slate-900">Hasil Peserta &amp; Daftar Nilai CBT</h2>
          <p className="text-xs text-slate-600">
            Kelas {activeKelasFilter || '-'} · Total {nilaiStats.total} peserta · Rata-rata {avgNilai}
          </p>
        </div>

        {nilaiNotice && (
          <div
            className={`no-print cbt-fade-up flex items-center justify-between gap-3 px-4 py-3 rounded-2xl text-xs font-semibold shadow-xs ${
              nilaiNotice.type === 'ok'
                ? 'bg-gradient-to-r from-emerald-50 to-teal-50 text-emerald-900 border border-emerald-200'
                : 'bg-gradient-to-r from-rose-50 to-pink-50 text-rose-900 border border-rose-200'
            }`}
          >
            <span className="flex items-center gap-2">
              {nilaiNotice.type === 'ok' ? (
                <CheckCircle2 className="w-4 h-4 text-emerald-600 shrink-0" />
              ) : (
                <AlertTriangle className="w-4 h-4 text-rose-600 shrink-0" />
              )}
              <span>{nilaiNotice.text}</span>
            </span>
            <button
              type="button"
              onClick={() => setNilaiNotice(null)}
              className="p-1 rounded-lg hover:bg-black/5 transition-colors cursor-pointer"
              aria-label="Tutup pesan"
            >
              <X className="w-3.5 h-3.5" />
            </button>
          </div>
        )}

        {/* 4 Jewel KPI Cards */}
        <div className="no-print cbt-fade-up cbt-stagger-1 grid grid-cols-2 lg:grid-cols-4 gap-3.5">
          <div className="relative overflow-hidden rounded-2xl border border-indigo-200/80 bg-gradient-to-br from-indigo-50/90 via-white to-blue-50/50 shadow-xs hover:-translate-y-0.5 hover:shadow-md transition-all">
            <div className="h-1.5 w-full bg-gradient-to-r from-indigo-500 to-blue-600" />
            <div className="p-4 flex items-center gap-3.5">
              <div className="w-11 h-11 rounded-2xl bg-gradient-to-br from-indigo-500 to-blue-600 text-white flex items-center justify-center shadow-sm shadow-indigo-200 shrink-0">
                <Users className="w-5 h-5" />
              </div>
              <div className="min-w-0">
                <div className="text-2xl font-extrabold font-mono tabular-nums text-indigo-900 leading-none">
                  {nilaiStats.total}
                </div>
                <div className="text-xs font-semibold text-slate-600 mt-1">Total Hasil Ujian</div>
              </div>
            </div>
          </div>

          <div className="relative overflow-hidden rounded-2xl border border-emerald-200/80 bg-gradient-to-br from-emerald-50/90 via-white to-teal-50/50 shadow-xs hover:-translate-y-0.5 hover:shadow-md transition-all">
            <div className="h-1.5 w-full bg-gradient-to-r from-emerald-500 to-teal-500" />
            <div className="p-4 flex items-center gap-3.5">
              <div className="w-11 h-11 rounded-2xl bg-gradient-to-br from-emerald-500 to-teal-600 text-white flex items-center justify-center shadow-sm shadow-emerald-200 shrink-0">
                <Award className="w-5 h-5" />
              </div>
              <div className="min-w-0">
                <div className="text-2xl font-extrabold font-mono tabular-nums text-emerald-900 leading-none">
                  {avgNilai}
                </div>
                <div className="text-xs font-semibold text-slate-600 mt-1">Rata-rata Nilai</div>
              </div>
            </div>
          </div>

          <div className="relative overflow-hidden rounded-2xl border border-teal-200/80 bg-gradient-to-br from-teal-50/90 via-white to-cyan-50/50 shadow-xs hover:-translate-y-0.5 hover:shadow-md transition-all">
            <div className="h-1.5 w-full bg-gradient-to-r from-teal-500 to-cyan-500" />
            <div className="p-4 flex items-center gap-3.5">
              <div className="w-11 h-11 rounded-2xl bg-gradient-to-br from-teal-500 to-cyan-600 text-white flex items-center justify-center shadow-sm shadow-teal-200 shrink-0">
                <CheckCircle2 className="w-5 h-5" />
              </div>
              <div className="min-w-0">
                <div className="text-2xl font-extrabold font-mono tabular-nums text-teal-900 leading-none">
                  {nilaiStats.tuntas}
                </div>
                <div className="text-xs font-semibold text-slate-600 mt-1">
                  Tuntas ({tuntasPct}%)
                </div>
              </div>
            </div>
          </div>

          <div className="relative overflow-hidden rounded-2xl border border-rose-200/80 bg-gradient-to-br from-rose-50/90 via-white to-orange-50/50 shadow-xs hover:-translate-y-0.5 hover:shadow-md transition-all">
            <div className="h-1.5 w-full bg-gradient-to-r from-rose-500 to-orange-500" />
            <div className="p-4 flex items-center gap-3.5">
              <div className="w-11 h-11 rounded-2xl bg-gradient-to-br from-rose-500 to-orange-500 text-white flex items-center justify-center shadow-sm shadow-rose-200 shrink-0">
                <AlertTriangle className="w-5 h-5" />
              </div>
              <div className="min-w-0">
                <div className="text-2xl font-extrabold font-mono tabular-nums text-rose-900 leading-none">
                  {nilaiStats.remedial}
                </div>
                <div className="text-xs font-semibold text-slate-600 mt-1">
                  Remedial ({remedialPct}%)
                </div>
              </div>
            </div>
          </div>
        </div>

        {/* Filter & Ketuntasan Distribution Card */}
        <div className="no-print cbt-fade-up cbt-stagger-2 relative overflow-hidden bg-white border border-emerald-100/90 rounded-3xl shadow-sm">
          <div aria-hidden="true" className="h-1.5 w-full bg-gradient-to-r from-emerald-500 via-teal-500 to-indigo-500" />
          <div className="p-4 sm:p-5 space-y-3.5">
            <div className="flex flex-col xl:flex-row xl:items-center justify-between gap-3">
              <div className="flex flex-wrap items-center gap-2.5">
                <div className="flex items-center gap-2">
                  <label className="text-xs font-bold text-slate-700">Tingkat</label>
                  <select
                    value={activeTingkatFilter}
                    onChange={(e) => {
                      const nextLvl = e.target.value;
                      setFilterTingkat(nextLvl);
                      const nextClasses = kelas.filter((k) => getClassTingkat(k) === nextLvl);
                      setFilterKelasByTingkat(nextClasses[0]?.XKodeKelas || '');
                    }}
                    className="bg-emerald-50/40 focus:bg-white border border-emerald-200 focus:border-teal-500 focus:ring-2 focus:ring-teal-100 rounded-xl px-3 py-2 text-xs font-semibold text-slate-800 outline-none transition-all"
                  >
                    {tingkatOptions.length === 0 && (
                      <option value="" disabled>
                        Belum ada tingkat
                      </option>
                    )}
                    {tingkatOptions.map((lvl) => (
                      <option key={lvl} value={lvl}>
                        {lvl}
                      </option>
                    ))}
                  </select>
                </div>

                <div className="flex items-center gap-2">
                  <label className="text-xs font-bold text-slate-700">Kelas</label>
                  <select
                    value={activeKelasFilter}
                    onChange={(e) => setFilterKelasByTingkat(e.target.value)}
                    className="bg-emerald-50/40 focus:bg-white border border-emerald-200 focus:border-teal-500 focus:ring-2 focus:ring-teal-100 rounded-xl px-3 py-2 text-xs font-semibold text-slate-800 outline-none transition-all"
                  >
                    {kelasInTingkat.length === 0 && (
                      <option value="" disabled>
                        Belum ada kelas
                      </option>
                    )}
                    {kelasInTingkat.map((k) => (
                      <option key={k.Urut} value={k.XKodeKelas}>
                        {k.XNamaKelas || k.XKodeKelas}
                      </option>
                    ))}
                  </select>
                </div>

                <div className="inline-flex flex-wrap items-center p-1 rounded-xl bg-slate-100/90 border border-slate-200/80 gap-1">
                  {(
                    [
                      { key: 'ALL', label: 'Semua', active: 'from-emerald-600 to-indigo-600' },
                      { key: 'tuntas', label: 'Tuntas', active: 'from-emerald-500 to-teal-600' },
                      { key: 'remedial', label: 'Remedial', active: 'from-rose-500 to-orange-500' },
                    ] as const
                  ).map((opt) => {
                    const active = nilaiStatusFilter === opt.key;
                    return (
                      <button
                        key={opt.key}
                        type="button"
                        onClick={() => setNilaiStatusFilter(opt.key)}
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
                <Search className="w-4 h-4 text-emerald-600 absolute left-3 top-1/2 -translate-y-1/2" />
                <input
                  type="text"
                  value={nilaiSearch}
                  onChange={(e) => setNilaiSearch(e.target.value)}
                  placeholder="Cari nama, no. ujian, mapel..."
                  className="w-full pl-9 pr-3.5 py-2 text-xs font-medium border border-emerald-200 rounded-xl bg-emerald-50/25 focus:bg-white focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500"
                />
              </div>
            </div>

            {nilaiStats.total > 0 && (
              <div className="space-y-1.5 pt-1">
                <div className="h-2.5 w-full rounded-full bg-slate-100 overflow-hidden flex">
                  {tuntasPct > 0 && (
                    <div className="cbt-bar-grow h-full bg-gradient-to-r from-emerald-500 to-teal-500" style={{ width: `${tuntasPct}%` }} />
                  )}
                  {remedialPct > 0 && (
                    <div className="cbt-bar-grow h-full bg-gradient-to-r from-rose-500 to-orange-500" style={{ width: `${remedialPct}%` }} />
                  )}
                </div>
                <div className="flex flex-wrap items-center justify-between gap-2 text-[11px] font-medium text-slate-600">
                  <span className="inline-flex flex-wrap items-center gap-x-3 gap-y-1">
                    <span className="inline-flex items-center gap-1.5">
                      <span className="w-2.5 h-2.5 rounded-full bg-emerald-500" />
                      Tuntas <strong className="font-mono tabular-nums text-emerald-700">{nilaiStats.tuntas} ({tuntasPct}%)</strong>
                    </span>
                    <span className="inline-flex items-center gap-1.5">
                      <span className="w-2.5 h-2.5 rounded-full bg-rose-500" />
                      Remedial <strong className="font-mono tabular-nums text-rose-700">{nilaiStats.remedial} ({remedialPct}%)</strong>
                    </span>
                  </span>
                  <span className="font-mono tabular-nums text-slate-500">
                    Menampilkan <strong className="text-emerald-700">{visibleNilai.length}</strong> / {nilaiStats.total} hasil
                  </span>
                </div>
              </div>
            )}
          </div>
        </div>

        {/* Colorful Daftar Nilai Table Card */}
        <div className="cbt-fade-up cbt-stagger-3 relative overflow-hidden bg-white border border-emerald-100/90 rounded-3xl shadow-sm">
          <div aria-hidden="true" className="no-print h-1.5 w-full bg-gradient-to-r from-indigo-500 via-emerald-500 to-teal-500" />
          <div className="p-4 sm:p-5">
            <div className="overflow-x-auto border border-emerald-100 rounded-2xl bg-white">
              <table className="w-full text-sm text-left border-collapse">
                <thead>
                  <tr className="bg-gradient-to-r from-emerald-600 via-teal-600 to-indigo-600 text-white text-xs font-bold">
                    <th className="px-3.5 py-3 w-12 text-center whitespace-nowrap">No</th>
                    <th className="px-3.5 py-3 whitespace-nowrap">No. Ujian</th>
                    <th className="px-4 py-3 whitespace-nowrap">Nama Peserta</th>
                    <th className="px-3 py-3 whitespace-nowrap">Kelas</th>
                    <th className="px-3 py-3 whitespace-nowrap">Mata Pelajaran</th>
                    <th className="px-3 py-3 whitespace-nowrap">Kode Soal</th>
                    <th className="px-3 py-3 text-center whitespace-nowrap">B / S</th>
                    <th className="px-3 py-3 text-right whitespace-nowrap">PG</th>
                    <th className="px-3 py-3 text-right whitespace-nowrap">Esai</th>
                    <th className="px-3 py-3 text-right whitespace-nowrap">Total</th>
                    <th className="px-3 py-3 whitespace-nowrap">Status</th>
                    <th className="px-4 py-3 text-right no-print whitespace-nowrap">Aksi</th>
                  </tr>
                </thead>
                <tbody className="divide-y divide-slate-100 text-xs">
                  {visibleNilai.length === 0 ? (
                    <tr>
                      <td colSpan={12} className="px-4 py-12 text-center text-sm text-slate-500">
                        Belum ada nilai ujian tersimpan untuk filter ini. Nilai akan muncul setelah peserta menyelesaikan ujian.
                      </td>
                    </tr>
                  ) : (
                    visibleNilai.map((n, idx) => {
                      const totalVal = Number(n.XTotalNilai) || 0;
                      const kkmVal = Number(n.XKKM ?? 75);
                      const tuntas = totalVal >= kkmVal;
                      const scorePct = Math.min(100, Math.max(0, Math.round(totalVal)));
                      return (
                        <tr
                          key={n.Urut}
                          className={
                            tuntas
                              ? 'hover:bg-emerald-50/55 even:bg-emerald-50/15 transition-colors'
                              : 'bg-rose-50/25 hover:bg-rose-50/60 transition-colors'
                          }
                        >
                          <td className="px-3.5 py-3 text-center font-mono font-semibold text-slate-500 tabular-nums">
                            {idx + 1}
                          </td>
                          <td className="px-3.5 py-3 font-mono font-extrabold text-indigo-700 tabular-nums whitespace-nowrap">
                            {n.XNomerUjian}
                          </td>
                          <td className="px-4 py-3">
                            <div className="flex items-center gap-2">
                              <span className={`w-2 h-2 rounded-full shrink-0 ${tuntas ? 'bg-emerald-500' : 'bg-rose-500'}`} />
                              <span className="font-bold text-slate-900">{n.XNamaSiswa}</span>
                            </div>
                          </td>
                          <td className="px-3 py-3 text-slate-700 font-semibold whitespace-nowrap">{n.XKodeKelas}</td>
                          <td className="px-3 py-3 text-slate-800 font-medium">{n.XNamaMapel || n.XKodeMapel || '-'}</td>
                          <td className="px-3 py-3 whitespace-nowrap">
                            <span className="inline-flex items-center px-2 py-0.5 rounded-md bg-slate-100 border border-slate-200 font-mono text-[11px] font-semibold text-slate-700">
                              {n.XKodeSoal || '-'}
                            </span>
                          </td>
                          <td className="px-3 py-3 text-center tabular-nums whitespace-nowrap font-mono">
                            <span className="text-emerald-700 font-extrabold">{n.XBenar}</span>
                            <span className="text-slate-300 mx-1">/</span>
                            <span className="text-rose-600 font-extrabold">{n.XSalah}</span>
                          </td>
                          <td className="px-3 py-3 text-right font-mono text-slate-700 tabular-nums">{n.XNilai}</td>
                          <td className="px-3 py-3 text-right font-mono text-slate-600 tabular-nums">{n.XEsai}</td>
                          <td className="px-3 py-3 text-right whitespace-nowrap">
                            <div className="inline-flex flex-col items-end gap-0.5">
                              <span className={`font-mono text-sm font-extrabold tabular-nums ${tuntas ? 'text-emerald-700' : 'text-rose-600'}`}>
                                {n.XTotalNilai}
                              </span>
                              <span className="w-12 h-1.5 rounded-full bg-slate-200/80 overflow-hidden">
                                <span
                                  className={`block h-full rounded-full bg-gradient-to-r ${tuntas ? 'from-emerald-500 to-teal-500' : 'from-rose-500 to-orange-500'}`}
                                  style={{ width: `${scorePct}%` }}
                                />
                              </span>
                            </div>
                          </td>
                          <td className="px-3 py-3 whitespace-nowrap">
                            <span
                              className={`inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-[11px] font-bold border ${
                                tuntas
                                  ? 'bg-gradient-to-r from-emerald-50 to-teal-50 text-emerald-800 border-emerald-200'
                                  : 'bg-gradient-to-r from-rose-50 to-orange-50 text-rose-800 border-rose-200'
                              }`}
                            >
                              {tuntas ? (
                                <CheckCircle2 className="w-3 h-3 text-emerald-600" />
                              ) : (
                                <AlertTriangle className="w-3 h-3 text-rose-600" />
                              )}
                              {tuntas ? 'Tuntas' : 'Remedial'}
                            </span>
                          </td>
                          <td className="px-4 py-3 text-right no-print whitespace-nowrap">
                            <button
                              type="button"
                              onClick={() => openEssayGrading(n)}
                              className="inline-flex items-center gap-1.5 bg-gradient-to-r from-amber-500 to-orange-500 hover:from-amber-600 hover:to-orange-600 text-white font-bold px-3 py-1.5 rounded-lg text-[11px] shadow-xs transition-all cursor-pointer whitespace-nowrap"
                            >
                              <FileEdit className="w-3 h-3" /> Periksa Esai
                            </button>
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

        {/* Essay grading modal */}
        {gradingTarget && (
          <div className="fixed inset-0 bg-slate-950/50 backdrop-blur-xs flex items-center justify-center p-4 z-50 no-print">
            <div className="bg-white rounded-3xl border border-emerald-100 shadow-2xl max-w-2xl w-full max-h-[88vh] flex flex-col overflow-hidden">
              <div className="h-1.5 w-full bg-gradient-to-r from-amber-400 via-orange-500 to-rose-500 shrink-0" />
              <div className="px-6 py-4 border-b border-amber-100/80 bg-gradient-to-r from-amber-50/90 via-orange-50/60 to-white flex items-center justify-between shrink-0">
                <div className="flex items-center gap-3">
                  <div className="w-10 h-10 rounded-xl bg-gradient-to-br from-amber-500 to-orange-600 text-white flex items-center justify-center shadow-sm shrink-0">
                    <FileEdit className="w-5 h-5" />
                  </div>
                  <div>
                    <h3 className="font-extrabold text-base text-slate-900">Koreksi Jawaban Esai</h3>
                    <p className="text-xs text-slate-600 mt-0.5 font-mono">
                      {gradingTarget.XNamaSiswa} · {gradingTarget.XNomerUjian}
                    </p>
                  </div>
                </div>
                <button
                  type="button"
                  onClick={() => setGradingTarget(null)}
                  className="p-2 text-slate-500 hover:text-slate-800 hover:bg-white rounded-xl transition-colors cursor-pointer"
                >
                  <X className="w-4 h-4" />
                </button>
              </div>
              <div className="p-6 overflow-y-auto space-y-5 flex-1 divide-y divide-slate-100">
                {jawabanRows.filter((j) => j.XJenisSoal === 2).length === 0 ? (
                  <div className="text-slate-500 text-sm text-center py-8">Tidak ada soal esai pada sesi ujian ini.</div>
                ) : (
                  jawabanRows
                    .filter((j) => j.XJenisSoal === 2)
                    .map((j) => (
                      <div key={j.Urutan} className="pt-5 first:pt-0 space-y-2.5">
                        <div className="text-sm font-bold text-slate-900">
                          No. {j.Urut}: <MathText text={j.soal?.XTanya} />
                        </div>
                        <div className="bg-amber-50/40 border border-amber-100 p-3.5 rounded-xl text-sm text-slate-700 whitespace-pre-wrap">
                          {j.XJawabanEsai || <em className="text-slate-400">(Jawaban kosong)</em>}
                        </div>
                        <div className="flex flex-wrap items-center gap-3 pt-1">
                          <label className="text-xs font-bold text-slate-700">Nilai Esai (0–100)</label>
                          <input
                            type="number"
                            min={0}
                            max={100}
                            defaultValue={j.XNilaiEsai || 0}
                            id={`esai-score-${j.Urutan}`}
                            className="w-24 bg-white border border-amber-200 focus:border-emerald-500 focus:ring-2 focus:ring-emerald-100 rounded-xl px-3 py-1.5 text-sm font-mono font-bold tabular-nums outline-none"
                          />
                          <button
                            type="button"
                            onClick={() => {
                              const el = document.getElementById(`esai-score-${j.Urutan}`) as HTMLInputElement;
                              saveEssayScore(j.Urutan, Number(el?.value || 0));
                            }}
                            className="inline-flex items-center gap-1.5 bg-gradient-to-r from-emerald-500 to-teal-600 hover:from-emerald-600 hover:to-teal-700 text-white text-xs font-bold px-3.5 py-2 rounded-xl shadow-xs transition-all cursor-pointer"
                          >
                            <CheckCircle2 className="w-3.5 h-3.5" /> Simpan Nilai
                          </button>
                        </div>
                      </div>
                    ))
                )}
              </div>
            </div>
          </div>
        )}

        {/* Delete all nilai confirmation modal */}
        {deleteAllOpen && (
          <div className="fixed inset-0 bg-slate-950/50 backdrop-blur-xs flex items-center justify-center p-4 z-50 no-print">
            <div className="bg-white rounded-3xl border border-rose-100 shadow-2xl max-w-md w-full overflow-hidden">
              <div className="h-1.5 w-full bg-gradient-to-r from-rose-500 via-orange-500 to-amber-400" />
              <div className="px-6 py-4 border-b border-rose-100/80 bg-gradient-to-r from-rose-50/80 to-white flex items-start gap-3">
                <div className="w-10 h-10 rounded-xl bg-gradient-to-br from-rose-500 to-pink-600 text-white flex items-center justify-center shrink-0 shadow-sm">
                  <AlertTriangle className="w-5 h-5" />
                </div>
                <div className="flex-1 min-w-0">
                  <h3 className="font-extrabold text-base text-slate-900">Hapus Semua Hasil Nilai</h3>
                  <p className="text-xs text-slate-600 mt-0.5">
                    Tindakan ini akan menghapus data nilai secara permanen dan tidak dapat dibatalkan.
                  </p>
                </div>
                <button
                  type="button"
                  disabled={deletingAll}
                  onClick={() => setDeleteAllOpen(false)}
                  className="p-1.5 text-slate-400 hover:text-slate-700 hover:bg-white rounded-xl transition-colors cursor-pointer disabled:opacity-50"
                >
                  <X className="w-4 h-4" />
                </button>
              </div>
              <div className="p-6 space-y-3">
                <label
                  className={`flex items-start gap-3 p-3.5 rounded-2xl border transition-all ${
                    !activeKelasFilter || filteredNilai.length === 0
                      ? 'border-slate-100 bg-slate-50/70 opacity-60 cursor-not-allowed'
                      : deleteAllScope === 'class'
                      ? 'border-rose-400 bg-rose-50/70 ring-1 ring-rose-200 cursor-pointer'
                      : 'border-slate-200 hover:border-rose-200 cursor-pointer'
                  }`}
                >
                  <input
                    type="radio"
                    name="deleteNilaiScope"
                    value="class"
                    checked={deleteAllScope === 'class'}
                    disabled={!activeKelasFilter || filteredNilai.length === 0 || deletingAll}
                    onChange={() => setDeleteAllScope('class')}
                    className="mt-0.5 accent-rose-600"
                  />
                  <div className="text-xs">
                    <div className="font-bold text-slate-900">
                      Hanya kelas {activeKelasFilter || '-'}
                    </div>
                    <div className="text-slate-600 mt-0.5 font-mono tabular-nums">
                      Menghapus {filteredNilai.length} data nilai pada kelas yang sedang dipilih.
                    </div>
                  </div>
                </label>

                <label
                  className={`flex items-start gap-3 p-3.5 rounded-2xl border transition-all ${
                    deleteAllScope === 'all'
                      ? 'border-rose-400 bg-rose-50/70 ring-1 ring-rose-200 cursor-pointer'
                      : 'border-slate-200 hover:border-rose-200 cursor-pointer'
                  }`}
                >
                  <input
                    type="radio"
                    name="deleteNilaiScope"
                    value="all"
                    checked={deleteAllScope === 'all'}
                    disabled={deletingAll}
                    onChange={() => setDeleteAllScope('all')}
                    className="mt-0.5 accent-rose-600"
                  />
                  <div className="text-xs">
                    <div className="font-bold text-slate-900">Semua kelas</div>
                    <div className="text-slate-600 mt-0.5 font-mono tabular-nums">
                      Menghapus seluruh {nilai.length} data nilai ujian dari semua kelas.
                    </div>
                  </div>
                </label>
              </div>
              <div className="px-6 py-4 bg-slate-50/80 border-t border-slate-100 flex items-center justify-end gap-2">
                <button
                  type="button"
                  disabled={deletingAll}
                  onClick={() => setDeleteAllOpen(false)}
                  className="px-4 py-2 text-xs font-bold text-slate-700 bg-slate-200/70 hover:bg-slate-200 rounded-xl transition-colors cursor-pointer disabled:opacity-50"
                >
                  Batal
                </button>
                <button
                  type="button"
                  disabled={
                    deletingAll ||
                    (deleteAllScope === 'class' ? filteredNilai.length === 0 : nilai.length === 0)
                  }
                  onClick={handleConfirmDeleteAllNilai}
                  className="inline-flex items-center gap-1.5 px-4 py-2 bg-gradient-to-r from-rose-500 to-pink-600 hover:from-rose-600 hover:to-pink-700 disabled:opacity-60 text-white text-xs font-bold rounded-xl shadow-xs transition-all cursor-pointer"
                >
                  <Trash2 className="w-3.5 h-3.5" />
                  {deletingAll ? 'Menghapus...' : 'Hapus Semua'}
                </button>
              </div>
            </div>
          </div>
        )}
      </div>
    );
  }

  // ANALISA BUTIR SOAL
  const getAnalisaCategoryKey = (cat: string): 'mudah' | 'sedang' | 'sukar' => {
    const lower = String(cat || '').toLowerCase();
    if (lower.includes('mudah')) return 'mudah';
    if (lower.includes('sukar')) return 'sukar';
    return 'sedang';
  };
  const analisaSummary = analisaRows.reduce(
    (acc, r) => {
      acc.total += 1;
      acc.sumP += Number(r.tingkatKesukaran) || 0;
      const key = getAnalisaCategoryKey(r.kategoriOtomatis);
      acc[key] += 1;
      return acc;
    },
    { total: 0, mudah: 0, sedang: 0, sukar: 0, sumP: 0 }
  );
  const avgP = analisaSummary.total > 0 ? (analisaSummary.sumP / analisaSummary.total).toFixed(2) : '0.00';
  const mudahPct = analisaSummary.total > 0 ? Math.round((analisaSummary.mudah / analisaSummary.total) * 100) : 0;
  const sukarPct = analisaSummary.total > 0 ? Math.round((analisaSummary.sukar / analisaSummary.total) * 100) : 0;
  const sedangPct = analisaSummary.total > 0 ? Math.max(0, 100 - mudahPct - sukarPct) : 0;

  const filteredAnalisaRows = analisaRows.filter((r) => {
    const key = getAnalisaCategoryKey(r.kategoriOtomatis);
    if (analisaCatFilter !== 'ALL' && key !== analisaCatFilter) return false;
    const q = analisaSearch.trim().toLowerCase();
    if (!q) return true;
    return (
      String(r.XNomerSoal || '').toLowerCase().includes(q) ||
      String(r.XTanya || '').toLowerCase().includes(q) ||
      String(r.XKunciJawaban || '').toLowerCase().includes(q) ||
      String(r.kategoriOtomatis || '').toLowerCase().includes(q)
    );
  });

  return (
    <div className="space-y-4">
      {/* Hero Banner: Teal – Sky – Violet Animated Gradient */}
      <div className="no-print relative overflow-hidden rounded-3xl bg-gradient-to-br from-teal-600 via-sky-600 to-violet-600 cbt-animated-gradient text-white px-5 py-5 md:px-6 md:py-6 shadow-lg shadow-sky-900/15 cbt-fade-up">
        <div aria-hidden="true" className="pointer-events-none absolute -top-16 -right-10 w-64 h-64 rounded-full bg-amber-300/20 blur-3xl cbt-float-orb" />
        <div aria-hidden="true" className="pointer-events-none absolute -bottom-20 left-1/4 w-56 h-56 rounded-full bg-emerald-300/25 blur-3xl cbt-float-orb-reverse" />
        <div aria-hidden="true" className="pointer-events-none absolute inset-y-0 left-0 w-1/3 bg-gradient-to-r from-transparent via-white/10 to-transparent -skew-x-12 cbt-shimmer-sweep" />

        <div className="relative flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
          <div className="flex items-start gap-3.5 min-w-0 max-w-2xl">
            <div className="w-11 h-11 rounded-2xl bg-white/18 border border-white/30 backdrop-blur-xs flex items-center justify-center shrink-0 mt-0.5 shadow-inner">
              <BarChart3 className="w-5 h-5 text-white" />
            </div>
            <div className="min-w-0 space-y-1">
              <div className="flex flex-wrap items-center gap-x-2 gap-y-0.5 text-xs font-semibold text-cyan-100">
                <span>Evaluasi Ujian CBT</span>
                <span aria-hidden="true" className="text-white/40">·</span>
                <span className="font-mono tabular-nums text-white">{analisaSummary.total} butir soal</span>
                {activeAnalisaPaket && (
                  <>
                    <span aria-hidden="true" className="text-white/40">·</span>
                    <span className="font-mono text-white">{activeAnalisaPaket}</span>
                  </>
                )}
                {activeKelasFilter && (
                  <>
                    <span aria-hidden="true" className="text-white/40">·</span>
                    <span>Kelas {activeKelasFilter}</span>
                  </>
                )}
              </div>
              <h2 className="text-xl md:text-2xl font-extrabold tracking-tight text-white">
                Analisa Butir Soal
              </h2>
              <p className="text-xs text-sky-50/95 leading-relaxed">
                Evaluasi tingkat kesukaran (Indeks P) dan sebaran jawaban benar, salah, serta kosong tiap butir soal.
              </p>
            </div>
          </div>

          <div className="w-full lg:w-64 bg-slate-950/20 backdrop-blur-md border border-white/25 rounded-2xl p-3.5 space-y-2 shrink-0">
            <div className="flex items-baseline justify-between gap-2">
              <span className="text-xs font-semibold text-cyan-100">Rata-rata Indeks P</span>
              <span className="text-2xl font-extrabold font-mono tabular-nums text-white">{avgP}</span>
            </div>
            <div className="h-2 w-full rounded-full bg-white/20 overflow-hidden flex">
              {mudahPct > 0 && <div className="h-full bg-emerald-300" style={{ width: `${mudahPct}%` }} />}
              {sedangPct > 0 && <div className="h-full bg-sky-300" style={{ width: `${sedangPct}%` }} />}
              {sukarPct > 0 && <div className="h-full bg-rose-300" style={{ width: `${sukarPct}%` }} />}
            </div>
            <div className="flex items-center justify-between text-[11px] font-mono tabular-nums text-cyan-50/90">
              <span>Mudah {mudahPct}%</span>
              <span>Sedang {sedangPct}%</span>
              <span>Sukar {sukarPct}%</span>
            </div>
          </div>
        </div>
      </div>

      {/* 4 Jewel KPI Cards */}
      <div className="cbt-fade-up cbt-stagger-1 grid grid-cols-2 lg:grid-cols-4 gap-3.5">
        <div className="relative overflow-hidden rounded-2xl border border-indigo-200/80 bg-gradient-to-br from-indigo-50/90 via-white to-violet-50/50 shadow-xs hover:-translate-y-0.5 hover:shadow-md transition-all">
          <div className="h-1.5 w-full bg-gradient-to-r from-indigo-500 to-violet-600" />
          <div className="p-4 flex items-center gap-3.5">
            <div className="w-11 h-11 rounded-2xl bg-gradient-to-br from-indigo-500 to-violet-600 text-white flex items-center justify-center shadow-sm shadow-indigo-200 shrink-0">
              <BarChart3 className="w-5 h-5" />
            </div>
            <div className="min-w-0">
              <div className="text-2xl font-extrabold font-mono tabular-nums text-indigo-900 leading-none">
                {analisaSummary.total}
              </div>
              <div className="text-xs font-semibold text-slate-600 mt-1">Total Butir Soal</div>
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
                {analisaSummary.mudah}
              </div>
              <div className="text-xs font-semibold text-slate-600 mt-1">Kategori Mudah</div>
            </div>
          </div>
        </div>

        <div className="relative overflow-hidden rounded-2xl border border-sky-200/80 bg-gradient-to-br from-sky-50/90 via-white to-blue-50/50 shadow-xs hover:-translate-y-0.5 hover:shadow-md transition-all">
          <div className="h-1.5 w-full bg-gradient-to-r from-sky-500 to-blue-600" />
          <div className="p-4 flex items-center gap-3.5">
            <div className="w-11 h-11 rounded-2xl bg-gradient-to-br from-sky-500 to-blue-600 text-white flex items-center justify-center shadow-sm shadow-sky-200 shrink-0">
              <Target className="w-5 h-5" />
            </div>
            <div className="min-w-0">
              <div className="text-2xl font-extrabold font-mono tabular-nums text-sky-900 leading-none">
                {analisaSummary.sedang}
              </div>
              <div className="text-xs font-semibold text-slate-600 mt-1">Kategori Sedang</div>
            </div>
          </div>
        </div>

        <div className="relative overflow-hidden rounded-2xl border border-rose-200/80 bg-gradient-to-br from-rose-50/90 via-white to-orange-50/50 shadow-xs hover:-translate-y-0.5 hover:shadow-md transition-all">
          <div className="h-1.5 w-full bg-gradient-to-r from-rose-500 to-orange-500" />
          <div className="p-4 flex items-center gap-3.5">
            <div className="w-11 h-11 rounded-2xl bg-gradient-to-br from-rose-500 to-orange-500 text-white flex items-center justify-center shadow-sm shadow-rose-200 shrink-0">
              <TrendingUp className="w-5 h-5" />
            </div>
            <div className="min-w-0">
              <div className="text-2xl font-extrabold font-mono tabular-nums text-rose-900 leading-none">
                {analisaSummary.sukar}
              </div>
              <div className="text-xs font-semibold text-slate-600 mt-1">Kategori Sukar</div>
            </div>
          </div>
        </div>
      </div>

      {/* Filter & Difficulty Distribution Card */}
      <div className="cbt-fade-up cbt-stagger-2 relative overflow-hidden bg-white border border-sky-100/90 rounded-3xl shadow-sm">
        <div aria-hidden="true" className="h-1.5 w-full bg-gradient-to-r from-teal-500 via-sky-500 to-violet-500" />
        <div className="p-4 sm:p-5 space-y-3.5">
          <div className="flex flex-col xl:flex-row xl:items-center justify-between gap-3">
            <div className="flex flex-wrap items-center gap-2.5">
              <div className="flex items-center gap-2">
                <label className="text-xs font-bold text-slate-700">Tingkat</label>
                <select
                  value={activeTingkatFilter}
                  onChange={(e) => {
                    const nextLvl = e.target.value;
                    setFilterTingkat(nextLvl);
                    const nextClasses = kelas.filter((k) => getClassTingkat(k) === nextLvl);
                    setFilterKelasByTingkat(nextClasses[0]?.XKodeKelas || '');
                  }}
                  className="bg-sky-50/40 focus:bg-white border border-sky-200 focus:border-teal-500 focus:ring-2 focus:ring-teal-100 rounded-xl px-3 py-2 text-xs font-semibold text-slate-800 outline-none transition-all"
                >
                  {tingkatOptions.length === 0 && (
                    <option value="" disabled>
                      Belum ada tingkat
                    </option>
                  )}
                  {tingkatOptions.map((lvl) => (
                    <option key={lvl} value={lvl}>
                      {lvl}
                    </option>
                  ))}
                </select>
              </div>

              <div className="flex items-center gap-2">
                <label className="text-xs font-bold text-slate-700">Kelas</label>
                <select
                  value={activeKelasFilter}
                  onChange={(e) => setFilterKelasByTingkat(e.target.value)}
                  className="bg-sky-50/40 focus:bg-white border border-sky-200 focus:border-teal-500 focus:ring-2 focus:ring-teal-100 rounded-xl px-3 py-2 text-xs font-semibold text-slate-800 outline-none transition-all"
                >
                  {kelasInTingkat.length === 0 && (
                    <option value="" disabled>
                      Belum ada kelas
                    </option>
                  )}
                  {kelasInTingkat.map((k) => (
                    <option key={k.Urut} value={k.XKodeKelas}>
                      {k.XNamaKelas || k.XKodeKelas}
                    </option>
                  ))}
                </select>
              </div>

              <div className="flex items-center gap-2">
                <label className="text-xs font-bold text-slate-700">Paket Soal</label>
                <select
                  value={activeAnalisaPaket}
                  onChange={(e) => setSelectedPaket(e.target.value)}
                  className="bg-sky-50/40 focus:bg-white border border-sky-200 focus:border-teal-500 focus:ring-2 focus:ring-teal-100 rounded-xl px-3 py-2 text-xs font-semibold text-slate-800 outline-none transition-all max-w-[260px]"
                >
                  {analisaPaketOptions.length === 0 && (
                    <option value="">Belum ada paket soal untuk kelas ini</option>
                  )}
                  {analisaPaketOptions.map((p) => (
                    <option key={p.Urut} value={p.XKodeSoal}>
                      {p.XKodeSoal} - {p.XPaketSoal}
                    </option>
                  ))}
                </select>
              </div>
            </div>

            <div className="flex flex-wrap items-center gap-2.5">
              <div className="inline-flex flex-wrap items-center p-1 rounded-xl bg-slate-100/90 border border-slate-200/80 gap-1">
                {(
                  [
                    { key: 'ALL', label: 'Semua', active: 'from-teal-600 to-sky-600' },
                    { key: 'mudah', label: 'Mudah', active: 'from-emerald-500 to-teal-600' },
                    { key: 'sedang', label: 'Sedang', active: 'from-sky-500 to-blue-600' },
                    { key: 'sukar', label: 'Sukar', active: 'from-rose-500 to-orange-500' },
                  ] as const
                ).map((opt) => {
                  const active = analisaCatFilter === opt.key;
                  return (
                    <button
                      key={opt.key}
                      type="button"
                      onClick={() => setAnalisaCatFilter(opt.key)}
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

              <div className="relative w-full sm:w-56">
                <Search className="w-4 h-4 text-teal-500 absolute left-3 top-1/2 -translate-y-1/2" />
                <input
                  type="text"
                  value={analisaSearch}
                  onChange={(e) => setAnalisaSearch(e.target.value)}
                  placeholder="Cari soal atau kunci..."
                  className="w-full pl-9 pr-3 py-2 text-xs font-medium border border-sky-200 rounded-xl bg-sky-50/25 focus:bg-white focus:outline-none focus:ring-2 focus:ring-teal-500 focus:border-teal-500"
                />
              </div>
            </div>
          </div>

          {analisaSummary.total > 0 && (
            <div className="space-y-1.5 pt-1">
              <div className="h-2.5 w-full rounded-full bg-slate-100 overflow-hidden flex">
                {mudahPct > 0 && (
                  <div className="cbt-bar-grow h-full bg-gradient-to-r from-emerald-500 to-teal-500" style={{ width: `${mudahPct}%` }} />
                )}
                {sedangPct > 0 && (
                  <div className="cbt-bar-grow h-full bg-gradient-to-r from-sky-500 to-blue-500" style={{ width: `${sedangPct}%` }} />
                )}
                {sukarPct > 0 && (
                  <div className="cbt-bar-grow h-full bg-gradient-to-r from-rose-500 to-orange-500" style={{ width: `${sukarPct}%` }} />
                )}
              </div>
              <div className="flex flex-wrap items-center justify-between gap-2 text-[11px] font-medium text-slate-600">
                <span className="inline-flex flex-wrap items-center gap-x-3 gap-y-1">
                  <span className="inline-flex items-center gap-1.5">
                    <span className="w-2.5 h-2.5 rounded-full bg-emerald-500" />
                    Mudah <strong className="font-mono tabular-nums text-emerald-700">{analisaSummary.mudah} ({mudahPct}%)</strong>
                  </span>
                  <span className="inline-flex items-center gap-1.5">
                    <span className="w-2.5 h-2.5 rounded-full bg-sky-500" />
                    Sedang <strong className="font-mono tabular-nums text-sky-700">{analisaSummary.sedang} ({sedangPct}%)</strong>
                  </span>
                  <span className="inline-flex items-center gap-1.5">
                    <span className="w-2.5 h-2.5 rounded-full bg-rose-500" />
                    Sukar <strong className="font-mono tabular-nums text-rose-700">{analisaSummary.sukar} ({sukarPct}%)</strong>
                  </span>
                </span>
                <span className="font-mono tabular-nums text-slate-500">
                  Menampilkan <strong className="text-teal-700">{filteredAnalisaRows.length}</strong> / {analisaSummary.total} butir
                </span>
              </div>
            </div>
          )}
        </div>
      </div>

      {/* Colorful Table Card */}
      <div className="cbt-fade-up cbt-stagger-3 relative overflow-hidden bg-white border border-sky-100/90 rounded-3xl shadow-sm">
        <div aria-hidden="true" className="h-1.5 w-full bg-gradient-to-r from-violet-500 via-sky-500 to-teal-500" />
        <div className="p-4 sm:p-5">
          <div className="overflow-x-auto border border-sky-100 rounded-2xl bg-white">
            <table className="w-full text-sm text-left border-collapse">
              <thead>
                <tr className="bg-gradient-to-r from-teal-600 via-sky-600 to-indigo-600 text-white text-xs font-bold">
                  <th className="px-3.5 py-3 text-center w-14 whitespace-nowrap">No</th>
                  <th className="px-3 py-3 whitespace-nowrap">Jenis</th>
                  <th className="px-4 py-3 whitespace-nowrap">Ringkasan Soal</th>
                  <th className="px-3 py-3 text-center whitespace-nowrap">Kunci</th>
                  <th className="px-3 py-3 text-right whitespace-nowrap">Respon</th>
                  <th className="px-3 py-3 text-right whitespace-nowrap">Benar</th>
                  <th className="px-3 py-3 text-right whitespace-nowrap">Salah</th>
                  <th className="px-3 py-3 text-right whitespace-nowrap">Kosong</th>
                  <th className="px-3 py-3 text-right whitespace-nowrap">Indeks P</th>
                  <th className="px-4 py-3 whitespace-nowrap">Kategori</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-slate-100 text-xs">
                {filteredAnalisaRows.length === 0 ? (
                  <tr>
                    <td colSpan={10} className="px-4 py-12 text-center text-sm text-slate-500">
                      Belum ada data analisa yang sesuai untuk paket soal ini.
                    </td>
                  </tr>
                ) : (
                  filteredAnalisaRows.map((r) => {
                    const pct = Math.min(100, Math.max(0, Math.round((Number(r.tingkatKesukaran) || 0) * 100)));
                    const catKey = getAnalisaCategoryKey(r.kategoriOtomatis);
                    const rowCls =
                      catKey === 'mudah'
                        ? 'hover:bg-emerald-50/60 transition-colors even:bg-emerald-50/15'
                        : catKey === 'sukar'
                        ? 'hover:bg-rose-50/60 transition-colors even:bg-rose-50/15'
                        : 'hover:bg-sky-50/60 transition-colors even:bg-sky-50/15';
                    const barCls =
                      catKey === 'mudah'
                        ? 'from-emerald-500 to-teal-500'
                        : catKey === 'sukar'
                        ? 'from-rose-500 to-orange-500'
                        : 'from-sky-500 to-blue-600';
                    const badgeCls =
                      catKey === 'mudah'
                        ? 'bg-gradient-to-r from-emerald-50 to-teal-50 text-emerald-800 border-emerald-200'
                        : catKey === 'sukar'
                        ? 'bg-gradient-to-r from-rose-50 to-orange-50 text-rose-800 border-rose-200'
                        : 'bg-gradient-to-r from-sky-50 to-blue-50 text-sky-800 border-sky-200';
                    return (
                      <tr key={r.Urut} className={rowCls}>
                        <td className="px-3.5 py-3 text-center">
                          <span className="inline-flex items-center justify-center w-7 h-7 rounded-lg bg-indigo-50 text-indigo-800 font-mono font-extrabold tabular-nums border border-indigo-100">
                            {r.XNomerSoal}
                          </span>
                        </td>
                        <td className="px-3 py-3 whitespace-nowrap">
                          <span
                            className={`inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-bold border ${
                              r.XJenisSoal === 1
                                ? 'bg-indigo-50 text-indigo-700 border-indigo-200'
                                : 'bg-violet-50 text-violet-700 border-violet-200'
                            }`}
                          >
                            {r.XJenisSoal === 1 ? 'PG' : 'Esai'}
                          </span>
                        </td>
                        <td className="px-4 py-3 min-w-[260px] max-w-xl text-slate-900 font-medium align-top">
                          <div className="leading-relaxed whitespace-pre-wrap break-words overflow-x-auto">
                            <MathText text={r.XTanya} />
                          </div>
                        </td>
                        <td className="px-3 py-3 text-center whitespace-nowrap">
                          {r.XJenisSoal === 1 ? (
                            <span className="inline-flex items-center justify-center min-w-[26px] px-1.5 py-0.5 rounded-md bg-amber-100/80 border border-amber-200 font-mono text-[11px] font-extrabold text-amber-900">
                              {r.XKunciJawaban}
                            </span>
                          ) : (
                            <span className="text-slate-400">-</span>
                          )}
                        </td>
                        <td className="px-3 py-3 text-right font-mono font-semibold text-slate-700 tabular-nums">
                          {r.totalRespon}
                        </td>
                        <td className="px-3 py-3 text-right font-mono font-extrabold text-emerald-700 tabular-nums">
                          {r.benar}
                        </td>
                        <td className="px-3 py-3 text-right font-mono font-extrabold text-rose-600 tabular-nums">
                          {r.salah}
                        </td>
                        <td className="px-3 py-3 text-right font-mono text-slate-500 tabular-nums">
                          {r.kosong}
                        </td>
                        <td className="px-3 py-3 text-right whitespace-nowrap">
                          <div className="inline-flex items-center gap-2">
                            <span className="w-14 h-2 rounded-full bg-slate-200/80 overflow-hidden">
                              <span
                                className={`block h-full bg-gradient-to-r ${barCls} rounded-full`}
                                style={{ width: `${pct}%` }}
                              />
                            </span>
                            <span className="font-mono font-bold text-slate-800 tabular-nums w-9 text-right">
                              {r.tingkatKesukaran}
                            </span>
                          </div>
                        </td>
                        <td className="px-4 py-3 whitespace-nowrap">
                          <span className={`inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-[11px] font-bold border ${badgeCls}`}>
                            {r.kategoriOtomatis}
                          </span>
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
};
