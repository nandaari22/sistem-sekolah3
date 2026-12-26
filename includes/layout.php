<?php
declare(strict_types=1);

function renderLayoutStart(array $user, string $effectiveMenu, string $activeNavLabel, array $loginSettings = [], array $academicInfo = []): void
{
    $GLOBALS['__SKSD_ACTIVE_NAV_LABEL'] = $activeNavLabel;
    $normalizedAppearance = SchoolRepository::normalizeLoginSettings($loginSettings);
    $appBgUrl = normalizeMediaUrl((string)($normalizedAppearance['appBackgroundUrl'] ?? ''));
    $appBgOpacityPct = max(1, min(100, (int)($normalizedAppearance['appBackgroundOpacity'] ?? 80)));
    $appBgLayerAlpha = number_format((100 - $appBgOpacityPct) / 100, 2, '.', '');
    $headerAppName = trim((string)($normalizedAppearance['appName'] ?? '')) ?: 'RuangKelas';
    $websiteLogoUrl = normalizeMediaUrl((string)($normalizedAppearance['websiteLogoUrl'] ?? ''));
    $adminSidebarLogo = $websiteLogoUrl !== ''
        ? $websiteLogoUrl
        : normalizeMediaUrl((string)($normalizedAppearance['logoUrl'] ?? ''));
    $activePeriodYear = trim((string)($academicInfo['year'] ?? '')) ?: '2026/2027';
    $activePeriodSem = (($academicInfo['semester'] ?? '') === 'Genap') ? 'Genap' : 'Ganjil';
    $GLOBALS['__SKSD_ACTIVE_PERIOD_INFO'] = [
        'userId' => (string)($user['id'] ?? ''),
        'id' => trim((string)($academicInfo['id'] ?? '')),
        'year' => $activePeriodYear,
        'semester' => $activePeriodSem,
        'canManage' => isMenuAllowed($user, 'tahun-pelajaran'),
        'activeMenu' => $effectiveMenu,
    ];
    $GLOBALS['__SKSD_CURRENT_USER_INFO'] = [
        'id' => (string)($user['id'] ?? ''),
        'username' => (string)($user['username'] ?? ''),
        'name' => (string)($user['name'] ?? ''),
        'role' => (string)($user['role'] ?? 'guru'),
        'classId' => (string)($user['classId'] ?? ''),
        'canViewDashboard' => isMenuAllowed($user, 'dashboard'),
        'canViewActiveAccounts' => isMenuAllowed($user, 'daftar-akun-aktif'),
        'activeMenu' => $effectiveMenu,
        'activeNavLabel' => $activeNavLabel,
    ];

    $roleRaw = (string)($user['role'] ?? 'guru');
    $isStudentPortal = $roleRaw === 'siswa';
    $isLoginSelectionLocked = ($isStudentPortal && !empty($user['lockLoginSelection']))
        || ($roleRaw === 'sekretaris' && !empty($user['lockLoginSelection']) && !empty($user['classId']));
    $mappedRole = ($roleRaw === 'admin' || $roleRaw === 'sekretaris') ? 'guru' : $roleRaw;
    switch ($roleRaw) {
        case 'admin':
            $roleLabel = 'Admin · Total Akses';
            break;
        case 'sekretaris':
            $roleLabel = 'Sekretaris Kelas';
            break;
        case 'siswa':
            $roleLabel = 'Peserta Didik';
            break;
        default:
            $roleLabel = $roleRaw;
            break;
    }
    $portalHeaderLabel = $isStudentPortal
        ? 'Portal Peserta Didik'
        : ($roleRaw === 'sekretaris' ? 'Portal Sekretaris Kelas' : $headerAppName);

    $primaryNav = [
        [
            'key' => 'dashboard',
            'label' => 'Dashboard',
            'icon' => 'layout-dashboard',
            'activeBg' => 'bg-gradient-to-r from-sky-50 to-blue-50 text-sky-900 border border-sky-200',
            'activeIcon' => 'text-sky-600',
            'idleIcon' => 'text-sky-500',
        ],
        [
            'key' => 'daftar-akun-aktif',
            'label' => 'Daftar Akun Aktif',
            'icon' => 'user-check',
            'activeBg' => 'bg-gradient-to-r from-emerald-50 to-teal-50 text-emerald-900 border border-emerald-200',
            'activeIcon' => 'text-emerald-600',
            'idleIcon' => 'text-emerald-500',
        ],
        [
            'key' => 'tahun-pelajaran',
            'label' => 'Tahun Pelajaran',
            'icon' => 'calendar-range',
            'activeBg' => 'bg-gradient-to-r from-indigo-50 to-blue-50 text-indigo-900 border border-indigo-200',
            'activeIcon' => 'text-indigo-600',
            'idleIcon' => 'text-indigo-500',
        ],
        [
            'key' => 'walikelas',
            'label' => 'Wali Kelas',
            'icon' => 'user-check',
            'activeBg' => 'bg-gradient-to-r from-cyan-50 to-sky-50 text-cyan-900 border border-cyan-200',
            'activeIcon' => 'text-cyan-600',
            'idleIcon' => 'text-cyan-500',
        ],
        [
            'key' => 'kelas',
            'label' => 'Data Kelas',
            'icon' => 'graduation-cap',
            'activeBg' => 'bg-gradient-to-r from-indigo-50 to-violet-50 text-indigo-900 border border-indigo-200',
            'activeIcon' => 'text-indigo-600',
            'idleIcon' => 'text-indigo-500',
        ],
        [
            'key' => 'siswa',
            'label' => 'Data Siswa',
            'icon' => 'users',
            'activeBg' => 'bg-gradient-to-r from-teal-50 to-cyan-50 text-teal-900 border border-teal-200',
            'activeIcon' => 'text-teal-600',
            'idleIcon' => 'text-teal-500',
        ],
    ];
    $attendanceSub = [
        [
            'key' => 'absensi-ketidakhadiran',
            'group' => 'Absensi Siswa',
            'label' => 'Sakit / Izin / Alpha',
            'icon' => 'user-x',
            'activeBg' => 'bg-gradient-to-r from-amber-50 to-orange-50 text-amber-900 border border-amber-200',
            'activeIcon' => 'text-amber-600',
            'idleIcon' => 'text-amber-500',
        ],
        [
            'key' => 'absensi-daftar-tidak-hadir',
            'group' => 'Absensi Siswa',
            'label' => 'Daftar Siswa Tidak Hadir',
            'icon' => 'file-check-2',
            'activeBg' => 'bg-gradient-to-r from-orange-50 to-rose-50 text-orange-900 border border-orange-200',
            'activeIcon' => 'text-orange-600',
            'idleIcon' => 'text-orange-500',
        ],
        [
            'key' => 'absensi-masuk-semua',
            'group' => 'Absensi Siswa',
            'label' => 'Kelas Masuk Semua',
            'icon' => 'check-circle-2',
            'activeBg' => 'bg-gradient-to-r from-emerald-50 to-teal-50 text-emerald-900 border border-emerald-200',
            'activeIcon' => 'text-emerald-600',
            'idleIcon' => 'text-emerald-500',
        ],
        [
            'key' => 'absensi-data-masuk-semua',
            'group' => 'Absensi Siswa',
            'label' => 'Data Kelas Masuk Semua',
            'icon' => 'table-2',
            'activeBg' => 'bg-gradient-to-r from-teal-50 to-cyan-50 text-teal-900 border border-teal-200',
            'activeIcon' => 'text-teal-600',
            'idleIcon' => 'text-teal-500',
        ],
        [
            'key' => 'absensi-status-hari-ini',
            'group' => 'Absensi Siswa',
            'label' => 'Status Kelas Hari Ini',
            'icon' => 'clipboard-check',
            'activeBg' => 'bg-gradient-to-r from-indigo-50 to-sky-50 text-indigo-900 border border-indigo-200',
            'activeIcon' => 'text-indigo-600',
            'idleIcon' => 'text-indigo-500',
        ],
        [
            'key' => 'absensi-kalender',
            'group' => 'Absensi Siswa',
            'label' => 'Tampilan Kalender',
            'icon' => 'calendar-days',
            'activeBg' => 'bg-gradient-to-r from-orange-50 to-amber-50 text-orange-900 border border-orange-200',
            'activeIcon' => 'text-orange-600',
            'idleIcon' => 'text-orange-500',
        ],
        [
            'key' => 'absensi-rekap',
            'group' => 'Absensi Siswa',
            'label' => 'Rekap Per Siswa',
            'icon' => 'clipboard-list',
            'activeBg' => 'bg-gradient-to-r from-sky-50 to-indigo-50 text-sky-900 border border-sky-200',
            'activeIcon' => 'text-sky-600',
            'idleIcon' => 'text-sky-500',
        ],
        [
            'key' => 'absensi-rekap-bulanan',
            'group' => 'Absensi Siswa',
            'label' => 'Rekap Bulanan',
            'icon' => 'calendar-range',
            'activeBg' => 'bg-gradient-to-r from-cyan-50 to-blue-50 text-cyan-900 border border-cyan-200',
            'activeIcon' => 'text-cyan-600',
            'idleIcon' => 'text-cyan-500',
        ],
        [
            'key' => 'absensi-rekap-tahunan',
            'group' => 'Absensi Siswa',
            'label' => 'Rekap Tahunan',
            'icon' => 'bar-chart-3',
            'activeBg' => 'bg-gradient-to-r from-violet-50 to-indigo-50 text-violet-900 border border-violet-200',
            'activeIcon' => 'text-violet-600',
            'idleIcon' => 'text-violet-500',
        ],
        [
            'key' => 'absensi-mbolos-input',
            'group' => 'Absensi Siswa Mbolos',
            'label' => 'Input Siswa Mbolos',
            'icon' => 'alert-triangle',
            'activeBg' => 'bg-gradient-to-r from-rose-50 to-red-50 text-rose-900 border border-rose-200',
            'activeIcon' => 'text-rose-600',
            'idleIcon' => 'text-rose-500',
        ],
        [
            'key' => 'absensi-mbolos-riwayat',
            'group' => 'Absensi Siswa Mbolos',
            'label' => 'Riwayat Catatan Siswa Mbolos',
            'icon' => 'clipboard-list',
            'activeBg' => 'bg-gradient-to-r from-rose-50 to-orange-50 text-rose-900 border border-rose-200',
            'activeIcon' => 'text-rose-600',
            'idleIcon' => 'text-rose-500',
        ],
        [
            'key' => 'absensi-mbolos-harian',
            'group' => 'Absensi Siswa Mbolos',
            'label' => 'Rekap Mbolos Harian',
            'icon' => 'clock',
            'activeBg' => 'bg-gradient-to-r from-red-50 to-orange-50 text-red-900 border border-red-200',
            'activeIcon' => 'text-red-600',
            'idleIcon' => 'text-red-500',
        ],
        [
            'key' => 'absensi-mbolos-bulanan',
            'group' => 'Absensi Siswa Mbolos',
            'label' => 'Rekap Mbolos Bulanan',
            'icon' => 'calendar-range',
            'activeBg' => 'bg-gradient-to-r from-orange-50 to-rose-50 text-orange-900 border border-orange-200',
            'activeIcon' => 'text-orange-600',
            'idleIcon' => 'text-orange-500',
        ],
        [
            'key' => 'absensi-mbolos-tahunan',
            'group' => 'Absensi Siswa Mbolos',
            'label' => 'Rekap Mbolos Tahunan',
            'icon' => 'bar-chart-3',
            'activeBg' => 'bg-gradient-to-r from-fuchsia-50 to-rose-50 text-fuchsia-900 border border-fuchsia-200',
            'activeIcon' => 'text-fuchsia-600',
            'idleIcon' => 'text-fuchsia-500',
        ],
    ];
    $secondaryNav = [
        [
            'key' => 'mapel',
            'label' => 'Mata Pelajaran',
            'icon' => 'book-marked',
            'activeBg' => 'bg-gradient-to-r from-sky-50 to-indigo-50 text-sky-900 border border-sky-200',
            'activeIcon' => 'text-sky-600',
            'idleIcon' => 'text-sky-500',
        ],
        [
            'key' => 'jadwal',
            'label' => 'Jadwal Pelajaran',
            'icon' => 'calendar-days',
            'activeBg' => 'bg-gradient-to-r from-teal-50 to-emerald-50 text-teal-900 border border-teal-200',
            'activeIcon' => 'text-teal-600',
            'idleIcon' => 'text-teal-500',
        ],
        [
            'key' => 'jurnal',
            'label' => 'Jurnal Mengajar',
            'icon' => 'clipboard-check',
            'activeBg' => 'bg-gradient-to-r from-orange-50 to-amber-50 text-orange-900 border border-orange-200',
            'activeIcon' => 'text-orange-600',
            'idleIcon' => 'text-orange-500',
        ],
        [
            'key' => 'modul-ajar',
            'label' => 'Modul Ajar',
            'icon' => 'book-check',
            'activeBg' => 'bg-gradient-to-r from-indigo-50 to-purple-50 text-indigo-900 border border-indigo-200',
            'activeIcon' => 'text-indigo-600',
            'idleIcon' => 'text-indigo-500',
        ],
    ];
    $gradingSub = [
        [
            'key' => 'penilaian-input',
            'label' => 'Input Data Nilai Guru',
            'icon' => 'file-spreadsheet',
            'activeBg' => 'bg-gradient-to-r from-emerald-50 to-teal-50 text-emerald-900 border border-emerald-200',
            'activeIcon' => 'text-emerald-600',
            'idleIcon' => 'text-emerald-500',
        ],
        [
            'key' => 'penilaian-rekap',
            'label' => 'Rekap Data Nilai',
            'icon' => 'table-2',
            'activeBg' => 'bg-gradient-to-r from-teal-50 to-sky-50 text-teal-900 border border-teal-200',
            'activeIcon' => 'text-teal-600',
            'idleIcon' => 'text-teal-500',
        ],
    ];
    $curhatSub = [
        [
            'key' => 'curhat-tulis',
            'label' => 'Tulis Curhat Baru',
            'icon' => 'send',
            'activeBg' => 'bg-gradient-to-r from-rose-50 to-pink-50 text-rose-900 border border-rose-200',
            'activeIcon' => 'text-rose-600',
            'idleIcon' => 'text-rose-500',
        ],
        [
            'key' => 'curhat-daftar',
            'label' => 'Daftar Ruang Curhat',
            'icon' => 'clipboard-list',
            'activeBg' => 'bg-gradient-to-r from-pink-50 to-indigo-50 text-pink-900 border border-pink-200',
            'activeIcon' => 'text-pink-600',
            'idleIcon' => 'text-pink-500',
        ],
    ];
    $disciplineSub = [
        [
            'key' => 'kedisiplinan-kategori',
            'label' => 'Kategori Pelanggaran',
            'icon' => 'tags',
            'activeBg' => 'bg-gradient-to-r from-fuchsia-50 to-rose-50 text-fuchsia-900 border border-fuchsia-200',
            'activeIcon' => 'text-fuchsia-600',
            'idleIcon' => 'text-fuchsia-500',
        ],
        [
            'key' => 'kedisiplinan-catat',
            'label' => 'Catat Pelanggaran Siswa',
            'icon' => 'plus-circle',
            'activeBg' => 'bg-gradient-to-r from-red-50 to-orange-50 text-red-900 border border-red-200',
            'activeIcon' => 'text-red-600',
            'idleIcon' => 'text-red-500',
        ],
        [
            'key' => 'kedisiplinan-harian',
            'label' => 'Rekap Pelanggaran Harian',
            'icon' => 'calendar-days',
            'activeBg' => 'bg-gradient-to-r from-rose-50 to-red-50 text-rose-900 border border-rose-200',
            'activeIcon' => 'text-rose-600',
            'idleIcon' => 'text-rose-500',
        ],
        [
            'key' => 'kedisiplinan-bulanan',
            'label' => 'Rekap Pelanggaran Bulanan',
            'icon' => 'calendar-range',
            'activeBg' => 'bg-gradient-to-r from-orange-50 to-amber-50 text-orange-900 border border-orange-200',
            'activeIcon' => 'text-orange-600',
            'idleIcon' => 'text-orange-500',
        ],
        [
            'key' => 'kedisiplinan-tahunan',
            'label' => 'Rekap Pelanggaran Tahunan',
            'icon' => 'bar-chart-3',
            'activeBg' => 'bg-gradient-to-r from-amber-50 to-rose-50 text-amber-900 border border-amber-200',
            'activeIcon' => 'text-amber-600',
            'idleIcon' => 'text-amber-500',
        ],
        [
            'key' => 'kedisiplinan-tindak-lanjut',
            'label' => 'Tindak Lanjut',
            'icon' => 'clipboard-list',
            'activeBg' => 'bg-gradient-to-r from-amber-50 to-orange-50 text-amber-900 border border-amber-200',
            'activeIcon' => 'text-amber-600',
            'idleIcon' => 'text-amber-500',
        ],
        [
            'key' => 'kedisiplinan-point',
            'label' => 'Data Point',
            'icon' => 'award',
            'activeBg' => 'bg-gradient-to-r from-indigo-50 to-violet-50 text-indigo-900 border border-indigo-200',
            'activeIcon' => 'text-indigo-600',
            'idleIcon' => 'text-indigo-500',
        ],
    ];
    $raportSub = [
        [
            'key' => 'raport-sts-nilai',
            'label' => 'Input Data Nilai STS',
            'icon' => 'book-check',
            'activeBg' => 'bg-gradient-to-r from-violet-50 to-indigo-50 text-violet-900 border border-violet-200',
            'activeIcon' => 'text-violet-600',
            'idleIcon' => 'text-violet-500',
        ],
        [
            'key' => 'raport-sts-ketidakhadiran',
            'label' => 'Input Ketidakhadiran',
            'icon' => 'calendar-x-2',
            'activeBg' => 'bg-gradient-to-r from-amber-50 to-orange-50 text-amber-900 border border-amber-200',
            'activeIcon' => 'text-amber-600',
            'idleIcon' => 'text-amber-500',
        ],
        [
            'key' => 'raport-sts-cetak',
            'label' => 'Cetak Rapor STS',
            'icon' => 'printer',
            'activeBg' => 'bg-gradient-to-r from-emerald-50 to-teal-50 text-emerald-900 border border-emerald-200',
            'activeIcon' => 'text-emerald-600',
            'idleIcon' => 'text-emerald-500',
        ],
    ];
    $raportSemesterSub = [
        [
            'key' => 'raport-semester-input',
            'label' => 'Input Data Nilai',
            'icon' => 'book-check',
            'activeBg' => 'bg-gradient-to-r from-teal-50 to-emerald-50 text-teal-900 border border-teal-200',
            'activeIcon' => 'text-teal-600',
            'idleIcon' => 'text-teal-500',
        ],
        [
            'key' => 'raport-semester-rekap',
            'label' => 'Rekap Nilai',
            'icon' => 'table-2',
            'activeBg' => 'bg-gradient-to-r from-emerald-50 to-sky-50 text-emerald-900 border border-emerald-200',
            'activeIcon' => 'text-emerald-600',
            'idleIcon' => 'text-emerald-500',
        ],
        [
            'key' => 'raport-semester-peringkat',
            'label' => 'Data Peringkat Kelas',
            'icon' => 'trophy',
            'activeBg' => 'bg-gradient-to-r from-amber-50 to-yellow-50 text-amber-900 border border-amber-200',
            'activeIcon' => 'text-amber-600',
            'idleIcon' => 'text-amber-500',
        ],
        [
            'key' => 'raport-semester-peringkat-global',
            'label' => 'Peringkat Global',
            'icon' => 'globe',
            'activeBg' => 'bg-gradient-to-r from-indigo-50 to-fuchsia-50 text-indigo-900 border border-indigo-200',
            'activeIcon' => 'text-indigo-600',
            'idleIcon' => 'text-indigo-500',
        ],
    ];
    $tkaSub = [
        [
            'key' => 'analisis-tka-input',
            'label' => 'Input Data Nilai',
            'icon' => 'calculator',
            'activeBg' => 'bg-gradient-to-r from-blue-50 to-indigo-50 text-blue-900 border border-blue-200',
            'activeIcon' => 'text-blue-600',
            'idleIcon' => 'text-blue-500',
        ],
        [
            'key' => 'analisis-tka-tka',
            'label' => 'Input Nilai TKA',
            'icon' => 'award',
            'activeBg' => 'bg-gradient-to-r from-sky-50 to-emerald-50 text-sky-900 border border-sky-200',
            'activeIcon' => 'text-sky-600',
            'idleIcon' => 'text-sky-500',
        ],
        [
            'key' => 'analisis-tka-rekap',
            'label' => 'Rekap Nilai',
            'icon' => 'table-2',
            'activeBg' => 'bg-gradient-to-r from-indigo-50 to-sky-50 text-indigo-900 border border-indigo-200',
            'activeIcon' => 'text-indigo-600',
            'idleIcon' => 'text-indigo-500',
        ],
        [
            'key' => 'analisis-tka-peringkat',
            'label' => 'Peringkat Global',
            'icon' => 'trophy',
            'activeBg' => 'bg-gradient-to-r from-amber-50 to-yellow-50 text-amber-900 border border-amber-200',
            'activeIcon' => 'text-amber-600',
            'idleIcon' => 'text-amber-500',
        ],
    ];

    $isCurhatActive = str_starts_with($effectiveMenu, 'curhat-');
    $ctaTarget = 'curhat-tulis';
    $ctaLabel = 'Tulis Curhat';
    if ($isStudentPortal) {
        if ($isCurhatActive && isMenuAllowed($user, 'raport-sts-cetak')) {
            $ctaTarget = 'raport-sts-cetak';
            $ctaLabel = 'Cetak Rapor STS';
        } elseif (isMenuAllowed($user, 'curhat-tulis')) {
            $ctaTarget = 'curhat-tulis';
            $ctaLabel = 'Buka Ruang Curhat';
        } elseif (isMenuAllowed($user, 'raport-sts-cetak')) {
            $ctaTarget = 'raport-sts-cetak';
            $ctaLabel = 'Cetak Rapor STS';
        } else {
            $ctaTarget = getDefaultMenuForUser($user);
            $ctaLabel = 'Buka Portal';
        }
    } elseif ($roleRaw === 'sekretaris' && !isMenuAllowed($user, 'penilaian')) {
        $ctaTarget = 'absensi-ketidakhadiran';
        $ctaLabel = 'Input Absensi';
    } elseif ($mappedRole === 'guru') {
        $ctaTarget = isMenuAllowed($user, 'penilaian-input') ? 'penilaian-input' : 'penilaian-rekap';
        $ctaLabel = 'Buka Penilaian';
    }
    $homeMenu = 'dashboard';
    $footerBadgeClass = $isStudentPortal
        ? 'text-teal-700'
        : ($roleRaw === 'sekretaris'
            ? 'text-emerald-700'
            : 'text-indigo-700');

    $navToneStyles = [
        'sky' => [
            'activeRow' => 'bg-gradient-to-r from-sky-500 to-blue-600 text-white shadow-md shadow-sky-500/25 border border-sky-400/60',
            'hoverRow' => 'text-slate-700 border border-transparent hover:bg-sky-50/90 hover:text-sky-900',
            'chipActive' => 'bg-white/20 text-white shadow-inner',
            'chipIdle' => 'bg-sky-100/90 text-sky-600',
            'subActive' => 'bg-gradient-to-r from-sky-500 to-blue-500 text-white shadow-sm shadow-sky-500/20',
            'subLine' => 'from-sky-300 via-blue-200 to-transparent',
        ],
        'emerald' => [
            'activeRow' => 'bg-gradient-to-r from-emerald-500 to-teal-600 text-white shadow-md shadow-emerald-500/25 border border-emerald-400/60',
            'hoverRow' => 'text-slate-700 border border-transparent hover:bg-emerald-50/90 hover:text-emerald-900',
            'chipActive' => 'bg-white/20 text-white shadow-inner',
            'chipIdle' => 'bg-emerald-100/90 text-emerald-600',
            'subActive' => 'bg-gradient-to-r from-emerald-500 to-teal-500 text-white shadow-sm shadow-emerald-500/20',
            'subLine' => 'from-emerald-300 via-teal-200 to-transparent',
        ],
        'blue' => [
            'activeRow' => 'bg-gradient-to-r from-blue-500 to-indigo-600 text-white shadow-md shadow-blue-500/25 border border-blue-400/60',
            'hoverRow' => 'text-slate-700 border border-transparent hover:bg-blue-50/90 hover:text-blue-900',
            'chipActive' => 'bg-white/20 text-white shadow-inner',
            'chipIdle' => 'bg-blue-100/90 text-blue-600',
            'subActive' => 'bg-gradient-to-r from-blue-500 to-indigo-500 text-white shadow-sm shadow-blue-500/20',
            'subLine' => 'from-blue-300 via-indigo-200 to-transparent',
        ],
        'cyan' => [
            'activeRow' => 'bg-gradient-to-r from-cyan-500 to-sky-600 text-white shadow-md shadow-cyan-500/25 border border-cyan-400/60',
            'hoverRow' => 'text-slate-700 border border-transparent hover:bg-cyan-50/90 hover:text-cyan-900',
            'chipActive' => 'bg-white/20 text-white shadow-inner',
            'chipIdle' => 'bg-cyan-100/90 text-cyan-600',
            'subActive' => 'bg-gradient-to-r from-cyan-500 to-sky-500 text-white shadow-sm shadow-cyan-500/20',
            'subLine' => 'from-cyan-300 via-sky-200 to-transparent',
        ],
        'indigo' => [
            'activeRow' => 'bg-gradient-to-r from-indigo-500 to-violet-600 text-white shadow-md shadow-indigo-500/25 border border-indigo-400/60',
            'hoverRow' => 'text-slate-700 border border-transparent hover:bg-indigo-50/90 hover:text-indigo-900',
            'chipActive' => 'bg-white/20 text-white shadow-inner',
            'chipIdle' => 'bg-indigo-100/90 text-indigo-600',
            'subActive' => 'bg-gradient-to-r from-indigo-500 to-violet-500 text-white shadow-sm shadow-indigo-500/20',
            'subLine' => 'from-indigo-300 via-violet-200 to-transparent',
        ],
        'teal' => [
            'activeRow' => 'bg-gradient-to-r from-teal-500 to-emerald-600 text-white shadow-md shadow-teal-500/25 border border-teal-400/60',
            'hoverRow' => 'text-slate-700 border border-transparent hover:bg-teal-50/90 hover:text-teal-900',
            'chipActive' => 'bg-white/20 text-white shadow-inner',
            'chipIdle' => 'bg-teal-100/90 text-teal-600',
            'subActive' => 'bg-gradient-to-r from-teal-500 to-emerald-500 text-white shadow-sm shadow-teal-500/20',
            'subLine' => 'from-teal-300 via-emerald-200 to-transparent',
        ],
        'amber' => [
            'activeRow' => 'bg-gradient-to-r from-amber-500 to-orange-500 text-white shadow-md shadow-amber-500/25 border border-amber-400/60',
            'hoverRow' => 'text-slate-700 border border-transparent hover:bg-amber-50/90 hover:text-amber-900',
            'chipActive' => 'bg-white/20 text-white shadow-inner',
            'chipIdle' => 'bg-amber-100/90 text-amber-600',
            'subActive' => 'bg-gradient-to-r from-amber-500 to-orange-500 text-white shadow-sm shadow-amber-500/20',
            'subLine' => 'from-amber-300 via-orange-200 to-transparent',
        ],
        'orange' => [
            'activeRow' => 'bg-gradient-to-r from-orange-500 to-rose-500 text-white shadow-md shadow-orange-500/25 border border-orange-400/60',
            'hoverRow' => 'text-slate-700 border border-transparent hover:bg-orange-50/90 hover:text-orange-900',
            'chipActive' => 'bg-white/20 text-white shadow-inner',
            'chipIdle' => 'bg-orange-100/90 text-orange-600',
            'subActive' => 'bg-gradient-to-r from-orange-500 to-rose-500 text-white shadow-sm shadow-orange-500/20',
            'subLine' => 'from-orange-300 via-rose-200 to-transparent',
        ],
        'rose' => [
            'activeRow' => 'bg-gradient-to-r from-rose-500 to-pink-600 text-white shadow-md shadow-rose-500/25 border border-rose-400/60',
            'hoverRow' => 'text-slate-700 border border-transparent hover:bg-rose-50/90 hover:text-rose-900',
            'chipActive' => 'bg-white/20 text-white shadow-inner',
            'chipIdle' => 'bg-rose-100/90 text-rose-600',
            'subActive' => 'bg-gradient-to-r from-rose-500 to-pink-500 text-white shadow-sm shadow-rose-500/20',
            'subLine' => 'from-rose-300 via-pink-200 to-transparent',
        ],
        'red' => [
            'activeRow' => 'bg-gradient-to-r from-red-500 to-orange-500 text-white shadow-md shadow-red-500/25 border border-red-400/60',
            'hoverRow' => 'text-slate-700 border border-transparent hover:bg-red-50/90 hover:text-red-900',
            'chipActive' => 'bg-white/20 text-white shadow-inner',
            'chipIdle' => 'bg-red-100/90 text-red-600',
            'subActive' => 'bg-gradient-to-r from-red-500 to-orange-500 text-white shadow-sm shadow-red-500/20',
            'subLine' => 'from-red-300 via-orange-200 to-transparent',
        ],
        'violet' => [
            'activeRow' => 'bg-gradient-to-r from-violet-500 to-purple-600 text-white shadow-md shadow-violet-500/25 border border-violet-400/60',
            'hoverRow' => 'text-slate-700 border border-transparent hover:bg-violet-50/90 hover:text-violet-900',
            'chipActive' => 'bg-white/20 text-white shadow-inner',
            'chipIdle' => 'bg-violet-100/90 text-violet-600',
            'subActive' => 'bg-gradient-to-r from-violet-500 to-purple-500 text-white shadow-sm shadow-violet-500/20',
            'subLine' => 'from-violet-300 via-purple-200 to-transparent',
        ],
        'fuchsia' => [
            'activeRow' => 'bg-gradient-to-r from-fuchsia-500 to-pink-600 text-white shadow-md shadow-fuchsia-500/25 border border-fuchsia-400/60',
            'hoverRow' => 'text-slate-700 border border-transparent hover:bg-fuchsia-50/90 hover:text-fuchsia-900',
            'chipActive' => 'bg-white/20 text-white shadow-inner',
            'chipIdle' => 'bg-fuchsia-100/90 text-fuchsia-600',
            'subActive' => 'bg-gradient-to-r from-fuchsia-500 to-pink-500 text-white shadow-sm shadow-fuchsia-500/20',
            'subLine' => 'from-fuchsia-300 via-pink-200 to-transparent',
        ],
        'pink' => [
            'activeRow' => 'bg-gradient-to-r from-pink-500 to-rose-500 text-white shadow-md shadow-pink-500/25 border border-pink-400/60',
            'hoverRow' => 'text-slate-700 border border-transparent hover:bg-pink-50/90 hover:text-pink-900',
            'chipActive' => 'bg-white/20 text-white shadow-inner',
            'chipIdle' => 'bg-pink-100/90 text-pink-600',
            'subActive' => 'bg-gradient-to-r from-pink-500 to-rose-500 text-white shadow-sm shadow-pink-500/20',
            'subLine' => 'from-pink-300 via-rose-200 to-transparent',
        ],
    ];
    $inferNavTone = static function (string $idleIcon): string {
        foreach (['emerald', 'teal', 'cyan', 'sky', 'blue', 'indigo', 'violet', 'fuchsia', 'pink', 'rose', 'red', 'orange', 'amber'] as $k) {
            if (strpos($idleIcon, $k) !== false) {
                return $k;
            }
        }
        return 'indigo';
    };
    $userInitial = strtoupper(substr(trim((string)($user['name'] ?? 'U')), 0, 1) ?: 'U');
    ?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($activeNavLabel) ?> — <?= e(APP_NAME) ?></title>
  <?php if ($websiteLogoUrl !== ''): ?>
  <link id="sksd-favicon" rel="icon" href="<?= e($websiteLogoUrl) ?>">
  <?php endif; ?>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:ital,opsz,wght@0,9..40,400..700;1,9..40,400..700&family=JetBrains+Mono:wght@400;500;600&family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap" rel="stylesheet">
  <script src="https://cdn.tailwindcss.com"></script>
  <script src="https://unpkg.com/lucide@latest/dist/umd/lucide.min.js"></script>
  <script src="https://cdn.sheetjs.com/xlsx-0.20.3/package/dist/xlsx.full.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/mammoth@1.8.0/mammoth.browser.min.js"></script>
  <link rel="stylesheet" href="assets/katex/katex.min.css" onerror="this.onerror=null;this.href='https://cdn.jsdelivr.net/npm/katex@0.16.11/dist/katex.min.css';">
  <script src="assets/katex/katex.min.js" onerror="if(!window.__katexFallbackTried){window.__katexFallbackTried=true;var s=document.createElement('script');s.src='https://cdn.jsdelivr.net/npm/katex@0.16.11/dist/katex.min.js';s.onload=function(){if(typeof window.cbt2RenderMathAll==='function')window.cbt2RenderMathAll();if(window.CBT_APP&&typeof window.CBT_APP.upgradePhpMathBlocks==='function')window.CBT_APP.upgradePhpMathBlocks(document);};document.head.appendChild(s);}"></script>
  <style>
    *, *::before, *::after { box-sizing: border-box; }
    :root {
      --font-display: "Plus Jakarta Sans", system-ui, -apple-system, sans-serif;
      --font-sans: "DM Sans", system-ui, -apple-system, sans-serif;
      --font-mono: "JetBrains Mono", ui-monospace, SFMono-Regular, monospace;
    }
    body {
      margin: 0;
      font-family: var(--font-sans);
      background-color: #f5f7fc;
      background-image:
        radial-gradient(at 0% 0%, rgba(99, 102, 241, 0.08) 0px, transparent 48%),
        radial-gradient(at 100% 0%, rgba(14, 165, 233, 0.08) 0px, transparent 45%),
        radial-gradient(at 100% 100%, rgba(244, 63, 94, 0.06) 0px, transparent 45%),
        radial-gradient(at 0% 100%, rgba(16, 185, 129, 0.06) 0px, transparent 45%);
      background-attachment: fixed;
      color: #0f172a;
      display: flex;
      min-height: 100vh;
    }
    h1, h2, h3, h4, .font-display { font-family: var(--font-display); }
    .font-mono, .tabular-nums { font-variant-numeric: tabular-nums; }
    .font-mono { font-family: var(--font-mono); }
    .gradebook-scroll::-webkit-scrollbar { height: 8px; width: 8px; }
    .gradebook-scroll::-webkit-scrollbar-track { background: #eef2ff; }
    .gradebook-scroll::-webkit-scrollbar-thumb { background: #a5b4fc; border-radius: 4px; }
    .gradebook-scroll::-webkit-scrollbar-thumb:hover { background: #818cf8; }
    .portal-online-scroll { scrollbar-width: thin; scrollbar-color: #cbd5e1 transparent; }
    .portal-online-scroll::-webkit-scrollbar { width: 5px; height: 5px; }
    .portal-online-scroll::-webkit-scrollbar-track { background: transparent; }
    .portal-online-scroll::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 9999px; }
    .portal-online-scroll::-webkit-scrollbar-thumb:hover { background: #94a3b8; }
    .hidden { display: none !important; }
    @media (min-width: 640px) {
      .hidden.sm\:inline { display: inline !important; }
      .hidden.sm\:inline-flex { display: inline-flex !important; }
      .hidden.sm\:flex { display: flex !important; }
      .hidden.sm\:block { display: block !important; }
      .hidden.sm\:grid { display: grid !important; }
    }
    @media (min-width: 768px) {
      .hidden.md\:inline { display: inline !important; }
      .hidden.md\:inline-flex { display: inline-flex !important; }
      .hidden.md\:flex { display: flex !important; }
      .hidden.md\:block { display: block !important; }
      .hidden.md\:grid { display: grid !important; }
      .hidden.md\:table-cell { display: table-cell !important; }
    }
    @media (min-width: 1024px) {
      .hidden.lg\:inline { display: inline !important; }
      .hidden.lg\:inline-flex { display: inline-flex !important; }
      .hidden.lg\:flex { display: flex !important; }
      .hidden.lg\:block { display: block !important; }
      .hidden.lg\:grid { display: grid !important; }
      .lg\:hidden { display: none !important; }
    }
    svg { max-width: 100%; }
    svg.w-2\.5 { width: 0.625rem; height: 0.625rem; flex-shrink: 0; }
    svg.w-3 { width: 0.75rem; height: 0.75rem; flex-shrink: 0; }
    svg.w-3\.5 { width: 0.875rem; height: 0.875rem; flex-shrink: 0; }
    svg.w-4 { width: 1rem; height: 1rem; flex-shrink: 0; }
    svg.w-5 { width: 1.25rem; height: 1.25rem; flex-shrink: 0; }
    #app-sidebar { width: 16rem; background: rgba(255, 255, 255, 0.9); color: #1e293b; flex-shrink: 0; display: flex; flex-direction: column; justify-content: space-between; overflow-y: auto; }
    #app-sidebar a { color: inherit; text-decoration: none; }
    .shadow-2xs { box-shadow: 0 1px rgba(0, 0, 0, 0.05); }
    .shadow-xs { box-shadow: 0 1px 2px 0 rgba(0, 0, 0, 0.05); }
    .rounded-xs { border-radius: 0.125rem; }
    .backdrop-blur-xs { -webkit-backdrop-filter: blur(4px); backdrop-filter: blur(4px); }
    .backdrop-blur-sm { -webkit-backdrop-filter: blur(8px); backdrop-filter: blur(8px); }
    .backdrop-blur-md { -webkit-backdrop-filter: blur(12px); backdrop-filter: blur(12px); }
    .backdrop-blur-xl { -webkit-backdrop-filter: blur(24px); backdrop-filter: blur(24px); }
    .hover\:bg-indigo-50\/80:hover { background-color: rgba(238, 242, 255, 0.8); }
    .line-clamp-2 { display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
    @media (min-width: 1024px) {
      #app-sidebar { position: sticky; top: 0; height: 100vh; }
    }
    @media (max-width: 1023px) {
      #app-sidebar { position: fixed; top: 0; bottom: 0; left: 0; z-index: 50; }
      #app-sidebar.-translate-x-full { transform: translateX(-100%); }
    }
    html.cbt-exam-locked,
    body.cbt-exam-locked {
      overflow: hidden !important;
      overscroll-behavior: none !important;
      background: #f1f5f9 !important;
      background-image: none !important;
    }
    body.cbt-exam-locked #app-sidebar,
    body.cbt-exam-locked #mobile-backdrop,
    body.cbt-exam-locked #app-header,
    body.cbt-exam-locked #sksd-toast-container,
    body.cbt-exam-locked #sksd-confirm-modal,
    body.cbt-exam-locked #sksd-app-bg-layer,
    body.cbt-exam-locked .cbt2-exam-hide-on-lock,
    body.cbt-exam-locked #cbt2HeroWrap,
    body.cbt-exam-locked #cbt2ConfirmBox,
    body.cbt-exam-locked #cbt2ExamPageRoot > :not(#cbt2RunnerBox):not(#cbt2FinishConfirmModal) {
      display: none !important;
    }
    body.cbt-exam-locked #app-main-shell {
      position: relative !important;
      z-index: 60 !important;
      width: 100% !important;
      min-height: 100vh !important;
      min-height: 100dvh !important;
      background: #f1f5f9 !important;
    }
    body.cbt-exam-locked #app-main-shell main,
    body.cbt-exam-locked #cbt-root,
    body.cbt-exam-locked #cbtPanelStudent,
    body.cbt-exam-locked #cbtStudentContent,
    body.cbt-exam-locked #cbt2-root,
    body.cbt-exam-locked #cbt2ExamPageRoot {
      padding: 0 !important;
      max-width: none !important;
      margin: 0 !important;
      min-height: 0 !important;
    }
    body.cbt-exam-locked #cbtLockedOverlay,
    body.cbt-exam-locked #cbt2RunnerBox:not(.hidden) {
      display: block !important;
      position: fixed !important;
      inset: 0 !important;
      z-index: 120 !important;
      width: 100% !important;
      min-height: 100vh !important;
      min-height: 100dvh !important;
      background: #f1f5f9 !important;
      background-image: none !important;
      overflow-y: auto !important;
      overscroll-behavior: none !important;
    }
    body.cbt-exam-locked #cbtLockedOverlay .cbt-exam-frame,
    body.cbt-exam-locked #cbt2RunnerBox:not(.hidden) .cbt-exam-frame {
      max-width: 64rem;
      margin-left: auto;
      margin-right: auto;
      padding: 1rem;
    }
    @media (min-width: 640px) {
      body.cbt-exam-locked #cbtLockedOverlay .cbt-exam-frame,
      body.cbt-exam-locked #cbt2RunnerBox:not(.hidden) .cbt-exam-frame {
        padding: 1.5rem;
      }
    }
    @media (min-width: 768px) {
      body.cbt-exam-locked #cbtLockedOverlay .cbt-exam-frame,
      body.cbt-exam-locked #cbt2RunnerBox:not(.hidden) .cbt-exam-frame {
        padding: 2rem;
      }
    }
    @media (min-width: 1024px) {
      body.cbt-exam-locked #cbtLockedOverlay .cbt-exam-frame,
      body.cbt-exam-locked #cbt2RunnerBox:not(.hidden) .cbt-exam-frame {
        padding: 2.5rem;
      }
    }
    body.cbt-exam-locked #cbtConfirmFinishModal:not(.hidden),
    body.cbt-exam-locked #cbt2FinishConfirmModal:not(.hidden) {
      display: flex !important;
      position: fixed !important;
      inset: 0 !important;
      z-index: 140 !important;
      align-items: center !important;
      justify-content: center !important;
      padding: 1rem !important;
      background: rgba(15, 23, 42, 0.55) !important;
    }
    @keyframes navGradientShift {
      0% { background-position: 0% 50%; }
      50% { background-position: 100% 50%; }
      100% { background-position: 0% 50%; }
    }
    @keyframes navSubmenuIn {
      from { opacity: 0; transform: translate3d(0, -6px, 0) scale(0.985); }
      to { opacity: 1; transform: translate3d(0, 0, 0) scale(1); }
    }
    @keyframes navSubItemIn {
      from { opacity: 0; transform: translate3d(-8px, 0, 0); }
      to { opacity: 1; transform: translate3d(0, 0, 0); }
    }
    @keyframes navShimmer {
      0% { transform: translate3d(-120%, 0, 0) skewX(-18deg); }
      55%, 100% { transform: translate3d(260%, 0, 0) skewX(-18deg); }
    }
    .nav-animated-gradient { background-size: 200% 200%; animation: navGradientShift 12s ease infinite; }
    .nav-sidebar-scroll { scrollbar-width: thin; scrollbar-color: rgba(99, 102, 241, 0.28) transparent; }
    .nav-sidebar-scroll::-webkit-scrollbar { width: 5px; }
    .nav-sidebar-scroll::-webkit-scrollbar-track { background: transparent; }
    .nav-sidebar-scroll::-webkit-scrollbar-thumb { background: rgba(99, 102, 241, 0.28); border-radius: 9999px; }
    .nav-sidebar-scroll::-webkit-scrollbar-thumb:hover { background: rgba(99, 102, 241, 0.48); }
    .nav-item {
      position: relative;
      overflow: hidden;
      transition: transform 180ms cubic-bezier(0.16, 1, 0.3, 1), background-color 180ms ease, border-color 180ms ease, box-shadow 180ms ease, color 180ms ease;
    }
    .nav-item:hover { transform: translate3d(3px, 0, 0); }
    .nav-item:active { transform: translate3d(1px, 0, 0) scale(0.985); }
    .nav-icon-chip {
      transition: transform 200ms cubic-bezier(0.16, 1, 0.3, 1), box-shadow 200ms ease, background-color 200ms ease, color 200ms ease;
    }
    .nav-item:hover .nav-icon-chip { transform: scale(1.1) rotate(-4deg); }
    .nav-item-active::after, .nav-cta-shimmer::after {
      content: "";
      position: absolute;
      inset: 0;
      width: 44%;
      pointer-events: none;
      background: linear-gradient(90deg, rgba(255,255,255,0) 0%, rgba(255,255,255,0.34) 50%, rgba(255,255,255,0) 100%);
      animation: navShimmer 4.2s ease-in-out infinite;
    }
    .nav-cta-shimmer { position: relative; overflow: hidden; }
    .nav-submenu-enter { animation: navSubmenuIn 220ms cubic-bezier(0.16, 1, 0.3, 1) both; }
    .nav-submenu-enter > a { animation: navSubItemIn 240ms cubic-bezier(0.16, 1, 0.3, 1) both; }
    .nav-submenu-enter > a:nth-child(2) { animation-delay: 25ms; }
    .nav-submenu-enter > a:nth-child(3) { animation-delay: 50ms; }
    .nav-submenu-enter > a:nth-child(4) { animation-delay: 75ms; }
    .nav-submenu-enter > a:nth-child(5) { animation-delay: 100ms; }
    .nav-submenu-enter > a:nth-child(n+6) { animation-delay: 120ms; }
    @keyframes cbtFadeUp {
      from { opacity: 0; transform: translate3d(0, 14px, 0) scale(0.985); }
      to { opacity: 1; transform: translate3d(0, 0, 0) scale(1); }
    }
    @keyframes cbtGradientShift {
      0% { background-position: 0% 50%; }
      50% { background-position: 100% 50%; }
      100% { background-position: 0% 50%; }
    }
    @keyframes cbtFloatOrb {
      from { transform: translate3d(0, 0, 0) scale(1); }
      to { transform: translate3d(12px, -10px, 0) scale(1.06); }
    }
    @keyframes cbtBarGrow {
      from { transform: scaleX(0); }
      to { transform: scaleX(1); }
    }
    @keyframes cbtShimmerSweep {
      0% { transform: translate3d(-120%, 0, 0); }
      60%, 100% { transform: translate3d(220%, 0, 0); }
    }
    .cbt-fade-up { animation: cbtFadeUp 0.42s cubic-bezier(0.16, 1, 0.3, 1) both; }
    .cbt-stagger-1 { animation-delay: 45ms; }
    .cbt-stagger-2 { animation-delay: 105ms; }
    .cbt-stagger-3 { animation-delay: 165ms; }
    .cbt-stagger-4 { animation-delay: 225ms; }
    .cbt-animated-gradient { background-size: 200% 200%; animation: cbtGradientShift 12s ease infinite; }
    .cbt-float-orb { animation: cbtFloatOrb 7s ease-in-out infinite alternate; }
    .cbt-float-orb-reverse { animation: cbtFloatOrb 9s ease-in-out infinite alternate-reverse; }
    .cbt-bar-grow { transform-origin: left center; animation: cbtBarGrow 0.65s cubic-bezier(0.16, 1, 0.3, 1) both; }
    .cbt-shimmer-sweep { animation: cbtShimmerSweep 4.2s ease-in-out infinite; }
    @media (prefers-reduced-motion: reduce) {
      .nav-animated-gradient, .nav-item-active::after, .nav-cta-shimmer::after, .nav-submenu-enter, .nav-submenu-enter > a,
      .cbt-fade-up, .cbt-animated-gradient, .cbt-float-orb, .cbt-float-orb-reverse, .cbt-bar-grow, .cbt-shimmer-sweep { animation: none !important; }
      .nav-item, .nav-icon-chip { transition: none !important; }
      .nav-item:hover, .nav-item:active, .nav-item:hover .nav-icon-chip { transform: none !important; }
    }
    @media print {
      .no-print,
      .print\:hidden { display: none !important; }
      .print\:p-0 { padding: 0 !important; }
      body { background: #ffffff !important; background-image: none !important; display: block !important; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    }
  </style>
</head>
<body class="relative min-h-screen text-slate-900 antialiased flex">
  <div id="sksd-app-bg-layer" aria-hidden="true" class="print:hidden fixed inset-0 z-0 pointer-events-none bg-[#f8fafc] overflow-hidden">
    <img id="sksd-app-bg-img" src="<?= e($appBgUrl) ?>" alt="" class="<?= $appBgUrl === '' ? 'hidden ' : '' ?>w-full h-full object-cover" style="opacity: <?= e($appBgLayerAlpha) ?>;">
    <div id="sksd-app-bg-gradient" class="<?= $appBgUrl !== '' ? 'hidden ' : '' ?>w-full h-full" style="opacity: <?= e($appBgLayerAlpha) ?>; background-image: radial-gradient(at 0% 0%, rgba(99, 102, 241, 0.34) 0px, transparent 52%), radial-gradient(at 100% 0%, rgba(14, 165, 233, 0.32) 0px, transparent 50%), radial-gradient(at 100% 100%, rgba(244, 63, 94, 0.24) 0px, transparent 50%), radial-gradient(at 0% 100%, rgba(16, 185, 129, 0.26) 0px, transparent 50%);"></div>
  </div>
  <div id="mobile-backdrop" onclick="toggleSidebar(false)" class="hidden fixed inset-0 z-40 bg-slate-900/25 backdrop-blur-xs lg:hidden"></div>

  <aside id="app-sidebar" class="print:hidden fixed lg:sticky lg:top-0 lg:h-screen overflow-y-auto nav-sidebar-scroll inset-y-0 left-0 z-50 w-64 bg-gradient-to-b from-white via-indigo-50/45 to-sky-50/60 backdrop-blur-xl text-slate-800 border-r border-indigo-100/90 shadow-[4px_0_24px_rgba(99,102,241,0.07)] flex flex-col justify-between transition-transform duration-200 -translate-x-full lg:translate-x-0 shrink-0">
    <div>
      <div class="h-1 bg-gradient-to-r from-indigo-500 via-sky-500 via-emerald-500 via-amber-500 to-rose-500 nav-animated-gradient"></div>
      <div class="h-16 px-5 border-b border-indigo-100/80 bg-white/75 backdrop-blur-sm flex items-center justify-between gap-2">
        <a href="index.php?menu=<?= e($homeMenu) ?>" class="flex items-center gap-2.5 min-w-0 group">
          <div id="sksd-sidebar-logo-wrap" class="<?= $websiteLogoUrl === '' ? 'hidden ' : '' ?>w-9 h-9 rounded-xl bg-gradient-to-br from-indigo-500 via-sky-500 to-teal-500 p-[2px] shadow-md shadow-indigo-500/20 shrink-0 transition-transform duration-200 group-hover:scale-105 group-hover:-rotate-3">
            <img id="sksd-sidebar-logo-img" src="<?= e($websiteLogoUrl) ?>" alt="Logo Website" class="<?= $websiteLogoUrl === '' ? 'hidden ' : '' ?>w-full h-full rounded-[10px] object-contain bg-white p-0.5">
          </div>
          <div id="sksd-sidebar-logo-fallback" class="<?= $websiteLogoUrl !== '' ? 'hidden ' : '' ?>w-9 h-9 rounded-xl bg-gradient-to-br from-indigo-500 via-sky-500 to-teal-500 text-white flex items-center justify-center shadow-md shadow-indigo-500/25 shrink-0 transition-transform duration-200 group-hover:scale-105 group-hover:-rotate-3">
            <i data-lucide="graduation-cap" class="w-5 h-5"></i>
          </div>
          <span id="sksd-sidebar-app-name" class="text-lg font-extrabold tracking-tight bg-gradient-to-r from-indigo-700 via-sky-600 to-teal-600 bg-clip-text text-transparent nav-animated-gradient truncate">
            <?= e(!empty($loginSettings['appName']) ? $loginSettings['appName'] : 'RuangKelas') ?>
          </span>
        </a>
        <button type="button" onclick="toggleSidebar(false)" aria-label="Tutup menu" class="p-1.5 rounded-lg text-slate-500 hover:text-rose-600 hover:bg-rose-50 lg:hidden cursor-pointer transition-colors">
          <i data-lucide="x" class="w-5 h-5"></i>
        </button>
      </div>

      <nav class="p-3 space-y-1" aria-label="Menu Utama">
        <?php
        $hasPrimaryVisible = false;
        foreach ($primaryNav as $item) {
            if (isMenuAllowed($user, $item['key'])) { $hasPrimaryVisible = true; break; }
        }
        if ($hasPrimaryVisible):
        ?>
          <div class="px-2.5 pt-1 pb-1 text-[11px] font-semibold text-indigo-500/90 tracking-wide">Utama</div>
        <?php endif; ?>
        <?php foreach ($primaryNav as $item): if (!isMenuAllowed($user, $item['key'])) continue;
          $active = $effectiveMenu === $item['key'];
          $tone = $navToneStyles[$inferNavTone($item['idleIcon'])]; ?>
          <a href="index.php?menu=<?= e($item['key']) ?>"
             class="nav-item w-full flex items-center gap-3 px-2.5 py-2 text-sm font-medium rounded-xl whitespace-nowrap <?= $active ? $tone['activeRow'] . ' nav-item-active font-semibold' : $tone['hoverRow'] ?>">
            <span class="nav-icon-chip w-8 h-8 rounded-lg flex items-center justify-center shrink-0 <?= $active ? $tone['chipActive'] : $tone['chipIdle'] ?>">
              <i data-lucide="<?= e($item['icon']) ?>" class="w-4 h-4 shrink-0"></i>
            </span>
            <span class="truncate"><?= e($item['label']) ?></span>
          </a>
        <?php endforeach; ?>

        <?php
        $visibleAbsSubs = array_values(array_filter($attendanceSub, static fn (array $s): bool => isMenuAllowed($user, $s['key'])));
        if (count($visibleAbsSubs) > 0):
          $grpActive = str_starts_with($effectiveMenu, 'absensi-');
          $absTone = $navToneStyles['amber'];
        ?>
          <div class="pt-0.5">
            <button type="button" onclick="toggleSubMenu('absensi')"
               aria-expanded="<?= $grpActive ? 'true' : 'false' ?>"
               class="nav-item w-full flex items-center justify-between gap-2 px-2.5 py-2 text-sm font-medium rounded-xl whitespace-nowrap cursor-pointer <?= $grpActive ? $absTone['activeRow'] . ' nav-item-active font-semibold' : $absTone['hoverRow'] ?>">
              <span class="flex items-center gap-3 min-w-0">
                <span class="nav-icon-chip w-8 h-8 rounded-lg flex items-center justify-center shrink-0 <?= $grpActive ? $absTone['chipActive'] : $absTone['chipIdle'] ?>">
                  <i data-lucide="clipboard-check" class="w-4 h-4 shrink-0"></i>
                </span>
                <span class="truncate">Absensi</span>
              </span>
              <i data-lucide="chevron-down" id="chevron-absensi" class="w-4 h-4 shrink-0 transition-transform duration-200 <?= $grpActive ? 'text-white/90' : 'text-amber-500 -rotate-90' ?>"></i>
            </button>
            <div id="submenu-absensi" class="<?= $grpActive ? 'nav-submenu-enter ' : 'hidden ' ?>relative ml-4 pl-2.5 space-y-0.5 mt-1 pb-0.5">
              <span aria-hidden="true" class="absolute left-0 top-1 bottom-1 w-0.5 rounded-full bg-gradient-to-b <?= e($absTone['subLine']) ?>"></span>
              <?php
              $lastAbsGroup = '';
              foreach ($visibleAbsSubs as $sub):
                $subGroupLabel = (string)($sub['group'] ?? '');
                if ($subGroupLabel !== '' && $subGroupLabel !== $lastAbsGroup):
                  $isSubsequentAbsGroup = $lastAbsGroup !== '';
                  $lastAbsGroup = $subGroupLabel;
              ?>
                <div class="<?= $isSubsequentAbsGroup ? 'mt-1.5 pt-1.5 border-t border-amber-100/80 ' : 'pt-0.5 ' ?>px-1.5 pb-0.5 text-[10px] font-bold uppercase tracking-wide text-amber-600/85"><?= e($subGroupLabel) ?></div>
              <?php endif; $subActive = $effectiveMenu === $sub['key']; $subTone = $navToneStyles[$inferNavTone($sub['idleIcon'])]; ?>
                <a href="index.php?menu=<?= e($sub['key']) ?>"
                   class="nav-item w-full flex items-center gap-2 px-1.5 py-1 text-[11.5px] font-medium rounded-lg whitespace-nowrap <?= $subActive ? $subTone['subActive'] . ' nav-item-active font-semibold shadow-2xs' : 'text-slate-700 hover:bg-gradient-to-r hover:from-white hover:to-amber-50/70 hover:text-slate-900 hover:shadow-2xs' ?>">
                  <span class="nav-icon-chip w-5 h-5 rounded-md flex items-center justify-center shrink-0 <?= $subActive ? $subTone['chipActive'] : $subTone['chipIdle'] ?>">
                    <i data-lucide="<?= e($sub['icon']) ?>" class="w-3 h-3 shrink-0"></i>
                  </span>
                  <span class="truncate"><?= e($sub['label']) ?></span>
                </a>
              <?php endforeach; ?>
            </div>
          </div>
        <?php endif; ?>

        <?php
        $hasAcademicHeader = false;
        foreach ($secondaryNav as $item) {
            if (isMenuAllowed($user, $item['key'])) { $hasAcademicHeader = true; break; }
        }
        $visibleGradingSubs = array_values(array_filter($gradingSub, static fn (array $s): bool => isMenuAllowed($user, $s['key'])));
        if (!$hasAcademicHeader && count($visibleGradingSubs) > 0) $hasAcademicHeader = true;
        foreach ($curhatSub as $s) {
            if (isMenuAllowed($user, $s['key'])) { $hasAcademicHeader = true; break; }
        }
        foreach ($disciplineSub as $s) {
            if (isMenuAllowed($user, $s['key'])) { $hasAcademicHeader = true; break; }
        }
        if ($hasAcademicHeader):
        ?>
          <div class="px-2.5 pt-3 pb-1 text-[11px] font-semibold text-teal-600/90 tracking-wide border-t border-indigo-100/70 mt-2">Akademik &amp; Pembinaan</div>
        <?php endif; ?>

        <?php foreach ($secondaryNav as $item): if (!isMenuAllowed($user, $item['key'])) continue;
          $active = $effectiveMenu === $item['key'];
          $tone = $navToneStyles[$inferNavTone($item['idleIcon'])]; ?>
          <a href="index.php?menu=<?= e($item['key']) ?>"
             class="nav-item w-full flex items-center gap-3 px-2.5 py-2 text-sm font-medium rounded-xl whitespace-nowrap <?= $active ? $tone['activeRow'] . ' nav-item-active font-semibold' : $tone['hoverRow'] ?>">
            <span class="nav-icon-chip w-8 h-8 rounded-lg flex items-center justify-center shrink-0 <?= $active ? $tone['chipActive'] : $tone['chipIdle'] ?>">
              <i data-lucide="<?= e($item['icon']) ?>" class="w-4 h-4 shrink-0"></i>
            </span>
            <span class="truncate"><?= e($item['label']) ?></span>
          </a>
        <?php endforeach; ?>

        <?php
        if (count($visibleGradingSubs) > 0):
          $grpActive = str_starts_with($effectiveMenu, 'penilaian-');
          $grdTone = $navToneStyles['emerald'];
        ?>
          <div class="pt-0.5">
            <button type="button" onclick="toggleSubMenu('penilaian')"
               aria-expanded="<?= $grpActive ? 'true' : 'false' ?>"
               class="nav-item w-full flex items-center justify-between gap-2 px-2.5 py-2 text-sm font-medium rounded-xl whitespace-nowrap cursor-pointer <?= $grpActive ? $grdTone['activeRow'] . ' nav-item-active font-semibold' : $grdTone['hoverRow'] ?>">
              <span class="flex items-center gap-3 min-w-0">
                <span class="nav-icon-chip w-8 h-8 rounded-lg flex items-center justify-center shrink-0 <?= $grpActive ? $grdTone['chipActive'] : $grdTone['chipIdle'] ?>">
                  <i data-lucide="file-spreadsheet" class="w-4 h-4 shrink-0"></i>
                </span>
                <span class="truncate">Penilaian Guru</span>
              </span>
              <i data-lucide="chevron-down" id="chevron-penilaian" class="w-4 h-4 shrink-0 transition-transform duration-200 <?= $grpActive ? 'text-white/90' : 'text-emerald-500 -rotate-90' ?>"></i>
            </button>
            <div id="submenu-penilaian" class="<?= $grpActive ? 'nav-submenu-enter ' : 'hidden ' ?>relative ml-4 pl-2.5 space-y-0.5 mt-1 pb-0.5">
              <span aria-hidden="true" class="absolute left-0 top-1 bottom-1 w-0.5 rounded-full bg-gradient-to-b <?= e($grdTone['subLine']) ?>"></span>
              <?php foreach ($visibleGradingSubs as $sub): $subActive = $effectiveMenu === $sub['key']; $subTone = $navToneStyles[$inferNavTone($sub['idleIcon'])]; ?>
                <a href="index.php?menu=<?= e($sub['key']) ?>"
                   class="nav-item w-full flex items-center gap-2 px-1.5 py-1 text-[11.5px] font-medium rounded-lg whitespace-nowrap <?= $subActive ? $subTone['subActive'] . ' nav-item-active font-semibold shadow-2xs' : 'text-slate-700 hover:bg-gradient-to-r hover:from-white hover:to-emerald-50/70 hover:text-slate-900 hover:shadow-2xs' ?>">
                  <span class="nav-icon-chip w-5 h-5 rounded-md flex items-center justify-center shrink-0 <?= $subActive ? $subTone['chipActive'] : $subTone['chipIdle'] ?>">
                    <i data-lucide="<?= e($sub['icon']) ?>" class="w-3 h-3 shrink-0"></i>
                  </span>
                  <span class="truncate"><?= e($sub['label']) ?></span>
                </a>
              <?php endforeach; ?>
            </div>
          </div>
        <?php endif; ?>

        <?php
        $extraGroups = [
            [
                'id' => 'curhat',
                'title' => 'Ruang Curhat',
                'icon' => 'message-square-heart',
                'prefix' => 'curhat-',
                'items' => $curhatSub,
                'tone' => 'rose',
                'sectionHeader' => '',
            ],
            [
                'id' => 'kedisiplinan',
                'title' => 'Kedisiplinan',
                'icon' => 'shield-alert',
                'prefix' => 'kedisiplinan-',
                'items' => $disciplineSub,
                'tone' => 'red',
                'sectionHeader' => '',
            ],
            [
                'id' => 'raport',
                'title' => 'Raport-STS',
                'icon' => 'file-check-2',
                'prefix' => 'raport-sts-',
                'items' => $raportSub,
                'tone' => 'violet',
                'sectionHeader' => 'Evaluasi & Ujian',
            ],
            [
                'id' => 'catatan-guru-wali',
                'title' => 'Catatan Guru & Wali',
                'icon' => 'message-square',
                'prefix' => 'catatan-guru-wali',
                'hrefMenu' => 'catatan-guru-wali',
                'items' => [
                    ['key' => 'catatan-guru-wali', 'label' => 'Catatan Guru & Wali'],
                ],
                'tone' => 'rose',
                'sectionHeader' => '',
            ],
            [
                'id' => 'raport-semester',
                'title' => 'Raport-Semester',
                'icon' => 'graduation-cap',
                'prefix' => 'raport-semester-',
                'items' => $raportSemesterSub,
                'tone' => 'teal',
                'sectionHeader' => '',
            ],
            [
                'id' => 'analisis-tka',
                'title' => 'Analisis Nilai TKA',
                'icon' => 'bar-chart-3',
                'prefix' => 'analisis-tka-',
                'items' => $tkaSub,
                'tone' => 'blue',
                'sectionHeader' => '',
            ],
            [
                'id' => 'ujian-cbt',
                'title' => 'Ujian CBT',
                'icon' => 'laptop',
                'prefix' => 'ujian-cbt',
                'items' => [
                    ['key' => 'ujian-cbt-dashboard', 'label' => 'Dashboard CBT', 'group' => 'Utama', 'icon' => 'layout-dashboard', 'idleIcon' => 'text-amber-500'],
                    ['key' => 'ujian-cbt-peserta', 'label' => 'Portal Ujian Siswa', 'group' => 'Utama', 'icon' => 'laptop', 'idleIcon' => 'text-emerald-500'],
                    ['key' => 'ujian-cbt-upl-kelas', 'label' => 'Daftar Kelas CBT', 'group' => 'Sistem', 'icon' => 'graduation-cap', 'idleIcon' => 'text-indigo-500'],
                    ['key' => 'ujian-cbt-upl-mapel', 'label' => 'Mata Pelajaran CBT', 'group' => 'Sistem', 'icon' => 'book-marked', 'idleIcon' => 'text-indigo-500'],
                    ['key' => 'ujian-cbt-upl-siswa', 'label' => 'Daftar Siswa CBT', 'group' => 'Sistem', 'icon' => 'user-check', 'idleIcon' => 'text-indigo-500'],
                    ['key' => 'ujian-cbt-daftar-soal', 'label' => 'Bank Soal', 'group' => 'Bank Soal', 'icon' => 'file-spreadsheet', 'idleIcon' => 'text-violet-500'],
                    ['key' => 'ujian-cbt-upl-filesoal', 'label' => 'File Pendukung Soal', 'group' => 'Bank Soal', 'icon' => 'tags', 'idleIcon' => 'text-violet-500'],
                    ['key' => 'ujian-cbt-cetak-kartu', 'label' => 'Cetak Kartu Ujian', 'group' => 'Cetak', 'icon' => 'printer', 'idleIcon' => 'text-teal-500'],
                    ['key' => 'ujian-cbt-cetak-absen', 'label' => 'Cetak Daftar Hadir', 'group' => 'Cetak', 'icon' => 'clipboard-check', 'idleIcon' => 'text-teal-500'],
                    ['key' => 'ujian-cbt-berita-acara', 'label' => 'Berita Acara Ujian', 'group' => 'Cetak', 'icon' => 'file-check-2', 'idleIcon' => 'text-teal-500'],
                    ['key' => 'ujian-cbt-hasil-peserta', 'label' => 'Hasil & Daftar Nilai', 'group' => 'Cetak', 'icon' => 'award', 'idleIcon' => 'text-teal-500'],
                    ['key' => 'ujian-cbt-daftar-tesbaru', 'label' => 'Setting Ujian & Token', 'group' => 'Status Tes & Analisa', 'icon' => 'calendar-days', 'idleIcon' => 'text-rose-500'],
                    ['key' => 'ujian-cbt-daftar-peserta', 'label' => 'Status & Reset Peserta', 'group' => 'Status Tes & Analisa', 'icon' => 'clock', 'idleIcon' => 'text-rose-500'],
                    ['key' => 'ujian-cbt-analisa', 'label' => 'Analisa Butir Soal', 'group' => 'Status Tes & Analisa', 'icon' => 'bar-chart-3', 'idleIcon' => 'text-rose-500'],
                ],
                'tone' => 'amber',
                'sectionHeader' => '',
            ],
            [
                'id' => 'ujian-cbt-2',
                'title' => 'Ujian CBT 2',
                'icon' => 'shield-check',
                'prefix' => 'ujian-cbt-2',
                'items' => array_values(array_filter([
                    ['key' => 'ujian-cbt-2-dashboard', 'label' => 'Dashboard', 'group' => 'Utama', 'icon' => 'layout-dashboard', 'idleIcon' => 'text-teal-500', 'roles' => ['admin', 'guru', 'siswa', 'sekretaris']],
                    ['key' => 'ujian-cbt-2-pengumuman', 'label' => 'Pengumuman', 'group' => 'Utama', 'icon' => 'megaphone', 'idleIcon' => 'text-amber-500', 'roles' => ['admin', 'guru']],
                    ['key' => 'ujian-cbt-2-siswa-cbt', 'label' => 'Ujian CBT', 'group' => 'Portal Siswa', 'icon' => 'graduation-cap', 'idleIcon' => 'text-emerald-500', 'roles' => ['siswa']],
                    ['key' => 'ujian-cbt-2-siswa-materi', 'label' => 'Materi Belajar', 'group' => 'Portal Siswa', 'icon' => 'book-open', 'idleIcon' => 'text-indigo-500', 'roles' => ['siswa']],
                    ['key' => 'ujian-cbt-2-siswa-tugas', 'label' => 'Tugas', 'group' => 'Portal Siswa', 'icon' => 'clipboard-list', 'idleIcon' => 'text-violet-500', 'roles' => ['siswa']],
                    ['key' => 'ujian-cbt-2-siswa-nilai', 'label' => 'Nilai & Hasil', 'group' => 'Portal Siswa', 'icon' => 'trophy', 'idleIcon' => 'text-amber-500', 'roles' => ['siswa']],
                    ['key' => 'ujian-cbt-2-siswa-absensi', 'label' => 'Kehadiran', 'group' => 'Portal Siswa', 'icon' => 'user-check', 'idleIcon' => 'text-teal-500', 'roles' => ['siswa']],
                    ['key' => 'ujian-cbt-2-siswa-catatan', 'label' => 'Catatan Guru & Wali', 'group' => 'Portal Siswa', 'icon' => 'message-square', 'idleIcon' => 'text-rose-500', 'roles' => ['siswa']],
                    ['key' => 'ujian-cbt-2-kelasmateri', 'label' => 'Materi', 'group' => 'Data E-Learning', 'icon' => 'file-text', 'idleIcon' => 'text-cyan-500', 'roles' => ['admin', 'guru']],
                    ['key' => 'ujian-cbt-2-kelastugas', 'label' => 'Tugas', 'group' => 'Data E-Learning', 'icon' => 'clipboard-list', 'idleIcon' => 'text-cyan-500', 'roles' => ['admin', 'guru']],
                    ['key' => 'ujian-cbt-2-kelasmaterijadwal', 'label' => 'Jadwal Materi/Tugas', 'group' => 'Data E-Learning', 'icon' => 'calendar', 'idleIcon' => 'text-cyan-500', 'roles' => ['admin', 'guru']],
                    ['key' => 'ujian-cbt-2-cbtjenis', 'label' => 'Jenis Ujian', 'group' => 'Data Ujian', 'icon' => 'layers', 'idleIcon' => 'text-violet-500', 'roles' => ['admin']],
                    ['key' => 'ujian-cbt-2-cbtsesi', 'label' => 'Sesi', 'group' => 'Data Ujian', 'icon' => 'clock', 'idleIcon' => 'text-violet-500', 'roles' => ['admin']],
                    ['key' => 'ujian-cbt-2-cbtruang', 'label' => 'Ruang', 'group' => 'Data Ujian', 'icon' => 'door-open', 'idleIcon' => 'text-violet-500', 'roles' => ['admin']],
                    ['key' => 'ujian-cbt-2-cbtsesisiswa', 'label' => 'Atur Ruang/Sesi', 'group' => 'Data Ujian', 'icon' => 'user-check', 'idleIcon' => 'text-violet-500', 'roles' => ['admin']],
                    ['key' => 'ujian-cbt-2-cbtnomorpeserta', 'label' => 'Nomor Peserta', 'group' => 'Data Ujian', 'icon' => 'id-card', 'idleIcon' => 'text-violet-500', 'roles' => ['admin']],
                    ['key' => 'ujian-cbt-2-cbtbanksoal', 'label' => 'Bank Soal', 'group' => 'Data Ujian', 'icon' => 'folder-open', 'idleIcon' => 'text-violet-500', 'roles' => ['admin', 'guru']],
                    ['key' => 'ujian-cbt-2-cbtjadwal', 'label' => 'Jadwal & Alokasi', 'group' => 'Data Ujian', 'icon' => 'calendar', 'idleIcon' => 'text-violet-500', 'roles' => ['admin', 'guru']],
                    ['key' => 'ujian-cbt-2-cbtpengawas', 'label' => 'Atur Pengawas', 'group' => 'Data Ujian', 'icon' => 'shield', 'idleIcon' => 'text-violet-500', 'roles' => ['admin']],
                    ['key' => 'ujian-cbt-2-cbttoken', 'label' => 'Token', 'group' => 'Data Ujian', 'icon' => 'key-round', 'idleIcon' => 'text-violet-500', 'roles' => ['admin', 'guru']],
                    ['key' => 'ujian-cbt-2-kelasstatus', 'label' => 'Nilai Harian', 'group' => 'Hasil E-Learning', 'icon' => 'check-square', 'idleIcon' => 'text-emerald-500', 'roles' => ['admin', 'guru']],
                    ['key' => 'ujian-cbt-2-kelasnilai', 'label' => 'Rekap Nilai', 'group' => 'Hasil E-Learning', 'icon' => 'trophy', 'idleIcon' => 'text-emerald-500', 'roles' => ['admin', 'guru']],
                    ['key' => 'ujian-cbt-2-cbtcetak', 'label' => 'Cetak & Kop', 'group' => 'Pelaksanaan Ujian', 'icon' => 'printer', 'idleIcon' => 'text-rose-500', 'roles' => ['admin', 'guru']],
                    ['key' => 'ujian-cbt-2-cbtstatus', 'label' => 'Status Siswa', 'group' => 'Pelaksanaan Ujian', 'icon' => 'activity', 'idleIcon' => 'text-rose-500', 'roles' => ['admin', 'guru']],
                    ['key' => 'ujian-cbt-2-cbtnilai', 'label' => 'Hasil & Koreksi', 'group' => 'Pelaksanaan Ujian', 'icon' => 'file-text', 'idleIcon' => 'text-rose-500', 'roles' => ['admin', 'guru']],
                    ['key' => 'ujian-cbt-2-cbtanalisis', 'label' => 'Analisis Soal', 'group' => 'Pelaksanaan Ujian', 'icon' => 'bar-chart-3', 'idleIcon' => 'text-rose-500', 'roles' => ['admin', 'guru']],
                    ['key' => 'ujian-cbt-2-cbtrekap', 'label' => 'Rekap Nilai Ujian', 'group' => 'Pelaksanaan Ujian', 'icon' => 'trophy', 'idleIcon' => 'text-rose-500', 'roles' => ['admin', 'guru']],
                ], static function (array $it) use ($roleRaw, $user): bool {
                    $isClassOnly = ($roleRaw === 'siswa' && trim((string)($user['studentId'] ?? '')) === '') || $roleRaw === 'sekretaris';
                    if ($isClassOnly) {
                        return $it['key'] === 'ujian-cbt-2-dashboard';
                    }
                    return in_array($roleRaw, $it['roles'], true);
                })),
                'tone' => 'teal',
                'sectionHeader' => '',
            ],
        ];
        $shownEvalHeader = false;
        foreach ($extraGroups as $grp):
          $visibleSubs = array_values(array_filter($grp['items'], static fn (array $s): bool => isMenuAllowed($user, $s['key'])));
          if (count($visibleSubs) === 0) continue;
          if (!$shownEvalHeader && in_array($grp['id'], ['raport', 'catatan-guru-wali', 'raport-semester', 'analisis-tka', 'ujian-cbt', 'ujian-cbt-2'], true)):
            $shownEvalHeader = true;
        ?>
          <div class="px-2.5 pt-3 pb-1 text-[11px] font-semibold text-violet-600/90 tracking-wide border-t border-indigo-100/70 mt-2">Evaluasi &amp; Ujian</div>
        <?php endif;
          $grpHrefMenu = (string)($grp['hrefMenu'] ?? '');
          $grpActive = $grpHrefMenu !== ''
            ? ($effectiveMenu === $grpHrefMenu)
            : ($grp['id'] === 'ujian-cbt'
              ? ($effectiveMenu === 'ujian-cbt' || (str_starts_with($effectiveMenu, 'ujian-cbt-') && !str_starts_with($effectiveMenu, 'ujian-cbt-2')))
              : str_starts_with($effectiveMenu, $grp['prefix']));
          $grpTone = $navToneStyles[$grp['tone']];
          $lastSubGroup = '';
          if ($grpHrefMenu !== ''):
        ?>
          <div class="pt-0.5">
            <a href="index.php?menu=<?= e($grpHrefMenu) ?>"
               class="nav-item w-full flex items-center gap-3 px-2.5 py-2 text-sm font-medium rounded-xl whitespace-nowrap <?= $grpActive ? $grpTone['activeRow'] . ' nav-item-active font-semibold' : $grpTone['hoverRow'] ?>">
              <span class="nav-icon-chip w-8 h-8 rounded-lg flex items-center justify-center shrink-0 <?= $grpActive ? $grpTone['chipActive'] : $grpTone['chipIdle'] ?>">
                <i data-lucide="<?= e($grp['icon']) ?>" class="w-4 h-4 shrink-0"></i>
              </span>
              <span class="truncate"><?= e($grp['title']) ?></span>
            </a>
          </div>
        <?php continue; endif; ?>
          <div class="pt-0.5">
            <button type="button" onclick="toggleSubMenu('<?= e($grp['id']) ?>')"
               aria-expanded="<?= $grpActive ? 'true' : 'false' ?>"
               class="nav-item w-full flex items-center justify-between gap-2 px-2.5 py-2 text-sm font-medium rounded-xl whitespace-nowrap cursor-pointer <?= $grpActive ? $grpTone['activeRow'] . ' nav-item-active font-semibold' : $grpTone['hoverRow'] ?>">
              <span class="flex items-center gap-3 min-w-0">
                <span class="nav-icon-chip w-8 h-8 rounded-lg flex items-center justify-center shrink-0 <?= $grpActive ? $grpTone['chipActive'] : $grpTone['chipIdle'] ?>">
                  <i data-lucide="<?= e($grp['icon']) ?>" class="w-4 h-4 shrink-0"></i>
                </span>
                <span class="truncate"><?= e($grp['title']) ?></span>
              </span>
              <i data-lucide="chevron-down" id="chevron-<?= e($grp['id']) ?>" class="w-4 h-4 shrink-0 transition-transform duration-200 <?= $grpActive ? 'text-white/90' : 'text-slate-400 -rotate-90' ?>"></i>
            </button>
            <?php $isCompactSubGroup = in_array($grp['id'], ['raport', 'raport-semester', 'analisis-tka'], true); ?>
            <div id="submenu-<?= e($grp['id']) ?>" class="<?= $grpActive ? 'nav-submenu-enter ' : 'hidden ' ?>relative <?= $isCompactSubGroup ? 'ml-4 pl-2.5 space-y-0.5 mt-1 pb-0.5' : 'ml-5 pl-3.5 space-y-1 mt-1.5 pb-1' ?>">
              <span aria-hidden="true" class="absolute left-0 top-1 bottom-1 w-0.5 rounded-full bg-gradient-to-b <?= e($grpTone['subLine']) ?>"></span>
              <?php foreach ($visibleSubs as $sub):
                $subGroupLabel = (string)($sub['group'] ?? '');
                if ($subGroupLabel !== '' && $subGroupLabel !== $lastSubGroup):
                  $lastSubGroup = $subGroupLabel;
              ?>
                <div class="<?= $isCompactSubGroup ? 'px-1.5 pt-1 pb-0.5 text-[10px]' : 'px-2 pt-1.5 pb-0.5 text-[11px]' ?> font-semibold text-amber-600/80"><?= e($subGroupLabel) ?></div>
              <?php endif; $subActive = $effectiveMenu === $sub['key']; $subTone = $navToneStyles[$inferNavTone($sub['idleIcon'])]; ?>
                <a href="index.php?menu=<?= e($sub['key']) ?>"
                   class="nav-item w-full flex items-center <?= $isCompactSubGroup ? 'gap-2 px-1.5 py-1 text-[11.5px]' : 'gap-2.5 px-2 py-1.5 text-xs' ?> font-medium rounded-lg whitespace-nowrap <?= $subActive ? $subTone['subActive'] . ' nav-item-active font-semibold' : 'text-slate-600 hover:bg-white/90 hover:text-slate-900 hover:shadow-xs' ?>">
                  <span class="nav-icon-chip <?= $isCompactSubGroup ? 'w-5 h-5' : 'w-6 h-6' ?> rounded-md flex items-center justify-center shrink-0 <?= $subActive ? $subTone['chipActive'] : $subTone['chipIdle'] ?>">
                    <i data-lucide="<?= e($sub['icon']) ?>" class="<?= $isCompactSubGroup ? 'w-3 h-3' : 'w-3.5 h-3.5' ?> shrink-0"></i>
                  </span>
                  <span class="truncate"><?= e($sub['label']) ?></span>
                </a>
              <?php endforeach; ?>
            </div>
          </div>
        <?php endforeach; ?>

        <?php if ($roleRaw === 'admin'): ?>
          <div class="pt-3 mt-2 border-t border-indigo-100/80 space-y-1">
            <div class="px-2.5 pb-1 text-[11px] font-semibold text-rose-500/90 tracking-wide">Sistem</div>
            <a href="index.php?menu=backup-restore"
               class="nav-item w-full flex items-center gap-3 px-2.5 py-2 text-sm font-semibold rounded-xl whitespace-nowrap <?= $effectiveMenu === 'backup-restore' ? $navToneStyles['emerald']['activeRow'] . ' nav-item-active' : 'text-emerald-800 border border-transparent hover:bg-emerald-50/90 hover:text-emerald-950' ?>">
              <span class="nav-icon-chip w-8 h-8 rounded-lg flex items-center justify-center shrink-0 <?= $effectiveMenu === 'backup-restore' ? $navToneStyles['emerald']['chipActive'] : 'bg-emerald-100 text-emerald-600' ?>">
                <i data-lucide="archive-restore" class="w-4 h-4 shrink-0"></i>
              </span>
              <span class="truncate">Backup &amp; Restore</span>
            </a>
            <a href="index.php?menu=users-admin"
               class="nav-item w-full flex items-center gap-3 px-2.5 py-2 text-sm font-semibold rounded-xl whitespace-nowrap <?= $effectiveMenu === 'users-admin' ? $navToneStyles['rose']['activeRow'] . ' nav-item-active' : 'text-rose-800 border border-transparent hover:bg-rose-50/90 hover:text-rose-950' ?>">
              <span class="nav-icon-chip w-8 h-8 rounded-lg flex items-center justify-center shrink-0 <?= $effectiveMenu === 'users-admin' ? $navToneStyles['rose']['chipActive'] : 'bg-rose-100 text-rose-600' ?>">
                <?php if ($adminSidebarLogo !== ''): ?>
                  <img id="sksd-admin-sidebar-logo-img" src="<?= e($adminSidebarLogo) ?>" alt="Logo" class="w-5 h-5 rounded-full object-cover shrink-0 border border-white/70">
                <?php else: ?>
                  <i data-lucide="shield" class="w-4 h-4 shrink-0"></i>
                <?php endif; ?>
              </span>
              <span class="truncate">Administrator Sistem</span>
            </a>
          </div>
        <?php endif; ?>
      </nav>
    </div>

    <div class="relative p-4 border-t border-indigo-100/80 bg-gradient-to-br from-indigo-50/80 via-white/90 to-sky-50/80">
      <div class="h-0.5 absolute inset-x-0 top-0 bg-gradient-to-r from-indigo-400 via-sky-400 to-teal-400 opacity-70"></div>
      <div class="flex items-center gap-3">
        <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-indigo-500 via-sky-500 to-teal-500 text-white font-bold text-sm flex items-center justify-center shadow-md shadow-indigo-500/20 shrink-0">
          <?= e($userInitial) ?>
        </div>
        <div class="min-w-0 flex-1 space-y-0.5">
          <div class="text-[11px] font-medium text-slate-500 leading-tight">Masuk sebagai</div>
          <div class="text-sm font-bold text-slate-900 truncate leading-tight"><?= e($user['name']) ?></div>
          <div class="flex flex-wrap items-center gap-1.5 text-[11px] font-semibold leading-tight">
            <span class="<?= e($footerBadgeClass) ?>"><?= e($roleLabel) ?></span>
            <?php if ($isLoginSelectionLocked): ?>
              <span class="inline-flex items-center gap-0.5 text-amber-700" title="<?= $roleRaw === 'sekretaris' ? 'Pilihan tingkat &amp; kelas dikunci sesuai pengaturan akun Sekretaris Kelas' : 'Pilihan Tingkat/Kelas/Siswa dikunci sesuai menu login' ?>">
                <span aria-hidden="true" class="text-slate-300">·</span>
                <i data-lucide="lock" class="w-2.5 h-2.5"></i>
                Terkunci
              </span>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </div>
  </aside>

  <div id="app-main-shell" class="relative z-10 flex-1 min-w-0 flex flex-col">
    <header id="app-header" class="print:hidden relative h-16 bg-white/90 backdrop-blur-xl px-4 sm:px-8 flex items-center justify-between gap-4 sticky top-0 z-30 shadow-[0_2px_16px_rgba(99,102,241,0.06)]">
      <div aria-hidden="true" class="h-[2px] absolute inset-x-0 bottom-0 bg-gradient-to-r from-indigo-500 via-sky-500 via-emerald-500 via-amber-500 to-rose-500 nav-animated-gradient opacity-80"></div>
      <div class="flex items-center gap-3 min-w-0">
        <button type="button" onclick="toggleSidebar(true)" aria-label="Buka navigasi" class="p-2 -ml-2 rounded-xl bg-indigo-50/80 text-indigo-700 hover:bg-indigo-100 hover:scale-105 active:scale-95 transition-all lg:hidden cursor-pointer shrink-0">
          <i data-lucide="menu" class="w-5 h-5"></i>
        </button>
        <div class="flex items-center gap-2 text-sm truncate">
          <span class="font-bold bg-gradient-to-r from-indigo-600 to-sky-600 bg-clip-text text-transparent hidden sm:inline whitespace-nowrap shrink-0"><?= e($portalHeaderLabel) ?></span>
          <span class="text-slate-300 hidden sm:inline">/</span>
          <h1 class="font-semibold text-slate-900 truncate"><?= e($activeNavLabel) ?></h1>
        </div>
      </div>

      <div class="flex items-center gap-2 sm:gap-2.5 shrink-0">
        <button type="button"
                id="sksd-header-presence-btn"
                onclick="if (typeof window.showActiveUsersNotif === 'function') window.showActiveUsersNotif(true, []);"
                aria-label="Tampilkan pemberitahuan akun yang sedang aktif"
                title="Lihat pemberitahuan akun yang sedang aktif saat ini"
                class="relative inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-gradient-to-r from-emerald-50 to-teal-50 hover:from-emerald-100 hover:to-teal-100 text-emerald-800 border border-emerald-200/80 text-xs font-semibold transition-all duration-150 hover:-translate-y-0.5 active:scale-95 cursor-pointer shrink-0 whitespace-nowrap">
          <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse shrink-0"></span>
          <i data-lucide="user-check" class="w-3.5 h-3.5 shrink-0 text-emerald-600"></i>
          <span class="hidden md:inline">Akun Aktif</span>
          <span id="sksd-header-presence-count" class="px-1.5 py-0.5 rounded-md bg-emerald-600 text-white text-[10px] font-bold font-mono tabular-nums leading-none">1</span>
        </button>
        <button type="button"
                onclick="if (typeof window.showActivePeriodNotif === 'function') window.showActivePeriodNotif(true, false);"
                aria-label="Tampilkan notifikasi tahun pelajaran aktif"
                title="Tampilkan notifikasi Tahun Pelajaran aktif"
                class="relative inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-gradient-to-r from-indigo-50 to-sky-50 hover:from-indigo-100 hover:to-sky-100 text-indigo-700 border border-indigo-200/80 text-xs font-semibold transition-all duration-150 hover:-translate-y-0.5 active:scale-95 cursor-pointer shrink-0 whitespace-nowrap">
          <i data-lucide="bell" class="w-3.5 h-3.5 shrink-0 text-indigo-600"></i>
          <span class="hidden sm:inline">Info Periode</span>
        </button>
        <a href="api.php?action=auth_logout"
           onclick="try { sessionStorage.removeItem('sksd_notified_period_key'); sessionStorage.removeItem('sksd_notified_active_users_v1'); if (window.SKSD && typeof window.SKSD.getPresenceSessionId === 'function') { this.href = 'api.php?action=auth_logout&sid=' + encodeURIComponent(window.SKSD.getPresenceSessionId()); } } catch (e) {}"
           class="px-3 py-1.5 text-xs font-semibold text-rose-700 bg-rose-50 hover:bg-rose-100 border border-rose-200/80 rounded-xl transition-all duration-150 hover:-translate-y-0.5 active:scale-95 whitespace-nowrap shrink-0">
          Keluar
        </a>
        <a href="index.php?menu=<?= e($ctaTarget) ?>"
           class="nav-cta-shimmer px-4 py-2 text-xs font-semibold text-white bg-gradient-to-r from-indigo-600 via-sky-500 to-teal-500 nav-animated-gradient rounded-xl shadow-md shadow-indigo-500/25 hover:shadow-lg hover:shadow-indigo-500/30 hover:-translate-y-0.5 active:scale-95 transition-all whitespace-nowrap shrink-0">
          <?= e($ctaLabel) ?>
        </a>
      </div>
    </header>

    <?php
    $isCompactMain = str_starts_with($effectiveMenu, 'absensi-')
        || str_starts_with($effectiveMenu, 'raport-sts-')
        || $effectiveMenu === 'catatan-guru-wali'
        || str_starts_with($effectiveMenu, 'penilaian-')
        || str_starts_with($effectiveMenu, 'raport-semester-')
        || str_starts_with($effectiveMenu, 'analisis-tka-');
    ?>
    <main class="flex-1 <?= $isCompactMain ? 'p-2.5 sm:p-3 lg:p-4' : 'p-4 sm:p-6 lg:p-8' ?> print:p-0 max-w-[1440px] w-full mx-auto">
<?php
}

function renderLayoutEnd(): void
{
    ?>
    </main>
  </div>

  <!-- Global In-Page Toast Container -->
  <div id="sksd-toast-container" class="print:hidden fixed bottom-5 right-4 sm:right-5 z-[90] flex flex-col gap-3 w-[calc(100vw-2rem)] sm:w-full max-w-sm pointer-events-none"></div>

  <!-- Global In-Page Confirm Modal -->
  <div id="sksd-confirm-modal" class="print:hidden hidden fixed inset-0 z-[100] bg-slate-900/30 backdrop-blur-xs flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="sksd-confirm-title">
    <div class="bg-white rounded-2xl border border-slate-200 shadow-2xl max-w-md w-full overflow-hidden">
      <div id="sksd-confirm-bar" class="h-1.5 bg-gradient-to-r from-rose-500 to-orange-500"></div>
      <div class="p-6 space-y-4">
        <div class="flex items-start gap-3">
          <div id="sksd-confirm-icon-wrap" class="w-10 h-10 rounded-xl bg-rose-100 text-rose-600 flex items-center justify-center shrink-0">
            <i data-lucide="alert-triangle" class="w-5 h-5"></i>
          </div>
          <div class="min-w-0 flex-1">
            <h3 id="sksd-confirm-title" class="text-base font-bold text-slate-900">Konfirmasi Tindakan</h3>
            <div id="sksd-confirm-body" class="text-xs text-slate-600 leading-relaxed mt-1.5"></div>
          </div>
        </div>
        <div class="flex items-center justify-end gap-2.5 pt-2 border-t border-slate-100">
          <button type="button" id="sksd-confirm-cancel" class="px-4 py-2 text-xs font-semibold text-slate-700 bg-slate-100 hover:bg-slate-200 rounded-xl cursor-pointer">
            Batal
          </button>
          <button type="button" id="sksd-confirm-ok" class="px-4 py-2 text-xs font-semibold text-white bg-rose-600 hover:bg-rose-700 rounded-xl shadow-xs cursor-pointer">
            Ya, Lanjutkan
          </button>
        </div>
      </div>
    </div>
  </div>

  <?php $appJsVer = (string)(@filemtime(__DIR__ . '/../assets/js/app.js') ?: '1'); ?>
  <script src="assets/js/app.js?v=<?php echo $appJsVer; ?>"></script>
  <script>
    window.__SKSD_CANONICAL_URL = <?php echo json_encode(APP_CANONICAL_URL, JSON_UNESCAPED_SLASHES); ?>;
    window.__SKSD_CURRENT_USER = <?php echo json_encode($GLOBALS['__SKSD_CURRENT_USER_INFO'] ?? [
        'id' => '',
        'username' => '',
        'name' => '',
        'role' => 'guru',
        'classId' => '',
        'canViewDashboard' => true,
        'canViewActiveAccounts' => false,
        'activeMenu' => 'dashboard',
        'activeNavLabel' => 'Dashboard',
    ], JSON_UNESCAPED_UNICODE); ?>;
    if (window.SKSD && typeof window.SKSD.initAuthPersistence === 'function') {
      window.SKSD.initAuthPersistence(<?php echo hasIncomingAuthCookie() ? 'true' : 'false'; ?>);
    }
    if (window.SKSD && typeof window.SKSD.initPresenceHeartbeat === 'function') {
      window.SKSD.initPresenceHeartbeat(<?php echo json_encode((string)($GLOBALS['__SKSD_ACTIVE_NAV_LABEL'] ?? 'Dashboard'), JSON_UNESCAPED_UNICODE); ?>);
    }
    function toggleSidebar(open) {
      const sb = document.getElementById('app-sidebar');
      const bd = document.getElementById('mobile-backdrop');
      if (open) {
        sb.classList.remove('-translate-x-full');
        bd.classList.remove('hidden');
      } else {
        sb.classList.add('-translate-x-full');
        bd.classList.add('hidden');
      }
    }
    function toggleSubMenu(id) {
      const submenu = document.getElementById('submenu-' + id);
      if (!submenu) return;
      const shouldOpen = submenu.classList.contains('hidden');
      ['absensi', 'penilaian', 'curhat', 'kedisiplinan', 'raport', 'raport-semester', 'analisis-tka', 'ujian-cbt', 'ujian-cbt-2'].forEach(function (gid) {
        const el = document.getElementById('submenu-' + gid);
        const ch = document.getElementById('chevron-' + gid);
        const btn = el ? el.previousElementSibling : null;
        if (!el) return;
        if (gid === id && shouldOpen) {
          el.classList.remove('hidden', 'nav-submenu-enter');
          void el.offsetWidth;
          el.classList.add('nav-submenu-enter');
          if (ch) ch.classList.remove('-rotate-90');
          if (btn) btn.setAttribute('aria-expanded', 'true');
        } else {
          el.classList.add('hidden');
          el.classList.remove('nav-submenu-enter');
          if (ch) ch.classList.add('-rotate-90');
          if (btn) btn.setAttribute('aria-expanded', 'false');
        }
      });
    }
    (function () {
      var activePeriodInfo = <?= json_encode($GLOBALS['__SKSD_ACTIVE_PERIOD_INFO'] ?? [
          'userId' => '',
          'id' => '',
          'year' => '2026/2027',
          'semester' => 'Ganjil',
          'canManage' => false,
          'activeMenu' => 'dashboard',
      ], JSON_UNESCAPED_UNICODE) ?>;
      var activePeriodNotifTimer = null;

      function escText(value) {
        return String(value || '')
          .replace(/&/g, '&amp;')
          .replace(/</g, '&lt;')
          .replace(/>/g, '&gt;')
          .replace(/"/g, '&quot;')
          .replace(/'/g, '&#39;');
      }

      function removeActivePeriodCard() {
        if (activePeriodNotifTimer) {
          window.clearTimeout(activePeriodNotifTimer);
          activePeriodNotifTimer = null;
        }
        var existing = document.getElementById('sksd-active-period-notif');
        if (existing && existing.parentNode) {
          existing.parentNode.removeChild(existing);
        }
      }

      function scheduleActivePeriodRemove(delayMs) {
        if (activePeriodNotifTimer) {
          window.clearTimeout(activePeriodNotifTimer);
        }
        activePeriodNotifTimer = window.setTimeout(function () {
          removeActivePeriodCard();
        }, delayMs || 8000);
      }

      window.showActivePeriodNotif = function (manualTrigger, isSwitched) {
        var container = document.getElementById('sksd-toast-container');
        if (!container || !activePeriodInfo || !activePeriodInfo.year) return;

        removeActivePeriodCard();

        var card = document.createElement('div');
        card.id = 'sksd-active-period-notif';
        card.setAttribute('role', 'status');
        card.setAttribute('aria-live', 'polite');
        card.className = 'pointer-events-auto bg-white/95 backdrop-blur-md rounded-2xl border border-indigo-200 shadow-2xl overflow-hidden';

        var titleText = isSwitched ? 'Periode Aktif Diperbarui' : 'Tahun Pelajaran Sedang Aktif';
        var manageBtn = (activePeriodInfo.canManage && activePeriodInfo.activeMenu !== 'tahun-pelajaran')
          ? '<a href="index.php?menu=tahun-pelajaran" class="px-2.5 py-1.5 rounded-lg text-[11px] font-semibold bg-indigo-600 hover:bg-indigo-700 text-white transition-colors">Kelola Periode</a>'
          : '';

        card.innerHTML =
          '<div class="h-1.5 bg-gradient-to-r from-indigo-600 via-blue-600 to-emerald-500"></div>' +
          '<div class="p-4 flex items-start gap-3">' +
            '<div class="w-10 h-10 rounded-xl bg-indigo-50 border border-indigo-200 text-indigo-600 flex items-center justify-center shrink-0">' +
              '<i data-lucide="calendar-range" class="w-5 h-5"></i>' +
            '</div>' +
            '<div class="min-w-0 flex-1">' +
              '<div class="flex items-center justify-between gap-2">' +
                '<div class="flex items-center gap-1.5 min-w-0">' +
                  '<span class="text-[11px] font-bold uppercase tracking-wider text-indigo-600 truncate">' + escText(titleText) + '</span>' +
                  '<span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded-md text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200 shrink-0">' +
                    '<span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>' +
                    'AKTIF' +
                  '</span>' +
                '</div>' +
                '<button type="button" data-close-active-period aria-label="Tutup notifikasi tahun pelajaran aktif" class="p-1 -mr-1 -mt-1 text-slate-400 hover:text-slate-700 hover:bg-slate-100 rounded-lg transition-colors cursor-pointer shrink-0">' +
                  '<i data-lucide="x" class="w-4 h-4"></i>' +
                '</button>' +
              '</div>' +
              '<p class="mt-1 text-sm font-bold text-slate-900 leading-snug">Tahun Pelajaran ' + escText(activePeriodInfo.year) + ' · Semester ' + escText(activePeriodInfo.semester || 'Ganjil') + '</p>' +
              '<div class="mt-3 flex items-center gap-2">' +
                manageBtn +
                '<button type="button" data-close-active-period class="px-2.5 py-1.5 rounded-lg text-[11px] font-semibold bg-slate-100 hover:bg-slate-200 text-slate-700 transition-colors cursor-pointer">Tutup</button>' +
              '</div>' +
            '</div>' +
          '</div>';

        card.addEventListener('mouseenter', function () {
          if (activePeriodNotifTimer) {
            window.clearTimeout(activePeriodNotifTimer);
            activePeriodNotifTimer = null;
          }
        });
        card.addEventListener('mouseleave', function () {
          scheduleActivePeriodRemove(6000);
        });
        card.querySelectorAll('[data-close-active-period]').forEach(function (btn) {
          btn.addEventListener('click', removeActivePeriodCard);
        });

        container.appendChild(card);
        if (window.lucide && typeof window.lucide.createIcons === 'function') {
          window.lucide.createIcons();
        }
        scheduleActivePeriodRemove(manualTrigger ? 9000 : 8000);
      };

      try {
        var storageKey = 'sksd_notified_period_key';
        var currentKey = [
          activePeriodInfo.userId || '',
          activePeriodInfo.id || '',
          activePeriodInfo.year || '',
          activePeriodInfo.semester || 'Ganjil'
        ].join('|');
        var prevKey = window.sessionStorage.getItem(storageKey) || '';
        if (prevKey !== currentKey) {
          var prevUserPrefix = (activePeriodInfo.userId || '') + '|';
          var switched = prevKey !== '' && prevKey.indexOf(prevUserPrefix) === 0;
          window.sessionStorage.setItem(storageKey, currentKey);
          window.showActivePeriodNotif(false, switched);
        }
      } catch (e) {
        window.showActivePeriodNotif(false, false);
      }
      window.__SKSD_CURRENT_USER = window.__SKSD_CURRENT_USER || <?= json_encode($GLOBALS['__SKSD_CURRENT_USER_INFO'] ?? [
          'id' => '',
          'username' => '',
          'name' => '',
          'role' => 'guru',
          'classId' => '',
          'canViewDashboard' => true,
          'canViewActiveAccounts' => false,
          'activeMenu' => 'dashboard',
          'activeNavLabel' => 'Dashboard',
      ], JSON_UNESCAPED_UNICODE) ?>;

      window.SKSD_PRESENCE_UI = {
        escText: escText,
        formatRole: function (role) {
          switch (String(role || '')) {
            case 'admin': return 'Admin';
            case 'guru': return 'Guru / Staf';
            case 'sekretaris': return 'Sekretaris';
            case 'siswa': return 'Peserta Didik';
            default: return role ? String(role) : 'Pengguna';
          }
        },
        accountKey: function (entry) {
          if (!entry) return '';
          return [
            entry.portal || 'staff',
            String(entry.userId || entry.username || entry.name || '').trim().toLowerCase(),
            String(entry.name || '').trim().toLowerCase(),
            String(entry.role || '').trim().toLowerCase(),
            String(entry.className || '').trim().toLowerCase()
          ].join('::');
        },
        entryKey: function (entry) {
          if (!entry) return '';
          var ip = String(entry.ipAddress || '').trim().toLowerCase() || 'unknown';
          return this.accountKey(entry) + '::' + ip;
        },
        isSameAccount: function (entry, me) {
          me = me || window.__SKSD_CURRENT_USER;
          if (!entry || !me) return false;
          if (entry.userId && me.id && String(entry.userId) === String(me.id)) return true;
          if (entry.username && me.username && String(entry.username).toLowerCase() === String(me.username).toLowerCase()) return true;
          var myPortal = me.role === 'siswa' ? 'student' : 'staff';
          return entry.portal === myPortal && entry.name === me.name && entry.role === me.role;
        },
        isSelf: function (entry, me, summary) {
          if (!this.isSameAccount(entry, me)) return false;
          var curSummary = summary || window.__SKSD_PRESENCE;
          var myIp = curSummary && curSummary.clientIp ? String(curSummary.clientIp).trim().toLowerCase() : '';
          var entryIp = entry && entry.ipAddress ? String(entry.ipAddress).trim().toLowerCase() : '';
          if (myIp && entryIp && myIp !== entryIp) return false;
          return true;
        },
        formatClock: function (isoStr) {
          if (!isoStr) return '';
          var ts = Date.parse(isoStr);
          if (!Number.isFinite(ts)) return '';
          try {
            return new Date(ts).toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' });
          } catch (e) {
            return '';
          }
        },
        formatRelSeen: function (isoStr) {
          if (!isoStr) return 'Baru saja aktif';
          var ts = Date.parse(isoStr);
          if (!Number.isFinite(ts)) return 'Baru saja aktif';
          var diffSec = Math.max(0, Math.round((Date.now() - ts) / 1000));
          if (diffSec < 12) return 'Aktif sekarang';
          if (diffSec < 60) return diffSec + ' dtk lalu';
          return Math.max(1, Math.floor(diffSec / 60)) + ' mnt lalu';
        },
        formatDuration: function (totalSeconds) {
          var sec = Math.max(0, Math.floor(Number(totalSeconds) || 0));
          if (sec < 60) return sec + ' detik';
          var hours = Math.floor(sec / 3600);
          var mins = Math.floor((sec % 3600) / 60);
          var remSec = sec % 60;
          if (hours > 0) {
            return mins > 0 ? (hours + ' jam ' + mins + ' menit') : (hours + ' jam');
          }
          if (remSec > 0 && mins < 10) {
            return mins + ' menit ' + remSec + ' detik';
          }
          return mins + ' menit';
        },
        formatShortDate: function (dateStr) {
          if (!dateStr || !/^\d{4}-\d{2}-\d{2}$/.test(dateStr)) return dateStr || '';
          var parts = dateStr.split('-');
          var dt = new Date(Date.UTC(Number(parts[0]), Number(parts[1]) - 1, Number(parts[2]), 12, 0, 0));
          try {
            return dt.toLocaleDateString('id-ID', {
              weekday: 'long',
              day: 'numeric',
              month: 'long',
              year: 'numeric',
              timeZone: 'Asia/Jakarta'
            });
          } catch (e) {
            return dateStr;
          }
        }
      };

      var activeUsersNotifTimer = null;
      var activeUsersHovered = false;
      var activeUsersKnownKeys = null;
      var activeUsersRecentJoined = [];
      var activeUsersJoinedMap = new Map();
      window.__SKSD_LAYOUT_PRESENCE_READY = true;

      function removeActiveUsersCard(preserveTimer) {
        if (!preserveTimer) {
          activeUsersHovered = false;
          if (activeUsersNotifTimer) {
            window.clearTimeout(activeUsersNotifTimer);
            activeUsersNotifTimer = null;
          }
        }
        var existing = document.getElementById('sksd-active-users-notif');
        if (existing && existing.parentNode) {
          existing.parentNode.removeChild(existing);
        }
      }

      function scheduleActiveUsersRemove(delayMs) {
        if (activeUsersNotifTimer) {
          window.clearTimeout(activeUsersNotifTimer);
        }
        activeUsersNotifTimer = window.setTimeout(function () {
          removeActiveUsersCard(false);
        }, delayMs || 8000);
      }

      window.showActiveUsersNotif = function (manualTrigger, newlyJoined, preserveTimer) {
        var me = window.__SKSD_CURRENT_USER || {};
        if (!me || (!me.id && !me.name)) {
          removeActiveUsersCard(false);
          return;
        }
        var container = document.getElementById('sksd-toast-container');
        if (!container) return;
        var summary = window.__SKSD_PRESENCE;
        if (!summary && window.SKSD && typeof window.SKSD.refreshPresence === 'function') {
          window.SKSD.refreshPresence().then(function (fresh) {
            if (fresh) window.showActiveUsersNotif(manualTrigger, newlyJoined, preserveTimer);
          }).catch(function () {});
        }

        var prevCard = document.getElementById('sksd-active-users-notif');
        var prevList = prevCard ? prevCard.querySelector('ul.overflow-y-auto') : null;
        var savedListScroll = prevList ? prevList.scrollTop : 0;

        removeActiveUsersCard(Boolean(preserveTimer));

        var ui = window.SKSD_PRESENCE_UI;
        var combined = [].concat((summary && summary.staff) || [], (summary && summary.student) || []);
        var totalOnline = (summary && typeof summary.totalOnline === 'number') ? summary.totalOnline : Math.max(1, combined.length);
        var isJoined = Array.isArray(newlyJoined) && newlyJoined.length > 0;
        var titleText = isJoined ? 'Akun Baru Sedang Aktif' : 'Akun Sedang Aktif Saat Ini';
        var joinedHtml = '';
        if (isJoined) {
          var joinedNames = newlyJoined.map(function (u) {
            return ui.escText(u.name) + ' (' + ui.escText(ui.formatRole(u.role)) + (u.className ? ' · ' + ui.escText(u.className) : '') + (u.activeMenuLabel ? ' · Membuka ' + ui.escText(u.activeMenuLabel) : '') + ')';
          }).join(', ');
          joinedHtml = '<p class="mt-1 text-xs font-semibold text-emerald-900 bg-emerald-50 border border-emerald-200/80 rounded-lg px-2 py-1 leading-snug">Baru masuk: ' + joinedNames + '</p>';
        }
        var badgeHtml = '<span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded-md text-[10px] font-bold font-mono tabular-nums bg-emerald-50 text-emerald-700 border border-emerald-200 shrink-0">' + totalOnline + ' Aktif</span>';

        var listHtml = '';
        if (combined.length === 0) {
          listHtml = '<p class="mt-1.5 text-xs text-slate-600">Anda sedang login sebagai <span class="font-semibold text-slate-900">' + ui.escText(me.name || 'Pengguna') + '</span> · Status aktif terpantau.</p>';
        } else {
          var accSessionCounts = {};
          combined.forEach(function (it) {
            var ak = ui.accountKey(it);
            accSessionCounts[ak] = (accSessionCounts[ak] || 0) + 1;
          });
          listHtml = '<ul class="mt-2 space-y-1.5 max-h-44 overflow-y-auto pr-1">' +
            combined.map(function (entry) {
              var isSelf = ui.isSelf(entry, me, summary);
              var isSameAccOtherSession = !isSelf && ui.isSameAccount(entry, me);
              var isMultiSession = (accSessionCounts[ui.accountKey(entry)] || 1) > 1;
              var roleTag = ui.formatRole(entry.role);
              var dotCls = entry.portal === 'staff' ? 'bg-emerald-500' : 'bg-teal-500';
              var rowCls = isSelf
                ? 'bg-indigo-50/75 border-indigo-200 text-indigo-950'
                : ((isMultiSession || isSameAccOtherSession)
                  ? 'bg-amber-50/80 border-amber-300 text-amber-950'
                  : 'bg-slate-50/80 border-slate-200/80 text-slate-800');
              var badgeCls = entry.portal === 'staff'
                ? 'bg-white text-indigo-700 border-indigo-200'
                : 'bg-teal-50 text-teal-700 border-teal-200';
              var keterangan = isSelf
                ? 'Sesi Anda saat ini'
                : (isSameAccOtherSession ? 'Aktif di sesi lain' : 'Sedang aktif');
              var subLine = [];
              if (entry.activeMenuLabel) subLine.push('Menu: ' + ui.escText(entry.activeMenuLabel));
              subLine.push('<span class="text-slate-600">Ket: ' + ui.escText(keterangan) + '</span>');
              return '<li class="flex items-center justify-between gap-2 rounded-lg px-2.5 py-1.5 border text-xs ' + rowCls + '">' +
                '<div class="min-w-0">' +
                  '<div class="flex items-center gap-1.5 min-w-0">' +
                    '<span class="w-1.5 h-1.5 rounded-full shrink-0 ' + dotCls + '"></span>' +
                    '<span class="font-semibold truncate">' + ui.escText(entry.name) + '</span>' +
                    (isSelf ? '<span class="px-1 py-0.5 rounded bg-indigo-600 text-white text-[9px] font-bold shrink-0">Anda</span>' : '') +
                    (!isSelf && (isMultiSession || isSameAccOtherSession) ? '<span class="px-1 py-0.5 rounded bg-amber-600 text-white text-[9px] font-bold shrink-0">Sesi Lain</span>' : '') +
                  '</div>' +
                  '<div class="text-[10px] text-slate-500 truncate pl-3">' + subLine.join(' · ') + '</div>' +
                '</div>' +
                '<span class="px-1.5 py-0.5 rounded text-[10px] font-semibold shrink-0 border ' + badgeCls + '">' +
                  ui.escText(roleTag) + (entry.className ? ' · ' + ui.escText(entry.className) : '') +
                '</span>' +
              '</li>';
            }).join('') +
          '</ul>';
        }

        var dashBtn = (me.canViewActiveAccounts && me.activeMenu !== 'daftar-akun-aktif')
          ? '<a href="index.php?menu=daftar-akun-aktif" class="px-2.5 py-1.5 rounded-lg text-[11px] font-semibold bg-emerald-600 hover:bg-emerald-700 text-white transition-colors">Buka Daftar Akun Aktif</a>'
          : '';

        var card = document.createElement('div');
        card.id = 'sksd-active-users-notif';
        card.setAttribute('role', 'status');
        card.setAttribute('aria-live', 'polite');
        card.className = 'pointer-events-auto bg-white/95 backdrop-blur-md rounded-2xl border border-emerald-200 shadow-2xl overflow-hidden';
        card.innerHTML =
          '<div class="h-1.5 bg-gradient-to-r from-emerald-500 via-teal-500 to-indigo-500"></div>' +
          '<div class="p-4 flex items-start gap-3">' +
            '<div class="w-10 h-10 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-700 flex items-center justify-center shrink-0 relative">' +
              '<i data-lucide="user-check" class="w-5 h-5"></i>' +
              '<span class="absolute -top-0.5 -right-0.5 flex h-2.5 w-2.5">' +
                '<span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>' +
                '<span class="relative inline-flex rounded-full h-2.5 w-2.5 bg-emerald-500 border border-white"></span>' +
              '</span>' +
            '</div>' +
            '<div class="min-w-0 flex-1">' +
              '<div class="flex items-center justify-between gap-2">' +
                '<div class="flex items-center gap-1.5 min-w-0">' +
                  '<span class="text-[11px] font-bold uppercase tracking-wider text-emerald-700 truncate">' + ui.escText(titleText) + '</span>' +
                  badgeHtml +
                '</div>' +
                '<button type="button" data-close-active-users aria-label="Tutup notifikasi akun aktif" class="p-1 -mr-1 -mt-1 text-slate-400 hover:text-slate-700 hover:bg-slate-100 rounded-lg transition-colors cursor-pointer shrink-0">' +
                  '<i data-lucide="x" class="w-4 h-4"></i>' +
                '</button>' +
              '</div>' +
              joinedHtml +
              listHtml +
              '<div class="mt-3 flex items-center gap-2">' +
                dashBtn +
                '<button type="button" data-close-active-users class="px-2.5 py-1.5 rounded-lg text-[11px] font-semibold bg-slate-100 hover:bg-slate-200 text-slate-700 transition-colors cursor-pointer">Tutup</button>' +
              '</div>' +
            '</div>' +
          '</div>';

        card.addEventListener('mouseenter', function () {
          activeUsersHovered = true;
          if (activeUsersNotifTimer) {
            window.clearTimeout(activeUsersNotifTimer);
            activeUsersNotifTimer = null;
          }
        });
        card.addEventListener('mouseleave', function () {
          activeUsersHovered = false;
          scheduleActiveUsersRemove(7000);
        });
        card.querySelectorAll('[data-close-active-users]').forEach(function (btn) {
          btn.addEventListener('click', function () {
            removeActiveUsersCard(false);
          });
        });

        container.insertBefore(card, container.firstChild);
        var newList = card.querySelector('ul.overflow-y-auto');
        if (newList && savedListScroll > 0) {
          newList.scrollTop = savedListScroll;
        }
        try {
          if (window.lucide && typeof window.lucide.createIcons === 'function') {
            window.lucide.createIcons();
          }
        } catch (e) {}
        if (!preserveTimer && !activeUsersHovered) {
          scheduleActiveUsersRemove(manualTrigger ? 10000 : 8500);
        }
      };

      window.addEventListener('sksd:presence-updated', function (ev) {
        var summary = (ev && ev.detail) || window.__SKSD_PRESENCE;
        if (!summary) return;
        window.__SKSD_PRESENCE = summary;
        var ui = window.SKSD_PRESENCE_UI;
        var me = window.__SKSD_CURRENT_USER || {};
        var combined = [].concat(summary.staff || [], summary.student || []);
        var totalOnline = typeof summary.totalOnline === 'number' ? summary.totalOnline : combined.length;

        var cntEl = document.getElementById('sksd-header-presence-count');
        if (cntEl) cntEl.textContent = String(Math.max(1, totalOnline));

        var nextSet = new Set();
        combined.forEach(function (e) { nextSet.add(ui.entryKey(e)); });

        if (activeUsersKnownKeys === null) {
          activeUsersKnownKeys = nextSet;
          window.__SKSD_NEWLY_JOINED = [];
          if (typeof window.__SKSD_RENDER_DASH_PRESENCE === 'function') {
            try {
              window.__SKSD_RENDER_DASH_PRESENCE(summary);
            } catch (e) {}
          }
          try {
            window.dispatchEvent(new CustomEvent('sksd:presence-rendered', { detail: { summary: summary, newlyJoined: [] } }));
          } catch (e) {}
          try {
            var sessKey = 'sksd_notified_active_users_v1';
            var myIdTag = String(me.id || me.name || 'user') + '|' + String(me.role || '');
            if (window.sessionStorage.getItem(sessKey) !== myIdTag) {
              window.sessionStorage.setItem(sessKey, myIdTag);
              window.showActiveUsersNotif(false, []);
            }
          } catch (e) {
            try {
              window.showActiveUsersNotif(false, []);
            } catch (e2) {}
          }
          return;
        }

        var nowMs = Date.now();
        var newlyJoined = combined.filter(function (entry) {
          var k = ui.entryKey(entry);
          return k && !activeUsersKnownKeys.has(k) && !ui.isSelf(entry, me, summary);
        });
        activeUsersKnownKeys = nextSet;

        newlyJoined.forEach(function (entry) {
          var k = ui.entryKey(entry);
          if (k) activeUsersJoinedMap.set(k, { entry: entry, joinedAt: nowMs });
        });
        activeUsersJoinedMap.forEach(function (item, k) {
          if (!nextSet.has(k) || (nowMs - item.joinedAt > 25000)) {
            activeUsersJoinedMap.delete(k);
          }
        });
        var activeRecentList = [];
        combined.forEach(function (entry) {
          var k = ui.entryKey(entry);
          if (k && activeUsersJoinedMap.has(k)) {
            activeRecentList.push(entry);
          }
        });
        activeUsersRecentJoined = activeRecentList;
        window.__SKSD_NEWLY_JOINED = activeRecentList;

        if (typeof window.__SKSD_RENDER_DASH_PRESENCE === 'function') {
          try {
            window.__SKSD_RENDER_DASH_PRESENCE(summary);
          } catch (e) {}
        }
        try {
          window.dispatchEvent(new CustomEvent('sksd:presence-rendered', { detail: { summary: summary, newlyJoined: activeRecentList } }));
        } catch (e) {}

        try {
          if (newlyJoined.length > 0 && me.role === 'admin') {
            window.showActiveUsersNotif(false, activeRecentList, false);
          } else if (document.getElementById('sksd-active-users-notif')) {
            window.showActiveUsersNotif(false, me.role === 'admin' ? activeRecentList : [], true);
          }
        } catch (e) {}
      });

      <?php
      $initialPresenceSummary = null;
      try {
          if (function_exists('presenceGetSummary')) {
              $snap = presenceGetSummary();
              if (is_array($snap) && (int)($snap['totalOnline'] ?? 0) > 0) {
                  $initialPresenceSummary = $snap;
              }
          }
      } catch (Throwable $e) {
          $initialPresenceSummary = null;
      }
      ?>
      if (!window.__SKSD_PRESENCE) {
        window.__SKSD_PRESENCE = <?php echo $initialPresenceSummary !== null ? json_encode($initialPresenceSummary, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : 'null'; ?>;
      }
      if (window.__SKSD_PRESENCE) {
        try {
          window.dispatchEvent(new CustomEvent('sksd:presence-updated', { detail: window.__SKSD_PRESENCE }));
        } catch (e) {}
      }
    })();

    if (window.lucide && typeof window.lucide.createIcons === 'function') {
      window.lucide.createIcons();
    }
  </script>
</body>
</html>
<?php
}
