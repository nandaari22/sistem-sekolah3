import {
  AlertTriangle,
  ArrowRight,
  Award,
  BarChart3,
  Calendar,
  CheckCircle2,
  ClipboardList,
  Clock,
  Download,
  ExternalLink,
  Eye,
  FileSpreadsheet,
  FileText,
  Loader2,
  Lock,
  Paperclip,
  Pencil,
  Plus,
  RotateCcw,
  Search,
  ShieldAlert,
  Trash2,
  Upload,
  UserCheck,
  Users,
  X,
} from 'lucide-react';
import { useCallback, useMemo, useState } from 'react';
import * as XLSX from 'xlsx';
import { api } from '../api.ts';
import type {
  ClassRoom,
  DisciplineAttachment,
  DisciplineRecord,
  FollowUpStatus,
  Student,
  UserRole,
  ViolationCategory,
  ViolationRule,
} from '../types.ts';
import { DEFAULT_EVIDENCE_DRIVE_FOLDER_ID } from '../utils/backupDownload.ts';
import { ConfirmDeleteModal } from './ConfirmDeleteModal.tsx';

export type DisciplineSection =
  | 'kategori'
  | 'catat'
  | 'harian'
  | 'bulanan'
  | 'tahunan'
  | 'tindak-lanjut'
  | 'point';

interface DisciplineViewProps {
  section: DisciplineSection;
  classes: ClassRoom[];
  students: Student[];
  violationRules: ViolationRule[];
  disciplineRecords: DisciplineRecord[];
  role: UserRole;
  isAdmin?: boolean;
  initialClassId?: string;
  initialStudentId?: string;
  lockSelection?: boolean;
  hasEvidenceDriveConfig?: boolean;
  evidenceFolderId?: string;
  onNavigateSection: (section: DisciplineSection) => void;
  onRefresh: () => Promise<void>;
}

const QUICK_ACTIONS = [
  'Teguran lisan & komitmen tertulis',
  'Pembinaan khusus oleh Wali Kelas',
  'Konseling lanjutan dengan Guru BK',
  'Surat Peringatan (SP) & pemberitahuan orang tua',
  'Pemanggilan orang tua / wali siswa ke sekolah',
];

type YearlyPeriodFilter = 'all' | 'sem1' | 'sem2';

const INDONESIAN_MONTHS = [
  'Januari',
  'Februari',
  'Maret',
  'April',
  'Mei',
  'Juni',
  'Juli',
  'Agustus',
  'September',
  'Oktober',
  'November',
  'Desember',
];

function formatMonthLabel(ym: string): string {
  const [yStr, mStr] = ym.split('-');
  const y = Number(yStr);
  const m = Number(mStr);
  if (!y || !m || m < 1 || m > 12) return ym;
  return `${INDONESIAN_MONTHS[m - 1]} ${y}`;
}

function getTodayIso(): string {
  return new Date().toISOString().slice(0, 10);
}

function truncateText(text: string, maxLength: number): string {
  const trimmed = text.trim();
  if (trimmed.length <= maxLength) return trimmed;
  return `${trimmed.slice(0, maxLength).trimEnd()}...`;
}

function getPointGuidance(points: number): {
  label: string;
  textClass: string;
} {
  if (points === 0) {
    return { label: 'Bersih / Baik', textClass: 'text-emerald-700' };
  }
  if (points <= 15) {
    return { label: 'Pembinaan Ringan', textClass: 'text-sky-700' };
  }
  if (points <= 40) {
    return { label: 'Pembinaan Wali Kelas', textClass: 'text-amber-700' };
  }
  if (points <= 75) {
    return { label: 'Konseling BK & SP', textClass: 'text-orange-700' };
  }
  return { label: 'Panggilan Orang Tua / Berat', textClass: 'text-rose-700' };
}

interface MergedDisciplineRecord extends DisciplineRecord {
  recordIds: string[];
  items: DisciplineRecord[];
  categories: ViolationCategory[];
  categoryLabel: string;
  studentName: string;
  studentNis: string;
  className: string;
  rawPoints: number;
  isCompleted: boolean;
}

function combineViolationNames(items: DisciplineRecord[]): string {
  const counts = new Map<string, number>();
  const order: string[] = [];
  for (const item of items) {
    const name = (item.violationName || '').trim();
    if (!name) continue;
    if (!counts.has(name)) {
      counts.set(name, 1);
      order.push(name);
    } else {
      counts.set(name, (counts.get(name) || 1) + 1);
    }
  }
  return order
    .map((name) => {
      const cnt = counts.get(name) || 1;
      return cnt > 1 ? `${name} (${cnt}x)` : name;
    })
    .join(', ');
}

function getHighestCategory(categories: ViolationCategory[]): ViolationCategory {
  if (categories.includes('Berat')) return 'Berat';
  if (categories.includes('Sedang')) return 'Sedang';
  return 'Ringan';
}

function formatAttachmentSize(bytes?: number): string {
  const n = Number(bytes) || 0;
  if (n <= 0) return '';
  if (n < 1024) return `${n} B`;
  if (n < 1024 * 1024) return `${(n / 1024).toFixed(1)} KB`;
  return `${(n / (1024 * 1024)).toFixed(2)} MB`;
}

function dedupeDisciplineAttachments(items: DisciplineRecord[]): DisciplineAttachment[] {
  const seen = new Set<string>();
  const result: DisciplineAttachment[] = [];
  for (const item of items) {
    const list = Array.isArray(item.followUpAttachments) ? item.followUpAttachments : [];
    for (const att of list) {
      if (!att || (!att.driveUrl && !att.name)) continue;
      const key = String(att.driveFileId || att.id || att.driveUrl || att.name).trim();
      if (!key || seen.has(key)) continue;
      seen.add(key);
      result.push(att);
    }
  }
  return result;
}

function readFileAsBase64(file: File): Promise<string> {
  return new Promise((resolve, reject) => {
    const reader = new FileReader();
    reader.onload = () => {
      const result = typeof reader.result === 'string' ? reader.result : '';
      const commaIdx = result.indexOf(',');
      if (commaIdx === -1) {
        reject(new Error(`Gagal membaca isi file "${file.name}".`));
        return;
      }
      resolve(result.slice(commaIdx + 1));
    };
    reader.onerror = () => reject(new Error(`Gagal membaca file "${file.name}".`));
    reader.readAsDataURL(file);
  });
}

const DISC_AVATAR_GRADIENTS = [
  'from-amber-500 to-orange-600',
  'from-rose-500 to-pink-600',
  'from-indigo-500 to-violet-600',
  'from-emerald-500 to-teal-600',
  'from-sky-500 to-blue-600',
  'from-fuchsia-500 to-purple-600',
];

function getDiscStudentInitials(name: string): string {
  const parts = String(name || '')
    .trim()
    .split(/\s+/)
    .filter(Boolean);
  if (parts.length === 0) return 'S';
  if (parts.length === 1) return parts[0].slice(0, 2).toUpperCase();
  return `${parts[0][0] || ''}${parts[1][0] || ''}`.toUpperCase();
}

function getDiscStudentGrad(name: string): string {
  const str = String(name || '');
  let hash = 0;
  for (let i = 0; i < str.length; i += 1) {
    hash = (hash * 31 + str.charCodeAt(i)) >>> 0;
  }
  return DISC_AVATAR_GRADIENTS[hash % DISC_AVATAR_GRADIENTS.length];
}

export function DisciplineView({
  section,
  classes,
  students,
  violationRules,
  disciplineRecords,
  role,
  isAdmin = false,
  initialClassId,
  initialStudentId,
  lockSelection = false,
  hasEvidenceDriveConfig = false,
  evidenceFolderId,
  onNavigateSection,
  onRefresh,
}: DisciplineViewProps) {
  const lockedClassObj = useMemo(
    () => (initialClassId ? classes.find((c) => c.id === initialClassId) : undefined),
    [classes, initialClassId]
  );
  const lockClassSelection = Boolean(lockSelection && lockedClassObj);
  const lockStudentSelection = Boolean(
    lockSelection && initialStudentId && students.some((s) => s.id === initialStudentId)
  );

  const todayIso = getTodayIso();
  const [filterGradeLevel, setFilterGradeLevel] = useState<string>(
    lockedClassObj?.gradeLevel?.trim() || classes[0]?.gradeLevel?.trim() || ''
  );
  const [filterClassId, setFilterClassId] = useState<string>(
    lockedClassObj?.id || 'ALL'
  );
  const [filterStudentId, setFilterStudentId] = useState<string>(
    lockStudentSelection && initialStudentId ? initialStudentId : 'ALL'
  );
  const [categoryFilter, setCategoryFilter] = useState<'ALL' | ViolationCategory>('ALL');
  const [followUpFilter, setFollowUpFilter] = useState<'ALL' | FollowUpStatus>('ALL');
  const [followUpSearch, setFollowUpSearch] = useState<string>('');
  const [recapDailyDate, setRecapDailyDate] = useState<string>('');
  const [dailySearch, setDailySearch] = useState<string>('');
  const [recapMonth, setRecapMonth] = useState<string>(todayIso.slice(0, 7));
  const [monthlySearch, setMonthlySearch] = useState<string>('');
  const [recapYear, setRecapYear] = useState<string>(todayIso.slice(0, 4));
  const [yearlyPeriod, setYearlyPeriod] = useState<YearlyPeriodFilter>('all');
  const [yearlySearch, setYearlySearch] = useState<string>('');
  const [pointTierFilter, setPointTierFilter] = useState<'ALL' | 'safe' | 'wali' | 'bk' | 'berat'>('ALL');
  const [pointSearch, setPointSearch] = useState<string>('');
  const [ruleSearch, setRuleSearch] = useState<string>('');

  // Form Catat Pelanggaran (Pilih Kelas Tingkat dulu baru Pilih Kelas)
  const [recDate, setRecDate] = useState<string>(getTodayIso);
  const [recGradeLevel, setRecGradeLevel] = useState<string>('');
  const [recClassId, setRecClassId] = useState<string>('');
  const [recStudentId, setRecStudentId] = useState<string>('');
  const [selectedRuleIds, setSelectedRuleIds] = useState<string[]>([]);
  const [rulePickerCategory, setRulePickerCategory] = useState<'ALL' | ViolationCategory>('ALL');
  const [rulePickerSearch, setRulePickerSearch] = useState<string>('');
  const [recDescription, setRecDescription] = useState<string>('');
  const [recReporter, setRecReporter] = useState<string>('');
  const [recSaving, setRecSaving] = useState(false);
  const [recNotice, setRecNotice] = useState('');
  const [recError, setRecError] = useState('');
  const [importingRecords, setImportingRecords] = useState(false);
  const [recImportNotice, setRecImportNotice] = useState('');
  const [recImportTone, setRecImportTone] = useState<'success' | 'warning'>('success');
  const [confirmDeleteRecordId, setConfirmDeleteRecordId] = useState<string | null>(null);
  const [deletingRecordId, setDeletingRecordId] = useState<string | null>(null);
  const [confirmDeleteAllRecords, setConfirmDeleteAllRecords] = useState(false);
  const [deletingAllRecords, setDeletingAllRecords] = useState(false);
  const [recListNotice, setRecListNotice] = useState('');
  const [recListTone, setRecListTone] = useState<'success' | 'error'>('success');
  const [deleteAttachmentTarget, setDeleteAttachmentTarget] = useState<{
    recId: string;
    idx: number;
    name: string;
  } | null>(null);

  // Master Rule Editor
  const [showRuleForm, setShowRuleForm] = useState(false);
  const [editingRuleId, setEditingRuleId] = useState<string | null>(null);
  const [ruleCode, setRuleCode] = useState('');
  const [ruleName, setRuleName] = useState('');
  const [ruleCategory, setRuleCategory] = useState<ViolationCategory>('Ringan');
  const [rulePoints, setRulePoints] = useState<number>(5);
  const [ruleSanction, setRuleSanction] = useState('');
  const [ruleSaving, setRuleSaving] = useState(false);
  const [confirmDeleteRuleId, setConfirmDeleteRuleId] = useState<string | null>(null);
  const [deletingRuleId, setDeletingRuleId] = useState<string | null>(null);
  const [confirmDeleteAllRules, setConfirmDeleteAllRules] = useState(false);
  const [deletingAllRules, setDeletingAllRules] = useState(false);
  const [importingRules, setImportingRules] = useState(false);
  const [ruleImportNotice, setRuleImportNotice] = useState('');
  const [ruleImportTone, setRuleImportTone] = useState<'success' | 'warning'>('success');

  // Follow-up editor state
  const [activeFollowUpId, setActiveFollowUpId] = useState<string | null>(null);
  const [followUpDrafts, setFollowUpDrafts] = useState<
    Record<
      string,
      {
        status: FollowUpStatus;
        action: string;
        date: string;
        by: string;
        attachments: DisciplineAttachment[];
      }
    >
  >({});
  const [savingFollowUpId, setSavingFollowUpId] = useState<string | null>(null);
  const [uploadingEvidenceId, setUploadingEvidenceId] = useState<string | null>(null);
  const [evidenceUploadError, setEvidenceUploadError] = useState<Record<string, string>>({});
  const effectiveEvidenceFolderId =
    (evidenceFolderId || '').trim() || DEFAULT_EVIDENCE_DRIVE_FOLDER_ID;
  const [readingRecord, setReadingRecord] = useState<MergedDisciplineRecord | null>(null);
  const [readingSummaryRow, setReadingSummaryRow] = useState<{
    title: string;
    studentName: string;
    className: string;
    totalPoints: number;
    totalCount: number;
    records: MergedDisciplineRecord[];
  } | null>(null);

  const gradeLevelOptions = useMemo(() => {
    const levels = Array.from(
      new Set(classes.map((c) => c.gradeLevel?.trim() || 'Lainnya'))
    );
    const rank = (lvl: string): number => {
      const upper = lvl.toUpperCase();
      const romanMatch = upper.match(/\b(XII|XI|X|IX|VIII|VII|VI|V|IV|III|II|I)\b/);
      if (romanMatch) {
        const map: Record<string, number> = {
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
        return map[romanMatch[1]] ?? 99;
      }
      const numMatch = upper.match(/\d+/);
      if (numMatch) return Number(numMatch[0]);
      return 999;
    };
    return levels.sort((a, b) => rank(a) - rank(b) || a.localeCompare(b, 'id'));
  }, [classes]);

  const effectiveFilterGradeLevel = lockClassSelection && lockedClassObj
    ? lockedClassObj.gradeLevel?.trim() || 'Lainnya'
    : gradeLevelOptions.includes(filterGradeLevel)
    ? filterGradeLevel
    : gradeLevelOptions[0] || '';

  const filterClassesByGrade = useMemo(() => {
    if (!effectiveFilterGradeLevel) return classes;
    return classes.filter(
      (c) => (c.gradeLevel?.trim() || 'Lainnya') === effectiveFilterGradeLevel
    );
  }, [classes, effectiveFilterGradeLevel]);

  const effectiveFilterClassId = lockClassSelection && lockedClassObj
    ? lockedClassObj.id
    : filterClassId === 'ALL' || filterClassesByGrade.some((c) => c.id === filterClassId)
    ? filterClassId
    : 'ALL';

  const allowedFilterClassIds = useMemo(() => {
    if (section === 'kategori' || section === 'catat') {
      return null;
    }
    if (effectiveFilterClassId !== 'ALL') {
      return new Set([effectiveFilterClassId]);
    }
    if (effectiveFilterGradeLevel) {
      return new Set(filterClassesByGrade.map((c) => c.id));
    }
    return null;
  }, [section, effectiveFilterClassId, effectiveFilterGradeLevel, filterClassesByGrade]);

  const matchesTieredClass = useCallback(
    (classId: string) => !allowedFilterClassIds || allowedFilterClassIds.has(classId),
    [allowedFilterClassIds]
  );

  const filterStudentsOptions = useMemo(() => {
    const recordStudentIds = new Set(disciplineRecords.map((r) => r.studentId));
    return students
      .filter((s) => {
        if (allowedFilterClassIds && !allowedFilterClassIds.has(s.classId)) return false;
        return s.status === 'Aktif' || recordStudentIds.has(s.id);
      })
      .sort((a, b) => a.name.localeCompare(b.name, 'id'));
  }, [students, disciplineRecords, allowedFilterClassIds]);

  const effectiveFilterStudentId =
    lockStudentSelection &&
    initialStudentId &&
    filterStudentsOptions.some((s) => s.id === initialStudentId)
      ? initialStudentId
      : filterStudentId === 'ALL' || filterStudentsOptions.some((s) => s.id === filterStudentId)
      ? filterStudentId
      : 'ALL';

  const selectedFilterStudent = useMemo(
    () =>
      effectiveFilterStudentId === 'ALL'
        ? null
        : filterStudentsOptions.find((s) => s.id === effectiveFilterStudentId) || null,
    [effectiveFilterStudentId, filterStudentsOptions]
  );

  const effectiveRecGradeLevel =
    lockClassSelection && lockedClassObj
      ? lockedClassObj.gradeLevel?.trim() || 'Lainnya'
      : gradeLevelOptions.includes(recGradeLevel)
      ? recGradeLevel
      : '';

  const recClassesByGrade = useMemo(() => {
    if (!effectiveRecGradeLevel) return [];
    return classes.filter(
      (c) => (c.gradeLevel?.trim() || 'Lainnya') === effectiveRecGradeLevel
    );
  }, [classes, effectiveRecGradeLevel]);

  const effectiveClassId =
    lockClassSelection && lockedClassObj
      ? lockedClassObj.id
      : effectiveRecGradeLevel && recClassesByGrade.some((c) => c.id === recClassId)
      ? recClassId
      : '';

  const studentsInSelectedClass = useMemo(
    () =>
      effectiveClassId
        ? students.filter((s) => s.classId === effectiveClassId && s.status === 'Aktif')
        : [],
    [students, effectiveClassId]
  );

  const effectiveStudentId =
    effectiveClassId && studentsInSelectedClass.some((s) => s.id === recStudentId)
      ? recStudentId
      : '';

  const effectiveSelectedRuleIds = useMemo(
    () =>
      selectedRuleIds.filter((id) => violationRules.some((r) => r.id === id)),
    [selectedRuleIds, violationRules]
  );

  const selectedRules = useMemo(
    () =>
      effectiveSelectedRuleIds
        .map((id) => violationRules.find((r) => r.id === id))
        .filter((r): r is ViolationRule => Boolean(r)),
    [effectiveSelectedRuleIds, violationRules]
  );

  const totalSelectedPoints = useMemo(
    () =>
      selectedRules.reduce(
        (sum, r) => sum + Math.max(0, Math.round(Number(r.points) || 0)),
        0
      ),
    [selectedRules]
  );

  const filteredPickerRules = useMemo(() => {
    const q = rulePickerSearch.trim().toLowerCase();
    return violationRules.filter((rule) => {
      const matchCat =
        rulePickerCategory === 'ALL' || rule.category === rulePickerCategory;
      const matchSearch =
        !q ||
        rule.name.toLowerCase().includes(q) ||
        rule.code.toLowerCase().includes(q) ||
        rule.category.toLowerCase().includes(q);
      return matchCat && matchSearch;
    });
  }, [violationRules, rulePickerCategory, rulePickerSearch]);

  const toggleRuleSelection = useCallback((ruleId: string) => {
    setSelectedRuleIds((prev) =>
      prev.includes(ruleId) ? prev.filter((id) => id !== ruleId) : [...prev, ruleId]
    );
  }, []);

  const mergedDisciplineRecords = useMemo<MergedDisciplineRecord[]>(() => {
    const grouped = new Map<
      string,
      {
        key: string;
        date: string;
        classId: string;
        className: string;
        studentId: string;
        studentName: string;
        studentNis: string;
        items: DisciplineRecord[];
      }
    >();

    for (const rec of disciplineRecords) {
      const stu = students.find((s) => s.id === rec.studentId);
      const cls = classes.find((c) => c.id === rec.classId);
      const studentName = stu?.name || 'Siswa Dihapus';
      const className = cls?.name || '—';
      const nameNorm = (stu?.name || rec.studentId || '').trim().toLowerCase();
      const classNorm = (cls?.name || rec.classId || '').trim().toLowerCase();
      const key = `${nameNorm}__${classNorm}__${rec.date}`;

      const existing = grouped.get(key);
      if (existing) {
        existing.items.push(rec);
      } else {
        grouped.set(key, {
          key,
          date: rec.date,
          classId: rec.classId,
          className,
          studentId: rec.studentId,
          studentName,
          studentNis: stu?.nis || '',
          items: [rec],
        });
      }
    }

    return Array.from(grouped.values()).map((g) => {
      const uniqueCategories: ViolationCategory[] = [];
      for (const item of g.items) {
        if (!uniqueCategories.includes(item.category)) {
          uniqueCategories.push(item.category);
        }
      }
      const primaryCategory = getHighestCategory(uniqueCategories);
      const rawPoints = g.items.reduce(
        (sum, item) => sum + Math.max(0, Number(item.points) || 0),
        0
      );
      const activePoints = g.items.reduce(
        (sum, item) =>
          sum + (item.followUpStatus === 'Selesai' ? 0 : Math.max(0, Number(item.points) || 0)),
        0
      );
      const descriptions = Array.from(
        new Set(g.items.map((item) => item.description?.trim()).filter(Boolean))
      );
      const reporters = Array.from(
        new Set(g.items.map((item) => item.reportedBy?.trim()).filter(Boolean))
      );
      const allSelesai = g.items.every((item) => item.followUpStatus === 'Selesai');
      const allBelum = g.items.every((item) => item.followUpStatus === 'Belum Ditindak');
      const mergedStatus: FollowUpStatus = allSelesai
        ? 'Selesai'
        : allBelum
        ? 'Belum Ditindak'
        : 'Dalam Pembinaan';
      const followUpActions = Array.from(
        new Set(g.items.map((item) => item.followUpAction?.trim()).filter(Boolean))
      );
      const followUpDates = g.items
        .map((item) => item.followUpDate?.trim())
        .filter(Boolean)
        .sort();
      const followUpBys = Array.from(
        new Set(g.items.map((item) => item.followUpBy?.trim()).filter(Boolean))
      );

      return {
        id: g.key,
        date: g.date,
        classId: g.classId,
        studentId: g.studentId,
        ruleId: g.items.map((item) => item.ruleId).filter(Boolean).join(','),
        violationName: combineViolationNames(g.items),
        category: primaryCategory,
        categories: uniqueCategories,
        categoryLabel: uniqueCategories.join(', '),
        points: allSelesai ? 0 : activePoints,
        rawPoints,
        isCompleted: allSelesai,
        description: descriptions.join(' · '),
        reportedBy: reporters.join(', ') || 'Guru Piket',
        followUpStatus: mergedStatus,
        followUpAction: followUpActions.join(' · '),
        followUpDate: followUpDates[followUpDates.length - 1] || '',
        followUpBy: followUpBys.join(', '),
        followUpAttachments: dedupeDisciplineAttachments(g.items),
        createdAt: g.items[0]?.createdAt || '',
        recordIds: g.items.map((item) => item.id),
        items: g.items,
        studentName: g.studentName,
        studentNis: g.studentNis,
        className: g.className,
      };
    });
  }, [disciplineRecords, students, classes]);

  const filteredRecords = useMemo(() => {
    const selectedStuNameNorm = selectedFilterStudent?.name.trim().toLowerCase() || '';
    const selectedStuClsNorm = selectedFilterStudent
      ? (classes.find((c) => c.id === selectedFilterStudent.classId)?.name || '—')
          .trim()
          .toLowerCase()
      : '';
    return mergedDisciplineRecords.filter((rec) => {
      const matchClass = matchesTieredClass(rec.classId);
      const matchCategory =
        categoryFilter === 'ALL' || rec.categories.includes(categoryFilter);
      const matchFollowUp =
        followUpFilter === 'ALL' || rec.followUpStatus === followUpFilter;
      const matchStudent =
        !selectedFilterStudent ||
        rec.studentId === selectedFilterStudent.id ||
        (rec.studentName.trim().toLowerCase() === selectedStuNameNorm &&
          rec.className.trim().toLowerCase() === selectedStuClsNorm);
      return matchClass && matchCategory && matchFollowUp && matchStudent;
    });
  }, [
    mergedDisciplineRecords,
    matchesTieredClass,
    categoryFilter,
    followUpFilter,
    selectedFilterStudent,
    classes,
  ]);

  const recapYearOptions = useMemo(() => {
    const set = new Set<string>([todayIso.slice(0, 4)]);
    for (const r of disciplineRecords) {
      const yr = r.date?.slice(0, 4);
      if (yr && /^\d{4}$/.test(yr)) set.add(yr);
    }
    return Array.from(set).sort((a, b) => b.localeCompare(a));
  }, [disciplineRecords, todayIso]);

  const dailyRecapRecords = useMemo(() => {
    const q = dailySearch.trim().toLowerCase();
    const list = filteredRecords.filter((r) => {
      if (recapDailyDate && r.date !== recapDailyDate) return false;
      if (!q) return true;
      return (
        r.studentName.toLowerCase().includes(q) ||
        (r.studentNis || '').toLowerCase().includes(q) ||
        r.className.toLowerCase().includes(q) ||
        r.violationName.toLowerCase().includes(q) ||
        r.categoryLabel.toLowerCase().includes(q) ||
        r.reportedBy.toLowerCase().includes(q) ||
        (r.description || '').toLowerCase().includes(q) ||
        r.followUpStatus.toLowerCase().includes(q)
      );
    });
    return [...list].sort((a, b) => b.date.localeCompare(a.date));
  }, [filteredRecords, recapDailyDate, dailySearch]);

  const dailyCategoryCounts = useMemo(() => {
    const selectedStuNameNorm = selectedFilterStudent?.name.trim().toLowerCase() || '';
    const selectedStuClsNorm = selectedFilterStudent
      ? (classes.find((c) => c.id === selectedFilterStudent.classId)?.name || '—')
          .trim()
          .toLowerCase()
      : '';
    let all = 0;
    let ringan = 0;
    let sedang = 0;
    let berat = 0;
    for (const rec of mergedDisciplineRecords) {
      if (!matchesTieredClass(rec.classId)) continue;
      if (
        selectedFilterStudent &&
        rec.studentId !== selectedFilterStudent.id &&
        !(
          rec.studentName.trim().toLowerCase() === selectedStuNameNorm &&
          rec.className.trim().toLowerCase() === selectedStuClsNorm
        )
      ) {
        continue;
      }
      if (recapDailyDate && rec.date !== recapDailyDate) continue;
      all += 1;
      if (rec.categories.includes('Ringan')) ringan += 1;
      if (rec.categories.includes('Sedang')) sedang += 1;
      if (rec.categories.includes('Berat')) berat += 1;
    }
    return { all, ringan, sedang, berat };
  }, [
    mergedDisciplineRecords,
    matchesTieredClass,
    selectedFilterStudent,
    classes,
    recapDailyDate,
  ]);

  const monthlyRecapRecords = useMemo(() => {
    const q = monthlySearch.trim().toLowerCase();
    return filteredRecords.filter((r) => {
      if (!r.date.startsWith(recapMonth)) return false;
      if (!q) return true;
      return (
        r.studentName.toLowerCase().includes(q) ||
        (r.studentNis || '').toLowerCase().includes(q) ||
        r.className.toLowerCase().includes(q) ||
        r.violationName.toLowerCase().includes(q) ||
        r.categoryLabel.toLowerCase().includes(q) ||
        r.reportedBy.toLowerCase().includes(q) ||
        (r.description || '').toLowerCase().includes(q) ||
        r.followUpStatus.toLowerCase().includes(q)
      );
    });
  }, [filteredRecords, recapMonth, monthlySearch]);

  const monthlyCategoryCounts = useMemo(() => {
    const selectedStuNameNorm = selectedFilterStudent?.name.trim().toLowerCase() || '';
    const selectedStuClsNorm = selectedFilterStudent
      ? (classes.find((c) => c.id === selectedFilterStudent.classId)?.name || '—')
          .trim()
          .toLowerCase()
      : '';
    let all = 0;
    let ringan = 0;
    let sedang = 0;
    let berat = 0;
    for (const rec of mergedDisciplineRecords) {
      if (!matchesTieredClass(rec.classId)) continue;
      if (
        selectedFilterStudent &&
        rec.studentId !== selectedFilterStudent.id &&
        !(
          rec.studentName.trim().toLowerCase() === selectedStuNameNorm &&
          rec.className.trim().toLowerCase() === selectedStuClsNorm
        )
      ) {
        continue;
      }
      if (!rec.date.startsWith(recapMonth)) continue;
      all += 1;
      if (rec.categories.includes('Ringan')) ringan += 1;
      if (rec.categories.includes('Sedang')) sedang += 1;
      if (rec.categories.includes('Berat')) berat += 1;
    }
    return { all, ringan, sedang, berat };
  }, [
    mergedDisciplineRecords,
    matchesTieredClass,
    selectedFilterStudent,
    classes,
    recapMonth,
  ]);

  const yearlyRecapRecords = useMemo(() => {
    const q = yearlySearch.trim().toLowerCase();
    return filteredRecords.filter((r) => {
      if (!r.date.startsWith(`${recapYear}-`)) return false;
      if (yearlyPeriod !== 'all') {
        const monthNum = Number(r.date.slice(5, 7));
        if (yearlyPeriod === 'sem1' && (monthNum < 7 || monthNum > 12)) return false;
        if (yearlyPeriod === 'sem2' && (monthNum < 1 || monthNum > 6)) return false;
      }
      if (!q) return true;
      return (
        r.studentName.toLowerCase().includes(q) ||
        (r.studentNis || '').toLowerCase().includes(q) ||
        r.className.toLowerCase().includes(q) ||
        r.violationName.toLowerCase().includes(q) ||
        r.categoryLabel.toLowerCase().includes(q) ||
        r.reportedBy.toLowerCase().includes(q) ||
        (r.description || '').toLowerCase().includes(q) ||
        r.followUpStatus.toLowerCase().includes(q)
      );
    });
  }, [filteredRecords, recapYear, yearlyPeriod, yearlySearch]);

  const yearlyCategoryCounts = useMemo(() => {
    const selectedStuNameNorm = selectedFilterStudent?.name.trim().toLowerCase() || '';
    const selectedStuClsNorm = selectedFilterStudent
      ? (classes.find((c) => c.id === selectedFilterStudent.classId)?.name || '—')
          .trim()
          .toLowerCase()
      : '';
    let all = 0;
    let ringan = 0;
    let sedang = 0;
    let berat = 0;
    for (const rec of mergedDisciplineRecords) {
      if (!matchesTieredClass(rec.classId)) continue;
      if (
        selectedFilterStudent &&
        rec.studentId !== selectedFilterStudent.id &&
        !(
          rec.studentName.trim().toLowerCase() === selectedStuNameNorm &&
          rec.className.trim().toLowerCase() === selectedStuClsNorm
        )
      ) {
        continue;
      }
      if (!rec.date.startsWith(`${recapYear}-`)) continue;
      if (yearlyPeriod !== 'all') {
        const monthNum = Number(rec.date.slice(5, 7));
        if (yearlyPeriod === 'sem1' && (monthNum < 7 || monthNum > 12)) continue;
        if (yearlyPeriod === 'sem2' && (monthNum < 1 || monthNum > 6)) continue;
      }
      all += 1;
      if (rec.categories.includes('Ringan')) ringan += 1;
      if (rec.categories.includes('Sedang')) sedang += 1;
      if (rec.categories.includes('Berat')) berat += 1;
    }
    return { all, ringan, sedang, berat };
  }, [
    mergedDisciplineRecords,
    matchesTieredClass,
    selectedFilterStudent,
    classes,
    recapYear,
    yearlyPeriod,
  ]);

  const aggregateStudentViolations = useMemo(() => {
    return (records: MergedDisciplineRecord[]) => {
      const grouped = new Map<
        string,
        {
          studentId: string;
          studentName: string;
          className: string;
          ringan: number;
          sedang: number;
          berat: number;
          count: number;
          points: number;
          allCompleted: boolean;
          latestDate: string;
          details: string[];
          records: MergedDisciplineRecord[];
        }
      >();

      for (const rec of records) {
        const key = `${rec.studentName.trim().toLowerCase()}__${rec.className.trim().toLowerCase()}`;
        const existing = grouped.get(key) || {
          studentId: rec.studentId,
          studentName: rec.studentName,
          className: rec.className,
          ringan: 0,
          sedang: 0,
          berat: 0,
          count: 0,
          points: 0,
          allCompleted: true,
          latestDate: rec.date,
          details: [],
          records: [],
        };
        if (!rec.isCompleted) {
          existing.allCompleted = false;
          if (rec.category === 'Ringan') existing.ringan += 1;
          else if (rec.category === 'Sedang') existing.sedang += 1;
          else if (rec.category === 'Berat') existing.berat += 1;
          existing.count += 1;
          existing.points += rec.points;
        }
        if (rec.date > existing.latestDate) existing.latestDate = rec.date;
        existing.details.push(
          rec.isCompleted
            ? `${rec.date}: ${rec.violationName} (Selesai · Terkunci - 0 pt)`
            : `${rec.date}: ${rec.violationName}${rec.description ? ` — ${rec.description}` : ''} (+${rec.points} pt)`
        );
        existing.records.push(rec);
        grouped.set(key, existing);
      }

      for (const item of grouped.values()) {
        item.records.sort((a, b) => b.date.localeCompare(a.date));
      }

      return Array.from(grouped.values()).sort(
        (a, b) => b.points - a.points || b.count - a.count || a.studentName.localeCompare(b.studentName, 'id')
      );
    };
  }, []);

  const monthlyRecapRows = useMemo(
    () => aggregateStudentViolations(monthlyRecapRecords),
    [aggregateStudentViolations, monthlyRecapRecords]
  );

  const yearlyRecapRows = useMemo(
    () => aggregateStudentViolations(yearlyRecapRecords),
    [aggregateStudentViolations, yearlyRecapRecords]
  );

  // Summary metrics scoped by class filter (catatan Selesai terkunci tidak dihitung lagi)
  const classScopedRecords = useMemo(
    () => mergedDisciplineRecords.filter((r) => matchesTieredClass(r.classId)),
    [mergedDisciplineRecords, matchesTieredClass]
  );

  const totalViolations = classScopedRecords.filter((r) => !r.isCompleted).length;
  const pendingFollowUpCount = classScopedRecords.filter(
    (r) => r.followUpStatus === 'Belum Ditindak'
  ).length;
  const handledFollowUpCount = classScopedRecords.filter(
    (r) => r.followUpStatus === 'Dalam Pembinaan' || r.followUpStatus === 'Selesai'
  ).length;
  const totalPointsRecorded = classScopedRecords.reduce((acc, r) => acc + r.points, 0);

  // Student points accumulation table (catatan Selesai terkunci tidak dihitung lagi, nama siswa tetap tampil)
  const studentPointRows = useMemo(() => {
    const activeStudents = students.filter((s) => {
      if (s.status !== 'Aktif') return false;
      if (!matchesTieredClass(s.classId)) return false;
      if (effectiveFilterStudentId !== 'ALL' && s.id !== effectiveFilterStudentId) return false;
      return true;
    });

    return activeStudents
      .map((stu) => {
        const clsName = classes.find((c) => c.id === stu.classId)?.name || '—';
        const stuNameNorm = stu.name.trim().toLowerCase();
        const clsNameNorm = clsName.trim().toLowerCase();
        const stuRecs = mergedDisciplineRecords.filter(
          (r) =>
            !r.isCompleted &&
            (r.studentId === stu.id ||
              (r.studentName.trim().toLowerCase() === stuNameNorm &&
                r.className.trim().toLowerCase() === clsNameNorm))
        );
        const ringanCount = stuRecs.filter((r) => r.category === 'Ringan').length;
        const sedangCount = stuRecs.filter((r) => r.category === 'Sedang').length;
        const beratCount = stuRecs.filter((r) => r.category === 'Berat').length;
        const totalPoints = stuRecs.reduce((sum, r) => sum + r.points, 0);
        return {
          student: stu,
          className: clsName,
          ringanCount,
          sedangCount,
          beratCount,
          violationCount: stuRecs.length,
          totalPoints,
        };
      })
      .sort((a, b) => b.totalPoints - a.totalPoints || a.student.name.localeCompare(b.student.name));
  }, [students, classes, mergedDisciplineRecords, matchesTieredClass, effectiveFilterStudentId]);

  const pointTierCounts = useMemo(() => {
    let safe = 0;
    let wali = 0;
    let bk = 0;
    let berat = 0;
    let clean = 0;
    for (const row of studentPointRows) {
      if (row.totalPoints === 0) clean += 1;
      if (row.totalPoints <= 15) safe += 1;
      else if (row.totalPoints <= 40) wali += 1;
      else if (row.totalPoints <= 75) bk += 1;
      else berat += 1;
    }
    return {
      all: studentPointRows.length,
      clean,
      flagged: studentPointRows.length - clean,
      safe,
      wali,
      bk,
      berat,
    };
  }, [studentPointRows]);

  const displayedPointRows = useMemo(() => {
    const q = pointSearch.trim().toLowerCase();
    return studentPointRows.filter((row) => {
      const matchTier =
        pointTierFilter === 'ALL'
          ? true
          : pointTierFilter === 'safe'
          ? row.totalPoints <= 15
          : pointTierFilter === 'wali'
          ? row.totalPoints >= 16 && row.totalPoints <= 40
          : pointTierFilter === 'bk'
          ? row.totalPoints >= 41 && row.totalPoints <= 75
          : row.totalPoints > 75;
      if (!matchTier) return false;
      if (!q) return true;
      return (
        row.student.name.toLowerCase().includes(q) ||
        (row.student.nis || '').toLowerCase().includes(q) ||
        (row.student.nisn || '').toLowerCase().includes(q) ||
        row.className.toLowerCase().includes(q)
      );
    });
  }, [studentPointRows, pointTierFilter, pointSearch]);

  async function handleCreateRecord(e: React.FormEvent) {
    e.preventDefault();
    if (!effectiveRecGradeLevel || !effectiveClassId || !effectiveStudentId || selectedRules.length === 0) {
      setRecError('Pilih kelas tingkat, kelas, siswa, dan minimal 1 jenis pelanggaran terlebih dahulu.');
      return;
    }
    setRecSaving(true);
    setRecError('');
    setRecNotice('');
    try {
      const cls = classes.find((c) => c.id === effectiveClassId);
      const countSaved = selectedRules.length;
      const totalPtsSaved = totalSelectedPoints;
      await api.createDisciplineRecord({
        date: recDate,
        classId: effectiveClassId,
        studentId: effectiveStudentId,
        ruleIds: selectedRules.map((r) => r.id),
        description: recDescription,
        reportedBy: recReporter.trim() || cls?.homeroomTeacher || 'Guru Piket',
      });
      setRecStudentId('');
      setSelectedRuleIds([]);
      setRecDescription('');
      setRecNotice(
        countSaved > 1
          ? `Berhasil menyimpan ${countSaved} catatan pelanggaran siswa (+${totalPtsSaved} point kedisiplinan).`
          : `Catatan pelanggaran (+${totalPtsSaved} point) berhasil disimpan.`
      );
      await onRefresh();
    } catch (err) {
      setRecError(err instanceof Error ? err.message : 'Gagal menyimpan catatan pelanggaran.');
    } finally {
      setRecSaving(false);
    }
  }

  async function handleDeleteRecord(rec: MergedDisciplineRecord) {
    setDeletingRecordId(rec.id);
    setRecError('');
    try {
      for (const targetId of rec.recordIds) {
        await api.deleteDisciplineRecord(targetId);
      }
      if (activeFollowUpId === rec.id) setActiveFollowUpId(null);
      setConfirmDeleteRecordId(null);
      setRecNotice(
        rec.recordIds.length > 1
          ? `Berhasil menghapus ${rec.recordIds.length} catatan pelanggaran tergabung.`
          : 'Catatan pelanggaran berhasil dihapus.'
      );
      await onRefresh();
    } catch (err) {
      setRecNotice('');
      setRecError(err instanceof Error ? err.message : 'Gagal menghapus catatan pelanggaran.');
    } finally {
      setDeletingRecordId(null);
    }
  }

  async function handleDeleteAllRecords() {
    setDeletingAllRecords(true);
    setRecError('');
    setRecNotice('');
    setRecListNotice('');
    try {
      const res = await api.deleteAllDisciplineRecords();
      setConfirmDeleteAllRecords(false);
      setConfirmDeleteRecordId(null);
      setActiveFollowUpId(null);
      await onRefresh();
      setRecListTone('success');
      setRecListNotice(
        res.deletedCount > 0
          ? `Berhasil menghapus semua (${res.deletedCount}) catatan pelanggaran siswa.`
          : 'Tidak ada catatan pelanggaran yang dihapus.'
      );
    } catch (err) {
      setRecListTone('error');
      setRecListNotice(
        err instanceof Error ? err.message : 'Gagal menghapus semua daftar pelanggaran.'
      );
    } finally {
      setDeletingAllRecords(false);
    }
  }

  function startCreateRule() {
    setEditingRuleId(null);
    setRuleCode(`P-${String(violationRules.length + 1).padStart(2, '0')}`);
    setRuleName('');
    setRuleCategory('Ringan');
    setRulePoints(5);
    setRuleSanction('');
    setShowRuleForm(true);
  }

  function startEditRule(rule: ViolationRule) {
    setEditingRuleId(rule.id);
    setRuleCode(rule.code);
    setRuleName(rule.name);
    setRuleCategory(rule.category);
    setRulePoints(rule.points);
    setRuleSanction(rule.sanctionGuide);
    setShowRuleForm(true);
  }

  async function handleSaveRule(e: React.FormEvent) {
    e.preventDefault();
    if (!ruleName.trim()) return;
    setRuleSaving(true);
    try {
      if (editingRuleId) {
        await api.updateViolationRule(editingRuleId, {
          code: ruleCode,
          name: ruleName,
          category: ruleCategory,
          points: rulePoints,
          sanctionGuide: ruleSanction,
        });
      } else {
        await api.createViolationRule({
          code: ruleCode,
          name: ruleName,
          category: ruleCategory,
          points: rulePoints,
          sanctionGuide: ruleSanction,
        });
      }
      setShowRuleForm(false);
      setEditingRuleId(null);
      await onRefresh();
    } finally {
      setRuleSaving(false);
    }
  }

  async function handleDeleteRule(id: string) {
    setDeletingRuleId(id);
    try {
      await api.deleteViolationRule(id);
      if (editingRuleId === id) {
        setShowRuleForm(false);
        setEditingRuleId(null);
      }
      setConfirmDeleteRuleId(null);
      await onRefresh();
    } finally {
      setDeletingRuleId(null);
    }
  }

  async function handleDeleteAllRules() {
    setDeletingAllRules(true);
    setRuleImportNotice('');
    try {
      const res = await api.deleteAllViolationRules();
      setConfirmDeleteAllRules(false);
      setConfirmDeleteRuleId(null);
      setShowRuleForm(false);
      setEditingRuleId(null);
      await onRefresh();
      setRuleImportTone('success');
      setRuleImportNotice(
        res.deletedCount > 0
          ? `Berhasil menghapus semua (${res.deletedCount}) kategori & jenis pelanggaran.`
          : 'Tidak ada kategori pelanggaran yang dihapus.'
      );
    } catch (err) {
      setRuleImportTone('warning');
      setRuleImportNotice(
        err instanceof Error ? err.message : 'Gagal menghapus semua kategori pelanggaran.'
      );
    } finally {
      setDeletingAllRules(false);
    }
  }

  function handleDownloadRuleTemplate() {
    const nextNum = violationRules.length + 1;
    const sampleRows = [
      {
        Kode: `P-${String(nextNum).padStart(2, '0')}`,
        Kategori: 'Ringan',
        'Jenis Pelanggaran': 'Terlambat masuk kelas lebih dari 10 menit',
        'Bobot Point': 5,
        'Pedoman Tindak Lanjut': 'Teguran lisan & catatan guru piket',
      },
      {
        Kode: `P-${String(nextNum + 1).padStart(2, '0')}`,
        Kategori: 'Sedang',
        'Jenis Pelanggaran': 'Tidak mengikuti upacara bendera tanpa keterangan',
        'Bobot Point': 15,
        'Pedoman Tindak Lanjut': 'Pembinaan wali kelas & surat pernyataan',
      },
      {
        Kode: `P-${String(nextNum + 2).padStart(2, '0')}`,
        Kategori: 'Berat',
        'Jenis Pelanggaran': 'Merusak fasilitas atau inventaris sekolah dengan sengaja',
        'Bobot Point': 40,
        'Pedoman Tindak Lanjut': 'Pemanggilan orang tua & penggantian kerusakan',
      },
    ];
    const ws = XLSX.utils.json_to_sheet(sampleRows);
    ws['!cols'] = [
      { wch: 10 },
      { wch: 14 },
      { wch: 46 },
      { wch: 14 },
      { wch: 44 },
    ];
    const wb = XLSX.utils.book_new();
    XLSX.utils.book_append_sheet(wb, ws, 'Template Kategori Pelanggaran');
    XLSX.writeFile(wb, 'template-kategori-pelanggaran.xlsx');
  }

  async function handleImportRulesExcel(e: React.ChangeEvent<HTMLInputElement>) {
    const file = e.target.files?.[0];
    e.target.value = '';
    if (!file) return;

    const ext = file.name.split('.').pop()?.toLowerCase() || '';
    if (!['xlsx', 'xls', 'csv'].includes(ext)) {
      setRuleImportTone('warning');
      setRuleImportNotice('Format file harus berupa Excel (.xlsx, .xls) atau CSV (.csv).');
      return;
    }

    if (file.size > 5 * 1024 * 1024) {
      setRuleImportTone('warning');
      setRuleImportNotice('Ukuran file maksimal 5 MB.');
      return;
    }

    setImportingRules(true);
    setRuleImportNotice('');
    try {
      const buffer = await file.arrayBuffer();
      const workbook = XLSX.read(buffer, { type: 'array' });
      const firstSheet = workbook.SheetNames[0];
      if (!firstSheet) {
        setRuleImportTone('warning');
        setRuleImportNotice('File Excel tidak memiliki lembar kerja (sheet).');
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
      let colCode = -1;
      let colCategory = -1;
      let colName = -1;
      let colPoints = -1;
      let colSanction = -1;

      const scanLimit = Math.min(rows.length, 15);
      for (let i = 0; i < scanLimit; i++) {
        const row = rows[i];
        if (!Array.isArray(row)) continue;
        const headers = row.map(norm);

        const nameIdx = headers.findIndex(
          (h) =>
            h === 'jenis pelanggaran' ||
            h === 'nama pelanggaran' ||
            h === 'pelanggaran' ||
            h === 'nama aturan' ||
            h === 'aturan' ||
            h === 'uraian pelanggaran' ||
            h === 'name'
        );

        if (nameIdx !== -1) {
          headerIdx = i;
          colName = nameIdx;
          colCode = headers.findIndex(
            (h) =>
              h === 'kode' ||
              h === 'kode aturan' ||
              h === 'kode pelanggaran' ||
              h === 'code'
          );
          colCategory = headers.findIndex(
            (h) =>
              h === 'kategori' ||
              h === 'kategori pelanggaran' ||
              h === 'tingkat' ||
              h === 'level' ||
              h === 'category'
          );
          colPoints = headers.findIndex(
            (h) =>
              h === 'bobot point' ||
              h === 'bobot poin' ||
              h === 'poin' ||
              h === 'point' ||
              h === 'bobot' ||
              h === 'skor' ||
              h === 'nilai poin' ||
              h === 'points'
          );
          colSanction = headers.findIndex(
            (h) =>
              h === 'pedoman tindak lanjut' ||
              h === 'pedoman sanksi' ||
              h === 'tindak lanjut' ||
              h === 'sanksi' ||
              h === 'pedoman' ||
              h === 'keterangan' ||
              h === 'sanction'
          );
          break;
        }
      }

      if (headerIdx === -1 || colName === -1) {
        setRuleImportTone('warning');
        setRuleImportNotice(
          'Header kolom tidak dikenali. Pastikan file Excel memiliki kolom "Jenis Pelanggaran" (atau "Nama Pelanggaran"). Gunakan Template Excel sebagai acuan.'
        );
        return;
      }

      const records: Array<Omit<ViolationRule, 'id'>> = [];
      let skippedCount = 0;

      for (let i = headerIdx + 1; i < rows.length; i++) {
        const row = rows[i];
        if (!Array.isArray(row)) continue;

        const rawName = String(row[colName] ?? '').trim();
        const rawCode = colCode !== -1 ? String(row[colCode] ?? '').trim() : '';
        const rawCat = colCategory !== -1 ? norm(row[colCategory]) : '';
        const rawPointsVal = colPoints !== -1 ? row[colPoints] : '';
        const rawSanction = colSanction !== -1 ? String(row[colSanction] ?? '').trim() : '';

        if (!rawName && !rawCode && !rawCat && !String(rawPointsVal ?? '').trim()) {
          continue;
        }
        if (!rawName) {
          skippedCount += 1;
          continue;
        }

        const parsedCategory: ViolationCategory = rawCat.includes('berat')
          ? 'Berat'
          : rawCat.includes('sedang')
          ? 'Sedang'
          : 'Ringan';

        const numericPoints = Number(String(rawPointsVal ?? '').replace(/[^\d.-]/g, ''));
        const defaultPoints =
          parsedCategory === 'Berat' ? 30 : parsedCategory === 'Sedang' ? 15 : 5;
        const parsedPoints =
          String(rawPointsVal ?? '').trim() !== '' && Number.isFinite(numericPoints)
            ? Math.max(0, Math.round(numericPoints))
            : defaultPoints;

        records.push({
          code: rawCode,
          name: rawName,
          category: parsedCategory,
          points: parsedPoints,
          sanctionGuide: rawSanction || 'Teguran dan pembinaan wali kelas',
        });
      }

      if (records.length === 0) {
        setRuleImportTone('warning');
        setRuleImportNotice(
          `Tidak ditemukan baris data kategori pelanggaran yang valid pada file "${file.name}"${
            skippedCount > 0 ? ` (${skippedCount} baris dilewati karena Nama/Jenis Pelanggaran kosong)` : ''
          }.`
        );
        return;
      }

      const result = await api.importViolationRulesBulk(records);
      await onRefresh();
      setRuleImportTone('success');
      setRuleImportNotice(
        `Berhasil mengimpor ${result.total} jenis pelanggaran (${result.createdCount} baru, ${result.updatedCount} diperbarui${
          skippedCount > 0 ? `, ${skippedCount} baris dilewati` : ''
        }).`
      );
    } catch (err) {
      setRuleImportTone('warning');
      setRuleImportNotice(
        err instanceof Error
          ? err.message
          : 'Gagal membaca file Excel. Pastikan format file .xlsx, .xls, atau .csv valid.'
      );
    } finally {
      setImportingRules(false);
    }
  }

  function parseExcelDateToIso(raw: unknown): string {
    if (raw instanceof Date && Number.isFinite(raw.getTime())) {
      const y = raw.getFullYear();
      const m = String(raw.getMonth() + 1).padStart(2, '0');
      const d = String(raw.getDate()).padStart(2, '0');
      return `${y}-${m}-${d}`;
    }
    if (typeof raw === 'number' && Number.isFinite(raw) && raw > 20000 && raw < 80000) {
      const utcMs = Math.round((raw - 25569) * 86400 * 1000);
      const dt = new Date(utcMs);
      const y = dt.getUTCFullYear();
      const m = String(dt.getUTCMonth() + 1).padStart(2, '0');
      const d = String(dt.getUTCDate()).padStart(2, '0');
      return `${y}-${m}-${d}`;
    }
    const str = String(raw ?? '').trim();
    if (!str) return getTodayIso();
    const isoMatch = str.match(/^(\d{4})[\/\-](\d{1,2})[\/\-](\d{1,2})/);
    if (isoMatch) {
      return `${isoMatch[1]}-${isoMatch[2].padStart(2, '0')}-${isoMatch[3].padStart(2, '0')}`;
    }
    const idMatch = str.match(/^(\d{1,2})[\/\-](\d{1,2})[\/\-](\d{4})/);
    if (idMatch) {
      return `${idMatch[3]}-${idMatch[2].padStart(2, '0')}-${idMatch[1].padStart(2, '0')}`;
    }
    return getTodayIso();
  }

  function handleDownloadRecordsTemplate() {
    const sampleStudent1 = students[0];
    const sampleClass1 = sampleStudent1
      ? classes.find((c) => c.id === sampleStudent1.classId)
      : classes[0];
    const sampleStudent2 = students[1] || students[0];
    const sampleClass2 = sampleStudent2
      ? classes.find((c) => c.id === sampleStudent2.classId)
      : classes[0];
    const sampleRule1 = violationRules[0];
    const sampleRule2 = violationRules[1] || violationRules[0];
    const todayVal = getTodayIso();

    const sampleRows = [
      {
        Tanggal: todayVal,
        Kelas: sampleClass1?.name || '7A',
        NIS: sampleStudent1?.nis || '',
        'Nama Siswa': sampleStudent1?.name || 'Contoh Nama Siswa',
        'Kode Pelanggaran': sampleRule1?.code || 'P-01',
        'Jenis Pelanggaran': sampleRule1?.name || 'Terlambat masuk kelas lebih dari 10 menit',
        Kategori: sampleRule1?.category || 'Ringan',
        Poin: sampleRule1?.points ?? 5,
        Keterangan: 'Datang terlambat saat jam pertama',
        Pelapor: sampleClass1?.homeroomTeacher || 'Guru Piket',
        'Status Tindak Lanjut': 'Belum Ditindak',
        'Tindak Lanjut': '',
      },
      {
        Tanggal: todayVal,
        Kelas: sampleClass2?.name || '7A',
        NIS: sampleStudent2?.nis || '',
        'Nama Siswa': sampleStudent2?.name || 'Contoh Nama Siswa 2',
        'Kode Pelanggaran': sampleRule2?.code || 'P-02',
        'Jenis Pelanggaran': sampleRule2?.name || 'Atribut seragam tidak lengkap',
        Kategori: sampleRule2?.category || 'Ringan',
        Poin: sampleRule2?.points ?? 5,
        Keterangan: 'Tidak memakai dasi saat upacara',
        Pelapor: sampleClass2?.homeroomTeacher || 'Guru Piket',
        'Status Tindak Lanjut': 'Dalam Pembinaan',
        'Tindak Lanjut': 'Teguran lisan dan pencatatan di buku piket',
      },
    ];
    const ws = XLSX.utils.json_to_sheet(sampleRows);
    ws['!cols'] = [
      { wch: 13 },
      { wch: 12 },
      { wch: 13 },
      { wch: 26 },
      { wch: 16 },
      { wch: 38 },
      { wch: 12 },
      { wch: 8 },
      { wch: 32 },
      { wch: 22 },
      { wch: 20 },
      { wch: 34 },
    ];
    const wb = XLSX.utils.book_new();
    XLSX.utils.book_append_sheet(wb, ws, 'Template Catat Pelanggaran');
    XLSX.writeFile(wb, 'template-catat-pelanggaran-siswa.xlsx');
  }

  async function handleImportRecordsExcel(e: React.ChangeEvent<HTMLInputElement>) {
    const file = e.target.files?.[0];
    e.target.value = '';
    if (!file) return;

    const ext = file.name.split('.').pop()?.toLowerCase() || '';
    if (!['xlsx', 'xls', 'csv'].includes(ext)) {
      setRecImportTone('warning');
      setRecImportNotice('Format file harus berupa Excel (.xlsx, .xls) atau CSV (.csv).');
      return;
    }
    if (file.size > 5 * 1024 * 1024) {
      setRecImportTone('warning');
      setRecImportNotice('Ukuran file maksimal 5 MB.');
      return;
    }

    setImportingRecords(true);
    setRecImportNotice('');
    setRecError('');
    setRecNotice('');
    try {
      const buffer = await file.arrayBuffer();
      const workbook = XLSX.read(buffer, { type: 'array' });
      const firstSheet = workbook.SheetNames[0];
      if (!firstSheet) {
        setRecImportTone('warning');
        setRecImportNotice('File Excel tidak memiliki lembar kerja (sheet).');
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
      let colDate = -1;
      let colClass = -1;
      let colNis = -1;
      let colStudent = -1;
      let colRuleCode = -1;
      let colViolation = -1;
      let colCategory = -1;
      let colPoints = -1;
      let colDesc = -1;
      let colReporter = -1;
      let colStatus = -1;
      let colAction = -1;

      const scanLimit = Math.min(rows.length, 15);
      for (let i = 0; i < scanLimit; i++) {
        const row = rows[i];
        if (!Array.isArray(row)) continue;
        const headers = row.map(norm);

        const sIdx = headers.findIndex(
          (h) =>
            h === 'nama siswa' ||
            h === 'siswa' ||
            h === 'nama peserta didik' ||
            h === 'peserta didik' ||
            h === 'nama' ||
            h === 'student' ||
            h === 'student name'
        );
        const nisIdx = headers.findIndex((h) => h === 'nis' || h === 'nisn' || h === 'nis / nisn');
        const vIdx = headers.findIndex(
          (h) =>
            h === 'jenis pelanggaran' ||
            h === 'nama pelanggaran' ||
            h === 'pelanggaran' ||
            h === 'uraian pelanggaran' ||
            h === 'bentuk pelanggaran' ||
            h === 'violation'
        );
        const rcIdx = headers.findIndex(
          (h) =>
            h === 'kode pelanggaran' ||
            h === 'kode aturan' ||
            h === 'kode' ||
            h === 'code'
        );

        if ((sIdx !== -1 || nisIdx !== -1) && (vIdx !== -1 || rcIdx !== -1)) {
          headerIdx = i;
          colStudent = sIdx;
          colNis = nisIdx;
          colViolation = vIdx;
          colRuleCode = rcIdx;
          colDate = headers.findIndex(
            (h) => h === 'tanggal' || h === 'tgl' || h === 'tanggal kejadian' || h === 'date'
          );
          colClass = headers.findIndex(
            (h) => h === 'kelas' || h === 'nama kelas' || h === 'rombel' || h === 'class'
          );
          colCategory = headers.findIndex(
            (h) => h === 'kategori' || h === 'kategori pelanggaran' || h === 'tingkat' || h === 'category'
          );
          colPoints = headers.findIndex(
            (h) =>
              h === 'poin' ||
              h === 'point' ||
              h === 'bobot poin' ||
              h === 'bobot point' ||
              h === 'bobot' ||
              h === 'skor' ||
              h === 'nilai poin' ||
              h === 'points'
          );
          colDesc = headers.findIndex(
            (h) =>
              h === 'keterangan' ||
              h === 'kronologi' ||
              h === 'deskripsi' ||
              h === 'catatan' ||
              h === 'uraian' ||
              h === 'description'
          );
          colReporter = headers.findIndex(
            (h) =>
              h === 'pelapor' ||
              h === 'dicatat oleh' ||
              h === 'pencatat' ||
              h === 'guru' ||
              h === 'petugas' ||
              h === 'reported by'
          );
          colStatus = headers.findIndex(
            (h) => h === 'status tindak lanjut' || h === 'status' || h === 'follow up status'
          );
          colAction = headers.findIndex(
            (h) =>
              h === 'tindak lanjut' ||
              h === 'tindakan' ||
              h === 'pembinaan' ||
              h === 'sanksi' ||
              h === 'follow up'
          );
          break;
        }
      }

      if (headerIdx === -1) {
        setRecImportTone('warning');
        setRecImportNotice(
          'Header kolom tidak dikenali. Pastikan file Excel memiliki kolom "Nama Siswa" (atau "NIS") dan "Jenis Pelanggaran" (atau "Kode Pelanggaran"). Gunakan Template Excel sebagai acuan.'
        );
        return;
      }

      const records: Array<{
        date: string;
        className: string;
        nis: string;
        studentName: string;
        ruleCode: string;
        violationName: string;
        category?: ViolationCategory;
        points?: number;
        description: string;
        reportedBy: string;
        followUpStatus: FollowUpStatus;
        followUpAction: string;
      }> = [];
      let emptyKeySkipped = 0;

      for (let i = headerIdx + 1; i < rows.length; i++) {
        const row = rows[i];
        if (!Array.isArray(row)) continue;

        const rawStudentName = colStudent !== -1 ? String(row[colStudent] ?? '').trim() : '';
        const rawNis = colNis !== -1 ? String(row[colNis] ?? '').trim() : '';
        const rawRuleCode = colRuleCode !== -1 ? String(row[colRuleCode] ?? '').trim() : '';
        const rawViolation = colViolation !== -1 ? String(row[colViolation] ?? '').trim() : '';
        const rawClass = colClass !== -1 ? String(row[colClass] ?? '').trim() : '';

        if (!rawStudentName && !rawNis && !rawRuleCode && !rawViolation && !rawClass) {
          continue;
        }
        if ((!rawStudentName && !rawNis) || (!rawViolation && !rawRuleCode)) {
          emptyKeySkipped += 1;
          continue;
        }

        const rawCat = colCategory !== -1 ? norm(row[colCategory]) : '';
        const parsedCategory: ViolationCategory | undefined = rawCat.includes('berat')
          ? 'Berat'
          : rawCat.includes('sedang')
          ? 'Sedang'
          : rawCat.includes('ringan')
          ? 'Ringan'
          : undefined;

        const rawPointsVal = colPoints !== -1 ? row[colPoints] : '';
        const numericPts = Number(String(rawPointsVal ?? '').replace(/[^\d.-]/g, ''));
        const parsedPoints =
          String(rawPointsVal ?? '').trim() !== '' && Number.isFinite(numericPts)
            ? Math.max(0, Math.round(numericPts))
            : undefined;

        const rawStatus = colStatus !== -1 ? norm(row[colStatus]) : '';
        const parsedStatus: FollowUpStatus = rawStatus.includes('selesai')
          ? 'Selesai'
          : rawStatus.includes('pembinaan') || rawStatus.includes('proses') || rawStatus.includes('dalam')
          ? 'Dalam Pembinaan'
          : 'Belum Ditindak';

        records.push({
          date: colDate !== -1 ? parseExcelDateToIso(row[colDate]) : getTodayIso(),
          className: rawClass,
          nis: rawNis,
          studentName: rawStudentName,
          ruleCode: rawRuleCode,
          violationName: rawViolation,
          category: parsedCategory,
          points: parsedPoints,
          description: colDesc !== -1 ? String(row[colDesc] ?? '').trim() : '',
          reportedBy: colReporter !== -1 ? String(row[colReporter] ?? '').trim() : '',
          followUpStatus: parsedStatus,
          followUpAction: colAction !== -1 ? String(row[colAction] ?? '').trim() : '',
        });
      }

      if (records.length === 0) {
        setRecImportTone('warning');
        setRecImportNotice(
          `Tidak ditemukan baris catatan pelanggaran yang valid pada file "${file.name}"${
            emptyKeySkipped > 0 ? ` (${emptyKeySkipped} baris dilewati karena siswa/jenis pelanggaran kosong)` : ''
          }.`
        );
        return;
      }

      const result = await api.importDisciplineRecordsBulk(records);
      await onRefresh();
      const totalSkipped = (result.skippedCount || 0) + emptyKeySkipped;
      const reasonText =
        result.skippedReasons && result.skippedReasons.length > 0
          ? ` — ${result.skippedReasons.join('; ')}`
          : '';
      setRecImportTone(totalSkipped > 0 ? 'warning' : 'success');
      setRecImportNotice(
        `Berhasil mengimpor ${result.createdCount} catatan pelanggaran (+${result.totalPoints} poin)${
          totalSkipped > 0 ? `, ${totalSkipped} baris dilewati${reasonText}` : '.'
        }`
      );
    } catch (err) {
      setRecImportTone('warning');
      setRecImportNotice(
        err instanceof Error
          ? err.message
          : 'Gagal membaca file Excel. Pastikan format file .xlsx, .xls, atau .csv valid.'
      );
    } finally {
      setImportingRecords(false);
    }
  }

  function openFollowUpEditor(rec: MergedDisciplineRecord) {
    setFollowUpDrafts((prev) => ({
      ...prev,
      [rec.id]: prev[rec.id] || {
        status: rec.followUpStatus === 'Belum Ditindak' ? 'Dalam Pembinaan' : rec.followUpStatus,
        action: rec.followUpAction || '',
        date: rec.followUpDate || getTodayIso(),
        by: rec.followUpBy || 'Wali Kelas / Guru BK',
        attachments: rec.followUpAttachments ? [...rec.followUpAttachments] : [],
      },
    }));
    setEvidenceUploadError((prev) => {
      if (!prev[rec.id]) return prev;
      const next = { ...prev };
      delete next[rec.id];
      return next;
    });
    setActiveFollowUpId(rec.id);
  }

  async function handleUploadEvidenceFiles(
    rec: MergedDisciplineRecord,
    fileList: FileList | null
  ) {
    if (!fileList || fileList.length === 0) return;
    if (!hasEvidenceDriveConfig) {
      setEvidenceUploadError((prev) => ({
        ...prev,
        [rec.id]:
          'Web App Google Apps Script Drive belum diatur. Buka menu Backup & Restore untuk menghubungkan Google Drive.',
      }));
      return;
    }

    const files = Array.from(fileList);
    setUploadingEvidenceId(rec.id);
    setEvidenceUploadError((prev) => {
      const next = { ...prev };
      delete next[rec.id];
      return next;
    });

    try {
      const uploaded: DisciplineAttachment[] = [];
      for (const file of files) {
        if (file.size > 10 * 1024 * 1024) {
          throw new Error(
            `Ukuran file "${file.name}" melebihi batas maksimal 10 MB untuk unggahan Drive.`
          );
        }
        const base64Data = await readFileAsBase64(file);
        const res = await api.uploadDisciplineEvidence({
          filename: file.name,
          mimeType: file.type || 'application/octet-stream',
          size: file.size,
          base64Data,
          studentName: rec.studentName,
          className: rec.className,
          date: rec.date,
        });
        if (res.attachment) {
          uploaded.push(res.attachment);
        }
      }

      if (uploaded.length > 0) {
        setFollowUpDrafts((prev) => {
          const cur = prev[rec.id] || {
            status: rec.followUpStatus === 'Belum Ditindak' ? 'Dalam Pembinaan' : rec.followUpStatus,
            action: rec.followUpAction || '',
            date: rec.followUpDate || getTodayIso(),
            by: rec.followUpBy || 'Wali Kelas / Guru BK',
            attachments: rec.followUpAttachments ? [...rec.followUpAttachments] : [],
          };
          const combined = [...(cur.attachments || [])];
          for (const att of uploaded) {
            const key = att.driveFileId || att.id || att.driveUrl;
            if (!combined.some((x) => (x.driveFileId || x.id || x.driveUrl) === key)) {
              combined.push(att);
            }
          }
          return {
            ...prev,
            [rec.id]: {
              ...cur,
              attachments: combined,
            },
          };
        });
      }
    } catch (err) {
      setEvidenceUploadError((prev) => ({
        ...prev,
        [rec.id]:
          err instanceof Error
            ? err.message
            : 'Gagal mengunggah bukti dokumen/foto ke Google Drive.',
      }));
    } finally {
      setUploadingEvidenceId(null);
    }
  }

  function handleRemoveDraftAttachment(recId: string, idx: number) {
    setFollowUpDrafts((prev) => {
      const cur = prev[recId];
      if (!cur) return prev;
      return {
        ...prev,
        [recId]: {
          ...cur,
          attachments: (cur.attachments || []).filter((_, i) => i !== idx),
        },
      };
    });
  }

  async function handleSaveFollowUp(
    rec: MergedDisciplineRecord,
    overrideStatus?: FollowUpStatus
  ) {
    const draft = followUpDrafts[rec.id];
    const nextStatus = overrideStatus || draft?.status || 'Dalam Pembinaan';
    const nextAction =
      draft?.action ??
      (rec.followUpAction || 'Telah dilakukan pembinaan & pencatatan tindak lanjut oleh guru.');
    const nextAttachments = draft?.attachments ?? rec.followUpAttachments ?? [];
    setSavingFollowUpId(rec.id);
    try {
      for (const targetId of rec.recordIds) {
        await api.updateDisciplineFollowUp(targetId, {
          followUpStatus: nextStatus,
          followUpAction: nextAction,
          followUpDate: draft?.date || getTodayIso(),
          followUpBy: draft?.by || 'Wali Kelas / Guru BK',
          followUpAttachments: nextAttachments,
        });
      }
      setActiveFollowUpId(null);
      await onRefresh();
    } finally {
      setSavingFollowUpId(null);
    }
  }

  function handleExportPointsCsv() {
    const headers = [
      'No',
      'NIS',
      'Nama Siswa',
      'Kelas',
      'Ringan',
      'Sedang',
      'Berat',
      'Total Pelanggaran',
      'Total Point',
      'Status Pembinaan',
    ];
    const rows = [
      headers.join(','),
      ...studentPointRows.map((row, idx) =>
        [
          idx + 1,
          row.student.nis,
          `"${row.student.name}"`,
          `"${row.className}"`,
          row.ringanCount,
          row.sedangCount,
          row.beratCount,
          row.violationCount,
          row.totalPoints,
          `"${getPointGuidance(row.totalPoints).label}"`,
        ].join(',')
      ),
    ];
    const blob = new Blob([rows.join('\n')], { type: 'text/csv;charset=utf-8;' });
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = `Data_Point_Kedisiplinan.csv`;
    a.click();
    URL.revokeObjectURL(url);
  }

  function handleExportViolationsExcel(mode: 'harian' | 'bulanan' | 'tahunan') {
    const wb = XLSX.utils.book_new();

    if (mode === 'harian') {
      const sheetRows = dailyRecapRecords.map((rec, idx) => ({
        No: idx + 1,
        Tanggal: rec.date,
        'Nama Siswa': rec.studentName,
        Kelas: rec.className,
        Kategori: rec.categoryLabel,
        'Jenis Pelanggaran': rec.violationName,
        'Kronologi / Catatan': rec.description || '-',
        Pelapor: rec.reportedBy || '-',
        Point: rec.points,
        'Tindak Lanjut': rec.isCompleted ? 'Selesai (Terkunci)' : rec.followUpStatus,
      }));
      const ws = XLSX.utils.json_to_sheet(
        sheetRows.length > 0
          ? sheetRows
          : [{ Info: 'Tidak ada data pelanggaran untuk filter harian ini.' }]
      );
      ws['!cols'] = [
        { wch: 5 },
        { wch: 13 },
        { wch: 28 },
        { wch: 16 },
        { wch: 16 },
        { wch: 42 },
        { wch: 34 },
        { wch: 24 },
        { wch: 8 },
        { wch: 18 },
      ];
      XLSX.utils.book_append_sheet(wb, ws, 'Rekap Harian');
      XLSX.writeFile(
        wb,
        `rekap-pelanggaran-harian-${recapDailyDate || 'semua-tanggal'}.xlsx`
      );
      return;
    }

    if (mode === 'bulanan') {
      const monthLabel = formatMonthLabel(recapMonth);
      const summaryRows = monthlyRecapRows.map((row, idx) => ({
        No: idx + 1,
        Bulan: monthLabel,
        'Nama Siswa': row.studentName,
        Kelas: row.className,
        Ringan: row.ringan,
        Sedang: row.sedang,
        Berat: row.berat,
        'Total Pelanggaran': row.count,
        'Total Point': row.points,
        'Rincian Kejadian': row.details.join(' | '),
      }));
      const wsSummary = XLSX.utils.json_to_sheet(
        summaryRows.length > 0
          ? summaryRows
          : [{ Info: `Tidak ada pelanggaran tercatat pada ${monthLabel}.` }]
      );
      wsSummary['!cols'] = [
        { wch: 5 },
        { wch: 18 },
        { wch: 28 },
        { wch: 16 },
        { wch: 9 },
        { wch: 9 },
        { wch: 9 },
        { wch: 17 },
        { wch: 12 },
        { wch: 48 },
      ];
      XLSX.utils.book_append_sheet(wb, wsSummary, 'Rekap Bulanan');

      const detailRows = monthlyRecapRecords.map((rec, idx) => ({
        No: idx + 1,
        Tanggal: rec.date,
        'Nama Siswa': rec.studentName,
        Kelas: rec.className,
        Kategori: rec.categoryLabel,
        'Jenis Pelanggaran': rec.violationName,
        Point: rec.points,
        'Tindak Lanjut': rec.followUpStatus,
      }));
      if (detailRows.length > 0) {
        const wsDetail = XLSX.utils.json_to_sheet(detailRows);
        wsDetail['!cols'] = [
          { wch: 5 },
          { wch: 13 },
          { wch: 28 },
          { wch: 16 },
          { wch: 16 },
          { wch: 42 },
          { wch: 8 },
          { wch: 18 },
        ];
        XLSX.utils.book_append_sheet(wb, wsDetail, 'Detail Kejadian');
      }

      XLSX.writeFile(wb, `rekap-pelanggaran-bulanan-${recapMonth}.xlsx`);
      return;
    }

    const periodLabel =
      yearlyPeriod === 'sem1'
        ? 'Semester 1 (Jul–Des)'
        : yearlyPeriod === 'sem2'
        ? 'Semester 2 (Jan–Jun)'
        : '1 Tahun Penuh (Jan–Des)';
    const summaryRows = yearlyRecapRows.map((row, idx) => ({
      No: idx + 1,
      Tahun: recapYear,
      Periode: periodLabel,
      'Nama Siswa': row.studentName,
      Kelas: row.className,
      Ringan: row.ringan,
      Sedang: row.sedang,
      Berat: row.berat,
      'Total Pelanggaran': row.count,
      'Total Point': row.points,
      'Status Pembinaan': getPointGuidance(row.points).label,
    }));
    const wsSummary = XLSX.utils.json_to_sheet(
      summaryRows.length > 0
        ? summaryRows
        : [{ Info: `Tidak ada pelanggaran tercatat pada tahun ${recapYear}.` }]
    );
    wsSummary['!cols'] = [
      { wch: 5 },
      { wch: 8 },
      { wch: 24 },
      { wch: 28 },
      { wch: 16 },
      { wch: 9 },
      { wch: 9 },
      { wch: 9 },
      { wch: 17 },
      { wch: 12 },
      { wch: 24 },
    ];
    XLSX.utils.book_append_sheet(wb, wsSummary, 'Rekap Tahunan');

    const detailRows = yearlyRecapRecords.map((rec, idx) => ({
      No: idx + 1,
      Tanggal: rec.date,
      'Nama Siswa': rec.studentName,
      Kelas: rec.className,
      Kategori: rec.categoryLabel,
      'Jenis Pelanggaran': rec.violationName,
      Point: rec.points,
      'Tindak Lanjut': rec.followUpStatus,
    }));
    if (detailRows.length > 0) {
      const wsDetail = XLSX.utils.json_to_sheet(detailRows);
      wsDetail['!cols'] = [
        { wch: 5 },
        { wch: 13 },
        { wch: 28 },
        { wch: 16 },
        { wch: 11 },
        { wch: 36 },
        { wch: 8 },
        { wch: 18 },
      ];
      XLSX.utils.book_append_sheet(wb, wsDetail, 'Detail Kejadian');
    }

    XLSX.writeFile(wb, `rekap-pelanggaran-tahunan-${recapYear}.xlsx`);
  }

  const sectionMeta: Record<
    DisciplineSection,
    { title: string; description: string }
  > = {
    kategori: {
      title: 'Kedisiplinan — Kategori Pelanggaran',
      description:
        'Pengelolaan kategori pelanggaran (Ringan, Sedang, Berat), jenis pelanggaran tata tertib, bobot poin, dan pedoman sanksinya.',
    },
    catat: {
      title: 'Kedisiplinan — Catat Pelanggaran Siswa',
      description:
        'Pencatatan pelanggaran tata tertib siswa berdasarkan kelas tingkat dan kelas, beserta akumulasi poin kedisiplinan otomatis.',
    },
    harian: {
      title: 'Kedisiplinan — Rekap Pelanggaran Harian',
      description:
        'Daftar dan rekapitulasi pelanggaran siswa per hari yang dapat disaring menurut tingkat, kelas, tanggal, dan kategori.',
    },
    bulanan: {
      title: 'Kedisiplinan — Rekap Pelanggaran Bulanan',
      description:
        'Ringkasan akumulasi kasus dan poin pelanggaran siswa dalam satu bulan berdasarkan tingkat, kelas, dan kategori.',
    },
    tahunan: {
      title: 'Kedisiplinan — Rekap Pelanggaran Tahunan',
      description:
        'Rekapitulasi tahunan dan per semester atas catatan pelanggaran siswa beserta status pembinaannya.',
    },
    'tindak-lanjut': {
      title: 'Kedisiplinan — Tindak Lanjut',
      description:
        'Pemantauan proses pembinaan, konseling BK, surat peringatan, dan penyelesaian tindak lanjut pelanggaran siswa.',
    },
    point: {
      title: 'Kedisiplinan — Data Point',
      description:
        'Rekap akumulasi poin pelanggaran per siswa beserta kategori ambang batas pembinaan kedisiplinan.',
    },
  };

  const filteredRules = useMemo(() => {
    const q = ruleSearch.trim().toLowerCase();
    return violationRules.filter((rule) => {
      const matchCat = categoryFilter === 'ALL' || rule.category === categoryFilter;
      if (!matchCat) return false;
      if (!q) return true;
      return (
        rule.code.toLowerCase().includes(q) ||
        rule.name.toLowerCase().includes(q) ||
        rule.category.toLowerCase().includes(q) ||
        (rule.sanctionGuide || '').toLowerCase().includes(q)
      );
    });
  }, [violationRules, categoryFilter, ruleSearch]);

  const activeStudentsTotal = useMemo(
    () => students.filter((s) => s.status === 'Aktif').length,
    [students]
  );

  const todayViolationsCount = useMemo(
    () => mergedDisciplineRecords.filter((r) => r.date === todayIso).length,
    [mergedDisciplineRecords, todayIso]
  );

  const ruleCategoryCounts = useMemo(() => {
    let ringan = 0;
    let sedang = 0;
    let berat = 0;
    for (const rule of violationRules) {
      if (rule.category === 'Berat') berat += 1;
      else if (rule.category === 'Sedang') sedang += 1;
      else ringan += 1;
    }
    return { all: violationRules.length, ringan, sedang, berat };
  }, [violationRules]);

  const selectedStudentLiveProfile = useMemo(() => {
    if (!effectiveStudentId) return null;
    const stu = students.find((s) => s.id === effectiveStudentId);
    if (!stu) return null;
    const clsName = classes.find((c) => c.id === stu.classId)?.name || '—';
    const stuNameNorm = stu.name.trim().toLowerCase();
    const clsNameNorm = clsName.trim().toLowerCase();
    const activeRecs = mergedDisciplineRecords.filter(
      (r) =>
        !r.isCompleted &&
        (r.studentId === stu.id ||
          (r.studentName.trim().toLowerCase() === stuNameNorm &&
            r.className.trim().toLowerCase() === clsNameNorm))
    );
    const currentPoints = activeRecs.reduce((sum, r) => sum + r.points, 0);
    const projectedPoints = currentPoints + totalSelectedPoints;
    return {
      student: stu,
      className: clsName,
      activeCount: activeRecs.length,
      currentPoints,
      projectedPoints,
      currentGuidance: getPointGuidance(currentPoints),
      projectedGuidance: getPointGuidance(projectedPoints),
    };
  }, [effectiveStudentId, students, classes, mergedDisciplineRecords, totalSelectedPoints]);

  const recentCatatFeed = useMemo(() => {
    return [...mergedDisciplineRecords]
      .sort(
        (a, b) =>
          b.date.localeCompare(a.date) ||
          (b.createdAt || '').localeCompare(a.createdAt || '')
      )
      .slice(0, 5);
  }, [mergedDisciplineRecords]);

  const followUpScopedSummary = useMemo(() => {
    const selectedStuNameNorm = selectedFilterStudent?.name.trim().toLowerCase() || '';
    const selectedStuClsNorm = selectedFilterStudent
      ? (classes.find((c) => c.id === selectedFilterStudent.classId)?.name || '—')
          .trim()
          .toLowerCase()
      : '';
    let all = 0;
    let belum = 0;
    let pembinaan = 0;
    let selesai = 0;
    for (const rec of mergedDisciplineRecords) {
      if (!matchesTieredClass(rec.classId)) continue;
      if (
        selectedFilterStudent &&
        rec.studentId !== selectedFilterStudent.id &&
        !(
          rec.studentName.trim().toLowerCase() === selectedStuNameNorm &&
          rec.className.trim().toLowerCase() === selectedStuClsNorm
        )
      ) {
        continue;
      }
      all += 1;
      if (rec.followUpStatus === 'Belum Ditindak') belum += 1;
      else if (rec.followUpStatus === 'Dalam Pembinaan') pembinaan += 1;
      else if (rec.followUpStatus === 'Selesai') selesai += 1;
    }
    return { all, belum, pembinaan, selesai };
  }, [mergedDisciplineRecords, matchesTieredClass, selectedFilterStudent, classes]);

  const followUpDisplayedRecords = useMemo(() => {
    const q = followUpSearch.trim().toLowerCase();
    if (!q) return filteredRecords;
    return filteredRecords.filter(
      (rec) =>
        rec.studentName.toLowerCase().includes(q) ||
        (rec.studentNis || '').toLowerCase().includes(q) ||
        rec.className.toLowerCase().includes(q) ||
        rec.violationName.toLowerCase().includes(q) ||
        rec.categoryLabel.toLowerCase().includes(q) ||
        rec.reportedBy.toLowerCase().includes(q) ||
        (rec.description || '').toLowerCase().includes(q) ||
        (rec.followUpAction || '').toLowerCase().includes(q) ||
        (rec.followUpBy || '').toLowerCase().includes(q)
    );
  }, [filteredRecords, followUpSearch]);

  return (
    <div
      className={
        section === 'catat' ||
        section === 'point' ||
        section === 'kategori' ||
        section === 'tindak-lanjut' ||
        section === 'harian' ||
        section === 'bulanan' ||
        section === 'tahunan'
          ? 'space-y-3.5'
          : 'space-y-6'
      }
    >
      {/* Top Header */}
      {section === 'catat' ? (
        <div className="relative overflow-hidden rounded-2xl bg-gradient-to-br from-rose-600 via-red-600 to-amber-500 cbt-animated-gradient text-white px-4 py-3.5 md:px-5 md:py-4 shadow-md cbt-fade-up">
          <div
            aria-hidden="true"
            className="pointer-events-none absolute -top-12 -right-10 w-52 h-52 rounded-full bg-white/15 blur-2xl cbt-float-orb"
          />
          <div
            aria-hidden="true"
            className="pointer-events-none absolute -bottom-14 left-1/3 w-48 h-48 rounded-full bg-amber-300/20 blur-2xl cbt-float-orb-reverse"
          />
          <div
            aria-hidden="true"
            className="pointer-events-none absolute inset-y-0 left-0 w-1/3 bg-gradient-to-r from-transparent via-white/10 to-transparent -skew-x-12 cbt-shimmer-sweep"
          />
          <div className="relative flex flex-wrap items-center justify-between gap-3">
            <div className="space-y-1 max-w-2xl">
              <div className="flex flex-wrap items-center gap-2 text-[11px] font-medium text-rose-100">
                <ShieldAlert className="w-3.5 h-3.5 shrink-0" />
                <span>Pencatatan Tata Tertib</span>
                <span aria-hidden="true">·</span>
                <span className="font-mono tabular-nums">{violationRules.length} aturan</span>
                <span aria-hidden="true">·</span>
                <span className="font-mono tabular-nums">{activeStudentsTotal} siswa aktif</span>
                <span aria-hidden="true">·</span>
                <span className="font-mono tabular-nums">{todayViolationsCount} catatan hari ini</span>
              </div>
              <h2 className="text-lg md:text-xl font-bold tracking-tight text-white">
                {sectionMeta[section].title}
              </h2>
              <p className="text-xs text-rose-50/95 leading-snug">
                {sectionMeta[section].description}
              </p>
            </div>

            <div className="flex flex-wrap items-center gap-2 shrink-0">
              <button
                type="button"
                onClick={() => onNavigateSection('kategori')}
                className="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-white bg-white/15 hover:bg-white/25 border border-white/25 rounded-xl backdrop-blur-xs transition-colors whitespace-nowrap shrink-0 cursor-pointer"
              >
                <ClipboardList className="w-3.5 h-3.5" />
                Kelola Kategori
              </button>
              <button
                type="button"
                onClick={() => onNavigateSection('harian')}
                className="inline-flex items-center gap-1.5 px-3.5 py-1.5 text-xs font-semibold text-rose-700 bg-white hover:bg-rose-50 rounded-xl shadow-sm transition-colors whitespace-nowrap shrink-0 cursor-pointer"
              >
                <Clock className="w-3.5 h-3.5" />
                Rekap Harian
                <ArrowRight className="w-3.5 h-3.5" />
              </button>
            </div>
          </div>
        </div>
      ) : section === 'point' ? (
        <div className="relative overflow-hidden rounded-2xl bg-gradient-to-br from-indigo-600 via-violet-600 to-fuchsia-600 cbt-animated-gradient text-white shadow-md cbt-fade-up">
          <div
            aria-hidden="true"
            className="pointer-events-none absolute -top-14 -right-10 w-56 h-56 rounded-full bg-white/15 blur-2xl cbt-float-orb"
          />
          <div
            aria-hidden="true"
            className="pointer-events-none absolute -bottom-16 left-1/4 w-48 h-48 rounded-full bg-cyan-300/20 blur-2xl cbt-float-orb-reverse"
          />
          <div
            aria-hidden="true"
            className="pointer-events-none absolute inset-y-0 left-0 w-1/3 bg-gradient-to-r from-transparent via-white/10 to-transparent -skew-x-12 cbt-shimmer-sweep"
          />
          <div className="relative px-4 py-3.5 md:px-5 md:py-4 flex flex-wrap items-center justify-between gap-3">
            <div className="flex items-start gap-3 min-w-0 max-w-2xl">
              <div className="w-10 h-10 rounded-xl bg-white/20 border border-white/30 backdrop-blur-xs flex items-center justify-center shrink-0 mt-0.5 shadow-xs">
                <Award className="w-5 h-5 text-white" />
              </div>
              <div className="min-w-0 space-y-0.5">
                <div className="flex flex-wrap items-center gap-2 text-[11px] font-medium text-indigo-100">
                  <span>Rekap Kedisiplinan</span>
                  <span aria-hidden="true">·</span>
                  <span className="font-mono tabular-nums">{pointTierCounts.all} siswa aktif</span>
                  <span aria-hidden="true">·</span>
                  <span className="font-mono tabular-nums">{pointTierCounts.clean} bersih</span>
                  <span aria-hidden="true">·</span>
                  <span className="font-mono tabular-nums">{pointTierCounts.flagged} berpoin</span>
                </div>
                <h2 className="text-lg md:text-xl font-bold tracking-tight text-white">
                  {sectionMeta[section].title}
                </h2>
                <p className="text-xs text-indigo-50/95 leading-snug">
                  {sectionMeta[section].description}
                </p>
              </div>
            </div>

            <div className="flex flex-wrap items-center gap-2 shrink-0">
              {role === 'guru' && (
                <button
                  type="button"
                  onClick={() => onNavigateSection('catat')}
                  className="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-white bg-white/15 hover:bg-white/25 border border-white/25 rounded-xl backdrop-blur-xs transition-colors whitespace-nowrap shrink-0 cursor-pointer"
                >
                  <Plus className="w-3.5 h-3.5" />
                  Catat Pelanggaran
                </button>
              )}
              <button
                type="button"
                onClick={handleExportPointsCsv}
                className="inline-flex items-center gap-1.5 px-3.5 py-1.5 text-xs font-bold text-indigo-700 bg-white hover:bg-indigo-50 rounded-xl shadow-sm transition-colors whitespace-nowrap shrink-0 cursor-pointer"
              >
                <Download className="w-3.5 h-3.5" />
                Unduh CSV Point
              </button>
            </div>
          </div>

          {/* Filter Terintegrasi Ringkas */}
          <div className="relative border-t border-white/15 bg-slate-950/15 backdrop-blur-xs px-4 py-2.5 md:px-5 flex flex-wrap items-end gap-2.5">
            <div className="flex flex-col gap-1">
              <label
                htmlFor="discipline-grade-level"
                className="text-[11px] font-semibold text-indigo-100 inline-flex items-center gap-1"
              >
                <span>1. Pilih Kelas Tingkat</span>
                {lockClassSelection && (
                  <span className="inline-flex items-center gap-0.5 text-[10px] font-semibold text-amber-200 bg-amber-500/25 border border-amber-300/40 px-1.5 py-0.5 rounded">
                    <Lock className="w-2.5 h-2.5" />
                    Terkunci
                  </span>
                )}
              </label>
              <select
                id="discipline-grade-level"
                value={effectiveFilterGradeLevel}
                disabled={lockClassSelection}
                onChange={(e) => {
                  setFilterGradeLevel(e.target.value);
                  setFilterClassId('ALL');
                  setFilterStudentId('ALL');
                }}
                aria-label="Filter Kelas Tingkat Kedisiplinan"
                className="px-2.5 py-1.5 text-xs font-semibold border border-white/60 rounded-lg bg-white text-slate-800 disabled:bg-white/75 disabled:text-slate-600 focus:outline-none focus:ring-2 focus:ring-amber-300 min-w-[150px] shadow-xs"
              >
                {gradeLevelOptions.map((lvl) => (
                  <option key={lvl} value={lvl}>
                    {lvl}
                  </option>
                ))}
              </select>
            </div>

            <div className="flex flex-col gap-1">
              <label
                htmlFor="discipline-class-choice"
                className="text-[11px] font-semibold text-indigo-100 inline-flex items-center gap-1"
              >
                <span>2. Pilih Kelas</span>
                {lockClassSelection && (
                  <span className="inline-flex items-center gap-0.5 text-[10px] font-semibold text-amber-200 bg-amber-500/25 border border-amber-300/40 px-1.5 py-0.5 rounded">
                    <Lock className="w-2.5 h-2.5" />
                    Terkunci
                  </span>
                )}
              </label>
              <select
                id="discipline-class-choice"
                value={effectiveFilterClassId}
                onChange={(e) => {
                  setFilterClassId(e.target.value);
                  setFilterStudentId('ALL');
                }}
                disabled={lockClassSelection || filterClassesByGrade.length === 0}
                aria-label="Filter Kelas Kedisiplinan"
                className="px-2.5 py-1.5 text-xs font-semibold border border-white/60 rounded-lg bg-white text-slate-800 disabled:bg-white/75 disabled:text-slate-600 focus:outline-none focus:ring-2 focus:ring-amber-300 min-w-[170px] shadow-xs"
              >
                {!lockClassSelection && (
                  <option value="ALL">
                    {!effectiveFilterGradeLevel
                      ? 'Semua Kelas'
                      : `Semua Kelas (${effectiveFilterGradeLevel})`}
                  </option>
                )}
                {filterClassesByGrade.map((c) => (
                  <option key={c.id} value={c.id}>
                    {c.name}
                  </option>
                ))}
              </select>
            </div>

            <div className="flex flex-col gap-1">
              <label
                htmlFor="discipline-student-choice"
                className="text-[11px] font-semibold text-indigo-100 inline-flex items-center gap-1"
              >
                <span>3. Pilih Nama Siswa</span>
                {lockStudentSelection && (
                  <span className="inline-flex items-center gap-0.5 text-[10px] font-semibold text-amber-200 bg-amber-500/25 border border-amber-300/40 px-1.5 py-0.5 rounded">
                    <Lock className="w-2.5 h-2.5" />
                    Terkunci
                  </span>
                )}
              </label>
              <select
                id="discipline-student-choice"
                value={effectiveFilterStudentId}
                onChange={(e) => setFilterStudentId(e.target.value)}
                disabled={lockStudentSelection || filterStudentsOptions.length === 0}
                aria-label="Filter Nama Siswa Kedisiplinan"
                className="px-2.5 py-1.5 text-xs font-semibold border border-white/60 rounded-lg bg-white text-slate-800 disabled:bg-white/75 disabled:text-slate-600 focus:outline-none focus:ring-2 focus:ring-amber-300 min-w-[205px] max-w-[260px] shadow-xs"
              >
                {!lockStudentSelection && <option value="ALL">Semua Siswa</option>}
                {(lockStudentSelection
                  ? filterStudentsOptions.filter((stu) => stu.id === effectiveFilterStudentId)
                  : filterStudentsOptions
                ).map((stu) => {
                  const clsName = classes.find((c) => c.id === stu.classId)?.name;
                  return (
                    <option key={stu.id} value={stu.id}>
                      {stu.name}
                      {effectiveFilterClassId === 'ALL' && clsName ? ` — ${clsName}` : ''}
                      {stu.nis ? ` (${stu.nis})` : ''}
                    </option>
                  );
                })}
              </select>
            </div>
          </div>
        </div>
      ) : section === 'kategori' ? (
        <div className="relative overflow-hidden rounded-2xl bg-gradient-to-br from-fuchsia-600 via-pink-600 to-orange-500 cbt-animated-gradient text-white px-4 py-3.5 md:px-5 md:py-4 shadow-md cbt-fade-up">
          <div
            aria-hidden="true"
            className="pointer-events-none absolute -top-14 -right-10 w-56 h-56 rounded-full bg-white/15 blur-2xl cbt-float-orb"
          />
          <div
            aria-hidden="true"
            className="pointer-events-none absolute -bottom-16 left-1/4 w-48 h-48 rounded-full bg-amber-300/20 blur-2xl cbt-float-orb-reverse"
          />
          <div
            aria-hidden="true"
            className="pointer-events-none absolute inset-y-0 left-0 w-1/3 bg-gradient-to-r from-transparent via-white/10 to-transparent -skew-x-12 cbt-shimmer-sweep"
          />
          <div className="relative flex flex-wrap items-center justify-between gap-3">
            <div className="flex items-start gap-3 min-w-0 max-w-2xl">
              <div className="w-10 h-10 rounded-xl bg-white/20 border border-white/30 backdrop-blur-xs flex items-center justify-center shrink-0 mt-0.5 shadow-xs">
                <ClipboardList className="w-5 h-5 text-white" />
              </div>
              <div className="min-w-0 space-y-0.5">
                <div className="flex flex-wrap items-center gap-2 text-[11px] font-medium text-fuchsia-100">
                  <span>Master Tata Tertib</span>
                  <span aria-hidden="true">·</span>
                  <span className="font-mono tabular-nums">{ruleCategoryCounts.all} aturan</span>
                  <span aria-hidden="true">·</span>
                  <span className="font-mono tabular-nums">{ruleCategoryCounts.ringan} ringan</span>
                  <span aria-hidden="true">·</span>
                  <span className="font-mono tabular-nums">{ruleCategoryCounts.sedang} sedang</span>
                  <span aria-hidden="true">·</span>
                  <span className="font-mono tabular-nums">{ruleCategoryCounts.berat} berat</span>
                </div>
                <h2 className="text-lg md:text-xl font-bold tracking-tight text-white">
                  {sectionMeta[section].title}
                </h2>
                <p className="text-xs text-fuchsia-50/95 leading-snug">
                  {sectionMeta[section].description}
                </p>
              </div>
            </div>

            <div className="flex flex-wrap items-center gap-2 shrink-0">
              {role === 'guru' && (
                <button
                  type="button"
                  onClick={() => onNavigateSection('catat')}
                  className="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-white bg-white/15 hover:bg-white/25 border border-white/25 rounded-xl backdrop-blur-xs transition-colors whitespace-nowrap shrink-0 cursor-pointer"
                >
                  <ShieldAlert className="w-3.5 h-3.5" />
                  Catat Pelanggaran
                </button>
              )}
              <button
                type="button"
                onClick={() => onNavigateSection('point')}
                className="inline-flex items-center gap-1.5 px-3.5 py-1.5 text-xs font-bold text-fuchsia-700 bg-white hover:bg-fuchsia-50 rounded-xl shadow-sm transition-colors whitespace-nowrap shrink-0 cursor-pointer"
              >
                <Award className="w-3.5 h-3.5" />
                Data Point
                <ArrowRight className="w-3.5 h-3.5" />
              </button>
            </div>
          </div>
        </div>
      ) : section === 'tindak-lanjut' ? (
        <div className="relative overflow-hidden rounded-2xl bg-gradient-to-br from-amber-500 via-orange-500 to-rose-600 cbt-animated-gradient text-white shadow-md cbt-fade-up">
          <div
            aria-hidden="true"
            className="pointer-events-none absolute -top-14 -right-10 w-56 h-56 rounded-full bg-white/15 blur-2xl cbt-float-orb"
          />
          <div
            aria-hidden="true"
            className="pointer-events-none absolute -bottom-16 left-1/4 w-48 h-48 rounded-full bg-yellow-300/20 blur-2xl cbt-float-orb-reverse"
          />
          <div
            aria-hidden="true"
            className="pointer-events-none absolute inset-y-0 left-0 w-1/3 bg-gradient-to-r from-transparent via-white/10 to-transparent -skew-x-12 cbt-shimmer-sweep"
          />
          <div className="relative px-4 py-3.5 md:px-5 md:py-4 flex items-start gap-3">
            <div className="w-10 h-10 rounded-xl bg-white/20 border border-white/30 backdrop-blur-xs flex items-center justify-center shrink-0 mt-0.5 shadow-xs">
              <UserCheck className="w-5 h-5 text-white" />
            </div>
            <div className="min-w-0 max-w-3xl space-y-0.5">
              <div className="flex flex-wrap items-center gap-2 text-[11px] font-medium text-amber-50">
                <span>Pemantauan &amp; Pembinaan</span>
                <span aria-hidden="true">·</span>
                <span className="font-mono tabular-nums">{followUpScopedSummary.all} kasus</span>
                <span aria-hidden="true">·</span>
                <span className="font-mono tabular-nums">
                  {followUpScopedSummary.belum} belum ditindak
                </span>
                <span aria-hidden="true">·</span>
                <span className="font-mono tabular-nums">
                  {followUpScopedSummary.pembinaan} dalam pembinaan
                </span>
                <span aria-hidden="true">·</span>
                <span className="font-mono tabular-nums">
                  {followUpScopedSummary.selesai} selesai
                </span>
              </div>
              <h2 className="text-lg md:text-xl font-bold tracking-tight text-white">
                {sectionMeta[section].title}
              </h2>
              <p className="text-xs text-amber-50/95 leading-snug">
                {sectionMeta[section].description}
              </p>
            </div>
          </div>

          {/* Filter & Tombol Fungsi di Bagian Bawah Hero */}
          <div className="relative border-t border-white/15 bg-slate-950/15 backdrop-blur-xs px-4 py-2.5 md:px-5 flex flex-wrap items-end justify-between gap-3">
            <div className="flex flex-wrap items-end gap-2.5">
              <div className="flex flex-col gap-1">
                <label
                  htmlFor="discipline-grade-level"
                  className="text-[11px] font-semibold text-amber-50 inline-flex items-center gap-1"
                >
                  <span>1. Pilih Kelas Tingkat</span>
                  {lockClassSelection && (
                    <span className="inline-flex items-center gap-0.5 text-[10px] font-semibold text-amber-200 bg-amber-950/35 border border-amber-300/40 px-1.5 py-0.5 rounded">
                      <Lock className="w-2.5 h-2.5" />
                      Terkunci
                    </span>
                  )}
                </label>
                <select
                  id="discipline-grade-level"
                  value={effectiveFilterGradeLevel}
                  disabled={lockClassSelection}
                  onChange={(e) => {
                    setFilterGradeLevel(e.target.value);
                    setFilterClassId('ALL');
                    setFilterStudentId('ALL');
                  }}
                  aria-label="Filter Kelas Tingkat Kedisiplinan"
                  className="px-2.5 py-1.5 text-xs font-semibold border border-white/60 rounded-lg bg-white text-slate-800 disabled:bg-white/75 disabled:text-slate-600 focus:outline-none focus:ring-2 focus:ring-amber-300 min-w-[145px] shadow-xs"
                >
                  {gradeLevelOptions.map((lvl) => (
                    <option key={lvl} value={lvl}>
                      {lvl}
                    </option>
                  ))}
                </select>
              </div>

              <div className="flex flex-col gap-1">
                <label
                  htmlFor="discipline-class-choice"
                  className="text-[11px] font-semibold text-amber-50 inline-flex items-center gap-1"
                >
                  <span>2. Pilih Kelas</span>
                  {lockClassSelection && (
                    <span className="inline-flex items-center gap-0.5 text-[10px] font-semibold text-amber-200 bg-amber-950/35 border border-amber-300/40 px-1.5 py-0.5 rounded">
                      <Lock className="w-2.5 h-2.5" />
                      Terkunci
                    </span>
                  )}
                </label>
                <select
                  id="discipline-class-choice"
                  value={effectiveFilterClassId}
                  onChange={(e) => {
                    setFilterClassId(e.target.value);
                    setFilterStudentId('ALL');
                  }}
                  disabled={lockClassSelection || filterClassesByGrade.length === 0}
                  aria-label="Filter Kelas Kedisiplinan"
                  className="px-2.5 py-1.5 text-xs font-semibold border border-white/60 rounded-lg bg-white text-slate-800 disabled:bg-white/75 disabled:text-slate-600 focus:outline-none focus:ring-2 focus:ring-amber-300 min-w-[165px] shadow-xs"
                >
                  {!lockClassSelection && (
                    <option value="ALL">
                      {!effectiveFilterGradeLevel
                        ? 'Semua Kelas'
                        : `Semua Kelas (${effectiveFilterGradeLevel})`}
                    </option>
                  )}
                  {filterClassesByGrade.map((c) => (
                    <option key={c.id} value={c.id}>
                      {c.name}
                    </option>
                  ))}
                </select>
              </div>

              <div className="flex flex-col gap-1">
                <label
                  htmlFor="discipline-student-choice"
                  className="text-[11px] font-semibold text-amber-50 inline-flex items-center gap-1"
                >
                  <span>3. Pilih Nama Siswa</span>
                  {lockStudentSelection && (
                    <span className="inline-flex items-center gap-0.5 text-[10px] font-semibold text-amber-200 bg-amber-950/35 border border-amber-300/40 px-1.5 py-0.5 rounded">
                      <Lock className="w-2.5 h-2.5" />
                      Terkunci
                    </span>
                  )}
                </label>
                <select
                  id="discipline-student-choice"
                  value={effectiveFilterStudentId}
                  onChange={(e) => setFilterStudentId(e.target.value)}
                  disabled={lockStudentSelection || filterStudentsOptions.length === 0}
                  aria-label="Filter Nama Siswa Kedisiplinan"
                  className="px-2.5 py-1.5 text-xs font-semibold border border-white/60 rounded-lg bg-white text-slate-800 disabled:bg-white/75 disabled:text-slate-600 focus:outline-none focus:ring-2 focus:ring-amber-300 min-w-[195px] max-w-[250px] shadow-xs"
                >
                  {!lockStudentSelection && <option value="ALL">Semua Siswa</option>}
                  {(lockStudentSelection
                    ? filterStudentsOptions.filter((stu) => stu.id === effectiveFilterStudentId)
                    : filterStudentsOptions
                  ).map((stu) => {
                    const clsName = classes.find((c) => c.id === stu.classId)?.name;
                    return (
                      <option key={stu.id} value={stu.id}>
                        {stu.name}
                        {effectiveFilterClassId === 'ALL' && clsName ? ` — ${clsName}` : ''}
                        {stu.nis ? ` (${stu.nis})` : ''}
                      </option>
                    );
                  })}
                </select>
              </div>
            </div>

            <div className="flex flex-wrap items-center gap-2 shrink-0">
              <button
                type="button"
                onClick={() => onNavigateSection('harian')}
                className="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-white bg-white/15 hover:bg-white/25 border border-white/25 rounded-xl backdrop-blur-xs transition-colors whitespace-nowrap shrink-0 cursor-pointer"
              >
                <Clock className="w-3.5 h-3.5" />
                Rekap Harian
              </button>
              <button
                type="button"
                onClick={() => onNavigateSection('point')}
                className="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-white bg-white/15 hover:bg-white/25 border border-white/25 rounded-xl backdrop-blur-xs transition-colors whitespace-nowrap shrink-0 cursor-pointer"
              >
                <Award className="w-3.5 h-3.5" />
                Data Point
              </button>
              {role === 'guru' && (
                <button
                  type="button"
                  onClick={() => onNavigateSection('catat')}
                  className="inline-flex items-center gap-1.5 px-3.5 py-1.5 text-xs font-bold text-rose-700 bg-white hover:bg-rose-50 rounded-xl shadow-sm transition-colors whitespace-nowrap shrink-0 cursor-pointer"
                >
                  <Plus className="w-3.5 h-3.5" />
                  Catat Pelanggaran
                  <ArrowRight className="w-3.5 h-3.5" />
                </button>
              )}
            </div>
          </div>
        </div>
      ) : section === 'harian' ? (
        <div className="relative overflow-hidden rounded-2xl bg-gradient-to-br from-cyan-600 via-sky-600 to-indigo-700 cbt-animated-gradient text-white shadow-md cbt-fade-up">
          <div
            aria-hidden="true"
            className="pointer-events-none absolute -top-14 -right-10 w-56 h-56 rounded-full bg-white/15 blur-2xl cbt-float-orb"
          />
          <div
            aria-hidden="true"
            className="pointer-events-none absolute -bottom-16 left-1/4 w-48 h-48 rounded-full bg-cyan-300/20 blur-2xl cbt-float-orb-reverse"
          />
          <div
            aria-hidden="true"
            className="pointer-events-none absolute inset-y-0 left-0 w-1/3 bg-gradient-to-r from-transparent via-white/10 to-transparent -skew-x-12 cbt-shimmer-sweep"
          />
          <div className="relative px-4 py-3.5 md:px-5 md:py-4 flex items-start gap-3">
            <div className="w-10 h-10 rounded-xl bg-white/20 border border-white/30 backdrop-blur-xs flex items-center justify-center shrink-0 mt-0.5 shadow-xs">
              <Clock className="w-5 h-5 text-white" />
            </div>
            <div className="min-w-0 max-w-3xl space-y-0.5">
              <div className="flex flex-wrap items-center gap-2 text-[11px] font-medium text-cyan-50">
                <span>Pemantauan Harian</span>
                <span aria-hidden="true">·</span>
                <span className="font-mono tabular-nums">
                  {dailyRecapRecords.length} catatan tampil
                </span>
                <span aria-hidden="true">·</span>
                <span className="font-mono tabular-nums">
                  {todayViolationsCount} kasus hari ini
                </span>
                <span aria-hidden="true">·</span>
                <span className="font-mono tabular-nums">
                  +{dailyRecapRecords.reduce((sum, r) => sum + r.points, 0)} poin aktif
                </span>
              </div>
              <h2 className="text-lg md:text-xl font-bold tracking-tight text-white">
                {sectionMeta[section].title}
              </h2>
              <p className="text-xs text-cyan-50/95 leading-snug">
                {sectionMeta[section].description}
              </p>
            </div>
          </div>

          {/* Filter & Tombol Fungsi di Bagian Bawah Hero */}
          <div className="relative border-t border-white/15 bg-slate-950/15 backdrop-blur-xs px-4 py-2.5 md:px-5 flex flex-wrap items-end justify-between gap-3">
            <div className="flex flex-wrap items-end gap-2.5">
              <div className="flex flex-col gap-1">
                <label
                  htmlFor="discipline-grade-level"
                  className="text-[11px] font-semibold text-cyan-50 inline-flex items-center gap-1"
                >
                  <span>1. Pilih Kelas Tingkat</span>
                  {lockClassSelection && (
                    <span className="inline-flex items-center gap-0.5 text-[10px] font-semibold text-amber-200 bg-amber-950/35 border border-amber-300/40 px-1.5 py-0.5 rounded">
                      <Lock className="w-2.5 h-2.5" />
                      Terkunci
                    </span>
                  )}
                </label>
                <select
                  id="discipline-grade-level"
                  value={effectiveFilterGradeLevel}
                  disabled={lockClassSelection}
                  onChange={(e) => {
                    setFilterGradeLevel(e.target.value);
                    setFilterClassId('ALL');
                    setFilterStudentId('ALL');
                  }}
                  aria-label="Filter Kelas Tingkat Kedisiplinan"
                  className="px-2.5 py-1.5 text-xs font-semibold border border-white/60 rounded-lg bg-white text-slate-800 disabled:bg-white/75 disabled:text-slate-600 focus:outline-none focus:ring-2 focus:ring-cyan-300 min-w-[145px] shadow-xs"
                >
                  {gradeLevelOptions.map((lvl) => (
                    <option key={lvl} value={lvl}>
                      {lvl}
                    </option>
                  ))}
                </select>
              </div>

              <div className="flex flex-col gap-1">
                <label
                  htmlFor="discipline-class-choice"
                  className="text-[11px] font-semibold text-cyan-50 inline-flex items-center gap-1"
                >
                  <span>2. Pilih Kelas</span>
                  {lockClassSelection && (
                    <span className="inline-flex items-center gap-0.5 text-[10px] font-semibold text-amber-200 bg-amber-950/35 border border-amber-300/40 px-1.5 py-0.5 rounded">
                      <Lock className="w-2.5 h-2.5" />
                      Terkunci
                    </span>
                  )}
                </label>
                <select
                  id="discipline-class-choice"
                  value={effectiveFilterClassId}
                  onChange={(e) => {
                    setFilterClassId(e.target.value);
                    setFilterStudentId('ALL');
                  }}
                  disabled={lockClassSelection || filterClassesByGrade.length === 0}
                  aria-label="Filter Kelas Kedisiplinan"
                  className="px-2.5 py-1.5 text-xs font-semibold border border-white/60 rounded-lg bg-white text-slate-800 disabled:bg-white/75 disabled:text-slate-600 focus:outline-none focus:ring-2 focus:ring-cyan-300 min-w-[165px] shadow-xs"
                >
                  {!lockClassSelection && (
                    <option value="ALL">
                      {!effectiveFilterGradeLevel
                        ? 'Semua Kelas'
                        : `Semua Kelas (${effectiveFilterGradeLevel})`}
                    </option>
                  )}
                  {filterClassesByGrade.map((c) => (
                    <option key={c.id} value={c.id}>
                      {c.name}
                    </option>
                  ))}
                </select>
              </div>

              <div className="flex flex-col gap-1">
                <label
                  htmlFor="discipline-student-choice"
                  className="text-[11px] font-semibold text-cyan-50 inline-flex items-center gap-1"
                >
                  <span>3. Pilih Nama Siswa</span>
                  {lockStudentSelection && (
                    <span className="inline-flex items-center gap-0.5 text-[10px] font-semibold text-amber-200 bg-amber-950/35 border border-amber-300/40 px-1.5 py-0.5 rounded">
                      <Lock className="w-2.5 h-2.5" />
                      Terkunci
                    </span>
                  )}
                </label>
                <select
                  id="discipline-student-choice"
                  value={effectiveFilterStudentId}
                  onChange={(e) => setFilterStudentId(e.target.value)}
                  disabled={lockStudentSelection || filterStudentsOptions.length === 0}
                  aria-label="Filter Nama Siswa Kedisiplinan"
                  className="px-2.5 py-1.5 text-xs font-semibold border border-white/60 rounded-lg bg-white text-slate-800 disabled:bg-white/75 disabled:text-slate-600 focus:outline-none focus:ring-2 focus:ring-cyan-300 min-w-[195px] max-w-[250px] shadow-xs"
                >
                  {!lockStudentSelection && <option value="ALL">Semua Siswa</option>}
                  {(lockStudentSelection
                    ? filterStudentsOptions.filter((stu) => stu.id === effectiveFilterStudentId)
                    : filterStudentsOptions
                  ).map((stu) => {
                    const clsName = classes.find((c) => c.id === stu.classId)?.name;
                    return (
                      <option key={stu.id} value={stu.id}>
                        {stu.name}
                        {effectiveFilterClassId === 'ALL' && clsName ? ` — ${clsName}` : ''}
                        {stu.nis ? ` (${stu.nis})` : ''}
                      </option>
                    );
                  })}
                </select>
              </div>
            </div>

            <div className="flex flex-wrap items-center gap-2 shrink-0">
              <button
                type="button"
                onClick={() => onNavigateSection('kategori')}
                className="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-white bg-white/15 hover:bg-white/25 border border-white/25 rounded-xl backdrop-blur-xs transition-colors whitespace-nowrap shrink-0 cursor-pointer"
              >
                <ClipboardList className="w-3.5 h-3.5" />
                Kelola Kategori
              </button>
              <button
                type="button"
                onClick={() => handleExportViolationsExcel('harian')}
                className="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-white bg-emerald-500/85 hover:bg-emerald-500 border border-white/25 rounded-xl backdrop-blur-xs transition-colors whitespace-nowrap shrink-0 cursor-pointer shadow-xs"
              >
                <FileSpreadsheet className="w-3.5 h-3.5" />
                Unduh Excel
              </button>
              {isAdmin && (
                <button
                  type="button"
                  onClick={() => {
                    setRecError('');
                    setRecNotice('');
                    setRecListNotice('');
                    setConfirmDeleteAllRecords(true);
                  }}
                  disabled={disciplineRecords.length === 0 || deletingAllRecords}
                  className="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-white bg-rose-500/85 hover:bg-rose-500 border border-white/25 disabled:opacity-50 rounded-xl backdrop-blur-xs transition-colors whitespace-nowrap shrink-0 cursor-pointer"
                >
                  <Trash2 className="w-3.5 h-3.5" />
                  Hapus Semua
                </button>
              )}
              {role === 'guru' && (
                <button
                  type="button"
                  onClick={() => onNavigateSection('catat')}
                  className="inline-flex items-center gap-1.5 px-3.5 py-1.5 text-xs font-bold text-sky-700 bg-white hover:bg-sky-50 rounded-xl shadow-sm transition-colors whitespace-nowrap shrink-0 cursor-pointer"
                >
                  <Plus className="w-3.5 h-3.5" />
                  Catat Pelanggaran
                  <ArrowRight className="w-3.5 h-3.5" />
                </button>
              )}
            </div>
          </div>
        </div>
      ) : section === 'bulanan' ? (
        <div className="relative overflow-hidden rounded-2xl bg-gradient-to-br from-emerald-600 via-teal-600 to-cyan-700 cbt-animated-gradient text-white shadow-md cbt-fade-up">
          <div
            aria-hidden="true"
            className="pointer-events-none absolute -top-14 -right-10 w-56 h-56 rounded-full bg-white/15 blur-2xl cbt-float-orb"
          />
          <div
            aria-hidden="true"
            className="pointer-events-none absolute -bottom-16 left-1/4 w-48 h-48 rounded-full bg-emerald-300/20 blur-2xl cbt-float-orb-reverse"
          />
          <div
            aria-hidden="true"
            className="pointer-events-none absolute inset-y-0 left-0 w-1/3 bg-gradient-to-r from-transparent via-white/10 to-transparent -skew-x-12 cbt-shimmer-sweep"
          />
          <div className="relative px-4 py-3.5 md:px-5 md:py-4 flex items-start gap-3">
            <div className="w-10 h-10 rounded-xl bg-white/20 border border-white/30 backdrop-blur-xs flex items-center justify-center shrink-0 mt-0.5 shadow-xs">
              <Calendar className="w-5 h-5 text-white" />
            </div>
            <div className="min-w-0 max-w-3xl space-y-0.5">
              <div className="flex flex-wrap items-center gap-2 text-[11px] font-medium text-emerald-50">
                <span>Pemantauan Bulanan</span>
                <span aria-hidden="true">·</span>
                <span>{formatMonthLabel(recapMonth)}</span>
                <span aria-hidden="true">·</span>
                <span className="font-mono tabular-nums">
                  {monthlyRecapRows.length} siswa tercatat
                </span>
                <span aria-hidden="true">·</span>
                <span className="font-mono tabular-nums">
                  {monthlyRecapRecords.filter((r) => !r.isCompleted).length} kasus aktif
                </span>
                <span aria-hidden="true">·</span>
                <span className="font-mono tabular-nums">
                  +{monthlyRecapRecords.reduce((sum, r) => sum + r.points, 0)} poin aktif
                </span>
              </div>
              <h2 className="text-lg md:text-xl font-bold tracking-tight text-white">
                {sectionMeta[section].title}
              </h2>
              <p className="text-xs text-emerald-50/95 leading-snug">
                {sectionMeta[section].description}
              </p>
            </div>
          </div>

          {/* Filter & Tombol Fungsi di Bagian Bawah Hero */}
          <div className="relative border-t border-white/15 bg-slate-950/15 backdrop-blur-xs px-4 py-2.5 md:px-5 flex flex-wrap items-end justify-between gap-3">
            <div className="flex flex-wrap items-end gap-2.5">
              <div className="flex flex-col gap-1">
                <label
                  htmlFor="discipline-grade-level"
                  className="text-[11px] font-semibold text-emerald-50 inline-flex items-center gap-1"
                >
                  <span>1. Pilih Kelas Tingkat</span>
                  {lockClassSelection && (
                    <span className="inline-flex items-center gap-0.5 text-[10px] font-semibold text-amber-200 bg-amber-950/35 border border-amber-300/40 px-1.5 py-0.5 rounded">
                      <Lock className="w-2.5 h-2.5" />
                      Terkunci
                    </span>
                  )}
                </label>
                <select
                  id="discipline-grade-level"
                  value={effectiveFilterGradeLevel}
                  disabled={lockClassSelection}
                  onChange={(e) => {
                    setFilterGradeLevel(e.target.value);
                    setFilterClassId('ALL');
                    setFilterStudentId('ALL');
                  }}
                  aria-label="Filter Kelas Tingkat Kedisiplinan"
                  className="px-2.5 py-1.5 text-xs font-semibold border border-white/60 rounded-lg bg-white text-slate-800 disabled:bg-white/75 disabled:text-slate-600 focus:outline-none focus:ring-2 focus:ring-emerald-300 min-w-[145px] shadow-xs"
                >
                  {gradeLevelOptions.map((lvl) => (
                    <option key={lvl} value={lvl}>
                      {lvl}
                    </option>
                  ))}
                </select>
              </div>

              <div className="flex flex-col gap-1">
                <label
                  htmlFor="discipline-class-choice"
                  className="text-[11px] font-semibold text-emerald-50 inline-flex items-center gap-1"
                >
                  <span>2. Pilih Kelas</span>
                  {lockClassSelection && (
                    <span className="inline-flex items-center gap-0.5 text-[10px] font-semibold text-amber-200 bg-amber-950/35 border border-amber-300/40 px-1.5 py-0.5 rounded">
                      <Lock className="w-2.5 h-2.5" />
                      Terkunci
                    </span>
                  )}
                </label>
                <select
                  id="discipline-class-choice"
                  value={effectiveFilterClassId}
                  onChange={(e) => {
                    setFilterClassId(e.target.value);
                    setFilterStudentId('ALL');
                  }}
                  disabled={lockClassSelection || filterClassesByGrade.length === 0}
                  aria-label="Filter Kelas Kedisiplinan"
                  className="px-2.5 py-1.5 text-xs font-semibold border border-white/60 rounded-lg bg-white text-slate-800 disabled:bg-white/75 disabled:text-slate-600 focus:outline-none focus:ring-2 focus:ring-emerald-300 min-w-[165px] shadow-xs"
                >
                  {!lockClassSelection && (
                    <option value="ALL">
                      {!effectiveFilterGradeLevel
                        ? 'Semua Kelas'
                        : `Semua Kelas (${effectiveFilterGradeLevel})`}
                    </option>
                  )}
                  {filterClassesByGrade.map((c) => (
                    <option key={c.id} value={c.id}>
                      {c.name}
                    </option>
                  ))}
                </select>
              </div>

              <div className="flex flex-col gap-1">
                <label
                  htmlFor="discipline-student-choice"
                  className="text-[11px] font-semibold text-emerald-50 inline-flex items-center gap-1"
                >
                  <span>3. Pilih Nama Siswa</span>
                  {lockStudentSelection && (
                    <span className="inline-flex items-center gap-0.5 text-[10px] font-semibold text-amber-200 bg-amber-950/35 border border-amber-300/40 px-1.5 py-0.5 rounded">
                      <Lock className="w-2.5 h-2.5" />
                      Terkunci
                    </span>
                  )}
                </label>
                <select
                  id="discipline-student-choice"
                  value={effectiveFilterStudentId}
                  onChange={(e) => setFilterStudentId(e.target.value)}
                  disabled={lockStudentSelection || filterStudentsOptions.length === 0}
                  aria-label="Filter Nama Siswa Kedisiplinan"
                  className="px-2.5 py-1.5 text-xs font-semibold border border-white/60 rounded-lg bg-white text-slate-800 disabled:bg-white/75 disabled:text-slate-600 focus:outline-none focus:ring-2 focus:ring-emerald-300 min-w-[195px] max-w-[250px] shadow-xs"
                >
                  {!lockStudentSelection && <option value="ALL">Semua Siswa</option>}
                  {(lockStudentSelection
                    ? filterStudentsOptions.filter((stu) => stu.id === effectiveFilterStudentId)
                    : filterStudentsOptions
                  ).map((stu) => {
                    const clsName = classes.find((c) => c.id === stu.classId)?.name;
                    return (
                      <option key={stu.id} value={stu.id}>
                        {stu.name}
                        {effectiveFilterClassId === 'ALL' && clsName ? ` — ${clsName}` : ''}
                        {stu.nis ? ` (${stu.nis})` : ''}
                      </option>
                    );
                  })}
                </select>
              </div>
            </div>

            <div className="flex flex-wrap items-center gap-2 shrink-0">
              <button
                type="button"
                onClick={() => onNavigateSection('kategori')}
                className="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-white bg-white/15 hover:bg-white/25 border border-white/25 rounded-xl backdrop-blur-xs transition-colors whitespace-nowrap shrink-0 cursor-pointer"
              >
                <ClipboardList className="w-3.5 h-3.5" />
                Kelola Kategori
              </button>
              <button
                type="button"
                onClick={() => handleExportViolationsExcel('bulanan')}
                className="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-white bg-teal-900/45 hover:bg-teal-900/65 border border-white/25 rounded-xl backdrop-blur-xs transition-colors whitespace-nowrap shrink-0 cursor-pointer shadow-xs"
              >
                <FileSpreadsheet className="w-3.5 h-3.5" />
                Unduh Excel
              </button>
              {role === 'guru' && (
                <button
                  type="button"
                  onClick={() => onNavigateSection('catat')}
                  className="inline-flex items-center gap-1.5 px-3.5 py-1.5 text-xs font-bold text-teal-700 bg-white hover:bg-emerald-50 rounded-xl shadow-sm transition-colors whitespace-nowrap shrink-0 cursor-pointer"
                >
                  <Plus className="w-3.5 h-3.5" />
                  Catat Pelanggaran
                  <ArrowRight className="w-3.5 h-3.5" />
                </button>
              )}
            </div>
          </div>
        </div>
      ) : section === 'tahunan' ? (
        <div className="relative overflow-hidden rounded-2xl bg-gradient-to-br from-orange-500 via-rose-600 to-fuchsia-700 cbt-animated-gradient text-white shadow-md cbt-fade-up">
          <div
            aria-hidden="true"
            className="pointer-events-none absolute -top-14 -right-10 w-56 h-56 rounded-full bg-white/15 blur-2xl cbt-float-orb"
          />
          <div
            aria-hidden="true"
            className="pointer-events-none absolute -bottom-16 left-1/4 w-48 h-48 rounded-full bg-amber-300/20 blur-2xl cbt-float-orb-reverse"
          />
          <div
            aria-hidden="true"
            className="pointer-events-none absolute inset-y-0 left-0 w-1/3 bg-gradient-to-r from-transparent via-white/10 to-transparent -skew-x-12 cbt-shimmer-sweep"
          />
          <div className="relative px-4 py-3.5 md:px-5 md:py-4 flex items-start gap-3">
            <div className="w-10 h-10 rounded-xl bg-white/20 border border-white/30 backdrop-blur-xs flex items-center justify-center shrink-0 mt-0.5 shadow-xs">
              <BarChart3 className="w-5 h-5 text-white" />
            </div>
            <div className="min-w-0 max-w-3xl space-y-0.5">
              <div className="flex flex-wrap items-center gap-2 text-[11px] font-medium text-rose-50">
                <span>Pemantauan Tahunan</span>
                <span aria-hidden="true">·</span>
                <span className="font-mono tabular-nums">Tahun {recapYear}</span>
                <span aria-hidden="true">·</span>
                <span>
                  {yearlyPeriod === 'sem1'
                    ? 'Semester 1 (Jul–Des)'
                    : yearlyPeriod === 'sem2'
                    ? 'Semester 2 (Jan–Jun)'
                    : 'Semua (Jan–Des)'}
                </span>
                <span aria-hidden="true">·</span>
                <span className="font-mono tabular-nums">
                  {yearlyRecapRows.length} siswa tercatat
                </span>
                <span aria-hidden="true">·</span>
                <span className="font-mono tabular-nums">
                  {yearlyRecapRecords.filter((r) => !r.isCompleted).length} kasus aktif
                </span>
                <span aria-hidden="true">·</span>
                <span className="font-mono tabular-nums">
                  +{yearlyRecapRecords.reduce((sum, r) => sum + r.points, 0)} poin aktif
                </span>
              </div>
              <h2 className="text-lg md:text-xl font-bold tracking-tight text-white">
                {sectionMeta[section].title}
              </h2>
              <p className="text-xs text-rose-50/95 leading-snug">
                {sectionMeta[section].description}
              </p>
            </div>
          </div>

          {/* Filter & Tombol Fungsi di Bagian Bawah Hero */}
          <div className="relative border-t border-white/15 bg-slate-950/15 backdrop-blur-xs px-4 py-2.5 md:px-5 flex flex-wrap items-end justify-between gap-3">
            <div className="flex flex-wrap items-end gap-2.5">
              <div className="flex flex-col gap-1">
                <label
                  htmlFor="discipline-grade-level"
                  className="text-[11px] font-semibold text-rose-50 inline-flex items-center gap-1"
                >
                  <span>1. Pilih Kelas Tingkat</span>
                  {lockClassSelection && (
                    <span className="inline-flex items-center gap-0.5 text-[10px] font-semibold text-amber-200 bg-amber-950/35 border border-amber-300/40 px-1.5 py-0.5 rounded">
                      <Lock className="w-2.5 h-2.5" />
                      Terkunci
                    </span>
                  )}
                </label>
                <select
                  id="discipline-grade-level"
                  value={effectiveFilterGradeLevel}
                  disabled={lockClassSelection}
                  onChange={(e) => {
                    setFilterGradeLevel(e.target.value);
                    setFilterClassId('ALL');
                    setFilterStudentId('ALL');
                  }}
                  aria-label="Filter Kelas Tingkat Kedisiplinan"
                  className="px-2.5 py-1.5 text-xs font-semibold border border-white/60 rounded-lg bg-white text-slate-800 disabled:bg-white/75 disabled:text-slate-600 focus:outline-none focus:ring-2 focus:ring-rose-300 min-w-[145px] shadow-xs"
                >
                  {gradeLevelOptions.map((lvl) => (
                    <option key={lvl} value={lvl}>
                      {lvl}
                    </option>
                  ))}
                </select>
              </div>

              <div className="flex flex-col gap-1">
                <label
                  htmlFor="discipline-class-choice"
                  className="text-[11px] font-semibold text-rose-50 inline-flex items-center gap-1"
                >
                  <span>2. Pilih Kelas</span>
                  {lockClassSelection && (
                    <span className="inline-flex items-center gap-0.5 text-[10px] font-semibold text-amber-200 bg-amber-950/35 border border-amber-300/40 px-1.5 py-0.5 rounded">
                      <Lock className="w-2.5 h-2.5" />
                      Terkunci
                    </span>
                  )}
                </label>
                <select
                  id="discipline-class-choice"
                  value={effectiveFilterClassId}
                  onChange={(e) => {
                    setFilterClassId(e.target.value);
                    setFilterStudentId('ALL');
                  }}
                  disabled={lockClassSelection || filterClassesByGrade.length === 0}
                  aria-label="Filter Kelas Kedisiplinan"
                  className="px-2.5 py-1.5 text-xs font-semibold border border-white/60 rounded-lg bg-white text-slate-800 disabled:bg-white/75 disabled:text-slate-600 focus:outline-none focus:ring-2 focus:ring-rose-300 min-w-[165px] shadow-xs"
                >
                  {!lockClassSelection && (
                    <option value="ALL">
                      {!effectiveFilterGradeLevel
                        ? 'Semua Kelas'
                        : `Semua Kelas (${effectiveFilterGradeLevel})`}
                    </option>
                  )}
                  {filterClassesByGrade.map((c) => (
                    <option key={c.id} value={c.id}>
                      {c.name}
                    </option>
                  ))}
                </select>
              </div>

              <div className="flex flex-col gap-1">
                <label
                  htmlFor="discipline-student-choice"
                  className="text-[11px] font-semibold text-rose-50 inline-flex items-center gap-1"
                >
                  <span>3. Pilih Nama Siswa</span>
                  {lockStudentSelection && (
                    <span className="inline-flex items-center gap-0.5 text-[10px] font-semibold text-amber-200 bg-amber-950/35 border border-amber-300/40 px-1.5 py-0.5 rounded">
                      <Lock className="w-2.5 h-2.5" />
                      Terkunci
                    </span>
                  )}
                </label>
                <select
                  id="discipline-student-choice"
                  value={effectiveFilterStudentId}
                  onChange={(e) => setFilterStudentId(e.target.value)}
                  disabled={lockStudentSelection || filterStudentsOptions.length === 0}
                  aria-label="Filter Nama Siswa Kedisiplinan"
                  className="px-2.5 py-1.5 text-xs font-semibold border border-white/60 rounded-lg bg-white text-slate-800 disabled:bg-white/75 disabled:text-slate-600 focus:outline-none focus:ring-2 focus:ring-rose-300 min-w-[195px] max-w-[250px] shadow-xs"
                >
                  {!lockStudentSelection && <option value="ALL">Semua Siswa</option>}
                  {(lockStudentSelection
                    ? filterStudentsOptions.filter((stu) => stu.id === effectiveFilterStudentId)
                    : filterStudentsOptions
                  ).map((stu) => {
                    const clsName = classes.find((c) => c.id === stu.classId)?.name;
                    return (
                      <option key={stu.id} value={stu.id}>
                        {stu.name}
                        {effectiveFilterClassId === 'ALL' && clsName ? ` — ${clsName}` : ''}
                        {stu.nis ? ` (${stu.nis})` : ''}
                      </option>
                    );
                  })}
                </select>
              </div>
            </div>

            <div className="flex flex-wrap items-center gap-2 shrink-0">
              <button
                type="button"
                onClick={() => onNavigateSection('kategori')}
                className="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-white bg-white/15 hover:bg-white/25 border border-white/25 rounded-xl backdrop-blur-xs transition-colors whitespace-nowrap shrink-0 cursor-pointer"
              >
                <ClipboardList className="w-3.5 h-3.5" />
                Kelola Kategori
              </button>
              <button
                type="button"
                onClick={() => handleExportViolationsExcel('tahunan')}
                className="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-white bg-emerald-500/85 hover:bg-emerald-500 border border-white/25 rounded-xl backdrop-blur-xs transition-colors whitespace-nowrap shrink-0 cursor-pointer shadow-xs"
              >
                <FileSpreadsheet className="w-3.5 h-3.5" />
                Unduh Excel
              </button>
              {role === 'guru' && (
                <button
                  type="button"
                  onClick={() => onNavigateSection('catat')}
                  className="inline-flex items-center gap-1.5 px-3.5 py-1.5 text-xs font-bold text-rose-700 bg-white hover:bg-rose-50 rounded-xl shadow-sm transition-colors whitespace-nowrap shrink-0 cursor-pointer"
                >
                  <Plus className="w-3.5 h-3.5" />
                  Catat Pelanggaran
                  <ArrowRight className="w-3.5 h-3.5" />
                </button>
              )}
            </div>
          </div>
        </div>
      ) : null}

      {/* 4-Column Summary Strip */}
      {section === 'catat' ||
      section === 'point' ||
      section === 'kategori' ||
      section === 'tindak-lanjut' ||
      section === 'harian' ||
      section === 'bulanan' ||
      section === 'tahunan' ? (
        <div className="grid grid-cols-2 lg:grid-cols-4 gap-2.5 sm:gap-3">
          <div className="bg-gradient-to-br from-rose-50 via-red-50/70 to-pink-100/70 border border-rose-200/80 rounded-2xl px-3.5 py-3 shadow-xs cbt-fade-up cbt-stagger-1">
            <div className="flex items-start justify-between gap-2">
              <div>
                <div className="text-xs font-semibold text-rose-800">Pelanggaran Aktif</div>
                <div className="text-xl font-bold text-slate-900 font-mono tabular-nums mt-0.5">
                  {totalViolations}
                </div>
              </div>
              <span className="p-2 rounded-xl bg-gradient-to-br from-rose-500 to-red-600 text-white shadow-xs shrink-0">
                <ShieldAlert className="w-4 h-4" />
              </span>
            </div>
            <div className="mt-2 h-1.5 w-full rounded-full bg-rose-200/70 overflow-hidden">
              <div
                className="h-full rounded-full bg-gradient-to-r from-rose-500 to-red-600 cbt-bar-grow"
                style={{ width: `${Math.min(100, totalViolations > 0 ? Math.max(18, totalViolations * 8) : 8)}%` }}
              />
            </div>
          </div>

          <div className="bg-gradient-to-br from-amber-50 via-orange-50/70 to-yellow-100/70 border border-amber-200/80 rounded-2xl px-3.5 py-3 shadow-xs cbt-fade-up cbt-stagger-2">
            <div className="flex items-start justify-between gap-2">
              <div>
                <div className="text-xs font-semibold text-amber-800">Belum Ditindak</div>
                <div className="text-xl font-bold text-slate-900 font-mono tabular-nums mt-0.5">
                  {pendingFollowUpCount}
                </div>
              </div>
              <span className="p-2 rounded-xl bg-gradient-to-br from-amber-500 to-orange-600 text-white shadow-xs shrink-0">
                <AlertTriangle className="w-4 h-4" />
              </span>
            </div>
            <div className="mt-2 h-1.5 w-full rounded-full bg-amber-200/70 overflow-hidden">
              <div
                className="h-full rounded-full bg-gradient-to-r from-amber-500 to-orange-600 cbt-bar-grow"
                style={{
                  width: `${
                    totalViolations + handledFollowUpCount > 0
                      ? Math.max(10, Math.round((pendingFollowUpCount / Math.max(1, pendingFollowUpCount + handledFollowUpCount)) * 100))
                      : 8
                  }%`,
                }}
              />
            </div>
          </div>

          <div className="bg-gradient-to-br from-emerald-50 via-teal-50/70 to-cyan-100/70 border border-emerald-200/80 rounded-2xl px-3.5 py-3 shadow-xs cbt-fade-up cbt-stagger-3">
            <div className="flex items-start justify-between gap-2">
              <div>
                <div className="text-xs font-semibold text-emerald-800">Ditangani / Selesai</div>
                <div className="text-xl font-bold text-slate-900 font-mono tabular-nums mt-0.5">
                  {handledFollowUpCount}
                </div>
              </div>
              <span className="p-2 rounded-xl bg-gradient-to-br from-emerald-500 to-teal-600 text-white shadow-xs shrink-0">
                <CheckCircle2 className="w-4 h-4" />
              </span>
            </div>
            <div className="mt-2 h-1.5 w-full rounded-full bg-emerald-200/70 overflow-hidden">
              <div
                className="h-full rounded-full bg-gradient-to-r from-emerald-500 to-teal-600 cbt-bar-grow"
                style={{
                  width: `${
                    pendingFollowUpCount + handledFollowUpCount > 0
                      ? Math.max(10, Math.round((handledFollowUpCount / Math.max(1, pendingFollowUpCount + handledFollowUpCount)) * 100))
                      : 8
                  }%`,
                }}
              />
            </div>
          </div>

          <div className="bg-gradient-to-br from-indigo-50 via-violet-50/70 to-sky-100/70 border border-indigo-200/80 rounded-2xl px-3.5 py-3 shadow-xs cbt-fade-up cbt-stagger-4">
            <div className="flex items-start justify-between gap-2">
              <div>
                <div className="text-xs font-semibold text-indigo-800">Total Point Tercatat</div>
                <div className="text-xl font-bold text-slate-900 font-mono tabular-nums mt-0.5">
                  {totalPointsRecorded}
                </div>
              </div>
              <span className="p-2 rounded-xl bg-gradient-to-br from-indigo-500 to-violet-600 text-white shadow-xs shrink-0">
                <Users className="w-4 h-4" />
              </span>
            </div>
            <div className="mt-2 h-1.5 w-full rounded-full bg-indigo-200/70 overflow-hidden">
              <div
                className="h-full rounded-full bg-gradient-to-r from-indigo-500 to-violet-600 cbt-bar-grow"
                style={{ width: `${Math.min(100, totalPointsRecorded > 0 ? Math.max(16, Math.round(totalPointsRecorded / 2)) : 8)}%` }}
              />
            </div>
          </div>
        </div>
      ) : (
        <div className="grid grid-cols-2 lg:grid-cols-4 gap-4">
          <div className="bg-gradient-to-br from-rose-50/90 via-white to-red-50/60 border border-rose-200/80 rounded-2xl overflow-hidden shadow-xs">
            <div className="h-1.5 bg-gradient-to-r from-red-500 to-rose-500" />
            <div className="px-5 py-4">
              <div className="text-xs font-semibold text-rose-700">Total Pelanggaran</div>
              <div className="text-2xl font-bold text-slate-900 font-mono tabular-nums mt-1">
                {totalViolations}
              </div>
            </div>
          </div>
          <div className="bg-gradient-to-br from-amber-50/90 via-white to-orange-50/60 border border-amber-200/80 rounded-2xl overflow-hidden shadow-xs">
            <div className="h-1.5 bg-gradient-to-r from-amber-500 to-orange-500" />
            <div className="px-5 py-4">
              <div className="text-xs font-semibold text-amber-800">Belum Ditindak</div>
              <div className="text-2xl font-bold text-slate-900 font-mono tabular-nums mt-1">
                {pendingFollowUpCount}
              </div>
            </div>
          </div>
          <div className="bg-gradient-to-br from-emerald-50/90 via-white to-teal-50/60 border border-emerald-200/80 rounded-2xl overflow-hidden shadow-xs">
            <div className="h-1.5 bg-gradient-to-r from-emerald-500 to-teal-500" />
            <div className="px-5 py-4">
              <div className="text-xs font-semibold text-emerald-800">Ditangani / Selesai</div>
              <div className="text-2xl font-bold text-slate-900 font-mono tabular-nums mt-1">
                {handledFollowUpCount}
              </div>
            </div>
          </div>
          <div className="bg-gradient-to-br from-indigo-50/90 via-white to-violet-50/60 border border-indigo-200/80 rounded-2xl overflow-hidden shadow-xs">
            <div className="h-1.5 bg-gradient-to-r from-indigo-500 to-violet-500" />
            <div className="px-5 py-4">
              <div className="text-xs font-semibold text-indigo-800">Total Point Tercatat</div>
              <div className="text-2xl font-bold text-slate-900 font-mono tabular-nums mt-1">
                {totalPointsRecorded}
              </div>
            </div>
          </div>
        </div>
      )}

      {/* SECTION: CATAT PELANGGARAN SISWA */}
      {section === 'catat' && (
        role === 'guru' ? (
          <div className="space-y-3.5 cbt-fade-up cbt-stagger-2">
            <form
              onSubmit={handleCreateRecord}
              className="bg-white border border-rose-200/80 rounded-2xl overflow-hidden shadow-xs"
            >
              <div className="h-1 bg-gradient-to-r from-rose-500 via-orange-500 to-indigo-500" />
              <div className="px-4 py-3 bg-gradient-to-r from-rose-50/80 via-orange-50/40 to-indigo-50/40 border-b border-rose-100 flex flex-wrap items-center justify-between gap-2.5">
                <div className="flex items-center gap-2.5">
                  <span className="p-2 rounded-xl bg-gradient-to-br from-rose-500 to-orange-500 text-white shadow-xs shrink-0">
                    <ShieldAlert className="w-4 h-4" />
                  </span>
                  <div>
                    <h3 className="text-sm font-bold text-slate-900">
                      Formulir Catat Pelanggaran Siswa
                    </h3>
                    <p className="text-[11px] text-slate-600">
                      Lengkapi identitas siswa, pilih satu atau beberapa jenis pelanggaran, lalu simpan catatan.
                    </p>
                  </div>
                </div>
                <div className="flex flex-wrap items-center gap-1.5 shrink-0">
                  <button
                    type="button"
                    onClick={handleDownloadRecordsTemplate}
                    className="inline-flex items-center gap-1.5 px-2.5 py-1 text-xs font-semibold text-emerald-800 bg-emerald-50 hover:bg-emerald-100 border border-emerald-200 rounded-lg shadow-2xs transition-colors whitespace-nowrap shrink-0 cursor-pointer"
                  >
                    <FileSpreadsheet className="w-3.5 h-3.5 text-emerald-600" />
                    Template Excel
                  </button>
                  <label
                    className={`inline-flex items-center gap-1.5 px-2.5 py-1 text-xs font-semibold text-indigo-800 bg-indigo-50 hover:bg-indigo-100 border border-indigo-200 rounded-lg shadow-2xs transition-colors whitespace-nowrap shrink-0 cursor-pointer ${
                      importingRecords ? 'opacity-60 pointer-events-none' : ''
                    }`}
                  >
                    {importingRecords ? (
                      <Loader2 className="w-3.5 h-3.5 text-indigo-600 animate-spin" />
                    ) : (
                      <Upload className="w-3.5 h-3.5 text-indigo-600" />
                    )}
                    <span>{importingRecords ? 'Mengimpor...' : 'Impor Excel'}</span>
                    <input
                      type="file"
                      accept=".xlsx,.xls,.csv"
                      onChange={handleImportRecordsExcel}
                      className="sr-only"
                    />
                  </label>
                  <button
                    type="button"
                    onClick={() => onNavigateSection('kategori')}
                    className="inline-flex items-center gap-1.5 px-2.5 py-1 text-xs font-semibold text-fuchsia-800 bg-fuchsia-50 hover:bg-fuchsia-100 border border-fuchsia-200 rounded-lg transition-colors whitespace-nowrap shrink-0 cursor-pointer"
                  >
                    Kelola Kategori
                    <ArrowRight className="w-3.5 h-3.5" />
                  </button>
                </div>
              </div>

              <div className="p-4 space-y-3">
                {recImportNotice && (
                  <div
                    className={`rounded-xl border px-3 py-2.5 text-xs font-medium flex flex-wrap items-center justify-between gap-2 ${
                      recImportTone === 'success'
                        ? 'bg-emerald-50 border-emerald-200 text-emerald-900'
                        : 'bg-amber-50 border-amber-200 text-amber-900'
                    }`}
                  >
                    <span className="inline-flex items-center gap-2 min-w-0">
                      {recImportTone === 'success' ? (
                        <CheckCircle2 className="w-4 h-4 text-emerald-600 shrink-0" />
                      ) : (
                        <AlertTriangle className="w-4 h-4 text-amber-600 shrink-0" />
                      )}
                      <span>{recImportNotice}</span>
                    </span>
                    <div className="flex items-center gap-2 shrink-0">
                      {recImportTone === 'success' && (
                        <button
                          type="button"
                          onClick={() => onNavigateSection('harian')}
                          className="inline-flex items-center gap-1 font-semibold text-emerald-800 hover:text-emerald-950 underline cursor-pointer whitespace-nowrap"
                        >
                          Lihat di Rekap Harian
                          <ArrowRight className="w-3.5 h-3.5" />
                        </button>
                      )}
                      <button
                        type="button"
                        onClick={() => setRecImportNotice('')}
                        aria-label="Tutup pemberitahuan impor"
                        className="p-1 hover:bg-black/5 rounded-md cursor-pointer"
                      >
                        <X className="w-3.5 h-3.5" />
                      </button>
                    </div>
                  </div>
                )}
                {recError && (
                  <div className="text-xs font-medium text-rose-800 bg-rose-50 border border-rose-200 rounded-xl px-3 py-2.5 flex items-center gap-2">
                    <AlertTriangle className="w-4 h-4 text-rose-600 shrink-0" />
                    <span>{recError}</span>
                  </div>
                )}
                {recNotice && (
                  <div className="text-xs font-medium text-emerald-900 bg-gradient-to-r from-emerald-50 to-teal-50 border border-emerald-200 rounded-xl px-3 py-2.5 flex flex-wrap items-center justify-between gap-2">
                    <span className="inline-flex items-center gap-2">
                      <CheckCircle2 className="w-4 h-4 text-emerald-600 shrink-0" />
                      <span>{recNotice}</span>
                    </span>
                    <button
                      type="button"
                      onClick={() => onNavigateSection('harian')}
                      className="inline-flex items-center gap-1 font-semibold text-emerald-800 hover:text-emerald-950 underline cursor-pointer whitespace-nowrap shrink-0"
                    >
                      Lihat di Rekap Harian
                      <ArrowRight className="w-3.5 h-3.5" />
                    </button>
                  </div>
                )}

                {/* Langkah 1: Waktu & Identitas Siswa */}
                <div className="bg-gradient-to-br from-sky-50/60 via-white to-indigo-50/50 border border-indigo-200/70 rounded-xl p-3 space-y-2.5">
                  <div className="flex flex-wrap items-center justify-between gap-2">
                    <div className="flex items-center gap-2">
                      <span className="inline-flex items-center justify-center w-5 h-5 rounded-md bg-gradient-to-br from-indigo-600 to-sky-500 text-white text-[11px] font-bold font-mono tabular-nums">
                        1
                      </span>
                      <span className="text-xs font-bold text-indigo-950">
                        Tanggal Kejadian &amp; Identitas Siswa
                      </span>
                    </div>
                    <span className="text-[11px] font-medium text-slate-500">
                      Pilih Kelas Tingkat terlebih dahulu sebelum memilih Kelas
                    </span>
                  </div>

                  <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-2.5">
                    <div className="lg:col-span-3">
                      <label className="flex items-center gap-1 text-xs font-semibold text-teal-800 mb-1">
                        <Calendar className="w-3.5 h-3.5 text-teal-600" />
                        <span>Tanggal</span>
                      </label>
                      <input
                        type="date"
                        required
                        value={recDate}
                        onChange={(e) => setRecDate(e.target.value)}
                        className="w-full px-2.5 py-1.5 text-xs sm:text-sm font-mono bg-white border border-teal-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-teal-500 focus:border-teal-500"
                      />
                    </div>

                    <div className="lg:col-span-3">
                      <label
                        htmlFor="rec-grade-level"
                        className="flex items-center justify-between gap-1 text-xs font-semibold text-sky-800 mb-1"
                      >
                        <span>Kelas Tingkat</span>
                        {lockClassSelection && (
                          <span className="inline-flex items-center gap-0.5 text-[10px] font-semibold text-amber-800">
                            <Lock className="w-2.5 h-2.5" />
                            Terkunci
                          </span>
                        )}
                      </label>
                      <select
                        id="rec-grade-level"
                        value={effectiveRecGradeLevel}
                        disabled={lockClassSelection}
                        onChange={(e) => {
                          setRecGradeLevel(e.target.value);
                          setRecClassId('');
                          setRecStudentId('');
                        }}
                        className="w-full px-2.5 py-1.5 text-xs sm:text-sm border border-sky-200 rounded-lg bg-white disabled:bg-slate-100 disabled:text-slate-600 disabled:opacity-80 disabled:cursor-not-allowed focus:outline-none focus:ring-2 focus:ring-sky-500"
                      >
                        {lockClassSelection ? (
                          <option value={effectiveRecGradeLevel}>{effectiveRecGradeLevel}</option>
                        ) : (
                          <>
                            <option value="">-- Pilih Tingkat --</option>
                            {gradeLevelOptions.map((lvl) => (
                              <option key={lvl} value={lvl}>
                                {lvl}
                              </option>
                            ))}
                          </>
                        )}
                      </select>
                    </div>

                    <div className="lg:col-span-3">
                      <label
                        htmlFor="rec-class-choice"
                        className="flex items-center justify-between gap-1 text-xs font-semibold text-indigo-800 mb-1"
                      >
                        <span>Pilih Kelas</span>
                        {lockClassSelection && (
                          <span className="inline-flex items-center gap-0.5 text-[10px] font-semibold text-amber-800">
                            <Lock className="w-2.5 h-2.5" />
                            Terkunci
                          </span>
                        )}
                      </label>
                      <select
                        id="rec-class-choice"
                        value={effectiveClassId}
                        onChange={(e) => {
                          setRecClassId(e.target.value);
                          setRecStudentId('');
                        }}
                        disabled={lockClassSelection || !effectiveRecGradeLevel || recClassesByGrade.length === 0}
                        className="w-full px-2.5 py-1.5 text-xs sm:text-sm border border-indigo-200 rounded-lg bg-white disabled:bg-slate-100 disabled:text-slate-600 disabled:opacity-80 disabled:cursor-not-allowed focus:outline-none focus:ring-2 focus:ring-indigo-500"
                      >
                        {lockClassSelection && lockedClassObj ? (
                          <option value={lockedClassObj.id}>{lockedClassObj.name}</option>
                        ) : !effectiveRecGradeLevel ? (
                          <option value="">-- Pilih Tingkat Dulu --</option>
                        ) : recClassesByGrade.length === 0 ? (
                          <option value="">Belum ada kelas</option>
                        ) : (
                          <>
                            <option value="">-- Pilih Kelas --</option>
                            {recClassesByGrade.map((c) => (
                              <option key={c.id} value={c.id}>
                                {c.name}
                              </option>
                            ))}
                          </>
                        )}
                      </select>
                    </div>

                    <div className="lg:col-span-3">
                      <label
                        htmlFor="rec-student-choice"
                        className="block text-xs font-semibold text-violet-800 mb-1"
                      >
                        Nama Siswa
                      </label>
                      <select
                        id="rec-student-choice"
                        value={effectiveStudentId}
                        onChange={(e) => setRecStudentId(e.target.value)}
                        disabled={!effectiveClassId || studentsInSelectedClass.length === 0}
                        className="w-full px-2.5 py-1.5 text-xs sm:text-sm border border-violet-200 rounded-lg bg-white disabled:bg-slate-50 disabled:text-slate-400 disabled:opacity-75 focus:outline-none focus:ring-2 focus:ring-violet-500"
                      >
                        {!effectiveClassId ? (
                          <option value="">-- Pilih Kelas Dulu --</option>
                        ) : studentsInSelectedClass.length === 0 ? (
                          <option value="">Belum ada siswa aktif</option>
                        ) : (
                          <>
                            <option value="">-- Pilih Siswa --</option>
                            {studentsInSelectedClass.map((s) => (
                              <option key={s.id} value={s.id}>
                                {s.name} ({s.nis})
                              </option>
                            ))}
                          </>
                        )}
                      </select>
                    </div>
                  </div>
                </div>

                {/* Langkah 2: Pilih Jenis Pelanggaran */}
                <div className="bg-gradient-to-br from-rose-50/45 via-white to-amber-50/45 border border-rose-200/75 rounded-xl p-3 space-y-2.5">
                  <div className="flex flex-wrap items-center justify-between gap-2">
                    <div className="flex items-center gap-2">
                      <span className="inline-flex items-center justify-center w-5 h-5 rounded-md bg-gradient-to-br from-rose-600 to-orange-500 text-white text-[11px] font-bold font-mono tabular-nums">
                        2
                      </span>
                      <div>
                        <span className="text-xs font-bold text-rose-950">
                          Pilih Jenis Pelanggaran
                        </span>
                        <span className="text-[11px] text-slate-500 ml-1.5">
                          (Bisa pilih lebih dari satu)
                        </span>
                      </div>
                    </div>
                    <div className="flex flex-wrap items-center gap-1.5">
                      <span
                        className={`px-2 py-0.5 text-xs font-semibold rounded-lg font-mono tabular-nums ${
                          selectedRules.length > 0
                            ? 'bg-gradient-to-r from-rose-600 to-orange-600 text-white shadow-2xs'
                            : 'bg-slate-100 text-slate-600 border border-slate-200'
                        }`}
                      >
                        {selectedRules.length} dipilih · +{totalSelectedPoints} pt
                      </span>
                      {selectedRules.length > 0 && (
                        <button
                          type="button"
                          onClick={() => setSelectedRuleIds([])}
                          className="inline-flex items-center gap-1 px-2 py-0.5 text-xs font-semibold text-rose-700 bg-white hover:bg-rose-50 border border-rose-200 rounded-lg transition-colors whitespace-nowrap shrink-0 cursor-pointer"
                        >
                          <RotateCcw className="w-3 h-3" />
                          Reset
                        </button>
                      )}
                    </div>
                  </div>

                  <div className="border border-rose-200/70 rounded-xl bg-white overflow-hidden">
                    <div className="px-2.5 py-2 bg-gradient-to-r from-slate-50 via-rose-50/40 to-amber-50/40 border-b border-rose-100 flex flex-wrap items-center justify-between gap-2">
                      <div className="inline-flex flex-wrap items-center gap-1 p-0.5 bg-white border border-slate-200/80 rounded-lg">
                        {(['ALL', 'Ringan', 'Sedang', 'Berat'] as const).map((cat) => {
                          const countForCat =
                            cat === 'ALL'
                              ? ruleCategoryCounts.all
                              : cat === 'Ringan'
                              ? ruleCategoryCounts.ringan
                              : cat === 'Sedang'
                              ? ruleCategoryCounts.sedang
                              : ruleCategoryCounts.berat;
                          const activeGradient =
                            cat === 'Ringan'
                              ? 'bg-gradient-to-r from-sky-600 to-blue-600 text-white shadow-xs'
                              : cat === 'Sedang'
                              ? 'bg-gradient-to-r from-amber-500 to-orange-600 text-white shadow-xs'
                              : cat === 'Berat'
                              ? 'bg-gradient-to-r from-rose-600 to-red-600 text-white shadow-xs'
                              : 'bg-gradient-to-r from-indigo-600 to-violet-600 text-white shadow-xs';
                          return (
                            <button
                              key={cat}
                              type="button"
                              onClick={() => setRulePickerCategory(cat)}
                              className={`px-2 py-0.5 text-[11px] font-semibold rounded-md transition-all whitespace-nowrap shrink-0 cursor-pointer ${
                                rulePickerCategory === cat
                                  ? activeGradient
                                  : 'text-slate-600 hover:bg-slate-100'
                              }`}
                            >
                              {cat === 'ALL' ? 'Semua' : cat} ({countForCat})
                            </button>
                          );
                        })}
                      </div>
                      <div className="relative w-full sm:w-56">
                        <Search className="w-3.5 h-3.5 text-slate-400 absolute left-2.5 top-1/2 -translate-y-1/2 pointer-events-none" />
                        <input
                          type="text"
                          value={rulePickerSearch}
                          onChange={(e) => setRulePickerSearch(e.target.value)}
                          placeholder="Cari kode atau jenis pelanggaran..."
                          className="w-full pl-8 pr-2.5 py-1 text-xs border border-slate-200 rounded-lg bg-white focus:outline-none focus:ring-2 focus:ring-rose-500 focus:border-rose-400"
                        />
                      </div>
                    </div>

                    {violationRules.length === 0 ? (
                      <div className="p-5 text-center text-xs text-slate-500">
                        Belum ada daftar jenis pelanggaran. Tambahkan terlebih dahulu di menu Kategori Pelanggaran.
                      </div>
                    ) : filteredPickerRules.length === 0 ? (
                      <div className="p-5 text-center text-xs text-slate-500">
                        Tidak ada jenis pelanggaran yang cocok dengan pencarian/kategori ini.
                      </div>
                    ) : (
                      <div className="max-h-60 overflow-y-auto p-2.5 grid grid-cols-1 md:grid-cols-2 gap-2 bg-slate-50/40">
                        {filteredPickerRules.map((rule) => {
                          const isChecked = effectiveSelectedRuleIds.includes(rule.id);
                          const theme =
                            rule.category === 'Berat'
                              ? {
                                  idle: 'bg-gradient-to-br from-rose-50/60 via-white to-red-50/40 border-rose-200/80 hover:border-rose-400',
                                  active: 'bg-gradient-to-br from-rose-100/90 via-rose-50 to-red-100/70 border-rose-500 ring-2 ring-rose-300/80 shadow-xs',
                                  catText: 'text-rose-700',
                                  ptText: 'text-rose-700',
                                  checkAccent: 'text-rose-600 focus:ring-rose-500',
                                }
                              : rule.category === 'Sedang'
                              ? {
                                  idle: 'bg-gradient-to-br from-amber-50/60 via-white to-orange-50/40 border-amber-200/80 hover:border-amber-400',
                                  active: 'bg-gradient-to-br from-amber-100/90 via-amber-50 to-orange-100/70 border-amber-500 ring-2 ring-amber-300/80 shadow-xs',
                                  catText: 'text-amber-700',
                                  ptText: 'text-amber-700',
                                  checkAccent: 'text-amber-600 focus:ring-amber-500',
                                }
                              : {
                                  idle: 'bg-gradient-to-br from-sky-50/60 via-white to-blue-50/40 border-sky-200/80 hover:border-sky-400',
                                  active: 'bg-gradient-to-br from-sky-100/90 via-sky-50 to-blue-100/70 border-sky-500 ring-2 ring-sky-300/80 shadow-xs',
                                  catText: 'text-sky-700',
                                  ptText: 'text-sky-700',
                                  checkAccent: 'text-sky-600 focus:ring-sky-500',
                                };
                          return (
                            <label
                              key={rule.id}
                              className={`flex items-start gap-2 p-2.5 rounded-xl border transition-all duration-150 cursor-pointer select-none ${
                                isChecked ? theme.active : theme.idle
                              }`}
                            >
                              <input
                                type="checkbox"
                                checked={isChecked}
                                onChange={() => toggleRuleSelection(rule.id)}
                                className={`mt-0.5 h-4 w-4 rounded border-slate-300 cursor-pointer shrink-0 ${theme.checkAccent}`}
                              />
                              <div className="min-w-0 flex-1">
                                <div className="flex flex-wrap items-center gap-1.5 text-[11px]">
                                  {rule.code && (
                                    <span className="font-mono font-semibold text-slate-500">
                                      {rule.code}
                                    </span>
                                  )}
                                  {rule.code && (
                                    <span className="text-slate-300" aria-hidden="true">
                                      ·
                                    </span>
                                  )}
                                  <span className={`font-bold ${theme.catText}`}>
                                    {rule.category}
                                  </span>
                                </div>
                                <div className="text-xs font-semibold text-slate-900 leading-snug">
                                  {rule.name}
                                </div>
                              </div>
                              <span
                                className={`font-mono tabular-nums text-xs font-extrabold whitespace-nowrap shrink-0 ${theme.ptText}`}
                              >
                                +{rule.points} pt
                              </span>
                            </label>
                          );
                        })}
                      </div>
                    )}
                  </div>

                  {selectedRules.length > 0 && (
                    <div className="flex flex-wrap items-center gap-1.5">
                      <span className="text-[11px] font-semibold text-slate-600 mr-0.5">
                        Dipilih:
                      </span>
                      {selectedRules.map((rule) => (
                        <button
                          key={rule.id}
                          type="button"
                          onClick={() => toggleRuleSelection(rule.id)}
                          title="Klik untuk membatalkan pilihan ini"
                          className="inline-flex items-center gap-1 px-2 py-0.5 text-[11px] font-semibold text-rose-900 bg-rose-50 hover:bg-rose-100 border border-rose-200 rounded-md transition-colors cursor-pointer"
                        >
                          <span className="truncate max-w-[200px]">{rule.name}</span>
                          <span className="font-mono tabular-nums font-bold text-rose-700">
                            +{rule.points}
                          </span>
                          <X className="w-3 h-3 text-rose-500 shrink-0" />
                        </button>
                      ))}
                    </div>
                  )}
                </div>

                {/* Langkah 3: Kronologi, Pelapor, Point Otomatis & Simpan */}
                <div className="bg-gradient-to-br from-amber-50/55 via-white to-orange-50/45 border border-amber-200/75 rounded-xl p-3 space-y-2.5">
                  <div className="flex items-center gap-2">
                    <span className="inline-flex items-center justify-center w-5 h-5 rounded-md bg-gradient-to-br from-amber-500 to-orange-600 text-white text-[11px] font-bold font-mono tabular-nums">
                      3
                    </span>
                    <span className="text-xs font-bold text-amber-950">
                      Kronologi Kejadian, Guru Pelapor &amp; Simpan
                    </span>
                  </div>

                  <div className="grid grid-cols-1 lg:grid-cols-12 gap-2.5 items-end">
                    <div className="lg:col-span-3">
                      <label
                        htmlFor="rec-total-points"
                        className="flex items-center gap-1 text-xs font-semibold text-rose-800 mb-1"
                      >
                        <span>Point Pelanggaran</span>
                        <Lock className="w-3 h-3 text-rose-400" />
                      </label>
                      <div className="relative">
                        <input
                          id="rec-total-points"
                          type="text"
                          readOnly
                          disabled
                          aria-readonly="true"
                          value={totalSelectedPoints}
                          className="w-full px-2.5 py-1.5 pr-8 text-xs sm:text-sm font-mono tabular-nums font-extrabold text-rose-700 bg-rose-50/80 border border-rose-200 rounded-lg cursor-not-allowed select-none"
                        />
                        <span className="pointer-events-none absolute right-2.5 top-1/2 -translate-y-1/2 text-xs font-bold text-rose-500">
                          pt
                        </span>
                      </div>
                    </div>

                    <div className="lg:col-span-4">
                      <label className="block text-xs font-semibold text-slate-700 mb-1">
                        Guru Pelapor
                      </label>
                      <input
                        type="text"
                        value={recReporter}
                        onChange={(e) => setRecReporter(e.target.value)}
                        placeholder="Kosongkan untuk Wali Kelas"
                        className="w-full px-2.5 py-1.5 text-xs sm:text-sm bg-white border border-amber-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-amber-500"
                      />
                    </div>

                    <div className="lg:col-span-5">
                      <label className="block text-xs font-semibold text-slate-700 mb-1">
                        Kronologi / Catatan Kejadian
                      </label>
                      <input
                        type="text"
                        value={recDescription}
                        onChange={(e) => setRecDescription(e.target.value)}
                        placeholder="Jelaskan waktu, tempat, atau detail singkat..."
                        className="w-full px-2.5 py-1.5 text-xs sm:text-sm bg-white border border-amber-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-amber-500"
                      />
                    </div>
                  </div>

                  <div className="flex flex-wrap items-center justify-between gap-2.5 pt-0.5">
                    <p className="text-[11px] text-slate-500">
                      Poin otomatis terakumulasi ke Data Point dan tercatat di Rekap Harian serta Tindak Lanjut.
                    </p>
                    <button
                      type="submit"
                      disabled={
                        recSaving ||
                        !effectiveRecGradeLevel ||
                        !effectiveClassId ||
                        !effectiveStudentId ||
                        selectedRules.length === 0
                      }
                      className="inline-flex items-center justify-center gap-1.5 px-4 py-2 text-xs sm:text-sm font-semibold text-white bg-gradient-to-r from-rose-600 via-red-600 to-orange-600 hover:from-rose-700 hover:via-red-700 hover:to-orange-700 disabled:opacity-50 rounded-xl shadow-sm transition-all whitespace-nowrap shrink-0 cursor-pointer"
                    >
                      <Plus className="w-4 h-4" />
                      {recSaving
                        ? 'Menyimpan...'
                        : selectedRules.length > 1
                        ? `Simpan (${selectedRules.length} Pelanggaran)`
                        : 'Simpan Pelanggaran'}
                    </button>
                  </div>
                </div>
              </div>
            </form>

            {/* Live Student Impact & Recent Feed (Stacked Below Form) */}
            <div className="space-y-3.5">
              {/* Live Student Point Preview Card */}
              <div className="bg-white border border-indigo-200/80 rounded-2xl overflow-hidden shadow-xs">
                <div className="h-1 bg-gradient-to-r from-indigo-500 via-violet-500 to-fuchsia-500" />
                <div className="px-4 py-2.5 bg-gradient-to-r from-indigo-50/80 via-violet-50/50 to-white border-b border-indigo-100 flex items-center justify-between gap-2">
                  <div className="flex items-center gap-2">
                    <UserCheck className="w-4 h-4 text-indigo-600 shrink-0" />
                    <h4 className="text-xs sm:text-sm font-bold text-slate-900">
                      Pratinjau Dampak Point Siswa
                    </h4>
                  </div>
                </div>

                {selectedStudentLiveProfile ? (
                  <div className="p-3.5 space-y-3">
                    <div>
                      <div className="text-sm font-bold text-slate-900">
                        {selectedStudentLiveProfile.student.name}
                      </div>
                      <div className="text-xs text-slate-500 mt-0.5 flex flex-wrap items-center gap-1.5">
                        <span className="font-semibold text-indigo-700">
                          {selectedStudentLiveProfile.className}
                        </span>
                        <span aria-hidden="true">·</span>
                        <span className="font-mono tabular-nums">
                          NIS {selectedStudentLiveProfile.student.nis || '—'}
                        </span>
                        <span aria-hidden="true">·</span>
                        <span className="font-mono tabular-nums">
                          {selectedStudentLiveProfile.activeCount} kasus aktif
                        </span>
                      </div>
                    </div>

                    <div className="grid grid-cols-3 gap-1.5">
                      <div className="bg-sky-50/80 border border-sky-200/80 rounded-xl p-2 text-center">
                        <div className="text-[11px] font-semibold text-sky-800">Saat Ini</div>
                        <div className="text-base font-bold text-slate-900 font-mono tabular-nums">
                          {selectedStudentLiveProfile.currentPoints}
                        </div>
                      </div>
                      <div className="bg-amber-50/80 border border-amber-200/80 rounded-xl p-2 text-center">
                        <div className="text-[11px] font-semibold text-amber-800">Tambahan</div>
                        <div className="text-base font-bold text-amber-700 font-mono tabular-nums">
                          +{totalSelectedPoints}
                        </div>
                      </div>
                      <div className="bg-rose-50/90 border border-rose-200/90 rounded-xl p-2 text-center">
                        <div className="text-[11px] font-semibold text-rose-800">Proyeksi</div>
                        <div className="text-base font-bold text-rose-700 font-mono tabular-nums">
                          {selectedStudentLiveProfile.projectedPoints}
                        </div>
                      </div>
                    </div>

                    <div className="space-y-1">
                      <div className="flex items-center justify-between text-xs">
                        <span className="text-slate-600 font-medium">Status Pembinaan</span>
                        <span className={`font-bold ${selectedStudentLiveProfile.projectedGuidance.textClass}`}>
                          {selectedStudentLiveProfile.projectedGuidance.label}
                        </span>
                      </div>
                      <div className="h-1.5 w-full rounded-full bg-slate-100 overflow-hidden">
                        <div
                          className={`h-full rounded-full cbt-bar-grow ${
                            selectedStudentLiveProfile.projectedPoints > 75
                              ? 'bg-gradient-to-r from-rose-500 to-red-600'
                              : selectedStudentLiveProfile.projectedPoints > 40
                              ? 'bg-gradient-to-r from-amber-500 to-orange-600'
                              : selectedStudentLiveProfile.projectedPoints > 15
                              ? 'bg-gradient-to-r from-sky-500 to-indigo-600'
                              : 'bg-gradient-to-r from-emerald-500 to-teal-500'
                          }`}
                          style={{
                            width: `${Math.min(100, Math.max(8, selectedStudentLiveProfile.projectedPoints))}%`,
                          }}
                        />
                      </div>
                      <div className="flex justify-between text-[10px] font-mono tabular-nums text-slate-400">
                        <span>0 pt</span>
                        <span>15 pt</span>
                        <span>40 pt</span>
                        <span>75+ pt</span>
                      </div>
                    </div>
                  </div>
                ) : (
                  <div className="p-4 text-center space-y-1.5">
                    <div className="inline-flex p-2.5 rounded-xl bg-gradient-to-br from-indigo-50 to-sky-50 text-indigo-600 border border-indigo-100">
                      <UserCheck className="w-4 h-4" />
                    </div>
                    <p className="text-xs font-semibold text-slate-700">
                      Belum ada siswa dipilih
                    </p>
                    <p className="text-[11px] text-slate-500 leading-snug">
                      Pilih tingkat, kelas, dan nama siswa pada formulir di atas untuk melihat akumulasi poin secara langsung.
                    </p>
                  </div>
                )}
              </div>

              {/* Recent Activity Feed Card */}
              <div className="bg-white border border-amber-200/80 rounded-2xl overflow-hidden shadow-xs">
                <div className="h-1 bg-gradient-to-r from-amber-500 via-orange-500 to-rose-500" />
                <div className="px-4 py-2.5 bg-gradient-to-r from-amber-50/80 via-orange-50/40 to-white border-b border-amber-100 flex items-center justify-between gap-2">
                  <div className="flex items-center gap-2">
                    <Clock className="w-4 h-4 text-amber-600 shrink-0" />
                    <h4 className="text-xs sm:text-sm font-bold text-slate-900">
                      Catatan Terbaru
                    </h4>
                  </div>
                  <button
                    type="button"
                    onClick={() => onNavigateSection('harian')}
                    className="text-[11px] font-semibold text-amber-800 hover:text-amber-950 hover:underline whitespace-nowrap shrink-0 cursor-pointer"
                  >
                    Semua Rekap →
                  </button>
                </div>

                {recentCatatFeed.length === 0 ? (
                  <div className="p-4 text-center text-xs text-slate-500">
                    Belum ada catatan pelanggaran siswa yang tersimpan.
                  </div>
                ) : (
                  <div className="divide-y divide-slate-100">
                    {recentCatatFeed.map((item) => {
                      const catTone =
                        item.category === 'Berat'
                          ? 'text-rose-700'
                          : item.category === 'Sedang'
                          ? 'text-amber-700'
                          : 'text-sky-700';
                      return (
                        <div
                          key={item.id}
                          className="px-3.5 py-2.5 hover:bg-amber-50/35 transition-colors space-y-0.5"
                        >
                          <div className="flex items-start justify-between gap-2">
                            <div className="min-w-0">
                              <div className="text-xs font-bold text-slate-900 truncate">
                                {item.studentName}
                              </div>
                              <div className="text-[11px] text-slate-500 flex flex-wrap items-center gap-1">
                                <span className="font-medium text-indigo-700">{item.className}</span>
                                <span aria-hidden="true">·</span>
                                <span className="font-mono tabular-nums">{item.date}</span>
                                <span aria-hidden="true">·</span>
                                <span className={`font-semibold ${catTone}`}>{item.category}</span>
                              </div>
                            </div>
                            <span className="font-mono tabular-nums text-xs font-bold text-rose-700 whitespace-nowrap shrink-0">
                              {item.isCompleted ? '0 pt' : `+${item.points} pt`}
                            </span>
                          </div>
                          <div className="text-[11px] text-slate-600 line-clamp-1 leading-snug">
                            {item.violationName}
                          </div>
                        </div>
                      );
                    })}
                  </div>
                )}
              </div>
            </div>
          </div>
        ) : (
          <div className="bg-amber-50 border border-amber-200 rounded-2xl p-4 text-sm text-amber-900">
            Fitur pencatatan pelanggaran baru hanya tersedia untuk akun Pengajar / Admin.
          </div>
        )
      )}

      {/* SECTION 0: KATEGORI PELANGGARAN */}
      {section === 'kategori' && (
        <div className="space-y-3.5 cbt-fade-up cbt-stagger-2">
          {/* 3-Column Ringkasan Kategori (Interaktif sebagai Filter Cepat) */}
          <div className="grid grid-cols-1 md:grid-cols-3 gap-2.5 sm:gap-3">
            {(['Ringan', 'Sedang', 'Berat'] as ViolationCategory[]).map((cat) => {
              const rulesInCat = violationRules.filter((r) => r.category === cat);
              const incidentsInCat = disciplineRecords.filter(
                (d) => d.category === cat && d.followUpStatus !== 'Selesai'
              ).length;
              const minPt = rulesInCat.length > 0 ? Math.min(...rulesInCat.map((r) => r.points)) : 0;
              const maxPt = rulesInCat.length > 0 ? Math.max(...rulesInCat.map((r) => r.points)) : 0;
              const styleMap: Record<
                ViolationCategory,
                {
                  card: string;
                  bar: string;
                  iconBg: string;
                  title: string;
                  chip: string;
                  ring: string;
                  Icon: typeof CheckCircle2;
                  hint: string;
                }
              > = {
                Ringan: {
                  card: 'from-sky-50 via-blue-50/55 to-white border-sky-200/90',
                  bar: 'from-sky-500 to-blue-500',
                  iconBg: 'from-sky-500 to-blue-600',
                  title: 'text-sky-800',
                  chip: 'bg-sky-100 text-sky-800 border-sky-200',
                  ring: 'ring-2 ring-sky-500 border-sky-400 shadow-sm',
                  Icon: CheckCircle2,
                  hint: 'Teguran lisan & pengingat',
                },
                Sedang: {
                  card: 'from-amber-50 via-orange-50/55 to-white border-amber-200/90',
                  bar: 'from-amber-500 to-orange-500',
                  iconBg: 'from-amber-500 to-orange-600',
                  title: 'text-amber-800',
                  chip: 'bg-amber-100 text-amber-800 border-amber-200',
                  ring: 'ring-2 ring-amber-500 border-amber-400 shadow-sm',
                  Icon: AlertTriangle,
                  hint: 'Pembinaan wali kelas & surat',
                },
                Berat: {
                  card: 'from-rose-50 via-red-50/55 to-white border-rose-200/90',
                  bar: 'from-rose-500 to-red-600',
                  iconBg: 'from-rose-500 to-red-600',
                  title: 'text-rose-800',
                  chip: 'bg-rose-100 text-rose-800 border-rose-200',
                  ring: 'ring-2 ring-rose-500 border-rose-400 shadow-sm',
                  Icon: ShieldAlert,
                  hint: 'Konseling BK & panggilan wali',
                },
              };
              const st = styleMap[cat];
              const CatIcon = st.Icon;
              const isActive = categoryFilter === cat;

              return (
                <button
                  key={cat}
                  type="button"
                  onClick={() => setCategoryFilter((prev) => (prev === cat ? 'ALL' : cat))}
                  aria-pressed={isActive}
                  className={`text-left bg-gradient-to-br ${st.card} border rounded-2xl overflow-hidden transition-all cursor-pointer hover:shadow-sm ${
                    isActive ? st.ring : 'shadow-2xs'
                  }`}
                >
                  <div className={`h-1 bg-gradient-to-r ${st.bar}`} />
                  <div className="p-3.5 flex items-start justify-between gap-2.5">
                    <div className="min-w-0">
                      <div className="flex flex-wrap items-center gap-1.5">
                        <span className={`text-[11px] font-bold uppercase tracking-wider ${st.title}`}>
                          Kategori {cat}
                        </span>
                        <span className={`px-1.5 py-0.5 rounded-md border text-[10px] font-mono tabular-nums font-bold leading-none ${st.chip}`}>
                          {incidentsInCat} kasus
                        </span>
                      </div>
                      <div className="text-xl font-extrabold text-slate-900 font-mono tabular-nums leading-tight mt-1">
                        {rulesInCat.length}{' '}
                        <span className="text-xs font-semibold text-slate-500 font-sans">jenis aturan</span>
                      </div>
                      <div className="text-[11px] text-slate-500 mt-0.5 font-mono tabular-nums truncate">
                        Bobot {minPt}–{maxPt} pt · <span className="font-sans">{st.hint}</span>
                      </div>
                    </div>
                    <span className={`w-9 h-9 rounded-xl bg-gradient-to-br ${st.iconBg} text-white flex items-center justify-center shrink-0 shadow-xs`}>
                      <CatIcon className="w-4 h-4" />
                    </span>
                  </div>
                </button>
              );
            })}
          </div>

          {/* Master Daftar Kategori & Jenis Pelanggaran */}
          <div className="bg-white border border-fuchsia-200/80 rounded-2xl overflow-hidden shadow-sm cbt-fade-up cbt-stagger-3">
            <div className="h-1 bg-gradient-to-r from-fuchsia-500 via-pink-500 to-orange-500" />
            <div className="px-4 py-3 bg-gradient-to-r from-fuchsia-50/85 via-pink-50/50 to-orange-50/40 border-b border-fuchsia-100 flex flex-col xl:flex-row xl:items-center justify-between gap-2.5">
              <div className="flex items-center gap-2.5 min-w-0">
                <span className="w-8 h-8 rounded-xl bg-gradient-to-br from-fuchsia-500 to-pink-600 text-white flex items-center justify-center shrink-0 shadow-xs">
                  <ClipboardList className="w-4 h-4" />
                </span>
                <div className="min-w-0">
                  <h3 className="text-sm font-bold text-slate-900">
                    Master Kategori &amp; Jenis Pelanggaran Tata Tertib
                  </h3>
                  <p className="text-[11px] text-slate-600 truncate">
                    Menampilkan <span className="font-mono tabular-nums font-semibold text-fuchsia-800">{filteredRules.length}</span> dari{' '}
                    <span className="font-mono tabular-nums font-semibold">{violationRules.length}</span> aturan pelanggaran yang digunakan saat pencatatan.
                  </p>
                </div>
              </div>

              {(role === 'guru' || isAdmin) && (
                <div className="flex flex-wrap items-center gap-1.5 shrink-0">
                  {role === 'guru' && (
                    <>
                      <button
                        type="button"
                        onClick={handleDownloadRuleTemplate}
                        className="inline-flex items-center gap-1.5 px-2.5 py-1.5 text-xs font-semibold text-emerald-800 bg-emerald-50 hover:bg-emerald-100 border border-emerald-200 rounded-lg shadow-2xs transition-colors whitespace-nowrap shrink-0 cursor-pointer"
                      >
                        <Download className="w-3.5 h-3.5 text-emerald-700" />
                        Template Excel
                      </button>
                      <label
                        className={`inline-flex items-center gap-1.5 px-2.5 py-1.5 text-xs font-semibold text-indigo-800 bg-indigo-50 hover:bg-indigo-100 border border-indigo-200 rounded-lg shadow-2xs transition-colors whitespace-nowrap shrink-0 ${
                          importingRules ? 'opacity-50 pointer-events-none' : 'cursor-pointer'
                        }`}
                      >
                        <FileSpreadsheet className="w-3.5 h-3.5 text-indigo-700" />
                        <span>{importingRules ? 'Mengimpor...' : 'Impor Excel'}</span>
                        <input
                          type="file"
                          accept=".xlsx,.xls,.csv"
                          disabled={importingRules}
                          onChange={handleImportRulesExcel}
                          className="hidden"
                        />
                      </label>
                      <button
                        type="button"
                        onClick={startCreateRule}
                        className="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-bold text-white bg-gradient-to-r from-fuchsia-600 to-rose-600 hover:from-fuchsia-700 hover:to-rose-700 rounded-lg shadow-xs transition-all whitespace-nowrap shrink-0 cursor-pointer"
                      >
                        <Plus className="w-3.5 h-3.5" />
                        Tambah Jenis Pelanggaran
                      </button>
                    </>
                  )}
                  {isAdmin && (
                    <button
                      type="button"
                      onClick={() => {
                        setRuleImportNotice('');
                        setConfirmDeleteAllRules(true);
                      }}
                      disabled={violationRules.length === 0 || deletingAllRules}
                      className="inline-flex items-center gap-1.5 px-2.5 py-1.5 text-xs font-semibold text-rose-700 bg-rose-50 hover:bg-rose-100 border border-rose-200 disabled:opacity-50 rounded-lg shadow-2xs transition-colors whitespace-nowrap shrink-0 cursor-pointer"
                    >
                      <Trash2 className="w-3.5 h-3.5" />
                      Hapus Semua
                    </button>
                  )}
                </div>
              )}
            </div>

            {/* Bar Filter Kategori & Pencarian Cepat */}
            <div className="px-4 py-2.5 bg-gradient-to-r from-fuchsia-50/35 via-white to-orange-50/30 border-b border-fuchsia-100/80 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
              <div className="inline-flex flex-wrap items-center gap-1 p-1 bg-slate-100/90 border border-slate-200/80 rounded-xl self-start">
                {(['ALL', 'Ringan', 'Sedang', 'Berat'] as const).map((cat) => {
                  const active = categoryFilter === cat;
                  const count =
                    cat === 'ALL'
                      ? ruleCategoryCounts.all
                      : cat === 'Ringan'
                      ? ruleCategoryCounts.ringan
                      : cat === 'Sedang'
                      ? ruleCategoryCounts.sedang
                      : ruleCategoryCounts.berat;
                  const activeGrad =
                    cat === 'Ringan'
                      ? 'from-sky-500 to-blue-600'
                      : cat === 'Sedang'
                      ? 'from-amber-500 to-orange-600'
                      : cat === 'Berat'
                      ? 'from-rose-500 to-red-600'
                      : 'from-fuchsia-600 to-rose-600';
                  const hoverClr =
                    cat === 'Ringan'
                      ? 'hover:text-sky-700'
                      : cat === 'Sedang'
                      ? 'hover:text-amber-700'
                      : cat === 'Berat'
                      ? 'hover:text-rose-700'
                      : 'hover:text-fuchsia-700';
                  return (
                    <button
                      key={cat}
                      type="button"
                      onClick={() => setCategoryFilter(cat)}
                      className={`px-2.5 py-1 text-xs font-semibold rounded-lg transition-all cursor-pointer whitespace-nowrap shrink-0 ${
                        active
                          ? `bg-gradient-to-r ${activeGrad} text-white shadow-xs`
                          : `text-slate-600 hover:bg-white/75 ${hoverClr}`
                      }`}
                    >
                      {cat === 'ALL' ? `Semua (${count})` : `${cat} (${count})`}
                    </button>
                  );
                })}
              </div>

              <div className="relative w-full sm:w-64">
                <Search className="w-3.5 h-3.5 text-fuchsia-500 absolute left-2.5 top-1/2 -translate-y-1/2 pointer-events-none" />
                <input
                  type="text"
                  value={ruleSearch}
                  onChange={(e) => setRuleSearch(e.target.value)}
                  placeholder="Cari kode, jenis, pedoman..."
                  aria-label="Cari aturan kategori pelanggaran"
                  className="w-full pl-8 pr-7 py-1.5 text-xs bg-white border border-fuchsia-200/90 rounded-lg focus:outline-none focus:ring-2 focus:ring-fuchsia-500 text-slate-800 placeholder:text-slate-400"
                />
                {ruleSearch && (
                  <button
                    type="button"
                    onClick={() => setRuleSearch('')}
                    aria-label="Bersihkan pencarian aturan pelanggaran"
                    className="absolute right-2 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 cursor-pointer"
                  >
                    <X className="w-3.5 h-3.5" />
                  </button>
                )}
              </div>
            </div>

            {confirmDeleteAllRules && isAdmin && (
              <div className="mx-4 mt-3 bg-gradient-to-r from-rose-50 to-orange-50/60 border border-rose-200 rounded-xl p-3 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2.5">
                <div className="text-xs text-rose-900">
                  <span className="font-bold">Konfirmasi Hapus Semua Kategori Pelanggaran: </span>
                  Seluruh {violationRules.length} jenis aturan pelanggaran tata tertib akan dihapus.
                  Tindakan ini dapat dipulihkan melalui Arsip Data Terhapus.
                </div>
                <div className="flex items-center gap-1.5 shrink-0">
                  <button
                    type="button"
                    onClick={() => setConfirmDeleteAllRules(false)}
                    disabled={deletingAllRules}
                    className="px-3 py-1.5 text-xs font-semibold text-slate-700 bg-white hover:bg-slate-100 border border-slate-300 rounded-lg cursor-pointer whitespace-nowrap"
                  >
                    Batal
                  </button>
                  <button
                    type="button"
                    onClick={() => void handleDeleteAllRules()}
                    disabled={deletingAllRules}
                    className="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-bold text-white bg-gradient-to-r from-rose-500 to-red-600 hover:from-rose-600 hover:to-red-700 disabled:opacity-50 rounded-lg cursor-pointer whitespace-nowrap shadow-xs"
                  >
                    <Trash2 className="w-3.5 h-3.5" />
                    {deletingAllRules ? 'Menghapus...' : 'Ya, Hapus Semua'}
                  </button>
                </div>
              </div>
            )}

            {ruleImportNotice && (
              <div
                className={`mx-4 mt-3 rounded-xl border px-3.5 py-2.5 text-xs flex items-center justify-between gap-3 ${
                  ruleImportTone === 'success'
                    ? 'bg-emerald-50 border-emerald-200 text-emerald-900'
                    : 'bg-amber-50 border-amber-200 text-amber-900'
                }`}
              >
                <span className="font-medium">{ruleImportNotice}</span>
                <button
                  type="button"
                  onClick={() => setRuleImportNotice('')}
                  aria-label="Tutup pemberitahuan"
                  className="p-1 hover:bg-black/5 rounded-md cursor-pointer shrink-0"
                >
                  <X className="w-3.5 h-3.5" />
                </button>
              </div>
            )}

            {showRuleForm && role === 'guru' && (
              <form
                onSubmit={handleSaveRule}
                className="p-4 bg-gradient-to-br from-fuchsia-50/65 via-pink-50/35 to-orange-50/35 border-b border-fuchsia-200/70 space-y-3"
              >
                <div className="flex items-center justify-between gap-2">
                  <div className="flex items-center gap-2">
                    <span className="w-6 h-6 rounded-lg bg-gradient-to-br from-fuchsia-500 to-rose-600 text-white flex items-center justify-center shrink-0">
                      <Plus className="w-3.5 h-3.5" />
                    </span>
                    <div className="text-xs sm:text-sm font-bold text-slate-900">
                      {editingRuleId ? 'Edit Kategori & Aturan Pelanggaran' : 'Tambah Kategori & Aturan Pelanggaran Baru'}
                    </div>
                  </div>
                  <button
                    type="button"
                    onClick={() => setShowRuleForm(false)}
                    aria-label="Tutup formulir aturan"
                    className="p-1 text-slate-400 hover:text-slate-700 hover:bg-white rounded-lg cursor-pointer"
                  >
                    <X className="w-4 h-4" />
                  </button>
                </div>
                <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-2.5">
                  <div className="lg:col-span-2">
                    <label className="block text-[11px] font-semibold text-fuchsia-900 mb-1">Kode</label>
                    <input
                      type="text"
                      required
                      value={ruleCode}
                      onChange={(e) => setRuleCode(e.target.value)}
                      className="w-full px-2.5 py-1.5 text-xs sm:text-sm font-mono border border-fuchsia-200 rounded-lg bg-white focus:outline-none focus:ring-2 focus:ring-fuchsia-500"
                    />
                  </div>
                  <div className="lg:col-span-5">
                    <label className="block text-[11px] font-semibold text-fuchsia-900 mb-1">
                      Nama Pelanggaran
                    </label>
                    <input
                      type="text"
                      required
                      value={ruleName}
                      onChange={(e) => setRuleName(e.target.value)}
                      placeholder="Misal: Tidak membawa buku pelajaran wajib"
                      className="w-full px-2.5 py-1.5 text-xs sm:text-sm border border-fuchsia-200 rounded-lg bg-white focus:outline-none focus:ring-2 focus:ring-fuchsia-500"
                    />
                  </div>
                  <div className="lg:col-span-3">
                    <label className="block text-[11px] font-semibold text-fuchsia-900 mb-1">
                      Kategori
                    </label>
                    <select
                      value={ruleCategory}
                      onChange={(e) => setRuleCategory(e.target.value as ViolationCategory)}
                      className="w-full px-2.5 py-1.5 text-xs sm:text-sm border border-fuchsia-200 rounded-lg bg-white focus:outline-none focus:ring-2 focus:ring-fuchsia-500"
                    >
                      <option value="Ringan">Ringan</option>
                      <option value="Sedang">Sedang</option>
                      <option value="Berat">Berat</option>
                    </select>
                  </div>
                  <div className="lg:col-span-2">
                    <label className="block text-[11px] font-semibold text-fuchsia-900 mb-1">
                      Bobot Point
                    </label>
                    <input
                      type="number"
                      min={0}
                      max={100}
                      required
                      value={rulePoints}
                      onChange={(e) => setRulePoints(Number(e.target.value))}
                      className="w-full px-2.5 py-1.5 text-xs sm:text-sm font-mono tabular-nums border border-fuchsia-200 rounded-lg bg-white focus:outline-none focus:ring-2 focus:ring-fuchsia-500"
                    />
                  </div>
                </div>
                <div className="flex flex-col sm:flex-row sm:items-end justify-between gap-2.5">
                  <div className="flex-1">
                    <label className="block text-[11px] font-semibold text-fuchsia-900 mb-1">
                      Pedoman Tindak Lanjut / Sanksi
                    </label>
                    <input
                      type="text"
                      value={ruleSanction}
                      onChange={(e) => setRuleSanction(e.target.value)}
                      placeholder="Misal: Teguran lisan & catatan wali kelas"
                      className="w-full px-2.5 py-1.5 text-xs sm:text-sm border border-fuchsia-200 rounded-lg bg-white focus:outline-none focus:ring-2 focus:ring-fuchsia-500"
                    />
                  </div>
                  <div className="flex items-center gap-1.5 shrink-0">
                    <button
                      type="button"
                      onClick={() => setShowRuleForm(false)}
                      className="px-3 py-1.5 text-xs font-semibold text-slate-700 bg-white border border-slate-300 hover:bg-slate-50 rounded-lg cursor-pointer whitespace-nowrap"
                    >
                      Batal
                    </button>
                    <button
                      type="submit"
                      disabled={ruleSaving}
                      className="px-3.5 py-1.5 text-xs font-bold text-white bg-gradient-to-r from-fuchsia-600 to-rose-600 hover:from-fuchsia-700 hover:to-rose-700 disabled:opacity-50 rounded-lg cursor-pointer whitespace-nowrap shadow-xs"
                    >
                      {ruleSaving ? 'Menyimpan...' : 'Simpan Aturan'}
                    </button>
                  </div>
                </div>
              </form>
            )}

            <div className="overflow-x-auto">
              <table className="w-full text-xs sm:text-sm">
                <thead>
                  <tr className="border-b border-fuchsia-200/80 bg-gradient-to-r from-fuchsia-50 via-pink-50/80 to-orange-50/60 text-left text-[11px] font-bold uppercase tracking-wider text-fuchsia-950">
                    <th className="py-2.5 px-3 w-20">Kode</th>
                    <th className="py-2.5 px-3">Kategori</th>
                    <th className="py-2.5 px-3">Jenis Pelanggaran</th>
                    <th className="py-2.5 px-3 text-right">Bobot Point</th>
                    <th className="py-2.5 px-3">Pedoman Tindak Lanjut</th>
                    {role === 'guru' && <th className="py-2.5 px-3 text-right">Aksi</th>}
                  </tr>
                </thead>
                <tbody className="divide-y divide-slate-100">
                  {filteredRules.map((rule) => {
                    const rowHover =
                      rule.category === 'Berat'
                        ? 'bg-rose-50/20 hover:bg-rose-50/60'
                        : rule.category === 'Sedang'
                        ? 'bg-amber-50/20 hover:bg-amber-50/55'
                        : 'hover:bg-sky-50/50';
                    const codeBadge =
                      rule.category === 'Berat'
                        ? 'bg-rose-50 text-rose-800 border-rose-200'
                        : rule.category === 'Sedang'
                        ? 'bg-amber-50 text-amber-800 border-amber-200'
                        : 'bg-sky-50 text-sky-800 border-sky-200';
                    const catBadge =
                      rule.category === 'Berat'
                        ? 'bg-gradient-to-r from-rose-500 to-red-600 text-white border-transparent shadow-2xs'
                        : rule.category === 'Sedang'
                        ? 'bg-amber-100 text-amber-800 border-amber-200'
                        : 'bg-sky-100 text-sky-800 border-sky-200';
                    const catDot =
                      rule.category === 'Berat'
                        ? 'bg-amber-200'
                        : rule.category === 'Sedang'
                        ? 'bg-amber-500'
                        : 'bg-sky-500';
                    const pointBadge =
                      rule.category === 'Berat'
                        ? 'bg-rose-100 text-rose-800 border-rose-200'
                        : rule.category === 'Sedang'
                        ? 'bg-amber-100 text-amber-800 border-amber-200'
                        : 'bg-indigo-50 text-indigo-800 border-indigo-200';

                    return (
                      <tr key={rule.id} className={`${rowHover} transition-colors`}>
                        <td className="py-2 px-3 whitespace-nowrap">
                          <span className={`inline-flex px-2 py-0.5 rounded-md border font-mono tabular-nums text-[11px] font-bold ${codeBadge}`}>
                            {rule.code}
                          </span>
                        </td>
                        <td className="py-2 px-3 whitespace-nowrap">
                          <span className={`inline-flex items-center gap-1.5 px-2 py-0.5 rounded-md border text-[11px] font-bold ${catBadge}`}>
                            <span className={`w-1.5 h-1.5 rounded-full shrink-0 ${catDot}`} />
                            {rule.category}
                          </span>
                        </td>
                        <td className="py-2 px-3 font-semibold text-xs sm:text-[13px] text-slate-900">
                          {rule.name}
                        </td>
                        <td className="py-2 px-3 text-right whitespace-nowrap">
                          <span className={`inline-flex px-2 py-0.5 rounded-lg border font-mono tabular-nums text-xs font-extrabold ${pointBadge}`}>
                            +{rule.points} pt
                          </span>
                        </td>
                        <td className="py-2 px-3 text-xs text-slate-600">{rule.sanctionGuide}</td>
                        {role === 'guru' && (
                          <td className="py-2 px-3 text-right whitespace-nowrap">
                            {isAdmin && confirmDeleteRuleId === rule.id ? (
                              <div className="inline-flex items-center justify-end gap-1">
                                <button
                                  type="button"
                                  disabled={deletingRuleId === rule.id}
                                  onClick={() => void handleDeleteRule(rule.id)}
                                  className="px-2 py-1 text-[11px] font-bold text-white bg-gradient-to-r from-rose-500 to-red-600 hover:from-rose-600 hover:to-red-700 disabled:opacity-50 rounded-md transition-colors cursor-pointer whitespace-nowrap"
                                >
                                  {deletingRuleId === rule.id ? 'Menghapus...' : 'Ya, Hapus'}
                                </button>
                                <button
                                  type="button"
                                  disabled={deletingRuleId === rule.id}
                                  onClick={() => setConfirmDeleteRuleId(null)}
                                  className="px-2 py-1 text-[11px] font-semibold text-slate-700 bg-slate-100 hover:bg-slate-200 disabled:opacity-50 rounded-md transition-colors cursor-pointer"
                                >
                                  Batal
                                </button>
                              </div>
                            ) : (
                              <div className="inline-flex items-center gap-1">
                                <button
                                  type="button"
                                  onClick={() => {
                                    setConfirmDeleteRuleId(null);
                                    startEditRule(rule);
                                  }}
                                  title="Edit aturan"
                                  className="p-1.5 text-indigo-700 bg-indigo-50 hover:bg-indigo-600 hover:text-white border border-indigo-200/80 rounded-lg transition-all cursor-pointer"
                                >
                                  <Pencil className="w-3.5 h-3.5" />
                                </button>
                                {isAdmin && (
                                  <button
                                    type="button"
                                    onClick={() => setConfirmDeleteRuleId(rule.id)}
                                    title="Hapus aturan"
                                    className="p-1.5 text-rose-700 bg-rose-50 hover:bg-rose-600 hover:text-white border border-rose-200/80 rounded-lg transition-all cursor-pointer"
                                  >
                                    <Trash2 className="w-3.5 h-3.5" />
                                  </button>
                                )}
                              </div>
                            )}
                          </td>
                        )}
                      </tr>
                    );
                  })}
                  {filteredRules.length === 0 && (
                    <tr>
                      <td
                        colSpan={role === 'guru' ? 6 : 5}
                        className="py-10 text-center text-xs text-slate-500 bg-gradient-to-r from-fuchsia-50/35 via-slate-50/50 to-orange-50/35"
                      >
                        {ruleSearch.trim() || categoryFilter !== 'ALL'
                          ? 'Belum ada aturan kategori pelanggaran yang cocok dengan filter/pencarian.'
                          : 'Belum ada aturan kategori pelanggaran.'}
                      </td>
                    </tr>
                  )}
                </tbody>
              </table>
            </div>
          </div>
        </div>
      )}

      {/* SECTION 1: REKAP PELANGGARAN HARIAN */}
      {section === 'harian' && (
        <div className="bg-white border border-sky-200/80 rounded-2xl overflow-hidden shadow-xs cbt-fade-up cbt-stagger-2">
          <div className="h-1 bg-gradient-to-r from-cyan-500 via-sky-500 to-indigo-600" />
          <div className="px-4 py-3.5 sm:px-5 bg-gradient-to-r from-cyan-50/70 via-white to-indigo-50/50 border-b border-sky-100 flex flex-col gap-3">
            <div className="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-2.5">
              <div>
                <h3 className="text-sm sm:text-base font-bold text-slate-900">
                  Rekap Pelanggaran Harian
                </h3>
                <p className="text-xs text-slate-600 mt-0.5">
                  Menampilkan{' '}
                  <span className="font-mono tabular-nums font-semibold text-sky-700">
                    {dailyRecapRecords.length}
                  </span>{' '}
                  catatan pelanggaran kedisiplinan
                  {recapDailyDate ? ` pada tanggal ${recapDailyDate}` : ' (semua tanggal)'}
                </p>
              </div>

              <div className="flex flex-wrap items-center gap-2">
                <div className="relative w-full sm:w-60">
                  <Search className="w-3.5 h-3.5 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" />
                  <input
                    type="text"
                    value={dailySearch}
                    onChange={(e) => setDailySearch(e.target.value)}
                    placeholder="Cari siswa, kelas, pelanggaran..."
                    aria-label="Cari catatan pelanggaran harian"
                    className="w-full pl-8 pr-8 py-1.5 text-xs border border-sky-200/90 rounded-xl bg-white text-slate-800 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-sky-400 focus:border-sky-400"
                  />
                  {dailySearch && (
                    <button
                      type="button"
                      onClick={() => setDailySearch('')}
                      aria-label="Hapus kata kunci pencarian harian"
                      className="absolute right-2 top-1/2 -translate-y-1/2 p-0.5 text-slate-400 hover:text-slate-700 rounded cursor-pointer"
                    >
                      <X className="w-3.5 h-3.5" />
                    </button>
                  )}
                </div>

                <div className="flex items-center gap-1.5">
                  <input
                    type="date"
                    value={recapDailyDate}
                    onChange={(e) => setRecapDailyDate(e.target.value)}
                    aria-label="Filter Tanggal Rekap Harian"
                    className="px-2.5 py-1.5 text-xs font-mono border border-sky-200/90 rounded-xl bg-white text-slate-700 focus:outline-none focus:ring-2 focus:ring-sky-400"
                  />
                  <button
                    type="button"
                    onClick={() => setRecapDailyDate(todayIso)}
                    className="px-2.5 py-1.5 text-xs font-semibold text-sky-800 bg-sky-50 hover:bg-sky-100 border border-sky-200 rounded-xl cursor-pointer whitespace-nowrap transition-colors"
                  >
                    Hari Ini
                  </button>
                  {recapDailyDate && (
                    <button
                      type="button"
                      onClick={() => setRecapDailyDate('')}
                      className="px-2.5 py-1.5 text-xs font-semibold text-slate-600 bg-white hover:bg-slate-100 border border-slate-200 rounded-xl cursor-pointer whitespace-nowrap transition-colors"
                    >
                      Semua
                    </button>
                  )}
                </div>

                <div className="inline-flex flex-wrap items-center gap-1 p-1 bg-sky-100/60 border border-sky-200/70 rounded-xl">
                  {(
                    [
                      {
                        key: 'ALL' as const,
                        label: `Semua (${dailyCategoryCounts.all})`,
                        activeCls:
                          'bg-gradient-to-r from-sky-600 to-indigo-600 text-white shadow-xs',
                      },
                      {
                        key: 'Ringan' as const,
                        label: `Ringan (${dailyCategoryCounts.ringan})`,
                        activeCls:
                          'bg-gradient-to-r from-cyan-500 to-sky-600 text-white shadow-xs',
                      },
                      {
                        key: 'Sedang' as const,
                        label: `Sedang (${dailyCategoryCounts.sedang})`,
                        activeCls:
                          'bg-gradient-to-r from-amber-500 to-orange-500 text-white shadow-xs',
                      },
                      {
                        key: 'Berat' as const,
                        label: `Berat (${dailyCategoryCounts.berat})`,
                        activeCls:
                          'bg-gradient-to-r from-rose-500 to-red-600 text-white shadow-xs',
                      },
                    ] as const
                  ).map((tab) => (
                    <button
                      key={tab.key}
                      type="button"
                      onClick={() => setCategoryFilter(tab.key)}
                      className={`px-2.5 py-1 text-xs font-semibold rounded-lg transition-all whitespace-nowrap shrink-0 cursor-pointer ${
                        categoryFilter === tab.key
                          ? tab.activeCls
                          : 'text-slate-700 hover:bg-white/85 hover:text-slate-900'
                      }`}
                    >
                      {tab.label}
                    </button>
                  ))}
                </div>
              </div>
            </div>
          </div>

          {confirmDeleteAllRecords && isAdmin && (
            <div className="mx-4 sm:mx-5 mt-3.5 bg-gradient-to-r from-rose-50 to-orange-50/60 border border-rose-200 rounded-xl p-3.5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
              <div className="text-xs text-rose-900">
                <span className="font-bold">Konfirmasi Hapus Semua Daftar Pelanggaran: </span>
                Seluruh {disciplineRecords.length} catatan pelanggaran siswa akan dihapus
                sehingga poin kedisiplinan kembali ke 0. Tindakan ini dapat dipulihkan melalui
                Arsip Data Terhapus.
              </div>
              <div className="flex items-center gap-2 shrink-0">
                <button
                  type="button"
                  onClick={() => setConfirmDeleteAllRecords(false)}
                  disabled={deletingAllRecords}
                  className="px-3 py-1.5 text-xs font-semibold text-slate-700 bg-white hover:bg-slate-100 border border-slate-300 rounded-lg cursor-pointer"
                >
                  Batal
                </button>
                <button
                  type="button"
                  onClick={() => void handleDeleteAllRecords()}
                  disabled={deletingAllRecords}
                  className="inline-flex items-center gap-1.5 px-3.5 py-1.5 text-xs font-bold text-white bg-gradient-to-r from-rose-500 to-red-600 hover:from-rose-600 hover:to-red-700 disabled:opacity-50 rounded-lg cursor-pointer shadow-xs"
                >
                  <Trash2 className="w-3.5 h-3.5" />
                  {deletingAllRecords ? 'Menghapus...' : 'Ya, Hapus Semua'}
                </button>
              </div>
            </div>
          )}

          {recListNotice && (
            <div
              className={`mx-4 sm:mx-5 mt-3.5 rounded-xl border px-4 py-3 text-xs flex items-center justify-between gap-3 ${
                recListTone === 'success'
                  ? 'bg-emerald-50 border-emerald-200 text-emerald-900'
                  : 'bg-rose-50 border-rose-200 text-rose-900'
              }`}
            >
              <span className="font-medium">{recListNotice}</span>
              <button
                type="button"
                onClick={() => setRecListNotice('')}
                className="text-xs font-semibold underline cursor-pointer shrink-0"
              >
                Tutup
              </button>
            </div>
          )}

          <div className="overflow-x-auto">
            <table className="w-full text-sm">
              <thead>
                <tr className="border-b border-sky-200/80 bg-gradient-to-r from-cyan-50 via-sky-50/80 to-indigo-50/60 text-left text-[11px] font-bold uppercase tracking-wider text-sky-950 whitespace-nowrap">
                  <th className="py-2.5 px-4 sm:px-5">Tanggal</th>
                  <th className="py-2.5 px-3.5">Nama Siswa</th>
                  <th className="py-2.5 px-3.5">Kelas</th>
                  <th className="py-2.5 px-3.5">Jenis Pelanggaran</th>
                  <th className="py-2.5 px-3.5 text-right">Point</th>
                  <th className="py-2.5 px-3.5">Tindak Lanjut</th>
                  <th className="py-2.5 px-3.5 text-center">Baca</th>
                  <th className="py-2.5 px-4 sm:px-5 text-right">Aksi</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-slate-100">
                {dailyRecapRecords.map((rec) => {
                  const catColor =
                    rec.category === 'Berat'
                      ? 'text-rose-700'
                      : rec.category === 'Sedang'
                      ? 'text-amber-700'
                      : 'text-sky-700';
                  const statusColor =
                    rec.followUpStatus === 'Selesai'
                      ? 'text-emerald-700'
                      : rec.followUpStatus === 'Dalam Pembinaan'
                      ? 'text-sky-700'
                      : 'text-rose-700';

                  return (
                    <tr
                      key={rec.id}
                      className={`transition-colors ${
                        rec.isCompleted
                          ? 'bg-emerald-50/25 hover:bg-emerald-50/45'
                          : 'hover:bg-sky-50/40'
                      }`}
                    >
                      <td className="py-2.5 px-4 sm:px-5 font-mono tabular-nums text-xs text-slate-600 whitespace-nowrap">
                        {rec.date}
                      </td>
                      <td className="py-2.5 px-3.5 whitespace-nowrap">
                        <div className="flex items-center gap-2.5">
                          <span
                            aria-hidden="true"
                            className={`w-7 h-7 rounded-lg bg-gradient-to-br ${getDiscStudentGrad(
                              rec.studentName
                            )} text-white text-[10px] font-bold flex items-center justify-center shrink-0 shadow-2xs`}
                          >
                            {getDiscStudentInitials(rec.studentName)}
                          </span>
                          <span className="font-semibold text-xs sm:text-sm text-slate-900">
                            {rec.studentName}
                          </span>
                        </div>
                      </td>
                      <td className="py-2.5 px-3.5 text-xs sm:text-sm text-slate-600 font-medium whitespace-nowrap">
                        {rec.className}
                      </td>
                      <td className="py-2.5 px-3.5 max-w-[270px] sm:max-w-[330px] whitespace-nowrap">
                        <div
                          className="truncate text-xs sm:text-sm text-slate-900"
                          title={`${rec.violationName} · ${rec.categoryLabel}${
                            rec.description ? ` · ${rec.description}` : ''
                          }`}
                        >
                          <span className="font-semibold">{rec.violationName}</span>
                          <span className={`ml-1.5 text-xs font-bold ${catColor}`}>
                            · {rec.categoryLabel}
                          </span>
                          {rec.description && (
                            <span className="text-xs text-slate-500">
                              {' · '}
                              {truncateText(rec.description, 45)}
                            </span>
                          )}
                        </div>
                      </td>
                      <td
                        className={`py-2.5 px-3.5 text-right font-mono tabular-nums font-bold text-xs sm:text-sm whitespace-nowrap ${
                          rec.isCompleted
                            ? 'bg-emerald-50/75 text-emerald-700'
                            : 'text-rose-700'
                        }`}
                        title={
                          rec.isCompleted
                            ? `Terkunci & selesai (+${rec.rawPoints} pt tidak dihitung lagi)`
                            : undefined
                        }
                      >
                        {rec.isCompleted ? (
                          <span className="inline-flex items-center justify-end gap-1.5">
                            <Lock className="w-3.5 h-3.5 shrink-0" />
                            <span className="line-through opacity-60 text-xs font-normal">
                              +{rec.rawPoints}
                            </span>
                            <span>0 pt</span>
                          </span>
                        ) : (
                          `+${rec.points} pt`
                        )}
                      </td>
                      <td className="py-2.5 px-3.5 whitespace-nowrap">
                        <div className={`inline-flex items-center gap-1.5 text-xs font-bold ${statusColor}`}>
                          {rec.followUpStatus === 'Selesai' ? (
                            <CheckCircle2 className="w-3.5 h-3.5 shrink-0" />
                          ) : rec.followUpStatus === 'Dalam Pembinaan' ? (
                            <Clock className="w-3.5 h-3.5 shrink-0" />
                          ) : (
                            <AlertTriangle className="w-3.5 h-3.5 shrink-0" />
                          )}
                          <span>{rec.followUpStatus}</span>
                        </div>
                      </td>
                      <td className="py-2.5 px-3.5 text-center whitespace-nowrap">
                        <button
                          type="button"
                          onClick={() => setReadingRecord(rec)}
                          className="inline-flex items-center gap-1.5 px-2.5 py-1 text-xs font-semibold text-indigo-700 bg-indigo-50 hover:bg-indigo-600 hover:text-white border border-indigo-200 rounded-lg transition-colors cursor-pointer whitespace-nowrap"
                        >
                          <Eye className="w-3.5 h-3.5 shrink-0" />
                          <span>Baca</span>
                        </button>
                      </td>
                      <td className="py-2.5 px-4 sm:px-5 text-right whitespace-nowrap">
                        {rec.isCompleted ? (
                          <span
                            className="inline-flex items-center gap-1 text-xs font-semibold text-emerald-700"
                            title="Sudah ditandai selesai dan terkunci"
                          >
                            <Lock className="w-3.5 h-3.5 shrink-0" />
                            <span>Terkunci</span>
                          </span>
                        ) : isAdmin && confirmDeleteRecordId === rec.id ? (
                          <div className="inline-flex items-center justify-end gap-1.5">
                            <button
                              type="button"
                              disabled={deletingRecordId === rec.id}
                              onClick={() => void handleDeleteRecord(rec)}
                              className="px-2.5 py-1 text-xs font-semibold text-white bg-gradient-to-r from-rose-500 to-red-600 hover:from-rose-600 hover:to-red-700 disabled:opacity-50 rounded-lg transition-colors cursor-pointer whitespace-nowrap"
                            >
                              {deletingRecordId === rec.id ? 'Menghapus...' : 'Ya, Hapus'}
                            </button>
                            <button
                              type="button"
                              disabled={deletingRecordId === rec.id}
                              onClick={() => setConfirmDeleteRecordId(null)}
                              className="px-2.5 py-1 text-xs font-medium text-slate-700 bg-slate-100 hover:bg-slate-200 disabled:opacity-50 rounded-lg transition-colors cursor-pointer"
                            >
                              Batal
                            </button>
                          </div>
                        ) : (
                          <div className="inline-flex items-center gap-1.5">
                            <button
                              type="button"
                              onClick={() => {
                                setConfirmDeleteRecordId(null);
                                onNavigateSection('tindak-lanjut');
                              }}
                              className="px-2.5 py-1 text-xs font-semibold text-amber-800 bg-amber-50 hover:bg-amber-500 hover:text-white border border-amber-200/80 rounded-lg transition-colors cursor-pointer"
                            >
                              Tindak Lanjut
                            </button>
                            {isAdmin && (
                              <button
                                type="button"
                                onClick={() => {
                                  setRecError('');
                                  setConfirmDeleteRecordId(rec.id);
                                }}
                                title="Hapus catatan pelanggaran"
                                className="p-1.5 text-rose-600 bg-rose-50 hover:bg-rose-600 hover:text-white border border-rose-200/80 rounded-lg transition-colors cursor-pointer"
                              >
                                <Trash2 className="w-3.5 h-3.5" />
                              </button>
                            )}
                          </div>
                        )}
                      </td>
                    </tr>
                  );
                })}
                {dailyRecapRecords.length === 0 && (
                  <tr>
                    <td colSpan={8} className="py-10 px-4 text-center">
                      <div className="w-11 h-11 mx-auto rounded-2xl bg-gradient-to-br from-cyan-500 to-indigo-600 text-white flex items-center justify-center shadow-xs mb-2.5">
                        <Clock className="w-5 h-5" />
                      </div>
                      <div className="text-sm font-bold text-slate-900">
                        Belum ada catatan pelanggaran harian
                      </div>
                      <p className="text-xs text-slate-500 mt-0.5 max-w-md mx-auto">
                        Ubah tanggal, kategori pelanggaran, kata kunci pencarian, atau filter kelas untuk melihat data lainnya.
                      </p>
                      {(categoryFilter !== 'ALL' || recapDailyDate !== '' || dailySearch.trim() !== '') && (
                        <button
                          type="button"
                          onClick={() => {
                            setCategoryFilter('ALL');
                            setRecapDailyDate('');
                            setDailySearch('');
                          }}
                          className="mt-3 inline-flex items-center gap-1.5 px-3.5 py-1.5 text-xs font-semibold text-white bg-gradient-to-r from-cyan-600 to-indigo-600 hover:from-cyan-700 hover:to-indigo-700 rounded-xl shadow-xs transition-all cursor-pointer"
                        >
                          <RotateCcw className="w-3.5 h-3.5" />
                          Tampilkan Semua Catatan
                        </button>
                      )}
                    </td>
                  </tr>
                )}
              </tbody>
            </table>
          </div>
        </div>
      )}

      {/* SECTION 2: REKAP PELANGGARAN BULANAN */}
      {section === 'bulanan' && (
        <div className="bg-white border border-teal-200/80 rounded-2xl overflow-hidden shadow-xs cbt-fade-up cbt-stagger-2">
          <div className="h-1 bg-gradient-to-r from-emerald-500 via-teal-500 to-cyan-600" />
          <div className="px-4 py-3.5 sm:px-5 bg-gradient-to-r from-emerald-50/70 via-white to-cyan-50/50 border-b border-teal-100 flex flex-col gap-3">
            <div className="flex flex-col xl:flex-row xl:items-center xl:justify-between gap-2.5">
              <div>
                <h3 className="text-sm sm:text-base font-bold text-slate-900">
                  Rekap Pelanggaran Bulanan — {formatMonthLabel(recapMonth)}
                </h3>
                <p className="text-xs text-slate-600 mt-0.5">
                  Menampilkan{' '}
                  <span className="font-mono tabular-nums font-semibold text-teal-700">
                    {monthlyRecapRows.length}
                  </span>{' '}
                  siswa (
                  <span className="font-mono tabular-nums font-semibold text-slate-800">
                    {monthlyRecapRecords.filter((r) => !r.isCompleted).length}
                  </span>{' '}
                  kasus aktif,{' '}
                  <span className="font-mono tabular-nums font-bold text-rose-700">
                    +{monthlyRecapRecords.reduce((s, r) => s + r.points, 0)} pt
                  </span>
                  ) pada {formatMonthLabel(recapMonth)}
                </p>
              </div>

              <div className="flex flex-wrap items-center gap-2">
                <div className="relative w-full sm:w-60">
                  <Search className="w-3.5 h-3.5 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" />
                  <input
                    type="text"
                    value={monthlySearch}
                    onChange={(e) => setMonthlySearch(e.target.value)}
                    placeholder="Cari siswa, kelas, rincian..."
                    aria-label="Cari catatan pelanggaran bulanan"
                    className="w-full pl-8 pr-8 py-1.5 text-xs border border-teal-200/90 rounded-xl bg-white text-slate-800 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-teal-400 focus:border-teal-400"
                  />
                  {monthlySearch && (
                    <button
                      type="button"
                      onClick={() => setMonthlySearch('')}
                      aria-label="Hapus kata kunci pencarian bulanan"
                      className="absolute right-2 top-1/2 -translate-y-1/2 p-0.5 text-slate-400 hover:text-slate-700 rounded cursor-pointer"
                    >
                      <X className="w-3.5 h-3.5" />
                    </button>
                  )}
                </div>

                <div className="flex items-center gap-1.5">
                  <label
                    htmlFor="disc-recap-month"
                    className="text-xs font-semibold text-slate-600 hidden sm:inline"
                  >
                    Bulan:
                  </label>
                  <input
                    id="disc-recap-month"
                    type="month"
                    value={recapMonth}
                    onChange={(e) => setRecapMonth(e.target.value || todayIso.slice(0, 7))}
                    aria-label="Pilih Bulan Rekap Bulanan"
                    className="px-2.5 py-1.5 text-xs font-mono border border-teal-200/90 rounded-xl bg-white text-slate-700 focus:outline-none focus:ring-2 focus:ring-teal-400"
                  />
                  {recapMonth !== todayIso.slice(0, 7) && (
                    <button
                      type="button"
                      onClick={() => setRecapMonth(todayIso.slice(0, 7))}
                      className="px-2.5 py-1.5 text-xs font-semibold text-teal-800 bg-teal-50 hover:bg-teal-100 border border-teal-200 rounded-xl cursor-pointer whitespace-nowrap transition-colors"
                    >
                      Bulan Ini
                    </button>
                  )}
                </div>

                <div className="inline-flex flex-wrap items-center gap-1 p-1 bg-teal-100/60 border border-teal-200/70 rounded-xl">
                  {(
                    [
                      {
                        key: 'ALL' as const,
                        label: `Semua (${monthlyCategoryCounts.all})`,
                        activeCls:
                          'bg-gradient-to-r from-teal-600 to-cyan-600 text-white shadow-xs',
                      },
                      {
                        key: 'Ringan' as const,
                        label: `Ringan (${monthlyCategoryCounts.ringan})`,
                        activeCls:
                          'bg-gradient-to-r from-cyan-500 to-sky-600 text-white shadow-xs',
                      },
                      {
                        key: 'Sedang' as const,
                        label: `Sedang (${monthlyCategoryCounts.sedang})`,
                        activeCls:
                          'bg-gradient-to-r from-amber-500 to-orange-500 text-white shadow-xs',
                      },
                      {
                        key: 'Berat' as const,
                        label: `Berat (${monthlyCategoryCounts.berat})`,
                        activeCls:
                          'bg-gradient-to-r from-rose-500 to-red-600 text-white shadow-xs',
                      },
                    ] as const
                  ).map((tab) => (
                    <button
                      key={tab.key}
                      type="button"
                      onClick={() => setCategoryFilter(tab.key)}
                      className={`px-2.5 py-1 text-xs font-semibold rounded-lg transition-all whitespace-nowrap shrink-0 cursor-pointer ${
                        categoryFilter === tab.key
                          ? tab.activeCls
                          : 'text-slate-700 hover:bg-white/85 hover:text-slate-900'
                      }`}
                    >
                      {tab.label}
                    </button>
                  ))}
                </div>
              </div>
            </div>
          </div>

          <div className="overflow-x-auto">
            <table className="w-full text-sm">
              <thead>
                <tr className="border-b border-teal-200/80 bg-gradient-to-r from-emerald-50 via-teal-50/80 to-cyan-50/60 text-left text-[11px] font-bold uppercase tracking-wider text-teal-950 whitespace-nowrap">
                  <th className="py-2.5 px-4 sm:px-5 w-12">No</th>
                  <th className="py-2.5 px-3.5">Nama Siswa</th>
                  <th className="py-2.5 px-3.5">Kelas</th>
                  <th className="py-2.5 px-3 text-right text-sky-700">Ringan</th>
                  <th className="py-2.5 px-3 text-right text-amber-700">Sedang</th>
                  <th className="py-2.5 px-3 text-right text-rose-700">Berat</th>
                  <th className="py-2.5 px-3.5 text-right">Total Kasus</th>
                  <th className="py-2.5 px-3.5 text-right text-rose-700">Total Point</th>
                  <th className="py-2.5 px-3.5">Rincian Pelanggaran</th>
                  <th className="py-2.5 px-4 sm:px-5 text-center">Baca</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-slate-100">
                {monthlyRecapRows.map((row, idx) => (
                  <tr
                    key={`${row.studentId}-${idx}`}
                    className={`transition-colors ${
                      row.allCompleted
                        ? 'bg-emerald-50/25 hover:bg-emerald-50/45'
                        : 'hover:bg-teal-50/40'
                    }`}
                  >
                    <td className="py-2.5 px-4 sm:px-5 font-mono tabular-nums text-xs text-slate-500 whitespace-nowrap">
                      {idx + 1}
                    </td>
                    <td className="py-2.5 px-3.5 whitespace-nowrap">
                      <div className="flex items-center gap-2.5">
                        <span
                          aria-hidden="true"
                          className={`w-7 h-7 rounded-lg bg-gradient-to-br ${getDiscStudentGrad(
                            row.studentName
                          )} text-white text-[10px] font-bold flex items-center justify-center shrink-0 shadow-2xs`}
                        >
                          {getDiscStudentInitials(row.studentName)}
                        </span>
                        <span className="font-semibold text-xs sm:text-sm text-slate-900">
                          {row.studentName}
                        </span>
                      </div>
                    </td>
                    <td className="py-2.5 px-3.5 text-xs sm:text-sm text-slate-600 font-medium whitespace-nowrap">
                      {row.className}
                    </td>
                    <td className="py-2.5 px-3 text-right font-mono tabular-nums text-xs sm:text-sm text-sky-700 font-bold whitespace-nowrap">
                      {row.ringan}
                    </td>
                    <td className="py-2.5 px-3 text-right font-mono tabular-nums text-xs sm:text-sm text-amber-700 font-bold whitespace-nowrap">
                      {row.sedang}
                    </td>
                    <td className="py-2.5 px-3 text-right font-mono tabular-nums text-xs sm:text-sm text-rose-700 font-bold whitespace-nowrap">
                      {row.berat}
                    </td>
                    <td className="py-2.5 px-3.5 text-right font-mono tabular-nums text-xs sm:text-sm font-bold text-slate-900 whitespace-nowrap">
                      {row.count}
                    </td>
                    <td
                      className={`py-2.5 px-3.5 text-right font-mono tabular-nums text-xs sm:text-sm font-bold whitespace-nowrap ${
                        row.allCompleted
                          ? 'bg-emerald-50/75 text-emerald-700'
                          : 'text-rose-700'
                      }`}
                    >
                      {row.allCompleted ? (
                        <span className="inline-flex items-center justify-end gap-1">
                          <Lock className="w-3.5 h-3.5 shrink-0" />
                          <span>0 pt</span>
                        </span>
                      ) : (
                        `+${row.points} pt`
                      )}
                    </td>
                    <td className="py-2.5 px-3.5 text-xs text-slate-600 max-w-[240px] sm:max-w-[300px] whitespace-nowrap">
                      <div className="truncate" title={row.details.join(' · ')}>
                        {truncateText(row.details.join(' · '), 55)}
                      </div>
                    </td>
                    <td className="py-2.5 px-4 sm:px-5 text-center whitespace-nowrap">
                      <button
                        type="button"
                        onClick={() =>
                          setReadingSummaryRow({
                            title: `Rincian Pelanggaran Bulanan — ${formatMonthLabel(recapMonth)}`,
                            studentName: row.studentName,
                            className: row.className,
                            totalPoints: row.points,
                            totalCount: row.count,
                            records: row.records,
                          })
                        }
                        className="inline-flex items-center gap-1.5 px-2.5 py-1 text-xs font-semibold text-indigo-700 bg-indigo-50 hover:bg-indigo-600 hover:text-white border border-indigo-200 rounded-lg transition-colors cursor-pointer whitespace-nowrap"
                      >
                        <Eye className="w-3.5 h-3.5 shrink-0" />
                        <span>Baca</span>
                      </button>
                    </td>
                  </tr>
                ))}
                {monthlyRecapRows.length === 0 && (
                  <tr>
                    <td colSpan={10} className="py-10 px-4 text-center">
                      <div className="w-11 h-11 mx-auto rounded-2xl bg-gradient-to-br from-emerald-500 to-cyan-600 text-white flex items-center justify-center shadow-xs mb-2.5">
                        <Calendar className="w-5 h-5" />
                      </div>
                      <div className="text-sm font-bold text-slate-900">
                        Belum ada pelanggaran tercatat pada bulan {formatMonthLabel(recapMonth)}
                      </div>
                      <p className="text-xs text-slate-500 mt-0.5 max-w-md mx-auto">
                        Ubah bulan, kategori pelanggaran, kata kunci pencarian, atau filter kelas untuk melihat data lainnya.
                      </p>
                      {(categoryFilter !== 'ALL' ||
                        monthlySearch.trim() !== '' ||
                        recapMonth !== todayIso.slice(0, 7)) && (
                        <button
                          type="button"
                          onClick={() => {
                            setCategoryFilter('ALL');
                            setMonthlySearch('');
                            setRecapMonth(todayIso.slice(0, 7));
                          }}
                          className="mt-3 inline-flex items-center gap-1.5 px-3.5 py-1.5 text-xs font-semibold text-white bg-gradient-to-r from-emerald-600 to-cyan-600 hover:from-emerald-700 hover:to-cyan-700 rounded-xl shadow-xs transition-all cursor-pointer"
                        >
                          <RotateCcw className="w-3.5 h-3.5" />
                          Reset Filter Bulanan
                        </button>
                      )}
                    </td>
                  </tr>
                )}
              </tbody>
            </table>
          </div>
        </div>
      )}

      {/* SECTION 3: REKAP PELANGGARAN TAHUNAN */}
      {section === 'tahunan' && (
        <div className="bg-white border border-rose-200/80 rounded-2xl overflow-hidden shadow-xs cbt-fade-up cbt-stagger-2">
          <div className="h-1 bg-gradient-to-r from-orange-500 via-rose-500 to-fuchsia-600" />
          <div className="px-4 py-3.5 sm:px-5 bg-gradient-to-r from-orange-50/70 via-white to-fuchsia-50/50 border-b border-rose-100 flex flex-col gap-3">
            <div className="flex flex-col xl:flex-row xl:items-center xl:justify-between gap-2.5">
              <div>
                <h3 className="text-sm sm:text-base font-bold text-slate-900">
                  Rekap Pelanggaran Tahunan — {recapYear}
                </h3>
                <p className="text-xs text-slate-600 mt-0.5">
                  Menampilkan{' '}
                  <span className="font-mono tabular-nums font-semibold text-rose-700">
                    {yearlyRecapRows.length}
                  </span>{' '}
                  siswa (
                  <span className="font-mono tabular-nums font-semibold text-slate-800">
                    {yearlyRecapRecords.filter((r) => !r.isCompleted).length}
                  </span>{' '}
                  kasus aktif,{' '}
                  <span className="font-mono tabular-nums font-bold text-rose-700">
                    +{yearlyRecapRecords.reduce((s, r) => s + r.points, 0)} pt
                  </span>
                  ) pada tahun {recapYear}
                </p>
              </div>

              <div className="flex flex-wrap items-center gap-2">
                <div className="relative w-full sm:w-56">
                  <Search className="w-3.5 h-3.5 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" />
                  <input
                    type="text"
                    value={yearlySearch}
                    onChange={(e) => setYearlySearch(e.target.value)}
                    placeholder="Cari siswa, kelas, pelanggaran..."
                    aria-label="Cari catatan pelanggaran tahunan"
                    className="w-full pl-8 pr-8 py-1.5 text-xs border border-rose-200/90 rounded-xl bg-white text-slate-800 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-rose-400 focus:border-rose-400"
                  />
                  {yearlySearch && (
                    <button
                      type="button"
                      onClick={() => setYearlySearch('')}
                      aria-label="Hapus kata kunci pencarian tahunan"
                      className="absolute right-2 top-1/2 -translate-y-1/2 p-0.5 text-slate-400 hover:text-slate-700 rounded cursor-pointer"
                    >
                      <X className="w-3.5 h-3.5" />
                    </button>
                  )}
                </div>

                <div className="flex flex-wrap items-center gap-1.5">
                  <select
                    value={recapYear}
                    onChange={(e) => setRecapYear(e.target.value)}
                    aria-label="Pilih Tahun Rekap Tahunan"
                    className="px-2.5 py-1.5 text-xs font-mono font-semibold border border-rose-200/90 rounded-xl bg-white text-slate-700 focus:outline-none focus:ring-2 focus:ring-rose-400"
                  >
                    {recapYearOptions.map((yr) => (
                      <option key={yr} value={yr}>
                        Tahun {yr}
                      </option>
                    ))}
                  </select>
                  <select
                    value={yearlyPeriod}
                    onChange={(e) =>
                      setYearlyPeriod(e.target.value as YearlyPeriodFilter)
                    }
                    aria-label="Periode Tahunan"
                    className="px-2.5 py-1.5 text-xs font-semibold border border-rose-200/90 rounded-xl bg-white text-slate-700 focus:outline-none focus:ring-2 focus:ring-rose-400"
                  >
                    <option value="all">Semua (Jan–Des)</option>
                    <option value="sem1">Semester 1 (Jul–Des)</option>
                    <option value="sem2">Semester 2 (Jan–Jun)</option>
                  </select>
                </div>

                <div className="inline-flex flex-wrap items-center gap-1 p-1 bg-rose-100/60 border border-rose-200/70 rounded-xl">
                  {(
                    [
                      {
                        key: 'ALL' as const,
                        label: `Semua (${yearlyCategoryCounts.all})`,
                        activeCls:
                          'bg-gradient-to-r from-rose-600 to-fuchsia-600 text-white shadow-xs',
                      },
                      {
                        key: 'Ringan' as const,
                        label: `Ringan (${yearlyCategoryCounts.ringan})`,
                        activeCls:
                          'bg-gradient-to-r from-cyan-500 to-sky-600 text-white shadow-xs',
                      },
                      {
                        key: 'Sedang' as const,
                        label: `Sedang (${yearlyCategoryCounts.sedang})`,
                        activeCls:
                          'bg-gradient-to-r from-amber-500 to-orange-500 text-white shadow-xs',
                      },
                      {
                        key: 'Berat' as const,
                        label: `Berat (${yearlyCategoryCounts.berat})`,
                        activeCls:
                          'bg-gradient-to-r from-rose-500 to-red-600 text-white shadow-xs',
                      },
                    ] as const
                  ).map((tab) => (
                    <button
                      key={tab.key}
                      type="button"
                      onClick={() => setCategoryFilter(tab.key)}
                      className={`px-2.5 py-1 text-xs font-semibold rounded-lg transition-all whitespace-nowrap shrink-0 cursor-pointer ${
                        categoryFilter === tab.key
                          ? tab.activeCls
                          : 'text-slate-700 hover:bg-white/85 hover:text-slate-900'
                      }`}
                    >
                      {tab.label}
                    </button>
                  ))}
                </div>
              </div>
            </div>
          </div>

          <div className="overflow-x-auto">
            <table className="w-full text-sm">
              <thead>
                <tr className="border-b border-rose-200/80 bg-gradient-to-r from-orange-50 via-rose-50/80 to-fuchsia-50/60 text-left text-[11px] font-bold uppercase tracking-wider text-rose-950 whitespace-nowrap">
                  <th className="py-2.5 px-4 sm:px-5 w-12">No</th>
                  <th className="py-2.5 px-3.5">Nama Siswa</th>
                  <th className="py-2.5 px-3.5">Kelas</th>
                  <th className="py-2.5 px-3 text-right text-sky-700">Ringan</th>
                  <th className="py-2.5 px-3 text-right text-amber-700">Sedang</th>
                  <th className="py-2.5 px-3 text-right text-rose-700">Berat</th>
                  <th className="py-2.5 px-3.5 text-right">Total Kasus</th>
                  <th className="py-2.5 px-3.5 text-right text-rose-700">Total Point</th>
                  <th className="py-2.5 px-4 sm:px-5">Status Pembinaan</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-slate-100">
                {yearlyRecapRows.map((row, idx) => {
                  const guide = getPointGuidance(row.points);
                  return (
                    <tr
                      key={`${row.studentId}-${idx}`}
                      className={`transition-colors ${
                        row.allCompleted
                          ? 'bg-emerald-50/25 hover:bg-emerald-50/45'
                          : 'hover:bg-rose-50/40'
                      }`}
                    >
                      <td className="py-2.5 px-4 sm:px-5 font-mono tabular-nums text-xs text-slate-500 whitespace-nowrap">
                        {idx + 1}
                      </td>
                      <td className="py-2.5 px-3.5 whitespace-nowrap">
                        <div className="flex items-center gap-2.5">
                          <span
                            aria-hidden="true"
                            className={`w-7 h-7 rounded-lg bg-gradient-to-br ${getDiscStudentGrad(
                              row.studentName
                            )} text-white text-[10px] font-bold flex items-center justify-center shrink-0 shadow-2xs`}
                          >
                            {getDiscStudentInitials(row.studentName)}
                          </span>
                          <span className="font-semibold text-xs sm:text-sm text-slate-900">
                            {row.studentName}
                          </span>
                        </div>
                      </td>
                      <td className="py-2.5 px-3.5 text-xs sm:text-sm text-slate-600 font-medium whitespace-nowrap">
                        {row.className}
                      </td>
                      <td className="py-2.5 px-3 text-right font-mono tabular-nums text-xs sm:text-sm text-sky-700 font-bold whitespace-nowrap">
                        {row.ringan}
                      </td>
                      <td className="py-2.5 px-3 text-right font-mono tabular-nums text-xs sm:text-sm text-amber-700 font-bold whitespace-nowrap">
                        {row.sedang}
                      </td>
                      <td className="py-2.5 px-3 text-right font-mono tabular-nums text-xs sm:text-sm text-rose-700 font-bold whitespace-nowrap">
                        {row.berat}
                      </td>
                      <td className="py-2.5 px-3.5 text-right font-mono tabular-nums text-xs sm:text-sm font-bold text-slate-900 whitespace-nowrap">
                        {row.count}
                      </td>
                      <td
                        className={`py-2.5 px-3.5 text-right font-mono tabular-nums text-xs sm:text-sm font-bold whitespace-nowrap ${
                          row.allCompleted
                            ? 'bg-emerald-50/75 text-emerald-700'
                            : 'text-rose-700'
                        }`}
                      >
                        {row.allCompleted ? (
                          <span className="inline-flex items-center justify-end gap-1">
                            <Lock className="w-3.5 h-3.5 shrink-0" />
                            <span>0 pt</span>
                          </span>
                        ) : (
                          `+${row.points} pt`
                        )}
                      </td>
                      <td className="py-2.5 px-4 sm:px-5 whitespace-nowrap">
                        <span className={`text-xs font-bold ${guide.textClass}`}>
                          {guide.label}
                        </span>
                      </td>
                    </tr>
                  );
                })}
                {yearlyRecapRows.length === 0 && (
                  <tr>
                    <td colSpan={9} className="py-10 px-4 text-center">
                      <div className="w-11 h-11 mx-auto rounded-2xl bg-gradient-to-br from-orange-500 to-fuchsia-600 text-white flex items-center justify-center shadow-xs mb-2.5">
                        <BarChart3 className="w-5 h-5" />
                      </div>
                      <div className="text-sm font-bold text-slate-900">
                        Belum ada pelanggaran tercatat pada tahun {recapYear}
                      </div>
                      <p className="text-xs text-slate-500 mt-0.5 max-w-md mx-auto">
                        Ubah tahun, periode semester, kategori pelanggaran, kata kunci pencarian, atau filter kelas untuk melihat data lainnya.
                      </p>
                      {(categoryFilter !== 'ALL' ||
                        yearlySearch.trim() !== '' ||
                        yearlyPeriod !== 'all' ||
                        recapYear !== todayIso.slice(0, 4)) && (
                        <button
                          type="button"
                          onClick={() => {
                            setCategoryFilter('ALL');
                            setYearlySearch('');
                            setYearlyPeriod('all');
                            setRecapYear(todayIso.slice(0, 4));
                          }}
                          className="mt-3 inline-flex items-center gap-1.5 px-3.5 py-1.5 text-xs font-semibold text-white bg-gradient-to-r from-orange-600 to-fuchsia-600 hover:from-orange-700 hover:to-fuchsia-700 rounded-xl shadow-xs transition-all cursor-pointer"
                        >
                          <RotateCcw className="w-3.5 h-3.5" />
                          Reset Filter Tahunan
                        </button>
                      )}
                    </td>
                  </tr>
                )}
              </tbody>
            </table>
          </div>
        </div>
      )}

      {/* SECTION 2: TINDAK LANJUT */}
      {section === 'tindak-lanjut' && (
        <div className="space-y-3 cbt-fade-up cbt-stagger-2">
          {/* Toolbar Pencarian & Filter Status */}
          <div className="bg-white border border-amber-200/80 rounded-2xl overflow-hidden shadow-xs">
            <div className="h-1 bg-gradient-to-r from-amber-500 via-orange-500 to-rose-500" />
            <div className="px-4 py-3 bg-gradient-to-r from-amber-50/70 via-white to-orange-50/50 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
              <div>
                <h3 className="text-sm sm:text-base font-bold text-slate-900">
                  Daftar Tindak Lanjut Pembinaan Siswa
                </h3>
                <p className="text-xs text-slate-600 mt-0.5">
                  Menampilkan{' '}
                  <span className="font-mono tabular-nums font-semibold text-orange-700">
                    {followUpDisplayedRecords.length}
                  </span>{' '}
                  dari{' '}
                  <span className="font-mono tabular-nums font-semibold text-slate-800">
                    {followUpScopedSummary.all}
                  </span>{' '}
                  catatan pelanggaran pada cakupan kelas terpilih
                </p>
              </div>

              <div className="flex flex-col sm:flex-row sm:items-center gap-2.5">
                <div className="relative w-full sm:w-64">
                  <Search className="w-3.5 h-3.5 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" />
                  <input
                    type="text"
                    value={followUpSearch}
                    onChange={(e) => setFollowUpSearch(e.target.value)}
                    placeholder="Cari siswa, NIS, kelas, pelanggaran..."
                    aria-label="Cari catatan tindak lanjut"
                    className="w-full pl-8 pr-8 py-1.5 text-xs border border-amber-200/90 rounded-xl bg-white text-slate-800 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-orange-400 focus:border-orange-400"
                  />
                  {followUpSearch && (
                    <button
                      type="button"
                      onClick={() => setFollowUpSearch('')}
                      aria-label="Hapus kata kunci pencarian"
                      className="absolute right-2 top-1/2 -translate-y-1/2 p-0.5 text-slate-400 hover:text-slate-700 rounded cursor-pointer"
                    >
                      <X className="w-3.5 h-3.5" />
                    </button>
                  )}
                </div>

                <div className="inline-flex flex-wrap items-center gap-1 p-1 bg-amber-100/60 border border-amber-200/70 rounded-xl self-start sm:self-auto">
                  {(
                    [
                      {
                        key: 'ALL' as const,
                        label: `Semua (${followUpScopedSummary.all})`,
                        activeCls:
                          'bg-gradient-to-r from-amber-500 to-orange-500 text-white shadow-xs',
                      },
                      {
                        key: 'Belum Ditindak' as const,
                        label: `Belum Ditindak (${followUpScopedSummary.belum})`,
                        activeCls:
                          'bg-gradient-to-r from-rose-500 to-red-600 text-white shadow-xs',
                      },
                      {
                        key: 'Dalam Pembinaan' as const,
                        label: `Dalam Pembinaan (${followUpScopedSummary.pembinaan})`,
                        activeCls:
                          'bg-gradient-to-r from-sky-500 to-indigo-600 text-white shadow-xs',
                      },
                      {
                        key: 'Selesai' as const,
                        label: `Selesai (${followUpScopedSummary.selesai})`,
                        activeCls:
                          'bg-gradient-to-r from-emerald-500 to-teal-600 text-white shadow-xs',
                      },
                    ] as const
                  ).map((tab) => (
                    <button
                      key={tab.key}
                      type="button"
                      onClick={() => setFollowUpFilter(tab.key)}
                      className={`px-2.5 py-1 text-xs font-semibold rounded-lg transition-all whitespace-nowrap shrink-0 cursor-pointer ${
                        followUpFilter === tab.key
                          ? tab.activeCls
                          : 'text-slate-700 hover:bg-white/85 hover:text-slate-900'
                      }`}
                    >
                      {tab.label}
                    </button>
                  ))}
                </div>
              </div>
            </div>
          </div>

          {/* Vertical Follow-Up Cards */}
          {followUpDisplayedRecords.map((rec) => {
            const isEditing = activeFollowUpId === rec.id;
            const draft = followUpDrafts[rec.id];
            const topBar =
              rec.followUpStatus === 'Belum Ditindak'
                ? 'from-rose-500 via-red-500 to-orange-500'
                : rec.followUpStatus === 'Dalam Pembinaan'
                ? 'from-amber-400 via-sky-500 to-indigo-500'
                : 'from-emerald-500 via-teal-500 to-cyan-500';
            const cardBorder =
              rec.followUpStatus === 'Belum Ditindak'
                ? 'border-rose-200/80'
                : rec.followUpStatus === 'Dalam Pembinaan'
                ? 'border-sky-200/80'
                : 'border-emerald-200/80';
            const statusTextClass =
              rec.followUpStatus === 'Belum Ditindak'
                ? 'text-rose-700'
                : rec.followUpStatus === 'Dalam Pembinaan'
                ? 'text-sky-700'
                : 'text-emerald-700';
            const categoryTextClass =
              rec.category === 'Berat'
                ? 'text-rose-700'
                : rec.category === 'Sedang'
                ? 'text-amber-700'
                : 'text-sky-700';

            return (
              <article
                key={rec.id}
                className={`bg-white border ${cardBorder} rounded-2xl overflow-hidden shadow-xs hover:shadow-md transition-shadow`}
              >
                <div className={`h-1.5 w-full bg-gradient-to-r ${topBar}`} />
                <div className="p-4 sm:px-5 space-y-3">
                  <div className="flex flex-wrap items-start justify-between gap-3">
                    <div className="flex items-start gap-3 min-w-0">
                      <div
                        aria-hidden="true"
                        className={`w-10 h-10 rounded-xl bg-gradient-to-br ${getDiscStudentGrad(
                          rec.studentName
                        )} text-white font-bold text-xs flex items-center justify-center shrink-0 shadow-xs`}
                      >
                        {getDiscStudentInitials(rec.studentName)}
                      </div>
                      <div className="min-w-0">
                        <div className="flex flex-wrap items-center gap-x-1.5 gap-y-0.5 text-xs text-slate-500 leading-snug">
                          <span className={`font-bold ${categoryTextClass}`}>
                            {rec.categoryLabel}
                          </span>
                          <span aria-hidden="true">·</span>
                          {rec.isCompleted ? (
                            <span className="inline-flex items-center gap-1 font-mono tabular-nums font-semibold text-emerald-700">
                              <Lock className="w-3 h-3 shrink-0" />
                              <span>0 Point (Terkunci · sebelumnya +{rec.rawPoints})</span>
                            </span>
                          ) : (
                            <span className="font-mono tabular-nums font-bold text-indigo-700">
                              +{rec.points} Point
                            </span>
                          )}
                          <span aria-hidden="true">·</span>
                          <span className="font-medium text-slate-700">{rec.className}</span>
                          <span aria-hidden="true">·</span>
                          <span className="font-mono tabular-nums">{rec.date}</span>
                          <span aria-hidden="true">·</span>
                          <span>Pelapor: {rec.reportedBy}</span>
                        </div>
                        <h4 className="text-sm sm:text-base font-bold text-slate-900 mt-0.5 leading-snug">
                          {rec.studentName}{' '}
                          <span className="text-xs font-mono tabular-nums font-normal text-slate-500">
                            ({rec.studentNis || '—'})
                          </span>
                        </h4>
                      </div>
                    </div>

                    <div
                      className={`inline-flex items-center gap-1.5 text-xs font-bold shrink-0 ${statusTextClass}`}
                    >
                      {rec.followUpStatus === 'Belum Ditindak' ? (
                        <AlertTriangle className="w-3.5 h-3.5 shrink-0" />
                      ) : rec.followUpStatus === 'Dalam Pembinaan' ? (
                        <Clock className="w-3.5 h-3.5 shrink-0" />
                      ) : (
                        <CheckCircle2 className="w-3.5 h-3.5 shrink-0" />
                      )}
                      <span>{rec.followUpStatus}</span>
                    </div>
                  </div>

                  <div className="bg-gradient-to-r from-slate-50/90 via-white to-amber-50/40 border border-slate-200/80 rounded-xl px-3.5 py-2.5">
                    <div className="text-sm font-semibold text-slate-900 leading-snug">
                      {rec.violationName}
                    </div>
                    {rec.description && (
                      <p className="text-xs sm:text-sm text-slate-600 mt-1 leading-snug">
                        {rec.description}
                      </p>
                    )}
                  </div>

                  {(rec.followUpAction ||
                    (rec.followUpAttachments && rec.followUpAttachments.length > 0)) &&
                    !isEditing && (
                      <div className="bg-gradient-to-br from-indigo-50/80 via-sky-50/60 to-cyan-50/40 border border-indigo-200/75 rounded-xl px-3.5 py-2.5 space-y-1.5">
                        <div className="text-xs font-bold text-indigo-800 flex items-center gap-1.5">
                          <UserCheck className="w-3.5 h-3.5 text-indigo-600 shrink-0" />
                          <span>
                            Tindak Lanjut: {rec.followUpBy || 'Wali Kelas / Guru BK'}
                            {rec.followUpDate ? ` · ${rec.followUpDate}` : ''}
                          </span>
                        </div>
                        {rec.followUpAction && (
                          <p className="text-xs sm:text-sm text-slate-700 leading-snug">
                            {rec.followUpAction}
                          </p>
                        )}
                        {rec.followUpAttachments && rec.followUpAttachments.length > 0 && (
                          <div className="pt-1 flex flex-wrap items-center gap-1.5">
                            {rec.followUpAttachments.map((att, idx) => (
                              <a
                                key={att.id || att.driveFileId || idx}
                                href={att.driveUrl}
                                target="_blank"
                                rel="noopener noreferrer"
                                className="inline-flex items-center gap-1.5 px-2.5 py-1 text-xs font-medium text-emerald-900 bg-white hover:bg-emerald-50 border border-emerald-200 rounded-lg transition-colors shadow-2xs"
                              >
                                <Paperclip className="w-3 h-3 text-emerald-700 shrink-0" />
                                <span className="truncate max-w-[190px]">{att.name}</span>
                                {att.size ? (
                                  <span className="text-[10px] font-mono tabular-nums text-slate-500">
                                    ({formatAttachmentSize(att.size)})
                                  </span>
                                ) : null}
                                <ExternalLink className="w-3 h-3 text-emerald-700 shrink-0" />
                              </a>
                            ))}
                          </div>
                        )}
                      </div>
                    )}

                  {role === 'guru' && (
                    <div className="border-t border-slate-100 pt-2.5">
                      {!isEditing ? (
                        <div className="flex flex-wrap items-center justify-end gap-2">
                          <button
                            type="button"
                            onClick={() => openFollowUpEditor(rec)}
                            className="inline-flex items-center gap-1.5 px-3.5 py-1.5 text-xs font-semibold text-white bg-gradient-to-r from-indigo-600 to-blue-600 hover:from-indigo-700 hover:to-blue-700 rounded-xl shadow-xs transition-all whitespace-nowrap shrink-0 cursor-pointer"
                          >
                            <Pencil className="w-3.5 h-3.5" />
                            {rec.followUpAction ? 'Ubah Tindak Lanjut' : 'Catat Tindak Lanjut'}
                          </button>
                          {rec.followUpStatus !== 'Selesai' && (
                            <button
                              type="button"
                              disabled={savingFollowUpId === rec.id}
                              onClick={() => handleSaveFollowUp(rec, 'Selesai')}
                              className="inline-flex items-center gap-1.5 px-3.5 py-1.5 text-xs font-semibold text-white bg-gradient-to-r from-emerald-500 to-teal-600 hover:from-emerald-600 hover:to-teal-700 disabled:opacity-50 rounded-xl shadow-xs transition-all whitespace-nowrap shrink-0 cursor-pointer"
                            >
                              <CheckCircle2 className="w-3.5 h-3.5" />
                              Tandai Selesai
                            </button>
                          )}
                          {isAdmin && rec.followUpStatus === 'Selesai' && (
                            <button
                              type="button"
                              disabled={savingFollowUpId === rec.id}
                              onClick={() => handleSaveFollowUp(rec, 'Dalam Pembinaan')}
                              className="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-amber-800 bg-amber-50 hover:bg-amber-100 border border-amber-200 rounded-xl transition-colors whitespace-nowrap shrink-0 cursor-pointer"
                              title="Batalkan status selesai khusus Administrator"
                            >
                              <RotateCcw className="w-3.5 h-3.5" />
                              Batalkan Selesai
                            </button>
                          )}
                        </div>
                      ) : (
                        <div className="bg-gradient-to-br from-slate-50/90 via-indigo-50/35 to-sky-50/35 border border-indigo-200/75 rounded-xl p-3.5 space-y-3">
                          <div>
                            <div className="text-xs font-semibold text-indigo-900 mb-1.5">
                              Pilihan Cepat Tindakan Pembinaan
                            </div>
                            <div className="flex flex-wrap gap-1.5">
                              {QUICK_ACTIONS.map((qa) => (
                                <button
                                  key={qa}
                                  type="button"
                                  onClick={() =>
                                    setFollowUpDrafts((prev) => ({
                                      ...prev,
                                      [rec.id]: {
                                        ...(prev[rec.id] || {
                                          status: 'Dalam Pembinaan',
                                          date: getTodayIso(),
                                          by: 'Wali Kelas / Guru BK',
                                          attachments: rec.followUpAttachments
                                            ? [...rec.followUpAttachments]
                                            : [],
                                        }),
                                        action: qa,
                                      },
                                    }))
                                  }
                                  className="px-2.5 py-1 text-xs font-medium text-indigo-800 bg-white hover:bg-indigo-50 border border-indigo-200/80 rounded-lg shadow-2xs transition-colors cursor-pointer"
                                >
                                  + {qa}
                                </button>
                              ))}
                            </div>
                          </div>

                          <div className="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                            <div>
                              <label className="block text-xs font-semibold text-slate-700 mb-1">
                                Status Tindak Lanjut
                              </label>
                              <select
                                value={draft?.status || 'Dalam Pembinaan'}
                                onChange={(e) =>
                                  setFollowUpDrafts((prev) => ({
                                    ...prev,
                                    [rec.id]: {
                                      ...prev[rec.id],
                                      status: e.target.value as FollowUpStatus,
                                    },
                                  }))
                                }
                                className="w-full px-2.5 py-1.5 text-xs font-medium border border-slate-300 rounded-lg bg-white focus:outline-none focus:ring-2 focus:ring-indigo-600"
                              >
                                <option value="Belum Ditindak">Belum Ditindak</option>
                                <option value="Dalam Pembinaan">Dalam Pembinaan</option>
                                <option value="Selesai">Selesai</option>
                              </select>
                            </div>
                            <div>
                              <label className="block text-xs font-semibold text-slate-700 mb-1">
                                Tanggal Tindak Lanjut
                              </label>
                              <input
                                type="date"
                                value={draft?.date || getTodayIso()}
                                onChange={(e) =>
                                  setFollowUpDrafts((prev) => ({
                                    ...prev,
                                    [rec.id]: { ...prev[rec.id], date: e.target.value },
                                  }))
                                }
                                className="w-full px-2.5 py-1.5 text-xs font-mono border border-slate-300 rounded-lg bg-white focus:outline-none focus:ring-2 focus:ring-indigo-600"
                              />
                            </div>
                            <div>
                              <label className="block text-xs font-semibold text-slate-700 mb-1">
                                Penanggung Jawab
                              </label>
                              <input
                                type="text"
                                value={draft?.by || ''}
                                onChange={(e) =>
                                  setFollowUpDrafts((prev) => ({
                                    ...prev,
                                    [rec.id]: { ...prev[rec.id], by: e.target.value },
                                  }))
                                }
                                placeholder="Wali Kelas / Guru BK"
                                className="w-full px-2.5 py-1.5 text-xs border border-slate-300 rounded-lg bg-white focus:outline-none focus:ring-2 focus:ring-indigo-600"
                              />
                            </div>
                          </div>

                          <div>
                            <label className="block text-xs font-semibold text-slate-700 mb-1">
                              Catatan Tindak Lanjut &amp; Pembinaan
                            </label>
                            <textarea
                              rows={2}
                              value={draft?.action || ''}
                              onChange={(e) =>
                                setFollowUpDrafts((prev) => ({
                                  ...prev,
                                  [rec.id]: { ...prev[rec.id], action: e.target.value },
                                }))
                              }
                              placeholder="Tuliskan langkah pembinaan, hasil konseling, atau kesepakatan dengan siswa/orang tua..."
                              className="w-full px-3 py-2 text-sm border border-slate-300 rounded-lg bg-white focus:outline-none focus:ring-2 focus:ring-indigo-600"
                            />
                          </div>

                          {/* Upload Bukti Dokumen / Foto (Google Drive) */}
                          <div className="bg-emerald-50/55 border border-emerald-200/80 rounded-xl p-3 space-y-2">
                            <div className="flex flex-wrap items-center justify-between gap-2">
                              <div>
                                <div className="text-xs font-semibold text-slate-800 flex items-center gap-1.5">
                                  <Paperclip className="w-3.5 h-3.5 text-emerald-700" />
                                  <span>Bukti Dokumen / Foto (Google Drive)</span>
                                </div>
                                <p className="text-[11px] text-slate-500 mt-0.5">
                                  File otomatis diunggah ke Folder Drive ID:{' '}
                                  <span className="font-mono text-slate-700">
                                    {effectiveEvidenceFolderId}
                                  </span>{' '}
                                  (Maks. 10 MB per file: foto, PDF, Word, Excel).
                                </p>
                              </div>
                              <label
                                className={`inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold rounded-lg border transition-colors ${
                                  uploadingEvidenceId === rec.id || !hasEvidenceDriveConfig
                                    ? 'bg-slate-100 text-slate-400 border-slate-200 cursor-not-allowed'
                                    : 'bg-white text-emerald-800 border-emerald-300 hover:bg-emerald-50 cursor-pointer'
                                }`}
                              >
                                {uploadingEvidenceId === rec.id ? (
                                  <Loader2 className="w-3.5 h-3.5 animate-spin" />
                                ) : (
                                  <Upload className="w-3.5 h-3.5" />
                                )}
                                <span>
                                  {uploadingEvidenceId === rec.id
                                    ? 'Mengunggah ke Drive...'
                                    : 'Unggah Bukti Dokumen / Foto'}
                                </span>
                                <input
                                  type="file"
                                  multiple
                                  accept="image/*,.pdf,.doc,.docx,.xls,.xlsx,.txt"
                                  disabled={
                                    uploadingEvidenceId === rec.id || !hasEvidenceDriveConfig
                                  }
                                  onChange={(e) => {
                                    const files = e.target.files;
                                    void handleUploadEvidenceFiles(rec, files);
                                    e.target.value = '';
                                  }}
                                  className="hidden"
                                />
                              </label>
                            </div>

                            {!hasEvidenceDriveConfig && (
                              <div className="text-[11px] text-amber-800 bg-amber-50 border border-amber-200 rounded-md px-2.5 py-1.5">
                                Koneksi Web App Google Apps Script Drive belum diatur. Silakan buka menu{' '}
                                <span className="font-semibold">Backup &amp; Restore</span> untuk
                                mengisi URL Web App Apps Script Google Drive agar bukti dokumen/foto
                                dapat diunggah.
                              </div>
                            )}

                            {evidenceUploadError[rec.id] && (
                              <div className="text-xs text-rose-700 bg-rose-50 border border-rose-200 rounded-md px-2.5 py-1.5">
                                {evidenceUploadError[rec.id]}
                              </div>
                            )}

                            {draft?.attachments && draft.attachments.length > 0 && (
                              <div className="space-y-1.5 pt-1">
                                {draft.attachments.map((att, idx) => (
                                  <div
                                    key={att.id || att.driveFileId || idx}
                                    className="flex flex-wrap items-center justify-between gap-2 bg-white border border-emerald-200 rounded-lg px-2.5 py-1.5 text-xs"
                                  >
                                    <div className="flex items-center gap-2 min-w-0">
                                      <FileText className="w-3.5 h-3.5 text-emerald-700 shrink-0" />
                                      <span className="font-medium text-slate-800 truncate">
                                        {att.name}
                                      </span>
                                      {att.size ? (
                                        <span className="text-[11px] font-mono text-slate-500 shrink-0">
                                          {formatAttachmentSize(att.size)}
                                        </span>
                                      ) : null}
                                    </div>
                                    <div className="flex items-center gap-1.5 shrink-0">
                                      {att.driveUrl && (
                                        <a
                                          href={att.driveUrl}
                                          target="_blank"
                                          rel="noopener noreferrer"
                                          className="inline-flex items-center gap-1 px-2 py-0.5 text-[11px] font-semibold text-indigo-700 bg-indigo-50 hover:bg-indigo-100 rounded border border-indigo-200"
                                        >
                                          <span>Lihat di Drive</span>
                                          <ExternalLink className="w-3 h-3" />
                                        </a>
                                      )}
                                      <button
                                        type="button"
                                        onClick={() =>
                                          setDeleteAttachmentTarget({
                                            recId: rec.id,
                                            idx,
                                            name: att.name || `Lampiran #${idx + 1}`,
                                          })
                                        }
                                        title="Hapus lampiran ini"
                                        className="p-1 text-rose-600 hover:bg-rose-50 rounded cursor-pointer"
                                      >
                                        <Trash2 className="w-3.5 h-3.5" />
                                      </button>
                                    </div>
                                  </div>
                                ))}
                              </div>
                            )}
                          </div>

                          <div className="flex flex-wrap items-center justify-end gap-2">
                            <button
                              type="button"
                              onClick={() => setActiveFollowUpId(null)}
                              className="px-3.5 py-1.5 text-xs font-medium text-slate-700 bg-white hover:bg-slate-100 border border-slate-200 rounded-xl cursor-pointer"
                            >
                              Batal
                            </button>
                            <button
                              type="button"
                              disabled={
                                savingFollowUpId === rec.id || uploadingEvidenceId === rec.id
                              }
                              onClick={() => handleSaveFollowUp(rec)}
                              className="px-4 py-1.5 text-xs font-semibold text-white bg-gradient-to-r from-indigo-600 to-blue-600 hover:from-indigo-700 hover:to-blue-700 disabled:opacity-50 rounded-xl shadow-xs cursor-pointer"
                            >
                              {savingFollowUpId === rec.id ? 'Menyimpan...' : 'Simpan Tindak Lanjut'}
                            </button>
                          </div>
                        </div>
                      )}
                    </div>
                  )}
                </div>
              </article>
            );
          })}

          {followUpDisplayedRecords.length === 0 && (
            <div className="bg-white border border-amber-200/80 rounded-2xl p-8 text-center shadow-xs">
              <div className="w-12 h-12 mx-auto rounded-2xl bg-gradient-to-br from-amber-500 to-orange-500 text-white flex items-center justify-center shadow-xs mb-3">
                <UserCheck className="w-6 h-6" />
              </div>
              <h4 className="text-sm font-bold text-slate-900">
                Belum ada catatan tindak lanjut yang sesuai
              </h4>
              <p className="text-xs text-slate-500 mt-1 max-w-md mx-auto">
                Ubah filter status pembinaan, kata kunci pencarian, atau cakupan kelas untuk melihat catatan pelanggaran lainnya.
              </p>
              {(followUpFilter !== 'ALL' || followUpSearch.trim() !== '') && (
                <button
                  type="button"
                  onClick={() => {
                    setFollowUpFilter('ALL');
                    setFollowUpSearch('');
                  }}
                  className="mt-3.5 inline-flex items-center gap-1.5 px-3.5 py-1.5 text-xs font-semibold text-white bg-gradient-to-r from-amber-500 to-orange-500 hover:from-amber-600 hover:to-orange-600 rounded-xl shadow-xs transition-all cursor-pointer"
                >
                  <RotateCcw className="w-3.5 h-3.5" />
                  Tampilkan Semua Status
                </button>
              )}
            </div>
          )}
        </div>
      )}

      {/* SECTION 3: DATA POINT */}
      {section === 'point' && (
        <div className="space-y-3.5 cbt-fade-up cbt-stagger-2">
          {/* Pedoman Ambang Point (Interaktif sebagai Filter Cepat) */}
          <div className="grid grid-cols-2 lg:grid-cols-4 gap-2.5 sm:gap-3">
            {[
              {
                key: 'safe' as const,
                range: '0 – 15 Poin',
                title: 'Baik / Pembinaan Ringan',
                desc: 'Teguran lisan & pengingat',
                count: pointTierCounts.safe,
                surface: 'from-emerald-50 via-teal-50/60 to-white border-emerald-200/90',
                bar: 'from-emerald-500 to-teal-500',
                iconBg: 'from-emerald-500 to-teal-600',
                text: 'text-emerald-800',
                ring: 'ring-2 ring-emerald-500 border-emerald-400 shadow-sm',
                chip: 'bg-emerald-100 text-emerald-800 border-emerald-200',
                Icon: CheckCircle2,
              },
              {
                key: 'wali' as const,
                range: '16 – 40 Poin',
                title: 'Pembinaan Wali Kelas',
                desc: 'Komitmen tertulis & pantauan',
                count: pointTierCounts.wali,
                surface: 'from-sky-50 via-blue-50/60 to-white border-sky-200/90',
                bar: 'from-sky-500 to-blue-500',
                iconBg: 'from-sky-500 to-blue-600',
                text: 'text-sky-800',
                ring: 'ring-2 ring-sky-500 border-sky-400 shadow-sm',
                chip: 'bg-sky-100 text-sky-800 border-sky-200',
                Icon: UserCheck,
              },
              {
                key: 'bk' as const,
                range: '41 – 75 Poin',
                title: 'Konseling BK & SP',
                desc: 'Surat peringatan & wali',
                count: pointTierCounts.bk,
                surface: 'from-amber-50 via-orange-50/60 to-white border-amber-200/90',
                bar: 'from-amber-500 to-orange-500',
                iconBg: 'from-amber-500 to-orange-600',
                text: 'text-amber-800',
                ring: 'ring-2 ring-amber-500 border-amber-400 shadow-sm',
                chip: 'bg-amber-100 text-amber-800 border-amber-200',
                Icon: AlertTriangle,
              },
              {
                key: 'berat' as const,
                range: '> 75 Poin',
                title: 'Panggilan Orang Tua',
                desc: 'Pembinaan khusus & berat',
                count: pointTierCounts.berat,
                surface: 'from-rose-50 via-red-50/60 to-white border-rose-200/90',
                bar: 'from-rose-500 to-red-600',
                iconBg: 'from-rose-500 to-red-600',
                text: 'text-rose-800',
                ring: 'ring-2 ring-rose-500 border-rose-400 shadow-sm',
                chip: 'bg-rose-100 text-rose-800 border-rose-200',
                Icon: ShieldAlert,
              },
            ].map((tier) => {
              const isActive = pointTierFilter === tier.key;
              const TierIcon = tier.Icon;
              return (
                <button
                  key={tier.key}
                  type="button"
                  onClick={() => setPointTierFilter((prev) => (prev === tier.key ? 'ALL' : tier.key))}
                  aria-pressed={isActive}
                  className={`text-left bg-gradient-to-br ${tier.surface} border rounded-2xl overflow-hidden transition-all cursor-pointer hover:shadow-sm ${
                    isActive ? tier.ring : 'shadow-2xs'
                  }`}
                >
                  <div className={`h-1 bg-gradient-to-r ${tier.bar}`} />
                  <div className="p-3 flex items-start justify-between gap-2">
                    <div className="min-w-0">
                      <div className="flex flex-wrap items-center gap-1.5">
                        <span className={`text-[11px] font-mono tabular-nums font-bold ${tier.text}`}>
                          {tier.range}
                        </span>
                        <span className={`px-1.5 py-0.5 rounded-md border text-[10px] font-mono tabular-nums font-bold leading-none ${tier.chip}`}>
                          {tier.count}
                        </span>
                      </div>
                      <div className="text-xs font-bold text-slate-900 mt-1 truncate">
                        {tier.title}
                      </div>
                      <div className="text-[11px] text-slate-500 mt-0.5 truncate">
                        {tier.desc}
                      </div>
                    </div>
                    <span className={`w-8 h-8 rounded-xl bg-gradient-to-br ${tier.iconBg} text-white flex items-center justify-center shrink-0 shadow-xs`}>
                      <TierIcon className="w-4 h-4" />
                    </span>
                  </div>
                </button>
              );
            })}
          </div>

          {/* Tabel Akumulasi Point Per Siswa */}
          <div className="bg-white border border-indigo-200/80 rounded-2xl overflow-hidden shadow-sm cbt-fade-up cbt-stagger-3">
            <div className="h-1 bg-gradient-to-r from-indigo-500 via-violet-500 to-fuchsia-500" />
            <div className="px-4 py-3 bg-gradient-to-r from-indigo-50/85 via-violet-50/50 to-fuchsia-50/40 border-b border-indigo-100 flex flex-col lg:flex-row lg:items-center justify-between gap-2.5">
              <div className="flex items-center gap-2.5 min-w-0">
                <span className="w-8 h-8 rounded-xl bg-gradient-to-br from-indigo-500 to-violet-600 text-white flex items-center justify-center shrink-0 shadow-xs">
                  <Users className="w-4 h-4" />
                </span>
                <div className="min-w-0">
                  <h3 className="text-sm font-bold text-slate-900">
                    Rekap Akumulasi Point Kedisiplinan Siswa
                  </h3>
                  <p className="text-[11px] text-slate-600 truncate">
                    Menampilkan <span className="font-mono tabular-nums font-semibold text-indigo-800">{displayedPointRows.length}</span> dari{' '}
                    <span className="font-mono tabular-nums font-semibold">{studentPointRows.length}</span> siswa aktif, diurutkan dari total point tertinggi
                  </p>
                </div>
              </div>

              <div className="flex flex-wrap items-center gap-2">
                {pointTierFilter !== 'ALL' && (
                  <button
                    type="button"
                    onClick={() => setPointTierFilter('ALL')}
                    className="inline-flex items-center gap-1 px-2.5 py-1 text-xs font-semibold text-indigo-700 bg-white hover:bg-indigo-50 border border-indigo-200 rounded-lg transition-colors cursor-pointer whitespace-nowrap shrink-0"
                  >
                    <RotateCcw className="w-3 h-3" />
                    Semua ({pointTierCounts.all})
                  </button>
                )}
                <div className="relative w-full sm:w-64">
                  <Search className="w-3.5 h-3.5 text-indigo-500 absolute left-2.5 top-1/2 -translate-y-1/2 pointer-events-none" />
                  <input
                    type="text"
                    value={pointSearch}
                    onChange={(e) => setPointSearch(e.target.value)}
                    placeholder="Cari nama, NIS, NISN, kelas..."
                    aria-label="Cari data point siswa"
                    className="w-full pl-8 pr-7 py-1.5 text-xs bg-white border border-indigo-200/90 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500 text-slate-800 placeholder:text-slate-400"
                  />
                  {pointSearch && (
                    <button
                      type="button"
                      onClick={() => setPointSearch('')}
                      aria-label="Bersihkan pencarian data point"
                      className="absolute right-2 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 cursor-pointer"
                    >
                      <X className="w-3.5 h-3.5" />
                    </button>
                  )}
                </div>
              </div>
            </div>
            <div className="overflow-x-auto">
              <table className="w-full text-xs sm:text-sm">
                <thead>
                  <tr className="border-b border-indigo-200/80 bg-gradient-to-r from-indigo-50 via-violet-50/80 to-fuchsia-50/60 text-left text-[11px] font-bold uppercase tracking-wider text-indigo-950">
                    <th className="py-2.5 px-3 w-12 text-center">No</th>
                    <th className="py-2.5 px-3">NIS</th>
                    <th className="py-2.5 px-3">NISN</th>
                    <th className="py-2.5 px-3">Nama Siswa</th>
                    <th className="py-2.5 px-3">Kelas</th>
                    <th className="py-2.5 px-2.5 text-center text-sky-800">Ringan</th>
                    <th className="py-2.5 px-2.5 text-center text-amber-800">Sedang</th>
                    <th className="py-2.5 px-2.5 text-center text-rose-800">Berat</th>
                    <th className="py-2.5 px-2.5 text-center">Kasus</th>
                    <th className="py-2.5 px-3 text-right text-indigo-950">Total Point</th>
                    <th className="py-2.5 px-3">Status Pembinaan</th>
                  </tr>
                </thead>
                <tbody className="divide-y divide-slate-100">
                  {displayedPointRows.map((row, idx) => {
                    const guide = getPointGuidance(row.totalPoints);
                    const pts = row.totalPoints;
                    const barPct = pts === 0 ? 0 : Math.min(100, Math.max(8, Math.round((pts / 100) * 100)));
                    const initial = (row.student.name || '?').trim().charAt(0).toUpperCase();
                    const tierStyle =
                      pts === 0
                        ? {
                            row: 'hover:bg-emerald-50/35',
                            avatar: 'from-emerald-500 to-teal-500',
                            badge: 'bg-emerald-50 text-emerald-800 border-emerald-200',
                            dot: 'bg-emerald-500',
                            pointChip: 'bg-emerald-50 text-emerald-800 border-emerald-200',
                            bar: 'from-emerald-400 to-teal-500',
                          }
                        : pts <= 15
                        ? {
                            row: 'bg-sky-50/25 hover:bg-sky-50/60',
                            avatar: 'from-sky-500 to-blue-600',
                            badge: 'bg-sky-50 text-sky-800 border-sky-200',
                            dot: 'bg-sky-500',
                            pointChip: 'bg-sky-50 text-sky-800 border-sky-200',
                            bar: 'from-sky-400 to-blue-500',
                          }
                        : pts <= 40
                        ? {
                            row: 'bg-amber-50/30 hover:bg-amber-50/65',
                            avatar: 'from-amber-500 to-orange-500',
                            badge: 'bg-amber-50 text-amber-800 border-amber-200',
                            dot: 'bg-amber-500',
                            pointChip: 'bg-amber-50 text-amber-800 border-amber-200',
                            bar: 'from-amber-400 to-orange-500',
                          }
                        : pts <= 75
                        ? {
                            row: 'bg-orange-50/35 hover:bg-orange-50/70',
                            avatar: 'from-orange-500 to-rose-500',
                            badge: 'bg-orange-50 text-orange-800 border-orange-200',
                            dot: 'bg-orange-500',
                            pointChip: 'bg-orange-50 text-orange-800 border-orange-200',
                            bar: 'from-orange-500 to-rose-500',
                          }
                        : {
                            row: 'bg-rose-50/45 hover:bg-rose-50/80',
                            avatar: 'from-rose-600 to-red-600',
                            badge: 'bg-gradient-to-r from-rose-500 to-red-600 text-white border-transparent shadow-2xs',
                            dot: 'bg-amber-200',
                            pointChip: 'bg-rose-100 text-rose-800 border-rose-300',
                            bar: 'from-rose-500 to-red-600',
                          };
                    const rankClass =
                      pts > 0 && idx === 0
                        ? 'bg-gradient-to-br from-rose-500 to-red-600 text-white shadow-2xs'
                        : pts > 0 && idx === 1
                        ? 'bg-gradient-to-br from-orange-500 to-amber-500 text-white shadow-2xs'
                        : pts > 0 && idx === 2
                        ? 'bg-gradient-to-br from-amber-400 to-yellow-500 text-amber-950 shadow-2xs'
                        : 'bg-slate-100 text-slate-600';

                    return (
                      <tr key={row.student.id} className={`${tierStyle.row} transition-colors`}>
                        <td className="py-2 px-3 text-center">
                          <span className={`inline-flex items-center justify-center w-6 h-6 rounded-lg text-[11px] font-mono tabular-nums font-bold ${rankClass}`}>
                            {idx + 1}
                          </span>
                        </td>
                        <td className="py-2 px-3 font-mono tabular-nums text-xs text-slate-600 whitespace-nowrap">
                          {row.student.nis}
                        </td>
                        <td className="py-2 px-3 font-mono tabular-nums text-xs text-slate-500 whitespace-nowrap">
                          {row.student.nisn || '—'}
                        </td>
                        <td className="py-2 px-3">
                          <div className="flex items-center gap-2 min-w-0">
                            <span className={`w-7 h-7 rounded-lg bg-gradient-to-br ${tierStyle.avatar} text-white text-xs font-bold inline-flex items-center justify-center shrink-0 shadow-2xs`}>
                              {initial}
                            </span>
                            <span className="font-bold text-xs sm:text-[13px] text-slate-900 truncate max-w-[200px]">
                              {row.student.name}
                            </span>
                          </div>
                        </td>
                        <td className="py-2 px-3 whitespace-nowrap">
                          <span className="inline-flex px-2 py-0.5 rounded-md bg-indigo-50 text-indigo-800 border border-indigo-200/80 text-[11px] font-semibold">
                            {row.className}
                          </span>
                        </td>
                        <td className="py-2 px-2.5 text-center">
                          <span className={`inline-flex items-center justify-center min-w-[24px] px-1.5 py-0.5 rounded-md text-[11px] font-mono tabular-nums font-bold ${
                            row.ringanCount > 0 ? 'bg-sky-100 text-sky-800 border border-sky-200' : 'text-slate-400'
                          }`}>
                            {row.ringanCount}
                          </span>
                        </td>
                        <td className="py-2 px-2.5 text-center">
                          <span className={`inline-flex items-center justify-center min-w-[24px] px-1.5 py-0.5 rounded-md text-[11px] font-mono tabular-nums font-bold ${
                            row.sedangCount > 0 ? 'bg-amber-100 text-amber-800 border border-amber-200' : 'text-slate-400'
                          }`}>
                            {row.sedangCount}
                          </span>
                        </td>
                        <td className="py-2 px-2.5 text-center">
                          <span className={`inline-flex items-center justify-center min-w-[24px] px-1.5 py-0.5 rounded-md text-[11px] font-mono tabular-nums font-bold ${
                            row.beratCount > 0 ? 'bg-rose-100 text-rose-800 border border-rose-200' : 'text-slate-400'
                          }`}>
                            {row.beratCount}
                          </span>
                        </td>
                        <td className="py-2 px-2.5 text-center font-mono tabular-nums text-xs font-semibold text-slate-700">
                          {row.violationCount}
                        </td>
                        <td className="py-2 px-3 text-right whitespace-nowrap">
                          <div className="inline-flex flex-col items-end gap-1">
                            <span className={`inline-flex items-center px-2 py-0.5 rounded-lg border text-xs font-mono tabular-nums font-extrabold ${tierStyle.pointChip}`}>
                              {row.totalPoints} pt
                            </span>
                            <div className="w-16 h-1 rounded-full bg-slate-200/80 overflow-hidden">
                              <div
                                className={`h-full rounded-full bg-gradient-to-r ${tierStyle.bar}`}
                                style={{ width: `${barPct}%` }}
                              />
                            </div>
                          </div>
                        </td>
                        <td className="py-2 px-3 whitespace-nowrap">
                          <span className={`inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg border text-[11px] font-bold ${tierStyle.badge}`}>
                            <span className={`w-1.5 h-1.5 rounded-full shrink-0 ${tierStyle.dot}`} />
                            {guide.label}
                          </span>
                        </td>
                      </tr>
                    );
                  })}
                  {displayedPointRows.length === 0 && (
                    <tr>
                      <td colSpan={11} className="py-10 text-center text-xs text-slate-500 bg-gradient-to-r from-indigo-50/35 via-slate-50/50 to-violet-50/35">
                        {pointSearch.trim() || pointTierFilter !== 'ALL'
                          ? 'Tidak ada data siswa yang cocok dengan filter kategori/pencarian.'
                          : 'Tidak ada data siswa yang sesuai dengan filter.'}
                      </td>
                    </tr>
                  )}
                </tbody>
              </table>
            </div>
          </div>
        </div>
      )}

      {/* Modal Detail Baca Kelengkapan Pelanggaran */}
      {readingRecord && (
        <div
          className="fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4"
          onClick={() => setReadingRecord(null)}
        >
          <div
            role="dialog"
            aria-modal="true"
            aria-labelledby="discipline-read-modal-title"
            className="w-full max-w-xl bg-white rounded-2xl border border-slate-200 shadow-2xl overflow-hidden"
            onClick={(e) => e.stopPropagation()}
          >
            <div className="h-1.5 bg-gradient-to-r from-rose-500 via-red-500 to-indigo-500" />
            <div className="px-6 py-4 border-b border-slate-100 flex items-start justify-between gap-4">
              <div>
                <h3
                  id="discipline-read-modal-title"
                  className="text-base font-bold text-slate-900"
                >
                  Detail Catatan Pelanggaran
                </h3>
                <p className="text-xs text-slate-500 mt-0.5">
                  <span className="font-mono tabular-nums">{readingRecord.date}</span>
                  {' · '}
                  <span
                    className={`font-semibold ${
                      readingRecord.category === 'Berat'
                        ? 'text-rose-700'
                        : readingRecord.category === 'Sedang'
                        ? 'text-amber-700'
                        : 'text-sky-700'
                    }`}
                  >
                    Kategori {readingRecord.categoryLabel}
                  </span>
                  {' · '}
                  {readingRecord.isCompleted ? (
                    <span className="inline-flex items-center gap-1 font-mono tabular-nums font-bold text-emerald-700">
                      <Lock className="w-3 h-3 shrink-0" />
                      <span>0 pt (Terkunci · sebelumnya +{readingRecord.rawPoints} pt)</span>
                    </span>
                  ) : (
                    <span className="font-mono tabular-nums font-bold text-rose-700">
                      +{readingRecord.points} pt
                    </span>
                  )}
                </p>
              </div>
              <button
                type="button"
                onClick={() => setReadingRecord(null)}
                aria-label="Tutup detail pelanggaran"
                className="p-1.5 text-slate-400 hover:text-slate-700 hover:bg-slate-100 rounded-lg transition-colors cursor-pointer"
              >
                <X className="w-4 h-4" />
              </button>
            </div>

            {(() => {
              const statusColor =
                readingRecord.followUpStatus === 'Selesai'
                  ? 'text-emerald-700'
                  : readingRecord.followUpStatus === 'Dalam Pembinaan'
                  ? 'text-sky-700'
                  : 'text-rose-700';

              return (
                <div className="p-6 space-y-4 max-h-[75vh] overflow-y-auto text-sm">
                  <div className="grid grid-cols-1 sm:grid-cols-2 gap-3 bg-slate-50 border border-slate-200/80 rounded-xl p-3.5">
                    <div>
                      <div className="text-[11px] font-semibold text-slate-500">Nama Siswa</div>
                      <div className="font-semibold text-slate-900 mt-0.5">
                        {readingRecord.studentName}
                      </div>
                      {readingRecord.studentNis && (
                        <div className="text-xs font-mono tabular-nums text-slate-500">
                          NIS {readingRecord.studentNis}
                        </div>
                      )}
                    </div>
                    <div>
                      <div className="text-[11px] font-semibold text-slate-500">Kelas &amp; Pelapor</div>
                      <div className="font-semibold text-slate-900 mt-0.5">{readingRecord.className}</div>
                      <div className="text-xs text-slate-500">
                        Dicatat oleh: {readingRecord.reportedBy || 'Guru / Petugas'}
                      </div>
                    </div>
                  </div>

                  <div>
                    <div className="text-xs font-semibold text-slate-500 mb-1">
                      Jenis Pelanggaran
                    </div>
                    <div className="font-semibold text-slate-900 leading-relaxed">
                      {readingRecord.violationName}
                    </div>
                    {readingRecord.items.length > 1 && (
                      <ul className="mt-2 space-y-1 bg-slate-50 border border-slate-200/80 rounded-xl p-3 text-xs">
                        {readingRecord.items.map((item, idx) => (
                          <li key={item.id} className="flex items-center justify-between gap-2 text-slate-700">
                            <span>
                              {idx + 1}. {item.violationName}{' '}
                              <span className="text-slate-500">({item.category})</span>
                            </span>
                            <span className="font-mono tabular-nums font-semibold text-rose-700 shrink-0">
                              +{item.points} pt
                            </span>
                          </li>
                        ))}
                      </ul>
                    )}
                  </div>

                  <div>
                    <div className="text-xs font-semibold text-slate-500 mb-1">
                      Keterangan / Deskripsi Lengkap
                    </div>
                    <div className="p-3.5 bg-red-50/40 border border-red-100 rounded-xl text-slate-700 text-xs sm:text-sm leading-relaxed whitespace-pre-wrap">
                      {readingRecord.description?.trim()
                        ? readingRecord.description
                        : 'Tidak ada keterangan tambahan.'}
                    </div>
                  </div>

                  <div className="border-t border-slate-100 pt-3.5 space-y-1.5">
                    <div className="flex flex-wrap items-center justify-between gap-2">
                      <span className="text-xs font-semibold text-slate-500">
                        Status Tindak Lanjut
                      </span>
                      <span className={`text-xs font-bold ${statusColor}`}>
                        {readingRecord.followUpStatus}
                      </span>
                    </div>
                    {(readingRecord.followUpAction ||
                      (readingRecord.followUpAttachments &&
                        readingRecord.followUpAttachments.length > 0)) && (
                      <div className="text-xs text-slate-700 bg-amber-50/60 border border-amber-100 rounded-xl p-3 space-y-1.5 whitespace-pre-wrap">
                        {readingRecord.followUpAction && (
                          <div>
                            <span className="font-semibold text-slate-900">
                              Catatan Pembinaan:{' '}
                            </span>
                            {readingRecord.followUpAction}
                          </div>
                        )}
                        {(readingRecord.followUpBy || readingRecord.followUpDate) && (
                          <div className="text-[11px] text-slate-500">
                            {readingRecord.followUpBy || 'Wali Kelas / Guru BK'}
                            {readingRecord.followUpDate ? ` · ${readingRecord.followUpDate}` : ''}
                          </div>
                        )}
                        {readingRecord.followUpAttachments &&
                          readingRecord.followUpAttachments.length > 0 && (
                            <div className="pt-1 flex flex-wrap items-center gap-1.5">
                              {readingRecord.followUpAttachments.map((att, idx) => (
                                <a
                                  key={att.id || att.driveFileId || idx}
                                  href={att.driveUrl}
                                  target="_blank"
                                  rel="noopener noreferrer"
                                  className="inline-flex items-center gap-1.5 px-2.5 py-1 text-xs font-medium text-emerald-900 bg-white hover:bg-emerald-50 border border-emerald-200 rounded-md"
                                >
                                  <Paperclip className="w-3 h-3 text-emerald-700 shrink-0" />
                                  <span className="truncate max-w-[200px]">{att.name}</span>
                                  <ExternalLink className="w-3 h-3 text-emerald-700 shrink-0" />
                                </a>
                              ))}
                            </div>
                          )}
                      </div>
                    )}
                  </div>
                </div>
              );
            })()}

            <div className="px-6 py-3.5 bg-slate-50 border-t border-slate-100 flex items-center justify-end gap-2">
              <button
                type="button"
                onClick={() => {
                  setReadingRecord(null);
                  onNavigateSection('tindak-lanjut');
                }}
                className="px-3.5 py-2 text-xs font-semibold text-amber-800 bg-amber-50 hover:bg-amber-100 border border-amber-200 rounded-lg transition-colors cursor-pointer whitespace-nowrap"
              >
                Kelola Tindak Lanjut
              </button>
              <button
                type="button"
                onClick={() => setReadingRecord(null)}
                className="px-4 py-2 text-xs font-semibold text-white bg-slate-900 hover:bg-slate-800 rounded-lg transition-colors cursor-pointer whitespace-nowrap"
              >
                Tutup
              </button>
            </div>
          </div>
        </div>
      )}

      {/* Modal Detail Baca Rincian Pelanggaran Bulanan */}
      {readingSummaryRow && (
        <div
          className="fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4"
          onClick={() => setReadingSummaryRow(null)}
        >
          <div
            role="dialog"
            aria-modal="true"
            aria-labelledby="discipline-summary-read-modal-title"
            className="w-full max-w-2xl bg-white rounded-2xl border border-slate-200 shadow-2xl overflow-hidden"
            onClick={(e) => e.stopPropagation()}
          >
            <div className="h-1.5 bg-gradient-to-r from-orange-500 via-amber-500 to-rose-500" />
            <div className="px-6 py-4 border-b border-slate-100 flex items-start justify-between gap-4">
              <div>
                <h3
                  id="discipline-summary-read-modal-title"
                  className="text-base font-bold text-slate-900"
                >
                  {readingSummaryRow.title}
                </h3>
                <p className="text-xs text-slate-500 mt-0.5">
                  <span className="font-semibold text-slate-800">
                    {readingSummaryRow.studentName}
                  </span>
                  {' · '}
                  <span>{readingSummaryRow.className}</span>
                  {' · '}
                  <span className="font-mono tabular-nums font-semibold">
                    {readingSummaryRow.totalCount} kasus
                  </span>
                  {' · '}
                  <span className="font-mono tabular-nums font-bold text-rose-700">
                    +{readingSummaryRow.totalPoints} pt
                  </span>
                </p>
              </div>
              <button
                type="button"
                onClick={() => setReadingSummaryRow(null)}
                aria-label="Tutup rincian pelanggaran"
                className="p-1.5 text-slate-400 hover:text-slate-700 hover:bg-slate-100 rounded-lg transition-colors cursor-pointer"
              >
                <X className="w-4 h-4" />
              </button>
            </div>

            <div className="p-6 space-y-3 max-h-[70vh] overflow-y-auto">
              {readingSummaryRow.records.map((rec, i) => {
                const catColor =
                  rec.category === 'Berat'
                    ? 'text-rose-700'
                    : rec.category === 'Sedang'
                    ? 'text-amber-700'
                    : 'text-sky-700';
                const statusColor =
                  rec.followUpStatus === 'Selesai'
                    ? 'text-emerald-700'
                    : rec.followUpStatus === 'Dalam Pembinaan'
                    ? 'text-sky-700'
                    : 'text-rose-700';

                return (
                  <div
                    key={rec.id}
                    className="p-4 rounded-xl border border-slate-200 bg-slate-50/70 space-y-2"
                  >
                    <div className="flex flex-wrap items-center justify-between gap-2 text-xs">
                      <div className="flex flex-wrap items-center gap-2 text-slate-600">
                        <span className="font-mono tabular-nums font-semibold text-slate-800">
                          #{i + 1} · {rec.date}
                        </span>
                        <span aria-hidden="true">·</span>
                        <span className={`font-semibold ${catColor}`}>{rec.categoryLabel}</span>
                        <span aria-hidden="true">·</span>
                        <span className={`font-semibold ${statusColor}`}>
                          {rec.followUpStatus}
                        </span>
                      </div>
                      {rec.isCompleted ? (
                        <span className="inline-flex items-center gap-1 font-mono tabular-nums font-bold text-emerald-700">
                          <Lock className="w-3 h-3 shrink-0" />
                          <span className="line-through opacity-60 text-[11px] font-normal">
                            +{rec.rawPoints}
                          </span>
                          <span>0 pt</span>
                        </span>
                      ) : (
                        <span className="font-mono tabular-nums font-bold text-rose-700">
                          +{rec.points} pt
                        </span>
                      )}
                    </div>

                    <div className="text-sm font-semibold text-slate-900 leading-snug">
                      {rec.violationName}
                    </div>
                    {rec.items.length > 1 && (
                      <ul className="space-y-0.5 bg-white/80 border border-slate-200/80 rounded-lg px-3 py-2 text-xs">
                        {rec.items.map((item, idx) => (
                          <li key={item.id} className="flex items-center justify-between gap-2 text-slate-700">
                            <span>
                              {idx + 1}. {item.violationName}{' '}
                              <span className="text-slate-500">({item.category})</span>
                            </span>
                            <span className="font-mono tabular-nums font-semibold text-rose-700 shrink-0">
                              +{item.points} pt
                            </span>
                          </li>
                        ))}
                      </ul>
                    )}

                    <div className="text-xs text-slate-700 bg-white border border-slate-200/80 rounded-lg p-3 leading-relaxed whitespace-pre-wrap">
                      {rec.description?.trim()
                        ? rec.description
                        : 'Tidak ada keterangan tambahan.'}
                    </div>

                    <div className="text-[11px] text-slate-500 flex flex-wrap items-center justify-between gap-2">
                      <span>Dicatat oleh: {rec.reportedBy || 'Guru / Petugas'}</span>
                      {rec.followUpAction && (
                        <span className="text-slate-600">
                          Tindak lanjut: {rec.followUpAction}
                        </span>
                      )}
                    </div>
                    {rec.followUpAttachments && rec.followUpAttachments.length > 0 && (
                      <div className="pt-1 flex flex-wrap items-center gap-1.5">
                        {rec.followUpAttachments.map((att, idx) => (
                          <a
                            key={att.id || att.driveFileId || idx}
                            href={att.driveUrl}
                            target="_blank"
                            rel="noopener noreferrer"
                            className="inline-flex items-center gap-1 px-2 py-0.5 text-[11px] font-medium text-emerald-900 bg-white hover:bg-emerald-50 border border-emerald-200 rounded"
                          >
                            <Paperclip className="w-3 h-3 text-emerald-700 shrink-0" />
                            <span className="truncate max-w-[180px]">{att.name}</span>
                            <ExternalLink className="w-3 h-3 text-emerald-700 shrink-0" />
                          </a>
                        ))}
                      </div>
                    )}
                  </div>
                );
              })}
            </div>

            <div className="px-6 py-3.5 bg-slate-50 border-t border-slate-100 flex items-center justify-end gap-2">
              <button
                type="button"
                onClick={() => {
                  setReadingSummaryRow(null);
                  onNavigateSection('tindak-lanjut');
                }}
                className="px-3.5 py-2 text-xs font-semibold text-amber-800 bg-amber-50 hover:bg-amber-100 border border-amber-200 rounded-lg transition-colors cursor-pointer whitespace-nowrap"
              >
                Kelola Tindak Lanjut
              </button>
              <button
                type="button"
                onClick={() => setReadingSummaryRow(null)}
                className="px-4 py-2 text-xs font-semibold text-white bg-slate-900 hover:bg-slate-800 rounded-lg transition-colors cursor-pointer whitespace-nowrap"
              >
                Tutup
              </button>
            </div>
          </div>
        </div>
      )}

      <ConfirmDeleteModal
        open={Boolean(deleteAttachmentTarget)}
        title="Hapus Lampiran Bukti"
        itemName={deleteAttachmentTarget?.name}
        message="Apakah Anda yakin ingin menghapus lampiran bukti tindak lanjut ini dari draf?"
        warningText="Lampiran akan dihapus dari daftar tindak lanjut setelah Anda menyimpan perubahan."
        onCancel={() => setDeleteAttachmentTarget(null)}
        onConfirm={() => {
          if (!deleteAttachmentTarget) return;
          handleRemoveDraftAttachment(deleteAttachmentTarget.recId, deleteAttachmentTarget.idx);
          setDeleteAttachmentTarget(null);
        }}
      />
    </div>
  );
}
