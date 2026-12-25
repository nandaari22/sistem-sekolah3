<?php
declare(strict_types=1);

$classes = $state['classes'];
$students = $state['students'];
$curhatList = $state['curhat'];
$categories = ['Akademik', 'Pertemanan', 'Keluarga', 'Motivasi', 'Lainnya'];
$moods = ['Berharap', 'Bingung', 'Lelah', 'Cemas', 'Sedih'];

$categoryMeta = [
    'Akademik' => [
        'subtitle' => 'Belajar, nilai & tugas',
        'icon' => 'book-open',
        'idleBg' => 'bg-sky-50/70 hover:bg-sky-50 border-sky-200/80 hover:border-sky-300 text-sky-900',
        'idleIcon' => 'bg-sky-100 text-sky-700',
        'activeBg' => 'bg-gradient-to-br from-sky-500 to-blue-600 text-white border-transparent shadow-md',
        'bar' => 'from-sky-500 via-blue-500 to-indigo-500',
        'tint' => 'from-sky-50/90 via-white to-blue-50/60',
        'accent' => 'text-sky-700',
    ],
    'Pertemanan' => [
        'subtitle' => 'Teman, kelompok & sosial',
        'icon' => 'users',
        'idleBg' => 'bg-emerald-50/70 hover:bg-emerald-50 border-emerald-200/80 hover:border-emerald-300 text-emerald-900',
        'idleIcon' => 'bg-emerald-100 text-emerald-700',
        'activeBg' => 'bg-gradient-to-br from-emerald-500 to-teal-600 text-white border-transparent shadow-md',
        'bar' => 'from-emerald-500 via-teal-500 to-cyan-500',
        'tint' => 'from-emerald-50/90 via-white to-teal-50/60',
        'accent' => 'text-emerald-700',
    ],
    'Keluarga' => [
        'subtitle' => 'Suasana di rumah',
        'icon' => 'home',
        'idleBg' => 'bg-amber-50/70 hover:bg-amber-50 border-amber-200/80 hover:border-amber-300 text-amber-900',
        'idleIcon' => 'bg-amber-100 text-amber-700',
        'activeBg' => 'bg-gradient-to-br from-amber-500 to-orange-500 text-white border-transparent shadow-md',
        'bar' => 'from-amber-400 via-orange-500 to-rose-400',
        'tint' => 'from-amber-50/90 via-white to-orange-50/60',
        'accent' => 'text-amber-700',
    ],
    'Motivasi' => [
        'subtitle' => 'Semangat & masa depan',
        'icon' => 'wand-2',
        'idleBg' => 'bg-indigo-50/70 hover:bg-indigo-50 border-indigo-200/80 hover:border-indigo-300 text-indigo-900',
        'idleIcon' => 'bg-indigo-100 text-indigo-700',
        'activeBg' => 'bg-gradient-to-br from-indigo-500 to-violet-600 text-white border-transparent shadow-md',
        'bar' => 'from-indigo-500 via-violet-500 to-fuchsia-500',
        'tint' => 'from-indigo-50/90 via-white to-violet-50/60',
        'accent' => 'text-indigo-700',
    ],
    'Lainnya' => [
        'subtitle' => 'Hal lain yang ingin dibagi',
        'icon' => 'message-square-heart',
        'idleBg' => 'bg-rose-50/70 hover:bg-rose-50 border-rose-200/80 hover:border-rose-300 text-rose-900',
        'idleIcon' => 'bg-rose-100 text-rose-700',
        'activeBg' => 'bg-gradient-to-br from-rose-500 to-pink-600 text-white border-transparent shadow-md',
        'bar' => 'from-rose-500 via-pink-500 to-orange-400',
        'tint' => 'from-rose-50/90 via-white to-pink-50/60',
        'accent' => 'text-rose-700',
    ],
];

$moodMeta = [
    'Berharap' => [
        'icon' => 'sun',
        'message' => 'Senang sekali mendengar kamu punya harapan. Ceritakan apa yang ingin kamu capai.',
        'idle' => 'bg-emerald-50/70 hover:bg-emerald-50 border-emerald-200/80 text-emerald-900',
        'active' => 'bg-gradient-to-r from-emerald-500 to-teal-500 text-white border-transparent shadow-sm',
        'note' => 'bg-emerald-50/90 border-emerald-200/70 text-emerald-800',
    ],
    'Bingung' => [
        'icon' => 'help-circle',
        'message' => 'Wajar kok merasa bingung. Menuliskannya perlahan sering membantu pikiran lebih jernih.',
        'idle' => 'bg-indigo-50/70 hover:bg-indigo-50 border-indigo-200/80 text-indigo-900',
        'active' => 'bg-gradient-to-r from-indigo-500 to-blue-600 text-white border-transparent shadow-sm',
        'note' => 'bg-indigo-50/90 border-indigo-200/70 text-indigo-800',
    ],
    'Lelah' => [
        'icon' => 'coffee',
        'message' => 'Terima kasih sudah bertahan sejauh ini. Istirahat sebentar dan ceritakan bebanmu di sini.',
        'idle' => 'bg-amber-50/70 hover:bg-amber-50 border-amber-200/80 text-amber-900',
        'active' => 'bg-gradient-to-r from-amber-500 to-orange-500 text-white border-transparent shadow-sm',
        'note' => 'bg-amber-50/90 border-amber-200/70 text-amber-800',
    ],
    'Cemas' => [
        'icon' => 'cloud-rain',
        'message' => 'Tarik napas pelan. Kamu tidak sendirian menghadapi rasa khawatir yang sedang dirasakan.',
        'idle' => 'bg-orange-50/70 hover:bg-orange-50 border-orange-200/80 text-orange-900',
        'active' => 'bg-gradient-to-r from-orange-500 to-rose-500 text-white border-transparent shadow-sm',
        'note' => 'bg-orange-50/90 border-orange-200/70 text-orange-800',
    ],
    'Sedih' => [
        'icon' => 'heart-handshake',
        'message' => 'Tidak apa-apa merasa sedih. Ruang ini aman dan setiap ceritamu akan disimak dengan hangat.',
        'idle' => 'bg-rose-50/70 hover:bg-rose-50 border-rose-200/80 text-rose-900',
        'active' => 'bg-gradient-to-r from-rose-500 to-pink-600 text-white border-transparent shadow-sm',
        'note' => 'bg-rose-50/90 border-rose-200/70 text-rose-800',
    ],
];

$promptStarters = [
    'Akhir-akhir ini aku merasa...',
    'Aku kesulitan saat belajar pelajaran...',
    'Aku ingin bercerita tentang kejadian di kelas...',
    'Aku butuh saran supaya bisa...',
];

$waitingCount = count(array_filter($curhatList, static fn (array $c): bool => ($c['status'] ?? '') === 'Menunggu'));
$repliedCount = count(array_filter($curhatList, static fn (array $c): bool => ($c['status'] ?? '') === 'Ditanggapi'));
$doneCount = count(array_filter($curhatList, static fn (array $c): bool => ($c['status'] ?? '') === 'Selesai'));

$classMap = [];
foreach ($classes as $c) {
    $classMap[$c['id']] = $c['name'];
}
$gradeLevels = array_values(array_unique(array_map(
    static fn (array $c): string => trim((string)($c['gradeLevel'] ?? '')) ?: 'Lainnya',
    $classes
)));
$gradeRank = static function (string $lvl): int {
    $u = strtoupper($lvl);
    if (preg_match('/\b(XII|XI|X|IX|VIII|VII|VI|V|IV|III|II|I)\b/', $u, $m)) {
        $map = ['I'=>1,'II'=>2,'III'=>3,'IV'=>4,'V'=>5,'VI'=>6,'VII'=>7,'VIII'=>8,'IX'=>9,'X'=>10,'XI'=>11,'XII'=>12];
        return $map[$m[1]] ?? 99;
    }
    if (preg_match('/\d+/', $u, $m)) {
        return (int)$m[0];
    }
    return 999;
};
usort($gradeLevels, static fn (string $a, string $b): int => ($gradeRank($a) <=> $gradeRank($b)) ?: strcmp($a, $b));

$defaultClassId = (string)($user['classId'] ?? '');
$defaultGradeLevel = '';
if ($defaultClassId !== '') {
    foreach ($classes as $c) {
        if (($c['id'] ?? '') === $defaultClassId) {
            $defaultGradeLevel = trim((string)($c['gradeLevel'] ?? '')) ?: 'Lainnya';
            break;
        }
    }
    if ($defaultGradeLevel === '') {
        $defaultClassId = '';
    }
}
$initialClassesForGrade = $defaultGradeLevel === ''
    ? []
    : array_values(array_filter($classes, static fn (array $c): bool => (trim((string)($c['gradeLevel'] ?? '')) ?: 'Lainnya') === $defaultGradeLevel));
$defaultStudentName = !empty($user['studentId']) ? ($user['name'] ?? '') : '';
$isLockClass = !empty($isLoginSelectionLocked) && $defaultClassId !== '';
$isLockStudentIdentity = !empty($isLoginSelectionLocked) && trim((string)$defaultStudentName) !== '';
$initialClassLabel = $defaultClassId !== '' ? ($classMap[$defaultClassId] ?? 'Belum dipilih') : 'Belum dipilih';
?>
<div class="space-y-4">
  <?php if ($curhatSection === 'tulis'): ?>
    <!-- SECTION 1: TULIS CURHAT BARU (NEW COLORFUL STUDIO DESIGN) -->
    <!-- Vibrant Split Hero Banner -->
    <div class="rounded-2xl border border-slate-200/80 bg-white overflow-hidden shadow-sm">
      <div class="h-1 w-full bg-gradient-to-r from-rose-500 via-amber-400 via-emerald-400 via-sky-500 to-indigo-500"></div>
      <div class="grid grid-cols-1 lg:grid-cols-12 items-stretch">
        <div class="lg:col-span-7 p-4 sm:p-5 bg-gradient-to-br from-rose-50/90 via-amber-50/50 to-sky-50/70 flex flex-col justify-between gap-3">
          <div class="space-y-1.5">
            <div class="text-[11px] font-semibold text-rose-700">
              Ruang Aman Siswa · Wali Kelas &amp; Konselor BK
            </div>
            <h2 class="text-xl sm:text-2xl font-extrabold tracking-tight text-slate-900 leading-tight" style="text-wrap: balance;">
              Ruang Curhat — Tulis Curhat Baru
            </h2>
            <p class="text-xs sm:text-sm text-slate-600 leading-relaxed max-w-xl">
              Punya cerita soal pelajaran, pertemanan, keluarga, atau sekadar ingin meluapkan perasaan? Sampaikan secara terbuka maupun anonim — setiap pesan disimak dengan hangat dan dijaga kerahasiaannya.
            </p>
          </div>

          <div class="flex flex-wrap items-center justify-between gap-2.5 pt-2.5 border-t border-rose-200/60">
            <div class="flex flex-wrap items-center gap-x-2.5 gap-y-1 text-xs font-medium text-slate-600">
              <span class="inline-flex items-center gap-1">
                <i data-lucide="shield-check" class="w-3.5 h-3.5 text-emerald-600 shrink-0"></i>
                Anonim Terjamin
              </span>
              <span aria-hidden="true" class="text-slate-300">·</span>
              <span class="inline-flex items-center gap-1">
                <i data-lucide="heart-handshake" class="w-3.5 h-3.5 text-rose-600 shrink-0"></i>
                Respon Suportif
              </span>
              <span aria-hidden="true" class="text-slate-300">·</span>
              <span class="inline-flex items-center gap-1">
                <i data-lucide="lock" class="w-3.5 h-3.5 text-indigo-600 shrink-0"></i>
                Privasi Terjaga
              </span>
            </div>

            <a href="index.php?menu=curhat-daftar" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-rose-800 bg-white hover:bg-rose-50 border border-rose-200/90 rounded-lg shadow-xs transition-colors whitespace-nowrap shrink-0">
              Buka Daftar Ruang Curhat
              <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
            </a>
          </div>
        </div>

        <div class="lg:col-span-5 relative min-h-[150px] lg:min-h-[168px] bg-gradient-to-br from-rose-200 via-amber-100 to-sky-200 overflow-hidden">
          <img
            src="assets/images/ruang_curhat_banner_1797869705973.jpg"
            alt="Ilustrasi sudut ruang curhat siswa yang hangat dan penuh warna"
            referrerpolicy="no-referrer"
            onerror="this.style.display='none';var fb=document.getElementById('curhat-banner-fallback');if(fb){fb.classList.remove('hidden');fb.classList.add('flex');}"
            class="w-full h-full object-cover object-center"
          >
          <div id="curhat-banner-fallback" class="hidden w-full h-full flex-col items-center justify-center p-4 text-center bg-gradient-to-br from-rose-200/90 via-amber-100 to-teal-100">
            <div class="w-11 h-11 rounded-xl bg-white/80 text-rose-600 flex items-center justify-center shadow-sm mb-2">
              <i data-lucide="message-square-heart" class="w-5 h-5"></i>
            </div>
            <p class="text-xs font-semibold text-slate-800">Ruang Aman Bercerita</p>
          </div>
          <div class="absolute inset-0 bg-gradient-to-t from-slate-900/70 via-slate-900/15 to-transparent pointer-events-none"></div>
          <div class="absolute bottom-3 left-4 right-4 text-white pointer-events-none">
            <p class="text-xs sm:text-sm font-semibold leading-snug">Ceritamu berarti dan selalu didengar tanpa dihakimi.</p>
          </div>
        </div>
      </div>
    </div>

    <!-- Success Alert -->
    <div id="curhat-success" class="hidden rounded-xl border border-emerald-200 bg-gradient-to-r from-emerald-50 via-teal-50/70 to-amber-50/60 p-3.5 flex flex-wrap items-center justify-between gap-3 shadow-xs">
      <div class="flex items-start gap-2.5">
        <div class="p-2 rounded-lg bg-emerald-600 text-white shrink-0 shadow-xs">
          <i data-lucide="check-circle-2" class="w-4 h-4"></i>
        </div>
        <div>
          <h3 class="text-xs sm:text-sm font-bold text-emerald-900">Pesan Curhat Berhasil Terkirim</h3>
          <p id="curhat-success-text" class="text-xs text-emerald-800 mt-0.5 leading-relaxed"></p>
        </div>
      </div>
      <a href="index.php?menu=curhat-daftar" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-white bg-emerald-600 hover:bg-emerald-700 rounded-lg transition-colors whitespace-nowrap shrink-0">
        Lihat Daftar Curhat
        <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
      </a>
    </div>

    <!-- Main 2-Column Interactive Studio -->
    <div class="grid grid-cols-1 lg:grid-cols-12 items-start gap-4">
      <!-- Left Column: Colorful Interactive Form -->
      <form id="curhat-form" class="lg:col-span-8 bg-white border border-slate-200/80 rounded-2xl overflow-hidden shadow-sm">
        <div id="cur-form-topbar" class="h-1 w-full bg-gradient-to-r from-sky-500 via-blue-500 to-indigo-500"></div>

        <div class="p-4 sm:p-5 space-y-5">
          <!-- Step 01: Identitas & Asal Kelas -->
          <section class="space-y-3">
            <div class="pb-2 border-b border-slate-100">
              <h3 class="text-sm font-bold text-slate-900">01. Identitas &amp; Asal Kelas</h3>
              <p class="text-xs text-slate-500 mt-0.5">Pilih kelas asalmu dan tentukan apakah ingin tampil anonim atau menyertakan nama.</p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
              <div>
                <div class="flex items-center justify-between gap-2 mb-1">
                  <label for="cur-grade-level" class="block text-xs font-semibold text-slate-700">Kelas Tingkat</label>
                  <?php if ($isLockClass): ?>
                    <span class="inline-flex items-center gap-1 text-[11px] font-semibold text-amber-800">
                      <i data-lucide="lock" class="w-3 h-3"></i> Terkunci
                    </span>
                  <?php endif; ?>
                </div>
                <select id="cur-grade-level" onchange="onCurhatGradeChange()" <?= $isLockClass ? 'disabled' : '' ?> class="w-full px-3 py-2 text-sm border border-slate-300 rounded-xl bg-white disabled:bg-slate-100 disabled:text-slate-600 disabled:cursor-not-allowed focus:outline-none focus:ring-2 focus:ring-indigo-500">
                  <?php if (!$isLockClass): ?>
                    <option value="">-- Pilih Kelas Tingkat --</option>
                  <?php endif; ?>
                  <?php foreach ($gradeLevels as $gl): ?>
                    <option value="<?= e($gl) ?>" <?= $defaultGradeLevel === $gl ? 'selected' : '' ?>><?= e($gl) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>

              <div>
                <div class="flex items-center justify-between gap-2 mb-1">
                  <label for="cur-class" class="block text-xs font-semibold text-slate-700">Pilih Kelas</label>
                  <?php if ($isLockClass): ?>
                    <span class="inline-flex items-center gap-1 text-[11px] font-semibold text-amber-800">
                      <i data-lucide="lock" class="w-3 h-3"></i> Terkunci
                    </span>
                  <?php endif; ?>
                </div>
                <select id="cur-class" onchange="refreshCurhatStudentDatalist(); updateCurhatPreview();" <?= ($defaultGradeLevel === '' || $isLockClass) ? 'disabled' : '' ?> class="w-full px-3 py-2 text-sm border border-slate-300 rounded-xl bg-white disabled:bg-slate-100 disabled:text-slate-600 disabled:cursor-not-allowed focus:outline-none focus:ring-2 focus:ring-indigo-500">
                  <?php if ($defaultGradeLevel === ''): ?>
                    <option value="">-- Pilih Kelas Tingkat Dulu --</option>
                  <?php else: ?>
                    <?php if (!$isLockClass): ?>
                      <option value="">-- Pilih Kelas --</option>
                    <?php endif; ?>
                    <?php foreach ($initialClassesForGrade as $c): ?>
                      <option value="<?= e($c['id']) ?>" <?= $defaultClassId === $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
                    <?php endforeach; ?>
                  <?php endif; ?>
                </select>
              </div>
            </div>

            <!-- Interactive Privacy Selector Cards -->
            <div class="space-y-1.5">
              <span class="block text-xs font-semibold text-slate-700">Privasi Pengirim</span>
              <input type="hidden" id="cur-anon" value="1">
              <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                <button type="button" id="cur-anon-yes" onclick="setCurhatAnon(true)" class="text-left p-3 rounded-xl border transition-all duration-150 flex items-start gap-2.5 cursor-pointer bg-gradient-to-br from-rose-500 to-pink-600 text-white border-transparent shadow-sm">
                  <span id="cur-anon-yes-icon" class="p-1.5 rounded-lg shrink-0 bg-white/20 text-white">
                    <i data-lucide="eye-off" class="w-4 h-4"></i>
                  </span>
                  <span class="min-w-0">
                    <span class="block text-xs sm:text-sm font-bold leading-snug">Kirim Anonim</span>
                    <span id="cur-anon-yes-sub" class="block text-[11px] mt-0.5 leading-snug text-rose-50">Nama kamu disembunyikan sebagai Siswa Anonim.</span>
                  </span>
                </button>

                <button type="button" id="cur-anon-no" onclick="setCurhatAnon(false)" class="text-left p-3 rounded-xl border transition-all duration-150 flex items-start gap-2.5 cursor-pointer bg-teal-50/50 border-teal-200/80 text-slate-800 hover:bg-teal-50">
                  <span id="cur-anon-no-icon" class="p-1.5 rounded-lg shrink-0 bg-teal-100 text-teal-700">
                    <i data-lucide="user-check" class="w-4 h-4"></i>
                  </span>
                  <span class="min-w-0">
                    <span class="block text-xs sm:text-sm font-bold leading-snug">Tampilkan Nama</span>
                    <span id="cur-anon-no-sub" class="block text-[11px] mt-0.5 leading-snug text-slate-600">Wali kelas dapat menyapa secara personal.</span>
                  </span>
                </button>
              </div>
            </div>

            <div id="cur-name-wrap" class="hidden pt-0.5">
              <div class="flex items-center justify-between gap-2 sm:max-w-md mb-1">
                <label for="cur-name" class="block text-xs font-semibold text-slate-700">Nama Siswa</label>
                <?php if ($isLockStudentIdentity): ?>
                  <span class="inline-flex items-center gap-1 text-[11px] font-semibold text-amber-800">
                    <i data-lucide="lock" class="w-3 h-3"></i> Terkunci
                  </span>
                <?php endif; ?>
              </div>
              <input id="cur-name" type="text" list="curhat-student-options" value="<?= e($defaultStudentName) ?>" oninput="updateCurhatPreview()" <?= $isLockStudentIdentity ? 'readonly disabled' : '' ?> placeholder="Ketik atau pilih nama kamu..." class="w-full sm:max-w-md px-3 py-2 text-sm border border-teal-300 rounded-xl bg-teal-50/30 disabled:bg-slate-100 disabled:border-slate-300 disabled:text-slate-600 disabled:cursor-not-allowed focus:outline-none focus:ring-2 focus:ring-teal-500">
              <datalist id="curhat-student-options"></datalist>
            </div>
          </section>

          <!-- Step 02: Pilih Topik Cerita (5 Colorful Cards) -->
          <section class="space-y-2.5">
            <div class="pb-2 border-b border-slate-100">
              <h3 class="text-sm font-bold text-slate-900">02. Pilih Topik Cerita</h3>
              <p class="text-xs text-slate-500 mt-0.5">Pilih topik yang paling sesuai dengan hal yang sedang kamu pikirkan.</p>
            </div>
            <input type="hidden" id="cur-cat" value="Akademik">
            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-2">
              <?php foreach ($categories as $cat):
                $meta = $categoryMeta[$cat];
                $isActive = $cat === 'Akademik';
              ?>
                <button
                  type="button"
                  data-cat="<?= e($cat) ?>"
                  onclick="setCurhatCategory('<?= e($cat) ?>')"
                  aria-pressed="<?= $isActive ? 'true' : 'false' ?>"
                  class="cur-cat-btn text-left p-2.5 rounded-xl border transition-all duration-150 flex flex-col gap-2 cursor-pointer <?= $isActive ? $meta['activeBg'] : $meta['idleBg'] ?>"
                >
                  <span class="cur-cat-icon w-7 h-7 rounded-lg flex items-center justify-center shrink-0 <?= $isActive ? 'bg-white/20 text-white' : $meta['idleIcon'] ?>">
                    <i data-lucide="<?= e($meta['icon']) ?>" class="w-3.5 h-3.5"></i>
                  </span>
                  <span class="min-w-0">
                    <span class="block text-xs font-bold leading-tight whitespace-nowrap truncate"><?= e($cat) ?></span>
                    <span class="cur-cat-sub block text-[10px] leading-snug mt-0.5 <?= $isActive ? 'text-white/85' : 'text-slate-600' ?>"><?= e($meta['subtitle']) ?></span>
                  </span>
                </button>
              <?php endforeach; ?>
            </div>
          </section>

          <!-- Step 03: Perasaan Hari Ini -->
          <section class="space-y-2.5">
            <div class="pb-2 border-b border-slate-100">
              <h3 class="text-sm font-bold text-slate-900">03. Bagaimana Perasaanmu Hari Ini?</h3>
              <p class="text-xs text-slate-500 mt-0.5">Tidak ada perasaan yang salah. Pilih yang paling menggambarkan hatimu sekarang.</p>
            </div>
            <input type="hidden" id="cur-mood" value="Berharap">
            <div class="flex flex-wrap gap-1.5">
              <?php foreach ($moods as $m):
                $mm = $moodMeta[$m];
                $isActive = $m === 'Berharap';
              ?>
                <button
                  type="button"
                  data-mood="<?= e($m) ?>"
                  onclick="setCurhatMood('<?= e($m) ?>')"
                  aria-pressed="<?= $isActive ? 'true' : 'false' ?>"
                  class="cur-mood-btn inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border text-xs font-semibold transition-all duration-150 whitespace-nowrap shrink-0 cursor-pointer <?= $isActive ? $mm['active'] : $mm['idle'] ?>"
                >
                  <i data-lucide="<?= e($mm['icon']) ?>" class="w-3.5 h-3.5 shrink-0"></i>
                  <span><?= e($m) ?></span>
                </button>
              <?php endforeach; ?>
            </div>
            <div id="cur-mood-note" class="rounded-xl border px-3 py-2 text-xs leading-relaxed flex items-center gap-2 <?= $moodMeta['Berharap']['note'] ?>">
              <i id="cur-mood-note-icon" data-lucide="sun" class="w-3.5 h-3.5 shrink-0"></i>
              <span id="cur-mood-note-text"><?= e($moodMeta['Berharap']['message']) ?></span>
            </div>
          </section>

          <!-- Step 04: Cerita atau Keluh Kesah -->
          <section class="space-y-2.5">
            <div class="flex flex-wrap items-baseline justify-between gap-2 pb-2 border-b border-slate-100">
              <div>
                <h3 class="text-sm font-bold text-slate-900">04. Cerita atau Keluh Kesah</h3>
                <p class="text-xs text-slate-500 mt-0.5">Tulis sebebas dan senyaman mungkin. Gunakan kalimat pemantik jika perlu.</p>
              </div>
              <span id="cur-char-count" class="text-xs font-mono tabular-nums text-slate-500">0 karakter</span>
            </div>

            <div class="flex flex-wrap gap-1.5">
              <?php foreach ($promptStarters as $starter): ?>
                <button
                  type="button"
                  onclick="appendCurhatStarter(<?= e(json_encode($starter)) ?>)"
                  class="px-2.5 py-1 text-[11px] font-medium text-slate-700 bg-slate-100 hover:bg-indigo-50 hover:text-indigo-800 rounded-md transition-colors whitespace-nowrap cursor-pointer"
                >
                  + <?= e($starter) ?>
                </button>
              <?php endforeach; ?>
            </div>

            <textarea
              id="cur-msg"
              rows="4"
              required
              oninput="updateCurhatPreview()"
              placeholder="Ceritakan apa yang sedang kamu alami atau rasakan di kelas maupun di rumah..."
              class="w-full px-3 py-2.5 text-sm leading-relaxed border border-slate-300 rounded-xl bg-slate-50/40 focus:bg-white focus:outline-none focus:ring-2 focus:ring-sky-500"
            ></textarea>

            <div class="pt-1 flex flex-wrap items-center justify-between gap-3">
              <p class="text-xs text-slate-500 flex items-center gap-1.5">
                <i data-lucide="lock" class="w-3.5 h-3.5 text-slate-400 shrink-0"></i>
                Hanya dapat dibaca oleh wali kelas dan konselor BK.
              </p>
              <button type="submit" id="cur-submit-btn" class="inline-flex items-center justify-center gap-2 px-5 py-2 text-sm font-bold text-white bg-gradient-to-r from-sky-500 via-blue-500 to-indigo-500 hover:opacity-95 disabled:opacity-45 rounded-xl shadow-sm transition-all whitespace-nowrap cursor-pointer">
                <i data-lucide="send" class="w-4 h-4"></i>
                Kirim ke Ruang Curhat
              </button>
            </div>
          </section>
        </div>
      </form>

      <!-- Right Column: Live Preview & Supportive Tips -->
      <aside class="lg:col-span-4 space-y-3.5 lg:sticky lg:top-4">
        <!-- Live Preview Card -->
        <div class="bg-white border border-slate-200/80 rounded-2xl overflow-hidden shadow-sm">
          <div id="cur-prev-bar" class="h-1 w-full bg-gradient-to-r from-sky-500 via-blue-500 to-indigo-500"></div>
          <div id="cur-prev-tint" class="p-4 space-y-2.5 bg-gradient-to-br from-sky-50/90 via-white to-blue-50/60">
            <div class="flex items-center justify-between gap-2">
              <h3 class="text-xs sm:text-sm font-bold text-slate-900">Pratinjau Kartu Curhat</h3>
              <span id="cur-prev-live" class="text-[11px] font-semibold text-sky-700">Langsung</span>
            </div>

            <div class="bg-white/95 rounded-xl p-3 space-y-2 border border-slate-200/60">
              <div class="flex items-start justify-between gap-2">
                <div class="min-w-0">
                  <div class="text-[11px] text-slate-500">
                    <span id="cur-prev-cat" class="font-semibold text-sky-700">Akademik</span>
                    · <span id="cur-prev-mood">Berharap</span>
                    · <span id="cur-prev-class"><?= e($initialClassLabel) ?></span>
                  </div>
                  <div id="cur-prev-sender" class="text-sm font-bold text-slate-900 mt-0.5 truncate">Siswa Anonim</div>
                </div>
                <span id="cur-prev-icon-wrap" class="w-8 h-8 rounded-lg bg-gradient-to-br from-sky-500 via-blue-500 to-indigo-500 text-white flex items-center justify-center shrink-0">
                  <i id="cur-prev-icon" data-lucide="book-open" class="w-3.5 h-3.5"></i>
                </span>
              </div>

              <p id="cur-prev-msg" class="text-xs text-slate-700 leading-relaxed whitespace-pre-line break-words min-h-[52px]">Tulisan ceritamu akan tampil di sini sebelum kamu kirim. Kamu bebas memilih nama atau tetap anonim.</p>

              <div class="pt-2 border-t border-slate-100 text-[11px] font-medium text-amber-700">
                Status setelah kirim: Menunggu Tanggapan
              </div>
            </div>
          </div>
        </div>

        <!-- Tips Bercerita -->
        <div class="bg-gradient-to-br from-indigo-50/80 via-white to-violet-50/60 border border-indigo-200/70 rounded-2xl p-4 space-y-2.5 shadow-sm">
          <div class="flex items-center gap-2">
            <span class="p-1.5 rounded-lg bg-indigo-600 text-white shrink-0">
              <i data-lucide="sparkles" class="w-3.5 h-3.5"></i>
            </span>
            <h3 class="text-xs sm:text-sm font-bold text-slate-900">Tips Bercerita Nyaman</h3>
          </div>
          <ol class="space-y-2 text-xs text-slate-700 leading-snug">
            <li class="flex items-start gap-2">
              <span class="font-mono font-bold text-indigo-700 tabular-nums shrink-0">01.</span>
              <span>Ceritakan sesuai yang kamu rasakan, tidak harus rapi atau panjang.</span>
            </li>
            <li class="flex items-start gap-2">
              <span class="font-mono font-bold text-rose-600 tabular-nums shrink-0">02.</span>
              <span>Pilih mode Anonim kapan pun kamu belum siap menyebutkan identitas diri.</span>
            </li>
            <li class="flex items-start gap-2">
              <span class="font-mono font-bold text-emerald-700 tabular-nums shrink-0">03.</span>
              <span>Setelah dikirim, pantau balasannya secara berkala di Daftar Ruang Curhat.</span>
            </li>
          </ol>
        </div>

        <!-- Live Summary Strip -->
        <div class="grid grid-cols-3 gap-2">
          <div class="bg-amber-50/90 border border-amber-200/80 rounded-xl p-2.5 text-center">
            <div class="text-base font-extrabold text-amber-900 font-mono tabular-nums"><?= $waitingCount ?></div>
            <div class="text-[11px] font-semibold text-amber-800">Menunggu</div>
          </div>
          <div class="bg-sky-50/90 border border-sky-200/80 rounded-xl p-2.5 text-center">
            <div class="text-base font-extrabold text-sky-900 font-mono tabular-nums"><?= $repliedCount ?></div>
            <div class="text-[11px] font-semibold text-sky-800">Ditanggapi</div>
          </div>
          <div class="bg-emerald-50/90 border border-emerald-200/80 rounded-xl p-2.5 text-center">
            <div class="text-base font-extrabold text-emerald-900 font-mono tabular-nums"><?= $doneCount ?></div>
            <div class="text-[11px] font-semibold text-emerald-800">Selesai</div>
          </div>
        </div>
      </aside>
    </div>
  <?php else: ?>
    <!-- SECTION 2: DAFTAR RUANG CURHAT -->
    <div class="bg-gradient-to-r from-rose-50/90 via-white to-pink-50/80 border border-rose-200/70 rounded-2xl p-5 sm:px-6 flex flex-col gap-4 shadow-xs">
      <div class="flex flex-wrap items-start justify-between gap-3 border-b border-rose-200/60 pb-4">
        <div>
          <h2 class="text-xl font-bold text-slate-900">Ruang Curhat — Daftar Ruang Curhat</h2>
          <p class="text-sm text-slate-600 mt-1">
            Daftar pesan curhat siswa beserta status pemantauan, pencarian kelas, dan tanggapan dari wali kelas atau konselor BK.
          </p>
        </div>

        <a href="index.php?menu=curhat-tulis" class="inline-flex items-center gap-1.5 px-4 py-2 text-xs font-semibold text-white bg-gradient-to-r from-rose-600 to-pink-600 hover:from-rose-700 hover:to-pink-700 rounded-xl shadow-xs transition-colors whitespace-nowrap shrink-0">
          + Tulis Curhat Baru
        </a>
      </div>

      <div class="inline-flex flex-wrap items-center gap-1 p-1 bg-rose-100/70 rounded-xl self-start">
        <button type="button" data-status="ALL" onclick="setCurhatStatus('ALL')" class="cur-st-btn px-3 py-1.5 text-xs font-semibold rounded-lg transition-colors whitespace-nowrap shrink-0 cursor-pointer bg-gradient-to-r from-rose-600 to-pink-600 text-white shadow-xs">
          Semua (<?= count($curhatList) ?>)
        </button>
        <button type="button" data-status="Menunggu" onclick="setCurhatStatus('Menunggu')" class="cur-st-btn px-3 py-1.5 text-xs font-semibold rounded-lg transition-colors whitespace-nowrap shrink-0 cursor-pointer text-rose-900 hover:bg-white/70">
          Menunggu
        </button>
        <button type="button" data-status="Ditanggapi" onclick="setCurhatStatus('Ditanggapi')" class="cur-st-btn px-3 py-1.5 text-xs font-semibold rounded-lg transition-colors whitespace-nowrap shrink-0 cursor-pointer text-rose-900 hover:bg-white/70">
          Ditanggapi
        </button>
        <button type="button" data-status="Selesai" onclick="setCurhatStatus('Selesai')" class="cur-st-btn px-3 py-1.5 text-xs font-semibold rounded-lg transition-colors whitespace-nowrap shrink-0 cursor-pointer text-rose-900 hover:bg-white/70">
          Selesai
        </button>
      </div>
    </div>

    <div class="space-y-6">
      <!-- 3-Column Summary Strip -->
      <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="bg-gradient-to-br from-amber-50/90 via-white to-orange-50/50 border border-amber-200/80 rounded-2xl overflow-hidden shadow-xs">
          <div class="h-1.5 w-full bg-gradient-to-r from-amber-500 to-orange-500"></div>
          <div class="px-5 py-4">
            <div class="text-xs font-semibold text-amber-800">Menunggu Tanggapan</div>
            <div class="text-2xl font-bold text-slate-900 font-mono tabular-nums mt-1"><?= $waitingCount ?></div>
          </div>
        </div>
        <div class="bg-gradient-to-br from-sky-50/90 via-white to-blue-50/50 border border-sky-200/80 rounded-2xl overflow-hidden shadow-xs">
          <div class="h-1.5 w-full bg-gradient-to-r from-sky-500 to-blue-500"></div>
          <div class="px-5 py-4">
            <div class="text-xs font-semibold text-sky-800">Sudah Ditanggapi</div>
            <div class="text-2xl font-bold text-slate-900 font-mono tabular-nums mt-1"><?= $repliedCount ?></div>
          </div>
        </div>
        <div class="bg-gradient-to-br from-emerald-50/90 via-white to-teal-50/50 border border-emerald-200/80 rounded-2xl overflow-hidden shadow-xs">
          <div class="h-1.5 w-full bg-gradient-to-r from-emerald-500 to-teal-500"></div>
          <div class="px-5 py-4">
            <div class="text-xs font-semibold text-emerald-800">Selesai</div>
            <div class="text-2xl font-bold text-slate-900 font-mono tabular-nums mt-1"><?= $doneCount ?></div>
          </div>
        </div>
      </div>

      <div class="space-y-4">
        <!-- Filter & Pencarian -->
        <div class="bg-white border border-rose-100 rounded-2xl p-4 sm:px-5 flex flex-col gap-3 shadow-xs">
          <div class="flex flex-wrap items-center justify-between gap-3 border-b border-rose-100 pb-3">
            <div>
              <h3 class="text-base font-semibold text-slate-900">Daftar Ruang Curhat</h3>
              <p class="text-xs text-slate-500 mt-0.5">Menampilkan <span id="cur-shown-count"><?= count($curhatList) ?></span> pesan curhat siswa</p>
            </div>
            <?php if ($isAdmin && count($curhatList) > 0): ?>
              <button type="button" id="cur-delete-all-btn" onclick="deleteAllCurhat()" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-rose-700 bg-rose-50 hover:bg-rose-100 border border-rose-200 rounded-xl shadow-xs transition-colors whitespace-nowrap shrink-0 cursor-pointer">
                <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                Hapus Semua (<?= count($curhatList) ?>)
              </button>
            <?php endif; ?>
          </div>
          <div class="flex flex-wrap items-center gap-3">
            <div class="inline-flex items-center gap-1.5">
              <select id="cur-filter-cls" onchange="filterCurhatList()" <?= $isLockClass ? 'disabled' : '' ?> class="px-3 py-1.5 text-xs font-medium border border-slate-300 rounded-lg bg-white text-slate-700 disabled:bg-slate-100 disabled:text-slate-600 disabled:cursor-not-allowed focus:outline-none focus:ring-2 focus:ring-rose-500">
                <?php if ($isLockClass): ?>
                  <option value="<?= e($defaultClassId) ?>" selected><?= e($classMap[$defaultClassId] ?? 'Kelas') ?></option>
                <?php else: ?>
                  <option value="ALL" <?= $defaultClassId === '' ? 'selected' : '' ?>>Semua Kelas</option>
                  <?php foreach ($classes as $c): ?><option value="<?= e($c['id']) ?>" <?= $defaultClassId === $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?>
                <?php endif; ?>
              </select>
              <?php if ($isLockClass): ?>
                <span class="inline-flex items-center gap-1 text-[11px] font-semibold text-amber-800">
                  <i data-lucide="lock" class="w-3 h-3"></i> Terkunci
                </span>
              <?php endif; ?>
            </div>
            <div class="relative w-full sm:w-64">
              <i data-lucide="search" class="w-3.5 h-3.5 text-rose-500 absolute left-3 top-1/2 -translate-y-1/2"></i>
              <input id="cur-filter-search" type="text" oninput="filterCurhatList()" placeholder="Cari topik atau isi curhat..." class="w-full pl-8 pr-3 py-1.5 text-xs border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-rose-500">
            </div>
          </div>
        </div>

        <!-- Cards -->
        <div id="cur-list" class="space-y-4">
          <?php foreach ($curhatList as $c):
            $clsName = $classMap[$c['classId'] ?? ''] ?? 'Kelas';
            $st = $c['status'] ?? 'Menunggu';
            $topBar = $st === 'Menunggu' ? 'from-amber-400 to-orange-500' : ($st === 'Ditanggapi' ? 'from-sky-500 to-blue-600' : 'from-emerald-500 to-teal-500');
            $stColor = $st === 'Menunggu' ? 'text-amber-700' : ($st === 'Ditanggapi' ? 'text-blue-700' : 'text-emerald-700');
            $stLabel = $st === 'Menunggu' ? 'Menunggu Tanggapan' : ($st === 'Ditanggapi' ? 'Sudah Ditanggapi' : 'Selesai');
            $searchBlob = strtolower(($c['message'] ?? '') . ' ' . ($c['studentName'] ?? '') . ' ' . ($c['category'] ?? ''));
          ?>
            <article class="cur-card bg-white border border-slate-200/90 rounded-2xl overflow-hidden shadow-xs" data-status="<?= e($st) ?>" data-class-id="<?= e($c['classId'] ?? '') ?>" data-search="<?= e($searchBlob) ?>">
              <div class="h-1 w-full bg-gradient-to-r <?= $topBar ?>"></div>
              <div class="p-6 space-y-4">
                <div class="flex flex-wrap items-start justify-between gap-2">
                  <div>
                    <div class="text-xs text-slate-500">
                      <span class="font-semibold text-rose-700"><?= e($c['category']) ?></span> ·
                      Perasaan: <?= e($c['mood']) ?> · <?= e($clsName) ?> · <?= e($c['createdAt']) ?>
                    </div>
                    <h4 class="text-base font-bold text-slate-900 mt-1">
                      <?= !empty($c['isAnonymous']) ? 'Siswa Anonim' : e($c['studentName']) ?>
                    </h4>
                  </div>

                  <div class="flex items-center gap-2 shrink-0">
                    <span class="text-xs font-semibold <?= $stColor ?>"><?= $stLabel ?></span>
                    <?php if ($isAdmin): ?>
                      <button type="button" onclick="deleteCurhat('<?= e($c['id']) ?>')" title="Hapus curhat" class="p-1.5 text-rose-600 hover:bg-rose-50 rounded-md transition-colors cursor-pointer">
                        <i data-lucide="trash-2" class="w-4 h-4"></i>
                      </button>
                    <?php endif; ?>
                  </div>
                </div>

                <p class="text-sm text-slate-800 leading-relaxed whitespace-pre-line"><?= e($c['message']) ?></p>

                <?php if (!empty($c['teacherReply'])): ?>
                  <div id="cur-reply-display-<?= e($c['id']) ?>" class="bg-gradient-to-br from-indigo-50/70 to-sky-50/50 border border-indigo-100 rounded-xl p-4 space-y-1">
                    <div class="text-xs font-semibold text-indigo-800">
                      Tanggapan Wali Kelas / Konselor<?= !empty($c['repliedAt']) ? ' · ' . e($c['repliedAt']) : '' ?>
                    </div>
                    <p class="text-sm text-slate-700 leading-relaxed whitespace-pre-line"><?= e($c['teacherReply']) ?></p>
                  </div>
                <?php endif; ?>

                <?php if ($role === 'guru'): ?>
                  <div class="border-t border-slate-100 pt-3">
                    <div id="cur-reply-bar-<?= e($c['id']) ?>" class="flex flex-wrap items-center justify-end gap-2">
                      <button type="button" onclick="toggleCurhatReply('<?= e($c['id']) ?>', true)" class="px-3.5 py-1.5 text-xs font-semibold text-indigo-700 bg-indigo-50 hover:bg-indigo-100 rounded-lg transition-colors cursor-pointer">
                        <?= !empty($c['teacherReply']) ? 'Ubah Tanggapan' : 'Tulis Tanggapan' ?>
                      </button>
                      <?php if ($st !== 'Selesai'): ?>
                        <button type="button" onclick="sendCurhatReply('<?= e($c['id']) ?>', 'Selesai', <?= json_encode($c['teacherReply'] ?? '') ?>)" class="px-3.5 py-1.5 text-xs font-semibold text-emerald-800 bg-emerald-50 hover:bg-emerald-100 border border-emerald-200 rounded-lg transition-colors cursor-pointer">
                          Tandai Selesai
                        </button>
                      <?php endif; ?>
                    </div>

                    <div id="cur-reply-editor-<?= e($c['id']) ?>" class="hidden space-y-3 pt-1">
                      <label class="block text-xs font-semibold text-slate-700">Tanggapan Guru / Konselor BK</label>
                      <textarea id="cur-reply-text-<?= e($c['id']) ?>" rows="3" placeholder="Tulis respons yang suportif, solutif, dan menjaga kerahasiaan siswa..." class="w-full px-3 py-2 text-sm border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-600"><?= e($c['teacherReply'] ?? '') ?></textarea>
                      <div class="flex flex-wrap items-center justify-end gap-2">
                        <button type="button" onclick="toggleCurhatReply('<?= e($c['id']) ?>', false)" class="px-3.5 py-1.5 text-xs font-medium text-slate-700 bg-slate-100 hover:bg-slate-200 rounded-lg cursor-pointer">Batal</button>
                        <button type="button" onclick="sendCurhatReply('<?= e($c['id']) ?>', 'Ditanggapi')" class="px-3.5 py-1.5 text-xs font-semibold text-white bg-gradient-to-r from-indigo-600 to-blue-600 hover:from-indigo-700 hover:to-blue-700 rounded-lg transition-colors cursor-pointer">Kirim Tanggapan</button>
                        <button type="button" onclick="sendCurhatReply('<?= e($c['id']) ?>', 'Selesai')" class="px-3.5 py-1.5 text-xs font-semibold text-emerald-800 bg-emerald-50 hover:bg-emerald-100 border border-emerald-200 rounded-lg transition-colors cursor-pointer">Kirim &amp; Selesai</button>
                      </div>
                    </div>
                  </div>
                <?php endif; ?>
              </div>
            </article>
          <?php endforeach; ?>

          <div id="cur-empty-box" class="<?= count($curhatList) > 0 ? 'hidden ' : '' ?>bg-white border border-slate-200 rounded-2xl p-12 text-center text-sm text-slate-500">
            Belum ada pesan curhat yang sesuai dengan filter.
          </div>
        </div>
      </div>
    </div>
  <?php endif; ?>
</div>

<script>
const CUR_CLASSES = <?= json_encode(array_map(static fn (array $c): array => [
    'id' => (string)($c['id'] ?? ''),
    'name' => (string)($c['name'] ?? ''),
    'gradeLevel' => trim((string)($c['gradeLevel'] ?? '')) ?: 'Lainnya',
], $classes), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_INVALID_UTF8_SUBSTITUTE) ?: '[]' ?>;
const CUR_STUDENTS = <?= json_encode($students, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_INVALID_UTF8_SUBSTITUTE) ?: '[]' ?>;
const CUR_LOCK_CLASS = <?= $isLockClass ? 'true' : 'false' ?>;
const CUR_CAT_THEMES = <?= json_encode($categoryMeta, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_INVALID_UTF8_SUBSTITUTE) ?: '{}' ?>;
const CUR_MOOD_THEMES = <?= json_encode($moodMeta, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_INVALID_UTF8_SUBSTITUTE) ?: '{}' ?>;
const CUR_TOTAL_COUNT = <?= (int)count($curhatList) ?>;
let curStatusFilter = 'ALL';

function onCurhatGradeChange() {
  if (CUR_LOCK_CLASS) return;
  const gradeEl = document.getElementById('cur-grade-level');
  const clsEl = document.getElementById('cur-class');
  if (!gradeEl || !clsEl) return;
  const grade = gradeEl.value;
  clsEl.innerHTML = '';

  if (!grade) {
    clsEl.disabled = true;
    const opt = document.createElement('option');
    opt.value = '';
    opt.textContent = '-- Pilih Kelas Tingkat Dulu --';
    clsEl.appendChild(opt);
    refreshCurhatStudentDatalist();
    updateCurhatPreview();
    return;
  }

  const list = grade === 'ALL' ? CUR_CLASSES : CUR_CLASSES.filter((c) => c.gradeLevel === grade);
  if (list.length === 0) {
    clsEl.disabled = true;
    const opt = document.createElement('option');
    opt.value = '';
    opt.textContent = 'Belum ada kelas';
    clsEl.appendChild(opt);
  } else {
    clsEl.disabled = false;
    const defOpt = document.createElement('option');
    defOpt.value = '';
    defOpt.textContent = '-- Pilih Kelas --';
    clsEl.appendChild(defOpt);
    list.forEach((c) => {
      const opt = document.createElement('option');
      opt.value = c.id;
      opt.textContent = c.name;
      clsEl.appendChild(opt);
    });
  }
  refreshCurhatStudentDatalist();
  updateCurhatPreview();
}

function refreshCurhatStudentDatalist() {
  const dl = document.getElementById('curhat-student-options');
  const clsSel = document.getElementById('cur-class');
  if (!dl || !clsSel) return;
  const cid = clsSel.value;
  dl.innerHTML = cid
    ? CUR_STUDENTS
        .filter((s) => s.classId === cid && s.status === 'Aktif')
        .map((s) => `<option value="${String(s.name).replace(/"/g, '&quot;')}"></option>`)
        .join('')
    : '';
}
refreshCurhatStudentDatalist();

function setCurhatAnon(anon) {
  const anonEl = document.getElementById('cur-anon');
  if (anonEl) anonEl.value = anon ? '1' : '0';
  document.getElementById('cur-name-wrap')?.classList.toggle('hidden', anon);

  const yesBtn = document.getElementById('cur-anon-yes');
  const noBtn = document.getElementById('cur-anon-no');
  const yesIcon = document.getElementById('cur-anon-yes-icon');
  const noIcon = document.getElementById('cur-anon-no-icon');
  const yesSub = document.getElementById('cur-anon-yes-sub');
  const noSub = document.getElementById('cur-anon-no-sub');

  if (yesBtn && noBtn) {
    yesBtn.className = 'text-left p-3 rounded-xl border transition-all duration-150 flex items-start gap-2.5 cursor-pointer ' +
      (anon
        ? 'bg-gradient-to-br from-rose-500 to-pink-600 text-white border-transparent shadow-sm'
        : 'bg-rose-50/50 border-rose-200/80 text-slate-800 hover:bg-rose-50');
    noBtn.className = 'text-left p-3 rounded-xl border transition-all duration-150 flex items-start gap-2.5 cursor-pointer ' +
      (!anon
        ? 'bg-gradient-to-br from-teal-500 to-emerald-600 text-white border-transparent shadow-sm'
        : 'bg-teal-50/50 border-teal-200/80 text-slate-800 hover:bg-teal-50');
  }
  if (yesIcon) yesIcon.className = 'p-1.5 rounded-lg shrink-0 ' + (anon ? 'bg-white/20 text-white' : 'bg-rose-100 text-rose-700');
  if (noIcon) noIcon.className = 'p-1.5 rounded-lg shrink-0 ' + (!anon ? 'bg-white/20 text-white' : 'bg-teal-100 text-teal-700');
  if (yesSub) yesSub.className = 'block text-[11px] mt-0.5 leading-snug ' + (anon ? 'text-rose-50' : 'text-slate-600');
  if (noSub) noSub.className = 'block text-[11px] mt-0.5 leading-snug ' + (!anon ? 'text-teal-50' : 'text-slate-600');
  updateCurhatPreview();
}

function setCurhatCategory(cat) {
  const input = document.getElementById('cur-cat');
  if (!input || !CUR_CAT_THEMES[cat]) return;
  input.value = cat;
  const activeMeta = CUR_CAT_THEMES[cat];

  document.querySelectorAll('.cur-cat-btn').forEach((btn) => {
    const key = btn.dataset.cat;
    const meta = CUR_CAT_THEMES[key];
    if (!meta) return;
    const isAct = key === cat;
    btn.setAttribute('aria-pressed', isAct ? 'true' : 'false');
    btn.className = 'cur-cat-btn text-left p-2.5 rounded-xl border transition-all duration-150 flex flex-col gap-2 cursor-pointer ' +
      (isAct ? meta.activeBg : meta.idleBg);
    const iconBox = btn.querySelector('.cur-cat-icon');
    const subBox = btn.querySelector('.cur-cat-sub');
    if (iconBox) iconBox.className = 'cur-cat-icon w-7 h-7 rounded-lg flex items-center justify-center shrink-0 ' + (isAct ? 'bg-white/20 text-white' : meta.idleIcon);
    if (subBox) subBox.className = 'cur-cat-sub block text-[10px] leading-snug mt-0.5 ' + (isAct ? 'text-white/85' : 'text-slate-600');
  });

  const topBar = document.getElementById('cur-form-topbar');
  if (topBar) topBar.className = 'h-1 w-full bg-gradient-to-r ' + activeMeta.bar;
  const submitBtn = document.getElementById('cur-submit-btn');
  if (submitBtn) submitBtn.className = 'inline-flex items-center justify-center gap-2 px-5 py-2 text-sm font-bold text-white bg-gradient-to-r ' + activeMeta.bar + ' hover:opacity-95 disabled:opacity-45 rounded-xl shadow-sm transition-all whitespace-nowrap cursor-pointer';
  const prevBar = document.getElementById('cur-prev-bar');
  if (prevBar) prevBar.className = 'h-1 w-full bg-gradient-to-r ' + activeMeta.bar;
  const prevTint = document.getElementById('cur-prev-tint');
  if (prevTint) prevTint.className = 'p-4 space-y-2.5 bg-gradient-to-br ' + activeMeta.tint;
  const prevLive = document.getElementById('cur-prev-live');
  if (prevLive) prevLive.className = 'text-[11px] font-semibold ' + activeMeta.accent;
  const prevCat = document.getElementById('cur-prev-cat');
  if (prevCat) {
    prevCat.className = 'font-semibold ' + activeMeta.accent;
    prevCat.textContent = cat;
  }
  const prevIconWrap = document.getElementById('cur-prev-icon-wrap');
  if (prevIconWrap) {
    prevIconWrap.className = 'w-8 h-8 rounded-lg bg-gradient-to-br ' + activeMeta.bar + ' text-white flex items-center justify-center shrink-0';
    prevIconWrap.innerHTML = `<i data-lucide="${activeMeta.icon}" class="w-3.5 h-3.5"></i>`;
  }
  if (window.lucide && typeof window.lucide.createIcons === 'function') {
    window.lucide.createIcons();
  }
  updateCurhatPreview();
}

function setCurhatMood(mood) {
  const input = document.getElementById('cur-mood');
  if (!input || !CUR_MOOD_THEMES[mood]) return;
  input.value = mood;
  const activeMeta = CUR_MOOD_THEMES[mood];

  document.querySelectorAll('.cur-mood-btn').forEach((btn) => {
    const key = btn.dataset.mood;
    const meta = CUR_MOOD_THEMES[key];
    if (!meta) return;
    const isAct = key === mood;
    btn.setAttribute('aria-pressed', isAct ? 'true' : 'false');
    btn.className = 'cur-mood-btn inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border text-xs font-semibold transition-all duration-150 whitespace-nowrap shrink-0 cursor-pointer ' +
      (isAct ? meta.active : meta.idle);
  });

  const note = document.getElementById('cur-mood-note');
  if (note) {
    note.className = 'rounded-xl border px-3 py-2 text-xs leading-relaxed flex items-center gap-2 ' + activeMeta.note;
    note.innerHTML = `<i data-lucide="${activeMeta.icon}" class="w-3.5 h-3.5 shrink-0"></i><span>${activeMeta.message}</span>`;
    if (window.lucide && typeof window.lucide.createIcons === 'function') {
      window.lucide.createIcons();
    }
  }
  updateCurhatPreview();
}

function appendCurhatStarter(starter) {
  const ta = document.getElementById('cur-msg');
  if (!ta) return;
  const current = ta.value.trim();
  ta.value = current ? `${current}\n${starter} ` : `${starter} `;
  ta.focus();
  updateCurhatPreview();
}

function updateCurhatPreview() {
  const isAnon = (document.getElementById('cur-anon')?.value || '1') === '1';
  const nameVal = document.getElementById('cur-name')?.value.trim() || '';
  const clsSel = document.getElementById('cur-class');
  const clsObj = clsSel ? CUR_CLASSES.find((c) => c.id === clsSel.value) : null;
  const catVal = document.getElementById('cur-cat')?.value || 'Akademik';
  const moodVal = document.getElementById('cur-mood')?.value || 'Berharap';
  const msgVal = document.getElementById('cur-msg')?.value || '';

  const cntEl = document.getElementById('cur-char-count');
  if (cntEl) cntEl.textContent = `${msgVal.length} karakter`;
  const prevCat = document.getElementById('cur-prev-cat');
  if (prevCat) prevCat.textContent = catVal;
  const prevMood = document.getElementById('cur-prev-mood');
  if (prevMood) prevMood.textContent = moodVal;
  const prevClass = document.getElementById('cur-prev-class');
  if (prevClass) prevClass.textContent = clsObj ? clsObj.name : 'Belum dipilih';
  const prevSender = document.getElementById('cur-prev-sender');
  if (prevSender) prevSender.textContent = isAnon ? 'Siswa Anonim' : (nameVal || 'Nama Siswa');
  const prevMsg = document.getElementById('cur-prev-msg');
  if (prevMsg) {
    prevMsg.textContent = msgVal.trim()
      ? msgVal
      : 'Tulisan ceritamu akan tampil di sini sebelum kamu kirim. Kamu bebas memilih nama atau tetap anonim.';
  }
}

document.getElementById('curhat-form')?.addEventListener('submit', async (ev) => {
  ev.preventDefault();
  const isAnon = document.getElementById('cur-anon').value === '1';
  const nameVal = document.getElementById('cur-name')?.value.trim() || '';
  const classVal = document.getElementById('cur-class')?.value || '';
  const msgVal = document.getElementById('cur-msg').value.trim();
  if (!classVal) {
    SKSD.toast('Silakan pilih kelas tingkat dan kelas terlebih dahulu.', 'warning');
    return;
  }
  if (!msgVal) return;
  const btn = document.getElementById('cur-submit-btn');
  btn.disabled = true;
  try {
    await SKSD.post('curhat_create', {
      studentName: isAnon ? 'Siswa Anonim' : (nameVal || 'Siswa'),
      isAnonymous: isAnon,
      classId: classVal,
      category: document.getElementById('cur-cat').value,
      mood: document.getElementById('cur-mood').value,
      message: msgVal,
    });
    document.getElementById('cur-msg').value = '';
    updateCurhatPreview();
    const suc = document.getElementById('curhat-success');
    const sucText = document.getElementById('curhat-success-text');
    if (sucText) sucText.textContent = 'Ceritamu berhasil dikirim ke ruang aman wali kelas & konselor. Terima kasih sudah berani bercerita.';
    if (suc) suc.classList.remove('hidden');
    SKSD.toast('Curhat berhasil dikirim.', 'success');
    suc?.scrollIntoView({ behavior: 'smooth', block: 'center' });
  } catch (err) {
    SKSD.toast(err.message || 'Gagal mengirim curhat.', 'error');
  } finally {
    btn.disabled = false;
  }
});

function setCurhatStatus(st) {
  curStatusFilter = st;
  document.querySelectorAll('.cur-st-btn').forEach((btn) => {
    const active = btn.dataset.status === st;
    btn.className = 'cur-st-btn px-3 py-1.5 text-xs font-semibold rounded-lg transition-colors whitespace-nowrap shrink-0 cursor-pointer ' +
      (active ? 'bg-gradient-to-r from-rose-600 to-pink-600 text-white shadow-xs' : 'text-rose-900 hover:bg-white/70');
  });
  filterCurhatList();
}

function filterCurhatList() {
  const cls = document.getElementById('cur-filter-cls')?.value || 'ALL';
  const q = (document.getElementById('cur-filter-search')?.value || '').trim().toLowerCase();
  let visible = 0;
  document.querySelectorAll('#cur-list .cur-card').forEach((el) => {
    const okSt = curStatusFilter === 'ALL' || el.dataset.status === curStatusFilter;
    const okCls = cls === 'ALL' || el.dataset.classId === cls;
    const okQ = !q || (el.dataset.search || '').includes(q);
    const show = okSt && okCls && okQ;
    el.classList.toggle('hidden', !show);
    if (show) visible++;
  });
  const cntEl = document.getElementById('cur-shown-count');
  if (cntEl) cntEl.textContent = String(visible);
  const emptyEl = document.getElementById('cur-empty-box');
  if (emptyEl) emptyEl.classList.toggle('hidden', visible > 0);
}

function toggleCurhatReply(id, open) {
  document.getElementById('cur-reply-bar-' + id)?.classList.toggle('hidden', open);
  document.getElementById('cur-reply-display-' + id)?.classList.toggle('hidden', open);
  document.getElementById('cur-reply-editor-' + id)?.classList.toggle('hidden', !open);
}

async function sendCurhatReply(id, status, fallbackReply = null) {
  const ta = document.getElementById('cur-reply-text-' + id);
  const text = fallbackReply !== null ? fallbackReply : (ta ? ta.value : '');
  try {
    await SKSD.post('curhat_reply', { id, teacherReply: text, status });
    SKSD.toast('Tanggapan berhasil disimpan.', 'success');
    window.location.reload();
  } catch (err) {
    SKSD.toast(err.message || 'Gagal menyimpan tanggapan.', 'error');
  }
}

function deleteCurhat(id) {
  SKSD.confirmModal({
    title: 'Hapus Pesan Curhat',
    message: 'Hapus pesan curhat ini? Data yang dihapus dapat dipulihkan dari menu Backup & Restore.',
    confirmText: 'Hapus',
    danger: true,
    onConfirm: async () => {
      await SKSD.post('curhat_delete', { id });
      SKSD.toast('Pesan curhat dipindahkan ke arsip penghapusan.', 'success');
      window.location.reload();
    },
  });
}

function deleteAllCurhat() {
  const total = CUR_TOTAL_COUNT;
  if (total <= 0) return;
  SKSD.confirmModal({
    title: 'Hapus Semua Pesan Ruang Curhat',
    messageHtml:
      `<div class="space-y-2">` +
      `<div class="inline-flex items-center px-2.5 py-1 rounded-lg bg-rose-50 border border-rose-200 text-rose-700 font-semibold text-xs">${total} pesan ruang curhat</div>` +
      `<p>Semua pesan curhat siswa akan dihapus dan dipindahkan ke arsip penghapusan (Backup &amp; Restore). Lanjutkan?</p>` +
      `</div>`,
    confirmText: 'Hapus Semua',
    danger: true,
    onConfirm: async () => {
      const res = await SKSD.post('curhat_delete_all', {});
      const deletedCount = Number(res && typeof res.deletedCount === 'number' ? res.deletedCount : total);
      SKSD.toast(
        deletedCount > 0
          ? `${deletedCount} pesan ruang curhat dipindahkan ke arsip penghapusan.`
          : 'Semua pesan ruang curhat berhasil dibersihkan.',
        'success'
      );
      window.location.reload();
    },
  });
}

if (document.getElementById('cur-filter-cls')) {
  filterCurhatList();
}
if (document.getElementById('curhat-form')) {
  updateCurhatPreview();
}
</script>
