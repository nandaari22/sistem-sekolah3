<?php
declare(strict_types=1);

$classes = $state['classes'] ?? [];
$students = $state['students'] ?? [];
$homeroomTeachers = $state['homeroomTeachers'] ?? [];
$absences = $state['absences'] ?? [];
$fullAttendance = $state['fullAttendance'] ?? [];
$truancies = $state['truancies'] ?? [];

$rawSubjects = $state['subjects'] ?? [];
$rawSubjectItems = $state['subjectItems'] ?? [];
$subjectSet = [];
foreach ($rawSubjects as $sub) {
    $name = trim((string)$sub);
    if ($name !== '') $subjectSet[$name] = true;
}
foreach ($rawSubjectItems as $si) {
    if (strcasecmp(trim((string)($si['status'] ?? 'Aktif')), 'Aktif') !== 0) continue;
    $name = trim((string)($si['name'] ?? ''));
    if ($name !== '') $subjectSet[$name] = true;
}
$subjectsList = array_keys($subjectSet);
sort($subjectsList, SORT_NATURAL | SORT_FLAG_CASE);

$mbolosSubjectOptions = [];
$seenMbolosSubj = [];
foreach ($rawSubjectItems as $si) {
    if (strcasecmp(trim((string)($si['status'] ?? 'Aktif')), 'Aktif') !== 0) continue;
    $name = trim((string)($si['name'] ?? ''));
    if ($name === '') continue;
    $lower = mb_strtolower($name);
    if (isset($seenMbolosSubj[$lower])) continue;
    $seenMbolosSubj[$lower] = true;
    $grp = trim((string)($si['group'] ?? ''));
    $mbolosSubjectOptions[] = [
        'name' => $name,
        'label' => $grp !== '' ? ($name . ' (' . $grp . ')') : $name,
    ];
}
if (count($mbolosSubjectOptions) === 0) {
    foreach ($subjectsList as $subName) {
        $mbolosSubjectOptions[] = ['name' => $subName, 'label' => $subName];
    }
}

$getAbsClassSortRank = static function (array $cls): int {
    $romanMap = [
        'I' => 1, 'II' => 2, 'III' => 3, 'IV' => 4, 'V' => 5, 'VI' => 6,
        'VII' => 7, 'VIII' => 8, 'IX' => 9, 'X' => 10, 'XI' => 11, 'XII' => 12,
    ];
    foreach ([(string)($cls['gradeLevel'] ?? ''), (string)($cls['name'] ?? '')] as $src) {
        $upper = strtoupper($src);
        if (preg_match('/\b(XII|XI|X|IX|VIII|VII|VI|V|IV|III|II|I)\b/', $upper, $m)) {
            if (isset($romanMap[$m[1]])) return $romanMap[$m[1]];
        }
        if (preg_match('/\d+/', $upper, $m)) return (int)$m[0];
    }
    return 999;
};
usort($classes, static function (array $a, array $b) use ($getAbsClassSortRank): int {
    $diff = $getAbsClassSortRank($a) <=> $getAbsClassSortRank($b);
    return $diff !== 0 ? $diff : strnatcasecmp((string)($a['name'] ?? ''), (string)($b['name'] ?? ''));
});

$classMap = [];
foreach ($classes as $c) {
    $classMap[$c['id']] = $c;
}
$preferredClassId = trim((string)($user['classId'] ?? ''));
$hasPreferredClass = $preferredClassId !== '' && isset($classMap[$preferredClassId]);
$isLockClass = !empty($isLoginSelectionLocked) && $hasPreferredClass;
$lockedClassId = $isLockClass ? $preferredClassId : '';
$gradeLevels = getGradeLevelOptions($classes);
$defaultGrade = $gradeLevels[0] ?? '';
$preferredGrade = $hasPreferredClass
    ? (trim((string)($classMap[$preferredClassId]['gradeLevel'] ?? '')) ?: 'Lainnya')
    : $defaultGrade;

$canManage = !$isStudentPortal;

$today = todayIso();
$defaultMonth = substr($today, 0, 7);
$rawGradeParam = (string)($_GET['grade'] ?? '');
$rawClassParam = (string)($_GET['classId'] ?? '');
$gradeParamProvided = $rawGradeParam !== '';
$classParamProvided = $rawClassParam !== '';
$filterGrade = $gradeParamProvided ? $rawGradeParam : $defaultGrade;
$filterClassId = $classParamProvided ? $rawClassParam : 'ALL';
$isListFilterMenu = in_array($absSection, ['daftar-tidak-hadir', 'data-masuk-semua', 'mbolos-riwayat'], true);

if ($isLockClass) {
    $filterClassId = $preferredClassId;
    $filterGrade = $preferredGrade;
} elseif (!$gradeParamProvided && !$classParamProvided && $hasPreferredClass) {
    $filterClassId = $preferredClassId;
    $filterGrade = $preferredGrade;
}
if (!$isLockClass) {
    $allowAllGrade = $isListFilterMenu && $filterGrade === 'ALL';
    if (!$allowAllGrade && count($gradeLevels) > 0 && !in_array($filterGrade, $gradeLevels, true)) {
        $filterGrade = $defaultGrade;
    }
}

$filterStatus = (string)($_GET['status'] ?? 'ALL');
$filterDate = (string)($_GET['date'] ?? '');
$statusDate = (string)($_GET['statusDate'] ?? $today);
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $statusDate)) {
    $statusDate = $today;
}
$selectedMonth = (string)($_GET['month'] ?? $defaultMonth);
if (!preg_match('/^\d{4}-\d{2}$/', $selectedMonth)) {
    $selectedMonth = $defaultMonth;
}
$selectedAy = (string)($_GET['ay'] ?? getAcademicYearFromDate($today));
$semesterFilter = (string)($_GET['sem'] ?? 'all');
if (!in_array($semesterFilter, ['all', 'sem1', 'sem2'], true)) {
    $semesterFilter = 'all';
}
$searchQuery = trim((string)($_GET['q'] ?? ''));

$editAbsenceId = trim((string)($_GET['editAbsenceId'] ?? ''));
$editFullId = trim((string)($_GET['editFullId'] ?? ''));
$editMbolosId = trim((string)($_GET['editMbolosId'] ?? ''));

$academicYearSet = [getAcademicYearFromDate($today) => true];
foreach ($absences as $a) {
    if (!empty($a['date'])) $academicYearSet[getAcademicYearFromDate((string)$a['date'])] = true;
}
foreach ($fullAttendance as $f) {
    if (!empty($f['date'])) $academicYearSet[getAcademicYearFromDate((string)$f['date'])] = true;
}
foreach ($truancies as $t) {
    if (!empty($t['date'])) $academicYearSet[getAcademicYearFromDate((string)$t['date'])] = true;
}
foreach ($classes as $c) {
    if (!empty($c['academicYear'])) $academicYearSet[(string)$c['academicYear']] = true;
}
$academicYearOptions = array_keys($academicYearSet);
rsort($academicYearOptions);
if ($selectedAy !== '' && !isset($academicYearSet[$selectedAy])) {
    array_unshift($academicYearOptions, $selectedAy);
}

$classesByGrade = ($filterGrade === '' || $filterGrade === 'ALL')
    ? $classes
    : array_values(array_filter($classes, static fn (array $c): bool => (($c['gradeLevel'] ?: 'Lainnya') === $filterGrade)));
$allowedClassIds = array_map(static fn (array $c): string => (string)$c['id'], $classesByGrade);
if ($filterClassId !== 'ALL' && !in_array($filterClassId, $allowedClassIds, true)) {
    $filterClassId = 'ALL';
}
$matchesTiered = static function (string $cid) use ($filterGrade, $filterClassId, $allowedClassIds): bool {
    if ($filterClassId !== 'ALL') return $cid === $filterClassId;
    if ($filterGrade !== '' && $filterGrade !== 'ALL') return in_array($cid, $allowedClassIds, true);
    return true;
};

$studentMap = [];
foreach ($students as $s) {
    $studentMap[$s['id']] = $s;
}

$indoMonths = ['01' => 'Januari', '02' => 'Februari', '03' => 'Maret', '04' => 'April', '05' => 'Mei', '06' => 'Juni', '07' => 'Juli', '08' => 'Agustus', '09' => 'September', '10' => 'Oktober', '11' => 'November', '12' => 'Desember'];
$formatMonthLabel = static function (string $ym) use ($indoMonths): string {
    $parts = explode('-', $ym);
    $y = $parts[0] ?? date('Y');
    $m = $parts[1] ?? date('m');
    return ($indoMonths[$m] ?? $m) . ' ' . $y;
};
$shiftMonth = static function (string $ym, int $delta): string {
    $ts = strtotime($ym . '-01');
    if ($ts === false) return date('Y-m');
    return date('Y-m', strtotime(($delta >= 0 ? '+' : '') . $delta . ' months', $ts));
};
$indoDaysFull = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
$formatFullIndoDatePhp = static function (string $isoDate) use ($indoDaysFull, $indoMonths): string {
    $dt = DateTimeImmutable::createFromFormat('Y-m-d', $isoDate);
    if (!$dt) return $isoDate;
    return ($indoDaysFull[(int)$dt->format('w')] ?? '') . ', ' . (int)$dt->format('j') . ' ' . ($indoMonths[$dt->format('m')] ?? $dt->format('m')) . ' ' . $dt->format('Y');
};

$rangeSem1 = getSemesterDateRange($selectedAy, 'Semester 1 (Ganjil)');
$rangeSem2 = getSemesterDateRange($selectedAy, 'Semester 2 (Genap)');
$semParts = explode('/', $selectedAy);
$semStartYear = (int)($semParts[0] ?? date('Y'));
$semEndYear = (int)($semParts[1] ?? ($semStartYear + 1));

$sortByDateDesc = static function (array $a, array $b): int {
    $cmp = strcmp((string)($b['date'] ?? ''), (string)($a['date'] ?? ''));
    if ($cmp !== 0) return $cmp;
    return strcmp((string)($b['updatedAt'] ?? $b['createdAt'] ?? ''), (string)($a['updatedAt'] ?? $a['createdAt'] ?? ''));
};
$absencesSorted = $absences;
usort($absencesSorted, $sortByDateDesc);
$fullSorted = $fullAttendance;
usort($fullSorted, $sortByDateDesc);
$truanciesSorted = $truancies;
usort($truanciesSorted, $sortByDateDesc);

$filteredAbsences = array_values(array_filter($absencesSorted, static function (array $a) use ($matchesTiered, $filterDate, $filterStatus, $searchQuery, $studentMap, $classMap): bool {
    if (!$matchesTiered((string)$a['classId'])) return false;
    if ($filterDate !== '' && (string)$a['date'] !== $filterDate) return false;
    if ($filterStatus !== 'ALL' && (string)$a['status'] !== $filterStatus) return false;
    if ($searchQuery !== '') {
        $q = mb_strtolower($searchQuery);
        $stu = $studentMap[$a['studentId']] ?? [];
        $cls = $classMap[$a['classId']] ?? [];
        $hay = mb_strtolower(($stu['name'] ?? '') . ' ' . ($stu['nis'] ?? '') . ' ' . ($cls['name'] ?? '') . ' ' . ($a['status'] ?? '') . ' ' . ($a['note'] ?? ''));
        if (!str_contains($hay, $q)) return false;
    }
    return true;
}));

$filteredFull = array_values(array_filter($fullSorted, static function (array $f) use ($matchesTiered, $filterDate, $absSection, $searchQuery, $classMap): bool {
    if (!$matchesTiered((string)$f['classId'])) return false;
    if ($filterDate !== '' && (string)$f['date'] !== $filterDate) return false;
    if (($absSection === 'masuk-semua' || $absSection === 'data-masuk-semua') && $searchQuery !== '') {
        $q = mb_strtolower($searchQuery);
        $cls = $classMap[$f['classId']] ?? [];
        $hay = mb_strtolower(($cls['name'] ?? '') . ' ' . ($cls['gradeLevel'] ?? '') . ' ' . ($f['recordedBy'] ?? '') . ' ' . ($f['note'] ?? ''));
        if (!str_contains($hay, $q)) return false;
    }
    return true;
}));

if ($absSection === 'status-hari-ini') {
    $summaryAbsences = array_values(array_filter($absences, static fn (array $a): bool =>
        $matchesTiered((string)$a['classId']) && (string)($a['date'] ?? '') === $statusDate
    ));
    $summaryFull = array_values(array_filter($fullAttendance, static fn (array $f): bool =>
        $matchesTiered((string)$f['classId']) && (string)($f['date'] ?? '') === $statusDate
    ));
} elseif ($absSection === 'rekap-bulanan' || $absSection === 'kalender') {
    $summaryAbsences = array_values(array_filter($absences, static fn (array $a): bool =>
        $matchesTiered((string)$a['classId']) && str_starts_with((string)$a['date'], $selectedMonth)
    ));
    $summaryFull = array_values(array_filter($fullAttendance, static fn (array $f): bool =>
        $matchesTiered((string)$f['classId']) && str_starts_with((string)$f['date'], $selectedMonth)
    ));
} elseif ($absSection === 'rekap-tahunan') {
    $summaryAbsences = array_values(array_filter($absences, static function (array $a) use ($matchesTiered, $semesterFilter, $rangeSem1, $rangeSem2): bool {
        if (!$matchesTiered((string)$a['classId'])) return false;
        $d = (string)$a['date'];
        $in1 = $d >= $rangeSem1['start'] && $d <= $rangeSem1['end'];
        $in2 = $d >= $rangeSem2['start'] && $d <= $rangeSem2['end'];
        return $semesterFilter === 'sem1' ? $in1 : ($semesterFilter === 'sem2' ? $in2 : ($in1 || $in2));
    }));
    $summaryFull = array_values(array_filter($fullAttendance, static function (array $f) use ($matchesTiered, $semesterFilter, $rangeSem1, $rangeSem2): bool {
        if (!$matchesTiered((string)$f['classId'])) return false;
        $d = (string)$f['date'];
        $in1 = $d >= $rangeSem1['start'] && $d <= $rangeSem1['end'];
        $in2 = $d >= $rangeSem2['start'] && $d <= $rangeSem2['end'];
        return $semesterFilter === 'sem1' ? $in1 : ($semesterFilter === 'sem2' ? $in2 : ($in1 || $in2));
    }));
} else {
    $summaryAbsences = $filteredAbsences;
    $summaryFull = $filteredFull;
}

$totalSakit = count(array_filter($summaryAbsences, static fn (array $a): bool => ($a['status'] ?? '') === 'Sakit'));
$totalIzin = count(array_filter($summaryAbsences, static fn (array $a): bool => ($a['status'] ?? '') === 'Izin'));
$totalAlpha = count(array_filter($summaryAbsences, static fn (array $a): bool => ($a['status'] ?? '') === 'Alpha'));

$sectionMetaMap = [
    'ketidakhadiran' => [
        'Absensi — Sakit / Izin / Alpha',
        'Pencatatan khusus siswa yang tidak hadir (Sakit, Izin, atau Alpha) per kelas.',
    ],
    'daftar-tidak-hadir' => [
        'Absensi — Daftar Siswa Tidak Hadir',
        'Daftar riwayat lengkap siswa tidak hadir (Sakit, Izin, Alpha) dengan filter tingkat, kelas, status, tanggal, dan pencarian.',
    ],
    'masuk-semua' => [
        'Absensi — Kelas Masuk Semua',
        'Cek cepat dan catat kelas dengan kehadiran penuh 100% (nihil ketidakhadiran) setiap hari.',
    ],
    'data-masuk-semua' => [
        'Absensi — Data Kelas Masuk Semua',
        'Arsip data kelas masuk semua (nihil ketidakhadiran) lengkap dengan filter tingkat, kelas, tanggal, dan pencarian.',
    ],
    'status-hari-ini' => [
        'Absensi — Status Kelas Hari Ini',
        'Pantau ringkasan kehadiran harian seluruh kelas secara langsung berdasarkan tingkat dan kelas.',
    ],
    'kalender' => [
        'Absensi — Tampilan Kalender',
        'Visualisasi kalender bulanan untuk memantau distribusi Sakit, Izin, Alpha, dan Kelas Masuk Semua per tanggal.',
    ],
    'rekap' => [
        'Absensi — Rekap Per Siswa',
        'Akumulasi total ketidakhadiran Sakit, Izin, dan Alpha per siswa sepanjang tahun berjalan.',
    ],
    'rekap-bulanan' => [
        'Absensi — Rekap Bulanan',
        'Ringkasan ketidakhadiran siswa dan hari kelas masuk penuh pada bulan terpilih beserta ekspor CSV.',
    ],
    'rekap-tahunan' => [
        'Absensi — Rekap Tahunan',
        'Akumulasi ketidakhadiran Semester 1 (Juli–Desember) dan Semester 2 (Januari–Juni) dalam satu tahun ajaran.',
    ],
    'mbolos-input' => [
        'Absensi — Input Siswa Mbolos',
        'Pencatatan khusus siswa yang meninggalkan jam pelajaran / tidak berada di kelas saat KBM berlangsung.',
    ],
    'mbolos-riwayat' => [
        'Absensi — Riwayat Catatan Siswa Mbolos',
        'Daftar riwayat lengkap catatan siswa mbolos per jam pelajaran lengkap dengan filter tingkat, kelas, tanggal, dan pencarian.',
    ],
    'mbolos-harian' => [
        'Absensi — Rekap Mbolos Harian',
        'Pantau daftar kejadian siswa mbolos dan ringkasan per kelas berdasarkan tanggal pantauan.',
    ],
    'mbolos-bulanan' => [
        'Absensi — Rekap Mbolos Bulanan',
        'Akumulasi kejadian siswa mbolos per siswa dalam satu bulan beserta rincian tanggal dan jam pelajaran.',
    ],
    'mbolos-tahunan' => [
        'Absensi — Rekap Mbolos Tahunan',
        'Akumulasi siswa mbolos Semester 1 (Juli–Desember) dan Semester 2 (Januari–Juni) dalam satu tahun ajaran.',
    ],
];
$subMeta = $sectionMetaMap[$absSection] ?? ['Absensi', ''];
$mbolosHourPresets = ['Jam ke 1-2', 'Jam ke 3-4', 'Jam ke 5-6', 'Jam ke 7-8', 'Setelah Istirahat', 'Seharian'];
$hideTopFilterBar = in_array($absSection, ['ketidakhadiran', 'daftar-tidak-hadir', 'masuk-semua', 'data-masuk-semua', 'mbolos-input', 'mbolos-riwayat'], true);
$hideTopHeaderCard = in_array($absSection, ['ketidakhadiran', 'daftar-tidak-hadir', 'masuk-semua', 'data-masuk-semua', 'mbolos-input'], true);
$showSummaryStrip = in_array($absSection, ['status-hari-ini', 'kalender', 'rekap', 'rekap-bulanan', 'rekap-tahunan'], true);
$defaultEntryDate = preg_match('/^\d{4}-\d{2}-\d{2}$/', $filterDate) ? $filterDate : $today;

$absActiveStudentsCount = count(array_filter($students, static fn (array $s): bool => ($s['status'] ?? '') === 'Aktif'));
$initDateSakit = 0;
$initDateIzin = 0;
$initDateAlpha = 0;
$initDateAbsClassIds = [];
foreach ($absences as $ab) {
    if ((string)($ab['date'] ?? '') !== $defaultEntryDate) continue;
    $initDateAbsClassIds[(string)($ab['classId'] ?? '')] = true;
    $st = (string)($ab['status'] ?? '');
    if ($st === 'Sakit') $initDateSakit++;
    elseif ($st === 'Izin') $initDateIzin++;
    elseif ($st === 'Alpha') $initDateAlpha++;
}
$initDateAbsentTotal = $initDateSakit + $initDateIzin + $initDateAlpha;
$initDateFullClassIds = [];
foreach ($fullAttendance as $fl) {
    if ((string)($fl['date'] ?? '') === $defaultEntryDate) {
        $initDateFullClassIds[(string)($fl['classId'] ?? '')] = true;
    }
}
$initDateFullCount = count($initDateFullClassIds);
$initTotalClassesCount = count($classes);
$initDateFullClassCount = 0;
$initDateAbsClassCount = 0;
$initDatePendingClassCount = 0;
foreach ($classes as $cl) {
    $cid = (string)($cl['id'] ?? '');
    if (isset($initDateFullClassIds[$cid])) $initDateFullClassCount++;
    elseif (isset($initDateAbsClassIds[$cid])) $initDateAbsClassCount++;
    else $initDatePendingClassCount++;
}
$initTotalFullArchiveCount = count($fullAttendance);

$initMbolosEvents = 0;
$initMbolosStudentsSet = [];
$initMbolosClassesSet = [];
$initMbolosSubjCounts = [];
foreach ($truancies as $tr) {
    if ((string)($tr['date'] ?? '') !== $defaultEntryDate) continue;
    $initMbolosEvents++;
    if (!empty($tr['studentId'])) $initMbolosStudentsSet[(string)$tr['studentId']] = true;
    if (!empty($tr['classId'])) $initMbolosClassesSet[(string)$tr['classId']] = true;
    $sName = trim((string)($tr['subject'] ?? '')) ?: 'Tidak disebut';
    $initMbolosSubjCounts[$sName] = ($initMbolosSubjCounts[$sName] ?? 0) + 1;
}
arsort($initMbolosSubjCounts);
$initMbolosTopSubject = count($initMbolosSubjCounts) > 0 ? (string)array_key_first($initMbolosSubjCounts) : '—';
$initMbolosTopSubjectCount = count($initMbolosSubjCounts) > 0 ? (int)$initMbolosSubjCounts[$initMbolosTopSubject] : 0;
$initMbolosUniqueStudents = count($initMbolosStudentsSet);
$initMbolosUniqueClasses = count($initMbolosClassesSet);
?>

<style>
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
    .cbt-fade-up, .cbt-animated-gradient, .cbt-float-orb, .cbt-float-orb-reverse, .cbt-bar-grow, .cbt-shimmer-sweep {
      animation: none !important;
    }
  }
</style>

<?php
$absHeroThemeMap = [
    'ketidakhadiran' => ['grad' => 'from-amber-500 via-orange-500 to-rose-600', 'orb' => 'bg-yellow-300/25', 'kicker' => 'Absensi Siswa', 'kColor' => 'text-amber-100', 'fBg' => 'from-amber-50/90 via-white to-orange-50/60', 'fBorder' => 'border-amber-200/80', 'icon' => 'user-x'],
    'daftar-tidak-hadir' => ['grad' => 'from-orange-500 via-rose-500 to-pink-600', 'orb' => 'bg-amber-300/25', 'kicker' => 'Riwayat Ketidakhadiran', 'kColor' => 'text-orange-100', 'fBg' => 'from-orange-50/90 via-white to-rose-50/60', 'fBorder' => 'border-orange-200/80', 'icon' => 'file-check-2'],
    'masuk-semua' => ['grad' => 'from-emerald-600 via-teal-500 to-cyan-600', 'orb' => 'bg-lime-300/25', 'kicker' => 'Kehadiran Penuh 100%', 'kColor' => 'text-emerald-100', 'fBg' => 'from-emerald-50/90 via-white to-teal-50/60', 'fBorder' => 'border-emerald-200/80', 'icon' => 'check-circle-2'],
    'data-masuk-semua' => ['grad' => 'from-teal-600 via-cyan-600 to-sky-600', 'orb' => 'bg-emerald-300/25', 'kicker' => 'Arsip Kelas 100% Hadir', 'kColor' => 'text-teal-100', 'fBg' => 'from-teal-50/90 via-white to-sky-50/60', 'fBorder' => 'border-teal-200/80', 'icon' => 'table-2'],
    'status-hari-ini' => ['grad' => 'from-indigo-600 via-blue-600 to-emerald-500', 'orb' => 'bg-sky-300/25', 'kicker' => 'Pantauan Langsung Harian', 'kColor' => 'text-indigo-100', 'fBg' => 'from-indigo-50/90 via-white to-sky-50/70', 'fBorder' => 'border-indigo-200/80', 'icon' => 'clipboard-check'],
    'kalender' => ['grad' => 'from-orange-500 via-amber-500 to-pink-500', 'orb' => 'bg-yellow-200/30', 'kicker' => 'Visualisasi Bulanan', 'kColor' => 'text-amber-100', 'fBg' => 'from-amber-50/90 via-white to-pink-50/60', 'fBorder' => 'border-amber-200/80', 'icon' => 'calendar-days'],
    'rekap' => ['grad' => 'from-sky-600 via-blue-600 to-indigo-600', 'orb' => 'bg-cyan-300/25', 'kicker' => 'Akumulasi Ketidakhadiran', 'kColor' => 'text-sky-100', 'fBg' => 'from-sky-50/90 via-white to-indigo-50/70', 'fBorder' => 'border-sky-200/80', 'icon' => 'clipboard-list'],
    'rekap-bulanan' => ['grad' => 'from-cyan-600 via-sky-600 to-blue-700', 'orb' => 'bg-teal-300/25', 'kicker' => 'Laporan Bulanan', 'kColor' => 'text-cyan-100', 'fBg' => 'from-cyan-50/90 via-white to-blue-50/70', 'fBorder' => 'border-cyan-200/80', 'icon' => 'calendar-range'],
    'rekap-tahunan' => ['grad' => 'from-violet-600 via-indigo-600 to-fuchsia-600', 'orb' => 'bg-pink-300/25', 'kicker' => 'Akumulasi Semester 1 & 2', 'kColor' => 'text-violet-100', 'fBg' => 'from-violet-50/90 via-white to-fuchsia-50/60', 'fBorder' => 'border-violet-200/80', 'icon' => 'bar-chart-3'],
    'mbolos-input' => ['grad' => 'from-rose-600 via-red-500 to-amber-600', 'orb' => 'bg-orange-300/25', 'kicker' => 'Absensi Siswa Mbolos', 'kColor' => 'text-rose-100', 'fBg' => 'from-rose-50/90 via-white to-amber-50/60', 'fBorder' => 'border-rose-200/80', 'icon' => 'alert-triangle'],
    'mbolos-riwayat' => ['grad' => 'from-rose-600 via-pink-600 to-orange-500', 'orb' => 'bg-amber-300/25', 'kicker' => 'Riwayat Siswa Mbolos', 'kColor' => 'text-rose-100', 'fBg' => 'from-rose-50/90 via-white to-orange-50/60', 'fBorder' => 'border-rose-200/80', 'icon' => 'file-text'],
    'mbolos-harian' => ['grad' => 'from-red-600 via-orange-500 to-amber-500', 'orb' => 'bg-yellow-300/25', 'kicker' => 'Pantauan Mbolos Harian', 'kColor' => 'text-orange-100', 'fBg' => 'from-red-50/90 via-white to-amber-50/60', 'fBorder' => 'border-red-200/80', 'icon' => 'clock'],
    'mbolos-bulanan' => ['grad' => 'from-orange-600 via-rose-500 to-fuchsia-600', 'orb' => 'bg-amber-300/25', 'kicker' => 'Laporan Mbolos Bulanan', 'kColor' => 'text-orange-100', 'fBg' => 'from-orange-50/90 via-white to-fuchsia-50/60', 'fBorder' => 'border-orange-200/80', 'icon' => 'calendar-range'],
    'mbolos-tahunan' => ['grad' => 'from-fuchsia-600 via-purple-600 to-rose-600', 'orb' => 'bg-pink-300/25', 'kicker' => 'Rekap Mbolos Tahunan', 'kColor' => 'text-fuchsia-100', 'fBg' => 'from-fuchsia-50/90 via-white to-rose-50/60', 'fBorder' => 'border-fuchsia-200/80', 'icon' => 'bar-chart-3'],
];
$absHero = $absHeroThemeMap[$absSection] ?? $absHeroThemeMap['ketidakhadiran'];
$hideTopHeaderCard = in_array($absSection, ['ketidakhadiran', 'masuk-semua', 'mbolos-input'], true);
?>

<div class="space-y-2.5">
  <?php if (!$hideTopHeaderCard): ?>
  <!-- Colorful Compact Animated Hero Banner & Filter Bar -->
  <div class="space-y-2 print:hidden">
    <div class="relative overflow-hidden rounded-xl bg-gradient-to-br <?= $absHero['grad'] ?> cbt-animated-gradient text-white px-4 py-2.5 md:px-4 md:py-3 shadow-sm cbt-fade-up">
      <div aria-hidden="true" class="pointer-events-none absolute -top-12 -right-8 w-44 h-44 rounded-full bg-white/15 blur-2xl cbt-float-orb"></div>
      <div aria-hidden="true" class="pointer-events-none absolute -bottom-12 left-1/3 w-40 h-40 rounded-full <?= $absHero['orb'] ?> blur-2xl cbt-float-orb-reverse"></div>
      <div aria-hidden="true" class="pointer-events-none absolute inset-y-0 left-0 w-1/3 bg-gradient-to-r from-transparent via-white/12 to-transparent -skew-x-12 cbt-shimmer-sweep"></div>
      <div class="relative space-y-0.5">
        <div class="flex flex-wrap items-center gap-1.5 text-[10.5px] font-semibold <?= $absHero['kColor'] ?>">
          <i data-lucide="<?= e($absHero['icon']) ?>" class="w-3.5 h-3.5 shrink-0"></i>
          <span><?= e($absHero['kicker']) ?></span>
        </div>
        <h2 class="text-base md:text-lg font-bold tracking-tight text-white leading-tight"><?= e($subMeta[0]) ?></h2>
        <p class="text-[11px] text-white/90 leading-snug"><?= e($subMeta[1]) ?></p>
      </div>
    </div>

    <?php if (!$hideTopFilterBar): ?>
      <form id="abs-top-filter-form" method="get" action="index.php" class="bg-gradient-to-r <?= $absHero['fBg'] ?> border <?= $absHero['fBorder'] ?> rounded-xl px-3 py-2 shadow-2xs flex flex-wrap items-end justify-between gap-2">
        <input type="hidden" name="menu" value="absensi-<?= e($absSection) ?>">
        <?php if ($isLockClass): ?>
          <input type="hidden" name="grade" value="<?= e($filterGrade) ?>">
          <input type="hidden" name="classId" value="<?= e($filterClassId) ?>">
        <?php endif; ?>
        <div class="flex flex-wrap items-end gap-2">
          <div class="flex flex-col gap-0.5">
            <div class="flex items-center justify-between gap-1.5">
              <label for="top-grade-level" class="text-[10.5px] font-semibold text-slate-600">1. Pilih Kelas Tingkat</label>
              <?php if ($isLockClass): ?>
                <span class="inline-flex items-center gap-1 px-1.5 py-0.5 text-[10px] font-semibold bg-amber-50 text-amber-800 border border-amber-200 rounded-md">
                  <i data-lucide="lock" class="w-2.5 h-2.5"></i> Terkunci
                </span>
              <?php endif; ?>
            </div>
            <select id="top-grade-level" name="grade" onchange="onTopGradeChange()" <?= $isLockClass ? 'disabled' : '' ?> class="px-2.5 py-1 text-xs font-medium border border-slate-300 rounded-lg bg-white text-slate-700 disabled:bg-slate-100 disabled:text-slate-600 disabled:cursor-not-allowed focus:outline-none focus:ring-2 focus:ring-amber-500 min-w-[145px]">
              <?php foreach ($gradeLevels as $gl): ?>
                <option value="<?= e($gl) ?>" <?= $filterGrade === $gl ? 'selected' : '' ?>><?= e($gl) ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="flex flex-col gap-0.5">
            <div class="flex items-center justify-between gap-1.5">
              <label for="top-class-id" class="text-[10.5px] font-semibold text-slate-600">2. Pilih Kelas</label>
              <?php if ($isLockClass): ?>
                <span class="inline-flex items-center gap-1 px-1.5 py-0.5 text-[10px] font-semibold bg-amber-50 text-amber-800 border border-amber-200 rounded-md">
                  <i data-lucide="lock" class="w-2.5 h-2.5"></i> Terkunci
                </span>
              <?php endif; ?>
            </div>
            <select id="top-class-id" name="classId" onchange="this.form.submit()" <?= $isLockClass ? 'disabled' : '' ?> class="px-2.5 py-1 text-xs font-medium border border-slate-300 rounded-lg bg-white text-slate-700 disabled:bg-slate-100 disabled:text-slate-600 disabled:cursor-not-allowed focus:outline-none focus:ring-2 focus:ring-amber-500 min-w-[155px]">
              <?php if (!$isLockClass): ?>
                <option value="ALL" <?= $filterClassId === 'ALL' ? 'selected' : '' ?>>
                  <?= ($filterGrade === '' || $filterGrade === 'ALL') ? 'Semua Kelas' : ('Semua Kelas (' . e($filterGrade) . ')') ?>
                </option>
              <?php endif; ?>
              <?php foreach ($classesByGrade as $c): ?>
                <option value="<?= e($c['id']) ?>" <?= $filterClassId === $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <?php if ($absSection === 'status-hari-ini' || $absSection === 'mbolos-harian'): ?>
            <div class="flex flex-col gap-0.5">
              <label for="top-status-date" class="text-[10.5px] font-semibold text-slate-600">Tanggal Pantau</label>
              <div class="flex items-center gap-1.5">
                <input id="top-status-date" type="date" name="statusDate" value="<?= e($statusDate) ?>" onchange="this.form.submit()" class="px-2.5 py-1 text-xs font-mono border border-slate-300 rounded-lg bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500">
                <?php if ($statusDate !== $today): ?>
                  <a href="index.php?menu=absensi-<?= e($absSection) ?>&grade=<?= urlencode($filterGrade) ?>&classId=<?= urlencode($filterClassId) ?>&statusDate=<?= urlencode($today) ?>" class="px-2 py-1 text-xs font-semibold text-indigo-700 bg-indigo-50 hover:bg-indigo-100 border border-indigo-200 rounded-lg">Hari Ini</a>
                <?php endif; ?>
              </div>
            </div>
          <?php elseif ($absSection === 'kalender' || $absSection === 'rekap-bulanan' || $absSection === 'mbolos-bulanan'): ?>
            <div class="flex flex-col gap-0.5">
              <label for="top-month" class="text-[10.5px] font-semibold text-slate-600">Pilih Bulan</label>
              <input id="top-month" type="month" name="month" value="<?= e($selectedMonth) ?>" onchange="this.form.submit()" class="px-2.5 py-1 text-xs font-mono border border-slate-300 rounded-lg bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500">
            </div>
          <?php elseif ($absSection === 'rekap-tahunan' || $absSection === 'mbolos-tahunan'): ?>
            <div class="flex flex-col gap-0.5">
              <label for="top-ay" class="text-[10.5px] font-semibold text-slate-600">Tahun Ajaran</label>
              <select id="top-ay" name="ay" onchange="this.form.submit()" class="px-2.5 py-1 text-xs font-semibold border border-slate-300 rounded-lg bg-white focus:outline-none focus:ring-2 focus:ring-violet-500">
                <?php foreach ($academicYearOptions as $ay): ?>
                  <option value="<?= e($ay) ?>" <?= $selectedAy === $ay ? 'selected' : '' ?>>TA <?= e($ay) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="flex flex-col gap-0.5">
              <label for="top-sem" class="text-[10.5px] font-semibold text-slate-600">Semester</label>
              <select id="top-sem" name="sem" onchange="this.form.submit()" class="px-2.5 py-1 text-xs font-medium border border-slate-300 rounded-lg bg-white focus:outline-none focus:ring-2 focus:ring-violet-500">
                <option value="all" <?= $semesterFilter === 'all' ? 'selected' : '' ?>>Semua Semester (1 &amp; 2)</option>
                <option value="sem1" <?= $semesterFilter === 'sem1' ? 'selected' : '' ?>>Semester 1 (Jul–Des)</option>
                <option value="sem2" <?= $semesterFilter === 'sem2' ? 'selected' : '' ?>>Semester 2 (Jan–Jun)</option>
              </select>
            </div>
          <?php endif; ?>
        </div>

        <?php if (in_array($absSection, ['rekap', 'rekap-bulanan', 'rekap-tahunan', 'mbolos-harian', 'mbolos-bulanan', 'mbolos-tahunan'], true)): ?>
          <div class="flex items-center gap-1.5 min-w-[220px] sm:min-w-[250px]">
            <div class="relative flex-1">
              <i data-lucide="search" class="w-3.5 h-3.5 absolute left-2.5 top-1/2 -translate-y-1/2 text-slate-400 pointer-events-none"></i>
              <input id="top-search-input" type="text" value="<?= e($searchQuery) ?>" oninput="filterRecapRowsLive()" placeholder="<?= str_starts_with($absSection, 'mbolos-') ? 'Cari nama / NIS / mapel...' : 'Cari nama / NIS / kelas...' ?>" class="w-full pl-8 pr-3 py-1 text-xs border border-slate-300 rounded-lg bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500">
            </div>
            <button id="top-search-clear-btn" type="button" onclick="resetTopRecapSearch()" title="Bersihkan pencarian" class="hidden p-1 text-xs text-slate-500 hover:text-slate-800 bg-white border border-slate-300 rounded-lg cursor-pointer">
              <i data-lucide="x" class="w-3.5 h-3.5"></i>
            </button>
          </div>
        <?php endif; ?>
      </form>
    <?php endif; ?>
  </div>
  <?php endif; ?>

  <?php if ($showSummaryStrip): ?>
    <!-- 4-Column Compact Colorful Summary Strip -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-2 print:hidden">
      <div class="bg-gradient-to-br from-sky-50 via-white to-cyan-50/80 border border-sky-200/90 rounded-xl overflow-hidden shadow-2xs cbt-fade-up">
        <div class="h-1 bg-gradient-to-r from-sky-500 to-blue-600"></div>
        <div class="px-3 py-2 flex items-center justify-between gap-2">
          <div>
            <div class="text-[10.5px] font-bold text-sky-700">Total Sakit</div>
            <div class="text-xl font-extrabold text-slate-900 font-mono tabular-nums leading-tight"><?= $totalSakit ?></div>
          </div>
          <span class="w-8 h-8 rounded-lg bg-gradient-to-br from-sky-500 to-blue-600 text-white flex items-center justify-center shrink-0 shadow-xs">
            <i data-lucide="heart-pulse" class="w-4 h-4"></i>
          </span>
        </div>
      </div>
      <div class="bg-gradient-to-br from-amber-50 via-white to-orange-50/80 border border-amber-200/90 rounded-xl overflow-hidden shadow-2xs cbt-fade-up cbt-stagger-1">
        <div class="h-1 bg-gradient-to-r from-amber-500 to-orange-500"></div>
        <div class="px-3 py-2 flex items-center justify-between gap-2">
          <div>
            <div class="text-[10.5px] font-bold text-amber-700">Total Izin</div>
            <div class="text-xl font-extrabold text-slate-900 font-mono tabular-nums leading-tight"><?= $totalIzin ?></div>
          </div>
          <span class="w-8 h-8 rounded-lg bg-gradient-to-br from-amber-500 to-orange-500 text-white flex items-center justify-center shrink-0 shadow-xs">
            <i data-lucide="file-text" class="w-4 h-4"></i>
          </span>
        </div>
      </div>
      <div class="bg-gradient-to-br from-rose-50 via-white to-pink-50/80 border border-rose-200/90 rounded-xl overflow-hidden shadow-2xs cbt-fade-up cbt-stagger-2">
        <div class="h-1 bg-gradient-to-r from-rose-500 to-pink-600"></div>
        <div class="px-3 py-2 flex items-center justify-between gap-2">
          <div>
            <div class="text-[10.5px] font-bold text-rose-700">Total Alpha</div>
            <div class="text-xl font-extrabold text-slate-900 font-mono tabular-nums leading-tight"><?= $totalAlpha ?></div>
          </div>
          <span class="w-8 h-8 rounded-lg bg-gradient-to-br from-rose-500 to-pink-600 text-white flex items-center justify-center shrink-0 shadow-xs">
            <i data-lucide="user-x" class="w-4 h-4"></i>
          </span>
        </div>
      </div>
      <div class="bg-gradient-to-br from-emerald-50 via-white to-teal-50/80 border border-emerald-200/90 rounded-xl overflow-hidden shadow-2xs cbt-fade-up cbt-stagger-3">
        <div class="h-1 bg-gradient-to-r from-emerald-500 to-teal-600"></div>
        <div class="px-3 py-2 flex items-center justify-between gap-2">
          <div>
            <div class="text-[10.5px] font-bold text-emerald-700">Kelas Masuk Semua</div>
            <div class="text-xl font-extrabold text-slate-900 font-mono tabular-nums leading-tight"><?= count($summaryFull) ?></div>
          </div>
          <span class="w-8 h-8 rounded-lg bg-gradient-to-br from-emerald-500 to-teal-600 text-white flex items-center justify-center shrink-0 shadow-xs">
            <i data-lucide="check-circle-2" class="w-4 h-4"></i>
          </span>
        </div>
      </div>
    </div>
  <?php endif; ?>

  <?php
  if (in_array($absSection, ['ketidakhadiran', 'daftar-tidak-hadir', 'masuk-semua', 'data-masuk-semua', 'status-hari-ini'], true)) {
      require __DIR__ . '/absensi/tab_forms_and_lists.php';
  } elseif ($absSection === 'kalender') {
      require __DIR__ . '/absensi/tab_kalender.php';
  } elseif (in_array($absSection, ['rekap', 'rekap-bulanan', 'rekap-tahunan'], true)) {
      require __DIR__ . '/absensi/tab_rekap.php';
  } else {
      require __DIR__ . '/absensi/tab_mbolos.php';
  }
  ?>
</div>

<?php
require __DIR__ . '/absensi/scripts_core.php';
require __DIR__ . '/absensi/scripts_calendar.php';
?>
