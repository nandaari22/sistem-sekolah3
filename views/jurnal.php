<?php
declare(strict_types=1);

$journals = $state['journals'] ?? [];
$classes = $state['classes'] ?? [];
$subjects = $state['subjects'] ?? [];
$subjectItems = $state['subjectItems'] ?? [];
if (empty($subjectItems) && !empty($subjects)) {
    foreach ($subjects as $idx => $sName) {
        $subjectItems[] = [
            'id' => 'sub-' . $idx,
            'name' => (string)$sName,
            'group' => 'Umum',
            'teacherName' => '',
        ];
    }
}

$classMap = [];
foreach ($classes as $c) {
    $classMap[$c['id']] = $c['name'];
}
$todayIso = date('Y-m-d');
$currentMonthPrefix = date('Y-m');
$totalJournals = count($journals);
$thisMonthCount = count(array_filter($journals, static fn (array $j): bool => str_starts_with((string)($j['date'] ?? ''), $currentMonthPrefix)));
$coveredClassesMap = [];
$distinctSubjectsMap = [];
foreach ($journals as $j) {
    $cid = trim((string)($j['classId'] ?? ''));
    if ($cid !== '') $coveredClassesMap[$cid] = true;
    $sub = trim((string)($j['subject'] ?? ''));
    if ($sub !== '') $distinctSubjectsMap[$sub] = true;
}
$coveredClassesCount = count($coveredClassesMap);
$distinctSubjectsCount = count($distinctSubjectsMap);
$totalClassesCount = count($classes);
$classCoveragePct = $totalClassesCount > 0 ? min(100, (int)round(($coveredClassesCount / $totalClassesCount) * 100)) : 0;

$getJrnSubjInitials = static function (string $subj): string {
    $parts = preg_split('/\s+/', trim($subj)) ?: [];
    $parts = array_values(array_filter($parts, static fn ($p) => $p !== ''));
    if (count($parts) === 0) return 'MP';
    if (count($parts) === 1) return strtoupper(mb_substr($parts[0], 0, 2));
    return strtoupper(mb_substr($parts[0], 0, 1) . mb_substr($parts[1], 0, 1));
};

$getJrnSubjGrad = static function (string $subj): string {
    $grads = [
        'from-amber-500 to-orange-600',
        'from-rose-500 to-pink-600',
        'from-emerald-500 to-teal-600',
        'from-indigo-500 to-violet-600',
        'from-cyan-500 to-blue-600',
    ];
    $idx = abs(crc32($subj)) % count($grads);
    return $grads[$idx];
};
?>
<style id="jrn-page-style">
@keyframes jrnFadeUp {
  0% { opacity: 0; transform: translateY(10px); }
  100% { opacity: 1; transform: translateY(0); }
}
@keyframes jrnFloatOrb {
  0%, 100% { transform: translate3d(0, 0, 0) scale(1); }
  50% { transform: translate3d(10px, -8px, 0) scale(1.06); }
}
@keyframes jrnFloatOrbReverse {
  0%, 100% { transform: translate3d(0, 0, 0) scale(1); }
  50% { transform: translate3d(-10px, 8px, 0) scale(1.05); }
}
@keyframes jrnShimmerSweep {
  0% { transform: translateX(-100%); }
  100% { transform: translateX(100%); }
}
.jrn-fade-up { animation: jrnFadeUp 0.45s cubic-bezier(.16,1,.3,1) both; }
.jrn-float-orb { animation: jrnFloatOrb 9s ease-in-out infinite; }
.jrn-float-orb-reverse { animation: jrnFloatOrbReverse 11s ease-in-out infinite; }
.jrn-shimmer-sweep { animation: jrnShimmerSweep 6s ease-in-out infinite; }
@media (prefers-reduced-motion: reduce) {
  .jrn-fade-up, .jrn-float-orb, .jrn-float-orb-reverse, .jrn-shimmer-sweep { animation: none !important; }
}
</style>

<div class="space-y-4">
  <!-- Vibrant Animated Amber-Orange-Rose Hero Header -->
  <div class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-amber-500 via-orange-600 to-rose-600 nav-animated-gradient text-white shadow-lg shadow-orange-900/15 jrn-fade-up">
    <div class="pointer-events-none absolute -top-12 -right-12 w-56 h-56 rounded-full bg-yellow-200/25 blur-3xl jrn-float-orb" aria-hidden="true"></div>
    <div class="pointer-events-none absolute -bottom-14 -left-10 w-52 h-52 rounded-full bg-rose-300/25 blur-3xl jrn-float-orb-reverse" aria-hidden="true"></div>
    <div class="pointer-events-none absolute inset-0 bg-gradient-to-r from-transparent via-white/10 to-transparent jrn-shimmer-sweep" aria-hidden="true"></div>

    <div class="relative p-5 sm:px-6 sm:py-5 flex flex-col gap-4">
      <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3">
        <div class="flex items-start gap-3.5">
          <div class="w-11 h-11 rounded-xl bg-white/15 backdrop-blur-md border border-white/25 flex items-center justify-center shrink-0 shadow-sm">
            <i data-lucide="book-check" class="w-6 h-6 text-yellow-200"></i>
          </div>
          <div>
            <div class="flex flex-wrap items-center gap-2">
              <h2 class="text-xl sm:text-2xl font-extrabold tracking-tight text-white">Jurnal Mengajar Guru</h2>
              <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-white/15 border border-white/25 text-[11px] font-semibold text-amber-100">
                <i data-lucide="sparkles" class="w-3 h-3 text-yellow-200"></i>
                Agenda KBM Harian
              </span>
            </div>
            <p class="text-xs sm:text-sm text-amber-50/90 mt-1">
              Catatan harian pelaksanaan pembelajaran, pokok bahasan materi, kehadiran siswa, serta refleksi tindak lanjut guru di kelas.
            </p>
          </div>
        </div>

        <div class="flex flex-wrap items-center gap-4 text-xs text-white/90 shrink-0">
          <div class="flex items-center gap-1.5">
            <i data-lucide="book-open" class="w-4 h-4 text-yellow-200"></i>
            <span class="font-mono tabular-nums font-bold text-white"><?= $totalJournals ?></span>
            <span class="text-amber-100">Jurnal</span>
          </div>
          <div class="h-3.5 w-px bg-white/25"></div>
          <div class="flex items-center gap-1.5">
            <i data-lucide="school" class="w-4 h-4 text-emerald-200"></i>
            <span class="font-mono tabular-nums font-bold text-white"><?= $coveredClassesCount ?>/<?= $totalClassesCount ?></span>
            <span class="text-amber-100">Kelas</span>
          </div>
        </div>
      </div>

      <!-- Bottom: Summary & Tombol Fungsi di Bawah -->
      <div class="border-t border-white/20 pt-3.5 flex flex-wrap items-center justify-between gap-2.5">
        <div class="text-xs font-mono tabular-nums font-medium text-amber-50/95">
          Menampilkan <span id="jrn-hero-shown" class="font-bold text-white"><?= $totalJournals ?></span> dari <span class="font-bold text-white"><?= $totalJournals ?></span> catatan jurnal
        </div>

        <div class="flex flex-wrap items-center gap-2">
          <button type="button" onclick="exportJournalExcel()" class="inline-flex items-center gap-1.5 px-3.5 py-2 text-xs font-semibold text-emerald-950 bg-emerald-100 hover:bg-white border border-emerald-200/80 rounded-xl shadow-xs transition-all whitespace-nowrap shrink-0 cursor-pointer">
            <i data-lucide="download" class="w-3.5 h-3.5 text-emerald-700"></i> Ekspor Excel
          </button>
          <button type="button" onclick="window.print()" class="inline-flex items-center gap-1.5 px-3.5 py-2 text-xs font-semibold text-white bg-white/15 hover:bg-white/25 border border-white/25 backdrop-blur-sm rounded-xl transition-all whitespace-nowrap shrink-0 cursor-pointer">
            <i data-lucide="printer" class="w-3.5 h-3.5 text-amber-100"></i> Cetak
          </button>
          <?php if ($role === 'guru'): ?>
            <button type="button" onclick="openJournalForm()" class="nav-cta-shimmer inline-flex items-center gap-1.5 px-4 py-2 text-xs font-bold text-white bg-gradient-to-r from-emerald-500 via-teal-500 to-cyan-500 hover:from-emerald-400 hover:to-cyan-400 rounded-xl shadow-md shadow-emerald-950/25 transition-all whitespace-nowrap shrink-0 cursor-pointer">
              <i data-lucide="plus" class="w-4 h-4"></i> Catat Jurnal Mengajar
            </button>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <div class="h-1 w-full bg-gradient-to-r from-emerald-400 via-cyan-400 via-violet-500 to-amber-300"></div>
  </div>

  <!-- Compact 4-Column KPI Strip -->
  <div class="grid grid-cols-2 xl:grid-cols-4 gap-2.5">
    <div class="bg-white border border-orange-200/80 rounded-xl px-3.5 py-2.5 shadow-xs flex items-center justify-between gap-2.5 hover:border-orange-300 transition-colors">
      <div class="min-w-0">
        <div class="text-[11px] font-semibold text-orange-700 truncate">Total Jurnal</div>
        <div class="text-xl font-extrabold text-slate-900 font-mono tabular-nums leading-tight mt-0.5"><?= $totalJournals ?></div>
        <div class="text-[11px] text-slate-500 truncate">Semua catatan KBM</div>
      </div>
      <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-amber-500 to-orange-600 text-white flex items-center justify-center shrink-0 shadow-xs">
        <i data-lucide="book-check" class="w-4 h-4"></i>
      </div>
    </div>

    <div class="bg-white border border-rose-200/80 rounded-xl px-3.5 py-2.5 shadow-xs flex items-center justify-between gap-2.5 hover:border-rose-300 transition-colors">
      <div class="min-w-0">
        <div class="text-[11px] font-semibold text-rose-700 truncate">Bulan Ini</div>
        <div class="text-xl font-extrabold text-slate-900 font-mono tabular-nums leading-tight mt-0.5"><?= $thisMonthCount ?></div>
        <div class="text-[11px] text-slate-500 truncate">Periode <?= e($currentMonthPrefix) ?></div>
      </div>
      <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-rose-500 to-pink-600 text-white flex items-center justify-center shrink-0 shadow-xs">
        <i data-lucide="calendar-days" class="w-4 h-4"></i>
      </div>
    </div>

    <div class="bg-white border border-indigo-200/80 rounded-xl px-3.5 py-2.5 shadow-xs flex flex-col justify-center gap-1.5 hover:border-indigo-300 transition-colors">
      <div class="flex items-center justify-between gap-2">
        <div class="min-w-0">
          <div class="text-[11px] font-semibold text-indigo-700 truncate">Cakupan Kelas</div>
          <div class="flex items-baseline gap-1.5 mt-0.5">
            <span class="text-xl font-extrabold text-slate-900 font-mono tabular-nums leading-tight"><?= $coveredClassesCount ?>/<?= $totalClassesCount ?></span>
            <span class="text-[11px] font-mono font-bold text-indigo-700"><?= $classCoveragePct ?>%</span>
          </div>
        </div>
        <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-indigo-500 to-violet-600 text-white flex items-center justify-center shrink-0 shadow-xs">
          <i data-lucide="school" class="w-4 h-4"></i>
        </div>
      </div>
      <div class="h-1.5 w-full bg-indigo-100 rounded-md overflow-hidden">
        <div class="h-full bg-gradient-to-r from-indigo-500 to-violet-500 transition-all duration-500" style="width: <?= $classCoveragePct ?>%"></div>
      </div>
    </div>

    <div class="bg-white border border-emerald-200/80 rounded-xl px-3.5 py-2.5 shadow-xs flex items-center justify-between gap-2.5 hover:border-emerald-300 transition-colors">
      <div class="min-w-0">
        <div class="text-[11px] font-semibold text-emerald-700 truncate">Mapel Tercatat</div>
        <div class="text-xl font-extrabold text-slate-900 font-mono tabular-nums leading-tight mt-0.5"><?= $distinctSubjectsCount ?></div>
        <div class="text-[11px] text-slate-500 truncate">Mata pelajaran aktif</div>
      </div>
      <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-emerald-500 to-teal-600 text-white flex items-center justify-center shrink-0 shadow-xs">
        <i data-lucide="book-open" class="w-4 h-4"></i>
      </div>
    </div>
  </div>

  <!-- Filter Kelas & Pencarian -->
  <div class="bg-white border border-orange-200/80 rounded-2xl overflow-hidden shadow-xs">
    <div class="h-1 w-full bg-gradient-to-r from-amber-500 via-orange-500 to-rose-500"></div>
    <div class="p-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 items-end">
      <div class="lg:col-span-5">
        <label for="jrn-class-filter" class="block text-xs font-semibold text-orange-900 mb-1.5">Filter Rombel / Kelas</label>
        <select id="jrn-class-filter" onchange="filterJournals()" aria-label="Pilih Kelas Jurnal" class="w-full px-3 py-2 text-sm font-medium border border-orange-200 rounded-xl bg-orange-50/30 text-slate-800 focus:outline-none focus:ring-2 focus:ring-orange-500 focus:bg-white transition-colors">
          <option value="ALL">Semua Kelas (<?= $totalJournals ?> jurnal)</option>
          <?php foreach ($classes as $c):
            $cntClsJrn = count(array_filter($journals, static fn (array $j): bool => ($j['classId'] ?? '') === ($c['id'] ?? '')));
          ?>
            <option value="<?= e($c['id']) ?>" data-name="<?= e($c['name']) ?>"><?= e($c['name']) ?> (<?= e($c['gradeLevel'] ?? '') ?>) · <?= $cntClsJrn ?> jurnal</option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="lg:col-span-7">
        <label for="jrn-search" class="block text-xs font-semibold text-orange-900 mb-1.5">
          Cari Jurnal (<span id="jrn-filter-shown" class="font-mono text-orange-700"><?= $totalJournals ?></span> ditampilkan)
        </label>
        <div class="relative">
          <i data-lucide="search" class="w-4 h-4 text-orange-500 absolute left-3 top-1/2 -translate-y-1/2"></i>
          <input id="jrn-search" type="text" oninput="filterJournals()" placeholder="Cari materi, mapel, tanggal, atau nama guru..." class="w-full pl-9 pr-8 py-2 text-sm border border-orange-200 rounded-xl bg-orange-50/20 focus:outline-none focus:ring-2 focus:ring-orange-500 focus:bg-white transition-colors">
          <button id="jrn-clear-search" type="button" onclick="clearJournalSearch()" aria-label="Hapus pencarian" class="hidden absolute right-2.5 top-1/2 -translate-y-1/2 p-0.5 text-slate-400 hover:text-slate-700 rounded-md cursor-pointer">
            <i data-lucide="x" class="w-3.5 h-3.5"></i>
          </button>
        </div>
      </div>
    </div>
  </div>

  <!-- Data Table Card -->
  <div class="bg-white border border-orange-200/80 rounded-2xl overflow-hidden shadow-sm">
    <div class="h-1 w-full bg-gradient-to-r from-amber-500 via-orange-500 to-rose-500"></div>
    <div class="px-5 py-3 bg-gradient-to-r from-amber-50/70 via-white to-rose-50/60 border-b border-orange-100 flex flex-wrap items-center justify-between gap-3">
      <div class="flex items-center gap-2">
        <i data-lucide="book-open" class="w-4 h-4 text-orange-600"></i>
        <h3 class="text-sm font-bold text-orange-950">
          Daftar Jurnal Mengajar <span id="jrn-active-class-label" class="font-semibold text-orange-700">(Semua Kelas)</span>
        </h3>
      </div>
      <span id="jrn-count-badge" class="text-xs font-mono tabular-nums font-bold px-2.5 py-1 rounded-lg bg-orange-50 text-orange-800 border border-orange-200 whitespace-nowrap">
        <?= $totalJournals ?> Catatan Jurnal
      </span>
    </div>

    <div class="overflow-x-auto">
      <table class="w-full text-sm">
        <thead>
          <tr class="bg-gradient-to-r from-amber-600 via-orange-600 to-rose-600 text-left text-xs font-bold text-white uppercase tracking-wider">
            <th class="py-3.5 px-4 text-center w-12">No</th>
            <th class="py-3.5 px-4 w-32 whitespace-nowrap">Tanggal</th>
            <th class="py-3.5 px-4 w-28 whitespace-nowrap">Kelas</th>
            <th class="py-3.5 px-4 min-w-[200px]">Mata Pelajaran &amp; Jam</th>
            <th class="py-3.5 px-4 min-w-[250px]">Materi / Pokok Bahasan &amp; Catatan</th>
            <th class="py-3.5 px-4 min-w-[190px]">Kehadiran &amp; Guru</th>
            <?php if ($role === 'guru'): ?><th class="py-3.5 px-4 text-center w-24">Aksi</th><?php endif; ?>
          </tr>
        </thead>
        <tbody id="jrn-tbody" class="divide-y divide-slate-100">
          <?php foreach ($journals as $idx => $j):
            $cName = $classMap[$j['classId']] ?? '—';
            $subjName = (string)($j['subject'] ?? '');
            $subjInit = $getJrnSubjInitials($subjName);
            $subjGrad = $getJrnSubjGrad($subjName);
            $rowBg = $idx % 2 === 1 ? 'bg-slate-50/45' : 'bg-white';
            $blob = strtolower($subjName . ' ' . ($j['topic'] ?? '') . ' ' . ($j['teacherName'] ?? '') . ' ' . ($j['notes'] ?? '') . ' ' . ($j['date'] ?? '') . ' ' . $cName);
          ?>
            <tr class="jrn-row hover:bg-orange-50/50 transition-colors <?= $rowBg ?>" data-class-id="<?= e($j['classId'] ?? '') ?>" data-search="<?= e($blob) ?>">
              <td class="jrn-no py-3.5 px-4 text-center font-mono tabular-nums text-xs font-bold text-slate-400"><?= $idx + 1 ?></td>
              <td class="py-3.5 px-4 font-mono tabular-nums text-xs font-bold text-slate-700 whitespace-nowrap">
                <span class="inline-flex items-center gap-1.5">
                  <i data-lucide="calendar-days" class="w-3.5 h-3.5 text-orange-500 shrink-0"></i>
                  <span><?= e($j['date']) ?></span>
                </span>
              </td>
              <td class="py-3.5 px-4 whitespace-nowrap">
                <span class="inline-flex items-center px-2 py-0.5 rounded-lg bg-orange-50 border border-orange-200/80 text-xs font-bold text-orange-800"><?= e($cName) ?></span>
              </td>
              <td class="py-3.5 px-4">
                <div class="flex items-center gap-2.5">
                  <div class="w-8 h-8 rounded-lg bg-gradient-to-br <?= $subjGrad ?> text-white text-[11px] font-extrabold flex items-center justify-center shrink-0 shadow-xs"><?= e($subjInit) ?></div>
                  <div class="min-w-0">
                    <div class="font-bold text-slate-900"><?= e($j['subject']) ?></div>
                    <div class="inline-flex items-center gap-1 text-[11px] font-mono text-orange-700 font-semibold mt-0.5">
                      <i data-lucide="clock" class="w-3 h-3"></i>
                      <span><?= e($j['hourNumber']) ?></span>
                    </div>
                  </div>
                </div>
              </td>
              <td class="py-3.5 px-4 space-y-1">
                <div class="text-xs font-bold text-slate-900"><?= e($j['topic']) ?></div>
                <div class="text-[11px] text-slate-600 leading-relaxed"><?= e($j['notes']) ?></div>
              </td>
              <td class="py-3.5 px-4 space-y-1">
                <div class="text-[11px] font-mono font-semibold text-emerald-800 bg-emerald-50/70 border border-emerald-200/70 rounded-md px-2 py-0.5 inline-block"><?= e($j['attendanceSummary']) ?></div>
                <div class="flex items-center gap-1 text-[11px] text-slate-600">
                  <i data-lucide="user" class="w-3 h-3 text-slate-400 shrink-0"></i>
                  <span><?= e($j['teacherName']) ?></span>
                </div>
              </td>
              <?php if ($role === 'guru'): ?>
                <td class="py-3.5 px-4 text-center whitespace-nowrap">
                  <div class="inline-flex items-center justify-center gap-1">
                    <button type="button" onclick='openJournalForm(<?= json_encode($j, JSON_UNESCAPED_UNICODE | JSON_HEX_APOS | JSON_HEX_QUOT) ?>)' title="Edit Jurnal" class="p-1.5 text-orange-700 hover:text-orange-950 hover:bg-orange-100/70 rounded-lg transition-colors cursor-pointer">
                      <i data-lucide="edit-3" class="w-4 h-4"></i>
                    </button>
                    <button type="button" onclick="deleteJournal('<?= e($j['id']) ?>')" title="Hapus Jurnal" class="p-1.5 text-rose-600 hover:text-rose-800 hover:bg-rose-100/70 rounded-lg transition-colors cursor-pointer">
                      <i data-lucide="trash-2" class="w-4 h-4"></i>
                    </button>
                  </div>
                </td>
              <?php endif; ?>
            </tr>
          <?php endforeach; ?>
          <tr id="jrn-empty-row" class="<?= $totalJournals > 0 ? 'hidden' : '' ?>">
            <td colspan="<?= $role === 'guru' ? 7 : 6 ?>" class="py-14 px-6 text-center">
              <div class="inline-flex flex-col items-center gap-2 max-w-sm">
                <div class="w-12 h-12 rounded-2xl bg-gradient-to-br from-amber-100 to-rose-100 text-orange-700 flex items-center justify-center">
                  <i data-lucide="book-check" class="w-6 h-6"></i>
                </div>
                <div class="text-sm font-bold text-slate-800">Belum ada catatan jurnal mengajar</div>
                <div class="text-xs text-slate-500">Catatan jurnal KBM yang Anda simpan atau sesuai filter pencarian akan ditampilkan di sini.</div>
              </div>
            </td>
          </tr>
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- Popup Modal Add / Edit Journal -->
<?php if ($role === 'guru'): ?>
  <div id="journal-form" class="hidden fixed inset-0 z-50 bg-slate-900/35 backdrop-blur-xs flex items-center justify-center p-4">
    <div class="bg-white border border-orange-200/80 rounded-2xl max-w-xl w-full overflow-hidden shadow-2xl jrn-fade-up">
      <div class="px-6 py-4 bg-gradient-to-r from-amber-500 via-orange-600 to-rose-600 text-white flex items-center justify-between">
        <div class="flex items-center gap-2.5">
          <div class="w-8 h-8 rounded-lg bg-white/15 border border-white/25 flex items-center justify-center">
            <i data-lucide="book-check" class="w-4 h-4 text-yellow-100"></i>
          </div>
          <h3 id="jrn-modal-title" class="text-base font-bold">Catat Jurnal Mengajar Baru</h3>
        </div>
        <button type="button" onclick="closeJournalForm()" class="p-1 text-white/80 hover:text-white hover:bg-white/15 rounded-lg transition-colors cursor-pointer">
          <i data-lucide="x" class="w-5 h-5"></i>
        </button>
      </div>

      <form onsubmit="saveJournal(event)" class="p-6 space-y-4 max-h-[82vh] overflow-y-auto">
        <input type="hidden" id="jrn-id">
        <div id="jrn-error" class="hidden text-xs font-medium text-rose-800 bg-rose-50 border border-rose-200 rounded-xl px-3 py-2"></div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
          <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1.5">Tanggal KBM</label>
            <input id="jrn-form-date" type="date" required value="<?= e($todayIso) ?>" class="w-full px-3 py-2 text-xs font-mono border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-orange-500">
          </div>
          <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1.5">Pilih Kelas</label>
            <select id="jrn-form-class" class="w-full px-3 py-2 text-xs font-semibold border border-slate-300 rounded-xl bg-white focus:outline-none focus:ring-2 focus:ring-orange-500">
              <?php foreach ($classes as $c): ?>
                <option value="<?= e($c['id']) ?>"><?= e($c['name']) ?> (<?= e($c['gradeLevel'] ?? '') ?>)</option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
          <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1.5">Mata Pelajaran</label>
            <select id="jrn-form-subject" onchange="onJournalSubjectChange()" class="w-full px-3 py-2 text-xs font-semibold border border-slate-300 rounded-xl bg-white focus:outline-none focus:ring-2 focus:ring-orange-500">
              <?php foreach ($subjectItems as $sub): ?>
                <option value="<?= e($sub['name']) ?>"><?= e($sub['name']) ?><?= !empty($sub['group']) ? ' (' . e($sub['group']) . ')' : '' ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1.5">Jam Pelajaran (Ke-)</label>
            <input id="jrn-form-hour" type="text" required value="Jam Ke 1-2" placeholder="Contoh: Jam Ke 1-2 (07:00 - 08:30)" class="w-full px-3 py-2 text-xs border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-orange-500">
          </div>
        </div>

        <div>
          <label class="block text-xs font-semibold text-slate-700 mb-1.5">Guru Pengampu</label>
          <input id="jrn-form-teacher" type="text" required placeholder="Nama guru pengampu..." class="w-full px-3 py-2 text-xs border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-orange-500">
        </div>

        <div>
          <label class="block text-xs font-semibold text-slate-700 mb-1.5">Materi / Pokok Bahasan</label>
          <input id="jrn-form-topic" type="text" required placeholder="Contoh: Persamaan Linear Satu Variabel &amp; Penerapannya..." class="w-full px-3 py-2 text-xs border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-orange-500">
        </div>

        <div>
          <label class="block text-xs font-semibold text-slate-700 mb-1.5">Ringkasan Kehadiran Siswa</label>
          <input id="jrn-form-attendance" type="text" value="Hadir: 30, Sakit: 0, Izin: 0, Alpha: 0" placeholder="Contoh: Hadir: 31, Sakit: 1, Izin: 0, Alpha: 0" class="w-full px-3 py-2 text-xs font-mono border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-orange-500">
        </div>

        <div>
          <label class="block text-xs font-semibold text-slate-700 mb-1.5">Catatan KBM / Hambatan &amp; Tindak Lanjut</label>
          <textarea id="jrn-form-notes" rows="3" placeholder="Tulis catatan jalannya KBM, keterlibatan siswa, atau PR..." class="w-full px-3 py-2 text-xs border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-orange-500"></textarea>
        </div>

        <div class="flex items-center justify-end gap-2.5 pt-3 border-t border-slate-100">
          <button type="button" onclick="closeJournalForm()" class="px-4 py-2 text-xs font-semibold text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-xl cursor-pointer">Batal</button>
          <button type="submit" id="jrn-submit-btn" class="inline-flex items-center gap-1.5 px-4 py-2 text-xs font-bold text-white bg-gradient-to-r from-amber-500 via-orange-600 to-rose-600 hover:from-amber-600 hover:to-rose-700 disabled:opacity-50 rounded-xl shadow-sm cursor-pointer">
            <i data-lucide="check" class="w-4 h-4"></i>
            <span id="jrn-submit-label">Simpan Jurnal</span>
          </button>
        </div>
      </form>
    </div>
  </div>
<?php endif; ?>

<script>
const JRN_CLASSES = <?= json_encode(array_map(static fn (array $c): array => [
    'id' => (string)($c['id'] ?? ''),
    'name' => (string)($c['name'] ?? ''),
], $classes), JSON_UNESCAPED_UNICODE) ?>;
const JRN_SUBJECT_ITEMS = <?= json_encode(array_map(static fn (array $s): array => [
    'name' => (string)($s['name'] ?? ''),
    'teacherName' => (string)($s['teacherName'] ?? ''),
], $subjectItems), JSON_UNESCAPED_UNICODE) ?>;

function filterJournals() {
  const classId = document.getElementById('jrn-class-filter').value;
  const searchEl = document.getElementById('jrn-search');
  const clearBtn = document.getElementById('jrn-clear-search');
  const q = (searchEl?.value || '').trim().toLowerCase();
  if (clearBtn) clearBtn.classList.toggle('hidden', q.length === 0);
  let visible = 0;

  document.querySelectorAll('.jrn-row').forEach((tr) => {
    const matchClass = classId === 'ALL' || tr.dataset.classId === classId;
    const matchQ = !q || (tr.dataset.search || '').includes(q);
    const show = matchClass && matchQ;
    tr.classList.toggle('hidden', !show);
    if (show) {
      visible++;
      const noCell = tr.querySelector('.jrn-no');
      if (noCell) noCell.textContent = String(visible);
    }
  });

  document.getElementById('jrn-empty-row').classList.toggle('hidden', visible > 0);
  const clsLbl = document.getElementById('jrn-active-class-label');
  const badge = document.getElementById('jrn-count-badge');
  const heroShown = document.getElementById('jrn-hero-shown');
  const filterShown = document.getElementById('jrn-filter-shown');
  if (clsLbl) {
    if (classId === 'ALL') {
      clsLbl.textContent = '(Semua Kelas)';
    } else {
      const found = JRN_CLASSES.find((c) => c.id === classId);
      clsLbl.textContent = `— ${found ? found.name : 'Kelas'}`;
    }
  }
  if (badge) badge.textContent = `${visible} Catatan Jurnal`;
  if (heroShown) heroShown.textContent = String(visible);
  if (filterShown) filterShown.textContent = String(visible);
}

function clearJournalSearch() {
  const searchEl = document.getElementById('jrn-search');
  if (searchEl) searchEl.value = '';
  filterJournals();
}

function onJournalSubjectChange() {
  const subj = document.getElementById('jrn-form-subject')?.value || '';
  const found = JRN_SUBJECT_ITEMS.find((s) => s.name === subj);
  if (found && found.teacherName) {
    document.getElementById('jrn-form-teacher').value = found.teacherName;
  }
}

function openJournalForm(item = null) {
  const modal = document.getElementById('journal-form');
  const filterClassId = document.getElementById('jrn-class-filter')?.value || 'ALL';
  document.getElementById('jrn-modal-title').textContent = item ? 'Edit Jurnal Mengajar' : 'Catat Jurnal Mengajar Baru';
  document.getElementById('jrn-submit-label').textContent = item ? 'Simpan Perubahan' : 'Simpan Jurnal';
  document.getElementById('jrn-id').value = item ? item.id : '';
  document.getElementById('jrn-form-date').value = item ? item.date : '<?= e($todayIso) ?>';
  document.getElementById('jrn-form-class').value = item ? item.classId : (filterClassId !== 'ALL' ? filterClassId : (JRN_CLASSES[0]?.id || ''));

  const subjSel = document.getElementById('jrn-form-subject');
  const defaultSubj = item ? item.subject : (JRN_SUBJECT_ITEMS[0]?.name || 'Matematika');
  if (!Array.from(subjSel.options).some((o) => o.value === defaultSubj) && defaultSubj) {
    const opt = document.createElement('option');
    opt.value = defaultSubj;
    opt.textContent = defaultSubj;
    subjSel.appendChild(opt);
  }
  subjSel.value = defaultSubj;

  if (item) {
    document.getElementById('jrn-form-teacher').value = item.teacherName || '';
  } else {
    const matched = JRN_SUBJECT_ITEMS.find((s) => s.name === defaultSubj);
    document.getElementById('jrn-form-teacher').value = matched?.teacherName || '';
  }
  document.getElementById('jrn-form-hour').value = item ? item.hourNumber : 'Jam Ke 1-2';
  document.getElementById('jrn-form-topic').value = item ? item.topic : '';
  document.getElementById('jrn-form-attendance').value = item ? item.attendanceSummary : 'Hadir: 30, Sakit: 0, Izin: 0, Alpha: 0';
  document.getElementById('jrn-form-notes').value = item ? (item.notes || '') : '';
  document.getElementById('jrn-error').classList.add('hidden');
  modal.classList.remove('hidden');
}

function closeJournalForm() {
  document.getElementById('journal-form').classList.add('hidden');
}

async function saveJournal(e) {
  if (e) e.preventDefault();
  const id = document.getElementById('jrn-id').value;
  const date = document.getElementById('jrn-form-date').value;
  const classId = document.getElementById('jrn-form-class').value;
  const subject = document.getElementById('jrn-form-subject').value;
  const teacherName = document.getElementById('jrn-form-teacher').value.trim();
  const hourNumber = document.getElementById('jrn-form-hour').value.trim();
  const topic = document.getElementById('jrn-form-topic').value.trim();
  const attendanceSummary = document.getElementById('jrn-form-attendance').value.trim();
  const notes = document.getElementById('jrn-form-notes').value.trim();
  const errBox = document.getElementById('jrn-error');
  const btn = document.getElementById('jrn-submit-btn');

  if (!date || !classId || !subject || !topic) {
    errBox.textContent = 'Tanggal, kelas, mata pelajaran, dan pokok bahasan wajib diisi.';
    errBox.classList.remove('hidden');
    return;
  }

  const action = id ? 'journals_update' : 'journals_create';
  if (btn) btn.disabled = true;
  try {
    await SKSD.post(action, { id, date, classId, subject, teacherName, hourNumber, topic, attendanceSummary, notes });
    SKSD.toast(id ? 'Jurnal mengajar berhasil diperbarui.' : 'Jurnal mengajar berhasil disimpan.', 'success');
    closeJournalForm();
    setTimeout(() => SKSD.reloadWithMenu('jurnal'), 350);
  } catch (err) {
    errBox.textContent = err.message || 'Gagal menyimpan jurnal mengajar.';
    errBox.classList.remove('hidden');
  } finally {
    if (btn) btn.disabled = false;
  }
}

function deleteJournal(id) {
  SKSD.confirmModal({
    title: 'Hapus Jurnal Mengajar?',
    message: 'Catatan jurnal yang dihapus akan otomatis diarsipkan ke menu Backup & Restore.',
    confirmText: 'Hapus',
    danger: true,
    onConfirm: async () => {
      try {
        await SKSD.post('journals_delete', { id });
        SKSD.toast('Catatan jurnal berhasil dihapus.', 'info');
        setTimeout(() => SKSD.reloadWithMenu('jurnal'), 350);
      } catch (err) {
        SKSD.toast(err.message || 'Gagal menghapus jurnal.', 'error');
      }
    }
  });
}

function exportJournalExcel() {
  const rows = [];
  let idx = 1;
  document.querySelectorAll('.jrn-row:not(.hidden)').forEach((tr) => {
    const tds = tr.querySelectorAll('td');
    rows.push([
      idx++,
      tds[1]?.textContent?.trim() || '',
      tds[2]?.textContent?.trim() || '',
      tds[3]?.textContent?.trim() || '',
      tds[4]?.textContent?.trim() || '',
      tds[5]?.textContent?.trim() || '',
    ]);
  });
  SKSD.exportExcelXlsx(
    `Jurnal_Mengajar_${new Date().toISOString().slice(0, 10)}.xlsx`,
    'Jurnal Mengajar',
    ['No', 'Tanggal', 'Kelas', 'Mata Pelajaran & Jam', 'Materi & Catatan KBM', 'Kehadiran & Guru'],
    rows,
    [6, 14, 14, 28, 42, 32]
  );
}

document.addEventListener('DOMContentLoaded', () => {
  filterJournals();
});
</script>
