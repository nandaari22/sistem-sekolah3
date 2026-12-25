<?php
declare(strict_types=1);

$classes = $state['classes'];
$students = $state['students'];
$activeAy = (string)($state['activeAcademicYear'] ?? '2026/2027');
$rawUserRole = strtolower(trim((string)($user['role'] ?? '')));
$isReadOnlyRole = in_array($rawUserRole, ['siswa', 'sekretaris'], true);
$clsLockTooltip = 'Terkunci · Akun Siswa & Sekretaris hanya dapat melihat data';

$getClassSortRank = static function (array $cls): int {
    $romanMap = [
        'I' => 1, 'II' => 2, 'III' => 3, 'IV' => 4, 'V' => 5, 'VI' => 6,
        'VII' => 7, 'VIII' => 8, 'IX' => 9, 'X' => 10, 'XI' => 11, 'XII' => 12,
    ];
    foreach ([(string)($cls['gradeLevel'] ?? ''), (string)($cls['name'] ?? '')] as $src) {
        $upper = strtoupper($src);
        if (preg_match('/\b(XII|XI|X|IX|VIII|VII|VI|V|IV|III|II|I)\b/', $upper, $m)) {
            if (isset($romanMap[$m[1]])) {
                return $romanMap[$m[1]];
            }
        }
        if (preg_match('/\d+/', $upper, $m)) {
            return (int)$m[0];
        }
    }
    return 999;
};
usort($classes, static function (array $a, array $b) use ($getClassSortRank): int {
    $rankDiff = $getClassSortRank($a) <=> $getClassSortRank($b);
    if ($rankDiff !== 0) {
        return $rankDiff;
    }
    $nameDiff = strnatcasecmp((string)($a['name'] ?? ''), (string)($b['name'] ?? ''));
    if ($nameDiff !== 0) {
        return $nameDiff;
    }
    return strnatcasecmp((string)($a['academicYear'] ?? ''), (string)($b['academicYear'] ?? ''));
});

$studentCounts = [];
$activeClassIds = [];
foreach ($classes as $c) {
    $activeClassIds[(string)($c['id'] ?? '')] = true;
}
$activeStudentsTotal = 0;
foreach ($students as $s) {
    if (strcasecmp(trim((string)($s['status'] ?? '')), 'Aktif') === 0) {
        $cid = (string)($s['classId'] ?? '');
        $studentCounts[$cid] = ($studentCounts[$cid] ?? 0) + 1;
        if (isset($activeClassIds[$cid])) {
            $activeStudentsTotal++;
        }
    }
}

$totalClasses = count($classes);
$totalCapacity = 0;
$availableGradeLevels = [];
$seenGrades = [];
foreach ($classes as $c) {
    $totalCapacity += max(0, (int)($c['capacity'] ?? 32));
    $gl = trim((string)($c['gradeLevel'] ?? ''));
    if ($gl !== '' && !isset($seenGrades[$gl])) {
        $seenGrades[$gl] = true;
        $availableGradeLevels[] = $gl;
    }
}
$availableSeats = max(0, $totalCapacity - $activeStudentsTotal);
$overallFillPct = $totalCapacity > 0 ? min(100, (int)round(($activeStudentsTotal / $totalCapacity) * 100)) : 0;

$getGradeVisualTheme = static function (string $gradeLevel) use ($getClassSortRank): array {
    $rank = $getClassSortRank(['gradeLevel' => $gradeLevel, 'name' => '']);
    return match ($rank) {
        7 => ['badgeGrad' => 'from-emerald-500 to-teal-600', 'gradeText' => 'text-emerald-700'],
        8 => ['badgeGrad' => 'from-sky-500 to-blue-600', 'gradeText' => 'text-sky-700'],
        9 => ['badgeGrad' => 'from-amber-500 to-orange-600', 'gradeText' => 'text-amber-700'],
        10 => ['badgeGrad' => 'from-indigo-500 to-blue-600', 'gradeText' => 'text-indigo-700'],
        11 => ['badgeGrad' => 'from-violet-500 to-purple-600', 'gradeText' => 'text-violet-700'],
        12 => ['badgeGrad' => 'from-rose-500 to-pink-600', 'gradeText' => 'text-rose-700'],
        default => ['badgeGrad' => 'from-indigo-500 to-violet-600', 'gradeText' => 'text-indigo-700'],
    };
};

$getClassShortCode = static function (string $name): string {
    $trimmed = trim($name);
    if ($trimmed === '') {
        return 'KL';
    }
    $compact = preg_replace('/\s+/', '', $trimmed) ?? $trimmed;
    if (strlen($compact) <= 4) {
        return strtoupper($compact);
    }
    $parts = preg_split('/\s+/', $trimmed) ?: [];
    $token = $parts[0] ?? $trimmed;
    return strtoupper(substr($token, 0, 4));
};
?>
<style id="cls-page-style">
  @keyframes clsFadeUp {
    from { opacity: 0; transform: translateY(10px); }
    to { opacity: 1; transform: translateY(0); }
  }
  @keyframes clsFloatOrb {
    0%, 100% { transform: translate(0, 0) scale(1); }
    50% { transform: translate(-18px, 14px) scale(1.06); }
  }
  @keyframes clsFloatOrbReverse {
    0%, 100% { transform: translate(0, 0) scale(1); }
    50% { transform: translate(16px, -12px) scale(1.05); }
  }
  @keyframes clsShimmerSweep {
    0% { transform: translateX(-140%) skewX(-12deg); }
    100% { transform: translateX(360%) skewX(-12deg); }
  }
  .cls-fade-up { animation: clsFadeUp 0.35s cubic-bezier(0.16, 1, 0.3, 1) both; }
  .cls-float-orb { animation: clsFloatOrb 11s ease-in-out infinite; }
  .cls-float-orb-reverse { animation: clsFloatOrbReverse 13s ease-in-out infinite; }
  .cls-shimmer-sweep { animation: clsShimmerSweep 6.5s ease-in-out infinite; }
  @media (prefers-reduced-motion: reduce) {
    .cls-fade-up, .cls-float-orb, .cls-float-orb-reverse, .cls-shimmer-sweep { animation: none !important; }
  }
</style>

<div class="space-y-4">
  <!-- Animated Colorful Hero Header -->
  <section class="relative overflow-hidden rounded-3xl shadow-xl shadow-indigo-900/10 cls-fade-up">
    <div class="relative bg-gradient-to-br from-violet-600 via-indigo-600 to-sky-500 nav-animated-gradient px-5 py-5 sm:px-6 sm:py-5 text-white">
      <div aria-hidden="true" class="pointer-events-none absolute -top-16 -right-12 w-64 h-64 rounded-full bg-fuchsia-400/25 blur-3xl cls-float-orb"></div>
      <div aria-hidden="true" class="pointer-events-none absolute -bottom-20 -left-12 w-60 h-60 rounded-full bg-emerald-300/20 blur-3xl cls-float-orb-reverse"></div>
      <div aria-hidden="true" class="pointer-events-none absolute inset-y-0 left-0 w-1/3 bg-gradient-to-r from-transparent via-white/10 to-transparent -skew-x-12 cls-shimmer-sweep"></div>

      <div class="relative flex flex-col gap-4">
        <!-- Top: Title & Description Only -->
        <div class="flex items-start gap-3.5 max-w-3xl">
          <div class="w-11 h-11 rounded-2xl bg-white/18 border border-white/25 backdrop-blur-sm flex items-center justify-center shadow-inner shrink-0">
            <i data-lucide="school" class="w-5 h-5 text-white"></i>
          </div>
          <div class="min-w-0">
            <h2 class="text-xl sm:text-2xl font-extrabold tracking-tight leading-tight text-white">Data Kelas</h2>
            <p class="text-xs sm:text-sm text-indigo-50/95 mt-0.5 leading-relaxed">
              Kelola daftar rombongan belajar, tingkat kelas, dan kapasitas ruang belajar di tahun pelajaran aktif.
            </p>
            <div class="flex flex-wrap items-center gap-x-2.5 gap-y-1 text-xs font-medium text-white/85 mt-1.5 tabular-nums">
              <span><?= $totalClasses ?> rombel terdaftar</span>
              <span aria-hidden="true">·</span>
              <span><?= $activeStudentsTotal ?> siswa aktif</span>
              <span aria-hidden="true">·</span>
              <span><?= $overallFillPct ?>% terisi dari <?= $totalCapacity ?> kursi</span>
            </div>
          </div>
        </div>

        <!-- Bottom: Filter & Function Buttons -->
        <div class="pt-3.5 border-t border-white/20 flex flex-col xl:flex-row xl:items-center xl:justify-between gap-2.5">
          <div class="flex flex-wrap items-center gap-2">
            <?php if (count($availableGradeLevels) > 0): ?>
              <div class="inline-flex flex-wrap items-center gap-1 p-1 bg-white/15 border border-white/20 backdrop-blur-sm rounded-xl w-fit">
                <?php foreach ($availableGradeLevels as $lvl): ?>
                  <button type="button" data-grade="<?= e($lvl) ?>" onclick="setClsGradeFilter('<?= e($lvl) ?>')" class="cls-grade-btn px-3 py-1.5 text-xs font-semibold rounded-lg transition-all whitespace-nowrap cursor-pointer text-white/90 hover:text-white hover:bg-white/15">
                    <?= e($lvl) ?>
                  </button>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>
          </div>

          <?php if ($isReadOnlyRole): ?>
            <div class="flex flex-wrap items-center gap-2 shrink-0">
              <button type="button" disabled title="<?= e($clsLockTooltip) ?>" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-white/60 bg-white/10 border border-white/15 rounded-xl whitespace-nowrap shrink-0 cursor-not-allowed opacity-75">
                <i data-lucide="lock" class="w-3.5 h-3.5"></i>
                Template Excel
              </button>
              <button type="button" disabled title="<?= e($clsLockTooltip) ?>" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-white/60 bg-white/10 border border-white/15 rounded-xl whitespace-nowrap shrink-0 cursor-not-allowed opacity-75">
                <i data-lucide="lock" class="w-3.5 h-3.5"></i>
                Impor Excel
              </button>
              <?php if (count($state['academicYears'] ?? []) > 0): ?>
                <button type="button" disabled title="<?= e($clsLockTooltip) ?>" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-white/60 bg-white/10 border border-white/15 rounded-xl whitespace-nowrap shrink-0 cursor-not-allowed opacity-75">
                  <i data-lucide="lock" class="w-3.5 h-3.5"></i>
                  Tarik Data
                </button>
              <?php endif; ?>
              <button type="button" disabled title="<?= e($clsLockTooltip) ?>" class="inline-flex items-center gap-1.5 px-3.5 py-1.5 text-xs font-bold text-white/60 bg-white/10 border border-white/15 rounded-xl whitespace-nowrap shrink-0 cursor-not-allowed opacity-75">
                <i data-lucide="lock" class="w-3.5 h-3.5"></i>
                Tambah Kelas
              </button>
              <button type="button" disabled title="<?= e($clsLockTooltip) ?>" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-white/60 bg-white/10 border border-white/15 rounded-xl whitespace-nowrap shrink-0 cursor-not-allowed opacity-75">
                <i data-lucide="lock" class="w-3.5 h-3.5"></i>
                Hapus Semua
              </button>
            </div>
          <?php elseif ($role === 'guru'): ?>
            <div class="flex flex-wrap items-center gap-2 shrink-0">
              <button type="button" onclick="downloadClassTemplate()" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-white bg-white/15 hover:bg-white/25 border border-white/25 backdrop-blur-sm rounded-xl transition-all whitespace-nowrap shrink-0 cursor-pointer">
                <i data-lucide="download" class="w-3.5 h-3.5"></i>
                Template Excel
              </button>
              <label class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-white bg-emerald-500/90 hover:bg-emerald-400 border border-white/25 rounded-xl shadow-md shadow-emerald-950/20 transition-all whitespace-nowrap shrink-0 cursor-pointer">
                <i data-lucide="file-spreadsheet" class="w-3.5 h-3.5"></i>
                <span id="cls-import-label">Impor Excel</span>
                <input type="file" accept=".xlsx,.xls,.csv" onchange="importClassesExcel(event)" class="hidden">
              </label>
              <?php if (count($state['academicYears'] ?? []) > 0): ?>
                <button type="button" onclick="openPromotePullModal()" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-white bg-amber-500/90 hover:bg-amber-400 border border-white/25 rounded-xl shadow-md shadow-amber-950/20 transition-all whitespace-nowrap shrink-0 cursor-pointer">
                  <i data-lucide="database-zap" class="w-3.5 h-3.5"></i>
                  Tarik Data
                </button>
              <?php endif; ?>
              <button type="button" onclick="openClassForm()" class="relative overflow-hidden nav-cta-shimmer inline-flex items-center gap-1.5 px-3.5 py-1.5 text-xs font-bold text-white bg-gradient-to-r from-amber-500 via-orange-500 to-rose-500 hover:from-amber-400 hover:to-rose-400 border border-white/25 rounded-xl shadow-md shadow-orange-950/25 transition-all whitespace-nowrap shrink-0 cursor-pointer">
                <i data-lucide="plus" class="w-3.5 h-3.5"></i>
                Tambah Kelas
              </button>
              <?php if ($isAdmin): ?>
                <button type="button" onclick="toggleClsConfirmDeleteAll(true)" <?= $totalClasses === 0 ? 'disabled' : '' ?> class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-white bg-rose-500/80 hover:bg-rose-500 border border-white/25 disabled:opacity-45 rounded-xl transition-all whitespace-nowrap shrink-0 cursor-pointer">
                  <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                  Hapus Semua
                </button>
              <?php endif; ?>
            </div>
          <?php endif; ?>
        </div>
      </div>
    </div>
    <div aria-hidden="true" class="h-1 w-full bg-gradient-to-r from-emerald-400 via-amber-400 via-rose-500 to-violet-500"></div>
  </section>

  <?php if ($isReadOnlyRole): ?>
    <div class="bg-amber-50/90 border border-amber-200 rounded-2xl px-4 py-2.5 flex items-center gap-2.5 text-xs text-amber-900 shadow-2xs">
      <i data-lucide="lock" class="w-4 h-4 text-amber-600 shrink-0"></i>
      <span>
        <strong>Mode Lihat Saja (Akun Siswa &amp; Sekretaris):</strong> Seluruh tombol fungsi pada menu Data Kelas dikunci. Anda hanya dapat melihat daftar kelas.
      </span>
    </div>
  <?php endif; ?>

  <div id="cls-import-notice" class="hidden rounded-2xl border px-4 py-3 text-xs flex items-center justify-between gap-3 shadow-xs">
    <span id="cls-import-notice-text" class="font-semibold"></span>
    <button type="button" onclick="document.getElementById('cls-import-notice').classList.add('hidden')" class="p-1 hover:bg-black/5 rounded-lg cursor-pointer shrink-0">
      <i data-lucide="x" class="w-3.5 h-3.5"></i>
    </button>
  </div>

  <?php if ($isAdmin && !$isReadOnlyRole): ?>
    <div id="cls-delete-all-banner" class="hidden bg-rose-50 border border-rose-200 rounded-2xl p-4 sm:px-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 shadow-xs">
      <div class="text-xs text-rose-900 leading-relaxed">
        <span class="font-bold">Konfirmasi Hapus Semua Data Kelas: </span>
        Seluruh <?= $totalClasses ?> data kelas akan dihapus beserta data siswa, absensi, nilai, pelanggaran, dan rapor STS yang terhubung ke kelas tersebut.
      </div>
      <div class="flex items-center gap-2 shrink-0">
        <button type="button" onclick="toggleClsConfirmDeleteAll(false)" class="px-3.5 py-2 text-xs font-semibold text-slate-700 bg-white hover:bg-slate-100 border border-slate-300 rounded-xl cursor-pointer whitespace-nowrap">Batal</button>
        <button type="button" onclick="confirmDeleteAllClasses()" class="inline-flex items-center gap-1.5 px-3.5 py-2 text-xs font-semibold text-white bg-rose-600 hover:bg-rose-700 rounded-xl cursor-pointer whitespace-nowrap">
          <i data-lucide="trash-2" class="w-3.5 h-3.5"></i> Ya, Hapus Semua
        </button>
      </div>
    </div>
  <?php endif; ?>

  <!-- 4-Column Compact Vibrant KPI Strip -->
  <div class="grid grid-cols-2 xl:grid-cols-4 gap-2.5">
    <div class="group bg-white border border-violet-200/80 rounded-xl overflow-hidden shadow-xs hover:shadow-sm hover:-translate-y-0.5 transition-all">
      <div class="h-1 bg-gradient-to-r from-violet-500 to-indigo-500"></div>
      <div class="px-3.5 py-2.5">
        <div class="flex items-center justify-between gap-2">
          <div class="min-w-0">
            <div class="text-[11px] font-semibold text-violet-800 truncate">Total Rombel</div>
            <div class="text-xl font-extrabold text-slate-900 font-mono tabular-nums leading-tight mt-0.5"><?= $totalClasses ?></div>
          </div>
          <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-violet-500 to-indigo-500 text-white flex items-center justify-center shadow-xs shrink-0">
            <i data-lucide="school" class="w-4 h-4"></i>
          </div>
        </div>
        <div class="text-[11px] text-slate-500 mt-3 truncate"><?= count($availableGradeLevels) ?> tingkat kelas aktif</div>
      </div>
    </div>

    <div class="group bg-white border border-sky-200/80 rounded-xl overflow-hidden shadow-xs hover:shadow-sm hover:-translate-y-0.5 transition-all">
      <div class="h-1 bg-gradient-to-r from-sky-500 to-blue-500"></div>
      <div class="px-3.5 py-2.5">
        <div class="flex items-center justify-between gap-2">
          <div class="min-w-0">
            <div class="text-[11px] font-semibold text-sky-800 truncate">Siswa Aktif</div>
            <div class="text-xl font-extrabold text-slate-900 font-mono tabular-nums leading-tight mt-0.5"><?= $activeStudentsTotal ?></div>
          </div>
          <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-sky-500 to-blue-500 text-white flex items-center justify-center shadow-xs shrink-0">
            <i data-lucide="graduation-cap" class="w-4 h-4"></i>
          </div>
        </div>
        <div class="text-[11px] text-slate-500 mt-3 truncate">Terdaftar di rombongan belajar</div>
      </div>
    </div>

    <div class="group bg-white border border-emerald-200/80 rounded-xl overflow-hidden shadow-xs hover:shadow-sm hover:-translate-y-0.5 transition-all">
      <div class="h-1 bg-gradient-to-r from-emerald-500 to-teal-500"></div>
      <div class="px-3.5 py-2.5">
        <div class="flex items-center justify-between gap-2">
          <div class="min-w-0">
            <div class="text-[11px] font-semibold text-emerald-800 truncate">Daya Tampung</div>
            <div class="text-xl font-extrabold text-slate-900 font-mono tabular-nums leading-tight mt-0.5"><?= $totalCapacity ?></div>
          </div>
          <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-emerald-500 to-teal-500 text-white flex items-center justify-center shadow-xs shrink-0">
            <i data-lucide="layers" class="w-4 h-4"></i>
          </div>
        </div>
        <div class="mt-2">
          <div class="h-1 w-full rounded-full bg-emerald-100 overflow-hidden">
            <div class="h-full rounded-full bg-gradient-to-r from-emerald-500 to-teal-500 transition-all duration-300" style="width: <?= $overallFillPct ?>%"></div>
          </div>
          <div class="text-[11px] text-slate-500 mt-1 tabular-nums truncate">Okupansi <?= $overallFillPct ?>% terpakai</div>
        </div>
      </div>
    </div>

    <div class="group bg-white border border-amber-200/80 rounded-xl overflow-hidden shadow-xs hover:shadow-sm hover:-translate-y-0.5 transition-all">
      <div class="h-1 bg-gradient-to-r from-amber-500 to-orange-500"></div>
      <div class="px-3.5 py-2.5">
        <div class="flex items-center justify-between gap-2">
          <div class="min-w-0">
            <div class="text-[11px] font-semibold text-amber-800 truncate">Sisa Kursi Tersedia</div>
            <div class="text-xl font-extrabold text-slate-900 font-mono tabular-nums leading-tight mt-0.5"><?= $availableSeats ?></div>
          </div>
          <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-amber-500 to-orange-500 text-white flex items-center justify-center shadow-xs shrink-0">
            <i data-lucide="check-circle-2" class="w-4 h-4"></i>
          </div>
        </div>
        <div class="text-[11px] text-slate-500 mt-3 truncate"><?= $availableSeats > 0 ? 'Kuota kursi masih terbuka' : 'Semua kursi telah penuh' ?></div>
      </div>
    </div>
  </div>

  <?php if (!$isReadOnlyRole): ?>
    <!-- Inline Add / Edit Form -->
    <form id="class-form" class="hidden bg-white border border-indigo-200/90 rounded-2xl overflow-hidden shadow-md shadow-indigo-900/5 cls-fade-up">
      <div class="h-1.5 w-full bg-gradient-to-r from-violet-500 via-indigo-500 to-sky-500"></div>
      <div class="p-6 space-y-5">
        <div class="flex items-center justify-between border-b border-slate-100 pb-4">
          <div class="flex items-center gap-3">
            <div class="w-9 h-9 rounded-xl bg-gradient-to-br from-violet-500 to-sky-500 text-white flex items-center justify-center shadow-xs shrink-0">
              <i data-lucide="school" class="w-4 h-4"></i>
            </div>
            <div>
              <h3 id="class-modal-title" class="text-base font-bold text-slate-900">Tambah Kelas Baru</h3>
              <p class="text-xs text-slate-500">Atur nama rombel, tingkat, tahun ajaran, dan kapasitas ruang belajar.</p>
            </div>
          </div>
          <button type="button" onclick="closeClassForm()" class="inline-flex items-center gap-1 px-3 py-1.5 text-xs font-semibold text-slate-600 hover:text-slate-900 hover:bg-slate-100 rounded-lg cursor-pointer transition-colors">
            <i data-lucide="x" class="w-3.5 h-3.5"></i>
            Tutup
          </button>
        </div>
        <input type="hidden" id="cls-id">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
          <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1.5">Nama Kelas</label>
            <input id="cls-name" type="text" required placeholder="Contoh: X-C Merdeka" class="w-full px-3.5 py-2.5 text-sm border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500">
          </div>
          <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1.5">Tingkat</label>
            <select id="cls-grade" class="w-full px-3.5 py-2.5 text-sm border border-slate-300 rounded-xl bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500">
              <option value="Kelas VII">Kelas VII</option>
              <option value="Kelas VIII">Kelas VIII</option>
              <option value="Kelas IX">Kelas IX</option>
              <option value="Kelas X" selected>Kelas X</option>
              <option value="Kelas XI">Kelas XI</option>
              <option value="Kelas XII">Kelas XII</option>
            </select>
          </div>
          <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1.5">Tahun Ajaran</label>
            <input id="cls-ay" type="text" value="<?= e($activeAy) ?>" class="w-full px-3.5 py-2.5 text-sm border border-slate-300 rounded-xl font-mono focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500">
          </div>
          <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1.5">Kapasitas Maksimal</label>
            <input id="cls-cap" type="number" min="1" max="60" value="32" class="w-full px-3.5 py-2.5 text-sm border border-slate-300 rounded-xl font-mono focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500">
          </div>
        </div>
        <div class="flex items-center justify-end gap-3 pt-2 border-t border-slate-100">
          <button type="button" onclick="closeClassForm()" class="px-4 py-2 text-xs font-semibold text-slate-700 bg-slate-100 hover:bg-slate-200 rounded-xl transition-colors cursor-pointer whitespace-nowrap">Batal</button>
          <button type="submit" id="cls-submit-btn" class="relative overflow-hidden nav-cta-shimmer px-5 py-2 text-xs font-bold text-white bg-gradient-to-r from-violet-600 via-indigo-600 to-sky-500 hover:from-violet-700 hover:to-sky-600 disabled:opacity-50 rounded-xl shadow-md shadow-indigo-500/20 transition-all cursor-pointer whitespace-nowrap">Simpan Kelas</button>
        </div>
      </div>
    </form>
  <?php endif; ?>

  <!-- Vibrant Data Table Card -->
  <div class="bg-white border border-slate-200/80 rounded-2xl overflow-hidden shadow-sm">
    <div class="h-1.5 w-full bg-gradient-to-r from-violet-500 via-indigo-500 via-sky-500 to-emerald-500"></div>
    <div class="px-5 py-3 sm:px-6 flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 bg-slate-50/60">
      <div class="flex items-center gap-2 text-xs text-slate-600">
        <span class="font-bold text-slate-900">Daftar Rombongan Belajar</span>
        <span aria-hidden="true">·</span>
        <span id="cls-visible-count" class="tabular-nums">Menampilkan <?= $totalClasses ?> dari <?= $totalClasses ?> kelas</span>
      </div>
      <button id="cls-reset-filter-btn" type="button" onclick="resetClsFilters()" class="hidden text-xs font-semibold text-indigo-700 hover:text-indigo-900 cursor-pointer whitespace-nowrap">
        Reset Filter
      </button>
    </div>

    <div class="overflow-x-auto">
      <table class="w-full text-sm">
        <thead>
          <tr class="bg-gradient-to-r from-violet-600 via-indigo-600 to-sky-600 text-left text-xs font-semibold text-white">
            <th class="py-3.5 px-6 whitespace-nowrap">Nama Kelas</th>
            <th class="py-3.5 px-4 whitespace-nowrap">Tingkat</th>
            <th class="py-3.5 px-4 whitespace-nowrap">Tahun Ajaran</th>
            <th class="py-3.5 px-4 text-right whitespace-nowrap">Okupansi Siswa</th>
            <th class="py-3.5 px-6 text-right whitespace-nowrap">Aksi</th>
          </tr>
        </thead>
        <tbody id="cls-tbody" class="divide-y divide-slate-100">
          <?php foreach ($classes as $cls):
            $cnt = $studentCounts[$cls['id']] ?? 0;
            $cap = max(1, (int)($cls['capacity'] ?? 32));
            $fillPct = min(100, (int)round(($cnt / $cap) * 100));
            $barGradient = $fillPct >= 95 ? 'from-rose-500 to-pink-500' : ($fillPct >= 75 ? 'from-amber-500 to-orange-500' : 'from-emerald-500 to-teal-500');
            $pctTextColor = $fillPct >= 95 ? 'text-rose-700' : ($fillPct >= 75 ? 'text-amber-700' : 'text-emerald-700');
            $theme = $getGradeVisualTheme((string)($cls['gradeLevel'] ?? ''));
            $shortCode = $getClassShortCode((string)($cls['name'] ?? ''));
            $searchBlob = strtolower(($cls['name'] ?? '') . ' ' . ($cls['gradeLevel'] ?? '') . ' ' . ($cls['academicYear'] ?? ''));
          ?>
            <tr class="cls-row even:bg-slate-50/45 hover:bg-indigo-50/50 transition-colors" data-grade="<?= e($cls['gradeLevel']) ?>" data-search="<?= e($searchBlob) ?>">
              <td class="py-3.5 px-6 whitespace-nowrap">
                <div class="flex items-center gap-3">
                  <div class="w-10 h-10 rounded-xl bg-gradient-to-br <?= $theme['badgeGrad'] ?> text-white text-[11px] font-extrabold flex items-center justify-center shadow-xs shrink-0 tracking-tight">
                    <?= e($shortCode) ?>
                  </div>
                  <div class="font-bold text-slate-900"><?= e($cls['name']) ?></div>
                </div>
              </td>
              <td class="py-3.5 px-4 font-bold whitespace-nowrap <?= $theme['gradeText'] ?>"><?= e($cls['gradeLevel']) ?></td>
              <td class="py-3.5 px-4 font-mono tabular-nums text-xs text-slate-600 whitespace-nowrap"><?= e($cls['academicYear']) ?></td>
              <td class="py-3.5 px-4 text-right font-mono tabular-nums text-slate-900 whitespace-nowrap">
                <div class="inline-flex flex-col items-end gap-1">
                  <div class="flex items-center gap-2 text-xs">
                    <span class="font-bold <?= $pctTextColor ?>"><?= $fillPct ?>%</span>
                    <span class="font-semibold text-slate-800"><?= $cnt ?> / <?= $cap ?></span>
                  </div>
                  <span class="w-24 h-1.5 bg-slate-100 rounded-full overflow-hidden">
                    <span class="block h-full bg-gradient-to-r <?= $barGradient ?> rounded-full transition-all duration-300" style="width: <?= $fillPct ?>%"></span>
                  </span>
                </div>
              </td>
              <td class="py-3.5 px-6 text-right whitespace-nowrap">
                <div class="inline-flex items-center justify-end gap-1.5">
                  <?php if ($isReadOnlyRole): ?>
                    <button type="button" disabled title="<?= e($clsLockTooltip) ?>" class="inline-flex items-center gap-1 px-3 py-1.5 text-xs font-semibold text-slate-400 bg-slate-100 border border-slate-200 rounded-lg cursor-not-allowed opacity-75 whitespace-nowrap">
                      <i data-lucide="lock" class="w-3.5 h-3.5"></i>
                      Siswa
                    </button>
                    <button type="button" disabled title="<?= e($clsLockTooltip) ?>" class="p-2 text-slate-400 bg-slate-100 border border-slate-200 rounded-lg cursor-not-allowed opacity-75">
                      <i data-lucide="lock" class="w-4 h-4"></i>
                    </button>
                    <button type="button" disabled title="<?= e($clsLockTooltip) ?>" class="p-2 text-slate-400 bg-slate-100 border border-slate-200 rounded-lg cursor-not-allowed opacity-75">
                      <i data-lucide="lock" class="w-4 h-4"></i>
                    </button>
                  <?php else: ?>
                    <a href="index.php?menu=siswa&classId=<?= e($cls['id']) ?>" title="Lihat Siswa" class="inline-flex items-center gap-1 px-3 py-1.5 text-xs font-semibold text-indigo-700 bg-indigo-50 hover:bg-indigo-100 rounded-lg transition-colors whitespace-nowrap">
                      <i data-lucide="users" class="w-3.5 h-3.5"></i>
                      Siswa
                    </a>
                    <?php if ($role === 'guru'): ?>
                      <button type="button" onclick='openClassForm(<?= json_encode($cls, JSON_UNESCAPED_UNICODE | JSON_HEX_APOS | JSON_HEX_QUOT) ?>)' title="Edit Kelas" class="p-2 text-violet-700 hover:text-violet-900 bg-violet-50/70 hover:bg-violet-100 rounded-lg transition-colors cursor-pointer">
                        <i data-lucide="edit-3" class="w-4 h-4"></i>
                      </button>
                    <?php endif; ?>
                    <?php if ($isAdmin): ?>
                      <button type="button" onclick="deleteClass('<?= e($cls['id']) ?>', '<?= e($cls['name']) ?>')" title="Hapus Kelas" class="p-2 text-rose-600 hover:text-rose-800 bg-rose-50/70 hover:bg-rose-100 rounded-lg transition-colors cursor-pointer">
                        <i data-lucide="trash-2" class="w-4 h-4"></i>
                      </button>
                    <?php endif; ?>
                  <?php endif; ?>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
          <tr id="cls-empty-row" class="<?= $totalClasses > 0 ? 'hidden' : '' ?>">
            <td colspan="5" class="py-14 px-6 text-center">
              <div class="flex flex-col items-center justify-center max-w-sm mx-auto gap-3">
                <div class="w-12 h-12 rounded-2xl bg-gradient-to-br from-violet-100 to-sky-100 text-indigo-700 flex items-center justify-center">
                  <i data-lucide="school" class="w-6 h-6"></i>
                </div>
                <div>
                  <div class="text-sm font-bold text-slate-800">Data kelas tidak ditemukan</div>
                  <p class="text-xs text-slate-500 mt-1">
                    <?= $totalClasses === 0
                      ? 'Tambahkan rombongan belajar pertama atau impor dari file Excel untuk memulai.'
                      : 'Pilih tingkat kelas lainnya untuk menampilkan data.' ?>
                  </p>
                </div>
                <?php if ($totalClasses === 0 && $isReadOnlyRole): ?>
                  <button type="button" disabled title="<?= e($clsLockTooltip) ?>" class="inline-flex items-center gap-1.5 px-4 py-2 text-xs font-bold text-slate-400 bg-slate-100 border border-slate-200 rounded-xl cursor-not-allowed opacity-75 whitespace-nowrap">
                    <i data-lucide="lock" class="w-4 h-4"></i>
                    Tambah Kelas Pertama
                  </button>
                <?php elseif ($totalClasses === 0 && $role === 'guru'): ?>
                  <button type="button" onclick="openClassForm()" class="inline-flex items-center gap-1.5 px-4 py-2 text-xs font-bold text-white bg-gradient-to-r from-violet-600 to-sky-500 hover:from-violet-700 hover:to-sky-600 rounded-xl shadow-xs cursor-pointer whitespace-nowrap">
                    <i data-lucide="plus" class="w-4 h-4"></i>
                    Tambah Kelas Pertama
                  </button>
                <?php else: ?>
                  <button type="button" onclick="resetClsFilters()" class="px-4 py-2 text-xs font-semibold text-indigo-800 bg-indigo-50 hover:bg-indigo-100 rounded-xl cursor-pointer whitespace-nowrap">
                    Tampilkan Semua Kelas
                  </button>
                <?php endif; ?>
              </div>
            </td>
          </tr>
        </tbody>
      </table>
    </div>
  </div>
</div>

<script>
const CLS_TOTAL_COUNT = <?= $totalClasses ?>;
const CLS_IS_READ_ONLY = <?= $isReadOnlyRole ? 'true' : 'false' ?>;
let clsGradeFilter = 'ALL';

function setClsGradeFilter(grade) {
  clsGradeFilter = (grade !== 'ALL' && clsGradeFilter === grade) ? 'ALL' : grade;
  document.querySelectorAll('.cls-grade-btn').forEach((btn) => {
    const active = btn.dataset.grade === clsGradeFilter;
    btn.className = 'cls-grade-btn px-3 py-1.5 text-xs font-semibold rounded-lg transition-all whitespace-nowrap cursor-pointer ' +
      (active ? 'bg-white text-indigo-800 shadow-sm' : 'text-white/90 hover:text-white hover:bg-white/15');
  });
  filterClsTable();
}

function resetClsFilters() {
  setClsGradeFilter('ALL');
}

function filterClsTable() {
  let visible = 0;
  document.querySelectorAll('#cls-tbody .cls-row').forEach((tr) => {
    const show = clsGradeFilter === 'ALL' || tr.dataset.grade === clsGradeFilter;
    tr.classList.toggle('hidden', !show);
    if (show) visible++;
  });
  const emptyRow = document.getElementById('cls-empty-row');
  if (emptyRow) emptyRow.classList.toggle('hidden', visible > 0);

  const countEl = document.getElementById('cls-visible-count');
  if (countEl) countEl.textContent = `Menampilkan ${visible} dari ${CLS_TOTAL_COUNT} kelas`;

  const resetBtn = document.getElementById('cls-reset-filter-btn');
  if (resetBtn) resetBtn.classList.toggle('hidden', clsGradeFilter === 'ALL');
}

function toggleClsConfirmDeleteAll(show) {
  if (CLS_IS_READ_ONLY) return;
  const b = document.getElementById('cls-delete-all-banner');
  if (b) b.classList.toggle('hidden', !show);
}

function openClassForm(item = null) {
  if (CLS_IS_READ_ONLY) return;
  const form = document.getElementById('class-form');
  if (!form) return;
  document.getElementById('class-modal-title').textContent = item ? 'Ubah Data Kelas' : 'Tambah Kelas Baru';
  document.getElementById('cls-submit-btn').textContent = item ? 'Simpan Perubahan' : 'Simpan Kelas';
  document.getElementById('cls-id').value = item ? item.id : '';
  document.getElementById('cls-name').value = item ? item.name : '';
  const gradeSel = document.getElementById('cls-grade');
  const nextGrade = item ? item.gradeLevel : 'Kelas X';
  if (!Array.from(gradeSel.options).some((o) => o.value === nextGrade)) {
    const opt = document.createElement('option');
    opt.value = nextGrade;
    opt.textContent = nextGrade;
    gradeSel.appendChild(opt);
  }
  gradeSel.value = nextGrade;
  document.getElementById('cls-ay').value = item ? item.academicYear : <?= json_encode($activeAy, JSON_UNESCAPED_UNICODE) ?>;
  document.getElementById('cls-cap').value = item ? item.capacity : 32;
  form.classList.remove('hidden');
  form.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
}

function closeClassForm() {
  const form = document.getElementById('class-form');
  if (form) form.classList.add('hidden');
}

const clsFormEl = document.getElementById('class-form');
if (clsFormEl && !CLS_IS_READ_ONLY) {
  clsFormEl.addEventListener('submit', async (ev) => {
    ev.preventDefault();
    const id = document.getElementById('cls-id').value;
    try {
      await SKSD.post(id ? 'classes_update' : 'classes_create', {
        id,
        name: document.getElementById('cls-name').value.trim(),
        gradeLevel: document.getElementById('cls-grade').value,
        academicYear: document.getElementById('cls-ay').value.trim(),
        homeroomTeacher: '',
        capacity: Number(document.getElementById('cls-cap').value) || 32,
      });
      SKSD.toast(id ? 'Data kelas diperbarui.' : 'Kelas baru berhasil disimpan.', 'success');
      window.location.reload();
    } catch (err) {
      SKSD.toast(err.message || 'Gagal menyimpan kelas.', 'error');
    }
  });
}

function deleteClass(id, name) {
  if (CLS_IS_READ_ONLY) return;
  SKSD.confirmModal({
    title: 'Hapus Data Kelas',
    message: `Hapus kelas "${name}" beserta data siswa, absensi, dan nilainya?`,
    confirmText: 'Hapus',
    danger: true,
    onConfirm: async () => {
      await SKSD.post('classes_delete', { id });
      SKSD.toast('Kelas dipindahkan ke arsip penghapusan.', 'success');
      window.location.reload();
    },
  });
}

async function confirmDeleteAllClasses() {
  if (CLS_IS_READ_ONLY) return;
  try {
    await SKSD.post('classes_delete_all');
    SKSD.toast('Semua data kelas berhasil dihapus.', 'success');
    window.location.reload();
  } catch (err) {
    SKSD.toast(err.message || 'Gagal menghapus semua kelas.', 'error');
  }
}

function showClsNotice(msg, isWarn = false) {
  const box = document.getElementById('cls-import-notice');
  const txt = document.getElementById('cls-import-notice-text');
  if (!box || !txt) return;
  box.className = 'rounded-xl border px-4 py-3 text-xs flex items-center justify-between gap-3 ' +
    (isWarn ? 'bg-amber-50 border-amber-200 text-amber-900' : 'bg-emerald-50 border-emerald-200 text-emerald-900');
  txt.textContent = msg;
  box.classList.remove('hidden');
}

function normalizeClassGradeLevel(rawGrade, className) {
  const map = {
    '7': 'Kelas VII',
    vii: 'Kelas VII',
    '8': 'Kelas VIII',
    viii: 'Kelas VIII',
    '9': 'Kelas IX',
    ix: 'Kelas IX',
    '10': 'Kelas X',
    x: 'Kelas X',
    '11': 'Kelas XI',
    xi: 'Kelas XI',
    '12': 'Kelas XII',
    xii: 'Kelas XII',
  };
  const clean = String(rawGrade || '').trim();
  if (clean) {
    const m = clean.match(/^(?:kelas\s+)?(vii|viii|ix|x|xi|xii|7|8|9|10|11|12)$/i);
    if (m) return map[m[1].toLowerCase()] || clean;
    return clean;
  }
  const clsMatch = String(className || '').trim().match(/^(xii|xi|x|ix|viii|vii|12|11|10|9|8|7)\b/i);
  if (clsMatch) return map[clsMatch[1].toLowerCase()] || 'Kelas X';
  return 'Kelas X';
}

function downloadClassTemplate() {
  if (CLS_IS_READ_ONLY) return;
  const headers = ['Nama Kelas', 'Tingkat', 'Tahun Ajaran', 'Kapasitas Maksimal'];
  const rows = [
    ['X-A Merdeka', 'Kelas X', '2026/2027', 32],
    ['X-B Merdeka', 'Kelas X', '2026/2027', 32],
    ['XI-A Merdeka', 'Kelas XI', '2026/2027', 34],
  ];
  SKSD.exportExcelXlsx('template-data-kelas.xlsx', 'Template Data Kelas', headers, rows, [20, 16, 16, 20]);
}

async function importClassesExcel(ev) {
  if (CLS_IS_READ_ONLY) {
    ev.target.value = '';
    return;
  }
  const file = ev.target.files?.[0];
  ev.target.value = '';
  if (!file) return;

  const ext = (file.name.split('.').pop() || '').toLowerCase();
  if (!['xlsx', 'xls', 'csv'].includes(ext)) {
    showClsNotice('Format file harus berupa Excel (.xlsx, .xls) atau CSV (.csv).', true);
    return;
  }
  if (file.size > 5 * 1024 * 1024) {
    showClsNotice('Ukuran file maksimal 5 MB.', true);
    return;
  }

  const lbl = document.getElementById('cls-import-label');
  if (lbl) lbl.textContent = 'Mengimpor...';
  try {
    const rows = await SKSD.readSpreadsheetRows(file);
    const norm = (v) => String(v ?? '').trim().toLowerCase().replace(/\s+/g, ' ');
    let headerIdx = -1, colName = -1, colGrade = -1, colYear = -1, colCap = -1, colHomeroom = -1;
    for (let i = 0; i < Math.min(rows.length, 15); i++) {
      if (!Array.isArray(rows[i])) continue;
      const h = rows[i].map(norm);
      const ni = h.findIndex((x) => [
        'nama kelas', 'kelas', 'rombongan belajar', 'rombel', 'nama rombel', 'kode kelas', 'nama',
      ].includes(x));
      if (ni !== -1) {
        headerIdx = i;
        colName = ni;
        colGrade = h.findIndex((x) => [
          'tingkat', 'jenjang', 'tingkatan', 'tingkat kelas', 'kelas tingkat', 'level', 'fase',
        ].includes(x));
        colYear = h.findIndex((x) => [
          'tahun ajaran', 'thn ajaran', 'tapel', 'ta', 'tahun', 'academic year', 'periode',
        ].includes(x));
        colCap = h.findIndex((x) => [
          'kapasitas maksimal', 'kapasitas', 'kuota', 'daya tampung', 'maksimal siswa', 'jumlah maksimal', 'max siswa', 'capacity',
        ].includes(x));
        colHomeroom = h.findIndex((x) => [
          'wali kelas', 'nama wali kelas', 'walikelas', 'homeroom teacher',
        ].includes(x));
        break;
      }
    }

    if (headerIdx === -1 || colName === -1) {
      showClsNotice('Header kolom tidak dikenali. Pastikan ada kolom "Nama Kelas". Gunakan tombol Template Excel sebagai acuan.', true);
      return;
    }

    const records = [];
    let skipped = 0;
    for (let i = headerIdx + 1; i < rows.length; i++) {
      const r = rows[i];
      if (!Array.isArray(r)) continue;
      const rawName = String(r[colName] ?? '').trim();
      if (!rawName) {
        if (r.some((c) => String(c ?? '').trim() !== '')) skipped++;
        continue;
      }
      const rawGrade = colGrade !== -1 ? String(r[colGrade] ?? '').trim() : '';
      const rawYear = colYear !== -1 ? String(r[colYear] ?? '').trim() : '';
      const rawCap = colCap !== -1 ? String(r[colCap] ?? '').trim() : '';
      const rawHomeroom = colHomeroom !== -1 ? String(r[colHomeroom] ?? '').trim() : '';
      const numCap = Number(rawCap.replace(/[^\d.-]/g, ''));
      const capacity = Number.isFinite(numCap) && numCap > 0 ? Math.min(60, Math.max(1, Math.round(numCap))) : 32;

      records.push({
        name: rawName,
        gradeLevel: normalizeClassGradeLevel(rawGrade, rawName),
        homeroomTeacher: rawHomeroom,
        academicYear: rawYear || '2026/2027',
        capacity,
      });
    }

    if (!records.length) {
      showClsNotice(`Tidak ditemukan baris data kelas yang valid pada file "${file.name}".`, true);
      return;
    }

    const res = await SKSD.post('classes_bulk', { records });
    SKSD.toast(
      `Berhasil mengimpor ${res.total || records.length} data kelas (${res.createdCount || 0} baru, ${res.updatedCount || 0} diperbarui${skipped > 0 ? `, ${skipped} baris dilewati` : ''}).`,
      'success'
    );
    window.location.reload();
  } catch (err) {
    showClsNotice(err.message || 'Gagal membaca file Excel. Pastikan format file .xlsx, .xls, atau .csv valid.', true);
  } finally {
    if (lbl) lbl.textContent = 'Impor Excel';
  }
}
</script>
<?php
if (!$isReadOnlyRole && $role === 'guru' && count($state['academicYears'] ?? []) > 0) {
    require __DIR__ . '/../includes/promote_pull_modal.php';
}
?>
