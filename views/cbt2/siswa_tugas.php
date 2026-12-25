<?php
declare(strict_types=1);

/**
 * Modul: Tugas Siswa
 * File: views/cbt2/siswa_tugas.php
 */

$subjectThemes = [
    ['bar' => 'from-violet-500 via-purple-500 to-fuchsia-600', 'icon' => 'from-violet-600 to-fuchsia-600', 'border' => 'border-violet-200/90 hover:border-violet-300', 'text' => 'text-violet-700', 'soft' => 'bg-violet-50/60'],
    ['bar' => 'from-amber-500 via-orange-500 to-rose-500', 'icon' => 'from-amber-500 to-orange-600', 'border' => 'border-amber-200/90 hover:border-amber-300', 'text' => 'text-amber-700', 'soft' => 'bg-amber-50/60'],
    ['bar' => 'from-cyan-500 via-sky-500 to-indigo-600', 'icon' => 'from-cyan-600 to-blue-600', 'border' => 'border-sky-200/90 hover:border-sky-300', 'text' => 'text-sky-700', 'soft' => 'bg-sky-50/60'],
    ['bar' => 'from-emerald-500 via-teal-500 to-cyan-600', 'icon' => 'from-emerald-600 to-teal-600', 'border' => 'border-emerald-200/90 hover:border-emerald-300', 'text' => 'text-emerald-700', 'soft' => 'bg-emerald-50/60'],
    ['bar' => 'from-rose-500 via-pink-500 to-fuchsia-600', 'icon' => 'from-rose-500 to-pink-600', 'border' => 'border-rose-200/90 hover:border-rose-300', 'text' => 'text-rose-700', 'soft' => 'bg-rose-50/60'],
    ['bar' => 'from-indigo-500 via-blue-600 to-cyan-500', 'icon' => 'from-indigo-600 to-blue-600', 'border' => 'border-indigo-200/90 hover:border-indigo-300', 'text' => 'text-indigo-700', 'soft' => 'bg-indigo-50/60'],
];

$siswaId = $cbt2CurrentSiswa !== null ? (int)($cbt2CurrentSiswa['id_siswa'] ?? 0) : 0;
$kelasIdInt = (int)$cbt2CurrentKelasId;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $siswaId > 0) {
    $action = (string)($_POST['cbt2_action'] ?? '');
    if ($action === 'submit_tugas') {
        $idMateri = (int)($_POST['id_materi'] ?? 0);
        $logKey = trim((string)($_POST['log_key'] ?? ('materi-' . $idMateri)));
        $idMapel = (int)($_POST['id_mapel'] ?? 0);
        $judul = trim((string)($_POST['judul_materi'] ?? 'Tugas'));
        $jawaban = trim((string)($_POST['jawaban_text'] ?? ''));
        if ($jawaban === '') {
            $jawaban = 'Sudah dikerjakan dan dikumpulkan.';
        }
        $nowTs = date('Y-m-d H:i:s');
        $logs = is_array($cbt2Db['log_materi'] ?? null) ? $cbt2Db['log_materi'] : [];
        $found = false;
        foreach ($logs as &$lg) {
            if ((int)($lg['id_siswa'] ?? 0) === $siswaId && (string)($lg['id_materi'] ?? '') === $logKey) {
                $lg['text'] = $jawaban;
                $lg['finish_time'] = $nowTs;
                $found = true;
                break;
            }
        }
        unset($lg);
        if (!$found) {
            $logs[] = [
                'id_log' => 'log-' . $siswaId . '-' . time(),
                'log_time' => $nowTs,
                'id_siswa' => $siswaId,
                'jam_ke' => 1,
                'id_materi' => $logKey,
                'id_mapel' => $idMapel,
                'log_type' => 2,
                'log_desc' => 'Mengumpulkan tugas ' . $judul,
                'text' => $jawaban,
                'file' => [],
                'nilai' => '',
                'catatan' => '',
                'address' => (string)($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1'),
                'agent' => 'Browser',
                'device' => 'Web',
                'finish_time' => $nowTs,
            ];
        }
        $cbt2Db['log_materi'] = $logs;
        cbt2SaveDb($cbt2Db);
        $cbt2FlashMsg = 'Jawaban tugas berhasil dikirim.';
    }
}

$tugasList = array_values(array_filter(
    $cbt2Db['kelas_materi'] ?? [],
    static function (array $m) use ($kelasIdInt): bool {
        if ((int)($m['jenis'] ?? 1) !== 2 || (int)($m['status'] ?? 1) === 0) {
            return false;
        }
        $targets = is_array($m['materi_kelas'] ?? null) ? array_map('intval', $m['materi_kelas']) : [];
        if ($kelasIdInt > 0 && count($targets) > 0 && !in_array($kelasIdInt, $targets, true)) {
            return false;
        }
        return true;
    }
));
$jadwalList = is_array($cbt2Db['kelas_jadwal_materi'] ?? null) ? $cbt2Db['kelas_jadwal_materi'] : [];
$logList = is_array($cbt2Db['log_materi'] ?? null) ? $cbt2Db['log_materi'] : [];

$findLog = static function (int $idMateri) use ($siswaId, $kelasIdInt, $jadwalList, $logList): array {
    $kjmKey = '';
    foreach ($jadwalList as $jm) {
        if ((int)($jm['id_materi'] ?? 0) === $idMateri && ($kelasIdInt <= 0 || (int)($jm['id_kelas'] ?? 0) === $kelasIdInt)) {
            $kjmKey = (string)($jm['id_kjm'] ?? '');
            break;
        }
    }
    $logKey = $kjmKey !== '' ? $kjmKey : ('materi-' . $idMateri);
    $found = null;
    if ($siswaId > 0) {
        foreach ($logList as $lg) {
            if ((int)($lg['id_siswa'] ?? 0) !== $siswaId) {
                continue;
            }
            $lid = (string)($lg['id_materi'] ?? '');
            if ($lid === $logKey || $lid === ('materi-' . $idMateri) || $lid === ('kjm-' . $idMateri . '-' . $kelasIdInt)) {
                $found = $lg;
                break;
            }
        }
    }
    return [$logKey, $found];
};

$totalTugas = count($tugasList);
$doneTugas = 0;
$gradedTugas = 0;
foreach ($tugasList as $t) {
    [, $lg] = $findLog((int)($t['id_materi'] ?? 0));
    if ($lg !== null) {
        $doneTugas++;
        if (trim((string)($lg['nilai'] ?? '')) !== '') {
            $gradedTugas++;
        }
    }
}

$heroStatsHtml = '<div class="grid grid-cols-3 gap-2">'
    . '<div class="rounded-xl bg-white/15 backdrop-blur-xs border border-white/25 px-3 py-2 text-center min-w-[78px]">'
    . '<div class="text-lg sm:text-xl font-extrabold tabular-nums text-white">' . $totalTugas . '</div>'
    . '<div class="text-[11px] font-medium text-white/85 mt-0.5">Tugas Kelas</div></div>'
    . '<div class="rounded-xl bg-white/15 backdrop-blur-xs border border-white/25 px-3 py-2 text-center min-w-[78px]">'
    . '<div class="text-lg sm:text-xl font-extrabold tabular-nums text-white">' . $doneTugas . '</div>'
    . '<div class="text-[11px] font-medium text-white/85 mt-0.5">Terkumpul</div></div>'
    . '<div class="rounded-xl bg-white/15 backdrop-blur-xs border border-white/25 px-3 py-2 text-center min-w-[78px]">'
    . '<div class="text-lg sm:text-xl font-extrabold tabular-nums text-white">' . $gradedTugas . '</div>'
    . '<div class="text-[11px] font-medium text-white/85 mt-0.5">Dinilai</div></div>'
    . '</div>';
?>
<div class="space-y-3">
  <?= cbt2RenderHero(
      'Tugas Pembelajaran CBT 2',
      'Kerjakan dan kumpulkan tugas dari guru mata pelajaran serta pantau nilai dan catatan evaluasi untuk kelas ' . $cbt2CurrentKelasName . '.',
      'Ujian CBT 2 · Portal Siswa',
      'from-violet-600 via-indigo-600 to-fuchsia-600',
      $heroStatsHtml,
      'clipboard-list'
  ) ?>
  <?= cbt2RenderFlash($cbt2FlashMsg, $cbt2FlashType) ?>

  <section class="bg-white border border-slate-200 rounded-xl p-3 shadow-xs space-y-2.5 cbt2-fade-up cbt2-stagger-1">
    <div class="flex flex-wrap items-center justify-between gap-2.5">
      <div class="flex flex-wrap items-center gap-1 p-1 bg-slate-100 rounded-xl">
        <button type="button" data-st-tab="all" class="cbt2-st-tab px-3 py-1.5 text-xs font-semibold rounded-lg bg-white text-slate-900 shadow-xs cursor-pointer whitespace-nowrap shrink-0 tabular-nums">Semua (<?= $totalTugas ?>)</button>
        <button type="button" data-st-tab="done" class="cbt2-st-tab px-3 py-1.5 text-xs font-semibold rounded-lg text-slate-600 hover:text-slate-900 cursor-pointer whitespace-nowrap shrink-0 tabular-nums">Sudah Dikumpul (<?= $doneTugas ?>)</button>
        <button type="button" data-st-tab="todo" class="cbt2-st-tab px-3 py-1.5 text-xs font-semibold rounded-lg text-slate-600 hover:text-slate-900 cursor-pointer whitespace-nowrap shrink-0 tabular-nums">Belum Dikumpul (<?= max(0, $totalTugas - $doneTugas) ?>)</button>
      </div>
      <div class="flex flex-wrap items-center gap-2 flex-1 justify-end min-w-[240px]">
        <select id="cbt2-st-mapel" class="px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-violet-500">
          <option value="0">Semua Mapel</option>
          <?php foreach ($cbt2MapelMap as $mpId => $mp): if ((int)($mp['status'] ?? 1) !== 1) continue; ?>
            <option value="<?= e((string)$mpId) ?>"><?= e((string)($mp['nama_mapel'] ?? '')) ?></option>
          <?php endforeach; ?>
        </select>
        <div class="relative flex-1 min-w-[200px] max-w-xs">
          <i data-lucide="search" class="w-3.5 h-3.5 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none"></i>
          <input type="text" id="cbt2-st-search" placeholder="Cari tugas, kode, atau guru..." class="w-full pl-8 pr-3 py-2 text-xs bg-slate-50 focus:bg-white border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-violet-500">
        </div>
      </div>
    </div>
  </section>

  <?php if ($totalTugas === 0): ?>
    <div class="bg-white border border-dashed border-violet-300 rounded-xl p-4 text-center space-y-2 cbt2-fade-up cbt2-stagger-2">
      <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-violet-600 via-indigo-600 to-fuchsia-600 text-white mx-auto flex items-center justify-center shadow-xs">
        <i data-lucide="clipboard-list" class="w-5 h-5"></i>
      </div>
      <h3 class="font-display text-sm font-bold text-slate-900">Belum Ada Tugas</h3>
      <p class="text-xs text-slate-500 max-w-md mx-auto leading-relaxed">
        Belum ada tugas yang dibagikan untuk kelas Anda saat ini.
      </p>
    </div>
  <?php else: ?>
    <div id="cbt2-st-empty-filter" class="hidden bg-white border border-slate-200 rounded-xl p-3.5 text-center space-y-2.5">
      <p class="text-xs text-slate-600">Tidak ada tugas yang sesuai dengan filter atau kata kunci pencarian.</p>
      <button type="button" id="cbt2-st-reset" class="px-3 py-1.5 text-xs font-semibold text-violet-800 bg-violet-50 hover:bg-violet-100 border border-violet-200 rounded-lg inline-flex items-center gap-1.5 cursor-pointer">
        <i data-lucide="rotate-ccw" class="w-3.5 h-3.5"></i>
        <span>Reset Filter</span>
      </button>
    </div>

    <div class="grid grid-cols-1 xl:grid-cols-2 gap-3 cbt2-fade-up cbt2-stagger-2">
      <?php foreach ($tugasList as $t):
        $idMateri = (int)($t['id_materi'] ?? 0);
        $idMapel = (int)($t['id_mapel'] ?? 0);
        $mapel = $cbt2MapelMap[(string)$idMapel] ?? [];
        $guru = $cbt2GuruMap[(string)($t['id_guru'] ?? '')] ?? [];
        $guruDisplay = trim((string)($t['nama_guru'] ?? '')) ?: (string)($guru['nama_guru'] ?? 'Guru Pengampu');
        $theme = $subjectThemes[abs($idMapel) % count($subjectThemes)];
        [$logKey, $myLog] = $findLog($idMateri);
        $isDone = $myLog !== null;
        $linkFile = trim((string)($t['link_file'] ?? ''));
        $targetClassNames = [];
        foreach ((array)($t['materi_kelas'] ?? []) as $cid) {
            if (isset($cbt2KelasMap[(string)$cid]['nama_kelas'])) {
                $targetClassNames[] = (string)$cbt2KelasMap[(string)$cid]['nama_kelas'];
            }
        }
        $schedules = array_values(array_filter($jadwalList, static fn(array $jm): bool => (int)($jm['id_materi'] ?? 0) === $idMateri));
        $schedLabel = count($schedules) > 0
            ? implode(', ', array_slice(array_map(static fn(array $s): string => (string)($s['jadwal_materi'] ?? ''), $schedules), 0, 2))
            : 'Belum dijadwalkan';
        $searchHaystack = strtolower(
            (string)($t['judul_materi'] ?? '') . ' '
            . (string)($t['kode_materi'] ?? '') . ' '
            . strip_tags((string)($t['isi_materi'] ?? '')) . ' '
            . (string)($mapel['nama_mapel'] ?? '') . ' '
            . $guruDisplay
        );
      ?>
        <article
          class="cbt2-st-card bg-white border <?= e($theme['border']) ?> rounded-xl overflow-hidden shadow-xs flex flex-col justify-between transition-colors"
          data-done="<?= $isDone ? 'done' : 'todo' ?>"
          data-mapel="<?= $idMapel ?>"
          data-search="<?= e($searchHaystack) ?>"
        >
          <div>
            <div class="h-1 w-full bg-gradient-to-r <?= e($theme['bar']) ?>"></div>
            <div class="p-3 sm:p-3.5 space-y-2.5">
              <div class="flex items-start gap-3">
                <div class="w-10 h-10 rounded-xl bg-gradient-to-br <?= e($theme['icon']) ?> text-white flex items-center justify-center shrink-0 shadow-xs">
                  <i data-lucide="clipboard-list" class="w-5 h-5"></i>
                </div>
                <div class="min-w-0 space-y-1">
                  <div class="flex flex-wrap items-center gap-x-2 gap-y-0.5 text-xs text-slate-500">
                    <span class="font-bold <?= e($theme['text']) ?>"><?= e((string)($mapel['nama_mapel'] ?? 'Mata Pelajaran')) ?></span>
                    <span aria-hidden="true">·</span>
                    <span class="font-mono text-[11px] text-slate-600 tabular-nums"><?= e((string)($t['kode_materi'] ?? '-')) ?></span>
                    <span aria-hidden="true">·</span>
                    <span class="text-emerald-700 font-semibold">Aktif</span>
                  </div>
                  <h3 class="font-display text-base font-bold text-slate-900 leading-snug"><?= e((string)($t['judul_materi'] ?? 'Tugas')) ?></h3>
                  <div class="flex flex-wrap items-center gap-x-2 gap-y-0.5 text-xs text-slate-500 tabular-nums">
                    <span><?= e($guruDisplay) ?></span>
                    <span aria-hidden="true">·</span>
                    <span><?= e(cbt2FormatDateId((string)($t['tgl_mulai'] ?? $t['created_on'] ?? ''))) ?></span>
                  </div>
                </div>
              </div>

              <p class="text-sm text-slate-700 leading-relaxed"><?= e(strip_tags((string)($t['isi_materi'] ?? '')) ?: 'Tidak ada deskripsi tambahan.') ?></p>

              <?php if ($linkFile !== ''): ?>
                <div class="px-3.5 py-2.5 rounded-xl border border-slate-200/80 <?= e($theme['soft']) ?> flex items-center justify-between gap-3">
                  <div class="flex items-center gap-2 min-w-0 text-xs text-slate-700">
                    <i data-lucide="link-2" class="w-4 h-4 shrink-0 <?= e($theme['text']) ?>"></i>
                    <span class="truncate"><?= e($linkFile) ?></span>
                  </div>
                  <a href="<?= e($linkFile) ?>" target="_blank" rel="noopener noreferrer" class="px-2.5 py-1 text-[11px] font-semibold bg-white border border-slate-200 rounded-lg inline-flex items-center gap-1 hover:bg-slate-50 shrink-0 <?= e($theme['text']) ?>">
                    <span>Buka</span>
                    <i data-lucide="external-link" class="w-3 h-3"></i>
                  </a>
                </div>
              <?php endif; ?>

              <div class="flex flex-wrap items-center gap-x-4 gap-y-1.5 pt-2 border-t border-slate-100 text-xs text-slate-600">
                <span class="inline-flex items-center gap-1.5">
                  <i data-lucide="users" class="w-3.5 h-3.5 text-slate-400"></i>
                  <span>Kelas: <strong class="text-slate-800"><?= e(count($targetClassNames) > 0 ? implode(', ', $targetClassNames) : 'Semua Kelas') ?></strong></span>
                </span>
                <span class="inline-flex items-center gap-1.5 tabular-nums">
                  <i data-lucide="calendar" class="w-3.5 h-3.5 text-slate-400"></i>
                  <span>Jadwal Tayang: <strong class="text-slate-800"><?= e($schedLabel) ?></strong></span>
                </span>
              </div>
            </div>
          </div>

          <div class="px-3.5 sm:px-4 pb-3.5 pt-2.5 border-t border-slate-100 bg-slate-50/50">
            <?php if ($isDone): ?>
              <div class="p-3.5 bg-emerald-50/80 border border-emerald-200 rounded-xl text-xs space-y-1.5">
                <div class="flex items-center justify-between font-bold text-emerald-900">
                  <span class="inline-flex items-center gap-1.5">
                    <i data-lucide="check-circle-2" class="w-4 h-4 text-emerald-600"></i>
                    <span>Tugas Terkumpul</span>
                  </span>
                  <?php if (trim((string)($myLog['nilai'] ?? '')) !== ''): ?>
                    <span class="font-mono font-bold text-emerald-800 tabular-nums">Nilai: <?= e((string)$myLog['nilai']) ?></span>
                  <?php else: ?>
                    <span class="text-[11px] font-medium text-emerald-700 tabular-nums"><?= e((string)($myLog['finish_time'] ?? '')) ?></span>
                  <?php endif; ?>
                </div>
                <?php if (!empty($myLog['text'])): ?>
                  <p class="text-slate-700 leading-relaxed"><strong class="text-slate-800">Respon Anda:</strong> <?= e((string)$myLog['text']) ?></p>
                <?php endif; ?>
                <?php if (!empty($myLog['catatan'])): ?>
                  <p class="text-slate-600"><strong class="text-slate-800">Catatan Guru:</strong> <?= e((string)$myLog['catatan']) ?></p>
                <?php endif; ?>
              </div>
            <?php elseif ($siswaId > 0): ?>
              <form method="post" class="flex flex-col sm:flex-row gap-2">
                <input type="hidden" name="cbt2_action" value="submit_tugas">
                <input type="hidden" name="id_materi" value="<?= $idMateri ?>">
                <input type="hidden" name="log_key" value="<?= e($logKey) ?>">
                <input type="hidden" name="id_mapel" value="<?= $idMapel ?>">
                <input type="hidden" name="judul_materi" value="<?= e((string)($t['judul_materi'] ?? '')) ?>">
                <input type="text" name="jawaban_text" placeholder="Tulis jawaban atau ringkasan penyelesaian tugas..." class="flex-1 px-3.5 py-2 text-xs bg-white border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-violet-500">
                <button type="submit" class="px-4 py-2 bg-gradient-to-r from-violet-600 to-indigo-600 hover:from-violet-700 hover:to-indigo-700 text-white text-xs font-semibold rounded-xl inline-flex items-center justify-center gap-1.5 cursor-pointer whitespace-nowrap shrink-0">
                  <i data-lucide="send" class="w-3.5 h-3.5"></i>
                  <span>Kumpulkan Tugas</span>
                </button>
              </form>
            <?php endif; ?>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>

<script>
(function () {
  var statusFilter = 'all';
  var tabs = document.querySelectorAll('.cbt2-st-tab');
  var mapelSel = document.getElementById('cbt2-st-mapel');
  var searchInput = document.getElementById('cbt2-st-search');
  var cards = document.querySelectorAll('.cbt2-st-card');
  var emptyFilter = document.getElementById('cbt2-st-empty-filter');
  var resetBtn = document.getElementById('cbt2-st-reset');

  function syncTabs() {
    tabs.forEach(function (t) {
      var active = t.getAttribute('data-st-tab') === statusFilter;
      t.className = active
        ? 'cbt2-st-tab px-3 py-1.5 text-xs font-semibold rounded-lg bg-white text-slate-900 shadow-xs cursor-pointer whitespace-nowrap shrink-0 tabular-nums'
        : 'cbt2-st-tab px-3 py-1.5 text-xs font-semibold rounded-lg text-slate-600 hover:text-slate-900 cursor-pointer whitespace-nowrap shrink-0 tabular-nums';
    });
  }

  function applyFilter() {
    var q = (searchInput ? searchInput.value : '').trim().toLowerCase();
    var mVal = mapelSel ? mapelSel.value : '0';
    var visible = 0;
    cards.forEach(function (card) {
      var matchDone = statusFilter === 'all' || card.getAttribute('data-done') === statusFilter;
      var matchMapel = mVal === '0' || card.getAttribute('data-mapel') === mVal;
      var matchSearch = !q || (card.getAttribute('data-search') || '').indexOf(q) !== -1;
      var show = matchDone && matchMapel && matchSearch;
      card.style.display = show ? '' : 'none';
      if (show) visible++;
    });
    if (emptyFilter) emptyFilter.classList.toggle('hidden', visible > 0);
  }

  tabs.forEach(function (tab) {
    tab.addEventListener('click', function () {
      statusFilter = tab.getAttribute('data-st-tab') || 'all';
      syncTabs();
      applyFilter();
    });
  });
  if (mapelSel) mapelSel.addEventListener('change', applyFilter);
  if (searchInput) searchInput.addEventListener('input', applyFilter);
  if (resetBtn) {
    resetBtn.addEventListener('click', function () {
      statusFilter = 'all';
      if (mapelSel) mapelSel.value = '0';
      if (searchInput) searchInput.value = '';
      syncTabs();
      applyFilter();
    });
  }
})();
</script>
