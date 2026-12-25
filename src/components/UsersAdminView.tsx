import {
  CheckCircle2,
  Edit3,
  ExternalLink,
  FolderOpen,
  GraduationCap,
  ImagePlus,
  Lock,
  Palette,
  Plus,
  RefreshCw,
  RotateCcw,
  Save,
  Shield,
  SlidersHorizontal,
  Trash2,
  UserCheck,
  Users,
} from 'lucide-react';
import { useEffect, useMemo, useRef, useState } from 'react';
import { api } from '../api.ts';
import { CBT2_SUBITEMS } from '../cbt2/menuConfig.ts';
import type {
  ClassRoom,
  LoginAppearanceSettings,
  MediaLibraryItem,
  MenuKey,
  Student,
  UserAccount,
  UserRole,
} from '../types.ts';
import {
  DEFAULT_LOGIN_BG_URL,
  createDefaultLoginSettings,
  normalizeLoginSettings,
  readAndResizeImageFile,
  resolveMediaAssetUrl,
} from '../utils/loginDefaults.ts';
import { ConfirmDeleteModal } from './ConfirmDeleteModal.tsx';

interface UsersAdminViewProps {
  users: UserAccount[];
  classes?: ClassRoom[];
  students?: Student[];
  loginSettings?: LoginAppearanceSettings;
  currentUserId?: string;
  onCurrentUserUpdated?: (user: UserAccount) => void;
  onRefresh: () => Promise<void>;
}

interface ModuleItem {
  key: MenuKey;
  label: string;
  subGroup?: string;
}

interface ModuleGroup {
  id: string;
  title: string;
  items: ModuleItem[];
}

const CBT2_ALL_KEYS: MenuKey[] = CBT2_SUBITEMS.map((item) => item.key);
const CBT2_SISWA_DEFAULT_KEYS: MenuKey[] = CBT2_SUBITEMS.filter((item) =>
  item.roles.includes('siswa')
).map((item) => item.key);

const CBT2_MODULE_ITEMS: ModuleItem[] = CBT2_SUBITEMS.map((item) => ({
  key: item.key,
  label: item.key === 'ujian-cbt-2-dashboard' ? 'Dashboard CBT 2' : item.label,
  subGroup: item.group,
}));

function groupModuleItemsBySubGroup(items: ModuleItem[]): Array<{ title: string; items: ModuleItem[] }> {
  const groups: Array<{ title: string; items: ModuleItem[] }> = [];
  for (const item of items) {
    const title = item.subGroup || '';
    const last = groups[groups.length - 1];
    if (last && last.title === title) {
      last.items.push(item);
    } else {
      groups.push({ title, items: [item] });
    }
  }
  return groups;
}

const MODULE_GROUPS: ModuleGroup[] = [
  {
    id: 'utama',
    title: 'Menu Utama',
    items: [
      { key: 'dashboard', label: 'Dashboard' },
      { key: 'tahun-pelajaran', label: 'Tahun Pelajaran' },
      { key: 'walikelas', label: 'Wali Kelas' },
      { key: 'kelas', label: 'Data Kelas' },
      { key: 'siswa', label: 'Data Siswa' },
    ],
  },
  {
    id: 'absensi',
    title: 'Absensi',
    items: [
      { key: 'absensi-ketidakhadiran', label: 'Sakit / Izin / Alpha' },
      { key: 'absensi-daftar-tidak-hadir', label: 'Daftar Siswa Tidak Hadir' },
      { key: 'absensi-masuk-semua', label: 'Kelas Masuk Semua' },
      { key: 'absensi-data-masuk-semua', label: 'Data Kelas Masuk Semua' },
      { key: 'absensi-status-hari-ini', label: 'Status Kelas Hari Ini' },
      { key: 'absensi-kalender', label: 'Tampilan Kalender' },
      { key: 'absensi-rekap', label: 'Rekap Per Siswa' },
      { key: 'absensi-rekap-bulanan', label: 'Rekap Bulanan' },
      { key: 'absensi-rekap-tahunan', label: 'Rekap Tahunan' },
      { key: 'absensi-mbolos-input', label: 'Input Siswa Mbolos' },
      { key: 'absensi-mbolos-riwayat', label: 'Riwayat Catatan Siswa Mbolos' },
      { key: 'absensi-mbolos-harian', label: 'Rekap Mbolos Harian' },
      { key: 'absensi-mbolos-bulanan', label: 'Rekap Mbolos Bulanan' },
      { key: 'absensi-mbolos-tahunan', label: 'Rekap Mbolos Tahunan' },
    ],
  },
  {
    id: 'akademik',
    title: 'Akademik & Pembelajaran',
    items: [
      { key: 'mapel', label: 'Mata Pelajaran' },
      { key: 'jadwal', label: 'Jadwal Pelajaran' },
      { key: 'jurnal', label: 'Jurnal Mengajar' },
      { key: 'modul-ajar', label: 'Modul Ajar' },
    ],
  },
  {
    id: 'penilaian',
    title: 'Penilaian Guru',
    items: [
      { key: 'penilaian-input', label: 'Input Data Nilai Guru' },
      { key: 'penilaian-rekap', label: 'Rekap Data Nilai' },
    ],
  },
  {
    id: 'curhat',
    title: 'Ruang Curhat',
    items: [
      { key: 'curhat-tulis', label: 'Tulis Curhat Baru' },
      { key: 'curhat-daftar', label: 'Daftar Ruang Curhat' },
    ],
  },
  {
    id: 'kedisiplinan',
    title: 'Kedisiplinan',
    items: [
      { key: 'kedisiplinan-kategori', label: 'Kategori Pelanggaran' },
      { key: 'kedisiplinan-catat', label: 'Catat Pelanggaran Siswa' },
      { key: 'kedisiplinan-harian', label: 'Rekap Pelanggaran Harian' },
      { key: 'kedisiplinan-bulanan', label: 'Rekap Pelanggaran Bulanan' },
      { key: 'kedisiplinan-tahunan', label: 'Rekap Pelanggaran Tahunan' },
      { key: 'kedisiplinan-tindak-lanjut', label: 'Tindak Lanjut' },
      { key: 'kedisiplinan-point', label: 'Data Point' },
    ],
  },
  {
    id: 'raport-sts',
    title: 'Raport-STS',
    items: [
      { key: 'raport-sts-nilai', label: 'Input Data Nilai STS' },
      { key: 'raport-sts-ketidakhadiran', label: 'Input Ketidakhadiran' },
      { key: 'raport-sts-cetak', label: 'Cetak Rapor STS' },
    ],
  },
  {
    id: 'catatan-guru-wali',
    title: 'Catatan Guru & Wali',
    items: [
      { key: 'catatan-guru-wali', label: 'Catatan Guru & Wali' },
    ],
  },
  {
    id: 'raport-semester',
    title: 'Raport-Semester',
    items: [
      { key: 'raport-semester-input', label: 'Input Data Nilai' },
      { key: 'raport-semester-rekap', label: 'Rekap Nilai' },
      { key: 'raport-semester-peringkat', label: 'Data Peringkat Kelas' },
      { key: 'raport-semester-peringkat-global', label: 'Peringkat Global' },
    ],
  },
  {
    id: 'analisis-tka',
    title: 'Analisis Nilai TKA',
    items: [
      { key: 'analisis-tka-input', label: 'Input Data Nilai' },
      { key: 'analisis-tka-tka', label: 'Input Nilai TKA' },
      { key: 'analisis-tka-rekap', label: 'Rekap Nilai' },
      { key: 'analisis-tka-peringkat', label: 'Peringkat Global' },
    ],
  },
  {
    id: 'ujian-cbt',
    title: 'Ujian CBT',
    items: [
      { key: 'ujian-cbt-dashboard', label: 'Dashboard CBT' },
      { key: 'ujian-cbt-peserta', label: 'Portal Ujian Siswa' },
      { key: 'ujian-cbt-upl-kelas', label: 'Daftar Kelas CBT' },
      { key: 'ujian-cbt-upl-mapel', label: 'Mata Pelajaran CBT' },
      { key: 'ujian-cbt-upl-siswa', label: 'Daftar Siswa CBT' },
      { key: 'ujian-cbt-daftar-soal', label: 'Bank Soal' },
      { key: 'ujian-cbt-upl-filesoal', label: 'File Pendukung Soal' },
      { key: 'ujian-cbt-cetak-kartu', label: 'Cetak Kartu Ujian' },
      { key: 'ujian-cbt-cetak-absen', label: 'Cetak Daftar Hadir' },
      { key: 'ujian-cbt-berita-acara', label: 'Berita Acara Ujian' },
      { key: 'ujian-cbt-hasil-peserta', label: 'Hasil & Daftar Nilai' },
      { key: 'ujian-cbt-daftar-tesbaru', label: 'Setting Ujian & Token' },
      { key: 'ujian-cbt-daftar-peserta', label: 'Status & Reset Peserta' },
      { key: 'ujian-cbt-analisa', label: 'Analisa Butir Soal' },
    ],
  },
  {
    id: 'ujian-cbt-2',
    title: 'Ujian CBT versi 2',
    items: CBT2_MODULE_ITEMS,
  },
];

const AVAILABLE_MODULES: Array<{ key: MenuKey; label: string; group: string }> = MODULE_GROUPS.flatMap(
  (g) => g.items.map((item) => ({ ...item, group: g.title }))
);

const ALL_MODULE_KEYS: MenuKey[] = AVAILABLE_MODULES.map((m) => m.key);

function normalizeAllowedMenuSelection(
  menus?: MenuKey[],
  ensureDashboard = true,
  roleHint?: UserRole
): MenuKey[] {
  const expanded = new Set<MenuKey>();
  if (ensureDashboard) {
    expanded.add('dashboard');
  }
  if (!menus || menus.length === 0) {
    return ensureDashboard ? ['dashboard'] : [];
  }
  for (const key of menus) {
    if (key === 'curhat') {
      expanded.add('curhat-tulis');
      expanded.add('curhat-daftar');
    } else if (key === 'penilaian') {
      expanded.add('penilaian-input');
      expanded.add('penilaian-rekap');
    } else if (key === 'kedisiplinan-pelanggaran') {
      expanded.add('kedisiplinan-catat');
      expanded.add('kedisiplinan-harian');
      expanded.add('kedisiplinan-bulanan');
      expanded.add('kedisiplinan-tahunan');
    } else if (key === 'ujian-cbt') {
      expanded.add('ujian-cbt-peserta');
      expanded.add('ujian-cbt-dashboard');
    } else if (key === 'ujian-cbt-2') {
      if (roleHint === 'siswa') {
        for (const cbt2Key of CBT2_SISWA_DEFAULT_KEYS) {
          expanded.add(cbt2Key);
        }
      } else if (roleHint === 'sekretaris') {
        expanded.add('ujian-cbt-2-dashboard');
      } else {
        for (const cbt2Key of CBT2_ALL_KEYS) {
          expanded.add(cbt2Key);
        }
      }
    } else if (ALL_MODULE_KEYS.includes(key)) {
      expanded.add(key);
    }
  }
  return ALL_MODULE_KEYS.filter((key) => expanded.has(key));
}

const SEKRETARIS_DEFAULT_MENUS: MenuKey[] = [
  'dashboard',
  'siswa',
  'absensi-ketidakhadiran',
  'absensi-daftar-tidak-hadir',
  'absensi-masuk-semua',
  'absensi-data-masuk-semua',
  'kedisiplinan-point',
];

const SISWA_DEFAULT_MENUS: MenuKey[] = [
  'dashboard',
  'ujian-cbt-peserta',
  ...CBT2_SISWA_DEFAULT_KEYS,
  'raport-sts-cetak',
  'analisis-tka-tka',
  'curhat-tulis',
  'curhat-daftar',
];

export function UsersAdminView({
  users,
  classes = [],
  students = [],
  loginSettings,
  currentUserId,
  onCurrentUserUpdated,
  onRefresh,
}: UsersAdminViewProps) {
  const formRef = useRef<HTMLFormElement | null>(null);
  const studentFormRef = useRef<HTMLFormElement | null>(null);
  const logoInputRef = useRef<HTMLInputElement | null>(null);
  const websiteLogoInputRef = useRef<HTMLInputElement | null>(null);
  const bgInputRef = useRef<HTMLInputElement | null>(null);

  // --- Bagian 1: Akun Pengelola & Pengajar (Admin, Guru, Sekretaris) ---
  const [showForm, setShowForm] = useState(false);
  const [editingId, setEditingId] = useState<string | null>(null);
  const [username, setUsername] = useState('');
  const [password, setPassword] = useState('123456');
  const [name, setName] = useState('');
  const [role, setRole] = useState<Exclude<UserRole, 'siswa'>>('guru');
  const [staffGradeLevel, setStaffGradeLevel] = useState('');
  const [staffClassId, setStaffClassId] = useState('');
  const [staffLockSelection, setStaffLockSelection] = useState(false);
  const [allowedMenus, setAllowedMenus] = useState<MenuKey[]>([]);
  const [saving, setSaving] = useState(false);
  const [error, setError] = useState('');
  const [notice, setNotice] = useState('');
  const [listError, setListError] = useState('');
  const [confirmDeleteId, setConfirmDeleteId] = useState<string | null>(null);
  const [deletingId, setDeletingId] = useState<string | null>(null);

  // --- Bagian 2: Pengaturan Tampilan Login Page ---
  const [loginDraft, setLoginDraft] = useState<LoginAppearanceSettings>(() =>
    normalizeLoginSettings(loginSettings)
  );
  const [savingLoginSettings, setSavingLoginSettings] = useState(false);
  const [loginSettingsNotice, setLoginSettingsNotice] = useState('');
  const [loginSettingsError, setLoginSettingsError] = useState('');

  // --- Bagian 4: Pengaturan Background & Transparansi Semua Tampilan (1-100%) ---
  const appBgInputRef = useRef<HTMLInputElement | null>(null);
  const [appBgUrlDraft, setAppBgUrlDraft] = useState<string>(() =>
    normalizeLoginSettings(loginSettings).appBackgroundUrl || ''
  );
  const [appBgOpacityDraft, setAppBgOpacityDraft] = useState<number>(() =>
    normalizeLoginSettings(loginSettings).appBackgroundOpacity ?? 80
  );
  const [savingAppBg, setSavingAppBg] = useState(false);
  const [appBgNotice, setAppBgNotice] = useState('');
  const [appBgError, setAppBgError] = useState('');

  useEffect(() => {
    const normalized = normalizeLoginSettings(loginSettings);
    setLoginDraft(normalized);
    setAppBgUrlDraft(normalized.appBackgroundUrl || '');
    setAppBgOpacityDraft(normalized.appBackgroundOpacity ?? 80);
  }, [loginSettings]);

  // --- Bagian Media Library (Galeri Google Drive) ---
  const [mediaModalOpen, setMediaModalOpen] = useState(false);
  const [mediaModalTarget, setMediaModalTarget] = useState<
    'logo' | 'websiteLogo' | 'background' | 'appBackground' | null
  >(null);
  const [mediaLibraryItems, setMediaLibraryItems] = useState<MediaLibraryItem[]>([]);
  const [mediaLoading, setMediaLoading] = useState(false);
  const [mediaUploading, setMediaUploading] = useState(false);
  const [mediaError, setMediaError] = useState('');
  const [mediaNotice, setMediaNotice] = useState('');
  const [mediaDriveFolderId, setMediaDriveFolderId] = useState('1pva09Oxkjqdni4xorx6DF5vox6Hv3XIf');
  const [extraDeleteConfirm, setExtraDeleteConfirm] = useState<{
    title: string;
    itemName: string;
    message: string;
    onConfirm: () => Promise<void> | void;
  } | null>(null);
  const [deletingExtra, setDeletingExtra] = useState(false);

  async function refreshMediaLibrary() {
    setMediaLoading(true);
    setMediaError('');
    setMediaNotice('');
    try {
      const res = await api.getMediaLibrary();
      setMediaLibraryItems(res.items || []);
      if (res.driveFolderId) setMediaDriveFolderId(res.driveFolderId);
      if (res.message) setMediaNotice(res.message);
    } catch (err) {
      setMediaError(err instanceof Error ? err.message : 'Gagal memuat galeri folder Google Drive.');
    } finally {
      setMediaLoading(false);
    }
  }

  async function openMediaModal(target: 'logo' | 'websiteLogo' | 'background' | 'appBackground') {
    setMediaModalTarget(target);
    setMediaModalOpen(true);
    await refreshMediaLibrary();
  }

  async function handleSelectMediaItem(item: MediaLibraryItem) {
    if (!mediaModalTarget) return;
    if (mediaModalTarget === 'logo') {
      setLoginDraft((p) => ({ ...p, logoUrl: item.url }));
    } else if (mediaModalTarget === 'websiteLogo') {
      setLoginDraft((p) => ({ ...p, websiteLogoUrl: item.url }));
    } else if (mediaModalTarget === 'background') {
      setLoginDraft((p) => ({ ...p, backgroundUrl: item.url }));
    } else if (mediaModalTarget === 'appBackground') {
      setAppBgUrlDraft(item.url);
    }
    setMediaModalOpen(false);
    setMediaModalTarget(null);
  }

  async function handleDeleteMediaItem(item: MediaLibraryItem) {
    setMediaError('');
    try {
      await api.deleteMediaImage(item.fileId || item.filename);
      await refreshMediaLibrary();
      await onRefresh();
    } catch (err) {
      setMediaError(err instanceof Error ? err.message : 'Gagal menghapus file gambar dari Google Drive.');
    }
  }

  async function handleModalUpload(e: React.ChangeEvent<HTMLInputElement>) {
    const file = e.target.files?.[0];
    e.target.value = '';
    if (!file) return;
    setMediaUploading(true);
    setMediaError('');
    try {
      const isLogoTarget = mediaModalTarget === 'logo' || mediaModalTarget === 'websiteLogo';
      const resized = await readAndResizeImageFile(file, {
        maxWidth: isLogoTarget ? 420 : 1600,
        maxHeight: isLogoTarget ? 420 : 1000,
        preserveAlpha: isLogoTarget,
      });
      const uploaded = await api.uploadMediaImage({
        filename: file.name,
        dataUrl: resized,
        category: isLogoTarget ? 'logo' : 'background',
      });
      if (mediaModalTarget === 'logo') {
        setLoginDraft((p) => ({ ...p, logoUrl: uploaded.item.url }));
      } else if (mediaModalTarget === 'websiteLogo') {
        setLoginDraft((p) => ({ ...p, websiteLogoUrl: uploaded.item.url }));
      } else if (mediaModalTarget === 'background') {
        setLoginDraft((p) => ({ ...p, backgroundUrl: uploaded.item.url }));
      } else if (mediaModalTarget === 'appBackground') {
        setAppBgUrlDraft(uploaded.item.url);
      }
      setMediaModalOpen(false);
      await onRefresh();
    } catch (err) {
      setMediaError(err instanceof Error ? err.message : 'Gagal mengunggah file gambar ke Google Drive.');
    } finally {
      setMediaUploading(false);
    }
  }

  // --- Bagian 3: Akun Portal Peserta Didik ---
  const [showStudentForm, setShowStudentForm] = useState(false);
  const [editingStudentUserId, setEditingStudentUserId] = useState<string | null>(null);
  const [studentPortalUsername, setStudentPortalUsername] = useState('siswa');
  const [studentPortalPassword, setStudentPortalPassword] = useState('123456');
  const [studentPortalName, setStudentPortalName] = useState('Portal Peserta Didik');
  const [studentPortalClassId, setStudentPortalClassId] = useState('');
  const [studentPortalStudentId, setStudentPortalStudentId] = useState('');
  const [studentPortalLockLogin, setStudentPortalLockLogin] = useState(true);
  const [studentPortalMenus, setStudentPortalMenus] = useState<MenuKey[]>([...SISWA_DEFAULT_MENUS]);
  const [savingStudentPortal, setSavingStudentPortal] = useState(false);
  const [studentPortalError, setStudentPortalError] = useState('');
  const [studentPortalNotice, setStudentPortalNotice] = useState('');
  const [studentListError, setStudentListError] = useState('');
  const [confirmDeleteStudentUserId, setConfirmDeleteStudentUserId] = useState<string | null>(null);
  const [deletingStudentUserId, setDeletingStudentUserId] = useState<string | null>(null);

  const staffUsers = users.filter((u) => u.role !== 'siswa');
  const studentPortalUsers = users.filter((u) => u.role === 'siswa');
  const adminCount = staffUsers.filter((u) => u.role === 'admin').length;
  const guruCount = staffUsers.filter((u) => u.role === 'guru').length;
  const sekretarisCount = staffUsers.filter((u) => u.role === 'sekretaris').length;

  const staffGradeLevels = useMemo(() => {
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

  const staffClassesByGrade = useMemo(() => {
    if (!staffGradeLevel) return classes;
    return classes.filter(
      (c) => (c.gradeLevel?.trim() || 'Lainnya') === staffGradeLevel
    );
  }, [classes, staffGradeLevel]);

  function scrollToForm() {
    requestAnimationFrame(() => {
      formRef.current?.scrollIntoView({ behavior: 'smooth', block: 'start' });
    });
  }

  function scrollToStudentForm() {
    requestAnimationFrame(() => {
      studentFormRef.current?.scrollIntoView({ behavior: 'smooth', block: 'start' });
    });
  }

  function openAdd() {
    setEditingId(null);
    setUsername('');
    setPassword('123456');
    setName('');
    setRole('guru');
    setStaffGradeLevel('');
    setStaffClassId('');
    setStaffLockSelection(false);
    setAllowedMenus([...ALL_MODULE_KEYS]);
    setError('');
    setNotice('');
    setListError('');
    setConfirmDeleteId(null);
    setShowForm(true);
    scrollToForm();
  }

  function openEdit(usr: UserAccount) {
    if (usr.role === 'siswa') return;
    setEditingId(usr.id);
    setUsername(usr.username);
    setPassword(usr.password || '123456');
    setName(usr.name);
    setRole(usr.role);
    if (usr.role === 'sekretaris' && usr.classId) {
      const assignedCls = classes.find((c) => c.id === usr.classId);
      setStaffGradeLevel(assignedCls?.gradeLevel?.trim() || '');
      setStaffClassId(usr.classId);
      setStaffLockSelection(Boolean(usr.lockLoginSelection));
    } else {
      setStaffGradeLevel('');
      setStaffClassId('');
      setStaffLockSelection(false);
    }
    const hasCustom = Boolean(usr.allowedMenus && usr.allowedMenus.length > 0);
    const normalized = hasCustom ? normalizeAllowedMenuSelection(usr.allowedMenus, true, usr.role) : [];
    setAllowedMenus(
      normalized.length > 0
        ? normalized
        : usr.role === 'sekretaris'
        ? [...SEKRETARIS_DEFAULT_MENUS]
        : [...ALL_MODULE_KEYS]
    );
    setError('');
    setNotice('');
    setListError('');
    setConfirmDeleteId(null);
    setShowForm(true);
    scrollToForm();
  }

  function handleRoleChange(nextRole: Exclude<UserRole, 'siswa'>) {
    setRole(nextRole);
    if (nextRole !== 'sekretaris') {
      setStaffGradeLevel('');
      setStaffClassId('');
      setStaffLockSelection(false);
    }
    if (!editingId) {
      if (nextRole === 'sekretaris') {
        setAllowedMenus([...SEKRETARIS_DEFAULT_MENUS]);
      } else if (nextRole === 'guru') {
        setAllowedMenus([...ALL_MODULE_KEYS]);
      }
    }
  }

  function toggleMenuPermission(menuKey: MenuKey) {
    if (menuKey === 'dashboard') return;
    if (allowedMenus.includes(menuKey)) {
      setAllowedMenus(
        normalizeAllowedMenuSelection(
          allowedMenus.filter((k) => k !== menuKey),
          true
        )
      );
    } else {
      setAllowedMenus(normalizeAllowedMenuSelection([...allowedMenus, menuKey], true));
    }
  }

  function toggleStaffGroupMenus(group: ModuleGroup) {
    const groupKeys = group.items.map((i) => i.key);
    const unlockableKeys = groupKeys.filter((k) => k !== 'dashboard');
    const allSelected = unlockableKeys.every((k) => allowedMenus.includes(k));
    if (allSelected) {
      setAllowedMenus(
        normalizeAllowedMenuSelection(
          allowedMenus.filter((k) => k === 'dashboard' || !groupKeys.includes(k)),
          true
        )
      );
    } else {
      setAllowedMenus(normalizeAllowedMenuSelection([...allowedMenus, ...groupKeys], true));
    }
  }

  function applyStaffDefaultPreset() {
    if (role === 'sekretaris') {
      setAllowedMenus([...SEKRETARIS_DEFAULT_MENUS]);
    } else {
      setAllowedMenus([...ALL_MODULE_KEYS]);
    }
  }

  function selectAllMenus() {
    setAllowedMenus([...ALL_MODULE_KEYS]);
  }

  function clearAllMenus() {
    setAllowedMenus(['dashboard']);
  }

  async function handleSubmit(e: React.FormEvent) {
    e.preventDefault();
    setError('');
    setNotice('');
    setListError('');

    if (role !== 'admin' && allowedMenus.length === 0) {
      setError('Pilih minimal satu menu / modul yang boleh diakses.');
      return;
    }

    setSaving(true);
    try {
      const cleanMenus =
        role === 'admin' ? undefined : normalizeAllowedMenuSelection(allowedMenus, true);
      const effectiveStaffClassId = role === 'sekretaris' ? staffClassId.trim() : '';
      const effectiveStaffLock =
        role === 'sekretaris' && effectiveStaffClassId !== '' ? staffLockSelection : false;
      if (editingId) {
        const updated = await api.updateUser(editingId, {
          username: username.trim(),
          password,
          name: name.trim(),
          role,
          studentId: null,
          classId: effectiveStaffClassId || null,
          lockLoginSelection: effectiveStaffLock,
          allowedMenus: role === 'admin' ? null : cleanMenus,
        });
        if (editingId === currentUserId && onCurrentUserUpdated) {
          onCurrentUserUpdated(updated);
        }
        setNotice(`Akun "${updated.username}" berhasil diperbarui.`);
      } else {
        const created = await api.createUser({
          username: username.trim(),
          password,
          name: name.trim(),
          role,
          classId: effectiveStaffClassId || undefined,
          lockLoginSelection: effectiveStaffLock,
          allowedMenus: cleanMenus,
        });
        setNotice(`Akun "${created.username}" berhasil ditambahkan.`);
      }
      await onRefresh();
      setShowForm(false);
      setEditingId(null);
    } catch (err) {
      setError(err instanceof Error ? err.message : 'Gagal menyimpan akun pengguna.');
    } finally {
      setSaving(false);
    }
  }

  async function handleConfirmDelete(usr: UserAccount) {
    setListError('');
    setNotice('');
    setDeletingId(usr.id);
    try {
      await api.deleteUser(usr.id);
      if (editingId === usr.id) {
        setShowForm(false);
        setEditingId(null);
      }
      setConfirmDeleteId(null);
      setNotice(`Akun "${usr.username}" berhasil dihapus.`);
      await onRefresh();
    } catch (err) {
      setListError(err instanceof Error ? err.message : 'Gagal menghapus akun pengguna.');
    } finally {
      setDeletingId(null);
    }
  }

  // --- Handlers Portal Peserta Didik ---
  function openAddStudentPortal() {
    setEditingStudentUserId(null);
    setStudentPortalUsername(studentPortalUsers.length === 0 ? 'siswa' : '');
    setStudentPortalPassword('123456');
    setStudentPortalName('Portal Peserta Didik');
    setStudentPortalClassId('');
    setStudentPortalStudentId('');
    setStudentPortalLockLogin(true);
    setStudentPortalMenus([...SISWA_DEFAULT_MENUS]);
    setStudentPortalError('');
    setStudentPortalNotice('');
    setStudentListError('');
    setConfirmDeleteStudentUserId(null);
    setShowStudentForm(true);
    scrollToStudentForm();
  }

  function openEditStudentPortal(usr: UserAccount) {
    setEditingStudentUserId(usr.id);
    setStudentPortalUsername(usr.username);
    setStudentPortalPassword(usr.password || '123456');
    setStudentPortalName(usr.name);
    setStudentPortalClassId(usr.classId || '');
    setStudentPortalStudentId(usr.studentId || '');
    setStudentPortalLockLogin(Boolean(usr.lockLoginSelection));
    const hasCustom = Boolean(usr.allowedMenus && usr.allowedMenus.length > 0);
    const normalized = hasCustom ? normalizeAllowedMenuSelection(usr.allowedMenus, true, 'siswa') : [];
    setStudentPortalMenus(
      normalized.length > 0 ? normalized : [...SISWA_DEFAULT_MENUS]
    );
    setStudentPortalError('');
    setStudentPortalNotice('');
    setStudentListError('');
    setConfirmDeleteStudentUserId(null);
    setShowStudentForm(true);
    scrollToStudentForm();
  }

  function handleStudentPortalClassChange(nextClassId: string) {
    setStudentPortalClassId(nextClassId);
    if (studentPortalStudentId) {
      const stu = students.find((s) => s.id === studentPortalStudentId);
      if (!stu || (nextClassId && stu.classId !== nextClassId)) {
        setStudentPortalStudentId('');
      }
    }
    if (!editingStudentUserId && !studentPortalStudentId) {
      const cls = classes.find((c) => c.id === nextClassId);
      if (cls) {
        setStudentPortalName(`Portal Peserta Didik · ${cls.name}`);
        if (!studentPortalUsername || studentPortalUsername.startsWith('siswa')) {
          const slug = cls.name
            .toLowerCase()
            .replace(/[^a-z0-9]+/g, '_')
            .replace(/^_|_$/g, '');
          setStudentPortalUsername(`siswa_${slug}`);
        }
      } else {
        setStudentPortalName('Portal Peserta Didik');
        if (!studentPortalUsername || studentPortalUsername.startsWith('siswa_')) {
          setStudentPortalUsername('siswa');
        }
      }
    }
  }

  function handleStudentPortalStudentSelect(sId: string) {
    setStudentPortalStudentId(sId);
    const foundStu = students.find((s) => s.id === sId);
    if (foundStu) {
      setStudentPortalClassId(foundStu.classId);
      setStudentPortalUsername(foundStu.nis);
      setStudentPortalName(foundStu.name);
    }
  }

  function toggleStudentPortalMenu(menuKey: MenuKey) {
    if (menuKey === 'dashboard') return;
    if (studentPortalMenus.includes(menuKey)) {
      setStudentPortalMenus(
        normalizeAllowedMenuSelection(
          studentPortalMenus.filter((k) => k !== menuKey),
          true
        )
      );
    } else {
      setStudentPortalMenus(normalizeAllowedMenuSelection([...studentPortalMenus, menuKey], true));
    }
  }

  function togglePortalGroupMenus(group: ModuleGroup) {
    const groupKeys = group.items.map((i) => i.key);
    const unlockableKeys = groupKeys.filter((k) => k !== 'dashboard');
    const allSelected = unlockableKeys.every((k) => studentPortalMenus.includes(k));
    if (allSelected) {
      setStudentPortalMenus(
        normalizeAllowedMenuSelection(
          studentPortalMenus.filter((k) => k === 'dashboard' || !groupKeys.includes(k)),
          true
        )
      );
    } else {
      setStudentPortalMenus(normalizeAllowedMenuSelection([...studentPortalMenus, ...groupKeys], true));
    }
  }

  async function handleSubmitStudentPortal(e: React.FormEvent) {
    e.preventDefault();
    setStudentPortalError('');
    setStudentPortalNotice('');
    setStudentListError('');

    const cleanPortalPassword = studentPortalPassword.trim();
    if (!cleanPortalPassword) {
      setStudentPortalError('Sandi / Password akun Portal Peserta Didik wajib diisi.');
      return;
    }

    const cleanPortalMenus = normalizeAllowedMenuSelection(studentPortalMenus, true);
    if (cleanPortalMenus.length === 0) {
      setStudentPortalError('Pilih minimal satu modul Portal Peserta Didik yang diizinkan.');
      return;
    }

    setSavingStudentPortal(true);
    try {
      if (editingStudentUserId) {
        const updated = await api.updateUser(editingStudentUserId, {
          username: studentPortalUsername.trim(),
          password: cleanPortalPassword,
          name: studentPortalName.trim(),
          role: 'siswa',
          classId: studentPortalClassId || null,
          studentId: studentPortalStudentId || null,
          lockLoginSelection: studentPortalLockLogin,
          allowedMenus: cleanPortalMenus,
        });
        setStudentPortalNotice(`Akun Portal Peserta Didik "${updated.username}" berhasil diperbarui.`);
      } else {
        const created = await api.createUser({
          username: studentPortalUsername.trim(),
          password: cleanPortalPassword,
          name: studentPortalName.trim(),
          role: 'siswa',
          classId: studentPortalClassId || undefined,
          studentId: studentPortalStudentId || undefined,
          lockLoginSelection: studentPortalLockLogin,
          allowedMenus: cleanPortalMenus,
        });
        setStudentPortalNotice(`Akun Portal Peserta Didik "${created.username}" berhasil ditambahkan.`);
      }
      await onRefresh();
      setShowStudentForm(false);
      setEditingStudentUserId(null);
    } catch (err) {
      setStudentPortalError(
        err instanceof Error ? err.message : 'Gagal menyimpan akun Portal Peserta Didik.'
      );
    } finally {
      setSavingStudentPortal(false);
    }
  }

  async function handleConfirmDeleteStudentPortal(usr: UserAccount) {
    setStudentListError('');
    setStudentPortalNotice('');
    setDeletingStudentUserId(usr.id);
    try {
      await api.deleteUser(usr.id);
      if (editingStudentUserId === usr.id) {
        setShowStudentForm(false);
        setEditingStudentUserId(null);
      }
      setConfirmDeleteStudentUserId(null);
      setStudentPortalNotice(`Akun Portal Peserta Didik "${usr.username}" berhasil dihapus.`);
      await onRefresh();
    } catch (err) {
      setStudentListError(
        err instanceof Error ? err.message : 'Gagal menghapus akun Portal Peserta Didik.'
      );
    } finally {
      setDeletingStudentUserId(null);
    }
  }

  // --- Handlers Login Appearance Settings ---
  async function handleAdminLogoUpload(e: React.ChangeEvent<HTMLInputElement>) {
    const file = e.target.files?.[0];
    e.target.value = '';
    if (!file) return;
    setLoginSettingsError('');
    try {
      const resized = await readAndResizeImageFile(file, {
        maxWidth: 420,
        maxHeight: 420,
        preserveAlpha: true,
      });
      setLoginDraft((p) => ({ ...p, logoUrl: resized }));
    } catch (err) {
      setLoginSettingsError(err instanceof Error ? err.message : 'Gagal membaca logo sekolah.');
    }
  }

  async function handleAdminWebsiteLogoUpload(e: React.ChangeEvent<HTMLInputElement>) {
    const file = e.target.files?.[0];
    e.target.value = '';
    if (!file) return;
    setLoginSettingsError('');
    try {
      const resized = await readAndResizeImageFile(file, {
        maxWidth: 420,
        maxHeight: 420,
        preserveAlpha: true,
      });
      setLoginDraft((p) => ({ ...p, websiteLogoUrl: resized }));
    } catch (err) {
      setLoginSettingsError(err instanceof Error ? err.message : 'Gagal membaca logo website.');
    }
  }

  async function handleAdminBgUpload(e: React.ChangeEvent<HTMLInputElement>) {
    const file = e.target.files?.[0];
    e.target.value = '';
    if (!file) return;
    setLoginSettingsError('');
    try {
      const resized = await readAndResizeImageFile(file, {
        maxWidth: 1600,
        maxHeight: 1000,
        preserveAlpha: false,
      });
      setLoginDraft((p) => ({ ...p, backgroundUrl: resized }));
    } catch (err) {
      setLoginSettingsError(err instanceof Error ? err.message : 'Gagal membaca gambar background.');
    }
  }

  async function handleSaveLoginSettings(e: React.FormEvent) {
    e.preventDefault();
    setLoginSettingsError('');
    setLoginSettingsNotice('');
    setSavingLoginSettings(true);
    try {
      const saved = await api.saveLoginSettings({
        schoolName: loginDraft.schoolName,
        schoolTagline: loginDraft.schoolTagline,
        appName: loginDraft.appName,
        logoUrl: loginDraft.logoUrl,
        websiteLogoUrl: loginDraft.websiteLogoUrl || '',
        backgroundUrl: loginDraft.backgroundUrl,
        backgroundOpacity: loginDraft.backgroundOpacity,
      });
      setLoginDraft(saved);
      await onRefresh();
      setLoginSettingsNotice('Tampilan website, logo, background, & transparansi berhasil disimpan.');
    } catch (err) {
      setLoginSettingsError(
        err instanceof Error ? err.message : 'Gagal menyimpan pengaturan tampilan & logo.'
      );
    } finally {
      setSavingLoginSettings(false);
    }
  }

  async function handleAppBgUpload(e: React.ChangeEvent<HTMLInputElement>) {
    const file = e.target.files?.[0];
    e.target.value = '';
    if (!file) return;
    setAppBgError('');
    try {
      const resized = await readAndResizeImageFile(file, {
        maxWidth: 1600,
        maxHeight: 1000,
        preserveAlpha: false,
      });
      setAppBgUrlDraft(resized);
    } catch (err) {
      setAppBgError(err instanceof Error ? err.message : 'Gagal membaca gambar background.');
    }
  }

  async function handleSaveAppBgSettings(e: React.FormEvent) {
    e.preventDefault();
    setAppBgError('');
    setAppBgNotice('');
    setSavingAppBg(true);
    try {
      const saved = await api.saveLoginSettings({
        appBackgroundUrl: appBgUrlDraft,
        appBackgroundOpacity: appBgOpacityDraft,
      });
      setAppBgUrlDraft(saved.appBackgroundUrl || '');
      setAppBgOpacityDraft(saved.appBackgroundOpacity ?? 80);
      await onRefresh();
      setAppBgNotice('Background & transparansi untuk semua tampilan aplikasi berhasil disimpan.');
    } catch (err) {
      setAppBgError(
        err instanceof Error ? err.message : 'Gagal menyimpan background semua tampilan.'
      );
    } finally {
      setSavingAppBg(false);
    }
  }

  const previewTransparency = Math.max(1, Math.min(100, Math.round(loginDraft.backgroundOpacity)));
  const previewBgOpacity = (100 - previewTransparency) / 100;
  const appPreviewTransparency = Math.max(1, Math.min(100, Math.round(appBgOpacityDraft)));
  const appPreviewBgOpacity = (100 - appPreviewTransparency) / 100;

  const normalizedLoginSettings = normalizeLoginSettings(loginSettings);
  const resolvedWebsiteLogoUrl = resolveMediaAssetUrl(
    normalizedLoginSettings.websiteLogoUrl || normalizedLoginSettings.logoUrl || ''
  );

  const filteredPortalStudents = students
    .filter((s) => s.status === 'Aktif' && (!studentPortalClassId || s.classId === studentPortalClassId))
    .sort((a, b) => a.name.localeCompare(b.name));

  return (
    <div className="space-y-3">
      {/* BAGIAN 1: HEADER RINGKASAN WARNA + AKUN PENGELOLA & PENGAJAR */}
      <div className="bg-white border border-indigo-200/70 rounded-xl overflow-hidden shadow-2xs">
        <div className="h-1 bg-gradient-to-r from-rose-500 via-indigo-500 via-teal-500 to-amber-500" />
        <div className="p-3.5 space-y-3">
          {/* Top Bar */}
          <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2.5">
            <div className="flex items-center gap-2.5 min-w-0">
              {resolvedWebsiteLogoUrl ? (
                <img
                  src={resolvedWebsiteLogoUrl}
                  alt="Logo Website"
                  className="w-9 h-9 rounded-lg object-cover border border-indigo-200 shadow-2xs shrink-0"
                />
              ) : (
                <div className="w-9 h-9 rounded-lg bg-gradient-to-br from-rose-500 via-indigo-500 to-violet-600 text-white flex items-center justify-center shrink-0 shadow-2xs">
                  <Shield className="w-4 h-4" />
                </div>
              )}
              <div className="min-w-0">
                <h2 className="text-sm sm:text-base font-bold text-slate-900 leading-tight">
                  Administrator Sistem &amp; Hak Akses Menu
                </h2>
                <p className="text-[11px] text-slate-500 leading-snug mt-0.5">
                  Kelola akun pengelola, portal siswa, logo header, dan tampilan latar aplikasi.
                </p>
              </div>
            </div>
            <button
              type="button"
              onClick={openAdd}
              className="inline-flex items-center justify-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-white bg-gradient-to-r from-indigo-600 to-violet-600 hover:from-indigo-700 hover:to-violet-700 rounded-lg shadow-2xs transition-all whitespace-nowrap shrink-0 cursor-pointer"
            >
              <Plus className="w-3.5 h-3.5" />
              Tambah Akun Baru
            </button>
          </div>

          {/* 4 Kartu Ringkasan Akun Multi-Warna */}
          <div className="grid grid-cols-2 lg:grid-cols-4 gap-2">
            <div className="rounded-lg bg-gradient-to-br from-rose-50 via-white to-pink-50/70 border border-rose-200/80 px-2.5 py-2 flex items-center justify-between gap-2">
              <div className="min-w-0">
                <div className="text-[10px] font-semibold uppercase tracking-wide text-rose-700">
                  Admin Sistem
                </div>
                <div className="text-base font-bold text-rose-950 font-mono tabular-nums leading-tight">
                  {adminCount}
                </div>
              </div>
              <div className="w-7 h-7 rounded-md bg-rose-100 text-rose-600 flex items-center justify-center shrink-0">
                <Shield className="w-3.5 h-3.5" />
              </div>
            </div>

            <div className="rounded-lg bg-gradient-to-br from-sky-50 via-white to-indigo-50/70 border border-sky-200/80 px-2.5 py-2 flex items-center justify-between gap-2">
              <div className="min-w-0">
                <div className="text-[10px] font-semibold uppercase tracking-wide text-sky-700">
                  Guru &amp; Pengajar
                </div>
                <div className="text-base font-bold text-sky-950 font-mono tabular-nums leading-tight">
                  {guruCount}
                </div>
              </div>
              <div className="w-7 h-7 rounded-md bg-sky-100 text-sky-600 flex items-center justify-center shrink-0">
                <UserCheck className="w-3.5 h-3.5" />
              </div>
            </div>

            <div className="rounded-lg bg-gradient-to-br from-amber-50 via-white to-orange-50/70 border border-amber-200/80 px-2.5 py-2 flex items-center justify-between gap-2">
              <div className="min-w-0">
                <div className="text-[10px] font-semibold uppercase tracking-wide text-amber-700">
                  Sekretaris Kelas
                </div>
                <div className="text-base font-bold text-amber-950 font-mono tabular-nums leading-tight">
                  {sekretarisCount}
                </div>
              </div>
              <div className="w-7 h-7 rounded-md bg-amber-100 text-amber-600 flex items-center justify-center shrink-0">
                <Users className="w-3.5 h-3.5" />
              </div>
            </div>

            <div className="rounded-lg bg-gradient-to-br from-emerald-50 via-white to-teal-50/70 border border-emerald-200/80 px-2.5 py-2 flex items-center justify-between gap-2">
              <div className="min-w-0">
                <div className="text-[10px] font-semibold uppercase tracking-wide text-emerald-700">
                  Portal Siswa
                </div>
                <div className="text-base font-bold text-emerald-950 font-mono tabular-nums leading-tight">
                  {studentPortalUsers.length}
                </div>
              </div>
              <div className="w-7 h-7 rounded-md bg-emerald-100 text-emerald-600 flex items-center justify-center shrink-0">
                <GraduationCap className="w-3.5 h-3.5" />
              </div>
            </div>
          </div>

          {notice && (
            <div className="flex items-center justify-between gap-2 text-xs font-medium text-emerald-800 bg-emerald-50 border border-emerald-200 rounded-lg px-3 py-2">
              <div className="flex items-center gap-1.5 min-w-0">
                <CheckCircle2 className="w-3.5 h-3.5 text-emerald-600 shrink-0" />
                <span>{notice}</span>
              </div>
              <button
                type="button"
                onClick={() => setNotice('')}
                className="text-[11px] font-semibold text-emerald-700 hover:text-emerald-950 cursor-pointer shrink-0"
              >
                Tutup
              </button>
            </div>
          )}

          {listError && (
            <div className="text-xs font-medium text-rose-700 bg-rose-50 border border-rose-200 rounded-lg px-3 py-2">
              {listError}
            </div>
          )}

          {showForm && (
            <form
              ref={formRef}
              onSubmit={handleSubmit}
              className="rounded-xl border border-indigo-200 bg-indigo-50/35 p-3 space-y-2.5"
            >
              <div className="flex items-center justify-between border-b border-indigo-200/70 pb-2">
                <h3 className="text-xs sm:text-sm font-bold text-indigo-950">
                  {editingId
                    ? `Edit Akun: ${username || name}`
                    : role === 'sekretaris'
                    ? 'Tambah Akun Sekretaris Kelas'
                    : 'Tambah Akun & Atur Akses Menu'}
                </h3>
                <button
                  type="button"
                  onClick={() => {
                    setShowForm(false);
                    setEditingId(null);
                  }}
                  className="text-[11px] font-semibold text-slate-500 hover:text-slate-800 cursor-pointer"
                >
                  Tutup
                </button>
              </div>

              {error && (
                <div className="text-xs text-rose-700 bg-rose-50 border border-rose-200 rounded-lg px-3 py-2">
                  {error}
                </div>
              )}

              <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-2.5">
                <div>
                  <label className="block text-[11px] font-semibold text-slate-700 mb-1">
                    Username Login
                  </label>
                  <input
                    type="text"
                    required
                    placeholder={role === 'sekretaris' ? 'Contoh: sekretaris' : 'Contoh: guru_matematika'}
                    value={username}
                    onChange={(e) => setUsername(e.target.value)}
                    className="w-full px-2.5 py-1.5 text-xs border border-slate-300 rounded-lg bg-white font-mono focus:outline-none focus:ring-2 focus:ring-indigo-500"
                  />
                </div>
                <div>
                  <label className="block text-[11px] font-semibold text-slate-700 mb-1">
                    Sandi / Password
                  </label>
                  <input
                    type="text"
                    required
                    placeholder="Sandi login"
                    value={password}
                    onChange={(e) => setPassword(e.target.value)}
                    className="w-full px-2.5 py-1.5 text-xs border border-slate-300 rounded-lg bg-white font-mono focus:outline-none focus:ring-2 focus:ring-indigo-500"
                  />
                </div>
                <div>
                  <label className="block text-[11px] font-semibold text-slate-700 mb-1">
                    Nama Lengkap
                  </label>
                  <input
                    type="text"
                    required
                    placeholder={role === 'sekretaris' ? 'Sekretaris Kelas' : 'Nama lengkap pengguna'}
                    value={name}
                    onChange={(e) => setName(e.target.value)}
                    className="w-full px-2.5 py-1.5 text-xs border border-slate-300 rounded-lg bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500"
                  />
                </div>
                <div>
                  <label className="block text-[11px] font-semibold text-slate-700 mb-1">
                    Peran (Role)
                  </label>
                  <select
                    value={role}
                    onChange={(e) => handleRoleChange(e.target.value as Exclude<UserRole, 'siswa'>)}
                    className="w-full px-2.5 py-1.5 text-xs border border-slate-300 rounded-lg bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500 font-semibold"
                  >
                    <option value="admin">Admin (Hak Total Akses)</option>
                    <option value="guru">Guru (Pengajaran)</option>
                    <option value="sekretaris">Sekretaris Kelas</option>
                  </select>
                </div>
              </div>

              {role === 'sekretaris' && (
                <div className="rounded-lg border border-teal-200 bg-gradient-to-r from-teal-50/80 via-white to-amber-50/60 p-2.5 space-y-2">
                  <div className="flex flex-wrap items-center justify-between gap-2">
                    <h4 className="text-[11px] font-bold text-teal-950 uppercase tracking-wider">
                      Pengaturan Khusus Sekretaris Kelas
                    </h4>
                    <span className="text-[11px] text-teal-800">
                      Kunci tingkat &amp; kelas saat login bila perlu.
                    </span>
                  </div>

                  <div className="grid grid-cols-1 md:grid-cols-2 gap-2.5">
                    <div>
                      <label
                        htmlFor="sf-sek-grade"
                        className="block text-[11px] font-semibold text-teal-950 mb-1"
                      >
                        1. Tingkat Kelas
                      </label>
                      <select
                        id="sf-sek-grade"
                        value={staffGradeLevel}
                        onChange={(e) => {
                          const nextGrade = e.target.value;
                          setStaffGradeLevel(nextGrade);
                          if (
                            nextGrade &&
                            staffClassId &&
                            !classes.some(
                              (c) =>
                                c.id === staffClassId &&
                                (c.gradeLevel?.trim() || 'Lainnya') === nextGrade
                            )
                          ) {
                            setStaffClassId('');
                            setStaffLockSelection(false);
                          }
                        }}
                        className="w-full px-2.5 py-1.5 text-xs border border-teal-300 rounded-lg bg-white text-slate-800 focus:outline-none focus:ring-2 focus:ring-teal-500"
                      >
                        <option value="">-- Pilih Tingkat Kelas --</option>
                        {staffGradeLevels.map((lvl) => (
                          <option key={lvl} value={lvl}>
                            {lvl}
                          </option>
                        ))}
                      </select>
                    </div>

                    <div>
                      <label
                        htmlFor="sf-sek-class"
                        className="block text-[11px] font-semibold text-teal-950 mb-1"
                      >
                        2. Kelas Akun Sekretaris
                      </label>
                      <select
                        id="sf-sek-class"
                        value={staffClassId}
                        onChange={(e) => {
                          const nextClsId = e.target.value;
                          setStaffClassId(nextClsId);
                          if (!nextClsId) {
                            setStaffLockSelection(false);
                          } else {
                            const clsObj = classes.find((c) => c.id === nextClsId);
                            if (clsObj?.gradeLevel?.trim()) {
                              setStaffGradeLevel(clsObj.gradeLevel.trim());
                            }
                            if (!staffClassId) {
                              setStaffLockSelection(true);
                            }
                          }
                        }}
                        className="w-full px-2.5 py-1.5 text-xs border border-teal-300 rounded-lg bg-white text-slate-800 focus:outline-none focus:ring-2 focus:ring-teal-500"
                      >
                        <option value="">Semua Kelas (Bebas Pilih)</option>
                        {staffClassesByGrade.map((c) => (
                          <option key={c.id} value={c.id}>
                            {c.name}
                          </option>
                        ))}
                      </select>
                    </div>
                  </div>

                  <label
                    className={`flex items-start gap-2.5 p-2 rounded-lg border transition-colors ${
                      staffClassId
                        ? 'bg-white border-teal-200 cursor-pointer hover:bg-teal-50/40'
                        : 'bg-slate-50/80 border-slate-200 opacity-75 cursor-not-allowed'
                    }`}
                  >
                    <input
                      type="checkbox"
                      checked={Boolean(staffClassId && staffLockSelection)}
                      disabled={!staffClassId}
                      onChange={(e) => setStaffLockSelection(e.target.checked)}
                      className="mt-0.5 w-3.5 h-3.5 rounded text-teal-600 focus:ring-teal-500 border-slate-300 cursor-pointer disabled:cursor-not-allowed"
                    />
                    <div>
                      <div className="text-[11px] font-bold text-slate-900 flex items-center gap-1">
                        <Lock className="w-3 h-3 text-amber-600" />
                        <span>Kunci pilihan Tingkat &amp; Kelas saat login</span>
                      </div>
                      <p className="text-[10px] text-slate-600 mt-0.5">
                        {staffClassId
                          ? 'Akun sekretaris kelas ini hanya bisa mengakses dan menginput data pada Tingkat & Kelas tersebut.'
                          : 'Pilih kelas spesifik di atas terlebih dahulu untuk mengaktifkan penguncian.'}
                      </p>
                    </div>
                  </label>
                </div>
              )}

              {role !== 'admin' && (
                <div className="space-y-2 pt-2 border-t border-indigo-200/70">
                  <div className="flex flex-wrap items-center justify-between gap-2">
                    <div className="flex items-center gap-2">
                      <span className="text-[11px] font-bold text-indigo-950 uppercase tracking-wider">
                        Modul Yang Diizinkan
                      </span>
                      <span className="px-1.5 py-0.5 text-[10px] font-bold font-mono tabular-nums rounded bg-white text-indigo-700 border border-indigo-200">
                        {allowedMenus.length} / {AVAILABLE_MODULES.length}
                      </span>
                    </div>
                    <div className="flex flex-wrap items-center gap-2 text-[11px]">
                      <button
                        type="button"
                        onClick={applyStaffDefaultPreset}
                        className="font-semibold text-teal-700 hover:text-teal-900 cursor-pointer"
                      >
                        {role === 'sekretaris' ? 'Default Sekretaris' : 'Default Guru'}
                      </button>
                      <span className="text-slate-300">|</span>
                      <button
                        type="button"
                        onClick={selectAllMenus}
                        className="font-semibold text-indigo-600 hover:text-indigo-800 cursor-pointer"
                      >
                        Pilih Semua
                      </button>
                      <span className="text-slate-300">|</span>
                      <button
                        type="button"
                        onClick={clearAllMenus}
                        className="font-semibold text-slate-500 hover:text-slate-700 cursor-pointer"
                      >
                        Hapus Semua
                      </button>
                    </div>
                  </div>

                  <div className="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-2">
                    {MODULE_GROUPS.map((group) => {
                      const selectedInGroup = group.items.filter(
                        (i) => i.key === 'dashboard' || allowedMenus.includes(i.key)
                      ).length;
                      const allGroupSelected = selectedInGroup === group.items.length;
                      const hasSubGroups = group.items.some((i) => Boolean(i.subGroup));
                      const subGroups = hasSubGroups ? groupModuleItemsBySubGroup(group.items) : [];

                      return (
                        <div
                          key={group.id}
                          className={`rounded-lg border border-indigo-200/70 bg-white/95 p-2 flex flex-col gap-1.5 ${
                            hasSubGroups ? 'md:col-span-2 xl:col-span-3' : ''
                          }`}
                        >
                          <div className="flex items-center justify-between gap-1.5 pb-1 border-b border-slate-100">
                            <div className="flex items-center gap-1.5 min-w-0">
                              <span className="text-[11px] font-bold text-slate-800 truncate">
                                {group.title}
                              </span>
                              <span className="text-[10px] font-mono tabular-nums font-semibold px-1 py-0.5 rounded bg-indigo-50 border border-indigo-200 text-indigo-700 shrink-0">
                                {selectedInGroup}/{group.items.length}
                              </span>
                            </div>
                            <button
                              type="button"
                              onClick={() => toggleStaffGroupMenus(group)}
                              className="text-[10px] font-semibold text-indigo-600 hover:text-indigo-800 shrink-0 cursor-pointer"
                            >
                              {allGroupSelected ? 'Kosongkan' : 'Pilih Grup'}
                            </button>
                          </div>

                          {hasSubGroups ? (
                            <div className="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-2">
                              {subGroups.map((subGrp) => (
                                <div key={subGrp.title} className="space-y-1">
                                  <div className="px-1 text-[10px] font-bold uppercase tracking-wider text-indigo-700">
                                    {subGrp.title}
                                  </div>
                                  {subGrp.items.map((mod) => {
                                    const checked = allowedMenus.includes(mod.key);
                                    return (
                                      <label
                                        key={mod.key}
                                        className={`flex items-center justify-between gap-1.5 px-2 py-1 rounded-md border transition-colors ${
                                          checked
                                            ? 'bg-indigo-50/90 border-indigo-200 text-indigo-950 font-medium cursor-pointer'
                                            : 'bg-white border-slate-200/80 text-slate-600 hover:bg-slate-50 cursor-pointer'
                                        }`}
                                      >
                                        <span className="flex items-center gap-2 min-w-0">
                                          <input
                                            type="checkbox"
                                            checked={checked}
                                            onChange={() => toggleMenuPermission(mod.key)}
                                            className="w-3.5 h-3.5 rounded text-indigo-600 focus:ring-indigo-500 border-slate-300 shrink-0 cursor-pointer"
                                          />
                                          <span className="text-[11px] leading-tight truncate">
                                            {mod.label}
                                          </span>
                                        </span>
                                      </label>
                                    );
                                  })}
                                </div>
                              ))}
                            </div>
                          ) : (
                            <div className="space-y-1">
                              {group.items.map((mod) => {
                                const isLockedDashboard = mod.key === 'dashboard';
                                const checked = isLockedDashboard || allowedMenus.includes(mod.key);
                                return (
                                  <label
                                    key={mod.key}
                                    className={`flex items-center justify-between gap-1.5 px-2 py-1 rounded-md border transition-colors ${
                                      isLockedDashboard
                                        ? 'bg-indigo-100/80 border-indigo-300 text-indigo-950 font-semibold cursor-not-allowed'
                                        : checked
                                        ? 'bg-indigo-50/90 border-indigo-200 text-indigo-950 font-medium cursor-pointer'
                                        : 'bg-white border-slate-200/80 text-slate-600 hover:bg-slate-50 cursor-pointer'
                                    }`}
                                  >
                                    <span className="flex items-center gap-2 min-w-0">
                                      <input
                                        type="checkbox"
                                        checked={checked}
                                        disabled={isLockedDashboard}
                                        onChange={() => toggleMenuPermission(mod.key)}
                                        className="w-3.5 h-3.5 rounded text-indigo-600 focus:ring-indigo-500 border-slate-300 shrink-0 cursor-pointer disabled:opacity-80 disabled:cursor-not-allowed"
                                      />
                                      <span className="text-[11px] leading-tight truncate">
                                        {mod.label}
                                      </span>
                                    </span>
                                    {isLockedDashboard && (
                                      <span className="inline-flex items-center gap-0.5 px-1 py-0.5 rounded bg-white border border-indigo-200 text-[9px] font-bold text-indigo-700 shrink-0">
                                        <Lock className="w-2.5 h-2.5" />
                                        Kunci
                                      </span>
                                    )}
                                  </label>
                                );
                              })}
                            </div>
                          )}
                        </div>
                      );
                    })}
                  </div>
                </div>
              )}

              <div className="flex items-center justify-end gap-2 pt-1">
                <button
                  type="button"
                  onClick={() => {
                    setShowForm(false);
                    setEditingId(null);
                  }}
                  className="px-3 py-1.5 text-xs font-medium text-slate-700 bg-white border border-slate-200 hover:bg-slate-100 rounded-lg transition-colors cursor-pointer"
                >
                  Batal
                </button>
                <button
                  type="submit"
                  disabled={saving}
                  className="px-3.5 py-1.5 text-xs font-semibold text-white bg-gradient-to-r from-indigo-600 to-violet-600 hover:from-indigo-700 hover:to-violet-700 disabled:opacity-50 rounded-lg transition-colors cursor-pointer"
                >
                  {saving ? 'Menyimpan...' : editingId ? 'Simpan Perubahan' : 'Simpan Akun'}
                </button>
              </div>
            </form>
          )}

          {/* Tabel Akun Pengelola & Pengajar */}
          <div className="border border-indigo-100 rounded-lg overflow-hidden">
            <div className="overflow-x-auto">
              <table className="w-full text-xs">
                <thead>
                  <tr className="border-b border-indigo-100 bg-gradient-to-r from-indigo-50/90 via-violet-50/60 to-sky-50/60 text-left text-[11px] font-bold text-indigo-950">
                    <th className="py-2 px-3 w-10">No</th>
                    <th className="py-2 px-3">Username</th>
                    <th className="py-2 px-3">Nama Lengkap</th>
                    <th className="py-2 px-3">Peran &amp; Akses</th>
                    <th className="py-2 px-3 font-mono">Sandi</th>
                    <th className="py-2 px-3 text-right">Aksi</th>
                  </tr>
                </thead>
                <tbody className="divide-y divide-slate-100">
                  {staffUsers.map((usr, idx) => {
                    const isSelf = usr.id === currentUserId;
                    const isConfirming = confirmDeleteId === usr.id;
                    const assignedSekClass =
                      usr.role === 'sekretaris' && usr.classId
                        ? classes.find((c) => c.id === usr.classId)
                        : undefined;
                    const roleBadgeClass =
                      usr.role === 'admin'
                        ? 'bg-rose-50 text-rose-700 border-rose-200'
                        : usr.role === 'guru'
                        ? 'bg-sky-50 text-sky-700 border-sky-200'
                        : 'bg-teal-50 text-teal-700 border-teal-200';
                    const roleLabelText =
                      usr.role === 'admin'
                        ? 'Admin (Akses Penuh)'
                        : usr.role === 'guru'
                        ? 'Guru'
                        : assignedSekClass
                        ? `Sekretaris · ${assignedSekClass.name}`
                        : 'Sekretaris (Semua Kelas)';
                    const normalizedStaffMenus =
                      usr.role === 'admin'
                        ? []
                        : normalizeAllowedMenuSelection(usr.allowedMenus, true, usr.role);

                    return (
                      <tr
                        key={usr.id}
                        className={`transition-colors ${
                          editingId === usr.id
                            ? 'bg-indigo-50/70'
                            : 'hover:bg-indigo-50/35'
                        }`}
                      >
                        <td className="py-2 px-3 font-mono tabular-nums text-slate-500">
                          {idx + 1}
                        </td>
                        <td className="py-2 px-3 font-mono font-semibold text-indigo-900 whitespace-nowrap">
                          {usr.username}
                          {isSelf && (
                            <span className="ml-1.5 text-[10px] font-sans font-bold text-indigo-700 bg-indigo-100 px-1.5 py-0.5 rounded">
                              Aktif
                            </span>
                          )}
                        </td>
                        <td className="py-2 px-3 font-semibold text-slate-900">{usr.name}</td>
                        <td className="py-2 px-3">
                          <div className="flex flex-wrap items-center gap-1.5">
                            <span
                              className={`inline-flex items-center gap-1 px-2 py-0.5 rounded-md border text-[11px] font-bold ${roleBadgeClass}`}
                            >
                              <Shield className="w-3 h-3" />
                              {roleLabelText}
                            </span>
                            {usr.role === 'sekretaris' && assignedSekClass && (
                              <span
                                className={`inline-flex items-center gap-1 px-1.5 py-0.5 rounded border text-[10px] font-semibold ${
                                  usr.lockLoginSelection
                                    ? 'bg-amber-50 text-amber-800 border-amber-200'
                                    : 'bg-slate-100 text-slate-600 border-slate-200'
                                }`}
                              >
                                {usr.lockLoginSelection && <Lock className="w-2.5 h-2.5" />}
                                {usr.lockLoginSelection ? 'Terkunci' : 'Fleksibel'}
                              </span>
                            )}
                            {usr.role !== 'admin' && (
                              <span className="text-[11px] text-slate-500 font-medium tabular-nums">
                                ·{' '}
                                {usr.allowedMenus && usr.allowedMenus.length > 0
                                  ? `${normalizedStaffMenus.length}/${AVAILABLE_MODULES.length} modul`
                                  : 'Semua modul'}
                              </span>
                            )}
                          </div>
                        </td>
                        <td className="py-2 px-3 font-mono text-xs font-semibold text-slate-700">
                          {usr.password || 'admin'}
                        </td>
                        <td className="py-2 px-3 text-right whitespace-nowrap">
                          {isConfirming ? (
                            <div className="inline-flex items-center justify-end gap-1">
                              <button
                                type="button"
                                disabled={deletingId === usr.id}
                                onClick={() => void handleConfirmDelete(usr)}
                                className="px-2 py-1 text-[11px] font-semibold text-white bg-rose-600 hover:bg-rose-700 disabled:opacity-50 rounded-md cursor-pointer"
                              >
                                {deletingId === usr.id ? 'Hapus...' : 'Ya, Hapus'}
                              </button>
                              <button
                                type="button"
                                disabled={deletingId === usr.id}
                                onClick={() => setConfirmDeleteId(null)}
                                className="px-2 py-1 text-[11px] font-medium text-slate-700 bg-slate-100 hover:bg-slate-200 rounded-md cursor-pointer"
                              >
                                Batal
                              </button>
                            </div>
                          ) : (
                            <div className="inline-flex items-center justify-end gap-1">
                              <button
                                type="button"
                                onClick={() => openEdit(usr)}
                                title="Edit Akun & Akses"
                                className="inline-flex items-center gap-1 px-2 py-1 text-[11px] font-semibold text-indigo-700 bg-indigo-50 hover:bg-indigo-100 rounded-md transition-colors cursor-pointer"
                              >
                                <Edit3 className="w-3 h-3" />
                                Edit
                              </button>
                              {!isSelf && (
                                <button
                                  type="button"
                                  onClick={() => {
                                    setListError('');
                                    setConfirmDeleteId(usr.id);
                                  }}
                                  title="Hapus Akun"
                                  className="inline-flex items-center gap-1 px-2 py-1 text-[11px] font-semibold text-rose-700 bg-rose-50 hover:bg-rose-100 rounded-md transition-colors cursor-pointer"
                                >
                                  <Trash2 className="w-3 h-3" />
                                  Hapus
                                </button>
                              )}
                            </div>
                          )}
                        </td>
                      </tr>
                    );
                  })}
                  {staffUsers.length === 0 && (
                    <tr>
                      <td colSpan={6} className="py-8 text-center text-xs text-slate-500">
                        Belum ada akun pengelola atau pengajar terdaftar.
                      </td>
                    </tr>
                  )}
                </tbody>
              </table>
            </div>
          </div>
        </div>
      </div>

      {/* BAGIAN 2: PENGATURAN NAMA HEADER, TAMPILAN LOGIN & LOGO */}
      <form
        onSubmit={handleSaveLoginSettings}
        className="bg-white border border-violet-200/80 rounded-xl overflow-hidden shadow-2xs"
      >
        <div className="h-1 w-full bg-gradient-to-r from-violet-500 via-fuchsia-500 to-rose-500" />
        <div className="p-3.5 space-y-2.5">
          <div className="flex flex-wrap items-center justify-between gap-2 pb-2 border-b border-slate-100">
            <div className="flex items-center gap-2.5 min-w-0">
              <div className="w-8 h-8 rounded-lg bg-gradient-to-br from-violet-500 to-fuchsia-600 text-white flex items-center justify-center shrink-0">
                <SlidersHorizontal className="w-4 h-4" />
              </div>
              <div className="min-w-0">
                <h3 className="text-sm font-bold text-slate-900 leading-tight">
                  Pengaturan Nama Header, Tampilan Login &amp; Logo
                </h3>
                <p className="text-[11px] text-slate-500 leading-snug">
                  Nama di atas menu Dashboard, logo website, logo sekolah, latar login, &amp; transparansi.
                </p>
              </div>
            </div>
            <button
              type="button"
              onClick={() => {
                setLoginDraft(createDefaultLoginSettings());
                setLoginSettingsError('');
                setLoginSettingsNotice('');
              }}
              className="inline-flex items-center gap-1 px-2.5 py-1.5 text-[11px] font-semibold text-slate-700 bg-slate-100 hover:bg-slate-200 rounded-lg cursor-pointer whitespace-nowrap shrink-0"
            >
              <RotateCcw className="w-3 h-3" />
              Reset Default
            </button>
          </div>

          {loginSettingsNotice && (
            <div className="flex items-center gap-1.5 text-xs font-medium text-emerald-800 bg-emerald-50 border border-emerald-200 rounded-lg px-3 py-2">
              <CheckCircle2 className="w-3.5 h-3.5 text-emerald-600 shrink-0" />
              <span>{loginSettingsNotice}</span>
            </div>
          )}
          {loginSettingsError && (
            <div className="text-xs font-medium text-rose-700 bg-rose-50 border border-rose-200 rounded-lg px-3 py-2">
              {loginSettingsError}
            </div>
          )}

          <div className="grid grid-cols-1 md:grid-cols-3 gap-2.5">
            <div>
              <label className="block text-[11px] font-semibold text-slate-700 mb-1">
                Nama di Atas Menu Dashboard
              </label>
              <input
                type="text"
                required
                value={loginDraft.appName || 'RuangKelas'}
                onChange={(e) => setLoginDraft((p) => ({ ...p, appName: e.target.value }))}
                className="w-full px-2.5 py-1.5 text-xs border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-violet-500 font-bold text-indigo-900"
              />
            </div>
            <div>
              <label className="block text-[11px] font-semibold text-slate-700 mb-1">
                Nama Sekolah di Halaman Login
              </label>
              <input
                type="text"
                required
                value={loginDraft.schoolName}
                onChange={(e) => setLoginDraft((p) => ({ ...p, schoolName: e.target.value }))}
                className="w-full px-2.5 py-1.5 text-xs border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-violet-500"
              />
            </div>
            <div>
              <label className="block text-[11px] font-semibold text-slate-700 mb-1">
                Subjudul / Tagline Login
              </label>
              <input
                type="text"
                value={loginDraft.schoolTagline}
                onChange={(e) => setLoginDraft((p) => ({ ...p, schoolTagline: e.target.value }))}
                className="w-full px-2.5 py-1.5 text-xs border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-violet-500"
              />
            </div>
          </div>

          {/* Slider Transparansi Login 1-100% */}
          <div className="p-2.5 rounded-lg bg-gradient-to-r from-violet-50/80 via-indigo-50/70 to-fuchsia-50/70 border border-violet-200/70 space-y-1.5">
            <div className="flex flex-wrap items-center justify-between gap-2">
              <div className="flex flex-wrap items-center gap-x-2 gap-y-0.5">
                <label className="text-[11px] font-bold text-violet-950">
                  Transparansi Background Login (1% – 100%)
                </label>
                <span className="text-[11px] text-slate-600">
                  · Kejelasan gambar:{' '}
                  <strong className="font-mono tabular-nums text-violet-900">
                    {100 - previewTransparency}%
                  </strong>
                </span>
              </div>
              <div className="flex items-center gap-1">
                <input
                  type="number"
                  min={1}
                  max={100}
                  value={loginDraft.backgroundOpacity}
                  onChange={(e) => {
                    const val = Math.max(1, Math.min(100, Math.round(Number(e.target.value) || 1)));
                    setLoginDraft((p) => ({ ...p, backgroundOpacity: val }));
                  }}
                  className="w-14 px-2 py-1 text-xs font-mono tabular-nums font-bold text-center border border-violet-300 rounded-md bg-white"
                />
                <span className="text-xs font-bold text-violet-900">%</span>
              </div>
            </div>
            <input
              type="range"
              min={1}
              max={100}
              value={loginDraft.backgroundOpacity}
              onChange={(e) =>
                setLoginDraft((p) => ({ ...p, backgroundOpacity: Number(e.target.value) }))
              }
              className="w-full accent-violet-600 cursor-pointer"
            />
          </div>

          <div className="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-2.5">
            {/* Logo Website */}
            <div className="p-2.5 rounded-lg border border-indigo-200/80 bg-gradient-to-br from-indigo-50/60 to-white space-y-2 flex flex-col justify-between">
              <div className="space-y-1.5">
                <div className="flex items-center justify-between gap-1">
                  <div>
                    <span className="text-[11px] font-bold text-indigo-950 block leading-tight">
                      Logo Website
                    </span>
                    <span className="text-[10px] text-slate-500">Sidebar &amp; Favicon</span>
                  </div>
                  {loginDraft.websiteLogoUrl && (
                    <button
                      type="button"
                      onClick={() =>
                        setExtraDeleteConfirm({
                          title: 'Hapus Logo Website',
                          itemName: 'Logo Website (Header Sidebar & Tab Browser)',
                          message: 'Apakah Anda yakin ingin menghapus logo website saat ini?',
                          onConfirm: () => setLoginDraft((p) => ({ ...p, websiteLogoUrl: '' })),
                        })
                      }
                      className="inline-flex items-center gap-0.5 text-[10px] font-semibold text-rose-600 hover:text-rose-700 cursor-pointer"
                    >
                      <Trash2 className="w-3 h-3" />
                      Hapus
                    </button>
                  )}
                </div>
                <div className="h-20 rounded-lg bg-white border border-indigo-100 flex items-center justify-center p-1.5 overflow-hidden">
                  {loginDraft.websiteLogoUrl ? (
                    <img
                      src={resolveMediaAssetUrl(loginDraft.websiteLogoUrl)}
                      alt="Logo website"
                      className="max-h-full max-w-full object-contain"
                    />
                  ) : (
                    <span className="text-[11px] text-slate-400 text-center">Belum ada logo</span>
                  )}
                </div>
                <input
                  type="text"
                  value={loginDraft.websiteLogoUrl || ''}
                  onChange={(e) =>
                    setLoginDraft((p) => ({ ...p, websiteLogoUrl: e.target.value }))
                  }
                  placeholder="URL / path logo (opsional)"
                  aria-label="Input URL Logo Website"
                  className="w-full px-2 py-1 text-[11px] border border-slate-300 rounded-md bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500 font-mono"
                />
              </div>
              <input
                ref={websiteLogoInputRef}
                type="file"
                accept="image/png,image/jpeg,image/webp,image/gif"
                onChange={handleAdminWebsiteLogoUpload}
                className="hidden"
              />
              <div className="grid grid-cols-2 gap-1.5">
                <button
                  type="button"
                  onClick={() => openMediaModal('websiteLogo')}
                  className="inline-flex items-center justify-center gap-1 px-2 py-1.5 text-[11px] font-semibold text-indigo-900 bg-white hover:bg-indigo-50 border border-indigo-200 rounded-lg cursor-pointer"
                >
                  <FolderOpen className="w-3 h-3 text-indigo-600 shrink-0" />
                  Drive
                </button>
                <button
                  type="button"
                  onClick={() => websiteLogoInputRef.current?.click()}
                  className="inline-flex items-center justify-center gap-1 px-2 py-1.5 text-[11px] font-semibold text-indigo-700 bg-indigo-50 hover:bg-indigo-100 border border-indigo-200 rounded-lg cursor-pointer"
                >
                  <ImagePlus className="w-3 h-3 shrink-0" />
                  Unggah
                </button>
              </div>
            </div>

            {/* Logo Sekolah */}
            <div className="p-2.5 rounded-lg border border-violet-200/80 bg-gradient-to-br from-violet-50/60 to-white space-y-2 flex flex-col justify-between">
              <div className="space-y-1.5">
                <div className="flex items-center justify-between gap-1">
                  <div>
                    <span className="text-[11px] font-bold text-violet-950 block leading-tight">
                      Logo Sekolah
                    </span>
                    <span className="text-[10px] text-slate-500">Kartu Halaman Login</span>
                  </div>
                  {loginDraft.logoUrl && (
                    <button
                      type="button"
                      onClick={() =>
                        setExtraDeleteConfirm({
                          title: 'Hapus Logo Sekolah',
                          itemName: 'Logo Sekolah (Kartu Halaman Login)',
                          message: 'Apakah Anda yakin ingin menghapus logo sekolah saat ini?',
                          onConfirm: () => setLoginDraft((p) => ({ ...p, logoUrl: '' })),
                        })
                      }
                      className="inline-flex items-center gap-0.5 text-[10px] font-semibold text-rose-600 hover:text-rose-700 cursor-pointer"
                    >
                      <Trash2 className="w-3 h-3" />
                      Hapus
                    </button>
                  )}
                </div>
                <div className="h-20 rounded-lg bg-white border border-violet-100 flex items-center justify-center p-1.5 overflow-hidden">
                  {loginDraft.logoUrl ? (
                    <img
                      src={resolveMediaAssetUrl(loginDraft.logoUrl)}
                      alt="Logo sekolah"
                      className="max-h-full max-w-full object-contain"
                    />
                  ) : (
                    <span className="text-[11px] text-slate-400">Ikon default</span>
                  )}
                </div>
              </div>
              <input
                ref={logoInputRef}
                type="file"
                accept="image/png,image/jpeg,image/webp,image/gif"
                onChange={handleAdminLogoUpload}
                className="hidden"
              />
              <div className="grid grid-cols-2 gap-1.5">
                <button
                  type="button"
                  onClick={() => openMediaModal('logo')}
                  className="inline-flex items-center justify-center gap-1 px-2 py-1.5 text-[11px] font-semibold text-violet-900 bg-white hover:bg-violet-50 border border-violet-200 rounded-lg cursor-pointer"
                >
                  <FolderOpen className="w-3 h-3 text-violet-600 shrink-0" />
                  Drive
                </button>
                <button
                  type="button"
                  onClick={() => logoInputRef.current?.click()}
                  className="inline-flex items-center justify-center gap-1 px-2 py-1.5 text-[11px] font-semibold text-violet-700 bg-violet-50 hover:bg-violet-100 border border-violet-200 rounded-lg cursor-pointer"
                >
                  <ImagePlus className="w-3 h-3 shrink-0" />
                  Unggah
                </button>
              </div>
            </div>

            {/* Background Login */}
            <div className="p-2.5 rounded-lg border border-teal-200/80 bg-gradient-to-br from-teal-50/60 to-white space-y-2 flex flex-col justify-between">
              <div className="space-y-1.5">
                <div className="flex items-center justify-between gap-1">
                  <div>
                    <span className="text-[11px] font-bold text-teal-950 block leading-tight">
                      Background Login
                    </span>
                    <span className="text-[10px] text-slate-500">Gambar Latar Masuk</span>
                  </div>
                  {loginDraft.backgroundUrl && (
                    <button
                      type="button"
                      onClick={() =>
                        setExtraDeleteConfirm({
                          title: 'Hapus Background Login',
                          itemName: 'Gambar Latar Halaman Masuk',
                          message: 'Apakah Anda yakin ingin menghapus gambar latar halaman login?',
                          onConfirm: () => setLoginDraft((p) => ({ ...p, backgroundUrl: '' })),
                        })
                      }
                      className="inline-flex items-center gap-0.5 text-[10px] font-semibold text-rose-600 hover:text-rose-700 cursor-pointer"
                    >
                      <Trash2 className="w-3 h-3" />
                      Hapus
                    </button>
                  )}
                </div>
                <div className="h-20 rounded-lg bg-gradient-to-br from-sky-50 via-teal-50 to-slate-100 border border-teal-100 overflow-hidden flex items-center justify-center">
                  {loginDraft.backgroundUrl ? (
                    <img
                      src={resolveMediaAssetUrl(loginDraft.backgroundUrl)}
                      alt="Background login"
                      className="w-full h-full object-cover"
                    />
                  ) : (
                    <span className="text-[11px] text-slate-500">Tanpa gambar latar</span>
                  )}
                </div>
              </div>
              <input
                ref={bgInputRef}
                type="file"
                accept="image/png,image/jpeg,image/webp,image/gif"
                onChange={handleAdminBgUpload}
                className="hidden"
              />
              <div className="grid grid-cols-2 gap-1.5">
                <button
                  type="button"
                  onClick={() => openMediaModal('background')}
                  className="inline-flex items-center justify-center gap-1 px-2 py-1.5 text-[11px] font-semibold text-teal-900 bg-white hover:bg-teal-50 border border-teal-200 rounded-lg cursor-pointer"
                >
                  <FolderOpen className="w-3 h-3 text-teal-600 shrink-0" />
                  Drive
                </button>
                <button
                  type="button"
                  onClick={() => bgInputRef.current?.click()}
                  className="inline-flex items-center justify-center gap-1 px-2 py-1.5 text-[11px] font-semibold text-teal-700 bg-teal-50 hover:bg-teal-100 border border-teal-200 rounded-lg cursor-pointer"
                >
                  <ImagePlus className="w-3 h-3 shrink-0" />
                  Unggah
                </button>
              </div>
            </div>

            {/* Live Preview Login Page & Header Website */}
            <div className="p-2.5 rounded-lg border border-fuchsia-200/80 bg-gradient-to-br from-fuchsia-50/50 via-white to-indigo-50/50 space-y-2 flex flex-col justify-between">
              <div className="space-y-1.5">
                <span className="block text-[11px] font-bold text-slate-800">
                  Pratinjau ({previewTransparency}% Transparan)
                </span>
                <div className="rounded-md bg-white border border-indigo-100 px-2 py-1 flex items-center gap-1.5">
                  {loginDraft.websiteLogoUrl ? (
                    <img
                      src={resolveMediaAssetUrl(loginDraft.websiteLogoUrl)}
                      alt="Pratinjau logo website"
                      className="w-4 h-4 rounded object-contain shrink-0"
                    />
                  ) : (
                    <div className="w-4 h-4 rounded bg-indigo-50 border border-indigo-100 flex items-center justify-center shrink-0">
                      <Shield className="w-2.5 h-2.5 text-indigo-400" />
                    </div>
                  )}
                  <span className="text-[10px] font-extrabold text-indigo-800 truncate">
                    {loginDraft.appName || 'RuangKelas'}
                  </span>
                </div>
                <div className="relative h-20 rounded-lg bg-gradient-to-br from-sky-50 via-indigo-50 to-teal-50 overflow-hidden border border-indigo-200 flex flex-col items-center justify-center p-2 text-center">
                  {loginDraft.backgroundUrl && (
                    <img
                      src={resolveMediaAssetUrl(loginDraft.backgroundUrl)}
                      alt="Pratinjau background"
                      className="absolute inset-0 w-full h-full object-cover pointer-events-none"
                      style={{ opacity: previewBgOpacity }}
                    />
                  )}
                  <div className="relative z-10 flex flex-col items-center gap-1">
                    <div className="w-7 h-7 rounded-md bg-white/95 p-0.5 shadow-2xs flex items-center justify-center overflow-hidden">
                      {loginDraft.logoUrl ? (
                        <img
                          src={resolveMediaAssetUrl(loginDraft.logoUrl)}
                          alt="Pratinjau logo"
                          className="w-full h-full object-contain"
                        />
                      ) : (
                        <Shield className="w-3.5 h-3.5 text-indigo-600" />
                      )}
                    </div>
                    <div className="px-1.5 py-0.5 rounded bg-white/90 border border-indigo-100 text-[9px] font-bold text-slate-900 truncate max-w-[150px]">
                      {loginDraft.schoolName}
                    </div>
                  </div>
                </div>
              </div>
              <button
                type="submit"
                disabled={savingLoginSettings}
                className="w-full inline-flex items-center justify-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-white bg-gradient-to-r from-violet-600 to-fuchsia-600 hover:from-violet-700 hover:to-fuchsia-700 disabled:opacity-50 rounded-lg cursor-pointer"
              >
                <Save className="w-3.5 h-3.5" />
                {savingLoginSettings ? 'Menyimpan...' : 'Simpan Tampilan & Logo'}
              </button>
            </div>
          </div>
        </div>
      </form>

      {/* BAGIAN 3: AKUN PORTAL PESERTA DIDIK */}
      <div className="bg-white border border-teal-200/80 rounded-xl overflow-hidden shadow-2xs">
        <div className="h-1 w-full bg-gradient-to-r from-emerald-500 via-teal-500 to-cyan-500" />
        <div className="p-3.5 space-y-2.5">
          <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 pb-2 border-b border-slate-100">
            <div className="flex items-center gap-2.5 min-w-0">
              <div className="w-8 h-8 rounded-lg bg-gradient-to-br from-emerald-500 to-teal-600 text-white flex items-center justify-center shrink-0">
                <GraduationCap className="w-4 h-4" />
              </div>
              <div className="min-w-0">
                <h3 className="text-sm font-bold text-slate-900 leading-tight">
                  Akun Portal Peserta Didik
                </h3>
                <p className="text-[11px] text-slate-500 leading-snug">
                  Akun, kata sandi, kunci pilihan kelas/siswa, &amp; modul khusus Portal Peserta Didik.
                </p>
              </div>
            </div>
            <button
              type="button"
              onClick={openAddStudentPortal}
              className="inline-flex items-center justify-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-white bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-700 hover:to-teal-700 rounded-lg shadow-2xs transition-all whitespace-nowrap shrink-0 cursor-pointer"
            >
              <Plus className="w-3.5 h-3.5" />
              Tambah Akun Portal Siswa
            </button>
          </div>

          {studentPortalNotice && (
            <div className="flex items-center gap-1.5 text-xs font-medium text-emerald-800 bg-emerald-50 border border-emerald-200 rounded-lg px-3 py-2">
              <CheckCircle2 className="w-3.5 h-3.5 text-emerald-600 shrink-0" />
              <span>{studentPortalNotice}</span>
            </div>
          )}

          {studentListError && (
            <div className="text-xs font-medium text-rose-700 bg-rose-50 border border-rose-200 rounded-lg px-3 py-2">
              {studentListError}
            </div>
          )}

          {showStudentForm && (
            <form
              ref={studentFormRef}
              onSubmit={handleSubmitStudentPortal}
              className="bg-teal-50/40 border border-teal-200 rounded-xl p-3 space-y-2.5"
            >
              <div className="flex items-center justify-between border-b border-teal-200/70 pb-2">
                <h4 className="text-xs sm:text-sm font-bold text-teal-950">
                  {editingStudentUserId
                    ? `Edit Akun Portal: ${studentPortalUsername || studentPortalName}`
                    : 'Tambah Akun Portal Peserta Didik'}
                </h4>
                <button
                  type="button"
                  onClick={() => {
                    setShowStudentForm(false);
                    setEditingStudentUserId(null);
                  }}
                  className="text-[11px] font-semibold text-slate-500 hover:text-slate-800 cursor-pointer"
                >
                  Tutup
                </button>
              </div>

              {studentPortalError && (
                <div className="text-xs font-medium text-rose-700 bg-rose-50 border border-rose-200 rounded-lg px-3 py-2">
                  {studentPortalError}
                </div>
              )}

              <div className="grid grid-cols-1 md:grid-cols-3 gap-2.5">
                <div>
                  <label className="block text-[11px] font-semibold text-slate-700 mb-1">
                    Username / Kode Portal
                  </label>
                  <input
                    type="text"
                    required
                    placeholder="Contoh: siswa atau siswa_xa"
                    value={studentPortalUsername}
                    onChange={(e) => setStudentPortalUsername(e.target.value)}
                    className="w-full px-2.5 py-1.5 text-xs border border-slate-300 rounded-lg bg-white font-mono focus:outline-none focus:ring-2 focus:ring-teal-500"
                  />
                </div>
                <div>
                  <label className="block text-[11px] font-semibold text-slate-700 mb-1">
                    Sandi / Password
                  </label>
                  <input
                    type="text"
                    required
                    placeholder="Sandi login portal siswa"
                    value={studentPortalPassword}
                    onChange={(e) => setStudentPortalPassword(e.target.value)}
                    className="w-full px-2.5 py-1.5 text-xs border border-slate-300 rounded-lg bg-white font-mono focus:outline-none focus:ring-2 focus:ring-teal-500"
                  />
                </div>
                <div>
                  <label className="block text-[11px] font-semibold text-slate-700 mb-1">
                    Label / Nama Akun Portal
                  </label>
                  <input
                    type="text"
                    required
                    placeholder="Contoh: Portal Peserta Didik"
                    value={studentPortalName}
                    onChange={(e) => setStudentPortalName(e.target.value)}
                    className="w-full px-2.5 py-1.5 text-xs border border-slate-300 rounded-lg bg-white focus:outline-none focus:ring-2 focus:ring-teal-500"
                  />
                </div>
              </div>

              <div className="grid grid-cols-1 md:grid-cols-2 gap-2.5">
                <div>
                  <label className="block text-[11px] font-semibold text-slate-700 mb-1">
                    Cakupan Kelas
                  </label>
                  <select
                    value={studentPortalClassId}
                    onChange={(e) => handleStudentPortalClassChange(e.target.value)}
                    className="w-full px-2.5 py-1.5 text-xs border border-slate-300 rounded-lg bg-white focus:outline-none focus:ring-2 focus:ring-teal-500"
                  >
                    <option value="">Semua Kelas</option>
                    {classes.map((cls) => (
                      <option key={cls.id} value={cls.id}>
                        {cls.name} ({cls.gradeLevel})
                      </option>
                    ))}
                  </select>
                </div>
                <div>
                  <label className="block text-[11px] font-semibold text-slate-700 mb-1">
                    Peserta Didik Tertentu <span className="font-normal text-slate-400">(opsional)</span>
                  </label>
                  <select
                    value={studentPortalStudentId}
                    onChange={(e) => handleStudentPortalStudentSelect(e.target.value)}
                    className="w-full px-2.5 py-1.5 text-xs border border-slate-300 rounded-lg bg-white focus:outline-none focus:ring-2 focus:ring-teal-500"
                  >
                    <option value="">Semua Siswa (Akun Bersama)</option>
                    {filteredPortalStudents.map((stu) => (
                      <option key={stu.id} value={stu.id}>
                        {stu.name} ({stu.nis})
                      </option>
                    ))}
                  </select>
                </div>
              </div>

              <label
                className={`flex items-start gap-2.5 p-2.5 rounded-lg border transition-colors cursor-pointer ${
                  studentPortalLockLogin
                    ? 'bg-amber-50/90 border-amber-300 text-amber-950'
                    : 'bg-white border-slate-200 text-slate-700 hover:bg-slate-50'
                }`}
              >
                <input
                  type="checkbox"
                  checked={studentPortalLockLogin}
                  onChange={(e) => setStudentPortalLockLogin(e.target.checked)}
                  className="mt-0.5 w-3.5 h-3.5 rounded text-amber-600 focus:ring-amber-500 border-slate-300 shrink-0 cursor-pointer"
                />
                <div className="min-w-0 flex-1">
                  <div className="flex flex-wrap items-center gap-1.5">
                    <span className="inline-flex items-center gap-1 text-[11px] font-bold">
                      <Lock className="w-3 h-3 text-amber-600 shrink-0" />
                      Kunci Pilihan Menu Login (Tingkat, Kelas &amp; Nama Siswa)
                    </span>
                    <span
                      className={`px-1.5 py-0.5 text-[10px] font-bold rounded border ${
                        studentPortalLockLogin
                          ? 'bg-amber-100 text-amber-800 border-amber-300'
                          : 'bg-slate-100 text-slate-600 border-slate-200'
                      }`}
                    >
                      {studentPortalLockLogin ? 'Terkunci Saat Masuk' : 'Fleksibel'}
                    </span>
                  </div>
                  <p className="text-[10px] text-slate-600 mt-0.5 leading-snug">
                    Mengunci pilihan Tingkat, Kelas, dan Nama Siswa di halaman login agar tidak bisa berpindah ke identitas lain.
                  </p>
                </div>
              </label>

              <div className="space-y-2 pt-2 border-t border-teal-200/70">
                <div className="flex flex-wrap items-center justify-between gap-2">
                  <div className="flex items-center gap-2">
                    <span className="text-[11px] font-bold text-teal-950 uppercase tracking-wider">
                      Modul Portal Siswa Yang Diizinkan
                    </span>
                    <span className="px-1.5 py-0.5 text-[10px] font-bold font-mono tabular-nums rounded bg-white text-teal-800 border border-teal-200">
                      {studentPortalMenus.length} / {AVAILABLE_MODULES.length}
                    </span>
                  </div>
                  <div className="flex flex-wrap items-center gap-2 text-[11px]">
                    <button
                      type="button"
                      onClick={() => setStudentPortalMenus([...SISWA_DEFAULT_MENUS])}
                      className="font-semibold text-emerald-700 hover:text-emerald-900 cursor-pointer"
                    >
                      Default Siswa
                    </button>
                    <span className="text-slate-300">|</span>
                    <button
                      type="button"
                      onClick={() => setStudentPortalMenus([...ALL_MODULE_KEYS])}
                      className="font-semibold text-teal-700 hover:text-teal-900 cursor-pointer"
                    >
                      Pilih Semua
                    </button>
                    <span className="text-slate-300">|</span>
                    <button
                      type="button"
                      onClick={() => setStudentPortalMenus(['dashboard'])}
                      className="font-semibold text-slate-500 hover:text-slate-700 cursor-pointer"
                    >
                      Hapus Semua
                    </button>
                  </div>
                </div>

                <div className="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-2">
                  {MODULE_GROUPS.map((group) => {
                    const selectedInGroup = group.items.filter(
                      (i) => i.key === 'dashboard' || studentPortalMenus.includes(i.key)
                    ).length;
                    const allGroupSelected = selectedInGroup === group.items.length;
                    const hasSubGroups = group.items.some((i) => Boolean(i.subGroup));
                    const subGroups = hasSubGroups ? groupModuleItemsBySubGroup(group.items) : [];

                    return (
                      <div
                        key={group.id}
                        className={`rounded-lg border border-teal-200/80 bg-white/95 p-2 flex flex-col gap-1.5 ${
                          hasSubGroups ? 'md:col-span-2 xl:col-span-3' : ''
                        }`}
                      >
                        <div className="flex items-center justify-between gap-1.5 pb-1 border-b border-teal-100">
                          <div className="flex items-center gap-1.5 min-w-0">
                            <span className="text-[11px] font-bold text-teal-950 truncate">
                              {group.title}
                            </span>
                            <span className="text-[10px] font-mono tabular-nums font-semibold px-1 py-0.5 rounded bg-teal-50 border border-teal-200 text-teal-700 shrink-0">
                              {selectedInGroup}/{group.items.length}
                            </span>
                          </div>
                          <button
                            type="button"
                            onClick={() => togglePortalGroupMenus(group)}
                            className="text-[10px] font-semibold text-teal-700 hover:text-teal-900 shrink-0 cursor-pointer"
                          >
                            {allGroupSelected ? 'Kosongkan' : 'Pilih Grup'}
                          </button>
                        </div>

                        {hasSubGroups ? (
                          <div className="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-2">
                            {subGroups.map((subGrp) => (
                              <div key={subGrp.title} className="space-y-1">
                                <div className="px-1 text-[10px] font-bold uppercase tracking-wider text-teal-700">
                                  {subGrp.title}
                                </div>
                                {subGrp.items.map((mod) => {
                                  const checked = studentPortalMenus.includes(mod.key);
                                  return (
                                    <label
                                      key={mod.key}
                                      className={`flex items-center justify-between gap-1.5 px-2 py-1 rounded-md border transition-colors ${
                                        checked
                                          ? 'bg-teal-50/90 border-teal-300 text-teal-950 font-medium cursor-pointer'
                                          : 'bg-white border-slate-200/80 text-slate-600 hover:bg-slate-50 cursor-pointer'
                                      }`}
                                    >
                                      <span className="flex items-center gap-2 min-w-0">
                                        <input
                                          type="checkbox"
                                          checked={checked}
                                          onChange={() => toggleStudentPortalMenu(mod.key)}
                                          className="w-3.5 h-3.5 rounded text-teal-600 focus:ring-teal-500 border-slate-300 shrink-0 cursor-pointer"
                                        />
                                        <span className="text-[11px] leading-tight truncate">
                                          {mod.label}
                                        </span>
                                      </span>
                                    </label>
                                  );
                                })}
                              </div>
                            ))}
                          </div>
                        ) : (
                          <div className="space-y-1">
                            {group.items.map((mod) => {
                              const isLockedDashboard = mod.key === 'dashboard';
                              const checked =
                                isLockedDashboard || studentPortalMenus.includes(mod.key);
                              return (
                                <label
                                  key={mod.key}
                                  className={`flex items-center justify-between gap-1.5 px-2 py-1 rounded-md border transition-colors ${
                                    isLockedDashboard
                                      ? 'bg-teal-100/80 border-teal-300 text-teal-950 font-semibold cursor-not-allowed'
                                      : checked
                                      ? 'bg-teal-50/90 border-teal-300 text-teal-950 font-medium cursor-pointer'
                                      : 'bg-white border-slate-200/80 text-slate-600 hover:bg-slate-50 cursor-pointer'
                                  }`}
                                >
                                  <span className="flex items-center gap-2 min-w-0">
                                    <input
                                      type="checkbox"
                                      checked={checked}
                                      disabled={isLockedDashboard}
                                      onChange={() => toggleStudentPortalMenu(mod.key)}
                                      className="w-3.5 h-3.5 rounded text-teal-600 focus:ring-teal-500 border-slate-300 shrink-0 cursor-pointer disabled:opacity-80 disabled:cursor-not-allowed"
                                    />
                                    <span className="text-[11px] leading-tight truncate">
                                      {mod.label}
                                    </span>
                                  </span>
                                  {isLockedDashboard && (
                                    <span className="inline-flex items-center gap-0.5 px-1 py-0.5 rounded bg-white border border-teal-200 text-[9px] font-bold text-teal-700 shrink-0">
                                      <Lock className="w-2.5 h-2.5" />
                                      Kunci
                                    </span>
                                  )}
                                </label>
                              );
                            })}
                          </div>
                        )}
                      </div>
                    );
                  })}
                </div>
              </div>

              <div className="flex flex-wrap items-center justify-between gap-2 pt-1">
                <span className="text-[11px] text-teal-800 font-medium">
                  Menu Dashboard terkunci sebagai halaman awal; kata sandi wajib diisi.
                </span>
                <div className="flex items-center gap-2 shrink-0">
                  <button
                    type="button"
                    onClick={() => {
                      setShowStudentForm(false);
                      setEditingStudentUserId(null);
                    }}
                    className="px-3 py-1.5 text-xs font-medium text-slate-700 bg-white border border-slate-200 hover:bg-slate-100 rounded-lg transition-colors cursor-pointer"
                  >
                    Batal
                  </button>
                  <button
                    type="submit"
                    disabled={savingStudentPortal}
                    className="px-3.5 py-1.5 text-xs font-semibold text-white bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-700 hover:to-teal-700 disabled:opacity-50 rounded-lg transition-colors cursor-pointer"
                  >
                    {savingStudentPortal
                      ? 'Menyimpan...'
                      : editingStudentUserId
                      ? 'Simpan Perubahan'
                      : 'Simpan Akun Portal'}
                  </button>
                </div>
              </div>
            </form>
          )}

          <div className="border border-teal-100 rounded-lg overflow-hidden">
            <div className="overflow-x-auto overflow-y-auto overscroll-contain portal-online-scroll max-h-[480px]">
              <table className="w-full text-xs">
                <thead className="sticky top-0 z-10 bg-gradient-to-r from-emerald-50 via-teal-50 to-cyan-50 shadow-[inset_0_-1px_0_0_#99f6e4]">
                  <tr className="text-left text-[11px] font-bold text-teal-950">
                    <th className="py-2 px-3 w-10">No</th>
                    <th className="py-2 px-3">Username Portal</th>
                    <th className="py-2 px-3">Label / Nama</th>
                    <th className="py-2 px-3">Cakupan Kelas &amp; Siswa</th>
                    <th className="py-2 px-3">Modul Diizinkan</th>
                    <th className="py-2 px-3 font-mono">Sandi</th>
                    <th className="py-2 px-3 text-right">Aksi</th>
                  </tr>
                </thead>
                <tbody className="divide-y divide-slate-100">
                  {studentPortalUsers.map((usr, idx) => {
                    const assignedClass = usr.classId
                      ? classes.find((c) => c.id === usr.classId)?.name
                      : undefined;
                    const assignedStudent = usr.studentId
                      ? students.find((s) => s.id === usr.studentId)
                      : undefined;
                    const isConfirming = confirmDeleteStudentUserId === usr.id;
                    const activeMenus =
                      usr.allowedMenus && usr.allowedMenus.length > 0
                        ? normalizeAllowedMenuSelection(usr.allowedMenus, true, 'siswa')
                        : SISWA_DEFAULT_MENUS;
                    const allowedLabelItems = activeMenus
                      .map((k) => AVAILABLE_MODULES.find((m) => m.key === k))
                      .filter((m): m is { key: MenuKey; label: string; group: string } => Boolean(m));

                    return (
                      <tr
                        key={usr.id}
                        className={`transition-colors ${
                          editingStudentUserId === usr.id
                            ? 'bg-teal-50/70'
                            : 'hover:bg-teal-50/35'
                        }`}
                      >
                        <td className="py-2 px-3 font-mono tabular-nums text-slate-500">
                          {idx + 1}
                        </td>
                        <td className="py-2 px-3 font-mono font-semibold text-teal-900 whitespace-nowrap">
                          {usr.username}
                        </td>
                        <td className="py-2 px-3 font-semibold text-slate-900">{usr.name}</td>
                        <td className="py-2 px-3">
                          <div className="flex flex-wrap items-center gap-1">
                            <span className="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[11px] font-semibold bg-emerald-50 text-emerald-800 border border-emerald-200">
                              <GraduationCap className="w-3 h-3" />
                              {assignedStudent
                                ? `${assignedStudent.name} (${assignedClass || 'Kelas'})`
                                : assignedClass
                                ? `Kelas ${assignedClass}`
                                : 'Semua Kelas'}
                            </span>
                            <span
                              className={`inline-flex items-center gap-0.5 px-1.5 py-0.5 rounded border text-[10px] font-semibold ${
                                usr.lockLoginSelection
                                  ? 'bg-amber-50 text-amber-800 border-amber-200'
                                  : 'bg-slate-100 text-slate-600 border-slate-200'
                              }`}
                            >
                              {usr.lockLoginSelection && <Lock className="w-2.5 h-2.5" />}
                              {usr.lockLoginSelection ? 'Terkunci' : 'Fleksibel'}
                            </span>
                          </div>
                        </td>
                        <td className="py-2 px-3">
                          <div className="flex flex-wrap items-center gap-1">
                            <span className="text-[11px] font-semibold text-teal-900 tabular-nums mr-1">
                              {activeMenus.length}/{AVAILABLE_MODULES.length}:
                            </span>
                            {allowedLabelItems.slice(0, 3).map((item) => (
                              <span
                                key={item.key}
                                className="inline-block px-1.5 py-0.5 text-[10px] font-medium bg-slate-100 text-slate-700 rounded"
                              >
                                {item.label}
                              </span>
                            ))}
                            {allowedLabelItems.length > 3 && (
                              <span className="inline-block px-1.5 py-0.5 text-[10px] font-semibold bg-teal-50 text-teal-700 rounded tabular-nums">
                                +{allowedLabelItems.length - 3} lainnya
                              </span>
                            )}
                          </div>
                        </td>
                        <td className="py-2 px-3 font-mono text-xs font-semibold text-slate-700">
                          {usr.password ? (
                            usr.password
                          ) : (
                            <span className="text-slate-400 italic font-sans font-normal">
                              Tanpa sandi
                            </span>
                          )}
                        </td>
                        <td className="py-2 px-3 text-right whitespace-nowrap">
                          {isConfirming ? (
                            <div className="inline-flex items-center justify-end gap-1">
                              <button
                                type="button"
                                disabled={deletingStudentUserId === usr.id}
                                onClick={() => void handleConfirmDeleteStudentPortal(usr)}
                                className="px-2 py-1 text-[11px] font-semibold text-white bg-rose-600 hover:bg-rose-700 disabled:opacity-50 rounded-md cursor-pointer"
                              >
                                {deletingStudentUserId === usr.id ? 'Hapus...' : 'Ya, Hapus'}
                              </button>
                              <button
                                type="button"
                                disabled={deletingStudentUserId === usr.id}
                                onClick={() => setConfirmDeleteStudentUserId(null)}
                                className="px-2 py-1 text-[11px] font-medium text-slate-700 bg-slate-100 hover:bg-slate-200 rounded-md cursor-pointer"
                              >
                                Batal
                              </button>
                            </div>
                          ) : (
                            <div className="inline-flex items-center justify-end gap-1">
                              <button
                                type="button"
                                onClick={() => openEditStudentPortal(usr)}
                                title="Edit Akun Portal Siswa"
                                className="inline-flex items-center gap-1 px-2 py-1 text-[11px] font-semibold text-teal-700 bg-teal-50 hover:bg-teal-100 rounded-md transition-colors cursor-pointer"
                              >
                                <Edit3 className="w-3 h-3" />
                                Edit
                              </button>
                              <button
                                type="button"
                                onClick={() => {
                                  setStudentListError('');
                                  setConfirmDeleteStudentUserId(usr.id);
                                }}
                                title="Hapus Akun Portal Siswa"
                                className="inline-flex items-center gap-1 px-2 py-1 text-[11px] font-semibold text-rose-700 bg-rose-50 hover:bg-rose-100 rounded-md transition-colors cursor-pointer"
                              >
                                <Trash2 className="w-3 h-3" />
                                Hapus
                              </button>
                            </div>
                          )}
                        </td>
                      </tr>
                    );
                  })}
                  {studentPortalUsers.length === 0 && (
                    <tr>
                      <td colSpan={7} className="py-6 px-3 text-center text-xs text-slate-500">
                        Belum ada akun Portal Peserta Didik khusus. Klik{' '}
                        <strong>Tambah Akun Portal Siswa</strong> untuk membuat akun &amp; mengatur hak akses.
                      </td>
                    </tr>
                  )}
                </tbody>
              </table>
            </div>
            {studentPortalUsers.length > 8 && (
              <div className="px-3 py-1.5 bg-emerald-50/70 border-t border-teal-100 flex flex-wrap items-center justify-between gap-2 text-[11px] text-teal-900">
                <span>Menampilkan maksimal 1–8 akun per tampilan tabel</span>
                <span className="font-medium text-teal-700 tabular-nums">
                  Gulir tabel ke bawah untuk melihat total {studentPortalUsers.length} akun
                </span>
              </div>
            )}
          </div>
        </div>
      </div>

      {/* BAGIAN 4: PENGATURAN BACKGROUND & TRANSPARANSI SEMUA TAMPILAN */}
      <form
        onSubmit={handleSaveAppBgSettings}
        className="bg-white border border-sky-200/80 rounded-xl overflow-hidden shadow-2xs"
      >
        <div className="h-1 w-full bg-gradient-to-r from-sky-500 via-cyan-500 to-indigo-500" />
        <div className="p-3.5 space-y-2.5">
          <div className="flex flex-wrap items-center justify-between gap-2 pb-2 border-b border-slate-100">
            <div className="flex items-center gap-2.5 min-w-0">
              <div className="w-8 h-8 rounded-lg bg-gradient-to-br from-sky-500 to-indigo-600 text-white flex items-center justify-center shrink-0">
                <Palette className="w-4 h-4" />
              </div>
              <div className="min-w-0">
                <h3 className="text-sm font-bold text-slate-900 leading-tight">
                  Pengaturan Background &amp; Transparansi Semua Tampilan
                </h3>
                <p className="text-[11px] text-slate-500 leading-snug">
                  Gambar latar untuk seluruh menu aplikasi beserta tingkat transparansi (1%–100%).
                </p>
              </div>
            </div>
            <button
              type="button"
              onClick={() => {
                setAppBgUrlDraft('');
                setAppBgOpacityDraft(80);
                setAppBgError('');
                setAppBgNotice(
                  'Pratinjau dikembalikan ke setingan default. Klik "Simpan Tampilan Semua Halaman" untuk menerapkan.'
                );
              }}
              className="inline-flex items-center gap-1 px-2.5 py-1.5 text-[11px] font-semibold text-slate-700 bg-slate-100 hover:bg-slate-200 rounded-lg cursor-pointer whitespace-nowrap shrink-0"
            >
              <RotateCcw className="w-3 h-3" />
              Reset Default
            </button>
          </div>

          {appBgNotice && (
            <div className="flex items-center gap-1.5 text-xs font-medium text-emerald-800 bg-emerald-50 border border-emerald-200 rounded-lg px-3 py-2">
              <CheckCircle2 className="w-3.5 h-3.5 text-emerald-600 shrink-0" />
              <span>{appBgNotice}</span>
            </div>
          )}
          {appBgError && (
            <div className="text-xs font-medium text-rose-700 bg-rose-50 border border-rose-200 rounded-lg px-3 py-2">
              {appBgError}
            </div>
          )}

          {/* Slider Transparansi Semua Tampilan 1-100% */}
          <div className="p-2.5 rounded-lg bg-gradient-to-r from-sky-50/80 via-cyan-50/70 to-indigo-50/70 border border-sky-200/80 space-y-1.5">
            <div className="flex flex-wrap items-center justify-between gap-2">
              <div className="flex flex-wrap items-center gap-x-2 gap-y-0.5">
                <label className="text-[11px] font-bold text-sky-950">
                  Transparansi Background Semua Tampilan (1% – 100%)
                </label>
                <span className="text-[11px] text-slate-600">
                  · Kejelasan latar:{' '}
                  <strong className="font-mono tabular-nums text-sky-900">
                    {100 - appPreviewTransparency}%
                  </strong>
                </span>
              </div>
              <div className="flex items-center gap-1">
                <input
                  type="number"
                  min={1}
                  max={100}
                  value={appBgOpacityDraft}
                  onChange={(e) => {
                    const val = Math.max(1, Math.min(100, Math.round(Number(e.target.value) || 1)));
                    setAppBgOpacityDraft(val);
                  }}
                  className="w-14 px-2 py-1 text-xs font-mono tabular-nums font-bold text-center border border-sky-300 rounded-md bg-white"
                />
                <span className="text-xs font-bold text-sky-900">%</span>
              </div>
            </div>
            <input
              type="range"
              min={1}
              max={100}
              value={appBgOpacityDraft}
              onChange={(e) => setAppBgOpacityDraft(Number(e.target.value))}
              className="w-full accent-sky-600 cursor-pointer"
            />
          </div>

          <div className="grid grid-cols-1 lg:grid-cols-2 gap-2.5">
            {/* Gambar Background Semua Tampilan */}
            <div className="p-2.5 rounded-lg border border-sky-200/80 bg-gradient-to-br from-sky-50/50 to-white space-y-2 flex flex-col justify-between">
              <div className="space-y-1.5">
                <div className="flex items-center justify-between gap-2">
                  <span className="text-[11px] font-bold text-slate-800">
                    Gambar Background Semua Tampilan
                  </span>
                  <div className="flex items-center gap-2">
                    <button
                      type="button"
                      onClick={() => setAppBgUrlDraft(DEFAULT_LOGIN_BG_URL)}
                      className="text-[11px] font-semibold text-indigo-600 hover:text-indigo-700 cursor-pointer"
                    >
                      Foto Sekolah
                    </button>
                    {appBgUrlDraft && (
                      <button
                        type="button"
                        onClick={() =>
                          setExtraDeleteConfirm({
                            title: 'Hapus Gambar Background Aplikasi',
                            itemName: 'Gambar Background Semua Tampilan',
                            message: 'Apakah Anda yakin ingin menghapus gambar background semua tampilan?',
                            onConfirm: () => setAppBgUrlDraft(''),
                          })
                        }
                        className="inline-flex items-center gap-0.5 text-[11px] font-semibold text-rose-600 hover:text-rose-700 cursor-pointer"
                      >
                        <Trash2 className="w-3 h-3" />
                        Hapus
                      </button>
                    )}
                  </div>
                </div>
                <div className="h-24 rounded-lg bg-gradient-to-br from-indigo-50 via-sky-50 to-emerald-50 border border-slate-200 overflow-hidden flex items-center justify-center">
                  {appBgUrlDraft ? (
                    <img
                      src={appBgUrlDraft}
                      alt="Background semua tampilan"
                      className="w-full h-full object-cover"
                    />
                  ) : (
                    <span className="text-[11px] text-slate-500 px-3 text-center">
                      Latar gradasi pastel cerah default (opsional: unggah foto)
                    </span>
                  )}
                </div>
              </div>
              <input
                ref={appBgInputRef}
                type="file"
                accept="image/png,image/jpeg,image/webp,image/gif"
                onChange={handleAppBgUpload}
                className="hidden"
              />
              <div className="grid grid-cols-2 gap-1.5">
                <button
                  type="button"
                  onClick={() => openMediaModal('appBackground')}
                  className="inline-flex items-center justify-center gap-1 px-2.5 py-1.5 text-[11px] font-semibold text-sky-900 bg-white hover:bg-sky-50 border border-sky-200 rounded-lg cursor-pointer"
                >
                  <FolderOpen className="w-3.5 h-3.5 text-sky-600 shrink-0" />
                  Pilih dari Drive
                </button>
                <button
                  type="button"
                  onClick={() => appBgInputRef.current?.click()}
                  className="inline-flex items-center justify-center gap-1 px-2.5 py-1.5 text-[11px] font-semibold text-sky-700 bg-sky-50 hover:bg-sky-100 border border-sky-200 rounded-lg cursor-pointer"
                >
                  <ImagePlus className="w-3.5 h-3.5 shrink-0" />
                  Unggah Baru
                </button>
              </div>
            </div>

            {/* Pratinjau Langsung Semua Tampilan */}
            <div className="p-2.5 rounded-lg border border-indigo-200/80 bg-gradient-to-br from-indigo-50/40 to-white space-y-2 flex flex-col justify-between">
              <div className="space-y-1.5">
                <span className="block text-[11px] font-bold text-slate-800">
                  Pratinjau Langsung ({appPreviewTransparency}% Transparan)
                </span>
                <div className="relative h-24 rounded-lg bg-[#f8fafc] overflow-hidden border border-sky-200 p-2 flex gap-1.5">
                  {appBgUrlDraft ? (
                    <img
                      src={appBgUrlDraft}
                      alt="Pratinjau background semua tampilan"
                      className="absolute inset-0 w-full h-full object-cover pointer-events-none"
                      style={{ opacity: appPreviewBgOpacity }}
                    />
                  ) : (
                    <div
                      className="absolute inset-0 w-full h-full pointer-events-none"
                      style={{
                        opacity: appPreviewBgOpacity,
                        backgroundImage:
                          'radial-gradient(at 0% 0%, rgba(99, 102, 241, 0.34) 0px, transparent 52%), radial-gradient(at 100% 0%, rgba(14, 165, 233, 0.32) 0px, transparent 50%), radial-gradient(at 100% 100%, rgba(244, 63, 94, 0.24) 0px, transparent 50%), radial-gradient(at 0% 100%, rgba(16, 185, 129, 0.26) 0px, transparent 50%)',
                      }}
                    />
                  )}
                  <div className="relative z-10 w-14 rounded-md bg-white/90 border border-indigo-100 p-1 space-y-1 shrink-0">
                    <div className="h-1.5 w-8 rounded bg-indigo-500/80" />
                    <div className="h-1 w-full rounded bg-slate-200" />
                    <div className="h-1 w-9 rounded bg-sky-200" />
                    <div className="h-1 w-8 rounded bg-slate-200" />
                  </div>
                  <div className="relative z-10 flex-1 flex flex-col gap-1 min-w-0">
                    <div className="h-4 rounded bg-white/90 border border-indigo-100 px-1.5 flex items-center justify-between">
                      <div className="h-1 w-12 rounded bg-slate-700/70" />
                      <div className="h-2 w-6 rounded bg-indigo-500/80" />
                    </div>
                    <div className="flex-1 grid grid-cols-2 gap-1">
                      <div className="rounded bg-white/95 border border-slate-200/90 p-1.5 space-y-1">
                        <div className="h-1 w-8 rounded bg-sky-500/70" />
                        <div className="h-2.5 w-6 rounded bg-slate-800/80" />
                      </div>
                      <div className="rounded bg-white/95 border border-slate-200/90 p-1.5 space-y-1">
                        <div className="h-1 w-8 rounded bg-emerald-500/70" />
                        <div className="h-2.5 w-6 rounded bg-slate-800/80" />
                      </div>
                    </div>
                  </div>
                </div>
              </div>
              <button
                type="submit"
                disabled={savingAppBg}
                className="w-full inline-flex items-center justify-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-white bg-gradient-to-r from-sky-600 to-indigo-600 hover:from-sky-700 hover:to-indigo-700 disabled:opacity-50 rounded-lg cursor-pointer"
              >
                <Save className="w-3.5 h-3.5" />
                {savingAppBg ? 'Menyimpan...' : 'Simpan Tampilan Semua Halaman'}
              </button>
            </div>
          </div>
        </div>
      </form>

      {/* Modal Galeri Folder Tersimpan (Google Drive) */}
      {mediaModalOpen && (
        <div className="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-3">
          <div className="bg-white rounded-xl shadow-2xl border border-indigo-100 max-w-3xl w-full overflow-hidden flex flex-col max-h-[85vh]">
            <div className="px-4 py-3 bg-gradient-to-r from-indigo-600 to-violet-600 text-white flex flex-wrap items-center justify-between gap-2">
              <div>
                <h3 className="text-sm font-bold flex items-center gap-1.5">
                  <FolderOpen className="w-4 h-4" />
                  Galeri Folder Tersimpan (Google Drive)
                </h3>
                <p className="text-[11px] text-indigo-100 mt-0.5">
                  Folder ID: <span className="font-mono font-semibold">{mediaDriveFolderId}</span>
                </p>
              </div>
              <div className="flex items-center gap-1.5 shrink-0">
                <a
                  href={`https://drive.google.com/drive/folders/${encodeURIComponent(mediaDriveFolderId)}`}
                  target="_blank"
                  rel="noopener noreferrer"
                  className="inline-flex items-center gap-1 text-[11px] font-semibold px-2 py-1 rounded-md bg-white/15 hover:bg-white/25 text-white"
                >
                  <ExternalLink className="w-3 h-3" />
                  Buka Drive
                </a>
                <button
                  type="button"
                  onClick={() => void refreshMediaLibrary()}
                  disabled={mediaLoading}
                  className="inline-flex items-center gap-1 text-[11px] font-semibold px-2 py-1 rounded-md bg-white/15 hover:bg-white/25 text-white cursor-pointer disabled:opacity-60"
                >
                  <RefreshCw className={`w-3 h-3 ${mediaLoading ? 'animate-spin' : ''}`} />
                  Muat Ulang
                </button>
                <button
                  type="button"
                  onClick={() => setMediaModalOpen(false)}
                  className="text-[11px] font-semibold px-2.5 py-1 rounded-md bg-white/10 hover:bg-white/20 text-white cursor-pointer"
                >
                  Tutup
                </button>
              </div>
            </div>

            <div className="p-3.5 overflow-y-auto space-y-2.5 flex-1">
              {mediaNotice && (
                <div className="text-xs text-amber-800 bg-amber-50 border border-amber-200 rounded-lg px-3 py-2 leading-relaxed">
                  {mediaNotice}
                </div>
              )}
              {mediaError && (
                <div className="text-xs text-rose-700 bg-rose-50 border border-rose-200 rounded-lg px-3 py-2">
                  {mediaError}
                </div>
              )}

              <div className="flex flex-wrap items-center justify-between gap-2 p-2.5 rounded-lg bg-indigo-50/70 border border-indigo-200/80">
                <div>
                  <span className="text-xs font-bold text-indigo-950 block">
                    Unggah Gambar Baru ke Google Drive
                  </span>
                  <span className="text-[11px] text-slate-600">
                    Folder ID <span className="font-mono">{mediaDriveFolderId}</span>
                  </span>
                </div>
                <div>
                  <input
                    type="file"
                    accept="image/png,image/jpeg,image/webp,image/gif"
                    onChange={handleModalUpload}
                    disabled={mediaUploading}
                    className="hidden"
                    id="modal-upload-input"
                  />
                  <label
                    htmlFor="modal-upload-input"
                    className={`inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-white bg-gradient-to-r from-indigo-600 to-violet-600 hover:from-indigo-700 hover:to-violet-700 rounded-lg shadow-2xs cursor-pointer whitespace-nowrap ${
                      mediaUploading ? 'opacity-60 pointer-events-none' : ''
                    }`}
                  >
                    <ImagePlus className="w-3.5 h-3.5" />
                    {mediaUploading ? 'Mengunggah...' : 'Pilih File & Unggah'}
                  </label>
                </div>
              </div>

              {mediaLoading ? (
                <div className="py-12 text-center text-xs text-slate-500">
                  Memuat galeri dari Google Drive...
                </div>
              ) : mediaLibraryItems.length === 0 ? (
                <div className="py-12 text-center text-xs text-slate-500">
                  Belum ada file gambar terbaca di folder Google Drive ini.
                </div>
              ) : (
                <div className="grid grid-cols-2 sm:grid-cols-3 gap-2.5">
                  {mediaLibraryItems.map((item) => (
                    <div
                      key={item.fileId || item.filename}
                      className="group relative rounded-lg border border-slate-200 bg-slate-50/70 p-2 flex flex-col gap-1.5 hover:border-indigo-400 hover:shadow-sm transition-all cursor-pointer"
                      onClick={() => handleSelectMediaItem(item)}
                    >
                      <div className="h-24 rounded bg-white border border-slate-200 overflow-hidden flex items-center justify-center p-1">
                        <img
                          src={resolveMediaAssetUrl(item.url)}
                          alt={item.filename}
                          className="max-h-full max-w-full object-contain group-hover:scale-105 transition-transform"
                        />
                      </div>
                      <div className="min-w-0 space-y-0.5">
                        <span className="text-[11px] font-bold text-slate-900 truncate block" title={item.filename}>
                          {item.filename}
                        </span>
                        <div className="flex items-center justify-between text-[10px] text-slate-500 tabular-nums">
                          <span>{(item.sizeBytes / 1024).toFixed(1)} KB</span>
                          {item.isInUse ? (
                            <span className="text-indigo-600 font-semibold" title={item.usedBy.join(', ')}>
                              Digunakan
                            </span>
                          ) : (
                            <span className="text-emerald-600 font-semibold">Tersedia</span>
                          )}
                        </div>
                      </div>
                      <div className="flex items-center gap-1 pt-1 border-t border-slate-200/80">
                        <button
                          type="button"
                          onClick={(e) => {
                            e.stopPropagation();
                            handleSelectMediaItem(item);
                          }}
                          className="flex-1 px-2 py-1 text-[11px] font-semibold text-white bg-indigo-600 hover:bg-indigo-700 rounded text-center cursor-pointer"
                        >
                          Pilih
                        </button>
                        {!item.isInUse && (
                          <button
                            type="button"
                            onClick={(e) => {
                              e.stopPropagation();
                              setExtraDeleteConfirm({
                                title: 'Hapus File Gambar dari Drive',
                                itemName: item.filename,
                                message: 'Apakah Anda yakin ingin menghapus file gambar ini dari Google Drive?',
                                onConfirm: () => handleDeleteMediaItem(item),
                              });
                            }}
                            title="Hapus file"
                            className="p-1 text-rose-600 hover:bg-rose-50 rounded cursor-pointer"
                          >
                            <Trash2 className="w-3.5 h-3.5" />
                          </button>
                        )}
                      </div>
                    </div>
                  ))}
                </div>
              )}
            </div>

            <div className="px-4 py-2.5 bg-slate-50 border-t border-slate-200 flex items-center justify-end">
              <button
                type="button"
                onClick={() => setMediaModalOpen(false)}
                className="px-3 py-1.5 text-xs font-semibold text-slate-700 bg-white border border-slate-300 hover:bg-slate-100 rounded-lg cursor-pointer"
              >
                Batal
              </button>
            </div>
          </div>
        </div>
      )}

      <ConfirmDeleteModal
        open={Boolean(extraDeleteConfirm)}
        title={extraDeleteConfirm?.title}
        itemName={extraDeleteConfirm?.itemName}
        message={extraDeleteConfirm?.message}
        loading={deletingExtra}
        onCancel={() => {
          if (!deletingExtra) setExtraDeleteConfirm(null);
        }}
        onConfirm={async () => {
          if (!extraDeleteConfirm) return;
          setDeletingExtra(true);
          try {
            await extraDeleteConfirm.onConfirm();
            setExtraDeleteConfirm(null);
          } finally {
            setDeletingExtra(false);
          }
        }}
      />
    </div>
  );
}
