import React, { useEffect, useMemo, useState } from 'react';
import {
  Check,
  CheckCircle2,
  Edit3,
  GraduationCap,
  Megaphone,
  MessageSquare,
  Radio,
  RotateCcw,
  Search,
  Send,
  Trash2,
  UserCheck,
  Users,
  X,
} from 'lucide-react';
import type { AuthSession, Cbt2Database, PostItem } from '../../types/cbt2';
import { apiFetch } from '../../lib/api';

interface PengumumanViewProps {
  session: AuthSession;
  db: Cbt2Database;
  onRefresh: () => Promise<void>;
}

type AudienceFilter = 'semua' | 'all' | 'guru' | 'siswa';

function normalizeKepadaKey(raw: string | undefined): 'all' | 'guru' | 'siswa' {
  const val = String(raw || '').trim().toLowerCase();
  if (val === 'guru' || val.includes('guru')) return 'guru';
  if (val === 'siswa' || val.includes('siswa') || val.includes('peserta')) return 'siswa';
  return 'all';
}

function getAudienceTheme(raw: string | undefined) {
  const key = normalizeKepadaKey(raw);
  if (key === 'guru') {
    return {
      key,
      label: 'Khusus Guru & Pengawas',
      topBar: 'from-emerald-500 via-teal-500 to-cyan-500',
      avatarBg: 'from-emerald-600 to-teal-600',
      cardBorder: 'border-emerald-200/90 hover:border-emerald-300',
      metaAccent: 'text-emerald-700',
      softBg: 'bg-emerald-50/40',
    };
  }
  if (key === 'siswa') {
    return {
      key,
      label: 'Khusus Peserta Didik',
      topBar: 'from-amber-500 via-orange-500 to-rose-500',
      avatarBg: 'from-amber-500 to-rose-500',
      cardBorder: 'border-amber-200/90 hover:border-amber-300',
      metaAccent: 'text-amber-700',
      softBg: 'bg-amber-50/40',
    };
  }
  return {
    key,
    label: 'Semua Pengguna (Guru & Siswa)',
    topBar: 'from-indigo-500 via-blue-500 to-cyan-500',
    avatarBg: 'from-indigo-600 to-blue-600',
    cardBorder: 'border-indigo-200/90 hover:border-indigo-300',
    metaAccent: 'text-indigo-700',
    softBg: 'bg-indigo-50/35',
  };
}

function getAuthorInitials(name: string): string {
  const parts = String(name || 'AD').trim().split(/\s+/).filter(Boolean);
  if (parts.length === 1) return parts[0].slice(0, 2).toUpperCase();
  return `${parts[0][0] || ''}${parts[1][0] || ''}`.toUpperCase();
}

const QUICK_TEMPLATES = [
  {
    id: 'jadwal',
    label: 'Jadwal & Token Ujian',
    kepada: 'siswa' as const,
    text: 'Peserta ujian diharapkan masuk portal CBT 2 minimal 15 menit sebelum sesi dimulai. Token ujian akan dibagikan pengawas ruang tepat sebelum sesi dibuka.',
  },
  {
    id: 'tatib',
    label: 'Tata Tertib CBT',
    kepada: 'siswa' as const,
    text: 'Selama ujian berlangsung, peserta dilarang berpindah tab, membuka jendela lain, atau menggunakan split-screen. Pastikan koneksi internet dan baterai perangkat dalam kondisi stabil.',
  },
  {
    id: 'pengawas',
    label: 'Koordinasi Pengawas',
    kepada: 'guru' as const,
    text: 'Mohon Bapak/Ibu Guru dan Pengawas memeriksa daftar ruang, sesi, serta memastikan status siswa pada panel Status Siswa sebelum mengaktifkan jadwal ujian hari ini.',
  },
];

export const PengumumanView: React.FC<PengumumanViewProps> = ({ session, db, onRefresh }) => {
  const isAdmin = session.role === 'admin';
  const isStaff = session.role === 'admin' || session.role === 'guru';

  const [postText, setPostText] = useState('');
  const [postKepada, setPostKepada] = useState<'all' | 'guru' | 'siswa'>('all');
  const [runningTextInput, setRunningTextInput] = useState(db.running_text[0]?.text || '');

  const [filterAudience, setFilterAudience] = useState<AudienceFilter>('semua');
  const [searchQuery, setSearchQuery] = useState('');

  const [editingPostId, setEditingPostId] = useState<number | null>(null);
  const [editText, setEditText] = useState('');
  const [editKepada, setEditKepada] = useState<'all' | 'guru' | 'siswa'>('all');

  const [confirmDeletePostId, setConfirmDeletePostId] = useState<number | null>(null);
  const [commentText, setCommentText] = useState<Record<number, string>>({});
  const [busyAction, setBusyAction] = useState<string | null>(null);
  const [feedback, setFeedback] = useState<{ type: 'success' | 'error'; text: string } | null>(null);

  useEffect(() => {
    setRunningTextInput(db.running_text[0]?.text || '');
  }, [db.running_text]);

  const showNotice = (type: 'success' | 'error', text: string) => {
    setFeedback({ type, text });
    window.setTimeout(() => {
      setFeedback((prev) => (prev?.text === text ? null : prev));
    }, 4000);
  };

  const resolveAuthor = (userId: number, groupId?: number) => {
    const prof = db.users_profile.find((u) => u.id_user === userId);
    const usr = db.users.find((u) => u.id === userId);
    const name =
      prof?.nama_lengkap?.trim() ||
      (usr ? `${usr.first_name || ''} ${usr.last_name || ''}`.trim() : '') ||
      (groupId === 2 ? 'Guru' : groupId === 3 ? 'Siswa' : 'Administrator');
    const roleLabel =
      prof?.jabatan?.trim() ||
      (groupId === 1 ? 'Administrator' : groupId === 2 ? 'Guru / Pengawas' : 'Peserta Didik');
    return { name, roleLabel };
  };

  const activeRunningText = db.running_text[0]?.text?.trim() || '';

  const filteredPosts = useMemo(() => {
    const query = searchQuery.trim().toLowerCase();
    return db.post.filter((p) => {
      const targetKey = normalizeKepadaKey(p.kepada);
      if (filterAudience !== 'semua' && targetKey !== filterAudience) return false;
      if (!query) return true;
      const author = resolveAuthor(p.dari, p.dari_group);
      return (
        p.text.toLowerCase().includes(query) ||
        author.name.toLowerCase().includes(query) ||
        String(p.kepada || '').toLowerCase().includes(query)
      );
    });
  }, [db.post, db.users_profile, db.users, filterAudience, searchQuery]);

  const audienceCounts = useMemo(() => {
    let allCount = 0;
    let guruCount = 0;
    let siswaCount = 0;
    for (const p of db.post) {
      const k = normalizeKepadaKey(p.kepada);
      if (k === 'guru') guruCount++;
      else if (k === 'siswa') siswaCount++;
      else allCount++;
    }
    return {
      total: db.post.length,
      all: allCount,
      guru: guruCount,
      siswa: siswaCount,
      comments: db.post_comments.length,
    };
  }, [db.post, db.post_comments]);

  const handleSaveRunningText = async (e: React.FormEvent, overrideText?: string) => {
    e.preventDefault();
    if (!isAdmin) return;
    const nextText = (overrideText !== undefined ? overrideText : runningTextInput).trim();
    setBusyAction('running');
    try {
      await apiFetch('/api/running-text', {
        method: 'POST',
        body: JSON.stringify({ text: nextText }),
      });
      if (overrideText !== undefined) setRunningTextInput(overrideText);
      await onRefresh();
      showNotice(
        'success',
        nextText ? 'Teks berjalan portal CBT 2 berhasil diperbarui.' : 'Teks berjalan berhasil dikosongkan.'
      );
    } catch (err) {
      showNotice('error', err instanceof Error ? err.message : 'Gagal memperbarui teks berjalan.');
    } finally {
      setBusyAction(null);
    }
  };

  const handleCreatePost = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!isStaff || !postText.trim()) return;
    setBusyAction('create-post');
    try {
      await apiFetch('/api/pengumuman', {
        method: 'POST',
        body: JSON.stringify({ text: postText.trim(), kepada: postKepada }),
      });
      setPostText('');
      await onRefresh();
      showNotice('success', 'Pengumuman baru berhasil dipublikasikan.');
    } catch (err) {
      showNotice('error', err instanceof Error ? err.message : 'Gagal mempublikasikan pengumuman.');
    } finally {
      setBusyAction(null);
    }
  };

  const startEditPost = (p: PostItem) => {
    setEditingPostId(p.id_post);
    setEditText(p.text);
    setEditKepada(normalizeKepadaKey(p.kepada));
    setConfirmDeletePostId(null);
  };

  const handleSaveEditPost = async (idPost: number) => {
    if (!isStaff || !editText.trim()) return;
    setBusyAction(`edit-${idPost}`);
    try {
      await apiFetch(`/api/pengumuman/${idPost}`, {
        method: 'PUT',
        body: JSON.stringify({ text: editText.trim(), kepada: editKepada }),
      });
      setEditingPostId(null);
      await onRefresh();
      showNotice('success', 'Perubahan pengumuman berhasil disimpan.');
    } catch (err) {
      showNotice('error', err instanceof Error ? err.message : 'Gagal menyimpan perubahan pengumuman.');
    } finally {
      setBusyAction(null);
    }
  };

  const handleDeletePost = async (idPost: number) => {
    if (!isStaff) return;
    setBusyAction(`delete-${idPost}`);
    try {
      await apiFetch(`/api/pengumuman/${idPost}`, { method: 'DELETE' });
      setConfirmDeletePostId(null);
      await onRefresh();
      showNotice('success', 'Pengumuman telah dihapus.');
    } catch (err) {
      showNotice('error', err instanceof Error ? err.message : 'Gagal menghapus pengumuman.');
    } finally {
      setBusyAction(null);
    }
  };

  const handleAddComment = async (e: React.FormEvent, idPost: number) => {
    e.preventDefault();
    const txt = (commentText[idPost] || '').trim();
    if (!txt) return;
    setBusyAction(`comment-${idPost}`);
    try {
      await apiFetch('/api/pengumuman/comment', {
        method: 'POST',
        body: JSON.stringify({ id_post: idPost, text: txt }),
      });
      setCommentText((prev) => ({ ...prev, [idPost]: '' }));
      await onRefresh();
    } catch (err) {
      showNotice('error', err instanceof Error ? err.message : 'Gagal mengirim tanggapan.');
    } finally {
      setBusyAction(null);
    }
  };

  const handleDeleteComment = async (idComment: number) => {
    setBusyAction(`del-comment-${idComment}`);
    try {
      await apiFetch(`/api/pengumuman/comment/${idComment}`, { method: 'DELETE' });
      await onRefresh();
    } catch (err) {
      showNotice('error', err instanceof Error ? err.message : 'Gagal menghapus tanggapan.');
    } finally {
      setBusyAction(null);
    }
  };

  return (
    <div className="space-y-3">
      {/* Hero Banner Pengumuman CBT 2 */}
      <section className="relative overflow-hidden rounded-xl bg-gradient-to-br from-amber-500 via-orange-500 to-rose-600 cbt-animated-gradient text-white px-4 py-3.5 shadow-md cbt-fade-up">
        <span
          aria-hidden="true"
          className="pointer-events-none absolute -top-12 -right-10 w-52 h-52 rounded-full bg-white/15 blur-2xl cbt-float-orb"
        />
        <span
          aria-hidden="true"
          className="pointer-events-none absolute -bottom-16 left-1/3 w-48 h-48 rounded-full bg-amber-200/20 blur-2xl cbt-float-orb-reverse"
        />
        <div className="relative z-10 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
          <div className="flex items-start gap-3 max-w-2xl">
            <div className="w-10 h-10 rounded-xl bg-white/15 border border-white/25 backdrop-blur-xs flex items-center justify-center shrink-0 shadow-xs">
              <Megaphone className="w-5 h-5 text-amber-100" />
            </div>
            <div className="space-y-1 min-w-0">
              <div className="text-xs font-semibold text-amber-100">
                Ujian CBT 2 · Papan Informasi Portal
              </div>
              <h2 className="font-display text-lg sm:text-2xl font-extrabold tracking-tight text-white [text-wrap:balance]">
                Pusat Pengumuman Ujian CBT 2
              </h2>
              <p className="text-xs text-orange-50/95 leading-relaxed">
                Sampaikan informasi jadwal, tata tertib, koordinasi pengawas, serta teks berjalan langsung ke dasbor guru dan peserta didik.
              </p>
            </div>
          </div>

          <div className="grid grid-cols-3 gap-2 shrink-0">
            <div className="rounded-xl bg-white/15 backdrop-blur-xs border border-white/25 px-3 py-2 text-center min-w-[82px]">
              <div className="text-lg sm:text-xl font-extrabold tabular-nums text-white">
                {audienceCounts.total}
              </div>
              <div className="text-[11px] font-medium text-amber-100 mt-0.5">Pengumuman</div>
            </div>
            <div className="rounded-xl bg-white/15 backdrop-blur-xs border border-white/25 px-3 py-2 text-center min-w-[82px]">
              <div className="text-lg sm:text-xl font-extrabold tabular-nums text-white">
                {audienceCounts.comments}
              </div>
              <div className="text-[11px] font-medium text-amber-100 mt-0.5">Tanggapan</div>
            </div>
            <div className="rounded-xl bg-white/15 backdrop-blur-xs border border-white/25 px-3 py-2 text-center min-w-[82px]">
              <div className="text-lg sm:text-xl font-extrabold text-white">
                {activeRunningText ? 'Aktif' : 'Kosong'}
              </div>
              <div className="text-[11px] font-medium text-amber-100 mt-0.5">Running Text</div>
            </div>
          </div>
        </div>
      </section>

      {feedback && (
        <div
          role="status"
          className={`flex items-center gap-2.5 px-4 py-3 rounded-xl border text-xs font-medium cbt-fade-up ${
            feedback.type === 'error'
              ? 'bg-rose-50 border-rose-200 text-rose-800'
              : 'bg-emerald-50 border-emerald-200 text-emerald-800'
          }`}
        >
          <CheckCircle2 className="w-4 h-4 shrink-0" />
          <span>{feedback.text}</span>
        </div>
      )}

      {/* Running Text Banner Preview + Editor */}
      <section className="rounded-xl border border-indigo-200/80 bg-white overflow-hidden shadow-xs cbt-fade-up cbt-stagger-1">
        <div className="bg-gradient-to-r from-slate-900 via-indigo-950 to-slate-900 px-4 py-2.5 text-white flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">
          <div className="flex items-center gap-2.5 min-w-0">
            <div className="w-7 h-7 rounded-lg bg-amber-400/20 border border-amber-300/30 text-amber-300 flex items-center justify-center shrink-0">
              <Radio className="w-3.5 h-3.5" />
            </div>
            <div className="min-w-0 flex-1">
              <div className="text-[11px] font-semibold text-indigo-200">
                Pratinjau Teks Berjalan Portal · {activeRunningText ? 'Aktif di Dasbor' : 'Belum Diatur'}
              </div>
              <p className="text-xs font-medium text-white truncate mt-0.5">
                {activeRunningText || 'Belum ada teks berjalan. Tambahkan informasi singkat agar tampil di dasbor peserta.'}
              </p>
            </div>
          </div>
        </div>

        {isAdmin && (
          <form
            onSubmit={(e) => void handleSaveRunningText(e)}
            className="p-3 sm:p-3.5 bg-gradient-to-r from-indigo-50/40 via-white to-sky-50/40 flex flex-col sm:flex-row gap-2 items-stretch sm:items-center"
          >
            <input
              type="text"
              value={runningTextInput}
              onChange={(e) => setRunningTextInput(e.target.value)}
              placeholder="Contoh: Harap login 15 menit sebelum ujian dimulai dan siapkan kartu peserta..."
              className="flex-1 px-3 py-2 text-xs sm:text-sm bg-white border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500"
            />
            <div className="flex items-center gap-2 shrink-0">
              {activeRunningText && (
                <button
                  type="button"
                  disabled={busyAction === 'running'}
                  onClick={(e) => void handleSaveRunningText(e, '')}
                  className="px-3 py-2 text-xs font-semibold text-slate-700 bg-slate-100 hover:bg-slate-200 rounded-lg transition-colors cursor-pointer whitespace-nowrap shrink-0"
                >
                  Kosongkan
                </button>
              )}
              <button
                type="submit"
                disabled={busyAction === 'running'}
                className="px-3.5 py-2 bg-indigo-600 hover:bg-indigo-700 disabled:opacity-60 text-white text-xs font-semibold rounded-lg inline-flex items-center justify-center gap-1.5 transition-colors cursor-pointer whitespace-nowrap shrink-0"
              >
                <Check className="w-3.5 h-3.5" />
                <span>{busyAction === 'running' ? 'Menyimpan...' : 'Simpan Running Text'}</span>
              </button>
            </div>
          </form>
        )}
      </section>

      {/* Main Grid: Composer (Staff) + Feed */}
      <div className={`grid grid-cols-1 ${isStaff ? 'lg:grid-cols-12' : ''} gap-3 items-start`}>
        {isStaff && (
          <section className="lg:col-span-5 bg-white border border-teal-200/80 rounded-xl overflow-hidden shadow-xs cbt-fade-up cbt-stagger-2">
            <div className="bg-gradient-to-r from-teal-600 via-emerald-600 to-cyan-600 px-4 py-3 text-white flex items-center gap-2.5">
              <div className="w-8 h-8 rounded-lg bg-white/15 border border-white/25 flex items-center justify-center shrink-0">
                <Send className="w-4 h-4 text-white" />
              </div>
              <div>
                <h3 className="font-display text-sm font-bold text-white">Tulis Pengumuman Baru</h3>
                <p className="text-[11px] text-emerald-50">Pilih sasaran penerima dan publikasikan ke portal</p>
              </div>
            </div>

            <form onSubmit={(e) => void handleCreatePost(e)} className="p-3 sm:p-3.5 space-y-3">
              <div className="space-y-2">
                <label className="block text-xs font-semibold text-slate-700">Sasaran Pengumuman</label>
                <div className="grid grid-cols-3 gap-2">
                  {(
                    [
                      {
                        id: 'all',
                        label: 'Semua',
                        icon: Users,
                        active: 'bg-indigo-600 text-white border-indigo-600 shadow-xs',
                        idle: 'bg-indigo-50/60 text-indigo-800 border-indigo-200 hover:bg-indigo-100/70',
                      },
                      {
                        id: 'guru',
                        label: 'Guru',
                        icon: UserCheck,
                        active: 'bg-emerald-600 text-white border-emerald-600 shadow-xs',
                        idle: 'bg-emerald-50/60 text-emerald-800 border-emerald-200 hover:bg-emerald-100/70',
                      },
                      {
                        id: 'siswa',
                        label: 'Siswa',
                        icon: GraduationCap,
                        active: 'bg-amber-500 text-white border-amber-500 shadow-xs',
                        idle: 'bg-amber-50/60 text-amber-800 border-amber-200 hover:bg-amber-100/70',
                      },
                    ] as const
                  ).map((opt) => {
                    const Icon = opt.icon;
                    const isSelected = postKepada === opt.id;
                    return (
                      <button
                        key={opt.id}
                        type="button"
                        onClick={() => setPostKepada(opt.id)}
                        className={`px-3 py-2 text-xs font-semibold rounded-xl border inline-flex items-center justify-center gap-1.5 transition-all cursor-pointer whitespace-nowrap shrink-0 ${
                          isSelected ? opt.active : opt.idle
                        }`}
                      >
                        <Icon className="w-3.5 h-3.5 shrink-0" />
                        <span>{opt.label}</span>
                      </button>
                    );
                  })}
                </div>
              </div>

              <div className="space-y-1.5">
                <label className="block text-xs font-semibold text-slate-700">Template Cepat</label>
                <div className="flex flex-wrap gap-1.5">
                  {QUICK_TEMPLATES.map((tpl) => (
                    <button
                      key={tpl.id}
                      type="button"
                      onClick={() => {
                        setPostText(tpl.text);
                        setPostKepada(tpl.kepada);
                      }}
                      className="px-2.5 py-1.5 text-[11px] font-medium text-slate-700 bg-slate-100 hover:bg-amber-50 hover:text-amber-800 border border-slate-200 hover:border-amber-200 rounded-lg transition-colors cursor-pointer whitespace-nowrap shrink-0"
                    >
                      {tpl.label}
                    </button>
                  ))}
                </div>
              </div>

              <div className="space-y-1.5">
                <label className="block text-xs font-semibold text-slate-700">Isi Pengumuman</label>
                <textarea
                  rows={4}
                  value={postText}
                  onChange={(e) => setPostText(e.target.value)}
                  placeholder="Tulis pengumuman jadwal ujian, informasi ruang, atau himbauan penting..."
                  className="w-full px-3.5 py-2.5 text-sm bg-slate-50/70 focus:bg-white border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-teal-500 leading-relaxed"
                  required
                />
              </div>

              <div className="flex items-center justify-between gap-3 pt-1">
                <span className="text-[11px] text-slate-500">
                  Target: <strong className="text-slate-700">{getAudienceTheme(postKepada).label}</strong>
                </span>
                <button
                  type="submit"
                  disabled={busyAction === 'create-post' || !postText.trim()}
                  className="px-4 py-2.5 bg-gradient-to-r from-teal-600 to-emerald-600 hover:from-teal-700 hover:to-emerald-700 disabled:opacity-60 text-white text-xs font-semibold rounded-xl inline-flex items-center gap-2 shadow-xs transition-all cursor-pointer whitespace-nowrap shrink-0"
                >
                  <Send className="w-3.5 h-3.5" />
                  <span>{busyAction === 'create-post' ? 'Mengirim...' : 'Publikasikan'}</span>
                </button>
              </div>
            </form>
          </section>
        )}

        {/* Feed Section */}
        <section className={`${isStaff ? 'lg:col-span-7' : ''} space-y-3 cbt-fade-up cbt-stagger-3`}>
          {/* Filter & Search Bar */}
          <div className="bg-white border border-slate-200 rounded-xl p-3 space-y-2.5 shadow-xs">
            <div className="flex flex-wrap items-center justify-between gap-2.5">
              <div className="flex flex-wrap items-center gap-1 p-1 bg-slate-100 rounded-lg">
                {(
                  [
                    { id: 'semua', label: `Semua (${audienceCounts.total})` },
                    { id: 'all', label: `Umum (${audienceCounts.all})` },
                    { id: 'guru', label: `Guru (${audienceCounts.guru})` },
                    { id: 'siswa', label: `Siswa (${audienceCounts.siswa})` },
                  ] as const
                ).map((tab) => (
                  <button
                    key={tab.id}
                    type="button"
                    onClick={() => setFilterAudience(tab.id)}
                    className={`px-2.5 py-1 text-xs font-semibold rounded-md transition-all cursor-pointer whitespace-nowrap shrink-0 tabular-nums ${
                      filterAudience === tab.id
                        ? 'bg-white text-slate-900 shadow-xs'
                        : 'text-slate-600 hover:text-slate-900'
                    }`}
                  >
                    {tab.label}
                  </button>
                ))}
              </div>

              <div className="relative flex-1 min-w-[200px]">
                <Search className="w-3.5 h-3.5 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" />
                <input
                  type="text"
                  value={searchQuery}
                  onChange={(e) => setSearchQuery(e.target.value)}
                  placeholder="Cari pengumuman atau pengirim..."
                  className="w-full pl-8 pr-3 py-1.5 text-xs bg-slate-50 focus:bg-white border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-amber-500"
                />
              </div>
            </div>
          </div>

          {/* Empty / Filtered Empty / Populated List */}
          {db.post.length === 0 ? (
            <div className="bg-white border border-dashed border-amber-300 rounded-xl p-4 text-center space-y-2">
              <div className="w-10 h-10 rounded-xl bg-gradient-to-br from-amber-500 to-orange-500 text-white mx-auto flex items-center justify-center shadow-xs">
                <Megaphone className="w-5 h-5" />
              </div>
              <h3 className="font-display text-sm font-bold text-slate-900">Belum Ada Pengumuman</h3>
              <p className="text-xs text-slate-500 max-w-md mx-auto leading-relaxed">
                {isStaff
                  ? 'Publikasikan pengumuman pertama Anda melalui formulir di samping agar langsung terbaca oleh guru dan peserta ujian.'
                  : 'Pengumuman resmi ujian CBT 2 dari admin atau guru akan tampil di halaman ini.'}
              </p>
            </div>
          ) : filteredPosts.length === 0 ? (
            <div className="bg-white border border-slate-200 rounded-xl p-3.5 text-center space-y-2.5">
              <p className="text-xs text-slate-600">
                Tidak ada pengumuman yang cocok dengan pencarian atau filter sasaran saat ini.
              </p>
              <button
                type="button"
                onClick={() => {
                  setFilterAudience('semua');
                  setSearchQuery('');
                }}
                className="px-3 py-1.5 text-xs font-semibold text-amber-800 bg-amber-50 hover:bg-amber-100 border border-amber-200 rounded-lg inline-flex items-center gap-1.5 cursor-pointer"
              >
                <RotateCcw className="w-3.5 h-3.5" />
                <span>Reset Filter</span>
              </button>
            </div>
          ) : (
            <div className="space-y-3">
              {filteredPosts.map((p) => {
                const author = resolveAuthor(p.dari, p.dari_group);
                const theme = getAudienceTheme(p.kepada);
                const comments = db.post_comments.filter((c) => c.id_post === p.id_post);
                const isEditing = editingPostId === p.id_post;
                const isConfirmingDelete = confirmDeletePostId === p.id_post;

                return (
                  <article
                    key={p.id_post}
                    className={`bg-white border ${theme.cardBorder} rounded-xl overflow-hidden shadow-xs transition-colors`}
                  >
                    <div className={`h-1 w-full bg-gradient-to-r ${theme.topBar}`} />
                    <div className="p-3 sm:p-3.5 space-y-2.5">
                      {/* Header */}
                      <div className="flex items-start justify-between gap-3">
                        <div className="flex items-center gap-3 min-w-0">
                          <div
                            className={`w-10 h-10 rounded-xl bg-gradient-to-br ${theme.avatarBg} text-white text-xs font-bold flex items-center justify-center shrink-0 shadow-xs`}
                          >
                            {getAuthorInitials(author.name)}
                          </div>
                          <div className="min-w-0">
                            <div className="font-display text-sm font-bold text-slate-900 truncate">
                              {author.name}
                            </div>
                            <div className="flex flex-wrap items-center gap-x-2 gap-y-0.5 text-xs text-slate-500 mt-0.5 tabular-nums">
                              <span className={`font-semibold ${theme.metaAccent}`}>{theme.label}</span>
                              <span aria-hidden="true">·</span>
                              <span>{p.tanggal}</span>
                              <span aria-hidden="true">·</span>
                              <span>{comments.length} tanggapan</span>
                            </div>
                          </div>
                        </div>

                        {isStaff && !isEditing && (
                          <div className="flex items-center gap-1 shrink-0">
                            <button
                              type="button"
                              onClick={() => startEditPost(p)}
                              title="Edit pengumuman"
                              className="p-2 text-slate-500 hover:text-indigo-700 hover:bg-indigo-50 rounded-lg transition-colors cursor-pointer"
                            >
                              <Edit3 className="w-4 h-4" />
                            </button>
                            {isConfirmingDelete ? (
                              <div className="flex items-center gap-1 pl-1">
                                <button
                                  type="button"
                                  disabled={busyAction === `delete-${p.id_post}`}
                                  onClick={() => void handleDeletePost(p.id_post)}
                                  className="px-2.5 py-1.5 text-[11px] font-semibold bg-rose-600 hover:bg-rose-700 text-white rounded-lg cursor-pointer whitespace-nowrap shrink-0"
                                >
                                  Hapus
                                </button>
                                <button
                                  type="button"
                                  onClick={() => setConfirmDeletePostId(null)}
                                  className="px-2 py-1.5 text-[11px] font-medium text-slate-600 hover:bg-slate-100 rounded-lg cursor-pointer"
                                >
                                  Batal
                                </button>
                              </div>
                            ) : (
                              <button
                                type="button"
                                onClick={() => setConfirmDeletePostId(p.id_post)}
                                title="Hapus pengumuman"
                                className="p-2 text-slate-500 hover:text-rose-600 hover:bg-rose-50 rounded-lg transition-colors cursor-pointer"
                              >
                                <Trash2 className="w-4 h-4" />
                              </button>
                            )}
                          </div>
                        )}
                      </div>

                      {/* Body or Inline Edit Form */}
                      {isEditing ? (
                        <div className={`p-4 rounded-xl border border-slate-200 ${theme.softBg} space-y-3`}>
                          <div className="flex flex-wrap items-center gap-2">
                            <span className="text-xs font-semibold text-slate-700">Sasaran:</span>
                            {(
                              [
                                { id: 'all', label: 'Semua Pengguna' },
                                { id: 'guru', label: 'Khusus Guru' },
                                { id: 'siswa', label: 'Khusus Siswa' },
                              ] as const
                            ).map((opt) => (
                              <button
                                key={opt.id}
                                type="button"
                                onClick={() => setEditKepada(opt.id)}
                                className={`px-2.5 py-1 text-xs font-semibold rounded-lg border cursor-pointer whitespace-nowrap shrink-0 ${
                                  editKepada === opt.id
                                    ? 'bg-slate-900 text-white border-slate-900'
                                    : 'bg-white text-slate-600 border-slate-200 hover:text-slate-900'
                                }`}
                              >
                                {opt.label}
                              </button>
                            ))}
                          </div>
                          <textarea
                            rows={3}
                            value={editText}
                            onChange={(e) => setEditText(e.target.value)}
                            className="w-full px-3 py-2 text-sm bg-white border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-indigo-500"
                          />
                          <div className="flex items-center justify-end gap-2">
                            <button
                              type="button"
                              onClick={() => setEditingPostId(null)}
                              className="px-3.5 py-1.5 text-xs font-semibold text-slate-700 bg-white border border-slate-200 hover:bg-slate-50 rounded-lg inline-flex items-center gap-1 cursor-pointer"
                            >
                              <X className="w-3.5 h-3.5" /> Batal
                            </button>
                            <button
                              type="button"
                              disabled={busyAction === `edit-${p.id_post}` || !editText.trim()}
                              onClick={() => void handleSaveEditPost(p.id_post)}
                              className="px-3.5 py-1.5 text-xs font-semibold text-white bg-indigo-600 hover:bg-indigo-700 disabled:opacity-60 rounded-lg inline-flex items-center gap-1 cursor-pointer"
                            >
                              <Check className="w-3.5 h-3.5" /> Simpan Perubahan
                            </button>
                          </div>
                        </div>
                      ) : (
                        <p className="text-sm text-slate-800 leading-relaxed whitespace-pre-line">
                          {p.text}
                        </p>
                      )}

                      {/* Comments / Discussion Thread */}
                      <div className="pt-3.5 border-t border-slate-100 space-y-3">
                        {comments.length > 0 && (
                          <div className="space-y-2">
                            {comments.map((c) => {
                              const commenter = resolveAuthor(c.dari, c.dari_group);
                              const canDeleteComment = isStaff || c.dari === session.user.id;
                              return (
                                <div
                                  key={c.id_comment}
                                  className="px-3.5 py-2.5 bg-slate-50/90 border border-slate-200/70 rounded-xl flex items-start justify-between gap-2 text-xs"
                                >
                                  <div className="min-w-0 flex-1">
                                    <div className="flex flex-wrap items-center gap-x-1.5 gap-y-0.5 text-slate-500">
                                      <span className="font-semibold text-slate-900">{commenter.name}</span>
                                      <span aria-hidden="true">·</span>
                                      <span>{commenter.roleLabel}</span>
                                      <span aria-hidden="true">·</span>
                                      <span className="tabular-nums">{c.tanggal}</span>
                                    </div>
                                    <p className="text-slate-700 mt-1 leading-relaxed">{c.text}</p>
                                  </div>
                                  {canDeleteComment && (
                                    <button
                                      type="button"
                                      disabled={busyAction === `del-comment-${c.id_comment}`}
                                      onClick={() => void handleDeleteComment(c.id_comment)}
                                      title="Hapus tanggapan"
                                      className="p-1 text-slate-400 hover:text-rose-600 rounded cursor-pointer shrink-0"
                                    >
                                      <Trash2 className="w-3.5 h-3.5" />
                                    </button>
                                  )}
                                </div>
                              );
                            })}
                          </div>
                        )}

                        <form
                          onSubmit={(e) => void handleAddComment(e, p.id_post)}
                          className="flex items-center gap-2"
                        >
                          <div className="relative flex-1">
                            <MessageSquare className="w-3.5 h-3.5 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" />
                            <input
                              type="text"
                              value={commentText[p.id_post] || ''}
                              onChange={(e) =>
                                setCommentText((prev) => ({ ...prev, [p.id_post]: e.target.value }))
                              }
                              placeholder="Tulis tanggapan atau balasan..."
                              className="w-full pl-8 pr-3 py-2 text-xs bg-slate-50 focus:bg-white border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-teal-500"
                            />
                          </div>
                          <button
                            type="submit"
                            disabled={
                              busyAction === `comment-${p.id_post}` ||
                              !(commentText[p.id_post] || '').trim()
                            }
                            className="px-3.5 py-2 text-xs font-semibold bg-slate-900 hover:bg-slate-800 disabled:opacity-50 text-white rounded-xl inline-flex items-center gap-1.5 transition-colors cursor-pointer whitespace-nowrap shrink-0"
                          >
                            <Send className="w-3.5 h-3.5" />
                            <span>Kirim</span>
                          </button>
                        </form>
                      </div>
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
