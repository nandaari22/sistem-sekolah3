import {
  ArrowRight,
  Award,
  BookMarked,
  BookOpen,
  Clock,
  Edit3,
  Plus,
  Search,
  Sparkles,
  Trash2,
  User,
  Users,
  X,
} from 'lucide-react';
import { useMemo, useState } from 'react';
import { api } from '../api.ts';
import { ConfirmDeleteModal } from './ConfirmDeleteModal.tsx';
import type {
  GradeRecord,
  MaterialItem,
  MenuKey,
  SubjectItem,
  UserRole,
} from '../types.ts';

interface SubjectsViewProps {
  subjectItems: SubjectItem[];
  materials: MaterialItem[];
  grades: GradeRecord[];
  role: UserRole;
  isAdmin?: boolean;
  onRefresh: () => Promise<void>;
  onNavigate: (menu: MenuKey) => void;
}

export function SubjectsView({
  subjectItems,
  role,
  isAdmin = false,
  onRefresh,
  onNavigate,
}: SubjectsViewProps) {
  const [searchQuery, setSearchQuery] = useState('');

  const [showForm, setShowForm] = useState(false);
  const [editingId, setEditingId] = useState<string | null>(null);
  const [code, setCode] = useState('');
  const [name, setName] = useState('');
  const [kkm, setKkm] = useState('75');
  const [hoursPerWeek, setHoursPerWeek] = useState('3');
  const [teacherName, setTeacherName] = useState('');
  const [saving, setSaving] = useState(false);
  const [error, setError] = useState('');

  const filteredSubjects = useMemo(() => {
    const q = searchQuery.trim().toLowerCase();
    return subjectItems.filter((item) => {
      return (
        !q ||
        item.code.toLowerCase().includes(q) ||
        item.name.toLowerCase().includes(q) ||
        item.teacherName.toLowerCase().includes(q)
      );
    });
  }, [subjectItems, searchQuery]);

  const totalWeeklyHours = useMemo(
    () => subjectItems.reduce((acc, s) => acc + s.hoursPerWeek, 0),
    [subjectItems]
  );

  const avgKkm = useMemo(() => {
    if (subjectItems.length === 0) return 0;
    const sum = subjectItems.reduce((acc, s) => acc + s.kkm, 0);
    return Math.round(sum / subjectItems.length);
  }, [subjectItems]);

  const distinctTeachersCount = useMemo(
    () =>
      new Set(
        subjectItems
          .map((s) => s.teacherName.trim().toLowerCase())
          .filter((n) => n !== '' && n !== '-' && n !== 'guru mata pelajaran')
      ).size,
    [subjectItems]
  );

  const getSubjectGrad = (seed: string) => {
    const grads = [
      'from-sky-500 to-blue-600',
      'from-indigo-500 to-violet-600',
      'from-emerald-500 to-teal-600',
      'from-amber-500 to-orange-600',
      'from-rose-500 to-pink-600',
    ];
    let hash = 0;
    for (let i = 0; i < seed.length; i += 1) {
      hash = (hash * 31 + seed.charCodeAt(i)) >>> 0;
    }
    return grads[hash % grads.length];
  };

  const getSubjectInitials = (subjName: string) => {
    const parts = subjName.trim().split(/\s+/).filter(Boolean);
    if (parts.length === 0) return 'MP';
    if (parts.length === 1) return parts[0].slice(0, 2).toUpperCase();
    return (parts[0][0] + parts[1][0]).toUpperCase();
  };

  function openAdd() {
    setEditingId(null);
    setCode(`MP-${String(subjectItems.length + 1).padStart(2, '0')}`);
    setName('');
    setKkm('75');
    setHoursPerWeek('3');
    setTeacherName('');
    setError('');
    setShowForm(true);
  }

  function openEdit(item: SubjectItem) {
    setEditingId(item.id);
    setCode(item.code);
    setName(item.name);
    setKkm(String(item.kkm));
    setHoursPerWeek(String(item.hoursPerWeek));
    setTeacherName(item.teacherName);
    setError('');
    setShowForm(true);
  }

  async function handleSubmit(e: React.FormEvent) {
    e.preventDefault();
    setError('');
    setSaving(true);
    try {
      const existingItem = editingId
        ? subjectItems.find((s) => s.id === editingId)
        : undefined;
      const payload = {
        code: code.trim() || `MP-${String(subjectItems.length + 1).padStart(2, '0')}`,
        name: name.trim(),
        group: existingItem?.group || 'Umum',
        kkm: Math.max(0, Math.min(100, Number(kkm) || 75)),
        hoursPerWeek: Math.max(1, Math.min(20, Number(hoursPerWeek) || 2)),
        teacherName: teacherName.trim() || 'Guru Mata Pelajaran',
        status: existingItem?.status || ('Aktif' as const),
      };
      if (editingId) {
        await api.updateSubject(editingId, payload);
      } else {
        await api.createSubject(payload);
      }
      await onRefresh();
      setShowForm(false);
    } catch (err) {
      setError(err instanceof Error ? err.message : 'Gagal menyimpan mata pelajaran.');
    } finally {
      setSaving(false);
    }
  }

  const [deleteTarget, setDeleteTarget] = useState<SubjectItem | null>(null);
  const [deleting, setDeleting] = useState(false);

  function handleDelete(item: SubjectItem) {
    setDeleteTarget(item);
  }

  async function confirmDeleteSubject() {
    if (!deleteTarget) return;
    setDeleting(true);
    try {
      await api.deleteSubject(deleteTarget.id);
      setDeleteTarget(null);
      await onRefresh();
    } finally {
      setDeleting(false);
    }
  }

  return (
    <div className="space-y-4">
      {/* Vibrant Animated Sky-Blue-Indigo Hero Header */}
      <div className="relative overflow-hidden rounded-2xl bg-gradient-to-br from-sky-600 via-blue-600 to-indigo-700 cbt-animated-gradient text-white shadow-lg shadow-blue-900/15 cbt-fade-up">
        <div
          className="pointer-events-none absolute -top-12 -right-12 w-56 h-56 rounded-full bg-cyan-300/25 blur-3xl cbt-float-orb"
          aria-hidden="true"
        />
        <div
          className="pointer-events-none absolute -bottom-14 -left-10 w-52 h-52 rounded-full bg-violet-400/25 blur-3xl cbt-float-orb-reverse"
          aria-hidden="true"
        />
        <div
          className="pointer-events-none absolute inset-0 bg-gradient-to-r from-transparent via-white/10 to-transparent cbt-shimmer-sweep"
          aria-hidden="true"
        />

        <div className="relative p-5 sm:px-6 sm:py-5 flex flex-col gap-4">
          {/* Top: Judul & Keterangan */}
          <div className="flex flex-col md:flex-row md:items-center md:justify-between gap-3">
            <div className="flex items-start gap-3.5">
              <div className="w-11 h-11 rounded-xl bg-white/15 backdrop-blur-md border border-white/25 flex items-center justify-center shrink-0 shadow-sm">
                <BookMarked className="w-6 h-6 text-amber-200" />
              </div>
              <div>
                <div className="flex flex-wrap items-center gap-2">
                  <h2 className="text-xl sm:text-2xl font-extrabold tracking-tight text-white">
                    Data Mata Pelajaran
                  </h2>
                  <span className="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-white/15 border border-white/25 text-[11px] font-semibold text-sky-100">
                    <Sparkles className="w-3 h-3 text-amber-200" />
                    Struktur Kurikulum
                  </span>
                </div>
                <p className="text-xs sm:text-sm text-sky-50/90 mt-1">
                  Kelola daftar mata pelajaran, standar KKTP, jam pelajaran mingguan, serta guru pengampu yang terhubung ke Penilaian Guru dan Raport-STS.
                </p>
              </div>
            </div>

            <div className="flex flex-wrap items-center gap-4 text-xs text-white/90 shrink-0">
              <div className="flex items-center gap-1.5">
                <BookOpen className="w-4 h-4 text-amber-200" />
                <span className="font-mono tabular-nums font-bold text-white">
                  {subjectItems.length}
                </span>
                <span className="text-sky-100">Mapel</span>
              </div>
              <div className="h-3.5 w-px bg-white/25" />
              <div className="flex items-center gap-1.5">
                <Clock className="w-4 h-4 text-cyan-200" />
                <span className="font-mono tabular-nums font-bold text-white">
                  {totalWeeklyHours}
                </span>
                <span className="text-sky-100">JP/Minggu</span>
              </div>
            </div>
          </div>

          {/* Bottom: Summary & Tombol Fungsi di Bawah */}
          <div className="border-t border-white/20 pt-3.5 flex flex-wrap items-center justify-between gap-2.5">
            <div className="text-xs font-mono tabular-nums font-medium text-sky-50/95">
              Menampilkan <span className="font-bold text-white">{filteredSubjects.length}</span> dari{' '}
              <span className="font-bold text-white">{subjectItems.length}</span> mata pelajaran
            </div>

            <div className="flex flex-wrap items-center gap-2">
              <button
                type="button"
                onClick={() => onNavigate('penilaian-input')}
                className="inline-flex items-center gap-1.5 px-3.5 py-2 text-xs font-semibold text-emerald-950 bg-emerald-100 hover:bg-white border border-emerald-200/80 rounded-xl shadow-xs transition-all whitespace-nowrap shrink-0 cursor-pointer"
              >
                <span>Ke Penilaian Guru</span>
                <ArrowRight className="w-3.5 h-3.5 text-emerald-700" />
              </button>
              {role === 'guru' && (
                <button
                  type="button"
                  onClick={openAdd}
                  className="nav-cta-shimmer inline-flex items-center gap-1.5 px-4 py-2 text-xs font-bold text-white bg-gradient-to-r from-amber-500 via-orange-500 to-rose-500 hover:from-amber-400 hover:to-rose-500 rounded-xl shadow-md shadow-amber-900/25 transition-all whitespace-nowrap shrink-0 cursor-pointer"
                >
                  <Plus className="w-4 h-4" />
                  Tambah Mata Pelajaran
                </button>
              )}
            </div>
          </div>
        </div>

        <div className="h-1 w-full bg-gradient-to-r from-amber-400 via-rose-500 via-violet-500 to-emerald-400" />
      </div>

      {/* Compact 4-Column KPI Strip */}
      <div className="grid grid-cols-2 xl:grid-cols-4 gap-2.5">
        <div className="bg-white border border-sky-200/80 rounded-xl px-3.5 py-2.5 shadow-xs flex items-center justify-between gap-2.5 hover:border-sky-300 transition-colors">
          <div className="min-w-0">
            <div className="text-[11px] font-semibold text-sky-700 truncate">Total Mapel</div>
            <div className="text-xl font-extrabold text-slate-900 font-mono tabular-nums leading-tight mt-0.5">
              {subjectItems.length}
            </div>
            <div className="text-[11px] text-slate-500 truncate">Mata pelajaran aktif</div>
          </div>
          <div className="w-8 h-8 rounded-lg bg-gradient-to-br from-sky-500 to-blue-600 text-white flex items-center justify-center shrink-0 shadow-xs">
            <BookMarked className="w-4 h-4" />
          </div>
        </div>

        <div className="bg-white border border-indigo-200/80 rounded-xl px-3.5 py-2.5 shadow-xs flex items-center justify-between gap-2.5 hover:border-indigo-300 transition-colors">
          <div className="min-w-0">
            <div className="text-[11px] font-semibold text-indigo-700 truncate">Total Beban JP</div>
            <div className="text-xl font-extrabold text-slate-900 font-mono tabular-nums leading-tight mt-0.5">
              {totalWeeklyHours} JP
            </div>
            <div className="text-[11px] text-slate-500 truncate">Alokasi per minggu</div>
          </div>
          <div className="w-8 h-8 rounded-lg bg-gradient-to-br from-indigo-500 to-violet-600 text-white flex items-center justify-center shrink-0 shadow-xs">
            <Clock className="w-4 h-4" />
          </div>
        </div>

        <div className="bg-white border border-emerald-200/80 rounded-xl px-3.5 py-2.5 shadow-xs flex flex-col justify-center gap-1.5 hover:border-emerald-300 transition-colors">
          <div className="flex items-center justify-between gap-2">
            <div className="min-w-0">
              <div className="text-[11px] font-semibold text-emerald-700 truncate">Rata-rata KKTP</div>
              <div className="flex items-baseline gap-1.5 mt-0.5">
                <span className="text-xl font-extrabold text-slate-900 font-mono tabular-nums leading-tight">
                  {avgKkm}
                </span>
                <span className="text-[11px] font-mono font-bold text-emerald-700">/ 100</span>
              </div>
            </div>
            <div className="w-8 h-8 rounded-lg bg-gradient-to-br from-emerald-500 to-teal-600 text-white flex items-center justify-center shrink-0 shadow-xs">
              <Award className="w-4 h-4" />
            </div>
          </div>
          <div className="h-1.5 w-full bg-emerald-100 rounded-md overflow-hidden">
            <div
              className="h-full bg-gradient-to-r from-emerald-500 to-teal-500 transition-all duration-500"
              style={{ width: `${Math.min(100, avgKkm)}%` }}
            />
          </div>
        </div>

        <div className="bg-white border border-rose-200/80 rounded-xl px-3.5 py-2.5 shadow-xs flex items-center justify-between gap-2.5 hover:border-rose-300 transition-colors">
          <div className="min-w-0">
            <div className="text-[11px] font-semibold text-rose-700 truncate">Guru Pengampu</div>
            <div className="text-xl font-extrabold text-slate-900 font-mono tabular-nums leading-tight mt-0.5">
              {distinctTeachersCount}
            </div>
            <div className="text-[11px] text-slate-500 truncate">Pengajar terdaftar</div>
          </div>
          <div className="w-8 h-8 rounded-lg bg-gradient-to-br from-rose-500 to-amber-500 text-white flex items-center justify-center shrink-0 shadow-xs">
            <Users className="w-4 h-4" />
          </div>
        </div>
      </div>

      {/* Filter & Search Bar */}
      <div className="bg-white border border-sky-200/80 rounded-2xl overflow-hidden shadow-xs">
        <div className="h-1 w-full bg-gradient-to-r from-sky-500 via-blue-500 to-indigo-500" />
        <div className="p-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
          <div className="relative flex-1 max-w-md">
            <Search className="w-4 h-4 text-sky-600 absolute left-3 top-1/2 -translate-y-1/2" />
            <input
              type="text"
              value={searchQuery}
              onChange={(e) => setSearchQuery(e.target.value)}
              placeholder="Cari kode, nama mapel, atau guru pengampu..."
              className="w-full pl-9 pr-8 py-2 text-sm border border-sky-200 rounded-xl bg-sky-50/25 focus:outline-none focus:ring-2 focus:ring-sky-500 focus:bg-white transition-colors"
            />
            {searchQuery && (
              <button
                type="button"
                onClick={() => setSearchQuery('')}
                aria-label="Hapus pencarian"
                className="absolute right-2.5 top-1/2 -translate-y-1/2 p-0.5 text-slate-400 hover:text-slate-700 rounded-md cursor-pointer"
              >
                <X className="w-3.5 h-3.5" />
              </button>
            )}
          </div>
          <div className="text-xs font-mono tabular-nums text-sky-900">
            Menampilkan <span className="font-bold">{filteredSubjects.length}</span> mata pelajaran
          </div>
        </div>
      </div>

      {/* Add / Edit Form */}
      {showForm && role === 'guru' && (
        <form
          onSubmit={handleSubmit}
          className="bg-white border border-sky-200/90 rounded-2xl overflow-hidden shadow-md shadow-sky-900/5 cbt-fade-up"
        >
          <div className="h-1.5 w-full bg-gradient-to-r from-sky-500 via-blue-500 to-indigo-600" />
          <div className="p-5 sm:p-6 space-y-4">
            <div className="flex items-center justify-between border-b border-slate-100 pb-3">
              <div className="flex items-center gap-2.5">
                <span className="w-8 h-8 rounded-lg bg-gradient-to-br from-sky-500 to-indigo-600 text-white flex items-center justify-center shadow-xs">
                  <BookMarked className="w-4 h-4" />
                </span>
                <h3 className="text-base font-bold text-slate-900">
                  {editingId ? 'Ubah Mata Pelajaran' : 'Tambah Mata Pelajaran Baru'}
                </h3>
              </div>
              <button
                type="button"
                onClick={() => setShowForm(false)}
                className="inline-flex items-center gap-1 px-2.5 py-1 text-xs font-semibold text-slate-600 hover:text-slate-900 hover:bg-slate-100 rounded-lg transition-colors cursor-pointer"
              >
                <X className="w-3.5 h-3.5" />
                Tutup
              </button>
            </div>

            {error && (
              <div className="text-sm text-rose-700 bg-rose-50 border border-rose-200 rounded-xl px-4 py-2.5">
                {error}
              </div>
            )}

            <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-4">
              <div className="lg:col-span-3">
                <label className="block text-xs font-semibold text-slate-700 mb-1.5">
                  Kode Mapel
                </label>
                <input
                  type="text"
                  required
                  placeholder="Contoh: FIS-06"
                  value={code}
                  onChange={(e) => setCode(e.target.value)}
                  className="w-full px-3 py-2 text-sm font-mono border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-sky-500"
                />
              </div>

              <div className="lg:col-span-9">
                <label className="block text-xs font-semibold text-slate-700 mb-1.5">
                  Nama Mata Pelajaran
                </label>
                <input
                  type="text"
                  required
                  placeholder="Contoh: Sejarah Indonesia"
                  value={name}
                  onChange={(e) => setName(e.target.value)}
                  className="w-full px-3 py-2 text-sm border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-sky-500"
                />
              </div>
            </div>

            <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-4">
              <div className="lg:col-span-6">
                <label className="block text-xs font-semibold text-slate-700 mb-1.5">
                  Guru Pengampu Utama
                </label>
                <input
                  type="text"
                  placeholder="Nama lengkap & gelar guru"
                  value={teacherName}
                  onChange={(e) => setTeacherName(e.target.value)}
                  className="w-full px-3 py-2 text-sm border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-sky-500"
                />
              </div>

              <div className="lg:col-span-3">
                <label className="block text-xs font-semibold text-slate-700 mb-1.5">
                  Standar KKTP / KKM
                </label>
                <input
                  type="number"
                  min={0}
                  max={100}
                  required
                  value={kkm}
                  onChange={(e) => setKkm(e.target.value)}
                  className="w-full px-3 py-2 text-sm font-mono tabular-nums border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-sky-500"
                />
              </div>

              <div className="lg:col-span-3">
                <label className="block text-xs font-semibold text-slate-700 mb-1.5">
                  Jam Pelajaran / Minggu
                </label>
                <input
                  type="number"
                  min={1}
                  max={20}
                  required
                  value={hoursPerWeek}
                  onChange={(e) => setHoursPerWeek(e.target.value)}
                  className="w-full px-3 py-2 text-sm font-mono tabular-nums border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-sky-500"
                />
              </div>
            </div>

            <div className="flex items-center justify-end gap-3 pt-2">
              <button
                type="button"
                onClick={() => setShowForm(false)}
                className="px-4 py-2 text-sm font-medium text-slate-700 bg-slate-100 hover:bg-slate-200 rounded-xl transition-colors cursor-pointer"
              >
                Batal
              </button>
              <button
                type="submit"
                disabled={saving}
                className="px-4 py-2 text-sm font-bold text-white bg-gradient-to-r from-sky-600 via-blue-600 to-indigo-600 hover:from-sky-700 hover:to-indigo-700 disabled:opacity-50 rounded-xl shadow-sm transition-all cursor-pointer"
              >
                {saving
                  ? 'Menyimpan...'
                  : editingId
                  ? 'Simpan Perubahan'
                  : 'Simpan Mata Pelajaran'}
              </button>
            </div>
          </div>
        </form>
      )}

      {/* Data Table */}
      <div className="bg-white border border-sky-200/80 rounded-2xl overflow-hidden shadow-sm">
        <div className="h-1 w-full bg-gradient-to-r from-sky-500 via-indigo-500 to-violet-500" />
        <div className="px-5 py-3 bg-gradient-to-r from-sky-50/70 via-white to-indigo-50/60 border-b border-sky-100 flex flex-wrap items-center justify-between gap-2">
          <div className="flex items-center gap-2 text-xs font-bold text-sky-950">
            <BookOpen className="w-4 h-4 text-sky-600" />
            <span>Daftar Mata Pelajaran Kurikulum</span>
          </div>
          <div className="text-xs font-mono tabular-nums text-sky-800">
            <span className="font-bold">{filteredSubjects.length}</span> mapel ·{' '}
            <span className="font-bold">
              {filteredSubjects.reduce((acc, s) => acc + s.hoursPerWeek, 0)}
            </span>{' '}
            JP/minggu
          </div>
        </div>

        <div className="overflow-x-auto">
          <table className="w-full text-sm">
            <thead>
              <tr className="bg-gradient-to-r from-sky-600 via-blue-600 to-indigo-700 text-left text-xs font-bold text-white uppercase tracking-wider">
                <th className="py-3.5 px-5 w-28">Kode</th>
                <th className="py-3.5 px-4">Mata Pelajaran</th>
                <th className="py-3.5 px-4">Guru Pengampu</th>
                <th className="py-3.5 px-4 text-right">KKTP</th>
                <th className="py-3.5 px-4 text-right">JP / Minggu</th>
                {role === 'guru' && <th className="py-3.5 px-5 text-right">Aksi</th>}
              </tr>
            </thead>
            <tbody className="divide-y divide-slate-100">
              {filteredSubjects.map((item, idx) => {
                const grad = getSubjectGrad(item.name + item.code);
                const initials = getSubjectInitials(item.name);
                return (
                  <tr
                    key={item.id}
                    className={`hover:bg-sky-50/55 transition-colors ${
                      idx % 2 === 1 ? 'bg-slate-50/45' : 'bg-white'
                    }`}
                  >
                    <td className="py-3.5 px-5 whitespace-nowrap">
                      <span className="inline-flex items-center px-2 py-0.5 rounded-lg bg-sky-50 border border-sky-200/80 font-mono tabular-nums text-xs font-bold text-sky-800">
                        {item.code}
                      </span>
                    </td>
                    <td className="py-3.5 px-4 whitespace-nowrap">
                      <div className="flex items-center gap-2.5">
                        <div
                          className={`w-8 h-8 rounded-lg bg-gradient-to-br ${grad} text-white text-[11px] font-extrabold flex items-center justify-center shrink-0 shadow-xs`}
                        >
                          {initials}
                        </div>
                        <span className="font-bold text-slate-900">{item.name}</span>
                      </div>
                    </td>
                    <td className="py-3.5 px-4 text-slate-700">
                      <span className="inline-flex items-center gap-1.5 text-xs font-medium text-slate-700">
                        <User className="w-3.5 h-3.5 text-sky-500 shrink-0" />
                        <span>{item.teacherName}</span>
                      </span>
                    </td>
                    <td className="py-3.5 px-4 text-right">
                      <span
                        className={`inline-flex items-center px-2 py-0.5 rounded-md font-mono tabular-nums text-xs font-bold ${
                          item.kkm >= 75
                            ? 'bg-emerald-50 text-emerald-700 border border-emerald-200/80'
                            : 'bg-amber-50 text-amber-700 border border-amber-200/80'
                        }`}
                      >
                        {item.kkm}
                      </span>
                    </td>
                    <td className="py-3.5 px-4 text-right font-mono tabular-nums text-xs font-bold text-indigo-800 whitespace-nowrap">
                      {item.hoursPerWeek} JP
                    </td>
                    {role === 'guru' && (
                      <td className="py-3.5 px-5 text-right whitespace-nowrap">
                        <div className="inline-flex items-center justify-end gap-1">
                          <button
                            type="button"
                            onClick={() => openEdit(item)}
                            title="Edit Mata Pelajaran"
                            className="p-1.5 text-sky-700 hover:text-sky-950 hover:bg-sky-100/70 rounded-lg transition-colors cursor-pointer"
                          >
                            <Edit3 className="w-4 h-4" />
                          </button>
                          {isAdmin && (
                            <button
                              type="button"
                              onClick={() => handleDelete(item)}
                              title="Hapus Mata Pelajaran"
                              className="p-1.5 text-rose-600 hover:text-rose-800 hover:bg-rose-100/70 rounded-lg transition-colors cursor-pointer"
                            >
                              <Trash2 className="w-4 h-4" />
                            </button>
                          )}
                        </div>
                      </td>
                    )}
                  </tr>
                );
              })}

              {filteredSubjects.length === 0 && (
                <tr>
                  <td colSpan={role === 'guru' ? 6 : 5} className="py-14 px-6 text-center">
                    <div className="inline-flex flex-col items-center gap-2 max-w-sm">
                      <div className="w-12 h-12 rounded-2xl bg-gradient-to-br from-sky-100 to-indigo-100 text-sky-700 flex items-center justify-center">
                        <BookMarked className="w-6 h-6" />
                      </div>
                      <div className="text-sm font-bold text-slate-800">
                        Belum ada mata pelajaran ditemukan
                      </div>
                      <div className="text-xs text-slate-500">
                        Tambahkan mata pelajaran baru atau ubah kata kunci pencarian untuk melihat data.
                      </div>
                    </div>
                  </td>
                </tr>
              )}
            </tbody>
          </table>
        </div>
      </div>

      <ConfirmDeleteModal
        open={Boolean(deleteTarget)}
        title="Hapus Mata Pelajaran"
        itemName={deleteTarget ? `${deleteTarget.code} — ${deleteTarget.name}` : undefined}
        message="Apakah Anda yakin ingin menghapus mata pelajaran ini?"
        loading={deleting}
        onCancel={() => {
          if (!deleting) setDeleteTarget(null);
        }}
        onConfirm={confirmDeleteSubject}
      />
    </div>
  );
}
