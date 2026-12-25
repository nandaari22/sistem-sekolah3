<?php
declare(strict_types=1);

/**
 * Modul: Atur Ruang & Sesi Siswa (Sinkron dengan CbtSetupViews.tsx)
 * File: views/cbt2/cbtsesisiswa.php
 */

if (!is_array($cbt2Db['cbt_sesi_siswa'] ?? null)) {
    $cbt2Db['cbt_sesi_siswa'] = [];
}

$activeTpId = (int)($cbt2ActiveTp['id_tp'] ?? 3);
$activeSmtId = (int)($cbt2ActiveSmt['id_smt'] ?? 1);
$defaultRuangId = (int)($cbt2Db['cbt_ruang'][0]['id_ruang'] ?? 1);
$defaultSesiId = (int)($cbt2Db['cbt_sesi'][0]['id_sesi'] ?? 1);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $cbt2IsAdmin) {
    $action = (string)($_POST['cbt2_action'] ?? '');
    if ($action === 'bulk_assign') {
        $targetKelasId = (int)($_POST['bulk_kelas_id'] ?? 0);
        $ruangRaw = trim((string)($_POST['bulk_ruang_id'] ?? ''));
        $sesiRaw = trim((string)($_POST['bulk_sesi_id'] ?? ''));
        if ($ruangRaw === '' && $sesiRaw === '') {
            $cbt2FlashMsg = 'Pilih Ruang Ujian atau Sesi terlebih dahulu.';
            $cbt2FlashType = 'error';
        } else {
            $ruangId = $ruangRaw !== '' ? (int)$ruangRaw : 0;
            $sesiId = $sesiRaw !== '' ? (int)$sesiRaw : 0;
            $targetSiswaIds = [];
            $anyTpFallback = [];
            foreach (($cbt2Db['kelas_siswa'] ?? []) as $ks) {
                if ($targetKelasId === 0 || (int)($ks['id_kelas'] ?? 0) === $targetKelasId) {
                    $sidVal = (int)($ks['id_siswa'] ?? 0);
                    $kidVal = (int)($ks['id_kelas'] ?? 0);
                    $anyTpFallback[$sidVal] = $kidVal;
                    if ((int)($ks['id_tp'] ?? $activeTpId) === $activeTpId) {
                        $targetSiswaIds[$sidVal] = $kidVal;
                    }
                }
            }
            if (count($targetSiswaIds) === 0 && count($anyTpFallback) > 0) {
                $targetSiswaIds = $anyTpFallback;
            }
            if (count($targetSiswaIds) === 0 && $targetKelasId > 0) {
                $kList = $cbt2KelasMap[(string)$targetKelasId]['jumlah_siswa'] ?? null;
                if (is_array($kList)) {
                    foreach ($kList as $sidVal) {
                        $sidInt = (int)$sidVal;
                        if ($sidInt > 0) {
                            $targetSiswaIds[$sidInt] = $targetKelasId;
                        }
                    }
                }
            }
            $updated = 0;
            $indexed = [];
            foreach ($cbt2Db['cbt_sesi_siswa'] as &$ss) {
                $sid = (int)($ss['siswa_id'] ?? 0);
                if (isset($targetSiswaIds[$sid]) && (int)($ss['tp_id'] ?? $activeTpId) === $activeTpId) {
                    if ($ruangId > 0) $ss['ruang_id'] = $ruangId;
                    if ($sesiId > 0) $ss['sesi_id'] = $sesiId;
                    $ss['tp_id'] = $activeTpId;
                    $ss['smt_id'] = $activeSmtId;
                    $indexed[$sid] = true;
                    $updated++;
                }
            }
            unset($ss);
            foreach ($targetSiswaIds as $sid => $kid) {
                if ($sid > 0 && !isset($indexed[$sid])) {
                    $cbt2Db['cbt_sesi_siswa'][] = [
                        'siswa_id' => $sid,
                        'kelas_id' => $kid,
                        'ruang_id' => $ruangId > 0 ? $ruangId : $defaultRuangId,
                        'sesi_id' => $sesiId > 0 ? $sesiId : $defaultSesiId,
                        'tp_id' => $activeTpId,
                        'smt_id' => $activeSmtId,
                    ];
                    $updated++;
                }
            }
            cbt2SaveDb($cbt2Db);
            $kelasNameApplied = (string)($cbt2KelasMap[(string)$targetKelasId]['nama_kelas'] ?? 'Semua');
            $cbt2FlashMsg = 'Pengaturan ruang/sesi diterapkan ke ' . $updated . ' peserta kelas ' . $kelasNameApplied . '.';
        }
    } elseif ($action === 'save_rows') {
        $ruangInputs = is_array($_POST['ruang'] ?? null) ? $_POST['ruang'] : [];
        $sesiInputs = is_array($_POST['sesi'] ?? null) ? $_POST['sesi'] : [];
        $kelasInputs = is_array($_POST['kelas_row'] ?? null) ? $_POST['kelas_row'] : [];
        foreach ($ruangInputs as $sidRaw => $ridRaw) {
            $sid = (int)$sidRaw;
            $rid = (int)$ridRaw;
            $seid = (int)($sesiInputs[$sidRaw] ?? $defaultSesiId);
            $kid = (int)($kelasInputs[$sidRaw] ?? 0);
            if ($sid <= 0) {
                continue;
            }
            $found = false;
            foreach ($cbt2Db['cbt_sesi_siswa'] as &$ss) {
                if ((int)($ss['siswa_id'] ?? 0) === $sid && (int)($ss['tp_id'] ?? $activeTpId) === $activeTpId) {
                    $ss['ruang_id'] = $rid;
                    $ss['sesi_id'] = $seid;
                    if ($kid > 0) $ss['kelas_id'] = $kid;
                    $ss['smt_id'] = $activeSmtId;
                    $found = true;
                    break;
                }
            }
            unset($ss);
            if (!$found) {
                $cbt2Db['cbt_sesi_siswa'][] = [
                    'siswa_id' => $sid,
                    'kelas_id' => $kid,
                    'ruang_id' => $rid,
                    'sesi_id' => $seid,
                    'tp_id' => $activeTpId,
                    'smt_id' => $activeSmtId,
                ];
            }
        }
        cbt2SaveDb($cbt2Db);
        $cbt2FlashMsg = 'Pengaturan ruang & sesi peserta berhasil disimpan.';
    } elseif ($action === 'sync_master') {
        cbt2SaveDb($cbt2Db);
        $cbt2FlashMsg = 'Data kelas & siswa berhasil disinkronkan.';
    }
}

$masterKelasList = array_values($cbt2Db['master_kelas'] ?? []);
$lkFilter = cbt2BuildLevelKelasFilter($cbt2Db, $cbt2ActiveTp, false);
$selectedLevel = (string)($lkFilter['selectedLevel'] ?? '');
$activeKelasObj = $lkFilter['selectedKelas'];
$activeKelasId = (string)($lkFilter['selectedKelasId'] ?? '');
$activeKelasName = (string)($lkFilter['selectedKelasName'] ?? '-');
$siswaIdsInKelas = is_array($lkFilter['studentSet'] ?? null) ? $lkFilter['studentSet'] : [];
$postActionUrl = 'index.php?menu=ujian-cbt-2-cbtsesisiswa'
    . ($selectedLevel !== '' ? '&tingkat=' . urlencode($selectedLevel) : '')
    . ($activeKelasId !== '' ? '&kelas=' . urlencode($activeKelasId) : '');

$ssBySiswa = [];
foreach (($cbt2Db['cbt_sesi_siswa'] ?? []) as $ss) {
    if ((int)($ss['tp_id'] ?? $activeTpId) === $activeTpId || !isset($ssBySiswa[(string)($ss['siswa_id'] ?? '')])) {
        $ssBySiswa[(string)($ss['siswa_id'] ?? '')] = $ss;
    }
}

$filteredSiswa = array_values(array_filter($cbt2Db['master_siswa'] ?? [], static function (array $s) use ($siswaIdsInKelas): bool {
    return isset($siswaIdsInKelas[(string)($s['id_siswa'] ?? '')]);
}));

$totalRuang = count($cbt2Db['cbt_ruang'] ?? []);
$totalSesi = count($cbt2Db['cbt_sesi'] ?? []);

$heroRight = '<div class="flex items-center gap-2 shrink-0">'
    . '<div class="rounded-xl bg-white/15 border border-white/25 px-3 py-1.5 text-center min-w-[74px]">'
    . '<div class="text-base font-extrabold tabular-nums">' . $totalRuang . '</div>'
    . '<div class="text-[10px] text-emerald-100">Ruang</div>'
    . '</div>'
    . '<div class="rounded-xl bg-white/15 border border-white/25 px-3 py-1.5 text-center min-w-[74px]">'
    . '<div class="text-base font-extrabold tabular-nums">' . $totalSesi . '</div>'
    . '<div class="text-[10px] text-emerald-100">Sesi</div>'
    . '</div>'
    . '</div>';
?>
<div class="space-y-3">
  <?= cbt2RenderHero(
      'Atur Ruang & Sesi Peserta',
      count($filteredSiswa) . ' peserta ditampilkan · ' . count($masterKelasList) . ' kelas tersinkron',
      'Data Ujian · Distribusi Peserta',
      'from-teal-600 via-emerald-600 to-cyan-600',
      $heroRight,
      'user-check'
  ) ?>
  <?= cbt2RenderFlash($cbt2FlashMsg, $cbt2FlashType) ?>

  <section class="bg-white border border-teal-200/80 rounded-xl overflow-hidden shadow-xs cbt2-fade-up">
    <div class="h-1 w-full bg-gradient-to-r from-teal-500 via-emerald-500 to-cyan-500"></div>
    <div class="p-3 sm:p-3.5 space-y-3">
      <div class="flex flex-wrap items-center justify-between gap-2.5">
        <?php
          $sesiSearchHtml = '<div class="relative min-w-[180px]">'
              . '<i data-lucide="search" class="w-3.5 h-3.5 text-slate-400 absolute left-2.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>'
              . '<input type="text" id="cbt2SesiSearch" oninput="cbt2FilterSesiSiswa()" placeholder="Cari nama / NIS..." class="pl-8 pr-3 py-1.5 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-teal-500">'
              . '</div>';
        ?>
        <?= cbt2RenderLevelKelasFilterBar($lkFilter, 'ujian-cbt-2-cbtsesisiswa', $sesiSearchHtml, false) ?>
        <?php if ($cbt2IsAdmin): ?>
          <form method="post" action="<?= e($postActionUrl) ?>">
            <input type="hidden" name="cbt2_action" value="sync_master">
            <button type="submit" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-teal-800 bg-teal-50 hover:bg-teal-100 border border-teal-200 rounded-lg cursor-pointer">
              <i data-lucide="refresh-cw" class="w-3.5 h-3.5"></i>
              <span>Sinkronkan</span>
            </button>
          </form>
        <?php endif; ?>
      </div>

      <?php if ($cbt2IsAdmin && count($filteredSiswa) > 0): ?>
        <form method="post" action="<?= e($postActionUrl) ?>" class="flex flex-wrap items-center justify-between gap-2.5 px-3 py-2.5 bg-gradient-to-r from-emerald-50/80 via-teal-50/60 to-cyan-50/60 border border-teal-200 rounded-xl">
          <input type="hidden" name="cbt2_action" value="bulk_assign">
          <input type="hidden" name="bulk_kelas_id" value="<?= e($activeKelasId) ?>">
          <div class="text-xs font-semibold text-slate-800">
            Terapkan massal ke kelas <span class="text-teal-800"><?= e($activeKelasName) ?></span>
            <span class="text-slate-500 font-normal tabular-nums">(<?= count($filteredSiswa) ?> siswa)</span>
          </div>
          <div class="flex flex-wrap items-center gap-2">
            <select name="bulk_ruang_id" aria-label="Pilih ruang ujian massal" class="px-2.5 py-1.5 text-xs bg-white border border-slate-300 rounded-lg text-slate-800">
              <option value="">-- Pilih Semua Ruang --</option>
              <?php foreach (($cbt2Db['cbt_ruang'] ?? []) as $r): ?>
                <option value="<?= (int)($r['id_ruang'] ?? 0) ?>"><?= e((string)($r['nama_ruang'] ?? '-')) ?></option>
              <?php endforeach; ?>
            </select>
            <select name="bulk_sesi_id" aria-label="Pilih sesi massal" class="px-2.5 py-1.5 text-xs bg-white border border-slate-300 rounded-lg text-slate-800">
              <option value="">-- Pilih Semua Sesi --</option>
              <?php foreach (($cbt2Db['cbt_sesi'] ?? []) as $se): ?>
                <option value="<?= (int)($se['id_sesi'] ?? 0) ?>"><?= e((string)($se['nama_sesi'] ?? '-')) ?></option>
              <?php endforeach; ?>
            </select>
            <button type="submit" class="px-3 py-1.5 text-xs font-semibold text-white bg-gradient-to-r from-teal-600 to-emerald-600 hover:from-teal-700 hover:to-emerald-700 rounded-lg cursor-pointer">
              Terapkan ke Kelas
            </button>
          </div>
        </form>
      <?php endif; ?>

      <?php if (count($filteredSiswa) === 0): ?>
        <?= cbt2RenderEmptyState('Belum ada peserta pada kelas ini', 'Pilih tingkat atau kelas lain, atau sinkronkan data peserta.', 'user-check') ?>
      <?php else: ?>
        <form method="post" action="<?= e($postActionUrl) ?>" id="cbt2SesiRowsForm" class="space-y-3">
          <input type="hidden" name="cbt2_action" value="save_rows">
          <div class="overflow-x-auto">
            <table class="w-full text-xs">
              <thead>
                <tr class="border-b border-slate-200 text-slate-500 text-left">
                  <th class="py-2 pr-3 font-semibold">NIS</th>
                  <th class="py-2 pr-3 font-semibold">Nama Siswa</th>
                  <th class="py-2 pr-3 font-semibold">Kelas</th>
                  <th class="py-2 pr-3 font-semibold">Ruang Ujian</th>
                  <th class="py-2 font-semibold">Sesi</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-slate-100">
                <?php foreach ($filteredSiswa as $s):
                  $sid = (int)($s['id_siswa'] ?? 0);
                  $ss = $ssBySiswa[(string)$sid] ?? [];
                  $curRuang = (int)($ss['ruang_id'] ?? $defaultRuangId);
                  $curSesi = (int)($ss['sesi_id'] ?? $defaultSesiId);
                  $nisStr = (string)($s['nis'] ?? '-');
                  $namaStr = (string)($s['nama'] ?? ('Siswa #' . $sid));
                  $blob = strtolower($namaStr . ' ' . $nisStr);
                ?>
                  <tr class="cbt2-sesi-row hover:bg-teal-50/30 transition-colors" data-search="<?= e($blob) ?>">
                    <td class="py-2 pr-3 font-mono tabular-nums text-slate-600"><?= e($nisStr) ?></td>
                    <td class="py-2 pr-3 font-semibold text-slate-900">
                      <?= e($namaStr) ?>
                      <input type="hidden" name="kelas_row[<?= $sid ?>]" value="<?= e($activeKelasId) ?>">
                    </td>
                    <td class="py-2 pr-3 text-slate-600"><?= e($activeKelasName) ?></td>
                    <td class="py-1.5 pr-3">
                      <select name="ruang[<?= $sid ?>]" onchange="this.form.submit()" class="px-2.5 py-1 text-xs bg-white border border-slate-300 rounded-md text-violet-800 font-medium">
                        <?php foreach (($cbt2Db['cbt_ruang'] ?? []) as $r):
                          $rid = (int)($r['id_ruang'] ?? 0);
                        ?>
                          <option value="<?= $rid ?>"<?= $curRuang === $rid ? ' selected' : '' ?>><?= e((string)($r['nama_ruang'] ?? '-')) ?></option>
                        <?php endforeach; ?>
                      </select>
                    </td>
                    <td class="py-1.5">
                      <select name="sesi[<?= $sid ?>]" onchange="this.form.submit()" class="px-2.5 py-1 text-xs bg-white border border-slate-300 rounded-md text-teal-800 font-medium">
                        <?php foreach (($cbt2Db['cbt_sesi'] ?? []) as $se):
                          $seid = (int)($se['id_sesi'] ?? 0);
                        ?>
                          <option value="<?= $seid ?>"<?= $curSesi === $seid ? ' selected' : '' ?>><?= e((string)($se['nama_sesi'] ?? '-')) ?></option>
                        <?php endforeach; ?>
                      </select>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
          <?php if ($cbt2IsAdmin): ?>
            <div class="flex justify-end">
              <button type="submit" class="px-4 py-2 rounded-lg bg-gradient-to-r from-teal-600 to-emerald-600 hover:from-teal-700 hover:to-emerald-700 text-white text-xs font-bold cursor-pointer">
                Simpan Perubahan Ruang &amp; Sesi
              </button>
            </div>
          <?php endif; ?>
        </form>
      <?php endif; ?>
    </div>
  </section>
</div>
<script>
  function cbt2FilterSesiSiswa() {
    var q = String((document.getElementById('cbt2SesiSearch') || {}).value || '').trim().toLowerCase();
    document.querySelectorAll('.cbt2-sesi-row').forEach(function (tr) {
      var blob = tr.getAttribute('data-search') || '';
      tr.classList.toggle('hidden', q !== '' && blob.indexOf(q) === -1);
    });
  }
</script>
