import React, { useState } from 'react';
import {
  CheckCircle2,
  Clock,
  DoorOpen,
  Edit2,
  IdCard,
  Layers,
  Plus,
  RefreshCw,
  Search,
  Shield,
  Trash2,
  UserCheck,
  UserPlus,
  Users,
  X,
} from 'lucide-react';
import type { Cbt2Database } from '../../types/cbt2';
import { apiFetch } from '../../lib/api';

interface CbtSetupViewsProps {
  route: 'cbtjenis' | 'cbtsesi' | 'cbtruang' | 'cbtsesisiswa' | 'cbtnomorpeserta' | 'cbtpengawas';
  db: Cbt2Database;
  onRefresh: () => Promise<void>;
}

const parseKelasTingkat = (raw: string | number | undefined): string => {
  const s = String(raw ?? '').trim().toUpperCase();
  if (!s) return '';
  if (/^(XII|12)\b/.test(s) || /\b12\b/.test(s)) return '12';
  if (/^(XI|11)\b/.test(s) || /\b11\b/.test(s)) return '11';
  if (/^(X|10)\b/.test(s) || /\b10\b/.test(s)) return '10';
  if (/^(IX|9)\b/.test(s) || /\b9\b/.test(s)) return '9';
  if (/^(VIII|8)\b/.test(s) || /\b8\b/.test(s)) return '8';
  if (/^(VII|7)\b/.test(s) || /\b7\b/.test(s)) return '7';
  return s.replace(/^TINGKAT\s*/i, '').trim();
};

export const CbtSetupViews: React.FC<CbtSetupViewsProps> = ({ route, db, onRefresh }) => {
  const activeTp = db.master_tp.find((t) => t.active === 1)?.id_tp ?? 3;

  const [msg, setMsg] = useState('');
  const [searchQuery, setSearchQuery] = useState('');
  const [confirmDeleteId, setConfirmDeleteId] = useState<number | null>(null);

  const [jenisForm, setJenisForm] = useState<{ id_jenis?: number; nama_jenis: string; kode_jenis: string }>({
    nama_jenis: '',
    kode_jenis: '',
  });
  const [sesiForm, setSesiForm] = useState<{
    id_sesi?: number;
    nama_sesi: string;
    kode_sesi: string;
    waktu_mulai: string;
    waktu_akhir: string;
  }>({
    nama_sesi: '',
    kode_sesi: '',
    waktu_mulai: '07:30:00',
    waktu_akhir: '09:30:00',
  });
  const [ruangForm, setRuangForm] = useState<{ id_ruang?: number; nama_ruang: string; kode_ruang: string }>({
    nama_ruang: '',
    kode_ruang: '',
  });

  const [sesiTingkatFilter, setSesiTingkatFilter] = useState<string>(() => {
    const levels = Array.from(
      new Set(
        db.master_kelas
          .map((k) => parseKelasTingkat(k.level_id || k.nama_kelas))
          .filter((lvl) => lvl !== '')
      )
    ).sort((a, b) => a.localeCompare(b, 'id', { numeric: true }));
    return levels[0] ?? '';
  });
  const [sesiKelasFilter, setSesiKelasFilter] = useState<string>(() =>
    String(db.master_kelas[0]?.id_kelas ?? '')
  );
  const [bulkRuangId, setBulkRuangId] = useState<string>('');
  const [bulkSesiId, setBulkSesiId] = useState<string>('');
  const [bulkApplying, setBulkApplying] = useState(false);

  const [nomorTingkatFilter, setNomorTingkatFilter] = useState<string>(() => {
    const levels = Array.from(new Set(db.master_kelas.map((k) => k.level_id))).sort((a, b) => a - b);
    return levels.length > 0 ? String(levels[0]) : '';
  });
  const [nomorKelasFilter, setNomorKelasFilter] = useState<string>('ALL');

  const [pengawasRuangId, setPengawasRuangId] = useState<number>(
    () => db.cbt_ruang[0]?.id_ruang ?? 1
  );
  const [pengawasSesiId, setPengawasSesiId] = useState<number>(
    () => db.cbt_sesi[0]?.id_sesi ?? 1
  );
  const [pengawasStatusFilter, setPengawasStatusFilter] = useState<'all' | 'assigned' | 'unassigned'>('all');
  const [pengawasModalJadwalId, setPengawasModalJadwalId] = useState<number | null>(null);
  const [pengawasTeacherSearch, setPengawasTeacherSearch] = useState('');
  const [pengawasDraftGuruIds, setPengawasDraftGuruIds] = useState<number[]>([]);
  const [pengawasSaving, setPengawasSaving] = useState(false);

  const notify = (m: string) => {
    setMsg(m);
    window.setTimeout(() => setMsg((prev) => (prev === m ? '' : prev)), 3500);
  };

  // --- JENIS UJIAN ---
  if (route === 'cbtjenis') {
    const accentBars = [
      'from-violet-500 to-indigo-500',
      'from-cyan-500 to-blue-500',
      'from-emerald-500 to-teal-500',
      'from-amber-500 to-orange-500',
    ];
    return (
      <div className="space-y-3">
        <section className="relative overflow-hidden rounded-xl bg-gradient-to-br from-violet-600 via-purple-600 to-indigo-600 cbt-animated-gradient text-white px-4 py-3.5 shadow-md cbt-fade-up">
          <span
            aria-hidden="true"
            className="pointer-events-none absolute -top-12 -right-10 w-44 h-44 rounded-full bg-white/15 blur-2xl cbt-float-orb"
          />
          <div className="relative flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div className="flex items-start gap-3">
              <div className="w-10 h-10 rounded-xl bg-white/15 border border-white/25 flex items-center justify-center shrink-0">
                <Layers className="w-5 h-5 text-violet-100" />
              </div>
              <div>
                <div className="text-[11px] font-semibold text-violet-100">Data Ujian · Jenis Penilaian</div>
                <h2 className="font-display text-lg sm:text-xl font-bold tracking-tight">Jenis Ujian CBT 2</h2>
                <p className="text-xs text-violet-100/90 mt-0.5">
                  Kelola kategori ujian seperti PTS, PAS, PAT, Try Out, atau Ujian Sekolah.
                </p>
              </div>
            </div>
            <div className="rounded-xl bg-white/15 border border-white/25 px-3.5 py-2 text-center min-w-[84px] shrink-0">
              <div className="text-lg font-extrabold tabular-nums">{db.cbt_jenis.length}</div>
              <div className="text-[11px] text-violet-100">Kategori</div>
            </div>
          </div>
        </section>

        {msg && (
          <div className="px-3.5 py-2 bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-medium rounded-xl flex items-center gap-2">
            <CheckCircle2 className="w-4 h-4 shrink-0" />
            <span>{msg}</span>
          </div>
        )}

        <section className="bg-white border border-violet-200/80 rounded-xl overflow-hidden shadow-xs">
          <div className="h-1 w-full bg-gradient-to-r from-violet-500 via-purple-500 to-indigo-500" />
          <div className="p-3 sm:p-3.5 space-y-3">
            <form
              onSubmit={async (e) => {
                e.preventDefault();
                await apiFetch('/api/cbt/jenis', { method: 'POST', body: JSON.stringify(jenisForm) });
                setJenisForm({ nama_jenis: '', kode_jenis: '' });
                await onRefresh();
                notify('Jenis ujian berhasil disimpan.');
              }}
              className="flex flex-wrap items-center gap-2 p-3 bg-gradient-to-r from-violet-50/70 via-indigo-50/40 to-white border border-violet-200/70 rounded-xl"
            >
              <input
                type="text"
                required
                placeholder="Nama Jenis (mis. Penilaian Tengah Semester)"
                value={jenisForm.nama_jenis}
                onChange={(e) => setJenisForm({ ...jenisForm, nama_jenis: e.target.value })}
                className="flex-1 min-w-[200px] px-3 py-1.5 text-xs bg-white border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-violet-500"
              />
              <input
                type="text"
                required
                placeholder="Kode (PTS)"
                value={jenisForm.kode_jenis}
                onChange={(e) => setJenisForm({ ...jenisForm, kode_jenis: e.target.value.toUpperCase() })}
                className="w-32 px-3 py-1.5 text-xs font-mono uppercase bg-white border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-violet-500"
              />
              {jenisForm.id_jenis && (
                <button
                  type="button"
                  onClick={() => setJenisForm({ nama_jenis: '', kode_jenis: '' })}
                  className="px-3 py-1.5 text-xs font-medium text-slate-600 bg-white border border-slate-200 hover:bg-slate-50 rounded-lg cursor-pointer"
                >
                  Batal
                </button>
              )}
              <button
                type="submit"
                className="px-3.5 py-1.5 bg-gradient-to-r from-violet-600 to-indigo-600 hover:from-violet-700 hover:to-indigo-700 text-white text-xs font-semibold rounded-lg inline-flex items-center gap-1.5 cursor-pointer shadow-xs"
              >
                <Plus className="w-3.5 h-3.5" />
                <span>{jenisForm.id_jenis ? 'Perbarui' : 'Simpan Jenis'}</span>
              </button>
            </form>

            <div className="overflow-x-auto">
              <table className="w-full text-xs">
                <thead>
                  <tr className="border-b border-slate-200 text-slate-500 text-left">
                    <th className="py-2 pr-3 font-semibold">Kode</th>
                    <th className="py-2 pr-3 font-semibold">Nama Jenis Ujian</th>
                    <th className="py-2 pr-3 font-semibold text-center">Jadwal Terkait</th>
                    <th className="py-2 font-semibold text-right">Aksi</th>
                  </tr>
                </thead>
                <tbody className="divide-y divide-slate-100">
                  {db.cbt_jenis.map((j, idx) => {
                    const countJadwal = db.cbt_jadwal.filter((jd) => jd.id_jenis === j.id_jenis).length;
                    const bar = accentBars[idx % accentBars.length];
                    return (
                      <tr key={j.id_jenis} className="hover:bg-violet-50/30 transition-colors">
                        <td className="py-2 pr-3">
                          <span className={`inline-block px-2 py-0.5 rounded-md bg-gradient-to-r ${bar} text-white font-mono font-bold text-[11px]`}>
                            {j.kode_jenis}
                          </span>
                        </td>
                        <td className="py-2 pr-3 font-semibold text-slate-900">{j.nama_jenis}</td>
                        <td className="py-2 pr-3 text-center font-mono text-slate-600 tabular-nums">{countJadwal}</td>
                        <td className="py-2 text-right">
                          <div className="inline-flex items-center gap-1">
                            <button
                              type="button"
                              onClick={() => {
                                setConfirmDeleteId(null);
                                setJenisForm(j);
                              }}
                              className="p-1.5 text-slate-500 hover:text-indigo-700 hover:bg-indigo-50 rounded-lg cursor-pointer"
                              title="Edit jenis"
                            >
                              <Edit2 className="w-3.5 h-3.5" />
                            </button>
                            {confirmDeleteId === j.id_jenis ? (
                              <div className="inline-flex items-center gap-1">
                                <button
                                  type="button"
                                  onClick={async () => {
                                    await apiFetch(`/api/cbt/jenis/${j.id_jenis}`, { method: 'DELETE' });
                                    setConfirmDeleteId(null);
                                    await onRefresh();
                                    notify('Jenis ujian dihapus.');
                                  }}
                                  className="px-2 py-1 text-[11px] font-semibold bg-rose-600 text-white rounded-md cursor-pointer"
                                >
                                  Hapus
                                </button>
                                <button
                                  type="button"
                                  onClick={() => setConfirmDeleteId(null)}
                                  className="p-1 text-slate-500 hover:bg-slate-100 rounded-md cursor-pointer"
                                >
                                  <X className="w-3.5 h-3.5" />
                                </button>
                              </div>
                            ) : (
                              <button
                                type="button"
                                onClick={() => setConfirmDeleteId(j.id_jenis)}
                                className="p-1.5 text-slate-500 hover:text-rose-600 hover:bg-rose-50 rounded-lg cursor-pointer"
                                title="Hapus jenis"
                              >
                                <Trash2 className="w-3.5 h-3.5" />
                              </button>
                            )}
                          </div>
                        </td>
                      </tr>
                    );
                  })}
                </tbody>
              </table>
            </div>
          </div>
        </section>
      </div>
    );
  }

  // --- SESI UJIAN ---
  if (route === 'cbtsesi') {
    const sesiGradients = [
      'from-indigo-500 to-blue-600',
      'from-cyan-500 to-teal-600',
      'from-amber-500 to-orange-600',
      'from-violet-500 to-purple-600',
    ];
    return (
      <div className="space-y-3">
        <section className="relative overflow-hidden rounded-xl bg-gradient-to-br from-indigo-600 via-blue-600 to-cyan-600 cbt-animated-gradient text-white px-4 py-3.5 shadow-md cbt-fade-up">
          <span
            aria-hidden="true"
            className="pointer-events-none absolute -top-12 -right-10 w-44 h-44 rounded-full bg-white/15 blur-2xl cbt-float-orb"
          />
          <div className="relative flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div className="flex items-start gap-3">
              <div className="w-10 h-10 rounded-xl bg-white/15 border border-white/25 flex items-center justify-center shrink-0">
                <Clock className="w-5 h-5 text-cyan-100" />
              </div>
              <div>
                <div className="text-[11px] font-semibold text-cyan-100">Data Ujian · Pengaturan Waktu</div>
                <h2 className="font-display text-lg sm:text-xl font-bold tracking-tight">Sesi Pelaksanaan Ujian</h2>
                <p className="text-xs text-blue-50/90 mt-0.5">
                  Atur pembagian jam mulai dan jam selesai untuk setiap gelombang sesi ujian.
                </p>
              </div>
            </div>
            <div className="rounded-xl bg-white/15 border border-white/25 px-3.5 py-2 text-center min-w-[84px] shrink-0">
              <div className="text-lg font-extrabold tabular-nums">{db.cbt_sesi.length}</div>
              <div className="text-[11px] text-cyan-100">Total Sesi</div>
            </div>
          </div>
        </section>

        {msg && (
          <div className="px-3.5 py-2 bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-medium rounded-xl flex items-center gap-2">
            <CheckCircle2 className="w-4 h-4 shrink-0" />
            <span>{msg}</span>
          </div>
        )}

        <section className="bg-white border border-indigo-200/80 rounded-xl overflow-hidden shadow-xs">
          <div className="h-1 w-full bg-gradient-to-r from-indigo-500 via-blue-500 to-cyan-500" />
          <div className="p-3 sm:p-3.5 space-y-3">
            <form
              onSubmit={async (e) => {
                e.preventDefault();
                await apiFetch('/api/cbt/sesi', { method: 'POST', body: JSON.stringify(sesiForm) });
                setSesiForm({ nama_sesi: '', kode_sesi: '', waktu_mulai: '07:30:00', waktu_akhir: '09:30:00' });
                await onRefresh();
                notify('Sesi ujian berhasil disimpan.');
              }}
              className="grid grid-cols-1 sm:grid-cols-5 gap-2 p-3 bg-gradient-to-r from-indigo-50/70 via-sky-50/40 to-white border border-indigo-200/70 rounded-xl"
            >
              <input
                type="text"
                required
                placeholder="Nama Sesi (Sesi 1)"
                value={sesiForm.nama_sesi}
                onChange={(e) => setSesiForm({ ...sesiForm, nama_sesi: e.target.value })}
                className="px-3 py-1.5 text-xs bg-white border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500"
              />
              <input
                type="text"
                required
                placeholder="Kode (S1)"
                value={sesiForm.kode_sesi}
                onChange={(e) => setSesiForm({ ...sesiForm, kode_sesi: e.target.value.toUpperCase() })}
                className="px-3 py-1.5 text-xs font-mono uppercase bg-white border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500"
              />
              <input
                type="text"
                required
                value={sesiForm.waktu_mulai}
                onChange={(e) => setSesiForm({ ...sesiForm, waktu_mulai: e.target.value })}
                className="px-3 py-1.5 text-xs font-mono tabular-nums bg-white border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500"
              />
              <input
                type="text"
                required
                value={sesiForm.waktu_akhir}
                onChange={(e) => setSesiForm({ ...sesiForm, waktu_akhir: e.target.value })}
                className="px-3 py-1.5 text-xs font-mono tabular-nums bg-white border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500"
              />
              <div className="flex items-center gap-1.5">
                <button
                  type="submit"
                  className="flex-1 px-3 py-1.5 bg-gradient-to-r from-indigo-600 to-blue-600 hover:from-indigo-700 hover:to-blue-700 text-white text-xs font-semibold rounded-lg cursor-pointer shadow-xs"
                >
                  {sesiForm.id_sesi ? 'Perbarui' : 'Simpan Sesi'}
                </button>
                {sesiForm.id_sesi && (
                  <button
                    type="button"
                    onClick={() =>
                      setSesiForm({ nama_sesi: '', kode_sesi: '', waktu_mulai: '07:30:00', waktu_akhir: '09:30:00' })
                    }
                    className="p-1.5 text-slate-500 bg-white border border-slate-200 rounded-lg cursor-pointer"
                  >
                    <X className="w-3.5 h-3.5" />
                  </button>
                )}
              </div>
            </form>

            <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3">
              {db.cbt_sesi.map((s, idx) => {
                const grad = sesiGradients[idx % sesiGradients.length];
                const pesertaCount = db.cbt_sesi_siswa.filter((x) => x.sesi_id === s.id_sesi).length;
                return (
                  <div
                    key={s.id_sesi}
                    className="rounded-xl border border-slate-200 hover:border-indigo-300 bg-white overflow-hidden shadow-xs transition-colors"
                  >
                    <div className={`h-1 w-full bg-gradient-to-r ${grad}`} />
                    <div className="p-3.5 flex items-start justify-between gap-2">
                      <div className="min-w-0 space-y-1">
                        <div className="flex items-center gap-2">
                          <span className={`px-2 py-0.5 rounded-md bg-gradient-to-r ${grad} text-white font-mono text-[11px] font-bold`}>
                            {s.kode_sesi}
                          </span>
                          <span className="text-xs font-bold text-slate-900 truncate">{s.nama_sesi}</span>
                        </div>
                        <div className="flex items-center gap-2 text-xs text-slate-600 font-mono tabular-nums">
                          <Clock className="w-3.5 h-3.5 text-indigo-500 shrink-0" />
                          <span>
                            {s.waktu_mulai} – {s.waktu_akhir}
                          </span>
                        </div>
                        <div className="text-[11px] text-slate-500 tabular-nums">
                          {pesertaCount} peserta terpetakan
                        </div>
                      </div>
                      <div className="flex items-center gap-1 shrink-0">
                        <button
                          type="button"
                          onClick={() => {
                            setConfirmDeleteId(null);
                            setSesiForm(s);
                          }}
                          className="p-1.5 text-slate-500 hover:text-indigo-700 hover:bg-indigo-50 rounded-lg cursor-pointer"
                          title="Edit sesi"
                        >
                          <Edit2 className="w-3.5 h-3.5" />
                        </button>
                        {confirmDeleteId === s.id_sesi ? (
                          <div className="flex items-center gap-1">
                            <button
                              type="button"
                              onClick={async () => {
                                await apiFetch(`/api/cbt/sesi/${s.id_sesi}`, { method: 'DELETE' });
                                setConfirmDeleteId(null);
                                await onRefresh();
                                notify('Sesi ujian dihapus.');
                              }}
                              className="px-2 py-1 text-[11px] font-semibold bg-rose-600 text-white rounded-md cursor-pointer"
                            >
                              Hapus
                            </button>
                            <button
                              type="button"
                              onClick={() => setConfirmDeleteId(null)}
                              className="p-1 text-slate-500 hover:bg-slate-100 rounded-md cursor-pointer"
                            >
                              <X className="w-3.5 h-3.5" />
                            </button>
                          </div>
                        ) : (
                          <button
                            type="button"
                            onClick={() => setConfirmDeleteId(s.id_sesi)}
                            className="p-1.5 text-slate-500 hover:text-rose-600 hover:bg-rose-50 rounded-lg cursor-pointer"
                            title="Hapus sesi"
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
          </div>
        </section>
      </div>
    );
  }

  // --- RUANG UJIAN ---
  if (route === 'cbtruang') {
    const roomGradients = [
      'from-purple-500 to-fuchsia-600',
      'from-teal-500 to-emerald-600',
      'from-sky-500 to-indigo-600',
      'from-amber-500 to-orange-600',
    ];
    return (
      <div className="space-y-3">
        <section className="relative overflow-hidden rounded-xl bg-gradient-to-br from-purple-600 via-violet-600 to-fuchsia-600 cbt-animated-gradient text-white px-4 py-3.5 shadow-md cbt-fade-up">
          <span
            aria-hidden="true"
            className="pointer-events-none absolute -top-12 -right-10 w-44 h-44 rounded-full bg-white/15 blur-2xl cbt-float-orb"
          />
          <div className="relative flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div className="flex items-start gap-3">
              <div className="w-10 h-10 rounded-xl bg-white/15 border border-white/25 flex items-center justify-center shrink-0">
                <DoorOpen className="w-5 h-5 text-fuchsia-100" />
              </div>
              <div>
                <div className="text-[11px] font-semibold text-fuchsia-100">Data Ujian · Lokasi Pelaksanaan</div>
                <h2 className="font-display text-lg sm:text-xl font-bold tracking-tight">Ruang Ujian CBT 2</h2>
                <p className="text-xs text-purple-100/90 mt-0.5">
                  Kelola daftar ruang laboratorium komputer atau ruang kelas ujian.
                </p>
              </div>
            </div>
            <div className="rounded-xl bg-white/15 border border-white/25 px-3.5 py-2 text-center min-w-[84px] shrink-0">
              <div className="text-lg font-extrabold tabular-nums">{db.cbt_ruang.length}</div>
              <div className="text-[11px] text-fuchsia-100">Ruang Aktif</div>
            </div>
          </div>
        </section>

        {msg && (
          <div className="px-3.5 py-2 bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-medium rounded-xl flex items-center gap-2">
            <CheckCircle2 className="w-4 h-4 shrink-0" />
            <span>{msg}</span>
          </div>
        )}

        <section className="bg-white border border-purple-200/80 rounded-xl overflow-hidden shadow-xs">
          <div className="h-1 w-full bg-gradient-to-r from-purple-500 via-violet-500 to-fuchsia-500" />
          <div className="p-3 sm:p-3.5 space-y-3">
            <form
              onSubmit={async (e) => {
                e.preventDefault();
                await apiFetch('/api/cbt/ruang', { method: 'POST', body: JSON.stringify(ruangForm) });
                setRuangForm({ nama_ruang: '', kode_ruang: '' });
                await onRefresh();
                notify('Ruang ujian berhasil disimpan.');
              }}
              className="flex flex-wrap items-center gap-2 p-3 bg-gradient-to-r from-purple-50/70 via-fuchsia-50/40 to-white border border-purple-200/70 rounded-xl"
            >
              <input
                type="text"
                required
                placeholder="Nama Ruang (mis. Lab Komputer 1)"
                value={ruangForm.nama_ruang}
                onChange={(e) => setRuangForm({ ...ruangForm, nama_ruang: e.target.value })}
                className="flex-1 min-w-[200px] px-3 py-1.5 text-xs bg-white border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-500"
              />
              <input
                type="text"
                required
                placeholder="Kode (LAB-1)"
                value={ruangForm.kode_ruang}
                onChange={(e) => setRuangForm({ ...ruangForm, kode_ruang: e.target.value.toUpperCase() })}
                className="w-36 px-3 py-1.5 text-xs font-mono uppercase bg-white border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-500"
              />
              {ruangForm.id_ruang && (
                <button
                  type="button"
                  onClick={() => setRuangForm({ nama_ruang: '', kode_ruang: '' })}
                  className="px-3 py-1.5 text-xs font-medium text-slate-600 bg-white border border-slate-200 rounded-lg cursor-pointer"
                >
                  Batal
                </button>
              )}
              <button
                type="submit"
                className="px-3.5 py-1.5 bg-gradient-to-r from-purple-600 to-fuchsia-600 hover:from-purple-700 hover:to-fuchsia-700 text-white text-xs font-semibold rounded-lg inline-flex items-center gap-1.5 cursor-pointer shadow-xs"
              >
                <Plus className="w-3.5 h-3.5" />
                <span>{ruangForm.id_ruang ? 'Perbarui' : 'Simpan Ruang'}</span>
              </button>
            </form>

            <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
              {db.cbt_ruang.map((r, idx) => {
                const grad = roomGradients[idx % roomGradients.length];
                const totalMapped = db.cbt_sesi_siswa.filter((x) => x.ruang_id === r.id_ruang).length;
                return (
                  <div
                    key={r.id_ruang}
                    className="rounded-xl border border-slate-200 hover:border-purple-300 bg-white overflow-hidden shadow-xs transition-colors"
                  >
                    <div className={`h-1 w-full bg-gradient-to-r ${grad}`} />
                    <div className="p-3.5 flex items-center justify-between gap-2">
                      <div className="flex items-center gap-2.5 min-w-0">
                        <div className={`w-9 h-9 rounded-lg bg-gradient-to-br ${grad} text-white flex items-center justify-center shrink-0`}>
                          <DoorOpen className="w-4 h-4" />
                        </div>
                        <div className="min-w-0">
                          <div className="font-mono text-[11px] font-bold text-purple-700">{r.kode_ruang}</div>
                          <div className="text-xs font-bold text-slate-900 truncate">{r.nama_ruang}</div>
                          <div className="text-[11px] text-slate-500 tabular-nums">{totalMapped} peserta terjadwal</div>
                        </div>
                      </div>
                      <div className="flex items-center gap-1 shrink-0">
                        <button
                          type="button"
                          onClick={() => {
                            setConfirmDeleteId(null);
                            setRuangForm(r);
                          }}
                          className="p-1.5 text-slate-500 hover:text-indigo-700 hover:bg-indigo-50 rounded-lg cursor-pointer"
                        >
                          <Edit2 className="w-3.5 h-3.5" />
                        </button>
                        {confirmDeleteId === r.id_ruang ? (
                          <div className="flex items-center gap-1">
                            <button
                              type="button"
                              onClick={async () => {
                                await apiFetch(`/api/cbt/ruang/${r.id_ruang}`, { method: 'DELETE' });
                                setConfirmDeleteId(null);
                                await onRefresh();
                                notify('Ruang ujian dihapus.');
                              }}
                              className="px-2 py-1 text-[11px] font-semibold bg-rose-600 text-white rounded-md cursor-pointer"
                            >
                              Hapus
                            </button>
                            <button
                              type="button"
                              onClick={() => setConfirmDeleteId(null)}
                              className="p-1 text-slate-500 hover:bg-slate-100 rounded-md cursor-pointer"
                            >
                              <X className="w-3.5 h-3.5" />
                            </button>
                          </div>
                        ) : (
                          <button
                            type="button"
                            onClick={() => setConfirmDeleteId(r.id_ruang)}
                            className="p-1.5 text-slate-500 hover:text-rose-600 hover:bg-rose-50 rounded-lg cursor-pointer"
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
          </div>
        </section>
      </div>
    );
  }

  // --- ATUR RUANG & SESI SISWA ---
  if (route === 'cbtsesisiswa') {
    const defaultRuangId = db.cbt_ruang[0]?.id_ruang ?? 1;
    const defaultSesiId = db.cbt_sesi[0]?.id_sesi ?? 1;
    const sesiTingkatOptions = Array.from(
      new Set(
        (db.master_kelas.length > 0
          ? db.master_kelas.map((k) => parseKelasTingkat(k.level_id || k.nama_kelas))
          : (db.level_kelas || []).map((l) => parseKelasTingkat(l.level))
        ).filter((lvl) => lvl !== '')
      )
    ).sort((a, b) => a.localeCompare(b, 'id', { numeric: true }));

    const effectiveSesiTingkat = sesiTingkatOptions.includes(sesiTingkatFilter)
      ? sesiTingkatFilter
      : (sesiTingkatOptions[0] ?? '');

    const kelasInSesiTingkat = db.master_kelas
      .filter(
        (k) =>
          !effectiveSesiTingkat ||
          parseKelasTingkat(k.level_id || k.nama_kelas) === effectiveSesiTingkat
      )
      .sort((a, b) => a.nama_kelas.localeCompare(b.nama_kelas, 'id', { numeric: true }));

    const activeKelasFilter = kelasInSesiTingkat.some(
      (k) => String(k.id_kelas) === sesiKelasFilter
    )
      ? sesiKelasFilter
      : String(kelasInSesiTingkat[0]?.id_kelas ?? '');
    const activeKelas = kelasInSesiTingkat.find(
      (k) => String(k.id_kelas) === activeKelasFilter
    );
    const q = searchQuery.trim().toLowerCase();
    const filteredSiswa = db.master_siswa.filter((s) => {
      if (!activeKelasFilter) return false;
      const ks =
        db.kelas_siswa.find((k) => k.id_siswa === s.id_siswa && k.id_tp === activeTp) ||
        db.kelas_siswa.find((k) => k.id_siswa === s.id_siswa);
      const inClass = ks
        ? String(ks.id_kelas) === activeKelasFilter
        : Array.isArray(activeKelas?.jumlah_siswa) &&
          activeKelas.jumlah_siswa.some((id) => Number(id) === s.id_siswa);
      if (!inClass) return false;
      if (!q) return true;
      return s.nama.toLowerCase().includes(q) || s.nis.toLowerCase().includes(q);
    });

    const applyBulkToClass = async () => {
      if (!bulkRuangId && !bulkSesiId) {
        notify('Pilih Ruang Ujian atau Sesi terlebih dahulu.');
        return;
      }
      setBulkApplying(true);
      try {
        const items = filteredSiswa.map((s) => {
          const ks = db.kelas_siswa.find((k) => k.id_siswa === s.id_siswa && k.id_tp === activeTp);
          const ss = db.cbt_sesi_siswa.find((x) => x.siswa_id === s.id_siswa && x.tp_id === activeTp);
          return {
            siswa_id: s.id_siswa,
            kelas_id: ks?.id_kelas || activeKelas?.id_kelas || db.master_kelas[0]?.id_kelas || 1,
            ruang_id: bulkRuangId ? Number(bulkRuangId) : ss?.ruang_id || defaultRuangId,
            sesi_id: bulkSesiId ? Number(bulkSesiId) : ss?.sesi_id || defaultSesiId,
          };
        });
        await apiFetch('/api/cbt/sesi-siswa', {
          method: 'POST',
          body: JSON.stringify({ items }),
        });
        await onRefresh();
        const parts: string[] = [];
        if (bulkRuangId) {
          parts.push(db.cbt_ruang.find((r) => String(r.id_ruang) === bulkRuangId)?.nama_ruang || 'Ruang');
        }
        if (bulkSesiId) {
          parts.push(db.cbt_sesi.find((se) => String(se.id_sesi) === bulkSesiId)?.nama_sesi || 'Sesi');
        }
        notify(`${parts.join(' · ')} diterapkan ke ${items.length} peserta kelas ${activeKelas?.nama_kelas || ''}.`);
      } finally {
        setBulkApplying(false);
      }
    };

    return (
      <div className="space-y-3">
        <section className="relative overflow-hidden rounded-xl bg-gradient-to-br from-teal-600 via-emerald-600 to-cyan-600 cbt-animated-gradient text-white px-4 py-3.5 shadow-md cbt-fade-up">
          <span
            aria-hidden="true"
            className="pointer-events-none absolute -top-12 -right-10 w-44 h-44 rounded-full bg-white/15 blur-2xl cbt-float-orb"
          />
          <div className="relative flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div className="flex items-start gap-3">
              <div className="w-10 h-10 rounded-xl bg-white/15 border border-white/25 flex items-center justify-center shrink-0">
                <UserCheck className="w-5 h-5 text-emerald-100" />
              </div>
              <div>
                <div className="text-[11px] font-semibold text-emerald-100">Data Ujian · Distribusi Peserta</div>
                <h2 className="font-display text-lg sm:text-xl font-bold tracking-tight">Atur Ruang &amp; Sesi Peserta</h2>
                <p className="text-xs text-teal-50/90 mt-0.5 tabular-nums">
                  {filteredSiswa.length} peserta ditampilkan · {db.master_kelas.length} kelas tersinkron
                </p>
              </div>
            </div>
            <div className="flex items-center gap-2 shrink-0">
              <div className="rounded-xl bg-white/15 border border-white/25 px-3 py-1.5 text-center min-w-[74px]">
                <div className="text-base font-extrabold tabular-nums">{db.cbt_ruang.length}</div>
                <div className="text-[10px] text-emerald-100">Ruang</div>
              </div>
              <div className="rounded-xl bg-white/15 border border-white/25 px-3 py-1.5 text-center min-w-[74px]">
                <div className="text-base font-extrabold tabular-nums">{db.cbt_sesi.length}</div>
                <div className="text-[10px] text-emerald-100">Sesi</div>
              </div>
            </div>
          </div>
        </section>

        {msg && (
          <div className="px-3.5 py-2 bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-medium rounded-xl flex items-center gap-2">
            <CheckCircle2 className="w-4 h-4 shrink-0" />
            <span>{msg}</span>
          </div>
        )}

        <section className="bg-white border border-teal-200/80 rounded-xl overflow-hidden shadow-xs">
          <div className="h-1 w-full bg-gradient-to-r from-teal-500 via-emerald-500 to-cyan-500" />
          <div className="p-3 sm:p-3.5 space-y-3">
            <div className="flex flex-wrap items-center justify-between gap-2.5">
              <div className="flex flex-wrap items-center gap-2">
                <div className="flex items-center gap-1.5">
                  <label
                    htmlFor="cbt2-sesi-tingkat-filter"
                    className="text-[11px] font-semibold text-slate-500 whitespace-nowrap"
                  >
                    Tingkat
                  </label>
                  <select
                    id="cbt2-sesi-tingkat-filter"
                    value={effectiveSesiTingkat}
                    onChange={(e) => {
                      const nextLvl = e.target.value;
                      setSesiTingkatFilter(nextLvl);
                      const firstKelas = db.master_kelas
                        .filter((k) => parseKelasTingkat(k.level_id || k.nama_kelas) === nextLvl)
                        .sort((a, b) => a.nama_kelas.localeCompare(b.nama_kelas, 'id', { numeric: true }))[0];
                      setSesiKelasFilter(firstKelas ? String(firstKelas.id_kelas) : '');
                    }}
                    className="px-2.5 py-1.5 text-xs font-semibold bg-slate-50 border border-slate-300 rounded-lg text-slate-800"
                  >
                    {sesiTingkatOptions.length === 0 ? (
                      <option value="">Belum ada tingkat</option>
                    ) : (
                      sesiTingkatOptions.map((lvl) => (
                        <option key={lvl} value={lvl}>
                          Tingkat {lvl}
                        </option>
                      ))
                    )}
                  </select>
                </div>
                <div className="flex items-center gap-1.5">
                  <label
                    htmlFor="cbt2-sesi-kelas-filter"
                    className="text-[11px] font-semibold text-slate-500 whitespace-nowrap"
                  >
                    Kelas
                  </label>
                  <select
                    id="cbt2-sesi-kelas-filter"
                    value={activeKelasFilter}
                    onChange={(e) => setSesiKelasFilter(e.target.value)}
                    className="px-3 py-1.5 text-xs font-semibold bg-slate-50 border border-slate-300 rounded-lg text-slate-800"
                  >
                    {kelasInSesiTingkat.length === 0 ? (
                      <option value="">Belum ada kelas</option>
                    ) : (
                      kelasInSesiTingkat.map((k) => (
                        <option key={k.id_kelas} value={String(k.id_kelas)}>
                          Kelas {k.nama_kelas}
                        </option>
                      ))
                    )}
                  </select>
                </div>
                <div className="relative min-w-[180px]">
                  <Search className="w-3.5 h-3.5 text-slate-400 absolute left-2.5 top-1/2 -translate-y-1/2 pointer-events-none" />
                  <input
                    type="text"
                    value={searchQuery}
                    onChange={(e) => setSearchQuery(e.target.value)}
                    placeholder="Cari nama / NIS..."
                    className="pl-8 pr-3 py-1.5 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-teal-500"
                  />
                </div>
              </div>
              <button
                type="button"
                onClick={async () => {
                  await apiFetch('/api/sync-master', { method: 'POST' });
                  await onRefresh();
                  notify('Data kelas & siswa berhasil disinkronkan.');
                }}
                className="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-teal-800 bg-teal-50 hover:bg-teal-100 border border-teal-200 rounded-lg cursor-pointer"
              >
                <RefreshCw className="w-3.5 h-3.5" />
                <span>Sinkronkan</span>
              </button>
            </div>

            {filteredSiswa.length > 0 && (
              <div className="flex flex-wrap items-center justify-between gap-2.5 px-3 py-2.5 bg-gradient-to-r from-emerald-50/80 via-teal-50/60 to-cyan-50/60 border border-teal-200 rounded-xl">
                <div className="text-xs font-semibold text-slate-800">
                  Terapkan massal ke kelas <span className="text-teal-800">{activeKelas?.nama_kelas || '-'}</span>{' '}
                  <span className="text-slate-500 font-normal tabular-nums">({filteredSiswa.length} siswa)</span>
                </div>
                <div className="flex flex-wrap items-center gap-2">
                  <select
                    aria-label="Pilih ruang ujian massal"
                    value={bulkRuangId}
                    onChange={(e) => setBulkRuangId(e.target.value)}
                    className="px-2.5 py-1.5 text-xs bg-white border border-slate-300 rounded-lg text-slate-800"
                  >
                    <option value="">-- Pilih Semua Ruang --</option>
                    {db.cbt_ruang.map((r) => (
                      <option key={r.id_ruang} value={String(r.id_ruang)}>
                        {r.nama_ruang}
                      </option>
                    ))}
                  </select>
                  <select
                    aria-label="Pilih sesi massal"
                    value={bulkSesiId}
                    onChange={(e) => setBulkSesiId(e.target.value)}
                    className="px-2.5 py-1.5 text-xs bg-white border border-slate-300 rounded-lg text-slate-800"
                  >
                    <option value="">-- Pilih Semua Sesi --</option>
                    {db.cbt_sesi.map((se) => (
                      <option key={se.id_sesi} value={String(se.id_sesi)}>
                        {se.nama_sesi}
                      </option>
                    ))}
                  </select>
                  <button
                    type="button"
                    disabled={bulkApplying || (!bulkRuangId && !bulkSesiId)}
                    onClick={applyBulkToClass}
                    className="px-3 py-1.5 text-xs font-semibold text-white bg-gradient-to-r from-teal-600 to-emerald-600 hover:from-teal-700 hover:to-emerald-700 disabled:opacity-50 rounded-lg cursor-pointer"
                  >
                    {bulkApplying ? 'Menerapkan...' : 'Terapkan ke Kelas'}
                  </button>
                </div>
              </div>
            )}

            <div className="overflow-x-auto">
              <table className="w-full text-xs">
                <thead>
                  <tr className="border-b border-slate-200 text-slate-500 text-left">
                    <th className="py-2 pr-3 font-semibold">NIS</th>
                    <th className="py-2 pr-3 font-semibold">Nama Siswa</th>
                    <th className="py-2 pr-3 font-semibold">Kelas</th>
                    <th className="py-2 pr-3 font-semibold">Ruang Ujian</th>
                    <th className="py-2 font-semibold">Sesi</th>
                  </tr>
                </thead>
                <tbody className="divide-y divide-slate-100">
                  {filteredSiswa.map((s) => {
                    const ks = db.kelas_siswa.find((k) => k.id_siswa === s.id_siswa && k.id_tp === activeTp);
                    const kls = db.master_kelas.find((c) => c.id_kelas === ks?.id_kelas);
                    const ss = db.cbt_sesi_siswa.find((x) => x.siswa_id === s.id_siswa && x.tp_id === activeTp);
                    return (
                      <tr key={s.id_siswa} className="hover:bg-teal-50/30 transition-colors">
                        <td className="py-2 pr-3 font-mono tabular-nums text-slate-600">{s.nis}</td>
                        <td className="py-2 pr-3 font-semibold text-slate-900">{s.nama}</td>
                        <td className="py-2 pr-3 text-slate-600">{kls?.nama_kelas || '-'}</td>
                        <td className="py-1.5 pr-3">
                          <select
                            value={ss?.ruang_id || defaultRuangId}
                            onChange={async (e) => {
                              await apiFetch('/api/cbt/sesi-siswa', {
                                method: 'POST',
                                body: JSON.stringify({
                                  items: [
                                    {
                                      siswa_id: s.id_siswa,
                                      kelas_id: kls?.id_kelas || db.master_kelas[0]?.id_kelas || 1,
                                      ruang_id: Number(e.target.value),
                                      sesi_id: ss?.sesi_id || defaultSesiId,
                                    },
                                  ],
                                }),
                              });
                              await onRefresh();
                              notify(`Ruang ${s.nama} diperbarui.`);
                            }}
                            className="px-2.5 py-1 text-xs bg-white border border-slate-300 rounded-md text-violet-800 font-medium"
                          >
                            {db.cbt_ruang.map((r) => (
                              <option key={r.id_ruang} value={r.id_ruang}>
                                {r.nama_ruang}
                              </option>
                            ))}
                          </select>
                        </td>
                        <td className="py-1.5">
                          <select
                            value={ss?.sesi_id || defaultSesiId}
                            onChange={async (e) => {
                              await apiFetch('/api/cbt/sesi-siswa', {
                                method: 'POST',
                                body: JSON.stringify({
                                  items: [
                                    {
                                      siswa_id: s.id_siswa,
                                      kelas_id: kls?.id_kelas || db.master_kelas[0]?.id_kelas || 1,
                                      ruang_id: ss?.ruang_id || defaultRuangId,
                                      sesi_id: Number(e.target.value),
                                    },
                                  ],
                                }),
                              });
                              await onRefresh();
                              notify(`Sesi ${s.nama} diperbarui.`);
                            }}
                            className="px-2.5 py-1 text-xs bg-white border border-slate-300 rounded-md text-teal-800 font-medium"
                          >
                            {db.cbt_sesi.map((se) => (
                              <option key={se.id_sesi} value={se.id_sesi}>
                                {se.nama_sesi}
                              </option>
                            ))}
                          </select>
                        </td>
                      </tr>
                    );
                  })}
                </tbody>
              </table>
            </div>
          </div>
        </section>
      </div>
    );
  }

  // --- NOMOR PESERTA ---
  if (route === 'cbtnomorpeserta') {
    const formatTingkatLabel = (lvl: number) => {
      const roman: Record<number, string> = { 7: 'VII', 8: 'VIII', 9: 'IX', 10: 'X', 11: 'XI', 12: 'XII' };
      return roman[lvl] ? `Tingkat ${roman[lvl]} (${lvl})` : `Tingkat ${lvl}`;
    };
    const levelIds = Array.from(new Set(db.master_kelas.map((k) => k.level_id))).sort((a, b) => a - b);
    const activeTingkat = levelIds.some((lvl) => String(lvl) === nomorTingkatFilter)
      ? nomorTingkatFilter
      : levelIds.length > 0
      ? String(levelIds[0])
      : '';
    const kelasByTingkat = db.master_kelas.filter((k) => String(k.level_id) === activeTingkat);
    const activeKelasId =
      nomorKelasFilter === 'ALL'
        ? 'ALL'
        : kelasByTingkat.some((k) => String(k.id_kelas) === nomorKelasFilter)
        ? nomorKelasFilter
        : String(kelasByTingkat[0]?.id_kelas ?? 'ALL');
    const activeKelasObj =
      activeKelasId === 'ALL'
        ? undefined
        : kelasByTingkat.find((k) => String(k.id_kelas) === activeKelasId);
    const kelasByTingkatIds = new Set(kelasByTingkat.map((k) => String(k.id_kelas)));
    const findSiswaKelas = (idSiswa: number) =>
      db.kelas_siswa.find((k) => k.id_siswa === idSiswa && k.id_tp === activeTp) ||
      db.kelas_siswa.find((k) => k.id_siswa === idSiswa);
    const filteredSiswa = db.master_siswa.filter((s) => {
      if (!activeKelasId) return false;
      const ks = findSiswaKelas(s.id_siswa);
      const kid = String(ks?.id_kelas ?? '');
      if (activeKelasId === 'ALL') return kelasByTingkatIds.has(kid);
      return kid === activeKelasId;
    });

    return (
      <div className="space-y-3">
        <section className="relative overflow-hidden rounded-xl bg-gradient-to-br from-blue-600 via-indigo-600 to-violet-600 cbt-animated-gradient text-white px-4 py-3.5 shadow-md cbt-fade-up">
          <span
            aria-hidden="true"
            className="pointer-events-none absolute -top-12 -right-10 w-44 h-44 rounded-full bg-white/15 blur-2xl cbt-float-orb"
          />
          <div className="relative flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div className="flex items-start gap-3">
              <div className="w-10 h-10 rounded-xl bg-white/15 border border-white/25 flex items-center justify-center shrink-0">
                <IdCard className="w-5 h-5 text-blue-100" />
              </div>
              <div>
                <div className="text-[11px] font-semibold text-blue-100">Data Ujian · Identitas Peserta</div>
                <h2 className="font-display text-lg sm:text-xl font-bold tracking-tight">Nomor Peserta Ujian</h2>
                <p className="text-xs text-blue-100/90 mt-0.5 tabular-nums">
                  {filteredSiswa.length} peserta ditampilkan ·{' '}
                  {activeKelasId === 'ALL'
                    ? `Semua Kelas (${formatTingkatLabel(Number(activeTingkat))})`
                    : `Kelas ${activeKelasObj?.nama_kelas || '-'}`}
                </p>
              </div>
            </div>
            <div className="rounded-xl bg-white/15 border border-white/25 px-3.5 py-2 text-center min-w-[84px] shrink-0">
              <div className="text-lg font-extrabold tabular-nums">{db.cbt_nomor_peserta.length}</div>
              <div className="text-[11px] text-blue-100">Terbit</div>
            </div>
          </div>
        </section>

        {msg && (
          <div className="px-3.5 py-2 bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-medium rounded-xl flex items-center gap-2">
            <CheckCircle2 className="w-4 h-4 shrink-0" />
            <span>{msg}</span>
          </div>
        )}

        <section className="bg-white border border-indigo-200/80 rounded-xl overflow-hidden shadow-xs">
          <div className="h-1 w-full bg-gradient-to-r from-blue-500 via-indigo-500 to-violet-500" />
          <div className="p-3 sm:p-3.5 space-y-3">
            <div className="flex flex-wrap items-center justify-between gap-2.5">
              <div className="flex flex-wrap items-center gap-2">
                <select
                  id="cbt2-nomor-tingkat-filter"
                  value={activeTingkat}
                  onChange={(e) => {
                    const nextLvl = e.target.value;
                    setNomorTingkatFilter(nextLvl);
                    if (nomorKelasFilter !== 'ALL') {
                      const firstKelas = db.master_kelas.find((k) => String(k.level_id) === nextLvl);
                      setNomorKelasFilter(firstKelas ? String(firstKelas.id_kelas) : 'ALL');
                    }
                  }}
                  className="px-3 py-1.5 text-xs font-semibold bg-slate-50 border border-slate-300 rounded-lg text-slate-800"
                >
                  {levelIds.map((lvl) => (
                    <option key={lvl} value={String(lvl)}>
                      {formatTingkatLabel(lvl)}
                    </option>
                  ))}
                </select>
                <select
                  id="cbt2-nomor-kelas-filter"
                  value={activeKelasId}
                  onChange={(e) => setNomorKelasFilter(e.target.value)}
                  className="px-3 py-1.5 text-xs font-semibold bg-slate-50 border border-slate-300 rounded-lg text-slate-800"
                >
                  <option value="ALL">Semua Kelas</option>
                  {kelasByTingkat.map((k) => (
                    <option key={k.id_kelas} value={String(k.id_kelas)}>
                      Kelas {k.nama_kelas}
                    </option>
                  ))}
                </select>
              </div>
              <button
                type="button"
                onClick={async () => {
                  const classCounter = new Map<string, number>();
                  const items = filteredSiswa.map((s) => {
                    const ks = findSiswaKelas(s.id_siswa);
                    const kls = db.master_kelas.find((c) => c.id_kelas === ks?.id_kelas);
                    const ss = db.cbt_sesi_siswa.find((x) => x.siswa_id === s.id_siswa && x.tp_id === activeTp);
                    const kKey = String(kls?.id_kelas ?? '0');
                    const seq = (classCounter.get(kKey) ?? 0) + 1;
                    classCounter.set(kKey, seq);
                    return {
                      id_siswa: s.id_siswa,
                      nomor_peserta: `${String(ss?.ruang_id || 1).padStart(2, '0')}-${kls?.kode_kelas || '00'}-${String(seq).padStart(3, '0')}`,
                    };
                  });
                  if (items.length === 0) {
                    notify('Tidak ada peserta pada pilihan ini.');
                    return;
                  }
                  await apiFetch('/api/cbt/nomor-peserta', { method: 'POST', body: JSON.stringify({ items }) });
                  await onRefresh();
                  notify(
                    activeKelasId === 'ALL'
                      ? `Nomor peserta semua kelas (${formatTingkatLabel(Number(activeTingkat))}) berhasil digenerate.`
                      : `Nomor peserta kelas ${activeKelasObj?.nama_kelas || ''} berhasil digenerate.`
                  );
                }}
                className="px-3.5 py-1.5 bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 text-white text-xs font-semibold rounded-lg cursor-pointer shadow-xs"
              >
                Generate Nomor Otomatis
              </button>
            </div>

            <div className="overflow-x-auto">
              <table className="w-full text-xs">
                <thead>
                  <tr className="border-b border-slate-200 text-slate-500 text-left">
                    <th className="py-2 pr-3 font-semibold">NIS</th>
                    <th className="py-2 pr-3 font-semibold">Nama Siswa</th>
                    <th className="py-2 pr-3 font-semibold">Kelas</th>
                    <th className="py-2 font-semibold">Nomor Peserta</th>
                  </tr>
                </thead>
                <tbody className="divide-y divide-slate-100">
                  {filteredSiswa.map((s) => {
                    const ks = findSiswaKelas(s.id_siswa);
                    const kls = db.master_kelas.find((c) => c.id_kelas === ks?.id_kelas);
                    const np = db.cbt_nomor_peserta.find((n) => n.id_siswa === s.id_siswa && n.id_tp === activeTp);
                    return (
                      <tr key={s.id_siswa} className="hover:bg-blue-50/30 transition-colors">
                        <td className="py-2 pr-3 font-mono tabular-nums text-slate-600">{s.nis}</td>
                        <td className="py-2 pr-3 font-semibold text-slate-900">{s.nama}</td>
                        <td className="py-2 pr-3 text-slate-600">{kls?.nama_kelas || '-'}</td>
                        <td className="py-1.5">
                          <input
                            key={`${s.id_siswa}-${np?.nomor_peserta || ''}`}
                            type="text"
                            defaultValue={np?.nomor_peserta || ''}
                            placeholder="Belum diatur"
                            onBlur={async (e) => {
                              await apiFetch('/api/cbt/nomor-peserta', {
                                method: 'POST',
                                body: JSON.stringify({ items: [{ id_siswa: s.id_siswa, nomor_peserta: e.target.value }] }),
                              });
                              await onRefresh();
                            }}
                            className="px-2.5 py-1 text-xs font-mono font-bold text-indigo-800 bg-indigo-50/40 focus:bg-white border border-slate-300 rounded-md w-44"
                          />
                        </td>
                      </tr>
                    );
                  })}
                </tbody>
              </table>
            </div>
          </div>
        </section>
      </div>
    );
  }

  // --- PENGAWAS ---
  const activeRuangId = db.cbt_ruang.some((r) => r.id_ruang === pengawasRuangId)
    ? pengawasRuangId
    : db.cbt_ruang[0]?.id_ruang ?? 1;
  const activeSesiId = db.cbt_sesi.some((s) => s.id_sesi === pengawasSesiId)
    ? pengawasSesiId
    : db.cbt_sesi[0]?.id_sesi ?? 1;

  const selectedRuang = db.cbt_ruang.find((r) => r.id_ruang === activeRuangId);
  const selectedSesi = db.cbt_sesi.find((s) => s.id_sesi === activeSesiId);

  const getPengawasEntry = (idJadwal: number) =>
    db.cbt_pengawas.find(
      (p) => p.id_jadwal === idJadwal && p.id_ruang === activeRuangId && p.id_sesi === activeSesiId
    ) ||
    (activeRuangId === 1 && activeSesiId === 1
      ? db.cbt_pengawas.find((p) => p.id_jadwal === idJadwal)
      : undefined);

  const enrichedJadwal = db.cbt_jadwal.map((j) => {
    const bank = db.cbt_bank_soal.find((b) => b.id_bank === j.id_bank);
    const mapel = db.master_mapel.find((m) => m.id_mapel === bank?.bank_mapel_id);
    const jenis = db.cbt_jenis.find((jn) => jn.id_jenis === j.id_jenis);
    const pws = getPengawasEntry(j.id_jadwal);
    const guruIds = Array.isArray(pws?.id_guru) ? pws.id_guru.map(Number) : [];
    const guruNames = guruIds
      .map((gid) => db.master_guru.find((g) => g.id_guru === gid)?.nama_guru)
      .filter((name): name is string => Boolean(name));
    return {
      jadwal: j,
      bank,
      mapel,
      jenis,
      guruIds,
      guruNames,
      title: mapel?.nama_mapel || bank?.bank_nama || `Jadwal #${j.id_jadwal}`,
    };
  });

  const assignedJadwalCount = enrichedJadwal.filter((item) => item.guruIds.length > 0).length;
  const unassignedJadwalCount = enrichedJadwal.length - assignedJadwalCount;

  const q = searchQuery.trim().toLowerCase();
  const filteredJadwal = enrichedJadwal.filter((item) => {
    if (pengawasStatusFilter === 'assigned' && item.guruIds.length === 0) return false;
    if (pengawasStatusFilter === 'unassigned' && item.guruIds.length > 0) return false;
    if (!q) return true;
    const hay = [
      item.title,
      item.bank?.bank_kode || '',
      item.bank?.bank_nama || '',
      item.jenis?.kode_jenis || '',
      item.guruNames.join(' '),
    ]
      .join(' ')
      .toLowerCase();
    return hay.includes(q);
  });

  const modalItem =
    pengawasModalJadwalId !== null
      ? enrichedJadwal.find((item) => item.jadwal.id_jadwal === pengawasModalJadwalId) ?? null
      : null;

  const teacherQuery = pengawasTeacherSearch.trim().toLowerCase();
  const filteredTeachers = db.master_guru.filter((g) => {
    if (!teacherQuery) return true;
    return `${g.nama_guru} ${g.nip || ''} ${g.kode_guru || ''}`.toLowerCase().includes(teacherQuery);
  });

  const openPengawasModal = (idJadwal: number, currentIds: number[]) => {
    setPengawasModalJadwalId(idJadwal);
    setPengawasDraftGuruIds([...currentIds]);
    setPengawasTeacherSearch('');
  };

  const closePengawasModal = () => {
    if (pengawasSaving) return;
    setPengawasModalJadwalId(null);
    setPengawasTeacherSearch('');
  };

  const toggleDraftGuru = (gid: number) => {
    setPengawasDraftGuruIds((prev) =>
      prev.includes(gid) ? prev.filter((id) => id !== gid) : [...prev, gid]
    );
  };

  const handleSavePengawas = async () => {
    if (!modalItem || pengawasSaving) return;
    setPengawasSaving(true);
    try {
      await apiFetch('/api/cbt/pengawas', {
        method: 'POST',
        body: JSON.stringify({
          id_jadwal: modalItem.jadwal.id_jadwal,
          id_ruang: activeRuangId,
          id_sesi: activeSesiId,
          id_guru: pengawasDraftGuruIds,
        }),
      });
      await onRefresh();
      setPengawasModalJadwalId(null);
      setPengawasTeacherSearch('');
      notify(
        `Pengawas ${modalItem.title} (${selectedRuang?.kode_ruang || `R${activeRuangId}`} · ${
          selectedSesi?.kode_sesi || `S${activeSesiId}`
        }) berhasil disimpan.`
      );
    } finally {
      setPengawasSaving(false);
    }
  };

  const assignedPct =
    enrichedJadwal.length > 0 ? Math.round((assignedJadwalCount / enrichedJadwal.length) * 100) : 0;

  const avatarPalette = [
    'bg-indigo-100 text-indigo-700',
    'bg-emerald-100 text-emerald-700',
    'bg-sky-100 text-sky-700',
    'bg-violet-100 text-violet-700',
    'bg-amber-100 text-amber-800',
    'bg-rose-100 text-rose-700',
  ];
  const getInitials = (name: string) =>
    name
      .trim()
      .split(/\s+/)
      .slice(0, 2)
      .map((part) => part[0]?.toUpperCase() || '')
      .join('') || 'G';

  return (
    <div className="space-y-3">
      {/* Header Berwarna & Ringkas */}
      <section className="rounded-xl bg-gradient-to-r from-indigo-600 via-blue-600 to-cyan-600 text-white shadow-sm overflow-hidden">
        <div className="px-4 py-3 flex flex-col lg:flex-row lg:items-center justify-between gap-3">
          <div className="min-w-0 flex items-start gap-2.5">
            <div className="w-9 h-9 rounded-lg bg-white/15 backdrop-blur-xs flex items-center justify-center shrink-0 mt-0.5">
              <Shield className="w-4.5 h-4.5 text-white" />
            </div>
            <div className="min-w-0">
              <div className="text-[11px] font-medium text-cyan-100 leading-tight">
                Data Ujian <span aria-hidden="true">·</span> Penugasan Pengawas
              </div>
              <h2 className="font-display text-lg font-bold tracking-tight text-white leading-tight mt-0.5">
                Atur Pengawas Ruang Ujian
              </h2>
              <p className="text-[11px] text-blue-100 leading-snug mt-0.5">
                Kelola penugasan guru pengawas per ruang dan sesi dengan cepat dan rapi.
              </p>
            </div>
          </div>

          <div className="grid grid-cols-2 sm:grid-cols-4 gap-2 shrink-0">
            <div className="rounded-lg bg-white/15 backdrop-blur-xs px-3 py-1.5 min-w-[84px]">
              <div className="text-base font-bold text-white font-mono tabular-nums leading-tight">
                {enrichedJadwal.length}
              </div>
              <div className="text-[10px] font-medium text-blue-100 whitespace-nowrap">Total Jadwal</div>
            </div>
            <div className="rounded-lg bg-emerald-500/30 backdrop-blur-xs px-3 py-1.5 min-w-[84px]">
              <div className="text-base font-bold text-emerald-50 font-mono tabular-nums leading-tight">
                {assignedJadwalCount}
              </div>
              <div className="text-[10px] font-medium text-emerald-100 whitespace-nowrap">Sudah Diatur</div>
            </div>
            <div className="rounded-lg bg-amber-400/30 backdrop-blur-xs px-3 py-1.5 min-w-[84px]">
              <div className="text-base font-bold text-amber-50 font-mono tabular-nums leading-tight">
                {unassignedJadwalCount}
              </div>
              <div className="text-[10px] font-medium text-amber-100 whitespace-nowrap">Belum Diatur</div>
            </div>
            <div className="rounded-lg bg-cyan-400/25 backdrop-blur-xs px-3 py-1.5 min-w-[84px]">
              <div className="text-base font-bold text-cyan-50 font-mono tabular-nums leading-tight">
                {db.master_guru.length}
              </div>
              <div className="text-[10px] font-medium text-cyan-100 whitespace-nowrap">Total Guru</div>
            </div>
          </div>
        </div>

        <div className="px-4 pb-2.5 flex items-center gap-2.5">
          <div className="flex-1 h-1.5 rounded-full bg-white/20 overflow-hidden">
            <div
              className="h-full rounded-full bg-gradient-to-r from-emerald-300 to-cyan-200 transition-all duration-300"
              style={{ width: `${assignedPct}%` }}
            />
          </div>
          <span className="text-[10px] font-mono font-semibold text-white/95 tabular-nums whitespace-nowrap">
            {assignedPct}% selesai ({assignedJadwalCount}/{enrichedJadwal.length})
          </span>
        </div>
      </section>

      {msg && (
        <div className="px-3.5 py-2 bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-medium rounded-lg flex items-center justify-between gap-2">
          <div className="flex items-center gap-2">
            <CheckCircle2 className="w-3.5 h-3.5 text-emerald-600 shrink-0" />
            <span>{msg}</span>
          </div>
          <button
            type="button"
            onClick={() => setMsg('')}
            className="text-emerald-700 hover:text-emerald-900 cursor-pointer"
            aria-label="Tutup pemberitahuan"
          >
            <X className="w-3.5 h-3.5" />
          </button>
        </div>
      )}

      {/* Toolbar Filter + Tabel Ringkas */}
      <section className="bg-white border border-indigo-100 rounded-xl shadow-xs overflow-hidden">
        <div className="px-3 py-2 bg-gradient-to-r from-slate-50 via-indigo-50/50 to-cyan-50/40 border-b border-indigo-100 flex flex-col xl:flex-row xl:items-center justify-between gap-2">
          <div className="flex flex-wrap items-center gap-2">
            <div className="relative w-full sm:w-56">
              <Search className="w-3.5 h-3.5 text-indigo-400 absolute left-2.5 top-1/2 -translate-y-1/2 pointer-events-none" />
              <input
                type="text"
                value={searchQuery}
                onChange={(e) => setSearchQuery(e.target.value)}
                placeholder="Cari mapel, kode, atau guru..."
                className="w-full pl-8 pr-7 py-1.5 text-xs bg-white border border-indigo-200/80 rounded-lg text-slate-800 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-indigo-500/25 focus:border-indigo-400 transition-colors"
              />
              {searchQuery && (
                <button
                  type="button"
                  onClick={() => setSearchQuery('')}
                  className="absolute right-2 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-700 cursor-pointer"
                  aria-label="Hapus pencarian"
                >
                  <X className="w-3 h-3" />
                </button>
              )}
            </div>

            {db.cbt_ruang.length > 0 && (
              <label className="flex items-center gap-1.5 text-xs bg-white border border-blue-200/80 rounded-lg pl-2.5 pr-1 py-0.5">
                <DoorOpen className="w-3.5 h-3.5 text-blue-600 shrink-0" />
                <span className="font-semibold text-blue-800 text-[11px] whitespace-nowrap">Ruang</span>
                <select
                  value={activeRuangId}
                  onChange={(e) => setPengawasRuangId(Number(e.target.value))}
                  className="py-1 pl-1 pr-2 text-xs font-medium bg-transparent text-slate-800 focus:outline-none cursor-pointer"
                >
                  {db.cbt_ruang.map((r) => (
                    <option key={r.id_ruang} value={r.id_ruang}>
                      {r.nama_ruang} ({r.kode_ruang})
                    </option>
                  ))}
                </select>
              </label>
            )}

            {db.cbt_sesi.length > 0 && (
              <label className="flex items-center gap-1.5 text-xs bg-white border border-teal-200/80 rounded-lg pl-2.5 pr-1 py-0.5">
                <Clock className="w-3.5 h-3.5 text-teal-600 shrink-0" />
                <span className="font-semibold text-teal-800 text-[11px] whitespace-nowrap">Sesi</span>
                <select
                  value={activeSesiId}
                  onChange={(e) => setPengawasSesiId(Number(e.target.value))}
                  className="py-1 pl-1 pr-2 text-xs font-medium bg-transparent text-slate-800 focus:outline-none cursor-pointer"
                >
                  {db.cbt_sesi.map((s) => (
                    <option key={s.id_sesi} value={s.id_sesi}>
                      {s.nama_sesi} ({s.waktu_mulai.slice(0, 5)}–{s.waktu_akhir.slice(0, 5)})
                    </option>
                  ))}
                </select>
              </label>
            )}
          </div>

          <div className="inline-flex items-center gap-1 p-0.5 bg-white border border-slate-200 rounded-lg self-start xl:self-auto">
            {(
              [
                {
                  id: 'all',
                  label: `Semua (${enrichedJadwal.length})`,
                  activeClass: 'bg-indigo-600 text-white shadow-xs',
                },
                {
                  id: 'assigned',
                  label: `Sudah Diatur (${assignedJadwalCount})`,
                  activeClass: 'bg-emerald-600 text-white shadow-xs',
                },
                {
                  id: 'unassigned',
                  label: `Belum Diatur (${unassignedJadwalCount})`,
                  activeClass: 'bg-amber-500 text-white shadow-xs',
                },
              ] as const
            ).map((tab) => (
              <button
                key={tab.id}
                type="button"
                onClick={() => setPengawasStatusFilter(tab.id)}
                className={`px-2.5 py-1 text-[11px] font-semibold rounded-md transition-colors whitespace-nowrap shrink-0 cursor-pointer ${
                  pengawasStatusFilter === tab.id
                    ? tab.activeClass
                    : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900'
                }`}
              >
                {tab.label}
              </button>
            ))}
          </div>
        </div>

        {enrichedJadwal.length === 0 ? (
          <div className="px-4 py-10 text-center">
            <Shield className="w-8 h-8 text-indigo-200 mx-auto mb-2" />
            <div className="text-sm font-semibold text-slate-800">Belum ada jadwal ujian</div>
            <p className="text-xs text-slate-500 mt-0.5 max-w-md mx-auto">
              Buat jadwal ujian di menu Jadwal &amp; Alokasi terlebih dahulu agar dapat menugaskan pengawas ruang.
            </p>
          </div>
        ) : filteredJadwal.length === 0 ? (
          <div className="px-4 py-8 text-center">
            <Search className="w-6 h-6 text-indigo-200 mx-auto mb-1.5" />
            <div className="text-sm font-semibold text-slate-800">Tidak ada jadwal sesuai filter</div>
            <p className="text-xs text-slate-500 mt-0.5">Ubah kata kunci pencarian atau filter status.</p>
            <button
              type="button"
              onClick={() => {
                setSearchQuery('');
                setPengawasStatusFilter('all');
              }}
              className="mt-2.5 px-3 py-1.5 text-xs font-semibold text-white bg-indigo-600 hover:bg-indigo-700 rounded-lg transition-colors cursor-pointer"
            >
              Reset Filter
            </button>
          </div>
        ) : (
          <div className="overflow-x-auto">
            <table className="w-full text-left border-collapse">
              <thead>
                <tr className="border-b border-indigo-100 bg-gradient-to-r from-indigo-50 via-blue-50 to-cyan-50 text-[11px] font-bold text-indigo-900">
                  <th className="py-2 px-3 w-11 text-center">No</th>
                  <th className="py-2 px-3 min-w-[220px]">Jadwal &amp; Mata Pelajaran</th>
                  <th className="py-2 px-3 whitespace-nowrap">Ruang &amp; Sesi</th>
                  <th className="py-2 px-3 min-w-[230px]">Pengawas Ditugaskan</th>
                  <th className="py-2 px-3 whitespace-nowrap">Status</th>
                  <th className="py-2 px-3 text-right whitespace-nowrap">Aksi</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-slate-100 text-xs">
                {filteredJadwal.map((item, idx) => {
                  const hasAssigned = item.guruIds.length > 0;
                  return (
                    <tr
                      key={item.jadwal.id_jadwal}
                      className={`transition-colors ${
                        hasAssigned
                          ? 'hover:bg-emerald-50/40'
                          : 'bg-amber-50/15 hover:bg-amber-50/50'
                      }`}
                    >
                      <td className="py-2 px-3 text-center align-middle">
                        <span
                          className={`inline-flex items-center justify-center w-6 h-6 rounded-md font-mono font-bold text-[11px] tabular-nums ${
                            hasAssigned
                              ? 'bg-emerald-100 text-emerald-800'
                              : 'bg-indigo-100 text-indigo-700'
                          }`}
                        >
                          {idx + 1}
                        </span>
                      </td>
                      <td className="py-2 px-3 align-middle">
                        <div className="text-[13px] font-bold text-slate-900 leading-tight">
                          {item.title}
                        </div>
                        <div className="flex flex-wrap items-center gap-x-1.5 gap-y-0.5 mt-0.5 text-[11px] text-slate-500 tabular-nums">
                          <span className="font-mono font-bold text-indigo-600">
                            {item.bank?.bank_kode || '-'}
                          </span>
                          <span aria-hidden="true">·</span>
                          <span>
                            {item.jadwal.tgl_mulai} – {item.jadwal.tgl_selesai}
                          </span>
                          {item.jenis?.kode_jenis && (
                            <>
                              <span aria-hidden="true">·</span>
                              <span className="font-semibold text-violet-700">{item.jenis.kode_jenis}</span>
                            </>
                          )}
                          <span aria-hidden="true">·</span>
                          <span className="font-medium text-cyan-700">{item.jadwal.durasi_ujian} mnt</span>
                        </div>
                      </td>
                      <td className="py-2 px-3 align-middle whitespace-nowrap">
                        <div className="font-semibold text-blue-800 leading-tight">
                          {selectedRuang?.nama_ruang || `Ruang ${activeRuangId}`}
                        </div>
                        <div className="text-[11px] font-medium text-teal-700 leading-tight mt-0.5">
                          {selectedSesi?.nama_sesi || `Sesi ${activeSesiId}`}
                        </div>
                      </td>
                      <td className="py-2 px-3 align-middle">
                        {hasAssigned ? (
                          <div className="space-y-1">
                            <div className="flex flex-wrap items-center gap-x-2.5 gap-y-1">
                              {(item.guruNames.length > 0 ? item.guruNames : [`${item.guruIds.length} guru`]).map(
                                (name, nameIdx) => (
                                  <span key={`${item.jadwal.id_jadwal}-${nameIdx}`} className="inline-flex items-center gap-1.5 min-w-0">
                                    <span
                                      className={`w-5 h-5 rounded-full text-[9px] font-bold inline-flex items-center justify-center shrink-0 ${
                                        avatarPalette[nameIdx % avatarPalette.length]
                                      }`}
                                    >
                                      {getInitials(name)}
                                    </span>
                                    <span className="text-slate-800 font-semibold leading-tight truncate max-w-[180px]">
                                      {name}
                                    </span>
                                  </span>
                                )
                              )}
                            </div>
                            <div className="text-[10px] font-semibold text-emerald-700 tabular-nums">
                              {item.guruIds.length} pengawas bertugas
                            </div>
                          </div>
                        ) : (
                          <span className="text-[11px] text-amber-700/80 italic">Belum ada pengawas ditugaskan</span>
                        )}
                      </td>
                      <td className="py-2 px-3 align-middle whitespace-nowrap">
                        {hasAssigned ? (
                          <span className="inline-flex items-center gap-1 text-[11px] font-bold text-emerald-700">
                            <CheckCircle2 className="w-3.5 h-3.5 text-emerald-600 shrink-0" />
                            <span>Sudah diatur</span>
                          </span>
                        ) : (
                          <span className="inline-flex items-center gap-1 text-[11px] font-bold text-amber-700">
                            <Clock className="w-3.5 h-3.5 text-amber-600 shrink-0" />
                            <span>Belum diatur</span>
                          </span>
                        )}
                      </td>
                      <td className="py-2 px-3 align-middle text-right whitespace-nowrap">
                        <button
                          type="button"
                          onClick={() => openPengawasModal(item.jadwal.id_jadwal, item.guruIds)}
                          className={`inline-flex items-center gap-1 px-2.5 py-1.5 text-[11px] font-semibold text-white rounded-lg shadow-xs transition-all whitespace-nowrap shrink-0 cursor-pointer ${
                            hasAssigned
                              ? 'bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-700 hover:to-teal-700'
                              : 'bg-gradient-to-r from-indigo-600 to-blue-600 hover:from-indigo-700 hover:to-blue-700'
                          }`}
                        >
                          {hasAssigned ? (
                            <UserCheck className="w-3.5 h-3.5 shrink-0" />
                          ) : (
                            <UserPlus className="w-3.5 h-3.5 shrink-0" />
                          )}
                          <span>{hasAssigned ? 'Ubah' : 'Pilih Pengawas'}</span>
                        </button>
                      </td>
                    </tr>
                  );
                })}
              </tbody>
            </table>
          </div>
        )}
      </section>

      {/* Modal Pilih Guru Pengawas (Berwarna & Ringkas) */}
      {modalItem && (
        <div
          className="fixed inset-0 z-50 flex items-center justify-center p-3 bg-slate-900/55 backdrop-blur-[1px]"
          onClick={closePengawasModal}
        >
          <div
            className="w-full max-w-2xl bg-white rounded-xl shadow-2xl overflow-hidden flex flex-col max-h-[86vh] border border-indigo-100"
            onClick={(e) => e.stopPropagation()}
          >
            <div className="px-4 py-3 bg-gradient-to-r from-indigo-600 via-blue-600 to-cyan-600 text-white flex items-center justify-between gap-3">
              <div className="min-w-0 flex items-center gap-2.5">
                <div className="w-8 h-8 rounded-lg bg-white/15 flex items-center justify-center shrink-0">
                  <UserPlus className="w-4 h-4 text-white" />
                </div>
                <div className="min-w-0">
                  <div className="text-[11px] font-medium text-cyan-100 truncate">
                    {modalItem.bank?.bank_kode || '-'} <span aria-hidden="true">·</span>{' '}
                    {selectedRuang?.nama_ruang || `Ruang ${activeRuangId}`} <span aria-hidden="true">·</span>{' '}
                    {selectedSesi?.nama_sesi || `Sesi ${activeSesiId}`}
                  </div>
                  <h3 className="font-display text-sm sm:text-base font-bold text-white leading-tight truncate">
                    Pengawas: {modalItem.title}
                  </h3>
                </div>
              </div>
              <button
                type="button"
                onClick={closePengawasModal}
                disabled={pengawasSaving}
                className="p-1.5 text-white/80 hover:text-white rounded-lg hover:bg-white/15 transition-colors cursor-pointer disabled:opacity-50"
                aria-label="Tutup modal"
              >
                <X className="w-4 h-4" />
              </button>
            </div>

            <div className="px-4 py-2 bg-indigo-50/60 border-b border-indigo-100 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
              <div className="relative flex-1">
                <Search className="w-3.5 h-3.5 text-indigo-400 absolute left-2.5 top-1/2 -translate-y-1/2 pointer-events-none" />
                <input
                  type="text"
                  value={pengawasTeacherSearch}
                  onChange={(e) => setPengawasTeacherSearch(e.target.value)}
                  placeholder="Cari nama atau NIP guru..."
                  autoFocus
                  className="w-full pl-8 pr-7 py-1.5 text-xs bg-white border border-indigo-200 rounded-lg text-slate-800 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-indigo-500/25 focus:border-indigo-400"
                />
                {pengawasTeacherSearch && (
                  <button
                    type="button"
                    onClick={() => setPengawasTeacherSearch('')}
                    className="absolute right-2 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-700 cursor-pointer"
                    aria-label="Hapus pencarian guru"
                  >
                    <X className="w-3 h-3" />
                  </button>
                )}
              </div>
              <div className="flex items-center gap-2.5 text-[11px] shrink-0">
                <span className="text-slate-600 tabular-nums">
                  <strong className="text-indigo-700">{pengawasDraftGuruIds.length}</strong> /{' '}
                  {db.master_guru.length} dipilih
                </span>
                <span className="text-indigo-200">|</span>
                <button
                  type="button"
                  onClick={() => {
                    const filteredIds = filteredTeachers.map((g) => g.id_guru);
                    setPengawasDraftGuruIds((prev) => Array.from(new Set([...prev, ...filteredIds])));
                  }}
                  className="font-bold text-indigo-600 hover:text-indigo-800 whitespace-nowrap cursor-pointer"
                >
                  Pilih Semua
                </button>
                <button
                  type="button"
                  onClick={() => setPengawasDraftGuruIds([])}
                  className="font-semibold text-rose-600 hover:text-rose-800 whitespace-nowrap cursor-pointer"
                >
                  Kosongkan
                </button>
              </div>
            </div>

            <div className="p-3.5 overflow-y-auto flex-1 bg-slate-50/40">
              {db.master_guru.length === 0 ? (
                <div className="py-8 text-center">
                  <Users className="w-7 h-7 text-indigo-200 mx-auto mb-1.5" />
                  <div className="text-sm font-semibold text-slate-700">Belum ada data guru</div>
                  <p className="text-xs text-slate-500 mt-0.5">
                    Tambahkan data guru terlebih dahulu agar dapat dipilih sebagai pengawas.
                  </p>
                </div>
              ) : filteredTeachers.length === 0 ? (
                <div className="py-6 text-center text-xs text-slate-500">
                  Tidak ada guru dengan kata kunci &ldquo;{pengawasTeacherSearch}&rdquo;.
                </div>
              ) : (
                <div className="grid grid-cols-1 sm:grid-cols-2 gap-1.5">
                  {filteredTeachers.map((g, gIdx) => {
                    const checked = pengawasDraftGuruIds.includes(g.id_guru);
                    return (
                      <label
                        key={g.id_guru}
                        className={`flex items-center gap-2 px-2.5 py-2 rounded-lg border transition-all cursor-pointer ${
                          checked
                            ? 'bg-gradient-to-r from-indigo-50 to-cyan-50 border-indigo-400 ring-1 ring-indigo-200 text-indigo-950'
                            : 'bg-white border-slate-200 text-slate-800 hover:border-indigo-200 hover:bg-indigo-50/20'
                        }`}
                      >
                        <input
                          type="checkbox"
                          checked={checked}
                          onChange={() => toggleDraftGuru(g.id_guru)}
                          className="w-3.5 h-3.5 rounded text-indigo-600 border-slate-300 focus:ring-indigo-500 shrink-0 cursor-pointer"
                        />
                        <span
                          className={`w-6 h-6 rounded-full text-[10px] font-bold inline-flex items-center justify-center shrink-0 ${
                            checked
                              ? 'bg-indigo-600 text-white'
                              : avatarPalette[gIdx % avatarPalette.length]
                          }`}
                        >
                          {getInitials(g.nama_guru)}
                        </span>
                        <span className="min-w-0 flex-1">
                          <span className="block text-xs font-semibold leading-tight truncate">
                            {g.nama_guru}
                          </span>
                          <span className="block text-[10px] text-slate-500 font-mono tabular-nums truncate">
                            {g.nip ? `NIP. ${g.nip}` : g.kode_guru ? `Kode: ${g.kode_guru}` : 'Pengajar'}
                          </span>
                        </span>
                      </label>
                    );
                  })}
                </div>
              )}
            </div>

            <div className="px-4 py-2.5 border-t border-slate-200 bg-white flex items-center justify-between gap-2">
              <span className="text-[11px] text-slate-500 tabular-nums">
                {pengawasDraftGuruIds.length > 0
                  ? `${pengawasDraftGuruIds.length} guru siap disimpan`
                  : 'Belum ada guru dipilih'}
              </span>
              <div className="flex items-center gap-2">
                <button
                  type="button"
                  onClick={closePengawasModal}
                  disabled={pengawasSaving}
                  className="px-3 py-1.5 text-xs font-semibold text-slate-700 bg-slate-100 hover:bg-slate-200 rounded-lg transition-colors whitespace-nowrap cursor-pointer disabled:opacity-50"
                >
                  Batal
                </button>
                <button
                  type="button"
                  onClick={handleSavePengawas}
                  disabled={pengawasSaving}
                  className="px-3.5 py-1.5 text-xs font-semibold text-white bg-gradient-to-r from-indigo-600 to-blue-600 hover:from-indigo-700 hover:to-blue-700 rounded-lg shadow-xs transition-all whitespace-nowrap cursor-pointer disabled:opacity-60"
                >
                  {pengawasSaving ? 'Menyimpan...' : 'Simpan Pengawas'}
                </button>
              </div>
            </div>
          </div>
        </div>
      )}
    </div>
  );
};
