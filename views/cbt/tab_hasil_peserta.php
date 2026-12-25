<?php
declare(strict_types=1);

$kelasList = $cbtAdminData['kelas'] ?? [];
$mapelList = $cbtAdminData['mapel'] ?? [];
$allNilai = $cbtAdminData['nilai'] ?? [];

$filterCtx = cbtBuildFilterContext($kelasList, $_GET['tingkat'] ?? null, $_GET['kelas'] ?? null);
$activeKelas = (string)$filterCtx['activeKelas'];

$filteredNilai = $activeKelas !== ''
    ? array_values(array_filter($allNilai, static fn(array $n): bool => (string)($n['XKodeKelas'] ?? '') === $activeKelas))
    : [];

$mapelByKode = [];
foreach ($mapelList as $m) {
    $mapelByKode[(string)($m['XKodeMapel'] ?? '')] = $m;
}

$totalHasil = count($filteredNilai);
$tuntasCount = 0;
$remedialCount = 0;
$sumNilai = 0.0;
$preparedRows = [];

foreach ($filteredNilai as $idx => $n) {
    $urut = (int)($n['Urut'] ?? 0);
    $mpKode = (string)($n['XKodeMapel'] ?? '');
    $mObj = $mapelByKode[$mpKode] ?? null;
    $mapelName = trim((string)($n['XNamaMapel'] ?? '')) ?: (trim((string)($mObj['XNamaMapel'] ?? '')) ?: ($mpKode !== '' ? $mpKode : '-'));
    $kkm = (float)($n['XKKM'] ?? ($mObj['XKKM'] ?? 75));
    $totalNilai = (float)($n['XTotalNilai'] ?? 0);
    $tuntas = $totalNilai >= $kkm;
    $sumNilai += $totalNilai;
    if ($tuntas) {
        $tuntasCount++;
    } else {
        $remedialCount++;
    }
    $nomerUjian = (string)($n['XNomerUjian'] ?? '');
    $namaSiswa = trim((string)($n['XNamaSiswa'] ?? '')) ?: $nomerUjian;
    $kodeSoal = (string)($n['XKodeSoal'] ?? '-');
    $scorePct = min(100, max(0, (int)round($totalNilai)));
    $searchBlob = mb_strtolower($nomerUjian . ' ' . $namaSiswa . ' ' . $mapelName . ' ' . $kodeSoal);

    $preparedRows[] = [
        'idx' => $idx + 1,
        'urut' => $urut,
        'nomerUjian' => $nomerUjian,
        'namaSiswa' => $namaSiswa,
        'kelas' => (string)($n['XKodeKelas'] ?? '-'),
        'mapelName' => $mapelName,
        'kodeSoal' => $kodeSoal !== '' ? $kodeSoal : '-',
        'token' => (string)($n['XTokenUjian'] ?? ''),
        'benar' => (string)($n['XBenar'] ?? 0),
        'salah' => (string)($n['XSalah'] ?? 0),
        'pg' => (string)($n['XNilai'] ?? 0),
        'esai' => (string)($n['XEsai'] ?? 0),
        'total' => (string)($n['XTotalNilai'] ?? 0),
        'scorePct' => $scorePct,
        'tuntas' => $tuntas,
        'search' => $searchBlob,
    ];
}

$avgNilai = $totalHasil > 0 ? number_format($sumNilai / $totalHasil, 1, '.', '') : '0.0';
$tuntasPct = $totalHasil > 0 ? (int)round(($tuntasCount / $totalHasil) * 100) : 0;
$remedialPct = $totalHasil > 0 ? max(0, 100 - $tuntasPct) : 0;
?>
<div class="space-y-4">
  <!-- Hero Banner: Emerald – Teal – Indigo Animated Gradient -->
  <div class="no-print relative overflow-hidden rounded-3xl bg-gradient-to-br from-emerald-600 via-teal-600 to-indigo-600 cbt-animated-gradient text-white px-5 py-5 md:px-6 md:py-6 shadow-lg shadow-emerald-900/15 cbt-fade-up">
    <div aria-hidden="true" class="pointer-events-none absolute -top-16 -right-10 w-64 h-64 rounded-full bg-amber-300/25 blur-3xl cbt-float-orb"></div>
    <div aria-hidden="true" class="pointer-events-none absolute -bottom-20 left-1/4 w-56 h-56 rounded-full bg-cyan-300/25 blur-3xl cbt-float-orb-reverse"></div>
    <div aria-hidden="true" class="pointer-events-none absolute inset-y-0 left-0 w-1/3 bg-gradient-to-r from-transparent via-white/10 to-transparent -skew-x-12 cbt-shimmer-sweep"></div>

    <div class="relative flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
      <div class="flex items-start gap-3.5 min-w-0 max-w-2xl">
        <div class="w-11 h-11 rounded-2xl bg-white/18 border border-white/30 backdrop-blur-xs flex items-center justify-center shrink-0 mt-0.5 shadow-inner">
          <i data-lucide="award" class="w-5 h-5 text-white"></i>
        </div>
        <div class="min-w-0 space-y-1">
          <div class="flex flex-wrap items-center gap-x-2 gap-y-0.5 text-xs font-semibold text-emerald-100">
            <span>Rekap Ujian CBT</span>
            <span aria-hidden="true" class="text-white/40">·</span>
            <span class="font-mono tabular-nums text-white"><?= $totalHasil ?> hasil</span>
            <span aria-hidden="true" class="text-white/40">·</span>
            <span class="font-mono tabular-nums"><?= $tuntasCount ?> tuntas</span>
            <span aria-hidden="true" class="text-white/40">·</span>
            <span class="font-mono tabular-nums"><?= $remedialCount ?> remedial</span>
            <?php if ($activeKelas !== ''): ?>
              <span aria-hidden="true" class="text-white/40">·</span>
              <span>Kelas <?= e($activeKelas) ?></span>
            <?php endif; ?>
          </div>
          <h2 class="text-xl md:text-2xl font-extrabold tracking-tight text-white">
            Hasil Peserta &amp; Daftar Nilai
          </h2>
          <p class="text-xs text-emerald-50/95 leading-relaxed">
            Pantau nilai PG, esai, ketuntasan KKM, ekspor rekap CSV, cetak daftar nilai, dan periksa jawaban esai peserta.
          </p>
        </div>
      </div>

      <div class="flex flex-wrap items-center gap-2 shrink-0">
        <?php if (count($allNilai) > 0): ?>
          <button type="button" id="cbtDeleteAllNilaiBtn" class="inline-flex items-center gap-1.5 px-3.5 py-2 text-xs font-bold text-white bg-rose-500/90 hover:bg-rose-600 border border-rose-300/40 rounded-xl shadow-sm transition-colors whitespace-nowrap shrink-0 cursor-pointer">
            <i data-lucide="trash-2" class="w-3.5 h-3.5"></i> Hapus Semua
          </button>
        <?php endif; ?>
        <button type="button" id="cbtExportNilaiCsvBtn" class="inline-flex items-center gap-1.5 px-3.5 py-2 text-xs font-bold text-emerald-950 bg-gradient-to-r from-amber-300 to-emerald-200 hover:from-amber-200 hover:to-emerald-100 rounded-xl shadow-sm transition-colors whitespace-nowrap shrink-0 cursor-pointer">
          <i data-lucide="download" class="w-3.5 h-3.5"></i> Export CSV
        </button>
        <button type="button" onclick="window.print()" class="inline-flex items-center gap-1.5 px-3.5 py-2 text-xs font-bold text-indigo-900 bg-white hover:bg-emerald-50 rounded-xl shadow-sm transition-colors whitespace-nowrap shrink-0 cursor-pointer">
          <i data-lucide="printer" class="w-3.5 h-3.5"></i> Cetak
        </button>
      </div>
    </div>
  </div>

  <!-- Print-only Heading -->
  <div class="hidden print:block pb-3 border-b border-slate-300">
    <h2 class="text-lg font-bold text-slate-900">Hasil Peserta &amp; Daftar Nilai CBT</h2>
    <p class="text-xs text-slate-600">
      Kelas <?= e($activeKelas !== '' ? $activeKelas : '-') ?> · Total <?= $totalHasil ?> peserta · Rata-rata <?= e($avgNilai) ?>
    </p>
  </div>

  <!-- 4 Jewel KPI Cards -->
  <div class="no-print cbt-fade-up cbt-stagger-1 grid grid-cols-2 lg:grid-cols-4 gap-3.5">
    <div class="relative overflow-hidden rounded-2xl border border-indigo-200/80 bg-gradient-to-br from-indigo-50/90 via-white to-blue-50/50 shadow-xs hover:-translate-y-0.5 hover:shadow-md transition-all">
      <div class="h-1.5 w-full bg-gradient-to-r from-indigo-500 to-blue-600"></div>
      <div class="p-4 flex items-center gap-3.5">
        <div class="w-11 h-11 rounded-2xl bg-gradient-to-br from-indigo-500 to-blue-600 text-white flex items-center justify-center shadow-sm shadow-indigo-200 shrink-0">
          <i data-lucide="users" class="w-5 h-5"></i>
        </div>
        <div class="min-w-0">
          <div class="text-2xl font-extrabold font-mono tabular-nums text-indigo-900 leading-none"><?= $totalHasil ?></div>
          <div class="text-xs font-semibold text-slate-600 mt-1">Total Hasil Ujian</div>
        </div>
      </div>
    </div>

    <div class="relative overflow-hidden rounded-2xl border border-emerald-200/80 bg-gradient-to-br from-emerald-50/90 via-white to-teal-50/50 shadow-xs hover:-translate-y-0.5 hover:shadow-md transition-all">
      <div class="h-1.5 w-full bg-gradient-to-r from-emerald-500 to-teal-500"></div>
      <div class="p-4 flex items-center gap-3.5">
        <div class="w-11 h-11 rounded-2xl bg-gradient-to-br from-emerald-500 to-teal-600 text-white flex items-center justify-center shadow-sm shadow-emerald-200 shrink-0">
          <i data-lucide="award" class="w-5 h-5"></i>
        </div>
        <div class="min-w-0">
          <div class="text-2xl font-extrabold font-mono tabular-nums text-emerald-900 leading-none"><?= e($avgNilai) ?></div>
          <div class="text-xs font-semibold text-slate-600 mt-1">Rata-rata Nilai</div>
        </div>
      </div>
    </div>

    <div class="relative overflow-hidden rounded-2xl border border-teal-200/80 bg-gradient-to-br from-teal-50/90 via-white to-cyan-50/50 shadow-xs hover:-translate-y-0.5 hover:shadow-md transition-all">
      <div class="h-1.5 w-full bg-gradient-to-r from-teal-500 to-cyan-500"></div>
      <div class="p-4 flex items-center gap-3.5">
        <div class="w-11 h-11 rounded-2xl bg-gradient-to-br from-teal-500 to-cyan-600 text-white flex items-center justify-center shadow-sm shadow-teal-200 shrink-0">
          <i data-lucide="check-circle-2" class="w-5 h-5"></i>
        </div>
        <div class="min-w-0">
          <div class="text-2xl font-extrabold font-mono tabular-nums text-teal-900 leading-none"><?= $tuntasCount ?></div>
          <div class="text-xs font-semibold text-slate-600 mt-1">Tuntas (<?= $tuntasPct ?>%)</div>
        </div>
      </div>
    </div>

    <div class="relative overflow-hidden rounded-2xl border border-rose-200/80 bg-gradient-to-br from-rose-50/90 via-white to-orange-50/50 shadow-xs hover:-translate-y-0.5 hover:shadow-md transition-all">
      <div class="h-1.5 w-full bg-gradient-to-r from-rose-500 to-orange-500"></div>
      <div class="p-4 flex items-center gap-3.5">
        <div class="w-11 h-11 rounded-2xl bg-gradient-to-br from-rose-500 to-orange-500 text-white flex items-center justify-center shadow-sm shadow-rose-200 shrink-0">
          <i data-lucide="alert-triangle" class="w-5 h-5"></i>
        </div>
        <div class="min-w-0">
          <div class="text-2xl font-extrabold font-mono tabular-nums text-rose-900 leading-none"><?= $remedialCount ?></div>
          <div class="text-xs font-semibold text-slate-600 mt-1">Remedial (<?= $remedialPct ?>%)</div>
        </div>
      </div>
    </div>
  </div>

  <!-- Filter & Ketuntasan Distribution Card -->
  <div class="no-print cbt-fade-up cbt-stagger-2 relative overflow-hidden bg-white border border-emerald-100/90 rounded-3xl shadow-sm">
    <div aria-hidden="true" class="h-1.5 w-full bg-gradient-to-r from-emerald-500 via-teal-500 to-indigo-500"></div>
    <div class="p-4 sm:p-5 space-y-3.5">
      <div class="flex flex-col xl:flex-row xl:items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-2.5">
          <?= cbtRenderTingkatKelasControls($filterCtx, 'Tingkat') ?>

          <div class="inline-flex flex-wrap items-center p-1 rounded-xl bg-slate-100/90 border border-slate-200/80 gap-1">
            <button type="button" data-hp-status="ALL" class="px-3 py-1.5 rounded-lg text-xs font-bold whitespace-nowrap shrink-0 transition-all cursor-pointer bg-gradient-to-r from-emerald-600 to-indigo-600 text-white shadow-xs">Semua</button>
            <button type="button" data-hp-status="tuntas" class="px-3 py-1.5 rounded-lg text-xs font-bold whitespace-nowrap shrink-0 transition-all cursor-pointer text-slate-600 hover:text-slate-900 hover:bg-white/70">Tuntas</button>
            <button type="button" data-hp-status="remedial" class="px-3 py-1.5 rounded-lg text-xs font-bold whitespace-nowrap shrink-0 transition-all cursor-pointer text-slate-600 hover:text-slate-900 hover:bg-white/70">Remedial</button>
          </div>
        </div>

        <div class="relative w-full xl:w-72">
          <i data-lucide="search" class="w-4 h-4 text-emerald-600 absolute left-3 top-1/2 -translate-y-1/2"></i>
          <input id="cbtNilaiSearch" type="text" placeholder="Cari nama, no. ujian, mapel..." class="w-full pl-9 pr-3.5 py-2 text-xs font-medium border border-emerald-200 rounded-xl bg-emerald-50/25 focus:bg-white focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500">
        </div>
      </div>

      <?php if ($totalHasil > 0): ?>
        <div class="space-y-1.5 pt-1">
          <div class="h-2.5 w-full rounded-full bg-slate-100 overflow-hidden flex">
            <?php if ($tuntasPct > 0): ?><div class="cbt-bar-grow h-full bg-gradient-to-r from-emerald-500 to-teal-500" style="width: <?= $tuntasPct ?>%"></div><?php endif; ?>
            <?php if ($remedialPct > 0): ?><div class="cbt-bar-grow h-full bg-gradient-to-r from-rose-500 to-orange-500" style="width: <?= $remedialPct ?>%"></div><?php endif; ?>
          </div>
          <div class="flex flex-wrap items-center justify-between gap-2 text-[11px] font-medium text-slate-600">
            <span class="inline-flex flex-wrap items-center gap-x-3 gap-y-1">
              <span class="inline-flex items-center gap-1.5">
                <span class="w-2.5 h-2.5 rounded-full bg-emerald-500"></span>
                Tuntas <strong class="font-mono tabular-nums text-emerald-700"><?= $tuntasCount ?> (<?= $tuntasPct ?>%)</strong>
              </span>
              <span class="inline-flex items-center gap-1.5">
                <span class="w-2.5 h-2.5 rounded-full bg-rose-500"></span>
                Remedial <strong class="font-mono tabular-nums text-rose-700"><?= $remedialCount ?> (<?= $remedialPct ?>%)</strong>
              </span>
            </span>
            <span class="font-mono tabular-nums text-slate-500">
              Menampilkan <strong id="cbtNilaiVisibleCount" class="text-emerald-700"><?= $totalHasil ?></strong> / <?= $totalHasil ?> hasil
            </span>
          </div>
        </div>
      <?php endif; ?>
    </div>
  </div>

  <!-- Colorful Daftar Nilai Table Card -->
  <div class="cbt-fade-up cbt-stagger-3 relative overflow-hidden bg-white border border-emerald-100/90 rounded-3xl shadow-sm">
    <div aria-hidden="true" class="no-print h-1.5 w-full bg-gradient-to-r from-indigo-500 via-emerald-500 to-teal-500"></div>
    <div class="p-4 sm:p-5">
      <div class="overflow-x-auto border border-emerald-100 rounded-2xl bg-white">
        <table class="w-full text-sm text-left border-collapse">
          <thead>
            <tr class="bg-gradient-to-r from-emerald-600 via-teal-600 to-indigo-600 text-white text-xs font-bold">
              <th class="px-3.5 py-3 w-12 text-center whitespace-nowrap">No</th>
              <th class="px-3.5 py-3 whitespace-nowrap">No. Ujian</th>
              <th class="px-4 py-3 whitespace-nowrap">Nama Peserta</th>
              <th class="px-3 py-3 whitespace-nowrap">Kelas</th>
              <th class="px-3 py-3 whitespace-nowrap">Mata Pelajaran</th>
              <th class="px-3 py-3 whitespace-nowrap">Kode Soal</th>
              <th class="px-3 py-3 text-center whitespace-nowrap">B / S</th>
              <th class="px-3 py-3 text-right whitespace-nowrap">PG</th>
              <th class="px-3 py-3 text-right whitespace-nowrap">Esai</th>
              <th class="px-3 py-3 text-right whitespace-nowrap">Total</th>
              <th class="px-3 py-3 whitespace-nowrap">Status</th>
              <th class="px-4 py-3 text-right no-print whitespace-nowrap">Aksi</th>
            </tr>
          </thead>
          <tbody id="cbtNilaiTableBody" class="divide-y divide-slate-100 text-xs">
            <?php if (count($preparedRows) === 0): ?>
              <tr>
                <td colspan="12" class="px-4 py-12 text-center text-sm text-slate-500">
                  Belum ada nilai ujian tersimpan untuk kelas ini. Nilai akan muncul setelah peserta menyelesaikan ujian.
                </td>
              </tr>
            <?php else: ?>
              <?php foreach ($preparedRows as $r):
                $tuntas = $r['tuntas'];
                $rowCls = $tuntas
                    ? 'hover:bg-emerald-50/55 even:bg-emerald-50/15 transition-colors'
                    : 'bg-rose-50/25 hover:bg-rose-50/60 transition-colors';
                $barCls = $tuntas ? 'from-emerald-500 to-teal-500' : 'from-rose-500 to-orange-500';
                $badgeCls = $tuntas
                    ? 'bg-gradient-to-r from-emerald-50 to-teal-50 text-emerald-800 border-emerald-200'
                    : 'bg-gradient-to-r from-rose-50 to-orange-50 text-rose-800 border-rose-200';
              ?>
                <tr class="cbt-hp-row <?= $rowCls ?>" data-status="<?= $tuntas ? 'tuntas' : 'remedial' ?>" data-search="<?= e($r['search']) ?>">
                  <td class="px-3.5 py-3 text-center font-mono font-semibold text-slate-500 tabular-nums"><?= (int)$r['idx'] ?></td>
                  <td class="px-3.5 py-3 font-mono font-extrabold text-indigo-700 tabular-nums whitespace-nowrap"><?= e($r['nomerUjian']) ?></td>
                  <td class="px-4 py-3">
                    <div class="flex items-center gap-2">
                      <span class="w-2 h-2 rounded-full shrink-0 <?= $tuntas ? 'bg-emerald-500' : 'bg-rose-500' ?>"></span>
                      <span class="font-bold text-slate-900"><?= e($r['namaSiswa']) ?></span>
                    </div>
                  </td>
                  <td class="px-3 py-3 text-slate-700 font-semibold whitespace-nowrap"><?= e($r['kelas']) ?></td>
                  <td class="px-3 py-3 text-slate-800 font-medium"><?= e($r['mapelName']) ?></td>
                  <td class="px-3 py-3 whitespace-nowrap">
                    <span class="inline-flex items-center px-2 py-0.5 rounded-md bg-slate-100 border border-slate-200 font-mono text-[11px] font-semibold text-slate-700"><?= e($r['kodeSoal']) ?></span>
                  </td>
                  <td class="px-3 py-3 text-center tabular-nums whitespace-nowrap font-mono">
                    <span class="text-emerald-700 font-extrabold"><?= e($r['benar']) ?></span>
                    <span class="text-slate-300 mx-1">/</span>
                    <span class="text-rose-600 font-extrabold"><?= e($r['salah']) ?></span>
                  </td>
                  <td class="px-3 py-3 text-right font-mono text-slate-700 tabular-nums"><?= e($r['pg']) ?></td>
                  <td class="px-3 py-3 text-right font-mono text-slate-600 tabular-nums"><?= e($r['esai']) ?></td>
                  <td class="px-3 py-3 text-right whitespace-nowrap">
                    <div class="inline-flex flex-col items-end gap-0.5">
                      <span class="font-mono text-sm font-extrabold tabular-nums <?= $tuntas ? 'text-emerald-700' : 'text-rose-600' ?>"><?= e($r['total']) ?></span>
                      <span class="w-12 h-1.5 rounded-full bg-slate-200/80 overflow-hidden">
                        <span class="block h-full rounded-full bg-gradient-to-r <?= $barCls ?>" style="width: <?= (int)$r['scorePct'] ?>%"></span>
                      </span>
                    </div>
                  </td>
                  <td class="px-3 py-3 whitespace-nowrap">
                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-[11px] font-bold border <?= $badgeCls ?>">
                      <i data-lucide="<?= $tuntas ? 'check-circle-2' : 'alert-triangle' ?>" class="w-3 h-3 <?= $tuntas ? 'text-emerald-600' : 'text-rose-600' ?>"></i>
                      <?= $tuntas ? 'Tuntas' : 'Remedial' ?>
                    </span>
                  </td>
                  <td class="px-4 py-3 text-right no-print whitespace-nowrap">
                    <div class="inline-flex items-center gap-1.5">
                      <button
                        type="button"
                        data-esai-n="<?= e($r['nomerUjian']) ?>"
                        data-esai-t="<?= e($r['token']) ?>"
                        data-esai-name="<?= e($r['namaSiswa']) ?>"
                        class="inline-flex items-center gap-1.5 bg-gradient-to-r from-amber-500 to-orange-500 hover:from-amber-600 hover:to-orange-600 text-white font-bold px-3 py-1.5 rounded-lg text-[11px] shadow-xs transition-all cursor-pointer whitespace-nowrap"
                      >
                        <i data-lucide="file-edit" class="w-3 h-3"></i> Periksa Esai
                      </button>
                      <button
                        type="button"
                        data-del-nilai="<?= (int)$r['urut'] ?>"
                        data-del-label="<?= e($r['namaSiswa'] . ' (' . $r['kodeSoal'] . ')') ?>"
                        class="px-2.5 py-1.5 text-[11px] font-bold text-rose-600 bg-rose-50/80 hover:bg-rose-600 hover:text-white border border-rose-200 rounded-lg transition-all cursor-pointer"
                      >
                        Hapus
                      </button>
                    </div>
                  </td>
                </tr>
              <?php endforeach; ?>
              <tr id="cbtHpEmptyFilterRow" class="hidden">
                <td colspan="12" class="px-4 py-10 text-center text-sm text-slate-500">
                  Belum ada nilai ujian yang sesuai untuk filter ini.
                </td>
              </tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<div id="cbtEsaiModalWrap"></div>
<div id="cbtDeleteAllNilaiModalWrap"></div>

<script>
(function () {
  const C = window.CBT_APP;
  const activeKelas = <?= json_encode($activeKelas) ?>;
  const totalAllCount = <?= count($allNilai) ?>;
  const filteredNilai = <?= json_encode(array_values($filteredNilai), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_INVALID_UTF8_SUBSTITUTE) ?>;
  const mapelList = <?= json_encode(array_values($mapelList), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_INVALID_UTF8_SUBSTITUTE) ?>;
  let activeStatus = 'ALL';

  C.bindTingkatKelasNav();

  function applyNilaiFilters() {
    const searchEl = document.getElementById('cbtNilaiSearch');
    const q = searchEl ? String(searchEl.value || '').trim().toLowerCase() : '';
    let visible = 0;
    document.querySelectorAll('#cbtNilaiTableBody .cbt-hp-row').forEach(function (row) {
      const st = row.dataset.status || '';
      const blob = row.dataset.search || '';
      const matchSt = activeStatus === 'ALL' || st === activeStatus;
      const matchQ = !q || blob.indexOf(q) !== -1;
      const show = matchSt && matchQ;
      row.classList.toggle('hidden', !show);
      if (show) visible++;
    });
    const cntEl = document.getElementById('cbtNilaiVisibleCount');
    if (cntEl) cntEl.textContent = String(visible);
    const emptyRow = document.getElementById('cbtHpEmptyFilterRow');
    if (emptyRow) emptyRow.classList.toggle('hidden', visible > 0);
  }

  const activeStyles = {
    ALL: 'bg-gradient-to-r from-emerald-600 to-indigo-600 text-white shadow-xs',
    tuntas: 'bg-gradient-to-r from-emerald-500 to-teal-600 text-white shadow-xs',
    remedial: 'bg-gradient-to-r from-rose-500 to-orange-500 text-white shadow-xs',
  };

  document.querySelectorAll('[data-hp-status]').forEach(function (btn) {
    btn.onclick = function () {
      activeStatus = btn.getAttribute('data-hp-status') || 'ALL';
      document.querySelectorAll('[data-hp-status]').forEach(function (b) {
        const k = b.getAttribute('data-hp-status') || 'ALL';
        const isAct = k === activeStatus;
        b.className = 'px-3 py-1.5 rounded-lg text-xs font-bold whitespace-nowrap shrink-0 transition-all cursor-pointer ' +
          (isAct ? (activeStyles[k] || activeStyles.ALL) : 'text-slate-600 hover:text-slate-900 hover:bg-white/70');
      });
      applyNilaiFilters();
    };
  });

  const searchInput = document.getElementById('cbtNilaiSearch');
  if (searchInput) {
    searchInput.addEventListener('input', applyNilaiFilters);
  }

  const exportBtn = document.getElementById('cbtExportNilaiCsvBtn');
  if (exportBtn) {
    exportBtn.onclick = function () {
      const header = ['No Ujian', 'NIS', 'Nama Siswa', 'Kelas', 'Mata Pelajaran', 'Kode Soal', 'Token', 'Benar', 'Salah', 'Nilai PG', 'Nilai Esai', 'Total Nilai'];
      const csvRows = filteredNilai.map(function (n) {
        const mObj = mapelList.find(function (m) { return m.XKodeMapel === n.XKodeMapel; });
        const mapelName = n.XNamaMapel || (mObj && mObj.XNamaMapel) || n.XKodeMapel || '-';
        return [
          n.XNomerUjian || '',
          n.XNIK || '',
          '"' + String(n.XNamaSiswa || '').replace(/"/g, '""') + '"',
          n.XKodeKelas || '',
          '"' + String(mapelName).replace(/"/g, '""') + '"',
          n.XKodeSoal || '-',
          n.XTokenUjian || '',
          n.XBenar ?? 0,
          n.XSalah ?? 0,
          n.XNilai ?? 0,
          n.XEsai ?? 0,
          n.XTotalNilai ?? 0
        ];
      });
      const csv = [header.join(',')].concat(csvRows.map(function (r) { return r.join(','); })).join('\n');
      const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
      const a = document.createElement('a');
      a.href = URL.createObjectURL(blob);
      a.download = 'daftar_nilai_cbt_' + (activeKelas || 'kelas') + '.csv';
      document.body.appendChild(a);
      a.click();
      a.remove();
    };
  }

  async function openEsaiModal(nomer, token, sname) {
    const modalWrap = document.getElementById('cbtEsaiModalWrap');
    if (!modalWrap) return;
    try {
      const resp = await C.cbtApi('get_jawaban&nomerUjian=' + encodeURIComponent(nomer) + '&token=' + encodeURIComponent(token));
      const jRows = (resp.rows || []).filter(function (j) { return Number(j.XJenisSoal) === 2; });
      const listHtml = jRows.length === 0
        ? '<div class="text-slate-500 text-sm text-center py-8">Tidak ada soal esai pada sesi ujian ini.</div>'
        : jRows.map(function (j) {
            const uid = Number(j.Urutan || j.Urut || 0);
            return '<div class="pt-5 first:pt-0 space-y-2.5">' +
              '<div class="text-sm font-bold text-slate-900">No. ' + C.esc(j.Urut) + ': ' + C.esc((j.soal && j.soal.XTanya) || '-') + '</div>' +
              '<div class="bg-amber-50/40 border border-amber-100 p-3.5 rounded-xl text-sm text-slate-700 whitespace-pre-wrap">' + (j.XJawabanEsai ? C.esc(j.XJawabanEsai) : '<em class="text-slate-400">(Jawaban kosong)</em>') + '</div>' +
              '<div class="flex flex-wrap items-center gap-3 pt-1">' +
              '<label class="text-xs font-bold text-slate-700">Nilai Esai (0–100)</label>' +
              '<input type="number" min="0" max="100" value="' + C.esc(j.XNilaiEsai || 0) + '" id="cbtEsaiScore-' + uid + '" class="w-24 bg-white border border-amber-200 focus:border-emerald-500 focus:ring-2 focus:ring-emerald-100 rounded-xl px-3 py-1.5 text-sm font-mono font-bold tabular-nums outline-none">' +
              '<button type="button" data-save-esai="' + uid + '" class="bg-gradient-to-r from-emerald-500 to-teal-600 hover:from-emerald-600 hover:to-teal-700 text-white text-xs font-bold px-3.5 py-2 rounded-xl shadow-xs transition-all cursor-pointer">Simpan Nilai</button>' +
              '</div></div>';
          }).join('');

      modalWrap.innerHTML =
        '<div class="fixed inset-0 bg-slate-950/50 backdrop-blur-xs flex items-center justify-center p-4 z-50 no-print">' +
        '<div class="bg-white rounded-3xl border border-emerald-100 shadow-2xl max-w-2xl w-full max-h-[88vh] flex flex-col overflow-hidden">' +
        '<div class="h-1.5 w-full bg-gradient-to-r from-amber-400 via-orange-500 to-rose-500 shrink-0"></div>' +
        '<div class="px-6 py-4 border-b border-amber-100/80 bg-gradient-to-r from-amber-50/90 via-orange-50/60 to-white flex items-center justify-between shrink-0">' +
        '<div><h3 class="font-extrabold text-base text-slate-900">Koreksi Jawaban Esai</h3>' +
        '<p class="text-xs text-slate-600 mt-0.5 font-mono">' + C.esc(sname) + ' &middot; ' + C.esc(nomer) + '</p></div>' +
        '<button type="button" id="cbtCloseEsaiModalBtn" class="px-3 py-1.5 text-xs font-bold text-slate-600 hover:bg-white rounded-xl cursor-pointer">Tutup</button>' +
        '</div>' +
        '<div class="p-6 overflow-y-auto space-y-5 flex-1 divide-y divide-slate-100">' + listHtml + '</div>' +
        '</div></div>';

      let dirty = false;
      const closeBtn = document.getElementById('cbtCloseEsaiModalBtn');
      if (closeBtn) {
        closeBtn.onclick = function () {
          modalWrap.innerHTML = '';
          if (dirty) C.cbtReloadWithFlash('Rekap nilai esai telah diperbarui.');
        };
      }
      modalWrap.querySelectorAll('[data-save-esai]').forEach(function (sbtn) {
        sbtn.onclick = async function () {
          const uid = Number(sbtn.dataset.saveEsai);
          const inp = document.getElementById('cbtEsaiScore-' + uid);
          const val = Number(inp ? inp.value : 0);
          sbtn.disabled = true;
          sbtn.textContent = 'Menyimpan...';
          try {
            await C.cbtApi('save_nilai_esai', { method: 'POST', body: JSON.stringify({ Urutan: uid, nilaiEsai: val }) });
            dirty = true;
            C.cbtFlash('Nilai esai berhasil disimpan.');
            sbtn.textContent = 'Tersimpan';
            sbtn.disabled = false;
          } catch (err) {
            C.cbtFlash((err && err.message) ? err.message : 'Gagal menyimpan nilai esai.', 'error');
            sbtn.textContent = 'Simpan Nilai';
            sbtn.disabled = false;
          }
        };
      });
    } catch (err) {
      C.cbtFlash((err && err.message) ? err.message : 'Gagal memuat jawaban esai.', 'error');
    }
  }

  document.querySelectorAll('[data-esai-n]').forEach(function (btn) {
    btn.onclick = function () {
      void openEsaiModal(btn.dataset.esaiN, btn.dataset.esaiT, btn.dataset.esaiName);
    };
  });

  document.querySelectorAll('[data-del-nilai]').forEach(function (btn) {
    btn.onclick = function () {
      const urut = Number(btn.dataset.delNilai);
      const label = btn.dataset.delLabel || ('Nilai #' + urut);
      C.cbtShowConfirmModal({
        title: 'Hapus Nilai Peserta',
        itemName: label,
        message: 'Apakah Anda yakin ingin menghapus data nilai ujian ini?',
        onConfirm: async function () {
          await C.cbtApi('delete_nilai', { method: 'POST', body: JSON.stringify({ Urut: urut }) });
          C.cbtReloadWithFlash('Data nilai berhasil dihapus.');
        }
      });
    };
  });

  const deleteAllBtn = document.getElementById('cbtDeleteAllNilaiBtn');
  if (deleteAllBtn) {
    deleteAllBtn.onclick = function () {
      const modalWrap = document.getElementById('cbtDeleteAllNilaiModalWrap');
      if (!modalWrap) return;
      const totalClass = filteredNilai.length;
      const classDisabled = !activeKelas || totalClass === 0;
      let selectedScope = classDisabled ? 'all' : 'class';

      function renderModal() {
        modalWrap.innerHTML =
          '<div class="fixed inset-0 bg-slate-950/50 backdrop-blur-xs flex items-center justify-center p-4 z-50 no-print">' +
          '<div class="bg-white rounded-3xl border border-rose-100 shadow-2xl max-w-md w-full overflow-hidden">' +
          '<div class="h-1.5 w-full bg-gradient-to-r from-rose-500 via-orange-500 to-amber-400"></div>' +
          '<div class="px-6 py-4 border-b border-rose-100/80 bg-gradient-to-r from-rose-50/80 to-white flex items-start justify-between gap-3">' +
          '<div><h3 class="font-extrabold text-base text-slate-900">Hapus Semua Hasil Nilai</h3>' +
          '<p class="text-xs text-slate-600 mt-0.5">Tindakan ini akan menghapus data nilai secara permanen dan tidak dapat dibatalkan.</p></div>' +
          '<button type="button" id="cbtCloseDelAllNilaiBtn" class="px-2.5 py-1 text-xs font-bold text-slate-500 hover:bg-white rounded-xl cursor-pointer">Tutup</button>' +
          '</div>' +
          '<div class="p-6 space-y-3">' +
          '<label class="flex items-start gap-3 p-3.5 rounded-2xl border transition-all ' +
          (classDisabled ? 'border-slate-100 bg-slate-50/70 opacity-60 cursor-not-allowed' : (selectedScope === 'class' ? 'border-rose-400 bg-rose-50/70 ring-1 ring-rose-200 cursor-pointer' : 'border-slate-200 hover:border-rose-200 cursor-pointer')) + '">' +
          '<input type="radio" name="cbtDelNilaiScope" value="class" ' + (selectedScope === 'class' ? 'checked ' : '') + (classDisabled ? 'disabled ' : '') + 'class="mt-0.5 accent-rose-600">' +
          '<div class="text-xs"><div class="font-bold text-slate-900">Hanya kelas ' + C.esc(activeKelas || '-') + '</div>' +
          '<div class="text-slate-600 mt-0.5 font-mono tabular-nums">Menghapus ' + totalClass + ' data nilai pada kelas yang sedang dipilih.</div></div>' +
          '</label>' +
          '<label class="flex items-start gap-3 p-3.5 rounded-2xl border transition-all ' +
          (selectedScope === 'all' ? 'border-rose-400 bg-rose-50/70 ring-1 ring-rose-200 cursor-pointer' : 'border-slate-200 hover:border-rose-200 cursor-pointer') + '">' +
          '<input type="radio" name="cbtDelNilaiScope" value="all" ' + (selectedScope === 'all' ? 'checked ' : '') + 'class="mt-0.5 accent-rose-600">' +
          '<div class="text-xs"><div class="font-bold text-slate-900">Semua kelas</div>' +
          '<div class="text-slate-600 mt-0.5 font-mono tabular-nums">Menghapus seluruh ' + totalAllCount + ' data nilai ujian dari semua kelas.</div></div>' +
          '</label>' +
          '</div>' +
          '<div class="px-6 py-4 bg-slate-50/80 border-t border-slate-100 flex items-center justify-end gap-2">' +
          '<button type="button" id="cbtCancelDelAllNilaiBtn" class="px-4 py-2 text-xs font-bold text-slate-700 bg-slate-200/70 hover:bg-slate-200 rounded-xl transition-colors cursor-pointer">Batal</button>' +
          '<button type="button" id="cbtConfirmDelAllNilaiBtn" class="px-4 py-2 bg-gradient-to-r from-rose-500 to-pink-600 hover:from-rose-600 hover:to-pink-700 text-white text-xs font-bold rounded-xl shadow-xs transition-all cursor-pointer">Hapus Semua</button>' +
          '</div></div></div>';

        const closeModal = function () { modalWrap.innerHTML = ''; };
        const closeBtn = document.getElementById('cbtCloseDelAllNilaiBtn');
        const cancelBtn = document.getElementById('cbtCancelDelAllNilaiBtn');
        const confirmBtn = document.getElementById('cbtConfirmDelAllNilaiBtn');
        if (closeBtn) closeBtn.onclick = closeModal;
        if (cancelBtn) cancelBtn.onclick = closeModal;
        modalWrap.querySelectorAll('input[name="cbtDelNilaiScope"]').forEach(function (radio) {
          radio.onchange = function () {
            selectedScope = radio.value === 'all' ? 'all' : 'class';
            renderModal();
          };
        });
        if (confirmBtn) {
          confirmBtn.onclick = async function () {
            const kodeKelas = selectedScope === 'class' ? (activeKelas || '') : '';
            confirmBtn.disabled = true;
            confirmBtn.textContent = 'Menghapus...';
            if (cancelBtn) cancelBtn.disabled = true;
            if (closeBtn) closeBtn.disabled = true;
            try {
              const resp = await C.cbtApi('delete_all_nilai', {
                method: 'POST',
                body: JSON.stringify({ kodeKelas: kodeKelas })
              });
              const count = Number(resp && resp.deletedCount ? resp.deletedCount : 0);
              closeModal();
              C.cbtReloadWithFlash(
                kodeKelas
                  ? count + ' data nilai kelas ' + kodeKelas + ' berhasil dihapus.'
                  : count + ' data nilai dari semua kelas berhasil dihapus.'
              );
            } catch (err) {
              closeModal();
              C.cbtFlash((err && err.message) ? err.message : 'Gagal menghapus data nilai.', 'error');
            }
          };
        }
      }

      renderModal();
    };
  }
})();
</script>
