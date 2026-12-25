import { useCallback, useEffect, useRef, useState } from 'react';
import { Loader2, AlertTriangle } from 'lucide-react';
import { apiFetch } from './cbt/api.ts';
import { AdminPanel, type AdminTab } from './cbt/AdminPanel.tsx';
import { StudentPortal } from './cbt/StudentPortal.tsx';
import type { CbtAdmin, CbtSiswa, CbtUjian } from './cbt/types.ts';
import type { ClassRoom, MenuKey, Student, StsReportSettings, UserAccount } from '../types.ts';

interface UjianCbtViewProps {
  currentUser: UserAccount;
  students: Student[];
  classes: ClassRoom[];
  stsSettings?: StsReportSettings;
  loginLogoUrl?: string;
  activeAcademicYear?: string;
  activeMenuKey: MenuKey;
  onNavigate?: (menu: MenuKey) => void;
  onLogout?: () => void;
  onExamActiveChange?: (active: boolean) => void;
}

interface ActiveExamView extends CbtUjian {
  XNamaMapel?: string;
  XPaketSoal?: string;
  attemptStatus?: string;
}

interface AutoStudentResponse {
  student: CbtSiswa;
  activeExam: ActiveExamView | null;
  activeExams?: ActiveExamView[];
  attemptStatus: string;
  students: CbtSiswa[];
}

const MENU_TO_TAB: Record<string, AdminTab> = {
  'ujian-cbt': 'dashboard',
  'ujian-cbt-dashboard': 'dashboard',
  'ujian-cbt-upl-kelas': 'upl_kelas',
  'ujian-cbt-upl-mapel': 'upl_mapel',
  'ujian-cbt-upl-siswa': 'upl_siswa',
  'ujian-cbt-daftar-soal': 'daftar_soal',
  'ujian-cbt-upl-filesoal': 'upl_filesoal',
  'ujian-cbt-cetak-kartu': 'cetak_kartu',
  'ujian-cbt-cetak-absen': 'cetak_absen',
  'ujian-cbt-berita-acara': 'berita_acara',
  'ujian-cbt-hasil-peserta': 'hasil_peserta',
  'ujian-cbt-daftar-tesbaru': 'daftar_tesbaru',
  'ujian-cbt-daftar-peserta': 'daftar_peserta',
  'ujian-cbt-analisa': 'analisa',
};

const TAB_TO_MENU: Record<AdminTab, MenuKey> = {
  dashboard: 'ujian-cbt-dashboard',
  upl_kelas: 'ujian-cbt-upl-kelas',
  upl_mapel: 'ujian-cbt-upl-mapel',
  upl_siswa: 'ujian-cbt-upl-siswa',
  daftar_soal: 'ujian-cbt-daftar-soal',
  upl_filesoal: 'ujian-cbt-upl-filesoal',
  cetak_kartu: 'ujian-cbt-cetak-kartu',
  cetak_absen: 'ujian-cbt-cetak-absen',
  berita_acara: 'ujian-cbt-berita-acara',
  hasil_peserta: 'ujian-cbt-hasil-peserta',
  daftar_tesbaru: 'ujian-cbt-daftar-tesbaru',
  daftar_peserta: 'ujian-cbt-daftar-peserta',
  analisa: 'ujian-cbt-analisa',
};

export function UjianCbtView({
  currentUser,
  students,
  classes,
  stsSettings: propStsSettings,
  loginLogoUrl: propLoginLogoUrl,
  activeAcademicYear: propAcademicYear,
  activeMenuKey,
  onNavigate,
  onLogout,
  onExamActiveChange,
}: UjianCbtViewProps) {
  const isStudent = currentUser.role === 'siswa';
  const isClassAccount =
    (currentUser.role === 'siswa' && !currentUser.studentId) ||
    currentUser.role === 'sekretaris';
  const isStudentMode = isStudent || activeMenuKey === 'ujian-cbt-peserta';
  const currentAdminTab: AdminTab = MENU_TO_TAB[activeMenuKey] || 'dashboard';

  const [loading, setLoading] = useState(true);
  const [error, setError] = useState('');

  const [school, setSchool] = useState<CbtAdmin | null>(null);
  const [bootStsSettings, setBootStsSettings] = useState<StsReportSettings | undefined>(undefined);
  const [bootLoginLogo, setBootLoginLogo] = useState<string>('');
  const [bootAcademicYear, setBootAcademicYear] = useState<string>('');
  const [activeStudent, setActiveStudent] = useState<CbtSiswa | null>(null);
  const [activeExam, setActiveExam] = useState<ActiveExamView | null>(null);
  const [activeExams, setActiveExams] = useState<ActiveExamView[]>([]);
  const [attemptStatus, setAttemptStatus] = useState('0');
  const [allCbtStudents, setAllCbtStudents] = useState<CbtSiswa[]>([]);

  const studentsRef = useRef(students);
  const classesRef = useRef(classes);
  studentsRef.current = students;
  classesRef.current = classes;

  const loadBootstrap = useCallback(async () => {
    try {
      const boot = await apiFetch<{
        school?: CbtAdmin | null;
        stsSettings?: StsReportSettings;
        loginLogoUrl?: string;
        activeAcademicYear?: string;
      }>('/api/bootstrap');
      setSchool(boot.school || null);
      if (boot.stsSettings) setBootStsSettings(boot.stsSettings);
      if (boot.loginLogoUrl) setBootLoginLogo(boot.loginLogoUrl);
      if (boot.activeAcademicYear) setBootAcademicYear(boot.activeAcademicYear);
    } catch (err) {
      setError(err instanceof Error ? err.message : 'Gagal memuat data CBT.');
    }
  }, []);

  const effectiveStsSettings = propStsSettings || bootStsSettings;
  const effectiveLoginLogoUrl = propLoginLogoUrl || bootLoginLogo;
  const effectiveAcademicYear = propAcademicYear || bootAcademicYear;

  const loadAutoStudent = useCallback(
    async (selectedNomerUjian?: string) => {
      if (isClassAccount) return;
      try {
        const linkedStudent = currentUser.studentId
          ? studentsRef.current.find((s) => s.id === currentUser.studentId)
          : undefined;
        const classObj = linkedStudent
          ? classesRef.current.find((c) => c.id === linkedStudent.classId)
          : currentUser.classId
          ? classesRef.current.find((c) => c.id === currentUser.classId)
          : undefined;

        const payload = selectedNomerUjian
          ? { nomerUjian: selectedNomerUjian }
          : !isStudent
          ? { isPreview: true }
          : {
              nis: linkedStudent?.nis || currentUser.username,
              name: linkedStudent?.name || currentUser.name,
              className: classObj?.name || '',
              gender: linkedStudent?.gender || '',
            };

        const data = await apiFetch<AutoStudentResponse>('/api/auto-student', {
          method: 'POST',
          body: JSON.stringify(payload),
        });
        setActiveStudent(data.student);
        setActiveExam(data.activeExam);
        setActiveExams(data.activeExams || (data.activeExam ? [data.activeExam] : []));
        setAttemptStatus(data.attemptStatus || '0');
        setAllCbtStudents(
          (data.students || []).filter(
            (s) => String(s.XKodeKelas || '').trim().toUpperCase() !== 'UMUM'
          )
        );
      } catch (err) {
        setError(err instanceof Error ? err.message : 'Gagal memuat data peserta CBT.');
      }
    },
    [isClassAccount, isStudent, currentUser.id, currentUser.studentId, currentUser.classId, currentUser.username, currentUser.name]
  );

  const runInit = useCallback(async () => {
    setLoading(true);
    setError('');
    if (isStudentMode && !isClassAccount) {
      await Promise.all([loadBootstrap(), loadAutoStudent()]);
    } else {
      await loadBootstrap();
    }
    setLoading(false);
  }, [isStudentMode, isClassAccount, loadBootstrap, loadAutoStudent]);

  useEffect(() => {
    let active = true;
    const init = async () => {
      setLoading(true);
      setError('');
      if (isStudentMode && !isClassAccount) {
        await Promise.all([loadBootstrap(), loadAutoStudent()]);
      } else {
        await loadBootstrap();
      }
      if (active) setLoading(false);
    };
    void init();
    return () => {
      active = false;
    };
  }, [isStudentMode, isClassAccount, loadBootstrap, loadAutoStudent]);

  useEffect(() => {
    if (!isStudentMode || isClassAccount) {
      onExamActiveChange?.(false);
    }
    return () => {
      onExamActiveChange?.(false);
    };
  }, [isStudentMode, isClassAccount, onExamActiveChange]);

  const waitingForInitialData =
    loading &&
    !isClassAccount &&
    ((!school && !isStudentMode) || (isStudentMode && !activeStudent));

  if (waitingForInitialData) {
    return (
      <div className="bg-white rounded-2xl border border-slate-200 p-12 flex flex-col items-center justify-center gap-3 text-slate-600 shadow-sm">
        <Loader2 className="w-8 h-8 animate-spin text-indigo-600" />
        <p className="text-sm font-medium">
          {isStudentMode ? 'Memuat ruang ujian CBT...' : 'Memuat modul Ujian CBT...'}
        </p>
      </div>
    );
  }

  return (
    <div className="space-y-4">
      {error && (
        <div className="bg-rose-50 border border-rose-200 text-rose-800 rounded-xl px-4 py-3 text-sm flex flex-wrap items-center justify-between gap-3">
          <div className="flex items-center gap-2">
            <AlertTriangle className="w-4 h-4 shrink-0" />
            <span>{error}</span>
          </div>
          <button
            type="button"
            onClick={() => { void runInit(); }}
            className="bg-white hover:bg-rose-100 border border-rose-200 text-rose-700 text-xs font-semibold px-3 py-1.5 rounded-lg transition-colors cursor-pointer shrink-0"
          >
            Coba Lagi
          </button>
        </div>
      )}

      {isStudentMode ? (
        <StudentPortal
          school={school}
          schoolName={effectiveStsSettings?.schoolName}
          schoolLogo={effectiveLoginLogoUrl || effectiveStsSettings?.logoRight || school?.XLogo || effectiveStsSettings?.logoLeft || ''}
          initialStudent={activeStudent}
          initialActiveExam={activeExam}
          activeExams={activeExams}
          initialAttemptStatus={attemptStatus}
          isClassAccount={isClassAccount}
          accountLabel={currentUser.name || currentUser.username}
          schoolClasses={classes}
          schoolStudents={students}
          onLogout={onLogout}
          onBackDashboard={onNavigate ? () => onNavigate('dashboard') : undefined}
          allStudents={!isStudent && !isClassAccount ? allCbtStudents : undefined}
          onSelectStudent={!isStudent && !isClassAccount ? (nomer) => { void loadAutoStudent(nomer); } : undefined}
          onBackPortal={!isStudent && !isClassAccount && onNavigate ? () => onNavigate('ujian-cbt-dashboard') : undefined}
          onExamActiveChange={onExamActiveChange}
          onDataChanged={() => {
            void loadBootstrap();
            if (!isClassAccount) {
              void loadAutoStudent(activeStudent?.XNomerUjian);
            }
          }}
        />
      ) : (
        <AdminPanel
          school={school}
          stsSettings={effectiveStsSettings}
          loginLogoUrl={effectiveLoginLogoUrl}
          activeAcademicYear={effectiveAcademicYear}
          initialUser={{
            Username: currentUser.username,
            Nama: currentUser.name,
            role: currentUser.role === 'guru' ? 'guru' : 'admin',
          }}
          activeTab={currentAdminTab}
          hideSidebar={true}
          onTabChange={(nextTab) => {
            if (onNavigate) {
              onNavigate(TAB_TO_MENU[nextTab] || 'ujian-cbt-dashboard');
            }
          }}
          onBackPortal={onNavigate ? () => onNavigate('ujian-cbt-peserta') : undefined}
          onDataChanged={() => {
            void loadBootstrap();
          }}
        />
      )}
    </div>
  );
}
