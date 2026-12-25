<?php
declare(strict_types=1);

/**
 * Modul: Jadwal Materi & Tugas E-Learning
 * File: views/cbt2/kelasmaterijadwal.php
 */

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $cbt2IsStaff) {
    $action = (string)($_POST['cbt2_action'] ?? '');
    if ($action === 'save_jadwal') {
        $idMateri = (int)($_POST['id_materi'] ?? 0);
        $rawKelasList = isset($_POST['id_kelas_list']) && is_array($_POST['id_kelas_list'])
            ? $_POST['id_kelas_list']
            : (isset($_POST['id_kelas']) ? [$_POST['id_kelas']] : []);
        $idKelasList = array_values(array_unique(array_filter(array_map('intval', $rawKelasList), static fn(int $v): bool => $v > 0)));
        $jadwalTgl = trim((string)($_POST['jadwal_materi'] ?? ''));
        $tglKey = substr($jadwalTgl, 0, 10);
        $editKjm = trim((string)($_POST['id_kjm'] ?? ''));
        $replaceRaw = trim((string)($_POST['replace_kjm_ids'] ?? ''));
        $replaceIds = array_values(array_filter(array_map('trim', explode(',', $replaceRaw)), static fn(string $v): bool => $v !== ''));
        if ($editKjm !== '' && !in_array($editKjm, $replaceIds, true)) {
            $replaceIds[] = $editKjm;
        }
        $replaceSet = array_flip($replaceIds);

        if ($idMateri <= 0 || count($idKelasList) === 0 || $tglKey === '') {
            $cbt2FlashMsg = 'Materi/tugas, minimal satu kelas tujuan, dan tanggal jadwal wajib diisi.';
            $cbt2FlashType = 'error';
        } else {
            $materiIndex = cbt2IndexBy($cbt2Db['kelas_materi'] ?? [], 'id_materi');
            $mat = $materiIndex[(string)$idMateri] ?? null;
            if ($mat === null) {
                $cbt2FlashMsg = 'Konten materi/tugas tidak ditemukan.';
                $cbt2FlashType = 'error';
            } else {
                $rows = is_array($cbt2Db['kelas_jadwal_materi'] ?? null) ? $cbt2Db['kelas_jadwal_materi'] : [];
                $preservedIdByKelas = [];
                $remainingRows = [];
                foreach ($rows as $r) {
                    $rid = (string)($r['id_kjm'] ?? '');
                    $sameGroup = isset($replaceSet[$rid])
                        || ((int)($r['id_materi'] ?? 0) === $idMateri && substr((string)($r['jadwal_materi'] ?? ''), 0, 10) === $tglKey);
                    if ($sameGroup) {
                        $rk = (int)($r['id_kelas'] ?? 0);
                        if ($rk > 0 && !isset($preservedIdByKelas[$rk])) {
                            $preservedIdByKelas[$rk] = $rid;
                        }
                    } else {
                        $remainingRows[] = $r;
                    }
                }
                $now = time();
                foreach ($idKelasList as $idxPos => $idKelas) {
                    $remainingRows[] = [
                        'id_kjm' => $preservedIdByKelas[$idKelas] ?? ('kjm-' . $idMateri . '-' . $idKelas . '-' . $now . '-' . $idxPos),
                        'id_tp' => (int)($cbt2ActiveTp['id_tp'] ?? 3),
                        'id_smt' => (int)($cbt2ActiveSmt['id_smt'] ?? 1),
                        'id_materi' => $idMateri,
                        'id_mapel' => (int)($mat['id_mapel'] ?? 0),
                        'id_kelas' => $idKelas,
                        'jadwal_materi' => $jadwalTgl,
                        'jenis' => ((int)($mat['jenis'] ?? 1) === 2) ? 2 : 1,
                    ];
                }
                $countSaved = count($idKelasList);
                $cbt2FlashMsg = count($replaceIds) > 0
                    ? ('Perubahan jadwal berhasil disimpan untuk ' . $countSaved . ' kelas.')
                    : ('Jadwal materi/tugas berhasil tersimpan untuk ' . $countSaved . ' kelas.');
                $cbt2Db['kelas_jadwal_materi'] = $remainingRows;
                cbt2SaveDb($cbt2Db);
            }
        }
    } elseif ($action === 'delete_jadwal') {
        $idKjmRaw = trim((string)($_POST['id_kjm_list'] ?? ($_POST['id_kjm'] ?? '')));
        $idSet = array_flip(array_values(array_filter(array_map('trim', explode(',', $idKjmRaw)), static fn(string $v): bool => $v !== '')));
        if (count($idSet) > 0) {
            $removedJadwal = array_values(array_filter(
                $cbt2Db['kelas_jadwal_materi'] ?? [],
                static fn(array $r): bool => isset($idSet[(string)($r['id_kjm'] ?? '')])
            ));
            if (count($removedJadwal) > 0 && function_exists('cbt2ArchiveDeleted')) {
                cbt2ArchiveDeleted(
                    'CBT 2 - Jadwal Materi/Tugas',
                    count($removedJadwal) . ' jadwal materi/tugas',
                    'Tanggal: ' . (string)($removedJadwal[0]['jadwal_materi'] ?? '-'),
                    ['kelas_jadwal_materi' => $removedJadwal],
                    (string)($cbt2Role ?? 'admin')
                );
            }
            $cbt2Db['kelas_jadwal_materi'] = array_values(array_filter(
                $cbt2Db['kelas_jadwal_materi'] ?? [],
                static fn(array $r): bool => !isset($idSet[(string)($r['id_kjm'] ?? '')])
            ));
            cbt2SaveDb($cbt2Db);
            $cbt2FlashMsg = 'Jadwal materi/tugas berhasil dipindahkan ke Arsip Data Terhapus.';
        }
    }
}

$allKonten = is_array($cbt2Db['kelas_materi'] ?? null) ? $cbt2Db['kelas_materi'] : [];
$kelasList = is_array($cbt2Db['master_kelas'] ?? null) ? $cbt2Db['master_kelas'] : [];
$jadwalList = array_values($cbt2Db['kelas_jadwal_materi'] ?? []);
$materiMap = cbt2IndexBy($allKonten, 'id_materi');

$groupedMap = [];
foreach ($jadwalList as $jm) {
    $idMat = (int)($jm['id_materi'] ?? 0);
    $mat = $materiMap[(string)$idMat] ?? [];
    $tglKey = substr((string)($jm['jadwal_materi'] ?? ''), 0, 10);
    $gKey = $idMat . '__' . $tglKey;
    $idKls = (int)($jm['id_kelas'] ?? 0);
    $idKjm = (string)($jm['id_kjm'] ?? '');
    $jenisNum = ((int)($jm['jenis'] ?? $mat['jenis'] ?? 1) === 2) ? 2 : 1;
    if (!isset($groupedMap[$gKey])) {
        $groupedMap[$gKey] = [
            'group_key' => $gKey,
            'id_materi' => $idMat,
            'id_mapel' => (int)($jm['id_mapel'] ?? $mat['id_mapel'] ?? 0),
            'jadwal_materi' => $tglKey !== '' ? $tglKey : (string)($jm['jadwal_materi'] ?? ''),
            'jenis' => $jenisNum,
            'kelas_ids' => $idKls > 0 ? [$idKls] : [],
            'kjm_ids' => $idKjm !== '' ? [$idKjm] : [],
        ];
    } else {
        if ($idKls > 0 && !in_array($idKls, $groupedMap[$gKey]['kelas_ids'], true)) {
            $groupedMap[$gKey]['kelas_ids'][] = $idKls;
        }
        if ($idKjm !== '' && !in_array($idKjm, $groupedMap[$gKey]['kjm_ids'], true)) {
            $groupedMap[$gKey]['kjm_ids'][] = $idKjm;
        }
    }
}
$groupedSchedules = array_values($groupedMap);
foreach ($groupedSchedules as &$grp) {
    usort($grp['kelas_ids'], static function (int $a, int $b) use ($cbt2KelasMap): int {
        $na = (string)($cbt2KelasMap[(string)$a]['nama_kelas'] ?? (string)$a);
        $nb = (string)($cbt2KelasMap[(string)$b]['nama_kelas'] ?? (string)$b);
        return strnatcasecmp($na, $nb);
    });
}
unset($grp);
usort($groupedSchedules, static fn(array $a, array $b): int => strcmp((string)($b['jadwal_materi'] ?? ''), (string)($a['jadwal_materi'] ?? '')));

$totalJadwal = count($groupedSchedules);
$materiJadwalCount = 0;
$tugasJadwalCount = 0;
foreach ($groupedSchedules as $g) {
    if ((int)$g['jenis'] === 2) {
        $tugasJadwalCount++;
    } else {
        $materiJadwalCount++;
    }
}

$bulanId = [
    1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun',
    7 => 'Jul', 8 => 'Agu', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
];
$todayIso = date('Y-m-d');
$tomorrowIso = date('Y-m-d', strtotime('+1 day'));

$heroStatsHtml = '<div class="grid grid-cols-3 gap-2">'
    . '<div class="rounded-xl bg-white/15 backdrop-blur-xs border border-white/25 px-3 py-2 text-center min-w-[78px]">'
    . '<div class="text-lg sm:text-xl font-extrabold tabular-nums text-white">' . $totalJadwal . '</div>'
    . '<div class="text-[11px] font-medium text-cyan-100 mt-0.5">Total Jadwal</div></div>'
    . '<div class="rounded-xl bg-white/15 backdrop-blur-xs border border-white/25 px-3 py-2 text-center min-w-[78px]">'
    . '<div class="text-lg sm:text-xl font-extrabold tabular-nums text-white">' . $materiJadwalCount . '</div>'
    . '<div class="text-[11px] font-medium text-cyan-100 mt-0.5">Materi</div></div>'
    . '<div class="rounded-xl bg-white/15 backdrop-blur-xs border border-white/25 px-3 py-2 text-center min-w-[78px]">'
    . '<div class="text-lg sm:text-xl font-extrabold tabular-nums text-white">' . $tugasJadwalCount . '</div>'
    . '<div class="text-[11px] font-medium text-cyan-100 mt-0.5">Tugas</div></div>'
    . '</div>';
?>
<div class="space-y-3">
  <?= cbt2RenderHero(
      'Jadwal Materi & Tugas',
      'Atur tanggal tayang materi belajar dan penugasan untuk masing-masing rombongan belajar agar muncul tepat waktu di portal siswa.',
      'Ujian CBT 2 · Penjadwalan E-Learning',
      'from-teal-600 via-cyan-600 to-blue-600',
      $heroStatsHtml,
      'calendar'
  ) ?>
  <?= cbt2RenderFlash($cbt2FlashMsg, $cbt2FlashType) ?>

  <div class="grid grid-cols-1 lg:grid-cols-12 gap-3 items-start">
    <!-- Composer Card -->
    <section class="lg:col-span-5 bg-white border border-teal-200/80 rounded-xl overflow-hidden shadow-xs cbt2-fade-up cbt2-stagger-1">
      <div class="bg-gradient-to-r from-emerald-600 via-teal-600 to-cyan-600 px-4 py-3 text-white flex items-center justify-between gap-2.5">
        <div class="flex items-center gap-2.5">
          <div class="w-8 h-8 rounded-lg bg-white/15 border border-white/25 flex items-center justify-center shrink-0">
            <i data-lucide="calendar" class="w-4 h-4 text-white"></i>
          </div>
          <div>
            <h3 id="cbt2-kjm-form-title" class="font-display text-sm font-bold text-white">Atur Jadwal Baru</h3>
            <p class="text-[11px] text-emerald-50">Pilih konten materi/tugas, kelas tujuan, dan tanggal aktif</p>
          </div>
        </div>
        <button type="button" id="cbt2-kjm-cancel-edit" class="hidden p-1.5 rounded-lg bg-white/15 hover:bg-white/25 text-white cursor-pointer" title="Batalkan edit">
          <i data-lucide="x" class="w-4 h-4"></i>
        </button>
      </div>

      <form method="post" class="p-3 sm:p-3.5 space-y-3">
        <input type="hidden" name="cbt2_action" value="save_jadwal">
        <input type="hidden" name="id_kjm" id="cbt2-kjm-edit-id" value="">
        <input type="hidden" name="replace_kjm_ids" id="cbt2-kjm-replace-ids" value="">

        <?php if (count($allKonten) === 0): ?>
          <p class="text-xs text-slate-600 bg-amber-50 border border-amber-200 rounded-xl p-3">
            Belum ada data Materi atau Tugas. Tambahkan konten pada menu Materi atau Tugas terlebih dahulu.
          </p>
        <?php else: ?>
          <div class="space-y-1.5">
            <label class="block text-xs font-semibold text-slate-700">Pilih Materi atau Tugas</label>
            <select name="id_materi" id="cbt2-kjm-materi" class="w-full px-3.5 py-2.5 text-xs bg-slate-50 border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-teal-500">
              <?php foreach ($allKonten as $m): ?>
                <option value="<?= (int)($m['id_materi'] ?? 0) ?>">
                  [<?= ((int)($m['jenis'] ?? 1) === 2) ? 'Tugas' : 'Materi' ?>] <?= e((string)($m['judul_materi'] ?? '-')) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="space-y-1.5">
            <div class="flex flex-wrap items-center justify-between gap-2">
              <label class="text-xs font-semibold text-slate-700">
                Kelas Tujuan <span id="cbt2-kjm-kelas-count" class="font-mono font-bold text-teal-700 tabular-nums">(<?= count($kelasList) > 0 ? 1 : 0 ?>/<?= count($kelasList) ?>)</span>
              </label>
              <?php if (count($kelasList) > 0): ?>
                <div class="flex items-center gap-1.5">
                  <button type="button" id="cbt2-kjm-kelas-all" class="px-2 py-0.5 text-[11px] font-medium text-teal-800 bg-teal-50 hover:bg-teal-100 border border-teal-200 rounded-md cursor-pointer">Pilih Semua</button>
                  <button type="button" id="cbt2-kjm-kelas-clear" class="px-2 py-0.5 text-[11px] font-medium text-slate-600 bg-slate-100 hover:bg-slate-200 border border-slate-200 rounded-md cursor-pointer">Kosongkan</button>
                </div>
              <?php endif; ?>
            </div>
            <?php if (count($kelasList) === 0): ?>
              <p class="text-xs text-amber-800 bg-amber-50 border border-amber-200 rounded-xl px-3 py-2">Belum ada data kelas tersedia.</p>
            <?php else: ?>
              <div class="grid grid-cols-2 sm:grid-cols-3 gap-1.5 max-h-44 overflow-y-auto p-2 bg-slate-50 border border-slate-200 rounded-xl">
                <?php foreach ($kelasList as $idx => $kl): ?>
                  <label class="cbt2-kjm-kelas-label flex items-center gap-2 px-2.5 py-1.5 rounded-lg border text-xs font-medium cursor-pointer transition-colors select-none <?= $idx === 0 ? 'bg-teal-50 border-teal-400 text-teal-900 shadow-2xs' : 'bg-white border-slate-200 text-slate-700 hover:border-teal-300 hover:bg-teal-50/40' ?>">
                    <input type="checkbox" name="id_kelas_list[]" class="cbt2-kjm-kelas-cb w-3.5 h-3.5 accent-teal-600 shrink-0" value="<?= (int)($kl['id_kelas'] ?? 0) ?>" <?= $idx === 0 ? 'checked' : '' ?>>
                    <span class="truncate">Kelas <?= e((string)($kl['nama_kelas'] ?? '-')) ?></span>
                  </label>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>
          </div>

          <div class="space-y-1.5">
            <div class="flex items-center justify-between gap-2">
              <label class="block text-xs font-semibold text-slate-700">Tanggal Tayang</label>
              <div class="flex items-center gap-1.5">
                <button type="button" data-quick-date="<?= e($todayIso) ?>" class="cbt2-kjm-quick-date px-2 py-0.5 text-[11px] font-medium text-teal-800 bg-teal-50 hover:bg-teal-100 border border-teal-200 rounded-md cursor-pointer">Hari Ini</button>
                <button type="button" data-quick-date="<?= e($tomorrowIso) ?>" class="cbt2-kjm-quick-date px-2 py-0.5 text-[11px] font-medium text-sky-800 bg-sky-50 hover:bg-sky-100 border border-sky-200 rounded-md cursor-pointer">Besok</button>
              </div>
            </div>
            <input type="date" name="jadwal_materi" id="cbt2-kjm-date" required value="<?= e($todayIso) ?>" class="w-full px-3.5 py-2.5 text-xs bg-white border border-slate-300 rounded-xl font-mono tabular-nums focus:outline-none focus:ring-2 focus:ring-teal-500">
          </div>

          <div class="flex items-center justify-end gap-2 pt-2">
            <button type="button" id="cbt2-kjm-cancel-bottom" class="hidden px-3.5 py-2.5 text-xs font-semibold text-slate-700 bg-slate-100 hover:bg-slate-200 rounded-xl cursor-pointer">Batal</button>
            <button type="submit" id="cbt2-kjm-submit-btn" class="px-4 py-2.5 bg-gradient-to-r from-teal-600 to-cyan-600 hover:from-teal-700 hover:to-cyan-700 text-white text-xs font-semibold rounded-xl inline-flex items-center gap-1.5 shadow-xs cursor-pointer whitespace-nowrap shrink-0">
              <i data-lucide="plus" class="w-3.5 h-3.5"></i>
              <span>Jadwalkan</span>
            </button>
          </div>
        <?php endif; ?>
      </form>
    </section>

    <!-- Schedule List -->
    <section class="lg:col-span-7 space-y-3 cbt2-fade-up cbt2-stagger-2">
      <div class="bg-white border border-slate-200 rounded-xl p-3 shadow-xs space-y-2.5">
        <div class="flex flex-wrap items-center justify-between gap-2.5">
          <div class="flex flex-wrap items-center gap-1 p-1 bg-slate-100 rounded-lg">
            <button type="button" data-kjm-tab="all" class="cbt2-kjm-tab px-2.5 py-1 text-xs font-semibold rounded-md bg-white text-slate-900 shadow-xs cursor-pointer whitespace-nowrap shrink-0 tabular-nums">Semua (<?= $totalJadwal ?>)</button>
            <button type="button" data-kjm-tab="1" class="cbt2-kjm-tab px-2.5 py-1 text-xs font-semibold rounded-md text-slate-600 hover:text-slate-900 cursor-pointer whitespace-nowrap shrink-0 tabular-nums">Materi (<?= $materiJadwalCount ?>)</button>
            <button type="button" data-kjm-tab="2" class="cbt2-kjm-tab px-2.5 py-1 text-xs font-semibold rounded-md text-slate-600 hover:text-slate-900 cursor-pointer whitespace-nowrap shrink-0 tabular-nums">Tugas (<?= $tugasJadwalCount ?>)</button>
          </div>
          <div class="flex flex-wrap items-center gap-2 flex-1 justify-end min-w-[220px]">
            <select id="cbt2-kjm-filter-kelas" class="px-2.5 py-1.5 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-cyan-500">
              <option value="0">Semua Kelas</option>
              <?php foreach ($kelasList as $kl): ?>
                <option value="<?= (int)($kl['id_kelas'] ?? 0) ?>">Kelas <?= e((string)($kl['nama_kelas'] ?? '-')) ?></option>
              <?php endforeach; ?>
            </select>
            <div class="relative flex-1 min-w-[180px] max-w-xs">
              <i data-lucide="search" class="w-3.5 h-3.5 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none"></i>
              <input type="text" id="cbt2-kjm-search" placeholder="Cari jadwal atau judul..." class="w-full pl-8 pr-3 py-1.5 text-xs bg-slate-50 focus:bg-white border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-cyan-500">
            </div>
          </div>
        </div>
      </div>

      <?php if ($totalJadwal === 0): ?>
        <div class="bg-white border border-dashed border-cyan-300 rounded-xl p-4 text-center space-y-2">
          <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-teal-500 to-blue-600 text-white mx-auto flex items-center justify-center shadow-xs">
            <i data-lucide="calendar" class="w-5 h-5"></i>
          </div>
          <h3 class="font-display text-sm font-bold text-slate-900">Belum Ada Jadwal Materi/Tugas</h3>
          <p class="text-xs text-slate-500 max-w-md mx-auto leading-relaxed">Jadwal penayangan materi dan tugas untuk masing-masing rombongan belajar akan tampil di daftar ini.</p>
        </div>
      <?php else: ?>
        <div id="cbt2-kjm-empty-filter" class="hidden bg-white border border-slate-200 rounded-xl p-3.5 text-center space-y-2.5">
          <p class="text-xs text-slate-600">Tidak ada jadwal yang sesuai dengan filter atau pencarian Anda.</p>
          <button type="button" id="cbt2-kjm-reset-filter" class="px-3 py-1.5 text-xs font-semibold text-cyan-800 bg-cyan-50 hover:bg-cyan-100 border border-cyan-200 rounded-lg inline-flex items-center gap-1.5 cursor-pointer">
            <i data-lucide="rotate-ccw" class="w-3.5 h-3.5"></i>
            <span>Reset Filter</span>
          </button>
        </div>

        <div class="space-y-2.5" id="cbt2-kjm-list">
          <?php foreach ($groupedSchedules as $grp):
            $groupKey = (string)$grp['group_key'];
            $kjmIdsCsv = implode(',', $grp['kjm_ids']);
            $kelasIdsCsv = implode(',', array_map('strval', $grp['kelas_ids']));
            $idMateri = (int)$grp['id_materi'];
            $m = $materiMap[(string)$idMateri] ?? [];
            $idMapel = (int)($grp['id_mapel'] ?? $m['id_mapel'] ?? 0);
            $mp = $cbt2MapelMap[(string)$idMapel] ?? [];
            $g = isset($m['id_guru']) ? ($cbt2GuruMap[(string)$m['id_guru']] ?? []) : [];
            $jenisNum = (int)$grp['jenis'];
            $isTugas = $jenisNum === 2;
            $tglRaw = substr((string)($grp['jadwal_materi'] ?? ''), 0, 10);
            $ts = strtotime($tglRaw);
            $dayStr = $ts !== false ? date('d', $ts) : '--';
            $monthStr = $ts !== false ? ($bulanId[(int)date('n', $ts)] ?? date('M', $ts)) : 'TGL';
            $yearStr = $ts !== false ? date('Y', $ts) : '';
            $kelasNames = [];
            foreach ($grp['kelas_ids'] as $kid) {
                $kelasNames[] = (string)($cbt2KelasMap[(string)$kid]['nama_kelas'] ?? (string)$kid);
            }
            $guruDisplay = trim((string)($m['nama_guru'] ?? '')) ?: (string)($g['nama_guru'] ?? '');
            $haystack = strtolower(
                (string)($m['judul_materi'] ?? '') . ' '
                . (string)($m['kode_materi'] ?? '') . ' '
                . implode(' ', $kelasNames) . ' '
                . (string)($mp['nama_mapel'] ?? '') . ' '
                . $guruDisplay . ' '
                . $tglRaw
            );
            $defaultBorderClass = $isTugas ? 'border-violet-200/90 hover:border-violet-300' : 'border-cyan-200/90 hover:border-cyan-300';
          ?>
            <article
              id="kjm-card-<?= e($groupKey) ?>"
              class="cbt2-kjm-card bg-white border <?= e($defaultBorderClass) ?> rounded-xl overflow-hidden shadow-xs transition-colors"
              data-default-border="<?= e($defaultBorderClass) ?>"
              data-jenis="<?= $jenisNum ?>"
              data-kelas-list="<?= e($kelasIdsCsv) ?>"
              data-search="<?= e($haystack) ?>"
            >
              <div class="h-1 w-full bg-gradient-to-r <?= $isTugas ? 'from-violet-500 via-purple-500 to-fuchsia-600' : 'from-teal-500 via-cyan-500 to-blue-600' ?>"></div>
              <div class="p-3 sm:p-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="flex items-start gap-3 min-w-0">
                  <div class="w-14 h-14 rounded-xl bg-gradient-to-br <?= $isTugas ? 'from-violet-600 to-fuchsia-600' : 'from-teal-600 to-blue-600' ?> text-white flex flex-col items-center justify-center shrink-0 shadow-xs tabular-nums">
                    <span class="text-lg font-extrabold leading-none"><?= e($dayStr) ?></span>
                    <span class="text-[10px] font-semibold uppercase mt-0.5 text-white/90"><?= e($monthStr . ' ' . $yearStr) ?></span>
                  </div>
                  <div class="min-w-0 space-y-1.5">
                    <div class="flex flex-wrap items-center gap-x-2 gap-y-0.5 text-xs text-slate-500">
                      <span class="inline-flex items-center gap-1 font-bold <?= $isTugas ? 'text-violet-700' : 'text-cyan-700' ?>">
                        <i data-lucide="<?= $isTugas ? 'clipboard-list' : 'book-open' ?>" class="w-3.5 h-3.5"></i>
                        <span><?= $isTugas ? 'Tugas' : 'Materi' ?></span>
                      </span>
                      <span aria-hidden="true">·</span>
                      <span class="font-semibold text-slate-700"><?= e((string)($mp['nama_mapel'] ?? 'Mata Pelajaran')) ?></span>
                      <?php if (!empty($m['kode_materi'])): ?>
                        <span aria-hidden="true">·</span>
                        <span class="font-mono text-[11px] tabular-nums"><?= e((string)$m['kode_materi']) ?></span>
                      <?php endif; ?>
                    </div>
                    <h4 class="font-display text-sm sm:text-base font-bold text-slate-900 leading-snug">
                      <?= e((string)($m['judul_materi'] ?? ('Konten #' . $idMateri))) ?>
                    </h4>
                    <div class="flex flex-wrap items-center gap-1.5 text-xs text-slate-500">
                      <i data-lucide="users" class="w-3.5 h-3.5 text-slate-400 shrink-0"></i>
                      <?php foreach ($grp['kelas_ids'] as $kid):
                        $klName = (string)($cbt2KelasMap[(string)$kid]['nama_kelas'] ?? (string)$kid);
                        $badgeDefault = $isTugas ? 'bg-violet-50 text-violet-800 border-violet-200' : 'bg-cyan-50 text-teal-800 border-cyan-200';
                        $badgeHighlight = $isTugas ? 'bg-violet-600 text-white border-violet-600' : 'bg-teal-600 text-white border-teal-600';
                      ?>
                        <span
                          class="cbt2-kjm-kelas-badge px-2 py-0.5 text-[11px] font-semibold rounded-md border <?= e($badgeDefault) ?>"
                          data-kelas-id="<?= (int)$kid ?>"
                          data-default-cls="<?= e($badgeDefault) ?>"
                          data-highlight-cls="<?= e($badgeHighlight) ?>"
                        >
                          Kelas <?= e($klName) ?>
                        </span>
                      <?php endforeach; ?>
                      <?php if ($guruDisplay !== ''): ?>
                        <span aria-hidden="true" class="mx-0.5">·</span>
                        <span><?= e($guruDisplay) ?></span>
                      <?php endif; ?>
                    </div>
                  </div>
                </div>

                <div class="flex items-center gap-1 shrink-0 self-end sm:self-center">
                  <button
                    type="button"
                    class="cbt2-kjm-edit-btn p-2 text-slate-500 hover:text-indigo-700 hover:bg-indigo-50 rounded-lg transition-colors cursor-pointer"
                    data-card-id="kjm-card-<?= e($groupKey) ?>"
                    data-kjm="<?= e($grp['kjm_ids'][0] ?? '') ?>"
                    data-kjm-list="<?= e($kjmIdsCsv) ?>"
                    data-materi="<?= $idMateri ?>"
                    data-kelas-list="<?= e($kelasIdsCsv) ?>"
                    data-date="<?= e($tglRaw) ?>"
                    title="Edit jadwal & kelas tujuan"
                  >
                    <i data-lucide="edit-3" class="w-4 h-4"></i>
                  </button>

                  <button type="button" class="cbt2-kjm-del-trigger p-2 text-slate-500 hover:text-rose-600 hover:bg-rose-50 rounded-lg transition-colors cursor-pointer" data-target="del-kjm-<?= e($groupKey) ?>" title="Hapus jadwal">
                    <i data-lucide="trash-2" class="w-4 h-4"></i>
                  </button>
                  <div id="del-kjm-<?= e($groupKey) ?>" class="hidden items-center gap-1 pl-1">
                    <form method="post" class="inline">
                      <input type="hidden" name="cbt2_action" value="delete_jadwal">
                      <input type="hidden" name="id_kjm_list" value="<?= e($kjmIdsCsv) ?>">
                      <button type="submit" class="px-2.5 py-1.5 text-[11px] font-semibold bg-rose-600 hover:bg-rose-700 text-white rounded-lg cursor-pointer whitespace-nowrap shrink-0">Hapus</button>
                    </form>
                    <button type="button" class="cbt2-kjm-del-cancel px-2 py-1.5 text-[11px] font-medium text-slate-600 hover:bg-slate-100 rounded-lg cursor-pointer" data-target="del-kjm-<?= e($groupKey) ?>">Batal</button>
                  </div>
                </div>
              </div>
            </article>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </section>
  </div>
</div>

<script>
(function () {
  var jenisFilter = 'all';
  var tabs = document.querySelectorAll('.cbt2-kjm-tab');
  var kelasFilter = document.getElementById('cbt2-kjm-filter-kelas');
  var searchInput = document.getElementById('cbt2-kjm-search');
  var cards = document.querySelectorAll('.cbt2-kjm-card');
  var listEl = document.getElementById('cbt2-kjm-list');
  var emptyFilterEl = document.getElementById('cbt2-kjm-empty-filter');
  var resetFilterBtn = document.getElementById('cbt2-kjm-reset-filter');

  function applyFilter() {
    var kl = kelasFilter ? kelasFilter.value : '0';
    var q = (searchInput ? searchInput.value : '').trim().toLowerCase();
    var visibleCount = 0;
    cards.forEach(function (card) {
      var matchJenis = jenisFilter === 'all' || card.getAttribute('data-jenis') === jenisFilter;
      var kList = (card.getAttribute('data-kelas-list') || '').split(',').filter(Boolean);
      var matchKelas = kl === '0' || kList.indexOf(kl) !== -1;
      var matchSearch = !q || (card.getAttribute('data-search') || '').indexOf(q) !== -1;
      var show = matchJenis && matchKelas && matchSearch;
      card.style.display = show ? '' : 'none';
      if (show) visibleCount++;
    });

    document.querySelectorAll('.cbt2-kjm-kelas-badge').forEach(function (badge) {
      var kid = badge.getAttribute('data-kelas-id') || '';
      var defCls = badge.getAttribute('data-default-cls') || '';
      var hiCls = badge.getAttribute('data-highlight-cls') || '';
      badge.className = 'cbt2-kjm-kelas-badge px-2 py-0.5 text-[11px] font-semibold rounded-md border ' + ((kl !== '0' && kid === kl) ? hiCls : defCls);
    });

    if (emptyFilterEl && listEl) {
      if (cards.length > 0 && visibleCount === 0) {
        emptyFilterEl.classList.remove('hidden');
        listEl.classList.add('hidden');
      } else {
        emptyFilterEl.classList.add('hidden');
        listEl.classList.remove('hidden');
      }
    }
  }

  tabs.forEach(function (tab) {
    tab.addEventListener('click', function () {
      jenisFilter = tab.getAttribute('data-kjm-tab') || 'all';
      tabs.forEach(function (t) {
        t.className = t === tab
          ? 'cbt2-kjm-tab px-2.5 py-1 text-xs font-semibold rounded-md bg-white text-slate-900 shadow-xs cursor-pointer whitespace-nowrap shrink-0 tabular-nums'
          : 'cbt2-kjm-tab px-2.5 py-1 text-xs font-semibold rounded-md text-slate-600 hover:text-slate-900 cursor-pointer whitespace-nowrap shrink-0 tabular-nums';
      });
      applyFilter();
    });
  });

  if (kelasFilter) kelasFilter.addEventListener('change', applyFilter);
  if (searchInput) searchInput.addEventListener('input', applyFilter);
  if (resetFilterBtn) {
    resetFilterBtn.addEventListener('click', function () {
      jenisFilter = 'all';
      tabs.forEach(function (t, i) {
        t.className = i === 0
          ? 'cbt2-kjm-tab px-2.5 py-1 text-xs font-semibold rounded-md bg-white text-slate-900 shadow-xs cursor-pointer whitespace-nowrap shrink-0 tabular-nums'
          : 'cbt2-kjm-tab px-2.5 py-1 text-xs font-semibold rounded-md text-slate-600 hover:text-slate-900 cursor-pointer whitespace-nowrap shrink-0 tabular-nums';
      });
      if (kelasFilter) kelasFilter.value = '0';
      if (searchInput) searchInput.value = '';
      applyFilter();
    });
  }

  var formTitle = document.getElementById('cbt2-kjm-form-title');
  var cancelBtn = document.getElementById('cbt2-kjm-cancel-edit');
  var cancelBottomBtn = document.getElementById('cbt2-kjm-cancel-bottom');
  var editIdInput = document.getElementById('cbt2-kjm-edit-id');
  var replaceIdsInput = document.getElementById('cbt2-kjm-replace-ids');
  var materiInput = document.getElementById('cbt2-kjm-materi');
  var dateInput = document.getElementById('cbt2-kjm-date');
  var submitBtn = document.getElementById('cbt2-kjm-submit-btn');
  var kelasCbs = document.querySelectorAll('.cbt2-kjm-kelas-cb');
  var kelasCountEl = document.getElementById('cbt2-kjm-kelas-count');
  var btnSelectAll = document.getElementById('cbt2-kjm-kelas-all');
  var btnClearAll = document.getElementById('cbt2-kjm-kelas-clear');

  function clearActiveCardRing() {
    cards.forEach(function (c) {
      var def = c.getAttribute('data-default-border') || 'border-cyan-200/90 hover:border-cyan-300';
      c.className = 'cbt2-kjm-card bg-white border ' + def + ' rounded-xl overflow-hidden shadow-xs transition-colors';
    });
  }

  function syncKelasUi() {
    var checkedCount = 0;
    kelasCbs.forEach(function (cb) {
      var lbl = cb.closest('.cbt2-kjm-kelas-label');
      if (cb.checked) {
        checkedCount++;
        if (lbl) lbl.className = 'cbt2-kjm-kelas-label flex items-center gap-2 px-2.5 py-1.5 rounded-lg border text-xs font-medium cursor-pointer transition-colors select-none bg-teal-50 border-teal-400 text-teal-900 shadow-2xs';
      } else {
        if (lbl) lbl.className = 'cbt2-kjm-kelas-label flex items-center gap-2 px-2.5 py-1.5 rounded-lg border text-xs font-medium cursor-pointer transition-colors select-none bg-white border-slate-200 text-slate-700 hover:border-teal-300 hover:bg-teal-50/40';
      }
    });
    if (kelasCountEl) kelasCountEl.textContent = '(' + checkedCount + '/' + kelasCbs.length + ')';
    if (submitBtn) {
      var span = submitBtn.querySelector('span');
      var isEditing = editIdInput && editIdInput.value !== '';
      if (span) {
        if (isEditing) {
          span.textContent = checkedCount > 1 ? ('Simpan (' + checkedCount + ' Kelas)') : 'Simpan Perubahan';
        } else {
          span.textContent = checkedCount > 1 ? ('Jadwalkan (' + checkedCount + ' Kelas)') : 'Jadwalkan';
        }
      }
    }
  }

  kelasCbs.forEach(function (cb) {
    cb.addEventListener('change', syncKelasUi);
  });
  if (btnSelectAll) {
    btnSelectAll.addEventListener('click', function () {
      kelasCbs.forEach(function (cb) { cb.checked = true; });
      syncKelasUi();
    });
  }
  if (btnClearAll) {
    btnClearAll.addEventListener('click', function () {
      kelasCbs.forEach(function (cb) { cb.checked = false; });
      syncKelasUi();
    });
  }
  syncKelasUi();

  document.querySelectorAll('.cbt2-kjm-quick-date').forEach(function (btn) {
    btn.addEventListener('click', function () {
      if (dateInput) dateInput.value = btn.getAttribute('data-quick-date') || '';
    });
  });

  function resetForm() {
    if (editIdInput) editIdInput.value = '';
    if (replaceIdsInput) replaceIdsInput.value = '';
    if (formTitle) formTitle.textContent = 'Atur Jadwal Baru';
    if (cancelBtn) cancelBtn.classList.add('hidden');
    if (cancelBottomBtn) cancelBottomBtn.classList.add('hidden');
    clearActiveCardRing();
    syncKelasUi();
  }

  if (cancelBtn) cancelBtn.addEventListener('click', resetForm);
  if (cancelBottomBtn) cancelBottomBtn.addEventListener('click', resetForm);

  document.querySelectorAll('.cbt2-kjm-edit-btn').forEach(function (btn) {
    btn.addEventListener('click', function () {
      if (editIdInput) editIdInput.value = btn.getAttribute('data-kjm') || '';
      if (replaceIdsInput) replaceIdsInput.value = btn.getAttribute('data-kjm-list') || '';
      if (materiInput) materiInput.value = btn.getAttribute('data-materi') || '';
      var targetList = (btn.getAttribute('data-kelas-list') || '').split(',').filter(Boolean);
      kelasCbs.forEach(function (cb) {
        cb.checked = targetList.indexOf(cb.value) !== -1;
      });
      if (dateInput) dateInput.value = btn.getAttribute('data-date') || '';
      if (formTitle) formTitle.textContent = 'Edit Jadwal Tayang';
      if (cancelBtn) cancelBtn.classList.remove('hidden');
      if (cancelBottomBtn) cancelBottomBtn.classList.remove('hidden');
      clearActiveCardRing();
      var cardId = btn.getAttribute('data-card-id') || '';
      var activeCard = cardId ? document.getElementById(cardId) : null;
      if (activeCard) {
        activeCard.className = 'cbt2-kjm-card bg-white border border-teal-500 ring-2 ring-teal-200/70 rounded-xl overflow-hidden shadow-xs transition-colors';
      }
      syncKelasUi();
      window.scrollTo({ top: 0, behavior: 'smooth' });
    });
  });

  document.querySelectorAll('.cbt2-kjm-del-trigger').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var box = document.getElementById(btn.getAttribute('data-target') || '');
      if (box) {
        btn.classList.add('hidden');
        box.classList.remove('hidden');
        box.classList.add('flex');
      }
    });
  });

  document.querySelectorAll('.cbt2-kjm-del-cancel').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var id = btn.getAttribute('data-target') || '';
      var box = document.getElementById(id);
      var trig = document.querySelector('.cbt2-kjm-del-trigger[data-target="' + id + '"]');
      if (box) {
        box.classList.add('hidden');
        box.classList.remove('flex');
      }
      if (trig) trig.classList.remove('hidden');
    });
  });
})();
</script>
