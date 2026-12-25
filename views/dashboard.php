<?php
declare(strict_types=1);

$today = todayIso();
$dayNamesId = [
    0 => 'Minggu',
    1 => 'Senin',
    2 => 'Selasa',
    3 => 'Rabu',
    4 => 'Kamis',
    5 => 'Jumat',
    6 => 'Sabtu',
];
$tsToday = strtotime($today);
$weekdayPrefix = $tsToday !== false ? ($dayNamesId[(int)date('w', $tsToday)] ?? '') : '';
$formattedToday = ($weekdayPrefix !== '' ? $weekdayPrefix . ', ' : '') . formatIndoDate($today);

$activeStudents = array_values(array_filter(
    $state['students'] ?? [],
    static fn (array $s): bool => strcasecmp(trim((string)($s['status'] ?? '')), 'Aktif') === 0
));
$todayAbsences = array_values(array_filter(
    $state['absences'] ?? [],
    static fn (array $a): bool => ($a['date'] ?? '') === $today
));
$todayFull = array_values(array_filter(
    $state['fullAttendance'] ?? [],
    static fn (array $f): bool => ($f['date'] ?? '') === $today
));
$pendingCurhat = array_values(array_filter(
    $state['curhat'] ?? [],
    static fn (array $c): bool => ($c['status'] ?? '') === 'Menunggu'
));

$sakitCount = count(array_filter($todayAbsences, static fn (array $a): bool => ($a['status'] ?? '') === 'Sakit'));
$izinCount = count(array_filter($todayAbsences, static fn (array $a): bool => ($a['status'] ?? '') === 'Izin'));
$alphaCount = count(array_filter($todayAbsences, static fn (array $a): bool => ($a['status'] ?? '') === 'Alpha'));

$uniqueAbsentMap = [];
foreach ($todayAbsences as $a) {
    $sid = trim((string)($a['studentId'] ?? ''));
    $key = $sid !== '' ? $sid : ((string)($a['classId'] ?? '') . '-' . (string)($a['id'] ?? ''));
    $uniqueAbsentMap[$key] = true;
}
$activeStudentsCount = count($activeStudents);
$presentTodayCount = max(0, $activeStudentsCount - count($uniqueAbsentMap));
$attendanceRate = $activeStudentsCount > 0
    ? max(0.0, min(100.0, round(($presentTodayCount / $activeStudentsCount) * 100, 1)))
    : 100.0;
$hasRateFraction = $activeStudentsCount > 0 && abs($attendanceRate - round($attendanceRate)) > 0.001;
$attendanceRateLabel = $hasRateFraction
    ? number_format($attendanceRate, 1, '.', '') . '%'
    : ((int)round($attendanceRate) . '%');

$ringRadius = 40;
$ringCircumference = 2 * M_PI * $ringRadius;
$ringDashOffset = $ringCircumference - ($attendanceRate / 100.0) * $ringCircumference;

$allowDashNav = static function (string $menu) use ($user): bool {
    return function_exists('isMenuAllowed') ? isMenuAllowed($user ?? null, $menu) : true;
};

$classMap = [];
foreach (($state['classes'] ?? []) as $c) {
    $classMap[(string)($c['id'] ?? '')] = $c;
}

$teacherByClassMap = [];
foreach (($state['homeroomTeachers'] ?? []) as $ht) {
    if (!empty($ht['classId'])) {
        $teacherByClassMap[(string)$ht['classId']] = (string)($ht['name'] ?? '');
    }
}

$classStats = [];
foreach (($state['classes'] ?? []) as $cls) {
    $cid = (string)($cls['id'] ?? '');
    $clsStudents = array_filter($activeStudents, static fn (array $s): bool => (string)($s['classId'] ?? '') === $cid);
    $absToday = array_filter($todayAbsences, static fn (array $a): bool => (string)($a['classId'] ?? '') === $cid);
    $sCnt = count(array_filter($absToday, static fn (array $a): bool => ($a['status'] ?? '') === 'Sakit'));
    $iCnt = count(array_filter($absToday, static fn (array $a): bool => ($a['status'] ?? '') === 'Izin'));
    $aCnt = count(array_filter($absToday, static fn (array $a): bool => ($a['status'] ?? '') === 'Alpha'));
    $isFullToday = count(array_filter($todayFull, static fn (array $f): bool => (string)($f['classId'] ?? '') === $cid)) > 0;
    $studentCnt = count($clsStudents);
    $absCnt = count($absToday);
    $absentPct = $studentCnt > 0 ? round(($absCnt / $studentCnt) * 100, 1) : 0;
    $waliName = ($teacherByClassMap[$cid] ?? '') !== '' ? $teacherByClassMap[$cid] : (trim((string)($cls['homeroomTeacher'] ?? '')) ?: '—');

    $classStats[] = [
        'cls' => $cls,
        'waliName' => $waliName,
        'studentCount' => $studentCnt,
        'absTodayCount' => $absCnt,
        'sCount' => $sCnt,
        'iCount' => $iCnt,
        'aCount' => $aCnt,
        'isFullToday' => $isFullToday,
        'absentPct' => $absentPct,
    ];
}

$classesWithAbsences = array_values(array_filter($classStats, static fn (array $item): bool => $item['absTodayCount'] > 0));
usort($classesWithAbsences, static function (array $a, array $b): int {
    if ($b['absTodayCount'] !== $a['absTodayCount']) {
        return $b['absTodayCount'] <=> $a['absTodayCount'];
    }
    if ($b['aCount'] !== $a['aCount']) {
        return $b['aCount'] <=> $a['aCount'];
    }
    return strnatcasecmp((string)($a['cls']['name'] ?? ''), (string)($b['cls']['name'] ?? ''));
});

$top6AbsenceClasses = array_slice($classesWithAbsences, 0, 6);
$maxTopAbsence = count($top6AbsenceClasses) > 0 ? max(1, (int)$top6AbsenceClasses[0]['absTodayCount']) : 1;
$recordedClassesCount = count(array_filter($classStats, static fn (array $item): bool => $item['absTodayCount'] > 0 || $item['isFullToday']));
$unrecordedClassesCount = max(0, count($state['classes'] ?? []) - $recordedClassesCount);
$totalClassesCount = count($state['classes'] ?? []);
$totalTodayAbs = count($todayAbsences);

$parseGradeOrder = static function (string $label): int {
    $upper = strtoupper($label);
    if (preg_match('/\b(XII|XI|X|IX|VIII|VII)\b/', $upper, $m)) {
        $map = ['VII' => 7, 'VIII' => 8, 'IX' => 9, 'X' => 10, 'XI' => 11, 'XII' => 12];
        return $map[$m[1]] ?? 99;
    }
    if (preg_match('/\b(12|11|10|9|8|7)\b/', $upper, $m)) {
        return (int)$m[1];
    }
    return 999;
};

$studentSemAvg = [];
foreach (($state['semesterScores'] ?? []) as $sc) {
    $scores = array_values(array_map(
        'floatval',
        array_filter($sc['scores'] ?? [], static fn ($v): bool => is_numeric($v))
    ));
    if (count($scores) > 0) {
        $sid = (string)($sc['studentId'] ?? '');
        if ($sid !== '') {
            $studentSemAvg[$sid] = array_sum($scores) / count($scores);
        }
    }
}

$gradeLevelList = [];
foreach (($state['classes'] ?? []) as $cls) {
    $gl = trim((string)($cls['gradeLevel'] ?? '')) ?: 'Lainnya';
    if (!in_array($gl, $gradeLevelList, true)) {
        $gradeLevelList[] = $gl;
    }
}
usort($gradeLevelList, static function (string $a, string $b) use ($parseGradeOrder): int {
    $diff = $parseGradeOrder($a) - $parseGradeOrder($b);
    if ($diff !== 0) {
        return $diff;
    }
    return strnatcasecmp($a, $b);
});

$gradeLevelRankingsPHP = [];
foreach ($gradeLevelList as $lvl) {
    $lvlClassIds = [];
    foreach (($state['classes'] ?? []) as $cls) {
        if ((trim((string)($cls['gradeLevel'] ?? '')) ?: 'Lainnya') === $lvl) {
            $lvlClassIds[] = (string)($cls['id'] ?? '');
        }
    }
    $lvlStudents = array_values(array_filter(
        $activeStudents,
        static fn (array $s): bool => in_array((string)($s['classId'] ?? ''), $lvlClassIds, true)
    ));
    $stuRankList = [];
    foreach ($lvlStudents as $stu) {
        $sid = (string)($stu['id'] ?? '');
        $avg = $studentSemAvg[$sid] ?? 0.0;
        if ($avg > 0) {
            $stuRankList[] = [
                'stu' => $stu,
                'clsName' => $classMap[(string)($stu['classId'] ?? '')]['name'] ?? 'Kelas',
                'avg' => $avg,
            ];
        }
    }
    usort($stuRankList, static fn (array $a, array $b): int => $b['avg'] <=> $a['avg']);
    $top5 = array_slice($stuRankList, 0, 5);
    if (count($top5) > 0) {
        $gradeLevelRankingsPHP[] = ['level' => $lvl, 'topStudents' => $top5];
    }
}

$studentPoints = [];
$studentIncidents = [];
foreach (($state['disciplineRecords'] ?? []) as $dr) {
    $sid = (string)($dr['studentId'] ?? '');
    if ($sid !== '') {
        $studentPoints[$sid] = ($studentPoints[$sid] ?? 0) + (int)($dr['points'] ?? 0);
        $studentIncidents[$sid] = ($studentIncidents[$sid] ?? 0) + 1;
    }
}

$topViolationByGradeLevel = [];
$hasAnyViolations = false;
foreach ($gradeLevelList as $lvl) {
    $clsIdsInLevel = [];
    foreach (($state['classes'] ?? []) as $c) {
        if ((trim((string)($c['gradeLevel'] ?? '')) ?: 'Lainnya') === $lvl) {
            $clsIdsInLevel[(string)($c['id'] ?? '')] = true;
        }
    }
    $violators = [];
    $totalPtsLevel = 0;
    foreach ($activeStudents as $stu) {
        if (!isset($clsIdsInLevel[(string)($stu['classId'] ?? '')])) {
            continue;
        }
        $sid = (string)($stu['id'] ?? '');
        $pts = $studentPoints[$sid] ?? 0;
        if ($pts > 0) {
            $totalPtsLevel += $pts;
            $violators[] = [
                'stu' => $stu,
                'clsName' => $classMap[(string)($stu['classId'] ?? '')]['name'] ?? 'Kelas',
                'points' => $pts,
                'incidents' => $studentIncidents[$sid] ?? 0,
            ];
        }
    }
    usort($violators, static function (array $a, array $b): int {
        if ($b['points'] !== $a['points']) {
            return $b['points'] <=> $a['points'];
        }
        if ($b['incidents'] !== $a['incidents']) {
            return $b['incidents'] <=> $a['incidents'];
        }
        return strnatcasecmp((string)($a['stu']['name'] ?? ''), (string)($b['stu']['name'] ?? ''));
    });
    if (count($violators) > 0) {
        $hasAnyViolations = true;
    }
    $top5 = [];
    foreach (array_slice($violators, 0, 5) as $idx => $item) {
        $item['rank'] = $idx + 1;
        $top5[] = $item;
    }
    $topViolationByGradeLevel[] = [
        'level' => $lvl,
        'topStudents' => $top5,
        'violatorCount' => count($violators),
        'totalPoints' => $totalPtsLevel,
        'maxPoints' => count($top5) > 0 ? max(1, (int)$top5[0]['points']) : 1,
    ];
}

$rankStyles = [
    [
        'card' => 'bg-gradient-to-br from-amber-100/90 via-yellow-50 to-orange-50/90 border-amber-300 hover:border-amber-400',
        'medal' => 'bg-gradient-to-br from-amber-500 to-orange-500 text-white shadow-xs',
        'bar' => 'bg-gradient-to-r from-amber-500 to-orange-500',
        'score' => 'text-amber-900',
    ],
    [
        'card' => 'bg-gradient-to-br from-sky-100/80 via-blue-50 to-indigo-50/80 border-sky-300 hover:border-sky-400',
        'medal' => 'bg-gradient-to-br from-sky-500 to-blue-600 text-white shadow-xs',
        'bar' => 'bg-gradient-to-r from-sky-500 to-blue-600',
        'score' => 'text-sky-900',
    ],
    [
        'card' => 'bg-gradient-to-br from-orange-100/80 via-amber-50/80 to-rose-50/80 border-orange-300 hover:border-orange-400',
        'medal' => 'bg-gradient-to-br from-orange-500 to-rose-500 text-white shadow-xs',
        'bar' => 'bg-gradient-to-r from-orange-500 to-rose-500',
        'score' => 'text-orange-900',
    ],
    [
        'card' => 'bg-gradient-to-br from-indigo-50/90 via-white to-violet-50/80 border-indigo-200 hover:border-indigo-300',
        'medal' => 'bg-gradient-to-br from-indigo-500 to-violet-600 text-white',
        'bar' => 'bg-gradient-to-r from-indigo-500 to-violet-500',
        'score' => 'text-indigo-900',
    ],
    [
        'card' => 'bg-gradient-to-br from-teal-50/90 via-white to-emerald-50/80 border-teal-200 hover:border-teal-300',
        'medal' => 'bg-gradient-to-br from-teal-500 to-emerald-600 text-white',
        'bar' => 'bg-gradient-to-r from-teal-500 to-emerald-500',
        'score' => 'text-teal-900',
    ],
];

$levelHeaderStyles = [
    'from-indigo-600 to-blue-600',
    'from-teal-600 to-emerald-600',
    'from-violet-600 to-fuchsia-600',
    'from-sky-600 to-cyan-600',
];

$violationHeaderStyles = [
    'bg-gradient-to-r from-rose-500 to-orange-500 text-white',
    'bg-gradient-to-r from-pink-600 to-rose-500 text-white',
    'bg-gradient-to-r from-amber-500 to-rose-500 text-white',
    'bg-gradient-to-r from-red-600 to-amber-500 text-white',
];

$quickActions = array_values(array_filter([
    [
        'menu' => 'absensi-status-hari-ini',
        'label' => 'Status Kelas',
        'desc' => 'Pantau hari ini',
        'icon' => 'calendar-check-2',
        'tileClass' => 'bg-gradient-to-br from-indigo-50 to-blue-50/80 border-indigo-200/80 hover:border-indigo-400 text-indigo-950',
        'iconClass' => 'bg-gradient-to-br from-indigo-500 to-blue-600 text-white',
    ],
    [
        'menu' => 'absensi-ketidakhadiran',
        'label' => 'Catat Absensi',
        'desc' => 'Sakit, izin, alpha',
        'icon' => 'clipboard-check',
        'tileClass' => 'bg-gradient-to-br from-amber-50 to-orange-50/80 border-amber-200/80 hover:border-amber-400 text-amber-950',
        'iconClass' => 'bg-gradient-to-br from-amber-500 to-orange-500 text-white',
    ],
    [
        'menu' => 'absensi-masuk-semua',
        'label' => 'Masuk Semua',
        'desc' => 'Hadir penuh 100%',
        'icon' => 'check-circle-2',
        'tileClass' => 'bg-gradient-to-br from-emerald-50 to-teal-50/80 border-emerald-200/80 hover:border-emerald-400 text-emerald-950',
        'iconClass' => 'bg-gradient-to-br from-emerald-500 to-teal-600 text-white',
    ],
    [
        'menu' => 'raport-semester-peringkat',
        'label' => 'Peringkat Global',
        'desc' => 'Raport semester',
        'icon' => 'trophy',
        'tileClass' => 'bg-gradient-to-br from-violet-50 to-fuchsia-50/80 border-violet-200/80 hover:border-violet-400 text-violet-950',
        'iconClass' => 'bg-gradient-to-br from-violet-500 to-fuchsia-600 text-white',
    ],
    [
        'menu' => 'kedisiplinan-point',
        'label' => 'Poin Pelanggaran',
        'desc' => 'Rekap tata tertib',
        'icon' => 'shield-alert',
        'tileClass' => 'bg-gradient-to-br from-rose-50 to-orange-50/80 border-rose-200/80 hover:border-rose-400 text-rose-950',
        'iconClass' => 'bg-gradient-to-br from-rose-500 to-orange-500 text-white',
    ],
    [
        'menu' => 'curhat-daftar',
        'label' => 'Ruang Curhat',
        'desc' => 'Aspirasi siswa',
        'icon' => 'message-square-heart',
        'tileClass' => 'bg-gradient-to-br from-pink-50 to-rose-50/80 border-pink-200/80 hover:border-pink-400 text-pink-950',
        'iconClass' => 'bg-gradient-to-br from-pink-500 to-rose-600 text-white',
    ],
], static fn (array $item): bool => $allowDashNav($item['menu'])));

$dashAutoBackup = is_array($state['autoBackupSettings'] ?? null) ? $state['autoBackupSettings'] : [];
$showDashBackupBadge = (($isAdmin ?? false) || (($user['role'] ?? '') === 'admin')) && !empty($dashAutoBackup['enabled']);
$isDashBackupConnected = ($dashAutoBackup['connectionStatus'] ?? 'disconnected') === 'connected';
?>

<style>
  @keyframes dashFadeUp {
    from { opacity: 0; transform: translate3d(0, 14px, 0) scale(0.985); }
    to { opacity: 1; transform: translate3d(0, 0, 0) scale(1); }
  }
  @keyframes dashGradientShift {
    0% { background-position: 0% 50%; }
    50% { background-position: 100% 50%; }
    100% { background-position: 0% 50%; }
  }
  @keyframes dashFloatOrb {
    from { transform: translate3d(0, 0, 0) scale(1); }
    to { transform: translate3d(12px, -10px, 0) scale(1.06); }
  }
  @keyframes dashBarGrow {
    from { transform: scaleX(0); }
    to { transform: scaleX(1); }
  }
  .dash-fade-up { animation: dashFadeUp 0.42s cubic-bezier(0.16, 1, 0.3, 1) both; }
  .dash-stagger-1 { animation-delay: 45ms; }
  .dash-stagger-2 { animation-delay: 105ms; }
  .dash-stagger-3 { animation-delay: 165ms; }
  .dash-stagger-4 { animation-delay: 225ms; }
  .dash-animated-gradient { background-size: 200% 200%; animation: dashGradientShift 12s ease infinite; }
  .dash-float-orb { animation: dashFloatOrb 7s ease-in-out infinite alternate; }
  .dash-float-orb-reverse { animation: dashFloatOrb 9s ease-in-out infinite alternate-reverse; }
  .dash-bar-grow { transform-origin: left center; animation: dashBarGrow 0.65s cubic-bezier(0.16, 1, 0.3, 1) both; }
  .text-balance { text-wrap: balance; }
  @media (prefers-reduced-motion: reduce) {
    .dash-fade-up, .dash-animated-gradient, .dash-float-orb, .dash-float-orb-reverse, .dash-bar-grow {
      animation: none !important;
    }
  }
</style>

<div class="space-y-3.5">
  <!-- Hero Summary Band with Live Attendance Ring -->
  <section class="relative overflow-hidden bg-gradient-to-br from-indigo-600 via-violet-600 to-teal-500 dash-animated-gradient text-white rounded-2xl p-4 lg:px-5 lg:py-4 shadow-md dash-fade-up">
    <div aria-hidden="true" class="pointer-events-none absolute -right-14 -top-16 w-72 h-72 rounded-full bg-cyan-300/25 blur-3xl dash-float-orb"></div>
    <div aria-hidden="true" class="pointer-events-none absolute right-52 -bottom-24 w-64 h-64 rounded-full bg-rose-400/25 blur-3xl dash-float-orb-reverse"></div>
    <div aria-hidden="true" class="pointer-events-none absolute -left-12 -bottom-16 w-52 h-52 rounded-full bg-amber-300/20 blur-3xl dash-float-orb"></div>

    <div class="relative flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
      <div class="space-y-1.5 max-w-3xl">
        <div class="flex flex-wrap items-center gap-2.5">
          <p class="text-xs font-medium text-indigo-100">
            <?= $role === 'guru' ? 'Workspace Administrasi Guru' : 'Portal Belajar Siswa' ?> · <?= e($formattedToday) ?>
          </p>
          <?php if ($showDashBackupBadge): ?>
            <?php if ($isDashBackupConnected): ?>
              <span
                role="status"
                title="<?= e((string)($dashAutoBackup['lastStatusMessage'] ?? 'Backup Otomatis Terhubung')) ?>"
                class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-md bg-emerald-500 text-white text-[11px] font-bold shadow-xs"
              >
                <i data-lucide="wifi" class="w-3.5 h-3.5 shrink-0"></i>
                <span>Terhubung</span>
              </span>
            <?php else: ?>
              <span
                role="status"
                title="<?= e((string)($dashAutoBackup['lastStatusMessage'] ?? 'Backup Otomatis Terputus Hubungan')) ?>"
                class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-md bg-amber-400 text-amber-950 text-[11px] font-bold shadow-xs"
              >
                <i data-lucide="wifi-off" class="w-3.5 h-3.5 shrink-0"></i>
                <span>Terputus Hubungan</span>
              </span>
            <?php endif; ?>
          <?php endif; ?>
        </div>

        <h2 class="text-xl sm:text-2xl font-bold text-white tracking-tight text-balance leading-tight">
          <?= $role === 'guru'
            ? 'Ringkasan Operasional Kelas, Absensi & Penilaian'
            : 'Selamat Datang di Portal Belajar & Ruang Aman Siswa' ?>
        </h2>
        <p class="text-xs sm:text-sm text-indigo-50/90 leading-snug max-w-2xl">
          <?= $role === 'guru'
            ? 'Pantau ketidakhadiran harian, arsip kelas masuk penuh, rekap nilai Tugas 1–7, PH 1–6, katrol STS/SAS, sikap karakter, kedisiplinan siswa, serta aspirasi siswa dalam satu tampilan.'
            : 'Akses modul pembelajaran terbaru dari guru mata pelajaran dan sampaikan cerita atau kendala belajarmu secara aman melalui Ruang Curhat Siswa.' ?>
        </p>
      </div>

      <!-- Real-Data Circular Attendance Ring -->
      <div class="shrink-0 flex items-center gap-3 bg-white/15 backdrop-blur-md border border-white/25 rounded-xl px-3.5 py-2.5 self-start lg:self-center">
        <div class="relative w-[72px] h-[72px] shrink-0">
          <svg viewBox="0 0 100 100" class="w-full h-full -rotate-90" aria-hidden="true">
            <circle cx="50" cy="50" r="<?= $ringRadius ?>" fill="none" stroke="rgba(255,255,255,0.22)" stroke-width="10"></circle>
            <circle
              id="dash-ring-circle"
              cx="50"
              cy="50"
              r="<?= $ringRadius ?>"
              fill="none"
              stroke="#6ee7b7"
              stroke-width="10"
              stroke-linecap="round"
              stroke-dasharray="<?= number_format($ringCircumference, 2, '.', '') ?>"
              stroke-dashoffset="<?= number_format($ringDashOffset, 2, '.', '') ?>"
              class="transition-all duration-700"
            ></circle>
          </svg>
          <div class="absolute inset-0 flex flex-col items-center justify-center text-center">
            <span id="dash-ring-pct" class="text-sm font-bold font-mono tabular-nums text-white leading-none"><?= e($attendanceRateLabel) ?></span>
            <span class="text-[9px] font-medium text-emerald-100 mt-0.5">Hadir</span>
          </div>
        </div>
        <div class="space-y-0.5 text-left">
          <div class="text-[11px] font-semibold text-white">Kehadiran Hari Ini</div>
          <div id="dash-ring-sub" class="text-xs font-bold font-mono tabular-nums text-emerald-100">
            <?= $presentTodayCount ?> / <?= $activeStudentsCount ?> siswa
          </div>
          <div id="dash-ring-detail" class="text-[11px] text-indigo-100/90 tabular-nums">
            Sakit <?= $sakitCount ?> · Izin <?= $izinCount ?> · Alpha <?= $alphaCount ?>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- 4-Column Vibrant KPI Row -->
  <section class="grid grid-cols-2 lg:grid-cols-4 gap-2.5">
    <?php
      $canKpiKelas = $allowDashNav('kelas');
      $kpiKelasTag = $canKpiKelas ? 'a' : 'div';
      $kpiKelasAttrs = $canKpiKelas ? 'href="index.php?menu=kelas"' : '';
    ?>
    <<?= $kpiKelasTag ?>
      <?= $kpiKelasAttrs ?>
      class="group relative overflow-hidden text-left bg-gradient-to-br from-indigo-50 via-blue-50/80 to-cyan-50/80 border border-indigo-200/90 hover:border-indigo-400 rounded-xl p-3 sm:p-3.5 flex flex-col justify-between gap-2 transition-all duration-200 hover:-translate-y-0.5 hover:shadow-md <?= $canKpiKelas ? 'cursor-pointer' : 'cursor-default' ?> dash-fade-up dash-stagger-1"
    >
      <div class="flex items-start justify-between gap-2">
        <span class="text-xs font-semibold text-indigo-900 leading-snug">Total Rombongan Belajar</span>
        <span class="p-2 rounded-lg bg-gradient-to-br from-indigo-500 to-blue-600 text-white shadow-sm shrink-0 transition-transform duration-200 group-hover:scale-105">
          <i data-lucide="graduation-cap" class="w-4 h-4"></i>
        </span>
      </div>
      <div>
        <div id="dash-kpi-classes-val" class="text-xl sm:text-2xl font-bold text-indigo-950 font-mono tabular-nums leading-tight"><?= $totalClassesCount ?></div>
        <p id="dash-kpi-classes-sub" class="text-[11px] text-indigo-800/80 mt-0.5 tabular-nums"><?= $activeStudentsCount ?> siswa aktif terdaftar</p>
      </div>
    </<?= $kpiKelasTag ?>>

    <?php
      $canKpiAbs = $allowDashNav('absensi-ketidakhadiran');
      $kpiAbsTag = $canKpiAbs ? 'a' : 'div';
      $kpiAbsAttrs = $canKpiAbs ? 'href="index.php?menu=absensi-ketidakhadiran"' : '';
    ?>
    <<?= $kpiAbsTag ?>
      <?= $kpiAbsAttrs ?>
      class="group relative overflow-hidden text-left bg-gradient-to-br from-amber-50 via-orange-50/80 to-yellow-50/80 border border-amber-200/90 hover:border-amber-400 rounded-xl p-3 sm:p-3.5 flex flex-col justify-between gap-2 transition-all duration-200 hover:-translate-y-0.5 hover:shadow-md <?= $canKpiAbs ? 'cursor-pointer' : 'cursor-default' ?> dash-fade-up dash-stagger-2"
    >
      <div class="flex items-start justify-between gap-2">
        <span class="text-xs font-semibold text-amber-900 leading-snug">Ketidakhadiran Hari Ini</span>
        <span class="p-2 rounded-lg bg-gradient-to-br from-amber-500 to-orange-500 text-white shadow-sm shrink-0 transition-transform duration-200 group-hover:scale-105">
          <i data-lucide="users" class="w-4 h-4"></i>
        </span>
      </div>
      <div>
        <div id="dash-kpi-abs-val" class="text-xl sm:text-2xl font-bold text-amber-950 font-mono tabular-nums leading-tight"><?= $totalTodayAbs ?></div>
        <p id="dash-kpi-abs-sub" class="text-[11px] text-amber-800/85 mt-0.5 tabular-nums">Sakit <?= $sakitCount ?> · Izin <?= $izinCount ?> · Alpha <?= $alphaCount ?></p>
      </div>
    </<?= $kpiAbsTag ?>>

    <?php
      $canKpiFull = $allowDashNav('absensi-masuk-semua');
      $kpiFullTag = $canKpiFull ? 'a' : 'div';
      $kpiFullAttrs = $canKpiFull ? 'href="index.php?menu=absensi-masuk-semua"' : '';
    ?>
    <<?= $kpiFullTag ?>
      <?= $kpiFullAttrs ?>
      class="group relative overflow-hidden text-left bg-gradient-to-br from-emerald-50 via-teal-50/80 to-cyan-50/80 border border-emerald-200/90 hover:border-emerald-400 rounded-xl p-3 sm:p-3.5 flex flex-col justify-between gap-2 transition-all duration-200 hover:-translate-y-0.5 hover:shadow-md <?= $canKpiFull ? 'cursor-pointer' : 'cursor-default' ?> dash-fade-up dash-stagger-3"
    >
      <div class="flex items-start justify-between gap-2">
        <span class="text-xs font-semibold text-emerald-900 leading-snug">Kelas Masuk Semua</span>
        <span class="p-2 rounded-lg bg-gradient-to-br from-emerald-500 to-teal-600 text-white shadow-sm shrink-0 transition-transform duration-200 group-hover:scale-105">
          <i data-lucide="check-circle-2" class="w-4 h-4"></i>
        </span>
      </div>
      <div>
        <div id="dash-kpi-full-val" class="text-xl sm:text-2xl font-bold text-emerald-950 font-mono tabular-nums leading-tight"><?= count($state['fullAttendance'] ?? []) ?></div>
        <p id="dash-kpi-full-sub" class="text-[11px] text-emerald-800/85 mt-0.5 tabular-nums"><?= count($todayFull) ?> kelas hadir 100% hari ini</p>
      </div>
    </<?= $kpiFullTag ?>>

    <?php
      $canKpiCurhat = $allowDashNav('curhat-daftar');
      $kpiCurhatTag = $canKpiCurhat ? 'a' : 'div';
      $kpiCurhatAttrs = $canKpiCurhat ? 'href="index.php?menu=curhat-daftar"' : '';
    ?>
    <<?= $kpiCurhatTag ?>
      <?= $kpiCurhatAttrs ?>
      class="group relative overflow-hidden text-left bg-gradient-to-br from-rose-50 via-pink-50/80 to-fuchsia-50/80 border border-rose-200/90 hover:border-rose-400 rounded-xl p-3 sm:p-3.5 flex flex-col justify-between gap-2 transition-all duration-200 hover:-translate-y-0.5 hover:shadow-md <?= $canKpiCurhat ? 'cursor-pointer' : 'cursor-default' ?> dash-fade-up dash-stagger-4"
    >
      <div class="flex items-start justify-between gap-2">
        <span class="text-xs font-semibold text-rose-900 leading-snug">Antrean Ruang Curhat</span>
        <span class="p-2 rounded-lg bg-gradient-to-br from-rose-500 to-pink-600 text-white shadow-sm shrink-0 transition-transform duration-200 group-hover:scale-105">
          <i data-lucide="message-square-heart" class="w-4 h-4"></i>
        </span>
      </div>
      <div>
        <div id="dash-kpi-curhat-val" class="text-xl sm:text-2xl font-bold text-rose-950 font-mono tabular-nums leading-tight"><?= count($pendingCurhat) ?></div>
        <p id="dash-kpi-curhat-sub" class="text-[11px] text-rose-800/85 mt-0.5 tabular-nums">Menunggu balasan · <?= count($state['curhat'] ?? []) ?> total pesan</p>
      </div>
    </<?= $kpiCurhatTag ?>>
  </section>

  <!-- Colorful Quick Navigation Strip -->
  <?php if (count($quickActions) > 0): ?>
    <section class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-2 dash-fade-up dash-stagger-2">
      <?php foreach ($quickActions as $action): ?>
        <a
          href="index.php?menu=<?= e($action['menu']) ?>"
          class="group flex items-center gap-2 p-2.5 rounded-xl border transition-all duration-150 hover:-translate-y-0.5 hover:shadow-xs cursor-pointer text-left <?= $action['tileClass'] ?>"
        >
          <span class="w-8 h-8 rounded-lg flex items-center justify-center shrink-0 shadow-xs transition-transform duration-150 group-hover:scale-105 <?= $action['iconClass'] ?>">
            <i data-lucide="<?= e($action['icon']) ?>" class="w-4 h-4"></i>
          </span>
          <div class="min-w-0">
            <div class="text-xs font-bold truncate leading-tight"><?= e($action['label']) ?></div>
            <div class="text-[10px] opacity-75 truncate"><?= e($action['desc']) ?></div>
          </div>
        </a>
      <?php endforeach; ?>
    </section>
  <?php endif; ?>

  <!-- 1. Status Kelas Hari Ini — Statistik 6 Besar Ketidakhadiran Terbanyak -->
  <section class="bg-white border border-indigo-200/80 rounded-2xl overflow-hidden shadow-xs dash-fade-up dash-stagger-2">
    <div class="px-4 py-3 bg-gradient-to-r from-indigo-600 via-blue-600 to-cyan-600 text-white flex flex-wrap items-center justify-between gap-2.5">
      <div class="flex items-start gap-2.5">
        <span class="p-1.5 rounded-lg bg-white/20 text-white shrink-0 mt-0.5">
          <i data-lucide="bar-chart-3" class="w-4 h-4"></i>
        </span>
        <div>
          <h3 class="text-sm sm:text-base font-bold text-white leading-tight">Status Kelas Hari Ini</h3>
          <p class="text-[11px] text-sky-100 mt-0.5">
            Statistik 6 besar kelas dengan jumlah ketidakhadiran terbanyak · <?= e($today) ?>
          </p>
        </div>
      </div>
      <div class="flex flex-wrap items-center gap-2">
        <?php if ($allowDashNav('absensi-status-hari-ini')): ?>
          <a href="index.php?menu=absensi-status-hari-ini" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-indigo-900 bg-white hover:bg-indigo-50 rounded-lg transition-colors whitespace-nowrap shrink-0 cursor-pointer shadow-xs">
            Detail Status Kelas
            <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
          </a>
        <?php endif; ?>
        <?php if ($allowDashNav('absensi-ketidakhadiran')): ?>
          <a href="index.php?menu=absensi-ketidakhadiran" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-amber-950 bg-amber-300 hover:bg-amber-200 rounded-lg transition-colors whitespace-nowrap shrink-0 cursor-pointer shadow-xs">
            Catat Absensi
            <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
          </a>
        <?php endif; ?>
      </div>
    </div>

    <div class="p-3.5 sm:p-4 space-y-3">
      <!-- Ringkasan Statistik Harian -->
      <div class="grid grid-cols-2 lg:grid-cols-4 gap-2">
        <div class="rounded-xl border border-amber-200/90 bg-gradient-to-br from-amber-50 to-orange-50/60 px-3 py-2.5">
          <div class="text-[11px] font-semibold text-amber-800">Total Tidak Hadir</div>
          <div class="mt-0.5 text-xl font-bold text-amber-950 font-mono tabular-nums">
            <?= $totalTodayAbs ?>
            <span class="ml-1 text-xs font-normal text-amber-800/75">siswa</span>
          </div>
          <div class="mt-0.5 text-[11px] text-amber-900/75 tabular-nums">
            Sakit <?= $sakitCount ?> · Izin <?= $izinCount ?> · Alpha <?= $alphaCount ?>
          </div>
        </div>

        <div class="rounded-xl border border-rose-200/90 bg-gradient-to-br from-rose-50 to-pink-50/60 px-3 py-2.5">
          <div class="text-[11px] font-semibold text-rose-800">Kelas Ada Absen</div>
          <div class="mt-0.5 text-xl font-bold text-rose-950 font-mono tabular-nums">
            <?= count($classesWithAbsences) ?>
            <span class="ml-1 text-xs font-normal text-rose-800/75">/ <?= $totalClassesCount ?> kelas</span>
          </div>
          <div class="mt-0.5 text-[11px] text-rose-900/75 tabular-nums">
            <?= $totalClassesCount > 0 ? round((count($classesWithAbsences) / $totalClassesCount) * 100) . '% dari rombel' : 'Belum ada rombel' ?>
          </div>
        </div>

        <div class="rounded-xl border border-emerald-200/90 bg-gradient-to-br from-emerald-50 to-teal-50/60 px-3 py-2.5">
          <div class="text-[11px] font-semibold text-emerald-800">Masuk Semua (100%)</div>
          <div class="mt-0.5 text-xl font-bold text-emerald-950 font-mono tabular-nums">
            <?= count($todayFull) ?>
            <span class="ml-1 text-xs font-normal text-emerald-800/75">kelas</span>
          </div>
          <div class="mt-0.5 text-[11px] text-emerald-900/75 tabular-nums">
            <?= $totalClassesCount > 0 ? round((count($todayFull) / $totalClassesCount) * 100) . '% hadir penuh' : 'Belum ada data' ?>
          </div>
        </div>

        <div class="rounded-xl border border-sky-200/90 bg-gradient-to-br from-sky-50 to-indigo-50/60 px-3 py-2.5">
          <div class="text-[11px] font-semibold text-sky-800">Belum Dicatat</div>
          <div class="mt-0.5 text-xl font-bold text-sky-950 font-mono tabular-nums">
            <?= $unrecordedClassesCount ?>
            <span class="ml-1 text-xs font-normal text-sky-800/75">kelas</span>
          </div>
          <div class="mt-0.5 text-[11px] text-sky-900/75">Menunggu input hari ini</div>
        </div>
      </div>

      <!-- Grafik Batang Statistik 6 Besar -->
      <div class="space-y-2">
        <div class="flex flex-wrap items-center justify-between gap-2">
          <h4 class="text-xs font-bold text-slate-700">
            6 Besar Kelas Tidak Hadir Terbanyak
          </h4>
          <div class="flex items-center gap-3.5 text-[11px] font-semibold text-slate-600">
            <span class="inline-flex items-center gap-1.5">
              <span class="w-2.5 h-2.5 rounded-sm bg-gradient-to-r from-amber-400 to-orange-400"></span>
              Sakit
            </span>
            <span class="inline-flex items-center gap-1.5">
              <span class="w-2.5 h-2.5 rounded-sm bg-gradient-to-r from-sky-400 to-blue-500"></span>
              Izin
            </span>
            <span class="inline-flex items-center gap-1.5">
              <span class="w-2.5 h-2.5 rounded-sm bg-gradient-to-r from-rose-500 to-red-500"></span>
              Alpha
            </span>
          </div>
        </div>

        <?php if (count($top6AbsenceClasses) > 0): ?>
          <div class="grid grid-cols-1 md:grid-cols-2 gap-2">
            <?php foreach ($top6AbsenceClasses as $idx => $item):
                $cls = $item['cls'];
                $totalBarPct = max(6, round(($item['absTodayCount'] / $maxTopAbsence) * 100, 1));
                $sBar = ($item['sCount'] / $item['absTodayCount']) * $totalBarPct;
                $iBar = ($item['iCount'] / $item['absTodayCount']) * $totalBarPct;
                $aBar = ($item['aCount'] / $item['absTodayCount']) * $totalBarPct;
                $rankBadge = $idx === 0
                    ? 'bg-gradient-to-br from-rose-500 to-red-600 text-white'
                    : ($idx === 1
                        ? 'bg-gradient-to-br from-orange-500 to-amber-500 text-white'
                        : ($idx === 2
                            ? 'bg-gradient-to-br from-amber-400 to-yellow-500 text-amber-950'
                            : 'bg-gradient-to-br from-indigo-500 to-blue-500 text-white'));
            ?>
              <div class="rounded-xl border border-slate-200/90 bg-gradient-to-br from-slate-50/70 via-white to-indigo-50/30 px-3 py-2.5 hover:border-indigo-300 transition-colors">
                <div class="flex items-start justify-between gap-2.5 mb-1.5">
                  <div class="flex items-center gap-2.5 min-w-0">
                    <span class="w-6 h-6 rounded-lg text-[11px] font-bold font-mono tabular-nums inline-flex items-center justify-center shrink-0 shadow-xs <?= $rankBadge ?>">
                      <?= $idx + 1 ?>
                    </span>
                    <div class="min-w-0 leading-tight">
                      <div class="text-xs font-bold text-slate-900 truncate">
                        <?= e((string)($cls['name'] ?? '')) ?>
                        <span class="ml-1.5 text-[11px] font-medium text-indigo-600"><?= e((string)($cls['gradeLevel'] ?? '')) ?></span>
                      </div>
                      <div class="text-[11px] text-slate-500 truncate">
                        Wali: <?= e($item['waliName']) ?> · <?= (int)$item['studentCount'] ?> siswa aktif
                      </div>
                    </div>
                  </div>

                  <div class="text-right shrink-0 leading-tight">
                    <div class="text-xs font-bold text-slate-900 font-mono tabular-nums">
                      <?= (int)$item['absTodayCount'] ?>
                      <span class="text-[11px] font-semibold text-amber-700">(<?= $item['absentPct'] ?>%)</span>
                    </div>
                    <div class="text-[10px] font-mono tabular-nums text-slate-500">
                      S:<?= (int)$item['sCount'] ?> · I:<?= (int)$item['iCount'] ?> · A:<?= (int)$item['aCount'] ?>
                    </div>
                  </div>
                </div>

                <div
                  class="w-full h-2.5 bg-slate-200/80 rounded-full overflow-hidden flex"
                  title="<?= e((string)($cls['name'] ?? '')) ?>: Sakit <?= (int)$item['sCount'] ?>, Izin <?= (int)$item['iCount'] ?>, Alpha <?= (int)$item['aCount'] ?>"
                  aria-label="<?= e((string)($cls['name'] ?? '')) ?> <?= (int)$item['absTodayCount'] ?> tidak hadir"
                >
                  <?php if ($sBar > 0): ?>
                    <div class="h-full bg-gradient-to-r from-amber-400 to-orange-400 dash-bar-grow" style="width: <?= round($sBar, 2) ?>%"></div>
                  <?php endif; ?>
                  <?php if ($iBar > 0): ?>
                    <div class="h-full bg-gradient-to-r from-sky-400 to-blue-500 dash-bar-grow" style="width: <?= round($iBar, 2) ?>%"></div>
                  <?php endif; ?>
                  <?php if ($aBar > 0): ?>
                    <div class="h-full bg-gradient-to-r from-rose-500 to-red-500 dash-bar-grow" style="width: <?= round($aBar, 2) ?>%"></div>
                  <?php endif; ?>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        <?php else: ?>
          <div class="rounded-xl border border-emerald-200 bg-gradient-to-br from-emerald-50 via-teal-50/70 to-cyan-50/60 py-5 px-4 text-center">
            <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-emerald-500 to-teal-500 text-white flex items-center justify-center mx-auto mb-2 shadow-sm">
              <i data-lucide="check-circle-2" class="w-5 h-5"></i>
            </div>
            <div class="text-sm font-bold text-emerald-950">
              Belum ada siswa tidak hadir yang tercatat hari ini
            </div>
            <p class="text-xs text-emerald-800/80 mt-0.5">
              <?= $totalClassesCount > 0
                ? count($todayFull) . ' dari ' . $totalClassesCount . ' kelas telah ditandai masuk semua (100%).'
                : 'Belum ada data kelas terdaftar.' ?>
            </p>
          </div>
        <?php endif; ?>
      </div>

      <!-- Proporsi Komposisi Ketidakhadiran Hari Ini -->
      <?php if ($totalTodayAbs > 0): ?>
        <div class="pt-2.5 border-t border-slate-100 space-y-1.5">
          <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
            <span class="font-bold text-slate-800">Proporsi Ketidakhadiran Sekolah Hari Ini</span>
            <span class="font-mono tabular-nums text-slate-600">
              <span class="text-amber-700 font-semibold">Sakit <?= round(($sakitCount / $totalTodayAbs) * 100) ?>%</span> ·
              <span class="text-sky-700 font-semibold">Izin <?= round(($izinCount / $totalTodayAbs) * 100) ?>%</span> ·
              <span class="text-rose-700 font-semibold">Alpha <?= round(($alphaCount / $totalTodayAbs) * 100) ?>%</span>
            </span>
          </div>
          <div class="w-full h-2.5 bg-slate-100 rounded-full overflow-hidden flex">
            <?php if ($sakitCount > 0): ?>
              <div class="h-full bg-gradient-to-r from-amber-400 to-orange-400 dash-bar-grow" style="width: <?= round(($sakitCount / $totalTodayAbs) * 100, 2) ?>%"></div>
            <?php endif; ?>
            <?php if ($izinCount > 0): ?>
              <div class="h-full bg-gradient-to-r from-sky-400 to-blue-500 dash-bar-grow" style="width: <?= round(($izinCount / $totalTodayAbs) * 100, 2) ?>%"></div>
            <?php endif; ?>
            <?php if ($alphaCount > 0): ?>
              <div class="h-full bg-gradient-to-r from-rose-500 to-red-500 dash-bar-grow" style="width: <?= round(($alphaCount / $totalTodayAbs) * 100, 2) ?>%"></div>
            <?php endif; ?>
          </div>
        </div>
      <?php endif; ?>
    </div>
  </section>

  <!-- 2. Statistik Peringkat 1–5 Setiap Semester per Jenjang Tingkat Kelas -->
  <section class="bg-white border border-amber-200/80 rounded-2xl overflow-hidden shadow-xs dash-fade-up dash-stagger-3">
    <div class="px-4 py-3 bg-gradient-to-r from-amber-500 via-orange-500 to-rose-500 text-white flex flex-wrap items-center justify-between gap-2.5">
      <div class="flex items-start gap-2.5">
        <span class="p-1.5 rounded-lg bg-white/20 text-white shrink-0 mt-0.5">
          <i data-lucide="award" class="w-4 h-4"></i>
        </span>
        <div>
          <h3 class="text-sm sm:text-base font-bold text-white leading-tight">
            Statistik Peringkat 1–5 Setiap Semester (Per Jenjang Tingkat Kelas)
          </h3>
          <p class="text-[11px] text-amber-50 mt-0.5">
            Daftar 5 besar peringkat siswa berdasarkan rerata nilai raport semester tiap jenjang tingkat kelas.
          </p>
        </div>
      </div>
      <?php if ($allowDashNav('raport-semester-peringkat')): ?>
        <a href="index.php?menu=raport-semester-peringkat" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-amber-950 bg-white hover:bg-amber-50 rounded-lg transition-colors whitespace-nowrap shrink-0 cursor-pointer shadow-xs">
          Lihat Data Peringkat
          <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
        </a>
      <?php endif; ?>
    </div>

    <div class="p-3.5 sm:p-4 space-y-3">
      <?php if (count($gradeLevelRankingsPHP) > 0): ?>
        <?php foreach ($gradeLevelRankingsPHP as $gIdx => $group):
          $headerGrad = $levelHeaderStyles[$gIdx % count($levelHeaderStyles)];
        ?>
          <div class="space-y-2">
            <div class="flex flex-wrap items-center justify-between gap-2 pb-1.5 border-b border-slate-100">
              <div class="flex items-center gap-2">
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-md bg-gradient-to-r text-white text-[11px] font-bold shadow-xs <?= $headerGrad ?>">
                  Jenjang <?= e($group['level']) ?>
                </span>
                <span class="text-[11px] font-medium text-slate-500">Top 5 Peringkat Semester</span>
              </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-2">
              <?php foreach ($group['topStudents'] as $idx => $item):
                $style = $rankStyles[$idx] ?? $rankStyles[4];
                $barWidth = max(8, min(100, (float)$item['avg']));
              ?>
                <div class="rounded-xl border p-2.5 flex flex-col justify-between gap-1.5 transition-all duration-150 hover:-translate-y-0.5 hover:shadow-xs min-w-0 <?= $style['card'] ?>">
                  <div class="flex items-center justify-between gap-1.5">
                    <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded-md text-[10px] font-bold font-mono tabular-nums shrink-0 <?= $style['medal'] ?>">
                      <?php if ($idx === 0): ?>
                        <i data-lucide="crown" class="w-3 h-3 shrink-0"></i>
                      <?php endif; ?>
                      <?= $idx + 1 ?>
                    </span>
                    <span class="text-[10px] font-semibold text-slate-600 truncate max-w-[90px]" title="<?= e((string)$item['clsName']) ?>">
                      <?= e((string)$item['clsName']) ?>
                    </span>
                  </div>

                  <div class="min-w-0 leading-tight">
                    <div class="text-xs font-bold text-slate-900 truncate" title="<?= e((string)($item['stu']['name'] ?? '')) ?>">
                      <?= e((string)($item['stu']['name'] ?? '')) ?>
                    </div>
                    <div class="text-[10px] font-mono text-slate-500 truncate tabular-nums">
                      NIS <?= e((string)($item['stu']['nis'] ?? '')) ?>
                    </div>
                  </div>

                  <div class="space-y-1 pt-1.5 border-t border-black/5">
                    <div class="flex items-center justify-between text-[11px] font-mono font-bold tabular-nums <?= $style['score'] ?>">
                      <span>Rerata</span>
                      <span><?= number_format((float)$item['avg'], 1) ?></span>
                    </div>
                    <div class="w-full h-1.5 bg-white/80 rounded-full overflow-hidden">
                      <div class="h-full rounded-full dash-bar-grow <?= $style['bar'] ?>" style="width: <?= round($barWidth, 1) ?>%"></div>
                    </div>
                  </div>
                </div>
              <?php endforeach; ?>
            </div>
          </div>
        <?php endforeach; ?>
      <?php else: ?>
        <div class="rounded-xl border border-amber-200 bg-gradient-to-br from-amber-50 to-yellow-50/60 p-5 text-center">
          <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-amber-500 to-orange-500 text-white flex items-center justify-center mx-auto mb-2 shadow-sm">
            <i data-lucide="trophy" class="w-5 h-5"></i>
          </div>
          <div class="text-sm font-bold text-amber-950">Belum ada data nilai raport semester</div>
          <p class="text-xs text-amber-800/80 mt-0.5">
            Peringkat 1–5 setiap jenjang kelas akan tampil otomatis setelah nilai raport semester diinput.
          </p>
        </div>
      <?php endif; ?>
    </div>
  </section>

  <!-- 3. Statistik Poin Pelanggaran Terbanyak (Top 1–5) per Tingkat Kelas -->
  <section class="bg-white border border-rose-200/80 rounded-2xl overflow-hidden shadow-xs dash-fade-up dash-stagger-4">
    <div class="px-4 py-3 bg-gradient-to-r from-rose-600 via-red-500 to-orange-500 text-white flex flex-wrap items-center justify-between gap-2.5">
      <div class="flex items-start gap-2.5">
        <span class="p-1.5 rounded-lg bg-white/20 text-white shrink-0 mt-0.5">
          <i data-lucide="shield-alert" class="w-4 h-4"></i>
        </span>
        <div>
          <h3 class="text-sm sm:text-base font-bold text-white leading-tight">
            Statistik Poin Pelanggaran Terbanyak (Top 1–5) · Per Tingkat Kelas
          </h3>
          <p class="text-[11px] text-rose-50 mt-0.5">
            Daftar 5 besar akumulasi poin pelanggaran tertinggi di tiap tingkat kelas.
          </p>
        </div>
      </div>
      <?php if ($allowDashNav('kedisiplinan-point')): ?>
        <a href="index.php?menu=kedisiplinan-point" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-rose-900 bg-white hover:bg-rose-50 rounded-lg transition-colors whitespace-nowrap shrink-0 cursor-pointer shadow-xs">
          Lihat Rekap Poin
          <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
        </a>
      <?php endif; ?>
    </div>

    <div class="p-3.5 sm:p-4">
      <?php if (count($topViolationByGradeLevel) > 0 && $hasAnyViolations):
        $vioGridCols = count($topViolationByGradeLevel) === 2
            ? 'md:grid-cols-2'
            : (count($topViolationByGradeLevel) >= 3 ? 'md:grid-cols-2 xl:grid-cols-3' : '');
      ?>
        <div class="grid grid-cols-1 gap-2.5 <?= $vioGridCols ?>">
          <?php foreach ($topViolationByGradeLevel as $gIdx => $group):
            $hdrStyle = $violationHeaderStyles[$gIdx % count($violationHeaderStyles)];
          ?>
            <div class="rounded-xl border border-rose-200/90 bg-white overflow-hidden flex flex-col">
              <div class="px-3 py-2 flex items-center justify-between gap-2 <?= $hdrStyle ?>">
                <span class="text-xs font-bold"><?= e($group['level']) ?></span>
                <span class="text-[11px] font-semibold font-mono tabular-nums text-white/95">
                  <?php if (count($group['topStudents']) > 0): ?>
                    <?= (int)$group['violatorCount'] ?> siswa · <?= (int)$group['totalPoints'] ?> pt
                  <?php else: ?>
                    0 pelanggaran
                  <?php endif; ?>
                </span>
              </div>

              <?php if (count($group['topStudents']) > 0): ?>
                <div class="divide-y divide-rose-100/80">
                  <?php foreach ($group['topStudents'] as $item):
                    $rank = (int)$item['rank'];
                    $barPct = max(10, (int)round(((int)$item['points'] / $group['maxPoints']) * 100));
                    $rankCls = $rank === 1
                        ? 'bg-gradient-to-br from-rose-600 to-red-600 text-white'
                        : ($rank === 2
                            ? 'bg-gradient-to-br from-orange-500 to-rose-500 text-white'
                            : ($rank === 3
                                ? 'bg-gradient-to-br from-amber-400 to-orange-500 text-white'
                                : 'bg-slate-200 text-slate-700'));
                  ?>
                    <div class="px-3 py-2 hover:bg-rose-50/40 transition-colors space-y-1">
                      <div class="flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2 min-w-0">
                          <span class="w-5 h-5 rounded-md text-[10px] font-bold font-mono tabular-nums inline-flex items-center justify-center shrink-0 <?= $rankCls ?>">
                            <?= $rank ?>
                          </span>
                          <div class="min-w-0 leading-tight">
                            <div class="text-xs font-bold text-slate-900 truncate">
                              <?= e((string)($item['stu']['name'] ?? '')) ?>
                            </div>
                            <div class="text-[10px] font-mono text-slate-500 truncate tabular-nums">
                              <?= e((string)$item['clsName']) ?> · NIS <?= e((string)($item['stu']['nis'] ?? '')) ?>
                            </div>
                          </div>
                        </div>
                        <span class="shrink-0 text-xs font-bold font-mono tabular-nums text-rose-700">
                          +<?= (int)$item['points'] ?> pt
                        </span>
                      </div>
                      <div class="w-full h-1.5 bg-rose-100 rounded-full overflow-hidden">
                        <div class="h-full rounded-full bg-gradient-to-r from-rose-500 to-orange-400 dash-bar-grow" style="width: <?= $barPct ?>%"></div>
                      </div>
                    </div>
                  <?php endforeach; ?>
                </div>
              <?php else: ?>
                <div class="px-3 py-4 text-center text-xs font-medium text-emerald-800 bg-gradient-to-br from-emerald-50 to-teal-50/60 flex-1 flex items-center justify-center">
                  Bersih · Belum ada poin pelanggaran pada <?= e($group['level']) ?>.
                </div>
              <?php endif; ?>
            </div>
          <?php endforeach; ?>
        </div>
      <?php else: ?>
        <div class="p-5 text-center rounded-xl border border-emerald-200 bg-gradient-to-br from-emerald-50 via-teal-50/70 to-cyan-50/60">
          <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-emerald-500 to-teal-500 text-white flex items-center justify-center mx-auto mb-2 shadow-sm">
            <i data-lucide="check-circle-2" class="w-5 h-5"></i>
          </div>
          <div class="text-sm font-bold text-emerald-950">
            Bersih! Belum ada siswa yang tercatat memiliki poin pelanggaran
          </div>
          <p class="text-xs text-emerald-800/80 mt-0.5">
            Seluruh jenjang kelas saat ini berada dalam kondisi disiplin yang baik.
          </p>
        </div>
      <?php endif; ?>
    </div>
  </section>
</div>

<script>
(function () {
  var todayIsoDash = <?= json_encode($today) ?>;
  var ringCircumference = <?= json_encode($ringCircumference) ?>;

  function syncDashStats() {
    if (!window.SKSD || typeof window.SKSD.get !== 'function') return;
    window.SKSD.get('state', {
      sections: 'classes,students,absences,fullAttendance,curhat',
      _t: String(Date.now())
    }).then(function (st) {
      if (!st || typeof st !== 'object') return;
      var classes = Array.isArray(st.classes) ? st.classes : [];
      var students = Array.isArray(st.students) ? st.students : [];
      var activeStudents = students.filter(function (s) {
        return String((s && s.status) || '').trim().toLowerCase() === 'aktif';
      });
      var absences = Array.isArray(st.absences) ? st.absences : [];
      var todayAbs = absences.filter(function (a) { return a && a.date === todayIsoDash; });
      var sakit = todayAbs.filter(function (a) { return a.status === 'Sakit'; }).length;
      var izin = todayAbs.filter(function (a) { return a.status === 'Izin'; }).length;
      var alpha = todayAbs.filter(function (a) { return a.status === 'Alpha'; }).length;
      var fullAtt = Array.isArray(st.fullAttendance) ? st.fullAttendance : [];
      var todayFull = fullAtt.filter(function (f) { return f && f.date === todayIsoDash; });
      var curhat = Array.isArray(st.curhat) ? st.curhat : [];
      var pendingCurhat = curhat.filter(function (c) { return c && c.status === 'Menunggu'; });

      var uniqMap = {};
      todayAbs.forEach(function (a) {
        var key = (a.studentId && String(a.studentId).trim()) || ((a.classId || '') + '-' + (a.id || ''));
        uniqMap[key] = true;
      });
      var absentUniq = Object.keys(uniqMap).length;
      var presentCnt = Math.max(0, activeStudents.length - absentUniq);
      var rate = activeStudents.length > 0
        ? Math.max(0, Math.min(100, Math.round((presentCnt / activeStudents.length) * 1000) / 10))
        : 100;
      var hasFraction = activeStudents.length > 0 && Math.abs(rate - Math.round(rate)) > 0.001;
      var rateLabel = (hasFraction ? rate.toFixed(1) : String(Math.round(rate))) + '%';

      var setTxt = function (id, txt) {
        var el = document.getElementById(id);
        if (el && el.textContent !== txt) el.textContent = txt;
      };
      setTxt('dash-kpi-classes-val', String(classes.length));
      setTxt('dash-kpi-classes-sub', activeStudents.length + ' siswa aktif terdaftar');
      setTxt('dash-kpi-abs-val', String(todayAbs.length));
      setTxt('dash-kpi-abs-sub', 'Sakit ' + sakit + ' · Izin ' + izin + ' · Alpha ' + alpha);
      setTxt('dash-kpi-full-val', String(fullAtt.length));
      setTxt('dash-kpi-full-sub', todayFull.length + ' kelas hadir 100% hari ini');
      setTxt('dash-kpi-curhat-val', String(pendingCurhat.length));
      setTxt('dash-kpi-curhat-sub', 'Menunggu balasan · ' + curhat.length + ' total pesan');

      setTxt('dash-ring-pct', rateLabel);
      setTxt('dash-ring-sub', presentCnt + ' / ' + activeStudents.length + ' siswa');
      setTxt('dash-ring-detail', 'Sakit ' + sakit + ' · Izin ' + izin + ' · Alpha ' + alpha);
      var circle = document.getElementById('dash-ring-circle');
      if (circle && ringCircumference > 0) {
        var offset = ringCircumference - (rate / 100) * ringCircumference;
        circle.setAttribute('stroke-dashoffset', String(offset.toFixed(2)));
      }
    }).catch(function () {});
  }

  if (window.__SKSD_DASH_STATS_TIMER) {
    window.clearInterval(window.__SKSD_DASH_STATS_TIMER);
  }
  window.__SKSD_DASH_STATS_TIMER = window.setInterval(syncDashStats, 15000);
  if (!window.__SKSD_DASH_STATS_VIS_BOUND) {
    window.__SKSD_DASH_STATS_VIS_BOUND = true;
    document.addEventListener('visibilitychange', function () {
      if (document.visibilityState === 'visible') syncDashStats();
    });
    window.addEventListener('focus', syncDashStats);
  }
})();
</script>
