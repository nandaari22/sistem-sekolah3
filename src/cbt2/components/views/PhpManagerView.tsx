import React, { useEffect, useState } from 'react';
import {
  ArrowUpRight,
  Check,
  Copy,
  Download,
  FileCode,
  Folder,
  FolderArchive,
  FolderOpen,
  Layers,
  Sparkles,
} from 'lucide-react';
import JSZip from 'jszip';
import { ALL_PHP_MODULES, PHP_CBT2_FOLDER_NAME, type PhpModuleItem } from '../../lib/phpTemplates';

interface PhpManagerViewProps {
  initialKey?: string;
  onRefresh: () => Promise<void>;
  onNavigate?: (route: string) => void;
}

export const PhpManagerView: React.FC<PhpManagerViewProps> = ({
  initialKey,
  onNavigate,
}) => {
  const [activeKey, setActiveKey] = useState<string>(() => {
    if (initialKey) {
      const match = ALL_PHP_MODULES.find((m) => m.key === initialKey || `cbtphp/${m.key}` === initialKey);
      if (match) return match.key;
    }
    return ALL_PHP_MODULES[0].key;
  });

  useEffect(() => {
    if (initialKey) {
      const match = ALL_PHP_MODULES.find((m) => m.key === initialKey || `cbtphp/${m.key}` === initialKey);
      if (match) {
        setActiveKey(match.key);
      }
    }
  }, [initialKey]);

  const [copiedKey, setCopiedKey] = useState<string | null>(null);
  const [zipping, setZipping] = useState(false);

  const activeMod: PhpModuleItem =
    ALL_PHP_MODULES.find((m) => m.key === activeKey) || ALL_PHP_MODULES[0];

  const handleCopy = async (text: string, key: string) => {
    try {
      await navigator.clipboard.writeText(text);
      setCopiedKey(key);
      setTimeout(() => setCopiedKey(null), 2500);
    } catch {
      /* ignore */
    }
  };

  const handleDownloadSingle = (content: string, name: string) => {
    const blob = new Blob([content], { type: 'text/plain;charset=utf-8' });
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = name;
    document.body.appendChild(a);
    a.click();
    document.body.removeChild(a);
    URL.revokeObjectURL(url);
  };

  const handleDownloadZipFolder = async () => {
    setZipping(true);
    try {
      const zip = new JSZip();
      const folder = zip.folder(PHP_CBT2_FOLDER_NAME) || zip;

      folder.file(
        'README.txt',
        `CBT2 - 14 Modul PHP Terpisah dalam Satu Folder (${PHP_CBT2_FOLDER_NAME})\n\n` +
          ALL_PHP_MODULES.map((m, idx) => `${idx + 1}. ${m.filename} -> ${m.title}`).join('\n')
      );

      for (const m of ALL_PHP_MODULES) {
        folder.file(m.filename, m.code);
      }

      const blob = await zip.generateAsync({ type: 'blob' });
      const url = URL.createObjectURL(blob);
      const a = document.createElement('a');
      a.href = url;
      a.download = 'views_cbt2_14_modul_php.zip';
      document.body.appendChild(a);
      a.click();
      document.body.removeChild(a);
      URL.revokeObjectURL(url);
    } finally {
      setZipping(false);
    }
  };

  const totalLines = ALL_PHP_MODULES.reduce(
    (acc, m) => acc + m.code.split('\n').length,
    0
  );

  return (
    <div className="space-y-3">
      {/* Vibrant Hero Banner */}
      <section className="relative overflow-hidden rounded-2xl bg-gradient-to-br from-slate-950 via-teal-950 to-indigo-950 text-white p-4 shadow-xl cbt-fade-up border border-slate-800">
        <span
          aria-hidden="true"
          className="pointer-events-none absolute -top-16 -right-10 w-56 h-56 rounded-full bg-teal-500/20 blur-3xl cbt-float-orb"
        />
        <div className="relative flex flex-col lg:flex-row lg:items-center justify-between gap-3">
          <div className="space-y-1.5 min-w-0">
            <div className="inline-flex items-center gap-1.5 text-xs font-semibold text-teal-300">
              <FolderArchive className="w-4 h-4 shrink-0 text-emerald-400" />
              <span>1 Folder Mandiri: &apos;{PHP_CBT2_FOLDER_NAME}/&apos; · 14 Sub-Menu Terpisah</span>
            </div>
            <h2 className="font-display text-2xl sm:text-3xl font-bold tracking-tight">
              Pusat Modul PHP Ujian CBT 2
            </h2>
            <p className="text-xs sm:text-sm text-slate-300">
              Seluruh 14 sub-menu Ujian CBT 2 dikelompokkan dalam satu folder sistem (<strong className="text-teal-200 font-mono">{PHP_CBT2_FOLDER_NAME}</strong>) namun tetap terintegrasi dalam satu sistem aplikasi utama.
            </p>
          </div>

          <div className="flex flex-wrap items-center gap-3 shrink-0">
            <button
              type="button"
              disabled={zipping}
              onClick={() => void handleDownloadZipFolder()}
              className="px-4 py-3 bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-700 hover:to-teal-700 text-white text-xs font-bold rounded-xl shadow-lg flex items-center gap-2 whitespace-nowrap shrink-0 transition-all hover:-translate-y-0.5 cursor-pointer disabled:opacity-60"
            >
              <FolderArchive className="w-4 h-4" />
              <span>{zipping ? 'Mengompres ZIP...' : 'Unduh 1 Folder ZIP (14 File)'}</span>
            </button>
          </div>
        </div>
      </section>

      {/* Main Folder Explorer Grid */}
      <div className="grid grid-cols-1 lg:grid-cols-12 gap-3">
        {/* Left Side: Directory Tree */}
        <div className="lg:col-span-5 bg-white border border-slate-200 rounded-2xl p-4 shadow-sm space-y-3">
          <div className="px-3 py-2 bg-slate-50 border border-slate-200/80 rounded-xl flex items-center justify-between">
            <div className="flex items-center gap-2">
              <Folder className="w-4 h-4 text-amber-500 fill-amber-500/20" />
              <span className="font-mono text-xs font-bold text-slate-900 truncate">
                {PHP_CBT2_FOLDER_NAME}/
              </span>
            </div>
            <span className="text-[11px] font-semibold text-teal-700 bg-teal-50 px-2 py-0.5 rounded-md tabular-nums">
              14 Modul PHP
            </span>
          </div>

          <div className="text-[11px] text-slate-500 px-3">
            Pilih file sub-menu di bawah untuk meninjau kode PHP atau melompat ke UI live:
          </div>

          <div className="space-y-1 max-h-[640px] overflow-y-auto pr-1">
            {ALL_PHP_MODULES.map((m, idx) => {
              const isActive = m.key === activeKey;
              return (
                <button
                  key={m.key}
                  type="button"
                  onClick={() => setActiveKey(m.key)}
                  className={`w-full text-left p-3 rounded-xl transition-all flex items-center justify-between gap-3 cursor-pointer ${
                    isActive
                      ? 'bg-gradient-to-r from-teal-700 to-emerald-700 text-white shadow-md'
                      : 'bg-slate-50/70 hover:bg-slate-100 text-slate-800 border border-slate-200/60'
                  }`}
                >
                  <div className="flex items-center gap-2.5 min-w-0">
                    <span className="font-mono text-[10px] text-slate-400 font-semibold w-4 shrink-0">
                      {idx + 1}.
                    </span>
                    <FileCode
                      className={`w-4 h-4 shrink-0 ${
                        isActive ? 'text-white' : 'text-teal-600'
                      }`}
                    />
                    <div className="min-w-0">
                      <div className="font-mono text-xs font-bold truncate">
                        {m.filename}
                      </div>
                      <div
                        className={`text-[11px] truncate mt-0.5 ${
                          isActive ? 'text-teal-100' : 'text-slate-500'
                        }`}
                      >
                        {m.title}
                      </div>
                    </div>
                  </div>
                  {isActive && <Check className="w-4 h-4 text-teal-200 shrink-0" />}
                </button>
              );
            })}
          </div>
        </div>

        {/* Right Side: Code Viewer & Actions */}
        <div className="lg:col-span-7 bg-slate-950 text-slate-100 rounded-2xl border border-slate-800 p-4 shadow-xl space-y-4 flex flex-col justify-between">
          <div className="space-y-4">
            {/* Action Bar */}
            <div className="flex flex-wrap items-start justify-between gap-3 border-b border-slate-800 pb-4">
              <div>
                <div className="flex items-center gap-2 font-mono text-xs text-teal-400">
                  <FolderOpen className="w-3.5 h-3.5" />
                  <span>{PHP_CBT2_FOLDER_NAME}/{activeMod.filename}</span>
                </div>
                <h3 className="font-display text-base font-bold text-white mt-1">
                  {activeMod.title}
                </h3>
                <p className="text-xs text-slate-400 mt-0.5">{activeMod.description}</p>
              </div>

              <div className="flex flex-wrap items-center gap-2">
                {onNavigate && (
                  <button
                    type="button"
                    onClick={() => onNavigate(activeMod.liveRoute)}
                    className="px-3 py-1.5 bg-indigo-600/80 hover:bg-indigo-600 text-white text-xs font-semibold rounded-lg flex items-center gap-1.5 transition-all cursor-pointer"
                    title="Buka tampilan interaktif menu ini di aplikasi utama"
                  >
                    <span>Buka UI Live</span>
                    <ArrowUpRight className="w-3.5 h-3.5" />
                  </button>
                )}
                <button
                  type="button"
                  onClick={() => void handleCopy(activeMod.code, activeMod.key)}
                  className="px-3 py-1.5 bg-slate-800 hover:bg-slate-700 text-slate-200 text-xs font-semibold rounded-lg flex items-center gap-1.5 border border-slate-700 cursor-pointer"
                >
                  {copiedKey === activeMod.key ? (
                    <Check className="w-3.5 h-3.5 text-emerald-400" />
                  ) : (
                    <Copy className="w-3.5 h-3.5" />
                  )}
                  <span>{copiedKey === activeMod.key ? 'Tersalin!' : 'Salin'}</span>
                </button>
                <button
                  type="button"
                  onClick={() => handleDownloadSingle(activeMod.code, activeMod.filename)}
                  className="px-3 py-1.5 bg-teal-600 hover:bg-teal-500 text-white text-xs font-semibold rounded-lg flex items-center gap-1.5 cursor-pointer"
                >
                  <Download className="w-3.5 h-3.5" />
                  <span>Unduh .php</span>
                </button>
              </div>
            </div>

            {/* Code Body */}
            <div className="rounded-xl bg-slate-900 border border-slate-800 p-4 font-mono text-xs text-emerald-300 overflow-x-auto max-h-[500px] leading-relaxed select-all">
              <pre>{activeMod.code}</pre>
            </div>
          </div>

          {/* Footer Metadata */}
          <div className="flex flex-wrap items-center justify-between text-xs text-slate-400 pt-3 border-t border-slate-800 gap-2">
            <span className="inline-flex items-center gap-1.5 font-mono text-teal-400">
              <Sparkles className="w-3.5 h-3.5" /> Total {totalLines} baris kode PHP dalam 1 folder
            </span>
            <span className="flex items-center gap-1.5 text-slate-400">
              <Layers className="w-3.5 h-3.5 text-teal-500" />
              Satu Sistem Terpadu (CBT2)
            </span>
          </div>
        </div>
      </div>
    </div>
  );
};
