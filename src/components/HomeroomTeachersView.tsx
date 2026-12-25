import {
  BookOpen,
  CheckCircle2,
  Download,
  Edit3,
  FileSpreadsheet,
  GraduationCap,
  Lock,
  Mail,
  Phone,
  Plus,
  Trash2,
  UserCheck,
  UserMinus,
  Users,
  X,
  XCircle,
} from 'lucide-react';
import { useMemo, useState } from 'react';
import * as XLSX from 'xlsx';
import { api } from '../api.ts';
import type { ClassRoom, HomeroomTeacher, Student, UserRole } from '../types.ts';
import { ConfirmDeleteModal } from './ConfirmDeleteModal.tsx';

interface HomeroomTeachersViewProps {
  homeroomTeachers: HomeroomTeacher[];
  classes: ClassRoom[];
  students: Student[];
  subjects: string[];
  role: UserRole;
  isAdmin?: boolean;
  isReadOnlyRole?: boolean;
  onRefresh: () => Promise<void>;
  onSelectClassForStudents: (classId: string) => void;
}

const ROMAN_GRADE_RANK: Record<string, number> = {
  I: 1,
  II: 2,
  III: 3,
  IV: 4,
  V: 5,
  VI: 6,
  VII: 7,
  VIII: 8,
  IX: 9,
  X: 10,
  XI: 11,
  XII: 12,
};

function getClassSortRank(cls: ClassRoom): number {
  const sources = [cls.gradeLevel || '', cls.name || ''];
  for (const src of sources) {
    const upper = src.toUpperCase();
    const roman = upper.match(/\b(XII|XI|X|IX|VIII|VII|VI|V|IV|III|II|I)\b/);
    if (roman && ROMAN_GRADE_RANK[roman[1]]) {
      return ROMAN_GRADE_RANK[roman[1]];
    }
    const num = upper.match(/\d+/);
    if (num) {
      return parseInt(num[0], 10);
    }
  }
  return 999;
}

function compareClassSmallestFirst(a: ClassRoom, b: ClassRoom): number {
  const rankDiff = getClassSortRank(a) - getClassSortRank(b);
  if (rankDiff !== 0) return rankDiff;
  const nameDiff = a.name.localeCompare(b.name, 'id', { numeric: true, sensitivity: 'base' });
  if (nameDiff !== 0) return nameDiff;
  return a.gradeLevel.localeCompare(b.gradeLevel, 'id', { numeric: true, sensitivity: 'base' });
}

const AVATAR_GRADIENTS = [
  'from-teal-500 to-cyan-600',
  'from-indigo-500 to-violet-600',
  'from-rose-500 to-pink-600',
  'from-amber-500 to-orange-600',
  'from-emerald-500 to-teal-600',
  'from-sky-500 to-blue-600',
  'from-fuchsia-500 to-purple-600',
];

function getAvatarGradient(seed: string): string {
  let hash = 0;
  for (let i = 0; i < seed.length; i += 1) {
    hash = (hash * 31 + seed.charCodeAt(i)) >>> 0;
  }
  return AVATAR_GRADIENTS[hash % AVATAR_GRADIENTS.length];
}

function getTeacherInitials(fullName: string): string {
  const cleaned = fullName.replace(/,.*$/, '').replace(/\b(Dr|Dra|Drs|H|Hj|Ir|Prof)\.\s*/gi, '').trim();
  const parts = cleaned.split(/\s+/).filter(Boolean);
  if (parts.length === 0) return 'WK';
  if (parts.length === 1) return parts[0].slice(0, 2).toUpperCase();
  return (parts[0][0] + parts[parts.length - 1][0]).toUpperCase();
}

export function HomeroomTeachersView({
  homeroomTeachers,
  classes,
  students,
  subjects,
  role,
  isAdmin = false,
  isReadOnlyRole = false,
  onRefresh,
  onSelectClassForStudents,
}: HomeroomTeachersViewProps) {
  const isReadOnly = Boolean(isReadOnlyRole || role === 'siswa');
  const canEdit = !isReadOnly && role === 'guru';
  const lockTooltip = 'Terkunci · Akun Siswa & Sekretaris hanya dapat melihat data';
  const [statusFilter, setStatusFilter] = useState<'ALL' | 'Aktif' | 'Nonaktif'>('ALL');
  const [showForm, setShowForm] = useState(false);
  const [editingId, setEditingId] = useState<string | null>(null);

  const [nip, setNip] = useState('');
  const [name, setName] = useState('');
  const [subjectSpecialty, setSubjectSpecialty] = useState(subjects[0] || 'Matematika');
  const [phone, setPhone] = useState('');
  const [email, setEmail] = useState('');
  const [classId, setClassId] = useState('');
  const [status, setStatus] = useState<'Aktif' | 'Nonaktif'>('Aktif');
  const [saving, setSaving] = useState(false);
  const [error, setError] = useState('');
  const [importing, setImporting] = useState(false);
  const [importNotice, setImportNotice] = useState('');
  const [importTone, setImportTone] = useState<'success' | 'warning'>('success');
  const [confirmDeleteAll, setConfirmDeleteAll] = useState(false);
  const [deletingAll, setDeletingAll] = useState(false);

  const sortedClasses = useMemo(
    () => [...classes].sort(compareClassSmallestFirst),
    [classes]
  );

  const filteredTeachers = useMemo(() => {
    const classById = new Map(classes.map((c) => [c.id, c]));
    return homeroomTeachers
      .filter((t) => statusFilter === 'ALL' || t.status === statusFilter)
      .sort((a, b) => {
        const clsA = classById.get(a.classId);
        const clsB = classById.get(b.classId);
        if (clsA && clsB) {
          const clsDiff = compareClassSmallestFirst(clsA, clsB);
          if (clsDiff !== 0) return clsDiff;
        } else if (clsA && !clsB) {
          return -1;
        } else if (!clsA && clsB) {
          return 1;
        }
        return a.name.localeCompare(b.name, 'id', { numeric: true, sensitivity: 'base' });
      });
  }, [homeroomTeachers, classes, statusFilter]);

  const totalCount = homeroomTeachers.length;
  const activeCount = homeroomTeachers.filter((t) => t.status === 'Aktif').length;
  const assignedCount = homeroomTeachers.filter((t) => Boolean(t.classId)).length;
  const unassignedCount = totalCount - assignedCount;
  const activePct = totalCount > 0 ? Math.round((activeCount / totalCount) * 100) : 0;
  const assignedPct = totalCount > 0 ? Math.round((assignedCount / totalCount) * 100) : 0;
  const mentoredStudentsCount = useMemo(() => {
    const assignedClassIds = new Set(
      homeroomTeachers.map((t) => t.classId).filter((id) => Boolean(id))
    );
    return students.filter((s) => s.status === 'Aktif' && assignedClassIds.has(s.classId)).length;
  }, [homeroomTeachers, students]);

  function openAdd() {
    if (isReadOnly) return;
    setEditingId(null);
    setNip('');
    setName('');
    setSubjectSpecialty(subjects[0] || 'Matematika');
    setPhone('');
    setEmail('');
    setClassId('');
    setStatus('Aktif');
    setError('');
    setShowForm(true);
  }

  function openEdit(teacher: HomeroomTeacher) {
    if (isReadOnly) return;
    setEditingId(teacher.id);
    setNip(teacher.nip);
    setName(teacher.name);
    setSubjectSpecialty(teacher.subjectSpecialty);
    setPhone(teacher.phone);
    setEmail(teacher.email);
    setClassId(teacher.classId);
    setStatus(teacher.status);
    setError('');
    setShowForm(true);
  }

  async function handleSubmit(e: React.FormEvent) {
    e.preventDefault();
    if (isReadOnly) return;
    setError('');
    setSaving(true);
    try {
      const payload = {
        nip: nip.trim() || '-',
        name: name.trim(),
        subjectSpecialty: subjectSpecialty.trim() || 'Umum',
        phone: phone.trim() || '-',
        email: email.trim() || '-',
        classId,
        status,
      };
      if (editingId) {
        await api.updateHomeroomTeacher(editingId, payload);
      } else {
        await api.createHomeroomTeacher(payload);
      }
      await onRefresh();
      setShowForm(false);
    } catch (err) {
      setError(err instanceof Error ? err.message : 'Gagal menyimpan data wali kelas.');
    } finally {
      setSaving(false);
    }
  }

  const [deleteTarget, setDeleteTarget] = useState<HomeroomTeacher | null>(null);
  const [deletingSingle, setDeletingSingle] = useState(false);

  function handleDelete(teacher: HomeroomTeacher) {
    if (isReadOnly) return;
    setDeleteTarget(teacher);
  }

  async function confirmDeleteTeacher() {
    if (isReadOnly || !deleteTarget) return;
    setDeletingSingle(true);
    try {
      await api.deleteHomeroomTeacher(deleteTarget.id);
      setDeleteTarget(null);
      await onRefresh();
      setImportTone('success');
      setImportNotice(`Data wali kelas "${deleteTarget.name}" berhasil dihapus.`);
    } finally {
      setDeletingSingle(false);
    }
  }

  async function handleDeleteAll() {
    if (isReadOnly) return;
    setDeletingAll(true);
    try {
      const res = await api.deleteAllHomeroomTeachers();
      await onRefresh();
      setConfirmDeleteAll(false);
      setImportTone('success');
      setImportNotice(`Berhasil menghapus semua data wali kelas (${res.deletedCount} data).`);
    } catch (err) {
      setImportTone('warning');
      setImportNotice(
        err instanceof Error ? err.message : 'Gagal menghapus semua data wali kelas.'
      );
    } finally {
      setDeletingAll(false);
    }
  }

  function handleDownloadTemplate() {
    if (isReadOnly) return;
    const sampleClass1 = classes[0]?.name || 'X-A Merdeka';
    const sampleClass2 = classes[1]?.name || 'X-B Merdeka';
    const sampleRows = [
      {
        'NIP / NUPTK': '198506122010011005',
        'Nama Lengkap & Gelar': 'Siti Aminah, S.Pd.',
        'Mata Pelajaran Ampu': subjects[0] || 'Matematika',
        'No. Telepon / WhatsApp': '0812-3456-7890',
        'Email Sekolah': 'siti.aminah@ruangkelas.sch.id',
        'Kelas Binaan': sampleClass1,
        Status: 'Aktif',
      },
      {
        'NIP / NUPTK': '198809142014021003',
        'Nama Lengkap & Gelar': 'Hendra Wijaya, M.Pd.',
        'Mata Pelajaran Ampu': subjects[1] || 'Bahasa Indonesia',
        'No. Telepon / WhatsApp': '0813-9876-5432',
        'Email Sekolah': 'hendra.wijaya@ruangkelas.sch.id',
        'Kelas Binaan': sampleClass2,
        Status: 'Aktif',
      },
    ];
    const ws = XLSX.utils.json_to_sheet(sampleRows);
    ws['!cols'] = [
      { wch: 22 },
      { wch: 28 },
      { wch: 22 },
      { wch: 22 },
      { wch: 28 },
      { wch: 18 },
      { wch: 12 },
    ];
    const wb = XLSX.utils.book_new();
    XLSX.utils.book_append_sheet(wb, ws, 'Template Wali Kelas');
    XLSX.writeFile(wb, 'template-wali-kelas.xlsx');
  }

  async function handleImportExcel(e: React.ChangeEvent<HTMLInputElement>) {
    if (isReadOnly) {
      e.target.value = '';
      return;
    }
    const file = e.target.files?.[0];
    e.target.value = '';
    if (!file) return;

    const ext = file.name.split('.').pop()?.toLowerCase() || '';
    if (!['xlsx', 'xls', 'csv'].includes(ext)) {
      setImportTone('warning');
      setImportNotice('Format file harus berupa Excel (.xlsx, .xls) atau CSV (.csv).');
      return;
    }

    if (file.size > 5 * 1024 * 1024) {
      setImportTone('warning');
      setImportNotice('Ukuran file maksimal 5 MB.');
      return;
    }

    setImporting(true);
    setImportNotice('');
    try {
      const buffer = await file.arrayBuffer();
      const workbook = XLSX.read(buffer, { type: 'array' });
      const firstSheet = workbook.SheetNames[0];
      if (!firstSheet) {
        setImportTone('warning');
        setImportNotice('File Excel tidak memiliki lembar kerja (sheet).');
        return;
      }

      const sheet = workbook.Sheets[firstSheet];
      const rows = XLSX.utils.sheet_to_json<unknown[]>(sheet, {
        header: 1,
        defval: '',
      });

      const norm = (val: unknown) =>
        String(val ?? '')
          .trim()
          .toLowerCase()
          .replace(/\s+/g, ' ');

      let headerIdx = -1;
      let colNip = -1;
      let colName = -1;
      let colSubject = -1;
      let colPhone = -1;
      let colEmail = -1;
      let colClass = -1;
      let colStatus = -1;

      const scanLimit = Math.min(rows.length, 15);
      for (let i = 0; i < scanLimit; i++) {
        const row = rows[i];
        if (!Array.isArray(row)) continue;
        const headers = row.map(norm);

        const nameIdx = headers.findIndex(
          (h) =>
            h === 'nama' ||
            h === 'nama lengkap' ||
            h === 'nama lengkap & gelar' ||
            h === 'nama wali kelas' ||
            h === 'wali kelas' ||
            h === 'nama guru'
        );
        if (nameIdx !== -1) {
          headerIdx = i;
          colName = nameIdx;
          colNip = headers.findIndex(
            (h) => h === 'nip' || h === 'nip / nuptk' || h === 'nip/nuptk' || h === 'nuptk'
          );
          colSubject = headers.findIndex(
            (h) =>
              h === 'mapel' ||
              h === 'mata pelajaran' ||
              h === 'mata pelajaran ampu' ||
              h === 'bidang studi'
          );
          colPhone = headers.findIndex(
            (h) =>
              h === 'no. telepon / whatsapp' ||
              h === 'no telepon' ||
              h === 'no. telepon' ||
              h === 'telepon' ||
              h === 'no hp' ||
              h === 'hp' ||
              h === 'whatsapp' ||
              h === 'kontak'
          );
          colEmail = headers.findIndex(
            (h) => h === 'email' || h === 'email sekolah' || h === 'surel'
          );
          colClass = headers.findIndex(
            (h) =>
              h === 'kelas' ||
              h === 'kelas binaan' ||
              h === 'rombel' ||
              h === 'nama kelas'
          );
          colStatus = headers.findIndex(
            (h) => h === 'status' || h === 'status tugas'
          );
          break;
        }
      }

      if (headerIdx === -1 || colName === -1) {
        setImportTone('warning');
        setImportNotice(
          'Header kolom tidak dikenali. Pastikan ada kolom "Nama Lengkap & Gelar" (atau "Nama Wali Kelas"). Gunakan tombol Template Excel sebagai acuan.'
        );
        return;
      }

      const classByName = new Map<string, ClassRoom>();
      for (const cls of classes) {
        classByName.set(cls.name.trim().toLowerCase().replace(/\s+/g, ' '), cls);
      }

      const records: Array<Omit<HomeroomTeacher, 'id'>> = [];
      let skippedCount = 0;

      for (let i = headerIdx + 1; i < rows.length; i++) {
        const row = rows[i];
        if (!Array.isArray(row)) continue;
        const rawName = String(row[colName] ?? '').trim();
        if (!rawName) {
          const hasOtherData = row.some((cell) => String(cell ?? '').trim() !== '');
          if (hasOtherData) skippedCount += 1;
          continue;
        }

        const rawNip = colNip !== -1 ? String(row[colNip] ?? '').trim() : '';
        const rawSubject = colSubject !== -1 ? String(row[colSubject] ?? '').trim() : '';
        const rawPhone = colPhone !== -1 ? String(row[colPhone] ?? '').trim() : '';
        const rawEmail = colEmail !== -1 ? String(row[colEmail] ?? '').trim() : '';
        const rawClass = colClass !== -1 ? norm(row[colClass]) : '';
        const rawStatus = colStatus !== -1 ? norm(row[colStatus]) : '';

        const matchedClass = rawClass ? classByName.get(rawClass) : undefined;
        const parsedStatus: 'Aktif' | 'Nonaktif' =
          rawStatus === 'nonaktif' || rawStatus === 'tidak aktif' ? 'Nonaktif' : 'Aktif';

        records.push({
          nip: rawNip || '-',
          name: rawName,
          subjectSpecialty: rawSubject || subjects[0] || 'Umum',
          phone: rawPhone || '-',
          email: rawEmail || '-',
          classId: matchedClass?.id || '',
          status: parsedStatus,
        });
      }

      if (records.length === 0) {
        setImportTone('warning');
        setImportNotice(`Tidak ditemukan baris data wali kelas yang valid pada file "${file.name}".`);
        return;
      }

      const result = await api.importHomeroomTeachersBulk(records);
      await onRefresh();
      setImportTone('success');
      setImportNotice(
        `Berhasil mengimpor ${result.total} data wali kelas (${result.createdCount} baru, ${result.updatedCount} diperbarui${
          skippedCount > 0 ? `, ${skippedCount} baris dilewati` : ''
        }).`
      );
    } catch (err) {
      setImportTone('warning');
      setImportNotice(
        err instanceof Error
          ? err.message
          : 'Gagal membaca file Excel. Pastikan format file .xlsx, .xls, atau .csv valid.'
      );
    } finally {
      setImporting(false);
    }
  }

  return (
    <div className="space-y-4">
      {/* Animated Colorful Hero Header */}
      <section className="relative overflow-hidden rounded-3xl shadow-xl shadow-teal-900/10 cbt-fade-up">
        <div className="relative bg-gradient-to-br from-teal-600 via-cyan-600 to-indigo-600 cbt-animated-gradient px-5 py-5 sm:px-6 sm:py-5 text-white">
          <div
            aria-hidden="true"
            className="pointer-events-none absolute -top-16 -right-12 w-64 h-64 rounded-full bg-amber-300/20 blur-3xl cbt-float-orb"
          />
          <div
            aria-hidden="true"
            className="pointer-events-none absolute -bottom-20 -left-12 w-60 h-60 rounded-full bg-indigo-300/25 blur-3xl cbt-float-orb-reverse"
          />
          <div
            aria-hidden="true"
            className="pointer-events-none absolute inset-y-0 left-0 w-1/3 bg-gradient-to-r from-transparent via-white/10 to-transparent -skew-x-12 cbt-shimmer-sweep"
          />

          <div className="relative flex flex-col gap-4">
            {/* Top: Title & Description Only */}
            <div className="flex items-start gap-3.5 max-w-3xl">
              <div className="w-11 h-11 rounded-2xl bg-white/18 border border-white/25 backdrop-blur-sm flex items-center justify-center shadow-inner shrink-0">
                <UserCheck className="w-5 h-5 text-white" />
              </div>
              <div className="min-w-0">
                <h2 className="text-xl sm:text-2xl font-extrabold tracking-tight leading-tight text-white [text-wrap:balance]">
                  Data Wali Kelas
                </h2>
                <p className="text-xs sm:text-sm text-cyan-50/95 mt-0.5 leading-relaxed">
                  Kelola profil wali kelas, mata pelajaran ampu, kontak resmi, dan penugasan kelas binaan yang terhubung langsung ke Data Kelas.
                </p>
                <div className="flex flex-wrap items-center gap-x-2.5 gap-y-1 text-xs font-medium text-white/85 mt-1.5 tabular-nums">
                  <span>{totalCount} total wali kelas</span>
                  <span aria-hidden="true">·</span>
                  <span>{activeCount} aktif ({activePct}%)</span>
                  <span aria-hidden="true">·</span>
                  <span>{assignedCount} kelas binaan terisi</span>
                </div>
              </div>
            </div>

            {/* Bottom: Filter & Function Buttons */}
            <div className="pt-3.5 border-t border-white/20 flex flex-col xl:flex-row xl:items-center xl:justify-between gap-2.5">
              <div className="flex flex-wrap items-center gap-2">
                <div className="inline-flex items-center gap-1 p-1 bg-white/15 border border-white/20 backdrop-blur-sm rounded-xl w-fit">
                  {(['Aktif', 'Nonaktif'] as const).map((st) => (
                    <button
                      key={st}
                      type="button"
                      onClick={() => setStatusFilter((prev) => (prev === st ? 'ALL' : st))}
                      className={`px-3 py-1.5 text-xs font-semibold rounded-lg transition-all whitespace-nowrap cursor-pointer ${
                        statusFilter === st
                          ? 'bg-white text-teal-800 shadow-sm'
                          : 'text-white/90 hover:text-white hover:bg-white/15'
                      }`}
                    >
                      {st === 'Aktif'
                        ? `Aktif (${activeCount})`
                        : `Nonaktif (${totalCount - activeCount})`}
                    </button>
                  ))}
                </div>
              </div>

              {(canEdit || isReadOnly) && (
                <div className="flex flex-wrap items-center gap-2 shrink-0">
                  {isReadOnly ? (
                    <>
                      <button
                        type="button"
                        disabled
                        title={lockTooltip}
                        className="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-white/60 bg-white/10 border border-white/15 rounded-xl whitespace-nowrap shrink-0 cursor-not-allowed opacity-75"
                      >
                        <Lock className="w-3.5 h-3.5" />
                        Template Excel
                      </button>
                      <button
                        type="button"
                        disabled
                        title={lockTooltip}
                        className="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-white/60 bg-white/10 border border-white/15 rounded-xl whitespace-nowrap shrink-0 cursor-not-allowed opacity-75"
                      >
                        <Lock className="w-3.5 h-3.5" />
                        Impor Excel
                      </button>
                      <button
                        type="button"
                        disabled
                        title={lockTooltip}
                        className="inline-flex items-center gap-1.5 px-3.5 py-1.5 text-xs font-bold text-white/60 bg-white/10 border border-white/15 rounded-xl whitespace-nowrap shrink-0 cursor-not-allowed opacity-75"
                      >
                        <Lock className="w-3.5 h-3.5" />
                        Tambah Wali Kelas
                      </button>
                      <button
                        type="button"
                        disabled
                        title={lockTooltip}
                        className="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-white/60 bg-white/10 border border-white/15 rounded-xl whitespace-nowrap shrink-0 cursor-not-allowed opacity-75"
                      >
                        <Lock className="w-3.5 h-3.5" />
                        Hapus Semua
                      </button>
                    </>
                  ) : (
                    <>
                      <button
                        type="button"
                        onClick={handleDownloadTemplate}
                        className="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-white bg-white/15 hover:bg-white/25 border border-white/25 backdrop-blur-sm rounded-xl transition-all whitespace-nowrap shrink-0 cursor-pointer"
                      >
                        <Download className="w-3.5 h-3.5" />
                        Template Excel
                      </button>
                      <label
                        className={`inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-white bg-emerald-500/90 hover:bg-emerald-400 border border-white/25 rounded-xl shadow-md shadow-emerald-950/20 transition-all whitespace-nowrap shrink-0 ${
                          importing ? 'opacity-60 pointer-events-none' : 'cursor-pointer'
                        }`}
                      >
                        <FileSpreadsheet className="w-3.5 h-3.5" />
                        <span>{importing ? 'Mengimpor...' : 'Impor Excel'}</span>
                        <input
                          type="file"
                          accept=".xlsx,.xls,.csv"
                          disabled={importing}
                          onChange={handleImportExcel}
                          className="hidden"
                        />
                      </label>
                      <button
                        type="button"
                        onClick={openAdd}
                        className="relative overflow-hidden nav-cta-shimmer inline-flex items-center gap-1.5 px-3.5 py-1.5 text-xs font-bold text-white bg-gradient-to-r from-amber-500 via-orange-500 to-rose-500 hover:from-amber-400 hover:to-rose-400 border border-white/25 rounded-xl shadow-md shadow-orange-950/25 transition-all whitespace-nowrap shrink-0 cursor-pointer"
                      >
                        <Plus className="w-3.5 h-3.5" />
                        Tambah Wali Kelas
                      </button>
                      {isAdmin && (
                        <button
                          type="button"
                          onClick={() => setConfirmDeleteAll(true)}
                          disabled={homeroomTeachers.length === 0 || deletingAll}
                          className="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-white bg-rose-500/80 hover:bg-rose-500 border border-white/25 disabled:opacity-45 rounded-xl transition-all whitespace-nowrap shrink-0 cursor-pointer"
                        >
                          <Trash2 className="w-3.5 h-3.5" />
                          Hapus Semua
                        </button>
                      )}
                    </>
                  )}
                </div>
              )}
            </div>
          </div>
        </div>
        <div
          aria-hidden="true"
          className="h-1 w-full bg-gradient-to-r from-amber-400 via-rose-500 via-violet-500 to-sky-400"
        />
      </section>

      {isReadOnly && (
        <div className="bg-amber-50/90 border border-amber-200 rounded-2xl px-4 py-2.5 flex items-center gap-2.5 text-xs text-amber-900 shadow-2xs">
          <Lock className="w-4 h-4 text-amber-600 shrink-0" />
          <span>
            <strong>Mode Lihat Saja (Akun Siswa &amp; Sekretaris):</strong> Seluruh tombol fungsi pada menu Data Wali Kelas dikunci. Anda hanya dapat melihat data wali kelas.
          </span>
        </div>
      )}

      {confirmDeleteAll && isAdmin && !isReadOnly && (
        <div className="bg-rose-50 border border-rose-200 rounded-2xl p-4 sm:px-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 shadow-xs">
          <div className="text-xs text-rose-900 leading-relaxed">
            <span className="font-bold">Konfirmasi Hapus Semua Data Wali Kelas: </span>
            Seluruh {homeroomTeachers.length} data wali kelas akan dihapus dan penugasan wali kelas pada setiap kelas akan dikosongkan. Tindakan ini tidak dapat dibatalkan.
          </div>
          <div className="flex items-center gap-2 shrink-0">
            <button
              type="button"
              onClick={() => setConfirmDeleteAll(false)}
              disabled={deletingAll}
              className="px-3.5 py-2 text-xs font-semibold text-slate-700 bg-white hover:bg-slate-100 border border-slate-300 rounded-xl cursor-pointer whitespace-nowrap"
            >
              Batal
            </button>
            <button
              type="button"
              onClick={() => void handleDeleteAll()}
              disabled={deletingAll}
              className="inline-flex items-center gap-1.5 px-3.5 py-2 text-xs font-semibold text-white bg-rose-600 hover:bg-rose-700 disabled:opacity-50 rounded-xl cursor-pointer whitespace-nowrap"
            >
              <Trash2 className="w-3.5 h-3.5" />
              {deletingAll ? 'Menghapus...' : 'Ya, Hapus Semua'}
            </button>
          </div>
        </div>
      )}

      {importNotice && (
        <div
          className={`rounded-2xl border px-4 py-3 text-xs flex items-center justify-between gap-3 shadow-xs ${
            importTone === 'success'
              ? 'bg-emerald-50 border-emerald-200 text-emerald-900'
              : 'bg-amber-50 border-amber-200 text-amber-900'
          }`}
        >
          <span className="font-semibold">{importNotice}</span>
          <button
            type="button"
            onClick={() => setImportNotice('')}
            aria-label="Tutup pemberitahuan"
            className="p-1 hover:bg-black/5 rounded-lg cursor-pointer shrink-0"
          >
            <X className="w-3.5 h-3.5" />
          </button>
        </div>
      )}

      {/* 4-Column Compact Vibrant KPI Strip */}
      <div className="grid grid-cols-2 xl:grid-cols-4 gap-2.5">
        <div className="group bg-white border border-teal-200/80 rounded-xl overflow-hidden shadow-xs hover:shadow-sm hover:-translate-y-0.5 transition-all">
          <div className="h-1 bg-gradient-to-r from-teal-500 to-cyan-500" />
          <div className="px-3.5 py-2.5">
            <div className="flex items-center justify-between gap-2">
              <div className="min-w-0">
                <div className="text-[11px] font-semibold text-teal-800 truncate">Wali Kelas Aktif</div>
                <div className="text-xl font-extrabold text-slate-900 font-mono tabular-nums leading-tight mt-0.5">
                  {activeCount}
                </div>
              </div>
              <div className="w-8 h-8 rounded-lg bg-gradient-to-br from-teal-500 to-cyan-500 text-white flex items-center justify-center shadow-xs shrink-0">
                <UserCheck className="w-4 h-4" />
              </div>
            </div>
            <div className="mt-2">
              <div className="h-1 w-full rounded-full bg-teal-100 overflow-hidden">
                <div
                  className="h-full rounded-full bg-gradient-to-r from-teal-500 to-cyan-500 transition-all duration-300"
                  style={{ width: `${activePct}%` }}
                />
              </div>
              <div className="text-[11px] text-slate-500 mt-1 tabular-nums truncate">
                {activePct}% dari {totalCount} wali kelas
              </div>
            </div>
          </div>
        </div>

        <div className="group bg-white border border-emerald-200/80 rounded-xl overflow-hidden shadow-xs hover:shadow-sm hover:-translate-y-0.5 transition-all">
          <div className="h-1 bg-gradient-to-r from-emerald-500 to-teal-500" />
          <div className="px-3.5 py-2.5">
            <div className="flex items-center justify-between gap-2">
              <div className="min-w-0">
                <div className="text-[11px] font-semibold text-emerald-800 truncate">Memegang Kelas Binaan</div>
                <div className="text-xl font-extrabold text-slate-900 font-mono tabular-nums leading-tight mt-0.5">
                  {assignedCount}
                </div>
              </div>
              <div className="w-8 h-8 rounded-lg bg-gradient-to-br from-emerald-500 to-teal-500 text-white flex items-center justify-center shadow-xs shrink-0">
                <BookOpen className="w-4 h-4" />
              </div>
            </div>
            <div className="mt-2">
              <div className="h-1 w-full rounded-full bg-emerald-100 overflow-hidden">
                <div
                  className="h-full rounded-full bg-gradient-to-r from-emerald-500 to-teal-500 transition-all duration-300"
                  style={{ width: `${assignedPct}%` }}
                />
              </div>
              <div className="text-[11px] text-slate-500 mt-1 tabular-nums truncate">
                {assignedPct}% sudah memiliki kelas
              </div>
            </div>
          </div>
        </div>

        <div className="group bg-white border border-indigo-200/80 rounded-xl overflow-hidden shadow-xs hover:shadow-sm hover:-translate-y-0.5 transition-all">
          <div className="h-1 bg-gradient-to-r from-indigo-500 to-violet-500" />
          <div className="px-3.5 py-2.5">
            <div className="flex items-center justify-between gap-2">
              <div className="min-w-0">
                <div className="text-[11px] font-semibold text-indigo-800 truncate">Total Siswa Binaan</div>
                <div className="text-xl font-extrabold text-slate-900 font-mono tabular-nums leading-tight mt-0.5">
                  {mentoredStudentsCount}
                </div>
              </div>
              <div className="w-8 h-8 rounded-lg bg-gradient-to-br from-indigo-500 to-violet-500 text-white flex items-center justify-center shadow-xs shrink-0">
                <GraduationCap className="w-4 h-4" />
              </div>
            </div>
            <div className="text-[11px] text-slate-500 mt-3 truncate">
              Siswa aktif di seluruh kelas binaan
            </div>
          </div>
        </div>

        <div className="group bg-white border border-amber-200/80 rounded-xl overflow-hidden shadow-xs hover:shadow-sm hover:-translate-y-0.5 transition-all">
          <div className="h-1 bg-gradient-to-r from-amber-500 to-orange-500" />
          <div className="px-3.5 py-2.5">
            <div className="flex items-center justify-between gap-2">
              <div className="min-w-0">
                <div className="text-[11px] font-semibold text-amber-800 truncate">Belum Ditugaskan</div>
                <div className="text-xl font-extrabold text-slate-900 font-mono tabular-nums leading-tight mt-0.5">
                  {unassignedCount}
                </div>
              </div>
              <div className="w-8 h-8 rounded-lg bg-gradient-to-br from-amber-500 to-orange-500 text-white flex items-center justify-center shadow-xs shrink-0">
                <UserMinus className="w-4 h-4" />
              </div>
            </div>
            <div className="text-[11px] text-slate-500 mt-3 truncate">
              {unassignedCount > 0 ? 'Menunggu penempatan kelas' : 'Semua wali kelas tertugaskan'}
            </div>
          </div>
        </div>
      </div>

      {/* Add / Edit Form */}
      {showForm && canEdit && (
        <form
          onSubmit={handleSubmit}
          className="bg-white border border-teal-200/90 rounded-2xl overflow-hidden shadow-md shadow-teal-900/5 cbt-fade-up"
        >
          <div className="h-1.5 w-full bg-gradient-to-r from-teal-500 via-cyan-500 to-indigo-500" />
          <div className="p-6 space-y-5">
            <div className="flex items-center justify-between border-b border-slate-100 pb-4">
              <div className="flex items-center gap-3">
                <div className="w-9 h-9 rounded-xl bg-gradient-to-br from-teal-500 to-indigo-500 text-white flex items-center justify-center shadow-xs shrink-0">
                  <UserCheck className="w-4 h-4" />
                </div>
                <div>
                  <h3 className="text-base font-bold text-slate-900">
                    {editingId ? 'Ubah Data Wali Kelas' : 'Tambah Wali Kelas Baru'}
                  </h3>
                  <p className="text-xs text-slate-500">
                    Lengkapi identitas dan pilih kelas binaan untuk sinkronisasi otomatis.
                  </p>
                </div>
              </div>
              <button
                type="button"
                onClick={() => setShowForm(false)}
                className="inline-flex items-center gap-1 px-3 py-1.5 text-xs font-semibold text-slate-600 hover:text-slate-900 hover:bg-slate-100 rounded-lg cursor-pointer transition-colors"
              >
                <X className="w-3.5 h-3.5" />
                Tutup
              </button>
            </div>
            {error && (
              <div className="text-sm font-medium text-rose-700 bg-rose-50 border border-rose-200 rounded-xl px-4 py-2.5">
                {error}
              </div>
            )}
            <div className="grid grid-cols-1 md:grid-cols-3 gap-4">
              <div>
                <label className="block text-xs font-semibold text-slate-700 mb-1.5">
                  NIP / NUPTK
                </label>
                <input
                  type="text"
                  placeholder="Contoh: 198506122010011005"
                  value={nip}
                  onChange={(e) => setNip(e.target.value)}
                  className="w-full px-3.5 py-2.5 text-sm font-mono border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-teal-500 focus:border-teal-500"
                />
              </div>
              <div>
                <label className="block text-xs font-semibold text-slate-700 mb-1.5">
                  Nama Lengkap &amp; Gelar
                </label>
                <input
                  type="text"
                  required
                  placeholder="Contoh: Siti Aminah, S.Pd."
                  value={name}
                  onChange={(e) => setName(e.target.value)}
                  className="w-full px-3.5 py-2.5 text-sm border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-teal-500 focus:border-teal-500"
                />
              </div>
              <div>
                <label className="block text-xs font-semibold text-slate-700 mb-1.5">
                  Mata Pelajaran Ampu
                </label>
                <input
                  type="text"
                  list="wali-kelas-subject-options"
                  value={subjectSpecialty}
                  onChange={(e) => setSubjectSpecialty(e.target.value)}
                  className="w-full px-3.5 py-2.5 text-sm border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-teal-500 focus:border-teal-500"
                />
                <datalist id="wali-kelas-subject-options">
                  {subjects.map((subj) => (
                    <option key={subj} value={subj} />
                  ))}
                </datalist>
              </div>
              <div>
                <label className="block text-xs font-semibold text-slate-700 mb-1.5">
                  No. Telepon / WhatsApp
                </label>
                <input
                  type="text"
                  placeholder="0812-xxxx-xxxx"
                  value={phone}
                  onChange={(e) => setPhone(e.target.value)}
                  className="w-full px-3.5 py-2.5 text-sm font-mono border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-teal-500 focus:border-teal-500"
                />
              </div>
              <div>
                <label className="block text-xs font-semibold text-slate-700 mb-1.5">
                  Email Sekolah
                </label>
                <input
                  type="email"
                  placeholder="nama@ruangkelas.sch.id"
                  value={email}
                  onChange={(e) => setEmail(e.target.value)}
                  className="w-full px-3.5 py-2.5 text-sm border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-teal-500 focus:border-teal-500"
                />
              </div>
              <div>
                <label className="block text-xs font-semibold text-slate-700 mb-1.5">
                  Kelas Binaan
                </label>
                <select
                  value={classId}
                  onChange={(e) => setClassId(e.target.value)}
                  className="w-full px-3.5 py-2.5 text-sm border border-slate-300 rounded-xl bg-white focus:outline-none focus:ring-2 focus:ring-teal-500 focus:border-teal-500"
                >
                  <option value="">Belum Ditugaskan</option>
                  {sortedClasses.map((c) => (
                    <option key={c.id} value={c.id}>
                      {c.name} ({c.gradeLevel})
                    </option>
                  ))}
                </select>
              </div>
              <div>
                <label className="block text-xs font-semibold text-slate-700 mb-1.5">
                  Status Tugas
                </label>
                <select
                  value={status}
                  onChange={(e) => setStatus(e.target.value as 'Aktif' | 'Nonaktif')}
                  className="w-full px-3.5 py-2.5 text-sm border border-slate-300 rounded-xl bg-white focus:outline-none focus:ring-2 focus:ring-teal-500 focus:border-teal-500"
                >
                  <option value="Aktif">Aktif</option>
                  <option value="Nonaktif">Nonaktif</option>
                </select>
              </div>
            </div>
            <div className="flex items-center justify-end gap-3 pt-2 border-t border-slate-100">
              <button
                type="button"
                onClick={() => setShowForm(false)}
                className="px-4 py-2 text-xs font-semibold text-slate-700 bg-slate-100 hover:bg-slate-200 rounded-xl transition-colors cursor-pointer whitespace-nowrap"
              >
                Batal
              </button>
              <button
                type="submit"
                disabled={saving}
                className="relative overflow-hidden nav-cta-shimmer px-5 py-2 text-xs font-bold text-white bg-gradient-to-r from-teal-600 via-cyan-600 to-indigo-600 hover:from-teal-700 hover:to-indigo-700 disabled:opacity-50 rounded-xl shadow-md shadow-teal-500/20 transition-all cursor-pointer whitespace-nowrap"
              >
                {saving ? 'Menyimpan...' : editingId ? 'Simpan Perubahan' : 'Simpan Wali Kelas'}
              </button>
            </div>
          </div>
        </form>
      )}

      {/* Wali Kelas Data Table Card */}
      <div className="bg-white border border-slate-200/80 rounded-2xl overflow-hidden shadow-sm">
        <div className="h-1.5 w-full bg-gradient-to-r from-teal-500 via-cyan-500 via-indigo-500 to-violet-500" />
        <div className="px-5 py-3.5 sm:px-6 flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 bg-slate-50/60">
          <div className="flex items-center gap-2 text-xs text-slate-600">
            <span className="font-bold text-slate-900">Daftar Wali Kelas</span>
            <span aria-hidden="true">·</span>
            <span className="tabular-nums">
              Menampilkan {filteredTeachers.length} dari {totalCount} data
            </span>
          </div>
          {statusFilter !== 'ALL' && (
            <button
              type="button"
              onClick={() => setStatusFilter('ALL')}
              className="text-xs font-semibold text-teal-700 hover:text-teal-900 cursor-pointer whitespace-nowrap"
            >
              Reset Filter
            </button>
          )}
        </div>

        <div className="overflow-x-auto">
          <table className="w-full text-sm">
            <thead>
              <tr className="bg-gradient-to-r from-teal-600 via-cyan-600 to-indigo-600 text-left text-xs font-semibold text-white">
                <th className="py-3.5 px-6 whitespace-nowrap">Wali Kelas &amp; Mapel</th>
                <th className="py-3.5 px-4 whitespace-nowrap">NIP / NUPTK</th>
                <th className="py-3.5 px-4 whitespace-nowrap">Kelas Binaan</th>
                <th className="py-3.5 px-4 whitespace-nowrap">Kontak</th>
                <th className="py-3.5 px-4 whitespace-nowrap">Status</th>
                <th className="py-3.5 px-6 text-right whitespace-nowrap">Aksi</th>
              </tr>
            </thead>
            <tbody className="divide-y divide-slate-100">
              {filteredTeachers.map((teacher) => {
                const cls = classes.find((c) => c.id === teacher.classId);
                const studentCount = cls
                  ? students.filter((s) => s.classId === cls.id && s.status === 'Aktif').length
                  : 0;
                const avatarGrad = getAvatarGradient(teacher.id || teacher.name);
                const initials = getTeacherInitials(teacher.name);
                return (
                  <tr
                    key={teacher.id}
                    className="even:bg-slate-50/45 hover:bg-teal-50/50 transition-colors"
                  >
                    <td className="py-3.5 px-6">
                      <div className="flex items-center gap-3">
                        <div
                          className={`w-10 h-10 rounded-xl bg-gradient-to-br ${avatarGrad} text-white text-xs font-bold flex items-center justify-center shadow-xs shrink-0`}
                        >
                          {initials}
                        </div>
                        <div className="min-w-0">
                          <div className="font-bold text-slate-900 truncate">{teacher.name}</div>
                          <div className="text-xs text-teal-700 font-medium mt-0.5 truncate">
                            {teacher.subjectSpecialty}
                          </div>
                        </div>
                      </div>
                    </td>
                    <td className="py-3.5 px-4 font-mono tabular-nums text-xs text-slate-600 whitespace-nowrap">
                      {teacher.nip}
                    </td>
                    <td className="py-3.5 px-4 whitespace-nowrap">
                      {cls ? (
                        <div>
                          <div className="font-bold text-indigo-800">{cls.name}</div>
                          <div className="text-xs font-mono tabular-nums text-slate-500">
                            {studentCount} siswa aktif
                          </div>
                        </div>
                      ) : (
                        <span className="text-xs font-medium text-amber-700">Belum ditugaskan</span>
                      )}
                    </td>
                    <td className="py-3.5 px-4 text-xs text-slate-600">
                      <div className="flex items-center gap-1.5 font-mono tabular-nums">
                        <Phone className="w-3.5 h-3.5 text-teal-600 shrink-0" />
                        <span>{teacher.phone}</span>
                      </div>
                      {teacher.email && teacher.email !== '-' && (
                        <div className="flex items-center gap-1.5 mt-0.5 text-slate-500">
                          <Mail className="w-3.5 h-3.5 text-indigo-400 shrink-0" />
                          <span>{teacher.email}</span>
                        </div>
                      )}
                    </td>
                    <td className="py-3.5 px-4 whitespace-nowrap">
                      {teacher.status === 'Aktif' ? (
                        <span className="inline-flex items-center gap-1.5 text-xs font-semibold text-emerald-700">
                          <CheckCircle2 className="w-3.5 h-3.5 shrink-0" />
                          Aktif
                        </span>
                      ) : (
                        <span className="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-500">
                          <XCircle className="w-3.5 h-3.5 shrink-0" />
                          Nonaktif
                        </span>
                      )}
                    </td>
                    <td className="py-3.5 px-6 text-right whitespace-nowrap">
                      <div className="inline-flex items-center justify-end gap-1.5">
                        {cls && (
                          isReadOnly ? (
                            <button
                              type="button"
                              disabled
                              title={lockTooltip}
                              className="inline-flex items-center gap-1 px-3 py-1.5 text-xs font-semibold text-slate-400 bg-slate-100 border border-slate-200 rounded-lg cursor-not-allowed opacity-75 whitespace-nowrap"
                            >
                              <Lock className="w-3.5 h-3.5" />
                              Siswa
                            </button>
                          ) : (
                            <button
                              type="button"
                              onClick={() => onSelectClassForStudents(cls.id)}
                              title="Lihat Siswa Binaan"
                              className="inline-flex items-center gap-1 px-3 py-1.5 text-xs font-semibold text-indigo-700 bg-indigo-50 hover:bg-indigo-100 rounded-lg transition-colors cursor-pointer whitespace-nowrap"
                            >
                              <Users className="w-3.5 h-3.5" />
                              Siswa
                            </button>
                          )
                        )}
                        {isReadOnly ? (
                          <>
                            <button
                              type="button"
                              disabled
                              title={lockTooltip}
                              className="p-2 text-slate-400 bg-slate-100 border border-slate-200 rounded-lg cursor-not-allowed opacity-75"
                            >
                              <Lock className="w-4 h-4" />
                            </button>
                            <button
                              type="button"
                              disabled
                              title={lockTooltip}
                              className="p-2 text-slate-400 bg-slate-100 border border-slate-200 rounded-lg cursor-not-allowed opacity-75"
                            >
                              <Lock className="w-4 h-4" />
                            </button>
                          </>
                        ) : (
                          canEdit && (
                            <>
                              <button
                                type="button"
                                onClick={() => openEdit(teacher)}
                                title="Edit Wali Kelas"
                                className="p-2 text-teal-700 hover:text-teal-900 bg-teal-50/70 hover:bg-teal-100 rounded-lg transition-colors cursor-pointer"
                              >
                                <Edit3 className="w-4 h-4" />
                              </button>
                              {isAdmin && (
                                <button
                                  type="button"
                                  onClick={() => handleDelete(teacher)}
                                  title="Hapus Wali Kelas"
                                  className="p-2 text-rose-600 hover:text-rose-800 bg-rose-50/70 hover:bg-rose-100 rounded-lg transition-colors cursor-pointer"
                                >
                                  <Trash2 className="w-4 h-4" />
                                </button>
                              )}
                            </>
                          )
                        )}
                      </div>
                    </td>
                  </tr>
                );
              })}
              {filteredTeachers.length === 0 && (
                <tr>
                  <td colSpan={6} className="py-14 px-6 text-center">
                    <div className="flex flex-col items-center justify-center max-w-sm mx-auto gap-3">
                      <div className="w-12 h-12 rounded-2xl bg-gradient-to-br from-teal-100 to-indigo-100 text-teal-700 flex items-center justify-center">
                        <UserCheck className="w-6 h-6" />
                      </div>
                      <div>
                        <div className="text-sm font-bold text-slate-800">
                          Data wali kelas tidak ditemukan
                        </div>
                        <p className="text-xs text-slate-500 mt-1">
                          {totalCount === 0
                            ? 'Tambahkan wali kelas pertama atau impor dari file Excel untuk mulai mengelola kelas binaan.'
                            : 'Pilih filter status lainnya untuk melihat data wali kelas.'}
                        </p>
                      </div>
                      {totalCount === 0 && (canEdit || isReadOnly) ? (
                        isReadOnly ? (
                          <button
                            type="button"
                            disabled
                            title={lockTooltip}
                            className="inline-flex items-center gap-1.5 px-4 py-2 text-xs font-bold text-slate-400 bg-slate-100 border border-slate-200 rounded-xl cursor-not-allowed opacity-75 whitespace-nowrap"
                          >
                            <Lock className="w-4 h-4" />
                            Tambah Wali Kelas Pertama
                          </button>
                        ) : (
                          <button
                            type="button"
                            onClick={openAdd}
                            className="inline-flex items-center gap-1.5 px-4 py-2 text-xs font-bold text-white bg-gradient-to-r from-teal-600 to-indigo-600 hover:from-teal-700 hover:to-indigo-700 rounded-xl shadow-xs cursor-pointer whitespace-nowrap"
                          >
                            <Plus className="w-4 h-4" />
                            Tambah Wali Kelas Pertama
                          </button>
                        )
                      ) : (
                        statusFilter !== 'ALL' && (
                          <button
                            type="button"
                            onClick={() => setStatusFilter('ALL')}
                            className="px-4 py-2 text-xs font-semibold text-teal-800 bg-teal-50 hover:bg-teal-100 rounded-xl cursor-pointer whitespace-nowrap"
                          >
                            Tampilkan Semua Data
                          </button>
                        )
                      )}
                    </div>
                  </td>
                </tr>
              )}
            </tbody>
          </table>
        </div>
      </div>

      <ConfirmDeleteModal
        open={Boolean(deleteTarget) && !isReadOnly}
        title="Hapus Data Wali Kelas"
        itemName={deleteTarget ? `${deleteTarget.name} (NIP: ${deleteTarget.nip || '-'})` : undefined}
        message="Apakah Anda yakin ingin menghapus data wali kelas ini? Penugasan pada kelas terkait juga akan dilepas."
        loading={deletingSingle}
        onCancel={() => {
          if (!deletingSingle) setDeleteTarget(null);
        }}
        onConfirm={confirmDeleteTeacher}
      />
    </div>
  );
}
