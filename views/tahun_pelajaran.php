<?php
declare(strict_types=1);

$academicYearsRaw = is_array($state['academicYears'] ?? null) ? $state['academicYears'] : [];
$activeId = (string)($state['activeAcademicYearId'] ?? '');
$activeYear = (string)($state['activeAcademicYear'] ?? '2026/2027');
$activeSemester = (($state['activeSemester'] ?? '') === 'Genap') ? 'Genap' : 'Ganjil';

$periods = array_values($academicYearsRaw);
usort($periods, static function (array $a, array $b): int {
    $actA = !empty($a['isActive']) ? 1 : 0;
    $actB = !empty($b['isActive']) ? 1 : 0;
    if ($actA !== $actB) {
        return $actB - $actA;
    }
    $yCmp = strnatcasecmp((string)($b['year'] ?? ''), (string)($a['year'] ?? ''));
    if ($yCmp !== 0) {
        return $yCmp;
    }
    if (($a['semester'] ?? 'Ganjil') === ($b['semester'] ?? 'Ganjil')) {
        return 0;
    }
    return (($a['semester'] ?? 'Ganjil') === 'Ganjil') ? -1 : 1;
});

$activePeriod = null;
foreach ($periods as $p) {
    if (($p['id'] ?? '') === $activeId || !empty($p['isActive'])) {
        $activePeriod = $p;
        break;
    }
}
if ($activePeriod === null && count($periods) > 0) {
    $activePeriod = $periods[0];
}
if ($activePeriod !== null) {
    $activeYear = (string)($activePeriod['year'] ?? $activeYear);
    $activeSemester = (($activePeriod['semester'] ?? $activeSemester) === 'Genap') ? 'Genap' : 'Ganjil';
}

$activeLiveStats = SchoolRepository::computeAcademicYearStats($state);
$activeStudentCount = count(array_filter(
    is_array($state['students'] ?? null) ? $state['students'] : [],
    static fn (array $s): bool => ($s['status'] ?? 'Aktif') === 'Aktif'
));
$suggestedYears = ['2024/2025', '2025/2026', '2026/2027', '2027/2028', '2028/2029'];

$statCards = [
    [
        'label' => 'Kelas',
        'val' => (int)($activeLiveStats['classes'] ?? 0),
        'icon' => 'graduation-cap',
        'bar' => 'from-indigo-500 to-violet-500',
        'surface' => 'from-indigo-50/90 via-white to-violet-50/50 border-indigo-200/75',
        'iconBox' => 'from-indigo-500 to-violet-600 shadow-indigo-200/80',
        'num' => 'text-indigo-800',
    ],
    [
        'label' => 'Siswa Aktif',
        'val' => $activeStudentCount,
        'icon' => 'users',
        'bar' => 'from-teal-500 to-emerald-500',
        'surface' => 'from-teal-50/90 via-white to-emerald-50/50 border-teal-200/75',
        'iconBox' => 'from-teal-500 to-emerald-600 shadow-teal-200/80',
        'num' => 'text-teal-800',
    ],
    [
        'label' => 'Wali Kelas',
        'val' => (int)($activeLiveStats['homeroomTeachers'] ?? 0),
        'icon' => 'user-check',
        'bar' => 'from-cyan-500 to-sky-500',
        'surface' => 'from-cyan-50/90 via-white to-sky-50/50 border-cyan-200/75',
        'iconBox' => 'from-cyan-500 to-sky-600 shadow-cyan-200/80',
        'num' => 'text-cyan-800',
    ],
    [
        'label' => 'Absensi',
        'val' => (int)($activeLiveStats['absences'] ?? 0),
        'icon' => 'clipboard-check',
        'bar' => 'from-amber-400 to-orange-500',
        'surface' => 'from-amber-50/90 via-white to-orange-50/50 border-amber-200/75',
        'iconBox' => 'from-amber-500 to-orange-500 shadow-amber-200/80',
        'num' => 'text-amber-800',
    ],
    [
        'label' => 'Data Nilai',
        'val' => (int)($activeLiveStats['grades'] ?? 0),
        'icon' => 'file-spreadsheet',
        'bar' => 'from-emerald-500 to-teal-500',
        'surface' => 'from-emerald-50/90 via-white to-teal-50/50 border-emerald-200/75',
        'iconBox' => 'from-emerald-500 to-teal-600 shadow-emerald-200/80',
        'num' => 'text-emerald-800',
    ],
    [
        'label' => 'Kedisiplinan',
        'val' => (int)($activeLiveStats['disciplineRecords'] ?? 0),
        'icon' => 'shield-alert',
        'bar' => 'from-rose-500 to-pink-500',
        'surface' => 'from-rose-50/90 via-white to-pink-50/50 border-rose-200/75',
        'iconBox' => 'from-rose-500 to-pink-600 shadow-rose-200/80',
        'num' => 'text-rose-800',
    ],
    [
        'label' => 'Jurnal',
        'val' => (int)($activeLiveStats['journals'] ?? 0),
        'icon' => 'calendar-check-2',
        'bar' => 'from-orange-500 to-amber-500',
        'surface' => 'from-orange-50/90 via-white to-amber-50/50 border-orange-200/75',
        'iconBox' => 'from-orange-500 to-amber-500 shadow-orange-200/80',
        'num' => 'text-orange-800',
    ],
    [
        'label' => 'Materi',
        'val' => (int)($activeLiveStats['materials'] ?? 0),
        'icon' => 'book-open',
        'bar' => 'from-violet-500 to-fuchsia-500',
        'surface' => 'from-violet-50/90 via-white to-fuchsia-50/50 border-violet-200/75',
        'iconBox' => 'from-violet-500 to-fuchsia-600 shadow-violet-200/80',
        'num' => 'text-violet-800',
    ],
];
?>
<style>
@keyframes ayFadeUp {
  from { opacity: 0; transform: translateY(14px); }
  to { opacity: 1; transform: translateY(0); }
}
@keyframes ayGradientShift {
  0%, 100% { background-position: 0% 50%; }
  50% { background-position: 100% 50%; }
}
@keyframes ayFloatOrb {
  0%, 100% { transform: translate(0, 0) scale(1); }
  50% { transform: translate(-18px, 14px) scale(1.06); }
}
@keyframes ayFloatOrbRev {
  0%, 100% { transform: translate(0, 0) scale(1); }
  50% { transform: translate(16px, -12px) scale(1.05); }
}
@keyframes ayShimmerSweep {
  0% { transform: translateX(-120%) skewX(-18deg); }
  100% { transform: translateX(300%) skewX(-18deg); }
}
.ay-fade-up { animation: ayFadeUp 0.45s cubic-bezier(0.16, 1, 0.3, 1) both; }
.ay-stagger-1 { animation-delay: 0.06s; }
.ay-stagger-2 { animation-delay: 0.12s; }
.ay-animated-gradient { background-size: 200% 200%; animation: ayGradientShift 12s ease infinite; }
.ay-float-orb { animation: ayFloatOrb 9s ease-in-out infinite; }
.ay-float-orb-rev { animation: ayFloatOrbRev 11s ease-in-out infinite; }
.ay-shimmer-sweep { animation: ayShimmerSweep 7s ease-in-out infinite; }
@media (prefers-reduced-motion: reduce) {
  .ay-fade-up, .ay-animated-gradient, .ay-float-orb, .ay-float-orb-rev, .ay-shimmer-sweep {
    animation: none !important;
  }
}
</style>

<div class="space-y-6">
  <!-- Hero Banner: Royal Indigo – Blue – Teal Animated Gradient -->
  <section class="ay-fade-up ay-animated-gradient relative overflow-hidden bg-gradient-to-br from-indigo-600 via-blue-600 to-teal-500 text-white rounded-3xl p-6 lg:px-8 lg:py-7 shadow-lg shadow-indigo-900/15">
    <div aria-hidden="true" class="ay-float-orb pointer-events-none absolute -right-14 -top-16 w-72 h-72 rounded-full bg-cyan-300/25 blur-3xl"></div>
    <div aria-hidden="true" class="ay-float-orb-rev pointer-events-none absolute left-1/3 -bottom-24 w-64 h-64 rounded-full bg-amber-300/20 blur-3xl"></div>
    <div aria-hidden="true" class="ay-shimmer-sweep pointer-events-none absolute inset-y-0 w-1/2 bg-gradient-to-r from-transparent via-white/10 to-transparent"></div>

    <div class="relative z-10 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-6">
      <div class="space-y-3 max-w-2xl">
        <div class="flex flex-wrap items-center gap-x-2 gap-y-1 text-xs font-semibold text-cyan-100">
          <i data-lucide="check-circle-2" class="w-4 h-4 text-emerald-300 shrink-0"></i>
          <span>Periode Aktif</span>
          <span class="text-white/40">·</span>
          <span class="font-mono tabular-nums text-white"><?= e($activeYear) ?></span>
          <span class="text-white/40">·</span>
          <span>Semester <?= e($activeSemester) ?></span>
          <span class="text-white/40">·</span>
          <span class="font-mono tabular-nums"><?= count($periods) ?> periode tersimpan</span>
        </div>

        <div class="flex items-start gap-3.5">
          <div class="hidden sm:flex w-12 h-12 rounded-2xl bg-white/15 backdrop-blur-sm border border-white/25 items-center justify-center shadow-inner shrink-0 mt-0.5">
            <i data-lucide="calendar-range" class="w-6 h-6 text-white"></i>
          </div>
          <div>
            <h2 class="text-2xl sm:text-3xl font-extrabold tracking-tight leading-tight">
              Tahun Pelajaran <?= e($activeYear) ?>
              <span class="text-cyan-200 font-bold"> · Sem. <?= e($activeSemester) ?></span>
            </h2>
            <p class="text-sm text-indigo-50/95 leading-relaxed mt-1.5">
              Mengendalikan seluruh data aplikasi — Wali Kelas, Kelas, Siswa, Absensi, Nilai,
              Materi, Kedisiplinan, Jadwal, Jurnal, Rapor STS, Rapor Semester, hingga Analisis
              TKA — sesuai periode aktif.
            </p>
          </div>
        </div>
      </div>

      <!-- Kontrol Cepat Semester Ganjil / Genap + Tombol Tambah -->
      <div class="flex flex-col sm:flex-row lg:flex-col items-stretch sm:items-center lg:items-end gap-3 shrink-0">
        <div class="bg-slate-950/20 backdrop-blur-md border border-white/25 rounded-2xl p-2 space-y-1.5">
          <div class="px-2 text-[11px] font-semibold text-cyan-100">
            Ganti cepat semester (<?= e($activeYear) ?>)
          </div>
          <div class="grid grid-cols-2 gap-1.5">
            <?php foreach (['Ganjil', 'Genap'] as $sem):
              $selected = ($activeSemester === $sem);
              $existsForSem = false;
              foreach ($periods as $pp) {
                  if (mb_strtolower(trim((string)($pp['year'] ?? ''))) === mb_strtolower(trim($activeYear))
                      && (($pp['semester'] ?? '') === $sem)) {
                      $existsForSem = true;
                      break;
                  }
              }
              $btnTitle = !$isAdmin
                  ? 'Hanya Admin yang dapat mengganti semester aktif'
                  : ($selected
                      ? "Semester {$sem} sedang aktif"
                      : ($existsForSem
                          ? "Aktifkan Semester {$sem} untuk {$activeYear}"
                          : "Buat & aktifkan Semester {$sem} untuk {$activeYear}"));
            ?>
              <button
                type="button"
                <?= !$isAdmin ? 'disabled' : '' ?>
                onclick="ayQuickSwitchSemester('<?= e($sem) ?>')"
                title="<?= e($btnTitle) ?>"
                class="px-4 py-2 rounded-xl text-xs font-bold whitespace-nowrap shrink-0 transition-all flex items-center justify-center gap-1.5 <?= $isAdmin ? 'cursor-pointer' : 'cursor-default' ?> <?= $selected ? 'bg-white text-indigo-800 shadow-md shadow-indigo-950/15' : 'bg-white/10 text-white hover:bg-white/25 border border-white/20' ?>"
              >
                <span>Semester <?= e($sem) ?></span>
                <?php if ($selected): ?>
                  <i data-lucide="check-circle-2" class="w-3.5 h-3.5 text-emerald-600"></i>
                <?php endif; ?>
              </button>
            <?php endforeach; ?>
          </div>
        </div>

        <?php if ($isAdmin): ?>
          <button
            type="button"
            onclick="ayOpenCreateModal()"
            class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl bg-gradient-to-r from-amber-300 via-yellow-200 to-emerald-200 hover:from-amber-200 hover:to-emerald-100 text-indigo-950 text-xs font-extrabold whitespace-nowrap shrink-0 shadow-md shadow-indigo-950/20 transition-all cursor-pointer"
          >
            <i data-lucide="plus" class="w-4 h-4"></i>
            <span>Tambah Tahun Pelajaran</span>
          </button>
        <?php endif; ?>
      </div>
    </div>
  </section>

  <!-- Inline Alerts -->
  <div id="ay-notice-box" class="hidden ay-fade-up flex items-center justify-between gap-3 px-4 py-3 rounded-2xl bg-gradient-to-r from-emerald-50 to-teal-50 border border-emerald-200 text-emerald-900 text-sm font-medium shadow-xs">
    <span class="flex items-center gap-2.5">
      <span class="w-7 h-7 rounded-lg bg-emerald-500 text-white flex items-center justify-center shrink-0">
        <i data-lucide="check-circle-2" class="w-4 h-4"></i>
      </span>
      <span id="ay-notice-text"></span>
    </span>
    <button type="button" onclick="document.getElementById('ay-notice-box').classList.add('hidden')" class="p-1.5 rounded-lg text-emerald-700 hover:bg-emerald-100/80 cursor-pointer">
      <i data-lucide="x" class="w-4 h-4"></i>
    </button>
  </div>

  <div id="ay-error-box" class="hidden ay-fade-up flex items-center justify-between gap-3 px-4 py-3 rounded-2xl bg-gradient-to-r from-rose-50 to-pink-50 border border-rose-200 text-rose-900 text-sm font-medium shadow-xs">
    <span class="flex items-center gap-2.5">
      <span class="w-7 h-7 rounded-lg bg-rose-500 text-white flex items-center justify-center shrink-0">
        <i data-lucide="shield-alert" class="w-4 h-4"></i>
      </span>
      <span id="ay-error-text"></span>
    </span>
    <button type="button" onclick="document.getElementById('ay-error-box').classList.add('hidden')" class="p-1.5 rounded-lg text-rose-700 hover:bg-rose-100/80 cursor-pointer">
      <i data-lucide="x" class="w-4 h-4"></i>
    </button>
  </div>

  <!-- Ringkasan Cakupan Data Periode Aktif — 8 Jewel Mini-Cards -->
  <section class="ay-fade-up ay-stagger-1 relative overflow-hidden bg-white border border-indigo-100/90 rounded-3xl shadow-sm">
    <div aria-hidden="true" class="h-1.5 w-full bg-gradient-to-r from-indigo-500 via-sky-500 to-emerald-500"></div>
    <div class="p-5 sm:p-6 space-y-4">
      <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
        <div class="flex items-center gap-3">
          <div class="w-9 h-9 rounded-xl bg-gradient-to-br from-indigo-500 to-cyan-500 text-white flex items-center justify-center shadow-sm shadow-indigo-200 shrink-0">
            <i data-lucide="database" class="w-4 h-4"></i>
          </div>
          <div>
            <h3 class="text-sm sm:text-base font-extrabold text-slate-900">Data Terbawa pada Periode Aktif</h3>
            <p class="text-xs text-slate-500 mt-0.5">
              <span class="font-mono font-semibold text-indigo-700"><?= e($activeYear) ?></span>
              · Semester <?= e($activeSemester) ?>
              <?php if (!empty($activePeriod['description'])): ?>
                · <?= e((string)$activePeriod['description']) ?>
              <?php endif; ?>
            </p>
          </div>
        </div>
        <div class="text-xs font-medium text-slate-500 sm:text-right">
          Otomatis tersinkron ke seluruh modul sekolah
        </div>
      </div>

      <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-8 gap-3">
        <?php foreach ($statCards as $st): ?>
          <div class="group relative overflow-hidden rounded-2xl border bg-gradient-to-br <?= e($st['surface']) ?> transition-all duration-200 hover:-translate-y-0.5 hover:shadow-md">
            <div class="h-1 w-full bg-gradient-to-r <?= e($st['bar']) ?>"></div>
            <div class="p-3.5 flex flex-col gap-2">
              <div class="w-8 h-8 rounded-xl bg-gradient-to-br <?= e($st['iconBox']) ?> text-white flex items-center justify-center shadow-sm transition-transform duration-200 group-hover:scale-105">
                <i data-lucide="<?= e($st['icon']) ?>" class="w-4 h-4"></i>
              </div>
              <div class="text-xl font-extrabold font-mono tabular-nums leading-none <?= e($st['num']) ?>"><?= (int)$st['val'] ?></div>
              <div class="text-[11px] font-semibold text-slate-600 leading-tight"><?= e($st['label']) ?></div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <!-- Daftar Semua Periode Tahun Pelajaran & Semester -->
  <section class="ay-fade-up ay-stagger-2 relative overflow-hidden bg-white border border-indigo-100/90 rounded-3xl shadow-sm">
    <div aria-hidden="true" class="h-1.5 w-full bg-gradient-to-r from-blue-500 via-indigo-500 to-violet-500"></div>
    <div class="p-5 sm:p-6 space-y-4">
      <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
        <div class="flex items-center gap-3">
          <div class="w-9 h-9 rounded-xl bg-gradient-to-br from-blue-500 to-violet-600 text-white flex items-center justify-center shadow-sm shadow-blue-200 shrink-0">
            <i data-lucide="calendar-range" class="w-4 h-4"></i>
          </div>
          <div>
            <h3 class="text-sm sm:text-base font-extrabold text-slate-900">Daftar Tahun Pelajaran &amp; Semester</h3>
            <p class="text-xs text-slate-500 mt-0.5">
              Klik <strong class="text-indigo-700">Aktifkan</strong> untuk mengalihkan seluruh data aplikasi ke periode yang dipilih.
            </p>
          </div>
        </div>
        <?php if (!$isAdmin): ?>
          <span class="text-xs font-semibold text-amber-800 bg-amber-50 border border-amber-200 px-3 py-1 rounded-xl whitespace-nowrap shrink-0">
            Mode lihat · Khusus administrator
          </span>
        <?php endif; ?>
      </div>

      <div class="overflow-x-auto border border-indigo-100 rounded-2xl bg-white shadow-2xs">
        <table class="w-full text-left border-collapse">
          <thead>
            <tr class="bg-gradient-to-r from-indigo-600 via-blue-600 to-teal-600 text-white text-xs font-bold">
              <th class="py-3 px-4 whitespace-nowrap">Tahun Pelajaran</th>
              <th class="py-3 px-3 whitespace-nowrap">Semester</th>
              <th class="py-3 px-3 whitespace-nowrap">Status</th>
              <th class="py-3 px-3 whitespace-nowrap">Ringkasan Data</th>
              <th class="py-3 px-3 whitespace-nowrap hidden md:table-cell">Diperbarui</th>
              <?php if ($isAdmin): ?>
                <th class="py-3 px-4 text-right whitespace-nowrap">Aksi</th>
              <?php endif; ?>
            </tr>
          </thead>
          <tbody class="divide-y divide-indigo-50 text-xs">
            <?php foreach ($periods as $period):
              $pid = (string)($period['id'] ?? '');
              $isAct = !empty($period['isActive']) || ($pid === $activeId);
              $pStats = $isAct ? $activeLiveStats : (is_array($period['stats'] ?? null) ? $period['stats'] : null);
              $pSem = (($period['semester'] ?? 'Ganjil') === 'Genap') ? 'Genap' : 'Ganjil';
              $updDate = !empty($period['updatedAt']) ? formatIndoDate(substr((string)$period['updatedAt'], 0, 10)) : '—';
              $periodJson = json_encode($period, JSON_UNESCAPED_UNICODE | JSON_HEX_APOS | JSON_HEX_TAG | JSON_INVALID_UTF8_SUBSTITUTE);
            ?>
              <tr class="<?= $isAct ? 'bg-gradient-to-r from-emerald-50/80 via-teal-50/40 to-white hover:from-emerald-50 hover:via-teal-50/60 transition-colors' : 'even:bg-indigo-50/20 hover:bg-sky-50/55 transition-colors' ?>">
                <td class="py-3 px-4 align-middle">
                  <div class="flex items-center gap-2.5">
                    <span class="w-2.5 h-2.5 rounded-full shrink-0 <?= $isAct ? 'bg-gradient-to-br from-emerald-400 to-teal-600 shadow-xs shadow-emerald-300' : 'bg-slate-300' ?>"></span>
                    <div class="min-w-0">
                      <div class="font-extrabold text-slate-900 font-mono tabular-nums text-sm"><?= e((string)($period['year'] ?? '')) ?></div>
                      <?php if (!empty($period['description'])): ?>
                        <div class="text-[11px] text-slate-500 truncate max-w-[240px]"><?= e((string)$period['description']) ?></div>
                      <?php endif; ?>
                    </div>
                  </div>
                </td>
                <td class="py-3 px-3 align-middle whitespace-nowrap">
                  <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-[11px] font-bold border <?= $pSem === 'Ganjil' ? 'bg-gradient-to-r from-sky-50 to-cyan-50 text-sky-800 border-sky-200' : 'bg-gradient-to-r from-violet-50 to-fuchsia-50 text-violet-800 border-violet-200' ?>">
                    <?= e($pSem) ?>
                  </span>
                </td>
                <td class="py-3 px-3 align-middle whitespace-nowrap">
                  <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-[11px] font-bold border <?= $isAct ? 'bg-gradient-to-r from-emerald-50 to-teal-50 text-emerald-800 border-emerald-300' : 'bg-slate-100/90 text-slate-600 border-slate-200' ?>">
                    <?php if ($isAct): ?>
                      <i data-lucide="check-circle-2" class="w-3.5 h-3.5 text-emerald-600"></i>
                    <?php endif; ?>
                    <?= $isAct ? 'Aktif' : 'Nonaktif' ?>
                  </span>
                </td>
                <td class="py-3 px-3 align-middle whitespace-nowrap">
                  <?php if ($pStats !== null): ?>
                    <div class="inline-flex items-center gap-2 text-[11px] font-mono tabular-nums text-slate-700">
                      <span><strong class="text-indigo-700"><?= (int)($pStats['classes'] ?? 0) ?></strong> Kls</span>
                      <span class="text-slate-300">·</span>
                      <span><strong class="text-teal-700"><?= (int)($pStats['students'] ?? 0) ?></strong> Sis</span>
                      <span class="text-slate-300">·</span>
                      <span><strong class="text-emerald-700"><?= (int)($pStats['grades'] ?? 0) ?></strong> Nil</span>
                    </div>
                  <?php else: ?>
                    <span class="text-[11px] text-slate-400">—</span>
                  <?php endif; ?>
                </td>
                <td class="py-3 px-3 align-middle whitespace-nowrap text-[11px] text-slate-600 hidden md:table-cell">
                  <?= e($updDate) ?>
                </td>
                <?php if ($isAdmin): ?>
                  <td class="py-3 px-4 align-middle whitespace-nowrap">
                    <div class="flex items-center justify-end gap-1.5">
                      <?php if (!$isAct): ?>
                        <button
                          type="button"
                          onclick="ayActivatePeriod('<?= e($pid) ?>', '<?= e((string)($period['year'] ?? '')) ?>', '<?= e($pSem) ?>')"
                          class="px-3 py-1.5 rounded-lg text-[11px] font-bold whitespace-nowrap shrink-0 bg-gradient-to-r from-emerald-500 to-teal-600 hover:from-emerald-600 hover:to-teal-700 text-white shadow-xs transition-all cursor-pointer mr-1"
                        >
                          Aktifkan
                        </button>
                      <?php endif; ?>
                      <button
                        type="button"
                        onclick='ayOpenDuplicateModal(<?= $periodJson ?>)'
                        title="Duplikat periode ini ke periode baru"
                        class="p-2 rounded-lg text-indigo-600 bg-indigo-50/70 hover:bg-indigo-100 border border-indigo-100 transition-colors cursor-pointer"
                      >
                        <i data-lucide="copy" class="w-3.5 h-3.5"></i>
                      </button>
                      <button
                        type="button"
                        onclick='ayOpenEditModal(<?= $periodJson ?>)'
                        title="Edit tahun pelajaran / semester / status"
                        class="p-2 rounded-lg text-sky-600 bg-sky-50/70 hover:bg-sky-100 border border-sky-100 transition-colors cursor-pointer"
                      >
                        <i data-lucide="edit-3" class="w-3.5 h-3.5"></i>
                      </button>
                      <?php if (!$isAct && count($periods) > 1): ?>
                        <span id="ay-del-confirm-<?= e($pid) ?>" class="hidden inline-flex items-center gap-1 ml-1">
                          <button
                            type="button"
                            onclick="ayDeletePeriod('<?= e($pid) ?>', '<?= e((string)($period['year'] ?? '')) ?>', '<?= e($pSem) ?>')"
                            class="px-2.5 py-1 rounded-lg text-[11px] font-bold whitespace-nowrap bg-rose-600 text-white hover:bg-rose-700 cursor-pointer"
                          >
                            Hapus
                          </button>
                          <button
                            type="button"
                            onclick="ayToggleDeleteConfirm('<?= e($pid) ?>', false)"
                            class="px-2.5 py-1 rounded-lg text-[11px] font-semibold whitespace-nowrap bg-slate-100 text-slate-700 hover:bg-slate-200 cursor-pointer"
                          >
                            Batal
                          </button>
                        </span>
                        <button
                          type="button"
                          id="ay-del-btn-<?= e($pid) ?>"
                          onclick="ayToggleDeleteConfirm('<?= e($pid) ?>', true)"
                          title="Hapus periode"
                          class="p-2 rounded-lg text-rose-500 bg-rose-50/70 hover:bg-rose-100 border border-rose-100 transition-colors cursor-pointer"
                        >
                          <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                        </button>
                      <?php endif; ?>
                    </div>
                  </td>
                <?php endif; ?>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </section>

  <!-- Modal Tambah / Edit Tahun Pelajaran -->
  <div id="ay-modal" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/50 backdrop-blur-xs">
    <div class="w-full max-w-xl bg-white rounded-3xl border border-indigo-100 shadow-2xl overflow-hidden max-h-[92vh] flex flex-col">
      <div aria-hidden="true" class="h-1.5 w-full bg-gradient-to-r from-indigo-500 via-sky-500 to-emerald-500 shrink-0"></div>
      <div class="px-6 py-4 border-b border-indigo-100/80 flex items-center justify-between bg-gradient-to-r from-indigo-50/90 via-sky-50/70 to-teal-50/60 shrink-0">
        <div class="flex items-center gap-3">
          <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-indigo-600 to-teal-500 text-white flex items-center justify-center shadow-sm shadow-indigo-200 shrink-0">
            <i data-lucide="calendar-range" class="w-5 h-5"></i>
          </div>
          <div>
            <h3 id="ay-modal-title" class="text-base font-extrabold text-slate-900">Tambah Tahun Pelajaran &amp; Semester</h3>
            <p class="text-xs text-slate-600">Atur tahun pelajaran, pilihan semester Ganjil/Genap, dan status aktif aplikasi.</p>
          </div>
        </div>
        <button type="button" onclick="ayCloseModal()" class="p-2 rounded-xl text-slate-500 hover:text-slate-800 hover:bg-white/90 transition-colors cursor-pointer">
          <i data-lucide="x" class="w-5 h-5"></i>
        </button>
      </div>

      <form id="ay-modal-form" class="p-6 space-y-5 overflow-y-auto">
        <input type="hidden" id="ay-editing-id" value="">

        <!-- Tahun Pelajaran -->
        <div class="space-y-2">
          <label for="ay-form-year" class="block text-xs font-bold text-slate-800">Tahun Pelajaran</label>
          <input
            id="ay-form-year"
            type="text"
            required
            placeholder="Contoh: 2026/2027"
            oninput="ayRefreshYearPills()"
            class="w-full px-3.5 py-2.5 text-sm font-bold font-mono rounded-xl border border-indigo-200 bg-indigo-50/20 focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500"
          >
          <div class="flex flex-wrap gap-1.5">
            <?php foreach ($suggestedYears as $yr): ?>
              <button
                type="button"
                data-ay-year-pill="<?= e($yr) ?>"
                onclick="ayPickSuggestedYear('<?= e($yr) ?>')"
                class="px-3 py-1 rounded-lg text-xs font-bold font-mono border transition-all cursor-pointer bg-slate-50 text-slate-600 border-slate-200 hover:border-indigo-300 hover:text-indigo-700 hover:bg-indigo-50/60"
              >
                <?= e($yr) ?>
              </button>
            <?php endforeach; ?>
          </div>
        </div>

        <!-- Pilihan Semester -->
        <div class="space-y-2">
          <label class="block text-xs font-bold text-slate-800">Pilihan Semester</label>
          <div class="grid grid-cols-2 gap-3">
            <button type="button" id="ay-sem-card-Ganjil" onclick="aySelectSemester('Ganjil')" class="p-3.5 rounded-2xl border text-left transition-all cursor-pointer">
              <div class="flex items-center justify-between">
                <span class="text-sm font-extrabold text-sky-950">Semester Ganjil</span>
                <span id="ay-sem-chk-Ganjil" class="hidden text-sky-600"><i data-lucide="check-circle-2" class="w-4 h-4"></i></span>
              </div>
              <p class="text-[11px] text-slate-600 mt-0.5">Periode Juli – Desember (Sem. 1)</p>
            </button>
            <button type="button" id="ay-sem-card-Genap" onclick="aySelectSemester('Genap')" class="p-3.5 rounded-2xl border text-left transition-all cursor-pointer">
              <div class="flex items-center justify-between">
                <span class="text-sm font-extrabold text-violet-950">Semester Genap</span>
                <span id="ay-sem-chk-Genap" class="hidden text-violet-600"><i data-lucide="check-circle-2" class="w-4 h-4"></i></span>
              </div>
              <p class="text-[11px] text-slate-600 mt-0.5">Periode Januari – Juni (Sem. 2)</p>
            </button>
          </div>
        </div>

        <!-- Status Aktivasi Periode -->
        <div class="space-y-2">
          <label class="block text-xs font-bold text-slate-800">Status Aktivasi Periode</label>
          <div class="grid grid-cols-2 gap-3">
            <button type="button" id="ay-active-card-yes" onclick="aySelectIsActive(true)" class="p-3.5 rounded-2xl border text-left transition-all cursor-pointer">
              <div class="flex items-center justify-between">
                <span class="text-sm font-extrabold text-emerald-900">Aktif</span>
                <span id="ay-active-chk-yes" class="hidden text-emerald-600"><i data-lucide="check-circle-2" class="w-4 h-4"></i></span>
              </div>
              <p class="text-[11px] text-slate-600 mt-0.5">Langsung gunakan seluruh data periode ini sekarang</p>
            </button>
            <button type="button" id="ay-active-card-no" onclick="aySelectIsActive(false)" class="p-3.5 rounded-2xl border text-left transition-all cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed">
              <div class="flex items-center justify-between">
                <span class="text-sm font-extrabold text-slate-900">Nonaktif</span>
                <span id="ay-active-chk-no" class="hidden text-slate-600"><i data-lucide="check-circle-2" class="w-4 h-4"></i></span>
              </div>
              <p id="ay-active-no-desc" class="text-[11px] text-slate-600 mt-0.5">Simpan sebagai arsip atau persiapan periode berikutnya</p>
            </button>
          </div>
        </div>

        <!-- Pengaturan Data yang Dibawa (Khusus Tambah Baru) -->
        <div id="ay-init-mode-box" class="space-y-3 p-4 rounded-2xl bg-gradient-to-br from-indigo-50/60 via-sky-50/40 to-teal-50/40 border border-indigo-100">
          <div class="text-xs font-extrabold text-slate-800 flex items-center gap-1.5">
            <i data-lucide="layers" class="w-4 h-4 text-indigo-600"></i>
            <span>Pengaturan Data yang Dibawa</span>
          </div>
          <div class="space-y-2">
            <button type="button" data-ay-init="copy-master" onclick="aySelectInitMode('copy-master')" class="w-full p-3 rounded-xl border text-left transition-all flex items-start gap-3 cursor-pointer">
              <i data-lucide="sparkles" class="w-4 h-4 mt-0.5 shrink-0"></i>
              <div class="min-w-0 flex-1">
                <div class="text-xs font-extrabold text-slate-900">Salin Data Master (Rekomendasi)</div>
                <div class="text-[11px] text-slate-600 mt-0.5 leading-relaxed">Membawa Wali Kelas, Kelas, Siswa, Mata Pelajaran, Jadwal, Materi &amp; Aturan Kedisiplinan. Absensi, Nilai, Jurnal &amp; Rapor dimulai bersih.</div>
              </div>
            </button>
            <button type="button" data-ay-init="copy-all" onclick="aySelectInitMode('copy-all')" class="w-full p-3 rounded-xl border text-left transition-all flex items-start gap-3 cursor-pointer">
              <i data-lucide="copy" class="w-4 h-4 mt-0.5 shrink-0"></i>
              <div class="min-w-0 flex-1">
                <div class="text-xs font-extrabold text-slate-900">Salin Seluruh Data Aplikasi</div>
                <div class="text-[11px] text-slate-600 mt-0.5 leading-relaxed">Mendukung duplikasi penuh: seluruh data tanpa terkecuali disalin ke periode baru.</div>
              </div>
            </button>
            <button type="button" data-ay-init="empty" onclick="aySelectInitMode('empty')" class="w-full p-3 rounded-xl border text-left transition-all flex items-start gap-3 cursor-pointer">
              <i data-lucide="database" class="w-4 h-4 mt-0.5 shrink-0"></i>
              <div class="min-w-0 flex-1">
                <div class="text-xs font-extrabold text-slate-900">Mulai Kosong (Akun &amp; Pengaturan Tetap)</div>
                <div class="text-[11px] text-slate-600 mt-0.5 leading-relaxed">Memulai data akademik dari kosong. Akun pengguna dan identitas sekolah tetap dipertahankan.</div>
              </div>
            </button>
          </div>
          <?php if (count($periods) > 0): ?>
            <div id="ay-source-period-wrap" class="pt-1">
              <label for="ay-source-period" class="block text-[11px] font-bold text-slate-700 mb-1">Sumber Data Awal</label>
              <select id="ay-source-period" class="w-full px-3 py-2 text-xs font-semibold rounded-xl border border-indigo-200 bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500">
                <?php foreach ($periods as $sp):
                  $spAct = !empty($sp['isActive']) || (($sp['id'] ?? '') === $activeId);
                ?>
                  <option value="<?= e((string)$sp['id']) ?>" <?= $spAct ? 'selected' : '' ?>>
                    <?= e((string)$sp['year']) ?> — Semester <?= e((string)$sp['semester']) ?><?= $spAct ? ' (Sedang Aktif)' : '' ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
          <?php endif; ?>
        </div>

        <!-- Keterangan -->
        <div class="space-y-1.5">
          <label for="ay-form-desc" class="block text-xs font-bold text-slate-800">Keterangan (Opsional)</label>
          <input id="ay-form-desc" type="text" placeholder="Contoh: Semester Genap Kurikulum Merdeka" class="w-full px-3.5 py-2.5 text-sm rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500">
        </div>

        <div id="ay-modal-error" class="hidden p-3 rounded-xl bg-rose-50 border border-rose-200 text-xs font-semibold text-rose-700"></div>

        <div class="flex items-center justify-end gap-2.5 pt-3 border-t border-slate-100">
          <button type="button" onclick="ayCloseModal()" class="px-4 py-2 rounded-xl text-xs font-bold whitespace-nowrap text-slate-700 bg-slate-100 hover:bg-slate-200 transition-colors cursor-pointer">Batal</button>
          <button type="submit" id="ay-modal-submit" class="px-5 py-2 rounded-xl text-xs font-extrabold whitespace-nowrap text-white bg-gradient-to-r from-indigo-600 via-blue-600 to-teal-600 hover:from-indigo-700 hover:via-blue-700 hover:to-teal-700 shadow-sm transition-all cursor-pointer disabled:opacity-60">
            Simpan &amp; Aktifkan
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
const AY_ACTIVE_ID = <?= json_encode($activeId, JSON_UNESCAPED_UNICODE) ?>;
const AY_ACTIVE_YEAR = <?= json_encode($activeYear, JSON_UNESCAPED_UNICODE) ?>;
const AY_ACTIVE_SEM = <?= json_encode($activeSemester, JSON_UNESCAPED_UNICODE) ?>;
const AY_IS_ADMIN = <?= $isAdmin ? 'true' : 'false' ?>;
const AY_PERIODS = <?= json_encode($periods, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_INVALID_UTF8_SUBSTITUTE) ?>;

let ayModalSem = 'Ganjil';
let ayModalIsActive = true;
let ayModalInitMode = 'copy-master';

function ayShowNotice(msg) {
  document.getElementById('ay-error-box').classList.add('hidden');
  document.getElementById('ay-notice-text').textContent = msg;
  document.getElementById('ay-notice-box').classList.remove('hidden');
}

function ayShowError(msg) {
  document.getElementById('ay-notice-box').classList.add('hidden');
  document.getElementById('ay-error-text').textContent = msg;
  document.getElementById('ay-error-box').classList.remove('hidden');
}

function aySuggestNextYear(baseYear) {
  const m = String(baseYear || '').match(/^(\d{4})\s*\/\s*(\d{4})$/);
  if (!m) return '2027/2028';
  return `${Number(m[1]) + 1}/${Number(m[2]) + 1}`;
}

function ayRefreshYearPills() {
  const val = (document.getElementById('ay-form-year').value || '').trim();
  document.querySelectorAll('[data-ay-year-pill]').forEach((btn) => {
    const active = btn.getAttribute('data-ay-year-pill') === val;
    btn.className = 'px-3 py-1 rounded-lg text-xs font-bold font-mono border transition-all cursor-pointer ' +
      (active
        ? 'bg-gradient-to-r from-indigo-600 to-blue-600 text-white border-indigo-600 shadow-xs'
        : 'bg-slate-50 text-slate-600 border-slate-200 hover:border-indigo-300 hover:text-indigo-700 hover:bg-indigo-50/60');
  });
}

function ayPickSuggestedYear(yr) {
  document.getElementById('ay-form-year').value = yr;
  ayRefreshYearPills();
}

function aySelectSemester(sem) {
  ayModalSem = sem === 'Genap' ? 'Genap' : 'Ganjil';
  ['Ganjil', 'Genap'].forEach((s) => {
    const card = document.getElementById('ay-sem-card-' + s);
    const chk = document.getElementById('ay-sem-chk-' + s);
    const sel = s === ayModalSem;
    const activeClass = s === 'Ganjil'
      ? 'border-sky-500 bg-gradient-to-br from-sky-50 to-cyan-50/70 ring-1 ring-sky-300 shadow-xs'
      : 'border-violet-500 bg-gradient-to-br from-violet-50 to-fuchsia-50/70 ring-1 ring-violet-300 shadow-xs';
    card.className = 'p-3.5 rounded-2xl border text-left transition-all cursor-pointer ' +
      (sel ? activeClass : 'border-slate-200 bg-white hover:border-indigo-200 hover:bg-slate-50/60');
    if (chk) chk.classList.toggle('hidden', !sel);
  });
}

function aySelectIsActive(flag) {
  ayModalIsActive = Boolean(flag);
  const yesCard = document.getElementById('ay-active-card-yes');
  const noCard = document.getElementById('ay-active-card-no');
  const yesChk = document.getElementById('ay-active-chk-yes');
  const noChk = document.getElementById('ay-active-chk-no');

  yesCard.className = 'p-3.5 rounded-2xl border text-left transition-all cursor-pointer ' +
    (ayModalIsActive ? 'border-emerald-500 bg-gradient-to-br from-emerald-50 to-teal-50/70 ring-1 ring-emerald-300 shadow-xs' : 'border-slate-200 bg-white hover:border-emerald-200');
  noCard.className = 'p-3.5 rounded-2xl border text-left transition-all cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed ' +
    (!ayModalIsActive ? 'border-slate-500 bg-slate-100 ring-1 ring-slate-300 shadow-xs' : 'border-slate-200 bg-white hover:border-slate-300');
  yesChk.classList.toggle('hidden', !ayModalIsActive);
  noChk.classList.toggle('hidden', ayModalIsActive);
  ayUpdateSubmitLabel();
}

function aySelectInitMode(mode) {
  ayModalInitMode = mode;
  const styleMap = {
    'copy-master': { card: 'border-indigo-500 bg-white ring-1 ring-indigo-300 shadow-xs', icon: 'text-indigo-600' },
    'copy-all': { card: 'border-sky-500 bg-white ring-1 ring-sky-300 shadow-xs', icon: 'text-sky-600' },
    'empty': { card: 'border-amber-500 bg-white ring-1 ring-amber-300 shadow-xs', icon: 'text-amber-600' },
  };
  document.querySelectorAll('[data-ay-init]').forEach((btn) => {
    const key = btn.getAttribute('data-ay-init');
    const sel = key === mode;
    const cfg = styleMap[key] || styleMap['copy-master'];
    btn.className = 'w-full p-3 rounded-xl border text-left transition-all flex items-start gap-3 cursor-pointer ' +
      (sel ? cfg.card : 'border-slate-200/90 bg-white/75 hover:border-indigo-200 hover:bg-white');
    const ic = btn.querySelector('svg, i');
    if (ic) {
      ic.classList.remove('text-indigo-600', 'text-sky-600', 'text-amber-600', 'text-slate-400');
      ic.classList.add(sel ? cfg.icon : 'text-slate-400');
    }
  });
  const srcWrap = document.getElementById('ay-source-period-wrap');
  if (srcWrap) srcWrap.classList.toggle('hidden', mode === 'empty');
}

function ayUpdateSubmitLabel() {
  const editId = document.getElementById('ay-editing-id').value;
  const btn = document.getElementById('ay-modal-submit');
  if (editId) {
    btn.textContent = 'Simpan Perubahan';
  } else {
    btn.textContent = ayModalIsActive ? 'Simpan & Aktifkan' : 'Simpan Periode';
  }
}

function ayOpenCreateModal(preset = null) {
  if (!AY_IS_ADMIN) return;
  const defaultSem = AY_ACTIVE_SEM === 'Ganjil' ? 'Genap' : 'Ganjil';
  const defaultYear = AY_ACTIVE_SEM === 'Genap' ? aySuggestNextYear(AY_ACTIVE_YEAR) : AY_ACTIVE_YEAR;
  const targetYear = (preset && preset.year) ? preset.year : defaultYear;
  const targetSem = (preset && preset.semester) ? preset.semester : defaultSem;

  document.getElementById('ay-editing-id').value = '';
  document.getElementById('ay-modal-title').textContent = 'Tambah Tahun Pelajaran & Semester';
  document.getElementById('ay-form-year').value = targetYear;
  ayRefreshYearPills();
  aySelectSemester(targetSem);
  aySelectIsActive(preset && typeof preset.isActive === 'boolean' ? preset.isActive : true);

  document.getElementById('ay-active-card-no').disabled = false;
  document.getElementById('ay-active-no-desc').textContent = 'Simpan sebagai arsip atau persiapan periode berikutnya';
  document.getElementById('ay-init-mode-box').classList.remove('hidden');

  aySelectInitMode((preset && preset.initMode) ? preset.initMode : 'copy-master');
  const srcSel = document.getElementById('ay-source-period');
  if (srcSel) {
    srcSel.value = (preset && preset.sourcePeriodId) ? preset.sourcePeriodId : (AY_ACTIVE_ID || (AY_PERIODS[0]?.id || ''));
  }
  document.getElementById('ay-form-desc').value = (preset && typeof preset.description === 'string')
    ? preset.description
    : `Semester ${targetSem} Tahun Pelajaran ${targetYear}`;
  document.getElementById('ay-modal-error').classList.add('hidden');
  ayUpdateSubmitLabel();
  document.getElementById('ay-modal').classList.remove('hidden');
  if (window.lucide) window.lucide.createIcons();
}

function ayOpenDuplicateModal(period) {
  const nextYear = period.semester === 'Ganjil' ? period.year : aySuggestNextYear(period.year);
  const nextSem = period.semester === 'Ganjil' ? 'Genap' : 'Ganjil';
  ayOpenCreateModal({
    year: nextYear,
    semester: nextSem,
    isActive: false,
    initMode: 'copy-all',
    sourcePeriodId: period.id,
  });
}

function ayOpenEditModal(period) {
  if (!AY_IS_ADMIN) return;
  const isEditingActive = period.id === AY_ACTIVE_ID || Boolean(period.isActive);
  document.getElementById('ay-editing-id').value = period.id;
  document.getElementById('ay-modal-title').textContent = 'Edit Periode Tahun Pelajaran';
  document.getElementById('ay-form-year').value = period.year || '';
  ayRefreshYearPills();
  aySelectSemester(period.semester || 'Ganjil');
  aySelectIsActive(isEditingActive);

  document.getElementById('ay-active-card-no').disabled = isEditingActive;
  document.getElementById('ay-active-no-desc').textContent = isEditingActive
    ? 'Periode aktif tidak bisa dinonaktifkan langsung'
    : 'Simpan sebagai arsip atau persiapan periode berikutnya';
  document.getElementById('ay-init-mode-box').classList.add('hidden');
  document.getElementById('ay-form-desc').value = period.description || '';
  document.getElementById('ay-modal-error').classList.add('hidden');
  ayUpdateSubmitLabel();
  document.getElementById('ay-modal').classList.remove('hidden');
  if (window.lucide) window.lucide.createIcons();
}

function ayCloseModal() {
  document.getElementById('ay-modal').classList.add('hidden');
}

async function ayQuickSwitchSemester(targetSem) {
  if (!AY_IS_ADMIN || targetSem === AY_ACTIVE_SEM) return;
  const existingTarget = AY_PERIODS.find(
    (p) => String(p.year || '').trim().toLowerCase() === AY_ACTIVE_YEAR.trim().toLowerCase() && p.semester === targetSem
  );
  if (existingTarget) {
    try {
      const res = await SKSD.post('academic_years_activate', { id: existingTarget.id });
      SKSD.toast(`Seluruh data aplikasi beralih ke Tahun Pelajaran ${res.activeAcademicYear} Semester ${res.activeSemester}.`, 'success');
      SKSD.reloadWithMenu('tahun-pelajaran');
    } catch (err) {
      ayShowError(err.message || 'Gagal mengganti semester aktif.');
    }
    return;
  }
  ayOpenCreateModal({
    year: AY_ACTIVE_YEAR,
    semester: targetSem,
    isActive: true,
    initMode: 'copy-master',
    sourcePeriodId: AY_ACTIVE_ID,
    description: `Semester ${targetSem} Tahun Pelajaran ${AY_ACTIVE_YEAR}`,
  });
}

async function ayActivatePeriod(id, year, sem) {
  if (!AY_IS_ADMIN) return;
  try {
    await SKSD.post('academic_years_activate', { id });
    SKSD.toast(`Tahun Pelajaran ${year} (${sem}) kini Aktif dan membawa seluruh data periodenya.`, 'success');
    SKSD.reloadWithMenu('tahun-pelajaran');
  } catch (err) {
    ayShowError(err.message || 'Gagal mengaktifkan tahun pelajaran.');
  }
}

function ayToggleDeleteConfirm(id, show) {
  const box = document.getElementById('ay-del-confirm-' + id);
  const btn = document.getElementById('ay-del-btn-' + id);
  if (box) box.classList.toggle('hidden', !show);
  if (btn) btn.classList.toggle('hidden', show);
}

async function ayDeletePeriod(id, year, sem) {
  if (!AY_IS_ADMIN) return;
  try {
    await SKSD.post('academic_years_delete', { id });
    SKSD.toast(`Periode ${year} (${sem}) telah dihapus.`, 'success');
    SKSD.reloadWithMenu('tahun-pelajaran');
  } catch (err) {
    ayShowError(err.message || 'Gagal menghapus periode tahun pelajaran.');
  }
}

document.getElementById('ay-modal-form').addEventListener('submit', async (ev) => {
  ev.preventDefault();
  const cleanYear = (document.getElementById('ay-form-year').value || '').trim();
  const errBox = document.getElementById('ay-modal-error');
  if (!cleanYear) {
    errBox.textContent = 'Tahun Pelajaran wajib diisi (misal 2026/2027).';
    errBox.classList.remove('hidden');
    return;
  }
  const editId = document.getElementById('ay-editing-id').value;
  const submitBtn = document.getElementById('ay-modal-submit');
  const prevLabel = submitBtn.textContent;
  submitBtn.disabled = true;
  submitBtn.textContent = 'Menyimpan...';
  errBox.classList.add('hidden');

  try {
    if (editId) {
      await SKSD.post('academic_years_update', {
        id: editId,
        year: cleanYear,
        semester: ayModalSem,
        isActive: ayModalIsActive,
        description: (document.getElementById('ay-form-desc').value || '').trim(),
      });
      SKSD.toast(`Periode Tahun Pelajaran ${cleanYear} (${ayModalSem}) berhasil diperbarui.`, 'success');
    } else {
      const srcSel = document.getElementById('ay-source-period');
      await SKSD.post('academic_years_create', {
        year: cleanYear,
        semester: ayModalSem,
        isActive: ayModalIsActive,
        description: (document.getElementById('ay-form-desc').value || '').trim(),
        initMode: ayModalInitMode,
        sourcePeriodId: (ayModalInitMode !== 'empty' && srcSel) ? srcSel.value : '',
      });
      SKSD.toast(`Tahun Pelajaran ${cleanYear} (${ayModalSem}) berhasil ditambahkan.`, 'success');
    }
    SKSD.reloadWithMenu('tahun-pelajaran');
  } catch (err) {
    errBox.textContent = err.message || 'Gagal menyimpan Tahun Pelajaran.';
    errBox.classList.remove('hidden');
    submitBtn.disabled = false;
    submitBtn.textContent = prevLabel;
  }
});
</script>
