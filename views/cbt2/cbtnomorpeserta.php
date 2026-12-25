<?php
declare(strict_types=1);

/**
 * Modul: Nomor Peserta Ujian CBT 2 (Sinkron dengan CbtSetupViews.tsx)
 * File: views/cbt2/cbtnomorpeserta.php
 */

if (!is_array($cbt2Db['cbt_nomor_peserta'] ?? null)) {
    $cbt2Db['cbt_nomor_peserta'] = [];
}

$activeTpId = (int)($cbt2ActiveTp['id_tp'] ?? 3);
$activeSmtId = (int)($cbt2ActiveSmt['id_smt'] ?? 1);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $cbt2IsAdmin) {
    $action = (string)($_POST['cbt2_action'] ?? '');
    if ($action === 'generate_nomor') {
        $targetTingkat = trim((string)($_POST['gen_tingkat'] ?? ''));
        $targetKelasId = trim((string)($_POST['gen_kelas'] ?? 'ALL'));
        $ksMap = [];
        foreach (($cbt2Db['kelas_siswa'] ?? []) as $ks) {
            if ((int)($ks['id_tp'] ?? $activeTpId) === $activeTpId) {
                $ksMap[(int)($ks['id_siswa'] ?? 0)] = (int)($ks['id_kelas'] ?? 0);
            }
        }
        $ssBySiswa = [];
        foreach (($cbt2Db['cbt_sesi_siswa'] ?? []) as $ss) {
            $ssBySiswa[(int)($ss['siswa_id'] ?? 0)] = $ss;
        }
        $existingBySiswa = [];
        foreach ($cbt2Db['cbt_nomor_peserta'] as $idx => $np) {
            $existingBySiswa[(int)($np['id_siswa'] ?? 0)] = $idx;
        }
        $classSeq = [];
        $genCount = 0;
        foreach (($cbt2Db['master_siswa'] ?? []) as $s) {
            $sid = (int)($s['id_siswa'] ?? 0);
            if ($sid <= 0) continue;
            $kid = $ksMap[$sid] ?? 0;
            $kObj = $cbt2KelasMap[(string)$kid] ?? [];
            $kLvl = cbt2ParseLevelKey((string)($kObj['level_id'] ?? ($kObj['nama_kelas'] ?? '')));
            if ($targetTingkat !== '' && $kLvl !== $targetTingkat) continue;
            if ($targetKelasId !== 'ALL' && $targetKelasId !== '' && (string)$kid !== $targetKelasId) continue;

            $classSeq[$kid] = ($classSeq[$kid] ?? 0) + 1;
            $ruangPad = str_pad((string)($ssBySiswa[$sid]['ruang_id'] ?? 1), 2, '0', STR_PAD_LEFT);
            $kCode = (string)($kObj['kode_kelas'] ?? '00');
            $numStr = sprintf('%s-%s-%03d', $ruangPad, $kCode, $classSeq[$kid]);
            if (isset($existingBySiswa[$sid])) {
                $cbt2Db['cbt_nomor_peserta'][$existingBySiswa[$sid]]['nomor_peserta'] = $numStr;
                $cbt2Db['cbt_nomor_peserta'][$existingBySiswa[$sid]]['id_tp'] = $activeTpId;
                $cbt2Db['cbt_nomor_peserta'][$existingBySiswa[$sid]]['id_smt'] = $activeSmtId;
            } else {
                $cbt2Db['cbt_nomor_peserta'][] = [
                    'id_nomor' => cbt2NextId($cbt2Db['cbt_nomor_peserta'], 'id_nomor'),
                    'id_siswa' => $sid,
                    'id_tp' => $activeTpId,
                    'id_smt' => $activeSmtId,
                    'nomor_peserta' => $numStr,
                ];
            }
            $genCount++;
        }
        cbt2SaveDb($cbt2Db);
        $cbt2FlashMsg = 'Nomor peserta berhasil digenerate untuk ' . $genCount . ' peserta.';
    } elseif ($action === 'save_nomor') {
        $inputs = is_array($_POST['nomor'] ?? null) ? $_POST['nomor'] : [];
        foreach ($inputs as $sidRaw => $valRaw) {
            $sid = (int)$sidRaw;
            $val = trim((string)$valRaw);
            if ($sid <= 0 || $val === '') continue;
            $found = false;
            foreach ($cbt2Db['cbt_nomor_peserta'] as &$np) {
                if ((int)($np['id_siswa'] ?? 0) === $sid && (int)($np['id_tp'] ?? $activeTpId) === $activeTpId) {
                    $np['nomor_peserta'] = $val;
                    $found = true;
                    break;
                }
            }
            unset($np);
            if (!$found) {
                $cbt2Db['cbt_nomor_peserta'][] = [
                    'id_nomor' => cbt2NextId($cbt2Db['cbt_nomor_peserta'], 'id_nomor'),
                    'id_siswa' => $sid,
                    'id_tp' => $activeTpId,
                    'id_smt' => $activeSmtId,
                    'nomor_peserta' => $val,
                ];
            }
        }
        cbt2SaveDb($cbt2Db);
        $cbt2FlashMsg = 'Perubahan nomor peserta berhasil disimpan.';
    }
}

$lkFilter = cbt2BuildLevelKelasFilter($cbt2Db, $cbt2ActiveTp, true);
$selectedLevel = (string)($lkFilter['selectedLevel'] ?? '');
$selectedKelasId = $lkFilter['selectedKelasId'];
$selectedKelasName = $lkFilter['selectedKelasName'];
$studentSet = $lkFilter['studentSet'];

$siswaKelasNameMap = [];
foreach (($cbt2Db['kelas_siswa'] ?? []) as $ksRow) {
    $sidK = (string)($ksRow['id_siswa'] ?? '');
    $kidK = (string)($ksRow['id_kelas'] ?? '');
    if ($sidK === '' || $kidK === '') continue;
    if ((string)($ksRow['id_tp'] ?? '') === (string)$activeTpId || !isset($siswaKelasNameMap[$sidK])) {
        $siswaKelasNameMap[$sidK] = (string)($cbt2KelasMap[$kidK]['nama_kelas'] ?? '-');
    }
}

$nomorBySiswaActive = [];
foreach (($cbt2Db['cbt_nomor_peserta'] ?? []) as $np) {
    $sidK = (string)($np['id_siswa'] ?? '');
    if ($sidK === '') continue;
    $tpK = (int)($np['id_tp'] ?? $activeTpId);
    if ($tpK === $activeTpId || !isset($nomorBySiswaActive[$sidK])) {
        $nomorBySiswaActive[$sidK] = $np;
    }
}

$filteredSiswa = array_values(array_filter($cbt2Db['master_siswa'] ?? [], static function (array $s) use ($selectedKelasId, $studentSet): bool {
    if ($selectedKelasId === '') return true;
    return isset($studentSet[(string)($s['id_siswa'] ?? '')]);
}));

$totalDisplayed = count($filteredSiswa);
$totalTerbit = count($nomorBySiswaActive);
$scopeLabel = $selectedKelasId === 'ALL'
    ? ('Semua Kelas (Tingkat ' . ($selectedLevel !== '' ? $selectedLevel : '-') . ')')
    : ('Kelas ' . $selectedKelasName);

$heroRight = '<div class="rounded-xl bg-white/15 border border-white/25 px-3.5 py-2 text-center min-w-[84px]">'
    . '<div class="text-lg font-extrabold tabular-nums">' . $totalTerbit . '</div>'
    . '<div class="text-[11px] text-blue-100">Terbit</div>'
    . '</div>';
?>
<div class="space-y-3">
  <?= cbt2RenderHero(
      'Nomor Peserta Ujian',
      $totalDisplayed . ' peserta ditampilkan · ' . $scopeLabel,
      'Data Ujian · Identitas Peserta',
      'from-blue-600 via-indigo-600 to-violet-600',
      $heroRight,
      'id-card'
  ) ?>
  <?= cbt2RenderFlash($cbt2FlashMsg, $cbt2FlashType) ?>

  <section class="bg-white border border-indigo-200/80 rounded-xl overflow-hidden shadow-xs cbt2-fade-up">
    <div class="h-1 w-full bg-gradient-to-r from-blue-500 via-indigo-500 to-violet-500"></div>
    <div class="p-3 sm:p-3.5 space-y-3">
      <div class="flex flex-wrap items-center justify-between gap-2.5">
        <?= cbt2RenderLevelKelasFilterBar($lkFilter, 'ujian-cbt-2-cbtnomorpeserta', '', true) ?>
        <?php if ($cbt2IsAdmin): ?>
          <form method="post">
            <input type="hidden" name="cbt2_action" value="generate_nomor">
            <input type="hidden" name="gen_tingkat" value="<?= e($selectedLevel) ?>">
            <input type="hidden" name="gen_kelas" value="<?= e($selectedKelasId) ?>">
            <button type="submit" class="px-3.5 py-1.5 bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 text-white text-xs font-semibold rounded-lg cursor-pointer shadow-xs">
              Generate Nomor Otomatis
            </button>
          </form>
        <?php endif; ?>
      </div>

      <?php if ($totalDisplayed === 0): ?>
        <?= cbt2RenderEmptyState('Tidak ada peserta pada pilihan ini', 'Pilih tingkat atau kelas lain untuk menampilkan peserta.', 'id-card') ?>
      <?php else: ?>
        <form method="post" class="space-y-3">
          <input type="hidden" name="cbt2_action" value="save_nomor">
          <div class="overflow-x-auto">
            <table class="w-full text-xs">
              <thead>
                <tr class="border-b border-slate-200 text-slate-500 text-left">
                  <th class="py-2 pr-3 font-semibold">NIS</th>
                  <th class="py-2 pr-3 font-semibold">Nama Siswa</th>
                  <th class="py-2 pr-3 font-semibold">Kelas</th>
                  <th class="py-2 font-semibold">Nomor Peserta</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-slate-100">
                <?php foreach ($filteredSiswa as $s):
                  $sid = (int)($s['id_siswa'] ?? 0);
                  $np = $nomorBySiswaActive[(string)$sid] ?? null;
                  $kName = $siswaKelasNameMap[(string)$sid] ?? '-';
                ?>
                  <tr class="hover:bg-blue-50/30 transition-colors">
                    <td class="py-2 pr-3 font-mono tabular-nums text-slate-600"><?= e((string)($s['nis'] ?? '-')) ?></td>
                    <td class="py-2 pr-3 font-semibold text-slate-900"><?= e((string)($s['nama'] ?? ('Siswa #' . $sid))) ?></td>
                    <td class="py-2 pr-3 text-slate-600"><?= e($kName) ?></td>
                    <td class="py-1.5">
                      <input type="text" name="nomor[<?= $sid ?>]" value="<?= e((string)($np['nomor_peserta'] ?? '')) ?>" placeholder="Belum diatur" class="px-2.5 py-1 text-xs font-mono font-bold text-indigo-800 bg-indigo-50/40 focus:bg-white border border-slate-300 rounded-md w-44">
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
          <?php if ($cbt2IsAdmin): ?>
            <div class="flex justify-end">
              <button type="submit" class="px-4 py-2 rounded-lg bg-gradient-to-r from-indigo-600 to-violet-600 hover:from-indigo-700 hover:to-violet-700 text-white text-xs font-bold cursor-pointer">
                Simpan Nomor Peserta
              </button>
            </div>
          <?php endif; ?>
        </form>
      <?php endif; ?>
    </div>
  </section>
</div>
