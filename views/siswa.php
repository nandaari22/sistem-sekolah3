<?php
declare(strict_types=1);

$classes = $state['classes'];
$students = $state['students'];
$initialClassFilter = (string)($_GET['classId'] ?? 'ALL');
$rawUserRole = strtolower(trim((string)($user['role'] ?? '')));
$isReadOnlyRole = in_array($rawUserRole, ['siswa', 'sekretaris'], true);
$stuLockTooltip = 'Terkunci · Akun Siswa & Sekretaris hanya dapat melihat data';

$gradeLevels = [];
foreach ($classes as $c) {
    $gl = trim((string)($c['gradeLevel'] ?? '')) ?: 'Lainnya';
    if (!in_array($gl, $gradeLevels, true)) {
        $gradeLevels[] = $gl;
    }
}
$rankGrade = static function (string $lvl): int {
    $map = ['I'=>1,'II'=>2,'III'=>3,'IV'=>4,'V'=>5,'VI'=>6,'VII'=>7,'VIII'=>8,'IX'=>9,'X'=>10,'XI'=>11,'XII'=>12];
    if (preg_match('/\b(XII|XI|X|IX|VIII|VII|VI|V|IV|III|II|I)\b/i', $lvl, $m)) {
        return $map[strtoupper($m[1])] ?? 99;
    }
    if (preg_match('/\d+/', $lvl, $m)) {
        return (int)$m[0];
    }
    return 999;
};
usort($gradeLevels, static fn (string $a, string $b): int => ($rankGrade($a) <=> $rankGrade($b)) ?: strcmp($a, $b));

$classMap = [];
foreach ($classes as $c) {
    $classMap[$c['id']] = $c;
}
$preferredClassId = trim((string)($user['classId'] ?? ''));
$isLockClass = !empty($isLoginSelectionLocked) && $preferredClassId !== '' && isset($classMap[$preferredClassId]);
if ($isLockClass) {
    $initialClassFilter = $preferredClassId;
} elseif (($_GET['classId'] ?? '') === '' && $preferredClassId !== '' && isset($classMap[$preferredClassId])) {
    $initialClassFilter = $preferredClassId;
}

$initialGrade = $gradeLevels[0] ?? '';
if ($initialClassFilter !== 'ALL' && isset($classMap[$initialClassFilter])) {
    $initialGrade = trim((string)($classMap[$initialClassFilter]['gradeLevel'] ?? '')) ?: 'Lainnya';
}

$totalStudents = count($students);
$activeStudents = count(array_filter($students, static fn (array $s): bool => ($s['status'] ?? 'Aktif') === 'Aktif'));
$maleStudents = count(array_filter($students, static fn (array $s): bool => ($s['gender'] ?? 'L') === 'L'));
$femaleStudents = count(array_filter($students, static fn (array $s): bool => ($s['gender'] ?? 'L') === 'P'));
$activePct = $totalStudents > 0 ? (int)round(($activeStudents / $totalStudents) * 100) : 0;
$malePct = $totalStudents > 0 ? (int)round(($maleStudents / $totalStudents) * 100) : 0;
$femalePct = $totalStudents > 0 ? (int)round(($femaleStudents / $totalStudents) * 100) : 0;
$academicYearLabel = trim((string)($state['activeAcademicYear'] ?? ($state['academicYear'] ?? '2026/2027')));

$getStuInitials = static function (string $fullName): string {
    $parts = preg_split('/\s+/', trim($fullName)) ?: [];
    $parts = array_values(array_filter($parts, static fn ($p) => $p !== ''));
    if (count($parts) === 0) return 'S';
    if (count($parts) === 1) return strtoupper(mb_substr($parts[0], 0, 2));
    return strtoupper(mb_substr($parts[0], 0, 1) . mb_substr($parts[count($parts) - 1], 0, 1));
};

$getStuAvatarGrad = static function (string $seed, string $g): string {
    $maleGrads = [
        'from-blue-500 to-indigo-600',
        'from-cyan-500 to-teal-600',
        'from-sky-500 to-blue-600',
        'from-emerald-500 to-teal-600',
    ];
    $femaleGrads = [
        'from-rose-500 to-pink-600',
        'from-fuchsia-500 to-purple-600',
        'from-amber-500 to-rose-500',
        'from-violet-500 to-fuchsia-600',
    ];
    $list = $g === 'P' ? $femaleGrads : $maleGrads;
    $idx = abs(crc32($seed)) % count($list);
    return $list[$idx];
};
?>
<style id="stu-page-style">
@keyframes stuFadeUp {
  0% { opacity: 0; transform: translateY(10px); }
  100% { opacity: 1; transform: translateY(0); }
}
@keyframes stuFloatOrb {
  0%, 100% { transform: translate3d(0, 0, 0) scale(1); }
  50% { transform: translate3d(10px, -8px, 0) scale(1.06); }
}
@keyframes stuFloatOrbReverse {
  0%, 100% { transform: translate3d(0, 0, 0) scale(1); }
  50% { transform: translate3d(-10px, 8px, 0) scale(1.05); }
}
@keyframes stuShimmerSweep {
  0% { transform: translateX(-100%); }
  100% { transform: translateX(100%); }
}
.stu-fade-up { animation: stuFadeUp 0.45s cubic-bezier(.16,1,.3,1) both; }
.stu-float-orb { animation: stuFloatOrb 9s ease-in-out infinite; }
.stu-float-orb-reverse { animation: stuFloatOrbReverse 11s ease-in-out infinite; }
.stu-shimmer-sweep { animation: stuShimmerSweep 6s ease-in-out infinite; }
@media (prefers-reduced-motion: reduce) {
  .stu-fade-up, .stu-float-orb, .stu-float-orb-reverse, .stu-shimmer-sweep { animation: none !important; }
}
</style>

<div class="space-y-4">
  <!-- Vibrant Animated Emerald-Teal-Cyan Hero Header -->
  <div class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-emerald-600 via-teal-600 to-cyan-600 nav-animated-gradient text-white shadow-lg shadow-teal-900/15 stu-fade-up">
    <div class="pointer-events-none absolute -top-12 -right-12 w-56 h-56 rounded-full bg-amber-300/25 blur-3xl stu-float-orb" aria-hidden="true"></div>
    <div class="pointer-events-none absolute -bottom-14 -left-10 w-52 h-52 rounded-full bg-sky-300/25 blur-3xl stu-float-orb-reverse" aria-hidden="true"></div>
    <div class="pointer-events-none absolute inset-0 bg-gradient-to-r from-transparent via-white/10 to-transparent stu-shimmer-sweep" aria-hidden="true"></div>

    <div class="relative p-5 sm:px-6 sm:py-5 flex flex-col gap-4">
      <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3">
        <div class="flex items-start gap-3.5">
          <div class="w-11 h-11 rounded-xl bg-white/15 backdrop-blur-md border border-white/25 flex items-center justify-center shrink-0 shadow-sm">
            <i data-lucide="graduation-cap" class="w-6 h-6 text-amber-200"></i>
          </div>
          <div>
            <div class="flex flex-wrap items-center gap-2">
              <h2 class="text-xl sm:text-2xl font-extrabold tracking-tight text-white">Data Siswa</h2>
              <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-white/15 border border-white/25 text-[11px] font-semibold text-amber-100">
                <i data-lucide="sparkles" class="w-3 h-3 text-amber-200"></i>
                TA <?= e($academicYearLabel) ?>
              </span>
            </div>
            <p class="text-xs sm:text-sm text-emerald-50/90 mt-1">
              Direktori induk peserta didik per tingkat kelas lengkap dengan NIS, NISN, status akademik, dan kontak wali murid.
            </p>
          </div>
        </div>

        <div class="flex flex-wrap items-center gap-4 text-xs text-white/90 shrink-0">
          <div class="flex items-center gap-1.5">
            <i data-lucide="users" class="w-4 h-4 text-amber-200"></i>
            <span class="font-mono tabular-nums font-bold text-white"><?= $totalStudents ?></span>
            <span class="text-emerald-100">Siswa</span>
          </div>
          <div class="h-3.5 w-px bg-white/25"></div>
          <div class="flex items-center gap-1.5">
            <i data-lucide="user-check" class="w-4 h-4 text-cyan-200"></i>
            <span class="font-mono tabular-nums font-bold text-white"><?= count($classes) ?></span>
            <span class="text-emerald-100">Rombel</span>
          </div>
        </div>
      </div>

      <!-- Bottom: Summary & Tombol Fungsi di Bawah -->
      <div class="border-t border-white/20 pt-3.5 flex flex-wrap items-center justify-between gap-2.5">
        <div class="text-xs font-mono tabular-nums font-medium text-emerald-50/95">
          Menampilkan <span id="stu-hero-shown" class="font-bold text-white"><?= $totalStudents ?></span> dari <span class="font-bold text-white"><?= $totalStudents ?></span> siswa terdaftar
        </div>

        <div class="flex flex-wrap items-center gap-2">
          <?php if ($isReadOnlyRole): ?>
            <button type="button" disabled title="<?= e($stuLockTooltip) ?>" class="inline-flex items-center gap-1.5 px-3 py-2 text-xs font-semibold text-white/60 bg-white/10 border border-white/15 rounded-xl whitespace-nowrap shrink-0 cursor-not-allowed opacity-75">
              <i data-lucide="lock" class="w-3.5 h-3.5"></i>
              Template Excel
            </button>
            <button type="button" disabled title="<?= e($stuLockTooltip) ?>" class="inline-flex items-center gap-1.5 px-3.5 py-2 text-xs font-semibold text-white/60 bg-white/10 border border-white/15 rounded-xl whitespace-nowrap shrink-0 cursor-not-allowed opacity-75">
              <i data-lucide="lock" class="w-4 h-4"></i>
              Impor Excel
            </button>
            <?php if (!$isLockClass && count($state['academicYears'] ?? []) > 0): ?>
              <button type="button" disabled title="<?= e($stuLockTooltip) ?>" class="inline-flex items-center gap-1.5 px-3.5 py-2 text-xs font-semibold text-white/60 bg-white/10 border border-white/15 rounded-xl whitespace-nowrap shrink-0 cursor-not-allowed opacity-75">
                <i data-lucide="lock" class="w-3.5 h-3.5"></i>
                Tarik Data
              </button>
            <?php endif; ?>
            <button type="button" disabled title="<?= e($stuLockTooltip) ?>" class="inline-flex items-center gap-1.5 px-4 py-2 text-xs font-bold text-white/60 bg-white/10 border border-white/15 rounded-xl whitespace-nowrap shrink-0 cursor-not-allowed opacity-75">
              <i data-lucide="lock" class="w-4 h-4"></i>
              Tambah Siswa
            </button>
            <button type="button" disabled title="<?= e($stuLockTooltip) ?>" class="inline-flex items-center gap-1.5 px-3.5 py-2 text-xs font-semibold text-white/60 bg-white/10 border border-white/15 rounded-xl whitespace-nowrap shrink-0 cursor-not-allowed opacity-75">
              <i data-lucide="lock" class="w-3.5 h-3.5"></i>
              Hapus Semua
            </button>
          <?php else: ?>
            <button type="button" onclick="downloadStuTemplate()" class="inline-flex items-center gap-1.5 px-3 py-2 text-xs font-semibold text-white bg-white/15 hover:bg-white/25 border border-white/25 backdrop-blur-sm rounded-xl transition-all whitespace-nowrap shrink-0 cursor-pointer">
              <i data-lucide="download" class="w-3.5 h-3.5 text-amber-200"></i>
              Template Excel
            </button>
            <?php if ($role === 'guru'): ?>
              <label class="inline-flex items-center gap-1.5 px-3.5 py-2 text-xs font-semibold text-emerald-950 bg-emerald-100 hover:bg-white border border-emerald-200/80 rounded-xl shadow-xs transition-all whitespace-nowrap shrink-0 <?= count($classes) === 0 ? 'opacity-50 pointer-events-none' : 'cursor-pointer' ?>">
                <i data-lucide="file-spreadsheet" class="w-4 h-4 text-emerald-700"></i>
                <span id="stu-import-label">Impor Excel</span>
                <input type="file" accept=".xlsx,.xls,.csv" <?= count($classes) === 0 ? 'disabled' : '' ?> onchange="importStuExcel(event)" class="hidden">
              </label>
              <?php if (!$isLockClass && count($state['academicYears'] ?? []) > 0): ?>
                <button type="button" onclick="openPromotePullModal()" class="inline-flex items-center gap-1.5 px-3.5 py-2 text-xs font-semibold text-amber-950 bg-amber-100 hover:bg-white border border-amber-200 rounded-xl shadow-xs transition-all whitespace-nowrap shrink-0 cursor-pointer">
                  <i data-lucide="database-zap" class="w-3.5 h-3.5 text-amber-700"></i>
                  Tarik Data
                </button>
              <?php endif; ?>
              <button type="button" onclick="openStudentForm()" <?= count($classes) === 0 ? 'disabled' : '' ?> class="nav-cta-shimmer inline-flex items-center gap-1.5 px-4 py-2 text-xs font-bold text-white bg-gradient-to-r from-amber-500 via-orange-500 to-rose-500 hover:from-amber-400 hover:to-rose-500 disabled:opacity-50 rounded-xl shadow-md shadow-amber-900/25 transition-all whitespace-nowrap shrink-0 cursor-pointer">
                <i data-lucide="plus" class="w-4 h-4"></i>
                Tambah Siswa
              </button>
              <?php if ($isAdmin): ?>
                <button type="button" onclick="toggleStuConfirmDeleteAll(true)" <?= $totalStudents === 0 ? 'disabled' : '' ?> class="inline-flex items-center gap-1.5 px-3.5 py-2 text-xs font-semibold text-white bg-rose-500/85 hover:bg-rose-500 border border-rose-300/40 disabled:opacity-50 rounded-xl shadow-xs transition-all whitespace-nowrap shrink-0 cursor-pointer">
                  <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                  Hapus Semua
                </button>
              <?php endif; ?>
            <?php endif; ?>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <div class="h-1 w-full bg-gradient-to-r from-amber-400 via-rose-500 via-violet-500 to-sky-400"></div>
  </div>

  <?php if ($isReadOnlyRole): ?>
    <div class="bg-amber-50/90 border border-amber-200 rounded-2xl px-4 py-2.5 flex items-center gap-2.5 text-xs text-amber-900 shadow-2xs">
      <i data-lucide="lock" class="w-4 h-4 text-amber-600 shrink-0"></i>
      <span>
        <strong>Mode Lihat Saja (Akun Siswa &amp; Sekretaris):</strong> Seluruh tombol fungsi pada menu Data Siswa dikunci. Anda hanya dapat melihat dan mencari daftar peserta didik.
      </span>
    </div>
  <?php endif; ?>

  <!-- Compact 4-Column KPI Strip -->
  <div class="grid grid-cols-2 xl:grid-cols-4 gap-2.5">
    <div class="bg-white border border-emerald-200/80 rounded-xl px-3.5 py-2.5 shadow-xs flex items-center justify-between gap-2.5 hover:border-emerald-300 transition-colors">
      <div class="min-w-0">
        <div class="text-[11px] font-semibold text-emerald-700 truncate">Total Siswa</div>
        <div class="text-xl font-extrabold text-slate-900 font-mono tabular-nums leading-tight mt-0.5"><?= $totalStudents ?></div>
        <div class="text-[11px] text-slate-500 truncate">Di <?= count($classes) ?> kelas</div>
      </div>
      <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-emerald-500 to-teal-600 text-white flex items-center justify-center shrink-0 shadow-xs">
        <i data-lucide="users" class="w-4 h-4"></i>
      </div>
    </div>

    <div class="bg-white border border-cyan-200/80 rounded-xl px-3.5 py-2.5 shadow-xs flex flex-col justify-center gap-1.5 hover:border-cyan-300 transition-colors">
      <div class="flex items-center justify-between gap-2">
        <div class="min-w-0">
          <div class="text-[11px] font-semibold text-cyan-700 truncate">Siswa Aktif</div>
          <div class="flex items-baseline gap-1.5 mt-0.5">
            <span class="text-xl font-extrabold text-slate-900 font-mono tabular-nums leading-tight"><?= $activeStudents ?></span>
            <span class="text-[11px] font-mono font-bold text-cyan-700"><?= $activePct ?>%</span>
          </div>
        </div>
        <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-cyan-500 to-sky-600 text-white flex items-center justify-center shrink-0 shadow-xs">
          <i data-lucide="check-circle-2" class="w-4 h-4"></i>
        </div>
      </div>
      <div class="h-1.5 w-full bg-cyan-100 rounded-md overflow-hidden">
        <div class="h-full bg-gradient-to-r from-emerald-500 to-cyan-500 transition-all duration-500" style="width: <?= $activePct ?>%"></div>
      </div>
    </div>

    <div class="bg-white border border-indigo-200/80 rounded-xl px-3.5 py-2.5 shadow-xs flex items-center justify-between gap-2.5 hover:border-indigo-300 transition-colors">
      <div class="min-w-0">
        <div class="text-[11px] font-semibold text-indigo-700 truncate">Laki-laki (L)</div>
        <div class="text-xl font-extrabold text-slate-900 font-mono tabular-nums leading-tight mt-0.5"><?= $maleStudents ?></div>
        <div class="text-[11px] text-slate-500 truncate"><?= $malePct ?>% siswa</div>
      </div>
      <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-indigo-500 to-blue-600 text-white flex items-center justify-center shrink-0 shadow-xs">
        <span class="text-xs font-extrabold">L</span>
      </div>
    </div>

    <div class="bg-white border border-rose-200/80 rounded-xl px-3.5 py-2.5 shadow-xs flex items-center justify-between gap-2.5 hover:border-rose-300 transition-colors">
      <div class="min-w-0">
        <div class="text-[11px] font-semibold text-rose-700 truncate">Perempuan (P)</div>
        <div class="text-xl font-extrabold text-slate-900 font-mono tabular-nums leading-tight mt-0.5"><?= $femaleStudents ?></div>
        <div class="text-[11px] text-slate-500 truncate"><?= $femalePct ?>% siswi</div>
      </div>
      <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-rose-500 to-pink-600 text-white flex items-center justify-center shrink-0 shadow-xs">
        <span class="text-xs font-extrabold">P</span>
      </div>
    </div>
  </div>

  <?php if ($isAdmin && !$isReadOnlyRole): ?>
    <div id="stu-delete-all-banner" class="hidden bg-rose-50 border border-rose-200 rounded-2xl p-4 sm:px-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 shadow-xs">
      <div class="text-xs text-rose-900">
        <span class="font-bold">Konfirmasi Hapus Semua Data Siswa: </span>
        Seluruh <?= $totalStudents ?> data siswa akan dihapus beserta catatan absensi, nilai, pelanggaran, dan rapor STS siswa terkait.
      </div>
      <div class="flex items-center gap-2 shrink-0">
        <button type="button" onclick="toggleStuConfirmDeleteAll(false)" class="px-3 py-1.5 text-xs font-semibold text-slate-700 bg-white hover:bg-slate-100 border border-slate-300 rounded-lg cursor-pointer">Batal</button>
        <button type="button" onclick="confirmDeleteAllStudents()" class="inline-flex items-center gap-1.5 px-3.5 py-1.5 text-xs font-semibold text-white bg-rose-600 hover:bg-rose-700 rounded-lg cursor-pointer">
          <i data-lucide="trash-2" class="w-3.5 h-3.5"></i> Ya, Hapus Semua
        </button>
      </div>
    </div>
  <?php endif; ?>

  <div id="stu-import-notice" class="hidden rounded-xl border px-4 py-3 text-xs flex items-center justify-between gap-3">
    <span id="stu-import-notice-text" class="font-medium"></span>
    <button type="button" onclick="document.getElementById('stu-import-notice').classList.add('hidden')" class="p-1 hover:bg-black/5 rounded-md cursor-pointer shrink-0">
      <i data-lucide="x" class="w-3.5 h-3.5"></i>
    </button>
  </div>

  <!-- Filters Toolbar: 1. Pilih Tingkat -> 2. Pilih Kelas + Cari -->
  <div class="bg-white border border-teal-200/80 rounded-2xl overflow-hidden shadow-xs">
    <div class="h-1 w-full bg-gradient-to-r from-emerald-500 via-teal-500 to-cyan-500"></div>
    <div class="p-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 items-end">
      <div class="lg:col-span-4">
        <div class="flex items-center justify-between gap-2 mb-1.5">
          <label for="students-grade-filter" class="block text-xs font-semibold text-teal-900">1. Pilih Tingkat Kelas</label>
          <?php if ($isLockClass): ?>
            <span class="inline-flex items-center gap-1 px-1.5 py-0.5 text-[10px] font-semibold bg-amber-50 text-amber-800 border border-amber-200 rounded-md">
              <i data-lucide="lock" class="w-2.5 h-2.5"></i> Terkunci
            </span>
          <?php endif; ?>
        </div>
        <select id="students-grade-filter" onchange="onStuGradeChange()" <?= $isLockClass ? 'disabled' : '' ?> class="w-full px-3 py-2 text-sm border border-teal-200 rounded-xl bg-teal-50/30 text-slate-800 font-medium disabled:bg-slate-100 disabled:text-slate-600 disabled:cursor-not-allowed focus:outline-none focus:ring-2 focus:ring-teal-500 focus:bg-white transition-colors">
          <?php foreach ($gradeLevels as $lvl):
            $cntLvl = count(array_filter($students, static fn (array $s) => ($classMap[$s['classId']]['gradeLevel'] ?? 'Lainnya') === $lvl));
          ?>
            <option value="<?= e($lvl) ?>" <?= $initialGrade === $lvl ? 'selected' : '' ?>><?= e($lvl) ?> (<?= $cntLvl ?> siswa)</option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="lg:col-span-4">
        <div class="flex items-center justify-between gap-2 mb-1.5">
          <label for="students-class-filter" class="block text-xs font-semibold text-teal-900">2. Pilih Kelas</label>
          <?php if ($isLockClass): ?>
            <span class="inline-flex items-center gap-1 px-1.5 py-0.5 text-[10px] font-semibold bg-amber-50 text-amber-800 border border-amber-200 rounded-md">
              <i data-lucide="lock" class="w-2.5 h-2.5"></i> Terkunci
            </span>
          <?php endif; ?>
        </div>
        <select id="students-class-filter" onchange="filterStuTable()" <?= $isLockClass ? 'disabled' : '' ?> class="w-full px-3 py-2 text-sm border border-teal-200 rounded-xl bg-teal-50/30 text-slate-800 font-medium disabled:bg-slate-100 disabled:text-slate-600 disabled:cursor-not-allowed focus:outline-none focus:ring-2 focus:ring-teal-500 focus:bg-white transition-colors"></select>
      </div>

      <div class="sm:col-span-2 lg:col-span-4">
        <label for="students-search-input" class="block text-xs font-semibold text-teal-900 mb-1.5">
          Cari Siswa (<span id="stu-shown-count" class="font-mono text-emerald-700"><?= $totalStudents ?></span> ditampilkan)
        </label>
        <div class="relative">
          <i data-lucide="search" class="w-4 h-4 text-teal-600 absolute left-3 top-1/2 -translate-y-1/2"></i>
          <input id="students-search-input" type="text" oninput="filterStuTable()" placeholder="Cari nama, NIS, atau NISN siswa..." class="w-full pl-9 pr-8 py-2 text-sm border border-teal-200 rounded-xl bg-teal-50/20 focus:outline-none focus:ring-2 focus:ring-teal-500 focus:bg-white transition-colors">
          <button id="stu-clear-search" type="button" onclick="clearStuSearch()" aria-label="Hapus pencarian" class="hidden absolute right-2.5 top-1/2 -translate-y-1/2 p-0.5 text-slate-400 hover:text-slate-700 rounded-md cursor-pointer">
            <i data-lucide="x" class="w-3.5 h-3.5"></i>
          </button>
        </div>
      </div>
    </div>
  </div>

  <?php if (!$isReadOnlyRole): ?>
    <!-- Inline Add / Edit Form -->
    <form id="student-form" class="hidden bg-white border border-teal-200/90 rounded-2xl overflow-hidden shadow-md shadow-teal-900/5 stu-fade-up">
      <div class="h-1.5 w-full bg-gradient-to-r from-emerald-500 via-teal-500 to-cyan-500"></div>
      <div class="p-5 sm:p-6 space-y-4">
        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
          <div class="flex items-center gap-2.5">
            <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-emerald-500 to-teal-600 text-white flex items-center justify-center shadow-xs">
              <i data-lucide="user-plus" class="w-4 h-4"></i>
            </div>
            <h3 id="student-modal-title" class="text-base font-bold text-slate-900">Tambah Siswa Baru</h3>
          </div>
          <button type="button" onclick="closeStudentForm()" class="inline-flex items-center gap-1 px-2.5 py-1 text-xs font-semibold text-slate-600 hover:text-slate-900 hover:bg-slate-100 rounded-lg transition-colors cursor-pointer">
            <i data-lucide="x" class="w-3.5 h-3.5"></i>
            Tutup
          </button>
        </div>
        <input type="hidden" id="stu-id">
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-12 gap-4">
          <div class="lg:col-span-3">
            <label class="block text-xs font-semibold text-slate-700 mb-1.5">NIS</label>
            <input id="stu-nis" type="text" required placeholder="20261099" class="w-full px-3 py-2 text-sm border border-slate-300 rounded-xl font-mono focus:outline-none focus:ring-2 focus:ring-teal-500">
          </div>
          <div class="lg:col-span-3">
            <label class="block text-xs font-semibold text-slate-700 mb-1.5">NISN</label>
            <input id="stu-nisn" type="text" placeholder="0081234567" class="w-full px-3 py-2 text-sm border border-slate-300 rounded-xl font-mono focus:outline-none focus:ring-2 focus:ring-teal-500">
          </div>
          <div class="md:col-span-2 lg:col-span-6">
            <label class="block text-xs font-semibold text-slate-700 mb-1.5">Nama Lengkap Siswa</label>
            <input id="stu-name" type="text" required placeholder="Nama lengkap sesuai absen" class="w-full px-3 py-2 text-sm border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-teal-500">
          </div>
          <div class="lg:col-span-3">
            <label class="block text-xs font-semibold text-slate-700 mb-1.5">
              <span class="inline-flex items-center gap-1.5">
                <span>Kelas</span>
                <?php if ($isLockClass): ?>
                  <span class="inline-flex items-center gap-0.5 px-1.5 py-0.5 text-[10px] font-semibold bg-amber-50 text-amber-800 border border-amber-200 rounded-md">
                    <i data-lucide="lock" class="w-2.5 h-2.5"></i> Terkunci
                  </span>
                <?php endif; ?>
              </span>
            </label>
            <select id="stu-class" required <?= $isLockClass ? 'disabled' : '' ?> class="w-full px-3 py-2 text-sm border border-slate-300 rounded-xl bg-white disabled:bg-slate-100 disabled:text-slate-600 disabled:cursor-not-allowed focus:outline-none focus:ring-2 focus:ring-teal-500">
              <?php if ($isLockClass): ?>
                <option value="<?= e($preferredClassId) ?>" selected><?= e($preferredClassName ?? ($classMap[$preferredClassId]['name'] ?? '')) ?></option>
              <?php else: ?>
                <?php foreach ($classes as $c): ?><option value="<?= e($c['id']) ?>"><?= e($c['name']) ?></option><?php endforeach; ?>
              <?php endif; ?>
            </select>
          </div>
          <div class="lg:col-span-3">
            <label class="block text-xs font-semibold text-slate-700 mb-1.5">Jenis Kelamin</label>
            <select id="stu-gender" class="w-full px-3 py-2 text-sm border border-slate-300 rounded-xl bg-white focus:outline-none focus:ring-2 focus:ring-teal-500">
              <option value="L">Laki-laki (L)</option>
              <option value="P">Perempuan (P)</option>
            </select>
          </div>
          <div class="lg:col-span-3">
            <label class="block text-xs font-semibold text-slate-700 mb-1.5">No. Telepon Orang Tua / Wali</label>
            <input id="stu-phone" type="text" placeholder="0812-xxxx-xxxx" class="w-full px-3 py-2 text-sm border border-slate-300 rounded-xl font-mono focus:outline-none focus:ring-2 focus:ring-teal-500">
          </div>
          <div class="lg:col-span-3">
            <label class="block text-xs font-semibold text-slate-700 mb-1.5">Status</label>
            <select id="stu-status" class="w-full px-3 py-2 text-sm border border-slate-300 rounded-xl bg-white focus:outline-none focus:ring-2 focus:ring-teal-500">
              <option value="Aktif">Aktif</option>
              <option value="Pindah">Pindah</option>
              <option value="Lulus">Lulus</option>
            </select>
          </div>
        </div>
        <div class="flex items-center justify-end gap-3 pt-2">
          <button type="button" onclick="closeStudentForm()" class="px-4 py-2 text-sm font-medium text-slate-700 bg-slate-100 hover:bg-slate-200 rounded-xl transition-colors cursor-pointer">Batal</button>
          <button type="submit" id="stu-submit-btn" class="px-4 py-2 text-sm font-bold text-white bg-gradient-to-r from-emerald-600 via-teal-600 to-cyan-600 hover:from-emerald-700 hover:to-cyan-700 disabled:opacity-50 rounded-xl shadow-sm transition-all cursor-pointer">Simpan Siswa</button>
        </div>
      </div>
    </form>
  <?php endif; ?>

  <!-- Students Table -->
  <div class="bg-white border border-teal-200/80 rounded-2xl overflow-hidden shadow-sm">
    <div class="h-1 w-full bg-gradient-to-r from-emerald-500 via-cyan-500 to-indigo-500"></div>
    <div class="px-5 py-3 bg-gradient-to-r from-emerald-50/70 via-white to-cyan-50/60 border-b border-teal-100 flex flex-wrap items-center justify-between gap-2">
      <div class="flex items-center gap-2 text-xs font-bold text-teal-950">
        <i data-lucide="graduation-cap" class="w-4 h-4 text-teal-600"></i>
        <span>Daftar Peserta Didik</span>
      </div>
      <div class="text-xs font-mono tabular-nums text-teal-800">
        Menampilkan <span id="stu-table-shown" class="font-bold"><?= $totalStudents ?></span> siswa
      </div>
    </div>

    <div class="overflow-x-auto">
      <table class="w-full text-sm">
        <thead>
          <tr class="bg-gradient-to-r from-emerald-600 via-teal-600 to-cyan-600 text-left text-xs font-bold text-white uppercase tracking-wider">
            <th class="py-3.5 px-5 w-14">No</th>
            <th class="py-3.5 px-4">NIS</th>
            <th class="py-3.5 px-4">NISN</th>
            <th class="py-3.5 px-4">Nama Siswa</th>
            <th class="py-3.5 px-4">Kelas</th>
            <th class="py-3.5 px-4">L/P</th>
            <th class="py-3.5 px-4">Kontak Wali</th>
            <th class="py-3.5 px-4">Status</th>
            <th class="py-3.5 px-5 text-right">Aksi</th>
          </tr>
        </thead>
        <tbody id="stu-tbody" class="divide-y divide-slate-100">
          <?php foreach ($students as $idx => $s):
            $cls = $classMap[$s['classId'] ?? ''] ?? null;
            $clsName = $cls['name'] ?? '—';
            $gradeLbl = trim((string)($cls['gradeLevel'] ?? '')) ?: 'Lainnya';
            $st = $s['status'] ?? 'Aktif';
            $genderCode = ($s['gender'] ?? 'L') === 'P' ? 'P' : 'L';
            $stColor = $st === 'Aktif' ? 'text-emerald-700' : ($st === 'Pindah' ? 'text-amber-700' : 'text-indigo-700');
            $stIcon = $st === 'Aktif' ? 'check-circle-2' : ($st === 'Lulus' ? 'award' : '');
            $searchBlob = strtolower(($s['name'] ?? '') . ' ' . ($s['nis'] ?? '') . ' ' . ($s['nisn'] ?? ''));
            $initials = $getStuInitials((string)($s['name'] ?? ''));
            $avatarGrad = $getStuAvatarGrad((string)(($s['name'] ?? '') . ($s['nis'] ?? '')), $genderCode);
            $rowBg = $idx % 2 === 1 ? 'bg-slate-50/45' : 'bg-white';
          ?>
            <tr class="stu-row hover:bg-teal-50/55 transition-colors <?= $rowBg ?>" data-class-id="<?= e($s['classId'] ?? '') ?>" data-grade="<?= e($gradeLbl) ?>" data-search="<?= e($searchBlob) ?>">
              <td class="stu-no py-3 px-5 font-mono tabular-nums text-xs font-bold text-slate-400"><?= $idx + 1 ?></td>
              <td class="py-3 px-4 font-mono tabular-nums text-xs font-bold text-teal-800"><?= e($s['nis']) ?></td>
              <td class="py-3 px-4 font-mono tabular-nums text-xs text-slate-600"><?= !empty($s['nisn']) ? e($s['nisn']) : '—' ?></td>
              <td class="py-3 px-4">
                <div class="flex items-center gap-2.5">
                  <div class="w-8 h-8 rounded-lg bg-gradient-to-br <?= $avatarGrad ?> text-white text-xs font-extrabold flex items-center justify-center shrink-0 shadow-xs"><?= e($initials) ?></div>
                  <span class="font-semibold text-slate-900"><?= e($s['name']) ?></span>
                </div>
              </td>
              <td class="py-3 px-4">
                <span class="inline-flex items-center px-2 py-0.5 rounded-lg bg-teal-50 border border-teal-200/80 text-xs font-semibold text-teal-800"><?= e($clsName) ?></span>
              </td>
              <td class="py-3 px-4">
                <span class="inline-flex items-center justify-center w-6 h-6 rounded-md font-mono text-xs font-bold <?= $genderCode === 'P' ? 'bg-rose-50 text-rose-700 border border-rose-200' : 'bg-indigo-50 text-indigo-700 border border-indigo-200' ?>"><?= e($genderCode) ?></span>
              </td>
              <td class="py-3 px-4 font-mono tabular-nums text-xs text-slate-600">
                <span class="inline-flex items-center gap-1.5">
                  <i data-lucide="phone" class="w-3.5 h-3.5 text-teal-500 shrink-0"></i>
                  <span><?= e($s['parentPhone']) ?></span>
                </span>
              </td>
              <td class="py-3 px-4">
                <span class="inline-flex items-center gap-1 text-xs font-bold <?= $stColor ?>">
                  <?php if ($stIcon !== ''): ?><i data-lucide="<?= $stIcon ?>" class="w-3.5 h-3.5"></i><?php endif; ?>
                  <?= e($st) ?>
                </span>
              </td>
              <td class="py-3 px-5 text-right">
                <div class="inline-flex items-center gap-1">
                  <?php if ($isReadOnlyRole): ?>
                    <button type="button" disabled title="<?= e($stuLockTooltip) ?>" class="p-1.5 text-slate-400 bg-slate-100 border border-slate-200 rounded-lg cursor-not-allowed opacity-75">
                      <i data-lucide="lock" class="w-4 h-4"></i>
                    </button>
                    <button type="button" disabled title="<?= e($stuLockTooltip) ?>" class="p-1.5 text-slate-400 bg-slate-100 border border-slate-200 rounded-lg cursor-not-allowed opacity-75">
                      <i data-lucide="lock" class="w-4 h-4"></i>
                    </button>
                  <?php else: ?>
                    <?php if ($role === 'guru'): ?>
                      <button type="button" onclick='openStudentForm(<?= json_encode($s, JSON_UNESCAPED_UNICODE | JSON_HEX_APOS | JSON_HEX_QUOT) ?>)' title="Edit Siswa" class="p-1.5 text-teal-700 hover:text-teal-950 hover:bg-teal-100/70 rounded-lg transition-colors cursor-pointer">
                        <i data-lucide="edit-3" class="w-4 h-4"></i>
                      </button>
                    <?php endif; ?>
                    <?php if ($isAdmin): ?>
                      <button type="button" onclick="deleteStudent('<?= e($s['id']) ?>', <?= htmlspecialchars(json_encode((string)($s['name'] ?? ''), JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8') ?>)" title="Hapus Siswa" class="p-1.5 text-rose-600 hover:text-rose-800 hover:bg-rose-100/70 rounded-lg transition-colors cursor-pointer">
                        <i data-lucide="trash-2" class="w-4 h-4"></i>
                      </button>
                    <?php endif; ?>
                  <?php endif; ?>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
          <tr id="stu-empty-row" class="<?= $totalStudents > 0 ? 'hidden' : '' ?>">
            <td colspan="9" class="py-14 px-6 text-center">
              <div class="inline-flex flex-col items-center gap-2 max-w-sm">
                <div class="w-12 h-12 rounded-2xl bg-gradient-to-br from-emerald-100 to-cyan-100 text-teal-700 flex items-center justify-center">
                  <i data-lucide="users" class="w-6 h-6"></i>
                </div>
                <div class="text-sm font-bold text-slate-800">Data siswa tidak ditemukan</div>
                <div class="text-xs text-slate-500">Tidak ada siswa yang sesuai dengan filter tingkat, kelas, atau kata kunci pencarian saat ini.</div>
              </div>
            </td>
          </tr>
        </tbody>
      </table>
    </div>
  </div>
</div>

<script>
const STU_CLASSES = <?= json_encode($classes, JSON_UNESCAPED_UNICODE) ?>;
const STU_ALL = <?= json_encode($students, JSON_UNESCAPED_UNICODE) ?>;
const INITIAL_CLASS_FILTER = <?= json_encode($initialClassFilter, JSON_UNESCAPED_UNICODE) ?>;
const STU_LOCK_CLASS = <?= $isLockClass ? 'true' : 'false' ?>;
const STU_LOCKED_CLASS_ID = <?= json_encode($isLockClass ? $initialClassFilter : '', JSON_UNESCAPED_UNICODE) ?>;
const STU_IS_READ_ONLY = <?= $isReadOnlyRole ? 'true' : 'false' ?>;

function escOpt(s) {
  return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}

function populateStuClasses(preferredClassId = 'ALL') {
  const grade = document.getElementById('students-grade-filter').value;
  const clsSel = document.getElementById('students-class-filter');
  let classesInGrade = grade === 'ALL'
    ? STU_CLASSES
    : STU_CLASSES.filter((c) => (c.gradeLevel?.trim() || 'Lainnya') === grade);
  if (STU_LOCK_CLASS && STU_LOCKED_CLASS_ID) {
    classesInGrade = STU_CLASSES.filter((c) => c.id === STU_LOCKED_CLASS_ID);
  }
  const gradeIds = new Set(classesInGrade.map((c) => c.id));
  const gradeStuCnt = STU_ALL.filter((s) => gradeIds.has(s.classId)).length;
  const allLabel = grade === 'ALL'
    ? `Semua Kelas (${STU_ALL.length} siswa)`
    : `Semua Kelas ${grade} (${gradeStuCnt} siswa)`;

  let opts = (STU_LOCK_CLASS && STU_LOCKED_CLASS_ID) ? '' : `<option value="ALL">${escOpt(allLabel)}</option>`;
  classesInGrade.forEach((c) => {
    const cnt = STU_ALL.filter((s) => s.classId === c.id).length;
    opts += `<option value="${escOpt(c.id)}">${escOpt(c.name)} (${cnt} siswa)</option>`;
  });
  clsSel.innerHTML = opts;
  if (STU_LOCK_CLASS && STU_LOCKED_CLASS_ID) {
    clsSel.value = STU_LOCKED_CLASS_ID;
    clsSel.disabled = true;
  } else if (preferredClassId !== 'ALL' && classesInGrade.some((c) => c.id === preferredClassId)) {
    clsSel.value = preferredClassId;
    clsSel.disabled = false;
  } else {
    clsSel.value = 'ALL';
    clsSel.disabled = false;
  }
  filterStuTable();
}

function onStuGradeChange() {
  if (STU_LOCK_CLASS) return;
  populateStuClasses('ALL');
}

function filterStuTable() {
  const grade = document.getElementById('students-grade-filter').value;
  const clsId = document.getElementById('students-class-filter').value;
  const searchEl = document.getElementById('students-search-input');
  const clearBtn = document.getElementById('stu-clear-search');
  const q = (searchEl.value || '').trim().toLowerCase();
  if (clearBtn) clearBtn.classList.toggle('hidden', q.length === 0);
  let visible = 0;
  document.querySelectorAll('#stu-tbody .stu-row').forEach((tr) => {
    const matchCls = clsId !== 'ALL' ? tr.dataset.classId === clsId : (grade === 'ALL' || tr.dataset.grade === grade);
    const matchQ = !q || (tr.dataset.search || '').includes(q);
    const show = matchCls && matchQ;
    tr.classList.toggle('hidden', !show);
    if (show) {
      visible++;
      const noEl = tr.querySelector('.stu-no');
      if (noEl) noEl.textContent = String(visible);
    }
  });
  const cntEl = document.getElementById('stu-shown-count');
  if (cntEl) cntEl.textContent = String(visible);
  const heroShownEl = document.getElementById('stu-hero-shown');
  if (heroShownEl) heroShownEl.textContent = String(visible);
  const tblShownEl = document.getElementById('stu-table-shown');
  if (tblShownEl) tblShownEl.textContent = String(visible);
  document.getElementById('stu-empty-row').classList.toggle('hidden', visible > 0);
}

function clearStuSearch() {
  const searchEl = document.getElementById('students-search-input');
  if (searchEl) searchEl.value = '';
  filterStuTable();
}

populateStuClasses(INITIAL_CLASS_FILTER);

function toggleStuConfirmDeleteAll(show) {
  if (STU_IS_READ_ONLY) return;
  const b = document.getElementById('stu-delete-all-banner');
  if (b) b.classList.toggle('hidden', !show);
}

function openStudentForm(item = null) {
  if (STU_IS_READ_ONLY) return;
  const form = document.getElementById('student-form');
  if (!form) return;
  const activeFilterCls = document.getElementById('students-class-filter').value;
  document.getElementById('student-modal-title').textContent = item ? 'Ubah Data Siswa' : 'Tambah Siswa Baru';
  document.getElementById('stu-submit-btn').textContent = item ? 'Simpan Perubahan' : 'Simpan Siswa';
  document.getElementById('stu-id').value = item ? item.id : '';
  document.getElementById('stu-nis').value = item ? item.nis : '';
  document.getElementById('stu-nisn').value = item ? (item.nisn || '') : '';
  document.getElementById('stu-name').value = item ? item.name : '';
  document.getElementById('stu-class').value = (STU_LOCK_CLASS && STU_LOCKED_CLASS_ID)
    ? STU_LOCKED_CLASS_ID
    : (item ? item.classId : (activeFilterCls !== 'ALL' ? activeFilterCls : (STU_CLASSES[0]?.id || '')));
  document.getElementById('stu-gender').value = item ? item.gender : 'L';
  document.getElementById('stu-phone').value = item ? item.parentPhone : '';
  document.getElementById('stu-status').value = item ? item.status : 'Aktif';
  form.classList.remove('hidden');
  form.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
}

function closeStudentForm() {
  const form = document.getElementById('student-form');
  if (form) form.classList.add('hidden');
}

function showStuNotice(msg, isWarn = false) {
  const box = document.getElementById('stu-import-notice');
  const txt = document.getElementById('stu-import-notice-text');
  if (!box || !txt) return;
  box.className = 'rounded-xl border px-4 py-3 text-xs flex items-center justify-between gap-3 ' +
    (isWarn ? 'bg-amber-50 border-amber-200 text-amber-900' : 'bg-emerald-50 border-emerald-200 text-emerald-900');
  txt.textContent = msg;
  box.classList.remove('hidden');
}

const stuFormEl = document.getElementById('student-form');
if (stuFormEl && !STU_IS_READ_ONLY) {
  stuFormEl.addEventListener('submit', async (ev) => {
    ev.preventDefault();
    const id = document.getElementById('stu-id').value;
    try {
      await SKSD.post(id ? 'students_update' : 'students_create', {
        id,
        nis: document.getElementById('stu-nis').value.trim(),
        nisn: document.getElementById('stu-nisn').value.trim(),
        name: document.getElementById('stu-name').value.trim(),
        classId: document.getElementById('stu-class').value,
        gender: document.getElementById('stu-gender').value,
        parentPhone: document.getElementById('stu-phone').value.trim() || '-',
        status: document.getElementById('stu-status').value,
      });
      SKSD.toast(id ? 'Data siswa diperbarui.' : 'Siswa berhasil ditambahkan.', 'success');
      window.location.reload();
    } catch (err) {
      SKSD.toast(err.message || 'Gagal menyimpan data siswa.', 'error');
    }
  });
}

function deleteStudent(id, name) {
  if (STU_IS_READ_ONLY) return;
  SKSD.confirmModal({
    title: 'Hapus Data Siswa',
    message: `Hapus data siswa "${name}" beserta catatan absensi dan nilainya?`,
    confirmText: 'Hapus',
    danger: true,
    onConfirm: async () => {
      await SKSD.post('students_delete', { id });
      SKSD.toast('Data siswa dipindahkan ke arsip penghapusan.', 'success');
      window.location.reload();
    },
  });
}

async function confirmDeleteAllStudents() {
  if (STU_IS_READ_ONLY) return;
  try {
    await SKSD.post('students_delete_all');
    SKSD.toast('Semua data siswa berhasil dihapus.', 'success');
    window.location.reload();
  } catch (err) {
    SKSD.toast(err.message || 'Gagal menghapus semua data siswa.', 'error');
  }
}

function downloadStuTemplate() {
  if (STU_IS_READ_ONLY) return;
  const clsSelVal = document.getElementById('students-class-filter').value;
  const defCls = (clsSelVal !== 'ALL' ? STU_CLASSES.find((c) => c.id === clsSelVal)?.name : STU_CLASSES[0]?.name) || 'X-A Merdeka';
  const rows = [
    ['NIS', 'NISN', 'Nama Lengkap Siswa', 'Kelas', 'L/P', 'No. Telepon Orang Tua / Wali', 'Status'],
    ['20261051', '0081234561', 'Ahmad Pratama', defCls, 'L', '0812-3344-5566', 'Aktif'],
    ['20261052', '0081234562', 'Nadia Putri Lestari', defCls, 'P', '0813-7788-9900', 'Aktif'],
  ];
  SKSD.exportExcelXlsx('template-data-siswa.xlsx', 'Template Data Siswa', rows[0], rows.slice(1), [14, 16, 28, 18, 8, 28, 12]);
}

async function importStuExcel(ev) {
  if (STU_IS_READ_ONLY) {
    ev.target.value = '';
    return;
  }
  const file = ev.target.files?.[0];
  ev.target.value = '';
  if (!file) return;
  const lbl = document.getElementById('stu-import-label');
  if (lbl) lbl.textContent = 'Mengimpor...';
  try {
    const rows = await SKSD.readSpreadsheetRows(file);
    const norm = (v) => String(v ?? '').trim().toLowerCase().replace(/\s+/g, ' ');
    let headerIdx = -1, colNis = -1, colNisn = -1, colName = -1, colClass = -1, colGender = -1, colPhone = -1, colStatus = -1;
    for (let i = 0; i < Math.min(rows.length, 15); i++) {
      const h = rows[i].map(norm);
      const nisIdx = h.findIndex((x) => ['nis', 'no induk', 'no. induk', 'nis / nisn', 'nis/nisn'].includes(x));
      const nisnIdx = h.findIndex((x) => x === 'nisn');
      const rNis = nisIdx !== -1 ? nisIdx : nisnIdx;
      const nameIdx = h.findIndex((x) => ['nama', 'nama siswa', 'nama lengkap', 'nama lengkap siswa', 'nama peserta didik'].includes(x));
      if (rNis !== -1 && nameIdx !== -1) {
        headerIdx = i; colNis = rNis; colNisn = nisnIdx !== rNis ? nisnIdx : -1; colName = nameIdx;
        colClass = h.findIndex((x) => ['kelas', 'nama kelas', 'rombel'].includes(x));
        colGender = h.findIndex((x) => ['l/p', 'jk', 'jenis kelamin', 'gender', 'kelamin'].includes(x));
        colPhone = h.findIndex((x) => ['no. telepon orang tua / wali', 'kontak wali', 'kontak', 'no. telepon', 'no telepon', 'telepon', 'no hp', 'hp', 'wa'].includes(x));
        colStatus = h.findIndex((x) => x === 'status');
        break;
      }
    }
    if (headerIdx === -1) {
      showStuNotice('Header kolom tidak dikenali. Gunakan tombol Template Excel sebagai acuan.', true);
      return;
    }
    const classByName = new Map(STU_CLASSES.map((c) => [norm(c.name), c]));
    const activeFilter = document.getElementById('students-class-filter').value;
    const fallbackClsId = activeFilter !== 'ALL' ? activeFilter : (STU_CLASSES[0]?.id || '');
    const records = [];
    for (let i = headerIdx + 1; i < rows.length; i++) {
      const r = rows[i];
      const nis = String(r[colNis] ?? '').trim();
      const name = String(r[colName] ?? '').trim();
      if (!nis || !name) continue;
      const rawCls = colClass !== -1 ? norm(r[colClass]) : '';
      const clsId = rawCls ? (classByName.get(rawCls)?.id || '') : fallbackClsId;
      if (!clsId) continue;
      const gRaw = colGender !== -1 ? norm(r[colGender]) : '';
      const stRaw = colStatus !== -1 ? norm(r[colStatus]) : '';
      records.push({
        nis,
        nisn: colNisn !== -1 ? String(r[colNisn] ?? '').trim() : '',
        name,
        classId: clsId,
        gender: (gRaw === 'p' || gRaw.startsWith('perempuan') || gRaw === 'wanita') ? 'P' : 'L',
        parentPhone: (colPhone !== -1 ? String(r[colPhone] ?? '').trim() : '') || '-',
        status: stRaw === 'pindah' ? 'Pindah' : (stRaw === 'lulus' ? 'Lulus' : 'Aktif'),
      });
    }
    if (!records.length) {
      showStuNotice('Tidak ditemukan baris data siswa yang valid.', true);
      return;
    }
    const res = await SKSD.post('students_bulk', { records });
    SKSD.toast(`Berhasil mengimpor ${res.total || records.length} data siswa.`, 'success');
    window.location.reload();
  } catch (err) {
    showStuNotice(err.message || 'Gagal membaca file Excel/CSV.', true);
  } finally {
    if (lbl) lbl.textContent = 'Impor Excel';
  }
}
</script>
<?php
if (!$isReadOnlyRole && $role === 'guru' && !$isLockClass && count($state['academicYears'] ?? []) > 0) {
    require __DIR__ . '/../includes/promote_pull_modal.php';
}
?>
