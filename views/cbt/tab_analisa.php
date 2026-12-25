<?php
declare(strict_types=1);

$kelasList = $cbtAdminData['kelas'] ?? [];
$ujianList = $cbtAdminData['ujian'] ?? [];
$pkAll = $cbtAdminData['paketsoal'] ?? [];

$filterCtx = cbtBuildFilterContext($kelasList, $_GET['tingkat'] ?? null, $_GET['kelas'] ?? null);
$activeKelas = (string)$filterCtx['activeKelas'];
$activeKelasUpper = strtoupper($activeKelas);

$pkOpts = array_values(array_filter($pkAll, static function (array $p) use ($activeKelasUpper, $ujianList): bool {
    if ($activeKelasUpper === '') {
        return true;
    }
    $pList = cbtParseTargetKelas($p['XKodeKelas'] ?? '');
    if (in_array('ALL', $pList, true)) {
        return true;
    }
    foreach ($pList as $c) {
        if (strtoupper($c) === $activeKelasUpper) {
            return true;
        }
    }
    $kodeSoal = (string)($p['XKodeSoal'] ?? '');
    foreach ($ujianList as $u) {
        if ((string)($u['XKodeSoal'] ?? '') !== $kodeSoal) {
            continue;
        }
        $kList = cbtParseTargetKelas($u['XKodeKelas'] ?? '');
        if (count($kList) === 0 || in_array('ALL', $kList, true)) {
            return true;
        }
        foreach ($kList as $c) {
            if (strtoupper($c) === $activeKelasUpper) {
                return true;
            }
        }
    }
    return false;
}));

$reqPaket = trim((string)($_GET['kodeSoal'] ?? ''));
$activePaket = '';
foreach ($pkOpts as $p) {
    if ((string)($p['XKodeSoal'] ?? '') === $reqPaket) {
        $activePaket = $reqPaket;
        break;
    }
}
if ($activePaket === '' && isset($pkOpts[0])) {
    $activePaket = (string)($pkOpts[0]['XKodeSoal'] ?? '');
}

$analysisRows = $activePaket !== ''
    ? cbtBuildAnalisaRows($cbtDb, $activePaket, $activeKelas)
    : [];

$totalButir = count($analysisRows);
$mudahCount = 0;
$sedangCount = 0;
$sukarCount = 0;
$sumP = 0.0;

$preparedRows = [];
foreach ($analysisRows as $r) {
    $cat = (string)($r['kategoriOtomatis'] ?? '');
    $catLower = strtolower($cat);
    $catKey = str_contains($catLower, 'mudah')
        ? 'mudah'
        : (str_contains($catLower, 'sukar') ? 'sukar' : 'sedang');
    if ($catKey === 'mudah') {
        $mudahCount++;
    } elseif ($catKey === 'sukar') {
        $sukarCount++;
    } else {
        $sedangCount++;
    }
    $indeksP = (float)($r['tingkatKesukaran'] ?? 0);
    $sumP += $indeksP;
    $pct = min(100, max(0, (int)round($indeksP * 100)));
    $isPg = (int)($r['XJenisSoal'] ?? 1) === 1;
    $tanya = (string)($r['XTanya'] ?? '');
    $kunci = $isPg ? (string)($r['XKunciJawaban'] ?? '') : '';
    $nomer = (string)($r['XNomerSoal'] ?? '');
    $searchBlob = mb_strtolower($nomer . ' ' . $tanya . ' ' . $kunci . ' ' . $cat);

    $preparedRows[] = [
        'nomer' => $nomer,
        'isPg' => $isPg,
        'tanya' => $tanya,
        'kunci' => $kunci,
        'totalRespon' => (int)($r['totalRespon'] ?? 0),
        'benar' => (int)($r['benar'] ?? 0),
        'salah' => (int)($r['salah'] ?? 0),
        'kosong' => (int)($r['kosong'] ?? 0),
        'indeksP' => (string)($r['tingkatKesukaran'] ?? 0),
        'pct' => $pct,
        'cat' => $cat,
        'catKey' => $catKey,
        'search' => $searchBlob,
    ];
}

$avgP = $totalButir > 0 ? number_format($sumP / $totalButir, 2, '.', '') : '0.00';
$mudahPct = $totalButir > 0 ? (int)round(($mudahCount / $totalButir) * 100) : 0;
$sukarPct = $totalButir > 0 ? (int)round(($sukarCount / $totalButir) * 100) : 0;
$sedangPct = $totalButir > 0 ? max(0, 100 - $mudahPct - $sukarPct) : 0;

$emptyMsg = $activePaket === ''
    ? 'Belum ada data analisa untuk kelas ini.'
    : 'Belum ada data analisa untuk paket soal ini.';
?>
<div class="space-y-4">
  <!-- Hero Banner: Teal – Sky – Violet Animated Gradient -->
  <div class="no-print relative overflow-hidden rounded-3xl bg-gradient-to-br from-teal-600 via-sky-600 to-violet-600 cbt-animated-gradient text-white px-5 py-5 md:px-6 md:py-6 shadow-lg shadow-sky-900/15 cbt-fade-up">
    <div aria-hidden="true" class="pointer-events-none absolute -top-16 -right-10 w-64 h-64 rounded-full bg-amber-300/20 blur-3xl cbt-float-orb"></div>
    <div aria-hidden="true" class="pointer-events-none absolute -bottom-20 left-1/4 w-56 h-56 rounded-full bg-emerald-300/25 blur-3xl cbt-float-orb-reverse"></div>
    <div aria-hidden="true" class="pointer-events-none absolute inset-y-0 left-0 w-1/3 bg-gradient-to-r from-transparent via-white/10 to-transparent -skew-x-12 cbt-shimmer-sweep"></div>

    <div class="relative flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
      <div class="flex items-start gap-3.5 min-w-0 max-w-2xl">
        <div class="w-11 h-11 rounded-2xl bg-white/18 border border-white/30 backdrop-blur-xs flex items-center justify-center shrink-0 mt-0.5 shadow-inner">
          <i data-lucide="bar-chart-3" class="w-5 h-5 text-white"></i>
        </div>
        <div class="min-w-0 space-y-1">
          <div class="flex flex-wrap items-center gap-x-2 gap-y-0.5 text-xs font-semibold text-cyan-100">
            <span>Evaluasi Ujian CBT</span>
            <span aria-hidden="true" class="text-white/40">·</span>
            <span class="font-mono tabular-nums text-white"><?= $totalButir ?> butir soal</span>
            <?php if ($activePaket !== ''): ?>
              <span aria-hidden="true" class="text-white/40">·</span>
              <span class="font-mono text-white"><?= e($activePaket) ?></span>
            <?php endif; ?>
            <?php if ($activeKelas !== ''): ?>
              <span aria-hidden="true" class="text-white/40">·</span>
              <span>Kelas <?= e($activeKelas) ?></span>
            <?php endif; ?>
          </div>
          <h2 class="text-xl md:text-2xl font-extrabold tracking-tight text-white">
            Analisa Butir Soal
          </h2>
          <p class="text-xs text-sky-50/95 leading-relaxed">
            Evaluasi tingkat kesukaran (Indeks P) dan sebaran jawaban benar, salah, serta kosong tiap butir soal.
          </p>
        </div>
      </div>

      <div class="w-full lg:w-64 bg-slate-950/20 backdrop-blur-md border border-white/25 rounded-2xl p-3.5 space-y-2 shrink-0">
        <div class="flex items-baseline justify-between gap-2">
          <span class="text-xs font-semibold text-cyan-100">Rata-rata Indeks P</span>
          <span class="text-2xl font-extrabold font-mono tabular-nums text-white"><?= e($avgP) ?></span>
        </div>
        <div class="h-2 w-full rounded-full bg-white/20 overflow-hidden flex">
          <?php if ($mudahPct > 0): ?><div class="h-full bg-emerald-300" style="width: <?= $mudahPct ?>%"></div><?php endif; ?>
          <?php if ($sedangPct > 0): ?><div class="h-full bg-sky-300" style="width: <?= $sedangPct ?>%"></div><?php endif; ?>
          <?php if ($sukarPct > 0): ?><div class="h-full bg-rose-300" style="width: <?= $sukarPct ?>%"></div><?php endif; ?>
        </div>
        <div class="flex items-center justify-between text-[11px] font-mono tabular-nums text-cyan-50/90">
          <span>Mudah <?= $mudahPct ?>%</span>
          <span>Sedang <?= $sedangPct ?>%</span>
          <span>Sukar <?= $sukarPct ?>%</span>
        </div>
      </div>
    </div>
  </div>

  <!-- 4 Jewel KPI Cards -->
  <div class="cbt-fade-up cbt-stagger-1 grid grid-cols-2 lg:grid-cols-4 gap-3.5">
    <div class="relative overflow-hidden rounded-2xl border border-indigo-200/80 bg-gradient-to-br from-indigo-50/90 via-white to-violet-50/50 shadow-xs hover:-translate-y-0.5 hover:shadow-md transition-all">
      <div class="h-1.5 w-full bg-gradient-to-r from-indigo-500 to-violet-600"></div>
      <div class="p-4 flex items-center gap-3.5">
        <div class="w-11 h-11 rounded-2xl bg-gradient-to-br from-indigo-500 to-violet-600 text-white flex items-center justify-center shadow-sm shadow-indigo-200 shrink-0">
          <i data-lucide="bar-chart-3" class="w-5 h-5"></i>
        </div>
        <div class="min-w-0">
          <div class="text-2xl font-extrabold font-mono tabular-nums text-indigo-900 leading-none"><?= $totalButir ?></div>
          <div class="text-xs font-semibold text-slate-600 mt-1">Total Butir Soal</div>
        </div>
      </div>
    </div>

    <div class="relative overflow-hidden rounded-2xl border border-emerald-200/80 bg-gradient-to-br from-emerald-50/90 via-white to-teal-50/50 shadow-xs hover:-translate-y-0.5 hover:shadow-md transition-all">
      <div class="h-1.5 w-full bg-gradient-to-r from-emerald-500 to-teal-500"></div>
      <div class="p-4 flex items-center gap-3.5">
        <div class="w-11 h-11 rounded-2xl bg-gradient-to-br from-emerald-500 to-teal-600 text-white flex items-center justify-center shadow-sm shadow-emerald-200 shrink-0">
          <i data-lucide="check-circle-2" class="w-5 h-5"></i>
        </div>
        <div class="min-w-0">
          <div class="text-2xl font-extrabold font-mono tabular-nums text-emerald-900 leading-none"><?= $mudahCount ?></div>
          <div class="text-xs font-semibold text-slate-600 mt-1">Kategori Mudah</div>
        </div>
      </div>
    </div>

    <div class="relative overflow-hidden rounded-2xl border border-sky-200/80 bg-gradient-to-br from-sky-50/90 via-white to-blue-50/50 shadow-xs hover:-translate-y-0.5 hover:shadow-md transition-all">
      <div class="h-1.5 w-full bg-gradient-to-r from-sky-500 to-blue-600"></div>
      <div class="p-4 flex items-center gap-3.5">
        <div class="w-11 h-11 rounded-2xl bg-gradient-to-br from-sky-500 to-blue-600 text-white flex items-center justify-center shadow-sm shadow-sky-200 shrink-0">
          <i data-lucide="target" class="w-5 h-5"></i>
        </div>
        <div class="min-w-0">
          <div class="text-2xl font-extrabold font-mono tabular-nums text-sky-900 leading-none"><?= $sedangCount ?></div>
          <div class="text-xs font-semibold text-slate-600 mt-1">Kategori Sedang</div>
        </div>
      </div>
    </div>

    <div class="relative overflow-hidden rounded-2xl border border-rose-200/80 bg-gradient-to-br from-rose-50/90 via-white to-orange-50/50 shadow-xs hover:-translate-y-0.5 hover:shadow-md transition-all">
      <div class="h-1.5 w-full bg-gradient-to-r from-rose-500 to-orange-500"></div>
      <div class="p-4 flex items-center gap-3.5">
        <div class="w-11 h-11 rounded-2xl bg-gradient-to-br from-rose-500 to-orange-500 text-white flex items-center justify-center shadow-sm shadow-rose-200 shrink-0">
          <i data-lucide="trending-up" class="w-5 h-5"></i>
        </div>
        <div class="min-w-0">
          <div class="text-2xl font-extrabold font-mono tabular-nums text-rose-900 leading-none"><?= $sukarCount ?></div>
          <div class="text-xs font-semibold text-slate-600 mt-1">Kategori Sukar</div>
        </div>
      </div>
    </div>
  </div>

  <!-- Filter & Difficulty Distribution Card -->
  <div class="cbt-fade-up cbt-stagger-2 relative overflow-hidden bg-white border border-sky-100/90 rounded-3xl shadow-sm">
    <div aria-hidden="true" class="h-1.5 w-full bg-gradient-to-r from-teal-500 via-sky-500 to-violet-500"></div>
    <div class="p-4 sm:p-5 space-y-3.5">
      <div class="flex flex-col xl:flex-row xl:items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-2.5">
          <?= cbtRenderTingkatKelasControls($filterCtx, 'Tingkat') ?>

          <div class="flex items-center gap-2">
            <label for="cbtFilterPaket" class="text-xs font-bold text-slate-700">Paket Soal</label>
            <select id="cbtFilterPaket" class="bg-sky-50/40 focus:bg-white border border-sky-200 focus:border-teal-500 focus:ring-2 focus:ring-teal-100 rounded-xl px-3 py-2 text-xs font-semibold text-slate-800 outline-none transition-all max-w-[260px]">
              <?php if (count($pkOpts) === 0): ?>
                <option value="">Belum ada paket soal untuk kelas ini</option>
              <?php else: ?>
                <?php foreach ($pkOpts as $p):
                  $pKode = (string)($p['XKodeSoal'] ?? '');
                  $pNama = (string)($p['XPaketSoal'] ?? '');
                ?>
                  <option value="<?= e($pKode) ?>"<?= $pKode === $activePaket ? ' selected' : '' ?>>
                    <?= e($pKode . ($pNama !== '' ? ' - ' . $pNama : '')) ?>
                  </option>
                <?php endforeach; ?>
              <?php endif; ?>
            </select>
          </div>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
          <div class="inline-flex flex-wrap items-center p-1 rounded-xl bg-slate-100/90 border border-slate-200/80 gap-1">
            <button type="button" data-an-cat="ALL" class="px-3 py-1.5 rounded-lg text-xs font-bold whitespace-nowrap shrink-0 transition-all cursor-pointer bg-gradient-to-r from-teal-600 to-sky-600 text-white shadow-xs">Semua</button>
            <button type="button" data-an-cat="mudah" class="px-3 py-1.5 rounded-lg text-xs font-bold whitespace-nowrap shrink-0 transition-all cursor-pointer text-slate-600 hover:text-slate-900 hover:bg-white/70">Mudah</button>
            <button type="button" data-an-cat="sedang" class="px-3 py-1.5 rounded-lg text-xs font-bold whitespace-nowrap shrink-0 transition-all cursor-pointer text-slate-600 hover:text-slate-900 hover:bg-white/70">Sedang</button>
            <button type="button" data-an-cat="sukar" class="px-3 py-1.5 rounded-lg text-xs font-bold whitespace-nowrap shrink-0 transition-all cursor-pointer text-slate-600 hover:text-slate-900 hover:bg-white/70">Sukar</button>
          </div>

          <div class="relative w-full sm:w-56">
            <i data-lucide="search" class="w-4 h-4 text-teal-500 absolute left-3 top-1/2 -translate-y-1/2"></i>
            <input id="cbtAnalisaSearch" type="text" placeholder="Cari soal atau kunci..." class="w-full pl-9 pr-3 py-2 text-xs font-medium border border-sky-200 rounded-xl bg-sky-50/25 focus:bg-white focus:outline-none focus:ring-2 focus:ring-teal-500 focus:border-teal-500">
          </div>
        </div>
      </div>

      <?php if ($totalButir > 0): ?>
        <div class="space-y-1.5 pt-1">
          <div class="h-2.5 w-full rounded-full bg-slate-100 overflow-hidden flex">
            <?php if ($mudahPct > 0): ?><div class="cbt-bar-grow h-full bg-gradient-to-r from-emerald-500 to-teal-500" style="width: <?= $mudahPct ?>%"></div><?php endif; ?>
            <?php if ($sedangPct > 0): ?><div class="cbt-bar-grow h-full bg-gradient-to-r from-sky-500 to-blue-500" style="width: <?= $sedangPct ?>%"></div><?php endif; ?>
            <?php if ($sukarPct > 0): ?><div class="cbt-bar-grow h-full bg-gradient-to-r from-rose-500 to-orange-500" style="width: <?= $sukarPct ?>%"></div><?php endif; ?>
          </div>
          <div class="flex flex-wrap items-center justify-between gap-2 text-[11px] font-medium text-slate-600">
            <span class="inline-flex flex-wrap items-center gap-x-3 gap-y-1">
              <span class="inline-flex items-center gap-1.5">
                <span class="w-2.5 h-2.5 rounded-full bg-emerald-500"></span>
                Mudah <strong class="font-mono tabular-nums text-emerald-700"><?= $mudahCount ?> (<?= $mudahPct ?>%)</strong>
              </span>
              <span class="inline-flex items-center gap-1.5">
                <span class="w-2.5 h-2.5 rounded-full bg-sky-500"></span>
                Sedang <strong class="font-mono tabular-nums text-sky-700"><?= $sedangCount ?> (<?= $sedangPct ?>%)</strong>
              </span>
              <span class="inline-flex items-center gap-1.5">
                <span class="w-2.5 h-2.5 rounded-full bg-rose-500"></span>
                Sukar <strong class="font-mono tabular-nums text-rose-700"><?= $sukarCount ?> (<?= $sukarPct ?>%)</strong>
              </span>
            </span>
            <span class="font-mono tabular-nums text-slate-500">
              Menampilkan <strong id="cbtAnalisaVisibleCount" class="text-teal-700"><?= $totalButir ?></strong> / <?= $totalButir ?> butir
            </span>
          </div>
        </div>
      <?php endif; ?>
    </div>
  </div>

  <!-- Colorful Table Card -->
  <div class="cbt-fade-up cbt-stagger-3 relative overflow-hidden bg-white border border-sky-100/90 rounded-3xl shadow-sm">
    <div aria-hidden="true" class="h-1.5 w-full bg-gradient-to-r from-violet-500 via-sky-500 to-teal-500"></div>
    <div class="p-4 sm:p-5">
      <div class="overflow-x-auto border border-sky-100 rounded-2xl bg-white">
        <table class="w-full text-sm text-left border-collapse">
          <thead>
            <tr class="bg-gradient-to-r from-teal-600 via-sky-600 to-indigo-600 text-white text-xs font-bold">
              <th class="px-3.5 py-3 text-center w-14 whitespace-nowrap">No</th>
              <th class="px-3 py-3 whitespace-nowrap">Jenis</th>
              <th class="px-4 py-3 whitespace-nowrap">Ringkasan Soal</th>
              <th class="px-3 py-3 text-center whitespace-nowrap">Kunci</th>
              <th class="px-3 py-3 text-right whitespace-nowrap">Respon</th>
              <th class="px-3 py-3 text-right whitespace-nowrap">Benar</th>
              <th class="px-3 py-3 text-right whitespace-nowrap">Salah</th>
              <th class="px-3 py-3 text-right whitespace-nowrap">Kosong</th>
              <th class="px-3 py-3 text-right whitespace-nowrap">Indeks P</th>
              <th class="px-4 py-3 whitespace-nowrap">Kategori</th>
            </tr>
          </thead>
          <tbody id="cbtAnalisaTableBody" class="divide-y divide-slate-100 text-xs">
            <?php if (count($preparedRows) === 0): ?>
              <tr>
                <td colspan="10" class="px-4 py-12 text-center text-sm text-slate-500">
                  <?= e($emptyMsg) ?>
                </td>
              </tr>
            <?php else: ?>
              <?php foreach ($preparedRows as $r):
                $catKey = $r['catKey'];
                $rowCls = $catKey === 'mudah'
                    ? 'hover:bg-emerald-50/60 transition-colors even:bg-emerald-50/15'
                    : ($catKey === 'sukar'
                        ? 'hover:bg-rose-50/60 transition-colors even:bg-rose-50/15'
                        : 'hover:bg-sky-50/60 transition-colors even:bg-sky-50/15');
                $barCls = $catKey === 'mudah'
                    ? 'from-emerald-500 to-teal-500'
                    : ($catKey === 'sukar'
                        ? 'from-rose-500 to-orange-500'
                        : 'from-sky-500 to-blue-600');
                $badgeCls = $catKey === 'mudah'
                    ? 'bg-gradient-to-r from-emerald-50 to-teal-50 text-emerald-800 border-emerald-200'
                    : ($catKey === 'sukar'
                        ? 'bg-gradient-to-r from-rose-50 to-orange-50 text-rose-800 border-rose-200'
                        : 'bg-gradient-to-r from-sky-50 to-blue-50 text-sky-800 border-sky-200');
              ?>
                <tr class="cbt-an-row <?= $rowCls ?>" data-cat="<?= e($catKey) ?>" data-search="<?= e($r['search']) ?>">
                  <td class="px-3.5 py-3 text-center">
                    <span class="inline-flex items-center justify-center w-7 h-7 rounded-lg bg-indigo-50 text-indigo-800 font-mono font-extrabold tabular-nums border border-indigo-100">
                      <?= e($r['nomer']) ?>
                    </span>
                  </td>
                  <td class="px-3 py-3 whitespace-nowrap">
                    <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-bold border <?= $r['isPg'] ? 'bg-indigo-50 text-indigo-700 border-indigo-200' : 'bg-violet-50 text-violet-700 border-violet-200' ?>">
                      <?= $r['isPg'] ? 'PG' : 'Esai' ?>
                    </span>
                  </td>
                  <td class="px-4 py-3 min-w-[260px] max-w-xl text-slate-900 font-medium align-top">
                    <div class="leading-relaxed whitespace-pre-wrap break-words overflow-x-auto"><?= cbtRenderMathSpan($r['tanya']) ?></div>
                  </td>
                  <td class="px-3 py-3 text-center whitespace-nowrap">
                    <?php if ($r['isPg']): ?>
                      <span class="inline-flex items-center justify-center min-w-[26px] px-1.5 py-0.5 rounded-md bg-amber-100/80 border border-amber-200 font-mono text-[11px] font-extrabold text-amber-900">
                        <?= e($r['kunci']) ?>
                      </span>
                    <?php else: ?>
                      <span class="text-slate-400">-</span>
                    <?php endif; ?>
                  </td>
                  <td class="px-3 py-3 text-right font-mono font-semibold text-slate-700 tabular-nums"><?= (int)$r['totalRespon'] ?></td>
                  <td class="px-3 py-3 text-right font-mono font-extrabold text-emerald-700 tabular-nums"><?= (int)$r['benar'] ?></td>
                  <td class="px-3 py-3 text-right font-mono font-extrabold text-rose-600 tabular-nums"><?= (int)$r['salah'] ?></td>
                  <td class="px-3 py-3 text-right font-mono text-slate-500 tabular-nums"><?= (int)$r['kosong'] ?></td>
                  <td class="px-3 py-3 text-right whitespace-nowrap">
                    <div class="inline-flex items-center gap-2">
                      <span class="w-14 h-2 rounded-full bg-slate-200/80 overflow-hidden">
                        <span class="block h-full bg-gradient-to-r <?= $barCls ?> rounded-full" style="width: <?= (int)$r['pct'] ?>%"></span>
                      </span>
                      <span class="font-mono font-bold text-slate-800 tabular-nums w-9 text-right"><?= e($r['indeksP']) ?></span>
                    </div>
                  </td>
                  <td class="px-4 py-3 whitespace-nowrap">
                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-[11px] font-bold border <?= $badgeCls ?>">
                      <?= e($r['cat']) ?>
                    </span>
                  </td>
                </tr>
              <?php endforeach; ?>
              <tr id="cbtAnEmptyFilterRow" class="hidden">
                <td colspan="10" class="px-4 py-10 text-center text-sm text-slate-500">
                  Belum ada data analisa yang sesuai untuk filter ini.
                </td>
              </tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<script>
(function () {
  const C = window.CBT_APP;
  let activeCat = 'ALL';
  C.bindTingkatKelasNav({
    beforeNavigate: function (url) {
      url.searchParams.delete('kodeSoal');
    }
  });

  const selP = document.getElementById('cbtFilterPaket');
  if (selP) {
    selP.onchange = function () {
      const url = new URL(window.location.href);
      if (selP.value) url.searchParams.set('kodeSoal', selP.value);
      else url.searchParams.delete('kodeSoal');
      window.location.href = url.toString();
    };
  }

  function applyAnalisaFilters() {
    const searchEl = document.getElementById('cbtAnalisaSearch');
    const q = searchEl ? String(searchEl.value || '').trim().toLowerCase() : '';
    let visible = 0;
    document.querySelectorAll('#cbtAnalisaTableBody .cbt-an-row').forEach(function (row) {
      const cat = row.dataset.cat || '';
      const blob = row.dataset.search || '';
      const matchCat = activeCat === 'ALL' || cat === activeCat;
      const matchQ = !q || blob.indexOf(q) !== -1;
      const show = matchCat && matchQ;
      row.classList.toggle('hidden', !show);
      if (show) visible++;
    });
    const cntEl = document.getElementById('cbtAnalisaVisibleCount');
    if (cntEl) cntEl.textContent = String(visible);
    const emptyRow = document.getElementById('cbtAnEmptyFilterRow');
    if (emptyRow) emptyRow.classList.toggle('hidden', visible > 0);
  }

  const activeStyles = {
    ALL: 'bg-gradient-to-r from-teal-600 to-sky-600 text-white shadow-xs',
    mudah: 'bg-gradient-to-r from-emerald-500 to-teal-600 text-white shadow-xs',
    sedang: 'bg-gradient-to-r from-sky-500 to-blue-600 text-white shadow-xs',
    sukar: 'bg-gradient-to-r from-rose-500 to-orange-500 text-white shadow-xs',
  };

  document.querySelectorAll('[data-an-cat]').forEach(function (btn) {
    btn.onclick = function () {
      activeCat = btn.getAttribute('data-an-cat') || 'ALL';
      document.querySelectorAll('[data-an-cat]').forEach(function (b) {
        const k = b.getAttribute('data-an-cat') || 'ALL';
        const isAct = k === activeCat;
        b.className = 'px-3 py-1.5 rounded-lg text-xs font-bold whitespace-nowrap shrink-0 transition-all cursor-pointer ' +
          (isAct ? (activeStyles[k] || activeStyles.ALL) : 'text-slate-600 hover:text-slate-900 hover:bg-white/70');
      });
      applyAnalisaFilters();
    };
  });

  const searchInput = document.getElementById('cbtAnalisaSearch');
  if (searchInput) {
    searchInput.addEventListener('input', applyAnalisaFilters);
  }
  if (C && typeof C.upgradePhpMathBlocks === 'function') {
    C.upgradePhpMathBlocks(document);
  }
})();
</script>
