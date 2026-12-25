import {
  ArrowRight,
  BookOpen,
  CheckCircle2,
  CloudRain,
  Coffee,
  EyeOff,
  HeartHandshake,
  HelpCircle,
  Home,
  Lock,
  MessageSquareHeart,
  Search,
  Send,
  ShieldCheck,
  Sparkles,
  Sun,
  Trash2,
  UserCheck,
  Users,
  Wand2,
} from 'lucide-react';
import { useMemo, useState } from 'react';
import type { ComponentType } from 'react';
import { api } from '../api.ts';
import { ConfirmDeleteModal } from './ConfirmDeleteModal.tsx';
import type {
  ClassRoom,
  CurhatCategory,
  CurhatEntry,
  CurhatMood,
  CurhatStatus,
  Student,
  UserRole,
} from '../types.ts';

export type CurhatSection = 'tulis' | 'daftar';

interface CurhatViewProps {
  section: CurhatSection;
  classes: ClassRoom[];
  students: Student[];
  curhatList: CurhatEntry[];
  role: UserRole;
  isAdmin?: boolean;
  defaultClassId?: string;
  defaultStudentName?: string;
  lockSelection?: boolean;
  onNavigateSection?: (section: CurhatSection) => void;
  onRefresh: () => Promise<void>;
}

const BANNER_SRC = '/src/assets/images/ruang_curhat_banner_1797869705973.jpg';

const CATEGORIES: CurhatCategory[] = ['Akademik', 'Pertemanan', 'Keluarga', 'Motivasi', 'Lainnya'];
const MOODS: CurhatMood[] = ['Berharap', 'Bingung', 'Lelah', 'Cemas', 'Sedih'];

interface CategoryTheme {
  label: CurhatCategory;
  subtitle: string;
  icon: ComponentType<{ className?: string }>;
  idleBg: string;
  idleBorder: string;
  idleText: string;
  idleIconBg: string;
  activeBg: string;
  previewBar: string;
  previewTint: string;
  previewAccent: string;
  focusRing: string;
}

const CATEGORY_THEMES: Record<CurhatCategory, CategoryTheme> = {
  Akademik: {
    label: 'Akademik',
    subtitle: 'Belajar, nilai & tugas',
    icon: BookOpen,
    idleBg: 'bg-sky-50/70 hover:bg-sky-50',
    idleBorder: 'border-sky-200/80 hover:border-sky-300',
    idleText: 'text-sky-900',
    idleIconBg: 'bg-sky-100 text-sky-700',
    activeBg: 'bg-gradient-to-br from-sky-500 to-blue-600 text-white border-transparent shadow-md shadow-sky-500/20',
    previewBar: 'from-sky-500 via-blue-500 to-indigo-500',
    previewTint: 'from-sky-50/90 via-white to-blue-50/60',
    previewAccent: 'text-sky-700',
    focusRing: 'focus:ring-sky-500',
  },
  Pertemanan: {
    label: 'Pertemanan',
    subtitle: 'Teman, kelompok & sosial',
    icon: Users,
    idleBg: 'bg-emerald-50/70 hover:bg-emerald-50',
    idleBorder: 'border-emerald-200/80 hover:border-emerald-300',
    idleText: 'text-emerald-900',
    idleIconBg: 'bg-emerald-100 text-emerald-700',
    activeBg: 'bg-gradient-to-br from-emerald-500 to-teal-600 text-white border-transparent shadow-md shadow-emerald-500/20',
    previewBar: 'from-emerald-500 via-teal-500 to-cyan-500',
    previewTint: 'from-emerald-50/90 via-white to-teal-50/60',
    previewAccent: 'text-emerald-700',
    focusRing: 'focus:ring-emerald-500',
  },
  Keluarga: {
    label: 'Keluarga',
    subtitle: 'Suasana di rumah',
    icon: Home,
    idleBg: 'bg-amber-50/70 hover:bg-amber-50',
    idleBorder: 'border-amber-200/80 hover:border-amber-300',
    idleText: 'text-amber-900',
    idleIconBg: 'bg-amber-100 text-amber-700',
    activeBg: 'bg-gradient-to-br from-amber-500 to-orange-500 text-white border-transparent shadow-md shadow-amber-500/20',
    previewBar: 'from-amber-400 via-orange-500 to-rose-400',
    previewTint: 'from-amber-50/90 via-white to-orange-50/60',
    previewAccent: 'text-amber-700',
    focusRing: 'focus:ring-amber-500',
  },
  Motivasi: {
    label: 'Motivasi',
    subtitle: 'Semangat & masa depan',
    icon: Wand2,
    idleBg: 'bg-indigo-50/70 hover:bg-indigo-50',
    idleBorder: 'border-indigo-200/80 hover:border-indigo-300',
    idleText: 'text-indigo-900',
    idleIconBg: 'bg-indigo-100 text-indigo-700',
    activeBg: 'bg-gradient-to-br from-indigo-500 to-violet-600 text-white border-transparent shadow-md shadow-indigo-500/20',
    previewBar: 'from-indigo-500 via-violet-500 to-fuchsia-500',
    previewTint: 'from-indigo-50/90 via-white to-violet-50/60',
    previewAccent: 'text-indigo-700',
    focusRing: 'focus:ring-indigo-500',
  },
  Lainnya: {
    label: 'Lainnya',
    subtitle: 'Hal lain yang ingin dibagi',
    icon: MessageSquareHeart,
    idleBg: 'bg-rose-50/70 hover:bg-rose-50',
    idleBorder: 'border-rose-200/80 hover:border-rose-300',
    idleText: 'text-rose-900',
    idleIconBg: 'bg-rose-100 text-rose-700',
    activeBg: 'bg-gradient-to-br from-rose-500 to-pink-600 text-white border-transparent shadow-md shadow-rose-500/20',
    previewBar: 'from-rose-500 via-pink-500 to-orange-400',
    previewTint: 'from-rose-50/90 via-white to-pink-50/60',
    previewAccent: 'text-rose-700',
    focusRing: 'focus:ring-rose-500',
  },
};

interface MoodTheme {
  label: CurhatMood;
  message: string;
  icon: ComponentType<{ className?: string }>;
  idleBg: string;
  idleBorder: string;
  idleText: string;
  activeBg: string;
  softNoteBg: string;
  softNoteText: string;
}

const MOOD_THEMES: Record<CurhatMood, MoodTheme> = {
  Berharap: {
    label: 'Berharap',
    message: 'Senang sekali mendengar kamu punya harapan. Ceritakan apa yang ingin kamu capai.',
    icon: Sun,
    idleBg: 'bg-emerald-50/70 hover:bg-emerald-50',
    idleBorder: 'border-emerald-200/80',
    idleText: 'text-emerald-900',
    activeBg: 'bg-gradient-to-r from-emerald-500 to-teal-500 text-white border-transparent shadow-sm',
    softNoteBg: 'bg-emerald-50/90 border-emerald-200/70',
    softNoteText: 'text-emerald-800',
  },
  Bingung: {
    label: 'Bingung',
    message: 'Wajar kok merasa bingung. Menuliskannya perlahan sering membantu pikiran lebih jernih.',
    icon: HelpCircle,
    idleBg: 'bg-indigo-50/70 hover:bg-indigo-50',
    idleBorder: 'border-indigo-200/80',
    idleText: 'text-indigo-900',
    activeBg: 'bg-gradient-to-r from-indigo-500 to-blue-600 text-white border-transparent shadow-sm',
    softNoteBg: 'bg-indigo-50/90 border-indigo-200/70',
    softNoteText: 'text-indigo-800',
  },
  Lelah: {
    label: 'Lelah',
    message: 'Terima kasih sudah bertahan sejauh ini. Istirahat sebentar dan ceritakan bebanmu di sini.',
    icon: Coffee,
    idleBg: 'bg-amber-50/70 hover:bg-amber-50',
    idleBorder: 'border-amber-200/80',
    idleText: 'text-amber-900',
    activeBg: 'bg-gradient-to-r from-amber-500 to-orange-500 text-white border-transparent shadow-sm',
    softNoteBg: 'bg-amber-50/90 border-amber-200/70',
    softNoteText: 'text-amber-800',
  },
  Cemas: {
    label: 'Cemas',
    message: 'Tarik napas pelan. Kamu tidak sendirian menghadapi rasa khawatir yang sedang dirasakan.',
    icon: CloudRain,
    idleBg: 'bg-orange-50/70 hover:bg-orange-50',
    idleBorder: 'border-orange-200/80',
    idleText: 'text-orange-900',
    activeBg: 'bg-gradient-to-r from-orange-500 to-rose-500 text-white border-transparent shadow-sm',
    softNoteBg: 'bg-orange-50/90 border-orange-200/70',
    softNoteText: 'text-orange-800',
  },
  Sedih: {
    label: 'Sedih',
    message: 'Tidak apa-apa merasa sedih. Ruang ini aman dan setiap ceritamu akan disimak dengan hangat.',
    icon: HeartHandshake,
    idleBg: 'bg-rose-50/70 hover:bg-rose-50',
    idleBorder: 'border-rose-200/80',
    idleText: 'text-rose-900',
    activeBg: 'bg-gradient-to-r from-rose-500 to-pink-600 text-white border-transparent shadow-sm',
    softNoteBg: 'bg-rose-50/90 border-rose-200/70',
    softNoteText: 'text-rose-800',
  },
};

const PROMPT_STARTERS: string[] = [
  'Akhir-akhir ini aku merasa...',
  'Aku kesulitan saat belajar pelajaran...',
  'Aku ingin bercerita tentang kejadian di kelas...',
  'Aku butuh saran supaya bisa...',
];

export function CurhatView({
  section,
  classes,
  students,
  curhatList,
  role,
  isAdmin = false,
  defaultClassId,
  defaultStudentName,
  lockSelection = false,
  onNavigateSection,
  onRefresh,
}: CurhatViewProps) {
  const defaultClassObjPre = defaultClassId
    ? classes.find((c) => c.id === defaultClassId)
    : undefined;
  const lockClassSelection = Boolean(lockSelection && defaultClassObjPre);
  const lockStudentIdentity = Boolean(
    lockSelection && defaultStudentName && defaultStudentName.trim() !== ''
  );

  const [statusFilter, setStatusFilter] = useState<'ALL' | CurhatStatus>('ALL');
  const [classFilter, setClassFilter] = useState<string>(
    lockClassSelection && defaultClassObjPre ? defaultClassObjPre.id : 'ALL'
  );
  const [searchQuery, setSearchQuery] = useState<string>('');
  const [bannerFailed, setBannerFailed] = useState(false);

  const gradeLevelOptions = useMemo(() => {
    const levels = Array.from(
      new Set(classes.map((c) => c.gradeLevel?.trim() || 'Lainnya'))
    );
    const rank = (lvl: string) => {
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

  const defaultClassObj = useMemo(
    () => (defaultClassId ? classes.find((c) => c.id === defaultClassId) : undefined),
    [classes, defaultClassId]
  );

  // Form Kirim Curhat (Siswa)
  const [isAnonymous, setIsAnonymous] = useState(true);
  const [selectedGradeLevel, setSelectedGradeLevel] = useState<string>(
    () => defaultClassObj?.gradeLevel?.trim() || ''
  );
  const [classId, setClassId] = useState(defaultClassObj?.id || '');
  const [studentName, setStudentName] = useState(defaultStudentName || '');
  const [category, setCategory] = useState<CurhatCategory>('Akademik');
  const [mood, setMood] = useState<CurhatMood>('Berharap');
  const [message, setMessage] = useState('');
  const [submitting, setSubmitting] = useState(false);
  const [submitSuccess, setSubmitSuccess] = useState('');

  // Teacher reply accordion state
  const [activeReplyId, setActiveReplyId] = useState<string | null>(null);
  const [replyDrafts, setReplyDrafts] = useState<Record<string, string>>({});
  const [savingReplyId, setSavingReplyId] = useState<string | null>(null);

  const effectiveGradeLevel = lockClassSelection && defaultClassObj
    ? defaultClassObj.gradeLevel?.trim() || 'Lainnya'
    : selectedGradeLevel === '' || gradeLevelOptions.includes(selectedGradeLevel)
    ? selectedGradeLevel
    : '';

  const classesByGrade = useMemo(() => {
    if (!effectiveGradeLevel) return [];
    return classes.filter(
      (c) => (c.gradeLevel?.trim() || 'Lainnya') === effectiveGradeLevel
    );
  }, [classes, effectiveGradeLevel]);

  const effectiveClassId = lockClassSelection && defaultClassObj
    ? defaultClassObj.id
    : classesByGrade.some((c) => c.id === classId)
    ? classId
    : '';

  const effectiveStudentName = lockStudentIdentity
    ? (defaultStudentName || '').trim()
    : studentName;

  const effectiveListClassFilter = lockClassSelection && defaultClassObj
    ? defaultClassObj.id
    : classFilter;

  const selectedClassName = useMemo(
    () => classes.find((c) => c.id === effectiveClassId)?.name || 'Belum dipilih',
    [classes, effectiveClassId]
  );

  const studentsInClass = useMemo(
    () =>
      effectiveClassId
        ? students.filter((s) => s.classId === effectiveClassId && s.status === 'Aktif')
        : [],
    [students, effectiveClassId]
  );

  const waitingCount = curhatList.filter((c) => c.status === 'Menunggu').length;
  const repliedCount = curhatList.filter((c) => c.status === 'Ditanggapi').length;
  const doneCount = curhatList.filter((c) => c.status === 'Selesai').length;

  const filteredCurhat = useMemo(() => {
    const q = searchQuery.trim().toLowerCase();
    return curhatList.filter((c) => {
      const matchStatus = statusFilter === 'ALL' || c.status === statusFilter;
      const matchClass =
        effectiveListClassFilter === 'ALL' || c.classId === effectiveListClassFilter;
      const matchSearch =
        !q ||
        c.message.toLowerCase().includes(q) ||
        c.studentName.toLowerCase().includes(q) ||
        c.category.toLowerCase().includes(q);
      return matchStatus && matchClass && matchSearch;
    });
  }, [curhatList, statusFilter, effectiveListClassFilter, searchQuery]);

  async function handleSubmitCurhat(e: React.FormEvent) {
    e.preventDefault();
    if (!effectiveClassId || !message.trim()) return;
    setSubmitting(true);
    setSubmitSuccess('');
    try {
      await api.createCurhat({
        studentName: isAnonymous ? 'Siswa Anonim' : effectiveStudentName || 'Siswa',
        isAnonymous,
        classId: effectiveClassId,
        category,
        mood,
        message,
      });
      setMessage('');
      setSubmitSuccess(
        'Ceritamu berhasil dikirim ke ruang aman wali kelas & konselor. Terima kasih sudah berani bercerita.'
      );
      await onRefresh();
    } finally {
      setSubmitting(false);
    }
  }

  function applyStarter(starter: string) {
    setMessage((prev) => {
      if (!prev.trim()) return `${starter} `;
      return `${prev.trimEnd()}\n${starter} `;
    });
  }

  async function handleSendReply(entry: CurhatEntry, nextStatus: CurhatStatus) {
    const replyText = replyDrafts[entry.id] ?? entry.teacherReply;
    setSavingReplyId(entry.id);
    try {
      await api.replyCurhat(entry.id, {
        teacherReply: replyText,
        status: nextStatus,
      });
      setActiveReplyId(null);
      await onRefresh();
    } finally {
      setSavingReplyId(null);
    }
  }

  const [deleteTarget, setDeleteTarget] = useState<CurhatEntry | null>(null);
  const [deleting, setDeleting] = useState(false);
  const [deleteAllOpen, setDeleteAllOpen] = useState(false);
  const [deletingAll, setDeletingAll] = useState(false);

  function handleDelete(entry: CurhatEntry) {
    setDeleteTarget(entry);
  }

  async function confirmDeleteCurhat() {
    if (!deleteTarget) return;
    setDeleting(true);
    try {
      await api.deleteCurhat(deleteTarget.id);
      if (activeReplyId === deleteTarget.id) setActiveReplyId(null);
      setDeleteTarget(null);
      await onRefresh();
    } finally {
      setDeleting(false);
    }
  }

  async function confirmDeleteAllCurhat() {
    if (!isAdmin || curhatList.length === 0) return;
    setDeletingAll(true);
    try {
      await api.deleteAllCurhat();
      setActiveReplyId(null);
      setDeleteAllOpen(false);
      await onRefresh();
    } finally {
      setDeletingAll(false);
    }
  }

  const activeCategoryTheme = CATEGORY_THEMES[category];
  const activeMoodTheme = MOOD_THEMES[mood];
  const ActiveCategoryIcon = activeCategoryTheme.icon;
  const ActiveMoodIcon = activeMoodTheme.icon;
  const canSubmit = Boolean(effectiveGradeLevel && effectiveClassId && message.trim() && !submitting);

  return (
    <div className="space-y-4">
      {/* SECTION 1: TULIS CURHAT BARU */}
      {section === 'tulis' && (
        <>
          {/* Vibrant Split Hero Banner */}
          <div className="rounded-2xl border border-slate-200/80 bg-white overflow-hidden shadow-sm cbt-fade-up">
            <div className="h-1 w-full bg-gradient-to-r from-rose-500 via-amber-400 via-emerald-400 via-sky-500 to-indigo-500 cbt-animated-gradient" />
            <div className="grid grid-cols-1 lg:grid-cols-12 items-stretch">
              <div className="lg:col-span-7 p-4 sm:p-5 bg-gradient-to-br from-rose-50/90 via-amber-50/50 to-sky-50/70 flex flex-col justify-between gap-3">
                <div className="space-y-1.5">
                  <div className="text-[11px] font-semibold text-rose-700">
                    Ruang Aman Siswa · Wali Kelas &amp; Konselor BK
                  </div>
                  <h2
                    className="text-xl sm:text-2xl font-extrabold tracking-tight text-slate-900 leading-tight"
                    style={{ textWrap: 'balance' }}
                  >
                    Ruang Curhat — Tulis Curhat Baru
                  </h2>
                  <p className="text-xs sm:text-sm text-slate-600 leading-relaxed max-w-xl">
                    Punya cerita soal pelajaran, pertemanan, keluarga, atau sekadar ingin meluapkan
                    perasaan? Sampaikan secara terbuka maupun anonim — setiap pesan disimak dengan
                    hangat dan dijaga kerahasiaannya.
                  </p>
                </div>

                <div className="flex flex-wrap items-center justify-between gap-2.5 pt-2.5 border-t border-rose-200/60">
                  <div className="flex flex-wrap items-center gap-x-2.5 gap-y-1 text-xs font-medium text-slate-600">
                    <span className="inline-flex items-center gap-1">
                      <ShieldCheck className="w-3.5 h-3.5 text-emerald-600 shrink-0" />
                      Anonim Terjamin
                    </span>
                    <span aria-hidden="true" className="text-slate-300">
                      ·
                    </span>
                    <span className="inline-flex items-center gap-1">
                      <HeartHandshake className="w-3.5 h-3.5 text-rose-600 shrink-0" />
                      Respon Suportif
                    </span>
                    <span aria-hidden="true" className="text-slate-300">
                      ·
                    </span>
                    <span className="inline-flex items-center gap-1">
                      <Lock className="w-3.5 h-3.5 text-indigo-600 shrink-0" />
                      Privasi Terjaga
                    </span>
                  </div>

                  {onNavigateSection && (
                    <button
                      type="button"
                      onClick={() => onNavigateSection('daftar')}
                      className="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-rose-800 bg-white hover:bg-rose-50 border border-rose-200/90 rounded-lg shadow-xs transition-colors whitespace-nowrap shrink-0 cursor-pointer"
                    >
                      Buka Daftar Ruang Curhat
                      <ArrowRight className="w-3.5 h-3.5" />
                    </button>
                  )}
                </div>
              </div>

              <div className="lg:col-span-5 relative min-h-[150px] lg:min-h-[168px] bg-gradient-to-br from-rose-200 via-amber-100 to-sky-200 overflow-hidden">
                {!bannerFailed ? (
                  <img
                    src={BANNER_SRC}
                    alt="Ilustrasi sudut ruang curhat siswa yang hangat dan penuh warna"
                    referrerPolicy="no-referrer"
                    onError={() => setBannerFailed(true)}
                    className="w-full h-full object-cover object-center"
                  />
                ) : (
                  <div className="w-full h-full flex flex-col items-center justify-center p-4 text-center bg-gradient-to-br from-rose-200/90 via-amber-100 to-teal-100">
                    <div className="w-11 h-11 rounded-xl bg-white/80 text-rose-600 flex items-center justify-center shadow-sm mb-2">
                      <MessageSquareHeart className="w-5 h-5" />
                    </div>
                    <p className="text-xs font-semibold text-slate-800">Ruang Aman Bercerita</p>
                  </div>
                )}
                <div className="absolute inset-0 bg-gradient-to-t from-slate-900/70 via-slate-900/15 to-transparent" />
                <div className="absolute bottom-3 left-4 right-4 text-white">
                  <p className="text-xs sm:text-sm font-semibold leading-snug">
                    Ceritamu berarti dan selalu didengar tanpa dihakimi.
                  </p>
                </div>
              </div>
            </div>
          </div>

          {/* Success Alert */}
          {submitSuccess && (
            <div className="rounded-xl border border-emerald-200 bg-gradient-to-r from-emerald-50 via-teal-50/70 to-amber-50/60 p-3.5 flex flex-wrap items-center justify-between gap-3 shadow-xs cbt-fade-up">
              <div className="flex items-start gap-2.5">
                <div className="p-2 rounded-lg bg-emerald-600 text-white shrink-0 shadow-xs">
                  <CheckCircle2 className="w-4 h-4" />
                </div>
                <div>
                  <h3 className="text-xs sm:text-sm font-bold text-emerald-900">
                    Pesan Curhat Berhasil Terkirim
                  </h3>
                  <p className="text-xs text-emerald-800 mt-0.5 leading-relaxed">{submitSuccess}</p>
                </div>
              </div>
              {onNavigateSection && (
                <button
                  type="button"
                  onClick={() => onNavigateSection('daftar')}
                  className="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-white bg-emerald-600 hover:bg-emerald-700 rounded-lg transition-colors whitespace-nowrap shrink-0 cursor-pointer"
                >
                  Lihat Daftar Curhat
                  <ArrowRight className="w-3.5 h-3.5" />
                </button>
              )}
            </div>
          )}

          {/* Main 2-Column Interactive Studio */}
          <div className="grid grid-cols-1 lg:grid-cols-12 items-start gap-4">
            {/* Left Column: Colorful Interactive Form */}
            <form
              onSubmit={handleSubmitCurhat}
              className="lg:col-span-8 bg-white border border-slate-200/80 rounded-2xl overflow-hidden shadow-sm cbt-fade-up cbt-stagger-1"
            >
              <div className={`h-1 w-full bg-gradient-to-r ${activeCategoryTheme.previewBar} transition-all`} />

              <div className="p-4 sm:p-5 space-y-5">
                {/* Step 01: Kelas & Privasi Pengirim */}
                <section className="space-y-3">
                  <div className="flex flex-wrap items-baseline justify-between gap-2 pb-2 border-b border-slate-100">
                    <div>
                      <h3 className="text-sm font-bold text-slate-900">
                        01. Identitas &amp; Asal Kelas
                      </h3>
                      <p className="text-xs text-slate-500 mt-0.5">
                        Pilih kelas asalmu dan tentukan apakah ingin tampil anonim atau menyertakan nama.
                      </p>
                    </div>
                  </div>

                  <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                      <label
                        htmlFor="curhat-grade-level"
                        className="block text-xs font-semibold text-slate-700 mb-1"
                      >
                        <span className="inline-flex items-center gap-1.5">
                          <span>Kelas Tingkat</span>
                          {lockClassSelection && (
                            <span className="inline-flex items-center gap-1 text-[11px] font-semibold text-amber-800">
                              <Lock className="w-3 h-3" />
                              Terkunci
                            </span>
                          )}
                        </span>
                      </label>
                      <select
                        id="curhat-grade-level"
                        value={effectiveGradeLevel}
                        disabled={lockClassSelection}
                        onChange={(e) => {
                          setSelectedGradeLevel(e.target.value);
                          setClassId('');
                        }}
                        aria-label="Pilih Kelas Tingkat"
                        className="w-full px-3 py-2 text-sm border border-slate-300 rounded-xl bg-white disabled:bg-slate-100 disabled:text-slate-600 focus:outline-none focus:ring-2 focus:ring-indigo-500 transition-shadow"
                      >
                        {!lockClassSelection && <option value="">-- Pilih Kelas Tingkat --</option>}
                        {gradeLevelOptions.map((lvl) => (
                          <option key={lvl} value={lvl}>
                            {lvl}
                          </option>
                        ))}
                      </select>
                    </div>

                    <div>
                      <label
                        htmlFor="curhat-class-select"
                        className="block text-xs font-semibold text-slate-700 mb-1"
                      >
                        <span className="inline-flex items-center gap-1.5">
                          <span>Pilih Kelas</span>
                          {lockClassSelection && (
                            <span className="inline-flex items-center gap-1 text-[11px] font-semibold text-amber-800">
                              <Lock className="w-3 h-3" />
                              Terkunci
                            </span>
                          )}
                        </span>
                      </label>
                      <select
                        id="curhat-class-select"
                        value={effectiveClassId}
                        onChange={(e) => setClassId(e.target.value)}
                        disabled={lockClassSelection || !effectiveGradeLevel || classesByGrade.length === 0}
                        aria-label="Pilih Kelas"
                        className="w-full px-3 py-2 text-sm border border-slate-300 rounded-xl bg-white disabled:bg-slate-100 disabled:text-slate-600 focus:outline-none focus:ring-2 focus:ring-indigo-500 transition-shadow"
                      >
                        {!effectiveGradeLevel ? (
                          <option value="">-- Pilih Kelas Tingkat Dulu --</option>
                        ) : classesByGrade.length === 0 ? (
                          <option value="">Belum ada kelas</option>
                        ) : (
                          <>
                            {!lockClassSelection && <option value="">-- Pilih Kelas --</option>}
                            {classesByGrade.map((c) => (
                              <option key={c.id} value={c.id}>
                                {c.name}
                              </option>
                            ))}
                          </>
                        )}
                      </select>
                    </div>
                  </div>

                  {/* Interactive Privacy Selector Cards */}
                  <div className="space-y-1.5">
                    <span className="block text-xs font-semibold text-slate-700">
                      Privasi Pengirim
                    </span>
                    <div className="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                      <button
                        type="button"
                        onClick={() => setIsAnonymous(true)}
                        className={`text-left p-3 rounded-xl border transition-all duration-150 flex items-start gap-2.5 cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-rose-500 ${
                          isAnonymous
                            ? 'bg-gradient-to-br from-rose-500 to-pink-600 text-white border-transparent shadow-sm shadow-rose-500/20'
                            : 'bg-rose-50/50 border-rose-200/80 text-slate-800 hover:bg-rose-50'
                        }`}
                      >
                        <span
                          className={`p-1.5 rounded-lg shrink-0 ${
                            isAnonymous ? 'bg-white/20 text-white' : 'bg-rose-100 text-rose-700'
                          }`}
                        >
                          <EyeOff className="w-4 h-4" />
                        </span>
                        <span className="min-w-0">
                          <span className="block text-xs sm:text-sm font-bold leading-snug">
                            Kirim Anonim
                          </span>
                          <span
                            className={`block text-[11px] mt-0.5 leading-snug ${
                              isAnonymous ? 'text-rose-50' : 'text-slate-600'
                            }`}
                          >
                            Nama kamu disembunyikan sebagai Siswa Anonim.
                          </span>
                        </span>
                      </button>

                      <button
                        type="button"
                        onClick={() => setIsAnonymous(false)}
                        className={`text-left p-3 rounded-xl border transition-all duration-150 flex items-start gap-2.5 cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal-500 ${
                          !isAnonymous
                            ? 'bg-gradient-to-br from-teal-500 to-emerald-600 text-white border-transparent shadow-sm shadow-teal-500/20'
                            : 'bg-teal-50/50 border-teal-200/80 text-slate-800 hover:bg-teal-50'
                        }`}
                      >
                        <span
                          className={`p-1.5 rounded-lg shrink-0 ${
                            !isAnonymous ? 'bg-white/20 text-white' : 'bg-teal-100 text-teal-700'
                          }`}
                        >
                          <UserCheck className="w-4 h-4" />
                        </span>
                        <span className="min-w-0">
                          <span className="block text-xs sm:text-sm font-bold leading-snug">
                            Tampilkan Nama
                          </span>
                          <span
                            className={`block text-[11px] mt-0.5 leading-snug ${
                              !isAnonymous ? 'text-teal-50' : 'text-slate-600'
                            }`}
                          >
                            Wali kelas dapat menyapa secara personal.
                          </span>
                        </span>
                      </button>
                    </div>
                  </div>

                  {!isAnonymous && (
                    <div className="pt-0.5">
                      <label
                        htmlFor="curhat-student-name"
                        className="block text-xs font-semibold text-slate-700 mb-1"
                      >
                        <span className="inline-flex items-center gap-1.5">
                          <span>Nama Siswa</span>
                          {lockStudentIdentity && (
                            <span className="inline-flex items-center gap-1 text-[11px] font-semibold text-amber-800">
                              <Lock className="w-3 h-3" />
                              Terkunci
                            </span>
                          )}
                        </span>
                      </label>
                      <input
                        id="curhat-student-name"
                        type="text"
                        list={lockStudentIdentity ? undefined : 'curhat-student-options'}
                        required={!isAnonymous}
                        readOnly={lockStudentIdentity}
                        disabled={lockStudentIdentity}
                        placeholder="Ketik atau pilih nama kamu..."
                        value={effectiveStudentName}
                        onChange={(e) => {
                          if (!lockStudentIdentity) setStudentName(e.target.value);
                        }}
                        className="w-full sm:max-w-md px-3 py-2 text-sm border border-teal-300 rounded-xl bg-teal-50/30 disabled:bg-slate-100 disabled:border-slate-300 disabled:text-slate-600 focus:outline-none focus:ring-2 focus:ring-teal-500"
                      />
                      {!lockStudentIdentity && (
                        <datalist id="curhat-student-options">
                          {studentsInClass.map((s) => (
                            <option key={s.id} value={s.name} />
                          ))}
                        </datalist>
                      )}
                    </div>
                  )}
                </section>

                {/* Step 02: Topik Curhat (5 Colorful Cards) */}
                <section className="space-y-2.5">
                  <div className="pb-2 border-b border-slate-100">
                    <h3 className="text-sm font-bold text-slate-900">02. Pilih Topik Cerita</h3>
                    <p className="text-xs text-slate-500 mt-0.5">
                      Pilih topik yang paling sesuai dengan hal yang sedang kamu pikirkan.
                    </p>
                  </div>

                  <div className="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-2">
                    {CATEGORIES.map((cat) => {
                      const theme = CATEGORY_THEMES[cat];
                      const Icon = theme.icon;
                      const selected = category === cat;
                      return (
                        <button
                          key={cat}
                          type="button"
                          onClick={() => setCategory(cat)}
                          aria-pressed={selected}
                          className={`text-left p-2.5 rounded-xl border transition-all duration-150 flex flex-col gap-2 cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-offset-1 ${
                            selected
                              ? theme.activeBg
                              : `${theme.idleBg} ${theme.idleBorder} ${theme.idleText}`
                          }`}
                        >
                          <span
                            className={`w-7 h-7 rounded-lg flex items-center justify-center shrink-0 ${
                              selected ? 'bg-white/20 text-white' : theme.idleIconBg
                            }`}
                          >
                            <Icon className="w-3.5 h-3.5" />
                          </span>
                          <span className="min-w-0">
                            <span className="block text-xs font-bold leading-tight whitespace-nowrap truncate">
                              {theme.label}
                            </span>
                            <span
                              className={`block text-[10px] leading-snug mt-0.5 ${
                                selected ? 'text-white/85' : 'text-slate-600'
                              }`}
                            >
                              {theme.subtitle}
                            </span>
                          </span>
                        </button>
                      );
                    })}
                  </div>
                </section>

                {/* Step 03: Perasaan Hari Ini */}
                <section className="space-y-2.5">
                  <div className="pb-2 border-b border-slate-100">
                    <h3 className="text-sm font-bold text-slate-900">
                      03. Bagaimana Perasaanmu Hari Ini?
                    </h3>
                    <p className="text-xs text-slate-500 mt-0.5">
                      Tidak ada perasaan yang salah. Pilih yang paling menggambarkan hatimu sekarang.
                    </p>
                  </div>

                  <div className="flex flex-wrap gap-1.5">
                    {MOODS.map((m) => {
                      const theme = MOOD_THEMES[m];
                      const Icon = theme.icon;
                      const selected = mood === m;
                      return (
                        <button
                          key={m}
                          type="button"
                          onClick={() => setMood(m)}
                          aria-pressed={selected}
                          className={`inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border text-xs font-semibold transition-all duration-150 whitespace-nowrap shrink-0 cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-offset-1 ${
                            selected
                              ? theme.activeBg
                              : `${theme.idleBg} ${theme.idleBorder} ${theme.idleText}`
                          }`}
                        >
                          <Icon className="w-3.5 h-3.5 shrink-0" />
                          <span>{theme.label}</span>
                        </button>
                      );
                    })}
                  </div>

                  <div
                    className={`rounded-xl border px-3 py-2 text-xs leading-relaxed flex items-center gap-2 transition-colors ${activeMoodTheme.softNoteBg} ${activeMoodTheme.softNoteText}`}
                  >
                    <ActiveMoodIcon className="w-3.5 h-3.5 shrink-0" />
                    <span>{activeMoodTheme.message}</span>
                  </div>
                </section>

                {/* Step 04: Cerita atau Keluh Kesah */}
                <section className="space-y-2.5">
                  <div className="flex flex-wrap items-baseline justify-between gap-2 pb-2 border-b border-slate-100">
                    <div>
                      <h3 className="text-sm font-bold text-slate-900">
                        04. Cerita atau Keluh Kesah
                      </h3>
                      <p className="text-xs text-slate-500 mt-0.5">
                        Tulis sebebas dan senyaman mungkin. Gunakan kalimat pemantik jika perlu.
                      </p>
                    </div>
                    <span className="text-xs font-mono tabular-nums text-slate-500">
                      {message.length} karakter
                    </span>
                  </div>

                  <div className="flex flex-wrap gap-1.5">
                    {PROMPT_STARTERS.map((starter) => (
                      <button
                        key={starter}
                        type="button"
                        onClick={() => applyStarter(starter)}
                        className="px-2.5 py-1 text-[11px] font-medium text-slate-700 bg-slate-100 hover:bg-indigo-50 hover:text-indigo-800 rounded-md transition-colors whitespace-nowrap cursor-pointer"
                      >
                        + {starter}
                      </button>
                    ))}
                  </div>

                  <textarea
                    id="curhat-message"
                    rows={4}
                    required
                    value={message}
                    onChange={(e) => setMessage(e.target.value)}
                    placeholder="Ceritakan apa yang sedang kamu alami atau rasakan di kelas maupun di rumah..."
                    className={`w-full px-3 py-2.5 text-sm leading-relaxed border border-slate-300 rounded-xl bg-slate-50/40 focus:bg-white focus:outline-none focus:ring-2 ${activeCategoryTheme.focusRing} transition-colors`}
                  />

                  <div className="pt-1 flex flex-wrap items-center justify-between gap-3">
                    <p className="text-xs text-slate-500 flex items-center gap-1.5">
                      <Lock className="w-3.5 h-3.5 text-slate-400 shrink-0" />
                      Hanya dapat dibaca oleh wali kelas dan konselor BK.
                    </p>
                    <button
                      type="submit"
                      disabled={!canSubmit}
                      className={`inline-flex items-center justify-center gap-2 px-5 py-2 text-sm font-bold text-white bg-gradient-to-r ${activeCategoryTheme.previewBar} hover:opacity-95 disabled:opacity-45 rounded-xl shadow-sm transition-all whitespace-nowrap cursor-pointer`}
                    >
                      <Send className="w-4 h-4" />
                      {submitting ? 'Mengirim...' : 'Kirim ke Ruang Curhat'}
                    </button>
                  </div>
                </section>
              </div>
            </form>

            {/* Right Column: Live Preview & Tips */}
            <aside className="lg:col-span-4 space-y-3.5 lg:sticky lg:top-4 cbt-fade-up cbt-stagger-2">
              {/* Live Preview Card */}
              <div className="bg-white border border-slate-200/80 rounded-2xl overflow-hidden shadow-sm">
                <div className={`h-1 w-full bg-gradient-to-r ${activeCategoryTheme.previewBar}`} />
                <div
                  className={`p-4 space-y-2.5 bg-gradient-to-br ${activeCategoryTheme.previewTint}`}
                >
                  <div className="flex items-center justify-between gap-2">
                    <h3 className="text-xs sm:text-sm font-bold text-slate-900">
                      Pratinjau Kartu Curhat
                    </h3>
                    <span className={`text-[11px] font-semibold ${activeCategoryTheme.previewAccent}`}>
                      Langsung
                    </span>
                  </div>

                  <div className="bg-white/95 rounded-xl p-3 space-y-2 border border-slate-200/60">
                    <div className="flex items-start justify-between gap-2">
                      <div className="min-w-0">
                        <div className="text-[11px] text-slate-500">
                          <span className={`font-semibold ${activeCategoryTheme.previewAccent}`}>
                            {category}
                          </span>
                          {' · '}
                          <span>{mood}</span>
                          {' · '}
                          <span>{selectedClassName}</span>
                        </div>
                        <div className="text-sm font-bold text-slate-900 mt-0.5 truncate">
                          {isAnonymous ? 'Siswa Anonim' : effectiveStudentName || 'Nama Siswa'}
                        </div>
                      </div>
                      <span
                        className={`w-8 h-8 rounded-lg bg-gradient-to-br ${activeCategoryTheme.previewBar} text-white flex items-center justify-center shrink-0`}
                      >
                        <ActiveCategoryIcon className="w-3.5 h-3.5" />
                      </span>
                    </div>

                    <p className="text-xs text-slate-700 leading-relaxed whitespace-pre-line break-words min-h-[52px]">
                      {message.trim()
                        ? message
                        : 'Tulisan ceritamu akan tampil di sini sebelum kamu kirim. Kamu bebas memilih nama atau tetap anonim.'}
                    </p>

                    <div className="pt-2 border-t border-slate-100 text-[11px] font-medium text-amber-700">
                      Status setelah kirim: Menunggu Tanggapan
                    </div>
                  </div>
                </div>
              </div>

              {/* Tips Bercerita */}
              <div className="bg-gradient-to-br from-indigo-50/80 via-white to-violet-50/60 border border-indigo-200/70 rounded-2xl p-4 space-y-2.5 shadow-sm">
                <div className="flex items-center gap-2">
                  <span className="p-1.5 rounded-lg bg-indigo-600 text-white shrink-0">
                    <Sparkles className="w-3.5 h-3.5" />
                  </span>
                  <h3 className="text-xs sm:text-sm font-bold text-slate-900">
                    Tips Bercerita Nyaman
                  </h3>
                </div>
                <ol className="space-y-2 text-xs text-slate-700 leading-snug">
                  <li className="flex items-start gap-2">
                    <span className="font-mono font-bold text-indigo-700 tabular-nums shrink-0">
                      01.
                    </span>
                    <span>Ceritakan sesuai yang kamu rasakan, tidak harus rapi atau panjang.</span>
                  </li>
                  <li className="flex items-start gap-2">
                    <span className="font-mono font-bold text-rose-600 tabular-nums shrink-0">
                      02.
                    </span>
                    <span>
                      Pilih mode Anonim kapan pun kamu belum siap menyebutkan identitas diri.
                    </span>
                  </li>
                  <li className="flex items-start gap-2">
                    <span className="font-mono font-bold text-emerald-700 tabular-nums shrink-0">
                      03.
                    </span>
                    <span>
                      Setelah dikirim, pantau balasannya secara berkala di Daftar Ruang Curhat.
                    </span>
                  </li>
                </ol>
              </div>

              {/* Live Summary Strip */}
              <div className="grid grid-cols-3 gap-2">
                <div className="bg-amber-50/90 border border-amber-200/80 rounded-xl p-2.5 text-center">
                  <div className="text-base font-extrabold text-amber-900 font-mono tabular-nums">
                    {waitingCount}
                  </div>
                  <div className="text-[11px] font-semibold text-amber-800">Menunggu</div>
                </div>
                <div className="bg-sky-50/90 border border-sky-200/80 rounded-xl p-2.5 text-center">
                  <div className="text-base font-extrabold text-sky-900 font-mono tabular-nums">
                    {repliedCount}
                  </div>
                  <div className="text-[11px] font-semibold text-sky-800">Ditanggapi</div>
                </div>
                <div className="bg-emerald-50/90 border border-emerald-200/80 rounded-xl p-2.5 text-center">
                  <div className="text-base font-extrabold text-emerald-900 font-mono tabular-nums">
                    {doneCount}
                  </div>
                  <div className="text-[11px] font-semibold text-emerald-800">Selesai</div>
                </div>
              </div>
            </aside>
          </div>
        </>
      )}

      {/* SECTION 2: DAFTAR RUANG CURHAT */}
      {section === 'daftar' && (
        <div className="space-y-6">
          {/* Header Top */}
          <div className="bg-gradient-to-r from-rose-50/90 via-white to-pink-50/80 border border-rose-200/70 rounded-2xl p-5 sm:px-6 flex flex-col gap-4 shadow-xs">
            <div className="flex flex-wrap items-start justify-between gap-3 border-b border-rose-200/60 pb-4">
              <div>
                <h2 className="text-xl font-bold text-slate-900">
                  Ruang Curhat — Daftar Ruang Curhat
                </h2>
                <p className="text-sm text-slate-600 mt-1">
                  Daftar pesan curhat siswa beserta status pemantauan, pencarian kelas, dan tanggapan
                  dari wali kelas atau konselor BK.
                </p>
              </div>

              {onNavigateSection && (
                <button
                  type="button"
                  onClick={() => onNavigateSection('tulis')}
                  className="inline-flex items-center gap-1.5 px-4 py-2 text-xs font-semibold text-white bg-gradient-to-r from-rose-600 to-pink-600 hover:from-rose-700 hover:to-pink-700 rounded-xl shadow-xs transition-colors whitespace-nowrap shrink-0 cursor-pointer"
                >
                  + Tulis Curhat Baru
                </button>
              )}
            </div>

            <div className="inline-flex flex-wrap items-center gap-1 p-1 bg-rose-100/70 rounded-xl self-start">
              {(['ALL', 'Menunggu', 'Ditanggapi', 'Selesai'] as const).map((st) => (
                <button
                  key={st}
                  type="button"
                  onClick={() => setStatusFilter(st)}
                  className={`px-3 py-1.5 text-xs font-semibold rounded-lg transition-colors whitespace-nowrap shrink-0 cursor-pointer ${
                    statusFilter === st
                      ? 'bg-gradient-to-r from-rose-600 to-pink-600 text-white shadow-xs'
                      : 'text-rose-900 hover:bg-white/70'
                  }`}
                >
                  {st === 'ALL' ? `Semua (${curhatList.length})` : st}
                </button>
              ))}
            </div>
          </div>

          {/* 3-Column Summary Strip */}
          <div className="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div className="bg-gradient-to-br from-amber-50/90 via-white to-orange-50/50 border border-amber-200/80 rounded-2xl overflow-hidden shadow-xs">
              <div className="h-1.5 w-full bg-gradient-to-r from-amber-500 to-orange-500" />
              <div className="px-5 py-4">
                <div className="text-xs font-semibold text-amber-800">Menunggu Tanggapan</div>
                <div className="text-2xl font-bold text-slate-900 font-mono tabular-nums mt-1">
                  {waitingCount}
                </div>
              </div>
            </div>
            <div className="bg-gradient-to-br from-sky-50/90 via-white to-blue-50/50 border border-sky-200/80 rounded-2xl overflow-hidden shadow-xs">
              <div className="h-1.5 w-full bg-gradient-to-r from-sky-500 to-blue-500" />
              <div className="px-5 py-4">
                <div className="text-xs font-semibold text-sky-800">Sudah Ditanggapi</div>
                <div className="text-2xl font-bold text-slate-900 font-mono tabular-nums mt-1">
                  {repliedCount}
                </div>
              </div>
            </div>
            <div className="bg-gradient-to-br from-emerald-50/90 via-white to-teal-50/50 border border-emerald-200/80 rounded-2xl overflow-hidden shadow-xs">
              <div className="h-1.5 w-full bg-gradient-to-r from-emerald-500 to-teal-500" />
              <div className="px-5 py-4">
                <div className="text-xs font-semibold text-emerald-800">Selesai</div>
                <div className="text-2xl font-bold text-slate-900 font-mono tabular-nums mt-1">
                  {doneCount}
                </div>
              </div>
            </div>
          </div>

          <div className="space-y-4">
            {/* Filter & Pencarian Kotak Masuk */}
            <div className="bg-white border border-rose-100 rounded-2xl p-4 sm:px-5 flex flex-col gap-3 shadow-xs">
              <div className="flex flex-wrap items-center justify-between gap-3 border-b border-rose-100 pb-3">
                <div>
                  <h3 className="text-base font-semibold text-slate-900">Daftar Ruang Curhat</h3>
                  <p className="text-xs text-slate-500 mt-0.5">
                    Menampilkan {filteredCurhat.length} pesan curhat siswa
                  </p>
                </div>
                {isAdmin && curhatList.length > 0 && (
                  <button
                    type="button"
                    onClick={() => setDeleteAllOpen(true)}
                    className="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-rose-700 bg-rose-50 hover:bg-rose-100 border border-rose-200 rounded-xl shadow-xs transition-colors whitespace-nowrap shrink-0 cursor-pointer"
                  >
                    <Trash2 className="w-3.5 h-3.5" />
                    Hapus Semua ({curhatList.length})
                  </button>
                )}
              </div>

              <div className="flex flex-wrap items-center gap-3">
                <div className="inline-flex items-center gap-1.5">
                  <select
                    value={effectiveListClassFilter}
                    disabled={lockClassSelection}
                    onChange={(e) => setClassFilter(e.target.value)}
                    aria-label="Filter kelas curhat"
                    className="px-3 py-1.5 text-xs font-medium border border-slate-300 rounded-lg bg-white text-slate-700 disabled:bg-slate-100 disabled:text-slate-600 disabled:opacity-80 focus:outline-none focus:ring-2 focus:ring-rose-500"
                  >
                    {!lockClassSelection && <option value="ALL">Semua Kelas</option>}
                    {classes.map((c) => (
                      <option key={c.id} value={c.id}>
                        {c.name}
                      </option>
                    ))}
                  </select>
                  {lockClassSelection && (
                    <span className="inline-flex items-center gap-1 text-[11px] font-semibold text-amber-800 whitespace-nowrap">
                      <Lock className="w-3 h-3" />
                      Terkunci
                    </span>
                  )}
                </div>

                <div className="relative w-full sm:w-64">
                  <Search className="w-3.5 h-3.5 text-rose-500 absolute left-3 top-1/2 -translate-y-1/2" />
                  <input
                    type="text"
                    value={searchQuery}
                    onChange={(e) => setSearchQuery(e.target.value)}
                    placeholder="Cari topik atau isi curhat..."
                    className="w-full pl-8 pr-3 py-1.5 text-xs border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-rose-500"
                  />
                </div>
              </div>
            </div>

            {/* Curhat Cards */}
            {filteredCurhat.map((entry) => {
              const clsName = classes.find((c) => c.id === entry.classId)?.name || 'Kelas';
              const draftValue = replyDrafts[entry.id] ?? entry.teacherReply;
              const isReplying = activeReplyId === entry.id;
              const topBar =
                entry.status === 'Menunggu'
                  ? 'from-amber-400 to-orange-500'
                  : entry.status === 'Ditanggapi'
                  ? 'from-sky-500 to-blue-600'
                  : 'from-emerald-500 to-teal-500';

              return (
                <article
                  key={entry.id}
                  className="bg-white border border-slate-200/90 rounded-2xl overflow-hidden shadow-xs"
                >
                  <div className={`h-1 w-full bg-gradient-to-r ${topBar}`} />
                  <div className="p-6 space-y-4">
                    <div className="flex flex-wrap items-start justify-between gap-2">
                      <div>
                        <div className="text-xs text-slate-500">
                          <span className="font-semibold text-rose-700">{entry.category}</span> ·
                          Perasaan: {entry.mood} · {clsName} · {entry.createdAt}
                        </div>
                        <h4 className="text-base font-bold text-slate-900 mt-1">
                          {entry.isAnonymous ? 'Siswa Anonim' : entry.studentName}
                        </h4>
                      </div>

                      <div className="flex items-center gap-2 shrink-0">
                        <span
                          className={`text-xs font-semibold ${
                            entry.status === 'Menunggu'
                              ? 'text-amber-700'
                              : entry.status === 'Ditanggapi'
                              ? 'text-blue-700'
                              : 'text-emerald-700'
                          }`}
                        >
                          {entry.status === 'Menunggu'
                            ? 'Menunggu Tanggapan'
                            : entry.status === 'Ditanggapi'
                            ? 'Sudah Ditanggapi'
                            : 'Selesai'}
                        </span>
                        {isAdmin && (
                          <button
                            type="button"
                            onClick={() => handleDelete(entry)}
                            title="Hapus curhat"
                            className="p-1.5 text-rose-600 hover:bg-rose-50 rounded-md transition-colors cursor-pointer"
                          >
                            <Trash2 className="w-4 h-4" />
                          </button>
                        )}
                      </div>
                    </div>

                    <p className="text-sm text-slate-800 leading-relaxed whitespace-pre-line">
                      {entry.message}
                    </p>

                    {/* Existing Teacher Reply Display */}
                    {entry.teacherReply && !isReplying && (
                      <div className="bg-gradient-to-br from-indigo-50/70 to-sky-50/50 border border-indigo-100 rounded-xl p-4 space-y-1">
                        <div className="text-xs font-semibold text-indigo-800">
                          Tanggapan Wali Kelas / Konselor
                          {entry.repliedAt ? ` · ${entry.repliedAt}` : ''}
                        </div>
                        <p className="text-sm text-slate-700 leading-relaxed whitespace-pre-line">
                          {entry.teacherReply}
                        </p>
                      </div>
                    )}

                    {/* Teacher Action Bar & Expandable Reply Editor */}
                    {role === 'guru' && (
                      <div className="border-t border-slate-100 pt-3">
                        {!isReplying ? (
                          <div className="flex flex-wrap items-center justify-end gap-2">
                            <button
                              type="button"
                              onClick={() => setActiveReplyId(entry.id)}
                              className="px-3.5 py-1.5 text-xs font-semibold text-indigo-700 bg-indigo-50 hover:bg-indigo-100 rounded-lg transition-colors cursor-pointer"
                            >
                              {entry.teacherReply ? 'Ubah Tanggapan' : 'Tulis Tanggapan'}
                            </button>
                            {entry.status !== 'Selesai' && (
                              <button
                                type="button"
                                disabled={savingReplyId === entry.id}
                                onClick={() => handleSendReply(entry, 'Selesai')}
                                className="px-3.5 py-1.5 text-xs font-semibold text-emerald-800 bg-emerald-50 hover:bg-emerald-100 border border-emerald-200 rounded-lg transition-colors cursor-pointer"
                              >
                                Tandai Selesai
                              </button>
                            )}
                          </div>
                        ) : (
                          <div className="space-y-3 pt-1">
                            <label className="block text-xs font-semibold text-slate-700">
                              Tanggapan Guru / Konselor BK
                            </label>
                            <textarea
                              rows={3}
                              value={draftValue}
                              onChange={(e) =>
                                setReplyDrafts((prev) => ({
                                  ...prev,
                                  [entry.id]: e.target.value,
                                }))
                              }
                              placeholder="Tulis respons yang suportif, solutif, dan menjaga kerahasiaan siswa..."
                              className="w-full px-3 py-2 text-sm border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-600"
                            />
                            <div className="flex flex-wrap items-center justify-end gap-2">
                              <button
                                type="button"
                                onClick={() => setActiveReplyId(null)}
                                className="px-3.5 py-1.5 text-xs font-medium text-slate-700 bg-slate-100 hover:bg-slate-200 rounded-lg cursor-pointer"
                              >
                                Batal
                              </button>
                              <button
                                type="button"
                                disabled={savingReplyId === entry.id}
                                onClick={() => handleSendReply(entry, 'Ditanggapi')}
                                className="px-3.5 py-1.5 text-xs font-semibold text-white bg-gradient-to-r from-indigo-600 to-blue-600 hover:from-indigo-700 hover:to-blue-700 disabled:opacity-50 rounded-lg transition-colors cursor-pointer"
                              >
                                {savingReplyId === entry.id ? 'Menyimpan...' : 'Kirim Tanggapan'}
                              </button>
                              <button
                                type="button"
                                disabled={savingReplyId === entry.id}
                                onClick={() => handleSendReply(entry, 'Selesai')}
                                className="px-3.5 py-1.5 text-xs font-semibold text-emerald-800 bg-emerald-50 hover:bg-emerald-100 border border-emerald-200 rounded-lg transition-colors cursor-pointer"
                              >
                                Kirim &amp; Selesai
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

            {filteredCurhat.length === 0 && (
              <div className="bg-white border border-slate-200 rounded-2xl p-12 text-center text-sm text-slate-500">
                Belum ada pesan curhat yang sesuai dengan filter.
              </div>
            )}
          </div>
        </div>
      )}

      <ConfirmDeleteModal
        open={Boolean(deleteTarget)}
        title="Hapus Pesan Ruang Curhat"
        itemName={
          deleteTarget
            ? `${deleteTarget.isAnonymous ? 'Siswa Anonim' : deleteTarget.studentName} · ${deleteTarget.category}`
            : undefined
        }
        message="Apakah Anda yakin ingin menghapus pesan curhat ini?"
        loading={deleting}
        onCancel={() => {
          if (!deleting) setDeleteTarget(null);
        }}
        onConfirm={confirmDeleteCurhat}
      />

      <ConfirmDeleteModal
        open={deleteAllOpen}
        title="Hapus Semua Pesan Ruang Curhat"
        itemName={`${curhatList.length} pesan ruang curhat`}
        message="Semua pesan curhat siswa akan dihapus dan dipindahkan ke arsip penghapusan (Backup & Restore). Lanjutkan?"
        loading={deletingAll}
        onCancel={() => {
          if (!deletingAll) setDeleteAllOpen(false);
        }}
        onConfirm={confirmDeleteAllCurhat}
      />
    </div>
  );
}
