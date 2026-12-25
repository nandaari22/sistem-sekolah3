<?php
$parts = explode('-', $selectedMonth);
$yr = max(2000, min(2099, (int)($parts[0] ?? date('Y'))));
$mo = max(1, min(12, (int)($parts[1] ?? date('n'))));
$holidayData = ['year' => $yr, 'holidays' => [], 'source' => 'Offline'];
try {
    $holidayData = fetchIndonesianHolidays($yr, false);
} catch (Throwable $e) {}
$activeCalClassName = $filterClassId !== 'ALL'
    ? ('Kelas ' . ($classMap[$filterClassId]['name'] ?? '—'))
    : ($filterGrade !== 'ALL' ? ('Semua Kelas (' . $filterGrade . ')') : 'Semua Kelas');
$weekdayHeaderStyles = [
    'bg-indigo-100/90 text-indigo-900 border-indigo-200/80',
    'bg-sky-100/90 text-sky-900 border-sky-200/80',
    'bg-teal-100/90 text-teal-900 border-teal-200/80',
    'bg-emerald-100/90 text-emerald-900 border-emerald-200/80',
    'bg-amber-100/90 text-amber-900 border-amber-200/80',
    'bg-violet-100/90 text-violet-900 border-violet-200/80',
    'bg-rose-100 text-rose-800 border-rose-200',
];
?>
<!-- TAMPILAN KALENDER BERWARNA -->
<div class="space-y-2.5">
  <!-- RINGKASAN STATISTIK BULANAN BERWARNA -->
  <div id="cal-top-kpi-grid" class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3"></div>

  <!-- ERROR BANNER TANGGAL MERAH ONLINE -->
  <div id="cal-holiday-error" class="hidden px-4 py-2.5 rounded-xl border border-rose-200 bg-rose-50 text-xs text-rose-800 flex items-center justify-between gap-2">
    <div class="flex items-center gap-2">
      <i data-lucide="alert-circle" class="w-4 h-4 text-rose-600 shrink-0"></i>
      <span id="cal-holiday-error-text"></span>
    </div>
    <button type="button" onclick="refreshCalendarHolidays()" class="px-2.5 py-1 rounded-lg bg-white border border-rose-200 text-rose-700 font-semibold hover:bg-rose-100 cursor-pointer shrink-0">Coba Lagi</button>
  </div>

  <div class="grid grid-cols-1 xl:grid-cols-12 gap-2.5 items-start">
    <!-- 1. KARTU KALENDER PRESENSI BULANAN BERWARNA -->
    <div class="xl:col-span-7 bg-white border border-indigo-200/80 rounded-xl overflow-hidden shadow-xs">
      <div class="bg-gradient-to-r from-indigo-600 via-blue-600 to-teal-500 px-4 py-3.5 text-white flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-3 min-w-0">
          <div class="w-10 h-10 rounded-xl bg-white/15 border border-white/25 flex items-center justify-center shrink-0">
            <i data-lucide="calendar-days" class="w-5 h-5 text-white"></i>
          </div>
          <div class="min-w-0">
            <h3 class="text-base sm:text-lg font-extrabold tracking-tight text-white truncate"><?= e($formatMonthLabel($selectedMonth)) ?></h3>
            <div class="text-[11px] text-sky-100 flex items-center gap-1.5 truncate">
              <span><?= e($activeCalClassName) ?></span>
              <span aria-hidden="true">&middot;</span>
              <span id="cal-header-class-count" class="font-mono tabular-nums">0 kelas aktif</span>
            </div>
          </div>
        </div>

        <div class="flex flex-wrap items-center gap-1.5">
          <div class="inline-flex items-center rounded-xl bg-white/15 border border-white/20 p-0.5">
            <a href="index.php?menu=absensi-kalender&grade=<?= urlencode($filterGrade) ?>&classId=<?= urlencode($filterClassId) ?>&month=<?= urlencode($shiftMonth($selectedMonth, -1)) ?>" title="Bulan Sebelumnya" aria-label="Bulan Sebelumnya" class="p-1.5 hover:bg-white/20 text-white rounded-lg transition-colors">
              <i data-lucide="chevron-left" class="w-4 h-4"></i>
            </a>
            <a href="index.php?menu=absensi-kalender&grade=<?= urlencode($filterGrade) ?>&classId=<?= urlencode($filterClassId) ?>&month=<?= urlencode($defaultMonth) ?>" onclick="if (ABS_SELECTED_MONTH === <?= e(json_encode($defaultMonth)) ?>) { event.preventDefault(); selectCalendarDate(ABS_TODAY); }" class="px-2.5 py-1 text-[11px] font-bold rounded-lg transition-colors whitespace-nowrap <?= $selectedMonth === $defaultMonth ? 'bg-amber-400 text-amber-950 shadow-xs' : 'text-white hover:bg-white/20' ?>">
              Hari Ini
            </a>
            <a href="index.php?menu=absensi-kalender&grade=<?= urlencode($filterGrade) ?>&classId=<?= urlencode($filterClassId) ?>&month=<?= urlencode($shiftMonth($selectedMonth, 1)) ?>" title="Bulan Berikutnya" aria-label="Bulan Berikutnya" class="p-1.5 hover:bg-white/20 text-white rounded-lg transition-colors">
              <i data-lucide="chevron-right" class="w-4 h-4"></i>
            </a>
          </div>

          <div class="inline-flex items-center rounded-xl bg-white/15 border border-white/20 p-0.5">
            <button type="button" id="cal-btn-online" onclick="setCalendarMode('online')" title="Mode Online (Tanggal Merah Nasional)" class="inline-flex items-center gap-1 px-2.5 py-1 text-[11px] font-bold rounded-lg transition-colors cursor-pointer whitespace-nowrap bg-emerald-400 text-emerald-950 shadow-xs">
              <i data-lucide="wifi" class="w-3 h-3"></i>
              <span>Online</span>
            </button>
            <button type="button" id="cal-btn-offline" onclick="setCalendarMode('offline')" title="Mode Offline" class="inline-flex items-center gap-1 px-2.5 py-1 text-[11px] font-bold rounded-lg transition-colors cursor-pointer whitespace-nowrap text-white/90 hover:bg-white/15">
              <i data-lucide="wifi-off" class="w-3 h-3"></i>
              <span>Offline</span>
            </button>
          </div>

          <button type="button" id="cal-refresh-holiday-btn" onclick="refreshCalendarHolidays()" title="Perbarui Tanggal Merah" aria-label="Perbarui Tanggal Merah" class="p-2 text-white bg-white/15 hover:bg-white/25 border border-white/25 rounded-xl transition-colors cursor-pointer disabled:opacity-50">
            <i data-lucide="refresh-cw" class="w-3.5 h-3.5"></i>
          </button>
        </div>
      </div>

      <!-- Strip Filter Terisi / Kosong -->
      <div class="px-4 py-2.5 bg-gradient-to-r from-indigo-50/70 via-sky-50/60 to-emerald-50/70 border-b border-slate-200/80 flex flex-wrap items-center justify-between gap-2 text-[11px]">
        <div class="flex flex-wrap items-center gap-1.5">
          <button type="button" onclick="setCalFillFilter('ALL')" id="cal-filt-all" class="px-2.5 py-1 rounded-lg font-bold border transition-colors cursor-pointer whitespace-nowrap bg-indigo-600 text-white border-indigo-600 shadow-xs">Semua Tanggal</button>
          <button type="button" onclick="setCalFillFilter('FILLED')" id="cal-filt-filled" class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg font-bold border transition-colors cursor-pointer whitespace-nowrap bg-emerald-50 text-emerald-800 border-emerald-200 hover:bg-emerald-100">Sudah Terisi (0)</button>
          <button type="button" onclick="setCalFillFilter('EMPTY')" id="cal-filt-empty" class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg font-bold border transition-colors cursor-pointer whitespace-nowrap bg-amber-50 text-amber-900 border-amber-200 hover:bg-amber-100">Belum Terisi (0)</button>
        </div>
        <div id="cal-fill-summary-readout" class="text-[11px] font-medium text-slate-600 font-mono tabular-nums"></div>
      </div>

      <!-- GRID KALENDER BERWARNA -->
      <div class="p-3 sm:p-4 bg-gradient-to-b from-white via-slate-50/35 to-indigo-50/20">
        <div class="grid grid-cols-7 gap-1.5 mb-2">
          <?php foreach (['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'] as $idxDay => $wLabel): ?>
            <div class="text-center py-1.5 rounded-xl text-xs font-extrabold border shadow-2xs <?= $weekdayHeaderStyles[$idxDay] ?>"><?= $wLabel ?></div>
          <?php endforeach; ?>
        </div>
        <div id="calendar-grid-cells" class="grid grid-cols-7 gap-1.5"></div>
      </div>

      <!-- Footer Legenda + Daftar Hari Libur -->
      <div class="px-4 py-3 bg-slate-50/90 border-t border-slate-200/80 space-y-2.5">
        <div class="flex flex-wrap items-center justify-between gap-2 text-[11px] text-slate-700 font-medium">
          <div class="flex flex-wrap items-center gap-x-3.5 gap-y-1.5">
            <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-xs bg-emerald-500 inline-block"></span>100% Hadir / Lengkap</span>
            <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-xs bg-indigo-500 inline-block"></span>Terisi Sebagian</span>
            <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-xs bg-sky-500 inline-block"></span>Sakit (S)</span>
            <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-xs bg-amber-500 inline-block"></span>Izin (I)</span>
            <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-xs bg-rose-500 inline-block"></span>Alpha / Tanggal Merah</span>
            <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-xs border border-dashed border-slate-400 bg-white inline-block"></span>Belum Terisi</span>
          </div>
          <span class="text-[10px] text-slate-500">Klik tanggal untuk detail</span>
        </div>
        <div id="cal-month-holidays-bar" class="hidden pt-2 border-t border-slate-200/70 flex flex-wrap items-center gap-1.5"></div>
      </div>
    </div>

    <!-- 2. PANEL DETAIL TANGGAL TERPILIH -->
    <div class="xl:col-span-5 bg-white border border-slate-200/90 rounded-xl overflow-hidden shadow-xs">
      <div id="cal-detail-header" class="p-4 bg-gradient-to-r from-indigo-600 via-blue-600 to-sky-600 text-white space-y-3">
        <div class="flex items-start justify-between gap-2">
          <div>
            <div class="flex items-center gap-2">
              <div class="text-[11px] font-semibold text-white/85">Detail Tanggal Terpilih</div>
              <button type="button" id="cal-sync-toggle-btn" onclick="toggleCalendarAutoSync()" title="Pembaruan data otomatis aktif setiap 10 detik. Klik untuk menjeda." class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-md text-[10px] font-mono font-bold transition-all cursor-pointer border bg-white/20 hover:bg-white/30 border-white/30 text-white shadow-2xs">
                <i data-lucide="refresh-cw" class="w-2.5 h-2.5 shrink-0" id="cal-sync-spinner"></i>
                <span id="cal-sync-countdown">Auto-sync 10d</span>
                <span id="cal-sync-dot" class="w-1.5 h-1.5 rounded-full bg-emerald-300"></span>
              </button>
            </div>
            <h3 id="cal-detail-title" class="text-base sm:text-lg font-extrabold tracking-tight text-white mt-0.5"></h3>
          </div>
          <div class="flex items-center gap-1.5 shrink-0">
            <button type="button" id="cal-manual-sync-btn" onclick="triggerManualCalendarSync()" title="Segarkan data sekarang" aria-label="Segarkan data sekarang" class="p-1 hover:bg-white/20 text-white rounded-lg transition-colors cursor-pointer disabled:opacity-50">
              <i data-lucide="refresh-cw" class="w-3.5 h-3.5" id="cal-manual-spinner"></i>
            </button>
            <span id="cal-detail-iso" class="text-[11px] text-white font-mono tabular-nums bg-white/15 border border-white/25 px-2 py-0.5 rounded-lg shrink-0"></span>
          </div>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-2 text-xs text-white/95 font-medium">
          <div id="cal-detail-holiday-badge" class="flex flex-wrap items-center gap-2"></div>
          <span id="cal-last-sync-time" class="text-[10px] text-white/80 font-mono tabular-nums shrink-0"></span>
        </div>

        <?php if ($canManage): ?>
          <div class="grid grid-cols-2 gap-2 pt-0.5">
            <a id="cal-link-abs" href="index.php?menu=absensi-ketidakhadiran" class="inline-flex items-center justify-center gap-1.5 px-3 py-2 text-xs font-bold text-amber-950 bg-amber-300 hover:bg-amber-200 rounded-xl shadow-xs transition-colors">
              <i data-lucide="plus" class="w-3.5 h-3.5 shrink-0"></i>
              <span class="truncate">Catat S / I / A</span>
            </a>
            <a id="cal-link-full" href="index.php?menu=absensi-masuk-semua" class="inline-flex items-center justify-center gap-1.5 px-3 py-2 text-xs font-bold text-emerald-950 bg-emerald-300 hover:bg-emerald-200 rounded-xl shadow-xs transition-colors">
              <i data-lucide="check-circle-2" class="w-3.5 h-3.5 shrink-0"></i>
              <span class="truncate">Masuk Semua</span>
            </a>
          </div>
        <?php endif; ?>
      </div>

      <div class="p-4 space-y-2.5">
        <div id="cal-detail-mini-kpi" class="grid grid-cols-4 gap-2"></div>
        <div id="cal-class-status-section" class="hidden rounded-xl border border-slate-200/90 bg-slate-50/60 p-3 space-y-2.5"></div>

        <div class="space-y-2">
          <div class="flex items-center justify-between">
            <h4 id="cal-detail-full-title" class="text-xs font-bold text-emerald-900 flex items-center gap-1.5">
              <i data-lucide="check" class="w-3.5 h-3.5 text-emerald-600"></i>
              <span>Kelas Masuk Semua (0)</span>
            </h4>
          </div>
          <div id="cal-detail-full-list"></div>
        </div>

        <div class="space-y-2 pt-2 border-t border-slate-100">
          <div class="flex flex-wrap items-center justify-between gap-2">
            <h4 id="cal-detail-abs-title" class="text-xs font-bold text-slate-900 flex items-center gap-1.5">
              <i data-lucide="user-x" class="w-3.5 h-3.5 text-rose-600"></i>
              <span>Tidak Hadir (0)</span>
            </h4>
            <div id="cal-detail-abs-filters"></div>
          </div>
          <div id="cal-detail-abs-search-wrap" class="hidden relative">
            <i data-lucide="search" class="w-3 h-3 absolute left-2.5 top-1/2 -translate-y-1/2 text-slate-400"></i>
            <input type="text" id="cal-daily-search-input" oninput="setCalDailySearchQuery(this.value)" placeholder="Cari siswa..." class="w-full pl-7 pr-2.5 py-1.5 text-xs border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-indigo-500">
          </div>
          <div id="cal-detail-abs-list"></div>
        </div>
      </div>
    </div>
  </div>
</div>
