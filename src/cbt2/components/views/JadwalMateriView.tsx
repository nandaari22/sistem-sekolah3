import React, { useMemo, useState } from 'react';
import {
  BookOpen,
  Calendar,
  Check,
  CheckCircle2,
  ClipboardList,
  Edit3,
  Plus,
  RotateCcw,
  Search,
  Trash2,
  Users,
  X,
} from 'lucide-react';
import type { AuthSession, Cbt2Database } from '../../types/cbt2';
import { apiFetch } from '../../lib/api';

interface JadwalGroup {
  groupKey: string;
  id_materi: number;
  id_mapel: number;
  jadwal_materi: string;
  jenis: 1 | 2;
  kelasIds: number[];
  kjmIds: string[];
}

interface JadwalMateriViewProps {
  session: AuthSession;
  db: Cbt2Database;
  onRefresh: () => Promise<void>;
}

const MONTH_NAMES_ID = [
  'Jan',
  'Feb',
  'Mar',
  'Apr',
  'Mei',
  'Jun',
  'Jul',
  'Agu',
  'Sep',
  'Okt',
  'Nov',
  'Des',
];

function getDateParts(dateStr: string) {
  const clean = String(dateStr || '').slice(0, 10);
  const parts = clean.split('-');
  if (parts.length !== 3) {
    return { day: '--', month: 'TGL', year: '', raw: clean };
  }
  const monthIdx = Math.max(0, Math.min(11, Number(parts[1]) - 1));
  return {
    day: parts[2],
    month: MONTH_NAMES_ID[monthIdx] || parts[1],
    year: parts[0],
    raw: clean,
  };
}

function getTodayIso(offsetDays = 0): string {
  const d = new Date();
  d.setDate(d.getDate() + offsetDays);
  const yyyy = d.getFullYear();
  const mm = String(d.getMonth() + 1).padStart(2, '0');
  const dd = String(d.getDate()).padStart(2, '0');
  return `${yyyy}-${mm}-${dd}`;
}

export const JadwalMateriView: React.FC<JadwalMateriViewProps> = ({
  session,
  db,
  onRefresh,
}) => {
  const isStaff = session.role !== 'siswa';

  const [editingGroup, setEditingGroup] = useState<{ groupKey: string; kjmIds: string[] } | null>(null);
  const [formState, setFormState] = useState<{
    id_materi: number;
    id_kelas_list: number[];
    jadwal_materi: string;
  }>({
    id_materi: db.kelas_materi[0]?.id_materi || 1,
    id_kelas_list: db.master_kelas[0]?.id_kelas ? [db.master_kelas[0].id_kelas] : [],
    jadwal_materi: getTodayIso(0),
  });

  const validKelasIdSet = useMemo(
    () => new Set(db.master_kelas.map((k) => k.id_kelas)),
    [db.master_kelas]
  );
  const selectedKelasList = useMemo(
    () => formState.id_kelas_list.filter((id) => validKelasIdSet.has(id)),
    [formState.id_kelas_list, validKelasIdSet]
  );

  const toggleKelasTarget = (idKelas: number) => {
    setFormState((prev) => {
      const exists = prev.id_kelas_list.includes(idKelas);
      const nextList = exists
        ? prev.id_kelas_list.filter((id) => id !== idKelas)
        : [...prev.id_kelas_list, idKelas];
      return { ...prev, id_kelas_list: nextList };
    });
  };

  const selectAllKelas = () => {
    setFormState((prev) => ({
      ...prev,
      id_kelas_list: db.master_kelas.map((k) => k.id_kelas),
    }));
  };

  const clearAllKelas = () => {
    setFormState((prev) => ({
      ...prev,
      id_kelas_list: [],
    }));
  };

  const [filterJenis, setFilterJenis] = useState<'all' | '1' | '2'>('all');
  const [filterKelas, setFilterKelas] = useState<number>(0);
  const [searchQuery, setSearchQuery] = useState('');
  const [confirmDeleteId, setConfirmDeleteId] = useState<string | null>(null);
  const [busyKey, setBusyKey] = useState<string | null>(null);
  const [feedback, setFeedback] = useState<{ type: 'success' | 'error'; text: string } | null>(null);

  const showNotice = (type: 'success' | 'error', text: string) => {
    setFeedback({ type, text });
    window.setTimeout(() => {
      setFeedback((prev) => (prev?.text === text ? null : prev));
    }, 4000);
  };

  const groupedSchedules = useMemo<JadwalGroup[]>(() => {
    const map = new Map<string, JadwalGroup>();
    for (const row of db.kelas_jadwal_materi) {
      const mat = db.kelas_materi.find((m) => m.id_materi === row.id_materi);
      const tglKey = String(row.jadwal_materi || '').slice(0, 10);
      const groupKey = `${row.id_materi}__${tglKey}`;
      const jenis: 1 | 2 = (row.jenis ?? mat?.jenis ?? 1) === 2 ? 2 : 1;
      const existing = map.get(groupKey);
      if (existing) {
        if (!existing.kelasIds.includes(row.id_kelas)) existing.kelasIds.push(row.id_kelas);
        if (!existing.kjmIds.includes(row.id_kjm)) existing.kjmIds.push(row.id_kjm);
        if (!existing.id_mapel) existing.id_mapel = row.id_mapel || mat?.id_mapel || 0;
      } else {
        map.set(groupKey, {
          groupKey,
          id_materi: row.id_materi,
          id_mapel: row.id_mapel || mat?.id_mapel || 0,
          jadwal_materi: tglKey || String(row.jadwal_materi || ''),
          jenis,
          kelasIds: [row.id_kelas],
          kjmIds: [row.id_kjm],
        });
      }
    }
    const groups = Array.from(map.values()).map((g) => {
      const sortedKelasIds = [...g.kelasIds].sort((a, b) => {
        const na = db.master_kelas.find((c) => c.id_kelas === a)?.nama_kelas || String(a);
        const nb = db.master_kelas.find((c) => c.id_kelas === b)?.nama_kelas || String(b);
        return na.localeCompare(nb, 'id', { numeric: true });
      });
      return { ...g, kelasIds: sortedKelasIds };
    });
    return groups.sort((a, b) => b.jadwal_materi.localeCompare(a.jadwal_materi));
  }, [db.kelas_jadwal_materi, db.kelas_materi, db.master_kelas]);

  const counts = useMemo(() => {
    let materiCount = 0;
    let tugasCount = 0;
    for (const g of groupedSchedules) {
      if (g.jenis === 2) tugasCount++;
      else materiCount++;
    }
    return {
      total: groupedSchedules.length,
      materi: materiCount,
      tugas: tugasCount,
    };
  }, [groupedSchedules]);

  const filteredSchedules = useMemo(() => {
    const q = searchQuery.trim().toLowerCase();
    return groupedSchedules.filter((g) => {
      if (filterJenis !== 'all' && String(g.jenis) !== filterJenis) return false;
      if (filterKelas > 0 && !g.kelasIds.includes(filterKelas)) return false;
      if (!q) return true;
      const mat = db.kelas_materi.find((m) => m.id_materi === g.id_materi);
      const mapel = db.master_mapel.find((mp) => mp.id_mapel === (g.id_mapel || mat?.id_mapel));
      const guru = mat ? db.master_guru.find((gr) => gr.id_guru === mat.id_guru) : undefined;
      const guruName = (mat?.nama_guru || guru?.nama_guru || '').toLowerCase();
      const kelasNames = g.kelasIds
        .map((id) => db.master_kelas.find((c) => c.id_kelas === id)?.nama_kelas || String(id))
        .join(' ')
        .toLowerCase();
      return (
        String(mat?.judul_materi || '').toLowerCase().includes(q) ||
        String(mat?.kode_materi || '').toLowerCase().includes(q) ||
        kelasNames.includes(q) ||
        String(mapel?.nama_mapel || '').toLowerCase().includes(q) ||
        guruName.includes(q) ||
        String(g.jadwal_materi || '').toLowerCase().includes(q)
      );
    });
  }, [groupedSchedules, db.kelas_materi, db.master_kelas, db.master_mapel, db.master_guru, filterJenis, filterKelas, searchQuery]);

  const handleSaveSchedule = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!isStaff) return;
    const mat = db.kelas_materi.find((m) => m.id_materi === Number(formState.id_materi));
    if (!mat) {
      showNotice('error', 'Pilih materi atau tugas yang valid terlebih dahulu.');
      return;
    }
    if (selectedKelasList.length === 0) {
      showNotice('error', 'Pilih minimal satu kelas tujuan terlebih dahulu.');
      return;
    }
    setBusyKey('save-jadwal');
    try {
      await apiFetch('/api/kelas/jadwal-materi', {
        method: 'POST',
        body: JSON.stringify({
          ...(editingGroup ? { replace_kjm_ids: editingGroup.kjmIds, id_kjm: editingGroup.kjmIds[0] } : {}),
          id_materi: Number(formState.id_materi),
          id_kelas: selectedKelasList[0],
          id_kelas_list: selectedKelasList,
          jadwal_materi: formState.jadwal_materi,
          id_mapel: mat.id_mapel,
          jenis: mat.jenis,
        }),
      });
      const wasEditing = Boolean(editingGroup);
      const countSaved = selectedKelasList.length;
      setEditingGroup(null);
      await onRefresh();
      showNotice(
        'success',
        wasEditing
          ? `Perubahan jadwal berhasil disimpan untuk ${countSaved} kelas.`
          : `Jadwal materi/tugas berhasil tersimpan untuk ${countSaved} kelas.`
      );
    } catch (err) {
      showNotice('error', err instanceof Error ? err.message : 'Gagal menyimpan jadwal.');
    } finally {
      setBusyKey(null);
    }
  };

  const handleStartEdit = (group: JadwalGroup) => {
    setEditingGroup({ groupKey: group.groupKey, kjmIds: group.kjmIds });
    setConfirmDeleteId(null);
    setFormState({
      id_materi: group.id_materi,
      id_kelas_list: group.kelasIds.filter((id) => validKelasIdSet.has(id)),
      jadwal_materi: String(group.jadwal_materi || getTodayIso(0)).slice(0, 10),
    });
  };

  const handleDeleteGroup = async (group: JadwalGroup) => {
    if (!isStaff) return;
    setBusyKey(`del-${group.groupKey}`);
    try {
      await apiFetch('/api/kelas/jadwal-materi/delete-group', {
        method: 'POST',
        body: JSON.stringify({ id_kjm_list: group.kjmIds }),
      });
      setConfirmDeleteId(null);
      if (editingGroup?.groupKey === group.groupKey) setEditingGroup(null);
      await onRefresh();
      showNotice('success', 'Jadwal materi/tugas berhasil dihapus.');
    } catch (err) {
      showNotice('error', err instanceof Error ? err.message : 'Gagal menghapus jadwal.');
    } finally {
      setBusyKey(null);
    }
  };

  return (
    <div className="space-y-3">
      {/* Hero Banner */}
      <section className="relative overflow-hidden rounded-xl bg-gradient-to-br from-teal-600 via-cyan-600 to-blue-600 cbt-animated-gradient text-white px-4 py-3.5 shadow-md cbt-fade-up">
        <span
          aria-hidden="true"
          className="pointer-events-none absolute -top-12 -right-10 w-52 h-52 rounded-full bg-white/15 blur-2xl cbt-float-orb"
        />
        <span
          aria-hidden="true"
          className="pointer-events-none absolute -bottom-16 left-1/3 w-48 h-48 rounded-full bg-teal-200/20 blur-2xl cbt-float-orb-reverse"
        />
        <div className="relative z-10 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
          <div className="flex items-start gap-3 max-w-2xl">
            <div className="w-10 h-10 rounded-xl bg-white/15 border border-white/25 backdrop-blur-xs flex items-center justify-center shrink-0 shadow-xs">
              <Calendar className="w-5 h-5 text-cyan-100" />
            </div>
            <div className="space-y-1 min-w-0">
              <div className="text-xs font-semibold text-cyan-100">
                Ujian CBT 2 · Penjadwalan E-Learning
              </div>
              <h2 className="font-display text-lg sm:text-2xl font-extrabold tracking-tight text-white [text-wrap:balance]">
                Jadwal Materi &amp; Tugas
              </h2>
              <p className="text-xs text-cyan-50/95 leading-relaxed">
                Atur tanggal tayang materi belajar dan penugasan untuk masing-masing rombongan belajar agar muncul tepat waktu di portal siswa.
              </p>
            </div>
          </div>

          <div className="grid grid-cols-3 gap-2 shrink-0">
            <div className="rounded-xl bg-white/15 backdrop-blur-xs border border-white/25 px-3 py-2 text-center min-w-[78px]">
              <div className="text-lg sm:text-xl font-extrabold tabular-nums text-white">{counts.total}</div>
              <div className="text-[11px] font-medium text-cyan-100 mt-0.5">Total Jadwal</div>
            </div>
            <div className="rounded-xl bg-white/15 backdrop-blur-xs border border-white/25 px-3 py-2 text-center min-w-[78px]">
              <div className="text-lg sm:text-xl font-extrabold tabular-nums text-white">{counts.materi}</div>
              <div className="text-[11px] font-medium text-cyan-100 mt-0.5">Materi</div>
            </div>
            <div className="rounded-xl bg-white/15 backdrop-blur-xs border border-white/25 px-3 py-2 text-center min-w-[78px]">
              <div className="text-lg sm:text-xl font-extrabold tabular-nums text-white">{counts.tugas}</div>
              <div className="text-[11px] font-medium text-cyan-100 mt-0.5">Tugas</div>
            </div>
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

      <div className={`grid grid-cols-1 ${isStaff ? 'lg:grid-cols-12' : ''} gap-3 items-start`}>
        {/* Composer Card */}
        {isStaff && (
          <section className="lg:col-span-5 bg-white border border-teal-200/80 rounded-xl overflow-hidden shadow-xs cbt-fade-up cbt-stagger-1">
            <div className="bg-gradient-to-r from-emerald-600 via-teal-600 to-cyan-600 px-4 py-3 text-white flex items-center justify-between gap-2.5">
              <div className="flex items-center gap-2.5">
                <div className="w-8 h-8 rounded-lg bg-white/15 border border-white/25 flex items-center justify-center shrink-0">
                  <Calendar className="w-4 h-4 text-white" />
                </div>
                <div>
                  <h3 className="font-display text-sm font-bold text-white">
                    {editingGroup ? 'Edit Jadwal Tayang' : 'Atur Jadwal Baru'}
                  </h3>
                  <p className="text-[11px] text-emerald-50">
                    Pilih konten materi/tugas, kelas tujuan, dan tanggal aktif
                  </p>
                </div>
              </div>
              {editingGroup && (
                <button
                  type="button"
                  onClick={() => setEditingGroup(null)}
                  className="p-1.5 rounded-lg bg-white/15 hover:bg-white/25 text-white cursor-pointer"
                  title="Batalkan edit"
                >
                  <X className="w-4 h-4" />
                </button>
              )}
            </div>

            <form onSubmit={(e) => void handleSaveSchedule(e)} className="p-3 sm:p-3.5 space-y-3">
              {db.kelas_materi.length === 0 ? (
                <p className="text-xs text-slate-600 bg-amber-50 border border-amber-200 rounded-xl p-3">
                  Belum ada data Materi atau Tugas. Tambahkan konten pada menu Materi atau Tugas terlebih dahulu.
                </p>
              ) : (
                <>
                  <div className="space-y-1.5">
                    <label className="block text-xs font-semibold text-slate-700">Pilih Materi atau Tugas</label>
                    <select
                      value={formState.id_materi}
                      onChange={(e) => setFormState({ ...formState, id_materi: Number(e.target.value) })}
                      className="w-full px-3.5 py-2.5 text-xs bg-slate-50 border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-teal-500"
                    >
                      {db.kelas_materi.map((m) => (
                        <option key={m.id_materi} value={m.id_materi}>
                          [{m.jenis === 2 ? 'Tugas' : 'Materi'}] {m.judul_materi}
                        </option>
                      ))}
                    </select>
                  </div>

                  <div className="space-y-1.5">
                    <div className="flex flex-wrap items-center justify-between gap-2">
                      <label className="text-xs font-semibold text-slate-700">
                        Kelas Tujuan{' '}
                        <span className="font-mono font-bold text-teal-700 tabular-nums">
                          ({selectedKelasList.length}/{db.master_kelas.length})
                        </span>
                      </label>
                      {db.master_kelas.length > 0 && (
                        <div className="flex items-center gap-1.5">
                          <button
                            type="button"
                            onClick={selectAllKelas}
                            className="px-2 py-0.5 text-[11px] font-medium text-teal-800 bg-teal-50 hover:bg-teal-100 border border-teal-200 rounded-md cursor-pointer"
                          >
                            Pilih Semua
                          </button>
                          <button
                            type="button"
                            onClick={clearAllKelas}
                            className="px-2 py-0.5 text-[11px] font-medium text-slate-600 bg-slate-100 hover:bg-slate-200 border border-slate-200 rounded-md cursor-pointer"
                          >
                            Kosongkan
                          </button>
                        </div>
                      )}
                    </div>
                    {db.master_kelas.length === 0 ? (
                      <p className="text-xs text-amber-800 bg-amber-50 border border-amber-200 rounded-xl px-3 py-2">
                        Belum ada data kelas tersedia.
                      </p>
                    ) : (
                      <div className="grid grid-cols-2 sm:grid-cols-3 gap-1.5 max-h-44 overflow-y-auto p-2 bg-slate-50 border border-slate-200 rounded-xl">
                        {db.master_kelas.map((k) => {
                          const checked = selectedKelasList.includes(k.id_kelas);
                          return (
                            <label
                              key={k.id_kelas}
                              className={`flex items-center gap-2 px-2.5 py-1.5 rounded-lg border text-xs font-medium cursor-pointer transition-colors select-none ${
                                checked
                                  ? 'bg-teal-50 border-teal-400 text-teal-900 shadow-2xs'
                                  : 'bg-white border-slate-200 text-slate-700 hover:border-teal-300 hover:bg-teal-50/40'
                              }`}
                            >
                              <input
                                type="checkbox"
                                checked={checked}
                                onChange={() => toggleKelasTarget(k.id_kelas)}
                                className="w-3.5 h-3.5 rounded border-slate-300 text-teal-600 focus:ring-teal-500 accent-teal-600 shrink-0"
                              />
                              <span className="truncate">Kelas {k.nama_kelas}</span>
                            </label>
                          );
                        })}
                      </div>
                    )}
                    {editingGroup && (
                      <p className="text-[11px] text-slate-500">
                        Perubahan akan menyimpan tepat kelas yang dicentang tanpa membuat duplikat.
                      </p>
                    )}
                  </div>

                  <div className="space-y-1.5">
                    <div className="flex items-center justify-between gap-2">
                      <label className="block text-xs font-semibold text-slate-700">Tanggal Tayang</label>
                      <div className="flex items-center gap-1.5">
                        <button
                          type="button"
                          onClick={() => setFormState({ ...formState, jadwal_materi: getTodayIso(0) })}
                          className="px-2 py-0.5 text-[11px] font-medium text-teal-800 bg-teal-50 hover:bg-teal-100 border border-teal-200 rounded-md cursor-pointer"
                        >
                          Hari Ini
                        </button>
                        <button
                          type="button"
                          onClick={() => setFormState({ ...formState, jadwal_materi: getTodayIso(1) })}
                          className="px-2 py-0.5 text-[11px] font-medium text-sky-800 bg-sky-50 hover:bg-sky-100 border border-sky-200 rounded-md cursor-pointer"
                        >
                          Besok
                        </button>
                      </div>
                    </div>
                    <input
                      type="date"
                      required
                      value={formState.jadwal_materi}
                      onChange={(e) => setFormState({ ...formState, jadwal_materi: e.target.value })}
                      className="w-full px-3.5 py-2.5 text-xs bg-white border border-slate-300 rounded-xl font-mono tabular-nums focus:outline-none focus:ring-2 focus:ring-teal-500"
                    />
                  </div>

                  <div className="flex items-center justify-end gap-2 pt-2">
                    {editingGroup && (
                      <button
                        type="button"
                        onClick={() => setEditingGroup(null)}
                        className="px-3.5 py-2.5 text-xs font-semibold text-slate-700 bg-slate-100 hover:bg-slate-200 rounded-xl cursor-pointer"
                      >
                        Batal
                      </button>
                    )}
                    <button
                      type="submit"
                      disabled={busyKey === 'save-jadwal' || selectedKelasList.length === 0}
                      className="px-4 py-2.5 bg-gradient-to-r from-teal-600 to-cyan-600 hover:from-teal-700 hover:to-cyan-700 disabled:opacity-60 disabled:cursor-not-allowed text-white text-xs font-semibold rounded-xl inline-flex items-center gap-1.5 shadow-xs cursor-pointer whitespace-nowrap shrink-0"
                    >
                      {editingGroup ? <Check className="w-3.5 h-3.5" /> : <Plus className="w-3.5 h-3.5" />}
                      <span>
                        {busyKey === 'save-jadwal'
                          ? 'Menyimpan...'
                          : editingGroup
                            ? selectedKelasList.length > 1
                              ? `Simpan (${selectedKelasList.length} Kelas)`
                              : 'Simpan Perubahan'
                            : selectedKelasList.length > 1
                              ? `Jadwalkan (${selectedKelasList.length} Kelas)`
                              : 'Jadwalkan'}
                      </span>
                    </button>
                  </div>
                </>
              )}
            </form>
          </section>
        )}

        {/* Schedule List Section */}
        <section className={`${isStaff ? 'lg:col-span-7' : ''} space-y-3 cbt-fade-up cbt-stagger-2`}>
          <div className="bg-white border border-slate-200 rounded-xl p-3 shadow-xs space-y-2.5">
            <div className="flex flex-wrap items-center justify-between gap-2.5">
              <div className="flex flex-wrap items-center gap-1 p-1 bg-slate-100 rounded-lg">
                {(
                  [
                    { id: 'all', label: `Semua (${counts.total})` },
                    { id: '1', label: `Materi (${counts.materi})` },
                    { id: '2', label: `Tugas (${counts.tugas})` },
                  ] as const
                ).map((tab) => (
                  <button
                    key={tab.id}
                    type="button"
                    onClick={() => setFilterJenis(tab.id)}
                    className={`px-2.5 py-1 text-xs font-semibold rounded-md transition-all cursor-pointer whitespace-nowrap shrink-0 tabular-nums ${
                      filterJenis === tab.id
                        ? 'bg-white text-slate-900 shadow-xs'
                        : 'text-slate-600 hover:text-slate-900'
                    }`}
                  >
                    {tab.label}
                  </button>
                ))}
              </div>

              <div className="flex flex-wrap items-center gap-2 flex-1 justify-end min-w-[220px]">
                <select
                  value={filterKelas}
                  onChange={(e) => setFilterKelas(Number(e.target.value))}
                  className="px-2.5 py-1.5 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-cyan-500"
                >
                  <option value={0}>Semua Kelas</option>
                  {db.master_kelas.map((k) => (
                    <option key={k.id_kelas} value={k.id_kelas}>
                      Kelas {k.nama_kelas}
                    </option>
                  ))}
                </select>

                <div className="relative flex-1 min-w-[180px] max-w-xs">
                  <Search className="w-3.5 h-3.5 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" />
                  <input
                    type="text"
                    value={searchQuery}
                    onChange={(e) => setSearchQuery(e.target.value)}
                    placeholder="Cari jadwal atau judul..."
                    className="w-full pl-8 pr-3 py-1.5 text-xs bg-slate-50 focus:bg-white border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-cyan-500"
                  />
                </div>
              </div>
            </div>
          </div>

          {groupedSchedules.length === 0 ? (
            <div className="bg-white border border-dashed border-cyan-300 rounded-xl p-4 text-center space-y-2">
              <div className="w-10 h-10 rounded-xl bg-gradient-to-br from-teal-500 to-blue-600 text-white mx-auto flex items-center justify-center shadow-xs">
                <Calendar className="w-5 h-5" />
              </div>
              <h3 className="font-display text-sm font-bold text-slate-900">Belum Ada Jadwal Materi/Tugas</h3>
              <p className="text-xs text-slate-500 max-w-md mx-auto leading-relaxed">
                Jadwal penayangan materi dan tugas untuk masing-masing rombongan belajar akan tampil di daftar ini.
              </p>
            </div>
          ) : filteredSchedules.length === 0 ? (
            <div className="bg-white border border-slate-200 rounded-xl p-3.5 text-center space-y-2.5">
              <p className="text-xs text-slate-600">Tidak ada jadwal yang sesuai dengan filter atau pencarian Anda.</p>
              <button
                type="button"
                onClick={() => {
                  setFilterJenis('all');
                  setFilterKelas(0);
                  setSearchQuery('');
                }}
                className="px-3 py-1.5 text-xs font-semibold text-cyan-800 bg-cyan-50 hover:bg-cyan-100 border border-cyan-200 rounded-lg inline-flex items-center gap-1.5 cursor-pointer"
              >
                <RotateCcw className="w-3.5 h-3.5" />
                <span>Reset Filter</span>
              </button>
            </div>
          ) : (
            <div className="space-y-2.5">
              {filteredSchedules.map((g) => {
                const mat = db.kelas_materi.find((m) => m.id_materi === g.id_materi);
                const mapel = db.master_mapel.find((mp) => mp.id_mapel === (g.id_mapel || mat?.id_mapel));
                const guru = mat ? db.master_guru.find((gr) => gr.id_guru === mat.id_guru) : undefined;
                const isTugas = g.jenis === 2;
                const dParts = getDateParts(g.jadwal_materi);
                const isConfirmDelete = confirmDeleteId === g.groupKey;
                const isEditingThis = editingGroup?.groupKey === g.groupKey;

                return (
                  <article
                    key={g.groupKey}
                    className={`bg-white border rounded-xl overflow-hidden shadow-xs transition-colors ${
                      isEditingThis
                        ? 'border-teal-500 ring-2 ring-teal-200/70'
                        : isTugas
                          ? 'border-violet-200/90 hover:border-violet-300'
                          : 'border-cyan-200/90 hover:border-cyan-300'
                    }`}
                  >
                    <div
                      className={`h-1 w-full bg-gradient-to-r ${
                        isTugas ? 'from-violet-500 via-purple-500 to-fuchsia-600' : 'from-teal-500 via-cyan-500 to-blue-600'
                      }`}
                    />
                    <div className="p-3 sm:p-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                      <div className="flex items-start gap-3 min-w-0">
                        <div
                          className={`w-14 h-14 rounded-xl bg-gradient-to-br text-white flex flex-col items-center justify-center shrink-0 shadow-xs tabular-nums ${
                            isTugas ? 'from-violet-600 to-fuchsia-600' : 'from-teal-600 to-blue-600'
                          }`}
                        >
                          <span className="text-lg font-extrabold leading-none">{dParts.day}</span>
                          <span className="text-[10px] font-semibold uppercase mt-0.5 text-white/90">
                            {dParts.month} {dParts.year}
                          </span>
                        </div>

                        <div className="min-w-0 space-y-1.5">
                          <div className="flex flex-wrap items-center gap-x-2 gap-y-0.5 text-xs text-slate-500">
                            <span
                              className={`inline-flex items-center gap-1 font-bold ${
                                isTugas ? 'text-violet-700' : 'text-cyan-700'
                              }`}
                            >
                              {isTugas ? <ClipboardList className="w-3.5 h-3.5" /> : <BookOpen className="w-3.5 h-3.5" />}
                              <span>{isTugas ? 'Tugas' : 'Materi'}</span>
                            </span>
                            <span aria-hidden="true">·</span>
                            <span className="font-semibold text-slate-700">{mapel?.nama_mapel || 'Mata Pelajaran'}</span>
                            {mat?.kode_materi && (
                              <>
                                <span aria-hidden="true">·</span>
                                <span className="font-mono text-[11px] tabular-nums">{mat.kode_materi}</span>
                              </>
                            )}
                          </div>

                          <h4 className="font-display text-sm sm:text-base font-bold text-slate-900 leading-snug">
                            {mat?.judul_materi || `Konten #${g.id_materi}`}
                          </h4>

                          <div className="flex flex-wrap items-center gap-1.5 text-xs text-slate-500">
                            <Users className="w-3.5 h-3.5 text-slate-400 shrink-0" />
                            {g.kelasIds.map((kid) => {
                              const kls = db.master_kelas.find((c) => c.id_kelas === kid);
                              const isHighlighted = filterKelas > 0 && kid === filterKelas;
                              return (
                                <span
                                  key={kid}
                                  className={`px-2 py-0.5 text-[11px] font-semibold rounded-md border ${
                                    isHighlighted
                                      ? isTugas
                                        ? 'bg-violet-600 text-white border-violet-600'
                                        : 'bg-teal-600 text-white border-teal-600'
                                      : isTugas
                                        ? 'bg-violet-50 text-violet-800 border-violet-200'
                                        : 'bg-cyan-50 text-teal-800 border-cyan-200'
                                  }`}
                                >
                                  Kelas {kls?.nama_kelas || kid}
                                </span>
                              );
                            })}
                            {(mat?.nama_guru?.trim() || guru?.nama_guru) && (
                              <>
                                <span aria-hidden="true" className="mx-0.5">·</span>
                                <span>{mat?.nama_guru?.trim() || guru?.nama_guru}</span>
                              </>
                            )}
                          </div>
                        </div>
                      </div>

                      {isStaff && (
                        <div className="flex items-center gap-1 shrink-0 self-end sm:self-center">
                          <button
                            type="button"
                            onClick={() => handleStartEdit(g)}
                            title="Edit jadwal & kelas tujuan"
                            className="p-2 text-slate-500 hover:text-indigo-700 hover:bg-indigo-50 rounded-lg transition-colors cursor-pointer"
                          >
                            <Edit3 className="w-4 h-4" />
                          </button>

                          {isConfirmDelete ? (
                            <div className="flex items-center gap-1 pl-1">
                              <button
                                type="button"
                                disabled={busyKey === `del-${g.groupKey}`}
                                onClick={() => void handleDeleteGroup(g)}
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
                              onClick={() => setConfirmDeleteId(g.groupKey)}
                              title="Hapus jadwal"
                              className="p-2 text-slate-500 hover:text-rose-600 hover:bg-rose-50 rounded-lg transition-colors cursor-pointer"
                            >
                              <Trash2 className="w-4 h-4" />
                            </button>
                          )}
                        </div>
                      )}
                    </div>
                  </article>
                );
              })}
            </div>
          )}
        </section>
      </div>
    </div>
  );
};
