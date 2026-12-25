<?php
declare(strict_types=1);

$teachers = $state['homeroomTeachers'];
$classes = $state['classes'];
$students = $state['students'];
$subjects = $state['subjects'];
$rawUserRole = strtolower(trim((string)($user['role'] ?? '')));
$isReadOnlyRole = in_array($rawUserRole, ['siswa', 'sekretaris'], true);
$wkLockTooltip = 'Terkunci · Akun Siswa & Sekretaris hanya dapat melihat data';

$totalCount = count($teachers);
$activeCount = count(array_filter($teachers, static fn (array $t): bool => ($t['status'] ?? 'Aktif') === 'Aktif'));
$inactiveCount = $totalCount - $activeCount;
$assignedCount = count(array_filter($teachers, static fn (array $t): bool => !empty($t['classId'])));
$unassignedCount = $totalCount - $assignedCount;
$activePct = $totalCount > 0 ? (int)round(($activeCount / $totalCount) * 100) : 0;
$assignedPct = $totalCount > 0 ? (int)round(($assignedCount / $totalCount) * 100) : 0;

$assignedClassIds = [];
foreach ($teachers as $t) {
    if (!empty($t['classId'])) {
        $assignedClassIds[$t['classId']] = true;
    }
}
$isStudentActive = static fn (array $s): bool => strcasecmp(trim((string)($s['status'] ?? '')), 'Aktif') === 0;
$mentoredStudentsCount = count(array_filter(
    $students,
    static fn (array $s): bool => $isStudentActive($s) && isset($assignedClassIds[(string)($s['classId'] ?? '')])
));

$wkAvatarGradients = [
    'from-teal-500 to-cyan-600',
    'from-indigo-500 to-violet-600',
    'from-rose-500 to-pink-600',
    'from-amber-500 to-orange-600',
    'from-emerald-500 to-teal-600',
    'from-sky-500 to-blue-600',
    'from-fuchsia-500 to-purple-600',
];
$getWkAvatarGradient = static function (string $seed) use ($wkAvatarGradients): string {
    $hash = abs(crc32($seed));
    return $wkAvatarGradients[$hash % count($wkAvatarGradients)];
};
$getWkInitials = static function (string $fullName): string {
    $cleaned = preg_replace('/,.*$/', '', $fullName) ?? $fullName;
    $cleaned = preg_replace('/\b(Dr|Dra|Drs|H|Hj|Ir|Prof)\.\s*/i', '', $cleaned) ?? $cleaned;
    $parts = preg_split('/\s+/', trim($cleaned)) ?: [];
    $parts = array_values(array_filter($parts, static fn (string $p): bool => $p !== ''));
    if (count($parts) === 0) {
        return 'WK';
    }
    if (count($parts) === 1) {
        return strtoupper(substr($parts[0], 0, 2));
    }
    return strtoupper(substr($parts[0], 0, 1) . substr($parts[count($parts) - 1], 0, 1));
};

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
$compareClassSmallest = static function (array $a, array $b) use ($getClassSortRank): int {
    $rankDiff = $getClassSortRank($a) <=> $getClassSortRank($b);
    if ($rankDiff !== 0) {
        return $rankDiff;
    }
    $nameDiff = strnatcasecmp((string)($a['name'] ?? ''), (string)($b['name'] ?? ''));
    if ($nameDiff !== 0) {
        return $nameDiff;
    }
    return strnatcasecmp((string)($a['gradeLevel'] ?? ''), (string)($b['gradeLevel'] ?? ''));
};

usort($classes, $compareClassSmallest);

$classMap = [];
foreach ($classes as $c) {
    $classMap[$c['id']] = $c;
}

usort($teachers, static function (array $a, array $b) use ($classMap, $compareClassSmallest): int {
    $clsA = $classMap[$a['classId'] ?? ''] ?? null;
    $clsB = $classMap[$b['classId'] ?? ''] ?? null;
    if ($clsA !== null && $clsB !== null) {
        $clsDiff = $compareClassSmallest($clsA, $clsB);
        if ($clsDiff !== 0) {
            return $clsDiff;
        }
    } elseif ($clsA !== null && $clsB === null) {
        return -1;
    } elseif ($clsA === null && $clsB !== null) {
        return 1;
    }
    return strnatcasecmp((string)($a['name'] ?? ''), (string)($b['name'] ?? ''));
});

$studentCountByClass = [];
foreach ($students as $s) {
    if ($isStudentActive($s)) {
        $cid = (string)($s['classId'] ?? '');
        $studentCountByClass[$cid] = ($studentCountByClass[$cid] ?? 0) + 1;
    }
}
?>
<style id="wk-page-style">
  @keyframes wkFadeUp {
    from { opacity: 0; transform: translateY(10px); }
    to { opacity: 1; transform: translateY(0); }
  }
  @keyframes wkFloatOrb {
    0%, 100% { transform: translate(0, 0) scale(1); }
    50% { transform: translate(-18px, 14px) scale(1.06); }
  }
  @keyframes wkFloatOrbReverse {
    0%, 100% { transform: translate(0, 0) scale(1); }
    50% { transform: translate(16px, -12px) scale(1.05); }
  }
  @keyframes wkShimmerSweep {
    0% { transform: translateX(-140%) skewX(-12deg); }
    100% { transform: translateX(360%) skewX(-12deg); }
  }
  .wk-fade-up { animation: wkFadeUp 0.35s cubic-bezier(0.16, 1, 0.3, 1) both; }
  .wk-float-orb { animation: wkFloatOrb 11s ease-in-out infinite; }
  .wk-float-orb-reverse { animation: wkFloatOrbReverse 13s ease-in-out infinite; }
  .wk-shimmer-sweep { animation: wkShimmerSweep 6.5s ease-in-out infinite; }
  @media (prefers-reduced-motion: reduce) {
    .wk-fade-up, .wk-float-orb, .wk-float-orb-reverse, .wk-shimmer-sweep { animation: none !important; }
  }
</style>

<div class="space-y-4">
  <!-- Animated Colorful Hero Header -->
  <section class="relative overflow-hidden rounded-3xl shadow-xl shadow-teal-900/10 wk-fade-up">
    <div class="relative bg-gradient-to-br from-teal-600 via-cyan-600 to-indigo-600 nav-animated-gradient px-5 py-5 sm:px-6 sm:py-5 text-white">
      <div aria-hidden="true" class="pointer-events-none absolute -top-16 -right-12 w-64 h-64 rounded-full bg-amber-300/20 blur-3xl wk-float-orb"></div>
      <div aria-hidden="true" class="pointer-events-none absolute -bottom-20 -left-12 w-60 h-60 rounded-full bg-indigo-300/25 blur-3xl wk-float-orb-reverse"></div>
      <div aria-hidden="true" class="pointer-events-none absolute inset-y-0 left-0 w-1/3 bg-gradient-to-r from-transparent via-white/10 to-transparent -skew-x-12 wk-shimmer-sweep"></div>

      <div class="relative flex flex-col gap-4">
        <!-- Top: Title & Description Only -->
        <div class="flex items-start gap-3.5 max-w-3xl">
          <div class="w-11 h-11 rounded-2xl bg-white/18 border border-white/25 backdrop-blur-sm flex items-center justify-center shadow-inner shrink-0">
            <i data-lucide="user-check" class="w-5 h-5 text-white"></i>
          </div>
          <div class="min-w-0">
            <h2 class="text-xl sm:text-2xl font-extrabold tracking-tight leading-tight text-white">Data Wali Kelas</h2>
            <p class="text-xs sm:text-sm text-cyan-50/95 mt-0.5 leading-relaxed">
              Kelola profil wali kelas, mata pelajaran ampu, kontak resmi, dan penugasan kelas binaan yang terhubung langsung ke Data Kelas.
            </p>
            <div class="flex flex-wrap items-center gap-x-2.5 gap-y-1 text-xs font-medium text-white/85 mt-1.5 tabular-nums">
              <span><?= $totalCount ?> total wali kelas</span>
              <span aria-hidden="true">·</span>
              <span><?= $activeCount ?> aktif (<?= $activePct ?>%)</span>
              <span aria-hidden="true">·</span>
              <span><?= $assignedCount ?> kelas binaan terisi</span>
            </div>
          </div>
        </div>

        <!-- Bottom: Filter & Function Buttons -->
        <div class="pt-3.5 border-t border-white/20 flex flex-col xl:flex-row xl:items-center xl:justify-between gap-2.5">
          <div class="flex flex-wrap items-center gap-2">
            <div class="inline-flex items-center gap-1 p-1 bg-white/15 border border-white/20 backdrop-blur-sm rounded-xl w-fit">
              <button type="button" data-status="Aktif" onclick="setWkStatusFilter('Aktif')" class="wk-status-btn px-3 py-1.5 text-xs font-semibold rounded-lg transition-all whitespace-nowrap cursor-pointer text-white/90 hover:text-white hover:bg-white/15">
                Aktif (<?= $activeCount ?>)
              </button>
              <button type="button" data-status="Nonaktif" onclick="setWkStatusFilter('Nonaktif')" class="wk-status-btn px-3 py-1.5 text-xs font-semibold rounded-lg transition-all whitespace-nowrap cursor-pointer text-white/90 hover:text-white hover:bg-white/15">
                Nonaktif (<?= $inactiveCount ?>)
              </button>
            </div>
          </div>

          <?php if ($isReadOnlyRole): ?>
            <div class="flex flex-wrap items-center gap-2 shrink-0">
              <button type="button" disabled title="<?= e($wkLockTooltip) ?>" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-white/60 bg-white/10 border border-white/15 rounded-xl whitespace-nowrap shrink-0 cursor-not-allowed opacity-75">
                <i data-lucide="lock" class="w-3.5 h-3.5"></i>
                Template Excel
              </button>
              <button type="button" disabled title="<?= e($wkLockTooltip) ?>" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-white/60 bg-white/10 border border-white/15 rounded-xl whitespace-nowrap shrink-0 cursor-not-allowed opacity-75">
                <i data-lucide="lock" class="w-3.5 h-3.5"></i>
                Impor Excel
              </button>
              <button type="button" disabled title="<?= e($wkLockTooltip) ?>" class="inline-flex items-center gap-1.5 px-3.5 py-1.5 text-xs font-bold text-white/60 bg-white/10 border border-white/15 rounded-xl whitespace-nowrap shrink-0 cursor-not-allowed opacity-75">
                <i data-lucide="lock" class="w-3.5 h-3.5"></i>
                Tambah Wali Kelas
              </button>
              <button type="button" disabled title="<?= e($wkLockTooltip) ?>" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-white/60 bg-white/10 border border-white/15 rounded-xl whitespace-nowrap shrink-0 cursor-not-allowed opacity-75">
                <i data-lucide="lock" class="w-3.5 h-3.5"></i>
                Hapus Semua
              </button>
            </div>
          <?php elseif ($role === 'guru'): ?>
            <div class="flex flex-wrap items-center gap-2 shrink-0">
              <button type="button" onclick="downloadWkTemplate()" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-white bg-white/15 hover:bg-white/25 border border-white/25 backdrop-blur-sm rounded-xl transition-all whitespace-nowrap shrink-0 cursor-pointer">
                <i data-lucide="download" class="w-3.5 h-3.5"></i>
                Template Excel
              </button>
              <label class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-white bg-emerald-500/90 hover:bg-emerald-400 border border-white/25 rounded-xl shadow-md shadow-emerald-950/20 transition-all whitespace-nowrap shrink-0 cursor-pointer">
                <i data-lucide="file-spreadsheet" class="w-3.5 h-3.5"></i>
                <span id="wk-import-label">Impor Excel</span>
                <input type="file" accept=".xlsx,.xls,.csv" onchange="importWkExcel(event)" class="hidden">
              </label>
              <button type="button" onclick="openTeacherForm()" class="relative overflow-hidden nav-cta-shimmer inline-flex items-center gap-1.5 px-3.5 py-1.5 text-xs font-bold text-white bg-gradient-to-r from-amber-500 via-orange-500 to-rose-500 hover:from-amber-400 hover:to-rose-400 border border-white/25 rounded-xl shadow-md shadow-orange-950/25 transition-all whitespace-nowrap shrink-0 cursor-pointer">
                <i data-lucide="plus" class="w-3.5 h-3.5"></i>
                Tambah Wali Kelas
              </button>
              <?php if ($isAdmin): ?>
                <button type="button" onclick="toggleWkConfirmDeleteAll(true)" <?= $totalCount === 0 ? 'disabled' : '' ?> class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-white bg-rose-500/80 hover:bg-rose-500 border border-white/25 disabled:opacity-45 rounded-xl transition-all whitespace-nowrap shrink-0 cursor-pointer">
                  <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                  Hapus Semua
                </button>
              <?php endif; ?>
            </div>
          <?php endif; ?>
        </div>
      </div>
    </div>
    <div aria-hidden="true" class="h-1 w-full bg-gradient-to-r from-amber-400 via-rose-500 via-violet-500 to-sky-400"></div>
  </section>

  <?php if ($isReadOnlyRole): ?>
    <div class="bg-amber-50/90 border border-amber-200 rounded-2xl px-4 py-2.5 flex items-center gap-2.5 text-xs text-amber-900 shadow-2xs">
      <i data-lucide="lock" class="w-4 h-4 text-amber-600 shrink-0"></i>
      <span>
        <strong>Mode Lihat Saja (Akun Siswa &amp; Sekretaris):</strong> Seluruh tombol fungsi pada menu Data Wali Kelas dikunci. Anda hanya dapat melihat data wali kelas.
      </span>
    </div>
  <?php endif; ?>

  <?php if (!$isReadOnlyRole): ?>
    <!-- Inline Delete All Confirmation -->
    <div id="wk-delete-all-banner" class="hidden bg-rose-50 border border-rose-200 rounded-2xl p-4 sm:px-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 shadow-xs">
      <div class="text-xs text-rose-900 leading-relaxed">
        <span class="font-bold">Konfirmasi Hapus Semua Data Wali Kelas: </span>
        Seluruh <?= $totalCount ?> data wali kelas akan dihapus dan penugasan wali kelas pada setiap kelas akan dikosongkan.
      </div>
      <div class="flex items-center gap-2 shrink-0">
        <button type="button" onclick="toggleWkConfirmDeleteAll(false)" class="px-3.5 py-2 text-xs font-semibold text-slate-700 bg-white hover:bg-slate-100 border border-slate-300 rounded-xl cursor-pointer whitespace-nowrap">Batal</button>
        <button type="button" onclick="confirmDeleteAllTeachers()" class="inline-flex items-center gap-1.5 px-3.5 py-2 text-xs font-semibold text-white bg-rose-600 hover:bg-rose-700 rounded-xl cursor-pointer whitespace-nowrap">
          <i data-lucide="trash-2" class="w-3.5 h-3.5"></i> Ya, Hapus Semua
        </button>
      </div>
    </div>
  <?php endif; ?>

  <!-- Import Notice -->
  <div id="wk-import-notice" class="hidden rounded-2xl border px-4 py-3 text-xs flex items-center justify-between gap-3 shadow-xs">
    <span id="wk-import-notice-text" class="font-semibold"></span>
    <button type="button" onclick="document.getElementById('wk-import-notice').classList.add('hidden')" class="p-1 hover:bg-black/5 rounded-lg cursor-pointer shrink-0">
      <i data-lucide="x" class="w-3.5 h-3.5"></i>
    </button>
  </div>

  <!-- 4-Column Compact Vibrant KPI Strip -->
  <div class="grid grid-cols-2 xl:grid-cols-4 gap-2.5">
    <div class="group bg-white border border-teal-200/80 rounded-xl overflow-hidden shadow-xs hover:shadow-sm hover:-translate-y-0.5 transition-all">
      <div class="h-1 bg-gradient-to-r from-teal-500 to-cyan-500"></div>
      <div class="px-3.5 py-2.5">
        <div class="flex items-center justify-between gap-2">
          <div class="min-w-0">
            <div class="text-[11px] font-semibold text-teal-800 truncate">Wali Kelas Aktif</div>
            <div class="text-xl font-extrabold text-slate-900 font-mono tabular-nums leading-tight mt-0.5"><?= $activeCount ?></div>
          </div>
          <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-teal-500 to-cyan-500 text-white flex items-center justify-center shadow-xs shrink-0">
            <i data-lucide="user-check" class="w-4 h-4"></i>
          </div>
        </div>
        <div class="mt-2">
          <div class="h-1 w-full rounded-full bg-teal-100 overflow-hidden">
            <div class="h-full rounded-full bg-gradient-to-r from-teal-500 to-cyan-500 transition-all duration-300" style="width: <?= $activePct ?>%"></div>
          </div>
          <div class="text-[11px] text-slate-500 mt-1 tabular-nums truncate"><?= $activePct ?>% dari <?= $totalCount ?> wali kelas</div>
        </div>
      </div>
    </div>

    <div class="group bg-white border border-emerald-200/80 rounded-xl overflow-hidden shadow-xs hover:shadow-sm hover:-translate-y-0.5 transition-all">
      <div class="h-1 bg-gradient-to-r from-emerald-500 to-teal-500"></div>
      <div class="px-3.5 py-2.5">
        <div class="flex items-center justify-between gap-2">
          <div class="min-w-0">
            <div class="text-[11px] font-semibold text-emerald-800 truncate">Memegang Kelas Binaan</div>
            <div class="text-xl font-extrabold text-slate-900 font-mono tabular-nums leading-tight mt-0.5"><?= $assignedCount ?></div>
          </div>
          <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-emerald-500 to-teal-500 text-white flex items-center justify-center shadow-xs shrink-0">
            <i data-lucide="book-open" class="w-4 h-4"></i>
          </div>
        </div>
        <div class="mt-2">
          <div class="h-1 w-full rounded-full bg-emerald-100 overflow-hidden">
            <div class="h-full rounded-full bg-gradient-to-r from-emerald-500 to-teal-500 transition-all duration-300" style="width: <?= $assignedPct ?>%"></div>
          </div>
          <div class="text-[11px] text-slate-500 mt-1 tabular-nums truncate"><?= $assignedPct ?>% sudah memiliki kelas</div>
        </div>
      </div>
    </div>

    <div class="group bg-white border border-indigo-200/80 rounded-xl overflow-hidden shadow-xs hover:shadow-sm hover:-translate-y-0.5 transition-all">
      <div class="h-1 bg-gradient-to-r from-indigo-500 to-violet-500"></div>
      <div class="px-3.5 py-2.5">
        <div class="flex items-center justify-between gap-2">
          <div class="min-w-0">
            <div class="text-[11px] font-semibold text-indigo-800 truncate">Total Siswa Binaan</div>
            <div class="text-xl font-extrabold text-slate-900 font-mono tabular-nums leading-tight mt-0.5"><?= $mentoredStudentsCount ?></div>
          </div>
          <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-indigo-500 to-violet-500 text-white flex items-center justify-center shadow-xs shrink-0">
            <i data-lucide="graduation-cap" class="w-4 h-4"></i>
          </div>
        </div>
        <div class="text-[11px] text-slate-500 mt-3 truncate">Siswa aktif di seluruh kelas binaan</div>
      </div>
    </div>

    <div class="group bg-white border border-amber-200/80 rounded-xl overflow-hidden shadow-xs hover:shadow-sm hover:-translate-y-0.5 transition-all">
      <div class="h-1 bg-gradient-to-r from-amber-500 to-orange-500"></div>
      <div class="px-3.5 py-2.5">
        <div class="flex items-center justify-between gap-2">
          <div class="min-w-0">
            <div class="text-[11px] font-semibold text-amber-800 truncate">Belum Ditugaskan</div>
            <div class="text-xl font-extrabold text-slate-900 font-mono tabular-nums leading-tight mt-0.5"><?= $unassignedCount ?></div>
          </div>
          <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-amber-500 to-orange-500 text-white flex items-center justify-center shadow-xs shrink-0">
            <i data-lucide="user-minus" class="w-4 h-4"></i>
          </div>
        </div>
        <div class="text-[11px] text-slate-500 mt-3 truncate"><?= $unassignedCount > 0 ? 'Menunggu penempatan kelas' : 'Semua wali kelas tertugaskan' ?></div>
      </div>
    </div>
  </div>

  <?php if (!$isReadOnlyRole): ?>
    <!-- Add / Edit Form -->
    <form id="teacher-form" class="hidden bg-white border border-teal-200/90 rounded-2xl overflow-hidden shadow-md shadow-teal-900/5 wk-fade-up">
      <div class="h-1.5 w-full bg-gradient-to-r from-teal-500 via-cyan-500 to-indigo-500"></div>
      <div class="p-6 space-y-5">
        <div class="flex items-center justify-between border-b border-slate-100 pb-4">
          <div class="flex items-center gap-3">
            <div class="w-9 h-9 rounded-xl bg-gradient-to-br from-teal-500 to-indigo-500 text-white flex items-center justify-center shadow-xs shrink-0">
              <i data-lucide="user-check" class="w-4 h-4"></i>
            </div>
            <div>
              <h3 id="teacher-modal-title" class="text-base font-bold text-slate-900">Tambah Wali Kelas Baru</h3>
              <p class="text-xs text-slate-500">Lengkapi identitas dan pilih kelas binaan untuk sinkronisasi otomatis.</p>
            </div>
          </div>
          <button type="button" onclick="closeTeacherForm()" class="inline-flex items-center gap-1 px-3 py-1.5 text-xs font-semibold text-slate-600 hover:text-slate-900 hover:bg-slate-100 rounded-lg cursor-pointer transition-colors">
            <i data-lucide="x" class="w-3.5 h-3.5"></i>
            Tutup
          </button>
        </div>
        <input type="hidden" id="wk-id">
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
          <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1.5">NIP / NUPTK</label>
            <input id="wk-nip" type="text" placeholder="Contoh: 198506122010011005" class="w-full px-3.5 py-2.5 text-sm font-mono border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-teal-500 focus:border-teal-500">
          </div>
          <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1.5">Nama Lengkap &amp; Gelar</label>
            <input id="wk-name" type="text" required placeholder="Contoh: Siti Aminah, S.Pd." class="w-full px-3.5 py-2.5 text-sm border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-teal-500 focus:border-teal-500">
          </div>
          <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1.5">Mata Pelajaran Ampu</label>
            <input id="wk-subject" type="text" list="wk-sub-list" class="w-full px-3.5 py-2.5 text-sm border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-teal-500 focus:border-teal-500">
            <datalist id="wk-sub-list">
              <?php foreach ($subjects as $s): ?><option value="<?= e($s) ?>"><?php endforeach; ?>
            </datalist>
          </div>
          <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1.5">No. Telepon / WhatsApp</label>
            <input id="wk-phone" type="text" placeholder="0812-xxxx-xxxx" class="w-full px-3.5 py-2.5 text-sm font-mono border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-teal-500 focus:border-teal-500">
          </div>
          <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1.5">Email Sekolah</label>
            <input id="wk-email" type="email" placeholder="nama@sekolahku.sch.id" class="w-full px-3.5 py-2.5 text-sm border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-teal-500 focus:border-teal-500">
          </div>
          <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1.5">Kelas Binaan</label>
            <select id="wk-class" class="w-full px-3.5 py-2.5 text-sm border border-slate-300 rounded-xl bg-white focus:outline-none focus:ring-2 focus:ring-teal-500 focus:border-teal-500">
              <option value="">Belum Ditugaskan</option>
              <?php foreach ($classes as $c): ?>
                <option value="<?= e($c['id']) ?>"><?= e($c['name']) ?> (<?= e($c['gradeLevel']) ?>)</option>
              <?php endforeach; ?>
            </select>
          </div>
          <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1.5">Status Tugas</label>
            <select id="wk-status" class="w-full px-3.5 py-2.5 text-sm border border-slate-300 rounded-xl bg-white focus:outline-none focus:ring-2 focus:ring-teal-500 focus:border-teal-500">
              <option value="Aktif">Aktif</option>
              <option value="Nonaktif">Nonaktif</option>
            </select>
          </div>
        </div>
        <div class="flex items-center justify-end gap-3 pt-2 border-t border-slate-100">
          <button type="button" onclick="closeTeacherForm()" class="px-4 py-2 text-xs font-semibold text-slate-700 bg-slate-100 hover:bg-slate-200 rounded-xl transition-colors cursor-pointer whitespace-nowrap">Batal</button>
          <button type="submit" id="wk-submit-btn" class="relative overflow-hidden nav-cta-shimmer px-5 py-2 text-xs font-bold text-white bg-gradient-to-r from-teal-600 via-cyan-600 to-indigo-600 hover:from-teal-700 hover:to-indigo-700 disabled:opacity-50 rounded-xl shadow-md shadow-teal-500/20 transition-all cursor-pointer whitespace-nowrap">Simpan Wali Kelas</button>
        </div>
      </div>
    </form>
  <?php endif; ?>

  <!-- Wali Kelas Data Table Card -->
  <div class="bg-white border border-slate-200/80 rounded-2xl overflow-hidden shadow-sm">
    <div class="h-1.5 w-full bg-gradient-to-r from-teal-500 via-cyan-500 via-indigo-500 to-violet-500"></div>
    <div class="px-5 py-3.5 sm:px-6 flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 bg-slate-50/60">
      <div class="flex items-center gap-2 text-xs text-slate-600">
        <span class="font-bold text-slate-900">Daftar Wali Kelas</span>
        <span aria-hidden="true">·</span>
        <span id="wk-visible-count" class="tabular-nums">Menampilkan <?= $totalCount ?> dari <?= $totalCount ?> data</span>
      </div>
      <button id="wk-reset-filter-btn" type="button" onclick="resetWkFilters()" class="hidden text-xs font-semibold text-teal-700 hover:text-teal-900 cursor-pointer whitespace-nowrap">
        Reset Filter
      </button>
    </div>

    <div class="overflow-x-auto">
      <table class="w-full text-sm">
        <thead>
          <tr class="bg-gradient-to-r from-teal-600 via-cyan-600 to-indigo-600 text-left text-xs font-semibold text-white">
            <th class="py-3.5 px-6 whitespace-nowrap">Wali Kelas &amp; Mapel</th>
            <th class="py-3.5 px-4 whitespace-nowrap">NIP / NUPTK</th>
            <th class="py-3.5 px-4 whitespace-nowrap">Kelas Binaan</th>
            <th class="py-3.5 px-4 whitespace-nowrap">Kontak</th>
            <th class="py-3.5 px-4 whitespace-nowrap">Status</th>
            <th class="py-3.5 px-6 text-right whitespace-nowrap">Aksi</th>
          </tr>
        </thead>
        <tbody id="wk-tbody" class="divide-y divide-slate-100">
          <?php foreach ($teachers as $t):
            $cls = $classMap[$t['classId'] ?? ''] ?? null;
            $stuCnt = $cls ? ($studentCountByClass[$cls['id']] ?? 0) : 0;
            $searchBlob = strtolower(($t['name'] ?? '') . ' ' . ($t['nip'] ?? '') . ' ' . ($t['subjectSpecialty'] ?? '') . ' ' . ($cls['name'] ?? ''));
            $avatarGrad = $getWkAvatarGradient((string)($t['id'] ?? $t['name'] ?? ''));
            $initials = $getWkInitials((string)($t['name'] ?? ''));
            $isActive = ($t['status'] ?? 'Aktif') === 'Aktif';
          ?>
            <tr class="wk-row even:bg-slate-50/45 hover:bg-teal-50/50 transition-colors" data-status="<?= e($t['status'] ?? 'Aktif') ?>" data-search="<?= e($searchBlob) ?>">
              <td class="py-3.5 px-6">
                <div class="flex items-center gap-3">
                  <div class="w-10 h-10 rounded-xl bg-gradient-to-br <?= $avatarGrad ?> text-white text-xs font-bold flex items-center justify-center shadow-xs shrink-0">
                    <?= e($initials) ?>
                  </div>
                  <div class="min-w-0">
                    <div class="font-bold text-slate-900 truncate"><?= e($t['name']) ?></div>
                    <div class="text-xs text-teal-700 font-medium mt-0.5 truncate"><?= e($t['subjectSpecialty']) ?></div>
                  </div>
                </div>
              </td>
              <td class="py-3.5 px-4 font-mono tabular-nums text-xs text-slate-600 whitespace-nowrap"><?= e($t['nip']) ?></td>
              <td class="py-3.5 px-4 whitespace-nowrap">
                <?php if ($cls): ?>
                  <div>
                    <div class="font-bold text-indigo-800"><?= e($cls['name']) ?></div>
                    <div class="text-xs font-mono tabular-nums text-slate-500"><?= $stuCnt ?> siswa aktif</div>
                  </div>
                <?php else: ?>
                  <span class="text-xs font-medium text-amber-700">Belum ditugaskan</span>
                <?php endif; ?>
              </td>
              <td class="py-3.5 px-4 text-xs text-slate-600">
                <div class="flex items-center gap-1.5 font-mono tabular-nums">
                  <i data-lucide="phone" class="w-3.5 h-3.5 text-teal-600 shrink-0"></i>
                  <span><?= e($t['phone']) ?></span>
                </div>
                <?php if (!empty($t['email']) && $t['email'] !== '-'): ?>
                  <div class="flex items-center gap-1.5 mt-0.5 text-slate-500">
                    <i data-lucide="mail" class="w-3.5 h-3.5 text-indigo-400 shrink-0"></i>
                    <span><?= e($t['email']) ?></span>
                  </div>
                <?php endif; ?>
              </td>
              <td class="py-3.5 px-4 whitespace-nowrap">
                <?php if ($isActive): ?>
                  <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-emerald-700">
                    <i data-lucide="check-circle-2" class="w-3.5 h-3.5 shrink-0"></i>
                    Aktif
                  </span>
                <?php else: ?>
                  <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-500">
                    <i data-lucide="x-circle" class="w-3.5 h-3.5 shrink-0"></i>
                    <?= e($t['status']) ?>
                  </span>
                <?php endif; ?>
              </td>
              <td class="py-3.5 px-6 text-right whitespace-nowrap">
                <div class="inline-flex items-center justify-end gap-1.5">
                  <?php if ($cls): ?>
                    <?php if ($isReadOnlyRole): ?>
                      <button type="button" disabled title="<?= e($wkLockTooltip) ?>" class="inline-flex items-center gap-1 px-3 py-1.5 text-xs font-semibold text-slate-400 bg-slate-100 border border-slate-200 rounded-lg cursor-not-allowed opacity-75 whitespace-nowrap">
                        <i data-lucide="lock" class="w-3.5 h-3.5"></i>
                        Siswa
                      </button>
                    <?php else: ?>
                      <a href="index.php?menu=siswa&classId=<?= e($cls['id']) ?>" title="Lihat Siswa Binaan" class="inline-flex items-center gap-1 px-3 py-1.5 text-xs font-semibold text-indigo-700 bg-indigo-50 hover:bg-indigo-100 rounded-lg transition-colors whitespace-nowrap">
                        <i data-lucide="users" class="w-3.5 h-3.5"></i>
                        Siswa
                      </a>
                    <?php endif; ?>
                  <?php endif; ?>
                  <?php if ($isReadOnlyRole): ?>
                    <button type="button" disabled title="<?= e($wkLockTooltip) ?>" class="p-2 text-slate-400 bg-slate-100 border border-slate-200 rounded-lg cursor-not-allowed opacity-75">
                      <i data-lucide="lock" class="w-4 h-4"></i>
                    </button>
                    <button type="button" disabled title="<?= e($wkLockTooltip) ?>" class="p-2 text-slate-400 bg-slate-100 border border-slate-200 rounded-lg cursor-not-allowed opacity-75">
                      <i data-lucide="lock" class="w-4 h-4"></i>
                    </button>
                  <?php else: ?>
                    <?php if ($role === 'guru'): ?>
                      <button type="button" onclick='openTeacherForm(<?= json_encode($t, JSON_UNESCAPED_UNICODE | JSON_HEX_APOS | JSON_HEX_QUOT) ?>)' title="Edit Wali Kelas" class="p-2 text-teal-700 hover:text-teal-900 bg-teal-50/70 hover:bg-teal-100 rounded-lg transition-colors cursor-pointer">
                        <i data-lucide="edit-3" class="w-4 h-4"></i>
                      </button>
                    <?php endif; ?>
                    <?php if ($isAdmin): ?>
                      <button type="button" onclick="deleteTeacher('<?= e($t['id']) ?>', '<?= e($t['name']) ?>')" title="Hapus Wali Kelas" class="p-2 text-rose-600 hover:text-rose-800 bg-rose-50/70 hover:bg-rose-100 rounded-lg transition-colors cursor-pointer">
                        <i data-lucide="trash-2" class="w-4 h-4"></i>
                      </button>
                    <?php endif; ?>
                  <?php endif; ?>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
          <tr id="wk-empty-row" class="<?= $totalCount > 0 ? 'hidden' : '' ?>">
            <td colspan="6" class="py-14 px-6 text-center">
              <div class="flex flex-col items-center justify-center max-w-sm mx-auto gap-3">
                <div class="w-12 h-12 rounded-2xl bg-gradient-to-br from-teal-100 to-indigo-100 text-teal-700 flex items-center justify-center">
                  <i data-lucide="user-check" class="w-6 h-6"></i>
                </div>
                <div>
                  <div class="text-sm font-bold text-slate-800">Data wali kelas tidak ditemukan</div>
                  <p class="text-xs text-slate-500 mt-1">
                    <?= $totalCount === 0
                      ? 'Tambahkan wali kelas pertama atau impor dari file Excel untuk mulai mengelola kelas binaan.'
                      : 'Pilih filter status lainnya untuk melihat data wali kelas.' ?>
                  </p>
                </div>
                <?php if ($totalCount === 0 && $isReadOnlyRole): ?>
                  <button type="button" disabled title="<?= e($wkLockTooltip) ?>" class="inline-flex items-center gap-1.5 px-4 py-2 text-xs font-bold text-slate-400 bg-slate-100 border border-slate-200 rounded-xl cursor-not-allowed opacity-75 whitespace-nowrap">
                    <i data-lucide="lock" class="w-4 h-4"></i>
                    Tambah Wali Kelas Pertama
                  </button>
                <?php elseif ($totalCount === 0 && $role === 'guru'): ?>
                  <button type="button" onclick="openTeacherForm()" class="inline-flex items-center gap-1.5 px-4 py-2 text-xs font-bold text-white bg-gradient-to-r from-teal-600 to-indigo-600 hover:from-teal-700 hover:to-indigo-700 rounded-xl shadow-xs cursor-pointer whitespace-nowrap">
                    <i data-lucide="plus" class="w-4 h-4"></i>
                    Tambah Wali Kelas Pertama
                  </button>
                <?php else: ?>
                  <button type="button" onclick="resetWkFilters()" class="px-4 py-2 text-xs font-semibold text-teal-800 bg-teal-50 hover:bg-teal-100 rounded-xl cursor-pointer whitespace-nowrap">
                    Tampilkan Semua Data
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
const WK_CLASSES = <?= json_encode($classes, JSON_UNESCAPED_UNICODE) ?>;
const WK_SUBJECTS = <?= json_encode($subjects, JSON_UNESCAPED_UNICODE) ?>;
const WK_IS_READ_ONLY = <?= $isReadOnlyRole ? 'true' : 'false' ?>;
let wkStatusFilter = 'ALL';

const WK_TOTAL_COUNT = <?= $totalCount ?>;

function setWkStatusFilter(status) {
  wkStatusFilter = (status !== 'ALL' && wkStatusFilter === status) ? 'ALL' : status;
  document.querySelectorAll('.wk-status-btn').forEach((btn) => {
    const active = btn.dataset.status === wkStatusFilter;
    btn.className = 'wk-status-btn px-3 py-1.5 text-xs font-semibold rounded-lg transition-all whitespace-nowrap cursor-pointer ' +
      (active ? 'bg-white text-teal-800 shadow-sm' : 'text-white/90 hover:text-white hover:bg-white/15');
  });
  filterWkTable();
}

function resetWkFilters() {
  setWkStatusFilter('ALL');
}

function filterWkTable() {
  let visible = 0;
  document.querySelectorAll('#wk-tbody .wk-row').forEach((tr) => {
    const show = wkStatusFilter === 'ALL' || tr.dataset.status === wkStatusFilter;
    tr.classList.toggle('hidden', !show);
    if (show) visible++;
  });
  const emptyRow = document.getElementById('wk-empty-row');
  if (emptyRow) emptyRow.classList.toggle('hidden', visible > 0);

  const countEl = document.getElementById('wk-visible-count');
  if (countEl) countEl.textContent = `Menampilkan ${visible} dari ${WK_TOTAL_COUNT} data`;

  const resetBtn = document.getElementById('wk-reset-filter-btn');
  if (resetBtn) resetBtn.classList.toggle('hidden', wkStatusFilter === 'ALL');
}

function openTeacherForm(item = null) {
  if (WK_IS_READ_ONLY) return;
  const form = document.getElementById('teacher-form');
  if (!form) return;
  document.getElementById('teacher-modal-title').textContent = item ? 'Ubah Data Wali Kelas' : 'Tambah Wali Kelas Baru';
  document.getElementById('wk-submit-btn').textContent = item ? 'Simpan Perubahan' : 'Simpan Wali Kelas';
  document.getElementById('wk-id').value = item ? item.id : '';
  document.getElementById('wk-nip').value = item ? item.nip : '';
  document.getElementById('wk-name').value = item ? item.name : '';
  document.getElementById('wk-subject').value = item ? item.subjectSpecialty : (WK_SUBJECTS[0] || 'Matematika');
  document.getElementById('wk-class').value = item ? (item.classId || '') : '';
  document.getElementById('wk-phone').value = item ? item.phone : '';
  document.getElementById('wk-email').value = item ? item.email : '';
  document.getElementById('wk-status').value = item ? item.status : 'Aktif';
  form.classList.remove('hidden');
  form.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
}

function closeTeacherForm() {
  const form = document.getElementById('teacher-form');
  if (form) form.classList.add('hidden');
}

function showWkNotice(msg, isWarn = false) {
  const box = document.getElementById('wk-import-notice');
  const txt = document.getElementById('wk-import-notice-text');
  if (!box || !txt) return;
  box.className = 'rounded-xl border px-4 py-3 text-xs flex items-center justify-between gap-3 ' +
    (isWarn ? 'bg-amber-50 border-amber-200 text-amber-900' : 'bg-emerald-50 border-emerald-200 text-emerald-900');
  txt.textContent = msg;
  box.classList.remove('hidden');
}

function toggleWkConfirmDeleteAll(show) {
  if (WK_IS_READ_ONLY) return;
  const b = document.getElementById('wk-delete-all-banner');
  if (b) b.classList.toggle('hidden', !show);
}

const wkFormEl = document.getElementById('teacher-form');
if (wkFormEl && !WK_IS_READ_ONLY) {
  wkFormEl.addEventListener('submit', async (ev) => {
    ev.preventDefault();
    const id = document.getElementById('wk-id').value;
    const payload = {
      id,
      nip: document.getElementById('wk-nip').value.trim() || '-',
      name: document.getElementById('wk-name').value.trim(),
      subjectSpecialty: document.getElementById('wk-subject').value.trim() || 'Umum',
      classId: document.getElementById('wk-class').value,
      phone: document.getElementById('wk-phone').value.trim() || '-',
      email: document.getElementById('wk-email').value.trim() || '-',
      status: document.getElementById('wk-status').value,
    };
    try {
      await SKSD.post(id ? 'homeroom_update' : 'homeroom_create', payload);
      SKSD.toast(id ? 'Data wali kelas diperbarui.' : 'Wali kelas berhasil ditambahkan.', 'success');
      window.location.reload();
    } catch (err) {
      SKSD.toast(err.message || 'Gagal menyimpan data wali kelas.', 'error');
    }
  });
}

function deleteTeacher(id, name) {
  if (WK_IS_READ_ONLY) return;
  SKSD.confirmModal({
    title: 'Hapus Wali Kelas',
    message: `Hapus data wali kelas "${name}"?`,
    confirmText: 'Hapus',
    danger: true,
    onConfirm: async () => {
      await SKSD.post('homeroom_delete', { id });
      SKSD.toast('Data wali kelas dipindahkan ke arsip penghapusan.', 'success');
      window.location.reload();
    },
  });
}

async function confirmDeleteAllTeachers() {
  if (WK_IS_READ_ONLY) return;
  try {
    await SKSD.post('homeroom_delete_all');
    SKSD.toast('Semua data wali kelas dihapus.', 'success');
    window.location.reload();
  } catch (err) {
    SKSD.toast(err.message || 'Gagal menghapus semua data wali kelas.', 'error');
  }
}

function downloadWkTemplate() {
  if (WK_IS_READ_ONLY) return;
  const c1 = WK_CLASSES[0]?.name || 'X-A Merdeka';
  const c2 = WK_CLASSES[1]?.name || 'X-B Merdeka';
  const rows = [
    ['NIP / NUPTK', 'Nama Lengkap & Gelar', 'Mata Pelajaran Ampu', 'No. Telepon / WhatsApp', 'Email Sekolah', 'Kelas Binaan', 'Status'],
    ['198506122010011005', 'Siti Aminah, S.Pd.', WK_SUBJECTS[0] || 'Matematika', '0812-3456-7890', 'siti.aminah@sekolahku.sch.id', c1, 'Aktif'],
    ['198809142014021003', 'Hendra Wijaya, M.Pd.', WK_SUBJECTS[1] || 'Bahasa Indonesia', '0813-9876-5432', 'hendra.wijaya@sekolahku.sch.id', c2, 'Aktif'],
  ];
  SKSD.exportExcelXlsx('template-wali-kelas.xlsx', 'Template Wali Kelas', rows[0], rows.slice(1), [22, 28, 22, 22, 28, 18, 12]);
}

async function importWkExcel(ev) {
  if (WK_IS_READ_ONLY) {
    ev.target.value = '';
    return;
  }
  const file = ev.target.files?.[0];
  ev.target.value = '';
  if (!file) return;
  const lbl = document.getElementById('wk-import-label');
  if (lbl) lbl.textContent = 'Mengimpor...';
  try {
    const rows = await SKSD.readSpreadsheetRows(file);
    const norm = (v) => String(v ?? '').trim().toLowerCase().replace(/\s+/g, ' ');
    let headerIdx = -1, colNip = -1, colName = -1, colSubject = -1, colPhone = -1, colEmail = -1, colClass = -1, colStatus = -1;
    for (let i = 0; i < Math.min(rows.length, 15); i++) {
      const h = rows[i].map(norm);
      const ni = h.findIndex((x) => ['nama', 'nama lengkap', 'nama lengkap & gelar', 'nama wali kelas', 'wali kelas', 'nama guru'].includes(x));
      if (ni !== -1) {
        headerIdx = i; colName = ni;
        colNip = h.findIndex((x) => ['nip', 'nip / nuptk', 'nip/nuptk', 'nuptk'].includes(x));
        colSubject = h.findIndex((x) => ['mapel', 'mata pelajaran', 'mata pelajaran ampu', 'bidang studi'].includes(x));
        colPhone = h.findIndex((x) => ['no. telepon / whatsapp', 'no telepon', 'no. telepon', 'telepon', 'no hp', 'hp', 'whatsapp', 'kontak'].includes(x));
        colEmail = h.findIndex((x) => ['email', 'email sekolah', 'surel'].includes(x));
        colClass = h.findIndex((x) => ['kelas', 'kelas binaan', 'rombel', 'nama kelas'].includes(x));
        colStatus = h.findIndex((x) => ['status', 'status tugas'].includes(x));
        break;
      }
    }
    if (headerIdx === -1) {
      showWkNotice('Header kolom tidak dikenali. Gunakan tombol Template Excel sebagai acuan.', true);
      return;
    }
    const classByName = new Map(WK_CLASSES.map((c) => [norm(c.name), c]));
    const records = [];
    for (let i = headerIdx + 1; i < rows.length; i++) {
      const r = rows[i];
      const name = String(r[colName] ?? '').trim();
      if (!name) continue;
      const clsMatch = colClass !== -1 ? classByName.get(norm(r[colClass])) : null;
      const stRaw = colStatus !== -1 ? norm(r[colStatus]) : '';
      records.push({
        nip: (colNip !== -1 ? String(r[colNip] ?? '').trim() : '') || '-',
        name,
        subjectSpecialty: (colSubject !== -1 ? String(r[colSubject] ?? '').trim() : '') || WK_SUBJECTS[0] || 'Umum',
        phone: (colPhone !== -1 ? String(r[colPhone] ?? '').trim() : '') || '-',
        email: (colEmail !== -1 ? String(r[colEmail] ?? '').trim() : '') || '-',
        classId: clsMatch?.id || '',
        status: (stRaw === 'nonaktif' || stRaw === 'tidak aktif') ? 'Nonaktif' : 'Aktif',
      });
    }
    if (!records.length) {
      showWkNotice('Tidak ditemukan baris data wali kelas yang valid.', true);
      return;
    }
    const res = await SKSD.post('homeroom_bulk', { records });
    SKSD.toast(`Berhasil mengimpor ${res.total || records.length} data wali kelas.`, 'success');
    window.location.reload();
  } catch (err) {
    showWkNotice(err.message || 'Gagal membaca file Excel/CSV.', true);
  } finally {
    if (lbl) lbl.textContent = 'Impor Excel';
  }
}
</script>
