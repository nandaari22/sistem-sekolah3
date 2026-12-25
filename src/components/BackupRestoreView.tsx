import {
  AlertTriangle,
  ArchiveRestore,
  Check,
  CheckCircle2,
  ChevronDown,
  ChevronUp,
  Clock,
  CloudUpload,
  Copy,
  DatabaseBackup,
  Download,
  FileCheck2,
  FolderOpen,
  History,
  Link2,
  RefreshCw,
  RotateCcw,
  Save,
  Search,
  Trash2,
  Upload,
  Wifi,
  WifiOff,
} from 'lucide-react';
import { useCallback, useEffect, useMemo, useRef, useState } from 'react';
import { api } from '../api.ts';
import type {
  AutoBackupDayKey,
  AutoBackupSettings,
  BackupPayload,
  DeletedArchiveItem,
  SchoolState,
} from '../types.ts';
import {
  AUTO_BACKUP_DAYS_OPTIONS,
  DEFAULT_DRIVE_FOLDER_ID,
  DEFAULT_EVIDENCE_DRIVE_FOLDER_ID,
  buildAppsScriptTemplate,
  buildSqlBackupFileName,
  formatCountdownMs,
  formatTimerDisplay,
  getScheduleDayLabel,
  getStoredNextAutoBackupAt,
  getTimerDurationMs,
  isMatchingScheduleDay,
  setStoredNextAutoBackupAt,
  triggerBackupJsonDownload,
} from '../utils/backupDownload.ts';

interface BackupRestoreViewProps {
  state: SchoolState;
  onRefresh: () => Promise<void>;
}

function formatDateTimeIndo(iso: string | null | undefined): string {
  if (!iso) return '—';
  const d = new Date(iso);
  if (Number.isNaN(d.getTime())) return iso;
  return d.toLocaleString('id-ID', {
    day: '2-digit',
    month: 'short',
    year: 'numeric',
    hour: '2-digit',
    minute: '2-digit',
  });
}

const DEFAULT_AUTO_SETTINGS: AutoBackupSettings = {
  enabled: false,
  scheduleDay: 'everyday',
  timerHours: 0,
  timerMinutes: 30,
  timerSeconds: 0,
  autoDownloadFile: false,
  driveUrl: '',
  driveFolderId: DEFAULT_DRIVE_FOLDER_ID,
  connectionStatus: 'disconnected',
  lastStatusMessage: 'Belum terhubung ke URL Drive.',
  lastCheckedAt: null,
  lastBackupAt: null,
  lastBackupFileName: '',
  evidenceDriveUrl: '',
  evidenceDriveFolderId: DEFAULT_EVIDENCE_DRIVE_FOLDER_ID,
  evidenceConnectionStatus: 'disconnected',
  evidenceLastStatusMessage: 'Belum diuji koneksi ke folder Drive bukti kedisiplinan.',
  evidenceLastCheckedAt: null,
};

export function BackupRestoreView({
  state,
  onRefresh,
}: BackupRestoreViewProps) {
  const fileInputRef = useRef<HTMLInputElement | null>(null);
  const previewBoxRef = useRef<HTMLDivElement | null>(null);

  const [trashItems, setTrashItems] = useState<DeletedArchiveItem[]>([]);
  const [loadingTrash, setLoadingTrash] = useState(true);
  const [downloadingBackup, setDownloadingBackup] = useState(false);
  const [downloadingSql, setDownloadingSql] = useState(false);

  const [pendingBackup, setPendingBackup] = useState<BackupPayload | null>(null);
  const [pendingCbtOnly, setPendingCbtOnly] = useState<Record<string, unknown> | null>(null);
  const [pendingCbt2Only, setPendingCbt2Only] = useState<Record<string, unknown> | null>(null);
  const [pendingFileName, setPendingFileName] = useState('');
  const [pendingFileSize, setPendingFileSize] = useState(0);
  const [restoringBackup, setRestoringBackup] = useState(false);
  const [cbtCounts, setCbtCounts] = useState<{
    paketsoal: number;
    soal: number;
    ujian: number;
    nilai: number;
    jawaban: number;
    siswa: number;
  } | null>(null);
  const [cbt2Counts, setCbt2Counts] = useState<{
    bankSoal: number;
    soal: number;
    jadwal: number;
    nilai: number;
    rekapNilai: number;
    materi: number;
    jadwalMateri: number;
    pengumuman: number;
    siswa: number;
  } | null>(null);

  const [searchQuery, setSearchQuery] = useState('');
  const [categoryFilter, setCategoryFilter] = useState('ALL');

  const [restoringId, setRestoringId] = useState<string | null>(null);
  const [confirmDeleteId, setConfirmDeleteId] = useState<string | null>(null);
  const [deletingId, setDeletingId] = useState<string | null>(null);
  const [confirmClearAll, setConfirmClearAll] = useState(false);
  const [clearingAll, setClearingAll] = useState(false);

  const [notice, setNotice] = useState('');
  const [error, setError] = useState('');

  // Auto-Backup & URL Drive States
  const initialAuto = state.autoBackupSettings || DEFAULT_AUTO_SETTINGS;
  const [autoSettings, setAutoSettings] = useState<AutoBackupSettings>(initialAuto);
  const [enabledDraft, setEnabledDraft] = useState<boolean>(initialAuto.enabled);
  const [scheduleDayDraft, setScheduleDayDraft] = useState<AutoBackupDayKey>(
    initialAuto.scheduleDay || 'everyday'
  );
  const [timerHoursDraft, setTimerHoursDraft] = useState<number>(initialAuto.timerHours ?? 0);
  const [timerMinutesDraft, setTimerMinutesDraft] = useState<number>(initialAuto.timerMinutes ?? 30);
  const [timerSecondsDraft, setTimerSecondsDraft] = useState<number>(initialAuto.timerSeconds ?? 0);
  const [driveUrlDraft, setDriveUrlDraft] = useState<string>(initialAuto.driveUrl || '');
  const [driveFolderIdDraft, setDriveFolderIdDraft] = useState<string>(
    initialAuto.driveFolderId || DEFAULT_DRIVE_FOLDER_ID
  );
  const [evidenceDriveUrlDraft, setEvidenceDriveUrlDraft] = useState<string>(
    initialAuto.evidenceDriveUrl || ''
  );
  const [evidenceDriveFolderIdDraft, setEvidenceDriveFolderIdDraft] = useState<string>(
    initialAuto.evidenceDriveFolderId || DEFAULT_EVIDENCE_DRIVE_FOLDER_ID
  );

  const [savingAutoConfig, setSavingAutoConfig] = useState(false);
  const [checkingDrive, setCheckingDrive] = useState(false);
  const [sendingDriveNow, setSendingDriveNow] = useState(false);
  const [showDriveGuide, setShowDriveGuide] = useState(false);
  const [copiedScript, setCopiedScript] = useState(false);
  const [savingEvidenceConfig, setSavingEvidenceConfig] = useState(false);
  const [checkingEvidenceDrive, setCheckingEvidenceDrive] = useState(false);
  const [showEvidenceGuide, setShowEvidenceGuide] = useState(false);
  const [copiedEvidenceScript, setCopiedEvidenceScript] = useState(false);
  const [countdownText, setCountdownText] = useState<string>('—');

  const generatedAppsScript = useMemo(
    () => buildAppsScriptTemplate(driveFolderIdDraft),
    [driveFolderIdDraft]
  );

  const generatedEvidenceAppsScript = useMemo(
    () => buildAppsScriptTemplate(evidenceDriveFolderIdDraft || DEFAULT_EVIDENCE_DRIVE_FOLDER_ID),
    [evidenceDriveFolderIdDraft]
  );

  useEffect(() => {
    if (!state.autoBackupSettings) return;
    setAutoSettings(state.autoBackupSettings);
    setEnabledDraft(state.autoBackupSettings.enabled);
    setScheduleDayDraft(state.autoBackupSettings.scheduleDay || 'everyday');
    setTimerHoursDraft(state.autoBackupSettings.timerHours ?? 0);
    setTimerMinutesDraft(state.autoBackupSettings.timerMinutes ?? 30);
    setTimerSecondsDraft(state.autoBackupSettings.timerSeconds ?? 0);
    setDriveUrlDraft(state.autoBackupSettings.driveUrl || '');
    setDriveFolderIdDraft(state.autoBackupSettings.driveFolderId || DEFAULT_DRIVE_FOLDER_ID);
    setEvidenceDriveUrlDraft(state.autoBackupSettings.evidenceDriveUrl || '');
    setEvidenceDriveFolderIdDraft(
      state.autoBackupSettings.evidenceDriveFolderId || DEFAULT_EVIDENCE_DRIVE_FOLDER_ID
    );
  }, [state.autoBackupSettings]);

  // Countdown tick toward next scheduled backup based on Day + Timer
  useEffect(() => {
    if (!autoSettings.enabled) {
      setCountdownText('Nonaktif');
      return;
    }

    const updateTick = () => {
      if (!isMatchingScheduleDay(autoSettings.scheduleDay)) {
        setCountdownText(
          `Menunggu ${getScheduleDayLabel(autoSettings.scheduleDay)} (${formatTimerDisplay(
            autoSettings
          )})`
        );
        return;
      }
      const stored = getStoredNextAutoBackupAt();
      const timerMs = getTimerDurationMs(autoSettings);
      const fallbackNext =
        autoSettings.lastBackupAt && !Number.isNaN(new Date(autoSettings.lastBackupAt).getTime())
          ? new Date(autoSettings.lastBackupAt).getTime() + timerMs
          : Date.now() + timerMs;
      const targetAt = stored ?? fallbackNext;
      if (!stored) {
        setStoredNextAutoBackupAt(targetAt);
      }
      const remaining = Math.max(0, targetAt - Date.now());
      setCountdownText(formatCountdownMs(remaining));
    };

    updateTick();
    const timer = window.setInterval(updateTick, 1000);
    return () => window.clearInterval(timer);
  }, [
    autoSettings,
    autoSettings.enabled,
    autoSettings.scheduleDay,
    autoSettings.timerHours,
    autoSettings.timerMinutes,
    autoSettings.timerSeconds,
    autoSettings.lastBackupAt,
  ]);

  const loadTrash = useCallback(async () => {
    setLoadingTrash(true);
    try {
      const res = await api.getTrash();
      setTrashItems(Array.isArray(res.items) ? res.items : []);
    } catch (err) {
      setError(err instanceof Error ? err.message : 'Gagal memuat arsip data terhapus.');
    } finally {
      setLoadingTrash(false);
    }
  }, []);

  const loadCbtCounts = useCallback(async () => {
    try {
      const res = await api.getCbtBootstrapCounts();
      if (res?.counts) {
        setCbtCounts({
          paketsoal: Number(res.counts.paketsoal || 0),
          soal: Number(res.counts.soal || 0),
          ujian: Number(res.counts.ujian || 0),
          nilai: Number(res.counts.nilai || 0),
          jawaban: Number(res.counts.jawaban || 0),
          siswa: Number(res.counts.siswa || 0),
        });
      }
    } catch {
      // ignore if CBT counts unavailable
    }
  }, []);

  const loadCbt2Counts = useCallback(async () => {
    try {
      const res = await api.getCbt2Counts();
      if (res?.counts) {
        setCbt2Counts({
          bankSoal: Number(res.counts.bankSoal || 0),
          soal: Number(res.counts.soal || 0),
          jadwal: Number(res.counts.jadwal || 0),
          nilai: Number(res.counts.nilai || 0),
          rekapNilai: Number(res.counts.rekapNilai || 0),
          materi: Number(res.counts.materi || 0),
          jadwalMateri: Number(res.counts.jadwalMateri || 0),
          pengumuman: Number(res.counts.pengumuman || 0),
          siswa: Number(res.counts.siswa || 0),
        });
      }
    } catch {
      // ignore if CBT 2 counts unavailable
    }
  }, []);

  useEffect(() => {
    void loadTrash();
    void loadCbtCounts();
    void loadCbt2Counts();
  }, [loadTrash, loadCbtCounts, loadCbt2Counts]);

  const categories = useMemo(() => {
    const set = new Set<string>();
    for (const item of trashItems) {
      if (item.categoryLabel) set.add(item.categoryLabel);
    }
    return Array.from(set).sort((a, b) => a.localeCompare(b, 'id'));
  }, [trashItems]);

  const filteredTrash = useMemo(() => {
    const q = searchQuery.trim().toLowerCase();
    return trashItems.filter((item) => {
      if (categoryFilter !== 'ALL' && item.categoryLabel !== categoryFilter) {
        return false;
      }
      if (!q) return true;
      return (
        item.title.toLowerCase().includes(q) ||
        item.detail.toLowerCase().includes(q) ||
        item.categoryLabel.toLowerCase().includes(q) ||
        item.deletedBy.toLowerCase().includes(q)
      );
    });
  }, [trashItems, searchQuery, categoryFilter]);

  async function handleDownloadBackup() {
    setError('');
    setNotice('');
    setDownloadingBackup(true);
    try {
      const payload = await api.getBackup();
      const fileName = triggerBackupJsonDownload(payload);
      setNotice(`File backup lengkap "${fileName}" berhasil diunduh ke perangkat Anda (di luar Google Drive).`);
    } catch (err) {
      setError(err instanceof Error ? err.message : 'Gagal mengunduh file backup.');
    } finally {
      setDownloadingBackup(false);
    }
  }

  async function handleDownloadSql() {
    setError('');
    setNotice('');
    setDownloadingSql(true);
    try {
      const res = await fetch('/api/database/sql');
      if (!res.ok) {
        throw new Error('Gagal mengunduh file SQL backup.');
      }
      const sqlText = await res.text();
      const fileName = buildSqlBackupFileName();
      const blob = new Blob([sqlText], { type: 'application/sql;charset=utf-8;' });
      const url = URL.createObjectURL(blob);
      const a = document.createElement('a');
      a.href = url;
      a.download = fileName;
      document.body.appendChild(a);
      a.click();
      document.body.removeChild(a);
      window.setTimeout(() => URL.revokeObjectURL(url), 1000);
      setNotice(`File SQL backup "${fileName}" berhasil diunduh ke perangkat Anda.`);
    } catch (err) {
      setError(err instanceof Error ? err.message : 'Gagal mengunduh file SQL backup.');
    } finally {
      setDownloadingSql(false);
    }
  }

  async function handleSaveAutoConfig(
    nextEnabled = enabledDraft,
    nextDay = scheduleDayDraft,
    nextH = timerHoursDraft,
    nextM = timerMinutesDraft,
    nextS = timerSecondsDraft
  ) {
    setError('');
    setNotice('');
    setSavingAutoConfig(true);
    try {
      let cleanH = Math.max(0, Math.min(99, Math.floor(Number(nextH) || 0)));
      let cleanM = Math.max(0, Math.min(59, Math.floor(Number(nextM) || 0)));
      let cleanS = Math.max(0, Math.min(59, Math.floor(Number(nextS) || 0)));
      if (cleanH === 0 && cleanM === 0 && cleanS < 10) {
        cleanS = 10;
        setTimerSecondsDraft(10);
      }
      const res = await api.saveAutoBackupConfig({
        enabled: nextEnabled,
        scheduleDay: nextDay,
        timerHours: cleanH,
        timerMinutes: cleanM,
        timerSeconds: cleanS,
        autoDownloadFile: false,
        driveUrl: driveUrlDraft.trim(),
        driveFolderId: driveFolderIdDraft.trim(),
        evidenceDriveUrl: evidenceDriveUrlDraft.trim(),
        evidenceDriveFolderId: evidenceDriveFolderIdDraft.trim() || DEFAULT_EVIDENCE_DRIVE_FOLDER_ID,
      });
      setAutoSettings(res.settings);
      if (res.settings.enabled) {
        setStoredNextAutoBackupAt(Date.now() + getTimerDurationMs(res.settings));
      } else {
        setStoredNextAutoBackupAt(null);
      }
      await onRefresh();
      setNotice(
        res.settings.enabled
          ? `Pengaturan backup otomatis disimpan (Hari: ${getScheduleDayLabel(
              res.settings.scheduleDay
            )}, Timer: ${formatTimerDisplay(res.settings)}).`
          : 'Pengaturan backup otomatis disimpan (status: nonaktif).'
      );
    } catch (err) {
      setError(err instanceof Error ? err.message : 'Gagal menyimpan pengaturan backup otomatis.');
    } finally {
      setSavingAutoConfig(false);
    }
  }

  async function handleSaveEvidenceConfig() {
    setError('');
    setNotice('');
    setSavingEvidenceConfig(true);
    try {
      const res = await api.saveAutoBackupConfig({
        enabled: enabledDraft,
        scheduleDay: scheduleDayDraft,
        timerHours: timerHoursDraft,
        timerMinutes: timerMinutesDraft,
        timerSeconds: timerSecondsDraft,
        autoDownloadFile: false,
        driveUrl: driveUrlDraft.trim(),
        driveFolderId: driveFolderIdDraft.trim(),
        evidenceDriveUrl: evidenceDriveUrlDraft.trim(),
        evidenceDriveFolderId: evidenceDriveFolderIdDraft.trim() || DEFAULT_EVIDENCE_DRIVE_FOLDER_ID,
      });
      setAutoSettings(res.settings);
      await onRefresh();
      setNotice('Pengaturan Google Drive Bukti Kedisiplinan berhasil disimpan.');
    } catch (err) {
      setError(err instanceof Error ? err.message : 'Gagal menyimpan pengaturan Drive bukti kedisiplinan.');
    } finally {
      setSavingEvidenceConfig(false);
    }
  }

  async function handleCheckEvidenceDriveConnection() {
    setError('');
    setNotice('');
    setCheckingEvidenceDrive(true);
    try {
      await api.saveAutoBackupConfig({
        enabled: enabledDraft,
        scheduleDay: scheduleDayDraft,
        timerHours: timerHoursDraft,
        timerMinutes: timerMinutesDraft,
        timerSeconds: timerSecondsDraft,
        autoDownloadFile: false,
        driveUrl: driveUrlDraft.trim(),
        driveFolderId: driveFolderIdDraft.trim(),
        evidenceDriveUrl: evidenceDriveUrlDraft.trim(),
        evidenceDriveFolderId: evidenceDriveFolderIdDraft.trim() || DEFAULT_EVIDENCE_DRIVE_FOLDER_ID,
      });
      const res = await api.checkEvidenceDriveConnection(
        evidenceDriveUrlDraft.trim(),
        evidenceDriveFolderIdDraft.trim() || DEFAULT_EVIDENCE_DRIVE_FOLDER_ID
      );
      setAutoSettings(res.settings);
      if (res.connected) {
        setNotice(res.message);
      } else {
        setError(res.message);
      }
      await onRefresh();
    } catch (err) {
      setError(err instanceof Error ? err.message : 'Gagal menguji koneksi folder Drive bukti.');
    } finally {
      setCheckingEvidenceDrive(false);
    }
  }

  async function handleCheckDriveConnection() {
    setError('');
    setNotice('');
    setCheckingDrive(true);
    try {
      await api.saveAutoBackupConfig({
        enabled: enabledDraft,
        scheduleDay: scheduleDayDraft,
        timerHours: timerHoursDraft,
        timerMinutes: timerMinutesDraft,
        timerSeconds: timerSecondsDraft,
        autoDownloadFile: false,
        driveUrl: driveUrlDraft.trim(),
        driveFolderId: driveFolderIdDraft.trim(),
        evidenceDriveUrl: evidenceDriveUrlDraft.trim(),
        evidenceDriveFolderId: evidenceDriveFolderIdDraft.trim() || DEFAULT_EVIDENCE_DRIVE_FOLDER_ID,
      });
      const res = await api.checkDriveConnection(driveUrlDraft.trim(), driveFolderIdDraft.trim());
      setAutoSettings(res.settings);
      if (res.connected) {
        setNotice(res.message);
      } else {
        setError(res.message);
      }
      await onRefresh();
    } catch (err) {
      const msg = err instanceof Error ? err.message : 'Gagal menguji koneksi URL Drive.';
      setError(msg);
    } finally {
      setCheckingDrive(false);
    }
  }

  async function handleRunBackupAndSendNow() {
    setError('');
    setNotice('');
    setSendingDriveNow(true);
    try {
      await api.saveAutoBackupConfig({
        enabled: enabledDraft,
        scheduleDay: scheduleDayDraft,
        timerHours: timerHoursDraft,
        timerMinutes: timerMinutesDraft,
        timerSeconds: timerSecondsDraft,
        autoDownloadFile: false,
        driveUrl: driveUrlDraft.trim(),
        driveFolderId: driveFolderIdDraft.trim(),
        evidenceDriveUrl: evidenceDriveUrlDraft.trim(),
        evidenceDriveFolderId: evidenceDriveFolderIdDraft.trim() || DEFAULT_EVIDENCE_DRIVE_FOLDER_ID,
      });
      const res = await api.sendBackupToDrive({
        driveUrl: driveUrlDraft.trim(),
        driveFolderId: driveFolderIdDraft.trim(),
        triggerSource: 'manual',
      });
      setAutoSettings(res.settings);
      if (enabledDraft) {
        setStoredNextAutoBackupAt(Date.now() + getTimerDurationMs(res.settings));
      }
      if (res.connected) {
        setNotice(res.message);
      } else {
        setError(res.message);
      }
      await onRefresh();
    } catch (err) {
      const msg = err instanceof Error ? err.message : 'Gagal menjalankan backup ke URL Drive.';
      setError(msg);
    } finally {
      setSendingDriveNow(false);
    }
  }

  async function handleCopyAppsScript() {
    try {
      await navigator.clipboard.writeText(generatedAppsScript);
      setCopiedScript(true);
      window.setTimeout(() => setCopiedScript(false), 2500);
    } catch {
      setError('Gagal menyalin kode ke clipboard. Silakan blok dan salin kode secara manual.');
    }
  }

  async function handleCopyEvidenceAppsScript() {
    try {
      await navigator.clipboard.writeText(generatedEvidenceAppsScript);
      setCopiedEvidenceScript(true);
      window.setTimeout(() => setCopiedEvidenceScript(false), 2500);
    } catch {
      setError('Gagal menyalin kode ke clipboard. Silakan blok dan salin kode secara manual.');
    }
  }

  function formatFileSizeBytes(bytes: number): string {
    if (!Number.isFinite(bytes) || bytes <= 0) return '0 B';
    if (bytes < 1024) return `${bytes} B`;
    if (bytes < 1024 * 1024) return `${(bytes / 1024).toFixed(1)} KB`;
    return `${(bytes / (1024 * 1024)).toFixed(2)} MB`;
  }

  async function handleFileSelected(file: File | null) {
    if (!file) return;
    setError('');
    setNotice('');
    try {
      const rawText = await file.text();
      const cleanedText = rawText.replace(/^\uFEFF/, '').trim();
      if (!cleanedText) {
        throw new Error('File backup kosong dan tidak berisi data JSON.');
      }
      if (/^(--\s*Sistem|CREATE\s+TABLE|DROP\s+TABLE|INSERT\s+INTO|SET\s+SQL_MODE)/i.test(cleanedText)) {
        throw new Error('Berkas yang dipilih adalah file SQL (.sql). Untuk memulihkan di menu ini, silakan pilih file backup berformat JSON (.json).');
      }

      let parsedUnknown: unknown;
      try {
        parsedUnknown = JSON.parse(cleanedText);
      } catch {
        throw new Error('Isi berkas bukan format JSON yang valid. Pastikan Anda memilih file backup (.json) RuangKelas.');
      }

      if (!parsedUnknown || typeof parsedUnknown !== 'object' || Array.isArray(parsedUnknown)) {
        throw new Error('Struktur berkas tidak dikenali sebagai file backup RuangKelas yang valid.');
      }

      let rootObj = parsedUnknown as Record<string, unknown>;
      if (!rootObj.state && !Array.isArray(rootObj.users) && !Array.isArray(rootObj.cbt_admin)) {
        if (rootObj.payload && typeof rootObj.payload === 'object' && !Array.isArray(rootObj.payload)) {
          rootObj = rootObj.payload as Record<string, unknown>;
        } else if (rootObj.data && typeof rootObj.data === 'object' && !Array.isArray(rootObj.data)) {
          rootObj = rootObj.data as Record<string, unknown>;
        }
      }

      const isCbtOnlyFile =
        !rootObj.state &&
        !Array.isArray(rootObj.users) &&
        (Array.isArray(rootObj.cbt_admin) ||
          Array.isArray(rootObj.cbt_paketsoal) ||
          Array.isArray(rootObj.cbt_siswa));

      if (isCbtOnlyFile) {
        setPendingBackup(null);
        setPendingCbt2Only(null);
        setPendingCbtOnly(rootObj);
        setPendingFileName(file.name);
        setPendingFileSize(file.size || rawText.length);
        window.setTimeout(() => {
          previewBoxRef.current?.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        }, 60);
        return;
      }

      const isCbt2OnlyFile =
        !rootObj.state &&
        !Array.isArray(rootObj.users) &&
        (Array.isArray(rootObj.cbt_bank_soal) ||
          Array.isArray(rootObj.cbt_jadwal) ||
          Array.isArray(rootObj.kelas_materi) ||
          (Boolean(rootObj.setting && typeof rootObj.setting === 'object' && !Array.isArray(rootObj.setting)) &&
            Array.isArray(rootObj.master_mapel)));

      if (isCbt2OnlyFile) {
        setPendingBackup(null);
        setPendingCbtOnly(null);
        setPendingCbt2Only(rootObj);
        setPendingFileName(file.name);
        setPendingFileSize(file.size || rawText.length);
        window.setTimeout(() => {
          previewBoxRef.current?.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        }, 60);
        return;
      }

      let rawStateCandidate: unknown =
        rootObj.state !== undefined ? rootObj.state : rootObj;
      if (typeof rawStateCandidate === 'string') {
        try {
          rawStateCandidate = JSON.parse(rawStateCandidate);
        } catch {
          throw new Error('Data "state" di dalam berkas backup rusak dan tidak dapat dibaca.');
        }
      }

      if (!rawStateCandidate || typeof rawStateCandidate !== 'object' || Array.isArray(rawStateCandidate)) {
        throw new Error('Struktur berkas tidak dikenali sebagai file backup RuangKelas yang valid.');
      }

      const st = rawStateCandidate as Partial<SchoolState> & Record<string, unknown>;
      if (!Array.isArray(st.users)) {
        throw new Error('Struktur berkas backup tidak lengkap (daftar akun pengguna tidak ditemukan).');
      }
      if (!st.users.some((u) => u && typeof u === 'object' && u.role === 'admin' && String(u.username || '').trim() !== '')) {
        throw new Error('File backup tidak memiliki akun Administrator yang valid.');
      }
      if (!Array.isArray(st.classes) && !Array.isArray(st.students)) {
        throw new Error('Struktur berkas tidak dikenali sebagai file backup RuangKelas yang valid (data kelas/siswa tidak ditemukan).');
      }

      const safeState: SchoolState = {
        ...(st as SchoolState),
        users: st.users,
        classes: Array.isArray(st.classes) ? st.classes : [],
        students: Array.isArray(st.students) ? st.students : [],
        homeroomTeachers: Array.isArray(st.homeroomTeachers) ? st.homeroomTeachers : [],
        subjectItems: Array.isArray(st.subjectItems) ? st.subjectItems : [],
        absences: Array.isArray(st.absences) ? st.absences : [],
        fullAttendance: Array.isArray(st.fullAttendance) ? st.fullAttendance : [],
        truancies: Array.isArray(st.truancies) ? st.truancies : [],
        grades: Array.isArray(st.grades) ? st.grades : [],
        stsScores: Array.isArray(st.stsScores) ? st.stsScores : [],
        semesterScores: Array.isArray(st.semesterScores) ? st.semesterScores : [],
        tkaScores: Array.isArray(st.tkaScores) ? st.tkaScores : [],
      };

      const rawSnapshots =
        rootObj.academicYearSnapshots &&
        typeof rootObj.academicYearSnapshots === 'object' &&
        !Array.isArray(rootObj.academicYearSnapshots)
          ? (rootObj.academicYearSnapshots as Record<string, SchoolState>)
          : undefined;

      const rawCbtDatabase =
        rootObj.cbtDatabase &&
        typeof rootObj.cbtDatabase === 'object' &&
        !Array.isArray(rootObj.cbtDatabase)
          ? (rootObj.cbtDatabase as Record<string, unknown>)
          : undefined;

      const rawCbt2Database =
        rootObj.cbt2Database &&
        typeof rootObj.cbt2Database === 'object' &&
        !Array.isArray(rootObj.cbt2Database)
          ? (rootObj.cbt2Database as Record<string, unknown>)
          : undefined;

      const rawPresenceHistory = Array.isArray(rootObj.presenceHistory)
        ? (rootObj.presenceHistory as Array<Record<string, unknown>>)
        : undefined;

      setPendingCbtOnly(null);
      setPendingCbt2Only(null);
      setPendingBackup({
        format: 'sksd-backup-v1',
        appName:
          (typeof rootObj.appName === 'string' && rootObj.appName.trim()) ||
          safeState.loginSettings?.appName ||
          'RuangKelas Digital',
        exportedAt:
          (typeof rootObj.exportedAt === 'string' && rootObj.exportedAt.trim()) ||
          new Date(file.lastModified || Date.now()).toISOString(),
        state: safeState,
        trash: Array.isArray(rootObj.trash) ? (rootObj.trash as DeletedArchiveItem[]) : undefined,
        academicYearSnapshots: rawSnapshots,
        presenceHistory: rawPresenceHistory,
        cbtDatabase: rawCbtDatabase,
        cbt2Database: rawCbt2Database,
      });
      setPendingFileName(file.name);
      setPendingFileSize(file.size || rawText.length);
      window.setTimeout(() => {
        previewBoxRef.current?.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
      }, 60);
    } catch (err) {
      setPendingBackup(null);
      setPendingCbtOnly(null);
      setPendingCbt2Only(null);
      setPendingFileName('');
      setPendingFileSize(0);
      if (fileInputRef.current) fileInputRef.current.value = '';
      setError(err instanceof Error ? err.message : 'Gagal membaca file backup JSON.');
    }
  }

  async function handleRestoreBackupConfirm() {
    if (!pendingBackup && !pendingCbtOnly && !pendingCbt2Only) return;
    setError('');
    setNotice('');
    setRestoringBackup(true);
    try {
      const res = pendingCbtOnly
        ? await api.restoreBackup({ mode: 'cbt-only', cbtDatabase: pendingCbtOnly })
        : pendingCbt2Only
        ? await api.restoreBackup({ mode: 'cbt2-only', cbt2Database: pendingCbt2Only })
        : await api.restoreBackup(pendingBackup!);
      setPendingBackup(null);
      setPendingCbtOnly(null);
      setPendingCbt2Only(null);
      setPendingFileName('');
      setPendingFileSize(0);
      if (fileInputRef.current) fileInputRef.current.value = '';
      await Promise.all([onRefresh(), loadTrash(), loadCbtCounts(), loadCbt2Counts()]);
      setNotice(res.message || 'Data aplikasi berhasil dipulihkan dari berkas backup.');
    } catch (err) {
      setError(err instanceof Error ? err.message : 'Gagal memulihkan data backup.');
    } finally {
      setRestoringBackup(false);
    }
  }

  async function handleRestoreTrashItem(item: DeletedArchiveItem) {
    setError('');
    setNotice('');
    setRestoringId(item.id);
    try {
      const res = await api.restoreTrashItem(item.id);
      await Promise.all([onRefresh(), loadTrash()]);
      setNotice(`Data "${res.restoredTitle || item.title}" berhasil dipulihkan ke aplikasi.`);
    } catch (err) {
      setError(err instanceof Error ? err.message : 'Gagal memulihkan data terhapus.');
    } finally {
      setRestoringId(null);
    }
  }

  async function handleDeleteTrashPermanent(id: string) {
    setError('');
    setNotice('');
    setDeletingId(id);
    try {
      await api.deleteTrashItem(id);
      setConfirmDeleteId(null);
      await loadTrash();
      setNotice('Arsip data terhapus telah dihapus secara permanen.');
    } catch (err) {
      setError(err instanceof Error ? err.message : 'Gagal menghapus arsip.');
    } finally {
      setDeletingId(null);
    }
  }

  async function handleClearAllTrash() {
    setError('');
    setNotice('');
    setClearingAll(true);
    try {
      const res = await api.clearTrash();
      setConfirmClearAll(false);
      await loadTrash();
      setNotice(`${res.deletedCount} arsip data terhapus telah dikosongkan permanen.`);
    } catch (err) {
      setError(err instanceof Error ? err.message : 'Gagal mengosongkan arsip.');
    } finally {
      setClearingAll(false);
    }
  }

  const isConnected = autoSettings.connectionStatus === 'connected';
  const isEvidenceConnected = autoSettings.evidenceConnectionStatus === 'connected';

  const totalAbsences =
    state.absences.length + state.fullAttendance.length + (state.truancies || []).length;
  const totalGrades =
    state.grades.length +
    (state.stsScores || []).length +
    (state.semesterScores || []).length +
    (state.tkaScores || []).length;

  return (
    <div className="space-y-3">
      {notice && (
        <div className="flex items-center justify-between gap-2 px-3 py-2 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-medium">
          <div className="flex items-center gap-2 min-w-0">
            <CheckCircle2 className="w-4 h-4 shrink-0 text-emerald-600" />
            <span className="truncate sm:whitespace-normal">{notice}</span>
          </div>
          <button
            type="button"
            onClick={() => setNotice('')}
            className="text-[11px] font-semibold text-emerald-700 hover:text-emerald-950 shrink-0 cursor-pointer"
          >
            Tutup
          </button>
        </div>
      )}

      {error && (
        <div className="flex items-center justify-between gap-2 px-3 py-2 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs font-medium">
          <div className="flex items-center gap-2 min-w-0">
            <AlertTriangle className="w-4 h-4 shrink-0 text-rose-600" />
            <span className="truncate sm:whitespace-normal">{error}</span>
          </div>
          <button
            type="button"
            onClick={() => setError('')}
            className="text-[11px] font-semibold text-rose-700 hover:text-rose-950 shrink-0 cursor-pointer"
          >
            Tutup
          </button>
        </div>
      )}

      {/* BLOK 1: HEADER & RINGKASAN STATISTIK MULTI-WARNA */}
      <div className="bg-white border border-indigo-200/70 rounded-xl overflow-hidden shadow-2xs">
        <div className="h-1 bg-gradient-to-r from-indigo-500 via-sky-500 via-emerald-500 via-amber-500 to-rose-500" />

        <div className="p-3.5 space-y-3">
          {/* Top Bar: Judul + Tombol Aksi */}
          <div className="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-2.5">
            <div className="flex items-center gap-2.5 min-w-0">
              <div className="w-9 h-9 rounded-lg bg-gradient-to-br from-indigo-500 via-violet-500 to-fuchsia-600 text-white flex items-center justify-center shrink-0 shadow-xs">
                <DatabaseBackup className="w-4 h-4" />
              </div>
              <div className="min-w-0">
                <h2 className="text-sm sm:text-base font-bold text-slate-900 leading-tight">
                  Backup &amp; Restore Database Sekolah
                </h2>
                <p className="text-[11px] text-slate-500 leading-snug mt-0.5">
                  Cadangkan dan pulihkan data sekolah utama, CBT, dan CBT 2 dalam format JSON, SQL Dump, atau sinkronisasi Google Drive.
                </p>
              </div>
            </div>

            <div className="flex flex-wrap items-center gap-1.5 shrink-0">
              <button
                type="button"
                disabled={downloadingBackup}
                onClick={() => void handleDownloadBackup()}
                title="Unduh file backup (.json) langsung ke perangkat Anda di luar Google Drive"
                className="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-white bg-gradient-to-r from-indigo-600 to-blue-600 hover:from-indigo-700 hover:to-blue-700 disabled:opacity-60 rounded-lg shadow-2xs cursor-pointer whitespace-nowrap shrink-0"
              >
                <Download className="w-3.5 h-3.5" />
                {downloadingBackup ? 'Menyiapkan...' : 'Unduh Backup (.json)'}
              </button>

              <button
                type="button"
                disabled={downloadingSql}
                onClick={() => void handleDownloadSql()}
                title="Unduh dump database SQL untuk MySQL / phpMyAdmin / MariaDB (termasuk tabel CBT & CBT 2)"
                className="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-white bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-700 hover:to-teal-700 disabled:opacity-60 rounded-lg shadow-2xs cursor-pointer whitespace-nowrap shrink-0"
              >
                <Download className="w-3.5 h-3.5" />
                {downloadingSql ? 'Menyiapkan SQL...' : 'Unduh SQL Dump'}
              </button>

              <label className="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-violet-800 bg-violet-50 hover:bg-violet-100 border border-violet-200 rounded-lg cursor-pointer transition-colors whitespace-nowrap shrink-0">
                <Upload className="w-3.5 h-3.5 text-violet-600" />
                <span className="max-w-[190px] truncate">
                  {pendingFileName ? pendingFileName : 'Pulihkan File (.json)'}
                </span>
                <input
                  ref={fileInputRef}
                  type="file"
                  accept=".json,application/json"
                  className="hidden"
                  onClick={(e) => {
                    (e.currentTarget as HTMLInputElement).value = '';
                  }}
                  onChange={(e) => void handleFileSelected(e.target.files?.[0] || null)}
                />
              </label>
            </div>
          </div>

          {/* Pratinjau Restore Jika File Dipilih */}
          {(pendingBackup || pendingCbtOnly || pendingCbt2Only) && (() => {
            const cbtRaw = (pendingCbtOnly || pendingBackup?.cbtDatabase || null) as Record<string, unknown> | null;
            const hasCbtData = Boolean(cbtRaw && typeof cbtRaw === 'object');
            const cbtPaketCount = hasCbtData && Array.isArray(cbtRaw?.cbt_paketsoal) ? cbtRaw.cbt_paketsoal.length : 0;
            const cbtSoalCount = hasCbtData && Array.isArray(cbtRaw?.cbt_soal) ? cbtRaw.cbt_soal.length : 0;
            const cbtUjianCount = hasCbtData && Array.isArray(cbtRaw?.cbt_ujian) ? cbtRaw.cbt_ujian.length : 0;
            const cbtNilaiCount = hasCbtData && Array.isArray(cbtRaw?.cbt_nilai) ? cbtRaw.cbt_nilai.length : 0;
            const cbtJawabanCount = hasCbtData && Array.isArray(cbtRaw?.cbt_jawaban) ? cbtRaw.cbt_jawaban.length : 0;
            const cbtSiswaCount = hasCbtData && Array.isArray(cbtRaw?.cbt_siswa) ? cbtRaw.cbt_siswa.length : 0;

            const cbt2Raw = (pendingCbt2Only || pendingBackup?.cbt2Database || null) as Record<string, unknown> | null;
            const hasCbt2Data = Boolean(cbt2Raw && typeof cbt2Raw === 'object');
            const cbt2BankCount = hasCbt2Data && Array.isArray(cbt2Raw?.cbt_bank_soal) ? cbt2Raw.cbt_bank_soal.length : 0;
            const cbt2SoalCount = hasCbt2Data && Array.isArray(cbt2Raw?.cbt_soal) ? cbt2Raw.cbt_soal.length : 0;
            const cbt2JadwalCount = hasCbt2Data && Array.isArray(cbt2Raw?.cbt_jadwal) ? cbt2Raw.cbt_jadwal.length : 0;
            const cbt2NilaiCount = hasCbt2Data && Array.isArray(cbt2Raw?.cbt_nilai) ? cbt2Raw.cbt_nilai.length : 0;
            const cbt2MateriCount = hasCbt2Data && Array.isArray(cbt2Raw?.kelas_materi) ? cbt2Raw.kelas_materi.length : 0;
            const cbt2PengumumanCount = hasCbt2Data && Array.isArray(cbt2Raw?.post) ? cbt2Raw.post.length : 0;
            const cbt2SiswaCount = hasCbt2Data && Array.isArray(cbt2Raw?.master_siswa) ? cbt2Raw.master_siswa.length : 0;

            if (pendingCbt2Only) {
              return (
                <div
                  ref={previewBoxRef}
                  role="region"
                  aria-label="Pratinjau File Backup CBT 2 Siap Dipulihkan"
                  className="rounded-xl border border-teal-300 bg-gradient-to-br from-teal-50 via-white to-cyan-50/70 p-3 space-y-2.5"
                >
                  <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                    <div className="min-w-0">
                      <div className="flex flex-wrap items-center gap-x-2 gap-y-0.5 text-xs font-bold text-teal-950">
                        <CheckCircle2 className="w-4 h-4 text-teal-600 shrink-0" />
                        <span>Pratinjau Backup CBT 2</span>
                        <span className="text-teal-400 font-normal">·</span>
                        <span className="font-mono tabular-nums text-teal-700">{formatFileSizeBytes(pendingFileSize)}</span>
                      </div>
                      <div className="text-[11px] text-teal-800 truncate">
                        Berkas: <span className="font-semibold">{pendingFileName}</span>
                      </div>
                    </div>
                    <div className="flex items-center gap-1.5 shrink-0">
                      <button
                        type="button"
                        onClick={() => {
                          setPendingCbt2Only(null);
                          setPendingFileName('');
                          setPendingFileSize(0);
                          if (fileInputRef.current) fileInputRef.current.value = '';
                        }}
                        className="px-2.5 py-1 text-xs font-semibold text-slate-700 bg-white border border-slate-300 hover:bg-slate-50 rounded-lg cursor-pointer"
                      >
                        Batal
                      </button>
                      <button
                        type="button"
                        disabled={restoringBackup}
                        onClick={() => void handleRestoreBackupConfirm()}
                        className="inline-flex items-center gap-1.5 px-3 py-1 text-xs font-semibold text-white bg-teal-600 hover:bg-teal-700 disabled:opacity-60 rounded-lg cursor-pointer"
                      >
                        <RotateCcw className="w-3.5 h-3.5" />
                        {restoringBackup ? 'Memulihkan CBT 2...' : 'Pulihkan CBT 2 Sekarang'}
                      </button>
                    </div>
                  </div>
                  <div className="grid grid-cols-3 sm:grid-cols-6 gap-1.5 text-[11px] pt-2 border-t border-teal-200/70">
                    {[
                      ['Peserta CBT 2', cbt2SiswaCount],
                      ['Bank Soal', cbt2BankCount],
                      ['Butir Soal', cbt2SoalCount],
                      ['Jadwal Ujian', cbt2JadwalCount],
                      ['Nilai Ujian', cbt2NilaiCount],
                      ['Materi / Info', `${cbt2MateriCount} / ${cbt2PengumumanCount}`],
                    ].map(([label, val]) => (
                      <div key={String(label)} className="bg-white rounded-lg px-2 py-1 border border-teal-200/70">
                        <div className="text-[10px] text-teal-700 truncate">{label}</div>
                        <div className="font-bold text-teal-950 font-mono tabular-nums">{val}</div>
                      </div>
                    ))}
                  </div>
                  <p className="text-[11px] text-teal-800">
                    Hanya database Sistem Ujian CBT 2 yang akan dipulihkan. Data master sekolah utama tetap aman dan disinkronkan otomatis.
                  </p>
                </div>
              );
            }

            if (pendingCbtOnly) {
              return (
                <div
                  ref={previewBoxRef}
                  role="region"
                  aria-label="Pratinjau File Backup CBT Siap Dipulihkan"
                  className="rounded-xl border border-amber-300 bg-gradient-to-br from-amber-50 via-white to-orange-50/70 p-3 space-y-2.5"
                >
                  <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                    <div className="min-w-0">
                      <div className="flex flex-wrap items-center gap-x-2 gap-y-0.5 text-xs font-bold text-amber-950">
                        <CheckCircle2 className="w-4 h-4 text-amber-600 shrink-0" />
                        <span>Pratinjau Backup CBT</span>
                        <span className="text-amber-400 font-normal">·</span>
                        <span className="font-mono tabular-nums text-amber-700">{formatFileSizeBytes(pendingFileSize)}</span>
                      </div>
                      <div className="text-[11px] text-amber-800 truncate">
                        Berkas: <span className="font-semibold">{pendingFileName}</span>
                      </div>
                    </div>
                    <div className="flex items-center gap-1.5 shrink-0">
                      <button
                        type="button"
                        onClick={() => {
                          setPendingCbtOnly(null);
                          setPendingFileName('');
                          setPendingFileSize(0);
                          if (fileInputRef.current) fileInputRef.current.value = '';
                        }}
                        className="px-2.5 py-1 text-xs font-semibold text-slate-700 bg-white border border-slate-300 hover:bg-slate-50 rounded-lg cursor-pointer"
                      >
                        Batal
                      </button>
                      <button
                        type="button"
                        disabled={restoringBackup}
                        onClick={() => void handleRestoreBackupConfirm()}
                        className="inline-flex items-center gap-1.5 px-3 py-1 text-xs font-semibold text-white bg-amber-600 hover:bg-amber-700 disabled:opacity-60 rounded-lg cursor-pointer"
                      >
                        <RotateCcw className="w-3.5 h-3.5" />
                        {restoringBackup ? 'Memulihkan CBT...' : 'Pulihkan CBT Sekarang'}
                      </button>
                    </div>
                  </div>
                  <div className="grid grid-cols-2 sm:grid-cols-5 gap-1.5 text-[11px] pt-2 border-t border-amber-200/70">
                    {[
                      ['Peserta CBT', cbtSiswaCount],
                      ['Paket Soal', cbtPaketCount],
                      ['Butir Soal', cbtSoalCount],
                      ['Jadwal Ujian', cbtUjianCount],
                      ['Nilai / Jawaban', `${cbtNilaiCount} / ${cbtJawabanCount}`],
                    ].map(([label, val]) => (
                      <div key={String(label)} className="bg-white rounded-lg px-2 py-1 border border-amber-200/70">
                        <div className="text-[10px] text-amber-700 truncate">{label}</div>
                        <div className="font-bold text-amber-950 font-mono tabular-nums">{val}</div>
                      </div>
                    ))}
                  </div>
                  <p className="text-[11px] text-amber-800">
                    File ini hanya memuat database sistem ujian CBT. Data sekolah utama tidak akan ditimpa.
                  </p>
                </div>
              );
            }

            const st = pendingBackup!.state;
            const totalClasses = Array.isArray(st.classes) ? st.classes.length : 0;
            const totalStudents = Array.isArray(st.students) ? st.students.length : 0;
            const totalTeachers = Array.isArray(st.homeroomTeachers) ? st.homeroomTeachers.length : 0;
            const totalSubjects = Array.isArray(st.subjectItems) ? st.subjectItems.length : 0;
            const totalUsers = Array.isArray(st.users) ? st.users.length : 0;
            const previewAbsences =
              (Array.isArray(st.absences) ? st.absences.length : 0) +
              (Array.isArray(st.fullAttendance) ? st.fullAttendance.length : 0) +
              (Array.isArray(st.truancies) ? st.truancies.length : 0);
            const previewGrades =
              (Array.isArray(st.grades) ? st.grades.length : 0) +
              (Array.isArray(st.stsScores) ? st.stsScores.length : 0) +
              (Array.isArray(st.semesterScores) ? st.semesterScores.length : 0) +
              (Array.isArray(st.tkaScores) ? st.tkaScores.length : 0);
            const totalSnapshots = pendingBackup!.academicYearSnapshots
              ? Object.keys(pendingBackup!.academicYearSnapshots).length
              : 0;
            const totalTrash = Array.isArray(pendingBackup!.trash) ? pendingBackup!.trash.length : 0;
            const backupPeriod = [st.activeAcademicYear, st.activeSemester].filter(Boolean).join(' · ');

            return (
              <div
                ref={previewBoxRef}
                role="region"
                aria-label="Pratinjau File Backup Siap Dipulihkan"
                className="rounded-xl border border-amber-300 bg-gradient-to-br from-amber-50 via-white to-yellow-50/70 p-3 space-y-2.5"
              >
                <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                  <div className="space-y-0.5 min-w-0">
                    <div className="flex flex-wrap items-center gap-x-2 gap-y-0.5 text-xs font-bold text-amber-950">
                      <CheckCircle2 className="w-4 h-4 text-amber-600 shrink-0" />
                      <span>Pratinjau File Backup Siap Dipulihkan</span>
                      <span className="text-amber-400 font-normal">·</span>
                      <span className="font-mono tabular-nums text-amber-700">{formatFileSizeBytes(pendingFileSize)}</span>
                      <span className="text-amber-400 font-normal">·</span>
                      <span className={hasCbtData ? 'text-emerald-700' : 'text-slate-500'}>
                        {hasCbtData ? 'CBT Termasuk' : 'Tanpa CBT'}
                      </span>
                      <span className="text-amber-400 font-normal">·</span>
                      <span className={hasCbt2Data ? 'text-teal-700' : 'text-slate-500'}>
                        {hasCbt2Data ? 'CBT 2 Termasuk' : 'Tanpa CBT 2'}
                      </span>
                    </div>
                    <div className="text-[11px] text-amber-900 flex flex-wrap items-center gap-x-2 gap-y-0.5">
                      <span>
                        Berkas: <span className="font-semibold break-all">{pendingFileName}</span>
                      </span>
                      <span className="text-amber-400">·</span>
                      <span>
                        Diekspor: <span className="font-semibold tabular-nums">{formatDateTimeIndo(pendingBackup!.exportedAt)}</span>
                      </span>
                      {backupPeriod && (
                        <>
                          <span className="text-amber-400">·</span>
                          <span>
                            Periode: <span className="font-semibold">{backupPeriod}</span>
                          </span>
                        </>
                      )}
                    </div>
                  </div>

                  <div className="flex items-center gap-1.5 shrink-0">
                    <button
                      type="button"
                      onClick={() => {
                        setPendingBackup(null);
                        setPendingCbtOnly(null);
                        setPendingCbt2Only(null);
                        setPendingFileName('');
                        setPendingFileSize(0);
                        if (fileInputRef.current) fileInputRef.current.value = '';
                      }}
                      className="px-2.5 py-1 text-xs font-semibold text-slate-700 bg-white border border-slate-300 hover:bg-slate-50 rounded-lg cursor-pointer"
                    >
                      Batal
                    </button>
                    <button
                      type="button"
                      disabled={restoringBackup}
                      onClick={() => void handleRestoreBackupConfirm()}
                      className="inline-flex items-center gap-1.5 px-3 py-1 text-xs font-semibold text-white bg-amber-600 hover:bg-amber-700 disabled:opacity-60 rounded-lg cursor-pointer"
                    >
                      <RotateCcw className="w-3.5 h-3.5" />
                      {restoringBackup ? 'Memulihkan...' : 'Pulihkan Semua Data'}
                    </button>
                  </div>
                </div>

                <div className="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-8 gap-1.5 text-[11px] pt-2 border-t border-amber-200/70">
                  {[
                    ['Kelas', totalClasses],
                    ['Siswa', totalStudents],
                    ['Wali / Mapel', `${totalTeachers} / ${totalSubjects}`],
                    ['Akun', totalUsers],
                    ['Absensi', previewAbsences],
                    ['Total Nilai', previewGrades],
                    ['Snapshot Thn', totalSnapshots],
                    ['Arsip Hapus', totalTrash],
                  ].map(([lbl, val]) => (
                    <div key={String(lbl)} className="bg-white rounded-lg px-2 py-1 border border-amber-200/70">
                      <div className="text-[10px] text-amber-700 truncate">{lbl}</div>
                      <div className="font-bold text-slate-900 font-mono tabular-nums">{val}</div>
                    </div>
                  ))}
                </div>

                {(hasCbtData || hasCbt2Data) && (
                  <div className="grid grid-cols-1 sm:grid-cols-2 gap-1.5 text-[11px]">
                    {hasCbtData && (
                      <div className="flex flex-wrap items-center justify-between gap-2 bg-white rounded-lg px-2.5 py-1.5 border border-indigo-200">
                        <span className="font-bold text-indigo-800">CBT 1</span>
                        <span className="text-indigo-900 font-mono tabular-nums">
                          Paket {cbtPaketCount} · Soal {cbtSoalCount} · Ujian {cbtUjianCount} · Nilai/Jwb {cbtNilaiCount}/{cbtJawabanCount}
                        </span>
                      </div>
                    )}
                    {hasCbt2Data && (
                      <div className="flex flex-wrap items-center justify-between gap-2 bg-white rounded-lg px-2.5 py-1.5 border border-teal-200">
                        <span className="font-bold text-teal-800">CBT 2</span>
                        <span className="text-teal-900 font-mono tabular-nums">
                          Bank {cbt2BankCount} · Soal {cbt2SoalCount} · Jadwal {cbt2JadwalCount} · Nilai/Materi {cbt2NilaiCount}/{cbt2MateriCount}
                        </span>
                      </div>
                    )}
                  </div>
                )}

                <p className="text-[11px] text-amber-800">
                  Menekan <strong>Pulihkan Semua Data</strong> akan menggantikan data aktif saat ini
                  {hasCbtData && hasCbt2Data
                    ? ' (termasuk CBT dan CBT 2)'
                    : hasCbt2Data
                    ? ' (termasuk CBT 2)'
                    : hasCbtData
                    ? ' (termasuk CBT)'
                    : ''}{' '}
                  sesuai berkas backup.
                </p>
              </div>
            );
          })()}

          {/* Statistik Utama Sekolah: Strip Berwarna Kompak */}
          <div className="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-2">
            <div className="rounded-lg border border-indigo-200/80 bg-gradient-to-br from-indigo-50/90 to-white px-2.5 py-2">
              <div className="text-[11px] font-semibold text-indigo-700">Data Kelas</div>
              <div className="text-base font-bold text-indigo-950 font-mono tabular-nums leading-tight mt-0.5">
                {state.classes.length}
              </div>
            </div>
            <div className="rounded-lg border border-sky-200/80 bg-gradient-to-br from-sky-50/90 to-white px-2.5 py-2">
              <div className="text-[11px] font-semibold text-sky-700">Data Siswa</div>
              <div className="text-base font-bold text-sky-950 font-mono tabular-nums leading-tight mt-0.5">
                {state.students.length}
              </div>
            </div>
            <div className="rounded-lg border border-violet-200/80 bg-gradient-to-br from-violet-50/90 to-white px-2.5 py-2">
              <div className="text-[11px] font-semibold text-violet-700">Wali Kelas</div>
              <div className="text-base font-bold text-violet-950 font-mono tabular-nums leading-tight mt-0.5">
                {(state.homeroomTeachers || []).length}
              </div>
            </div>
            <div className="rounded-lg border border-emerald-200/80 bg-gradient-to-br from-emerald-50/90 to-white px-2.5 py-2">
              <div className="text-[11px] font-semibold text-emerald-700">Catatan Absensi</div>
              <div className="text-base font-bold text-emerald-950 font-mono tabular-nums leading-tight mt-0.5">
                {totalAbsences}
              </div>
            </div>
            <div className="rounded-lg border border-amber-200/80 bg-gradient-to-br from-amber-50/90 to-white px-2.5 py-2">
              <div className="text-[11px] font-semibold text-amber-700">Data Nilai &amp; Raport</div>
              <div className="text-base font-bold text-amber-950 font-mono tabular-nums leading-tight mt-0.5">
                {totalGrades}
              </div>
            </div>
            <div className="rounded-lg border border-rose-200/80 bg-gradient-to-br from-rose-50/90 to-white px-2.5 py-2">
              <div className="text-[11px] font-semibold text-rose-700">Arsip Terhapus</div>
              <div className="text-base font-bold text-rose-700 font-mono tabular-nums leading-tight mt-0.5">
                {trashItems.length}
              </div>
            </div>
          </div>

          {/* Statistik CBT & CBT 2 Bersebelahan (Compact 2-Kolom) */}
          <div className="grid grid-cols-1 xl:grid-cols-2 gap-2.5">
            <div className="rounded-lg border border-blue-200/80 bg-gradient-to-r from-blue-50/75 via-indigo-50/50 to-white p-2.5 space-y-1.5">
              <div className="flex items-center justify-between gap-2">
                <span className="text-[11px] font-bold text-blue-950">
                  Sistem Ujian CBT 1
                </span>
                <span className="text-[10px] font-medium text-blue-700">
                  Sinkron JSON · SQL · Drive
                </span>
              </div>
              <div className="grid grid-cols-4 gap-1.5">
                <div className="rounded-md border border-blue-100 bg-white px-2 py-1.5">
                  <div className="text-[10px] text-slate-500 truncate">Paket Soal</div>
                  <div className="text-xs font-bold text-blue-900 font-mono tabular-nums">
                    {cbtCounts ? cbtCounts.paketsoal : '—'}
                  </div>
                </div>
                <div className="rounded-md border border-blue-100 bg-white px-2 py-1.5">
                  <div className="text-[10px] text-slate-500 truncate">Butir Soal</div>
                  <div className="text-xs font-bold text-blue-900 font-mono tabular-nums">
                    {cbtCounts ? cbtCounts.soal : '—'}
                  </div>
                </div>
                <div className="rounded-md border border-blue-100 bg-white px-2 py-1.5">
                  <div className="text-[10px] text-slate-500 truncate">Jadwal Ujian</div>
                  <div className="text-xs font-bold text-blue-900 font-mono tabular-nums">
                    {cbtCounts ? cbtCounts.ujian : '—'}
                  </div>
                </div>
                <div className="rounded-md border border-blue-100 bg-white px-2 py-1.5">
                  <div className="text-[10px] text-slate-500 truncate">Nilai / Jwb</div>
                  <div className="text-xs font-bold text-blue-900 font-mono tabular-nums">
                    {cbtCounts ? `${cbtCounts.nilai}/${cbtCounts.jawaban}` : '—'}
                  </div>
                </div>
              </div>
            </div>

            <div className="rounded-lg border border-teal-200/80 bg-gradient-to-r from-teal-50/75 via-emerald-50/50 to-white p-2.5 space-y-1.5">
              <div className="flex items-center justify-between gap-2">
                <span className="text-[11px] font-bold text-teal-950">
                  Sistem Ujian CBT 2
                </span>
                <span className="text-[10px] font-medium text-teal-700">
                  Sinkron JSON · SQL · Drive
                </span>
              </div>
              <div className="grid grid-cols-3 sm:grid-cols-6 gap-1.5">
                <div className="rounded-md border border-teal-100 bg-white px-2 py-1.5">
                  <div className="text-[10px] text-slate-500 truncate">Bank Soal</div>
                  <div className="text-xs font-bold text-teal-900 font-mono tabular-nums">
                    {cbt2Counts ? cbt2Counts.bankSoal : '—'}
                  </div>
                </div>
                <div className="rounded-md border border-teal-100 bg-white px-2 py-1.5">
                  <div className="text-[10px] text-slate-500 truncate">Butir Soal</div>
                  <div className="text-xs font-bold text-teal-900 font-mono tabular-nums">
                    {cbt2Counts ? cbt2Counts.soal : '—'}
                  </div>
                </div>
                <div className="rounded-md border border-teal-100 bg-white px-2 py-1.5">
                  <div className="text-[10px] text-slate-500 truncate">Jadwal</div>
                  <div className="text-xs font-bold text-teal-900 font-mono tabular-nums">
                    {cbt2Counts ? cbt2Counts.jadwal : '—'}
                  </div>
                </div>
                <div className="rounded-md border border-teal-100 bg-white px-2 py-1.5">
                  <div className="text-[10px] text-slate-500 truncate">Nilai/Rekap</div>
                  <div className="text-xs font-bold text-teal-900 font-mono tabular-nums">
                    {cbt2Counts ? `${cbt2Counts.nilai}/${cbt2Counts.rekapNilai}` : '—'}
                  </div>
                </div>
                <div className="rounded-md border border-teal-100 bg-white px-2 py-1.5">
                  <div className="text-[10px] text-slate-500 truncate">Materi/Jdw</div>
                  <div className="text-xs font-bold text-teal-900 font-mono tabular-nums">
                    {cbt2Counts ? `${cbt2Counts.materi}/${cbt2Counts.jadwalMateri}` : '—'}
                  </div>
                </div>
                <div className="rounded-md border border-teal-100 bg-white px-2 py-1.5">
                  <div className="text-[10px] text-slate-500 truncate">Info</div>
                  <div className="text-xs font-bold text-teal-900 font-mono tabular-nums">
                    {cbt2Counts ? cbt2Counts.pengumuman : '—'}
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>

      {/* BLOK 2: DUA PANEL GOOGLE DRIVE BERSEBELAHAN (BACKUP OTOMATIS & BUKTI KEDISIPLINAN) */}
      <div className="grid grid-cols-1 xl:grid-cols-12 gap-3">
        {/* KIRI: BACKUP OTOMATIS TERJADWAL KE GOOGLE DRIVE */}
        <div className="xl:col-span-7 bg-white border border-sky-200/80 rounded-xl overflow-hidden shadow-2xs flex flex-col">
          <div className="h-1 bg-gradient-to-r from-sky-500 via-blue-500 to-indigo-600" />
          <div className="p-3.5 space-y-2.5 flex-1 flex flex-col">
            <div className="flex flex-wrap items-center justify-between gap-2">
              <div className="flex items-center gap-2 min-w-0">
                <div className="w-8 h-8 rounded-lg bg-gradient-to-br from-sky-500 to-indigo-600 text-white flex items-center justify-center shrink-0">
                  <Clock className="w-4 h-4" />
                </div>
                <div className="min-w-0">
                  <h3 className="text-xs sm:text-sm font-bold text-slate-900 truncate">
                    Backup Otomatis &amp; Google Drive
                  </h3>
                  <p className="text-[11px] text-slate-500 truncate">
                    Jadwal hari &amp; timer hitung mundur kirim langsung ke Drive.
                  </p>
                </div>
              </div>

              <label className="inline-flex items-center gap-2 px-2.5 py-1.5 rounded-lg bg-sky-50 border border-sky-200 cursor-pointer select-none shrink-0">
                <input
                  type="checkbox"
                  checked={enabledDraft}
                  onChange={(e) => {
                    const next = e.target.checked;
                    setEnabledDraft(next);
                    void handleSaveAutoConfig(
                      next,
                      scheduleDayDraft,
                      timerHoursDraft,
                      timerMinutesDraft,
                      timerSecondsDraft
                    );
                  }}
                  className="w-3.5 h-3.5 accent-indigo-600 rounded cursor-pointer"
                />
                <span className="text-[11px] font-bold text-sky-900 whitespace-nowrap">
                  {enabledDraft ? 'Otomatis Aktif' : 'Aktifkan Otomatis'}
                </span>
              </label>
            </div>

            {/* Status Strip Kompak */}
            <div
              role="status"
              className={`flex flex-wrap items-center justify-between gap-2 px-3 py-2 rounded-lg border text-[11px] ${
                isConnected
                  ? 'bg-emerald-50/90 border-emerald-200 text-emerald-950'
                  : 'bg-amber-50/90 border-amber-200 text-amber-950'
              }`}
            >
              <div className="flex items-center gap-2 min-w-0 flex-1">
                <span
                  className={`w-6 h-6 rounded-md flex items-center justify-center shrink-0 ${
                    isConnected ? 'bg-emerald-600 text-white' : 'bg-amber-500 text-white'
                  }`}
                >
                  {isConnected ? <Wifi className="w-3.5 h-3.5" /> : <WifiOff className="w-3.5 h-3.5" />}
                </span>
                <div className="min-w-0">
                  <div className="flex flex-wrap items-center gap-x-2 gap-y-0.5 font-bold">
                    <span>{isConnected ? 'Terhubung' : 'Terputus Hubungan'}</span>
                    {autoSettings.enabled && (
                      <>
                        <span className="opacity-40">·</span>
                        <span className="font-mono tabular-nums text-indigo-800">
                          Berikutnya ({getScheduleDayLabel(autoSettings.scheduleDay)}): {countdownText}
                        </span>
                      </>
                    )}
                  </div>
                  <div className="text-[11px] font-medium opacity-90 truncate">
                    {autoSettings.lastStatusMessage ||
                      (isConnected
                        ? 'Terhubung — Siap mengirim backup otomatis ke URL Drive.'
                        : 'Belum terhubung ke URL Drive.')}
                  </div>
                </div>
              </div>
              <div className="text-[10px] opacity-85 font-mono tabular-nums shrink-0 sm:text-right">
                <div>Cek: {formatDateTimeIndo(autoSettings.lastCheckedAt)}</div>
                <div>Backup: {formatDateTimeIndo(autoSettings.lastBackupAt)}</div>
              </div>
            </div>

            {/* Form Jadwal + URL Drive */}
            <div className="grid grid-cols-1 md:grid-cols-12 gap-2.5 pt-0.5">
              <div className="md:col-span-5 space-y-2">
                <div>
                  <div className="flex items-center justify-between mb-1">
                    <label htmlFor="auto-backup-day" className="text-[11px] font-bold text-slate-700">
                      Hari Pelaksanaan
                    </label>
                    <span className="text-[10px] font-mono tabular-nums font-bold text-indigo-700">
                      {getScheduleDayLabel(scheduleDayDraft)} ·{' '}
                      {formatTimerDisplay({
                        timerHours: timerHoursDraft,
                        timerMinutes: timerMinutesDraft,
                        timerSeconds: timerSecondsDraft,
                      })}
                    </span>
                  </div>
                  <select
                    id="auto-backup-day"
                    value={scheduleDayDraft}
                    onChange={(e) => setScheduleDayDraft(e.target.value as AutoBackupDayKey)}
                    className="w-full px-2.5 py-1.5 text-xs bg-slate-50 border border-slate-200 rounded-lg font-medium text-slate-800 focus:outline-none focus:ring-2 focus:ring-indigo-500/25 focus:border-indigo-500"
                  >
                    {AUTO_BACKUP_DAYS_OPTIONS.map((d) => (
                      <option key={d.key} value={d.key}>
                        {d.label}
                      </option>
                    ))}
                  </select>
                </div>

                <div>
                  <span className="block text-[11px] font-bold text-slate-700 mb-1">
                    Timer (Jam : Menit : Detik)
                  </span>
                  <div className="grid grid-cols-3 gap-1.5">
                    <div className="rounded-lg border border-slate-200 bg-slate-50 px-2 py-1">
                      <label htmlFor="auto-backup-timer-h" className="block text-[9px] font-bold uppercase text-slate-500">
                        Jam
                      </label>
                      <input
                        id="auto-backup-timer-h"
                        type="number"
                        min={0}
                        max={99}
                        value={timerHoursDraft}
                        onChange={(e) =>
                          setTimerHoursDraft(Math.max(0, Math.min(99, Math.floor(Number(e.target.value) || 0))))
                        }
                        className="w-full text-xs font-mono font-bold text-center text-slate-900 bg-transparent focus:outline-none tabular-nums"
                      />
                    </div>
                    <div className="rounded-lg border border-slate-200 bg-slate-50 px-2 py-1">
                      <label htmlFor="auto-backup-timer-m" className="block text-[9px] font-bold uppercase text-slate-500">
                        Menit
                      </label>
                      <input
                        id="auto-backup-timer-m"
                        type="number"
                        min={0}
                        max={59}
                        value={timerMinutesDraft}
                        onChange={(e) =>
                          setTimerMinutesDraft(Math.max(0, Math.min(59, Math.floor(Number(e.target.value) || 0))))
                        }
                        className="w-full text-xs font-mono font-bold text-center text-slate-900 bg-transparent focus:outline-none tabular-nums"
                      />
                    </div>
                    <div className="rounded-lg border border-slate-200 bg-slate-50 px-2 py-1">
                      <label htmlFor="auto-backup-timer-s" className="block text-[9px] font-bold uppercase text-slate-500">
                        Detik
                      </label>
                      <input
                        id="auto-backup-timer-s"
                        type="number"
                        min={0}
                        max={59}
                        value={timerSecondsDraft}
                        onChange={(e) =>
                          setTimerSecondsDraft(Math.max(0, Math.min(59, Math.floor(Number(e.target.value) || 0))))
                        }
                        className="w-full text-xs font-mono font-bold text-center text-slate-900 bg-transparent focus:outline-none tabular-nums"
                      />
                    </div>
                  </div>
                </div>
              </div>

              <div className="md:col-span-7 space-y-2">
                <div>
                  <label htmlFor="auto-backup-drive-url" className="block text-[11px] font-bold text-slate-700 mb-1">
                    URL Web App Apps Script (.../exec)
                  </label>
                  <div className="relative">
                    <Link2 className="w-3.5 h-3.5 text-slate-400 absolute left-2.5 top-1/2 -translate-y-1/2 pointer-events-none" />
                    <input
                      id="auto-backup-drive-url"
                      type="url"
                      value={driveUrlDraft}
                      onChange={(e) => setDriveUrlDraft(e.target.value)}
                      placeholder="https://script.google.com/macros/s/.../exec"
                      className="w-full pl-8 pr-2.5 py-1.5 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500/25 focus:border-indigo-500"
                    />
                  </div>
                </div>

                <div>
                  <label htmlFor="auto-backup-folder-id" className="block text-[11px] font-bold text-slate-700 mb-1">
                    URL / ID Folder Drive Tujuan (Opsional)
                  </label>
                  <input
                    id="auto-backup-folder-id"
                    type="text"
                    value={driveFolderIdDraft}
                    onChange={(e) => setDriveFolderIdDraft(e.target.value)}
                    placeholder="Link folder Drive atau ID folder"
                    className="w-full px-2.5 py-1.5 text-xs bg-slate-50 border border-slate-200 rounded-lg font-mono focus:outline-none focus:ring-2 focus:ring-indigo-500/25 focus:border-indigo-500"
                  />
                </div>
              </div>
            </div>

            {/* Tombol Aksi */}
            <div className="flex flex-wrap items-center gap-1.5 pt-0.5">
              <button
                type="button"
                disabled={savingAutoConfig}
                onClick={() =>
                  void handleSaveAutoConfig(
                    enabledDraft,
                    scheduleDayDraft,
                    timerHoursDraft,
                    timerMinutesDraft,
                    timerSecondsDraft
                  )
                }
                className="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-white bg-indigo-600 hover:bg-indigo-700 disabled:opacity-60 rounded-lg cursor-pointer whitespace-nowrap shrink-0"
              >
                <Save className="w-3.5 h-3.5" />
                {savingAutoConfig ? 'Menyimpan...' : 'Simpan Pengaturan'}
              </button>

              <button
                type="button"
                disabled={checkingDrive}
                onClick={() => void handleCheckDriveConnection()}
                className="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-emerald-700 bg-emerald-50 hover:bg-emerald-100 border border-emerald-200 disabled:opacity-60 rounded-lg cursor-pointer whitespace-nowrap shrink-0"
              >
                <RefreshCw className={`w-3.5 h-3.5 ${checkingDrive ? 'animate-spin' : ''}`} />
                {checkingDrive ? 'Menguji...' : 'Uji Koneksi'}
              </button>

              <button
                type="button"
                disabled={sendingDriveNow}
                onClick={() => void handleRunBackupAndSendNow()}
                className="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-sky-800 bg-sky-50 hover:bg-sky-100 border border-sky-200 disabled:opacity-60 rounded-lg cursor-pointer whitespace-nowrap shrink-0"
              >
                <CloudUpload className="w-3.5 h-3.5 text-sky-600" />
                {sendingDriveNow ? 'Mengirim...' : 'Kirim ke Drive Sekarang'}
              </button>
            </div>

            {/* Panduan Apps Script Collapsible */}
            <div className="border-t border-slate-100 pt-2 mt-auto">
              <button
                type="button"
                onClick={() => setShowDriveGuide((prev) => !prev)}
                className="w-full flex items-center justify-between py-1 text-left text-[11px] font-semibold text-indigo-700 hover:text-indigo-900 cursor-pointer"
              >
                <span>Panduan &amp; Kode Google Apps Script</span>
                {showDriveGuide ? (
                  <ChevronUp className="w-3.5 h-3.5" />
                ) : (
                  <ChevronDown className="w-3.5 h-3.5" />
                )}
              </button>

              {showDriveGuide && (
                <div className="pt-2 space-y-2 text-[11px] text-slate-600">
                  <ol className="list-decimal pl-4 space-y-0.5">
                    <li>
                      Buka <strong>script.google.com</strong>, buat proyek baru, dan tempel skrip di bawah (ID default:{' '}
                      <code className="px-1 bg-slate-100 rounded text-slate-800">{DEFAULT_DRIVE_FOLDER_ID}</code>).
                    </li>
                    <li>
                      Klik <strong>Deploy &rarr; New deployment &rarr; Web app</strong> (<em>Execute as</em>: <strong>Me</strong>, <em>Who has access</em>: <strong>Anyone</strong>).
                    </li>
                    <li>
                      Salin URL <code className="px-1 bg-slate-100 rounded">/exec</code> ke kolom di atas lalu klik <strong>Uji Koneksi</strong>.
                    </li>
                  </ol>

                  <div className="relative">
                    <button
                      type="button"
                      onClick={() => void handleCopyAppsScript()}
                      className="absolute right-2 top-2 inline-flex items-center gap-1 px-2 py-1 text-[10px] font-semibold bg-white/90 hover:bg-white text-slate-700 border border-slate-300 rounded-md cursor-pointer"
                    >
                      {copiedScript ? (
                        <>
                          <Check className="w-3 h-3 text-emerald-600" />
                          Tersalin
                        </>
                      ) : (
                        <>
                          <Copy className="w-3 h-3" />
                          Salin Skrip
                        </>
                      )}
                    </button>
                    <pre className="p-2.5 rounded-lg bg-slate-900 text-slate-100 text-[10px] overflow-x-auto leading-relaxed max-h-48">
                      <code>{generatedAppsScript}</code>
                    </pre>
                  </div>
                </div>
              )}
            </div>
          </div>
        </div>

        {/* KANAN: INTEGRASI GOOGLE DRIVE BUKTI KEDISIPLINAN */}
        <div className="xl:col-span-5 bg-white border border-amber-200/80 rounded-xl overflow-hidden shadow-2xs flex flex-col">
          <div className="h-1 bg-gradient-to-r from-amber-500 via-orange-500 to-rose-500" />
          <div className="p-3.5 space-y-2.5 flex-1 flex flex-col">
            <div className="flex flex-wrap items-center justify-between gap-2">
              <div className="flex items-center gap-2 min-w-0">
                <div className="w-8 h-8 rounded-lg bg-gradient-to-br from-amber-500 to-orange-600 text-white flex items-center justify-center shrink-0">
                  <FileCheck2 className="w-4 h-4" />
                </div>
                <div className="min-w-0">
                  <h3 className="text-xs sm:text-sm font-bold text-slate-900 truncate">
                    Drive Bukti Kedisiplinan
                  </h3>
                  <p className="text-[11px] text-slate-500 truncate">
                    Simpan foto &amp; dokumen pembinaan langsung ke Drive.
                  </p>
                </div>
              </div>

              <a
                href={`https://drive.google.com/drive/folders/${encodeURIComponent(
                  (evidenceDriveFolderIdDraft || DEFAULT_EVIDENCE_DRIVE_FOLDER_ID).trim()
                )}`}
                target="_blank"
                rel="noopener noreferrer"
                className="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-amber-50 border border-amber-200 text-[11px] font-semibold text-amber-800 hover:bg-amber-100 whitespace-nowrap shrink-0"
              >
                <FolderOpen className="w-3.5 h-3.5" />
                Buka Folder
              </a>
            </div>

            <div
              role="status"
              className={`flex items-center justify-between gap-2 px-3 py-2 rounded-lg border text-[11px] ${
                isEvidenceConnected
                  ? 'bg-emerald-50/90 border-emerald-200 text-emerald-950'
                  : 'bg-amber-50/90 border-amber-200 text-amber-950'
              }`}
            >
              <div className="flex items-center gap-2 min-w-0">
                <span
                  className={`w-6 h-6 rounded-md flex items-center justify-center shrink-0 ${
                    isEvidenceConnected ? 'bg-emerald-600 text-white' : 'bg-amber-500 text-white'
                  }`}
                >
                  {isEvidenceConnected ? <Wifi className="w-3.5 h-3.5" /> : <WifiOff className="w-3.5 h-3.5" />}
                </span>
                <div className="min-w-0">
                  <div className="font-bold">
                    {isEvidenceConnected ? 'Terhubung' : 'Terputus Hubungan'}
                  </div>
                  <div className="text-[11px] font-medium opacity-90 truncate">
                    {autoSettings.evidenceLastStatusMessage ||
                      (isEvidenceConnected
                        ? 'Folder Drive siap menerima bukti kedisiplinan.'
                        : 'Belum diuji koneksi ke folder Drive bukti.')}
                  </div>
                </div>
              </div>
              <div className="text-[10px] opacity-85 font-mono tabular-nums shrink-0 text-right">
                Cek: {formatDateTimeIndo(autoSettings.evidenceLastCheckedAt)}
              </div>
            </div>

            <div className="space-y-2 pt-0.5">
              <div>
                <label htmlFor="evidence-drive-url" className="block text-[11px] font-bold text-slate-700 mb-1">
                  URL Apps Script Khusus (Kosongkan = Ikut Drive Utama)
                </label>
                <div className="relative">
                  <Link2 className="w-3.5 h-3.5 text-slate-400 absolute left-2.5 top-1/2 -translate-y-1/2 pointer-events-none" />
                  <input
                    id="evidence-drive-url"
                    type="url"
                    value={evidenceDriveUrlDraft}
                    onChange={(e) => setEvidenceDriveUrlDraft(e.target.value)}
                    placeholder="Kosongkan untuk memakai URL Drive di samping..."
                    className="w-full pl-8 pr-2.5 py-1.5 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-amber-500/25 focus:border-amber-500"
                  />
                </div>
              </div>

              <div>
                <label htmlFor="evidence-drive-folder-id" className="block text-[11px] font-bold text-slate-700 mb-1">
                  ID / URL Folder Drive Bukti
                </label>
                <input
                  id="evidence-drive-folder-id"
                  type="text"
                  value={evidenceDriveFolderIdDraft}
                  onChange={(e) => setEvidenceDriveFolderIdDraft(e.target.value)}
                  placeholder={DEFAULT_EVIDENCE_DRIVE_FOLDER_ID}
                  className="w-full px-2.5 py-1.5 text-xs font-mono bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-amber-500/25 focus:border-amber-500"
                />
              </div>
            </div>

            <div className="flex flex-wrap items-center gap-1.5 pt-0.5">
              <button
                type="button"
                disabled={savingEvidenceConfig}
                onClick={() => void handleSaveEvidenceConfig()}
                className="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-white bg-amber-600 hover:bg-amber-700 disabled:opacity-60 rounded-lg cursor-pointer whitespace-nowrap shrink-0"
              >
                <Save className="w-3.5 h-3.5" />
                {savingEvidenceConfig ? 'Menyimpan...' : 'Simpan Drive Bukti'}
              </button>

              <button
                type="button"
                disabled={checkingEvidenceDrive}
                onClick={() => void handleCheckEvidenceDriveConnection()}
                className="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-emerald-700 bg-emerald-50 hover:bg-emerald-100 border border-emerald-200 disabled:opacity-60 rounded-lg cursor-pointer whitespace-nowrap shrink-0"
              >
                <RefreshCw className={`w-3.5 h-3.5 ${checkingEvidenceDrive ? 'animate-spin' : ''}`} />
                {checkingEvidenceDrive ? 'Menguji...' : 'Uji Koneksi'}
              </button>
            </div>

            <div className="border-t border-amber-100 pt-2 mt-auto">
              <button
                type="button"
                onClick={() => setShowEvidenceGuide((prev) => !prev)}
                className="w-full flex items-center justify-between py-1 text-left text-[11px] font-semibold text-amber-800 hover:text-amber-950 cursor-pointer"
              >
                <span>
                  Skrip Apps Script Folder Bukti (
                  <code className="font-mono">{evidenceDriveFolderIdDraft || DEFAULT_EVIDENCE_DRIVE_FOLDER_ID}</code>)
                </span>
                {showEvidenceGuide ? (
                  <ChevronUp className="w-3.5 h-3.5" />
                ) : (
                  <ChevronDown className="w-3.5 h-3.5" />
                )}
              </button>
              {showEvidenceGuide && (
                <div className="pt-2 space-y-2 text-[11px] text-slate-600">
                  <p>
                    Gunakan skrip terbaru dengan deploy <strong>New version</strong> untuk folder bukti{' '}
                    <code className="px-1 bg-slate-100 rounded text-slate-800">
                      {evidenceDriveFolderIdDraft || DEFAULT_EVIDENCE_DRIVE_FOLDER_ID}
                    </code>.
                  </p>
                  <div className="relative">
                    <button
                      type="button"
                      onClick={() => void handleCopyEvidenceAppsScript()}
                      className="absolute right-2 top-2 inline-flex items-center gap-1 px-2 py-1 text-[10px] font-semibold bg-white/90 hover:bg-white text-slate-700 border border-slate-300 rounded-md cursor-pointer"
                    >
                      {copiedEvidenceScript ? (
                        <>
                          <Check className="w-3 h-3 text-emerald-600" />
                          Tersalin
                        </>
                      ) : (
                        <>
                          <Copy className="w-3 h-3" />
                          Salin Skrip
                        </>
                      )}
                    </button>
                    <pre className="p-2.5 rounded-lg bg-slate-900 text-slate-100 text-[10px] overflow-x-auto leading-relaxed max-h-48">
                      <code>{generatedEvidenceAppsScript}</code>
                    </pre>
                  </div>
                </div>
              )}
            </div>
          </div>
        </div>
      </div>

      {/* BLOK 3: ARSIP DATA TERHAPUS (RECYCLE BIN) */}
      <div className="bg-white border border-emerald-200/80 rounded-xl overflow-hidden shadow-2xs">
        <div className="h-1 bg-gradient-to-r from-emerald-500 via-teal-500 to-cyan-500" />
        <div className="p-3.5 space-y-2.5">
          <div className="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-2">
            <div className="flex items-center gap-2.5 min-w-0">
              <div className="w-8 h-8 rounded-lg bg-gradient-to-br from-emerald-500 to-teal-600 text-white flex items-center justify-center shrink-0">
                <ArchiveRestore className="w-4 h-4" />
              </div>
              <div className="min-w-0">
                <h2 className="text-sm font-bold text-slate-900 leading-tight">
                  Arsip Data Terhapus (Recycle Bin)
                </h2>
                <p className="text-[11px] text-slate-500 leading-snug">
                  Data yang dihapus tersimpan sementara di sini agar mudah dipulihkan kembali.
                </p>
              </div>
            </div>

            <div className="flex flex-wrap items-center gap-1.5 shrink-0">
              <div className="relative w-full sm:w-52">
                <Search className="w-3.5 h-3.5 text-slate-400 absolute left-2.5 top-1/2 -translate-y-1/2 pointer-events-none" />
                <input
                  type="text"
                  value={searchQuery}
                  onChange={(e) => setSearchQuery(e.target.value)}
                  placeholder="Cari arsip terhapus..."
                  className="w-full pl-8 pr-2.5 py-1.5 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-emerald-500/25 focus:border-emerald-500"
                />
              </div>

              <select
                value={categoryFilter}
                onChange={(e) => setCategoryFilter(e.target.value)}
                className="px-2.5 py-1.5 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-emerald-500/25 focus:border-emerald-500 font-medium text-slate-700"
              >
                <option value="ALL">Semua ({trashItems.length})</option>
                {categories.map((cat) => (
                  <option key={cat} value={cat}>
                    {cat}
                  </option>
                ))}
              </select>

              <button
                type="button"
                onClick={() => void loadTrash()}
                className="inline-flex items-center gap-1 px-2.5 py-1.5 text-xs font-semibold text-slate-700 bg-slate-100 hover:bg-slate-200 rounded-lg cursor-pointer whitespace-nowrap shrink-0"
              >
                <RefreshCw className={`w-3.5 h-3.5 ${loadingTrash ? 'animate-spin' : ''}`} />
                Muat Ulang
              </button>

              {trashItems.length > 0 && (
                confirmClearAll ? (
                  <div className="inline-flex items-center gap-1 bg-rose-50 border border-rose-200 rounded-lg px-2 py-1">
                    <span className="text-[11px] font-semibold text-rose-700">Kosongkan?</span>
                    <button
                      type="button"
                      disabled={clearingAll}
                      onClick={() => void handleClearAllTrash()}
                      className="px-2 py-0.5 text-[11px] font-bold text-white bg-rose-600 hover:bg-rose-700 rounded cursor-pointer"
                    >
                      {clearingAll ? '...' : 'Ya'}
                    </button>
                    <button
                      type="button"
                      onClick={() => setConfirmClearAll(false)}
                      className="px-1.5 py-0.5 text-[11px] font-semibold text-slate-600 hover:text-slate-900 cursor-pointer"
                    >
                      Batal
                    </button>
                  </div>
                ) : (
                  <button
                    type="button"
                    onClick={() => setConfirmClearAll(true)}
                    className="inline-flex items-center gap-1 px-2.5 py-1.5 text-xs font-semibold text-rose-700 bg-rose-50 hover:bg-rose-100 border border-rose-200 rounded-lg cursor-pointer whitespace-nowrap shrink-0"
                  >
                    <Trash2 className="w-3.5 h-3.5" />
                    Kosongkan
                  </button>
                )
              )}
            </div>
          </div>

          {loadingTrash ? (
            <div className="py-6 text-center text-xs text-slate-500">Memuat arsip data terhapus...</div>
          ) : filteredTrash.length === 0 ? (
            <div className="py-6 text-center border border-dashed border-emerald-200 rounded-lg bg-emerald-50/30 space-y-1">
              <History className="w-6 h-6 text-emerald-300 mx-auto" />
              <div className="text-xs font-semibold text-slate-700">
                {trashItems.length === 0
                  ? 'Belum ada data terhapus di dalam arsip'
                  : 'Tidak ada arsip yang cocok dengan filter pencarian'}
              </div>
              <p className="text-[11px] text-slate-500 max-w-md mx-auto">
                Data siswa, kelas, absensi, materi, pelanggaran, akun, maupun seluruh data Ujian CBT 1 &amp; CBT 2 yang dihapus akan otomatis tersimpan di sini untuk dipulihkan.
              </p>
            </div>
          ) : (
            <div className="overflow-x-auto border border-slate-200 rounded-lg">
              <table className="w-full text-xs">
                <thead>
                  <tr className="border-b border-slate-200 bg-gradient-to-r from-emerald-50/80 via-teal-50/60 to-slate-50 text-left text-[11px] font-bold text-slate-700">
                    <th className="py-2 px-3">Waktu Dihapus</th>
                    <th className="py-2 px-3">Kategori</th>
                    <th className="py-2 px-3">Data &amp; Keterangan</th>
                    <th className="py-2 px-3">Dihapus Oleh</th>
                    <th className="py-2 px-3 text-right">Aksi</th>
                  </tr>
                </thead>
                <tbody className="divide-y divide-slate-100">
                  {filteredTrash.map((item) => (
                    <tr key={item.id} className="hover:bg-emerald-50/30">
                      <td className="py-2 px-3 text-[11px] text-slate-600 whitespace-nowrap font-mono tabular-nums">
                        {formatDateTimeIndo(item.deletedAt)}
                      </td>
                      <td className="py-2 px-3 whitespace-nowrap">
                        <span className="text-[11px] font-semibold text-indigo-700">
                          {item.categoryLabel}
                        </span>
                      </td>
                      <td className="py-2 px-3">
                        <div className="font-semibold text-slate-900 flex items-center gap-1.5">
                          <span>{item.title}</span>
                          {item.itemCount > 1 && (
                            <span className="text-[10px] font-mono tabular-nums font-bold text-amber-700">
                              ({item.itemCount} item)
                            </span>
                          )}
                        </div>
                        {item.detail && (
                          <div className="text-[11px] text-slate-500 leading-tight">{item.detail}</div>
                        )}
                      </td>
                      <td className="py-2 px-3 text-[11px] text-slate-600 whitespace-nowrap">
                        {item.deletedBy || 'Admin'}
                      </td>
                      <td className="py-2 px-3 text-right whitespace-nowrap">
                        <div className="inline-flex items-center gap-1">
                          <button
                            type="button"
                            disabled={restoringId === item.id}
                            onClick={() => void handleRestoreTrashItem(item)}
                            className="inline-flex items-center gap-1 px-2.5 py-1 text-[11px] font-semibold text-white bg-emerald-600 hover:bg-emerald-700 disabled:opacity-60 rounded-md cursor-pointer"
                          >
                            <RotateCcw className="w-3 h-3" />
                            {restoringId === item.id ? '...' : 'Pulihkan'}
                          </button>

                          {confirmDeleteId === item.id ? (
                            <span className="inline-flex items-center gap-1 ml-0.5">
                              <button
                                type="button"
                                disabled={deletingId === item.id}
                                onClick={() => void handleDeleteTrashPermanent(item.id)}
                                className="px-2 py-1 text-[11px] font-bold text-white bg-rose-600 hover:bg-rose-700 rounded-md cursor-pointer"
                              >
                                {deletingId === item.id ? '...' : 'Hapus'}
                              </button>
                              <button
                                type="button"
                                onClick={() => setConfirmDeleteId(null)}
                                className="px-1.5 py-1 text-[11px] font-semibold text-slate-600 hover:text-slate-900 cursor-pointer"
                              >
                                Batal
                              </button>
                            </span>
                          ) : (
                            <button
                              type="button"
                              onClick={() => setConfirmDeleteId(item.id)}
                              title="Hapus permanen dari arsip"
                              className="p-1 text-slate-400 hover:text-rose-600 hover:bg-rose-50 rounded-md cursor-pointer"
                            >
                              <Trash2 className="w-3.5 h-3.5" />
                            </button>
                          )}
                        </div>
                      </td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
          )}
        </div>
      </div>
    </div>
  );
}
