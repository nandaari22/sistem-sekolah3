<?php
declare(strict_types=1);

$schedules = $state['schedules'] ?? [];
$classes = $state['classes'] ?? [];
$subjects = $state['subjects'] ?? [];
$subjectItems = $state['subjectItems'] ?? [];
if (empty($subjectItems) && !empty($subjects)) {
    foreach ($subjects as $idx => $sName) {
        $subjectItems[] = [
            'id' => 'sub-' . $idx,
            'name' => (string)$sName,
            'group' => 'Umum',
            'teacherName' => '',
        ];
    }
}

$classMap = [];
foreach ($classes as $c) {
    $classMap[$c['id']] = $c['name'];
}
$gradeLevels = array_values(array_unique(array_map(
    static fn (array $c): string => trim((string)($c['gradeLevel'] ?? '')) ?: 'Lainnya',
    $classes
)));
$gradeRank = static function (string $lvl): int {
    $u = strtoupper($lvl);
    if (preg_match('/\b(XII|XI|X|IX|VIII|VII|VI|V|IV|III|II|I)\b/', $u, $m)) {
        $map = ['I'=>1,'II'=>2,'III'=>3,'IV'=>4,'V'=>5,'VI'=>6,'VII'=>7,'VIII'=>8,'IX'=>9,'X'=>10,'XI'=>11,'XII'=>12];
        return $map[$m[1]] ?? 99;
    }
    if (preg_match('/\d+/', $u, $m)) {
        return (int)$m[0];
    }
    return 999;
};
usort($gradeLevels, static fn (string $a, string $b): int => ($gradeRank($a) <=> $gradeRank($b)) ?: strcmp($a, $b));

$preferredClassId = trim((string)($user['classId'] ?? ''));
$preferredClassObj = null;
if ($preferredClassId !== '') {
    foreach ($classes as $c) {
        if (($c['id'] ?? '') === $preferredClassId) {
            $preferredClassObj = $c;
            break;
        }
    }
}
$isLockClass = !empty($isLoginSelectionLocked) && $preferredClassObj !== null;
if ($preferredClassObj !== null) {
    $firstGradeLevel = trim((string)($preferredClassObj['gradeLevel'] ?? '')) ?: 'Lainnya';
    $classesInitial = $isLockClass
        ? [$preferredClassObj]
        : array_values(array_filter($classes, static fn (array $c): bool => (trim((string)($c['gradeLevel'] ?? '')) ?: 'Lainnya') === $firstGradeLevel));
    $firstClass = $preferredClassObj;
    $firstClassId = (string)$preferredClassObj['id'];
} else {
    $firstGradeLevel = trim((string)($classes[0]['gradeLevel'] ?? '')) ?: ($gradeLevels[0] ?? 'ALL');
    $classesInitial = $firstGradeLevel === 'ALL'
        ? $classes
        : array_values(array_filter($classes, static fn (array $c): bool => (trim((string)($c['gradeLevel'] ?? '')) ?: 'Lainnya') === $firstGradeLevel));
    $firstClass = $classesInitial[0] ?? ($classes[0] ?? null);
    $firstClassId = $firstClass['id'] ?? '';
}

$days = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];

$subjectSwatches = [
    ['iconBg' => 'bg-gradient-to-br from-indigo-500 to-blue-600 text-white', 'numBg' => 'bg-indigo-100 text-indigo-800'],
    ['iconBg' => 'bg-gradient-to-br from-emerald-500 to-teal-600 text-white', 'numBg' => 'bg-emerald-100 text-emerald-800'],
    ['iconBg' => 'bg-gradient-to-br from-amber-500 to-orange-500 text-white', 'numBg' => 'bg-amber-100 text-amber-900'],
    ['iconBg' => 'bg-gradient-to-br from-violet-500 to-fuchsia-600 text-white', 'numBg' => 'bg-violet-100 text-violet-800'],
    ['iconBg' => 'bg-gradient-to-br from-sky-500 to-cyan-600 text-white', 'numBg' => 'bg-sky-100 text-sky-800'],
    ['iconBg' => 'bg-gradient-to-br from-rose-500 to-pink-600 text-white', 'numBg' => 'bg-rose-100 text-rose-800'],
];
$getSubjectSwatch = static function (string $subj) use ($subjectSwatches): array {
    $hash = 0;
    $len = strlen($subj);
    for ($i = 0; $i < $len; $i++) {
        $hash = ($hash * 31 + ord($subj[$i])) & 0x7fffffff;
    }
    return $subjectSwatches[$hash % count($subjectSwatches)];
};

$rawUserRole = strtolower(trim((string)($user['role'] ?? '')));
$isReadOnlyRole = in_array($rawUserRole, ['siswa', 'sekretaris'], true);
$schLockTooltip = 'Terkunci · Akun Siswa & Sekretaris hanya dapat melihat jadwal';
$canEditSchedule = !$isReadOnlyRole && ($role === 'guru' || $isAdmin);
?>
<style>
  @keyframes schFadeUp {
    from { opacity: 0; transform: translate3d(0, 12px, 0) scale(0.985); }
    to { opacity: 1; transform: translate3d(0, 0, 0) scale(1); }
  }
  @keyframes schGradientShift {
    0% { background-position: 0% 50%; }
    50% { background-position: 100% 50%; }
    100% { background-position: 0% 50%; }
  }
  @keyframes schFloatOrb {
    from { transform: translate3d(0, 0, 0) scale(1); }
    to { transform: translate3d(10px, -8px, 0) scale(1.06); }
  }
  .sch-fade-up { animation: schFadeUp 0.38s cubic-bezier(0.16, 1, 0.3, 1) both; }
  .sch-stagger-1 { animation-delay: 40ms; }
  .sch-stagger-2 { animation-delay: 90ms; }
  .sch-stagger-3 { animation-delay: 140ms; }
  .sch-animated-gradient { background-size: 200% 200%; animation: schGradientShift 12s ease infinite; }
  .sch-float-orb { animation: schFloatOrb 7s ease-in-out infinite alternate; }
  .sch-float-orb-reverse { animation: schFloatOrb 9s ease-in-out infinite alternate-reverse; }
  @media (prefers-reduced-motion: reduce) {
    .sch-fade-up, .sch-animated-gradient, .sch-float-orb, .sch-float-orb-reverse { animation: none !important; }
  }
</style>

<div class="space-y-3.5">
  <!-- Vibrant Hero Banner -->
  <section class="relative overflow-hidden bg-gradient-to-br from-teal-600 via-emerald-600 to-cyan-600 sch-animated-gradient text-white rounded-2xl p-4 lg:px-5 lg:py-4 shadow-md sch-fade-up no-print">
    <div aria-hidden="true" class="pointer-events-none absolute -right-14 -top-14 w-64 h-64 rounded-full bg-amber-300/20 blur-3xl sch-float-orb"></div>
    <div aria-hidden="true" class="pointer-events-none absolute right-48 -bottom-20 w-56 h-56 rounded-full bg-sky-300/25 blur-3xl sch-float-orb-reverse"></div>

    <div class="relative flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
      <div class="flex items-start gap-3">
        <span class="p-2.5 rounded-xl bg-white/20 backdrop-blur-sm text-white shrink-0 shadow-xs">
          <i data-lucide="calendar-days" class="w-5 h-5"></i>
        </span>
        <div>
          <p class="text-[11px] font-medium text-emerald-100">
            Akademik &amp; Pembelajaran · <span id="sch-hero-class-name"><?= e($firstClass['name'] ?? 'Semua Kelas') ?></span>
          </p>
          <h2 class="text-xl sm:text-2xl font-bold text-white tracking-tight leading-tight">Jadwal Pelajaran KBM</h2>
          <p class="text-xs sm:text-sm text-emerald-50/90 mt-0.5 leading-snug max-w-2xl">
            Kelola jadwal pelajaran mingguan per kelas, waktu KBM, guru pengampu, dan ruang belajar.
          </p>
        </div>
      </div>

      <div class="flex flex-wrap items-center gap-2 shrink-0">
        <?php if ($isReadOnlyRole): ?>
          <button type="button" disabled title="<?= e($schLockTooltip) ?>" class="inline-flex items-center gap-1.5 px-3.5 py-2 text-xs font-bold text-white/60 bg-white/10 border border-white/15 rounded-xl whitespace-nowrap shrink-0 cursor-not-allowed opacity-75">
            <i data-lucide="lock" class="w-3.5 h-3.5"></i>
            Tambah Jadwal
          </button>
          <button type="button" disabled title="<?= e($schLockTooltip) ?>" class="inline-flex items-center gap-1.5 px-3 py-2 text-xs font-semibold text-white/60 bg-white/10 border border-white/15 rounded-xl whitespace-nowrap shrink-0 cursor-not-allowed opacity-75">
            <i data-lucide="lock" class="w-3.5 h-3.5"></i>
            Ekspor Excel
          </button>
          <button type="button" disabled title="<?= e($schLockTooltip) ?>" class="inline-flex items-center gap-1.5 px-3 py-2 text-xs font-semibold text-white/60 bg-white/10 border border-white/15 rounded-xl whitespace-nowrap shrink-0 cursor-not-allowed opacity-75">
            <i data-lucide="lock" class="w-3.5 h-3.5"></i>
            Cetak
          </button>
          <button type="button" disabled title="<?= e($schLockTooltip) ?>" class="inline-flex items-center gap-1.5 px-3 py-2 text-xs font-semibold text-white/60 bg-white/10 border border-white/15 rounded-xl whitespace-nowrap shrink-0 cursor-not-allowed opacity-75">
            <i data-lucide="lock" class="w-3.5 h-3.5"></i>
            Hapus Semua
          </button>
        <?php else: ?>
          <?php if ($canEditSchedule): ?>
            <button type="button" onclick="openScheduleForm()" class="inline-flex items-center gap-1.5 px-3.5 py-2 text-xs font-bold text-teal-950 bg-white hover:bg-emerald-50 rounded-xl shadow-xs transition-colors whitespace-nowrap shrink-0 cursor-pointer">
              <i data-lucide="plus" class="w-4 h-4"></i>
              Tambah Jadwal
            </button>
          <?php endif; ?>
          <button type="button" onclick="exportScheduleExcel()" class="inline-flex items-center gap-1.5 px-3 py-2 text-xs font-semibold text-white bg-white/15 hover:bg-white/25 border border-white/25 rounded-xl transition-colors whitespace-nowrap shrink-0 cursor-pointer">
            <i data-lucide="download" class="w-3.5 h-3.5"></i>
            Ekspor Excel
          </button>
          <button type="button" onclick="printSchedule()" class="inline-flex items-center gap-1.5 px-3 py-2 text-xs font-semibold text-white bg-white/15 hover:bg-white/25 border border-white/25 rounded-xl transition-colors whitespace-nowrap shrink-0 cursor-pointer">
            <i data-lucide="printer" class="w-3.5 h-3.5"></i>
            Cetak
          </button>
          <?php if ($isAdmin): ?>
            <button type="button" onclick="toggleDeleteAllSchedulesBanner(true)" <?= count($schedules) === 0 ? 'disabled' : '' ?> class="inline-flex items-center gap-1.5 px-3 py-2 text-xs font-semibold text-white bg-rose-500/85 hover:bg-rose-600 border border-rose-300/40 disabled:opacity-50 rounded-xl shadow-xs transition-colors whitespace-nowrap shrink-0 cursor-pointer">
              <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
              Hapus Semua
            </button>
          <?php endif; ?>
        <?php endif; ?>
      </div>
    </div>
  </section>

  <?php if ($isReadOnlyRole): ?>
    <div class="bg-amber-50/90 border border-amber-200 rounded-2xl px-4 py-2.5 flex items-center gap-2.5 text-xs text-amber-900 shadow-2xs no-print">
      <i data-lucide="lock" class="w-4 h-4 text-amber-600 shrink-0"></i>
      <span>
        <strong>Mode Lihat Saja (Akun Siswa &amp; Sekretaris):</strong> Seluruh tombol fungsi pada Jadwal Pelajaran dikunci, <strong>kecuali tombol nama hari (Senin–Sabtu)</strong> yang tetap aktif untuk melihat jadwal harian.
      </span>
    </div>
  <?php endif; ?>

  <!-- Compact Colorful Summary KPI Strip -->
  <section class="grid grid-cols-2 lg:grid-cols-4 gap-2.5 sch-fade-up sch-stagger-1 no-print">
    <div class="rounded-xl border border-teal-200/90 bg-gradient-to-br from-teal-50 via-emerald-50/80 to-cyan-50/70 px-3.5 py-2.5 flex items-center justify-between gap-2">
      <div class="min-w-0">
        <div class="text-[11px] font-semibold text-teal-800">Total Sesi Kelas</div>
        <div id="sch-kpi-total-class" class="text-lg sm:text-xl font-bold text-teal-950 font-mono tabular-nums leading-tight">0</div>
        <div class="text-[11px] text-teal-800/80 truncate"><span id="sch-kpi-class-label"><?= e($firstClass['name'] ?? 'Pilih kelas') ?></span> · seminggu</div>
      </div>
      <span class="p-2 rounded-lg bg-gradient-to-br from-teal-500 to-emerald-600 text-white shrink-0">
        <i data-lucide="calendar-days" class="w-4 h-4"></i>
      </span>
    </div>

    <div class="rounded-xl border border-indigo-200/90 bg-gradient-to-br from-indigo-50 via-blue-50/80 to-sky-50/70 px-3.5 py-2.5 flex items-center justify-between gap-2">
      <div class="min-w-0">
        <div class="text-[11px] font-semibold text-indigo-800">Sesi Hari <span id="sch-kpi-day-name">Senin</span></div>
        <div id="sch-kpi-day-count" class="text-lg sm:text-xl font-bold text-indigo-950 font-mono tabular-nums leading-tight">0</div>
        <div class="text-[11px] text-indigo-800/80 truncate">Jam pelajaran aktif</div>
      </div>
      <span class="p-2 rounded-lg bg-gradient-to-br from-indigo-500 to-blue-600 text-white shrink-0">
        <i data-lucide="clock" class="w-4 h-4"></i>
      </span>
    </div>

    <div class="rounded-xl border border-amber-200/90 bg-gradient-to-br from-amber-50 via-orange-50/80 to-yellow-50/70 px-3.5 py-2.5 flex items-center justify-between gap-2">
      <div class="min-w-0">
        <div class="text-[11px] font-semibold text-amber-800">Mata Pelajaran</div>
        <div id="sch-kpi-subject-count" class="text-lg sm:text-xl font-bold text-amber-950 font-mono tabular-nums leading-tight">0</div>
        <div class="text-[11px] text-amber-800/80 truncate">Mapel terjadwal di kelas</div>
      </div>
      <span class="p-2 rounded-lg bg-gradient-to-br from-amber-500 to-orange-500 text-white shrink-0">
        <i data-lucide="book-open" class="w-4 h-4"></i>
      </span>
    </div>

    <div class="rounded-xl border border-violet-200/90 bg-gradient-to-br from-violet-50 via-purple-50/80 to-fuchsia-50/70 px-3.5 py-2.5 flex items-center justify-between gap-2">
      <div class="min-w-0">
        <div class="text-[11px] font-semibold text-violet-800">Guru Pengampu</div>
        <div id="sch-kpi-teacher-count" class="text-lg sm:text-xl font-bold text-violet-950 font-mono tabular-nums leading-tight">0</div>
        <div class="text-[11px] text-violet-800/80 truncate">Tenaga pengajar aktif</div>
      </div>
      <span class="p-2 rounded-lg bg-gradient-to-br from-violet-500 to-fuchsia-600 text-white shrink-0">
        <i data-lucide="user-check" class="w-4 h-4"></i>
      </span>
    </div>
  </section>

  <!-- Filter Bar & Color-Coded Hari Tabs -->
  <section class="bg-white border border-teal-200/80 rounded-2xl p-3.5 sm:p-4 space-y-3 shadow-xs sch-fade-up sch-stagger-2 no-print">
    <div class="flex flex-col md:flex-row md:items-end justify-between gap-3">
      <div class="flex flex-wrap items-end gap-2.5">
        <div class="flex flex-col gap-1">
          <div class="flex items-center justify-between gap-2">
            <label for="sch-grade-filter" class="text-[11px] font-semibold text-slate-600">Tingkat Kelas</label>
            <?php if ($isLockClass): ?>
              <span class="inline-flex items-center gap-1 px-1.5 py-0.5 text-[10px] font-semibold bg-amber-50 text-amber-800 border border-amber-200 rounded-md">
                <i data-lucide="lock" class="w-2.5 h-2.5"></i> Terkunci
              </span>
            <?php endif; ?>
          </div>
          <select id="sch-grade-filter" onchange="onScheduleGradeChange()" <?= $isLockClass ? 'disabled' : '' ?> class="px-3 py-1.5 text-xs font-semibold border border-teal-200 rounded-xl bg-teal-50/40 text-slate-800 disabled:bg-slate-100 disabled:text-slate-600 disabled:cursor-not-allowed focus:outline-none focus:ring-2 focus:ring-teal-500 min-w-[145px]">
            <?php foreach ($gradeLevels as $gl): ?>
              <option value="<?= e($gl) ?>" <?= $gl === $firstGradeLevel ? 'selected' : '' ?>><?= e($gl) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="flex flex-col gap-1">
          <div class="flex items-center justify-between gap-2">
            <label for="sch-class-filter" class="text-[11px] font-semibold text-slate-600">Pilih Kelas</label>
            <?php if ($isLockClass): ?>
              <span class="inline-flex items-center gap-1 px-1.5 py-0.5 text-[10px] font-semibold bg-amber-50 text-amber-800 border border-amber-200 rounded-md">
                <i data-lucide="lock" class="w-2.5 h-2.5"></i> Terkunci
              </span>
            <?php endif; ?>
          </div>
          <select id="sch-class-filter" onchange="filterSchedules()" <?= $isLockClass ? 'disabled' : '' ?> class="px-3 py-1.5 text-xs font-semibold border border-teal-200 rounded-xl bg-teal-50/40 text-slate-800 disabled:bg-slate-100 disabled:text-slate-600 disabled:cursor-not-allowed focus:outline-none focus:ring-2 focus:ring-teal-500 min-w-[165px]">
            <?php foreach ($classesInitial as $c): ?>
              <option value="<?= e($c['id']) ?>" data-name="<?= e($c['name']) ?>" <?= $c['id'] === $firstClassId ? 'selected' : '' ?>><?= e($c['name']) ?> (<?= e($c['gradeLevel'] ?? '') ?>)</option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>

      <div class="relative w-full md:w-72">
        <i data-lucide="search" class="w-3.5 h-3.5 text-teal-600 absolute left-3 top-1/2 -translate-y-1/2"></i>
        <input id="sch-search" type="text" oninput="filterSchedules()" placeholder="Cari mapel, guru, atau ruangan..." class="w-full pl-8 pr-3 py-1.5 text-xs border border-slate-200 rounded-xl bg-slate-50/70 focus:bg-white focus:outline-none focus:ring-2 focus:ring-teal-500 transition-colors">
      </div>
    </div>

    <div class="pt-2.5 border-t border-slate-100 flex flex-wrap items-center gap-1.5">
      <?php foreach ($days as $d): ?>
        <button type="button" onclick="selectScheduleDay('<?= e($d) ?>')" class="sch-day-btn inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-bold rounded-xl transition-all whitespace-nowrap shrink-0 cursor-pointer" data-day="<?= e($d) ?>">
          <span><?= e($d) ?></span>
          <span class="sch-day-cnt font-mono tabular-nums text-[10px] px-1.5 py-0.5 rounded-md">0</span>
        </button>
      <?php endforeach; ?>
    </div>
  </section>

  <?php if ($isAdmin && !$isReadOnlyRole): ?>
    <div id="confirm-delete-all-sch-banner" class="hidden bg-rose-50 border border-rose-200 rounded-2xl p-3.5 sm:px-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2.5 shadow-xs">
      <div class="text-xs text-rose-900">
        <span class="font-bold">Konfirmasi Hapus Semua Jadwal Pelajaran KBM: </span>
        Seluruh <?= count($schedules) ?> sesi jadwal pelajaran KBM di semua kelas akan dipindahkan ke Arsip Data Terhapus dan dapat dipulihkan oleh Admin.
      </div>
      <div class="flex items-center gap-2 shrink-0">
        <button type="button" onclick="toggleDeleteAllSchedulesBanner(false)" class="px-3 py-1.5 text-xs font-semibold text-slate-700 bg-white hover:bg-slate-100 border border-slate-300 rounded-lg cursor-pointer">Batal</button>
        <button type="button" id="btn-confirm-delete-all-sch" onclick="executeDeleteAllSchedules()" class="inline-flex items-center gap-1.5 px-3.5 py-1.5 text-xs font-semibold text-white bg-rose-600 hover:bg-rose-700 disabled:opacity-50 rounded-lg cursor-pointer">
          <i data-lucide="trash-2" class="w-3.5 h-3.5"></i> Ya, Hapus Semua
        </button>
      </div>
    </div>
  <?php endif; ?>

  <!-- Colorful Schedule Data Table -->
  <section id="sch-table-card" class="bg-white border border-indigo-200/80 rounded-2xl overflow-hidden shadow-xs sch-fade-up sch-stagger-3">
    <div id="sch-table-header" class="px-4 py-3 bg-gradient-to-r from-indigo-600 via-blue-600 to-cyan-600 text-white flex flex-wrap items-center justify-between gap-2.5">
      <div>
        <h3 class="text-sm sm:text-base font-bold text-white leading-tight">
          Jadwal Hari <span id="sch-active-day-label">Senin</span> — <span id="sch-active-class-label"><?= e($firstClass['name'] ?? 'Kelas') ?></span>
        </h3>
        <p class="text-[11px] text-white/85 mt-0.5">
          Daftar jam pelajaran dan guru pengampu yang bertugas pada hari <span id="sch-active-day-desc">Senin</span>.
        </p>
      </div>
      <span id="sch-count-badge" class="text-xs font-mono font-bold tabular-nums px-2.5 py-1 rounded-lg bg-white/20 text-white border border-white/25 whitespace-nowrap">
        0 Sesi Pelajaran
      </span>
    </div>

    <div class="overflow-x-auto">
      <table class="w-full text-sm">
        <thead>
          <tr class="border-b border-slate-100 bg-slate-50/90 text-left text-xs font-semibold text-slate-700">
            <th class="py-2.5 px-3.5 text-center w-12">No</th>
            <th class="py-2.5 px-3.5 w-40 whitespace-nowrap">Waktu (Jam)</th>
            <th class="py-2.5 px-3.5 min-w-[200px]">Mata Pelajaran</th>
            <th class="py-2.5 px-3.5 min-w-[180px]">Guru Pengampu</th>
            <th class="py-2.5 px-3.5 w-36 whitespace-nowrap">Ruangan</th>
            <th class="py-2.5 px-3.5 min-w-[130px]">Catatan KBM</th>
            <?php if ($canEditSchedule || $isReadOnlyRole): ?><th class="py-2.5 px-3.5 text-center w-24 no-print">Aksi</th><?php endif; ?>
          </tr>
        </thead>
        <tbody id="sch-tbody" class="divide-y divide-slate-100">
          <?php foreach ($schedules as $s):
            $subjName = (string)($s['subject'] ?? '');
            $teachName = (string)($s['teacherName'] ?? '');
            $sw = $getSubjectSwatch($subjName);
            $blob = strtolower($subjName . ' ' . $teachName . ' ' . ($s['timeSlot'] ?? '') . ' ' . ($s['room'] ?? '') . ' ' . ($s['note'] ?? ''));
          ?>
            <tr
              class="sch-row hover:bg-indigo-50/35 transition-colors"
              data-class-id="<?= e($s['classId'] ?? '') ?>"
              data-day="<?= e($s['day'] ?? 'Senin') ?>"
              data-subject="<?= e($subjName) ?>"
              data-teacher="<?= e($teachName) ?>"
              data-search="<?= e($blob) ?>"
            >
              <td class="py-2.5 px-3.5 text-center">
                <span class="sch-no inline-flex items-center justify-center w-6 h-6 rounded-lg text-[11px] font-bold font-mono tabular-nums <?= $sw['numBg'] ?>">1</span>
              </td>
              <td class="py-2.5 px-3.5 whitespace-nowrap">
                <span class="sch-time-chip inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg border font-mono tabular-nums text-xs font-bold text-indigo-800 bg-indigo-50/90 border-indigo-200/80">
                  <i data-lucide="clock" class="w-3 h-3 shrink-0"></i>
                  <?= e($s['timeSlot']) ?>
                </span>
              </td>
              <td class="py-2.5 px-3.5">
                <div class="flex items-center gap-2.5">
                  <span class="w-7 h-7 rounded-lg flex items-center justify-center shrink-0 shadow-2xs <?= $sw['iconBg'] ?>">
                    <i data-lucide="book-open" class="w-3.5 h-3.5"></i>
                  </span>
                  <span class="font-bold text-slate-900 text-xs sm:text-sm"><?= e($subjName) ?></span>
                </div>
              </td>
              <td class="py-2.5 px-3.5 text-xs sm:text-sm font-medium text-slate-700"><?= e($teachName) ?></td>
              <td class="py-2.5 px-3.5 whitespace-nowrap">
                <span class="inline-flex items-center gap-1 text-xs font-mono text-slate-700 bg-slate-100/90 px-2 py-0.5 rounded-md">
                  <i data-lucide="map-pin" class="w-3 h-3 text-slate-500 shrink-0"></i>
                  <?= e($s['room']) ?>
                </span>
              </td>
              <td class="py-2.5 px-3.5 text-xs text-slate-500"><?= e(($s['note'] ?? '') !== '' ? $s['note'] : '—') ?></td>
              <?php if ($canEditSchedule || $isReadOnlyRole): ?>
                <td class="py-2.5 px-3.5 text-center whitespace-nowrap no-print">
                  <div class="inline-flex items-center justify-center gap-1">
                    <?php if ($isReadOnlyRole): ?>
                      <button type="button" disabled title="<?= e($schLockTooltip) ?>" class="p-1.5 text-slate-400 bg-slate-100 border border-slate-200 rounded-lg cursor-not-allowed opacity-75">
                        <i data-lucide="lock" class="w-4 h-4"></i>
                      </button>
                      <button type="button" disabled title="<?= e($schLockTooltip) ?>" class="p-1.5 text-slate-400 bg-slate-100 border border-slate-200 rounded-lg cursor-not-allowed opacity-75">
                        <i data-lucide="lock" class="w-4 h-4"></i>
                      </button>
                    <?php else: ?>
                      <button type="button" onclick='openScheduleForm(<?= json_encode($s, JSON_UNESCAPED_UNICODE) ?>)' title="Edit Jadwal" class="p-1.5 text-indigo-600 hover:bg-indigo-50 rounded-lg transition-colors cursor-pointer">
                        <i data-lucide="edit-3" class="w-4 h-4"></i>
                      </button>
                      <button type="button" onclick="deleteSchedule('<?= e($s['id']) ?>')" title="Hapus Jadwal" class="p-1.5 text-rose-600 hover:bg-rose-50 rounded-lg transition-colors cursor-pointer">
                        <i data-lucide="trash-2" class="w-4 h-4"></i>
                      </button>
                    <?php endif; ?>
                  </div>
                </td>
              <?php endif; ?>
            </tr>
          <?php endforeach; ?>
          <tr id="sch-empty-row" class="hidden">
            <td colspan="<?= ($canEditSchedule || $isReadOnlyRole) ? 7 : 6 ?>" class="py-10 px-4 text-center">
              <div class="w-11 h-11 rounded-2xl bg-gradient-to-br from-teal-500 to-emerald-500 text-white flex items-center justify-center mx-auto mb-2.5 shadow-sm">
                <i data-lucide="calendar-days" class="w-5 h-5"></i>
              </div>
              <div class="text-sm font-bold text-slate-900">
                Belum ada jadwal pelajaran untuk hari <span id="sch-empty-day">Senin</span> di kelas <span id="sch-empty-class"><?= e($firstClass['name'] ?? '') ?></span>
              </div>
              <p class="text-xs text-slate-500 mt-1">
                Tambahkan sesi pelajaran baru atau pilih hari KBM lainnya.
              </p>
              <?php if ($isReadOnlyRole): ?>
                <button type="button" disabled title="<?= e($schLockTooltip) ?>" class="mt-3 inline-flex items-center gap-1.5 px-3.5 py-1.5 text-xs font-semibold text-slate-400 bg-slate-100 border border-slate-200 rounded-xl cursor-not-allowed opacity-75">
                  <i data-lucide="lock" class="w-3.5 h-3.5"></i> Tambah Jadwal
                </button>
              <?php elseif ($canEditSchedule): ?>
                <button type="button" onclick="openScheduleForm()" class="mt-3 inline-flex items-center gap-1.5 px-3.5 py-1.5 text-xs font-semibold text-white bg-gradient-to-r from-teal-600 to-emerald-600 hover:from-teal-700 hover:to-emerald-700 rounded-xl shadow-xs cursor-pointer">
                  <i data-lucide="plus" class="w-3.5 h-3.5"></i> Tambah Jadwal
                </button>
              <?php endif; ?>
            </td>
          </tr>
        </tbody>
      </table>
    </div>
  </section>
</div>

<!-- Popup Modal Add / Edit Schedule -->
<?php if ($canEditSchedule): ?>
  <div id="schedule-form" class="hidden fixed inset-0 z-50 bg-slate-900/35 backdrop-blur-xs flex items-center justify-center p-4 no-print">
    <div class="bg-white border border-slate-200 rounded-2xl max-w-lg w-full overflow-hidden shadow-xl">
      <div class="px-5 py-3.5 bg-gradient-to-r from-teal-600 to-emerald-600 text-white flex items-center justify-between">
        <h3 id="sch-modal-title" class="text-sm sm:text-base font-bold">Tambah Jadwal Pelajaran</h3>
        <button type="button" onclick="closeScheduleForm()" class="p-1 text-white/80 hover:text-white rounded-lg transition-colors cursor-pointer">
          <i data-lucide="x" class="w-5 h-5"></i>
        </button>
      </div>

      <form onsubmit="saveSchedule(event)" class="p-5 space-y-3.5 max-h-[82vh] overflow-y-auto">
        <input type="hidden" id="sch-id">
        <div id="sch-error" class="hidden text-xs font-medium text-rose-800 bg-rose-50 border border-rose-200 rounded-xl px-3 py-2"></div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
          <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Hari</label>
            <select id="sch-form-day" class="w-full px-3 py-2 text-xs font-semibold border border-slate-300 rounded-xl bg-white focus:outline-none focus:ring-2 focus:ring-teal-500">
              <?php foreach ($days as $d): ?>
                <option value="<?= e($d) ?>"><?= e($d) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Waktu / Jam Pelajaran</label>
            <input id="sch-form-time" type="text" required placeholder="Contoh: 07:00 - 08:30" class="w-full px-3 py-2 text-xs font-mono border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-teal-500">
          </div>
        </div>

        <div>
          <label class="block text-xs font-semibold text-slate-700 mb-1">Mata Pelajaran</label>
          <select id="sch-form-subject" onchange="onScheduleSubjectChange()" class="w-full px-3 py-2 text-xs font-semibold border border-slate-300 rounded-xl bg-white focus:outline-none focus:ring-2 focus:ring-teal-500">
            <?php foreach ($subjectItems as $sub): ?>
              <option value="<?= e($sub['name']) ?>"><?= e($sub['name']) ?><?= !empty($sub['group']) ? ' (' . e($sub['group']) . ')' : '' ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
          <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Guru Pengampu</label>
            <input id="sch-form-teacher" type="text" required placeholder="Nama lengkap guru pengampu..." class="w-full px-3 py-2 text-xs border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-teal-500">
          </div>
          <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Ruangan</label>
            <input id="sch-form-room" type="text" required placeholder="Contoh: Ruang X-A / Lab Komputer" class="w-full px-3 py-2 text-xs border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-teal-500">
          </div>
        </div>

        <div>
          <label class="block text-xs font-semibold text-slate-700 mb-1">Catatan KBM (Opsional)</label>
          <input id="sch-form-note" type="text" placeholder="Catatan khusus atau instruksi KBM..." class="w-full px-3 py-2 text-xs border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-teal-500">
        </div>

        <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
          <button type="button" onclick="closeScheduleForm()" class="px-4 py-2 text-xs font-semibold text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-xl cursor-pointer">Batal</button>
          <button type="submit" id="sch-submit-btn" class="inline-flex items-center gap-1.5 px-4 py-2 text-xs font-semibold text-white bg-gradient-to-r from-teal-600 to-emerald-600 hover:from-teal-700 hover:to-emerald-700 disabled:opacity-50 rounded-xl shadow-xs cursor-pointer">
            <i data-lucide="check" class="w-4 h-4"></i>
            <span id="sch-submit-label">Simpan Jadwal</span>
          </button>
        </div>
      </form>
    </div>
  </div>
<?php endif; ?>

<script>
const SCH_CLASSES = <?= json_encode(array_map(static fn (array $c): array => [
    'id' => (string)($c['id'] ?? ''),
    'name' => (string)($c['name'] ?? ''),
    'gradeLevel' => trim((string)($c['gradeLevel'] ?? '')) ?: 'Lainnya',
], $classes), JSON_UNESCAPED_UNICODE) ?>;
const SCH_SUBJECT_ITEMS = <?= json_encode(array_map(static fn (array $s): array => [
    'name' => (string)($s['name'] ?? ''),
    'teacherName' => (string)($s['teacherName'] ?? ''),
    'group' => (string)($s['group'] ?? ''),
], $subjectItems), JSON_UNESCAPED_UNICODE) ?>;
const SCH_LOCK_CLASS = <?= $isLockClass ? 'true' : 'false' ?>;
const SCH_IS_READ_ONLY = <?= $isReadOnlyRole ? 'true' : 'false' ?>;
const SCH_DAY_THEMES = {
  Senin: {
    activeBtn: 'bg-gradient-to-r from-indigo-600 to-blue-600 text-white shadow-sm',
    headerGrad: 'from-indigo-600 via-blue-600 to-cyan-600',
    border: 'border-indigo-200/80',
    timeCls: 'text-indigo-800 bg-indigo-50/90 border-indigo-200/80',
    rowHover: 'hover:bg-indigo-50/35'
  },
  Selasa: {
    activeBtn: 'bg-gradient-to-r from-teal-600 to-emerald-600 text-white shadow-sm',
    headerGrad: 'from-teal-600 via-emerald-600 to-cyan-600',
    border: 'border-teal-200/80',
    timeCls: 'text-teal-800 bg-teal-50/90 border-teal-200/80',
    rowHover: 'hover:bg-teal-50/35'
  },
  Rabu: {
    activeBtn: 'bg-gradient-to-r from-amber-500 to-orange-500 text-white shadow-sm',
    headerGrad: 'from-amber-500 via-orange-500 to-rose-500',
    border: 'border-amber-200/80',
    timeCls: 'text-amber-900 bg-amber-50/90 border-amber-200/80',
    rowHover: 'hover:bg-amber-50/35'
  },
  Kamis: {
    activeBtn: 'bg-gradient-to-r from-violet-600 to-fuchsia-600 text-white shadow-sm',
    headerGrad: 'from-violet-600 via-purple-600 to-fuchsia-600',
    border: 'border-violet-200/80',
    timeCls: 'text-violet-800 bg-violet-50/90 border-violet-200/80',
    rowHover: 'hover:bg-violet-50/35'
  },
  Jumat: {
    activeBtn: 'bg-gradient-to-r from-sky-600 to-cyan-600 text-white shadow-sm',
    headerGrad: 'from-sky-600 via-cyan-600 to-teal-500',
    border: 'border-sky-200/80',
    timeCls: 'text-sky-800 bg-sky-50/90 border-sky-200/80',
    rowHover: 'hover:bg-sky-50/35'
  },
  Sabtu: {
    activeBtn: 'bg-gradient-to-r from-rose-500 to-pink-600 text-white shadow-sm',
    headerGrad: 'from-rose-600 via-pink-600 to-orange-500',
    border: 'border-rose-200/80',
    timeCls: 'text-rose-800 bg-rose-50/90 border-rose-200/80',
    rowHover: 'hover:bg-rose-50/35'
  }
};
let currentDay = 'Senin';

function getActiveScheduleClassName() {
  const classId = document.getElementById('sch-class-filter')?.value || '';
  const found = SCH_CLASSES.find((c) => c.id === classId);
  return found ? found.name : 'Kelas';
}

function applyDayThemeUI() {
  const theme = SCH_DAY_THEMES[currentDay] || SCH_DAY_THEMES.Senin;
  const card = document.getElementById('sch-table-card');
  const hdr = document.getElementById('sch-table-header');
  if (card) {
    card.className = 'bg-white border ' + theme.border + ' rounded-2xl overflow-hidden shadow-xs sch-fade-up sch-stagger-3';
  }
  if (hdr) {
    hdr.className = 'px-4 py-3 bg-gradient-to-r ' + theme.headerGrad + ' text-white flex flex-wrap items-center justify-between gap-2.5';
  }
  document.querySelectorAll('.sch-time-chip').forEach((el) => {
    el.className = 'sch-time-chip inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg border font-mono tabular-nums text-xs font-bold ' + theme.timeCls;
  });
}

function onScheduleGradeChange() {
  if (SCH_LOCK_CLASS) return;
  const grade = document.getElementById('sch-grade-filter').value;
  const classEl = document.getElementById('sch-class-filter');
  const prevClassId = classEl.value;
  const filtered = grade === 'ALL'
    ? SCH_CLASSES
    : SCH_CLASSES.filter((c) => c.gradeLevel === grade);

  classEl.innerHTML = '';
  if (filtered.length === 0) {
    const opt = document.createElement('option');
    opt.value = '';
    opt.textContent = 'Belum ada kelas';
    classEl.appendChild(opt);
    classEl.disabled = true;
  } else {
    classEl.disabled = false;
    filtered.forEach((c) => {
      const opt = document.createElement('option');
      opt.value = c.id;
      opt.textContent = `${c.name} (${c.gradeLevel})`;
      classEl.appendChild(opt);
    });
    if (filtered.some((c) => c.id === prevClassId)) {
      classEl.value = prevClassId;
    } else {
      classEl.value = filtered[0].id;
    }
  }
  filterSchedules();
}

function selectScheduleDay(day) {
  currentDay = day;
  filterSchedules();
}

function filterSchedules() {
  const classId = document.getElementById('sch-class-filter').value;
  const className = getActiveScheduleClassName();
  const q = (document.getElementById('sch-search').value || '').trim().toLowerCase();

  let visible = 0;
  let totalClassSessions = 0;
  const dayCounts = { Senin: 0, Selasa: 0, Rabu: 0, Kamis: 0, Jumat: 0, Sabtu: 0 };
  const subjSet = new Set();
  const teacherSet = new Set();

  document.querySelectorAll('.sch-row').forEach((tr) => {
    const matchClass = tr.dataset.classId === classId;
    const rowDay = tr.dataset.day || 'Senin';
    if (matchClass) {
      totalClassSessions++;
      if (rowDay in dayCounts) dayCounts[rowDay]++;
      const subj = (tr.dataset.subject || '').trim();
      const teach = (tr.dataset.teacher || '').trim();
      if (subj) subjSet.add(subj);
      if (teach) teacherSet.add(teach);
    }

    const matchDay = rowDay === currentDay;
    const matchQ = !q || (tr.dataset.search || '').includes(q);
    const show = matchClass && matchDay && matchQ;
    tr.classList.toggle('hidden', !show);
    if (show) {
      visible++;
      const noCell = tr.querySelector('.sch-no');
      if (noCell) noCell.textContent = String(visible);
    }
  });

  document.querySelectorAll('.sch-day-btn').forEach((btn) => {
    const d = btn.dataset.day || 'Senin';
    const active = d === currentDay;
    const theme = SCH_DAY_THEMES[d] || SCH_DAY_THEMES.Senin;
    btn.className = active
      ? 'sch-day-btn inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-bold rounded-xl transition-all whitespace-nowrap shrink-0 cursor-pointer ' + theme.activeBtn
      : 'sch-day-btn inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-bold rounded-xl transition-all whitespace-nowrap shrink-0 cursor-pointer bg-slate-50 hover:bg-slate-100 text-slate-700 border border-slate-200/80';
    const cntEl = btn.querySelector('.sch-day-cnt');
    if (cntEl) {
      cntEl.textContent = String(dayCounts[d] ?? 0);
      cntEl.className = active
        ? 'sch-day-cnt font-mono tabular-nums text-[10px] px-1.5 py-0.5 rounded-md bg-white/25 text-white'
        : 'sch-day-cnt font-mono tabular-nums text-[10px] px-1.5 py-0.5 rounded-md bg-white text-slate-600 border border-slate-200/70';
    }
  });

  applyDayThemeUI();

  document.getElementById('sch-empty-row').classList.toggle('hidden', visible > 0);

  const setTxt = (id, txt) => {
    const el = document.getElementById(id);
    if (el) el.textContent = txt;
  };
  setTxt('sch-active-day-label', currentDay);
  setTxt('sch-active-day-desc', currentDay);
  setTxt('sch-active-class-label', className);
  setTxt('sch-hero-class-name', className);
  setTxt('sch-kpi-class-label', className);
  setTxt('sch-empty-day', currentDay);
  setTxt('sch-empty-class', className);
  setTxt('sch-count-badge', `${visible} Sesi Pelajaran`);
  setTxt('sch-kpi-total-class', String(totalClassSessions));
  setTxt('sch-kpi-day-name', currentDay);
  setTxt('sch-kpi-day-count', String(visible));
  setTxt('sch-kpi-subject-count', String(subjSet.size));
  setTxt('sch-kpi-teacher-count', String(teacherSet.size));
}

function onScheduleSubjectChange() {
  const subj = document.getElementById('sch-form-subject')?.value || '';
  const found = SCH_SUBJECT_ITEMS.find((s) => s.name === subj);
  if (found && found.teacherName) {
    document.getElementById('sch-form-teacher').value = found.teacherName;
  }
}

function openScheduleForm(item = null) {
  if (SCH_IS_READ_ONLY) return;
  const modal = document.getElementById('schedule-form');
  if (!modal) return;
  const className = getActiveScheduleClassName();
  const activeDay = item ? item.day : currentDay;
  document.getElementById('sch-modal-title').textContent = (item ? 'Edit Jadwal Pelajaran' : 'Tambah Jadwal Pelajaran') + ` — ${activeDay} (${className})`;
  document.getElementById('sch-submit-label').textContent = item ? 'Simpan Perubahan' : 'Simpan Jadwal';
  document.getElementById('sch-id').value = item ? item.id : '';
  document.getElementById('sch-form-day').value = activeDay;
  document.getElementById('sch-form-time').value = item ? item.timeSlot : '07:00 - 08:30';

  const subjSel = document.getElementById('sch-form-subject');
  const defaultSubj = item ? item.subject : (SCH_SUBJECT_ITEMS[0]?.name || 'Matematika');
  if (!Array.from(subjSel.options).some((o) => o.value === defaultSubj) && defaultSubj) {
    const opt = document.createElement('option');
    opt.value = defaultSubj;
    opt.textContent = defaultSubj;
    subjSel.appendChild(opt);
  }
  subjSel.value = defaultSubj;

  if (item) {
    document.getElementById('sch-form-teacher').value = item.teacherName || '';
  } else {
    const matched = SCH_SUBJECT_ITEMS.find((s) => s.name === defaultSubj);
    document.getElementById('sch-form-teacher').value = matched?.teacherName || '';
  }
  document.getElementById('sch-form-room').value = item ? item.room : (className && className !== 'Kelas' ? `Ruang ${className}` : 'Ruang Kelas');
  document.getElementById('sch-form-note').value = item ? (item.note || '') : '';
  document.getElementById('sch-error').classList.add('hidden');
  modal.classList.remove('hidden');
}

function closeScheduleForm() {
  const modal = document.getElementById('schedule-form');
  if (modal) modal.classList.add('hidden');
}

async function saveSchedule(e) {
  if (e) e.preventDefault();
  if (SCH_IS_READ_ONLY) return;
  const id = document.getElementById('sch-id').value;
  const classId = document.getElementById('sch-class-filter').value;
  const day = document.getElementById('sch-form-day').value;
  const timeSlot = document.getElementById('sch-form-time').value.trim();
  const subject = document.getElementById('sch-form-subject').value.trim();
  const teacherName = document.getElementById('sch-form-teacher').value.trim();
  const room = document.getElementById('sch-form-room').value.trim();
  const note = document.getElementById('sch-form-note').value.trim();
  const errBox = document.getElementById('sch-error');
  const btn = document.getElementById('sch-submit-btn');

  if (!classId || !timeSlot || !subject || !teacherName || !room) {
    errBox.textContent = 'Semua kolom utama wajib diisi dengan benar.';
    errBox.classList.remove('hidden');
    return;
  }

  const action = id ? 'schedules_update' : 'schedules_create';
  if (btn) btn.disabled = true;
  try {
    await SKSD.post(action, { id, classId, day, timeSlot, subject, teacherName, room, note });
    SKSD.toast(id ? 'Jadwal pelajaran berhasil diperbarui.' : 'Jadwal pelajaran berhasil ditambahkan.', 'success');
    closeScheduleForm();
    setTimeout(() => SKSD.reloadWithMenu('jadwal'), 350);
  } catch (err) {
    errBox.textContent = err.message || 'Gagal menyimpan jadwal pelajaran.';
    errBox.classList.remove('hidden');
  } finally {
    if (btn) btn.disabled = false;
  }
}

function deleteSchedule(id) {
  if (SCH_IS_READ_ONLY) return;
  SKSD.confirmModal({
    title: 'Hapus Jadwal Pelajaran?',
    message: 'Data jadwal yang dihapus akan diarsipkan ke menu Backup & Restore.',
    confirmText: 'Hapus',
    danger: true,
    onConfirm: async () => {
      try {
        await SKSD.post('schedules_delete', { id });
        SKSD.toast('Jadwal pelajaran dihapus dan diarsipkan.', 'info');
        setTimeout(() => SKSD.reloadWithMenu('jadwal'), 350);
      } catch (err) {
        SKSD.toast(err.message || 'Gagal menghapus jadwal.', 'error');
      }
    }
  });
}

function toggleDeleteAllSchedulesBanner(show) {
  if (SCH_IS_READ_ONLY) return;
  const b = document.getElementById('confirm-delete-all-sch-banner');
  if (b) b.classList.toggle('hidden', !show);
}

async function executeDeleteAllSchedules() {
  if (SCH_IS_READ_ONLY) return;
  const btn = document.getElementById('btn-confirm-delete-all-sch');
  if (btn) btn.disabled = true;
  try {
    await SKSD.post('schedules_delete_all', {});
    SKSD.toast('Semua jadwal pelajaran KBM berhasil dihapus dan diarsipkan.', 'success');
    setTimeout(() => SKSD.reloadWithMenu('jadwal'), 350);
  } catch (err) {
    SKSD.toast(err.message || 'Gagal menghapus semua jadwal pelajaran.', 'error');
    if (btn) btn.disabled = false;
  }
}

function exportScheduleExcel() {
  if (SCH_IS_READ_ONLY) return;
  const className = getActiveScheduleClassName();
  const rows = [];
  let idx = 1;
  document.querySelectorAll('.sch-row:not(.hidden)').forEach((tr) => {
    const tds = tr.querySelectorAll('td');
    rows.push([
      idx++,
      currentDay,
      className,
      tds[1]?.textContent?.trim() || '',
      tds[2]?.textContent?.trim() || '',
      tds[3]?.textContent?.trim() || '',
      tds[4]?.textContent?.trim() || '',
      tds[5]?.textContent?.trim() || '',
    ]);
  });
  SKSD.exportExcelXlsx(
    `Jadwal_${className}_${currentDay}.xlsx`,
    'Jadwal Pelajaran',
    ['No', 'Hari', 'Kelas', 'Waktu', 'Mata Pelajaran', 'Guru Pengampu', 'Ruangan', 'Catatan KBM'],
    rows,
    [6, 12, 16, 18, 28, 28, 20, 24]
  );
}

function printSchedule() {
  if (SCH_IS_READ_ONLY) return;
  window.print();
}

document.addEventListener('DOMContentLoaded', () => {
  filterSchedules();
});
</script>
