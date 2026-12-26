import React, { useEffect, useRef, useState } from 'react';
import {
  Plus,
  Trash2,
  Edit3,
  FolderOpen,
  FileAudio,
  Upload,
  ArrowLeft,
  X,
  Download,
  FileSpreadsheet,
  FileText,
  BookOpen,
  ChevronDown,
  ChevronUp,
  CheckCircle2,
  AlertCircle,
  ImagePlus,
  Loader2,
  ExternalLink,
  Cloud,
  Sigma,
  Check,
  SlidersHorizontal,
  Search,
  Layers,
  ListChecks,
  PenLine,
  RotateCcw,
  Image as ImageIcon,
  Film,
  Copy,
  LayoutGrid,
  List,
  RefreshCw,
} from 'lucide-react';
import * as XLSX from 'xlsx';
import { Document, HeadingLevel, Packer, Paragraph, TextRun } from 'docx';
import { apiFetch } from './api.ts';
import { MathEquationModal, MathText, hasMathFormula } from './MathText.tsx';
import { parseDocumentSoalFile, parseExcelSoalFile } from './soalImportParser.ts';
import type { CbtKelas, CbtMapel, CbtPaketSoal, CbtSoal, CbtTugas, CbtUploadFile } from './types.ts';
import { ConfirmDeleteModal } from '../ConfirmDeleteModal.tsx';
import { api } from '../../api';
import type { MediaLibraryItem } from '../../types';
import { resolveMediaAssetUrl } from '../../utils/loginDefaults';

const CBT1_DRIVE_FOLDER_ID = '1pva09Oxkjqdni4xorx6DF5vox6Hv3XIf';

function isPreviewableImageUrl(raw?: string): boolean {
  const s = String(raw || '').trim();
  return /^(data:image\/|blob:|https?:\/\/|\/)/i.test(s);
}

function readFileAsDataUrl(file: File): Promise<string> {
  return new Promise((resolve, reject) => {
    const reader = new FileReader();
    reader.onload = () => resolve(String(reader.result || ''));
    reader.onerror = () => reject(new Error('Gagal membaca berkas dari perangkat.'));
    reader.readAsDataURL(file);
  });
}

async function uploadImageToMainDrive(
  file: File,
  labelPrefix: string
): Promise<{ url: string; driveUrl: string; filename: string }> {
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
      category: 'cbt',
    }),
  });
  const payload = await res.json().catch(() => ({}));
  if (!res.ok || !payload?.ok || !payload?.item?.url) {
    throw new Error(payload?.error || `Gagal mengunggah gambar ke Google Drive (${res.status}).`);
  }

  // Register file metadata in CBT supporting file list (non-blocking)
  void apiFetch('/api/files', {
    method: 'POST',
    body: JSON.stringify({
      XNamaFile: payload.item.filename || safeName,
      XFolder: 'pictures',
    }),
  }).catch(() => {});

  return {
    url: String(payload.item.url),
    driveUrl: String(payload.item.driveUrl || ''),
    filename: String(payload.item.filename || safeName),
  };
}

async function archiveImportFileToMainDrive(
  file: File,
  kodeSoal: string
): Promise<{ ok: boolean; driveUrl?: string; error?: string }> {
  if (file.size > 10 * 1024 * 1024) {
    return { ok: false, error: 'Ukuran file melebihi batas arsip Drive 10 MB.' };
  }
  try {
    const dataUrl = await readFileAsDataUrl(file);
    const today = new Date().toISOString().slice(0, 10);
    const res = await fetch('/api/discipline/evidence-upload', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        filename: file.name,
        mimeType: file.type || 'application/octet-stream',
        size: file.size,
        base64Data: dataUrl,
        date: today,
        className: 'BankSoal',
        studentName: kodeSoal || 'CBT',
      }),
    });
    const payload = await res.json().catch(() => ({}));
    if (!res.ok || !payload?.ok) {
      return { ok: false, error: payload?.error || 'Konfigurasi Google Drive belum tersedia.' };
    }
    const driveUrl = String(payload?.attachment?.driveUrl || '');
    const storedName = String(payload?.attachment?.name || file.name);
    void apiFetch('/api/files', {
      method: 'POST',
      body: JSON.stringify({
        XNamaFile: storedName,
        XFolder: 'dokumen',
      }),
    }).catch(() => {});
    return { ok: true, driveUrl };
  } catch (err: any) {
    return { ok: false, error: err?.message || 'Koneksi ke Google Drive gagal.' };
  }
}

interface ImageInputProps {
  label: string;
  value: string;
  onChange: (nextVal: string) => void;
  filePrefix: string;
  compact?: boolean;
  onUploaded?: () => void;
}

const CbtImageInput: React.FC<ImageInputProps> = ({
  label,
  value,
  onChange,
  filePrefix,
  compact = false,
  onUploaded,
}) => {
  const [uploading, setUploading] = useState(false);
  const [uploadErr, setUploadErr] = useState('');
  const [imgBroken, setImgBroken] = useState(false);
  const [lastDriveUrl, setLastDriveUrl] = useState('');
  const [confirmClear, setConfirmClear] = useState(false);
  const [galleryOpen, setGalleryOpen] = useState(false);
  const [galleryItems, setGalleryItems] = useState<MediaLibraryItem[]>([]);
  const [galleryFolderId, setGalleryFolderId] = useState(CBT1_DRIVE_FOLDER_ID);
  const [galleryLoading, setGalleryLoading] = useState(false);
  const [galleryUploading, setGalleryUploading] = useState(false);
  const [galleryError, setGalleryError] = useState('');
  const [galleryNotice, setGalleryNotice] = useState('');

  useEffect(() => {
    setImgBroken(false);
  }, [value]);

  const loadGallery = async () => {
    setGalleryLoading(true);
    setGalleryError('');
    setGalleryNotice('');
    try {
      const res = await api.getMediaLibrary();
      if (res.driveFolderId) setGalleryFolderId(res.driveFolderId);
      if (res.message) setGalleryNotice(res.message);
      setGalleryItems(Array.isArray(res.items) ? res.items : []);
    } catch (err: any) {
      setGalleryError(err?.message || 'Gagal memuat galeri Google Drive.');
    } finally {
      setGalleryLoading(false);
    }
  };

  const handleOpenGallery = () => {
    setGalleryOpen(true);
    void loadGallery();
  };

  const handleGalleryUpload = async (e: React.ChangeEvent<HTMLInputElement>) => {
    const file = e.target.files?.[0];
    e.target.value = '';
    if (!file) return;
    setGalleryUploading(true);
    setGalleryError('');
    try {
      const uploaded = await uploadImageToMainDrive(file, filePrefix);
      onChange(uploaded.url);
      setLastDriveUrl(uploaded.driveUrl);
      onUploaded?.();
      await loadGallery();
      setGalleryOpen(false);
    } catch (err: any) {
      setGalleryError(err?.message || 'Gagal mengunggah gambar ke Google Drive.');
    } finally {
      setGalleryUploading(false);
    }
  };

  const handleFileChange = async (e: React.ChangeEvent<HTMLInputElement>) => {
    const file = e.target.files?.[0];
    e.target.value = '';
    if (!file) return;
    setUploading(true);
    setUploadErr('');
    try {
      const uploaded = await uploadImageToMainDrive(file, filePrefix);
      onChange(uploaded.url);
      setLastDriveUrl(uploaded.driveUrl);
      onUploaded?.();
    } catch (err: any) {
      setUploadErr(err?.message || 'Gagal mengunggah gambar ke Google Drive.');
    } finally {
      setUploading(false);
    }
  };

  const resolvedPreview = value ? resolveMediaAssetUrl(value) : '';
  const driveIdMatch =
    value.match(/\/api\/media-library\/drive\/([A-Za-z0-9_-]+)/i)?.[1] ||
    (value.includes('media_drive_file')
      ? value.match(/[?&]id=([A-Za-z0-9_-]+)/i)?.[1] || ''
      : '');
  const isDrivePath = Boolean(driveIdMatch);
  const driveLink =
    lastDriveUrl ||
    (driveIdMatch ? `https://drive.google.com/file/d/${encodeURIComponent(driveIdMatch)}/view` : '');

  return (
    <div className={compact ? 'space-y-2' : 'space-y-2 bg-slate-50/80 border border-slate-200/80 rounded-xl p-3.5'}>
      <div className="flex flex-wrap items-center justify-between gap-2">
        <span className={compact ? 'text-[11px] font-medium text-slate-600' : 'text-xs font-semibold text-slate-700'}>
          {label}
        </span>
        <div className="flex flex-wrap items-center gap-1.5">
          <button
            type="button"
            onClick={handleOpenGallery}
            className="inline-flex items-center gap-1.5 text-[11px] font-semibold px-2.5 py-1.5 rounded-lg border bg-white hover:bg-indigo-50 border-indigo-200 text-indigo-700 transition-colors whitespace-nowrap shrink-0 cursor-pointer"
          >
            <FolderOpen className="w-3.5 h-3.5" />
            <span>{compact ? 'Galeri' : 'Galeri Drive'}</span>
          </button>
          <label
            className={`inline-flex items-center gap-1.5 text-[11px] font-semibold px-2.5 py-1.5 rounded-lg border transition-colors whitespace-nowrap shrink-0 ${
              uploading
                ? 'bg-indigo-50 border-indigo-200 text-indigo-500 pointer-events-none'
                : 'bg-indigo-50 hover:bg-indigo-100 border-indigo-200 text-indigo-700 cursor-pointer'
            }`}
          >
            {uploading ? <Loader2 className="w-3.5 h-3.5 animate-spin" /> : <ImagePlus className="w-3.5 h-3.5" />}
            <span>{uploading ? 'Mengunggah...' : 'Upload ke Drive'}</span>
            <input
              type="file"
              accept="image/png,image/jpeg,image/webp,image/gif"
              disabled={uploading}
              onChange={handleFileChange}
              className="hidden"
            />
          </label>
          {value && (
            <button
              type="button"
              onClick={() => setConfirmClear(true)}
              className="p-1.5 text-slate-400 hover:text-rose-600 hover:bg-rose-50 rounded-lg transition-colors cursor-pointer"
              title="Hapus gambar"
              aria-label="Hapus gambar"
            >
              <X className="w-3.5 h-3.5" />
            </button>
          )}
        </div>
      </div>

      {confirmClear && (
        <div className="flex flex-wrap items-center justify-between gap-2 px-3 py-2 rounded-xl bg-rose-50 border border-rose-200 text-xs">
          <span className="font-medium text-rose-800">
            Hapus {label.toLowerCase()} ini dari butir soal?
          </span>
          <div className="flex items-center gap-1.5">
            <button
              type="button"
              onClick={() => setConfirmClear(false)}
              className="px-2.5 py-1 text-[11px] font-semibold text-slate-700 bg-white border border-slate-200 hover:bg-slate-100 rounded-lg cursor-pointer"
            >
              Batal
            </button>
            <button
              type="button"
              onClick={() => {
                onChange('');
                setLastDriveUrl('');
                setUploadErr('');
                setConfirmClear(false);
              }}
              className="px-2.5 py-1 text-[11px] font-semibold text-white bg-rose-600 hover:bg-rose-700 rounded-lg cursor-pointer"
            >
              Ya, Hapus
            </button>
          </div>
        </div>
      )}

      <input
        type="text"
        value={value}
        onChange={(e) => {
          onChange(e.target.value);
          setLastDriveUrl('');
        }}
        placeholder="URL gambar / upload otomatis ke Google Drive..."
        className={`${inputCls} ${compact ? 'py-1.5 text-xs' : 'py-2 text-xs'} bg-white`}
      />

      {uploadErr && (
        <div className="text-[11px] font-medium text-rose-700 bg-rose-50 border border-rose-200 rounded-lg px-2.5 py-1.5 flex items-start gap-1.5">
          <AlertCircle className="w-3.5 h-3.5 shrink-0 mt-0.5" />
          <span>{uploadErr}</span>
        </div>
      )}

      {value && (
        <div className="flex flex-wrap items-center gap-3 pt-1">
          {isPreviewableImageUrl(resolvedPreview) && !imgBroken ? (
            <img
              src={resolvedPreview}
              alt={label}
              referrerPolicy="no-referrer"
              onError={() => setImgBroken(true)}
              className={`${compact ? 'h-16 max-w-[160px]' : 'h-28 max-w-[260px]'} rounded-lg border border-slate-200 bg-white object-contain`}
            />
          ) : (
            <span className="text-[11px] font-mono text-slate-500 bg-white border border-slate-200 px-2.5 py-1 rounded-lg truncate max-w-full">
              {value}
            </span>
          )}
          {isDrivePath && (
            <div className="flex flex-col gap-1 text-[11px]">
              <span className="inline-flex items-center gap-1 font-medium text-emerald-700">
                <Cloud className="w-3.5 h-3.5 shrink-0" />
                Tersimpan di Google Drive
              </span>
              {driveLink && (
                <a
                  href={driveLink}
                  target="_blank"
                  rel="noopener noreferrer"
                  className="inline-flex items-center gap-1 text-indigo-600 hover:underline font-medium"
                >
                  Buka di Drive <ExternalLink className="w-3 h-3" />
                </a>
              )}
            </div>
          )}
        </div>
      )}

      {galleryOpen && (
        <div
          className="fixed inset-0 z-[80] bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4"
          onClick={(e) => {
            if (e.target === e.currentTarget) setGalleryOpen(false);
          }}
        >
          <div className="bg-white rounded-2xl shadow-2xl border border-slate-200 w-full max-w-3xl max-h-[85vh] flex flex-col overflow-hidden">
            <div className="px-5 py-3.5 bg-gradient-to-r from-indigo-600 via-blue-600 to-teal-600 text-white flex items-center justify-between gap-3 shrink-0">
              <div className="min-w-0">
                <h3 className="text-sm font-bold truncate">
                  Galeri Folder Tersimpan (Google Drive)
                </h3>
                <p className="text-[11px] text-white/85 truncate font-mono">
                  Folder ID: {galleryFolderId} · {label}
                </p>
              </div>
              <button
                type="button"
                onClick={() => setGalleryOpen(false)}
                className="p-1.5 rounded-lg bg-white/15 hover:bg-white/25 text-white cursor-pointer shrink-0"
                aria-label="Tutup galeri"
              >
                <X className="w-4 h-4" />
              </button>
            </div>

            <div className="px-5 py-3 bg-slate-50 border-b border-slate-200 flex flex-wrap items-center justify-between gap-2 shrink-0">
              <div className="flex flex-wrap items-center gap-2">
                <a
                  href={`https://drive.google.com/drive/folders/${encodeURIComponent(galleryFolderId)}`}
                  target="_blank"
                  rel="noopener noreferrer"
                  className="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold bg-white hover:bg-indigo-50 text-indigo-700 border border-indigo-200 rounded-lg transition-colors"
                >
                  <ExternalLink className="w-3.5 h-3.5" />
                  Buka Drive
                </a>
                <button
                  type="button"
                  onClick={() => void loadGallery()}
                  disabled={galleryLoading}
                  className="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold bg-white hover:bg-slate-100 text-slate-700 border border-slate-200 rounded-lg cursor-pointer disabled:opacity-60"
                >
                  <RefreshCw className={`w-3.5 h-3.5 ${galleryLoading ? 'animate-spin' : ''}`} />
                  Muat Ulang
                </button>
              </div>
              <label
                className={`inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold rounded-lg text-white transition-colors ${
                  galleryUploading
                    ? 'bg-indigo-400 pointer-events-none'
                    : 'bg-indigo-600 hover:bg-indigo-700 cursor-pointer'
                }`}
              >
                {galleryUploading ? (
                  <Loader2 className="w-3.5 h-3.5 animate-spin" />
                ) : (
                  <Upload className="w-3.5 h-3.5" />
                )}
                <span>{galleryUploading ? 'Mengunggah...' : 'Upload Gambar Baru'}</span>
                <input
                  type="file"
                  accept="image/png,image/jpeg,image/webp,image/gif"
                  disabled={galleryUploading}
                  onChange={handleGalleryUpload}
                  className="hidden"
                />
              </label>
            </div>

            <div className="p-5 overflow-y-auto flex-1 space-y-3">
              {galleryNotice && (
                <div className="px-3.5 py-2.5 rounded-xl bg-amber-50 border border-amber-200 text-xs text-amber-800">
                  {galleryNotice}
                </div>
              )}
              {galleryError && (
                <div className="px-3.5 py-2.5 rounded-xl bg-rose-50 border border-rose-200 text-xs text-rose-700 font-medium">
                  {galleryError}
                </div>
              )}
              {galleryLoading ? (
                <div className="py-12 text-center text-xs text-slate-500 flex flex-col items-center gap-2">
                  <Loader2 className="w-6 h-6 animate-spin text-indigo-600" />
                  <span>Memuat gambar dari Google Drive...</span>
                </div>
              ) : galleryItems.length === 0 ? (
                <div className="py-12 text-center text-xs text-slate-500 bg-slate-50 border border-dashed border-slate-300 rounded-xl">
                  Belum ada gambar tersimpan di folder Google Drive ini.
                </div>
              ) : (
                <div className="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-3">
                  {galleryItems.map((item) => {
                    const isSelected =
                      resolvedPreview === resolveMediaAssetUrl(item.url);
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
                            src={resolveMediaAssetUrl(item.url)}
                            alt={item.filename}
                            loading="lazy"
                            referrerPolicy="no-referrer"
                            className="w-full h-full object-contain"
                          />
                        </div>
                        <div className="text-[11px] font-medium text-slate-700 truncate" title={item.filename}>
                          {item.filename}
                        </div>
                        <button
                          type="button"
                          onClick={() => {
                            onChange(item.url);
                            setLastDriveUrl(item.driveUrl || '');
                            setUploadErr('');
                            setGalleryOpen(false);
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
    </div>
  );
};

interface Props {
  tab: 'daftar_soal' | 'upl_filesoal';
  kelas: CbtKelas[];
  mapel: CbtMapel[];
  paketsoal: CbtPaketSoal[];
  tugas: CbtTugas[];
  files: CbtUploadFile[];
  onRefresh: () => void;
}

const inputCls =
  'w-full bg-slate-50/70 focus:bg-white border border-slate-200 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100 rounded-xl px-3 py-2 text-sm text-slate-800 placeholder:text-slate-400 outline-none transition-all';

const labelCls = 'block text-xs font-medium text-slate-600 mb-1.5';

const primaryBtnCls =
  'inline-flex items-center justify-center gap-1.5 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold px-4 py-2 rounded-xl transition-colors whitespace-nowrap shrink-0 cursor-pointer';

export const AdminBankSoal: React.FC<Props> = ({ tab, kelas, mapel, paketsoal, tugas, files, onRefresh }) => {
  const [selectedKode, setSelectedKode] = useState<string>('');
  const [soalList, setSoalList] = useState<CbtSoal[]>([]);
  const [importingSoal, setImportingSoal] = useState(false);
  const [importingDoc, setImportingDoc] = useState(false);
  const [showImportGuide, setShowImportGuide] = useState(false);
  const [guideTab, setGuideTab] = useState<'dokumen' | 'excel'>('dokumen');
  const [importNotice, setImportNotice] = useState<{ tone: 'success' | 'warning'; text: string } | null>(null);
  const [paketSearch, setPaketSearch] = useState('');
  const [paketFilterStatus, setPaketFilterStatus] = useState<'all' | 'active' | 'inactive'>('all');
  const [paketFilterMapel, setPaketFilterMapel] = useState('ALL');
  const [showCreatePaket, setShowCreatePaket] = useState(true);
  const [soalSearch, setSoalSearch] = useState('');
  const [soalFilterJenis, setSoalFilterJenis] = useState<'all' | '1' | '2'>('all');
  const createKodeInputRef = useRef<HTMLInputElement | null>(null);
  const [deleteConfirm, setDeleteConfirm] = useState<{
    title: string;
    itemName: string;
    message: string;
    warningText?: string;
    onConfirm: () => Promise<void>;
  } | null>(null);
  const [deletingAction, setDeletingAction] = useState(false);

  // New Paket form
  const [newPaket, setNewPaket] = useState({
    XKodeSoal: '',
    XPaketSoal: '',
    XKodeMapel: mapel[0]?.XKodeMapel || '',
    XKodeKelas: kelas[0]?.XKodeKelas || '',
    XLevel: kelas[0]?.XKodeLevel || 'Kelas X',
    XKodeJurusan: 'ALL',
    XJumPilihan: 4,
    XPersenPil: 70,
    XPersenEsai: 30,
    XAcakSoal: 'Y',
    XBatasPilGanda: '',
    XBatasEsai: '',
    XTampilPilGanda: '',
    XTampilEsai: '',
  });
  const [paketTingkat, setPaketTingkat] = useState('');
  const [selectedPaketKelas, setSelectedPaketKelas] = useState<string[]>([]);
  const [paketKelasPickerOpen, setPaketKelasPickerOpen] = useState(false);
  const [paketKelasError, setPaketKelasError] = useState('');
  const paketKelasPickerRef = useRef<HTMLDivElement | null>(null);
  const [editingPaketLimits, setEditingPaketLimits] = useState<{
    Urut: number;
    XKodeSoal: string;
    XPaketSoal: string;
    XStatusSoal: 'Y' | 'N';
    XBatasPilGanda: string;
    XBatasEsai: string;
    XTampilPilGanda: string;
    XTampilEsai: string;
  } | null>(null);
  const [paketLimitsError, setPaketLimitsError] = useState('');
  const [savingPaketLimits, setSavingPaketLimits] = useState(false);
  const [soalFormError, setSoalFormError] = useState('');

  useEffect(() => {
    if (!paketKelasPickerOpen) return;
    const handleOutside = (e: MouseEvent) => {
      if (paketKelasPickerRef.current && !paketKelasPickerRef.current.contains(e.target as Node)) {
        setPaketKelasPickerOpen(false);
      }
    };
    document.addEventListener('mousedown', handleOutside);
    return () => document.removeEventListener('mousedown', handleOutside);
  }, [paketKelasPickerOpen]);

  const getClassTingkat = (k: Pick<CbtKelas, 'XKodeLevel' | 'XKodeKelas' | 'XNamaKelas'>) => {
    const raw = String(k.XKodeLevel || '').trim();
    if (raw && raw.toUpperCase() !== 'ALL') return raw;
    const name = String(k.XNamaKelas || k.XKodeKelas || '').trim();
    const match = name.match(/^(Kelas\s*)?(\d+|VII|VIII|IX|X|XI|XII)\b/i);
    if (match) return match[2].toUpperCase();
    return name || 'Umum';
  };

  const paketTingkatList = Array.from(new Set(kelas.map(getClassTingkat))).sort((a, b) =>
    a.localeCompare(b, 'id', { numeric: true })
  );
  const activePaketTingkat = paketTingkatList.includes(paketTingkat)
    ? paketTingkat
    : paketTingkatList[0] || '';
  const paketKelasOptions = kelas.filter((k) => getClassTingkat(k) === activePaketTingkat);
  const validSelectedPaketKelas = selectedPaketKelas.filter((code) =>
    paketKelasOptions.some((k) => k.XKodeKelas === code)
  );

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

  // New/Edit Soal form
  const [editingSoal, setEditingSoal] = useState<Partial<CbtSoal> | null>(null);
  const [mathTarget, setMathTarget] = useState<{
    field: 'XTanya' | 'XJawab1' | 'XJawab2' | 'XJawab3' | 'XJawab4' | 'XJawab5';
    label: string;
  } | null>(null);
  const questionRef = React.useRef<HTMLTextAreaElement>(null);
  const optionRefs = React.useRef<Record<number, HTMLInputElement | null>>({});

  const insertFormulaIntoTarget = (wrappedLatex: string) => {
    if (!mathTarget) return;
    const field = mathTarget.field;
    const el =
      field === 'XTanya'
        ? questionRef.current
        : optionRefs.current[Number(field.replace('XJawab', ''))];

    setEditingSoal((prev) => {
      if (!prev) return prev;
      const currentVal = String((prev as any)[field] || '');
      const start = el && typeof el.selectionStart === 'number' ? el.selectionStart : currentVal.length;
      const end = el && typeof el.selectionEnd === 'number' ? el.selectionEnd : currentVal.length;
      const nextVal = currentVal.slice(0, start) + wrappedLatex + currentVal.slice(end);
      window.requestAnimationFrame(() => {
        if (el) {
          el.focus();
          const pos = start + wrappedLatex.length;
          el.setSelectionRange(pos, pos);
        }
      });
      return { ...prev, [field]: nextVal };
    });
  };

  // New Tugas form
  const [newTugas, setNewTugas] = useState({
    XLevel: 'Kelas X',
    XNIK: '',
    XKodeMapel: mapel[0]?.XKodeMapel || '',
    XKodeKelas: kelas[0]?.XKodeKelas || '',
    XKodeJurusan: 'UMUM',
    XSemester: 1,
    XSetId: '2026/2027',
    XNilaiTugas: 80,
  });

  // New file record & File Pendukung Soal UI state
  const [newFile, setNewFile] = useState({ XNamaFile: '', XFolder: 'pictures' });
  const [fileSearch, setFileSearch] = useState('');
  const [fileFilterFolder, setFileFilterFolder] = useState<'all' | 'pictures' | 'audio' | 'video'>('all');
  const [fileViewMode, setFileViewMode] = useState<'grid' | 'table'>('grid');
  const [showFileForm, setShowFileForm] = useState(false);
  const [editingFileUrut, setEditingFileUrut] = useState<number | null>(null);
  const [editingFileOldName, setEditingFileOldName] = useState('');
  const [fileSaving, setFileSaving] = useState(false);
  const [fileUploading, setFileUploading] = useState(false);
  const [fileFormError, setFileFormError] = useState('');
  const [fileNotice, setFileNotice] = useState<{ tone: 'success' | 'error'; text: string } | null>(null);
  const [copiedFileUrut, setCopiedFileUrut] = useState<number | null>(null);
  const [brokenFileThumbs, setBrokenFileThumbs] = useState<Record<number, boolean>>({});
  const fileNameInputRef = useRef<HTMLInputElement | null>(null);
  const fileUploadInputRef = useRef<HTMLInputElement | null>(null);

  useEffect(() => {
    if (mapel.length > 0 && !newPaket.XKodeMapel) {
      setNewPaket((prev) => ({ ...prev, XKodeMapel: mapel[0].XKodeMapel }));
    }
    if (kelas.length > 0 && (!newPaket.XKodeKelas || newPaket.XKodeKelas === 'ALL')) {
      setNewPaket((prev) => ({
        ...prev,
        XKodeKelas: kelas[0].XKodeKelas,
        XLevel: kelas[0].XKodeLevel || prev.XLevel,
      }));
    }
    if (mapel.length > 0 && !newTugas.XKodeMapel) {
      setNewTugas((prev) => ({ ...prev, XKodeMapel: mapel[0].XKodeMapel }));
    }
    if (kelas.length > 0 && !newTugas.XKodeKelas) {
      setNewTugas((prev) => ({ ...prev, XKodeKelas: kelas[0].XKodeKelas }));
    }
  }, [mapel, kelas, newPaket.XKodeMapel, newPaket.XKodeKelas, newTugas.XKodeMapel, newTugas.XKodeKelas]);

  useEffect(() => {
    if (selectedKode) {
      setImportNotice(null);
      apiFetch<CbtSoal[]>(`/api/soal?kodeSoal=${encodeURIComponent(selectedKode)}`)
        .then((rows) => {
          setSoalList(rows);
          if (rows.length === 0) setShowImportGuide(true);
        })
        .catch(() => setSoalList([]));
    }
  }, [selectedKode]);

  const parseLimitInput = (raw: string): number | null => {
    const t = String(raw || '').trim();
    if (!t) return null;
    const n = Number(t);
    if (!Number.isFinite(n) || n < 0) return null;
    return Math.floor(n);
  };

  const openEditPaketLimits = (p: CbtPaketSoal) => {
    setPaketLimitsError('');
    setEditingPaketLimits({
      Urut: p.Urut,
      XKodeSoal: p.XKodeSoal,
      XPaketSoal: p.XPaketSoal || '',
      XStatusSoal: p.XStatusSoal === 'N' ? 'N' : 'Y',
      XBatasPilGanda: p.XBatasPilGanda != null ? String(p.XBatasPilGanda) : '',
      XBatasEsai: p.XBatasEsai != null ? String(p.XBatasEsai) : '',
      XTampilPilGanda: p.XTampilPilGanda != null ? String(p.XTampilPilGanda) : '',
      XTampilEsai: p.XTampilEsai != null ? String(p.XTampilEsai) : '',
    });
  };

  const handleSavePaketLimits = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!editingPaketLimits) return;
    setPaketLimitsError('');
    setSavingPaketLimits(true);
    try {
      await apiFetch(`/api/paketsoal/${editingPaketLimits.Urut}`, {
        method: 'PUT',
        body: JSON.stringify({
          XPaketSoal: editingPaketLimits.XPaketSoal,
          XStatusSoal: editingPaketLimits.XStatusSoal,
          XBatasPilGanda: parseLimitInput(editingPaketLimits.XBatasPilGanda),
          XBatasEsai: parseLimitInput(editingPaketLimits.XBatasEsai),
          XTampilPilGanda: parseLimitInput(editingPaketLimits.XTampilPilGanda),
          XTampilEsai: parseLimitInput(editingPaketLimits.XTampilEsai),
        }),
      });
      setEditingPaketLimits(null);
      onRefresh();
    } catch (err: any) {
      setPaketLimitsError(err?.message || 'Gagal menyimpan pengaturan batas soal.');
    } finally {
      setSavingPaketLimits(false);
    }
  };

  const handleAddPaket = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!newPaket.XKodeSoal.trim()) return;
    if (!activePaketTingkat) {
      setPaketKelasError('Belum ada tingkat kelas yang tersedia.');
      return;
    }
    if (validSelectedPaketKelas.length === 0) {
      setPaketKelasError(`Pilih minimal satu kelas pada tingkat ${activePaketTingkat}.`);
      setPaketKelasPickerOpen(true);
      return;
    }
    setPaketKelasError('');
    setPaketKelasPickerOpen(false);
    await apiFetch('/api/paketsoal', {
      method: 'POST',
      body: JSON.stringify({
        ...newPaket,
        XLevel: activePaketTingkat,
        XKodeKelas: validSelectedPaketKelas.join(', '),
        XBatasPilGanda: parseLimitInput(newPaket.XBatasPilGanda),
        XBatasEsai: parseLimitInput(newPaket.XBatasEsai),
        XTampilPilGanda: parseLimitInput(newPaket.XTampilPilGanda),
        XTampilEsai: parseLimitInput(newPaket.XTampilEsai),
      }),
    });
    setNewPaket({
      ...newPaket,
      XKodeSoal: '',
      XPaketSoal: '',
      XBatasPilGanda: '',
      XBatasEsai: '',
      XTampilPilGanda: '',
      XTampilEsai: '',
    });
    setSelectedPaketKelas([]);
    onRefresh();
  };

  const handleDeletePaket = async (urut: number) => {
    await apiFetch(`/api/paketsoal/${urut}`, { method: 'DELETE' });
    if (paketsoal.find((p) => p.Urut === urut)?.XKodeSoal === selectedKode) {
      setSelectedKode('');
      setSoalList([]);
    }
    onRefresh();
  };

  const handleSaveSoal = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!editingSoal || !selectedKode) return;
    setSoalFormError('');
    try {
      if (editingSoal.Urut) {
        await apiFetch(`/api/soal/${editingSoal.Urut}`, {
          method: 'PUT',
          body: JSON.stringify(editingSoal),
        });
      } else {
        const paket = paketsoal.find((p) => p.XKodeSoal === selectedKode);
        await apiFetch('/api/soal', {
          method: 'POST',
          body: JSON.stringify({
            ...editingSoal,
            XKodeSoal: selectedKode,
            XKodeMapel: paket?.XKodeMapel || '',
            XKodeKelas: paket?.XKodeKelas || kelas[0]?.XKodeKelas || '',
            XLevel: paket?.XLevel || kelas[0]?.XKodeLevel || 'Kelas X',
          }),
        });
      }
      setEditingSoal(null);
      const updated = await apiFetch<CbtSoal[]>(`/api/soal?kodeSoal=${encodeURIComponent(selectedKode)}`);
      setSoalList(updated);
      onRefresh();
    } catch (err: any) {
      setSoalFormError(err?.message || 'Gagal menyimpan butir soal.');
    }
  };

  const handleDeleteSoal = async (urut: number) => {
    await apiFetch(`/api/soal/${urut}`, { method: 'DELETE' });
    const updated = await apiFetch<CbtSoal[]>(`/api/soal?kodeSoal=${encodeURIComponent(selectedKode)}`);
    setSoalList(updated);
    onRefresh();
  };

  const handleDownloadSoalTemplate = () => {
    const sampleRows = [
      {
        'No Soal': 1,
        'Jenis Soal': 'PG',
        Pertanyaan: 'Ibukota Provinsi Jawa Timur adalah...',
        'Opsi A': 'Malang',
        'Opsi B': 'Surabaya',
        'Opsi C': 'Kediri',
        'Opsi D': 'Tulungagung',
        'Opsi E': 'Blitar',
        'Kunci Jawaban': 'B',
        'Pengacakan Soal': 'A',
        'Acak Opsi': 'Y',
        'Gambar Soal': '',
        'Gambar A': '',
        'Gambar B': '',
        'Gambar C': '',
        'Gambar D': '',
        'Gambar E': '',
        'Audio Soal': '',
        'Video Soal': '',
      },
      {
        'No Soal': 2,
        'Jenis Soal': 'ESAI',
        Pertanyaan: 'Jelaskan secara singkat manfaat menjaga kebersihan lingkungan sekolah!',
        'Opsi A': '',
        'Opsi B': '',
        'Opsi C': '',
        'Opsi D': '',
        'Opsi E': '',
        'Kunci Jawaban': '',
        'Pengacakan Soal': 'T',
        'Acak Opsi': 'T',
        'Gambar Soal': '',
        'Gambar A': '',
        'Gambar B': '',
        'Gambar C': '',
        'Gambar D': '',
        'Gambar E': '',
        'Audio Soal': '',
        'Video Soal': '',
      },
    ];

    const guideRows = [
      { Kolom: 'No Soal', Sifat: 'Opsional', 'Aturan Pengisian': 'Isi angka urut (1, 2, 3...) atau kosongkan agar bernomor otomatis.', Contoh: '1' },
      { Kolom: 'Jenis Soal', Sifat: 'Wajib', 'Aturan Pengisian': 'Isi PG atau 1 untuk Pilihan Ganda; ESAI atau 2 untuk Soal Esai/Uraian.', Contoh: 'PG / ESAI' },
      { Kolom: 'Pertanyaan', Sifat: 'Wajib', 'Aturan Pengisian': 'Isi teks pertanyaan soal secara lengkap (baris kosong akan dilewati).', Contoh: 'Hasil dari 12 x 5 adalah...' },
      { Kolom: 'Opsi A - Opsi E', Sifat: 'Wajib untuk PG', 'Aturan Pengisian': 'Isi pilihan jawaban untuk soal PG. Opsi E boleh kosong jika memakai 4 opsi (A-D). Kosongkan semua untuk Esai.', Contoh: 'Surabaya' },
      { Kolom: 'Kunci Jawaban', Sifat: 'Wajib untuk PG', 'Aturan Pengisian': 'Isi huruf A/B/C/D/E atau angka 1/2/3/4/5 (A=1, B=2, C=3, D=4, E=5). Kosongkan untuk Esai.', Contoh: 'B atau 2' },
      { Kolom: 'Pengacakan Soal', Sifat: 'Opsional', 'Aturan Pengisian': 'Isi A (Acak, default) atau T (Urutan Tetap).', Contoh: 'A' },
      { Kolom: 'Acak Opsi', Sifat: 'Opsional', 'Aturan Pengisian': 'Isi Y (Acak opsi jawaban, default) atau T (Tidak acak).', Contoh: 'Y' },
      { Kolom: 'Gambar Soal / Gambar A - E', Sifat: 'Opsional', 'Aturan Pengisian': 'Isi URL gambar atau upload gambar langsung di form Edit Soal agar tersimpan ke Google Drive aplikasi utama.', Contoh: '/api/media-library/drive/...' },
      { Kolom: 'Audio / Video Soal', Sifat: 'Opsional', 'Aturan Pengisian': 'Isi nama file media pendukung atau URL media jika soal memiliki lampiran.', Contoh: 'audio1.mp3' },
    ];

    const wb = XLSX.utils.book_new();
    const wsSoal = XLSX.utils.json_to_sheet(sampleRows);
    wsSoal['!cols'] = [
      { wch: 10 },
      { wch: 12 },
      { wch: 46 },
      { wch: 22 },
      { wch: 22 },
      { wch: 22 },
      { wch: 22 },
      { wch: 22 },
      { wch: 14 },
      { wch: 16 },
      { wch: 12 },
      { wch: 20 },
      { wch: 18 },
      { wch: 18 },
      { wch: 18 },
      { wch: 18 },
      { wch: 18 },
      { wch: 16 },
      { wch: 16 },
    ];
    const wsGuide = XLSX.utils.json_to_sheet(guideRows);
    wsGuide['!cols'] = [{ wch: 28 }, { wch: 16 }, { wch: 64 }, { wch: 28 }];
    XLSX.utils.book_append_sheet(wb, wsSoal, 'Template Soal');
    XLSX.utils.book_append_sheet(wb, wsGuide, 'Cara Pengisian');
    XLSX.writeFile(wb, `Template_Soal_${selectedKode || 'CBT'}.xlsx`);
  };

  const handleDownloadDokumenTemplate = async () => {
    const doc = new Document({
      sections: [
        {
          properties: {},
          children: [
            new Paragraph({
              text: `TEMPLATE DOKUMEN SOAL - PAKET ${selectedKode || 'CBT'}`,
              heading: HeadingLevel.HEADING_1,
            }),
            new Paragraph({
              children: [
                new TextRun({
                  text: 'Cara Pengisian: Awali tiap soal dengan nomor (1., 2., ...), opsi A. sampai E. untuk Pilihan Ganda, dan baris Kunci: A/B/C/D/E. Gunakan [ESAI] untuk soal uraian. Pisahkan antar soal dengan satu baris kosong.',
                  italics: true,
                }),
              ],
            }),
            new Paragraph({ text: '' }),
            new Paragraph({ text: '1. [PG] Ibukota Provinsi Jawa Timur adalah...' }),
            new Paragraph({ text: 'A. Malang' }),
            new Paragraph({ text: 'B. Surabaya' }),
            new Paragraph({ text: 'C. Kediri' }),
            new Paragraph({ text: 'D. Tulungagung' }),
            new Paragraph({ text: 'E. Blitar' }),
            new Paragraph({ text: 'Kunci: B' }),
            new Paragraph({ text: 'Acak Soal: A' }),
            new Paragraph({ text: 'Acak Opsi: Y' }),
            new Paragraph({ text: '' }),
            new Paragraph({ text: '2. [PG] Hasil dari 12 x 5 adalah...' }),
            new Paragraph({ text: 'A. 50' }),
            new Paragraph({ text: 'B. 55' }),
            new Paragraph({ text: 'C. 60' }),
            new Paragraph({ text: 'D. 65' }),
            new Paragraph({ text: 'Kunci: C' }),
            new Paragraph({ text: '' }),
            new Paragraph({
              text: '3. [ESAI] Jelaskan secara singkat manfaat menjaga kebersihan lingkungan sekolah!',
            }),
            new Paragraph({ text: 'Acak Soal: T' }),
          ],
        },
      ],
    });
    const blob = await Packer.toBlob(doc);
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = `Template_Soal_${selectedKode || 'CBT'}.docx`;
    document.body.appendChild(a);
    a.click();
    a.remove();
    URL.revokeObjectURL(url);
  };

  const handleImportSoalExcel = async (e: React.ChangeEvent<HTMLInputElement>) => {
    const file = e.target.files?.[0];
    e.target.value = '';
    if (!file || !selectedKode) return;

    setImportingSoal(true);
    setImportNotice(null);
    try {
      const paket = paketsoal.find((p) => p.XKodeSoal === selectedKode);
      const parsed = await parseExcelSoalFile(file, {
        kodeMapel: paket?.XKodeMapel || '',
        kodeKelas: paket?.XKodeKelas || kelas[0]?.XKodeKelas || '',
        level: paket?.XLevel || kelas[0]?.XKodeLevel || 'Kelas X',
      });

      if (parsed.error) {
        setImportNotice({ tone: 'warning', text: parsed.error });
        return;
      }

      if (parsed.items.length === 0) {
        setImportNotice({
          tone: 'warning',
          text: `Tidak ditemukan baris soal yang valid pada file "${file.name}".`,
        });
        return;
      }

      const result = await apiFetch<{ insertedCount: number; skippedByLimit?: number }>('/api/soal/import', {
        method: 'POST',
        body: JSON.stringify({ XKodeSoal: selectedKode, items: parsed.items }),
      });

      const archive = await archiveImportFileToMainDrive(file, selectedKode);

      const updated = await apiFetch<CbtSoal[]>(`/api/soal?kodeSoal=${encodeURIComponent(selectedKode)}`);
      setSoalList(updated);
      onRefresh();
      const driveNote = archive.ok
        ? ' File sumber berhasil diarsipkan ke Google Drive.'
        : ` (Arsip Drive dilewati: ${archive.error})`;
      const limitNote =
        result.skippedByLimit && result.skippedByLimit > 0
          ? ` ${result.skippedByLimit} soal dilewati karena melebihi batas soal terbuat paket.`
          : '';
      setImportNotice({
        tone: result.skippedByLimit && result.skippedByLimit > 0 ? 'warning' : 'success',
        text: `Berhasil mengimpor ${result.insertedCount} butir soal dari Excel ke paket ${selectedKode}${
          parsed.skipped > 0 ? ` (${parsed.skipped} baris kosong/tanpa pertanyaan dilewati)` : ''
        }.${limitNote}${driveNote}`,
      });
    } catch (err: any) {
      setImportNotice({
        tone: 'warning',
        text: err?.message || 'Gagal membaca file Excel. Pastikan format file .xlsx, .xls, atau .csv valid.',
      });
    } finally {
      setImportingSoal(false);
    }
  };

  const handleImportSoalDokumen = async (e: React.ChangeEvent<HTMLInputElement>) => {
    const file = e.target.files?.[0];
    e.target.value = '';
    if (!file || !selectedKode) return;

    setImportingDoc(true);
    setImportNotice(null);
    try {
      const paket = paketsoal.find((p) => p.XKodeSoal === selectedKode);
      const parsed = await parseDocumentSoalFile(file, {
        kodeMapel: paket?.XKodeMapel || '',
        kodeKelas: paket?.XKodeKelas || kelas[0]?.XKodeKelas || '',
        level: paket?.XLevel || kelas[0]?.XKodeLevel || 'Kelas X',
      });

      if (parsed.error) {
        setImportNotice({ tone: 'warning', text: parsed.error });
        return;
      }

      if (parsed.items.length === 0) {
        setImportNotice({
          tone: 'warning',
          text: `Tidak ditemukan butir soal bernomor (misal "1. ...") atau tabel soal pada dokumen "${file.name}". Lihat panel Cara Pengisian untuk contoh formatnya.`,
        });
        setShowImportGuide(true);
        setGuideTab('dokumen');
        return;
      }

      const result = await apiFetch<{ insertedCount: number; skippedByLimit?: number }>('/api/soal/import', {
        method: 'POST',
        body: JSON.stringify({ XKodeSoal: selectedKode, items: parsed.items }),
      });

      const archive = await archiveImportFileToMainDrive(file, selectedKode);

      const updated = await apiFetch<CbtSoal[]>(`/api/soal?kodeSoal=${encodeURIComponent(selectedKode)}`);
      setSoalList(updated);
      onRefresh();
      const driveNote = archive.ok
        ? ' File sumber berhasil diarsipkan ke Google Drive.'
        : ` (Arsip Drive dilewati: ${archive.error})`;
      const limitNote =
        result.skippedByLimit && result.skippedByLimit > 0
          ? ` ${result.skippedByLimit} soal dilewati karena melebihi batas soal terbuat paket.`
          : '';
      setImportNotice({
        tone: result.skippedByLimit && result.skippedByLimit > 0 ? 'warning' : 'success',
        text: `Berhasil mengimpor ${result.insertedCount} butir soal dari dokumen "${file.name}" ke paket ${selectedKode}.${limitNote}${driveNote}`,
      });
    } catch (err: any) {
      setImportNotice({
        tone: 'warning',
        text: err?.message || 'Gagal membaca file dokumen. Pastikan file berformat .docx, .doc (Word HTML), .rtf, atau .txt yang valid.',
      });
    } finally {
      setImportingDoc(false);
    }
  };

  const renderDeleteModal = () => (
    <ConfirmDeleteModal
      open={Boolean(deleteConfirm)}
      title={deleteConfirm?.title}
      itemName={deleteConfirm?.itemName}
      message={deleteConfirm?.message}
      warningText={deleteConfirm?.warningText}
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
  );

  // FILE PENDUKUNG SOAL
  if (tab === 'upl_filesoal') {
    const normalizeFolder = (raw?: string): 'pictures' | 'audio' | 'video' => {
      const f = String(raw || '').trim().toLowerCase();
      if (f === 'audio') return 'audio';
      if (f === 'video') return 'video';
      return 'pictures';
    };

    const detectFolderFromName = (name: string): 'pictures' | 'audio' | 'video' | null => {
      const s = name.trim().toLowerCase().split('?')[0].split('#')[0];
      if (/\.(mp3|wav|ogg|m4a|aac|flac)$/.test(s)) return 'audio';
      if (/\.(mp4|webm|mov|mkv|avi)$/.test(s)) return 'video';
      if (/\.(png|jpe?g|webp|gif|svg|bmp)$/.test(s)) return 'pictures';
      return null;
    };

    const flashFileNotice = (tone: 'success' | 'error', text: string) => {
      setFileNotice({ tone, text });
      window.setTimeout(() => {
        setFileNotice((prev) => (prev?.text === text ? null : prev));
      }, 3600);
    };

    const getFolderTheme = (folder: 'pictures' | 'audio' | 'video') => {
      if (folder === 'audio') {
        return {
          label: 'Audio',
          folderText: 'audio',
          cardBg: 'from-amber-50/90 via-white to-orange-50/80 border-amber-200/80 hover:border-amber-300',
          thumbBg: 'from-amber-400 via-orange-500 to-rose-500',
          iconWrap: 'from-amber-500 to-orange-600',
          accentText: 'text-amber-700',
          replaceBtn: 'text-amber-700 hover:bg-amber-50 border-amber-200',
          barFill: 'from-amber-500 to-orange-500',
          Icon: FileAudio,
        };
      }
      if (folder === 'video') {
        return {
          label: 'Video',
          folderText: 'video',
          cardBg: 'from-rose-50/90 via-white to-pink-50/80 border-rose-200/80 hover:border-rose-300',
          thumbBg: 'from-rose-500 via-pink-500 to-fuchsia-600',
          iconWrap: 'from-rose-500 to-pink-600',
          accentText: 'text-rose-700',
          replaceBtn: 'text-rose-700 hover:bg-rose-50 border-rose-200',
          barFill: 'from-rose-500 to-pink-500',
          Icon: Film,
        };
      }
      return {
        label: 'Gambar',
        folderText: 'pictures',
        cardBg: 'from-emerald-50/90 via-white to-teal-50/80 border-emerald-200/80 hover:border-emerald-300',
        thumbBg: 'from-emerald-500 via-teal-500 to-cyan-600',
        iconWrap: 'from-emerald-500 to-teal-600',
        accentText: 'text-emerald-700',
        replaceBtn: 'text-emerald-700 hover:bg-emerald-50 border-emerald-200',
        barFill: 'from-emerald-500 to-teal-500',
        Icon: ImageIcon,
      };
    };

    const totalFiles = files.length;
    const countPictures = files.filter((f) => normalizeFolder(f.XFolder) === 'pictures').length;
    const countAudio = files.filter((f) => normalizeFolder(f.XFolder) === 'audio').length;
    const countVideo = files.filter((f) => normalizeFolder(f.XFolder) === 'video').length;

    const searchQuery = fileSearch.trim().toLowerCase();
    const filteredFiles = files.filter((f) => {
      const folder = normalizeFolder(f.XFolder);
      if (fileFilterFolder !== 'all' && folder !== fileFilterFolder) return false;
      if (!searchQuery) return true;
      return (
        String(f.XNamaFile || '').toLowerCase().includes(searchQuery) ||
        folder.includes(searchQuery) ||
        String(f.XCreated || '').toLowerCase().includes(searchQuery)
      );
    });

    const resetFileForm = () => {
      setNewFile({ XNamaFile: '', XFolder: 'pictures' });
      setEditingFileUrut(null);
      setEditingFileOldName('');
      setFileFormError('');
      setShowFileForm(false);
    };

    const openCreateFileForm = () => {
      setEditingFileUrut(null);
      setEditingFileOldName('');
      setFileFormError('');
      setNewFile({ XNamaFile: '', XFolder: fileFilterFolder === 'all' ? 'pictures' : fileFilterFolder });
      setShowFileForm(true);
      window.requestAnimationFrame(() => fileNameInputRef.current?.focus());
    };

    const openReplaceFileForm = (file: CbtUploadFile) => {
      setEditingFileUrut(file.Urut);
      setEditingFileOldName(file.XNamaFile);
      setFileFormError('');
      setNewFile({
        XNamaFile: file.XNamaFile,
        XFolder: normalizeFolder(file.XFolder),
      });
      setShowFileForm(true);
      window.requestAnimationFrame(() => {
        fileNameInputRef.current?.focus();
        fileNameInputRef.current?.select();
      });
    };

    const handleCopyFileName = async (file: CbtUploadFile) => {
      const val = String(file.XNamaFile || '').trim();
      if (!val) return;
      try {
        await navigator.clipboard.writeText(val);
        setCopiedFileUrut(file.Urut);
        flashFileNotice('success', `Nama file "${val}" berhasil disalin.`);
        window.setTimeout(() => {
          setCopiedFileUrut((prev) => (prev === file.Urut ? null : prev));
        }, 1800);
      } catch {
        flashFileNotice('error', 'Browser menolak akses salin otomatis.');
      }
    };

    const handleSubmitFileForm = async (e: React.FormEvent) => {
      e.preventDefault();
      const trimmedName = newFile.XNamaFile.trim();
      if (!trimmedName) {
        setFileFormError('Nama file atau URL pendukung wajib diisi.');
        return;
      }
      setFileSaving(true);
      setFileFormError('');
      try {
        if (editingFileUrut !== null) {
          await apiFetch(`/api/files/${editingFileUrut}`, {
            method: 'PUT',
            body: JSON.stringify({
              XNamaFile: trimmedName,
              XFolder: newFile.XFolder,
            }),
          });
          flashFileNotice('success', `File berhasil diganti menjadi "${trimmedName}".`);
        } else {
          await apiFetch('/api/files', {
            method: 'POST',
            body: JSON.stringify({
              XNamaFile: trimmedName,
              XFolder: newFile.XFolder,
            }),
          });
          flashFileNotice('success', `File "${trimmedName}" berhasil ditambahkan.`);
        }
        resetFileForm();
        onRefresh();
      } catch (err: any) {
        setFileFormError(err?.message || 'Gagal menyimpan data file pendukung.');
      } finally {
        setFileSaving(false);
      }
    };

    const handleUploadImageDirectly = async (e: React.ChangeEvent<HTMLInputElement>) => {
      const picked = e.target.files?.[0];
      e.target.value = '';
      if (!picked) return;
      setFileUploading(true);
      setFileFormError('');
      try {
        const uploaded = await uploadImageToMainDrive(picked, 'file_soal');
        setNewFile({
          XNamaFile: uploaded.url || uploaded.filename,
          XFolder: 'pictures',
        });
        setShowFileForm(true);
        if (editingFileUrut !== null) {
          await apiFetch(`/api/files/${editingFileUrut}`, {
            method: 'PUT',
            body: JSON.stringify({
              XNamaFile: uploaded.url || uploaded.filename,
              XFolder: 'pictures',
            }),
          });
          flashFileNotice('success', `File lama berhasil diganti dengan "${uploaded.filename}".`);
          resetFileForm();
        } else {
          flashFileNotice('success', `Gambar "${uploaded.filename}" berhasil diunggah.`);
        }
        onRefresh();
      } catch (err: any) {
        setFileFormError(err?.message || 'Gagal mengunggah gambar ke Google Drive.');
      } finally {
        setFileUploading(false);
      }
    };

    const pctOf = (count: number) =>
      totalFiles > 0 ? Math.max(count > 0 ? 12 : 4, Math.round((count / totalFiles) * 100)) : 12;

    return (
      <div className="space-y-5">
        {/* Colorful Animated Hero Banner */}
        <div className="relative overflow-hidden rounded-2xl bg-gradient-to-br from-fuchsia-600 via-violet-600 to-cyan-500 cbt-animated-gradient text-white p-5 md:p-6 shadow-md cbt-fade-up">
          <div
            aria-hidden="true"
            className="pointer-events-none absolute -top-14 -right-10 w-56 h-56 rounded-full bg-white/15 blur-2xl cbt-float-orb"
          />
          <div
            aria-hidden="true"
            className="pointer-events-none absolute -bottom-16 left-1/4 w-48 h-48 rounded-full bg-cyan-300/25 blur-2xl cbt-float-orb-reverse"
          />
          <div
            aria-hidden="true"
            className="pointer-events-none absolute inset-y-0 left-0 w-1/3 bg-gradient-to-r from-transparent via-white/10 to-transparent -skew-x-12 cbt-shimmer-sweep"
          />
          <div className="relative flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <div className="min-w-0 space-y-1">
              <h3 className="text-xl md:text-2xl font-extrabold tracking-tight font-display text-white">
                File Pendukung Soal
              </h3>
              <p className="text-xs md:text-sm text-fuchsia-50/95 tabular-nums flex flex-wrap items-center gap-x-2 gap-y-0.5">
                <span>{totalFiles} total file</span>
                <span aria-hidden="true">&middot;</span>
                <span>{countPictures} gambar</span>
                <span aria-hidden="true">&middot;</span>
                <span>{countAudio} audio</span>
                <span aria-hidden="true">&middot;</span>
                <span>{countVideo} video</span>
              </p>
            </div>
            <div className="flex flex-wrap items-center gap-2.5 shrink-0">
              {fileNotice && (
                <div
                  className={`text-xs font-semibold px-3 py-2 rounded-xl flex items-center gap-1.5 shadow-xs ${
                    fileNotice.tone === 'success'
                      ? 'bg-white/95 text-emerald-800'
                      : 'bg-rose-50 text-rose-800'
                  }`}
                >
                  {fileNotice.tone === 'success' ? (
                    <CheckCircle2 className="w-3.5 h-3.5 text-emerald-600 shrink-0" />
                  ) : (
                    <AlertCircle className="w-3.5 h-3.5 text-rose-600 shrink-0" />
                  )}
                  <span>{fileNotice.text}</span>
                </div>
              )}
              <button
                type="button"
                onClick={openCreateFileForm}
                className="inline-flex items-center justify-center gap-1.5 bg-white hover:bg-fuchsia-50 text-violet-700 text-xs font-bold px-4 py-2.5 rounded-xl shadow-sm transition-all duration-200 hover:-translate-y-0.5 whitespace-nowrap shrink-0 cursor-pointer"
              >
                <Plus className="w-4 h-4" />
                <span>Tambah File Baru</span>
              </button>
            </div>
          </div>
        </div>

        {/* 4-Column Jewel-Toned Interactive Summary Strip */}
        <div className="grid grid-cols-2 xl:grid-cols-4 gap-3.5">
          {[
            {
              key: 'all' as const,
              label: 'Semua File',
              count: totalFiles,
              sub: 'Total referensi aktif',
              card: 'from-violet-50 via-purple-50 to-indigo-100/80 border-violet-200/80 hover:border-violet-300',
              activeRing: 'ring-2 ring-violet-500 border-violet-400',
              iconBg: 'from-violet-600 to-indigo-600',
              numCls: 'text-violet-950',
              titleCls: 'text-violet-900',
              subCls: 'text-violet-700/85',
              barBg: 'bg-violet-200/70',
              barFill: 'from-violet-600 to-indigo-500',
              pct: totalFiles > 0 ? 100 : 12,
              Icon: FolderOpen,
            },
            {
              key: 'pictures' as const,
              label: 'Gambar',
              count: countPictures,
              sub: 'Folder pictures',
              card: 'from-emerald-50 via-teal-50 to-cyan-100/75 border-emerald-200/80 hover:border-emerald-300',
              activeRing: 'ring-2 ring-emerald-500 border-emerald-400',
              iconBg: 'from-emerald-500 to-teal-600',
              numCls: 'text-emerald-950',
              titleCls: 'text-emerald-900',
              subCls: 'text-emerald-700/85',
              barBg: 'bg-emerald-200/70',
              barFill: 'from-emerald-500 to-teal-500',
              pct: pctOf(countPictures),
              Icon: ImageIcon,
            },
            {
              key: 'audio' as const,
              label: 'Audio',
              count: countAudio,
              sub: 'Folder audio',
              card: 'from-amber-50 via-orange-50 to-yellow-100/75 border-amber-200/80 hover:border-amber-300',
              activeRing: 'ring-2 ring-amber-500 border-amber-400',
              iconBg: 'from-amber-500 to-orange-600',
              numCls: 'text-amber-950',
              titleCls: 'text-amber-900',
              subCls: 'text-amber-800/85',
              barBg: 'bg-amber-200/70',
              barFill: 'from-amber-500 to-orange-500',
              pct: pctOf(countAudio),
              Icon: FileAudio,
            },
            {
              key: 'video' as const,
              label: 'Video',
              count: countVideo,
              sub: 'Folder video',
              card: 'from-rose-50 via-pink-50 to-fuchsia-100/75 border-rose-200/80 hover:border-rose-300',
              activeRing: 'ring-2 ring-rose-500 border-rose-400',
              iconBg: 'from-rose-500 to-pink-600',
              numCls: 'text-rose-950',
              titleCls: 'text-rose-900',
              subCls: 'text-rose-700/85',
              barBg: 'bg-rose-200/70',
              barFill: 'from-rose-500 to-pink-500',
              pct: pctOf(countVideo),
              Icon: Film,
            },
          ].map((stat, idx) => {
            const isActive = fileFilterFolder === stat.key;
            const StatIcon = stat.Icon;
            return (
              <button
                key={stat.key}
                type="button"
                onClick={() => setFileFilterFolder(stat.key)}
                className={`group text-left bg-gradient-to-br ${stat.card} p-4 rounded-2xl border ${
                  isActive ? stat.activeRing : ''
                } shadow-xs hover:shadow-md transition-all duration-200 hover:-translate-y-0.5 cursor-pointer cbt-fade-up cbt-stagger-${idx + 1}`}
              >
                <div className="flex items-center justify-between mb-2.5">
                  <span
                    className={`w-9 h-9 rounded-xl bg-gradient-to-br ${stat.iconBg} text-white shadow-sm flex items-center justify-center transition-transform duration-200 group-hover:scale-110 group-hover:-rotate-3`}
                  >
                    <StatIcon className="w-4 h-4" />
                  </span>
                  <span className={`text-2xl font-extrabold font-display tabular-nums ${stat.numCls}`}>
                    {stat.count}
                  </span>
                </div>
                <div className={`text-xs font-bold ${stat.titleCls}`}>{stat.label}</div>
                <div className={`text-[11px] mt-0.5 ${stat.subCls}`}>{stat.sub}</div>
                <div className={`mt-3 h-1.5 w-full rounded-full ${stat.barBg} overflow-hidden`}>
                  <div
                    className={`h-full rounded-full bg-gradient-to-r ${stat.barFill} cbt-bar-grow`}
                    style={{ width: `${stat.pct}%` }}
                  />
                </div>
              </button>
            );
          })}
        </div>

        {/* Add / Replace File Form */}
        {showFileForm && (
          <div className="bg-gradient-to-br from-violet-50/70 via-white to-cyan-50/70 border border-violet-200/80 rounded-2xl p-4 md:p-5 shadow-xs space-y-4 cbt-fade-up">
            <div className="flex flex-wrap items-center justify-between gap-2">
              <div>
                <h4 className="text-sm font-bold text-slate-900 font-display">
                  {editingFileUrut !== null ? 'Ganti File Pendukung Soal' : 'Tambah File Pendukung Baru'}
                </h4>
                <p className="text-xs text-slate-500 mt-0.5">
                  {editingFileUrut !== null
                    ? `Mengganti: ${editingFileOldName}`
                    : 'Daftarkan nama file lokal, URL media, atau unggah gambar langsung ke Google Drive.'}
                </p>
              </div>
              <button
                type="button"
                onClick={resetFileForm}
                className="p-1.5 text-slate-400 hover:text-slate-700 hover:bg-slate-100 rounded-lg transition-colors cursor-pointer"
                title="Tutup formulir"
              >
                <X className="w-4 h-4" />
              </button>
            </div>

            {fileFormError && (
              <div className="text-xs font-medium text-rose-700 bg-rose-50 border border-rose-200 rounded-xl px-3 py-2 flex items-center gap-2">
                <AlertCircle className="w-4 h-4 shrink-0" />
                <span>{fileFormError}</span>
              </div>
            )}

            <form onSubmit={handleSubmitFileForm} className="grid grid-cols-1 md:grid-cols-12 gap-3 items-end">
              <div className="md:col-span-6">
                <label className={labelCls}>Nama File atau URL Media</label>
                <input
                  ref={fileNameInputRef}
                  type="text"
                  value={newFile.XNamaFile}
                  onChange={(e) => {
                    const val = e.target.value;
                    const detected = detectFolderFromName(val);
                    setNewFile((prev) => ({
                      XNamaFile: val,
                      XFolder: detected ?? prev.XFolder,
                    }));
                  }}
                  placeholder="Contoh: diagram_sel.jpg, listening_1.mp3, atau https://..."
                  className={`${inputCls} bg-white`}
                  required
                />
              </div>

              <div className="md:col-span-3">
                <label className={labelCls}>Kategori Folder</label>
                <select
                  value={newFile.XFolder}
                  onChange={(e) => setNewFile({ ...newFile, XFolder: e.target.value })}
                  className={`${inputCls} bg-white`}
                >
                  <option value="pictures">Gambar (pictures)</option>
                  <option value="audio">Audio (audio)</option>
                  <option value="video">Video (video)</option>
                </select>
              </div>

              <div className="md:col-span-3 flex flex-wrap gap-2">
                <button
                  type="submit"
                  disabled={fileSaving || fileUploading}
                  className="flex-1 inline-flex items-center justify-center gap-1.5 bg-gradient-to-r from-violet-600 to-fuchsia-600 hover:from-violet-700 hover:to-fuchsia-700 text-white text-xs font-bold px-4 py-2.5 rounded-xl shadow-sm transition-all whitespace-nowrap cursor-pointer disabled:opacity-60"
                >
                  {fileSaving ? (
                    <Loader2 className="w-3.5 h-3.5 animate-spin" />
                  ) : editingFileUrut !== null ? (
                    <RefreshCw className="w-3.5 h-3.5" />
                  ) : (
                    <Upload className="w-3.5 h-3.5" />
                  )}
                  <span>{editingFileUrut !== null ? 'Simpan Pengganti' : 'Simpan File'}</span>
                </button>
              </div>
            </form>

            <div className="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-violet-100">
              <span className="text-[11px] text-slate-500">
                Punya berkas gambar di perangkat? Unggah langsung ke Google Drive (PNG, JPG, WEBP, GIF, maks 4,5 MB).
              </span>
              <input
                ref={fileUploadInputRef}
                type="file"
                accept="image/png,image/jpeg,image/webp,image/gif"
                onChange={handleUploadImageDirectly}
                className="hidden"
              />
              <button
                type="button"
                disabled={fileUploading}
                onClick={() => fileUploadInputRef.current?.click()}
                className="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-teal-700 bg-teal-50 hover:bg-teal-100 border border-teal-200 rounded-xl transition-colors whitespace-nowrap shrink-0 cursor-pointer disabled:opacity-60"
              >
                {fileUploading ? (
                  <Loader2 className="w-3.5 h-3.5 animate-spin" />
                ) : (
                  <ImagePlus className="w-3.5 h-3.5" />
                )}
                <span>{fileUploading ? 'Mengunggah...' : 'Upload Gambar ke Drive'}</span>
              </button>
            </div>
          </div>
        )}

        {/* Toolbar: Search, Filter Segmented Tabs & Grid/Table Toggle */}
        <div className="flex flex-col md:flex-row md:items-center justify-between gap-3">
          <div className="relative flex-1 max-w-md">
            <Search className="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" />
            <input
              type="text"
              value={fileSearch}
              onChange={(e) => setFileSearch(e.target.value)}
              placeholder="Cari nama file, folder, atau tanggal..."
              className="w-full bg-slate-50/80 focus:bg-white border border-slate-200 focus:border-violet-500 focus:ring-2 focus:ring-violet-100 rounded-xl pl-10 pr-9 py-2 text-xs text-slate-800 placeholder:text-slate-400 outline-none transition-all"
            />
            {fileSearch && (
              <button
                type="button"
                onClick={() => setFileSearch('')}
                className="absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-700 p-0.5 cursor-pointer"
                title="Bersihkan pencarian"
              >
                <X className="w-3.5 h-3.5" />
              </button>
            )}
          </div>

          <div className="flex flex-wrap items-center gap-2 shrink-0">
            <div className="inline-flex items-center gap-1 p-1 bg-slate-100 rounded-xl">
              {([
                { key: 'all', label: 'Semua' },
                { key: 'pictures', label: 'Gambar' },
                { key: 'audio', label: 'Audio' },
                { key: 'video', label: 'Video' },
              ] as const).map((opt) => (
                <button
                  key={opt.key}
                  type="button"
                  onClick={() => setFileFilterFolder(opt.key)}
                  className={`px-3 py-1.5 text-xs font-semibold rounded-lg transition-colors whitespace-nowrap shrink-0 cursor-pointer ${
                    fileFilterFolder === opt.key
                      ? 'bg-white text-violet-700 shadow-xs'
                      : 'text-slate-600 hover:text-slate-900'
                  }`}
                >
                  {opt.label}
                </button>
              ))}
            </div>

            <div className="inline-flex items-center gap-1 p-1 bg-slate-100 rounded-xl">
              <button
                type="button"
                onClick={() => setFileViewMode('grid')}
                className={`p-1.5 rounded-lg transition-colors cursor-pointer ${
                  fileViewMode === 'grid'
                    ? 'bg-white text-violet-700 shadow-xs'
                    : 'text-slate-500 hover:text-slate-800'
                }`}
                title="Tampilan Kartu"
              >
                <LayoutGrid className="w-4 h-4" />
              </button>
              <button
                type="button"
                onClick={() => setFileViewMode('table')}
                className={`p-1.5 rounded-lg transition-colors cursor-pointer ${
                  fileViewMode === 'table'
                    ? 'bg-white text-violet-700 shadow-xs'
                    : 'text-slate-500 hover:text-slate-800'
                }`}
                title="Tampilan Tabel"
              >
                <List className="w-4 h-4" />
              </button>
            </div>
          </div>
        </div>

        {/* Content: Empty State / Grid Cards / Table View */}
        {filteredFiles.length === 0 ? (
          <div className="bg-gradient-to-br from-slate-50 via-white to-violet-50/50 border border-dashed border-violet-200 rounded-2xl p-8 md:p-10 text-center space-y-3">
            <div className="w-12 h-12 rounded-2xl bg-gradient-to-br from-violet-500 to-fuchsia-500 text-white shadow-sm flex items-center justify-center mx-auto">
              <FolderOpen className="w-6 h-6" />
            </div>
            <div className="space-y-1">
              <h4 className="text-sm font-bold text-slate-900 font-display">
                {totalFiles === 0
                  ? 'Belum ada file pendukung soal'
                  : 'Tidak ada file yang cocok dengan filter'}
              </h4>
              <p className="text-xs text-slate-500 max-w-md mx-auto">
                {totalFiles === 0
                  ? 'Tambahkan gambar, audio listening, atau video soal agar dapat direferensikan dengan rapi saat menyusun ujian.'
                  : 'Ubah kata kunci pencarian atau pilih kategori folder lain untuk melihat file yang tersedia.'}
              </p>
            </div>
            <div className="flex flex-wrap items-center justify-center gap-2 pt-1">
              {totalFiles > 0 && (
                <button
                  type="button"
                  onClick={() => {
                    setFileSearch('');
                    setFileFilterFolder('all');
                  }}
                  className="inline-flex items-center gap-1.5 px-3.5 py-2 text-xs font-semibold text-slate-700 bg-white hover:bg-slate-50 border border-slate-200 rounded-xl transition-colors cursor-pointer"
                >
                  <RotateCcw className="w-3.5 h-3.5" /> Reset Filter
                </button>
              )}
              <button
                type="button"
                onClick={openCreateFileForm}
                className="inline-flex items-center gap-1.5 px-4 py-2 text-xs font-bold text-white bg-gradient-to-r from-violet-600 to-fuchsia-600 hover:from-violet-700 hover:to-fuchsia-700 rounded-xl shadow-sm transition-colors cursor-pointer"
              >
                <Plus className="w-3.5 h-3.5" /> Tambah File Baru
              </button>
            </div>
          </div>
        ) : fileViewMode === 'grid' ? (
          <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4">
            {filteredFiles.map((f, idx) => {
              const folder = normalizeFolder(f.XFolder);
              const theme = getFolderTheme(folder);
              const CardIcon = theme.Icon;
              const isImgPreview =
                folder === 'pictures' && isPreviewableImageUrl(f.XNamaFile) && !brokenFileThumbs[f.Urut];
              const isCopied = copiedFileUrut === f.Urut;

              return (
                <div
                  key={f.Urut}
                  className={`group flex flex-col justify-between overflow-hidden rounded-2xl border bg-gradient-to-br ${theme.cardBg} shadow-xs hover:shadow-md transition-all duration-200 hover:-translate-y-0.5 cbt-fade-up`}
                  style={{ animationDelay: `${Math.min(idx, 7) * 35}ms` }}
                >
                  <div>
                    <div
                      className={`relative h-28 bg-gradient-to-br ${theme.thumbBg} flex items-center justify-center overflow-hidden`}
                    >
                      {isImgPreview ? (
                        <img
                          src={f.XNamaFile}
                          alt={f.XNamaFile}
                          referrerPolicy="no-referrer"
                          onError={() =>
                            setBrokenFileThumbs((prev) => ({ ...prev, [f.Urut]: true }))
                          }
                          className="w-full h-full object-cover transition-transform duration-300 group-hover:scale-105"
                        />
                      ) : (
                        <div className="flex flex-col items-center justify-center gap-1.5 text-white">
                          <div className="w-11 h-11 rounded-2xl bg-white/20 backdrop-blur-xs flex items-center justify-center shadow-inner">
                            <CardIcon className="w-5 h-5" />
                          </div>
                          <span className="text-[11px] font-semibold tracking-wide text-white/95">
                            {theme.label}
                          </span>
                        </div>
                      )}
                    </div>

                    <div className="p-3.5 space-y-1.5">
                      <div
                        className="font-mono text-xs font-semibold text-slate-900 truncate"
                        title={f.XNamaFile}
                      >
                        {f.XNamaFile}
                      </div>
                      <div className="flex items-center gap-1.5 text-[11px] text-slate-500 tabular-nums">
                        <span className={`font-semibold ${theme.accentText}`}>{theme.folderText}</span>
                        <span aria-hidden="true">&middot;</span>
                        <span>{f.XCreated || '-'}</span>
                      </div>
                    </div>
                  </div>

                  <div className="px-3.5 pb-3.5 pt-2 border-t border-slate-100/90 flex items-center gap-1.5">
                    <button
                      type="button"
                      onClick={() => handleCopyFileName(f)}
                      className="inline-flex items-center justify-center gap-1 px-2.5 py-1.5 text-[11px] font-semibold text-slate-700 bg-white hover:bg-slate-50 border border-slate-200 rounded-lg transition-colors whitespace-nowrap shrink-0 cursor-pointer"
                      title="Salin nama file"
                    >
                      {isCopied ? (
                        <Check className="w-3.5 h-3.5 text-emerald-600" />
                      ) : (
                        <Copy className="w-3.5 h-3.5 text-slate-500" />
                      )}
                      <span>{isCopied ? 'Tersalin' : 'Salin'}</span>
                    </button>

                    <button
                      type="button"
                      onClick={() => openReplaceFileForm(f)}
                      className={`flex-1 inline-flex items-center justify-center gap-1 px-2.5 py-1.5 text-[11px] font-semibold bg-white border rounded-lg transition-colors whitespace-nowrap shrink-0 cursor-pointer ${theme.replaceBtn}`}
                      title="Ganti file dengan yang baru"
                    >
                      <RefreshCw className="w-3.5 h-3.5" />
                      <span>Ganti</span>
                    </button>

                    <button
                      type="button"
                      onClick={() =>
                        setDeleteConfirm({
                          title: 'Hapus File Pendukung Soal',
                          itemName: `${f.XNamaFile} (${theme.folderText})`,
                          message:
                            'Apakah Anda yakin ingin menghapus referensi file pendukung soal ini?',
                          warningText:
                            'Pastikan tidak ada butir soal aktif yang masih membutuhkan file ini.',
                          onConfirm: async () => {
                            await apiFetch(`/api/files/${f.Urut}`, { method: 'DELETE' });
                            flashFileNotice('success', `File "${f.XNamaFile}" berhasil dihapus.`);
                            onRefresh();
                          },
                        })
                      }
                      className="p-1.5 text-rose-500 hover:text-rose-700 hover:bg-rose-50 bg-white border border-rose-200/80 rounded-lg transition-colors shrink-0 cursor-pointer"
                      title="Hapus file"
                    >
                      <Trash2 className="w-3.5 h-3.5" />
                    </button>
                  </div>
                </div>
              );
            })}
          </div>
        ) : (
          <div className="overflow-x-auto rounded-2xl border border-slate-200/80 bg-white">
            <table className="w-full text-sm text-left">
              <thead className="bg-gradient-to-r from-violet-50 via-fuchsia-50/60 to-cyan-50 text-slate-600 text-xs font-semibold">
                <tr>
                  <th className="px-4 py-3 w-14">No</th>
                  <th className="px-4 py-3">Nama File</th>
                  <th className="px-4 py-3">Folder</th>
                  <th className="px-4 py-3">Tanggal</th>
                  <th className="px-4 py-3 text-right">Aksi</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-slate-100">
                {filteredFiles.map((f, i) => {
                  const folder = normalizeFolder(f.XFolder);
                  const theme = getFolderTheme(folder);
                  const RowIcon = theme.Icon;
                  const isCopied = copiedFileUrut === f.Urut;

                  return (
                    <tr key={f.Urut} className="hover:bg-violet-50/40 transition-colors">
                      <td className="px-4 py-3 text-slate-400 tabular-nums text-xs">{i + 1}</td>
                      <td className="px-4 py-3 font-mono text-xs text-slate-900">
                        <span className="inline-flex items-center gap-2.5">
                          <span
                            className={`w-7 h-7 rounded-lg bg-gradient-to-br ${theme.iconWrap} text-white flex items-center justify-center shrink-0 shadow-xs`}
                          >
                            <RowIcon className="w-3.5 h-3.5" />
                          </span>
                          <span className="truncate max-w-xs md:max-w-md" title={f.XNamaFile}>
                            {f.XNamaFile}
                          </span>
                        </span>
                      </td>
                      <td className="px-4 py-3 text-xs">
                        <span className={`font-semibold ${theme.accentText}`}>{theme.label}</span>
                        <span className="text-slate-400"> · {theme.folderText}</span>
                      </td>
                      <td className="px-4 py-3 text-xs text-slate-500 tabular-nums">
                        {f.XCreated || '-'}
                      </td>
                      <td className="px-4 py-3 text-right">
                        <div className="inline-flex items-center gap-1.5">
                          <button
                            type="button"
                            onClick={() => handleCopyFileName(f)}
                            className="inline-flex items-center gap-1 px-2.5 py-1.5 text-xs font-semibold text-slate-600 hover:bg-slate-100 rounded-lg transition-colors cursor-pointer"
                            title="Salin nama file"
                          >
                            {isCopied ? (
                              <Check className="w-3.5 h-3.5 text-emerald-600" />
                            ) : (
                              <Copy className="w-3.5 h-3.5" />
                            )}
                            <span>{isCopied ? 'Tersalin' : 'Salin'}</span>
                          </button>
                          <button
                            type="button"
                            onClick={() => openReplaceFileForm(f)}
                            className={`inline-flex items-center gap-1 px-2.5 py-1.5 text-xs font-semibold border rounded-lg transition-colors cursor-pointer ${theme.replaceBtn}`}
                            title="Ganti file"
                          >
                            <RefreshCw className="w-3.5 h-3.5" />
                            <span>Ganti</span>
                          </button>
                          <button
                            type="button"
                            onClick={() =>
                              setDeleteConfirm({
                                title: 'Hapus File Pendukung Soal',
                                itemName: `${f.XNamaFile} (${theme.folderText})`,
                                message:
                                  'Apakah Anda yakin ingin menghapus referensi file pendukung soal ini?',
                                warningText:
                                  'Pastikan tidak ada butir soal aktif yang masih membutuhkan file ini.',
                                onConfirm: async () => {
                                  await apiFetch(`/api/files/${f.Urut}`, { method: 'DELETE' });
                                  flashFileNotice('success', `File "${f.XNamaFile}" berhasil dihapus.`);
                                  onRefresh();
                                },
                              })
                            }
                            className="p-1.5 text-rose-500 hover:text-rose-700 hover:bg-rose-50 rounded-lg transition-colors cursor-pointer"
                            title="Hapus file"
                          >
                            <Trash2 className="w-4 h-4" />
                          </button>
                        </div>
                      </td>
                    </tr>
                  );
                })}
              </tbody>
            </table>
          </div>
        )}

        {renderDeleteModal()}
      </div>
    );
  }

  // Modal Edit Batas Soal Paket
  const renderPaketLimitsModal = () =>
    editingPaketLimits ? (
      <div className="fixed inset-0 bg-slate-900/40 backdrop-blur-[2px] flex items-center justify-center p-4 z-50">
        <form
          onSubmit={handleSavePaketLimits}
          className="bg-white rounded-2xl shadow-xl max-w-xl w-full flex flex-col overflow-hidden"
        >
          <div className="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
            <div>
              <h3 className="font-bold text-base text-slate-900 font-display">
                Pengaturan Paket &amp; Batas Soal
              </h3>
              <p className="text-xs text-slate-500 mt-0.5">
                Paket <span className="font-mono font-semibold text-indigo-700">{editingPaketLimits.XKodeSoal}</span>
              </p>
            </div>
            <button
              type="button"
              onClick={() => setEditingPaketLimits(null)}
              className="p-1.5 text-slate-400 hover:text-slate-700 hover:bg-slate-100 rounded-lg transition-colors cursor-pointer"
            >
              <X className="w-4 h-4" />
            </button>
          </div>

          <div className="p-6 space-y-4 overflow-y-auto">
            {paketLimitsError && (
              <div className="rounded-xl px-3.5 py-2.5 text-xs font-medium bg-rose-50 border border-rose-200 text-rose-700 flex items-center gap-2">
                <AlertCircle className="w-4 h-4 shrink-0" />
                <span>{paketLimitsError}</span>
              </div>
            )}

            <div className="grid grid-cols-1 sm:grid-cols-3 gap-3">
              <div className="sm:col-span-2">
                <label className={labelCls}>Nama Paket Soal</label>
                <input
                  type="text"
                  value={editingPaketLimits.XPaketSoal}
                  onChange={(e) =>
                    setEditingPaketLimits({ ...editingPaketLimits, XPaketSoal: e.target.value })
                  }
                  className={inputCls}
                  required
                />
              </div>
              <div>
                <label className={labelCls}>Status Paket</label>
                <select
                  value={editingPaketLimits.XStatusSoal}
                  onChange={(e) =>
                    setEditingPaketLimits({
                      ...editingPaketLimits,
                      XStatusSoal: e.target.value === 'N' ? 'N' : 'Y',
                    })
                  }
                  className={inputCls}
                >
                  <option value="Y">Aktif</option>
                  <option value="N">Nonaktif</option>
                </select>
              </div>
            </div>

            <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
              <div className="bg-slate-50/80 border border-slate-200/80 rounded-xl p-3.5 space-y-2.5">
                <div className="text-xs font-bold text-slate-800">
                  Batas Soal Terbuat (Maks)
                </div>
                <p className="text-[11px] text-slate-500">
                  Membatasi jumlah soal PG dan Isian/Esai yang dapat dibuat atau diimpor ke bank soal. Kosongkan untuk tanpa batas.
                </p>
                <div className="grid grid-cols-2 gap-2.5">
                  <div>
                    <label className={labelCls}>Maks PG Terbuat</label>
                    <input
                      type="number"
                      min={0}
                      value={editingPaketLimits.XBatasPilGanda}
                      onChange={(e) =>
                        setEditingPaketLimits({
                          ...editingPaketLimits,
                          XBatasPilGanda: e.target.value,
                        })
                      }
                      placeholder="Tanpa batas"
                      className={`${inputCls} bg-white tabular-nums`}
                    />
                  </div>
                  <div>
                    <label className={labelCls}>Maks Isian Terbuat</label>
                    <input
                      type="number"
                      min={0}
                      value={editingPaketLimits.XBatasEsai}
                      onChange={(e) =>
                        setEditingPaketLimits({
                          ...editingPaketLimits,
                          XBatasEsai: e.target.value,
                        })
                      }
                      placeholder="Tanpa batas"
                      className={`${inputCls} bg-white tabular-nums`}
                    />
                  </div>
                </div>
              </div>

              <div className="bg-indigo-50/50 border border-indigo-200/80 rounded-xl p-3.5 space-y-2.5">
                <div className="text-xs font-bold text-indigo-950">
                  Soal Ditampilkan (Saat Ujian)
                </div>
                <p className="text-[11px] text-indigo-700/80">
                  Menentukan jumlah soal PG dan Isian/Esai yang tampil ke siswa saat ujian. Kosongkan untuk menampilkan semua soal.
                </p>
                <div className="grid grid-cols-2 gap-2.5">
                  <div>
                    <label className={labelCls}>Tampil PG</label>
                    <input
                      type="number"
                      min={0}
                      value={editingPaketLimits.XTampilPilGanda}
                      onChange={(e) =>
                        setEditingPaketLimits({
                          ...editingPaketLimits,
                          XTampilPilGanda: e.target.value,
                        })
                      }
                      placeholder="Semua"
                      className={`${inputCls} bg-white tabular-nums`}
                    />
                  </div>
                  <div>
                    <label className={labelCls}>Tampil Isian</label>
                    <input
                      type="number"
                      min={0}
                      value={editingPaketLimits.XTampilEsai}
                      onChange={(e) =>
                        setEditingPaketLimits({
                          ...editingPaketLimits,
                          XTampilEsai: e.target.value,
                        })
                      }
                      placeholder="Semua"
                      className={`${inputCls} bg-white tabular-nums`}
                    />
                  </div>
                </div>
              </div>
            </div>
          </div>

          <div className="px-6 py-4 bg-slate-50/70 border-t border-slate-100 flex justify-end gap-2.5">
            <button
              type="button"
              onClick={() => setEditingPaketLimits(null)}
              disabled={savingPaketLimits}
              className="px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-200/70 rounded-xl transition-colors cursor-pointer"
            >
              Batal
            </button>
            <button
              type="submit"
              disabled={savingPaketLimits}
              className={primaryBtnCls}
            >
              {savingPaketLimits ? 'Menyimpan...' : 'Simpan Pengaturan'}
            </button>
          </div>
        </form>
      </div>
    ) : null;

  // DAFTAR SOAL (EDITOR BUTIR SOAL)
  if (selectedKode) {
    const currentPaket = paketsoal.find((p) => p.XKodeSoal === selectedKode);
    const pgCount = soalList.filter((s) => Number(s.XJenisSoal || 1) === 1).length;
    const esaiCount = soalList.filter((s) => Number(s.XJenisSoal || 1) === 2).length;
    const pgLimit = currentPaket?.XBatasPilGanda ?? null;
    const esaiLimit = currentPaket?.XBatasEsai ?? null;
    const tampilPg = currentPaket?.XTampilPilGanda ?? null;
    const tampilEsai = currentPaket?.XTampilEsai ?? null;
    const pgFull = pgLimit !== null && pgCount >= pgLimit;
    const esaiFull = esaiLimit !== null && esaiCount >= esaiLimit;
    const allFull = pgFull && esaiFull;
    const editingJenis = Number(editingSoal?.XJenisSoal || 1);
    const currentSoalOriginalJenis = editingSoal?.Urut
      ? Number(soalList.find((x) => x.Urut === editingSoal.Urut)?.XJenisSoal || 1)
      : null;
    const selectedTypeIsFull =
      editingSoal != null &&
      ((editingJenis === 1 && pgFull && currentSoalOriginalJenis !== 1) ||
        (editingJenis === 2 && esaiFull && currentSoalOriginalJenis !== 2));

    const filteredSoalList = soalList.filter((s) => {
      const jenis = Number(s.XJenisSoal || 1);
      if (soalFilterJenis === '1' && jenis !== 1) return false;
      if (soalFilterJenis === '2' && jenis !== 2) return false;
      const q = soalSearch.trim().toLowerCase();
      if (!q) return true;
      const hay = [s.XTanya, s.XJawab1, s.XJawab2, s.XJawab3, s.XJawab4, s.XJawab5, String(s.XNomerSoal || '')]
        .filter(Boolean)
        .join(' ')
        .toLowerCase();
      return hay.includes(q);
    });
    const currentMapelName =
      mapel.find((m) => m.XKodeMapel === currentPaket?.XKodeMapel)?.XNamaMapel ||
      currentPaket?.XKodeMapel ||
      'Mata Pelajaran';
    const pgPct = pgLimit && pgLimit > 0 ? Math.min(100, Math.round((pgCount / pgLimit) * 100)) : pgCount > 0 ? 100 : 12;
    const esaiPct =
      esaiLimit && esaiLimit > 0 ? Math.min(100, Math.round((esaiCount / esaiLimit) * 100)) : esaiCount > 0 ? 100 : 12;

    return (
      <div className="space-y-5">
        {/* Colorful Animated Paket Header Hero */}
        <div className="relative overflow-hidden rounded-2xl bg-gradient-to-br from-indigo-600 via-blue-600 to-teal-500 cbt-animated-gradient text-white p-5 md:p-6 shadow-md cbt-fade-up">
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

          <div className="relative space-y-4">
            <div className="flex flex-wrap items-center justify-between gap-3">
              <div className="flex flex-wrap items-center gap-3 min-w-0">
                <button
                  type="button"
                  onClick={() => {
                    setSelectedKode('');
                    setSoalSearch('');
                    setSoalFilterJenis('all');
                  }}
                  className="inline-flex items-center gap-1.5 text-xs font-semibold text-white bg-white/15 hover:bg-white/25 border border-white/25 backdrop-blur-xs px-3.5 py-2 rounded-xl transition-all duration-200 whitespace-nowrap shrink-0 cursor-pointer"
                >
                  <ArrowLeft className="w-3.5 h-3.5" /> Kembali
                </button>
                <div className="min-w-0">
                  <div className="flex flex-wrap items-center gap-2 text-xs text-indigo-100">
                    <span className="font-mono font-bold text-white">{selectedKode}</span>
                    <span aria-hidden="true">&middot;</span>
                    <span>{currentMapelName}</span>
                    <span aria-hidden="true">&middot;</span>
                    <span>{currentPaket?.XStatusSoal === 'N' ? 'Nonaktif' : 'Paket Aktif'}</span>
                  </div>
                  <h3 className="text-lg md:text-xl font-extrabold text-white font-display tracking-tight truncate">
                    {currentPaket?.XPaketSoal || `Paket Bank Soal ${selectedKode}`}
                  </h3>
                </div>
              </div>

              <button
                type="button"
                disabled={allFull}
                title={
                  allFull
                    ? 'Batas jumlah soal PG dan Isian pada paket ini sudah penuh.'
                    : 'Tambah butir soal baru'
                }
                onClick={() => {
                  setSoalFormError('');
                  setEditingSoal({
                    XJenisSoal: pgFull && !esaiFull ? 2 : 1,
                    XTanya: '',
                    XGambarTanya: '',
                    XJawab1: '',
                    XJawab2: '',
                    XJawab3: '',
                    XJawab4: '',
                    XJawab5: '',
                    XGambarJawab1: '',
                    XGambarJawab2: '',
                    XGambarJawab3: '',
                    XGambarJawab4: '',
                    XGambarJawab5: '',
                    XKunciJawaban: '1',
                    XKategori: 1,
                    XAcakSoal: 'A',
                    XAcakOpsi: 'Y',
                  });
                }}
                className="inline-flex items-center justify-center gap-1.5 bg-white hover:bg-indigo-50 text-indigo-700 text-xs font-bold px-4 py-2.5 rounded-xl shadow-sm transition-all duration-200 hover:-translate-y-0.5 whitespace-nowrap shrink-0 cursor-pointer disabled:opacity-60 disabled:cursor-not-allowed"
              >
                <Plus className="w-4 h-4" />
                <span>{allFull ? 'Batas Soal Penuh' : 'Tambah Butir Soal'}</span>
              </button>
            </div>

            <div className="grid grid-cols-1 md:grid-cols-2 gap-3">
              <div className="bg-slate-950/20 border border-white/15 backdrop-blur-xs rounded-xl px-4 py-3">
                <div className="flex items-center justify-between text-xs mb-1.5">
                  <span className="font-semibold text-indigo-50 flex items-center gap-1.5">
                    <ListChecks className="w-3.5 h-3.5 text-cyan-200" /> Pilihan Ganda
                  </span>
                  <span className="font-mono font-bold text-white tabular-nums">
                    {pgCount}
                    {pgLimit !== null ? ` / ${pgLimit}` : ''} &middot; Tampil {tampilPg !== null ? tampilPg : 'Semua'}
                  </span>
                </div>
                <div className="h-2 w-full rounded-full bg-white/20 overflow-hidden">
                  <div
                    className={`h-full rounded-full cbt-bar-grow ${
                      pgFull ? 'bg-gradient-to-r from-amber-300 to-orange-400' : 'bg-gradient-to-r from-cyan-300 to-emerald-300'
                    }`}
                    style={{ width: `${pgPct}%` }}
                  />
                </div>
              </div>

              <div className="bg-slate-950/20 border border-white/15 backdrop-blur-xs rounded-xl px-4 py-3">
                <div className="flex items-center justify-between text-xs mb-1.5">
                  <span className="font-semibold text-indigo-50 flex items-center gap-1.5">
                    <PenLine className="w-3.5 h-3.5 text-amber-200" /> Isian / Esai
                  </span>
                  <span className="font-mono font-bold text-white tabular-nums">
                    {esaiCount}
                    {esaiLimit !== null ? ` / ${esaiLimit}` : ''} &middot; Tampil {tampilEsai !== null ? tampilEsai : 'Semua'}
                  </span>
                </div>
                <div className="h-2 w-full rounded-full bg-white/20 overflow-hidden">
                  <div
                    className={`h-full rounded-full cbt-bar-grow ${
                      esaiFull ? 'bg-gradient-to-r from-rose-300 to-amber-300' : 'bg-gradient-to-r from-amber-300 to-yellow-200'
                    }`}
                    style={{ width: `${esaiPct}%` }}
                  />
                </div>
              </div>
            </div>
          </div>
        </div>

        {/* Colorful Import & Setting Toolbar */}
        <div className="flex flex-wrap items-center justify-between gap-2.5 bg-gradient-to-r from-slate-50 via-indigo-50/50 to-sky-50/50 border border-slate-200/80 rounded-2xl p-3 cbt-fade-up cbt-stagger-1">
          <div className="flex flex-wrap items-center gap-2">
            {currentPaket && (
              <button
                type="button"
                onClick={() => openEditPaketLimits(currentPaket)}
                className="inline-flex items-center gap-1.5 text-xs font-semibold text-violet-800 bg-violet-50 hover:bg-violet-100 border border-violet-200 px-3.5 py-2 rounded-xl transition-colors whitespace-nowrap shrink-0 cursor-pointer"
              >
                <SlidersHorizontal className="w-3.5 h-3.5 text-violet-600" /> Atur Batas Soal
              </button>
            )}
            <button
              type="button"
              onClick={() => setShowImportGuide((v) => !v)}
              className="inline-flex items-center gap-1.5 text-xs font-semibold text-amber-800 bg-amber-50 hover:bg-amber-100 border border-amber-200 px-3.5 py-2 rounded-xl transition-colors whitespace-nowrap shrink-0 cursor-pointer"
            >
              <BookOpen className="w-3.5 h-3.5 text-amber-600" />
              <span>Cara Pengisian</span>
              {showImportGuide ? <ChevronUp className="w-3.5 h-3.5" /> : <ChevronDown className="w-3.5 h-3.5" />}
            </button>
          </div>

          <div className="flex flex-wrap items-center gap-2">
            <button
              type="button"
              onClick={handleDownloadDokumenTemplate}
              className="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-700 bg-white hover:bg-sky-50 border border-slate-200 hover:border-sky-200 px-3 py-2 rounded-xl transition-colors whitespace-nowrap shrink-0 cursor-pointer"
            >
              <Download className="w-3.5 h-3.5 text-sky-600" /> Template Dokumen
            </button>
            <label
              className={`inline-flex items-center gap-1.5 text-xs font-semibold text-sky-800 bg-sky-50 hover:bg-sky-100 border border-sky-200 px-3.5 py-2 rounded-xl transition-colors whitespace-nowrap shrink-0 ${
                importingDoc ? 'opacity-60 pointer-events-none' : 'cursor-pointer'
              }`}
            >
              <FileText className="w-4 h-4 text-sky-600" />
              <span>{importingDoc ? 'Mengimpor...' : 'Impor Dokumen'}</span>
              <input
                type="file"
                accept=".docx,.doc,.rtf,.txt,.md"
                disabled={importingDoc}
                onChange={handleImportSoalDokumen}
                className="hidden"
              />
            </label>
            <button
              type="button"
              onClick={handleDownloadSoalTemplate}
              className="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-700 bg-white hover:bg-emerald-50 border border-slate-200 hover:border-emerald-200 px-3 py-2 rounded-xl transition-colors whitespace-nowrap shrink-0 cursor-pointer"
            >
              <Download className="w-3.5 h-3.5 text-emerald-600" /> Template Excel
            </button>
            <label
              className={`inline-flex items-center gap-1.5 text-xs font-semibold text-emerald-800 bg-emerald-50 hover:bg-emerald-100 border border-emerald-200 px-3.5 py-2 rounded-xl transition-colors whitespace-nowrap shrink-0 ${
                importingSoal ? 'opacity-60 pointer-events-none' : 'cursor-pointer'
              }`}
            >
              <FileSpreadsheet className="w-4 h-4 text-emerald-600" />
              <span>{importingSoal ? 'Mengimpor...' : 'Impor Excel'}</span>
              <input
                type="file"
                accept=".xlsx,.xls,.csv"
                disabled={importingSoal}
                onChange={handleImportSoalExcel}
                className="hidden"
              />
            </label>
          </div>
        </div>

        {importNotice && (
          <div
            className={`rounded-xl px-4 py-3 text-xs font-medium flex items-center justify-between gap-3 border ${
              importNotice.tone === 'success'
                ? 'bg-emerald-50 border-emerald-200 text-emerald-800'
                : 'bg-amber-50 border-amber-200 text-amber-900'
            }`}
          >
            <span className="flex items-center gap-2">
              {importNotice.tone === 'success' ? (
                <CheckCircle2 className="w-4 h-4 text-emerald-600 shrink-0" />
              ) : (
                <AlertCircle className="w-4 h-4 text-amber-600 shrink-0" />
              )}
              {importNotice.text}
            </span>
            <button
              type="button"
              onClick={() => setImportNotice(null)}
              className="p-1 rounded-lg hover:bg-black/5 cursor-pointer shrink-0"
              aria-label="Tutup pemberitahuan"
            >
              <X className="w-3.5 h-3.5" />
            </button>
          </div>
        )}

        {showImportGuide && (
          <div className="bg-slate-50/90 border border-slate-200/80 rounded-2xl p-5 space-y-4">
            <div className="flex flex-wrap items-center justify-between gap-3">
              <div>
                <h4 className="font-bold text-sm text-slate-900 font-display flex items-center gap-2">
                  {guideTab === 'dokumen' ? (
                    <FileText className="w-4 h-4 text-sky-600" />
                  ) : (
                    <FileSpreadsheet className="w-4 h-4 text-emerald-600" />
                  )}
                  Cara Pengisian Data Impor Soal ({guideTab === 'dokumen' ? 'Format Dokumen' : 'Format Excel'})
                </h4>
                <p className="text-xs text-slate-500 mt-1">
                  Pilih panduan format file yang ingin Anda gunakan untuk mengisi soal ke paket{' '}
                  <strong className="font-mono text-slate-700">{selectedKode}</strong>.
                </p>
              </div>
              <div className="flex items-center gap-1.5 bg-white p-1 rounded-xl border border-slate-200">
                <button
                  type="button"
                  onClick={() => setGuideTab('dokumen')}
                  className={`px-3 py-1.5 text-xs font-semibold rounded-lg transition-colors cursor-pointer ${
                    guideTab === 'dokumen'
                      ? 'bg-sky-600 text-white shadow-xs'
                      : 'text-slate-600 hover:bg-slate-100'
                  }`}
                >
                  Format Dokumen (.docx / .rtf / .txt)
                </button>
                <button
                  type="button"
                  onClick={() => setGuideTab('excel')}
                  className={`px-3 py-1.5 text-xs font-semibold rounded-lg transition-colors cursor-pointer ${
                    guideTab === 'excel'
                      ? 'bg-emerald-600 text-white shadow-xs'
                      : 'text-slate-600 hover:bg-slate-100'
                  }`}
                >
                  Format Excel (.xlsx / .csv)
                </button>
              </div>
            </div>

            {guideTab === 'dokumen' ? (
              <div className="space-y-4">
                <div className="flex flex-wrap items-center justify-between gap-2 bg-sky-50/70 border border-sky-200/70 rounded-xl px-4 py-2.5 text-xs text-sky-900">
                  <span>
                    Mendukung file <strong>Word (.docx)</strong>, <strong>Word HTML (.doc)</strong>, <strong>RTF (.rtf)</strong>, dan <strong>Teks (.txt)</strong>. Jika dokumen Word memakai tabel dengan kolom <em>Pertanyaan</em>, <em>Opsi A–E</em>, dan <em>Kunci Jawaban</em>, sistem juga membacanya otomatis.
                  </span>
                  <button
                    type="button"
                    onClick={handleDownloadDokumenTemplate}
                    className="inline-flex items-center gap-1.5 text-xs font-semibold text-sky-700 bg-white hover:bg-sky-50 border border-sky-200 px-3 py-1.5 rounded-lg transition-colors cursor-pointer shrink-0"
                  >
                    <Download className="w-3.5 h-3.5" /> Unduh Template (.docx)
                  </button>
                </div>

                <ol className="grid sm:grid-cols-3 gap-2.5 text-xs">
                  <li className="bg-white rounded-xl p-3 border border-slate-200/70 text-slate-600">
                    <span className="font-bold text-sky-700 block mb-0.5">1. Unduh / Siapkan Dokumen</span>
                    Klik <strong>Template Dokumen</strong> untuk mengunduh contoh <code className="font-mono">.docx</code>, atau buat dokumen baru di Microsoft Word / Notepad.
                  </li>
                  <li className="bg-white rounded-xl p-3 border border-slate-200/70 text-slate-600">
                    <span className="font-bold text-sky-700 block mb-0.5">2. Tulis Soal Sesuai Pola</span>
                    Awali setiap soal dengan nomor urut (<code className="font-mono">1.</code>), opsi <code className="font-mono">A.</code>&ndash;<code className="font-mono">E.</code>, lalu baris <code className="font-mono">Kunci:</code>.
                  </li>
                  <li className="bg-white rounded-xl p-3 border border-slate-200/70 text-slate-600">
                    <span className="font-bold text-sky-700 block mb-0.5">3. Unggah &amp; Impor</span>
                    Klik tombol <strong>Impor Dokumen</strong> lalu pilih file <code className="font-mono">.docx</code> / <code className="font-mono">.rtf</code> / <code className="font-mono">.txt</code>.
                  </li>
                </ol>

                <div className="grid lg:grid-cols-2 gap-3">
                  <div className="bg-white rounded-xl border border-slate-200/70 p-4">
                    <div className="text-xs font-bold text-slate-800 mb-2">
                      Contoh Penulisan di Dokumen Word / Teks:
                    </div>
                    <pre className="text-[11.5px] leading-relaxed font-mono bg-slate-900 text-slate-100 rounded-xl p-3.5 overflow-x-auto whitespace-pre">{`1. [PG] Ibukota Provinsi Jawa Timur adalah...
A. Malang
B. Surabaya
C. Kediri
D. Tulungagung
E. Blitar
Kunci: B
Acak Soal: A
Acak Opsi: Y

2. [ESAI] Jelaskan manfaat menjaga kebersihan lingkungan sekolah!
Acak Soal: T`}</pre>
                  </div>

                  <div className="overflow-x-auto bg-white rounded-xl border border-slate-200/70">
                    <table className="w-full text-xs text-left">
                      <thead className="bg-slate-50 text-slate-600 font-semibold border-b border-slate-200/70">
                        <tr>
                          <th className="px-3 py-2">Baris / Penanda</th>
                          <th className="px-3 py-2">Aturan Pengisian</th>
                        </tr>
                      </thead>
                      <tbody className="divide-y divide-slate-100 text-slate-600">
                        <tr>
                          <td className="px-3 py-2 font-mono font-semibold text-slate-800 whitespace-nowrap">
                            1. / 2. / No. 1
                          </td>
                          <td className="px-3 py-2">
                            Penanda awal butir soal (wajib diawali angka + titik/kurung, atau daftar bernomor otomatis Word).
                          </td>
                        </tr>
                        <tr>
                          <td className="px-3 py-2 font-mono font-semibold text-slate-800 whitespace-nowrap">
                            [PG] / [ESAI]
                          </td>
                          <td className="px-3 py-2">
                            Opsional setelah nomor soal. Jika tidak ditulis, soal dengan opsi A&ndash;E otomatis menjadi PG dan tanpa opsi menjadi Esai.
                          </td>
                        </tr>
                        <tr>
                          <td className="px-3 py-2 font-mono font-semibold text-slate-800 whitespace-nowrap">
                            A. s/d E.
                          </td>
                          <td className="px-3 py-2">
                            Pilihan jawaban untuk soal PG (boleh pakai <code className="font-mono">A.</code> atau <code className="font-mono">A)</code>). Opsi E boleh dikosongkan.
                          </td>
                        </tr>
                        <tr>
                          <td className="px-3 py-2 font-mono font-semibold text-slate-800 whitespace-nowrap">
                            Kunci: B
                          </td>
                          <td className="px-3 py-2">
                            Wajib untuk PG. Isi huruf <code className="font-mono">A</code>&ndash;<code className="font-mono">E</code> atau angka <code className="font-mono">1</code>&ndash;<code className="font-mono">5</code> (bisa juga ditulis <code className="font-mono">Kunci Jawaban: B</code>).
                          </td>
                        </tr>
                        <tr>
                          <td className="px-3 py-2 font-mono font-semibold text-slate-800 whitespace-nowrap">
                            Acak Soal / Acak Opsi
                          </td>
                          <td className="px-3 py-2">
                            Opsional: <code className="font-mono">Acak Soal: A</code> (Acak) / <code className="font-mono">T</code> (Tetap); <code className="font-mono">Acak Opsi: Y</code> / <code className="font-mono">T</code>.
                          </td>
                        </tr>
                        <tr>
                          <td className="px-3 py-2 font-mono font-semibold text-slate-800 whitespace-nowrap">
                            Gambar Soal / Gambar A&ndash;E
                          </td>
                          <td className="px-3 py-2">
                            Opsional: tulis <code className="font-mono">Gambar Soal: URL</code> atau <code className="font-mono">Gambar A: URL</code> s/d <code className="font-mono">Gambar E: URL</code>. Gambar juga dapat diunggah langsung ke Google Drive lewat form Edit Soal.
                          </td>
                        </tr>
                        <tr>
                          <td className="px-3 py-2 font-mono font-semibold text-slate-800 whitespace-nowrap">
                            Rumus Matematika
                          </td>
                          <td className="px-3 py-2">
                            Tulis equation LaTeX di antara <code className="font-mono">$...$</code> (sebaris) atau <code className="font-mono">$$...$$</code> (baris baru), contoh: <code className="font-mono">$\frac{'{1}'}{'{2}'} + \sqrt{'{x}'}$</code>.
                          </td>
                        </tr>
                      </tbody>
                    </table>
                  </div>
                </div>
              </div>
            ) : (
              <div className="space-y-4">
                <div className="flex flex-wrap items-center justify-between gap-2 bg-emerald-50/70 border border-emerald-200/70 rounded-xl px-4 py-2.5 text-xs text-emerald-900">
                  <span>
                    Ikuti panduan kolom berikut agar butir soal Pilihan Ganda dan Esai terbaca otomatis dari file <strong>.xlsx</strong>, <strong>.xls</strong>, atau <strong>.csv</strong>.
                  </span>
                  <button
                    type="button"
                    onClick={handleDownloadSoalTemplate}
                    className="inline-flex items-center gap-1.5 text-xs font-semibold text-indigo-700 bg-white hover:bg-indigo-50 border border-indigo-200 px-3 py-1.5 rounded-lg transition-colors cursor-pointer shrink-0"
                  >
                    <Download className="w-3.5 h-3.5" /> Unduh Template (.xlsx)
                  </button>
                </div>

                <ol className="grid sm:grid-cols-3 gap-2.5 text-xs">
                  <li className="bg-white rounded-xl p-3 border border-slate-200/70 text-slate-600">
                    <span className="font-bold text-indigo-700 block mb-0.5">1. Unduh Template</span>
                    Klik tombol <strong>Template Excel</strong> untuk mengunduh file berformat kolom standar beserta contoh soal PG &amp; Esai.
                  </li>
                  <li className="bg-white rounded-xl p-3 border border-slate-200/70 text-slate-600">
                    <span className="font-bold text-indigo-700 block mb-0.5">2. Isi Data Soal</span>
                    Isi pada sheet <strong>Template Soal</strong>. Jangan ubah nama header di baris pertama agar pemetaan kolom akurat.
                  </li>
                  <li className="bg-white rounded-xl p-3 border border-slate-200/70 text-slate-600">
                    <span className="font-bold text-indigo-700 block mb-0.5">3. Unggah &amp; Impor</span>
                    Klik tombol <strong>Impor Excel</strong> lalu pilih file <code className="font-mono">.xlsx</code> / <code className="font-mono">.xls</code> / <code className="font-mono">.csv</code>.
                  </li>
                </ol>

                <div className="overflow-x-auto bg-white rounded-xl border border-slate-200/70">
                  <table className="w-full text-xs text-left">
                    <thead className="bg-slate-50 text-slate-600 font-semibold border-b border-slate-200/70">
                      <tr>
                        <th className="px-3.5 py-2.5">Nama Kolom</th>
                        <th className="px-3.5 py-2.5">Ketentuan</th>
                        <th className="px-3.5 py-2.5">Cara Pengisian Data</th>
                        <th className="px-3.5 py-2.5">Contoh Isian</th>
                      </tr>
                    </thead>
                    <tbody className="divide-y divide-slate-100 text-slate-600">
                      <tr>
                        <td className="px-3.5 py-2 font-mono font-semibold text-slate-800">No Soal</td>
                        <td className="px-3.5 py-2 text-slate-500">Opsional</td>
                        <td className="px-3.5 py-2">Isi angka urut soal atau kosongkan untuk penomoran otomatis.</td>
                        <td className="px-3.5 py-2 font-mono">1</td>
                      </tr>
                      <tr>
                        <td className="px-3.5 py-2 font-mono font-semibold text-slate-800">Jenis Soal</td>
                        <td className="px-3.5 py-2 font-semibold text-rose-600">Wajib</td>
                        <td className="px-3.5 py-2">
                          Isi <code className="font-mono bg-slate-100 px-1 rounded">PG</code> atau <code className="font-mono bg-slate-100 px-1 rounded">1</code> untuk Pilihan Ganda; <code className="font-mono bg-slate-100 px-1 rounded">ESAI</code> atau <code className="font-mono bg-slate-100 px-1 rounded">2</code> untuk Esai.
                        </td>
                        <td className="px-3.5 py-2 font-mono">PG</td>
                      </tr>
                      <tr>
                        <td className="px-3.5 py-2 font-mono font-semibold text-slate-800">Pertanyaan</td>
                        <td className="px-3.5 py-2 font-semibold text-rose-600">Wajib</td>
                        <td className="px-3.5 py-2">Isi naskah soal secara lengkap (baris tanpa teks pertanyaan akan dilewati).</td>
                        <td className="px-3.5 py-2">Ibukota Jawa Timur adalah...</td>
                      </tr>
                      <tr>
                        <td className="px-3.5 py-2 font-mono font-semibold text-slate-800">Opsi A &ndash; Opsi E</td>
                        <td className="px-3.5 py-2 font-semibold text-amber-700">Wajib (PG)</td>
                        <td className="px-3.5 py-2">Isi pilihan jawaban (Opsi E boleh kosong jika hanya 4 pilihan A&ndash;D). Kosongkan untuk Esai.</td>
                        <td className="px-3.5 py-2">Surabaya</td>
                      </tr>
                      <tr>
                        <td className="px-3.5 py-2 font-mono font-semibold text-slate-800">Kunci Jawaban</td>
                        <td className="px-3.5 py-2 font-semibold text-amber-700">Wajib (PG)</td>
                        <td className="px-3.5 py-2">
                          Isi huruf <code className="font-mono bg-slate-100 px-1 rounded">A</code>&ndash;<code className="font-mono bg-slate-100 px-1 rounded">E</code> atau angka <code className="font-mono bg-slate-100 px-1 rounded">1</code>&ndash;<code className="font-mono bg-slate-100 px-1 rounded">5</code> (A=1, B=2, dst.). Kosongkan untuk Esai.
                        </td>
                        <td className="px-3.5 py-2 font-mono">B</td>
                      </tr>
                      <tr>
                        <td className="px-3.5 py-2 font-mono font-semibold text-slate-800">Pengacakan Soal</td>
                        <td className="px-3.5 py-2 text-slate-500">Opsional</td>
                        <td className="px-3.5 py-2">
                          Isi <code className="font-mono bg-slate-100 px-1 rounded">A</code> (Acak, default) atau <code className="font-mono bg-slate-100 px-1 rounded">T</code> (Urutan Tetap).
                        </td>
                        <td className="px-3.5 py-2 font-mono">A</td>
                      </tr>
                      <tr>
                        <td className="px-3.5 py-2 font-mono font-semibold text-slate-800">Acak Opsi</td>
                        <td className="px-3.5 py-2 text-slate-500">Opsional</td>
                        <td className="px-3.5 py-2">
                          Isi <code className="font-mono bg-slate-100 px-1 rounded">Y</code> (Acak opsi PG, default) atau <code className="font-mono bg-slate-100 px-1 rounded">T</code> (Tidak acak).
                        </td>
                        <td className="px-3.5 py-2 font-mono">Y</td>
                      </tr>
                      <tr>
                        <td className="px-3.5 py-2 font-mono font-semibold text-slate-800">Gambar Soal / Gambar A&ndash;E</td>
                        <td className="px-3.5 py-2 text-slate-500">Opsional</td>
                        <td className="px-3.5 py-2">Isi URL gambar atau upload gambar langsung di form Tambah/Edit Soal (tersimpan di Google Drive aplikasi utama).</td>
                        <td className="px-3.5 py-2 font-mono">https://...</td>
                      </tr>
                      <tr>
                        <td className="px-3.5 py-2 font-mono font-semibold text-slate-800">Audio / Video Soal</td>
                        <td className="px-3.5 py-2 text-slate-500">Opsional</td>
                        <td className="px-3.5 py-2">Isi nama file atau URL media pendukung jika soal menyertakan lampiran media.</td>
                        <td className="px-3.5 py-2 font-mono">audio1.mp3</td>
                      </tr>
                      <tr>
                        <td className="px-3.5 py-2 font-mono font-semibold text-slate-800">Rumus Matematika</td>
                        <td className="px-3.5 py-2 text-slate-500">Opsional</td>
                        <td className="px-3.5 py-2">
                          Pada kolom Pertanyaan atau Opsi A&ndash;E, bungkus rumus LaTeX dengan <code className="font-mono bg-slate-100 px-1 rounded">$...$</code> atau <code className="font-mono bg-slate-100 px-1 rounded">$$...$$</code> agar tampil sebagai equation.
                        </td>
                        <td className="px-3.5 py-2 font-mono">$\frac{'{a}'}{'{b}'}$</td>
                      </tr>
                    </tbody>
                  </table>
                </div>
              </div>
            )}
          </div>
        )}

        {soalList.length > 0 && (
          <div className="flex flex-wrap items-center justify-between gap-3 cbt-fade-up cbt-stagger-2">
            <div className="relative flex-1 min-w-[220px] max-w-md">
              <Search className="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" />
              <input
                type="text"
                value={soalSearch}
                onChange={(e) => setSoalSearch(e.target.value)}
                placeholder="Cari teks pertanyaan atau opsi jawaban..."
                className="w-full bg-white border border-slate-200 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100 rounded-xl pl-9 pr-3 py-2 text-xs text-slate-800 placeholder:text-slate-400 outline-none transition-all"
              />
            </div>
            <div className="flex items-center gap-1 p-1 bg-slate-100 rounded-xl">
              <button
                type="button"
                onClick={() => setSoalFilterJenis('all')}
                className={`px-3 py-1.5 text-xs font-semibold rounded-lg transition-colors whitespace-nowrap shrink-0 cursor-pointer ${
                  soalFilterJenis === 'all'
                    ? 'bg-gradient-to-r from-indigo-600 to-violet-600 text-white shadow-xs'
                    : 'text-slate-600 hover:text-slate-900'
                }`}
              >
                Semua ({soalList.length})
              </button>
              <button
                type="button"
                onClick={() => setSoalFilterJenis('1')}
                className={`px-3 py-1.5 text-xs font-semibold rounded-lg transition-colors whitespace-nowrap shrink-0 cursor-pointer ${
                  soalFilterJenis === '1'
                    ? 'bg-gradient-to-r from-sky-600 to-blue-600 text-white shadow-xs'
                    : 'text-slate-600 hover:text-slate-900'
                }`}
              >
                Pilihan Ganda ({pgCount})
              </button>
              <button
                type="button"
                onClick={() => setSoalFilterJenis('2')}
                className={`px-3 py-1.5 text-xs font-semibold rounded-lg transition-colors whitespace-nowrap shrink-0 cursor-pointer ${
                  soalFilterJenis === '2'
                    ? 'bg-gradient-to-r from-amber-500 to-orange-600 text-white shadow-xs'
                    : 'text-slate-600 hover:text-slate-900'
                }`}
              >
                Isian / Esai ({esaiCount})
              </button>
            </div>
          </div>
        )}

        {soalList.length === 0 ? (
          <div className="bg-gradient-to-br from-indigo-50/70 via-white to-sky-50/70 border border-indigo-200/70 rounded-2xl px-6 py-12 text-center cbt-fade-up">
            <p className="text-sm font-bold text-slate-800">Paket soal ini belum memiliki butir pertanyaan.</p>
            <p className="text-xs text-slate-500 mt-1">
              Klik <strong>Tambah Butir Soal</strong>, <strong>Impor Dokumen</strong>, atau <strong>Impor Excel</strong> di atas untuk mengisi soal sekaligus.
            </p>
          </div>
        ) : filteredSoalList.length === 0 ? (
          <div className="bg-slate-50/80 border border-slate-200/80 rounded-2xl px-6 py-10 text-center">
            <p className="text-sm font-semibold text-slate-700">Tidak ada butir soal yang cocok dengan filter.</p>
            <button
              type="button"
              onClick={() => {
                setSoalSearch('');
                setSoalFilterJenis('all');
              }}
              className="mt-3 inline-flex items-center gap-1.5 text-xs font-semibold text-indigo-700 bg-indigo-50 hover:bg-indigo-100 px-3.5 py-1.5 rounded-lg transition-colors cursor-pointer"
            >
              <RotateCcw className="w-3.5 h-3.5" /> Reset Filter
            </button>
          </div>
        ) : (
          <div className="space-y-3.5 cbt-fade-up cbt-stagger-2">
            {filteredSoalList.map((s) => {
              const isPg = Number(s.XJenisSoal || 1) === 1;
              return (
                <div
                  key={s.Urut}
                  className={`bg-white rounded-2xl border overflow-hidden transition-all duration-200 hover:shadow-sm ${
                    isPg
                      ? 'border-indigo-200/80 hover:border-indigo-300'
                      : 'border-amber-200/80 hover:border-amber-300'
                  }`}
                >
                  <div
                    className={`px-4 py-2.5 border-b flex flex-wrap items-center justify-between gap-2 ${
                      isPg
                        ? 'bg-gradient-to-r from-indigo-50/90 via-sky-50/60 to-white border-indigo-100'
                        : 'bg-gradient-to-r from-amber-50/90 via-orange-50/60 to-white border-amber-100'
                    }`}
                  >
                    <div className="flex flex-wrap items-center gap-x-2.5 gap-y-1 text-xs">
                      <span
                        className={`inline-flex items-center justify-center px-2.5 py-1 rounded-lg font-mono font-bold text-white tabular-nums shadow-2xs ${
                          isPg
                            ? 'bg-gradient-to-br from-indigo-600 to-violet-600'
                            : 'bg-gradient-to-br from-amber-500 to-orange-600'
                        }`}
                      >
                        No. {s.XNomerSoal}
                      </span>
                      <span className={`font-bold ${isPg ? 'text-indigo-900' : 'text-amber-900'}`}>
                        {isPg ? 'Pilihan Ganda' : 'Esai / Isian'}
                      </span>
                      <span className="text-slate-300" aria-hidden="true">&middot;</span>
                      <span className="text-slate-600">{s.XAcakSoal === 'A' ? 'Acak' : 'Urutan Tetap'}</span>
                      {isPg && (
                        <>
                          <span className="text-slate-300" aria-hidden="true">&middot;</span>
                          <span className="font-bold text-emerald-700">
                            Kunci Opsi {String.fromCharCode(64 + Number(s.XKunciJawaban || 1))} ({s.XKunciJawaban})
                          </span>
                        </>
                      )}
                    </div>
                    <div className="flex items-center gap-1 shrink-0">
                      <button
                        type="button"
                        onClick={() => {
                          setSoalFormError('');
                          setEditingSoal(s);
                        }}
                        className="inline-flex items-center gap-1 px-2.5 py-1.5 text-xs font-semibold text-indigo-700 bg-white hover:bg-indigo-50 border border-indigo-200/80 rounded-lg transition-colors cursor-pointer"
                        title="Edit soal"
                      >
                        <Edit3 className="w-3.5 h-3.5" /> Edit
                      </button>
                      <button
                        type="button"
                        onClick={() =>
                          setDeleteConfirm({
                            title: 'Hapus Butir Soal',
                            itemName: `Soal No. ${s.XNomerSoal ?? ''} (${s.XJenisSoal === 2 ? 'Esai' : 'Pilihan Ganda'})`,
                            message: 'Apakah Anda yakin ingin menghapus butir soal ini dari paket bank soal?',
                            onConfirm: async () => {
                              await handleDeleteSoal(s.Urut);
                            },
                          })
                        }
                        className="p-1.5 text-slate-400 hover:text-rose-600 hover:bg-rose-50 rounded-lg transition-colors cursor-pointer"
                        title="Hapus soal"
                      >
                        <Trash2 className="w-4 h-4" />
                      </button>
                    </div>
                  </div>

                  <div className="p-4 md:p-5">
                    <div className="text-sm text-slate-900 leading-relaxed whitespace-pre-wrap">
                      <MathText text={s.XTanya} />
                    </div>
                    {s.XGambarTanya && (
                      <div className="mt-3">
                        {isPreviewableImageUrl(resolveMediaAssetUrl(s.XGambarTanya)) ? (
                          <img
                            src={resolveMediaAssetUrl(s.XGambarTanya)}
                            alt={`Gambar soal ${s.XNomerSoal}`}
                            referrerPolicy="no-referrer"
                            className="max-h-40 max-w-full rounded-xl border border-slate-200 bg-white object-contain"
                          />
                        ) : (
                          <span className="inline-flex items-center gap-1.5 text-xs bg-sky-50 border border-sky-200 text-sky-800 px-2.5 py-1 rounded-lg font-mono">
                            {s.XGambarTanya}
                          </span>
                        )}
                      </div>
                    )}
                    {isPg && (
                      <div className="grid sm:grid-cols-2 gap-2.5 mt-3.5 text-xs">
                        {[1, 2, 3, 4, 5].map((n) => {
                          const txt = (s as any)[`XJawab${n}`];
                          const img = (s as any)[`XGambarJawab${n}`];
                          if (!txt && !img) return null;
                          const isKey = String(s.XKunciJawaban) === String(n);
                          return (
                            <div
                              key={n}
                              className={`flex flex-col gap-1.5 px-3 py-2 rounded-xl border transition-colors ${
                                isKey
                                  ? 'bg-emerald-50/90 border-emerald-200 text-emerald-900 font-semibold'
                                  : 'bg-slate-50/70 border-slate-200/70 text-slate-700'
                              }`}
                            >
                              <span className="leading-relaxed flex items-start gap-1.5">
                                <span
                                  className={`font-mono font-bold shrink-0 ${
                                    isKey ? 'text-emerald-700' : 'text-indigo-700'
                                  }`}
                                >
                                  {String.fromCharCode(64 + n)}.
                                </span>
                                <span className="flex-1">
                                  {txt ? <MathText text={txt} /> : img ? '(Lampiran gambar)' : ''}
                                </span>
                                {isKey && <CheckCircle2 className="w-3.5 h-3.5 text-emerald-600 shrink-0 mt-0.5" />}
                              </span>
                              {img &&
                                (isPreviewableImageUrl(resolveMediaAssetUrl(img)) ? (
                                  <img
                                    src={resolveMediaAssetUrl(img)}
                                    alt={`Gambar opsi ${String.fromCharCode(64 + n)}`}
                                    referrerPolicy="no-referrer"
                                    className="max-h-24 max-w-[200px] rounded-lg border border-slate-200 bg-white object-contain"
                                  />
                                ) : (
                                  <span className="font-mono text-[11px] text-sky-700">{img}</span>
                                ))}
                            </div>
                          );
                        })}
                      </div>
                    )}
                  </div>
                </div>
              );
            })}
          </div>
        )}

        {/* Add/Edit Question Modal */}
        {editingSoal && (
          <div className="fixed inset-0 bg-slate-900/40 backdrop-blur-[2px] flex items-center justify-center p-4 z-50">
            <form
              onSubmit={handleSaveSoal}
              className="bg-white rounded-2xl shadow-xl max-w-3xl w-full max-h-[90vh] flex flex-col overflow-hidden"
            >
              <div className="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                <h3 className="font-bold text-base text-slate-900 font-display">
                  {editingSoal.Urut ? `Edit Soal No. ${editingSoal.XNomerSoal}` : 'Tambah Butir Soal Baru'}
                </h3>
                <button
                  type="button"
                  onClick={() => {
                    setSoalFormError('');
                    setEditingSoal(null);
                  }}
                  className="p-1.5 text-slate-400 hover:text-slate-700 hover:bg-slate-100 rounded-lg transition-colors cursor-pointer"
                >
                  <X className="w-4 h-4" />
                </button>
              </div>
              <div className="p-6 space-y-4 overflow-y-auto flex-1">
                {soalFormError && (
                  <div className="rounded-xl px-4 py-2.5 text-xs font-medium bg-rose-50 border border-rose-200 text-rose-700 flex items-center gap-2">
                    <AlertCircle className="w-4 h-4 shrink-0" />
                    <span>{soalFormError}</span>
                  </div>
                )}
                {selectedTypeIsFull && (
                  <div className="rounded-xl px-4 py-2.5 text-xs font-medium bg-amber-50 border border-amber-200 text-amber-800 flex items-center gap-2">
                    <AlertCircle className="w-4 h-4 shrink-0" />
                    <span>
                      Batas soal {editingJenis === 1 ? `PG (${pgCount}/${pgLimit})` : `Isian (${esaiCount}/${esaiLimit})`} sudah tercapai pada paket ini. Pilih jenis soal lain atau ubah batas paket.
                    </span>
                  </div>
                )}
                <div className="grid grid-cols-1 sm:grid-cols-3 gap-3">
                  <div>
                    <label className={labelCls}>Jenis Soal</label>
                    <select
                      value={editingSoal.XJenisSoal || 1}
                      onChange={(e) => {
                        setSoalFormError('');
                        setEditingSoal({ ...editingSoal, XJenisSoal: Number(e.target.value) });
                      }}
                      className={inputCls}
                    >
                      <option value={1}>Pilihan Ganda</option>
                      <option value={2}>Esai / Uraian</option>
                    </select>
                  </div>
                  <div>
                    <label className={labelCls}>Pengacakan</label>
                    <select
                      value={editingSoal.XAcakSoal || 'A'}
                      onChange={(e) => setEditingSoal({ ...editingSoal, XAcakSoal: e.target.value as 'A' | 'T' })}
                      className={inputCls}
                    >
                      <option value="A">Acak</option>
                      <option value="T">Urutan Tetap</option>
                    </select>
                  </div>
                  <div>
                    <label className={labelCls}>Kunci Jawaban</label>
                    <select
                      value={editingSoal.XKunciJawaban || '1'}
                      onChange={(e) => setEditingSoal({ ...editingSoal, XKunciJawaban: e.target.value })}
                      className={inputCls}
                    >
                      <option value="1">Opsi 1 (A)</option>
                      <option value="2">Opsi 2 (B)</option>
                      <option value="3">Opsi 3 (C)</option>
                      <option value="4">Opsi 4 (D)</option>
                      <option value="5">Opsi 5 (E)</option>
                    </select>
                  </div>
                </div>
                <div className="space-y-2">
                  <div className="flex flex-wrap items-center justify-between gap-2">
                    <label className="text-xs font-medium text-slate-600">Teks Pertanyaan</label>
                    <button
                      type="button"
                      onClick={() =>
                        setMathTarget({
                          field: 'XTanya',
                          label: editingSoal.Urut
                            ? `Pertanyaan Soal No. ${editingSoal.XNomerSoal}`
                            : 'Teks Pertanyaan',
                        })
                      }
                      className="inline-flex items-center gap-1.5 text-[11px] font-semibold text-indigo-700 bg-indigo-50 hover:bg-indigo-100 border border-indigo-200 px-2.5 py-1.5 rounded-lg transition-colors cursor-pointer whitespace-nowrap"
                    >
                      <Sigma className="w-3.5 h-3.5" /> Sisipkan Rumus (Equation)
                    </button>
                  </div>
                  <textarea
                    ref={questionRef}
                    rows={4}
                    value={editingSoal.XTanya || ''}
                    onChange={(e) => setEditingSoal({ ...editingSoal, XTanya: e.target.value })}
                    placeholder="Tuliskan pertanyaan... Gunakan tombol Sisipkan Rumus atau tulis $...$ untuk rumus matematika."
                    className={inputCls}
                    required
                  />
                  {hasMathFormula(editingSoal.XTanya) && (
                    <div className="bg-indigo-50/50 border border-indigo-200/80 rounded-xl px-4 py-3 space-y-1">
                      <div className="text-[11px] font-semibold text-indigo-700">
                        Pratinjau Tampilan Soal (Equation)
                      </div>
                      <div className="text-sm text-slate-900 leading-relaxed whitespace-pre-wrap">
                        <MathText text={editingSoal.XTanya} />
                      </div>
                    </div>
                  )}
                </div>

                <CbtImageInput
                  label="Gambar Soal (masuk ke Google Drive aplikasi utama)"
                  value={editingSoal.XGambarTanya || ''}
                  onChange={(url) => setEditingSoal((prev) => (prev ? { ...prev, XGambarTanya: url } : prev))}
                  filePrefix={`cbt_${selectedKode}_soal_${editingSoal.XNomerSoal || 'baru'}`}
                  onUploaded={onRefresh}
                />

                {(editingSoal.XJenisSoal || 1) === 1 && (
                  <div className="space-y-3">
                    <div className="text-xs font-bold text-slate-700 pt-1">
                      Pilihan Jawaban, Rumus &amp; Gambar Opsi A&ndash;E
                    </div>
                    <div className="grid sm:grid-cols-2 gap-3">
                      {[1, 2, 3, 4, 5].map((n) => {
                        const letter = String.fromCharCode(64 + n);
                        const fieldKey = `XJawab${n}` as
                          | 'XJawab1'
                          | 'XJawab2'
                          | 'XJawab3'
                          | 'XJawab4'
                          | 'XJawab5';
                        const optVal = String((editingSoal as any)[fieldKey] || '');
                        return (
                          <div
                            key={n}
                            className="bg-slate-50/70 border border-slate-200/80 rounded-xl p-3.5 space-y-2.5"
                          >
                            <div className="space-y-1.5">
                              <div className="flex items-center justify-between gap-2">
                                <label className="text-xs font-medium text-slate-600">
                                  Opsi {letter} ({n})
                                </label>
                                <button
                                  type="button"
                                  onClick={() =>
                                    setMathTarget({ field: fieldKey, label: `Opsi ${letter}` })
                                  }
                                  className="inline-flex items-center gap-1 text-[11px] font-semibold text-indigo-700 bg-indigo-50 hover:bg-indigo-100 border border-indigo-200 px-2 py-1 rounded-lg transition-colors cursor-pointer whitespace-nowrap"
                                  title={`Sisipkan rumus matematika ke Opsi ${letter}`}
                                >
                                  <Sigma className="w-3 h-3" /> Rumus
                                </button>
                              </div>
                              <input
                                ref={(el) => {
                                  optionRefs.current[n] = el;
                                }}
                                type="text"
                                value={optVal}
                                onChange={(e) =>
                                  setEditingSoal({ ...editingSoal, [fieldKey]: e.target.value })
                                }
                                placeholder={`Jawaban opsi ${letter} (mendukung rumus $...$)`}
                                className={`${inputCls} bg-white`}
                              />
                              {hasMathFormula(optVal) && (
                                <div className="bg-white border border-indigo-200/80 rounded-lg px-2.5 py-1.5 text-xs text-slate-900 overflow-x-auto">
                                  <MathText text={optVal} />
                                </div>
                              )}
                            </div>
                            <CbtImageInput
                              label={`Gambar Opsi ${letter}`}
                              value={(editingSoal as any)[`XGambarJawab${n}`] || ''}
                              onChange={(url) =>
                                setEditingSoal((prev) =>
                                  prev ? { ...prev, [`XGambarJawab${n}`]: url } : prev
                                )
                              }
                              filePrefix={`cbt_${selectedKode}_opsi${letter}`}
                              compact
                              onUploaded={onRefresh}
                            />
                          </div>
                        );
                      })}
                    </div>
                  </div>
                )}
              </div>
              <div className="px-6 py-4 bg-slate-50/70 border-t border-slate-100 flex justify-end gap-2.5">
                <button
                  type="button"
                  onClick={() => {
                    setSoalFormError('');
                    setEditingSoal(null);
                  }}
                  className="px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-200/70 rounded-xl transition-colors cursor-pointer"
                >
                  Batal
                </button>
                <button type="submit" className={primaryBtnCls}>
                  Simpan Soal
                </button>
              </div>
            </form>
          </div>
        )}

        <MathEquationModal
          open={Boolean(mathTarget)}
          targetLabel={mathTarget?.label || ''}
          onClose={() => setMathTarget(null)}
          onInsert={insertFormulaIntoTarget}
        />

        {renderPaketLimitsModal()}
        {renderDeleteModal()}
      </div>
    );
  }

  // DAFTAR PAKET SOAL
  const totalPgAll = paketsoal.reduce((acc, p) => acc + Number(p.XPilGanda || 0), 0);
  const totalEsaiAll = paketsoal.reduce((acc, p) => acc + Number(p.XEsai || 0), 0);
  const activePaketCount = paketsoal.filter((p) => (p.XStatusSoal || 'Y') === 'Y').length;
  const uniqueMapelCount = new Set(paketsoal.map((p) => p.XKodeMapel).filter(Boolean)).size;

  const filteredPaketSoal = paketsoal.filter((p) => {
    const isAktif = (p.XStatusSoal || 'Y') === 'Y';
    if (paketFilterStatus === 'active' && !isAktif) return false;
    if (paketFilterStatus === 'inactive' && isAktif) return false;
    if (paketFilterMapel !== 'ALL' && p.XKodeMapel !== paketFilterMapel) return false;
    const q = paketSearch.trim().toLowerCase();
    if (!q) return true;
    const mapelNama = mapel.find((m) => m.XKodeMapel === p.XKodeMapel)?.XNamaMapel || '';
    return [p.XKodeSoal, p.XPaketSoal, p.XKodeMapel, mapelNama, p.XKodeKelas]
      .filter(Boolean)
      .join(' ')
      .toLowerCase()
      .includes(q);
  });

  const paketCardThemes = [
    {
      card: 'bg-gradient-to-br from-indigo-50/75 via-white to-violet-50/60 border-indigo-200/80 hover:border-indigo-300',
      icon: 'from-indigo-600 to-violet-600',
      code: 'text-indigo-700',
      btn: 'from-indigo-600 to-violet-600 hover:from-indigo-700 hover:to-violet-700',
      pgBar: 'from-indigo-600 to-violet-500',
      esaiBar: 'from-emerald-500 to-teal-500',
    },
    {
      card: 'bg-gradient-to-br from-emerald-50/75 via-white to-teal-50/60 border-emerald-200/80 hover:border-emerald-300',
      icon: 'from-emerald-600 to-teal-600',
      code: 'text-emerald-700',
      btn: 'from-emerald-600 to-teal-600 hover:from-emerald-700 hover:to-teal-700',
      pgBar: 'from-emerald-500 to-teal-500',
      esaiBar: 'from-sky-500 to-indigo-500',
    },
    {
      card: 'bg-gradient-to-br from-amber-50/75 via-white to-orange-50/60 border-amber-200/80 hover:border-amber-300',
      icon: 'from-amber-500 to-orange-600',
      code: 'text-amber-700',
      btn: 'from-amber-500 to-orange-600 hover:from-amber-600 hover:to-orange-700',
      pgBar: 'from-amber-500 to-orange-500',
      esaiBar: 'from-violet-500 to-purple-500',
    },
    {
      card: 'bg-gradient-to-br from-sky-50/75 via-white to-cyan-50/60 border-sky-200/80 hover:border-sky-300',
      icon: 'from-sky-500 to-blue-600',
      code: 'text-sky-700',
      btn: 'from-sky-600 to-blue-600 hover:from-sky-700 hover:to-blue-700',
      pgBar: 'from-sky-500 to-blue-500',
      esaiBar: 'from-amber-500 to-orange-500',
    },
  ];

  return (
    <div className="space-y-5">
      {/* Colorful Animated Hero Banner */}
      <div className="relative overflow-hidden rounded-2xl bg-gradient-to-br from-violet-600 via-indigo-600 to-sky-500 cbt-animated-gradient text-white p-5 md:p-6 shadow-md cbt-fade-up">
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
          <div className="min-w-0 space-y-1">
            <h3 className="text-xl md:text-2xl font-extrabold tracking-tight font-display text-white">
              Bank Soal &amp; Manajemen Paket
            </h3>
            <p className="text-xs md:text-sm text-indigo-50/95 tabular-nums flex flex-wrap items-center gap-x-2 gap-y-0.5">
              <span>{paketsoal.length} paket soal</span>
              <span aria-hidden="true">&middot;</span>
              <span>{totalPgAll} pilihan ganda</span>
              <span aria-hidden="true">&middot;</span>
              <span>{totalEsaiAll} isian / esai</span>
              <span aria-hidden="true">&middot;</span>
              <span>{uniqueMapelCount} mata pelajaran</span>
            </p>
          </div>
          <div className="flex flex-wrap items-center gap-2.5 shrink-0">
            <button
              type="button"
              onClick={() => {
                setShowCreatePaket(true);
                window.requestAnimationFrame(() => createKodeInputRef.current?.focus());
              }}
              className="inline-flex items-center justify-center gap-1.5 bg-white hover:bg-indigo-50 text-indigo-700 text-xs font-bold px-4 py-2.5 rounded-xl shadow-sm transition-all duration-200 hover:-translate-y-0.5 whitespace-nowrap shrink-0 cursor-pointer"
            >
              <Plus className="w-4 h-4" />
              <span>Buat Paket Baru</span>
            </button>
          </div>
        </div>
      </div>

      {/* 4-Column Jewel-Toned Animated Summary Strip */}
      <div className="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-3.5">
        <button
          type="button"
          onClick={() => setPaketFilterStatus('all')}
          className="group text-left bg-gradient-to-br from-violet-50 via-purple-50 to-indigo-100/80 hover:from-violet-100/90 hover:to-indigo-100 p-4 rounded-2xl border border-violet-200/80 hover:border-violet-300 shadow-xs hover:shadow-md transition-all duration-200 hover:-translate-y-1 cursor-pointer cbt-fade-up cbt-stagger-1"
        >
          <div className="flex items-center justify-between mb-2.5">
            <span className="w-9 h-9 rounded-xl bg-gradient-to-br from-violet-600 to-indigo-600 text-white shadow-sm flex items-center justify-center transition-transform duration-200 group-hover:scale-110 group-hover:-rotate-3">
              <Layers className="w-4 h-4" />
            </span>
            <span className="text-2xl font-extrabold text-violet-950 font-display tabular-nums">
              {paketsoal.length}
            </span>
          </div>
          <div className="text-xs font-bold text-violet-900">Paket Bank Soal</div>
          <div className="text-[11px] text-violet-700/85 mt-0.5 tabular-nums">
            {activePaketCount} aktif &middot; {paketsoal.length - activePaketCount} nonaktif
          </div>
          <div className="mt-3 h-1.5 w-full rounded-full bg-violet-200/70 overflow-hidden">
            <div
              className="h-full rounded-full bg-gradient-to-r from-violet-600 to-indigo-500 cbt-bar-grow"
              style={{ width: `${paketsoal.length > 0 ? Math.max(15, Math.round((activePaketCount / paketsoal.length) * 100)) : 20}%` }}
            />
          </div>
        </button>

        <div className="bg-gradient-to-br from-sky-50 via-blue-50 to-indigo-100/70 p-4 rounded-2xl border border-sky-200/80 shadow-xs cbt-fade-up cbt-stagger-2">
          <div className="flex items-center justify-between mb-2.5">
            <span className="w-9 h-9 rounded-xl bg-gradient-to-br from-sky-500 to-blue-600 text-white shadow-sm flex items-center justify-center">
              <ListChecks className="w-4 h-4" />
            </span>
            <span className="text-2xl font-extrabold text-sky-950 font-display tabular-nums">
              {totalPgAll}
            </span>
          </div>
          <div className="text-xs font-bold text-sky-900">Soal Pilihan Ganda</div>
          <div className="text-[11px] text-sky-700/85 mt-0.5 tabular-nums">
            Tersedia pada {paketsoal.filter((p) => Number(p.XPilGanda || 0) > 0).length} paket
          </div>
          <div className="mt-3 h-1.5 w-full rounded-full bg-sky-200/70 overflow-hidden">
            <div
              className="h-full rounded-full bg-gradient-to-r from-sky-500 to-blue-600 cbt-bar-grow"
              style={{ width: `${totalPgAll > 0 ? 100 : 18}%` }}
            />
          </div>
        </div>

        <div className="bg-gradient-to-br from-amber-50 via-orange-50 to-rose-100/70 p-4 rounded-2xl border border-amber-200/80 shadow-xs cbt-fade-up cbt-stagger-3">
          <div className="flex items-center justify-between mb-2.5">
            <span className="w-9 h-9 rounded-xl bg-gradient-to-br from-amber-500 to-orange-600 text-white shadow-sm flex items-center justify-center">
              <PenLine className="w-4 h-4" />
            </span>
            <span className="text-2xl font-extrabold text-amber-950 font-display tabular-nums">
              {totalEsaiAll}
            </span>
          </div>
          <div className="text-xs font-bold text-amber-900">Soal Isian / Esai</div>
          <div className="text-[11px] text-amber-800/85 mt-0.5 tabular-nums">
            Tersedia pada {paketsoal.filter((p) => Number(p.XEsai || 0) > 0).length} paket
          </div>
          <div className="mt-3 h-1.5 w-full rounded-full bg-amber-200/70 overflow-hidden">
            <div
              className="h-full rounded-full bg-gradient-to-r from-amber-500 to-orange-500 cbt-bar-grow"
              style={{ width: `${totalEsaiAll > 0 ? 100 : 18}%` }}
            />
          </div>
        </div>

        <div className="bg-gradient-to-br from-emerald-50 via-teal-50 to-cyan-100/80 p-4 rounded-2xl border border-emerald-200/80 shadow-xs cbt-fade-up cbt-stagger-4">
          <div className="flex items-center justify-between mb-2.5">
            <span className="w-9 h-9 rounded-xl bg-gradient-to-br from-emerald-500 to-teal-600 text-white shadow-sm flex items-center justify-center">
              <BookOpen className="w-4 h-4" />
            </span>
            <span className="text-2xl font-extrabold text-emerald-950 font-display tabular-nums">
              {totalPgAll + totalEsaiAll}
            </span>
          </div>
          <div className="text-xs font-bold text-emerald-900">Total Butir Soal</div>
          <div className="text-[11px] text-emerald-700/85 mt-0.5 tabular-nums">
            Mencakup {uniqueMapelCount} mata pelajaran
          </div>
          <div className="mt-3 h-1.5 w-full rounded-full bg-emerald-200/70 overflow-hidden">
            <div
              className="h-full rounded-full bg-gradient-to-r from-emerald-500 to-teal-500 cbt-bar-grow"
              style={{ width: `${totalPgAll + totalEsaiAll > 0 ? 100 : 18}%` }}
            />
          </div>
        </div>
      </div>

      {/* Colorful Collapsible Create Paket Form */}
      <div className="bg-gradient-to-br from-white via-indigo-50/35 to-sky-50/35 border border-indigo-200/80 rounded-2xl overflow-hidden cbt-fade-up cbt-stagger-2">
        <div className="px-5 py-3.5 bg-gradient-to-r from-indigo-50/90 via-violet-50/60 to-sky-50/70 border-b border-indigo-100 flex flex-wrap items-center justify-between gap-2">
          <div className="flex items-center gap-2.5">
            <span className="w-8 h-8 rounded-xl bg-gradient-to-br from-indigo-600 to-violet-600 text-white flex items-center justify-center shadow-xs shrink-0">
              <Plus className="w-4 h-4" />
            </span>
            <div>
              <h4 className="text-sm font-bold text-slate-900 font-display">Buat Paket Bank Soal Baru</h4>
              <p className="text-[11px] text-slate-500">Atur identitas paket, kelas sasaran, dan batas soal PG / Isian.</p>
            </div>
          </div>
          <button
            type="button"
            onClick={() => setShowCreatePaket((v) => !v)}
            className="inline-flex items-center gap-1 text-xs font-semibold text-indigo-700 bg-white hover:bg-indigo-50 border border-indigo-200 px-3 py-1.5 rounded-xl transition-colors whitespace-nowrap shrink-0 cursor-pointer"
          >
            <span>{showCreatePaket ? 'Sembunyikan' : 'Tampilkan Form'}</span>
            {showCreatePaket ? <ChevronUp className="w-3.5 h-3.5" /> : <ChevronDown className="w-3.5 h-3.5" />}
          </button>
        </div>

        {showCreatePaket && (
          <form onSubmit={handleAddPaket} className="p-5 space-y-3.5">
            <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3 items-end">
              <div>
                <label className={labelCls}>Kode Bank Soal</label>
                <input
                  ref={createKodeInputRef}
                  type="text"
                  value={newPaket.XKodeSoal}
                  onChange={(e) => setNewPaket({ ...newPaket, XKodeSoal: e.target.value.toUpperCase() })}
                  placeholder="MTK-X-01"
                  className={`${inputCls} bg-white`}
                  required
                />
              </div>
              <div>
                <label className={labelCls}>Nama Paket Soal</label>
                <input
                  type="text"
                  value={newPaket.XPaketSoal}
                  onChange={(e) => setNewPaket({ ...newPaket, XPaketSoal: e.target.value })}
                  placeholder="STS Matematika Kelas X"
                  className={`${inputCls} bg-white`}
                  required
                />
              </div>
              <div>
                <label className={labelCls}>Mata Pelajaran</label>
                <select
                  value={newPaket.XKodeMapel}
                  onChange={(e) => setNewPaket({ ...newPaket, XKodeMapel: e.target.value })}
                  className={`${inputCls} bg-white`}
                >
                  {mapel.map((m) => (
                    <option key={m.Urut} value={m.XKodeMapel}>
                      {m.XNamaMapel}
                    </option>
                  ))}
                </select>
              </div>
              <div>
                <label className={labelCls}>Tingkat Kelas</label>
                <select
                  value={activePaketTingkat}
                  onChange={(e) => {
                    setPaketTingkat(e.target.value);
                    setSelectedPaketKelas([]);
                    setPaketKelasError('');
                    setPaketKelasPickerOpen(false);
                  }}
                  className={`${inputCls} bg-white`}
                  required
                >
                  {paketTingkatList.length === 0 && (
                    <option value="" disabled>
                      Belum ada tingkat
                    </option>
                  )}
                  {paketTingkatList.map((lvl) => (
                    <option key={lvl} value={lvl}>
                      {lvl}
                    </option>
                  ))}
                </select>
              </div>
              <div className="relative" ref={paketKelasPickerRef}>
                <label className={labelCls}>Kelas Sasaran</label>
                <button
                  type="button"
                  disabled={!activePaketTingkat || paketKelasOptions.length === 0}
                  onClick={() => {
                    setPaketKelasPickerOpen((open) => !open);
                    setPaketKelasError('');
                  }}
                  className={`${inputCls} bg-white flex items-center justify-between gap-2 text-left cursor-pointer disabled:opacity-60 disabled:cursor-not-allowed ${
                    paketKelasError ? 'border-rose-400 bg-rose-50/40' : ''
                  }`}
                >
                  <span
                    className={`truncate ${
                      validSelectedPaketKelas.length === 0 ? 'text-slate-400' : 'text-slate-800 font-medium'
                    }`}
                  >
                    {validSelectedPaketKelas.length === 0
                      ? activePaketTingkat
                        ? `Pilih Kelas (${activePaketTingkat})`
                        : 'Pilih Tingkat dulu'
                      : paketKelasOptions.length > 0 &&
                          validSelectedPaketKelas.length === paketKelasOptions.length
                        ? `Semua Kelas ${activePaketTingkat} (${validSelectedPaketKelas.length})`
                        : validSelectedPaketKelas.length === 1
                          ? getKelasDisplayName(validSelectedPaketKelas[0])
                          : `${validSelectedPaketKelas.length} kelas dipilih`}
                  </span>
                  <ChevronDown
                    className={`w-4 h-4 text-slate-400 shrink-0 transition-transform ${
                      paketKelasPickerOpen ? 'rotate-180' : ''
                    }`}
                  />
                </button>

                {paketKelasPickerOpen && (
                  <div className="absolute z-40 left-0 right-0 mt-1.5 min-w-[220px] bg-white border border-slate-200 rounded-xl shadow-lg overflow-hidden">
                    {paketKelasOptions.length > 0 && (
                      <div className="flex items-center justify-between gap-2 px-3 py-2 bg-slate-50 border-b border-slate-100 text-[11px] font-semibold">
                        <button
                          type="button"
                          onClick={() => {
                            setSelectedPaketKelas(paketKelasOptions.map((k) => k.XKodeKelas));
                            setPaketKelasError('');
                          }}
                          className="text-indigo-600 hover:text-indigo-700 cursor-pointer"
                        >
                          Pilih Semua ({activePaketTingkat})
                        </button>
                        <button
                          type="button"
                          onClick={() => setSelectedPaketKelas([])}
                          className="text-slate-500 hover:text-rose-600 cursor-pointer"
                        >
                          Reset
                        </button>
                      </div>
                    )}
                    <div className="max-h-56 overflow-y-auto py-1">
                      {paketKelasOptions.length === 0 ? (
                        <div className="px-3 py-3 text-xs text-slate-400 text-center">
                          Belum ada kelas pada tingkat ini
                        </div>
                      ) : (
                        paketKelasOptions.map((k) => {
                          const checked = validSelectedPaketKelas.includes(k.XKodeKelas);
                          return (
                            <button
                              key={k.Urut}
                              type="button"
                              onClick={() => {
                                setPaketKelasError('');
                                setSelectedPaketKelas((prev) =>
                                  prev.includes(k.XKodeKelas)
                                    ? prev.filter((item) => item !== k.XKodeKelas)
                                    : [...prev, k.XKodeKelas]
                                );
                              }}
                              className={`w-full flex items-center gap-2.5 px-3 py-2 text-left text-xs transition-colors cursor-pointer ${
                                checked
                                  ? 'bg-indigo-50/70 text-indigo-800 font-semibold'
                                  : 'text-slate-700 hover:bg-slate-50'
                              }`}
                            >
                              <span
                                className={`w-4 h-4 rounded-md border flex items-center justify-center shrink-0 transition-colors ${
                                  checked
                                    ? 'bg-indigo-600 border-indigo-600 text-white'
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
              <button
                type="submit"
                className="inline-flex items-center justify-center gap-1.5 bg-gradient-to-r from-indigo-600 to-violet-600 hover:from-indigo-700 hover:to-violet-700 text-white text-sm font-semibold px-4 py-2 rounded-xl shadow-xs transition-all duration-200 whitespace-nowrap shrink-0 cursor-pointer"
              >
                <Plus className="w-4 h-4" /> Buat Paket
              </button>
            </div>

            <div className="grid grid-cols-1 md:grid-cols-2 gap-3 pt-1">
              <div className="bg-gradient-to-br from-amber-50/80 to-orange-50/50 border border-amber-200/80 rounded-xl p-3">
                <div className="text-[11px] font-bold text-amber-950 mb-2">
                  Batas Soal Terbuat (Maks) <span className="font-normal text-amber-800/80">&mdash; kosongkan jika tanpa batas</span>
                </div>
                <div className="grid grid-cols-2 gap-2.5">
                  <div>
                    <label className={labelCls}>PG Terbuat (Maks)</label>
                    <input
                      type="number"
                      min={0}
                      value={newPaket.XBatasPilGanda}
                      onChange={(e) => setNewPaket({ ...newPaket, XBatasPilGanda: e.target.value })}
                      placeholder="Tanpa batas"
                      className={`${inputCls} bg-white tabular-nums`}
                    />
                  </div>
                  <div>
                    <label className={labelCls}>Isian Terbuat (Maks)</label>
                    <input
                      type="number"
                      min={0}
                      value={newPaket.XBatasEsai}
                      onChange={(e) => setNewPaket({ ...newPaket, XBatasEsai: e.target.value })}
                      placeholder="Tanpa batas"
                      className={`${inputCls} bg-white tabular-nums`}
                    />
                  </div>
                </div>
              </div>

              <div className="bg-gradient-to-br from-emerald-50/80 to-teal-50/50 border border-emerald-200/80 rounded-xl p-3">
                <div className="text-[11px] font-bold text-emerald-950 mb-2">
                  Batas Soal Ditampilkan (Ujian) <span className="font-normal text-emerald-800/80">&mdash; kosongkan untuk tampil semua</span>
                </div>
                <div className="grid grid-cols-2 gap-2.5">
                  <div>
                    <label className={labelCls}>PG Ditampilkan</label>
                    <input
                      type="number"
                      min={0}
                      value={newPaket.XTampilPilGanda}
                      onChange={(e) => setNewPaket({ ...newPaket, XTampilPilGanda: e.target.value })}
                      placeholder="Semua"
                      className={`${inputCls} bg-white tabular-nums`}
                    />
                  </div>
                  <div>
                    <label className={labelCls}>Isian Ditampilkan</label>
                    <input
                      type="number"
                      min={0}
                      value={newPaket.XTampilEsai}
                      onChange={(e) => setNewPaket({ ...newPaket, XTampilEsai: e.target.value })}
                      placeholder="Semua"
                      className={`${inputCls} bg-white tabular-nums`}
                    />
                  </div>
                </div>
              </div>
            </div>

            {paketKelasError && (
              <p className="text-xs font-medium text-rose-600">{paketKelasError}</p>
            )}

            {validSelectedPaketKelas.length > 0 && (
              <div className="flex flex-wrap items-center gap-1.5">
                <span className="text-[11px] font-medium text-slate-500 mr-1">
                  Target tingkat {activePaketTingkat} ({validSelectedPaketKelas.length} kelas):
                </span>
                {validSelectedPaketKelas.map((code) => (
                  <span
                    key={code}
                    className="inline-flex items-center gap-1 bg-indigo-50 text-indigo-700 border border-indigo-200/80 px-2.5 py-0.5 rounded-lg text-xs font-medium"
                  >
                    {getKelasDisplayName(code)}
                    <button
                      type="button"
                      onClick={() =>
                        setSelectedPaketKelas((prev) => prev.filter((item) => item !== code))
                      }
                      className="text-indigo-400 hover:text-rose-600 transition-colors cursor-pointer"
                      title={`Hapus ${getKelasDisplayName(code)}`}
                    >
                      <X className="w-3 h-3" />
                    </button>
                  </span>
                ))}
              </div>
            )}
          </form>
        )}
      </div>

      {/* Search & Filter Toolbar */}
      <div className="flex flex-wrap items-center justify-between gap-3 cbt-fade-up cbt-stagger-3">
        <div className="flex flex-wrap items-center gap-2.5 flex-1 min-w-[240px]">
          <div className="relative flex-1 min-w-[200px] max-w-sm">
            <Search className="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" />
            <input
              type="text"
              value={paketSearch}
              onChange={(e) => setPaketSearch(e.target.value)}
              placeholder="Cari kode atau nama paket soal..."
              className="w-full bg-white border border-slate-200 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100 rounded-xl pl-9 pr-3 py-2 text-xs text-slate-800 placeholder:text-slate-400 outline-none transition-all"
            />
          </div>
          <select
            value={paketFilterMapel}
            onChange={(e) => setPaketFilterMapel(e.target.value)}
            className="bg-white border border-slate-200 focus:border-indigo-500 rounded-xl px-3 py-2 text-xs font-medium text-slate-700 outline-none"
          >
            <option value="ALL">Semua Mata Pelajaran</option>
            {mapel.map((m) => (
              <option key={m.Urut} value={m.XKodeMapel}>
                {m.XNamaMapel}
              </option>
            ))}
          </select>
        </div>

        <div className="flex items-center gap-1 p-1 bg-slate-100 rounded-xl">
          <button
            type="button"
            onClick={() => setPaketFilterStatus('all')}
            className={`px-3 py-1.5 text-xs font-semibold rounded-lg transition-colors whitespace-nowrap shrink-0 cursor-pointer ${
              paketFilterStatus === 'all'
                ? 'bg-gradient-to-r from-indigo-600 to-violet-600 text-white shadow-xs'
                : 'text-slate-600 hover:text-slate-900'
            }`}
          >
            Semua ({paketsoal.length})
          </button>
          <button
            type="button"
            onClick={() => setPaketFilterStatus('active')}
            className={`px-3 py-1.5 text-xs font-semibold rounded-lg transition-colors whitespace-nowrap shrink-0 cursor-pointer ${
              paketFilterStatus === 'active'
                ? 'bg-gradient-to-r from-emerald-600 to-teal-600 text-white shadow-xs'
                : 'text-slate-600 hover:text-slate-900'
            }`}
          >
            Aktif ({activePaketCount})
          </button>
          <button
            type="button"
            onClick={() => setPaketFilterStatus('inactive')}
            className={`px-3 py-1.5 text-xs font-semibold rounded-lg transition-colors whitespace-nowrap shrink-0 cursor-pointer ${
              paketFilterStatus === 'inactive'
                ? 'bg-slate-700 text-white shadow-xs'
                : 'text-slate-600 hover:text-slate-900'
            }`}
          >
            Nonaktif ({paketsoal.length - activePaketCount})
          </button>
        </div>
      </div>

      {/* Colorful Paket Bank Soal Grid */}
      {paketsoal.length === 0 ? (
        <div className="bg-gradient-to-br from-indigo-50/70 via-white to-sky-50/70 border border-indigo-200/70 rounded-2xl px-6 py-12 text-center cbt-fade-up">
          <p className="text-sm font-bold text-slate-800">Belum ada paket bank soal terdaftar.</p>
          <p className="text-xs text-slate-500 mt-1">Gunakan form di atas untuk membuat paket bank soal pertama.</p>
        </div>
      ) : filteredPaketSoal.length === 0 ? (
        <div className="bg-slate-50/80 border border-slate-200/80 rounded-2xl px-6 py-10 text-center">
          <p className="text-sm font-semibold text-slate-700">Tidak ada paket bank soal yang sesuai pencarian atau filter.</p>
          <button
            type="button"
            onClick={() => {
              setPaketSearch('');
              setPaketFilterMapel('ALL');
              setPaketFilterStatus('all');
            }}
            className="mt-3 inline-flex items-center gap-1.5 text-xs font-semibold text-indigo-700 bg-indigo-50 hover:bg-indigo-100 px-3.5 py-1.5 rounded-lg transition-colors cursor-pointer"
          >
            <RotateCcw className="w-3.5 h-3.5" /> Reset Filter
          </button>
        </div>
      ) : (
        <div className="grid grid-cols-1 lg:grid-cols-2 gap-4 cbt-fade-up cbt-stagger-3">
          {filteredPaketSoal.map((p, idx) => {
            const theme = paketCardThemes[idx % paketCardThemes.length];
            const mapelName = mapel.find((m) => m.XKodeMapel === p.XKodeMapel)?.XNamaMapel || p.XKodeMapel;
            const targetList = parseTargetKelasList(p.XKodeKelas);
            const targetLabel =
              targetList.length === 0
                ? 'Semua Kelas'
                : targetList.length === 1 && targetList[0].toUpperCase() === 'ALL'
                  ? 'Semua Kelas'
                  : targetList.map(getKelasDisplayName).join(', ');
            const pgBatas = p.XBatasPilGanda ?? null;
            const esaiBatas = p.XBatasEsai ?? null;
            const pgTampil = p.XTampilPilGanda ?? null;
            const esaiTampil = p.XTampilEsai ?? null;
            const isPgFull = pgBatas !== null && p.XPilGanda >= pgBatas;
            const isEsaiFull = esaiBatas !== null && p.XEsai >= esaiBatas;
            const pgPct =
              pgBatas && pgBatas > 0
                ? Math.min(100, Math.round((p.XPilGanda / pgBatas) * 100))
                : p.XPilGanda > 0
                  ? 100
                  : 10;
            const esaiPct =
              esaiBatas && esaiBatas > 0
                ? Math.min(100, Math.round((p.XEsai / esaiBatas) * 100))
                : p.XEsai > 0
                  ? 100
                  : 10;
            const isAktif = (p.XStatusSoal || 'Y') === 'Y';

            return (
              <div
                key={p.Urut}
                className={`group rounded-2xl border p-4 md:p-5 transition-all duration-200 hover:-translate-y-0.5 hover:shadow-md flex flex-col justify-between gap-4 ${theme.card}`}
              >
                <div className="space-y-3">
                  <div className="flex items-start justify-between gap-3">
                    <div className="flex items-start gap-3 min-w-0">
                      <span
                        className={`w-10 h-10 rounded-xl bg-gradient-to-br ${theme.icon} text-white shadow-xs flex items-center justify-center shrink-0 transition-transform duration-200 group-hover:scale-105`}
                      >
                        <BookOpen className="w-4.5 h-4.5" />
                      </span>
                      <div className="min-w-0">
                        <div className="flex flex-wrap items-center gap-x-2 gap-y-0.5 text-xs">
                          <span className={`font-mono font-extrabold ${theme.code}`}>{p.XKodeSoal}</span>
                          <span className="text-slate-300" aria-hidden="true">&middot;</span>
                          <span className="font-medium text-slate-600 truncate">{mapelName}</span>
                          <span className="text-slate-300" aria-hidden="true">&middot;</span>
                          <span className={`font-semibold ${isAktif ? 'text-emerald-700' : 'text-slate-400'}`}>
                            {isAktif ? 'Aktif' : 'Nonaktif'}
                          </span>
                        </div>
                        <h4 className="font-bold text-base text-slate-900 font-display mt-0.5 truncate">
                          {p.XPaketSoal || p.XKodeSoal}
                        </h4>
                        <div className="text-xs text-slate-500 mt-0.5 truncate" title={targetLabel}>
                          Sasaran: <span className="text-slate-700 font-medium">{targetLabel}</span>
                        </div>
                      </div>
                    </div>
                  </div>

                  {/* PG & Isian Progress Meters */}
                  <div className="grid grid-cols-2 gap-3 pt-1">
                    <div className="bg-white/80 rounded-xl px-3 py-2.5 border border-slate-200/60">
                      <div className="flex items-center justify-between text-[11px] mb-1">
                        <span className="font-semibold text-slate-600">Pilihan Ganda</span>
                        <span className={`font-mono font-bold tabular-nums ${isPgFull ? 'text-amber-700' : 'text-slate-900'}`}>
                          {p.XPilGanda}
                          {pgBatas !== null ? ` / ${pgBatas}` : ''}
                        </span>
                      </div>
                      <div className="h-1.5 w-full rounded-full bg-slate-200/80 overflow-hidden">
                        <div
                          className={`h-full rounded-full cbt-bar-grow bg-gradient-to-r ${
                            isPgFull ? 'from-amber-500 to-orange-500' : theme.pgBar
                          }`}
                          style={{ width: `${pgPct}%` }}
                        />
                      </div>
                      <div className="text-[11px] text-slate-500 mt-1 tabular-nums">
                        Tampil: <strong className="text-slate-700">{pgTampil !== null ? pgTampil : 'Semua'}</strong>
                      </div>
                    </div>

                    <div className="bg-white/80 rounded-xl px-3 py-2.5 border border-slate-200/60">
                      <div className="flex items-center justify-between text-[11px] mb-1">
                        <span className="font-semibold text-slate-600">Isian / Esai</span>
                        <span className={`font-mono font-bold tabular-nums ${isEsaiFull ? 'text-amber-700' : 'text-slate-900'}`}>
                          {p.XEsai}
                          {esaiBatas !== null ? ` / ${esaiBatas}` : ''}
                        </span>
                      </div>
                      <div className="h-1.5 w-full rounded-full bg-slate-200/80 overflow-hidden">
                        <div
                          className={`h-full rounded-full cbt-bar-grow bg-gradient-to-r ${
                            isEsaiFull ? 'from-amber-500 to-rose-500' : theme.esaiBar
                          }`}
                          style={{ width: `${esaiPct}%` }}
                        />
                      </div>
                      <div className="text-[11px] text-slate-500 mt-1 tabular-nums">
                        Tampil: <strong className="text-slate-700">{esaiTampil !== null ? esaiTampil : 'Semua'}</strong>
                      </div>
                    </div>
                  </div>
                </div>

                {/* Card Actions */}
                <div className="pt-3 border-t border-slate-200/70 flex flex-wrap items-center justify-between gap-2">
                  <button
                    type="button"
                    onClick={() => {
                      setSoalSearch('');
                      setSoalFilterJenis('all');
                      setSelectedKode(p.XKodeSoal);
                    }}
                    className={`inline-flex items-center gap-1.5 bg-gradient-to-r ${theme.btn} text-white text-xs font-semibold px-3.5 py-2 rounded-xl shadow-xs transition-all duration-200 whitespace-nowrap shrink-0 cursor-pointer`}
                  >
                    <FolderOpen className="w-3.5 h-3.5" /> Kelola Butir Soal
                  </button>

                  <div className="flex items-center gap-1.5">
                    <button
                      type="button"
                      onClick={() => openEditPaketLimits(p)}
                      className="inline-flex items-center gap-1 text-xs font-semibold text-slate-700 bg-white hover:bg-indigo-50 hover:text-indigo-700 border border-slate-200 px-3 py-1.5 rounded-xl transition-colors whitespace-nowrap shrink-0 cursor-pointer"
                      title="Atur batas soal PG & Isian"
                    >
                      <SlidersHorizontal className="w-3.5 h-3.5" /> Atur Batas
                    </button>
                    <button
                      type="button"
                      onClick={() =>
                        setDeleteConfirm({
                          title: 'Hapus Paket Bank Soal',
                          itemName: `${p.XKodeSoal} — ${p.XPaketSoal || p.XKodeMapel}`,
                          message: 'Apakah Anda yakin ingin menghapus paket bank soal ini beserta seluruh butir soal di dalamnya?',
                          warningText: 'Semua butir soal pada paket ini juga akan ikut terhapus dan tidak dapat dikembalikan.',
                          onConfirm: async () => {
                            await handleDeletePaket(p.Urut);
                          },
                        })
                      }
                      className="p-2 text-slate-400 hover:text-rose-600 hover:bg-rose-50 bg-white border border-slate-200 rounded-xl transition-colors cursor-pointer"
                      title="Hapus paket"
                    >
                      <Trash2 className="w-3.5 h-3.5" />
                    </button>
                  </div>
                </div>
              </div>
            );
          })}
        </div>
      )}
      {renderPaketLimitsModal()}
      {renderDeleteModal()}
    </div>
  );
};
