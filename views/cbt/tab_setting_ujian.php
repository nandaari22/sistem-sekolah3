<?php
declare(strict_types=1);

$ujianList = is_array($cbtAdminData['ujian'] ?? null) ? $cbtAdminData['ujian'] : [];
$mapelList = is_array($cbtAdminData['mapel'] ?? null) ? $cbtAdminData['mapel'] : [];
$kelasListAll = is_array($cbtAdminData['kelas'] ?? null) ? $cbtAdminData['kelas'] : [];
$paketList = is_array($cbtAdminData['paketsoal'] ?? null) ? $cbtAdminData['paketsoal'] : [];
$tesList = is_array($cbtAdminData['tesTypes'] ?? null) && count($cbtAdminData['tesTypes']) > 0
    ? $cbtAdminData['tesTypes']
    : [
        ['XKodeUjian' => 'UH', 'XNamaUjian' => 'Ulangan Harian'],
        ['XKodeUjian' => 'UTS', 'XNamaUjian' => 'Ujian Tengah Semester'],
        ['XKodeUjian' => 'UAS', 'XNamaUjian' => 'Ujian Akhir Semester'],
    ];

$todayIso = date('Y-m-d');
$pageTitle = (string)($cbtTitle ?? 'Setting & Jadwal Tes');
$pageDesc = (string)($cbtDesc ?? 'Aktifkan paket ujian, atur rentang jadwal, durasi, kelas sasaran, dan token ujian siswa.');

$tingkatSet = [];
foreach ($kelasListAll as $k) {
    $t = cbtGetClassTingkat($k);
    if (!in_array($t, $tingkatSet, true)) {
        $tingkatSet[] = $t;
    }
}
usort($tingkatSet, static fn(string $a, string $b): int => strnatcasecmp($a, $b));
$defaultTingkat = $tingkatSet[0] ?? '';

$mapelByKode = [];
foreach ($mapelList as $mp) {
    $mapelByKode[(string)($mp['XKodeMapel'] ?? '')] = (string)($mp['XNamaMapel'] ?? '');
}

$ujianStats = [
    'total' => 0,
    'open' => 0,
    'upcoming' => 0,
    'ended' => 0,
    'inactive' => 0,
];
$ujianRowsData = [];

foreach ($ujianList as $u) {
    $urut = (int)($u['Urut'] ?? 0);
    $mpKode = (string)($u['XKodeMapel'] ?? '');
    $mapelLabel = ($mapelByKode[$mpKode] ?? '') !== '' ? $mapelByKode[$mpKode] : ($mpKode !== '' ? $mpKode : '-');
    $startDate = trim((string)($u['XTglUjian'] ?? '')) ?: $todayIso;
    $startTime = cbtToTimeInputVal($u['XJamUjian'] ?? '', '07:00');
    $endDate = trim((string)($u['XTglSelesai'] ?? '')) ?: $startDate;
    $endTime = cbtToTimeInputVal($u['XBatasMasuk'] ?? '', '23:59');
    $schedBadge = cbtGetUjianScheduleBadge($u);
    $state = (string)($schedBadge['state'] ?? 'inactive');
    $isAktif = (string)($u['XStatusUjian'] ?? '0') === '1';

    $ujianStats['total']++;
    if ($state === 'open') {
        $ujianStats['open']++;
    } elseif ($state === 'upcoming') {
        $ujianStats['upcoming']++;
    } elseif ($state === 'ended') {
        $ujianStats['ended']++;
    } else {
        $ujianStats['inactive']++;
    }

    $parsedKelas = cbtParseTargetKelas($u['XKodeKelas'] ?? '');
    if (count($parsedKelas) === 0) {
        $kelasText = '-';
    } elseif (in_array('ALL', $parsedKelas, true)) {
        $kelasText = 'Semua Kelas';
    } else {
        $kelasNames = [];
        foreach ($parsedKelas as $kc) {
            $kelasNames[] = cbtGetKelasName($kc, $kelasListAll);
        }
        $kelasText = implode(', ', $kelasNames);
    }

    $kodeUjian = (string)($u['XKodeUjian'] ?? '');
    $kodeSoal = (string)($u['XKodeSoal'] ?? '');
    $tokenUjian = trim((string)($u['XTokenUjian'] ?? ''));
    $durasi = (string)($u['XLamaUjian'] ?? '-');
    $searchBlob = strtolower(trim($kodeUjian . ' ' . $kodeSoal . ' ' . $mapelLabel . ' ' . $tokenUjian . ' ' . $kelasText));

    $typeUpper = strtoupper($kodeUjian);
    if (str_contains($typeUpper, 'UAS') || str_contains($typeUpper, 'PAT')) {
        $typeColor = 'text-rose-700';
    } elseif (str_contains($typeUpper, 'UTS') || str_contains($typeUpper, 'PTS')) {
        $typeColor = 'text-indigo-700';
    } else {
        $typeColor = 'text-sky-700';
    }

    if ($state === 'open') {
        $rowHover = 'hover:bg-emerald-50/45';
    } elseif ($state === 'upcoming') {
        $rowHover = 'hover:bg-amber-50/45';
    } elseif ($state === 'ended') {
        $rowHover = 'hover:bg-rose-50/40';
    } else {
        $rowHover = 'hover:bg-slate-50/80';
    }

    $ujianRowsData[] = [
        'urut' => $urut,
        'kodeUjian' => $kodeUjian,
        'typeColor' => $typeColor,
        'kodeSoal' => $kodeSoal,
        'mapelLabel' => $mapelLabel,
        'kelasText' => $kelasText,
        'startDate' => $startDate,
        'startTime' => $startTime,
        'endDate' => $endDate,
        'endTime' => $endTime,
        'durasi' => $durasi,
        'token' => $tokenUjian,
        'badgeLabel' => (string)($schedBadge['label'] ?? 'Selesai / Nonaktif'),
        'badgeCls' => (string)($schedBadge['cls'] ?? 'text-slate-500'),
        'state' => $state,
        'isAktif' => $isAktif,
        'rowHover' => $rowHover,
        'searchBlob' => $searchBlob,
    ];
}

$ujianClosedCount = $ujianStats['ended'] + $ujianStats['inactive'];
$totalForPct = $ujianStats['total'];
$kpiCards = [
    [
        'key' => 'ALL',
        'label' => 'Total Jadwal',
        'value' => $ujianStats['total'],
        'pct' => $totalForPct > 0 ? 100 : 8,
        'card' => 'from-indigo-50 via-violet-50/70 to-blue-100/60 border-indigo-200/80',
        'iconBg' => 'from-indigo-500 to-violet-600',
        'barBg' => 'bg-indigo-200/70',
        'barFill' => 'from-indigo-500 to-violet-600',
        'titleCls' => 'text-indigo-800',
        'ring' => 'ring-2 ring-indigo-500 border-indigo-400',
        'icon' => 'calendar-days',
    ],
    [
        'key' => 'open',
        'label' => 'Aktif · Dibuka',
        'value' => $ujianStats['open'],
        'pct' => $totalForPct > 0 ? max(8, (int)round(($ujianStats['open'] / $totalForPct) * 100)) : 8,
        'card' => 'from-emerald-50 via-teal-50/70 to-cyan-100/60 border-emerald-200/80',
        'iconBg' => 'from-emerald-500 to-teal-600',
        'barBg' => 'bg-emerald-200/70',
        'barFill' => 'from-emerald-500 to-teal-600',
        'titleCls' => 'text-emerald-800',
        'ring' => 'ring-2 ring-emerald-500 border-emerald-400',
        'icon' => 'check-circle-2',
    ],
    [
        'key' => 'upcoming',
        'label' => 'Belum Mulai',
        'value' => $ujianStats['upcoming'],
        'pct' => $totalForPct > 0 ? max(8, (int)round(($ujianStats['upcoming'] / $totalForPct) * 100)) : 8,
        'card' => 'from-amber-50 via-orange-50/70 to-yellow-100/60 border-amber-200/80',
        'iconBg' => 'from-amber-500 to-orange-600',
        'barBg' => 'bg-amber-200/70',
        'barFill' => 'from-amber-500 to-orange-600',
        'titleCls' => 'text-amber-800',
        'ring' => 'ring-2 ring-amber-500 border-amber-400',
        'icon' => 'clock',
    ],
    [
        'key' => 'closed',
        'label' => 'Berakhir / Nonaktif',
        'value' => $ujianClosedCount,
        'pct' => $totalForPct > 0 ? max(8, (int)round(($ujianClosedCount / $totalForPct) * 100)) : 8,
        'card' => 'from-rose-50 via-pink-50/70 to-red-100/50 border-rose-200/80',
        'iconBg' => 'from-rose-500 to-red-600',
        'barBg' => 'bg-rose-200/70',
        'barFill' => 'from-rose-500 to-red-600',
        'titleCls' => 'text-rose-800',
        'ring' => 'ring-2 ring-rose-500 border-rose-400',
        'icon' => 'alert-triangle',
    ],
];

$filterTabs = [
    ['id' => 'ALL', 'label' => 'Semua (' . $ujianStats['total'] . ')', 'grad' => 'from-indigo-600 to-violet-600'],
    ['id' => 'open', 'label' => 'Dibuka (' . $ujianStats['open'] . ')', 'grad' => 'from-emerald-500 to-teal-600'],
    ['id' => 'upcoming', 'label' => 'Belum Mulai (' . $ujianStats['upcoming'] . ')', 'grad' => 'from-amber-500 to-orange-500'],
    ['id' => 'ended', 'label' => 'Berakhir (' . $ujianStats['ended'] . ')', 'grad' => 'from-rose-500 to-red-600'],
    ['id' => 'inactive', 'label' => 'Nonaktif (' . $ujianStats['inactive'] . ')', 'grad' => 'from-slate-600 to-slate-700'],
];
?>
<div class="space-y-3.5">
  <!-- Hero Banner: Rose -> Orange -> Amber -->
  <div class="no-print relative overflow-hidden rounded-2xl bg-gradient-to-br from-rose-600 via-orange-500 to-amber-500 cbt-animated-gradient text-white px-4 py-3.5 md:px-5 md:py-4 shadow-md cbt-fade-up">
    <div aria-hidden="true" class="pointer-events-none absolute -top-14 -right-10 w-56 h-56 rounded-full bg-white/15 blur-2xl cbt-float-orb"></div>
    <div aria-hidden="true" class="pointer-events-none absolute -bottom-16 left-1/4 w-48 h-48 rounded-full bg-yellow-300/20 blur-2xl cbt-float-orb-reverse"></div>
    <div aria-hidden="true" class="pointer-events-none absolute inset-y-0 left-0 w-1/3 bg-gradient-to-r from-transparent via-white/10 to-transparent -skew-x-12 cbt-shimmer-sweep"></div>
    <div class="relative flex flex-wrap items-center justify-between gap-3">
      <div class="flex items-start gap-3 min-w-0 max-w-2xl">
        <div class="w-10 h-10 rounded-xl bg-white/20 border border-white/30 backdrop-blur-xs flex items-center justify-center shrink-0 mt-0.5 shadow-xs">
          <i data-lucide="calendar-days" class="w-5 h-5 text-white"></i>
        </div>
        <div class="min-w-0 space-y-0.5">
          <div class="flex flex-wrap items-center gap-2 text-[11px] font-medium text-rose-100">
            <span>Manajemen Ujian CBT</span>
            <span aria-hidden="true">&middot;</span>
            <span class="font-mono tabular-nums"><?= (int)$ujianStats['total'] ?> jadwal</span>
            <span aria-hidden="true">&middot;</span>
            <span class="font-mono tabular-nums"><?= (int)$ujianStats['open'] ?> dibuka</span>
            <span aria-hidden="true">&middot;</span>
            <span class="font-mono tabular-nums"><?= count($paketList) ?> paket soal</span>
          </div>
          <h2 class="text-lg md:text-xl font-bold tracking-tight text-white font-display"><?= e($pageTitle) ?></h2>
          <p class="text-xs text-orange-50/95 leading-snug"><?= e($pageDesc) ?></p>
        </div>
      </div>

      <div class="flex flex-wrap items-center gap-2 shrink-0">
        <a href="index.php?menu=ujian-cbt-daftar-peserta" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-white bg-white/15 hover:bg-white/25 border border-white/25 rounded-xl backdrop-blur-xs transition-colors whitespace-nowrap shrink-0">
          <i data-lucide="users" class="w-3.5 h-3.5"></i>
          Status Peserta
        </a>
        <a href="index.php?menu=ujian-cbt-daftar-soal" class="inline-flex items-center gap-1.5 px-3.5 py-1.5 text-xs font-bold text-rose-700 bg-white hover:bg-rose-50 rounded-xl shadow-sm transition-colors whitespace-nowrap shrink-0">
          <i data-lucide="book-open" class="w-3.5 h-3.5"></i>
          Bank Soal
        </a>
      </div>
    </div>
  </div>

  <!-- 4-Column Interactive KPI Filter Strip -->
  <div class="grid grid-cols-2 lg:grid-cols-4 gap-2.5 sm:gap-3">
    <?php foreach ($kpiCards as $idx => $kpi): ?>
      <?php $isInitialActive = ($kpi['key'] === 'ALL'); ?>
      <button
        type="button"
        data-ujian-status-filter="<?= e($kpi['key']) ?>"
        data-ujian-kpi-ring="<?= e($kpi['ring']) ?>"
        aria-pressed="<?= $isInitialActive ? 'true' : 'false' ?>"
        class="text-left bg-gradient-to-br <?= e($kpi['card']) ?> border rounded-2xl px-3.5 py-3 shadow-xs hover:shadow-sm transition-all cursor-pointer cbt-fade-up cbt-stagger-<?= (int)($idx + 1) ?><?= $isInitialActive ? ' ' . e($kpi['ring']) : '' ?>"
      >
        <div class="flex items-start justify-between gap-2">
          <div class="min-w-0">
            <div class="text-xs font-semibold truncate <?= e($kpi['titleCls']) ?>"><?= e($kpi['label']) ?></div>
            <div class="text-xl font-bold text-slate-900 font-mono tabular-nums mt-0.5"><?= (int)$kpi['value'] ?></div>
          </div>
          <span class="p-2 rounded-xl bg-gradient-to-br <?= e($kpi['iconBg']) ?> text-white shadow-xs shrink-0">
            <i data-lucide="<?= e($kpi['icon']) ?>" class="w-4 h-4"></i>
          </span>
        </div>
        <div class="mt-2 h-1.5 w-full rounded-full <?= e($kpi['barBg']) ?> overflow-hidden">
          <div class="h-full rounded-full bg-gradient-to-r <?= e($kpi['barFill']) ?> cbt-bar-grow" style="width: <?= min(100, (int)$kpi['pct']) ?>%"></div>
        </div>
      </button>
    <?php endforeach; ?>
  </div>

  <!-- Form Card: Aktifkan Jadwal Tes & Token Baru -->
  <form id="cbtAddUjian" class="bg-white border border-orange-200/80 rounded-2xl shadow-sm overflow-visible cbt-fade-up cbt-stagger-2">
    <div class="h-1 bg-gradient-to-r from-rose-500 via-orange-500 to-amber-400 rounded-t-2xl"></div>
    <div class="px-4 py-2.5 bg-gradient-to-r from-rose-50/85 via-orange-50/55 to-amber-50/45 border-b border-orange-100 flex flex-wrap items-center justify-between gap-2">
      <div class="flex items-center gap-2.5">
        <span class="w-7 h-7 rounded-lg bg-gradient-to-br from-rose-500 to-orange-500 text-white flex items-center justify-center shrink-0 shadow-xs">
          <i data-lucide="plus" class="w-4 h-4"></i>
        </span>
        <div>
          <h3 class="text-sm font-bold text-slate-900">Aktifkan Jadwal Tes &amp; Token Baru</h3>
          <p class="text-[11px] text-slate-600">Pilih jenis tes, paket soal, sasaran kelas, dan rentang waktu ujian.</p>
        </div>
      </div>
      <span class="text-[11px] font-medium text-orange-800 font-mono tabular-nums">Token otomatis 5 huruf saat diaktifkan</span>
    </div>

    <div class="p-4 space-y-3">
      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-2.5 items-end">
        <div>
          <label class="block text-[11px] font-semibold text-rose-900 mb-1">Jenis Tes</label>
          <select name="XKodeUjian" class="w-full bg-rose-50/35 border border-orange-200/90 px-3 py-2 rounded-xl text-xs sm:text-sm outline-none focus:bg-white focus:border-orange-500 focus:ring-2 focus:ring-orange-100">
            <?php foreach ($tesList as $t): ?>
              <?php
              $tKode = (string)($t['XKodeUjian'] ?? '');
              $tNama = (string)($t['XNamaUjian'] ?? '');
              ?>
              <option value="<?= e($tKode) ?>"><?= e($tKode . ' - ' . ($tNama !== '' ? $tNama : $tKode)) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div>
          <label class="block text-[11px] font-semibold text-rose-900 mb-1">Paket Soal</label>
          <select name="XKodeSoal" class="w-full bg-rose-50/35 border border-orange-200/90 px-3 py-2 rounded-xl text-xs sm:text-sm outline-none focus:bg-white focus:border-orange-500 focus:ring-2 focus:ring-orange-100" required>
            <?php if (count($paketList) === 0): ?>
              <option value="" disabled selected>Belum ada paket</option>
            <?php else: ?>
              <?php foreach ($paketList as $p): ?>
                <?php
                $pKode = (string)($p['XKodeSoal'] ?? '');
                $pNama = (string)($p['XPaketSoal'] ?? '');
                ?>
                <option value="<?= e($pKode) ?>"><?= e($pKode . ($pNama !== '' ? ' — ' . $pNama : '')) ?></option>
              <?php endforeach; ?>
            <?php endif; ?>
          </select>
        </div>
        <div>
          <label class="block text-[11px] font-semibold text-rose-900 mb-1">Tingkat Kelas</label>
          <select id="cbtUjianTingkat" name="XLevel" class="w-full bg-rose-50/35 border border-orange-200/90 px-3 py-2 rounded-xl text-xs sm:text-sm outline-none focus:bg-white focus:border-orange-500 focus:ring-2 focus:ring-orange-100" required>
            <?php if (count($tingkatSet) === 0): ?>
              <option value="" disabled selected>Belum ada tingkat</option>
            <?php else: ?>
              <?php foreach ($tingkatSet as $lvl): ?>
                <option value="<?= e($lvl) ?>"<?= $lvl === $defaultTingkat ? ' selected' : '' ?>><?= e($lvl) ?></option>
              <?php endforeach; ?>
            <?php endif; ?>
          </select>
        </div>
        <div class="relative" id="cbtUjianKelasWrap">
          <label class="block text-[11px] font-semibold text-rose-900 mb-1">Kelas Sasaran</label>
          <button type="button" id="cbtUjianKelasBtn" class="w-full bg-rose-50/35 border border-orange-200/90 px-3 py-2 rounded-xl text-xs sm:text-sm outline-none focus:bg-white focus:border-orange-500 focus:ring-2 focus:ring-orange-100 flex items-center justify-between gap-2 text-left cursor-pointer disabled:opacity-60 disabled:cursor-not-allowed">
            <span id="cbtUjianKelasLabel" class="truncate text-slate-400">Pilih Kelas</span>
            <i data-lucide="chevron-down" id="cbtUjianKelasChevron" class="w-4 h-4 text-orange-500 shrink-0 transition-transform"></i>
          </button>
          <div id="cbtUjianKelasMenu" class="hidden absolute z-40 left-0 right-0 mt-1.5 min-w-[220px] bg-white border border-orange-200 rounded-xl shadow-lg overflow-hidden">
            <div id="cbtUjianKelasActions" class="flex items-center justify-between gap-2 px-3 py-2 bg-orange-50/70 border-b border-orange-100 text-[11px] font-semibold">
              <button type="button" id="cbtUjianKelasAll" class="text-orange-700 hover:text-orange-900 cursor-pointer">Pilih Semua</button>
              <button type="button" id="cbtUjianKelasReset" class="text-slate-500 hover:text-rose-600 cursor-pointer">Reset</button>
            </div>
            <div id="cbtUjianKelasItems" class="max-h-56 overflow-y-auto py-1"></div>
          </div>
        </div>
      </div>

      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-2.5 items-end">
        <div>
          <label class="block text-[11px] font-semibold text-orange-900 mb-1">Tanggal Mulai</label>
          <input type="date" id="cbtAddTglMulai" name="XTglUjian" value="<?= e($todayIso) ?>" class="w-full bg-orange-50/30 border border-orange-200/90 px-3 py-2 rounded-xl text-xs sm:text-sm tabular-nums outline-none focus:bg-white focus:border-orange-500 focus:ring-2 focus:ring-orange-100" required>
        </div>
        <div>
          <label class="block text-[11px] font-semibold text-orange-900 mb-1">Waktu Mulai</label>
          <input type="time" id="cbtAddJamMulai" name="XJamUjian" value="07:00" class="w-full bg-orange-50/30 border border-orange-200/90 px-3 py-2 rounded-xl text-xs sm:text-sm tabular-nums outline-none focus:bg-white focus:border-orange-500 focus:ring-2 focus:ring-orange-100" required>
        </div>
        <div>
          <label class="block text-[11px] font-semibold text-orange-900 mb-1">Tanggal Akhir</label>
          <input type="date" id="cbtAddTglAkhir" name="XTglSelesai" min="<?= e($todayIso) ?>" value="<?= e($todayIso) ?>" class="w-full bg-orange-50/30 border border-orange-200/90 px-3 py-2 rounded-xl text-xs sm:text-sm tabular-nums outline-none focus:bg-white focus:border-orange-500 focus:ring-2 focus:ring-orange-100" required>
        </div>
        <div>
          <label class="block text-[11px] font-semibold text-orange-900 mb-1">Waktu Akhir</label>
          <input type="time" id="cbtAddJamAkhir" name="XBatasMasuk" value="23:59" class="w-full bg-orange-50/30 border border-orange-200/90 px-3 py-2 rounded-xl text-xs sm:text-sm tabular-nums outline-none focus:bg-white focus:border-orange-500 focus:ring-2 focus:ring-orange-100" required>
        </div>
        <div>
          <label class="block text-[11px] font-semibold text-orange-900 mb-1">Durasi</label>
          <input name="XLamaUjian" value="01:00:00" placeholder="01:00:00" class="w-full bg-orange-50/30 border border-orange-200/90 px-3 py-2 rounded-xl text-xs sm:text-sm font-mono tabular-nums outline-none focus:bg-white focus:border-orange-500 focus:ring-2 focus:ring-orange-100">
        </div>
        <button type="submit" class="inline-flex items-center justify-center gap-1.5 px-4 py-2 bg-gradient-to-r from-rose-600 via-orange-500 to-amber-500 hover:from-rose-700 hover:via-orange-600 hover:to-amber-600 text-white text-xs sm:text-sm font-bold rounded-xl shadow-xs transition-all cursor-pointer whitespace-nowrap">
          <i data-lucide="plus" class="w-4 h-4 shrink-0"></i> Aktifkan Tes
        </button>
      </div>

      <p id="cbtUjianKelasErr" class="hidden text-xs font-medium text-rose-600">Pilih minimal satu kelas sasaran.</p>
      <p id="cbtUjianSchedErr" class="hidden text-xs font-medium text-rose-600"></p>
      <div id="cbtUjianKelasChips" class="hidden flex flex-wrap items-center gap-1.5 pt-1"></div>
    </div>
  </form>

  <!-- Master Table Card: Daftar Jadwal Ujian & Token Aktif -->
  <div class="bg-white border border-indigo-200/80 rounded-2xl shadow-sm overflow-hidden cbt-fade-up cbt-stagger-3">
    <div class="h-1 bg-gradient-to-r from-indigo-500 via-sky-500 to-emerald-500"></div>
    <div class="px-4 py-3 bg-gradient-to-r from-indigo-50/75 via-sky-50/45 to-emerald-50/35 border-b border-indigo-100 flex flex-col lg:flex-row lg:items-center justify-between gap-2.5">
      <div class="flex items-center gap-2.5 min-w-0">
        <span class="w-8 h-8 rounded-xl bg-gradient-to-br from-indigo-500 to-sky-600 text-white flex items-center justify-center shrink-0 shadow-xs">
          <i data-lucide="key-round" class="w-4 h-4"></i>
        </span>
        <div class="min-w-0">
          <h3 class="text-sm font-bold text-slate-900">Daftar Jadwal Ujian &amp; Token Aktif</h3>
          <p id="cbtUjianCountSubtitle" class="text-[11px] text-slate-600 truncate">
            Menampilkan <span class="font-mono tabular-nums font-semibold text-indigo-800" id="cbtUjianVisibleCount"><?= (int)$ujianStats['total'] ?></span> dari <span class="font-mono tabular-nums font-semibold"><?= (int)$ujianStats['total'] ?></span> jadwal ujian.
          </p>
        </div>
      </div>

      <div class="flex flex-wrap items-center gap-2">
        <div class="inline-flex flex-wrap items-center gap-1 p-1 bg-slate-100/90 border border-slate-200/80 rounded-xl" role="tablist" aria-label="Filter status jadwal ujian">
          <?php foreach ($filterTabs as $ft): ?>
            <?php $ftActive = ($ft['id'] === 'ALL'); ?>
            <button
              type="button"
              data-ujian-status-filter="<?= e($ft['id']) ?>"
              data-ujian-tab-grad="<?= e($ft['grad']) ?>"
              aria-pressed="<?= $ftActive ? 'true' : 'false' ?>"
              class="px-2.5 py-1 text-xs font-semibold rounded-lg transition-all cursor-pointer whitespace-nowrap shrink-0 <?= $ftActive ? 'bg-gradient-to-r ' . e($ft['grad']) . ' text-white shadow-xs' : 'text-slate-600 hover:bg-white/80 hover:text-slate-900' ?>"
            ><?= e($ft['label']) ?></button>
          <?php endforeach; ?>
        </div>

        <div class="relative w-full sm:w-56">
          <i data-lucide="search" class="w-3.5 h-3.5 text-indigo-500 absolute left-2.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
          <input
            type="text"
            id="cbtUjianSearch"
            placeholder="Cari paket, mapel, token..."
            aria-label="Cari jadwal ujian"
            class="w-full pl-8 pr-7 py-1.5 text-xs bg-white border border-indigo-200/90 rounded-lg outline-none focus:ring-2 focus:ring-indigo-400 text-slate-800 placeholder:text-slate-400"
          >
          <button
            type="button"
            id="cbtUjianSearchClear"
            aria-label="Bersihkan pencarian"
            class="hidden absolute right-2 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 cursor-pointer"
          >
            <i data-lucide="x" class="w-3.5 h-3.5"></i>
          </button>
        </div>
      </div>
    </div>

    <div class="overflow-x-auto">
      <table class="w-full text-xs sm:text-sm text-left">
        <thead>
          <tr class="border-b border-indigo-100 bg-gradient-to-r from-indigo-50/70 via-sky-50/60 to-emerald-50/45 text-[11px] font-semibold text-indigo-950">
            <th class="py-2.5 px-3">Jenis</th>
            <th class="py-2.5 px-3">Paket &amp; Mapel</th>
            <th class="py-2.5 px-3">Kelas Sasaran</th>
            <th class="py-2.5 px-3">Jadwal &amp; Durasi</th>
            <th class="py-2.5 px-3">Token</th>
            <th class="py-2.5 px-3">Status</th>
            <th class="py-2.5 px-3 text-right">Aksi</th>
          </tr>
        </thead>
        <tbody id="cbtUjianTbody" class="divide-y divide-slate-100">
          <?php if (count($ujianRowsData) === 0): ?>
            <tr>
              <td colspan="7" class="px-4 py-10 text-center text-xs text-slate-500 bg-gradient-to-r from-indigo-50/30 via-slate-50/40 to-emerald-50/30">
                Belum ada jadwal ujian dibuat.
              </td>
            </tr>
          <?php else: ?>
            <?php foreach ($ujianRowsData as $row): ?>
              <tr
                data-ujian-row="1"
                data-row-state="<?= e($row['state']) ?>"
                data-row-search="<?= e($row['searchBlob']) ?>"
                class="<?= e($row['rowHover']) ?> transition-colors"
              >
                <td class="py-2.5 px-3 whitespace-nowrap">
                  <span class="font-bold text-xs sm:text-[13px] <?= e($row['typeColor']) ?>"><?= e($row['kodeUjian']) ?></span>
                </td>
                <td class="py-2.5 px-3">
                  <div class="font-mono text-xs font-bold text-slate-900"><?= e($row['kodeSoal']) ?></div>
                  <div class="text-[11px] text-slate-500"><?= e($row['mapelLabel']) ?></div>
                </td>
                <td class="py-2.5 px-3 text-xs text-slate-700 max-w-[210px]"><?= e($row['kelasText']) ?></td>
                <td class="py-2.5 px-3 text-[11px] sm:text-xs text-slate-600 tabular-nums space-y-0.5 whitespace-nowrap">
                  <div>
                    <span class="text-slate-400">Mulai:</span>
                    <span class="font-semibold text-slate-800"><?= e(cbtFormatDateIdShort($row['startDate'])) ?> &middot; <?= e($row['startTime']) ?></span>
                  </div>
                  <div>
                    <span class="text-slate-400">Akhir:</span>
                    <span class="font-semibold text-slate-800"><?= e(cbtFormatDateIdShort($row['endDate'])) ?> &middot; <?= e($row['endTime']) ?></span>
                  </div>
                  <div class="text-[11px] text-indigo-700 font-mono font-medium">Durasi <?= e($row['durasi']) ?></div>
                </td>
                <td class="py-2.5 px-3 whitespace-nowrap">
                  <div class="inline-flex items-center gap-1.5">
                    <span class="font-mono font-extrabold text-sm tracking-widest text-amber-900 bg-gradient-to-r from-amber-100 to-orange-100 border border-amber-200/90 px-2.5 py-1 rounded-lg tabular-nums"><?= e($row['token']) ?></span>
                    <button
                      type="button"
                      data-copy-token="<?= e($row['token']) ?>"
                      title="Salin token"
                      aria-label="Salin token <?= e($row['token']) ?>"
                      class="p-1.5 rounded-lg border bg-white hover:bg-amber-50 border-amber-200/80 text-amber-700 transition-colors cursor-pointer"
                    >
                      <i data-lucide="copy" class="w-3.5 h-3.5"></i>
                    </button>
                  </div>
                </td>
                <td class="py-2.5 px-3 whitespace-nowrap">
                  <span class="text-xs font-bold <?= e($row['badgeCls']) ?>"><?= e($row['badgeLabel']) ?></span>
                </td>
                <td class="py-2.5 px-3 text-right whitespace-nowrap">
                  <div class="inline-flex items-center gap-1">
                    <button type="button" data-edit-ujian="<?= (int)$row['urut'] ?>" class="px-2.5 py-1 text-xs font-semibold text-indigo-700 bg-indigo-50 hover:bg-indigo-100 border border-indigo-200/70 rounded-lg transition-colors cursor-pointer">Edit</button>
                    <button type="button" data-regen-ujian="<?= (int)$row['urut'] ?>" class="px-2.5 py-1 text-xs font-semibold text-sky-700 bg-sky-50 hover:bg-sky-100 border border-sky-200/70 rounded-lg transition-colors cursor-pointer">Token</button>
                    <button type="button" data-toggle-ujian="<?= (int)$row['urut'] ?>" class="px-2.5 py-1 text-xs font-semibold <?= $row['isAktif'] ? 'text-amber-800 bg-amber-50 hover:bg-amber-100 border border-amber-200/70' : 'text-emerald-700 bg-emerald-50 hover:bg-emerald-100 border border-emerald-200/70' ?> rounded-lg transition-colors cursor-pointer"><?= $row['isAktif'] ? 'Tutup' : 'Aktifkan' ?></button>
                    <button type="button" data-del-ujian="<?= (int)$row['urut'] ?>" class="px-2.5 py-1 text-xs font-semibold text-rose-600 hover:bg-rose-50 rounded-lg transition-colors cursor-pointer">Hapus</button>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
            <tr id="cbtUjianEmptyFilteredRow" class="hidden">
              <td colspan="7" class="px-4 py-10 text-center text-xs text-slate-500 bg-gradient-to-r from-indigo-50/30 via-slate-50/40 to-emerald-50/30">
                Tidak ada jadwal ujian yang sesuai dengan filter atau pencarian.
              </td>
            </tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<script>
(function () {
  const C = window.CBT_APP;
  const kelasListAll = <?= json_encode(array_values($kelasListAll), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
  const ujianList = <?= json_encode(array_values($ujianList), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
  const ujianTingkatList = <?= json_encode(array_values($tingkatSet), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
  const todayIso = <?= json_encode($todayIso) ?>;

  function getClassTingkat(k) {
    const raw = String((k && k.XKodeLevel) || '').trim();
    if (raw && raw.toUpperCase() !== 'ALL') return raw;
    const name = String((k && (k.XNamaKelas || k.XKodeKelas)) || '').trim();
    const m = name.match(/^(?:Kelas\s*)?(\d+|VII|VIII|IX|X|XI|XII)\b/i);
    return m ? m[1].toUpperCase() : (name || 'Umum');
  }

  function parseTargetKelas(raw) {
    const s = String(raw || '').trim();
    if (!s) return [];
    const upper = s.toUpperCase();
    if (upper === 'ALL' || upper === 'SEMUA') return ['ALL'];
    const seen = new Set();
    const out = [];
    s.split(/[,;]+/).forEach(function (part) {
      const t = part.trim();
      if (!t) return;
      const k = t.toUpperCase();
      if (!seen.has(k)) {
        seen.add(k);
        out.push(t);
      }
    });
    return out;
  }

  function getKelasName(kode) {
    const k = String(kode || '').trim();
    if (k.toUpperCase() === 'ALL' || k.toUpperCase() === 'SEMUA') return 'Semua Kelas';
    const found = kelasListAll.find(function (x) { return x.XKodeKelas === k; });
    return (found && found.XNamaKelas) || k;
  }

  function formatTargetKelas(raw) {
    const list = parseTargetKelas(raw);
    if (list.length === 0) return '-';
    if (list.includes('ALL')) return 'Semua Kelas';
    return list.map(getKelasName).join(', ');
  }

  function toTimeInputVal(raw, fallback) {
    const m = String(raw || '').trim().match(/^(\d{1,2}):(\d{2})/);
    if (!m) return fallback || '07:00';
    return String(Math.min(23, Math.max(0, Number(m[1])))).padStart(2, '0') + ':' + String(Math.min(59, Math.max(0, Number(m[2])))).padStart(2, '0');
  }

  function toTimeHms(raw, fallback) {
    const m = String(raw || '').trim().match(/^(\d{1,2}):(\d{2})(?::(\d{2}))?$/);
    if (!m) return fallback || '07:00:00';
    return String(Math.min(23, Math.max(0, Number(m[1])))).padStart(2, '0') + ':' +
      String(Math.min(59, Math.max(0, Number(m[2])))).padStart(2, '0') + ':' +
      String(Math.min(59, Math.max(0, Number(m[3] || 0)))).padStart(2, '0');
  }

  // Client-side status filter & live search
  let activeStatusFilter = 'ALL';
  const searchInp = document.getElementById('cbtUjianSearch');
  const searchClearBtn = document.getElementById('cbtUjianSearchClear');
  const visibleCountEl = document.getElementById('cbtUjianVisibleCount');
  const emptyFilteredRow = document.getElementById('cbtUjianEmptyFilteredRow');
  const kpiBtns = Array.from(document.querySelectorAll('[data-ujian-kpi-ring]'));
  const tabBtns = Array.from(document.querySelectorAll('[data-ujian-tab-grad]'));
  const ujianRows = Array.from(document.querySelectorAll('[data-ujian-row="1"]'));

  function syncFilterButtons() {
    kpiBtns.forEach(function (btn) {
      const key = btn.dataset.ujianStatusFilter || 'ALL';
      const ringClasses = String(btn.dataset.ujianKpiRing || '').trim().split(/\s+/).filter(Boolean);
      const active = key === activeStatusFilter;
      btn.setAttribute('aria-pressed', active ? 'true' : 'false');
      ringClasses.forEach(function (cls) {
        btn.classList.toggle(cls, active);
      });
    });
    tabBtns.forEach(function (btn) {
      const key = btn.dataset.ujianStatusFilter || 'ALL';
      const gradClasses = String(btn.dataset.ujianTabGrad || '').trim().split(/\s+/).filter(Boolean);
      const active = key === activeStatusFilter;
      btn.setAttribute('aria-pressed', active ? 'true' : 'false');
      if (active) {
        btn.classList.remove('text-slate-600', 'hover:bg-white/80', 'hover:text-slate-900');
        btn.classList.add('bg-gradient-to-r', 'text-white', 'shadow-xs');
        gradClasses.forEach(function (cls) { btn.classList.add(cls); });
      } else {
        btn.classList.remove('bg-gradient-to-r', 'text-white', 'shadow-xs');
        gradClasses.forEach(function (cls) { btn.classList.remove(cls); });
        btn.classList.add('text-slate-600', 'hover:bg-white/80', 'hover:text-slate-900');
      }
    });
  }

  function applyUjianFilters() {
    const q = searchInp ? String(searchInp.value || '').trim().toLowerCase() : '';
    if (searchClearBtn) searchClearBtn.classList.toggle('hidden', q === '');
    let visibleCount = 0;
    ujianRows.forEach(function (tr) {
      const st = String(tr.dataset.rowState || '');
      const blob = String(tr.dataset.rowSearch || '');
      const matchStatus = activeStatusFilter === 'ALL'
        ? true
        : activeStatusFilter === 'closed'
          ? (st === 'ended' || st === 'inactive')
          : st === activeStatusFilter;
      const matchSearch = q === '' || blob.indexOf(q) !== -1;
      const show = matchStatus && matchSearch;
      tr.classList.toggle('hidden', !show);
      if (show) visibleCount++;
    });
    if (visibleCountEl) visibleCountEl.textContent = String(visibleCount);
    if (emptyFilteredRow) emptyFilteredRow.classList.toggle('hidden', !(ujianRows.length > 0 && visibleCount === 0));
    syncFilterButtons();
  }

  kpiBtns.forEach(function (btn) {
    btn.onclick = function () {
      const key = btn.dataset.ujianStatusFilter || 'ALL';
      activeStatusFilter = (activeStatusFilter === key && key !== 'ALL') ? 'ALL' : key;
      applyUjianFilters();
    };
  });
  tabBtns.forEach(function (btn) {
    btn.onclick = function () {
      activeStatusFilter = btn.dataset.ujianStatusFilter || 'ALL';
      applyUjianFilters();
    };
  });
  if (searchInp) {
    searchInp.addEventListener('input', applyUjianFilters);
  }
  if (searchClearBtn && searchInp) {
    searchClearBtn.onclick = function () {
      searchInp.value = '';
      applyUjianFilters();
      searchInp.focus();
    };
  }

  // One-click token copy
  document.querySelectorAll('[data-copy-token]').forEach(function (btn) {
    let resetTimer = null;
    btn.onclick = function () {
      const tok = String(btn.dataset.copyToken || '').trim();
      if (!tok) return;
      if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(tok).catch(function () {});
      }
      btn.className = 'p-1.5 rounded-lg border bg-emerald-600 border-emerald-600 text-white transition-colors cursor-pointer';
      btn.setAttribute('title', 'Token disalin');
      btn.innerHTML = '<i data-lucide="check" class="w-3.5 h-3.5"></i>';
      C.refreshIcons();
      C.cbtFlash('Token ' + tok + ' berhasil disalin.');
      if (resetTimer) clearTimeout(resetTimer);
      resetTimer = setTimeout(function () {
        btn.className = 'p-1.5 rounded-lg border bg-white hover:bg-amber-50 border-amber-200/80 text-amber-700 transition-colors cursor-pointer';
        btn.setAttribute('title', 'Salin token');
        btn.innerHTML = '<i data-lucide="copy" class="w-3.5 h-3.5"></i>';
        C.refreshIcons();
      }, 1800);
    };
  });

  // Add form class multi-select picker
  let curTingkat = ujianTingkatList[0] || '';
  let selectedKelas = [];

  function getUjianKelasOptions() {
    return kelasListAll.filter(function (k) { return getClassTingkat(k) === curTingkat; });
  }

  function renderKelasPickerBody() {
    const kelasOptsCur = getUjianKelasOptions();
    selectedKelas = selectedKelas.filter(function (c) {
      return kelasOptsCur.some(function (k) { return k.XKodeKelas === c; });
    });
    const labelEl = document.getElementById('cbtUjianKelasLabel');
    const btnEl = document.getElementById('cbtUjianKelasBtn');
    const allBtnEl = document.getElementById('cbtUjianKelasAll');
    const actionsBarEl = document.getElementById('cbtUjianKelasActions');
    const listEl = document.getElementById('cbtUjianKelasItems');
    const chipsEl = document.getElementById('cbtUjianKelasChips');
    const errEl = document.getElementById('cbtUjianKelasErr');

    if (btnEl) btnEl.disabled = !curTingkat || kelasOptsCur.length === 0;
    if (allBtnEl) allBtnEl.textContent = curTingkat ? ('Pilih Semua (' + curTingkat + ')') : 'Pilih Semua';
    if (actionsBarEl) actionsBarEl.classList.toggle('hidden', kelasOptsCur.length === 0);

    if (labelEl) {
      if (selectedKelas.length === 0) {
        labelEl.textContent = curTingkat ? ('Pilih Kelas (' + curTingkat + ')') : 'Pilih Tingkat dulu';
        labelEl.className = 'truncate text-slate-400';
      } else if (kelasOptsCur.length > 0 && selectedKelas.length === kelasOptsCur.length) {
        labelEl.textContent = 'Semua Kelas ' + curTingkat + ' (' + selectedKelas.length + ')';
        labelEl.className = 'truncate text-slate-800 font-semibold';
      } else if (selectedKelas.length === 1) {
        labelEl.textContent = getKelasName(selectedKelas[0]);
        labelEl.className = 'truncate text-slate-800 font-semibold';
      } else {
        labelEl.textContent = selectedKelas.length + ' kelas dipilih';
        labelEl.className = 'truncate text-slate-800 font-semibold';
      }
    }

    if (btnEl && errEl && selectedKelas.length > 0) {
      btnEl.classList.remove('border-rose-400', 'bg-rose-50/70');
      errEl.classList.add('hidden');
    }

    if (listEl) {
      listEl.innerHTML = kelasOptsCur.length === 0
        ? '<div class="px-3 py-3 text-xs text-slate-400 text-center">Belum ada kelas pada tingkat ini</div>'
        : kelasOptsCur.map(function (k) {
            const checked = selectedKelas.includes(k.XKodeKelas);
            return '<button type="button" data-toggle-ujian-kls="' + C.esc(k.XKodeKelas) + '" class="w-full flex items-center gap-2.5 px-3 py-2 text-left text-xs transition-colors cursor-pointer ' + (checked ? 'bg-orange-50 text-orange-900 font-semibold' : 'text-slate-700 hover:bg-slate-50') + '">' +
              '<span class="w-4 h-4 rounded-md border flex items-center justify-center shrink-0 transition-colors ' + (checked ? 'bg-gradient-to-br from-rose-500 to-orange-500 border-orange-500 text-white' : 'border-slate-300 bg-white') + '">' +
              (checked ? '<i data-lucide="check" class="w-3 h-3"></i>' : '') +
              '</span><span class="truncate">' + C.esc(k.XNamaKelas || k.XKodeKelas) + '</span></button>';
          }).join('');
      listEl.querySelectorAll('[data-toggle-ujian-kls]').forEach(function (itemBtn) {
        itemBtn.onclick = function () {
          const code = itemBtn.dataset.toggleUjianKls;
          if (selectedKelas.includes(code)) {
            selectedKelas = selectedKelas.filter(function (x) { return x !== code; });
          } else {
            selectedKelas = selectedKelas.concat([code]);
          }
          renderKelasPickerBody();
        };
      });
    }

    if (chipsEl) {
      if (selectedKelas.length === 0) {
        chipsEl.innerHTML = '';
        chipsEl.classList.add('hidden');
      } else {
        chipsEl.classList.remove('hidden');
        chipsEl.innerHTML =
          '<span class="text-[11px] font-medium text-slate-500 mr-1">Target tingkat ' + C.esc(curTingkat) + ' (' + selectedKelas.length + ' kelas):</span>' +
          selectedKelas.map(function (code) {
            return '<button type="button" data-rm-ujian-kls="' + C.esc(code) + '" class="inline-flex items-center gap-1 bg-orange-50 hover:bg-rose-50 text-orange-800 hover:text-rose-700 border border-orange-200/80 px-2 py-0.5 rounded-lg text-xs font-semibold transition-colors cursor-pointer" title="Hapus ' + C.esc(getKelasName(code)) + '">' +
              '<span>' + C.esc(getKelasName(code)) + '</span><i data-lucide="x" class="w-3 h-3"></i>' +
              '</button>';
          }).join('');
        chipsEl.querySelectorAll('[data-rm-ujian-kls]').forEach(function (rmBtn) {
          rmBtn.onclick = function () {
            const code = rmBtn.dataset.rmUjianKls;
            selectedKelas = selectedKelas.filter(function (x) { return x !== code; });
            renderKelasPickerBody();
          };
        });
      }
    }
    C.refreshIcons();
  }

  renderKelasPickerBody();

  const tSel = document.getElementById('cbtUjianTingkat');
  const kBtn = document.getElementById('cbtUjianKelasBtn');
  const kMenu = document.getElementById('cbtUjianKelasMenu');
  const kChev = document.getElementById('cbtUjianKelasChevron');

  function setKelasMenuOpen(open) {
    if (!kMenu) return;
    kMenu.classList.toggle('hidden', !open);
    if (kChev) kChev.classList.toggle('rotate-180', open);
  }

  if (tSel) {
    tSel.onchange = function () {
      curTingkat = tSel.value;
      selectedKelas = [];
      const errEl = document.getElementById('cbtUjianKelasErr');
      if (errEl) errEl.classList.add('hidden');
      if (kBtn) kBtn.classList.remove('border-rose-400', 'bg-rose-50/70');
      setKelasMenuOpen(false);
      renderKelasPickerBody();
    };
  }
  if (kBtn && kMenu) {
    kBtn.onclick = function (ev) {
      ev.stopPropagation();
      if (kBtn.disabled) return;
      setKelasMenuOpen(kMenu.classList.contains('hidden'));
    };
  }
  const kAllBtn = document.getElementById('cbtUjianKelasAll');
  if (kAllBtn) {
    kAllBtn.onclick = function () {
      selectedKelas = getUjianKelasOptions().map(function (k) { return k.XKodeKelas; });
      renderKelasPickerBody();
    };
  }
  const kResetBtn = document.getElementById('cbtUjianKelasReset');
  if (kResetBtn) {
    kResetBtn.onclick = function () {
      selectedKelas = [];
      renderKelasPickerBody();
    };
  }
  document.addEventListener('mousedown', function (ev) {
    const wrap = document.getElementById('cbtUjianKelasWrap');
    if (wrap && kMenu && !wrap.contains(ev.target)) {
      setKelasMenuOpen(false);
    }
  });

  const addStartInp = document.getElementById('cbtAddTglMulai');
  const addEndInp = document.getElementById('cbtAddTglAkhir');
  const addStartTimeInp = document.getElementById('cbtAddJamMulai');
  const addEndTimeInp = document.getElementById('cbtAddJamAkhir');
  const addSchedErrEl = document.getElementById('cbtUjianSchedErr');
  if (addStartInp && addEndInp) {
    let prevStartVal = addStartInp.value;
    addStartInp.onchange = function () {
      const nextStart = addStartInp.value;
      addEndInp.min = nextStart || '';
      if (!addEndInp.value || addEndInp.value === prevStartVal || addEndInp.value < nextStart) {
        addEndInp.value = nextStart;
      }
      prevStartVal = nextStart;
      if (addSchedErrEl) addSchedErrEl.classList.add('hidden');
    };
  }
  [addEndInp, addStartTimeInp, addEndTimeInp].forEach(function (inp) {
    if (inp) inp.onchange = function () { if (addSchedErrEl) addSchedErrEl.classList.add('hidden'); };
  });

  const form = document.getElementById('cbtAddUjian');
  if (form) {
    form.onsubmit = async function (e) {
      e.preventDefault();
      if (addSchedErrEl) addSchedErrEl.classList.add('hidden');
      const errEl = document.getElementById('cbtUjianKelasErr');
      if (!curTingkat) {
        if (errEl) {
          errEl.textContent = 'Belum ada tingkat kelas yang tersedia.';
          errEl.classList.remove('hidden');
        }
        return;
      }
      if (selectedKelas.length === 0) {
        if (errEl) {
          errEl.textContent = 'Pilih minimal satu kelas pada tingkat ' + curTingkat + '.';
          errEl.classList.remove('hidden');
        }
        if (kBtn) kBtn.classList.add('border-rose-400', 'bg-rose-50/70');
        setKelasMenuOpen(true);
        return;
      }
      setKelasMenuOpen(false);
      const fd = new FormData(form);
      const payload = Object.fromEntries(fd.entries());
      const sDate = String(payload.XTglUjian || todayIso);
      const sTime = toTimeHms(payload.XJamUjian, '07:00:00');
      const eDate = String(payload.XTglSelesai || sDate);
      const eTime = toTimeHms(payload.XBatasMasuk, '23:59:00');
      if ((eDate + ' ' + eTime) < (sDate + ' ' + sTime)) {
        if (addSchedErrEl) {
          addSchedErrEl.textContent = 'Tanggal dan waktu akhir tidak boleh lebih awal dari tanggal dan waktu mulai.';
          addSchedErrEl.classList.remove('hidden');
        }
        return;
      }
      payload.XTglUjian = sDate;
      payload.XJamUjian = sTime;
      payload.XTglSelesai = eDate;
      payload.XBatasMasuk = eTime;
      payload.XLevel = curTingkat;
      payload.XKodeKelas = selectedKelas.join(', ');
      try {
        await C.cbtApi('save_ujian', { method: 'POST', body: JSON.stringify(payload) });
        C.cbtReloadWithFlash('Jadwal ujian baru berhasil diaktifkan.');
      } catch (err) {
        if (addSchedErrEl) {
          addSchedErrEl.textContent = (err && err.message) || 'Gagal menyimpan jadwal ujian.';
          addSchedErrEl.classList.remove('hidden');
        }
      }
    };
  }

  document.querySelectorAll('[data-edit-ujian]').forEach(function (btn) {
    btn.onclick = function () {
      const urut = Number(btn.dataset.editUjian);
      const u = ujianList.find(function (x) { return Number(x.Urut) === urut; });
      if (!u) return;
      const existingParsed = parseTargetKelas(u.XKodeKelas);
      const firstMatchedObj = existingParsed.length > 0 && !existingParsed.includes('ALL')
        ? kelasListAll.find(function (k) { return k.XKodeKelas === existingParsed[0]; })
        : null;
      let editTingkat = (firstMatchedObj ? getClassTingkat(firstMatchedObj) : '') ||
        (ujianTingkatList.includes(u.XLevel) ? u.XLevel : '') ||
        (ujianTingkatList[0] || '');
      const editSelected = new Set(
        existingParsed.includes('ALL')
          ? kelasListAll.filter(function (k) { return getClassTingkat(k) === editTingkat; }).map(function (k) { return k.XKodeKelas; })
          : existingParsed
      );
      const editStartDate = u.XTglUjian || todayIso;
      const editEndDate = String(u.XTglSelesai || '').trim() || editStartDate;

      const modal = document.createElement('div');
      modal.className = 'fixed inset-0 z-[110] bg-slate-900/45 backdrop-blur-[2px] flex items-center justify-center p-4';
      modal.innerHTML =
        '<form class="bg-white rounded-2xl shadow-2xl border border-orange-200 max-w-xl w-full max-h-[90vh] flex flex-col overflow-hidden">' +
        '<div class="h-1 bg-gradient-to-r from-rose-500 via-orange-500 to-amber-400"></div>' +
        '<div class="px-5 py-3.5 bg-gradient-to-r from-rose-50/85 via-orange-50/55 to-amber-50/45 border-b border-orange-100 flex items-center justify-between"><h4 class="font-bold text-base text-slate-900">Edit Jadwal Ujian (' + C.esc(u.XKodeSoal) + ')</h4><button type="button" data-close class="p-1 text-slate-400 hover:text-slate-700 rounded-lg cursor-pointer"><i data-lucide="x" class="w-4 h-4"></i></button></div>' +
        '<div class="p-5 overflow-y-auto space-y-4">' +
        '<div class="grid grid-cols-1 sm:grid-cols-2 gap-3">' +
        '<div><label class="block text-[11px] font-semibold text-orange-900 mb-1">Tanggal Mulai</label><input type="date" id="cbtEditTglMulai" name="XTglUjian" value="' + C.esc(editStartDate) + '" class="w-full bg-orange-50/30 border border-orange-200 rounded-xl px-3 py-2 text-sm tabular-nums outline-none focus:bg-white focus:border-orange-500" required></div>' +
        '<div><label class="block text-[11px] font-semibold text-orange-900 mb-1">Waktu Mulai</label><input type="time" id="cbtEditJamMulai" name="XJamUjian" value="' + C.esc(toTimeInputVal(u.XJamUjian, '07:00')) + '" class="w-full bg-orange-50/30 border border-orange-200 rounded-xl px-3 py-2 text-sm tabular-nums outline-none focus:bg-white focus:border-orange-500" required></div>' +
        '<div><label class="block text-[11px] font-semibold text-orange-900 mb-1">Tanggal Akhir</label><input type="date" id="cbtEditTglAkhir" name="XTglSelesai" min="' + C.esc(editStartDate) + '" value="' + C.esc(editEndDate) + '" class="w-full bg-orange-50/30 border border-orange-200 rounded-xl px-3 py-2 text-sm tabular-nums outline-none focus:bg-white focus:border-orange-500" required></div>' +
        '<div><label class="block text-[11px] font-semibold text-orange-900 mb-1">Waktu Akhir</label><input type="time" id="cbtEditJamAkhir" name="XBatasMasuk" value="' + C.esc(toTimeInputVal(u.XBatasMasuk, '23:59')) + '" class="w-full bg-orange-50/30 border border-orange-200 rounded-xl px-3 py-2 text-sm tabular-nums outline-none focus:bg-white focus:border-orange-500" required></div>' +
        '<div><label class="block text-[11px] font-semibold text-orange-900 mb-1">Durasi</label><input name="XLamaUjian" value="' + C.esc(u.XLamaUjian || '01:00:00') + '" class="w-full bg-orange-50/30 border border-orange-200 rounded-xl px-3 py-2 text-sm font-mono tabular-nums outline-none focus:bg-white focus:border-orange-500"></div>' +
        '<div><label class="block text-[11px] font-semibold text-orange-900 mb-1">Tingkat Kelas</label><select id="cbtEditUjianTingkat" name="XLevel" class="w-full bg-orange-50/30 border border-orange-200 rounded-xl px-3 py-2 text-sm outline-none focus:bg-white focus:border-orange-500">' +
        (ujianTingkatList.length === 0 ? '<option value="" disabled>Belum ada tingkat</option>' : ujianTingkatList.map(function (lvl) { return '<option value="' + C.esc(lvl) + '"' + (lvl === editTingkat ? ' selected' : '') + '>' + C.esc(lvl) + '</option>'; }).join('')) +
        '</select></div></div>' +
        '<p id="cbtEditUjianSchedErr" class="hidden text-xs font-medium text-rose-600"></p>' +
        '<div><div class="flex items-center justify-between gap-2 mb-1.5">' +
        '<label class="block text-[11px] font-semibold text-orange-900">Kelas Sasaran (<span id="cbtEditUjianKlsCount">0</span> dipilih)</label>' +
        '<div id="cbtEditUjianKlsActions" class="flex items-center gap-3 text-[11px] font-semibold">' +
        '<button type="button" data-edit-kls-all class="text-orange-700 hover:text-orange-900 cursor-pointer">Pilih Semua</button>' +
        '<button type="button" data-edit-kls-reset class="text-slate-500 hover:text-rose-600 cursor-pointer">Reset</button></div></div>' +
        '<div id="cbtEditUjianKlsGrid" class="grid grid-cols-2 sm:grid-cols-3 gap-1.5 max-h-48 overflow-y-auto p-2 bg-orange-50/30 border border-orange-200/80 rounded-xl"></div>' +
        '<p id="cbtEditUjianKlsErr" class="hidden text-xs font-medium text-rose-600 mt-1.5">Pilih minimal satu kelas sasaran.</p></div></div>' +
        '<div class="flex justify-end gap-2 px-5 py-3.5 border-t border-slate-100 bg-slate-50/70">' +
        '<button type="button" data-close class="px-4 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-200/70 rounded-xl cursor-pointer">Batal</button>' +
        '<button type="submit" class="px-4 py-2 text-xs font-bold text-white bg-gradient-to-r from-rose-600 via-orange-500 to-amber-500 hover:from-rose-700 hover:via-orange-600 hover:to-amber-600 rounded-xl shadow-xs cursor-pointer">Simpan Perubahan</button></div></form>';
      document.body.appendChild(modal);
      C.refreshIcons();

      function syncEditKelasUi() {
        const cbs = Array.from(modal.querySelectorAll('[data-edit-kls-cb]'));
        let count = 0;
        cbs.forEach(function (cb) {
          const lbl = cb.closest('label');
          if (cb.checked) {
            count++;
            if (lbl) lbl.className = 'flex items-center gap-2 px-2.5 py-1.5 rounded-lg text-xs cursor-pointer transition-colors bg-orange-100/80 text-orange-900 font-semibold border border-orange-300';
          } else {
            if (lbl) lbl.className = 'flex items-center gap-2 px-2.5 py-1.5 rounded-lg text-xs cursor-pointer transition-colors bg-white text-slate-700 border border-slate-200/70 hover:bg-slate-50';
          }
        });
        const cntEl = modal.querySelector('#cbtEditUjianKlsCount');
        if (cntEl) cntEl.textContent = String(count);
        const errEl = modal.querySelector('#cbtEditUjianKlsErr');
        if (errEl && count > 0) errEl.classList.add('hidden');
      }

      function renderEditKelasGrid() {
        const opts = kelasListAll.filter(function (k) { return getClassTingkat(k) === editTingkat; });
        const gridEl = modal.querySelector('#cbtEditUjianKlsGrid');
        const actEl = modal.querySelector('#cbtEditUjianKlsActions');
        if (actEl) actEl.classList.toggle('hidden', opts.length === 0);
        const allBtn = modal.querySelector('[data-edit-kls-all]');
        if (allBtn) allBtn.textContent = editTingkat ? ('Pilih Semua (' + editTingkat + ')') : 'Pilih Semua';
        if (gridEl) {
          gridEl.innerHTML = opts.length === 0
            ? '<div class="col-span-full text-xs text-slate-400 text-center py-2">Belum ada kelas pada tingkat ini</div>'
            : opts.map(function (k) {
                const isChk = editSelected.has(k.XKodeKelas);
                return '<label class="flex items-center gap-2 px-2.5 py-1.5 rounded-lg text-xs cursor-pointer transition-colors ' + (isChk ? 'bg-orange-100/80 text-orange-900 font-semibold border border-orange-300' : 'bg-white text-slate-700 border border-slate-200/70 hover:bg-slate-50') + '">' +
                  '<input type="checkbox" value="' + C.esc(k.XKodeKelas) + '" class="accent-orange-600 rounded" data-edit-kls-cb' + (isChk ? ' checked' : '') + '>' +
                  '<span class="truncate">' + C.esc(k.XNamaKelas || k.XKodeKelas) + '</span></label>';
              }).join('');
          gridEl.querySelectorAll('[data-edit-kls-cb]').forEach(function (cb) {
            cb.onchange = function () {
              if (cb.checked) editSelected.add(cb.value);
              else editSelected.delete(cb.value);
              syncEditKelasUi();
            };
          });
        }
        syncEditKelasUi();
      }

      renderEditKelasGrid();

      const editTingkatSel = modal.querySelector('#cbtEditUjianTingkat');
      if (editTingkatSel) {
        editTingkatSel.onchange = function () {
          editTingkat = editTingkatSel.value;
          editSelected.clear();
          const errEl = modal.querySelector('#cbtEditUjianKlsErr');
          if (errEl) errEl.classList.add('hidden');
          renderEditKelasGrid();
        };
      }
      const editAllBtn = modal.querySelector('[data-edit-kls-all]');
      if (editAllBtn) editAllBtn.onclick = function () {
        modal.querySelectorAll('[data-edit-kls-cb]').forEach(function (cb) { cb.checked = true; editSelected.add(cb.value); });
        syncEditKelasUi();
      };
      const editResetBtn = modal.querySelector('[data-edit-kls-reset]');
      if (editResetBtn) editResetBtn.onclick = function () {
        modal.querySelectorAll('[data-edit-kls-cb]').forEach(function (cb) { cb.checked = false; editSelected.delete(cb.value); });
        syncEditKelasUi();
      };
      const editStartInp = modal.querySelector('#cbtEditTglMulai');
      const editEndInp = modal.querySelector('#cbtEditTglAkhir');
      const editSchedErr = modal.querySelector('#cbtEditUjianSchedErr');
      if (editStartInp && editEndInp) {
        let prevEditStart = editStartInp.value;
        editStartInp.onchange = function () {
          const nextStart = editStartInp.value;
          editEndInp.min = nextStart || '';
          if (!editEndInp.value || editEndInp.value === prevEditStart || editEndInp.value < nextStart) {
            editEndInp.value = nextStart;
          }
          prevEditStart = nextStart;
          if (editSchedErr) editSchedErr.classList.add('hidden');
        };
      }

      modal.querySelectorAll('[data-close]').forEach(function (b) { b.onclick = function () { modal.remove(); }; });
      modal.querySelector('form').onsubmit = async function (ev) {
        ev.preventDefault();
        if (editSchedErr) editSchedErr.classList.add('hidden');
        const checkedKelas = Array.from(modal.querySelectorAll('[data-edit-kls-cb]:checked')).map(function (cb) { return cb.value; });
        if (checkedKelas.length === 0) {
          const errEl = modal.querySelector('#cbtEditUjianKlsErr');
          if (errEl) {
            errEl.textContent = editTingkat ? ('Pilih minimal satu kelas pada tingkat ' + editTingkat + '.') : 'Pilih minimal satu kelas sasaran.';
            errEl.classList.remove('hidden');
          }
          return;
        }
        const fd = new FormData(ev.target);
        const p = Object.fromEntries(fd.entries());
        const sDate = String(p.XTglUjian || todayIso);
        const sTime = toTimeHms(p.XJamUjian, '07:00:00');
        const eDate = String(p.XTglSelesai || sDate);
        const eTime = toTimeHms(p.XBatasMasuk, '23:59:00');
        if ((eDate + ' ' + eTime) < (sDate + ' ' + sTime)) {
          if (editSchedErr) {
            editSchedErr.textContent = 'Tanggal dan waktu akhir tidak boleh lebih awal dari tanggal dan waktu mulai.';
            editSchedErr.classList.remove('hidden');
          }
          return;
        }
        p.Urut = urut;
        p.XTglUjian = sDate;
        p.XJamUjian = sTime;
        p.XTglSelesai = eDate;
        p.XBatasMasuk = eTime;
        p.XLevel = editTingkat;
        p.XKodeKelas = checkedKelas.join(', ');
        try {
          await C.cbtApi('update_ujian', { method: 'POST', body: JSON.stringify(p) });
          modal.remove();
          C.cbtReloadWithFlash('Jadwal ujian berhasil diperbarui.');
        } catch (err) {
          if (editSchedErr) {
            editSchedErr.textContent = (err && err.message) || 'Gagal memperbarui jadwal ujian.';
            editSchedErr.classList.remove('hidden');
          }
        }
      };
    };
  });

  document.querySelectorAll('[data-regen-ujian]').forEach(function (btn) {
    btn.onclick = async function () {
      try {
        await C.cbtApi('regenerate_token', { method: 'POST', body: JSON.stringify({ Urut: Number(btn.dataset.regenUjian) }) });
        C.cbtReloadWithFlash('Token baru berhasil dibuat.');
      } catch (err) {
        C.cbtFlash((err && err.message) || 'Gagal membuat token baru.', 'error');
      }
    };
  });

  document.querySelectorAll('[data-toggle-ujian]').forEach(function (btn) {
    btn.onclick = async function () {
      try {
        await C.cbtApi('toggle_ujian', { method: 'POST', body: JSON.stringify({ Urut: Number(btn.dataset.toggleUjian) }) });
        C.cbtReloadWithFlash('Status jadwal ujian berhasil diperbarui.');
      } catch (err) {
        C.cbtFlash((err && err.message) || 'Gagal mengubah status jadwal.', 'error');
      }
    };
  });

  document.querySelectorAll('[data-del-ujian]').forEach(function (btn) {
    btn.onclick = function () {
      const urut = Number(btn.dataset.delUjian);
      const u = ujianList.find(function (x) { return Number(x.Urut) === urut; });
      C.cbtShowConfirmModal({
        title: 'Hapus Jadwal Ujian',
        itemName: u ? ('Token ' + u.XTokenUjian + ' · ' + u.XKodeSoal + ' (' + formatTargetKelas(u.XKodeKelas) + ')') : ('Jadwal #' + urut),
        message: 'Apakah Anda yakin ingin menghapus jadwal ujian ini?',
        onConfirm: async function () {
          await C.cbtApi('delete_ujian', { method: 'POST', body: JSON.stringify({ Urut: urut }) });
          C.cbtReloadWithFlash('Jadwal ujian dihapus.');
        }
      });
    };
  });
})();
</script>
