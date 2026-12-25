/**
 * @license
 * SPDX-License-Identifier: Apache-2.0
 */
import React, { useCallback, useEffect, useRef, useState } from 'react';
import type { AuthSession, Cbt2Database } from './types/cbt2';
import { apiFetch, getAuthToken, getCbt2TabSessionId, setAuthToken, setCbt2UserContext } from './lib/api';
import { PortalShell } from './components/PortalShell';
import { DashboardView } from './components/views/DashboardView';
import { DataUmumView } from './components/views/DataUmumView';
import { ELearningView } from './components/views/ELearningView';
import { CbtAdminView } from './components/views/CbtAdminView';
import { SiswaCbtView } from './components/views/SiswaCbtView';
import { RaporView } from './components/views/RaporView';
import { SettingsAdminView } from './components/views/SettingsAdminView';
import type { StsReportSettings, UserAccount, UserRole } from '../types';

const DATA_UMUM_ROUTES = new Set([
  'datatahun',
  'datamapel',
  'datajurusan',
  'datasiswa',
  'datakelas',
  'dataekstra',
  'dataguru',
]);

const ELEARNING_ROUTES = new Set([
  'pengumuman',
  'guruview',
  'kelasjadwal',
  'siswa/jadwal',
  'kelasmateri/materi',
  'kelasmateri/tugas',
  'siswa/materi',
  'siswa/tugas',
  'kelasmaterijadwal',
  'kelasstatus',
  'kelasabsensiharian',
  'kelasabsensibulanan',
  'siswa/absensi',
  'kelasnilai',
  'walisiswa',
  'walistruktur',
  'walicatatan',
  'kelascatatan',
  'siswa/catatan',
  'catatan-guru-wali',
]);

const CBT_ADMIN_ROUTES = new Set([
  'cbtjenis',
  'cbtsesi',
  'cbtruang',
  'cbtsesisiswa',
  'cbtnomorpeserta',
  'cbtbanksoal',
  'cbtjadwal',
  'cbtalokasi',
  'cbtpengawas',
  'cbttoken',
  'cbtcetak',
  'cbtstatus',
  'cbtnilai',
  'cbtanalisis',
  'cbtrekap',
  'cbtphp',
]);

const SISWA_CBT_ROUTES = new Set(['siswa/cbt', 'siswa/nilai']);

const RAPOR_ROUTES = new Set([
  'rapor',
  'rapor/raporkkm',
  'rapor/raporkikd',
  'rapor/rapornilai',
  'rapor/rapornilaiguru',
  'rapor/raporsikap',
  'rapor/raporprestasi',
  'rapor/raporcatatan',
  'rapor/cetak',
  'bukurapor',
  'dataalumni',
]);

const SETTINGS_ROUTES = new Set([
  'settings',
  'useradmin',
  'userguru',
  'usersiswa',
  'dbmanager',
]);

interface UjianCbt2AppProps {
  role?: UserRole;
  user?: Pick<UserAccount, 'id' | 'username' | 'name' | 'role' | 'studentId' | 'classId'>;
  activeAcademicYear?: string;
  activeSemester?: string;
  stsSettings?: StsReportSettings;
  loginLogoUrl?: string;
  route?: string;
  onRouteChange?: (route: string) => void;
  onExit?: () => void;
  onLogout?: () => void;
  onExamActiveChange?: (active: boolean) => void;
}

export function UjianCbt2App({
  role = 'admin',
  user,
  activeAcademicYear,
  activeSemester,
  stsSettings,
  loginLogoUrl,
  route,
  onRouteChange,
  onExit,
  onLogout,
  onExamActiveChange,
}: UjianCbt2AppProps) {
  const [session, setSession] = useState<AuthSession | null>(null);
  const [db, setDb] = useState<Cbt2Database | null>(null);
  const [internalRoute, setInternalRoute] = useState<string>(route || 'dashboard');
  const [cbtMode, setCbtMode] = useState<boolean>(false);
  const [booting, setBooting] = useState<boolean>(true);
  const [bootError, setBootError] = useState<string | null>(null);
  const onExamActiveChangeRef = useRef(onExamActiveChange);
  onExamActiveChangeRef.current = onExamActiveChange;

  const effectiveRole: UserRole = user?.role ?? role;
  const isClassAccount =
    (effectiveRole === 'siswa' && !user?.studentId) ||
    effectiveRole === 'sekretaris';
  const activeRoute = isClassAccount ? 'dashboard' : (internalRoute || route || 'dashboard');
  const handleNavigateRoute = useCallback(
    (nextRoute: string) => {
      const targetRoute = isClassAccount ? 'dashboard' : nextRoute;
      setInternalRoute(targetRoute);
      onRouteChange?.(targetRoute);
    },
    [isClassAccount, onRouteChange]
  );

  useEffect(() => {
    if (isClassAccount) {
      setInternalRoute('dashboard');
    } else if (route) {
      setInternalRoute(route);
    }
  }, [isClassAccount, route]);
  const accountLabel = user?.name || user?.username;
  const mappedRole: 'admin' | 'guru' | 'siswa' =
    effectiveRole === 'siswa' ? 'siswa' : effectiveRole === 'admin' ? 'admin' : 'guru';
  const usernameHint = user?.username;
  const studentIdHint = user?.studentId;

  const loadBootstrap = useCallback(async () => {
    const data = await apiFetch<Cbt2Database>('/api/bootstrap');
    setDb(data);
    const storedMode = localStorage.getItem('cbt2.mode');
    if (storedMode !== null) {
      setCbtMode(storedMode === '1');
    } else if (data.setting.cbt_only !== undefined) {
      setCbtMode(data.setting.cbt_only === 1);
    }
  }, []);

  const bootAutoSession = useCallback(async () => {
    setBooting(true);
    setBootError(null);
    setCbt2UserContext({
      role: mappedRole,
      username: usernameHint,
      studentId: studentIdHint,
      isClassAccount,
    });
    try {
      let activeSession: AuthSession | null = null;
      const existingToken = getAuthToken();
      if (existingToken) {
        try {
          const me = await apiFetch<AuthSession>('/api/auth/me');
          const roleMatch = me && me.role === mappedRole;
          const usernameMatch =
            !usernameHint || me?.user?.username?.toLowerCase() === usernameHint.trim().toLowerCase();
          const studentMatch =
            !studentIdHint || me?.siswa?.uid === `uid-main-${studentIdHint}`;
          if (roleMatch && (mappedRole === 'siswa' ? (studentMatch || usernameMatch) : usernameMatch)) {
            activeSession = me;
          } else {
            setAuthToken(null);
          }
        } catch {
          setAuthToken(null);
        }
      }
      if (!activeSession) {
        const auto = await apiFetch<AuthSession>('/api/auth/auto', {
          method: 'POST',
          body: JSON.stringify({
            role: mappedRole,
            username: usernameHint,
            studentId: studentIdHint,
          }),
        });
        if (auto?.token) {
          setAuthToken(auto.token);
        }
        activeSession = auto;
      }
      setSession(activeSession);
      await loadBootstrap();
    } catch (err) {
      setBootError(err instanceof Error ? err.message : 'Gagal memuat sistem Ujian CBT 2.');
    } finally {
      setBooting(false);
    }
  }, [isClassAccount, loadBootstrap, mappedRole, studentIdHint, usernameHint]);

  useEffect(() => {
    void bootAutoSession();
  }, [bootAutoSession]);

  useEffect(() => {
    if (!session || booting) return;
    void loadBootstrap();
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [activeAcademicYear, activeSemester]);

  useEffect(() => {
    if (!session || booting || session.role !== 'siswa' || isClassAccount) return;
    const syncSchedules = () => {
      void loadBootstrap().catch(() => {
        // ignore transient refresh failure
      });
    };
    const intervalId = window.setInterval(syncSchedules, 15_000);
    window.addEventListener('focus', syncSchedules);
    return () => {
      window.clearInterval(intervalId);
      window.removeEventListener('focus', syncSchedules);
    };
  }, [session, booting, isClassAccount, loadBootstrap]);

  useEffect(() => {
    if (!session || session.role !== 'siswa' || isClassAccount) return;
    const studentId = session.siswa?.id_siswa;
    if (!studentId || typeof BroadcastChannel === 'undefined') return;
    const bc = new BroadcastChannel('cbt2_exam_channel');
    bc.postMessage({
      type: 'CBT2_TAB_OPENED',
      id_siswa: studentId,
      tabId: getCbt2TabSessionId(),
      ts: Date.now(),
    });
    return () => bc.close();
  }, [session, isClassAccount]);

  useEffect(() => {
    return () => {
      setAuthToken(null);
      onExamActiveChangeRef.current?.(false);
    };
  }, []);

  useEffect(() => {
    if (isClassAccount || !SISWA_CBT_ROUTES.has(activeRoute)) {
      onExamActiveChangeRef.current?.(false);
    }
  }, [activeRoute, isClassAccount]);

  const handleExit = () => {
    onExamActiveChangeRef.current?.(false);
    if (onExit) {
      onExit();
    } else {
      handleNavigateRoute('dashboard');
    }
  };

  const handleToggleCbtMode = async () => {
    const next = !cbtMode;
    setCbtMode(next);
    localStorage.setItem('cbt2.mode', next ? '1' : '0');
    if (session?.role === 'admin' && db) {
      try {
        await apiFetch('/api/settings', {
          method: 'POST',
          body: JSON.stringify({ ...db.setting, cbt_only: next ? 1 : 0 }),
        });
        await loadBootstrap();
      } catch {
        // ignore
      }
    }
  };

  if (booting) {
    return (
      <div className="min-h-[70vh] bg-slate-50 border border-slate-200 rounded-2xl flex items-center justify-center p-6">
        <div className="text-center space-y-3">
          <img
            src="/cbt2/img/cbt2.svg"
            alt="CBT2"
            className="w-12 h-12 mx-auto object-contain"
          />
          <div className="text-xs font-medium text-slate-600">Memuat sistem Ujian CBT 2...</div>
        </div>
      </div>
    );
  }

  if (bootError || !session || !db) {
    return (
      <div className="min-h-[60vh] bg-slate-50 border border-slate-200 rounded-2xl flex items-center justify-center p-6">
        <div className="text-center space-y-3 max-w-sm">
          <img
            src="/cbt2/img/cbt2.svg"
            alt="CBT2"
            className="w-12 h-12 mx-auto object-contain opacity-80"
          />
          <div className="text-sm font-semibold text-slate-900">Gagal Memuat Ujian CBT 2</div>
          <p className="text-xs text-slate-600">{bootError || 'Data belum tersedia.'}</p>
          <button
            type="button"
            onClick={() => void bootAutoSession()}
            className="px-4 py-2 text-xs font-semibold text-white bg-teal-700 hover:bg-teal-800 rounded-lg cursor-pointer"
          >
            Coba Lagi
          </button>
        </div>
      </div>
    );
  }

  const renderView = () => {
    if (!isClassAccount && DATA_UMUM_ROUTES.has(activeRoute)) {
      return <DataUmumView route={activeRoute} db={db} onRefresh={loadBootstrap} />;
    }
    if (!isClassAccount && ELEARNING_ROUTES.has(activeRoute)) {
      return <ELearningView route={activeRoute} session={session} db={db} onRefresh={loadBootstrap} />;
    }
    if (!isClassAccount && (CBT_ADMIN_ROUTES.has(activeRoute) || activeRoute.startsWith('cbtphp'))) {
      return (
        <CbtAdminView
          route={activeRoute}
          session={session}
          db={db}
          stsSettings={stsSettings}
          loginLogoUrl={loginLogoUrl}
          onRefresh={loadBootstrap}
          onNavigate={handleNavigateRoute}
        />
      );
    }
    if (!isClassAccount && SISWA_CBT_ROUTES.has(activeRoute)) {
      return (
        <SiswaCbtView
          route={activeRoute}
          session={session}
          db={db}
          onRefresh={loadBootstrap}
          isClassAccount={isClassAccount}
          accountLabel={accountLabel}
          onLogout={onLogout}
          onBackDashboard={() => handleNavigateRoute('dashboard')}
          onExamActiveChange={(locked) => onExamActiveChangeRef.current?.(locked)}
        />
      );
    }
    if (!isClassAccount && RAPOR_ROUTES.has(activeRoute)) {
      return <RaporView route={activeRoute} session={session} db={db} onRefresh={loadBootstrap} />;
    }
    if (!isClassAccount && SETTINGS_ROUTES.has(activeRoute)) {
      return <SettingsAdminView route={activeRoute} db={db} onRefresh={loadBootstrap} />;
    }
    return (
      <DashboardView
        session={session}
        db={db}
        onNavigate={handleNavigateRoute}
        onRefresh={loadBootstrap}
        isClassAccount={isClassAccount}
        accountLabel={accountLabel}
        onLogout={onLogout}
      />
    );
  };

  return (
    <PortalShell
      session={session}
      db={db}
      activeRoute={activeRoute}
      onNavigate={handleNavigateRoute}
      onLogout={handleExit}
      cbtMode={cbtMode}
      onToggleCbtMode={handleToggleCbtMode}
      isClassAccount={isClassAccount}
      hideSidebar
    >
      {renderView()}
    </PortalShell>
  );
}
export default UjianCbt2App;
