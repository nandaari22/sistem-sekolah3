import React, { useState, useEffect, useMemo, useRef } from 'react';
import { createPortal } from 'react-dom';
import {
  CheckCircle2,
  Clock,
  ChevronLeft,
  ChevronRight,
  LayoutGrid,
  Volume2,
  Video,
  Image as ImageIcon,
  X,
  Flag,
  Lock,
  ShieldAlert,
  Play,
  BookOpenCheck,
  KeyRound,
  User,
  UserCheck,
  Users,
  IdCard,
  ClipboardList,
  ListChecks,
  GraduationCap,
  Award,
  Sparkles,
  LogOut,
  ArrowLeft,
  UserX,
  BellRing,
} from 'lucide-react';
import { apiFetch } from './api.ts';
import { MathText } from './MathText.tsx';
import { DEFAULT_LOGIN_LOGO_URL, resolveMediaAssetUrl } from '../../utils/loginDefaults.ts';
import type { CbtAdmin, CbtJawaban, CbtNilai, CbtSiswa, CbtSiswaUjian, CbtUjian } from './types.ts';

interface ExamItem {
  answer: CbtJawaban;
  question: {
    Urut: number;
    XNomerSoal: number;
    XJenisSoal: number;
    XTanya: string;
    XAudioTanya: string;
    XVideoTanya: string;
    XGambarTanya: string;
    XKategori: number;
  } | null;
  options: { letter: string; num: number; text: string; image?: string }[];
}

type ExamChoice = CbtUjian & {
  XNamaMapel?: string;
  XPaketSoal?: string;
  attemptStatus?: string;
  scheduleStatus?: 'upcoming' | 'open' | 'ended' | 'inactive';
};

function getLocalTodayIsoPortal(): string {
  const d = new Date();
  return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
}

function toTimeShortPortal(raw?: string | null, fallback = '07:00'): string {
  const m = String(raw || '').trim().match(/^(\d{1,2}):(\d{2})/);
  if (!m) return fallback;
  return `${String(Math.min(23, Math.max(0, Number(m[1])))).padStart(2, '0')}:${String(Math.min(59, Math.max(0, Number(m[2])))).padStart(2, '0')}`;
}

function toTimeHmsPortal(raw?: string | null, fallback = '07:00:00'): string {
  const m = String(raw || '').trim().match(/^(\d{1,2}):(\d{2})(?::(\d{2}))?$/);
  if (!m) return fallback;
  return `${String(Math.min(23, Math.max(0, Number(m[1])))).padStart(2, '0')}:${String(Math.min(59, Math.max(0, Number(m[2])))).padStart(2, '0')}:${String(Math.min(59, Math.max(0, Number(m[3] || 0)))).padStart(2, '0')}`;
}

function formatDateIdPortal(iso?: string | null): string {
  const m = String(iso || '').trim().match(/^(\d{4})-(\d{2})-(\d{2})$/);
  return m ? `${m[3]}/${m[2]}/${m[1]}` : String(iso || '-');
}

function evaluatePortalExamSchedule(exam: ExamChoice | null): {
  state: 'upcoming' | 'open' | 'ended' | 'inactive';
  rangeLabel: string;
  message: string;
} {
  if (!exam) return { state: 'inactive', rangeLabel: '-', message: '' };
  const startDate = exam.XTglUjian || getLocalTodayIsoPortal();
  const startTime = toTimeHmsPortal(exam.XJamUjian, '00:00:00');
  const endDate = (exam.XTglSelesai || '').trim() || startDate;
  const endTime = toTimeHmsPortal(exam.XBatasMasuk, '23:59:00');
  const rangeLabel = `${formatDateIdPortal(startDate)} ${startTime.slice(0, 5)} – ${formatDateIdPortal(endDate)} ${endTime.slice(0, 5)}`;
  if (exam.XStatusUjian !== '1') {
    return { state: 'inactive', rangeLabel, message: 'Jadwal ujian belum diaktifkan.' };
  }
  const now = new Date();
  const nowKey = `${getLocalTodayIsoPortal()} ${String(now.getHours()).padStart(2, '0')}:${String(now.getMinutes()).padStart(2, '0')}:${String(now.getSeconds()).padStart(2, '0')}`;
  if (nowKey < `${startDate} ${startTime}`) {
    return {
      state: 'upcoming',
      rangeLabel,
      message: `Ujian belum dimulai. Jadwal dibuka mulai ${formatDateIdPortal(startDate)} pukul ${startTime.slice(0, 5)}.`,
    };
  }
  if (nowKey > `${endDate} ${endTime}`) {
    return {
      state: 'ended',
      rangeLabel,
      message: `Waktu jadwal ujian telah berakhir pada ${formatDateIdPortal(endDate)} pukul ${endTime.slice(0, 5)}.`,
    };
  }
  return { state: 'open', rangeLabel, message: '' };
}

interface Props {
  school: CbtAdmin | null;
  schoolName?: string;
  schoolLogo?: string;
  initialStudent: CbtSiswa | null;
  initialActiveExam: ExamChoice | null;
  activeExams?: ExamChoice[];
  initialAttemptStatus?: string;
  isClassAccount?: boolean;
  accountLabel?: string;
  schoolClasses?: { id: string; name: string }[];
  schoolStudents?: { id: string; nis: string; name: string; classId: string; gender: 'L' | 'P' }[];
  onLogout?: () => void;
  onBackDashboard?: () => void;
  allStudents?: CbtSiswa[];
  onSelectStudent?: (nomerUjian: string) => void;
  onBackPortal?: () => void;
  onExamActiveChange?: (active: boolean) => void;
  onDataChanged: () => void;
}

type Stage = 'confirm' | 'exam' | 'done';

function parseDurationToSeconds(hms: string): number {
  const parts = (hms || '01:00:00').split(':').map((p) => Number(p) || 0);
  if (parts.length === 3) return parts[0] * 3600 + parts[1] * 60 + parts[2];
  if (parts.length === 2) return parts[0] * 60 + parts[1];
  return 3600;
}

function formatSeconds(sec: number): string {
  const s = Math.max(0, sec);
  const h = Math.floor(s / 3600);
  const m = Math.floor((s % 3600) / 60);
  const rem = s % 60;
  return [h, m, rem].map((v) => String(v).padStart(2, '0')).join(':');
}

function isPlayableMediaUrl(raw?: string): boolean {
  const s = resolveMediaAssetUrl(raw);
  return /^(data:|blob:|https?:\/\/|\/)/i.test(s);
}

function getStudentInitials(name?: string): string {
  const clean = String(name || '').trim();
  if (!clean) return 'PS';
  const parts = clean.split(/\s+/).filter(Boolean);
  if (parts.length === 1) return parts[0].slice(0, 2).toUpperCase();
  return (parts[0][0] + parts[1][0]).toUpperCase();
}

function getTimerBadgeClass(sec: number): string {
  if (sec <= 300) {
    return 'bg-gradient-to-r from-rose-600 to-red-600 text-white shadow-sm';
  }
  if (sec <= 600) {
    return 'bg-gradient-to-r from-amber-500 to-orange-500 text-white shadow-sm';
  }
  return 'bg-gradient-to-r from-sky-500 to-indigo-600 text-white shadow-sm';
}

const PORTAL_BANNER_SRC = '/src/assets/images/exam_portal_banner_1797768114201.jpg';
const EXAM_LOCK_CHANNEL_NAME = 'sksd_cbt_exam_lock';
const EXAM_TAB_PING_KEY = 'sksd_cbt_tab_ping';
const EXAM_SLEEP_STORAGE_KEY = 'sksd_cbt_mobile_sleep_at';
const EXAM_TAB_ID = `cbt_tab_${Math.random().toString(36).slice(2)}_${Date.now()}`;

function formatSleepDurationLabel(sec: number): string {
  const s = Math.max(1, Math.floor(sec));
  if (s < 60) return `${s} detik`;
  const m = Math.floor(s / 60);
  const rem = s % 60;
  return rem > 0 ? `${m} menit ${rem} detik (${s} detik)` : `${m} menit (${s} detik)`;
}

function isMobileExamDevice(): boolean {
  if (typeof window === 'undefined' || typeof navigator === 'undefined') return false;
  const ua = navigator.userAgent || '';
  if (/Android|webOS|iPhone|iPad|iPod|BlackBerry|IEMobile|Opera Mini/i.test(ua)) return true;
  if (/Macintosh/i.test(ua) && (navigator.maxTouchPoints || 0) > 1) return true;
  const isCoarse = window.matchMedia?.('(pointer: coarse)').matches ?? false;
  const minDim = Math.min(window.innerWidth || 0, window.screen?.width || 9999);
  return isCoarse && minDim <= 1024;
}

export const StudentPortal: React.FC<Props> = ({
  school,
  schoolName,
  schoolLogo,
  initialStudent,
  initialActiveExam,
  activeExams,
  initialAttemptStatus = '0',
  isClassAccount = false,
  accountLabel,
  schoolClasses,
  schoolStudents,
  onLogout,
  onBackDashboard,
  allStudents,
  onSelectStudent,
  onBackPortal,
  onExamActiveChange,
  onDataChanged,
}) => {
  const [stage, setStage] = useState<Stage>('confirm');
  const [error, setError] = useState('');
  const [loading, setLoading] = useState(false);

  const [student, setStudent] = useState<CbtSiswa | null>(initialStudent);
  const [activeExam, setActiveExam] = useState<ExamChoice | null>(initialActiveExam);
  const [attemptStatus, setAttemptStatus] = useState(initialAttemptStatus);
  const [tokenInput, setTokenInput] = useState('');
  const [mediaLoadFailed, setMediaLoadFailed] = useState<Record<string, boolean>>({});
  const prevStudentNomerRef = useRef<string | undefined>(initialStudent?.XNomerUjian);

  const [attempt, setAttempt] = useState<CbtSiswaUjian | null>(null);
  const [items, setItems] = useState<ExamItem[]>([]);
  const [currentIdx, setCurrentIdx] = useState(0);
  const [fontScale, setFontScale] = useState<'sm' | 'md' | 'lg'>('md');
  const [showGrid, setShowGrid] = useState(false);
  const [confirmFinishModal, setConfirmFinishModal] = useState(false);
  const [remainingSec, setRemainingSec] = useState(3600);
  const [resultNilai, setResultNilai] = useState<CbtNilai | null>(null);
  const [forcedExitReason, setForcedExitReason] = useState('');
  const [mobileResumeNotice, setMobileResumeNotice] = useState('');
  const [bannerFailed, setBannerFailed] = useState(false);
  const [logoFailed, setLogoFailed] = useState(false);
  const [logoUseDefault, setLogoUseDefault] = useState(false);
  const [showClassNotifToast, setShowClassNotifToast] = useState(true);

  const primarySchoolLogo = useMemo(
    () => resolveMediaAssetUrl(schoolLogo || school?.XLogo || DEFAULT_LOGIN_LOGO_URL),
    [schoolLogo, school?.XLogo]
  );
  const defaultSchoolLogo = useMemo(
    () => resolveMediaAssetUrl(DEFAULT_LOGIN_LOGO_URL),
    []
  );
  const resolvedSchoolLogo =
    logoUseDefault && defaultSchoolLogo ? defaultSchoolLogo : primarySchoolLogo;

  const handleSchoolLogoError = () => {
    if (!logoUseDefault && defaultSchoolLogo && primarySchoolLogo !== defaultSchoolLogo) {
      setLogoUseDefault(true);
    } else {
      setLogoFailed(true);
    }
  };

  useEffect(() => {
    setLogoFailed(false);
    setLogoUseDefault(false);
  }, [primarySchoolLogo]);

  useEffect(() => {
    if (isClassAccount) {
      setShowClassNotifToast(true);
    }
  }, [isClassAccount]);

  const stageRef = useRef<Stage>('confirm');
  const studentRef = useRef<CbtSiswa | null>(initialStudent);
  const activeExamRef = useRef<ExamChoice | null>(initialActiveExam);
  const remainingSecRef = useRef(3600);
  const examArmedRef = useRef(false);
  const finishingRef = useRef(false);

  stageRef.current = stage;
  studentRef.current = student;
  activeExamRef.current = activeExam;
  remainingSecRef.current = remainingSec;

  const inProgressExam = useMemo(
    () =>
      (activeExams || []).find(
        (ex) => ex.attemptStatus === '1' && evaluatePortalExamSchedule(ex).state === 'open'
      ) || null,
    [activeExams]
  );

  useEffect(() => {
    const nextNomer = initialStudent?.XNomerUjian;
    const studentChanged = nextNomer !== prevStudentNomerRef.current;
    prevStudentNomerRef.current = nextNomer;
    setStudent(initialStudent);

    if (studentChanged) {
      const preferred =
        (activeExams || []).find((ex) => ex.attemptStatus === '1') || initialActiveExam;
      setActiveExam(preferred);
      setAttemptStatus(preferred?.attemptStatus || initialAttemptStatus || '0');
      setTokenInput('');
      setAttempt(null);
      setItems([]);
      setResultNilai(null);
      setForcedExitReason('');
      setConfirmFinishModal(false);
      setError('');
      setStage('confirm');
      return;
    }

    if (stage === 'confirm') {
      const currentMatch = (activeExams || []).find(
        (ex) => ex.XTokenUjian === activeExam?.XTokenUjian
      );
      const matched =
        currentMatch ||
        (activeExams || []).find((ex) => ex.attemptStatus === '1') ||
        initialActiveExam;
      setActiveExam(matched);
      setAttemptStatus(matched?.attemptStatus || initialAttemptStatus || '0');
    }
  }, [initialStudent, initialActiveExam, activeExams, initialAttemptStatus, stage]);

  useEffect(() => {
    if (stage !== 'exam') return;
    const timer = setInterval(() => {
      setRemainingSec((prev) => {
        if (prev <= 1) {
          clearInterval(timer);
          void finishExamSession('');
          return 0;
        }
        const next = prev - 1;
        if (next % 15 === 0 && student && activeExam) {
          void apiFetch('/api/exam/heartbeat', {
            method: 'POST',
            body: JSON.stringify({
              nomerUjian: student.XNomerUjian,
              token: activeExam.XTokenUjian,
              sisaWaktu: formatSeconds(next),
            }),
          }).catch(() => {});
        }
        return next;
      });
    }, 1000);
    return () => clearInterval(timer);
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [stage, student?.XNomerUjian, activeExam?.XTokenUjian]);

  const finishExamSession = async (exitReason = '') => {
    const activeStu = studentRef.current;
    const activeEx = activeExamRef.current;
    if (!activeStu || !activeEx || finishingRef.current) return;
    finishingRef.current = true;
    examArmedRef.current = false;
    setMobileResumeNotice('');
    setLoading(true);

    try {
      sessionStorage.removeItem(`cbt_idx_${activeStu.XNomerUjian}_${activeEx.XTokenUjian}`);
    } catch {
      // ignore
    }

    try {
      const res = await apiFetch('/api/exam/finish', {
        method: 'POST',
        body: JSON.stringify({
          nomerUjian: activeStu.XNomerUjian,
          token: activeEx.XTokenUjian,
        }),
      });
      setResultNilai(res.nilai);
      setForcedExitReason(exitReason);
      setConfirmFinishModal(false);
      setStage('done');
      onDataChanged();
    } catch (err: any) {
      if (exitReason) {
        setForcedExitReason(exitReason);
        setConfirmFinishModal(false);
        setStage('done');
        onDataChanged();
      } else {
        setError(err.message);
      }
    } finally {
      setLoading(false);
      finishingRef.current = false;
    }
  };

  // Inform parent shell to auto-hide sidebar/menu button while exam is active
  useEffect(() => {
    onExamActiveChange?.(stage === 'exam');
    return () => {
      onExamActiveChange?.(false);
    };
  }, [stage, onExamActiveChange]);

  // Notify other tabs whenever a new portal tab is opened so active exam tabs detect new-tab violations immediately
  useEffect(() => {
    if (isClassAccount) return;
    const payload = { type: 'CBT_PORTAL_TAB_PING', tabId: EXAM_TAB_ID, ts: Date.now() };
    try {
      const ch = typeof BroadcastChannel !== 'undefined' ? new BroadcastChannel(EXAM_LOCK_CHANNEL_NAME) : null;
      if (ch) {
        ch.postMessage(payload);
        ch.close();
      }
    } catch {
      // ignore
    }
    try {
      localStorage.setItem(EXAM_TAB_PING_KEY, JSON.stringify(payload));
    } catch {
      // ignore
    }
  }, [isClassAccount]);

  // Forced-exit lock during active exam: allow brief mobile screen-off, exit on new tab or minimize
  useEffect(() => {
    if (stage !== 'exam') return;

    const prevOverflow = document.body.style.overflow;
    const prevOverscroll = document.documentElement.style.overscrollBehavior;
    document.body.style.overflow = 'hidden';
    document.documentElement.style.overscrollBehavior = 'none';
    document.documentElement.classList.add('cbt-exam-locked');
    document.body.classList.add('cbt-exam-locked');
    finishingRef.current = false;
    examArmedRef.current = false;
    setMobileResumeNotice('');

    const isMobile = isMobileExamDevice();
    let hiddenAt: number | null = null;
    try {
      const savedSleep = window.localStorage.getItem(EXAM_SLEEP_STORAGE_KEY);
      if (savedSleep) {
        const parsed = Number(savedSleep);
        if (Number.isFinite(parsed) && parsed > 0) hiddenAt = parsed;
      }
      window.localStorage.removeItem(EXAM_SLEEP_STORAGE_KEY);
    } catch {
      // ignore
    }
    let mobileResumeNoticeTimer: number | null = null;
    let blurCheckTimer: number | null = null;
    let blurSecondaryTimer: number | null = null;
    let wakeLockSentinel: { release: () => Promise<void> } | null = null;
    let lockChannel: BroadcastChannel | null = null;
    const initialViewport = {
      w: window.innerWidth || 0,
      h: window.innerHeight || 0,
    };

    const requestWakeLock = async () => {
      try {
        const nav = navigator as Navigator & {
          wakeLock?: { request: (type: 'screen') => Promise<{ release: () => Promise<void> }> };
        };
        if (nav.wakeLock && typeof nav.wakeLock.request === 'function' && !document.hidden) {
          wakeLockSentinel = await nav.wakeLock.request('screen');
        }
      } catch {
        // ignore if unsupported or battery saver blocks wake lock
      }
    };

    const releaseWakeLock = () => {
      if (wakeLockSentinel) {
        try {
          void wakeLockSentinel.release();
        } catch {
          // ignore
        }
        wakeLockSentinel = null;
      }
    };

    void requestWakeLock();

    const armTimer = window.setTimeout(() => {
      examArmedRef.current = true;
    }, 1200);

    try {
      window.history.pushState({ cbtExamLock: true }, '', window.location.href);
    } catch {
      // ignore
    }

    const triggerForcedExit = (reason: string) => {
      if (stageRef.current !== 'exam' || !examArmedRef.current || finishingRef.current) return;
      void finishExamSession(reason);
    };

    const recordMobileSleepStart = () => {
      if (hiddenAt !== null) return;
      const now = Date.now();
      hiddenAt = now;
      try {
        window.localStorage.setItem(EXAM_SLEEP_STORAGE_KEY, String(now));
      } catch {
        // ignore
      }
    };

    const handleMobileResume = () => {
      if (stageRef.current !== 'exam' || finishingRef.current) return;
      if (blurCheckTimer !== null) {
        window.clearTimeout(blurCheckTimer);
        blurCheckTimer = null;
      }
      if (blurSecondaryTimer !== null) {
        window.clearTimeout(blurSecondaryTimer);
        blurSecondaryTimer = null;
      }
      let sleepStart = hiddenAt;
      if (sleepStart === null) {
        try {
          const saved = window.localStorage.getItem(EXAM_SLEEP_STORAGE_KEY);
          if (saved) {
            const parsed = Number(saved);
            if (Number.isFinite(parsed) && parsed > 0) sleepStart = parsed;
          }
        } catch {
          // ignore
        }
      }
      hiddenAt = null;
      try {
        window.localStorage.removeItem(EXAM_SLEEP_STORAGE_KEY);
      } catch {
        // ignore
      }
      void requestWakeLock();

      if (sleepStart === null) return;
      const elapsedMs = Math.max(0, Date.now() - sleepStart);
      if (elapsedMs >= 800) {
        const lostSec = Math.max(1, Math.floor(elapsedMs / 1000));
        const nextRem = Math.max(0, remainingSecRef.current - Math.floor(elapsedMs / 1000));
        remainingSecRef.current = nextRem;
        setRemainingSec(nextRem);
        if (nextRem <= 0) {
          void finishExamSession('Waktu ujian telah habis.');
          return;
        }
        setMobileResumeNotice(
          `Layar HP sempat nonaktif/sleep selama ${formatSleepDurationLabel(lostSec)}. Ujian tetap dilanjutkan selama waktu masih tersedia.`
        );
        if (mobileResumeNoticeTimer !== null) {
          window.clearTimeout(mobileResumeNoticeTimer);
        }
        mobileResumeNoticeTimer = window.setTimeout(() => {
          mobileResumeNoticeTimer = null;
          setMobileResumeNotice('');
        }, 7000);
      }
    };

    const handleVisibilityChange = () => {
      if (stageRef.current !== 'exam' || !examArmedRef.current || finishingRef.current) return;

      if (!isMobile) {
        if (document.hidden) {
          triggerForcedExit(
            'Anda terdeteksi membuka tab baru, berpindah jendela, atau meminimalkan browser ujian. Sesi ujian otomatis dianggap selesai.'
          );
        }
        return;
      }

      if (document.hidden) {
        recordMobileSleepStart();
      } else {
        handleMobileResume();
      }
    };

    const handleWindowFocus = () => {
      if (blurCheckTimer !== null) {
        window.clearTimeout(blurCheckTimer);
        blurCheckTimer = null;
      }
      if (isMobile && !document.hidden) {
        handleMobileResume();
      }
    };

    const handleWindowBlur = () => {
      if (stageRef.current !== 'exam' || !examArmedRef.current || finishingRef.current) return;
      if (blurCheckTimer !== null) window.clearTimeout(blurCheckTimer);
      if (blurSecondaryTimer !== null) window.clearTimeout(blurSecondaryTimer);

      // Mobile sleep/lock-screen/notification shade can trigger blur briefly; split-screen & new tab are guarded separately
      if (isMobile) return;

      blurCheckTimer = window.setTimeout(() => {
        blurCheckTimer = null;
        if (
          stageRef.current === 'exam' &&
          examArmedRef.current &&
          !finishingRef.current &&
          (!document.hasFocus() || document.hidden)
        ) {
          triggerForcedExit(
            'Anda terdeteksi membuka tab baru, berpindah aplikasi, atau meminimalkan jendela ujian. Sesi ujian otomatis dianggap selesai.'
          );
        }
      }, 350);
    };

    const handleWindowResize = () => {
      if (stageRef.current !== 'exam' || !examArmedRef.current || finishingRef.current) return;
      if (!isMobile) {
        if (window.outerHeight < 120 || window.outerWidth < 120) {
          triggerForcedExit(
            'Anda terdeteksi meminimalkan jendela browser ujian. Sesi ujian otomatis dianggap selesai.'
          );
        }
        return;
      }
      const vw = window.visualViewport?.width || window.innerWidth;
      const vh = window.visualViewport?.height || window.innerHeight;
      if (initialViewport.w > 0 && vw < initialViewport.w * 0.72) {
        triggerForcedExit(
          'Terdeteksi membuat layar HP menjadi 2 (split-screen) saat ujian berlangsung. Sesi ujian otomatis dianggap selesai.'
        );
        return;
      }
      const activeTag = (document.activeElement as HTMLElement | null)?.tagName;
      if (activeTag === 'INPUT' || activeTag === 'TEXTAREA') return;
      if (initialViewport.h > 0 && vh < initialViewport.h * 0.55) {
        triggerForcedExit(
          'Terdeteksi membuat layar HP menjadi 2 (split-screen) saat ujian berlangsung. Sesi ujian otomatis dianggap selesai.'
        );
      }
    };

    const handleNewTabSignal = (raw: unknown) => {
      if (!raw || typeof raw !== 'object') return;
      const msg = raw as { type?: string; tabId?: string; ts?: number };
      if (msg.type === 'CBT_PORTAL_TAB_PING' && msg.tabId && msg.tabId !== EXAM_TAB_ID) {
        if (typeof msg.ts === 'number' && Date.now() - msg.ts > 10000) return;
        triggerForcedExit(
          'Anda terdeteksi membuka tab browser baru saat ujian berlangsung. Sesi ujian otomatis dianggap selesai.'
        );
      }
    };

    try {
      if (typeof BroadcastChannel !== 'undefined') {
        lockChannel = new BroadcastChannel(EXAM_LOCK_CHANNEL_NAME);
        lockChannel.onmessage = (event) => {
          handleNewTabSignal(event.data);
        };
      }
    } catch {
      // ignore
    }

    const handleStoragePing = (e: StorageEvent) => {
      if (e.key !== EXAM_TAB_PING_KEY || !e.newValue) return;
      try {
        handleNewTabSignal(JSON.parse(e.newValue));
      } catch {
        // ignore
      }
    };

    const handlePopState = () => {
      if (stageRef.current !== 'exam') return;
      try {
        window.history.pushState({ cbtExamLock: true }, '', window.location.href);
      } catch {
        // ignore
      }
      triggerForcedExit(
        'Anda mencoba kembali/keluar dari halaman ujian. Sesi ujian otomatis dianggap selesai.'
      );
    };

    const handleBeforeUnload = (e: BeforeUnloadEvent) => {
      if (stageRef.current !== 'exam' || finishingRef.current) return;
      e.preventDefault();
      e.returnValue = 'Keluar dari halaman ujian akan menganggap ujian selesai.';
    };

    const handlePageHide = (e: PageTransitionEvent) => {
      if (isMobile) {
        if (stageRef.current === 'exam' && !finishingRef.current && examArmedRef.current) {
          recordMobileSleepStart();
        }
        return;
      }
      if (e.persisted || stageRef.current !== 'exam' || finishingRef.current) return;
      const activeStu = studentRef.current;
      const activeEx = activeExamRef.current;
      if (!activeStu || !activeEx) return;
      finishingRef.current = true;
      try {
        void fetch('/api/cbt/exam/finish', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({
            nomerUjian: activeStu.XNomerUjian,
            token: activeEx.XTokenUjian,
          }),
          keepalive: true,
        });
      } catch {
        // ignore
      }
    };

    const handleKeyDown = (e: KeyboardEvent) => {
      const target = e.target as HTMLElement | null;
      const isTextArea = target?.tagName === 'TEXTAREA';
      const key = e.key.toLowerCase();

      if (
        e.key === 'Escape' ||
        e.key === 'F5' ||
        e.key === 'F11' ||
        e.key === 'F12' ||
        e.key === 'PrintScreen' ||
        (e.altKey && (e.key === 'ArrowLeft' || e.key === 'ArrowRight')) ||
        ((e.ctrlKey || e.metaKey) && ['r', 'w', 't', 'n', 'p', 'u', 's'].includes(key)) ||
        ((e.ctrlKey || e.metaKey) && e.shiftKey && ['i', 'j', 'c'].includes(key)) ||
        (!isTextArea && (e.ctrlKey || e.metaKey) && ['c', 'v', 'x', 'a'].includes(key))
      ) {
        e.preventDefault();
        e.stopPropagation();
      }
    };

    const handleContextMenu = (e: MouseEvent) => {
      e.preventDefault();
    };

    document.addEventListener('visibilitychange', handleVisibilityChange);
    window.addEventListener('blur', handleWindowBlur);
    window.addEventListener('focus', handleWindowFocus);
    window.addEventListener('pageshow', handleWindowFocus);
    window.addEventListener('resize', handleWindowResize);
    window.visualViewport?.addEventListener('resize', handleWindowResize);
    window.addEventListener('storage', handleStoragePing);
    window.addEventListener('popstate', handlePopState);
    window.addEventListener('beforeunload', handleBeforeUnload);
    window.addEventListener('pagehide', handlePageHide);
    window.addEventListener('keydown', handleKeyDown, true);
    document.addEventListener('contextmenu', handleContextMenu);

    return () => {
      window.clearTimeout(armTimer);
      if (mobileResumeNoticeTimer !== null) window.clearTimeout(mobileResumeNoticeTimer);
      if (blurCheckTimer !== null) window.clearTimeout(blurCheckTimer);
      if (blurSecondaryTimer !== null) window.clearTimeout(blurSecondaryTimer);
      try {
        window.localStorage.removeItem(EXAM_SLEEP_STORAGE_KEY);
      } catch {
        // ignore
      }
      releaseWakeLock();
      if (lockChannel) {
        try {
          lockChannel.close();
        } catch {
          // ignore
        }
      }
      document.body.style.overflow = prevOverflow;
      document.documentElement.style.overscrollBehavior = prevOverscroll;
      document.documentElement.classList.remove('cbt-exam-locked');
      document.body.classList.remove('cbt-exam-locked');
      document.removeEventListener('visibilitychange', handleVisibilityChange);
      window.removeEventListener('blur', handleWindowBlur);
      window.removeEventListener('focus', handleWindowFocus);
      window.removeEventListener('pageshow', handleWindowFocus);
      window.removeEventListener('resize', handleWindowResize);
      window.visualViewport?.removeEventListener('resize', handleWindowResize);
      window.removeEventListener('storage', handleStoragePing);
      window.removeEventListener('popstate', handlePopState);
      window.removeEventListener('beforeunload', handleBeforeUnload);
      window.removeEventListener('pagehide', handlePageHide);
      window.removeEventListener('keydown', handleKeyDown, true);
      document.removeEventListener('contextmenu', handleContextMenu);
    };
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [stage]);

  // Persist current question index so Lanjutkan Ujian resumes at last viewed question
  useEffect(() => {
    if (stage !== 'exam' || !student || !activeExam) return;
    try {
      sessionStorage.setItem(`cbt_idx_${student.XNomerUjian}_${activeExam.XTokenUjian}`, String(currentIdx));
    } catch {
      // ignore
    }
  }, [stage, currentIdx, student, activeExam]);

  const startOrResumeExam = async (chosenExam?: ExamChoice | null) => {
    if (!student) return;
    const targetExam = chosenExam || activeExam;
    const targetStatus = targetExam?.attemptStatus || attemptStatus;
    const typedToken = tokenInput.trim().toUpperCase();
    const resolvedToken =
      typedToken || (targetStatus === '1' && targetExam?.XTokenUjian ? targetExam.XTokenUjian : '');

    if (!resolvedToken) {
      setError('Token ujian wajib diisi.');
      return;
    }

    setError('');
    setLoading(true);

    try {
      await apiFetch('/api/exam/confirm', {
        method: 'POST',
        body: JSON.stringify({ nomerUjian: student.XNomerUjian, token: resolvedToken }),
      });
      const started = await apiFetch('/api/exam/start', {
        method: 'POST',
        body: JSON.stringify({ nomerUjian: student.XNomerUjian, token: resolvedToken }),
      });
      const baseSec = parseDurationToSeconds(started.exam.XLamaUjian || '01:00:00');
      const savedSec = started.attempt?.XSisaWaktu ? parseDurationToSeconds(started.attempt.XSisaWaktu) : baseSec;
      const resumeSec = savedSec > 0 && savedSec <= baseSec ? savedSec : baseSec;

      const loadedItems: ExamItem[] = started.items || [];
      let resumeIdx = 0;
      try {
        const storedIdx = Number(
          sessionStorage.getItem(`cbt_idx_${student.XNomerUjian}_${started.exam.XTokenUjian}`) || '0'
        );
        if (!Number.isNaN(storedIdx) && storedIdx >= 0 && storedIdx < loadedItems.length) {
          resumeIdx = storedIdx;
        }
      } catch {
        // ignore
      }

      setAttempt(started.attempt);
      setActiveExam(started.exam);
      setAttemptStatus(started.attempt?.XStatusUjian || '1');
      setItems(loadedItems);
      setMediaLoadFailed({});
      setCurrentIdx(resumeIdx);
      setRemainingSec(resumeSec);
      setForcedExitReason('');
      setConfirmFinishModal(false);
      setStage('exam');
      onDataChanged();
    } catch (err: any) {
      setError(err.message);
    } finally {
      setLoading(false);
    }
  };

  const handleStartExam = async (e: React.FormEvent) => {
    e.preventDefault();
    await startOrResumeExam();
  };

  const currentItem = items[currentIdx];

  const handleSelectOption = async (letter: string) => {
    if (!student || !activeExam || !currentItem) return;
    setItems((prev) =>
      prev.map((it, i) =>
        i === currentIdx ? { ...it, answer: { ...it.answer, XJawaban: letter } } : it
      )
    );
    try {
      const res = await apiFetch('/api/exam/save-answer', {
        method: 'POST',
        body: JSON.stringify({
          nomerUjian: student.XNomerUjian,
          token: activeExam.XTokenUjian,
          urut: currentItem.answer.Urut,
          jawaban: letter,
        }),
      });
      setItems((prev) =>
        prev.map((it, i) => (i === currentIdx ? { ...it, answer: res.answer } : it))
      );
    } catch (err: any) {
      setError(err.message);
    }
  };

  const handleEssayChange = (text: string) => {
    setItems((prev) =>
      prev.map((it, i) =>
        i === currentIdx ? { ...it, answer: { ...it.answer, XJawabanEsai: text } } : it
      )
    );
  };

  const handleEssayBlur = async () => {
    if (!student || !activeExam || !currentItem) return;
    try {
      await apiFetch('/api/exam/save-answer', {
        method: 'POST',
        body: JSON.stringify({
          nomerUjian: student.XNomerUjian,
          token: activeExam.XTokenUjian,
          urut: currentItem.answer.Urut,
          jawaban: currentItem.answer.XJawabanEsai,
        }),
      });
    } catch (err: any) {
      setError(err.message);
    }
  };

  const handleToggleRagu = async () => {
    if (!student || !activeExam || !currentItem) return;
    const nextRagu = currentItem.answer.XRagu === '1' ? false : true;
    setItems((prev) =>
      prev.map((it, i) =>
        i === currentIdx ? { ...it, answer: { ...it.answer, XRagu: nextRagu ? '1' : '0' } } : it
      )
    );
    try {
      await apiFetch('/api/exam/save-ragu', {
        method: 'POST',
        body: JSON.stringify({
          nomerUjian: student.XNomerUjian,
          token: activeExam.XTokenUjian,
          urut: currentItem.answer.Urut,
          ragu: nextRagu,
        }),
      });
    } catch (err: any) {
      setError(err.message);
    }
  };

  const handleFinishExam = async () => {
    await finishExamSession('');
  };

  const stats = useMemo(() => {
    const answered = items.filter((i) => i.answer.XJawaban !== '' || i.answer.XJawabanEsai.trim() !== '').length;
    const ragu = items.filter((i) => i.answer.XRagu === '1').length;
    return { answered, ragu, total: items.length };
  }, [items]);

  const matchedMasterStudent = useMemo(() => {
    if (!student || !schoolStudents || schoolStudents.length === 0) return null;
    const normNis = String(student.XNIK || '').trim().toLowerCase();
    const normNo = String(student.XNomerUjian || '').trim().toLowerCase();
    const normName = String(student.XNamaSiswa || '').trim().toLowerCase();
    return (
      schoolStudents.find((ms) => {
        const msNis = String(ms.nis || '').trim().toLowerCase();
        return (normNis && msNis === normNis) || (normNo && msNis === normNo);
      }) ||
      schoolStudents.find((ms) => normName && String(ms.name || '').trim().toLowerCase() === normName) ||
      null
    );
  }, [student, schoolStudents]);

  const resolvedClassName = useMemo(() => {
    if (matchedMasterStudent && schoolClasses && schoolClasses.length > 0) {
      const cls = schoolClasses.find((c) => c.id === matchedMasterStudent.classId);
      if (cls?.name && cls.name.trim().toUpperCase() !== 'UMUM') {
        return cls.name.trim();
      }
    }
    const rawClass = String(student?.XKodeKelas || '').trim();
    if (rawClass && rawClass.toUpperCase() !== 'UMUM') return rawClass;
    return '';
  }, [matchedMasterStudent, schoolClasses, student?.XKodeKelas]);

  const resolvedGenderLabel = useMemo(() => {
    const rawGender = String(matchedMasterStudent?.gender || student?.XJenisKelamin || '')
      .trim()
      .toUpperCase();
    if (rawGender === 'L' || rawGender === 'LAKI-LAKI') return 'Laki-laki';
    if (rawGender === 'P' || rawGender === 'PEREMPUAN') return 'Perempuan';
    return '-';
  }, [matchedMasterStudent?.gender, student?.XJenisKelamin]);

  const fontClass = fontScale === 'sm' ? 'text-sm' : fontScale === 'lg' ? 'text-xl' : 'text-base';

  const progressPct = stats.total > 0 ? Math.round((stats.answered / stats.total) * 100) : 0;
  const studentInitials = getStudentInitials(student?.XNamaSiswa);

  // BLOCKED: Class accounts cannot enter the exam; must use an individual student account
  if (isClassAccount) {
    return (
      <div className="max-w-4xl mx-auto py-3 md:py-6 space-y-5 relative">
        {/* Dismissible floating notification toast */}
        {showClassNotifToast && (
          <div
            role="alert"
            aria-live="assertive"
            className="fixed top-4 right-4 z-[130] max-w-sm w-[calc(100vw-2rem)] bg-white rounded-2xl shadow-xl border border-amber-300 overflow-hidden"
          >
            <div className="h-1 bg-gradient-to-r from-rose-500 via-amber-500 to-orange-500" />
            <div className="p-4 flex items-start gap-3">
              <div className="w-9 h-9 rounded-xl bg-gradient-to-br from-rose-500 to-amber-500 text-white flex items-center justify-center shrink-0">
                <BellRing className="w-4 h-4" />
              </div>
              <div className="min-w-0 flex-1">
                <div className="font-bold text-sm text-slate-900 font-display">
                  Akun Kelas Tidak Bisa Masuk Ujian
                </div>
                <p className="text-xs text-slate-600 mt-0.5 leading-relaxed">
                  Untuk bisa mengikuti ujian, silakan login menggunakan <strong className="text-slate-900">Akun Siswa</strong>.
                </p>
              </div>
              <button
                type="button"
                onClick={() => setShowClassNotifToast(false)}
                className="p-1 text-slate-400 hover:text-slate-700 rounded-lg cursor-pointer shrink-0"
                aria-label="Tutup notifikasi"
              >
                <X className="w-4 h-4" />
              </button>
            </div>
          </div>
        )}

        {/* Vibrant Header Banner */}
        <section className="relative overflow-hidden rounded-2xl bg-gradient-to-r from-rose-600 via-amber-500 to-indigo-600 text-white shadow-md p-6 md:p-8">
          <div className="flex flex-col sm:flex-row sm:items-center gap-4">
            <div className="w-14 h-14 rounded-2xl bg-white p-1.5 border border-white/60 shadow-md flex items-center justify-center shrink-0 overflow-hidden">
              {resolvedSchoolLogo && !logoFailed ? (
                <img
                  src={resolvedSchoolLogo}
                  alt={`Logo ${schoolName || school?.XSekolah || 'Sekolah'}`}
                  referrerPolicy="no-referrer"
                  onError={handleSchoolLogoError}
                  className="w-full h-full object-contain rounded-lg"
                />
              ) : (
                <div className="w-full h-full rounded-xl bg-gradient-to-br from-rose-500 to-amber-500 flex items-center justify-center">
                  <UserX className="w-7 h-7 text-white" />
                </div>
              )}
            </div>
            <div className="min-w-0">
              <div className="text-xs font-medium text-amber-100">
                {schoolName || school?.XSekolah || 'Portal Ujian Siswa'}
              </div>
              <h1 className="font-display font-extrabold text-xl md:text-2xl leading-tight text-white mt-0.5">
                Akses Ujian Memerlukan Akun Siswa
              </h1>
              <p className="text-xs md:text-sm text-white/90 mt-1">
                Akun kelas tidak dapat digunakan untuk mengikuti sesi ujian CBT.
              </p>
            </div>
          </div>
        </section>

        {/* Main Notification Card */}
        <div className="bg-white rounded-2xl shadow-sm border border-rose-100 overflow-hidden">
          <div className="h-1.5 bg-gradient-to-r from-rose-500 via-amber-500 to-sky-500" />
          <div className="p-6 md:p-8 space-y-6">
            <div className="bg-gradient-to-r from-rose-50 via-amber-50 to-orange-50 border border-amber-200/90 rounded-xl p-4 md:p-5 flex items-start gap-3.5">
              <div className="w-10 h-10 rounded-xl bg-gradient-to-br from-rose-500 to-orange-500 text-white flex items-center justify-center shrink-0 shadow-xs">
                <ShieldAlert className="w-5 h-5" />
              </div>
              <div className="space-y-1 text-sm">
                <div className="font-bold text-rose-950 font-display">
                  Akun kelas tidak bisa masuk ujian
                </div>
                <p className="text-xs md:text-sm text-slate-700 leading-relaxed">
                  Saat ini Anda login menggunakan akun kelas{' '}
                  <strong className="text-slate-900">({accountLabel || 'Akun Kelas'})</strong>.
                  Supaya bisa ikut ujian dan nilai tersimpan atas nama peserta yang benar, Anda wajib login menggunakan{' '}
                  <strong className="text-indigo-700">Akun Siswa</strong> masing-masing.
                </p>
              </div>
            </div>

            <div className="grid sm:grid-cols-3 gap-3.5">
              <div className="bg-indigo-50/70 border border-indigo-100 rounded-xl p-4 space-y-1.5">
                <div className="w-7 h-7 rounded-lg bg-gradient-to-br from-indigo-500 to-indigo-600 text-white text-xs font-extrabold flex items-center justify-center tabular-nums">
                  1
                </div>
                <div className="font-bold text-sm text-indigo-950">Keluar dari Akun Kelas</div>
                <p className="text-xs text-slate-600 leading-relaxed">
                  Klik tombol <strong>Keluar &amp; Login Akun Siswa</strong> di bawah ini untuk kembali ke halaman masuk.
                </p>
              </div>

              <div className="bg-sky-50/70 border border-sky-100 rounded-xl p-4 space-y-1.5">
                <div className="w-7 h-7 rounded-lg bg-gradient-to-br from-sky-500 to-cyan-500 text-white text-xs font-extrabold flex items-center justify-center tabular-nums">
                  2
                </div>
                <div className="font-bold text-sm text-sky-950">Pilih Nama Siswa</div>
                <p className="text-xs text-slate-600 leading-relaxed">
                  Di Portal Peserta Didik, pilih kelas lalu pilih <strong>nama siswa Anda</strong> (jangan gunakan akun kelas bersama).
                </p>
              </div>

              <div className="bg-emerald-50/70 border border-emerald-100 rounded-xl p-4 space-y-1.5">
                <div className="w-7 h-7 rounded-lg bg-gradient-to-br from-emerald-500 to-teal-500 text-white text-xs font-extrabold flex items-center justify-center tabular-nums">
                  3
                </div>
                <div className="font-bold text-sm text-emerald-950">Masuk &amp; Ikut Ujian</div>
                <p className="text-xs text-slate-600 leading-relaxed">
                  Buka menu <strong>Portal Ujian Siswa</strong>, masukkan token dari pengawas, lalu mulai mengerjakan soal.
                </p>
              </div>
            </div>

            <div className="flex flex-wrap items-center gap-3 pt-2 border-t border-slate-100">
              {onLogout && (
                <button
                  type="button"
                  onClick={onLogout}
                  className="bg-gradient-to-r from-indigo-600 via-sky-600 to-teal-500 hover:from-indigo-700 hover:via-sky-700 hover:to-teal-600 text-white font-bold text-sm px-6 py-2.5 rounded-xl flex items-center gap-2 transition-all cursor-pointer shadow-sm whitespace-nowrap"
                >
                  <LogOut className="w-4 h-4" /> Keluar &amp; Login Akun Siswa
                </button>
              )}
              {onBackDashboard && (
                <button
                  type="button"
                  onClick={onBackDashboard}
                  className="bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold text-sm px-5 py-2.5 rounded-xl flex items-center gap-2 transition-colors cursor-pointer whitespace-nowrap"
                >
                  <ArrowLeft className="w-4 h-4" /> Kembali ke Dashboard
                </button>
              )}
            </div>
          </div>
        </div>
      </div>
    );
  }

  // STAGE 1: CONFIRM (tampilan menarik dan berwarna)
  if (stage === 'confirm') {
    const activeSched = evaluatePortalExamSchedule(activeExam);
    const isScheduleBlocked = activeSched.state === 'upcoming' || activeSched.state === 'ended';
    const statusCardStyle =
      attemptStatus === '9'
        ? {
            box: 'bg-slate-50 border-slate-200/80',
            label: 'text-slate-500',
            value: 'text-slate-700',
            iconWrap: 'bg-slate-200 text-slate-600',
            text: 'Selesai',
          }
        : attemptStatus === '1'
        ? {
            box: 'bg-gradient-to-br from-amber-50 to-orange-50 border-amber-200/80',
            label: 'text-amber-700',
            value: 'text-amber-900',
            iconWrap: 'bg-gradient-to-br from-amber-500 to-orange-500 text-white',
            text: 'Sedang Mengerjakan',
          }
        : {
            box: 'bg-gradient-to-br from-emerald-50 to-teal-50 border-emerald-200/80',
            label: 'text-emerald-700',
            value: 'text-emerald-900',
            iconWrap: 'bg-gradient-to-br from-emerald-500 to-teal-500 text-white',
            text: 'Siap Ujian',
          };

    return (
      <div className="max-w-5xl mx-auto py-2 md:py-4 space-y-5">
        {/* Vibrant Student Exam Portal Hero Banner */}
        <section className="relative overflow-hidden rounded-2xl bg-gradient-to-r from-indigo-700 via-sky-600 to-teal-500 text-white shadow-md">
          <div className="grid md:grid-cols-12 items-stretch">
            <div className="md:col-span-7 p-6 md:p-7 flex flex-col justify-center gap-4 relative z-10">
              <div className="flex items-center gap-3.5">
                <div className="w-14 h-14 rounded-2xl bg-white p-1.5 border border-white/60 shadow-md flex items-center justify-center shrink-0 overflow-hidden">
                  {resolvedSchoolLogo && !logoFailed ? (
                    <img
                      src={resolvedSchoolLogo}
                      alt={`Logo ${schoolName || school?.XSekolah || 'Sekolah'}`}
                      referrerPolicy="no-referrer"
                      onError={handleSchoolLogoError}
                      className="w-full h-full object-contain rounded-xl"
                    />
                  ) : (
                    <div className="w-full h-full rounded-xl bg-gradient-to-br from-indigo-600 to-sky-500 flex items-center justify-center font-display font-extrabold text-base tracking-wide text-white">
                      {studentInitials}
                    </div>
                  )}
                </div>
                <div className="min-w-0">
                  <div className="text-xs font-semibold text-sky-100 tracking-wide truncate">
                    {schoolName || school?.XSekolah || 'Sistem Ujian Berbasis Komputer'}
                  </div>
                  <h1 className="font-display font-extrabold text-xl md:text-2xl leading-tight text-white truncate">
                    {student?.XNamaSiswa ? `Halo, ${student.XNamaSiswa}` : 'Portal Ujian Siswa'}
                  </h1>
                </div>
              </div>

              <div className="flex flex-wrap items-center gap-x-2.5 gap-y-1 text-xs md:text-sm text-sky-50/95">
                <span>Portal Ujian Siswa</span>
                {resolvedClassName && (
                  <>
                    <span aria-hidden="true" className="text-sky-200/70">&middot;</span>
                    <span className="tabular-nums font-medium">{resolvedClassName}</span>
                  </>
                )}
              </div>

              {allStudents && allStudents.length > 0 && onSelectStudent && (
                <div className="pt-1">
                  <select
                    value={student?.XNomerUjian || ''}
                    onChange={(e) => onSelectStudent(e.target.value)}
                    className="w-full max-w-sm text-xs bg-white/15 hover:bg-white/20 text-white border border-white/30 rounded-xl px-3.5 py-2 outline-none focus:bg-white focus:text-slate-900 transition-colors cursor-pointer"
                    title="Pilih peserta uji coba"
                  >
                    {allStudents.map((s) => {
                      const clsLabel =
                        s.XKodeKelas && s.XKodeKelas.trim().toUpperCase() !== 'UMUM'
                          ? ` (${s.XKodeKelas})`
                          : '';
                      return (
                        <option key={s.XNomerUjian} value={s.XNomerUjian} className="text-slate-900">
                          {s.XNomerUjian} — {s.XNamaSiswa}{clsLabel}
                        </option>
                      );
                    })}
                  </select>
                </div>
              )}
            </div>

            <div className="hidden md:block md:col-span-5 relative overflow-hidden bg-gradient-to-br from-sky-400/30 to-teal-300/30">
              {!bannerFailed ? (
                <>
                  <img
                    src={PORTAL_BANNER_SRC}
                    alt="Ilustrasi Portal Ujian Siswa"
                    referrerPolicy="no-referrer"
                    onError={() => setBannerFailed(true)}
                    className="w-full h-full object-cover object-center"
                  />
                  <div className="absolute inset-0 bg-gradient-to-r from-sky-600/80 via-sky-600/15 to-transparent pointer-events-none" />
                </>
              ) : (
                <div className="w-full h-full flex items-center justify-center p-6">
                  <GraduationCap className="w-24 h-24 text-white/80" />
                </div>
              )}
            </div>
          </div>
        </section>

        {/* Active in-progress exam resume callout */}
        {inProgressExam && (
          <div className="bg-gradient-to-r from-amber-50 via-orange-50 to-amber-100/90 border border-amber-300/80 rounded-2xl px-5 py-4 flex flex-wrap items-center justify-between gap-4 shadow-sm">
            <div className="flex items-start gap-3.5 min-w-0">
              <div className="w-10 h-10 rounded-xl bg-gradient-to-br from-amber-500 to-orange-500 text-white flex items-center justify-center shrink-0 shadow-xs">
                <Play className="w-5 h-5" />
              </div>
              <div className="min-w-0">
                <div className="font-bold text-sm text-amber-950 font-display">
                  Sesi Ujian Sedang Berlangsung &mdash; {inProgressExam.XNamaMapel}
                </div>
                <p className="text-xs text-amber-800 mt-0.5 leading-relaxed">
                  Anda memiliki ujian yang belum diselesaikan ({inProgressExam.XKodeUjian} &middot; {inProgressExam.XKodeSoal}). Klik Lanjutkan Ujian untuk masuk kembali ke sesi ujian terkunci.
                </p>
              </div>
            </div>
            <button
              type="button"
              disabled={loading}
              onClick={() => void startOrResumeExam(inProgressExam)}
              className="bg-gradient-to-r from-amber-500 to-orange-600 hover:from-amber-600 hover:to-orange-700 text-white font-semibold text-xs md:text-sm px-5 py-2.5 rounded-xl transition-all cursor-pointer disabled:opacity-60 shrink-0 shadow-xs whitespace-nowrap"
            >
              {loading ? 'Menyiapkan...' : 'Lanjutkan Ujian'}
            </button>
          </div>
        )}

        <div className="grid lg:grid-cols-3 gap-5 items-stretch">
          {/* Student Confirmation Form */}
          <form
            onSubmit={handleStartExam}
            className="lg:col-span-2 bg-white rounded-2xl shadow-sm overflow-hidden flex flex-col border border-indigo-100/80"
          >
            <div className="h-1.5 bg-gradient-to-r from-indigo-500 via-sky-500 to-emerald-500" />

            <div className="px-6 py-5 border-b border-slate-100 flex flex-wrap items-center justify-between gap-3">
              <div>
                <h2 className="font-bold text-lg text-slate-900 font-display">Konfirmasi Data Peserta</h2>
                <p className="text-xs text-slate-500 mt-0.5">
                  Periksa identitas dan jadwal ujian aktif sebelum mulai mengerjakan.
                </p>
              </div>
              {activeExam && (
                <div className="text-xs font-semibold text-indigo-700 whitespace-nowrap shrink-0">
                  {activeExam.XKodeUjian} &middot; {activeExam.XKodeSoal}
                </div>
              )}
            </div>

            <div className="p-6 space-y-5 flex-1">
              {error && (
                <div className="bg-rose-50 border border-rose-200 text-rose-700 text-xs font-medium px-4 py-3 rounded-xl flex items-center gap-2">
                  <ShieldAlert className="w-4 h-4 shrink-0" />
                  <span>{error}</span>
                </div>
              )}

              {/* Colorful Student Identity Tiles */}
              <div className="grid sm:grid-cols-2 gap-3.5">
                <div className="bg-indigo-50/70 border border-indigo-100 rounded-xl p-4 flex items-start gap-3">
                  <div className="w-9 h-9 rounded-lg bg-gradient-to-br from-indigo-500 to-indigo-600 text-white flex items-center justify-center shrink-0">
                    <IdCard className="w-4 h-4" />
                  </div>
                  <div className="min-w-0">
                    <div className="text-xs font-medium text-indigo-700">NIS / Nomor Ujian</div>
                    <div className="font-mono font-bold text-sm text-slate-900 tabular-nums mt-0.5 truncate">
                      {student?.XNIK || '-'} <span className="text-indigo-300 mx-1">/</span> {student?.XNomerUjian || '-'}
                    </div>
                  </div>
                </div>

                <div className="bg-sky-50/70 border border-sky-100 rounded-xl p-4 flex items-start gap-3">
                  <div className="w-9 h-9 rounded-lg bg-gradient-to-br from-sky-500 to-cyan-500 text-white flex items-center justify-center shrink-0">
                    <UserCheck className="w-4 h-4" />
                  </div>
                  <div className="min-w-0">
                    <div className="text-xs font-medium text-sky-700">Nama Peserta</div>
                    <div className="font-bold text-sm text-slate-900 mt-0.5 truncate">
                      {student?.XNamaSiswa || '-'}
                    </div>
                  </div>
                </div>

                <div className="bg-emerald-50/70 border border-emerald-100 rounded-xl p-4 flex items-start gap-3">
                  <div className="w-9 h-9 rounded-lg bg-gradient-to-br from-emerald-500 to-teal-500 text-white flex items-center justify-center shrink-0">
                    <Users className="w-4 h-4" />
                  </div>
                  <div className="min-w-0">
                    <div className="text-xs font-medium text-emerald-700">Kelas</div>
                    <div className="font-bold text-sm text-slate-900 mt-0.5 truncate">
                      {resolvedClassName || '-'}
                    </div>
                  </div>
                </div>

                <div
                  className={
                    resolvedGenderLabel === 'Perempuan'
                      ? 'bg-rose-50/70 border border-rose-100 rounded-xl p-4 flex items-start gap-3'
                      : resolvedGenderLabel === 'Laki-laki'
                      ? 'bg-cyan-50/70 border border-cyan-100 rounded-xl p-4 flex items-start gap-3'
                      : 'bg-slate-50/80 border border-slate-200 rounded-xl p-4 flex items-start gap-3'
                  }
                >
                  <div
                    className={
                      resolvedGenderLabel === 'Perempuan'
                        ? 'w-9 h-9 rounded-lg bg-gradient-to-br from-rose-500 to-pink-500 text-white flex items-center justify-center shrink-0'
                        : resolvedGenderLabel === 'Laki-laki'
                        ? 'w-9 h-9 rounded-lg bg-gradient-to-br from-cyan-500 to-blue-500 text-white flex items-center justify-center shrink-0'
                        : 'w-9 h-9 rounded-lg bg-gradient-to-br from-slate-400 to-slate-500 text-white flex items-center justify-center shrink-0'
                    }
                  >
                    <User className="w-4 h-4" />
                  </div>
                  <div className="min-w-0">
                    <div
                      className={
                        resolvedGenderLabel === 'Perempuan'
                          ? 'text-xs font-medium text-rose-700'
                          : resolvedGenderLabel === 'Laki-laki'
                          ? 'text-xs font-medium text-cyan-700'
                          : 'text-xs font-medium text-slate-600'
                      }
                    >
                      Jenis Kelamin
                    </div>
                    <div className="font-bold text-sm text-slate-900 mt-0.5">
                      {resolvedGenderLabel}
                    </div>
                  </div>
                </div>

                <div className="sm:col-span-2 bg-violet-50/70 border border-violet-100 rounded-xl p-4 flex items-start gap-3">
                  <div className="w-9 h-9 rounded-lg bg-gradient-to-br from-violet-500 to-purple-600 text-white flex items-center justify-center shrink-0">
                    <BookOpenCheck className="w-4 h-4" />
                  </div>
                  <div className="min-w-0 flex-1">
                    <div className="text-xs font-medium text-violet-700">Mata Pelajaran Aktif</div>
                    {activeExams && activeExams.length > 1 ? (
                      <select
                        value={activeExam?.XTokenUjian || ''}
                        onChange={(e) => {
                          const chosen = activeExams.find((ex) => ex.XTokenUjian === e.target.value) || null;
                          if (chosen) {
                            setActiveExam(chosen);
                            setAttemptStatus(chosen.attemptStatus || '0');
                            setTokenInput('');
                            setError('');
                          }
                        }}
                        className="mt-1 w-full bg-white border border-violet-200 focus:border-violet-500 rounded-lg px-2.5 py-1.5 text-xs font-bold text-violet-800 outline-none cursor-pointer"
                      >
                        {activeExams.map((ex) => (
                          <option key={ex.Urut} value={ex.XTokenUjian}>
                            {ex.XKodeUjian} — {ex.XNamaMapel} ({ex.XKodeSoal})
                          </option>
                        ))}
                      </select>
                    ) : (
                      <div className="font-bold text-sm text-violet-900 mt-0.5 truncate">
                        {activeExam
                          ? `${activeExam.XNamaMapel} (${activeExam.XKodeSoal})`
                          : 'Belum ada jadwal ujian aktif'}
                      </div>
                    )}
                    {activeExam && (
                      <div className="mt-2 flex flex-wrap items-center gap-x-2 gap-y-1 text-xs text-violet-800/90 tabular-nums">
                        <span>Jadwal: {activeSched.rangeLabel}</span>
                        <span aria-hidden="true">&middot;</span>
                        <span
                          className={`font-semibold ${
                            activeSched.state === 'open'
                              ? 'text-emerald-700'
                              : activeSched.state === 'upcoming'
                              ? 'text-amber-700'
                              : 'text-rose-600'
                          }`}
                        >
                          {activeSched.state === 'open'
                            ? 'Jadwal Dibuka'
                            : activeSched.state === 'upcoming'
                            ? 'Belum Dimulai'
                            : 'Jadwal Berakhir'}
                        </span>
                      </div>
                    )}
                  </div>
                </div>
              </div>

              {/* Token Entry Section */}
              {attemptStatus === '9' ? (
                <div className="bg-rose-50 border border-rose-200 rounded-xl p-4 text-sm text-rose-800 font-medium flex items-start gap-3">
                  <ShieldAlert className="w-5 h-5 text-rose-600 shrink-0 mt-0.5" />
                  <span>
                    Status tes sudah selesai untuk token ini. Hubungi proktor atau admin untuk melakukan reset login.
                  </span>
                </div>
              ) : isScheduleBlocked ? (
                <div
                  className={`border rounded-xl p-4 text-sm font-medium flex items-start gap-3 ${
                    activeSched.state === 'upcoming'
                      ? 'bg-amber-50 border-amber-200 text-amber-900'
                      : 'bg-rose-50 border-rose-200 text-rose-800'
                  }`}
                >
                  <Clock
                    className={`w-5 h-5 shrink-0 mt-0.5 ${
                      activeSched.state === 'upcoming' ? 'text-amber-600' : 'text-rose-600'
                    }`}
                  />
                  <span>{activeSched.message}</span>
                </div>
              ) : (
                <div className="bg-gradient-to-r from-indigo-50/90 via-sky-50/80 to-teal-50/70 border border-indigo-200/80 rounded-xl p-5 space-y-2.5">
                  <label className="flex items-center gap-2 text-xs font-bold text-indigo-900">
                    <KeyRound className="w-4 h-4 text-indigo-600 shrink-0" />
                    Token Ujian {attemptStatus === '1' ? '(Opsional saat melanjutkan sesi aktif)' : ''}
                  </label>
                  <input
                    type="text"
                    value={tokenInput}
                    onChange={(e) => setTokenInput(e.target.value.toUpperCase())}
                    placeholder={
                      attemptStatus === '1'
                        ? 'Kosongkan untuk lanjut atau ketik token'
                        : 'MASUKKAN TOKEN'
                    }
                    autoComplete="off"
                    className="w-full max-w-xs bg-white border border-indigo-200 focus:border-indigo-600 focus:ring-2 focus:ring-indigo-200 rounded-xl px-4 py-2.5 text-base font-mono font-bold uppercase tracking-widest text-indigo-950 outline-none transition-all shadow-xs"
                    maxLength={20}
                    required={attemptStatus !== '1'}
                  />
                  <p className="text-xs text-indigo-700/80">
                    {attemptStatus === '1'
                      ? 'Klik Lanjutkan Ujian untuk langsung membuka kembali soal dalam mode ujian terkunci.'
                      : 'Ketik token ujian secara manual sesuai informasi pengawas ruang.'}
                  </p>
                </div>
              )}
            </div>

            {attemptStatus !== '9' && activeExam && !isScheduleBlocked && (
              <div className="px-6 py-4 bg-gradient-to-r from-slate-50 via-indigo-50/40 to-sky-50/50 border-t border-slate-100 flex flex-wrap items-center justify-between gap-3">
                <span className="text-xs font-medium text-slate-700 flex items-center gap-2">
                  <span className="w-7 h-7 rounded-lg bg-amber-100 text-amber-700 flex items-center justify-center shrink-0">
                    <Lock className="w-3.5 h-3.5" />
                  </span>
                  Setelah ujian dimulai, ujian otomatis dianggap selesai jika pindah tab/browser baru atau membuka layar HP terbagi 2 (split-screen). Layar HP sleep/nonaktif tidak akan menutup soal selama waktu ujian masih tersedia.
                </span>
                <button
                  type="submit"
                  disabled={loading}
                  className="bg-gradient-to-r from-indigo-600 via-sky-600 to-teal-500 hover:from-indigo-700 hover:via-sky-700 hover:to-teal-600 text-white font-bold text-sm px-6 py-2.5 rounded-xl transition-all cursor-pointer disabled:opacity-60 ml-auto shadow-sm whitespace-nowrap shrink-0"
                >
                  {loading
                    ? 'Menyiapkan Soal...'
                    : attemptStatus === '1'
                    ? 'Lanjutkan Ujian'
                    : 'Mulai Ujian'}
                </button>
              </div>
            )}
          </form>

          {/* Colorful Exam Summary Sidebar */}
          <aside className="bg-white rounded-2xl shadow-sm overflow-hidden border border-amber-100/80 flex flex-col">
            <div className="h-1.5 bg-gradient-to-r from-amber-400 via-orange-500 to-rose-500" />
            <div className="p-6 space-y-4 flex-1 flex flex-col">
              <div className="pb-3 border-b border-slate-100 flex items-center justify-between">
                <h3 className="font-bold text-base text-slate-900 font-display">Ringkasan Tes</h3>
                <Sparkles className="w-4 h-4 text-amber-500 shrink-0" />
              </div>

              <dl className="space-y-3 text-sm">
                <div className="bg-sky-50/80 border border-sky-100 rounded-xl p-3.5 flex items-center gap-3">
                  <div className="w-9 h-9 rounded-lg bg-gradient-to-br from-sky-500 to-blue-600 text-white flex items-center justify-center shrink-0">
                    <ClipboardList className="w-4 h-4" />
                  </div>
                  <div className="min-w-0">
                    <dt className="text-xs font-medium text-sky-700">Kode Ujian / Paket</dt>
                    <dd className="font-bold text-slate-900 mt-0.5 truncate">
                      {activeExam ? `${activeExam.XKodeUjian} — ${activeExam.XPaketSoal}` : '-'}
                    </dd>
                  </div>
                </div>

                <div className="bg-amber-50/80 border border-amber-100 rounded-xl p-3.5 flex items-center gap-3">
                  <div className="w-9 h-9 rounded-lg bg-gradient-to-br from-amber-500 to-orange-500 text-white flex items-center justify-center shrink-0">
                    <Clock className="w-4 h-4" />
                  </div>
                  <div className="min-w-0">
                    <dt className="text-xs font-medium text-amber-700">Jadwal &amp; Alokasi Waktu</dt>
                    <dd className="font-mono font-bold text-slate-900 mt-0.5 tabular-nums">
                      {activeExam?.XLamaUjian || '-'}
                    </dd>
                    {activeExam && (
                      <div className="text-[11px] text-amber-800/80 mt-0.5 tabular-nums">
                        {formatDateIdPortal(activeExam.XTglUjian)} {toTimeShortPortal(activeExam.XJamUjian, '07:00')} &ndash;{' '}
                        {formatDateIdPortal(activeExam.XTglSelesai || activeExam.XTglUjian)} {toTimeShortPortal(activeExam.XBatasMasuk, '23:59')}
                      </div>
                    )}
                  </div>
                </div>

                <div className="bg-emerald-50/80 border border-emerald-100 rounded-xl p-3.5 flex items-center gap-3">
                  <div className="w-9 h-9 rounded-lg bg-gradient-to-br from-emerald-500 to-teal-500 text-white flex items-center justify-center shrink-0">
                    <ListChecks className="w-4 h-4" />
                  </div>
                  <div className="min-w-0">
                    <dt className="text-xs font-medium text-emerald-700">Jumlah Soal</dt>
                    <dd className="font-bold text-slate-900 mt-0.5 tabular-nums">
                      {activeExam ? `${activeExam.XPilGanda} PG · ${activeExam.XEsai} Esai` : '-'}
                    </dd>
                  </div>
                </div>

                <div className={`border rounded-xl p-3.5 flex items-center gap-3 ${statusCardStyle.box}`}>
                  <div className={`w-9 h-9 rounded-lg flex items-center justify-center shrink-0 ${statusCardStyle.iconWrap}`}>
                    <CheckCircle2 className="w-4 h-4" />
                  </div>
                  <div className="min-w-0">
                    <dt className={`text-xs font-medium ${statusCardStyle.label}`}>Status Peserta</dt>
                    <dd className={`font-bold mt-0.5 ${statusCardStyle.value}`}>{statusCardStyle.text}</dd>
                  </div>
                </div>
              </dl>

              <div className="mt-auto bg-gradient-to-br from-amber-50 to-orange-50 border border-amber-200/70 text-amber-950 p-3.5 rounded-xl text-xs leading-relaxed">
                Pastikan nama, nomor ujian, dan mata pelajaran sudah benar sebelum menekan tombol mulai. Tetap fokus dan selamat mengerjakan!
              </div>
            </div>
          </aside>
        </div>
      </div>
    );
  }

  // STAGE 3: DONE (tampilan selebrasi berwarna)
  if (stage === 'done') {
    return (
      <div className="max-w-xl mx-auto py-6 md:py-10">
        <div className="bg-white rounded-2xl shadow-md overflow-hidden border border-slate-100">
          <div
            className={`px-6 py-8 text-center text-white ${
              forcedExitReason
                ? 'bg-gradient-to-r from-rose-600 via-red-600 to-amber-500'
                : 'bg-gradient-to-r from-emerald-600 via-teal-600 to-sky-600'
            }`}
          >
            <div className="flex items-center justify-center gap-3 mb-4">
              {resolvedSchoolLogo && !logoFailed && (
                <div className="w-14 h-14 rounded-2xl bg-white p-1.5 border border-white/60 shadow-md flex items-center justify-center overflow-hidden">
                  <img
                    src={resolvedSchoolLogo}
                    alt={`Logo ${schoolName || school?.XSekolah || 'Sekolah'}`}
                    referrerPolicy="no-referrer"
                    onError={handleSchoolLogoError}
                    className="w-full h-full object-contain rounded-xl"
                  />
                </div>
              )}
              <div className="w-14 h-14 rounded-2xl bg-white/20 border border-white/30 flex items-center justify-center">
                {forcedExitReason ? <ShieldAlert className="w-8 h-8 text-white" /> : <Award className="w-8 h-8 text-white" />}
              </div>
            </div>
            <h2 className="font-extrabold text-2xl font-display">
              {forcedExitReason ? 'Ujian Dianggap Selesai' : 'Ujian Telah Selesai!'}
            </h2>
            <p className="text-xs md:text-sm text-white/90 mt-1.5">
              {activeExam?.XNamaMapel || 'Evaluasi Pembelajaran'}
              {(schoolName || school?.XSekolah) ? ` · ${schoolName || school?.XSekolah}` : ''}
            </p>
          </div>

          <div className="p-6 md:p-8 text-center space-y-6">
            {forcedExitReason && (
              <div className="bg-rose-50 border border-rose-200 text-rose-800 text-xs font-medium px-4 py-3.5 rounded-xl text-left leading-relaxed flex items-start gap-2.5">
                <ShieldAlert className="w-4 h-4 text-rose-600 shrink-0 mt-0.5" />
                <span>{forcedExitReason}</span>
              </div>
            )}

            <p className="text-sm text-slate-600 leading-relaxed">
              Terima kasih <strong className="text-slate-900">{student?.XNamaSiswa}</strong> ({student?.XNomerUjian}).
              Seluruh jawaban terakhir Anda untuk <strong className="text-slate-900">{activeExam?.XNamaMapel}</strong> telah tersimpan dengan aman.
            </p>

            {resultNilai && (
              <div className="grid grid-cols-2 sm:grid-cols-4 gap-3">
                <div className="bg-emerald-50 border border-emerald-200/80 rounded-xl p-4">
                  <div className="text-xs font-medium text-emerald-700">Benar</div>
                  <div className="text-2xl font-extrabold text-emerald-700 tabular-nums mt-1">{resultNilai.XBenar}</div>
                </div>
                <div className="bg-rose-50 border border-rose-200/80 rounded-xl p-4">
                  <div className="text-xs font-medium text-rose-700">Salah</div>
                  <div className="text-2xl font-extrabold text-rose-700 tabular-nums mt-1">{resultNilai.XSalah}</div>
                </div>
                <div className="bg-indigo-50 border border-indigo-200/80 rounded-xl p-4">
                  <div className="text-xs font-medium text-indigo-700">Nilai PG</div>
                  <div className="text-2xl font-extrabold text-indigo-700 tabular-nums mt-1">{resultNilai.XNilai}</div>
                </div>
                <div className="bg-gradient-to-br from-sky-500 to-indigo-600 rounded-xl p-4 text-white shadow-xs">
                  <div className="text-xs font-medium text-sky-100">Total</div>
                  <div className="text-2xl font-extrabold tabular-nums mt-1">{resultNilai.XTotalNilai}</div>
                </div>
              </div>
            )}

            <p className="text-xs text-slate-500">
              Nilai soal esai (jika tersedia) akan dikoreksi oleh guru pengampu.
            </p>

            <div className="flex flex-wrap gap-3 pt-1">
              <button
                type="button"
                onClick={() => {
                  setStage('confirm');
                  setItems([]);
                  setAttemptStatus('9');
                  onDataChanged();
                }}
                className="flex-1 bg-gradient-to-r from-indigo-600 via-sky-600 to-teal-500 hover:from-indigo-700 hover:via-sky-700 hover:to-teal-600 text-white font-bold py-2.5 px-5 rounded-xl text-sm transition-all cursor-pointer shadow-sm whitespace-nowrap"
              >
                Kembali ke Konfirmasi
              </button>
              {onBackPortal && (
                <button
                  type="button"
                  onClick={onBackPortal}
                  className="px-5 bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold py-2.5 rounded-xl text-sm transition-colors cursor-pointer whitespace-nowrap"
                >
                  Panel CBT
                </button>
              )}
            </div>
          </div>
        </div>
      </div>
    );
  }

  // STAGE 2: ACTIVE EXAM (Layar terkunci rapi dengan jarak nyaman, tanpa mode fullscreen browser)
  const examOverlay = (
    <div className="fixed inset-0 z-[120] min-h-[100dvh] bg-slate-100 overflow-y-auto overscroll-none select-none">
      <div className="max-w-5xl mx-auto p-4 sm:p-6 md:p-8 lg:p-10 space-y-4 sm:space-y-5">
        {/* Lock Mode Security Bar */}
        <div className="bg-gradient-to-r from-indigo-950 via-slate-900 to-teal-950 text-slate-100 rounded-2xl px-4 py-2.5 flex flex-wrap items-center justify-between gap-2 text-xs shadow-sm">
          <div className="flex items-center gap-2 min-w-0">
            <Lock className="w-3.5 h-3.5 text-amber-400 shrink-0" />
            <span className="font-semibold text-amber-300 whitespace-nowrap">Mode Ujian Terkunci</span>
            <span className="text-slate-300 hidden sm:inline truncate">
              &middot; Jangan pindah tab/browser atau split-screen HP. Sleep HP tidak menutup soal.
            </span>
          </div>
        </div>

        {mobileResumeNotice && (
          <div
            role="status"
            aria-live="polite"
            className="bg-amber-50 border border-amber-300 text-amber-950 rounded-2xl px-4 py-3 flex items-center justify-between gap-3 text-xs font-medium shadow-xs"
          >
            <div className="flex items-center gap-2.5 min-w-0">
              <BellRing className="w-4 h-4 text-amber-600 shrink-0" />
              <span>{mobileResumeNotice}</span>
            </div>
            <button
              type="button"
              onClick={() => setMobileResumeNotice('')}
              className="p-1 text-amber-700 hover:text-amber-950 rounded-lg cursor-pointer shrink-0"
              aria-label="Tutup pemberitahuan"
            >
              <X className="w-3.5 h-3.5" />
            </button>
          </div>
        )}

        {/* Vibrant Distraction-Free Exam Header */}
        <div className="bg-white rounded-2xl shadow-sm border border-indigo-100/80 px-5 py-3.5 flex flex-wrap items-center justify-between gap-4">
          <div className="flex items-center gap-3 min-w-0">
            <div className="w-10 h-10 rounded-xl bg-white p-1 border border-slate-200/90 shadow-xs flex items-center justify-center shrink-0 overflow-hidden">
              {resolvedSchoolLogo && !logoFailed ? (
                <img
                  src={resolvedSchoolLogo}
                  alt={`Logo ${schoolName || school?.XSekolah || 'Sekolah'}`}
                  referrerPolicy="no-referrer"
                  onError={handleSchoolLogoError}
                  className="w-full h-full object-contain rounded-lg"
                />
              ) : (
                <div className="w-full h-full rounded-lg bg-gradient-to-br from-indigo-600 to-sky-500 text-white flex items-center justify-center">
                  <BookOpenCheck className="w-5 h-5" />
                </div>
              )}
            </div>
            <div className="min-w-0">
              <div className="font-bold text-base text-slate-900 font-display truncate">
                {activeExam?.XNamaMapel || 'Ujian Online'}
              </div>
              <div className="text-xs text-slate-500 mt-0.5 truncate">
                {student?.XNamaSiswa} <span className="mx-1 text-slate-300">&middot;</span> {student?.XNomerUjian}
                {resolvedClassName && (
                  <>
                    <span className="mx-1 text-slate-300">&middot;</span> {resolvedClassName}
                  </>
                )}
              </div>
            </div>
          </div>

          <div className="flex items-center gap-3 shrink-0 ml-auto">
            <div className="hidden md:flex flex-col items-end gap-1 w-32">
              <div className="text-[11px] font-semibold text-slate-600 tabular-nums">
                Progres {progressPct}%
              </div>
              <div className="w-full h-2 bg-slate-100 rounded-full overflow-hidden">
                <div
                  className="h-full bg-gradient-to-r from-emerald-500 via-teal-500 to-sky-500 transition-all duration-300"
                  style={{ width: `${progressPct}%` }}
                />
              </div>
            </div>

            <div className={`px-3.5 py-2 rounded-xl flex items-center gap-2 transition-colors ${getTimerBadgeClass(remainingSec)}`}>
              <Clock className="w-4 h-4 shrink-0" />
              <span className="font-mono font-bold text-sm tracking-wider tabular-nums">
                {formatSeconds(remainingSec)}
              </span>
            </div>

            <button
              type="button"
              onClick={() => setShowGrid((s) => !s)}
              className="bg-indigo-50 hover:bg-indigo-100 border border-indigo-200/80 text-indigo-800 text-xs font-bold px-3.5 py-2 rounded-xl flex items-center gap-1.5 transition-colors whitespace-nowrap shrink-0 cursor-pointer tabular-nums"
            >
              <LayoutGrid className="w-4 h-4" /> Soal ({stats.answered}/{stats.total})
            </button>
          </div>
        </div>

        {/* Main exam body */}
        <div className="flex flex-col lg:flex-row gap-5 items-start">
          <div className="flex-1 w-full space-y-4">
            {/* Question Card */}
            <div className="bg-white rounded-2xl shadow-sm overflow-hidden border border-slate-200/70">
              <div className="h-1.5 bg-gradient-to-r from-indigo-500 via-sky-500 to-emerald-500" />
              <div className="px-6 py-4 border-b border-slate-100 bg-gradient-to-r from-slate-50/80 to-indigo-50/30 flex flex-wrap items-center justify-between gap-2">
                <div className="flex items-center gap-2.5 text-sm">
                  <span className="inline-flex items-center justify-center bg-gradient-to-br from-indigo-600 to-sky-600 text-white font-bold text-xs px-3 py-1 rounded-lg tabular-nums">
                    Soal No. {currentItem?.answer.Urut ?? currentIdx + 1}
                  </span>
                  <span className="text-slate-300" aria-hidden="true">&middot;</span>
                  <span className="text-xs font-semibold text-slate-600">
                    {currentItem?.answer.XJenisSoal === 2 ? 'Esai' : 'Pilihan Ganda'}
                  </span>
                  {currentItem?.answer.XRagu === '1' && (
                    <>
                      <span className="text-slate-300" aria-hidden="true">&middot;</span>
                      <span className="text-xs font-bold text-amber-700">Ditandai ragu-ragu</span>
                    </>
                  )}
                </div>

                <div className="flex items-center gap-1 bg-slate-100 p-1 rounded-xl text-xs">
                  {(['sm', 'md', 'lg'] as const).map((sz) => (
                    <button
                      type="button"
                      key={sz}
                      onClick={() => setFontScale(sz)}
                      className={`px-2.5 py-1 rounded-lg font-semibold transition-colors cursor-pointer ${
                        fontScale === sz
                          ? 'bg-indigo-600 text-white shadow-xs'
                          : 'text-slate-600 hover:text-slate-900'
                      }`}
                    >
                      {sz === 'sm' ? 'A-' : sz === 'md' ? 'A' : 'A+'}
                    </button>
                  ))}
                </div>
              </div>

              <div className={`p-6 md:p-7 ${fontClass}`}>
                {currentItem?.question ? (
                  <>
                    <div className="text-slate-900 leading-relaxed mb-6 whitespace-pre-wrap">
                      <MathText text={currentItem.question.XTanya} />
                    </div>

                    {(currentItem.question.XGambarTanya ||
                      currentItem.question.XAudioTanya ||
                      currentItem.question.XVideoTanya) && (
                      <div className="mb-6 space-y-3 text-xs text-slate-600">
                        {currentItem.question.XGambarTanya && (
                          isPlayableMediaUrl(currentItem.question.XGambarTanya) && !mediaLoadFailed[`img-${currentItem.question.Urut}`] ? (
                            <img
                              src={resolveMediaAssetUrl(currentItem.question.XGambarTanya)}
                              alt="Gambar Soal"
                              referrerPolicy="no-referrer"
                              onError={() => setMediaLoadFailed((m) => ({ ...m, [`img-${currentItem.question?.Urut}`]: true }))}
                              className="max-h-72 rounded-xl border border-slate-200 object-contain"
                            />
                          ) : (
                            <div className="inline-flex items-center gap-1.5 bg-sky-50 border border-sky-200/80 text-sky-800 px-3 py-2 rounded-xl">
                              <ImageIcon className="w-3.5 h-3.5 text-sky-600" />
                              Lampiran Gambar: <span className="font-mono">{currentItem.question.XGambarTanya}</span>
                            </div>
                          )
                        )}
                        {currentItem.question.XAudioTanya && (
                          isPlayableMediaUrl(currentItem.question.XAudioTanya) && !mediaLoadFailed[`aud-${currentItem.question.Urut}`] ? (
                            <audio
                              controls
                              src={currentItem.question.XAudioTanya}
                              onError={() => setMediaLoadFailed((m) => ({ ...m, [`aud-${currentItem.question?.Urut}`]: true }))}
                              className="w-full max-w-md"
                            />
                          ) : (
                            <div className="inline-flex items-center gap-1.5 bg-emerald-50 border border-emerald-200/80 text-emerald-800 px-3 py-2 rounded-xl mr-2">
                              <Volume2 className="w-3.5 h-3.5 text-emerald-600" />
                              Lampiran Audio: <span className="font-mono">{currentItem.question.XAudioTanya}</span>
                            </div>
                          )
                        )}
                        {currentItem.question.XVideoTanya && (
                          isPlayableMediaUrl(currentItem.question.XVideoTanya) && !mediaLoadFailed[`vid-${currentItem.question.Urut}`] ? (
                            <video
                              controls
                              src={currentItem.question.XVideoTanya}
                              onError={() => setMediaLoadFailed((m) => ({ ...m, [`vid-${currentItem.question?.Urut}`]: true }))}
                              className="max-h-72 rounded-xl border border-slate-200"
                            />
                          ) : (
                            <div className="inline-flex items-center gap-1.5 bg-rose-50 border border-rose-200/80 text-rose-800 px-3 py-2 rounded-xl">
                              <Video className="w-3.5 h-3.5 text-rose-600" />
                              Lampiran Video: <span className="font-mono">{currentItem.question.XVideoTanya}</span>
                            </div>
                          )
                        )}
                      </div>
                    )}

                    {currentItem.answer.XJenisSoal === 1 ? (
                      <div className="space-y-2.5">
                        {currentItem.options.map((opt) => {
                          const selected = currentItem.answer.XJawaban === opt.letter;
                          return (
                            <button
                              key={opt.letter}
                              type="button"
                              onClick={() => handleSelectOption(opt.letter)}
                              className={`w-full text-left flex items-start gap-3.5 p-3.5 rounded-xl border transition-all duration-150 cursor-pointer ${
                                selected
                                  ? 'bg-gradient-to-r from-indigo-50 via-sky-50 to-indigo-50/70 border-indigo-500 ring-1 ring-indigo-300 text-slate-900 shadow-xs'
                                  : 'bg-white border-slate-200/90 hover:bg-sky-50/50 hover:border-sky-300 text-slate-800'
                              }`}
                            >
                              <span
                                className={`w-8 h-8 rounded-lg flex items-center justify-center font-bold text-xs shrink-0 transition-all duration-150 ${
                                  selected
                                    ? 'bg-gradient-to-br from-indigo-600 to-sky-500 text-white shadow-xs'
                                    : 'bg-slate-100 text-slate-600'
                                }`}
                              >
                                {opt.letter}
                              </span>
                              <span className="flex-1 min-w-0 flex flex-col gap-2">
                                {opt.text && (
                                  <span className="pt-1 leading-snug">
                                    <MathText text={opt.text} />
                                  </span>
                                )}
                                {opt.image &&
                                  (isPlayableMediaUrl(opt.image) &&
                                  !mediaLoadFailed[`opt-${currentItem.question?.Urut}-${opt.letter}`] ? (
                                    <img
                                      src={resolveMediaAssetUrl(opt.image)}
                                      alt={`Gambar Opsi ${opt.letter}`}
                                      referrerPolicy="no-referrer"
                                      onError={() =>
                                        setMediaLoadFailed((m) => ({
                                          ...m,
                                          [`opt-${currentItem.question?.Urut}-${opt.letter}`]: true,
                                        }))
                                      }
                                      className="max-h-48 max-w-full rounded-xl border border-slate-200 bg-white object-contain self-start"
                                    />
                                  ) : (
                                    <span className="inline-flex items-center gap-1.5 text-xs bg-sky-50 border border-sky-200/80 text-sky-800 px-2.5 py-1.5 rounded-lg self-start">
                                      <ImageIcon className="w-3.5 h-3.5 text-sky-600 shrink-0" />
                                      <span className="font-mono truncate max-w-xs">{opt.image}</span>
                                    </span>
                                  ))}
                              </span>
                            </button>
                          );
                        })}
                      </div>
                    ) : (
                      <div>
                        <label className="block text-xs font-semibold text-indigo-800 mb-2">
                          Ketik jawaban esai Anda di bawah ini
                        </label>
                        <textarea
                          rows={7}
                          value={currentItem.answer.XJawabanEsai || ''}
                          onChange={(e) => handleEssayChange(e.target.value)}
                          onBlur={handleEssayBlur}
                          placeholder="Tuliskan jawaban uraian Anda secara lengkap..."
                          className="w-full select-text bg-sky-50/40 focus:bg-white border border-slate-200 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100 rounded-xl p-4 text-sm text-slate-900 outline-none transition-all"
                        />
                      </div>
                    )}
                  </>
                ) : (
                  <div className="text-slate-500 text-sm">Data soal tidak ditemukan.</div>
                )}
              </div>
            </div>

            {/* Colorful Bottom Exam Action Bar */}
            <div className="flex flex-wrap items-center justify-between gap-3">
              <button
                type="button"
                onClick={() => setCurrentIdx((i) => Math.max(0, i - 1))}
                disabled={currentIdx === 0}
                className="bg-white hover:bg-slate-50 disabled:opacity-40 text-slate-700 border border-slate-200 shadow-xs font-semibold text-xs md:text-sm px-4 py-2.5 rounded-xl flex items-center gap-1.5 transition-colors cursor-pointer whitespace-nowrap"
              >
                <ChevronLeft className="w-4 h-4" /> Sebelumnya
              </button>

              <label
                className={`cursor-pointer font-bold text-xs md:text-sm px-4 py-2.5 rounded-xl flex items-center gap-2 select-none transition-all border ${
                  currentItem?.answer.XRagu === '1'
                    ? 'bg-gradient-to-r from-amber-400 to-orange-500 border-amber-500 text-white shadow-xs'
                    : 'bg-amber-50 hover:bg-amber-100 border-amber-200 text-amber-800'
                }`}
              >
                <input
                  type="checkbox"
                  checked={currentItem?.answer.XRagu === '1'}
                  onChange={handleToggleRagu}
                  className="w-4 h-4 accent-amber-600"
                />
                <Flag className="w-3.5 h-3.5" /> Ragu-ragu
              </label>

              {currentIdx < items.length - 1 ? (
                <button
                  type="button"
                  onClick={() => setCurrentIdx((i) => Math.min(items.length - 1, i + 1))}
                  className="bg-gradient-to-r from-indigo-600 to-sky-600 hover:from-indigo-700 hover:to-sky-700 text-white font-bold text-xs md:text-sm px-5 py-2.5 rounded-xl flex items-center gap-1.5 transition-all cursor-pointer shadow-xs whitespace-nowrap"
                >
                  Berikutnya <ChevronRight className="w-4 h-4" />
                </button>
              ) : (
                <button
                  type="button"
                  onClick={() => setConfirmFinishModal(true)}
                  className="bg-gradient-to-r from-emerald-500 to-teal-600 hover:from-emerald-600 hover:to-teal-700 text-white font-bold text-xs md:text-sm px-6 py-2.5 rounded-xl flex items-center gap-1.5 transition-all cursor-pointer shadow-xs whitespace-nowrap"
                >
                  <CheckCircle2 className="w-4 h-4" /> Selesai Ujian
                </button>
              )}
            </div>
          </div>

          {/* Colorful Question Number Grid Panel */}
          {showGrid && (
            <aside className="w-full lg:w-68 shrink-0 bg-white rounded-2xl shadow-sm overflow-hidden border border-indigo-100/80">
              <div className="h-1.5 bg-gradient-to-r from-sky-500 via-indigo-500 to-violet-500" />
              <div className="p-5">
                <div className="flex items-center justify-between mb-4 pb-3 border-b border-slate-100">
                  <h3 className="font-bold text-sm text-slate-900 font-display">Navigasi Soal</h3>
                  <button
                    type="button"
                    onClick={() => setShowGrid(false)}
                    className="p-1 text-slate-400 hover:text-slate-700 rounded-lg cursor-pointer"
                    aria-label="Tutup navigasi soal"
                  >
                    <X className="w-4 h-4" />
                  </button>
                </div>
                <div className="grid grid-cols-5 gap-2">
                  {items.map((it, idx) => {
                    const answered = it.answer.XJawaban !== '' || it.answer.XJawabanEsai.trim() !== '';
                    const isRagu = it.answer.XRagu === '1';
                    const isCurrent = idx === currentIdx;
                    let cls = 'bg-slate-100 text-slate-700 hover:bg-sky-50 hover:text-sky-700';
                    if (isRagu) cls = 'bg-gradient-to-br from-amber-400 to-orange-500 text-white shadow-xs';
                    else if (answered) cls = 'bg-gradient-to-br from-emerald-500 to-teal-600 text-white shadow-xs';

                    return (
                      <button
                        type="button"
                        key={it.answer.Urut}
                        onClick={() => setCurrentIdx(idx)}
                        className={`relative h-10 rounded-xl font-bold text-xs flex items-center justify-center transition-all cursor-pointer tabular-nums ${cls} ${
                          isCurrent ? 'ring-2 ring-indigo-500 ring-offset-2' : ''
                        }`}
                      >
                        {it.answer.Urut}
                        {it.answer.XJawaban && (
                          <span className="absolute -top-1 -right-1 w-4 h-4 rounded-full bg-white text-teal-700 text-[9px] font-extrabold flex items-center justify-center shadow-xs border border-teal-200">
                            {it.answer.XJawaban}
                          </span>
                        )}
                      </button>
                    );
                  })}
                </div>
                <div className="mt-4 pt-3 border-t border-slate-100 text-xs space-y-2 text-slate-600 tabular-nums">
                  <div className="flex justify-between items-center">
                    <span>Sudah dijawab</span>
                    <strong className="text-emerald-700">{stats.answered}</strong>
                  </div>
                  <div className="flex justify-between items-center">
                    <span>Ragu-ragu</span>
                    <strong className="text-amber-700">{stats.ragu}</strong>
                  </div>
                  <div className="flex justify-between items-center">
                    <span>Belum dijawab</span>
                    <strong className="text-slate-700">{stats.total - stats.answered}</strong>
                  </div>
                </div>
                <button
                  type="button"
                  onClick={() => setConfirmFinishModal(true)}
                  className="mt-4 w-full bg-gradient-to-r from-emerald-500 to-teal-600 hover:from-emerald-600 hover:to-teal-700 text-white font-bold text-xs py-2.5 rounded-xl transition-all cursor-pointer shadow-xs"
                >
                  Selesai &amp; Kumpulkan
                </button>
              </div>
            </aside>
          )}
        </div>

        {/* Finish confirmation modal */}
        {confirmFinishModal && (
          <div className="fixed inset-0 bg-slate-900/50 backdrop-blur-[2px] flex items-center justify-center p-4 z-50">
            <div className="bg-white rounded-2xl shadow-xl max-w-md w-full overflow-hidden border border-slate-100">
              <div className="px-6 py-4 bg-gradient-to-r from-emerald-600 via-teal-600 to-sky-600 text-white font-bold text-base font-display flex items-center gap-2">
                <CheckCircle2 className="w-5 h-5 shrink-0" />
                Konfirmasi Mengakhiri Ujian
              </div>
              <div className="p-6 text-sm space-y-4 text-slate-600">
                <p>
                  Apakah Anda yakin ingin mengakhiri ujian{' '}
                  <strong className="text-slate-900">{activeExam?.XNamaMapel}</strong>?
                </p>
                <div className="grid grid-cols-2 gap-2.5 text-xs tabular-nums">
                  <div className="bg-sky-50 border border-sky-100 p-3 rounded-xl flex justify-between items-center">
                    <span className="text-sky-700">Total Soal</span>
                    <strong className="text-sky-900 text-sm">{stats.total}</strong>
                  </div>
                  <div className="bg-emerald-50 border border-emerald-100 p-3 rounded-xl flex justify-between items-center">
                    <span className="text-emerald-700">Dijawab</span>
                    <strong className="text-emerald-900 text-sm">{stats.answered}</strong>
                  </div>
                  <div className="bg-amber-50 border border-amber-100 p-3 rounded-xl flex justify-between items-center">
                    <span className="text-amber-700">Ragu-ragu</span>
                    <strong className="text-amber-900 text-sm">{stats.ragu}</strong>
                  </div>
                  <div className="bg-slate-50 border border-slate-200 p-3 rounded-xl flex justify-between items-center">
                    <span className="text-slate-600">Belum</span>
                    <strong className="text-slate-900 text-sm">{stats.total - stats.answered}</strong>
                  </div>
                </div>
                {stats.ragu > 0 && (
                  <div className="text-xs text-amber-900 bg-amber-50 border border-amber-200 p-3 rounded-xl font-medium">
                    Masih ada {stats.ragu} soal yang ditandai ragu-ragu.
                  </div>
                )}
              </div>
              <div className="px-6 py-4 bg-slate-50/80 border-t border-slate-100 flex justify-end gap-2.5">
                <button
                  type="button"
                  onClick={() => setConfirmFinishModal(false)}
                  className="px-4 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-200/70 rounded-xl transition-colors cursor-pointer"
                >
                  Batal
                </button>
                <button
                  type="button"
                  onClick={handleFinishExam}
                  disabled={loading}
                  className="px-5 py-2 text-xs font-bold bg-gradient-to-r from-emerald-500 to-teal-600 hover:from-emerald-600 hover:to-teal-700 text-white rounded-xl transition-all cursor-pointer disabled:opacity-60 shadow-xs"
                >
                  {loading ? 'Menyimpan...' : 'Ya, Selesai'}
                </button>
              </div>
            </div>
          </div>
        )}

        {attempt && <span className="hidden">{attempt.Urut}</span>}
      </div>
    </div>
  );

  return typeof document !== 'undefined' ? createPortal(examOverlay, document.body) : examOverlay;
};
