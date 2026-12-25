<?php
declare(strict_types=1);

$classes = $state['classes'] ?? [];
$students = $state['students'] ?? [];
$subjectItems = $state['subjectItems'] ?? [];
$semesterScores = $state['semesterScores'] ?? [];
$homeroomTeachers = $state['homeroomTeachers'] ?? [];
$stsSettings = $state['stsSettings'] ?? SchoolRepository::defaultStsSettings();
$isReadOnly = ($role === 'siswa') || !empty($isStudentPortal);

$raportSemesterSection = in_array($raportSemesterSection ?? 'input', ['input', 'rekap', 'peringkat', 'peringkat-global'], true)
    ? (string)$raportSemesterSection
    : 'input';

// Standar 11 Mata Pelajaran Raport Semester sesuai urutan kurikulum (identik dengan React)
$canonicalSemesterSubjects = [
    [
        'code' => 'PAIBP',
        'name' => 'Pendidikan Agama Islam dan Budi Pekerti',
        'aliases' => [
            'pendidikan agama islam dan budi pekerti',
            'pendidikan agama dan budi pekerti',
            'pendidikan agama islam',
            'pendidikan agama',
            'paibp',
            'pai',
            'agama',
        ],
    ],
    [
        'code' => 'PPKN',
        'name' => 'Pendidikan Pancasila',
        'aliases' => ['pendidikan pancasila', 'ppkn', 'pkn', 'pancasila'],
    ],
    [
        'code' => 'BIN',
        'name' => 'Bahasa Indonesia',
        'aliases' => ['bahasa indonesia', 'b. indonesia', 'b indonesia', 'bindo', 'bin'],
    ],
    [
        'code' => 'BIG',
        'name' => 'Bahasa Inggris',
        'aliases' => ['bahasa inggris', 'b. inggris', 'b inggris', 'bing', 'big'],
    ],
    [
        'code' => 'MULOK',
        'name' => 'Muatan Lokal Bahasa Daerah',
        'aliases' => [
            'muatan lokal bahasa daerah',
            'bahasa daerah',
            'muatan lokal',
            'mulok',
            'bahasa jawa',
            'b. jawa',
            'b jawa',
            'basa jawa',
            'muatan lokal bahasa jawa',
        ],
    ],
    [
        'code' => 'MTK',
        'name' => 'Matematika (Umum)',
        'aliases' => ['matematika (umum)', 'matematika', 'mtk', 'mat'],
    ],
    [
        'code' => 'IPA',
        'name' => 'Ilmu Pengetahuan Alam (IPA)',
        'aliases' => ['ilmu pengetahuan alam (ipa)', 'ilmu pengetahuan alam', 'ipa terpadu', 'ipa'],
    ],
    [
        'code' => 'IPS',
        'name' => 'Ilmu Pengetahuan Sosial (IPS)',
        'aliases' => ['ilmu pengetahuan sosial (ips)', 'ilmu pengetahuan sosial', 'ips terpadu', 'ips'],
    ],
    [
        'code' => 'PJOK',
        'name' => 'Pendidikan Jasmani, Olahraga, dan Kesehatan',
        'aliases' => [
            'pendidikan jasmani, olahraga, dan kesehatan',
            'pendidikan jasmani, olah raga dan kesehatan',
            'pendidikan jasmani olahraga dan kesehatan',
            'pjok',
            'penjaskes',
            'penjasorkes',
            'olahraga',
        ],
    ],
    [
        'code' => 'PSB',
        'name' => 'Prakarya / Seni budaya',
        'aliases' => [
            'prakarya / seni budaya',
            'seni budaya / prakarya',
            'seni budaya dan prakarya',
            'prakarya dan seni budaya',
            'seni budaya',
            'prakarya',
            'psb',
            'sbk',
            'sbp',
        ],
    ],
    [
        'code' => 'INF',
        'name' => 'Informatika',
        'aliases' => ['informatika', 'tik', 'inf'],
    ],
    [
        'code' => 'PAK',
        'name' => 'Pendidikan Agama Kristen (PAK)',
        'aliases' => [
            'pendidikan agama kristen (pak)',
            'pendidikan agama kristen',
            'pendidikan agama kristen dan budi pekerti',
            'agama kristen',
            'pak',
        ],
    ],
];

$activeSubjItems = array_values(array_filter(
    $subjectItems,
    static fn ($item): bool => is_array($item) && (($item['status'] ?? 'Aktif') === 'Aktif')
));
$sourceSubjItems = count($activeSubjItems) > 0 ? $activeSubjItems : $subjectItems;

$savedSubjectOrder = SchoolRepository::normalizeSemesterSubjectOrder($stsSettings['semesterSubjectOrder'] ?? null);
$savedPakClassIds = SchoolRepository::normalizeSemesterPakClassIds($stsSettings['semesterPakClassIds'] ?? null);
$totalConfiguredSubjects = count($savedSubjectOrder);

// Kunci Tingkat/Kelas/Siswa bila diaktifkan pada akun portal siswa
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
$gradeParamProvided = isset($_GET['grade']) && $_GET['grade'] !== '';
$classParamProvided = isset($_GET['classId']) && $_GET['classId'] !== '';
$selectedGrade = (string)($_GET['grade'] ?? ($gradeLevels[0] ?? ''));
if (!$gradeParamProvided && !$classParamProvided && $hasPreferredClass) {
    foreach ($classes as $c) {
        if (($c['id'] ?? '') === $preferredClassId) {
            $selectedGrade = trim((string)($c['gradeLevel'] ?? '')) ?: ($gradeLevels[0] ?? '');
            break;
        }
    }
}
if (!in_array($selectedGrade, $gradeLevels, true)) {
    $selectedGrade = $gradeLevels[0] ?? '';
}
$classesByGrade = $selectedGrade === ''
    ? $classes
    : array_values(array_filter(
        $classes,
        static fn (array $c): bool => ((trim((string)($c['gradeLevel'] ?? '')) ?: 'Lainnya') === $selectedGrade)
    ));

$selectedClassId = (string)($_GET['classId'] ?? ($user['classId'] ?? ($classesByGrade[0]['id'] ?? ($classes[0]['id'] ?? ''))));
if ($isLockClass) {
    $selectedClassId = $preferredClassId;
    foreach ($classes as $c) {
        if (($c['id'] ?? '') === $selectedClassId) {
            $selectedGrade = trim((string)($c['gradeLevel'] ?? '')) ?: 'ALL';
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

$homeroomName = trim((string)($currentClass['homeroomTeacher'] ?? '')) ?: '—';
foreach ($homeroomTeachers as $ht) {
    if (($ht['classId'] ?? '') === $selectedClassId && ($ht['status'] ?? 'Aktif') === 'Aktif') {
        $homeroomName = (string)($ht['name'] ?? $homeroomName);
        break;
    }
}

// Tahun Ajaran & Semester mengikuti Tahun Pelajaran aktif global
$selectedAcademicYear = trim((string)($state['activeAcademicYear'] ?? ''))
    ?: trim((string)($currentClass['academicYear'] ?? ''))
    ?: trim((string)($classes[0]['academicYear'] ?? ''))
    ?: '2026/2027';
$selectedSemester = (($state['activeSemester'] ?? 'Ganjil') === 'Genap')
    ? 'Semester 2 (Genap)'
    : 'Semester 1 (Ganjil)';

$classStudents = array_values(array_filter(
    $students,
    static fn (array $s): bool => ($s['classId'] ?? '') === $selectedClassId && ($s['status'] ?? 'Aktif') === 'Aktif'
));
if ($isLockStudent) {
    $ownFiltered = array_values(array_filter(
        $classStudents,
        static fn (array $s): bool => ($s['id'] ?? '') === $preferredStudentId
    ));
    if (count($ownFiltered) > 0) {
        $classStudents = $ownFiltered;
    }
}
usort($classStudents, static fn (array $a, array $b): int => strcasecmp((string)$a['name'], (string)$b['name']));

$initialSelectedStudentId = 'ALL';
if ($preferredStudentId !== '') {
    foreach ($classStudents as $stuItem) {
        if ((string)($stuItem['id'] ?? '') === $preferredStudentId) {
            $initialSelectedStudentId = $preferredStudentId;
            break;
        }
    }
}
if ($isLockStudent && $initialSelectedStudentId === 'ALL' && count($classStudents) === 1) {
    $initialSelectedStudentId = (string)$classStudents[0]['id'];
}

$filteredScoreMap = [];
foreach ($semesterScores as $rec) {
    if (!is_array($rec)) continue;
    if (
        (string)($rec['classId'] ?? '') === $selectedClassId &&
        (string)($rec['academicYear'] ?? '') === $selectedAcademicYear &&
        (string)($rec['semester'] ?? '') === $selectedSemester
    ) {
        $sid = (string)($rec['studentId'] ?? '');
        if ($sid !== '') {
            $filteredScoreMap[$sid] = is_array($rec['scores'] ?? null) ? $rec['scores'] : [];
        }
    }
}
$rsemTotalScoreCount = count(is_array($semesterScores) ? $semesterScores : []);
$rsemClassScoreCount = count($filteredScoreMap);

// Data lintas kelas khusus Peringkat Global (per tingkat terpilih, tanpa opsi "Semua Tingkat")
$globalScopedClassIds = array_map(static fn (array $c): string => (string)($c['id'] ?? ''), $classesByGrade);
$globalClassNameById = [];
$globalClassGradeById = [];
foreach ($classesByGrade as $gc) {
    $gcid = (string)($gc['id'] ?? '');
    if ($gcid === '') continue;
    $globalClassNameById[$gcid] = (string)($gc['name'] ?? $gcid);
    $globalClassGradeById[$gcid] = trim((string)($gc['gradeLevel'] ?? '')) ?: ($selectedGrade ?: 'Lainnya');
}
$globalStudentsForGrade = array_values(array_filter(
    $students,
    static fn (array $s): bool => ($s['status'] ?? 'Aktif') === 'Aktif'
        && in_array((string)($s['classId'] ?? ''), $globalScopedClassIds, true)
));
if ($isLockStudent) {
    $ownGlobalFiltered = array_values(array_filter(
        $globalStudentsForGrade,
        static fn (array $s): bool => (string)($s['id'] ?? '') === $preferredStudentId
    ));
    if (count($ownGlobalFiltered) > 0) {
        $globalStudentsForGrade = $ownGlobalFiltered;
    }
}
usort($globalStudentsForGrade, static fn (array $a, array $b): int => strcasecmp((string)($a['name'] ?? ''), (string)($b['name'] ?? '')));

$globalScoreMap = [];
foreach ($semesterScores as $rec) {
    if (!is_array($rec)) continue;
    $rcid = (string)($rec['classId'] ?? '');
    if (!in_array($rcid, $globalScopedClassIds, true)) continue;
    if ((string)($rec['academicYear'] ?? '') !== $selectedAcademicYear) continue;
    if ((string)($rec['semester'] ?? '') !== $selectedSemester) continue;
    $rsid = (string)($rec['studentId'] ?? '');
    if ($rsid === '') continue;
    $globalScoreMap[$rcid . '__' . $rsid] = is_array($rec['scores'] ?? null) ? $rec['scores'] : [];
}
$initialGlobalStudentId = 'ALL';
if ($preferredStudentId !== '') {
    foreach ($globalStudentsForGrade as $gstu) {
        if ((string)($gstu['id'] ?? '') === $preferredStudentId) {
            $initialGlobalStudentId = $preferredStudentId;
            break;
        }
    }
}
if ($isLockStudent && $initialGlobalStudentId === 'ALL' && count($globalStudentsForGrade) === 1) {
    $initialGlobalStudentId = (string)$globalStudentsForGrade[0]['id'];
}

$isPakActiveForCurrentClass = ($selectedClassId !== '' && in_array($selectedClassId, $savedPakClassIds, true));
$visibleOrderCodes = $isPakActiveForCurrentClass
    ? $savedSubjectOrder
    : array_values(array_filter($savedSubjectOrder, static fn (string $c): bool => strtoupper($c) !== 'PAK'));

$specByCode = [];
foreach ($canonicalSemesterSubjects as $spec) {
    $specByCode[strtoupper($spec['code'])] = $spec;
}
$allSubjectsByCode = [];
foreach ($savedSubjectOrder as $code) {
    $upperCode = strtoupper($code);
    $spec = $specByCode[$upperCode] ?? null;
    if (!$spec) continue;
    $aliasSet = array_unique(array_merge(
        [strtolower($spec['name']), strtolower($spec['code'])],
        $spec['aliases']
    ));
    $matched = null;
    foreach ($sourceSubjItems as $item) {
        if (!is_array($item)) continue;
        $n = strtolower(trim((string)($item['name'] ?? '')));
        $c = strtolower(trim((string)($item['code'] ?? '')));
        if (in_array($n, $aliasSet, true) || ($c !== '' && in_array($c, $aliasSet, true))) {
            $matched = $item;
            break;
        }
    }
    $kkmVal = ($matched && is_numeric($matched['kkm'] ?? null)) ? (int)round((float)$matched['kkm']) : 75;
    $allAliases = $spec['aliases'];
    if ($matched && trim((string)($matched['name'] ?? '')) !== '') {
        $allAliases[] = strtolower(trim((string)($matched['name'])));
    }
    if ($matched && trim((string)($matched['code'] ?? '')) !== '') {
        $allAliases[] = strtolower(trim((string)($matched['code'])));
    }
    $allSubjectsByCode[$upperCode] = [
        'key' => $spec['name'],
        'code' => $spec['code'],
        'name' => $spec['name'],
        'kkm' => ($kkmVal > 0 && $kkmVal <= 100) ? $kkmVal : 75,
        'teacherName' => trim((string)($matched['teacherName'] ?? '')),
        'aliases' => array_values(array_unique($allAliases)),
    ];
}

$activeSubjects = [];
foreach ($visibleOrderCodes as $code) {
    $upperCode = strtoupper($code);
    if (isset($allSubjectsByCode[$upperCode])) {
        $activeSubjects[] = $allSubjectsByCode[$upperCode];
    }
}

$sectionTitle = $raportSemesterSection === 'rekap'
    ? 'Raport-Semester — Rekap Nilai'
    : ($raportSemesterSection === 'peringkat-global'
        ? 'Raport-Semester — Peringkat Global'
        : ($raportSemesterSection === 'peringkat'
            ? 'Raport-Semester — Data Peringkat Kelas'
            : 'Raport-Semester — Input Data Nilai'));

$activeMapelCount = count($activeSubjects);
$sectionDesc = $raportSemesterSection === 'rekap'
    ? "Rekapitulasi nilai raport semester seluruh {$activeMapelCount} mata pelajaran beserta jumlah nilai, rata-rata, dan ketuntasan KKM."
    : ($raportSemesterSection === 'peringkat-global'
        ? 'Pemeringkatan global siswa lintas kelas pada tingkat terpilih berdasarkan rata-rata dan jumlah nilai raport semester.'
        : ($raportSemesterSection === 'peringkat'
            ? 'Pemeringkatan siswa dalam kelas berdasarkan rata-rata nilai dan jumlah nilai raport semester.'
            : "Pengisian nilai raport semester untuk {$activeMapelCount} mata pelajaran sesuai urutan kurikulum."));
?>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.8.4/jspdf.plugin.autotable.min.js"></script>
<style>
@keyframes rsemFadeUp {
  from { opacity: 0; transform: translateY(10px); }
  to { opacity: 1; transform: translateY(0); }
}
@keyframes rsemGradientShift {
  0% { background-position: 0% 50%; }
  50% { background-position: 100% 50%; }
  100% { background-position: 0% 50%; }
}
@keyframes rsemFloatOrb {
  from { transform: translate3d(0, 0, 0) scale(1); }
  to { transform: translate3d(14px, -10px, 0) scale(1.06); }
}
@keyframes rsemBarGrow {
  from { transform: scaleX(0); }
  to { transform: scaleX(1); }
}
@keyframes rsemShimmerSweep {
  0% { transform: translate3d(-120%, 0, 0); }
  60%, 100% { transform: translate3d(220%, 0, 0); }
}
.rsem-fade-up { animation: rsemFadeUp 0.42s cubic-bezier(0.16, 1, 0.3, 1) both; }
.rsem-stagger-1 { animation-delay: 45ms; }
.rsem-stagger-2 { animation-delay: 105ms; }
.rsem-stagger-3 { animation-delay: 165ms; }
.rsem-stagger-4 { animation-delay: 225ms; }
.rsem-animated-gradient { background-size: 200% 200%; animation: rsemGradientShift 12s ease infinite; }
.rsem-float-orb { animation: rsemFloatOrb 7s ease-in-out infinite alternate; }
.rsem-float-orb-reverse { animation: rsemFloatOrb 9s ease-in-out infinite alternate-reverse; }
.rsem-bar-grow { transform-origin: left center; animation: rsemBarGrow 0.65s cubic-bezier(0.16, 1, 0.3, 1) both; }
.rsem-shimmer-sweep { animation: rsemShimmerSweep 4.2s ease-in-out infinite; }
@media (prefers-reduced-motion: reduce) {
  .rsem-fade-up, .rsem-animated-gradient, .rsem-float-orb, .rsem-float-orb-reverse, .rsem-bar-grow, .rsem-shimmer-sweep {
    animation: none !important;
  }
}
@media print {
  @page {
    size: A4 landscape;
    margin: 10mm;
  }
  .rsem-print-header { display: block !important; }
  .rsem-table th, .rsem-table td {
    font-size: 9px !important;
    padding: 4px 5px !important;
  }
}
</style>

<div class="space-y-2.5">
  <!-- Print Header -->
  <div class="hidden rsem-print-header border-b-2 border-slate-800 pb-3 mb-4">
    <div class="text-center">
      <div class="text-sm font-bold uppercase"><?= e((string)($stsSettings['schoolName'] ?? 'Sekolah')) ?></div>
      <div class="text-base font-extrabold uppercase mt-0.5"><?= e($sectionTitle) ?></div>
      <div class="text-xs text-slate-700 mt-1">
        <?php if ($raportSemesterSection === 'peringkat-global'): ?>
          Tingkat: <?= e($selectedGrade ?: 'Lintas Kelas') ?> |
        <?php else: ?>
          Kelas: <?= e((string)($currentClass['name'] ?? '—')) ?> | Wali Kelas: <?= e($homeroomName) ?> |
        <?php endif; ?>
        Tahun Ajaran: <?= e($selectedAcademicYear) ?> | <?= e($selectedSemester) ?>
      </div>
    </div>
  </div>

  <?php if ($raportSemesterSection === 'peringkat-global'): ?>
    <!-- Vibrant Animated Hero Banner for Peringkat Global -->
    <div class="print:hidden relative overflow-hidden rounded-xl bg-gradient-to-br from-indigo-600 via-violet-600 to-fuchsia-600 rsem-animated-gradient text-white px-4 py-2.5 md:px-4 md:py-3 shadow-lg rsem-fade-up">
      <div aria-hidden="true" class="pointer-events-none absolute -top-14 -right-10 w-60 h-60 rounded-full bg-amber-300/25 blur-3xl rsem-float-orb"></div>
      <div aria-hidden="true" class="pointer-events-none absolute -bottom-16 left-1/4 w-56 h-56 rounded-full bg-cyan-300/20 blur-3xl rsem-float-orb-reverse"></div>
      <div aria-hidden="true" class="pointer-events-none absolute inset-y-0 left-0 w-1/3 bg-gradient-to-r from-transparent via-white/15 to-transparent -skew-x-12 rsem-shimmer-sweep"></div>
      <div class="relative flex flex-col lg:flex-row lg:items-center lg:justify-between gap-2">
        <div class="space-y-1.5 max-w-2xl">
          <div class="flex flex-wrap items-center gap-2 text-[11px] font-semibold text-indigo-100">
            <span class="inline-flex items-center gap-1 text-white">
              <i data-lucide="sparkles" class="w-3.5 h-3.5 text-amber-300"></i>
              <?= $selectedGrade !== '' ? 'Tingkat ' . e($selectedGrade) : 'Lintas Kelas' ?>
            </span>
            <span aria-hidden="true">&middot;</span>
            <span class="font-mono tabular-nums"><?= count($classesByGrade) ?> kelas</span>
            <span aria-hidden="true">&middot;</span>
            <span class="font-mono tabular-nums"><?= count($globalStudentsForGrade) ?> siswa aktif</span>
            <span aria-hidden="true">&middot;</span>
            <span><?= e($selectedAcademicYear) ?> (<?= e($selectedSemester) ?>)</span>
          </div>
          <h2 class="text-xl md:text-lg sm:text-xl font-extrabold tracking-tight text-white flex items-center gap-2.5">
            <span class="p-2 rounded-xl bg-white/20 border border-white/25 shadow-sm shrink-0">
              <i data-lucide="trophy" class="w-5 h-5 text-amber-300"></i>
            </span>
            <span><?= e($sectionTitle) ?></span>
          </h2>
          <p class="text-xs md:text-sm text-indigo-100/95 leading-snug"><?= e($sectionDesc) ?></p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5 shrink-0">
          <button type="button" onclick="rsemExportPeringkatGlobalExcel()" <?= count($globalStudentsForGrade) === 0 ? 'disabled' : '' ?>
                  class="inline-flex items-center gap-1.5 px-3.5 py-2 text-xs font-bold text-emerald-900 bg-white hover:bg-emerald-50 rounded-xl shadow-sm transition-colors disabled:opacity-50 cursor-pointer whitespace-nowrap">
            <i data-lucide="file-spreadsheet" class="w-4 h-4 text-emerald-600"></i>
            Export Excel (.xlsx)
          </button>
          <button type="button" onclick="rsemExportPeringkatGlobalPdf()" <?= count($globalStudentsForGrade) === 0 ? 'disabled' : '' ?>
                  class="inline-flex items-center gap-1.5 px-3.5 py-2 text-xs font-bold text-white bg-gradient-to-r from-amber-500 to-orange-500 hover:from-amber-600 hover:to-orange-600 border border-white/25 rounded-xl shadow-md transition-colors disabled:opacity-50 cursor-pointer whitespace-nowrap">
            <i data-lucide="file-text" class="w-4 h-4"></i>
            Export PDF
          </button>
        </div>
      </div>
    </div>

    <!-- Rainbow-Topped Filter Card for Peringkat Global -->
    <div class="print:hidden bg-white border border-indigo-200/80 rounded-xl overflow-hidden shadow-sm rsem-fade-up rsem-stagger-1">
      <div class="h-1 bg-gradient-to-r from-indigo-500 via-violet-500 to-amber-500"></div>
      <form method="get" class="p-2.5 sm:p-3 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
        <input type="hidden" name="menu" value="raport-semester-peringkat-global">
        <?php if ($isLockClass): ?>
          <input type="hidden" name="grade" value="<?= e($selectedGrade) ?>">
        <?php endif; ?>
        <div class="rounded-xl bg-gradient-to-br from-sky-50/90 to-cyan-50/70 border border-sky-200/80 p-3">
          <label for="rsem-global-grade-filter" class="block text-[11px] font-bold tracking-wide text-sky-900 mb-1.5">
            1. Tingkat Kelas <?php if ($isLockClass): ?><i data-lucide="lock" class="inline w-3 h-3 text-amber-600 ml-0.5"></i><?php endif; ?>
          </label>
          <select id="rsem-global-grade-filter" name="grade" onchange="this.form.submit()" <?= $isLockClass ? 'disabled' : '' ?>
                  class="w-full px-3 py-2 text-xs font-semibold bg-white border border-sky-200 rounded-lg text-slate-800 focus:outline-none focus:ring-2 focus:ring-sky-500/30 disabled:bg-slate-100 disabled:text-slate-500">
            <?php foreach ($gradeLevels as $lvl): ?>
              <option value="<?= e($lvl) ?>" <?= $selectedGrade === $lvl ? 'selected' : '' ?>>Tingkat <?= e($lvl) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="rounded-xl bg-gradient-to-br from-violet-50/90 to-indigo-50/70 border border-violet-200/80 p-3">
          <label for="rsem-global-student-filter" class="block text-[11px] font-bold tracking-wide text-violet-900 mb-1.5">
            2. Pilih Nama Siswa <?php if ($isLockStudent): ?><i data-lucide="lock" class="inline w-3 h-3 text-amber-600 ml-0.5"></i><?php endif; ?>
          </label>
          <select id="rsem-global-student-filter" onchange="rsemRenderCurrentSection()" <?= $isLockStudent ? 'disabled' : '' ?>
                  class="w-full px-3 py-2 text-xs font-semibold bg-white border border-violet-200 rounded-lg text-slate-800 focus:outline-none focus:ring-2 focus:ring-violet-500/30 disabled:bg-slate-100 disabled:text-slate-500">
            <?php if (!$isLockStudent): ?>
              <option value="ALL" <?= $initialGlobalStudentId === 'ALL' ? 'selected' : '' ?>>Semua Siswa (<?= count($globalStudentsForGrade) ?>)</option>
            <?php endif; ?>
            <?php foreach ($globalStudentsForGrade as $gstu):
              $gclsName = $globalClassNameById[(string)($gstu['classId'] ?? '')] ?? '';
            ?>
              <option value="<?= e((string)$gstu['id']) ?>" <?= $initialGlobalStudentId === (string)$gstu['id'] ? 'selected' : '' ?>>
                <?= e((string)$gstu['name']) ?><?= $gclsName !== '' ? ' — ' . e($gclsName) : '' ?> (<?= e((string)($gstu['nis'] ?? '')) ?>)
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="rounded-xl bg-gradient-to-br from-emerald-50/90 to-teal-50/70 border border-emerald-200/80 p-3">
          <label for="rsem-global-search-input" class="block text-[11px] font-bold tracking-wide text-emerald-900 mb-1.5">
            3. Cari Cepat Siswa / Kelas
          </label>
          <input id="rsem-global-search-input" type="text" oninput="rsemRenderCurrentSection()"
                 placeholder="Ketik nama, NIS, atau kelas..."
                 class="w-full px-3 py-2 text-xs font-medium bg-white border border-emerald-200 rounded-lg text-slate-800 focus:outline-none focus:ring-2 focus:ring-emerald-500/30">
        </div>
      </form>
    </div>
  <?php else: ?>
    <?php if ($raportSemesterSection === 'rekap'): ?>
      <!-- Vibrant Animated Hero Banner for Raport-Semester — Rekap Nilai -->
      <div class="print:hidden relative overflow-hidden rounded-xl bg-gradient-to-br from-emerald-600 via-teal-600 to-cyan-600 rsem-animated-gradient text-white px-4 py-2.5 md:px-4 md:py-3 shadow-lg rsem-fade-up">
        <div aria-hidden="true" class="pointer-events-none absolute -top-14 -right-10 w-60 h-60 rounded-full bg-amber-300/20 blur-3xl rsem-float-orb"></div>
        <div aria-hidden="true" class="pointer-events-none absolute -bottom-16 left-1/4 w-56 h-56 rounded-full bg-sky-300/25 blur-3xl rsem-float-orb-reverse"></div>
        <div aria-hidden="true" class="pointer-events-none absolute inset-y-0 left-0 w-1/3 bg-gradient-to-r from-transparent via-white/15 to-transparent -skew-x-12 rsem-shimmer-sweep"></div>
        <div class="relative flex flex-col lg:flex-row lg:items-center lg:justify-between gap-2">
          <div class="space-y-1.5 max-w-2xl">
            <div class="flex flex-wrap items-center gap-2 text-[11px] font-semibold text-emerald-50/95">
              <span>Kelas <?= e((string)($currentClass['name'] ?? '—')) ?></span>
              <span aria-hidden="true">&middot;</span>
              <span>Wali Kelas <?= e($homeroomName) ?></span>
              <span aria-hidden="true">&middot;</span>
              <span class="font-mono tabular-nums"><?= count($activeSubjects) ?> mapel<?= $isPakActiveForCurrentClass ? ' (+PAK)' : '' ?></span>
              <span aria-hidden="true">&middot;</span>
              <span><?= e($selectedAcademicYear) ?> (<?= e($selectedSemester) ?>)</span>
            </div>
            <h2 class="text-xl md:text-lg sm:text-xl font-extrabold tracking-tight text-white flex items-center gap-2.5">
              <span class="p-2 rounded-xl bg-white/20 border border-white/25 shadow-sm shrink-0">
                <i data-lucide="book-open" class="w-5 h-5 text-amber-200"></i>
              </span>
              <span><?= e($sectionTitle) ?></span>
            </h2>
            <p class="text-xs md:text-sm text-emerald-50/95 leading-snug"><?= e($sectionDesc) ?></p>
          </div>

          <div class="flex flex-wrap items-center gap-2.5 shrink-0">
            <?php if (count($activeSubjects) > 0 && count($classStudents) > 0): ?>
              <button type="button" onclick="rsemExportRekapExcel()"
                      class="inline-flex items-center gap-1.5 px-3.5 py-2 text-xs font-bold text-emerald-900 bg-white hover:bg-emerald-50 rounded-xl shadow-sm transition-colors cursor-pointer whitespace-nowrap shrink-0">
                <i data-lucide="file-spreadsheet" class="w-4 h-4 text-emerald-600"></i>
                Export Excel (.xlsx)
              </button>
              <button type="button" onclick="rsemExportRekapPdf()"
                      class="inline-flex items-center gap-1.5 px-3.5 py-2 text-xs font-bold text-white bg-gradient-to-r from-indigo-600 to-violet-600 hover:from-indigo-700 hover:to-violet-700 border border-white/25 rounded-xl shadow-md transition-colors cursor-pointer whitespace-nowrap shrink-0">
                <i data-lucide="file-text" class="w-4 h-4"></i>
                Export PDF
              </button>
            <?php endif; ?>
          </div>
        </div>
      </div>
    <?php elseif ($raportSemesterSection === 'peringkat'): ?>
      <!-- Vibrant Animated Hero Banner for Raport-Semester — Data Peringkat Kelas -->
      <div class="print:hidden relative overflow-hidden rounded-xl bg-gradient-to-br from-amber-500 via-orange-500 to-rose-500 rsem-animated-gradient text-white px-4 py-2.5 md:px-4 md:py-3 shadow-lg rsem-fade-up">
        <div aria-hidden="true" class="pointer-events-none absolute -top-14 -right-10 w-60 h-60 rounded-full bg-yellow-200/30 blur-3xl rsem-float-orb"></div>
        <div aria-hidden="true" class="pointer-events-none absolute -bottom-16 left-1/4 w-56 h-56 rounded-full bg-violet-300/25 blur-3xl rsem-float-orb-reverse"></div>
        <div aria-hidden="true" class="pointer-events-none absolute inset-y-0 left-0 w-1/3 bg-gradient-to-r from-transparent via-white/15 to-transparent -skew-x-12 rsem-shimmer-sweep"></div>
        <div class="relative flex flex-col lg:flex-row lg:items-center lg:justify-between gap-2">
          <div class="space-y-1.5 max-w-2xl">
            <div class="flex flex-wrap items-center gap-2 text-[11px] font-semibold text-amber-50/95">
              <span>Kelas <?= e((string)($currentClass['name'] ?? '—')) ?></span>
              <span aria-hidden="true">&middot;</span>
              <span>Wali Kelas <?= e($homeroomName) ?></span>
              <span aria-hidden="true">&middot;</span>
              <span class="font-mono tabular-nums"><?= count($classStudents) ?> siswa</span>
              <span aria-hidden="true">&middot;</span>
              <span><?= e($selectedAcademicYear) ?> (<?= e($selectedSemester) ?>)</span>
            </div>
            <h2 class="text-xl md:text-lg sm:text-xl font-extrabold tracking-tight text-white flex items-center gap-2.5">
              <span class="p-2 rounded-xl bg-white/20 border border-white/25 shadow-sm shrink-0">
                <i data-lucide="trophy" class="w-5 h-5 text-yellow-200"></i>
              </span>
              <span><?= e($sectionTitle) ?></span>
            </h2>
            <p class="text-xs md:text-sm text-amber-50/95 leading-snug"><?= e($sectionDesc) ?></p>
          </div>

          <div class="flex flex-wrap items-center gap-2.5 shrink-0">
            <?php if (count($activeSubjects) > 0 && count($classStudents) > 0): ?>
              <button type="button" onclick="rsemExportPeringkatExcel()"
                      class="inline-flex items-center gap-1.5 px-3.5 py-2 text-xs font-bold text-emerald-900 bg-white hover:bg-emerald-50 rounded-xl shadow-sm transition-colors cursor-pointer whitespace-nowrap shrink-0">
                <i data-lucide="file-spreadsheet" class="w-4 h-4 text-emerald-600"></i>
                Export Excel (.xlsx)
              </button>
              <button type="button" onclick="rsemExportPeringkatPdf()"
                      class="inline-flex items-center gap-1.5 px-3.5 py-2 text-xs font-bold text-white bg-gradient-to-r from-indigo-600 to-violet-600 hover:from-indigo-700 hover:to-violet-700 border border-white/25 rounded-xl shadow-md transition-colors cursor-pointer whitespace-nowrap shrink-0">
                <i data-lucide="file-text" class="w-4 h-4"></i>
                Export PDF
              </button>
            <?php endif; ?>
          </div>
        </div>
      </div>
    <?php else: ?>
      <div class="print:hidden relative overflow-hidden rounded-xl bg-gradient-to-br from-teal-600 via-emerald-600 to-cyan-600 rsem-animated-gradient text-white px-4 py-2.5 md:px-4 md:py-3 shadow-sm rsem-fade-up">
        <div aria-hidden="true" class="pointer-events-none absolute -top-12 -right-8 w-44 h-44 rounded-full bg-white/15 blur-2xl"></div>
        <div aria-hidden="true" class="pointer-events-none absolute -bottom-12 left-1/3 w-40 h-40 rounded-full bg-lime-300/25 blur-2xl"></div>
        <div class="relative space-y-0.5 min-w-0">
          <div class="flex flex-wrap items-center gap-1.5 text-[10.5px] font-semibold text-emerald-100">
            <i data-lucide="book-open" class="w-3.5 h-3.5 shrink-0"></i>
            <span>Input Nilai Semester</span>
            <span aria-hidden="true">·</span>
            <span class="font-mono tabular-nums bg-white/15 px-1.5 py-0.5 rounded-md"><?= count($activeSubjects) ?> Mata Pelajaran</span>
          </div>
          <h2 class="text-base md:text-lg font-bold tracking-tight text-white leading-tight"><?= e($sectionTitle) ?></h2>
          <p class="text-[11px] text-white/90 leading-snug"><?= e($sectionDesc) ?></p>
        </div>
      </div>
    <?php endif; ?>

  <!-- Header + Filter Controls (Identik dengan RaportSemesterView.tsx) -->
  <div class="<?= $raportSemesterSection === 'rekap' ? 'print:hidden bg-white border border-teal-200/80 rounded-xl overflow-hidden shadow-2xs rsem-fade-up rsem-stagger-1 flex flex-col gap-2 pb-2.5' : ($raportSemesterSection === 'peringkat' ? 'print:hidden bg-white border border-amber-200/80 rounded-xl overflow-hidden shadow-2xs rsem-fade-up rsem-stagger-1 flex flex-col gap-2 pb-2.5' : 'print:hidden bg-gradient-to-r from-teal-50/90 via-white to-emerald-50/80 border border-teal-200/80 rounded-xl px-3 py-2 flex flex-col gap-2 shadow-2xs') ?>">
    <?php if ($raportSemesterSection === 'rekap'): ?>
      <div class="h-1 bg-gradient-to-r from-emerald-500 via-teal-500 to-sky-500"></div>
    <?php elseif ($raportSemesterSection === 'peringkat'): ?>
      <div class="h-1 bg-gradient-to-r from-amber-500 via-orange-500 to-rose-500"></div>
    <?php endif; ?>
    <div class="hidden">
      <div class="flex flex-wrap items-center gap-2">
        <h2 class="text-base font-bold text-slate-900"><?= e($sectionTitle) ?></h2>
      </div>
      <p class="text-xs text-slate-600 mt-0.5"><?= e($sectionDesc) ?></p>
    </div>

    <!-- Action buttons per section -->
    <div class="<?= in_array($raportSemesterSection, ['rekap', 'peringkat'], true) ? 'px-4 sm:px-5 pt-1 flex flex-wrap items-center justify-between gap-2' : 'flex flex-wrap items-center justify-between gap-2' ?>">
      <div class="text-xs text-slate-600 flex flex-wrap items-center gap-x-3 gap-y-1">
        <span>Kelas: <strong class="text-slate-900"><?= e((string)($currentClass['name'] ?? '—')) ?></strong></span>
        <span>·</span>
        <span>Wali Kelas: <strong class="text-slate-900"><?= e($homeroomName) ?></strong></span>
        <span>·</span>
        <span>
          Susunan Mapel:
          <strong class="text-teal-800">
            <?= count($activeSubjects) ?> Mata Pelajaran <?= $isPakActiveForCurrentClass ? '(Termasuk PAK)' : 'Standar' ?>
          </strong>
        </span>
        <?php if (!$isReadOnly && $selectedClassId !== ''): ?>
          <span>·</span>
          <button type="button"
                  id="rsem-quick-pak-btn"
                  data-class-id="<?= e($selectedClassId) ?>"
                  data-class-name="<?= e((string)($currentClass['name'] ?? $selectedClassId)) ?>"
                  data-next-enable="<?= $isPakActiveForCurrentClass ? '0' : '1' ?>"
                  onclick="rsemSetPakClass(this.dataset.classId, this.dataset.nextEnable === '1', this.dataset.className, this)"
                  title="<?= $isPakActiveForCurrentClass ? 'Klik untuk menonaktifkan Kolom 12 (PAK) pada kelas ini' : 'Klik untuk mengaktifkan Kolom 12 (PAK) pada kelas ini' ?>"
                  class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-md border text-[11px] font-semibold transition-colors cursor-pointer disabled:opacity-60 <?= $isPakActiveForCurrentClass ? 'bg-emerald-50 text-emerald-800 border-emerald-200 hover:bg-emerald-100' : 'bg-amber-50 text-amber-800 border-amber-200 hover:bg-amber-100' ?>">
            <span>Kolom 12 (PAK): <?= $isPakActiveForCurrentClass ? 'Aktif' : 'Tidak Aktif' ?></span>
            <span class="px-1.5 py-0.5 rounded text-[10px] font-bold <?= $isPakActiveForCurrentClass ? 'bg-emerald-600 text-white' : 'bg-teal-600 text-white' ?>">
              <?= $isPakActiveForCurrentClass ? 'Nonaktifkan' : 'Aktifkan' ?>
            </span>
          </button>
        <?php endif; ?>
      </div>

      <div class="<?= in_array($raportSemesterSection, ['rekap', 'peringkat'], true) ? 'hidden' : 'flex flex-wrap items-center gap-2' ?>">
        <?php if (!$isReadOnly && $raportSemesterSection === 'input'): ?>
          <button type="button" onclick="rsemToggleColSettings()" id="rsem-col-settings-btn"
                  class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-teal-800 bg-teal-50 hover:bg-teal-100 border border-teal-200 rounded-xl cursor-pointer">
            <i data-lucide="settings-2" class="w-3.5 h-3.5"></i>
            Atur Kolom <?= $isPakActiveForCurrentClass ? '(12 Mapel)' : '(11 Mapel)' ?>
          </button>
        <?php endif; ?>
        <?php if ($raportSemesterSection === 'input' && !$isReadOnly && count($activeSubjects) > 0 && count($classStudents) > 0): ?>
          <button type="button" onclick="rsemDownloadTemplate()"
                  class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-slate-700 bg-white hover:bg-slate-50 border border-slate-300 rounded-xl cursor-pointer">
            <i data-lucide="download" class="w-3.5 h-3.5 text-teal-600"></i>
            Template Excel (.xlsx)
          </button>
          <label class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-slate-700 bg-white hover:bg-slate-50 border border-slate-300 rounded-xl cursor-pointer">
            <i data-lucide="upload" class="w-3.5 h-3.5 text-indigo-600"></i>
            Import Excel
            <input type="file" id="rsem-import-file" accept=".xlsx,.xls,.csv" class="hidden" onchange="rsemImportExcel(this)">
          </label>
          <button type="button" id="rsem-reset-btn" onclick="rsemResetDrafts()"
                  class="hidden inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-slate-700 bg-amber-50 hover:bg-amber-100 border border-amber-200 rounded-xl cursor-pointer">
            <i data-lucide="rotate-ccw" class="w-3.5 h-3.5 text-amber-600"></i>
            <span id="rsem-reset-label">Reset</span>
          </button>
          <button type="button" id="rsem-save-btn" onclick="rsemSaveAll()"
                  class="inline-flex items-center gap-1.5 px-4 py-1.5 text-xs font-semibold text-white bg-gradient-to-r from-teal-600 to-emerald-600 hover:from-teal-700 hover:to-emerald-700 rounded-xl shadow-xs cursor-pointer">
            <i data-lucide="save" class="w-3.5 h-3.5"></i>
            <span id="rsem-save-label">Simpan Nilai</span>
          </button>
        <?php endif; ?>
        <?php if ($raportSemesterSection === 'input' && !$isReadOnly): ?>
          <button type="button" id="rsem-delete-all-btn" onclick="rsemOpenDeleteAllModal()"
                  class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-rose-700 bg-rose-50 hover:bg-rose-100 border border-rose-200 rounded-xl shadow-xs cursor-pointer">
            <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
            Hapus Data Semua
          </button>
        <?php endif; ?>
        <?php if ($raportSemesterSection === 'rekap' && count($activeSubjects) > 0 && count($classStudents) > 0): ?>
          <button type="button" onclick="rsemExportRekapExcel()"
                  class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-emerald-800 bg-emerald-50 hover:bg-emerald-100 border border-emerald-200 rounded-xl cursor-pointer">
            <i data-lucide="file-spreadsheet" class="w-3.5 h-3.5"></i>
            Export Excel (.xlsx)
          </button>
          <button type="button" onclick="rsemExportRekapPdf()"
                  class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-white bg-gradient-to-r from-teal-600 to-emerald-600 hover:from-teal-700 hover:to-emerald-700 rounded-xl shadow-xs cursor-pointer">
            <i data-lucide="file-text" class="w-3.5 h-3.5"></i>
            Export PDF
          </button>
        <?php elseif ($raportSemesterSection === 'peringkat' && count($activeSubjects) > 0 && count($classStudents) > 0): ?>
          <button type="button" onclick="rsemExportPeringkatExcel()"
                  class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-emerald-800 bg-emerald-50 hover:bg-emerald-100 border border-emerald-200 rounded-xl cursor-pointer">
            <i data-lucide="file-spreadsheet" class="w-3.5 h-3.5"></i>
            Export Excel (.xlsx)
          </button>
          <button type="button" onclick="rsemExportPeringkatPdf()"
                  class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-white bg-gradient-to-r from-amber-600 to-orange-600 hover:from-amber-700 hover:to-orange-700 rounded-xl shadow-xs cursor-pointer">
            <i data-lucide="file-text" class="w-3.5 h-3.5"></i>
            Export PDF
          </button>
        <?php endif; ?>
      </div>
    </div>

    <?php if (!$isReadOnly && $raportSemesterSection === 'input'): ?>
      <!-- Panel Pengaturan Urutan Kolom 1-11 & Kolom 12 (PAK) Per Kelas -->
      <div id="rsem-col-settings-panel" class="hidden bg-white/95 border border-teal-200 rounded-xl p-2.5 space-y-2 shadow-xs">
        <div class="space-y-2">
          <div class="flex flex-wrap items-start justify-between gap-2">
            <div>
              <div class="text-xs font-bold text-slate-900 flex items-center gap-1.5">
                <i data-lucide="list-ordered" class="w-4 h-4 text-teal-600"></i>
                Atur Urutan Kolom Mata Pelajaran (1–<?= $isPakActiveForCurrentClass ? 12 : 11 ?>)
              </div>
              <p class="text-[11px] text-slate-600 mt-0.5">
                Pilih nomor posisi <strong>1–<?= $isPakActiveForCurrentClass ? 12 : 11 ?></strong> atau gunakan tombol naik/turun untuk menyusun urutan kolom pada Tabel Input Nilai, Rekap Nilai, dan Export.
              </p>
            </div>
            <div class="flex items-center gap-2">
              <span id="rsem-order-dirty-badge" class="hidden px-2 py-0.5 text-[11px] font-semibold rounded-md bg-amber-50 text-amber-800 border border-amber-200">
                Urutan belum disimpan
              </span>
              <button type="button" onclick="rsemToggleColSettings()" class="p-1 text-slate-400 hover:text-slate-700 hover:bg-slate-100 rounded-lg cursor-pointer" aria-label="Tutup pengaturan kolom">
                <i data-lucide="x" class="w-4 h-4"></i>
              </button>
            </div>
          </div>

          <div id="rsem-order-grid" class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-2"></div>

          <div class="flex flex-wrap items-center justify-between gap-2 pt-1 border-t border-slate-200/80">
            <div class="text-[11px] text-slate-500 truncate">
              Pratinjau urutan: <span id="rsem-order-preview" class="font-mono font-semibold text-teal-800"></span>
            </div>
            <div class="flex flex-wrap items-center gap-2 shrink-0">
              <button type="button" id="rsem-order-reset-btn" onclick="rsemResetSubjectOrder()"
                      class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-slate-700 bg-slate-100 hover:bg-slate-200 border border-slate-200 rounded-lg disabled:opacity-50 cursor-pointer">
                <i data-lucide="rotate-ccw" class="w-3.5 h-3.5"></i>
                Reset Standar (1–11)
              </button>
              <button type="button" id="rsem-order-save-btn" onclick="rsemSaveSubjectOrder()"
                      class="inline-flex items-center gap-1.5 px-3.5 py-1.5 text-xs font-semibold text-white bg-teal-600 hover:bg-teal-700 rounded-lg shadow-xs disabled:opacity-50 cursor-pointer">
                <i data-lucide="save" class="w-3.5 h-3.5"></i>
                <span id="rsem-order-save-label">Simpan Urutan Kolom</span>
              </button>
            </div>
          </div>
        </div>

        <div class="pt-3 border-t border-emerald-200/80 space-y-2">
          <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
              <div class="text-xs font-bold text-slate-900 flex items-center gap-1.5">
                <i data-lucide="book-open" class="w-4 h-4 text-emerald-600"></i>
                Fungsi Khusus Kolom 12: PAK — Pendidikan Agama Kristen
              </div>
              <p class="text-[11px] text-slate-600 mt-0.5">
                Hanya kelas yang disetel <strong>Aktif</strong> yang akan menampilkan kolom ke-12 (<strong>PAK</strong>) pada tabel Raport-Semester dan ikut ditayangkan di Analisis Nilai TKA.
              </p>
            </div>
            <span id="rsem-pak-count-badge" class="px-2.5 py-0.5 text-[11px] font-semibold rounded-md bg-emerald-50 text-emerald-800 border border-emerald-200 font-mono">
              <?= count(array_filter($savedPakClassIds, static function (string $pid) use ($classes): bool {
                  foreach ($classes as $c) {
                      if ((string)($c['id'] ?? '') === $pid) return true;
                  }
                  return false;
              })) ?> / <?= count($classes) ?> Kelas Aktif
            </span>
          </div>
          <div id="rsem-pak-classes-grid" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2">
            <?php foreach ($classes as $cls):
              $cid = (string)($cls['id'] ?? '');
              $isClsPakActive = in_array($cid, $savedPakClassIds, true);
              $isCurCls = ($cid === $selectedClassId);
            ?>
              <div class="flex items-center justify-between gap-2 px-2.5 py-2 rounded-lg border text-xs <?= $isCurCls ? 'border-teal-300 bg-teal-50/50' : 'border-slate-200 bg-slate-50/50' ?>">
                <div class="min-w-0">
                  <div class="font-semibold text-slate-800 truncate">
                    <?= e((string)($cls['name'] ?? '')) ?>
                    <?php if ($isCurCls): ?><span class="ml-1 text-[10px] font-bold text-teal-700">(Dipilih)</span><?php endif; ?>
                  </div>
                  <div class="text-[10px] text-slate-500" data-pak-sub="<?= e($cid) ?>">
                    <?= $isClsPakActive ? '12 Kolom (PAK Aktif)' : '11 Kolom Standar' ?>
                  </div>
                </div>
                <div class="inline-flex rounded-lg bg-white p-0.5 border border-slate-200 shrink-0">
                  <button type="button"
                          data-class-id="<?= e($cid) ?>"
                          data-class-name="<?= e((string)($cls['name'] ?? $cid)) ?>"
                          onclick="rsemSetPakClass(this.dataset.classId, true, this.dataset.className, this)"
                          data-pak-on="<?= e($cid) ?>"
                          class="px-2 py-0.5 text-[11px] font-bold rounded-md transition-colors cursor-pointer disabled:opacity-60 <?= $isClsPakActive ? 'bg-emerald-600 text-white' : 'text-slate-600 hover:text-slate-900' ?>">
                    Aktif
                  </button>
                  <button type="button"
                          data-class-id="<?= e($cid) ?>"
                          data-class-name="<?= e((string)($cls['name'] ?? $cid)) ?>"
                          onclick="rsemSetPakClass(this.dataset.classId, false, this.dataset.className, this)"
                          data-pak-off="<?= e($cid) ?>"
                          class="px-2 py-0.5 text-[11px] font-bold rounded-md transition-colors cursor-pointer disabled:opacity-60 <?= !$isClsPakActive ? 'bg-rose-600 text-white' : 'text-slate-600 hover:text-slate-900' ?>">
                    Nonaktif
                  </button>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        </div>
      </div>
    <?php endif; ?>

    <!-- Filter Controls (3 Kolom: Tingkat, Kelas, Pilih Nama Siswa) -->
    <?php if ($raportSemesterSection === 'rekap'): ?>
      <form method="get" class="px-4 sm:px-5 pt-1 grid grid-cols-1 sm:grid-cols-3 gap-3">
        <input type="hidden" name="menu" value="raport-semester-rekap">
        <?php if ($isLockClass): ?>
          <input type="hidden" name="grade" value="<?= e($selectedGrade) ?>">
          <input type="hidden" name="classId" value="<?= e($selectedClassId) ?>">
        <?php endif; ?>
        <div class="rounded-xl bg-gradient-to-br from-sky-50/90 to-cyan-50/70 border border-sky-200/80 p-3">
          <label for="rsem-grade-filter" class="block text-[11px] font-bold tracking-wide text-sky-900 mb-1.5">
            1. Tingkat / Jenjang <?php if ($isLockClass): ?><i data-lucide="lock" class="inline w-3 h-3 text-amber-600 ml-0.5"></i><?php endif; ?>
          </label>
          <select id="rsem-grade-filter" name="grade" onchange="if (this.form.classId) this.form.classId.value=''; this.form.submit()" <?= $isLockClass ? 'disabled' : '' ?>
                  class="w-full px-3 py-2 text-xs font-semibold bg-white border border-sky-200 rounded-lg text-slate-800 focus:outline-none focus:ring-2 focus:ring-sky-500/30 disabled:bg-slate-100 disabled:text-slate-500">
            <?php foreach ($gradeLevels as $lvl): ?>
              <option value="<?= e($lvl) ?>" <?= $selectedGrade === $lvl ? 'selected' : '' ?>>Tingkat <?= e($lvl) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="rounded-xl bg-gradient-to-br from-teal-50/90 to-emerald-50/70 border border-teal-200/80 p-3">
          <label for="rsem-class-filter" class="block text-[11px] font-bold tracking-wide text-teal-900 mb-1.5">
            2. Kelas <?php if ($isLockClass): ?><i data-lucide="lock" class="inline w-3 h-3 text-amber-600 ml-0.5"></i><?php endif; ?>
          </label>
          <select id="rsem-class-filter" name="classId" onchange="this.form.submit()" <?= $isLockClass ? 'disabled' : '' ?>
                  class="w-full px-3 py-2 text-xs font-semibold bg-white border border-teal-200 rounded-lg text-slate-800 focus:outline-none focus:ring-2 focus:ring-teal-500/30 disabled:bg-slate-100 disabled:text-slate-500">
            <?php if (count($classesByGrade) === 0): ?>
              <option value="">Tidak ada kelas</option>
            <?php else: ?>
              <?php foreach ($classesByGrade as $c): ?>
                <option value="<?= e((string)$c['id']) ?>" <?= ($c['id'] ?? '') === $selectedClassId ? 'selected' : '' ?>>
                  <?= e((string)$c['name']) ?>
                </option>
              <?php endforeach; ?>
            <?php endif; ?>
          </select>
        </div>

        <div class="rounded-xl bg-gradient-to-br from-violet-50/90 to-indigo-50/70 border border-violet-200/80 p-3">
          <label for="rsem-student-filter" class="block text-[11px] font-bold tracking-wide text-violet-900 mb-1.5">
            3. Pilih Nama Siswa <?php if ($isLockStudent): ?><i data-lucide="lock" class="inline w-3 h-3 text-amber-600 ml-0.5"></i><?php endif; ?>
          </label>
          <select id="rsem-student-filter" onchange="rsemRenderCurrentSection()" <?= $isLockStudent ? 'disabled' : '' ?>
                  class="w-full px-3 py-2 text-xs font-semibold bg-white border border-violet-200 rounded-lg text-slate-800 focus:outline-none focus:ring-2 focus:ring-violet-500/30 disabled:bg-slate-100 disabled:text-slate-500">
            <?php if (!$isLockStudent): ?>
              <option value="ALL" <?= $initialSelectedStudentId === 'ALL' ? 'selected' : '' ?>>Semua Siswa (<?= count($classStudents) ?>)</option>
            <?php endif; ?>
            <?php foreach ($classStudents as $stu): ?>
              <option value="<?= e((string)$stu['id']) ?>" <?= $initialSelectedStudentId === (string)$stu['id'] ? 'selected' : '' ?>>
                <?= e((string)$stu['name']) ?> (<?= e((string)($stu['nis'] ?? '')) ?>)
              </option>
            <?php endforeach; ?>
          </select>
        </div>
      </form>
    <?php elseif ($raportSemesterSection === 'peringkat'): ?>
      <form method="get" class="px-4 sm:px-5 pt-1 grid grid-cols-1 sm:grid-cols-3 gap-3">
        <input type="hidden" name="menu" value="raport-semester-peringkat">
        <?php if ($isLockClass): ?>
          <input type="hidden" name="grade" value="<?= e($selectedGrade) ?>">
          <input type="hidden" name="classId" value="<?= e($selectedClassId) ?>">
        <?php endif; ?>
        <div class="rounded-xl bg-gradient-to-br from-sky-50/90 to-cyan-50/70 border border-sky-200/80 p-3">
          <label for="rsem-grade-filter" class="block text-[11px] font-bold tracking-wide text-sky-900 mb-1.5">
            1. Tingkat / Jenjang <?php if ($isLockClass): ?><i data-lucide="lock" class="inline w-3 h-3 text-amber-600 ml-0.5"></i><?php endif; ?>
          </label>
          <select id="rsem-grade-filter" name="grade" onchange="if (this.form.classId) this.form.classId.value=''; this.form.submit()" <?= $isLockClass ? 'disabled' : '' ?>
                  class="w-full px-3 py-2 text-xs font-semibold bg-white border border-sky-200 rounded-lg text-slate-800 focus:outline-none focus:ring-2 focus:ring-sky-500/30 disabled:bg-slate-100 disabled:text-slate-500">
            <?php foreach ($gradeLevels as $lvl): ?>
              <option value="<?= e($lvl) ?>" <?= $selectedGrade === $lvl ? 'selected' : '' ?>>Tingkat <?= e($lvl) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="rounded-xl bg-gradient-to-br from-amber-50/90 to-orange-50/70 border border-amber-200/80 p-3">
          <label for="rsem-class-filter" class="block text-[11px] font-bold tracking-wide text-amber-900 mb-1.5">
            2. Kelas <?php if ($isLockClass): ?><i data-lucide="lock" class="inline w-3 h-3 text-amber-600 ml-0.5"></i><?php endif; ?>
          </label>
          <select id="rsem-class-filter" name="classId" onchange="this.form.submit()" <?= $isLockClass ? 'disabled' : '' ?>
                  class="w-full px-3 py-2 text-xs font-semibold bg-white border border-amber-200 rounded-lg text-slate-800 focus:outline-none focus:ring-2 focus:ring-amber-500/30 disabled:bg-slate-100 disabled:text-slate-500">
            <?php if (count($classesByGrade) === 0): ?>
              <option value="">Tidak ada kelas</option>
            <?php else: ?>
              <?php foreach ($classesByGrade as $c): ?>
                <option value="<?= e((string)$c['id']) ?>" <?= ($c['id'] ?? '') === $selectedClassId ? 'selected' : '' ?>>
                  <?= e((string)$c['name']) ?>
                </option>
              <?php endforeach; ?>
            <?php endif; ?>
          </select>
        </div>

        <div class="rounded-xl bg-gradient-to-br from-violet-50/90 to-indigo-50/70 border border-violet-200/80 p-3">
          <label for="rsem-student-filter" class="block text-[11px] font-bold tracking-wide text-violet-900 mb-1.5">
            3. Pilih Nama Siswa <?php if ($isLockStudent): ?><i data-lucide="lock" class="inline w-3 h-3 text-amber-600 ml-0.5"></i><?php endif; ?>
          </label>
          <select id="rsem-student-filter" onchange="rsemRenderCurrentSection()" <?= $isLockStudent ? 'disabled' : '' ?>
                  class="w-full px-3 py-2 text-xs font-semibold bg-white border border-violet-200 rounded-lg text-slate-800 focus:outline-none focus:ring-2 focus:ring-violet-500/30 disabled:bg-slate-100 disabled:text-slate-500">
            <?php if (!$isLockStudent): ?>
              <option value="ALL" <?= $initialSelectedStudentId === 'ALL' ? 'selected' : '' ?>>Semua Siswa (<?= count($classStudents) ?>)</option>
            <?php endif; ?>
            <?php foreach ($classStudents as $stu): ?>
              <option value="<?= e((string)$stu['id']) ?>" <?= $initialSelectedStudentId === (string)$stu['id'] ? 'selected' : '' ?>>
                <?= e((string)$stu['name']) ?> (<?= e((string)($stu['nis'] ?? '')) ?>)
              </option>
            <?php endforeach; ?>
          </select>
        </div>
      </form>
    <?php else: ?>
      <form method="get" class="grid grid-cols-1 sm:grid-cols-3 gap-3 pt-1">
        <input type="hidden" name="menu" value="<?= e('raport-semester-' . $raportSemesterSection) ?>">
        <?php if ($isLockClass): ?>
          <input type="hidden" name="grade" value="<?= e($selectedGrade) ?>">
          <input type="hidden" name="classId" value="<?= e($selectedClassId) ?>">
        <?php endif; ?>
        <div>
          <label for="rsem-grade-filter" class="block text-[11px] font-semibold text-slate-600 mb-1">
            Tingkat <?php if ($isLockClass): ?><i data-lucide="lock" class="inline w-3 h-3 text-amber-600 ml-0.5"></i><?php endif; ?>
          </label>
          <select id="rsem-grade-filter" name="grade" onchange="if (this.form.classId) this.form.classId.value=''; this.form.submit()" <?= $isLockClass ? 'disabled' : '' ?>
                  class="w-full px-3 py-2 text-xs font-medium bg-white border border-slate-200 rounded-xl text-slate-800 focus:outline-none focus:ring-2 focus:ring-teal-500/30 disabled:bg-slate-100 disabled:text-slate-500">
            <?php foreach ($gradeLevels as $lvl): ?>
              <option value="<?= e($lvl) ?>" <?= $selectedGrade === $lvl ? 'selected' : '' ?>>Tingkat <?= e($lvl) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div>
          <label for="rsem-class-filter" class="block text-[11px] font-semibold text-slate-600 mb-1">
            Kelas <?php if ($isLockClass): ?><i data-lucide="lock" class="inline w-3 h-3 text-amber-600 ml-0.5"></i><?php endif; ?>
          </label>
          <select id="rsem-class-filter" name="classId" onchange="this.form.submit()" <?= $isLockClass ? 'disabled' : '' ?>
                  class="w-full px-3 py-2 text-xs font-medium bg-white border border-slate-200 rounded-xl text-slate-800 focus:outline-none focus:ring-2 focus:ring-teal-500/30 disabled:bg-slate-100 disabled:text-slate-500">
            <?php if (count($classesByGrade) === 0): ?>
              <option value="">Tidak ada kelas</option>
            <?php else: ?>
              <?php foreach ($classesByGrade as $c): ?>
                <option value="<?= e((string)$c['id']) ?>" <?= ($c['id'] ?? '') === $selectedClassId ? 'selected' : '' ?>>
                  <?= e((string)$c['name']) ?>
                </option>
              <?php endforeach; ?>
            <?php endif; ?>
          </select>
        </div>

        <div>
          <label for="rsem-student-filter" class="block text-[11px] font-semibold text-slate-600 mb-1">
            Pilih Nama Siswa <?php if ($isLockStudent): ?><i data-lucide="lock" class="inline w-3 h-3 text-amber-600 ml-0.5"></i><?php endif; ?>
          </label>
          <select id="rsem-student-filter" onchange="rsemRenderCurrentSection()" <?= $isLockStudent ? 'disabled' : '' ?>
                  class="w-full px-3 py-2 text-xs font-medium bg-white border border-slate-200 rounded-xl text-slate-800 focus:outline-none focus:ring-2 focus:ring-teal-500/30 disabled:bg-slate-100 disabled:text-slate-500">
            <?php if (!$isLockStudent): ?>
              <option value="ALL" <?= $initialSelectedStudentId === 'ALL' ? 'selected' : '' ?>>Semua Siswa (<?= count($classStudents) ?>)</option>
            <?php endif; ?>
            <?php foreach ($classStudents as $stu): ?>
              <option value="<?= e((string)$stu['id']) ?>" <?= $initialSelectedStudentId === (string)$stu['id'] ? 'selected' : '' ?>>
                <?= e((string)$stu['name']) ?> (<?= e((string)($stu['nis'] ?? '')) ?>)
              </option>
            <?php endforeach; ?>
          </select>
        </div>
      </form>
    <?php endif; ?>
  </div>
  <?php endif; ?>

  <!-- Feedback Banner (in-page, dismissible) -->
  <div id="rsem-feedback" class="hidden flex items-start gap-2.5 p-3.5 rounded-xl border text-xs font-medium"></div>

  <?php if ($isReadOnly && $raportSemesterSection === 'input'): ?>
    <div class="bg-sky-50 border border-sky-200 rounded-xl px-4 py-3 flex items-center gap-2.5 text-xs text-sky-900">
      <i data-lucide="lock" class="w-4 h-4 text-sky-600 shrink-0"></i>
      <span>Mode lihat saja untuk Portal Peserta Didik. Anda dapat melihat nilai dan peringkat Anda pada menu <strong>Rekap Nilai</strong> atau <strong>Data Peringkat Kelas</strong>.</span>
    </div>
  <?php endif; ?>

  <?php if ($raportSemesterSection === 'peringkat-global'): ?>
    <?php if (count($globalStudentsForGrade) === 0): ?>
      <div class="bg-white border border-slate-200 rounded-xl p-3 text-center space-y-2">
        <i data-lucide="graduation-cap" class="w-10 h-10 text-slate-400 mx-auto"></i>
        <h3 class="text-base font-bold text-slate-900">Belum Ada Siswa Aktif pada Cakupan Ini</h3>
        <p class="text-xs text-slate-500">Pilih tingkat lain atau tambahkan siswa aktif di menu Data Siswa.</p>
      </div>
    <?php else: ?>
      <div id="rsem-workspace" class="space-y-2.5"></div>
    <?php endif; ?>
  <?php elseif (count($activeSubjects) === 0): ?>
    <div class="bg-white border border-slate-200 rounded-xl p-3 text-center space-y-2">
      <i data-lucide="book-open" class="w-10 h-10 text-teal-500 mx-auto"></i>
      <h3 class="text-base font-bold text-slate-900">Data Mata Pelajaran Belum Tersedia</h3>
      <p class="text-xs text-slate-600 max-w-md mx-auto">
        Tambahkan hingga 11 mata pelajaran aktif di menu <strong>Mata Pelajaran</strong> agar tabel Raport-Semester menampilkan daftar mata pelajaran secara otomatis.
      </p>
      <?php if (!$isReadOnly && isMenuAllowed($user, 'mapel')): ?>
        <a href="index.php?menu=mapel" class="inline-flex items-center gap-2 px-4 py-2 text-xs font-semibold text-white bg-teal-600 hover:bg-teal-700 rounded-xl">
          Buka Data Mata Pelajaran
        </a>
      <?php endif; ?>
    </div>
  <?php elseif (count($classStudents) === 0): ?>
    <div class="bg-white border border-slate-200 rounded-xl p-3 text-center space-y-2">
      <i data-lucide="graduation-cap" class="w-10 h-10 text-slate-400 mx-auto"></i>
      <h3 class="text-base font-bold text-slate-900">Belum Ada Siswa Aktif di Kelas Ini</h3>
      <p class="text-xs text-slate-500">Pilih kelas lain atau tambahkan siswa aktif di menu Data Siswa.</p>
    </div>
  <?php else: ?>
    <div id="rsem-workspace" class="space-y-2.5"></div>
  <?php endif; ?>
</div>

<?php if ($raportSemesterSection === 'input' && !$isReadOnly): ?>
<div id="rsem-delete-all-modal" class="hidden fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-[1px] flex items-center justify-center p-2.5">
  <div class="bg-white rounded-xl border border-slate-200 shadow-2xl w-full max-w-md overflow-hidden">
    <div class="px-3 py-2 border-b border-rose-100 bg-rose-50/70 flex items-center justify-between gap-3">
      <div class="flex items-center gap-2.5">
        <div class="w-9 h-9 rounded-xl bg-rose-100 text-rose-700 flex items-center justify-center shrink-0">
          <i data-lucide="alert-triangle" class="w-5 h-5"></i>
        </div>
        <div>
          <h3 class="text-sm font-bold text-slate-900">Hapus Data Nilai Raport-Semester</h3>
          <p class="text-[11px] text-rose-700">Data yang dihapus dipindahkan ke Sampah dan dapat dipulihkan Admin.</p>
        </div>
      </div>
      <button type="button" onclick="rsemCloseDeleteAllModal()" class="text-slate-400 hover:text-slate-600 p-1 rounded-lg cursor-pointer">
        <i data-lucide="x" class="w-4 h-4"></i>
      </button>
    </div>

    <div class="p-3 space-y-2 text-xs text-slate-700">
      <p class="leading-relaxed">Pilih cakupan data nilai Raport-Semester yang ingin dihapus:</p>
      <label class="flex items-start gap-2.5 p-3 rounded-xl border border-rose-200 bg-rose-50/50 hover:bg-rose-50 cursor-pointer">
        <input type="radio" name="rsemDeleteAllScope" value="all" checked class="mt-0.5 accent-rose-600">
        <div>
          <div class="font-bold text-slate-900">Seluruh Data Semua Kelas</div>
          <div class="text-[11px] text-slate-600 mt-0.5">
            Menghapus seluruh catatan nilai Raport-Semester tersimpan (<span id="rsem-total-saved-count"><?= (int)$rsemTotalScoreCount ?></span> catatan) di semua kelas &amp; semester.
          </div>
        </div>
      </label>
      <?php if ($selectedClassId !== ''): ?>
        <label class="flex items-start gap-2.5 p-3 rounded-xl border border-slate-200 hover:bg-slate-50 cursor-pointer">
          <input type="radio" name="rsemDeleteAllScope" value="class" class="mt-0.5 accent-rose-600">
          <div>
            <div class="font-bold text-slate-900">Khusus Kelas <?= e((string)($currentClass['name'] ?? 'Terpilih')) ?> Saja</div>
            <div class="text-[11px] text-slate-600 mt-0.5">
              Hanya menghapus data nilai kelas terpilih pada <?= e($selectedAcademicYear) ?> · <?= e($selectedSemester) ?> (<span id="rsem-class-saved-count"><?= (int)$rsemClassScoreCount ?></span> catatan tersimpan).
            </div>
          </div>
        </label>
      <?php endif; ?>
    </div>

    <div class="px-3 py-2 bg-slate-50 border-t border-slate-100 flex items-center justify-end gap-2">
      <button type="button" id="rsem-delete-all-cancel" onclick="rsemCloseDeleteAllModal()"
              class="px-3.5 py-2 text-xs font-semibold text-slate-600 bg-white hover:bg-slate-100 border border-slate-300 rounded-xl cursor-pointer">
        Batal
      </button>
      <button type="button" id="rsem-delete-all-confirm" onclick="rsemConfirmDeleteAll()"
              class="inline-flex items-center gap-1.5 px-4 py-2 text-xs font-semibold text-white bg-rose-600 hover:bg-rose-700 rounded-xl shadow-xs cursor-pointer">
        <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
        <span id="rsem-delete-all-confirm-label">Ya, Hapus Data</span>
      </button>
    </div>
  </div>
</div>
<?php endif; ?>

<script>
(function () {
  const SECTION = <?= json_encode($raportSemesterSection, JSON_UNESCAPED_UNICODE) ?>;
  const CLASS_ID = <?= json_encode($selectedClassId, JSON_UNESCAPED_UNICODE) ?>;
  const CLASS_NAME = <?= json_encode((string)($currentClass['name'] ?? 'Kelas'), JSON_UNESCAPED_UNICODE) ?>;
  const SCHOOL_NAME = <?= json_encode((string)($stsSettings['schoolName'] ?? 'Sekolah'), JSON_UNESCAPED_UNICODE) ?>;
  const HOMEROOM = <?= json_encode($homeroomName, JSON_UNESCAPED_UNICODE) ?>;
  const ACADEMIC_YEAR = <?= json_encode($selectedAcademicYear, JSON_UNESCAPED_UNICODE) ?>;
  const SEMESTER = <?= json_encode($selectedSemester, JSON_UNESCAPED_UNICODE) ?>;
  const READ_ONLY = <?= $isReadOnly ? 'true' : 'false' ?>;
  const IS_PAK_ACTIVE = <?= $isPakActiveForCurrentClass ? 'true' : 'false' ?>;
  const DEFAULT_CORE_ORDER = <?= json_encode(SchoolRepository::defaultSemesterSubjectOrder(), JSON_UNESCAPED_UNICODE) ?>;
  const ALL_SUBJECTS_BY_CODE = <?= json_encode($allSubjectsByCode, JSON_UNESCAPED_UNICODE) ?>;
  let SAVED_SUBJECT_ORDER = <?= json_encode($savedSubjectOrder, JSON_UNESCAPED_UNICODE) ?>;
  let DRAFT_SUBJECT_ORDER = SAVED_SUBJECT_ORDER.slice();
  let SUBJECTS = <?= json_encode($activeSubjects, JSON_UNESCAPED_UNICODE) ?>;
  const STUDENTS = <?= json_encode(array_map(static fn (array $s): array => [
      'id' => (string)($s['id'] ?? ''),
      'nis' => (string)($s['nis'] ?? ''),
      'nisn' => (string)($s['nisn'] ?? ''),
      'name' => (string)($s['name'] ?? ''),
  ], $classStudents), JSON_UNESCAPED_UNICODE) ?>;
  let SAVED_SCORES = <?= json_encode($filteredScoreMap, JSON_UNESCAPED_UNICODE) ?>;
  let rsemTotalSavedCount = <?= (int)$rsemTotalScoreCount ?>;
  let rsemClassSavedCount = <?= (int)$rsemClassScoreCount ?>;
  let PAK_CLASS_IDS = <?= json_encode($savedPakClassIds, JSON_UNESCAPED_UNICODE) ?>;
  const SELECTED_GRADE = <?= json_encode($selectedGrade, JSON_UNESCAPED_UNICODE) ?>;
  const GLOBAL_CLASSES_COUNT = <?= count($classesByGrade) ?>;
  const GLOBAL_STUDENTS = <?= json_encode(array_map(static fn (array $s): array => [
      'id' => (string)($s['id'] ?? ''),
      'classId' => (string)($s['classId'] ?? ''),
      'className' => (string)($globalClassNameById[(string)($s['classId'] ?? '')] ?? '—'),
      'gradeLevel' => (string)($globalClassGradeById[(string)($s['classId'] ?? '')] ?? ($selectedGrade ?: 'Lainnya')),
      'nis' => (string)($s['nis'] ?? ''),
      'nisn' => (string)($s['nisn'] ?? ''),
      'name' => (string)($s['name'] ?? ''),
  ], $globalStudentsForGrade), JSON_UNESCAPED_UNICODE) ?>;
  const GLOBAL_SCORE_MAP = <?= json_encode($globalScoreMap, JSON_UNESCAPED_UNICODE) ?>;

  let rsemPakSaving = false;
  let rsemOrderSaving = false;

  function esc(val) {
    return String(val ?? '')
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }

  function showFeedback(type, text) {
    const el = document.getElementById('rsem-feedback');
    if (el) {
      el.className = 'flex items-start gap-2.5 p-3.5 rounded-xl border text-xs font-medium ' + (
        type === 'success'
          ? 'bg-emerald-50 border-emerald-200 text-emerald-800'
          : type === 'error'
          ? 'bg-rose-50 border-rose-200 text-rose-800'
          : 'bg-sky-50 border-sky-200 text-sky-800'
      );
      const iconName = type === 'success' ? 'check-circle-2' : 'alert-circle';
      const iconCls = type === 'success' ? 'text-emerald-600' : '';
      el.innerHTML =
        '<i data-lucide="' + iconName + '" class="w-4 h-4 shrink-0 mt-0.5 ' + iconCls + '"></i>' +
        '<span class="flex-1">' + esc(text) + '</span>' +
        '<button type="button" onclick="rsemHideFeedback()" class="text-xs font-semibold opacity-70 hover:opacity-100 cursor-pointer">Tutup</button>';
      if (window.lucide && typeof window.lucide.createIcons === 'function') {
        window.lucide.createIcons();
      }
    }
    if (window.SKSD && typeof window.SKSD.toast === 'function') {
      window.SKSD.toast(text, type === 'error' ? 'error' : (type === 'success' ? 'success' : 'info'));
    }
  }

  window.rsemHideFeedback = function () {
    const el = document.getElementById('rsem-feedback');
    if (el) {
      el.className = 'hidden';
      el.innerHTML = '';
    }
  };

  window.rsemToggleColSettings = function () {
    const p = document.getElementById('rsem-col-settings-panel');
    if (p) p.classList.toggle('hidden');
  };

  window.rsemOpenColSettings = function () {
    const p = document.getElementById('rsem-col-settings-panel');
    if (p) {
      p.classList.remove('hidden');
      window.setTimeout(function () {
        p.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
      }, 60);
    }
  };

  function getVisibleOrderList(orderList) {
    if (IS_PAK_ACTIVE) return orderList.slice();
    return orderList.filter(function (c) { return String(c).toUpperCase() !== 'PAK'; });
  }

  function renderOrderEditor() {
    if (READ_ONLY) return;
    const grid = document.getElementById('rsem-order-grid');
    if (!grid) return;
    const visible = getVisibleOrderList(DRAFT_SUBJECT_ORDER);
    const totalSlots = visible.length;

    grid.innerHTML = visible.map(function (code, idx) {
      const upper = String(code).toUpperCase();
      const spec = ALL_SUBJECTS_BY_CODE[upper] || { code: upper, name: upper };
      const pos = idx + 1;
      let optionsHtml = '';
      for (let s = 1; s <= totalSlots; s++) {
        optionsHtml += '<option value="' + s + '"' + (s === pos ? ' selected' : '') + '>#' + s + '</option>';
      }
      return '<div class="flex items-center justify-between gap-2 px-2.5 py-2 rounded-lg border border-slate-200 bg-slate-50/70">' +
        '<div class="flex items-center gap-2 min-w-0">' +
          '<span class="w-6 h-6 rounded-md bg-teal-600 text-white text-[11px] font-bold font-mono tabular-nums flex items-center justify-center shrink-0">' + pos + '</span>' +
          '<div class="min-w-0">' +
            '<div class="text-xs font-bold text-slate-900 truncate">' + esc(spec.code) + '</div>' +
            '<div class="text-[11px] text-slate-600 truncate" title="' + esc(spec.name) + '">' + esc(spec.name) + '</div>' +
          '</div>' +
        '</div>' +
        '<div class="flex items-center gap-1 shrink-0">' +
          '<select aria-label="Urutan kolom ' + esc(spec.name) + '" ' + (rsemOrderSaving ? 'disabled ' : '') +
            'onchange="rsemMoveSubjectOrder(\'' + esc(upper) + '\', Number(this.value))" ' +
            'class="px-1.5 py-1 text-[11px] font-mono font-bold bg-white border border-slate-300 rounded-md text-slate-800 focus:outline-none focus:ring-2 focus:ring-teal-500/30 cursor-pointer">' +
            optionsHtml +
          '</select>' +
          '<button type="button" ' + ((rsemOrderSaving || idx === 0) ? 'disabled ' : '') +
            'onclick="rsemMoveSubjectOrder(\'' + esc(upper) + '\', ' + (pos - 1) + ')" ' +
            'title="Geser ke posisi lebih awal" aria-label="Geser naik ' + esc(spec.name) + '" ' +
            'class="p-1 rounded-md border border-slate-200 bg-white text-slate-600 hover:bg-teal-50 hover:text-teal-700 disabled:opacity-35 cursor-pointer">' +
            '<i data-lucide="arrow-up" class="w-3.5 h-3.5"></i>' +
          '</button>' +
          '<button type="button" ' + ((rsemOrderSaving || idx === totalSlots - 1) ? 'disabled ' : '') +
            'onclick="rsemMoveSubjectOrder(\'' + esc(upper) + '\', ' + (pos + 1) + ')" ' +
            'title="Geser ke posisi berikutnya" aria-label="Geser turun ' + esc(spec.name) + '" ' +
            'class="p-1 rounded-md border border-slate-200 bg-white text-slate-600 hover:bg-teal-50 hover:text-teal-700 disabled:opacity-35 cursor-pointer">' +
            '<i data-lucide="arrow-down" class="w-3.5 h-3.5"></i>' +
          '</button>' +
        '</div>' +
      '</div>';
    }).join('');

    const prevEl = document.getElementById('rsem-order-preview');
    if (prevEl) {
      prevEl.textContent = visible.map(function (c, i) { return (i + 1) + '.' + c; }).join(' · ');
    }

    const isDirty = DRAFT_SUBJECT_ORDER.join(',') !== SAVED_SUBJECT_ORDER.join(',');
    const isDefault = DRAFT_SUBJECT_ORDER.filter(function (c) {
      return String(c).toUpperCase() !== 'PAK';
    }).join(',') === DEFAULT_CORE_ORDER.join(',');

    const dirtyBadge = document.getElementById('rsem-order-dirty-badge');
    if (dirtyBadge) dirtyBadge.classList.toggle('hidden', !isDirty);

    const resetBtn = document.getElementById('rsem-order-reset-btn');
    if (resetBtn) resetBtn.disabled = rsemOrderSaving || isDefault;

    const saveBtn = document.getElementById('rsem-order-save-btn');
    if (saveBtn) saveBtn.disabled = rsemOrderSaving || !isDirty;

    if (window.lucide && typeof window.lucide.createIcons === 'function') {
      window.lucide.createIcons();
    }
  }

  window.rsemMoveSubjectOrder = function (code, targetPos) {
    if (READ_ONLY || rsemOrderSaving) return;
    const upper = String(code).toUpperCase();
    const visible = getVisibleOrderList(DRAFT_SUBJECT_ORDER);
    const fromIdx = visible.findIndex(function (c) { return String(c).toUpperCase() === upper; });
    if (fromIdx < 0) return;
    const toIdx = Math.max(0, Math.min(visible.length - 1, Number(targetPos) - 1));
    if (fromIdx === toIdx) return;
    const moved = visible.splice(fromIdx, 1)[0];
    visible.splice(toIdx, 0, moved);
    DRAFT_SUBJECT_ORDER = IS_PAK_ACTIVE ? visible : visible.concat(['PAK']);
    renderOrderEditor();
  };

  window.rsemResetSubjectOrder = function () {
    if (READ_ONLY || rsemOrderSaving) return;
    DRAFT_SUBJECT_ORDER = DEFAULT_CORE_ORDER.concat(['PAK']);
    renderOrderEditor();
  };

  window.rsemSaveSubjectOrder = async function () {
    if (READ_ONLY || rsemOrderSaving) return;
    rsemOrderSaving = true;
    const lbl = document.getElementById('rsem-order-save-label');
    if (lbl) lbl.textContent = 'Menyimpan Urutan...';
    renderOrderEditor();
    try {
      const updated = await window.SKSD.post('raport_semester_subject_order', {
        subjectOrder: DRAFT_SUBJECT_ORDER,
      });
      const nextOrder = Array.isArray(updated && updated.semesterSubjectOrder)
        ? updated.semesterSubjectOrder
        : DRAFT_SUBJECT_ORDER.slice();
      SAVED_SUBJECT_ORDER = nextOrder.slice();
      DRAFT_SUBJECT_ORDER = nextOrder.slice();
      SUBJECTS = getVisibleOrderList(nextOrder)
        .map(function (c) { return ALL_SUBJECTS_BY_CODE[String(c).toUpperCase()]; })
        .filter(Boolean);
      if (typeof window.rsemRenderCurrentSection === 'function') {
        window.rsemRenderCurrentSection();
      }
      showFeedback(
        'success',
        'Urutan kolom 1–' + SUBJECTS.length + ' mata pelajaran berhasil disimpan dan diterapkan.'
      );
    } catch (err) {
      showFeedback('error', (err && err.message) || 'Gagal menyimpan urutan kolom mata pelajaran.');
    } finally {
      rsemOrderSaving = false;
      if (lbl) lbl.textContent = 'Simpan Urutan Kolom';
      renderOrderEditor();
    }
  };

  renderOrderEditor();

  window.rsemSetPakClass = async function (targetClassId, enable, targetClassName, triggerBtn) {
    if (READ_ONLY || !targetClassId || rsemPakSaving) return;
    const enableBool = enable === true || enable === '1' || enable === 'true';
    const isCurrentlyActive = PAK_CLASS_IDS.indexOf(targetClassId) !== -1;
    if (isCurrentlyActive === enableBool) return;

    const nextIds = enableBool
      ? Array.from(new Set(PAK_CLASS_IDS.concat([targetClassId])))
      : PAK_CLASS_IDS.filter(function (id) { return id !== targetClassId; });

    rsemPakSaving = true;
    const allPakBtns = document.querySelectorAll('[data-pak-on], [data-pak-off], #rsem-quick-pak-btn');
    allPakBtns.forEach(function (b) { b.disabled = true; });
    const prevBtnText = triggerBtn ? triggerBtn.textContent : '';
    if (triggerBtn && triggerBtn.id !== 'rsem-quick-pak-btn') {
      triggerBtn.textContent = '...';
    }

    try {
      await window.SKSD.post('raport_semester_pak_classes', { classIds: nextIds });
      PAK_CLASS_IDS = nextIds;
      const clsDisplay = targetClassName || targetClassId;
      showFeedback(
        'success',
        enableBool
          ? 'Kolom 12 (PAK - Pendidikan Agama Kristen) diaktifkan untuk kelas ' + clsDisplay + '.'
          : 'Kolom 12 (PAK - Pendidikan Agama Kristen) dinonaktifkan untuk kelas ' + clsDisplay + '.'
      );
      window.setTimeout(function () {
        if (window.SKSD && typeof window.SKSD.reloadWithMenu === 'function' && CLASS_ID) {
          const gradeEl = document.getElementById('rsem-grade-filter');
          const extra = { classId: CLASS_ID };
          if (gradeEl && gradeEl.value) extra.grade = gradeEl.value;
          window.SKSD.reloadWithMenu('raport-semester-' + SECTION, extra);
        } else {
          window.location.reload();
        }
      }, 350);
    } catch (err) {
      rsemPakSaving = false;
      allPakBtns.forEach(function (b) { b.disabled = false; });
      if (triggerBtn && triggerBtn.id !== 'rsem-quick-pak-btn') {
        triggerBtn.textContent = prevBtnText;
      }
      showFeedback('error', (err && err.message) || 'Gagal memperbarui status Kolom 12 (PAK).');
    }
  };

  window.rsemOpenDeleteAllModal = function () {
    if (READ_ONLY || SECTION !== 'input') return;
    const modal = document.getElementById('rsem-delete-all-modal');
    if (!modal) return;
    const allRadio = modal.querySelector('input[name="rsemDeleteAllScope"][value="all"]');
    if (allRadio) allRadio.checked = true;
    const totalEl = document.getElementById('rsem-total-saved-count');
    if (totalEl) totalEl.textContent = String(rsemTotalSavedCount);
    const clsEl = document.getElementById('rsem-class-saved-count');
    if (clsEl) clsEl.textContent = String(rsemClassSavedCount);
    modal.classList.remove('hidden');
    if (window.lucide && typeof window.lucide.createIcons === 'function') {
      window.lucide.createIcons();
    }
  };

  window.rsemCloseDeleteAllModal = function () {
    const modal = document.getElementById('rsem-delete-all-modal');
    if (modal) modal.classList.add('hidden');
  };

  window.rsemConfirmDeleteAll = async function () {
    if (READ_ONLY || SECTION !== 'input') return;
    const modal = document.getElementById('rsem-delete-all-modal');
    const selectedRadio = modal ? modal.querySelector('input[name="rsemDeleteAllScope"]:checked') : null;
    const scope = selectedRadio ? selectedRadio.value : 'all';
    const isClassScope = scope === 'class' && Boolean(CLASS_ID);

    const btn = document.getElementById('rsem-delete-all-confirm');
    const cancelBtn = document.getElementById('rsem-delete-all-cancel');
    const lbl = document.getElementById('rsem-delete-all-confirm-label');
    if (btn) btn.disabled = true;
    if (cancelBtn) cancelBtn.disabled = true;
    if (lbl) lbl.textContent = 'Menghapus...';

    try {
      const payload = isClassScope
        ? { classId: CLASS_ID, academicYear: ACADEMIC_YEAR, semester: SEMESTER }
        : {};
      const res = await window.SKSD.post('semester_scores_delete_all', payload);
      const deletedCount = Number(res && res.deletedCount ? res.deletedCount : 0);

      SAVED_SCORES = {};
      if (isClassScope) {
        rsemTotalSavedCount = Math.max(0, rsemTotalSavedCount - deletedCount);
        rsemClassSavedCount = 0;
      } else {
        rsemTotalSavedCount = 0;
        rsemClassSavedCount = 0;
      }

      if (typeof window.rsemAfterDeleteReset === 'function') {
        window.rsemAfterDeleteReset();
      }
      window.rsemCloseDeleteAllModal();
      showFeedback(
        'success',
        deletedCount > 0
          ? 'Berhasil menghapus ' + deletedCount + ' data nilai Raport-Semester' +
              (isClassScope ? ' kelas ' + CLASS_NAME + ' (' + ACADEMIC_YEAR + ' · ' + SEMESTER + ')' : ' di semua kelas') + '.'
          : 'Data nilai Raport-Semester berhasil dibersihkan.'
      );
    } catch (err) {
      showFeedback('error', (err && err.message) || 'Gagal menghapus semua data nilai Raport-Semester.');
    } finally {
      if (btn) btn.disabled = false;
      if (cancelBtn) cancelBtn.disabled = false;
      if (lbl) lbl.textContent = 'Ya, Hapus Data';
    }
  };

  if (!SUBJECTS.length || !STUDENTS.length) return;

  function parseScore(raw) {
    if (raw === null || raw === undefined || typeof raw === 'boolean' || typeof raw === 'object') return null;
    if (typeof raw === 'number') {
      if (!Number.isFinite(raw)) return null;
      return Math.max(0, Math.min(100, Math.round(raw * 100) / 100));
    }
    const trimmed = String(raw).trim().replace(',', '.');
    if (!trimmed) return null;
    const num = Number(trimmed);
    if (!Number.isFinite(num)) return null;
    return Math.max(0, Math.min(100, Math.round(num * 100) / 100));
  }

  function fmtScore(val) {
    if (val === null || val === undefined || !Number.isFinite(val)) return '—';
    return Number.isInteger(val) ? String(val) : val.toFixed(2);
  }

  function readSubjectScore(scoresMap, subj) {
    if (!scoresMap || typeof scoresMap !== 'object') return null;
    if (Object.prototype.hasOwnProperty.call(scoresMap, subj.name) && scoresMap[subj.name] !== undefined) {
      return parseScore(scoresMap[subj.name]);
    }
    const lowerMap = new Map();
    Object.keys(scoresMap).forEach(function (k) {
      const p = parseScore(scoresMap[k]);
      if (p !== null) {
        lowerMap.set(k.trim().toLowerCase(), p);
      }
    });
    const aliases = Array.isArray(subj.aliases) ? subj.aliases : [];
    for (let i = 0; i < aliases.length; i++) {
      const candidate = lowerMap.get(String(aliases[i]).trim().toLowerCase());
      if (candidate !== undefined) return candidate;
    }
    return null;
  }

  const AVG_KKM = SUBJECTS.length
    ? Math.round(SUBJECTS.reduce(function (acc, s) { return acc + (Number(s.kkm) || 75); }, 0) / SUBJECTS.length)
    : 75;

  function calcPred(avg) {
    if (avg === null || !Number.isFinite(avg)) return '—';
    if (avg >= 90) return 'A';
    if (avg >= 80) return 'B';
    if (avg >= AVG_KKM) return 'C';
    return 'D';
  }

  function predClass(p) {
    if (p === 'A') return 'bg-emerald-50 text-emerald-700 border-emerald-200';
    if (p === 'B') return 'bg-sky-50 text-sky-700 border-sky-200';
    if (p === 'C') return 'bg-amber-50 text-amber-700 border-amber-200';
    if (p === 'D') return 'bg-rose-50 text-rose-700 border-rose-200';
    return 'bg-slate-50 text-slate-400 border-slate-200';
  }

  const draft = {};
  const dirtyIds = new Set();

  function initDraft() {
    dirtyIds.clear();
    STUDENTS.forEach(function (stu) {
      const saved = SAVED_SCORES[stu.id] || {};
      const row = {};
      SUBJECTS.forEach(function (subj) {
        row[subj.name] = readSubjectScore(saved, subj);
      });
      draft[stu.id] = row;
    });
  }
  initDraft();

  window.rsemAfterDeleteReset = function () {
    initDraft();
    updateDirtyBadge();
    if (typeof window.rsemRenderCurrentSection === 'function') {
      window.rsemRenderCurrentSection();
    }
  };

  function updateDirtyBadge() {
    const resetBtn = document.getElementById('rsem-reset-btn');
    const resetLbl = document.getElementById('rsem-reset-label');
    if (resetBtn && resetLbl) {
      if (dirtyIds.size > 0) {
        resetBtn.classList.remove('hidden');
        resetLbl.textContent = 'Reset (' + dirtyIds.size + ')';
      } else {
        resetBtn.classList.add('hidden');
      }
    }
    const headerBadge = document.getElementById('rsem-dirty-header-badge');
    if (headerBadge) {
      if (dirtyIds.size > 0) {
        headerBadge.classList.remove('hidden');
        headerBadge.textContent = dirtyIds.size + ' siswa belum disimpan';
      } else {
        headerBadge.classList.add('hidden');
      }
    }
  }

  function computeSummaries() {
    const rawList = STUDENTS.map(function (stu) {
      const src = SECTION === 'input' ? (draft[stu.id] || {}) : (SAVED_SCORES[stu.id] || {});
      const rowScores = {};
      const numericVals = [];
      let passed = 0;
      let below = 0;
      SUBJECTS.forEach(function (subj) {
        const val = SECTION === 'input' ? parseScore(src[subj.name]) : readSubjectScore(src, subj);
        rowScores[subj.name] = val;
        if (val !== null) {
          numericVals.push(val);
          if (val >= subj.kkm) passed += 1;
          else below += 1;
        }
      });
      const filled = numericVals.length;
      const sumNumeric = numericVals.reduce(function (acc, v) { return acc + v; }, 0);
      const roundedTotal = filled > 0 ? Math.round(sumNumeric * 100) / 100 : 0;
      const average = filled > 0 ? Math.round((roundedTotal / filled) * 100) / 100 : null;
      return {
        stu: stu,
        scores: rowScores,
        filled: filled,
        totalSubjects: SUBJECTS.length,
        total: roundedTotal,
        average: average,
        passed: passed,
        below: below,
        predicate: calcPred(average),
        rank: null,
      };
    });

    const sorted = rawList.slice().sort(function (a, b) {
      const aHas = a.average !== null ? 1 : 0;
      const bHas = b.average !== null ? 1 : 0;
      if (aHas !== bHas) return bHas - aHas;
      if (a.average !== null && b.average !== null && b.average !== a.average) return b.average - a.average;
      if (b.total !== a.total) return b.total - a.total;
      if (b.filled !== a.filled) return b.filled - a.filled;
      return a.stu.name.localeCompare(b.stu.name, 'id');
    });

    let curRank = 0;
    let prevKey = '';
    sorted.forEach(function (item, idx) {
      if (item.average === null) {
        item.rank = null;
        return;
      }
      const key = item.average.toFixed(2) + '__' + item.total.toFixed(2);
      if (idx === 0 || key !== prevKey) {
        curRank = idx + 1;
        prevKey = key;
      }
      item.rank = curRank;
    });

    return { list: rawList, ranked: sorted };
  }

  function getSelectedStudentFilter() {
    const el = document.getElementById('rsem-student-filter');
    return el ? el.value : 'ALL';
  }

  function computeSubjectAverages(targetList) {
    const avgs = {};
    SUBJECTS.forEach(function (s) {
      const vals = targetList.map(function (x) { return x.scores[s.name]; }).filter(function (v) { return typeof v === 'number' && Number.isFinite(v); });
      avgs[s.name] = vals.length
        ? Math.round((vals.reduce(function (a, b) { return a + b; }, 0) / vals.length) * 100) / 100
        : null;
    });
    return avgs;
  }

  window.rsemOnScoreInput = function (studentId, subjIndex, el) {
    if (READ_ONLY) return;
    const subj = SUBJECTS[subjIndex];
    if (!subj) return;
    const val = parseScore(el.value);
    if (!draft[studentId]) draft[studentId] = {};
    draft[studentId][subj.name] = val;
    dirtyIds.add(studentId);
    updateDirtyBadge();

    el.classList.remove('border-rose-300', 'bg-rose-50/70', 'text-rose-700', 'border-emerald-300', 'bg-emerald-50/50', 'text-emerald-700', 'border-slate-200', 'bg-white', 'text-slate-800', 'font-semibold');
    if (val !== null && val < subj.kkm) {
      el.classList.add('border-rose-300', 'bg-rose-50/70', 'text-rose-700', 'font-semibold');
    } else if (val !== null && val >= 90) {
      el.classList.add('border-emerald-300', 'bg-emerald-50/50', 'text-emerald-700', 'font-semibold');
    } else {
      el.classList.add('border-slate-200', 'bg-white', 'text-slate-800');
    }

    const row = el.closest('tr');
    if (row) {
      row.classList.remove('bg-white');
      row.classList.add('bg-amber-50/30');
      const { list } = computeSummaries();
      const s = list.find(function (x) { return x.stu.id === studentId; });
      if (s) {
        const sumCell = row.querySelector('[data-role="sum"]');
        const avgCell = row.querySelector('[data-role="avg"]');
        const predCell = row.querySelector('[data-role="pred"]');
        if (sumCell) sumCell.textContent = s.filled > 0 ? fmtScore(s.total) : '—';
        if (avgCell) avgCell.textContent = fmtScore(s.average);
        if (predCell) {
          predCell.innerHTML = '<span class="inline-block px-2 py-0.5 text-[11px] font-bold rounded-md border ' + predClass(s.predicate) + '">' + esc(s.predicate) + '</span>';
        }
      }
    }
  };

  window.rsemResetDrafts = function () {
    initDraft();
    updateDirtyBadge();
    window.rsemRenderCurrentSection();
    showFeedback('info', 'Perubahan nilai yang belum disimpan telah dikembalikan.');
  };

  window.rsemSaveAll = async function () {
    if (READ_ONLY) return;
    const selectedStu = getSelectedStudentFilter();
    const targetStudents = dirtyIds.size > 0
      ? STUDENTS.filter(function (s) { return dirtyIds.has(s.id); })
      : (selectedStu === 'ALL' ? STUDENTS : STUDENTS.filter(function (s) { return s.id === selectedStu; }));

    if (!targetStudents.length) {
      showFeedback('info', 'Tidak ada siswa aktif untuk disimpan.');
      return;
    }

    const btn = document.getElementById('rsem-save-btn');
    const lbl = document.getElementById('rsem-save-label');
    if (btn) btn.disabled = true;
    if (lbl) lbl.textContent = 'Menyimpan...';

    try {
      const records = targetStudents.map(function (stu) {
        const existing = SAVED_SCORES[stu.id] || {};
        const edited = draft[stu.id] || {};
        const merged = Object.assign({}, existing);
        SUBJECTS.forEach(function (subj) {
          merged[subj.name] = edited[subj.name] ?? null;
        });
        SAVED_SCORES[stu.id] = merged;
        return {
          id: CLASS_ID + '__' + ACADEMIC_YEAR + '__' + SEMESTER + '__' + stu.id,
          studentId: stu.id,
          classId: CLASS_ID,
          academicYear: ACADEMIC_YEAR,
          semester: SEMESTER,
          scores: merged,
        };
      });

      await window.SKSD.post('semester_scores_save_bulk', { records: records });
      dirtyIds.clear();
      updateDirtyBadge();
      window.rsemRenderCurrentSection();
      showFeedback('success', 'Berhasil menyimpan nilai Raport-Semester untuk ' + records.length + ' siswa kelas ' + CLASS_NAME + '.');
    } catch (err) {
      showFeedback('error', err.message || 'Gagal menyimpan nilai Raport-Semester.');
    } finally {
      if (btn) btn.disabled = false;
      if (lbl) lbl.textContent = 'Simpan Nilai';
    }
  };

  window.rsemDownloadTemplate = function () {
    if (typeof window.XLSX === 'undefined') {
      showFeedback('error', 'Pustaka Excel belum termuat.');
      return;
    }
    const headers = ['No', 'NIS', 'NISN', 'Nama Siswa'].concat(SUBJECTS.map(function (s) { return s.name; }));
    const rows = STUDENTS.map(function (stu, idx) {
      const row = draft[stu.id] || SAVED_SCORES[stu.id] || {};
      return [idx + 1, stu.nis, stu.nisn || '', stu.name].concat(SUBJECTS.map(function (s) {
        const v = row[s.name] !== undefined ? parseScore(row[s.name]) : readSubjectScore(row, s);
        return (typeof v === 'number' && Number.isFinite(v)) ? v : '';
      }));
    });
    const ws = window.XLSX.utils.aoa_to_sheet([headers].concat(rows));
    ws['!cols'] = [{ wch: 5 }, { wch: 15 }, { wch: 16 }, { wch: 30 }].concat(SUBJECTS.map(function () { return { wch: 18 }; }));
    const wb = window.XLSX.utils.book_new();
    window.XLSX.utils.book_append_sheet(wb, ws, 'Nilai_Semester');
    const safeClass = CLASS_NAME.replace(/[^A-Za-z0-9_-]/g, '_');
    const safeYear = ACADEMIC_YEAR.replace(/[^0-9-]/g, '-');
    const semTag = SEMESTER.indexOf('2') !== -1 ? 'Sem2' : 'Sem1';
    window.XLSX.writeFile(wb, 'Template_Raport_Semester_' + safeClass + '_' + safeYear + '_' + semTag + '.xlsx');
  };

  window.rsemImportExcel = function (inputEl) {
    const file = inputEl.files && inputEl.files[0];
    inputEl.value = '';
    if (!file || READ_ONLY || typeof window.XLSX === 'undefined') return;
    if (!CLASS_ID) {
      showFeedback('error', 'Pilih kelas terlebih dahulu sebelum mengimpor Excel.');
      return;
    }
    const reader = new FileReader();
    reader.onload = async function (ev) {
      try {
        const wb = window.XLSX.read(new Uint8Array(ev.target.result), { type: 'array' });
        const sheetName = wb.SheetNames[0];
        if (!sheetName) throw new Error('File Excel tidak memiliki sheet yang valid.');
        const aoa = window.XLSX.utils.sheet_to_json(wb.Sheets[sheetName], { header: 1, defval: '' });
        if (!Array.isArray(aoa) || aoa.length < 2) throw new Error('Isi sheet Excel kosong atau tidak memiliki baris data.');

        const norm = function (v) {
          return String(v ?? '')
            .trim()
            .toLowerCase()
            .replace(/^\d+\.\s*/, '')
            .replace(/\s*\(kkm\s*\d+\)\s*$/i, '')
            .replace(/\s+/g, ' ');
        };

        let headerRowIdx = -1;
        for (let r = 0; r < Math.min(8, aoa.length); r++) {
          const normalizedCells = (aoa[r] || []).map(function (c) { return norm(c); });
          if (
            normalizedCells.indexOf('nis') !== -1 ||
            normalizedCells.indexOf('nisn') !== -1 ||
            normalizedCells.indexOf('nama siswa') !== -1 ||
            normalizedCells.indexOf('nama') !== -1
          ) {
            headerRowIdx = r;
            break;
          }
        }
        if (headerRowIdx < 0 || headerRowIdx >= aoa.length - 1) {
          throw new Error('Header kolom NIS / Nama Siswa tidak ditemukan. Gunakan Template Excel terbaru.');
        }

        const headerRow = (aoa[headerRowIdx] || []).map(function (c) { return norm(c); });
        const colIndexMap = new Map();
        headerRow.forEach(function (h, idx) {
          if (h && !colIndexMap.has(h)) colIndexMap.set(h, idx);
        });

        const nisIdx = colIndexMap.has('nis') ? colIndexMap.get('nis') : -1;
        const nisnIdx = colIndexMap.has('nisn') ? colIndexMap.get('nisn') : -1;
        const nameIdx = colIndexMap.has('nama siswa') ? colIndexMap.get('nama siswa') : (colIndexMap.has('nama') ? colIndexMap.get('nama') : -1);

        const matchedColBySubject = new Map();
        SUBJECTS.forEach(function (subj) {
          const candidates = Array.from(new Set(
            [norm(subj.name), norm(subj.code)].concat((subj.aliases || []).map(norm))
          ));
          for (let i = 0; i < candidates.length; i++) {
            if (colIndexMap.has(candidates[i])) {
              matchedColBySubject.set(subj.name, colIndexMap.get(candidates[i]));
              break;
            }
          }
        });

        if (matchedColBySubject.size === 0) {
          throw new Error('Tidak ada kolom mata pelajaran yang dikenali pada file Excel. Gunakan Template Excel (.xlsx).');
        }

        const byNis = new Map();
        const byNisn = new Map();
        const byName = new Map();
        STUDENTS.forEach(function (s) {
          if (s.nis) byNis.set(norm(s.nis), s);
          if (s.nisn) byNisn.set(norm(s.nisn), s);
          byName.set(norm(s.name), s);
        });

        let matched = 0;
        let filledCells = 0;
        const recordsToSave = [];

        for (let r = headerRowIdx + 1; r < aoa.length; r++) {
          const row = aoa[r];
          if (!row || row.every(function (cell) { return String(cell ?? '').trim() === ''; })) continue;
          const nisVal = nisIdx >= 0 ? norm(row[nisIdx]) : '';
          const nisnVal = nisnIdx >= 0 ? norm(row[nisnIdx]) : '';
          const nameVal = nameIdx >= 0 ? norm(row[nameIdx]) : '';
          const stu = (nisVal && byNis.get(nisVal)) || (nisnVal && byNisn.get(nisnVal)) || (nameVal && byName.get(nameVal));
          if (!stu) continue;

          matched += 1;
          const existing = SAVED_SCORES[stu.id] || {};
          if (!draft[stu.id]) draft[stu.id] = Object.assign({}, existing);

          SUBJECTS.forEach(function (subj) {
            if (matchedColBySubject.has(subj.name)) {
              const colIdx = matchedColBySubject.get(subj.name);
              const parsed = parseScore(row[colIdx]);
              draft[stu.id][subj.name] = parsed;
              if (parsed !== null) {
                filledCells += 1;
              }
            }
          });
          dirtyIds.add(stu.id);

          const mergedToSave = Object.assign({}, existing);
          SUBJECTS.forEach(function (subj) {
            mergedToSave[subj.name] = draft[stu.id][subj.name] ?? null;
          });
          recordsToSave.push({
            id: CLASS_ID + '__' + ACADEMIC_YEAR + '__' + SEMESTER + '__' + stu.id,
            studentId: stu.id,
            classId: CLASS_ID,
            academicYear: ACADEMIC_YEAR,
            semester: SEMESTER,
            scores: mergedToSave,
          });
        }

        if (matched === 0) {
          throw new Error('Tidak ada siswa yang cocok dengan daftar siswa aktif kelas ini (cek kolom NIS / NISN / Nama Siswa).');
        }

        updateDirtyBadge();
        window.rsemRenderCurrentSection();

        const btn = document.getElementById('rsem-save-btn');
        const lbl = document.getElementById('rsem-save-label');
        if (btn) btn.disabled = true;
        if (lbl) lbl.textContent = 'Menyimpan...';

        try {
          await window.SKSD.post('semester_scores_save_bulk', { records: recordsToSave });
          recordsToSave.forEach(function (rec) {
            if (!SAVED_SCORES[rec.studentId]) {
              rsemTotalSavedCount++;
              rsemClassSavedCount++;
            }
            SAVED_SCORES[rec.studentId] = rec.scores;
            dirtyIds.delete(rec.studentId);
          });
          updateDirtyBadge();
          window.rsemRenderCurrentSection();
          showFeedback('success', 'Berhasil mengimpor & menimpa data nilai ' + matched + ' siswa (' + filledCells + ' nilai terisi) ke database.');
        } catch (saveErr) {
          showFeedback(
            'error',
            'Data ' + matched + ' siswa dimuat ke tabel, tetapi gagal langsung tersimpan (' +
              ((saveErr && saveErr.message) || 'kesalahan jaringan') +
              '). Klik "Simpan Nilai" untuk mencoba lagi.'
          );
        } finally {
          if (btn) btn.disabled = false;
          if (lbl) lbl.textContent = 'Simpan Nilai';
        }
      } catch (err) {
        showFeedback('error', (err && err.message) || 'Gagal membaca file Excel.');
      }
    };
    reader.readAsArrayBuffer(file);
  };

  window.rsemExportRekapExcel = function () {
    if (typeof window.XLSX === 'undefined') {
      showFeedback('error', 'Pustaka Excel belum termuat.');
      return;
    }
    const { list } = computeSummaries();
    const selStu = getSelectedStudentFilter();
    const visible = selStu === 'ALL' ? list : list.filter(function (x) { return x.stu.id === selStu; });
    if (!visible.length) return;

    const targetList = selStu === 'ALL' ? list : visible;
    const subjAvgs = computeSubjectAverages(targetList);
    const assessed = targetList.filter(function (s) { return s.filled > 0 && s.average !== null; });
    const classAvg = assessed.length
      ? Math.round((assessed.reduce(function (a, b) { return a + b.average; }, 0) / assessed.length) * 100) / 100
      : null;
    const avgTotal = assessed.length
      ? Math.round((assessed.reduce(function (a, b) { return a + b.total; }, 0) / assessed.length) * 100) / 100
      : null;

    const titleRows = [
      ['REKAP NILAI RAPORT SEMESTER — ' + SCHOOL_NAME.toUpperCase()],
      ['Kelas: ' + CLASS_NAME + ' | Wali Kelas: ' + HOMEROOM + ' | Tahun Ajaran: ' + ACADEMIC_YEAR + ' | ' + SEMESTER],
      [],
    ];
    const headers = ['No', 'NIS', 'NISN', 'Nama Siswa']
      .concat(SUBJECTS.map(function (s) { return s.name + ' (KKM ' + s.kkm + ')'; }))
      .concat(['Jumlah Nilai', 'Rata-Rata', 'Predikat']);
    const body = visible.map(function (item, idx) {
      return [idx + 1, item.stu.nis, item.stu.nisn || '', item.stu.name]
        .concat(SUBJECTS.map(function (s) {
          const val = item.scores[s.name];
          return val !== null ? val : '';
        }))
        .concat([item.filled > 0 ? item.total : '', item.average !== null ? item.average : '', item.predicate]);
    });
    const avgFooter = ['', '', '', 'Rata-Rata Kelas']
      .concat(SUBJECTS.map(function (s) { return subjAvgs[s.name] ?? ''; }))
      .concat([avgTotal ?? '', classAvg ?? '', '']);

    const ws = window.XLSX.utils.aoa_to_sheet(titleRows.concat([headers], body, [avgFooter]));
    ws['!cols'] = [{ wch: 5 }, { wch: 14 }, { wch: 15 }, { wch: 28 }]
      .concat(SUBJECTS.map(function () { return { wch: 16 }; }))
      .concat([{ wch: 13 }, { wch: 12 }, { wch: 10 }]);
    const wb = window.XLSX.utils.book_new();
    window.XLSX.utils.book_append_sheet(wb, ws, 'Rekap_Nilai_Semester');
    const safeClass = CLASS_NAME.replace(/[^A-Za-z0-9_-]/g, '_');
    window.XLSX.writeFile(wb, 'Rekap_Raport_Semester_' + safeClass + '.xlsx');
  };

  window.rsemExportRekapPdf = function () {
    const jsPDFCtor = window.jspdf && window.jspdf.jsPDF ? window.jspdf.jsPDF : null;
    if (!jsPDFCtor) {
      showFeedback('error', 'Pustaka PDF (jsPDF) belum termuat.');
      return;
    }
    const { list } = computeSummaries();
    const selStu = getSelectedStudentFilter();
    const visible = selStu === 'ALL' ? list : list.filter(function (x) { return x.stu.id === selStu; });
    if (!visible.length) return;

    const targetList = selStu === 'ALL' ? list : visible;
    const subjAvgs = computeSubjectAverages(targetList);
    const assessed = targetList.filter(function (s) { return s.filled > 0 && s.average !== null; });
    const classAvg = assessed.length
      ? Math.round((assessed.reduce(function (a, b) { return a + b.average; }, 0) / assessed.length) * 100) / 100
      : null;
    const avgTotal = assessed.length
      ? Math.round((assessed.reduce(function (a, b) { return a + b.total; }, 0) / assessed.length) * 100) / 100
      : null;

    const doc = new jsPDFCtor({ orientation: 'landscape', unit: 'mm', format: 'a4' });
    doc.setFontSize(13);
    doc.setFont('helvetica', 'bold');
    doc.text('REKAP NILAI RAPORT SEMESTER — ' + (SCHOOL_NAME || 'Sekolah'), 14, 14);
    doc.setFontSize(9);
    doc.setFont('helvetica', 'normal');
    doc.text(
      'Kelas: ' + CLASS_NAME + '   |   Wali Kelas: ' + HOMEROOM + '   |   Tahun Ajaran: ' + ACADEMIC_YEAR + '   |   ' + SEMESTER,
      14,
      20
    );

    const head = [[
      'No', 'NIS', 'NISN', 'Nama Siswa'
    ].concat(SUBJECTS.map(function (s) { return s.code + '\n(' + s.kkm + ')'; }))
     .concat(['Jml', 'Rata2', 'Pred'])];

    const body = visible.map(function (item, idx) {
      return [
        String(idx + 1),
        item.stu.nis,
        item.stu.nisn || '—',
        item.stu.name,
      ].concat(SUBJECTS.map(function (s) { return fmtScore(item.scores[s.name]); }))
       .concat([
         item.filled > 0 ? fmtScore(item.total) : '—',
         fmtScore(item.average),
         item.predicate,
       ]);
    });

    const foot = [[
      '', '', '', 'Rata-Rata Kelas'
    ].concat(SUBJECTS.map(function (s) { return fmtScore(subjAvgs[s.name]); }))
     .concat([fmtScore(avgTotal), fmtScore(classAvg), ''])];

    doc.autoTable({
      startY: 25,
      head: head,
      body: body,
      foot: foot,
      theme: 'grid',
      styles: { fontSize: 7.2, cellPadding: 1.6, halign: 'center' },
      headStyles: { fillColor: [15, 118, 110], textColor: 255, fontStyle: 'bold' },
      footStyles: { fillColor: [241, 245, 249], textColor: [15, 23, 42], fontStyle: 'bold' },
      columnStyles: {
        0: { cellWidth: 7 },
        1: { cellWidth: 16, halign: 'left' },
        2: { cellWidth: 20, halign: 'left' },
        3: { cellWidth: 34, halign: 'left' },
      },
    });

    const safeClass = CLASS_NAME.replace(/[^A-Za-z0-9_-]/g, '_');
    doc.save('Rekap_Raport_Semester_' + safeClass + '.pdf');
  };

  window.rsemExportPeringkatExcel = function () {
    if (typeof window.XLSX === 'undefined') {
      showFeedback('error', 'Pustaka Excel belum termuat.');
      return;
    }
    const { ranked } = computeSummaries();
    const selStu = getSelectedStudentFilter();
    const visible = selStu === 'ALL' ? ranked : ranked.filter(function (x) { return x.stu.id === selStu; });
    if (!visible.length) return;

    const titleRows = [
      ['DATA PERINGKAT KELAS RAPORT SEMESTER — ' + SCHOOL_NAME.toUpperCase()],
      ['Kelas: ' + CLASS_NAME + ' | Wali Kelas: ' + HOMEROOM + ' | Tahun Ajaran: ' + ACADEMIC_YEAR + ' | ' + SEMESTER],
      [],
    ];
    const headers = ['Peringkat', 'NIS', 'NISN', 'Nama Siswa', 'Jumlah Nilai', 'Rata-Rata Nilai', 'Predikat'];
    const body = visible.map(function (item) {
      return [
        item.rank !== null ? item.rank : '-',
        item.stu.nis,
        item.stu.nisn || '',
        item.stu.name,
        item.filled > 0 ? item.total : '',
        item.average !== null ? item.average : '',
        item.predicate,
      ];
    });
    const ws = window.XLSX.utils.aoa_to_sheet(titleRows.concat([headers], body));
    ws['!cols'] = [{ wch: 11 }, { wch: 15 }, { wch: 16 }, { wch: 30 }, { wch: 14 }, { wch: 16 }, { wch: 10 }];
    const wb = window.XLSX.utils.book_new();
    window.XLSX.utils.book_append_sheet(wb, ws, 'Peringkat_Kelas');
    const safeClass = CLASS_NAME.replace(/[^A-Za-z0-9_-]/g, '_');
    window.XLSX.writeFile(wb, 'Peringkat_Kelas_' + safeClass + '.xlsx');
  };

  window.rsemExportPeringkatPdf = function () {
    const jsPDFCtor = window.jspdf && window.jspdf.jsPDF ? window.jspdf.jsPDF : null;
    if (!jsPDFCtor) {
      showFeedback('error', 'Pustaka PDF (jsPDF) belum termuat.');
      return;
    }
    const { ranked } = computeSummaries();
    const selStu = getSelectedStudentFilter();
    const visible = selStu === 'ALL' ? ranked : ranked.filter(function (x) { return x.stu.id === selStu; });
    if (!visible.length) return;

    const doc = new jsPDFCtor({ orientation: 'portrait', unit: 'mm', format: 'a4' });
    doc.setFontSize(13);
    doc.setFont('helvetica', 'bold');
    doc.text('DATA PERINGKAT KELAS — ' + (SCHOOL_NAME || 'Sekolah'), 14, 15);
    doc.setFontSize(9);
    doc.setFont('helvetica', 'normal');
    doc.text(
      'Kelas: ' + CLASS_NAME + '  |  Wali Kelas: ' + HOMEROOM + '  |  ' + ACADEMIC_YEAR + ' (' + SEMESTER + ')',
      14,
      21
    );

    doc.autoTable({
      startY: 27,
      head: [['Peringkat', 'NIS', 'NISN', 'Nama Siswa', 'Jumlah Nilai', 'Rata-Rata', 'Predikat']],
      body: visible.map(function (item) {
        return [
          item.rank !== null ? String(item.rank) : '—',
          item.stu.nis,
          item.stu.nisn || '—',
          item.stu.name,
          item.filled > 0 ? fmtScore(item.total) : '—',
          fmtScore(item.average),
          item.predicate,
        ];
      }),
      theme: 'grid',
      styles: { fontSize: 8, cellPadding: 2, halign: 'center' },
      headStyles: { fillColor: [180, 83, 9], textColor: 255, fontStyle: 'bold' },
      columnStyles: {
        1: { halign: 'left' },
        2: { halign: 'left' },
        3: { halign: 'left' },
      },
    });

    const safeClass = CLASS_NAME.replace(/[^A-Za-z0-9_-]/g, '_');
    doc.save('Peringkat_Kelas_' + safeClass + '.pdf');
  };

  function buildLegendHtml(accentCls) {
    return '<div class="px-5 py-3 bg-slate-50/70 border-t border-slate-200">' +
      '<div class="text-[11px] font-semibold text-slate-600 mb-1.5">Keterangan Kode Mata Pelajaran:</div>' +
      '<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-x-4 gap-y-1 text-[11px] text-slate-700">' +
      SUBJECTS.map(function (subj, idx) {
        return '<div class="truncate" title="' + esc(subj.name) + '">' +
          '<span class="font-mono font-bold ' + accentCls + '">' + (idx + 1) + '. ' + esc(subj.code) + '</span> ' +
          '<span class="text-slate-400">—</span> ' + esc(subj.name) +
          '</div>';
      }).join('') +
      '</div></div>';
  }

  window.rsemRenderCurrentSection = function () {
    const wrap = document.getElementById('rsem-workspace');
    if (!wrap) return;
    const selStu = getSelectedStudentFilter();
    const { list, ranked } = computeSummaries();
    const visibleList = selStu === 'ALL' ? list : list.filter(function (x) { return x.stu.id === selStu; });
    const visibleRanked = selStu === 'ALL' ? ranked : ranked.filter(function (x) { return x.stu.id === selStu; });

    const assessed = list.filter(function (s) { return s.average !== null; });
    const classAvg = assessed.length
      ? Math.round((assessed.reduce(function (a, b) { return a + b.average; }, 0) / assessed.length) * 100) / 100
      : null;
    const topStu = ranked.find(function (r) { return r.rank === 1; }) || null;

    if (SECTION === 'input') {
      const thSubjs = SUBJECTS.map(function (s, idx) {
        return '<th class="px-2 py-2.5 text-center font-bold border-r border-slate-200 min-w-[78px] bg-slate-50/90" title="' + esc((idx + 1) + '. ' + s.name + ' (KKM ' + s.kkm + ')') + '">' +
          '<div class="text-[11px] font-mono font-bold text-teal-800 whitespace-nowrap">' + (idx + 1) + '. ' + esc(s.code) + '</div>' +
          '<div class="text-[10px] font-normal text-slate-500 mt-0.5 font-mono whitespace-nowrap">KKM ' + s.kkm + '</div>' +
          '</th>';
      }).join('');

      const rowsHtml = visibleList.map(function (item, idx) {
        const stu = item.stu;
        const rowDraft = draft[stu.id] || {};
        const isDirty = dirtyIds.has(stu.id);
        const cellsHtml = SUBJECTS.map(function (s, sIdx) {
          const val = rowDraft[s.name];
          const valStr = (val !== null && val !== undefined) ? String(val) : '';
          const tone = (typeof val === 'number' && val < s.kkm)
            ? 'border-rose-300 bg-rose-50/70 text-rose-700 font-semibold'
            : (typeof val === 'number' && val >= 90)
            ? 'border-emerald-300 bg-emerald-50/50 text-emerald-700 font-semibold'
            : 'border-slate-200 bg-white text-slate-800';
          return '<td class="px-1.5 py-1.5 border-r border-slate-200 text-center">' +
            '<input type="number" min="0" max="100" step="0.01" ' + (READ_ONLY ? 'disabled ' : '') +
            'value="' + esc(valStr) + '" placeholder="—" ' +
            'oninput="rsemOnScoreInput(\'' + esc(stu.id) + '\',' + sIdx + ',this)" ' +
            'class="w-full max-w-[66px] mx-auto px-1.5 py-1.5 text-center font-mono tabular-nums text-xs rounded-lg border focus:outline-none focus:ring-2 focus:ring-teal-500/30 disabled:bg-slate-100 disabled:text-slate-500 ' + tone + '">' +
            '</td>';
        }).join('');

        return '<tr class="hover:bg-teal-50/30 transition-colors ' + (isDirty ? 'bg-amber-50/30' : 'bg-white') + '">' +
          '<td class="px-3 py-2 text-center font-mono tabular-nums text-slate-500 border-r border-slate-200">' + (idx + 1) + '</td>' +
          '<td class="px-3 py-2 font-mono tabular-nums text-slate-600 border-r border-slate-200 whitespace-nowrap">' + esc(stu.nis) + '</td>' +
          '<td class="px-3 py-2 font-mono tabular-nums text-slate-600 border-r border-slate-200 whitespace-nowrap">' + esc(stu.nisn || '—') + '</td>' +
          '<td class="px-3 py-2 font-semibold text-slate-900 border-r border-slate-200 whitespace-nowrap">' + esc(stu.name) + '</td>' +
          cellsHtml +
          '<td data-role="sum" class="px-3 py-2 text-center font-mono tabular-nums font-semibold text-indigo-800 border-r border-slate-200 bg-indigo-50/20">' + (item.filled > 0 ? fmtScore(item.total) : '—') + '</td>' +
          '<td data-role="avg" class="px-3 py-2 text-center font-mono tabular-nums font-bold text-emerald-800 border-r border-slate-200 bg-emerald-50/20">' + fmtScore(item.average) + '</td>' +
          '<td data-role="pred" class="px-3 py-2 text-center"><span class="inline-block px-2 py-0.5 text-[11px] font-bold rounded-md border ' + predClass(item.predicate) + '">' + esc(item.predicate) + '</span></td>' +
          '</tr>';
      }).join('');

      const orderBtnHtml = !READ_ONLY
        ? '<button type="button" onclick="rsemOpenColSettings()" class="inline-flex items-center gap-1.5 px-2.5 py-1 text-[11px] font-semibold text-teal-800 bg-teal-50 hover:bg-teal-100 border border-teal-200 rounded-lg cursor-pointer">' +
            '<i data-lucide="list-ordered" class="w-3.5 h-3.5"></i>' +
            'Atur Urutan Kolom (1–' + SUBJECTS.length + ')' +
          '</button>'
        : '';

      wrap.innerHTML = '<div class="bg-white border border-slate-200/90 rounded-xl shadow-xs overflow-hidden">' +
        '<div class="px-3 py-2 bg-slate-50/80 border-b border-slate-200 flex flex-wrap items-center justify-between gap-2">' +
        '<div>' +
        '<h3 class="text-sm font-bold text-slate-900">Tabel Input Nilai Raport Semester (' + SUBJECTS.length + ' Mata Pelajaran)</h3>' +
        '<p class="text-[11px] text-slate-500 mt-0.5">Masukkan nilai rentang 0–100. Nilai di bawah KKM ditandai merah secara otomatis.</p>' +
        '</div>' +
        '<div class="flex flex-wrap items-center gap-2">' +
        orderBtnHtml +
        '<span id="rsem-dirty-header-badge" class="hidden px-2.5 py-1 text-[11px] font-semibold bg-amber-50 text-amber-800 border border-amber-200 rounded-md"></span>' +
        '</div>' +
        '</div>' +
        '<div class="overflow-x-auto gradebook-scroll">' +
        '<table class="w-full text-xs border-collapse">' +
        '<thead><tr class="bg-teal-50/80 border-b border-teal-200 text-slate-800">' +
        '<th class="px-2 py-1.5 text-center font-bold border-r border-teal-200 w-10">No</th>' +
        '<th class="px-2 py-1.5 text-left font-bold border-r border-teal-200 min-w-[95px] whitespace-nowrap">NIS</th>' +
        '<th class="px-2 py-1.5 text-left font-bold border-r border-teal-200 min-w-[115px] whitespace-nowrap">NISN</th>' +
        '<th class="px-2 py-1.5 text-left font-bold border-r border-teal-200 min-w-[190px] whitespace-nowrap">Nama Siswa</th>' +
        thSubjs +
        '<th class="px-2 py-1.5 text-center font-bold border-r border-slate-200 bg-indigo-50/70 text-indigo-900 min-w-[78px]">Jumlah</th>' +
        '<th class="px-2 py-1.5 text-center font-bold border-r border-slate-200 bg-emerald-50/70 text-emerald-900 min-w-[82px]">Rata-Rata</th>' +
        '<th class="px-2 py-1.5 text-center font-bold bg-slate-50 text-slate-800 min-w-[70px]">Predikat</th>' +
        '</tr></thead>' +
        '<tbody class="divide-y divide-slate-200">' + rowsHtml + '</tbody>' +
        '</table></div>' +
        buildLegendHtml('text-teal-800') +
        '</div>';
      updateDirtyBadge();
    } else if (SECTION === 'rekap') {
      const targetList = selStu === 'ALL' ? list : visibleList;
      const subjAvgs = computeSubjectAverages(targetList);
      const dispAssessed = targetList.filter(function (s) { return s.filled > 0 && s.average !== null; });
      const dispClassAvg = dispAssessed.length
        ? Math.round((dispAssessed.reduce(function (a, b) { return a + b.average; }, 0) / dispAssessed.length) * 100) / 100
        : null;
      const dispAvgTotal = dispAssessed.length
        ? Math.round((dispAssessed.reduce(function (a, b) { return a + b.total; }, 0) / dispAssessed.length) * 100) / 100
        : null;
      const passAllCount = targetList.filter(function (s) { return s.filled > 0 && s.below === 0; }).length;

      const subjectPalette = [
        { bar: 'from-sky-500 to-blue-600', text: 'text-sky-800', thBg: 'bg-sky-50/90', thText: 'text-sky-900', footBg: 'bg-sky-50/80' },
        { bar: 'from-emerald-500 to-teal-600', text: 'text-emerald-800', thBg: 'bg-emerald-50/90', thText: 'text-emerald-900', footBg: 'bg-emerald-50/80' },
        { bar: 'from-violet-500 to-purple-600', text: 'text-violet-800', thBg: 'bg-violet-50/90', thText: 'text-violet-900', footBg: 'bg-violet-50/80' },
        { bar: 'from-teal-500 to-cyan-600', text: 'text-teal-800', thBg: 'bg-teal-50/90', thText: 'text-teal-900', footBg: 'bg-teal-50/80' },
        { bar: 'from-amber-500 to-orange-500', text: 'text-amber-800', thBg: 'bg-amber-50/90', thText: 'text-amber-900', footBg: 'bg-amber-50/80' },
        { bar: 'from-rose-500 to-pink-600', text: 'text-rose-800', thBg: 'bg-rose-50/90', thText: 'text-rose-900', footBg: 'bg-rose-50/80' },
        { bar: 'from-indigo-500 to-blue-600', text: 'text-indigo-800', thBg: 'bg-indigo-50/90', thText: 'text-indigo-900', footBg: 'bg-indigo-50/80' },
        { bar: 'from-cyan-500 to-sky-600', text: 'text-cyan-800', thBg: 'bg-cyan-50/90', thText: 'text-cyan-900', footBg: 'bg-cyan-50/80' },
        { bar: 'from-fuchsia-500 to-pink-600', text: 'text-fuchsia-800', thBg: 'bg-fuchsia-50/90', thText: 'text-fuchsia-900', footBg: 'bg-fuchsia-50/80' },
        { bar: 'from-lime-500 to-emerald-600', text: 'text-lime-800', thBg: 'bg-lime-50/90', thText: 'text-lime-900', footBg: 'bg-lime-50/80' },
        { bar: 'from-blue-500 to-indigo-600', text: 'text-blue-800', thBg: 'bg-blue-50/90', thText: 'text-blue-900', footBg: 'bg-blue-50/80' },
        { bar: 'from-orange-500 to-amber-600', text: 'text-orange-800', thBg: 'bg-orange-50/90', thText: 'text-orange-900', footBg: 'bg-orange-50/80' },
      ];

      const kpiHtml = '<div class="print:hidden grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3.5">' +
        '<div class="bg-gradient-to-br from-sky-50 via-cyan-50/80 to-blue-100/70 rounded-xl border border-sky-200/90 shadow-xs overflow-hidden rsem-fade-up rsem-stagger-1">' +
          '<div class="h-1 bg-gradient-to-r from-sky-500 to-cyan-500"></div>' +
          '<div class="p-2.5 flex items-start justify-between gap-2">' +
            '<div class="min-w-0">' +
              '<div class="text-[11px] font-bold tracking-wide text-sky-800">Siswa Sudah Dinilai</div>' +
              '<div class="mt-1 flex items-baseline gap-1.5 font-mono tabular-nums">' +
                '<span class="text-lg sm:text-xl font-extrabold text-slate-900">' + assessed.length + '</span>' +
                '<span class="text-xs font-semibold text-sky-800/80">/ ' + list.length + '</span>' +
              '</div>' +
              '<div class="text-[11px] text-sky-800/80 mt-0.5 truncate">Kelas ' + esc(CLASS_NAME) + '</div>' +
            '</div>' +
            '<span class="w-9 h-9 rounded-xl bg-gradient-to-br from-sky-500 to-cyan-600 text-white flex items-center justify-center shrink-0 shadow-xs"><i data-lucide="users" class="w-4 h-4"></i></span>' +
          '</div>' +
        '</div>' +
        '<div class="bg-gradient-to-br from-emerald-50 via-teal-50/80 to-cyan-100/60 rounded-xl border border-emerald-200/90 shadow-xs overflow-hidden rsem-fade-up rsem-stagger-2">' +
          '<div class="h-1 bg-gradient-to-r from-emerald-500 to-teal-500"></div>' +
          '<div class="p-2.5 flex items-start justify-between gap-2">' +
            '<div class="min-w-0">' +
              '<div class="text-[11px] font-bold tracking-wide text-emerald-800">Rata-Rata Kelas</div>' +
              '<div class="mt-1 text-lg sm:text-xl font-extrabold text-emerald-950 font-mono tabular-nums">' + fmtScore(classAvg) + '</div>' +
              '<div class="text-[11px] text-emerald-800/85 mt-0.5">Predikat Kelas: <strong>' + esc(calcPred(classAvg)) + '</strong></div>' +
            '</div>' +
            '<span class="w-9 h-9 rounded-xl bg-gradient-to-br from-emerald-500 to-teal-600 text-white flex items-center justify-center shrink-0 shadow-xs"><i data-lucide="trending-up" class="w-4 h-4"></i></span>' +
          '</div>' +
        '</div>' +
        '<div class="bg-gradient-to-br from-amber-50 via-orange-50/80 to-yellow-100/60 rounded-xl border border-amber-200/90 shadow-xs overflow-hidden rsem-fade-up rsem-stagger-3">' +
          '<div class="h-1 bg-gradient-to-r from-amber-500 to-orange-500"></div>' +
          '<div class="p-2.5 flex items-start justify-between gap-2">' +
            '<div class="min-w-0">' +
              '<div class="text-[11px] font-bold tracking-wide text-amber-900">Rata-Rata Tertinggi</div>' +
              '<div class="mt-1 text-lg sm:text-xl font-extrabold text-amber-950 font-mono tabular-nums">' + fmtScore(topStu ? topStu.average : null) + '</div>' +
              '<div class="text-[11px] text-amber-900/80 mt-0.5 truncate">' + esc(topStu ? topStu.stu.name : 'Belum ada nilai') + '</div>' +
            '</div>' +
            '<span class="w-9 h-9 rounded-xl bg-gradient-to-br from-amber-500 to-orange-500 text-white flex items-center justify-center shrink-0 shadow-xs"><i data-lucide="award" class="w-4 h-4"></i></span>' +
          '</div>' +
        '</div>' +
        '<div class="bg-gradient-to-br from-indigo-50 via-violet-50/80 to-purple-100/60 rounded-xl border border-indigo-200/90 shadow-xs overflow-hidden rsem-fade-up rsem-stagger-4">' +
          '<div class="h-1 bg-gradient-to-r from-indigo-500 to-violet-500"></div>' +
          '<div class="p-2.5 flex items-start justify-between gap-2">' +
            '<div class="min-w-0">' +
              '<div class="text-[11px] font-bold tracking-wide text-indigo-800">Mata Pelajaran Aktif</div>' +
              '<div class="mt-1 flex items-baseline gap-1.5 font-mono tabular-nums">' +
                '<span class="text-lg sm:text-xl font-extrabold text-indigo-950">' + SUBJECTS.length + '</span>' +
                '<span class="text-xs font-semibold text-indigo-700/80">mapel</span>' +
              '</div>' +
              '<div class="text-[11px] font-mono tabular-nums text-indigo-800/85 mt-0.5">Rata-Rata KKM: <strong>' + AVG_KKM + '</strong></div>' +
            '</div>' +
            '<span class="w-9 h-9 rounded-xl bg-gradient-to-br from-indigo-500 to-violet-600 text-white flex items-center justify-center shrink-0 shadow-xs"><i data-lucide="book-open" class="w-4 h-4"></i></span>' +
          '</div>' +
        '</div>' +
        '</div>';

      const barsItemsHtml = SUBJECTS.map(function (s, idx) {
        const pal = subjectPalette[idx % subjectPalette.length];
        const avgVal = subjAvgs[s.name];
        const isValid = typeof avgVal === 'number' && Number.isFinite(avgVal);
        const isBelow = isValid && avgVal < (Number(s.kkm) || 75);
        const pct = isValid ? Math.max(4, Math.min(100, avgVal)) : 0;
        return '<div class="space-y-1">' +
          '<div class="flex items-center justify-between text-xs gap-2">' +
            '<span class="font-semibold truncate ' + pal.text + '" title="' + esc(s.name) + '">' +
              (idx + 1) + '. ' + esc(s.code) +
              '<span class="font-normal text-slate-400 ml-1.5 font-mono text-[10px]">KKM ' + s.kkm + '</span>' +
            '</span>' +
            '<span class="font-mono tabular-nums font-bold shrink-0 flex items-center gap-1.5">' +
              (isBelow ? '<span class="text-[10px] font-semibold text-rose-600">&lt; KKM</span>' : '') +
              '<span class="' + (isBelow ? 'text-rose-600' : 'text-slate-900') + '">' + fmtScore(avgVal) + '</span>' +
            '</span>' +
          '</div>' +
          '<div class="h-2 w-full rounded-full bg-slate-100 overflow-hidden">' +
            '<div class="h-full rounded-full bg-gradient-to-r ' + (isBelow ? 'from-rose-500 to-orange-500' : pal.bar) + ' rsem-bar-grow" style="width:' + pct + '%"></div>' +
          '</div>' +
        '</div>';
      }).join('');

      const barsHtml = (targetList.length > 0 && SUBJECTS.length > 0)
        ? '<div class="print:hidden bg-white rounded-xl border border-teal-100 shadow-xs overflow-hidden rsem-fade-up rsem-stagger-2">' +
            '<div class="h-1 bg-gradient-to-r from-emerald-500 via-sky-500 to-violet-500"></div>' +
            '<div class="px-3 py-2 border-b border-slate-100 bg-gradient-to-r from-emerald-50/60 via-white to-violet-50/60 flex flex-wrap items-center justify-between gap-2">' +
              '<div>' +
                '<h3 class="text-sm font-bold text-slate-900">Ringkasan Capaian per Mata Pelajaran</h3>' +
                '<p class="text-xs text-slate-500 mt-0.5">Rata-rata nilai kelas dibandingkan KKM masing-masing mata pelajaran (skala 0–100)</p>' +
              '</div>' +
              '<div class="text-[11px] font-mono tabular-nums text-slate-600">' +
                'Tuntas semua ' + passAllCount + '/' + dispAssessed.length + ' · KKM rata-rata ' + AVG_KKM +
              '</div>' +
            '</div>' +
            '<div class="p-2.5 sm:p-3 grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-x-6 gap-y-3">' +
              barsItemsHtml +
            '</div>' +
          '</div>'
        : '';

      const thSubjs = SUBJECTS.map(function (s, idx) {
        const pal = subjectPalette[idx % subjectPalette.length];
        return '<th class="px-2 py-2.5 text-center font-bold border-r border-slate-200 min-w-[74px] ' + pal.thBg + '" title="' + esc((idx + 1) + '. ' + s.name + ' (KKM ' + s.kkm + ')') + '">' +
          '<div class="text-[11px] font-mono font-bold whitespace-nowrap ' + pal.thText + '">' + (idx + 1) + '. ' + esc(s.code) + '</div>' +
          '<div class="text-[10px] font-normal text-slate-500 mt-0.5 font-mono whitespace-nowrap">KKM ' + s.kkm + '</div>' +
          '</th>';
      }).join('');

      const rowsHtml = visibleList.map(function (item, idx) {
        const statusText = item.filled === 0 ? 'Belum Ada Nilai' : (item.below === 0 ? 'Tuntas Semua' : item.below + ' Mapel < KKM');
        const statusCls = item.filled === 0 ? 'bg-slate-50 text-slate-500 border-slate-200' : (item.below === 0 ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-rose-50 text-rose-700 border-rose-200');
        const cells = SUBJECTS.map(function (s) {
          const val = item.scores[s.name];
          const cls = val === null ? 'text-slate-300' : (val < s.kkm ? 'text-rose-600 font-semibold bg-rose-50/50' : (val >= 90 ? 'text-emerald-700 font-semibold bg-emerald-50/25' : 'text-slate-800'));
          return '<td class="px-2 py-1.5 text-center font-mono tabular-nums border-r border-slate-100 ' + cls + '">' + fmtScore(val) + '</td>';
        }).join('');
        return '<tr class="' + (idx % 2 === 1 ? 'bg-slate-50/45' : 'bg-white') + ' hover:bg-teal-50/40 transition-colors">' +
          '<td class="px-2 py-1.5 text-center font-mono tabular-nums text-slate-500 border-r border-slate-200">' + (idx + 1) + '</td>' +
          '<td class="px-2 py-1.5 font-mono tabular-nums text-slate-600 border-r border-slate-200 whitespace-nowrap">' + esc(item.stu.nis) + '</td>' +
          '<td class="px-2 py-1.5 font-mono tabular-nums text-slate-600 border-r border-slate-200 whitespace-nowrap">' + esc(item.stu.nisn || '—') + '</td>' +
          '<td class="px-2 py-1.5 font-semibold text-slate-900 border-r border-slate-300 whitespace-nowrap">' + esc(item.stu.name) + '</td>' +
          cells +
          '<td class="px-2 py-1.5 text-center font-mono tabular-nums font-semibold text-indigo-900 border-r border-slate-200 bg-indigo-50/35">' + (item.filled > 0 ? fmtScore(item.total) : '—') + '</td>' +
          '<td class="px-2 py-1.5 text-center font-mono tabular-nums font-extrabold text-emerald-900 border-r border-slate-200 bg-emerald-50/45">' + fmtScore(item.average) + '</td>' +
          '<td class="px-2 py-1.5 text-center border-r border-slate-100"><span class="inline-block px-2 py-0.5 text-[11px] font-bold rounded-md border ' + predClass(item.predicate) + '">' + esc(item.predicate) + '</span></td>' +
          '<td class="px-2 py-1.5 text-center"><span class="inline-block px-2 py-0.5 text-[11px] font-semibold rounded-md border whitespace-nowrap ' + statusCls + '">' + esc(statusText) + '</span></td>' +
          '</tr>';
      }).join('');

      const footCells = SUBJECTS.map(function (s, idx) {
        const pal = subjectPalette[idx % subjectPalette.length];
        const avgVal = subjAvgs[s.name];
        const isBelow = typeof avgVal === 'number' && Number.isFinite(avgVal) && avgVal < (Number(s.kkm) || 75);
        return '<td class="px-2 py-1.5 text-center font-mono tabular-nums border-r border-slate-200 ' + pal.footBg + ' ' + (isBelow ? 'text-rose-700' : pal.thText) + '">' + fmtScore(avgVal) + '</td>';
      }).join('');

      const colorLegendHtml = '<div class="px-5 py-3 bg-gradient-to-r from-slate-50 via-white to-slate-50 border-t border-slate-200">' +
        '<div class="text-[11px] font-semibold text-slate-600 mb-1.5">Keterangan Kode Mata Pelajaran:</div>' +
        '<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-x-4 gap-y-1 text-[11px] text-slate-700">' +
        SUBJECTS.map(function (s, idx) {
          const pal = subjectPalette[idx % subjectPalette.length];
          return '<div class="truncate" title="' + esc(s.name) + '"><span class="font-mono font-bold ' + pal.text + '">' + (idx + 1) + '. ' + esc(s.code) + '</span> <span class="text-slate-400">—</span> ' + esc(s.name) + '</div>';
        }).join('') +
        '</div>' +
        '</div>';

      wrap.innerHTML = kpiHtml +
        barsHtml +
        '<div class="bg-white border border-teal-200/80 rounded-xl shadow-sm overflow-hidden rsem-fade-up rsem-stagger-3">' +
        '<div class="print:hidden h-1.5 bg-gradient-to-r from-emerald-500 via-teal-500 to-indigo-500"></div>' +
        '<div class="px-3 py-2 bg-gradient-to-r from-emerald-50/70 via-white to-indigo-50/60 border-b border-slate-200 flex flex-wrap items-center justify-between gap-2">' +
        '<div>' +
        '<h3 class="text-sm font-bold text-slate-900">Rekapitulasi Nilai Raport Semester (' + SUBJECTS.length + ' Mata Pelajaran)</h3>' +
        '<p class="text-xs text-slate-500 mt-0.5">Menampilkan nilai per mata pelajaran, jumlah nilai, rata-rata, predikat, dan ketuntasan KKM.</p>' +
        '</div>' +
        '<div class="print:hidden text-[11px] font-mono tabular-nums text-slate-600">' + visibleList.length + ' siswa ditampilkan</div>' +
        '</div>' +
        '<div class="overflow-x-auto gradebook-scroll">' +
        '<table class="w-full text-xs border-collapse rsem-table">' +
        '<thead><tr class="border-b border-slate-200 text-slate-800">' +
        '<th class="px-2 py-1.5 text-center font-bold bg-slate-100 border-r border-slate-200 w-10">No</th>' +
        '<th class="px-2 py-1.5 text-left font-bold bg-slate-100 border-r border-slate-200 min-w-[95px] whitespace-nowrap">NIS</th>' +
        '<th class="px-2 py-1.5 text-left font-bold bg-slate-100 border-r border-slate-200 min-w-[115px] whitespace-nowrap">NISN</th>' +
        '<th class="px-2 py-1.5 text-left font-bold bg-slate-100 border-r border-slate-300 min-w-[185px] whitespace-nowrap">Nama Siswa</th>' +
        thSubjs +
        '<th class="px-2 py-1.5 text-center font-bold border-r border-indigo-700 bg-gradient-to-b from-indigo-600 to-blue-700 text-white min-w-[84px]">Jumlah Nilai</th>' +
        '<th class="px-2 py-1.5 text-center font-bold border-r border-emerald-700 bg-gradient-to-b from-emerald-600 to-teal-700 text-white min-w-[84px]">Rata-Rata</th>' +
        '<th class="px-2 py-1.5 text-center font-bold border-r border-slate-200 bg-violet-50 text-violet-900 min-w-[72px]">Predikat</th>' +
        '<th class="px-2 py-1.5 text-center font-bold bg-slate-100 text-slate-800 min-w-[118px]">Ketuntasan</th>' +
        '</tr></thead>' +
        '<tbody class="divide-y divide-slate-100">' + rowsHtml + '</tbody>' +
        '<tfoot><tr class="bg-slate-100 border-t-2 border-teal-200 font-bold text-slate-800">' +
        '<td colspan="4" class="px-2 py-1.5 text-right border-r border-slate-300">Rata-Rata Per Mata Pelajaran</td>' +
        footCells +
        '<td class="px-2 py-1.5 text-center font-mono tabular-nums border-r border-slate-200 bg-indigo-100/80 text-indigo-950">' + fmtScore(dispAvgTotal) + '</td>' +
        '<td class="px-2 py-1.5 text-center font-mono tabular-nums border-r border-slate-200 bg-emerald-100 text-emerald-950">' + fmtScore(dispClassAvg) + '</td>' +
        '<td colspan="2" class="px-2 py-1.5 text-center text-[11px] text-slate-600">' + dispAssessed.length + ' Siswa Dinilai</td>' +
        '</tr></tfoot>' +
        '</table></div>' +
        colorLegendHtml +
        '</div>';
    } else if (SECTION === 'peringkat-global') {
      const pakSet = new Set(PAK_CLASS_IDS || []);
      const gSelEl = document.getElementById('rsem-global-student-filter');
      const gSelStu = gSelEl ? gSelEl.value : 'ALL';
      const gQueryEl = document.getElementById('rsem-global-search-input');
      const gQuery = gQueryEl ? gQueryEl.value.trim().toLowerCase() : '';

      const rawGlobal = GLOBAL_STUDENTS.map(function (stu) {
        const isPak = pakSet.has(stu.classId);
        const clsSubjects = SAVED_SUBJECT_ORDER.filter(function (c) {
          return isPak || String(c).toUpperCase() !== 'PAK';
        }).map(function (c) {
          return ALL_SUBJECTS_BY_CODE[String(c).toUpperCase()];
        }).filter(Boolean);
        const recScores = GLOBAL_SCORE_MAP[stu.classId + '__' + stu.id] || {};
        const vals = [];
        clsSubjects.forEach(function (subj) {
          const v = readSubjectScore(recScores, subj);
          if (v !== null) vals.push(v);
        });
        const filled = vals.length;
        const sumVal = vals.reduce(function (a, b) { return a + b; }, 0);
        const total = filled > 0 ? Math.round(sumVal * 100) / 100 : 0;
        const average = filled > 0 ? Math.round((total / filled) * 100) / 100 : null;
        return {
          stu: stu,
          className: stu.className,
          gradeLevel: stu.gradeLevel,
          filled: filled,
          total: total,
          average: average,
          predicate: calcPred(average),
          rank: null,
          classRank: null,
        };
      });

      const sortRankFn = function (a, b) {
        const aHas = a.average !== null ? 1 : 0;
        const bHas = b.average !== null ? 1 : 0;
        if (aHas !== bHas) return bHas - aHas;
        if (a.average !== null && b.average !== null && b.average !== a.average) return b.average - a.average;
        if (b.total !== a.total) return b.total - a.total;
        return String(a.stu.name || '').localeCompare(String(b.stu.name || ''), 'id');
      };

      const gSorted = rawGlobal.slice().sort(sortRankFn);
      let prevGKey = '';
      let prevGRank = 0;
      gSorted.forEach(function (item, idx) {
        if (item.average === null) {
          item.rank = null;
          return;
        }
        const key = item.average.toFixed(4) + '|' + item.total.toFixed(4);
        if (key === prevGKey) {
          item.rank = prevGRank;
        } else {
          item.rank = idx + 1;
          prevGRank = item.rank;
          prevGKey = key;
        }
      });

      const byClassMap = {};
      gSorted.forEach(function (item) {
        if (!byClassMap[item.stu.classId]) byClassMap[item.stu.classId] = [];
        byClassMap[item.stu.classId].push(item);
      });
      Object.keys(byClassMap).forEach(function (cid) {
        const arr = byClassMap[cid].slice().sort(sortRankFn);
        let pKey = '';
        let pRank = 0;
        arr.forEach(function (item, idx) {
          if (item.average === null) {
            item.classRank = null;
            return;
          }
          const k = item.average.toFixed(4) + '|' + item.total.toFixed(4);
          if (k === pKey) item.classRank = pRank;
          else {
            item.classRank = idx + 1;
            pRank = item.classRank;
            pKey = k;
          }
        });
      });

      const displayedGlobal = gSorted.filter(function (item) {
        if (gSelStu !== 'ALL' && item.stu.id !== gSelStu) return false;
        if (gQuery) {
          const hay = (item.stu.name + ' ' + item.stu.nis + ' ' + item.stu.nisn + ' ' + item.className + ' ' + item.gradeLevel).toLowerCase();
          if (hay.indexOf(gQuery) === -1) return false;
        }
        return true;
      });

      const gAssessed = gSorted.filter(function (x) { return x.average !== null; });
      const gAvg = gAssessed.length
        ? Math.round((gAssessed.reduce(function (a, b) { return a + b.average; }, 0) / gAssessed.length) * 100) / 100
        : null;
      const gTop = gAssessed[0] || null;
      const predCounts = { A: 0, B: 0, C: 0, D: 0 };
      gAssessed.forEach(function (x) {
        if (predCounts[x.predicate] !== undefined) predCounts[x.predicate] += 1;
      });
      const assessedPct = gSorted.length > 0 ? Math.max(6, Math.round((gAssessed.length / gSorted.length) * 100)) : 6;
      const topPct = gTop && gTop.average !== null ? Math.max(8, Math.min(100, Math.round(gTop.average))) : 8;
      const avgPct = gAvg !== null ? Math.max(8, Math.min(100, Math.round(gAvg))) : 8;

      const kpiStripHtml = '<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3.5">' +
        '<div class="bg-gradient-to-br from-sky-50 via-cyan-50/70 to-indigo-100/80 border border-sky-200/90 rounded-xl p-2.5 shadow-xs rsem-fade-up rsem-stagger-1">' +
          '<div class="flex items-start justify-between gap-2"><div>' +
            '<div class="text-[11px] font-bold tracking-wide text-sky-800">Total Siswa Aktif</div>' +
            '<div class="mt-1 flex items-baseline gap-2"><span class="text-lg sm:text-xl font-extrabold font-mono tabular-nums text-slate-900">' + gSorted.length + '</span><span class="text-[11px] font-semibold text-sky-700 whitespace-nowrap">' + (SELECTED_GRADE ? 'Tkt ' + esc(SELECTED_GRADE) + ' · ' : '') + GLOBAL_CLASSES_COUNT + ' Kls</span></div>' +
          '</div><span class="p-2.5 rounded-xl bg-gradient-to-br from-sky-500 to-indigo-600 text-white shadow-sm shrink-0"><i data-lucide="users" class="w-4 h-4"></i></span></div>' +
          '<div class="mt-3 h-1.5 w-full rounded-full bg-sky-200/70 overflow-hidden"><div class="h-full rounded-full bg-gradient-to-r from-sky-500 to-indigo-600 rsem-bar-grow" style="width:' + (gSorted.length > 0 ? '100%' : '8%') + '"></div></div>' +
        '</div>' +
        '<div class="bg-gradient-to-br from-emerald-50 via-teal-50/70 to-cyan-100/80 border border-emerald-200/90 rounded-xl p-2.5 shadow-xs rsem-fade-up rsem-stagger-2">' +
          '<div class="flex items-start justify-between gap-2"><div>' +
            '<div class="text-[11px] font-bold tracking-wide text-emerald-800">Siswa Sudah Dinilai</div>' +
            '<div class="mt-1 flex items-baseline gap-2"><span class="text-lg sm:text-xl font-extrabold font-mono tabular-nums text-slate-900">' + gAssessed.length + '</span><span class="text-[11px] font-semibold text-emerald-700 whitespace-nowrap">/' + gSorted.length + ' (' + (gSorted.length > 0 ? Math.round((gAssessed.length / gSorted.length) * 100) : 0) + '%)</span></div>' +
          '</div><span class="p-2.5 rounded-xl bg-gradient-to-br from-emerald-500 to-teal-600 text-white shadow-sm shrink-0"><i data-lucide="check-circle-2" class="w-4 h-4"></i></span></div>' +
          '<div class="mt-3 h-1.5 w-full rounded-full bg-emerald-200/70 overflow-hidden"><div class="h-full rounded-full bg-gradient-to-r from-emerald-500 to-teal-600 rsem-bar-grow" style="width:' + assessedPct + '%"></div></div>' +
        '</div>' +
        '<div class="bg-gradient-to-br from-amber-50 via-yellow-50/80 to-orange-100/80 border border-amber-300/90 rounded-xl p-2.5 shadow-xs rsem-fade-up rsem-stagger-3">' +
          '<div class="flex items-start justify-between gap-2"><div class="min-w-0">' +
            '<div class="text-[11px] font-bold tracking-wide text-amber-800">Rata-Rata Tertinggi</div>' +
            '<div class="mt-1"><span class="text-lg sm:text-xl font-extrabold font-mono tabular-nums text-amber-950">' + fmtScore(gTop ? gTop.average : null) + '</span></div>' +
            '<div class="text-[11px] font-semibold text-amber-800/90 truncate mt-0.5">' + esc(gTop ? (gTop.stu.name + ' (' + gTop.className + ')') : 'Belum ada nilai') + '</div>' +
          '</div><span class="p-2.5 rounded-xl bg-gradient-to-br from-amber-500 to-orange-600 text-white shadow-sm shrink-0"><i data-lucide="crown" class="w-4 h-4"></i></span></div>' +
          '<div class="mt-2 h-1.5 w-full rounded-full bg-amber-200/80 overflow-hidden"><div class="h-full rounded-full bg-gradient-to-r from-amber-500 to-orange-500 rsem-bar-grow" style="width:' + topPct + '%"></div></div>' +
        '</div>' +
        '<div class="bg-gradient-to-br from-violet-50 via-purple-50/70 to-fuchsia-100/80 border border-violet-200/90 rounded-xl p-2.5 shadow-xs rsem-fade-up rsem-stagger-4">' +
          '<div class="flex items-start justify-between gap-2"><div>' +
            '<div class="text-[11px] font-bold tracking-wide text-violet-800">Rata-Rata Global</div>' +
            '<div class="mt-1 flex items-baseline gap-2"><span class="text-lg sm:text-xl font-extrabold font-mono tabular-nums text-violet-950">' + fmtScore(gAvg) + '</span><span class="text-[11px] font-semibold text-violet-700 whitespace-nowrap">' + esc(SEMESTER) + '</span></div>' +
          '</div><span class="p-2.5 rounded-xl bg-gradient-to-br from-violet-500 to-fuchsia-600 text-white shadow-sm shrink-0"><i data-lucide="trending-up" class="w-4 h-4"></i></span></div>' +
          '<div class="mt-3 h-1.5 w-full rounded-full bg-violet-200/70 overflow-hidden"><div class="h-full rounded-full bg-gradient-to-r from-violet-500 to-fuchsia-600 rsem-bar-grow" style="width:' + avgPct + '%"></div></div>' +
        '</div>' +
      '</div>';

      const top3G = gAssessed.slice(0, 3);
      const podiumHtml = (top3G.length > 0 && gSelStu === 'ALL' && !gQuery)
        ? '<div class="grid grid-cols-1 md:grid-cols-3 gap-2 rsem-fade-up rsem-stagger-2">' + top3G.map(function (item) {
            const is1 = item.rank === 1;
            const is2 = item.rank === 2;
            const cardTone = is1
              ? 'bg-gradient-to-br from-amber-400 via-yellow-400 to-orange-500 text-amber-950 border-amber-300 shadow-lg ring-2 ring-amber-200/70'
              : (is2
                ? 'bg-gradient-to-br from-slate-600 via-indigo-600 to-sky-600 text-white border-indigo-400 shadow-md'
                : 'bg-gradient-to-br from-orange-500 via-rose-500 to-pink-600 text-white border-rose-400 shadow-md');
            const pillTone = is1 ? 'bg-amber-950/15 text-amber-950 border-amber-900/20' : 'bg-white/20 text-white border-white/30';
            const iconBox = is1 ? 'bg-white/40 text-amber-950' : 'bg-white/20 text-white';
            const subText = is1 ? 'text-amber-950/80' : 'text-white/85';
            const iconName = is1 ? 'crown' : (is2 ? 'medal' : 'award');
            return '<div class="relative overflow-hidden rounded-xl border p-3 flex flex-col justify-between gap-3 transition-transform duration-150 hover:-translate-y-0.5 ' + cardTone + '">' +
              '<div aria-hidden="true" class="pointer-events-none absolute -top-10 -right-10 w-32 h-32 rounded-full bg-white/20 blur-2xl"></div>' +
              '<div class="relative flex items-start justify-between gap-3">' +
                '<div class="flex flex-wrap items-center gap-1.5">' +
                  '<span class="inline-flex items-center gap-1 px-2.5 py-1 text-xs font-extrabold rounded-lg border font-mono tabular-nums ' + pillTone + '"><i data-lucide="' + iconName + '" class="w-3.5 h-3.5"></i>Juara ' + item.rank + '</span>' +
                  '<span class="px-2 py-0.5 text-[11px] font-bold rounded-md border ' + pillTone + '">' + esc(item.className) + '</span>' +
                '</div>' +
                '<span class="p-2 rounded-xl shrink-0 ' + iconBox + '"><i data-lucide="' + (is1 ? 'trophy' : iconName) + '" class="w-5 h-5"></i></span>' +
              '</div>' +
              '<div class="relative min-w-0">' +
                '<div class="text-lg font-extrabold truncate leading-tight">' + esc(item.stu.name) + '</div>' +
                '<div class="text-[11px] font-mono mt-0.5 ' + subText + '">NIS: ' + esc(item.stu.nis) + ' · Rank Kelas ' + (item.classRank !== null ? item.classRank : '—') + ' · Predikat <strong>' + esc(item.predicate) + '</strong></div>' +
              '</div>' +
              '<div class="relative flex items-end justify-between gap-2 pt-2.5 border-t ' + (is1 ? 'border-amber-900/15' : 'border-white/20') + '">' +
                '<div><div class="text-[10px] font-bold tracking-wide ' + subText + '">Jumlah Nilai</div><div class="text-sm font-bold font-mono tabular-nums">' + fmtScore(item.total) + '</div></div>' +
                '<div class="text-right"><div class="text-[10px] font-bold tracking-wide ' + subText + '">Rata-Rata</div><div class="text-3xl font-black font-mono tabular-nums leading-none">' + fmtScore(item.average) + '</div></div>' +
              '</div></div>';
          }).join('') + '</div>'
        : '';

      const clsPalette = [
        'bg-sky-50 text-sky-800 border-sky-200',
        'bg-violet-50 text-violet-800 border-violet-200',
        'bg-teal-50 text-teal-800 border-teal-200',
        'bg-fuchsia-50 text-fuchsia-800 border-fuchsia-200',
        'bg-amber-50 text-amber-800 border-amber-200',
        'bg-rose-50 text-rose-800 border-rose-200',
      ];
      const gRowsHtml = displayedGlobal.length === 0
        ? '<tr><td colspan="9" class="p-8 text-center text-xs text-slate-500">Tidak ada siswa yang cocok dengan filter atau pencarian saat ini.</td></tr>'
        : displayedGlobal.map(function (item) {
            const rb = item.rank === 1
              ? 'bg-gradient-to-br from-amber-400 to-orange-500 text-white border-amber-500 shadow-xs'
              : (item.rank === 2
                ? 'bg-gradient-to-br from-slate-500 to-indigo-600 text-white border-indigo-600 shadow-xs'
                : (item.rank === 3
                  ? 'bg-gradient-to-br from-orange-500 to-rose-500 text-white border-rose-500 shadow-xs'
                  : (item.rank !== null && item.rank <= 10
                    ? 'bg-gradient-to-br from-indigo-100 to-violet-100 text-indigo-800 border-indigo-300'
                    : (item.rank !== null ? 'bg-indigo-50 text-indigo-700 border-indigo-200' : 'bg-slate-50 text-slate-400 border-slate-200'))));
            const rRow = item.rank === 1
              ? 'bg-gradient-to-r from-amber-50/90 via-yellow-50/50 to-white hover:from-amber-100/70'
              : (item.rank === 2
                ? 'bg-gradient-to-r from-indigo-50/75 via-slate-50/60 to-white hover:from-indigo-100/60'
                : (item.rank === 3
                  ? 'bg-gradient-to-r from-orange-50/80 via-rose-50/40 to-white hover:from-orange-100/60'
                  : 'bg-white hover:bg-gradient-to-r hover:from-indigo-50/40 hover:to-amber-50/30'));
            const hash = String(item.className || '').split('').reduce(function (a, ch) { return a + ch.charCodeAt(0); }, 0);
            const cTone = clsPalette[hash % clsPalette.length];
            const avgV = item.average !== null ? item.average : 0;
            const barClr = avgV >= 85 ? 'from-emerald-500 to-teal-500' : (avgV >= 75 ? 'from-sky-500 to-indigo-500' : (avgV >= 65 ? 'from-amber-400 to-orange-500' : 'from-rose-500 to-pink-500'));
            const predStrong = item.predicate === 'A'
              ? 'bg-gradient-to-r from-emerald-500 to-teal-500 text-white border-emerald-600'
              : (item.predicate === 'B'
                ? 'bg-gradient-to-r from-sky-500 to-indigo-500 text-white border-sky-600'
                : (item.predicate === 'C'
                  ? 'bg-gradient-to-r from-amber-400 to-orange-500 text-white border-amber-500'
                  : (item.predicate === 'D'
                    ? 'bg-gradient-to-r from-rose-500 to-pink-500 text-white border-rose-600'
                    : 'bg-slate-100 text-slate-400 border-slate-200')));
            return '<tr class="transition-colors ' + rRow + '">' +
              '<td class="px-3.5 py-2.5 text-center border-r border-slate-200/70"><span class="inline-flex items-center justify-center gap-0.5 min-w-[42px] px-2.5 py-1 text-xs font-extrabold rounded-lg border font-mono tabular-nums ' + rb + '">' + (item.rank === 1 ? '<i data-lucide="crown" class="w-3 h-3"></i>' : '') + (item.rank !== null ? item.rank : '—') + '</span></td>' +
              '<td class="px-2 py-1.5 text-center border-r border-slate-200/70"><span class="inline-block px-2 py-0.5 text-[11px] font-bold rounded-md border bg-sky-50 text-sky-800 border-sky-200 font-mono tabular-nums">' + (item.classRank !== null ? item.classRank : '—') + '</span></td>' +
              '<td class="px-3.5 py-2.5 border-r border-slate-200/70 whitespace-nowrap"><span class="inline-block px-2 py-0.5 rounded-md border text-[11px] font-bold ' + cTone + '">' + esc(item.className) + '</span></td>' +
              '<td class="px-3.5 py-2.5 font-mono tabular-nums text-slate-600 border-r border-slate-200/70 whitespace-nowrap">' + esc(item.stu.nis) + '</td>' +
              '<td class="px-3.5 py-2.5 font-mono tabular-nums text-slate-600 border-r border-slate-200/70 whitespace-nowrap">' + esc(item.stu.nisn || '—') + '</td>' +
              '<td class="px-3.5 py-2.5 font-bold text-slate-900 border-r border-slate-200/70 whitespace-nowrap">' + esc(item.stu.name) + '</td>' +
              '<td class="px-3.5 py-2.5 text-center font-mono tabular-nums font-bold text-blue-900 border-r border-slate-200/70 bg-blue-50/35">' + (item.filled > 0 ? fmtScore(item.total) : '—') + '</td>' +
              '<td class="px-3.5 py-2.5 text-center border-r border-slate-200/70 bg-emerald-50/30"><div class="flex flex-col items-center gap-1"><span class="font-mono tabular-nums font-extrabold text-emerald-950">' + fmtScore(item.average) + '</span>' + (item.average !== null ? '<div class="w-16 h-1.5 rounded-full bg-slate-200 overflow-hidden"><div class="h-full rounded-full bg-gradient-to-r ' + barClr + '" style="width:' + Math.max(6, Math.min(100, Math.round(avgV))) + '%"></div></div>' : '') + '</div></td>' +
              '<td class="px-3.5 py-2.5 text-center"><span class="inline-block min-w-[30px] px-2.5 py-0.5 text-[11px] font-extrabold rounded-md border ' + predStrong + '">' + esc(item.predicate) + '</span></td>' +
              '</tr>';
          }).join('');

      window.__rsemGlobalExportRows = displayedGlobal;

      wrap.innerHTML = kpiStripHtml + podiumHtml +
        '<div class="bg-white border border-indigo-200/80 rounded-xl shadow-sm overflow-hidden rsem-fade-up rsem-stagger-3">' +
        '<div class="h-1.5 bg-gradient-to-r from-indigo-500 via-sky-500 to-amber-500"></div>' +
        '<div class="px-3 py-2 bg-gradient-to-r from-indigo-50/80 via-white to-amber-50/70 border-b border-indigo-100 flex flex-wrap items-center justify-between gap-3">' +
          '<div><h3 class="text-sm font-extrabold text-slate-900 flex items-center gap-2">' +
            '<span class="p-1.5 rounded-lg bg-gradient-to-br from-indigo-500 to-violet-600 text-white shadow-2xs shrink-0"><i data-lucide="globe" class="w-3.5 h-3.5"></i></span>' +
            '<span>Daftar Peringkat Global (' + (SELECTED_GRADE ? 'Tingkat ' + esc(SELECTED_GRADE) : 'Lintas Kelas') + ') — ' + esc(ACADEMIC_YEAR) + ' (' + esc(SEMESTER) + ')</span>' +
          '</h3><p class="text-[11px] text-slate-600 mt-1">Diurutkan berdasarkan Rata-Rata Nilai tertinggi (lalu Jumlah Nilai tertinggi). Menampilkan <strong class="text-indigo-700 font-mono tabular-nums">' + displayedGlobal.length + '</strong> dari <strong class="font-mono tabular-nums">' + gSorted.length + '</strong> siswa.' + (displayedGlobal.length >= 50 ? ' <span class="text-amber-700 font-semibold">(Tabel dapat digulir ke bawah setelah baris ke-50)</span>' : '') + '</p></div>' +
          '<div class="flex flex-wrap items-center gap-1.5 text-[11px] font-bold font-mono tabular-nums">' +
            '<span class="px-2.5 py-1 rounded-lg bg-emerald-100 text-emerald-800 border border-emerald-200">A: ' + predCounts.A + '</span>' +
            '<span class="px-2.5 py-1 rounded-lg bg-sky-100 text-sky-800 border border-sky-200">B: ' + predCounts.B + '</span>' +
            '<span class="px-2.5 py-1 rounded-lg bg-amber-100 text-amber-800 border border-amber-200">C: ' + predCounts.C + '</span>' +
            '<span class="px-2.5 py-1 rounded-lg bg-rose-100 text-rose-800 border border-rose-200">D: ' + predCounts.D + '</span>' +
          '</div>' +
        '</div>' +
        '<div class="overflow-x-auto overflow-y-auto overscroll-contain portal-online-scroll max-h-[2300px] print:max-h-none print:overflow-visible"><table class="w-full text-xs border-collapse rsem-table">' +
        '<thead class="sticky top-0 z-10 shadow-[inset_0_-2px_0_0_#c7d2fe]"><tr class="border-b-2 border-indigo-200 text-slate-800">' +
          '<th class="px-3.5 py-3 text-center font-extrabold border-r border-indigo-200/70 bg-gradient-to-b from-indigo-100 to-indigo-50 text-indigo-950 w-24 whitespace-nowrap">Rank Global</th>' +
          '<th class="px-3 py-3 text-center font-bold border-r border-sky-200/70 bg-gradient-to-b from-sky-100 to-sky-50 text-sky-950 w-22 whitespace-nowrap">Rank Kelas</th>' +
          '<th class="px-3.5 py-3 text-left font-bold border-r border-violet-200/70 bg-gradient-to-b from-violet-100 to-violet-50 text-violet-950 whitespace-nowrap">Tingkat / Kelas</th>' +
          '<th class="px-3.5 py-3 text-left font-bold border-r border-slate-200 bg-slate-50 whitespace-nowrap min-w-[95px]">NIS</th>' +
          '<th class="px-3.5 py-3 text-left font-bold border-r border-slate-200 bg-slate-50 whitespace-nowrap min-w-[110px]">NISN</th>' +
          '<th class="px-3.5 py-3 text-left font-bold border-r border-slate-200 bg-slate-50 whitespace-nowrap min-w-[200px]">Nama Siswa</th>' +
          '<th class="px-3.5 py-3 text-center font-bold border-r border-blue-200/70 bg-gradient-to-b from-blue-100 to-blue-50 text-blue-950 whitespace-nowrap">Jumlah Nilai</th>' +
          '<th class="px-3.5 py-3 text-center font-bold border-r border-emerald-200/70 bg-gradient-to-b from-emerald-100 to-emerald-50 text-emerald-950 whitespace-nowrap min-w-[125px]">Rata-Rata Nilai</th>' +
          '<th class="px-3.5 py-3 text-center font-bold bg-gradient-to-b from-amber-100 to-amber-50 text-amber-950 whitespace-nowrap">Predikat</th>' +
        '</tr></thead>' +
        '<tbody class="divide-y divide-slate-200/80">' + gRowsHtml + '</tbody>' +
        '</table></div></div>';
    } else {
      const predCounts = { A: 0, B: 0, C: 0, D: 0 };
      assessed.forEach(function (x) {
        if (predCounts[x.predicate] !== undefined) predCounts[x.predicate] += 1;
      });
      const assessedPct = list.length > 0 ? Math.round((assessed.length / list.length) * 100) : 0;
      const predAPct = assessed.length > 0 ? Math.round((predCounts.A / assessed.length) * 100) : 0;
      const top3 = ranked.filter(function (x) { return x.rank !== null && x.rank <= 3; }).slice(0, 3);
      const topClassStu = top3[0] || null;

      const kpiHtml = '<div class="print:hidden grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3.5">' +
        '<div class="bg-gradient-to-br from-sky-50 via-cyan-50/80 to-blue-100/70 rounded-xl border border-sky-200/90 shadow-xs overflow-hidden rsem-fade-up rsem-stagger-1">' +
          '<div class="h-1 bg-gradient-to-r from-sky-500 to-cyan-500"></div>' +
          '<div class="p-2.5 flex items-start justify-between gap-2">' +
            '<div class="min-w-0">' +
              '<div class="text-[11px] font-bold tracking-wide text-sky-800">Total Siswa Kelas</div>' +
              '<div class="mt-1 flex items-baseline gap-1.5 font-mono tabular-nums">' +
                '<span class="text-lg sm:text-xl font-extrabold text-slate-900">' + list.length + '</span>' +
                '<span class="text-xs font-semibold text-sky-800/80">' + assessedPct + '% dinilai</span>' +
              '</div>' +
              '<div class="text-[11px] text-sky-800/80 mt-0.5 truncate">' + assessed.length + ' siswa sudah memiliki nilai</div>' +
            '</div>' +
            '<span class="w-9 h-9 rounded-xl bg-gradient-to-br from-sky-500 to-cyan-600 text-white flex items-center justify-center shrink-0 shadow-xs"><i data-lucide="users" class="w-4 h-4"></i></span>' +
          '</div>' +
        '</div>' +
        '<div class="bg-gradient-to-br from-emerald-50 via-teal-50/80 to-cyan-100/60 rounded-xl border border-emerald-200/90 shadow-xs overflow-hidden rsem-fade-up rsem-stagger-2">' +
          '<div class="h-1 bg-gradient-to-r from-emerald-500 to-teal-500"></div>' +
          '<div class="p-2.5 flex items-start justify-between gap-2">' +
            '<div class="min-w-0">' +
              '<div class="text-[11px] font-bold tracking-wide text-emerald-800">Rata-Rata Kelas</div>' +
              '<div class="mt-1 text-lg sm:text-xl font-extrabold text-emerald-950 font-mono tabular-nums">' + fmtScore(classAvg) + '</div>' +
              '<div class="text-[11px] text-emerald-800/85 mt-0.5">Predikat Kelas: <strong>' + esc(calcPred(classAvg)) + '</strong></div>' +
            '</div>' +
            '<span class="w-9 h-9 rounded-xl bg-gradient-to-br from-emerald-500 to-teal-600 text-white flex items-center justify-center shrink-0 shadow-xs"><i data-lucide="trending-up" class="w-4 h-4"></i></span>' +
          '</div>' +
        '</div>' +
        '<div class="bg-gradient-to-br from-amber-50 via-yellow-50/80 to-orange-100/70 rounded-xl border border-amber-300/90 shadow-xs overflow-hidden rsem-fade-up rsem-stagger-3">' +
          '<div class="h-1 bg-gradient-to-r from-amber-500 to-orange-500"></div>' +
          '<div class="p-2.5 flex items-start justify-between gap-2">' +
            '<div class="min-w-0">' +
              '<div class="text-[11px] font-bold tracking-wide text-amber-900">Juara Kelas (1)</div>' +
              '<div class="mt-1 text-lg sm:text-xl font-extrabold text-amber-950 font-mono tabular-nums">' + fmtScore(topClassStu ? topClassStu.average : null) + '</div>' +
              '<div class="text-[11px] text-amber-900/85 mt-0.5 truncate">' + esc(topClassStu ? topClassStu.stu.name : 'Belum ada nilai') + '</div>' +
            '</div>' +
            '<span class="w-9 h-9 rounded-xl bg-gradient-to-br from-amber-500 to-orange-500 text-white flex items-center justify-center shrink-0 shadow-xs"><i data-lucide="crown" class="w-4 h-4"></i></span>' +
          '</div>' +
        '</div>' +
        '<div class="bg-gradient-to-br from-violet-50 via-purple-50/80 to-fuchsia-100/60 rounded-xl border border-violet-200/90 shadow-xs overflow-hidden rsem-fade-up rsem-stagger-4">' +
          '<div class="h-1 bg-gradient-to-r from-violet-500 to-fuchsia-500"></div>' +
          '<div class="p-2.5 flex items-start justify-between gap-2">' +
            '<div class="min-w-0">' +
              '<div class="text-[11px] font-bold tracking-wide text-violet-800">Predikat A</div>' +
              '<div class="mt-1 flex items-baseline gap-1.5 font-mono tabular-nums">' +
                '<span class="text-lg sm:text-xl font-extrabold text-violet-950">' + predCounts.A + '</span>' +
                '<span class="text-xs font-semibold text-violet-700/85">siswa (' + predAPct + '%)</span>' +
              '</div>' +
              '<div class="text-[11px] font-mono tabular-nums text-violet-800/80 mt-0.5">B ' + predCounts.B + ' · C ' + predCounts.C + ' · D ' + predCounts.D + '</div>' +
            '</div>' +
            '<span class="w-9 h-9 rounded-xl bg-gradient-to-br from-violet-500 to-fuchsia-600 text-white flex items-center justify-center shrink-0 shadow-xs"><i data-lucide="award" class="w-4 h-4"></i></span>' +
          '</div>' +
        '</div>' +
      '</div>';

      const top3Html = (top3.length > 0 && selStu === 'ALL')
        ? '<div class="grid grid-cols-1 md:grid-cols-3 gap-2 rsem-fade-up rsem-stagger-2">' + top3.map(function (item) {
            const isFirst = item.rank === 1;
            const isSecond = item.rank === 2;
            const cardTone = isFirst
              ? 'bg-gradient-to-br from-amber-400 via-yellow-400 to-orange-500 text-amber-950 border-amber-300 shadow-lg ring-2 ring-amber-200/70'
              : (isSecond
                ? 'bg-gradient-to-br from-slate-600 via-indigo-600 to-sky-600 text-white border-indigo-400 shadow-md'
                : 'bg-gradient-to-br from-orange-500 via-rose-500 to-pink-600 text-white border-rose-400 shadow-md');
            const subText = isFirst ? 'text-amber-950/80' : 'text-white/85';
            const iconBox = isFirst ? 'bg-white/40 text-amber-950' : 'bg-white/20 text-white';
            const dividerCls = isFirst ? 'border-amber-900/15' : 'border-white/20';
            const iconName = isFirst ? 'crown' : (isSecond ? 'medal' : 'award');
            return '<div class="relative overflow-hidden rounded-xl border p-3 flex flex-col justify-between gap-3 transition-transform duration-150 hover:-translate-y-0.5 ' + cardTone + '">' +
              '<div aria-hidden="true" class="pointer-events-none absolute -top-10 -right-10 w-32 h-32 rounded-full bg-white/20 blur-2xl"></div>' +
              '<div class="relative flex items-start justify-between gap-3">' +
                '<div class="text-xs font-extrabold font-mono tabular-nums tracking-wide">Juara ' + item.rank + ' · Predikat ' + esc(item.predicate) + '</div>' +
                '<span class="p-2 rounded-xl shrink-0 ' + iconBox + '"><i data-lucide="' + iconName + '" class="w-5 h-5"></i></span>' +
              '</div>' +
              '<div class="relative min-w-0">' +
                '<div class="text-lg font-extrabold truncate leading-tight">' + esc(item.stu.name) + '</div>' +
                '<div class="text-[11px] font-mono mt-0.5 ' + subText + '">NIS ' + esc(item.stu.nis) + ' · NISN ' + esc(item.stu.nisn || '—') + '</div>' +
              '</div>' +
              '<div class="relative flex items-end justify-between gap-2 pt-2.5 border-t ' + dividerCls + '">' +
                '<div><div class="text-[10px] font-bold tracking-wide ' + subText + '">Jumlah Nilai</div><div class="text-sm font-bold font-mono tabular-nums">' + fmtScore(item.total) + '</div></div>' +
                '<div class="text-right"><div class="text-[10px] font-bold tracking-wide ' + subText + '">Rata-Rata</div><div class="text-3xl font-black font-mono tabular-nums leading-none">' + fmtScore(item.average) + '</div></div>' +
              '</div></div>';
          }).join('') + '</div>'
        : '';

      const rankRows = visibleRanked.map(function (item, idx) {
        const rBadge = item.rank === 1
          ? 'bg-gradient-to-br from-amber-400 to-orange-500 text-white border-amber-500 shadow-xs'
          : (item.rank === 2
            ? 'bg-gradient-to-br from-slate-500 to-indigo-600 text-white border-indigo-600 shadow-xs'
            : (item.rank === 3
              ? 'bg-gradient-to-br from-orange-500 to-rose-500 text-white border-rose-500 shadow-xs'
              : (item.rank !== null && item.rank <= 10
                ? 'bg-indigo-100 text-indigo-800 border-indigo-200'
                : (item.rank !== null ? 'bg-slate-100 text-slate-700 border-slate-200' : 'bg-slate-50 text-slate-400 border-slate-200'))));
        const rowCls = item.rank === 1
          ? 'bg-gradient-to-r from-amber-50/85 via-yellow-50/40 to-white hover:from-amber-100/70'
          : (item.rank === 2
            ? 'bg-gradient-to-r from-indigo-50/70 via-slate-50/45 to-white hover:from-indigo-100/55'
            : (item.rank === 3
              ? 'bg-gradient-to-r from-orange-50/75 via-rose-50/35 to-white hover:from-orange-100/55'
              : (idx % 2 === 1 ? 'bg-slate-50/45' : 'bg-white') + ' hover:bg-amber-50/35'));
        const avgV = item.average !== null ? item.average : 0;
        const barClr = avgV >= 90
          ? 'from-emerald-500 to-teal-500'
          : (avgV >= 80
            ? 'from-sky-500 to-indigo-500'
            : (avgV >= AVG_KKM ? 'from-amber-400 to-orange-500' : 'from-rose-500 to-pink-500'));
        return '<tr class="transition-colors ' + rowCls + '">' +
          '<td class="px-4 py-2.5 text-center border-r border-slate-200/70"><span class="inline-flex items-center justify-center gap-1 min-w-[42px] px-2.5 py-1 text-xs font-extrabold rounded-lg border font-mono tabular-nums ' + rBadge + '">' + (item.rank === 1 ? '<i data-lucide="crown" class="w-3 h-3"></i>' : '') + (item.rank !== null ? item.rank : '—') + '</span></td>' +
          '<td class="px-4 py-2.5 font-mono tabular-nums text-slate-600 border-r border-slate-200/70 whitespace-nowrap">' + esc(item.stu.nis) + '</td>' +
          '<td class="px-4 py-2.5 font-mono tabular-nums text-slate-600 border-r border-slate-200/70 whitespace-nowrap">' + esc(item.stu.nisn || '—') + '</td>' +
          '<td class="px-4 py-2.5 font-bold text-slate-900 border-r border-slate-300/70 whitespace-nowrap">' + esc(item.stu.name) + '</td>' +
          '<td class="px-4 py-2.5 text-center font-mono tabular-nums font-bold text-indigo-900 border-r border-slate-200/70 bg-indigo-50/35">' + (item.filled > 0 ? fmtScore(item.total) : '—') + '</td>' +
          '<td class="px-4 py-2.5 text-center border-r border-slate-200/70 bg-emerald-50/35"><div class="flex flex-col items-center gap-1"><span class="font-mono tabular-nums font-extrabold text-emerald-950">' + fmtScore(item.average) + '</span>' + (item.average !== null ? '<div class="w-20 h-1.5 rounded-full bg-slate-200/90 overflow-hidden"><div class="h-full rounded-full bg-gradient-to-r ' + barClr + ' rsem-bar-grow" style="width:' + Math.max(6, Math.min(100, Math.round(avgV))) + '%"></div></div>' : '') + '</div></td>' +
          '<td class="px-4 py-2.5 text-center"><span class="inline-block min-w-[30px] px-2.5 py-0.5 text-[11px] font-extrabold rounded-md border ' + predClass(item.predicate) + '">' + esc(item.predicate) + '</span></td>' +
          '</tr>';
      }).join('');

      wrap.innerHTML = kpiHtml +
        top3Html +
        '<div class="bg-white border border-amber-200/80 rounded-xl shadow-sm overflow-hidden rsem-fade-up rsem-stagger-3">' +
        '<div class="print:hidden h-1.5 bg-gradient-to-r from-amber-500 via-orange-500 to-rose-500"></div>' +
        '<div class="px-3 py-2 bg-gradient-to-r from-amber-50/80 via-white to-rose-50/60 border-b border-amber-100 flex flex-wrap items-center justify-between gap-3">' +
        '<div>' +
        '<h3 class="text-sm font-extrabold text-slate-900 flex items-center gap-2">' +
          '<span class="p-1.5 rounded-lg bg-gradient-to-br from-amber-500 to-orange-500 text-white shadow-xs shrink-0"><i data-lucide="trophy" class="w-3.5 h-3.5"></i></span>' +
          '<span>Daftar Peringkat Kelas ' + esc(CLASS_NAME) + ' — ' + esc(ACADEMIC_YEAR) + ' (' + esc(SEMESTER) + ')</span>' +
        '</h3>' +
        '<p class="text-xs text-slate-500 mt-1">Diurutkan berdasarkan Rata-Rata Nilai tertinggi (jika sama, dilanjutkan Jumlah Nilai tertinggi).</p>' +
        '</div>' +
        '<div class="text-[11px] font-mono tabular-nums text-slate-700 flex flex-wrap items-center gap-2">' +
          '<span>Rata-rata kelas <strong>' + fmtScore(classAvg) + '</strong></span>' +
          '<span aria-hidden="true">·</span>' +
          '<span class="text-emerald-700 font-bold">A ' + predCounts.A + '</span>' +
          '<span class="text-sky-700 font-bold">B ' + predCounts.B + '</span>' +
          '<span class="text-amber-700 font-bold">C ' + predCounts.C + '</span>' +
          '<span class="text-rose-700 font-bold">D ' + predCounts.D + '</span>' +
        '</div>' +
        '</div>' +
        '<div class="overflow-x-auto"><table class="w-full text-xs border-collapse rsem-table">' +
        '<thead><tr class="border-b border-slate-200 text-slate-800">' +
        '<th class="px-4 py-3 text-center font-bold border-r border-amber-600 bg-gradient-to-b from-amber-500 to-orange-600 text-white w-24 whitespace-nowrap">Peringkat</th>' +
        '<th class="px-4 py-3 text-left font-bold bg-slate-100 border-r border-slate-200 min-w-[100px] whitespace-nowrap">NIS</th>' +
        '<th class="px-4 py-3 text-left font-bold bg-slate-100 border-r border-slate-200 min-w-[115px] whitespace-nowrap">NISN</th>' +
        '<th class="px-4 py-3 text-left font-bold bg-slate-100 border-r border-slate-300 min-w-[200px] whitespace-nowrap">Nama Siswa</th>' +
        '<th class="px-4 py-3 text-center font-bold border-r border-indigo-700 bg-gradient-to-b from-indigo-600 to-blue-700 text-white whitespace-nowrap">Jumlah Nilai</th>' +
        '<th class="px-4 py-3 text-center font-bold border-r border-emerald-700 bg-gradient-to-b from-emerald-600 to-teal-700 text-white min-w-[132px] whitespace-nowrap">Rata-Rata Nilai</th>' +
        '<th class="px-4 py-3 text-center font-bold bg-violet-50 text-violet-900 whitespace-nowrap">Predikat</th>' +
        '</tr></thead>' +
        '<tbody class="divide-y divide-slate-100">' + rankRows + '</tbody>' +
        '</table></div></div>';
    }

    if (window.lucide && typeof window.lucide.createIcons === 'function') {
      window.lucide.createIcons();
    }
  };

  window.rsemExportPeringkatGlobalExcel = function () {
    const rows = window.__rsemGlobalExportRows || [];
    if (!rows.length || typeof window.XLSX === 'undefined') return;
    const header = ['Rank Global', 'Rank Kelas', 'Kelas', 'NIS', 'NISN', 'Nama Siswa', 'Jumlah Nilai', 'Rata-Rata Nilai', 'Predikat'];
    const data = [header];
    rows.forEach(function (item) {
      data.push([
        item.rank !== null ? item.rank : '—',
        item.classRank !== null ? item.classRank : '—',
        item.className,
        item.stu.nis,
        item.stu.nisn || '—',
        item.stu.name,
        item.filled > 0 ? item.total : '—',
        item.average !== null ? item.average : '—',
        item.predicate,
      ]);
    });
    const ws = window.XLSX.utils.aoa_to_sheet(data);
    ws['!cols'] = [{ wch: 12 }, { wch: 11 }, { wch: 16 }, { wch: 14 }, { wch: 16 }, { wch: 28 }, { wch: 14 }, { wch: 15 }, { wch: 10 }];
    const wb = window.XLSX.utils.book_new();
    window.XLSX.utils.book_append_sheet(wb, ws, 'Peringkat Global');
    const safeGrade = (SELECTED_GRADE || 'Global').replace(/[^A-Za-z0-9_-]/g, '_');
    window.XLSX.writeFile(wb, 'Peringkat_Global_Raport_' + safeGrade + '.xlsx');
  };

  window.rsemExportPeringkatGlobalPdf = function () {
    const rows = window.__rsemGlobalExportRows || [];
    if (!rows.length || !window.jspdf || !window.jspdf.jsPDF) return;
    const { jsPDF } = window.jspdf;
    const doc = new jsPDF({ orientation: 'landscape', unit: 'mm', format: 'a4' });
    doc.setFontSize(12);
    doc.setFont('helvetica', 'bold');
    doc.text('PERINGKAT GLOBAL RAPORT SEMESTER — ' + (SCHOOL_NAME || 'Sekolah'), 14, 15);
    doc.setFontSize(9);
    doc.setFont('helvetica', 'normal');
    doc.text('Cakupan: ' + (SELECTED_GRADE ? 'Tingkat ' + SELECTED_GRADE : 'Lintas Kelas') + '  |  ' + ACADEMIC_YEAR + ' (' + SEMESTER + ')', 14, 21);
    doc.autoTable({
      startY: 27,
      head: [['Rank Global', 'Rank Kelas', 'Kelas', 'NIS', 'NISN', 'Nama Siswa', 'Jumlah Nilai', 'Rata-Rata', 'Predikat']],
      body: rows.map(function (item) {
        return [
          item.rank !== null ? String(item.rank) : '—',
          item.classRank !== null ? String(item.classRank) : '—',
          item.className,
          item.stu.nis,
          item.stu.nisn || '—',
          item.stu.name,
          item.filled > 0 ? fmtScore(item.total) : '—',
          fmtScore(item.average),
          item.predicate,
        ];
      }),
      theme: 'grid',
      styles: { fontSize: 8, cellPadding: 2, halign: 'center' },
      headStyles: { fillColor: [79, 70, 229], textColor: 255, fontStyle: 'bold' },
      columnStyles: { 2: { halign: 'left' }, 3: { halign: 'left' }, 4: { halign: 'left' }, 5: { halign: 'left' } },
    });
    const safeGrade = (SELECTED_GRADE || 'Global').replace(/[^A-Za-z0-9_-]/g, '_');
    doc.save('Peringkat_Global_Raport_' + safeGrade + '.pdf');
  };

  window.rsemRenderCurrentSection();
})();
</script>
