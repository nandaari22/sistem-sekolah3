<?php
declare(strict_types=1);

$kelasList = $cbtAdminData['kelas'] ?? [];
$pesertaList = $cbtAdminData['peserta'] ?? [];
$siswaAll = array_values(array_filter(
    $cbtAdminData['siswa'] ?? [],
    static fn(array $s): bool => cbtIsValidParticipant((string)($s['XNomerUjian'] ?? ''), (string)($s['XNamaSiswa'] ?? ''))
));

$filterCtx = cbtBuildFilterContext($kelasList, $_GET['tingkat'] ?? null, $_GET['kelas'] ?? null);
$activeKelas = (string)$filterCtx['activeKelas'];

$kelasStudents = $activeKelas !== ''
    ? array_values(array_filter($siswaAll, static fn(array $s): bool => (string)($s['XKodeKelas'] ?? '') === $activeKelas))
    : $siswaAll;

$attemptByNomer = [];
foreach ($pesertaList as $p) {
    $nm = (string)($p['XNomerUjian'] ?? '');
    if ($nm !== '' && !isset($attemptByNomer[$nm])) {
        $attemptByNomer[$nm] = $p;
    }
}

$totalPeserta = count($kelasStudents);
$workingCount = 0;
$doneCount = 0;
$idleCount = 0;
$rowsData = [];

foreach ($kelasStudents as $s) {
    $nomer = (string)($s['XNomerUjian'] ?? '');
    $sname = (string)($s['XNamaSiswa'] ?? '');
    $skls = (string)($s['XKodeKelas'] ?? '-');
    $attempt = $attemptByNomer[$nomer] ?? null;
    $status = $attempt ? ((string)($attempt['XStatusUjian'] ?? '') === '9' ? 'Selesai' : 'Mengerjakan') : 'Belum Ujian';
    if ($status === 'Mengerjakan') {
        $workingCount++;
    } elseif ($status === 'Selesai') {
        $doneCount++;
    } else {
        $idleCount++;
    }
    $answered = $attempt ? (int)($attempt['terjawab'] ?? 0) : 0;
    $totalQ = $attempt ? (int)($attempt['XJumSoal'] ?? 0) : 0;
    $pct = $totalQ > 0 ? min(100, (int)round(($answered / $totalQ) * 100)) : 0;
    $progress = $attempt ? ($answered . ' / ' . $totalQ) : '-';
    $token = (string)($attempt['XTokenUjian'] ?? '-');
    $soal = (string)($attempt['XKodeSoal'] ?? '-');
    $searchBlob = mb_strtolower($nomer . ' ' . $sname . ' ' . $skls . ' ' . $soal . ' ' . $token);

    $rowsData[] = [
        'nomer' => $nomer,
        'sname' => $sname,
        'skls' => $skls !== '' ? $skls : '-',
        'attempt' => $attempt,
        'status' => $status,
        'progress' => $progress,
        'pct' => $pct,
        'token' => $token !== '' ? $token : '-',
        'soal' => $soal !== '' ? $soal : '-',
        'search' => $searchBlob,
    ];
}

$donePct = $totalPeserta > 0 ? (int)round(($doneCount / $totalPeserta) * 100) : 0;
$workPct = $totalPeserta > 0 ? (int)round(($workingCount / $totalPeserta) * 100) : 0;
$idlePct = max(0, 100 - $donePct - $workPct);
?>
<div class="space-y-4">
  <!-- Hero Banner: Electric Cyan – Blue – Indigo Animated Monitoring Gradient -->
  <div class="no-print relative overflow-hidden rounded-3xl bg-gradient-to-br from-cyan-600 via-blue-600 to-indigo-600 cbt-animated-gradient text-white px-5 py-4 md:px-6 md:py-5 shadow-lg shadow-blue-900/15 cbt-fade-up">
    <div aria-hidden="true" class="pointer-events-none absolute -top-16 -right-10 w-64 h-64 rounded-full bg-emerald-300/25 blur-3xl cbt-float-orb"></div>
    <div aria-hidden="true" class="pointer-events-none absolute -bottom-20 left-1/4 w-56 h-56 rounded-full bg-amber-300/20 blur-3xl cbt-float-orb-reverse"></div>
    <div aria-hidden="true" class="pointer-events-none absolute inset-y-0 left-0 w-1/3 bg-gradient-to-r from-transparent via-white/10 to-transparent -skew-x-12 cbt-shimmer-sweep"></div>

    <div class="relative flex flex-wrap items-center justify-between gap-4">
      <div class="flex items-start gap-3.5 min-w-0 max-w-2xl">
        <div class="w-11 h-11 rounded-2xl bg-white/18 border border-white/30 backdrop-blur-xs flex items-center justify-center shrink-0 mt-0.5 shadow-inner">
          <i data-lucide="activity" class="w-5 h-5 text-white"></i>
        </div>
        <div class="min-w-0 space-y-1">
          <div class="flex flex-wrap items-center gap-x-2 gap-y-0.5 text-xs font-semibold text-cyan-100">
            <span>Monitoring Ujian CBT</span>
            <span aria-hidden="true" class="text-white/40">·</span>
            <span class="font-mono tabular-nums text-white"><?= $totalPeserta ?> peserta</span>
            <span aria-hidden="true" class="text-white/40">·</span>
            <span class="font-mono tabular-nums"><?= $workingCount ?> mengerjakan</span>
            <span aria-hidden="true" class="text-white/40">·</span>
            <span class="font-mono tabular-nums"><?= $doneCount ?> selesai</span>
          </div>
          <h2 class="text-xl md:text-2xl font-extrabold tracking-tight text-white">
            Status Peserta &amp; Reset Login
          </h2>
          <p class="text-xs text-sky-50/95 leading-relaxed">
            Pantau progres peserta yang sedang mengerjakan dan lakukan reset login bila diperlukan.
          </p>
        </div>
      </div>

      <div class="flex flex-wrap items-center gap-2 shrink-0">
        <a href="index.php?menu=ujian-cbt-daftar-tesbaru" class="inline-flex items-center gap-1.5 px-3.5 py-2 text-xs font-semibold text-white bg-white/15 hover:bg-white/25 border border-white/25 rounded-xl backdrop-blur-xs transition-colors whitespace-nowrap shrink-0">
          <i data-lucide="calendar-days" class="w-3.5 h-3.5"></i>
          Setting Ujian
        </a>
        <button type="button" id="cbtReloadPesertaBtn" class="inline-flex items-center gap-1.5 px-3.5 py-2 text-xs font-bold text-indigo-800 bg-white hover:bg-cyan-50 rounded-xl shadow-sm transition-colors whitespace-nowrap shrink-0 cursor-pointer">
          <i data-lucide="refresh-cw" class="w-3.5 h-3.5"></i>
          Muat Ulang
        </button>
        <?php if (count($pesertaList) > 0): ?>
          <button type="button" id="cbtClearPesertaBtn" class="inline-flex items-center gap-1.5 px-3.5 py-2 text-xs font-bold text-white bg-rose-500/90 hover:bg-rose-600 border border-rose-300/40 rounded-xl shadow-sm transition-colors whitespace-nowrap shrink-0 cursor-pointer">
            <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
            Kosongkan Sesi
          </button>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <!-- 4 Jewel KPI Cards -->
  <div class="cbt-fade-up cbt-stagger-1 grid grid-cols-2 lg:grid-cols-4 gap-3.5">
    <div class="relative overflow-hidden rounded-2xl border border-indigo-200/80 bg-gradient-to-br from-indigo-50/90 via-white to-blue-50/50 shadow-xs hover:-translate-y-0.5 hover:shadow-md transition-all">
      <div class="h-1.5 w-full bg-gradient-to-r from-indigo-500 to-blue-600"></div>
      <div class="p-4 flex items-center gap-3.5">
        <div class="w-11 h-11 rounded-2xl bg-gradient-to-br from-indigo-500 to-blue-600 text-white flex items-center justify-center shadow-sm shadow-indigo-200 shrink-0">
          <i data-lucide="users" class="w-5 h-5"></i>
        </div>
        <div class="min-w-0">
          <div class="text-2xl font-extrabold font-mono tabular-nums text-indigo-900 leading-none"><?= $totalPeserta ?></div>
          <div class="text-xs font-semibold text-slate-600 mt-1">Total Peserta</div>
        </div>
      </div>
    </div>

    <div class="relative overflow-hidden rounded-2xl border border-amber-200/80 bg-gradient-to-br from-amber-50/90 via-white to-orange-50/50 shadow-xs hover:-translate-y-0.5 hover:shadow-md transition-all">
      <div class="h-1.5 w-full bg-gradient-to-r from-amber-400 to-orange-500"></div>
      <div class="p-4 flex items-center gap-3.5">
        <div class="w-11 h-11 rounded-2xl bg-gradient-to-br from-amber-500 to-orange-500 text-white flex items-center justify-center shadow-sm shadow-amber-200 shrink-0">
          <i data-lucide="activity" class="w-5 h-5"></i>
        </div>
        <div class="min-w-0">
          <div class="text-2xl font-extrabold font-mono tabular-nums text-amber-900 leading-none"><?= $workingCount ?></div>
          <div class="text-xs font-semibold text-slate-600 mt-1">Mengerjakan</div>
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
          <div class="text-2xl font-extrabold font-mono tabular-nums text-emerald-900 leading-none"><?= $doneCount ?></div>
          <div class="text-xs font-semibold text-slate-600 mt-1">Selesai</div>
        </div>
      </div>
    </div>

    <div class="relative overflow-hidden rounded-2xl border border-sky-200/80 bg-gradient-to-br from-sky-50/90 via-white to-slate-50/70 shadow-xs hover:-translate-y-0.5 hover:shadow-md transition-all">
      <div class="h-1.5 w-full bg-gradient-to-r from-sky-400 to-slate-400"></div>
      <div class="p-4 flex items-center gap-3.5">
        <div class="w-11 h-11 rounded-2xl bg-gradient-to-br from-sky-500 to-slate-600 text-white flex items-center justify-center shadow-sm shadow-sky-200 shrink-0">
          <i data-lucide="clock" class="w-5 h-5"></i>
        </div>
        <div class="min-w-0">
          <div class="text-2xl font-extrabold font-mono tabular-nums text-slate-800 leading-none"><?= $idleCount ?></div>
          <div class="text-xs font-semibold text-slate-600 mt-1">Belum Ujian</div>
        </div>
      </div>
    </div>
  </div>

  <!-- Filter & Distribusi Card -->
  <div class="cbt-fade-up cbt-stagger-2 relative overflow-hidden bg-white border border-blue-100/90 rounded-3xl shadow-sm">
    <div aria-hidden="true" class="h-1.5 w-full bg-gradient-to-r from-cyan-500 via-blue-500 to-emerald-500"></div>
    <div class="p-4 sm:p-5 space-y-3.5">
      <div class="flex flex-col xl:flex-row xl:items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-2.5">
          <?= cbtRenderTingkatKelasControls($filterCtx, 'Tingkat') ?>

          <div class="inline-flex flex-wrap items-center p-1 rounded-xl bg-slate-100/90 border border-slate-200/80 gap-1">
            <button type="button" data-sp-status="ALL" class="px-3 py-1.5 rounded-lg text-xs font-bold whitespace-nowrap shrink-0 transition-all cursor-pointer bg-gradient-to-r from-blue-600 to-indigo-600 text-white shadow-xs">Semua</button>
            <button type="button" data-sp-status="Mengerjakan" class="px-3 py-1.5 rounded-lg text-xs font-bold whitespace-nowrap shrink-0 transition-all cursor-pointer text-slate-600 hover:text-slate-900 hover:bg-white/70">Mengerjakan</button>
            <button type="button" data-sp-status="Selesai" class="px-3 py-1.5 rounded-lg text-xs font-bold whitespace-nowrap shrink-0 transition-all cursor-pointer text-slate-600 hover:text-slate-900 hover:bg-white/70">Selesai</button>
            <button type="button" data-sp-status="Belum Ujian" class="px-3 py-1.5 rounded-lg text-xs font-bold whitespace-nowrap shrink-0 transition-all cursor-pointer text-slate-600 hover:text-slate-900 hover:bg-white/70">Belum Ujian</button>
          </div>
        </div>

        <div class="relative w-full xl:w-72">
          <i data-lucide="search" class="w-4 h-4 text-blue-500 absolute left-3 top-1/2 -translate-y-1/2"></i>
          <input id="cbtPesertaSearch" type="text" placeholder="Cari nama, no. ujian, token..." class="w-full pl-9 pr-3.5 py-2 text-xs font-medium border border-blue-200 rounded-xl bg-sky-50/30 focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
        </div>
      </div>

      <?php if ($totalPeserta > 0): ?>
        <div class="space-y-1.5 pt-1">
          <div class="h-2.5 w-full rounded-full bg-slate-100 overflow-hidden flex">
            <?php if ($donePct > 0): ?>
              <div class="cbt-bar-grow h-full bg-gradient-to-r from-emerald-500 to-teal-500" style="width: <?= $donePct ?>%" title="Selesai: <?= $doneCount ?> (<?= $donePct ?>%)"></div>
            <?php endif; ?>
            <?php if ($workPct > 0): ?>
              <div class="cbt-bar-grow h-full bg-gradient-to-r from-amber-400 to-orange-500" style="width: <?= $workPct ?>%" title="Mengerjakan: <?= $workingCount ?> (<?= $workPct ?>%)"></div>
            <?php endif; ?>
            <?php if ($idlePct > 0): ?>
              <div class="h-full bg-slate-200" style="width: <?= $idlePct ?>%" title="Belum Ujian: <?= $idleCount ?>"></div>
            <?php endif; ?>
          </div>
          <div class="flex flex-wrap items-center justify-between gap-2 text-[11px] font-medium text-slate-600">
            <span class="inline-flex flex-wrap items-center gap-x-3 gap-y-1">
              <span class="inline-flex items-center gap-1.5">
                <span class="w-2.5 h-2.5 rounded-full bg-emerald-500"></span>
                Selesai <strong class="font-mono tabular-nums text-emerald-700"><?= $donePct ?>%</strong>
              </span>
              <span class="inline-flex items-center gap-1.5">
                <span class="w-2.5 h-2.5 rounded-full bg-amber-500"></span>
                Mengerjakan <strong class="font-mono tabular-nums text-amber-700"><?= $workPct ?>%</strong>
              </span>
              <span class="inline-flex items-center gap-1.5">
                <span class="w-2.5 h-2.5 rounded-full bg-slate-300"></span>
                Belum Ujian <strong class="font-mono tabular-nums text-slate-700"><?= $idleCount ?></strong>
              </span>
            </span>
            <span class="font-mono tabular-nums text-slate-500">
              Menampilkan <strong id="cbtPesertaVisibleCount" class="text-blue-700"><?= $totalPeserta ?></strong> / <?= $totalPeserta ?> peserta<?= $activeKelas !== '' ? ' · ' . e($activeKelas) : '' ?>
            </span>
          </div>
        </div>
      <?php endif; ?>
    </div>
  </div>

  <!-- Colorful Table Card -->
  <div class="cbt-fade-up cbt-stagger-3 relative overflow-hidden bg-white border border-blue-100/90 rounded-3xl shadow-sm">
    <div aria-hidden="true" class="h-1.5 w-full bg-gradient-to-r from-blue-500 via-cyan-500 to-teal-500"></div>
    <div class="p-4 sm:p-5">
      <div class="overflow-x-auto border border-blue-100 rounded-2xl bg-white">
        <table class="w-full text-sm text-left border-collapse">
          <thead>
            <tr class="bg-gradient-to-r from-cyan-600 via-blue-600 to-indigo-600 text-white text-xs font-bold">
              <th class="px-4 py-3 whitespace-nowrap">No. Ujian</th>
              <th class="px-4 py-3 whitespace-nowrap">Nama Peserta</th>
              <th class="px-3 py-3 whitespace-nowrap">Kelas</th>
              <th class="px-3 py-3 whitespace-nowrap">Soal</th>
              <th class="px-3 py-3 whitespace-nowrap">Token</th>
              <th class="px-3 py-3 whitespace-nowrap">Progres</th>
              <th class="px-3 py-3 whitespace-nowrap">Status</th>
              <th class="px-4 py-3 text-right whitespace-nowrap">Aksi</th>
            </tr>
          </thead>
          <tbody id="cbtStatusTableBody" class="divide-y divide-slate-100 text-xs">
            <?php if (count($rowsData) === 0): ?>
              <tr>
                <td colspan="8" class="px-4 py-12 text-center text-sm text-slate-500">
                  Belum ada data peserta untuk kelas ini.
                </td>
              </tr>
            <?php else: ?>
              <?php foreach ($rowsData as $row):
                $status = $row['status'];
                $attempt = $row['attempt'];
                $rowCls = $status === 'Mengerjakan'
                    ? 'bg-amber-50/45 hover:bg-amber-50/85 transition-colors'
                    : ($status === 'Selesai'
                        ? 'bg-emerald-50/45 hover:bg-emerald-50/85 transition-colors'
                        : 'even:bg-slate-50/45 hover:bg-sky-50/55 transition-colors');
                $dotCls = $status === 'Selesai' ? 'bg-emerald-500' : ($status === 'Mengerjakan' ? 'bg-amber-500' : 'bg-slate-300');
                $barCls = $status === 'Selesai' ? 'from-emerald-500 to-teal-500' : 'from-amber-400 to-orange-500';
                $badgeCls = $status === 'Mengerjakan'
                    ? 'bg-gradient-to-r from-amber-50 to-orange-50 text-amber-800 border-amber-200'
                    : ($status === 'Selesai'
                        ? 'bg-gradient-to-r from-emerald-50 to-teal-50 text-emerald-800 border-emerald-200'
                        : 'bg-slate-100/90 text-slate-500 border-slate-200');
                $badgeIcon = $status === 'Selesai' ? 'check-circle-2' : ($status === 'Mengerjakan' ? 'activity' : 'clock');
                $badgeIconCls = $status === 'Selesai' ? 'text-emerald-600' : ($status === 'Mengerjakan' ? 'text-amber-600' : 'text-slate-400');
              ?>
                <tr class="cbt-sp-row <?= $rowCls ?>" data-status="<?= e($status) ?>" data-search="<?= e($row['search']) ?>">
                  <td class="px-4 py-3 font-mono text-xs font-extrabold text-indigo-700 tabular-nums whitespace-nowrap">
                    <?= e($row['nomer']) ?>
                  </td>
                  <td class="px-4 py-3">
                    <div class="flex items-center gap-2.5">
                      <span class="w-2.5 h-2.5 rounded-full shrink-0 <?= $dotCls ?>"></span>
                      <span class="font-bold text-slate-900"><?= e($row['sname']) ?></span>
                    </div>
                  </td>
                  <td class="px-3 py-3 text-slate-700 font-semibold whitespace-nowrap">
                    <?= e($row['skls']) ?>
                  </td>
                  <td class="px-3 py-3 font-mono text-slate-600 whitespace-nowrap">
                    <?= e($row['soal']) ?>
                  </td>
                  <td class="px-3 py-3 whitespace-nowrap">
                    <?php if ($row['token'] !== '-'): ?>
                      <span class="inline-flex items-center px-2 py-0.5 rounded-lg bg-amber-100/80 border border-amber-200 font-mono text-[11px] font-extrabold text-amber-900 tracking-wider tabular-nums">
                        <?= e($row['token']) ?>
                      </span>
                    <?php else: ?>
                      <span class="text-slate-400">-</span>
                    <?php endif; ?>
                  </td>
                  <td class="px-3 py-3 whitespace-nowrap">
                    <?php if ($attempt): ?>
                      <div class="w-24 space-y-1">
                        <div class="flex items-center justify-between text-[11px] font-mono tabular-nums">
                          <strong class="text-slate-800"><?= e($row['progress']) ?></strong>
                          <span class="text-slate-500"><?= (int)$row['pct'] ?>%</span>
                        </div>
                        <div class="h-1.5 w-full rounded-full bg-slate-200/80 overflow-hidden">
                          <div class="h-full rounded-full bg-gradient-to-r <?= $barCls ?>" style="width: <?= (int)$row['pct'] ?>%"></div>
                        </div>
                      </div>
                    <?php else: ?>
                      <span class="text-slate-400 font-mono">-</span>
                    <?php endif; ?>
                  </td>
                  <td class="px-3 py-3 whitespace-nowrap">
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-[11px] font-bold border <?= $badgeCls ?>">
                      <i data-lucide="<?= $badgeIcon ?>" class="w-3 h-3 <?= $badgeIconCls ?>"></i>
                      <?= e($status) ?>
                    </span>
                  </td>
                  <td class="px-4 py-3 text-right whitespace-nowrap">
                    <?php if ($attempt): ?>
                      <div class="inline-flex items-center gap-1.5">
                        <?php if ((string)($attempt['XStatusUjian'] ?? '') === '1'): ?>
                          <button
                            type="button"
                            data-finish-n="<?= e($row['nomer']) ?>"
                            data-finish-t="<?= e($row['token']) ?>"
                            class="bg-gradient-to-r from-emerald-500 to-teal-600 hover:from-emerald-600 hover:to-teal-700 text-white text-[11px] font-bold px-3 py-1.5 rounded-lg shadow-xs whitespace-nowrap transition-all cursor-pointer"
                          >
                            Selesai
                          </button>
                        <?php endif; ?>
                        <button
                          type="button"
                          data-reset-n="<?= e($row['nomer']) ?>"
                          data-reset-t="<?= e($row['token']) ?>"
                          data-reset-name="<?= e($row['sname']) ?>"
                          class="bg-rose-50 hover:bg-rose-600 hover:text-white text-rose-700 border border-rose-200 text-[11px] font-bold px-3 py-1.5 rounded-lg whitespace-nowrap transition-all cursor-pointer"
                        >
                          Reset
                        </button>
                      </div>
                    <?php else: ?>
                      <span class="text-[11px] text-slate-400 italic">Belum mulai</span>
                    <?php endif; ?>
                  </td>
                </tr>
              <?php endforeach; ?>
              <tr id="cbtSpEmptyFilterRow" class="hidden">
                <td colspan="8" class="px-4 py-10 text-center text-sm text-slate-500">
                  Belum ada data peserta yang sesuai untuk filter ini.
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
  const pesertaCount = <?= count($pesertaList) ?>;
  let activeStatus = 'ALL';
  C.bindTingkatKelasNav();

  function applyPesertaFilters() {
    const searchEl = document.getElementById('cbtPesertaSearch');
    const q = searchEl ? String(searchEl.value || '').trim().toLowerCase() : '';
    let visible = 0;
    document.querySelectorAll('#cbtStatusTableBody .cbt-sp-row').forEach(function (row) {
      const st = row.dataset.status || '';
      const blob = row.dataset.search || '';
      const matchSt = activeStatus === 'ALL' || st === activeStatus;
      const matchQ = !q || blob.indexOf(q) !== -1;
      const show = matchSt && matchQ;
      row.classList.toggle('hidden', !show);
      if (show) visible++;
    });
    const cntEl = document.getElementById('cbtPesertaVisibleCount');
    if (cntEl) cntEl.textContent = String(visible);
    const emptyRow = document.getElementById('cbtSpEmptyFilterRow');
    if (emptyRow) emptyRow.classList.toggle('hidden', visible > 0);
  }

  const activeStyles = {
    ALL: 'bg-gradient-to-r from-blue-600 to-indigo-600 text-white shadow-xs',
    Mengerjakan: 'bg-gradient-to-r from-amber-500 to-orange-500 text-white shadow-xs',
    Selesai: 'bg-gradient-to-r from-emerald-500 to-teal-600 text-white shadow-xs',
    'Belum Ujian': 'bg-gradient-to-r from-slate-500 to-slate-700 text-white shadow-xs',
  };

  document.querySelectorAll('[data-sp-status]').forEach(function (btn) {
    btn.onclick = function () {
      activeStatus = btn.getAttribute('data-sp-status') || 'ALL';
      document.querySelectorAll('[data-sp-status]').forEach(function (b) {
        const k = b.getAttribute('data-sp-status') || 'ALL';
        const isAct = k === activeStatus;
        b.className = 'px-3 py-1.5 rounded-lg text-xs font-bold whitespace-nowrap shrink-0 transition-all cursor-pointer ' +
          (isAct ? (activeStyles[k] || activeStyles.ALL) : 'text-slate-600 hover:text-slate-900 hover:bg-white/70');
      });
      applyPesertaFilters();
    };
  });

  const searchInput = document.getElementById('cbtPesertaSearch');
  if (searchInput) {
    searchInput.addEventListener('input', applyPesertaFilters);
  }

  const reloadBtn = document.getElementById('cbtReloadPesertaBtn');
  if (reloadBtn) {
    reloadBtn.onclick = function () { window.location.reload(); };
  }

  const clearBtn = document.getElementById('cbtClearPesertaBtn');
  if (clearBtn) {
    clearBtn.onclick = function () {
      C.cbtShowConfirmModal({
        title: 'Kosongkan Sesi Peserta',
        itemName: pesertaCount + ' sesi peserta aktif',
        message: 'Apakah Anda yakin ingin mengosongkan seluruh sesi peserta ujian yang sedang berjalan?',
        warningText: 'Seluruh status pengerjaan peserta saat ini akan direset dan peserta harus masuk kembali jika ujian masih dibuka.',
        confirmLabel: 'Ya, Kosongkan',
        onConfirm: async function () {
          await C.cbtApi('clear_peserta', { method: 'POST' });
          C.cbtReloadWithFlash('Seluruh sesi peserta aktif berhasil dikosongkan.');
        }
      });
    };
  }

  document.querySelectorAll('[data-finish-n]').forEach(function (btn) {
    btn.onclick = async function () {
      const nomer = btn.dataset.finishN;
      const token = btn.dataset.finishT;
      try {
        await C.cbtApi('finish_peserta', { method: 'POST', body: JSON.stringify({ XNomerUjian: nomer, XTokenUjian: token }) });
        C.cbtReloadWithFlash('Peserta ' + nomer + ' diselesaikan.');
      } catch (err) {
        C.cbtFlash((err && err.message) ? err.message : 'Gagal menyelesaikan sesi peserta.', 'error');
      }
    };
  });

  document.querySelectorAll('[data-reset-n]').forEach(function (btn) {
    btn.onclick = function () {
      const nomer = btn.dataset.resetN;
      const token = btn.dataset.resetT;
      const sname = btn.dataset.resetName || nomer;
      C.cbtShowConfirmModal({
        title: 'Reset Sesi Peserta Ujian',
        itemName: sname + ' (' + nomer + ' · Token ' + token + ')',
        message: 'Apakah Anda yakin ingin mereset status login / sesi peserta ujian ini?',
        warningText: 'Data sesi peserta yang sedang berlangsung akan dihapus sehingga peserta harus masuk kembali.',
        confirmLabel: 'Ya, Reset',
        onConfirm: async function () {
          await C.cbtApi('reset_peserta', { method: 'POST', body: JSON.stringify({ XNomerUjian: nomer, XTokenUjian: token }) });
          C.cbtReloadWithFlash('Login peserta ' + nomer + ' berhasil direset.');
        }
      });
    };
  });
})();
</script>
