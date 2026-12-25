import { useCallback, useEffect, useMemo, useState } from 'react';
import {
  Bell,
  Calendar,
  Clock,
  GraduationCap,
  History,
  RefreshCw,
  Search,
  ShieldCheck,
  Sparkles,
  Trash2,
  UserCheck,
  Users,
  X,
} from 'lucide-react';
import { api } from '../api.ts';
import type {
  ClassRoom,
  DailyPresenceHistoryResponse,
  OnlinePresenceEntry,
  OnlinePresenceResponse,
  UserAccount,
} from '../types.ts';
import {
  formatClockTime,
  formatDurationIndo,
  formatIndoDateShort,
  formatPresenceRoleLabel,
  formatRelativeSeen,
  getPresenceAccountKey,
  getPresenceEntryKey,
  isSamePresenceAccount,
  isSelfPresenceEntry,
} from '../utils/presenceHelpers.ts';

interface ActiveAccountsViewProps {
  classes?: ClassRoom[];
  currentUser?: UserAccount | null;
  presence?: OnlinePresenceResponse | null;
  presenceLoading?: boolean;
  onShowActiveUsersNotif?: () => void;
  newlyJoinedUsers?: OnlinePresenceEntry[];
}

function getTodayJakartaDateStr(): string {
  try {
    return new Intl.DateTimeFormat('en-CA', {
      timeZone: 'Asia/Jakarta',
      year: 'numeric',
      month: '2-digit',
      day: '2-digit',
    }).format(new Date());
  } catch {
    return new Date(Date.now() + 7 * 3600 * 1000).toISOString().slice(0, 10);
  }
}

export function ActiveAccountsView({
  classes = [],
  currentUser,
  presence,
  presenceLoading = false,
  onShowActiveUsersNotif,
  newlyJoinedUsers = [],
}: ActiveAccountsViewProps) {
  const [presenceTab, setPresenceTab] = useState<'all' | 'staff' | 'student'>('all');
  const [presenceSearch, setPresenceSearch] = useState('');
  const [presenceExpanded, setPresenceExpanded] = useState(false);
  const [presenceCountdown, setPresenceCountdown] = useState(5);

  const [selectedDate, setSelectedDate] = useState<string>(() => getTodayJakartaDateStr());
  const [historyData, setHistoryData] = useState<DailyPresenceHistoryResponse | null>(null);
  const [historyLoading, setHistoryLoading] = useState(false);
  const [historyError, setHistoryError] = useState('');
  const [historyTab, setHistoryTab] = useState<'all' | 'staff' | 'student'>('all');
  const [historySearch, setHistorySearch] = useState('');
  const [deleteTarget, setDeleteTarget] = useState<{ accountKey?: string; name?: string } | null>(null);
  const [deletingHistory, setDeletingHistory] = useState(false);

  useEffect(() => {
    setPresenceCountdown(5);
  }, [presence?.updatedAt]);

  useEffect(() => {
    const timer = window.setInterval(() => {
      setPresenceCountdown((prev) => (prev <= 1 ? 5 : prev - 1));
    }, 1000);
    return () => window.clearInterval(timer);
  }, []);

  const loadHistory = useCallback(async (dateStr: string, silent = false) => {
    if (!silent) setHistoryLoading(true);
    setHistoryError('');
    try {
      const res = await api.getPresenceHistory(dateStr);
      setHistoryData(res);
    } catch (err) {
      if (!silent) {
        setHistoryError(err instanceof Error ? err.message : 'Gagal memuat riwayat login harian.');
      }
    } finally {
      if (!silent) setHistoryLoading(false);
    }
  }, []);

  useEffect(() => {
    void loadHistory(selectedDate);
  }, [selectedDate, loadHistory]);

  const handleConfirmDeleteHistory = useCallback(async () => {
    if (!deleteTarget || deletingHistory) return;
    setDeletingHistory(true);
    setHistoryError('');
    try {
      const res = await api.deletePresenceHistory({
        date: selectedDate,
        accountKey: deleteTarget.accountKey,
      });
      if (res.history) {
        setHistoryData(res.history);
      } else {
        await loadHistory(selectedDate, true);
      }
      setDeleteTarget(null);
    } catch (err) {
      setHistoryError(err instanceof Error ? err.message : 'Gagal menghapus riwayat login harian.');
      setDeleteTarget(null);
    } finally {
      setDeletingHistory(false);
    }
  }, [deleteTarget, deletingHistory, selectedDate, loadHistory]);

  const todayStr = historyData?.today || getTodayJakartaDateStr();
  const isViewingToday = selectedDate === todayStr;

  useEffect(() => {
    if (!isViewingToday) return;
    const timer = window.setInterval(() => {
      void loadHistory(selectedDate, true);
    }, 5000);
    return () => window.clearInterval(timer);
  }, [isViewingToday, selectedDate, loadHistory]);

  const newlyJoinedKeySet = useMemo(
    () => new Set(newlyJoinedUsers.map((entry) => getPresenceEntryKey(entry))),
    [newlyJoinedUsers]
  );

  const allActiveAccounts = useMemo(() => {
    const combined = [...(presence?.staff || []), ...(presence?.student || [])];
    return combined.sort((a, b) => {
      const aSelf = isSelfPresenceEntry(a, currentUser, classes, presence?.clientIp) ? 1 : 0;
      const bSelf = isSelfPresenceEntry(b, currentUser, classes, presence?.clientIp) ? 1 : 0;
      if (aSelf !== bSelf) return bSelf - aSelf;
      return (Date.parse(b.lastSeenAt || '') || 0) - (Date.parse(a.lastSeenAt || '') || 0);
    });
  }, [presence?.staff, presence?.student, presence?.clientIp, currentUser, classes]);

  const accountSessionCountMap = useMemo(() => {
    const counts = new Map<string, number>();
    for (const entry of allActiveAccounts) {
      const accKey = getPresenceAccountKey(entry);
      counts.set(accKey, (counts.get(accKey) || 0) + 1);
    }
    return counts;
  }, [allActiveAccounts]);

  const activeStaffCount = presence?.staff.length ?? 0;
  const activeStudentCount = presence?.student.length ?? 0;
  const totalActiveCount = presence?.totalOnline ?? allActiveAccounts.length;

  const filteredActiveAccounts = useMemo(() => {
    const base =
      presenceTab === 'staff'
        ? allActiveAccounts.filter((e) => e.portal === 'staff')
        : presenceTab === 'student'
        ? allActiveAccounts.filter((e) => e.portal === 'student')
        : allActiveAccounts;
    const q = presenceSearch.trim().toLowerCase();
    if (!q) return base;
    return base.filter((e) => {
      const roleLabel = formatPresenceRoleLabel(e.role).toLowerCase();
      return (
        e.name.toLowerCase().includes(q) ||
        roleLabel.includes(q) ||
        (e.className || '').toLowerCase().includes(q) ||
        (e.activeMenuLabel || '').toLowerCase().includes(q)
      );
    });
  }, [allActiveAccounts, presenceTab, presenceSearch]);

  const historyEntries = historyData?.entries || [];
  const historyStaffCount = useMemo(
    () => historyEntries.filter((e) => e.portal === 'staff').length,
    [historyEntries]
  );
  const historyStudentCount = useMemo(
    () => historyEntries.filter((e) => e.portal === 'student').length,
    [historyEntries]
  );

  const filteredHistoryEntries = useMemo(() => {
    const base =
      historyTab === 'staff'
        ? historyEntries.filter((e) => e.portal === 'staff')
        : historyTab === 'student'
        ? historyEntries.filter((e) => e.portal === 'student')
        : historyEntries;
    const q = historySearch.trim().toLowerCase();
    if (!q) return base;
    return base.filter((e) => {
      const roleLabel = formatPresenceRoleLabel(e.role).toLowerCase();
      return (
        e.name.toLowerCase().includes(q) ||
        (e.username || '').toLowerCase().includes(q) ||
        roleLabel.includes(q) ||
        (e.className || '').toLowerCase().includes(q) ||
        (e.lastMenuLabel || '').toLowerCase().includes(q)
      );
    });
  }, [historyEntries, historyTab, historySearch]);

  const availableDates = historyData?.availableDates || [todayStr];

  return (
    <div className="space-y-4">
      {/* Bagian 1: Pemberitahuan Akun Sedang Aktif Saat Ini */}
      <section
        aria-label="Notifikasi Akun Sedang Login (Aktif Saat Ini)"
        className="bg-white border border-emerald-200/90 rounded-2xl overflow-hidden shadow-sm shadow-emerald-500/5"
      >
        <div className="h-1 bg-gradient-to-r from-emerald-400 via-teal-400 to-sky-400" />
        <div className="px-4 py-3 bg-gradient-to-r from-emerald-600 via-teal-600 to-cyan-600 text-white flex flex-col lg:flex-row lg:items-center justify-between gap-2.5">
          <div className="flex items-center gap-3 min-w-0">
            <div className="relative w-9 h-9 rounded-xl bg-white/20 border border-white/30 backdrop-blur-xs flex items-center justify-center shrink-0 shadow-xs">
              <UserCheck className="w-4 h-4 text-white" />
              <span className="absolute -top-0.5 -right-0.5 flex h-2.5 w-2.5">
                <span className="animate-ping absolute inline-flex h-full w-full rounded-full bg-lime-300 opacity-85" />
                <span className="relative inline-flex rounded-full h-2.5 w-2.5 bg-lime-400 border border-emerald-700" />
              </span>
            </div>
            <div className="min-w-0">
              <div className="flex flex-wrap items-center gap-2">
                <h2 className="text-sm sm:text-[15px] font-bold tracking-tight text-white">
                  Pemberitahuan Akun Sedang Aktif Saat Ini
                </h2>
                <span className="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-md bg-white/20 border border-white/30 text-[11px] font-bold font-mono tabular-nums text-white whitespace-nowrap shrink-0">
                  <span className="w-1.5 h-1.5 rounded-full bg-lime-300 animate-pulse" />
                  {totalActiveCount} Aktif
                </span>
              </div>
              <p className="text-[11px] sm:text-xs text-emerald-50/95 mt-0.5 truncate">
                {currentUser
                  ? `Anda login sebagai ${currentUser.name} (${formatPresenceRoleLabel(currentUser.role)}) · `
                  : ''}
                {activeStaffCount} Pengajar/Admin · {activeStudentCount} Peserta Didik · Status aktif terpantau
              </p>
            </div>
          </div>

          <div className="flex flex-wrap items-center gap-1.5 shrink-0">
            <button
              type="button"
              onClick={() => setPresenceExpanded((prev) => !prev)}
              className="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-bold text-emerald-800 bg-white hover:bg-emerald-50 rounded-lg transition-all cursor-pointer shadow-xs whitespace-nowrap shrink-0 focus:outline-none focus:ring-2 focus:ring-white/80"
            >
              <UserCheck className="w-3.5 h-3.5 shrink-0" />
              <span>{presenceExpanded ? 'Sembunyikan Rincian Akun Aktif' : 'Lihat Rincian Akun Aktif'}</span>
            </button>
            {onShowActiveUsersNotif && (
              <button
                type="button"
                onClick={onShowActiveUsersNotif}
                className="inline-flex items-center gap-1.5 px-2.5 py-1.5 text-xs font-semibold text-white bg-white/15 hover:bg-white/25 border border-white/30 rounded-lg transition-all cursor-pointer whitespace-nowrap shrink-0 focus:outline-none focus:ring-2 focus:ring-white/70"
              >
                <Bell className="w-3.5 h-3.5 shrink-0" />
                <span>Buka Pemberitahuan Sesi</span>
              </button>
            )}
            <span
              title="Membaca ulang data akun aktif otomatis setiap 5 detik"
              className="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg bg-emerald-950/25 border border-white/25 text-[11px] font-mono tabular-nums font-semibold text-white whitespace-nowrap shrink-0"
            >
              <span className="w-1.5 h-1.5 rounded-full bg-lime-300 animate-pulse shrink-0" />
              <span>Auto {presenceCountdown}d</span>
            </span>
          </div>
        </div>

        {/* Ringkasan Cepat Siapa Saja yang Aktif */}
        <div
          className={`px-4 py-2.5 bg-gradient-to-r from-emerald-50/80 via-teal-50/45 to-sky-50/70 space-y-2 ${
            presenceExpanded ? 'border-b border-emerald-200/70' : ''
          }`}
        >
          {newlyJoinedUsers.length > 0 && (
            <div
              role="status"
              className="flex flex-wrap items-center gap-2 px-3 py-1.5 rounded-xl bg-gradient-to-r from-amber-50 via-lime-50 to-emerald-50 border border-emerald-300/90 text-xs text-emerald-950 shadow-2xs"
            >
              <span className="inline-flex items-center justify-center w-5 h-5 rounded-md bg-emerald-500 text-white shrink-0">
                <Sparkles className="w-3 h-3" />
              </span>
              <span className="font-bold text-emerald-900">Akun baru aktif:</span>
              <span className="text-emerald-900/90">
                {newlyJoinedUsers
                  .map(
                    (u) =>
                      `${u.name} (${formatPresenceRoleLabel(u.role)}${u.className ? ` · ${u.className}` : ''}${u.activeMenuLabel ? ` · Membuka ${u.activeMenuLabel}` : ''})`
                  )
                  .join(', ')}
              </span>
            </div>
          )}

          <div className="flex flex-wrap items-center gap-1.5 text-xs">
            <span className="inline-flex items-center gap-1 font-bold text-emerald-900 mr-0.5 whitespace-nowrap shrink-0">
              <span className="w-1.5 h-1.5 rounded-full bg-emerald-500" />
              Sedang aktif saat ini:
            </span>
            {allActiveAccounts.length > 0 ? (
              allActiveAccounts.map((entry, idx) => {
                const isSelf = isSelfPresenceEntry(entry, currentUser, classes, presence?.clientIp);
                const isSameAccOtherSession =
                  !isSelf && isSamePresenceAccount(entry, currentUser, classes);
                const sessionCount = accountSessionCountMap.get(getPresenceAccountKey(entry)) || 1;
                const isMultiSession = sessionCount > 1;
                const roleTag = formatPresenceRoleLabel(entry.role);
                const statusNote = isSelf
                  ? 'Sesi Anda'
                  : isSameAccOtherSession
                  ? 'Sesi lain'
                  : entry.activeMenuLabel
                  ? `Membuka ${entry.activeMenuLabel}`
                  : 'Sedang aktif';
                return (
                  <span
                    key={`summary-chip-${getPresenceEntryKey(entry)}-${idx}`}
                    title={`Keterangan: ${statusNote}`}
                    className={`inline-flex items-center gap-1.5 px-2 py-0.5 rounded-lg border text-[11px] font-medium shadow-2xs transition-colors ${
                      isSelf
                        ? 'bg-gradient-to-r from-indigo-50 to-violet-50 border-indigo-300 text-indigo-950 font-semibold'
                        : isMultiSession || isSameAccOtherSession
                        ? 'bg-gradient-to-r from-amber-50 to-orange-50 border-amber-300 text-amber-950 font-semibold'
                        : entry.portal === 'staff'
                        ? 'bg-white border-sky-200 text-sky-950 hover:border-sky-300'
                        : 'bg-gradient-to-r from-teal-50 to-cyan-50 border-teal-200 text-teal-950 hover:border-teal-300'
                    }`}
                  >
                    <span
                      className={`w-1.5 h-1.5 rounded-full shrink-0 ${
                        isSelf
                          ? 'bg-indigo-500'
                          : isMultiSession || isSameAccOtherSession
                          ? 'bg-amber-500'
                          : entry.portal === 'staff'
                          ? 'bg-sky-500'
                          : 'bg-teal-500'
                      }`}
                    />
                    <span className="truncate max-w-[140px]">{entry.name}</span>
                    <span className="text-[10px] text-slate-500 font-normal">
                      ({roleTag}
                      {entry.className ? ` · ${entry.className}` : ''})
                    </span>
                    {isSelf && (
                      <span className="px-1 py-0.5 rounded bg-gradient-to-r from-indigo-600 to-violet-600 text-white text-[9px] font-bold leading-none">
                        Anda
                      </span>
                    )}
                    {!isSelf && (isMultiSession || isSameAccOtherSession) && (
                      <span className="px-1 py-0.5 rounded bg-gradient-to-r from-amber-500 to-orange-500 text-white text-[9px] font-bold leading-none">
                        Sesi Lain
                      </span>
                    )}
                  </span>
                );
              })
            ) : (
              <span className="text-xs text-slate-500 italic">
                {presenceLoading ? 'Memeriksa akun yang sedang aktif...' : 'Belum ada akun aktif terdeteksi.'}
              </span>
            )}
          </div>
        </div>

        {presenceExpanded && (
          <div className="p-3.5 space-y-2.5 bg-white">
            <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
              <div className="inline-flex items-center gap-1 bg-slate-100/90 border border-slate-200/80 p-1 rounded-xl self-start">
                <button
                  type="button"
                  onClick={() => setPresenceTab('all')}
                  className={`px-2.5 py-1 rounded-lg text-xs font-semibold transition-all cursor-pointer whitespace-nowrap shrink-0 ${
                    presenceTab === 'all'
                      ? 'bg-gradient-to-r from-emerald-500 to-teal-600 text-white shadow-xs'
                      : 'text-slate-600 hover:text-emerald-700 hover:bg-white/70'
                  }`}
                >
                  Semua ({totalActiveCount})
                </button>
                <button
                  type="button"
                  onClick={() => setPresenceTab('staff')}
                  className={`px-2.5 py-1 rounded-lg text-xs font-semibold transition-all cursor-pointer whitespace-nowrap shrink-0 ${
                    presenceTab === 'staff'
                      ? 'bg-gradient-to-r from-indigo-500 to-violet-600 text-white shadow-xs'
                      : 'text-slate-600 hover:text-indigo-700 hover:bg-white/70'
                  }`}
                >
                  Pengajar &amp; Admin ({activeStaffCount})
                </button>
                <button
                  type="button"
                  onClick={() => setPresenceTab('student')}
                  className={`px-2.5 py-1 rounded-lg text-xs font-semibold transition-all cursor-pointer whitespace-nowrap shrink-0 ${
                    presenceTab === 'student'
                      ? 'bg-gradient-to-r from-teal-500 to-cyan-600 text-white shadow-xs'
                      : 'text-slate-600 hover:text-teal-700 hover:bg-white/70'
                  }`}
                >
                  Peserta Didik ({activeStudentCount})
                </button>
              </div>

              {(allActiveAccounts.length >= 4 || presenceSearch.trim() !== '') && (
                <div className="relative sm:w-64">
                  <Search className="w-3.5 h-3.5 text-emerald-500 absolute left-2.5 top-1/2 -translate-y-1/2 pointer-events-none" />
                  <input
                    type="text"
                    value={presenceSearch}
                    onChange={(e) => setPresenceSearch(e.target.value)}
                    placeholder="Cari nama, peran, kelas, menu..."
                    aria-label="Cari akun sedang aktif"
                    className="w-full pl-8 pr-7 py-1.5 text-xs bg-emerald-50/40 border border-emerald-200/80 rounded-lg focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:bg-white text-slate-800 placeholder:text-slate-400"
                  />
                  {presenceSearch && (
                    <button
                      type="button"
                      onClick={() => setPresenceSearch('')}
                      aria-label="Bersihkan pencarian akun aktif"
                      className="absolute right-2 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 cursor-pointer"
                    >
                      <X className="w-3.5 h-3.5" />
                    </button>
                  )}
                </div>
              )}
            </div>

            {filteredActiveAccounts.length > 0 ? (
              <div className="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-2.5 max-h-72 overflow-y-auto pr-1">
                {filteredActiveAccounts.map((entry, idx) => {
                  const key = getPresenceEntryKey(entry);
                  const sessionCount = accountSessionCountMap.get(getPresenceAccountKey(entry)) || 1;
                  const isMultiSession = sessionCount > 1;
                  const isSelf = isSelfPresenceEntry(entry, currentUser, classes, presence?.clientIp);
                  const isSameAccOtherSession =
                    !isSelf && isSamePresenceAccount(entry, currentUser, classes);
                  const isNew = !isSelf && newlyJoinedKeySet.has(key);
                  const isStaff = entry.portal === 'staff';
                  const roleTag = formatPresenceRoleLabel(entry.role);
                  const loginClock = formatClockTime(entry.loggedInAt);
                  const seenText = formatRelativeSeen(entry.lastSeenAt);
                  const loginTs = entry.loggedInAt ? Date.parse(entry.loggedInAt) : NaN;
                  const sessionActiveSec =
                    !Number.isNaN(loginTs) && loginTs > 0
                      ? Math.max(0, Math.floor((Date.now() - loginTs) / 1000))
                      : null;
                  const keteranganText = isSelf
                    ? 'Sesi aktif Anda saat ini'
                    : isSameAccOtherSession
                    ? 'Akun aktif di sesi/perangkat lain'
                    : isNew
                    ? 'Baru saja masuk dan aktif'
                    : isStaff
                    ? 'Sedang aktif di portal pengajar/admin'
                    : 'Sedang aktif di portal siswa';

                  return (
                    <div
                      key={`dash-active-${key}-${idx}`}
                      className={`rounded-xl border p-2.5 flex items-start justify-between gap-2 transition-all hover:shadow-xs ${
                        isSelf
                          ? 'bg-gradient-to-br from-indigo-50/90 via-white to-violet-50/70 border-indigo-200'
                          : isMultiSession || isSameAccOtherSession
                          ? 'bg-gradient-to-br from-amber-50/90 via-white to-orange-50/70 border-amber-300'
                          : isNew
                          ? 'bg-gradient-to-br from-emerald-50/95 via-white to-lime-50/70 border-emerald-300'
                          : isStaff
                          ? 'bg-gradient-to-br from-sky-50/50 via-white to-indigo-50/40 border-sky-200/80 hover:border-indigo-300'
                          : 'bg-gradient-to-br from-teal-50/50 via-white to-cyan-50/40 border-teal-200/80 hover:border-teal-300'
                      }`}
                    >
                      <div className="flex items-start gap-2.5 min-w-0">
                        <div
                          className={`relative w-8 h-8 rounded-lg flex items-center justify-center shrink-0 text-white shadow-xs ${
                            isSelf
                              ? 'bg-gradient-to-br from-indigo-500 to-violet-600'
                              : isMultiSession || isSameAccOtherSession
                              ? 'bg-gradient-to-br from-amber-500 to-orange-500'
                              : isStaff
                              ? 'bg-gradient-to-br from-sky-500 to-indigo-600'
                              : 'bg-gradient-to-br from-teal-500 to-cyan-600'
                          }`}
                        >
                          {isStaff ? (
                            <ShieldCheck className="w-4 h-4" />
                          ) : (
                            <GraduationCap className="w-4 h-4" />
                          )}
                          <span className="absolute -bottom-0.5 -right-0.5 w-2.5 h-2.5 rounded-full bg-emerald-400 border-2 border-white" />
                        </div>
                        <div className="min-w-0">
                          <div className="flex flex-wrap items-center gap-1">
                            <span className="text-xs font-bold text-slate-900 truncate max-w-[138px]">
                              {entry.name}
                            </span>
                            {isSelf && (
                              <span className="px-1.5 py-0.5 rounded bg-gradient-to-r from-indigo-600 to-violet-600 text-white text-[9px] font-bold leading-none">
                                Anda
                              </span>
                            )}
                            {!isSelf && (isMultiSession || isSameAccOtherSession) && (
                              <span className="px-1.5 py-0.5 rounded bg-gradient-to-r from-amber-500 to-orange-500 text-white text-[9px] font-bold leading-none">
                                Sesi Lain
                              </span>
                            )}
                            {isNew && (
                              <span className="px-1.5 py-0.5 rounded bg-gradient-to-r from-emerald-500 to-teal-500 text-white text-[9px] font-bold leading-none">
                                Baru
                              </span>
                            )}
                          </div>
                          <div className="text-[11px] text-slate-600 truncate mt-0.5">
                            Menu:{' '}
                            <span className="font-semibold text-slate-800">
                              {entry.activeMenuLabel || 'Dashboard'}
                            </span>
                          </div>
                          <div className="flex flex-wrap items-center gap-1 text-[10px] mt-1">
                            <span className="font-medium text-slate-700 bg-white/95 border border-slate-200/90 px-1.5 py-0.5 rounded">
                              Ket: {keteranganText}
                            </span>
                            {isMultiSession && (
                              <span className="text-[9px] font-bold text-amber-800 bg-amber-100 px-1.5 py-0.5 rounded border border-amber-200">
                                {sessionCount} Sesi Aktif
                              </span>
                            )}
                          </div>
                          <div className="flex flex-wrap items-center gap-1 text-[10px] text-slate-500 mt-1 font-mono tabular-nums">
                            <Clock className="w-3 h-3 shrink-0 text-emerald-600" />
                            <span className="font-sans">{seenText}</span>
                            {loginClock && <span>· Login {loginClock}</span>}
                            {sessionActiveSec !== null && (
                              <span className="font-semibold text-emerald-700 font-sans">
                                · Aktif {formatDurationIndo(sessionActiveSec)}
                              </span>
                            )}
                          </div>
                        </div>
                      </div>

                      <div className="flex flex-col items-end gap-1 shrink-0">
                        <span
                          className={`px-2 py-0.5 rounded-md text-[10px] font-bold border whitespace-nowrap ${
                            isStaff
                              ? 'bg-indigo-50 text-indigo-700 border-indigo-200'
                              : 'bg-teal-50 text-teal-700 border-teal-200'
                          }`}
                        >
                          {roleTag}
                        </span>
                        {entry.className && (
                          <span className="px-1.5 py-0.5 rounded bg-slate-100 text-slate-700 text-[10px] font-mono border border-slate-200/80 whitespace-nowrap">
                            {entry.className}
                          </span>
                        )}
                      </div>
                    </div>
                  );
                })}
              </div>
            ) : (
              <div className="py-5 text-center text-xs text-slate-500 bg-gradient-to-r from-slate-50 via-emerald-50/30 to-slate-50 rounded-xl border border-dashed border-slate-200">
                {presenceSearch.trim()
                  ? 'Tidak ada akun aktif yang cocok dengan pencarian.'
                  : 'Belum ada pengguna yang aktif pada kategori ini.'}
              </div>
            )}
          </div>
        )}
      </section>

      {/* Bagian 2: Riwayat Harian Login & Lama Aktif */}
      <section
        aria-label="Riwayat Harian Login dan Lama Aktif"
        className="bg-white border border-indigo-200/90 rounded-2xl overflow-hidden shadow-sm shadow-indigo-500/5"
      >
        <div className="h-1 bg-gradient-to-r from-indigo-500 via-violet-500 to-fuchsia-500" />
        <div className="px-4 py-3 bg-gradient-to-r from-indigo-600 via-violet-600 to-purple-600 text-white flex flex-col xl:flex-row xl:items-center justify-between gap-2.5">
          <div className="flex items-center gap-3 min-w-0">
            <div className="w-9 h-9 rounded-xl bg-white/20 border border-white/30 backdrop-blur-xs flex items-center justify-center shrink-0 shadow-xs">
              <History className="w-4 h-4 text-white" />
            </div>
            <div className="min-w-0">
              <div className="flex flex-wrap items-center gap-2">
                <h2 className="text-sm sm:text-[15px] font-bold tracking-tight text-white">
                  Riwayat Harian Login &amp; Lama Aktif
                </h2>
                <span className="inline-flex items-center px-2 py-0.5 rounded-md bg-white/20 border border-white/30 text-[11px] font-bold text-white whitespace-nowrap shrink-0">
                  {isViewingToday ? 'Hari Ini' : 'Arsip Harian'}
                </span>
              </div>
              <p className="text-[11px] sm:text-xs text-indigo-100 mt-0.5 truncate">
                {formatIndoDateShort(selectedDate)} · Catatan akun yang telah login beserta total lama waktu aktifnya
              </p>
            </div>
          </div>

          <div className="flex flex-wrap items-center gap-1.5 shrink-0">
            <div className="inline-flex items-center gap-1.5 bg-white border border-white/60 rounded-lg px-2 py-1 shadow-xs">
              <Calendar className="w-3.5 h-3.5 text-indigo-600 shrink-0" />
              <input
                type="date"
                value={selectedDate}
                max={todayStr}
                onChange={(e) => {
                  if (e.target.value) setSelectedDate(e.target.value);
                }}
                aria-label="Pilih tanggal riwayat login"
                className="text-xs font-semibold text-slate-800 bg-transparent focus:outline-none cursor-pointer font-mono tabular-nums"
              />
            </div>

            {availableDates.length > 1 && (
              <select
                value={selectedDate}
                onChange={(e) => setSelectedDate(e.target.value)}
                aria-label="Pilih tanggal tersedia"
                className="text-xs font-semibold text-slate-800 bg-white border border-white/60 rounded-lg px-2 py-1 shadow-xs focus:outline-none focus:ring-2 focus:ring-amber-300 cursor-pointer"
              >
                {availableDates.map((d) => (
                  <option key={d} value={d}>
                    {d === todayStr ? `${d} (Hari Ini)` : d}
                  </option>
                ))}
              </select>
            )}

            {!isViewingToday && (
              <button
                type="button"
                onClick={() => setSelectedDate(todayStr)}
                className="px-2.5 py-1.5 text-xs font-bold text-amber-950 bg-amber-300 hover:bg-amber-200 rounded-lg transition-colors cursor-pointer whitespace-nowrap shrink-0 shadow-xs"
              >
                Hari Ini
              </button>
            )}

            <button
              type="button"
              onClick={() => void loadHistory(selectedDate)}
              disabled={historyLoading || deletingHistory}
              aria-label="Muat ulang riwayat harian"
              className="inline-flex items-center gap-1.5 px-2.5 py-1.5 text-xs font-semibold text-white bg-white/20 hover:bg-white/30 border border-white/30 rounded-lg transition-colors cursor-pointer disabled:opacity-60 whitespace-nowrap shrink-0"
            >
              <RefreshCw className={`w-3.5 h-3.5 ${historyLoading ? 'animate-spin' : ''}`} />
              <span>Perbarui</span>
            </button>

            {historyEntries.length > 0 && (
              <button
                type="button"
                onClick={() => setDeleteTarget({})}
                disabled={historyLoading || deletingHistory}
                aria-label="Hapus seluruh riwayat pada tanggal ini"
                className="inline-flex items-center gap-1.5 px-2.5 py-1.5 text-xs font-bold text-white bg-rose-500 hover:bg-rose-600 rounded-lg transition-colors cursor-pointer disabled:opacity-60 whitespace-nowrap shrink-0 shadow-xs"
              >
                <Trash2 className="w-3.5 h-3.5" />
                <span>Hapus Riwayat</span>
              </button>
            )}
          </div>
        </div>

        {/* Ringkasan Angka Harian — Kartu KPI Berwarna */}
        <div className="px-4 py-3 bg-gradient-to-b from-indigo-50/55 via-slate-50/40 to-white border-b border-indigo-100/80 grid grid-cols-2 lg:grid-cols-4 gap-2.5">
          <div className="bg-gradient-to-br from-indigo-50 via-white to-blue-50/80 border border-indigo-200/80 rounded-xl px-3 py-2.5 flex items-center gap-2.5 shadow-2xs">
            <div className="w-9 h-9 rounded-xl bg-gradient-to-br from-indigo-500 to-blue-600 text-white flex items-center justify-center shrink-0 shadow-xs">
              <Users className="w-4 h-4" />
            </div>
            <div className="min-w-0">
              <div className="text-[11px] font-semibold text-indigo-700 truncate">
                Sudah Login Hari Ini
              </div>
              <div className="text-lg font-extrabold text-indigo-950 font-mono tabular-nums leading-tight mt-0.5">
                {historyData?.summary.totalAccounts ?? 0}{' '}
                <span className="text-[11px] font-semibold text-indigo-600/80 font-sans">akun</span>
              </div>
            </div>
          </div>

          <div className="bg-gradient-to-br from-emerald-50 via-white to-teal-50/80 border border-emerald-200/80 rounded-xl px-3 py-2.5 flex items-center gap-2.5 shadow-2xs">
            <div className="w-9 h-9 rounded-xl bg-gradient-to-br from-emerald-500 to-teal-600 text-white flex items-center justify-center shrink-0 shadow-xs">
              <UserCheck className="w-4 h-4" />
            </div>
            <div className="min-w-0">
              <div className="text-[11px] font-semibold text-emerald-700 truncate">
                Sedang Aktif Saat Ini
              </div>
              <div className="text-lg font-extrabold text-emerald-800 font-mono tabular-nums leading-tight mt-0.5">
                {historyData?.summary.currentlyOnline ?? 0}{' '}
                <span className="text-[11px] font-semibold text-emerald-600/80 font-sans">akun</span>
              </div>
            </div>
          </div>

          <div className="bg-gradient-to-br from-sky-50 via-white to-cyan-50/80 border border-sky-200/80 rounded-xl px-3 py-2.5 flex items-center gap-2.5 shadow-2xs">
            <div className="w-9 h-9 rounded-xl bg-gradient-to-br from-sky-500 to-cyan-600 text-white flex items-center justify-center shrink-0 shadow-xs">
              <ShieldCheck className="w-4 h-4" />
            </div>
            <div className="min-w-0">
              <div className="text-[11px] font-semibold text-sky-700 truncate">
                Pengajar &amp; Admin / Siswa
              </div>
              <div className="text-lg font-extrabold text-sky-950 font-mono tabular-nums leading-tight mt-0.5">
                {historyData?.summary.staffCount ?? 0}{' '}
                <span className="text-xs font-medium text-slate-400">/</span>{' '}
                <span className="text-teal-700">{historyData?.summary.studentCount ?? 0}</span>
              </div>
            </div>
          </div>

          <div className="bg-gradient-to-br from-violet-50 via-white to-fuchsia-50/80 border border-violet-200/80 rounded-xl px-3 py-2.5 flex items-center gap-2.5 shadow-2xs">
            <div className="w-9 h-9 rounded-xl bg-gradient-to-br from-violet-500 to-fuchsia-600 text-white flex items-center justify-center shrink-0 shadow-xs">
              <Clock className="w-4 h-4" />
            </div>
            <div className="min-w-0">
              <div className="text-[11px] font-semibold text-violet-700 truncate">
                Total Waktu Aktif
              </div>
              <div
                className="text-sm sm:text-[15px] font-extrabold text-violet-900 truncate leading-tight mt-0.5 font-mono tabular-nums"
                title={formatDurationIndo(historyData?.summary.totalActiveSeconds ?? 0)}
              >
                {formatDurationIndo(historyData?.summary.totalActiveSeconds ?? 0)}
              </div>
            </div>
          </div>
        </div>

        {/* Filter & Pencarian Riwayat */}
        <div className="p-3.5 space-y-2.5">
          <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
            <div className="inline-flex items-center gap-1 bg-slate-100/90 border border-slate-200/80 p-1 rounded-xl self-start">
              <button
                type="button"
                onClick={() => setHistoryTab('all')}
                className={`px-2.5 py-1 rounded-lg text-xs font-semibold transition-all cursor-pointer whitespace-nowrap shrink-0 ${
                  historyTab === 'all'
                    ? 'bg-gradient-to-r from-indigo-600 to-violet-600 text-white shadow-xs'
                    : 'text-slate-600 hover:text-indigo-700 hover:bg-white/70'
                }`}
              >
                Semua ({historyEntries.length})
              </button>
              <button
                type="button"
                onClick={() => setHistoryTab('staff')}
                className={`px-2.5 py-1 rounded-lg text-xs font-semibold transition-all cursor-pointer whitespace-nowrap shrink-0 ${
                  historyTab === 'staff'
                    ? 'bg-gradient-to-r from-sky-500 to-indigo-600 text-white shadow-xs'
                    : 'text-slate-600 hover:text-sky-700 hover:bg-white/70'
                }`}
              >
                Pengajar &amp; Admin ({historyStaffCount})
              </button>
              <button
                type="button"
                onClick={() => setHistoryTab('student')}
                className={`px-2.5 py-1 rounded-lg text-xs font-semibold transition-all cursor-pointer whitespace-nowrap shrink-0 ${
                  historyTab === 'student'
                    ? 'bg-gradient-to-r from-teal-500 to-cyan-600 text-white shadow-xs'
                    : 'text-slate-600 hover:text-teal-700 hover:bg-white/70'
                }`}
              >
                Peserta Didik ({historyStudentCount})
              </button>
            </div>

            <div className="relative sm:w-72">
              <Search className="w-3.5 h-3.5 text-indigo-500 absolute left-2.5 top-1/2 -translate-y-1/2 pointer-events-none" />
              <input
                type="text"
                value={historySearch}
                onChange={(e) => setHistorySearch(e.target.value)}
                placeholder="Cari nama, username, peran, kelas..."
                aria-label="Cari riwayat login harian"
                className="w-full pl-8 pr-7 py-1.5 text-xs bg-indigo-50/40 border border-indigo-200/80 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:bg-white text-slate-800 placeholder:text-slate-400"
              />
              {historySearch && (
                <button
                  type="button"
                  onClick={() => setHistorySearch('')}
                  aria-label="Bersihkan pencarian riwayat"
                  className="absolute right-2 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 cursor-pointer"
                >
                  <X className="w-3.5 h-3.5" />
                </button>
              )}
            </div>
          </div>

          {historyError && (
            <div className="px-3 py-2 rounded-xl bg-rose-50 border border-rose-200 text-xs font-medium text-rose-700">
              {historyError}
            </div>
          )}

          {filteredHistoryEntries.length > 0 ? (
            <div className="space-y-1.5">
              <div className="overflow-x-auto overflow-y-auto overscroll-contain portal-online-scroll max-h-[540px] border border-indigo-200/75 rounded-xl">
                <table className="w-full text-left border-collapse text-xs">
                  <thead className="sticky top-0 z-10 shadow-[0_1px_0_0_rgba(199,210,254,0.85)]">
                    <tr className="bg-gradient-to-r from-indigo-50 via-violet-50 to-sky-50 text-[11px] font-bold text-indigo-900 uppercase tracking-wider">
                      <th className="py-2.5 px-3 bg-indigo-50/95">Akun &amp; Peran</th>
                      <th className="py-2.5 px-3 bg-indigo-50/95">Status</th>
                      <th className="py-2.5 px-3 bg-violet-50/95">Waktu Login</th>
                      <th className="py-2.5 px-3 bg-violet-50/95">Lama Aktif</th>
                      <th className="py-2.5 px-3 bg-sky-50/95">Keterangan Waktu</th>
                      <th className="py-2.5 px-3 text-right bg-sky-50/95">Aksi</th>
                    </tr>
                  </thead>
                  <tbody className="divide-y divide-slate-100">
                  {filteredHistoryEntries.map((item) => {
                    const isStaff = item.portal === 'staff';
                    const roleTag = formatPresenceRoleLabel(item.role);
                    const firstClock = formatClockTime(item.firstLoginAt) || '-';
                    const lastClock = formatClockTime(item.lastSeenAt) || '-';
                    const durationText = formatDurationIndo(item.activeSeconds);
                    const timeNote = item.isOnline
                      ? `Sedang aktif selama ${durationText} (masuk pukul ${firstClock} WIB${
                          item.loginCount > 1 ? `, ${item.loginCount}x login` : ''
                        })`
                      : `Telah aktif selama ${durationText} (masuk ${firstClock} WIB – terakhir ${lastClock} WIB${
                          item.loginCount > 1 ? `, ${item.loginCount}x login` : ''
                        })`;

                    return (
                      <tr
                        key={`${item.date}-${item.accountKey}`}
                        className={`transition-colors ${
                          item.isOnline
                            ? 'bg-emerald-50/45 hover:bg-emerald-50/85'
                            : 'hover:bg-indigo-50/35'
                        }`}
                      >
                        <td className="py-2 px-3 align-top">
                          <div className="flex items-start gap-2">
                            <div
                              className={`relative w-7 h-7 rounded-lg flex items-center justify-center shrink-0 mt-0.5 text-white shadow-2xs ${
                                isStaff
                                  ? 'bg-gradient-to-br from-sky-500 to-indigo-600'
                                  : 'bg-gradient-to-br from-teal-500 to-cyan-600'
                              }`}
                            >
                              {isStaff ? (
                                <ShieldCheck className="w-3.5 h-3.5" />
                              ) : (
                                <GraduationCap className="w-3.5 h-3.5" />
                              )}
                              {item.isOnline && (
                                <span className="absolute -bottom-0.5 -right-0.5 w-2 h-2 rounded-full bg-emerald-400 border border-white" />
                              )}
                            </div>
                            <div className="min-w-0">
                              <div className="font-bold text-slate-900 truncate max-w-[200px]">
                                {item.name}
                              </div>
                              <div className="flex flex-wrap items-center gap-1 mt-0.5">
                                <span
                                  className={`px-1.5 py-0.5 rounded text-[10px] font-bold border leading-none ${
                                    isStaff
                                      ? 'bg-indigo-50 text-indigo-700 border-indigo-200'
                                      : 'bg-teal-50 text-teal-700 border-teal-200'
                                  }`}
                                >
                                  {roleTag}
                                </span>
                                {item.className && (
                                  <span className="px-1.5 py-0.5 rounded bg-sky-50 text-sky-700 border border-sky-200/80 text-[10px] font-mono leading-none">
                                    {item.className}
                                  </span>
                                )}
                                {item.username && (
                                  <span className="text-[10px] text-slate-500 font-mono">
                                    @{item.username}
                                  </span>
                                )}
                              </div>
                            </div>
                          </div>
                        </td>

                        <td className="py-2 px-3 align-top whitespace-nowrap">
                          {item.isOnline ? (
                            <span className="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-md bg-gradient-to-r from-emerald-500 to-teal-500 text-white text-[10px] font-bold shadow-2xs">
                              <span className="w-1.5 h-1.5 rounded-full bg-lime-200 animate-pulse" />
                              Sedang Aktif
                            </span>
                          ) : (
                            <span className="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-md bg-slate-100 text-slate-600 border border-slate-200 text-[10px] font-semibold">
                              <span className="w-1.5 h-1.5 rounded-full bg-slate-400" />
                              Sudah Keluar
                            </span>
                          )}
                          {item.lastMenuLabel && (
                            <div className="text-[10px] text-slate-500 mt-1 truncate max-w-[140px]">
                              Menu: <span className="font-medium text-slate-700">{item.lastMenuLabel}</span>
                            </div>
                          )}
                        </td>

                        <td className="py-2 px-3 align-top whitespace-nowrap font-mono tabular-nums text-[11px] text-slate-700">
                          <div className="flex items-center gap-1">
                            <span className="w-1.5 h-1.5 rounded-full bg-emerald-500 shrink-0" />
                            <span>Masuk: {firstClock}</span>
                          </div>
                          <div className="flex items-center gap-1 text-slate-500 mt-0.5">
                            <span
                              className={`w-1.5 h-1.5 rounded-full shrink-0 ${
                                item.isOnline ? 'bg-teal-400 animate-pulse' : 'bg-slate-300'
                              }`}
                            />
                            <span>{item.isOnline ? 'Aktif sekarang' : `Keluar: ${lastClock}`}</span>
                          </div>
                        </td>

                        <td className="py-2 px-3 align-top whitespace-nowrap">
                          <div className="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-lg bg-gradient-to-r from-violet-50 to-indigo-50 border border-violet-200 text-indigo-800 font-bold text-[11px] font-mono tabular-nums">
                            <Clock className="w-3 h-3 shrink-0 text-violet-600" />
                            <span>{durationText}</span>
                          </div>
                          <div className="text-[10px] text-slate-500 mt-0.5 font-medium">
                            {item.loginCount}x sesi login
                          </div>
                        </td>

                        <td className="py-2 px-3 align-top text-slate-700 min-w-[220px]">
                          <p className="text-[11px] leading-snug">{timeNote}</p>
                        </td>

                        <td className="py-2 px-3 align-top text-right whitespace-nowrap">
                          <button
                            type="button"
                            onClick={() =>
                              setDeleteTarget({
                                accountKey: item.accountKey,
                                name: item.name,
                              })
                            }
                            disabled={deletingHistory}
                            aria-label={`Hapus riwayat ${item.name}`}
                            className="inline-flex items-center gap-1 px-2 py-1 rounded-lg text-[11px] font-bold text-rose-700 bg-rose-50 hover:bg-rose-500 hover:text-white border border-rose-200 hover:border-rose-500 transition-all cursor-pointer disabled:opacity-60 whitespace-nowrap"
                          >
                            <Trash2 className="w-3 h-3 shrink-0" />
                            <span>Hapus</span>
                          </button>
                        </td>
                      </tr>
                    );
                  })}
                  </tbody>
                </table>
              </div>
              {filteredHistoryEntries.length > 10 && (
                <div className="flex items-center justify-between gap-2 px-1 text-[11px] text-slate-500">
                  <span className="tabular-nums">
                    Menampilkan <strong className="text-indigo-700">{filteredHistoryEntries.length}</strong> akun pada tabel
                  </span>
                  <span>Gulir tabel ke bawah untuk melihat akun lainnya</span>
                </div>
              )}
            </div>
          ) : (
            <div className="py-7 text-center text-xs text-slate-500 bg-gradient-to-r from-indigo-50/40 via-slate-50/60 to-violet-50/40 rounded-xl border border-dashed border-indigo-200/80">
              {historyLoading
                ? 'Memuat riwayat login harian...'
                : historySearch.trim()
                ? 'Tidak ada catatan login yang cocok dengan pencarian pada tanggal ini.'
                : 'Belum ada catatan akun yang login pada tanggal ini.'}
            </div>
          )}
        </div>
      </section>

      {deleteTarget !== null && (
        <div
          role="dialog"
          aria-modal="true"
          aria-labelledby="history-delete-modal-title"
          className="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-xs"
        >
          <div className="w-full max-w-md bg-white border border-rose-200/80 rounded-2xl shadow-xl overflow-hidden">
            <div className="h-1 bg-gradient-to-r from-rose-500 via-pink-500 to-orange-500" />
            <div className="px-4 py-3.5 bg-gradient-to-r from-rose-50/90 via-white to-orange-50/50 border-b border-rose-100 flex items-start gap-3">
              <span className="p-2 rounded-xl bg-gradient-to-br from-rose-500 to-pink-600 text-white shrink-0 shadow-xs">
                <Trash2 className="w-4 h-4" />
              </span>
              <div className="min-w-0">
                <h3 id="history-delete-modal-title" className="text-sm font-bold text-slate-900">
                  {deleteTarget.accountKey
                    ? 'Hapus Riwayat Login Akun?'
                    : 'Hapus Semua Riwayat Tanggal Ini?'}
                </h3>
                <p className="text-xs text-slate-600 mt-1 leading-relaxed">
                  {deleteTarget.accountKey
                    ? `Catatan riwayat login untuk "${deleteTarget.name || 'akun ini'}" pada tanggal ${formatIndoDateShort(
                        selectedDate
                      )} akan dihapus permanen.`
                    : `Seluruh ${historyEntries.length} catatan riwayat login pada tanggal ${formatIndoDateShort(
                        selectedDate
                      )} akan dihapus permanen.`}
                </p>
              </div>
            </div>
            <div className="px-4 py-2.5 bg-slate-50/75 flex items-center justify-end gap-2">
              <button
                type="button"
                onClick={() => setDeleteTarget(null)}
                disabled={deletingHistory}
                className="px-3 py-1.5 text-xs font-semibold text-slate-700 bg-white hover:bg-slate-100 border border-slate-200 rounded-lg transition-colors cursor-pointer disabled:opacity-60 whitespace-nowrap"
              >
                Batal
              </button>
              <button
                type="button"
                onClick={() => void handleConfirmDeleteHistory()}
                disabled={deletingHistory}
                className="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-bold text-white bg-gradient-to-r from-rose-500 to-pink-600 hover:from-rose-600 hover:to-pink-700 rounded-lg transition-all cursor-pointer disabled:opacity-60 shadow-xs whitespace-nowrap"
              >
                <Trash2 className="w-3.5 h-3.5" />
                <span>{deletingHistory ? 'Menghapus...' : 'Ya, Hapus'}</span>
              </button>
            </div>
          </div>
        </div>
      )}
    </div>
  );
}
