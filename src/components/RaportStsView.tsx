import {
  AlertCircle,
  AlertTriangle,
  Award,
  Bold,
  BookOpen,
  CalendarCheck2,
  CheckCircle2,
  ChevronDown,
  ChevronUp,
  ClipboardCheck,
  Download,
  Eye,
  FileCheck2,
  FileSpreadsheet,
  FileText,
  ImagePlus,
  Italic,
  KeyRound,
  Layers,
  Lock,
  MessageSquareText,
  Printer,
  RefreshCw,
  RotateCcw,
  Save,
  Search,
  Settings2,
  SlidersHorizontal,
  Thermometer,
  Trash2,
  TrendingUp,
  Users,
  UserX,
  X,
} from 'lucide-react';
import { useEffect, useMemo, useRef, useState } from 'react';
import * as XLSX from 'xlsx';
import { api } from '../api.ts';
import type {
  AbsenceRecord,
  AcademicSemester,
  ClassRoom,
  HomeroomTeacher,
  KopLineConfig,
  Student,
  StsAttendanceRecord,
  StsKeySubjectConfig,
  StsKopLines,
  StsPrintPageSettings,
  StsReportSettings,
  StsScoreRecord,
  StsSemester,
  UserRole,
} from '../types.ts';
import {
  STS_KEY_SUBJECT_NAMES,
  createDefaultKeySubjects,
  createDefaultKopLines,
  createDefaultPrintPageSettings,
  getCandidateSubjectsForKey,
  normalizeKeySubjects,
  normalizePrintPageSettings,
  resolveAutoSourceSubjectLabel,
  resolveKopLines,
  withNormalizedSettings,
} from '../utils/kopDefaults.ts';
import { generateRaportStsPdf } from '../utils/raportPdf.ts';
import { generateRaportStsWord } from '../utils/raportWord.ts';

export type RaportStsSection = 'nilai' | 'ketidakhadiran' | 'cetak';

interface RaportStsViewProps {
  section: RaportStsSection;
  classes: ClassRoom[];
  students: Student[];
  subjects: string[];
  homeroomTeachers: HomeroomTeacher[];
  absences: AbsenceRecord[];
  stsScores: StsScoreRecord[];
  stsAttendance: StsAttendanceRecord[];
  stsSettings: StsReportSettings;
  activeAcademicYear?: string;
  activeSemester?: AcademicSemester;
  role: UserRole;
  initialClassId?: string;
  initialStudentId?: string;
  lockSelection?: boolean;
  onRefresh: () => Promise<void>;
}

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

function formatIndoDate(dateStr: string): string {
  if (!dateStr) return '—';
  const parts = dateStr.split('-');
  if (parts.length !== 3) return dateStr;
  const year = Number(parts[0]);
  const month = Number(parts[1]);
  const day = Number(parts[2]);
  if (!year || !month || !day || month < 1 || month > 12) return dateStr;
  return `${day} ${INDONESIAN_MONTHS[month - 1]} ${year}`;
}

function getSemesterDateRange(academicYear: string, semester: StsSemester): { start: string; end: string } {
  const [y1Str, y2Str] = academicYear.split('/');
  const startYear = Number(y1Str) || 2026;
  const endYear = Number(y2Str) || startYear + 1;
  if (semester === 'Semester 1 (Ganjil)') {
    return { start: `${startYear}-07-01`, end: `${startYear}-12-31` };
  }
  return { start: `${endYear}-01-01`, end: `${endYear}-06-30` };
}

export function RaportStsView({
  section,
  classes,
  students,
  subjects,
  homeroomTeachers,
  absences,
  stsScores,
  stsAttendance,
  stsSettings,
  activeAcademicYear,
  activeSemester,
  role,
  initialClassId,
  initialStudentId,
  lockSelection = false,
  onRefresh,
}: RaportStsViewProps) {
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

  const initialClassObj = classes.find((c) => c.id === initialClassId) || classes[0];
  const [selectedGradeLevel, setSelectedGradeLevel] = useState<string>(
    () => initialClassObj?.gradeLevel?.trim() || gradeLevelOptions[0] || ''
  );
  const [selectedClassId, setSelectedClassId] = useState<string>(
    initialClassId || classes[0]?.id || ''
  );
  const selectedSemester: StsSemester =
    activeSemester === 'Genap' ? 'Semester 2 (Genap)' : 'Semester 1 (Ganjil)';
  const selectedAcademicYear: string =
    activeAcademicYear?.trim() ||
    classes.find((c) => c.id === initialClassId)?.academicYear ||
    classes[0]?.academicYear ||
    '2026/2027';
  const [selectedSubject, setSelectedSubject] = useState<string>(
    STS_KEY_SUBJECT_NAMES[0] || subjects[0] || 'Matematika'
  );
  const [searchQuery, setSearchQuery] = useState<string>('');

  // Print section state
  const [selectedStudentId, setSelectedStudentId] = useState<string>(initialStudentId || '');
  const [printMode, setPrintMode] = useState<'single' | 'all'>('single');
  const [paperSize, setPaperSize] = useState<'A4' | 'F4'>('A4');
  const [showSettingsPanel, setShowSettingsPanel] = useState<boolean>(false);
  const [showKeySubjectsTable, setShowKeySubjectsTable] = useState<boolean>(false);
  const [showPageSetupPanel, setShowPageSetupPanel] = useState<boolean>(false);
  useEffect(() => {
    if (section !== 'cetak') {
      setShowKeySubjectsTable(false);
      setShowPageSetupPanel(false);
      setShowSettingsPanel(false);
    }
  }, [section]);
  const [keySubjectsSaving, setKeySubjectsSaving] = useState<boolean>(false);
  const [keySubjectsNotice, setKeySubjectsNotice] = useState<string>('');
  const [keySubjectsError, setKeySubjectsError] = useState<string>('');
  const [pageSetupSaving, setPageSetupSaving] = useState<boolean>(false);
  const [pageSetupNotice, setPageSetupNotice] = useState<string>('');
  const [pageSetupError, setPageSetupError] = useState<string>('');

  // Drafts
  const excelInputRef = useRef<HTMLInputElement | null>(null);
  const [scoreDrafts, setScoreDrafts] = useState<Record<string, StsScoreRecord>>({});
  const [scoreSaving, setScoreSaving] = useState(false);
  const [scoreNotice, setScoreNotice] = useState('');
  const [scoreNoticeTone, setScoreNoticeTone] = useState<'success' | 'warning'>('success');
  const [showDeleteModal, setShowDeleteModal] = useState(false);
  const [deleteScope, setDeleteScope] = useState<'subject' | 'class' | 'all'>('subject');
  const [deletingScores, setDeletingScores] = useState(false);

  const [attendanceDrafts, setAttendanceDrafts] = useState<Record<string, StsAttendanceRecord>>({});
  const [attendanceDirty, setAttendanceDirty] = useState(false);
  const [attendanceSaving, setAttendanceSaving] = useState(false);
  const [attendanceNotice, setAttendanceNotice] = useState('');

  const leftLogoInputRef = useRef<HTMLInputElement | null>(null);
  const rightLogoInputRef = useRef<HTMLInputElement | null>(null);
  const [settingsDraft, setSettingsDraft] = useState<StsReportSettings>(() =>
    withNormalizedSettings(stsSettings, new Date().toISOString().slice(0, 10))
  );
  const [settingsSaving, setSettingsSaving] = useState(false);
  const [settingsNotice, setSettingsNotice] = useState('');
  const [settingsError, setSettingsError] = useState('');

  const lockedClassObj = useMemo(
    () => (initialClassId ? classes.find((c) => c.id === initialClassId) : undefined),
    [classes, initialClassId]
  );
  const lockClassSelection = Boolean(lockSelection && lockedClassObj);
  const lockStudentSelection = Boolean(
    lockSelection && initialStudentId && students.some((s) => s.id === initialStudentId)
  );

  const effectiveGradeLevel = lockClassSelection && lockedClassObj
    ? lockedClassObj.gradeLevel?.trim() || 'Lainnya'
    : gradeLevelOptions.includes(selectedGradeLevel)
    ? selectedGradeLevel
    : gradeLevelOptions[0] || '';

  const classesByGrade = useMemo(() => {
    if (!effectiveGradeLevel) return classes;
    return classes.filter(
      (c) => (c.gradeLevel?.trim() || 'Lainnya') === effectiveGradeLevel
    );
  }, [classes, effectiveGradeLevel]);

  const effectiveClassId = lockClassSelection && lockedClassObj
    ? lockedClassObj.id
    : classesByGrade.some((c) => c.id === selectedClassId)
    ? selectedClassId
    : classesByGrade[0]?.id || '';

  const currentClass = useMemo(
    () => classes.find((c) => c.id === effectiveClassId),
    [classes, effectiveClassId]
  );

  const classStudents = useMemo(
    () =>
      students
        .filter((s) => s.classId === effectiveClassId && s.status === 'Aktif')
        .sort((a, b) => a.name.localeCompare(b.name)),
    [students, effectiveClassId]
  );

  const filteredStudents = useMemo(() => {
    const q = searchQuery.trim().toLowerCase();
    if (!q) return classStudents;
    return classStudents.filter(
      (s) => s.name.toLowerCase().includes(q) || s.nis.toLowerCase().includes(q)
    );
  }, [classStudents, searchQuery]);

  const effectiveStudentId =
    lockStudentSelection &&
    initialStudentId &&
    classStudents.some((s) => s.id === initialStudentId)
      ? initialStudentId
      : classStudents.some((s) => s.id === selectedStudentId)
      ? selectedStudentId
      : classStudents[0]?.id || '';

  // Compute daily attendance summary per student for the selected semester
  const dailyAbsenceSummaryMap = useMemo(() => {
    const range = getSemesterDateRange(selectedAcademicYear, selectedSemester);
    const map: Record<string, { sakit: number; izin: number; alpha: number }> = {};
    for (const stu of classStudents) {
      map[stu.id] = { sakit: 0, izin: 0, alpha: 0 };
    }
    for (const rec of absences) {
      if (rec.classId !== effectiveClassId) continue;
      if (rec.date < range.start || rec.date > range.end) continue;
      if (!map[rec.studentId]) continue;
      if (rec.status === 'Sakit') map[rec.studentId].sakit += 1;
      else if (rec.status === 'Izin') map[rec.studentId].izin += 1;
      else if (rec.status === 'Alpha') map[rec.studentId].alpha += 1;
    }
    return map;
  }, [absences, classStudents, effectiveClassId, selectedAcademicYear, selectedSemester]);

  // Sync score drafts
  useEffect(() => {
    const next: Record<string, StsScoreRecord> = {};
    for (const stu of classStudents) {
      const id = `${effectiveClassId}__${selectedAcademicYear}__${selectedSemester}__${selectedSubject}__${stu.id}`;
      const existing = stsScores.find((r) => r.id === id);
      next[stu.id] = existing
        ? {
            ...existing,
            tp1: existing.tp1 ?? null,
            tp2: existing.tp2 ?? null,
            tp3: existing.tp3 ?? null,
          }
        : {
            id,
            studentId: stu.id,
            classId: effectiveClassId,
            academicYear: selectedAcademicYear,
            semester: selectedSemester,
            subject: selectedSubject,
            tp1: null,
            tp2: null,
            tp3: null,
            kkm: 75,
            score: null,
            competencyNote: '',
            updatedAt: '',
          };
    }
    setScoreDrafts(next);
  }, [
    classStudents,
    effectiveClassId,
    selectedAcademicYear,
    selectedSemester,
    selectedSubject,
    stsScores,
  ]);

  useEffect(() => {
    setScoreNotice('');
  }, [effectiveClassId, selectedAcademicYear, selectedSemester, selectedSubject]);

  // Sync attendance drafts
  useEffect(() => {
    const next: Record<string, StsAttendanceRecord> = {};
    for (const stu of classStudents) {
      const id = `${effectiveClassId}__${selectedAcademicYear}__${selectedSemester}__${stu.id}`;
      const existing = stsAttendance.find((a) => a.id === id);
      const daily = dailyAbsenceSummaryMap[stu.id] || { sakit: 0, izin: 0, alpha: 0 };
      next[stu.id] = existing
        ? { ...existing }
        : {
            id,
            studentId: stu.id,
            classId: effectiveClassId,
            academicYear: selectedAcademicYear,
            semester: selectedSemester,
            sakit: daily.sakit,
            izin: daily.izin,
            alpha: daily.alpha,
            homeroomNote: '',
            updatedAt: '',
          };
    }
    setAttendanceDrafts(next);
    setAttendanceDirty(false);
    setAttendanceNotice('');
  }, [
    classStudents,
    effectiveClassId,
    selectedAcademicYear,
    selectedSemester,
    stsAttendance,
    dailyAbsenceSummaryMap,
  ]);

  useEffect(() => {
    setSettingsDraft(
      withNormalizedSettings(stsSettings, new Date().toISOString().slice(0, 10))
    );
  }, [stsSettings]);

  const resolvedPrintPage = useMemo(
    () => normalizePrintPageSettings(settingsDraft.printPage),
    [settingsDraft.printPage]
  );

  useEffect(() => {
    if (section !== 'cetak') return;
    const styleEl = document.createElement('style');
    styleEl.id = 'raport-sts-print-page';
    const pageDims = paperSize === 'F4' ? '215mm 330mm' : '210mm 297mm';
    styleEl.textContent = `@media print {
  @page { size: ${pageDims}; margin: ${resolvedPrintPage.marginTop}mm ${resolvedPrintPage.marginRight}mm ${resolvedPrintPage.marginBottom}mm ${resolvedPrintPage.marginLeft}mm; }
  .sts-print-sheet {
    -webkit-print-color-adjust: exact;
    print-color-adjust: exact;
  }
}`;
    document.head.appendChild(styleEl);
    return () => {
      styleEl.remove();
    };
  }, [section, paperSize, resolvedPrintPage]);

  const resolvedKeySubjects = useMemo(
    () => normalizeKeySubjects(settingsDraft.keySubjects),
    [settingsDraft.keySubjects]
  );

  const activeKeySubjects = useMemo(
    () => resolvedKeySubjects.filter((item) => item.enabled),
    [resolvedKeySubjects]
  );

  const allSubjectOptions = useMemo(() => {
    const ordered: string[] = [];
    const seen = new Set<string>();
    for (const label of STS_KEY_SUBJECT_NAMES) {
      const low = label.trim().toLowerCase();
      if (!seen.has(low)) {
        seen.add(low);
        ordered.push(label);
      }
    }
    for (const subj of subjects) {
      const trimmed = subj.trim();
      const low = trimmed.toLowerCase();
      if (trimmed && !seen.has(low)) {
        seen.add(low);
        ordered.push(trimmed);
      }
    }
    return ordered;
  }, [subjects]);

  function findScoreRecordForKey(
    studentId: string,
    keyItem: StsKeySubjectConfig
  ): StsScoreRecord | undefined {
    const candidates = getCandidateSubjectsForKey(keyItem, allSubjectOptions);
    for (const cand of candidates) {
      const id = `${effectiveClassId}__${selectedAcademicYear}__${selectedSemester}__${cand}__${studentId}`;
      const found = stsScores.find((r) => r.id === id);
      if (found) return found;
    }
    return undefined;
  }

  function countFilledForKey(keyItem: StsKeySubjectConfig): number {
    let filled = 0;
    for (const stu of classStudents) {
      const found = findScoreRecordForKey(stu.id, keyItem);
      if (
        found &&
        (found.score !== null ||
          found.tp1 !== null ||
          found.tp2 !== null ||
          found.tp3 !== null)
      ) {
        filled += 1;
      }
    }
    return filled;
  }

  // Subject completeness overview for selected class + semester (11 key subjects + extra custom subjects)
  const subjectProgressList = useMemo(() => {
    return allSubjectOptions.map((subj) => {
      let filled = 0;
      for (const stu of classStudents) {
        const id = `${effectiveClassId}__${selectedAcademicYear}__${selectedSemester}__${subj}__${stu.id}`;
        const found = stsScores.find((r) => r.id === id);
        if (found && found.score !== null) filled += 1;
      }
      return {
        subject: subj,
        filled,
        total: classStudents.length,
      };
    });
  }, [allSubjectOptions, classStudents, stsScores, effectiveClassId, selectedAcademicYear, selectedSemester]);

  // Score KPI metrics
  const scoreMetrics = useMemo(() => {
    const rows = classStudents.map((s) => scoreDrafts[s.id]).filter(Boolean);
    const filledSts = rows.filter((r) => r.score !== null);
    const avgSts =
      filledSts.length > 0
        ? filledSts.reduce((acc, r) => acc + (r.score ?? 0), 0) / filledSts.length
        : null;
    const tpValues = rows.flatMap((r) =>
      [r.tp1, r.tp2, r.tp3].filter((v): v is number => typeof v === 'number')
    );
    const avgTp =
      tpValues.length > 0
        ? tpValues.reduce((acc, v) => acc + v, 0) / tpValues.length
        : null;
    return {
      totalStudents: classStudents.length,
      filledCount: filledSts.length,
      avgSts,
      avgTp,
    };
  }, [classStudents, scoreDrafts]);

  // Attendance KPI metrics
  const attendanceMetrics = useMemo(() => {
    const rows = classStudents.map((s) => attendanceDrafts[s.id]).filter(Boolean);
    return {
      totalSakit: rows.reduce((acc, r) => acc + r.sakit, 0),
      totalIzin: rows.reduce((acc, r) => acc + r.izin, 0),
      totalAlpha: rows.reduce((acc, r) => acc + r.alpha, 0),
      notesFilled: rows.filter((r) => r.homeroomNote.trim().length > 0).length,
    };
  }, [classStudents, attendanceDrafts]);

  const hasUnsavedScoreChanges = useMemo(() => {
    return classStudents.some((stu) => {
      const id = `${effectiveClassId}__${selectedAcademicYear}__${selectedSemester}__${selectedSubject}__${stu.id}`;
      const saved = stsScores.find((r) => r.id === id);
      const draft = scoreDrafts[stu.id];
      if (!draft) return false;
      return (
        (draft.tp1 ?? null) !== (saved?.tp1 ?? null) ||
        (draft.tp2 ?? null) !== (saved?.tp2 ?? null) ||
        (draft.tp3 ?? null) !== (saved?.tp3 ?? null) ||
        (draft.kkm > 0 ? draft.kkm : 75) !== (saved?.kkm ?? 75) ||
        (draft.score ?? null) !== (saved?.score ?? null) ||
        (draft.competencyNote ?? '') !== (saved?.competencyNote ?? '')
      );
    });
  }, [
    classStudents,
    effectiveClassId,
    selectedAcademicYear,
    selectedSemester,
    selectedSubject,
    stsScores,
    scoreDrafts,
  ]);

  function updateScoreField(
    studentId: string,
    field: 'tp1' | 'tp2' | 'tp3' | 'kkm' | 'score' | 'competencyNote',
    raw: string
  ) {
    setScoreDrafts((prev) => {
      const current = prev[studentId];
      if (!current) return prev;
      if (field === 'competencyNote') {
        return { ...prev, [studentId]: { ...current, competencyNote: raw } };
      }
      if (field === 'kkm') {
        if (raw.trim() === '') {
          return { ...prev, [studentId]: { ...current, kkm: 0 } };
        }
        const num = Number(raw);
        const val = Number.isNaN(num) ? current.kkm : Math.max(0, Math.min(100, Math.round(num)));
        return { ...prev, [studentId]: { ...current, kkm: val } };
      }
      if (raw.trim() === '') {
        return { ...prev, [studentId]: { ...current, [field]: null } };
      }
      const num = Number(raw);
      const val = Number.isNaN(num) ? null : Math.max(0, Math.min(100, Math.round(num)));
      return { ...prev, [studentId]: { ...current, [field]: val } };
    });
    setScoreNotice('');
  }

  function parseImportedScoreCell(raw: unknown): number | null | undefined {
    if (raw === null || raw === undefined) return undefined;
    const text = String(raw).trim();
    if (!text || text === '-' || text === '—') return undefined;
    const normalized = text.replace(',', '.');
    const num = Number(normalized);
    if (Number.isNaN(num)) return undefined;
    return Math.max(0, Math.min(100, Math.round(num)));
  }

  async function handleImportExcel(e: React.ChangeEvent<HTMLInputElement>) {
    const file = e.target.files?.[0];
    e.target.value = '';
    if (!file) return;

    const ext = file.name.split('.').pop()?.toLowerCase() || '';
    if (ext !== 'xlsx') {
      setScoreNoticeTone('warning');
      setScoreNotice('Format file harus berupa Excel (.xlsx).');
      return;
    }

    if (file.size > 5 * 1024 * 1024) {
      setScoreNoticeTone('warning');
      setScoreNotice('Ukuran file maksimal 5 MB.');
      return;
    }

    try {
      const buffer = await file.arrayBuffer();
      const workbook = XLSX.read(buffer, { type: 'array' });
      const firstSheetName = workbook.SheetNames[0];
      if (!firstSheetName) {
        setScoreNoticeTone('warning');
        setScoreNotice('File Excel tidak memiliki lembar kerja (sheet).');
        return;
      }

      const sheet = workbook.Sheets[firstSheetName];
      const rows = XLSX.utils.sheet_to_json<unknown[]>(sheet, {
        header: 1,
        defval: '',
      });

      const normalizeHeader = (val: unknown) =>
        String(val ?? '')
          .trim()
          .toLowerCase()
          .replace(/\s+/g, ' ');

      let headerRowIndex = -1;
      let colNis = -1;
      let colName = -1;
      let colTp1 = -1;
      let colTp2 = -1;
      let colTp3 = -1;
      let colKkm = -1;
      let colSts = -1;
      let colNote = -1;

      const scanLimit = Math.min(rows.length, 15);
      for (let i = 0; i < scanLimit; i++) {
        const row = rows[i];
        if (!Array.isArray(row)) continue;
        const headers = row.map(normalizeHeader);

        const nisIdx = headers.findIndex(
          (h) => h === 'nis' || h === 'nis / nisn' || h === 'nis/nisn' || h === 'nisn'
        );
        const nameIdx = headers.findIndex(
          (h) =>
            h === 'nama' ||
            h === 'nama siswa' ||
            h === 'nama peserta didik' ||
            h === 'nama lengkap'
        );
        const tp1Idx = headers.findIndex((h) => h === 'tp1' || h === 'tp 1' || h === 'nilai tp1');
        const tp2Idx = headers.findIndex((h) => h === 'tp2' || h === 'tp 2' || h === 'nilai tp2');
        const tp3Idx = headers.findIndex((h) => h === 'tp3' || h === 'tp 3' || h === 'nilai tp3');
        const kkmIdx = headers.findIndex((h) => h === 'kkm' || h === 'nilai kkm');
        const stsIdx = headers.findIndex((h) => h === 'sts' || h === 'nilai sts');
        const noteIdx = headers.findIndex(
          (h) => h.includes('deskripsi') || h.includes('catatan') || h.includes('kompetensi')
        );

        if (
          (nisIdx !== -1 || nameIdx !== -1) &&
          (tp1Idx !== -1 ||
            tp2Idx !== -1 ||
            tp3Idx !== -1 ||
            kkmIdx !== -1 ||
            stsIdx !== -1 ||
            noteIdx !== -1)
        ) {
          headerRowIndex = i;
          colNis = nisIdx;
          colName = nameIdx;
          colTp1 = tp1Idx;
          colTp2 = tp2Idx;
          colTp3 = tp3Idx;
          colKkm = kkmIdx;
          colSts = stsIdx;
          colNote = noteIdx;
          break;
        }
      }

      if (headerRowIndex === -1) {
        setScoreNoticeTone('warning');
        setScoreNotice(
          'Header kolom tidak dikenali. Pastikan file Excel memiliki kolom NIS / NISN atau Nama Siswa beserta TP1, TP2, TP3, KKM, STS, atau Deskripsi Capaian Kompetensi.'
        );
        return;
      }

      const byNis = new Map<string, Student>();
      const byName = new Map<string, Student>();
      for (const stu of classStudents) {
        byNis.set(stu.nis.trim().toLowerCase(), stu);
        byName.set(stu.name.trim().toLowerCase(), stu);
      }

      let matchedCount = 0;
      let unmatchedCount = 0;
      const updates: Record<
        string,
        {
          tp1?: number | null;
          tp2?: number | null;
          tp3?: number | null;
          kkm?: number;
          score?: number | null;
          competencyNote?: string;
        }
      > = {};

      for (let i = headerRowIndex + 1; i < rows.length; i++) {
        const row = rows[i];
        if (!Array.isArray(row)) continue;

        const nisVal = colNis !== -1 ? String(row[colNis] ?? '').trim().toLowerCase() : '';
        const nameVal = colName !== -1 ? String(row[colName] ?? '').trim().toLowerCase() : '';
        if (!nisVal && !nameVal) continue;

        const matchedStudent = (nisVal ? byNis.get(nisVal) : undefined) || (nameVal ? byName.get(nameVal) : undefined);
        if (!matchedStudent) {
          unmatchedCount += 1;
          continue;
        }

        const nextTp1 = colTp1 !== -1 ? parseImportedScoreCell(row[colTp1]) : undefined;
        const nextTp2 = colTp2 !== -1 ? parseImportedScoreCell(row[colTp2]) : undefined;
        const nextTp3 = colTp3 !== -1 ? parseImportedScoreCell(row[colTp3]) : undefined;
        const nextKkm = colKkm !== -1 ? parseImportedScoreCell(row[colKkm]) : undefined;
        const nextSts = colSts !== -1 ? parseImportedScoreCell(row[colSts]) : undefined;
        const nextNoteRaw = colNote !== -1 ? String(row[colNote] ?? '').trim() : '';
        const nextNote = nextNoteRaw !== '' && nextNoteRaw !== '-' && nextNoteRaw !== '—' ? nextNoteRaw : undefined;

        if (
          nextTp1 !== undefined ||
          nextTp2 !== undefined ||
          nextTp3 !== undefined ||
          (nextKkm !== undefined && nextKkm !== null) ||
          nextSts !== undefined ||
          nextNote !== undefined
        ) {
          updates[matchedStudent.id] = {
            tp1: nextTp1,
            tp2: nextTp2,
            tp3: nextTp3,
            kkm: nextKkm !== undefined && nextKkm !== null ? nextKkm : undefined,
            score: nextSts,
            competencyNote: nextNote,
          };
          matchedCount += 1;
        }
      }

      if (matchedCount === 0) {
        setScoreNoticeTone('warning');
        setScoreNotice(
          `Tidak ada nilai siswa kelas ${currentClass?.name || ''} yang cocok dari file "${file.name}".`
        );
        return;
      }

      setScoreDrafts((prev) => {
        const next = { ...prev };
        for (const [studentId, patch] of Object.entries(updates)) {
          const current = next[studentId];
          if (!current) continue;
          next[studentId] = {
            ...current,
            tp1: patch.tp1 !== undefined ? patch.tp1 : current.tp1,
            tp2: patch.tp2 !== undefined ? patch.tp2 : current.tp2,
            tp3: patch.tp3 !== undefined ? patch.tp3 : current.tp3,
            kkm: patch.kkm !== undefined ? patch.kkm : current.kkm,
            score: patch.score !== undefined ? patch.score : current.score,
            competencyNote:
              patch.competencyNote !== undefined ? patch.competencyNote : current.competencyNote,
          };
        }
        return next;
      });

      setScoreNoticeTone('success');
      setScoreNotice(
        `Berhasil mengimpor nilai Excel (.xlsx) untuk ${matchedCount} siswa${
          unmatchedCount > 0 ? ` (${unmatchedCount} baris dilewati)` : ''
        }. Klik "Simpan Data Nilai STS*" untuk menyimpan.`
      );
    } catch {
      setScoreNoticeTone('warning');
      setScoreNotice('Gagal membaca file Excel. Pastikan file tidak rusak dan berformat .xlsx.');
    }
  }

  async function handleSaveScores() {
    setScoreSaving(true);
    setScoreNotice('');
    try {
      const records = Object.values(scoreDrafts).map((rec) => ({
        ...rec,
        kkm: rec.kkm > 0 ? rec.kkm : 75,
        competencyNote: rec.competencyNote.trim(),
      }));
      await api.saveStsScoresBulk(records);
      await onRefresh();
      setScoreNoticeTone('success');
      setScoreNotice(`Data Nilai STS (${selectedSubject}) berhasil disimpan.`);
    } catch (err) {
      setScoreNoticeTone('warning');
      setScoreNotice(err instanceof Error ? err.message : 'Gagal menyimpan data Nilai STS.');
    } finally {
      setScoreSaving(false);
    }
  }

  function handleExportScoresXlsx() {
    const headers = [
      'No',
      'NIS / NISN',
      'Nama Siswa',
      'L/P',
      'Mata Pelajaran',
      'TP1',
      'TP2',
      'TP3',
      'KKM',
      'STS',
      'Deskripsi Capaian Kompetensi',
    ];
    const rows = filteredStudents.map((stu, idx) => {
      const rec = scoreDrafts[stu.id];
      return [
        idx + 1,
        stu.nis,
        stu.name,
        stu.gender,
        selectedSubject,
        rec?.tp1 !== null && rec?.tp1 !== undefined ? rec.tp1 : '',
        rec?.tp2 !== null && rec?.tp2 !== undefined ? rec.tp2 : '',
        rec?.tp3 !== null && rec?.tp3 !== undefined ? rec.tp3 : '',
        rec?.kkm && rec.kkm > 0 ? rec.kkm : 75,
        rec?.score !== null && rec?.score !== undefined ? rec.score : '',
        rec?.competencyNote ?? '',
      ];
    });
    const ws = XLSX.utils.aoa_to_sheet([headers, ...rows]);
    ws['!cols'] = [
      { wch: 6 },
      { wch: 16 },
      { wch: 28 },
      { wch: 6 },
      { wch: 26 },
      { wch: 8 },
      { wch: 8 },
      { wch: 8 },
      { wch: 8 },
      { wch: 8 },
      { wch: 42 },
    ];
    const wb = XLSX.utils.book_new();
    XLSX.utils.book_append_sheet(wb, ws, 'Nilai STS');
    const fname = `Nilai_STS_${currentClass?.name || 'Kelas'}_${selectedSubject}.xlsx`.replace(/\s+/g, '_');
    XLSX.writeFile(wb, fname);
  }

  async function handleConfirmDeleteScores() {
    setDeletingScores(true);
    setScoreNotice('');
    try {
      const res = await api.deleteStsScoresBulk({
        scope: deleteScope,
        classId: selectedClassId,
        academicYear: selectedAcademicYear,
        semester: selectedSemester,
        subject: selectedSubject,
      });
      await onRefresh();
      setShowDeleteModal(false);
      const scopeText =
        deleteScope === 'all'
          ? 'seluruh kelas'
          : deleteScope === 'class'
          ? `semua mata pelajaran kelas ${currentClass?.name || ''}`
          : `mata pelajaran ${selectedSubject} (${currentClass?.name || ''})`;
      setScoreNoticeTone('success');
      setScoreNotice(
        res.deletedCount > 0
          ? `Berhasil menghapus ${res.deletedCount} data nilai STS (${scopeText}). Data dipindahkan ke Sampah & dapat dipulihkan.`
          : `Data nilai STS untuk ${scopeText} berhasil dikosongkan.`
      );
    } catch (err) {
      setScoreNoticeTone('warning');
      setScoreNotice(err instanceof Error ? err.message : 'Gagal menghapus data nilai STS.');
    } finally {
      setDeletingScores(false);
    }
  }

  function updateAttendanceField(
    studentId: string,
    field: 'sakit' | 'izin' | 'alpha' | 'homeroomNote',
    raw: string
  ) {
    setAttendanceDrafts((prev) => {
      const cur = prev[studentId];
      if (!cur) return prev;
      if (field === 'homeroomNote') {
        return { ...prev, [studentId]: { ...cur, homeroomNote: raw } };
      }
      const num = Math.max(0, Math.round(Number(raw) || 0));
      return { ...prev, [studentId]: { ...cur, [field]: num } };
    });
    setAttendanceDirty(true);
    setAttendanceNotice('');
  }

  function handleSyncFromDailyAbsences() {
    setAttendanceDrafts((prev) => {
      const next = { ...prev };
      for (const stu of classStudents) {
        const daily = dailyAbsenceSummaryMap[stu.id] || { sakit: 0, izin: 0, alpha: 0 };
        if (next[stu.id]) {
          next[stu.id] = {
            ...next[stu.id],
            sakit: daily.sakit,
            izin: daily.izin,
            alpha: daily.alpha,
          };
        }
      }
      return next;
    });
    setAttendanceDirty(true);
    setAttendanceNotice(
      `Rekap ketidakhadiran berhasil disinkronkan dari menu Absensi (${selectedSemester}). Klik "Simpan Ketidakhadiran" untuk menyimpan.`
    );
  }

  async function handleSaveAttendance() {
    setAttendanceSaving(true);
    setAttendanceNotice('');
    try {
      const records = Object.values(attendanceDrafts);
      await api.saveStsAttendanceBulk(records);
      await onRefresh();
      setAttendanceDirty(false);
      setAttendanceNotice('Data ketidakhadiran & catatan wali kelas untuk Rapor STS berhasil disimpan.');
    } finally {
      setAttendanceSaving(false);
    }
  }

  const resolvedKop = useMemo(
    () => resolveKopLines(settingsDraft.kopLines),
    [settingsDraft.kopLines]
  );

  function updateKopLine(key: keyof StsKopLines, patch: Partial<KopLineConfig>) {
    setSettingsDraft((prev) => {
      const currentKop = resolveKopLines(prev.kopLines);
      const nextKop: StsKopLines = {
        ...currentKop,
        [key]: {
          ...currentKop[key],
          ...patch,
        },
      };
      return {
        ...prev,
        schoolName: key === 'line3' && patch.text !== undefined ? patch.text : prev.schoolName,
        schoolAddress: key === 'line5' && patch.text !== undefined ? patch.text : prev.schoolAddress,
        kopLines: nextKop,
      };
    });
    setSettingsNotice('');
    setSettingsError('');
  }

  function handleResetKopDefaults() {
    const defaults = createDefaultKopLines();
    setSettingsDraft((prev) => ({
      ...prev,
      schoolName: defaults.line3.text,
      schoolAddress: defaults.line5.text,
      kopLines: defaults,
    }));
    setSettingsNotice('');
    setSettingsError('');
  }

  function handleLogoUpload(
    side: 'logoLeft' | 'logoRight',
    e: React.ChangeEvent<HTMLInputElement>
  ) {
    const file = e.target.files?.[0];
    e.target.value = '';
    if (!file) return;

    const allowedTypes = ['image/png', 'image/jpeg', 'image/webp', 'image/gif'];
    if (!allowedTypes.includes(file.type)) {
      setSettingsError('Logo harus berupa gambar PNG, JPG, WEBP, atau GIF.');
      return;
    }
    if (file.size > 3 * 1024 * 1024) {
      setSettingsError('Ukuran file gambar logo maksimal 3 MB.');
      return;
    }

    setSettingsError('');
    setSettingsNotice('');

    const reader = new FileReader();
    reader.onload = () => {
      const result = typeof reader.result === 'string' ? reader.result : '';
      if (!result) return;
      const img = new Image();
      img.onload = () => {
        const maxDim = 260;
        let width = img.naturalWidth || 160;
        let height = img.naturalHeight || 160;
        if (width > maxDim || height > maxDim) {
          const ratio = Math.min(maxDim / width, maxDim / height);
          width = Math.max(1, Math.round(width * ratio));
          height = Math.max(1, Math.round(height * ratio));
        }
        const canvas = document.createElement('canvas');
        canvas.width = width;
        canvas.height = height;
        const ctx = canvas.getContext('2d');
        if (ctx) {
          ctx.clearRect(0, 0, width, height);
          ctx.drawImage(img, 0, 0, width, height);
          const pngDataUrl = canvas.toDataURL('image/png');
          setSettingsDraft((prev) => ({ ...prev, [side]: pngDataUrl }));
        } else {
          setSettingsDraft((prev) => ({ ...prev, [side]: result }));
        }
      };
      img.onerror = () => {
        setSettingsError('Gagal memuat gambar logo. Coba pilih file gambar lain.');
      };
      img.src = result;
    };
    reader.readAsDataURL(file);
  }

  function updateKeySubjectItem(
    index: number,
    patch: Partial<StsKeySubjectConfig>
  ) {
    setSettingsDraft((prev) => {
      const currentList = normalizeKeySubjects(prev.keySubjects);
      const nextList = currentList.map((item, idx) =>
        idx === index ? { ...item, ...patch, order: idx + 1 } : item
      );
      return { ...prev, keySubjects: nextList };
    });
    setKeySubjectsNotice('');
    setKeySubjectsError('');
  }

  function handleResetKeySubjects() {
    setSettingsDraft((prev) => ({
      ...prev,
      keySubjects: createDefaultKeySubjects(),
    }));
    setKeySubjectsNotice('Susunan 11 Mata Pelajaran Kunci dikembalikan ke setingan default. Klik "Simpan Mapel Kunci" untuk menyimpan.');
    setKeySubjectsError('');
  }

  function updatePrintPageField(field: keyof StsPrintPageSettings, rawVal: string) {
    const parsed = Number(rawVal);
    setSettingsDraft((prev) => {
      const current = normalizePrintPageSettings(prev.printPage);
      const next = normalizePrintPageSettings({
        ...current,
        [field]: Number.isFinite(parsed) ? parsed : current[field],
      });
      return {
        ...prev,
        printPage: next,
      };
    });
    setPageSetupNotice('');
    setPageSetupError('');
  }

  function handleResetPrintPage() {
    setSettingsDraft((prev) => ({
      ...prev,
      printPage: createDefaultPrintPageSettings(),
    }));
    setPageSetupNotice(
      'Pengaturan halaman cetak dikembalikan ke default. Klik "Simpan Seting Halaman" untuk menyimpan permanen.'
    );
    setPageSetupError('');
  }

  async function handleSavePrintPage() {
    setPageSetupSaving(true);
    setPageSetupNotice('');
    setPageSetupError('');
    try {
      const payload: StsReportSettings = {
        ...settingsDraft,
        schoolName: resolvedKop.line3.text || settingsDraft.schoolName,
        schoolAddress: resolvedKop.line5.text || settingsDraft.schoolAddress,
        kopLines: resolvedKop,
        keySubjects: resolvedKeySubjects,
        printPage: resolvedPrintPage,
      };
      await api.saveStsSettings(payload);
      await onRefresh();
      setPageSetupNotice('Pengaturan halaman cetak (margin, jarak kop, ukuran font, dan tanda tangan) berhasil disimpan.');
    } catch (err) {
      setPageSetupError(
        err instanceof Error ? err.message : 'Gagal menyimpan pengaturan halaman cetak.'
      );
    } finally {
      setPageSetupSaving(false);
    }
  }

  async function handleSaveKeySubjects() {
    setKeySubjectsSaving(true);
    setKeySubjectsNotice('');
    setKeySubjectsError('');
    try {
      const payload: StsReportSettings = {
        ...settingsDraft,
        schoolName: resolvedKop.line3.text || settingsDraft.schoolName,
        schoolAddress: resolvedKop.line5.text || settingsDraft.schoolAddress,
        kopLines: resolvedKop,
        keySubjects: resolvedKeySubjects,
        printPage: resolvedPrintPage,
      };
      await api.saveStsSettings(payload);
      await onRefresh();
      setKeySubjectsNotice('Tabel kolom Mata Pelajaran Kunci Rapor STS berhasil disimpan.');
    } catch (err) {
      setKeySubjectsError(
        err instanceof Error ? err.message : 'Gagal menyimpan tabel mata pelajaran kunci.'
      );
    } finally {
      setKeySubjectsSaving(false);
    }
  }

  async function handleSaveSettings(e: React.FormEvent) {
    e.preventDefault();
    setSettingsSaving(true);
    setSettingsNotice('');
    setSettingsError('');
    try {
      const payload: StsReportSettings = {
        ...settingsDraft,
        schoolName: resolvedKop.line3.text || settingsDraft.schoolName,
        schoolAddress: resolvedKop.line5.text || settingsDraft.schoolAddress,
        kopLines: resolvedKop,
        keySubjects: resolvedKeySubjects,
        printPage: resolvedPrintPage,
      };
      await api.saveStsSettings(payload);
      await onRefresh();
      setSettingsNotice('Pengaturan kop, logo, tanggal, dan tanda tangan rapor berhasil disimpan.');
    } catch (err) {
      setSettingsError(
        err instanceof Error ? err.message : 'Gagal menyimpan pengaturan kop rapor.'
      );
    } finally {
      setSettingsSaving(false);
    }
  }

  // Printable students list
  const effectivePrintMode = role === 'siswa' ? 'single' : printMode;
  const studentsToPrint = useMemo(() => {
    if (effectivePrintMode === 'all') return classStudents;
    const one = classStudents.find((s) => s.id === effectiveStudentId);
    return one ? [one] : [];
  }, [effectivePrintMode, classStudents, effectiveStudentId]);

  const resolvedHomeroomTeacher = useMemo(() => {
    const matched = homeroomTeachers.find(
      (t) => t.classId === effectiveClassId && t.status === 'Aktif'
    );
    return {
      name: matched?.name || currentClass?.homeroomTeacher || 'Wali Kelas',
      nip: matched?.nip || '—',
    };
  }, [homeroomTeachers, effectiveClassId, currentClass]);

  const [downloadingWord, setDownloadingWord] = useState(false);

  function buildExportParams() {
    const reports = studentsToPrint.map((stu) => {
      const subjectRows = activeKeySubjects.map((keyItem) => {
        const found = findScoreRecordForKey(stu.id, keyItem);
        return {
          subject: keyItem.label,
          tp1: found?.tp1 ?? null,
          tp2: found?.tp2 ?? null,
          tp3: found?.tp3 ?? null,
          kkm: found?.kkm ?? 75,
          score: found?.score ?? null,
          competencyNote: found?.competencyNote ?? '',
        };
      });

      const attId = `${effectiveClassId}__${selectedAcademicYear}__${selectedSemester}__${stu.id}`;
      const attRec = stsAttendance.find((a) => a.id === attId);
      const daily = dailyAbsenceSummaryMap[stu.id] || { sakit: 0, izin: 0, alpha: 0 };
      return {
        student: stu,
        subjectRows,
        sakitCount: attRec ? attRec.sakit : daily.sakit,
        izinCount: attRec ? attRec.izin : daily.izin,
        alphaCount: attRec ? attRec.alpha : daily.alpha,
        homeroomNote:
          attRec?.homeroomNote ||
          'Terus semangat belajar, jaga kedisiplinan, dan tingkatkan keaktifan dalam setiap pembelajaran.',
      };
    });

    return {
      paperSize,
      className: currentClass?.name || '—',
      gradeLevel: currentClass?.gradeLevel || '—',
      academicYear: selectedAcademicYear,
      semester: selectedSemester,
      homeroomTeacherName: resolvedHomeroomTeacher.name,
      homeroomTeacherNip: resolvedHomeroomTeacher.nip,
      settings: settingsDraft,
      kopLines: resolvedKop,
      formattedReportDate: formatIndoDate(settingsDraft.reportDate),
      reports,
    };
  }

  function handleDownloadPdf() {
    if (studentsToPrint.length === 0) return;
    generateRaportStsPdf(buildExportParams());
  }

  async function handleDownloadWord() {
    if (studentsToPrint.length === 0 || downloadingWord) return;
    setDownloadingWord(true);
    try {
      await generateRaportStsWord(buildExportParams());
    } finally {
      setDownloadingWord(false);
    }
  }

  const sectionMeta: Record<RaportStsSection, { title: string; description: string }> = {
    nilai: {
      title: 'Raport-STS — Input Data Nilai STS',
      description:
        'Pengisian nilai Tujuan Pembelajaran (TP1, TP2, TP3) dan Sumatif Tengah Semester (STS) per mata pelajaran.',
    },
    ketidakhadiran: {
      title: 'Raport-STS — Input Ketidakhadiran',
      description:
        'Rekapitulasi jumlah hari Sakit, Izin, dan Tanpa Keterangan (Alpha) beserta catatan wali kelas yang tampil pada Rapor STS.',
    },
    cetak: {
      title: 'Raport-STS — Cetak Rapor STS',
      description:
        role === 'siswa'
          ? 'Pratinjau resmi Laporan Hasil Belajar Tengah Semester peserta didik siap cetak atau simpan PDF / Word.'
          : 'Pratinjau resmi Laporan Hasil Belajar Tengah Semester per siswa atau satu kelas lengkap siap cetak / simpan PDF / Word.',
    },
  };

  return (
    <div className="space-y-2.5">
      {/* Top Header (Tersembunyi saat print): Hero berwarna khusus Cetak Rapor STS */}
      {section === 'cetak' ? (
        <div className="print:hidden relative overflow-hidden rounded-xl shadow-lg shadow-violet-500/15 border border-violet-300/40 cbt-fade-up">
          <div className="relative bg-gradient-to-br from-violet-600 via-indigo-600 to-fuchsia-600 cbt-animated-gradient px-3 py-1.5 sm:px-4 sm:py-3 text-white">
            {/* Subtle decorative floating orbs */}
            <div className="pointer-events-none absolute -top-16 -right-12 w-60 h-60 rounded-full bg-fuchsia-400/25 blur-3xl cbt-float-orb" />
            <div className="pointer-events-none absolute -bottom-20 -left-12 w-56 h-56 rounded-full bg-cyan-300/20 blur-3xl cbt-float-orb-reverse" />
            <div className="pointer-events-none absolute inset-0 bg-[radial-gradient(circle_at_top_right,rgba(255,255,255,0.16),transparent_55%)]" />

            <div className="relative z-10 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-2.5">
              <div className="flex items-start gap-2 min-w-0">
                <div className="w-9 h-9 sm:w-10 sm:h-10 rounded-xl bg-white/18 backdrop-blur-md border border-white/30 flex items-center justify-center shrink-0 shadow-inner">
                  <Printer className="w-4 h-4 text-white" />
                </div>
                <div className="min-w-0">
                  <h2 className="text-base sm:text-lg font-extrabold tracking-tight text-white drop-shadow-xs">
                    {sectionMeta[section].title}
                  </h2>
                  <p className="text-xs sm:text-sm text-violet-100/95 mt-1 max-w-2xl leading-relaxed">
                    {sectionMeta[section].description}
                  </p>
                  <p className="text-[11px] sm:text-xs font-medium text-white/85 mt-1">
                    Kelas {currentClass?.name || '—'} · TA {selectedAcademicYear} · {selectedSemester} · Kertas {paperSize} ({paperSize === 'F4' ? '215×330 mm' : '210×297 mm'})
                  </p>
                </div>
              </div>

              <div className="flex flex-wrap items-center gap-2.5 shrink-0">
                <button
                  type="button"
                  onClick={handleDownloadPdf}
                  disabled={studentsToPrint.length === 0}
                  className="inline-flex items-center gap-2 px-3 py-1.5 text-xs font-bold text-indigo-900 bg-white hover:bg-indigo-50 disabled:opacity-50 rounded-xl shadow-md transition-all cursor-pointer whitespace-nowrap"
                >
                  <Download className="w-4 h-4 text-indigo-600" />
                  Unduh PDF
                </button>
                <button
                  type="button"
                  onClick={() => window.print()}
                  disabled={studentsToPrint.length === 0}
                  className="relative overflow-hidden nav-cta-shimmer inline-flex items-center gap-2 px-3 py-1.5 text-xs font-bold text-white bg-gradient-to-r from-emerald-500 via-teal-500 to-cyan-500 hover:from-emerald-400 hover:to-cyan-400 disabled:opacity-50 rounded-xl shadow-md shadow-emerald-900/25 border border-white/25 transition-all cursor-pointer whitespace-nowrap"
                >
                  <Printer className="w-4 h-4" />
                  Cetak ({studentsToPrint.length} Lembar)
                </button>
              </div>
            </div>

            {/* Embedded Glass Filter Bar */}
            <div className="relative z-10 mt-1 pt-2.5 border-t border-white/20 flex flex-wrap items-end justify-between gap-2">
              <div className="flex flex-wrap items-end gap-2">
                <div className="flex flex-col gap-1">
                  <label
                    htmlFor="raport-sts-grade-level"
                    className="text-[11px] font-semibold text-white/90 inline-flex items-center gap-1.5"
                  >
                    <span>1. Pilih Kelas Tingkat</span>
                    {lockClassSelection && (
                      <span className="inline-flex items-center gap-0.5 text-[10px] font-bold text-amber-950 bg-amber-300/95 px-1.5 py-0.5 rounded-md">
                        <Lock className="w-2.5 h-2.5" />
                        Terkunci
                      </span>
                    )}
                  </label>
                  <select
                    id="raport-sts-grade-level"
                    value={effectiveGradeLevel}
                    disabled={lockClassSelection}
                    onChange={(e) => {
                      const nextGrade = e.target.value;
                      setSelectedGradeLevel(nextGrade);
                      const nextList = classes.filter(
                        (c) => (c.gradeLevel?.trim() || 'Lainnya') === nextGrade
                      );
                      if (nextList.length > 0 && !nextList.some((c) => c.id === selectedClassId)) {
                        setSelectedClassId(nextList[0].id);
                      }
                    }}
                    aria-label="Pilih Kelas Tingkat Rapor STS"
                    className="px-2.5 py-1.5 text-xs font-bold border border-white/35 rounded-xl bg-white/95 text-slate-800 disabled:bg-white/70 disabled:text-slate-600 focus:outline-none focus:ring-2 focus:ring-amber-300 shadow-sm min-w-[165px]"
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
                    htmlFor="raport-sts-class-choice"
                    className="text-[11px] font-semibold text-white/90 inline-flex items-center gap-1.5"
                  >
                    <span>2. Pilih Kelas</span>
                    {lockClassSelection && (
                      <span className="inline-flex items-center gap-0.5 text-[10px] font-bold text-amber-950 bg-amber-300/95 px-1.5 py-0.5 rounded-md">
                        <Lock className="w-2.5 h-2.5" />
                        Terkunci
                      </span>
                    )}
                  </label>
                  <select
                    id="raport-sts-class-choice"
                    value={effectiveClassId}
                    onChange={(e) => setSelectedClassId(e.target.value)}
                    disabled={lockClassSelection || classesByGrade.length === 0}
                    aria-label="Pilih Kelas Rapor STS"
                    className="px-2.5 py-1.5 text-xs font-bold border border-white/35 rounded-xl bg-white/95 text-slate-800 disabled:bg-white/70 disabled:text-slate-600 focus:outline-none focus:ring-2 focus:ring-amber-300 shadow-sm min-w-[150px]"
                  >
                    {classesByGrade.length === 0 && <option value="">Belum ada kelas</option>}
                    {classesByGrade.map((c) => (
                      <option key={c.id} value={c.id}>
                        {c.name}
                      </option>
                    ))}
                  </select>
                </div>
              </div>

              <div className="text-[11px] font-medium text-white/85">
                {effectivePrintMode === 'single' ? 'Mode satu siswa' : 'Mode satu kelas penuh'} · Format resmi siap cetak
              </div>
            </div>
          </div>
          {/* Bottom rainbow strip */}
          <div className="h-1 bg-gradient-to-r from-amber-400 via-rose-500 via-50% to-cyan-400" />
        </div>
      ) : section === 'nilai' ? (
        <div className="print:hidden relative overflow-hidden rounded-xl shadow-lg shadow-indigo-500/15 border border-indigo-300/40 cbt-fade-up">
          <div className="relative bg-gradient-to-br from-indigo-600 via-violet-600 to-cyan-600 cbt-animated-gradient px-3 py-1.5 sm:px-4 sm:py-3 text-white">
            <div className="pointer-events-none absolute -top-16 -right-12 w-60 h-60 rounded-full bg-cyan-300/25 blur-3xl cbt-float-orb" />
            <div className="pointer-events-none absolute -bottom-20 -left-12 w-56 h-56 rounded-full bg-fuchsia-400/25 blur-3xl cbt-float-orb-reverse" />
            <div className="pointer-events-none absolute inset-0 bg-[radial-gradient(circle_at_top_right,rgba(255,255,255,0.18),transparent_55%)]" />

            <div className="relative z-10 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-2.5">
              <div className="flex items-start gap-2 min-w-0">
                <div className="w-9 h-9 sm:w-10 sm:h-10 rounded-xl bg-white/18 backdrop-blur-md border border-white/30 flex items-center justify-center shrink-0 shadow-inner">
                  <ClipboardCheck className="w-4 h-4 text-white" />
                </div>
                <div className="min-w-0">
                  <h2 className="text-base sm:text-lg font-extrabold tracking-tight text-white drop-shadow-xs">
                    {sectionMeta[section].title}
                  </h2>
                  <p className="text-xs sm:text-sm text-indigo-100/95 mt-1 max-w-2xl leading-relaxed">
                    {sectionMeta[section].description}
                  </p>
                  <p className="text-[11px] sm:text-xs font-medium text-white/85 mt-1">
                    Kelas {currentClass?.name || '—'} · Mapel {selectedSubject || '—'} · TA {selectedAcademicYear} · {selectedSemester}
                  </p>
                </div>
              </div>

              <div className="flex flex-wrap items-center gap-2.5 shrink-0">
                <button
                  type="button"
                  onClick={handleExportScoresXlsx}
                  className="inline-flex items-center gap-2 px-3 py-1.5 text-xs font-bold text-indigo-900 bg-white hover:bg-indigo-50 rounded-xl shadow-md transition-all cursor-pointer whitespace-nowrap"
                >
                  <Download className="w-4 h-4 text-indigo-600" />
                  Unduh Excel
                </button>
                {role === 'guru' && (
                  <button
                    type="button"
                    onClick={handleSaveScores}
                    disabled={scoreSaving}
                    className="relative overflow-hidden nav-cta-shimmer inline-flex items-center gap-2 px-3 py-1.5 text-xs font-bold text-white bg-gradient-to-r from-amber-500 via-orange-500 to-rose-500 hover:from-amber-400 hover:to-rose-400 disabled:opacity-50 rounded-xl shadow-md shadow-orange-900/25 border border-white/25 transition-all cursor-pointer whitespace-nowrap"
                  >
                    <Save className="w-4 h-4" />
                    {scoreSaving
                      ? 'Menyimpan...'
                      : hasUnsavedScoreChanges
                      ? 'Simpan Nilai*'
                      : 'Simpan Nilai'}
                  </button>
                )}
              </div>
            </div>

            {/* Embedded Glass Filter Bar */}
            <div className="relative z-10 mt-1 pt-2.5 border-t border-white/20 flex flex-wrap items-end justify-between gap-2">
              <div className="flex flex-wrap items-end gap-2">
                <div className="flex flex-col gap-1">
                  <label
                    htmlFor="raport-sts-grade-level"
                    className="text-[11px] font-semibold text-white/90 inline-flex items-center gap-1.5"
                  >
                    <span>1. Pilih Kelas Tingkat</span>
                    {lockClassSelection && (
                      <span className="inline-flex items-center gap-0.5 text-[10px] font-bold text-amber-950 bg-amber-300/95 px-1.5 py-0.5 rounded-md">
                        <Lock className="w-2.5 h-2.5" />
                        Terkunci
                      </span>
                    )}
                  </label>
                  <select
                    id="raport-sts-grade-level"
                    value={effectiveGradeLevel}
                    disabled={lockClassSelection}
                    onChange={(e) => {
                      const nextGrade = e.target.value;
                      setSelectedGradeLevel(nextGrade);
                      const nextList = classes.filter(
                        (c) => (c.gradeLevel?.trim() || 'Lainnya') === nextGrade
                      );
                      if (nextList.length > 0 && !nextList.some((c) => c.id === selectedClassId)) {
                        setSelectedClassId(nextList[0].id);
                      }
                    }}
                    aria-label="Pilih Kelas Tingkat Rapor STS"
                    className="px-2.5 py-1.5 text-xs font-bold border border-white/35 rounded-xl bg-white/95 text-slate-800 disabled:bg-white/70 disabled:text-slate-600 focus:outline-none focus:ring-2 focus:ring-amber-300 shadow-sm min-w-[165px]"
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
                    htmlFor="raport-sts-class-choice"
                    className="text-[11px] font-semibold text-white/90 inline-flex items-center gap-1.5"
                  >
                    <span>2. Pilih Kelas</span>
                    {lockClassSelection && (
                      <span className="inline-flex items-center gap-0.5 text-[10px] font-bold text-amber-950 bg-amber-300/95 px-1.5 py-0.5 rounded-md">
                        <Lock className="w-2.5 h-2.5" />
                        Terkunci
                      </span>
                    )}
                  </label>
                  <select
                    id="raport-sts-class-choice"
                    value={effectiveClassId}
                    onChange={(e) => setSelectedClassId(e.target.value)}
                    disabled={lockClassSelection || classesByGrade.length === 0}
                    aria-label="Pilih Kelas Rapor STS"
                    className="px-2.5 py-1.5 text-xs font-bold border border-white/35 rounded-xl bg-white/95 text-slate-800 disabled:bg-white/70 disabled:text-slate-600 focus:outline-none focus:ring-2 focus:ring-amber-300 shadow-sm min-w-[150px]"
                  >
                    {classesByGrade.length === 0 && <option value="">Belum ada kelas</option>}
                    {classesByGrade.map((c) => (
                      <option key={c.id} value={c.id}>
                        {c.name}
                      </option>
                    ))}
                  </select>
                </div>
              </div>

              <div className="text-[11px] font-medium text-white/85">
                {scoreMetrics.filledCount} dari {scoreMetrics.totalStudents} nilai STS terisi · Siap diolah &amp; dicetak
              </div>
            </div>
          </div>
          <div className="h-1 bg-gradient-to-r from-cyan-400 via-emerald-400 via-50% to-amber-400" />
        </div>
      ) : (
        <div className="print:hidden relative overflow-hidden rounded-xl shadow-lg shadow-orange-500/15 border border-amber-300/40 cbt-fade-up">
          <div className="relative bg-gradient-to-br from-amber-500 via-orange-500 to-rose-500 cbt-animated-gradient px-3 py-1.5 sm:px-4 sm:py-3 text-white">
            <div className="pointer-events-none absolute -top-16 -right-12 w-60 h-60 rounded-full bg-yellow-300/25 blur-3xl cbt-float-orb" />
            <div className="pointer-events-none absolute -bottom-20 -left-12 w-56 h-56 rounded-full bg-pink-400/25 blur-3xl cbt-float-orb-reverse" />
            <div className="pointer-events-none absolute inset-0 bg-[radial-gradient(circle_at_top_right,rgba(255,255,255,0.18),transparent_55%)]" />

            <div className="relative z-10 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-2.5">
              <div className="flex items-start gap-2 min-w-0">
                <div className="w-9 h-9 sm:w-10 sm:h-10 rounded-xl bg-white/20 backdrop-blur-md border border-white/30 flex items-center justify-center shrink-0 shadow-inner">
                  <CalendarCheck2 className="w-4 h-4 text-white" />
                </div>
                <div className="min-w-0">
                  <h2 className="text-base sm:text-lg font-extrabold tracking-tight text-white drop-shadow-xs">
                    {sectionMeta[section].title}
                  </h2>
                  <p className="text-xs sm:text-sm text-amber-50/95 mt-1 max-w-2xl leading-relaxed">
                    {sectionMeta[section].description}
                  </p>
                  <p className="text-[11px] sm:text-xs font-medium text-white/90 mt-1">
                    Kelas {currentClass?.name || '—'} · TA {selectedAcademicYear} · {selectedSemester} · {classStudents.length} siswa aktif
                  </p>
                </div>
              </div>

              {role === 'guru' && (
                <div className="flex flex-wrap items-center gap-2.5 shrink-0">
                  <button
                    type="button"
                    onClick={handleSyncFromDailyAbsences}
                    className="inline-flex items-center gap-2 px-3 py-1.5 text-xs font-bold text-sky-900 bg-white hover:bg-sky-50 rounded-xl shadow-md transition-all cursor-pointer whitespace-nowrap"
                  >
                    <RefreshCw className="w-4 h-4 text-sky-600" />
                    Sinkron Absensi
                  </button>
                  <button
                    type="button"
                    onClick={handleSaveAttendance}
                    disabled={attendanceSaving}
                    className="relative overflow-hidden nav-cta-shimmer inline-flex items-center gap-2 px-3 py-1.5 text-xs font-bold text-white bg-gradient-to-r from-emerald-500 via-teal-500 to-cyan-500 hover:from-emerald-400 hover:to-cyan-400 disabled:opacity-50 rounded-xl shadow-md shadow-emerald-900/25 border border-white/25 transition-all cursor-pointer whitespace-nowrap"
                  >
                    <Save className="w-4 h-4" />
                    {attendanceSaving
                      ? 'Menyimpan...'
                      : attendanceDirty
                      ? 'Simpan Data*'
                      : 'Simpan Data'}
                  </button>
                </div>
              )}
            </div>

            {/* Embedded Glass Filter Bar */}
            <div className="relative z-10 mt-1 pt-2.5 border-t border-white/25 flex flex-wrap items-end justify-between gap-2">
              <div className="flex flex-wrap items-end gap-2">
                <div className="flex flex-col gap-1">
                  <label
                    htmlFor="raport-sts-grade-level"
                    className="text-[11px] font-semibold text-white/95 inline-flex items-center gap-1.5"
                  >
                    <span>1. Pilih Kelas Tingkat</span>
                    {lockClassSelection && (
                      <span className="inline-flex items-center gap-0.5 text-[10px] font-bold text-amber-950 bg-amber-200 px-1.5 py-0.5 rounded-md">
                        <Lock className="w-2.5 h-2.5" />
                        Terkunci
                      </span>
                    )}
                  </label>
                  <select
                    id="raport-sts-grade-level"
                    value={effectiveGradeLevel}
                    disabled={lockClassSelection}
                    onChange={(e) => {
                      const nextGrade = e.target.value;
                      setSelectedGradeLevel(nextGrade);
                      const nextList = classes.filter(
                        (c) => (c.gradeLevel?.trim() || 'Lainnya') === nextGrade
                      );
                      if (nextList.length > 0 && !nextList.some((c) => c.id === selectedClassId)) {
                        setSelectedClassId(nextList[0].id);
                      }
                    }}
                    aria-label="Pilih Kelas Tingkat Rapor STS"
                    className="px-2.5 py-1.5 text-xs font-bold border border-white/35 rounded-xl bg-white/95 text-slate-800 disabled:bg-white/70 disabled:text-slate-600 focus:outline-none focus:ring-2 focus:ring-yellow-200 shadow-sm min-w-[165px]"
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
                    htmlFor="raport-sts-class-choice"
                    className="text-[11px] font-semibold text-white/95 inline-flex items-center gap-1.5"
                  >
                    <span>2. Pilih Kelas</span>
                    {lockClassSelection && (
                      <span className="inline-flex items-center gap-0.5 text-[10px] font-bold text-amber-950 bg-amber-200 px-1.5 py-0.5 rounded-md">
                        <Lock className="w-2.5 h-2.5" />
                        Terkunci
                      </span>
                    )}
                  </label>
                  <select
                    id="raport-sts-class-choice"
                    value={effectiveClassId}
                    onChange={(e) => setSelectedClassId(e.target.value)}
                    disabled={lockClassSelection || classesByGrade.length === 0}
                    aria-label="Pilih Kelas Rapor STS"
                    className="px-2.5 py-1.5 text-xs font-bold border border-white/35 rounded-xl bg-white/95 text-slate-800 disabled:bg-white/70 disabled:text-slate-600 focus:outline-none focus:ring-2 focus:ring-yellow-200 shadow-sm min-w-[150px]"
                  >
                    {classesByGrade.length === 0 && <option value="">Belum ada kelas</option>}
                    {classesByGrade.map((c) => (
                      <option key={c.id} value={c.id}>
                        {c.name}
                      </option>
                    ))}
                  </select>
                </div>
              </div>

              <div className="text-[11px] font-medium text-white/90">
                {attendanceMetrics.notesFilled} dari {classStudents.length} catatan wali kelas terisi
              </div>
            </div>
          </div>
          <div className="h-1 bg-gradient-to-r from-sky-400 via-emerald-400 via-50% to-violet-500" />
        </div>
      )}

      {/* ================================================================= */}
      {/* SECTION 1: INPUT DATA NILAI STS                                   */}
      {/* ================================================================= */}
      {section === 'nilai' && (
        <div className="space-y-2.5">
          {/* 4-Column Jewel KPI Strip */}
          <div className="grid grid-cols-2 lg:grid-cols-4 gap-2">
            <div className="cbt-fade-up cbt-stagger-1 group relative overflow-hidden bg-gradient-to-br from-violet-50 via-white to-indigo-50/70 border border-violet-200/80 rounded-xl shadow-sm hover:shadow-md hover:-translate-y-0.5 transition-all">
              <div className="h-1 bg-gradient-to-r from-violet-500 via-purple-500 to-indigo-500" />
              <div className="px-3 py-2 flex items-center justify-between gap-2">
                <div className="min-w-0">
                  <div className="text-[11px] font-bold text-violet-700">Siswa Aktif Kelas</div>
                  <div className="text-lg sm:text-xl font-extrabold text-slate-900 font-mono tabular-nums mt-1">
                    {scoreMetrics.totalStudents}
                  </div>
                  <div className="text-[11px] text-slate-500 mt-0.5 truncate">
                    Kelas {currentClass?.name || '—'}
                  </div>
                </div>
                <div className="w-8 h-8 rounded-lg bg-gradient-to-br from-violet-500 to-indigo-600 text-white flex items-center justify-center shrink-0 shadow-md shadow-violet-500/25 group-hover:scale-105 transition-transform">
                  <Users className="w-4 h-4" />
                </div>
              </div>
            </div>

            <div className="cbt-fade-up cbt-stagger-2 group relative overflow-hidden bg-gradient-to-br from-sky-50 via-white to-cyan-50/70 border border-sky-200/80 rounded-xl shadow-sm hover:shadow-md hover:-translate-y-0.5 transition-all">
              <div className="h-1 bg-gradient-to-r from-sky-500 via-cyan-500 to-blue-500" />
              <div className="px-3 py-2 space-y-2">
                <div className="flex items-center justify-between gap-2">
                  <div className="min-w-0">
                    <div className="text-[11px] font-bold text-sky-700">Nilai STS Terisi</div>
                    <div className="text-lg sm:text-xl font-extrabold text-slate-900 font-mono tabular-nums mt-1">
                      {scoreMetrics.filledCount}
                      <span className="text-sm font-bold text-slate-400">
                        /{scoreMetrics.totalStudents}
                      </span>
                    </div>
                  </div>
                  <div className="w-8 h-8 rounded-lg bg-gradient-to-br from-sky-500 to-blue-600 text-white flex items-center justify-center shrink-0 shadow-md shadow-sky-500/25 group-hover:scale-105 transition-transform">
                    <FileCheck2 className="w-4 h-4" />
                  </div>
                </div>
                <div className="h-1.5 w-full bg-sky-100 rounded-full overflow-hidden">
                  <div
                    className="h-full bg-gradient-to-r from-sky-500 to-cyan-500 rounded-full transition-all duration-500"
                    style={{
                      width: `${
                        scoreMetrics.totalStudents > 0
                          ? Math.round((scoreMetrics.filledCount / scoreMetrics.totalStudents) * 100)
                          : 0
                      }%`,
                    }}
                  />
                </div>
              </div>
            </div>

            <div className="cbt-fade-up cbt-stagger-3 group relative overflow-hidden bg-gradient-to-br from-emerald-50 via-white to-teal-50/70 border border-emerald-200/80 rounded-xl shadow-sm hover:shadow-md hover:-translate-y-0.5 transition-all">
              <div className="h-1 bg-gradient-to-r from-emerald-500 via-teal-500 to-cyan-500" />
              <div className="px-3 py-2 flex items-center justify-between gap-2">
                <div className="min-w-0">
                  <div className="text-[11px] font-bold text-emerald-700">Rata-rata TP1–TP3</div>
                  <div className="text-lg sm:text-xl font-extrabold text-slate-900 font-mono tabular-nums mt-1">
                    {scoreMetrics.avgTp !== null ? scoreMetrics.avgTp.toFixed(1) : '—'}
                  </div>
                  <div className="text-[11px] text-slate-500 mt-0.5 truncate">
                    Capaian formatif
                  </div>
                </div>
                <div className="w-8 h-8 rounded-lg bg-gradient-to-br from-emerald-500 to-teal-600 text-white flex items-center justify-center shrink-0 shadow-md shadow-emerald-500/25 group-hover:scale-105 transition-transform">
                  <TrendingUp className="w-4 h-4" />
                </div>
              </div>
            </div>

            <div className="cbt-fade-up cbt-stagger-4 group relative overflow-hidden bg-gradient-to-br from-amber-50 via-white to-orange-50/70 border border-amber-200/80 rounded-xl shadow-sm hover:shadow-md hover:-translate-y-0.5 transition-all">
              <div className="h-1 bg-gradient-to-r from-amber-500 via-orange-500 to-rose-500" />
              <div className="px-3 py-2 flex items-center justify-between gap-2">
                <div className="min-w-0">
                  <div className="text-[11px] font-bold text-amber-700">Rata-rata STS</div>
                  <div className="text-lg sm:text-xl font-extrabold text-slate-900 font-mono tabular-nums mt-1">
                    {scoreMetrics.avgSts !== null ? scoreMetrics.avgSts.toFixed(1) : '—'}
                  </div>
                  <div className="text-[11px] text-slate-500 mt-0.5 truncate">
                    Sumatif tengah semester
                  </div>
                </div>
                <div className="w-8 h-8 rounded-lg bg-gradient-to-br from-amber-500 to-orange-500 text-white flex items-center justify-center shrink-0 shadow-md shadow-amber-500/25 group-hover:scale-105 transition-transform">
                  <Award className="w-4 h-4" />
                </div>
              </div>
            </div>
          </div>

          {/* Kelengkapan per Mata Pelajaran */}
          <div className="bg-white border border-indigo-200/70 rounded-xl overflow-hidden shadow-sm">
            <div className="h-1 bg-gradient-to-r from-indigo-500 via-violet-500 via-50% to-cyan-500" />
            <div className="p-3 sm:p-3.5 space-y-2.5">
              <div className="flex flex-wrap items-center justify-between gap-2 border-b border-indigo-100 pb-3.5">
                <div className="flex items-center gap-2 min-w-0">
                  <div className="w-8 h-8 rounded-lg bg-gradient-to-br from-indigo-500 to-violet-600 text-white flex items-center justify-center shrink-0 shadow-sm">
                    <BookOpen className="w-4 h-4" />
                  </div>
                  <div className="min-w-0">
                    <h3 className="text-sm font-extrabold text-slate-900">
                      Pilih Mata Pelajaran &amp; Cek Kelengkapan Nilai STS
                    </h3>
                    <p className="text-xs text-slate-500 mt-0.5">
                      Klik mata pelajaran untuk mengisi atau meninjau Nilai STS siswa kelas {currentClass?.name || '—'}.
                    </p>
                  </div>
                </div>
                <span className="text-xs font-bold text-indigo-700 font-mono tabular-nums">
                  {subjectProgressList.filter((i) => i.total > 0 && i.filled === i.total).length} / {subjectProgressList.length} mapel lengkap
                </span>
              </div>

              <div className="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-2">
                {subjectProgressList.map((item, idx) => {
                  const isSelected = selectedSubject === item.subject;
                  const isComplete = item.total > 0 && item.filled === item.total;
                  const pct = item.total > 0 ? Math.round((item.filled / item.total) * 100) : 0;
                  const themes = [
                    { idle: 'from-violet-50 to-white border-violet-200/80 hover:border-violet-400', bar: 'from-violet-500 to-indigo-500', active: 'from-violet-600 via-purple-600 to-indigo-600 border-violet-600 shadow-violet-500/25' },
                    { idle: 'from-sky-50 to-white border-sky-200/80 hover:border-sky-400', bar: 'from-sky-500 to-blue-500', active: 'from-sky-600 via-cyan-600 to-blue-600 border-sky-600 shadow-sky-500/25' },
                    { idle: 'from-emerald-50 to-white border-emerald-200/80 hover:border-emerald-400', bar: 'from-emerald-500 to-teal-500', active: 'from-emerald-600 via-teal-600 to-cyan-600 border-emerald-600 shadow-emerald-500/25' },
                    { idle: 'from-amber-50 to-white border-amber-200/80 hover:border-amber-400', bar: 'from-amber-500 to-orange-500', active: 'from-amber-500 via-orange-500 to-rose-500 border-amber-500 shadow-orange-500/25' },
                    { idle: 'from-fuchsia-50 to-white border-fuchsia-200/80 hover:border-fuchsia-400', bar: 'from-fuchsia-500 to-rose-500', active: 'from-fuchsia-600 via-pink-600 to-rose-500 border-fuchsia-600 shadow-fuchsia-500/25' },
                  ];
                  const t = themes[idx % themes.length];
                  return (
                    <button
                      key={item.subject}
                      type="button"
                      onClick={() => setSelectedSubject(item.subject)}
                      className={`text-left p-3.5 rounded-xl border bg-gradient-to-br transition-all cursor-pointer hover:-translate-y-0.5 ${
                        isSelected
                          ? `${t.active} text-white shadow-md`
                          : `${t.idle} text-slate-800 hover:shadow-sm`
                      }`}
                    >
                      <div className="text-xs font-extrabold truncate">{item.subject}</div>
                      <div
                        className={`text-[11px] font-mono tabular-nums mt-1 ${
                          isSelected
                            ? 'text-white/90'
                            : isComplete
                            ? 'text-emerald-700 font-bold'
                            : 'text-slate-500'
                        }`}
                      >
                        {item.filled}/{item.total} siswa terisi
                      </div>
                      <div className={`mt-2 h-1.5 w-full rounded-full overflow-hidden ${isSelected ? 'bg-white/25' : 'bg-slate-200/80'}`}>
                        <div
                          className={`h-full rounded-full transition-all duration-500 ${isSelected ? 'bg-white' : `bg-gradient-to-r ${t.bar}`}`}
                          style={{ width: `${pct}%` }}
                        />
                      </div>
                    </button>
                  );
                })}
              </div>
            </div>
          </div>

          {/* Tabel Input Nilai STS */}
          <div className="bg-white border border-violet-200/70 rounded-xl overflow-hidden shadow-sm">
            <div className="h-1 bg-gradient-to-r from-indigo-500 via-violet-500 via-50% to-fuchsia-500" />
            <div className="px-5 sm:px-2.5 py-1.5.5 bg-gradient-to-r from-indigo-50/70 via-white to-violet-50/60 border-b border-violet-100 flex flex-col gap-2">
              <div>
                <div className="flex flex-wrap items-center gap-2.5">
                  <h3 className="text-base font-extrabold text-slate-900">
                    Input Nilai STS — {selectedSubject} ({currentClass?.name || '—'})
                  </h3>
                  {hasUnsavedScoreChanges ? (
                    <span
                      role="status"
                      className="inline-flex items-center gap-1.5 px-2.5 py-1 text-xs font-bold rounded-lg bg-amber-50 text-amber-800 border border-amber-300 whitespace-nowrap"
                    >
                      <AlertCircle className="w-3.5 h-3.5 text-amber-600 shrink-0" />
                      Data belum tersimpan
                    </span>
                  ) : (
                    <span
                      role="status"
                      className="inline-flex items-center gap-1.5 px-2.5 py-1 text-xs font-bold rounded-lg bg-emerald-50 text-emerald-700 border border-emerald-200 whitespace-nowrap"
                    >
                      <CheckCircle2 className="w-3.5 h-3.5 text-emerald-600 shrink-0" />
                      Data tersimpan
                    </span>
                  )}
                </div>
                <p className="text-xs text-slate-500 mt-0.5">
                  Isi atau ubah nilai TP1, TP2, TP3, KKM, STS, dan Deskripsi Capaian Kompetensi secara langsung di tabel atau impor nilai menggunakan file Excel (.xlsx).
                </p>
              </div>

              <div className="flex flex-wrap items-center justify-between gap-2.5">
                <div className="relative w-64">
                  <Search className="w-3.5 h-3.5 text-indigo-500 absolute left-3 top-1/2 -translate-y-1/2" />
                  <input
                    type="text"
                    value={searchQuery}
                    onChange={(e) => setSearchQuery(e.target.value)}
                    placeholder="Cari nama atau NIS siswa..."
                    className="w-full pl-8 pr-3 py-2 text-xs font-medium border border-indigo-200 rounded-xl bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500 shadow-2xs"
                  />
                </div>

                <div className="flex flex-wrap items-center gap-2">
                  {role === 'guru' && (
                    <>
                      <input
                        ref={excelInputRef}
                        type="file"
                        accept=".xlsx"
                        onChange={handleImportExcel}
                        aria-label="Pilih file Excel (.xlsx) nilai STS"
                        className="hidden"
                      />
                      <button
                        type="button"
                        onClick={() => excelInputRef.current?.click()}
                        className="inline-flex items-center gap-1.5 px-2.5 py-1.5 text-xs font-bold text-emerald-800 bg-gradient-to-r from-emerald-50 to-teal-50 hover:from-emerald-100 hover:to-teal-100 border border-emerald-200 rounded-xl shadow-2xs transition-all whitespace-nowrap cursor-pointer"
                      >
                        <FileSpreadsheet className="w-3.5 h-3.5 text-emerald-600" />
                        Impor Nilai Excel (.xlsx)
                      </button>
                    </>
                  )}
                  <button
                    type="button"
                    onClick={handleExportScoresXlsx}
                    className="inline-flex items-center gap-1.5 px-2.5 py-1.5 text-xs font-bold text-sky-800 bg-gradient-to-r from-sky-50 to-blue-50 hover:from-sky-100 hover:to-blue-100 border border-sky-200 rounded-xl shadow-2xs transition-all whitespace-nowrap cursor-pointer"
                  >
                    <Download className="w-3.5 h-3.5 text-sky-600" />
                    Unduh Excel (.xlsx)
                  </button>
                  {role === 'guru' && (
                    <>
                      <button
                        type="button"
                        onClick={() => {
                          setDeleteScope('subject');
                          setShowDeleteModal(true);
                        }}
                        className="inline-flex items-center gap-1.5 px-2.5 py-1.5 text-xs font-bold text-rose-700 bg-gradient-to-r from-rose-50 to-pink-50 hover:from-rose-100 hover:to-pink-100 border border-rose-200 rounded-xl shadow-2xs transition-all whitespace-nowrap cursor-pointer"
                      >
                        <Trash2 className="w-3.5 h-3.5 text-rose-600" />
                        Hapus Data
                      </button>
                      <button
                        type="button"
                        onClick={handleSaveScores}
                        disabled={scoreSaving}
                        className="relative overflow-hidden nav-cta-shimmer inline-flex items-center gap-1.5 px-4 py-2 text-xs font-bold text-white bg-gradient-to-r from-indigo-600 via-violet-600 to-fuchsia-600 hover:from-indigo-700 hover:to-fuchsia-700 disabled:opacity-50 rounded-xl shadow-md shadow-violet-500/25 transition-all whitespace-nowrap cursor-pointer"
                      >
                        <Save className="w-3.5 h-3.5" />
                        {scoreSaving
                          ? 'Menyimpan...'
                          : hasUnsavedScoreChanges
                          ? 'Simpan Data Nilai STS*'
                          : 'Simpan Data Nilai STS'}
                      </button>
                    </>
                  )}
                </div>
              </div>
            </div>

            {scoreNotice && (
              <div
                className={`mx-6 mt-4 text-xs font-medium rounded-xl px-4 py-3 border ${
                  scoreNoticeTone === 'warning'
                    ? 'text-amber-800 bg-amber-50 border-amber-200'
                    : 'text-emerald-800 bg-emerald-50 border-emerald-200'
                }`}
              >
                {scoreNotice}
              </div>
            )}

            <div className="overflow-x-auto">
              <table className="w-full text-sm">
                <thead>
                  <tr className="bg-gradient-to-r from-indigo-600 via-violet-600 to-purple-600 text-left text-xs font-bold text-white">
                    <th className="py-1.5 px-2.5 text-center w-14">No</th>
                    <th className="py-1.5 px-2.5 w-28 whitespace-nowrap">NIS</th>
                    <th className="py-1.5 px-2.5 w-28 whitespace-nowrap">NISN</th>
                    <th className="py-1.5 px-2.5 min-w-[190px]">Nama Siswa</th>
                    <th className="py-3.5 px-3 text-center w-14 whitespace-nowrap">L/P</th>
                    <th className="py-3.5 px-3 text-center w-24 bg-indigo-500/40">TP1</th>
                    <th className="py-3.5 px-3 text-center w-24 bg-sky-500/45">TP2</th>
                    <th className="py-3.5 px-3 text-center w-24 bg-emerald-500/45">TP3</th>
                    <th className="py-3.5 px-3 text-center w-20 bg-slate-900/20">KKM</th>
                    <th className="py-3.5 px-3 text-center w-28 bg-fuchsia-500/50">STS</th>
                    <th className="py-1.5 px-2.5 min-w-[240px]">Deskripsi Capaian Kompetensi</th>
                  </tr>
                </thead>
                <tbody className="divide-y divide-slate-100">
                  {filteredStudents.map((stu, idx) => {
                    const rec = scoreDrafts[stu.id];

                    return (
                      <tr key={stu.id} className={`${idx % 2 === 1 ? 'bg-slate-50/45' : 'bg-white'} hover:bg-indigo-50/40 transition-colors`}>
                        <td className="py-1.5 px-2.5 text-center font-mono tabular-nums text-xs text-slate-500">
                          {idx + 1}
                        </td>
                        <td className="py-1.5 px-2.5 font-mono tabular-nums text-xs font-medium text-slate-600 whitespace-nowrap">
                          {stu.nis}
                        </td>
                        <td className="py-1.5 px-2.5 font-mono tabular-nums text-xs text-slate-600 whitespace-nowrap">
                          {stu.nisn || '—'}
                        </td>
                        <td className="py-1.5 px-2.5 font-semibold text-slate-900">
                          {stu.name}
                        </td>
                        <td className="py-3 px-3 text-center font-mono text-xs font-semibold text-slate-600">
                          {stu.gender}
                        </td>
                        <td className="py-2.5 px-2 text-center bg-indigo-50/20">
                          <input
                            type="number"
                            min={0}
                            max={100}
                            disabled={role !== 'guru'}
                            value={rec?.tp1 ?? ''}
                            onChange={(e) => updateScoreField(stu.id, 'tp1', e.target.value)}
                            placeholder="—"
                            aria-label={`TP1 ${stu.name}`}
                            className="w-20 px-2 py-1.5 text-center font-mono tabular-nums text-sm font-semibold border border-indigo-200 rounded-lg bg-white text-slate-900 focus:outline-none focus:ring-2 focus:ring-indigo-500 disabled:opacity-70"
                          />
                        </td>
                        <td className="py-2.5 px-2 text-center bg-sky-50/20">
                          <input
                            type="number"
                            min={0}
                            max={100}
                            disabled={role !== 'guru'}
                            value={rec?.tp2 ?? ''}
                            onChange={(e) => updateScoreField(stu.id, 'tp2', e.target.value)}
                            placeholder="—"
                            aria-label={`TP2 ${stu.name}`}
                            className="w-20 px-2 py-1.5 text-center font-mono tabular-nums text-sm font-semibold border border-sky-200 rounded-lg bg-white text-slate-900 focus:outline-none focus:ring-2 focus:ring-sky-500 disabled:opacity-70"
                          />
                        </td>
                        <td className="py-2.5 px-2 text-center bg-emerald-50/20">
                          <input
                            type="number"
                            min={0}
                            max={100}
                            disabled={role !== 'guru'}
                            value={rec?.tp3 ?? ''}
                            onChange={(e) => updateScoreField(stu.id, 'tp3', e.target.value)}
                            placeholder="—"
                            aria-label={`TP3 ${stu.name}`}
                            className="w-20 px-2 py-1.5 text-center font-mono tabular-nums text-sm font-semibold border border-emerald-200 rounded-lg bg-white text-slate-900 focus:outline-none focus:ring-2 focus:ring-emerald-500 disabled:opacity-70"
                          />
                        </td>
                        <td className="py-2.5 px-2 text-center bg-slate-50/50">
                          <input
                            type="number"
                            min={0}
                            max={100}
                            disabled={role !== 'guru'}
                            value={rec?.kkm === 0 ? '' : (rec?.kkm ?? 75)}
                            onChange={(e) => updateScoreField(stu.id, 'kkm', e.target.value)}
                            placeholder="75"
                            aria-label={`KKM ${stu.name}`}
                            className="w-16 px-1.5 py-1.5 text-center font-mono tabular-nums text-xs font-semibold border border-slate-200 rounded-lg bg-white text-slate-700 focus:outline-none focus:ring-2 focus:ring-violet-500 disabled:opacity-70"
                          />
                        </td>
                        <td className="py-2.5 px-2 text-center bg-violet-50/35">
                          <input
                            type="number"
                            min={0}
                            max={100}
                            disabled={role !== 'guru'}
                            value={rec?.score ?? ''}
                            onChange={(e) => updateScoreField(stu.id, 'score', e.target.value)}
                            placeholder="—"
                            aria-label={`Nilai STS ${stu.name}`}
                            className="w-20 px-2 py-1.5 text-center font-mono tabular-nums text-sm font-bold border border-violet-300 rounded-lg bg-white text-violet-950 focus:outline-none focus:ring-2 focus:ring-violet-600 disabled:opacity-70"
                          />
                        </td>
                        <td className="py-1.5 px-2">
                          <input
                            type="text"
                            disabled={role !== 'guru'}
                            value={rec?.competencyNote ?? ''}
                            onChange={(e) =>
                              updateScoreField(stu.id, 'competencyNote', e.target.value)
                            }
                            placeholder="Deskripsi capaian kompetensi..."
                            aria-label={`Deskripsi Capaian Kompetensi ${stu.name}`}
                            className="w-full min-w-[220px] px-2.5 py-1.5 text-xs border border-slate-200 rounded-lg bg-white text-slate-800 focus:outline-none focus:ring-2 focus:ring-violet-500 disabled:opacity-70"
                          />
                        </td>
                      </tr>
                    );
                  })}

                  {filteredStudents.length === 0 && (
                    <tr>
                      <td colSpan={11} className="py-12 text-center text-sm text-slate-500">
                        Tidak ada siswa aktif yang sesuai pada kelas ini.
                      </td>
                    </tr>
                  )}
                </tbody>
              </table>
            </div>
          </div>
        </div>
      )}

      {/* ================================================================= */}
      {/* SECTION 2: INPUT KETIDAKHADIRAN                                   */}
      {/* ================================================================= */}
      {section === 'ketidakhadiran' && (
        <div className="space-y-2.5">
          {/* 4-Column Jewel KPI Strip */}
          <div className="grid grid-cols-2 lg:grid-cols-4 gap-2">
            <div className="cbt-fade-up cbt-stagger-1 group relative overflow-hidden bg-gradient-to-br from-sky-50 via-white to-blue-50/70 border border-sky-200/80 rounded-xl shadow-sm hover:shadow-md hover:-translate-y-0.5 transition-all">
              <div className="h-1 bg-gradient-to-r from-sky-500 via-cyan-500 to-blue-500" />
              <div className="px-3 py-2 flex items-center justify-between gap-2">
                <div className="min-w-0">
                  <div className="text-[11px] font-bold text-sky-700">Total Sakit</div>
                  <div className="text-lg sm:text-xl font-extrabold text-slate-900 font-mono tabular-nums mt-1">
                    {attendanceMetrics.totalSakit}
                    <span className="text-xs font-bold text-slate-500 ml-1">hari</span>
                  </div>
                  <div className="text-[11px] text-slate-500 mt-0.5 truncate">Rekap semester ini</div>
                </div>
                <div className="w-8 h-8 rounded-lg bg-gradient-to-br from-sky-500 to-blue-600 text-white flex items-center justify-center shrink-0 shadow-md shadow-sky-500/25 group-hover:scale-105 transition-transform">
                  <Thermometer className="w-4 h-4" />
                </div>
              </div>
            </div>

            <div className="cbt-fade-up cbt-stagger-2 group relative overflow-hidden bg-gradient-to-br from-amber-50 via-white to-orange-50/70 border border-amber-200/80 rounded-xl shadow-sm hover:shadow-md hover:-translate-y-0.5 transition-all">
              <div className="h-1 bg-gradient-to-r from-amber-500 via-yellow-500 to-orange-500" />
              <div className="px-3 py-2 flex items-center justify-between gap-2">
                <div className="min-w-0">
                  <div className="text-[11px] font-bold text-amber-700">Total Izin</div>
                  <div className="text-lg sm:text-xl font-extrabold text-slate-900 font-mono tabular-nums mt-1">
                    {attendanceMetrics.totalIzin}
                    <span className="text-xs font-bold text-slate-500 ml-1">hari</span>
                  </div>
                  <div className="text-[11px] text-slate-500 mt-0.5 truncate">Dengan surat/konfirmasi</div>
                </div>
                <div className="w-8 h-8 rounded-lg bg-gradient-to-br from-amber-500 to-orange-500 text-white flex items-center justify-center shrink-0 shadow-md shadow-amber-500/25 group-hover:scale-105 transition-transform">
                  <CalendarCheck2 className="w-4 h-4" />
                </div>
              </div>
            </div>

            <div className="cbt-fade-up cbt-stagger-3 group relative overflow-hidden bg-gradient-to-br from-rose-50 via-white to-pink-50/70 border border-rose-200/80 rounded-xl shadow-sm hover:shadow-md hover:-translate-y-0.5 transition-all">
              <div className="h-1 bg-gradient-to-r from-rose-500 via-pink-500 to-red-500" />
              <div className="px-3 py-2 flex items-center justify-between gap-2">
                <div className="min-w-0">
                  <div className="text-[11px] font-bold text-rose-700">Tanpa Keterangan</div>
                  <div className="text-lg sm:text-xl font-extrabold text-slate-900 font-mono tabular-nums mt-1">
                    {attendanceMetrics.totalAlpha}
                    <span className="text-xs font-bold text-slate-500 ml-1">hari</span>
                  </div>
                  <div className="text-[11px] text-slate-500 mt-0.5 truncate">Alpha</div>
                </div>
                <div className="w-8 h-8 rounded-lg bg-gradient-to-br from-rose-500 to-red-500 text-white flex items-center justify-center shrink-0 shadow-md shadow-rose-500/25 group-hover:scale-105 transition-transform">
                  <UserX className="w-4 h-4" />
                </div>
              </div>
            </div>

            <div className="cbt-fade-up cbt-stagger-4 group relative overflow-hidden bg-gradient-to-br from-emerald-50 via-white to-teal-50/70 border border-emerald-200/80 rounded-xl shadow-sm hover:shadow-md hover:-translate-y-0.5 transition-all">
              <div className="h-1 bg-gradient-to-r from-emerald-500 via-teal-500 to-cyan-500" />
              <div className="px-3 py-2 space-y-2">
                <div className="flex items-center justify-between gap-2">
                  <div className="min-w-0">
                    <div className="text-[11px] font-bold text-emerald-700">Catatan Wali Kelas</div>
                    <div className="text-lg sm:text-xl font-extrabold text-slate-900 font-mono tabular-nums mt-1">
                      {attendanceMetrics.notesFilled}
                      <span className="text-sm font-bold text-slate-400">
                        /{classStudents.length}
                      </span>
                    </div>
                  </div>
                  <div className="w-8 h-8 rounded-lg bg-gradient-to-br from-emerald-500 to-teal-600 text-white flex items-center justify-center shrink-0 shadow-md shadow-emerald-500/25 group-hover:scale-105 transition-transform">
                    <MessageSquareText className="w-4 h-4" />
                  </div>
                </div>
                <div className="h-1.5 w-full bg-emerald-100 rounded-full overflow-hidden">
                  <div
                    className="h-full bg-gradient-to-r from-emerald-500 to-teal-500 rounded-full transition-all duration-500"
                    style={{
                      width: `${
                        classStudents.length > 0
                          ? Math.round((attendanceMetrics.notesFilled / classStudents.length) * 100)
                          : 0
                      }%`,
                    }}
                  />
                </div>
              </div>
            </div>
          </div>

          <div className="bg-white border border-amber-200/70 rounded-xl overflow-hidden shadow-sm">
            <div className="h-1 bg-gradient-to-r from-amber-500 via-orange-500 via-50% to-rose-500" />
            <div className="px-5 sm:px-2.5 py-1.5.5 bg-gradient-to-r from-amber-50/75 via-white to-rose-50/50 border-b border-amber-100 flex flex-col gap-2">
              <div className="flex flex-wrap items-center justify-between gap-2">
                <div>
                  <h3 className="text-base font-extrabold text-slate-900">
                    Input Ketidakhadiran &amp; Catatan Wali Kelas — {currentClass?.name || '—'}
                  </h3>
                  <p className="text-xs text-slate-500 mt-0.5">
                    Masukkan jumlah hari Sakit, Izin, Alpha dan catatan wali kelas untuk dicetak pada Rapor {selectedSemester} TA {selectedAcademicYear}.
                  </p>
                </div>
                {attendanceDirty && (
                  <span className="inline-flex items-center gap-1.5 px-2.5 py-1 text-xs font-bold rounded-lg bg-amber-50 text-amber-800 border border-amber-300 whitespace-nowrap">
                    <AlertCircle className="w-3.5 h-3.5 text-amber-600 shrink-0" />
                    Perubahan belum disimpan
                  </span>
                )}
              </div>

              <div className="flex flex-wrap items-center justify-between gap-2.5">
                <div className="relative w-64">
                  <Search className="w-3.5 h-3.5 text-orange-500 absolute left-3 top-1/2 -translate-y-1/2" />
                  <input
                    type="text"
                    value={searchQuery}
                    onChange={(e) => setSearchQuery(e.target.value)}
                    placeholder="Cari nama atau NIS siswa..."
                    className="w-full pl-8 pr-3 py-2 text-xs font-medium border border-amber-200 rounded-xl bg-white focus:outline-none focus:ring-2 focus:ring-orange-500 shadow-2xs"
                  />
                </div>

                {role === 'guru' && (
                  <div className="flex flex-wrap items-center gap-2">
                    <button
                      type="button"
                      onClick={handleSyncFromDailyAbsences}
                      className="inline-flex items-center gap-1.5 px-2.5 py-1.5 text-xs font-bold text-sky-800 bg-gradient-to-r from-sky-50 to-blue-50 hover:from-sky-100 hover:to-blue-100 border border-sky-200 rounded-xl shadow-2xs transition-all whitespace-nowrap cursor-pointer"
                    >
                      <RefreshCw className="w-3.5 h-3.5 text-sky-600" />
                      Hitung Otomatis dari Menu Absensi
                    </button>
                    <button
                      type="button"
                      onClick={handleSaveAttendance}
                      disabled={attendanceSaving}
                      className="relative overflow-hidden nav-cta-shimmer inline-flex items-center gap-1.5 px-4 py-2 text-xs font-bold text-white bg-gradient-to-r from-amber-500 via-orange-500 to-rose-500 hover:from-amber-600 hover:to-rose-600 disabled:opacity-50 rounded-xl shadow-md shadow-orange-500/25 transition-all whitespace-nowrap cursor-pointer"
                    >
                      <Save className="w-3.5 h-3.5" />
                      {attendanceSaving
                        ? 'Menyimpan...'
                        : attendanceDirty
                        ? 'Simpan Ketidakhadiran*'
                        : 'Simpan Ketidakhadiran'}
                    </button>
                  </div>
                )}
              </div>
            </div>

            {attendanceNotice && (
              <div className="mx-6 mt-4 text-xs font-medium text-emerald-800 bg-emerald-50 border border-emerald-200 rounded-xl px-4 py-3">
                {attendanceNotice}
              </div>
            )}

            <div className="overflow-x-auto">
              <table className="w-full text-sm">
                <thead>
                  <tr className="bg-gradient-to-r from-amber-500 via-orange-500 to-rose-500 text-left text-xs font-bold text-white">
                    <th className="py-1.5 px-2.5 text-center w-12">No</th>
                    <th className="py-1.5 px-2.5 min-w-[200px]">Nama &amp; NIS Siswa</th>
                    <th className="py-3.5 px-3 text-center whitespace-nowrap">Ref. Absensi Harian</th>
                    <th className="py-3.5 px-3 text-center w-24 bg-sky-500/45">Sakit</th>
                    <th className="py-3.5 px-3 text-center w-24 bg-amber-600/45">Izin</th>
                    <th className="py-3.5 px-3 text-center w-24 bg-rose-700/45">Alpha</th>
                    <th className="py-3.5 px-3 text-center w-24 bg-slate-900/20">Total</th>
                    <th className="py-1.5 px-2.5 min-w-[280px]">Catatan Wali Kelas</th>
                  </tr>
                </thead>
                <tbody className="divide-y divide-slate-100">
                  {filteredStudents.map((stu, idx) => {
                    const rec = attendanceDrafts[stu.id];
                    const daily = dailyAbsenceSummaryMap[stu.id] || {
                      sakit: 0,
                      izin: 0,
                      alpha: 0,
                    };
                    const total = (rec?.sakit ?? 0) + (rec?.izin ?? 0) + (rec?.alpha ?? 0);

                    return (
                      <tr key={stu.id} className={`${idx % 2 === 1 ? 'bg-amber-50/20' : 'bg-white'} hover:bg-orange-50/45 transition-colors`}>
                        <td className="py-1.5 px-2.5 text-center font-mono tabular-nums text-xs text-slate-500">
                          {idx + 1}
                        </td>
                        <td className="py-1.5 px-2.5">
                          <div className="font-semibold text-slate-900">{stu.name}</div>
                          <div className="text-[11px] font-mono text-slate-500">{stu.nis}</div>
                        </td>
                        <td className="py-3 px-3 text-center font-mono tabular-nums text-xs text-slate-600 whitespace-nowrap">
                          S:{daily.sakit} · I:{daily.izin} · A:{daily.alpha}
                        </td>
                        <td className="py-1.5 px-2 text-center">
                          <input
                            type="number"
                            min={0}
                            disabled={role !== 'guru'}
                            value={rec?.sakit ?? 0}
                            onChange={(e) =>
                              updateAttendanceField(stu.id, 'sakit', e.target.value)
                            }
                            aria-label={`Sakit ${stu.name}`}
                            className="w-16 px-2 py-1.5 text-center font-mono tabular-nums text-sm font-semibold border border-sky-200 rounded-lg bg-sky-50/40 focus:bg-white focus:outline-none focus:ring-2 focus:ring-sky-500 disabled:opacity-70"
                          />
                        </td>
                        <td className="py-1.5 px-2 text-center">
                          <input
                            type="number"
                            min={0}
                            disabled={role !== 'guru'}
                            value={rec?.izin ?? 0}
                            onChange={(e) =>
                              updateAttendanceField(stu.id, 'izin', e.target.value)
                            }
                            aria-label={`Izin ${stu.name}`}
                            className="w-16 px-2 py-1.5 text-center font-mono tabular-nums text-sm font-semibold border border-amber-200 rounded-lg bg-amber-50/40 focus:bg-white focus:outline-none focus:ring-2 focus:ring-amber-500 disabled:opacity-70"
                          />
                        </td>
                        <td className="py-1.5 px-2 text-center">
                          <input
                            type="number"
                            min={0}
                            disabled={role !== 'guru'}
                            value={rec?.alpha ?? 0}
                            onChange={(e) =>
                              updateAttendanceField(stu.id, 'alpha', e.target.value)
                            }
                            aria-label={`Alpha ${stu.name}`}
                            className="w-16 px-2 py-1.5 text-center font-mono tabular-nums text-sm font-semibold border border-rose-200 rounded-lg bg-rose-50/40 focus:bg-white focus:outline-none focus:ring-2 focus:ring-rose-500 disabled:opacity-70"
                          />
                        </td>
                        <td className="py-3 px-3 text-center">
                          <span
                            className={`inline-flex items-center justify-center min-w-[2.25rem] px-2 py-1 rounded-lg font-mono tabular-nums text-xs font-extrabold border ${
                              total === 0
                                ? 'bg-emerald-50 text-emerald-700 border-emerald-200'
                                : total <= 3
                                ? 'bg-amber-50 text-amber-800 border-amber-200'
                                : 'bg-rose-50 text-rose-700 border-rose-200'
                            }`}
                          >
                            {total}
                          </span>
                        </td>
                        <td className="py-1.5 px-2.5">
                          <input
                            type="text"
                            disabled={role !== 'guru'}
                            value={rec?.homeroomNote ?? ''}
                            onChange={(e) =>
                              updateAttendanceField(stu.id, 'homeroomNote', e.target.value)
                            }
                            placeholder="Tuliskan motivasi atau catatan perkembangan siswa..."
                            aria-label={`Catatan wali kelas ${stu.name}`}
                            className="w-full px-3 py-1.5 text-xs border border-slate-200 rounded-lg bg-white focus:outline-none focus:ring-2 focus:ring-amber-500 disabled:opacity-70"
                          />
                        </td>
                      </tr>
                    );
                  })}

                  {filteredStudents.length === 0 && (
                    <tr>
                      <td colSpan={8} className="py-12 text-center text-sm text-slate-500">
                        Belum ada siswa aktif pada kelas ini.
                      </td>
                    </tr>
                  )}
                </tbody>
              </table>
            </div>
          </div>
        </div>
      )}

      {/* ================================================================= */}
      {/* SECTION 3: CETAK RAPOR STS                                        */}
      {/* ================================================================= */}
      {section === 'cetak' && (
        <div className="space-y-2.5">
          {/* 4-Column Jewel KPI Strip (Tersembunyi saat print) */}
          <div className="print:hidden grid grid-cols-2 lg:grid-cols-4 gap-2">
            <div className="cbt-fade-up cbt-stagger-1 group relative overflow-hidden bg-gradient-to-br from-violet-50 via-white to-indigo-50/70 border border-violet-200/80 rounded-xl shadow-sm hover:shadow-md hover:-translate-y-0.5 transition-all">
              <div className="h-1 bg-gradient-to-r from-violet-500 via-purple-500 to-indigo-500" />
              <div className="px-3 py-2 flex items-center justify-between gap-2">
                <div className="min-w-0">
                  <div className="text-[11px] font-bold text-violet-700">Total Siswa Kelas</div>
                  <div className="text-lg sm:text-xl font-extrabold text-slate-900 font-mono tabular-nums mt-1">
                    {classStudents.length}
                  </div>
                  <div className="text-[11px] text-slate-500 mt-0.5 truncate">
                    Kelas {currentClass?.name || '—'}
                  </div>
                </div>
                <div className="w-8 h-8 rounded-lg bg-gradient-to-br from-violet-500 to-indigo-600 text-white flex items-center justify-center shrink-0 shadow-md shadow-violet-500/25 group-hover:scale-105 transition-transform">
                  <Users className="w-4 h-4" />
                </div>
              </div>
            </div>

            <div className="cbt-fade-up cbt-stagger-2 group relative overflow-hidden bg-gradient-to-br from-fuchsia-50 via-white to-rose-50/70 border border-fuchsia-200/80 rounded-xl shadow-sm hover:shadow-md hover:-translate-y-0.5 transition-all">
              <div className="h-1 bg-gradient-to-r from-fuchsia-500 via-pink-500 to-rose-500" />
              <div className="px-3 py-2 flex items-center justify-between gap-2">
                <div className="min-w-0">
                  <div className="text-[11px] font-bold text-fuchsia-700">Lembar Siap Cetak</div>
                  <div className="text-lg sm:text-xl font-extrabold text-slate-900 font-mono tabular-nums mt-1">
                    {studentsToPrint.length}
                  </div>
                  <div className="text-[11px] text-slate-500 mt-0.5 truncate">
                    {effectivePrintMode === 'single' ? 'Cetak per siswa' : 'Seluruh siswa'}
                  </div>
                </div>
                <div className="w-8 h-8 rounded-lg bg-gradient-to-br from-fuchsia-500 to-rose-500 text-white flex items-center justify-center shrink-0 shadow-md shadow-fuchsia-500/25 group-hover:scale-105 transition-transform">
                  <FileCheck2 className="w-4 h-4" />
                </div>
              </div>
            </div>

            <div className="cbt-fade-up cbt-stagger-3 group relative overflow-hidden bg-gradient-to-br from-sky-50 via-white to-blue-50/70 border border-sky-200/80 rounded-xl shadow-sm hover:shadow-md hover:-translate-y-0.5 transition-all">
              <div className="h-1 bg-gradient-to-r from-sky-500 via-cyan-500 to-blue-500" />
              <div className="px-3 py-2 flex items-center justify-between gap-2">
                <div className="min-w-0">
                  <div className="text-[11px] font-bold text-sky-700">Mapel Kunci Aktif</div>
                  <div className="text-lg sm:text-xl font-extrabold text-slate-900 font-mono tabular-nums mt-1">
                    {activeKeySubjects.length}
                    <span className="text-sm font-bold text-slate-400">
                      /{resolvedKeySubjects.length}
                    </span>
                  </div>
                  <div className="text-[11px] text-slate-500 mt-0.5 truncate">
                    Tampil pada lembar rapor
                  </div>
                </div>
                <div className="w-8 h-8 rounded-lg bg-gradient-to-br from-sky-500 to-blue-600 text-white flex items-center justify-center shrink-0 shadow-md shadow-sky-500/25 group-hover:scale-105 transition-transform">
                  <KeyRound className="w-4 h-4" />
                </div>
              </div>
            </div>

            <div className="cbt-fade-up cbt-stagger-4 group relative overflow-hidden bg-gradient-to-br from-emerald-50 via-white to-teal-50/70 border border-emerald-200/80 rounded-xl shadow-sm hover:shadow-md hover:-translate-y-0.5 transition-all">
              <div className="h-1 bg-gradient-to-r from-emerald-500 via-teal-500 to-cyan-500" />
              <div className="px-3 py-2 flex items-center justify-between gap-2">
                <div className="min-w-0">
                  <div className="text-[11px] font-bold text-emerald-700">Ukuran Kertas</div>
                  <div className="text-lg sm:text-xl font-extrabold text-slate-900 font-mono tabular-nums mt-1">
                    {paperSize}
                  </div>
                  <div className="text-[11px] text-slate-500 font-mono mt-0.5 truncate">
                    {paperSize === 'F4' ? '215 × 330 mm' : '210 × 297 mm'}
                  </div>
                </div>
                <div className="w-8 h-8 rounded-lg bg-gradient-to-br from-emerald-500 to-teal-600 text-white flex items-center justify-center shrink-0 shadow-md shadow-emerald-500/25 group-hover:scale-105 transition-transform">
                  <Layers className="w-4 h-4" />
                </div>
              </div>
            </div>
          </div>

          {/* Toolbar Cetak & Pengaturan Kop (Tersembunyi saat print) */}
          <div className="print:hidden bg-white border border-violet-200/70 rounded-xl overflow-hidden shadow-sm">
            <div className="h-1 bg-gradient-to-r from-violet-500 via-fuchsia-500 via-50% to-emerald-500" />
            <div className="p-3 sm:p-3.5 space-y-2.5">
            <div className="flex flex-wrap items-center justify-between gap-2 border-b border-violet-100 pb-4">
              <div className="flex items-center gap-2 min-w-0">
                <div className="w-8 h-8 rounded-lg bg-gradient-to-br from-violet-500 to-indigo-600 text-white flex items-center justify-center shrink-0 shadow-sm">
                  <Settings2 className="w-4 h-4" />
                </div>
                <div className="min-w-0">
                  <h3 className="text-sm font-extrabold text-slate-900">
                    Pengaturan Cetak &amp; Pilihan Siswa Rapor STS
                  </h3>
                  <p className="text-xs text-slate-500 mt-0.5">
                    {role === 'siswa'
                      ? `Pilih nama peserta didik kelas ${currentClass?.name || '—'} untuk mencetak atau mengunduh Rapor STS.`
                      : `Pilih satu siswa atau cetak seluruh siswa kelas ${currentClass?.name || '—'} sekaligus dalam format lembar rapor resmi.`}
                  </p>
                </div>
              </div>
            </div>

            <div className="flex flex-wrap items-center justify-between gap-2">
              <div className="flex flex-wrap items-center gap-2.5">
                {role !== 'siswa' && (
                  <div className="inline-flex items-center gap-1 p-1 bg-violet-50 border border-violet-200/80 rounded-xl">
                    <button
                      type="button"
                      onClick={() => setPrintMode('single')}
                      className={`px-3.5 py-1.5 text-xs font-bold rounded-lg transition-all whitespace-nowrap cursor-pointer ${
                        printMode === 'single'
                          ? 'bg-gradient-to-r from-violet-600 to-fuchsia-600 text-white shadow-sm'
                          : 'text-violet-700 hover:text-violet-900 hover:bg-white/70'
                      }`}
                    >
                      Cetak Satu Siswa
                    </button>
                    <button
                      type="button"
                      onClick={() => setPrintMode('all')}
                      className={`px-3.5 py-1.5 text-xs font-bold rounded-lg transition-all whitespace-nowrap cursor-pointer ${
                        printMode === 'all'
                          ? 'bg-gradient-to-r from-violet-600 to-fuchsia-600 text-white shadow-sm'
                          : 'text-violet-700 hover:text-violet-900 hover:bg-white/70'
                      }`}
                    >
                      Cetak Satu Kelas ({classStudents.length})
                    </button>
                  </div>
                )}

                {effectivePrintMode === 'single' && (
                  <div className="inline-flex items-center gap-1.5">
                    <select
                      value={effectiveStudentId}
                      disabled={lockStudentSelection}
                      onChange={(e) => setSelectedStudentId(e.target.value)}
                      aria-label="Pilih Siswa untuk Cetak Rapor STS"
                      className="px-2.5 py-1.5 text-xs font-bold border border-violet-200 rounded-xl bg-violet-50/40 text-slate-800 disabled:bg-slate-100 disabled:text-slate-600 disabled:opacity-80 focus:outline-none focus:ring-2 focus:ring-violet-500"
                    >
                      {(lockStudentSelection
                        ? classStudents.filter((s) => s.id === effectiveStudentId)
                        : classStudents
                      ).map((s) => (
                        <option key={s.id} value={s.id}>
                          {s.name} ({s.nis})
                        </option>
                      ))}
                    </select>
                    {lockStudentSelection && (
                      <span className="inline-flex items-center gap-1 text-[10px] font-bold text-amber-800 bg-amber-50 border border-amber-200 px-2 py-1 rounded-lg whitespace-nowrap">
                        <Lock className="w-3 h-3" />
                        Terkunci
                      </span>
                    )}
                  </div>
                )}

                <div
                  role="group"
                  aria-label="Pilih Ukuran Kertas Cetak"
                  className="inline-flex items-center gap-1 p-1 bg-indigo-50 border border-indigo-200/80 rounded-xl"
                >
                  <button
                    type="button"
                    onClick={() => setPaperSize('A4')}
                    title="Ukuran Kertas A4 (210 × 297 mm)"
                    className={`px-3.5 py-1.5 text-xs font-bold rounded-lg transition-all whitespace-nowrap cursor-pointer ${
                      paperSize === 'A4'
                        ? 'bg-gradient-to-r from-indigo-600 to-blue-600 text-white shadow-sm'
                        : 'text-indigo-700 hover:text-indigo-900 hover:bg-white/70'
                    }`}
                  >
                    A4 (210×297)
                  </button>
                  <button
                    type="button"
                    onClick={() => setPaperSize('F4')}
                    title="Ukuran Kertas F4 / Folio (215 × 330 mm)"
                    className={`px-3.5 py-1.5 text-xs font-bold rounded-lg transition-all whitespace-nowrap cursor-pointer ${
                      paperSize === 'F4'
                        ? 'bg-gradient-to-r from-indigo-600 to-blue-600 text-white shadow-sm'
                        : 'text-indigo-700 hover:text-indigo-900 hover:bg-white/70'
                    }`}
                  >
                    F4 (215×330)
                  </button>
                </div>
              </div>

              <div className="flex flex-wrap items-center gap-2">
                <button
                  type="button"
                  onClick={handleDownloadPdf}
                  disabled={studentsToPrint.length === 0}
                  className="inline-flex items-center gap-1.5 px-2.5 py-1.5 text-xs font-bold text-indigo-800 bg-gradient-to-r from-indigo-50 to-blue-50 hover:from-indigo-100 hover:to-blue-100 border border-indigo-200 disabled:opacity-50 rounded-xl shadow-xs transition-all whitespace-nowrap cursor-pointer"
                >
                  <Download className="w-4 h-4 text-indigo-600" />
                  Unduh PDF ({paperSize})
                </button>
                <button
                  type="button"
                  onClick={handleDownloadWord}
                  disabled={studentsToPrint.length === 0 || downloadingWord}
                  className="inline-flex items-center gap-1.5 px-2.5 py-1.5 text-xs font-bold text-sky-800 bg-gradient-to-r from-sky-50 to-cyan-50 hover:from-sky-100 hover:to-cyan-100 border border-sky-200 disabled:opacity-50 rounded-xl shadow-xs transition-all whitespace-nowrap cursor-pointer"
                >
                  <FileText className="w-4 h-4 text-sky-600" />
                  {downloadingWord ? 'Menyiapkan Word...' : `Unduh Word (${paperSize})`}
                </button>
                <button
                  type="button"
                  onClick={() => window.print()}
                  disabled={studentsToPrint.length === 0}
                  className="relative overflow-hidden nav-cta-shimmer inline-flex items-center gap-1.5 px-4 py-2 text-xs font-bold text-white bg-gradient-to-r from-violet-600 via-fuchsia-600 to-rose-500 hover:from-violet-700 hover:to-rose-600 disabled:opacity-50 rounded-xl shadow-md shadow-fuchsia-500/25 transition-all whitespace-nowrap cursor-pointer"
                >
                  <Printer className="w-4 h-4" />
                  Cetak Rapor STS {paperSize} ({studentsToPrint.length} Lembar)
                </button>
              </div>
            </div>

            {role !== 'siswa' && (
              <div className="pt-4 border-t border-slate-100 space-y-2">
                <div className="flex flex-wrap items-center justify-between gap-2.5 bg-gradient-to-r from-violet-50/70 via-indigo-50/40 to-emerald-50/60 border border-violet-100 rounded-xl p-3.5">
                  <div>
                    <div className="flex flex-wrap items-center gap-2">
                      <span className="inline-flex items-center gap-1.5 text-xs font-extrabold text-slate-900">
                        <KeyRound className="w-3.5 h-3.5 text-violet-600" />
                        Tabel Kolom Mata Pelajaran Kunci (Rapor STS)
                      </span>
                      <span className="inline-flex items-center px-2 py-0.5 text-[11px] font-bold rounded-md bg-white text-violet-800 border border-violet-200 shadow-2xs">
                        {activeKeySubjects.length} / {resolvedKeySubjects.length} Mapel Aktif
                      </span>
                    </div>
                    <p className="text-[11px] text-slate-600 mt-0.5">
                      Susunan baku mata pelajaran kunci yang tampil pada lembar cetak &amp; PDF Rapor STS.
                    </p>
                  </div>

                  <div className="flex flex-wrap items-center gap-2">
                    {showKeySubjectsTable && (
                      <>
                        <button
                          type="button"
                          onClick={handleResetKeySubjects}
                          className="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-slate-700 bg-white hover:bg-slate-100 border border-slate-200 rounded-lg transition-colors whitespace-nowrap cursor-pointer"
                        >
                          <RotateCcw className="w-3.5 h-3.5" />
                          Reset 11 Mapel Default
                        </button>
                        <button
                          type="button"
                          onClick={handleSaveKeySubjects}
                          disabled={keySubjectsSaving}
                          className="inline-flex items-center gap-1.5 px-3.5 py-1.5 text-xs font-bold text-white bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-700 hover:to-teal-700 disabled:opacity-50 rounded-lg shadow-xs transition-colors whitespace-nowrap cursor-pointer"
                        >
                          <Save className="w-3.5 h-3.5" />
                          {keySubjectsSaving ? 'Menyimpan...' : 'Simpan Mapel Kunci'}
                        </button>
                      </>
                    )}
                    <button
                      type="button"
                      onClick={() => setShowKeySubjectsTable((v) => !v)}
                      className={`inline-flex items-center gap-1 px-3 py-1.5 text-xs font-bold rounded-lg border transition-all whitespace-nowrap cursor-pointer ${
                        showKeySubjectsTable
                          ? 'bg-gradient-to-r from-violet-600 to-purple-600 text-white border-violet-600 shadow-xs'
                          : 'text-violet-800 bg-white hover:bg-violet-50 border-violet-200'
                      }`}
                    >
                      {showKeySubjectsTable ? (
                        <>
                          <ChevronUp className="w-3.5 h-3.5" />
                          Tutup Tabel
                        </>
                      ) : (
                        <>
                          <ChevronDown className="w-3.5 h-3.5" />
                          Tampilkan Tabel
                        </>
                      )}
                    </button>
                    <button
                      type="button"
                      onClick={() => setShowPageSetupPanel((v) => !v)}
                      className={`inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-bold rounded-lg border transition-all whitespace-nowrap cursor-pointer ${
                        showPageSetupPanel
                          ? 'bg-gradient-to-r from-indigo-600 to-blue-600 text-white border-indigo-600 shadow-xs'
                          : 'text-indigo-800 bg-white hover:bg-indigo-50 border-indigo-200'
                      }`}
                    >
                      <SlidersHorizontal className="w-3.5 h-3.5" />
                      {showPageSetupPanel ? 'Tutup Seting Halaman' : 'Seting Halaman Cetak'}
                    </button>
                    <button
                      type="button"
                      onClick={() => setShowSettingsPanel((v) => !v)}
                      className={`inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-bold rounded-lg border transition-all whitespace-nowrap cursor-pointer ${
                        showSettingsPanel
                          ? 'bg-gradient-to-r from-emerald-600 to-teal-600 text-white border-emerald-600 shadow-xs'
                          : 'text-emerald-800 bg-white hover:bg-emerald-50 border-emerald-200'
                      }`}
                    >
                      <Settings2 className="w-3.5 h-3.5" />
                      {showSettingsPanel ? 'Tutup Kop & Tanggal' : 'Pengaturan Kop & Tanggal'}
                    </button>
                  </div>
                </div>

                {keySubjectsError && (
                  <div className="text-xs font-medium text-rose-800 bg-rose-50 border border-rose-200 rounded-lg px-3 py-2 flex items-center gap-2">
                    <AlertCircle className="w-4 h-4 shrink-0" />
                    <span>{keySubjectsError}</span>
                  </div>
                )}
                {keySubjectsNotice && (
                  <div className="text-xs font-medium text-emerald-800 bg-emerald-50 border border-emerald-200 rounded-lg px-3 py-2 flex items-center gap-2">
                    <CheckCircle2 className="w-4 h-4 shrink-0" />
                    <span>{keySubjectsNotice}</span>
                  </div>
                )}

                {showKeySubjectsTable && (
                  <div className="overflow-x-auto border border-violet-200 rounded-xl shadow-xs">
                    <table className="w-full text-xs">
                      <thead>
                        <tr className="bg-gradient-to-r from-violet-600 via-indigo-600 to-fuchsia-600 text-left font-bold text-white">
                          <th className="py-3 px-3 text-center w-12">No</th>
                          <th className="py-3 px-3 min-w-[260px]">
                            Mata Pelajaran Kunci (Susunan Rapor STS)
                          </th>
                          <th className="py-3 px-3 min-w-[220px]">
                            Sumber Data Nilai (Mapel)
                          </th>
                          <th className="py-1.5 px-2 text-center whitespace-nowrap">
                            Data Kelas ({currentClass?.name || '—'})
                          </th>
                          <th className="py-1.5 px-2 text-center w-24 whitespace-nowrap">
                            Tampil Cetak
                          </th>
                        </tr>
                      </thead>
                      <tbody className="divide-y divide-slate-100 bg-white">
                        {resolvedKeySubjects.map((item, idx) => {
                          const autoMatched = resolveAutoSourceSubjectLabel(item, allSubjectOptions);
                          const filledCount = countFilledForKey(item);
                          const totalCount = classStudents.length;
                          const isComplete = totalCount > 0 && filledCount === totalCount;
                          return (
                            <tr
                              key={`${idx}-${item.order}`}
                              className={`transition-colors ${
                                item.enabled ? 'hover:bg-emerald-50/30' : 'bg-slate-50/70 opacity-70'
                              }`}
                            >
                              <td className="py-2 px-3 text-center font-mono tabular-nums font-bold text-slate-500">
                                {idx + 1}
                              </td>
                              <td className="py-2 px-3">
                                <input
                                  type="text"
                                  value={item.label}
                                  onChange={(e) =>
                                    updateKeySubjectItem(idx, { label: e.target.value })
                                  }
                                  aria-label={`Mata Pelajaran Kunci baris ${idx + 1}`}
                                  className="w-full px-2.5 py-1.5 text-xs font-semibold text-slate-900 bg-slate-50/70 focus:bg-white border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-emerald-500"
                                />
                              </td>
                              <td className="py-2 px-3">
                                <select
                                  value={item.sourceSubject || ''}
                                  onChange={(e) =>
                                    updateKeySubjectItem(idx, { sourceSubject: e.target.value })
                                  }
                                  aria-label={`Sumber nilai ${item.label}`}
                                  className="w-full px-2.5 py-1.5 text-xs font-medium text-slate-700 bg-white border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-emerald-500"
                                >
                                  <option value="">Otomatis ({autoMatched})</option>
                                  {allSubjectOptions.map((subj) => (
                                    <option key={subj} value={subj}>
                                      {subj}
                                    </option>
                                  ))}
                                </select>
                              </td>
                              <td className="py-2 px-3 text-center whitespace-nowrap">
                                <span
                                  className={`inline-flex items-center px-2 py-0.5 text-[11px] font-mono tabular-nums font-semibold rounded-md border ${
                                    isComplete
                                      ? 'bg-emerald-50 text-emerald-700 border-emerald-200'
                                      : filledCount > 0
                                      ? 'bg-sky-50 text-sky-700 border-sky-200'
                                      : 'bg-slate-50 text-slate-500 border-slate-200'
                                  }`}
                                >
                                  {filledCount} / {totalCount} siswa
                                </span>
                              </td>
                              <td className="py-2 px-3 text-center">
                                <input
                                  type="checkbox"
                                  checked={item.enabled}
                                  onChange={(e) =>
                                    updateKeySubjectItem(idx, { enabled: e.target.checked })
                                  }
                                  aria-label={`Tampilkan ${item.label} pada cetak rapor`}
                                  className="w-4 h-4 accent-emerald-600 rounded border-slate-300 cursor-pointer"
                                />
                              </td>
                            </tr>
                          );
                        })}
                      </tbody>
                    </table>
                  </div>
                )}
                {showPageSetupPanel && (
                  <div className="border border-indigo-200/80 rounded-xl p-2.5 bg-indigo-50/35 space-y-2.5">
                    <div className="flex flex-wrap items-center justify-between gap-2 border-b border-indigo-200/60 pb-3">
                      <div>
                        <div className="flex items-center gap-2">
                          <SlidersHorizontal className="w-4 h-4 text-indigo-600 shrink-0" />
                          <h4 className="text-xs font-bold text-slate-900">
                            Seting Halaman Cetak Rapor STS ({paperSize})
                          </h4>
                        </div>
                        <p className="text-[11px] text-slate-500 mt-0.5">
                          Atur margin halaman, jarak kop surat ke judul laporan, ukuran font identitas &amp; tabel, serta jarak tanda tangan. Perubahan langsung terlihat pada pratinjau di bawah dan berlaku pada Cetak, PDF, serta Word.
                        </p>
                      </div>
                      <div className="flex flex-wrap items-center gap-2 shrink-0">
                        <button
                          type="button"
                          onClick={handleResetPrintPage}
                          className="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-slate-700 bg-white hover:bg-slate-100 border border-slate-300 rounded-lg transition-colors whitespace-nowrap cursor-pointer"
                        >
                          <RotateCcw className="w-3.5 h-3.5" />
                          Reset Default
                        </button>
                        <button
                          type="button"
                          onClick={() => void handleSavePrintPage()}
                          disabled={pageSetupSaving}
                          className="inline-flex items-center gap-1.5 px-3.5 py-1.5 text-xs font-semibold text-white bg-indigo-600 hover:bg-indigo-700 disabled:opacity-50 rounded-lg shadow-xs transition-colors whitespace-nowrap cursor-pointer"
                        >
                          <Save className="w-3.5 h-3.5" />
                          {pageSetupSaving ? 'Menyimpan...' : 'Simpan Seting Halaman'}
                        </button>
                      </div>
                    </div>

                    {pageSetupError && (
                      <div className="text-xs font-medium text-rose-800 bg-rose-50 border border-rose-200 rounded-lg px-3 py-2 flex items-center gap-2">
                        <AlertCircle className="w-4 h-4 shrink-0" />
                        <span>{pageSetupError}</span>
                      </div>
                    )}
                    {pageSetupNotice && (
                      <div className="text-xs font-medium text-emerald-800 bg-emerald-50 border border-emerald-200 rounded-lg px-3 py-2 flex items-center gap-2">
                        <CheckCircle2 className="w-4 h-4 shrink-0" />
                        <span>{pageSetupNotice}</span>
                      </div>
                    )}

                    <div className="grid grid-cols-1 lg:grid-cols-2 gap-2">
                      {/* 1. Jarak Margin Halaman */}
                      <div className="bg-white border border-slate-200 rounded-xl p-3.5 space-y-2.5">
                        <div className="text-xs font-bold text-slate-900">
                          1. Jarak Margin Halaman (mm)
                        </div>
                        <div className="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
                          <div>
                            <label className="block text-[11px] font-semibold text-slate-600 mb-1">
                              Atas (mm)
                            </label>
                            <input
                              type="number"
                              min={2}
                              max={40}
                              step={0.5}
                              value={resolvedPrintPage.marginTop}
                              onChange={(e) => updatePrintPageField('marginTop', e.target.value)}
                              className="w-full px-2.5 py-1.5 text-xs font-mono tabular-nums font-semibold border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500"
                            />
                          </div>
                          <div>
                            <label className="block text-[11px] font-semibold text-slate-600 mb-1">
                              Bawah (mm)
                            </label>
                            <input
                              type="number"
                              min={2}
                              max={40}
                              step={0.5}
                              value={resolvedPrintPage.marginBottom}
                              onChange={(e) => updatePrintPageField('marginBottom', e.target.value)}
                              className="w-full px-2.5 py-1.5 text-xs font-mono tabular-nums font-semibold border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500"
                            />
                          </div>
                          <div>
                            <label className="block text-[11px] font-semibold text-slate-600 mb-1">
                              Kiri (mm)
                            </label>
                            <input
                              type="number"
                              min={2}
                              max={40}
                              step={0.5}
                              value={resolvedPrintPage.marginLeft}
                              onChange={(e) => updatePrintPageField('marginLeft', e.target.value)}
                              className="w-full px-2.5 py-1.5 text-xs font-mono tabular-nums font-semibold border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500"
                            />
                          </div>
                          <div>
                            <label className="block text-[11px] font-semibold text-slate-600 mb-1">
                              Kanan (mm)
                            </label>
                            <input
                              type="number"
                              min={2}
                              max={40}
                              step={0.5}
                              value={resolvedPrintPage.marginRight}
                              onChange={(e) => updatePrintPageField('marginRight', e.target.value)}
                              className="w-full px-2.5 py-1.5 text-xs font-mono tabular-nums font-semibold border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500"
                            />
                          </div>
                        </div>
                      </div>

                      {/* 2. Jarak Kop Surat & Font Identitas/Tabel */}
                      <div className="bg-white border border-slate-200 rounded-xl p-3.5 space-y-2.5">
                        <div className="text-xs font-bold text-slate-900">
                          2. Jarak Kop Surat &amp; Besar Font
                        </div>
                        <div className="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                          <div>
                            <label className="block text-[11px] font-semibold text-slate-600 mb-1">
                              Kop ke Judul Laporan (mm)
                            </label>
                            <input
                              type="number"
                              min={0}
                              max={30}
                              step={0.5}
                              value={resolvedPrintPage.kopToTitleGap}
                              onChange={(e) => updatePrintPageField('kopToTitleGap', e.target.value)}
                              className="w-full px-2.5 py-1.5 text-xs font-mono tabular-nums font-semibold border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500"
                            />
                          </div>
                          <div>
                            <label className="block text-[11px] font-semibold text-slate-600 mb-1">
                              Font Identitas (pt)
                            </label>
                            <input
                              type="number"
                              min={6}
                              max={16}
                              step={0.5}
                              value={resolvedPrintPage.identityFontSize}
                              onChange={(e) => updatePrintPageField('identityFontSize', e.target.value)}
                              className="w-full px-2.5 py-1.5 text-xs font-mono tabular-nums font-semibold border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500"
                            />
                          </div>
                          <div>
                            <label className="block text-[11px] font-semibold text-slate-600 mb-1">
                              Font Tabel &amp; Isi (pt)
                            </label>
                            <input
                              type="number"
                              min={6}
                              max={16}
                              step={0.5}
                              value={resolvedPrintPage.tableFontSize}
                              onChange={(e) => updatePrintPageField('tableFontSize', e.target.value)}
                              className="w-full px-2.5 py-1.5 text-xs font-mono tabular-nums font-semibold border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500"
                            />
                          </div>
                        </div>
                      </div>

                      {/* 3. Jarak Tanda Tangan */}
                      <div className="lg:col-span-2 bg-white border border-slate-200 rounded-xl p-3.5 space-y-2.5">
                        <div className="text-xs font-bold text-slate-900">
                          3. Jarak Tanda Tangan (Orang Tua, Wali Kelas &amp; Kepala Sekolah)
                        </div>
                        <div className="grid grid-cols-1 sm:grid-cols-3 gap-2">
                          <div>
                            <label className="block text-[11px] font-semibold text-slate-600 mb-1">
                              Jarak Atas ke Tanda Tangan (mm)
                            </label>
                            <input
                              type="number"
                              min={0}
                              max={30}
                              step={0.5}
                              value={resolvedPrintPage.signatureTopGap}
                              onChange={(e) => updatePrintPageField('signatureTopGap', e.target.value)}
                              className="w-full px-2.5 py-1.5 text-xs font-mono tabular-nums font-semibold border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500"
                            />
                            <span className="block text-[10px] text-slate-400 mt-0.5">
                              Jarak dari kotak catatan ke baris Orang Tua &amp; Wali Kelas
                            </span>
                          </div>
                          <div>
                            <label className="block text-[11px] font-semibold text-slate-600 mb-1">
                              Tinggi Ruang Tanda Tangan (mm)
                            </label>
                            <input
                              type="number"
                              min={3}
                              max={35}
                              step={0.5}
                              value={resolvedPrintPage.signatureSpace}
                              onChange={(e) => updatePrintPageField('signatureSpace', e.target.value)}
                              className="w-full px-2.5 py-1.5 text-xs font-mono tabular-nums font-semibold border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500"
                            />
                            <span className="block text-[10px] text-slate-400 mt-0.5">
                              Ruang kosong ttd Orang Tua, Wali Kelas &amp; Kepala Sekolah
                            </span>
                          </div>
                          <div>
                            <label className="block text-[11px] font-semibold text-slate-600 mb-1">
                              Jarak ke Kepala Sekolah (mm)
                            </label>
                            <input
                              type="number"
                              min={0}
                              max={30}
                              step={0.5}
                              value={resolvedPrintPage.principalTopGap}
                              onChange={(e) => updatePrintPageField('principalTopGap', e.target.value)}
                              className="w-full px-2.5 py-1.5 text-xs font-mono tabular-nums font-semibold border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500"
                            />
                            <span className="block text-[10px] text-slate-400 mt-0.5">
                              Jarak dari baris Orang Tua / Wali Kelas ke Kepala Sekolah
                            </span>
                          </div>
                        </div>
                      </div>

                      {/* 4. Jarak Identitas Siswa */}
                      <div className="lg:col-span-2 bg-white border border-slate-200 rounded-xl p-3.5 space-y-2.5">
                        <div className="text-xs font-bold text-slate-900">
                          4. Jarak Identitas Siswa
                        </div>
                        <div className="grid grid-cols-1 sm:grid-cols-3 gap-2">
                          <div>
                            <label className="block text-[11px] font-semibold text-slate-600 mb-1">
                              Posisi Kolom Kanan / Lebar Kiri (%)
                            </label>
                            <input
                              type="number"
                              min={35}
                              max={70}
                              step={1}
                              value={resolvedPrintPage.identityLeftWidth}
                              onChange={(e) => updatePrintPageField('identityLeftWidth', e.target.value)}
                              className="w-full px-2.5 py-1.5 text-xs font-mono tabular-nums font-semibold border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500"
                            />
                            <span className="block text-[10px] text-slate-400 mt-0.5">
                              Kecilkan untuk mendekatkan Kelas ke Nama
                            </span>
                          </div>
                          <div>
                            <label className="block text-[11px] font-semibold text-slate-600 mb-1">
                              Jarak Antar Baris Identitas (mm)
                            </label>
                            <input
                              type="number"
                              min={0}
                              max={10}
                              step={0.1}
                              value={resolvedPrintPage.identityRowGap}
                              onChange={(e) => updatePrintPageField('identityRowGap', e.target.value)}
                              className="w-full px-2.5 py-1.5 text-xs font-mono tabular-nums font-semibold border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500"
                            />
                            <span className="block text-[10px] text-slate-400 mt-0.5">
                              Jarak vertikal Nama, NIS, dan Wali Kelas
                            </span>
                          </div>
                          <div>
                            <label className="block text-[11px] font-semibold text-slate-600 mb-1">
                              Jarak Identitas ke Tabel (mm)
                            </label>
                            <input
                              type="number"
                              min={0}
                              max={25}
                              step={0.5}
                              value={resolvedPrintPage.identityToTableGap}
                              onChange={(e) => updatePrintPageField('identityToTableGap', e.target.value)}
                              className="w-full px-2.5 py-1.5 text-xs font-mono tabular-nums font-semibold border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500"
                            />
                            <span className="block text-[10px] text-slate-400 mt-0.5">
                              Jarak kotak identitas ke tabel nilai STS
                            </span>
                          </div>
                        </div>
                      </div>

                      {/* 5. Jarak Tabel Nilai ke Ketidakhadiran & Catatan Wali Kelas */}
                      <div className="lg:col-span-2 bg-white border border-slate-200 rounded-xl p-3.5 space-y-2.5">
                        <div className="text-xs font-bold text-slate-900">
                          5. Jarak Tabel Nilai dengan Tabel Ketidakhadiran &amp; Catatan Wali Kelas
                        </div>
                        <div className="grid grid-cols-1 sm:grid-cols-3 gap-2">
                          <div>
                            <label className="block text-[11px] font-semibold text-slate-600 mb-1">
                              Jarak Tabel ke Ketidakhadiran &amp; Catatan (mm)
                            </label>
                            <input
                              type="number"
                              min={0}
                              max={25}
                              step={0.5}
                              value={resolvedPrintPage.tableToAbsenceGap}
                              onChange={(e) => updatePrintPageField('tableToAbsenceGap', e.target.value)}
                              className="w-full px-2.5 py-1.5 text-xs font-mono tabular-nums font-semibold border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500"
                            />
                            <span className="block text-[10px] text-slate-400 mt-0.5">
                              Jarak antara tabel nilai STS dengan bagian B. Ketidakhadiran &amp; C. Catatan Wali Kelas
                            </span>
                          </div>
                        </div>
                      </div>
                    </div>
                  </div>
                )}
              </div>
            )}

            {showSettingsPanel && role !== 'siswa' && (
              <form
                onSubmit={handleSaveSettings}
                className="pt-4 border-t border-slate-100 space-y-2.5"
              >
                {settingsError && (
                  <div className="text-xs font-medium text-rose-800 bg-rose-50 border border-rose-200 rounded-lg px-3 py-2 flex items-center gap-2">
                    <AlertCircle className="w-4 h-4 shrink-0" />
                    <span>{settingsError}</span>
                  </div>
                )}
                {settingsNotice && (
                  <div className="text-xs font-medium text-emerald-800 bg-emerald-50 border border-emerald-200 rounded-lg px-3 py-2 flex items-center gap-2">
                    <CheckCircle2 className="w-4 h-4 shrink-0" />
                    <span>{settingsNotice}</span>
                  </div>
                )}

                {/* Upload Logo Kiri & Logo Kanan (Terpisah) */}
                <div className="grid grid-cols-1 md:grid-cols-2 gap-2">
                  {/* Logo Kiri */}
                  <div className="border border-slate-200 rounded-xl p-3.5 bg-slate-50/60 space-y-2.5">
                    <div className="flex items-center justify-between gap-2">
                      <span className="text-xs font-bold text-slate-800">
                        Logo Kiri Kop Surat
                      </span>
                      {settingsDraft.logoLeft && (
                        <button
                          type="button"
                          onClick={() =>
                            setSettingsDraft((p) => ({ ...p, logoLeft: '' }))
                          }
                          className="inline-flex items-center gap-1 text-[11px] font-semibold text-rose-600 hover:text-rose-700 cursor-pointer"
                        >
                          <Trash2 className="w-3 h-3" />
                          Hapus Logo
                        </button>
                      )}
                    </div>
                    <div className="flex items-center gap-2">
                      <div className="w-16 h-16 rounded-lg border border-slate-300 bg-white flex items-center justify-center overflow-hidden shrink-0">
                        {settingsDraft.logoLeft ? (
                          <img
                            src={settingsDraft.logoLeft}
                            alt="Preview Logo Kiri"
                            className="w-full h-full object-contain p-1"
                          />
                        ) : (
                          <span className="text-[10px] text-slate-400 text-center px-1">
                            Belum ada logo
                          </span>
                        )}
                      </div>
                      <div className="space-y-1.5">
                        <input
                          ref={leftLogoInputRef}
                          type="file"
                          accept="image/png,image/jpeg,image/webp,image/gif"
                          onChange={(e) => handleLogoUpload('logoLeft', e)}
                          aria-label="Upload Gambar Logo Kiri"
                          className="hidden"
                        />
                        <button
                          type="button"
                          onClick={() => leftLogoInputRef.current?.click()}
                          className="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-emerald-800 bg-white hover:bg-emerald-50 border border-emerald-300 rounded-lg cursor-pointer"
                        >
                          <ImagePlus className="w-3.5 h-3.5" />
                          Pilih Gambar Logo Kiri
                        </button>
                        <p className="text-[11px] text-slate-500">
                          Format PNG / JPG / WEBP (maks. 3 MB).
                        </p>
                      </div>
                    </div>
                  </div>

                  {/* Logo Kanan */}
                  <div className="border border-slate-200 rounded-xl p-3.5 bg-slate-50/60 space-y-2.5">
                    <div className="flex items-center justify-between gap-2">
                      <span className="text-xs font-bold text-slate-800">
                        Logo Kanan Kop Surat
                      </span>
                      {settingsDraft.logoRight && (
                        <button
                          type="button"
                          onClick={() =>
                            setSettingsDraft((p) => ({ ...p, logoRight: '' }))
                          }
                          className="inline-flex items-center gap-1 text-[11px] font-semibold text-rose-600 hover:text-rose-700 cursor-pointer"
                        >
                          <Trash2 className="w-3 h-3" />
                          Hapus Logo
                        </button>
                      )}
                    </div>
                    <div className="flex items-center gap-2">
                      <div className="w-16 h-16 rounded-lg border border-slate-300 bg-white flex items-center justify-center overflow-hidden shrink-0">
                        {settingsDraft.logoRight ? (
                          <img
                            src={settingsDraft.logoRight}
                            alt="Preview Logo Kanan"
                            className="w-full h-full object-contain p-1"
                          />
                        ) : (
                          <span className="text-[10px] text-slate-400 text-center px-1">
                            Belum ada logo
                          </span>
                        )}
                      </div>
                      <div className="space-y-1.5">
                        <input
                          ref={rightLogoInputRef}
                          type="file"
                          accept="image/png,image/jpeg,image/webp,image/gif"
                          onChange={(e) => handleLogoUpload('logoRight', e)}
                          aria-label="Upload Gambar Logo Kanan"
                          className="hidden"
                        />
                        <button
                          type="button"
                          onClick={() => rightLogoInputRef.current?.click()}
                          className="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-emerald-800 bg-white hover:bg-emerald-50 border border-emerald-300 rounded-lg cursor-pointer"
                        >
                          <ImagePlus className="w-3.5 h-3.5" />
                          Pilih Gambar Logo Kanan
                        </button>
                        <p className="text-[11px] text-slate-500">
                          Format PNG / JPG / WEBP (maks. 3 MB).
                        </p>
                      </div>
                    </div>
                  </div>
                </div>

                {/* Baris 1 - 8 Kop Surat & Bawah Kop */}
                <div className="border border-slate-200 rounded-xl p-2.5 bg-slate-50/40 space-y-2">
                  <div className="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 pb-2.5">
                    <div>
                      <h4 className="text-xs font-bold text-slate-900">
                        Susunan Teks Kop Surat (Baris 1–6) &amp; Bawah Kop (Baris 7–8)
                      </h4>
                      <p className="text-[11px] text-slate-500">
                        Atur isi teks, gaya font (Tebal, Miring, Normal), ukuran font (px), serta jarak bawah tiap baris (mm).
                      </p>
                    </div>
                    <button
                      type="button"
                      onClick={handleResetKopDefaults}
                      className="inline-flex items-center gap-1.5 px-2.5 py-1 text-[11px] font-semibold text-slate-700 bg-white hover:bg-slate-100 border border-slate-300 rounded-lg cursor-pointer whitespace-nowrap"
                    >
                      <RotateCcw className="w-3 h-3" />
                      Reset Default Kop
                    </button>
                  </div>

                  <div className="space-y-2.5">
                    {(
                      [
                        { key: 'line1', label: 'Baris 1', defaultSpacing: 0.5, spacingHint: 'Jarak dari Baris 1 ke Baris 2 (mm)' },
                        { key: 'line2', label: 'Baris 2', defaultSpacing: 0.5, spacingHint: 'Jarak dari Baris 2 ke Baris 3 (mm)' },
                        { key: 'line3', label: 'Baris 3', defaultSpacing: 0.5, spacingHint: 'Jarak dari Baris 3 ke Baris 4 (mm)' },
                        { key: 'line4', label: 'Baris 4 (Kiri & Kanan)', split: true, defaultSpacing: 0.5, spacingHint: 'Jarak dari Baris 4 ke Baris 5 (mm)' },
                        { key: 'line5', label: 'Baris 5', defaultSpacing: 0.5, spacingHint: 'Jarak dari Baris 5 ke Baris 6 (mm)' },
                        { key: 'line6', label: 'Baris 6', defaultSpacing: 1.8, spacingHint: 'Jarak dari Baris 6 ke garis ganda kop (mm)' },
                        { key: 'line7', label: 'Baris 7 (Bawah Kop)', dividerBefore: true, defaultSpacing: 0.6, spacingHint: 'Jarak dari Baris 7 ke Baris 8 (mm)' },
                        { key: 'line8', label: 'Baris 8 (Bawah Kop)', defaultSpacing: 2.6, spacingHint: 'Jarak dari Baris 8 ke kotak identitas siswa (mm)' },
                      ] as Array<{
                        key: keyof StsKopLines;
                        label: string;
                        split?: boolean;
                        dividerBefore?: boolean;
                        defaultSpacing: number;
                        spacingHint: string;
                      }>
                    ).map((item) => {
                      const line = resolvedKop[item.key];
                      const isNormal =
                        line.fontWeight === 'normal' && line.fontStyle === 'normal';
                      return (
                        <div key={item.key} className="space-y-2">
                          {item.dividerBefore && (
                            <div className="pt-2 border-t border-dashed border-slate-300 text-[11px] font-bold uppercase tracking-wider text-emerald-800">
                              Bawah Kop (Judul Laporan)
                            </div>
                          )}
                          <div className="grid grid-cols-1 lg:grid-cols-12 gap-2 items-center bg-white border border-slate-200 rounded-lg p-2.5">
                            <div className="lg:col-span-2 text-xs font-semibold text-slate-700">
                              {item.label}
                            </div>

                            {item.split ? (
                              <div className="lg:col-span-5 grid grid-cols-1 sm:grid-cols-2 gap-2">
                                <input
                                  type="text"
                                  value={line.text}
                                  onChange={(e) =>
                                    updateKopLine(item.key, { text: e.target.value })
                                  }
                                  placeholder="Kiri (contoh: NPSN: ...)"
                                  aria-label="Baris 4 Kiri"
                                  className="w-full px-2.5 py-1.5 text-xs border border-slate-300 rounded-md focus:outline-none focus:ring-2 focus:ring-emerald-500"
                                />
                                <input
                                  type="text"
                                  value={line.secondaryText ?? ''}
                                  onChange={(e) =>
                                    updateKopLine(item.key, {
                                      secondaryText: e.target.value,
                                    })
                                  }
                                  placeholder="Kanan (contoh: NSS: ...)"
                                  aria-label="Baris 4 Kanan"
                                  className="w-full px-2.5 py-1.5 text-xs border border-slate-300 rounded-md focus:outline-none focus:ring-2 focus:ring-emerald-500"
                                />
                              </div>
                            ) : (
                              <div className="lg:col-span-5">
                                <input
                                  type="text"
                                  value={line.text}
                                  onChange={(e) =>
                                    updateKopLine(item.key, { text: e.target.value })
                                  }
                                  aria-label={item.label}
                                  className="w-full px-2.5 py-1.5 text-xs border border-slate-300 rounded-md focus:outline-none focus:ring-2 focus:ring-emerald-500"
                                />
                              </div>
                            )}

                            <div className="lg:col-span-5 flex flex-wrap items-center justify-end gap-1.5">
                              <button
                                type="button"
                                onClick={() =>
                                  updateKopLine(item.key, {
                                    fontWeight:
                                      line.fontWeight === 'bold' ? 'normal' : 'bold',
                                  })
                                }
                                title="Font Tebal (Bold)"
                                className={`inline-flex items-center gap-1 px-2 py-1 text-[11px] font-bold rounded-md border cursor-pointer transition-colors ${
                                  line.fontWeight === 'bold'
                                    ? 'bg-emerald-600 text-white border-emerald-600'
                                    : 'bg-white text-slate-700 border-slate-300 hover:bg-slate-50'
                                }`}
                              >
                                <Bold className="w-3 h-3" />
                                Tebal
                              </button>
                              <button
                                type="button"
                                onClick={() =>
                                  updateKopLine(item.key, {
                                    fontStyle:
                                      line.fontStyle === 'italic' ? 'normal' : 'italic',
                                  })
                                }
                                title="Font Miring (Italic)"
                                className={`inline-flex items-center gap-1 px-2 py-1 text-[11px] font-semibold italic rounded-md border cursor-pointer transition-colors ${
                                  line.fontStyle === 'italic'
                                    ? 'bg-emerald-600 text-white border-emerald-600'
                                    : 'bg-white text-slate-700 border-slate-300 hover:bg-slate-50'
                                }`}
                              >
                                <Italic className="w-3 h-3" />
                                Miring
                              </button>
                              <button
                                type="button"
                                onClick={() =>
                                  updateKopLine(item.key, {
                                    fontWeight: 'normal',
                                    fontStyle: 'normal',
                                  })
                                }
                                title="Font Normal"
                                className={`px-2 py-1 text-[11px] font-medium rounded-md border cursor-pointer transition-colors ${
                                  isNormal
                                    ? 'bg-indigo-600 text-white border-indigo-600'
                                    : 'bg-white text-slate-700 border-slate-300 hover:bg-slate-50'
                                }`}
                              >
                                Normal
                              </button>
                              <div className="inline-flex items-center gap-1 border border-slate-300 rounded-md px-1.5 py-0.5 bg-slate-50">
                                <input
                                  type="number"
                                  min={8}
                                  max={36}
                                  value={line.fontSize}
                                  onChange={(e) => {
                                    const nextSize = Math.max(
                                      8,
                                      Math.min(36, Math.round(Number(e.target.value) || 12))
                                    );
                                    updateKopLine(item.key, { fontSize: nextSize });
                                  }}
                                  aria-label={`Ukuran font ${item.label}`}
                                  className="w-10 text-center font-mono tabular-nums text-xs font-semibold bg-transparent text-slate-800 focus:outline-none"
                                />
                                <span className="text-[10px] font-mono text-slate-500">
                                  px
                                </span>
                              </div>
                              <div
                                title={item.spacingHint}
                                className="inline-flex items-center gap-1 border border-indigo-200 rounded-md px-1.5 py-0.5 bg-indigo-50/70"
                              >
                                <span className="text-[10px] font-semibold text-indigo-700">
                                  Jarak
                                </span>
                                <input
                                  type="number"
                                  min={0}
                                  max={25}
                                  step={0.1}
                                  value={line.spacingAfter ?? item.defaultSpacing}
                                  onChange={(e) => {
                                    const raw = Number(e.target.value);
                                    const nextSpacing = Number.isFinite(raw)
                                      ? Math.max(0, Math.min(25, Math.round(raw * 10) / 10))
                                      : item.defaultSpacing;
                                    updateKopLine(item.key, { spacingAfter: nextSpacing });
                                  }}
                                  aria-label={`Jarak bawah ${item.label} (mm)`}
                                  className="w-11 text-center font-mono tabular-nums text-xs font-semibold bg-transparent text-slate-900 focus:outline-none"
                                />
                                <span className="text-[10px] font-mono text-indigo-600">
                                  mm
                                </span>
                              </div>
                            </div>
                          </div>
                        </div>
                      );
                    })}
                  </div>
                </div>

                {/* Opsi Tampilkan / Sembunyikan KKM & Deskripsi */}
                <div className="border border-slate-200 rounded-xl p-2.5 bg-slate-50/40 space-y-2">
                  <h4 className="text-xs font-bold text-slate-900">
                    Opsi Tampilkan / Sembunyikan Kolom KKM &amp; Deskripsi Capaian Kompetensi
                  </h4>
                  <div className="flex flex-wrap items-center gap-6">
                    <label className="inline-flex items-center gap-2 text-xs font-semibold text-slate-700 cursor-pointer">
                      <input
                        type="checkbox"
                        checked={settingsDraft.showKkm !== false}
                        onChange={(e) =>
                          setSettingsDraft((p) => ({ ...p, showKkm: e.target.checked }))
                        }
                        className="w-4 h-4 accent-emerald-600 rounded border-slate-300 cursor-pointer"
                      />
                      Tampilkan Tabel KKM
                    </label>
                    <label className="inline-flex items-center gap-2 text-xs font-semibold text-slate-700 cursor-pointer">
                      <input
                        type="checkbox"
                        checked={settingsDraft.showDescription !== false}
                        onChange={(e) =>
                          setSettingsDraft((p) => ({ ...p, showDescription: e.target.checked }))
                        }
                        className="w-4 h-4 accent-emerald-600 rounded border-slate-300 cursor-pointer"
                      />
                      Tampilkan Tabel Deskripsi
                    </label>
                  </div>
                </div>

                {/* Tempat, Tanggal, Kepala Sekolah */}
                <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-2">
                  <div>
                    <label className="block text-xs font-semibold text-slate-700 mb-1">
                      Kota / Tempat Tanda Tangan
                    </label>
                    <input
                      type="text"
                      value={settingsDraft.city}
                      onChange={(e) =>
                        setSettingsDraft((p) => ({ ...p, city: e.target.value }))
                      }
                      className="w-full px-3 py-1.5 text-xs border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-emerald-500"
                    />
                  </div>
                  <div>
                    <label className="block text-xs font-semibold text-slate-700 mb-1">
                      Tanggal Pembagian Rapor
                    </label>
                    <input
                      type="date"
                      value={settingsDraft.reportDate}
                      onChange={(e) =>
                        setSettingsDraft((p) => ({ ...p, reportDate: e.target.value }))
                      }
                      className="w-full px-3 py-1.5 text-xs font-mono border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-emerald-500"
                    />
                  </div>
                  <div>
                    <label className="block text-xs font-semibold text-slate-700 mb-1">
                      Nama Kepala Sekolah
                    </label>
                    <input
                      type="text"
                      value={settingsDraft.principalName}
                      onChange={(e) =>
                        setSettingsDraft((p) => ({ ...p, principalName: e.target.value }))
                      }
                      className="w-full px-3 py-1.5 text-xs border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-emerald-500"
                    />
                  </div>
                  <div>
                    <label className="block text-xs font-semibold text-slate-700 mb-1">
                      NIP Kepala Sekolah
                    </label>
                    <input
                      type="text"
                      value={settingsDraft.principalNip}
                      onChange={(e) =>
                        setSettingsDraft((p) => ({ ...p, principalNip: e.target.value }))
                      }
                      className="w-full px-3 py-1.5 text-xs font-mono border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-emerald-500"
                    />
                  </div>
                </div>
                <div className="flex justify-end">
                  <button
                    type="submit"
                    disabled={settingsSaving}
                    className="inline-flex items-center gap-1.5 px-4 py-1.5 text-xs font-semibold text-white bg-emerald-600 hover:bg-emerald-700 disabled:opacity-50 rounded-lg cursor-pointer"
                  >
                    <Save className="w-3.5 h-3.5" />
                    {settingsSaving ? 'Menyimpan...' : 'Simpan Pengaturan Rapor'}
                  </button>
                </div>
              </form>
            )}
            </div>
          </div>

          {/* Lembar Rapor STS Siap Cetak */}
          {studentsToPrint.length === 0 ? (
            <div className="bg-gradient-to-br from-violet-50/70 via-white to-fuchsia-50/60 border border-dashed border-violet-300 rounded-xl p-6 text-center text-sm text-slate-600 space-y-2">
              <div className="w-14 h-14 rounded-xl bg-violet-100 text-violet-600 flex items-center justify-center mx-auto">
                <FileText className="w-7 h-7" />
              </div>
              <p className="font-semibold text-slate-800">Belum ada siswa aktif pada kelas ini untuk dicetak Rapor STS-nya.</p>
            </div>
          ) : (
            <div className="rounded-xl bg-gradient-to-br from-slate-100 via-violet-50/60 to-indigo-50/70 border border-violet-200/70 p-2.5 sm:p-7 shadow-inner print:bg-transparent print:bg-none print:border-0 print:rounded-none print:p-0 print:shadow-none space-y-2.5 print:space-y-0">
              <div className="print:hidden flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-violet-200/70">
                <div className="inline-flex items-center gap-2 text-xs font-bold text-slate-800">
                  <span className="w-7 h-7 rounded-lg bg-gradient-to-br from-violet-600 to-fuchsia-600 text-white flex items-center justify-center shadow-xs">
                    <Eye className="w-3.5 h-3.5" />
                  </span>
                  <span>Pratinjau Resmi Lembar Rapor STS</span>
                </div>
                <span className="text-[11px] font-semibold text-violet-700 font-mono tabular-nums">
                  {studentsToPrint.length} Lembar · {paperSize} ({paperSize === 'F4' ? '215×330 mm' : '210×297 mm'})
                </span>
              </div>
              <div className="space-y-8 print:space-y-0 overflow-x-auto pb-2 print:overflow-visible print:pb-0">
              {studentsToPrint.map((stu, sheetIdx) => {
                const subjectRows = activeKeySubjects.map((keyItem) => {
                  const found = findScoreRecordForKey(stu.id, keyItem);
                  const tp1 = found?.tp1 ?? null;
                  const tp2 = found?.tp2 ?? null;
                  const tp3 = found?.tp3 ?? null;
                  const kkm = found?.kkm ?? 75;
                  const score = found?.score ?? null;
                  const competencyNote = found?.competencyNote ?? '';
                  return {
                    subject: keyItem.label,
                    tp1,
                    tp2,
                    tp3,
                    kkm,
                    score,
                    competencyNote,
                  };
                });

                const attId = `${effectiveClassId}__${selectedAcademicYear}__${selectedSemester}__${stu.id}`;
                const attRec = stsAttendance.find((a) => a.id === attId);
                const daily = dailyAbsenceSummaryMap[stu.id] || {
                  sakit: 0,
                  izin: 0,
                  alpha: 0,
                };
                const sakitCount = attRec ? attRec.sakit : daily.sakit;
                const izinCount = attRec ? attRec.izin : daily.izin;
                const alphaCount = attRec ? attRec.alpha : daily.alpha;
                const homeroomNote =
                  attRec?.homeroomNote ||
                  'Terus semangat belajar, jaga kedisiplinan, dan tingkatkan keaktifan dalam setiap pembelajaran.';

                const toPdfPt = (px: number) =>
                  `${Math.max(6, Math.round(px * 0.75 * 100) / 100)}pt`;
                const showKkm = settingsDraft.showKkm !== false;
                const showDescription = settingsDraft.showDescription !== false;

                return (
                  <article
                    key={stu.id}
                    style={{
                      fontFamily: 'Arial, Helvetica, sans-serif',
                      paddingTop: `${resolvedPrintPage.marginTop}mm`,
                      paddingBottom: `${resolvedPrintPage.marginBottom}mm`,
                      paddingLeft: `${resolvedPrintPage.marginLeft}mm`,
                      paddingRight: `${resolvedPrintPage.marginRight}mm`,
                    }}
                    className={`sts-print-sheet shrink-0 box-border mx-auto bg-white border border-slate-300 rounded-2xl print:rounded-none print:border-0 print:!p-0 shadow-sm print:shadow-none text-black print:w-full print:max-w-none print:min-h-0 ${
                      paperSize === 'F4'
                        ? 'w-[215mm] min-w-[215mm] max-w-[215mm] min-h-[330mm]'
                        : 'w-[210mm] min-w-[210mm] max-w-[210mm] min-h-[297mm]'
                    } ${sheetIdx < studentsToPrint.length - 1 ? 'print:break-after-page' : ''}`}
                  >
                    {/* 1. Kop Sekolah (Logo Kiri, Baris 1-6 Tengah, Logo Kanan) */}
                    <header style={{ marginBottom: `${resolvedPrintPage.kopToTitleGap}mm` }}>
                      <div className="flex items-center justify-between gap-[3.5mm]">
                        <div className="w-[19mm] h-[19mm] shrink-0 flex items-center justify-center">
                          {settingsDraft.logoLeft && (
                            <img
                              src={settingsDraft.logoLeft}
                              alt="Logo Kiri"
                              className="max-w-[19mm] max-h-[19mm] w-auto h-auto object-contain"
                            />
                          )}
                        </div>

                        <div className="flex-1 text-center text-black leading-[1.22]">
                          <div
                            style={{
                              fontSize: toPdfPt(resolvedKop.line1.fontSize),
                              marginBottom: `${resolvedKop.line1.spacingAfter ?? 0.5}mm`,
                            }}
                            className={`leading-[1.22] ${
                              resolvedKop.line1.fontWeight === 'bold'
                                ? 'font-bold'
                                : 'font-normal'
                            } ${
                              resolvedKop.line1.fontStyle === 'italic'
                                ? 'italic'
                                : 'not-italic'
                            }`}
                          >
                            {resolvedKop.line1.text}
                          </div>
                          <div
                            style={{
                              fontSize: toPdfPt(resolvedKop.line2.fontSize),
                              marginBottom: `${resolvedKop.line2.spacingAfter ?? 0.5}mm`,
                            }}
                            className={`leading-[1.22] ${
                              resolvedKop.line2.fontWeight === 'bold'
                                ? 'font-bold'
                                : 'font-normal'
                            } ${
                              resolvedKop.line2.fontStyle === 'italic'
                                ? 'italic'
                                : 'not-italic'
                            }`}
                          >
                            {resolvedKop.line2.text}
                          </div>
                          <div
                            style={{
                              fontSize: toPdfPt(resolvedKop.line3.fontSize),
                              marginBottom: `${resolvedKop.line3.spacingAfter ?? 0.5}mm`,
                            }}
                            className={`leading-[1.22] ${
                              resolvedKop.line3.fontWeight === 'bold'
                                ? 'font-bold'
                                : 'font-normal'
                            } ${
                              resolvedKop.line3.fontStyle === 'italic'
                                ? 'italic'
                                : 'not-italic'
                            }`}
                          >
                            {resolvedKop.line3.text}
                          </div>
                          {(resolvedKop.line4.text || resolvedKop.line4.secondaryText) && (
                            <div
                              style={{
                                fontSize: toPdfPt(resolvedKop.line4.fontSize),
                                marginBottom: `${resolvedKop.line4.spacingAfter ?? 0.5}mm`,
                              }}
                              className={`flex items-center justify-between gap-4 w-full max-w-[108mm] mx-auto leading-[1.22] ${
                                resolvedKop.line4.fontWeight === 'bold'
                                  ? 'font-bold'
                                  : 'font-normal'
                              } ${
                                resolvedKop.line4.fontStyle === 'italic'
                                  ? 'italic'
                                  : 'not-italic'
                              }`}
                            >
                              <span>{resolvedKop.line4.text}</span>
                              <span>{resolvedKop.line4.secondaryText}</span>
                            </div>
                          )}
                          <div
                            style={{
                              fontSize: toPdfPt(resolvedKop.line5.fontSize),
                              marginBottom: `${resolvedKop.line5.spacingAfter ?? 0.5}mm`,
                            }}
                            className={`leading-[1.22] ${
                              resolvedKop.line5.fontWeight === 'bold'
                                ? 'font-bold'
                                : 'font-normal'
                            } ${
                              resolvedKop.line5.fontStyle === 'italic'
                                ? 'italic'
                                : 'not-italic'
                            }`}
                          >
                            {resolvedKop.line5.text}
                          </div>
                          <div
                            style={{ fontSize: toPdfPt(resolvedKop.line6.fontSize) }}
                            className={`leading-[1.22] ${
                              resolvedKop.line6.fontWeight === 'bold'
                                ? 'font-bold'
                                : 'font-normal'
                            } ${
                              resolvedKop.line6.fontStyle === 'italic'
                                ? 'italic'
                                : 'not-italic'
                            }`}
                          >
                            {resolvedKop.line6.text}
                          </div>
                        </div>

                        <div className="w-[19mm] h-[19mm] shrink-0 flex items-center justify-center">
                          {settingsDraft.logoRight && (
                            <img
                              src={settingsDraft.logoRight}
                              alt="Logo Kanan"
                              className="max-w-[19mm] max-h-[19mm] w-auto h-auto object-contain"
                            />
                          )}
                        </div>
                      </div>

                      {/* Garis Ganda Kop */}
                      <div style={{ marginTop: `${resolvedKop.line6.spacingAfter ?? 1.8}mm` }}>
                        <div className="border-t-[0.75mm] border-black" />
                        <div className="mt-[0.65mm] border-t-[0.25mm] border-black" />
                      </div>
                    </header>

                    {/* 2. Bawah Kop (Baris 7 & Baris 8) */}
                    <div
                      style={{ marginBottom: `${resolvedKop.line8.spacingAfter ?? 2.6}mm` }}
                      className="text-center leading-[1.22] text-black"
                    >
                      <div
                        style={{
                          fontSize: toPdfPt(resolvedKop.line7.fontSize),
                          marginBottom: `${resolvedKop.line7.spacingAfter ?? 0.6}mm`,
                        }}
                        className={`leading-[1.22] ${
                          resolvedKop.line7.fontWeight === 'bold'
                            ? 'font-bold'
                            : 'font-normal'
                        } ${
                          resolvedKop.line7.fontStyle === 'italic'
                            ? 'italic'
                            : 'not-italic'
                        }`}
                      >
                        {resolvedKop.line7.text}
                      </div>
                      <div
                        style={{ fontSize: toPdfPt(resolvedKop.line8.fontSize) }}
                        className={`leading-[1.22] ${
                          resolvedKop.line8.fontWeight === 'bold'
                            ? 'font-bold'
                            : 'font-normal'
                        } ${
                          resolvedKop.line8.fontStyle === 'italic'
                            ? 'italic'
                            : 'not-italic'
                        }`}
                      >
                        {resolvedKop.line8.text}
                      </div>
                    </div>

                    {/* 3. Identitas Siswa (2 kolom sejajar dengan tanda titik dua) */}
                    <section
                      style={{
                        fontSize: `${resolvedPrintPage.identityFontSize}pt`,
                        gridTemplateColumns: `${resolvedPrintPage.identityLeftWidth}fr ${100 - resolvedPrintPage.identityLeftWidth}fr`,
                        columnGap: '2mm',
                        rowGap: `${resolvedPrintPage.identityRowGap}mm`,
                        marginBottom: `${resolvedPrintPage.identityToTableGap}mm`,
                      }}
                      className="grid border border-black rounded-[1.5mm] px-[3.2mm] py-[2.2mm] bg-white text-black leading-[1.22]"
                    >
                      <div className="flex items-start min-w-0">
                        <span className="w-[31mm] shrink-0 font-normal text-black">Nama Peserta Didik</span>
                        <span className="w-[2.5mm] shrink-0 font-normal text-black">:</span>
                        <span className="flex-1 font-bold text-black text-left break-words">{stu.name}</span>
                      </div>
                      <div className="flex items-start min-w-0">
                        <span className="w-[26mm] shrink-0 font-normal text-black">Kelas</span>
                        <span className="w-[2.5mm] shrink-0 font-normal text-black">:</span>
                        <span className="flex-1 font-normal text-black text-left break-words">
                          {currentClass?.name || '—'} ({currentClass?.gradeLevel || '—'})
                        </span>
                      </div>
                      <div className="flex items-start min-w-0">
                        <span className="w-[31mm] shrink-0 font-normal text-black">NIS / NISN</span>
                        <span className="w-[2.5mm] shrink-0 font-normal text-black">:</span>
                        <span className="flex-1 font-normal text-black text-left">
                          {stu.nisn ? `${stu.nis} / ${stu.nisn}` : stu.nis}
                        </span>
                      </div>
                      <div className="flex items-start min-w-0">
                        <span className="w-[26mm] shrink-0 font-normal text-black">Semester</span>
                        <span className="w-[2.5mm] shrink-0 font-normal text-black">:</span>
                        <span className="flex-1 font-normal text-black text-left">
                          {selectedSemester}
                        </span>
                      </div>
                      <div className="flex items-start min-w-0">
                        <span className="w-[31mm] shrink-0 font-normal text-black">Wali Kelas</span>
                        <span className="w-[2.5mm] shrink-0 font-normal text-black">:</span>
                        <span className="flex-1 font-bold text-black text-left break-words">
                          {resolvedHomeroomTeacher.name}
                        </span>
                      </div>
                      <div className="flex items-start min-w-0">
                        <span className="w-[26mm] shrink-0 font-normal text-black">Tahun Pelajaran</span>
                        <span className="w-[2.5mm] shrink-0 font-normal text-black">:</span>
                        <span className="flex-1 font-normal text-black text-left">
                          {selectedAcademicYear}
                        </span>
                      </div>
                    </section>

                    {/* 4. A. Capaian Nilai Akademik */}
                    <section style={{ marginBottom: `${resolvedPrintPage.tableToAbsenceGap}mm` }}>
                      <h4
                        style={{
                          fontSize: `${resolvedPrintPage.tableFontSize}pt`,
                          fontFamily: 'Arial, Helvetica, sans-serif',
                        }}
                        className="font-bold uppercase text-black mb-[2mm] leading-tight"
                      >
                        A. CAPAIAN NILAI SUMATIF TENGAH SEMESTER (STS)
                      </h4>
                      <table
                        style={{ fontSize: `${resolvedPrintPage.tableFontSize}pt` }}
                        className="w-full table-fixed border-collapse border border-black text-black leading-[1.22]"
                      >
                        <colgroup>
                          <col className="w-[8mm]" />
                          <col className={showDescription ? 'w-[46mm]' : ''} />
                          {showKkm && <col className="w-[11.5mm]" />}
                          <col className="w-[10mm]" />
                          <col className="w-[10mm]" />
                          <col className="w-[10mm]" />
                          <col className="w-[10.5mm]" />
                          {showDescription && <col />}
                        </colgroup>
                        <thead>
                          <tr className="bg-[#f3f4f6] text-black font-bold">
                            <th className="border border-black py-[1.15mm] px-[1.3mm] text-center font-bold">
                              No
                            </th>
                            <th className="border border-black py-[1.15mm] px-[1.3mm] text-center font-bold">
                              Mata Pelajaran
                            </th>
                            {showKkm && (
                              <th className="border border-black py-[1.15mm] px-[1.3mm] text-center font-bold">
                                KKM
                              </th>
                            )}
                            <th className="border border-black py-[1.15mm] px-[1.3mm] text-center font-bold">
                              TP1
                            </th>
                            <th className="border border-black py-[1.15mm] px-[1.3mm] text-center font-bold">
                              TP2
                            </th>
                            <th className="border border-black py-[1.15mm] px-[1.3mm] text-center font-bold">
                              TP3
                            </th>
                            <th className="border border-black py-[1.15mm] px-[1.3mm] text-center font-bold">
                              STS
                            </th>
                            {showDescription && (
                              <th className="border border-black py-[1.15mm] px-[1.3mm] text-center font-bold">
                                Deskripsi Capaian Kompetensi
                              </th>
                            )}
                          </tr>
                        </thead>
                        <tbody>
                          {subjectRows.map((row, idx) => (
                            <tr key={row.subject}>
                              <td className="border border-black py-[1.15mm] px-[1.3mm] text-center font-normal text-black align-middle">
                                {idx + 1}
                              </td>
                              <td className="border border-black py-[1.15mm] px-[1.3mm] text-left font-normal text-black align-middle break-words">
                                {row.subject}
                              </td>
                              {showKkm && (
                                <td className="border border-black py-[1.15mm] px-[1.3mm] text-center font-normal text-black align-middle">
                                  {row.kkm}
                                </td>
                              )}
                              <td className="border border-black py-[1.15mm] px-[1.3mm] text-center font-normal text-black align-middle">
                                {row.tp1 !== null ? row.tp1 : '—'}
                              </td>
                              <td className="border border-black py-[1.15mm] px-[1.3mm] text-center font-normal text-black align-middle">
                                {row.tp2 !== null ? row.tp2 : '—'}
                              </td>
                              <td className="border border-black py-[1.15mm] px-[1.3mm] text-center font-normal text-black align-middle">
                                {row.tp3 !== null ? row.tp3 : '—'}
                              </td>
                              <td className="border border-black py-[1.15mm] px-[1.3mm] text-center font-normal text-black align-middle">
                                {row.score !== null ? row.score : '—'}
                              </td>
                              {showDescription && (
                                <td className="border border-black py-[1.15mm] px-[1.3mm] text-left font-normal text-black align-middle break-words">
                                  {row.competencyNote.trim() ? row.competencyNote : '—'}
                                </td>
                              )}
                            </tr>
                          ))}
                        </tbody>
                      </table>
                    </section>

                    {/* 5. B. Ketidakhadiran & C. Catatan Wali Kelas */}
                    <section
                      style={{ marginBottom: `${resolvedPrintPage.signatureTopGap}mm` }}
                      className="grid grid-cols-[43%_1fr] gap-[4.5mm] items-stretch"
                    >
                      <div className="flex flex-col">
                        <h4
                          style={{
                            fontSize: `${resolvedPrintPage.tableFontSize}pt`,
                            fontFamily: 'Arial, Helvetica, sans-serif',
                          }}
                          className="font-bold uppercase text-black mb-[2mm] leading-tight"
                        >
                          B. KETIDAKHADIRAN
                        </h4>
                        <table
                          style={{ fontSize: `${resolvedPrintPage.tableFontSize}pt` }}
                          className="w-full table-fixed border-collapse border border-black text-black leading-[1.22]"
                        >
                          <colgroup>
                            <col />
                            <col className="w-[20mm]" />
                          </colgroup>
                          <tbody>
                            <tr>
                              <td className="border border-black py-[1.2mm] px-[1.6mm] text-left font-normal text-black">
                                Sakit
                              </td>
                              <td className="border border-black py-[1.2mm] px-[1.6mm] text-right font-normal text-black">
                                {sakitCount} hari
                              </td>
                            </tr>
                            <tr>
                              <td className="border border-black py-[1.2mm] px-[1.6mm] text-left font-normal text-black">
                                Izin
                              </td>
                              <td className="border border-black py-[1.2mm] px-[1.6mm] text-right font-normal text-black">
                                {izinCount} hari
                              </td>
                            </tr>
                            <tr>
                              <td className="border border-black py-[1.2mm] px-[1.6mm] text-left font-normal text-black">
                                Tanpa Keterangan (Alpha)
                              </td>
                              <td className="border border-black py-[1.2mm] px-[1.6mm] text-right font-normal text-black">
                                {alphaCount} hari
                              </td>
                            </tr>
                          </tbody>
                        </table>
                      </div>

                      <div className="flex flex-col">
                        <h4
                          style={{
                            fontSize: `${resolvedPrintPage.tableFontSize}pt`,
                            fontFamily: 'Arial, Helvetica, sans-serif',
                          }}
                          className="font-bold uppercase text-black mb-[2mm] leading-tight"
                        >
                          C. CATATAN WALI KELAS
                        </h4>
                        <div
                          style={{ fontSize: `${resolvedPrintPage.tableFontSize}pt` }}
                          className="flex-1 border border-black p-[2.6mm] font-normal text-black leading-[1.28] min-h-[19.5mm] break-words"
                        >
                          {homeroomNote}
                        </div>
                      </div>
                    </section>

                    {/* 6. Tanda Tangan: Orang Tua (kiri) & Wali Kelas (kanan), Kepala Sekolah di tengah bawah */}
                    <footer
                      style={{ fontSize: `${resolvedPrintPage.tableFontSize}pt` }}
                      className="text-black leading-tight break-inside-avoid"
                    >
                      <div className="grid grid-cols-2">
                        <div className="text-center flex flex-col items-center">
                          <div className="font-normal text-black">Mengetahui,</div>
                          <div className="font-normal text-black mt-[0.7mm]">Orang Tua / Wali</div>
                          <div
                            style={{ marginTop: `${resolvedPrintPage.signatureSpace}mm` }}
                            className="font-normal text-black"
                          >
                            ( ........................................ )
                          </div>
                        </div>

                        <div className="text-center flex flex-col items-center">
                          <div className="font-normal text-black">
                            {settingsDraft.city || 'Tulungagung'}, {formatIndoDate(settingsDraft.reportDate)}
                          </div>
                          <div className="font-normal text-black mt-[0.7mm]">Wali Kelas</div>
                          <div style={{ marginTop: `${resolvedPrintPage.signatureSpace}mm` }}>
                            <div className="font-bold text-black underline underline-offset-2">
                              {resolvedHomeroomTeacher.name}
                            </div>
                            <div
                              style={{ fontSize: `${resolvedPrintPage.tableFontSize}pt` }}
                              className="font-normal text-black mt-[0.7mm]"
                            >
                              NIP. {resolvedHomeroomTeacher.nip || '—'}
                            </div>
                          </div>
                        </div>
                      </div>

                      <div
                        style={{ marginTop: `${resolvedPrintPage.principalTopGap}mm` }}
                        className="flex justify-center"
                      >
                        <div className="text-center flex flex-col items-center min-w-[65mm]">
                          <div className="font-normal text-black">Mengetahui,</div>
                          <div className="font-normal text-black mt-[0.7mm]">Kepala Sekolah</div>
                          <div style={{ marginTop: `${resolvedPrintPage.signatureSpace}mm` }}>
                            <div className="font-bold text-black underline underline-offset-2">
                              {settingsDraft.principalName || 'Kepala Sekolah'}
                            </div>
                            <div
                              style={{ fontSize: `${resolvedPrintPage.tableFontSize}pt` }}
                              className="font-normal text-black mt-[0.7mm]"
                            >
                              NIP. {settingsDraft.principalNip || '—'}
                            </div>
                          </div>
                        </div>
                      </div>
                    </footer>
                  </article>
                );
              })}
              </div>
            </div>
          )}
        </div>
      )}
      {showDeleteModal && role === 'guru' && (
        <div className="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 backdrop-blur-xs p-4">
          <div className="bg-white rounded-2xl border border-rose-200 shadow-2xl max-w-md w-full overflow-hidden">
            <div className="h-1.5 bg-gradient-to-r from-rose-500 to-amber-500" />
            <div className="px-5 py-4 border-b border-slate-100 flex items-center justify-between gap-3">
              <div className="flex items-center gap-2.5">
                <div className="w-9 h-9 rounded-xl bg-rose-100 text-rose-700 flex items-center justify-center shrink-0">
                  <AlertTriangle className="w-5 h-5" />
                </div>
                <div>
                  <h3 className="text-sm font-bold text-slate-900">Hapus Data Nilai STS</h3>
                  <p className="text-[11px] text-slate-500">
                    Data terhapus diarsipkan ke Sampah &amp; dapat dipulihkan
                  </p>
                </div>
              </div>
              <button
                type="button"
                onClick={() => !deletingScores && setShowDeleteModal(false)}
                className="p-1.5 rounded-lg text-slate-400 hover:text-slate-600 hover:bg-slate-100 cursor-pointer"
                aria-label="Tutup modal"
              >
                <X className="w-4 h-4" />
              </button>
            </div>
            <div className="p-5 space-y-3">
              <label className="flex items-start gap-2.5 p-3 rounded-xl border border-rose-300 bg-rose-50/40 cursor-pointer">
                <input
                  type="radio"
                  name="react-sts-delete-scope"
                  value="subject"
                  checked={deleteScope === 'subject'}
                  onChange={() => setDeleteScope('subject')}
                  className="mt-0.5 accent-rose-600"
                />
                <div className="text-xs">
                  <div className="font-semibold text-slate-900">
                    Khusus Mata Pelajaran {selectedSubject} — Kelas {currentClass?.name || '—'}
                  </div>
                  <div className="text-[11px] text-slate-500 mt-0.5">
                    Menghapus nilai TP1, TP2, TP3, STS, KKM, dan deskripsi untuk mapel terpilih pada{' '}
                    {selectedAcademicYear} · {selectedSemester}.
                  </div>
                </div>
              </label>
              <label className="flex items-start gap-2.5 p-3 rounded-xl border border-slate-200 hover:border-slate-300 cursor-pointer">
                <input
                  type="radio"
                  name="react-sts-delete-scope"
                  value="class"
                  checked={deleteScope === 'class'}
                  onChange={() => setDeleteScope('class')}
                  className="mt-0.5 accent-rose-600"
                />
                <div className="text-xs">
                  <div className="font-semibold text-slate-900">
                    Seluruh Mata Pelajaran — Kelas {currentClass?.name || '—'}
                  </div>
                  <div className="text-[11px] text-slate-500 mt-0.5">
                    Menghapus semua data nilai STS seluruh mata pelajaran di kelas ini pada{' '}
                    {selectedAcademicYear} · {selectedSemester}.
                  </div>
                </div>
              </label>
              <label className="flex items-start gap-2.5 p-3 rounded-xl border border-slate-200 hover:border-slate-300 cursor-pointer">
                <input
                  type="radio"
                  name="react-sts-delete-scope"
                  value="all"
                  checked={deleteScope === 'all'}
                  onChange={() => setDeleteScope('all')}
                  className="mt-0.5 accent-rose-600"
                />
                <div className="text-xs">
                  <div className="font-semibold text-rose-700">
                    Seluruh Data Nilai STS Semua Kelas
                  </div>
                  <div className="text-[11px] text-slate-500 mt-0.5">
                    Mengosongkan seluruh catatan nilai STS di semua kelas, semester, dan mata pelajaran.
                  </div>
                </div>
              </label>
            </div>
            <div className="px-5 py-3.5 bg-slate-50 border-t border-slate-200 flex items-center justify-end gap-2">
              <button
                type="button"
                disabled={deletingScores}
                onClick={() => setShowDeleteModal(false)}
                className="px-3.5 py-2 text-xs font-semibold text-slate-700 bg-white hover:bg-slate-100 border border-slate-300 rounded-xl cursor-pointer disabled:opacity-50"
              >
                Batal
              </button>
              <button
                type="button"
                disabled={deletingScores}
                onClick={handleConfirmDeleteScores}
                className="inline-flex items-center gap-1.5 px-4 py-2 text-xs font-semibold text-white bg-rose-600 hover:bg-rose-700 disabled:opacity-50 rounded-xl shadow-xs cursor-pointer"
              >
                <Trash2 className="w-3.5 h-3.5" />
                {deletingScores ? 'Menghapus...' : 'Ya, Hapus Data'}
              </button>
            </div>
          </div>
        </div>
      )}
    </div>
  );
}
