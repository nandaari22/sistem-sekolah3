<?php if ($absSection === 'ketidakhadiran'): ?>
  <!-- INPUT KETIDAKHADIRAN (SAKIT, IZIN, ALPHA) -->
  <div class="space-y-2.5">
    <!-- Vibrant Animated Hero Banner -->
    <div class="relative overflow-hidden rounded-xl bg-gradient-to-br from-amber-500 via-orange-500 to-rose-600 cbt-animated-gradient text-white px-3.5 py-2.5 md:px-4 md:py-3 shadow-md cbt-fade-up">
      <div aria-hidden="true" class="pointer-events-none absolute -top-12 -right-10 w-52 h-52 rounded-full bg-white/15 blur-2xl cbt-float-orb"></div>
      <div aria-hidden="true" class="pointer-events-none absolute -bottom-14 left-1/3 w-48 h-48 rounded-full bg-yellow-300/20 blur-2xl cbt-float-orb-reverse"></div>
      <div aria-hidden="true" class="pointer-events-none absolute inset-y-0 left-0 w-1/3 bg-gradient-to-r from-transparent via-white/10 to-transparent -skew-x-12 cbt-shimmer-sweep"></div>
      <div class="relative flex flex-wrap items-center justify-between gap-3">
        <div class="space-y-1 max-w-2xl">
          <div class="flex flex-wrap items-center gap-2 text-[11px] font-medium text-amber-100">
            <i data-lucide="user-x" class="w-3.5 h-3.5 shrink-0"></i>
            <span>Pencatatan Ketidakhadiran</span>
            <span aria-hidden="true">&middot;</span>
            <span class="font-mono tabular-nums"><?= (int)$absActiveStudentsCount ?> siswa aktif</span>
            <span aria-hidden="true">&middot;</span>
            <span id="abs-hero-date-absent" class="font-mono tabular-nums"><?= (int)$initDateAbsentTotal ?> tidak hadir (<?= e($defaultEntryDate) ?>)</span>
            <span aria-hidden="true">&middot;</span>
            <span id="abs-hero-date-full" class="font-mono tabular-nums"><?= (int)$initDateFullCount ?> kelas 100%</span>
          </div>
          <h2 class="text-lg md:text-xl font-bold tracking-tight text-white">Absensi — Sakit / Izin / Alpha</h2>
          <p class="text-xs text-amber-50/95 leading-snug">Pencatatan khusus siswa yang tidak hadir (Sakit, Izin, atau Alpha) per kelas.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2 shrink-0">
          <a href="index.php?menu=absensi-masuk-semua" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-white bg-white/15 hover:bg-white/25 border border-white/25 rounded-xl backdrop-blur-xs transition-colors whitespace-nowrap shrink-0">
            <i data-lucide="check-circle-2" class="w-3.5 h-3.5"></i>
            Masuk Semua
          </a>
          <a href="index.php?menu=absensi-daftar-tidak-hadir" class="inline-flex items-center gap-1.5 px-3.5 py-1.5 text-xs font-semibold text-rose-700 bg-white hover:bg-rose-50 rounded-xl shadow-sm transition-colors whitespace-nowrap shrink-0">
            <i data-lucide="clipboard-check" class="w-3.5 h-3.5"></i>
            Daftar Tidak Hadir
            <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
          </a>
        </div>
      </div>
    </div>

    <!-- 4-Column Jewel KPI Strip -->
    <?php
      $initSakitPct = $initDateAbsentTotal > 0 ? max(12, (int)round(($initDateSakit / $initDateAbsentTotal) * 100)) : 8;
      $initIzinPct  = $initDateAbsentTotal > 0 ? max(12, (int)round(($initDateIzin / $initDateAbsentTotal) * 100)) : 8;
      $initAlphaPct = $initDateAbsentTotal > 0 ? max(12, (int)round(($initDateAlpha / $initDateAbsentTotal) * 100)) : 8;
      $initFullPct  = $initTotalClassesCount > 0 ? max(8, (int)round(($initDateFullCount / max(1, $initTotalClassesCount)) * 100)) : 8;
    ?>
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
      <div class="bg-gradient-to-br from-sky-50 via-cyan-50/70 to-blue-100/70 border border-sky-200/80 rounded-xl px-3.5 py-3 shadow-xs cbt-fade-up cbt-stagger-1">
        <div class="flex items-start justify-between gap-2">
          <div>
            <div id="abs-kpi-sakit-label" class="text-xs font-semibold text-sky-800">Sakit (<?= e($defaultEntryDate) ?>)</div>
            <div id="abs-kpi-sakit" class="text-xl font-bold text-slate-900 font-mono tabular-nums mt-0.5"><?= (int)$initDateSakit ?></div>
          </div>
          <span class="p-2 rounded-xl bg-gradient-to-br from-sky-500 to-blue-600 text-white shadow-xs shrink-0">
            <i data-lucide="heart-pulse" class="w-4 h-4"></i>
          </span>
        </div>
        <div class="mt-2 h-1.5 w-full rounded-full bg-sky-200/70 overflow-hidden">
          <div id="abs-kpi-bar-sakit" class="h-full rounded-full bg-gradient-to-r from-sky-500 to-blue-600 cbt-bar-grow" style="width: <?= $initSakitPct ?>%;"></div>
        </div>
      </div>

      <div class="bg-gradient-to-br from-amber-50 via-orange-50/70 to-yellow-100/70 border border-amber-200/80 rounded-xl px-3.5 py-3 shadow-xs cbt-fade-up cbt-stagger-2">
        <div class="flex items-start justify-between gap-2">
          <div>
            <div id="abs-kpi-izin-label" class="text-xs font-semibold text-amber-800">Izin (<?= e($defaultEntryDate) ?>)</div>
            <div id="abs-kpi-izin" class="text-xl font-bold text-slate-900 font-mono tabular-nums mt-0.5"><?= (int)$initDateIzin ?></div>
          </div>
          <span class="p-2 rounded-xl bg-gradient-to-br from-amber-500 to-orange-600 text-white shadow-xs shrink-0">
            <i data-lucide="file-text" class="w-4 h-4"></i>
          </span>
        </div>
        <div class="mt-2 h-1.5 w-full rounded-full bg-amber-200/70 overflow-hidden">
          <div id="abs-kpi-bar-izin" class="h-full rounded-full bg-gradient-to-r from-amber-500 to-orange-600 cbt-bar-grow" style="width: <?= $initIzinPct ?>%;"></div>
        </div>
      </div>

      <div class="bg-gradient-to-br from-rose-50 via-red-50/70 to-pink-100/70 border border-rose-200/80 rounded-xl px-3.5 py-3 shadow-xs cbt-fade-up cbt-stagger-3">
        <div class="flex items-start justify-between gap-2">
          <div>
            <div id="abs-kpi-alpha-label" class="text-xs font-semibold text-rose-800">Alpha (<?= e($defaultEntryDate) ?>)</div>
            <div id="abs-kpi-alpha" class="text-xl font-bold text-slate-900 font-mono tabular-nums mt-0.5"><?= (int)$initDateAlpha ?></div>
          </div>
          <span class="p-2 rounded-xl bg-gradient-to-br from-rose-500 to-red-600 text-white shadow-xs shrink-0">
            <i data-lucide="user-x" class="w-4 h-4"></i>
          </span>
        </div>
        <div class="mt-2 h-1.5 w-full rounded-full bg-rose-200/70 overflow-hidden">
          <div id="abs-kpi-bar-alpha" class="h-full rounded-full bg-gradient-to-r from-rose-500 to-red-600 cbt-bar-grow" style="width: <?= $initAlphaPct ?>%;"></div>
        </div>
      </div>

      <div class="bg-gradient-to-br from-emerald-50 via-teal-50/70 to-cyan-100/70 border border-emerald-200/80 rounded-xl px-3.5 py-3 shadow-xs cbt-fade-up cbt-stagger-4">
        <div class="flex items-start justify-between gap-2">
          <div>
            <div id="abs-kpi-full-label" class="text-xs font-semibold text-emerald-800">Masuk Semua (<?= e($defaultEntryDate) ?>)</div>
            <div class="text-xl font-bold text-slate-900 font-mono tabular-nums mt-0.5">
              <span id="abs-kpi-full"><?= (int)$initDateFullCount ?></span><span class="text-xs font-semibold text-emerald-700 ml-1">/ <?= (int)$initTotalClassesCount ?> kls</span>
            </div>
          </div>
          <span class="p-2 rounded-xl bg-gradient-to-br from-emerald-500 to-teal-600 text-white shadow-xs shrink-0">
            <i data-lucide="check-circle-2" class="w-4 h-4"></i>
          </span>
        </div>
        <div class="mt-2 h-1.5 w-full rounded-full bg-emerald-200/70 overflow-hidden">
          <div id="abs-kpi-bar-full" class="h-full rounded-full bg-gradient-to-r from-emerald-500 to-teal-600 cbt-bar-grow" style="width: <?= $initFullPct ?>%;"></div>
        </div>
      </div>
    </div>

    <?php if ($canManage): ?>
      <!-- Formulir Catat Sakit, Izin, atau Alpha Hari Ini -->
      <form id="today-abs-form" class="bg-white border border-orange-200/90 rounded-xl overflow-hidden shadow-xs cbt-fade-up cbt-stagger-2">
        <div class="h-1 bg-gradient-to-r from-orange-500 via-amber-500 to-rose-500"></div>
        <div class="px-4 py-3 bg-gradient-to-r from-orange-50/90 via-amber-50/60 to-rose-50/50 border-b border-orange-100 flex flex-wrap items-center justify-between gap-2.5">
          <div class="flex items-center gap-2.5">
            <span class="p-2 rounded-xl bg-gradient-to-br from-orange-500 to-rose-600 text-white shadow-xs shrink-0">
              <i data-lucide="sun" class="w-4 h-4"></i>
            </span>
            <div>
              <h3 id="today-abs-form-heading" class="text-sm font-bold text-slate-900">Formulir Catat Sakit, Izin, atau Alpha Hari Ini (<?= e($today) ?>)</h3>
              <p class="text-[11px] text-slate-600">Input cepat ketidakhadiran khusus hari ini tanpa memilih tanggal.</p>
            </div>
          </div>
          <div id="today-abs-summary" class="inline-flex items-center gap-2 px-3 py-1.5 rounded-xl bg-white/90 border border-orange-200 text-xs font-mono tabular-nums font-bold text-slate-800 shadow-2xs whitespace-nowrap shrink-0">
            <span class="text-sky-700">S:0</span>
            <span class="text-slate-300">&middot;</span>
            <span class="text-amber-700">I:0</span>
            <span class="text-slate-300">&middot;</span>
            <span class="text-rose-700">A:0</span>
          </div>
        </div>

        <div class="p-4 space-y-3">
          <div id="today-abs-msg" class="hidden text-xs rounded-xl p-3"></div>
          <div id="today-abs-overwrite-banner" class="hidden text-xs text-amber-950 bg-gradient-to-r from-amber-50 via-orange-50/70 to-rose-50/50 border border-amber-200 rounded-xl px-3 py-2.5 flex flex-wrap items-center justify-between gap-2">
            <div id="today-abs-overwrite-text"></div>
            <div class="flex items-center gap-1.5 shrink-0">
              <button type="button" id="today-abs-load-existing-btn" onclick="loadExistingTodayAbsenceIntoForm()" class="hidden px-2.5 py-1 text-xs font-semibold text-amber-900 bg-white border border-amber-300 hover:bg-amber-100 rounded-lg cursor-pointer whitespace-nowrap">
                Muat Data Lama
              </button>
              <button type="button" id="today-abs-cancel-edit-btn" onclick="cancelEditTodayAbsence()" class="hidden px-2.5 py-1 text-xs font-semibold text-slate-700 bg-white border border-slate-300 hover:bg-slate-50 rounded-lg cursor-pointer whitespace-nowrap">
                Batal Edit
              </button>
            </div>
          </div>

          <input type="hidden" id="today-abs-replace-id" value="">
          <input type="hidden" id="today-abs-status" value="Sakit">

          <!-- Langkah 1: Tanggal Hari Ini & Identitas Siswa -->
          <div class="bg-gradient-to-br from-orange-50/60 via-white to-amber-50/50 border border-orange-200/70 rounded-xl p-3 space-y-2.5">
            <div class="flex flex-wrap items-center justify-between gap-2">
              <div class="flex items-center gap-2">
                <span class="inline-flex items-center justify-center w-5 h-5 rounded-md bg-gradient-to-br from-orange-500 to-amber-500 text-white text-[11px] font-bold font-mono tabular-nums">1</span>
                <span class="text-xs font-bold text-orange-950">Tanggal Hari Ini &amp; Identitas Siswa</span>
              </div>
              <span class="inline-flex items-center gap-1 text-[11px] font-semibold text-orange-800 bg-orange-100/70 border border-orange-200 px-2 py-0.5 rounded-md font-mono tabular-nums">
                <i data-lucide="calendar" class="w-3 h-3"></i>
                Terkunci: <?= e($today) ?>
              </span>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-2.5">
              <div class="lg:col-span-3">
                <label class="flex items-center gap-1 text-xs font-semibold text-orange-800 mb-1">
                  <i data-lucide="lock" class="w-3 h-3 text-orange-600"></i>
                  <span>Tanggal (Otomatis)</span>
                </label>
                <div class="w-full px-2.5 py-1.5 text-xs sm:text-sm font-mono font-semibold text-orange-950 bg-orange-50/80 border border-orange-200 rounded-lg">
                  <?= e($today) ?>
                </div>
              </div>

              <div class="lg:col-span-3">
                <label for="today-abs-grade" class="flex items-center justify-between gap-1 text-xs font-semibold text-sky-800 mb-1">
                  <span>Kelas Tingkat</span>
                  <?php if ($isLockClass): ?>
                    <span class="inline-flex items-center gap-0.5 text-[10px] font-semibold text-amber-800">
                      <i data-lucide="lock" class="w-2.5 h-2.5"></i> Terkunci
                    </span>
                  <?php endif; ?>
                </label>
                <select id="today-abs-grade" <?= $isLockClass ? 'disabled' : '' ?> class="w-full px-2.5 py-1.5 text-xs sm:text-sm border border-sky-200 rounded-lg bg-white disabled:bg-slate-100 disabled:text-slate-600 disabled:cursor-not-allowed focus:outline-none focus:ring-2 focus:ring-orange-500">
                  <?php foreach ($gradeLevels as $gl): ?>
                    <option value="<?= e($gl) ?>" <?= ($filterGrade === $gl) ? 'selected' : '' ?>><?= e($gl) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>

              <div class="lg:col-span-3">
                <label for="today-abs-class" class="flex items-center justify-between gap-1 text-xs font-semibold text-indigo-800 mb-1">
                  <span>Kelas</span>
                  <?php if ($isLockClass): ?>
                    <span class="inline-flex items-center gap-0.5 text-[10px] font-semibold text-amber-800">
                      <i data-lucide="lock" class="w-2.5 h-2.5"></i> Terkunci
                    </span>
                  <?php endif; ?>
                </label>
                <select id="today-abs-class" <?= $isLockClass ? 'disabled' : '' ?> class="w-full px-2.5 py-1.5 text-xs sm:text-sm border border-indigo-200 rounded-lg bg-white disabled:bg-slate-100 disabled:text-slate-600 disabled:cursor-not-allowed focus:outline-none focus:ring-2 focus:ring-orange-500"></select>
              </div>

              <div class="lg:col-span-3">
                <label for="today-abs-student" class="block text-xs font-semibold text-violet-800 mb-1">Nama Siswa</label>
                <select id="today-abs-student" onchange="checkTodayAbsDuplicateState()" class="w-full px-2.5 py-1.5 text-xs sm:text-sm border border-violet-200 rounded-lg bg-white focus:outline-none focus:ring-2 focus:ring-orange-500"></select>
              </div>
            </div>
          </div>

          <!-- Langkah 2: Status Ketidakhadiran Hari Ini -->
          <div class="bg-gradient-to-br from-rose-50/40 via-white to-amber-50/45 border border-rose-200/75 rounded-xl p-3 space-y-2.5">
            <div class="flex flex-wrap items-center justify-between gap-2">
              <div class="flex items-center gap-2">
                <span class="inline-flex items-center justify-center w-5 h-5 rounded-md bg-gradient-to-br from-rose-600 to-orange-500 text-white text-[11px] font-bold font-mono tabular-nums">2</span>
                <span class="text-xs font-bold text-rose-950">Pilih Status Ketidakhadiran Hari Ini</span>
              </div>
              <span class="text-[11px] font-medium text-slate-500">
                Status aktif: <strong id="today-abs-status-active-label" class="text-sky-700">Sakit</strong>
              </span>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
              <button type="button" data-today-abs-status="Sakit" onclick="setTodayAbsStatusBtn('Sakit')" class="today-abs-status-btn flex items-center gap-2.5 p-2.5 rounded-xl border text-left transition-all duration-150 cursor-pointer bg-gradient-to-br from-sky-500 to-blue-600 border-sky-600 text-white shadow-sm ring-2 ring-sky-300/70">
                <span class="today-abs-status-icon p-2 rounded-lg shrink-0 transition-colors bg-white/20 text-white">
                  <i data-lucide="heart-pulse" class="w-4 h-4"></i>
                </span>
                <div class="min-w-0 flex-1">
                  <div class="text-xs sm:text-sm font-bold leading-tight">Sakit</div>
                  <div class="today-abs-status-desc text-[11px] truncate text-sky-100">Istirahat / Surat dokter</div>
                </div>
                <i data-lucide="check" class="today-abs-status-check w-4 h-4 text-white shrink-0"></i>
              </button>

              <button type="button" data-today-abs-status="Izin" onclick="setTodayAbsStatusBtn('Izin')" class="today-abs-status-btn flex items-center gap-2.5 p-2.5 rounded-xl border text-left transition-all duration-150 cursor-pointer bg-gradient-to-br from-amber-50/80 via-white to-orange-50/60 border-amber-200 text-amber-900 hover:border-amber-400">
                <span class="today-abs-status-icon p-2 rounded-lg shrink-0 transition-colors bg-amber-100 text-amber-700">
                  <i data-lucide="file-text" class="w-4 h-4"></i>
                </span>
                <div class="min-w-0 flex-1">
                  <div class="text-xs sm:text-sm font-bold leading-tight">Izin</div>
                  <div class="today-abs-status-desc text-[11px] truncate text-amber-700/80">Acara keluarga / Keperluan</div>
                </div>
                <i data-lucide="check" class="today-abs-status-check hidden w-4 h-4 text-white shrink-0"></i>
              </button>

              <button type="button" data-today-abs-status="Alpha" onclick="setTodayAbsStatusBtn('Alpha')" class="today-abs-status-btn flex items-center gap-2.5 p-2.5 rounded-xl border text-left transition-all duration-150 cursor-pointer bg-gradient-to-br from-rose-50/80 via-white to-red-50/60 border-rose-200 text-rose-900 hover:border-rose-400">
                <span class="today-abs-status-icon p-2 rounded-lg shrink-0 transition-colors bg-rose-100 text-rose-700">
                  <i data-lucide="user-x" class="w-4 h-4"></i>
                </span>
                <div class="min-w-0 flex-1">
                  <div class="text-xs sm:text-sm font-bold leading-tight">Alpha</div>
                  <div class="today-abs-status-desc text-[11px] truncate text-rose-700/80">Tanpa keterangan</div>
                </div>
                <i data-lucide="check" class="today-abs-status-check hidden w-4 h-4 text-white shrink-0"></i>
              </button>
            </div>
          </div>

          <!-- Langkah 3: Keterangan & Simpan Cepat Hari Ini -->
          <div class="bg-gradient-to-br from-amber-50/55 via-white to-orange-50/45 border border-amber-200/75 rounded-xl p-3 space-y-2.5">
            <div class="flex flex-wrap items-center justify-between gap-2">
              <div class="flex items-center gap-2">
                <span class="inline-flex items-center justify-center w-5 h-5 rounded-md bg-gradient-to-br from-amber-500 to-orange-600 text-white text-[11px] font-bold font-mono tabular-nums">3</span>
                <span class="text-xs font-bold text-amber-950">Keterangan / Catatan &amp; Simpan Hari Ini</span>
              </div>
              <div id="today-abs-note-presets" class="flex flex-wrap items-center gap-1"></div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-2.5 items-end">
              <div class="lg:col-span-8">
                <label for="today-abs-note" class="block text-xs font-semibold text-slate-700 mb-1">Keterangan / Catatan</label>
                <input id="today-abs-note" type="text" oninput="renderTodayAbsNotePresets(document.getElementById('today-abs-status')?.value || 'Sakit')" placeholder="Misal: Surat dokter, izin acara keluarga, atau belum ada keterangan..." class="w-full px-2.5 py-1.5 text-xs sm:text-sm bg-white border border-amber-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-orange-500">
              </div>
              <div class="lg:col-span-4">
                <button id="today-abs-submit-btn" type="submit" class="w-full inline-flex items-center justify-center gap-1.5 px-4 py-2 text-xs sm:text-sm font-semibold text-white bg-gradient-to-r from-orange-600 via-amber-600 to-rose-600 hover:from-orange-700 hover:via-amber-700 hover:to-rose-700 disabled:opacity-50 rounded-xl shadow-sm transition-all whitespace-nowrap shrink-0 cursor-pointer">
                  <i data-lucide="plus" class="w-4 h-4"></i>
                  <span id="today-abs-submit-label">Simpan Ketidakhadiran Hari Ini</span>
                </button>
              </div>
            </div>
          </div>

          <!-- Daftar Ringkas Tercatat Hari Ini -->
          <div id="today-abs-list-wrap" class="border border-orange-100 rounded-xl overflow-hidden bg-orange-50/30"></div>
        </div>
      </form>

      <!-- Full-Width 3-Step Form -->
      <form id="abs-form" class="bg-white border border-amber-200/80 rounded-xl overflow-hidden shadow-xs cbt-fade-up cbt-stagger-2">
        <div class="h-1 bg-gradient-to-r from-sky-500 via-amber-500 to-rose-500"></div>
          <div class="px-4 py-3 bg-gradient-to-r from-amber-50/80 via-orange-50/40 to-rose-50/40 border-b border-amber-100 flex flex-wrap items-center justify-between gap-2.5">
            <div class="flex items-center gap-2.5">
              <span class="p-2 rounded-xl bg-gradient-to-br from-amber-500 to-rose-500 text-white shadow-xs shrink-0">
                <i data-lucide="user-x" class="w-4 h-4"></i>
              </span>
              <div>
                <h3 id="abs-form-heading" class="text-sm font-bold text-slate-900">Formulir Catat Sakit, Izin, atau Alpha</h3>
                <p class="text-[11px] text-slate-600">Tentukan tanggal dan siswa, pilih status ketidakhadiran, lalu tambahkan keterangan.</p>
              </div>
            </div>
            <a href="index.php?menu=absensi-daftar-tidak-hadir" class="inline-flex items-center gap-1.5 px-2.5 py-1 text-xs font-semibold text-amber-800 bg-amber-50 hover:bg-amber-100 border border-amber-200 rounded-lg transition-colors whitespace-nowrap shrink-0">
              Daftar Tidak Hadir
              <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
            </a>
          </div>

          <div class="p-4 space-y-3">
            <div id="abs-msg" class="hidden text-xs rounded-xl p-3"></div>
            <div id="abs-overwrite-banner" class="hidden text-xs text-amber-950 bg-gradient-to-r from-amber-50 via-orange-50/70 to-indigo-50/60 border border-amber-200 rounded-xl px-3 py-2.5 flex flex-wrap items-center justify-between gap-2">
              <div id="abs-overwrite-text"></div>
              <div class="flex items-center gap-1.5 shrink-0">
                <button type="button" id="abs-load-existing-btn" onclick="loadExistingAbsenceIntoForm()" class="hidden px-2.5 py-1 text-xs font-semibold text-amber-900 bg-white border border-amber-300 hover:bg-amber-100 rounded-lg cursor-pointer whitespace-nowrap">
                  Muat Data Lama
                </button>
                <button type="button" id="abs-cancel-edit-btn" onclick="cancelEditAbsence()" class="hidden px-2.5 py-1 text-xs font-semibold text-slate-700 bg-white border border-slate-300 hover:bg-slate-50 rounded-lg cursor-pointer whitespace-nowrap">
                  Batal Edit
                </button>
              </div>
            </div>

            <input type="hidden" id="abs-replace-id" value="">
            <input type="hidden" id="abs-status" value="Sakit">

            <!-- Langkah 1: Tanggal Kejadian & Identitas Siswa -->
            <div class="bg-gradient-to-br from-sky-50/60 via-white to-indigo-50/50 border border-indigo-200/70 rounded-xl p-3 space-y-2.5">
              <div class="flex flex-wrap items-center justify-between gap-2">
                <div class="flex items-center gap-2">
                  <span class="inline-flex items-center justify-center w-5 h-5 rounded-md bg-gradient-to-br from-indigo-600 to-sky-500 text-white text-[11px] font-bold font-mono tabular-nums">1</span>
                  <span class="text-xs font-bold text-indigo-950">Tanggal Kejadian &amp; Identitas Siswa</span>
                </div>
                <span class="text-[11px] font-medium text-slate-500">Pilih tingkat lalu kelas dan siswa</span>
              </div>

              <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-2.5">
                <div class="lg:col-span-3">
                  <label for="abs-date" class="flex items-center gap-1 text-xs font-semibold text-teal-800 mb-1">
                    <i data-lucide="calendar" class="w-3.5 h-3.5 text-teal-600"></i>
                    <span>Tanggal</span>
                  </label>
                  <input id="abs-date" type="date" required value="<?= e($defaultEntryDate) ?>" onchange="checkAbsDuplicateState()" class="w-full px-2.5 py-1.5 text-xs sm:text-sm font-mono bg-white border border-teal-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-teal-500 focus:border-teal-500">
                </div>

                <div class="lg:col-span-3">
                  <label for="abs-grade" class="flex items-center justify-between gap-1 text-xs font-semibold text-sky-800 mb-1">
                    <span>Kelas Tingkat</span>
                    <?php if ($isLockClass): ?>
                      <span class="inline-flex items-center gap-0.5 text-[10px] font-semibold text-amber-800">
                        <i data-lucide="lock" class="w-2.5 h-2.5"></i> Terkunci
                      </span>
                    <?php endif; ?>
                  </label>
                  <select id="abs-grade" <?= $isLockClass ? 'disabled' : '' ?> class="w-full px-2.5 py-1.5 text-xs sm:text-sm border border-sky-200 rounded-lg bg-white disabled:bg-slate-100 disabled:text-slate-600 disabled:cursor-not-allowed focus:outline-none focus:ring-2 focus:ring-sky-500">
                    <?php foreach ($gradeLevels as $gl): ?>
                      <option value="<?= e($gl) ?>" <?= ($filterGrade === $gl) ? 'selected' : '' ?>><?= e($gl) ?></option>
                    <?php endforeach; ?>
                  </select>
                </div>

                <div class="lg:col-span-3">
                  <label for="abs-class" class="flex items-center justify-between gap-1 text-xs font-semibold text-indigo-800 mb-1">
                    <span>Kelas</span>
                    <?php if ($isLockClass): ?>
                      <span class="inline-flex items-center gap-0.5 text-[10px] font-semibold text-amber-800">
                        <i data-lucide="lock" class="w-2.5 h-2.5"></i> Terkunci
                      </span>
                    <?php endif; ?>
                  </label>
                  <select id="abs-class" <?= $isLockClass ? 'disabled' : '' ?> class="w-full px-2.5 py-1.5 text-xs sm:text-sm border border-indigo-200 rounded-lg bg-white disabled:bg-slate-100 disabled:text-slate-600 disabled:cursor-not-allowed focus:outline-none focus:ring-2 focus:ring-indigo-500"></select>
                </div>

                <div class="lg:col-span-3">
                  <label for="abs-student" class="block text-xs font-semibold text-violet-800 mb-1">Nama Siswa</label>
                  <select id="abs-student" onchange="checkAbsDuplicateState()" class="w-full px-2.5 py-1.5 text-xs sm:text-sm border border-violet-200 rounded-lg bg-white focus:outline-none focus:ring-2 focus:ring-violet-500"></select>
                </div>
              </div>
            </div>

            <!-- Langkah 2: Pilih Status Ketidakhadiran -->
            <div class="bg-gradient-to-br from-rose-50/45 via-white to-amber-50/45 border border-rose-200/75 rounded-xl p-3 space-y-2.5">
              <div class="flex flex-wrap items-center justify-between gap-2">
                <div class="flex items-center gap-2">
                  <span class="inline-flex items-center justify-center w-5 h-5 rounded-md bg-gradient-to-br from-rose-600 to-orange-500 text-white text-[11px] font-bold font-mono tabular-nums">2</span>
                  <span class="text-xs font-bold text-rose-950">Pilih Status Ketidakhadiran</span>
                </div>
                <span class="text-[11px] font-medium text-slate-500">
                  Status aktif: <strong id="abs-status-active-label" class="text-sky-700">Sakit</strong>
                </span>
              </div>

              <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                <button type="button" data-abs-status="Sakit" onclick="setAbsStatusBtn('Sakit')" class="abs-status-btn flex items-center gap-2.5 p-2.5 rounded-xl border text-left transition-all duration-150 cursor-pointer bg-gradient-to-br from-sky-500 to-blue-600 border-sky-600 text-white shadow-sm ring-2 ring-sky-300/70">
                  <span class="abs-status-icon p-2 rounded-lg shrink-0 transition-colors bg-white/20 text-white">
                    <i data-lucide="heart-pulse" class="w-4 h-4"></i>
                  </span>
                  <div class="min-w-0 flex-1">
                    <div class="text-xs sm:text-sm font-bold leading-tight">Sakit</div>
                    <div class="abs-status-desc text-[11px] truncate text-sky-100">Istirahat / Surat dokter</div>
                  </div>
                  <i data-lucide="check" class="abs-status-check w-4 h-4 text-white shrink-0"></i>
                </button>

                <button type="button" data-abs-status="Izin" onclick="setAbsStatusBtn('Izin')" class="abs-status-btn flex items-center gap-2.5 p-2.5 rounded-xl border text-left transition-all duration-150 cursor-pointer bg-gradient-to-br from-amber-50/80 via-white to-orange-50/60 border-amber-200 text-amber-900 hover:border-amber-400">
                  <span class="abs-status-icon p-2 rounded-lg shrink-0 transition-colors bg-amber-100 text-amber-700">
                    <i data-lucide="file-text" class="w-4 h-4"></i>
                  </span>
                  <div class="min-w-0 flex-1">
                    <div class="text-xs sm:text-sm font-bold leading-tight">Izin</div>
                    <div class="abs-status-desc text-[11px] truncate text-amber-700/80">Acara keluarga / Keperluan</div>
                  </div>
                  <i data-lucide="check" class="abs-status-check hidden w-4 h-4 text-white shrink-0"></i>
                </button>

                <button type="button" data-abs-status="Alpha" onclick="setAbsStatusBtn('Alpha')" class="abs-status-btn flex items-center gap-2.5 p-2.5 rounded-xl border text-left transition-all duration-150 cursor-pointer bg-gradient-to-br from-rose-50/80 via-white to-red-50/60 border-rose-200 text-rose-900 hover:border-rose-400">
                  <span class="abs-status-icon p-2 rounded-lg shrink-0 transition-colors bg-rose-100 text-rose-700">
                    <i data-lucide="user-x" class="w-4 h-4"></i>
                  </span>
                  <div class="min-w-0 flex-1">
                    <div class="text-xs sm:text-sm font-bold leading-tight">Alpha</div>
                    <div class="abs-status-desc text-[11px] truncate text-rose-700/80">Tanpa keterangan</div>
                  </div>
                  <i data-lucide="check" class="abs-status-check hidden w-4 h-4 text-white shrink-0"></i>
                </button>
              </div>
            </div>

            <!-- Langkah 3: Keterangan / Catatan & Simpan -->
            <div class="bg-gradient-to-br from-amber-50/55 via-white to-emerald-50/45 border border-amber-200/75 rounded-xl p-3 space-y-2.5">
              <div class="flex flex-wrap items-center justify-between gap-2">
                <div class="flex items-center gap-2">
                  <span class="inline-flex items-center justify-center w-5 h-5 rounded-md bg-gradient-to-br from-amber-500 to-orange-600 text-white text-[11px] font-bold font-mono tabular-nums">3</span>
                  <span class="text-xs font-bold text-amber-950">Keterangan / Catatan &amp; Simpan</span>
                </div>
                <div id="abs-note-presets" class="flex flex-wrap items-center gap-1"></div>
              </div>

              <div class="grid grid-cols-1 lg:grid-cols-12 gap-2.5 items-end">
                <div class="lg:col-span-8">
                  <label for="abs-note" class="block text-xs font-semibold text-slate-700 mb-1">Keterangan / Catatan</label>
                  <input id="abs-note" type="text" oninput="renderAbsNotePresets(document.getElementById('abs-status')?.value || 'Sakit')" placeholder="Misal: Surat dokter, izin acara keluarga, atau belum ada keterangan..." class="w-full px-2.5 py-1.5 text-xs sm:text-sm bg-white border border-amber-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-amber-500">
                </div>
                <div class="lg:col-span-4">
                  <button id="abs-submit-btn" type="submit" class="w-full inline-flex items-center justify-center gap-1.5 px-4 py-2 text-xs sm:text-sm font-semibold text-white bg-gradient-to-r from-amber-600 via-orange-600 to-rose-600 hover:from-amber-700 hover:via-orange-700 hover:to-rose-700 disabled:opacity-50 rounded-xl shadow-sm transition-all whitespace-nowrap shrink-0 cursor-pointer">
                    <i data-lucide="plus" class="w-4 h-4"></i>
                    <span id="abs-submit-label">Simpan Ketidakhadiran</span>
                  </button>
                </div>
              </div>
            </div>
          </div>
        </form>
    <?php else: ?>
      <div class="bg-amber-50/80 border border-amber-200 rounded-xl p-3 text-sm text-amber-900">
        Mode hanya-baca aktif. Silakan buka <a href="index.php?menu=absensi-daftar-tidak-hadir" class="font-semibold underline">Daftar Siswa Tidak Hadir</a> untuk melihat catatan ketidakhadiran.
      </div>
    <?php endif; ?>
  </div>

<?php elseif ($absSection === 'daftar-tidak-hadir'):
  $dthSakit = count(array_filter($filteredAbsences, static fn (array $a): bool => ($a['status'] ?? '') === 'Sakit'));
  $dthIzin = count(array_filter($filteredAbsences, static fn (array $a): bool => ($a['status'] ?? '') === 'Izin'));
  $dthAlpha = count(array_filter($filteredAbsences, static fn (array $a): bool => ($a['status'] ?? '') === 'Alpha'));
?>
  <!-- DAFTAR SISWA TIDAK HADIR (SAKIT, IZIN, ALPHA) -->
  <div class="space-y-2.5">
    <!-- Colorful Compact KPI Strip -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-2">
      <div class="bg-gradient-to-br from-sky-50 via-white to-blue-50/80 border border-sky-200/90 rounded-xl overflow-hidden shadow-2xs cbt-fade-up">
        <div class="h-1 bg-gradient-to-r from-sky-500 to-blue-600"></div>
        <div class="px-3 py-2 flex items-center justify-between gap-2">
          <div>
            <div class="text-[10.5px] font-bold text-sky-700">Sakit (Filter)</div>
            <div class="text-xl font-extrabold text-slate-900 font-mono tabular-nums leading-tight"><?= $dthSakit ?></div>
          </div>
          <span class="w-8 h-8 rounded-lg bg-gradient-to-br from-sky-500 to-blue-600 text-white flex items-center justify-center shrink-0 shadow-xs">
            <i data-lucide="heart-pulse" class="w-4 h-4"></i>
          </span>
        </div>
      </div>
      <div class="bg-gradient-to-br from-amber-50 via-white to-orange-50/80 border border-amber-200/90 rounded-xl overflow-hidden shadow-2xs cbt-fade-up cbt-stagger-1">
        <div class="h-1 bg-gradient-to-r from-amber-500 to-orange-500"></div>
        <div class="px-3 py-2 flex items-center justify-between gap-2">
          <div>
            <div class="text-[10.5px] font-bold text-amber-700">Izin (Filter)</div>
            <div class="text-xl font-extrabold text-slate-900 font-mono tabular-nums leading-tight"><?= $dthIzin ?></div>
          </div>
          <span class="w-8 h-8 rounded-lg bg-gradient-to-br from-amber-500 to-orange-500 text-white flex items-center justify-center shrink-0 shadow-xs">
            <i data-lucide="file-text" class="w-4 h-4"></i>
          </span>
        </div>
      </div>
      <div class="bg-gradient-to-br from-rose-50 via-white to-pink-50/80 border border-rose-200/90 rounded-xl overflow-hidden shadow-2xs cbt-fade-up cbt-stagger-2">
        <div class="h-1 bg-gradient-to-r from-rose-500 to-pink-600"></div>
        <div class="px-3 py-2 flex items-center justify-between gap-2">
          <div>
            <div class="text-[10.5px] font-bold text-rose-700">Alpha (Filter)</div>
            <div class="text-xl font-extrabold text-slate-900 font-mono tabular-nums leading-tight"><?= $dthAlpha ?></div>
          </div>
          <span class="w-8 h-8 rounded-lg bg-gradient-to-br from-rose-500 to-pink-600 text-white flex items-center justify-center shrink-0 shadow-xs">
            <i data-lucide="user-x" class="w-4 h-4"></i>
          </span>
        </div>
      </div>
      <div class="bg-gradient-to-br from-indigo-50 via-white to-violet-50/80 border border-indigo-200/90 rounded-xl overflow-hidden shadow-2xs cbt-fade-up cbt-stagger-3">
        <div class="h-1 bg-gradient-to-r from-indigo-500 to-violet-600"></div>
        <div class="px-3 py-2 flex items-center justify-between gap-2">
          <div>
            <div class="text-[10.5px] font-bold text-indigo-700">Total Ditampilkan</div>
            <div class="text-xl font-extrabold text-slate-900 font-mono tabular-nums leading-tight"><?= count($filteredAbsences) ?></div>
          </div>
          <span class="w-8 h-8 rounded-lg bg-gradient-to-br from-indigo-500 to-violet-600 text-white flex items-center justify-center shrink-0 shadow-xs">
            <i data-lucide="clipboard-list" class="w-4 h-4"></i>
          </span>
        </div>
      </div>
    </div>
    <?php if ($isAdmin): ?>
      <div id="confirm-delete-all-abs-banner" class="hidden bg-rose-50 border border-rose-200 rounded-xl p-4 sm:px-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 shadow-xs">
        <div class="text-xs text-rose-900">
          <span class="font-bold">Konfirmasi Hapus Semua Absensi: </span>
          Seluruh <span id="abs-total-count-label"><?= count($absences) ?></span> catatan ketidakhadiran (Sakit, Izin, Alpha) akan dipindahkan ke Arsip Data Terhapus dan dapat dipulihkan oleh Admin.
        </div>
        <div class="flex items-center gap-2 shrink-0">
          <button type="button" onclick="toggleDeleteAllAbsBanner(false)" class="px-3 py-1.5 text-xs font-semibold text-slate-700 bg-white hover:bg-slate-100 border border-slate-300 rounded-lg cursor-pointer">Batal</button>
          <button type="button" id="btn-confirm-delete-all-abs" onclick="executeDeleteAllAbsences()" class="inline-flex items-center gap-1.5 px-3.5 py-1.5 text-xs font-semibold text-white bg-rose-600 hover:bg-rose-700 disabled:opacity-50 rounded-lg cursor-pointer">
            <i data-lucide="trash-2" class="w-3.5 h-3.5"></i> Ya, Hapus Semua
          </button>
        </div>
      </div>
    <?php endif; ?>

    <div class="bg-white border border-amber-100 rounded-xl overflow-hidden shadow-xs">
      <div class="h-1 bg-gradient-to-r from-amber-500 via-orange-500 to-rose-500"></div>
      <div class="px-3.5 py-2.5 bg-gradient-to-r from-amber-50/70 via-white to-rose-50/50 border-b border-amber-100 flex flex-wrap items-center justify-between gap-3">
        <div>
          <h3 class="text-base font-semibold text-slate-900">Daftar Siswa Tidak Hadir (Sakit, Izin, Alpha)</h3>
          <p id="list-abs-subtitle" class="text-xs text-slate-500 mt-0.5">Menampilkan <?= count($filteredAbsences) ?> catatan ketidakhadiran</p>
        </div>
        <div class="flex flex-wrap items-center gap-2.5">
          <?php if ($canManage): ?>
            <a href="index.php?menu=absensi-ketidakhadiran" class="text-xs font-semibold text-amber-700 hover:text-amber-800 hover:underline whitespace-nowrap shrink-0">
              Catat Sakit / Izin / Alpha &rarr;
            </a>
          <?php endif; ?>
          <a href="index.php?menu=absensi-data-masuk-semua" class="text-xs font-semibold text-emerald-700 hover:text-emerald-800 hover:underline whitespace-nowrap shrink-0">
            Buka Data Kelas Masuk Semua &rarr;
          </a>
          <?php if ($isAdmin): ?>
            <button type="button" onclick="toggleDeleteAllAbsBanner(true)" <?= count($absences) === 0 ? 'disabled' : '' ?> class="inline-flex items-center gap-1.5 px-3.5 py-2 text-xs font-semibold text-rose-700 bg-rose-50 hover:bg-rose-100 border border-rose-200 disabled:opacity-50 rounded-xl shadow-xs transition-colors whitespace-nowrap shrink-0 cursor-pointer">
              <i data-lucide="trash-2" class="w-3.5 h-3.5"></i> Hapus Semua
            </button>
          <?php endif; ?>
        </div>
      </div>

      <!-- Filter Tingkat, Kelas, Status, Tanggal & Cari -->
      <div class="p-2.5 sm:px-3.5 bg-slate-50/80 border-b border-amber-100/80 space-y-2.5">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 items-end">
          <div class="lg:col-span-3">
            <div class="flex items-center justify-between gap-2 mb-1">
              <label for="list-abs-grade" class="block text-xs font-semibold text-slate-700">1. Pilih Kelas Tingkat</label>
              <?php if ($isLockClass): ?>
                <span class="inline-flex items-center gap-1 px-1.5 py-0.5 text-[10px] font-semibold bg-amber-50 text-amber-800 border border-amber-200 rounded-md">
                  <i data-lucide="lock" class="w-2.5 h-2.5"></i> Terkunci
                </span>
              <?php endif; ?>
            </div>
            <select id="list-abs-grade" onchange="handleListAbsGradeChange()" <?= $isLockClass ? 'disabled' : '' ?> class="w-full px-3 py-2 text-xs font-medium border border-slate-300 rounded-lg bg-white text-slate-800 disabled:bg-slate-100 disabled:text-slate-600 disabled:cursor-not-allowed focus:outline-none focus:ring-2 focus:ring-amber-500">
              <?php if (!$isLockClass): ?>
                <option value="ALL" <?= $filterGrade === 'ALL' ? 'selected' : '' ?>>Semua Tingkat</option>
              <?php endif; ?>
              <?php foreach ($gradeLevels as $lvl): ?>
                <option value="<?= e($lvl) ?>" <?= $filterGrade === $lvl ? 'selected' : '' ?>><?= e($lvl) ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="lg:col-span-3">
            <div class="flex items-center justify-between gap-2 mb-1">
              <label for="list-abs-class" class="block text-xs font-semibold text-slate-700">2. Pilih Kelas</label>
              <?php if ($isLockClass): ?>
                <span class="inline-flex items-center gap-1 px-1.5 py-0.5 text-[10px] font-semibold bg-amber-50 text-amber-800 border border-amber-200 rounded-md">
                  <i data-lucide="lock" class="w-2.5 h-2.5"></i> Terkunci
                </span>
              <?php endif; ?>
            </div>
            <select id="list-abs-class" onchange="applyListAbsFilter()" <?= $isLockClass ? 'disabled' : '' ?> class="w-full px-3 py-2 text-xs font-medium border border-slate-300 rounded-lg bg-white text-slate-800 disabled:bg-slate-100 disabled:text-slate-600 disabled:cursor-not-allowed focus:outline-none focus:ring-2 focus:ring-amber-500"></select>
          </div>

          <div class="lg:col-span-2">
            <label for="list-abs-status" class="block text-xs font-semibold text-slate-700 mb-1">Status</label>
            <select id="list-abs-status" onchange="applyListAbsFilter()" class="w-full px-3 py-2 text-xs font-medium border border-slate-300 rounded-lg bg-white text-slate-800 focus:outline-none focus:ring-2 focus:ring-amber-500">
              <option value="ALL" <?= $filterStatus === 'ALL' ? 'selected' : '' ?>>Semua Status</option>
              <option value="Sakit" <?= $filterStatus === 'Sakit' ? 'selected' : '' ?>>Sakit</option>
              <option value="Izin" <?= $filterStatus === 'Izin' ? 'selected' : '' ?>>Izin</option>
              <option value="Alpha" <?= $filterStatus === 'Alpha' ? 'selected' : '' ?>>Alpha</option>
            </select>
          </div>

          <div class="lg:col-span-2">
            <label for="list-abs-date" class="block text-xs font-semibold text-slate-700 mb-1">Tanggal</label>
            <input id="list-abs-date" type="date" value="<?= e($filterDate) ?>" onchange="applyListAbsFilter()" class="w-full px-2.5 py-1.5 text-xs font-mono border border-slate-300 rounded-lg bg-white text-slate-800 focus:outline-none focus:ring-2 focus:ring-amber-500" />
          </div>

          <div class="lg:col-span-2 flex items-center gap-1.5">
            <div class="relative flex-1">
              <i data-lucide="search" class="w-3.5 h-3.5 absolute left-2.5 top-1/2 -translate-y-1/2 text-slate-400 pointer-events-none"></i>
              <input id="list-abs-search" type="text" value="<?= e($searchQuery) ?>" oninput="applyListAbsFilter()" placeholder="Cari nama/NIS..." class="w-full pl-8 pr-2.5 py-2 text-xs border border-slate-300 rounded-lg bg-white text-slate-800 focus:outline-none focus:ring-2 focus:ring-amber-500" />
            </div>
            <button id="list-abs-reset-btn" type="button" onclick="resetListAbsFilter()" title="Reset filter" class="hidden p-2 text-xs font-medium text-slate-500 hover:text-slate-800 hover:bg-slate-200/70 border border-slate-300 rounded-lg bg-white transition-colors cursor-pointer">
              <i data-lucide="x" class="w-3.5 h-3.5"></i>
            </button>
          </div>
        </div>

        <div id="list-abs-active-chips" class="hidden flex flex-wrap items-center gap-1.5 pt-1 text-[11px]"></div>
      </div>

      <div class="overflow-x-auto max-h-[540px] overflow-y-auto">
        <table class="w-full text-sm">
          <thead class="sticky top-0 z-10">
            <tr class="border-b border-amber-100 bg-gradient-to-r from-amber-50 via-white to-rose-50 text-left text-xs font-semibold text-slate-700">
              <th class="py-2 px-3">Tanggal</th>
              <th class="py-2 px-2.5">Siswa</th>
              <th class="py-2 px-2.5">Kelas</th>
              <th class="py-2 px-2.5">Status</th>
              <th class="py-2 px-2.5">Keterangan</th>
              <?php if ($canManage): ?><th class="py-2 px-3 text-right">Aksi</th><?php endif; ?>
            </tr>
          </thead>
          <tbody id="list-abs-tbody" class="divide-y divide-slate-100">
            <?php foreach ($absencesSorted as $a):
              $clsObj = $classMap[$a['classId']] ?? null;
              $stuObj = $studentMap[$a['studentId']] ?? null;
              $clsGrade = (string)($clsObj['gradeLevel'] ?? '');
              $stCls = $a['status'] === 'Sakit' ? 'text-sky-700 bg-sky-50 border-sky-200' : ($a['status'] === 'Izin' ? 'text-amber-700 bg-amber-50 border-amber-200' : 'text-rose-700 bg-rose-50 border-rose-200');
              $searchHay = mb_strtolower(($stuObj['name'] ?? '') . ' ' . ($stuObj['nis'] ?? '') . ' ' . ($clsObj['name'] ?? '') . ' ' . ($a['status'] ?? '') . ' ' . ($a['note'] ?? ''));
              $rowHidden = !$matchesTiered((string)$a['classId'])
                || ($filterStatus !== 'ALL' && (string)$a['status'] !== $filterStatus)
                || ($filterDate !== '' && (string)$a['date'] !== $filterDate)
                || ($searchQuery !== '' && !str_contains($searchHay, mb_strtolower($searchQuery)));
            ?>
              <tr class="list-abs-row hover:bg-amber-50/40 transition-colors <?= $rowHidden ? 'hidden' : '' ?>"
                  data-grade="<?= e($clsGrade) ?>"
                  data-class-id="<?= e((string)$a['classId']) ?>"
                  data-status="<?= e((string)$a['status']) ?>"
                  data-date="<?= e((string)$a['date']) ?>"
                  data-search="<?= e($searchHay) ?>">
                <td class="py-2 px-3 font-mono tabular-nums text-xs text-slate-600 whitespace-nowrap"><?= e($a['date']) ?></td>
                <td class="py-3.5 px-4">
                  <div class="font-semibold text-slate-900"><?= e($stuObj['name'] ?? 'Siswa Dihapus') ?></div>
                  <div class="text-xs font-mono text-slate-500"><?= e($stuObj['nis'] ?? '—') ?></div>
                </td>
                <td class="py-3.5 px-4 text-slate-600 whitespace-nowrap"><?= e($clsObj['name'] ?? '—') ?></td>
                <td class="py-3.5 px-4 whitespace-nowrap">
                  <span class="inline-flex items-center px-2 py-0.5 rounded-md text-xs font-semibold border <?= $stCls ?>"><?= e($a['status']) ?></span>
                </td>
                <td class="py-3.5 px-4 text-xs text-slate-600"><?= e($a['note'] ?: '—') ?></td>
                <?php if ($canManage): ?>
                  <td class="py-2 px-3 text-right">
                    <div class="inline-flex items-center justify-end gap-1">
                      <button type="button" onclick="window.location.href='index.php?menu=absensi-ketidakhadiran&editAbsenceId=' + encodeURIComponent(<?= e(json_encode((string)$a['id'])) ?>)" title="Edit / Kirim Ulang untuk Menimpa" class="p-1.5 text-amber-700 hover:bg-amber-50 rounded-lg transition-colors cursor-pointer">
                        <i data-lucide="edit-3" class="w-4 h-4"></i>
                      </button>
                      <?php if ($isAdmin): ?>
                        <button type="button" onclick="confirmDeleteAbsence(<?= e(json_encode($a['id'])) ?>, <?= e(json_encode($stuObj['name'] ?? 'Siswa')) ?>, <?= e(json_encode($a['status'])) ?>, <?= e(json_encode($a['date'])) ?>)" title="Hapus catatan" class="p-1.5 text-rose-600 hover:bg-rose-50 rounded-lg transition-colors cursor-pointer">
                          <i data-lucide="trash-2" class="w-4 h-4"></i>
                        </button>
                      <?php endif; ?>
                    </div>
                  </td>
                <?php endif; ?>
              </tr>
            <?php endforeach; ?>
            <tr id="list-abs-empty-row" class="<?= count($filteredAbsences) > 0 ? 'hidden' : '' ?>">
              <td colspan="<?= $canManage ? 6 : 5 ?>" class="py-12 text-center text-sm text-slate-500">Belum ada catatan Sakit, Izin, atau Alpha untuk filter ini.</td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>
  </div>

<?php elseif ($absSection === 'masuk-semua'): ?>
  <!-- KELAS MASUK SEMUA (HERO + 4-COLUMN KPI + CEK CEPAT + FORM INPUT) -->
  <div class="space-y-2.5">
    <!-- Vibrant Animated Hero Banner -->
    <div class="relative overflow-hidden rounded-xl bg-gradient-to-br from-emerald-600 via-teal-500 to-cyan-600 cbt-animated-gradient text-white px-3.5 py-2.5 md:px-4 md:py-3 shadow-md cbt-fade-up">
      <div aria-hidden="true" class="pointer-events-none absolute -top-12 -right-10 w-52 h-52 rounded-full bg-white/15 blur-2xl cbt-float-orb"></div>
      <div aria-hidden="true" class="pointer-events-none absolute -bottom-14 left-1/3 w-48 h-48 rounded-full bg-cyan-200/20 blur-2xl cbt-float-orb-reverse"></div>
      <div aria-hidden="true" class="pointer-events-none absolute inset-y-0 left-0 w-1/3 bg-gradient-to-r from-transparent via-white/10 to-transparent -skew-x-12 cbt-shimmer-sweep"></div>
      <div class="relative flex flex-wrap items-center justify-between gap-3">
        <div class="space-y-1 max-w-2xl">
          <div class="flex flex-wrap items-center gap-2 text-[11px] font-medium text-emerald-100">
            <i data-lucide="sparkles" class="w-3.5 h-3.5 shrink-0"></i>
            <span>Kehadiran Penuh 100%</span>
            <span aria-hidden="true">&middot;</span>
            <span class="font-mono tabular-nums"><?= $initTotalClassesCount ?> kelas</span>
            <span aria-hidden="true">&middot;</span>
            <span id="full-hero-date-full" class="font-mono tabular-nums"><?= $initDateFullClassCount ?> kelas 100% (<?= e($defaultEntryDate) ?>)</span>
            <span aria-hidden="true">&middot;</span>
            <span class="font-mono tabular-nums"><?= $absActiveStudentsCount ?> siswa aktif</span>
          </div>
          <h2 class="text-lg md:text-xl font-bold tracking-tight text-white"><?= e($subMeta[0]) ?></h2>
          <p class="text-xs text-emerald-50/95 leading-snug"><?= e($subMeta[1]) ?></p>
        </div>
        <div class="flex flex-wrap items-center gap-2 shrink-0">
          <a href="index.php?menu=absensi-ketidakhadiran" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-white bg-white/15 hover:bg-white/25 border border-white/25 rounded-xl backdrop-blur-xs transition-colors whitespace-nowrap shrink-0">
            <i data-lucide="user-x" class="w-3.5 h-3.5"></i>
            Sakit / Izin / Alpha
          </a>
          <a href="index.php?menu=absensi-data-masuk-semua" class="inline-flex items-center gap-1.5 px-3.5 py-1.5 text-xs font-semibold text-emerald-800 bg-white hover:bg-emerald-50 rounded-xl shadow-sm transition-colors whitespace-nowrap shrink-0">
            <i data-lucide="clipboard-check" class="w-3.5 h-3.5"></i>
            Data Masuk Semua
            <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
          </a>
        </div>
      </div>
    </div>

    <!-- 4-Column Jewel KPI Strip -->
    <?php
      $denomFullClasses = max(1, $initTotalClassesCount);
      $pctFullKpi = $initTotalClassesCount > 0 ? max(8, (int)round(($initDateFullClassCount / $denomFullClasses) * 100)) : 8;
      $pctAbsKpi = $initTotalClassesCount > 0 ? max(8, (int)round(($initDateAbsClassCount / $denomFullClasses) * 100)) : 8;
      $pctPendKpi = $initTotalClassesCount > 0 ? max(8, (int)round(($initDatePendingClassCount / $denomFullClasses) * 100)) : 8;
    ?>
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
      <div class="bg-gradient-to-br from-emerald-50 via-teal-50/70 to-cyan-100/70 border border-emerald-200/80 rounded-xl px-3.5 py-3 shadow-xs cbt-fade-up cbt-stagger-1">
        <div class="flex items-start justify-between gap-2">
          <div>
            <div id="full-kpi-full-label" class="text-xs font-semibold text-emerald-800">Kelas 100% (<?= e($defaultEntryDate) ?>)</div>
            <div class="text-xl font-bold text-slate-900 font-mono tabular-nums mt-0.5">
              <span id="full-kpi-full"><?= $initDateFullClassCount ?></span>
              <span class="text-xs font-semibold text-emerald-700 ml-1">/ <?= $initTotalClassesCount ?> kls</span>
            </div>
          </div>
          <span class="p-2 rounded-xl bg-gradient-to-br from-emerald-500 to-teal-600 text-white shadow-xs shrink-0">
            <i data-lucide="check-circle-2" class="w-4 h-4"></i>
          </span>
        </div>
        <div class="mt-2 h-1.5 w-full rounded-full bg-emerald-200/70 overflow-hidden">
          <div id="full-kpi-bar-full" class="h-full rounded-full bg-gradient-to-r from-emerald-500 to-teal-600 cbt-bar-grow" style="width: <?= $pctFullKpi ?>%"></div>
        </div>
      </div>

      <div class="bg-gradient-to-br from-amber-50 via-orange-50/70 to-yellow-100/70 border border-amber-200/80 rounded-xl px-3.5 py-3 shadow-xs cbt-fade-up cbt-stagger-2">
        <div class="flex items-start justify-between gap-2">
          <div>
            <div id="full-kpi-abs-label" class="text-xs font-semibold text-amber-800">Ada Absen (<?= e($defaultEntryDate) ?>)</div>
            <div class="text-xl font-bold text-slate-900 font-mono tabular-nums mt-0.5">
              <span id="full-kpi-abs"><?= $initDateAbsClassCount ?></span>
              <span class="text-xs font-semibold text-amber-700 ml-1">kls</span>
            </div>
          </div>
          <span class="p-2 rounded-xl bg-gradient-to-br from-amber-500 to-orange-600 text-white shadow-xs shrink-0">
            <i data-lucide="alert-triangle" class="w-4 h-4"></i>
          </span>
        </div>
        <div class="mt-2 h-1.5 w-full rounded-full bg-amber-200/70 overflow-hidden">
          <div id="full-kpi-bar-abs" class="h-full rounded-full bg-gradient-to-r from-amber-500 to-orange-600 cbt-bar-grow" style="width: <?= $pctAbsKpi ?>%"></div>
        </div>
      </div>

      <div class="bg-gradient-to-br from-sky-50 via-cyan-50/70 to-indigo-100/70 border border-sky-200/80 rounded-xl px-3.5 py-3 shadow-xs cbt-fade-up cbt-stagger-3">
        <div class="flex items-start justify-between gap-2">
          <div>
            <div id="full-kpi-pending-label" class="text-xs font-semibold text-sky-800">Belum Dicatat (<?= e($defaultEntryDate) ?>)</div>
            <div class="text-xl font-bold text-slate-900 font-mono tabular-nums mt-0.5">
              <span id="full-kpi-pending"><?= $initDatePendingClassCount ?></span>
              <span class="text-xs font-semibold text-sky-700 ml-1">kls</span>
            </div>
          </div>
          <span class="p-2 rounded-xl bg-gradient-to-br from-sky-500 to-indigo-600 text-white shadow-xs shrink-0">
            <i data-lucide="clock" class="w-4 h-4"></i>
          </span>
        </div>
        <div class="mt-2 h-1.5 w-full rounded-full bg-sky-200/70 overflow-hidden">
          <div id="full-kpi-bar-pending" class="h-full rounded-full bg-gradient-to-r from-sky-500 to-indigo-600 cbt-bar-grow" style="width: <?= $pctPendKpi ?>%"></div>
        </div>
      </div>

      <div class="bg-gradient-to-br from-violet-50 via-purple-50/70 to-fuchsia-100/70 border border-violet-200/80 rounded-xl px-3.5 py-3 shadow-xs cbt-fade-up cbt-stagger-4">
        <div class="flex items-start justify-between gap-2">
          <div>
            <div class="text-xs font-semibold text-violet-800">Arsip Masuk Semua</div>
            <div class="text-xl font-bold text-slate-900 font-mono tabular-nums mt-0.5">
              <span id="full-kpi-archive"><?= $initTotalFullArchiveCount ?></span>
              <span class="text-xs font-semibold text-violet-700 ml-1">catatan</span>
            </div>
          </div>
          <span class="p-2 rounded-xl bg-gradient-to-br from-violet-500 to-fuchsia-600 text-white shadow-xs shrink-0">
            <i data-lucide="clipboard-check" class="w-4 h-4"></i>
          </span>
        </div>
        <div class="mt-2 h-1.5 w-full rounded-full bg-violet-200/70 overflow-hidden">
          <div class="h-full rounded-full bg-gradient-to-r from-violet-500 to-fuchsia-600 cbt-bar-grow" style="width: <?= $initTotalFullArchiveCount > 0 ? 82 : 12 ?>%"></div>
        </div>
      </div>
    </div>

    <!-- Cek Cepat Kehadiran Penuh Hari Ini -->
    <div class="bg-white border border-emerald-200/80 rounded-xl overflow-hidden shadow-xs cbt-fade-up cbt-stagger-2">
      <div class="h-1 bg-gradient-to-r from-emerald-500 via-teal-500 to-cyan-500"></div>
      <div class="px-4 py-3 bg-gradient-to-r from-emerald-50/90 via-teal-50/50 to-cyan-50/60 border-b border-emerald-100 flex flex-wrap items-center justify-between gap-2.5">
        <div class="flex items-center gap-2.5">
          <span class="p-2 rounded-xl bg-gradient-to-br from-emerald-500 to-teal-600 text-white shadow-xs shrink-0">
            <i data-lucide="sun" class="w-4 h-4"></i>
          </span>
          <div>
            <h3 class="text-sm font-bold text-slate-900">Cek Cepat Kehadiran Penuh Hari Ini (<?= e($today) ?>)</h3>
            <p class="text-[11px] text-slate-600">Pilih tingkat lalu kelas untuk menandai 100% hadir dengan sekali klik.</p>
          </div>
        </div>
        <div class="flex items-center gap-2 px-3 py-1.5 rounded-xl bg-white/90 border border-emerald-200 text-xs font-mono tabular-nums font-bold text-emerald-800 shadow-2xs whitespace-nowrap shrink-0">
          <i data-lucide="check-circle-2" class="w-3.5 h-3.5 text-emerald-600 shrink-0"></i>
          <span id="quick-full-counter">0 / 0 kelas 100%</span>
        </div>
      </div>

      <div class="p-4 space-y-3">
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
          <div class="bg-gradient-to-br from-sky-50/80 via-white to-cyan-50/60 border border-sky-200/80 rounded-xl p-3">
            <div class="flex items-center justify-between gap-2 mb-1.5">
              <label for="quick-grade-level" class="inline-flex items-center gap-2 text-xs font-bold text-sky-950">
                <span class="inline-flex items-center justify-center w-5 h-5 rounded-md bg-gradient-to-br from-sky-500 to-cyan-600 text-white text-[11px] font-bold font-mono tabular-nums">1</span>
                <span>Pilih Tingkat Kelas</span>
              </label>
              <?php if ($isLockClass): ?>
                <span class="inline-flex items-center gap-1 px-1.5 py-0.5 text-[10px] font-semibold bg-amber-50 text-amber-800 border border-amber-200 rounded-md">
                  <i data-lucide="lock" class="w-2.5 h-2.5"></i> Terkunci
                </span>
              <?php endif; ?>
            </div>
            <select id="quick-grade-level" <?= $isLockClass ? 'disabled' : '' ?> class="w-full px-3 py-2 text-sm border border-sky-200 rounded-lg bg-white text-slate-800 disabled:bg-slate-100 disabled:text-slate-600 disabled:cursor-not-allowed focus:outline-none focus:ring-2 focus:ring-emerald-600">
              <?php foreach ($gradeLevels as $gl): ?>
                <option value="<?= e($gl) ?>" <?= $filterGrade === $gl ? 'selected' : '' ?>><?= e($gl) ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="bg-gradient-to-br from-indigo-50/80 via-white to-violet-50/60 border border-indigo-200/80 rounded-xl p-3">
            <div class="flex items-center justify-between gap-2 mb-1.5">
              <label for="quick-class-choice" class="inline-flex items-center gap-2 text-xs font-bold text-indigo-950">
                <span class="inline-flex items-center justify-center w-5 h-5 rounded-md bg-gradient-to-br from-indigo-600 to-violet-600 text-white text-[11px] font-bold font-mono tabular-nums">2</span>
                <span>Pilih Kelas</span>
              </label>
              <?php if ($isLockClass): ?>
                <span class="inline-flex items-center gap-1 px-1.5 py-0.5 text-[10px] font-semibold bg-amber-50 text-amber-800 border border-amber-200 rounded-md">
                  <i data-lucide="lock" class="w-2.5 h-2.5"></i> Terkunci
                </span>
              <?php endif; ?>
            </div>
            <select id="quick-class-choice" <?= $isLockClass ? 'disabled' : '' ?> class="w-full px-3 py-2 text-sm border border-indigo-200 rounded-lg bg-white text-slate-800 disabled:bg-slate-100 disabled:text-slate-600 disabled:cursor-not-allowed focus:outline-none focus:ring-2 focus:ring-emerald-600"></select>
          </div>
        </div>

        <div id="quick-full-grid" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3"></div>
      </div>
    </div>

    <?php if ($canManage): ?>
      <!-- Form Catat Kelas Masuk Semua -->
      <form id="full-form" class="bg-white border border-teal-200/80 rounded-xl overflow-hidden shadow-xs cbt-fade-up cbt-stagger-3">
        <div class="h-1 bg-gradient-to-r from-teal-500 via-emerald-500 to-indigo-500"></div>
        <div class="px-4 py-3 bg-gradient-to-r from-teal-50/80 via-emerald-50/50 to-sky-50/60 border-b border-teal-100 flex flex-wrap items-center justify-between gap-2.5">
          <div class="flex items-center gap-2.5">
            <span class="p-2 rounded-xl bg-gradient-to-br from-teal-500 to-emerald-600 text-white shadow-xs shrink-0">
              <i data-lucide="clipboard-check" class="w-4 h-4"></i>
            </span>
            <div>
              <h3 id="full-form-heading" class="text-sm font-bold text-slate-900">Formulir Catat Kelas Masuk Semua</h3>
              <p class="text-[11px] text-slate-600">Simpan kehadiran penuh 100% (nihil Sakit/Izin/Alpha) untuk tanggal tertentu.</p>
            </div>
          </div>
          <a href="index.php?menu=absensi-data-masuk-semua" class="inline-flex items-center gap-1.5 px-2.5 py-1 text-xs font-semibold text-emerald-800 bg-emerald-50 hover:bg-emerald-100 border border-emerald-200 rounded-lg transition-colors whitespace-nowrap shrink-0">
            Data Kelas Masuk Semua
            <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
          </a>
        </div>

        <div class="p-4 space-y-3">
          <div id="full-msg" class="hidden text-xs rounded-xl px-3 py-2.5"></div>
          <div id="full-overwrite-banner" class="hidden text-xs text-amber-950 bg-gradient-to-r from-amber-50 via-orange-50/70 to-emerald-50/60 border border-amber-200 rounded-xl px-3 py-2.5 flex flex-wrap items-center justify-between gap-2">
            <div id="full-overwrite-text"></div>
            <div class="flex items-center gap-1.5 shrink-0">
              <button type="button" id="full-load-existing-btn" onclick="loadExistingFullIntoForm()" class="hidden px-2.5 py-1 text-xs font-semibold text-amber-900 bg-white border border-amber-300 hover:bg-amber-100 rounded-lg cursor-pointer whitespace-nowrap">
                Muat Data Lama
              </button>
              <button type="button" id="full-cancel-edit-btn" onclick="cancelEditFull()" class="hidden px-2.5 py-1 text-xs font-semibold text-slate-700 bg-white border border-slate-300 hover:bg-slate-50 rounded-lg cursor-pointer whitespace-nowrap">
                Batal Edit
              </button>
            </div>
          </div>

          <input type="hidden" id="full-replace-id" value="">

          <div class="grid grid-cols-1 lg:grid-cols-12 gap-3 items-stretch">
            <div class="lg:col-span-6 bg-gradient-to-br from-sky-50/70 via-white to-teal-50/60 border border-teal-200/80 rounded-xl p-3 space-y-2.5">
              <div class="flex items-center gap-2">
                <span class="inline-flex items-center justify-center w-5 h-5 rounded-md bg-gradient-to-br from-teal-500 to-sky-600 text-white text-[11px] font-bold font-mono tabular-nums">1</span>
                <span class="text-xs font-bold text-teal-950">Tanggal &amp; Kelas Tingkat</span>
              </div>
              <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                <div>
                  <label for="full-date" class="block text-xs font-semibold text-slate-700 mb-1">Tanggal</label>
                  <input id="full-date" type="date" required value="<?= e($defaultEntryDate) ?>" onchange="checkFullDuplicateState(); renderFullDateKpis();" class="w-full px-3 py-2 text-sm font-mono border border-slate-300 rounded-lg bg-white focus:outline-none focus:ring-2 focus:ring-emerald-600">
                </div>
                <div>
                  <div class="flex items-center justify-between gap-1.5 mb-1">
                    <label for="full-grade-level" class="block text-xs font-semibold text-slate-700">Kelas Tingkat</label>
                    <?php if ($isLockClass): ?>
                      <span class="inline-flex items-center gap-0.5 px-1.5 py-0.5 text-[10px] font-semibold bg-amber-50 text-amber-800 border border-amber-200 rounded-md">
                        <i data-lucide="lock" class="w-2.5 h-2.5"></i> Terkunci
                      </span>
                    <?php endif; ?>
                  </div>
                  <select id="full-grade-level" <?= $isLockClass ? 'disabled' : '' ?> class="w-full px-3 py-2 text-sm border border-slate-300 rounded-lg bg-white disabled:bg-slate-100 disabled:text-slate-600 disabled:cursor-not-allowed focus:outline-none focus:ring-2 focus:ring-emerald-600">
                    <option value="">-- Pilih Kelas Tingkat --</option>
                    <?php foreach ($gradeLevels as $gl): ?>
                      <option value="<?= e($gl) ?>" <?= (($isLockClass || $gradeParamProvided) && $filterGrade === $gl) ? 'selected' : '' ?>><?= e($gl) ?></option>
                    <?php endforeach; ?>
                  </select>
                </div>
              </div>
            </div>

            <div class="lg:col-span-6 bg-gradient-to-br from-emerald-50/70 via-white to-indigo-50/60 border border-emerald-200/80 rounded-xl p-3 space-y-2.5">
              <div class="flex items-center gap-2">
                <span class="inline-flex items-center justify-center w-5 h-5 rounded-md bg-gradient-to-br from-emerald-600 to-indigo-600 text-white text-[11px] font-bold font-mono tabular-nums">2</span>
                <span class="text-xs font-bold text-emerald-950">Pilih Kelas &amp; Simpan 100%</span>
              </div>
              <div class="grid grid-cols-1 sm:grid-cols-12 gap-2.5 items-end">
                <div class="sm:col-span-7">
                  <div class="flex items-center justify-between gap-1.5 mb-1">
                    <label for="full-class-select" class="block text-xs font-semibold text-slate-700">Pilih Kelas</label>
                    <?php if ($isLockClass): ?>
                      <span class="inline-flex items-center gap-0.5 px-1.5 py-0.5 text-[10px] font-semibold bg-amber-50 text-amber-800 border border-amber-200 rounded-md">
                        <i data-lucide="lock" class="w-2.5 h-2.5"></i> Terkunci
                      </span>
                    <?php endif; ?>
                  </div>
                  <select id="full-class-select" <?= $isLockClass ? 'disabled' : '' ?> onchange="checkFullDuplicateState()" class="w-full px-3 py-2 text-sm border border-slate-300 rounded-lg bg-white disabled:bg-slate-100 disabled:text-slate-600 disabled:cursor-not-allowed focus:outline-none focus:ring-2 focus:ring-emerald-600"></select>
                </div>
                <div class="sm:col-span-5">
                  <button id="full-submit-btn" type="submit" disabled class="w-full inline-flex items-center justify-center gap-2 px-4 py-2 text-sm font-semibold text-white bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-700 hover:to-teal-700 disabled:opacity-50 rounded-xl shadow-xs transition-all whitespace-nowrap shrink-0 cursor-pointer">
                    <i data-lucide="clipboard-check" class="w-4 h-4 shrink-0"></i>
                    <span id="full-submit-label">Simpan 100%</span>
                  </button>
                </div>
              </div>
            </div>
          </div>
        </div>
      </form>
    <?php endif; ?>
  </div>

<?php elseif ($absSection === 'data-masuk-semua'):
  $dmsDates = [];
  $dmsClasses = [];
  foreach ($filteredFull as $ff) {
      if (!empty($ff['date'])) $dmsDates[(string)$ff['date']] = true;
      if (!empty($ff['classId'])) $dmsClasses[(string)$ff['classId']] = true;
  }
?>
  <!-- DATA KELAS MASUK SEMUA (NIHIL KETIDAKHADIRAN) -->
  <div class="space-y-2.5">
    <!-- Colorful Compact KPI Strip -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-2">
      <div class="bg-gradient-to-br from-emerald-50 via-white to-teal-50/80 border border-emerald-200/90 rounded-xl overflow-hidden shadow-2xs cbt-fade-up">
        <div class="h-1 bg-gradient-to-r from-emerald-500 to-teal-600"></div>
        <div class="px-3 py-2 flex items-center justify-between gap-2">
          <div>
            <div class="text-[10.5px] font-bold text-emerald-700">Total Ditampilkan</div>
            <div class="text-xl font-extrabold text-slate-900 font-mono tabular-nums leading-tight"><?= count($filteredFull) ?></div>
          </div>
          <span class="w-8 h-8 rounded-lg bg-gradient-to-br from-emerald-500 to-teal-600 text-white flex items-center justify-center shrink-0 shadow-xs">
            <i data-lucide="check-circle-2" class="w-4 h-4"></i>
          </span>
        </div>
      </div>
      <div class="bg-gradient-to-br from-teal-50 via-white to-cyan-50/80 border border-teal-200/90 rounded-xl overflow-hidden shadow-2xs cbt-fade-up cbt-stagger-1">
        <div class="h-1 bg-gradient-to-r from-teal-500 to-cyan-600"></div>
        <div class="px-3 py-2 flex items-center justify-between gap-2">
          <div>
            <div class="text-[10.5px] font-bold text-teal-700">Hari Tercatat</div>
            <div class="text-xl font-extrabold text-slate-900 font-mono tabular-nums leading-tight"><?= count($dmsDates) ?></div>
          </div>
          <span class="w-8 h-8 rounded-lg bg-gradient-to-br from-teal-500 to-cyan-600 text-white flex items-center justify-center shrink-0 shadow-xs">
            <i data-lucide="calendar-days" class="w-4 h-4"></i>
          </span>
        </div>
      </div>
      <div class="bg-gradient-to-br from-sky-50 via-white to-blue-50/80 border border-sky-200/90 rounded-xl overflow-hidden shadow-2xs cbt-fade-up cbt-stagger-2">
        <div class="h-1 bg-gradient-to-r from-sky-500 to-blue-600"></div>
        <div class="px-3 py-2 flex items-center justify-between gap-2">
          <div>
            <div class="text-[10.5px] font-bold text-sky-700">Kelas Tercatat</div>
            <div class="text-xl font-extrabold text-slate-900 font-mono tabular-nums leading-tight"><?= count($dmsClasses) ?></div>
          </div>
          <span class="w-8 h-8 rounded-lg bg-gradient-to-br from-sky-500 to-blue-600 text-white flex items-center justify-center shrink-0 shadow-xs">
            <i data-lucide="school" class="w-4 h-4"></i>
          </span>
        </div>
      </div>
      <div class="bg-gradient-to-br from-indigo-50 via-white to-purple-50/80 border border-indigo-200/90 rounded-xl overflow-hidden shadow-2xs cbt-fade-up cbt-stagger-3">
        <div class="h-1 bg-gradient-to-r from-indigo-500 to-purple-600"></div>
        <div class="px-3 py-2 flex items-center justify-between gap-2">
          <div>
            <div class="text-[10.5px] font-bold text-indigo-700">Total Semua Arsip</div>
            <div class="text-xl font-extrabold text-slate-900 font-mono tabular-nums leading-tight"><?= count($fullAttendance) ?></div>
          </div>
          <span class="w-8 h-8 rounded-lg bg-gradient-to-br from-indigo-500 to-purple-600 text-white flex items-center justify-center shrink-0 shadow-xs">
            <i data-lucide="award" class="w-4 h-4"></i>
          </span>
        </div>
      </div>
    </div>
    <?php if ($isAdmin): ?>
      <div id="confirm-delete-all-full-banner" class="hidden bg-rose-50 border border-rose-200 rounded-xl p-4 sm:px-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 shadow-xs">
        <div class="text-xs text-rose-900">
          <span class="font-bold">Konfirmasi Hapus Semua Kelas Masuk Semua: </span>
          Seluruh <?= count($fullAttendance) ?> catatan arsip kelas masuk semua (Nihil Ketidakhadiran) akan dipindahkan ke Arsip Data Terhapus.
        </div>
        <div class="flex items-center gap-2 shrink-0">
          <button type="button" onclick="toggleDeleteAllFullBanner(false)" class="px-3 py-1.5 text-xs font-semibold text-slate-700 bg-white hover:bg-slate-100 border border-slate-300 rounded-lg cursor-pointer">Batal</button>
          <button type="button" id="btn-confirm-delete-all-full" onclick="executeDeleteAllFull()" class="inline-flex items-center gap-1.5 px-3.5 py-1.5 text-xs font-semibold text-white bg-rose-600 hover:bg-rose-700 disabled:opacity-50 rounded-lg cursor-pointer">
            <i data-lucide="trash-2" class="w-3.5 h-3.5"></i> Ya, Hapus Semua
          </button>
        </div>
      </div>
    <?php endif; ?>

    <div class="bg-white border border-emerald-100 rounded-xl overflow-hidden shadow-xs">
      <div class="h-1 bg-gradient-to-r from-emerald-500 via-teal-500 to-sky-500"></div>
      <div class="px-3.5 py-2.5 bg-gradient-to-r from-emerald-50/70 via-white to-teal-50/50 border-b border-emerald-100 flex flex-wrap items-center justify-between gap-3">
        <div>
          <h3 class="text-base font-semibold text-slate-900">Arsip Data Kelas Masuk Semua (Nihil Ketidakhadiran)</h3>
          <p class="text-xs text-slate-500 mt-0.5">Penyimpanan terpisah khusus untuk hari dengan kehadiran kelas 100%</p>
        </div>
        <div class="flex flex-wrap items-center gap-2.5">
          <?php if ($canManage): ?>
            <a href="index.php?menu=absensi-masuk-semua" class="text-xs font-semibold text-emerald-700 hover:text-emerald-800 hover:underline whitespace-nowrap shrink-0">
              Catat Kelas Masuk Semua &rarr;
            </a>
          <?php endif; ?>
          <span id="list-full-count-badge" class="text-xs font-mono tabular-nums font-semibold text-emerald-700 bg-emerald-50 border border-emerald-200 px-2.5 py-1 rounded-lg whitespace-nowrap"><?= count($filteredFull) ?> catatan</span>
          <?php if ($isAdmin): ?>
            <button type="button" onclick="toggleDeleteAllFullBanner(true)" <?= count($fullAttendance) === 0 ? 'disabled' : '' ?> class="inline-flex items-center gap-1.5 px-3.5 py-2 text-xs font-semibold text-rose-700 bg-rose-50 hover:bg-rose-100 border border-rose-200 disabled:opacity-50 rounded-xl shadow-xs transition-colors whitespace-nowrap shrink-0 cursor-pointer">
              <i data-lucide="trash-2" class="w-3.5 h-3.5"></i> Hapus Semua
            </button>
          <?php endif; ?>
        </div>
      </div>

      <!-- Filter Tingkat, Kelas, Tanggal & Pencarian -->
      <div class="p-2.5 sm:px-3.5 bg-slate-50/80 border-b border-emerald-100/80 space-y-2.5">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 items-end">
          <div class="lg:col-span-3">
            <div class="flex items-center justify-between gap-2 mb-1">
              <label for="list-full-grade" class="block text-xs font-semibold text-slate-700">1. Pilih Kelas Tingkat</label>
              <?php if ($isLockClass): ?>
                <span class="inline-flex items-center gap-1 px-1.5 py-0.5 text-[10px] font-semibold bg-amber-50 text-amber-800 border border-amber-200 rounded-md">
                  <i data-lucide="lock" class="w-2.5 h-2.5"></i> Terkunci
                </span>
              <?php endif; ?>
            </div>
            <select id="list-full-grade" onchange="handleListFullGradeChange()" <?= $isLockClass ? 'disabled' : '' ?> class="w-full px-3 py-2 text-xs font-medium border border-slate-300 rounded-lg bg-white text-slate-800 disabled:bg-slate-100 disabled:text-slate-600 disabled:cursor-not-allowed focus:outline-none focus:ring-2 focus:ring-emerald-600">
              <?php if (!$isLockClass): ?>
                <option value="ALL" <?= $filterGrade === 'ALL' ? 'selected' : '' ?>>Semua Tingkat</option>
              <?php endif; ?>
              <?php foreach ($gradeLevels as $lvl): ?>
                <option value="<?= e($lvl) ?>" <?= $filterGrade === $lvl ? 'selected' : '' ?>><?= e($lvl) ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="lg:col-span-3">
            <div class="flex items-center justify-between gap-2 mb-1">
              <label for="list-full-class" class="block text-xs font-semibold text-slate-700">2. Pilih Kelas</label>
              <?php if ($isLockClass): ?>
                <span class="inline-flex items-center gap-1 px-1.5 py-0.5 text-[10px] font-semibold bg-amber-50 text-amber-800 border border-amber-200 rounded-md">
                  <i data-lucide="lock" class="w-2.5 h-2.5"></i> Terkunci
                </span>
              <?php endif; ?>
            </div>
            <select id="list-full-class" onchange="applyListFullFilter()" <?= $isLockClass ? 'disabled' : '' ?> class="w-full px-3 py-2 text-xs font-medium border border-slate-300 rounded-lg bg-white text-slate-800 disabled:bg-slate-100 disabled:text-slate-600 disabled:cursor-not-allowed focus:outline-none focus:ring-2 focus:ring-emerald-600"></select>
          </div>

          <div class="lg:col-span-3">
            <label for="list-full-date" class="block text-xs font-semibold text-slate-700 mb-1">Tanggal</label>
            <input id="list-full-date" type="date" value="<?= e($filterDate) ?>" onchange="applyListFullFilter()" class="w-full px-2.5 py-1.5 text-xs font-mono border border-slate-300 rounded-lg bg-white text-slate-800 focus:outline-none focus:ring-2 focus:ring-emerald-600" />
          </div>

          <div class="lg:col-span-3 flex items-center gap-1.5">
            <div class="relative flex-1">
              <i data-lucide="search" class="w-3.5 h-3.5 absolute left-2.5 top-1/2 -translate-y-1/2 text-slate-400 pointer-events-none"></i>
              <input id="list-full-search" type="text" value="<?= e($searchQuery) ?>" oninput="applyListFullFilter()" placeholder="Cari kelas / pencatat..." class="w-full pl-8 pr-2.5 py-2 text-xs border border-slate-300 rounded-lg bg-white text-slate-800 focus:outline-none focus:ring-2 focus:ring-emerald-600" />
            </div>
            <button id="list-full-reset-btn" type="button" onclick="resetListFullFilter()" title="Reset filter" class="hidden p-2 text-xs font-medium text-slate-500 hover:text-slate-800 hover:bg-slate-200/70 border border-slate-300 rounded-lg bg-white transition-colors cursor-pointer">
              <i data-lucide="x" class="w-3.5 h-3.5"></i>
            </button>
          </div>
        </div>

        <div id="list-full-active-chips" class="hidden flex flex-wrap items-center gap-1.5 pt-1 text-[11px]"></div>
      </div>

      <div class="overflow-x-auto max-h-[540px] overflow-y-auto">
        <table class="w-full text-sm">
          <thead class="sticky top-0 z-10">
            <tr class="border-b border-emerald-100 bg-gradient-to-r from-emerald-50 via-white to-teal-50 text-left text-xs font-semibold text-emerald-950">
              <th class="py-2 px-3">Tanggal</th>
              <th class="py-2 px-2.5">Kelas</th>
              <th class="py-2 px-2.5 text-right">Total Hadir</th>
              <th class="py-2 px-2.5">Pencatat</th>
              <?php if ($canManage): ?><th class="py-2 px-3 text-right">Aksi</th><?php endif; ?>
            </tr>
          </thead>
          <tbody id="list-full-tbody" class="divide-y divide-slate-100">
            <?php foreach ($fullSorted as $item):
              $clsObj = $classMap[$item['classId']] ?? null;
              $clsGrade = (string)($clsObj['gradeLevel'] ?? '');
              $searchHay = mb_strtolower(($clsObj['name'] ?? '') . ' ' . ($item['recordedBy'] ?? '') . ' ' . ($item['note'] ?? ''));
              $rowHidden = !$matchesTiered((string)$item['classId'])
                || ($filterDate !== '' && (string)$item['date'] !== $filterDate)
                || ($searchQuery !== '' && !str_contains($searchHay, mb_strtolower($searchQuery)));
            ?>
              <tr class="list-full-row hover:bg-emerald-50/35 transition-colors <?= $rowHidden ? 'hidden' : '' ?>"
                  data-grade="<?= e($clsGrade) ?>"
                  data-class-id="<?= e((string)$item['classId']) ?>"
                  data-date="<?= e((string)$item['date']) ?>"
                  data-search="<?= e($searchHay) ?>">
                <td class="py-2 px-3 font-mono tabular-nums text-xs text-slate-600 whitespace-nowrap"><?= e($item['date']) ?></td>
                <td class="py-3.5 px-4 font-semibold text-slate-900 whitespace-nowrap"><?= e($clsObj['name'] ?? '—') ?></td>
                <td class="py-3.5 px-4 text-right font-mono tabular-nums font-semibold text-emerald-700 whitespace-nowrap"><?= (int)$item['totalStudents'] ?> / <?= (int)$item['totalStudents'] ?> (100%)</td>
                <td class="py-3.5 px-4 text-xs text-slate-700"><?= e($item['recordedBy']) ?></td>
                <?php if ($canManage): ?>
                  <td class="py-2 px-3 text-right">
                    <div class="inline-flex items-center justify-end gap-1">
                      <button type="button" onclick="window.location.href='index.php?menu=absensi-masuk-semua&editFullId=' + encodeURIComponent(<?= e(json_encode((string)$item['id'])) ?>)" title="Edit / Kirim Ulang untuk Menimpa" class="p-1.5 text-emerald-700 hover:bg-emerald-50 rounded-lg transition-colors cursor-pointer">
                        <i data-lucide="edit-3" class="w-4 h-4"></i>
                      </button>
                      <?php if ($isAdmin): ?>
                        <button type="button" onclick="confirmDeleteFull(<?= e(json_encode($item['id'])) ?>, <?= e(json_encode($clsObj['name'] ?? 'Kelas')) ?>, <?= e(json_encode($item['date'])) ?>)" title="Hapus catatan" class="p-1.5 text-rose-600 hover:bg-rose-50 rounded-lg transition-colors cursor-pointer">
                          <i data-lucide="trash-2" class="w-4 h-4"></i>
                        </button>
                      <?php endif; ?>
                    </div>
                  </td>
                <?php endif; ?>
              </tr>
            <?php endforeach; ?>
            <tr id="list-full-empty-row" class="<?= count($filteredFull) > 0 ? 'hidden' : '' ?>">
              <td colspan="<?= $canManage ? 5 : 4 ?>" class="py-12 text-center text-sm text-slate-500">Belum ada catatan kelas masuk semua untuk filter ini.</td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>
  </div>

<?php elseif ($absSection === 'status-hari-ini'):
  $displayStatusClasses = $filterClassId !== 'ALL'
      ? array_values(array_filter($classesByGrade, static fn (array $c): bool => (string)$c['id'] === $filterClassId))
      : $classesByGrade;
  $teacherByClassMap = [];
  foreach ($homeroomTeachers as $ht) {
      if (!empty($ht['classId'])) {
          $teacherByClassMap[(string)$ht['classId']] = (string)($ht['name'] ?? '');
      }
  }
  $activeStudentsAll = array_values(array_filter($students, static fn (array $s): bool => strcasecmp(trim((string)($s['status'] ?? '')), 'Aktif') === 0));
  $absByClassToday = [];
  foreach ($absences as $a) {
      if ((string)($a['date'] ?? '') === $statusDate) {
          $absByClassToday[(string)$a['classId']][] = $a;
      }
  }
  $fullByClassToday = [];
  foreach ($fullAttendance as $f) {
      if ((string)($f['date'] ?? '') === $statusDate) {
          $fullByClassToday[(string)$f['classId']] = true;
      }
  }
  $stuCntByClass = [];
  foreach ($activeStudentsAll as $s) {
      $cid = (string)($s['classId'] ?? '');
      $stuCntByClass[$cid] = ($stuCntByClass[$cid] ?? 0) + 1;
  }
?>
  <!-- STATUS KELAS HARI INI -->
  <div class="bg-white border border-indigo-100 rounded-xl overflow-hidden shadow-xs">
    <div class="h-1 bg-gradient-to-r from-indigo-500 via-sky-500 to-emerald-500"></div>
    <div class="px-3.5 py-2.5 bg-gradient-to-r from-indigo-50/75 via-sky-50/40 to-white border-b border-indigo-100 flex flex-wrap items-center justify-between gap-3">
      <div class="flex items-start gap-3">
        <span class="p-2 rounded-lg bg-indigo-100 text-indigo-700 shrink-0 mt-0.5">
          <i data-lucide="school" class="w-4 h-4"></i>
        </span>
        <div>
          <h3 class="text-base font-semibold text-slate-900">
            Status Kelas <?= $statusDate === $today ? 'Hari Ini' : e('Tanggal ' . $statusDate) ?>
          </h3>
          <p class="text-xs text-slate-500 mt-0.5">
            <?= e($formatFullIndoDatePhp($statusDate)) ?> &middot; Menampilkan <?= count($displayStatusClasses) ?> kelas
          </p>
        </div>
      </div>
    </div>

    <div class="overflow-x-auto">
      <table class="w-full text-sm">
        <thead>
          <tr class="border-b border-slate-200 bg-slate-50/80 text-left text-xs font-semibold text-slate-600">
            <th class="py-2 px-3">Kelas</th>
            <th class="py-2 px-2.5">Tingkat</th>
            <th class="py-2 px-2.5">Wali Kelas</th>
            <th class="py-2 px-2.5 text-right">Siswa Aktif</th>
            <th class="py-2 px-3">Kehadiran</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
          <?php foreach ($displayStatusClasses as $cls):
            $cid = (string)$cls['id'];
            $stuCnt = $stuCntByClass[$cid] ?? 0;
            $absList = $absByClassToday[$cid] ?? [];
            $sCnt = count(array_filter($absList, static fn (array $a): bool => ($a['status'] ?? '') === 'Sakit'));
            $iCnt = count(array_filter($absList, static fn (array $a): bool => ($a['status'] ?? '') === 'Izin'));
            $aCnt = count(array_filter($absList, static fn (array $a): bool => ($a['status'] ?? '') === 'Alpha'));
            $isFullDay = !empty($fullByClassToday[$cid]);
            $waliName = ($teacherByClassMap[$cid] ?? '') !== '' ? $teacherByClassMap[$cid] : (trim((string)($cls['homeroomTeacher'] ?? '')) ?: '—');
          ?>
            <tr class="hover:bg-indigo-50/30 transition-colors">
              <td class="py-2 px-3 font-semibold text-slate-900 whitespace-nowrap"><?= e($cls['name']) ?></td>
              <td class="py-3.5 px-4 text-xs font-medium text-violet-700 whitespace-nowrap"><?= e($cls['gradeLevel']) ?></td>
              <td class="py-3.5 px-4 text-slate-600 whitespace-nowrap"><?= e($waliName) ?></td>
              <td class="py-3.5 px-4 text-right font-mono tabular-nums text-slate-700 whitespace-nowrap"><?= $stuCnt ?></td>
              <td class="py-2 px-3 whitespace-nowrap">
                <?php if ($isFullDay): ?>
                  <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-emerald-700">
                    <i data-lucide="check-circle-2" class="w-3.5 h-3.5"></i>
                    Masuk Semua (100%)
                  </span>
                <?php elseif (count($absList) > 0): ?>
                  <span class="text-xs font-medium text-amber-800">
                    <?= count($absList) ?> tidak hadir (S:<?= $sCnt ?> &middot; I:<?= $iCnt ?> &middot; A:<?= $aCnt ?>)
                  </span>
                <?php else: ?>
                  <span class="text-xs text-slate-500">Belum dicatat hari ini</span>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
          <?php if (count($displayStatusClasses) === 0): ?>
            <tr>
              <td colspan="5" class="py-12 text-center text-sm text-slate-500">
                Belum ada data kelas yang sesuai dengan filter tingkat atau kelas.
              </td>
            </tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
<?php endif; ?>
