<?php
declare(strict_types=1);

$subjectItems = $state['subjectItems'];
$totalSubjects = count($subjectItems);
$totalWeeklyHours = array_sum(array_map(static fn (array $s): int => (int)($s['hoursPerWeek'] ?? 0), $subjectItems));
$totalKkm = array_sum(array_map(static fn (array $s): int => (int)($s['kkm'] ?? 75), $subjectItems));
$avgKkm = $totalSubjects > 0 ? (int)round($totalKkm / $totalSubjects) : 0;

$teachersSet = [];
foreach ($subjectItems as $s) {
    $t = strtolower(trim((string)($s['teacherName'] ?? '')));
    if ($t !== '' && $t !== '-' && $t !== 'guru mata pelajaran') {
        $teachersSet[$t] = true;
    }
}
$distinctTeachersCount = count($teachersSet);

$getMpInitials = static function (string $subjName): string {
    $parts = preg_split('/\s+/', trim($subjName)) ?: [];
    $parts = array_values(array_filter($parts, static fn ($p) => $p !== ''));
    if (count($parts) === 0) return 'MP';
    if (count($parts) === 1) return strtoupper(mb_substr($parts[0], 0, 2));
    return strtoupper(mb_substr($parts[0], 0, 1) . mb_substr($parts[1], 0, 1));
};

$getMpGrad = static function (string $seed): string {
    $grads = [
        'from-sky-500 to-blue-600',
        'from-indigo-500 to-violet-600',
        'from-emerald-500 to-teal-600',
        'from-amber-500 to-orange-600',
        'from-rose-500 to-pink-600',
    ];
    $idx = abs(crc32($seed)) % count($grads);
    return $grads[$idx];
};
?>
<style id="mp-page-style">
@keyframes mpFadeUp {
  0% { opacity: 0; transform: translateY(10px); }
  100% { opacity: 1; transform: translateY(0); }
}
@keyframes mpFloatOrb {
  0%, 100% { transform: translate3d(0, 0, 0) scale(1); }
  50% { transform: translate3d(10px, -8px, 0) scale(1.06); }
}
@keyframes mpFloatOrbReverse {
  0%, 100% { transform: translate3d(0, 0, 0) scale(1); }
  50% { transform: translate3d(-10px, 8px, 0) scale(1.05); }
}
@keyframes mpShimmerSweep {
  0% { transform: translateX(-100%); }
  100% { transform: translateX(100%); }
}
.mp-fade-up { animation: mpFadeUp 0.45s cubic-bezier(.16,1,.3,1) both; }
.mp-float-orb { animation: mpFloatOrb 9s ease-in-out infinite; }
.mp-float-orb-reverse { animation: mpFloatOrbReverse 11s ease-in-out infinite; }
.mp-shimmer-sweep { animation: mpShimmerSweep 6s ease-in-out infinite; }
@media (prefers-reduced-motion: reduce) {
  .mp-fade-up, .mp-float-orb, .mp-float-orb-reverse, .mp-shimmer-sweep { animation: none !important; }
}
</style>

<div class="space-y-4">
  <!-- Vibrant Animated Sky-Blue-Indigo Hero Header -->
  <div class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-sky-600 via-blue-600 to-indigo-700 nav-animated-gradient text-white shadow-lg shadow-blue-900/15 mp-fade-up">
    <div class="pointer-events-none absolute -top-12 -right-12 w-56 h-56 rounded-full bg-cyan-300/25 blur-3xl mp-float-orb" aria-hidden="true"></div>
    <div class="pointer-events-none absolute -bottom-14 -left-10 w-52 h-52 rounded-full bg-violet-400/25 blur-3xl mp-float-orb-reverse" aria-hidden="true"></div>
    <div class="pointer-events-none absolute inset-0 bg-gradient-to-r from-transparent via-white/10 to-transparent mp-shimmer-sweep" aria-hidden="true"></div>

    <div class="relative p-5 sm:px-6 sm:py-5 flex flex-col gap-4">
      <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3">
        <div class="flex items-start gap-3.5">
          <div class="w-11 h-11 rounded-xl bg-white/15 backdrop-blur-md border border-white/25 flex items-center justify-center shrink-0 shadow-sm">
            <i data-lucide="book-marked" class="w-6 h-6 text-amber-200"></i>
          </div>
          <div>
            <div class="flex flex-wrap items-center gap-2">
              <h2 class="text-xl sm:text-2xl font-extrabold tracking-tight text-white">Data Mata Pelajaran</h2>
              <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-white/15 border border-white/25 text-[11px] font-semibold text-sky-100">
                <i data-lucide="sparkles" class="w-3 h-3 text-amber-200"></i>
                Struktur Kurikulum
              </span>
            </div>
            <p class="text-xs sm:text-sm text-sky-50/90 mt-1">
              Kelola daftar mata pelajaran, standar KKTP, jam pelajaran mingguan, serta guru pengampu yang terhubung ke Penilaian Guru dan Raport-STS.
            </p>
          </div>
        </div>

        <div class="flex flex-wrap items-center gap-4 text-xs text-white/90 shrink-0">
          <div class="flex items-center gap-1.5">
            <i data-lucide="book-open" class="w-4 h-4 text-amber-200"></i>
            <span class="font-mono tabular-nums font-bold text-white"><?= $totalSubjects ?></span>
            <span class="text-sky-100">Mapel</span>
          </div>
          <div class="h-3.5 w-px bg-white/25"></div>
          <div class="flex items-center gap-1.5">
            <i data-lucide="clock" class="w-4 h-4 text-cyan-200"></i>
            <span class="font-mono tabular-nums font-bold text-white"><?= $totalWeeklyHours ?></span>
            <span class="text-sky-100">JP/Minggu</span>
          </div>
        </div>
      </div>

      <!-- Bottom: Summary & Tombol Fungsi di Bawah -->
      <div class="border-t border-white/20 pt-3.5 flex flex-wrap items-center justify-between gap-2.5">
        <div class="text-xs font-mono tabular-nums font-medium text-sky-50/95">
          Menampilkan <span id="mapel-hero-shown" class="font-bold text-white"><?= $totalSubjects ?></span> dari <span class="font-bold text-white"><?= $totalSubjects ?></span> mata pelajaran
        </div>

        <div class="flex flex-wrap items-center gap-2">
          <a href="index.php?menu=penilaian-input" class="inline-flex items-center gap-1.5 px-3.5 py-2 text-xs font-semibold text-emerald-950 bg-emerald-100 hover:bg-white border border-emerald-200/80 rounded-xl shadow-xs transition-all whitespace-nowrap shrink-0">
            <span>Ke Penilaian Guru</span>
            <i data-lucide="arrow-right" class="w-3.5 h-3.5 text-emerald-700"></i>
          </a>
          <?php if ($role === 'guru'): ?>
            <button type="button" onclick="openSubjectForm()" class="nav-cta-shimmer inline-flex items-center gap-1.5 px-4 py-2 text-xs font-bold text-white bg-gradient-to-r from-amber-500 via-orange-500 to-rose-500 hover:from-amber-400 hover:to-rose-500 rounded-xl shadow-md shadow-amber-900/25 transition-all whitespace-nowrap shrink-0 cursor-pointer">
              <i data-lucide="plus" class="w-4 h-4"></i>
              Tambah Mata Pelajaran
            </button>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <div class="h-1 w-full bg-gradient-to-r from-amber-400 via-rose-500 via-violet-500 to-emerald-400"></div>
  </div>

  <!-- Compact 4-Column KPI Strip -->
  <div class="grid grid-cols-2 xl:grid-cols-4 gap-2.5">
    <div class="bg-white border border-sky-200/80 rounded-xl px-3.5 py-2.5 shadow-xs flex items-center justify-between gap-2.5 hover:border-sky-300 transition-colors">
      <div class="min-w-0">
        <div class="text-[11px] font-semibold text-sky-700 truncate">Total Mapel</div>
        <div class="text-xl font-extrabold text-slate-900 font-mono tabular-nums leading-tight mt-0.5"><?= $totalSubjects ?></div>
        <div class="text-[11px] text-slate-500 truncate">Mata pelajaran aktif</div>
      </div>
      <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-sky-500 to-blue-600 text-white flex items-center justify-center shrink-0 shadow-xs">
        <i data-lucide="book-marked" class="w-4 h-4"></i>
      </div>
    </div>

    <div class="bg-white border border-indigo-200/80 rounded-xl px-3.5 py-2.5 shadow-xs flex items-center justify-between gap-2.5 hover:border-indigo-300 transition-colors">
      <div class="min-w-0">
        <div class="text-[11px] font-semibold text-indigo-700 truncate">Total Beban JP</div>
        <div class="text-xl font-extrabold text-slate-900 font-mono tabular-nums leading-tight mt-0.5"><?= $totalWeeklyHours ?> JP</div>
        <div class="text-[11px] text-slate-500 truncate">Alokasi per minggu</div>
      </div>
      <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-indigo-500 to-violet-600 text-white flex items-center justify-center shrink-0 shadow-xs">
        <i data-lucide="clock" class="w-4 h-4"></i>
      </div>
    </div>

    <div class="bg-white border border-emerald-200/80 rounded-xl px-3.5 py-2.5 shadow-xs flex flex-col justify-center gap-1.5 hover:border-emerald-300 transition-colors">
      <div class="flex items-center justify-between gap-2">
        <div class="min-w-0">
          <div class="text-[11px] font-semibold text-emerald-700 truncate">Rata-rata KKTP</div>
          <div class="flex items-baseline gap-1.5 mt-0.5">
            <span class="text-xl font-extrabold text-slate-900 font-mono tabular-nums leading-tight"><?= $avgKkm ?></span>
            <span class="text-[11px] font-mono font-bold text-emerald-700">/ 100</span>
          </div>
        </div>
        <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-emerald-500 to-teal-600 text-white flex items-center justify-center shrink-0 shadow-xs">
          <i data-lucide="award" class="w-4 h-4"></i>
        </div>
      </div>
      <div class="h-1.5 w-full bg-emerald-100 rounded-md overflow-hidden">
        <div class="h-full bg-gradient-to-r from-emerald-500 to-teal-500 transition-all duration-500" style="width: <?= min(100, $avgKkm) ?>%"></div>
      </div>
    </div>

    <div class="bg-white border border-rose-200/80 rounded-xl px-3.5 py-2.5 shadow-xs flex items-center justify-between gap-2.5 hover:border-rose-300 transition-colors">
      <div class="min-w-0">
        <div class="text-[11px] font-semibold text-rose-700 truncate">Guru Pengampu</div>
        <div class="text-xl font-extrabold text-slate-900 font-mono tabular-nums leading-tight mt-0.5"><?= $distinctTeachersCount ?></div>
        <div class="text-[11px] text-slate-500 truncate">Pengajar terdaftar</div>
      </div>
      <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-rose-500 to-amber-500 text-white flex items-center justify-center shrink-0 shadow-xs">
        <i data-lucide="users" class="w-4 h-4"></i>
      </div>
    </div>
  </div>

  <!-- Filter & Search Bar -->
  <div class="bg-white border border-sky-200/80 rounded-2xl overflow-hidden shadow-xs">
    <div class="h-1 w-full bg-gradient-to-r from-sky-500 via-blue-500 to-indigo-500"></div>
    <div class="p-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
      <div class="relative flex-1 max-w-md">
        <i data-lucide="search" class="w-4 h-4 text-sky-600 absolute left-3 top-1/2 -translate-y-1/2"></i>
        <input id="mapel-search" type="text" oninput="filterMapelTable()" placeholder="Cari kode, nama mapel, atau guru pengampu..." class="w-full pl-9 pr-8 py-2 text-sm border border-sky-200 rounded-xl bg-sky-50/25 focus:outline-none focus:ring-2 focus:ring-sky-500 focus:bg-white transition-colors">
        <button id="mapel-clear-search" type="button" onclick="clearMapelSearch()" aria-label="Hapus pencarian" class="hidden absolute right-2.5 top-1/2 -translate-y-1/2 p-0.5 text-slate-400 hover:text-slate-700 rounded-md cursor-pointer">
          <i data-lucide="x" class="w-3.5 h-3.5"></i>
        </button>
      </div>
      <div class="text-xs font-mono tabular-nums text-sky-900">
        Menampilkan <span id="mapel-shown-count" class="font-bold"><?= $totalSubjects ?></span> mata pelajaran
      </div>
    </div>
  </div>

  <!-- Inline Add / Edit Form -->
  <form id="subject-form" class="hidden bg-white border border-sky-200/90 rounded-2xl overflow-hidden shadow-md shadow-sky-900/5 mp-fade-up">
    <div class="h-1.5 w-full bg-gradient-to-r from-sky-500 via-blue-500 to-indigo-600"></div>
    <div class="p-5 sm:p-6 space-y-4">
      <div class="flex items-center justify-between border-b border-slate-100 pb-3">
        <div class="flex items-center gap-2.5">
          <span class="w-8 h-8 rounded-lg bg-gradient-to-br from-sky-500 to-indigo-600 text-white flex items-center justify-center shadow-xs">
            <i data-lucide="book-marked" class="w-4 h-4"></i>
          </span>
          <h3 id="subject-modal-title" class="text-base font-bold text-slate-900">Tambah Mata Pelajaran Baru</h3>
        </div>
        <button type="button" onclick="closeSubjectForm()" class="inline-flex items-center gap-1 px-2.5 py-1 text-xs font-semibold text-slate-600 hover:text-slate-900 hover:bg-slate-100 rounded-lg transition-colors cursor-pointer">
          <i data-lucide="x" class="w-3.5 h-3.5"></i>
          Tutup
        </button>
      </div>
      <input type="hidden" id="sub-id">
      <input type="hidden" id="sub-group" value="Umum">
      <input type="hidden" id="sub-status" value="Aktif">
      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-4">
        <div class="lg:col-span-3">
          <label class="block text-xs font-semibold text-slate-700 mb-1.5">Kode Mapel</label>
          <input id="sub-code" type="text" required placeholder="Contoh: FIS-06" class="w-full px-3 py-2 text-sm font-mono border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-sky-500">
        </div>
        <div class="lg:col-span-9">
          <label class="block text-xs font-semibold text-slate-700 mb-1.5">Nama Mata Pelajaran</label>
          <input id="sub-name" type="text" required placeholder="Contoh: Sejarah Indonesia" class="w-full px-3 py-2 text-sm border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-sky-500">
        </div>
      </div>
      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-4">
        <div class="lg:col-span-6">
          <label class="block text-xs font-semibold text-slate-700 mb-1.5">Guru Pengampu Utama</label>
          <input id="sub-teacher" type="text" placeholder="Nama lengkap &amp; gelar guru" class="w-full px-3 py-2 text-sm border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-sky-500">
        </div>
        <div class="lg:col-span-3">
          <label class="block text-xs font-semibold text-slate-700 mb-1.5">Standar KKTP / KKM</label>
          <input id="sub-kkm" type="number" min="0" max="100" required value="75" class="w-full px-3 py-2 text-sm font-mono tabular-nums border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-sky-500">
        </div>
        <div class="lg:col-span-3">
          <label class="block text-xs font-semibold text-slate-700 mb-1.5">Jam Pelajaran / Minggu</label>
          <input id="sub-jp" type="number" min="1" max="20" required value="3" class="w-full px-3 py-2 text-sm font-mono tabular-nums border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-sky-500">
        </div>
      </div>
      <div class="flex items-center justify-end gap-3 pt-2">
        <button type="button" onclick="closeSubjectForm()" class="px-4 py-2 text-sm font-medium text-slate-700 bg-slate-100 hover:bg-slate-200 rounded-xl transition-colors cursor-pointer">Batal</button>
        <button type="submit" id="sub-submit-btn" class="px-4 py-2 text-sm font-bold text-white bg-gradient-to-r from-sky-600 via-blue-600 to-indigo-600 hover:from-sky-700 hover:to-indigo-700 disabled:opacity-50 rounded-xl shadow-sm transition-all cursor-pointer">Simpan Mata Pelajaran</button>
      </div>
    </div>
  </form>

  <!-- Data Table -->
  <div class="bg-white border border-sky-200/80 rounded-2xl overflow-hidden shadow-sm">
    <div class="h-1 w-full bg-gradient-to-r from-sky-500 via-indigo-500 to-violet-500"></div>
    <div class="px-5 py-3 bg-gradient-to-r from-sky-50/70 via-white to-indigo-50/60 border-b border-sky-100 flex flex-wrap items-center justify-between gap-2">
      <div class="flex items-center gap-2 text-xs font-bold text-sky-950">
        <i data-lucide="book-open" class="w-4 h-4 text-sky-600"></i>
        <span>Daftar Mata Pelajaran Kurikulum</span>
      </div>
      <div class="text-xs font-mono tabular-nums text-sky-800">
        <span id="mapel-table-shown" class="font-bold"><?= $totalSubjects ?></span> mapel · <span class="font-bold"><?= $totalWeeklyHours ?></span> JP/minggu
      </div>
    </div>

    <div class="overflow-x-auto">
      <table class="w-full text-sm">
        <thead>
          <tr class="bg-gradient-to-r from-sky-600 via-blue-600 to-indigo-700 text-left text-xs font-bold text-white uppercase tracking-wider">
            <th class="py-3.5 px-5 w-28">Kode</th>
            <th class="py-3.5 px-4">Mata Pelajaran</th>
            <th class="py-3.5 px-4">Guru Pengampu</th>
            <th class="py-3.5 px-4 text-right">KKTP</th>
            <th class="py-3.5 px-4 text-right">JP / Minggu</th>
            <?php if ($role === 'guru'): ?><th class="py-3.5 px-5 text-right">Aksi</th><?php endif; ?>
          </tr>
        </thead>
        <tbody id="mapel-tbody" class="divide-y divide-slate-100">
          <?php foreach ($subjectItems as $idx => $sub):
            $subName = (string)($sub['name'] ?? '');
            $subCode = (string)($sub['code'] ?? '');
            $kkmVal = (int)($sub['kkm'] ?? 75);
            $initials = $getMpInitials($subName);
            $grad = $getMpGrad($subName . $subCode);
            $rowBg = $idx % 2 === 1 ? 'bg-slate-50/45' : 'bg-white';
            $blob = strtolower($subCode . ' ' . $subName . ' ' . ($sub['teacherName'] ?? ''));
          ?>
            <tr class="mapel-row hover:bg-sky-50/55 transition-colors <?= $rowBg ?>" data-search="<?= e($blob) ?>">
              <td class="py-3.5 px-5 whitespace-nowrap">
                <span class="inline-flex items-center px-2 py-0.5 rounded-lg bg-sky-50 border border-sky-200/80 font-mono tabular-nums text-xs font-bold text-sky-800"><?= e($sub['code']) ?></span>
              </td>
              <td class="py-3.5 px-4 whitespace-nowrap">
                <div class="flex items-center gap-2.5">
                  <div class="w-8 h-8 rounded-lg bg-gradient-to-br <?= $grad ?> text-white text-[11px] font-extrabold flex items-center justify-center shrink-0 shadow-xs"><?= e($initials) ?></div>
                  <span class="font-bold text-slate-900"><?= e($sub['name']) ?></span>
                </div>
              </td>
              <td class="py-3.5 px-4 text-slate-700">
                <span class="inline-flex items-center gap-1.5 text-xs font-medium text-slate-700">
                  <i data-lucide="user" class="w-3.5 h-3.5 text-sky-500 shrink-0"></i>
                  <span><?= e($sub['teacherName']) ?></span>
                </span>
              </td>
              <td class="py-3.5 px-4 text-right">
                <span class="inline-flex items-center px-2 py-0.5 rounded-md font-mono tabular-nums text-xs font-bold <?= $kkmVal >= 75 ? 'bg-emerald-50 text-emerald-700 border border-emerald-200/80' : 'bg-amber-50 text-amber-700 border border-amber-200/80' ?>"><?= $kkmVal ?></span>
              </td>
              <td class="py-3.5 px-4 text-right font-mono tabular-nums text-xs font-bold text-indigo-800 whitespace-nowrap"><?= (int)$sub['hoursPerWeek'] ?> JP</td>
              <?php if ($role === 'guru'): ?>
                <td class="py-3.5 px-5 text-right whitespace-nowrap">
                  <div class="inline-flex items-center justify-end gap-1">
                    <button type="button" onclick='openSubjectForm(<?= json_encode($sub, JSON_UNESCAPED_UNICODE | JSON_HEX_APOS | JSON_HEX_QUOT) ?>)' title="Edit Mata Pelajaran" class="p-1.5 text-sky-700 hover:text-sky-950 hover:bg-sky-100/70 rounded-lg transition-colors cursor-pointer">
                      <i data-lucide="edit-3" class="w-4 h-4"></i>
                    </button>
                    <?php if ($isAdmin): ?>
                      <button type="button" onclick="deleteSubject('<?= e($sub['id']) ?>', <?= htmlspecialchars(json_encode($subName, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8') ?>)" title="Hapus Mata Pelajaran" class="p-1.5 text-rose-600 hover:text-rose-800 hover:bg-rose-100/70 rounded-lg transition-colors cursor-pointer">
                        <i data-lucide="trash-2" class="w-4 h-4"></i>
                      </button>
                    <?php endif; ?>
                  </div>
                </td>
              <?php endif; ?>
            </tr>
          <?php endforeach; ?>
          <tr id="mapel-empty-row" class="<?= $totalSubjects > 0 ? 'hidden' : '' ?>">
            <td colspan="<?= $role === 'guru' ? 6 : 5 ?>" class="py-14 px-6 text-center">
              <div class="inline-flex flex-col items-center gap-2 max-w-sm">
                <div class="w-12 h-12 rounded-2xl bg-gradient-to-br from-sky-100 to-indigo-100 text-sky-700 flex items-center justify-center">
                  <i data-lucide="book-marked" class="w-6 h-6"></i>
                </div>
                <div class="text-sm font-bold text-slate-800">Belum ada mata pelajaran ditemukan</div>
                <div class="text-xs text-slate-500">Tambahkan mata pelajaran baru atau ubah kata kunci pencarian untuk melihat data.</div>
              </div>
            </td>
          </tr>
        </tbody>
      </table>
    </div>
  </div>
</div>

<script>
const MAPEL_COUNT = <?= count($subjectItems) ?>;

function filterMapelTable() {
  const searchEl = document.getElementById('mapel-search');
  const clearBtn = document.getElementById('mapel-clear-search');
  const q = (searchEl?.value || '').trim().toLowerCase();
  if (clearBtn) clearBtn.classList.toggle('hidden', q.length === 0);
  let visible = 0;
  document.querySelectorAll('#mapel-tbody .mapel-row').forEach((tr) => {
    const show = !q || (tr.dataset.search || '').includes(q);
    tr.classList.toggle('hidden', !show);
    if (show) visible++;
  });
  document.getElementById('mapel-empty-row').classList.toggle('hidden', visible > 0);
  const heroShown = document.getElementById('mapel-hero-shown');
  if (heroShown) heroShown.textContent = String(visible);
  const shownCnt = document.getElementById('mapel-shown-count');
  if (shownCnt) shownCnt.textContent = String(visible);
  const tblShown = document.getElementById('mapel-table-shown');
  if (tblShown) tblShown.textContent = String(visible);
}

function clearMapelSearch() {
  const searchEl = document.getElementById('mapel-search');
  if (searchEl) searchEl.value = '';
  filterMapelTable();
}

function openSubjectForm(item = null) {
  const form = document.getElementById('subject-form');
  document.getElementById('subject-modal-title').textContent = item ? 'Ubah Mata Pelajaran' : 'Tambah Mata Pelajaran Baru';
  document.getElementById('sub-submit-btn').textContent = item ? 'Simpan Perubahan' : 'Simpan Mata Pelajaran';
  document.getElementById('sub-id').value = item ? item.id : '';
  document.getElementById('sub-code').value = item ? item.code : ('MP-' + String(MAPEL_COUNT + 1).padStart(2, '0'));
  document.getElementById('sub-name').value = item ? item.name : '';
  document.getElementById('sub-group').value = item ? (item.group || 'Umum') : 'Umum';
  document.getElementById('sub-status').value = item ? (item.status || 'Aktif') : 'Aktif';
  document.getElementById('sub-kkm').value = item ? item.kkm : 75;
  document.getElementById('sub-jp').value = item ? item.hoursPerWeek : 3;
  document.getElementById('sub-teacher').value = item ? item.teacherName : '';
  form.classList.remove('hidden');
  form.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
}

function closeSubjectForm() {
  document.getElementById('subject-form').classList.add('hidden');
}

document.getElementById('subject-form').addEventListener('submit', async (ev) => {
  ev.preventDefault();
  const id = document.getElementById('sub-id').value;
  try {
    await SKSD.post(id ? 'subjects_update' : 'subjects_create', {
      id,
      code: document.getElementById('sub-code').value.trim() || ('MP-' + String(MAPEL_COUNT + 1).padStart(2, '0')),
      name: document.getElementById('sub-name').value.trim(),
      group: document.getElementById('sub-group').value || 'Umum',
      kkm: Math.max(0, Math.min(100, Number(document.getElementById('sub-kkm').value) || 75)),
      hoursPerWeek: Math.max(1, Math.min(20, Number(document.getElementById('sub-jp').value) || 2)),
      teacherName: document.getElementById('sub-teacher').value.trim() || 'Guru Mata Pelajaran',
      status: document.getElementById('sub-status').value || 'Aktif',
    });
    SKSD.toast(id ? 'Mata pelajaran diperbarui.' : 'Mata pelajaran berhasil disimpan.', 'success');
    window.location.reload();
  } catch (err) {
    SKSD.toast(err.message || 'Gagal menyimpan mata pelajaran.', 'error');
  }
});

function deleteSubject(id, name) {
  SKSD.confirmModal({
    title: 'Hapus Mata Pelajaran',
    message: `Hapus mata pelajaran "${name}"?`,
    confirmText: 'Hapus',
    danger: true,
    onConfirm: async () => {
      await SKSD.post('subjects_delete', { id });
      SKSD.toast('Mata pelajaran dipindahkan ke arsip penghapusan.', 'success');
      window.location.reload();
    },
  });
}
</script>
