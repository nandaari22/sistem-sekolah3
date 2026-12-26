import React, { useCallback, useEffect, useMemo, useRef, useState } from 'react';
import { createPortal } from 'react-dom';
import {
  Clock,
  CheckCircle,
  Flag,
  ArrowLeft,
  ArrowRight,
  KeyRound,
  Play,
  ZoomIn,
  ZoomOut,
  Lock,
  ShieldAlert,
  LogOut,
  BellRing,
  X,
  RefreshCw,
  BookOpen,
  Calendar,
  CalendarCheck,
  Sparkles,
  Trophy,
  Award,
  Grid,
} from 'lucide-react';
import type { AuthSession, CbtBankSoal, CbtDurasiSiswa, CbtJadwal, Cbt2Database, JodohkanData } from '../../types/cbt2';
import { apiFetch, getCbt2Headers, getCbt2TabSessionId, resolveCbt2ApiUrl } from '../../lib/api';
import {
  formatShortDateId,
  getActiveStudentJadwal,
  getJadwalPhase,
  getTodayLocalIso,
} from '../../lib/jadwalSync';
import { MathRichContent } from '../CbtMathText';
import { MenjodohkanLineBoard } from '../MenjodohkanLineBoard';
import { resolveMediaAssetUrl } from '../../../utils/loginDefaults';

const EXAM_CHANNEL_NAME = 'cbt2_exam_channel';
const EXAM_TAB_LOCK_KEY = 'cbt2.activeExamLock';

function formatSleepDurationLabel(sec: number): string {
  const s = Math.max(1, Math.floor(sec));
  if (s < 60) return `${s} detik`;
  const m = Math.floor(s / 60);
  const rem = s % 60;
  return rem > 0 ? `${m} menit ${rem} detik (${s} detik)` : `${m} menit (${s} detik)`;
}

function isMobileDevice(): boolean {
  if (typeof window === 'undefined' || typeof navigator === 'undefined') return false;
  const ua = navigator.userAgent || '';
  if (/Android|webOS|iPhone|iPad|iPod|BlackBerry|IEMobile|Opera Mini/i.test(ua)) {
    return true;
  }
  if (/Macintosh/i.test(ua) && (navigator.maxTouchPoints || 0) > 1) {
    return true;
  }
  const coarsePointer =
    typeof window.matchMedia === 'function' && window.matchMedia('(pointer: coarse)').matches;
  const minDim = Math.min(window.innerWidth || 0, window.screen?.width || 9999);
  return coarsePointer && navigator.maxTouchPoints > 0 && minDim <= 1024;
}

function isSplitScreenViewport(): boolean {
  if (typeof window === 'undefined' || !isMobileDevice()) return false;
  const availW = window.screen?.availWidth || window.screen?.width || 0;
  const availH = window.screen?.availHeight || window.screen?.height || 0;
  if (availW <= 0 || availH <= 0) return false;

  const innerW = window.innerWidth;
  const innerH = window.innerHeight;
  const outerW = window.outerWidth || innerW;
  const outerH = window.outerHeight || innerH;

  // Horizontal split-screen or floating window: keyboard never reduces viewport width
  if (innerW < availW * 0.78 || outerW < availW * 0.78) {
    return true;
  }

  // Vertical split-screen: skip height check while typing on virtual keyboard
  const activeEl = document.activeElement as HTMLElement | null;
  const tag = activeEl?.tagName?.toUpperCase() || '';
  const isTypingInput =
    tag === 'INPUT' || tag === 'TEXTAREA' || Boolean(activeEl?.isContentEditable);

  if (!isTypingInput && (innerH < availH * 0.64 || outerH < availH * 0.68)) {
    return true;
  }
  return false;
}

function getSleepStorageKey(siswaId: number, jadwalId: number): string {
  return `cbt2.hpSleep.${siswaId}.${jadwalId}`;
}

function getStudentExamQuestionCount(
  db: Cbt2Database,
  jadwal: CbtJadwal,
  bank: CbtBankSoal | undefined,
  siswaId?: number,
  durasi?: CbtDurasiSiswa
): number {
  if (!bank) return 0;
  if (siswaId && !(durasi?.status === 2 && jadwal.ulang === 1)) {
    const assigned = db.cbt_soal_siswa.filter(
      (s) => s.id_siswa === siswaId && s.id_jadwal === jadwal.id_jadwal
    );
    if (assigned.length > 0) return assigned.length;
  }
  const activeSoals = db.cbt_soal.filter(
    (s) => s.bank_id === bank.id_bank && Number(s.tampilkan ?? 1) === 1
  );
  const pickCount = (avail: number, limit: number) =>
    limit > 0 ? Math.min(limit, avail) : avail;
  return (
    pickCount(activeSoals.filter((s) => s.jenis === 1).length, Number(bank.tampil_pg || 0)) +
    pickCount(activeSoals.filter((s) => s.jenis === 2).length, Number(bank.tampil_kompleks || 0)) +
    pickCount(activeSoals.filter((s) => s.jenis === 3).length, Number(bank.tampil_jodohkan || 0)) +
    pickCount(activeSoals.filter((s) => s.jenis === 4).length, Number(bank.tampil_isian || 0)) +
    pickCount(activeSoals.filter((s) => s.jenis === 5).length, Number(bank.tampil_esai || 0))
  );
}

interface SiswaCbtViewProps {
  route: string;
  session: AuthSession;
  db: Cbt2Database;
  onRefresh: () => Promise<void>;
  isClassAccount?: boolean;
  accountLabel?: string;
  onLogout?: () => void;
  onBackDashboard?: () => void;
  onExamActiveChange?: (active: boolean) => void;
}

interface ExamQuestionItem {
  id_soal_siswa: string;
  id_soal: number;
  jenis_soal: 1 | 2 | 3 | 4 | 5;
  no_soal_alias: number;
  opsi_alias_a: string;
  opsi_alias_b: string;
  opsi_alias_c: string;
  opsi_alias_d: string;
  opsi_alias_e: string;
  jawaban_siswa: string;
  soal_end: number;
  soal_html: string;
  file?: string | null;
  opsi_a: string;
  opsi_b: string;
  opsi_c: string;
  opsi_d: string;
  opsi_e: string;
  file_a?: string | null;
  file_b?: string | null;
  file_c?: string | null;
  file_d?: string | null;
  file_e?: string | null;
  jodohkan_data: JodohkanData | null;
}

export const SiswaCbtView: React.FC<SiswaCbtViewProps> = ({
  route,
  session,
  db,
  onRefresh,
  isClassAccount = false,
  accountLabel,
  onLogout,
  onBackDashboard,
  onExamActiveChange,
}) => {
  const siswa = session.siswa;
  const [confirmJadwal, setConfirmJadwal] = useState<CbtJadwal | null>(null);
  const [tokenInput, setTokenInput] = useState('');
  const [confirmError, setConfirmError] = useState('');
  const [showLockNotifToast, setShowLockNotifToast] = useState(true);
  const [syncingJadwal, setSyncingJadwal] = useState(false);
  const [examTerminationNotice, setExamTerminationNotice] = useState('');
  const [examWarningNotice, setExamWarningNotice] = useState('');
  const [sleepResumeNotice, setSleepResumeNotice] = useState('');
  const [activeExam, setActiveExam] = useState<{
    jadwal: CbtJadwal;
    bank: CbtBankSoal;
    durasi: CbtDurasiSiswa;
    items: ExamQuestionItem[];
  } | null>(null);
  const [currentIdx, setCurrentIdx] = useState(0);
  const [remainingSeconds, setRemainingSeconds] = useState(0);
  const [elapsedSeconds, setElapsedSeconds] = useState(0);
  const [fontScale, setFontScale] = useState(1);
  const [showNavGrid, setShowNavGrid] = useState(false);

  const pageInstanceId = useMemo(
    () =>
      typeof crypto !== 'undefined' && typeof crypto.randomUUID === 'function'
        ? crypto.randomUUID()
        : `page-${Date.now()}-${Math.random().toString(36).slice(2, 8)}`,
    []
  );
  const activeExamRef = useRef(activeExam);
  activeExamRef.current = activeExam;
  const onExamActiveChangeRef = useRef(onExamActiveChange);
  onExamActiveChangeRef.current = onExamActiveChange;
  const elapsedSecondsRef = useRef(elapsedSeconds);
  elapsedSecondsRef.current = elapsedSeconds;
  const totalDurationSecRef = useRef(0);
  const examEndMsRef = useRef(0);
  const examArmedAtRef = useRef(0);
  const hiddenSinceMsRef = useRef<number | null>(null);
  const sleepNoticeTimerRef = useRef<number | null>(null);
  const finishingRef = useRef(false);

  useEffect(() => {
    onExamActiveChangeRef.current?.(Boolean(activeExam));
  }, [activeExam]);

  useEffect(() => {
    return () => {
      document.documentElement.classList.remove('cbt-exam-locked');
      document.body.classList.remove('cbt-exam-locked');
      onExamActiveChangeRef.current?.(false);
    };
  }, []);

  useEffect(() => {
    if (isClassAccount) {
      setShowLockNotifToast(true);
      setActiveExam(null);
      setConfirmJadwal(null);
    }
  }, [isClassAccount]);

  const formatTime = (sec: number) => {
    const s = Math.max(0, sec);
    const h = Math.floor(s / 3600);
    const m = Math.floor((s % 3600) / 60);
    const r = s % 60;
    return [h, m, r].map((v) => String(v).padStart(2, '0')).join(':');
  };

  const handleFinishExam = useCallback(
    async (autoReason?: string) => {
      const currentExam = activeExamRef.current;
      if (finishingRef.current || !currentExam || !siswa) return;
      finishingRef.current = true;
      const jadwalId = currentExam.jadwal.id_jadwal;
      try {
        hiddenSinceMsRef.current = null;
        try {
          window.localStorage.removeItem(getSleepStorageKey(siswa.id_siswa, jadwalId));
          window.localStorage.removeItem(EXAM_TAB_LOCK_KEY);
        } catch {
          // ignore storage error
        }
        await apiFetch('/api/siswa/ujian/finish', {
          method: 'POST',
          body: JSON.stringify({
            id_siswa: siswa.id_siswa,
            id_jadwal: jadwalId,
            lama_ujian: formatTime(elapsedSecondsRef.current),
            reason: autoReason,
          }),
        });
        document.documentElement.classList.remove('cbt-exam-locked');
        document.body.classList.remove('cbt-exam-locked');
        setActiveExam(null);
        setExamWarningNotice('');
        if (autoReason) {
          setExamTerminationNotice(autoReason);
        }
        await onRefresh();
      } catch (err) {
        if (autoReason) {
          document.documentElement.classList.remove('cbt-exam-locked');
          document.body.classList.remove('cbt-exam-locked');
          setExamTerminationNotice(autoReason);
          setActiveExam(null);
        } else if (err instanceof Error) {
          setExamWarningNotice(err.message);
        }
      } finally {
        finishingRef.current = false;
      }
    },
    [onRefresh, siswa]
  );

  // Wall-clock timer (HP sleep does not close the exam; only total exam duration expiry ends it)
  useEffect(() => {
    if (!activeExam || !siswa) return;
    const timer = window.setInterval(() => {
      const rem = Math.max(0, Math.ceil((examEndMsRef.current - Date.now()) / 1000));
      const totalDur = totalDurationSecRef.current || activeExam.jadwal.durasi_ujian * 60;
      setRemainingSeconds(rem);
      setElapsedSeconds(Math.max(0, totalDur - rem));
      if (rem <= 0) {
        window.clearInterval(timer);
        void handleFinishExam();
      }
    }, 1000);
    return () => window.clearInterval(timer);
  }, [activeExam, handleFinishExam, siswa]);

  // Sync if server already auto-finished this attempt (e.g. another browser opened)
  useEffect(() => {
    if (!activeExam || !siswa || finishingRef.current) return;
    const dur = db.cbt_durasi_siswa.find(
      (d) => d.id_siswa === siswa.id_siswa && d.id_jadwal === activeExam.jadwal.id_jadwal
    );
    if (dur && dur.status === 2) {
      hiddenSinceMsRef.current = null;
      try {
        window.localStorage.removeItem(getSleepStorageKey(siswa.id_siswa, activeExam.jadwal.id_jadwal));
        window.localStorage.removeItem(EXAM_TAB_LOCK_KEY);
      } catch {
        // ignore
      }
      document.documentElement.classList.remove('cbt-exam-locked');
      document.body.classList.remove('cbt-exam-locked');
      setActiveExam(null);
      setExamWarningNotice('');
      setExamTerminationNotice(
        dur.auto_finish_reason ||
          'Ujian diakhiri secara otomatis karena terdeteksi berpindah ke browser atau tab baru.'
      );
    }
  }, [activeExam, db.cbt_durasi_siswa, siswa]);

  // Detect opening new tab / new browser window via BroadcastChannel & localStorage
  useEffect(() => {
    if (!activeExam || !siswa) return;
    const jadwalId = activeExam.jadwal.id_jadwal;
    const tabId = getCbt2TabSessionId();
    try {
      window.localStorage.setItem(
        EXAM_TAB_LOCK_KEY,
        JSON.stringify({
          id_siswa: siswa.id_siswa,
          id_jadwal: jadwalId,
          pageInstanceId,
          tabId,
          ts: Date.now(),
        })
      );
    } catch {
      // ignore
    }

    let bc: BroadcastChannel | null = null;
    if (typeof BroadcastChannel !== 'undefined') {
      bc = new BroadcastChannel(EXAM_CHANNEL_NAME);
      bc.postMessage({
        type: 'EXAM_ACTIVE',
        id_siswa: siswa.id_siswa,
        id_jadwal: jadwalId,
        pageInstanceId,
        tabId,
      });
      bc.onmessage = (ev: MessageEvent<{ id_siswa?: number; pageInstanceId?: string; tabId?: string }>) => {
        const data = ev.data || {};
        if (data.id_siswa !== siswa.id_siswa) return;
        const otherPage = Boolean(data.pageInstanceId && data.pageInstanceId !== pageInstanceId);
        const otherTab = Boolean(data.tabId && data.tabId !== tabId);
        if (otherPage || otherTab) {
          void handleFinishExam(
            'Terdeteksi berpindah ke tab atau browser baru saat ujian berlangsung. Ujian dianggap selesai.'
          );
        }
      };
    }

    const onStorage = (e: StorageEvent) => {
      if (e.key !== EXAM_TAB_LOCK_KEY || !e.newValue) return;
      try {
        const parsed = JSON.parse(e.newValue) as { id_siswa?: number; pageInstanceId?: string };
        if (parsed.id_siswa === siswa.id_siswa && parsed.pageInstanceId !== pageInstanceId) {
          void handleFinishExam(
            'Terdeteksi membuka tab atau browser baru saat ujian berlangsung. Ujian dianggap selesai.'
          );
        }
      } catch {
        // ignore
      }
    };
    window.addEventListener('storage', onStorage);

    return () => {
      window.removeEventListener('storage', onStorage);
      if (bc) bc.close();
      try {
        const cur = window.localStorage.getItem(EXAM_TAB_LOCK_KEY);
        if (cur && cur.includes(pageInstanceId)) {
          window.localStorage.removeItem(EXAM_TAB_LOCK_KEY);
        }
      } catch {
        // ignore
      }
    };
  }, [activeExam, handleFinishExam, pageInstanceId, siswa]);

  // Monitor HP split-screen, fullscreen kiosk lock, wake lock, keyboard/back-button lock, and desktop browser/tab switching
  useEffect(() => {
    if (!activeExam || !siswa) return;
    const jadwalId = activeExam.jadwal.id_jadwal;
    const sleepKey = getSleepStorageKey(siswa.id_siswa, jadwalId);
    const mobile = isMobileDevice();

    const prevOverflow = document.body.style.overflow;
    const prevOverscroll = document.documentElement.style.overscrollBehavior;
    document.body.style.overflow = 'hidden';
    document.documentElement.style.overscrollBehavior = 'none';
    document.documentElement.classList.add('cbt-exam-locked');
    document.body.classList.add('cbt-exam-locked');

    try {
      window.history.pushState({ cbt2ExamLock: true }, '', window.location.href);
    } catch {
      // ignore
    }

    let wakeLockSentinel: { release: () => Promise<void> } | null = null;
    const requestWakeLock = async () => {
      try {
        const nav = navigator as Navigator & {
          wakeLock?: { request: (type: 'screen') => Promise<{ release: () => Promise<void> }> };
        };
        if (nav.wakeLock && typeof nav.wakeLock.request === 'function' && !document.hidden) {
          wakeLockSentinel = await nav.wakeLock.request('screen');
        }
      } catch {
        // ignore if unsupported or blocked by battery saver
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

    const syncSleepServer = async (hiddenSinceMs: number | null) => {
      try {
        const res = await fetch(resolveCbt2ApiUrl('/api/siswa/ujian/sleep-state'), {
          method: 'POST',
          headers: getCbt2Headers({ 'Content-Type': 'application/json' }),
          body: JSON.stringify({
            id_siswa: siswa.id_siswa,
            id_jadwal: jadwalId,
            hidden_since_ms: hiddenSinceMs,
          }),
          keepalive: true,
        });
        if (res.ok) {
          const data = (await res.json()) as { autoFinished?: boolean; reason?: string };
          if (data.autoFinished) {
            void handleFinishExam(data.reason || 'Sesi ujian telah berakhir.');
          }
        }
      } catch {
        // ignore transient network error while going to sleep
      }
    };

    const checkSplitScreen = () => {
      if (!activeExamRef.current || finishingRef.current) return;
      if (mobile && isSplitScreenViewport()) {
        void handleFinishExam(
          'Terdeteksi membuat layar HP menjadi 2 (split-screen) saat ujian berlangsung. Ujian dianggap selesai.'
        );
      }
    };

    const initialSplitTimer = window.setTimeout(checkSplitScreen, 250);
    let resizeDebounce: number | null = null;
    const onResize = () => {
      if (!mobile) return;
      if (resizeDebounce !== null) window.clearTimeout(resizeDebounce);
      resizeDebounce = window.setTimeout(checkSplitScreen, 250);
    };
    window.addEventListener('resize', onResize);
    window.visualViewport?.addEventListener('resize', onResize);

    const handleResumeFromSleepOrBackground = () => {
      if (!activeExamRef.current || finishingRef.current) return;
      const now = Date.now();
      let sleepStartMs = hiddenSinceMsRef.current;
      if (!sleepStartMs) {
        try {
          const saved = window.localStorage.getItem(sleepKey);
          if (saved) {
            const parsed = Number(saved);
            if (Number.isFinite(parsed) && parsed > 0) sleepStartMs = parsed;
          }
        } catch {
          // ignore
        }
      }
      const hadSleep = Boolean(sleepStartMs);
      hiddenSinceMsRef.current = null;
      try {
        window.localStorage.removeItem(sleepKey);
      } catch {
        // ignore
      }
      const rem = Math.max(0, Math.ceil((examEndMsRef.current - now) / 1000));
      const totalDur = totalDurationSecRef.current || activeExamRef.current.jadwal.durasi_ujian * 60;
      setRemainingSeconds(rem);
      setElapsedSeconds(Math.max(0, totalDur - rem));
      if (rem <= 0) {
        void handleFinishExam('Waktu ujian telah habis.');
        return;
      }
      if (hadSleep && sleepStartMs) {
        const elapsedMs = Math.max(0, now - sleepStartMs);
        if (elapsedMs >= 800) {
          const sleepSec = Math.max(1, Math.floor(elapsedMs / 1000));
          setSleepResumeNotice(
            `Layar HP sempat nonaktif/sleep selama ${formatSleepDurationLabel(sleepSec)}. Ujian tetap dilanjutkan selama waktu masih tersedia.`
          );
          if (sleepNoticeTimerRef.current !== null) {
            window.clearTimeout(sleepNoticeTimerRef.current);
          }
          sleepNoticeTimerRef.current = window.setTimeout(() => {
            sleepNoticeTimerRef.current = null;
            setSleepResumeNotice('');
          }, 7000);
        }
        void syncSleepServer(null);
      }
      void requestWakeLock();
    };

    const onVisibilityChange = () => {
      if (!activeExamRef.current || finishingRef.current) return;
      if (Date.now() < examArmedAtRef.current) return;

      if (document.hidden) {
        if (!mobile) {
          void handleFinishExam(
            'Terdeteksi berpindah ke tab atau browser baru saat ujian berlangsung. Ujian dianggap selesai.'
          );
          return;
        }
        const now = Date.now();
        if (!hiddenSinceMsRef.current) {
          hiddenSinceMsRef.current = now;
          try {
            window.localStorage.setItem(sleepKey, String(now));
          } catch {
            // ignore
          }
        }
      } else if (mobile) {
        handleResumeFromSleepOrBackground();
      }
    };

    const onPageHide = () => {
      if (!activeExamRef.current || finishingRef.current || !mobile) return;
      if (Date.now() < examArmedAtRef.current) return;
      const now = Date.now();
      if (!hiddenSinceMsRef.current) {
        hiddenSinceMsRef.current = now;
        try {
          window.localStorage.setItem(sleepKey, String(now));
        } catch {
          // ignore
        }
      }
    };

    let blurTimer: number | null = null;
    const onBlur = () => {
      if (!activeExamRef.current || finishingRef.current) return;
      if (Date.now() < examArmedAtRef.current) return;
      if (mobile) return; // HP sleep does not close exam; split-screen & new tab finish exam
      if (blurTimer !== null) window.clearTimeout(blurTimer);
      blurTimer = window.setTimeout(() => {
        if (!activeExamRef.current || finishingRef.current) return;
        const tag = document.activeElement?.tagName?.toUpperCase() || '';
        if (tag === 'SELECT') return;
        if (!document.hasFocus()) {
          void handleFinishExam(
            'Terdeteksi berpindah ke jendela atau browser baru saat ujian berlangsung. Ujian dianggap selesai.'
          );
        }
      }, 500);
    };

    const onFocus = () => {
      if (blurTimer !== null) {
        window.clearTimeout(blurTimer);
        blurTimer = null;
      }
      if (mobile && !document.hidden) {
        handleResumeFromSleepOrBackground();
      }
    };

    const onBeforeUnload = (e: BeforeUnloadEvent) => {
      if (!activeExamRef.current || finishingRef.current) return;
      e.preventDefault();
      e.returnValue = 'Keluar dari halaman ujian akan menganggap ujian selesai.';
    };

    const onPopState = () => {
      if (!activeExamRef.current || finishingRef.current) return;
      try {
        window.history.pushState({ cbt2ExamLock: true }, '', window.location.href);
      } catch {
        // ignore
      }
      setExamWarningNotice(
        'Layar ujian terkunci. Kirimkan jawaban terlebih dahulu melalui tombol Selesai Ujian untuk kembali normal.'
      );
    };

    const onKeyDown = (e: KeyboardEvent) => {
      if (!activeExamRef.current || finishingRef.current) return;
      const target = e.target as HTMLElement | null;
      const tag = target?.tagName?.toUpperCase() || '';
      const isEditable = tag === 'INPUT' || tag === 'TEXTAREA' || Boolean(target?.isContentEditable);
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
        (!isEditable && (e.ctrlKey || e.metaKey) && ['c', 'v', 'x', 'a'].includes(key))
      ) {
        e.preventDefault();
        e.stopPropagation();
      }
    };

    const onContextMenu = (e: MouseEvent) => {
      if (!activeExamRef.current || finishingRef.current) return;
      const target = e.target as HTMLElement | null;
      const tag = target?.tagName?.toUpperCase() || '';
      if (tag === 'INPUT' || tag === 'TEXTAREA' || target?.isContentEditable) return;
      e.preventDefault();
    };

    document.addEventListener('visibilitychange', onVisibilityChange);
    window.addEventListener('beforeunload', onBeforeUnload);
    window.addEventListener('popstate', onPopState);
    window.addEventListener('keydown', onKeyDown, true);
    document.addEventListener('contextmenu', onContextMenu);
    window.addEventListener('pagehide', onPageHide);
    window.addEventListener('pageshow', onFocus);
    window.addEventListener('blur', onBlur);
    window.addEventListener('focus', onFocus);

    return () => {
      window.clearTimeout(initialSplitTimer);
      if (resizeDebounce !== null) window.clearTimeout(resizeDebounce);
      if (blurTimer !== null) window.clearTimeout(blurTimer);
      if (sleepNoticeTimerRef.current !== null) {
        window.clearTimeout(sleepNoticeTimerRef.current);
        sleepNoticeTimerRef.current = null;
      }
      releaseWakeLock();
      document.body.style.overflow = prevOverflow;
      document.documentElement.style.overscrollBehavior = prevOverscroll;
      document.documentElement.classList.remove('cbt-exam-locked');
      document.body.classList.remove('cbt-exam-locked');
      document.removeEventListener('visibilitychange', onVisibilityChange);
      window.removeEventListener('beforeunload', onBeforeUnload);
      window.removeEventListener('popstate', onPopState);
      window.removeEventListener('keydown', onKeyDown, true);
      document.removeEventListener('contextmenu', onContextMenu);
      window.removeEventListener('pagehide', onPageHide);
      window.removeEventListener('pageshow', onFocus);
      window.removeEventListener('blur', onBlur);
      window.removeEventListener('focus', onFocus);
      window.removeEventListener('resize', onResize);
      window.visualViewport?.removeEventListener('resize', onResize);
    };
  }, [activeExam, handleFinishExam, siswa]);

  const handleStartExam = async () => {
    if (isClassAccount || !confirmJadwal || !siswa) return;
    setConfirmError('');
    setExamTerminationNotice('');
    setExamWarningNotice('');
    setSleepResumeNotice('');
    try {
      const res = await apiFetch<{
        durasi: CbtDurasiSiswa;
        jadwal: CbtJadwal;
        bank: CbtBankSoal;
        items: ExamQuestionItem[];
      }>('/api/siswa/ujian/start', {
        method: 'POST',
        body: JSON.stringify({
          id_siswa: siswa.id_siswa,
          id_jadwal: confirmJadwal.id_jadwal,
          token: tokenInput.trim(),
        }),
      });
      const totalSec = res.jadwal.durasi_ujian * 60;
      const hmsParts = String(res.durasi?.lama_ujian || '00:00:00')
        .split(':')
        .map((p) => Number(p) || 0);
      const alreadyElapsedSec =
        hmsParts.length === 3
          ? Math.min(totalSec - 1, Math.max(0, hmsParts[0] * 3600 + hmsParts[1] * 60 + hmsParts[2]))
          : 0;
      const remSec = Math.max(1, totalSec - alreadyElapsedSec);
      totalDurationSecRef.current = totalSec;
      examEndMsRef.current = Date.now() + remSec * 1000;
      examArmedAtRef.current = Date.now() + 1200;
      hiddenSinceMsRef.current = null;
      setActiveExam(res);
      setCurrentIdx(0);
      setShowNavGrid(false);
      setRemainingSeconds(remSec);
      setElapsedSeconds(alreadyElapsedSec);
      setConfirmJadwal(null);
      setTokenInput('');
      await onRefresh();
    } catch (err) {
      setConfirmError(err instanceof Error ? err.message : 'Gagal memulai ujian.');
      await onRefresh();
    }
  };

  const handleSaveAnswer = async (item: ExamQuestionItem, answer: string, ragu?: number) => {
    if (!activeExam || !siswa) return;
    const updated = activeExam.items.map((it) =>
      it.id_soal_siswa === item.id_soal_siswa
        ? { ...it, jawaban_siswa: answer, soal_end: ragu !== undefined ? ragu : it.soal_end }
        : it
    );
    setActiveExam({ ...activeExam, items: updated });
    try {
      await apiFetch('/api/siswa/ujian/answer', {
        method: 'POST',
        body: JSON.stringify({
          id_soal_siswa: item.id_soal_siswa,
          jawaban_siswa: answer,
          soal_end: ragu !== undefined ? ragu : item.soal_end,
          lama_ujian: formatTime(elapsedSeconds),
          id_siswa: siswa.id_siswa,
          id_jadwal: activeExam.jadwal.id_jadwal,
        }),
      });
    } catch (err) {
      const message = err instanceof Error ? err.message : 'Sesi ujian telah berakhir.';
      setActiveExam(null);
      setExamWarningNotice('');
      setExamTerminationNotice(message);
      await onRefresh();
    }
  };

  // --- LOCKED: CLASS ACCOUNT CANNOT START OR CONTINUE EXAMS ---
  if (isClassAccount) {
    return (
      <div className="max-w-4xl mx-auto py-2 space-y-3 relative">
        {showLockNotifToast && (
          <div
            role="alert"
            aria-live="assertive"
            className="fixed top-4 right-4 z-[130] max-w-sm w-[calc(100vw-2rem)] bg-white rounded-xl shadow-xl border border-rose-300 overflow-hidden cbt-fade-up"
          >
            <div className="h-1 bg-gradient-to-r from-rose-500 via-amber-500 to-orange-500" />
            <div className="p-3.5 flex items-start gap-3">
              <div className="w-9 h-9 rounded-xl bg-gradient-to-br from-rose-500 to-amber-500 text-white flex items-center justify-center shrink-0 shadow-xs">
                <Lock className="w-4 h-4" />
              </div>
              <div className="min-w-0 flex-1">
                <div className="font-bold text-sm text-slate-900 font-display flex items-center gap-1.5">
                  <BellRing className="w-3.5 h-3.5 text-rose-600 shrink-0" />
                  <span>Ujian Dikunci — Akun Kelas</span>
                </div>
                <p className="text-xs text-slate-600 mt-1 leading-relaxed">
                  Tidak bisa melanjutkan ujian dengan akun kelas. Anda harus keluar dan login kembali menggunakan{' '}
                  <strong className="text-slate-900">Akun Siswa</strong>.
                </p>
              </div>
              <button
                type="button"
                onClick={() => setShowLockNotifToast(false)}
                className="p-1 text-slate-400 hover:text-slate-700 rounded-lg cursor-pointer shrink-0"
                aria-label="Tutup notifikasi kunci"
              >
                <X className="w-4 h-4" />
              </button>
            </div>
          </div>
        )}

        <section className="relative overflow-hidden rounded-xl bg-gradient-to-br from-rose-600 via-amber-500 to-indigo-600 cbt-animated-gradient text-white shadow-md px-4 py-3.5 cbt-fade-up">
          <span
            aria-hidden="true"
            className="pointer-events-none absolute -top-12 -right-12 w-44 h-44 rounded-full bg-white/15 blur-2xl cbt-float-orb"
          />
          <span
            aria-hidden="true"
            className="pointer-events-none absolute -bottom-14 left-1/3 w-48 h-48 rounded-full bg-amber-300/20 blur-2xl cbt-float-orb-reverse"
          />
          <div className="relative flex flex-col sm:flex-row sm:items-center gap-3">
            <div className="w-12 h-12 rounded-xl bg-white/20 backdrop-blur-sm border border-white/40 shadow-sm flex items-center justify-center shrink-0">
              <Lock className="w-6 h-6 text-white" />
            </div>
            <div className="min-w-0">
              <div className="text-[11px] font-semibold text-amber-100">
                Ujian CBT Versi 2 · Proteksi Akses Peserta
              </div>
              <h2 className="font-display font-extrabold text-lg sm:text-xl leading-tight text-white mt-0.5">
                Ujian Dikunci — Harus Menggunakan Akun Siswa
              </h2>
              <p className="text-xs text-white/90 mt-0.5">
                Akun kelas tidak dapat digunakan untuk memulai atau melanjutkan ujian CBT.
              </p>
            </div>
          </div>
        </section>

        <div className="bg-white rounded-xl shadow-sm border border-rose-200/80 overflow-hidden cbt-fade-up cbt-stagger-1">
          <div className="h-1 bg-gradient-to-r from-rose-500 via-amber-500 to-sky-500" />
          <div className="px-4 py-3.5 space-y-4">
            <div className="bg-gradient-to-r from-rose-50 via-amber-50 to-orange-50 border border-amber-200/90 rounded-xl p-4 md:p-3.5 flex items-start gap-3">
              <div className="w-10 h-10 rounded-xl bg-gradient-to-br from-rose-500 to-orange-500 text-white flex items-center justify-center shrink-0 shadow-xs">
                <ShieldAlert className="w-5 h-5" />
              </div>
              <div className="space-y-1 text-sm">
                <div className="font-bold text-rose-950 font-display">
                  Tidak Bisa Melanjutkan Ujian dengan Akun Kelas
                </div>
                <p className="text-xs md:text-sm text-slate-700 leading-relaxed">
                  Saat ini Anda login menggunakan akun kelas{' '}
                  <strong className="text-slate-900">({accountLabel || 'Akun Kelas'})</strong>.
                  Akses pengerjaan ujian dikunci agar identitas dan nilai tercatat atas nama masing-masing peserta. Anda harus keluar dan login kembali menggunakan{' '}
                  <strong className="text-indigo-700">Akun Siswa</strong>.
                </p>
              </div>
            </div>

            <div className="grid sm:grid-cols-3 gap-3">
              <div className="bg-rose-50/70 border border-rose-100 rounded-xl p-4 space-y-1.5">
                <div className="w-7 h-7 rounded-lg bg-gradient-to-br from-rose-500 to-orange-500 text-white text-xs font-extrabold flex items-center justify-center tabular-nums">
                  1
                </div>
                <div className="font-bold text-sm text-rose-950">Keluar dari Akun Kelas</div>
                <p className="text-xs text-slate-600 leading-relaxed">
                  Klik tombol <strong>Keluar &amp; Login Akun Siswa</strong> di bawah ini untuk keluar dari sesi akun kelas.
                </p>
              </div>

              <div className="bg-sky-50/70 border border-sky-100 rounded-xl p-4 space-y-1.5">
                <div className="w-7 h-7 rounded-lg bg-gradient-to-br from-sky-500 to-indigo-500 text-white text-xs font-extrabold flex items-center justify-center tabular-nums">
                  2
                </div>
                <div className="font-bold text-sm text-sky-950">Login dengan Akun Siswa</div>
                <p className="text-xs text-slate-600 leading-relaxed">
                  Pada Portal Peserta Didik, pilih kelas lalu pilih <strong>nama siswa Anda</strong> masing-masing.
                </p>
              </div>

              <div className="bg-emerald-50/70 border border-emerald-100 rounded-xl p-4 space-y-1.5">
                <div className="w-7 h-7 rounded-lg bg-gradient-to-br from-emerald-500 to-teal-500 text-white text-xs font-extrabold flex items-center justify-center tabular-nums">
                  3
                </div>
                <div className="font-bold text-sm text-emerald-950">Buka Ujian CBT 2</div>
                <p className="text-xs text-slate-600 leading-relaxed">
                  Masuk ke menu <strong>Ujian CBT 2</strong>, masukkan token ujian dari pengawas, lalu lanjutkan mengerjakan soal.
                </p>
              </div>
            </div>

            <div className="flex flex-wrap items-center gap-3 pt-2 border-t border-slate-100">
              {onLogout && (
                <button
                  type="button"
                  onClick={onLogout}
                  className="bg-gradient-to-r from-rose-600 via-amber-600 to-orange-500 hover:from-rose-700 hover:via-amber-700 hover:to-orange-600 text-white font-bold text-sm px-6 py-2.5 rounded-xl flex items-center gap-2 transition-all cursor-pointer shadow-sm whitespace-nowrap shrink-0"
                >
                  <LogOut className="w-4 h-4" /> Keluar &amp; Login Akun Siswa
                </button>
              )}
              {onBackDashboard && (
                <button
                  type="button"
                  onClick={onBackDashboard}
                  className="bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold text-sm px-5 py-2.5 rounded-xl flex items-center gap-2 transition-colors cursor-pointer whitespace-nowrap shrink-0"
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

  // --- NILAI SISWA ---
  if (route === 'siswa/nilai' && siswa) {
    const myNilai = db.cbt_nilai.filter((n) => n.id_siswa === siswa.id_siswa);
    const myLogs = db.log_materi.filter((l) => l.id_siswa === siswa.id_siswa && l.nilai);
    const visibleTotals = myNilai
      .map((n) => {
        const j = db.cbt_jadwal.find((x) => x.id_jadwal === n.id_jadwal);
        if (j?.hasil_tampil !== 1) return null;
        return (
          Number(n.pg_nilai) +
          Number(n.kompleks_nilai) +
          Number(n.jodohkan_nilai) +
          Number(n.isian_nilai) +
          Number(n.essai_nilai)
        );
      })
      .filter((v): v is number => v !== null);
    const avgCbt = visibleTotals.length
      ? (visibleTotals.reduce((a, b) => a + b, 0) / visibleTotals.length).toFixed(1)
      : '-';
    const maxCbt = visibleTotals.length ? Math.max(...visibleTotals).toFixed(1) : '-';

    return (
      <div className="space-y-3">
        <section className="relative overflow-hidden rounded-xl bg-gradient-to-br from-amber-500 via-orange-500 to-rose-600 cbt-animated-gradient text-white px-4 py-3.5 shadow-md cbt-fade-up">
          <span
            aria-hidden="true"
            className="pointer-events-none absolute -top-12 -right-10 w-44 h-44 rounded-full bg-white/15 blur-2xl cbt-float-orb"
          />
          <div className="relative flex flex-col lg:flex-row lg:items-center justify-between gap-3">
            <div className="flex items-start gap-3">
              <div className="w-10 h-10 rounded-xl bg-white/15 border border-white/25 flex items-center justify-center shrink-0">
                <Trophy className="w-5 h-5 text-amber-100" />
              </div>
              <div>
                <div className="text-[11px] font-semibold text-amber-100">Portal Siswa · Capaian Belajar</div>
                <h2 className="font-display text-lg sm:text-xl font-bold tracking-tight">Nilai &amp; Hasil Ujian Saya</h2>
                <p className="text-xs text-orange-50/90 mt-0.5">
                  Rangkuman nilai ujian CBT 2 dan evaluasi tugas harian {siswa.nama}.
                </p>
              </div>
            </div>
            <div className="grid grid-cols-3 gap-2 shrink-0">
              <div className="rounded-xl bg-white/15 border border-white/25 px-3 py-1.5 text-center min-w-[72px]">
                <div className="text-base font-extrabold tabular-nums">{avgCbt}</div>
                <div className="text-[10px] text-amber-100">Rata CBT</div>
              </div>
              <div className="rounded-xl bg-white/15 border border-white/25 px-3 py-1.5 text-center min-w-[72px]">
                <div className="text-base font-extrabold tabular-nums">{maxCbt}</div>
                <div className="text-[10px] text-amber-100">Tertinggi</div>
              </div>
              <div className="rounded-xl bg-white/15 border border-white/25 px-3 py-1.5 text-center min-w-[72px]">
                <div className="text-base font-extrabold tabular-nums">{myLogs.length}</div>
                <div className="text-[10px] text-amber-100">Tugas</div>
              </div>
            </div>
          </div>
        </section>

        <section className="bg-white border border-amber-200/80 rounded-xl overflow-hidden shadow-xs">
          <div className="h-1 w-full bg-gradient-to-r from-amber-500 via-orange-500 to-rose-500" />
          <div className="p-3 sm:p-3.5 space-y-2.5">
            <div className="flex items-center justify-between">
              <h3 className="font-display text-sm font-bold text-slate-900 flex items-center gap-1.5">
                <Award className="w-4 h-4 text-amber-600" />
                <span>Nilai Ujian CBT Saya</span>
              </h3>
              <span className="text-[11px] font-medium text-slate-500 tabular-nums">{myNilai.length} ujian</span>
            </div>
            <div className="overflow-x-auto">
              <table className="w-full text-xs">
                <thead>
                  <tr className="border-b border-slate-200 text-slate-500 text-left">
                    <th className="py-2 pr-3 font-semibold">Mata Pelajaran / Ujian</th>
                    <th className="py-2 pr-3 font-semibold text-right">PG</th>
                    <th className="py-2 pr-3 font-semibold text-right">Kompleks</th>
                    <th className="py-2 pr-3 font-semibold text-right">Jodohkan</th>
                    <th className="py-2 pr-3 font-semibold text-right">Isian</th>
                    <th className="py-2 pr-3 font-semibold text-right">Esai</th>
                    <th className="py-2 font-semibold text-right">Total Nilai</th>
                  </tr>
                </thead>
                <tbody className="divide-y divide-slate-100">
                  {myNilai.length === 0 ? (
                    <tr>
                      <td colSpan={7} className="py-6 text-center text-xs text-slate-500">
                        Belum ada hasil ujian yang dipublikasikan.
                      </td>
                    </tr>
                  ) : (
                    myNilai.map((n) => {
                      const j = db.cbt_jadwal.find((x) => x.id_jadwal === n.id_jadwal);
                      const bk = db.cbt_bank_soal.find((b) => b.id_bank === j?.id_bank);
                      const mp = db.master_mapel.find((m) => m.id_mapel === bk?.bank_mapel_id);
                      const total =
                        Number(n.pg_nilai) +
                        Number(n.kompleks_nilai) +
                        Number(n.jodohkan_nilai) +
                        Number(n.isian_nilai) +
                        Number(n.essai_nilai);
                      return (
                        <tr key={n.id_nilai} className="hover:bg-amber-50/30 transition-colors">
                          <td className="py-2 pr-3 font-semibold text-slate-900">
                            {mp?.nama_mapel} <span className="font-mono text-slate-500">({bk?.bank_kode})</span>
                          </td>
                          <td className="py-2 pr-3 text-right font-mono tabular-nums">{n.pg_nilai}</td>
                          <td className="py-2 pr-3 text-right font-mono tabular-nums">{n.kompleks_nilai}</td>
                          <td className="py-2 pr-3 text-right font-mono tabular-nums">{n.jodohkan_nilai}</td>
                          <td className="py-2 pr-3 text-right font-mono tabular-nums">{n.isian_nilai}</td>
                          <td className="py-2 pr-3 text-right font-mono tabular-nums">{n.essai_nilai}</td>
                          <td className="py-2 text-right font-mono font-bold text-orange-700 tabular-nums">
                            {j?.hasil_tampil === 1 ? total.toFixed(2) : 'Disembunyikan'}
                          </td>
                        </tr>
                      );
                    })
                  )}
                </tbody>
              </table>
            </div>
          </div>
        </section>

        <section className="bg-white border border-teal-200/80 rounded-xl overflow-hidden shadow-xs">
          <div className="h-1 w-full bg-gradient-to-r from-teal-500 via-emerald-500 to-cyan-500" />
          <div className="p-3 sm:p-3.5 space-y-2.5">
            <h3 className="font-display text-sm font-bold text-slate-900">Nilai Tugas Harian E-Learning</h3>
            <div className="overflow-x-auto">
              <table className="w-full text-xs">
                <thead>
                  <tr className="border-b border-slate-200 text-slate-500 text-left">
                    <th className="py-2 pr-3 font-semibold">Aktivitas</th>
                    <th className="py-2 pr-3 font-semibold">Catatan Guru</th>
                    <th className="py-2 font-semibold text-right">Nilai</th>
                  </tr>
                </thead>
                <tbody className="divide-y divide-slate-100">
                  {myLogs.length === 0 ? (
                    <tr>
                      <td colSpan={3} className="py-5 text-center text-xs text-slate-500">
                        Belum ada nilai tugas harian yang tercatat.
                      </td>
                    </tr>
                  ) : (
                    myLogs.map((l) => (
                      <tr key={l.id_log} className="hover:bg-teal-50/30 transition-colors">
                        <td className="py-2 pr-3 font-semibold text-slate-900">{l.log_desc}</td>
                        <td className="py-2 pr-3 text-slate-600">{l.catatan || '-'}</td>
                        <td className="py-2 text-right font-mono font-bold text-emerald-700 tabular-nums">{l.nilai}</td>
                      </tr>
                    ))
                  )}
                </tbody>
              </table>
            </div>
          </div>
        </section>
      </div>
    );
  }

  // --- ACTIVE EXAM PLAYER ---
  if (activeExam) {
    const item = activeExam.items[currentIdx];
    const totalQ = activeExam.items.length;
    const answeredCount = activeExam.items.filter((it) => {
      const val = String(it.jawaban_siswa || '').trim();
      return val !== '' && val !== '[]' && val !== '{}';
    }).length;

    const optionOrder = [
      { key: 'A', alias: item.opsi_alias_a || 'A', text: item.opsi_a, image: resolveMediaAssetUrl(item.file_a) },
      { key: 'B', alias: item.opsi_alias_b || 'B', text: item.opsi_b, image: resolveMediaAssetUrl(item.file_b) },
      { key: 'C', alias: item.opsi_alias_c || 'C', text: item.opsi_c, image: resolveMediaAssetUrl(item.file_c) },
      { key: 'D', alias: item.opsi_alias_d || 'D', text: item.opsi_d, image: resolveMediaAssetUrl(item.file_d) },
      { key: 'E', alias: item.opsi_alias_e || 'E', text: item.opsi_e, image: resolveMediaAssetUrl(item.file_e) },
    ].filter((o) => (o.text && o.text.trim() !== '') || (o.image && o.image.trim() !== ''));

    const examOverlay = (
      <div className="fixed inset-0 z-[120] min-h-[100dvh] bg-slate-100 overflow-y-auto overscroll-none select-none">
        <div className="max-w-5xl mx-auto p-4 sm:p-6 md:p-8 lg:p-10 space-y-4 sm:space-y-5">
          {/* Lock Mode Security Bar */}
          <div className="bg-gradient-to-r from-slate-900 via-teal-950 to-indigo-950 text-slate-100 rounded-2xl px-4 py-2.5 sm:px-5 flex flex-wrap items-center justify-between gap-2 text-xs shadow-sm">
            <div className="flex items-center gap-2 min-w-0">
              <Lock className="w-3.5 h-3.5 text-amber-400 shrink-0" />
              <span className="font-semibold text-amber-300 whitespace-nowrap">Mode Ujian Terkunci</span>
              <span className="text-slate-300 hidden sm:inline truncate">
                &middot; Jangan pindah tab/browser atau split-screen HP. Sleep HP tidak menutup soal.
              </span>
            </div>
          </div>
        {/* Sleep duration temporary notice */}
        {sleepResumeNotice && (
          <div
            role="status"
            aria-live="polite"
            className="bg-amber-50 border border-amber-300 text-amber-950 rounded-2xl px-4 py-3 flex items-center justify-between gap-3 text-xs font-medium shadow-xs"
          >
            <div className="flex items-start gap-2 min-w-0">
              <ShieldAlert className="w-4 h-4 text-amber-600 shrink-0 mt-0.5" />
              <span>{sleepResumeNotice}</span>
            </div>
            <button
              type="button"
              onClick={() => {
                if (sleepNoticeTimerRef.current !== null) {
                  window.clearTimeout(sleepNoticeTimerRef.current);
                  sleepNoticeTimerRef.current = null;
                }
                setSleepResumeNotice('');
              }}
              className="p-0.5 text-amber-700 hover:text-amber-950 cursor-pointer shrink-0"
              aria-label="Tutup pemberitahuan"
            >
              <X className="w-3.5 h-3.5" />
            </button>
          </div>
        )}
        {/* Anti-cheat warning notice */}
        {examWarningNotice && (
          <div className="bg-amber-50 border border-amber-300 text-amber-900 rounded-2xl px-4 py-3 flex items-start justify-between gap-3 text-xs shadow-xs">
            <div className="flex items-start gap-2">
              <ShieldAlert className="w-4 h-4 text-amber-600 shrink-0 mt-0.5" />
              <span>{examWarningNotice}</span>
            </div>
            <button
              type="button"
              onClick={() => setExamWarningNotice('')}
              className="p-0.5 text-amber-700 hover:text-amber-900 cursor-pointer shrink-0"
              aria-label="Tutup peringatan"
            >
              <X className="w-3.5 h-3.5" />
            </button>
          </div>
        )}

        {/* Top Exam Header */}
        <div className="bg-white border border-slate-200/90 rounded-2xl shadow-sm px-4 py-3 sm:px-5 sm:py-3.5 flex flex-wrap items-center justify-between gap-3">
          <div className="flex items-center gap-2.5 flex-wrap min-w-0">
            <span className="px-2.5 py-1 bg-teal-700 text-white font-mono text-xs font-bold rounded-lg tabular-nums shrink-0">
              Soal {currentIdx + 1} / {totalQ}
            </span>
            <span className="text-sm font-semibold text-slate-900 truncate">{activeExam.bank.bank_nama}</span>
          </div>

          <div className="flex items-center gap-2 sm:gap-2.5 flex-wrap">
            <div className="flex items-center gap-1 border border-slate-200 rounded-xl p-1 bg-slate-50/70">
              <button type="button" onClick={() => setFontScale((s) => Math.max(0.85, s - 0.1))} className="p-1.5 text-slate-600 hover:bg-white hover:shadow-xs rounded-lg cursor-pointer transition-all" aria-label="Perkecil teks"><ZoomOut className="w-3.5 h-3.5" /></button>
              <button type="button" onClick={() => setFontScale((s) => Math.min(1.4, s + 0.1))} className="p-1.5 text-slate-600 hover:bg-white hover:shadow-xs rounded-lg cursor-pointer transition-all" aria-label="Perbesar teks"><ZoomIn className="w-3.5 h-3.5" /></button>
            </div>
            <div className="px-3 py-1.5 bg-red-50 border border-red-200 text-red-700 rounded-xl flex items-center gap-1.5 font-mono text-xs font-bold tabular-nums">
              <Clock className="w-3.5 h-3.5" />
              <span>{formatTime(remainingSeconds)}</span>
            </div>
            <button
              type="button"
              onClick={() => setShowNavGrid(!showNavGrid)}
              className="px-3 py-1.5 border border-slate-300 bg-white text-slate-700 hover:bg-slate-50 rounded-xl text-xs font-semibold flex items-center gap-1.5 cursor-pointer transition-colors"
            >
              <Grid className="w-3.5 h-3.5" /> Daftar Soal ({answeredCount}/{totalQ})
            </button>
          </div>
        </div>

        <div className="grid grid-cols-1 lg:grid-cols-12 gap-4 sm:gap-5 items-start">
          {/* Question Body */}
          <div className={`${showNavGrid ? 'lg:col-span-8' : 'lg:col-span-12'} bg-white border border-slate-200/90 rounded-2xl shadow-sm p-5 sm:p-6 md:p-7 space-y-5`}>
            <div className="space-y-3 select-none" style={{ fontSize: `${fontScale}rem` }}>
              <MathRichContent
                content={item.soal_html}
                className="text-slate-900 leading-relaxed [&_img]:max-h-72 [&_img]:rounded-xl"
              />
              {item.file && (
                <img
                  src={resolveMediaAssetUrl(item.file)}
                  alt="Gambar Soal"
                  className="max-h-72 rounded-xl border border-slate-200 bg-slate-50 object-contain"
                  referrerPolicy="no-referrer"
                />
              )}
            </div>

            {/* TYPE 1: PILIHAN GANDA */}
            {item.jenis_soal === 1 && (
              <div className="space-y-2.5">
                {optionOrder.map((opt, idx) => {
                  const displayLetter = ['A', 'B', 'C', 'D', 'E'][idx];
                  const selected = item.jawaban_siswa.toUpperCase() === opt.key;
                  return (
                    <button
                      key={opt.key}
                      type="button"
                      onClick={() => handleSaveAnswer(item, opt.key)}
                      className={`w-full text-left p-3.5 rounded-lg border flex items-start gap-3 transition-colors cursor-pointer ${
                        selected ? 'border-teal-700 bg-teal-50 text-teal-950 font-medium' : 'border-slate-200 hover:bg-slate-50 text-slate-800'
                      }`}
                    >
                      <span className={`w-7 h-7 rounded-full flex items-center justify-center font-mono text-xs font-bold shrink-0 ${
                        selected ? 'bg-teal-700 text-white' : 'bg-slate-100 text-slate-700'
                      }`}>
                        {displayLetter}
                      </span>
                      <div className="min-w-0 flex-1 space-y-2 pt-0.5">
                        {opt.text && (
                          <MathRichContent
                            content={opt.text}
                            className="text-sm [&_p]:inline [&_img]:max-h-36 [&_img]:rounded [&_img]:my-1"
                          />
                        )}
                        {opt.image && (
                          <img
                            src={opt.image}
                            alt={`Gambar pilihan ${displayLetter}`}
                            className="max-h-40 rounded-lg border border-slate-200 bg-white object-contain"
                            referrerPolicy="no-referrer"
                          />
                        )}
                      </div>
                    </button>
                  );
                })}
              </div>
            )}

            {/* TYPE 2: PG KOMPLEKS */}
            {item.jenis_soal === 2 && (
              <div className="space-y-2.5">
                <p className="text-xs text-slate-500">Pilih lebih dari satu jawaban yang benar:</p>
                {optionOrder.map((opt) => {
                  let selectedArr: string[] = [];
                  try { selectedArr = JSON.parse(item.jawaban_siswa || '[]'); } catch { selectedArr = []; }
                  const checked = selectedArr.includes(opt.key);
                  return (
                    <label
                      key={opt.key}
                      className={`w-full p-3.5 rounded-lg border flex items-start gap-3 cursor-pointer ${
                        checked ? 'border-teal-700 bg-teal-50' : 'border-slate-200 hover:bg-slate-50'
                      }`}
                    >
                      <input
                        type="checkbox"
                        className="mt-1"
                        checked={checked}
                        onChange={(e) => {
                          const next = e.target.checked
                            ? [...selectedArr, opt.key]
                            : selectedArr.filter((x) => x !== opt.key);
                          handleSaveAnswer(item, JSON.stringify(next));
                        }}
                      />
                      <div className="min-w-0 flex-1 space-y-2">
                        {opt.text && (
                          <MathRichContent
                            content={opt.text}
                            className="text-sm text-slate-800 [&_p]:inline [&_img]:max-h-36 [&_img]:rounded [&_img]:my-1"
                          />
                        )}
                        {opt.image && (
                          <img
                            src={opt.image}
                            alt={`Gambar pilihan ${opt.key}`}
                            className="max-h-40 rounded-lg border border-slate-200 bg-white object-contain"
                            referrerPolicy="no-referrer"
                          />
                        )}
                      </div>
                    </label>
                  );
                })}
              </div>
            )}

            {/* Supporting A-E options/images if provided on Menjodohkan / Isian / Esai */}
            {(item.jenis_soal === 3 || item.jenis_soal === 4 || item.jenis_soal === 5) && optionOrder.length > 0 && (
              <div className="grid grid-cols-1 sm:grid-cols-2 gap-2">
                {optionOrder.map((opt) => (
                  <div
                    key={opt.key}
                    className="p-2.5 rounded-lg border border-slate-200 bg-slate-50/70 flex items-start gap-2"
                  >
                    <span className="font-mono text-xs font-bold text-slate-600 shrink-0">{opt.key}.</span>
                    <div className="min-w-0 flex-1 space-y-1.5">
                      {opt.text && <MathRichContent content={opt.text} className="text-xs text-slate-800" />}
                      {opt.image && (
                        <img
                          src={opt.image}
                          alt={`Lampiran ${opt.key}`}
                          className="max-h-32 rounded-lg border border-slate-200 bg-white object-contain"
                          referrerPolicy="no-referrer"
                        />
                      )}
                    </div>
                  </div>
                ))}
              </div>
            )}

            {/* TYPE 3: MENJODOHKAN (Tarik Garis Interaktif) */}
            {item.jenis_soal === 3 && item.jodohkan_data && (() => {
              const jd = item.jodohkan_data!;
              let rawMap: Record<string, string[]> = {};
              try {
                const parsed = JSON.parse(item.jawaban_siswa || '{}');
                if (parsed && typeof parsed === 'object' && !Array.isArray(parsed)) {
                  rawMap = parsed;
                }
              } catch {
                rawMap = {};
              }

              const hasArrays = Array.isArray(jd.kiri) && jd.kiri.length > 0 && Array.isArray(jd.kanan) && jd.kanan.length > 0;
              const rowsMap = jd.jawaban || {};
              const legacyKeys = !hasArrays ? Object.keys(rowsMap) : [];
              const legacyRights: string[] = [];
              if (!hasArrays) {
                legacyKeys.forEach((rk) => {
                  (rowsMap[rk] || []).forEach((rv) => {
                    if (!legacyRights.includes(rv)) legacyRights.push(rv);
                  });
                });
              }

              const kiriList = hasArrays ? jd.kiri : legacyKeys;
              const kananList = hasArrays ? jd.kanan : legacyRights;

              if (kiriList.length === 0 || kananList.length === 0) {
                return (
                  <div className="text-xs text-slate-500 p-3 rounded-xl border border-slate-200 bg-slate-50">
                    Data pasangan menjodohkan belum tersedia.
                  </div>
                );
              }

              const normalizedMap: Record<string, string[]> = hasArrays
                ? rawMap
                : (() => {
                    const m: Record<string, string[]> = {};
                    legacyKeys.forEach((kl, kIdx) => {
                      const vals = Array.isArray(rawMap[kl]) ? rawMap[kl] : [];
                      const mapped = vals
                        .map((v) => String(legacyRights.indexOf(v)))
                        .filter((idxStr) => idxStr !== '-1');
                      if (mapped.length > 0) m[String(kIdx)] = mapped;
                    });
                    return m;
                  })();

              return (
                <MenjodohkanLineBoard
                  mode="exam"
                  kiri={kiriList}
                  kanan={kananList}
                  valueMap={normalizedMap}
                  allowMulti={jd.type === '2'}
                  onChangeMap={(nextIdxMap) => {
                    if (hasArrays) {
                      handleSaveAnswer(item, JSON.stringify(nextIdxMap));
                    } else {
                      const out: Record<string, string[]> = {};
                      Object.keys(nextIdxMap).forEach((kIdxStr) => {
                        const kl = legacyKeys[Number(kIdxStr)];
                        if (!kl) return;
                        const vals = (nextIdxMap[kIdxStr] || [])
                          .map((rIdxStr) => legacyRights[Number(rIdxStr)])
                          .filter((v): v is string => typeof v === 'string');
                        if (vals.length > 0) out[kl] = vals;
                      });
                      handleSaveAnswer(item, JSON.stringify(out));
                    }
                  }}
                />
              );
            })()}

            {/* TYPE 4: ISIAN SINGKAT */}
            {item.jenis_soal === 4 && (
              <div>
                <label className="block text-xs font-medium text-slate-700 mb-1.5">Jawaban Singkat:</label>
                <input
                  type="text"
                  value={item.jawaban_siswa}
                  onChange={(e) => handleSaveAnswer(item, e.target.value)}
                  placeholder="Tulis jawaban singkat di sini..."
                  className="w-full max-w-md px-3.5 py-2.5 text-sm border border-slate-300 rounded-lg focus:ring-2 focus:ring-teal-600 focus:outline-none"
                />
              </div>
            )}

            {/* TYPE 5: URAIAN / ESAI */}
            {item.jenis_soal === 5 && (
              <div>
                <label className="block text-xs font-medium text-slate-700 mb-1.5">Jawaban Uraian:</label>
                <textarea
                  rows={5}
                  value={item.jawaban_siswa}
                  onChange={(e) => handleSaveAnswer(item, e.target.value)}
                  placeholder="Tuliskan langkah penyelesaian dan jawaban uraian Anda..."
                  className="w-full px-3.5 py-2.5 text-sm border border-slate-300 rounded-lg focus:ring-2 focus:ring-teal-600 focus:outline-none"
                />
              </div>
            )}

            {/* Footer Controls */}
            <div className="pt-4 border-t border-slate-200 flex flex-wrap items-center justify-between gap-3">
              <button
                type="button"
                disabled={currentIdx === 0}
                onClick={() => setCurrentIdx((i) => Math.max(0, i - 1))}
                className="px-4 py-2 text-xs font-semibold border border-slate-300 rounded-lg disabled:opacity-40 flex items-center gap-1.5 cursor-pointer"
              >
                <ArrowLeft className="w-4 h-4" /> Soal Sebelumnya
              </button>

              <button
                type="button"
                onClick={() => handleSaveAnswer(item, item.jawaban_siswa, item.soal_end === 1 ? 0 : 1)}
                className={`px-4 py-2 text-xs font-semibold rounded-lg border flex items-center gap-1.5 cursor-pointer ${
                  item.soal_end === 1 ? 'bg-amber-100 border-amber-400 text-amber-900' : 'border-slate-300 text-slate-700'
                }`}
              >
                <Flag className="w-3.5 h-3.5" /> {item.soal_end === 1 ? 'Ragu-ragu (Aktif)' : 'Tandai Ragu-ragu'}
              </button>

              {currentIdx < totalQ - 1 ? (
                <button
                  type="button"
                  onClick={() => setCurrentIdx((i) => Math.min(totalQ - 1, i + 1))}
                  className="px-4 py-2 text-xs font-semibold bg-teal-700 text-white rounded-lg flex items-center gap-1.5 cursor-pointer"
                >
                  Soal Berikutnya <ArrowRight className="w-4 h-4" />
                </button>
              ) : (
                <button
                  type="button"
                  onClick={() => void handleFinishExam()}
                  className="px-4 py-2 text-xs font-semibold bg-emerald-700 hover:bg-emerald-800 text-white rounded-lg flex items-center gap-1.5 cursor-pointer"
                >
                  <CheckCircle className="w-4 h-4" /> Selesai Ujian
                </button>
              )}
            </div>
          </div>

          {showNavGrid && (
            <div className="lg:col-span-4 bg-white border border-slate-200/90 rounded-2xl shadow-sm p-4 sm:p-5 space-y-4">
              <div className="flex items-center justify-between gap-2">
                <div className="text-xs font-bold uppercase tracking-wide text-slate-700">
                  Navigasi Nomor Soal
                </div>
                <span className="text-[11px] font-medium text-teal-700 tabular-nums">
                  {answeredCount} / {totalQ} terjawab
                </span>
              </div>
              <div className="flex flex-wrap gap-2 text-[11px] text-slate-600">
                <span className="flex items-center gap-1"><span className="w-3 h-3 rounded bg-teal-600 inline-block" /> Dijawab</span>
                <span className="flex items-center gap-1"><span className="w-3 h-3 rounded bg-amber-400 inline-block" /> Ragu-ragu</span>
                <span className="flex items-center gap-1"><span className="w-3 h-3 rounded bg-slate-200 inline-block" /> Belum</span>
              </div>
              <div className="grid grid-cols-5 sm:grid-cols-6 lg:grid-cols-5 gap-1.5">
                {activeExam.items.map((it, idx) => {
                  const val = String(it.jawaban_siswa || '').trim();
                  const answered = val !== '' && val !== '[]' && val !== '{}';
                  const ragu = it.soal_end === 1;
                  const active = idx === currentIdx;
                  return (
                    <button
                      key={it.id_soal_siswa}
                      type="button"
                      onClick={() => setCurrentIdx(idx)}
                      className={`h-9 rounded-lg text-xs font-bold font-mono border transition-all cursor-pointer ${
                        active ? 'ring-2 ring-teal-700 ring-offset-1' : ''
                      } ${
                        ragu
                          ? 'bg-amber-400 border-amber-500 text-slate-900'
                          : answered
                          ? 'bg-teal-600 border-teal-700 text-white'
                          : 'bg-slate-50 border-slate-300 text-slate-700 hover:bg-slate-100'
                      }`}
                    >
                      {idx + 1}
                    </button>
                  );
                })}
              </div>
              <button
                type="button"
                onClick={() => void handleFinishExam()}
                className="w-full py-2.5 text-xs font-semibold bg-emerald-700 hover:bg-emerald-800 text-white rounded-lg flex items-center justify-center gap-1.5 cursor-pointer"
              >
                <CheckCircle className="w-4 h-4" /> Selesai &amp; Kumpulkan Ujian
              </button>
            </div>
          )}
        </div>
      </div>
    </div>
    );

    return typeof document !== 'undefined' ? createPortal(examOverlay, document.body) : examOverlay;
  }

  // --- DAFTAR UJIAN SISWA ---
  const myJadwal = getActiveStudentJadwal(db, siswa);
  const todayIso = getTodayLocalIso();
  const nowDateLabel = new Date().toLocaleDateString('id-ID', {
    weekday: 'long',
    day: 'numeric',
    month: 'long',
    year: 'numeric',
  });
  const cardGradients = [
    'from-teal-500 via-emerald-500 to-cyan-500',
    'from-indigo-500 via-violet-500 to-purple-500',
    'from-sky-500 via-blue-500 to-cyan-500',
    'from-amber-500 via-orange-500 to-rose-500',
  ];

  const handleSyncJadwal = async () => {
    setSyncingJadwal(true);
    try {
      await onRefresh();
    } finally {
      setSyncingJadwal(false);
    }
  };

  return (
    <div className="space-y-3">
      {examTerminationNotice && (
        <div
          role="alert"
          className="bg-rose-50 border border-rose-200 rounded-xl p-3.5 flex items-start justify-between gap-3 text-rose-900 shadow-sm cbt-fade-up"
        >
          <div className="flex items-start gap-2.5">
            <div className="w-8 h-8 rounded-lg bg-rose-600 text-white flex items-center justify-center shrink-0">
              <ShieldAlert className="w-4 h-4" />
            </div>
            <div>
              <div className="font-display text-sm font-bold text-rose-950">
                Ujian Diakhiri Otomatis
              </div>
              <p className="text-xs text-rose-800 mt-0.5 leading-relaxed">
                {examTerminationNotice}
              </p>
            </div>
          </div>
          <button
            type="button"
            onClick={() => setExamTerminationNotice('')}
            className="p-1 text-rose-500 hover:text-rose-800 rounded-lg cursor-pointer shrink-0"
            aria-label="Tutup pemberitahuan"
          >
            <X className="w-4 h-4" />
          </button>
        </div>
      )}

      {/* Vibrant Animated Header Banner */}
      <section className="relative overflow-hidden rounded-xl bg-gradient-to-br from-teal-600 via-cyan-600 to-indigo-600 cbt-animated-gradient text-white px-4 py-3.5 shadow-md cbt-fade-up">
        <span
          aria-hidden="true"
          className="pointer-events-none absolute -top-14 -right-10 w-44 h-44 rounded-full bg-white/15 blur-2xl cbt-float-orb"
        />
        <span
          aria-hidden="true"
          className="pointer-events-none absolute -bottom-16 left-1/4 w-48 h-48 rounded-full bg-emerald-300/20 blur-2xl cbt-float-orb-reverse"
        />
        <div
          aria-hidden="true"
          className="pointer-events-none absolute inset-y-0 w-1/3 bg-gradient-to-r from-transparent via-white/15 to-transparent cbt-shimmer-sweep"
        />

        <div className="relative flex flex-col sm:flex-row sm:items-center justify-between gap-3">
          <div className="space-y-0.5 min-w-0">
            <div className="inline-flex items-center gap-1.5 text-[11px] font-medium text-teal-100">
              <Sparkles className="w-3.5 h-3.5 shrink-0" />
              <span>{nowDateLabel} · Tersinkron Real-time</span>
            </div>
            <h2 className="font-display text-lg sm:text-xl font-bold tracking-tight">
              Jadwal Ujian CBT Berlangsung
            </h2>
            <p className="text-xs text-white/85 tabular-nums">
              Kelas {siswa?.nama_kelas || '-'} · {myJadwal.length} jadwal ujian aktif tersedia saat ini
            </p>
          </div>
          <button
            type="button"
            disabled={syncingJadwal}
            onClick={() => void handleSyncJadwal()}
            className="px-3.5 py-2 text-xs font-bold text-teal-800 bg-white hover:bg-teal-50 rounded-lg shadow-sm inline-flex items-center gap-1.5 cursor-pointer disabled:opacity-60 whitespace-nowrap shrink-0 transition-all hover:-translate-y-0.5"
          >
            <RefreshCw className={`w-3.5 h-3.5 ${syncingJadwal ? 'animate-spin' : ''}`} />
            <span>Sinkronkan Jadwal</span>
          </button>
        </div>
      </section>

      <section className="space-y-3">
        {myJadwal.length === 0 ? (
          <div className="bg-white border border-dashed border-slate-200 rounded-xl p-4 text-center space-y-2 cbt-fade-up">
            <div className="w-10 h-10 rounded-xl bg-gradient-to-br from-teal-500 to-indigo-500 text-white flex items-center justify-center mx-auto shadow-sm">
              <Calendar className="w-5 h-5" />
            </div>
            <div className="font-display text-sm font-bold text-slate-900">
              Belum Ada Jadwal Ujian Berlangsung
            </div>
            <p className="text-xs text-slate-500">
              Belum ada Jadwal Ujian CBT Berlangsung untuk kelas {siswa?.nama_kelas || 'Anda'} saat ini.
            </p>
          </div>
        ) : (
          <div className="grid grid-cols-1 md:grid-cols-2 gap-3">
            {myJadwal.map((j, idx) => {
              const bank = db.cbt_bank_soal.find((b) => b.id_bank === j.id_bank)!;
              const mapel = db.master_mapel.find((m) => m.id_mapel === bank.bank_mapel_id);
              const jenis = db.cbt_jenis.find((jn) => jn.id_jenis === j.id_jenis);
              const dur = db.cbt_durasi_siswa.find((d) => d.id_siswa === siswa?.id_siswa && d.id_jadwal === j.id_jadwal);
              const done = dur?.status === 2 && j.ulang === 0;
              const phase = getJadwalPhase(j, todayIso);
              const totalQ = getStudentExamQuestionCount(db, j, bank, siswa?.id_siswa, dur);
              const stripGrad = cardGradients[idx % cardGradients.length];
              const staggerClass =
                idx === 0
                  ? 'cbt-stagger-1'
                  : idx === 1
                    ? 'cbt-stagger-2'
                    : idx === 2
                      ? 'cbt-stagger-3'
                      : 'cbt-stagger-4';

              return (
                <article
                  key={j.id_jadwal}
                  className={`group bg-white border border-slate-200/90 hover:border-teal-300 rounded-xl overflow-hidden shadow-sm hover:shadow-md transition-all duration-200 hover:-translate-y-0.5 flex flex-col justify-between cbt-fade-up ${staggerClass}`}
                >
                  <div>
                    <div className={`h-1 w-full bg-gradient-to-r ${stripGrad}`} />
                    <div className="p-3 sm:p-3.5 space-y-2.5">
                      <div className="flex items-start justify-between gap-3">
                        <div className="flex items-start gap-3 min-w-0">
                          <span
                            className={`w-11 h-11 rounded-xl bg-gradient-to-br ${stripGrad} text-white flex items-center justify-center shrink-0 shadow-sm transition-transform duration-200 group-hover:scale-105`}
                          >
                            <BookOpen className="w-5 h-5" />
                          </span>
                          <div className="min-w-0">
                            <div className="flex flex-wrap items-center gap-x-2 gap-y-0.5 text-[11px] text-slate-500 tabular-nums">
                              <span className="font-bold text-teal-700">{jenis?.nama_jenis || 'Ujian'}</span>
                              <span>·</span>
                              <span
                                className={`inline-flex items-center gap-1 font-semibold ${
                                  phase === 'berlangsung'
                                    ? 'text-emerald-700'
                                    : phase === 'akan_datang'
                                      ? 'text-sky-700'
                                      : 'text-amber-700'
                                }`}
                              >
                                <CalendarCheck className="w-3 h-3" />
                                {phase === 'berlangsung'
                                  ? 'Berlangsung Saat Ini'
                                  : phase === 'akan_datang'
                                    ? 'Akan Datang'
                                    : 'Sudah Berakhir'}
                              </span>
                            </div>
                            <h3 className="font-display text-base font-bold text-slate-900 mt-0.5 truncate">
                              {mapel?.nama_mapel || bank.bank_nama}
                            </h3>
                            <p className="text-xs text-slate-600 truncate">{bank.bank_nama}</p>
                          </div>
                        </div>

                        <div className="text-right shrink-0 tabular-nums">
                          <div className="font-mono text-sm font-bold text-teal-700">
                            {j.durasi_ujian} mnt
                          </div>
                          <div className="text-[11px] text-slate-500">{totalQ} Soal</div>
                        </div>
                      </div>

                      <div className="px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-200/80 flex flex-wrap items-center justify-between gap-2 text-xs text-slate-600 tabular-nums">
                        <span className="inline-flex items-center gap-1.5 font-medium">
                          <Clock className="w-3.5 h-3.5 text-teal-600" />
                          {formatShortDateId(j.tgl_mulai)} s/d {formatShortDateId(j.tgl_selesai)}
                        </span>
                        <span className="inline-flex items-center gap-1 font-semibold text-slate-700">
                          <KeyRound className="w-3.5 h-3.5 text-amber-600" />
                          {j.token === 1 ? 'Memerlukan Token' : 'Tanpa Token'}
                        </span>
                      </div>
                    </div>
                  </div>

                  <div className="px-3.5 sm:px-4 pb-3.5">
                    {done ? (
                      <div className="px-3 py-2 bg-slate-100 border border-slate-200 text-slate-700 text-xs font-semibold rounded-xl text-center space-y-0.5">
                        <div>Ujian Sudah Diselesaikan ({dur?.lama_ujian})</div>
                        {dur?.auto_finish_reason && (
                          <div className="text-[11px] text-rose-700">{dur.auto_finish_reason}</div>
                        )}
                      </div>
                    ) : (
                      <button
                        type="button"
                        onClick={() => {
                          setConfirmError('');
                          setTokenInput('');
                          setConfirmJadwal(j);
                        }}
                        className={`w-full py-2 bg-gradient-to-r ${stripGrad} hover:opacity-95 text-white text-xs font-bold rounded-xl shadow-sm flex items-center justify-center gap-1.5 transition-all cursor-pointer`}
                      >
                        <Play className="w-3.5 h-3.5" />
                        <span>{dur?.status === 1 ? 'Lanjutkan Ujian' : 'Kerjakan Ujian'}</span>
                      </button>
                    )}
                  </div>
                </article>
              );
            })}
          </div>
        )}
      </section>

      {confirmJadwal && (() => {
        const bank = db.cbt_bank_soal.find((b) => b.id_bank === confirmJadwal.id_bank)!;
        const mapel = db.master_mapel.find((m) => m.id_mapel === bank.bank_mapel_id);
        const dur = db.cbt_durasi_siswa.find((d) => d.id_siswa === siswa?.id_siswa && d.id_jadwal === confirmJadwal.id_jadwal);
        const totalQ = getStudentExamQuestionCount(db, confirmJadwal, bank, siswa?.id_siswa, dur);
        return (
          <div className="fixed inset-0 bg-slate-900/50 z-50 flex items-center justify-center p-4">
            <div className="bg-white rounded-xl border border-slate-200 max-w-md w-full px-4 py-3.5 space-y-3">
              <h3 className="font-display text-lg font-bold text-slate-900 text-center">Konfirmasi Tes</h3>
              <dl className="divide-y divide-slate-100 text-xs">
                <div className="py-2 flex justify-between"><dt className="text-slate-500">Peserta</dt><dd className="font-semibold">{siswa?.nama}</dd></div>
                <div className="py-2 flex justify-between"><dt className="text-slate-500">Mata Pelajaran</dt><dd className="font-semibold">{mapel?.nama_mapel}</dd></div>
                <div className="py-2 flex justify-between"><dt className="text-slate-500">Durasi Ujian</dt><dd className="font-mono tabular-nums">{confirmJadwal.durasi_ujian} Menit</dd></div>
                <div className="py-2 flex justify-between"><dt className="text-slate-500">Jumlah Soal</dt><dd className="font-mono tabular-nums">{totalQ} Butir</dd></div>
              </dl>

              {confirmJadwal.token === 1 && (
                <div>
                  <label className="flex items-center gap-1.5 text-xs font-medium text-slate-700 mb-1">
                    <KeyRound className="w-3.5 h-3.5 text-teal-700" /> Token Ujian
                  </label>
                  <input
                    type="text"
                    value={tokenInput}
                    onChange={(e) => setTokenInput(e.target.value.toUpperCase())}
                    placeholder="Masukkan 6 karakter token"
                    className="w-full px-3 py-2 font-mono text-sm uppercase text-center tracking-widest border border-slate-300 rounded-lg"
                  />
                </div>
              )}

              <div className="px-3 py-2.5 bg-amber-50 border border-amber-200 text-amber-900 text-[11px] rounded-lg leading-relaxed">
                <strong>Perhatian:</strong> Setelah ujian dimulai, ujian otomatis dianggap <strong>selesai</strong> jika pindah browser/tab baru atau membuka layar HP terbagi 2 (split-screen). Layar HP sleep/nonaktif tidak akan menutup soal selama waktu ujian masih tersedia.
              </div>

              {confirmError && (
                <div className="px-3 py-2 bg-red-50 border border-red-200 text-red-700 text-xs rounded-lg">
                  {confirmError}
                </div>
              )}

              <div className="flex gap-2 pt-2">
                <button type="button" onClick={() => setConfirmJadwal(null)} className="flex-1 py-2 text-xs border border-slate-200 rounded-lg cursor-pointer">Batal</button>
                <button type="button" onClick={handleStartExam} className="flex-1 py-2 text-xs font-semibold bg-teal-700 text-white rounded-lg cursor-pointer">Mulai Ujian</button>
              </div>
            </div>
          </div>
        );
      })()}
    </div>
  );
};
