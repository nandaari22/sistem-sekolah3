<?php
declare(strict_types=1);

$classes = $state['classes'] ?? [];
$students = $state['students'] ?? [];
$rules = $state['violationRules'] ?? [];
$records = $state['disciplineRecords'] ?? [];
$gradeLevels = getGradeLevelOptions($classes);
$autoBackupNorm = SchoolRepository::normalizeAutoBackupSettings($state['autoBackupSettings'] ?? null);
$evidenceDriveFolderId = trim((string)($autoBackupNorm['evidenceDriveFolderId'] ?? '')) ?: SchoolRepository::DEFAULT_EVIDENCE_FOLDER_ID;
$hasEvidenceDriveConfig = trim((string)($autoBackupNorm['evidenceDriveUrl'] ?? $autoBackupNorm['driveUrl'] ?? '')) !== '';

$discClassMap = [];
foreach ($classes as $c) {
    $discClassMap[(string)($c['id'] ?? '')] = $c;
}
$preferredClassId = trim((string)($user['classId'] ?? ''));
$hasPreferredClass = $preferredClassId !== '' && isset($discClassMap[$preferredClassId]);
$preferredGradeLevel = $hasPreferredClass
    ? (trim((string)($discClassMap[$preferredClassId]['gradeLevel'] ?? '')) ?: 'Lainnya')
    : ($gradeLevels[0] ?? '');
$preferredStudentId = trim((string)($user['studentId'] ?? ''));
$hasPreferredStudent = false;
if ($preferredStudentId !== '') {
    foreach ($students as $s) {
        if ((string)($s['id'] ?? '') === $preferredStudentId) {
            $hasPreferredStudent = true;
            break;
        }
    }
}
$isLockClass = !empty($isLoginSelectionLocked) && $hasPreferredClass;
$isLockStudent = !empty($isLoginSelectionLocked) && $hasPreferredStudent;

$discSection = ($discSection === 'pelanggaran' || $discSection === '') ? 'catat' : $discSection;

$sectionMeta = [
    'kategori' => [
        'title' => 'Kedisiplinan — Kategori Pelanggaran',
        'description' => 'Pengelolaan kategori pelanggaran (Ringan, Sedang, Berat), jenis pelanggaran tata tertib, bobot poin, dan pedoman sanksinya.',
    ],
    'catat' => [
        'title' => 'Kedisiplinan — Catat Pelanggaran Siswa',
        'description' => 'Pencatatan pelanggaran tata tertib siswa berdasarkan kelas tingkat dan kelas, beserta akumulasi poin kedisiplinan otomatis.',
    ],
    'harian' => [
        'title' => 'Kedisiplinan — Rekap Pelanggaran Harian',
        'description' => 'Daftar dan rekapitulasi pelanggaran siswa per hari yang dapat disaring menurut tingkat, kelas, tanggal, dan kategori.',
    ],
    'bulanan' => [
        'title' => 'Kedisiplinan — Rekap Pelanggaran Bulanan',
        'description' => 'Ringkasan akumulasi kasus dan poin pelanggaran siswa dalam satu bulan berdasarkan tingkat, kelas, dan kategori.',
    ],
    'tahunan' => [
        'title' => 'Kedisiplinan — Rekap Pelanggaran Tahunan',
        'description' => 'Rekapitulasi tahunan dan per semester atas catatan pelanggaran siswa beserta status pembinaannya.',
    ],
    'tindak-lanjut' => [
        'title' => 'Kedisiplinan — Tindak Lanjut',
        'description' => 'Pemantauan proses pembinaan, konseling BK, surat peringatan, dan penyelesaian tindak lanjut pelanggaran siswa.',
    ],
    'point' => [
        'title' => 'Kedisiplinan — Data Point',
        'description' => 'Rekap akumulasi poin pelanggaran per siswa beserta kategori ambang batas pembinaan kedisiplinan.',
    ],
];
$curMeta = $sectionMeta[$discSection] ?? $sectionMeta['catat'];
$todayIso = todayIso();
$defaultRule = $rules[0] ?? null;
$showTopFilterBar = $discSection !== 'kategori' && $discSection !== 'catat';

$initStudentMap = [];
foreach ($students as $s) {
    $initStudentMap[(string)($s['id'] ?? '')] = $s;
}
$initGrouped = [];
foreach ($records as $rec) {
    $sid = (string)($rec['studentId'] ?? '');
    $cid = (string)($rec['classId'] ?? '');
    $stuObj = $initStudentMap[$sid] ?? null;
    $clsObj = $discClassMap[$cid] ?? null;
    $nameNorm = mb_strtolower(trim((string)($stuObj['name'] ?? $sid)));
    $clsNorm = mb_strtolower(trim((string)($clsObj['name'] ?? $cid)));
    $gKey = $nameNorm . '__' . $clsNorm . '__' . (string)($rec['date'] ?? '');
    $initGrouped[$gKey][] = $rec;
}
$initTotalViolations = 0;
$initPendingFollowUp = 0;
$initHandledFollowUp = 0;
$initTotalPoints = 0;
foreach ($initGrouped as $gItems) {
    $allSelesai = true;
    $allBelum = true;
    $activePts = 0;
    foreach ($gItems as $it) {
        $st = (string)($it['followUpStatus'] ?? 'Belum Ditindak');
        if ($st !== 'Selesai') {
            $allSelesai = false;
            $activePts += max(0, (int)($it['points'] ?? 0));
        }
        if ($st !== 'Belum Ditindak') {
            $allBelum = false;
        }
    }
    if (!$allSelesai) {
        $initTotalViolations++;
    }
    if ($allBelum && !$allSelesai) {
        $initPendingFollowUp++;
    } else {
        $initHandledFollowUp++;
    }
    $initTotalPoints += $allSelesai ? 0 : $activePts;
}
$initActiveStudents = count(array_filter($students, static fn (array $s): bool => ($s['status'] ?? '') === 'Aktif'));
$initTodayViolations = count(array_filter($initGrouped, static function (array $gItems) use ($todayIso): bool {
    return (string)($gItems[0]['date'] ?? '') === $todayIso;
}));
$ruleCatCounts = ['ALL' => count($rules), 'Ringan' => 0, 'Sedang' => 0, 'Berat' => 0];
foreach ($rules as $r) {
    $c = (string)($r['category'] ?? 'Ringan');
    if (isset($ruleCatCounts[$c])) {
        $ruleCatCounts[$c]++;
    } else {
        $ruleCatCounts['Ringan']++;
    }
}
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
<div class="<?= ($discSection === 'catat' || $discSection === 'point' || $discSection === 'kategori' || $discSection === 'tindak-lanjut' || $discSection === 'harian' || $discSection === 'bulanan' || $discSection === 'tahunan') ? 'space-y-3.5' : 'space-y-6' ?>">
  <!-- Top Header -->
  <?php if ($discSection === 'catat'): ?>
    <div class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-rose-600 via-red-600 to-amber-500 cbt-animated-gradient text-white px-4 py-3.5 md:px-5 md:py-4 shadow-md cbt-fade-up">
      <div aria-hidden="true" class="pointer-events-none absolute -top-12 -right-10 w-52 h-52 rounded-full bg-white/15 blur-2xl cbt-float-orb"></div>
      <div aria-hidden="true" class="pointer-events-none absolute -bottom-14 left-1/3 w-48 h-48 rounded-full bg-amber-300/20 blur-2xl cbt-float-orb-reverse"></div>
      <div aria-hidden="true" class="pointer-events-none absolute inset-y-0 left-0 w-1/3 bg-gradient-to-r from-transparent via-white/10 to-transparent -skew-x-12 cbt-shimmer-sweep"></div>
      <div class="relative flex flex-wrap items-center justify-between gap-3">
        <div class="space-y-1 max-w-2xl">
          <div class="flex flex-wrap items-center gap-2 text-[11px] font-medium text-rose-100">
            <i data-lucide="shield-alert" class="w-3.5 h-3.5 shrink-0"></i>
            <span>Pencatatan Tata Tertib</span>
            <span aria-hidden="true">&middot;</span>
            <span class="font-mono tabular-nums"><?= count($rules) ?> aturan</span>
            <span aria-hidden="true">&middot;</span>
            <span class="font-mono tabular-nums"><?= $initActiveStudents ?> siswa aktif</span>
            <span aria-hidden="true">&middot;</span>
            <span class="font-mono tabular-nums"><span id="hero-today-count"><?= $initTodayViolations ?></span> catatan hari ini</span>
          </div>
          <h2 class="text-lg md:text-xl font-bold tracking-tight text-white"><?= e($curMeta['title']) ?></h2>
          <p class="text-xs text-rose-50/95 leading-snug"><?= e($curMeta['description']) ?></p>
        </div>

        <div class="flex flex-wrap items-center gap-2 shrink-0">
          <a href="index.php?menu=kedisiplinan-kategori" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-white bg-white/15 hover:bg-white/25 border border-white/25 rounded-xl backdrop-blur-xs transition-colors whitespace-nowrap shrink-0">
            <i data-lucide="clipboard-list" class="w-3.5 h-3.5"></i>
            Kelola Kategori
          </a>
          <a href="index.php?menu=kedisiplinan-harian" class="inline-flex items-center gap-1.5 px-3.5 py-1.5 text-xs font-semibold text-rose-700 bg-white hover:bg-rose-50 rounded-xl shadow-sm transition-colors whitespace-nowrap shrink-0">
            <i data-lucide="clock" class="w-3.5 h-3.5"></i>
            Rekap Harian
            <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
          </a>
        </div>
      </div>
    </div>
  <?php elseif ($discSection === 'point'): ?>
    <div class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-indigo-600 via-violet-600 to-fuchsia-600 cbt-animated-gradient text-white shadow-md cbt-fade-up">
      <div aria-hidden="true" class="pointer-events-none absolute -top-14 -right-10 w-56 h-56 rounded-full bg-white/15 blur-2xl cbt-float-orb"></div>
      <div aria-hidden="true" class="pointer-events-none absolute -bottom-16 left-1/4 w-48 h-48 rounded-full bg-cyan-300/20 blur-2xl cbt-float-orb-reverse"></div>
      <div aria-hidden="true" class="pointer-events-none absolute inset-y-0 left-0 w-1/3 bg-gradient-to-r from-transparent via-white/10 to-transparent -skew-x-12 cbt-shimmer-sweep"></div>
      <div class="relative px-4 py-3.5 md:px-5 md:py-4 flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-start gap-3 min-w-0 max-w-2xl">
          <div class="w-10 h-10 rounded-xl bg-white/20 border border-white/30 backdrop-blur-xs flex items-center justify-center shrink-0 mt-0.5 shadow-xs">
            <i data-lucide="award" class="w-5 h-5 text-white"></i>
          </div>
          <div class="min-w-0 space-y-0.5">
            <div class="flex flex-wrap items-center gap-2 text-[11px] font-medium text-indigo-100">
              <span>Rekap Kedisiplinan</span>
              <span aria-hidden="true">&middot;</span>
              <span class="font-mono tabular-nums"><span id="point-hero-total"><?= $initActiveStudents ?></span> siswa aktif</span>
              <span aria-hidden="true">&middot;</span>
              <span class="font-mono tabular-nums"><span id="point-hero-clean">0</span> bersih</span>
              <span aria-hidden="true">&middot;</span>
              <span class="font-mono tabular-nums"><span id="point-hero-flagged">0</span> berpoin</span>
            </div>
            <h2 class="text-lg md:text-xl font-bold tracking-tight text-white"><?= e($curMeta['title']) ?></h2>
            <p class="text-xs text-indigo-50/95 leading-snug"><?= e($curMeta['description']) ?></p>
          </div>
        </div>

        <div class="flex flex-wrap items-center gap-2 shrink-0">
          <?php if ($role === 'guru'): ?>
            <a href="index.php?menu=kedisiplinan-catat" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-white bg-white/15 hover:bg-white/25 border border-white/25 rounded-xl backdrop-blur-xs transition-colors whitespace-nowrap shrink-0">
              <i data-lucide="plus" class="w-3.5 h-3.5"></i>
              Catat Pelanggaran
            </a>
          <?php endif; ?>
          <button type="button" onclick="exportPointsCsv()" class="inline-flex items-center gap-1.5 px-3.5 py-1.5 text-xs font-bold text-indigo-700 bg-white hover:bg-indigo-50 rounded-xl shadow-sm transition-colors whitespace-nowrap shrink-0 cursor-pointer">
            <i data-lucide="download" class="w-3.5 h-3.5"></i>
            Unduh CSV Point
          </button>
        </div>
      </div>

      <!-- Filter Terintegrasi Ringkas -->
      <div class="relative border-t border-white/15 bg-slate-950/15 backdrop-blur-xs px-4 py-2.5 md:px-5 flex flex-wrap items-end gap-2.5">
        <div class="flex flex-col gap-1">
          <div class="flex items-center justify-between gap-2">
            <label for="disc-grade-filter" class="text-[11px] font-semibold text-indigo-100">1. Pilih Kelas Tingkat</label>
            <?php if ($isLockClass): ?>
              <span class="inline-flex items-center gap-0.5 px-1.5 py-0.5 text-[10px] font-semibold text-amber-200 bg-amber-500/25 border border-amber-300/40 rounded">
                <i data-lucide="lock" class="w-2.5 h-2.5"></i> Terkunci
              </span>
            <?php endif; ?>
          </div>
          <select id="disc-grade-filter" onchange="handleTopGradeFilterChange()" <?= $isLockClass ? 'disabled' : '' ?> class="px-2.5 py-1.5 text-xs font-semibold border border-white/60 rounded-lg bg-white text-slate-800 disabled:bg-white/75 disabled:text-slate-600 disabled:cursor-not-allowed focus:outline-none focus:ring-2 focus:ring-amber-300 min-w-[150px] shadow-xs">
            <?php foreach ($gradeLevels as $gl): ?>
              <option value="<?= e($gl) ?>" <?= $preferredGradeLevel === $gl ? 'selected' : '' ?>><?= e($gl) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="flex flex-col gap-1">
          <div class="flex items-center justify-between gap-2">
            <label for="disc-class-filter" class="text-[11px] font-semibold text-indigo-100">2. Pilih Kelas</label>
            <?php if ($isLockClass): ?>
              <span class="inline-flex items-center gap-0.5 px-1.5 py-0.5 text-[10px] font-semibold text-amber-200 bg-amber-500/25 border border-amber-300/40 rounded">
                <i data-lucide="lock" class="w-2.5 h-2.5"></i> Terkunci
              </span>
            <?php endif; ?>
          </div>
          <select id="disc-class-filter" onchange="handleTopClassFilterChange()" <?= $isLockClass ? 'disabled' : '' ?> class="px-2.5 py-1.5 text-xs font-semibold border border-white/60 rounded-lg bg-white text-slate-800 disabled:bg-white/75 disabled:text-slate-600 disabled:cursor-not-allowed focus:outline-none focus:ring-2 focus:ring-amber-300 min-w-[170px] shadow-xs">
            <?php if ($isLockClass && $hasPreferredClass): ?>
              <option value="<?= e($preferredClassId) ?>" selected><?= e($discClassMap[$preferredClassId]['name'] ?? 'Kelas') ?></option>
            <?php else: ?>
              <option value="ALL">Semua Kelas</option>
              <?php foreach ($classes as $c): ?>
                <option value="<?= e($c['id']) ?>" <?= ($hasPreferredClass && $preferredClassId === (string)$c['id']) ? 'selected' : '' ?>><?= e($c['name']) ?></option>
              <?php endforeach; ?>
            <?php endif; ?>
          </select>
        </div>

        <div class="flex flex-col gap-1">
          <div class="flex items-center justify-between gap-2">
            <label for="disc-student-filter" class="text-[11px] font-semibold text-indigo-100">3. Pilih Nama Siswa</label>
            <?php if ($isLockStudent): ?>
              <span class="inline-flex items-center gap-0.5 px-1.5 py-0.5 text-[10px] font-semibold text-amber-200 bg-amber-500/25 border border-amber-300/40 rounded">
                <i data-lucide="lock" class="w-2.5 h-2.5"></i> Terkunci
              </span>
            <?php endif; ?>
          </div>
          <select id="disc-student-filter" onchange="handleTopStudentFilterChange()" <?= $isLockStudent ? 'disabled' : '' ?> class="px-2.5 py-1.5 text-xs font-semibold border border-white/60 rounded-lg bg-white text-slate-800 disabled:bg-white/75 disabled:text-slate-600 disabled:cursor-not-allowed focus:outline-none focus:ring-2 focus:ring-amber-300 min-w-[205px] max-w-[260px] shadow-xs">
            <?php if (!$isLockStudent): ?>
              <option value="ALL">Semua Siswa</option>
            <?php endif; ?>
          </select>
        </div>
      </div>
    </div>
  <?php elseif ($discSection === 'kategori'): ?>
    <div class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-fuchsia-600 via-pink-600 to-orange-500 cbt-animated-gradient text-white px-4 py-3.5 md:px-5 md:py-4 shadow-md cbt-fade-up">
      <div aria-hidden="true" class="pointer-events-none absolute -top-14 -right-10 w-56 h-56 rounded-full bg-white/15 blur-2xl cbt-float-orb"></div>
      <div aria-hidden="true" class="pointer-events-none absolute -bottom-16 left-1/4 w-48 h-48 rounded-full bg-amber-300/20 blur-2xl cbt-float-orb-reverse"></div>
      <div aria-hidden="true" class="pointer-events-none absolute inset-y-0 left-0 w-1/3 bg-gradient-to-r from-transparent via-white/10 to-transparent -skew-x-12 cbt-shimmer-sweep"></div>
      <div class="relative flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-start gap-3 min-w-0 max-w-2xl">
          <div class="w-10 h-10 rounded-xl bg-white/20 border border-white/30 backdrop-blur-xs flex items-center justify-center shrink-0 mt-0.5 shadow-xs">
            <i data-lucide="clipboard-list" class="w-5 h-5 text-white"></i>
          </div>
          <div class="min-w-0 space-y-0.5">
            <div class="flex flex-wrap items-center gap-2 text-[11px] font-medium text-fuchsia-100">
              <span>Master Tata Tertib</span>
              <span aria-hidden="true">&middot;</span>
              <span class="font-mono tabular-nums"><?= (int)($ruleCatCounts['ALL'] ?? 0) ?> aturan</span>
              <span aria-hidden="true">&middot;</span>
              <span class="font-mono tabular-nums"><?= (int)($ruleCatCounts['Ringan'] ?? 0) ?> ringan</span>
              <span aria-hidden="true">&middot;</span>
              <span class="font-mono tabular-nums"><?= (int)($ruleCatCounts['Sedang'] ?? 0) ?> sedang</span>
              <span aria-hidden="true">&middot;</span>
              <span class="font-mono tabular-nums"><?= (int)($ruleCatCounts['Berat'] ?? 0) ?> berat</span>
            </div>
            <h2 class="text-lg md:text-xl font-bold tracking-tight text-white"><?= e($curMeta['title']) ?></h2>
            <p class="text-xs text-fuchsia-50/95 leading-snug"><?= e($curMeta['description']) ?></p>
          </div>
        </div>

        <div class="flex flex-wrap items-center gap-2 shrink-0">
          <?php if ($role === 'guru'): ?>
            <a href="index.php?menu=kedisiplinan-catat" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-white bg-white/15 hover:bg-white/25 border border-white/25 rounded-xl backdrop-blur-xs transition-colors whitespace-nowrap shrink-0">
              <i data-lucide="shield-alert" class="w-3.5 h-3.5"></i>
              Catat Pelanggaran
            </a>
          <?php endif; ?>
          <a href="index.php?menu=kedisiplinan-point" class="inline-flex items-center gap-1.5 px-3.5 py-1.5 text-xs font-bold text-fuchsia-700 bg-white hover:bg-fuchsia-50 rounded-xl shadow-sm transition-colors whitespace-nowrap shrink-0">
            <i data-lucide="award" class="w-3.5 h-3.5"></i>
            Data Point
          </a>
        </div>
      </div>
    </div>
  <?php elseif ($discSection === 'tindak-lanjut'): ?>
    <div class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-amber-500 via-orange-500 to-rose-600 cbt-animated-gradient text-white shadow-md cbt-fade-up">
      <div aria-hidden="true" class="pointer-events-none absolute -top-14 -right-10 w-56 h-56 rounded-full bg-white/15 blur-2xl cbt-float-orb"></div>
      <div aria-hidden="true" class="pointer-events-none absolute -bottom-16 left-1/4 w-48 h-48 rounded-full bg-yellow-300/20 blur-2xl cbt-float-orb-reverse"></div>
      <div aria-hidden="true" class="pointer-events-none absolute inset-y-0 left-0 w-1/3 bg-gradient-to-r from-transparent via-white/10 to-transparent -skew-x-12 cbt-shimmer-sweep"></div>
      <div class="relative px-4 py-3.5 md:px-5 md:py-4 flex items-start gap-3">
        <div class="w-10 h-10 rounded-xl bg-white/20 border border-white/30 backdrop-blur-xs flex items-center justify-center shrink-0 mt-0.5 shadow-xs">
          <i data-lucide="user-check" class="w-5 h-5 text-white"></i>
        </div>
        <div class="min-w-0 max-w-3xl space-y-0.5">
          <div class="flex flex-wrap items-center gap-2 text-[11px] font-medium text-amber-50">
            <span>Pemantauan &amp; Pembinaan</span>
            <span aria-hidden="true">&middot;</span>
            <span class="font-mono tabular-nums"><span id="fu-hero-all"><?= count($initGrouped) ?></span> kasus</span>
            <span aria-hidden="true">&middot;</span>
            <span class="font-mono tabular-nums"><span id="fu-hero-belum"><?= $initPendingFollowUp ?></span> belum ditindak</span>
            <span aria-hidden="true">&middot;</span>
            <span class="font-mono tabular-nums"><span id="fu-hero-pembinaan">0</span> dalam pembinaan</span>
            <span aria-hidden="true">&middot;</span>
            <span class="font-mono tabular-nums"><span id="fu-hero-selesai">0</span> selesai</span>
          </div>
          <h2 class="text-lg md:text-xl font-bold tracking-tight text-white"><?= e($curMeta['title']) ?></h2>
          <p class="text-xs text-amber-50/95 leading-snug"><?= e($curMeta['description']) ?></p>
        </div>
      </div>

      <!-- Filter & Tombol Fungsi di Bagian Bawah Hero -->
      <div class="relative border-t border-white/15 bg-slate-950/15 backdrop-blur-xs px-4 py-2.5 md:px-5 flex flex-wrap items-end justify-between gap-3">
        <div class="flex flex-wrap items-end gap-2.5">
          <div class="flex flex-col gap-1">
            <div class="flex items-center justify-between gap-2">
              <label for="disc-grade-filter" class="text-[11px] font-semibold text-amber-50">1. Pilih Kelas Tingkat</label>
              <?php if ($isLockClass): ?>
                <span class="inline-flex items-center gap-0.5 px-1.5 py-0.5 text-[10px] font-semibold text-amber-200 bg-amber-950/35 border border-amber-300/40 rounded">
                  <i data-lucide="lock" class="w-2.5 h-2.5"></i> Terkunci
                </span>
              <?php endif; ?>
            </div>
            <select id="disc-grade-filter" onchange="handleTopGradeFilterChange()" <?= $isLockClass ? 'disabled' : '' ?> class="px-2.5 py-1.5 text-xs font-semibold border border-white/60 rounded-lg bg-white text-slate-800 disabled:bg-white/75 disabled:text-slate-600 disabled:cursor-not-allowed focus:outline-none focus:ring-2 focus:ring-amber-300 min-w-[145px] shadow-xs">
              <?php foreach ($gradeLevels as $gl): ?>
                <option value="<?= e($gl) ?>" <?= $preferredGradeLevel === $gl ? 'selected' : '' ?>><?= e($gl) ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="flex flex-col gap-1">
            <div class="flex items-center justify-between gap-2">
              <label for="disc-class-filter" class="text-[11px] font-semibold text-amber-50">2. Pilih Kelas</label>
              <?php if ($isLockClass): ?>
                <span class="inline-flex items-center gap-0.5 px-1.5 py-0.5 text-[10px] font-semibold text-amber-200 bg-amber-950/35 border border-amber-300/40 rounded">
                  <i data-lucide="lock" class="w-2.5 h-2.5"></i> Terkunci
                </span>
              <?php endif; ?>
            </div>
            <select id="disc-class-filter" onchange="handleTopClassFilterChange()" <?= $isLockClass ? 'disabled' : '' ?> class="px-2.5 py-1.5 text-xs font-semibold border border-white/60 rounded-lg bg-white text-slate-800 disabled:bg-white/75 disabled:text-slate-600 disabled:cursor-not-allowed focus:outline-none focus:ring-2 focus:ring-amber-300 min-w-[165px] shadow-xs">
              <?php if ($isLockClass && $hasPreferredClass): ?>
                <option value="<?= e($preferredClassId) ?>" selected><?= e($discClassMap[$preferredClassId]['name'] ?? 'Kelas') ?></option>
              <?php else: ?>
                <option value="ALL">Semua Kelas</option>
                <?php foreach ($classes as $c): ?>
                  <option value="<?= e($c['id']) ?>" <?= ($hasPreferredClass && $preferredClassId === (string)$c['id']) ? 'selected' : '' ?>><?= e($c['name']) ?></option>
                <?php endforeach; ?>
              <?php endif; ?>
            </select>
          </div>

          <div class="flex flex-col gap-1">
            <div class="flex items-center justify-between gap-2">
              <label for="disc-student-filter" class="text-[11px] font-semibold text-amber-50">3. Pilih Nama Siswa</label>
              <?php if ($isLockStudent): ?>
                <span class="inline-flex items-center gap-0.5 px-1.5 py-0.5 text-[10px] font-semibold text-amber-200 bg-amber-950/35 border border-amber-300/40 rounded">
                  <i data-lucide="lock" class="w-2.5 h-2.5"></i> Terkunci
                </span>
              <?php endif; ?>
            </div>
            <select id="disc-student-filter" onchange="handleTopStudentFilterChange()" <?= $isLockStudent ? 'disabled' : '' ?> class="px-2.5 py-1.5 text-xs font-semibold border border-white/60 rounded-lg bg-white text-slate-800 disabled:bg-white/75 disabled:text-slate-600 disabled:cursor-not-allowed focus:outline-none focus:ring-2 focus:ring-amber-300 min-w-[195px] max-w-[250px] shadow-xs">
              <?php if (!$isLockStudent): ?>
                <option value="ALL">Semua Siswa</option>
              <?php endif; ?>
            </select>
          </div>
        </div>

        <div class="flex flex-wrap items-center gap-2 shrink-0">
          <a href="index.php?menu=kedisiplinan-harian" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-white bg-white/15 hover:bg-white/25 border border-white/25 rounded-xl backdrop-blur-xs transition-colors whitespace-nowrap shrink-0">
            <i data-lucide="clock" class="w-3.5 h-3.5"></i>
            Rekap Harian
          </a>
          <a href="index.php?menu=kedisiplinan-point" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-white bg-white/15 hover:bg-white/25 border border-white/25 rounded-xl backdrop-blur-xs transition-colors whitespace-nowrap shrink-0">
            <i data-lucide="award" class="w-3.5 h-3.5"></i>
            Data Point
          </a>
          <?php if ($role === 'guru'): ?>
            <a href="index.php?menu=kedisiplinan-catat" class="inline-flex items-center gap-1.5 px-3.5 py-1.5 text-xs font-bold text-rose-700 bg-white hover:bg-rose-50 rounded-xl shadow-sm transition-colors whitespace-nowrap shrink-0">
              <i data-lucide="plus" class="w-3.5 h-3.5"></i>
              Catat Pelanggaran
              <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
            </a>
          <?php endif; ?>
        </div>
      </div>
    </div>
  <?php elseif ($discSection === 'harian'): ?>
    <div class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-cyan-600 via-sky-600 to-indigo-700 cbt-animated-gradient text-white shadow-md cbt-fade-up">
      <div aria-hidden="true" class="pointer-events-none absolute -top-14 -right-10 w-56 h-56 rounded-full bg-white/15 blur-2xl cbt-float-orb"></div>
      <div aria-hidden="true" class="pointer-events-none absolute -bottom-16 left-1/4 w-48 h-48 rounded-full bg-cyan-300/20 blur-2xl cbt-float-orb-reverse"></div>
      <div aria-hidden="true" class="pointer-events-none absolute inset-y-0 left-0 w-1/3 bg-gradient-to-r from-transparent via-white/10 to-transparent -skew-x-12 cbt-shimmer-sweep"></div>
      <div class="relative px-4 py-3.5 md:px-5 md:py-4 flex items-start gap-3">
        <div class="w-10 h-10 rounded-xl bg-white/20 border border-white/30 backdrop-blur-xs flex items-center justify-center shrink-0 mt-0.5 shadow-xs">
          <i data-lucide="clock" class="w-5 h-5 text-white"></i>
        </div>
        <div class="min-w-0 max-w-3xl space-y-0.5">
          <div class="flex flex-wrap items-center gap-2 text-[11px] font-medium text-cyan-50">
            <span>Pemantauan Harian</span>
            <span aria-hidden="true">&middot;</span>
            <span class="font-mono tabular-nums"><span id="harian-hero-shown">0</span> catatan tampil</span>
            <span aria-hidden="true">&middot;</span>
            <span class="font-mono tabular-nums"><span id="harian-hero-today"><?= $initTodayViolations ?></span> kasus hari ini</span>
            <span aria-hidden="true">&middot;</span>
            <span class="font-mono tabular-nums">+<span id="harian-hero-points">0</span> poin aktif</span>
          </div>
          <h2 class="text-lg md:text-xl font-bold tracking-tight text-white"><?= e($curMeta['title']) ?></h2>
          <p class="text-xs text-cyan-50/95 leading-snug"><?= e($curMeta['description']) ?></p>
        </div>
      </div>

      <!-- Filter & Tombol Fungsi di Bagian Bawah Hero -->
      <div class="relative border-t border-white/15 bg-slate-950/15 backdrop-blur-xs px-4 py-2.5 md:px-5 flex flex-wrap items-end justify-between gap-3">
        <div class="flex flex-wrap items-end gap-2.5">
          <div class="flex flex-col gap-1">
            <div class="flex items-center justify-between gap-2">
              <label for="disc-grade-filter" class="text-[11px] font-semibold text-cyan-50">1. Pilih Kelas Tingkat</label>
              <?php if ($isLockClass): ?>
                <span class="inline-flex items-center gap-0.5 px-1.5 py-0.5 text-[10px] font-semibold text-amber-200 bg-amber-950/35 border border-amber-300/40 rounded">
                  <i data-lucide="lock" class="w-2.5 h-2.5"></i> Terkunci
                </span>
              <?php endif; ?>
            </div>
            <select id="disc-grade-filter" onchange="handleTopGradeFilterChange()" <?= $isLockClass ? 'disabled' : '' ?> class="px-2.5 py-1.5 text-xs font-semibold border border-white/60 rounded-lg bg-white text-slate-800 disabled:bg-white/75 disabled:text-slate-600 disabled:cursor-not-allowed focus:outline-none focus:ring-2 focus:ring-cyan-300 min-w-[145px] shadow-xs">
              <?php foreach ($gradeLevels as $gl): ?>
                <option value="<?= e($gl) ?>" <?= $preferredGradeLevel === $gl ? 'selected' : '' ?>><?= e($gl) ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="flex flex-col gap-1">
            <div class="flex items-center justify-between gap-2">
              <label for="disc-class-filter" class="text-[11px] font-semibold text-cyan-50">2. Pilih Kelas</label>
              <?php if ($isLockClass): ?>
                <span class="inline-flex items-center gap-0.5 px-1.5 py-0.5 text-[10px] font-semibold text-amber-200 bg-amber-950/35 border border-amber-300/40 rounded">
                  <i data-lucide="lock" class="w-2.5 h-2.5"></i> Terkunci
                </span>
              <?php endif; ?>
            </div>
            <select id="disc-class-filter" onchange="handleTopClassFilterChange()" <?= $isLockClass ? 'disabled' : '' ?> class="px-2.5 py-1.5 text-xs font-semibold border border-white/60 rounded-lg bg-white text-slate-800 disabled:bg-white/75 disabled:text-slate-600 disabled:cursor-not-allowed focus:outline-none focus:ring-2 focus:ring-cyan-300 min-w-[165px] shadow-xs">
              <?php if ($isLockClass && $hasPreferredClass): ?>
                <option value="<?= e($preferredClassId) ?>" selected><?= e($discClassMap[$preferredClassId]['name'] ?? 'Kelas') ?></option>
              <?php else: ?>
                <option value="ALL">Semua Kelas</option>
                <?php foreach ($classes as $c): ?>
                  <option value="<?= e($c['id']) ?>" <?= ($hasPreferredClass && $preferredClassId === (string)$c['id']) ? 'selected' : '' ?>><?= e($c['name']) ?></option>
                <?php endforeach; ?>
              <?php endif; ?>
            </select>
          </div>

          <div class="flex flex-col gap-1">
            <div class="flex items-center justify-between gap-2">
              <label for="disc-student-filter" class="text-[11px] font-semibold text-cyan-50">3. Pilih Nama Siswa</label>
              <?php if ($isLockStudent): ?>
                <span class="inline-flex items-center gap-0.5 px-1.5 py-0.5 text-[10px] font-semibold text-amber-200 bg-amber-950/35 border border-amber-300/40 rounded">
                  <i data-lucide="lock" class="w-2.5 h-2.5"></i> Terkunci
                </span>
              <?php endif; ?>
            </div>
            <select id="disc-student-filter" onchange="handleTopStudentFilterChange()" <?= $isLockStudent ? 'disabled' : '' ?> class="px-2.5 py-1.5 text-xs font-semibold border border-white/60 rounded-lg bg-white text-slate-800 disabled:bg-white/75 disabled:text-slate-600 disabled:cursor-not-allowed focus:outline-none focus:ring-2 focus:ring-cyan-300 min-w-[195px] max-w-[250px] shadow-xs">
              <?php if (!$isLockStudent): ?>
                <option value="ALL">Semua Siswa</option>
              <?php endif; ?>
            </select>
          </div>
        </div>

        <div class="flex flex-wrap items-center gap-2 shrink-0">
          <a href="index.php?menu=kedisiplinan-kategori" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-white bg-white/15 hover:bg-white/25 border border-white/25 rounded-xl backdrop-blur-xs transition-colors whitespace-nowrap shrink-0">
            <i data-lucide="layers" class="w-3.5 h-3.5"></i>
            Kelola Kategori
          </a>
          <button type="button" onclick="exportViolationsExcel('harian')" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-white bg-emerald-500/85 hover:bg-emerald-500 border border-emerald-200/40 rounded-xl shadow-xs transition-colors cursor-pointer whitespace-nowrap shrink-0">
            <i data-lucide="file-spreadsheet" class="w-3.5 h-3.5"></i>
            Unduh Excel
          </button>
          <?php if ($isAdmin): ?>
            <button type="button" onclick="toggleDeleteAllRecordsBanner(true)" <?= count($records) === 0 ? 'disabled' : '' ?> class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-white bg-rose-500/85 hover:bg-rose-500 disabled:opacity-50 border border-rose-200/40 rounded-xl shadow-xs transition-colors cursor-pointer whitespace-nowrap shrink-0">
              <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
              Hapus Semua
            </button>
          <?php endif; ?>
          <?php if ($role === 'guru'): ?>
            <a href="index.php?menu=kedisiplinan-catat" class="inline-flex items-center gap-1.5 px-3.5 py-1.5 text-xs font-bold text-sky-700 bg-white hover:bg-sky-50 rounded-xl shadow-sm transition-colors whitespace-nowrap shrink-0">
              <i data-lucide="plus" class="w-3.5 h-3.5"></i>
              Catat Pelanggaran
              <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
            </a>
          <?php endif; ?>
        </div>
      </div>
    </div>
  <?php elseif ($discSection === 'bulanan'): ?>
    <div class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-emerald-600 via-teal-600 to-cyan-700 cbt-animated-gradient text-white shadow-md cbt-fade-up">
      <div aria-hidden="true" class="pointer-events-none absolute -top-14 -right-10 w-56 h-56 rounded-full bg-white/15 blur-2xl cbt-float-orb"></div>
      <div aria-hidden="true" class="pointer-events-none absolute -bottom-16 left-1/4 w-48 h-48 rounded-full bg-emerald-300/20 blur-2xl cbt-float-orb-reverse"></div>
      <div aria-hidden="true" class="pointer-events-none absolute inset-y-0 left-0 w-1/3 bg-gradient-to-r from-transparent via-white/10 to-transparent -skew-x-12 cbt-shimmer-sweep"></div>
      <div class="relative px-4 py-3.5 md:px-5 md:py-4 flex items-start gap-3">
        <div class="w-10 h-10 rounded-xl bg-white/20 border border-white/30 backdrop-blur-xs flex items-center justify-center shrink-0 mt-0.5 shadow-xs">
          <i data-lucide="calendar" class="w-5 h-5 text-white"></i>
        </div>
        <div class="min-w-0 max-w-3xl space-y-0.5">
          <div class="flex flex-wrap items-center gap-2 text-[11px] font-medium text-emerald-50">
            <span>Pemantauan Bulanan</span>
            <span aria-hidden="true">&middot;</span>
            <span id="bulanan-hero-month"><?= e(substr($todayIso, 0, 7)) ?></span>
            <span aria-hidden="true">&middot;</span>
            <span class="font-mono tabular-nums"><span id="bulanan-hero-students">0</span> siswa tercatat</span>
            <span aria-hidden="true">&middot;</span>
            <span class="font-mono tabular-nums"><span id="bulanan-hero-cases">0</span> kasus aktif</span>
            <span aria-hidden="true">&middot;</span>
            <span class="font-mono tabular-nums">+<span id="bulanan-hero-points">0</span> poin aktif</span>
          </div>
          <h2 class="text-lg md:text-xl font-bold tracking-tight text-white"><?= e($curMeta['title']) ?></h2>
          <p class="text-xs text-emerald-50/95 leading-snug"><?= e($curMeta['description']) ?></p>
        </div>
      </div>

      <!-- Filter & Tombol Fungsi di Bagian Bawah Hero -->
      <div class="relative border-t border-white/15 bg-slate-950/15 backdrop-blur-xs px-4 py-2.5 md:px-5 flex flex-wrap items-end justify-between gap-3">
        <div class="flex flex-wrap items-end gap-2.5">
          <div class="flex flex-col gap-1">
            <div class="flex items-center justify-between gap-2">
              <label for="disc-grade-filter" class="text-[11px] font-semibold text-emerald-50">1. Pilih Kelas Tingkat</label>
              <?php if ($isLockClass): ?>
                <span class="inline-flex items-center gap-0.5 px-1.5 py-0.5 text-[10px] font-semibold text-amber-200 bg-amber-950/35 border border-amber-300/40 rounded">
                  <i data-lucide="lock" class="w-2.5 h-2.5"></i> Terkunci
                </span>
              <?php endif; ?>
            </div>
            <select id="disc-grade-filter" onchange="handleTopGradeFilterChange()" <?= $isLockClass ? 'disabled' : '' ?> class="px-2.5 py-1.5 text-xs font-semibold border border-white/60 rounded-lg bg-white text-slate-800 disabled:bg-white/75 disabled:text-slate-600 disabled:cursor-not-allowed focus:outline-none focus:ring-2 focus:ring-emerald-300 min-w-[145px] shadow-xs">
              <?php foreach ($gradeLevels as $gl): ?>
                <option value="<?= e($gl) ?>" <?= $preferredGradeLevel === $gl ? 'selected' : '' ?>><?= e($gl) ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="flex flex-col gap-1">
            <div class="flex items-center justify-between gap-2">
              <label for="disc-class-filter" class="text-[11px] font-semibold text-emerald-50">2. Pilih Kelas</label>
              <?php if ($isLockClass): ?>
                <span class="inline-flex items-center gap-0.5 px-1.5 py-0.5 text-[10px] font-semibold text-amber-200 bg-amber-950/35 border border-amber-300/40 rounded">
                  <i data-lucide="lock" class="w-2.5 h-2.5"></i> Terkunci
                </span>
              <?php endif; ?>
            </div>
            <select id="disc-class-filter" onchange="handleTopClassFilterChange()" <?= $isLockClass ? 'disabled' : '' ?> class="px-2.5 py-1.5 text-xs font-semibold border border-white/60 rounded-lg bg-white text-slate-800 disabled:bg-white/75 disabled:text-slate-600 disabled:cursor-not-allowed focus:outline-none focus:ring-2 focus:ring-emerald-300 min-w-[165px] shadow-xs">
              <?php if ($isLockClass && $hasPreferredClass): ?>
                <option value="<?= e($preferredClassId) ?>" selected><?= e($discClassMap[$preferredClassId]['name'] ?? 'Kelas') ?></option>
              <?php else: ?>
                <option value="ALL">Semua Kelas</option>
                <?php foreach ($classes as $c): ?>
                  <option value="<?= e($c['id']) ?>" <?= ($hasPreferredClass && $preferredClassId === (string)$c['id']) ? 'selected' : '' ?>><?= e($c['name']) ?></option>
                <?php endforeach; ?>
              <?php endif; ?>
            </select>
          </div>

          <div class="flex flex-col gap-1">
            <div class="flex items-center justify-between gap-2">
              <label for="disc-student-filter" class="text-[11px] font-semibold text-emerald-50">3. Pilih Nama Siswa</label>
              <?php if ($isLockStudent): ?>
                <span class="inline-flex items-center gap-0.5 px-1.5 py-0.5 text-[10px] font-semibold text-amber-200 bg-amber-950/35 border border-amber-300/40 rounded">
                  <i data-lucide="lock" class="w-2.5 h-2.5"></i> Terkunci
                </span>
              <?php endif; ?>
            </div>
            <select id="disc-student-filter" onchange="handleTopStudentFilterChange()" <?= $isLockStudent ? 'disabled' : '' ?> class="px-2.5 py-1.5 text-xs font-semibold border border-white/60 rounded-lg bg-white text-slate-800 disabled:bg-white/75 disabled:text-slate-600 disabled:cursor-not-allowed focus:outline-none focus:ring-2 focus:ring-emerald-300 min-w-[195px] max-w-[250px] shadow-xs">
              <?php if (!$isLockStudent): ?>
                <option value="ALL">Semua Siswa</option>
              <?php endif; ?>
            </select>
          </div>
        </div>

        <div class="flex flex-wrap items-center gap-2 shrink-0">
          <a href="index.php?menu=kedisiplinan-kategori" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-white bg-white/15 hover:bg-white/25 border border-white/25 rounded-xl backdrop-blur-xs transition-colors whitespace-nowrap shrink-0">
            <i data-lucide="layers" class="w-3.5 h-3.5"></i>
            Kelola Kategori
          </a>
          <button type="button" onclick="exportViolationsExcel('bulanan')" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-white bg-teal-900/45 hover:bg-teal-900/65 border border-white/25 rounded-xl shadow-xs transition-colors cursor-pointer whitespace-nowrap shrink-0">
            <i data-lucide="file-spreadsheet" class="w-3.5 h-3.5"></i>
            Unduh Excel
          </button>
          <?php if ($role === 'guru'): ?>
            <a href="index.php?menu=kedisiplinan-catat" class="inline-flex items-center gap-1.5 px-3.5 py-1.5 text-xs font-bold text-teal-700 bg-white hover:bg-emerald-50 rounded-xl shadow-sm transition-colors whitespace-nowrap shrink-0">
              <i data-lucide="plus" class="w-3.5 h-3.5"></i>
              Catat Pelanggaran
              <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
            </a>
          <?php endif; ?>
        </div>
      </div>
    </div>
  <?php elseif ($discSection === 'tahunan'): ?>
    <div class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-orange-500 via-rose-600 to-fuchsia-700 cbt-animated-gradient text-white shadow-md cbt-fade-up">
      <div aria-hidden="true" class="pointer-events-none absolute -top-14 -right-10 w-56 h-56 rounded-full bg-white/15 blur-2xl cbt-float-orb"></div>
      <div aria-hidden="true" class="pointer-events-none absolute -bottom-16 left-1/4 w-48 h-48 rounded-full bg-amber-300/20 blur-2xl cbt-float-orb-reverse"></div>
      <div aria-hidden="true" class="pointer-events-none absolute inset-y-0 left-0 w-1/3 bg-gradient-to-r from-transparent via-white/10 to-transparent -skew-x-12 cbt-shimmer-sweep"></div>
      <div class="relative px-4 py-3.5 md:px-5 md:py-4 flex items-start gap-3">
        <div class="w-10 h-10 rounded-xl bg-white/20 border border-white/30 backdrop-blur-xs flex items-center justify-center shrink-0 mt-0.5 shadow-xs">
          <i data-lucide="bar-chart-3" class="w-5 h-5 text-white"></i>
        </div>
        <div class="min-w-0 max-w-3xl space-y-0.5">
          <div class="flex flex-wrap items-center gap-2 text-[11px] font-medium text-rose-50">
            <span>Pemantauan Tahunan</span>
            <span aria-hidden="true">&middot;</span>
            <span class="font-mono tabular-nums">Tahun <span id="tahunan-hero-year"><?= e(substr($todayIso, 0, 4)) ?></span></span>
            <span aria-hidden="true">&middot;</span>
            <span id="tahunan-hero-period">Semua (Jan–Des)</span>
            <span aria-hidden="true">&middot;</span>
            <span class="font-mono tabular-nums"><span id="tahunan-hero-students">0</span> siswa tercatat</span>
            <span aria-hidden="true">&middot;</span>
            <span class="font-mono tabular-nums"><span id="tahunan-hero-cases">0</span> kasus aktif</span>
            <span aria-hidden="true">&middot;</span>
            <span class="font-mono tabular-nums">+<span id="tahunan-hero-points">0</span> poin aktif</span>
          </div>
          <h2 class="text-lg md:text-xl font-bold tracking-tight text-white"><?= e($curMeta['title']) ?></h2>
          <p class="text-xs text-rose-50/95 leading-snug"><?= e($curMeta['description']) ?></p>
        </div>
      </div>

      <!-- Filter & Tombol Fungsi di Bagian Bawah Hero -->
      <div class="relative border-t border-white/15 bg-slate-950/15 backdrop-blur-xs px-4 py-2.5 md:px-5 flex flex-wrap items-end justify-between gap-3">
        <div class="flex flex-wrap items-end gap-2.5">
          <div class="flex flex-col gap-1">
            <div class="flex items-center justify-between gap-2">
              <label for="disc-grade-filter" class="text-[11px] font-semibold text-rose-50">1. Pilih Kelas Tingkat</label>
              <?php if ($isLockClass): ?>
                <span class="inline-flex items-center gap-0.5 px-1.5 py-0.5 text-[10px] font-semibold text-amber-200 bg-amber-950/35 border border-amber-300/40 rounded">
                  <i data-lucide="lock" class="w-2.5 h-2.5"></i> Terkunci
                </span>
              <?php endif; ?>
            </div>
            <select id="disc-grade-filter" onchange="handleTopGradeFilterChange()" <?= $isLockClass ? 'disabled' : '' ?> class="px-2.5 py-1.5 text-xs font-semibold border border-white/60 rounded-lg bg-white text-slate-800 disabled:bg-white/75 disabled:text-slate-600 disabled:cursor-not-allowed focus:outline-none focus:ring-2 focus:ring-rose-300 min-w-[145px] shadow-xs">
              <?php foreach ($gradeLevels as $gl): ?>
                <option value="<?= e($gl) ?>" <?= $preferredGradeLevel === $gl ? 'selected' : '' ?>><?= e($gl) ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="flex flex-col gap-1">
            <div class="flex items-center justify-between gap-2">
              <label for="disc-class-filter" class="text-[11px] font-semibold text-rose-50">2. Pilih Kelas</label>
              <?php if ($isLockClass): ?>
                <span class="inline-flex items-center gap-0.5 px-1.5 py-0.5 text-[10px] font-semibold text-amber-200 bg-amber-950/35 border border-amber-300/40 rounded">
                  <i data-lucide="lock" class="w-2.5 h-2.5"></i> Terkunci
                </span>
              <?php endif; ?>
            </div>
            <select id="disc-class-filter" onchange="handleTopClassFilterChange()" <?= $isLockClass ? 'disabled' : '' ?> class="px-2.5 py-1.5 text-xs font-semibold border border-white/60 rounded-lg bg-white text-slate-800 disabled:bg-white/75 disabled:text-slate-600 disabled:cursor-not-allowed focus:outline-none focus:ring-2 focus:ring-rose-300 min-w-[165px] shadow-xs">
              <?php if ($isLockClass && $hasPreferredClass): ?>
                <option value="<?= e($preferredClassId) ?>" selected><?= e($discClassMap[$preferredClassId]['name'] ?? 'Kelas') ?></option>
              <?php else: ?>
                <option value="ALL">Semua Kelas</option>
                <?php foreach ($classes as $c): ?>
                  <option value="<?= e($c['id']) ?>" <?= ($hasPreferredClass && $preferredClassId === (string)$c['id']) ? 'selected' : '' ?>><?= e($c['name']) ?></option>
                <?php endforeach; ?>
              <?php endif; ?>
            </select>
          </div>

          <div class="flex flex-col gap-1">
            <div class="flex items-center justify-between gap-2">
              <label for="disc-student-filter" class="text-[11px] font-semibold text-rose-50">3. Pilih Nama Siswa</label>
              <?php if ($isLockStudent): ?>
                <span class="inline-flex items-center gap-0.5 px-1.5 py-0.5 text-[10px] font-semibold text-amber-200 bg-amber-950/35 border border-amber-300/40 rounded">
                  <i data-lucide="lock" class="w-2.5 h-2.5"></i> Terkunci
                </span>
              <?php endif; ?>
            </div>
            <select id="disc-student-filter" onchange="handleTopStudentFilterChange()" <?= $isLockStudent ? 'disabled' : '' ?> class="px-2.5 py-1.5 text-xs font-semibold border border-white/60 rounded-lg bg-white text-slate-800 disabled:bg-white/75 disabled:text-slate-600 disabled:cursor-not-allowed focus:outline-none focus:ring-2 focus:ring-rose-300 min-w-[195px] max-w-[250px] shadow-xs">
              <?php if (!$isLockStudent): ?>
                <option value="ALL">Semua Siswa</option>
              <?php endif; ?>
            </select>
          </div>
        </div>

        <div class="flex flex-wrap items-center gap-2 shrink-0">
          <a href="index.php?menu=kedisiplinan-kategori" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-white bg-white/15 hover:bg-white/25 border border-white/25 rounded-xl backdrop-blur-xs transition-colors whitespace-nowrap shrink-0">
            <i data-lucide="layers" class="w-3.5 h-3.5"></i>
            Kelola Kategori
          </a>
          <button type="button" onclick="exportViolationsExcel('tahunan')" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-white bg-emerald-500/85 hover:bg-emerald-500 border border-white/25 rounded-xl shadow-xs transition-colors cursor-pointer whitespace-nowrap shrink-0">
            <i data-lucide="file-spreadsheet" class="w-3.5 h-3.5"></i>
            Unduh Excel
          </button>
          <?php if ($role === 'guru'): ?>
            <a href="index.php?menu=kedisiplinan-catat" class="inline-flex items-center gap-1.5 px-3.5 py-1.5 text-xs font-bold text-rose-700 bg-white hover:bg-rose-50 rounded-xl shadow-sm transition-colors whitespace-nowrap shrink-0">
              <i data-lucide="plus" class="w-3.5 h-3.5"></i>
              Catat Pelanggaran
              <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
            </a>
          <?php endif; ?>
        </div>
      </div>
    </div>
  <?php else: ?>
  <div class="bg-gradient-to-r from-red-50/90 via-white to-orange-50/80 border border-red-200/70 rounded-2xl p-5 sm:px-6 flex flex-col gap-4 shadow-xs">
    <div class="<?= $showTopFilterBar ? 'border-b border-red-200/60 pb-4' : '' ?>">
      <h2 class="text-xl font-bold text-slate-900"><?= e($curMeta['title']) ?></h2>
      <p class="text-sm text-slate-600 mt-1"><?= e($curMeta['description']) ?></p>
    </div>

    <?php if ($showTopFilterBar): ?>
      <!-- 1. Pilih Kelas Tingkat -> 2. Pilih Kelas + Pencarian + Unduh CSV Point -->
      <div class="flex flex-wrap items-end justify-between gap-3">
        <div class="flex flex-wrap items-end gap-2.5">
          <div class="flex flex-col gap-1">
            <div class="flex items-center justify-between gap-2">
              <label for="disc-grade-filter" class="text-[11px] font-semibold text-slate-600">1. Pilih Kelas Tingkat</label>
              <?php if ($isLockClass): ?>
                <span class="inline-flex items-center gap-1 px-1.5 py-0.5 text-[10px] font-semibold bg-amber-50 text-amber-800 border border-amber-200 rounded-md">
                  <i data-lucide="lock" class="w-2.5 h-2.5"></i> Terkunci
                </span>
              <?php endif; ?>
            </div>
            <select id="disc-grade-filter" onchange="handleTopGradeFilterChange()" <?= $isLockClass ? 'disabled' : '' ?> class="px-3 py-1.5 text-xs font-medium border border-slate-300 rounded-lg bg-white text-slate-700 disabled:bg-slate-100 disabled:text-slate-600 disabled:cursor-not-allowed focus:outline-none focus:ring-2 focus:ring-red-500 min-w-[155px]">
              <?php foreach ($gradeLevels as $gl): ?>
                <option value="<?= e($gl) ?>" <?= $preferredGradeLevel === $gl ? 'selected' : '' ?>><?= e($gl) ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="flex flex-col gap-1">
            <div class="flex items-center justify-between gap-2">
              <label for="disc-class-filter" class="text-[11px] font-semibold text-slate-600">2. Pilih Kelas</label>
              <?php if ($isLockClass): ?>
                <span class="inline-flex items-center gap-1 px-1.5 py-0.5 text-[10px] font-semibold bg-amber-50 text-amber-800 border border-amber-200 rounded-md">
                  <i data-lucide="lock" class="w-2.5 h-2.5"></i> Terkunci
                </span>
              <?php endif; ?>
            </div>
            <select id="disc-class-filter" onchange="handleTopClassFilterChange()" <?= $isLockClass ? 'disabled' : '' ?> class="px-3 py-1.5 text-xs font-medium border border-slate-300 rounded-lg bg-white text-slate-700 disabled:bg-slate-100 disabled:text-slate-600 disabled:cursor-not-allowed focus:outline-none focus:ring-2 focus:ring-red-500 min-w-[175px]">
              <?php if ($isLockClass && $hasPreferredClass): ?>
                <option value="<?= e($preferredClassId) ?>" selected><?= e($discClassMap[$preferredClassId]['name'] ?? 'Kelas') ?></option>
              <?php else: ?>
                <option value="ALL">Semua Kelas</option>
                <?php foreach ($classes as $c): ?>
                  <option value="<?= e($c['id']) ?>" <?= ($hasPreferredClass && $preferredClassId === (string)$c['id']) ? 'selected' : '' ?>><?= e($c['name']) ?></option>
                <?php endforeach; ?>
              <?php endif; ?>
            </select>
          </div>

          <div class="flex flex-col gap-1">
            <div class="flex items-center justify-between gap-2">
              <label for="disc-student-filter" class="text-[11px] font-semibold text-slate-600">3. Pilih Nama Siswa</label>
              <?php if ($isLockStudent): ?>
                <span class="inline-flex items-center gap-1 px-1.5 py-0.5 text-[10px] font-semibold bg-amber-50 text-amber-800 border border-amber-200 rounded-md">
                  <i data-lucide="lock" class="w-2.5 h-2.5"></i> Terkunci
                </span>
              <?php endif; ?>
            </div>
            <select id="disc-student-filter" onchange="handleTopStudentFilterChange()" <?= $isLockStudent ? 'disabled' : '' ?> class="px-3 py-1.5 text-xs font-medium border border-slate-300 rounded-lg bg-white text-slate-700 disabled:bg-slate-100 disabled:text-slate-600 disabled:cursor-not-allowed focus:outline-none focus:ring-2 focus:ring-red-500 min-w-[210px] max-w-[260px]">
              <?php if (!$isLockStudent): ?>
                <option value="ALL">Semua Siswa</option>
              <?php endif; ?>
            </select>
          </div>
        </div>
      </div>
    <?php endif; ?>
  </div>
  <?php endif; ?>

  <!-- 4-Column Summary Strip -->
  <?php if ($discSection === 'catat' || $discSection === 'point' || $discSection === 'kategori' || $discSection === 'tindak-lanjut' || $discSection === 'harian' || $discSection === 'bulanan' || $discSection === 'tahunan'): ?>
    <?php
      $initTotalBarPct = min(100, $initTotalViolations > 0 ? max(18, $initTotalViolations * 8) : 8);
      $initDenom = max(1, $initPendingFollowUp + $initHandledFollowUp);
      $initPendingBarPct = ($initPendingFollowUp + $initHandledFollowUp > 0) ? max(10, (int)round(($initPendingFollowUp / $initDenom) * 100)) : 8;
      $initHandledBarPct = ($initPendingFollowUp + $initHandledFollowUp > 0) ? max(10, (int)round(($initHandledFollowUp / $initDenom) * 100)) : 8;
      $initPointsBarPct = min(100, $initTotalPoints > 0 ? max(16, (int)round($initTotalPoints / 2)) : 8);
    ?>
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-2.5 sm:gap-3">
      <div class="bg-gradient-to-br from-rose-50 via-red-50/70 to-pink-100/70 border border-rose-200/80 rounded-2xl px-3.5 py-3 shadow-xs cbt-fade-up cbt-stagger-1">
        <div class="flex items-start justify-between gap-2">
          <div>
            <div class="text-xs font-semibold text-rose-800">Pelanggaran Aktif</div>
            <div id="kpi-total-violations" class="text-xl font-bold text-slate-900 font-mono tabular-nums mt-0.5"><?= $initTotalViolations ?></div>
          </div>
          <span class="p-2 rounded-xl bg-gradient-to-br from-rose-500 to-red-600 text-white shadow-xs shrink-0">
            <i data-lucide="shield-alert" class="w-4 h-4"></i>
          </span>
        </div>
        <div class="mt-2 h-1.5 w-full rounded-full bg-rose-200/70 overflow-hidden">
          <div id="kpi-bar-violations" class="h-full rounded-full bg-gradient-to-r from-rose-500 to-red-600 cbt-bar-grow" style="width: <?= $initTotalBarPct ?>%"></div>
        </div>
      </div>

      <div class="bg-gradient-to-br from-amber-50 via-orange-50/70 to-yellow-100/70 border border-amber-200/80 rounded-2xl px-3.5 py-3 shadow-xs cbt-fade-up cbt-stagger-2">
        <div class="flex items-start justify-between gap-2">
          <div>
            <div class="text-xs font-semibold text-amber-800">Belum Ditindak</div>
            <div id="kpi-pending-followup" class="text-xl font-bold text-slate-900 font-mono tabular-nums mt-0.5"><?= $initPendingFollowUp ?></div>
          </div>
          <span class="p-2 rounded-xl bg-gradient-to-br from-amber-500 to-orange-600 text-white shadow-xs shrink-0">
            <i data-lucide="alert-triangle" class="w-4 h-4"></i>
          </span>
        </div>
        <div class="mt-2 h-1.5 w-full rounded-full bg-amber-200/70 overflow-hidden">
          <div id="kpi-bar-pending" class="h-full rounded-full bg-gradient-to-r from-amber-500 to-orange-600 cbt-bar-grow" style="width: <?= $initPendingBarPct ?>%"></div>
        </div>
      </div>

      <div class="bg-gradient-to-br from-emerald-50 via-teal-50/70 to-cyan-100/70 border border-emerald-200/80 rounded-2xl px-3.5 py-3 shadow-xs cbt-fade-up cbt-stagger-3">
        <div class="flex items-start justify-between gap-2">
          <div>
            <div class="text-xs font-semibold text-emerald-800">Ditangani / Selesai</div>
            <div id="kpi-handled-followup" class="text-xl font-bold text-slate-900 font-mono tabular-nums mt-0.5"><?= $initHandledFollowUp ?></div>
          </div>
          <span class="p-2 rounded-xl bg-gradient-to-br from-emerald-500 to-teal-600 text-white shadow-xs shrink-0">
            <i data-lucide="check-circle-2" class="w-4 h-4"></i>
          </span>
        </div>
        <div class="mt-2 h-1.5 w-full rounded-full bg-emerald-200/70 overflow-hidden">
          <div id="kpi-bar-handled" class="h-full rounded-full bg-gradient-to-r from-emerald-500 to-teal-600 cbt-bar-grow" style="width: <?= $initHandledBarPct ?>%"></div>
        </div>
      </div>

      <div class="bg-gradient-to-br from-indigo-50 via-violet-50/70 to-sky-100/70 border border-indigo-200/80 rounded-2xl px-3.5 py-3 shadow-xs cbt-fade-up cbt-stagger-4">
        <div class="flex items-start justify-between gap-2">
          <div>
            <div class="text-xs font-semibold text-indigo-800">Total Point Tercatat</div>
            <div id="kpi-total-points" class="text-xl font-bold text-slate-900 font-mono tabular-nums mt-0.5"><?= $initTotalPoints ?></div>
          </div>
          <span class="p-2 rounded-xl bg-gradient-to-br from-indigo-500 to-violet-600 text-white shadow-xs shrink-0">
            <i data-lucide="users" class="w-4 h-4"></i>
          </span>
        </div>
        <div class="mt-2 h-1.5 w-full rounded-full bg-indigo-200/70 overflow-hidden">
          <div id="kpi-bar-points" class="h-full rounded-full bg-gradient-to-r from-indigo-500 to-violet-600 cbt-bar-grow" style="width: <?= $initPointsBarPct ?>%"></div>
        </div>
      </div>
    </div>
  <?php else: ?>
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
      <div class="bg-gradient-to-br from-rose-50/90 via-white to-red-50/60 border border-rose-200/80 rounded-2xl overflow-hidden shadow-xs">
        <div class="h-1.5 bg-gradient-to-r from-red-500 to-rose-500"></div>
        <div class="px-5 py-4">
          <div class="text-xs font-semibold text-rose-700">Total Pelanggaran</div>
          <div id="kpi-total-violations" class="text-2xl font-bold text-slate-900 font-mono tabular-nums mt-1"><?= $initTotalViolations ?></div>
        </div>
      </div>
      <div class="bg-gradient-to-br from-amber-50/90 via-white to-orange-50/60 border border-amber-200/80 rounded-2xl overflow-hidden shadow-xs">
        <div class="h-1.5 bg-gradient-to-r from-amber-500 to-orange-500"></div>
        <div class="px-5 py-4">
          <div class="text-xs font-semibold text-amber-800">Belum Ditindak</div>
          <div id="kpi-pending-followup" class="text-2xl font-bold text-slate-900 font-mono tabular-nums mt-1"><?= $initPendingFollowUp ?></div>
        </div>
      </div>
      <div class="bg-gradient-to-br from-emerald-50/90 via-white to-teal-50/60 border border-emerald-200/80 rounded-2xl overflow-hidden shadow-xs">
        <div class="h-1.5 bg-gradient-to-r from-emerald-500 to-teal-500"></div>
        <div class="px-5 py-4">
          <div class="text-xs font-semibold text-emerald-800">Ditangani / Selesai</div>
          <div id="kpi-handled-followup" class="text-2xl font-bold text-slate-900 font-mono tabular-nums mt-1"><?= $initHandledFollowUp ?></div>
        </div>
      </div>
      <div class="bg-gradient-to-br from-indigo-50/90 via-white to-violet-50/60 border border-indigo-200/80 rounded-2xl overflow-hidden shadow-xs">
        <div class="h-1.5 bg-gradient-to-r from-indigo-500 to-violet-500"></div>
        <div class="px-5 py-4">
          <div class="text-xs font-semibold text-indigo-800">Total Point Tercatat</div>
          <div id="kpi-total-points" class="text-2xl font-bold text-slate-900 font-mono tabular-nums mt-1"><?= $initTotalPoints ?></div>
        </div>
      </div>
    </div>
  <?php endif; ?>

  <?php if ($discSection === 'catat'): ?>
    <?php if ($role === 'guru'): ?>
      <div class="space-y-3.5 cbt-fade-up cbt-stagger-2">
        <!-- Form Catat Pelanggaran Siswa -->
        <form id="disc-rec-form" class="bg-white border border-rose-200/80 rounded-2xl overflow-hidden shadow-xs">
          <div class="h-1 bg-gradient-to-r from-rose-500 via-orange-500 to-indigo-500"></div>
          <div class="px-4 py-3 bg-gradient-to-r from-rose-50/80 via-orange-50/40 to-indigo-50/40 border-b border-rose-100 flex flex-wrap items-center justify-between gap-2.5">
            <div class="flex items-center gap-2.5">
              <span class="p-2 rounded-xl bg-gradient-to-br from-rose-500 to-orange-500 text-white shadow-xs shrink-0">
                <i data-lucide="shield-alert" class="w-4 h-4"></i>
              </span>
              <div>
                <h3 class="text-sm font-bold text-slate-900">Formulir Catat Pelanggaran Siswa</h3>
                <p class="text-[11px] text-slate-600">
                  Lengkapi identitas siswa, pilih satu atau beberapa jenis pelanggaran, lalu simpan catatan.
                </p>
              </div>
            </div>
            <div class="flex flex-wrap items-center gap-1.5 shrink-0">
              <button type="button" onclick="downloadRecordTemplate()" class="inline-flex items-center gap-1.5 px-2.5 py-1 text-xs font-semibold text-emerald-800 bg-emerald-50 hover:bg-emerald-100 border border-emerald-200 rounded-lg shadow-2xs transition-colors whitespace-nowrap shrink-0 cursor-pointer">
                <i data-lucide="file-spreadsheet" class="w-3.5 h-3.5 text-emerald-600"></i>
                Template Excel
              </button>
              <label id="rec-excel-label" for="rec-excel-input" class="inline-flex items-center gap-1.5 px-2.5 py-1 text-xs font-semibold text-indigo-800 bg-indigo-50 hover:bg-indigo-100 border border-indigo-200 rounded-lg shadow-2xs transition-colors whitespace-nowrap shrink-0 cursor-pointer">
                <i data-lucide="upload" class="w-3.5 h-3.5 text-indigo-600"></i>
                <span id="rec-excel-label-text">Impor Excel</span>
                <input id="rec-excel-input" type="file" accept=".xlsx,.xls,.csv" onchange="handleImportRecordsExcel(this)" class="sr-only">
              </label>
              <a href="index.php?menu=kedisiplinan-kategori" class="inline-flex items-center gap-1.5 px-2.5 py-1 text-xs font-semibold text-fuchsia-800 bg-fuchsia-50 hover:bg-fuchsia-100 border border-fuchsia-200 rounded-lg transition-colors whitespace-nowrap shrink-0">
                Kelola Kategori
                <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
              </a>
            </div>
          </div>

          <div class="p-4 space-y-3">
            <div id="rec-import-notice" class="hidden rounded-xl border px-3 py-2.5 text-xs font-medium flex flex-wrap items-center justify-between gap-2">
              <span id="rec-import-notice-text" class="inline-flex items-center gap-2 min-w-0"></span>
              <div class="flex items-center gap-2 shrink-0">
                <a id="rec-import-notice-link" href="index.php?menu=kedisiplinan-harian" class="hidden inline-flex items-center gap-1 font-semibold text-emerald-800 hover:text-emerald-950 underline whitespace-nowrap">
                  Lihat di Rekap Harian
                  <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
                </a>
                <button type="button" onclick="document.getElementById('rec-import-notice').classList.add('hidden')" aria-label="Tutup pemberitahuan impor" class="p-1 hover:bg-black/5 rounded-md cursor-pointer shrink-0">
                  <i data-lucide="x" class="w-3.5 h-3.5"></i>
                </button>
              </div>
            </div>
            <div id="rec-form-error" class="hidden text-xs font-medium text-rose-800 bg-rose-50 border border-rose-200 rounded-xl px-3 py-2.5"></div>
            <div id="rec-form-notice" class="hidden text-xs font-medium text-emerald-900 bg-gradient-to-r from-emerald-50 to-teal-50 border border-emerald-200 rounded-xl px-3 py-2.5 flex flex-wrap items-center justify-between gap-2"></div>

            <!-- Langkah 1: Waktu & Identitas Siswa -->
            <div class="bg-gradient-to-br from-sky-50/60 via-white to-indigo-50/50 border border-indigo-200/70 rounded-xl p-3 space-y-2.5">
              <div class="flex flex-wrap items-center justify-between gap-2">
                <div class="flex items-center gap-2">
                  <span class="inline-flex items-center justify-center w-5 h-5 rounded-md bg-gradient-to-br from-indigo-600 to-sky-500 text-white text-[11px] font-bold font-mono tabular-nums">1</span>
                  <span class="text-xs font-bold text-indigo-950">Tanggal Kejadian &amp; Identitas Siswa</span>
                </div>
                <span class="text-[11px] font-medium text-slate-500">Pilih Kelas Tingkat terlebih dahulu sebelum memilih Kelas</span>
              </div>

              <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-2.5">
                <div class="lg:col-span-3">
                  <label for="rec-date" class="flex items-center gap-1 text-xs font-semibold text-teal-800 mb-1">
                    <i data-lucide="calendar" class="w-3.5 h-3.5 text-teal-600"></i>
                    <span>Tanggal</span>
                  </label>
                  <input id="rec-date" type="date" required value="<?= e($todayIso) ?>" class="w-full px-2.5 py-1.5 text-xs sm:text-sm font-mono bg-white border border-teal-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-teal-500 focus:border-teal-500">
                </div>

                <div class="lg:col-span-3">
                  <label for="rec-grade" class="flex items-center justify-between gap-1 text-xs font-semibold text-sky-800 mb-1">
                    <span>Kelas Tingkat</span>
                    <?php if ($isLockClass): ?>
                      <span class="inline-flex items-center gap-0.5 text-[10px] font-semibold text-amber-800">
                        <i data-lucide="lock" class="w-2.5 h-2.5"></i> Terkunci
                      </span>
                    <?php endif; ?>
                  </label>
                  <select id="rec-grade" <?= $isLockClass ? 'disabled' : '' ?> class="w-full px-2.5 py-1.5 text-xs sm:text-sm border border-sky-200 rounded-lg bg-white disabled:bg-slate-100 disabled:text-slate-600 disabled:opacity-80 disabled:cursor-not-allowed focus:outline-none focus:ring-2 focus:ring-sky-500">
                    <?php if ($isLockClass): ?>
                      <option value="<?= e($preferredGradeLevel) ?>" selected><?= e($preferredGradeLevel) ?></option>
                    <?php else: ?>
                      <option value="">-- Pilih Tingkat --</option>
                      <?php foreach ($gradeLevels as $gl): ?>
                        <option value="<?= e($gl) ?>"><?= e($gl) ?></option>
                      <?php endforeach; ?>
                    <?php endif; ?>
                  </select>
                </div>

                <div class="lg:col-span-3">
                  <label for="rec-class" class="flex items-center justify-between gap-1 text-xs font-semibold text-indigo-800 mb-1">
                    <span>Pilih Kelas</span>
                    <?php if ($isLockClass): ?>
                      <span class="inline-flex items-center gap-0.5 text-[10px] font-semibold text-amber-800">
                        <i data-lucide="lock" class="w-2.5 h-2.5"></i> Terkunci
                      </span>
                    <?php endif; ?>
                  </label>
                  <select id="rec-class" disabled class="w-full px-2.5 py-1.5 text-xs sm:text-sm border border-indigo-200 rounded-lg bg-white disabled:bg-slate-100 disabled:text-slate-600 disabled:opacity-80 disabled:cursor-not-allowed focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    <?php if ($isLockClass && $hasPreferredClass): ?>
                      <option value="<?= e($preferredClassId) ?>" selected><?= e($discClassMap[$preferredClassId]['name'] ?? 'Kelas') ?></option>
                    <?php else: ?>
                      <option value="">-- Pilih Tingkat Dulu --</option>
                    <?php endif; ?>
                  </select>
                </div>

                <div class="lg:col-span-3">
                  <label for="rec-student" class="block text-xs font-semibold text-violet-800 mb-1">Nama Siswa</label>
                  <select id="rec-student" disabled class="w-full px-2.5 py-1.5 text-xs sm:text-sm border border-violet-200 rounded-lg bg-white disabled:bg-slate-50 disabled:text-slate-400 disabled:opacity-75 focus:outline-none focus:ring-2 focus:ring-violet-500">
                    <option value="">-- Pilih Kelas Dulu --</option>
                  </select>
                </div>
              </div>
            </div>

            <!-- Langkah 2: Pilih Jenis Pelanggaran -->
            <div class="bg-gradient-to-br from-rose-50/45 via-white to-amber-50/45 border border-rose-200/75 rounded-xl p-3 space-y-2.5">
              <div class="flex flex-wrap items-center justify-between gap-2">
                <div class="flex items-center gap-2">
                  <span class="inline-flex items-center justify-center w-5 h-5 rounded-md bg-gradient-to-br from-rose-600 to-orange-500 text-white text-[11px] font-bold font-mono tabular-nums">2</span>
                  <div>
                    <span class="text-xs font-bold text-rose-950">Pilih Jenis Pelanggaran</span>
                    <span class="text-[11px] text-slate-500 ml-1.5">(Bisa pilih lebih dari satu)</span>
                  </div>
                </div>
                <div class="flex flex-wrap items-center gap-1.5">
                  <span id="rec-selected-summary" class="px-2 py-0.5 text-xs font-semibold rounded-lg font-mono tabular-nums bg-slate-100 text-slate-600 border border-slate-200">
                    0 dipilih · +0 pt
                  </span>
                  <button type="button" id="rec-reset-rules-btn" onclick="resetSelectedRuleIds()" class="hidden inline-flex items-center gap-1 px-2 py-0.5 text-xs font-semibold text-rose-700 bg-white hover:bg-rose-50 border border-rose-200 rounded-lg transition-colors whitespace-nowrap shrink-0 cursor-pointer">
                    <i data-lucide="rotate-ccw" class="w-3 h-3"></i>
                    Reset
                  </button>
                </div>
              </div>

              <div class="border border-rose-200/70 rounded-xl bg-white overflow-hidden">
                <div class="px-2.5 py-2 bg-gradient-to-r from-slate-50 via-rose-50/40 to-amber-50/40 border-b border-rose-100 flex flex-wrap items-center justify-between gap-2">
                  <div class="inline-flex flex-wrap items-center gap-1 p-0.5 bg-white border border-slate-200/80 rounded-lg">
                    <?php foreach (['ALL' => 'Semua', 'Ringan' => 'Ringan', 'Sedang' => 'Sedang', 'Berat' => 'Berat'] as $pck => $pcl): ?>
                      <?php $pckCount = (int)($ruleCatCounts[$pck] ?? 0); ?>
                      <button type="button" data-picker-cat="<?= e($pck) ?>" onclick="setRulePickerCategory('<?= e($pck) ?>')" class="rec-picker-cat-tab px-2 py-0.5 text-[11px] font-semibold rounded-md transition-all whitespace-nowrap shrink-0 cursor-pointer <?= $pck === 'ALL' ? 'bg-gradient-to-r from-indigo-600 to-violet-600 text-white shadow-xs' : 'text-slate-600 hover:bg-slate-100' ?>">
                        <?= e($pcl) ?> (<?= $pckCount ?>)
                      </button>
                    <?php endforeach; ?>
                  </div>
                  <div class="relative w-full sm:w-56">
                    <i data-lucide="search" class="w-3.5 h-3.5 text-slate-400 absolute left-2.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                    <input id="rec-rule-search" type="text" oninput="renderRulePickerList()" placeholder="Cari kode atau jenis pelanggaran..." class="w-full pl-8 pr-2.5 py-1 text-xs border border-slate-200 rounded-lg bg-white focus:outline-none focus:ring-2 focus:ring-rose-500 focus:border-rose-400">
                  </div>
                </div>
                <div id="rec-rule-picker-list" class="max-h-60 overflow-y-auto p-2.5 grid grid-cols-1 md:grid-cols-2 gap-2 bg-slate-50/40"></div>
              </div>

              <div id="rec-selected-tags" class="hidden flex flex-wrap items-center gap-1.5"></div>
            </div>

            <!-- Langkah 3: Kronologi, Pelapor, Point & Simpan -->
            <div class="bg-gradient-to-br from-amber-50/55 via-white to-orange-50/45 border border-amber-200/75 rounded-xl p-3 space-y-2.5">
              <div class="flex items-center gap-2">
                <span class="inline-flex items-center justify-center w-5 h-5 rounded-md bg-gradient-to-br from-amber-500 to-orange-600 text-white text-[11px] font-bold font-mono tabular-nums">3</span>
                <span class="text-xs font-bold text-amber-950">Kronologi Kejadian, Guru Pelapor &amp; Simpan</span>
              </div>

              <div class="grid grid-cols-1 lg:grid-cols-12 gap-2.5 items-end">
                <div class="lg:col-span-3">
                  <label for="rec-points" class="flex items-center gap-1 text-xs font-semibold text-rose-800 mb-1">
                    <span>Point Pelanggaran</span>
                    <i data-lucide="lock" class="w-3 h-3 text-rose-400"></i>
                  </label>
                  <div class="relative">
                    <input id="rec-points" type="text" readonly disabled aria-readonly="true" value="0" class="w-full px-2.5 py-1.5 pr-8 text-xs sm:text-sm font-mono tabular-nums font-extrabold text-rose-700 bg-rose-50/80 border border-rose-200 rounded-lg cursor-not-allowed select-none">
                    <span class="pointer-events-none absolute right-2.5 top-1/2 -translate-y-1/2 text-xs font-bold text-rose-500">pt</span>
                  </div>
                </div>
                <div class="lg:col-span-4">
                  <label for="rec-reporter" class="block text-xs font-semibold text-slate-700 mb-1">Guru Pelapor</label>
                  <input id="rec-reporter" type="text" placeholder="Kosongkan untuk Wali Kelas" class="w-full px-2.5 py-1.5 text-xs sm:text-sm bg-white border border-amber-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-amber-500">
                </div>
                <div class="lg:col-span-5">
                  <label for="rec-desc" class="block text-xs font-semibold text-slate-700 mb-1">Kronologi / Catatan Kejadian</label>
                  <input id="rec-desc" type="text" placeholder="Jelaskan waktu, tempat, atau detail singkat..." class="w-full px-2.5 py-1.5 text-xs sm:text-sm bg-white border border-amber-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-amber-500">
                </div>
              </div>

              <div class="flex flex-wrap items-center justify-between gap-2.5 pt-0.5">
                <p class="text-[11px] text-slate-500">
                  Poin otomatis terakumulasi ke Data Point dan tercatat di Rekap Harian serta Tindak Lanjut.
                </p>
                <button type="submit" id="rec-submit-btn" disabled class="inline-flex items-center justify-center gap-1.5 px-4 py-2 text-xs sm:text-sm font-semibold text-white bg-gradient-to-r from-rose-600 via-red-600 to-orange-600 hover:from-rose-700 hover:via-red-700 hover:to-orange-700 disabled:opacity-50 rounded-xl shadow-sm transition-all whitespace-nowrap shrink-0 cursor-pointer">
                  <i data-lucide="plus" class="w-4 h-4"></i>
                  <span id="rec-submit-label">Simpan Pelanggaran</span>
                </button>
              </div>
            </div>
          </div>
        </form>

        <!-- Live Student Impact & Recent Feed (Stacked Below Form) -->
        <div class="space-y-3.5">
          <div class="bg-white border border-indigo-200/80 rounded-2xl overflow-hidden shadow-xs">
            <div class="h-1 bg-gradient-to-r from-indigo-500 via-violet-500 to-fuchsia-500"></div>
            <div class="px-4 py-2.5 bg-gradient-to-r from-indigo-50/80 via-violet-50/50 to-white border-b border-indigo-100 flex items-center justify-between gap-2">
              <div class="flex items-center gap-2">
                <i data-lucide="user-check" class="w-4 h-4 text-indigo-600 shrink-0"></i>
                <h4 class="text-xs sm:text-sm font-bold text-slate-900">Pratinjau Dampak Point Siswa</h4>
              </div>
            </div>
            <div id="rec-live-preview"></div>
          </div>

          <div class="bg-white border border-amber-200/80 rounded-2xl overflow-hidden shadow-xs">
            <div class="h-1 bg-gradient-to-r from-amber-500 via-orange-500 to-rose-500"></div>
            <div class="px-4 py-2.5 bg-gradient-to-r from-amber-50/80 via-orange-50/40 to-white border-b border-amber-100 flex items-center justify-between gap-2">
              <div class="flex items-center gap-2">
                <i data-lucide="clock" class="w-4 h-4 text-amber-600 shrink-0"></i>
                <h4 class="text-xs sm:text-sm font-bold text-slate-900">Catatan Terbaru</h4>
              </div>
              <a href="index.php?menu=kedisiplinan-harian" class="text-[11px] font-semibold text-amber-800 hover:text-amber-950 hover:underline whitespace-nowrap shrink-0">
                Semua Rekap &rarr;
              </a>
            </div>
            <div id="rec-recent-feed"></div>
          </div>
        </div>
      </div>
    <?php else: ?>
      <div class="bg-amber-50 border border-amber-200 rounded-2xl p-4 text-sm text-amber-900">
        Fitur pencatatan pelanggaran baru hanya tersedia untuk akun Pengajar / Admin.
      </div>
    <?php endif; ?>
  <!-- SECTION 0: KATEGORI PELANGGARAN -->
  <?php elseif ($discSection === 'kategori'): ?>
    <div class="space-y-3.5 cbt-fade-up cbt-stagger-2">
      <!-- 3-Column Ringkasan Kategori (Interaktif sebagai Filter Cepat) -->
      <div class="grid grid-cols-1 md:grid-cols-3 gap-2.5 sm:gap-3">
        <?php
        $catCards = [
            'Ringan' => [
                'card' => 'from-sky-50 via-blue-50/55 to-white border-sky-200/90',
                'bar' => 'from-sky-500 to-blue-500',
                'iconBg' => 'from-sky-500 to-blue-600',
                'title' => 'text-sky-800',
                'chip' => 'bg-sky-100 text-sky-800 border-sky-200',
                'icon' => 'check-circle-2',
                'hint' => 'Teguran lisan & pengingat',
            ],
            'Sedang' => [
                'card' => 'from-amber-50 via-orange-50/55 to-white border-amber-200/90',
                'bar' => 'from-amber-500 to-orange-500',
                'iconBg' => 'from-amber-500 to-orange-600',
                'title' => 'text-amber-800',
                'chip' => 'bg-amber-100 text-amber-800 border-amber-200',
                'icon' => 'alert-triangle',
                'hint' => 'Pembinaan wali kelas & surat',
            ],
            'Berat' => [
                'card' => 'from-rose-50 via-red-50/55 to-white border-rose-200/90',
                'bar' => 'from-rose-500 to-red-600',
                'iconBg' => 'from-rose-500 to-red-600',
                'title' => 'text-rose-800',
                'chip' => 'bg-rose-100 text-rose-800 border-rose-200',
                'icon' => 'shield-alert',
                'hint' => 'Konseling BK & panggilan wali',
            ],
        ];
        foreach ($catCards as $catName => $st):
            $rulesInCat = array_values(array_filter($rules, static fn (array $r): bool => ($r['category'] ?? '') === $catName));
            $incInCat = count(array_filter($records, static fn (array $d): bool => ($d['category'] ?? '') === $catName && ($d['followUpStatus'] ?? '') !== 'Selesai'));
            $ptsArr = array_map(static fn (array $r): int => (int)($r['points'] ?? 0), $rulesInCat);
            $minPt = count($ptsArr) > 0 ? min($ptsArr) : 0;
            $maxPt = count($ptsArr) > 0 ? max($ptsArr) : 0;
        ?>
          <button
            type="button"
            data-rule-card="<?= e($catName) ?>"
            onclick="toggleRuleCategoryCard('<?= e($catName) ?>')"
            aria-pressed="false"
            class="rule-cat-card text-left bg-gradient-to-br <?= $st['card'] ?> border rounded-2xl overflow-hidden transition-all cursor-pointer hover:shadow-sm shadow-2xs"
          >
            <div class="h-1 bg-gradient-to-r <?= $st['bar'] ?>"></div>
            <div class="p-3.5 flex items-start justify-between gap-2.5">
              <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-1.5">
                  <span class="text-[11px] font-bold uppercase tracking-wider <?= $st['title'] ?>">Kategori <?= e($catName) ?></span>
                  <span class="px-1.5 py-0.5 rounded-md border text-[10px] font-mono tabular-nums font-bold leading-none <?= $st['chip'] ?>"><?= $incInCat ?> kasus</span>
                </div>
                <div class="text-xl font-extrabold text-slate-900 font-mono tabular-nums leading-tight mt-1">
                  <?= count($rulesInCat) ?> <span class="text-xs font-semibold text-slate-500 font-sans">jenis aturan</span>
                </div>
                <div class="text-[11px] text-slate-500 mt-0.5 font-mono tabular-nums truncate">
                  Bobot <?= $minPt ?>–<?= $maxPt ?> pt &middot; <span class="font-sans"><?= e($st['hint']) ?></span>
                </div>
              </div>
              <span class="w-9 h-9 rounded-xl bg-gradient-to-br <?= $st['iconBg'] ?> text-white flex items-center justify-center shrink-0 shadow-xs">
                <i data-lucide="<?= $st['icon'] ?>" class="w-4 h-4"></i>
              </span>
            </div>
          </button>
        <?php endforeach; ?>
      </div>

      <!-- Master Daftar Kategori & Jenis Pelanggaran -->
      <div class="bg-white border border-fuchsia-200/80 rounded-2xl overflow-hidden shadow-sm cbt-fade-up cbt-stagger-3">
        <div class="h-1 bg-gradient-to-r from-fuchsia-500 via-pink-500 to-orange-500"></div>
        <div class="px-4 py-3 bg-gradient-to-r from-fuchsia-50/85 via-pink-50/50 to-orange-50/40 border-b border-fuchsia-100 flex flex-col xl:flex-row xl:items-center justify-between gap-2.5">
          <div class="flex items-center gap-2.5 min-w-0">
            <span class="w-8 h-8 rounded-xl bg-gradient-to-br from-fuchsia-500 to-pink-600 text-white flex items-center justify-center shrink-0 shadow-xs">
              <i data-lucide="clipboard-list" class="w-4 h-4"></i>
            </span>
            <div class="min-w-0">
              <h3 class="text-sm font-bold text-slate-900">Master Kategori &amp; Jenis Pelanggaran Tata Tertib</h3>
              <p id="rules-subtitle" class="text-[11px] text-slate-600 truncate">
                Menampilkan <span class="font-mono tabular-nums font-semibold text-fuchsia-800"><?= count($rules) ?></span> dari <span class="font-mono tabular-nums font-semibold"><?= count($rules) ?></span> aturan pelanggaran yang digunakan saat pencatatan.
              </p>
            </div>
          </div>

          <?php if ($role === 'guru' || $isAdmin): ?>
            <div class="flex flex-wrap items-center gap-1.5 shrink-0">
              <?php if ($role === 'guru'): ?>
                <button type="button" onclick="downloadRuleTemplate()" class="inline-flex items-center gap-1.5 px-2.5 py-1.5 text-xs font-semibold text-emerald-800 bg-emerald-50 hover:bg-emerald-100 border border-emerald-200 rounded-lg shadow-2xs transition-colors whitespace-nowrap shrink-0 cursor-pointer">
                  <i data-lucide="download" class="w-3.5 h-3.5 text-emerald-700"></i>
                  Template Excel
                </button>
                <label id="rule-excel-label" for="rule-excel-input" class="inline-flex items-center gap-1.5 px-2.5 py-1.5 text-xs font-semibold text-indigo-800 bg-indigo-50 hover:bg-indigo-100 border border-indigo-200 rounded-lg shadow-2xs transition-colors whitespace-nowrap shrink-0 cursor-pointer">
                  <i data-lucide="file-spreadsheet" class="w-3.5 h-3.5 text-indigo-700"></i>
                  <span id="rule-excel-label-text">Impor Excel</span>
                  <input id="rule-excel-input" type="file" accept=".xlsx,.xls,.csv" onchange="handleImportRulesExcel(this)" class="sr-only">
                </label>
                <button type="button" onclick="openInlineRuleForm()" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-bold text-white bg-gradient-to-r from-fuchsia-600 to-rose-600 hover:from-fuchsia-700 hover:to-rose-700 rounded-lg shadow-xs transition-all whitespace-nowrap shrink-0 cursor-pointer">
                  <i data-lucide="plus" class="w-3.5 h-3.5"></i>
                  Tambah Jenis Pelanggaran
                </button>
              <?php endif; ?>
              <?php if ($isAdmin): ?>
                <button type="button" onclick="toggleDeleteAllRulesBanner(true)" <?= count($rules) === 0 ? 'disabled' : '' ?> class="inline-flex items-center gap-1.5 px-2.5 py-1.5 text-xs font-semibold text-rose-700 bg-rose-50 hover:bg-rose-100 border border-rose-200 disabled:opacity-50 rounded-lg shadow-2xs transition-colors whitespace-nowrap shrink-0 cursor-pointer">
                  <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                  Hapus Semua
                </button>
              <?php endif; ?>
            </div>
          <?php endif; ?>
        </div>

        <!-- Bar Filter Kategori & Pencarian Cepat -->
        <div class="px-4 py-2.5 bg-gradient-to-r from-fuchsia-50/35 via-white to-orange-50/30 border-b border-fuchsia-100/80 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
          <div class="inline-flex flex-wrap items-center gap-1 p-1 bg-slate-100/90 border border-slate-200/80 rounded-xl self-start">
            <?php
            $ruleTabItems = [
                'ALL' => ['label' => 'Semua', 'count' => (int)($ruleCatCounts['ALL'] ?? 0), 'hover' => 'hover:text-fuchsia-700'],
                'Ringan' => ['label' => 'Ringan', 'count' => (int)($ruleCatCounts['Ringan'] ?? 0), 'hover' => 'hover:text-sky-700'],
                'Sedang' => ['label' => 'Sedang', 'count' => (int)($ruleCatCounts['Sedang'] ?? 0), 'hover' => 'hover:text-amber-700'],
                'Berat' => ['label' => 'Berat', 'count' => (int)($ruleCatCounts['Berat'] ?? 0), 'hover' => 'hover:text-rose-700'],
            ];
            foreach ($ruleTabItems as $ck => $meta):
            ?>
              <button type="button" data-rule-cat="<?= e($ck) ?>" onclick="setRuleCategoryFilter('<?= e($ck) ?>')" class="rule-cat-tab px-2.5 py-1 text-xs font-semibold rounded-lg transition-all cursor-pointer whitespace-nowrap shrink-0 <?= $ck === 'ALL' ? 'bg-gradient-to-r from-fuchsia-600 to-rose-600 text-white shadow-xs' : 'text-slate-600 hover:bg-white/75 ' . $meta['hover'] ?>">
                <?= e($meta['label']) ?> (<?= $meta['count'] ?>)
              </button>
            <?php endforeach; ?>
          </div>

          <div class="relative w-full sm:w-64">
            <i data-lucide="search" class="w-3.5 h-3.5 text-fuchsia-500 absolute left-2.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
            <input id="rule-search-input" type="text" oninput="setRuleSearch(this.value)" placeholder="Cari kode, jenis, pedoman..." aria-label="Cari aturan kategori pelanggaran" class="w-full pl-8 pr-7 py-1.5 text-xs bg-white border border-fuchsia-200/90 rounded-lg focus:outline-none focus:ring-2 focus:ring-fuchsia-500 text-slate-800 placeholder:text-slate-400">
            <button type="button" id="rule-search-clear" onclick="clearRuleSearch()" aria-label="Bersihkan pencarian aturan pelanggaran" class="hidden absolute right-2 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 cursor-pointer">
              <i data-lucide="x" class="w-3.5 h-3.5"></i>
            </button>
          </div>
        </div>

        <div id="rule-import-notice" class="hidden mx-4 mt-3 rounded-xl border px-3.5 py-2.5 text-xs font-medium flex items-center justify-between gap-3">
          <span id="rule-import-notice-text"></span>
          <button type="button" onclick="document.getElementById('rule-import-notice').classList.add('hidden')" aria-label="Tutup pemberitahuan" class="p-1 hover:bg-black/5 rounded-md cursor-pointer shrink-0">
            <i data-lucide="x" class="w-3.5 h-3.5"></i>
          </button>
        </div>

        <?php if ($isAdmin): ?>
          <div id="confirm-delete-all-rules-banner" class="hidden mx-4 mt-3 bg-gradient-to-r from-rose-50 to-orange-50/60 border border-rose-200 rounded-xl p-3 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2.5">
            <div class="text-xs text-rose-900">
              <span class="font-bold">Konfirmasi Hapus Semua Kategori Pelanggaran: </span>
              Seluruh <?= count($rules) ?> aturan kategori pelanggaran akan dipindahkan ke Arsip Data Terhapus dan dapat dipulihkan kembali.
            </div>
            <div class="flex items-center gap-1.5 shrink-0">
              <button type="button" onclick="toggleDeleteAllRulesBanner(false)" class="px-3 py-1.5 text-xs font-semibold text-slate-700 bg-white hover:bg-slate-100 border border-slate-300 rounded-lg cursor-pointer whitespace-nowrap">Batal</button>
              <button type="button" id="btn-confirm-delete-all-rules" onclick="executeDeleteAllRules()" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-bold text-white bg-gradient-to-r from-rose-500 to-red-600 hover:from-rose-600 hover:to-red-700 disabled:opacity-50 rounded-lg cursor-pointer whitespace-nowrap shadow-xs">
                <i data-lucide="trash-2" class="w-3.5 h-3.5"></i> Ya, Hapus Semua
              </button>
            </div>
          </div>
        <?php endif; ?>

        <?php if ($role === 'guru'): ?>
          <form id="inline-rule-form" class="hidden p-4 bg-gradient-to-br from-fuchsia-50/65 via-pink-50/35 to-orange-50/35 border-b border-fuchsia-200/70 space-y-3">
            <div class="flex items-center justify-between gap-2">
              <div class="flex items-center gap-2">
                <span class="w-6 h-6 rounded-lg bg-gradient-to-br from-fuchsia-500 to-rose-600 text-white flex items-center justify-center shrink-0">
                  <i data-lucide="plus" class="w-3.5 h-3.5"></i>
                </span>
                <div id="inline-rule-form-title" class="text-xs sm:text-sm font-bold text-slate-900">Tambah Kategori &amp; Aturan Pelanggaran Baru</div>
              </div>
              <button type="button" onclick="closeInlineRuleForm()" aria-label="Tutup formulir aturan" class="p-1 text-slate-400 hover:text-slate-700 hover:bg-white rounded-lg cursor-pointer">
                <i data-lucide="x" class="w-4 h-4"></i>
              </button>
            </div>
            <input type="hidden" id="rule-id">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-2.5">
              <div class="lg:col-span-2">
                <label class="block text-[11px] font-semibold text-fuchsia-900 mb-1">Kode</label>
                <input id="rule-code" type="text" required class="w-full px-2.5 py-1.5 text-xs sm:text-sm font-mono border border-fuchsia-200 rounded-lg bg-white focus:outline-none focus:ring-2 focus:ring-fuchsia-500">
              </div>
              <div class="lg:col-span-5">
                <label class="block text-[11px] font-semibold text-fuchsia-900 mb-1">Nama Pelanggaran</label>
                <input id="rule-name" type="text" required placeholder="Misal: Tidak membawa buku pelajaran wajib" class="w-full px-2.5 py-1.5 text-xs sm:text-sm border border-fuchsia-200 rounded-lg bg-white focus:outline-none focus:ring-2 focus:ring-fuchsia-500">
              </div>
              <div class="lg:col-span-3">
                <label class="block text-[11px] font-semibold text-fuchsia-900 mb-1">Kategori</label>
                <select id="rule-cat" class="w-full px-2.5 py-1.5 text-xs sm:text-sm border border-fuchsia-200 rounded-lg bg-white focus:outline-none focus:ring-2 focus:ring-fuchsia-500">
                  <option value="Ringan">Ringan</option>
                  <option value="Sedang">Sedang</option>
                  <option value="Berat">Berat</option>
                </select>
              </div>
              <div class="lg:col-span-2">
                <label class="block text-[11px] font-semibold text-fuchsia-900 mb-1">Bobot Point</label>
                <input id="rule-pts" type="number" min="0" max="100" required value="5" class="w-full px-2.5 py-1.5 text-xs sm:text-sm font-mono tabular-nums border border-fuchsia-200 rounded-lg bg-white focus:outline-none focus:ring-2 focus:ring-fuchsia-500">
              </div>
            </div>
            <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-2.5">
              <div class="flex-1">
                <label class="block text-[11px] font-semibold text-fuchsia-900 mb-1">Pedoman Tindak Lanjut / Sanksi</label>
                <input id="rule-guide" type="text" placeholder="Misal: Teguran lisan & catatan wali kelas" class="w-full px-2.5 py-1.5 text-xs sm:text-sm border border-fuchsia-200 rounded-lg bg-white focus:outline-none focus:ring-2 focus:ring-fuchsia-500">
              </div>
              <div class="flex items-center gap-1.5 shrink-0">
                <button type="button" onclick="closeInlineRuleForm()" class="px-3 py-1.5 text-xs font-semibold text-slate-700 bg-white border border-slate-300 hover:bg-slate-50 rounded-lg cursor-pointer whitespace-nowrap">Batal</button>
                <button type="submit" id="rule-submit-btn" class="px-3.5 py-1.5 text-xs font-bold text-white bg-gradient-to-r from-fuchsia-600 to-rose-600 hover:from-fuchsia-700 hover:to-rose-700 disabled:opacity-50 rounded-lg cursor-pointer whitespace-nowrap shadow-xs">Simpan Aturan</button>
              </div>
            </div>
          </form>
        <?php endif; ?>

        <div class="overflow-x-auto">
          <table class="w-full text-xs sm:text-sm">
            <thead>
              <tr class="border-b border-fuchsia-200/80 bg-gradient-to-r from-fuchsia-50 via-pink-50/80 to-orange-50/60 text-left text-[11px] font-bold uppercase tracking-wider text-fuchsia-950">
                <th class="py-2.5 px-3 w-20">Kode</th>
                <th class="py-2.5 px-3">Kategori</th>
                <th class="py-2.5 px-3">Jenis Pelanggaran</th>
                <th class="py-2.5 px-3 text-right">Bobot Point</th>
                <th class="py-2.5 px-3">Pedoman Tindak Lanjut</th>
                <?php if ($role === 'guru'): ?><th class="py-2.5 px-3 text-right">Aksi</th><?php endif; ?>
              </tr>
            </thead>
            <tbody id="rules-tbody" class="divide-y divide-slate-100"></tbody>
          </table>
        </div>
      </div>
    </div>

  <!-- SECTION 1: REKAP PELANGGARAN HARIAN -->
  <?php elseif ($discSection === 'harian'): ?>
    <div class="bg-white border border-sky-200/80 rounded-2xl overflow-hidden shadow-xs cbt-fade-up cbt-stagger-2">
      <div class="h-1 bg-gradient-to-r from-cyan-500 via-sky-500 to-indigo-600"></div>
      <div class="px-4 py-3.5 sm:px-5 bg-gradient-to-r from-cyan-50/70 via-white to-indigo-50/50 border-b border-sky-100 flex flex-col gap-3">
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-2.5">
          <div>
            <h3 id="recap-title" class="text-sm sm:text-base font-bold text-slate-900">Rekap Pelanggaran Harian</h3>
            <p id="recap-subtitle" class="text-xs text-slate-600 mt-0.5"></p>
          </div>

          <div class="flex flex-wrap items-center gap-2">
            <div class="relative w-full sm:w-60">
              <i data-lucide="search" class="w-3.5 h-3.5 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none"></i>
              <input type="text" id="daily-search" oninput="handleDailySearch(this.value)" placeholder="Cari siswa, kelas, pelanggaran..." aria-label="Cari catatan pelanggaran harian" class="w-full pl-8 pr-8 py-1.5 text-xs border border-sky-200/90 rounded-xl bg-white text-slate-800 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-sky-400 focus:border-sky-400">
              <button type="button" id="daily-clear-search" onclick="clearDailySearch()" aria-label="Hapus kata kunci pencarian harian" class="hidden absolute right-2 top-1/2 -translate-y-1/2 p-0.5 text-slate-400 hover:text-slate-700 rounded cursor-pointer">
                <i data-lucide="x" class="w-3.5 h-3.5"></i>
              </button>
            </div>

            <div id="ctrl-harian" class="flex items-center gap-1.5">
              <input type="date" id="recap-daily-date" oninput="renderDisciplineSection()" aria-label="Filter Tanggal Rekap Harian" class="px-2.5 py-1.5 text-xs font-mono border border-sky-200/90 rounded-xl bg-white text-slate-700 focus:outline-none focus:ring-2 focus:ring-sky-400">
              <button type="button" onclick="setDailyDateToday()" class="px-2.5 py-1.5 text-xs font-semibold text-sky-800 bg-sky-50 hover:bg-sky-100 border border-sky-200 rounded-xl cursor-pointer whitespace-nowrap transition-colors">Hari Ini</button>
              <button type="button" id="btn-daily-all" onclick="clearDailyDate()" class="hidden px-2.5 py-1.5 text-xs font-semibold text-slate-600 bg-white hover:bg-slate-100 border border-slate-200 rounded-xl cursor-pointer whitespace-nowrap transition-colors">Semua</button>
            </div>

            <div class="inline-flex flex-wrap items-center gap-1 p-1 bg-sky-100/60 border border-sky-200/70 rounded-xl">
              <?php foreach (['ALL' => 'Semua', 'Ringan' => 'Ringan', 'Sedang' => 'Sedang', 'Berat' => 'Berat'] as $ck => $cl): ?>
                <button type="button" data-pel-cat="<?= e($ck) ?>" onclick="setPelCategoryFilter('<?= e($ck) ?>')" class="pel-cat-tab px-2.5 py-1 text-xs font-semibold rounded-lg transition-all whitespace-nowrap shrink-0 cursor-pointer <?= $ck === 'ALL' ? 'bg-gradient-to-r from-sky-600 to-indigo-600 text-white shadow-xs' : 'text-slate-700 hover:bg-white/85 hover:text-slate-900' ?>"><?= e($cl) ?></button>
              <?php endforeach; ?>
            </div>
          </div>
        </div>
      </div>

      <?php if ($isAdmin): ?>
        <div id="confirm-delete-all-records-banner" class="hidden mx-4 sm:mx-5 mt-3.5 bg-gradient-to-r from-rose-50 to-orange-50/60 border border-rose-200 rounded-xl p-3.5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
          <div class="text-xs text-rose-900">
            <span class="font-bold">Konfirmasi Hapus Semua Daftar Pelanggaran: </span>
            Seluruh <?= count($records) ?> catatan pelanggaran kedisiplinan siswa akan dipindahkan ke Arsip Data Terhapus dan poin siswa akan dihitung ulang.
          </div>
          <div class="flex items-center gap-2 shrink-0">
            <button type="button" onclick="toggleDeleteAllRecordsBanner(false)" class="px-3 py-1.5 text-xs font-semibold text-slate-700 bg-white hover:bg-slate-100 border border-slate-300 rounded-lg cursor-pointer">Batal</button>
            <button type="button" id="btn-confirm-delete-all-records" onclick="executeDeleteAllRecords()" class="inline-flex items-center gap-1.5 px-3.5 py-1.5 text-xs font-bold text-white bg-gradient-to-r from-rose-500 to-red-600 hover:from-rose-600 hover:to-red-700 disabled:opacity-50 rounded-lg cursor-pointer shadow-xs">
              <i data-lucide="trash-2" class="w-3.5 h-3.5"></i> Ya, Hapus Semua
            </button>
          </div>
        </div>
      <?php endif; ?>

      <div id="recap-table-container" class="overflow-x-auto"></div>
    </div>

  <!-- SECTION 2: REKAP PELANGGARAN BULANAN -->
  <?php elseif ($discSection === 'bulanan'): ?>
    <div class="bg-white border border-teal-200/80 rounded-2xl overflow-hidden shadow-xs cbt-fade-up cbt-stagger-2">
      <div class="h-1 bg-gradient-to-r from-emerald-500 via-teal-500 to-cyan-600"></div>
      <div class="px-4 py-3.5 sm:px-5 bg-gradient-to-r from-emerald-50/70 via-white to-cyan-50/50 border-b border-teal-100 flex flex-col gap-3">
        <div class="flex flex-col xl:flex-row xl:items-center xl:justify-between gap-2.5">
          <div>
            <h3 id="recap-title" class="text-sm sm:text-base font-bold text-slate-900">Rekap Pelanggaran Bulanan</h3>
            <p id="recap-subtitle" class="text-xs text-slate-600 mt-0.5"></p>
          </div>

          <div class="flex flex-wrap items-center gap-2">
            <div class="relative w-full sm:w-60">
              <i data-lucide="search" class="w-3.5 h-3.5 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none"></i>
              <input type="text" id="monthly-search" oninput="handleMonthlySearch(this.value)" placeholder="Cari siswa, kelas, rincian..." aria-label="Cari catatan pelanggaran bulanan" class="w-full pl-8 pr-8 py-1.5 text-xs border border-teal-200/90 rounded-xl bg-white text-slate-800 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-teal-400 focus:border-teal-400">
              <button type="button" id="monthly-clear-search" onclick="clearMonthlySearch()" aria-label="Hapus kata kunci pencarian bulanan" class="hidden absolute right-2 top-1/2 -translate-y-1/2 p-0.5 text-slate-400 hover:text-slate-700 rounded cursor-pointer">
                <i data-lucide="x" class="w-3.5 h-3.5"></i>
              </button>
            </div>

            <div id="ctrl-bulanan" class="flex items-center gap-1.5">
              <label for="recap-month" class="text-xs font-semibold text-slate-600 hidden sm:inline">Bulan:</label>
              <input type="month" id="recap-month" value="<?= e(substr($todayIso, 0, 7)) ?>" oninput="renderDisciplineSection()" aria-label="Pilih Bulan Rekap Bulanan" class="px-2.5 py-1.5 text-xs font-mono border border-teal-200/90 rounded-xl bg-white text-slate-700 focus:outline-none focus:ring-2 focus:ring-teal-400">
              <button type="button" id="btn-month-today" onclick="setMonthlyCurrentMonth()" class="hidden px-2.5 py-1.5 text-xs font-semibold text-teal-800 bg-teal-50 hover:bg-teal-100 border border-teal-200 rounded-xl cursor-pointer whitespace-nowrap transition-colors">Bulan Ini</button>
            </div>

            <div class="inline-flex flex-wrap items-center gap-1 p-1 bg-teal-100/60 border border-teal-200/70 rounded-xl">
              <?php foreach (['ALL' => 'Semua', 'Ringan' => 'Ringan', 'Sedang' => 'Sedang', 'Berat' => 'Berat'] as $ck => $cl): ?>
                <button type="button" data-pel-cat="<?= e($ck) ?>" onclick="setPelCategoryFilter('<?= e($ck) ?>')" class="pel-cat-tab px-2.5 py-1 text-xs font-semibold rounded-lg transition-all whitespace-nowrap shrink-0 cursor-pointer <?= $ck === 'ALL' ? 'bg-gradient-to-r from-teal-600 to-cyan-600 text-white shadow-xs' : 'text-slate-700 hover:bg-white/85 hover:text-slate-900' ?>"><?= e($cl) ?></button>
              <?php endforeach; ?>
            </div>
          </div>
        </div>
      </div>

      <div id="recap-table-container" class="overflow-x-auto"></div>
    </div>

  <!-- SECTION 3: REKAP PELANGGARAN TAHUNAN -->
  <?php elseif ($discSection === 'tahunan'): ?>
    <div class="bg-white border border-rose-200/80 rounded-2xl overflow-hidden shadow-xs cbt-fade-up cbt-stagger-2">
      <div class="h-1 bg-gradient-to-r from-orange-500 via-rose-500 to-fuchsia-600"></div>
      <div class="px-4 py-3.5 sm:px-5 bg-gradient-to-r from-orange-50/70 via-white to-fuchsia-50/50 border-b border-rose-100 flex flex-col gap-3">
        <div class="flex flex-col xl:flex-row xl:items-center xl:justify-between gap-2.5">
          <div>
            <h3 id="recap-title" class="text-sm sm:text-base font-bold text-slate-900">Rekap Pelanggaran Tahunan</h3>
            <p id="recap-subtitle" class="text-xs text-slate-600 mt-0.5"></p>
          </div>

          <div class="flex flex-wrap items-center gap-2">
            <div class="relative w-full sm:w-56">
              <i data-lucide="search" class="w-3.5 h-3.5 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none"></i>
              <input type="text" id="yearly-search" oninput="handleYearlySearch(this.value)" placeholder="Cari siswa, kelas, pelanggaran..." aria-label="Cari catatan pelanggaran tahunan" class="w-full pl-8 pr-8 py-1.5 text-xs border border-rose-200/90 rounded-xl bg-white text-slate-800 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-rose-400 focus:border-rose-400">
              <button type="button" id="yearly-clear-search" onclick="clearYearlySearch()" aria-label="Hapus kata kunci pencarian tahunan" class="hidden absolute right-2 top-1/2 -translate-y-1/2 p-0.5 text-slate-400 hover:text-slate-700 rounded cursor-pointer">
                <i data-lucide="x" class="w-3.5 h-3.5"></i>
              </button>
            </div>

            <div id="ctrl-tahunan" class="flex flex-wrap items-center gap-1.5">
              <select id="recap-year" onchange="renderDisciplineSection()" aria-label="Pilih Tahun Rekap Tahunan" class="px-2.5 py-1.5 text-xs font-mono font-semibold border border-rose-200/90 rounded-xl bg-white text-slate-700 focus:outline-none focus:ring-2 focus:ring-rose-400"></select>
              <select id="recap-year-period" onchange="renderDisciplineSection()" aria-label="Periode Tahunan" class="px-2.5 py-1.5 text-xs font-semibold border border-rose-200/90 rounded-xl bg-white text-slate-700 focus:outline-none focus:ring-2 focus:ring-rose-400">
                <option value="all">Semua (Jan–Des)</option>
                <option value="sem1">Semester 1 (Jul–Des)</option>
                <option value="sem2">Semester 2 (Jan–Jun)</option>
              </select>
            </div>

            <div class="inline-flex flex-wrap items-center gap-1 p-1 bg-rose-100/60 border border-rose-200/70 rounded-xl">
              <?php foreach (['ALL' => 'Semua', 'Ringan' => 'Ringan', 'Sedang' => 'Sedang', 'Berat' => 'Berat'] as $ck => $cl): ?>
                <button type="button" data-pel-cat="<?= e($ck) ?>" onclick="setPelCategoryFilter('<?= e($ck) ?>')" class="pel-cat-tab px-2.5 py-1 text-xs font-semibold rounded-lg transition-all whitespace-nowrap shrink-0 cursor-pointer <?= $ck === 'ALL' ? 'bg-gradient-to-r from-rose-600 to-fuchsia-600 text-white shadow-xs' : 'text-slate-700 hover:bg-white/85 hover:text-slate-900' ?>"><?= e($cl) ?></button>
              <?php endforeach; ?>
            </div>
          </div>
        </div>
      </div>

      <div id="recap-table-container" class="overflow-x-auto"></div>
    </div>

  <!-- SECTION 2: TINDAK LANJUT -->
  <?php elseif ($discSection === 'tindak-lanjut'): ?>
    <div class="space-y-3 cbt-fade-up cbt-stagger-2">
      <div class="bg-white border border-amber-200/80 rounded-2xl overflow-hidden shadow-xs">
        <div class="h-1 bg-gradient-to-r from-amber-500 via-orange-500 to-rose-500"></div>
        <div class="px-4 py-3 bg-gradient-to-r from-amber-50/70 via-white to-orange-50/50 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
          <div>
            <h3 class="text-sm sm:text-base font-bold text-slate-900">Daftar Tindak Lanjut Pembinaan Siswa</h3>
            <p id="followup-subtitle" class="text-xs text-slate-600 mt-0.5"></p>
          </div>

          <div class="flex flex-col sm:flex-row sm:items-center gap-2.5">
            <div class="relative w-full sm:w-64">
              <i data-lucide="search" class="w-3.5 h-3.5 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none"></i>
              <input id="followup-search" type="text" oninput="handleFollowUpSearch(this.value)" placeholder="Cari siswa, NIS, kelas, pelanggaran..." aria-label="Cari catatan tindak lanjut" class="w-full pl-8 pr-8 py-1.5 text-xs border border-amber-200/90 rounded-xl bg-white text-slate-800 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-orange-400 focus:border-orange-400">
              <button id="followup-clear-search" type="button" onclick="clearFollowUpSearch()" aria-label="Hapus kata kunci pencarian" class="hidden absolute right-2 top-1/2 -translate-y-1/2 p-0.5 text-slate-400 hover:text-slate-700 rounded cursor-pointer">
                <i data-lucide="x" class="w-3.5 h-3.5"></i>
              </button>
            </div>

            <div class="inline-flex flex-wrap items-center gap-1 p-1 bg-amber-100/60 border border-amber-200/70 rounded-xl self-start sm:self-auto">
              <?php foreach (['ALL' => 'Semua (' . count($initGrouped) . ')', 'Belum Ditindak' => 'Belum Ditindak', 'Dalam Pembinaan' => 'Dalam Pembinaan', 'Selesai' => 'Selesai'] as $fk => $fl): ?>
                <button type="button" data-fu-status="<?= e($fk) ?>" onclick="setFollowUpFilter('<?= e($fk) ?>')" class="fu-filter-tab px-2.5 py-1 text-xs font-semibold rounded-lg transition-all whitespace-nowrap shrink-0 cursor-pointer <?= $fk === 'ALL' ? 'bg-gradient-to-r from-amber-500 to-orange-500 text-white shadow-xs' : 'text-slate-700 hover:bg-white/85 hover:text-slate-900' ?>"><?= e($fl) ?></button>
              <?php endforeach; ?>
            </div>
          </div>
        </div>
      </div>

      <div id="followup-cards-list" class="space-y-3"></div>
    </div>

  <!-- SECTION 3: DATA POINT -->
  <?php elseif ($discSection === 'point'): ?>
    <div class="space-y-3.5 cbt-fade-up cbt-stagger-2">
      <!-- Pedoman Ambang Point (Interaktif sebagai Filter Cepat) -->
      <div class="grid grid-cols-2 lg:grid-cols-4 gap-2.5 sm:gap-3">
        <button type="button" data-point-tier="safe" onclick="togglePointTierFilter('safe')" aria-pressed="false"
                class="point-tier-card text-left bg-gradient-to-br from-emerald-50 via-teal-50/60 to-white border border-emerald-200/90 rounded-2xl overflow-hidden transition-all cursor-pointer hover:shadow-sm shadow-2xs">
          <div class="h-1 bg-gradient-to-r from-emerald-500 to-teal-500"></div>
          <div class="p-3 flex items-start justify-between gap-2">
            <div class="min-w-0">
              <div class="flex flex-wrap items-center gap-1.5">
                <span class="text-[11px] font-mono tabular-nums font-bold text-emerald-800">0 – 15 Poin</span>
                <span id="point-tier-count-safe" class="px-1.5 py-0.5 rounded-md border text-[10px] font-mono tabular-nums font-bold leading-none bg-emerald-100 text-emerald-800 border-emerald-200">0</span>
              </div>
              <div class="text-xs font-bold text-slate-900 mt-1 truncate">Baik / Pembinaan Ringan</div>
              <div class="text-[11px] text-slate-500 mt-0.5 truncate">Teguran lisan &amp; pengingat</div>
            </div>
            <span class="w-8 h-8 rounded-xl bg-gradient-to-br from-emerald-500 to-teal-600 text-white flex items-center justify-center shrink-0 shadow-xs">
              <i data-lucide="check-circle-2" class="w-4 h-4"></i>
            </span>
          </div>
        </button>

        <button type="button" data-point-tier="wali" onclick="togglePointTierFilter('wali')" aria-pressed="false"
                class="point-tier-card text-left bg-gradient-to-br from-sky-50 via-blue-50/60 to-white border border-sky-200/90 rounded-2xl overflow-hidden transition-all cursor-pointer hover:shadow-sm shadow-2xs">
          <div class="h-1 bg-gradient-to-r from-sky-500 to-blue-500"></div>
          <div class="p-3 flex items-start justify-between gap-2">
            <div class="min-w-0">
              <div class="flex flex-wrap items-center gap-1.5">
                <span class="text-[11px] font-mono tabular-nums font-bold text-sky-800">16 – 40 Poin</span>
                <span id="point-tier-count-wali" class="px-1.5 py-0.5 rounded-md border text-[10px] font-mono tabular-nums font-bold leading-none bg-sky-100 text-sky-800 border-sky-200">0</span>
              </div>
              <div class="text-xs font-bold text-slate-900 mt-1 truncate">Pembinaan Wali Kelas</div>
              <div class="text-[11px] text-slate-500 mt-0.5 truncate">Komitmen tertulis &amp; pantauan</div>
            </div>
            <span class="w-8 h-8 rounded-xl bg-gradient-to-br from-sky-500 to-blue-600 text-white flex items-center justify-center shrink-0 shadow-xs">
              <i data-lucide="user-check" class="w-4 h-4"></i>
            </span>
          </div>
        </button>

        <button type="button" data-point-tier="bk" onclick="togglePointTierFilter('bk')" aria-pressed="false"
                class="point-tier-card text-left bg-gradient-to-br from-amber-50 via-orange-50/60 to-white border border-amber-200/90 rounded-2xl overflow-hidden transition-all cursor-pointer hover:shadow-sm shadow-2xs">
          <div class="h-1 bg-gradient-to-r from-amber-500 to-orange-500"></div>
          <div class="p-3 flex items-start justify-between gap-2">
            <div class="min-w-0">
              <div class="flex flex-wrap items-center gap-1.5">
                <span class="text-[11px] font-mono tabular-nums font-bold text-amber-800">41 – 75 Poin</span>
                <span id="point-tier-count-bk" class="px-1.5 py-0.5 rounded-md border text-[10px] font-mono tabular-nums font-bold leading-none bg-amber-100 text-amber-800 border-amber-200">0</span>
              </div>
              <div class="text-xs font-bold text-slate-900 mt-1 truncate">Konseling BK &amp; SP</div>
              <div class="text-[11px] text-slate-500 mt-0.5 truncate">Surat peringatan &amp; wali</div>
            </div>
            <span class="w-8 h-8 rounded-xl bg-gradient-to-br from-amber-500 to-orange-600 text-white flex items-center justify-center shrink-0 shadow-xs">
              <i data-lucide="alert-triangle" class="w-4 h-4"></i>
            </span>
          </div>
        </button>

        <button type="button" data-point-tier="berat" onclick="togglePointTierFilter('berat')" aria-pressed="false"
                class="point-tier-card text-left bg-gradient-to-br from-rose-50 via-red-50/60 to-white border border-rose-200/90 rounded-2xl overflow-hidden transition-all cursor-pointer hover:shadow-sm shadow-2xs">
          <div class="h-1 bg-gradient-to-r from-rose-500 to-red-600"></div>
          <div class="p-3 flex items-start justify-between gap-2">
            <div class="min-w-0">
              <div class="flex flex-wrap items-center gap-1.5">
                <span class="text-[11px] font-mono tabular-nums font-bold text-rose-800">&gt; 75 Poin</span>
                <span id="point-tier-count-berat" class="px-1.5 py-0.5 rounded-md border text-[10px] font-mono tabular-nums font-bold leading-none bg-rose-100 text-rose-800 border-rose-200">0</span>
              </div>
              <div class="text-xs font-bold text-slate-900 mt-1 truncate">Panggilan Orang Tua</div>
              <div class="text-[11px] text-slate-500 mt-0.5 truncate">Pembinaan khusus &amp; berat</div>
            </div>
            <span class="w-8 h-8 rounded-xl bg-gradient-to-br from-rose-500 to-red-600 text-white flex items-center justify-center shrink-0 shadow-xs">
              <i data-lucide="shield-alert" class="w-4 h-4"></i>
            </span>
          </div>
        </button>
      </div>

      <!-- Tabel Akumulasi Point Per Siswa -->
      <div class="bg-white border border-indigo-200/80 rounded-2xl overflow-hidden shadow-sm cbt-fade-up cbt-stagger-3">
        <div class="h-1 bg-gradient-to-r from-indigo-500 via-violet-500 to-fuchsia-500"></div>
        <div class="px-4 py-3 bg-gradient-to-r from-indigo-50/85 via-violet-50/50 to-fuchsia-50/40 border-b border-indigo-100 flex flex-col lg:flex-row lg:items-center justify-between gap-2.5">
          <div class="flex items-center gap-2.5 min-w-0">
            <span class="w-8 h-8 rounded-xl bg-gradient-to-br from-indigo-500 to-violet-600 text-white flex items-center justify-center shrink-0 shadow-xs">
              <i data-lucide="users" class="w-4 h-4"></i>
            </span>
            <div class="min-w-0">
              <h3 class="text-sm font-bold text-slate-900">Rekap Akumulasi Point Kedisiplinan Siswa</h3>
              <p id="points-subtitle" class="text-[11px] text-slate-600 truncate"></p>
            </div>
          </div>

          <div class="flex flex-wrap items-center gap-2">
            <button type="button" id="point-tier-reset-btn" onclick="resetPointTierFilter()"
                    class="hidden inline-flex items-center gap-1 px-2.5 py-1 text-xs font-semibold text-indigo-700 bg-white hover:bg-indigo-50 border border-indigo-200 rounded-lg transition-colors cursor-pointer whitespace-nowrap shrink-0">
              <i data-lucide="rotate-ccw" class="w-3 h-3"></i>
              <span>Semua (<span id="point-tier-reset-count">0</span>)</span>
            </button>
            <div class="relative w-full sm:w-64">
              <i data-lucide="search" class="w-3.5 h-3.5 text-indigo-500 absolute left-2.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
              <input id="point-search-input" type="text" oninput="setPointSearch(this.value)" placeholder="Cari nama, NIS, NISN, kelas..." aria-label="Cari data point siswa"
                     class="w-full pl-8 pr-7 py-1.5 text-xs bg-white border border-indigo-200/90 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500 text-slate-800 placeholder:text-slate-400">
              <button type="button" id="point-search-clear" onclick="clearPointSearch()" aria-label="Bersihkan pencarian data point"
                      class="hidden absolute right-2 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 cursor-pointer">
                <i data-lucide="x" class="w-3.5 h-3.5"></i>
              </button>
            </div>
          </div>
        </div>
        <div class="overflow-x-auto">
          <table class="w-full text-xs sm:text-sm">
            <thead>
              <tr class="border-b border-indigo-200/80 bg-gradient-to-r from-indigo-50 via-violet-50/80 to-fuchsia-50/60 text-left text-[11px] font-bold uppercase tracking-wider text-indigo-950">
                <th class="py-2.5 px-3 w-12 text-center">No</th>
                <th class="py-2.5 px-3">NIS</th>
                <th class="py-2.5 px-3">NISN</th>
                <th class="py-2.5 px-3">Nama Siswa</th>
                <th class="py-2.5 px-3">Kelas</th>
                <th class="py-2.5 px-2.5 text-center text-sky-800">Ringan</th>
                <th class="py-2.5 px-2.5 text-center text-amber-800">Sedang</th>
                <th class="py-2.5 px-2.5 text-center text-rose-800">Berat</th>
                <th class="py-2.5 px-2.5 text-center">Kasus</th>
                <th class="py-2.5 px-3 text-right text-indigo-950">Total Point</th>
                <th class="py-2.5 px-3">Status Pembinaan</th>
              </tr>
            </thead>
            <tbody id="points-tbody" class="divide-y divide-slate-100"></tbody>
          </table>
        </div>
      </div>
    </div>
  <?php endif; ?>
</div>

<!-- Modal Detail Baca Kelengkapan Pelanggaran (Harian) -->
<div id="disc-read-modal" class="hidden fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4" onclick="closeReadViolationModal()">
  <div role="dialog" aria-modal="true" aria-labelledby="disc-read-modal-title" class="w-full max-w-xl bg-white rounded-2xl border border-slate-200 shadow-2xl overflow-hidden" onclick="event.stopPropagation()">
    <div class="h-1.5 bg-gradient-to-r from-rose-500 via-red-500 to-indigo-500"></div>
    <div class="px-6 py-4 border-b border-slate-100 flex items-start justify-between gap-4">
      <div>
        <h3 id="disc-read-modal-title" class="text-base font-bold text-slate-900">Detail Catatan Pelanggaran</h3>
        <p id="disc-read-modal-meta" class="text-xs text-slate-500 mt-0.5"></p>
      </div>
      <button type="button" onclick="closeReadViolationModal()" aria-label="Tutup detail pelanggaran" class="p-1.5 text-slate-400 hover:text-slate-700 hover:bg-slate-100 rounded-lg transition-colors cursor-pointer">
        <i data-lucide="x" class="w-4 h-4"></i>
      </button>
    </div>
    <div id="disc-read-modal-body" class="p-6 space-y-4 max-h-[75vh] overflow-y-auto text-sm"></div>
    <div class="px-6 py-3.5 bg-slate-50 border-t border-slate-100 flex items-center justify-end gap-2">
      <a href="index.php?menu=kedisiplinan-tindak-lanjut" class="px-3.5 py-2 text-xs font-semibold text-amber-800 bg-amber-50 hover:bg-amber-100 border border-amber-200 rounded-lg transition-colors whitespace-nowrap">Kelola Tindak Lanjut</a>
      <button type="button" onclick="closeReadViolationModal()" class="px-4 py-2 text-xs font-semibold text-white bg-slate-900 hover:bg-slate-800 rounded-lg transition-colors cursor-pointer whitespace-nowrap">Tutup</button>
    </div>
  </div>
</div>

<!-- Modal Detail Baca Rincian Pelanggaran (Bulanan) -->
<div id="disc-summary-read-modal" class="hidden fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4" onclick="closeReadMonthlyModal()">
  <div role="dialog" aria-modal="true" aria-labelledby="disc-summary-read-modal-title" class="w-full max-w-2xl bg-white rounded-2xl border border-slate-200 shadow-2xl overflow-hidden" onclick="event.stopPropagation()">
    <div class="h-1.5 bg-gradient-to-r from-orange-500 via-amber-500 to-rose-500"></div>
    <div class="px-6 py-4 border-b border-slate-100 flex items-start justify-between gap-4">
      <div>
        <h3 id="disc-summary-read-modal-title" class="text-base font-bold text-slate-900">Rincian Pelanggaran Bulanan</h3>
        <p id="disc-summary-read-modal-meta" class="text-xs text-slate-500 mt-0.5"></p>
      </div>
      <button type="button" onclick="closeReadMonthlyModal()" aria-label="Tutup rincian pelanggaran" class="p-1.5 text-slate-400 hover:text-slate-700 hover:bg-slate-100 rounded-lg transition-colors cursor-pointer">
        <i data-lucide="x" class="w-4 h-4"></i>
      </button>
    </div>
    <div id="disc-summary-read-modal-body" class="p-6 space-y-3 max-h-[70vh] overflow-y-auto"></div>
    <div class="px-6 py-3.5 bg-slate-50 border-t border-slate-100 flex items-center justify-end gap-2">
      <a href="index.php?menu=kedisiplinan-tindak-lanjut" class="px-3.5 py-2 text-xs font-semibold text-amber-800 bg-amber-50 hover:bg-amber-100 border border-amber-200 rounded-lg transition-colors whitespace-nowrap">Kelola Tindak Lanjut</a>
      <button type="button" onclick="closeReadMonthlyModal()" class="px-4 py-2 text-xs font-semibold text-white bg-slate-900 hover:bg-slate-800 rounded-lg transition-colors cursor-pointer whitespace-nowrap">Tutup</button>
    </div>
  </div>
</div>

<script>
const DISC_SECTION = <?= json_encode($discSection) ?>;
const DISC_ROLE = <?= json_encode($role) ?>;
const DISC_IS_ADMIN = <?= json_encode($isAdmin) ?>;
const DISC_TODAY = <?= json_encode($todayIso) ?>;
const DISC_USER_NAME = <?= json_encode($user['name'] ?? '') ?>;
const DISC_CLASSES = <?= json_encode($classes, JSON_UNESCAPED_UNICODE) ?>;
const DISC_STUDENTS = <?= json_encode($students, JSON_UNESCAPED_UNICODE) ?>;
const DISC_RULES = <?= json_encode($rules, JSON_UNESCAPED_UNICODE) ?>;
const DISC_RECORDS = <?= json_encode($records, JSON_UNESCAPED_UNICODE) ?>;
const DISC_DEFAULT_GRADE = <?= json_encode($preferredGradeLevel, JSON_UNESCAPED_UNICODE) ?>;
const DISC_DEFAULT_CLASS_ID = <?= json_encode($hasPreferredClass ? $preferredClassId : 'ALL', JSON_UNESCAPED_UNICODE) ?>;
const DISC_DEFAULT_STUDENT_ID = <?= json_encode($hasPreferredStudent ? $preferredStudentId : 'ALL', JSON_UNESCAPED_UNICODE) ?>;
const DISC_LOCK_CLASS = <?= $isLockClass ? 'true' : 'false' ?>;
const DISC_LOCK_STUDENT = <?= $isLockStudent ? 'true' : 'false' ?>;
const DISC_EVIDENCE_DRIVE_FOLDER_ID = <?= json_encode($evidenceDriveFolderId, JSON_UNESCAPED_UNICODE) ?>;
const DISC_HAS_EVIDENCE_DRIVE_CONFIG = <?= $hasEvidenceDriveConfig ? 'true' : 'false' ?>;

const INDONESIAN_MONTHS = [
  'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
  'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
];
const QUICK_ACTIONS = [
  'Teguran lisan & komitmen tertulis',
  'Pembinaan khusus oleh Wali Kelas',
  'Konseling lanjutan dengan Guru BK',
  'Surat Peringatan (SP) & pemberitahuan orang tua',
  'Pemanggilan orang tua / wali siswa ke sekolah'
];

let ruleCategoryFilter = 'ALL';
let ruleSearchQuery = '';
let pelCategoryFilter = 'ALL';
let dailySearchQuery = '';
let monthlySearchQuery = '';
let yearlySearchQuery = '';
let followUpFilter = 'ALL';
let followUpSearch = '';
let confirmDeleteRuleId = null;
let confirmDeleteRecordId = null;
let activeFollowUpId = null;
let uploadingEvidenceId = null;
let currentMonthlySummaryRows = [];
const followUpDrafts = {};
const evidenceUploadErrors = {};

const DISC_AVATAR_GRADIENTS = [
  'from-amber-500 to-orange-600',
  'from-rose-500 to-pink-600',
  'from-indigo-500 to-violet-600',
  'from-emerald-500 to-teal-600',
  'from-sky-500 to-blue-600',
  'from-fuchsia-500 to-purple-600',
];

function getDiscStudentInitials(name) {
  const parts = String(name || '').trim().split(/\s+/).filter(Boolean);
  if (parts.length === 0) return 'S';
  if (parts.length === 1) return parts[0].slice(0, 2).toUpperCase();
  return `${parts[0][0] || ''}${parts[1][0] || ''}`.toUpperCase();
}

function getDiscStudentGrad(name) {
  const str = String(name || '');
  let hash = 0;
  for (let i = 0; i < str.length; i += 1) {
    hash = (hash * 31 + str.charCodeAt(i)) >>> 0;
  }
  return DISC_AVATAR_GRADIENTS[hash % DISC_AVATAR_GRADIENTS.length];
}

function escDisc(str) {
  return String(str ?? '')
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#39;');
}

function sanitizeDriveHref(url) {
  const s = String(url ?? '').trim();
  return /^https?:\/\//i.test(s) ? s : '#';
}

function formatAttachmentSize(bytes) {
  const n = Number(bytes) || 0;
  if (n <= 0) return '';
  if (n < 1024) return `${n} B`;
  if (n < 1024 * 1024) return `${(n / 1024).toFixed(1)} KB`;
  return `${(n / (1024 * 1024)).toFixed(2)} MB`;
}

function dedupeDisciplineAttachments(items) {
  const seen = new Set();
  const out = [];
  (items || []).forEach((item) => {
    const list = Array.isArray(item?.followUpAttachments) ? item.followUpAttachments : [];
    list.forEach((att) => {
      if (!att || (!att.driveUrl && !att.name)) return;
      const key = String(att.driveFileId || att.id || att.driveUrl || att.name).trim();
      if (!key || seen.has(key)) return;
      seen.add(key);
      out.push(att);
    });
  });
  return out;
}

function readFileAsBase64(file) {
  return new Promise((resolve, reject) => {
    const reader = new FileReader();
    reader.onload = () => {
      const result = typeof reader.result === 'string' ? reader.result : '';
      const commaIdx = result.indexOf(',');
      if (commaIdx === -1) {
        reject(new Error(`Gagal membaca isi file "${file.name}".`));
        return;
      }
      resolve(result.slice(commaIdx + 1));
    };
    reader.onerror = () => reject(new Error(`Gagal membaca file "${file.name}".`));
    reader.readAsDataURL(file);
  });
}

function truncateText(text, maxLength) {
  const trimmed = String(text ?? '').trim();
  if (trimmed.length <= maxLength) return trimmed;
  return `${trimmed.slice(0, maxLength).trimEnd()}...`;
}

function formatMonthLabel(ym) {
  const [yStr, mStr] = String(ym || '').split('-');
  const y = Number(yStr), m = Number(mStr);
  if (!y || !m || m < 1 || m > 12) return ym;
  return `${INDONESIAN_MONTHS[m - 1]} ${y}`;
}

function getPointGuidance(points) {
  if (points === 0) return { label: 'Bersih / Baik', textClass: 'text-emerald-700' };
  if (points <= 15) return { label: 'Pembinaan Ringan', textClass: 'text-sky-700' };
  if (points <= 40) return { label: 'Pembinaan Wali Kelas', textClass: 'text-amber-700' };
  if (points <= 75) return { label: 'Konseling BK & SP', textClass: 'text-orange-700' };
  return { label: 'Panggilan Orang Tua / Berat', textClass: 'text-rose-700' };
}

function findClass(cid) {
  return DISC_CLASSES.find((c) => c.id === cid);
}
function findStudent(sid) {
  return DISC_STUDENTS.find((s) => s.id === sid);
}

function getAllowedTopClassIds() {
  if (DISC_SECTION === 'kategori' || DISC_SECTION === 'catat') return null;
  const g = document.getElementById('disc-grade-filter')?.value || 'ALL';
  const c = document.getElementById('disc-class-filter')?.value || 'ALL';
  if (c !== 'ALL') return new Set([c]);
  if (g !== 'ALL') {
    return new Set(DISC_CLASSES.filter((x) => (String(x.gradeLevel || '').trim() || 'Lainnya') === g).map((x) => x.id));
  }
  return null;
}

function populateTopStudentFilter(preserveValue = false, preferredId = null) {
  const sEl = document.getElementById('disc-student-filter');
  if (!sEl) return;
  const prevVal = preferredId !== null ? preferredId : (preserveValue ? (sEl.value || 'ALL') : 'ALL');
  const allowed = getAllowedTopClassIds();
  const cVal = document.getElementById('disc-class-filter')?.value || 'ALL';
  const recordStudentIds = new Set(DISC_RECORDS.map((r) => r.studentId));
  let list = DISC_STUDENTS.filter((s) => {
    if (allowed && !allowed.has(s.classId)) return false;
    return s.status === 'Aktif' || recordStudentIds.has(s.id);
  }).sort((a, b) => String(a.name || '').localeCompare(String(b.name || ''), 'id'));

  if (DISC_LOCK_STUDENT && DISC_DEFAULT_STUDENT_ID !== 'ALL') {
    const lockedOnly = list.filter((s) => s.id === DISC_DEFAULT_STUDENT_ID);
    if (lockedOnly.length > 0) list = lockedOnly;
  }

  const allOpt = (DISC_LOCK_STUDENT && DISC_DEFAULT_STUDENT_ID !== 'ALL') ? '' : '<option value="ALL">Semua Siswa</option>';
  sEl.innerHTML = allOpt + list.map((s) => {
    const clsName = findClass(s.classId)?.name || '';
    const label = `${s.name}${cVal === 'ALL' && clsName ? ' — ' + clsName : ''}${s.nis ? ' (' + s.nis + ')' : ''}`;
    return `<option value="${escDisc(s.id)}">${escDisc(label)}</option>`;
  }).join('');

  if (DISC_LOCK_STUDENT && DISC_DEFAULT_STUDENT_ID !== 'ALL') {
    sEl.value = DISC_DEFAULT_STUDENT_ID;
    sEl.disabled = true;
  } else {
    sEl.disabled = list.length === 0;
    sEl.value = (prevVal !== 'ALL' && list.some((s) => s.id === prevVal)) ? prevVal : 'ALL';
  }
}

function populateTopClassFilter(preferredClassId = 'ALL') {
  const gEl = document.getElementById('disc-grade-filter');
  const cEl = document.getElementById('disc-class-filter');
  if (!gEl || !cEl) return;
  if (DISC_LOCK_CLASS && DISC_DEFAULT_CLASS_ID !== 'ALL') {
    const lockedCls = findClass(DISC_DEFAULT_CLASS_ID);
    cEl.innerHTML = lockedCls
      ? `<option value="${escDisc(lockedCls.id)}">${escDisc(lockedCls.name)}</option>`
      : '<option value="ALL">Semua Kelas</option>';
    cEl.value = DISC_DEFAULT_CLASS_ID;
    cEl.disabled = true;
    return;
  }
  const g = gEl.value;
  const list = g === 'ALL' ? DISC_CLASSES : DISC_CLASSES.filter((x) => (String(x.gradeLevel || '').trim() || 'Lainnya') === g);
  const allLabel = g === 'ALL' ? 'Semua Kelas' : `Semua Kelas (${g})`;
  cEl.innerHTML = `<option value="ALL">${escDisc(allLabel)}</option>` +
    list.map((x) => `<option value="${escDisc(x.id)}">${escDisc(x.name)}</option>`).join('');
  cEl.disabled = list.length === 0;
  cEl.value = (preferredClassId !== 'ALL' && list.some((x) => x.id === preferredClassId)) ? preferredClassId : 'ALL';
}

function handleTopGradeFilterChange() {
  if (DISC_LOCK_CLASS) return;
  populateTopClassFilter('ALL');
  populateTopStudentFilter(false);
  renderDisciplineSection();
}

function handleTopClassFilterChange() {
  if (DISC_LOCK_CLASS) return;
  populateTopStudentFilter(false);
  renderDisciplineSection();
}

function handleTopStudentFilterChange() {
  if (DISC_LOCK_STUDENT) return;
  renderDisciplineSection();
}

function combineViolationNames(items) {
  const counts = new Map();
  const order = [];
  for (const item of items) {
    const name = String(item.violationName || '').trim();
    if (!name) continue;
    if (!counts.has(name)) {
      counts.set(name, 1);
      order.push(name);
    } else {
      counts.set(name, (counts.get(name) || 1) + 1);
    }
  }
  return order
    .map((name) => {
      const cnt = counts.get(name) || 1;
      return cnt > 1 ? `${name} (${cnt}x)` : name;
    })
    .join(', ');
}

function getHighestCategory(categories) {
  if (categories.includes('Berat')) return 'Berat';
  if (categories.includes('Sedang')) return 'Sedang';
  return 'Ringan';
}

function getMergedDisciplineRecords() {
  const grouped = new Map();
  DISC_RECORDS.forEach((rec) => {
    const stu = findStudent(rec.studentId);
    const cls = findClass(rec.classId);
    const studentName = stu?.name || 'Siswa Dihapus';
    const className = cls?.name || '—';
    const nameNorm = String(stu?.name || rec.studentId || '').trim().toLowerCase();
    const classNorm = String(cls?.name || rec.classId || '').trim().toLowerCase();
    const key = `${nameNorm}__${classNorm}__${rec.date}`;

    const existing = grouped.get(key);
    if (existing) {
      existing.items.push(rec);
    } else {
      grouped.set(key, {
        key,
        date: rec.date,
        classId: rec.classId,
        className,
        studentId: rec.studentId,
        studentName,
        studentNis: stu?.nis || '',
        items: [rec],
      });
    }
  });

  return Array.from(grouped.values()).map((g, idx) => {
    const uniqueCategories = [];
    g.items.forEach((item) => {
      if (item.category && !uniqueCategories.includes(item.category)) {
        uniqueCategories.push(item.category);
      }
    });
    const primaryCategory = getHighestCategory(uniqueCategories);
    const rawPoints = g.items.reduce((sum, item) => sum + Math.max(0, Number(item.points) || 0), 0);
    const activePoints = g.items.reduce((sum, item) => sum + (item.followUpStatus === 'Selesai' ? 0 : Math.max(0, Number(item.points) || 0)), 0);
    const descriptions = Array.from(new Set(g.items.map((item) => String(item.description || '').trim()).filter(Boolean)));
    const reporters = Array.from(new Set(g.items.map((item) => String(item.reportedBy || '').trim()).filter(Boolean)));
    const allSelesai = g.items.every((item) => item.followUpStatus === 'Selesai');
    const allBelum = g.items.every((item) => item.followUpStatus === 'Belum Ditindak');
    const mergedStatus = allSelesai ? 'Selesai' : (allBelum ? 'Belum Ditindak' : 'Dalam Pembinaan');
    const followUpActions = Array.from(new Set(g.items.map((item) => String(item.followUpAction || '').trim()).filter(Boolean)));
    const followUpDates = g.items.map((item) => String(item.followUpDate || '').trim()).filter(Boolean).sort();
    const followUpBys = Array.from(new Set(g.items.map((item) => String(item.followUpBy || '').trim()).filter(Boolean)));

    return {
      id: String(g.items[0]?.id || `merged-${idx}`),
      groupKey: g.key,
      date: g.date,
      classId: g.classId,
      className: g.className,
      studentId: g.studentId,
      studentName: g.studentName,
      studentNis: g.studentNis,
      ruleId: g.items.map((item) => item.ruleId).filter(Boolean).join(','),
      violationName: combineViolationNames(g.items),
      category: primaryCategory,
      categories: uniqueCategories,
      categoryLabel: uniqueCategories.join(', '),
      points: allSelesai ? 0 : activePoints,
      rawPoints,
      isCompleted: allSelesai,
      description: descriptions.join(' · '),
      reportedBy: reporters.join(', ') || 'Guru Piket',
      followUpStatus: mergedStatus,
      followUpAction: followUpActions.join(' · '),
      followUpDate: followUpDates[followUpDates.length - 1] || '',
      followUpBy: followUpBys.join(', '),
      followUpAttachments: dedupeDisciplineAttachments(g.items),
      createdAt: g.items[0]?.createdAt || '',
      recordIds: g.items.map((item) => item.id),
      items: g.items,
    };
  });
}

function getScopedRecords() {
  const allowed = getAllowedTopClassIds();
  const selectedStudentId = document.getElementById('disc-student-filter')?.value || 'ALL';
  const selectedStu = selectedStudentId !== 'ALL' ? findStudent(selectedStudentId) : null;
  const selectedStuNameNorm = selectedStu ? String(selectedStu.name || '').trim().toLowerCase() : '';
  const selectedStuClsNorm = selectedStu ? String(findClass(selectedStu.classId)?.name || '—').trim().toLowerCase() : '';
  const isRecapSec = DISC_SECTION === 'harian' || DISC_SECTION === 'bulanan' || DISC_SECTION === 'tahunan';
  const catFilter = isRecapSec ? pelCategoryFilter : 'ALL';
  return getMergedDisciplineRecords().filter((rec) => {
    if (allowed && !allowed.has(rec.classId)) return false;
    if (catFilter !== 'ALL' && !rec.categories.includes(catFilter)) return false;
    if (DISC_SECTION === 'tindak-lanjut' && followUpFilter !== 'ALL' && rec.followUpStatus !== followUpFilter) {
      return false;
    }
    if (selectedStu) {
      const matchStu =
        rec.studentId === selectedStu.id ||
        (String(rec.studentName || '').trim().toLowerCase() === selectedStuNameNorm &&
          String(rec.className || '').trim().toLowerCase() === selectedStuClsNorm);
      if (!matchStu) return false;
    }
    return true;
  });
}

function getFollowUpScopedAll() {
  const allowed = getAllowedTopClassIds();
  const selectedStudentId = document.getElementById('disc-student-filter')?.value || 'ALL';
  const selectedStu = selectedStudentId !== 'ALL' ? findStudent(selectedStudentId) : null;
  const selectedStuNameNorm = selectedStu ? String(selectedStu.name || '').trim().toLowerCase() : '';
  const selectedStuClsNorm = selectedStu ? String(findClass(selectedStu.classId)?.name || '—').trim().toLowerCase() : '';
  return getMergedDisciplineRecords().filter((rec) => {
    if (allowed && !allowed.has(rec.classId)) return false;
    if (selectedStu) {
      const matchStu =
        rec.studentId === selectedStu.id ||
        (String(rec.studentName || '').trim().toLowerCase() === selectedStuNameNorm &&
          String(rec.className || '').trim().toLowerCase() === selectedStuClsNorm);
      if (!matchStu) return false;
    }
    return true;
  });
}

function updateSummaryStrip() {
  const allowed = getAllowedTopClassIds();
  const mergedAll = getMergedDisciplineRecords();
  const scoped = mergedAll.filter((r) => !allowed || allowed.has(r.classId));
  const activeCount = scoped.filter((r) => !r.isCompleted).length;
  const pending = scoped.filter((r) => r.followUpStatus === 'Belum Ditindak').length;
  const handled = scoped.filter((r) => r.followUpStatus === 'Dalam Pembinaan' || r.followUpStatus === 'Selesai').length;
  const pts = scoped.reduce((acc, r) => acc + (Number(r.points) || 0), 0);

  const elTot = document.getElementById('kpi-total-violations');
  const elPen = document.getElementById('kpi-pending-followup');
  const elHan = document.getElementById('kpi-handled-followup');
  const elPts = document.getElementById('kpi-total-points');
  if (elTot) elTot.textContent = String(activeCount);
  if (elPen) elPen.textContent = String(pending);
  if (elHan) elHan.textContent = String(handled);
  if (elPts) elPts.textContent = String(pts);

  const barTot = document.getElementById('kpi-bar-violations');
  const barPen = document.getElementById('kpi-bar-pending');
  const barHan = document.getElementById('kpi-bar-handled');
  const barPts = document.getElementById('kpi-bar-points');
  const denom = Math.max(1, pending + handled);
  if (barTot) barTot.style.width = `${Math.min(100, activeCount > 0 ? Math.max(18, activeCount * 8) : 8)}%`;
  if (barPen) barPen.style.width = `${pending + handled > 0 ? Math.max(10, Math.round((pending / denom) * 100)) : 8}%`;
  if (barHan) barHan.style.width = `${pending + handled > 0 ? Math.max(10, Math.round((handled / denom) * 100)) : 8}%`;
  if (barPts) barPts.style.width = `${Math.min(100, pts > 0 ? Math.max(16, Math.round(pts / 2)) : 8)}%`;

  const todayCountAll = mergedAll.filter((r) => r.date === DISC_TODAY).length;
  const heroToday = document.getElementById('hero-today-count');
  if (heroToday) {
    heroToday.textContent = String(todayCountAll);
  }
  const harianHeroToday = document.getElementById('harian-hero-today');
  if (harianHeroToday) {
    harianHeroToday.textContent = String(todayCountAll);
  }

  const fuScoped = getFollowUpScopedAll();
  const fuAllCount = fuScoped.length;
  const fuBelumCount = fuScoped.filter((r) => r.followUpStatus === 'Belum Ditindak').length;
  const fuPembinaanCount = fuScoped.filter((r) => r.followUpStatus === 'Dalam Pembinaan').length;
  const fuSelesaiCount = fuScoped.filter((r) => r.followUpStatus === 'Selesai').length;

  const elFuAll = document.getElementById('fu-hero-all');
  const elFuBelum = document.getElementById('fu-hero-belum');
  const elFuPembinaan = document.getElementById('fu-hero-pembinaan');
  const elFuSelesai = document.getElementById('fu-hero-selesai');
  if (elFuAll) elFuAll.textContent = String(fuAllCount);
  if (elFuBelum) elFuBelum.textContent = String(fuBelumCount);
  if (elFuPembinaan) elFuPembinaan.textContent = String(fuPembinaanCount);
  if (elFuSelesai) elFuSelesai.textContent = String(fuSelesaiCount);

  const fuAllTab = document.querySelector('.fu-filter-tab[data-fu-status="ALL"]');
  const fuBelumTab = document.querySelector('.fu-filter-tab[data-fu-status="Belum Ditindak"]');
  const fuPembinaanTab = document.querySelector('.fu-filter-tab[data-fu-status="Dalam Pembinaan"]');
  const fuSelesaiTab = document.querySelector('.fu-filter-tab[data-fu-status="Selesai"]');
  if (fuAllTab) fuAllTab.textContent = `Semua (${fuAllCount})`;
  if (fuBelumTab) fuBelumTab.textContent = `Belum Ditindak (${fuBelumCount})`;
  if (fuPembinaanTab) fuPembinaanTab.textContent = `Dalam Pembinaan (${fuPembinaanCount})`;
  if (fuSelesaiTab) fuSelesaiTab.textContent = `Selesai (${fuSelesaiCount})`;
}

/* === FORM CATAT PELANGGARAN (2-LANGKAH + MULTI PILIH JENIS PELANGGARAN) === */
let selectedRuleIds = [];
let rulePickerCategory = 'ALL';
let isRecSaving = false;

function getSelectedRulesList() {
  return selectedRuleIds
    .map((id) => DISC_RULES.find((r) => r.id === id))
    .filter(Boolean);
}

function getTotalSelectedPoints() {
  return getSelectedRulesList().reduce((sum, r) => sum + Math.max(0, Math.round(Number(r.points) || 0)), 0);
}

function renderCatatLivePreview() {
  const box = document.getElementById('rec-live-preview');
  if (!box) return;
  const studentId = document.getElementById('rec-student')?.value || '';
  const totalAdd = getTotalSelectedPoints();

  if (!studentId) {
    box.innerHTML = `
      <div class="p-4 text-center space-y-1.5">
        <div class="inline-flex p-2.5 rounded-xl bg-gradient-to-br from-indigo-50 to-sky-50 text-indigo-600 border border-indigo-100">
          <i data-lucide="user-check" class="w-4 h-4"></i>
        </div>
        <p class="text-xs font-semibold text-slate-700">Belum ada siswa dipilih</p>
        <p class="text-[11px] text-slate-500 leading-snug">
          Pilih tingkat, kelas, dan nama siswa pada formulir di atas untuk melihat akumulasi poin secara langsung.
        </p>
      </div>
    `;
    if (window.lucide && typeof window.lucide.createIcons === 'function') window.lucide.createIcons();
    return;
  }

  const stu = findStudent(studentId);
  if (!stu) return;
  const clsName = findClass(stu.classId)?.name || '—';
  const stuNameNorm = String(stu.name || '').trim().toLowerCase();
  const clsNameNorm = String(clsName || '').trim().toLowerCase();
  const activeRecs = getMergedDisciplineRecords().filter((r) =>
    !r.isCompleted &&
    (r.studentId === stu.id ||
      (String(r.studentName || '').trim().toLowerCase() === stuNameNorm &&
        String(r.className || '').trim().toLowerCase() === clsNameNorm))
  );
  const currentPts = activeRecs.reduce((sum, r) => sum + (Number(r.points) || 0), 0);
  const projectedPts = currentPts + totalAdd;
  const g = getPointGuidance(projectedPts);
  const barGrad = projectedPts > 75
    ? 'from-rose-500 to-red-600'
    : (projectedPts > 40 ? 'from-amber-500 to-orange-600' : (projectedPts > 15 ? 'from-sky-500 to-indigo-600' : 'from-emerald-500 to-teal-500'));
  const pct = Math.min(100, Math.max(8, projectedPts));

  box.innerHTML = `
    <div class="p-3.5 space-y-3">
      <div>
        <div class="text-sm font-bold text-slate-900">${escDisc(stu.name)}</div>
        <div class="text-xs text-slate-500 mt-0.5 flex flex-wrap items-center gap-1.5">
          <span class="font-semibold text-indigo-700">${escDisc(clsName)}</span>
          <span aria-hidden="true">&middot;</span>
          <span class="font-mono tabular-nums">NIS ${escDisc(stu.nis || '—')}</span>
          <span aria-hidden="true">&middot;</span>
          <span class="font-mono tabular-nums">${activeRecs.length} kasus aktif</span>
        </div>
      </div>

      <div class="grid grid-cols-3 gap-1.5">
        <div class="bg-sky-50/80 border border-sky-200/80 rounded-xl p-2 text-center">
          <div class="text-[11px] font-semibold text-sky-800">Saat Ini</div>
          <div class="text-base font-bold text-slate-900 font-mono tabular-nums">${currentPts}</div>
        </div>
        <div class="bg-amber-50/80 border border-amber-200/80 rounded-xl p-2 text-center">
          <div class="text-[11px] font-semibold text-amber-800">Tambahan</div>
          <div class="text-base font-bold text-amber-700 font-mono tabular-nums">+${totalAdd}</div>
        </div>
        <div class="bg-rose-50/90 border border-rose-200/90 rounded-xl p-2 text-center">
          <div class="text-[11px] font-semibold text-rose-800">Proyeksi</div>
          <div class="text-base font-bold text-rose-700 font-mono tabular-nums">${projectedPts}</div>
        </div>
      </div>

      <div class="space-y-1">
        <div class="flex items-center justify-between text-xs">
          <span class="text-slate-600 font-medium">Status Pembinaan</span>
          <span class="font-bold ${g.textClass}">${escDisc(g.label)}</span>
        </div>
        <div class="h-1.5 w-full rounded-full bg-slate-100 overflow-hidden">
          <div class="h-full rounded-full bg-gradient-to-r ${barGrad} cbt-bar-grow" style="width: ${pct}%"></div>
        </div>
        <div class="flex justify-between text-[10px] font-mono tabular-nums text-slate-400">
          <span>0 pt</span>
          <span>15 pt</span>
          <span>40 pt</span>
          <span>75+ pt</span>
        </div>
      </div>
    </div>
  `;
}

function renderCatatRecentFeed() {
  const box = document.getElementById('rec-recent-feed');
  if (!box) return;
  const recent = getMergedDisciplineRecords()
    .sort((a, b) => String(b.date || '').localeCompare(String(a.date || '')) || String(b.createdAt || '').localeCompare(String(a.createdAt || '')))
    .slice(0, 5);
  if (recent.length === 0) {
    box.innerHTML = '<div class="p-4 text-center text-xs text-slate-500">Belum ada catatan pelanggaran siswa yang tersimpan.</div>';
    return;
  }
  box.innerHTML = '<div class="divide-y divide-slate-100">' + recent.map((item) => {
    const catTone = item.category === 'Berat' ? 'text-rose-700' : (item.category === 'Sedang' ? 'text-amber-700' : 'text-sky-700');
    return `
      <div class="px-3.5 py-2.5 hover:bg-amber-50/35 transition-colors space-y-0.5">
        <div class="flex items-start justify-between gap-2">
          <div class="min-w-0">
            <div class="text-xs font-bold text-slate-900 truncate">${escDisc(item.studentName)}</div>
            <div class="text-[11px] text-slate-500 flex flex-wrap items-center gap-1">
              <span class="font-medium text-indigo-700">${escDisc(item.className)}</span>
              <span aria-hidden="true">&middot;</span>
              <span class="font-mono tabular-nums">${escDisc(item.date)}</span>
              <span aria-hidden="true">&middot;</span>
              <span class="font-semibold ${catTone}">${escDisc(item.category)}</span>
            </div>
          </div>
          <span class="font-mono tabular-nums text-xs font-bold text-rose-700 whitespace-nowrap shrink-0">${item.isCompleted ? '0 pt' : '+' + (Number(item.points) || 0) + ' pt'}</span>
        </div>
        <div class="text-[11px] text-slate-600 line-clamp-1 leading-snug">${escDisc(item.violationName)}</div>
      </div>
    `;
  }).join('') + '</div>';
}

function updateRecFormSubmitAndPoints() {
  const gEl = document.getElementById('rec-grade');
  const cEl = document.getElementById('rec-class');
  const sEl = document.getElementById('rec-student');
  const ptsEl = document.getElementById('rec-points');
  const btnEl = document.getElementById('rec-submit-btn');
  const lblEl = document.getElementById('rec-submit-label');
  const sumEl = document.getElementById('rec-selected-summary');
  const resetBtn = document.getElementById('rec-reset-rules-btn');
  const tagsEl = document.getElementById('rec-selected-tags');

  const chosen = getSelectedRulesList();
  const totalPts = getTotalSelectedPoints();

  if (ptsEl) ptsEl.value = String(totalPts);

  if (sumEl) {
    sumEl.textContent = `${chosen.length} dipilih · +${totalPts} pt`;
    sumEl.className = 'px-2 py-0.5 text-xs font-semibold rounded-lg font-mono tabular-nums ' +
      (chosen.length > 0
        ? 'bg-gradient-to-r from-rose-600 to-orange-600 text-white shadow-2xs'
        : 'bg-slate-100 text-slate-600 border border-slate-200');
  }
  if (resetBtn) resetBtn.classList.toggle('hidden', chosen.length === 0);

  if (tagsEl) {
    if (chosen.length === 0) {
      tagsEl.classList.add('hidden');
      tagsEl.innerHTML = '';
    } else {
      tagsEl.classList.remove('hidden');
      tagsEl.innerHTML = '<span class="text-[11px] font-semibold text-slate-600 mr-0.5">Dipilih:</span>' +
        chosen.map((rule) => `
          <button type="button" data-rule-id="${escDisc(rule.id)}" onclick="toggleRuleSelection(this.dataset.ruleId)" title="Klik untuk membatalkan pilihan ini" class="inline-flex items-center gap-1 px-2 py-0.5 text-[11px] font-semibold text-rose-900 bg-rose-50 hover:bg-rose-100 border border-rose-200 rounded-md transition-colors cursor-pointer">
            <span class="truncate max-w-[200px]">${escDisc(rule.name)}</span>
            <span class="font-mono tabular-nums font-bold text-rose-700">+${Math.max(0, Number(rule.points) || 0)}</span>
            <i data-lucide="x" class="w-3 h-3 text-rose-500 shrink-0"></i>
          </button>
        `).join('');
      if (window.lucide && typeof window.lucide.createIcons === 'function') window.lucide.createIcons();
    }
  }

  if (lblEl) {
    lblEl.textContent = isRecSaving
      ? 'Menyimpan...'
      : (chosen.length > 1 ? `Simpan (${chosen.length} Pelanggaran)` : 'Simpan Pelanggaran');
  }
  if (btnEl) {
    btnEl.disabled = isRecSaving || !(gEl && gEl.value && cEl && cEl.value && sEl && sEl.value && chosen.length > 0);
  }
  renderCatatLivePreview();
}

function setRulePickerCategory(cat) {
  rulePickerCategory = cat;
  document.querySelectorAll('.rec-picker-cat-tab').forEach((btn) => {
    const active = btn.dataset.pickerCat === cat;
    let activeGrad = 'bg-gradient-to-r from-indigo-600 to-violet-600 text-white shadow-xs';
    if (cat === 'Ringan') activeGrad = 'bg-gradient-to-r from-sky-600 to-blue-600 text-white shadow-xs';
    else if (cat === 'Sedang') activeGrad = 'bg-gradient-to-r from-amber-500 to-orange-600 text-white shadow-xs';
    else if (cat === 'Berat') activeGrad = 'bg-gradient-to-r from-rose-600 to-red-600 text-white shadow-xs';
    btn.className = 'rec-picker-cat-tab px-2 py-0.5 text-[11px] font-semibold rounded-md transition-all whitespace-nowrap shrink-0 cursor-pointer ' +
      (active ? activeGrad : 'text-slate-600 hover:bg-slate-100');
  });
  renderRulePickerList();
}

function toggleRuleSelection(ruleId) {
  if (!ruleId) return;
  if (selectedRuleIds.includes(ruleId)) {
    selectedRuleIds = selectedRuleIds.filter((id) => id !== ruleId);
  } else {
    selectedRuleIds = [...selectedRuleIds, ruleId];
  }
  renderRulePickerList();
  updateRecFormSubmitAndPoints();
}

function resetSelectedRuleIds() {
  selectedRuleIds = [];
  renderRulePickerList();
  updateRecFormSubmitAndPoints();
}

function renderRulePickerList() {
  const container = document.getElementById('rec-rule-picker-list');
  if (!container) return;
  if (DISC_RULES.length === 0) {
    container.className = 'p-5 text-center text-xs text-slate-500';
    container.innerHTML = 'Belum ada daftar jenis pelanggaran. Tambahkan terlebih dahulu di menu Kategori Pelanggaran.';
    return;
  }
  const q = String(document.getElementById('rec-rule-search')?.value || '').trim().toLowerCase();
  const list = DISC_RULES.filter((rule) => {
    const matchCat = rulePickerCategory === 'ALL' || rule.category === rulePickerCategory;
    const matchSearch = !q ||
      String(rule.name || '').toLowerCase().includes(q) ||
      String(rule.code || '').toLowerCase().includes(q) ||
      String(rule.category || '').toLowerCase().includes(q);
    return matchCat && matchSearch;
  });

  if (list.length === 0) {
    container.className = 'p-5 text-center text-xs text-slate-500';
    container.innerHTML = 'Tidak ada jenis pelanggaran yang cocok dengan pencarian/kategori ini.';
    return;
  }

  container.className = 'max-h-60 overflow-y-auto p-2.5 grid grid-cols-1 md:grid-cols-2 gap-2 bg-slate-50/40';
  container.innerHTML = list.map((rule) => {
    const checked = selectedRuleIds.includes(rule.id);
    const isBerat = rule.category === 'Berat';
    const isSedang = rule.category === 'Sedang';
    const boxCls = isBerat
      ? (checked ? 'bg-gradient-to-br from-rose-100/90 via-rose-50 to-red-100/70 border-rose-500 ring-2 ring-rose-300/80 shadow-xs' : 'bg-gradient-to-br from-rose-50/60 via-white to-red-50/40 border-rose-200/80 hover:border-rose-400')
      : (isSedang
        ? (checked ? 'bg-gradient-to-br from-amber-100/90 via-amber-50 to-orange-100/70 border-amber-500 ring-2 ring-amber-300/80 shadow-xs' : 'bg-gradient-to-br from-amber-50/60 via-white to-orange-50/40 border-amber-200/80 hover:border-amber-400')
        : (checked ? 'bg-gradient-to-br from-sky-100/90 via-sky-50 to-blue-100/70 border-sky-500 ring-2 ring-sky-300/80 shadow-xs' : 'bg-gradient-to-br from-sky-50/60 via-white to-blue-50/40 border-sky-200/80 hover:border-sky-400'));
    const catCls = isBerat ? 'text-rose-700' : (isSedang ? 'text-amber-700' : 'text-sky-700');
    const accentCls = isBerat ? 'text-rose-600 accent-rose-600 focus:ring-rose-500' : (isSedang ? 'text-amber-600 accent-amber-600 focus:ring-amber-500' : 'text-sky-600 accent-sky-600 focus:ring-sky-500');
    const idAttr = escDisc(rule.id);
    return `
      <label class="flex items-start gap-2 p-2.5 rounded-xl border transition-all duration-150 cursor-pointer select-none ${boxCls}">
        <input type="checkbox" data-rule-id="${idAttr}" ${checked ? 'checked' : ''} onchange="toggleRuleSelection(this.dataset.ruleId)" class="mt-0.5 h-4 w-4 rounded border-slate-300 cursor-pointer shrink-0 ${accentCls}">
        <div class="min-w-0 flex-1">
          <div class="flex flex-wrap items-center gap-1.5 text-[11px]">
            ${rule.code ? `<span class="font-mono font-semibold text-slate-500">${escDisc(rule.code)}</span><span class="text-slate-300" aria-hidden="true">&middot;</span>` : ''}
            <span class="font-bold ${catCls}">${escDisc(rule.category)}</span>
          </div>
          <div class="text-xs font-semibold text-slate-900 leading-snug">${escDisc(rule.name)}</div>
        </div>
        <span class="font-mono tabular-nums text-xs font-extrabold whitespace-nowrap shrink-0 ${catCls}">+${Math.max(0, Number(rule.points) || 0)} pt</span>
      </label>
    `;
  }).join('');
}

(function initRecSelects() {
  const gEl = document.getElementById('rec-grade');
  const cEl = document.getElementById('rec-class');
  const sEl = document.getElementById('rec-student');
  if (!gEl || !cEl || !sEl) return;

  const fillS = () => {
    const cid = cEl.value;
    if (!cid) {
      sEl.innerHTML = '<option value="">-- Pilih Kelas Dulu --</option>';
      sEl.disabled = true;
      updateRecFormSubmitAndPoints();
      return;
    }
    const list = DISC_STUDENTS.filter((s) => s.classId === cid && s.status === 'Aktif');
    if (list.length === 0) {
      sEl.innerHTML = '<option value="">Belum ada siswa aktif di kelas ini</option>';
      sEl.disabled = true;
    } else {
      sEl.innerHTML = '<option value="">-- Pilih Siswa --</option>' +
        list.map((s) => `<option value="${escDisc(s.id)}">${escDisc(s.name)} (${escDisc(s.nis)})</option>`).join('');
      sEl.disabled = false;
    }
    updateRecFormSubmitAndPoints();
  };

  const fillC = () => {
    if (DISC_LOCK_CLASS && DISC_DEFAULT_CLASS_ID !== 'ALL' && DISC_DEFAULT_GRADE) {
      gEl.innerHTML = `<option value="${escDisc(DISC_DEFAULT_GRADE)}">${escDisc(DISC_DEFAULT_GRADE)}</option>`;
      gEl.value = DISC_DEFAULT_GRADE;
      gEl.disabled = true;
      const lockedCls = DISC_CLASSES.find((c) => c.id === DISC_DEFAULT_CLASS_ID);
      cEl.innerHTML = lockedCls
        ? `<option value="${escDisc(lockedCls.id)}">${escDisc(lockedCls.name)}</option>`
        : '';
      cEl.value = DISC_DEFAULT_CLASS_ID;
      cEl.disabled = true;
      fillS();
      return;
    }
    const gl = gEl.value;
    if (!gl) {
      cEl.innerHTML = '<option value="">-- Pilih Kelas Tingkat Dulu --</option>';
      cEl.disabled = true;
      fillS();
      return;
    }
    const list = DISC_CLASSES.filter((c) => (String(c.gradeLevel || '').trim() || 'Lainnya') === gl);
    if (list.length === 0) {
      cEl.innerHTML = '<option value="">Belum ada kelas</option>';
      cEl.disabled = true;
    } else {
      cEl.innerHTML = '<option value="">-- Pilih Kelas --</option>' +
        list.map((c) => `<option value="${escDisc(c.id)}">${escDisc(c.name)}</option>`).join('');
      cEl.disabled = false;
    }
    cEl.value = '';
    fillS();
  };

  gEl.addEventListener('change', fillC);
  cEl.addEventListener('change', fillS);
  sEl.addEventListener('change', updateRecFormSubmitAndPoints);
  fillC();
  renderRulePickerList();
  updateRecFormSubmitAndPoints();
})();

document.getElementById('disc-rec-form')?.addEventListener('submit', async (ev) => {
  ev.preventDefault();
  if (isRecSaving) return;
  const errEl = document.getElementById('rec-form-error');
  const noteEl = document.getElementById('rec-form-notice');
  const gradeLevel = document.getElementById('rec-grade').value;
  const classId = document.getElementById('rec-class').value;
  const studentId = document.getElementById('rec-student').value;
  const chosenRules = getSelectedRulesList();
  if (!gradeLevel || !classId || !studentId || chosenRules.length === 0) {
    errEl.textContent = 'Pilih kelas tingkat, kelas, siswa, dan minimal 1 jenis pelanggaran terlebih dahulu.';
    errEl.classList.remove('hidden');
    return;
  }
  const cls = findClass(classId);
  const reporter = document.getElementById('rec-reporter').value.trim() || cls?.homeroomTeacher || 'Guru Piket';
  const totalPts = getTotalSelectedPoints();

  errEl.classList.add('hidden');
  noteEl.classList.add('hidden');
  isRecSaving = true;
  updateRecFormSubmitAndPoints();

  const recDateVal = document.getElementById('rec-date').value;
  const descVal = document.getElementById('rec-desc').value;
  try {
    const res = await SKSD.post('discipline_record_create', {
      date: recDateVal,
      classId,
      studentId,
      ruleIds: chosenRules.map((r) => r.id),
      description: descVal,
      reportedBy: reporter,
    });
    const createdIds = Array.isArray(res?.ids) ? res.ids : [res?.id || ('disc-' + Date.now())];
    const newEntries = chosenRules.map((rule, idx) => ({
      id: String(createdIds[idx] || ('disc-' + Date.now() + '-' + idx)),
      date: recDateVal,
      classId,
      studentId,
      ruleId: rule.id,
      violationName: rule.name,
      category: rule.category,
      points: Math.max(0, Math.round(Number(rule.points) || 0)),
      description: descVal,
      reportedBy: reporter,
      followUpStatus: 'Belum Ditindak',
      followUpAction: '',
      followUpDate: '',
      followUpBy: '',
      followUpAttachments: [],
      createdAt: new Date().toISOString(),
    }));
    DISC_RECORDS.unshift(...newEntries);
    const sEl = document.getElementById('rec-student');
    if (sEl) sEl.value = '';
    const dEl = document.getElementById('rec-desc');
    if (dEl) dEl.value = '';
    selectedRuleIds = [];
    renderRulePickerList();
    updateSummaryStrip();
    renderCatatLivePreview();
    renderCatatRecentFeed();

    const msg = chosenRules.length > 1
      ? `Berhasil menyimpan ${chosenRules.length} catatan pelanggaran siswa (+${totalPts} point kedisiplinan).`
      : `Catatan pelanggaran (+${totalPts} point) berhasil disimpan.`;
    noteEl.innerHTML = `<span class="inline-flex items-center gap-2"><i data-lucide="check-circle-2" class="w-4 h-4 text-emerald-600 shrink-0"></i><span>${escDisc(msg)}</span></span><a href="index.php?menu=kedisiplinan-harian" class="font-semibold text-emerald-900 underline whitespace-nowrap shrink-0">Lihat di Rekap Harian &rarr;</a>`;
    noteEl.classList.remove('hidden');
    if (window.lucide && typeof window.lucide.createIcons === 'function') window.lucide.createIcons();
    SKSD.toast(msg, 'success');
  } catch (err) {
    errEl.textContent = err.message || 'Gagal menyimpan catatan pelanggaran.';
    errEl.classList.remove('hidden');
  } finally {
    isRecSaving = false;
    updateRecFormSubmitAndPoints();
  }
});

/* === KATEGORI PELANGGARAN === */
function setRuleCategoryFilter(cat) {
  ruleCategoryFilter = cat;
  const activeGrads = {
    ALL: 'from-fuchsia-600 to-rose-600',
    Ringan: 'from-sky-500 to-blue-600',
    Sedang: 'from-amber-500 to-orange-600',
    Berat: 'from-rose-500 to-red-600',
  };
  const hoverClrs = {
    ALL: 'hover:text-fuchsia-700',
    Ringan: 'hover:text-sky-700',
    Sedang: 'hover:text-amber-700',
    Berat: 'hover:text-rose-700',
  };
  document.querySelectorAll('.rule-cat-tab').forEach((btn) => {
    const key = btn.dataset.ruleCat || 'ALL';
    const active = key === cat;
    btn.className = 'rule-cat-tab px-2.5 py-1 text-xs font-semibold rounded-lg transition-all cursor-pointer whitespace-nowrap shrink-0 ' +
      (active
        ? `bg-gradient-to-r ${activeGrads[key] || activeGrads.ALL} text-white shadow-xs`
        : `text-slate-600 hover:bg-white/75 ${hoverClrs[key] || hoverClrs.ALL}`);
  });
  const cardRingMap = {
    Ringan: 'ring-2 ring-sky-500 border-sky-400 shadow-sm',
    Sedang: 'ring-2 ring-amber-500 border-amber-400 shadow-sm',
    Berat: 'ring-2 ring-rose-500 border-rose-400 shadow-sm',
  };
  const cardBaseMap = {
    Ringan: 'from-sky-50 via-blue-50/55 to-white border-sky-200/90',
    Sedang: 'from-amber-50 via-orange-50/55 to-white border-amber-200/90',
    Berat: 'from-rose-50 via-red-50/55 to-white border-rose-200/90',
  };
  document.querySelectorAll('.rule-cat-card').forEach((card) => {
    const key = card.dataset.ruleCard;
    const isActive = key === cat;
    card.setAttribute('aria-pressed', isActive ? 'true' : 'false');
    card.className = `rule-cat-card text-left bg-gradient-to-br ${cardBaseMap[key] || ''} border rounded-2xl overflow-hidden transition-all cursor-pointer hover:shadow-sm ` +
      (isActive ? (cardRingMap[key] || '') : 'shadow-2xs');
  });
  renderRulesTable();
}

function toggleRuleCategoryCard(cat) {
  setRuleCategoryFilter(ruleCategoryFilter === cat ? 'ALL' : cat);
}

function setRuleSearch(val) {
  ruleSearchQuery = String(val || '');
  const clearBtn = document.getElementById('rule-search-clear');
  if (clearBtn) clearBtn.classList.toggle('hidden', !ruleSearchQuery.trim());
  renderRulesTable();
}

function clearRuleSearch() {
  const input = document.getElementById('rule-search-input');
  if (input) input.value = '';
  setRuleSearch('');
}

function openInlineRuleForm(ruleId = '') {
  const form = document.getElementById('inline-rule-form');
  if (!form) return;
  const item = ruleId ? DISC_RULES.find((r) => r.id === ruleId) : null;
  document.getElementById('rule-id').value = item ? item.id : '';
  document.getElementById('rule-code').value = item ? item.code : `P-${String(DISC_RULES.length + 1).padStart(2, '0')}`;
  document.getElementById('rule-name').value = item ? item.name : '';
  document.getElementById('rule-cat').value = item ? item.category : 'Ringan';
  document.getElementById('rule-pts').value = item ? item.points : 5;
  document.getElementById('rule-guide').value = item ? item.sanctionGuide : '';
  document.getElementById('inline-rule-form-title').textContent = item
    ? 'Edit Kategori & Aturan Pelanggaran'
    : 'Tambah Kategori & Aturan Pelanggaran Baru';
  form.classList.remove('hidden');
  form.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
}

function closeInlineRuleForm() {
  document.getElementById('inline-rule-form')?.classList.add('hidden');
}

document.getElementById('inline-rule-form')?.addEventListener('submit', async (ev) => {
  ev.preventDefault();
  const id = document.getElementById('rule-id').value;
  const btn = document.getElementById('rule-submit-btn');
  btn.disabled = true;
  btn.textContent = 'Menyimpan...';
  try {
    await SKSD.post(id ? 'discipline_rule_update' : 'discipline_rule_create', {
      id,
      code: document.getElementById('rule-code').value.trim(),
      name: document.getElementById('rule-name').value.trim(),
      category: document.getElementById('rule-cat').value,
      points: Number(document.getElementById('rule-pts').value) || 0,
      sanctionGuide: document.getElementById('rule-guide').value.trim(),
    });
    SKSD.toast(id ? 'Aturan pelanggaran berhasil diperbarui.' : 'Aturan pelanggaran baru ditambahkan.', 'success');
    SKSD.reloadWithMenu('kedisiplinan-kategori');
  } catch (err) {
    SKSD.toast(err.message || 'Gagal menyimpan aturan pelanggaran.', 'error');
    btn.disabled = false;
    btn.textContent = 'Simpan Aturan';
  }
});

function setConfirmDeleteRule(id) {
  confirmDeleteRuleId = id;
  renderRulesTable();
}

async function handleDeleteRule(id, btn) {
  if (btn) { btn.disabled = true; btn.textContent = 'Menghapus...'; }
  try {
    await SKSD.post('discipline_rule_delete', { id });
    SKSD.toast('Aturan pelanggaran berhasil dihapus.', 'success');
    SKSD.reloadWithMenu('kedisiplinan-kategori');
  } catch (err) {
    SKSD.toast(err.message || 'Gagal menghapus aturan pelanggaran.', 'error');
    confirmDeleteRuleId = null;
    renderRulesTable();
  }
}

function showRuleImportNotice(message, tone = 'success') {
  const box = document.getElementById('rule-import-notice');
  const txt = document.getElementById('rule-import-notice-text');
  if (!box || !txt) return;
  box.className = 'mx-4 mt-3 rounded-xl border px-3.5 py-2.5 text-xs font-medium flex items-center justify-between gap-3 ' +
    (tone === 'warning'
      ? 'bg-amber-50 border-amber-200 text-amber-900'
      : 'bg-emerald-50 border-emerald-200 text-emerald-900');
  txt.textContent = message;
  box.classList.remove('hidden');
  if (window.lucide && typeof window.lucide.createIcons === 'function') window.lucide.createIcons();
}

function downloadRuleTemplate() {
  const nextNum = DISC_RULES.length + 1;
  const rows = [
    [`P-${String(nextNum).padStart(2, '0')}`, 'Ringan', 'Terlambat masuk kelas lebih dari 10 menit', 5, 'Teguran lisan & catatan guru piket'],
    [`P-${String(nextNum + 1).padStart(2, '0')}`, 'Sedang', 'Tidak mengikuti upacara bendera tanpa keterangan', 15, 'Pembinaan wali kelas & surat pernyataan'],
    [`P-${String(nextNum + 2).padStart(2, '0')}`, 'Berat', 'Merusak fasilitas atau inventaris sekolah dengan sengaja', 40, 'Pemanggilan orang tua & penggantian kerusakan'],
  ];
  SKSD.exportExcelXlsx(
    'template-kategori-pelanggaran.xlsx',
    'Template Kategori Pelanggaran',
    ['Kode', 'Kategori', 'Jenis Pelanggaran', 'Bobot Point', 'Pedoman Tindak Lanjut'],
    rows,
    [10, 14, 46, 14, 44]
  );
  SKSD.toast('Template Excel kategori pelanggaran berhasil diunduh.', 'success');
}

async function handleImportRulesExcel(input) {
  const file = input?.files?.[0];
  if (input) input.value = '';
  if (!file) return;

  const ext = (file.name.split('.').pop() || '').toLowerCase();
  if (!['xlsx', 'xls', 'csv'].includes(ext)) {
    showRuleImportNotice('Format file harus berupa Excel (.xlsx, .xls) atau CSV (.csv).', 'warning');
    return;
  }
  if (file.size > 5 * 1024 * 1024) {
    showRuleImportNotice('Ukuran file maksimal 5 MB.', 'warning');
    return;
  }

  const label = document.getElementById('rule-excel-label');
  const labelText = document.getElementById('rule-excel-label-text');
  if (label) label.classList.add('opacity-60', 'pointer-events-none');
  if (labelText) labelText.textContent = 'Mengimpor...';

  try {
    const rows = await SKSD.readSpreadsheetRows(file);
    const norm = (v) => String(v ?? '').trim().toLowerCase().replace(/\s+/g, ' ');
    let headerIdx = -1;
    let colCode = -1, colCategory = -1, colName = -1, colPoints = -1, colSanction = -1;

    const scanLimit = Math.min(rows.length, 15);
    for (let i = 0; i < scanLimit; i++) {
      const row = rows[i];
      if (!Array.isArray(row)) continue;
      const headers = row.map(norm);
      const nameIdx = headers.findIndex((h) =>
        h === 'jenis pelanggaran' ||
        h === 'nama pelanggaran' ||
        h === 'pelanggaran' ||
        h === 'nama aturan' ||
        h === 'aturan' ||
        h === 'uraian pelanggaran' ||
        h === 'name'
      );
      if (nameIdx !== -1) {
        headerIdx = i;
        colName = nameIdx;
        colCode = headers.findIndex((h) => h === 'kode' || h === 'kode aturan' || h === 'kode pelanggaran' || h === 'code');
        colCategory = headers.findIndex((h) => h === 'kategori' || h === 'kategori pelanggaran' || h === 'tingkat' || h === 'level' || h === 'category');
        colPoints = headers.findIndex((h) => h === 'bobot point' || h === 'bobot poin' || h === 'poin' || h === 'point' || h === 'bobot' || h === 'skor' || h === 'nilai poin' || h === 'points');
        colSanction = headers.findIndex((h) => h === 'pedoman tindak lanjut' || h === 'pedoman sanksi' || h === 'tindak lanjut' || h === 'sanksi' || h === 'pedoman' || h === 'keterangan' || h === 'sanction');
        break;
      }
    }

    if (headerIdx === -1 || colName === -1) {
      showRuleImportNotice('Header kolom tidak dikenali. Pastikan file Excel memiliki kolom "Jenis Pelanggaran" (atau "Nama Pelanggaran"). Gunakan Template Excel sebagai acuan.', 'warning');
      return;
    }

    const records = [];
    let skippedCount = 0;
    for (let i = headerIdx + 1; i < rows.length; i++) {
      const row = rows[i];
      if (!Array.isArray(row)) continue;
      const rawName = String(row[colName] ?? '').trim();
      const rawCode = colCode !== -1 ? String(row[colCode] ?? '').trim() : '';
      const rawCat = colCategory !== -1 ? norm(row[colCategory]) : '';
      const rawPointsVal = colPoints !== -1 ? row[colPoints] : '';
      const rawSanction = colSanction !== -1 ? String(row[colSanction] ?? '').trim() : '';

      if (!rawName && !rawCode && !rawCat && !String(rawPointsVal ?? '').trim()) continue;
      if (!rawName) { skippedCount++; continue; }

      const parsedCategory = rawCat.includes('berat') ? 'Berat' : (rawCat.includes('sedang') ? 'Sedang' : 'Ringan');
      const numericPoints = Number(String(rawPointsVal ?? '').replace(/[^\d.-]/g, ''));
      const defaultPoints = parsedCategory === 'Berat' ? 30 : (parsedCategory === 'Sedang' ? 15 : 5);
      const parsedPoints = String(rawPointsVal ?? '').trim() !== '' && Number.isFinite(numericPoints)
        ? Math.max(0, Math.round(numericPoints))
        : defaultPoints;

      records.push({
        code: rawCode,
        name: rawName,
        category: parsedCategory,
        points: parsedPoints,
        sanctionGuide: rawSanction || 'Teguran dan pembinaan wali kelas',
      });
    }

    if (records.length === 0) {
      showRuleImportNotice(
        `Tidak ditemukan baris data kategori pelanggaran yang valid pada file "${file.name}"${skippedCount > 0 ? ` (${skippedCount} baris dilewati karena Nama/Jenis Pelanggaran kosong)` : ''}.`,
        'warning'
      );
      return;
    }

    const res = await SKSD.post('discipline_rules_bulk', { records });
    SKSD.toast(`Berhasil mengimpor ${res.total || records.length} kategori pelanggaran.`, 'success');
    setTimeout(() => SKSD.reloadWithMenu('kedisiplinan-kategori'), 350);
  } catch (err) {
    showRuleImportNotice(err.message || 'Gagal membaca file Excel. Pastikan format file .xlsx, .xls, atau .csv valid.', 'warning');
  } finally {
    if (label) label.classList.remove('opacity-60', 'pointer-events-none');
    if (labelText) labelText.textContent = 'Impor Excel';
  }
}

function showRecImportNotice(message, tone = 'success', showLink = false) {
  const box = document.getElementById('rec-import-notice');
  const txt = document.getElementById('rec-import-notice-text');
  const link = document.getElementById('rec-import-notice-link');
  if (!box || !txt) return;
  box.className = 'rounded-xl border px-3 py-2.5 text-xs font-medium flex flex-wrap items-center justify-between gap-2 ' +
    (tone === 'warning'
      ? 'bg-amber-50 border-amber-200 text-amber-900'
      : 'bg-emerald-50 border-emerald-200 text-emerald-900');
  txt.textContent = message;
  if (link) link.classList.toggle('hidden', !showLink);
  box.classList.remove('hidden');
  if (window.lucide && typeof window.lucide.createIcons === 'function') window.lucide.createIcons();
}

function parseExcelDateToIso(raw) {
  if (raw instanceof Date && Number.isFinite(raw.getTime())) {
    const y = raw.getFullYear();
    const m = String(raw.getMonth() + 1).padStart(2, '0');
    const d = String(raw.getDate()).padStart(2, '0');
    return `${y}-${m}-${d}`;
  }
  if (typeof raw === 'number' && Number.isFinite(raw) && raw > 20000 && raw < 80000) {
    const utcMs = Math.round((raw - 25569) * 86400 * 1000);
    const dt = new Date(utcMs);
    const y = dt.getUTCFullYear();
    const m = String(dt.getUTCMonth() + 1).padStart(2, '0');
    const d = String(dt.getUTCDate()).padStart(2, '0');
    return `${y}-${m}-${d}`;
  }
  const str = String(raw ?? '').trim();
  if (!str) return DISC_TODAY;
  const isoMatch = str.match(/^(\d{4})[\/\-](\d{1,2})[\/\-](\d{1,2})/);
  if (isoMatch) return `${isoMatch[1]}-${isoMatch[2].padStart(2, '0')}-${isoMatch[3].padStart(2, '0')}`;
  const idMatch = str.match(/^(\d{1,2})[\/\-](\d{1,2})[\/\-](\d{4})/);
  if (idMatch) return `${idMatch[3]}-${idMatch[2].padStart(2, '0')}-${idMatch[1].padStart(2, '0')}`;
  return DISC_TODAY;
}

function downloadRecordTemplate() {
  const s1 = DISC_STUDENTS[0] || null;
  const c1 = s1 ? DISC_CLASSES.find((c) => c.id === s1.classId) : (DISC_CLASSES[0] || null);
  const s2 = DISC_STUDENTS[1] || s1;
  const c2 = s2 ? DISC_CLASSES.find((c) => c.id === s2.classId) : (DISC_CLASSES[0] || null);
  const r1 = DISC_RULES[0] || null;
  const r2 = DISC_RULES[1] || r1;
  const todayVal = DISC_TODAY;

  const rows = [
    [
      todayVal,
      c1 ? c1.name : '7A',
      s1 && s1.nis ? s1.nis : '',
      s1 ? s1.name : 'Contoh Nama Siswa',
      r1 ? r1.code : 'P-01',
      r1 ? r1.name : 'Terlambat masuk kelas lebih dari 10 menit',
      r1 ? r1.category : 'Ringan',
      r1 ? r1.points : 5,
      'Datang terlambat saat jam pertama',
      (c1 && c1.homeroomTeacher) ? c1.homeroomTeacher : 'Guru Piket',
      'Belum Ditindak',
      '',
    ],
    [
      todayVal,
      c2 ? c2.name : '7A',
      s2 && s2.nis ? s2.nis : '',
      s2 ? s2.name : 'Contoh Nama Siswa 2',
      r2 ? r2.code : 'P-02',
      r2 ? r2.name : 'Atribut seragam tidak lengkap',
      r2 ? r2.category : 'Ringan',
      r2 ? r2.points : 5,
      'Tidak memakai dasi saat upacara',
      (c2 && c2.homeroomTeacher) ? c2.homeroomTeacher : 'Guru Piket',
      'Dalam Pembinaan',
      'Teguran lisan dan pencatatan di buku piket',
    ],
  ];
  SKSD.exportExcelXlsx(
    'template-catat-pelanggaran-siswa.xlsx',
    'Template Catat Pelanggaran',
    ['Tanggal', 'Kelas', 'NIS', 'Nama Siswa', 'Kode Pelanggaran', 'Jenis Pelanggaran', 'Kategori', 'Poin', 'Keterangan', 'Pelapor', 'Status Tindak Lanjut', 'Tindak Lanjut'],
    rows,
    [13, 12, 13, 26, 16, 38, 12, 8, 32, 22, 20, 34]
  );
  SKSD.toast('Template Excel catat pelanggaran siswa berhasil diunduh.', 'success');
}

async function handleImportRecordsExcel(input) {
  const file = input?.files?.[0];
  if (input) input.value = '';
  if (!file) return;

  const ext = (file.name.split('.').pop() || '').toLowerCase();
  if (!['xlsx', 'xls', 'csv'].includes(ext)) {
    showRecImportNotice('Format file harus berupa Excel (.xlsx, .xls) atau CSV (.csv).', 'warning', false);
    return;
  }
  if (file.size > 5 * 1024 * 1024) {
    showRecImportNotice('Ukuran file maksimal 5 MB.', 'warning', false);
    return;
  }

  const label = document.getElementById('rec-excel-label');
  const labelText = document.getElementById('rec-excel-label-text');
  if (label) label.classList.add('opacity-60', 'pointer-events-none');
  if (labelText) labelText.textContent = 'Mengimpor...';

  try {
    const rows = await SKSD.readSpreadsheetRows(file);
    const norm = (v) => String(v ?? '').trim().toLowerCase().replace(/\s+/g, ' ');
    let headerIdx = -1;
    let colDate = -1, colClass = -1, colNis = -1, colStudent = -1, colRuleCode = -1, colViolation = -1;
    let colCategory = -1, colPoints = -1, colDesc = -1, colReporter = -1, colStatus = -1, colAction = -1;

    const scanLimit = Math.min(rows.length, 15);
    for (let i = 0; i < scanLimit; i++) {
      const row = rows[i];
      if (!Array.isArray(row)) continue;
      const headers = row.map(norm);

      const sIdx = headers.findIndex((h) =>
        h === 'nama siswa' || h === 'siswa' || h === 'nama peserta didik' || h === 'peserta didik' || h === 'nama' || h === 'student' || h === 'student name'
      );
      const nisIdx = headers.findIndex((h) => h === 'nis' || h === 'nisn' || h === 'nis / nisn');
      const vIdx = headers.findIndex((h) =>
        h === 'jenis pelanggaran' || h === 'nama pelanggaran' || h === 'pelanggaran' || h === 'uraian pelanggaran' || h === 'bentuk pelanggaran' || h === 'violation'
      );
      const rcIdx = headers.findIndex((h) =>
        h === 'kode pelanggaran' || h === 'kode aturan' || h === 'kode' || h === 'code'
      );

      if ((sIdx !== -1 || nisIdx !== -1) && (vIdx !== -1 || rcIdx !== -1)) {
        headerIdx = i;
        colStudent = sIdx;
        colNis = nisIdx;
        colViolation = vIdx;
        colRuleCode = rcIdx;
        colDate = headers.findIndex((h) => h === 'tanggal' || h === 'tgl' || h === 'tanggal kejadian' || h === 'date');
        colClass = headers.findIndex((h) => h === 'kelas' || h === 'nama kelas' || h === 'rombel' || h === 'class');
        colCategory = headers.findIndex((h) => h === 'kategori' || h === 'kategori pelanggaran' || h === 'tingkat' || h === 'category');
        colPoints = headers.findIndex((h) => h === 'poin' || h === 'point' || h === 'bobot poin' || h === 'bobot point' || h === 'bobot' || h === 'skor' || h === 'nilai poin' || h === 'points');
        colDesc = headers.findIndex((h) => h === 'keterangan' || h === 'kronologi' || h === 'deskripsi' || h === 'catatan' || h === 'uraian' || h === 'description');
        colReporter = headers.findIndex((h) => h === 'pelapor' || h === 'dicatat oleh' || h === 'pencatat' || h === 'guru' || h === 'petugas' || h === 'reported by');
        colStatus = headers.findIndex((h) => h === 'status tindak lanjut' || h === 'status' || h === 'follow up status');
        colAction = headers.findIndex((h) => h === 'tindak lanjut' || h === 'tindakan' || h === 'pembinaan' || h === 'sanksi' || h === 'follow up');
        break;
      }
    }

    if (headerIdx === -1) {
      showRecImportNotice('Header kolom tidak dikenali. Pastikan file Excel memiliki kolom "Nama Siswa" (atau "NIS") dan "Jenis Pelanggaran" (atau "Kode Pelanggaran"). Gunakan Template Excel sebagai acuan.', 'warning', false);
      return;
    }

    const records = [];
    let emptyKeySkipped = 0;
    for (let i = headerIdx + 1; i < rows.length; i++) {
      const row = rows[i];
      if (!Array.isArray(row)) continue;

      const rawStudentName = colStudent !== -1 ? String(row[colStudent] ?? '').trim() : '';
      const rawNis = colNis !== -1 ? String(row[colNis] ?? '').trim() : '';
      const rawRuleCode = colRuleCode !== -1 ? String(row[colRuleCode] ?? '').trim() : '';
      const rawViolation = colViolation !== -1 ? String(row[colViolation] ?? '').trim() : '';
      const rawClass = colClass !== -1 ? String(row[colClass] ?? '').trim() : '';

      if (!rawStudentName && !rawNis && !rawRuleCode && !rawViolation && !rawClass) continue;
      if ((!rawStudentName && !rawNis) || (!rawViolation && !rawRuleCode)) { emptyKeySkipped++; continue; }

      const rawCat = colCategory !== -1 ? norm(row[colCategory]) : '';
      const parsedCategory = rawCat.includes('berat') ? 'Berat' : (rawCat.includes('sedang') ? 'Sedang' : (rawCat.includes('ringan') ? 'Ringan' : ''));
      const rawPointsVal = colPoints !== -1 ? row[colPoints] : '';
      const numericPts = Number(String(rawPointsVal ?? '').replace(/[^\d.-]/g, ''));
      const hasPts = String(rawPointsVal ?? '').trim() !== '' && Number.isFinite(numericPts);
      const rawStatus = colStatus !== -1 ? norm(row[colStatus]) : '';
      const parsedStatus = rawStatus.includes('selesai')
        ? 'Selesai'
        : (rawStatus.includes('pembinaan') || rawStatus.includes('proses') || rawStatus.includes('dalam') ? 'Dalam Pembinaan' : 'Belum Ditindak');

      records.push({
        date: colDate !== -1 ? parseExcelDateToIso(row[colDate]) : DISC_TODAY,
        className: rawClass,
        nis: rawNis,
        studentName: rawStudentName,
        ruleCode: rawRuleCode,
        violationName: rawViolation,
        category: parsedCategory || undefined,
        points: hasPts ? Math.max(0, Math.round(numericPts)) : undefined,
        description: colDesc !== -1 ? String(row[colDesc] ?? '').trim() : '',
        reportedBy: colReporter !== -1 ? String(row[colReporter] ?? '').trim() : '',
        followUpStatus: parsedStatus,
        followUpAction: colAction !== -1 ? String(row[colAction] ?? '').trim() : '',
      });
    }

    if (records.length === 0) {
      showRecImportNotice(
        `Tidak ditemukan baris catatan pelanggaran yang valid pada file "${file.name}"${emptyKeySkipped > 0 ? ` (${emptyKeySkipped} baris dilewati karena siswa/jenis pelanggaran kosong)` : ''}.`,
        'warning',
        false
      );
      return;
    }

    const res = await SKSD.post('discipline_records_bulk', { records });
    if (Array.isArray(res?.records) && res.records.length > 0) {
      DISC_RECORDS.unshift(...res.records);
      if (typeof updateSummaryStrip === 'function') updateSummaryStrip();
      if (typeof renderCatatLivePreview === 'function') renderCatatLivePreview();
      if (typeof renderCatatRecentFeed === 'function') renderCatatRecentFeed();
    }
    const totalSkipped = (Number(res?.skippedCount) || 0) + emptyKeySkipped;
    const reasons = Array.isArray(res?.skippedReasons) && res.skippedReasons.length > 0
      ? ' — ' + res.skippedReasons.join('; ')
      : '';
    showRecImportNotice(
      `Berhasil mengimpor ${res?.createdCount || records.length} catatan pelanggaran (+${res?.totalPoints || 0} poin)` +
        (totalSkipped > 0 ? `, ${totalSkipped} baris dilewati${reasons}` : '.'),
      totalSkipped > 0 ? 'warning' : 'success',
      true
    );
    SKSD.toast(`Berhasil mengimpor ${res?.createdCount || records.length} catatan pelanggaran.`, 'success');
  } catch (err) {
    showRecImportNotice(err.message || 'Gagal membaca file Excel. Pastikan format file .xlsx, .xls, atau .csv valid.', 'warning', false);
  } finally {
    if (label) label.classList.remove('opacity-60', 'pointer-events-none');
    if (labelText) labelText.textContent = 'Impor Excel';
  }
}

function toggleDeleteAllRulesBanner(show) {
  const b = document.getElementById('confirm-delete-all-rules-banner');
  if (b) b.classList.toggle('hidden', !show);
}

async function executeDeleteAllRules() {
  const btn = document.getElementById('btn-confirm-delete-all-rules');
  if (btn) btn.disabled = true;
  try {
    await SKSD.post('discipline_rules_delete_all', {});
    SKSD.toast('Semua kategori pelanggaran berhasil dihapus dan diarsipkan.', 'success');
    setTimeout(() => SKSD.reloadWithMenu('kedisiplinan-kategori'), 350);
  } catch (err) {
    SKSD.toast(err.message || 'Gagal menghapus semua kategori pelanggaran.', 'error');
    if (btn) btn.disabled = false;
  }
}

function renderRulesTable() {
  const tbody = document.getElementById('rules-tbody');
  if (!tbody) return;
  const q = String(ruleSearchQuery || '').trim().toLowerCase();
  const list = DISC_RULES.filter((r) => {
    const matchCat = ruleCategoryFilter === 'ALL' || r.category === ruleCategoryFilter;
    if (!matchCat) return false;
    if (!q) return true;
    return (
      String(r.code || '').toLowerCase().includes(q) ||
      String(r.name || '').toLowerCase().includes(q) ||
      String(r.category || '').toLowerCase().includes(q) ||
      String(r.sanctionGuide || '').toLowerCase().includes(q)
    );
  });
  const sub = document.getElementById('rules-subtitle');
  if (sub) {
    sub.innerHTML = `Menampilkan <span class="font-mono tabular-nums font-semibold text-fuchsia-800">${list.length}</span> dari <span class="font-mono tabular-nums font-semibold">${DISC_RULES.length}</span> aturan pelanggaran yang digunakan saat pencatatan.`;
  }
  const hasActionsCol = DISC_ROLE === 'guru';
  if (list.length === 0) {
    const emptyMsg = (q || ruleCategoryFilter !== 'ALL')
      ? 'Belum ada aturan kategori pelanggaran yang cocok dengan filter/pencarian.'
      : 'Belum ada aturan kategori pelanggaran.';
    tbody.innerHTML = `<tr><td colspan="${hasActionsCol ? 6 : 5}" class="py-10 text-center text-xs text-slate-500 bg-gradient-to-r from-fuchsia-50/35 via-slate-50/50 to-orange-50/35">${emptyMsg}</td></tr>`;
    return;
  }
  tbody.innerHTML = list.map((rule) => {
    const rowHover = rule.category === 'Berat'
      ? 'bg-rose-50/20 hover:bg-rose-50/60'
      : (rule.category === 'Sedang' ? 'bg-amber-50/20 hover:bg-amber-50/55' : 'hover:bg-sky-50/50');
    const codeBadge = rule.category === 'Berat'
      ? 'bg-rose-50 text-rose-800 border-rose-200'
      : (rule.category === 'Sedang' ? 'bg-amber-50 text-amber-800 border-amber-200' : 'bg-sky-50 text-sky-800 border-sky-200');
    const catBadge = rule.category === 'Berat'
      ? 'bg-gradient-to-r from-rose-500 to-red-600 text-white border-transparent shadow-2xs'
      : (rule.category === 'Sedang' ? 'bg-amber-100 text-amber-800 border-amber-200' : 'bg-sky-100 text-sky-800 border-sky-200');
    const catDot = rule.category === 'Berat'
      ? 'bg-amber-200'
      : (rule.category === 'Sedang' ? 'bg-amber-500' : 'bg-sky-500');
    const pointBadge = rule.category === 'Berat'
      ? 'bg-rose-100 text-rose-800 border-rose-200'
      : (rule.category === 'Sedang' ? 'bg-amber-100 text-amber-800 border-amber-200' : 'bg-indigo-50 text-indigo-800 border-indigo-200');
    const idAttr = escDisc(rule.id);
    return `
      <tr class="${rowHover} transition-colors">
        <td class="py-2 px-3 whitespace-nowrap">
          <span class="inline-flex px-2 py-0.5 rounded-md border font-mono tabular-nums text-[11px] font-bold ${codeBadge}">${escDisc(rule.code)}</span>
        </td>
        <td class="py-2 px-3 whitespace-nowrap">
          <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-md border text-[11px] font-bold ${catBadge}">
            <span class="w-1.5 h-1.5 rounded-full shrink-0 ${catDot}"></span>
            ${escDisc(rule.category)}
          </span>
        </td>
        <td class="py-2 px-3 font-semibold text-xs sm:text-[13px] text-slate-900">${escDisc(rule.name)}</td>
        <td class="py-2 px-3 text-right whitespace-nowrap">
          <span class="inline-flex px-2 py-0.5 rounded-lg border font-mono tabular-nums text-xs font-extrabold ${pointBadge}">+${Number(rule.points) || 0} pt</span>
        </td>
        <td class="py-2 px-3 text-xs text-slate-600">${escDisc(rule.sanctionGuide)}</td>
        ${hasActionsCol ? `
          <td class="py-2 px-3 text-right whitespace-nowrap">
            ${DISC_IS_ADMIN && confirmDeleteRuleId === rule.id ? `
              <div class="inline-flex items-center justify-end gap-1">
                <button type="button" onclick="handleDeleteRule('${idAttr}', this)" class="px-2 py-1 text-[11px] font-bold text-white bg-gradient-to-r from-rose-500 to-red-600 hover:from-rose-600 hover:to-red-700 disabled:opacity-50 rounded-md transition-colors cursor-pointer whitespace-nowrap">Ya, Hapus</button>
                <button type="button" onclick="setConfirmDeleteRule(null)" class="px-2 py-1 text-[11px] font-semibold text-slate-700 bg-slate-100 hover:bg-slate-200 rounded-md transition-colors cursor-pointer">Batal</button>
              </div>
            ` : `
              <div class="inline-flex items-center gap-1">
                <button type="button" onclick="openInlineRuleForm('${idAttr}')" title="Edit aturan" class="p-1.5 text-indigo-700 bg-indigo-50 hover:bg-indigo-600 hover:text-white border border-indigo-200/80 rounded-lg transition-all cursor-pointer"><i data-lucide="pencil" class="w-3.5 h-3.5"></i></button>
                ${DISC_IS_ADMIN ? `<button type="button" onclick="setConfirmDeleteRule('${idAttr}')" title="Hapus aturan" class="p-1.5 text-rose-700 bg-rose-50 hover:bg-rose-600 hover:text-white border border-rose-200/80 rounded-lg transition-all cursor-pointer"><i data-lucide="trash-2" class="w-3.5 h-3.5"></i></button>` : ''}
              </div>
            `}
          </td>
        ` : ''}
      </tr>
    `;
  }).join('');
  if (window.lucide && typeof window.lucide.createIcons === 'function') window.lucide.createIcons();
}

/* === REKAP PELANGGARAN (HARIAN / BULANAN / TAHUNAN + EXCEL) === */
function setPelCategoryFilter(cat) {
  pelCategoryFilter = cat;
  const activeMap = {
    ALL: DISC_SECTION === 'tahunan'
      ? 'bg-gradient-to-r from-rose-600 to-fuchsia-600 text-white shadow-xs'
      : (DISC_SECTION === 'bulanan'
        ? 'bg-gradient-to-r from-teal-600 to-cyan-600 text-white shadow-xs'
        : 'bg-gradient-to-r from-sky-600 to-indigo-600 text-white shadow-xs'),
    Ringan: 'bg-gradient-to-r from-cyan-500 to-sky-600 text-white shadow-xs',
    Sedang: 'bg-gradient-to-r from-amber-500 to-orange-500 text-white shadow-xs',
    Berat: 'bg-gradient-to-r from-rose-500 to-red-600 text-white shadow-xs',
  };
  document.querySelectorAll('.pel-cat-tab').forEach((btn) => {
    const k = btn.dataset.pelCat || 'ALL';
    const active = k === cat;
    btn.className = 'pel-cat-tab px-2.5 py-1 text-xs font-semibold rounded-lg transition-all whitespace-nowrap shrink-0 cursor-pointer ' +
      (active ? (activeMap[k] || activeMap.ALL) : 'text-slate-700 hover:bg-white/85 hover:text-slate-900');
  });
  renderPelanggaranSection(DISC_SECTION);
}

function handleDailySearch(val) {
  dailySearchQuery = String(val || '');
  const clr = document.getElementById('daily-clear-search');
  if (clr) clr.classList.toggle('hidden', dailySearchQuery.trim() === '');
  renderPelanggaranSection('harian');
}

function clearDailySearch() {
  dailySearchQuery = '';
  const inp = document.getElementById('daily-search');
  if (inp) inp.value = '';
  const clr = document.getElementById('daily-clear-search');
  if (clr) clr.classList.add('hidden');
  renderPelanggaranSection('harian');
}

function resetDailyFilters() {
  pelCategoryFilter = 'ALL';
  dailySearchQuery = '';
  const dateEl = document.getElementById('recap-daily-date');
  if (dateEl) dateEl.value = '';
  const inp = document.getElementById('daily-search');
  if (inp) inp.value = '';
  const clr = document.getElementById('daily-clear-search');
  if (clr) clr.classList.add('hidden');
  setPelCategoryFilter('ALL');
}

function handleMonthlySearch(val) {
  monthlySearchQuery = String(val || '');
  const clr = document.getElementById('monthly-clear-search');
  if (clr) clr.classList.toggle('hidden', monthlySearchQuery.trim() === '');
  renderPelanggaranSection('bulanan');
}

function clearMonthlySearch() {
  monthlySearchQuery = '';
  const inp = document.getElementById('monthly-search');
  if (inp) inp.value = '';
  const clr = document.getElementById('monthly-clear-search');
  if (clr) clr.classList.add('hidden');
  renderPelanggaranSection('bulanan');
}

function setMonthlyCurrentMonth() {
  const el = document.getElementById('recap-month');
  if (el) el.value = DISC_TODAY.slice(0, 7);
  renderPelanggaranSection('bulanan');
}

function resetMonthlyFilters() {
  pelCategoryFilter = 'ALL';
  monthlySearchQuery = '';
  const el = document.getElementById('recap-month');
  if (el) el.value = DISC_TODAY.slice(0, 7);
  const inp = document.getElementById('monthly-search');
  if (inp) inp.value = '';
  const clr = document.getElementById('monthly-clear-search');
  if (clr) clr.classList.add('hidden');
  setPelCategoryFilter('ALL');
}

function handleYearlySearch(val) {
  yearlySearchQuery = String(val || '');
  const clr = document.getElementById('yearly-clear-search');
  if (clr) clr.classList.toggle('hidden', yearlySearchQuery.trim() === '');
  renderPelanggaranSection('tahunan');
}

function clearYearlySearch() {
  yearlySearchQuery = '';
  const inp = document.getElementById('yearly-search');
  if (inp) inp.value = '';
  const clr = document.getElementById('yearly-clear-search');
  if (clr) clr.classList.add('hidden');
  renderPelanggaranSection('tahunan');
}

function resetYearlyFilters() {
  pelCategoryFilter = 'ALL';
  yearlySearchQuery = '';
  const yrEl = document.getElementById('recap-year');
  if (yrEl) yrEl.value = DISC_TODAY.slice(0, 4);
  const perEl = document.getElementById('recap-year-period');
  if (perEl) perEl.value = 'all';
  const inp = document.getElementById('yearly-search');
  if (inp) inp.value = '';
  const clr = document.getElementById('yearly-clear-search');
  if (clr) clr.classList.add('hidden');
  setPelCategoryFilter('ALL');
}

function setDailyDateToday() {
  const el = document.getElementById('recap-daily-date');
  if (el) el.value = DISC_TODAY;
  renderPelanggaranSection('harian');
}

function clearDailyDate() {
  const el = document.getElementById('recap-daily-date');
  if (el) el.value = '';
  renderPelanggaranSection('harian');
}

function aggregateStudentViolations(records) {
  const grouped = new Map();
  records.forEach((rec) => {
    const key = `${String(rec.studentName || '').trim().toLowerCase()}__${String(rec.className || '').trim().toLowerCase()}`;
    const existing = grouped.get(key) || {
      studentId: rec.studentId,
      studentName: rec.studentName,
      className: rec.className,
      ringan: 0, sedang: 0, berat: 0, count: 0, points: 0, allCompleted: true, details: [], records: [],
    };
    if (!rec.isCompleted) {
      existing.allCompleted = false;
      if (rec.category === 'Ringan') existing.ringan++;
      else if (rec.category === 'Sedang') existing.sedang++;
      else if (rec.category === 'Berat') existing.berat++;
      existing.count++;
      existing.points += (Number(rec.points) || 0);
    }
    existing.details.push(
      rec.isCompleted
        ? `${rec.date}: ${rec.violationName} (Selesai · Terkunci - 0 pt)`
        : `${rec.date}: ${rec.violationName}${rec.description ? ' — ' + rec.description : ''} (+${rec.points} pt)`
    );
    existing.records.push(rec);
    grouped.set(key, existing);
  });
  grouped.forEach((item) => {
    item.records.sort((a, b) => String(b.date).localeCompare(String(a.date)));
  });
  return Array.from(grouped.values()).sort(
    (a, b) => b.points - a.points || b.count - a.count || a.studentName.localeCompare(b.studentName, 'id')
  );
}

function setConfirmDeleteRecord(id) {
  confirmDeleteRecordId = id;
  renderPelanggaranSection('harian');
}

async function handleDeleteRecord(id, btn) {
  if (btn) { btn.disabled = true; btn.textContent = 'Menghapus...'; }
  const rec = getMergedDisciplineRecords().find((r) => r.id === id);
  const targetIds = rec?.recordIds?.length ? rec.recordIds : [id];
  try {
    for (const targetId of targetIds) {
      await SKSD.post('discipline_record_delete', { id: targetId });
    }
    SKSD.toast(
      targetIds.length > 1
        ? `${targetIds.length} catatan pelanggaran tergabung berhasil dihapus dan diarsipkan.`
        : 'Catatan pelanggaran berhasil dihapus dan diarsipkan.',
      'success'
    );
    SKSD.reloadWithMenu('kedisiplinan-harian');
  } catch (err) {
    SKSD.toast(err.message || 'Gagal menghapus catatan pelanggaran.', 'error');
    confirmDeleteRecordId = null;
    renderPelanggaranSection('harian');
  }
}

function toggleDeleteAllRecordsBanner(show) {
  const b = document.getElementById('confirm-delete-all-records-banner');
  if (b) b.classList.toggle('hidden', !show);
}

async function executeDeleteAllRecords() {
  const btn = document.getElementById('btn-confirm-delete-all-records');
  if (btn) btn.disabled = true;
  try {
    await SKSD.post('discipline_records_delete_all', {});
    SKSD.toast('Semua catatan pelanggaran berhasil dihapus dan diarsipkan.', 'success');
    setTimeout(() => SKSD.reloadWithMenu('kedisiplinan-harian'), 350);
  } catch (err) {
    SKSD.toast(err.message || 'Gagal menghapus semua daftar pelanggaran.', 'error');
    if (btn) btn.disabled = false;
  }
}

function getPelanggaranDatasets() {
  const scoped = getScopedRecords();
  const dailyDate = document.getElementById('recap-daily-date')?.value || '';
  const monthVal = document.getElementById('recap-month')?.value || DISC_TODAY.slice(0, 7);
  const yearVal = document.getElementById('recap-year')?.value || DISC_TODAY.slice(0, 4);
  const yearPeriod = document.getElementById('recap-year-period')?.value || 'all';
  const dq = DISC_SECTION === 'harian' ? dailySearchQuery.trim().toLowerCase() : '';
  const mq = DISC_SECTION === 'bulanan' ? monthlySearchQuery.trim().toLowerCase() : '';
  const yq = DISC_SECTION === 'tahunan' ? yearlySearchQuery.trim().toLowerCase() : '';

  const dailyRecords = scoped
    .filter((r) => {
      if (dailyDate && r.date !== dailyDate) return false;
      if (!dq) return true;
      return (
        String(r.studentName || '').toLowerCase().includes(dq) ||
        String(r.studentNis || '').toLowerCase().includes(dq) ||
        String(r.className || '').toLowerCase().includes(dq) ||
        String(r.violationName || '').toLowerCase().includes(dq) ||
        String(r.categoryLabel || '').toLowerCase().includes(dq) ||
        String(r.reportedBy || '').toLowerCase().includes(dq) ||
        String(r.description || '').toLowerCase().includes(dq) ||
        String(r.followUpStatus || '').toLowerCase().includes(dq)
      );
    })
    .slice()
    .sort((a, b) => String(b.date).localeCompare(String(a.date)));

  const baseDailyScope = getFollowUpScopedAll().filter((r) => !dailyDate || r.date === dailyDate);
  const dailyCategoryCounts = {
    all: baseDailyScope.length,
    ringan: baseDailyScope.filter((r) => Array.isArray(r.categories) && r.categories.includes('Ringan')).length,
    sedang: baseDailyScope.filter((r) => Array.isArray(r.categories) && r.categories.includes('Sedang')).length,
    berat: baseDailyScope.filter((r) => Array.isArray(r.categories) && r.categories.includes('Berat')).length,
  };

  const monthlyRecords = scoped.filter((r) => {
    if (!String(r.date || '').startsWith(monthVal)) return false;
    if (!mq) return true;
    return (
      String(r.studentName || '').toLowerCase().includes(mq) ||
      String(r.studentNis || '').toLowerCase().includes(mq) ||
      String(r.className || '').toLowerCase().includes(mq) ||
      String(r.violationName || '').toLowerCase().includes(mq) ||
      String(r.categoryLabel || '').toLowerCase().includes(mq) ||
      String(r.reportedBy || '').toLowerCase().includes(mq) ||
      String(r.description || '').toLowerCase().includes(mq) ||
      String(r.followUpStatus || '').toLowerCase().includes(mq)
    );
  });
  const monthlyRows = aggregateStudentViolations(monthlyRecords);

  const baseMonthlyScope = getFollowUpScopedAll().filter((r) => String(r.date || '').startsWith(monthVal));
  const monthlyCategoryCounts = {
    all: baseMonthlyScope.length,
    ringan: baseMonthlyScope.filter((r) => Array.isArray(r.categories) && r.categories.includes('Ringan')).length,
    sedang: baseMonthlyScope.filter((r) => Array.isArray(r.categories) && r.categories.includes('Sedang')).length,
    berat: baseMonthlyScope.filter((r) => Array.isArray(r.categories) && r.categories.includes('Berat')).length,
  };

  const yearlyRecords = scoped.filter((r) => {
    if (!String(r.date || '').startsWith(`${yearVal}-`)) return false;
    if (yearPeriod !== 'all') {
      const m = Number(String(r.date).slice(5, 7));
      if (yearPeriod === 'sem1' && (m < 7 || m > 12)) return false;
      if (yearPeriod === 'sem2' && (m < 1 || m > 6)) return false;
    }
    if (!yq) return true;
    return (
      String(r.studentName || '').toLowerCase().includes(yq) ||
      String(r.studentNis || '').toLowerCase().includes(yq) ||
      String(r.className || '').toLowerCase().includes(yq) ||
      String(r.violationName || '').toLowerCase().includes(yq) ||
      String(r.categoryLabel || '').toLowerCase().includes(yq) ||
      String(r.reportedBy || '').toLowerCase().includes(yq) ||
      String(r.description || '').toLowerCase().includes(yq) ||
      String(r.followUpStatus || '').toLowerCase().includes(yq)
    );
  });
  const yearlyRows = aggregateStudentViolations(yearlyRecords);

  const baseYearlyScope = getFollowUpScopedAll().filter((r) => {
    if (!String(r.date || '').startsWith(`${yearVal}-`)) return false;
    if (yearPeriod === 'all') return true;
    const m = Number(String(r.date).slice(5, 7));
    return yearPeriod === 'sem1' ? (m >= 7 && m <= 12) : (m >= 1 && m <= 6);
  });
  const yearlyCategoryCounts = {
    all: baseYearlyScope.length,
    ringan: baseYearlyScope.filter((r) => Array.isArray(r.categories) && r.categories.includes('Ringan')).length,
    sedang: baseYearlyScope.filter((r) => Array.isArray(r.categories) && r.categories.includes('Sedang')).length,
    berat: baseYearlyScope.filter((r) => Array.isArray(r.categories) && r.categories.includes('Berat')).length,
  };

  return { dailyDate, monthVal, yearVal, yearPeriod, dailyRecords, dailyCategoryCounts, monthlyRecords, monthlyRows, monthlyCategoryCounts, yearlyRecords, yearlyRows, yearlyCategoryCounts };
}

function renderPelanggaranSection(mode = DISC_SECTION) {
  const ds = getPelanggaranDatasets();
  const btnAll = document.getElementById('btn-daily-all');
  if (btnAll) btnAll.classList.toggle('hidden', !ds.dailyDate);
  const btnMonthToday = document.getElementById('btn-month-today');
  if (btnMonthToday) btnMonthToday.classList.toggle('hidden', ds.monthVal === DISC_TODAY.slice(0, 7));

  const titleEl = document.getElementById('recap-title');
  const subEl = document.getElementById('recap-subtitle');
  const container = document.getElementById('recap-table-container');
  if (!container) return;

  if (mode === 'harian') {
    const activePts = ds.dailyRecords.reduce((s, r) => s + (Number(r.points) || 0), 0);
    const elShown = document.getElementById('harian-hero-shown');
    const elPoints = document.getElementById('harian-hero-points');
    if (elShown) elShown.textContent = String(ds.dailyRecords.length);
    if (elPoints) elPoints.textContent = String(activePts);

    const catTabAll = document.querySelector('.pel-cat-tab[data-pel-cat="ALL"]');
    const catTabRingan = document.querySelector('.pel-cat-tab[data-pel-cat="Ringan"]');
    const catTabSedang = document.querySelector('.pel-cat-tab[data-pel-cat="Sedang"]');
    const catTabBerat = document.querySelector('.pel-cat-tab[data-pel-cat="Berat"]');
    if (catTabAll) catTabAll.textContent = `Semua (${ds.dailyCategoryCounts.all})`;
    if (catTabRingan) catTabRingan.textContent = `Ringan (${ds.dailyCategoryCounts.ringan})`;
    if (catTabSedang) catTabSedang.textContent = `Sedang (${ds.dailyCategoryCounts.sedang})`;
    if (catTabBerat) catTabBerat.textContent = `Berat (${ds.dailyCategoryCounts.berat})`;

    if (titleEl) titleEl.textContent = 'Rekap Pelanggaran Harian';
    if (subEl) {
      subEl.innerHTML = `Menampilkan <span class="font-mono tabular-nums font-semibold text-sky-700">${ds.dailyRecords.length}</span> catatan pelanggaran kedisiplinan${ds.dailyDate ? ' pada tanggal ' + escDisc(ds.dailyDate) : ' (semua tanggal)'}`;
    }

    const hasDailyFilter = pelCategoryFilter !== 'ALL' || ds.dailyDate !== '' || dailySearchQuery.trim() !== '';
    container.innerHTML = `
      <table class="w-full text-sm">
        <thead>
          <tr class="border-b border-sky-200/80 bg-gradient-to-r from-cyan-50 via-sky-50/80 to-indigo-50/60 text-left text-[11px] font-bold uppercase tracking-wider text-sky-950 whitespace-nowrap">
            <th class="py-2.5 px-4 sm:px-5">Tanggal</th>
            <th class="py-2.5 px-3.5">Nama Siswa</th>
            <th class="py-2.5 px-3.5">Kelas</th>
            <th class="py-2.5 px-3.5">Jenis Pelanggaran</th>
            <th class="py-2.5 px-3.5 text-right">Point</th>
            <th class="py-2.5 px-3.5">Tindak Lanjut</th>
            <th class="py-2.5 px-3.5 text-center">Baca</th>
            <th class="py-2.5 px-4 sm:px-5 text-right">Aksi</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
          ${ds.dailyRecords.length === 0 ? `
            <tr>
              <td colspan="8" class="py-10 px-4 text-center">
                <div class="w-11 h-11 mx-auto rounded-2xl bg-gradient-to-br from-cyan-500 to-indigo-600 text-white flex items-center justify-center shadow-xs mb-2.5">
                  <i data-lucide="clock" class="w-5 h-5"></i>
                </div>
                <div class="text-sm font-bold text-slate-900">Belum ada catatan pelanggaran harian</div>
                <p class="text-xs text-slate-500 mt-0.5 max-w-md mx-auto">Ubah tanggal, kategori pelanggaran, kata kunci pencarian, atau filter kelas untuk melihat data lainnya.</p>
                ${hasDailyFilter ? `
                  <button type="button" onclick="resetDailyFilters()" class="mt-3 inline-flex items-center gap-1.5 px-3.5 py-1.5 text-xs font-semibold text-white bg-gradient-to-r from-cyan-600 to-indigo-600 hover:from-cyan-700 hover:to-indigo-700 rounded-xl shadow-xs transition-all cursor-pointer">
                    <i data-lucide="rotate-ccw" class="w-3.5 h-3.5"></i>
                    Tampilkan Semua Catatan
                  </button>
                ` : ''}
              </td>
            </tr>
          ` : ds.dailyRecords.map((rec) => {
            const catColor = rec.category === 'Berat' ? 'text-rose-700' : (rec.category === 'Sedang' ? 'text-amber-700' : 'text-sky-700');
            const statusColor = rec.followUpStatus === 'Selesai' ? 'text-emerald-700' : (rec.followUpStatus === 'Dalam Pembinaan' ? 'text-sky-700' : 'text-rose-700');
            const statusIcon = rec.followUpStatus === 'Selesai' ? 'check-circle-2' : (rec.followUpStatus === 'Dalam Pembinaan' ? 'clock' : 'alert-triangle');
            const idAttr = escDisc(rec.id);
            const fullSummary = `${rec.violationName} · ${rec.categoryLabel}${rec.description ? ' · ' + rec.description : ''}`;
            return `
              <tr class="transition-colors ${rec.isCompleted ? 'bg-emerald-50/25 hover:bg-emerald-50/45' : 'hover:bg-sky-50/40'}">
                <td class="py-2.5 px-4 sm:px-5 font-mono tabular-nums text-xs text-slate-600 whitespace-nowrap">${escDisc(rec.date)}</td>
                <td class="py-2.5 px-3.5 whitespace-nowrap">
                  <div class="flex items-center gap-2.5">
                    <span aria-hidden="true" class="w-7 h-7 rounded-lg bg-gradient-to-br ${getDiscStudentGrad(rec.studentName)} text-white text-[10px] font-bold flex items-center justify-center shrink-0 shadow-2xs">${escDisc(getDiscStudentInitials(rec.studentName))}</span>
                    <span class="font-semibold text-xs sm:text-sm text-slate-900">${escDisc(rec.studentName)}</span>
                  </div>
                </td>
                <td class="py-2.5 px-3.5 text-xs sm:text-sm text-slate-600 font-medium whitespace-nowrap">${escDisc(rec.className)}</td>
                <td class="py-2.5 px-3.5 max-w-[270px] sm:max-w-[330px] whitespace-nowrap">
                  <div class="truncate text-xs sm:text-sm text-slate-900" title="${escDisc(fullSummary)}">
                    <span class="font-semibold">${escDisc(rec.violationName)}</span>
                    <span class="ml-1.5 text-xs font-bold ${catColor}">· ${escDisc(rec.categoryLabel)}</span>
                    ${rec.description ? `<span class="text-xs text-slate-500"> · ${escDisc(truncateText(rec.description, 45))}</span>` : ''}
                  </div>
                </td>
                <td class="py-2.5 px-3.5 text-right font-mono tabular-nums font-bold text-xs sm:text-sm whitespace-nowrap ${rec.isCompleted ? 'bg-emerald-50/75 text-emerald-700' : 'text-rose-700'}" ${rec.isCompleted ? `title="Terkunci &amp; selesai (+${Number(rec.rawPoints) || 0} pt tidak dihitung lagi)"` : ''}>
                  ${rec.isCompleted ? `<span class="inline-flex items-center justify-end gap-1.5"><i data-lucide="lock" class="w-3.5 h-3.5 shrink-0"></i><span class="line-through opacity-60 text-xs font-normal">+${Number(rec.rawPoints) || 0}</span><span>0 pt</span></span>` : `+${Number(rec.points) || 0} pt`}
                </td>
                <td class="py-2.5 px-3.5 whitespace-nowrap">
                  <div class="inline-flex items-center gap-1.5 text-xs font-bold ${statusColor}">
                    <i data-lucide="${statusIcon}" class="w-3.5 h-3.5 shrink-0"></i>
                    <span>${escDisc(rec.followUpStatus)}</span>
                  </div>
                </td>
                <td class="py-2.5 px-3.5 text-center whitespace-nowrap">
                  <button type="button" onclick="openReadViolationModal('${idAttr}')" class="inline-flex items-center gap-1.5 px-2.5 py-1 text-xs font-semibold text-indigo-700 bg-indigo-50 hover:bg-indigo-600 hover:text-white border border-indigo-200 rounded-lg transition-colors cursor-pointer whitespace-nowrap">
                    <i data-lucide="eye" class="w-3.5 h-3.5 shrink-0"></i>
                    <span>Baca</span>
                  </button>
                </td>
                <td class="py-2.5 px-4 sm:px-5 text-right whitespace-nowrap">
                  ${rec.isCompleted ? `
                    <span class="inline-flex items-center gap-1 text-xs font-semibold text-emerald-700" title="Sudah ditandai selesai dan terkunci">
                      <i data-lucide="lock" class="w-3.5 h-3.5 shrink-0"></i>
                      <span>Terkunci</span>
                    </span>
                  ` : DISC_IS_ADMIN && confirmDeleteRecordId === rec.id ? `
                    <div class="inline-flex items-center justify-end gap-1.5">
                      <button type="button" onclick="handleDeleteRecord('${idAttr}', this)" class="px-2.5 py-1 text-xs font-semibold text-white bg-gradient-to-r from-rose-500 to-red-600 hover:from-rose-600 hover:to-red-700 disabled:opacity-50 rounded-lg transition-colors cursor-pointer whitespace-nowrap">Ya, Hapus</button>
                      <button type="button" onclick="setConfirmDeleteRecord(null)" class="px-2.5 py-1 text-xs font-medium text-slate-700 bg-slate-100 hover:bg-slate-200 disabled:opacity-50 rounded-lg transition-colors cursor-pointer">Batal</button>
                    </div>
                  ` : `
                    <div class="inline-flex items-center gap-1.5">
                      <a href="index.php?menu=kedisiplinan-tindak-lanjut" class="px-2.5 py-1 text-xs font-semibold text-amber-800 bg-amber-50 hover:bg-amber-500 hover:text-white border border-amber-200/80 rounded-lg transition-colors">Tindak Lanjut</a>
                      ${DISC_IS_ADMIN ? `<button type="button" onclick="setConfirmDeleteRecord('${idAttr}')" title="Hapus catatan pelanggaran" class="p-1.5 text-rose-600 bg-rose-50 hover:bg-rose-600 hover:text-white border border-rose-200/80 rounded-lg transition-colors cursor-pointer"><i data-lucide="trash-2" class="w-3.5 h-3.5"></i></button>` : ''}
                    </div>
                  `}
                </td>
              </tr>
            `;
          }).join('')}
        </tbody>
      </table>
    `;
  } else if (mode === 'bulanan') {
    const mLabel = formatMonthLabel(ds.monthVal);
    const totalPts = ds.monthlyRecords.reduce((s, r) => s + (Number(r.points) || 0), 0);
    const activeCases = ds.monthlyRecords.filter((r) => !r.isCompleted).length;
    currentMonthlySummaryRows = ds.monthlyRows;

    const elMMonth = document.getElementById('bulanan-hero-month');
    const elMStu = document.getElementById('bulanan-hero-students');
    const elMCases = document.getElementById('bulanan-hero-cases');
    const elMPts = document.getElementById('bulanan-hero-points');
    if (elMMonth) elMMonth.textContent = mLabel;
    if (elMStu) elMStu.textContent = String(ds.monthlyRows.length);
    if (elMCases) elMCases.textContent = String(activeCases);
    if (elMPts) elMPts.textContent = String(totalPts);

    const catTabAll = document.querySelector('.pel-cat-tab[data-pel-cat="ALL"]');
    const catTabRingan = document.querySelector('.pel-cat-tab[data-pel-cat="Ringan"]');
    const catTabSedang = document.querySelector('.pel-cat-tab[data-pel-cat="Sedang"]');
    const catTabBerat = document.querySelector('.pel-cat-tab[data-pel-cat="Berat"]');
    if (catTabAll) catTabAll.textContent = `Semua (${ds.monthlyCategoryCounts.all})`;
    if (catTabRingan) catTabRingan.textContent = `Ringan (${ds.monthlyCategoryCounts.ringan})`;
    if (catTabSedang) catTabSedang.textContent = `Sedang (${ds.monthlyCategoryCounts.sedang})`;
    if (catTabBerat) catTabBerat.textContent = `Berat (${ds.monthlyCategoryCounts.berat})`;

    if (titleEl) titleEl.textContent = `Rekap Pelanggaran Bulanan — ${mLabel}`;
    if (subEl) {
      subEl.innerHTML = `Menampilkan <span class="font-mono tabular-nums font-semibold text-teal-700">${ds.monthlyRows.length}</span> siswa (<span class="font-mono tabular-nums font-semibold text-slate-800">${activeCases}</span> kasus aktif, <span class="font-mono tabular-nums font-bold text-rose-700">+${totalPts} pt</span>) pada ${escDisc(mLabel)}`;
    }
    const hasMonthlyFilter = pelCategoryFilter !== 'ALL' || monthlySearchQuery.trim() !== '' || ds.monthVal !== DISC_TODAY.slice(0, 7);
    container.innerHTML = `
      <table class="w-full text-sm">
        <thead>
          <tr class="border-b border-teal-200/80 bg-gradient-to-r from-emerald-50 via-teal-50/80 to-cyan-50/60 text-left text-[11px] font-bold uppercase tracking-wider text-teal-950 whitespace-nowrap">
            <th class="py-2.5 px-4 sm:px-5 w-12">No</th>
            <th class="py-2.5 px-3.5">Nama Siswa</th>
            <th class="py-2.5 px-3.5">Kelas</th>
            <th class="py-2.5 px-3 text-right text-sky-700">Ringan</th>
            <th class="py-2.5 px-3 text-right text-amber-700">Sedang</th>
            <th class="py-2.5 px-3 text-right text-rose-700">Berat</th>
            <th class="py-2.5 px-3.5 text-right">Total Kasus</th>
            <th class="py-2.5 px-3.5 text-right text-rose-700">Total Point</th>
            <th class="py-2.5 px-3.5">Rincian Pelanggaran</th>
            <th class="py-2.5 px-4 sm:px-5 text-center">Baca</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
          ${ds.monthlyRows.length === 0 ? `
            <tr>
              <td colspan="10" class="py-10 px-4 text-center">
                <div class="w-11 h-11 mx-auto rounded-2xl bg-gradient-to-br from-emerald-500 to-cyan-600 text-white flex items-center justify-center shadow-xs mb-2.5">
                  <i data-lucide="calendar" class="w-5 h-5"></i>
                </div>
                <div class="text-sm font-bold text-slate-900">Belum ada pelanggaran tercatat pada bulan ${escDisc(mLabel)}</div>
                <p class="text-xs text-slate-500 mt-0.5 max-w-md mx-auto">Ubah bulan, kategori pelanggaran, kata kunci pencarian, atau filter kelas untuk melihat data lainnya.</p>
                ${hasMonthlyFilter ? `
                  <button type="button" onclick="resetMonthlyFilters()" class="mt-3 inline-flex items-center gap-1.5 px-3.5 py-1.5 text-xs font-semibold text-white bg-gradient-to-r from-emerald-600 to-cyan-600 hover:from-emerald-700 hover:to-cyan-700 rounded-xl shadow-xs transition-all cursor-pointer">
                    <i data-lucide="rotate-ccw" class="w-3.5 h-3.5"></i>
                    Reset Filter Bulanan
                  </button>
                ` : ''}
              </td>
            </tr>
          ` : ds.monthlyRows.map((row, idx) => {
            const joined = row.details.join(' · ');
            return `
              <tr class="transition-colors ${row.allCompleted ? 'bg-emerald-50/25 hover:bg-emerald-50/45' : 'hover:bg-teal-50/40'}">
                <td class="py-2.5 px-4 sm:px-5 font-mono tabular-nums text-xs text-slate-500 whitespace-nowrap">${idx + 1}</td>
                <td class="py-2.5 px-3.5 whitespace-nowrap">
                  <div class="flex items-center gap-2.5">
                    <span aria-hidden="true" class="w-7 h-7 rounded-lg bg-gradient-to-br ${getDiscStudentGrad(row.studentName)} text-white text-[10px] font-bold flex items-center justify-center shrink-0 shadow-2xs">${escDisc(getDiscStudentInitials(row.studentName))}</span>
                    <span class="font-semibold text-xs sm:text-sm text-slate-900">${escDisc(row.studentName)}</span>
                  </div>
                </td>
                <td class="py-2.5 px-3.5 text-xs sm:text-sm text-slate-600 font-medium whitespace-nowrap">${escDisc(row.className)}</td>
                <td class="py-2.5 px-3 text-right font-mono tabular-nums text-xs sm:text-sm text-sky-700 font-bold whitespace-nowrap">${row.ringan}</td>
                <td class="py-2.5 px-3 text-right font-mono tabular-nums text-xs sm:text-sm text-amber-700 font-bold whitespace-nowrap">${row.sedang}</td>
                <td class="py-2.5 px-3 text-right font-mono tabular-nums text-xs sm:text-sm text-rose-700 font-bold whitespace-nowrap">${row.berat}</td>
                <td class="py-2.5 px-3.5 text-right font-mono tabular-nums text-xs sm:text-sm font-bold text-slate-900 whitespace-nowrap">${row.count}</td>
                <td class="py-2.5 px-3.5 text-right font-mono tabular-nums text-xs sm:text-sm font-bold whitespace-nowrap ${row.allCompleted ? 'bg-emerald-50/75 text-emerald-700' : 'text-rose-700'}">
                  ${row.allCompleted ? '<span class="inline-flex items-center justify-end gap-1"><i data-lucide="lock" class="w-3.5 h-3.5 shrink-0"></i><span>0 pt</span></span>' : `+${row.points} pt`}
                </td>
                <td class="py-2.5 px-3.5 text-xs text-slate-600 max-w-[240px] sm:max-w-[300px] whitespace-nowrap">
                  <div class="truncate" title="${escDisc(joined)}">${escDisc(truncateText(joined, 55))}</div>
                </td>
                <td class="py-2.5 px-4 sm:px-5 text-center whitespace-nowrap">
                  <button type="button" onclick="openReadMonthlyModal('${escDisc(row.studentId)}')" class="inline-flex items-center gap-1.5 px-2.5 py-1 text-xs font-semibold text-indigo-700 bg-indigo-50 hover:bg-indigo-600 hover:text-white border border-indigo-200 rounded-lg transition-colors cursor-pointer whitespace-nowrap">
                    <i data-lucide="eye" class="w-3.5 h-3.5 shrink-0"></i>
                    <span>Baca</span>
                  </button>
                </td>
              </tr>
            `;
          }).join('')}
        </tbody>
      </table>
    `;
  } else {
    const totalPts = ds.yearlyRecords.reduce((s, r) => s + (Number(r.points) || 0), 0);
    const activeCases = ds.yearlyRecords.filter((r) => !r.isCompleted).length;
    const periodLabelShort = ds.yearPeriod === 'sem1' ? 'Semester 1 (Jul–Des)' : (ds.yearPeriod === 'sem2' ? 'Semester 2 (Jan–Jun)' : 'Semua (Jan–Des)');

    const elYYear = document.getElementById('tahunan-hero-year');
    const elYPer = document.getElementById('tahunan-hero-period');
    const elYStu = document.getElementById('tahunan-hero-students');
    const elYCases = document.getElementById('tahunan-hero-cases');
    const elYPts = document.getElementById('tahunan-hero-points');
    if (elYYear) elYYear.textContent = String(ds.yearVal);
    if (elYPer) elYPer.textContent = periodLabelShort;
    if (elYStu) elYStu.textContent = String(ds.yearlyRows.length);
    if (elYCases) elYCases.textContent = String(activeCases);
    if (elYPts) elYPts.textContent = String(totalPts);

    const catTabAll = document.querySelector('.pel-cat-tab[data-pel-cat="ALL"]');
    const catTabRingan = document.querySelector('.pel-cat-tab[data-pel-cat="Ringan"]');
    const catTabSedang = document.querySelector('.pel-cat-tab[data-pel-cat="Sedang"]');
    const catTabBerat = document.querySelector('.pel-cat-tab[data-pel-cat="Berat"]');
    if (catTabAll) catTabAll.textContent = `Semua (${ds.yearlyCategoryCounts.all})`;
    if (catTabRingan) catTabRingan.textContent = `Ringan (${ds.yearlyCategoryCounts.ringan})`;
    if (catTabSedang) catTabSedang.textContent = `Sedang (${ds.yearlyCategoryCounts.sedang})`;
    if (catTabBerat) catTabBerat.textContent = `Berat (${ds.yearlyCategoryCounts.berat})`;

    if (titleEl) titleEl.textContent = `Rekap Pelanggaran Tahunan — ${ds.yearVal}`;
    if (subEl) {
      subEl.innerHTML = `Menampilkan <span class="font-mono tabular-nums font-semibold text-rose-700">${ds.yearlyRows.length}</span> siswa (<span class="font-mono tabular-nums font-semibold text-slate-800">${activeCases}</span> kasus aktif, <span class="font-mono tabular-nums font-bold text-rose-700">+${totalPts} pt</span>) pada tahun ${escDisc(ds.yearVal)}`;
    }
    const hasYearlyFilter = pelCategoryFilter !== 'ALL' || yearlySearchQuery.trim() !== '' || ds.yearPeriod !== 'all' || ds.yearVal !== DISC_TODAY.slice(0, 4);
    container.innerHTML = `
      <table class="w-full text-sm">
        <thead>
          <tr class="border-b border-rose-200/80 bg-gradient-to-r from-orange-50 via-rose-50/80 to-fuchsia-50/60 text-left text-[11px] font-bold uppercase tracking-wider text-rose-950 whitespace-nowrap">
            <th class="py-2.5 px-4 sm:px-5 w-12">No</th>
            <th class="py-2.5 px-3.5">Nama Siswa</th>
            <th class="py-2.5 px-3.5">Kelas</th>
            <th class="py-2.5 px-3 text-right text-sky-700">Ringan</th>
            <th class="py-2.5 px-3 text-right text-amber-700">Sedang</th>
            <th class="py-2.5 px-3 text-right text-rose-700">Berat</th>
            <th class="py-2.5 px-3.5 text-right">Total Kasus</th>
            <th class="py-2.5 px-3.5 text-right text-rose-700">Total Point</th>
            <th class="py-2.5 px-4 sm:px-5">Status Pembinaan</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
          ${ds.yearlyRows.length === 0 ? `
            <tr>
              <td colspan="9" class="py-10 px-4 text-center">
                <div class="w-11 h-11 mx-auto rounded-2xl bg-gradient-to-br from-orange-500 to-fuchsia-600 text-white flex items-center justify-center shadow-xs mb-2.5">
                  <i data-lucide="bar-chart-3" class="w-5 h-5"></i>
                </div>
                <div class="text-sm font-bold text-slate-900">Belum ada pelanggaran tercatat pada tahun ${escDisc(ds.yearVal)}</div>
                <p class="text-xs text-slate-500 mt-0.5 max-w-md mx-auto">Ubah tahun, periode semester, kategori pelanggaran, kata kunci pencarian, atau filter kelas untuk melihat data lainnya.</p>
                ${hasYearlyFilter ? `
                  <button type="button" onclick="resetYearlyFilters()" class="mt-3 inline-flex items-center gap-1.5 px-3.5 py-1.5 text-xs font-semibold text-white bg-gradient-to-r from-orange-600 to-fuchsia-600 hover:from-orange-700 hover:to-fuchsia-700 rounded-xl shadow-xs transition-all cursor-pointer">
                    <i data-lucide="rotate-ccw" class="w-3.5 h-3.5"></i>
                    Reset Filter Tahunan
                  </button>
                ` : ''}
              </td>
            </tr>
          ` : ds.yearlyRows.map((row, idx) => {
            const g = getPointGuidance(row.points);
            return `
              <tr class="transition-colors ${row.allCompleted ? 'bg-emerald-50/25 hover:bg-emerald-50/45' : 'hover:bg-rose-50/40'}">
                <td class="py-2.5 px-4 sm:px-5 font-mono tabular-nums text-xs text-slate-500 whitespace-nowrap">${idx + 1}</td>
                <td class="py-2.5 px-3.5 whitespace-nowrap">
                  <div class="flex items-center gap-2.5">
                    <span aria-hidden="true" class="w-7 h-7 rounded-lg bg-gradient-to-br ${getDiscStudentGrad(row.studentName)} text-white text-[10px] font-bold flex items-center justify-center shrink-0 shadow-2xs">${escDisc(getDiscStudentInitials(row.studentName))}</span>
                    <span class="font-semibold text-xs sm:text-sm text-slate-900">${escDisc(row.studentName)}</span>
                  </div>
                </td>
                <td class="py-2.5 px-3.5 text-xs sm:text-sm text-slate-600 font-medium whitespace-nowrap">${escDisc(row.className)}</td>
                <td class="py-2.5 px-3 text-right font-mono tabular-nums text-xs sm:text-sm text-sky-700 font-bold whitespace-nowrap">${row.ringan}</td>
                <td class="py-2.5 px-3 text-right font-mono tabular-nums text-xs sm:text-sm text-amber-700 font-bold whitespace-nowrap">${row.sedang}</td>
                <td class="py-2.5 px-3 text-right font-mono tabular-nums text-xs sm:text-sm text-rose-700 font-bold whitespace-nowrap">${row.berat}</td>
                <td class="py-2.5 px-3.5 text-right font-mono tabular-nums text-xs sm:text-sm font-bold text-slate-900 whitespace-nowrap">${row.count}</td>
                <td class="py-2.5 px-3.5 text-right font-mono tabular-nums text-xs sm:text-sm font-bold whitespace-nowrap ${row.allCompleted ? 'bg-emerald-50/75 text-emerald-700' : 'text-rose-700'}">
                  ${row.allCompleted ? '<span class="inline-flex items-center justify-end gap-1"><i data-lucide="lock" class="w-3.5 h-3.5 shrink-0"></i><span>0 pt</span></span>' : `+${row.points} pt`}
                </td>
                <td class="py-2.5 px-4 sm:px-5 whitespace-nowrap"><span class="text-xs font-bold ${g.textClass}">${escDisc(g.label)}</span></td>
              </tr>
            `;
          }).join('')}
        </tbody>
      </table>
    `;
  }
  if (window.lucide && typeof window.lucide.createIcons === 'function') window.lucide.createIcons();
}

function openReadViolationModal(id) {
  const rec = getMergedDisciplineRecords().find((r) => r.id === id);
  const modal = document.getElementById('disc-read-modal');
  const metaEl = document.getElementById('disc-read-modal-meta');
  const bodyEl = document.getElementById('disc-read-modal-body');
  if (!rec || !modal || !metaEl || !bodyEl) return;
  const catColor = rec.category === 'Berat' ? 'text-rose-700' : (rec.category === 'Sedang' ? 'text-amber-700' : 'text-sky-700');
  const statusColor = rec.followUpStatus === 'Selesai' ? 'text-emerald-700' : (rec.followUpStatus === 'Dalam Pembinaan' ? 'text-sky-700' : 'text-rose-700');
  const itemsListHtml = rec.items && rec.items.length > 1 ? `
    <ul class="mt-2 space-y-1 bg-slate-50 border border-slate-200/80 rounded-xl p-3 text-xs">
      ${rec.items.map((item, idx) => `
        <li class="flex items-center justify-between gap-2 text-slate-700">
          <span>${idx + 1}. ${escDisc(item.violationName)} <span class="text-slate-500">(${escDisc(item.category)})</span></span>
          <span class="font-mono tabular-nums font-semibold text-rose-700 shrink-0">+${Number(item.points) || 0} pt</span>
        </li>
      `).join('')}
    </ul>
  ` : '';
  metaEl.innerHTML = `<span class="font-mono tabular-nums">${escDisc(rec.date)}</span> · <span class="font-semibold ${catColor}">Kategori ${escDisc(rec.categoryLabel)}</span> · ${rec.isCompleted ? `<span class="inline-flex items-center gap-1 font-mono tabular-nums font-bold text-emerald-700"><i data-lucide="lock" class="w-3 h-3 shrink-0"></i><span>0 pt (Terkunci · sebelumnya +${Number(rec.rawPoints) || 0} pt)</span></span>` : `<span class="font-mono tabular-nums font-bold text-rose-700">+${Number(rec.points) || 0} pt</span>`}`;
  bodyEl.innerHTML = `
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 bg-slate-50 border border-slate-200/80 rounded-xl p-3.5">
      <div>
        <div class="text-[11px] font-semibold text-slate-500">Nama Siswa</div>
        <div class="font-semibold text-slate-900 mt-0.5">${escDisc(rec.studentName)}</div>
        ${rec.studentNis ? `<div class="text-xs font-mono tabular-nums text-slate-500">NIS ${escDisc(rec.studentNis)}</div>` : ''}
      </div>
      <div>
        <div class="text-[11px] font-semibold text-slate-500">Kelas &amp; Pelapor</div>
        <div class="font-semibold text-slate-900 mt-0.5">${escDisc(rec.className)}</div>
        <div class="text-xs text-slate-500">Dicatat oleh: ${escDisc(rec.reportedBy || 'Guru / Petugas')}</div>
      </div>
    </div>
    <div>
      <div class="text-xs font-semibold text-slate-500 mb-1">Jenis Pelanggaran</div>
      <div class="font-semibold text-slate-900 leading-relaxed">${escDisc(rec.violationName)}</div>
      ${itemsListHtml}
    </div>
    <div>
      <div class="text-xs font-semibold text-slate-500 mb-1">Keterangan / Deskripsi Lengkap</div>
      <div class="p-3.5 bg-red-50/40 border border-red-100 rounded-xl text-slate-700 text-xs sm:text-sm leading-relaxed whitespace-pre-wrap">${rec.description && String(rec.description).trim() ? escDisc(rec.description) : 'Tidak ada keterangan tambahan.'}</div>
    </div>
    <div class="border-t border-slate-100 pt-3.5 space-y-1.5">
      <div class="flex flex-wrap items-center justify-between gap-2">
        <span class="text-xs font-semibold text-slate-500">Status Tindak Lanjut</span>
        <span class="text-xs font-bold ${statusColor}">${escDisc(rec.followUpStatus)}</span>
      </div>
      ${(rec.followUpAction || (rec.followUpAttachments && rec.followUpAttachments.length > 0)) ? `
        <div class="text-xs text-slate-700 bg-amber-50/60 border border-amber-100 rounded-xl p-3 space-y-1.5 whitespace-pre-wrap">
          ${rec.followUpAction ? `<div><span class="font-semibold text-slate-900">Catatan Pembinaan: </span>${escDisc(rec.followUpAction)}</div>` : ''}
          ${(rec.followUpBy || rec.followUpDate) ? `<div class="text-[11px] text-slate-500">${escDisc(rec.followUpBy || 'Wali Kelas / Guru BK')}${rec.followUpDate ? ' · ' + escDisc(rec.followUpDate) : ''}</div>` : ''}
          ${rec.followUpAttachments && rec.followUpAttachments.length > 0 ? `
            <div class="pt-1 flex flex-wrap items-center gap-1.5">
              ${rec.followUpAttachments.map((att) => `
                <a href="${escDisc(sanitizeDriveHref(att.driveUrl))}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1.5 px-2.5 py-1 text-xs font-medium text-emerald-900 bg-white hover:bg-emerald-50 border border-emerald-200 rounded-md">
                  <i data-lucide="paperclip" class="w-3 h-3 text-emerald-700 shrink-0"></i>
                  <span class="truncate max-w-[200px]">${escDisc(att.name)}</span>
                  <i data-lucide="external-link" class="w-3 h-3 text-emerald-700 shrink-0"></i>
                </a>
              `).join('')}
            </div>
          ` : ''}
        </div>
      ` : ''}
    </div>
  `;
  modal.classList.remove('hidden');
  if (window.lucide && typeof window.lucide.createIcons === 'function') window.lucide.createIcons();
}

function closeReadViolationModal() {
  const modal = document.getElementById('disc-read-modal');
  if (modal) modal.classList.add('hidden');
}

function openReadMonthlyModal(studentId) {
  const row = currentMonthlySummaryRows.find((r) => r.studentId === studentId);
  const modal = document.getElementById('disc-summary-read-modal');
  const titleEl = document.getElementById('disc-summary-read-modal-title');
  const metaEl = document.getElementById('disc-summary-read-modal-meta');
  const bodyEl = document.getElementById('disc-summary-read-modal-body');
  if (!row || !modal || !titleEl || !metaEl || !bodyEl) return;
  const monthVal = document.getElementById('recap-month')?.value || DISC_TODAY.slice(0, 7);
  titleEl.textContent = `Rincian Pelanggaran Bulanan — ${formatMonthLabel(monthVal)}`;
  metaEl.innerHTML = `<span class="font-semibold text-slate-800">${escDisc(row.studentName)}</span> · <span>${escDisc(row.className)}</span> · <span class="font-mono tabular-nums font-semibold">${row.count} kasus</span> · <span class="font-mono tabular-nums font-bold text-rose-700">+${row.points} pt</span>`;
  bodyEl.innerHTML = (row.records || []).map((rec, i) => {
    const catColor = rec.category === 'Berat' ? 'text-rose-700' : (rec.category === 'Sedang' ? 'text-amber-700' : 'text-sky-700');
    const statusColor = rec.followUpStatus === 'Selesai' ? 'text-emerald-700' : (rec.followUpStatus === 'Dalam Pembinaan' ? 'text-sky-700' : 'text-rose-700');
    const itemsListHtml = rec.items && rec.items.length > 1 ? `
      <ul class="space-y-0.5 bg-white/80 border border-slate-200/80 rounded-lg px-3 py-2 text-xs">
        ${rec.items.map((item, idx) => `
          <li class="flex items-center justify-between gap-2 text-slate-700">
            <span>${idx + 1}. ${escDisc(item.violationName)} <span class="text-slate-500">(${escDisc(item.category)})</span></span>
            <span class="font-mono tabular-nums font-semibold text-rose-700 shrink-0">+${Number(item.points) || 0} pt</span>
          </li>
        `).join('')}
      </ul>
    ` : '';
    return `
      <div class="p-4 rounded-xl border border-slate-200 bg-slate-50/70 space-y-2">
        <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
          <div class="flex flex-wrap items-center gap-2 text-slate-600">
            <span class="font-mono tabular-nums font-semibold text-slate-800">#${i + 1} · ${escDisc(rec.date)}</span>
            <span aria-hidden="true">·</span>
            <span class="font-semibold ${catColor}">${escDisc(rec.categoryLabel || rec.category)}</span>
            <span aria-hidden="true">·</span>
            <span class="font-semibold ${statusColor}">${escDisc(rec.followUpStatus)}</span>
          </div>
          ${rec.isCompleted ? `<span class="inline-flex items-center gap-1 font-mono tabular-nums font-bold text-emerald-700"><i data-lucide="lock" class="w-3 h-3 shrink-0"></i><span class="line-through opacity-60 text-[11px] font-normal">+${Number(rec.rawPoints) || 0}</span><span>0 pt</span></span>` : `<span class="font-mono tabular-nums font-bold text-rose-700">+${Number(rec.points) || 0} pt</span>`}
        </div>
        <div class="text-sm font-semibold text-slate-900 leading-snug">${escDisc(rec.violationName)}</div>
        ${itemsListHtml}
        <div class="text-xs text-slate-700 bg-white border border-slate-200/80 rounded-lg p-3 leading-relaxed whitespace-pre-wrap">${rec.description && String(rec.description).trim() ? escDisc(rec.description) : 'Tidak ada keterangan tambahan.'}</div>
        <div class="text-[11px] text-slate-500 flex flex-wrap items-center justify-between gap-2">
          <span>Dicatat oleh: ${escDisc(rec.reportedBy || 'Guru / Petugas')}</span>
          ${rec.followUpAction ? `<span class="text-slate-600">Tindak lanjut: ${escDisc(rec.followUpAction)}</span>` : ''}
        </div>
        ${rec.followUpAttachments && rec.followUpAttachments.length > 0 ? `
          <div class="pt-1 flex flex-wrap items-center gap-1.5">
            ${rec.followUpAttachments.map((att) => `
              <a href="${escDisc(sanitizeDriveHref(att.driveUrl))}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1 px-2 py-0.5 text-[11px] font-medium text-emerald-900 bg-white hover:bg-emerald-50 border border-emerald-200 rounded">
                <i data-lucide="paperclip" class="w-3 h-3 text-emerald-700 shrink-0"></i>
                <span class="truncate max-w-[180px]">${escDisc(att.name)}</span>
                <i data-lucide="external-link" class="w-3 h-3 text-emerald-700 shrink-0"></i>
              </a>
            `).join('')}
          </div>
        ` : ''}
      </div>
    `;
  }).join('');
  modal.classList.remove('hidden');
  if (window.lucide && typeof window.lucide.createIcons === 'function') window.lucide.createIcons();
}

function closeReadMonthlyModal() {
  const modal = document.getElementById('disc-summary-read-modal');
  if (modal) modal.classList.add('hidden');
}

function exportViolationsExcel(mode = DISC_SECTION) {
  if (!window.XLSX) {
    SKSD.toast('Pustaka Excel (SheetJS) belum siap. Muat ulang halaman lalu coba lagi.', 'warning');
    return;
  }
  const ds = getPelanggaranDatasets();
  const wb = window.XLSX.utils.book_new();

  if (mode === 'harian') {
    const rows = ds.dailyRecords.map((rec, idx) => ({
      No: idx + 1,
      Tanggal: rec.date,
      'Nama Siswa': rec.studentName,
      Kelas: rec.className,
      Kategori: rec.categoryLabel || rec.category,
      'Jenis Pelanggaran': rec.violationName,
      'Kronologi / Catatan': rec.description || '-',
      Pelapor: rec.reportedBy || '-',
      Point: Number(rec.points) || 0,
      'Tindak Lanjut': rec.isCompleted ? 'Selesai (Terkunci)' : rec.followUpStatus,
    }));
    const ws = window.XLSX.utils.json_to_sheet(rows.length ? rows : [{ Info: 'Tidak ada data pelanggaran untuk filter harian ini.' }]);
    ws['!cols'] = [{ wch: 5 }, { wch: 13 }, { wch: 28 }, { wch: 16 }, { wch: 16 }, { wch: 42 }, { wch: 34 }, { wch: 24 }, { wch: 8 }, { wch: 18 }];
    window.XLSX.utils.book_append_sheet(wb, ws, 'Rekap Harian');
    window.XLSX.writeFile(wb, `rekap-pelanggaran-harian-${ds.dailyDate || 'semua-tanggal'}.xlsx`);
    return;
  }

  if (mode === 'bulanan') {
    const mLabel = formatMonthLabel(ds.monthVal);
    const sumRows = ds.monthlyRows.map((row, idx) => ({
      No: idx + 1,
      Bulan: mLabel,
      'Nama Siswa': row.studentName,
      Kelas: row.className,
      Ringan: row.ringan,
      Sedang: row.sedang,
      Berat: row.berat,
      'Total Pelanggaran': row.count,
      'Total Point': row.points,
      'Rincian Kejadian': row.details.join(' | '),
    }));
    const wsSummary = window.XLSX.utils.json_to_sheet(sumRows.length ? sumRows : [{ Info: `Tidak ada pelanggaran tercatat pada ${mLabel}.` }]);
    wsSummary['!cols'] = [{ wch: 5 }, { wch: 18 }, { wch: 28 }, { wch: 16 }, { wch: 9 }, { wch: 9 }, { wch: 9 }, { wch: 17 }, { wch: 12 }, { wch: 48 }];
    window.XLSX.utils.book_append_sheet(wb, wsSummary, 'Rekap Bulanan');

    const detRows = ds.monthlyRecords.map((rec, idx) => ({
      No: idx + 1,
      Tanggal: rec.date,
      'Nama Siswa': rec.studentName,
      Kelas: rec.className,
      Kategori: rec.categoryLabel || rec.category,
      'Jenis Pelanggaran': rec.violationName,
      Point: Number(rec.points) || 0,
      'Tindak Lanjut': rec.followUpStatus,
    }));
    if (detRows.length > 0) {
      const wsDet = window.XLSX.utils.json_to_sheet(detRows);
      wsDet['!cols'] = [{ wch: 5 }, { wch: 13 }, { wch: 28 }, { wch: 16 }, { wch: 16 }, { wch: 42 }, { wch: 8 }, { wch: 18 }];
      window.XLSX.utils.book_append_sheet(wb, wsDet, 'Detail Kejadian');
    }
    window.XLSX.writeFile(wb, `rekap-pelanggaran-bulanan-${ds.monthVal}.xlsx`);
    return;
  }

  const periodLabel = ds.yearPeriod === 'sem1' ? 'Semester 1 (Jul–Des)' : (ds.yearPeriod === 'sem2' ? 'Semester 2 (Jan–Jun)' : '1 Tahun Penuh (Jan–Des)');
  const sumRows = ds.yearlyRows.map((row, idx) => ({
    No: idx + 1,
    Tahun: ds.yearVal,
    Periode: periodLabel,
    'Nama Siswa': row.studentName,
    Kelas: row.className,
    Ringan: row.ringan,
    Sedang: row.sedang,
    Berat: row.berat,
    'Total Pelanggaran': row.count,
    'Total Point': row.points,
    'Status Pembinaan': getPointGuidance(row.points).label,
  }));
  const wsSummary = window.XLSX.utils.json_to_sheet(sumRows.length ? sumRows : [{ Info: `Tidak ada pelanggaran tercatat pada tahun ${ds.yearVal}.` }]);
  wsSummary['!cols'] = [{ wch: 5 }, { wch: 8 }, { wch: 24 }, { wch: 28 }, { wch: 16 }, { wch: 9 }, { wch: 9 }, { wch: 9 }, { wch: 17 }, { wch: 12 }, { wch: 24 }];
  window.XLSX.utils.book_append_sheet(wb, wsSummary, 'Rekap Tahunan');

  const detRows = ds.yearlyRecords.map((rec, idx) => ({
    No: idx + 1,
    Tanggal: rec.date,
    'Nama Siswa': rec.studentName,
    Kelas: rec.className,
    Kategori: rec.categoryLabel || rec.category,
    'Jenis Pelanggaran': rec.violationName,
    Point: Number(rec.points) || 0,
    'Tindak Lanjut': rec.followUpStatus,
  }));
  if (detRows.length > 0) {
    const wsDet = window.XLSX.utils.json_to_sheet(detRows);
    wsDet['!cols'] = [{ wch: 5 }, { wch: 13 }, { wch: 28 }, { wch: 16 }, { wch: 16 }, { wch: 42 }, { wch: 8 }, { wch: 18 }];
    window.XLSX.utils.book_append_sheet(wb, wsDet, 'Detail Kejadian');
  }
  window.XLSX.writeFile(wb, `rekap-pelanggaran-tahunan-${ds.yearVal}.xlsx`);
}

/* === TINDAK LANJUT === */
function setFollowUpFilter(st) {
  followUpFilter = st;
  const activeStyleMap = {
    'ALL': 'bg-gradient-to-r from-amber-500 to-orange-500 text-white shadow-xs',
    'Belum Ditindak': 'bg-gradient-to-r from-rose-500 to-red-600 text-white shadow-xs',
    'Dalam Pembinaan': 'bg-gradient-to-r from-sky-500 to-indigo-600 text-white shadow-xs',
    'Selesai': 'bg-gradient-to-r from-emerald-500 to-teal-600 text-white shadow-xs',
  };
  document.querySelectorAll('.fu-filter-tab').forEach((btn) => {
    const statusKey = btn.dataset.fuStatus || 'ALL';
    const active = statusKey === st;
    btn.className = 'fu-filter-tab px-2.5 py-1 text-xs font-semibold rounded-lg transition-all whitespace-nowrap shrink-0 cursor-pointer ' +
      (active ? (activeStyleMap[statusKey] || activeStyleMap['ALL']) : 'text-slate-700 hover:bg-white/85 hover:text-slate-900');
  });
  renderFollowUpSection();
}

function handleFollowUpSearch(val) {
  followUpSearch = String(val ?? '');
  const clearBtn = document.getElementById('followup-clear-search');
  if (clearBtn) {
    clearBtn.classList.toggle('hidden', followUpSearch.trim() === '');
  }
  renderFollowUpSection();
}

function clearFollowUpSearch() {
  followUpSearch = '';
  const inp = document.getElementById('followup-search');
  if (inp) inp.value = '';
  const clearBtn = document.getElementById('followup-clear-search');
  if (clearBtn) clearBtn.classList.add('hidden');
  renderFollowUpSection();
}

function resetFollowUpFilters() {
  followUpFilter = 'ALL';
  followUpSearch = '';
  const inp = document.getElementById('followup-search');
  if (inp) inp.value = '';
  const clearBtn = document.getElementById('followup-clear-search');
  if (clearBtn) clearBtn.classList.add('hidden');
  setFollowUpFilter('ALL');
}

function openFollowUpEditor(id) {
  const rec = getMergedDisciplineRecords().find((r) => r.id === id);
  if (!rec) return;
  if (!followUpDrafts[id]) {
    followUpDrafts[id] = {
      status: rec.followUpStatus === 'Belum Ditindak' ? 'Dalam Pembinaan' : rec.followUpStatus,
      action: rec.followUpAction || '',
      date: rec.followUpDate || DISC_TODAY,
      by: rec.followUpBy || 'Wali Kelas / Guru BK',
      attachments: Array.isArray(rec.followUpAttachments) ? [...rec.followUpAttachments] : [],
    };
  }
  delete evidenceUploadErrors[id];
  activeFollowUpId = id;
  renderFollowUpSection();
}

function closeFollowUpEditor() {
  activeFollowUpId = null;
  renderFollowUpSection();
}

function setFollowUpDraftField(id, field, val) {
  if (!followUpDrafts[id]) return;
  followUpDrafts[id][field] = val;
  if (field === 'action') {
    const ta = document.getElementById(`fu-ta-${id}`);
    if (ta) ta.value = val;
  }
}

async function handleDisciplineEvidenceFiles(recId, input) {
  const files = input?.files ? Array.from(input.files) : [];
  if (input) input.value = '';
  if (files.length === 0) return;

  if (!DISC_HAS_EVIDENCE_DRIVE_CONFIG) {
    evidenceUploadErrors[recId] = 'Web App Google Apps Script Drive belum diatur. Buka menu Backup & Restore untuk menghubungkan Google Drive.';
    renderFollowUpSection();
    return;
  }

  const rec = getMergedDisciplineRecords().find((r) => r.id === recId);
  if (!rec) return;

  uploadingEvidenceId = recId;
  delete evidenceUploadErrors[recId];
  renderFollowUpSection();

  try {
    const uploaded = [];
    for (const file of files) {
      if (file.size > 10 * 1024 * 1024) {
        throw new Error(`Ukuran file "${file.name}" melebihi batas maksimal 10 MB untuk unggahan Drive.`);
      }
      const base64Data = await readFileAsBase64(file);
      const res = await SKSD.post('discipline_evidence_upload', {
        filename: file.name,
        mimeType: file.type || 'application/octet-stream',
        size: file.size,
        base64Data,
        studentName: rec.studentName,
        className: rec.className,
        date: rec.date,
      });
      if (res && res.attachment) {
        uploaded.push(res.attachment);
      }
    }

    if (uploaded.length > 0) {
      if (!followUpDrafts[recId]) {
        followUpDrafts[recId] = {
          status: rec.followUpStatus === 'Belum Ditindak' ? 'Dalam Pembinaan' : rec.followUpStatus,
          action: rec.followUpAction || '',
          date: rec.followUpDate || DISC_TODAY,
          by: rec.followUpBy || 'Wali Kelas / Guru BK',
          attachments: Array.isArray(rec.followUpAttachments) ? [...rec.followUpAttachments] : [],
        };
      }
      const curList = followUpDrafts[recId].attachments || [];
      uploaded.forEach((att) => {
        const key = att.driveFileId || att.id || att.driveUrl;
        if (!curList.some((x) => (x.driveFileId || x.id || x.driveUrl) === key)) {
          curList.push(att);
        }
      });
      followUpDrafts[recId].attachments = curList;
      SKSD.toast(`${uploaded.length} bukti dokumen/foto berhasil diunggah ke Google Drive.`, 'success');
    }
  } catch (err) {
    evidenceUploadErrors[recId] = err.message || 'Gagal mengunggah bukti dokumen/foto ke Google Drive.';
    SKSD.toast(evidenceUploadErrors[recId], 'error');
  } finally {
    uploadingEvidenceId = null;
    renderFollowUpSection();
  }
}

function removeDisciplineDraftAttachment(recId, idx) {
  if (!followUpDrafts[recId] || !Array.isArray(followUpDrafts[recId].attachments)) return;
  followUpDrafts[recId].attachments = followUpDrafts[recId].attachments.filter((_, i) => i !== idx);
  renderFollowUpSection();
}

async function saveFollowUp(id, overrideStatus = '', btn = null) {
  const rec = getMergedDisciplineRecords().find((r) => r.id === id);
  if (!rec) return;
  const draft = followUpDrafts[id];
  const nextStatus = overrideStatus || draft?.status || 'Dalam Pembinaan';
  const nextAction = draft?.action ?? (rec.followUpAction || 'Telah dilakukan pembinaan & pencatatan tindak lanjut oleh guru.');
  const nextAttachments = draft?.attachments ?? rec.followUpAttachments ?? [];
  const targetIds = rec.recordIds?.length ? rec.recordIds : [id];
  if (btn) { btn.disabled = true; btn.textContent = 'Menyimpan...'; }
  try {
    for (const targetId of targetIds) {
      await SKSD.post('discipline_record_followup', {
        id: targetId,
        followUpStatus: nextStatus,
        followUpAction: nextAction,
        followUpDate: draft?.date || DISC_TODAY,
        followUpBy: draft?.by || 'Wali Kelas / Guru BK',
        followUpAttachments: nextAttachments,
      });
    }
    SKSD.toast('Status tindak lanjut pembinaan berhasil diperbarui.', 'success');
    SKSD.reloadWithMenu('kedisiplinan-tindak-lanjut');
  } catch (err) {
    SKSD.toast(err.message || 'Gagal memperbarui tindak lanjut.', 'error');
    if (btn) { btn.disabled = false; btn.textContent = overrideStatus === 'Selesai' ? 'Tandai Selesai' : 'Simpan Tindak Lanjut'; }
  }
}

function renderFollowUpSection() {
  const scopedList = getScopedRecords();
  const totalScopedAll = getFollowUpScopedAll().length;
  const q = followUpSearch.trim().toLowerCase();
  const list = q
    ? scopedList.filter((rec) =>
        String(rec.studentName || '').toLowerCase().includes(q) ||
        String(rec.studentNis || '').toLowerCase().includes(q) ||
        String(rec.className || '').toLowerCase().includes(q) ||
        String(rec.violationName || '').toLowerCase().includes(q) ||
        String(rec.categoryLabel || '').toLowerCase().includes(q) ||
        String(rec.reportedBy || '').toLowerCase().includes(q) ||
        String(rec.description || '').toLowerCase().includes(q) ||
        String(rec.followUpAction || '').toLowerCase().includes(q) ||
        String(rec.followUpBy || '').toLowerCase().includes(q)
      )
    : scopedList;

  const sub = document.getElementById('followup-subtitle');
  const container = document.getElementById('followup-cards-list');
  if (sub) {
    sub.innerHTML = `Menampilkan <span class="font-mono tabular-nums font-semibold text-orange-700">${list.length}</span> dari <span class="font-mono tabular-nums font-semibold text-slate-800">${totalScopedAll}</span> catatan pelanggaran pada cakupan kelas terpilih`;
  }
  if (!container) return;

  if (list.length === 0) {
    const hasFilter = followUpFilter !== 'ALL' || q !== '';
    container.innerHTML = `
      <div class="bg-white border border-amber-200/80 rounded-2xl p-8 text-center shadow-xs">
        <div class="w-12 h-12 mx-auto rounded-2xl bg-gradient-to-br from-amber-500 to-orange-500 text-white flex items-center justify-center shadow-xs mb-3">
          <i data-lucide="user-check" class="w-6 h-6"></i>
        </div>
        <h4 class="text-sm font-bold text-slate-900">Belum ada catatan tindak lanjut yang sesuai</h4>
        <p class="text-xs text-slate-500 mt-1 max-w-md mx-auto">Ubah filter status pembinaan, kata kunci pencarian, atau cakupan kelas untuk melihat catatan pelanggaran lainnya.</p>
        ${hasFilter ? `
          <button type="button" onclick="resetFollowUpFilters()" class="mt-3.5 inline-flex items-center gap-1.5 px-3.5 py-1.5 text-xs font-semibold text-white bg-gradient-to-r from-amber-500 to-orange-500 hover:from-amber-600 hover:to-orange-600 rounded-xl shadow-xs transition-all cursor-pointer">
            <i data-lucide="rotate-ccw" class="w-3.5 h-3.5"></i>
            Tampilkan Semua Status
          </button>
        ` : ''}
      </div>
    `;
    if (window.lucide && typeof window.lucide.createIcons === 'function') window.lucide.createIcons();
    return;
  }

  container.innerHTML = list.map((rec) => {
    const isEditing = activeFollowUpId === rec.id;
    const draft = followUpDrafts[rec.id];
    const idAttr = escDisc(rec.id);
    const topBar = rec.followUpStatus === 'Belum Ditindak'
      ? 'from-rose-500 via-red-500 to-orange-500'
      : (rec.followUpStatus === 'Dalam Pembinaan' ? 'from-amber-400 via-sky-500 to-indigo-500' : 'from-emerald-500 via-teal-500 to-cyan-500');
    const cardBorder = rec.followUpStatus === 'Belum Ditindak'
      ? 'border-rose-200/80'
      : (rec.followUpStatus === 'Dalam Pembinaan' ? 'border-sky-200/80' : 'border-emerald-200/80');
    const statusCls = rec.followUpStatus === 'Belum Ditindak'
      ? 'text-rose-700'
      : (rec.followUpStatus === 'Dalam Pembinaan' ? 'text-sky-700' : 'text-emerald-700');
    const statusIcon = rec.followUpStatus === 'Belum Ditindak'
      ? 'alert-triangle'
      : (rec.followUpStatus === 'Dalam Pembinaan' ? 'clock' : 'check-circle-2');
    const catCls = rec.category === 'Berat'
      ? 'text-rose-700'
      : (rec.category === 'Sedang' ? 'text-amber-700' : 'text-sky-700');
    const avatarGrad = getDiscStudentGrad(rec.studentName);
    const avatarInit = escDisc(getDiscStudentInitials(rec.studentName));

    return `
      <article class="bg-white border ${cardBorder} rounded-2xl overflow-hidden shadow-xs hover:shadow-md transition-shadow">
        <div class="h-1.5 w-full bg-gradient-to-r ${topBar}"></div>
        <div class="p-4 sm:px-5 space-y-3">
          <div class="flex flex-wrap items-start justify-between gap-3">
            <div class="flex items-start gap-3 min-w-0">
              <div aria-hidden="true" class="w-10 h-10 rounded-xl bg-gradient-to-br ${avatarGrad} text-white font-bold text-xs flex items-center justify-center shrink-0 shadow-xs">
                ${avatarInit}
              </div>
              <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-x-1.5 gap-y-0.5 text-xs text-slate-500 leading-snug">
                  <span class="font-bold ${catCls}">${escDisc(rec.categoryLabel)}</span>
                  <span aria-hidden="true">&middot;</span>
                  ${rec.isCompleted ? `<span class="inline-flex items-center gap-1 font-mono tabular-nums font-semibold text-emerald-700"><i data-lucide="lock" class="w-3 h-3 shrink-0"></i><span>0 Point (Terkunci &middot; sebelumnya +${Number(rec.rawPoints) || 0})</span></span>` : `<span class="font-mono tabular-nums font-bold text-indigo-700">+${Number(rec.points) || 0} Point</span>`}
                  <span aria-hidden="true">&middot;</span>
                  <span class="font-medium text-slate-700">${escDisc(rec.className)}</span>
                  <span aria-hidden="true">&middot;</span>
                  <span class="font-mono tabular-nums">${escDisc(rec.date)}</span>
                  <span aria-hidden="true">&middot;</span>
                  <span>Pelapor: ${escDisc(rec.reportedBy)}</span>
                </div>
                <h4 class="text-sm sm:text-base font-bold text-slate-900 mt-0.5 leading-snug">
                  ${escDisc(rec.studentName)}
                  <span class="text-xs font-mono tabular-nums font-normal text-slate-500">(${escDisc(rec.studentNis || '—')})</span>
                </h4>
              </div>
            </div>

            <div class="inline-flex items-center gap-1.5 text-xs font-bold shrink-0 ${statusCls}">
              <i data-lucide="${statusIcon}" class="w-3.5 h-3.5 shrink-0"></i>
              <span>${escDisc(rec.followUpStatus)}</span>
            </div>
          </div>

          <div class="bg-gradient-to-r from-slate-50/90 via-white to-amber-50/40 border border-slate-200/80 rounded-xl px-3.5 py-2.5">
            <div class="text-sm font-semibold text-slate-900 leading-snug">${escDisc(rec.violationName)}</div>
            ${rec.description ? `<p class="text-xs sm:text-sm text-slate-600 mt-1 leading-snug">${escDisc(rec.description)}</p>` : ''}
          </div>

          ${(rec.followUpAction || (rec.followUpAttachments && rec.followUpAttachments.length > 0)) && !isEditing ? `
            <div class="bg-gradient-to-br from-indigo-50/80 via-sky-50/60 to-cyan-50/40 border border-indigo-200/75 rounded-xl px-3.5 py-2.5 space-y-1.5">
              <div class="text-xs font-bold text-indigo-800 flex items-center gap-1.5">
                <i data-lucide="user-check" class="w-3.5 h-3.5 text-indigo-600 shrink-0"></i>
                <span>Tindak Lanjut: ${escDisc(rec.followUpBy || 'Wali Kelas / Guru BK')}${rec.followUpDate ? ' · ' + escDisc(rec.followUpDate) : ''}</span>
              </div>
              ${rec.followUpAction ? `<p class="text-xs sm:text-sm text-slate-700 leading-snug">${escDisc(rec.followUpAction)}</p>` : ''}
              ${rec.followUpAttachments && rec.followUpAttachments.length > 0 ? `
                <div class="pt-1 flex flex-wrap items-center gap-1.5">
                  ${rec.followUpAttachments.map((att) => `
                    <a href="${escDisc(sanitizeDriveHref(att.driveUrl))}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1.5 px-2.5 py-1 text-xs font-medium text-emerald-900 bg-white hover:bg-emerald-50 border border-emerald-200 rounded-lg transition-colors shadow-2xs">
                      <i data-lucide="paperclip" class="w-3 h-3 text-emerald-700 shrink-0"></i>
                      <span class="truncate max-w-[190px]">${escDisc(att.name)}</span>
                      ${att.size ? `<span class="text-[10px] font-mono tabular-nums text-slate-500">(${escDisc(formatAttachmentSize(att.size))})</span>` : ''}
                      <i data-lucide="external-link" class="w-3 h-3 text-emerald-700 shrink-0"></i>
                    </a>
                  `).join('')}
                </div>
              ` : ''}
            </div>
          ` : ''}

          ${DISC_ROLE === 'guru' ? `
            <div class="border-t border-slate-100 pt-2.5">
              ${!isEditing ? `
                <div class="flex flex-wrap items-center justify-end gap-2">
                  <button type="button" onclick="openFollowUpEditor('${idAttr}')" class="inline-flex items-center gap-1.5 px-3.5 py-1.5 text-xs font-semibold text-white bg-gradient-to-r from-indigo-600 to-blue-600 hover:from-indigo-700 hover:to-blue-700 rounded-xl shadow-xs transition-all whitespace-nowrap shrink-0 cursor-pointer">
                    <i data-lucide="pencil" class="w-3.5 h-3.5"></i>
                    ${rec.followUpAction ? 'Ubah Tindak Lanjut' : 'Catat Tindak Lanjut'}
                  </button>
                  ${rec.followUpStatus !== 'Selesai' ? `
                    <button type="button" onclick="saveFollowUp('${idAttr}', 'Selesai', this)" class="inline-flex items-center gap-1.5 px-3.5 py-1.5 text-xs font-semibold text-white bg-gradient-to-r from-emerald-500 to-teal-600 hover:from-emerald-600 hover:to-teal-700 rounded-xl shadow-xs transition-all whitespace-nowrap shrink-0 cursor-pointer">
                      <i data-lucide="check-circle-2" class="w-3.5 h-3.5"></i>
                      Tandai Selesai
                    </button>
                  ` : ''}
                  ${DISC_IS_ADMIN && rec.followUpStatus === 'Selesai' ? `
                    <button type="button" onclick="saveFollowUp('${idAttr}', 'Dalam Pembinaan', this)" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-amber-800 bg-amber-50 hover:bg-amber-100 border border-amber-200 rounded-xl transition-colors whitespace-nowrap shrink-0 cursor-pointer" title="Batalkan status selesai khusus Administrator">
                      <i data-lucide="rotate-ccw" class="w-3.5 h-3.5"></i>
                      Batalkan Selesai
                    </button>
                  ` : ''}
                </div>
              ` : `
                <div class="bg-gradient-to-br from-slate-50/90 via-indigo-50/35 to-sky-50/35 border border-indigo-200/75 rounded-xl p-3.5 space-y-3">
                  <div>
                    <div class="text-xs font-semibold text-indigo-900 mb-1.5">Pilihan Cepat Tindakan Pembinaan</div>
                    <div class="flex flex-wrap gap-1.5">
                      ${QUICK_ACTIONS.map((qa) => `
                        <button type="button" onclick="setFollowUpDraftField('${idAttr}', 'action', '${escDisc(qa)}')" class="px-2.5 py-1 text-xs font-medium text-indigo-800 bg-white hover:bg-indigo-50 border border-indigo-200/80 rounded-lg shadow-2xs transition-colors cursor-pointer">
                          + ${escDisc(qa)}
                        </button>
                      `).join('')}
                    </div>
                  </div>
                  <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                    <div>
                      <label class="block text-xs font-semibold text-slate-700 mb-1">Status Tindak Lanjut</label>
                      <select onchange="setFollowUpDraftField('${idAttr}', 'status', this.value)" class="w-full px-2.5 py-1.5 text-xs font-medium border border-slate-300 rounded-lg bg-white focus:outline-none focus:ring-2 focus:ring-indigo-600">
                        <option value="Belum Ditindak" ${draft.status === 'Belum Ditindak' ? 'selected' : ''}>Belum Ditindak</option>
                        <option value="Dalam Pembinaan" ${draft.status === 'Dalam Pembinaan' ? 'selected' : ''}>Dalam Pembinaan</option>
                        <option value="Selesai" ${draft.status === 'Selesai' ? 'selected' : ''}>Selesai</option>
                      </select>
                    </div>
                    <div>
                      <label class="block text-xs font-semibold text-slate-700 mb-1">Tanggal Tindak Lanjut</label>
                      <input type="date" value="${escDisc(draft.date)}" oninput="setFollowUpDraftField('${idAttr}', 'date', this.value)" class="w-full px-2.5 py-1.5 text-xs font-mono border border-slate-300 rounded-lg bg-white focus:outline-none focus:ring-2 focus:ring-indigo-600">
                    </div>
                    <div>
                      <label class="block text-xs font-semibold text-slate-700 mb-1">Penanggung Jawab</label>
                      <input type="text" value="${escDisc(draft.by)}" oninput="setFollowUpDraftField('${idAttr}', 'by', this.value)" placeholder="Wali Kelas / Guru BK" class="w-full px-2.5 py-1.5 text-xs border border-slate-300 rounded-lg bg-white focus:outline-none focus:ring-2 focus:ring-indigo-600">
                    </div>
                  </div>
                  <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Catatan Tindak Lanjut &amp; Pembinaan</label>
                    <textarea id="fu-ta-${idAttr}" rows="2" oninput="setFollowUpDraftField('${idAttr}', 'action', this.value)" placeholder="Tuliskan langkah pembinaan, hasil konseling, atau kesepakatan dengan siswa/orang tua..." class="w-full px-3 py-2 text-sm border border-slate-300 rounded-lg bg-white focus:outline-none focus:ring-2 focus:ring-indigo-600">${escDisc(draft.action)}</textarea>
                  </div>
                  <div class="bg-emerald-50/55 border border-emerald-200/80 rounded-xl p-3 space-y-2">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                      <div>
                        <div class="text-xs font-semibold text-slate-800 flex items-center gap-1.5">
                          <i data-lucide="paperclip" class="w-3.5 h-3.5 text-emerald-700"></i>
                          <span>Bukti Dokumen / Foto (Google Drive)</span>
                        </div>
                        <p class="text-[11px] text-slate-500 mt-0.5">
                          File otomatis diunggah ke Folder Drive ID: <span class="font-mono text-slate-700">${escDisc(DISC_EVIDENCE_DRIVE_FOLDER_ID)}</span> (Maks. 10 MB per file: foto, PDF, Word, Excel).
                        </p>
                      </div>
                      <label class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold rounded-lg border transition-colors ${(uploadingEvidenceId === rec.id || !DISC_HAS_EVIDENCE_DRIVE_CONFIG) ? 'bg-slate-100 text-slate-400 border-slate-200 cursor-not-allowed' : 'bg-white text-emerald-800 border-emerald-300 hover:bg-emerald-50 cursor-pointer'}">
                        <i data-lucide="${uploadingEvidenceId === rec.id ? 'loader-2' : 'upload'}" class="w-3.5 h-3.5 ${uploadingEvidenceId === rec.id ? 'animate-spin' : ''}"></i>
                        <span>${uploadingEvidenceId === rec.id ? 'Mengunggah ke Drive...' : 'Unggah Bukti Dokumen / Foto'}</span>
                        <input type="file" multiple accept="image/*,.pdf,.doc,.docx,.xls,.xlsx,.txt" ${(uploadingEvidenceId === rec.id || !DISC_HAS_EVIDENCE_DRIVE_CONFIG) ? 'disabled' : ''} onchange="handleDisciplineEvidenceFiles('${idAttr}', this)" class="hidden">
                      </label>
                    </div>
                    ${!DISC_HAS_EVIDENCE_DRIVE_CONFIG ? `
                      <div class="text-[11px] text-amber-800 bg-amber-50 border border-amber-200 rounded-md px-2.5 py-1.5">
                        Koneksi Web App Google Apps Script Drive belum diatur. Silakan buka menu <span class="font-semibold">Backup &amp; Restore</span> untuk mengisi URL Web App Apps Script Google Drive agar bukti dokumen/foto dapat diunggah.
                      </div>
                    ` : ''}
                    ${evidenceUploadErrors[rec.id] ? `
                      <div class="text-xs text-rose-700 bg-rose-50 border border-rose-200 rounded-md px-2.5 py-1.5">${escDisc(evidenceUploadErrors[rec.id])}</div>
                    ` : ''}
                    ${draft.attachments && draft.attachments.length > 0 ? `
                      <div class="space-y-1.5 pt-1">
                        ${draft.attachments.map((att, attIdx) => `
                          <div class="flex flex-wrap items-center justify-between gap-2 bg-white border border-emerald-200 rounded-lg px-2.5 py-1.5 text-xs">
                            <div class="flex items-center gap-2 min-w-0">
                              <i data-lucide="file-text" class="w-3.5 h-3.5 text-emerald-700 shrink-0"></i>
                              <span class="font-medium text-slate-800 truncate">${escDisc(att.name)}</span>
                              ${att.size ? `<span class="text-[11px] font-mono text-slate-500 shrink-0">${escDisc(formatAttachmentSize(att.size))}</span>` : ''}
                            </div>
                            <div class="flex items-center gap-1.5 shrink-0">
                              ${att.driveUrl ? `
                                <a href="${escDisc(sanitizeDriveHref(att.driveUrl))}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1 px-2 py-0.5 text-[11px] font-semibold text-indigo-700 bg-indigo-50 hover:bg-indigo-100 rounded border border-indigo-200">
                                  <span>Lihat di Drive</span>
                                  <i data-lucide="external-link" class="w-3 h-3"></i>
                                </a>
                              ` : ''}
                              <button type="button" onclick="removeDisciplineDraftAttachment('${idAttr}', ${attIdx})" title="Hapus lampiran ini" class="p-1 text-rose-600 hover:bg-rose-50 rounded cursor-pointer">
                                <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                              </button>
                            </div>
                          </div>
                        `).join('')}
                      </div>
                    ` : ''}
                  </div>
                  <div class="flex flex-wrap items-center justify-end gap-2">
                    <button type="button" onclick="closeFollowUpEditor()" class="px-3.5 py-1.5 text-xs font-medium text-slate-700 bg-white hover:bg-slate-100 border border-slate-200 rounded-xl cursor-pointer">Batal</button>
                    <button type="button" ${uploadingEvidenceId === rec.id ? 'disabled' : ''} onclick="saveFollowUp('${idAttr}', '', this)" class="px-4 py-1.5 text-xs font-semibold text-white bg-gradient-to-r from-indigo-600 to-blue-600 hover:from-indigo-700 hover:to-blue-700 disabled:opacity-50 rounded-xl shadow-xs cursor-pointer">Simpan Tindak Lanjut</button>
                  </div>
                </div>
              `}
            </div>
          ` : ''}
        </div>
      </article>
    `;
  }).join('');

  if (window.lucide && typeof window.lucide.createIcons === 'function') window.lucide.createIcons();
}

/* === DATA POINT SISWA === */
function getPointRows() {
  const allowed = getAllowedTopClassIds();
  const selectedStudentId = document.getElementById('disc-student-filter')?.value || 'ALL';
  const mergedRecords = getMergedDisciplineRecords();
  const activeStudents = DISC_STUDENTS.filter((s) => {
    if (s.status !== 'Aktif') return false;
    if (allowed && !allowed.has(s.classId)) return false;
    if (selectedStudentId !== 'ALL' && s.id !== selectedStudentId) return false;
    return true;
  });
  return activeStudents.map((stu) => {
    const clsName = findClass(stu.classId)?.name || '—';
    const stuNameNorm = String(stu.name || '').trim().toLowerCase();
    const clsNameNorm = String(clsName || '').trim().toLowerCase();
    const stuRecs = mergedRecords.filter((r) =>
      !r.isCompleted &&
      (r.studentId === stu.id ||
        (String(r.studentName || '').trim().toLowerCase() === stuNameNorm &&
          String(r.className || '').trim().toLowerCase() === clsNameNorm))
    );
    const ringan = stuRecs.filter((r) => r.category === 'Ringan').length;
    const sedang = stuRecs.filter((r) => r.category === 'Sedang').length;
    const berat = stuRecs.filter((r) => r.category === 'Berat').length;
    const totalPoints = stuRecs.reduce((sum, r) => sum + (Number(r.points) || 0), 0);
    return { student: stu, className: clsName, ringan, sedang, berat, count: stuRecs.length, totalPoints };
  }).sort((a, b) => b.totalPoints - a.totalPoints || String(a.student.name).localeCompare(String(b.student.name), 'id'));
}

let pointTierFilter = 'ALL';
let pointSearchQuery = '';

function togglePointTierFilter(tier) {
  pointTierFilter = (pointTierFilter === tier) ? 'ALL' : tier;
  renderPointSection();
}

function resetPointTierFilter() {
  pointTierFilter = 'ALL';
  renderPointSection();
}

function setPointSearch(val) {
  pointSearchQuery = String(val || '');
  const clearBtn = document.getElementById('point-search-clear');
  if (clearBtn) clearBtn.classList.toggle('hidden', pointSearchQuery.trim() === '');
  renderPointSection();
}

function clearPointSearch() {
  const inp = document.getElementById('point-search-input');
  if (inp) inp.value = '';
  setPointSearch('');
}

function renderPointSection() {
  const allRows = getPointRows();
  let safeCount = 0;
  let waliCount = 0;
  let bkCount = 0;
  let beratCount = 0;
  let cleanCount = 0;
  allRows.forEach((row) => {
    const p = Number(row.totalPoints) || 0;
    if (p === 0) cleanCount++;
    if (p <= 15) safeCount++;
    else if (p <= 40) waliCount++;
    else if (p <= 75) bkCount++;
    else beratCount++;
  });

  const elHeroTot = document.getElementById('point-hero-total');
  const elHeroClean = document.getElementById('point-hero-clean');
  const elHeroFlag = document.getElementById('point-hero-flagged');
  if (elHeroTot) elHeroTot.textContent = String(allRows.length);
  if (elHeroClean) elHeroClean.textContent = String(cleanCount);
  if (elHeroFlag) elHeroFlag.textContent = String(allRows.length - cleanCount);

  const elSafe = document.getElementById('point-tier-count-safe');
  const elWali = document.getElementById('point-tier-count-wali');
  const elBk = document.getElementById('point-tier-count-bk');
  const elBerat = document.getElementById('point-tier-count-berat');
  if (elSafe) elSafe.textContent = String(safeCount);
  if (elWali) elWali.textContent = String(waliCount);
  if (elBk) elBk.textContent = String(bkCount);
  if (elBerat) elBerat.textContent = String(beratCount);

  const ringClasses = {
    safe: ['ring-2', 'ring-emerald-500', 'border-emerald-400', 'shadow-sm'],
    wali: ['ring-2', 'ring-sky-500', 'border-sky-400', 'shadow-sm'],
    bk: ['ring-2', 'ring-amber-500', 'border-amber-400', 'shadow-sm'],
    berat: ['ring-2', 'ring-rose-500', 'border-rose-400', 'shadow-sm'],
  };
  document.querySelectorAll('.point-tier-card').forEach((card) => {
    const key = card.getAttribute('data-point-tier');
    const active = pointTierFilter === key;
    card.setAttribute('aria-pressed', active ? 'true' : 'false');
    const classes = ringClasses[key] || [];
    classes.forEach((cls) => card.classList.toggle(cls, active));
  });

  const resetBtn = document.getElementById('point-tier-reset-btn');
  const resetCnt = document.getElementById('point-tier-reset-count');
  if (resetBtn) resetBtn.classList.toggle('hidden', pointTierFilter === 'ALL');
  if (resetCnt) resetCnt.textContent = String(allRows.length);

  const q = pointSearchQuery.trim().toLowerCase();
  const rows = allRows.filter((row) => {
    const p = Number(row.totalPoints) || 0;
    const matchTier =
      pointTierFilter === 'ALL'
        ? true
        : (pointTierFilter === 'safe'
          ? p <= 15
          : (pointTierFilter === 'wali'
            ? (p >= 16 && p <= 40)
            : (pointTierFilter === 'bk' ? (p >= 41 && p <= 75) : p > 75)));
    if (!matchTier) return false;
    if (!q) return true;
    return String(row.student.name || '').toLowerCase().includes(q)
      || String(row.student.nis || '').toLowerCase().includes(q)
      || String(row.student.nisn || '').toLowerCase().includes(q)
      || String(row.className || '').toLowerCase().includes(q);
  });

  const sub = document.getElementById('points-subtitle');
  const tbody = document.getElementById('points-tbody');
  if (sub) {
    sub.innerHTML = `Menampilkan <span class="font-mono tabular-nums font-semibold text-indigo-800">${rows.length}</span> dari <span class="font-mono tabular-nums font-semibold">${allRows.length}</span> siswa aktif, diurutkan dari total point tertinggi`;
  }
  if (!tbody) return;
  if (rows.length === 0) {
    const emptyMsg = (q || pointTierFilter !== 'ALL')
      ? 'Tidak ada data siswa yang cocok dengan filter kategori/pencarian.'
      : 'Tidak ada data siswa aktif yang sesuai dengan filter.';
    tbody.innerHTML = `<tr><td colspan="11" class="py-10 text-center text-xs text-slate-500 bg-gradient-to-r from-indigo-50/35 via-slate-50/50 to-violet-50/35">${emptyMsg}</td></tr>`;
    return;
  }
  tbody.innerHTML = rows.map((row, idx) => {
    const g = getPointGuidance(row.totalPoints);
    const pts = Number(row.totalPoints) || 0;
    const barPct = pts === 0 ? 0 : Math.min(100, Math.max(8, Math.round((pts / 100) * 100)));
    const initial = escDisc((String(row.student.name || '?').trim().charAt(0) || '?').toUpperCase());
    const tierStyle = pts === 0
      ? {
          row: 'hover:bg-emerald-50/35',
          avatar: 'from-emerald-500 to-teal-500',
          badge: 'bg-emerald-50 text-emerald-800 border-emerald-200',
          dot: 'bg-emerald-500',
          pointChip: 'bg-emerald-50 text-emerald-800 border-emerald-200',
          bar: 'from-emerald-400 to-teal-500',
        }
      : (pts <= 15
        ? {
            row: 'bg-sky-50/25 hover:bg-sky-50/60',
            avatar: 'from-sky-500 to-blue-600',
            badge: 'bg-sky-50 text-sky-800 border-sky-200',
            dot: 'bg-sky-500',
            pointChip: 'bg-sky-50 text-sky-800 border-sky-200',
            bar: 'from-sky-400 to-blue-500',
          }
        : (pts <= 40
          ? {
              row: 'bg-amber-50/30 hover:bg-amber-50/65',
              avatar: 'from-amber-500 to-orange-500',
              badge: 'bg-amber-50 text-amber-800 border-amber-200',
              dot: 'bg-amber-500',
              pointChip: 'bg-amber-50 text-amber-800 border-amber-200',
              bar: 'from-amber-400 to-orange-500',
            }
          : (pts <= 75
            ? {
                row: 'bg-orange-50/35 hover:bg-orange-50/70',
                avatar: 'from-orange-500 to-rose-500',
                badge: 'bg-orange-50 text-orange-800 border-orange-200',
                dot: 'bg-orange-500',
                pointChip: 'bg-orange-50 text-orange-800 border-orange-200',
                bar: 'from-orange-500 to-rose-500',
              }
            : {
                row: 'bg-rose-50/45 hover:bg-rose-50/80',
                avatar: 'from-rose-600 to-red-600',
                badge: 'bg-gradient-to-r from-rose-500 to-red-600 text-white border-transparent shadow-2xs',
                dot: 'bg-amber-200',
                pointChip: 'bg-rose-100 text-rose-800 border-rose-300',
                bar: 'from-rose-500 to-red-600',
              })));
    const rankClass = (pts > 0 && idx === 0)
      ? 'bg-gradient-to-br from-rose-500 to-red-600 text-white shadow-2xs'
      : ((pts > 0 && idx === 1)
        ? 'bg-gradient-to-br from-orange-500 to-amber-500 text-white shadow-2xs'
        : ((pts > 0 && idx === 2)
          ? 'bg-gradient-to-br from-amber-400 to-yellow-500 text-amber-950 shadow-2xs'
          : 'bg-slate-100 text-slate-600'));
    const ringanCls = row.ringan > 0 ? 'bg-sky-100 text-sky-800 border border-sky-200' : 'text-slate-400';
    const sedangCls = row.sedang > 0 ? 'bg-amber-100 text-amber-800 border border-amber-200' : 'text-slate-400';
    const beratCls = row.berat > 0 ? 'bg-rose-100 text-rose-800 border border-rose-200' : 'text-slate-400';
    return `
      <tr class="${tierStyle.row} transition-colors">
        <td class="py-2 px-3 text-center">
          <span class="inline-flex items-center justify-center w-6 h-6 rounded-lg text-[11px] font-mono tabular-nums font-bold ${rankClass}">${idx + 1}</span>
        </td>
        <td class="py-2 px-3 font-mono tabular-nums text-xs text-slate-600 whitespace-nowrap">${escDisc(row.student.nis)}</td>
        <td class="py-2 px-3 font-mono tabular-nums text-xs text-slate-500 whitespace-nowrap">${escDisc(row.student.nisn || '—')}</td>
        <td class="py-2 px-3">
          <div class="flex items-center gap-2 min-w-0">
            <span class="w-7 h-7 rounded-lg bg-gradient-to-br ${tierStyle.avatar} text-white text-xs font-bold inline-flex items-center justify-center shrink-0 shadow-2xs">${initial}</span>
            <span class="font-bold text-xs sm:text-[13px] text-slate-900 truncate max-w-[200px]">${escDisc(row.student.name)}</span>
          </div>
        </td>
        <td class="py-2 px-3 whitespace-nowrap">
          <span class="inline-flex px-2 py-0.5 rounded-md bg-indigo-50 text-indigo-800 border border-indigo-200/80 text-[11px] font-semibold">${escDisc(row.className)}</span>
        </td>
        <td class="py-2 px-2.5 text-center">
          <span class="inline-flex items-center justify-center min-w-[24px] px-1.5 py-0.5 rounded-md text-[11px] font-mono tabular-nums font-bold ${ringanCls}">${row.ringan}</span>
        </td>
        <td class="py-2 px-2.5 text-center">
          <span class="inline-flex items-center justify-center min-w-[24px] px-1.5 py-0.5 rounded-md text-[11px] font-mono tabular-nums font-bold ${sedangCls}">${row.sedang}</span>
        </td>
        <td class="py-2 px-2.5 text-center">
          <span class="inline-flex items-center justify-center min-w-[24px] px-1.5 py-0.5 rounded-md text-[11px] font-mono tabular-nums font-bold ${beratCls}">${row.berat}</span>
        </td>
        <td class="py-2 px-2.5 text-center font-mono tabular-nums text-xs font-semibold text-slate-700">${row.count}</td>
        <td class="py-2 px-3 text-right whitespace-nowrap">
          <div class="inline-flex flex-col items-end gap-1">
            <span class="inline-flex items-center px-2 py-0.5 rounded-lg border text-xs font-mono tabular-nums font-extrabold ${tierStyle.pointChip}">${pts} pt</span>
            <div class="w-16 h-1 rounded-full bg-slate-200/80 overflow-hidden">
              <div class="h-full rounded-full bg-gradient-to-r ${tierStyle.bar}" style="width: ${barPct}%"></div>
            </div>
          </div>
        </td>
        <td class="py-2 px-3 whitespace-nowrap">
          <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg border text-[11px] font-bold ${tierStyle.badge}">
            <span class="w-1.5 h-1.5 rounded-full shrink-0 ${tierStyle.dot}"></span>
            ${escDisc(g.label)}
          </span>
        </td>
      </tr>
    `;
  }).join('');
}

function exportPointsCsv() {
  const rows = getPointRows();
  const headers = ['No', 'NIS', 'Nama Siswa', 'Kelas', 'Ringan', 'Sedang', 'Berat', 'Total Pelanggaran', 'Total Point', 'Status Pembinaan'];
  const csvRows = rows.map((row, idx) => [
    idx + 1,
    row.student.nis,
    row.student.name,
    row.className,
    row.ringan,
    row.sedang,
    row.berat,
    row.count,
    row.totalPoints,
    getPointGuidance(row.totalPoints).label,
  ]);
  SKSD.exportCsv('Data_Point_Kedisiplinan.csv', headers, csvRows);
}

function initYearOptions() {
  const yrSel = document.getElementById('recap-year');
  if (!yrSel) return;
  const set = new Set([DISC_TODAY.slice(0, 4)]);
  DISC_RECORDS.forEach((r) => {
    const yr = String(r.date || '').slice(0, 4);
    if (/^\d{4}$/.test(yr)) set.add(yr);
  });
  const years = Array.from(set).sort((a, b) => b.localeCompare(a));
  yrSel.innerHTML = years.map((yr) => `<option value="${escDisc(yr)}">Tahun ${escDisc(yr)}</option>`).join('');
}

function renderDisciplineSection() {
  updateSummaryStrip();
  if (DISC_SECTION === 'kategori') renderRulesTable();
  else if (DISC_SECTION === 'catat') {
    renderCatatLivePreview();
    renderCatatRecentFeed();
  }
  else if (DISC_SECTION === 'harian' || DISC_SECTION === 'bulanan' || DISC_SECTION === 'tahunan') renderPelanggaranSection(DISC_SECTION);
  else if (DISC_SECTION === 'tindak-lanjut') renderFollowUpSection();
  else renderPointSection();
}

populateTopClassFilter(DISC_DEFAULT_CLASS_ID);
populateTopStudentFilter(false, DISC_DEFAULT_STUDENT_ID);
initYearOptions();
renderDisciplineSection();
</script>
