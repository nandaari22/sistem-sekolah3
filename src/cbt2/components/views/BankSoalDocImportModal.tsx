import React, { useMemo, useState } from 'react';
import {
  AlertTriangle,
  CheckSquare,
  Download,
  FileText,
  Loader2,
  Square,
  Upload,
  X,
} from 'lucide-react';
import type { CbtBankSoal, JodohkanData } from '../../types/cbt2';
import { apiFetch } from '../../lib/api';
import { downloadCbt2FormatDoc } from '../../lib/docTemplateDownload';

export interface ParsedDocQuestion {
  jenis: 1 | 2 | 3 | 4 | 5;
  soal: string;
  opsi_a: string;
  opsi_b: string;
  opsi_c: string;
  opsi_d: string;
  opsi_e: string;
  jawaban: string;
  warnings?: string[];
}

interface PreviewDocResponse {
  format: string;
  items: ParsedDocQuestion[];
  warnings: string[];
}

interface BankSoalDocImportModalProps {
  bank: CbtBankSoal;
  onClose: () => void;
  onImported: (importedCount: number) => Promise<void>;
}

const JENIS_LABEL: Record<number, string> = {
  1: 'Pilihan Ganda',
  2: 'PG Kompleks',
  3: 'Menjodohkan',
  4: 'Isian Singkat',
  5: 'Uraian / Esai',
};

function readFileAsBase64(file: File): Promise<string> {
  return new Promise((resolve, reject) => {
    const reader = new FileReader();
    reader.onload = () => {
      const res = typeof reader.result === 'string' ? reader.result : '';
      const idx = res.indexOf(',');
      resolve(idx >= 0 ? res.slice(idx + 1) : res);
    };
    reader.onerror = () => reject(new Error('Gagal membaca file dari perangkat.'));
    reader.readAsDataURL(file);
  });
}

export const BankSoalDocImportModal: React.FC<BankSoalDocImportModalProps> = ({
  bank,
  onClose,
  onImported,
}) => {
  const [fileName, setFileName] = useState('');
  const [parsing, setParsing] = useState(false);
  const [importing, setImporting] = useState(false);
  const [error, setError] = useState('');
  const [preview, setPreview] = useState<PreviewDocResponse | null>(null);
  const [selectedIdx, setSelectedIdx] = useState<Record<number, boolean>>({});
  const [mode, setMode] = useState<'append' | 'replace'>('append');
  const [dragging, setDragging] = useState(false);

  const handleFile = async (file: File | undefined | null) => {
    if (!file) return;
    setError('');
    setPreview(null);
    setFileName(file.name);
    setParsing(true);
    try {
      const fileBase64 = await readFileAsBase64(file);
      const res = await apiFetch<PreviewDocResponse>('/api/cbt/bank-soal/preview-doc', {
        method: 'POST',
        body: JSON.stringify({ fileName: file.name, fileBase64 }),
      });
      setPreview(res);
      const initialSel: Record<number, boolean> = {};
      res.items.forEach((_, idx) => {
        initialSel[idx] = true;
      });
      setSelectedIdx(initialSel);
    } catch (err) {
      setError(err instanceof Error ? err.message : 'Gagal memproses dokumen.');
    } finally {
      setParsing(false);
    }
  };

  const selectedItems = useMemo(() => {
    if (!preview) return [];
    return preview.items.filter((_, idx) => selectedIdx[idx]);
  }, [preview, selectedIdx]);

  const summaryByType = useMemo(() => {
    const counts: Record<number, number> = { 1: 0, 2: 0, 3: 0, 4: 0, 5: 0 };
    selectedItems.forEach((item) => {
      counts[item.jenis] = (counts[item.jenis] || 0) + 1;
    });
    return counts;
  }, [selectedItems]);

  const handleSubmit = async () => {
    if (selectedItems.length === 0) return;
    setError('');
    setImporting(true);
    try {
      const res = await apiFetch<{ imported: number }>(`/api/cbt/bank-soal/${bank.id_bank}/import-doc`, {
        method: 'POST',
        body: JSON.stringify({ mode, items: selectedItems }),
      });
      await onImported(res.imported);
    } catch (err) {
      setError(err instanceof Error ? err.message : 'Gagal mengimpor soal ke bank soal.');
      setImporting(false);
    }
  };

  const allSelected = Boolean(preview && preview.items.length > 0 && selectedItems.length === preview.items.length);

  return (
    <div className="fixed inset-0 bg-slate-900/50 z-50 flex items-center justify-center p-4 overflow-y-auto">
      <div className="bg-white rounded-xl border border-slate-200 max-w-3xl w-full p-4 space-y-4 my-6 max-h-[92vh] flex flex-col">
        <div className="flex items-start justify-between gap-4 shrink-0">
          <div>
            <h3 className="font-display text-base font-bold text-slate-900">
              Impor Soal dari Dokumen
            </h3>
            <p className="text-xs text-slate-500 mt-0.5">
              Target Bank: <span className="font-semibold text-slate-700">{bank.bank_kode} · {bank.bank_nama}</span>
            </p>
          </div>
          <button
            type="button"
            onClick={onClose}
            className="p-1.5 text-slate-400 hover:text-slate-700 rounded-lg hover:bg-slate-100 cursor-pointer"
            aria-label="Tutup modal impor"
          >
            <X className="w-4 h-4" />
          </button>
        </div>

        {/* Format & Template info */}
        <div className="p-3.5 bg-slate-50 border border-slate-200 rounded-lg flex flex-wrap items-center justify-between gap-3 shrink-0">
          <div className="text-xs text-slate-600 space-y-0.5">
            <div className="font-semibold text-slate-800">Format Dokumen Didukung:</div>
            <div>Template Word <span className="font-mono text-[11px]">Format AKM (.docx)</span>, dokumen teks bernomor (<span className="font-mono text-[11px]">1. Soal / A. Opsi / Kunci: A</span>), <span className="font-mono text-[11px]">.rtf</span>, atau <span className="font-mono text-[11px]">.txt</span>.</div>
          </div>
          <div className="flex flex-wrap gap-2">
            <button
              type="button"
              onClick={async () => {
                setError('');
                try {
                  await downloadCbt2FormatDoc('akm');
                } catch (err) {
                  setError(err instanceof Error ? err.message : 'Gagal mengunduh Format AKM.');
                }
              }}
              className="px-2.5 py-1.5 text-[11px] font-medium bg-white border border-slate-300 rounded-md hover:bg-slate-100 text-slate-700 flex items-center gap-1 cursor-pointer"
            >
              <Download className="w-3 h-3" /> Format AKM (.docx)
            </button>
          </div>
        </div>

        {/* Upload Dropzone */}
        <label
          onDragOver={(e) => {
            e.preventDefault();
            setDragging(true);
          }}
          onDragLeave={() => setDragging(false)}
          onDrop={(e) => {
            e.preventDefault();
            setDragging(false);
            void handleFile(e.dataTransfer.files?.[0]);
          }}
          className={`border-2 border-dashed rounded-xl p-3.5 text-center transition-colors cursor-pointer shrink-0 ${
            dragging ? 'border-teal-500 bg-teal-50/70' : 'border-slate-300 hover:border-teal-500 hover:bg-slate-50/70'
          }`}
        >
          <input
            type="file"
            accept=".docx,.doc,.rtf,.html,.htm,.txt,.md"
            onChange={(e) => {
              void handleFile(e.target.files?.[0]);
              e.target.value = '';
            }}
            className="hidden"
          />
          <div className="flex flex-col items-center gap-1.5">
            {parsing ? (
              <>
                <Loader2 className="w-6 h-6 text-teal-700 animate-spin" />
                <span className="text-xs font-medium text-slate-700">Membaca dokumen {fileName}...</span>
              </>
            ) : (
              <>
                <Upload className="w-6 h-6 text-teal-700" />
                <div className="text-xs font-semibold text-slate-800">
                  {fileName ? `File dipilih: ${fileName} (klik untuk ganti)` : 'Pilih atau seret file dokumen (.docx, .rtf, .txt, .html) ke sini'}
                </div>
                <div className="text-[11px] text-slate-500">
                  Mendukung teks berformat, gambar soal, pilihan ganda, kompleks, menjodohkan, isian, dan uraian
                </div>
              </>
            )}
          </div>
        </label>

        {error && (
          <div className="px-3.5 py-2.5 bg-red-50 border border-red-200 text-red-700 text-xs rounded-lg flex items-start gap-2 shrink-0">
            <AlertTriangle className="w-4 h-4 shrink-0 mt-0.5" />
            <span>{error}</span>
          </div>
        )}

        {/* Preview Area */}
        {preview && (
          <div className="flex-1 min-h-0 flex flex-col space-y-3 overflow-hidden">
            <div className="flex flex-wrap items-center justify-between gap-2 bg-teal-50/70 border border-teal-200 rounded-lg px-3.5 py-2.5 shrink-0">
              <div className="flex flex-wrap items-center gap-2 text-xs text-teal-900">
                <FileText className="w-4 h-4 text-teal-700" />
                <span className="font-semibold">{preview.format}</span>
                <span>·</span>
                <span className="font-mono font-bold tabular-nums">{selectedItems.length}/{preview.items.length}</span>
                <span>soal dipilih</span>
                <span className="text-[11px] text-teal-700">
                  (PG:{summaryByType[1]}, Komp:{summaryByType[2]}, Jodoh:{summaryByType[3]}, Isian:{summaryByType[4]}, Esai:{summaryByType[5]})
                </span>
              </div>
              <button
                type="button"
                onClick={() => {
                  const next: Record<number, boolean> = {};
                  preview.items.forEach((_, i) => {
                    next[i] = !allSelected;
                  });
                  setSelectedIdx(next);
                }}
                className="text-xs font-semibold text-teal-800 hover:underline cursor-pointer"
              >
                {allSelected ? 'Batal Pilih Semua' : 'Pilih Semua'}
              </button>
            </div>

            {preview.warnings.length > 0 && (
              <div className="px-3.5 py-2 bg-amber-50 border border-amber-200 text-amber-900 text-[11px] rounded-lg space-y-0.5 shrink-0 max-h-20 overflow-y-auto">
                {preview.warnings.map((w, i) => (
                  <div key={i} className="flex items-center gap-1.5">
                    <AlertTriangle className="w-3.5 h-3.5 text-amber-600 shrink-0" />
                    <span>{w}</span>
                  </div>
                ))}
              </div>
            )}

            <div className="flex flex-wrap items-center gap-4 text-xs text-slate-700 shrink-0">
              <label className="flex items-center gap-1.5 cursor-pointer">
                <input
                  type="radio"
                  name="doc_import_mode"
                  checked={mode === 'append'}
                  onChange={() => setMode('append')}
                />
                <span>Tambahkan ke soal yang sudah ada</span>
              </label>
              <label className="flex items-center gap-1.5 cursor-pointer">
                <input
                  type="radio"
                  name="doc_import_mode"
                  checked={mode === 'replace'}
                  onChange={() => setMode('replace')}
                />
                <span className="text-red-700 font-medium">Ganti semua soal di bank ini</span>
              </label>
            </div>

            <div className="flex-1 min-h-0 overflow-y-auto space-y-2.5 pr-1">
              {preview.items.map((item, idx) => {
                const checked = Boolean(selectedIdx[idx]);
                let parsedKompleks: string[] = [];
                let parsedJodoh: JodohkanData | null = null;
                if (item.jenis === 2) {
                  try { parsedKompleks = JSON.parse(item.jawaban || '[]'); } catch { parsedKompleks = []; }
                } else if (item.jenis === 3) {
                  try { parsedJodoh = JSON.parse(item.jawaban || '{}') as JodohkanData; } catch { parsedJodoh = null; }
                }
                return (
                  <div
                    key={idx}
                    onClick={() => setSelectedIdx((prev) => ({ ...prev, [idx]: !prev[idx] }))}
                    className={`p-3 rounded-lg border text-xs space-y-2 cursor-pointer transition-colors ${
                      checked ? 'border-teal-300 bg-white' : 'border-slate-200 bg-slate-50 opacity-60'
                    }`}
                  >
                    <div className="flex items-center justify-between gap-2">
                      <div className="flex items-center gap-2 font-semibold text-slate-800">
                        {checked ? (
                          <CheckSquare className="w-4 h-4 text-teal-700 shrink-0" />
                        ) : (
                          <Square className="w-4 h-4 text-slate-400 shrink-0" />
                        )}
                        <span className="font-mono">#{idx + 1}</span>
                        <span>·</span>
                        <span className="text-teal-700">{JENIS_LABEL[item.jenis]}</span>
                      </div>
                      {item.warnings && item.warnings.length > 0 && (
                        <span className="text-[11px] text-amber-700 font-medium">
                          {item.warnings[0]}
                        </span>
                      )}
                    </div>

                    <div
                      className="text-slate-800 leading-relaxed [&_img]:max-h-24 [&_img]:rounded [&_img]:my-1"
                      dangerouslySetInnerHTML={{ __html: item.soal }}
                    />

                    {(item.jenis === 1 || item.jenis === 2) && (
                      <div className="grid grid-cols-1 sm:grid-cols-2 gap-1 pt-1">
                        {(['A', 'B', 'C', 'D', 'E'] as const).map((opt) => {
                          const val = item[`opsi_${opt.toLowerCase()}` as keyof ParsedDocQuestion] as string;
                          if (!val) return null;
                          const isKey =
                            item.jenis === 1
                              ? item.jawaban.toUpperCase() === opt
                              : parsedKompleks.map((x) => x.toUpperCase()).includes(opt);
                          return (
                            <div
                              key={opt}
                              className={`px-2 py-1 rounded border text-[11px] flex items-start gap-1 ${
                                isKey ? 'border-teal-400 bg-teal-50 text-teal-900 font-semibold' : 'border-slate-200 text-slate-700'
                              }`}
                            >
                              <span className="font-mono font-bold shrink-0">{opt}.</span>
                              {val.includes('<') ? (
                                <span
                                  className="[&_p]:inline [&_img]:max-h-14 [&_img]:rounded"
                                  dangerouslySetInnerHTML={{ __html: val }}
                                />
                              ) : (
                                <span>{val}</span>
                              )}
                            </div>
                          );
                        })}
                      </div>
                    )}

                    {item.jenis === 3 && parsedJodoh && (
                      <div className="bg-slate-50 border border-slate-200 rounded p-2 space-y-1 text-[11px] text-slate-700">
                        {parsedJodoh.kiri.map((kiriLabel, kIdx) => {
                          const targets = (parsedJodoh?.jawaban?.[String(kIdx)] || [])
                            .map((rIdx) => parsedJodoh?.kanan?.[Number(rIdx)])
                            .filter(Boolean);
                          return (
                            <div key={kIdx}>
                              <span className="font-medium text-slate-900">{kiriLabel}</span>
                              <span className="mx-1.5 text-slate-400">→</span>
                              <span className="text-teal-800 font-semibold">{targets.join(', ') || '-'}</span>
                            </div>
                          );
                        })}
                      </div>
                    )}

                    {(item.jenis === 4 || item.jenis === 5) && (
                      <div className="text-[11px] font-mono bg-slate-50 px-2.5 py-1 rounded text-slate-700">
                        Kunci: {item.jawaban || '-'}
                      </div>
                    )}
                  </div>
                );
              })}
            </div>
          </div>
        )}

        <div className="flex justify-end gap-2 pt-3 border-t border-slate-200 shrink-0">
          <button
            type="button"
            onClick={onClose}
            className="px-4 py-2 text-xs border border-slate-200 rounded-lg hover:bg-slate-50 cursor-pointer"
          >
            Batal
          </button>
          <button
            type="button"
            disabled={importing || parsing || selectedItems.length === 0}
            onClick={handleSubmit}
            className="px-4 py-2 text-xs font-semibold bg-teal-700 hover:bg-teal-800 disabled:opacity-50 text-white rounded-lg flex items-center gap-1.5 cursor-pointer"
          >
            {importing ? <Loader2 className="w-3.5 h-3.5 animate-spin" /> : <Upload className="w-3.5 h-3.5" />}
            Impor {selectedItems.length} Soal
          </button>
        </div>
      </div>
    </div>
  );
};
