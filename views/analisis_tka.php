<?php
declare(strict_types=1);

$classes = $state['classes'] ?? [];
$students = $state['students'] ?? [];
$tkaScores = $state['tkaScores'] ?? [];
$tkaCustomSubjects = SchoolRepository::normalizeTkaCustomSubjects(
    is_array($state['tkaCustomSubjects'] ?? null) ? $state['tkaCustomSubjects'] : null
);
$stsSettings = $state['stsSettings'] ?? SchoolRepository::defaultStsSettings();
$isStudentRole = ($role === 'siswa') || !empty($isStudentPortal);
$isReadOnly = $isStudentRole && ($tkaSection !== 'tka');
$isSubjectMgmtLocked = $isStudentRole;

$baseTkaSubjects = [
    ['key' => 'matematika', 'label' => 'Matematika', 'short' => 'Matematika', 'code' => 'MAT', 'bg' => 'bg-sky-50', 'text' => 'text-sky-900', 'subBg' => 'bg-sky-50/70'],
    ['key' => 'bahasa_indonesia', 'label' => 'Bahasa Indonesia', 'short' => 'B. Indonesia', 'code' => 'BIN', 'bg' => 'bg-emerald-50', 'text' => 'text-emerald-900', 'subBg' => 'bg-emerald-50/70'],
    ['key' => 'bahasa_inggris', 'label' => 'Bahasa Inggris', 'short' => 'B. Inggris', 'code' => 'BIG', 'bg' => 'bg-violet-50', 'text' => 'text-violet-900', 'subBg' => 'bg-violet-50/70'],
    ['key' => 'ipa', 'label' => 'Ilmu Pengetahuan Alam (IPA)', 'short' => 'IPA', 'code' => 'IPA', 'bg' => 'bg-teal-50', 'text' => 'text-teal-900', 'subBg' => 'bg-teal-50/70'],
    ['key' => 'ips', 'label' => 'Ilmu Pengetahuan Sosial (IPS)', 'short' => 'IPS', 'code' => 'IPS', 'bg' => 'bg-amber-50', 'text' => 'text-amber-900', 'subBg' => 'bg-amber-50/70'],
    ['key' => 'ppkn', 'label' => 'Pendidikan Pancasila / PPKn', 'short' => 'PPKn', 'code' => 'PKN', 'bg' => 'bg-rose-50', 'text' => 'text-rose-900', 'subBg' => 'bg-rose-50/70'],
    ['key' => 'agama', 'label' => 'Pendidikan Agama dan Budi Pekerti', 'short' => 'Pend. Agama', 'code' => 'PAI', 'bg' => 'bg-indigo-50', 'text' => 'text-indigo-900', 'subBg' => 'bg-indigo-50/70'],
];
$pakTkaSubject = [
    'key' => 'pak',
    'label' => 'Pendidikan Agama Kristen (PAK)',
    'short' => 'PAK',
    'code' => 'PAK',
    'bg' => 'bg-cyan-50',
    'text' => 'text-cyan-900',
    'subBg' => 'bg-cyan-50/70',
];
$allTkaSubjects = array_merge($baseTkaSubjects, [$pakTkaSubject]);
$activePakClassIds = SchoolRepository::normalizeSemesterPakClassIds(
    is_array($stsSettings['semesterPakClassIds'] ?? null) ? $stsSettings['semesterPakClassIds'] : []
);
$tkaSubjects = $baseTkaSubjects;

$preferredClassId = trim((string)($user['classId'] ?? ''));
$preferredStudentId = trim((string)($user['studentId'] ?? ''));
$hasPreferredClass = false;
foreach ($classes as $c) {
    if ($preferredClassId !== '' && ($c['id'] ?? '') === $preferredClassId) {
        $hasPreferredClass = true;
        break;
    }
}
$isLockClass = !empty($isLoginSelectionLocked) && $hasPreferredClass;
$isLockStudent = !empty($isLoginSelectionLocked) && $preferredStudentId !== '';

$gradeLevels = getGradeLevelOptions($classes);
$defaultGrade = $gradeLevels[0] ?? '';
$gradeParamProvided = isset($_GET['grade']) && $_GET['grade'] !== '';
$classParamProvided = isset($_GET['classId']) && $_GET['classId'] !== '';
$selectedGrade = (string)($_GET['grade'] ?? $defaultGrade);
if ($tkaSection !== 'peringkat' && !$gradeParamProvided && !$classParamProvided && $hasPreferredClass) {
    foreach ($classes as $c) {
        if (($c['id'] ?? '') === $preferredClassId) {
            $selectedGrade = trim((string)($c['gradeLevel'] ?? '')) ?: $defaultGrade;
            break;
        }
    }
}
if ($isLockClass) {
    foreach ($classes as $c) {
        if (($c['id'] ?? '') === $preferredClassId) {
            $selectedGrade = trim((string)($c['gradeLevel'] ?? '')) ?: $defaultGrade;
            break;
        }
    }
}
if (!in_array($selectedGrade, $gradeLevels, true)) {
    $selectedGrade = $defaultGrade;
}
$classesByGrade = $selectedGrade === ''
    ? $classes
    : array_values(array_filter($classes, static fn (array $c): bool => ((trim((string)($c['gradeLevel'] ?? '')) ?: 'Lainnya') === $selectedGrade)));

$classById = [];
foreach ($classes as $c) {
    $cid = (string)($c['id'] ?? '');
    if ($cid !== '') {
        $classById[$cid] = $c;
    }
}

$selectedClassId = (string)($_GET['classId'] ?? ($user['classId'] ?? ($classesByGrade[0]['id'] ?? ($classes[0]['id'] ?? ''))));
if ($isLockClass) {
    $selectedClassId = $preferredClassId;
    foreach ($classes as $c) {
        if (($c['id'] ?? '') === $selectedClassId) {
            $selectedGrade = trim((string)($c['gradeLevel'] ?? '')) ?: $defaultGrade;
            $classesByGrade = [$c];
            break;
        }
    }
} elseif (count($classesByGrade) > 0) {
    $foundCls = false;
    foreach ($classesByGrade as $c) {
        if (($c['id'] ?? '') === $selectedClassId) {
            $foundCls = true;
            break;
        }
    }
    if (!$foundCls) {
        $selectedClassId = (string)$classesByGrade[0]['id'];
    }
}

$currentClass = null;
foreach ($classes as $c) {
    if (($c['id'] ?? '') === $selectedClassId) {
        $currentClass = $c;
        break;
    }
}
$isPakActiveForSelectedClass = ($selectedClassId !== '' && in_array($selectedClassId, $activePakClassIds, true));
$tkaSubjects = $isPakActiveForSelectedClass ? $allTkaSubjects : $baseTkaSubjects;
$tkaMapelCount = count($tkaSubjects);

$classStudents = array_values(array_filter($students, static fn (array $s): bool => ($s['classId'] ?? '') === $selectedClassId && ($s['status'] ?? 'Aktif') === 'Aktif'));
if ($isLockStudent) {
    $ownFiltered = array_values(array_filter($classStudents, static fn (array $s): bool => ($s['id'] ?? '') === $preferredStudentId));
    if (count($ownFiltered) > 0) {
        $classStudents = $ownFiltered;
    }
}
usort($classStudents, static fn (array $a, array $b): int => strcmp((string)$a['name'], (string)$b['name']));

$globalStudents = [];
foreach ($students as $s) {
    if (!is_array($s) || ($s['status'] ?? 'Aktif') !== 'Aktif') {
        continue;
    }
    $cid = (string)($s['classId'] ?? '');
    $clsObj = $classById[$cid] ?? null;
    $clsGrade = trim((string)($clsObj['gradeLevel'] ?? '')) ?: 'Lainnya';
    if ($selectedGrade !== '' && $clsGrade !== $selectedGrade) {
        continue;
    }
    $globalStudents[] = [
        'id' => (string)($s['id'] ?? ''),
        'nis' => (string)($s['nis'] ?? ''),
        'nisn' => (string)($s['nisn'] ?? ''),
        'name' => (string)($s['name'] ?? ''),
        'classId' => $cid,
        'className' => (string)($clsObj['name'] ?? '-'),
        'gradeLevel' => $clsGrade,
    ];
}
usort($globalStudents, static fn (array $a, array $b): int => strcmp((string)$a['name'], (string)$b['name']));

$globalStudentFilterOptions = $globalStudents;
if ($isLockStudent) {
    $ownGlobalFiltered = array_values(array_filter($globalStudents, static fn (array $s): bool => ($s['id'] ?? '') === $preferredStudentId));
    if (count($ownGlobalFiltered) > 0) {
        $globalStudentFilterOptions = $ownGlobalFiltered;
    }
}

$initialSelectedStudentId = 'ALL';
$sourceForStudentDefault = ($tkaSection === 'peringkat') ? $globalStudentFilterOptions : $classStudents;
if ($preferredStudentId !== '') {
    foreach ($sourceForStudentDefault as $stuItem) {
        if ((string)($stuItem['id'] ?? '') === $preferredStudentId) {
            $initialSelectedStudentId = $preferredStudentId;
            break;
        }
    }
}
if ($isLockStudent && $initialSelectedStudentId === 'ALL' && count($sourceForStudentDefault) === 1) {
    $initialSelectedStudentId = (string)$sourceForStudentDefault[0]['id'];
}

$tkaScoreMap = [];
$tkaScoreByStudent = [];
foreach ($tkaScores as $rec) {
    if (!is_array($rec)) continue;
    $cid = (string)($rec['classId'] ?? '');
    $sid = (string)($rec['studentId'] ?? '');
    if ($cid !== '' && $sid !== '') {
        $tkaScoreMap["{$cid}__{$sid}"] = $rec;
    }
    if ($sid !== '' && !isset($tkaScoreByStudent[$sid])) {
        $tkaScoreByStudent[$sid] = $rec;
    }
}

$sectionTitle = $tkaSection === 'peringkat'
    ? 'Peringkat Global — Analisis Nilai TKA'
    : ($tkaSection === 'rekap'
        ? 'Rekap Nilai Semester 1–5 & TKA'
        : ($tkaSection === 'tka' ? 'Input Nilai TKA' : 'Input Data Nilai — Analisis Nilai TKA'));
$sectionDesc = $tkaSection === 'peringkat'
    ? 'Pemeringkatan global peserta didik lintas kelas berdasarkan Rekap Nilai Semester 1–5 dan Nilai TKA pada tingkat kelas terpilih.'
    : ($tkaSection === 'rekap'
        ? "Tabel rekapitulasi nilai Semester 1–5 untuk {$tkaMapelCount} mata pelajaran utama" . ($isPakActiveForSelectedClass ? ' (termasuk PAK)' : '') . ' beserta capaian nilai TKA dan rata-rata akhir.'
        : ($tkaSection === 'tka'
            ? 'Kelola daftar mata pelajaran TKA mandiri dan nilai Tes Kemampuan Akademik siswa secara langsung.'
            : "Pengisian nilai rapor Semester 1–5 untuk {$tkaMapelCount} mata pelajaran utama" . ($isPakActiveForSelectedClass ? ' (termasuk PAK)' : '') . ' sebagai dasar analisis TKA.'));
$isInputOrTka = ($tkaSection === 'input' || $tkaSection === 'tka');
$activeStudentsList = ($tkaSection === 'peringkat') ? $globalStudents : $classStudents;
$tkaMenuValue = $tkaSection === 'peringkat'
    ? 'analisis-tka-peringkat'
    : ($tkaSection === 'rekap'
        ? 'analisis-tka-rekap'
        : ($tkaSection === 'tka' ? 'analisis-tka-tka' : 'analisis-tka-input'));
$tkaTotalScoreCount = count(is_array($tkaScores) ? $tkaScores : []);
$tkaClassScoreCount = 0;
if ($selectedClassId !== '' && is_array($tkaScores)) {
    foreach ($tkaScores as $recItem) {
        if (is_array($recItem) && (string)($recItem['classId'] ?? '') === $selectedClassId) {
            $tkaClassScoreCount++;
        }
    }
}
?>
<style>
@keyframes tkaFadeUp {
  from { opacity: 0; transform: translateY(10px); }
  to { opacity: 1; transform: translateY(0); }
}
@keyframes tkaGradientShift {
  0% { background-position: 0% 50%; }
  50% { background-position: 100% 50%; }
  100% { background-position: 0% 50%; }
}
@keyframes tkaFloatOrb {
  0%, 100% { transform: translate(0, 0) scale(1); }
  50% { transform: translate(14px, -10px) scale(1.06); }
}
@keyframes tkaFloatOrbReverse {
  0%, 100% { transform: translate(0, 0) scale(1); }
  50% { transform: translate(-12px, 10px) scale(1.05); }
}
@keyframes tkaBarGrow {
  from { transform: scaleX(0); }
  to { transform: scaleX(1); }
}
@keyframes tkaShimmerSweep {
  0% { transform: translateX(-140%) skewX(-12deg); }
  100% { transform: translateX(420%) skewX(-12deg); }
}
.tka-fade-up { animation: tkaFadeUp 0.45s cubic-bezier(0.22, 1, 0.36, 1) both; }
.tka-stagger-1 { animation-delay: 0.05s; }
.tka-stagger-2 { animation-delay: 0.1s; }
.tka-stagger-3 { animation-delay: 0.15s; }
.tka-stagger-4 { animation-delay: 0.2s; }
.tka-animated-gradient { background-size: 220% 220%; animation: tkaGradientShift 12s ease infinite; }
.tka-float-orb { animation: tkaFloatOrb 9s ease-in-out infinite; }
.tka-float-orb-reverse { animation: tkaFloatOrbReverse 11s ease-in-out infinite; }
.tka-bar-grow { transform-origin: left center; animation: tkaBarGrow 0.7s cubic-bezier(0.22, 1, 0.36, 1) both; }
.tka-shimmer-sweep { animation: tkaShimmerSweep 7s ease-in-out infinite; }
@media (prefers-reduced-motion: reduce) {
  .tka-fade-up, .tka-animated-gradient, .tka-float-orb, .tka-float-orb-reverse, .tka-bar-grow, .tka-shimmer-sweep {
    animation: none !important;
  }
}
@media print {
  @page {
    size: A3 landscape;
    margin: 8mm;
  }
  .tka-print-table th,
  .tka-print-table td {
    font-size: 9px !important;
    padding: 3px 4px !important;
  }
}
</style>

<div class="space-y-2.5">
  <?php if ($tkaSection === 'peringkat'): ?>
    <!-- Vibrant Animated Hero Banner (Peringkat Global — Analisis Nilai TKA) -->
    <div class="print:hidden relative overflow-hidden rounded-xl bg-gradient-to-br from-teal-600 via-cyan-600 to-indigo-600 tka-animated-gradient text-white px-4 py-2.5 md:px-4 md:py-3 shadow-lg tka-fade-up">
      <div aria-hidden="true" class="pointer-events-none absolute -top-14 -right-10 w-60 h-60 rounded-full bg-amber-300/25 blur-3xl tka-float-orb"></div>
      <div aria-hidden="true" class="pointer-events-none absolute -bottom-16 left-1/4 w-56 h-56 rounded-full bg-emerald-300/20 blur-3xl tka-float-orb-reverse"></div>
      <div aria-hidden="true" class="pointer-events-none absolute inset-y-0 left-0 w-1/3 bg-gradient-to-r from-transparent via-white/15 to-transparent -skew-x-12 tka-shimmer-sweep"></div>
      <div class="relative flex flex-col lg:flex-row lg:items-center lg:justify-between gap-2">
        <div class="space-y-1.5 max-w-2xl">
          <div id="tka-global-hero-meta" class="flex flex-wrap items-center gap-2 text-[11px] font-semibold text-cyan-100">
            <span class="inline-flex items-center gap-1 text-white">
              <i data-lucide="sparkles" class="w-3.5 h-3.5 text-amber-300 shrink-0"></i>
              <?= $selectedGrade === '' ? 'Lintas Kelas' : 'Tingkat ' . e($selectedGrade) ?>
            </span>
            <span aria-hidden="true">·</span>
            <span class="font-mono tabular-nums"><?= count($activeStudentsList) ?> siswa</span>
            <span aria-hidden="true">·</span>
            <span class="font-mono tabular-nums">Bobot Rapor 60% / TKA 40%</span>
          </div>
          <h2 class="text-xl md:text-lg sm:text-xl font-extrabold tracking-tight text-white flex items-center gap-2.5 text-balance">
            <span class="p-2 rounded-xl bg-white/20 border border-white/25 shadow-sm shrink-0">
              <i data-lucide="trophy" class="w-5 h-5 text-amber-300"></i>
            </span>
            <span><?= e($sectionTitle) ?></span>
          </h2>
          <p class="text-xs md:text-sm text-cyan-50/95 leading-snug"><?= e($sectionDesc) ?></p>
        </div>
        <div class="flex flex-wrap items-center gap-2.5 shrink-0">
          <button type="button" onclick="tkaExportGlobalExcel()" <?= count($activeStudentsList) === 0 ? 'disabled' : '' ?>
                  class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-bold bg-white text-emerald-900 hover:bg-emerald-50 shadow-sm transition-colors disabled:opacity-50 whitespace-nowrap cursor-pointer">
            <i data-lucide="file-spreadsheet" class="w-3.5 h-3.5 text-emerald-600"></i>
            Export Excel (.xlsx)
          </button>
          <button type="button" onclick="window.print()" <?= count($activeStudentsList) === 0 ? 'disabled' : '' ?>
                  class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-bold bg-gradient-to-r from-amber-500 to-orange-500 hover:from-amber-600 hover:to-orange-600 text-white border border-white/25 shadow-md transition-colors disabled:opacity-50 whitespace-nowrap cursor-pointer">
            <i data-lucide="printer" class="w-3.5 h-3.5"></i>
            Cetak / PDF
          </button>
        </div>
      </div>
    </div>

    <!-- Rainbow-Topped Filter Card -->
    <div class="print:hidden bg-white rounded-xl border border-teal-200/80 shadow-sm overflow-hidden tka-fade-up tka-stagger-1">
      <div class="h-1 bg-gradient-to-r from-teal-500 via-cyan-500 to-amber-500"></div>
      <form id="tka-filter-form" method="get" class="p-2.5 sm:p-3 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
        <input type="hidden" name="menu" value="<?= e($tkaMenuValue) ?>">
        <?php if ($isLockClass): ?>
          <input type="hidden" name="grade" value="<?= e($selectedGrade) ?>">
        <?php endif; ?>

        <div class="rounded-xl bg-gradient-to-br from-cyan-50/90 to-sky-50/70 border border-cyan-200/80 p-3">
          <div class="flex items-center justify-between gap-2 mb-1.5">
            <label for="tka-grade-filter" class="block text-[11px] font-bold tracking-wide text-cyan-900">1. Tingkat Kelas</label>
            <?php if ($isLockClass): ?>
              <span class="inline-flex items-center gap-1 px-1.5 py-0.5 text-[10px] font-semibold bg-amber-50 text-amber-800 border border-amber-200 rounded-md">
                <i data-lucide="lock" class="w-2.5 h-2.5"></i> Terkunci
              </span>
            <?php endif; ?>
          </div>
          <select id="tka-grade-filter" name="grade" onchange="this.form.submit()" <?= $isLockClass ? 'disabled' : '' ?>
                  class="w-full rounded-lg border border-cyan-200 bg-white px-3 py-2 text-xs font-semibold text-slate-800 focus:border-cyan-500 focus:ring-2 focus:ring-cyan-500/20 focus:outline-none disabled:bg-slate-100 disabled:text-slate-600 disabled:cursor-not-allowed">
            <?php foreach ($gradeLevels as $lvl): ?>
              <option value="<?= e($lvl) ?>" <?= $selectedGrade === $lvl ? 'selected' : '' ?>>Tingkat <?= e($lvl) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="lg:col-span-2 rounded-xl bg-gradient-to-br from-indigo-50/90 to-violet-50/70 border border-indigo-200/80 p-3">
          <div class="flex items-center justify-between gap-2 mb-1.5">
            <label for="tka-student-filter" class="block text-[11px] font-bold tracking-wide text-indigo-900">2. Pilih Nama Siswa</label>
            <?php if ($isLockStudent): ?>
              <span class="inline-flex items-center gap-1 px-1.5 py-0.5 text-[10px] font-semibold bg-amber-50 text-amber-800 border border-amber-200 rounded-md">
                <i data-lucide="lock" class="w-2.5 h-2.5"></i> Terkunci
              </span>
            <?php endif; ?>
          </div>
          <select id="tka-student-filter" onchange="tkaApplySearch()" <?= $isLockStudent ? 'disabled' : '' ?>
                  class="w-full rounded-lg border border-indigo-200 bg-white px-3 py-2 text-xs font-semibold text-slate-800 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-none disabled:bg-slate-100 disabled:text-slate-600 disabled:cursor-not-allowed">
            <?php if (!$isLockStudent): ?>
              <option value="ALL" <?= $initialSelectedStudentId === 'ALL' ? 'selected' : '' ?>>Semua Peserta Didik (<?= count($globalStudentFilterOptions) ?>)</option>
            <?php endif; ?>
            <?php foreach ($globalStudentFilterOptions as $idx => $stu): ?>
              <option value="<?= e((string)$stu['id']) ?>" <?= $initialSelectedStudentId === (string)$stu['id'] ? 'selected' : '' ?>><?= ($idx + 1) ?>. <?= e((string)$stu['name']) ?> — <?= e((string)($stu['className'] ?? '-')) ?><?= ($stu['nis'] ?? '') !== '' ? ' (' . e((string)$stu['nis']) . ')' : '' ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </form>
    </div>
  <?php elseif ($tkaSection === 'rekap'): ?>
    <!-- Vibrant Animated Hero Banner (Rekap Nilai Semester 1–5 & TKA) -->
    <div class="print:hidden relative overflow-hidden rounded-xl bg-gradient-to-br from-blue-600 via-indigo-600 to-violet-600 tka-animated-gradient text-white px-4 py-2.5 md:px-4 md:py-3 shadow-lg tka-fade-up">
      <div aria-hidden="true" class="pointer-events-none absolute -top-14 -right-10 w-60 h-60 rounded-full bg-cyan-300/25 blur-3xl tka-float-orb"></div>
      <div aria-hidden="true" class="pointer-events-none absolute -bottom-16 left-1/4 w-56 h-56 rounded-full bg-emerald-300/20 blur-3xl tka-float-orb-reverse"></div>
      <div aria-hidden="true" class="pointer-events-none absolute inset-y-0 left-0 w-1/3 bg-gradient-to-r from-transparent via-white/15 to-transparent -skew-x-12 tka-shimmer-sweep"></div>
      <div class="relative flex flex-col lg:flex-row lg:items-center lg:justify-between gap-2">
        <div class="space-y-1.5 max-w-2xl">
          <div id="tka-rekap-hero-meta" class="flex flex-wrap items-center gap-2 text-[11px] font-semibold text-blue-100">
            <span>Kelas <?= e((string)($currentClass['name'] ?? '-')) ?></span>
            <span aria-hidden="true">·</span>
            <span class="font-mono tabular-nums"><?= count($classStudents) ?> siswa</span>
            <span aria-hidden="true">·</span>
            <span class="font-mono tabular-nums"><?= $tkaMapelCount ?> mapel<?= $isPakActiveForSelectedClass ? ' (+PAK)' : '' ?></span>
            <span aria-hidden="true">·</span>
            <span class="font-mono tabular-nums">Bobot Rapor 60% / TKA 40%</span>
          </div>
          <h2 class="text-xl md:text-lg sm:text-xl font-extrabold tracking-tight text-white flex items-center gap-2.5 text-balance">
            <span class="p-2 rounded-xl bg-white/20 border border-white/25 shadow-sm shrink-0">
              <i data-lucide="bar-chart-3" class="w-5 h-5 text-cyan-200"></i>
            </span>
            <span><?= e($sectionTitle) ?></span>
          </h2>
          <p class="text-xs md:text-sm text-blue-50/95 leading-snug"><?= e($sectionDesc) ?></p>
        </div>
        <div class="flex flex-wrap items-center gap-2.5 shrink-0">
          <button type="button" onclick="tkaExportExcel()" <?= count($classStudents) === 0 ? 'disabled' : '' ?>
                  class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-bold bg-white text-emerald-900 hover:bg-emerald-50 shadow-sm transition-colors disabled:opacity-50 whitespace-nowrap shrink-0 cursor-pointer">
            <i data-lucide="file-spreadsheet" class="w-3.5 h-3.5 text-emerald-600"></i>
            Export Excel (.xlsx)
          </button>
          <button type="button" onclick="window.print()" <?= count($classStudents) === 0 ? 'disabled' : '' ?>
                  class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-bold bg-gradient-to-r from-rose-500 to-orange-500 hover:from-rose-600 hover:to-orange-600 text-white border border-white/25 shadow-md transition-colors disabled:opacity-50 whitespace-nowrap shrink-0 cursor-pointer">
            <i data-lucide="printer" class="w-3.5 h-3.5"></i>
            Cetak / PDF
          </button>
        </div>
      </div>
    </div>

    <!-- Rainbow-Topped Filter Card -->
    <div class="print:hidden bg-white rounded-xl border border-indigo-200/80 shadow-sm overflow-hidden tka-fade-up tka-stagger-1">
      <div class="h-1 bg-gradient-to-r from-blue-500 via-indigo-500 to-emerald-500"></div>
      <form id="tka-filter-form" method="get" class="p-2.5 sm:p-3 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
        <input type="hidden" name="menu" value="<?= e($tkaMenuValue) ?>">
        <?php if ($isLockClass): ?>
          <input type="hidden" name="grade" value="<?= e($selectedGrade) ?>">
          <input type="hidden" name="classId" value="<?= e($selectedClassId) ?>">
        <?php endif; ?>

        <div class="rounded-xl bg-gradient-to-br from-sky-50/90 to-blue-50/70 border border-sky-200/80 p-3">
          <div class="flex items-center justify-between gap-2 mb-1.5">
            <label for="tka-grade-filter" class="block text-[11px] font-bold tracking-wide text-sky-900">1. Tingkat / Jenjang</label>
            <?php if ($isLockClass): ?>
              <span class="inline-flex items-center gap-0.5 text-[10px] font-semibold text-amber-800">
                <i data-lucide="lock" class="w-2.5 h-2.5"></i> Terkunci
              </span>
            <?php endif; ?>
          </div>
          <select id="tka-grade-filter" name="grade" onchange="if (this.form.classId) this.form.classId.value=''; this.form.submit()" <?= $isLockClass ? 'disabled' : '' ?>
                  class="w-full rounded-lg border border-sky-200 bg-white px-3 py-2 text-xs font-semibold text-slate-800 focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-none disabled:bg-slate-100 disabled:text-slate-600 disabled:cursor-not-allowed">
            <?php foreach ($gradeLevels as $lvl): ?>
              <option value="<?= e($lvl) ?>" <?= $selectedGrade === $lvl ? 'selected' : '' ?>>Tingkat <?= e($lvl) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="rounded-xl bg-gradient-to-br from-indigo-50/90 to-violet-50/70 border border-indigo-200/80 p-3">
          <div class="flex items-center justify-between gap-2 mb-1.5">
            <label for="tka-class-filter" class="block text-[11px] font-bold tracking-wide text-indigo-900">2. Kelas</label>
            <?php if ($isLockClass): ?>
              <span class="inline-flex items-center gap-0.5 text-[10px] font-semibold text-amber-800">
                <i data-lucide="lock" class="w-2.5 h-2.5"></i> Terkunci
              </span>
            <?php endif; ?>
          </div>
          <select id="tka-class-filter" name="classId" onchange="this.form.submit()" <?= $isLockClass ? 'disabled' : '' ?>
                  class="w-full rounded-lg border border-indigo-200 bg-white px-3 py-2 text-xs font-semibold text-slate-800 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-none disabled:bg-slate-100 disabled:text-slate-600 disabled:cursor-not-allowed">
            <?php foreach ($classesByGrade as $c): ?>
              <option value="<?= e((string)$c['id']) ?>" <?= ($c['id'] ?? '') === $selectedClassId ? 'selected' : '' ?>>
                <?= e((string)$c['name']) ?> (<?= e((string)($c['gradeLevel'] ?? '')) ?>)
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="sm:col-span-2 rounded-xl bg-gradient-to-br from-emerald-50/90 to-teal-50/70 border border-emerald-200/80 p-3">
          <div class="flex items-center justify-between gap-2 mb-1.5">
            <label for="tka-student-filter" class="block text-[11px] font-bold tracking-wide text-emerald-900">3. Pilih Nama Siswa</label>
            <?php if ($isLockStudent): ?>
              <span class="inline-flex items-center gap-0.5 text-[10px] font-semibold text-amber-800">
                <i data-lucide="lock" class="w-2.5 h-2.5"></i> Terkunci
              </span>
            <?php endif; ?>
          </div>
          <select id="tka-student-filter" onchange="tkaApplySearch()" <?= $isLockStudent ? 'disabled' : '' ?>
                  class="w-full rounded-lg border border-emerald-200 bg-white px-3 py-2 text-xs font-semibold text-slate-800 focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 focus:outline-none disabled:bg-slate-100 disabled:text-slate-600 disabled:cursor-not-allowed">
            <?php if (!$isLockStudent): ?>
              <option value="ALL" <?= $initialSelectedStudentId === 'ALL' ? 'selected' : '' ?>>Semua Siswa (<?= count($classStudents) ?>)</option>
            <?php endif; ?>
            <?php foreach ($classStudents as $idx => $stu): ?>
              <option value="<?= e((string)$stu['id']) ?>" <?= $initialSelectedStudentId === (string)$stu['id'] ? 'selected' : '' ?>><?= ($idx + 1) ?>. <?= e((string)$stu['name']) ?> (<?= e((string)($stu['nis'] ?? '')) ?>)</option>
            <?php endforeach; ?>
          </select>
        </div>
      </form>
    </div>
  <?php else: ?>
    <!-- Compact Colorful Animated Hero Banner & Filter Bar -->
    <div class="print:hidden relative overflow-hidden rounded-xl bg-gradient-to-br <?= $tkaSection === 'input' ? 'from-blue-600 via-indigo-600 to-cyan-600' : 'from-amber-500 via-orange-500 to-rose-600' ?> tka-animated-gradient text-white px-4 py-2.5 md:px-4 md:py-3 shadow-sm tka-fade-up">
      <div aria-hidden="true" class="pointer-events-none absolute -top-12 -right-8 w-44 h-44 rounded-full bg-white/15 blur-2xl"></div>
      <div aria-hidden="true" class="pointer-events-none absolute -bottom-12 left-1/3 w-40 h-40 rounded-full bg-cyan-300/25 blur-2xl"></div>
      <div class="relative space-y-0.5 min-w-0">
        <div class="flex flex-wrap items-center gap-1.5 text-[10.5px] font-semibold text-white/90">
          <i data-lucide="<?= $tkaSection === 'input' ? 'calculator' : 'award' ?>" class="w-3.5 h-3.5 shrink-0"></i>
          <span><?= $tkaSection === 'input' ? 'Analisis Nilai TKA' : 'Tes Kemampuan Akademik' ?></span>
        </div>
        <h2 class="text-base md:text-lg font-bold tracking-tight text-white leading-tight"><?= e($sectionTitle) ?></h2>
        <p class="text-[11px] text-white/90 leading-snug"><?= e($sectionDesc) ?></p>
      </div>
    </div>
    <div class="print:hidden bg-gradient-to-r from-blue-50/90 via-white to-indigo-50/80 border border-blue-200/80 rounded-xl px-3 py-2 flex flex-col gap-2 shadow-2xs">
      <div class="flex flex-col gap-2">
        <?php if ($isInputOrTka || $tkaSection === 'rekap'): ?>
          <div id="tka-action-bar" class="flex flex-wrap items-center gap-2">
            <?php if ($isInputOrTka && !$isReadOnly): ?>
              <?php if ($tkaSection === 'input' && count($state['academicYears'] ?? []) > 0): ?>
                <button type="button" onclick="openTkaPullModal()"
                        class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-amber-900 bg-amber-50 hover:bg-amber-100 border border-amber-300 rounded-xl shadow-xs cursor-pointer">
                  <i data-lucide="database-zap" class="w-3.5 h-3.5 text-amber-700"></i>
                  Tarik Data Raport-Semester
                </button>
              <?php endif; ?>
              <button type="button" onclick="tkaDownloadTemplate()"
                      class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-slate-700 bg-white hover:bg-slate-50 border border-slate-300 rounded-xl cursor-pointer">
                <i data-lucide="download" class="w-3.5 h-3.5 text-blue-600"></i>
                Template Excel (.xlsx)
              </button>
              <label class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-indigo-700 bg-indigo-50 hover:bg-indigo-100 border border-indigo-200 rounded-xl cursor-pointer">
                <i data-lucide="upload" class="w-3.5 h-3.5"></i>
                Impor Excel (.xlsx)
                <input type="file" id="tka-import-file" accept=".xlsx,.xls,.csv" class="hidden" onchange="tkaImportExcel(this)">
              </label>
              <button type="button" id="tka-save-btn" onclick="tkaSaveAll()"
                      class="inline-flex items-center gap-1.5 px-4 py-1.5 text-xs font-semibold text-white bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 rounded-xl shadow-xs cursor-pointer">
                <i data-lucide="save" class="w-3.5 h-3.5"></i>
                <span id="tka-save-btn-label">Simpan Nilai</span>
              </button>
              <?php if ($tkaSection === 'input'): ?>
                <button type="button" id="tka-delete-all-btn" onclick="tkaOpenDeleteAllModal()"
                        class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-rose-700 bg-rose-50 hover:bg-rose-100 border border-rose-200 rounded-xl shadow-xs cursor-pointer">
                  <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                  Hapus Data Semua
                </button>
              <?php endif; ?>
              <span id="tka-save-status-badge" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-semibold bg-emerald-100 text-emerald-800 border border-emerald-300 shadow-xs">
                <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                Tersimpan
              </span>
            <?php elseif ($isInputOrTka && $isReadOnly): ?>
              <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-semibold bg-amber-50 text-amber-800 border border-amber-200 shadow-xs">
                <i data-lucide="lock" class="w-3.5 h-3.5 text-amber-600"></i>
                Tombol Fungsi Terkunci (Portal Siswa)
              </span>
              <button type="button" disabled title="Dikunci untuk Portal Peserta Didik"
                      class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-slate-400 bg-slate-100 border border-slate-200 rounded-xl cursor-not-allowed opacity-75">
                <i data-lucide="lock" class="w-3.5 h-3.5"></i>
                Template Excel (.xlsx)
              </button>
              <button type="button" disabled title="Dikunci untuk Portal Peserta Didik"
                      class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-slate-400 bg-slate-100 border border-slate-200 rounded-xl cursor-not-allowed opacity-75">
                <i data-lucide="lock" class="w-3.5 h-3.5"></i>
                Impor Excel (.xlsx)
              </button>
              <button type="button" disabled title="Dikunci untuk Portal Peserta Didik"
                      class="inline-flex items-center gap-1.5 px-4 py-1.5 text-xs font-semibold text-slate-500 bg-slate-200 border border-slate-300 rounded-xl cursor-not-allowed opacity-80">
                <i data-lucide="lock" class="w-3.5 h-3.5"></i>
                Simpan Nilai
              </button>
            <?php elseif ($tkaSection === 'rekap'): ?>
              <button type="button" onclick="tkaExportExcel()"
                      class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-emerald-700 bg-emerald-50 hover:bg-emerald-100 border border-emerald-200 rounded-xl cursor-pointer">
                <i data-lucide="file-spreadsheet" class="w-3.5 h-3.5"></i>
                Export Excel (.xlsx)
              </button>
              <button type="button" onclick="window.print()"
                      class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-white bg-gradient-to-r from-indigo-600 to-blue-600 hover:from-indigo-700 hover:to-blue-700 rounded-xl shadow-xs cursor-pointer">
                <i data-lucide="printer" class="w-3.5 h-3.5"></i>
                Cetak / PDF
              </button>
            <?php endif; ?>
          </div>
        <?php endif; ?>
      </div>

      <form id="tka-filter-form" method="get" class="flex flex-wrap items-end gap-3">
        <input type="hidden" name="menu" value="<?= e($tkaMenuValue) ?>">
        <?php if ($isLockClass): ?>
          <input type="hidden" name="grade" value="<?= e($selectedGrade) ?>">
          <input type="hidden" name="classId" value="<?= e($selectedClassId) ?>">
        <?php endif; ?>
        <div class="flex flex-wrap items-end gap-3">
          <div>
            <div class="flex items-center justify-between gap-2 mb-1">
              <label for="tka-grade-filter" class="block text-[11px] font-semibold text-slate-500">Tingkat</label>
              <?php if ($isLockClass): ?>
                <span class="inline-flex items-center gap-1 px-1.5 py-0.5 text-[10px] font-semibold bg-amber-50 text-amber-800 border border-amber-200 rounded-md">
                  <i data-lucide="lock" class="w-2.5 h-2.5"></i> Terkunci
                </span>
              <?php endif; ?>
            </div>
            <select id="tka-grade-filter" name="grade" onchange="if (this.form.classId) this.form.classId.value=''; this.form.submit()" <?= $isLockClass ? 'disabled' : '' ?> class="px-3 py-2 text-xs font-medium bg-white border border-slate-300 rounded-xl disabled:bg-slate-100 disabled:text-slate-600 disabled:cursor-not-allowed focus:outline-none focus:ring-2 focus:ring-blue-500 min-w-[155px]">
              <?php foreach ($gradeLevels as $lvl): ?>
                <option value="<?= e($lvl) ?>" <?= $selectedGrade === $lvl ? 'selected' : '' ?>><?= e($lvl) ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <div>
            <div class="flex items-center justify-between gap-2 mb-1">
              <label for="tka-class-filter" class="block text-[11px] font-semibold text-slate-500">Kelas</label>
              <?php if ($isLockClass): ?>
                <span class="inline-flex items-center gap-1 px-1.5 py-0.5 text-[10px] font-semibold bg-amber-50 text-amber-800 border border-amber-200 rounded-md">
                  <i data-lucide="lock" class="w-2.5 h-2.5"></i> Terkunci
                </span>
              <?php endif; ?>
            </div>
            <select id="tka-class-filter" name="classId" onchange="this.form.submit()" <?= $isLockClass ? 'disabled' : '' ?> class="px-3 py-2 text-xs font-medium bg-white border border-slate-300 rounded-xl disabled:bg-slate-100 disabled:text-slate-600 disabled:cursor-not-allowed focus:outline-none focus:ring-2 focus:ring-blue-500 min-w-[155px]">
              <?php foreach ($classesByGrade as $c): ?>
                <option value="<?= e((string)$c['id']) ?>" <?= ($c['id'] ?? '') === $selectedClassId ? 'selected' : '' ?>>
                  <?= e((string)$c['name']) ?> (<?= e((string)($c['gradeLevel'] ?? '')) ?>)
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div>
            <div class="flex items-center justify-between gap-2 mb-1">
              <label for="tka-student-filter" class="block text-[11px] font-semibold text-slate-500">Pilih Nama Siswa</label>
              <?php if ($isLockStudent): ?>
                <span class="inline-flex items-center gap-1 px-1.5 py-0.5 text-[10px] font-semibold bg-amber-50 text-amber-800 border border-amber-200 rounded-md">
                  <i data-lucide="lock" class="w-2.5 h-2.5"></i> Terkunci
                </span>
              <?php endif; ?>
            </div>
            <select id="tka-student-filter" onchange="tkaApplySearch()" <?= $isLockStudent ? 'disabled' : '' ?>
                    class="px-3 py-2 text-xs font-medium bg-white border border-slate-300 rounded-xl w-56 sm:w-72 focus:outline-none focus:ring-2 focus:ring-blue-500 disabled:bg-slate-100 disabled:text-slate-600 disabled:cursor-not-allowed">
              <?php if (!$isLockStudent): ?>
                <option value="ALL" <?= $initialSelectedStudentId === 'ALL' ? 'selected' : '' ?>>Semua Siswa (<?= count($classStudents) ?>)</option>
              <?php endif; ?>
              <?php foreach ($classStudents as $idx => $stu): ?>
                <option value="<?= e((string)$stu['id']) ?>" <?= $initialSelectedStudentId === (string)$stu['id'] ? 'selected' : '' ?>><?= ($idx + 1) ?>. <?= e((string)$stu['name']) ?> (<?= e((string)($stu['nis'] ?? '')) ?>)</option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>
      </form>
    </div>
  <?php endif; ?>

  <?php if (count($activeStudentsList) === 0): ?>
    <div class="bg-white border border-slate-200 rounded-xl p-3 text-center text-slate-500 text-sm">
      <?= $tkaSection === 'peringkat' ? 'Belum ada data peserta didik aktif pada tingkat kelas terpilih.' : 'Belum ada data peserta didik aktif pada kelas ini.' ?>
    </div>
  <?php elseif ($tkaSection === 'input'): ?>

    <!-- Subject / TKA Selector -->
    <div class="bg-white border border-slate-200 rounded-xl p-2.5 shadow-xs flex flex-col sm:flex-row sm:items-end sm:justify-between gap-3">
      <div class="w-full sm:max-w-md">
        <label for="tka-focus-select" class="block text-[11px] font-semibold uppercase tracking-wide text-slate-500 mb-1.5">
          Pilih Mata Pelajaran (Semester 1–5)
        </label>
        <select id="tka-focus-select" onchange="tkaRenderInputWorkspace()"
                class="w-full px-3.5 py-2 text-xs font-semibold bg-slate-50/80 text-slate-900 border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500 focus:bg-white">
          <?php foreach ($tkaSubjects as $sub): ?>
            <option value="<?= e($sub['key']) ?>"><?= e($sub['label']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="text-xs text-slate-500 sm:pb-2">
        Kelas <strong class="text-slate-800"><?= e((string)($currentClass['name'] ?? '-')) ?></strong> · <span class="font-mono font-semibold text-slate-800"><?= count($classStudents) ?></span> siswa aktif
      </div>
    </div>

    <!-- Input Table Container -->
    <div id="tka-input-workspace" class="bg-white border border-slate-200 rounded-xl shadow-xs overflow-hidden"></div>
  <?php elseif ($tkaSection === 'tka'): ?>

    <?php if ($isStudentRole): ?>
      <div class="bg-sky-50 border border-sky-200 rounded-xl px-4 py-3 flex items-center gap-2.5 text-xs text-sky-900">
        <i data-lucide="lock" class="w-4 h-4 text-sky-600 shrink-0"></i>
        <span>
          <strong>Hak Akses Portal Peserta Didik:</strong> Tombol pengelolaan <strong>Daftar Mata Pelajaran TKA (Mandiri)</strong> dikunci, sedangkan kolom <strong>Input Nilai TKA</strong> dan tombol <strong>Simpan Nilai</strong> tetap aktif untuk diisi.
        </span>
      </div>
    <?php endif; ?>

    <!-- TKA Subjects Management Toolbar -->
    <div class="bg-white border border-slate-200 rounded-xl p-2.5 shadow-xs">
      <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
          <div class="flex flex-wrap items-center gap-2">
            <h3 class="text-sm font-bold text-slate-900">Daftar Mata Pelajaran TKA (Mandiri)</h3>
            <?php if ($isSubjectMgmtLocked): ?>
              <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-amber-50 border border-amber-200 text-[10px] font-bold text-amber-800">
                <i data-lucide="lock" class="w-2.5 h-2.5"></i> Terkunci
              </span>
            <?php endif; ?>
          </div>
          <p class="text-xs text-slate-500 mt-0.5">
            Mata pelajaran TKA berdiri sendiri dan tidak terhubung ke menu Data Rapor / Mata Pelajaran Sekolah.
          </p>
        </div>
        <?php if (!$isSubjectMgmtLocked): ?>
          <button type="button" onclick="tkaOpenAddSubject()"
                  class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-semibold bg-sky-600 text-white hover:bg-sky-700 shadow-xs transition whitespace-nowrap cursor-pointer">
            <i data-lucide="plus" class="w-3.5 h-3.5"></i>
            Tambah Mata Pelajaran TKA
          </button>
        <?php else: ?>
          <button type="button" disabled title="Dikunci untuk Portal Peserta Didik"
                  class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-semibold bg-slate-100 text-slate-400 border border-slate-200 shadow-xs whitespace-nowrap cursor-not-allowed opacity-80">
            <i data-lucide="lock" class="w-3.5 h-3.5"></i>
            Tambah Mata Pelajaran TKA
          </button>
        <?php endif; ?>
      </div>
      <div id="tka-custom-subjects-bar" class="mt-3.5 flex flex-wrap items-center gap-2 pt-3 border-t border-slate-100"></div>
    </div>

    <!-- TKA Scores Workspace -->
    <div id="tka-scores-workspace" class="bg-white border border-slate-200 rounded-xl shadow-xs overflow-hidden"></div>

    <!-- Modal Add / Edit TKA Subject -->
    <div id="tka-subject-modal" class="hidden fixed inset-0 z-50 items-center justify-center bg-slate-900/50 p-2.5 backdrop-blur-xs">
      <div class="w-full max-w-md rounded-xl bg-white p-3.5 shadow-xl border border-slate-200">
        <h3 id="tka-subject-modal-title" class="text-base font-bold text-slate-900 mb-1">Tambah Mata Pelajaran TKA Baru</h3>
        <p class="text-xs text-slate-500 mb-4">Masukkan kode singkat dan nama mata pelajaran untuk tes kemampuan akademik.</p>
        <form onsubmit="tkaSaveSubjectForm(event)" class="space-y-2">
          <div>
            <label for="tka-subj-code" class="block text-xs font-semibold uppercase text-slate-600 mb-1">Kode Mata Pelajaran (mis. MAT, BIN, BIG)</label>
            <input type="text" id="tka-subj-code" required maxlength="10" oninput="this.value = this.value.toUpperCase()" placeholder="Contoh: MAT"
                   class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs font-mono font-bold uppercase text-slate-900 focus:border-sky-500 focus:outline-none">
          </div>
          <div>
            <label for="tka-subj-name" class="block text-xs font-semibold uppercase text-slate-600 mb-1">Nama Mata Pelajaran TKA</label>
            <input type="text" id="tka-subj-name" required placeholder="Contoh: Matematika Lanjutan"
                   class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs text-slate-900 focus:border-sky-500 focus:outline-none">
          </div>
          <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
            <button type="button" onclick="tkaCloseSubjectModal()" class="px-4 py-2 rounded-xl text-xs font-semibold text-slate-700 bg-slate-100 hover:bg-slate-200 transition cursor-pointer">Batal</button>
            <button type="submit" id="tka-subj-save-btn" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl text-xs font-semibold bg-sky-600 text-white hover:bg-sky-700 transition cursor-pointer">Simpan</button>
          </div>
        </form>
      </div>
    </div>

    <!-- Modal Confirm Delete TKA Subject -->
    <div id="tka-delete-modal" class="hidden fixed inset-0 z-50 items-center justify-center bg-slate-900/50 p-2.5 backdrop-blur-xs">
      <div class="w-full max-w-md rounded-xl bg-white p-3.5 shadow-xl border border-slate-200">
        <h3 class="text-base font-bold text-slate-900 mb-1.5">Hapus Mata Pelajaran TKA?</h3>
        <p id="tka-delete-modal-desc" class="text-xs text-slate-600 leading-relaxed mb-5"></p>
        <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
          <button type="button" onclick="tkaCloseDeleteModal()" class="px-4 py-2 rounded-xl text-xs font-semibold text-slate-700 bg-slate-100 hover:bg-slate-200 transition cursor-pointer">Batal</button>
          <button type="button" id="tka-delete-confirm-btn" onclick="tkaConfirmDeleteSubject()" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl text-xs font-semibold bg-rose-600 text-white hover:bg-rose-700 transition cursor-pointer">
            <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
            Ya, Hapus
          </button>
        </div>
      </div>
    </div>
  <?php elseif ($tkaSection === 'rekap'): ?>
    <!-- REKAP NILAI SEMESTER 1–5 & TKA (NEW COLORFUL DESIGN) -->
    <div id="tka-rekap-kpis" class="print:hidden grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3.5"></div>

    <div id="tka-rekap-bars" class="print:hidden bg-white rounded-xl border border-indigo-100 shadow-xs overflow-hidden tka-fade-up tka-stagger-2"></div>

    <div class="bg-white rounded-xl border border-indigo-200/80 shadow-sm overflow-hidden tka-fade-up tka-stagger-3">
      <div class="h-1.5 bg-gradient-to-r from-blue-500 via-indigo-500 via-fuchsia-500 to-emerald-500 print:hidden"></div>
      <div class="print:hidden px-3 py-2 border-b border-indigo-100 flex flex-col gap-3 bg-gradient-to-r from-blue-50/75 via-white to-violet-50/65">
        <div class="flex flex-wrap items-center justify-between gap-2">
          <div class="flex items-center gap-2.5 min-w-0">
            <span class="p-2 rounded-xl bg-gradient-to-br from-blue-600 to-indigo-600 text-white shadow-xs shrink-0">
              <i data-lucide="table-2" class="w-4 h-4"></i>
            </span>
            <div class="min-w-0">
              <h3 class="text-sm font-extrabold text-slate-900">
                Tabel Rekap Nilai — Semester 1–5 (<?= $tkaMapelCount ?> Mapel) &amp; TKA (MAT &amp; BIN)
              </h3>
              <p class="text-[11px] text-slate-600 mt-0.5">
                Kelas <?= e((string)($currentClass['name'] ?? '-')) ?> · <span id="tka-rekap-count" class="font-mono tabular-nums font-semibold"><?= count($classStudents) ?></span> siswa aktif<?= $isPakActiveForSelectedClass ? ' · Termasuk PAK' : '' ?>
              </p>
            </div>
          </div>
          <div class="flex items-center gap-1.5 text-[11px] text-slate-500 shrink-0">
            <span class="hidden sm:inline">Seret tabel atau geser:</span>
            <button type="button" onclick="tkaScrollRekap(-360)" title="Geser tabel ke kiri"
                    class="inline-flex items-center gap-0.5 rounded-lg border border-indigo-200 bg-white px-2 py-1 text-xs font-semibold text-indigo-800 hover:bg-indigo-50 transition cursor-pointer whitespace-nowrap">
              <i data-lucide="chevron-left" class="w-3.5 h-3.5"></i>
              <span class="hidden md:inline">Kiri</span>
            </button>
            <button type="button" onclick="tkaScrollRekap(360)" title="Geser tabel ke kanan"
                    class="inline-flex items-center gap-0.5 rounded-lg border border-indigo-200 bg-white px-2 py-1 text-xs font-semibold text-indigo-800 hover:bg-indigo-50 transition cursor-pointer whitespace-nowrap">
              <span class="hidden md:inline">Kanan</span>
              <i data-lucide="chevron-right" class="w-3.5 h-3.5"></i>
            </button>
          </div>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-3">
          <div class="inline-flex rounded-xl bg-indigo-100/70 p-1">
            <button type="button" id="tka-rekap-btn-full" onclick="tkaSetRekapMode('full')"
                    class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold rounded-lg transition whitespace-nowrap shrink-0 cursor-pointer bg-gradient-to-r from-blue-600 to-indigo-600 text-white shadow-xs">
              <i data-lucide="table-2" class="w-3.5 h-3.5"></i>
              Lengkap Sem 1–5 + TKA
            </button>
            <button type="button" id="tka-rekap-btn-summary" onclick="tkaSetRekapMode('summary')"
                    class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold rounded-lg transition whitespace-nowrap shrink-0 cursor-pointer text-indigo-900 hover:bg-white/70">
              <i data-lucide="bar-chart-3" class="w-3.5 h-3.5"></i>
              Ringkasan Mapel + TKA
            </button>
          </div>

          <div class="flex flex-wrap items-center gap-2 rounded-xl border border-indigo-200/80 bg-white px-3 py-1.5 text-xs shadow-2xs">
            <span class="font-semibold text-slate-700">Bobot Nilai Akhir:</span>
            <label class="inline-flex items-center gap-1 text-slate-700">
              <span class="font-medium text-blue-800">Rapor</span>
              <input type="number" id="tka-weight-rapor" min="0" max="100" step="1" value="60" <?= $isReadOnly ? 'disabled' : '' ?>
                     oninput="tkaUpdateWeights()"
                     class="w-14 px-1.5 py-0.5 text-center font-mono tabular-nums font-bold text-blue-900 bg-blue-50/60 border border-blue-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:bg-white disabled:bg-slate-100 disabled:text-slate-600 disabled:cursor-not-allowed">
              <span class="font-semibold text-slate-500">%</span>
            </label>
            <span class="text-slate-300">+</span>
            <label class="inline-flex items-center gap-1 text-slate-700">
              <span class="font-medium text-violet-800">TKA</span>
              <input type="number" id="tka-weight-tka" min="0" max="100" step="1" value="40" <?= $isReadOnly ? 'disabled' : '' ?>
                     oninput="tkaUpdateWeights()"
                     class="w-14 px-1.5 py-0.5 text-center font-mono tabular-nums font-bold text-violet-900 bg-violet-50/60 border border-violet-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-violet-500 focus:bg-white disabled:bg-slate-100 disabled:text-slate-600 disabled:cursor-not-allowed">
              <span class="font-semibold text-slate-500">%</span>
            </label>
            <span id="tka-weight-total-badge" class="font-mono tabular-nums text-[11px] font-bold text-emerald-700">= 100%</span>
            <?php if (!$isReadOnly): ?>
              <button type="button" id="tka-weight-reset-btn" onclick="tkaResetWeights()" class="hidden text-[11px] font-semibold text-indigo-700 hover:text-indigo-900 underline cursor-pointer whitespace-nowrap">
                Reset 60/40
              </button>
            <?php endif; ?>
          </div>
        </div>
      </div>

      <div class="hidden print:block p-2.5 border-b border-slate-300 text-center">
        <div class="text-base font-bold text-slate-900"><?= e((string)($stsSettings['schoolName'] ?? 'SEKOLAH')) ?></div>
        <div class="text-sm font-semibold text-slate-800 mt-0.5">REKAPITULASI ANALISIS NILAI SEMESTER 1–5 &amp; TKA (MAT &amp; BIN)</div>
        <div class="text-xs text-slate-600 mt-0.5">Kelas: <?= e((string)($currentClass['name'] ?? '-')) ?> · Tahun Ajaran <?= e((string)($currentClass['academicYear'] ?? '2026/2027')) ?></div>
      </div>
      <div id="tka-rekap-table-wrap" class="overflow-x-auto gradebook-scroll cursor-grab"></div>
    </div>
  <?php else: ?>
    <!-- PERINGKAT GLOBAL -->
    <div id="tka-global-kpis" class="print:hidden grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3.5"></div>
    <div id="tka-global-top3" class="print:hidden grid grid-cols-1 md:grid-cols-3 gap-2 tka-fade-up tka-stagger-2"></div>

    <div class="bg-white rounded-xl border border-teal-200/80 shadow-sm overflow-hidden tka-fade-up tka-stagger-3">
      <div class="h-1.5 bg-gradient-to-r from-teal-500 via-indigo-500 to-amber-500 print:hidden"></div>
      <div class="print:hidden px-3 py-2 border-b border-teal-100 flex flex-wrap items-center justify-between gap-3 bg-gradient-to-r from-teal-50/80 via-white to-amber-50/70">
        <div class="flex items-center gap-2.5">
          <span class="p-2 rounded-xl bg-gradient-to-br from-teal-500 to-indigo-600 text-white shadow-xs shrink-0">
            <i data-lucide="trophy" class="w-4 h-4"></i>
          </span>
          <div>
            <h3 class="text-sm font-extrabold text-slate-900">
              Tabel Peringkat Global (<?= $selectedGrade === '' ? 'Lintas Kelas' : 'Tingkat ' . e($selectedGrade) ?>)
            </h3>
            <p class="text-[11px] text-slate-600 mt-0.5">
              Rekap Nilai Semester 1–5 &amp; Nilai TKA lintas kelas pada tingkat terpilih.
              <span id="tka-global-scroll-hint" class="hidden ml-1 text-amber-700 font-semibold"></span>
            </p>
          </div>
        </div>
        <div class="flex flex-wrap items-center gap-2 rounded-xl border border-indigo-200/80 bg-white/95 px-3 py-2 text-xs shadow-2xs">
          <span class="font-bold text-slate-700">Bobot Nilai Akhir:</span>
          <label class="inline-flex items-center gap-1.5 text-slate-700">
            <span class="font-semibold text-teal-800">Rapor</span>
            <input type="number" id="tka-weight-rapor" min="0" max="100" step="1" value="60" <?= $isReadOnly ? 'disabled' : '' ?>
                   oninput="tkaUpdateWeights()"
                   class="w-14 px-1.5 py-0.5 text-center font-mono font-bold text-teal-950 bg-teal-50/70 border border-teal-300 rounded-lg focus:outline-none focus:border-teal-500 focus:bg-white disabled:bg-slate-100 disabled:text-slate-600 disabled:cursor-not-allowed">
            <span class="font-semibold text-slate-500">%</span>
          </label>
          <span class="text-slate-300 font-bold">+</span>
          <label class="inline-flex items-center gap-1.5 text-slate-700">
            <span class="font-semibold text-indigo-800">TKA</span>
            <input type="number" id="tka-weight-tka" min="0" max="100" step="1" value="40" <?= $isReadOnly ? 'disabled' : '' ?>
                   oninput="tkaUpdateWeights()"
                   class="w-14 px-1.5 py-0.5 text-center font-mono font-bold text-indigo-950 bg-indigo-50/70 border border-indigo-300 rounded-lg focus:outline-none focus:border-indigo-500 focus:bg-white disabled:bg-slate-100 disabled:text-slate-600 disabled:cursor-not-allowed">
            <span class="font-semibold text-slate-500">%</span>
          </label>
          <span id="tka-weight-total-badge" class="font-mono tabular-nums text-[11px] font-bold px-2 py-0.5 rounded-md border bg-emerald-50 text-emerald-700 border-emerald-200">= 100%</span>
          <?php if (!$isReadOnly): ?>
            <button type="button" id="tka-weight-reset-btn" onclick="tkaResetWeights()" class="hidden text-[11px] font-bold text-indigo-600 hover:text-indigo-800 underline cursor-pointer whitespace-nowrap">
              Reset 60/40
            </button>
          <?php endif; ?>
        </div>
      </div>

      <div class="hidden print:block p-2.5 border-b border-slate-300 text-center">
        <div class="text-base font-bold text-slate-900"><?= e((string)($stsSettings['schoolName'] ?? 'SEKOLAH')) ?></div>
        <div class="text-sm font-semibold text-slate-800 mt-0.5">PERINGKAT GLOBAL — ANALISIS NILAI SEMESTER 1–5 &amp; TKA</div>
        <div class="text-xs text-slate-600 mt-0.5">Cakupan: <?= $selectedGrade === '' ? 'Lintas Kelas' : 'Tingkat ' . e($selectedGrade) ?> (Lintas Kelas)</div>
      </div>

      <div id="tka-global-table-wrap" class="overflow-x-auto overflow-y-auto overscroll-contain portal-online-scroll max-h-[965px] print:max-h-none print:overflow-visible"></div>
    </div>
  <?php endif; ?>
</div>

<?php if ($tkaSection === 'input' && !$isReadOnly): ?>
<div id="tka-delete-all-modal" class="hidden fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-[1px] flex items-center justify-center p-2.5">
  <div class="bg-white rounded-xl border border-slate-200 shadow-2xl w-full max-w-md overflow-hidden">
    <div class="px-3 py-2 border-b border-rose-100 bg-rose-50/70 flex items-center justify-between gap-3">
      <div class="flex items-center gap-2.5">
        <div class="w-9 h-9 rounded-xl bg-rose-100 text-rose-700 flex items-center justify-center shrink-0">
          <i data-lucide="alert-triangle" class="w-5 h-5"></i>
        </div>
        <div>
          <h3 class="text-sm font-bold text-slate-900">Hapus Data Nilai TKA</h3>
          <p class="text-[11px] text-rose-700">Data yang dihapus dipindahkan ke Sampah dan dapat dipulihkan Admin.</p>
        </div>
      </div>
      <button type="button" onclick="tkaCloseDeleteAllModal()" class="text-slate-400 hover:text-slate-600 p-1 rounded-lg cursor-pointer">
        <i data-lucide="x" class="w-4 h-4"></i>
      </button>
    </div>

    <div class="p-3 space-y-2 text-xs text-slate-700">
      <p class="leading-relaxed">Pilih cakupan data nilai Semester 1–5 &amp; TKA yang ingin dihapus:</p>
      <label class="flex items-start gap-2.5 p-3 rounded-xl border border-rose-200 bg-rose-50/50 hover:bg-rose-50 cursor-pointer">
        <input type="radio" name="tkaDeleteAllScope" value="all" checked class="mt-0.5 accent-rose-600">
        <div>
          <div class="font-bold text-slate-900">Seluruh Data Semua Kelas</div>
          <div class="text-[11px] text-slate-600 mt-0.5">
            Menghapus seluruh catatan nilai tersimpan (<span id="tka-total-saved-count"><?= (int)$tkaTotalScoreCount ?></span> catatan) di semua kelas.
          </div>
        </div>
      </label>
      <?php if ($selectedClassId !== ''): ?>
        <label class="flex items-start gap-2.5 p-3 rounded-xl border border-slate-200 hover:bg-slate-50 cursor-pointer">
          <input type="radio" name="tkaDeleteAllScope" value="class" class="mt-0.5 accent-rose-600">
          <div>
            <div class="font-bold text-slate-900">Khusus Kelas <?= e((string)($currentClass['name'] ?? 'Terpilih')) ?> Saja</div>
            <div class="text-[11px] text-slate-600 mt-0.5">
              Hanya menghapus data nilai pada kelas yang sedang dipilih (<span id="tka-class-saved-count"><?= (int)$tkaClassScoreCount ?></span> catatan tersimpan).
            </div>
          </div>
        </label>
      <?php endif; ?>
    </div>

    <div class="px-3 py-2 bg-slate-50 border-t border-slate-100 flex items-center justify-end gap-2">
      <button type="button" id="tka-delete-all-cancel" onclick="tkaCloseDeleteAllModal()"
              class="px-3.5 py-2 text-xs font-semibold text-slate-600 bg-white hover:bg-slate-100 border border-slate-300 rounded-xl cursor-pointer">
        Batal
      </button>
      <button type="button" id="tka-delete-all-confirm" onclick="tkaConfirmDeleteAll()"
              class="inline-flex items-center gap-1.5 px-4 py-2 text-xs font-semibold text-white bg-rose-600 hover:bg-rose-700 rounded-xl shadow-xs cursor-pointer">
        <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
        <span id="tka-delete-all-confirm-label">Ya, Hapus Data</span>
      </button>
    </div>
  </div>
</div>
<?php endif; ?>

<script>
(function () {
  const TKA_SECTION = <?= json_encode($tkaSection, JSON_UNESCAPED_UNICODE) ?>;
  const IS_STUDENT_ROLE = <?= $isStudentRole ? 'true' : 'false' ?>;
  const IS_READ_ONLY = <?= $isReadOnly ? 'true' : 'false' ?>;
  const IS_SUBJECT_MGMT_LOCKED = <?= $isSubjectMgmtLocked ? 'true' : 'false' ?>;
  const CLASS_ID = <?= json_encode($selectedClassId, JSON_UNESCAPED_UNICODE) ?>;
  const CLASS_NAME = <?= json_encode((string)($currentClass['name'] ?? 'Kelas'), JSON_UNESCAPED_UNICODE) ?>;
  const SELECTED_GRADE = <?= json_encode($selectedGrade, JSON_UNESCAPED_UNICODE) ?>;
  const SCHOOL_NAME = <?= json_encode((string)($stsSettings['schoolName'] ?? 'Sekolah'), JSON_UNESCAPED_UNICODE) ?>;
  const SUBJECTS = <?= json_encode($tkaSubjects, JSON_UNESCAPED_UNICODE) ?>;
  const BASE_SUBJECTS = <?= json_encode($baseTkaSubjects, JSON_UNESCAPED_UNICODE) ?>;
  const ALL_SUBJECTS = <?= json_encode($allTkaSubjects, JSON_UNESCAPED_UNICODE) ?>;
  const PAK_CLASS_IDS = <?= json_encode($activePakClassIds, JSON_UNESCAPED_UNICODE) ?>;
  const IS_PAK_ACTIVE = <?= $isPakActiveForSelectedClass ? 'true' : 'false' ?>;
  const SEMS = [
    { key: 's1', label: 'S1', full: 'Sem 1' },
    { key: 's2', label: 'S2', full: 'Sem 2' },
    { key: 's3', label: 'S3', full: 'Sem 3' },
    { key: 's4', label: 'S4', full: 'Sem 4' },
    { key: 's5', label: 'S5', full: 'Sem 5' },
  ];
  const STUDENTS = <?= json_encode(array_map(static fn (array $s): array => [
      'id' => (string)$s['id'],
      'nis' => (string)($s['nis'] ?? ''),
      'nisn' => (string)($s['nisn'] ?? ''),
      'name' => (string)$s['name'],
      'classId' => (string)($s['classId'] ?? $selectedClassId),
      'className' => (string)($s['className'] ?? ($currentClass['name'] ?? '-')),
      'gradeLevel' => (string)($s['gradeLevel'] ?? ($currentClass['gradeLevel'] ?? '')),
  ], $activeStudentsList), JSON_UNESCAPED_UNICODE) ?>;
  let EXISTING_MAP = <?= json_encode($tkaScoreMap, JSON_UNESCAPED_UNICODE) ?>;
  let EXISTING_BY_STUDENT_MAP = <?= json_encode($tkaScoreByStudent, JSON_UNESCAPED_UNICODE) ?>;
  let tkaTotalSavedCount = <?= (int)$tkaTotalScoreCount ?>;
  let tkaClassSavedCount = <?= (int)$tkaClassScoreCount ?>;
  let CUSTOM_SUBJECTS = <?= json_encode($tkaCustomSubjects, JSON_UNESCAPED_UNICODE) ?>;
  let editingCustomSubjectId = null;
  let deletingCustomSubjectId = null;

  function emptySubjects() {
    const out = {};
    ALL_SUBJECTS.forEach(s => {
      out[s.key] = { s1: null, s2: null, s3: null, s4: null, s5: null };
    });
    return out;
  }

  function normNum(v) {
    if (v === null || v === undefined || String(v).trim() === '') return null;
    const n = Number(String(v).replace(',', '.'));
    if (!Number.isFinite(n)) return null;
    return Math.round(Math.max(0, Math.min(100, n)) * 100) / 100;
  }

  function avgArr(arr) {
    const valid = arr.filter(v => typeof v === 'number' && Number.isFinite(v));
    if (!valid.length) return null;
    return Math.round((valid.reduce((a, b) => a + b, 0) / valid.length) * 100) / 100;
  }

  function fmt(v, decimals) {
    if (v === null || v === undefined || !Number.isFinite(v)) return '—';
    if (typeof decimals === 'number') {
      return Number.isInteger(v) && decimals === 0 ? String(v) : v.toFixed(decimals);
    }
    return Number.isInteger(v) ? String(v) : v.toFixed(2);
  }

  function esc(str) {
    return String(str ?? '')
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;');
  }

  function colorCls(v) {
    if (v === null || v === undefined || !Number.isFinite(v)) return 'text-slate-300';
    if (v >= 90) return 'text-emerald-700 font-semibold';
    if (v >= 75) return 'text-slate-800';
    return 'text-rose-600 font-semibold';
  }

  const draft = {};
  STUDENTS.forEach(stu => {
    const stuClassId = stu.classId || CLASS_ID;
    const key = stuClassId + '__' + stu.id;
    const raw = EXISTING_MAP[key] || EXISTING_BY_STUDENT_MAP[stu.id] || {};
    const subs = emptySubjects();
    ALL_SUBJECTS.forEach(sub => {
      const src = (raw.subjects && raw.subjects[sub.key]) || {};
      SEMS.forEach(sem => {
        subs[sub.key][sem.key] = normNum(src[sem.key]);
      });
    });
    const customScores = {};
    if (raw.customScores && typeof raw.customScores === 'object') {
      Object.keys(raw.customScores).forEach(k => {
        customScores[k] = normNum(raw.customScores[k]);
      });
    }
    const tkaMatVal = normNum(raw.tkaMat ?? (raw.customScores && raw.customScores['tka-mat']));
    const tkaBinVal = normNum(raw.tkaBin ?? (raw.customScores && raw.customScores['tka-bin']));
    if (tkaMatVal !== null && customScores['tka-mat'] === undefined) {
      customScores['tka-mat'] = tkaMatVal;
    }
    if (tkaBinVal !== null && customScores['tka-bin'] === undefined) {
      customScores['tka-bin'] = tkaBinVal;
    }
    draft[stu.id] = {
      id: key,
      classId: stuClassId,
      studentId: stu.id,
      subjects: subs,
      tkaMat: tkaMatVal,
      tkaBin: tkaBinVal,
      customScores,
    };
  });

  let rekapMode = 'full';
  let selectedStudentId = <?= json_encode($initialSelectedStudentId, JSON_UNESCAPED_UNICODE) ?> || 'ALL';

  function getFilteredStudents() {
    if (!selectedStudentId || selectedStudentId === 'ALL') return STUDENTS;
    return STUDENTS.filter(s => s.id === selectedStudentId);
  }

  window.tkaApplySearch = function () {
    const sel = document.getElementById('tka-student-filter');
    selectedStudentId = sel ? sel.value : 'ALL';
    if (TKA_SECTION === 'input') {
      window.tkaRenderInputWorkspace();
    } else if (TKA_SECTION === 'tka') {
      window.tkaRenderTkaScoresWorkspace();
    } else if (TKA_SECTION === 'rekap') {
      tkaRenderRekap();
    } else {
      tkaRenderPeringkat();
    }
  };

  window.tkaUpdateSemCell = function (stuId, subKey, semKey, el) {
    if (IS_READ_ONLY) return;
    const val = normNum(el.value);
    draft[stuId].subjects[subKey][semKey] = val;
    window.tkaMarkUnsaved();
    const rowAvg = avgArr(SEMS.map(sm => draft[stuId].subjects[subKey][sm.key]));
    const avgEl = document.getElementById('tka-avg-' + stuId + '-' + subKey);
    if (avgEl) avgEl.textContent = fmt(rowAvg);

    const list = getFilteredStudents();
    const clsSemEl = document.getElementById('tka-cls-sem-' + semKey);
    if (clsSemEl) clsSemEl.textContent = fmt(avgArr(list.map(st => draft[st.id].subjects[subKey][semKey])));
    const clsSubEl = document.getElementById('tka-cls-sub-avg');
    if (clsSubEl) clsSubEl.textContent = fmt(avgArr(list.map(st => avgArr(SEMS.map(s => draft[st.id].subjects[subKey][s.key])))));
  };

  window.tkaUpdateCustomScore = function (stuId, subjectId, el) {
    if (IS_READ_ONLY) return;
    const val = normNum(el.value);
    if (!draft[stuId].customScores) draft[stuId].customScores = {};
    draft[stuId].customScores[subjectId] = val;
    if (subjectId === 'tka-mat') draft[stuId].tkaMat = val;
    if (subjectId === 'tka-bin') draft[stuId].tkaBin = val;
    window.tkaMarkUnsaved();

    const studentScores = CUSTOM_SUBJECTS.map(sub => draft[stuId].customScores[sub.id] ?? null);
    const avgEl = document.getElementById('tka-custom-avg-' + stuId);
    if (avgEl) avgEl.textContent = fmt(avgArr(studentScores));

    const list = getFilteredStudents();
    const colEl = document.getElementById('tka-cls-custom-' + subjectId);
    if (colEl) colEl.textContent = fmt(avgArr(list.map(s => (draft[s.id].customScores || {})[subjectId] ?? null)));
    const totalAvgEl = document.getElementById('tka-cls-custom-total');
    if (totalAvgEl) {
      totalAvgEl.textContent = fmt(avgArr(list.map(s => avgArr(CUSTOM_SUBJECTS.map(sub => (draft[s.id].customScores || {})[sub.id] ?? null)))));
    }
  };

  window.tkaRenderCustomSubjectsBar = function () {
    const bar = document.getElementById('tka-custom-subjects-bar');
    if (!bar) return;
    bar.innerHTML = CUSTOM_SUBJECTS.map((sub, idx) => `
      <div class="inline-flex items-center gap-2 rounded-xl border border-sky-200 bg-sky-50/70 px-3 py-1.5 text-xs text-sky-950 font-medium">
        <span class="font-mono font-bold bg-sky-200/80 px-1.5 py-0.5 rounded text-[10px]">${esc(sub.code || ('MAPEL ' + (idx + 1)))}</span>
        <span>${esc(sub.name)}</span>
        <div class="flex items-center gap-1 ml-1 pl-2 border-l border-sky-200">
          ${IS_SUBJECT_MGMT_LOCKED ? `
            <button type="button" disabled title="Dikunci untuk Portal Peserta Didik"
                    class="p-1 rounded text-slate-400 cursor-not-allowed opacity-55">
              <i data-lucide="pencil" class="w-3 h-3"></i>
            </button>
            <button type="button" disabled title="Dikunci untuk Portal Peserta Didik"
                    class="p-1 rounded text-slate-400 cursor-not-allowed opacity-55">
              <i data-lucide="trash-2" class="w-3 h-3"></i>
            </button>
          ` : `
            <button type="button" onclick="tkaOpenEditSubject('${esc(sub.id)}')" title="Edit Mata Pelajaran"
                    class="p-1 rounded hover:bg-sky-200/60 text-sky-700 transition cursor-pointer">
              <i data-lucide="pencil" class="w-3 h-3"></i>
            </button>
            <button type="button" onclick="tkaOpenDeleteModal('${esc(sub.id)}')" title="Hapus Mata Pelajaran"
                    class="p-1 rounded hover:bg-rose-200/70 text-rose-700 transition cursor-pointer">
              <i data-lucide="trash-2" class="w-3 h-3"></i>
            </button>
          `}
        </div>
      </div>
    `).join('');
    if (window.lucide && typeof window.lucide.createIcons === 'function') {
      window.lucide.createIcons();
    }
  };

  window.tkaOpenAddSubject = function () {
    if (IS_SUBJECT_MGMT_LOCKED) return;
    editingCustomSubjectId = null;
    document.getElementById('tka-subject-modal-title').textContent = 'Tambah Mata Pelajaran TKA Baru';
    document.getElementById('tka-subj-code').value = '';
    document.getElementById('tka-subj-name').value = '';
    const m = document.getElementById('tka-subject-modal');
    m.classList.remove('hidden');
    m.classList.add('flex');
  };

  window.tkaOpenEditSubject = function (subId) {
    if (IS_SUBJECT_MGMT_LOCKED) return;
    const sub = CUSTOM_SUBJECTS.find(s => s.id === subId);
    if (!sub) return;
    editingCustomSubjectId = sub.id;
    document.getElementById('tka-subject-modal-title').textContent = 'Edit Mata Pelajaran TKA';
    document.getElementById('tka-subj-code').value = sub.code;
    document.getElementById('tka-subj-name').value = sub.name;
    const m = document.getElementById('tka-subject-modal');
    m.classList.remove('hidden');
    m.classList.add('flex');
  };

  window.tkaCloseSubjectModal = function () {
    const m = document.getElementById('tka-subject-modal');
    if (m) {
      m.classList.add('hidden');
      m.classList.remove('flex');
    }
  };

  window.tkaSaveSubjectForm = async function (e) {
    e.preventDefault();
    if (IS_SUBJECT_MGMT_LOCKED) return;
    const code = (document.getElementById('tka-subj-code').value || '').trim().toUpperCase();
    const name = (document.getElementById('tka-subj-name').value || '').trim();
    if (!code || !name) {
      window.SKSD.toast('Kode dan Nama Mata Pelajaran TKA wajib diisi.', 'error');
      return;
    }
    const btn = document.getElementById('tka-subj-save-btn');
    if (btn) btn.disabled = true;
    try {
      let nextList = CUSTOM_SUBJECTS.slice();
      if (editingCustomSubjectId) {
        nextList = nextList.map(s => s.id === editingCustomSubjectId ? { id: s.id, code, name } : s);
      } else {
        nextList.push({ id: 'tka-' + Date.now().toString(36), code, name });
      }
      const res = await window.SKSD.post('tka_subjects_save', { subjects: nextList });
      CUSTOM_SUBJECTS = Array.isArray(res.subjects) ? res.subjects : nextList;
      window.tkaCloseSubjectModal();
      window.tkaRenderCustomSubjectsBar();
      window.tkaRenderTkaScoresWorkspace();
      window.SKSD.toast('Mata Pelajaran TKA "' + name + '" berhasil disimpan.', 'success');
    } catch (err) {
      window.SKSD.toast((err && err.message) || 'Gagal menyimpan mata pelajaran TKA.', 'error');
    } finally {
      if (btn) btn.disabled = false;
    }
  };

  window.tkaOpenDeleteModal = function (subId) {
    if (IS_SUBJECT_MGMT_LOCKED) return;
    if (CUSTOM_SUBJECTS.length <= 1) {
      window.SKSD.toast('Minimal harus ada 1 mata pelajaran TKA.', 'error');
      return;
    }
    const sub = CUSTOM_SUBJECTS.find(s => s.id === subId);
    if (!sub) return;
    deletingCustomSubjectId = sub.id;
    document.getElementById('tka-delete-modal-desc').innerHTML =
      'Mata pelajaran <span class="font-semibold text-slate-900">' + esc(sub.name) + ' (' + esc(sub.code) + ')</span> akan dihapus dari daftar. Nilai siswa untuk mata pelajaran ini juga akan dihapus.';
    const m = document.getElementById('tka-delete-modal');
    m.classList.remove('hidden');
    m.classList.add('flex');
  };

  window.tkaCloseDeleteModal = function () {
    deletingCustomSubjectId = null;
    const m = document.getElementById('tka-delete-modal');
    if (m) {
      m.classList.add('hidden');
      m.classList.remove('flex');
    }
  };

  window.tkaConfirmDeleteSubject = async function () {
    if (IS_SUBJECT_MGMT_LOCKED || !deletingCustomSubjectId) return;
    const targetSub = CUSTOM_SUBJECTS.find(s => s.id === deletingCustomSubjectId);
    const nextList = CUSTOM_SUBJECTS.filter(s => s.id !== deletingCustomSubjectId);
    if (nextList.length === 0) {
      window.SKSD.toast('Minimal harus ada 1 mata pelajaran TKA.', 'error');
      window.tkaCloseDeleteModal();
      return;
    }
    const btn = document.getElementById('tka-delete-confirm-btn');
    if (btn) btn.disabled = true;
    try {
      const res = await window.SKSD.post('tka_subjects_save', { subjects: nextList });
      CUSTOM_SUBJECTS = Array.isArray(res.subjects) ? res.subjects : nextList;
      Object.values(draft).forEach(rec => {
        if (rec.customScores) delete rec.customScores[deletingCustomSubjectId];
        if (deletingCustomSubjectId === 'tka-mat') rec.tkaMat = null;
        if (deletingCustomSubjectId === 'tka-bin') rec.tkaBin = null;
      });
      window.tkaCloseDeleteModal();
      window.tkaRenderCustomSubjectsBar();
      window.tkaRenderTkaScoresWorkspace();
      window.SKSD.toast('Mata pelajaran TKA "' + (targetSub ? targetSub.name : '') + '" berhasil dihapus.', 'success');
    } catch (err) {
      window.SKSD.toast((err && err.message) || 'Gagal menghapus mata pelajaran TKA.', 'error');
    } finally {
      if (btn) btn.disabled = false;
    }
  };

  window.tkaRenderTkaScoresWorkspace = function () {
    const wrap = document.getElementById('tka-scores-workspace');
    if (!wrap) return;
    const list = getFilteredStudents();
    const subjectHeaders = CUSTOM_SUBJECTS.map((sub, sidx) => `
      <th class="px-2 py-1.5 text-center w-36 ${sidx % 2 === 0 ? 'bg-sky-50 text-sky-900' : 'bg-emerald-50 text-emerald-900'}">
        <div>${esc(sub.name)}</div>
        <div class="text-[10px] opacity-75 font-mono">(${esc(sub.code)})</div>
      </th>
    `).join('');
    const rows = list.map((stu, idx) => {
      const rec = draft[stu.id];
      const cs = rec.customScores || {};
      const studentScores = CUSTOM_SUBJECTS.map(sub => cs[sub.id] ?? null);
      const avgTka = avgArr(studentScores);
      const scoreCells = CUSTOM_SUBJECTS.map(sub => `
        <td class="px-2 py-1.5 text-center bg-slate-50/20">
          <input type="number" step="0.01" min="0" max="100" ${IS_READ_ONLY ? 'disabled' : ''}
                 value="${cs[sub.id] ?? ''}"
                 oninput="tkaUpdateCustomScore('${esc(stu.id)}','${esc(sub.id)}',this)"
                 placeholder="0–100"
                 class="w-24 px-2 py-1 text-xs font-mono font-semibold text-center border border-slate-200 rounded-lg bg-white focus:outline-none focus:ring-2 focus:ring-sky-500 disabled:bg-slate-100 disabled:text-slate-600 disabled:cursor-not-allowed">
        </td>
      `).join('');
      return `
        <tr class="hover:bg-slate-50/80 border-b border-slate-100">
          <td class="px-3 py-2 text-xs text-slate-500 font-mono text-center">${idx + 1}</td>
          <td class="px-3 py-2 text-xs text-slate-600 font-mono whitespace-nowrap">${esc(stu.nis)}</td>
          <td class="px-3 py-2 text-xs text-slate-600 font-mono whitespace-nowrap">${esc(stu.nisn || '—')}</td>
          <td class="px-3 py-2 text-xs font-semibold text-slate-900">${esc(stu.name)}</td>
          ${scoreCells}
          <td id="tka-custom-avg-${esc(stu.id)}" class="px-3 py-2 text-xs font-mono font-bold text-center text-indigo-700 bg-indigo-50/40">${fmt(avgTka)}</td>
        </tr>
      `;
    }).join('');
    const footerCols = CUSTOM_SUBJECTS.map(sub => {
      const colAvg = avgArr(list.map(s => (draft[s.id].customScores || {})[sub.id] ?? null));
      return `<td id="tka-cls-custom-${esc(sub.id)}" class="px-2 py-1.5 text-center font-mono bg-sky-50/60 text-sky-900">${fmt(colAvg)}</td>`;
    }).join('');
    const totalAvg = avgArr(list.map(s => avgArr(CUSTOM_SUBJECTS.map(sub => (draft[s.id].customScores || {})[sub.id] ?? null))));
    wrap.innerHTML = `
      <div class="px-4 py-3 bg-gradient-to-r from-sky-50 to-emerald-50 border-b border-slate-200 flex items-center justify-between">
        <span class="text-xs font-bold text-slate-800">Input Nilai TKA — ${esc(CLASS_NAME)} (${list.length} siswa)</span>
        <span class="text-[11px] text-slate-500">Rentang nilai 0 – 100 (kosongkan jika belum ada nilai)</span>
      </div>
      <div class="overflow-x-auto gradebook-scroll">
        <table class="w-full text-left border-collapse">
          <thead>
            <tr class="bg-slate-100/90 border-b border-slate-200 text-[11px] font-bold text-slate-700 uppercase tracking-wider">
              <th class="px-2 py-1.5 text-center w-10">No</th>
              <th class="px-2 py-1.5 w-24">NIS</th>
              <th class="px-2 py-1.5 w-28">NISN</th>
              <th class="px-2 py-1.5 min-w-[200px]">Nama Peserta Didik</th>
              ${subjectHeaders}
              <th class="px-2 py-1.5 text-center bg-indigo-50 text-indigo-900 w-32">Rata² TKA</th>
            </tr>
          </thead>
          <tbody>${rows || '<tr><td colspan="' + (5 + CUSTOM_SUBJECTS.length) + '" class="p-8 text-center text-xs text-slate-500">Tidak ada siswa yang cocok dengan pencarian.</td></tr>'}</tbody>
          ${list.length ? `
            <tfoot>
              <tr class="border-t-2 border-slate-200 bg-slate-50 font-bold text-xs text-slate-800">
                <td colspan="4" class="px-2 py-1.5 text-right">Rata-rata Kelas</td>
                ${footerCols}
                <td id="tka-cls-custom-total" class="px-2 py-1.5 text-center font-mono bg-indigo-100/70 text-indigo-950">${fmt(totalAvg)}</td>
              </tr>
            </tfoot>
          ` : ''}
        </table>
      </div>
    `;
  };

  window.tkaRenderInputWorkspace = function () {
    const wrap = document.getElementById('tka-input-workspace');
    if (!wrap) return;
    const focus = document.getElementById('tka-focus-select')?.value || 'matematika';
    const list = getFilteredStudents();
    {
      const subMeta = SUBJECTS.find(s => s.key === focus) || SUBJECTS[0];
      const rows = list.map((stu, idx) => {
        const rec = draft[stu.id];
        const semObj = rec.subjects[subMeta.key];
        const avgSub = avgArr(SEMS.map(s => semObj[s.key]));
        const semCells = SEMS.map(s => `
          <td class="px-2 py-1.5 text-center">
            <input type="number" step="0.01" min="0" max="100" ${IS_READ_ONLY ? 'disabled' : ''}
                   value="${semObj[s.key] ?? ''}"
                   oninput="tkaUpdateSemCell('${esc(stu.id)}','${esc(subMeta.key)}','${s.key}',this)"
                   class="w-16 px-2 py-1 text-xs font-mono text-center border border-slate-300 rounded-lg bg-white focus:outline-none focus:ring-2 focus:ring-blue-500 disabled:bg-slate-100 disabled:text-slate-600 disabled:cursor-not-allowed">
          </td>
        `).join('');
        return `
          <tr class="hover:bg-slate-50/80 border-b border-slate-100">
            <td class="px-3 py-2 text-xs text-slate-500 font-mono text-center">${idx + 1}</td>
            <td class="px-3 py-2 text-xs text-slate-600 font-mono whitespace-nowrap">${esc(stu.nis)}</td>
            <td class="px-3 py-2 text-xs text-slate-600 font-mono whitespace-nowrap">${esc(stu.nisn || '—')}</td>
            <td class="px-3 py-2 text-xs font-semibold text-slate-900">${esc(stu.name)}</td>
            ${semCells}
            <td id="tka-avg-${esc(stu.id)}-${esc(subMeta.key)}" class="px-3 py-2 text-xs font-mono font-bold text-center text-indigo-700 bg-indigo-50/40">${fmt(avgSub)}</td>
          </tr>
        `;
      }).join('');
      const clsSemCells = SEMS.map(s => `<td id="tka-cls-sem-${s.key}" class="px-2 py-2.5 text-center font-mono">${fmt(avgArr(list.map(st => draft[st.id].subjects[subMeta.key][s.key])))}</td>`).join('');
      const clsSubAvg = avgArr(list.map(st => avgArr(SEMS.map(s => draft[st.id].subjects[subMeta.key][s.key]))));
      wrap.innerHTML = `
        <div class="px-4 py-3 ${subMeta.bg} border-b border-slate-200 flex items-center justify-between">
          <span class="text-xs font-bold ${subMeta.text}">Input Nilai Semester 1–5 — ${esc(subMeta.label)} (${esc(CLASS_NAME)})</span>
          <span class="text-[11px] text-slate-600">Skala 0 – 100 · Rata-rata dihitung otomatis</span>
        </div>
        <div class="overflow-x-auto gradebook-scroll">
          <table class="w-full text-left border-collapse">
            <thead>
              <tr class="bg-slate-100/90 border-b border-slate-200 text-[11px] font-bold text-slate-700 uppercase tracking-wider">
                <th class="px-2 py-1.5 text-center w-10">No</th>
                <th class="px-2 py-1.5 w-24">NIS</th>
                <th class="px-2 py-1.5 w-28">NISN</th>
                <th class="px-2 py-1.5 min-w-[180px]">Nama Peserta Didik</th>
                ${SEMS.map(s => `<th class="px-2 py-2.5 text-center">${s.full}</th>`).join('')}
                <th class="px-2 py-1.5 text-center bg-indigo-50 text-indigo-900">Rata²</th>
              </tr>
            </thead>
            <tbody>${rows || '<tr><td colspan="10" class="p-8 text-center text-xs text-slate-500">Tidak ada siswa yang cocok dengan pencarian.</td></tr>'}</tbody>
            ${list.length ? `
              <tfoot>
                <tr class="border-t-2 border-slate-200 bg-slate-50 font-bold text-xs text-slate-800">
                  <td colspan="4" class="px-2 py-1.5 text-right">Rata-rata Kelas</td>
                  ${clsSemCells}
                  <td id="tka-cls-sub-avg" class="px-2 py-1.5 text-center font-mono bg-indigo-100/70 text-indigo-950">${fmt(clsSubAvg)}</td>
                </tr>
              </tfoot>
            ` : ''}
          </table>
        </div>
      `;
    }
  };

  window.tkaMarkUnsaved = function () {
    const badge = document.getElementById('tka-save-status-badge');
    if (badge) {
      badge.className = 'inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-semibold bg-amber-100 text-amber-800 border border-amber-300 shadow-xs';
      badge.innerHTML = '<span class="w-2 h-2 rounded-full bg-amber-500 animate-pulse"></span> Data Belum Tersimpan';
    }
  };

  window.tkaMarkSaved = function () {
    const badge = document.getElementById('tka-save-status-badge');
    if (badge) {
      badge.className = 'inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-semibold bg-emerald-100 text-emerald-800 border border-emerald-300 shadow-xs';
      badge.innerHTML = '<span class="w-2 h-2 rounded-full bg-emerald-500"></span> Tersimpan';
    }
  };

  window.tkaSaveAll = async function () {
    if (IS_READ_ONLY) return;
    const btn = document.getElementById('tka-save-btn');
    const lbl = document.getElementById('tka-save-btn-label');
    if (btn) btn.disabled = true;
    if (lbl) lbl.textContent = 'Menyimpan...';
    try {
      const records = Object.values(draft);
      await window.SKSD.post('tka_scores_save_bulk', { records });
      window.tkaMarkSaved();
      window.SKSD.toast('Nilai Semester 1–5 & TKA berhasil disimpan untuk ' + records.length + ' siswa.', 'success');
    } catch (err) {
      window.SKSD.toast((err && err.message) || 'Gagal menyimpan nilai TKA.', 'error');
    } finally {
      if (btn) btn.disabled = false;
      if (lbl) lbl.textContent = 'Simpan Nilai';
    }
  };

  window.tkaDownloadTemplate = function () {
    if (IS_READ_ONLY) return;
    if (typeof window.XLSX === 'undefined') {
      window.SKSD.toast('Pustaka Excel belum termuat. Periksa koneksi internet.', 'error');
      return;
    }
    const headers = ['NIS', 'NISN', 'Nama Siswa'];
    SUBJECTS.forEach(sub => {
      SEMS.forEach(sem => headers.push(sub.code + ' ' + sem.label));
    });
    headers.push('TKA MAT', 'TKA BIN');

    const rows = STUDENTS.map(stu => {
      const rec = draft[stu.id];
      const r = [stu.nis, stu.nisn || '', stu.name];
      SUBJECTS.forEach(sub => {
        SEMS.forEach(sem => {
          const val = rec.subjects[sub.key][sem.key];
          r.push(val === null ? '' : val);
        });
      });
      r.push(rec.tkaMat === null ? '' : rec.tkaMat);
      r.push(rec.tkaBin === null ? '' : rec.tkaBin);
      return r;
    });

    const ws = window.XLSX.utils.aoa_to_sheet([headers, ...rows]);
    const wb = window.XLSX.utils.book_new();
    window.XLSX.utils.book_append_sheet(wb, ws, 'Template Nilai TKA');
    window.XLSX.writeFile(wb, 'Template_Nilai_TKA_' + CLASS_NAME.replace(/\s+/g, '_') + '.xlsx');
  };

  window.tkaOpenDeleteAllModal = function () {
    if (IS_READ_ONLY || TKA_SECTION !== 'input') return;
    const modal = document.getElementById('tka-delete-all-modal');
    if (!modal) return;
    const allRadio = modal.querySelector('input[name="tkaDeleteAllScope"][value="all"]');
    if (allRadio) allRadio.checked = true;
    const totalEl = document.getElementById('tka-total-saved-count');
    if (totalEl) totalEl.textContent = String(tkaTotalSavedCount);
    const clsEl = document.getElementById('tka-class-saved-count');
    if (clsEl) clsEl.textContent = String(tkaClassSavedCount);
    modal.classList.remove('hidden');
    if (window.lucide && typeof window.lucide.createIcons === 'function') {
      window.lucide.createIcons();
    }
  };

  window.tkaCloseDeleteAllModal = function () {
    const modal = document.getElementById('tka-delete-all-modal');
    if (modal) modal.classList.add('hidden');
  };

  window.tkaConfirmDeleteAll = async function () {
    if (IS_READ_ONLY || TKA_SECTION !== 'input') return;
    const modal = document.getElementById('tka-delete-all-modal');
    const selectedRadio = modal ? modal.querySelector('input[name="tkaDeleteAllScope"]:checked') : null;
    const scope = selectedRadio ? selectedRadio.value : 'all';
    const targetClassId = scope === 'class' ? CLASS_ID : '';

    const btn = document.getElementById('tka-delete-all-confirm');
    const cancelBtn = document.getElementById('tka-delete-all-cancel');
    const lbl = document.getElementById('tka-delete-all-confirm-label');
    if (btn) btn.disabled = true;
    if (cancelBtn) cancelBtn.disabled = true;
    if (lbl) lbl.textContent = 'Menghapus...';

    try {
      const res = await window.SKSD.post('tka_scores_delete_all', { classId: targetClassId });
      const deletedCount = Number(res && res.deletedCount ? res.deletedCount : 0);

      if (scope === 'all') {
        EXISTING_MAP = {};
        EXISTING_BY_STUDENT_MAP = {};
        tkaTotalSavedCount = 0;
        tkaClassSavedCount = 0;
      } else {
        Object.keys(EXISTING_MAP).forEach(k => {
          if (k.indexOf(CLASS_ID + '__') === 0) {
            delete EXISTING_MAP[k];
          }
        });
        STUDENTS.forEach(stu => {
          if ((stu.classId || CLASS_ID) === CLASS_ID) {
            delete EXISTING_BY_STUDENT_MAP[stu.id];
          }
        });
        tkaTotalSavedCount = Math.max(0, tkaTotalSavedCount - deletedCount);
        tkaClassSavedCount = 0;
      }

      STUDENTS.forEach(stu => {
        const stuClassId = stu.classId || CLASS_ID;
        if (scope === 'all' || stuClassId === CLASS_ID) {
          draft[stu.id] = {
            id: stuClassId + '__' + stu.id,
            classId: stuClassId,
            studentId: stu.id,
            subjects: emptySubjects(),
            tkaMat: null,
            tkaBin: null,
            customScores: {},
          };
        }
      });

      window.tkaCloseDeleteAllModal();
      window.tkaRenderInputWorkspace();
      window.tkaMarkSaved();
      window.SKSD.toast(
        deletedCount > 0
          ? 'Berhasil menghapus ' + deletedCount + ' data nilai' + (scope === 'class' ? ' kelas ' + CLASS_NAME : ' di semua kelas') + '.'
          : 'Data nilai berhasil dibersihkan.',
        'success'
      );
    } catch (err) {
      window.SKSD.toast((err && err.message) || 'Gagal menghapus data nilai TKA.', 'error');
    } finally {
      if (btn) btn.disabled = false;
      if (cancelBtn) cancelBtn.disabled = false;
      if (lbl) lbl.textContent = 'Ya, Hapus Data';
    }
  };

  window.tkaImportExcel = async function (input) {
    const file = input.files && input.files[0];
    input.value = '';
    if (IS_READ_ONLY || !file || typeof window.XLSX === 'undefined') return;
    try {
      const buf = await file.arrayBuffer();
      const wb = window.XLSX.read(buf, { type: 'array' });
      const ws = wb.Sheets[wb.SheetNames[0]];
      const rows = window.XLSX.utils.sheet_to_json(ws, { header: 1, defval: '' });
      if (!Array.isArray(rows) || rows.length < 2) {
        window.SKSD.toast('File Excel tidak memiliki baris data yang valid.', 'error');
        return;
      }

      const normalizeHeader = s => String(s ?? '').toLowerCase().replace(/[^a-z0-9]/g, '');
      const row0 = (rows[0] || []).map(v => String(v ?? '').trim());
      const row1 = (rows[1] || []).map(v => String(v ?? '').trim());

      const isSubHeaderToken = normStr =>
        ['s1', 's2', 's3', 's4', 's5', 'tkamat', 'tkabin', 'mat', 'bin', 'rata2'].includes(normStr);
      const isFlatHeaderToken = normStr =>
        /^(mat|bin|big|ipa|ips|pkn|ppkn|pai|pak)s[1-5]$/.test(normStr) ||
        normStr.endsWith('s1') ||
        normStr.endsWith('s2') ||
        normStr.endsWith('s3') ||
        normStr.endsWith('s4') ||
        normStr.endsWith('s5');

      const row1SubMatches = row1.filter(cell => isSubHeaderToken(normalizeHeader(cell))).length;
      const row0FlatMatches = row0.filter(cell => isFlatHeaderToken(normalizeHeader(cell))).length;
      const isTwoRowHeader = rows.length >= 3 && row1SubMatches >= 2 && row0FlatMatches === 0;
      const dataStartRow = isTwoRowHeader ? 2 : 1;

      if (rows.length <= dataStartRow) {
        window.SKSD.toast('File Excel tidak memiliki baris data siswa.', 'error');
        return;
      }

      const resolvedGroups = [];
      let lastGroup = '';
      const totalCols = Math.max(row0.length, row1.length);
      for (let c = 0; c < totalCols; c++) {
        if (isTwoRowHeader) {
          if (row0[c]) lastGroup = row0[c];
          resolvedGroups[c] = lastGroup;
        } else {
          resolvedGroups[c] = row0[c] || '';
        }
      }

      const matchSubjectKey = groupStr => {
        const g = normalizeHeader(groupStr);
        if (!g) return null;
        if (g.includes('matematika') || g === 'mat' || g.startsWith('mats')) return 'matematika';
        if (g.includes('indonesia') || g === 'bin' || g.startsWith('bins')) return 'bahasa_indonesia';
        if (g.includes('inggris') || g === 'big' || g.startsWith('bigs')) return 'bahasa_inggris';
        if (g.includes('alam') || g === 'ipa' || g.startsWith('ipas')) return 'ipa';
        if (g.includes('sosial') || g === 'ips' || g.startsWith('ipss')) return 'ips';
        if (g.includes('pancasila') || g.includes('ppkn') || g === 'pkn' || g.startsWith('pkns') || g.startsWith('ppkns')) return 'ppkn';
        if (g.includes('kristen') || g === 'pak' || g.startsWith('paks')) {
          return IS_PAK_ACTIVE ? 'pak' : null;
        }
        if (g.includes('agama') || g.includes('pekerti') || g === 'pai' || g.startsWith('pais')) return 'agama';
        return null;
      };

      const nisMap = {};
      const nisnMap = {};
      const nameMap = {};
      STUDENTS.forEach(stu => {
        if (stu.nis) nisMap[stu.nis.trim().toLowerCase()] = stu;
        if (stu.nisn) nisnMap[stu.nisn.trim().toLowerCase()] = stu;
        if (stu.name) nameMap[stu.name.trim().toLowerCase()] = stu;
      });

      const nisColIdx = row0.findIndex(h => normalizeHeader(h) === 'nis');
      const nisnColIdx = row0.findIndex(h => normalizeHeader(h) === 'nisn');
      const nameColIdx = row0.findIndex(h => normalizeHeader(h).includes('nama'));
      const resolvedNisIdx = nisColIdx >= 0 ? nisColIdx : (isTwoRowHeader ? 1 : 0);
      const resolvedNisnIdx = nisnColIdx >= 0 ? nisnColIdx : -1;
      const resolvedNameIdx = nameColIdx >= 0 ? nameColIdx : (resolvedNisnIdx >= 0 ? resolvedNisnIdx + 1 : resolvedNisIdx + 1);
      const dataStartCol = Math.max(resolvedNisIdx, resolvedNisnIdx, resolvedNameIdx) + 1;

      const colTargets = [];
      let hasAnySubjectCol = false;
      let hasTkaMatCol = false;
      let hasTkaBinCol = false;

      for (let c = dataStartCol; c < totalCols; c++) {
        const rawHdr = row0[c] || '';
        const normHdr = normalizeHeader(rawHdr);
        const subLabel = isTwoRowHeader ? normalizeHeader(row1[c] || '') : normHdr;
        const grpLabel = resolvedGroups[c] || '';
        const normGrp = normalizeHeader(grpLabel);

        if (
          subLabel === 'tkamat' ||
          normHdr === 'tkamat' ||
          (isTwoRowHeader && grpLabel.toLowerCase().includes('tka') && subLabel === 'mat')
        ) {
          colTargets[c] = { type: 'tkaMat' };
          hasTkaMatCol = true;
          continue;
        }
        if (
          subLabel === 'tkabin' ||
          normHdr === 'tkabin' ||
          (isTwoRowHeader && grpLabel.toLowerCase().includes('tka') && subLabel === 'bin')
        ) {
          colTargets[c] = { type: 'tkaBin' };
          hasTkaBinCol = true;
          continue;
        }

        const matchedCustom = CUSTOM_SUBJECTS.find(cs => {
          const codeN = normalizeHeader(cs.code || '');
          const nameN = normalizeHeader(cs.name || '');
          return (codeN && (normHdr === codeN || subLabel === codeN)) || (nameN && (normHdr === nameN || subLabel === nameN));
        });
        if (matchedCustom && (TKA_SECTION === 'tka' || normGrp.includes('tka'))) {
          colTargets[c] = { type: 'custom', subjectId: matchedCustom.id };
          continue;
        }

        if (isTwoRowHeader) {
          const subjectKey = matchSubjectKey(grpLabel);
          if (subjectKey && ['s1', 's2', 's3', 's4', 's5'].includes(subLabel)) {
            colTargets[c] = { type: 'subjectSem', subjectKey, semKey: subLabel };
            hasAnySubjectCol = true;
            continue;
          }
        } else {
          const semMatch = normHdr.match(/^(.+?)(s[1-5])$/);
          if (semMatch) {
            const subjectKey = matchSubjectKey(semMatch[1]);
            if (subjectKey) {
              colTargets[c] = { type: 'subjectSem', subjectKey, semKey: semMatch[2] };
              hasAnySubjectCol = true;
              continue;
            }
          }
        }
        colTargets[c] = null;
      }

      let matched = 0;
      const importedRecords = [];

      for (let r = dataStartRow; r < rows.length; r++) {
        const row = rows[r];
        if (!row || row.every(cell => String(cell ?? '').trim() === '')) continue;
        const nis = String(row[resolvedNisIdx] ?? '').trim().toLowerCase();
        const nisn = resolvedNisnIdx >= 0 ? String(row[resolvedNisnIdx] ?? '').trim().toLowerCase() : '';
        const name = String(row[resolvedNameIdx] ?? '').trim().toLowerCase();
        const stu = (nis && nisMap[nis]) || (nisn && nisnMap[nisn]) || (name && nameMap[name]);
        if (!stu) continue;

        const rec = draft[stu.id];
        if (!rec) continue;

        if (TKA_SECTION === 'input' && hasAnySubjectCol && !IS_STUDENT_ROLE) {
          rec.subjects = emptySubjects();
        }
        if (hasTkaMatCol) {
          rec.tkaMat = null;
          if (!rec.customScores) rec.customScores = {};
          rec.customScores['tka-mat'] = null;
        }
        if (hasTkaBinCol) {
          rec.tkaBin = null;
          if (!rec.customScores) rec.customScores = {};
          rec.customScores['tka-bin'] = null;
        }

        for (let c = dataStartCol; c < Math.min(row.length, colTargets.length); c++) {
          const target = colTargets[c];
          if (!target) continue;
          const val = normNum(row[c]);
          if (target.type === 'tkaMat') {
            rec.tkaMat = val;
            if (!rec.customScores) rec.customScores = {};
            rec.customScores['tka-mat'] = val;
          } else if (target.type === 'tkaBin') {
            rec.tkaBin = val;
            if (!rec.customScores) rec.customScores = {};
            rec.customScores['tka-bin'] = val;
          } else if (target.type === 'custom') {
            if (!rec.customScores) rec.customScores = {};
            rec.customScores[target.subjectId] = val;
            if (target.subjectId === 'tka-mat') rec.tkaMat = val;
            if (target.subjectId === 'tka-bin') rec.tkaBin = val;
          } else if (target.type === 'subjectSem' && !(IS_STUDENT_ROLE && TKA_SECTION === 'tka')) {
            if (!rec.subjects[target.subjectKey]) rec.subjects[target.subjectKey] = { s1: null, s2: null, s3: null, s4: null, s5: null };
            rec.subjects[target.subjectKey][target.semKey] = val;
          }
        }

        importedRecords.push(rec);
        matched++;
      }

      if (matched === 0) {
        window.SKSD.toast('Tidak ada siswa yang cocok dengan NIS/Nama pada file Excel. Gunakan template terbaru.', 'error');
        return;
      }

      if (TKA_SECTION === 'tka') {
        window.tkaRenderTkaScoresWorkspace();
      } else {
        window.tkaRenderInputWorkspace();
      }

      try {
        await window.SKSD.post('tka_scores_save_bulk', { records: importedRecords });
        importedRecords.forEach(r => {
          const key = (r.classId || CLASS_ID) + '__' + r.studentId;
          if (!EXISTING_MAP[key]) {
            tkaTotalSavedCount++;
            if ((r.classId || CLASS_ID) === CLASS_ID) tkaClassSavedCount++;
          }
          EXISTING_MAP[key] = r;
          EXISTING_BY_STUDENT_MAP[r.studentId] = r;
        });
        window.tkaMarkSaved();
        window.SKSD.toast('Berhasil mengimpor & menimpa data nilai ' + matched + ' siswa dari Excel ke database.', 'success');
      } catch (saveErr) {
        window.tkaMarkUnsaved();
        window.SKSD.toast(
          'Data ' + matched + ' siswa berhasil dimuat ke tabel, tetapi gagal langsung tersimpan (' +
            ((saveErr && saveErr.message) || 'kesalahan jaringan') +
            '). Klik "Simpan Nilai" untuk mencoba lagi.',
          'error'
        );
      }
    } catch (err) {
      window.SKSD.toast('Gagal membaca berkas Excel: ' + ((err && err.message) || 'Format tidak valid'), 'error');
    }
  };

  // --- WEIGHTED PERCENTAGE STATE (DEFAULT 60% RAPOR / 40% TKA) ---
  let raporWeight = 60;
  let tkaWeight = 40;
  try {
    const savedWeights = window.localStorage.getItem('sksd_tka_weights');
    if (savedWeights) {
      const p = JSON.parse(savedWeights);
      if (typeof p?.rapor === 'number' && Number.isFinite(p.rapor)) {
        raporWeight = Math.max(0, Math.min(100, p.rapor));
      }
      if (typeof p?.tka === 'number' && Number.isFinite(p.tka)) {
        tkaWeight = Math.max(0, Math.min(100, p.tka));
      }
    }
  } catch (e) {}

  function syncWeightInputsUI() {
    const inpR = document.getElementById('tka-weight-rapor');
    const inpT = document.getElementById('tka-weight-tka');
    const badge = document.getElementById('tka-weight-total-badge');
    const resetBtn = document.getElementById('tka-weight-reset-btn');
    if (inpR && document.activeElement !== inpR) inpR.value = String(raporWeight);
    if (inpT && document.activeElement !== inpT) inpT.value = String(tkaWeight);
    const total = Math.round((raporWeight + tkaWeight) * 100) / 100;
    if (badge) {
      badge.textContent = '= ' + total + '%';
      badge.className = 'font-mono tabular-nums text-[11px] font-bold ' +
        (total === 100 ? 'text-emerald-700' : 'text-amber-700');
    }
    if (resetBtn) {
      resetBtn.classList.toggle('hidden', raporWeight === 60 && tkaWeight === 40);
    }
  }

  window.tkaUpdateWeights = function () {
    if (IS_READ_ONLY) return;
    const inpR = document.getElementById('tka-weight-rapor');
    const inpT = document.getElementById('tka-weight-tka');
    const rVal = inpR ? normNum(inpR.value) : 60;
    const tVal = inpT ? normNum(inpT.value) : 40;
    raporWeight = rVal === null ? 0 : rVal;
    tkaWeight = tVal === null ? 0 : tVal;
    try {
      window.localStorage.setItem('sksd_tka_weights', JSON.stringify({ rapor: raporWeight, tka: tkaWeight }));
    } catch (e) {}
    syncWeightInputsUI();
    if (TKA_SECTION === 'peringkat') {
      tkaRenderPeringkat();
    } else {
      tkaRenderRekap();
    }
  };

  window.tkaResetWeights = function () {
    if (IS_READ_ONLY) return;
    raporWeight = 60;
    tkaWeight = 40;
    try {
      window.localStorage.setItem('sksd_tka_weights', JSON.stringify({ rapor: 60, tka: 40 }));
    } catch (e) {}
    syncWeightInputsUI();
    if (TKA_SECTION === 'peringkat') {
      tkaRenderPeringkat();
    } else {
      tkaRenderRekap();
    }
  };

  // --- REKAP CALCULATIONS ---
  function computeRekapData() {
    const computed = STUDENTS.map(stu => {
      const rec = draft[stu.id];
      const subAvgs = {};
      const validSubAvgs = [];
      SUBJECTS.forEach(sub => {
        const a = avgArr(SEMS.map(s => rec.subjects[sub.key][s.key]));
        subAvgs[sub.key] = a;
        if (a !== null) validSubAvgs.push(a);
      });
      const raporAvg = avgArr(validSubAvgs);
      const tkaAvg = avgArr([rec.tkaMat, rec.tkaBin]);
      const raporWeighted = raporAvg !== null ? Math.round((raporAvg * (raporWeight / 100)) * 100) / 100 : null;
      const tkaWeighted = tkaAvg !== null ? Math.round((tkaAvg * (tkaWeight / 100)) * 100) / 100 : null;
      const finalAvg = (raporWeighted !== null || tkaWeighted !== null)
        ? Math.round((((raporWeighted ?? 0) + (tkaWeighted ?? 0))) * 100) / 100
        : null;
      return { stu, rec, subAvgs, raporAvg, tkaAvg, raporWeighted, tkaWeighted, finalAvg, rank: null };
    });

    const ranked = computed
      .filter(r => r.finalAvg !== null)
      .slice()
      .sort((a, b) => (b.finalAvg || 0) - (a.finalAvg || 0));
    ranked.forEach((item, i) => {
      item.rank = i + 1;
    });
    return computed;
  }

  window.tkaSetRekapMode = function (mode) {
    rekapMode = mode === 'summary' ? 'summary' : 'full';
    const bF = document.getElementById('tka-rekap-btn-full');
    const bS = document.getElementById('tka-rekap-btn-summary');
    const activeCls = 'inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold rounded-lg transition whitespace-nowrap shrink-0 cursor-pointer bg-gradient-to-r from-blue-600 to-indigo-600 text-white shadow-xs';
    const idleCls = 'inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold rounded-lg transition whitespace-nowrap shrink-0 cursor-pointer text-indigo-900 hover:bg-white/70';
    if (bF && bS) {
      bF.className = rekapMode === 'full' ? activeCls : idleCls;
      bS.className = rekapMode === 'summary' ? activeCls : idleCls;
    }
    tkaRenderRekap();
  };

  function rankTextCls(rank) {
    if (rank === 1) return 'text-amber-600 font-extrabold';
    if (rank === 2) return 'text-slate-600 font-extrabold';
    if (rank === 3) return 'text-orange-700 font-extrabold';
    return 'text-slate-700 font-bold';
  }

  function tkaRenderRekap() {
    syncWeightInputsUI();
    const allComputed = computeRekapData();
    const visible = (!selectedStudentId || selectedStudentId === 'ALL')
      ? allComputed
      : allComputed.filter(r => r.stu.id === selectedStudentId);

    const cntEl = document.getElementById('tka-rekap-count');
    if (cntEl) cntEl.textContent = String(visible.length);

    const heroMeta = document.getElementById('tka-rekap-hero-meta');
    if (heroMeta) {
      heroMeta.innerHTML = `
        <span>Kelas ${esc(CLASS_NAME)}</span>
        <span aria-hidden="true">·</span>
        <span class="font-mono tabular-nums">${visible.length} siswa</span>
        <span aria-hidden="true">·</span>
        <span class="font-mono tabular-nums">${SUBJECTS.length} mapel${IS_PAK_ACTIVE ? ' (+PAK)' : ''}</span>
        <span aria-hidden="true">·</span>
        <span class="font-mono tabular-nums">Bobot Rapor ${raporWeight}% / TKA ${tkaWeight}%</span>
      `;
    }

    const avgRaporCls = avgArr(visible.map(r => r.raporAvg));
    const matVals = visible.map(r => r.rec.tkaMat).filter(v => typeof v === 'number' && Number.isFinite(v));
    const binVals = visible.map(r => r.rec.tkaBin).filter(v => typeof v === 'number' && Number.isFinite(v));
    const avgTkaMat = avgArr(matVals);
    const avgTkaBin = avgArr(binVals);
    const avgTkaCls = avgArr(visible.map(r => r.tkaAvg));
    const avgFinalCls = avgArr(visible.map(r => r.finalAvg));
    const filledCount = allComputed.filter(r => r.raporAvg !== null || r.tkaAvg !== null).length;

    const kpiWrap = document.getElementById('tka-rekap-kpis');
    if (kpiWrap) {
      kpiWrap.innerHTML = `
        <div class="bg-gradient-to-br from-sky-50 via-cyan-50/80 to-blue-100/70 rounded-xl border border-sky-200/90 shadow-xs overflow-hidden tka-fade-up tka-stagger-1">
          <div class="h-1 bg-gradient-to-r from-sky-500 to-cyan-500"></div>
          <div class="p-2.5 flex items-start justify-between gap-2">
            <div class="min-w-0">
              <div class="text-[11px] font-bold tracking-wide text-sky-800">Peserta Didik Terdata</div>
              <div class="mt-1 flex items-baseline gap-2">
                <span class="text-lg sm:text-xl font-extrabold font-mono tabular-nums text-slate-900">${visible.length}</span>
                <span class="text-xs font-medium text-sky-800/80">${filledCount} terisi nilai</span>
              </div>
            </div>
            <span class="w-9 h-9 rounded-xl bg-gradient-to-br from-sky-500 to-cyan-600 text-white flex items-center justify-center shrink-0 shadow-xs">
              <i data-lucide="users" class="w-4 h-4"></i>
            </span>
          </div>
        </div>
        <div class="bg-gradient-to-br from-blue-50 via-indigo-50/80 to-violet-100/60 rounded-xl border border-blue-200/90 shadow-xs overflow-hidden tka-fade-up tka-stagger-2">
          <div class="h-1 bg-gradient-to-r from-blue-600 to-indigo-500"></div>
          <div class="p-2.5 flex items-start justify-between gap-2">
            <div class="min-w-0">
              <div class="text-[11px] font-bold tracking-wide text-blue-800">Rata-rata Rapor (Sem 1–5)</div>
              <div class="mt-1 flex items-baseline gap-2">
                <span class="text-lg sm:text-xl font-extrabold font-mono tabular-nums text-blue-950">${fmt(avgRaporCls)}</span>
                <span class="text-xs font-medium text-blue-800/80">${SUBJECTS.length} mapel${IS_PAK_ACTIVE ? ' (+PAK)' : ''}</span>
              </div>
            </div>
            <span class="w-9 h-9 rounded-xl bg-gradient-to-br from-blue-600 to-indigo-600 text-white flex items-center justify-center shrink-0 shadow-xs">
              <i data-lucide="book-open" class="w-4 h-4"></i>
            </span>
          </div>
        </div>
        <div class="bg-gradient-to-br from-violet-50 via-purple-50/75 to-fuchsia-100/60 rounded-xl border border-violet-200/90 shadow-xs overflow-hidden tka-fade-up tka-stagger-3">
          <div class="h-1 bg-gradient-to-r from-violet-500 to-fuchsia-500"></div>
          <div class="p-2.5 flex items-start justify-between gap-2">
            <div class="min-w-0">
              <div class="text-[11px] font-bold tracking-wide text-violet-800">Rata-rata TKA (MAT &amp; BIN)</div>
              <div class="mt-1 flex items-baseline gap-2">
                <span class="text-lg sm:text-xl font-extrabold font-mono tabular-nums text-violet-950">${fmt(avgTkaCls)}</span>
              </div>
              <div class="text-[11px] font-mono tabular-nums text-violet-800/85 mt-0.5 truncate">MAT ${fmt(avgTkaMat, 1)} · BIN ${fmt(avgTkaBin, 1)}</div>
            </div>
            <span class="w-9 h-9 rounded-xl bg-gradient-to-br from-violet-500 to-fuchsia-600 text-white flex items-center justify-center shrink-0 shadow-xs">
              <i data-lucide="award" class="w-4 h-4"></i>
            </span>
          </div>
        </div>
        <div class="bg-gradient-to-br from-emerald-50 via-teal-50/80 to-cyan-100/60 rounded-xl border border-emerald-200/90 shadow-xs overflow-hidden tka-fade-up tka-stagger-4">
          <div class="h-1 bg-gradient-to-r from-emerald-500 to-teal-500"></div>
          <div class="p-2.5 flex items-start justify-between gap-2">
            <div class="min-w-0">
              <div class="text-[11px] font-bold tracking-wide text-emerald-800">Rata-rata Nilai Akhir</div>
              <div class="mt-1 flex items-baseline gap-2">
                <span class="text-lg sm:text-xl font-extrabold font-mono tabular-nums text-emerald-950">${fmt(avgFinalCls)}</span>
              </div>
              <div class="text-[11px] font-mono tabular-nums text-emerald-800/85 mt-0.5">Rapor ${raporWeight}% + TKA ${tkaWeight}%</div>
            </div>
            <span class="w-9 h-9 rounded-xl bg-gradient-to-br from-emerald-500 to-teal-600 text-white flex items-center justify-center shrink-0 shadow-xs">
              <i data-lucide="trending-up" class="w-4 h-4"></i>
            </span>
          </div>
        </div>
      `;
    }

    const barsWrap = document.getElementById('tka-rekap-bars');
    if (barsWrap) {
      if (visible.length === 0) {
        barsWrap.classList.add('hidden');
        barsWrap.innerHTML = '';
      } else {
        barsWrap.classList.remove('hidden');
        const palette = {
          matematika: { bar: 'from-sky-500 to-blue-600', text: 'text-sky-800' },
          bahasa_indonesia: { bar: 'from-emerald-500 to-teal-600', text: 'text-emerald-800' },
          bahasa_inggris: { bar: 'from-violet-500 to-purple-600', text: 'text-violet-800' },
          ipa: { bar: 'from-teal-500 to-cyan-600', text: 'text-teal-800' },
          ips: { bar: 'from-amber-500 to-orange-500', text: 'text-amber-800' },
          ppkn: { bar: 'from-rose-500 to-pink-600', text: 'text-rose-800' },
          agama: { bar: 'from-indigo-500 to-blue-600', text: 'text-indigo-800' },
          pak: { bar: 'from-cyan-500 to-sky-600', text: 'text-cyan-800' },
        };
        const matMin = matVals.length ? Math.min(...matVals) : null;
        const matMax = matVals.length ? Math.max(...matVals) : null;
        const binMin = binVals.length ? Math.min(...binVals) : null;
        const binMax = binVals.length ? Math.max(...binVals) : null;
        const barItems = SUBJECTS.map(sub => ({
          label: sub.short || sub.label,
          val: avgArr(visible.map(r => r.subAvgs[sub.key])),
          bar: (palette[sub.key] && palette[sub.key].bar) || 'from-indigo-500 to-violet-600',
          text: (palette[sub.key] && palette[sub.key].text) || 'text-indigo-800',
        })).concat([
          { label: 'TKA MAT', val: avgTkaMat, bar: 'from-blue-600 to-indigo-600', text: 'text-indigo-900' },
          { label: 'TKA BIN', val: avgTkaBin, bar: 'from-emerald-500 to-green-600', text: 'text-emerald-900' },
        ]);
        barsWrap.innerHTML = `
          <div class="h-1 bg-gradient-to-r from-sky-500 via-violet-500 to-emerald-500"></div>
          <div class="px-3 py-2 border-b border-slate-100 bg-gradient-to-r from-sky-50/60 via-white to-emerald-50/60 flex flex-wrap items-center justify-between gap-2">
            <div>
              <h3 class="text-sm font-bold text-slate-900">Ringkasan Capaian per Mata Pelajaran</h3>
              <p class="text-xs text-slate-500 mt-0.5">Rata-rata kelas Semester 1–5 dan hasil Tes Kemampuan Akademik (skala 0–100)</p>
            </div>
            <div class="text-[11px] font-mono tabular-nums text-slate-600">
              MAT ${fmt(matMin, 0)}–${fmt(matMax, 0)} · BIN ${fmt(binMin, 0)}–${fmt(binMax, 0)}
            </div>
          </div>
          <div class="p-2.5 sm:p-3 grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-x-6 gap-y-3">
            ${barItems.map(item => {
              const pct = item.val !== null ? Math.max(4, Math.min(100, item.val)) : 0;
              return `
                <div class="space-y-1">
                  <div class="flex items-center justify-between text-xs gap-2">
                    <span class="font-semibold truncate ${item.text}">${esc(item.label)}</span>
                    <span class="font-mono tabular-nums font-bold text-slate-900 shrink-0">${fmt(item.val, 1)}</span>
                  </div>
                  <div class="h-2 w-full rounded-full bg-slate-100 overflow-hidden">
                    <div class="h-full rounded-full bg-gradient-to-r ${item.bar} tka-bar-grow" style="width:${pct}%"></div>
                  </div>
                </div>
              `;
            }).join('')}
          </div>
        `;
      }
    }

    const wrap = document.getElementById('tka-rekap-table-wrap');
    if (!wrap) return;

    if (visible.length === 0) {
      wrap.innerHTML = `<div class="p-3 text-center text-sm text-slate-500">Belum ada data siswa yang sesuai dengan filter.</div>`;
      if (window.lucide && typeof window.lucide.createIcons === 'function') window.lucide.createIcons();
      return;
    }

    if (rekapMode === 'full') {
      const groupHeaders = SUBJECTS.map(sub =>
        `<th colspan="6" class="px-2 py-2 text-center border-b border-r border-slate-200 ${sub.bg} ${sub.text} whitespace-nowrap">${esc(sub.label)}</th>`
      ).join('') + `<th colspan="3" class="px-2 py-2 text-center border-b border-r border-indigo-200 bg-indigo-100 text-indigo-950 whitespace-nowrap">TKA</th>`;

      const subHeaders = SUBJECTS.map(sub =>
        SEMS.map(s => `<th class="px-1.5 py-1.5 text-center border-b border-r border-slate-200 ${sub.subBg} text-slate-700">${s.label}</th>`).join('') +
        `<th class="px-1.5 py-1.5 text-center border-b border-r border-slate-300 ${sub.bg} ${sub.text} font-bold">Rata²</th>`
      ).join('') + `
        <th class="px-2 py-1.5 text-center border-b border-r border-indigo-200 bg-indigo-50 text-indigo-900 font-bold">MAT</th>
        <th class="px-2 py-1.5 text-center border-b border-r border-indigo-200 bg-indigo-50 text-indigo-900 font-bold">BIN</th>
        <th class="px-2 py-1.5 text-center border-b border-r border-slate-300 bg-indigo-100/80 text-indigo-950 font-bold">Rata²</th>
      `;

      const bodyRows = visible.map((row, idx) => {
        const subCells = SUBJECTS.map(sub => {
          const semObj = row.rec.subjects[sub.key];
          return SEMS.map(s => `<td class="px-1.5 py-1.5 text-center font-mono tabular-nums text-[11px] border-r border-slate-100 ${colorCls(semObj[s.key])}">${fmt(semObj[s.key], 0)}</td>`).join('') +
            `<td class="px-1.5 py-1.5 text-center font-mono tabular-nums text-[11px] font-bold ${sub.subBg} border-r border-slate-200 ${colorCls(row.subAvgs[sub.key])}">${fmt(row.subAvgs[sub.key], 1)}</td>`;
        }).join('');

        return `
          <tr class="border-b border-slate-100 ${idx % 2 === 1 ? 'bg-slate-50/40' : 'bg-white'} hover:bg-indigo-50/35 transition">
            <td class="px-2 py-1.5 text-center font-mono tabular-nums text-[11px] text-slate-500 border-r border-slate-200 w-9">${idx + 1}</td>
            <td class="px-2 py-1.5 font-mono tabular-nums text-[11px] text-slate-600 border-r border-slate-200 w-20 whitespace-nowrap">${esc(row.stu.nis)}</td>
            <td class="px-2 py-1.5 font-mono tabular-nums text-[11px] text-slate-600 border-r border-slate-200 min-w-[100px] whitespace-nowrap">${esc(row.stu.nisn || '—')}</td>
            <td class="px-2.5 py-1.5 text-xs font-semibold text-slate-900 border-r border-slate-300 min-w-[170px] whitespace-nowrap">${esc(row.stu.name)}</td>
            ${subCells}
            <td class="px-2 py-1.5 text-center font-mono tabular-nums text-[11px] font-bold bg-indigo-50/35 border-r border-indigo-100 ${colorCls(row.rec.tkaMat)}">${fmt(row.rec.tkaMat, 1)}</td>
            <td class="px-2 py-1.5 text-center font-mono tabular-nums text-[11px] font-bold bg-indigo-50/35 border-r border-indigo-100 ${colorCls(row.rec.tkaBin)}">${fmt(row.rec.tkaBin, 1)}</td>
            <td class="px-2 py-1.5 text-center font-mono tabular-nums text-[11px] font-bold bg-indigo-50/65 border-r border-slate-200 ${colorCls(row.tkaAvg)}">${fmt(row.tkaAvg, 1)}</td>
            <td class="px-2 py-1.5 text-center font-mono tabular-nums text-[11px] font-bold bg-blue-50/45 border-r border-slate-200 text-blue-900">${fmt(row.raporAvg, 2)}</td>
            <td class="px-2 py-1.5 text-center font-mono tabular-nums text-[11px] font-semibold bg-amber-50/40 border-r border-amber-100 text-amber-950">${fmt(row.raporWeighted, 2)}</td>
            <td class="px-2 py-1.5 text-center font-mono tabular-nums text-[11px] font-semibold bg-amber-50/40 border-r border-slate-200 text-amber-950">${fmt(row.tkaWeighted, 2)}</td>
            <td class="px-2 py-1.5 text-center font-mono tabular-nums text-xs font-extrabold bg-emerald-50/55 border-r border-slate-200 text-emerald-950">${fmt(row.finalAvg, 2)}</td>
            <td class="px-2 py-1.5 text-center font-mono tabular-nums text-[11px] ${rankTextCls(row.rank)}">${row.rank !== null ? row.rank : '—'}</td>
          </tr>
        `;
      }).join('');

      const footerCells = SUBJECTS.map(sub => {
        const sAvgs = SEMS.map(s => `<td class="px-1.5 py-2 text-center font-mono tabular-nums text-[11px] font-semibold text-slate-700 border-r border-slate-200">${fmt(avgArr(visible.map(r => r.rec.subjects[sub.key][s.key])), 1)}</td>`).join('');
        return sAvgs + `<td class="px-1.5 py-2 text-center font-mono tabular-nums text-[11px] font-bold ${sub.bg} ${sub.text} border-r border-slate-300">${fmt(avgArr(visible.map(r => r.subAvgs[sub.key])), 1)}</td>`;
      }).join('');

      wrap.innerHTML = `
        <table class="w-full border-collapse text-left tka-print-table">
          <thead>
            <tr class="text-[11px] font-bold">
              <th rowspan="2" class="bg-slate-100 px-2 py-2.5 text-center border-b border-r border-slate-200 text-slate-700 w-9">No</th>
              <th rowspan="2" class="bg-slate-100 px-2 py-2.5 border-b border-r border-slate-200 text-slate-700 w-20 whitespace-nowrap">NIS</th>
              <th rowspan="2" class="bg-slate-100 px-2 py-2.5 border-b border-r border-slate-200 text-slate-700 min-w-[100px] whitespace-nowrap">NISN</th>
              <th rowspan="2" class="bg-slate-100 px-2 py-1.5 border-b border-r border-slate-300 text-slate-800 min-w-[170px]">Nama Peserta Didik</th>
              ${groupHeaders}
              <th rowspan="2" class="px-2 py-2 text-center border-b border-r border-slate-200 bg-blue-50 text-blue-950 whitespace-nowrap">Rata²<br>Rapor</th>
              <th colspan="2" class="px-2 py-2 text-center border-b border-r border-slate-300 bg-amber-100/80 text-amber-950 whitespace-nowrap">Persentase Nilai Akhir</th>
              <th rowspan="2" class="px-2.5 py-2 text-center border-b border-r border-indigo-700 bg-gradient-to-b from-blue-700 to-indigo-800 text-white whitespace-nowrap">Nilai<br>Akhir</th>
              <th rowspan="2" class="px-2.5 py-2 text-center border-b border-slate-200 bg-gradient-to-b from-indigo-700 to-violet-800 text-white whitespace-nowrap">Rank</th>
            </tr>
            <tr class="text-[10px] font-semibold">
              ${subHeaders}
              <th class="px-2 py-1.5 text-center border-b border-r border-amber-200 bg-amber-50 text-amber-950 whitespace-nowrap">Rapor (${raporWeight}%)</th>
              <th class="px-2 py-1.5 text-center border-b border-r border-slate-300 bg-amber-50 text-amber-950 whitespace-nowrap">TKA (${tkaWeight}%)</th>
            </tr>
          </thead>
          <tbody>${bodyRows}</tbody>
          <tfoot>
            <tr class="bg-slate-100 border-t-2 border-indigo-200 font-bold">
              <td colspan="4" class="bg-slate-100 px-2 py-1.5 text-xs text-right text-slate-800 border-r border-slate-300">Rata-rata Kelas</td>
              ${footerCells}
              <td class="px-2 py-2.5 text-center font-mono tabular-nums text-[11px] bg-indigo-100/70 text-indigo-950 border-r border-indigo-200">${fmt(avgTkaMat, 1)}</td>
              <td class="px-2 py-2.5 text-center font-mono tabular-nums text-[11px] bg-indigo-100/70 text-indigo-950 border-r border-indigo-200">${fmt(avgTkaBin, 1)}</td>
              <td class="px-2 py-2.5 text-center font-mono tabular-nums text-[11px] bg-indigo-100 text-indigo-950 border-r border-slate-300">${fmt(avgTkaCls, 1)}</td>
              <td class="px-2 py-2.5 text-center font-mono tabular-nums text-[11px] bg-blue-100/80 text-blue-950 border-r border-slate-200">${fmt(avgRaporCls, 2)}</td>
              <td class="px-2 py-2.5 text-center font-mono tabular-nums text-[11px] bg-amber-100/75 text-amber-950 border-r border-amber-200">${fmt(avgArr(visible.map(r => r.raporWeighted)), 2)}</td>
              <td class="px-2 py-2.5 text-center font-mono tabular-nums text-[11px] bg-amber-100/75 text-amber-950 border-r border-slate-300">${fmt(avgArr(visible.map(r => r.tkaWeighted)), 2)}</td>
              <td class="px-2 py-2.5 text-center font-mono tabular-nums text-xs bg-emerald-100 text-emerald-950 border-r border-slate-200">${fmt(avgFinalCls, 2)}</td>
              <td class="px-2 py-2.5 text-center text-[11px] text-slate-500">—</td>
            </tr>
          </tfoot>
        </table>
      `;
    } else {
      const bodyRows = visible.map((row, idx) => {
        const subCells = SUBJECTS.map(sub =>
          `<td class="px-2 py-1.5 text-center font-mono tabular-nums text-xs border-r border-slate-100 ${colorCls(row.subAvgs[sub.key])}">${fmt(row.subAvgs[sub.key], 1)}</td>`
        ).join('');
        return `
          <tr class="border-b border-slate-100 ${idx % 2 === 1 ? 'bg-slate-50/40' : 'bg-white'} hover:bg-indigo-50/35 transition">
            <td class="px-2 py-1.5 text-center font-mono tabular-nums text-xs text-slate-500 border-r border-slate-100">${idx + 1}</td>
            <td class="px-2 py-1.5 font-mono tabular-nums text-xs text-slate-600 border-r border-slate-100 whitespace-nowrap">${esc(row.stu.nis)}</td>
            <td class="px-2 py-1.5 font-mono tabular-nums text-xs text-slate-600 border-r border-slate-100 whitespace-nowrap">${esc(row.stu.nisn || '—')}</td>
            <td class="px-2 py-1.5 text-xs font-semibold text-slate-900 border-r border-slate-200 whitespace-nowrap">${esc(row.stu.name)}</td>
            ${subCells}
            <td class="px-2 py-1.5 text-center font-mono tabular-nums text-xs font-bold bg-blue-50/45 border-r border-slate-200 text-blue-900">${fmt(row.raporAvg, 2)}</td>
            <td class="px-2 py-1.5 text-center font-mono tabular-nums text-xs font-bold bg-indigo-50/35 border-r border-indigo-100 ${colorCls(row.rec.tkaMat)}">${fmt(row.rec.tkaMat, 1)}</td>
            <td class="px-2 py-1.5 text-center font-mono tabular-nums text-xs font-bold bg-indigo-50/35 border-r border-indigo-100 ${colorCls(row.rec.tkaBin)}">${fmt(row.rec.tkaBin, 1)}</td>
            <td class="px-2 py-1.5 text-center font-mono tabular-nums text-xs font-bold bg-indigo-50/65 border-r border-slate-200 text-indigo-950">${fmt(row.tkaAvg, 2)}</td>
            <td class="px-2 py-1.5 text-center font-mono tabular-nums text-xs font-semibold bg-amber-50/40 border-r border-amber-100 text-amber-950">${fmt(row.raporWeighted, 2)}</td>
            <td class="px-2 py-1.5 text-center font-mono tabular-nums text-xs font-semibold bg-amber-50/40 border-r border-slate-200 text-amber-950">${fmt(row.tkaWeighted, 2)}</td>
            <td class="px-2 py-1.5 text-center font-mono tabular-nums text-xs font-extrabold bg-emerald-50/55 border-r border-slate-200 text-emerald-950">${fmt(row.finalAvg, 2)}</td>
            <td class="px-2 py-1.5 text-center font-mono tabular-nums text-xs ${rankTextCls(row.rank)}">${row.rank !== null ? row.rank : '—'}</td>
          </tr>
        `;
      }).join('');

      const footerSubCells = SUBJECTS.map(sub =>
        `<td class="px-2 py-1.5 text-center font-mono tabular-nums text-xs font-bold ${sub.bg} ${sub.text} border-r border-slate-200">${fmt(avgArr(visible.map(r => r.subAvgs[sub.key])), 1)}</td>`
      ).join('');

      wrap.innerHTML = `
        <table class="w-full border-collapse text-left tka-print-table">
          <thead>
            <tr class="text-[11px] font-bold">
              <th rowspan="2" class="bg-slate-100 px-2 py-1.5 text-center border-b border-r border-slate-200 text-slate-700 w-10">No</th>
              <th rowspan="2" class="bg-slate-100 px-2 py-1.5 border-b border-r border-slate-200 text-slate-700 w-24 whitespace-nowrap">NIS</th>
              <th rowspan="2" class="bg-slate-100 px-2 py-1.5 border-b border-r border-slate-200 text-slate-700 w-28 whitespace-nowrap">NISN</th>
              <th rowspan="2" class="bg-slate-100 px-2 py-1.5 border-b border-r border-slate-300 text-slate-800 min-w-[190px]">Nama Peserta Didik</th>
              <th colspan="${SUBJECTS.length}" class="px-3 py-2 text-center border-b border-r border-slate-300 bg-blue-50 text-blue-950">Rata-rata Semester 1–5 (${SUBJECTS.length} Mata Pelajaran)</th>
              <th rowspan="2" class="px-2.5 py-2 text-center border-b border-r border-slate-300 bg-blue-100/80 text-blue-950 whitespace-nowrap">Rata²<br>Rapor</th>
              <th colspan="3" class="px-2.5 py-2 text-center border-b border-r border-slate-300 bg-indigo-100 text-indigo-950">Nilai TKA</th>
              <th colspan="2" class="px-2.5 py-2 text-center border-b border-r border-slate-300 bg-amber-100/80 text-amber-950 whitespace-nowrap">Persentase Nilai Akhir</th>
              <th rowspan="2" class="px-2.5 py-2 text-center border-b border-r border-indigo-700 bg-gradient-to-b from-blue-700 to-indigo-800 text-white whitespace-nowrap">Nilai<br>Akhir</th>
              <th rowspan="2" class="px-2.5 py-2 text-center border-b border-slate-200 bg-gradient-to-b from-indigo-700 to-violet-800 text-white whitespace-nowrap">Rank</th>
            </tr>
            <tr class="text-[10px] font-semibold">
              ${SUBJECTS.map(s => `<th class="px-2.5 py-2 text-center border-b border-r border-slate-200 ${s.subBg} text-slate-800 whitespace-nowrap">${esc(s.short)}</th>`).join('')}
              <th class="px-2.5 py-2 text-center border-b border-r border-indigo-200 bg-indigo-50 text-indigo-900">MAT</th>
              <th class="px-2.5 py-2 text-center border-b border-r border-indigo-200 bg-indigo-50 text-indigo-900">BIN</th>
              <th class="px-2.5 py-2 text-center border-b border-r border-slate-300 bg-indigo-100/80 text-indigo-950 whitespace-nowrap">Rata² TKA</th>
              <th class="px-2.5 py-2 text-center border-b border-r border-amber-200 bg-amber-50 text-amber-950 whitespace-nowrap">Rapor (${raporWeight}%)</th>
              <th class="px-2.5 py-2 text-center border-b border-r border-slate-300 bg-amber-50 text-amber-950 whitespace-nowrap">TKA (${tkaWeight}%)</th>
            </tr>
          </thead>
          <tbody>${bodyRows}</tbody>
          <tfoot>
            <tr class="bg-slate-100 border-t-2 border-indigo-200 font-bold">
              <td colspan="4" class="px-2 py-1.5 text-xs text-right text-slate-800 border-r border-slate-300">Rata-rata Kelas</td>
              ${footerSubCells}
              <td class="px-2 py-1.5 text-center font-mono tabular-nums text-xs bg-blue-100/80 text-blue-950 border-r border-slate-300">${fmt(avgRaporCls, 2)}</td>
              <td class="px-2 py-1.5 text-center font-mono tabular-nums text-xs bg-indigo-100/70 text-indigo-950 border-r border-indigo-200">${fmt(avgTkaMat, 1)}</td>
              <td class="px-2 py-1.5 text-center font-mono tabular-nums text-xs bg-indigo-100/70 text-indigo-950 border-r border-indigo-200">${fmt(avgTkaBin, 1)}</td>
              <td class="px-2 py-1.5 text-center font-mono tabular-nums text-xs bg-indigo-100 text-indigo-950 border-r border-slate-300">${fmt(avgTkaCls, 2)}</td>
              <td class="px-2 py-1.5 text-center font-mono tabular-nums text-xs bg-amber-100/75 text-amber-950 border-r border-amber-200">${fmt(avgArr(visible.map(r => r.raporWeighted)), 2)}</td>
              <td class="px-2 py-1.5 text-center font-mono tabular-nums text-xs bg-amber-100/75 text-amber-950 border-r border-slate-300">${fmt(avgArr(visible.map(r => r.tkaWeighted)), 2)}</td>
              <td class="px-2 py-1.5 text-center font-mono tabular-nums text-xs bg-emerald-100 text-emerald-950 border-r border-slate-200">${fmt(avgFinalCls, 2)}</td>
              <td class="px-2 py-1.5 text-center text-xs text-slate-500">—</td>
            </tr>
          </tfoot>
        </table>
      `;
    }
    if (window.lucide && typeof window.lucide.createIcons === 'function') {
      window.lucide.createIcons();
    }
  }

  window.tkaScrollRekap = function (delta) {
    const el = document.getElementById('tka-rekap-table-wrap');
    if (el) el.scrollBy({ left: delta, behavior: 'smooth' });
  };

  (function initRekapDragScroll() {
    const el = document.getElementById('tka-rekap-table-wrap');
    if (!el) return;
    let active = false;
    let startX = 0;
    let startScrollLeft = 0;
    let moved = false;

    el.addEventListener('mousedown', function (e) {
      if (e.button !== 0) return;
      if (e.target && e.target.closest('input, button, select, textarea, a')) return;
      active = true;
      moved = false;
      startX = e.pageX;
      startScrollLeft = el.scrollLeft;
    });

    window.addEventListener('mousemove', function (e) {
      if (!active) return;
      const dx = e.pageX - startX;
      if (!moved && Math.abs(dx) > 4) {
        moved = true;
        el.classList.remove('cursor-grab');
        el.classList.add('cursor-grabbing', 'select-none');
      }
      if (moved) {
        e.preventDefault();
        el.scrollLeft = startScrollLeft - dx;
      }
    });

    window.addEventListener('mouseup', function () {
      if (!active) return;
      active = false;
      moved = false;
      el.classList.remove('cursor-grabbing', 'select-none');
      el.classList.add('cursor-grab');
    });
  })();

  window.tkaExportExcel = function () {
    if (typeof window.XLSX === 'undefined') {
      window.SKSD.toast('Pustaka Excel belum termuat.', 'error');
      return;
    }
    const allComputed = computeRekapData();
    const row1 = ['No', 'NIS', 'NISN', 'Nama Peserta Didik'];
    const row2 = ['', '', '', ''];
    const merges = [
      { s: { r: 0, c: 0 }, e: { r: 1, c: 0 } },
      { s: { r: 0, c: 1 }, e: { r: 1, c: 1 } },
      { s: { r: 0, c: 2 }, e: { r: 1, c: 2 } },
      { s: { r: 0, c: 3 }, e: { r: 1, c: 3 } },
    ];
    let col = 4;
    SUBJECTS.forEach(sub => {
      row1.push(sub.label, '', '', '', '', '');
      SEMS.forEach(s => row2.push(s.label));
      row2.push('Rata2');
      merges.push({ s: { r: 0, c: col }, e: { r: 0, c: col + 5 } });
      col += 6;
    });
    row1.push('Nilai TKA', '', '');
    row2.push('MAT', 'BIN', 'Rata2');
    merges.push({ s: { r: 0, c: col }, e: { r: 0, c: col + 2 } });
    col += 3;
    row1.push('Rata2 Rapor', 'Persentase Nilai Akhir', '', 'Nilai Akhir', 'Rank');
    row2.push('', `Rapor (${raporWeight}%)`, `TKA (${tkaWeight}%)`, '', '');
    merges.push({ s: { r: 0, c: col }, e: { r: 1, c: col } });
    merges.push({ s: { r: 0, c: col + 1 }, e: { r: 0, c: col + 2 } });
    merges.push({ s: { r: 0, c: col + 3 }, e: { r: 1, c: col + 3 } });
    merges.push({ s: { r: 0, c: col + 4 }, e: { r: 1, c: col + 4 } });

    const dataRows = allComputed.map((r, idx) => {
      const line = [idx + 1, r.stu.nis, r.stu.nisn || '', r.stu.name];
      SUBJECTS.forEach(sub => {
        SEMS.forEach(s => line.push(r.rec.subjects[sub.key][s.key] ?? ''));
        line.push(r.subAvgs[sub.key] ?? '');
      });
      line.push(
        r.rec.tkaMat ?? '',
        r.rec.tkaBin ?? '',
        r.tkaAvg ?? '',
        r.raporAvg ?? '',
        r.raporWeighted ?? '',
        r.tkaWeighted ?? '',
        r.finalAvg ?? '',
        r.rank ?? ''
      );
      return line;
    });

    const ws1 = window.XLSX.utils.aoa_to_sheet([row1, row2, ...dataRows]);
    ws1['!merges'] = merges;

    const sumHeader = [
      'No',
      'NIS',
      'NISN',
      'Nama Peserta Didik',
      ...SUBJECTS.map(s => s.label),
      'Rata2 Rapor',
      'TKA MAT',
      'TKA BIN',
      'Rata2 TKA',
      `Rapor (${raporWeight}%)`,
      `TKA (${tkaWeight}%)`,
      'Nilai Akhir',
      'Rank',
    ];
    const sumRows = allComputed.map((r, idx) => [
      idx + 1,
      r.stu.nis,
      r.stu.nisn || '',
      r.stu.name,
      ...SUBJECTS.map(s => r.subAvgs[s.key] ?? ''),
      r.raporAvg ?? '',
      r.rec.tkaMat ?? '',
      r.rec.tkaBin ?? '',
      r.tkaAvg ?? '',
      r.raporWeighted ?? '',
      r.tkaWeighted ?? '',
      r.finalAvg ?? '',
      r.rank ?? '',
    ]);
    const ws2 = window.XLSX.utils.aoa_to_sheet([sumHeader, ...sumRows]);

    const wb = window.XLSX.utils.book_new();
    window.XLSX.utils.book_append_sheet(wb, ws1, 'Lengkap Sem 1-5 & TKA');
    window.XLSX.utils.book_append_sheet(wb, ws2, 'Ringkasan Mapel & TKA');
    window.XLSX.writeFile(wb, 'Rekap_Analisis_TKA_' + CLASS_NAME.replace(/\s+/g, '_') + '.xlsx');
  };

  // --- PERINGKAT GLOBAL CALCULATIONS & RENDER ---
  function computeGlobalRankingData() {
    const computed = STUDENTS.map(stu => {
      const rec = draft[stu.id];
      const stuSubjects = PAK_CLASS_IDS.includes(stu.classId) ? ALL_SUBJECTS : BASE_SUBJECTS;
      const subAvgs = {};
      const validSubAvgs = [];
      stuSubjects.forEach(sub => {
        const a = avgArr(SEMS.map(s => rec.subjects[sub.key][s.key]));
        subAvgs[sub.key] = a;
        if (a !== null) validSubAvgs.push(a);
      });
      const raporAvg = avgArr(validSubAvgs);
      const tkaAvg = avgArr([rec.tkaMat, rec.tkaBin]);
      const raporWeighted = raporAvg !== null ? Math.round((raporAvg * (raporWeight / 100)) * 100) / 100 : null;
      const tkaWeighted = tkaAvg !== null ? Math.round((tkaAvg * (tkaWeight / 100)) * 100) / 100 : null;
      const finalAvg = (raporWeighted !== null || tkaWeighted !== null)
        ? Math.round((((raporWeighted ?? 0) + (tkaWeighted ?? 0))) * 100) / 100
        : null;
      return { stu, rec, subAvgs, raporAvg, tkaAvg, raporWeighted, tkaWeighted, finalAvg, rank: null };
    });

    const ranked = computed
      .filter(r => r.finalAvg !== null)
      .slice()
      .sort((a, b) => {
        const diffFinal = (b.finalAvg ?? -1) - (a.finalAvg ?? -1);
        if (diffFinal !== 0) return diffFinal;
        const diffTka = (b.tkaAvg ?? -1) - (a.tkaAvg ?? -1);
        if (diffTka !== 0) return diffTka;
        const diffRapor = (b.raporAvg ?? -1) - (a.raporAvg ?? -1);
        if (diffRapor !== 0) return diffRapor;
        return a.stu.name.localeCompare(b.stu.name);
      });
    ranked.forEach((item, idx) => {
      item.rank = idx + 1;
    });

    const unranked = computed
      .filter(r => r.finalAvg === null)
      .slice()
      .sort((a, b) => a.stu.name.localeCompare(b.stu.name));

    const allSorted = ranked.concat(unranked);
    const visibleRows = (!selectedStudentId || selectedStudentId === 'ALL')
      ? allSorted
      : allSorted.filter(r => r.stu.id === selectedStudentId);

    const anyGlobalPak = visibleRows.some(r => PAK_CLASS_IDS.includes(r.stu.classId));
    const allGlobalPak = visibleRows.length > 0 && visibleRows.every(r => PAK_CLASS_IDS.includes(r.stu.classId));
    const globalSubjects = anyGlobalPak ? ALL_SUBJECTS : BASE_SUBJECTS;

    const colSubjectAvgs = {};
    globalSubjects.forEach(sub => {
      colSubjectAvgs[sub.key] = avgArr(visibleRows.map(r => r.subAvgs[sub.key] ?? null));
    });

    return {
      rows: visibleRows,
      allCount: allSorted.length,
      filledCount: ranked.length,
      topThree: ranked.slice(0, 3),
      highestRow: visibleRows.find(r => r.finalAvg !== null) || null,
      colSubjectAvgs,
      globalSubjects,
      anyGlobalPak,
      allGlobalPak,
      globalRaporAvg: avgArr(visibleRows.map(r => r.raporAvg)),
      globalTkaMatAvg: avgArr(visibleRows.map(r => r.rec.tkaMat)),
      globalTkaBinAvg: avgArr(visibleRows.map(r => r.rec.tkaBin)),
      globalTkaAvg: avgArr(visibleRows.map(r => r.tkaAvg)),
      globalRaporWeightedAvg: avgArr(visibleRows.map(r => r.raporWeighted)),
      globalTkaWeightedAvg: avgArr(visibleRows.map(r => r.tkaWeighted)),
      globalFinalAvg: avgArr(visibleRows.map(r => r.finalAvg)),
    };
  }

  function tkaRenderPeringkat() {
    syncWeightInputsUI();
    const data = computeGlobalRankingData();
    const gradeLabel = (!SELECTED_GRADE || SELECTED_GRADE === 'ALL') ? 'Lintas Kelas' : ('Tingkat ' + SELECTED_GRADE);
    const globalMapelLabel = data.allGlobalPak ? 'Sem 1–5 · 8 Mapel' : (data.anyGlobalPak ? 'Sem 1–5 · 7–8 Mapel' : 'Sem 1–5 · 7 Mapel');

    const heroMeta = document.getElementById('tka-global-hero-meta');
    if (heroMeta) {
      heroMeta.innerHTML = `
        <span class="inline-flex items-center gap-1 text-white">
          <i data-lucide="sparkles" class="w-3.5 h-3.5 text-amber-300 shrink-0"></i>
          ${esc(gradeLabel)}
        </span>
        <span aria-hidden="true">·</span>
        <span class="font-mono tabular-nums">${data.rows.length} siswa</span>
        <span aria-hidden="true">·</span>
        <span class="font-mono tabular-nums">${data.filledCount}/${data.allCount} dinilai</span>
        <span aria-hidden="true">·</span>
        <span class="font-mono tabular-nums">Bobot Rapor ${raporWeight}% / TKA ${tkaWeight}%</span>
      `;
    }

    const filledPct = data.allCount > 0 ? Math.max(8, Math.round((data.filledCount / data.allCount) * 100)) : 8;
    const highestPct = (data.highestRow && data.highestRow.finalAvg !== null)
      ? Math.max(8, Math.min(100, Math.round(data.highestRow.finalAvg)))
      : 8;
    const raporPct = data.globalRaporAvg !== null ? Math.max(8, Math.min(100, Math.round(data.globalRaporAvg))) : 8;
    const finalPct = data.globalFinalAvg !== null ? Math.max(8, Math.min(100, Math.round(data.globalFinalAvg))) : 8;

    const kpiWrap = document.getElementById('tka-global-kpis');
    if (kpiWrap) {
      kpiWrap.innerHTML = `
        <div class="bg-gradient-to-br from-sky-50 via-cyan-50/80 to-indigo-100/80 rounded-xl border border-sky-200/90 shadow-xs p-2.5 tka-fade-up tka-stagger-1">
          <div class="flex items-start justify-between gap-2">
            <div class="min-w-0">
              <div class="text-[11px] font-bold tracking-wide text-sky-800">Total Peserta Didik</div>
              <div class="mt-1 flex items-baseline gap-2">
                <span class="text-lg sm:text-xl font-extrabold font-mono tabular-nums text-slate-900">${data.rows.length}</span>
                <span class="text-[11px] font-semibold text-sky-700 whitespace-nowrap">${esc(gradeLabel)}</span>
              </div>
              <div class="text-[11px] font-medium text-sky-800/80 mt-0.5 font-mono tabular-nums">${data.filledCount}/${data.allCount} siswa dinilai</div>
            </div>
            <span class="p-2.5 rounded-xl bg-gradient-to-br from-sky-500 to-indigo-600 text-white shadow-sm shrink-0">
              <i data-lucide="users" class="w-4 h-4"></i>
            </span>
          </div>
          <div class="mt-3 h-1.5 w-full rounded-full bg-sky-200/70 overflow-hidden">
            <div class="h-full rounded-full bg-gradient-to-r from-sky-500 to-indigo-600 tka-bar-grow" style="width:${filledPct}%"></div>
          </div>
        </div>

        <div class="bg-gradient-to-br from-amber-50 via-yellow-50/80 to-orange-100/80 rounded-xl border border-amber-300/90 shadow-xs p-2.5 tka-fade-up tka-stagger-2">
          <div class="flex items-start justify-between gap-2">
            <div class="min-w-0">
              <div class="text-[11px] font-bold tracking-wide text-amber-800">Nilai Akhir Tertinggi</div>
              <div class="mt-1 flex items-baseline gap-2">
                <span class="text-lg sm:text-xl font-extrabold font-mono tabular-nums text-amber-950">${fmt(data.highestRow ? data.highestRow.finalAvg : null)}</span>
              </div>
              <div class="text-[11px] font-semibold text-amber-800/90 truncate mt-0.5">${esc(data.highestRow ? (data.highestRow.stu.name + ' (' + data.highestRow.stu.className + ')') : 'Belum ada nilai')}</div>
            </div>
            <span class="p-2.5 rounded-xl bg-gradient-to-br from-amber-500 to-orange-600 text-white shadow-sm shrink-0">
              <i data-lucide="crown" class="w-4 h-4"></i>
            </span>
          </div>
          <div class="mt-3 h-1.5 w-full rounded-full bg-amber-200/80 overflow-hidden">
            <div class="h-full rounded-full bg-gradient-to-r from-amber-500 to-orange-500 tka-bar-grow" style="width:${highestPct}%"></div>
          </div>
        </div>

        <div class="bg-gradient-to-br from-teal-50 via-emerald-50/75 to-cyan-100/80 rounded-xl border border-teal-200/90 shadow-xs p-2.5 tka-fade-up tka-stagger-3">
          <div class="flex items-start justify-between gap-2">
            <div class="min-w-0">
              <div class="text-[11px] font-bold tracking-wide text-teal-800">Rata-rata Rapor Global</div>
              <div class="mt-1 flex items-baseline gap-2">
                <span class="text-lg sm:text-xl font-extrabold font-mono tabular-nums text-teal-950">${fmt(data.globalRaporAvg)}</span>
              </div>
              <div class="text-[11px] font-semibold text-teal-700/90 truncate mt-0.5">${esc(globalMapelLabel)}</div>
            </div>
            <span class="p-2.5 rounded-xl bg-gradient-to-br from-teal-500 to-emerald-600 text-white shadow-sm shrink-0">
              <i data-lucide="book-open" class="w-4 h-4"></i>
            </span>
          </div>
          <div class="mt-3 h-1.5 w-full rounded-full bg-teal-200/70 overflow-hidden">
            <div class="h-full rounded-full bg-gradient-to-r from-teal-500 to-emerald-600 tka-bar-grow" style="width:${raporPct}%"></div>
          </div>
        </div>

        <div class="bg-gradient-to-br from-violet-50 via-purple-50/75 to-fuchsia-100/80 rounded-xl border border-violet-200/90 shadow-xs p-2.5 tka-fade-up tka-stagger-4">
          <div class="flex items-start justify-between gap-2">
            <div class="min-w-0">
              <div class="text-[11px] font-bold tracking-wide text-violet-800">Rata-rata Nilai Akhir</div>
              <div class="mt-1 flex items-baseline gap-2">
                <span class="text-lg sm:text-xl font-extrabold font-mono tabular-nums text-violet-950">${fmt(data.globalFinalAvg)}</span>
              </div>
              <div class="text-[11px] font-semibold text-violet-700/90 font-mono tabular-nums mt-0.5">Rata² TKA ${fmt(data.globalTkaAvg)}</div>
            </div>
            <span class="p-2.5 rounded-xl bg-gradient-to-br from-violet-500 to-fuchsia-600 text-white shadow-sm shrink-0">
              <i data-lucide="trending-up" class="w-4 h-4"></i>
            </span>
          </div>
          <div class="mt-3 h-1.5 w-full rounded-full bg-violet-200/70 overflow-hidden">
            <div class="h-full rounded-full bg-gradient-to-r from-violet-500 to-fuchsia-600 tka-bar-grow" style="width:${finalPct}%"></div>
          </div>
        </div>
      `;
    }

    const top3Wrap = document.getElementById('tka-global-top3');
    if (top3Wrap) {
      if (data.topThree.length > 0 && (!selectedStudentId || selectedStudentId === 'ALL')) {
        top3Wrap.classList.remove('hidden');
        top3Wrap.innerHTML = data.topThree.map(item => {
          const isFirst = item.rank === 1;
          const isSecond = item.rank === 2;
          const cardTone = isFirst
            ? 'bg-gradient-to-br from-amber-400 via-yellow-400 to-orange-500 text-amber-950 border-amber-300 shadow-lg ring-2 ring-amber-200/70'
            : (isSecond
              ? 'bg-gradient-to-br from-slate-600 via-indigo-600 to-cyan-600 text-white border-indigo-400 shadow-md'
              : 'bg-gradient-to-br from-orange-500 via-rose-500 to-pink-600 text-white border-rose-400 shadow-md');
          const iconBox = isFirst ? 'bg-white/40 text-amber-950' : 'bg-white/20 text-white';
          const pillTone = isFirst
            ? 'bg-amber-950/15 text-amber-950 border-amber-900/20'
            : 'bg-white/20 text-white border-white/30';
          const subText = isFirst ? 'text-amber-950/80' : 'text-white/85';
          const dividerTone = isFirst ? 'border-amber-900/15' : 'border-white/20';
          const miniSep = isFirst ? 'bg-amber-900/20' : 'bg-white/25';
          const pillIcon = isFirst ? 'crown' : (isSecond ? 'medal' : 'award');
          const cornerIcon = isFirst ? 'trophy' : (isSecond ? 'medal' : 'award');
          return `
            <div class="relative overflow-hidden rounded-xl border p-3 flex flex-col justify-between gap-3 transition-transform duration-150 hover:-translate-y-0.5 ${cardTone}">
              <div aria-hidden="true" class="pointer-events-none absolute -top-10 -right-10 w-32 h-32 rounded-full bg-white/20 blur-2xl"></div>
              <div class="relative flex items-start justify-between gap-3">
                <div class="flex flex-wrap items-center gap-1.5">
                  <span class="inline-flex items-center gap-1 px-2.5 py-1 text-xs font-extrabold rounded-lg border font-mono tabular-nums ${pillTone}">
                    <i data-lucide="${pillIcon}" class="w-3.5 h-3.5"></i>
                    Juara ${item.rank}
                  </span>
                  <span class="px-2 py-0.5 text-[11px] font-bold rounded-md border ${pillTone}">
                    ${esc(item.stu.gradeLevel)} · ${esc(item.stu.className)}
                  </span>
                </div>
                <span class="p-2 rounded-xl ${iconBox} shrink-0">
                  <i data-lucide="${cornerIcon}" class="w-5 h-5"></i>
                </span>
              </div>
              <div class="relative min-w-0">
                <div class="text-lg font-extrabold truncate leading-tight">${esc(item.stu.name)}</div>
                <div class="text-[11px] font-mono mt-0.5 ${subText}">
                  NIS: ${esc(item.stu.nis || '—')}${item.stu.nisn ? (' · NISN: ' + esc(item.stu.nisn)) : ''}
                </div>
              </div>
              <div class="relative flex items-end justify-between gap-3 pt-2.5 border-t ${dividerTone}">
                <div class="flex items-center gap-3">
                  <div>
                    <div class="text-[10px] font-bold tracking-wide ${subText}">Rata² Rapor</div>
                    <div class="text-sm font-extrabold font-mono tabular-nums">${fmt(item.raporAvg)}</div>
                  </div>
                  <div class="h-6 w-px ${miniSep}"></div>
                  <div>
                    <div class="text-[10px] font-bold tracking-wide ${subText}">Rata² TKA</div>
                    <div class="text-sm font-extrabold font-mono tabular-nums">${fmt(item.tkaAvg)}</div>
                  </div>
                </div>
                <div class="text-right shrink-0">
                  <div class="text-[10px] font-bold tracking-wide ${subText}">Nilai Akhir</div>
                  <div class="text-3xl font-black font-mono tabular-nums leading-none">${fmt(item.finalAvg)}</div>
                </div>
              </div>
            </div>
          `;
        }).join('');
      } else {
        top3Wrap.classList.add('hidden');
        top3Wrap.innerHTML = '';
      }
    }

    const scrollHintEl = document.getElementById('tka-global-scroll-hint');
    if (scrollHintEl) {
      if (data.rows.length > 20) {
        scrollHintEl.textContent = `(Tampilan dibatasi 1–20 baris, gulir ke bawah untuk melihat ${data.rows.length} peserta didik)`;
        scrollHintEl.classList.remove('hidden');
      } else {
        scrollHintEl.textContent = '';
        scrollHintEl.classList.add('hidden');
      }
    }

    const wrap = document.getElementById('tka-global-table-wrap');
    if (!wrap) return;

    if (data.rows.length === 0) {
      wrap.innerHTML = `
        <div class="p-3 text-center space-y-2">
          <i data-lucide="trophy" class="w-9 h-9 text-slate-300 mx-auto"></i>
          <div class="text-sm font-bold text-slate-700">Belum Ada Data Peserta Didik</div>
          <p class="text-xs text-slate-500">Belum ada data peserta didik aktif pada tingkat kelas terpilih.</p>
        </div>
      `;
      if (window.lucide && typeof window.lucide.createIcons === 'function') window.lucide.createIcons();
      return;
    }

    const classPalette = [
      'bg-sky-50 text-sky-800 border-sky-200',
      'bg-violet-50 text-violet-800 border-violet-200',
      'bg-teal-50 text-teal-800 border-teal-200',
      'bg-fuchsia-50 text-fuchsia-800 border-fuchsia-200',
      'bg-amber-50 text-amber-800 border-amber-200',
      'bg-rose-50 text-rose-800 border-rose-200',
    ];

    const bodyRows = data.rows.map(row => {
      const rankBadgeCls = row.rank === 1
        ? 'bg-gradient-to-br from-amber-400 to-orange-500 text-white border-amber-500 shadow-xs'
        : (row.rank === 2
          ? 'bg-gradient-to-br from-slate-500 to-indigo-600 text-white border-indigo-600 shadow-xs'
          : (row.rank === 3
            ? 'bg-gradient-to-br from-orange-500 to-rose-500 text-white border-rose-500 shadow-xs'
            : (row.rank !== null && row.rank <= 10
              ? 'bg-gradient-to-br from-teal-100 to-cyan-100 text-teal-900 border-teal-300'
              : (row.rank !== null ? 'bg-slate-100 text-slate-700 border-slate-200' : 'bg-slate-50 text-slate-400 border-slate-200'))));
      const rowTone = row.rank === 1
        ? 'bg-gradient-to-r from-amber-50/90 via-yellow-50/50 to-white hover:from-amber-100/70'
        : (row.rank === 2
          ? 'bg-gradient-to-r from-indigo-50/75 via-sky-50/40 to-white hover:from-indigo-100/60'
          : (row.rank === 3
            ? 'bg-gradient-to-r from-orange-50/80 via-rose-50/40 to-white hover:from-orange-100/60'
            : 'bg-white hover:bg-gradient-to-r hover:from-teal-50/40 hover:to-amber-50/30'));
      const clsName = String(row.stu.className || '—');
      let clsHash = 0;
      for (let i = 0; i < clsName.length; i++) clsHash += clsName.charCodeAt(i);
      const classChipTone = classPalette[clsHash % classPalette.length];
      const finalScore = row.finalAvg !== null ? row.finalAvg : 0;
      const barColor = finalScore >= 85
        ? 'from-emerald-500 to-teal-500'
        : (finalScore >= 75
          ? 'from-sky-500 to-indigo-500'
          : (finalScore >= 65 ? 'from-amber-400 to-orange-500' : 'from-rose-500 to-pink-500'));
      const barWidth = Math.max(6, Math.min(100, Math.round(finalScore)));
      return `
        <tr class="transition-colors ${rowTone}">
          <td class="px-2 py-1.5 text-center border-r border-slate-200/70">
            <span class="inline-flex items-center justify-center gap-0.5 min-w-[42px] px-2.5 py-1 text-xs font-extrabold rounded-lg border font-mono tabular-nums ${rankBadgeCls}">
              ${row.rank === 1 ? '<i data-lucide="crown" class="w-3 h-3"></i>' : ''}
              ${row.rank !== null ? row.rank : '—'}
            </span>
          </td>
          <td class="px-2 py-1.5 font-mono tabular-nums text-slate-600 border-r border-slate-200/70 whitespace-nowrap">${esc(row.stu.nis || '—')}</td>
          <td class="px-2 py-1.5 font-mono tabular-nums text-slate-600 border-r border-slate-200/70 whitespace-nowrap">${esc(row.stu.nisn || '—')}</td>
          <td class="px-2 py-1.5 font-bold text-slate-900 border-r border-slate-200/70 whitespace-nowrap">${esc(row.stu.name)}</td>
          <td class="px-2 py-1.5 text-center font-semibold text-cyan-800 border-r border-slate-200/70 whitespace-nowrap">${esc(row.stu.gradeLevel)}</td>
          <td class="px-2 py-1.5 border-r border-slate-200 whitespace-nowrap">
            <span class="inline-block px-2 py-0.5 rounded-md border text-[11px] font-bold ${classChipTone}">${esc(clsName)}</span>
          </td>
          <td class="px-2 py-1.5 text-center font-mono tabular-nums font-bold border-r border-teal-100 bg-teal-50/40 text-teal-900">${fmt(row.raporAvg)}</td>
          <td class="px-2 py-1.5 text-center font-mono tabular-nums font-bold border-r border-indigo-100 bg-indigo-50/25 ${colorCls(row.rec.tkaMat)}">${fmt(row.rec.tkaMat)}</td>
          <td class="px-2 py-1.5 text-center font-mono tabular-nums font-bold border-r border-indigo-100 bg-indigo-50/25 ${colorCls(row.rec.tkaBin)}">${fmt(row.rec.tkaBin)}</td>
          <td class="px-2 py-1.5 text-center font-mono tabular-nums font-extrabold border-r border-violet-200/70 bg-indigo-50/60 text-indigo-950">${fmt(row.tkaAvg)}</td>
          <td class="px-2 py-1.5 text-center font-mono tabular-nums font-semibold border-r border-amber-100 bg-amber-50/35 text-amber-950">${fmt(row.raporWeighted)}</td>
          <td class="px-2 py-1.5 text-center font-mono tabular-nums font-semibold border-r border-orange-200/70 bg-orange-50/35 text-orange-950">${fmt(row.tkaWeighted)}</td>
          <td class="px-3.5 py-2.5 text-center bg-slate-50/80">
            <div class="flex flex-col items-center gap-1">
              <span class="font-mono tabular-nums font-black text-slate-900 text-xs">${fmt(row.finalAvg)}</span>
              ${row.finalAvg !== null ? `
                <div class="w-16 h-1.5 rounded-full bg-slate-200 overflow-hidden print:hidden">
                  <div class="h-full rounded-full bg-gradient-to-r ${barColor}" style="width:${barWidth}%"></div>
                </div>
              ` : ''}
            </div>
          </td>
        </tr>
      `;
    }).join('');

    wrap.innerHTML = `
      <table class="w-full text-xs border-collapse tka-print-table">
        <thead class="sticky top-0 z-10 shadow-[inset_0_-2px_0_0_#99f6e4]">
          <tr class="border-b-2 border-teal-200 text-slate-800">
            <th class="px-3 py-3 text-center font-extrabold border-r border-amber-200/80 w-24 whitespace-nowrap bg-gradient-to-b from-amber-100 to-amber-50 text-amber-950">Peringkat</th>
            <th class="px-3 py-3 text-left font-bold border-r border-slate-200 w-24 whitespace-nowrap bg-slate-50 text-slate-800">NIS</th>
            <th class="px-3 py-3 text-left font-bold border-r border-slate-200 w-28 whitespace-nowrap bg-slate-50 text-slate-800">NISN</th>
            <th class="px-3 py-3 text-left font-bold border-r border-slate-200 min-w-[200px] whitespace-nowrap bg-slate-50 text-slate-800">Nama Peserta Didik</th>
            <th class="px-3 py-3 text-center font-bold border-r border-cyan-200/80 whitespace-nowrap bg-gradient-to-b from-cyan-100 to-cyan-50 text-cyan-950">Tingkat</th>
            <th class="px-3 py-3 text-left font-bold border-r border-violet-200/80 whitespace-nowrap bg-gradient-to-b from-violet-100 to-violet-50 text-violet-950">Asal Kelas</th>
            <th class="px-3 py-3 text-center font-bold border-r border-teal-200/80 bg-gradient-to-b from-teal-100 to-teal-50 text-teal-950 whitespace-nowrap">Rata² Rapor</th>
            <th class="px-3 py-3 text-center font-bold border-r border-indigo-200/80 bg-gradient-to-b from-indigo-100 to-indigo-50 text-indigo-950 whitespace-nowrap">TKA MAT</th>
            <th class="px-3 py-3 text-center font-bold border-r border-indigo-200/80 bg-gradient-to-b from-indigo-100 to-indigo-50 text-indigo-950 whitespace-nowrap">TKA BIN</th>
            <th class="px-3 py-3 text-center font-bold border-r border-violet-200 bg-gradient-to-b from-violet-200/80 to-indigo-100 text-indigo-950 whitespace-nowrap">Rata² TKA</th>
            <th class="px-3 py-3 text-center font-bold border-r border-amber-200 bg-gradient-to-b from-amber-100 to-yellow-50 text-amber-950 whitespace-nowrap">Rapor (${raporWeight}%)</th>
            <th class="px-3 py-3 text-center font-bold border-r border-orange-200 bg-gradient-to-b from-orange-100 to-amber-50 text-orange-950 whitespace-nowrap">TKA (${tkaWeight}%)</th>
            <th class="px-3.5 py-3 text-center font-extrabold bg-gradient-to-r from-indigo-700 to-slate-800 text-white whitespace-nowrap min-w-[120px]">Nilai Akhir</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-slate-200/70">${bodyRows}</tbody>
        <tfoot class="sticky bottom-0 z-10 shadow-[inset_0_2px_0_0_#99f6e4]">
          <tr class="border-t-2 border-teal-200 bg-gradient-to-r from-slate-100 via-teal-50 to-indigo-50 font-extrabold text-slate-900">
            <td colspan="6" class="px-3 py-3 text-right border-r border-slate-300 bg-slate-100/95 text-slate-800">Rata-rata Global</td>
            <td class="px-3 py-3 text-center font-mono tabular-nums border-r border-teal-200 bg-teal-100 text-teal-950">${fmt(data.globalRaporAvg)}</td>
            <td class="px-3 py-3 text-center font-mono tabular-nums border-r border-indigo-200 bg-indigo-100/90 text-indigo-950">${fmt(data.globalTkaMatAvg)}</td>
            <td class="px-3 py-3 text-center font-mono tabular-nums border-r border-indigo-200 bg-indigo-100/90 text-indigo-950">${fmt(data.globalTkaBinAvg)}</td>
            <td class="px-3 py-3 text-center font-mono tabular-nums border-r border-violet-200 bg-violet-100 text-violet-950">${fmt(data.globalTkaAvg)}</td>
            <td class="px-3 py-3 text-center font-mono tabular-nums border-r border-amber-200 bg-amber-100 text-amber-950">${fmt(data.globalRaporWeightedAvg)}</td>
            <td class="px-3 py-3 text-center font-mono tabular-nums border-r border-orange-200 bg-orange-100 text-orange-950">${fmt(data.globalTkaWeightedAvg)}</td>
            <td class="px-3.5 py-3 text-center font-mono tabular-nums font-black text-white bg-gradient-to-r from-indigo-700 to-slate-800">${fmt(data.globalFinalAvg)}</td>
          </tr>
        </tfoot>
      </table>
    `;

    if (window.lucide && typeof window.lucide.createIcons === 'function') {
      window.lucide.createIcons();
    }
  }

  window.tkaExportGlobalExcel = function () {
    if (typeof window.XLSX === 'undefined') {
      window.SKSD.toast('Pustaka Excel belum termuat.', 'error');
      return;
    }
    const data = computeGlobalRankingData();
    const gradeLabel = SELECTED_GRADE === 'ALL' ? 'Semua_Tingkat' : ('Tingkat_' + SELECTED_GRADE);
    const safeGrade = gradeLabel.replace(/[^a-zA-Z0-9_-]+/g, '_');
    const exportSubjects = data.globalSubjects || SUBJECTS;
    const headers = [
      'Peringkat Global',
      'NIS',
      'NISN',
      'Nama Siswa',
      'Tingkat',
      'Kelas',
      ...exportSubjects.map(s => s.label),
      'Rata2 Rapor (S1-S5)',
      'TKA MAT',
      'TKA BIN',
      'Rata2 TKA',
      `Rapor (${raporWeight}%)`,
      `TKA (${tkaWeight}%)`,
      'Nilai Akhir',
    ];
    const aoa = [headers];
    data.rows.forEach(row => {
      aoa.push([
        row.rank ?? '—',
        row.stu.nis,
        row.stu.nisn || '',
        row.stu.name,
        row.stu.gradeLevel,
        row.stu.className,
        ...exportSubjects.map(s => row.subAvgs[s.key] ?? ''),
        row.raporAvg ?? '',
        row.rec.tkaMat ?? '',
        row.rec.tkaBin ?? '',
        row.tkaAvg ?? '',
        row.raporWeighted ?? '',
        row.tkaWeighted ?? '',
        row.finalAvg ?? '',
      ]);
    });
    if (data.rows.length > 0) {
      aoa.push([
        '',
        '',
        '',
        'Rata-rata Global',
        '',
        '',
        ...exportSubjects.map(s => data.colSubjectAvgs[s.key] ?? ''),
        data.globalRaporAvg ?? '',
        data.globalTkaMatAvg ?? '',
        data.globalTkaBinAvg ?? '',
        data.globalTkaAvg ?? '',
        data.globalRaporWeightedAvg ?? '',
        data.globalTkaWeightedAvg ?? '',
        data.globalFinalAvg ?? '',
      ]);
    }
    const ws = window.XLSX.utils.aoa_to_sheet(aoa);
    const wb = window.XLSX.utils.book_new();
    window.XLSX.utils.book_append_sheet(wb, ws, 'Peringkat Global TKA');
    window.XLSX.writeFile(wb, 'Peringkat_Global_TKA_' + safeGrade + '.xlsx');
  };

  if (TKA_SECTION === 'tka') {
    window.tkaRenderCustomSubjectsBar();
  }
  if (TKA_SECTION === 'peringkat') {
    tkaRenderPeringkat();
  } else if (STUDENTS.length > 0) {
    if (TKA_SECTION === 'input') {
      window.tkaRenderInputWorkspace();
    } else if (TKA_SECTION === 'tka') {
      window.tkaRenderTkaScoresWorkspace();
    } else {
      tkaRenderRekap();
    }
  }
})();
</script>
<?php
if ($tkaSection === 'input' && !$isReadOnly && count($state['academicYears'] ?? []) > 0) {
    require __DIR__ . '/../includes/tka_pull_modal.php';
}
?>
