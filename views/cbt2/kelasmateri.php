<?php
declare(strict_types=1);

/**
 * Modul: Materi E-Learning
 * File: views/cbt2/kelasmateri.php
 */

$subjectThemes = [
    ['bar' => 'from-cyan-500 via-sky-500 to-indigo-600', 'icon' => 'from-cyan-600 to-blue-600', 'border' => 'border-sky-200/90 hover:border-sky-300', 'text' => 'text-sky-700', 'soft' => 'bg-sky-50/60'],
    ['bar' => 'from-violet-500 via-purple-500 to-fuchsia-600', 'icon' => 'from-violet-600 to-fuchsia-600', 'border' => 'border-violet-200/90 hover:border-violet-300', 'text' => 'text-violet-700', 'soft' => 'bg-violet-50/60'],
    ['bar' => 'from-emerald-500 via-teal-500 to-cyan-600', 'icon' => 'from-emerald-600 to-teal-600', 'border' => 'border-emerald-200/90 hover:border-emerald-300', 'text' => 'text-emerald-700', 'soft' => 'bg-emerald-50/60'],
    ['bar' => 'from-amber-500 via-orange-500 to-rose-500', 'icon' => 'from-amber-500 to-orange-600', 'border' => 'border-amber-200/90 hover:border-amber-300', 'text' => 'text-amber-700', 'soft' => 'bg-amber-50/60'],
    ['bar' => 'from-rose-500 via-pink-500 to-fuchsia-600', 'icon' => 'from-rose-500 to-pink-600', 'border' => 'border-rose-200/90 hover:border-rose-300', 'text' => 'text-rose-700', 'soft' => 'bg-rose-50/60'],
    ['bar' => 'from-indigo-500 via-blue-600 to-cyan-500', 'icon' => 'from-indigo-600 to-blue-600', 'border' => 'border-indigo-200/90 hover:border-indigo-300', 'text' => 'text-indigo-700', 'soft' => 'bg-indigo-50/60'],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $cbt2IsStaff) {
    $action = (string)($_POST['cbt2_action'] ?? '');
    if ($action === 'save_materi') {
        $judul = trim((string)($_POST['judul_materi'] ?? ''));
        $editId = (int)($_POST['id_materi'] ?? 0);
        if ($judul === '') {
            $cbt2FlashMsg = 'Judul materi tidak boleh kosong.';
            $cbt2FlashType = 'error';
        } else {
            $rows = is_array($cbt2Db['kelas_materi'] ?? null) ? $cbt2Db['kelas_materi'] : [];
            $idMapel = (int)($_POST['id_mapel'] ?? 8);
            $idGuru = (int)($_POST['id_guru'] ?? 1);
            $namaGuru = trim((string)($_POST['nama_guru'] ?? ''));
            $mapelRow = $cbt2MapelMap[(string)$idMapel] ?? [];
            $kodeMapel = (string)($mapelRow['kode'] ?? 'MP');
            $rawKelas = is_array($_POST['materi_kelas'] ?? null) ? $_POST['materi_kelas'] : [1];
            $kelasIds = array_values(array_unique(array_filter(array_map('intval', $rawKelas), static fn(int $v): bool => $v > 0)));
            if (count($kelasIds) === 0) {
                $kelasIds = [1];
            }
            $isi = trim((string)($_POST['isi_materi'] ?? ''));
            $linkFile = trim((string)($_POST['link_file'] ?? ''));
            $status = (int)($_POST['status'] ?? 1) === 0 ? 0 : 1;
            $nowTs = date('Y-m-d H:i:s');

            if ($editId > 0) {
                foreach ($rows as &$row) {
                    if ((int)($row['id_materi'] ?? 0) === $editId) {
                        $row['judul_materi'] = $judul;
                        $row['isi_materi'] = $isi;
                        $row['id_mapel'] = $idMapel;
                        $row['kode_mapel'] = $kodeMapel;
                        $row['id_guru'] = $idGuru;
                        $row['nama_guru'] = $namaGuru;
                        $row['materi_kelas'] = $kelasIds;
                        $row['link_file'] = $linkFile;
                        $row['status'] = $status;
                        $row['updated_on'] = $nowTs;
                        break;
                    }
                }
                unset($row);
                $cbt2FlashMsg = 'Materi berhasil diperbarui.';
            } else {
                $newId = cbt2NextId($rows, 'id_materi');
                $rows[] = [
                    'id_materi' => $newId,
                    'id_tp' => (int)($cbt2ActiveTp['id_tp'] ?? 3),
                    'id_smt' => (int)($cbt2ActiveSmt['id_smt'] ?? 1),
                    'kode_materi' => 'MAT-' . $kodeMapel . '-' . str_pad((string)$newId, 2, '0', STR_PAD_LEFT),
                    'id_guru' => $idGuru,
                    'nama_guru' => $namaGuru,
                    'materi_kelas' => $kelasIds,
                    'id_mapel' => $idMapel,
                    'kode_mapel' => $kodeMapel,
                    'judul_materi' => $judul,
                    'isi_materi' => $isi,
                    'file' => [],
                    'link_file' => $linkFile,
                    'tgl_mulai' => $nowTs,
                    'created_on' => $nowTs,
                    'updated_on' => $nowTs,
                    'status' => $status,
                    'youtube' => '',
                    'jenis' => 1,
                ];
                $cbt2FlashMsg = 'Materi baru berhasil ditambahkan.';
            }
            $cbt2Db['kelas_materi'] = $rows;
            cbt2SaveDb($cbt2Db);
        }
    } elseif ($action === 'toggle_status') {
        $id = (int)($_POST['id_materi'] ?? 0);
        $rows = is_array($cbt2Db['kelas_materi'] ?? null) ? $cbt2Db['kelas_materi'] : [];
        foreach ($rows as &$row) {
            if ((int)($row['id_materi'] ?? 0) === $id) {
                $row['status'] = ((int)($row['status'] ?? 1) === 0) ? 1 : 0;
                $row['updated_on'] = date('Y-m-d H:i:s');
                $cbt2FlashMsg = $row['status'] === 1 ? 'Konten diaktifkan dan siap tayang.' : 'Konten diubah menjadi nonaktif.';
                break;
            }
        }
        unset($row);
        $cbt2Db['kelas_materi'] = $rows;
        cbt2SaveDb($cbt2Db);
    } elseif ($action === 'delete_materi') {
        $id = (int)($_POST['id_materi'] ?? 0);
        $removedMat = array_values(array_filter(
            $cbt2Db['kelas_materi'] ?? [],
            static fn(array $r): bool => (int)($r['id_materi'] ?? 0) === $id
        ));
        $removedJadwal = array_values(array_filter(
            $cbt2Db['kelas_jadwal_materi'] ?? [],
            static fn(array $k): bool => (int)($k['id_materi'] ?? 0) === $id
        ));
        if (count($removedMat) > 0 && function_exists('cbt2ArchiveDeleted')) {
            cbt2ArchiveDeleted(
                'CBT 2 - Materi',
                (string)($removedMat[0]['judul_materi'] ?? ($removedMat[0]['kode_materi'] ?? ('Materi #' . $id))),
                count($removedJadwal) . ' jadwal materi terkait',
                ['kelas_materi' => $removedMat, 'kelas_jadwal_materi' => $removedJadwal],
                (string)($cbt2Role ?? 'admin')
            );
        }
        $cbt2Db['kelas_materi'] = array_values(array_filter(
            $cbt2Db['kelas_materi'] ?? [],
            static fn(array $r): bool => (int)($r['id_materi'] ?? 0) !== $id
        ));
        $cbt2Db['kelas_jadwal_materi'] = array_values(array_filter(
            $cbt2Db['kelas_jadwal_materi'] ?? [],
            static fn(array $k): bool => (int)($k['id_materi'] ?? 0) !== $id
        ));
        cbt2SaveDb($cbt2Db);
        $cbt2FlashMsg = 'Materi berhasil dipindahkan ke Arsip Data Terhapus.';
    }
}

$materiList = array_values(array_filter(
    $cbt2Db['kelas_materi'] ?? [],
    static fn(array $m): bool => (int)($m['jenis'] ?? 1) === 1
));
$jadwalList = is_array($cbt2Db['kelas_jadwal_materi'] ?? null) ? $cbt2Db['kelas_jadwal_materi'] : [];
$logList = is_array($cbt2Db['log_materi'] ?? null) ? $cbt2Db['log_materi'] : [];
$kelasList = is_array($cbt2Db['master_kelas'] ?? null) ? $cbt2Db['master_kelas'] : [];
$mapelList = array_values(array_filter(
    $cbt2Db['master_mapel'] ?? [],
    static fn(array $m): bool => (int)($m['status'] ?? 1) === 1
));
$defaultMapelId = (int)($mapelList[0]['id_mapel'] ?? 8);
$defaultKelasId = (int)($kelasList[0]['id_kelas'] ?? 1);

$totalMateri = count($materiList);
$aktifMateri = 0;
$scheduledMateriIds = [];
foreach ($jadwalList as $jm) {
    $scheduledMateriIds[(int)($jm['id_materi'] ?? 0)] = true;
}
$terjadwalMateri = 0;
foreach ($materiList as $m) {
    if ((int)($m['status'] ?? 1) !== 0) {
        $aktifMateri++;
    }
    if (isset($scheduledMateriIds[(int)($m['id_materi'] ?? 0)])) {
        $terjadwalMateri++;
    }
}

$heroRightHtml = '<div class="flex flex-wrap items-center gap-2.5 shrink-0">'
    . '<div class="grid grid-cols-3 gap-2">'
    . '<div class="rounded-xl bg-white/15 backdrop-blur-xs border border-white/25 px-3 py-2 text-center min-w-[78px]">'
    . '<div class="text-lg sm:text-xl font-extrabold tabular-nums text-white">' . $totalMateri . '</div>'
    . '<div class="text-[11px] font-medium text-white/85 mt-0.5">Total Materi</div></div>'
    . '<div class="rounded-xl bg-white/15 backdrop-blur-xs border border-white/25 px-3 py-2 text-center min-w-[78px]">'
    . '<div class="text-lg sm:text-xl font-extrabold tabular-nums text-white">' . $aktifMateri . '</div>'
    . '<div class="text-[11px] font-medium text-white/85 mt-0.5">Aktif / Tayang</div></div>'
    . '<div class="rounded-xl bg-white/15 backdrop-blur-xs border border-white/25 px-3 py-2 text-center min-w-[78px]">'
    . '<div class="text-lg sm:text-xl font-extrabold tabular-nums text-white">' . $terjadwalMateri . '</div>'
    . '<div class="text-[11px] font-medium text-white/85 mt-0.5">Terjadwal</div></div>'
    . '</div>'
    . ($cbt2IsStaff
        ? '<button type="button" id="cbt2-materi-open-create" class="px-3.5 py-2.5 bg-white text-slate-900 hover:bg-slate-50 text-xs font-bold rounded-xl inline-flex items-center gap-1.5 shadow-sm transition-colors cursor-pointer whitespace-nowrap shrink-0">'
            . '<i data-lucide="plus" class="w-4 h-4"></i><span>Tambah Materi</span></button>'
        : '')
    . '</div>';
?>
<div class="space-y-3">
  <?= cbt2RenderHero(
      'Materi Belajar CBT 2',
      'Susun bahan ajar digital, lampirkan tautan referensi, dan distribusikan langsung ke kelas tujuan.',
      'Ujian CBT 2 · Data E-Learning',
      'from-cyan-600 via-sky-600 to-indigo-600',
      $heroRightHtml,
      'book-open'
  ) ?>
  <?= cbt2RenderFlash($cbt2FlashMsg, $cbt2FlashType) ?>

  <!-- Filter & Search Bar -->
  <section class="bg-white border border-slate-200 rounded-xl p-3 shadow-xs space-y-2.5 cbt2-fade-up cbt2-stagger-1">
    <div class="flex flex-wrap items-center justify-between gap-2.5">
      <div class="flex flex-wrap items-center gap-1 p-1 bg-slate-100 rounded-xl" id="cbt2-materi-status-tabs">
        <button type="button" data-status-tab="all" class="cbt2-m-tab px-3 py-1.5 text-xs font-semibold rounded-lg bg-white text-slate-900 shadow-xs cursor-pointer whitespace-nowrap shrink-0 tabular-nums">Semua (<?= $totalMateri ?>)</button>
        <button type="button" data-status-tab="1" class="cbt2-m-tab px-3 py-1.5 text-xs font-semibold rounded-lg text-slate-600 hover:text-slate-900 cursor-pointer whitespace-nowrap shrink-0 tabular-nums">Aktif (<?= $aktifMateri ?>)</button>
        <button type="button" data-status-tab="0" class="cbt2-m-tab px-3 py-1.5 text-xs font-semibold rounded-lg text-slate-600 hover:text-slate-900 cursor-pointer whitespace-nowrap shrink-0 tabular-nums">Nonaktif (<?= $totalMateri - $aktifMateri ?>)</button>
      </div>
      <div class="flex flex-wrap items-center gap-2 flex-1 justify-end min-w-[240px]">
        <select id="cbt2-materi-filter-mapel" class="px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-sky-500">
          <option value="0">Semua Mapel</option>
          <?php foreach ($mapelList as $mp): ?>
            <option value="<?= (int)($mp['id_mapel'] ?? 0) ?>"><?= e((string)($mp['nama_mapel'] ?? '-')) ?></option>
          <?php endforeach; ?>
        </select>
        <select id="cbt2-materi-filter-kelas" class="px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-sky-500">
          <option value="0">Semua Kelas</option>
          <?php foreach ($kelasList as $kl): ?>
            <option value="<?= (int)($kl['id_kelas'] ?? 0) ?>">Kelas <?= e((string)($kl['nama_kelas'] ?? '-')) ?></option>
          <?php endforeach; ?>
        </select>
        <div class="relative flex-1 min-w-[200px] max-w-xs">
          <i data-lucide="search" class="w-3.5 h-3.5 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none"></i>
          <input type="text" id="cbt2-materi-search" placeholder="Cari materi, kode, atau guru..." class="w-full pl-8 pr-3 py-2 text-xs bg-slate-50 focus:bg-white border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-sky-500">
        </div>
      </div>
    </div>
  </section>

  <!-- Cards Grid -->
  <?php if ($totalMateri === 0): ?>
    <div class="bg-white border border-dashed border-sky-300 rounded-xl p-4 text-center space-y-2 cbt2-fade-up cbt2-stagger-2">
      <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-cyan-600 via-sky-600 to-indigo-600 text-white mx-auto flex items-center justify-center shadow-xs">
        <i data-lucide="book-open" class="w-5 h-5"></i>
      </div>
      <h3 class="font-display text-sm font-bold text-slate-900">Belum Ada Materi</h3>
      <p class="text-xs text-slate-500 max-w-md mx-auto leading-relaxed">Mulai buat materi belajar baru agar dapat dijadwalkan dan diakses langsung oleh siswa.</p>
      <?php if ($cbt2IsStaff): ?>
        <button type="button" id="cbt2-materi-open-empty" class="px-3.5 py-2 text-xs font-semibold text-white bg-sky-600 hover:bg-sky-700 rounded-lg inline-flex items-center gap-1.5 cursor-pointer">
          <i data-lucide="plus" class="w-3.5 h-3.5"></i>
          <span>Tambah Materi Pertama</span>
        </button>
      <?php endif; ?>
    </div>
  <?php else: ?>
    <div id="cbt2-materi-empty-filter" class="hidden bg-white border border-slate-200 rounded-xl p-3.5 text-center space-y-2.5">
      <p class="text-xs text-slate-600">Tidak ada materi yang sesuai dengan filter atau kata kunci pencarian.</p>
      <button type="button" id="cbt2-materi-reset-filter" class="px-3 py-1.5 text-xs font-semibold text-sky-800 bg-sky-50 hover:bg-sky-100 border border-sky-200 rounded-lg inline-flex items-center gap-1.5 cursor-pointer">
        <i data-lucide="rotate-ccw" class="w-3.5 h-3.5"></i>
        <span>Reset Filter</span>
      </button>
    </div>

    <div id="cbt2-materi-grid" class="grid grid-cols-1 xl:grid-cols-2 gap-3 cbt2-fade-up cbt2-stagger-2">
      <?php foreach ($materiList as $m):
        $idMateri = (int)($m['id_materi'] ?? 0);
        $idMapel = (int)($m['id_mapel'] ?? 0);
        $idGuru = (int)($m['id_guru'] ?? 0);
        $statusVal = ((int)($m['status'] ?? 1) === 0) ? 0 : 1;
        $mp = $cbt2MapelMap[(string)$idMapel] ?? [];
        $g = $cbt2GuruMap[(string)$idGuru] ?? [];
        $guruDisplay = trim((string)($m['nama_guru'] ?? '')) ?: (string)($g['nama_guru'] ?? 'Guru Pengampu');
        $guruEditVal = trim((string)($m['nama_guru'] ?? '')) ?: (string)($g['nama_guru'] ?? '');
        $theme = $subjectThemes[abs($idMapel) % count($subjectThemes)];
        $targetKelasIds = is_array($m['materi_kelas'] ?? null) ? array_map('intval', $m['materi_kelas']) : [];
        $kelasNames = [];
        foreach ($targetKelasIds as $kid) {
            if (isset($cbt2KelasMap[(string)$kid])) {
                $kelasNames[] = (string)$cbt2KelasMap[(string)$kid]['nama_kelas'];
            }
        }
        $matSchedules = array_values(array_filter($jadwalList, static fn(array $jm): bool => (int)($jm['id_materi'] ?? 0) === $idMateri));
        $schedDates = array_map(static fn(array $jm): string => (string)($jm['jadwal_materi'] ?? ''), $matSchedules);
        $schedIdsMap = [];
        foreach ($matSchedules as $msItem) {
            $schedIdsMap[(string)($msItem['id_kjm'] ?? '')] = true;
        }
        $actCount = 0;
        foreach ($logList as $lg) {
            $lid = (string)($lg['id_materi'] ?? '');
            if ($lid === 'materi-' . $idMateri || str_starts_with($lid, 'kjm-' . $idMateri . '-') || isset($schedIdsMap[$lid])) {
                $actCount++;
            }
        }
        $linkFile = trim((string)($m['link_file'] ?? ''));
        $searchHaystack = strtolower(
            (string)($m['judul_materi'] ?? '') . ' '
            . (string)($m['kode_materi'] ?? '') . ' '
            . (string)($mp['nama_mapel'] ?? '') . ' '
            . $guruDisplay . ' '
            . strip_tags((string)($m['isi_materi'] ?? ''))
        );
      ?>
        <article
          class="cbt2-materi-card bg-white border <?= e($theme['border']) ?> rounded-xl overflow-hidden shadow-xs flex flex-col justify-between transition-colors"
          data-mapel="<?= $idMapel ?>"
          data-kelas="<?= e(implode(',', $targetKelasIds)) ?>"
          data-status="<?= $statusVal ?>"
          data-search="<?= e($searchHaystack) ?>"
        >
          <div>
            <div class="h-1 w-full bg-gradient-to-r <?= e($theme['bar']) ?>"></div>
            <div class="p-3 sm:p-3.5 space-y-2.5">
              <div class="flex items-start justify-between gap-3">
                <div class="flex items-start gap-3 min-w-0">
                  <div class="w-10 h-10 rounded-xl bg-gradient-to-br <?= e($theme['icon']) ?> text-white flex items-center justify-center shrink-0 shadow-xs">
                    <i data-lucide="book-open" class="w-5 h-5"></i>
                  </div>
                  <div class="min-w-0 space-y-1">
                    <div class="flex flex-wrap items-center gap-x-2 gap-y-0.5 text-xs text-slate-500">
                      <span class="font-bold <?= e($theme['text']) ?>"><?= e((string)($mp['nama_mapel'] ?? 'Mata Pelajaran')) ?></span>
                      <span aria-hidden="true">·</span>
                      <span class="font-mono text-[11px] text-slate-600 tabular-nums"><?= e((string)($m['kode_materi'] ?? '-')) ?></span>
                      <span aria-hidden="true">·</span>
                      <span class="font-semibold <?= $statusVal === 1 ? 'text-emerald-700' : 'text-amber-700' ?>"><?= $statusVal === 1 ? 'Aktif' : 'Nonaktif' ?></span>
                    </div>
                    <h3 class="font-display text-base font-bold text-slate-900 leading-snug"><?= e((string)($m['judul_materi'] ?? '-')) ?></h3>
                    <div class="flex flex-wrap items-center gap-x-2 gap-y-0.5 text-xs text-slate-500 tabular-nums">
                      <span><?= e($guruDisplay) ?></span>
                      <span aria-hidden="true">·</span>
                      <span><?= e(cbt2FormatDateId((string)($m['tgl_mulai'] ?? $m['created_on'] ?? ''))) ?></span>
                    </div>
                  </div>
                </div>

                <?php if ($cbt2IsStaff): ?>
                  <div class="flex items-center gap-1 shrink-0">
                    <form method="post" class="inline">
                      <input type="hidden" name="cbt2_action" value="toggle_status">
                      <input type="hidden" name="id_materi" value="<?= $idMateri ?>">
                      <button type="submit" title="<?= $statusVal === 1 ? 'Nonaktifkan konten' : 'Aktifkan konten' ?>" class="p-2 text-slate-500 hover:text-emerald-700 hover:bg-emerald-50 rounded-lg transition-colors cursor-pointer">
                        <i data-lucide="<?= $statusVal === 1 ? 'eye' : 'eye-off' ?>" class="w-4 h-4"></i>
                      </button>
                    </form>
                    <button
                      type="button"
                      class="cbt2-materi-edit-btn p-2 text-slate-500 hover:text-indigo-700 hover:bg-indigo-50 rounded-lg transition-colors cursor-pointer"
                      data-id="<?= $idMateri ?>"
                      data-judul="<?= e((string)($m['judul_materi'] ?? '')) ?>"
                      data-mapel="<?= $idMapel ?>"
                      data-guru="<?= $idGuru ?>"
                      data-nama-guru="<?= e($guruEditVal) ?>"
                      data-status="<?= $statusVal ?>"
                      data-link="<?= e($linkFile) ?>"
                      data-isi="<?= e((string)($m['isi_materi'] ?? '')) ?>"
                      data-kelas="<?= e(implode(',', $targetKelasIds)) ?>"
                      title="Edit materi"
                    >
                      <i data-lucide="edit-3" class="w-4 h-4"></i>
                    </button>

                    <button type="button" class="cbt2-m-del-trigger p-2 text-slate-500 hover:text-rose-600 hover:bg-rose-50 rounded-lg transition-colors cursor-pointer" data-target="del-materi-<?= $idMateri ?>" title="Hapus materi">
                      <i data-lucide="trash-2" class="w-4 h-4"></i>
                    </button>
                    <div id="del-materi-<?= $idMateri ?>" class="hidden items-center gap-1 pl-1">
                      <form method="post" class="inline">
                        <input type="hidden" name="cbt2_action" value="delete_materi">
                        <input type="hidden" name="id_materi" value="<?= $idMateri ?>">
                        <button type="submit" class="px-2.5 py-1.5 text-[11px] font-semibold bg-rose-600 hover:bg-rose-700 text-white rounded-lg cursor-pointer whitespace-nowrap shrink-0">Hapus</button>
                      </form>
                      <button type="button" class="cbt2-m-del-cancel px-2 py-1.5 text-[11px] font-medium text-slate-600 hover:bg-slate-100 rounded-lg cursor-pointer" data-target="del-materi-<?= $idMateri ?>">Batal</button>
                    </div>
                  </div>
                <?php endif; ?>
              </div>

              <div class="text-sm text-slate-700 leading-relaxed prose prose-sm max-w-none">
                <?= strip_tags((string)($m['isi_materi'] ?? '')) !== '' ? e(strip_tags((string)($m['isi_materi'] ?? ''))) : '<span class="text-slate-400">Tidak ada deskripsi tambahan.</span>' ?>
              </div>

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
                  <span>Kelas: <strong class="text-slate-800"><?= count($kelasNames) > 0 ? e(implode(', ', $kelasNames)) : 'Semua Kelas' ?></strong></span>
                </span>
                <span class="inline-flex items-center gap-1.5 tabular-nums">
                  <i data-lucide="calendar" class="w-3.5 h-3.5 text-slate-400"></i>
                  <span>Jadwal Tayang: <strong class="text-slate-800"><?= count($schedDates) > 0 ? e(implode(', ', array_slice($schedDates, 0, 2))) : 'Belum dijadwalkan' ?></strong></span>
                </span>
                <span class="tabular-nums text-slate-500">· <?= $actCount ?> aktivitas siswa</span>
              </div>
            </div>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>

<?php if ($cbt2IsStaff): ?>
  <!-- Modal Tambah / Edit Materi -->
  <div id="cbt2-materi-modal" class="fixed inset-0 bg-slate-900/55 backdrop-blur-[2px] z-50 hidden items-center justify-center p-4">
    <div class="bg-white rounded-2xl border border-slate-200 max-w-xl w-full overflow-hidden shadow-xl">
      <div class="bg-gradient-to-r from-cyan-600 via-sky-600 to-indigo-600 px-6 py-4 text-white flex items-center justify-between">
        <div class="flex items-center gap-2.5">
          <i data-lucide="book-open" class="w-5 h-5"></i>
          <h3 id="cbt2-materi-form-title" class="font-display text-base font-bold">Tambah Materi Baru</h3>
        </div>
        <button type="button" id="cbt2-materi-close-modal" class="p-1.5 rounded-lg bg-white/15 hover:bg-white/25 text-white cursor-pointer" title="Tutup">
          <i data-lucide="x" class="w-4 h-4"></i>
        </button>
      </div>

      <form method="post" id="cbt2-materi-form" class="p-4 space-y-4 max-h-[82vh] overflow-y-auto">
        <input type="hidden" name="cbt2_action" value="save_materi">
        <input type="hidden" name="id_materi" id="cbt2-materi-edit-id" value="0">

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
          <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Mata Pelajaran</label>
            <select name="id_mapel" id="cbt2-materi-mapel" class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-300 rounded-xl">
              <?php foreach ($mapelList as $mp): ?>
                <option value="<?= (int)($mp['id_mapel'] ?? 0) ?>"><?= e((string)($mp['nama_mapel'] ?? '-')) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Guru Pengampu</label>
            <input type="hidden" name="id_guru" id="cbt2-materi-guru-id" value="1">
            <input type="text" name="nama_guru" id="cbt2-materi-guru" placeholder="Ketik nama guru pengampu..." class="w-full px-3.5 py-2 text-xs bg-white border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-sky-500">
          </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
          <div class="sm:col-span-2">
            <label class="block text-xs font-semibold text-slate-700 mb-1">Judul Materi</label>
            <input type="text" name="judul_materi" id="cbt2-materi-judul" required placeholder="Contoh: Pengantar Aljabar Dasar" class="w-full px-3.5 py-2 text-xs bg-white border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-sky-500">
          </div>
          <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Status Tayang</label>
            <select name="status" id="cbt2-materi-status" class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-300 rounded-xl">
              <option value="1">Aktif</option>
              <option value="0">Nonaktif / Draft</option>
            </select>
          </div>
        </div>

        <div>
          <label class="block text-xs font-semibold text-slate-700 mb-1">Isi / Instruksi Pembelajaran</label>
          <textarea name="isi_materi" id="cbt2-materi-isi" rows="4" required placeholder="Tuliskan ringkasan materi atau petunjuk belajar..." class="w-full px-3.5 py-2 text-xs bg-white border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-sky-500 leading-relaxed"></textarea>
        </div>

        <div>
          <label class="block text-xs font-semibold text-slate-700 mb-1">Tautan Referensi / Video (Opsional)</label>
          <input type="url" name="link_file" id="cbt2-materi-link" placeholder="https://..." class="w-full px-3.5 py-2 text-xs bg-white border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-sky-500">
        </div>

        <div>
          <label class="block text-xs font-semibold text-slate-700 mb-1.5">Kelas Target</label>
          <div class="flex flex-wrap gap-2">
            <?php foreach ($kelasList as $idx => $kl):
              $kid = (int)($kl['id_kelas'] ?? 0);
            ?>
              <label class="cbt2-materi-kelas-pill flex items-center gap-1.5 text-xs border px-3 py-1.5 rounded-xl cursor-pointer transition-colors <?= $idx === 0 ? 'bg-sky-50 border-sky-300 text-sky-900 font-semibold' : 'bg-white border-slate-200 text-slate-700 hover:bg-slate-50' ?>">
                <input type="checkbox" name="materi_kelas[]" class="cbt2-materi-kelas-cb" value="<?= $kid ?>" <?= $idx === 0 ? 'checked' : '' ?>>
                <span><?= e((string)($kl['nama_kelas'] ?? '-')) ?></span>
              </label>
            <?php endforeach; ?>
          </div>
        </div>

        <div class="flex justify-end gap-2 pt-3 border-t border-slate-200">
          <button type="button" id="cbt2-materi-cancel-edit" class="px-4 py-2 text-xs font-semibold text-slate-700 bg-slate-100 hover:bg-slate-200 rounded-xl cursor-pointer">Batal</button>
          <button type="submit" id="cbt2-materi-submit-btn" class="px-4 py-2 text-xs font-semibold text-white rounded-xl inline-flex items-center gap-1.5 cursor-pointer bg-gradient-to-r from-cyan-600 via-sky-600 to-indigo-600">
            <i data-lucide="check" class="w-3.5 h-3.5"></i>
            <span>Simpan</span>
          </button>
        </div>
      </form>
    </div>
  </div>
<?php endif; ?>

<script>
(function () {
  var statusFilter = 'all';
  var tabs = document.querySelectorAll('.cbt2-m-tab');
  var mapelFilter = document.getElementById('cbt2-materi-filter-mapel');
  var kelasFilter = document.getElementById('cbt2-materi-filter-kelas');
  var searchInput = document.getElementById('cbt2-materi-search');
  var cards = document.querySelectorAll('.cbt2-materi-card');
  var gridEl = document.getElementById('cbt2-materi-grid');
  var emptyFilterEl = document.getElementById('cbt2-materi-empty-filter');
  var resetFilterBtn = document.getElementById('cbt2-materi-reset-filter');

  function applyFilter() {
    var mp = mapelFilter ? mapelFilter.value : '0';
    var kl = kelasFilter ? kelasFilter.value : '0';
    var q = (searchInput ? searchInput.value : '').trim().toLowerCase();
    var visibleCount = 0;
    cards.forEach(function (card) {
      var matchStatus = statusFilter === 'all' || card.getAttribute('data-status') === statusFilter;
      var matchMapel = mp === '0' || card.getAttribute('data-mapel') === mp;
      var kelasCsv = (card.getAttribute('data-kelas') || '').split(',').filter(Boolean);
      var matchKelas = kl === '0' || kelasCsv.indexOf(kl) !== -1;
      var matchSearch = !q || (card.getAttribute('data-search') || '').indexOf(q) !== -1;
      var show = matchStatus && matchMapel && matchKelas && matchSearch;
      card.style.display = show ? '' : 'none';
      if (show) visibleCount++;
    });
    if (emptyFilterEl && gridEl) {
      if (cards.length > 0 && visibleCount === 0) {
        emptyFilterEl.classList.remove('hidden');
        gridEl.classList.add('hidden');
      } else {
        emptyFilterEl.classList.add('hidden');
        gridEl.classList.remove('hidden');
      }
    }
  }

  tabs.forEach(function (tab) {
    tab.addEventListener('click', function () {
      statusFilter = tab.getAttribute('data-status-tab') || 'all';
      tabs.forEach(function (t) {
        t.className = t === tab
          ? 'cbt2-m-tab px-3 py-1.5 text-xs font-semibold rounded-lg bg-white text-slate-900 shadow-xs cursor-pointer whitespace-nowrap shrink-0 tabular-nums'
          : 'cbt2-m-tab px-3 py-1.5 text-xs font-semibold rounded-lg text-slate-600 hover:text-slate-900 cursor-pointer whitespace-nowrap shrink-0 tabular-nums';
      });
      applyFilter();
    });
  });

  if (mapelFilter) mapelFilter.addEventListener('change', applyFilter);
  if (kelasFilter) kelasFilter.addEventListener('change', applyFilter);
  if (searchInput) searchInput.addEventListener('input', applyFilter);
  if (resetFilterBtn) {
    resetFilterBtn.addEventListener('click', function () {
      statusFilter = 'all';
      tabs.forEach(function (t, i) {
        t.className = i === 0
          ? 'cbt2-m-tab px-3 py-1.5 text-xs font-semibold rounded-lg bg-white text-slate-900 shadow-xs cursor-pointer whitespace-nowrap shrink-0 tabular-nums'
          : 'cbt2-m-tab px-3 py-1.5 text-xs font-semibold rounded-lg text-slate-600 hover:text-slate-900 cursor-pointer whitespace-nowrap shrink-0 tabular-nums';
      });
      if (mapelFilter) mapelFilter.value = '0';
      if (kelasFilter) kelasFilter.value = '0';
      if (searchInput) searchInput.value = '';
      applyFilter();
    });
  }

  var modal = document.getElementById('cbt2-materi-modal');
  var openCreateBtn = document.getElementById('cbt2-materi-open-create');
  var openEmptyBtn = document.getElementById('cbt2-materi-open-empty');
  var closeModalBtn = document.getElementById('cbt2-materi-close-modal');
  var cancelBtn = document.getElementById('cbt2-materi-cancel-edit');
  var editTitle = document.getElementById('cbt2-materi-form-title');
  var editIdInput = document.getElementById('cbt2-materi-edit-id');
  var judulInput = document.getElementById('cbt2-materi-judul');
  var mapelInput = document.getElementById('cbt2-materi-mapel');
  var guruIdInput = document.getElementById('cbt2-materi-guru-id');
  var guruInput = document.getElementById('cbt2-materi-guru');
  var statusInput = document.getElementById('cbt2-materi-status');
  var linkInput = document.getElementById('cbt2-materi-link');
  var isiInput = document.getElementById('cbt2-materi-isi');
  var kelasCbs = document.querySelectorAll('.cbt2-materi-kelas-cb');

  function syncKelasPills() {
    kelasCbs.forEach(function (cb) {
      var lbl = cb.closest('.cbt2-materi-kelas-pill');
      if (!lbl) return;
      lbl.className = cb.checked
        ? 'cbt2-materi-kelas-pill flex items-center gap-1.5 text-xs border px-3 py-1.5 rounded-xl cursor-pointer transition-colors bg-sky-50 border-sky-300 text-sky-900 font-semibold'
        : 'cbt2-materi-kelas-pill flex items-center gap-1.5 text-xs border px-3 py-1.5 rounded-xl cursor-pointer transition-colors bg-white border-slate-200 text-slate-700 hover:bg-slate-50';
    });
  }
  kelasCbs.forEach(function (cb) {
    cb.addEventListener('change', syncKelasPills);
  });

  function openModal() {
    if (!modal) return;
    modal.classList.remove('hidden');
    modal.classList.add('flex');
  }

  function closeModal() {
    if (!modal) return;
    modal.classList.add('hidden');
    modal.classList.remove('flex');
  }

  function openCreate() {
    if (editIdInput) editIdInput.value = '0';
    if (judulInput) judulInput.value = '';
    if (mapelInput) mapelInput.value = '<?= $defaultMapelId ?>';
    if (guruIdInput) guruIdInput.value = '1';
    if (guruInput) guruInput.value = '';
    if (linkInput) linkInput.value = '';
    if (isiInput) isiInput.value = '';
    if (statusInput) statusInput.value = '1';
    kelasCbs.forEach(function (cb, idx) {
      cb.checked = idx === 0 || cb.value === '<?= $defaultKelasId ?>';
    });
    syncKelasPills();
    if (editTitle) editTitle.textContent = 'Tambah Materi Baru';
    openModal();
  }

  if (openCreateBtn) openCreateBtn.addEventListener('click', openCreate);
  if (openEmptyBtn) openEmptyBtn.addEventListener('click', openCreate);
  if (closeModalBtn) closeModalBtn.addEventListener('click', closeModal);
  if (cancelBtn) cancelBtn.addEventListener('click', closeModal);
  if (modal) {
    modal.addEventListener('click', function (e) {
      if (e.target === modal) closeModal();
    });
  }

  document.querySelectorAll('.cbt2-materi-edit-btn').forEach(function (btn) {
    btn.addEventListener('click', function () {
      if (editIdInput) editIdInput.value = btn.getAttribute('data-id') || '0';
      if (judulInput) judulInput.value = btn.getAttribute('data-judul') || '';
      if (mapelInput) mapelInput.value = btn.getAttribute('data-mapel') || '<?= $defaultMapelId ?>';
      if (guruIdInput) guruIdInput.value = btn.getAttribute('data-guru') || '1';
      if (guruInput) guruInput.value = btn.getAttribute('data-nama-guru') || '';
      if (statusInput) statusInput.value = btn.getAttribute('data-status') || '1';
      if (linkInput) linkInput.value = btn.getAttribute('data-link') || '';
      if (isiInput) isiInput.value = (btn.getAttribute('data-isi') || '').replace(/<[^>]+>/g, ' ').replace(/\s+/g, ' ').trim();
      var selected = (btn.getAttribute('data-kelas') || '').split(',');
      kelasCbs.forEach(function (cb) {
        cb.checked = selected.indexOf(cb.value) !== -1;
      });
      syncKelasPills();
      if (editTitle) editTitle.textContent = 'Edit Materi';
      openModal();
    });
  });

  document.querySelectorAll('.cbt2-m-del-trigger').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var box = document.getElementById(btn.getAttribute('data-target') || '');
      if (box) {
        btn.classList.add('hidden');
        box.classList.remove('hidden');
        box.classList.add('flex');
      }
    });
  });

  document.querySelectorAll('.cbt2-m-del-cancel').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var id = btn.getAttribute('data-target') || '';
      var box = document.getElementById(id);
      var trig = document.querySelector('.cbt2-m-del-trigger[data-target="' + id + '"]');
      if (box) {
        box.classList.add('hidden');
        box.classList.remove('flex');
      }
      if (trig) trig.classList.remove('hidden');
    });
  });
})();
</script>
