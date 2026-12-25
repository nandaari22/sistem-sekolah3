import React, { useEffect, useMemo, useState } from 'react';
import {
  Calendar,
  Check,
  Clock,
  Copy,
  KeyRound,
  RefreshCw,
  Shuffle,
  Sliders,
} from 'lucide-react';
import type { Cbt2Database, CbtToken } from '../../types/cbt2';
import { apiFetch } from '../../lib/api';

interface CbtTokenViewProps {
  db: Cbt2Database;
  onRefresh: () => Promise<void>;
}

const INTERVAL_PRESETS = [5, 10, 15, 30, 60];

export const CbtTokenView: React.FC<CbtTokenViewProps> = ({ db, onRefresh }) => {
  const tokenData = db.cbt_token;
  const isAuto = tokenData.auto === 1;
  const currentInterval = Math.max(1, tokenData.jarak || 5);

  const [customToken, setCustomToken] = useState(tokenData.token || '');
  const [customIntervalInput, setCustomIntervalInput] = useState(String(currentInterval));
  const [countdownSec, setCountdownSec] = useState<number>(0);
  const [copied, setCopied] = useState(false);
  const [busyAction, setBusyAction] = useState<string | null>(null);
  const [feedback, setFeedback] = useState<{ type: 'success' | 'error' | 'info'; text: string } | null>(null);

  useEffect(() => {
    setCustomToken(tokenData.token || '');
  }, [tokenData.token]);

  useEffect(() => {
    setCustomIntervalInput(String(currentInterval));
  }, [currentInterval]);

  useEffect(() => {
    if (!isAuto || currentInterval <= 0) {
      setCountdownSec(0);
      return;
    }
    const calcRemaining = () => {
      const updatedMs =
        typeof tokenData.updated_ms === 'number' && Number.isFinite(tokenData.updated_ms)
          ? tokenData.updated_ms
          : Date.parse(String(tokenData.updated || '').replace(' ', 'T'));
      const totalMs = currentInterval * 60_000;
      if (Number.isNaN(updatedMs) || updatedMs <= 0) return 0;
      return Math.max(0, Math.ceil((updatedMs + totalMs - Date.now()) / 1000));
    };
    setCountdownSec(calcRemaining());
    let lastRefreshAt = 0;
    const timer = window.setInterval(() => {
      const rem = calcRemaining();
      setCountdownSec(rem);
      if (rem === 0 && Date.now() - lastRefreshAt > 5000) {
        lastRefreshAt = Date.now();
        void onRefresh();
      }
    }, 1000);
    return () => window.clearInterval(timer);
  }, [isAuto, currentInterval, tokenData.updated, tokenData.updated_ms, onRefresh]);

  const showFeedback = (type: 'success' | 'error' | 'info', text: string) => {
    setFeedback({ type, text });
    window.setTimeout(() => {
      setFeedback((prev) => (prev?.text === text ? null : prev));
    }, 4500);
  };

  const mm = String(Math.floor(countdownSec / 60)).padStart(2, '0');
  const ss = String(countdownSec % 60).padStart(2, '0');
  const totalSec = Math.max(1, currentInterval * 60);
  const progressPct = isAuto ? Math.max(0, Math.min(100, (countdownSec / totalSec) * 100)) : 0;

  const tokenChars = useMemo(() => {
    const clean = String(tokenData.token || '------').trim().toUpperCase();
    return clean.split('');
  }, [tokenData.token]);

  const tokenRequiredSchedules = useMemo(() => {
    return db.cbt_jadwal
      .filter((j) => Number(j.token) === 1)
      .map((j) => {
        const bank = db.cbt_bank_soal.find((b) => b.id_bank === j.id_bank);
        const mapel = bank ? db.master_mapel.find((m) => m.id_mapel === bank.bank_mapel_id) : undefined;
        const jenis = db.cbt_jenis.find((jn) => jn.id_jenis === j.id_jenis);
        return {
          id_jadwal: j.id_jadwal,
          kode_bank: bank?.bank_kode || '-',
          nama_mapel: mapel?.nama_mapel || 'Mata Pelajaran',
          kode_jenis: jenis?.kode_jenis || 'CBT',
          tgl_mulai: j.tgl_mulai,
          tgl_selesai: j.tgl_selesai,
          durasi_ujian: j.durasi_ujian,
          status: j.status,
        };
      });
  }, [db.cbt_jadwal, db.cbt_bank_soal, db.master_mapel, db.cbt_jenis]);

  const handleCopyToken = async () => {
    try {
      await navigator.clipboard.writeText(tokenData.token || '');
      setCopied(true);
      showFeedback('success', `Token ${tokenData.token} disalin ke papan klip.`);
      window.setTimeout(() => setCopied(false), 2000);
    } catch {
      showFeedback('info', `Silakan salin token secara manual: ${tokenData.token}`);
    }
  };

  const handleRegenerateToken = async () => {
    setBusyAction('regenerate');
    try {
      const res = await apiFetch<CbtToken>('/api/cbt/token', {
        method: 'POST',
        body: JSON.stringify({ regenerate: true }),
      });
      setCustomToken(res.token);
      await onRefresh();
      showFeedback('success', `Token baru ${res.token} berhasil dibuat.`);
    } catch (err) {
      showFeedback('error', err instanceof Error ? err.message : 'Gagal mengacak token baru.');
    } finally {
      setBusyAction(null);
    }
  };

  const handleToggleAuto = async () => {
    setBusyAction('auto');
    try {
      const nextAuto = isAuto ? 0 : 1;
      const res = await apiFetch<CbtToken>('/api/cbt/token', {
        method: 'POST',
        body: JSON.stringify({
          auto: nextAuto,
          jarak: currentInterval,
        }),
      });
      await onRefresh();
      showFeedback(
        'success',
        nextAuto === 1
          ? `Acak token otomatis aktif setiap ${res.jarak} menit.`
          : 'Acak token otomatis dinonaktifkan.'
      );
    } catch (err) {
      showFeedback('error', err instanceof Error ? err.message : 'Gagal mengubah mode token otomatis.');
    } finally {
      setBusyAction(null);
    }
  };

  const handleSelectInterval = async (minutes: number) => {
    const safeMin = Math.max(1, Math.min(240, Math.round(minutes) || 5));
    setBusyAction('interval');
    try {
      await apiFetch<CbtToken>('/api/cbt/token', {
        method: 'POST',
        body: JSON.stringify({ auto: 1, jarak: safeMin }),
      });
      await onRefresh();
      showFeedback('success', `Interval acak otomatis diatur setiap ${safeMin} menit.`);
    } catch (err) {
      showFeedback('error', err instanceof Error ? err.message : 'Gagal menyimpan interval token.');
    } finally {
      setBusyAction(null);
    }
  };

  const handleSaveCustomToken = async (e: React.FormEvent) => {
    e.preventDefault();
    const cleaned = customToken.trim().toUpperCase().replace(/[^A-Z0-9]/g, '').slice(0, 6);
    if (cleaned.length < 4) {
      showFeedback('error', 'Token kustom minimal terdiri dari 4 karakter huruf/angka.');
      return;
    }
    setBusyAction('custom');
    try {
      const res = await apiFetch<CbtToken>('/api/cbt/token', {
        method: 'POST',
        body: JSON.stringify({ customToken: cleaned }),
      });
      setCustomToken(res.token);
      await onRefresh();
      showFeedback('success', `Token manual ${res.token} berhasil diterapkan.`);
    } catch (err) {
      showFeedback('error', err instanceof Error ? err.message : 'Gagal menerapkan token manual.');
    } finally {
      setBusyAction(null);
    }
  };

  return (
    <div className="space-y-3.5">
      {feedback && (
        <div
          role="status"
          className={`px-3.5 py-2.5 rounded-xl border text-xs font-medium flex items-center justify-between gap-3 ${
            feedback.type === 'success'
              ? 'bg-emerald-50 border-emerald-200 text-emerald-900'
              : feedback.type === 'error'
                ? 'bg-rose-50 border-rose-200 text-rose-900'
                : 'bg-sky-50 border-sky-200 text-sky-900'
          }`}
        >
          <span>{feedback.text}</span>
          <button
            type="button"
            onClick={() => setFeedback(null)}
            className="text-current opacity-70 hover:opacity-100 whitespace-nowrap shrink-0 cursor-pointer"
          >
            Tutup
          </button>
        </div>
      )}

      {/* Hero Colorful Token Showcase */}
      <section className="relative overflow-hidden rounded-xl bg-gradient-to-br from-indigo-600 via-blue-600 to-teal-500 cbt-animated-gradient text-white px-4 py-3.5 shadow-sm cbt-fade-up">
        <div
          aria-hidden="true"
          className="pointer-events-none absolute -top-16 -right-12 w-56 h-56 rounded-full bg-amber-300/20 blur-2xl cbt-float-orb"
        />
        <div
          aria-hidden="true"
          className="pointer-events-none absolute -bottom-20 -left-12 w-56 h-56 rounded-full bg-cyan-300/20 blur-2xl cbt-float-orb-reverse"
        />

        <div className="relative z-10 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
          <div className="space-y-2">
            <div className="flex items-center gap-2.5">
              <div className="w-9 h-9 rounded-lg bg-white/15 border border-white/25 flex items-center justify-center shrink-0">
                <KeyRound className="w-4.5 h-4.5 text-amber-200" />
              </div>
              <div>
                <h2 className="font-display text-lg sm:text-xl font-bold tracking-tight text-white">
                  Token Ujian CBT
                </h2>
                <p className="text-xs text-blue-50/90">
                  Bagikan token aktif ini kepada pengawas atau peserta ujian yang sedang berlangsung.
                </p>
              </div>
            </div>

            {/* Segmented Luminous Token Tiles */}
            <div className="flex flex-wrap items-center gap-1.5 sm:gap-2 pt-0.5">
              {tokenChars.map((ch, idx) => (
                <div
                  key={`${idx}-${ch}`}
                  className="w-10 h-12 sm:w-12 sm:h-14 rounded-lg bg-white text-indigo-950 font-mono text-2xl sm:text-3xl font-extrabold flex items-center justify-center shadow-sm tabular-nums select-all"
                >
                  {ch}
                </div>
              ))}
            </div>

            {/* Unboxed Clean Metadata Row */}
            <div className="flex flex-wrap items-center gap-x-2.5 gap-y-1 text-xs text-blue-50 tabular-nums">
              <span>Diperbarui: {tokenData.updated || '-'}</span>
              <span aria-hidden="true">·</span>
              <span>Mode: {isAuto ? `Acak Otomatis (${currentInterval} Menit)` : 'Manual'}</span>
            </div>

            {isAuto && (
              <div className="max-w-md space-y-1.5 pt-1">
                <div className="flex items-center justify-between text-xs text-blue-50 tabular-nums">
                  <span className="inline-flex items-center gap-1.5 font-medium">
                    <Clock className="w-3.5 h-3.5 text-amber-200" />
                    Rotasi token berikutnya
                  </span>
                  <span className="font-mono font-bold text-amber-200">
                    {mm}:{ss}
                  </span>
                </div>
                <div className="h-2 w-full rounded-full bg-white/20 overflow-hidden">
                  <div
                    className="h-full rounded-full bg-gradient-to-r from-amber-300 to-emerald-300 transition-[transform] duration-500"
                    style={{ width: `${progressPct}%` }}
                  />
                </div>
              </div>
            )}
          </div>

          {/* Primary Actions */}
          <div className="flex flex-wrap lg:flex-col items-stretch sm:items-center lg:items-end gap-2.5 shrink-0">
            <button
              type="button"
              disabled={busyAction !== null}
              onClick={() => void handleRegenerateToken()}
              className="px-5 py-2.5 bg-amber-400 hover:bg-amber-300 text-slate-950 text-xs font-bold rounded-xl inline-flex items-center justify-center gap-2 transition-colors whitespace-nowrap shrink-0 cursor-pointer disabled:opacity-60 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white"
            >
              <RefreshCw className={`w-4 h-4 ${busyAction === 'regenerate' ? 'animate-spin' : ''}`} />
              <span>Acak Token Baru</span>
            </button>
            <button
              type="button"
              onClick={() => void handleCopyToken()}
              className="px-4 py-2.5 bg-white/15 hover:bg-white/25 border border-white/25 text-white text-xs font-semibold rounded-xl inline-flex items-center justify-center gap-2 transition-colors whitespace-nowrap shrink-0 cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white"
            >
              {copied ? <Check className="w-4 h-4 text-emerald-200" /> : <Copy className="w-4 h-4" />}
              <span>{copied ? 'Tersalin' : 'Salin Token'}</span>
            </button>
          </div>
        </div>
      </section>

      {/* Main 2-Column Workspace */}
      <div className="grid grid-cols-1 lg:grid-cols-12 gap-3 items-start cbt-fade-up cbt-stagger-1">
        {/* Left Column: Rotation & Custom Token */}
        <div className="lg:col-span-7 space-y-3">
          {/* Pengaturan Acak Otomatis */}
          <section className="bg-white border border-amber-200/80 rounded-xl overflow-hidden shadow-xs">
            <div className="h-1 bg-gradient-to-r from-amber-500 via-orange-500 to-rose-500" />
            <div className="p-3 sm:p-3.5 space-y-2.5">
            <div className="flex flex-wrap items-center justify-between gap-3">
              <div className="flex items-center gap-2.5">
                <div className="w-9 h-9 rounded-lg bg-amber-50 border border-amber-200 text-amber-600 flex items-center justify-center shrink-0">
                  <Sliders className="w-4 h-4" />
                </div>
                <div>
                  <h3 className="font-display text-sm font-bold text-slate-900">
                    Rotasi Token Otomatis
                  </h3>
                  <p className="text-xs text-slate-500">
                    Perbarui token secara berkala untuk mencegah kebocoran akses ujian
                  </p>
                </div>
              </div>
              <button
                type="button"
                disabled={busyAction !== null}
                onClick={() => void handleToggleAuto()}
                className={`px-3.5 py-1.5 text-xs font-semibold rounded-lg transition-colors whitespace-nowrap shrink-0 cursor-pointer disabled:opacity-60 ${
                  isAuto
                    ? 'bg-emerald-600 hover:bg-emerald-700 text-white'
                    : 'bg-slate-100 hover:bg-slate-200 text-slate-700 border border-slate-300'
                }`}
              >
                {isAuto ? 'Otomatis Aktif' : 'Mode Manual'}
              </button>
            </div>

            <div className="pt-3 border-t border-slate-100 space-y-2.5">
              <div className="text-xs font-semibold text-slate-700">
                Pilih Interval Pergantian Token
              </div>
              <div className="flex flex-wrap items-center gap-2">
                {INTERVAL_PRESETS.map((minutes) => {
                  const selected = isAuto && currentInterval === minutes;
                  return (
                    <button
                      key={minutes}
                      type="button"
                      disabled={busyAction !== null}
                      onClick={() => void handleSelectInterval(minutes)}
                      className={`px-3 py-1.5 text-xs font-semibold rounded-lg border transition-colors whitespace-nowrap shrink-0 cursor-pointer tabular-nums ${
                        selected
                          ? 'bg-indigo-600 border-indigo-600 text-white'
                          : 'bg-slate-50 hover:bg-indigo-50 border-slate-200 text-slate-700 hover:text-indigo-700 hover:border-indigo-200'
                      }`}
                    >
                      {minutes} Menit
                    </button>
                  );
                })}
                <form
                  onSubmit={(e) => {
                    e.preventDefault();
                    void handleSelectInterval(Number(customIntervalInput));
                  }}
                  className="flex items-center gap-1.5"
                >
                  <input
                    type="number"
                    min={1}
                    max={240}
                    aria-label="Interval menit kustom"
                    value={customIntervalInput}
                    onChange={(e) => setCustomIntervalInput(e.target.value)}
                    className="w-16 px-2.5 py-1.5 text-xs font-mono tabular-nums bg-white border border-slate-300 rounded-lg text-slate-800 focus:outline-none focus:ring-2 focus:ring-indigo-500/30"
                  />
                  <button
                    type="submit"
                    disabled={busyAction !== null}
                    className="px-3 py-1.5 text-xs font-semibold bg-slate-900 hover:bg-slate-800 text-white rounded-lg whitespace-nowrap shrink-0 cursor-pointer"
                  >
                    Terapkan
                  </button>
                </form>
              </div>
            </div>
            </div>
          </section>

          {/* Atur Token Kustom */}
          <section className="bg-white border border-violet-200/80 rounded-xl overflow-hidden shadow-xs">
            <div className="h-1 bg-gradient-to-r from-violet-500 via-purple-500 to-indigo-500" />
            <div className="p-3 sm:p-3.5 space-y-2.5">
            <div className="flex items-center gap-2.5">
              <div className="w-9 h-9 rounded-lg bg-violet-50 border border-violet-200 text-violet-600 flex items-center justify-center shrink-0">
                <Shuffle className="w-4 h-4" />
              </div>
              <div>
                <h3 className="font-display text-sm font-bold text-slate-900">
                  Atur Token Kustom (Manual)
                </h3>
                <p className="text-xs text-slate-500">
                  Gunakan 4 sampai 6 karakter huruf kapital atau angka yang mudah dibaca siswa
                </p>
              </div>
            </div>

            <form onSubmit={handleSaveCustomToken} className="flex flex-wrap sm:flex-nowrap items-center gap-2">
              <input
                type="text"
                maxLength={6}
                value={customToken}
                onChange={(e) =>
                  setCustomToken(e.target.value.toUpperCase().replace(/[^A-Z0-9]/g, ''))
                }
                placeholder="Contoh: UJIAN1"
                className="flex-1 min-w-[180px] px-3.5 py-2 font-mono text-sm font-bold tracking-[0.25em] uppercase bg-slate-50 border border-slate-300 rounded-lg text-slate-900 focus:bg-white focus:outline-none focus:ring-2 focus:ring-violet-500/30"
              />
              <button
                type="submit"
                disabled={busyAction !== null}
                className="px-4 py-2 bg-violet-600 hover:bg-violet-700 text-white text-xs font-semibold rounded-lg whitespace-nowrap shrink-0 cursor-pointer disabled:opacity-60"
              >
                Simpan Token Manual
              </button>
            </form>
            </div>
          </section>
        </div>

        {/* Right Column: Daftar Jadwal Ujian Wajib Token */}
        <div className="lg:col-span-5">
          <section className="bg-white border border-teal-200 rounded-xl overflow-hidden shadow-xs">
            <div className="bg-gradient-to-r from-teal-600 via-cyan-600 to-sky-600 px-4 py-3 text-white flex items-center justify-between gap-2.5">
              <div className="flex items-center gap-2.5">
                <div className="w-8 h-8 rounded-lg bg-white/15 flex items-center justify-center shrink-0">
                  <Calendar className="w-4 h-4 text-white" />
                </div>
                <div>
                  <h3 className="font-display text-sm font-bold">Jadwal Wajib Token</h3>
                  <p className="text-[11px] text-teal-50/90">
                    Ujian yang memvalidasi token ini saat dibuka siswa
                  </p>
                </div>
              </div>
              <span className="text-xs font-mono font-bold tabular-nums">
                {tokenRequiredSchedules.length} Jadwal
              </span>
            </div>

            <div className="p-3.5">
              {tokenRequiredSchedules.length === 0 ? (
                <div className="p-5 bg-slate-50 border border-dashed border-slate-200 rounded-xl text-center space-y-1">
                  <div className="text-xs font-semibold text-slate-700">
                    Belum ada jadwal ujian yang mengaktifkan verifikasi token
                  </div>
                  <p className="text-[11px] text-slate-500">
                    Aktifkan opsi Wajib Token pada menu Jadwal Ujian agar peserta diminta memasukkan token ini.
                  </p>
                </div>
              ) : (
                <div className="divide-y divide-slate-100 border border-slate-200 rounded-xl overflow-hidden">
                  {tokenRequiredSchedules.map((item) => (
                    <div
                      key={item.id_jadwal}
                      className="px-4 py-3 flex items-center justify-between gap-3 bg-white hover:bg-slate-50/70 transition-colors"
                    >
                      <div className="min-w-0">
                        <div className="text-xs font-semibold text-slate-900 truncate">
                          {item.nama_mapel}
                        </div>
                        <div className="text-[11px] text-slate-500 tabular-nums">
                          {item.kode_jenis} · Bank {item.kode_bank} · {item.tgl_mulai}
                        </div>
                      </div>
                      <div className="flex items-center gap-2.5 text-xs shrink-0">
                        <span className="font-mono text-slate-600 tabular-nums">{item.durasi_ujian} mnt</span>
                        <span
                          className={`font-semibold ${
                            item.status === 1 ? 'text-emerald-700' : 'text-slate-500'
                          }`}
                        >
                          {item.status === 1 ? 'Aktif' : 'Nonaktif'}
                        </span>
                      </div>
                    </div>
                  ))}
                </div>
              )}
            </div>
          </section>
        </div>
      </div>


    </div>
  );
};
