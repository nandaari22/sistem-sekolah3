<script>
let calSelectedDate = ABS_SELECTED_MONTH === ABS_TODAY.slice(0, 7) ? ABS_TODAY : `${ABS_SELECTED_MONTH}-01`;
let calMode = (typeof localStorage !== 'undefined' && localStorage.getItem('sksd_calendar_mode') === 'offline') ? 'offline' : 'online';
let calHolidayList = Array.isArray(ABS_CAL_HOLIDAYS_INIT.holidays) ? ABS_CAL_HOLIDAYS_INIT.holidays : [];
let calHolidayLoading = false;
let calFillFilter = 'ALL';
let calClassListFilter = 'ALL';
let calDailyStatusFilter = 'ALL';
let calDailySearchQuery = '';
let calAutoSyncEnabled = true;
let calAutoSyncCountdown = 10;
let calIsSyncing = false;
let calLastSyncAt = '';
let calSyncIntervalId = null;

function formatFullIndoDate(dateStr) {
  if (!dateStr) return '—';
  const [y, m, d] = dateStr.split('-').map(Number);
  const dt = new Date(y, (m || 1) - 1, d || 1);
  if (Number.isNaN(dt.getTime())) return dateStr;
  const days = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
  const months = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
  return `${days[dt.getDay()]}, ${d} ${months[(m || 1) - 1]} ${y}`;
}

function getCalHolidayMap() {
  const map = new Map();
  if (calMode !== 'online') return map;
  calHolidayList.forEach(h => {
    const prev = map.get(h.date) || [];
    prev.push(h);
    map.set(h.date, prev);
  });
  return map;
}

function setCalendarMode(mode) {
  calMode = mode;
  try { localStorage.setItem('sksd_calendar_mode', mode); } catch (e) {}
  updateCalModeButtons();
  renderCalendarSection();
  if (mode === 'online' && calHolidayList.length === 0) {
    refreshCalendarHolidays(false);
  }
}

function updateCalModeButtons() {
  const onBtn = document.getElementById('cal-btn-online');
  const offBtn = document.getElementById('cal-btn-offline');
  if (!onBtn || !offBtn) return;
  if (calMode === 'online') {
    onBtn.className = 'inline-flex items-center gap-1 px-2.5 py-1 text-[11px] font-bold rounded-lg transition-colors cursor-pointer whitespace-nowrap bg-emerald-400 text-emerald-950 shadow-xs';
    offBtn.className = 'inline-flex items-center gap-1 px-2.5 py-1 text-[11px] font-bold rounded-lg transition-colors cursor-pointer whitespace-nowrap text-white/90 hover:bg-white/15';
  } else {
    onBtn.className = 'inline-flex items-center gap-1 px-2.5 py-1 text-[11px] font-bold rounded-lg transition-colors cursor-pointer whitespace-nowrap text-white/90 hover:bg-white/15';
    offBtn.className = 'inline-flex items-center gap-1 px-2.5 py-1 text-[11px] font-bold rounded-lg transition-colors cursor-pointer whitespace-nowrap bg-amber-400 text-amber-950 shadow-xs';
  }
}

async function refreshCalendarHolidays(forceRefresh = true) {
  if (calHolidayLoading) return;
  calHolidayLoading = true;
  const refBtn = document.getElementById('cal-refresh-holiday-btn');
  if (refBtn) refBtn.disabled = true;
  const errBox = document.getElementById('cal-holiday-error');
  const errText = document.getElementById('cal-holiday-error-text');
  errBox?.classList.add('hidden');
  try {
    const yr = Number(ABS_SELECTED_MONTH.slice(0, 4)) || new Date().getFullYear();
    const res = await SKSD.get('holidays', { year: yr, refresh: forceRefresh ? '1' : '0' });
    calHolidayList = Array.isArray(res.holidays) ? res.holidays : [];
    if (res.error) {
      if (errText) errText.textContent = res.error;
      errBox?.classList.remove('hidden');
    }
    renderCalendarSection();
  } catch (err) {
    if (errText) errText.textContent = err.message || 'Gagal memuat kalender nasional.';
    errBox?.classList.remove('hidden');
  } finally {
    calHolidayLoading = false;
    if (refBtn) refBtn.disabled = false;
  }
}

function setCalFillFilter(filt) {
  calFillFilter = filt;
  renderCalendarSection();
}

function setCalClassListFilter(filt) {
  calClassListFilter = filt;
  renderCalendarDetail();
}

function setCalDailyStatusFilter(st) {
  calDailyStatusFilter = st;
  renderCalendarDetail();
}

function setCalDailySearchQuery(q) {
  calDailySearchQuery = q;
  renderCalendarDetail();
}

function selectCalendarDate(dateStr) {
  calSelectedDate = dateStr;
  calDailyStatusFilter = 'ALL';
  calDailySearchQuery = '';
  const inp = document.getElementById('cal-daily-search-input');
  if (inp) inp.value = '';
  renderCalendarSection();
}

function renderCalendarSection() {
  const grid = document.getElementById('calendar-grid-cells');
  if (!grid) return;

  updateCalModeButtons();
  const [yrStr, moStr] = ABS_SELECTED_MONTH.split('-');
  const year = Number(yrStr);
  const monthIdx = Number(moStr) - 1;
  const daysInMonth = new Date(year, monthIdx + 1, 0).getDate();
  const firstJsDay = new Date(year, monthIdx, 1).getDay();
  const offset = (firstJsDay + 6) % 7;

  let scopedClasses = getClassesForGrade(ABS_FILTER_GRADE);
  if (ABS_FILTER_CLASS !== 'ALL') {
    scopedClasses = scopedClasses.filter(c => c.id === ABS_FILTER_CLASS);
  }
  const scopedClassIds = new Set(scopedClasses.map(c => c.id));
  const totalCalClasses = scopedClasses.length;

  const hdrClassCnt = document.getElementById('cal-header-class-count');
  if (hdrClassCnt) hdrClassCnt.textContent = `${totalCalClasses} kelas aktif`;

  const monthAbsences = ABS_ABSENCES.filter(a => a.date.startsWith(ABS_SELECTED_MONTH) && scopedClassIds.has(a.classId));
  const monthFull = ABS_FULL.filter(f => f.date.startsWith(ABS_SELECTED_MONTH) && scopedClassIds.has(f.classId));
  const holidayMap = getCalHolidayMap();
  const monthHolidays = calMode === 'online' ? calHolidayList.filter(h => h.date.startsWith(ABS_SELECTED_MONTH)) : [];

  const filledDatesSet = new Set();
  monthAbsences.forEach(a => filledDatesSet.add(a.date));
  monthFull.forEach(f => filledDatesSet.add(f.date));

  let monthFilledCount = 0;
  let monthEmptyCount = 0;
  for (let day = 1; day <= daysInMonth; day++) {
    const ds = `${ABS_SELECTED_MONTH}-${String(day).padStart(2, '0')}`;
    const isSun = new Date(year, monthIdx, day).getDay() === 0;
    const isHol = holidayMap.has(ds);
    if (filledDatesSet.has(ds)) monthFilledCount++;
    else if (!isSun && !isHol) monthEmptyCount++;
  }

  const mS = monthAbsences.filter(a => a.status === 'Sakit').length;
  const mI = monthAbsences.filter(a => a.status === 'Izin').length;
  const mA = monthAbsences.filter(a => a.status === 'Alpha').length;
  const kpiGrid = document.getElementById('cal-top-kpi-grid');
  if (kpiGrid) {
    kpiGrid.innerHTML = `
      <div class="rounded-2xl border border-emerald-200 bg-gradient-to-br from-emerald-50 via-white to-teal-50 p-3.5 shadow-2xs">
        <div class="flex items-center justify-between text-[11px] font-bold text-emerald-700"><span>100% Hadir</span><i data-lucide="check-circle-2" class="w-4 h-4 text-emerald-600"></i></div>
        <div class="text-2xl font-extrabold font-mono tabular-nums text-emerald-950 mt-1">${monthFull.length}</div>
        <div class="text-[10px] text-emerald-700/80 mt-0.5">Rekam masuk semua</div>
      </div>
      <div class="rounded-2xl border border-sky-200 bg-gradient-to-br from-sky-50 via-white to-cyan-50 p-3.5 shadow-2xs">
        <div class="flex items-center justify-between text-[11px] font-bold text-sky-700"><span>Total Sakit</span><span class="w-2.5 h-2.5 rounded-full bg-sky-500"></span></div>
        <div class="text-2xl font-extrabold font-mono tabular-nums text-sky-950 mt-1">${mS}</div>
        <div class="text-[10px] text-sky-700/80 mt-0.5">Siswa izin sakit</div>
      </div>
      <div class="rounded-2xl border border-amber-200 bg-gradient-to-br from-amber-50 via-white to-yellow-50 p-3.5 shadow-2xs">
        <div class="flex items-center justify-between text-[11px] font-bold text-amber-700"><span>Total Izin</span><span class="w-2.5 h-2.5 rounded-full bg-amber-500"></span></div>
        <div class="text-2xl font-extrabold font-mono tabular-nums text-amber-950 mt-1">${mI}</div>
        <div class="text-[10px] text-amber-700/80 mt-0.5">Siswa izin resmi</div>
      </div>
      <div class="rounded-2xl border border-rose-200 bg-gradient-to-br from-rose-50 via-white to-pink-50 p-3.5 shadow-2xs">
        <div class="flex items-center justify-between text-[11px] font-bold text-rose-700"><span>Total Alpha</span><span class="w-2.5 h-2.5 rounded-full bg-rose-500"></span></div>
        <div class="text-2xl font-extrabold font-mono tabular-nums text-rose-950 mt-1">${mA}</div>
        <div class="text-[10px] text-rose-700/80 mt-0.5">Tanpa keterangan</div>
      </div>
      <div class="col-span-2 sm:col-span-1 rounded-2xl border border-indigo-200 bg-gradient-to-br from-indigo-50 via-white to-violet-50 p-3.5 shadow-2xs">
        <div class="flex items-center justify-between text-[11px] font-bold text-indigo-700"><span>Hari Terisi &amp; Libur</span><i data-lucide="calendar-days" class="w-4 h-4 text-indigo-600"></i></div>
        <div class="text-2xl font-extrabold font-mono tabular-nums text-indigo-950 mt-1">${monthFilledCount}<span class="text-sm font-semibold text-indigo-500"> / ${daysInMonth}</span></div>
        <div class="text-[10px] text-indigo-700/80 mt-0.5">${monthHolidays.length} libur &middot; ${monthEmptyCount} kosong</div>
      </div>
    `;
  }

  const bAll = document.getElementById('cal-filt-all');
  const bFill = document.getElementById('cal-filt-filled');
  const bEmp = document.getElementById('cal-filt-empty');
  if (bAll && bFill && bEmp) {
    bAll.className = 'px-2.5 py-1 rounded-lg font-bold border transition-colors cursor-pointer whitespace-nowrap ' +
      (calFillFilter === 'ALL' ? 'bg-indigo-600 text-white border-indigo-600 shadow-xs' : 'bg-white text-slate-700 border-slate-200 hover:bg-slate-50');
    bFill.textContent = `Sudah Terisi (${monthFilledCount})`;
    bFill.className = 'inline-flex items-center gap-1 px-2.5 py-1 rounded-lg font-bold border transition-colors cursor-pointer whitespace-nowrap ' +
      (calFillFilter === 'FILLED' ? 'bg-emerald-600 text-white border-emerald-600 shadow-xs' : 'bg-emerald-50 text-emerald-800 border-emerald-200 hover:bg-emerald-100');
    bEmp.textContent = `Belum Terisi (${monthEmptyCount})`;
    bEmp.className = 'inline-flex items-center gap-1 px-2.5 py-1 rounded-lg font-bold border transition-colors cursor-pointer whitespace-nowrap ' +
      (calFillFilter === 'EMPTY' ? 'bg-amber-500 text-white border-amber-500 shadow-xs' : 'bg-amber-50 text-amber-900 border-amber-200 hover:bg-amber-100');
  }
  const summaryReadout = document.getElementById('cal-fill-summary-readout');
  if (summaryReadout) {
    summaryReadout.innerHTML = `<span class="text-emerald-700 font-bold">${monthFilledCount} terisi</span> &bull; <span class="text-amber-700 font-bold">${monthEmptyCount} kosong</span>`;
  }

  let html = '';
  for (let i = 0; i < offset; i++) {
    html += '<div class="min-h-[88px] sm:min-h-[96px] rounded-2xl bg-slate-100/50 border border-dashed border-slate-200/70"></div>';
  }

  for (let day = 1; day <= daysInMonth; day++) {
    const dateStr = `${ABS_SELECTED_MONTH}-${String(day).padStart(2, '0')}`;
    const dow = new Date(year, monthIdx, day).getDay();
    const isSunday = dow === 0;
    const isFriday = dow === 5;
    const isSaturday = dow === 6;
    const isToday = dateStr === ABS_TODAY;
    const isSelected = dateStr === calSelectedDate;
    const dayHols = holidayMap.get(dateStr) || [];
    const isHoliday = dayHols.length > 0;
    const holTooltip = dayHols.map(h => h.name).join(' / ');

    const dayAbs = monthAbsences.filter(a => a.date === dateStr);
    const dayFull = monthFull.filter(f => f.date === dateStr);
    const sCnt = dayAbs.filter(a => a.status === 'Sakit').length;
    const iCnt = dayAbs.filter(a => a.status === 'Izin').length;
    const aCnt = dayAbs.filter(a => a.status === 'Alpha').length;
    const fCnt = dayFull.length;

    const absClasses = new Set(dayAbs.map(a => a.classId));
    const fullClasses = new Set(dayFull.map(f => f.classId));
    const recordedClassIds = new Set([...absClasses, ...fullClasses]);
    const recordedClassCount = totalCalClasses > 0
      ? scopedClasses.filter(c => recordedClassIds.has(c.id)).length
      : 0;
    const isAllRecorded = totalCalClasses > 0 && recordedClassCount >= totalCalClasses;
    const hasActivity = dayAbs.length > 0 || fCnt > 0;
    const isEmptyWorkday = !hasActivity && !isSunday && !isHoliday;

    let isDimmed = false;
    if (calFillFilter === 'FILLED' && !hasActivity) isDimmed = true;
    if (calFillFilter === 'EMPTY' && !isEmptyWorkday) isDimmed = true;

    let cellTone = 'bg-white border-slate-200/90 hover:border-indigo-300 hover:bg-indigo-50/30';
    if (isHoliday) {
      cellTone = 'bg-gradient-to-br from-rose-50 via-red-50/80 to-pink-50 border-rose-300/90 hover:border-rose-400';
    } else if (isSunday) {
      cellTone = 'bg-gradient-to-br from-rose-50/75 to-white border-rose-200/80 hover:border-rose-300';
    } else if (hasActivity) {
      if (aCnt > 0) cellTone = 'bg-gradient-to-br from-amber-50/60 via-white to-rose-50/60 border-amber-300/90 hover:border-amber-400';
      else if (fCnt > 0 && dayAbs.length === 0) cellTone = 'bg-gradient-to-br from-emerald-50 via-teal-50/60 to-white border-emerald-300 hover:border-emerald-400';
      else if (isAllRecorded) cellTone = 'bg-gradient-to-br from-sky-50/80 via-white to-emerald-50/70 border-teal-300 hover:border-teal-400';
      else cellTone = 'bg-gradient-to-br from-indigo-50/70 via-white to-sky-50/60 border-indigo-200 hover:border-indigo-400';
    } else if (isSaturday) {
      cellTone = 'bg-gradient-to-br from-violet-50/50 to-white border-violet-200/70 hover:border-violet-300';
    } else if (isFriday) {
      cellTone = 'bg-gradient-to-br from-teal-50/35 to-white border-slate-200/90 hover:border-teal-300';
    }

    const totalMarks = sCnt + iCnt + aCnt + fCnt;
    let barSvg = '';
    if (totalMarks > 0) {
      const fW = (fCnt / totalMarks) * 100;
      const sW = (sCnt / totalMarks) * 100;
      const iW = (iCnt / totalMarks) * 100;
      const aW = (aCnt / totalMarks) * 100;
      barSvg = `
        <svg viewBox="0 0 100 4" preserveAspectRatio="none" class="w-full h-1.5 rounded-full overflow-hidden bg-slate-100 block" aria-hidden="true">
          ${fCnt > 0 ? `<rect x="0" y="0" width="${fW}" height="4" fill="#10b981" />` : ''}
          ${sCnt > 0 ? `<rect x="${fW}" y="0" width="${sW}" height="4" fill="#0ea5e9" />` : ''}
          ${iCnt > 0 ? `<rect x="${fW + sW}" y="0" width="${iW}" height="4" fill="#f59e0b" />` : ''}
          ${aCnt > 0 ? `<rect x="${fW + sW + iW}" y="0" width="${aW}" height="4" fill="#f43f5e" />` : ''}
        </svg>
      `;
    }

    const dayNumClass = isToday
      ? 'bg-gradient-to-r from-indigo-600 to-blue-600 text-white shadow-xs'
      : (isHoliday || isSunday ? 'text-rose-700 bg-rose-100/80' : (hasActivity ? 'text-slate-900 bg-white/80' : 'text-slate-600'));

    const badges = [];
    if (sCnt > 0) badges.push(`<span class="px-1 py-0.5 rounded bg-sky-100 text-sky-900 border border-sky-200 leading-none">S${sCnt}</span>`);
    if (iCnt > 0) badges.push(`<span class="px-1 py-0.5 rounded bg-amber-100 text-amber-900 border border-amber-200 leading-none">I${iCnt}</span>`);
    if (aCnt > 0) badges.push(`<span class="px-1 py-0.5 rounded bg-rose-100 text-rose-900 border border-rose-200 leading-none">A${aCnt}</span>`);
    if (fCnt > 0) badges.push(`<span class="px-1 py-0.5 rounded bg-emerald-100 text-emerald-900 border border-emerald-200 leading-none">&check;${fCnt}</span>`);

    html += `
      <button type="button" onclick="selectCalendarDate('${dateStr}')" title="${escHtml(holTooltip || formatFullIndoDate(dateStr))}"
              class="min-h-[88px] sm:min-h-[96px] p-1.5 sm:p-2 rounded-2xl border text-left transition-all flex flex-col justify-between gap-1 cursor-pointer relative ${cellTone} ${isSelected ? 'ring-2 ring-indigo-600 ring-offset-1 shadow-md scale-[1.01] z-10' : 'shadow-2xs'} ${isDimmed ? 'opacity-30' : ''}">
        <div class="w-full flex items-start justify-between gap-1">
          <span class="inline-flex items-center justify-center min-w-[24px] h-6 px-1 rounded-lg text-xs font-extrabold font-mono tabular-nums ${dayNumClass}">${day}</span>
          ${isHoliday ? '<span class="w-2 h-2 rounded-full bg-rose-500 mt-1 shrink-0" title="Tanggal Merah"></span>' : ''}
          ${!isHoliday && hasActivity && totalCalClasses > 0 ? `<span class="text-[9px] font-bold font-mono tabular-nums px-1 py-0.5 rounded-md border leading-none ${isAllRecorded ? 'bg-emerald-100 text-emerald-800 border-emerald-200' : 'bg-indigo-100 text-indigo-800 border-indigo-200'}">${recordedClassCount}/${totalCalClasses}</span>` : ''}
        </div>
        <div class="w-full space-y-1">
          ${isHoliday && dayHols[0] ? `<div class="text-[9px] font-bold text-rose-700 leading-tight line-clamp-2">${escHtml(dayHols[0].name)}</div>` : ''}
          ${badges.length > 0 ? `<div class="flex flex-wrap items-center gap-0.5 text-[9px] font-mono tabular-nums font-bold">${badges.join('')}</div>` : ''}
          ${barSvg}
          ${!hasActivity && !isHoliday && !isSunday ? '<div class="text-[9px] text-slate-400 font-medium leading-none">Kosong</div>' : ''}
        </div>
      </button>
    `;
  }
  grid.innerHTML = html;

  const holBar = document.getElementById('cal-month-holidays-bar');
  if (holBar) {
    if (monthHolidays.length > 0) {
      holBar.innerHTML = '<span class="text-[11px] font-bold text-rose-700 flex items-center gap-1 mr-1"><i data-lucide="calendar-off" class="w-3.5 h-3.5"></i> Libur Bulan Ini:</span>' +
        monthHolidays.map(h => {
          const isCur = h.date === calSelectedDate;
          return `<button type="button" onclick="selectCalendarDate('${h.date}')" class="px-2 py-0.5 rounded-lg text-[10px] font-bold border transition-colors cursor-pointer ${isCur ? 'bg-rose-600 text-white border-rose-600' : 'bg-rose-50 text-rose-800 border-rose-200 hover:bg-rose-100'}">${escHtml(h.date.slice(8))} &bull; ${escHtml(h.name)}</button>`;
        }).join('');
      holBar.classList.remove('hidden');
    } else {
      holBar.classList.add('hidden');
      holBar.innerHTML = '';
    }
  }

  renderCalendarDetail();
  refreshIcons();
}

function renderCalendarDetail() {
  const titleEl = document.getElementById('cal-detail-title');
  if (!titleEl) return;

  let scopedClasses = getClassesForGrade(ABS_FILTER_GRADE);
  if (ABS_FILTER_CLASS !== 'ALL') {
    scopedClasses = scopedClasses.filter(c => c.id === ABS_FILTER_CLASS);
  }
  const scopedClassIds = new Set(scopedClasses.map(c => c.id));
  const holidayMap = getCalHolidayMap();
  const selHols = holidayMap.get(calSelectedDate) || [];
  const [sy, sm, sd] = calSelectedDate.split('-').map(Number);
  const selIsSun = new Date(sy, (sm || 1) - 1, sd || 1).getDay() === 0;

  const selAbs = ABS_ABSENCES.filter(a => a.date === calSelectedDate && scopedClassIds.has(a.classId));
  const selFull = ABS_FULL.filter(f => f.date === calSelectedDate && scopedClassIds.has(f.classId));

  const hdr = document.getElementById('cal-detail-header');
  if (hdr) {
    let grad = 'from-indigo-600 via-blue-600 to-sky-600';
    if (selHols.length > 0 || selIsSun) grad = 'from-rose-600 via-red-600 to-pink-600';
    else if (selFull.length > 0 && selAbs.length === 0) grad = 'from-emerald-600 via-teal-600 to-cyan-600';
    else if (selAbs.length > 0) grad = 'from-amber-500 via-orange-500 to-rose-500';
    hdr.className = `p-4 bg-gradient-to-r ${grad} text-white space-y-3`;
  }

  titleEl.textContent = formatFullIndoDate(calSelectedDate);
  const isoEl = document.getElementById('cal-detail-iso');
  if (isoEl) isoEl.textContent = calSelectedDate;

  const holBadge = document.getElementById('cal-detail-holiday-badge');
  if (holBadge) {
    if (selHols.length > 0) {
      holBadge.innerHTML = `<span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-lg bg-white/20 border border-white/30"><i data-lucide="calendar-off" class="w-3 h-3"></i> ${escHtml(selHols.map(h => h.name).join(' · '))}</span>`;
    } else if (selIsSun) {
      holBadge.innerHTML = '<span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-lg bg-white/20 border border-white/30">Hari Minggu (Akhir Pekan)</span>';
    } else if (selAbs.length === 0 && selFull.length === 0) {
      holBadge.innerHTML = '<span class="text-white/85">Belum ada data kehadiran di tanggal ini</span>';
    } else {
      holBadge.innerHTML = '<span class="text-white/95">Hari KBM Aktif</span>';
    }
  }

  const syncTimeEl = document.getElementById('cal-last-sync-time');
  if (syncTimeEl) syncTimeEl.textContent = calLastSyncAt ? `Diperbarui ${calLastSyncAt}` : '';

  const linkAbs = document.getElementById('cal-link-abs');
  const linkFull = document.getElementById('cal-link-full');
  const qParams = `&date=${encodeURIComponent(calSelectedDate)}&grade=${encodeURIComponent(ABS_FILTER_GRADE)}&classId=${encodeURIComponent(ABS_FILTER_CLASS)}`;
  if (linkAbs) linkAbs.href = 'index.php?menu=absensi-ketidakhadiran' + qParams;
  if (linkFull) linkFull.href = 'index.php?menu=absensi-masuk-semua' + qParams;

  const sCnt = selAbs.filter(a => a.status === 'Sakit').length;
  const iCnt = selAbs.filter(a => a.status === 'Izin').length;
  const aCnt = selAbs.filter(a => a.status === 'Alpha').length;
  const kpiEl = document.getElementById('cal-detail-mini-kpi');
  if (kpiEl) {
    kpiEl.innerHTML = `
      <div class="rounded-xl border border-emerald-200 bg-emerald-50/80 p-2 text-center">
        <div class="text-[10px] font-bold text-emerald-700">Masuk 100%</div>
        <div class="text-base font-extrabold font-mono tabular-nums text-emerald-950">${selFull.length}</div>
      </div>
      <div class="rounded-xl border border-sky-200 bg-sky-50/80 p-2 text-center">
        <div class="text-[10px] font-bold text-sky-700">Sakit</div>
        <div class="text-base font-extrabold font-mono tabular-nums text-sky-950">${sCnt}</div>
      </div>
      <div class="rounded-xl border border-amber-200 bg-amber-50/80 p-2 text-center">
        <div class="text-[10px] font-bold text-amber-700">Izin</div>
        <div class="text-base font-extrabold font-mono tabular-nums text-amber-950">${iCnt}</div>
      </div>
      <div class="rounded-xl border border-rose-200 bg-rose-50/80 p-2 text-center">
        <div class="text-[10px] font-bold text-rose-700">Alpha</div>
        <div class="text-base font-extrabold font-mono tabular-nums text-rose-950">${aCnt}</div>
      </div>
    `;
  }

  // Status Data Kelas
  const clsStatusWrap = document.getElementById('cal-class-status-section');
  if (clsStatusWrap) {
    if (scopedClasses.length > 0) {
      const fullSet = new Set(selFull.map(f => f.classId));
      const absByCls = new Map();
      selAbs.forEach(a => absByCls.set(a.classId, (absByCls.get(a.classId) || 0) + 1));
      const statuses = scopedClasses.map(cls => {
        const isFull = fullSet.has(cls.id);
        const aC = absByCls.get(cls.id) || 0;
        return { cls, isFull, aC, hasData: isFull || aC > 0 };
      });
      const recCnt = statuses.filter(x => x.hasData).length;
      const empCnt = statuses.length - recCnt;
      const pct = Math.round((recCnt / Math.max(1, statuses.length)) * 100);
      const disp = statuses.filter(x => calClassListFilter === 'ALL' ? true : (calClassListFilter === 'FILLED' ? x.hasData : !x.hasData));
      clsStatusWrap.classList.remove('hidden');
      clsStatusWrap.innerHTML = `
        <div class="flex flex-wrap items-center justify-between gap-2">
          <div class="text-xs font-bold text-slate-800 flex items-center gap-1.5">
            <i data-lucide="school" class="w-3.5 h-3.5 text-indigo-600"></i>
            <span>Status Data Kelas (${recCnt}/${statuses.length})</span>
          </div>
          <div class="inline-flex rounded-lg border border-slate-200 bg-white p-0.5 text-[10px] font-bold">
            <button type="button" onclick="setCalClassListFilter('ALL')" class="px-2 py-0.5 rounded-md cursor-pointer ${calClassListFilter === 'ALL' ? 'bg-indigo-600 text-white' : 'text-slate-600 hover:bg-slate-100'}">Semua (${statuses.length})</button>
            <button type="button" onclick="setCalClassListFilter('FILLED')" class="px-2 py-0.5 rounded-md cursor-pointer ${calClassListFilter === 'FILLED' ? 'bg-emerald-600 text-white' : 'text-emerald-700 hover:bg-emerald-50'}">Terisi (${recCnt})</button>
            <button type="button" onclick="setCalClassListFilter('EMPTY')" class="px-2 py-0.5 rounded-md cursor-pointer ${calClassListFilter === 'EMPTY' ? 'bg-amber-500 text-white' : 'text-amber-700 hover:bg-amber-50'}">Belum (${empCnt})</button>
          </div>
        </div>
        <div class="w-full h-1.5 rounded-full bg-slate-200 overflow-hidden"><div class="h-full bg-gradient-to-r from-indigo-500 via-sky-500 to-emerald-500" style="width:${pct}%"></div></div>
        <div class="max-h-40 overflow-y-auto space-y-1.5 pr-0.5">
          ${disp.length === 0 ? '<div class="text-[11px] text-slate-500 text-center py-2">Tidak ada kelas pada filter ini.</div>' : disp.map(it => {
            const cQ = `&date=${encodeURIComponent(calSelectedDate)}&grade=${encodeURIComponent(it.cls.gradeLevel)}&classId=${encodeURIComponent(it.cls.id)}`;
            return `
              <div class="px-2.5 py-1.5 rounded-lg border text-xs flex items-center justify-between gap-2 ${it.isFull ? 'bg-emerald-50/70 border-emerald-200 text-emerald-900' : (it.aC > 0 ? 'bg-amber-50/70 border-amber-200 text-amber-900' : 'bg-white border-slate-200 text-slate-700')}">
                <div class="flex items-center gap-2 min-w-0">
                  <span class="w-2 h-2 rounded-full shrink-0 ${it.isFull ? 'bg-emerald-500' : (it.aC > 0 ? 'bg-amber-500' : 'bg-slate-300')}"></span>
                  <span class="font-bold truncate">${escHtml(it.cls.name)}</span>
                  <span class="text-[10px] text-slate-500 font-medium">${escHtml(it.cls.gradeLevel)}</span>
                </div>
                ${it.isFull ? '<span class="text-[10px] font-bold text-emerald-700 whitespace-nowrap">100% Hadir</span>' : (it.aC > 0 ? `<span class="text-[10px] font-bold text-amber-800 whitespace-nowrap">${it.aC} Tidak Hadir</span>` : (ABS_CAN_MANAGE ? `<div class="flex items-center gap-1 shrink-0"><a href="index.php?menu=absensi-ketidakhadiran${cQ}" class="px-1.5 py-0.5 rounded bg-amber-100 hover:bg-amber-200 text-amber-900 text-[10px] font-bold">+S/I/A</a><a href="index.php?menu=absensi-masuk-semua${cQ}" class="px-1.5 py-0.5 rounded bg-emerald-100 hover:bg-emerald-200 text-emerald-900 text-[10px] font-bold">&check;100%</a></div>` : '<span class="text-[10px] text-slate-400">Belum diisi</span>'))}
              </div>
            `;
          }).join('')}
        </div>
      `;
    } else {
      clsStatusWrap.classList.add('hidden');
    }
  }

  // Kelas Masuk Semua
  const fullTitle = document.getElementById('cal-detail-full-title');
  const fullList = document.getElementById('cal-detail-full-list');
  if (fullTitle) fullTitle.innerHTML = `<i data-lucide="check" class="w-3.5 h-3.5 text-emerald-600"></i> <span>Kelas Masuk Semua (${selFull.length})</span>`;
  if (fullList) {
    if (selFull.length === 0) {
      fullList.innerHTML = '<div class="text-xs text-slate-500 bg-slate-50 border border-dashed border-slate-200 rounded-xl p-3 text-center">Belum ada kelas tercatat masuk 100% pada tanggal ini.</div>';
    } else {
      fullList.innerHTML = '<div class="space-y-1.5 max-h-44 overflow-y-auto pr-0.5">' + selFull.map(item => {
        const cls = ABS_CLASSES.find(c => c.id === item.classId);
        return `
          <div class="p-2.5 rounded-xl bg-gradient-to-r from-emerald-50 to-teal-50/70 border border-emerald-200 flex items-center justify-between gap-2">
            <div>
              <div class="text-xs font-bold text-emerald-950">${escHtml(cls ? cls.name : '—')}</div>
              <div class="text-[11px] text-emerald-700">${item.totalStudents} siswa hadir penuh &bull; ${escHtml(item.recordedBy)}</div>
            </div>
            ${ABS_IS_ADMIN ? `<button type="button" onclick="confirmDeleteFullCal('${escHtml(item.id)}','${escHtml(cls ? cls.name : '')}','${escHtml(item.date)}')" class="p-1.5 text-rose-600 hover:bg-rose-100 rounded-lg cursor-pointer" title="Hapus"><i data-lucide="trash-2" class="w-3.5 h-3.5"></i></button>` : ''}
          </div>
        `;
      }).join('') + '</div>';
    }
  }

  // Siswa Tidak Hadir
  const absTitle = document.getElementById('cal-detail-abs-title');
  const absFilters = document.getElementById('cal-detail-abs-filters');
  const absSearchWrap = document.getElementById('cal-detail-abs-search-wrap');
  const absList = document.getElementById('cal-detail-abs-list');
  if (absTitle) absTitle.innerHTML = `<i data-lucide="user-x" class="w-3.5 h-3.5 text-rose-600"></i> <span>Tidak Hadir (${selAbs.length})</span>`;
  if (absFilters) {
    if (selAbs.length > 0) {
      const fMap = [['ALL', 'Semua'], ['Sakit', 'Sakit'], ['Izin', 'Izin'], ['Alpha', 'Alpha']];
      absFilters.innerHTML = '<div class="flex flex-wrap items-center gap-1">' + fMap.map(([key, lbl]) => {
        const active = calDailyStatusFilter === key;
        const activeCls = key === 'ALL' ? 'bg-indigo-600 text-white border-indigo-600'
          : (key === 'Sakit' ? 'bg-sky-600 text-white border-sky-600'
          : (key === 'Izin' ? 'bg-amber-500 text-white border-amber-500'
          : 'bg-rose-600 text-white border-rose-600'));
        return `<button type="button" onclick="setCalDailyStatusFilter('${key}')" class="px-2 py-0.5 text-[10px] font-bold rounded-md border transition-colors cursor-pointer ${active ? activeCls : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-50'}">${lbl}</button>`;
      }).join('') + '</div>';
    } else {
      absFilters.innerHTML = '';
    }
  }
  if (absSearchWrap) absSearchWrap.classList.toggle('hidden', selAbs.length <= 4);

  if (absList) {
    const q = calDailySearchQuery.trim().toLowerCase();
    const filtered = selAbs.filter(a => {
      if (calDailyStatusFilter !== 'ALL' && a.status !== calDailyStatusFilter) return false;
      if (!q) return true;
      const stu = ABS_STUDENTS.find(s => s.id === a.studentId);
      const cls = ABS_CLASSES.find(c => c.id === a.classId);
      return `${stu ? stu.name : ''} ${stu ? stu.nis : ''} ${cls ? cls.name : ''} ${a.note || ''}`.toLowerCase().includes(q);
    });

    if (selAbs.length === 0) {
      absList.innerHTML = '<div class="text-xs text-slate-500 bg-slate-50 border border-dashed border-slate-200 rounded-xl p-3 text-center">Tidak ada siswa yang dicatat Sakit, Izin, atau Alpha pada tanggal ini.</div>';
    } else if (filtered.length === 0) {
      absList.innerHTML = '<div class="text-xs text-slate-500 text-center py-4">Tidak ada data sesuai filter status / pencarian.</div>';
    } else {
      absList.innerHTML = '<div class="space-y-1.5 max-h-64 overflow-y-auto pr-0.5">' + filtered.map(a => {
        const stu = ABS_STUDENTS.find(s => s.id === a.studentId);
        const cls = ABS_CLASSES.find(c => c.id === a.classId);
        const sName = stu ? stu.name : 'Siswa Dihapus';
        const initials = sName.split(/\s+/).filter(Boolean).slice(0, 2).map(w => w[0] ? w[0].toUpperCase() : '').join('') || '?';
        const stRow = a.status === 'Sakit' ? 'bg-sky-50/75 border-sky-200' : (a.status === 'Izin' ? 'bg-amber-50/75 border-amber-200' : 'bg-rose-50/75 border-rose-200');
        const stAv = a.status === 'Sakit' ? 'bg-sky-600 text-white' : (a.status === 'Izin' ? 'bg-amber-500 text-white' : 'bg-rose-600 text-white');
        const stBadge = a.status === 'Sakit' ? 'bg-sky-100 text-sky-800 border-sky-200' : (a.status === 'Izin' ? 'bg-amber-100 text-amber-800 border-amber-200' : 'bg-rose-100 text-rose-800 border-rose-200');
        return `
          <div class="p-2.5 rounded-xl border flex items-start justify-between gap-2 ${stRow}">
            <div class="flex items-start gap-2.5 min-w-0">
              <div class="w-8 h-8 rounded-lg flex items-center justify-center text-[11px] font-extrabold shrink-0 ${stAv}">${escHtml(initials)}</div>
              <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-1.5">
                  <span class="text-xs font-bold text-slate-900 truncate">${escHtml(sName)}</span>
                  <span class="px-1.5 py-0.5 rounded-md text-[10px] font-bold border ${stBadge}">${escHtml(a.status)}</span>
                </div>
                <div class="text-[11px] text-slate-600 font-medium">${escHtml(cls ? cls.name : '—')} &bull; NIS ${escHtml(stu ? stu.nis : '—')}</div>
                ${a.note ? `<div class="text-[11px] text-slate-500 mt-0.5">${escHtml(a.note)}</div>` : ''}
              </div>
            </div>
            ${ABS_IS_ADMIN ? `<button type="button" onclick="confirmDeleteAbsCal('${escHtml(a.id)}','${escHtml(sName)}','${escHtml(a.status)}','${escHtml(a.date)}')" class="p-1 text-rose-600 hover:bg-rose-100 rounded-lg cursor-pointer shrink-0" title="Hapus"><i data-lucide="trash-2" class="w-3.5 h-3.5"></i></button>` : ''}
          </div>
        `;
      }).join('') + '</div>';
    }
  }
  refreshIcons();
}

function confirmDeleteFullCal(id, className, dateStr) {
  SKSD.confirmModal({
    title: 'Hapus Catatan Kelas Masuk Semua',
    messageHtml: `Hapus catatan kelas <strong>${escHtml(className)}</strong> Masuk Semua (100%) tanggal <strong>${escHtml(dateStr)}</strong>?`,
    confirmText: 'Ya, Hapus',
    onConfirm: async () => {
      await SKSD.post('full_attendance_delete', { id });
      ABS_FULL = ABS_FULL.filter(f => f.id !== id);
      SKSD.toast('Catatan kelas masuk semua berhasil dihapus.', 'success');
      renderCalendarSection();
    },
  });
}

function confirmDeleteAbsCal(id, studentName, status, dateStr) {
  SKSD.confirmModal({
    title: 'Hapus Catatan Ketidakhadiran',
    messageHtml: `Hapus catatan <strong>${escHtml(status)}</strong> untuk <strong>${escHtml(studentName)}</strong> pada tanggal <strong>${escHtml(dateStr)}</strong>?`,
    confirmText: 'Ya, Hapus',
    onConfirm: async () => {
      await SKSD.post('absences_delete', { id });
      ABS_ABSENCES = ABS_ABSENCES.filter(a => a.id !== id);
      SKSD.toast('Catatan ketidakhadiran berhasil dihapus.', 'success');
      renderCalendarSection();
    },
  });
}

function updateCalSyncUi() {
  const btn = document.getElementById('cal-sync-toggle-btn');
  const cdEl = document.getElementById('cal-sync-countdown');
  const dot = document.getElementById('cal-sync-dot');
  const spin = document.getElementById('cal-sync-spinner');
  const manSpin = document.getElementById('cal-manual-spinner');
  const manBtn = document.getElementById('cal-manual-sync-btn');
  if (!btn || !cdEl || !dot) return;

  if (calAutoSyncEnabled) {
    btn.className = 'inline-flex items-center gap-1.5 px-2 py-0.5 rounded-md text-[10px] font-mono font-bold transition-all cursor-pointer border bg-white/20 hover:bg-white/30 border-white/30 text-white shadow-2xs';
    cdEl.textContent = calIsSyncing ? 'Menyegarkan...' : `Auto-sync ${calAutoSyncCountdown}d`;
    dot.className = 'w-1.5 h-1.5 rounded-full bg-emerald-300';
  } else {
    btn.className = 'inline-flex items-center gap-1.5 px-2 py-0.5 rounded-md text-[10px] font-mono font-bold transition-all cursor-pointer border bg-slate-900/35 hover:bg-slate-900/50 border-white/20 text-white/75';
    cdEl.textContent = 'Auto-sync Jeda';
    dot.className = 'w-1.5 h-1.5 rounded-full bg-amber-300';
  }
  if (spin) spin.classList.toggle('animate-spin', calIsSyncing);
  if (manSpin) manSpin.classList.toggle('animate-spin', calIsSyncing);
  if (manBtn) manBtn.disabled = calIsSyncing;
}

async function performCalendarSync() {
  if (calIsSyncing) return;
  calIsSyncing = true;
  updateCalSyncUi();
  try {
    const res = await SKSD.get('state', { sections: 'absences,fullAttendance' });
    if (res && Array.isArray(res.absences)) ABS_ABSENCES = res.absences;
    if (res && Array.isArray(res.fullAttendance)) ABS_FULL = res.fullAttendance;
    calLastSyncAt = new Date().toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit', second: '2-digit' });
    calAutoSyncCountdown = 10;
    renderCalendarSection();
  } catch (e) {
    // Abaikan kesalahan sementara jaringan
  } finally {
    calIsSyncing = false;
    updateCalSyncUi();
  }
}

function toggleCalendarAutoSync() {
  calAutoSyncEnabled = !calAutoSyncEnabled;
  if (calAutoSyncEnabled) calAutoSyncCountdown = 10;
  updateCalSyncUi();
}

function triggerManualCalendarSync() {
  performCalendarSync();
}

// ---------- BOOTSTRAP INITIALIZATION ----------
(function initAttendancePage() {
  if (ABS_SECTION === 'ketidakhadiran') {
    if (ABS_PRESELECT_GRADE && ABS_GRADE_LEVELS.includes(ABS_PRESELECT_GRADE) && !ABS_LOCK_CLASS) {
      const gEl = document.getElementById('abs-grade');
      if (gEl) gEl.value = ABS_PRESELECT_GRADE;
      const tgEl = document.getElementById('today-abs-grade');
      if (tgEl) tgEl.value = ABS_PRESELECT_GRADE;
    }
    populateAbsClassDropdown();
    if (typeof populateTodayAbsClassDropdown === 'function') {
      populateTodayAbsClassDropdown();
      setTodayAbsStatusBtn('Sakit');
      renderTodayAbsSummaryAndList();
    }
    if (ABS_EDIT_ABSENCE_ID) {
      const targetAbs = ABS_ABSENCES.find(a => a.id === ABS_EDIT_ABSENCE_ID);
      if (targetAbs) editAbsenceRow(targetAbs);
    }
  } else if (ABS_SECTION === 'daftar-tidak-hadir') {
    initListAbsSection();
  } else if (ABS_SECTION === 'masuk-semua') {
    populateQuickClassDropdown();
    populateFullFormClasses(ABS_PRESELECT_CLASS || (ABS_LOCK_CLASS ? ABS_LOCKED_CLASS_ID : ''));
    if (typeof renderFullDateKpis === 'function') renderFullDateKpis();
    if (ABS_EDIT_FULL_ID) {
      const targetFull = ABS_FULL.find(f => f.id === ABS_EDIT_FULL_ID);
      if (targetFull) editFullRow(targetFull);
    }
  } else if (ABS_SECTION === 'data-masuk-semua') {
    initListFullSection();
  } else if (ABS_SECTION === 'mbolos-input') {
    populateMbolosClassDropdown();
    updateMbolosPresetButtons();
    if (typeof renderMbolosDateKpis === 'function') renderMbolosDateKpis();
    if (ABS_EDIT_MBOLOS_ID) {
      const targetMbolos = ABS_TRUANCY.find(t => t.id === ABS_EDIT_MBOLOS_ID);
      if (targetMbolos) editMbolosRow(targetMbolos);
    }
  } else if (ABS_SECTION === 'mbolos-riwayat') {
    initListMbolosSection();
  } else if (ABS_SECTION === 'kalender') {
    renderCalendarSection();
    if (!calSyncIntervalId) {
      updateCalSyncUi();
      calSyncIntervalId = window.setInterval(() => {
        if (!calAutoSyncEnabled || document.hidden || calIsSyncing) return;
        calAutoSyncCountdown -= 1;
        if (calAutoSyncCountdown <= 0) {
          calAutoSyncCountdown = 10;
          performCalendarSync();
        } else {
          updateCalSyncUi();
        }
      }, 1000);
    }
  } else {
    filterRecapRowsLive();
  }
  refreshIcons();
})();
</script>
