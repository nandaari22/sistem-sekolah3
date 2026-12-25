<?php if ($absSection === 'mbolos-input'): ?>
  <!-- INPUT SISWA MBOLOS -->
  <div class="space-y-2.5">
    <!-- Vibrant Animated Hero Banner -->
    <div class="relative overflow-hidden rounded-xl bg-gradient-to-br from-rose-600 via-red-600 to-orange-600 cbt-animated-gradient text-white px-3.5 py-2.5 md:px-4 md:py-3 shadow-md cbt-fade-up">
      <div aria-hidden="true" class="pointer-events-none absolute -top-12 -right-10 w-52 h-52 rounded-full bg-white/15 blur-2xl cbt-float-orb"></div>
      <div aria-hidden="true" class="pointer-events-none absolute -bottom-14 left-1/3 w-48 h-48 rounded-full bg-amber-300/20 blur-2xl cbt-float-orb-reverse"></div>
      <div aria-hidden="true" class="pointer-events-none absolute inset-y-0 left-0 w-1/3 bg-gradient-to-r from-transparent via-white/10 to-transparent -skew-x-12 cbt-shimmer-sweep"></div>
      <div class="relative flex flex-wrap items-center justify-between gap-3">
        <div class="space-y-1 max-w-2xl">
          <div class="flex flex-wrap items-center gap-2 text-[11px] font-medium text-rose-100">
            <i data-lucide="alert-triangle" class="w-3.5 h-3.5 shrink-0"></i>
            <span>Pencatatan Khusus Mbolos</span>
            <span aria-hidden="true">&middot;</span>
            <span id="mbolos-hero-date-events" class="font-mono tabular-nums"><?= (int)$initMbolosEvents ?> kejadian (<?= e($defaultEntryDate) ?>)</span>
            <span aria-hidden="true">&middot;</span>
            <span id="mbolos-hero-date-students" class="font-mono tabular-nums"><?= (int)$initMbolosUniqueStudents ?> siswa</span>
          </div>
          <h2 class="text-lg md:text-xl font-bold tracking-tight text-white">Absensi — Input Siswa Mbolos</h2>
          <p class="text-xs text-rose-50/95 leading-snug">Pencatatan khusus siswa yang meninggalkan jam pelajaran / tidak berada di kelas saat KBM berlangsung.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2 shrink-0">
          <a href="index.php?menu=absensi-mbolos-harian" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-white bg-white/15 hover:bg-white/25 border border-white/25 rounded-xl backdrop-blur-xs transition-colors whitespace-nowrap shrink-0">
            <i data-lucide="calendar-days" class="w-3.5 h-3.5"></i>
            Rekap Harian
          </a>
          <a href="index.php?menu=absensi-mbolos-riwayat" class="inline-flex items-center gap-1.5 px-3.5 py-1.5 text-xs font-semibold text-rose-800 bg-white hover:bg-rose-50 rounded-xl shadow-sm transition-colors whitespace-nowrap shrink-0">
            <i data-lucide="clipboard-check" class="w-3.5 h-3.5"></i>
            Riwayat Mbolos
            <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
          </a>
        </div>
      </div>
    </div>

    <!-- 4-Column Jewel KPI Strip -->
    <?php
      $initMbolosEvPct = $initMbolosEvents > 0 ? max(12, min(100, (int)round(($initMbolosEvents / 15) * 100))) : 8;
      $initMbolosStuPct = $initMbolosUniqueStudents > 0 ? max(12, min(100, (int)round(($initMbolosUniqueStudents / max(1, $initMbolosEvents)) * 100))) : 8;
      $initMbolosClsPct = $initTotalClassesCount > 0 ? max(8, min(100, (int)round(($initMbolosUniqueClasses / max(1, $initTotalClassesCount)) * 100))) : 8;
    ?>
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
      <div class="bg-gradient-to-br from-rose-50 via-red-50/70 to-pink-100/70 border border-rose-200/80 rounded-xl px-3.5 py-3 shadow-xs cbt-fade-up cbt-stagger-1">
        <div class="flex items-start justify-between gap-2">
          <div>
            <div id="mbolos-kpi-events-label" class="text-xs font-semibold text-rose-800">Total Kejadian (<?= e($defaultEntryDate) ?>)</div>
            <div id="mbolos-kpi-events" class="text-xl font-bold text-slate-900 font-mono tabular-nums mt-0.5"><?= (int)$initMbolosEvents ?></div>
          </div>
          <span class="p-2 rounded-xl bg-gradient-to-br from-rose-500 to-red-600 text-white shadow-xs shrink-0">
            <i data-lucide="alert-triangle" class="w-4 h-4"></i>
          </span>
        </div>
        <div class="mt-2 h-1.5 w-full rounded-full bg-rose-200/70 overflow-hidden">
          <div id="mbolos-kpi-bar-events" class="h-full rounded-full bg-gradient-to-r from-rose-500 to-red-600 cbt-bar-grow" style="width: <?= $initMbolosEvPct ?>%;"></div>
        </div>
      </div>

      <div class="bg-gradient-to-br from-orange-50 via-amber-50/70 to-yellow-100/70 border border-orange-200/80 rounded-xl px-3.5 py-3 shadow-xs cbt-fade-up cbt-stagger-2">
        <div class="flex items-start justify-between gap-2">
          <div>
            <div id="mbolos-kpi-students-label" class="text-xs font-semibold text-orange-800">Siswa Terlibat (<?= e($defaultEntryDate) ?>)</div>
            <div id="mbolos-kpi-students" class="text-xl font-bold text-slate-900 font-mono tabular-nums mt-0.5"><?= (int)$initMbolosUniqueStudents ?></div>
          </div>
          <span class="p-2 rounded-xl bg-gradient-to-br from-orange-500 to-amber-600 text-white shadow-xs shrink-0">
            <i data-lucide="users" class="w-4 h-4"></i>
          </span>
        </div>
        <div class="mt-2 h-1.5 w-full rounded-full bg-orange-200/70 overflow-hidden">
          <div id="mbolos-kpi-bar-students" class="h-full rounded-full bg-gradient-to-r from-orange-500 to-amber-600 cbt-bar-grow" style="width: <?= $initMbolosStuPct ?>%;"></div>
        </div>
      </div>

      <div class="bg-gradient-to-br from-sky-50 via-cyan-50/70 to-blue-100/70 border border-sky-200/80 rounded-xl px-3.5 py-3 shadow-xs cbt-fade-up cbt-stagger-3">
        <div class="flex items-start justify-between gap-2">
          <div>
            <div id="mbolos-kpi-classes-label" class="text-xs font-semibold text-sky-800">Kelas Terdampak (<?= e($defaultEntryDate) ?>)</div>
            <div id="mbolos-kpi-classes" class="text-xl font-bold text-slate-900 font-mono tabular-nums mt-0.5"><?= (int)$initMbolosUniqueClasses ?></div>
          </div>
          <span class="p-2 rounded-xl bg-gradient-to-br from-sky-500 to-blue-600 text-white shadow-xs shrink-0">
            <i data-lucide="school" class="w-4 h-4"></i>
          </span>
        </div>
        <div class="mt-2 h-1.5 w-full rounded-full bg-sky-200/70 overflow-hidden">
          <div id="mbolos-kpi-bar-classes" class="h-full rounded-full bg-gradient-to-r from-sky-500 to-blue-600 cbt-bar-grow" style="width: <?= $initMbolosClsPct ?>%;"></div>
        </div>
      </div>

      <div class="bg-gradient-to-br from-violet-50 via-purple-50/70 to-fuchsia-100/70 border border-violet-200/80 rounded-xl px-3.5 py-3 shadow-xs cbt-fade-up cbt-stagger-4">
        <div class="flex items-start justify-between gap-2">
          <div>
            <div id="mbolos-kpi-subject-label" class="text-xs font-semibold text-violet-800">Mapel Terbanyak (<?= e($defaultEntryDate) ?>)</div>
            <div id="mbolos-kpi-subject" class="text-sm font-bold text-slate-900 mt-1 truncate" title="<?= e($initMbolosTopSubject) ?>">
              <?= $initMbolosTopSubjectCount > 0 ? e($initMbolosTopSubject . ' (' . $initMbolosTopSubjectCount . 'x)') : '—' ?>
            </div>
          </div>
          <span class="p-2 rounded-xl bg-gradient-to-br from-violet-500 to-purple-600 text-white shadow-xs shrink-0">
            <i data-lucide="book-open" class="w-4 h-4"></i>
          </span>
        </div>
        <div class="mt-2 h-1.5 w-full rounded-full bg-violet-200/70 overflow-hidden">
          <div id="mbolos-kpi-bar-subject" class="h-full rounded-full bg-gradient-to-r from-violet-500 to-purple-600 cbt-bar-grow" style="width: <?= $initMbolosTopSubjectCount > 0 ? 85 : 15 ?>%;"></div>
        </div>
      </div>
    </div>

    <?php if ($canManage): ?>
      <!-- Full-Width 3-Step Form -->
      <form id="mbolos-form" class="bg-white border border-rose-200/80 rounded-xl overflow-hidden shadow-xs cbt-fade-up cbt-stagger-2">
        <div class="h-1 bg-gradient-to-r from-rose-500 via-red-500 to-orange-500"></div>
        <div class="px-4 py-3 bg-gradient-to-r from-rose-50/80 via-red-50/40 to-orange-50/40 border-b border-rose-100 flex flex-wrap items-center justify-between gap-2.5">
          <div class="flex items-center gap-2.5">
            <span class="p-2 rounded-xl bg-gradient-to-br from-rose-500 to-red-600 text-white shadow-xs shrink-0">
              <i data-lucide="alert-triangle" class="w-4 h-4"></i>
            </span>
            <div>
              <h3 id="mbolos-form-heading" class="text-sm font-bold text-slate-900">Formulir Catat Siswa Mbolos Jam Pelajaran</h3>
              <p class="text-[11px] text-slate-600">Pencatatan khusus tanpa menimpa data Sakit / Izin / Alpha pagi hari.</p>
            </div>
          </div>
          <a href="index.php?menu=absensi-mbolos-riwayat" class="inline-flex items-center gap-1.5 px-2.5 py-1 text-xs font-semibold text-rose-800 bg-rose-50 hover:bg-rose-100 border border-rose-200 rounded-lg transition-colors whitespace-nowrap shrink-0">
            Riwayat Catatan Mbolos
            <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
          </a>
        </div>

        <div class="p-4 space-y-3">
          <div id="mbolos-msg" class="hidden text-xs rounded-xl p-3"></div>
          <div id="mbolos-overwrite-banner" class="hidden text-xs text-amber-950 bg-gradient-to-r from-amber-50 via-orange-50/70 to-rose-50/60 border border-amber-200 rounded-xl px-3 py-2.5 flex flex-wrap items-center justify-between gap-2">
            <div id="mbolos-overwrite-text"></div>
            <div class="flex items-center gap-1.5 shrink-0">
              <button type="button" id="mbolos-load-existing-btn" onclick="loadExistingMbolosIntoForm()" class="hidden px-2.5 py-1 text-xs font-semibold text-amber-900 bg-white border border-amber-300 hover:bg-amber-100 rounded-lg cursor-pointer whitespace-nowrap">
                Muat Data Lama
              </button>
              <button type="button" id="mbolos-cancel-edit-btn" onclick="cancelEditMbolos()" class="hidden px-2.5 py-1 text-xs font-semibold text-slate-700 bg-white border border-slate-300 hover:bg-slate-50 rounded-lg cursor-pointer whitespace-nowrap">
                Batal Edit
              </button>
            </div>
          </div>

          <input type="hidden" id="mbolos-replace-id" value="">

          <!-- Langkah 1: Tanggal & Identitas Siswa -->
          <div class="bg-gradient-to-br from-rose-50/60 via-white to-orange-50/50 border border-rose-200/70 rounded-xl p-3 space-y-2.5">
            <div class="flex flex-wrap items-center justify-between gap-2">
              <div class="flex items-center gap-2">
                <span class="inline-flex items-center justify-center w-5 h-5 rounded-md bg-gradient-to-br from-rose-600 to-orange-500 text-white text-[11px] font-bold font-mono tabular-nums">1</span>
                <span class="text-xs font-bold text-slate-900">Tanggal Kejadian &amp; Siswa</span>
              </div>
              <?php if ($isLockClass): ?>
                <span class="inline-flex items-center gap-1 px-1.5 py-0.5 text-[10px] font-semibold bg-amber-50 text-amber-800 border border-amber-200 rounded-md">
                  <i data-lucide="lock" class="w-2.5 h-2.5"></i> Kelas Terkunci
                </span>
              <?php endif; ?>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3">
              <div class="lg:col-span-3">
                <label for="mbolos-date" class="block text-[11px] font-semibold text-slate-700 mb-1">Tanggal Pantau</label>
                <input id="mbolos-date" type="date" required value="<?= e($defaultEntryDate) ?>" onchange="checkMbolosDuplicateState(); renderMbolosDateKpis()" class="w-full px-2.5 py-1.5 text-xs font-mono border border-slate-300 rounded-lg bg-white focus:outline-none focus:ring-2 focus:ring-rose-500">
              </div>
              <div class="lg:col-span-3">
                <label for="mbolos-grade" class="block text-[11px] font-semibold text-slate-700 mb-1">Tingkat</label>
                <select id="mbolos-grade" <?= $isLockClass ? 'disabled' : '' ?> class="w-full px-2.5 py-1.5 text-xs font-medium border border-slate-300 rounded-lg bg-white disabled:bg-slate-100 disabled:text-slate-600 disabled:cursor-not-allowed focus:outline-none focus:ring-2 focus:ring-rose-500">
                  <?php foreach ($gradeLevels as $gl): ?>
                    <option value="<?= e($gl) ?>" <?= ($filterGrade === $gl) ? 'selected' : '' ?>><?= e($gl) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="lg:col-span-3">
                <label for="mbolos-class" class="block text-[11px] font-semibold text-slate-700 mb-1">Kelas</label>
                <select id="mbolos-class" <?= $isLockClass ? 'disabled' : '' ?> class="w-full px-2.5 py-1.5 text-xs font-medium border border-slate-300 rounded-lg bg-white disabled:bg-slate-100 disabled:text-slate-600 disabled:cursor-not-allowed focus:outline-none focus:ring-2 focus:ring-rose-500"></select>
              </div>
              <div class="lg:col-span-3">
                <label for="mbolos-student" class="block text-[11px] font-semibold text-slate-700 mb-1">Nama Siswa</label>
                <select id="mbolos-student" onchange="checkMbolosDuplicateState()" class="w-full px-2.5 py-1.5 text-xs font-medium border border-slate-300 rounded-lg bg-white focus:outline-none focus:ring-2 focus:ring-rose-500"></select>
              </div>
            </div>
          </div>

          <!-- Langkah 2: Jam Pelajaran & Mata Pelajaran -->
          <div class="bg-gradient-to-br from-orange-50/60 via-white to-amber-50/50 border border-orange-200/70 rounded-xl p-3 space-y-2.5">
            <div class="flex items-center gap-2">
              <span class="inline-flex items-center justify-center w-5 h-5 rounded-md bg-gradient-to-br from-orange-600 to-amber-500 text-white text-[11px] font-bold font-mono tabular-nums">2</span>
              <span class="text-xs font-bold text-slate-900">Jam Pelajaran &amp; Mata Pelajaran</span>
            </div>
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-3">
              <div class="lg:col-span-7 space-y-2">
                <label for="mbolos-hour-slot" class="block text-[11px] font-semibold text-slate-700">Jam Pelajaran yang Ditinggalkan</label>
                <input id="mbolos-hour-slot" type="text" required value="Jam ke 1-2" oninput="updateMbolosPresetButtons(); checkMbolosDuplicateState()" placeholder="Contoh: Jam ke 3-4, Setelah Istirahat..." class="w-full px-2.5 py-1.5 text-xs border border-slate-300 rounded-lg bg-white focus:outline-none focus:ring-2 focus:ring-rose-500">
                <div class="flex flex-wrap gap-1">
                  <?php foreach ($mbolosHourPresets as $preset): ?>
                    <button type="button" data-mbolos-preset="<?= e($preset) ?>" onclick="setMbolosHourPreset(<?= e(json_encode($preset)) ?>)" class="mbolos-preset-btn px-2 py-1 text-[11px] font-semibold rounded-lg border transition-colors cursor-pointer <?= $preset === 'Jam ke 1-2' ? 'bg-rose-600 text-white border-rose-600' : 'bg-rose-50/70 text-rose-800 border-rose-200 hover:bg-rose-100' ?>">
                      <?= e($preset) ?>
                    </button>
                  <?php endforeach; ?>
                </div>
              </div>
              <div class="lg:col-span-5">
                <label for="mbolos-subject" class="block text-[11px] font-semibold text-slate-700 mb-1">Mata Pelajaran</label>
                <select id="mbolos-subject" class="w-full px-2.5 py-1.5 text-xs border border-slate-300 rounded-lg bg-white text-slate-800 focus:outline-none focus:ring-2 focus:ring-rose-500">
                  <option value="">-- Pilih Mata Pelajaran (Opsional) --</option>
                  <?php foreach ($mbolosSubjectOptions as $subOpt): ?>
                    <option value="<?= e($subOpt['name']) ?>"><?= e($subOpt['label']) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
            </div>
          </div>

          <!-- Langkah 3: Pelapor & Keterangan / Lokasi -->
          <div class="bg-gradient-to-br from-amber-50/60 via-white to-yellow-50/50 border border-amber-200/70 rounded-xl p-3 space-y-2.5">
            <div class="flex items-center gap-2">
              <span class="inline-flex items-center justify-center w-5 h-5 rounded-md bg-gradient-to-br from-amber-600 to-yellow-500 text-white text-[11px] font-bold font-mono tabular-nums">3</span>
              <span class="text-xs font-bold text-slate-900">Pelapor &amp; Lokasi Ditemukan</span>
            </div>
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-3 items-end">
              <div class="lg:col-span-4">
                <label for="mbolos-recorded-by" class="block text-[11px] font-semibold text-slate-700 mb-1">Pelapor / Guru</label>
                <input id="mbolos-recorded-by" type="text" placeholder="Kosongkan untuk memakai nama akun login" class="w-full px-2.5 py-1.5 text-xs border border-slate-300 rounded-lg bg-white focus:outline-none focus:ring-2 focus:ring-rose-500">
              </div>
              <div class="lg:col-span-5">
                <label for="mbolos-note" class="block text-[11px] font-semibold text-slate-700 mb-1">Lokasi / Keterangan</label>
                <input id="mbolos-note" type="text" placeholder="Misal: Ditemukan di kantin saat KBM berlangsung..." class="w-full px-2.5 py-1.5 text-xs border border-slate-300 rounded-lg bg-white focus:outline-none focus:ring-2 focus:ring-rose-500">
              </div>
              <div class="lg:col-span-3">
                <button id="mbolos-submit-btn" type="submit" class="w-full inline-flex items-center justify-center gap-1.5 px-4 py-2 text-xs font-semibold text-white bg-gradient-to-r from-rose-600 to-red-600 hover:from-rose-700 hover:to-red-700 disabled:opacity-50 rounded-xl shadow-xs transition-all whitespace-nowrap cursor-pointer">
                  <i data-lucide="plus" class="w-4 h-4"></i>
                  <span id="mbolos-submit-label">Simpan Siswa Mbolos</span>
                </button>
              </div>
            </div>
          </div>
        </div>
      </form>
    <?php else: ?>
      <div class="bg-rose-50/70 border border-rose-200 rounded-xl p-6 text-sm text-rose-900">
        Mode hanya-baca aktif. Silakan buka <a href="index.php?menu=absensi-mbolos-riwayat" class="font-semibold underline">Riwayat Catatan Siswa Mbolos</a> untuk melihat data.
      </div>
    <?php endif; ?>
  </div>

<?php elseif ($absSection === 'mbolos-riwayat'):
  $filteredTruanciesList = array_values(array_filter($truanciesSorted, static function (array $t) use ($matchesTiered, $filterDate, $searchQuery, $studentMap, $classMap): bool {
      if (!$matchesTiered((string)$t['classId'])) return false;
      if ($filterDate !== '' && (string)$t['date'] !== $filterDate) return false;
      if ($searchQuery !== '') {
          $q = mb_strtolower($searchQuery);
          $stu = $studentMap[$t['studentId']] ?? [];
          $cls = $classMap[$t['classId']] ?? [];
          $hay = mb_strtolower(($stu['name'] ?? '') . ' ' . ($stu['nis'] ?? '') . ' ' . ($cls['name'] ?? '') . ' ' . ($t['hourSlot'] ?? '') . ' ' . ($t['subject'] ?? '') . ' ' . ($t['note'] ?? '') . ' ' . ($t['recordedBy'] ?? ''));
          if (!str_contains($hay, $q)) return false;
      }
      return true;
  }));
  $mrStudents = [];
  $mrClasses = [];
  foreach ($filteredTruanciesList as $mt) {
      if (!empty($mt['studentId'])) $mrStudents[(string)$mt['studentId']] = true;
      if (!empty($mt['classId'])) $mrClasses[(string)$mt['classId']] = true;
  }
?>
  <!-- RIWAYAT CATATAN SISWA MBOLOS -->
  <div class="space-y-2.5">
    <!-- Colorful Compact KPI Strip -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-2">
      <div class="bg-gradient-to-br from-rose-50 via-white to-red-50/80 border border-rose-200/90 rounded-xl overflow-hidden shadow-2xs cbt-fade-up">
        <div class="h-1 bg-gradient-to-r from-rose-500 to-red-600"></div>
        <div class="px-3 py-2 flex items-center justify-between gap-2">
          <div>
            <div class="text-[10.5px] font-bold text-rose-700">Kejadian (Filter)</div>
            <div class="text-xl font-extrabold text-slate-900 font-mono tabular-nums leading-tight"><?= count($filteredTruanciesList) ?></div>
          </div>
          <span class="w-8 h-8 rounded-lg bg-gradient-to-br from-rose-500 to-red-600 text-white flex items-center justify-center shrink-0 shadow-xs">
            <i data-lucide="alert-triangle" class="w-4 h-4"></i>
          </span>
        </div>
      </div>
      <div class="bg-gradient-to-br from-orange-50 via-white to-amber-50/80 border border-orange-200/90 rounded-xl overflow-hidden shadow-2xs cbt-fade-up cbt-stagger-1">
        <div class="h-1 bg-gradient-to-r from-orange-500 to-amber-500"></div>
        <div class="px-3 py-2 flex items-center justify-between gap-2">
          <div>
            <div class="text-[10.5px] font-bold text-orange-700">Siswa Terlibat</div>
            <div class="text-xl font-extrabold text-slate-900 font-mono tabular-nums leading-tight"><?= count($mrStudents) ?></div>
          </div>
          <span class="w-8 h-8 rounded-lg bg-gradient-to-br from-orange-500 to-amber-500 text-white flex items-center justify-center shrink-0 shadow-xs">
            <i data-lucide="users" class="w-4 h-4"></i>
          </span>
        </div>
      </div>
      <div class="bg-gradient-to-br from-fuchsia-50 via-white to-pink-50/80 border border-fuchsia-200/90 rounded-xl overflow-hidden shadow-2xs cbt-fade-up cbt-stagger-2">
        <div class="h-1 bg-gradient-to-r from-fuchsia-500 to-pink-600"></div>
        <div class="px-3 py-2 flex items-center justify-between gap-2">
          <div>
            <div class="text-[10.5px] font-bold text-fuchsia-700">Kelas Terdampak</div>
            <div class="text-xl font-extrabold text-slate-900 font-mono tabular-nums leading-tight"><?= count($mrClasses) ?></div>
          </div>
          <span class="w-8 h-8 rounded-lg bg-gradient-to-br from-fuchsia-500 to-pink-600 text-white flex items-center justify-center shrink-0 shadow-xs">
            <i data-lucide="school" class="w-4 h-4"></i>
          </span>
        </div>
      </div>
      <div class="bg-gradient-to-br from-sky-50 via-white to-indigo-50/80 border border-sky-200/90 rounded-xl overflow-hidden shadow-2xs cbt-fade-up cbt-stagger-3">
        <div class="h-1 bg-gradient-to-r from-sky-500 to-indigo-600"></div>
        <div class="px-3 py-2 flex items-center justify-between gap-2">
          <div>
            <div class="text-[10.5px] font-bold text-sky-700">Total Semua Arsip</div>
            <div class="text-xl font-extrabold text-slate-900 font-mono tabular-nums leading-tight"><?= count($truancies) ?></div>
          </div>
          <span class="w-8 h-8 rounded-lg bg-gradient-to-br from-sky-500 to-indigo-600 text-white flex items-center justify-center shrink-0 shadow-xs">
            <i data-lucide="clock" class="w-4 h-4"></i>
          </span>
        </div>
      </div>
    </div>
    <?php if ($isAdmin): ?>
      <div id="confirm-delete-all-mbolos-banner" class="hidden bg-rose-50 border border-rose-200 rounded-xl p-4 sm:px-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 shadow-xs">
        <div class="text-xs text-rose-900">
          <span class="font-bold">Konfirmasi Hapus Semua Catatan Mbolos: </span>
          Seluruh <?= count($truancies) ?> catatan siswa mbolos akan dipindahkan ke Arsip Data Terhapus dan dapat dipulihkan oleh Admin.
        </div>
        <div class="flex items-center gap-2 shrink-0">
          <button type="button" onclick="toggleDeleteAllMbolosBanner(false)" class="px-3 py-1.5 text-xs font-semibold text-slate-700 bg-white hover:bg-slate-100 border border-slate-300 rounded-lg cursor-pointer">Batal</button>
          <button type="button" id="btn-confirm-delete-all-mbolos" onclick="executeDeleteAllMbolos()" class="inline-flex items-center gap-1.5 px-3.5 py-1.5 text-xs font-semibold text-white bg-rose-600 hover:bg-rose-700 disabled:opacity-50 rounded-lg cursor-pointer">
            <i data-lucide="trash-2" class="w-3.5 h-3.5"></i> Ya, Hapus Semua
          </button>
        </div>
      </div>
    <?php endif; ?>

    <div class="bg-white border border-rose-100 rounded-xl overflow-hidden shadow-xs">
      <div class="h-1 bg-gradient-to-r from-rose-500 via-red-500 to-orange-500"></div>
      <div class="px-3.5 py-2.5 bg-gradient-to-r from-rose-50/70 via-white to-orange-50/50 border-b border-rose-100 flex flex-wrap items-center justify-between gap-3">
        <div>
          <h3 class="text-base font-semibold text-slate-900">Riwayat Catatan Siswa Mbolos</h3>
          <p id="list-mbolos-subtitle" class="text-xs text-slate-500 mt-0.5">Menampilkan <?= count($filteredTruanciesList) ?> catatan kejadian mbolos jam pelajaran</p>
        </div>
        <div class="flex flex-wrap items-center gap-2.5">
          <?php if ($canManage): ?>
            <a href="index.php?menu=absensi-mbolos-input" class="text-xs font-semibold text-rose-700 hover:text-rose-800 hover:underline whitespace-nowrap shrink-0">
              Input Siswa Mbolos &rarr;
            </a>
          <?php endif; ?>
          <a href="index.php?menu=absensi-mbolos-harian" class="text-xs font-semibold text-rose-700 hover:text-rose-800 hover:underline whitespace-nowrap shrink-0">
            Buka Rekap Harian &rarr;
          </a>
          <?php if ($isAdmin): ?>
            <button type="button" onclick="toggleDeleteAllMbolosBanner(true)" <?= count($truancies) === 0 ? 'disabled' : '' ?> class="inline-flex items-center gap-1.5 px-3.5 py-2 text-xs font-semibold text-rose-700 bg-rose-50 hover:bg-rose-100 border border-rose-200 disabled:opacity-50 rounded-xl shadow-xs transition-colors whitespace-nowrap shrink-0 cursor-pointer">
              <i data-lucide="trash-2" class="w-3.5 h-3.5"></i> Hapus Semua
            </button>
          <?php endif; ?>
        </div>
      </div>

      <!-- Filter Riwayat Mbolos -->
      <div class="p-2.5 sm:px-3.5 bg-slate-50/80 border-b border-rose-100/80 space-y-2.5">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 items-end">
          <div class="lg:col-span-3">
            <div class="flex items-center justify-between gap-2 mb-1">
              <label for="list-mbolos-grade" class="block text-xs font-semibold text-slate-700">1. Pilih Kelas Tingkat</label>
              <?php if ($isLockClass): ?>
                <span class="inline-flex items-center gap-1 px-1.5 py-0.5 text-[10px] font-semibold bg-amber-50 text-amber-800 border border-amber-200 rounded-md">
                  <i data-lucide="lock" class="w-2.5 h-2.5"></i> Terkunci
                </span>
              <?php endif; ?>
            </div>
            <select id="list-mbolos-grade" onchange="handleListMbolosGradeChange()" <?= $isLockClass ? 'disabled' : '' ?> class="w-full px-3 py-2 text-xs font-medium border border-slate-300 rounded-lg bg-white text-slate-800 disabled:bg-slate-100 disabled:text-slate-600 disabled:cursor-not-allowed focus:outline-none focus:ring-2 focus:ring-rose-500">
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
              <label for="list-mbolos-class" class="block text-xs font-semibold text-slate-700">2. Pilih Kelas</label>
              <?php if ($isLockClass): ?>
                <span class="inline-flex items-center gap-1 px-1.5 py-0.5 text-[10px] font-semibold bg-amber-50 text-amber-800 border border-amber-200 rounded-md">
                  <i data-lucide="lock" class="w-2.5 h-2.5"></i> Terkunci
                </span>
              <?php endif; ?>
            </div>
            <select id="list-mbolos-class" onchange="applyListMbolosFilter()" <?= $isLockClass ? 'disabled' : '' ?> class="w-full px-3 py-2 text-xs font-medium border border-slate-300 rounded-lg bg-white text-slate-800 disabled:bg-slate-100 disabled:text-slate-600 disabled:cursor-not-allowed focus:outline-none focus:ring-2 focus:ring-rose-500"></select>
          </div>
          <div class="lg:col-span-2">
            <label for="list-mbolos-date" class="block text-xs font-semibold text-slate-700 mb-1">Tanggal</label>
            <input id="list-mbolos-date" type="date" value="<?= e($filterDate) ?>" onchange="applyListMbolosFilter()" class="w-full px-2.5 py-1.5 text-xs font-mono border border-slate-300 rounded-lg bg-white text-slate-800 focus:outline-none focus:ring-2 focus:ring-rose-500">
          </div>
          <div class="lg:col-span-4 flex items-center gap-1.5">
            <div class="relative flex-1">
              <i data-lucide="search" class="w-3.5 h-3.5 absolute left-2.5 top-1/2 -translate-y-1/2 text-slate-400 pointer-events-none"></i>
              <input id="list-mbolos-search" type="text" value="<?= e($searchQuery) ?>" oninput="applyListMbolosFilter()" placeholder="Cari nama, NIS, jam pelajaran, mapel..." class="w-full pl-8 pr-2.5 py-2 text-xs border border-slate-300 rounded-lg bg-white text-slate-800 focus:outline-none focus:ring-2 focus:ring-rose-500">
            </div>
            <button id="list-mbolos-reset-btn" type="button" onclick="resetListMbolosFilter()" title="Reset filter" class="hidden p-2 text-xs font-medium text-slate-500 hover:text-slate-800 hover:bg-slate-200/70 border border-slate-300 rounded-lg bg-white transition-colors cursor-pointer">
              <i data-lucide="x" class="w-3.5 h-3.5"></i>
            </button>
          </div>
        </div>

        <div id="list-mbolos-active-chips" class="hidden flex flex-wrap items-center gap-1.5 pt-1 text-[11px]"></div>
      </div>

      <div class="overflow-x-auto max-h-[540px] overflow-y-auto">
        <table class="w-full text-sm">
          <thead class="sticky top-0 z-10">
            <tr class="border-b border-rose-100 bg-gradient-to-r from-rose-50 via-white to-orange-50 text-left text-xs font-semibold text-slate-700">
              <th class="py-2 px-3">Tanggal</th>
              <th class="py-2 px-2.5">Siswa</th>
              <th class="py-2 px-2.5">Kelas</th>
              <th class="py-2 px-2.5">Jam Pelajaran</th>
              <th class="py-2 px-2.5">Mata Pelajaran</th>
              <th class="py-2 px-2.5">Keterangan &amp; Pelapor</th>
              <?php if ($canManage): ?><th class="py-2 px-3 text-right">Aksi</th><?php endif; ?>
            </tr>
          </thead>
          <tbody id="list-mbolos-tbody" class="divide-y divide-slate-100">
            <?php foreach ($truanciesSorted as $item):
              $clsObj = $classMap[$item['classId']] ?? null;
              $stuObj = $studentMap[$item['studentId']] ?? null;
              $clsGrade = (string)($clsObj['gradeLevel'] ?? '');
              $searchHay = mb_strtolower(($stuObj['name'] ?? '') . ' ' . ($stuObj['nis'] ?? '') . ' ' . ($clsObj['name'] ?? '') . ' ' . ($item['hourSlot'] ?? '') . ' ' . ($item['subject'] ?? '') . ' ' . ($item['note'] ?? '') . ' ' . ($item['recordedBy'] ?? ''));
              $rowHidden = !$matchesTiered((string)$item['classId'])
                || ($filterDate !== '' && (string)$item['date'] !== $filterDate)
                || ($searchQuery !== '' && !str_contains($searchHay, mb_strtolower($searchQuery)));
            ?>
              <tr class="list-mbolos-row hover:bg-rose-50/40 transition-colors <?= $rowHidden ? 'hidden' : '' ?>"
                  data-grade="<?= e($clsGrade) ?>"
                  data-class-id="<?= e((string)$item['classId']) ?>"
                  data-date="<?= e((string)$item['date']) ?>"
                  data-search="<?= e($searchHay) ?>">
                <td class="py-2 px-3 font-mono tabular-nums text-xs text-slate-600 whitespace-nowrap"><?= e($item['date']) ?></td>
                <td class="py-3.5 px-4">
                  <div class="font-semibold text-slate-900"><?= e($stuObj['name'] ?? 'Siswa Dihapus') ?></div>
                  <div class="text-xs font-mono text-slate-500"><?= e($stuObj['nis'] ?? '—') ?></div>
                </td>
                <td class="py-3.5 px-4 text-slate-600 whitespace-nowrap"><?= e($clsObj['name'] ?? '—') ?></td>
                <td class="py-3.5 px-4 whitespace-nowrap">
                  <span class="inline-flex items-center px-2 py-0.5 rounded-md text-xs font-semibold bg-rose-50 text-rose-800 border border-rose-200"><?= e($item['hourSlot']) ?></span>
                </td>
                <td class="py-3.5 px-4 text-xs font-medium text-slate-700 whitespace-nowrap"><?= e(($item['subject'] ?? '') !== '' ? $item['subject'] : '—') ?></td>
                <td class="py-3.5 px-4 text-xs text-slate-600">
                  <div><?= e(($item['note'] ?? '') !== '' ? $item['note'] : '—') ?></div>
                  <?php if (!empty($item['recordedBy'])): ?>
                    <div class="text-[11px] text-slate-400 mt-0.5">Pelapor: <?= e($item['recordedBy']) ?></div>
                  <?php endif; ?>
                </td>
                <?php if ($canManage): ?>
                  <td class="py-2 px-3 text-right">
                    <div class="inline-flex items-center justify-end gap-1">
                      <button type="button" onclick="window.location.href='index.php?menu=absensi-mbolos-input&editMbolosId=' + encodeURIComponent(<?= e(json_encode((string)$item['id'])) ?>)" title="Edit catatan mbolos" class="p-1.5 text-amber-700 hover:bg-amber-50 rounded-lg transition-colors cursor-pointer">
                        <i data-lucide="edit-3" class="w-4 h-4"></i>
                      </button>
                      <button type="button" onclick="confirmDeleteMbolos(<?= e(json_encode($item['id'])) ?>, <?= e(json_encode($stuObj['name'] ?? 'Siswa')) ?>, <?= e(json_encode($item['hourSlot'])) ?>, <?= e(json_encode($item['date'])) ?>)" title="Hapus catatan" class="p-1.5 text-rose-600 hover:bg-rose-50 rounded-lg transition-colors cursor-pointer">
                        <i data-lucide="trash-2" class="w-4 h-4"></i>
                      </button>
                    </div>
                  </td>
                <?php endif; ?>
              </tr>
            <?php endforeach; ?>
            <tr id="list-mbolos-empty-row" class="<?= count($filteredTruanciesList) > 0 ? 'hidden' : '' ?>">
              <td colspan="<?= $canManage ? 7 : 6 ?>" class="py-12 text-center text-sm text-slate-500">Belum ada catatan siswa mbolos untuk filter ini.</td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>
  </div>

<?php elseif ($absSection === 'mbolos-harian'):
  $dailyTruancies = array_values(array_filter($truancies, static fn (array $t): bool =>
      (string)($t['date'] ?? '') === $statusDate && $matchesTiered((string)$t['classId'])
  ));
  usort($dailyTruancies, static function (array $a, array $b) use ($classMap): int {
      $ca = (string)($classMap[$a['classId']]['name'] ?? '');
      $cb = (string)($classMap[$b['classId']]['name'] ?? '');
      $cmp = strnatcasecmp($ca, $cb);
      return $cmp !== 0 ? $cmp : strnatcasecmp((string)($a['hourSlot'] ?? ''), (string)($b['hourSlot'] ?? ''));
  });
  $dailyUniqueStudents = count(array_unique(array_map(static fn (array $t): string => (string)$t['studentId'], $dailyTruancies)));
  $dailyUniqueClasses = count(array_unique(array_map(static fn (array $t): string => (string)$t['classId'], $dailyTruancies)));
  $subjCounts = [];
  foreach ($dailyTruancies as $dt) {
      $sName = trim((string)($dt['subject'] ?? '')) ?: 'Tidak disebut';
      $subjCounts[$sName] = ($subjCounts[$sName] ?? 0) + 1;
  }
  arsort($subjCounts);
  $topDailySubject = count($subjCounts) > 0 ? (string)array_key_first($subjCounts) : '—';
  $topDailySubjectCount = count($subjCounts) > 0 ? (int)$subjCounts[$topDailySubject] : 0;

  $scopedMbolosClasses = $filterClassId !== 'ALL'
      ? array_values(array_filter($classesByGrade, static fn (array $c): bool => (string)$c['id'] === $filterClassId))
      : $classesByGrade;
  $activeStuCountsByCls = [];
  foreach ($students as $st) {
      if (strcasecmp(trim((string)($st['status'] ?? '')), 'Aktif') !== 0) continue;
      $cid = (string)$st['classId'];
      $activeStuCountsByCls[$cid] = ($activeStuCountsByCls[$cid] ?? 0) + 1;
  }
?>
  <!-- REKAP MBOLOS HARIAN -->
  <div class="space-y-2.5">
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-2.5">
      <div class="bg-gradient-to-br from-rose-50/90 via-white to-red-50/60 border border-rose-200/80 rounded-xl overflow-hidden shadow-xs">
        <div class="h-1 bg-gradient-to-r from-rose-500 to-red-500"></div>
        <div class="px-3 py-2">
          <div class="text-xs font-semibold text-rose-700">Total Kejadian Hari Ini</div>
          <div class="text-2xl font-bold text-slate-900 font-mono tabular-nums mt-1"><?= count($dailyTruancies) ?></div>
        </div>
      </div>
      <div class="bg-gradient-to-br from-orange-50/90 via-white to-amber-50/60 border border-orange-200/80 rounded-xl overflow-hidden shadow-xs">
        <div class="h-1 bg-gradient-to-r from-orange-500 to-amber-500"></div>
        <div class="px-3 py-2">
          <div class="text-xs font-semibold text-orange-700">Siswa Terlibat</div>
          <div class="text-2xl font-bold text-slate-900 font-mono tabular-nums mt-1"><?= $dailyUniqueStudents ?></div>
        </div>
      </div>
      <div class="bg-gradient-to-br from-sky-50/90 via-white to-indigo-50/60 border border-sky-200/80 rounded-xl overflow-hidden shadow-xs">
        <div class="h-1 bg-gradient-to-r from-sky-500 to-indigo-500"></div>
        <div class="px-3 py-2">
          <div class="text-xs font-semibold text-sky-700">Kelas Terdampak</div>
          <div class="text-2xl font-bold text-slate-900 font-mono tabular-nums mt-1"><?= $dailyUniqueClasses ?></div>
        </div>
      </div>
      <div class="bg-gradient-to-br from-violet-50/90 via-white to-fuchsia-50/60 border border-violet-200/80 rounded-xl overflow-hidden shadow-xs">
        <div class="h-1 bg-gradient-to-r from-violet-500 to-fuchsia-500"></div>
        <div class="px-3 py-2">
          <div class="text-xs font-semibold text-violet-700">Mapel Terbanyak</div>
          <div class="text-sm font-bold text-slate-900 mt-1.5 truncate" title="<?= e($topDailySubject) ?>">
            <?= $topDailySubjectCount > 0 ? e($topDailySubject . ' (' . $topDailySubjectCount . 'x)') : '—' ?>
          </div>
        </div>
      </div>
    </div>

    <div class="bg-white border border-rose-100 rounded-xl overflow-hidden shadow-xs">
      <div class="h-1 bg-gradient-to-r from-rose-500 via-red-500 to-orange-500"></div>
      <div class="px-3.5 py-2.5 bg-gradient-to-r from-rose-50/70 via-white to-orange-50/50 border-b border-rose-100 flex flex-wrap items-center justify-between gap-3">
        <div>
          <h3 class="text-base font-semibold text-slate-900">Daftar Siswa Mbolos — <?= e($formatFullIndoDatePhp($statusDate)) ?></h3>
          <p id="mbolos-recap-subtitle" class="text-xs text-slate-500 mt-0.5"><?= count($dailyTruancies) ?> kejadian tercatat pada tanggal pantauan ini</p>
        </div>
        <div class="flex flex-wrap items-center gap-2 print:hidden">
          <button type="button" onclick="exportMbolosDailyCsv()" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-rose-800 bg-rose-50 hover:bg-rose-100 border border-rose-200 rounded-xl transition-colors cursor-pointer">
            <i data-lucide="download" class="w-3.5 h-3.5"></i> Unduh CSV
          </button>
          <button type="button" onclick="exportMbolosDailyExcel()" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-emerald-800 bg-emerald-50 hover:bg-emerald-100 border border-emerald-200 rounded-xl transition-colors cursor-pointer">
            <i data-lucide="file-spreadsheet" class="w-3.5 h-3.5"></i> Unduh Excel
          </button>
          <button type="button" onclick="window.print()" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-slate-700 bg-white hover:bg-slate-50 border border-slate-300 rounded-xl transition-colors cursor-pointer">
            <i data-lucide="printer" class="w-3.5 h-3.5"></i> Cetak
          </button>
        </div>
      </div>
      <div class="overflow-x-auto max-h-[520px] overflow-y-auto">
        <table class="w-full text-sm">
          <thead class="sticky top-0 z-10">
            <tr class="border-b border-rose-100 bg-slate-50 text-left text-xs font-semibold text-slate-700">
              <th class="py-2 px-2.5 w-12">No</th>
              <th class="py-2 px-2.5">NIS</th>
              <th class="py-2 px-2.5">Nama Siswa</th>
              <th class="py-2 px-2.5">Kelas</th>
              <th class="py-2 px-2.5">Jam Pelajaran</th>
              <th class="py-2 px-2.5">Mata Pelajaran</th>
              <th class="py-2 px-2.5">Keterangan</th>
              <th class="py-2 px-2.5">Pelapor</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100">
            <?php foreach ($dailyTruancies as $idx => $item):
              $stuObj = $studentMap[$item['studentId']] ?? [];
              $clsObj = $classMap[$item['classId']] ?? [];
              $stuName = (string)($stuObj['name'] ?? 'Siswa Dihapus');
              $stuNis = (string)($stuObj['nis'] ?? '—');
              $clsName = (string)($clsObj['name'] ?? '—');
              $subjVal = ($item['subject'] ?? '') !== '' ? (string)$item['subject'] : '—';
              $noteVal = ($item['note'] ?? '') !== '' ? (string)$item['note'] : '—';
              $recVal = ($item['recordedBy'] ?? '') !== '' ? (string)$item['recordedBy'] : '—';
              $hay = mb_strtolower($stuName . ' ' . $stuNis . ' ' . $clsName . ' ' . ($item['hourSlot'] ?? '') . ' ' . $subjVal . ' ' . $noteVal);
            ?>
              <tr class="recap-student-row mbolos-daily-row hover:bg-rose-50/30 transition-colors"
                  data-search="<?= e($hay) ?>"
                  data-export='<?= e(json_encode([$stuNis, $stuName, $clsName, (string)$item['hourSlot'], $subjVal, $noteVal, $recVal], JSON_UNESCAPED_UNICODE)) ?>'>
                <td class="py-2 px-2.5 font-mono tabular-nums text-slate-500 recap-no"><?= $idx + 1 ?></td>
                <td class="py-2 px-2.5 font-mono tabular-nums text-slate-600"><?= e($stuNis) ?></td>
                <td class="py-2 px-2.5 font-semibold text-slate-900 whitespace-nowrap"><?= e($stuName) ?></td>
                <td class="py-2 px-2.5 text-slate-600 whitespace-nowrap"><?= e($clsName) ?></td>
                <td class="py-2 px-2.5 whitespace-nowrap">
                  <span class="inline-flex items-center px-2 py-0.5 rounded-md text-xs font-semibold bg-rose-50 text-rose-800 border border-rose-200"><?= e($item['hourSlot']) ?></span>
                </td>
                <td class="py-2 px-2.5 text-xs text-slate-700"><?= e($subjVal) ?></td>
                <td class="py-2 px-2.5 text-xs text-slate-600"><?= e($noteVal) ?></td>
                <td class="py-2 px-2.5 text-xs text-slate-500 whitespace-nowrap"><?= e($recVal) ?></td>
              </tr>
            <?php endforeach; ?>
            <tr id="mbolos-recap-empty-row" class="<?= count($dailyTruancies) > 0 ? 'hidden' : '' ?>">
              <td colspan="8" class="py-12 text-center text-sm text-slate-500">Nihil kejadian siswa mbolos pada tanggal <?= e($formatFullIndoDatePhp($statusDate)) ?>.</td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <div class="bg-white border border-slate-200 rounded-xl overflow-hidden shadow-xs">
      <div class="px-3.5 py-2.5 bg-slate-50/80 border-b border-slate-200">
        <h3 class="text-base font-semibold text-slate-900">Ringkasan Mbolos Per Kelas (<?= e($formatFullIndoDatePhp($statusDate)) ?>)</h3>
      </div>
      <div class="overflow-x-auto max-h-[420px] overflow-y-auto">
        <table class="w-full text-sm">
          <thead class="sticky top-0 z-10">
            <tr class="border-b border-slate-200 bg-slate-50 text-left text-xs font-semibold text-slate-700">
              <th class="py-2 px-3">Kelas</th>
              <th class="py-2 px-2.5 text-right">Siswa Aktif</th>
              <th class="py-2 px-2.5 text-right">Jumlah Kejadian</th>
              <th class="py-2 px-2.5 text-right">Siswa Terlibat</th>
              <th class="py-2 px-3">Status</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100">
            <?php foreach ($scopedMbolosClasses as $cls):
              $cRows = array_values(array_filter($dailyTruancies, static fn (array $t): bool => (string)$t['classId'] === (string)$cls['id']));
              $evCnt = count($cRows);
              $uniqStu = count(array_unique(array_map(static fn (array $t): string => (string)$t['studentId'], $cRows)));
              $actCnt = (int)($activeStuCountsByCls[$cls['id']] ?? 0);
            ?>
              <tr class="hover:bg-slate-50/70 transition-colors">
                <td class="py-2 px-3 font-semibold text-slate-900"><?= e($cls['name']) ?></td>
                <td class="py-2 px-2.5 text-right font-mono tabular-nums text-slate-600"><?= $actCnt ?></td>
                <td class="py-2 px-2.5 text-right font-mono tabular-nums font-bold text-rose-700"><?= $evCnt ?></td>
                <td class="py-2 px-2.5 text-right font-mono tabular-nums text-orange-700 font-semibold"><?= $uniqStu ?></td>
                <td class="py-2 px-3 text-xs">
                  <?php if ($evCnt === 0): ?>
                    <span class="font-semibold text-emerald-700">Aman / Nihil Mbolos</span>
                  <?php else: ?>
                    <span class="font-semibold text-rose-700">Terdapat <?= $evCnt ?> catatan</span>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
            <?php if (count($scopedMbolosClasses) === 0): ?>
              <tr><td colspan="5" class="py-10 text-center text-sm text-slate-500">Tidak ada kelas yang sesuai dengan filter.</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

<?php elseif ($absSection === 'mbolos-bulanan'):
  $monthlyTruancies = array_values(array_filter($truancies, static fn (array $t): bool =>
      str_starts_with((string)($t['date'] ?? ''), $selectedMonth) && $matchesTiered((string)$t['classId'])
  ));
  $monthlyPerStuCnt = [];
  $monthlyPerClsCnt = [];
  foreach ($monthlyTruancies as $mt) {
      $sid = (string)$mt['studentId'];
      $cid = (string)$mt['classId'];
      $monthlyPerStuCnt[$sid] = ($monthlyPerStuCnt[$sid] ?? 0) + 1;
      $monthlyPerClsCnt[$cid] = ($monthlyPerClsCnt[$cid] ?? 0) + 1;
  }
  $monthlyRepeatStudents = count(array_filter($monthlyPerStuCnt, static fn (int $c): bool => $c >= 2));
  $topMbolosClassName = '—';
  $topMbolosClassCount = 0;
  foreach ($monthlyPerClsCnt as $cid => $cnt) {
      if ($cnt > $topMbolosClassCount) {
          $topMbolosClassCount = $cnt;
          $topMbolosClassName = (string)($classMap[$cid]['name'] ?? '—');
      }
  }

  $activeStudents = array_values(array_filter($students, static fn (array $s): bool => strcasecmp(trim((string)($s['status'] ?? '')), 'Aktif') === 0 && $matchesTiered((string)$s['classId'])));
  $monthlyMbolosRows = [];
  foreach ($activeStudents as $stu) {
      $items = array_values(array_filter($monthlyTruancies, static fn (array $t): bool => (string)$t['studentId'] === (string)$stu['id']));
      usort($items, static fn (array $a, array $b): int => strcmp((string)($b['date'] ?? ''), (string)($a['date'] ?? '')));
      $uniqDates = count(array_unique(array_map(static fn (array $it): string => (string)$it['date'], $items)));
      $monthlyMbolosRows[] = [
          'student' => $stu,
          'className' => (string)($classMap[$stu['classId']]['name'] ?? '—'),
          'count' => count($items),
          'uniqueDates' => $uniqDates,
          'items' => $items,
      ];
  }
  usort($monthlyMbolosRows, static function (array $a, array $b): int {
      $cmp = $b['count'] <=> $a['count'];
      return $cmp !== 0 ? $cmp : strnatcasecmp((string)$a['student']['name'], (string)$b['student']['name']);
  });
  $monthlyInvolvedCount = count(array_filter($monthlyMbolosRows, static fn (array $r): bool => $r['count'] > 0));
?>
  <!-- REKAP MBOLOS BULANAN -->
  <div class="space-y-2.5">
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-2.5">
      <div class="bg-gradient-to-br from-orange-50/90 via-white to-rose-50/60 border border-orange-200/80 rounded-xl overflow-hidden shadow-xs">
        <div class="h-1 bg-gradient-to-r from-orange-500 to-rose-500"></div>
        <div class="px-3 py-2">
          <div class="text-xs font-semibold text-orange-700">Total Kejadian Bulan Ini</div>
          <div class="text-2xl font-bold text-slate-900 font-mono tabular-nums mt-1"><?= count($monthlyTruancies) ?></div>
        </div>
      </div>
      <div class="bg-gradient-to-br from-rose-50/90 via-white to-pink-50/60 border border-rose-200/80 rounded-xl overflow-hidden shadow-xs">
        <div class="h-1 bg-gradient-to-r from-rose-500 to-pink-500"></div>
        <div class="px-3 py-2">
          <div class="text-xs font-semibold text-rose-700">Siswa Pernah Mbolos</div>
          <div class="text-2xl font-bold text-slate-900 font-mono tabular-nums mt-1"><?= count($monthlyPerStuCnt) ?></div>
        </div>
      </div>
      <div class="bg-gradient-to-br from-amber-50/90 via-white to-yellow-50/60 border border-amber-200/80 rounded-xl overflow-hidden shadow-xs">
        <div class="h-1 bg-gradient-to-r from-amber-500 to-yellow-500"></div>
        <div class="px-3 py-2">
          <div class="text-xs font-semibold text-amber-700">Mbolos Berulang (&ge; 2x)</div>
          <div class="text-2xl font-bold text-slate-900 font-mono tabular-nums mt-1"><?= $monthlyRepeatStudents ?></div>
        </div>
      </div>
      <div class="bg-gradient-to-br from-sky-50/90 via-white to-indigo-50/60 border border-sky-200/80 rounded-xl overflow-hidden shadow-xs">
        <div class="h-1 bg-gradient-to-r from-sky-500 to-indigo-500"></div>
        <div class="px-3 py-2">
          <div class="text-xs font-semibold text-sky-700">Kelas Tertinggi</div>
          <div class="text-sm font-bold text-slate-900 mt-1.5 truncate">
            <?= $topMbolosClassCount > 0 ? e($topMbolosClassName . ' (' . $topMbolosClassCount . 'x)') : '—' ?>
          </div>
        </div>
      </div>
    </div>

    <div class="bg-white border border-orange-100 rounded-xl overflow-hidden shadow-xs">
      <div class="h-1 bg-gradient-to-r from-orange-500 via-rose-500 to-red-500"></div>
      <div class="px-3.5 py-2.5 bg-gradient-to-r from-orange-50/70 via-white to-rose-50/50 border-b border-orange-100 flex flex-wrap items-center justify-between gap-3">
        <div>
          <h3 class="text-base font-semibold text-slate-900">Rekap Mbolos Bulanan — <?= e($formatMonthLabel($selectedMonth)) ?></h3>
          <p id="mbolos-recap-subtitle" class="text-xs text-slate-500 mt-0.5">Menampilkan <?= $monthlyInvolvedCount ?> siswa &bull; <?= count($monthlyTruancies) ?> total kejadian</p>
        </div>
        <div class="flex flex-wrap items-center gap-3 print:hidden">
          <label class="inline-flex items-center gap-2 text-xs font-medium text-slate-700 cursor-pointer select-none">
            <input id="mbolos-only-incidents-cb" type="checkbox" checked onchange="filterRecapRowsLive()" class="rounded border-slate-300 text-rose-600 focus:ring-rose-500">
            Hanya siswa pernah mbolos
          </label>
          <div class="flex flex-wrap items-center gap-2">
            <button type="button" onclick="exportMbolosMonthlyCsv()" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-orange-800 bg-orange-50 hover:bg-orange-100 border border-orange-200 rounded-xl transition-colors cursor-pointer">
              <i data-lucide="download" class="w-3.5 h-3.5"></i> Unduh CSV
            </button>
            <button type="button" onclick="exportMbolosMonthlyExcel()" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-emerald-800 bg-emerald-50 hover:bg-emerald-100 border border-emerald-200 rounded-xl transition-colors cursor-pointer">
              <i data-lucide="file-spreadsheet" class="w-3.5 h-3.5"></i> Unduh Excel
            </button>
            <button type="button" onclick="window.print()" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-slate-700 bg-white hover:bg-slate-50 border border-slate-300 rounded-xl transition-colors cursor-pointer">
              <i data-lucide="printer" class="w-3.5 h-3.5"></i> Cetak
            </button>
          </div>
        </div>
      </div>
      <div class="overflow-x-auto max-h-[560px] overflow-y-auto">
        <table class="w-full text-sm">
          <thead class="sticky top-0 z-10">
            <tr class="border-b border-orange-100 bg-slate-50 text-left text-xs font-semibold text-slate-700">
              <th class="py-2 px-2.5 w-12">No</th>
              <th class="py-2 px-2.5">NIS</th>
              <th class="py-2 px-2.5">Nama Siswa</th>
              <th class="py-2 px-2.5">Kelas</th>
              <th class="py-2 px-2.5 text-right">Jumlah Kejadian</th>
              <th class="py-2 px-2.5 text-right">Jumlah Hari</th>
              <th class="py-2 px-3">Rincian Tanggal &amp; Jam Pelajaran</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100">
            <?php $visibleNum = 0; foreach ($monthlyMbolosRows as $row):
              $stu = $row['student'];
              $detailParts = array_map(static fn (array $it): string =>
                  $it['date'] . ' (' . $it['hourSlot'] . ($it['subject'] ? ' - ' . $it['subject'] : '') . ')',
                  $row['items']
              );
              $detailJoined = implode('; ', $detailParts) ?: '—';
              $isHiddenInit = ($row['count'] === 0);
              if (!$isHiddenInit) $visibleNum++;
            ?>
              <tr class="recap-student-row mbolos-monthly-row hover:bg-orange-50/30 transition-colors align-top <?= $isHiddenInit ? 'hidden' : '' ?>"
                  data-incidents="<?= (int)$row['count'] ?>"
                  data-search="<?= e(mb_strtolower($stu['name'] . ' ' . $stu['nis'] . ' ' . $row['className'])) ?>"
                  data-export='<?= e(json_encode([$stu['nis'], $stu['name'], $row['className'], $row['count'], $row['uniqueDates'], $detailJoined], JSON_UNESCAPED_UNICODE)) ?>'>
                <td class="py-2 px-2.5 font-mono tabular-nums text-slate-500 recap-no"><?= $visibleNum ?></td>
                <td class="py-2 px-2.5 font-mono tabular-nums text-slate-600"><?= e($stu['nis']) ?></td>
                <td class="py-2 px-2.5 font-semibold text-slate-900 whitespace-nowrap"><?= e($stu['name']) ?></td>
                <td class="py-2 px-2.5 text-slate-600 whitespace-nowrap"><?= e($row['className']) ?></td>
                <td class="py-2 px-2.5 text-right font-mono tabular-nums font-bold text-rose-700"><?= (int)$row['count'] ?>x</td>
                <td class="py-2 px-2.5 text-right font-mono tabular-nums text-orange-700 font-semibold"><?= (int)$row['uniqueDates'] ?> hari</td>
                <td class="py-2 px-3 text-xs text-slate-600">
                  <?php if (count($row['items']) === 0): ?>
                    —
                  <?php else: ?>
                    <div class="space-y-1">
                      <?php foreach ($row['items'] as $it): ?>
                        <div class="flex flex-wrap items-center gap-1.5">
                          <span class="font-mono text-slate-700 font-semibold"><?= e($it['date']) ?></span>
                          <span class="text-rose-700 font-medium">(<?= e($it['hourSlot']) ?>)</span>
                          <?php if (!empty($it['subject'])): ?><span class="text-slate-600">&middot; <?= e($it['subject']) ?></span><?php endif; ?>
                          <?php if (!empty($it['note'])): ?><span class="text-slate-400">— <?= e($it['note']) ?></span><?php endif; ?>
                        </div>
                      <?php endforeach; ?>
                    </div>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
            <tr id="mbolos-recap-empty-row" class="<?= $visibleNum > 0 ? 'hidden' : '' ?>">
              <td colspan="7" class="py-12 text-center text-sm text-slate-500">Tidak ada catatan siswa mbolos pada bulan <?= e($formatMonthLabel($selectedMonth)) ?>.</td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>
  </div>

<?php else:
  // REKAP MBOLOS TAHUNAN
  $activeStudents = array_values(array_filter($students, static fn (array $s): bool => strcasecmp(trim((string)($s['status'] ?? '')), 'Aktif') === 0 && $matchesTiered((string)$s['classId'])));
  $mbolosSem1 = array_values(array_filter($truancies, static fn (array $t): bool => $matchesTiered((string)$t['classId']) && (string)$t['date'] >= $rangeSem1['start'] && (string)$t['date'] <= $rangeSem1['end']));
  $mbolosSem2 = array_values(array_filter($truancies, static fn (array $t): bool => $matchesTiered((string)$t['classId']) && (string)$t['date'] >= $rangeSem2['start'] && (string)$t['date'] <= $rangeSem2['end']));

  $mbolosSem1Stu = count(array_unique(array_map(static fn (array $t): string => (string)$t['studentId'], $mbolosSem1)));
  $mbolosSem2Stu = count(array_unique(array_map(static fn (array $t): string => (string)$t['studentId'], $mbolosSem2)));

  $yearlyMbolosRows = [];
  foreach ($activeStudents as $stu) {
      $sid = (string)$stu['id'];
      $s1Items = array_values(array_filter($mbolosSem1, static fn (array $t): bool => (string)$t['studentId'] === $sid));
      $s2Items = array_values(array_filter($mbolosSem2, static fn (array $t): bool => (string)$t['studentId'] === $sid));
      $s1Cnt = count($s1Items);
      $s2Cnt = count($s2Items);
      $allItems = array_merge($s1Items, $s2Items);
      $uniqDates = count(array_unique(array_map(static fn (array $it): string => (string)$it['date'], $allItems)));
      $yearlyMbolosRows[] = [
          'student' => $stu,
          'className' => (string)($classMap[$stu['classId']]['name'] ?? '—'),
          'sem1' => $s1Cnt,
          'sem2' => $s2Cnt,
          'total' => $s1Cnt + $s2Cnt,
          'uniqueDates' => $uniqDates,
      ];
  }
  usort($yearlyMbolosRows, static function (array $a, array $b): int {
      $cmp = $b['total'] <=> $a['total'];
      return $cmp !== 0 ? $cmp : strnatcasecmp((string)$a['student']['name'], (string)$b['student']['name']);
  });
  $yearlyInvolvedCount = count(array_filter($yearlyMbolosRows, static fn (array $r): bool => $r['total'] > 0));
  $scopedMbolosClasses = $filterClassId !== 'ALL'
      ? array_values(array_filter($classesByGrade, static fn (array $c): bool => (string)$c['id'] === $filterClassId))
      : $classesByGrade;
?>
  <!-- REKAP MBOLOS TAHUNAN -->
  <div class="space-y-2.5">
    <div class="grid grid-cols-1 md:grid-cols-2 gap-2.5">
      <div class="bg-gradient-to-br from-fuchsia-50/90 via-white to-rose-50/60 border border-fuchsia-200/80 rounded-xl overflow-hidden shadow-xs">
        <div class="h-1 bg-gradient-to-r from-fuchsia-500 to-rose-500"></div>
        <div class="p-3 flex items-center justify-between gap-3">
          <div>
            <h4 class="text-sm font-bold text-slate-900">Semester 1 (Juli – Desember <?= $semStartYear ?>)</h4>
            <p class="text-xs text-slate-500 mt-0.5">Periode <?= e($rangeSem1['start']) ?> s/d <?= e($rangeSem1['end']) ?></p>
          </div>
          <div class="text-right">
            <div class="text-2xl font-bold font-mono tabular-nums text-fuchsia-900"><?= count($mbolosSem1) ?></div>
            <div class="text-[11px] font-medium text-slate-500"><?= $mbolosSem1Stu ?> siswa terlibat</div>
          </div>
        </div>
      </div>

      <div class="bg-gradient-to-br from-orange-50/90 via-white to-rose-50/60 border border-orange-200/80 rounded-xl overflow-hidden shadow-xs">
        <div class="h-1 bg-gradient-to-r from-orange-500 to-rose-500"></div>
        <div class="p-3 flex items-center justify-between gap-3">
          <div>
            <h4 class="text-sm font-bold text-slate-900">Semester 2 (Januari – Juni <?= $semEndYear ?>)</h4>
            <p class="text-xs text-slate-500 mt-0.5">Periode <?= e($rangeSem2['start']) ?> s/d <?= e($rangeSem2['end']) ?></p>
          </div>
          <div class="text-right">
            <div class="text-2xl font-bold font-mono tabular-nums text-rose-900"><?= count($mbolosSem2) ?></div>
            <div class="text-[11px] font-medium text-slate-500"><?= $mbolosSem2Stu ?> siswa terlibat</div>
          </div>
        </div>
      </div>
    </div>

    <div class="bg-white border border-fuchsia-100 rounded-xl overflow-hidden shadow-xs">
      <div class="h-1 bg-gradient-to-r from-fuchsia-500 via-rose-500 to-orange-500"></div>
      <div class="px-3.5 py-2.5 bg-gradient-to-r from-fuchsia-50/70 via-white to-rose-50/50 border-b border-fuchsia-100 flex flex-wrap items-center justify-between gap-3">
        <div>
          <h3 class="text-base font-semibold text-slate-900">Rekap Mbolos Tahunan Per Siswa — Tahun Ajaran <?= e($selectedAy) ?></h3>
          <p id="mbolos-recap-subtitle" class="text-xs text-slate-500 mt-0.5">Menampilkan <?= $yearlyInvolvedCount ?> siswa terlibat mbolos</p>
        </div>
        <div class="flex flex-wrap items-center gap-3 print:hidden">
          <label class="inline-flex items-center gap-2 text-xs font-medium text-slate-700 cursor-pointer select-none">
            <input id="mbolos-only-incidents-cb" type="checkbox" checked onchange="filterRecapRowsLive()" class="rounded border-slate-300 text-fuchsia-600 focus:ring-fuchsia-500">
            Hanya siswa pernah mbolos
          </label>
          <div class="flex flex-wrap items-center gap-2">
            <button type="button" onclick="exportMbolosYearlyCsv()" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-fuchsia-800 bg-fuchsia-50 hover:bg-fuchsia-100 border border-fuchsia-200 rounded-xl transition-colors cursor-pointer">
              <i data-lucide="download" class="w-3.5 h-3.5"></i> Unduh CSV
            </button>
            <button type="button" onclick="exportMbolosYearlyExcel()" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-emerald-800 bg-emerald-50 hover:bg-emerald-100 border border-emerald-200 rounded-xl transition-colors cursor-pointer">
              <i data-lucide="file-spreadsheet" class="w-3.5 h-3.5"></i> Unduh Excel
            </button>
            <button type="button" onclick="window.print()" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-slate-700 bg-white hover:bg-slate-50 border border-slate-300 rounded-xl transition-colors cursor-pointer">
              <i data-lucide="printer" class="w-3.5 h-3.5"></i> Cetak
            </button>
          </div>
        </div>
      </div>

      <div class="overflow-x-auto max-h-[560px] overflow-y-auto">
        <table class="w-full text-sm">
          <thead class="sticky top-0 z-10">
            <tr class="border-b border-fuchsia-100 bg-slate-50 text-left text-xs font-semibold text-slate-700">
              <th class="py-2 px-2.5 w-12">No</th>
              <th class="py-2 px-2.5">NIS</th>
              <th class="py-2 px-2.5">Nama Siswa</th>
              <th class="py-2 px-2.5">Kelas</th>
              <?php if ($semesterFilter !== 'sem2'): ?><th class="py-2 px-2.5 text-right text-fuchsia-800">Semester 1</th><?php endif; ?>
              <?php if ($semesterFilter !== 'sem1'): ?><th class="py-2 px-2.5 text-right text-orange-800">Semester 2</th><?php endif; ?>
              <th class="py-2 px-2.5 text-right text-rose-900">Total Setahun</th>
              <th class="py-2 px-3 text-right">Hari Berbeda</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100">
            <?php $yVisNum = 0; foreach ($yearlyMbolosRows as $row):
              $stu = $row['student'];
              $isHid = ($row['total'] === 0);
              if (!$isHid) $yVisNum++;
            ?>
              <tr class="recap-student-row mbolos-yearly-row hover:bg-fuchsia-50/30 transition-colors <?= $isHid ? 'hidden' : '' ?>"
                  data-incidents="<?= (int)$row['total'] ?>"
                  data-search="<?= e(mb_strtolower($stu['name'] . ' ' . $stu['nis'] . ' ' . $row['className'])) ?>"
                  data-export='<?= e(json_encode([$stu['nis'], $stu['name'], $row['className'], $row['sem1'], $row['sem2'], $row['total'], $row['uniqueDates']], JSON_UNESCAPED_UNICODE)) ?>'>
                <td class="py-2 px-2.5 font-mono tabular-nums text-slate-500 recap-no"><?= $yVisNum ?></td>
                <td class="py-2 px-2.5 font-mono tabular-nums text-slate-600"><?= e($stu['nis']) ?></td>
                <td class="py-2 px-2.5 font-semibold text-slate-900 whitespace-nowrap"><?= e($stu['name']) ?></td>
                <td class="py-2 px-2.5 text-slate-600 whitespace-nowrap"><?= e($row['className']) ?></td>
                <?php if ($semesterFilter !== 'sem2'): ?><td class="py-2 px-2.5 text-right font-mono tabular-nums text-fuchsia-700 font-medium"><?= $row['sem1'] ?>x</td><?php endif; ?>
                <?php if ($semesterFilter !== 'sem1'): ?><td class="py-2 px-2.5 text-right font-mono tabular-nums text-orange-700 font-medium"><?= $row['sem2'] ?>x</td><?php endif; ?>
                <td class="py-2 px-2.5 text-right font-mono tabular-nums font-bold text-rose-900"><?= $row['total'] ?>x</td>
                <td class="py-2 px-3 text-right font-mono tabular-nums text-slate-700"><?= $row['uniqueDates'] ?> hari</td>
              </tr>
            <?php endforeach; ?>
            <tr id="mbolos-recap-empty-row" class="<?= $yVisNum > 0 ? 'hidden' : '' ?>">
              <td colspan="<?= $semesterFilter === 'all' ? 8 : 7 ?>" class="py-12 text-center text-sm text-slate-500">Tidak ada data siswa mbolos untuk filter Tahun Ajaran ini.</td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <div class="bg-white border border-rose-100 rounded-xl overflow-hidden shadow-xs">
      <div class="h-1 bg-gradient-to-r from-fuchsia-500 to-rose-500"></div>
      <div class="px-3.5 py-2.5 bg-gradient-to-r from-fuchsia-50/60 via-white to-rose-50/60 border-b border-rose-100">
        <h3 class="text-base font-semibold text-slate-900">Rekap Mbolos Per Kelas — Tahun Ajaran <?= e($selectedAy) ?></h3>
        <p class="text-xs text-slate-500 mt-0.5">Perbandingan jumlah kejadian mbolos per kelas pada Semester 1 dan Semester 2</p>
      </div>
      <div class="overflow-x-auto">
        <table class="w-full text-sm">
          <thead>
            <tr class="border-b border-rose-100 bg-slate-50/80 text-left text-xs font-semibold text-slate-700">
              <th class="py-2 px-3">Kelas</th>
              <th class="py-2 px-2.5 text-right text-fuchsia-900">Semester 1</th>
              <th class="py-2 px-2.5 text-right text-orange-900">Semester 2</th>
              <th class="py-2 px-3 text-right text-rose-950">Total Setahun</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100">
            <?php foreach ($scopedMbolosClasses as $c):
              $c1 = count(array_filter($mbolosSem1, static fn (array $t): bool => (string)$t['classId'] === (string)$c['id']));
              $c2 = count(array_filter($mbolosSem2, static fn (array $t): bool => (string)$t['classId'] === (string)$c['id']));
            ?>
              <tr class="hover:bg-rose-50/30 transition-colors">
                <td class="py-2 px-3 font-semibold text-slate-900"><?= e($c['name']) ?></td>
                <td class="py-2 px-2.5 text-right font-mono tabular-nums text-fuchsia-700 font-medium"><?= $c1 ?>x</td>
                <td class="py-2 px-2.5 text-right font-mono tabular-nums text-orange-700 font-medium"><?= $c2 ?>x</td>
                <td class="py-2 px-3 text-right font-mono tabular-nums font-bold text-rose-950"><?= $c1 + $c2 ?>x</td>
              </tr>
            <?php endforeach; ?>
            <?php if (count($scopedMbolosClasses) === 0): ?>
              <tr><td colspan="4" class="py-10 text-center text-sm text-slate-500">Belum ada data kelas.</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
<?php endif; ?>
