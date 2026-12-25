<?php
declare(strict_types=1);

$teachingModules = $state['teachingModules'] ?? [];
$subjects = $state['subjectItems'] ?? [];
if (empty($subjects) && !empty($state['subjects'])) {
    foreach ($state['subjects'] as $idx => $sName) {
        $subjects[] = [
            'id' => 'subj-' . $idx,
            'code' => 'MP-' . str_pad((string)($idx + 1), 2, '0', STR_PAD_LEFT),
            'name' => (string)$sName,
            'kkm' => 75,
            'hoursPerWeek' => 3,
            'teacherName' => 'Guru Pengampu',
        ];
    }
}

$modulesMap = [];
foreach ($teachingModules as $m) {
    if (!empty($m['subject'])) {
        $modulesMap[$m['subject']] = $m;
    }
}

$totalSubjects = count($subjects);
$linkedCount = 0;
foreach ($subjects as $s) {
    $sn = (string)($s['name'] ?? '');
    $u = trim((string)($modulesMap[$sn]['fileUrl'] ?? ''));
    if ($u !== '') {
        $linkedCount++;
    }
}
$emptyCount = max(0, $totalSubjects - $linkedCount);
$pctComplete = $totalSubjects > 0 ? (int)round(($linkedCount / $totalSubjects) * 100) : 0;

$cardPalettes = [
    [
        'bar' => 'from-violet-500 via-purple-500 to-fuchsia-500',
        'head' => 'from-violet-50/90 via-purple-50/40 to-white',
        'border' => 'border-violet-200/75 hover:border-violet-400',
        'iconBox' => 'from-violet-500 to-fuchsia-600 shadow-violet-200/80',
        'code' => 'bg-violet-100/80 text-violet-800 border-violet-200',
        'btn' => 'from-violet-600 to-purple-600 hover:from-violet-700 hover:to-purple-700',
        'open' => 'bg-violet-50 text-violet-700 border-violet-200 hover:bg-violet-100',
        'ring' => 'focus:ring-violet-500 focus:border-violet-500',
    ],
    [
        'bar' => 'from-sky-500 via-blue-500 to-indigo-500',
        'head' => 'from-sky-50/90 via-blue-50/40 to-white',
        'border' => 'border-sky-200/75 hover:border-sky-400',
        'iconBox' => 'from-sky-500 to-indigo-600 shadow-sky-200/80',
        'code' => 'bg-sky-100/80 text-sky-800 border-sky-200',
        'btn' => 'from-sky-600 to-blue-600 hover:from-sky-700 hover:to-blue-700',
        'open' => 'bg-sky-50 text-sky-700 border-sky-200 hover:bg-sky-100',
        'ring' => 'focus:ring-sky-500 focus:border-sky-500',
    ],
    [
        'bar' => 'from-emerald-500 via-teal-500 to-cyan-500',
        'head' => 'from-emerald-50/90 via-teal-50/40 to-white',
        'border' => 'border-emerald-200/75 hover:border-emerald-400',
        'iconBox' => 'from-emerald-500 to-teal-600 shadow-emerald-200/80',
        'code' => 'bg-emerald-100/80 text-emerald-800 border-emerald-200',
        'btn' => 'from-emerald-600 to-teal-600 hover:from-emerald-700 hover:to-teal-700',
        'open' => 'bg-emerald-50 text-emerald-700 border-emerald-200 hover:bg-emerald-100',
        'ring' => 'focus:ring-emerald-500 focus:border-emerald-500',
    ],
    [
        'bar' => 'from-amber-400 via-orange-500 to-rose-400',
        'head' => 'from-amber-50/90 via-orange-50/40 to-white',
        'border' => 'border-amber-200/75 hover:border-amber-400',
        'iconBox' => 'from-amber-500 to-orange-600 shadow-amber-200/80',
        'code' => 'bg-amber-100/80 text-amber-800 border-amber-200',
        'btn' => 'from-amber-500 to-orange-600 hover:from-amber-600 hover:to-orange-700',
        'open' => 'bg-amber-50 text-amber-800 border-amber-200 hover:bg-amber-100',
        'ring' => 'focus:ring-amber-500 focus:border-amber-500',
    ],
    [
        'bar' => 'from-rose-500 via-pink-500 to-fuchsia-500',
        'head' => 'from-rose-50/90 via-pink-50/40 to-white',
        'border' => 'border-rose-200/75 hover:border-rose-400',
        'iconBox' => 'from-rose-500 to-pink-600 shadow-rose-200/80',
        'code' => 'bg-rose-100/80 text-rose-800 border-rose-200',
        'btn' => 'from-rose-500 to-pink-600 hover:from-rose-600 hover:to-pink-700',
        'open' => 'bg-rose-50 text-rose-700 border-rose-200 hover:bg-rose-100',
        'ring' => 'focus:ring-rose-500 focus:border-rose-500',
    ],
    [
        'bar' => 'from-cyan-500 via-teal-500 to-indigo-500',
        'head' => 'from-cyan-50/90 via-teal-50/40 to-white',
        'border' => 'border-cyan-200/75 hover:border-cyan-400',
        'iconBox' => 'from-cyan-500 to-indigo-600 shadow-cyan-200/80',
        'code' => 'bg-cyan-100/80 text-cyan-800 border-cyan-200',
        'btn' => 'from-cyan-600 to-indigo-600 hover:from-cyan-700 hover:to-indigo-700',
        'open' => 'bg-cyan-50 text-cyan-700 border-cyan-200 hover:bg-cyan-100',
        'ring' => 'focus:ring-cyan-500 focus:border-cyan-500',
    ],
];
?>
<style>
@keyframes modFadeUp {
  from { opacity: 0; transform: translateY(14px); }
  to { opacity: 1; transform: translateY(0); }
}
@keyframes modGradientShift {
  0%, 100% { background-position: 0% 50%; }
  50% { background-position: 100% 50%; }
}
@keyframes modFloatOrb {
  0%, 100% { transform: translate(0, 0) scale(1); }
  50% { transform: translate(-18px, 14px) scale(1.06); }
}
@keyframes modFloatOrbRev {
  0%, 100% { transform: translate(0, 0) scale(1); }
  50% { transform: translate(16px, -12px) scale(1.05); }
}
@keyframes modShimmerSweep {
  0% { transform: translateX(-120%) skewX(-18deg); }
  100% { transform: translateX(300%) skewX(-18deg); }
}
@keyframes modBarGrow {
  from { transform: scaleX(0); transform-origin: left center; }
  to { transform: scaleX(1); transform-origin: left center; }
}
.mod-fade-up { animation: modFadeUp 0.45s cubic-bezier(0.16, 1, 0.3, 1) both; }
.mod-stagger-1 { animation-delay: 0.06s; }
.mod-stagger-2 { animation-delay: 0.12s; }
.mod-stagger-3 { animation-delay: 0.18s; }
.mod-animated-gradient { background-size: 200% 200%; animation: modGradientShift 12s ease infinite; }
.mod-float-orb { animation: modFloatOrb 9s ease-in-out infinite; }
.mod-float-orb-rev { animation: modFloatOrbRev 11s ease-in-out infinite; }
.mod-shimmer-sweep { animation: modShimmerSweep 7s ease-in-out infinite; }
.mod-bar-grow { animation: modBarGrow 0.8s cubic-bezier(0.16, 1, 0.3, 1) both; }
@media (prefers-reduced-motion: reduce) {
  .mod-fade-up, .mod-animated-gradient, .mod-float-orb, .mod-float-orb-rev, .mod-shimmer-sweep, .mod-bar-grow {
    animation: none !important;
  }
}
</style>

<div class="space-y-6">
  <!-- Hero Banner: Royal Violet – Fuchsia – Indigo Animated Gradient -->
  <section class="mod-fade-up mod-animated-gradient relative overflow-hidden bg-gradient-to-br from-violet-600 via-fuchsia-600 to-indigo-600 text-white rounded-3xl p-6 lg:px-8 lg:py-7 shadow-lg shadow-violet-900/15">
    <div aria-hidden="true" class="mod-float-orb pointer-events-none absolute -right-14 -top-16 w-72 h-72 rounded-full bg-amber-300/25 blur-3xl"></div>
    <div aria-hidden="true" class="mod-float-orb-rev pointer-events-none absolute left-1/3 -bottom-24 w-64 h-64 rounded-full bg-cyan-300/25 blur-3xl"></div>
    <div aria-hidden="true" class="mod-shimmer-sweep pointer-events-none absolute inset-y-0 w-1/2 bg-gradient-to-r from-transparent via-white/10 to-transparent"></div>

    <div class="relative z-10 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-6">
      <div class="space-y-3 max-w-2xl">
        <div class="flex flex-wrap items-center gap-x-2 gap-y-1 text-xs font-semibold text-fuchsia-100">
          <i data-lucide="sparkles" class="w-4 h-4 text-amber-200 shrink-0"></i>
          <span>Perangkat Pembelajaran Digital</span>
          <span class="text-white/40">·</span>
          <span class="font-mono tabular-nums text-white"><?= $totalSubjects ?> mapel</span>
          <span class="text-white/40">·</span>
          <span class="font-mono tabular-nums"><?= $linkedCount ?> tersimpan</span>
          <span class="text-white/40">·</span>
          <span class="font-mono tabular-nums"><?= $pctComplete ?>% lengkap</span>
        </div>

        <div class="flex items-start gap-3.5">
          <div class="hidden sm:flex w-12 h-12 rounded-2xl bg-white/15 backdrop-blur-sm border border-white/25 items-center justify-center shadow-inner shrink-0 mt-0.5">
            <i data-lucide="book-open" class="w-6 h-6 text-white"></i>
          </div>
          <div>
            <h2 class="text-2xl sm:text-3xl font-extrabold tracking-tight leading-tight">
              Modul Ajar &amp; RPP Digital
            </h2>
            <p class="text-sm text-violet-50/95 leading-relaxed mt-1.5">
              Kelola dan lampirkan tautan URL dokumen Modul Ajar (Google Drive, PDF, atau cloud sekolah) secara rapi untuk setiap mata pelajaran.
            </p>
          </div>
        </div>
      </div>

      <!-- Ringkasan Progress Bar di Hero -->
      <div class="w-full lg:w-72 bg-slate-950/20 backdrop-blur-md border border-white/25 rounded-2xl p-4 space-y-2.5 shrink-0">
        <div class="flex items-baseline justify-between gap-2">
          <span class="text-xs font-semibold text-fuchsia-100">Kelengkapan tautan</span>
          <span class="text-2xl font-extrabold font-mono tabular-nums text-white"><?= $pctComplete ?>%</span>
        </div>
        <div class="h-2.5 w-full rounded-full bg-white/20 overflow-hidden">
          <div class="mod-bar-grow h-full rounded-full bg-gradient-to-r from-amber-300 via-emerald-300 to-cyan-300 transition-all duration-500" style="width: <?= $pctComplete ?>%"></div>
        </div>
        <div class="flex items-center justify-between text-[11px] font-medium text-violet-100">
          <span class="font-mono tabular-nums"><?= $linkedCount ?> terlampir</span>
          <span class="font-mono tabular-nums"><?= $emptyCount ?> belum ada</span>
        </div>
      </div>
    </div>
  </section>

  <!-- 4 Jewel KPI Cards -->
  <section class="mod-fade-up mod-stagger-1 grid grid-cols-2 lg:grid-cols-4 gap-3.5">
    <div class="relative overflow-hidden rounded-2xl border border-violet-200/80 bg-gradient-to-br from-violet-50/90 via-white to-purple-50/50 shadow-xs hover:-translate-y-0.5 hover:shadow-md transition-all">
      <div class="h-1.5 w-full bg-gradient-to-r from-violet-500 to-purple-600"></div>
      <div class="p-4 flex items-center gap-3.5">
        <div class="w-11 h-11 rounded-2xl bg-gradient-to-br from-violet-500 to-purple-600 text-white flex items-center justify-center shadow-sm shadow-violet-200 shrink-0">
          <i data-lucide="layers" class="w-5 h-5"></i>
        </div>
        <div class="min-w-0">
          <div class="text-2xl font-extrabold font-mono tabular-nums text-violet-900 leading-none"><?= $totalSubjects ?></div>
          <div class="text-xs font-semibold text-slate-600 mt-1">Total Mata Pelajaran</div>
        </div>
      </div>
    </div>

    <div class="relative overflow-hidden rounded-2xl border border-emerald-200/80 bg-gradient-to-br from-emerald-50/90 via-white to-teal-50/50 shadow-xs hover:-translate-y-0.5 hover:shadow-md transition-all">
      <div class="h-1.5 w-full bg-gradient-to-r from-emerald-500 to-teal-500"></div>
      <div class="p-4 flex items-center gap-3.5">
        <div class="w-11 h-11 rounded-2xl bg-gradient-to-br from-emerald-500 to-teal-600 text-white flex items-center justify-center shadow-sm shadow-emerald-200 shrink-0">
          <i data-lucide="file-check-2" class="w-5 h-5"></i>
        </div>
        <div class="min-w-0">
          <div class="text-2xl font-extrabold font-mono tabular-nums text-emerald-900 leading-none"><?= $linkedCount ?></div>
          <div class="text-xs font-semibold text-slate-600 mt-1">Tautan Tersimpan</div>
        </div>
      </div>
    </div>

    <div class="relative overflow-hidden rounded-2xl border border-amber-200/80 bg-gradient-to-br from-amber-50/90 via-white to-orange-50/50 shadow-xs hover:-translate-y-0.5 hover:shadow-md transition-all">
      <div class="h-1.5 w-full bg-gradient-to-r from-amber-400 to-orange-500"></div>
      <div class="p-4 flex items-center gap-3.5">
        <div class="w-11 h-11 rounded-2xl bg-gradient-to-br from-amber-500 to-orange-500 text-white flex items-center justify-center shadow-sm shadow-amber-200 shrink-0">
          <i data-lucide="clock-3" class="w-5 h-5"></i>
        </div>
        <div class="min-w-0">
          <div class="text-2xl font-extrabold font-mono tabular-nums text-amber-900 leading-none"><?= $emptyCount ?></div>
          <div class="text-xs font-semibold text-slate-600 mt-1">Belum Dilampirkan</div>
        </div>
      </div>
    </div>

    <div class="relative overflow-hidden rounded-2xl border border-fuchsia-200/80 bg-gradient-to-br from-fuchsia-50/90 via-white to-rose-50/50 shadow-xs hover:-translate-y-0.5 hover:shadow-md transition-all">
      <div class="h-1.5 w-full bg-gradient-to-r from-fuchsia-500 via-rose-500 to-indigo-500"></div>
      <div class="p-4 flex items-center gap-3">
        <div class="w-11 h-11 rounded-2xl bg-gradient-to-br from-fuchsia-500 to-rose-500 text-white flex items-center justify-center shadow-sm shadow-fuchsia-200 shrink-0">
          <i data-lucide="link-2" class="w-5 h-5"></i>
        </div>
        <div class="min-w-0 flex-1">
          <div class="text-2xl font-extrabold font-mono tabular-nums text-fuchsia-900 leading-none"><?= $pctComplete ?>%</div>
          <div class="text-xs font-semibold text-slate-600 mt-1">Kelengkapan Modul</div>
        </div>
      </div>
    </div>
  </section>

  <!-- Filter Toolbar Card -->
  <section class="mod-fade-up mod-stagger-2 relative overflow-hidden bg-white border border-violet-100/90 rounded-3xl shadow-sm">
    <div aria-hidden="true" class="h-1.5 w-full bg-gradient-to-r from-violet-500 via-fuchsia-500 to-sky-500"></div>
    <div class="p-4 sm:p-5 flex flex-col lg:flex-row lg:items-center justify-between gap-3.5">
      <div class="flex flex-col sm:flex-row sm:items-center gap-2.5 flex-1">
        <select id="mod-filter-subject" onchange="filterModules()" class="px-3.5 py-2 text-xs font-semibold border border-violet-200 rounded-xl bg-violet-50/35 text-slate-800 focus:bg-white focus:outline-none focus:ring-2 focus:ring-violet-500 focus:border-violet-500">
          <option value="ALL">Semua Mata Pelajaran (<?= $totalSubjects ?>)</option>
          <?php foreach ($subjects as $s): ?>
            <option value="<?= e((string)($s['name'] ?? '')) ?>"><?= e((string)($s['name'] ?? '')) ?></option>
          <?php endforeach; ?>
        </select>

        <div class="inline-flex items-center p-1 rounded-xl bg-slate-100/90 border border-slate-200/80 gap-1 self-start">
          <button type="button" data-mod-status-btn="ALL" onclick="setModStatusFilter('ALL')" class="px-3 py-1.5 rounded-lg text-xs font-bold whitespace-nowrap shrink-0 transition-all cursor-pointer bg-gradient-to-r from-violet-600 to-indigo-600 text-white shadow-xs">Semua</button>
          <button type="button" data-mod-status-btn="LINKED" onclick="setModStatusFilter('LINKED')" class="px-3 py-1.5 rounded-lg text-xs font-bold whitespace-nowrap shrink-0 transition-all cursor-pointer text-slate-600 hover:text-slate-900 hover:bg-white/70">Tersimpan</button>
          <button type="button" data-mod-status-btn="EMPTY" onclick="setModStatusFilter('EMPTY')" class="px-3 py-1.5 rounded-lg text-xs font-bold whitespace-nowrap shrink-0 transition-all cursor-pointer text-slate-600 hover:text-slate-900 hover:bg-white/70">Belum Ada</button>
        </div>
      </div>

      <div class="flex flex-col sm:flex-row sm:items-center gap-3">
        <span class="text-xs font-medium text-slate-500 whitespace-nowrap">
          Menampilkan <strong id="mod-visible-count" class="font-mono tabular-nums text-violet-700"><?= $totalSubjects ?></strong> dari <strong class="font-mono tabular-nums text-slate-800"><?= $totalSubjects ?></strong> mapel
        </span>
        <div class="relative w-full sm:w-64">
          <i data-lucide="search" class="w-4 h-4 text-violet-500 absolute left-3 top-1/2 -translate-y-1/2"></i>
          <input id="mod-search" type="text" oninput="filterModules()" placeholder="Cari mapel, kode, atau guru..." class="w-full pl-9 pr-3.5 py-2 text-xs font-medium border border-violet-200 rounded-xl bg-violet-50/25 focus:bg-white focus:outline-none focus:ring-2 focus:ring-violet-500 focus:border-violet-500">
        </div>
      </div>
    </div>
  </section>

  <!-- Subject Modules Grid -->
  <div id="mod-grid" class="mod-fade-up mod-stagger-3 grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
    <?php foreach ($subjects as $idx => $subj):
      $sName = (string)($subj['name'] ?? '');
      $mod = $modulesMap[$sName] ?? null;
      $fileUrl = trim((string)($mod['fileUrl'] ?? ''));
      $hasSaved = $fileUrl !== '';
      $sHash = md5($sName . '|' . $idx);
      $blob = mb_strtolower($sName . ' ' . ($subj['code'] ?? '') . ' ' . ($subj['teacherName'] ?? ''));
      $pal = $cardPalettes[$idx % count($cardPalettes)];
      $jsName = json_encode($sName, JSON_UNESCAPED_UNICODE | JSON_HEX_APOS | JSON_HEX_TAG | JSON_INVALID_UTF8_SUBSTITUTE);
    ?>
      <div class="mod-card group relative bg-white border <?= e($pal['border']) ?> rounded-2xl overflow-hidden shadow-xs hover:shadow-lg hover:-translate-y-0.5 transition-all duration-200 flex flex-col justify-between"
           data-subject="<?= e($sName) ?>"
           data-status="<?= $hasSaved ? 'LINKED' : 'EMPTY' ?>"
           data-search="<?= e($blob) ?>">
        <div>
          <div class="h-1.5 w-full bg-gradient-to-r <?= e($pal['bar']) ?>"></div>

          <!-- Colored Card Header -->
          <div class="px-4 pt-4 pb-3 bg-gradient-to-br <?= e($pal['head']) ?> border-b border-slate-100/80">
            <div class="flex items-start justify-between gap-2.5">
              <div class="flex items-start gap-3 min-w-0">
                <div class="w-10 h-10 rounded-xl bg-gradient-to-br <?= e($pal['iconBox']) ?> text-white flex items-center justify-center shadow-sm shrink-0 transition-transform duration-200 group-hover:scale-105">
                  <i data-lucide="book-open" class="w-5 h-5"></i>
                </div>
                <div class="min-w-0">
                  <h3 class="text-sm font-extrabold text-slate-900 leading-snug line-clamp-2"><?= e($sName) ?></h3>
                  <p class="text-[11px] text-slate-600 flex items-center gap-1 mt-0.5 truncate">
                    <i data-lucide="user-round" class="w-3 h-3 text-slate-400 shrink-0"></i>
                    <span class="truncate"><?= e((string)($subj['teacherName'] ?? 'Guru Pengampu')) ?></span>
                  </p>
                </div>
              </div>
              <span class="px-2 py-0.5 rounded-lg text-[11px] font-bold font-mono border shrink-0 <?= e($pal['code']) ?>">
                <?= e((string)($subj['code'] ?? 'MP')) ?>
              </span>
            </div>

            <div class="mt-2.5 flex items-center gap-2 text-[11px] font-medium text-slate-600">
              <span class="font-mono tabular-nums">KKTP <strong class="text-slate-900"><?= (int)($subj['kkm'] ?? 75) ?></strong></span>
              <span class="text-slate-300">·</span>
              <span class="font-mono tabular-nums"><strong class="text-slate-900"><?= (int)($subj['hoursPerWeek'] ?? 3) ?></strong> JP / minggu</span>
            </div>
          </div>

          <!-- URL Input Area -->
          <div class="p-4 space-y-2">
            <label for="mod-url-<?= $sHash ?>" class="block text-[11px] font-bold text-slate-700">
              URL Modul Ajar (Google Drive / PDF)
            </label>
            <div class="flex items-center gap-2">
              <input
                type="url"
                id="mod-url-<?= $sHash ?>"
                <?= $role !== 'guru' ? 'disabled' : '' ?>
                value="<?= e($fileUrl) ?>"
                placeholder="https://drive.google.com/..."
                class="w-full px-3 py-2 text-xs font-medium border border-slate-300 rounded-xl bg-slate-50/70 focus:bg-white focus:outline-none focus:ring-2 <?= e($pal['ring']) ?> disabled:opacity-60"
              />
              <?php if ($role === 'guru'): ?>
                <button
                  type="button"
                  onclick='saveModuleUrl(<?= $jsName ?>, "mod-url-<?= $sHash ?>")'
                  class="inline-flex items-center gap-1.5 px-3.5 py-2 text-xs font-bold text-white bg-gradient-to-r <?= e($pal['btn']) ?> rounded-xl shadow-xs whitespace-nowrap shrink-0 transition-all cursor-pointer"
                  title="Simpan Tautan URL"
                >
                  <i data-lucide="save" class="w-3.5 h-3.5"></i>
                  <span>Simpan</span>
                </button>
              <?php endif; ?>
            </div>
            <?php if ($role !== 'guru'): ?>
              <p class="text-[11px] text-slate-400">Hanya guru yang dapat mengubah tautan dokumen.</p>
            <?php endif; ?>
          </div>
        </div>

        <!-- Card Footer -->
        <div class="px-4 py-2.5 border-t border-slate-100 bg-slate-50/75 flex items-center justify-between gap-2 text-xs">
          <div>
            <?php if ($hasSaved): ?>
              <span class="inline-flex items-center gap-1.5 text-emerald-700 font-bold text-[11px]">
                <i data-lucide="check-circle-2" class="w-3.5 h-3.5 text-emerald-600 shrink-0"></i>
                Tersimpan
              </span>
            <?php else: ?>
              <span class="inline-flex items-center gap-1.5 text-amber-700/90 font-semibold text-[11px]">
                <i data-lucide="clock-3" class="w-3.5 h-3.5 text-amber-500 shrink-0"></i>
                Belum ada tautan
              </span>
            <?php endif; ?>
          </div>

          <div class="inline-flex items-center gap-1.5">
            <?php if ($hasSaved): ?>
              <a href="<?= e($fileUrl) ?>" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1 px-2.5 py-1 text-[11px] font-bold border rounded-lg whitespace-nowrap transition-colors <?= e($pal['open']) ?>">
                Buka <i data-lucide="external-link" class="w-3 h-3"></i>
              </a>
            <?php endif; ?>
            <?php if ($role === 'guru' && $hasSaved): ?>
              <span id="mod-del-confirm-<?= $sHash ?>" class="hidden inline-flex items-center gap-1">
                <button
                  type="button"
                  onclick='clearModuleUrl(<?= $jsName ?>, "mod-url-<?= $sHash ?>")'
                  class="px-2 py-1 rounded-lg text-[10px] font-bold bg-rose-600 text-white hover:bg-rose-700 cursor-pointer"
                >
                  Hapus
                </button>
                <button
                  type="button"
                  onclick="toggleModDelete('<?= $sHash ?>', false)"
                  class="px-2 py-1 rounded-lg text-[10px] font-semibold bg-slate-200 text-slate-700 hover:bg-slate-300 cursor-pointer"
                >
                  Batal
                </button>
              </span>
              <button
                type="button"
                id="mod-del-btn-<?= $sHash ?>"
                onclick="toggleModDelete('<?= $sHash ?>', true)"
                class="p-1.5 text-rose-500 bg-rose-50/70 hover:text-rose-700 hover:bg-rose-100 border border-rose-100 rounded-lg transition-colors cursor-pointer"
                title="Hapus Tautan"
              >
                <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
              </button>
            <?php endif; ?>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>

  <div id="mod-empty-state" class="hidden mod-fade-up bg-white border border-violet-100 rounded-3xl p-10 text-center shadow-sm">
    <div class="w-14 h-14 rounded-2xl bg-gradient-to-br from-violet-100 to-fuchsia-100 text-violet-600 mx-auto flex items-center justify-center mb-3 shadow-inner">
      <i data-lucide="file-check-2" class="w-7 h-7"></i>
    </div>
    <h3 class="text-sm font-extrabold text-slate-900">Tidak Ada Mata Pelajaran</h3>
    <p class="text-xs text-slate-500 max-w-sm mx-auto mt-1">
      Belum ada mata pelajaran yang terdaftar atau sesuai dengan filter dan kata kunci pencarian Anda.
    </p>
  </div>
</div>

<script>
let modStatusFilter = 'ALL';

function setModStatusFilter(status) {
  modStatusFilter = status;
  const activeStyles = {
    ALL: 'bg-gradient-to-r from-violet-600 to-indigo-600 text-white shadow-xs',
    LINKED: 'bg-gradient-to-r from-emerald-500 to-teal-600 text-white shadow-xs',
    EMPTY: 'bg-gradient-to-r from-amber-500 to-orange-500 text-white shadow-xs',
  };
  document.querySelectorAll('[data-mod-status-btn]').forEach((btn) => {
    const key = btn.getAttribute('data-mod-status-btn');
    const isAct = key === status;
    btn.className = 'px-3 py-1.5 rounded-lg text-xs font-bold whitespace-nowrap shrink-0 transition-all cursor-pointer ' +
      (isAct ? (activeStyles[key] || activeStyles.ALL) : 'text-slate-600 hover:text-slate-900 hover:bg-white/70');
  });
  filterModules();
}

function filterModules() {
  const subjFilter = document.getElementById('mod-filter-subject').value;
  const q = (document.getElementById('mod-search').value || '').trim().toLowerCase();
  let visible = 0;

  document.querySelectorAll('#mod-grid .mod-card').forEach((card) => {
    const subjName = card.dataset.subject || '';
    const status = card.dataset.status || 'EMPTY';
    const blob = card.dataset.search || '';
    const matchSubj = subjFilter === 'ALL' || subjName === subjFilter;
    const matchStatus = modStatusFilter === 'ALL' || status === modStatusFilter;
    const matchQ = !q || blob.includes(q);
    const show = matchSubj && matchStatus && matchQ;
    card.classList.toggle('hidden', !show);
    if (show) visible++;
  });

  const countEl = document.getElementById('mod-visible-count');
  if (countEl) countEl.textContent = String(visible);

  const emptyState = document.getElementById('mod-empty-state');
  if (emptyState) {
    emptyState.classList.toggle('hidden', visible > 0);
  }
}

function toggleModDelete(hash, show) {
  const box = document.getElementById('mod-del-confirm-' + hash);
  const btn = document.getElementById('mod-del-btn-' + hash);
  if (box) box.classList.toggle('hidden', !show);
  if (btn) btn.classList.toggle('hidden', show);
}

async function saveModuleUrl(subjectName, inputId) {
  const inputEl = document.getElementById(inputId);
  if (!inputEl) return;
  const fileUrl = inputEl.value.trim();
  try {
    await SKSD.post('teaching_modules_save_url', { subject: subjectName, fileUrl });
    SKSD.toast(`Tautan modul ajar untuk ${subjectName} berhasil disimpan.`, 'success');
    setTimeout(() => SKSD.reloadWithMenu('modul-ajar'), 350);
  } catch (err) {
    SKSD.toast(err.message || 'Gagal menyimpan tautan modul ajar.', 'error');
  }
}

async function clearModuleUrl(subjectName, inputId) {
  const inputEl = document.getElementById(inputId);
  if (inputEl) inputEl.value = '';
  try {
    await SKSD.post('teaching_modules_save_url', { subject: subjectName, fileUrl: '' });
    SKSD.toast(`Tautan modul ajar untuk ${subjectName} dihapus.`, 'info');
    setTimeout(() => SKSD.reloadWithMenu('modul-ajar'), 350);
  } catch (err) {
    SKSD.toast(err.message || 'Gagal menghapus tautan.', 'error');
  }
}

document.addEventListener('DOMContentLoaded', () => {
  filterModules();
});
</script>
