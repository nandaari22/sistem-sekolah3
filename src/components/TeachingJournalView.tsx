import {
  BookCheck,
  BookOpen,
  CalendarDays,
  Check,
  Clock,
  Download,
  Edit3,
  Plus,
  Printer,
  School,
  Search,
  Sparkles,
  Trash2,
  User,
  X,
} from 'lucide-react';
import { useMemo, useState } from 'react';
import * as XLSX from 'xlsx';
import { api } from '../api.ts';
import type { ClassRoom, SubjectItem, TeachingJournalItem, UserRole } from '../types.ts';
import { ConfirmDeleteModal } from './ConfirmDeleteModal.tsx';

interface TeachingJournalViewProps {
  classes: ClassRoom[];
  subjects: SubjectItem[];
  journals: TeachingJournalItem[];
  role: UserRole;
  isAdmin?: boolean;
  onRefresh: () => Promise<void>;
}

function getTodayIso(): string {
  const d = new Date();
  const y = d.getFullYear();
  const m = String(d.getMonth() + 1).padStart(2, '0');
  const day = String(d.getDate()).padStart(2, '0');
  return `${y}-${m}-${day}`;
}

export function TeachingJournalView({
  classes,
  subjects,
  journals,
  role,
  isAdmin = false,
  onRefresh,
}: TeachingJournalViewProps) {
  const [selectedClassId, setSelectedClassId] = useState<string>(classes[0]?.id || 'ALL');
  const [searchQuery, setSearchQuery] = useState('');

  const [showModal, setShowModal] = useState(false);
  const [editingId, setEditingId] = useState<string | null>(null);
  const [date, setDate] = useState(getTodayIso());
  const [classId, setClassId] = useState(classes[0]?.id || '');
  const [subjectName, setSubjectName] = useState(subjects[0]?.name || 'Matematika');
  const [teacherName, setTeacherName] = useState(subjects[0]?.teacherName || 'Guru Pengampu');
  const [hourNumber, setHourNumber] = useState('Jam Ke 1-2');
  const [topic, setTopic] = useState('');
  const [attendanceSummary, setAttendanceSummary] = useState('Hadir: 30, Sakit: 0, Izin: 0, Alpha: 0');
  const [notes, setNotes] = useState('Pembelajaran berjalan lancar, siswa aktif berdiskusi.');
  const [saving, setSaving] = useState(false);
  const [error, setError] = useState('');

  const effectiveClassFilter = selectedClassId;

  const currentClass = useMemo(
    () => classes.find((c) => c.id === effectiveClassFilter),
    [classes, effectiveClassFilter]
  );

  const filteredJournals = useMemo(() => {
    const q = searchQuery.trim().toLowerCase();
    return journals
      .filter((j) => {
        const matchClass = effectiveClassFilter === 'ALL' || j.classId === effectiveClassFilter;
        const matchQ =
          !q ||
          j.topic.toLowerCase().includes(q) ||
          j.subject.toLowerCase().includes(q) ||
          j.teacherName.toLowerCase().includes(q) ||
          j.notes.toLowerCase().includes(q) ||
          j.date.toLowerCase().includes(q);
        return matchClass && matchQ;
      })
      .sort((a, b) => b.date.localeCompare(a.date));
  }, [journals, effectiveClassFilter, searchQuery]);

  function openAdd() {
    setEditingId(null);
    setDate(getTodayIso());
    setClassId(classes[0]?.id || '');
    setSubjectName(subjects[0]?.name || 'Matematika');
    setTeacherName(subjects[0]?.teacherName || 'Guru Pengampu');
    setHourNumber('Jam Ke 1-2');
    setTopic('');
    setAttendanceSummary('Hadir: 30, Sakit: 0, Izin: 0, Alpha: 0');
    setNotes('Pembelajaran berjalan lancar, siswa aktif berdiskusi.');
    setError('');
    setShowModal(true);
  }

  function openEdit(item: TeachingJournalItem) {
    setEditingId(item.id);
    setDate(item.date);
    setClassId(item.classId);
    setSubjectName(item.subject);
    setTeacherName(item.teacherName);
    setHourNumber(item.hourNumber);
    setTopic(item.topic);
    setAttendanceSummary(item.attendanceSummary);
    setNotes(item.notes);
    setError('');
    setShowModal(true);
  }

  async function handleSubmit(e: React.FormEvent) {
    e.preventDefault();
    setError('');
    setSaving(true);
    try {
      const payload = {
        date,
        classId,
        subject: subjectName.trim() || 'Mata Pelajaran',
        teacherName: teacherName.trim() || 'Guru Pengampu',
        hourNumber: hourNumber.trim() || 'Jam Ke 1-2',
        topic: topic.trim() || 'Materi Pembelajaran',
        attendanceSummary: attendanceSummary.trim() || 'Hadir: 30, Sakit: 0, Izin: 0, Alpha: 0',
        notes: notes.trim() || '—',
      };
      if (editingId) {
        await api.updateTeachingJournal(editingId, payload);
      } else {
        await api.createTeachingJournal(payload);
      }
      setShowModal(false);
      await onRefresh();
    } catch (err) {
      setError(err instanceof Error ? err.message : 'Gagal menyimpan jurnal mengajar.');
    } finally {
      setSaving(false);
    }
  }

  const [deleteTarget, setDeleteTarget] = useState<TeachingJournalItem | null>(null);
  const [deleting, setDeleting] = useState(false);

  function handleDelete(item: TeachingJournalItem) {
    setDeleteTarget(item);
  }

  async function confirmDeleteJournal() {
    if (!deleteTarget) return;
    setDeleting(true);
    try {
      await api.deleteTeachingJournal(deleteTarget.id);
      setDeleteTarget(null);
      await onRefresh();
    } finally {
      setDeleting(false);
    }
  }

  function handleExportExcel() {
    const data = filteredJournals.map((j, idx) => {
      const cls = classes.find((c) => c.id === j.classId);
      return {
        No: idx + 1,
        Tanggal: j.date,
        Kelas: cls?.name || '-',
        'Mata Pelajaran': j.subject,
        'Guru Pengampu': j.teacherName,
        'Jam Ke': j.hourNumber,
        'Materi / Pokok Bahasan': j.topic,
        Kehadiran: j.attendanceSummary,
        Catatan: j.notes,
      };
    });
    const worksheet = XLSX.utils.json_to_sheet(data);
    const workbook = XLSX.utils.book_new();
    XLSX.utils.book_append_sheet(workbook, worksheet, 'Jurnal Mengajar');
    XLSX.writeFile(workbook, `Jurnal_Mengajar_${currentClass?.name || 'Semua_Kelas'}.xlsx`);
  }

  const currentMonthPrefix = useMemo(() => getTodayIso().slice(0, 7), []);
  const thisMonthCount = useMemo(
    () => journals.filter((j) => j.date.startsWith(currentMonthPrefix)).length,
    [journals, currentMonthPrefix]
  );
  const coveredClassesCount = useMemo(
    () => new Set(journals.map((j) => j.classId).filter(Boolean)).size,
    [journals]
  );
  const distinctSubjectsCount = useMemo(
    () => new Set(journals.map((j) => j.subject.trim()).filter(Boolean)).size,
    [journals]
  );
  const classCoveragePct =
    classes.length > 0 ? Math.min(100, Math.round((coveredClassesCount / classes.length) * 100)) : 0;

  const getSubjectGrad = (subj: string) => {
    const grads = [
      'from-amber-500 to-orange-600',
      'from-rose-500 to-pink-600',
      'from-emerald-500 to-teal-600',
      'from-indigo-500 to-violet-600',
      'from-cyan-500 to-blue-600',
    ];
    let hash = 0;
    for (let i = 0; i < subj.length; i += 1) {
      hash = (hash * 31 + subj.charCodeAt(i)) >>> 0;
    }
    return grads[hash % grads.length];
  };

  const getSubjectInitials = (subj: string) => {
    const parts = subj.trim().split(/\s+/).filter(Boolean);
    if (parts.length === 0) return 'MP';
    if (parts.length === 1) return parts[0].slice(0, 2).toUpperCase();
    return (parts[0][0] + parts[1][0]).toUpperCase();
  };

  return (
    <div className="space-y-4">
      {/* Vibrant Animated Amber-Orange-Rose Hero Header */}
      <div className="relative overflow-hidden rounded-2xl bg-gradient-to-br from-amber-500 via-orange-600 to-rose-600 cbt-animated-gradient text-white shadow-lg shadow-orange-900/15 cbt-fade-up">
        <div
          className="pointer-events-none absolute -top-12 -right-12 w-56 h-56 rounded-full bg-yellow-200/25 blur-3xl cbt-float-orb"
          aria-hidden="true"
        />
        <div
          className="pointer-events-none absolute -bottom-14 -left-10 w-52 h-52 rounded-full bg-rose-300/25 blur-3xl cbt-float-orb-reverse"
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
                <BookCheck className="w-6 h-6 text-yellow-200" />
              </div>
              <div>
                <div className="flex flex-wrap items-center gap-2">
                  <h2 className="text-xl sm:text-2xl font-extrabold tracking-tight text-white">
                    Jurnal Mengajar Guru
                  </h2>
                  <span className="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-white/15 border border-white/25 text-[11px] font-semibold text-amber-100">
                    <Sparkles className="w-3 h-3 text-yellow-200" />
                    Agenda KBM Harian
                  </span>
                </div>
                <p className="text-xs sm:text-sm text-amber-50/90 mt-1">
                  Catatan harian pelaksanaan pembelajaran, pokok bahasan materi, kehadiran siswa, serta refleksi tindak lanjut guru di kelas.
                </p>
              </div>
            </div>

            <div className="flex flex-wrap items-center gap-4 text-xs text-white/90 shrink-0">
              <div className="flex items-center gap-1.5">
                <BookOpen className="w-4 h-4 text-yellow-200" />
                <span className="font-mono tabular-nums font-bold text-white">{journals.length}</span>
                <span className="text-amber-100">Jurnal</span>
              </div>
              <div className="h-3.5 w-px bg-white/25" />
              <div className="flex items-center gap-1.5">
                <School className="w-4 h-4 text-emerald-200" />
                <span className="font-mono tabular-nums font-bold text-white">
                  {coveredClassesCount}/{classes.length}
                </span>
                <span className="text-amber-100">Kelas</span>
              </div>
            </div>
          </div>

          {/* Bottom: Summary & Tombol Fungsi di Bawah */}
          <div className="border-t border-white/20 pt-3.5 flex flex-wrap items-center justify-between gap-2.5">
            <div className="text-xs font-mono tabular-nums font-medium text-amber-50/95">
              Menampilkan <span className="font-bold text-white">{filteredJournals.length}</span> dari{' '}
              <span className="font-bold text-white">{journals.length}</span> catatan jurnal
            </div>

            <div className="flex flex-wrap items-center gap-2">
              <button
                type="button"
                onClick={handleExportExcel}
                className="inline-flex items-center gap-1.5 px-3.5 py-2 text-xs font-semibold text-emerald-950 bg-emerald-100 hover:bg-white border border-emerald-200/80 rounded-xl shadow-xs transition-all whitespace-nowrap shrink-0 cursor-pointer"
              >
                <Download className="w-3.5 h-3.5 text-emerald-700" />
                Ekspor Excel
              </button>
              <button
                type="button"
                onClick={() => window.print()}
                className="inline-flex items-center gap-1.5 px-3.5 py-2 text-xs font-semibold text-white bg-white/15 hover:bg-white/25 border border-white/25 backdrop-blur-sm rounded-xl transition-all whitespace-nowrap shrink-0 cursor-pointer"
              >
                <Printer className="w-3.5 h-3.5 text-amber-100" />
                Cetak
              </button>
              {(role === 'guru' || isAdmin) && (
                <button
                  type="button"
                  onClick={openAdd}
                  className="nav-cta-shimmer inline-flex items-center gap-1.5 px-4 py-2 text-xs font-bold text-white bg-gradient-to-r from-emerald-500 via-teal-500 to-cyan-500 hover:from-emerald-400 hover:to-cyan-400 rounded-xl shadow-md shadow-emerald-950/25 transition-all whitespace-nowrap shrink-0 cursor-pointer"
                >
                  <Plus className="w-4 h-4" />
                  Catat Jurnal Mengajar
                </button>
              )}
            </div>
          </div>
        </div>

        <div className="h-1 w-full bg-gradient-to-r from-emerald-400 via-cyan-400 via-violet-500 to-amber-300" />
      </div>

      {/* Compact 4-Column KPI Strip */}
      <div className="grid grid-cols-2 xl:grid-cols-4 gap-2.5">
        <div className="bg-white border border-orange-200/80 rounded-xl px-3.5 py-2.5 shadow-xs flex items-center justify-between gap-2.5 hover:border-orange-300 transition-colors">
          <div className="min-w-0">
            <div className="text-[11px] font-semibold text-orange-700 truncate">Total Jurnal</div>
            <div className="text-xl font-extrabold text-slate-900 font-mono tabular-nums leading-tight mt-0.5">
              {journals.length}
            </div>
            <div className="text-[11px] text-slate-500 truncate">Semua catatan KBM</div>
          </div>
          <div className="w-8 h-8 rounded-lg bg-gradient-to-br from-amber-500 to-orange-600 text-white flex items-center justify-center shrink-0 shadow-xs">
            <BookCheck className="w-4 h-4" />
          </div>
        </div>

        <div className="bg-white border border-rose-200/80 rounded-xl px-3.5 py-2.5 shadow-xs flex items-center justify-between gap-2.5 hover:border-rose-300 transition-colors">
          <div className="min-w-0">
            <div className="text-[11px] font-semibold text-rose-700 truncate">Bulan Ini</div>
            <div className="text-xl font-extrabold text-slate-900 font-mono tabular-nums leading-tight mt-0.5">
              {thisMonthCount}
            </div>
            <div className="text-[11px] text-slate-500 truncate">Periode {currentMonthPrefix}</div>
          </div>
          <div className="w-8 h-8 rounded-lg bg-gradient-to-br from-rose-500 to-pink-600 text-white flex items-center justify-center shrink-0 shadow-xs">
            <CalendarDays className="w-4 h-4" />
          </div>
        </div>

        <div className="bg-white border border-indigo-200/80 rounded-xl px-3.5 py-2.5 shadow-xs flex flex-col justify-center gap-1.5 hover:border-indigo-300 transition-colors">
          <div className="flex items-center justify-between gap-2">
            <div className="min-w-0">
              <div className="text-[11px] font-semibold text-indigo-700 truncate">Cakupan Kelas</div>
              <div className="flex items-baseline gap-1.5 mt-0.5">
                <span className="text-xl font-extrabold text-slate-900 font-mono tabular-nums leading-tight">
                  {coveredClassesCount}/{classes.length}
                </span>
                <span className="text-[11px] font-mono font-bold text-indigo-700">
                  {classCoveragePct}%
                </span>
              </div>
            </div>
            <div className="w-8 h-8 rounded-lg bg-gradient-to-br from-indigo-500 to-violet-600 text-white flex items-center justify-center shrink-0 shadow-xs">
              <School className="w-4 h-4" />
            </div>
          </div>
          <div className="h-1.5 w-full bg-indigo-100 rounded-md overflow-hidden">
            <div
              className="h-full bg-gradient-to-r from-indigo-500 to-violet-500 transition-all duration-500"
              style={{ width: `${classCoveragePct}%` }}
            />
          </div>
        </div>

        <div className="bg-white border border-emerald-200/80 rounded-xl px-3.5 py-2.5 shadow-xs flex items-center justify-between gap-2.5 hover:border-emerald-300 transition-colors">
          <div className="min-w-0">
            <div className="text-[11px] font-semibold text-emerald-700 truncate">Mapel Tercatat</div>
            <div className="text-xl font-extrabold text-slate-900 font-mono tabular-nums leading-tight mt-0.5">
              {distinctSubjectsCount}
            </div>
            <div className="text-[11px] text-slate-500 truncate">Mata pelajaran aktif</div>
          </div>
          <div className="w-8 h-8 rounded-lg bg-gradient-to-br from-emerald-500 to-teal-600 text-white flex items-center justify-center shrink-0 shadow-xs">
            <BookOpen className="w-4 h-4" />
          </div>
        </div>
      </div>

      {/* Filter Kelas & Pencarian */}
      <div className="bg-white border border-orange-200/80 rounded-2xl overflow-hidden shadow-xs">
        <div className="h-1 w-full bg-gradient-to-r from-amber-500 via-orange-500 to-rose-500" />
        <div className="p-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 items-end">
          <div className="lg:col-span-5">
            <label
              htmlFor="jrn-class-filter-react"
              className="block text-xs font-semibold text-orange-900 mb-1.5"
            >
              Filter Rombel / Kelas
            </label>
            <select
              id="jrn-class-filter-react"
              value={effectiveClassFilter}
              onChange={(e) => setSelectedClassId(e.target.value)}
              aria-label="Pilih Kelas Jurnal"
              className="w-full px-3 py-2 text-sm font-medium border border-orange-200 rounded-xl bg-orange-50/30 text-slate-800 focus:outline-none focus:ring-2 focus:ring-orange-500 focus:bg-white transition-colors"
            >
              <option value="ALL">Semua Kelas ({journals.length} jurnal)</option>
              {classes.map((c) => {
                const cnt = journals.filter((j) => j.classId === c.id).length;
                return (
                  <option key={c.id} value={c.id}>
                    {c.name} ({c.gradeLevel}) · {cnt} jurnal
                  </option>
                );
              })}
            </select>
          </div>

          <div className="lg:col-span-7">
            <label
              htmlFor="jrn-search-react"
              className="block text-xs font-semibold text-orange-900 mb-1.5"
            >
              Cari Jurnal (<span className="font-mono text-orange-700">{filteredJournals.length}</span> ditampilkan)
            </label>
            <div className="relative">
              <Search className="w-4 h-4 text-orange-500 absolute left-3 top-1/2 -translate-y-1/2" />
              <input
                id="jrn-search-react"
                type="text"
                value={searchQuery}
                onChange={(e) => setSearchQuery(e.target.value)}
                placeholder="Cari materi, mapel, tanggal, atau nama guru..."
                className="w-full pl-9 pr-8 py-2 text-sm border border-orange-200 rounded-xl bg-orange-50/20 focus:outline-none focus:ring-2 focus:ring-orange-500 focus:bg-white transition-colors"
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
          </div>
        </div>
      </div>

      {/* Jurnal Table */}
      <div className="bg-white border border-orange-200/80 rounded-2xl overflow-hidden shadow-sm">
        <div className="h-1 w-full bg-gradient-to-r from-amber-500 via-orange-500 to-rose-500" />
        <div className="px-5 py-3 bg-gradient-to-r from-amber-50/70 via-white to-rose-50/60 border-b border-orange-100 flex flex-wrap items-center justify-between gap-3">
          <div className="flex items-center gap-2">
            <BookOpen className="w-4 h-4 text-orange-600" />
            <h3 className="text-sm font-bold text-orange-950">
              Daftar Jurnal Mengajar{' '}
              <span className="font-semibold text-orange-700">
                {effectiveClassFilter === 'ALL' ? '(Semua Kelas)' : `— ${currentClass?.name}`}
              </span>
            </h3>
          </div>
          <span className="text-xs font-mono tabular-nums font-bold px-2.5 py-1 rounded-lg bg-orange-50 text-orange-800 border border-orange-200">
            {filteredJournals.length} Catatan Jurnal
          </span>
        </div>

        <div className="overflow-x-auto">
          <table className="w-full text-sm">
            <thead>
              <tr className="bg-gradient-to-r from-amber-600 via-orange-600 to-rose-600 text-left text-xs font-bold text-white uppercase tracking-wider">
                <th className="py-3.5 px-4 text-center w-12">No</th>
                <th className="py-3.5 px-4 w-32 whitespace-nowrap">Tanggal</th>
                <th className="py-3.5 px-4 w-28 whitespace-nowrap">Kelas</th>
                <th className="py-3.5 px-4 min-w-[200px]">Mata Pelajaran &amp; Jam</th>
                <th className="py-3.5 px-4 min-w-[250px]">Materi / Pokok Bahasan &amp; Catatan</th>
                <th className="py-3.5 px-4 min-w-[190px]">Kehadiran &amp; Guru</th>
                {(role === 'guru' || isAdmin) && (
                  <th className="py-3.5 px-4 text-center w-24">Aksi</th>
                )}
              </tr>
            </thead>
            <tbody className="divide-y divide-slate-100">
              {filteredJournals.map((item, idx) => {
                const cls = classes.find((c) => c.id === item.classId);
                const subjGrad = getSubjectGrad(item.subject || '');
                const subjInit = getSubjectInitials(item.subject || '');
                return (
                  <tr
                    key={item.id}
                    className={`hover:bg-orange-50/50 transition-colors ${
                      idx % 2 === 1 ? 'bg-slate-50/45' : 'bg-white'
                    }`}
                  >
                    <td className="py-3.5 px-4 text-center font-mono tabular-nums text-xs font-bold text-slate-400">
                      {idx + 1}
                    </td>
                    <td className="py-3.5 px-4 font-mono tabular-nums text-xs font-bold text-slate-700 whitespace-nowrap">
                      <span className="inline-flex items-center gap-1.5">
                        <CalendarDays className="w-3.5 h-3.5 text-orange-500 shrink-0" />
                        <span>{item.date}</span>
                      </span>
                    </td>
                    <td className="py-3.5 px-4 whitespace-nowrap">
                      <span className="inline-flex items-center px-2 py-0.5 rounded-lg bg-orange-50 border border-orange-200/80 text-xs font-bold text-orange-800">
                        {cls?.name || '—'}
                      </span>
                    </td>
                    <td className="py-3.5 px-4">
                      <div className="flex items-center gap-2.5">
                        <div
                          className={`w-8 h-8 rounded-lg bg-gradient-to-br ${subjGrad} text-white text-[11px] font-extrabold flex items-center justify-center shrink-0 shadow-xs`}
                        >
                          {subjInit}
                        </div>
                        <div className="min-w-0">
                          <div className="font-bold text-slate-900">{item.subject}</div>
                          <div className="inline-flex items-center gap-1 text-[11px] font-mono text-orange-700 font-semibold mt-0.5">
                            <Clock className="w-3 h-3" />
                            <span>{item.hourNumber}</span>
                          </div>
                        </div>
                      </div>
                    </td>
                    <td className="py-3.5 px-4 space-y-1">
                      <div className="text-xs font-bold text-slate-900">{item.topic}</div>
                      <div className="text-[11px] text-slate-600 leading-relaxed">{item.notes}</div>
                    </td>
                    <td className="py-3.5 px-4 space-y-1">
                      <div className="text-[11px] font-mono font-semibold text-emerald-800 bg-emerald-50/70 border border-emerald-200/70 rounded-md px-2 py-0.5 inline-block">
                        {item.attendanceSummary}
                      </div>
                      <div className="flex items-center gap-1 text-[11px] text-slate-600">
                        <User className="w-3 h-3 text-slate-400 shrink-0" />
                        <span>{item.teacherName}</span>
                      </div>
                    </td>
                    {(role === 'guru' || isAdmin) && (
                      <td className="py-3.5 px-4 text-center">
                        <div className="flex items-center justify-center gap-1">
                          <button
                            type="button"
                            onClick={() => openEdit(item)}
                            title="Edit Jurnal"
                            className="p-1.5 text-orange-700 hover:text-orange-950 hover:bg-orange-100/70 rounded-lg transition-colors cursor-pointer"
                          >
                            <Edit3 className="w-4 h-4" />
                          </button>
                          <button
                            type="button"
                            onClick={() => handleDelete(item)}
                            title="Hapus Jurnal"
                            className="p-1.5 text-rose-600 hover:text-rose-800 hover:bg-rose-100/70 rounded-lg transition-colors cursor-pointer"
                          >
                            <Trash2 className="w-4 h-4" />
                          </button>
                        </div>
                      </td>
                    )}
                  </tr>
                );
              })}
              {filteredJournals.length === 0 && (
                <tr>
                  <td colSpan={role === 'guru' || isAdmin ? 7 : 6} className="py-14 px-6 text-center">
                    <div className="inline-flex flex-col items-center gap-2 max-w-sm">
                      <div className="w-12 h-12 rounded-2xl bg-gradient-to-br from-amber-100 to-rose-100 text-orange-700 flex items-center justify-center">
                        <BookCheck className="w-6 h-6" />
                      </div>
                      <div className="text-sm font-bold text-slate-800">
                        Belum ada catatan jurnal mengajar
                      </div>
                      <div className="text-xs text-slate-500">
                        Catatan jurnal KBM yang Anda simpan atau sesuai filter pencarian akan ditampilkan di sini.
                      </div>
                    </div>
                  </td>
                </tr>
              )}
            </tbody>
          </table>
        </div>
      </div>

      {/* Modal Add / Edit */}
      {showModal && (
        <div className="fixed inset-0 z-50 bg-slate-900/35 backdrop-blur-xs flex items-center justify-center p-4">
          <div className="bg-white border border-orange-200/80 rounded-2xl max-w-xl w-full overflow-hidden shadow-2xl cbt-fade-up">
            <div className="px-6 py-4 bg-gradient-to-r from-amber-500 via-orange-600 to-rose-600 text-white flex items-center justify-between">
              <div className="flex items-center gap-2.5">
                <div className="w-8 h-8 rounded-lg bg-white/15 border border-white/25 flex items-center justify-center">
                  <BookCheck className="w-4 h-4 text-yellow-100" />
                </div>
                <h3 className="text-base font-bold">
                  {editingId ? 'Edit Jurnal Mengajar' : 'Catat Jurnal Mengajar Baru'}
                </h3>
              </div>
              <button
                type="button"
                onClick={() => setShowModal(false)}
                className="p-1 text-white/80 hover:text-white hover:bg-white/15 rounded-lg transition-colors cursor-pointer"
              >
                <X className="w-5 h-5" />
              </button>
            </div>

            <form onSubmit={handleSubmit} className="p-6 space-y-4 max-h-[80vh] overflow-y-auto">
              {error && (
                <div className="text-xs font-medium text-rose-800 bg-rose-50 border border-rose-200 rounded-xl px-3 py-2">
                  {error}
                </div>
              )}

              <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                  <label className="block text-xs font-semibold text-slate-700 mb-1.5">
                    Tanggal KBM
                  </label>
                  <input
                    type="date"
                    required
                    value={date}
                    onChange={(e) => setDate(e.target.value)}
                    className="w-full px-3 py-2 text-xs font-mono border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-orange-500"
                  />
                </div>
                <div>
                  <label className="block text-xs font-semibold text-slate-700 mb-1.5">
                    Pilih Kelas
                  </label>
                  <select
                    value={classId}
                    onChange={(e) => setClassId(e.target.value)}
                    className="w-full px-3 py-2 text-xs font-semibold border border-slate-300 rounded-xl bg-white focus:outline-none focus:ring-2 focus:ring-orange-500"
                  >
                    {classes.map((c) => (
                      <option key={c.id} value={c.id}>
                        {c.name} ({c.gradeLevel})
                      </option>
                    ))}
                  </select>
                </div>
              </div>

              <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                  <label className="block text-xs font-semibold text-slate-700 mb-1.5">
                    Mata Pelajaran
                  </label>
                  <select
                    value={subjectName}
                    onChange={(e) => {
                      const val = e.target.value;
                      setSubjectName(val);
                      const matchedSubj = subjects.find((s) => s.name === val);
                      if (matchedSubj?.teacherName) {
                        setTeacherName(matchedSubj.teacherName);
                      }
                    }}
                    className="w-full px-3 py-2 text-xs font-semibold border border-slate-300 rounded-xl bg-white focus:outline-none focus:ring-2 focus:ring-orange-500"
                  >
                    {subjects.map((s) => (
                      <option key={s.id} value={s.name}>
                        {s.name} ({s.group})
                      </option>
                    ))}
                    {!subjects.some((s) => s.name === subjectName) && (
                      <option value={subjectName}>{subjectName}</option>
                    )}
                  </select>
                </div>
                <div>
                  <label className="block text-xs font-semibold text-slate-700 mb-1.5">
                    Jam Pelajaran (Ke-)
                  </label>
                  <input
                    type="text"
                    required
                    value={hourNumber}
                    onChange={(e) => setHourNumber(e.target.value)}
                    placeholder="Contoh: Jam Ke 1-2 (07:00 - 08:30)"
                    className="w-full px-3 py-2 text-xs border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-orange-500"
                  />
                </div>
              </div>

              <div>
                <label className="block text-xs font-semibold text-slate-700 mb-1.5">
                  Guru Pengampu
                </label>
                <input
                  type="text"
                  required
                  value={teacherName}
                  onChange={(e) => setTeacherName(e.target.value)}
                  placeholder="Nama guru pengampu..."
                  className="w-full px-3 py-2 text-xs border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-orange-500"
                />
              </div>

              <div>
                <label className="block text-xs font-semibold text-slate-700 mb-1.5">
                  Materi / Pokok Bahasan
                </label>
                <input
                  type="text"
                  required
                  value={topic}
                  onChange={(e) => setTopic(e.target.value)}
                  placeholder="Contoh: Persamaan Linear Satu Variabel & Penerapannya..."
                  className="w-full px-3 py-2 text-xs border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-orange-500"
                />
              </div>

              <div>
                <label className="block text-xs font-semibold text-slate-700 mb-1.5">
                  Ringkasan Kehadiran Siswa
                </label>
                <input
                  type="text"
                  value={attendanceSummary}
                  onChange={(e) => setAttendanceSummary(e.target.value)}
                  placeholder="Contoh: Hadir: 31, Sakit: 1, Izin: 0, Alpha: 0"
                  className="w-full px-3 py-2 text-xs font-mono border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-orange-500"
                />
              </div>

              <div>
                <label className="block text-xs font-semibold text-slate-700 mb-1.5">
                  Catatan KBM / Hambatan &amp; Tindak Lanjut
                </label>
                <textarea
                  rows={3}
                  value={notes}
                  onChange={(e) => setNotes(e.target.value)}
                  placeholder="Tuliskan catatan pelaksanaan KBM, keaktifan siswa, atau penugasan..."
                  className="w-full px-3 py-2 text-xs border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-orange-500 resize-none"
                />
              </div>

              <div className="flex items-center justify-end gap-2.5 pt-3 border-t border-slate-100">
                <button
                  type="button"
                  onClick={() => setShowModal(false)}
                  className="px-4 py-2 text-xs font-semibold text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-xl cursor-pointer"
                >
                  Batal
                </button>
                <button
                  type="submit"
                  disabled={saving}
                  className="inline-flex items-center gap-1.5 px-4 py-2 text-xs font-bold text-white bg-gradient-to-r from-amber-500 via-orange-600 to-rose-600 hover:from-amber-600 hover:to-rose-700 disabled:opacity-50 rounded-xl shadow-sm cursor-pointer"
                >
                  <Check className="w-4 h-4" />
                  {saving ? 'Menyimpan...' : 'Simpan Jurnal Mengajar'}
                </button>
              </div>
            </form>
          </div>
        </div>
      )}

      <ConfirmDeleteModal
        open={Boolean(deleteTarget)}
        title="Hapus Catatan Jurnal Mengajar"
        itemName={
          deleteTarget
            ? `${deleteTarget.date} · ${deleteTarget.subject} (${deleteTarget.topic || '-'})`
            : undefined
        }
        message="Apakah Anda yakin ingin menghapus catatan jurnal mengajar ini?"
        loading={deleting}
        onCancel={() => {
          if (!deleting) setDeleteTarget(null);
        }}
        onConfirm={confirmDeleteJournal}
      />
    </div>
  );
}
