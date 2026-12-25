<?php
declare(strict_types=1);

/**
 * Modul: Rekap Nilai E-Learning
 * File: views/cbt2/kelasnilai.php
 */

$kelasOptions = array_values($cbt2Db['master_kelas'] ?? []);
usort($kelasOptions, static fn(array $a, array $b): int => strnatcasecmp((string)($a['nama_kelas'] ?? ''), (string)($b['nama_kelas'] ?? '')));
$mapelOptions = array_values(array_filter(
    $cbt2Db['master_mapel'] ?? [],
    static fn(array $m): bool => (int)($m['status'] ?? 1) === 1
));

$selectedKelas = (int)($_GET['kelas'] ?? ($_POST['filter_kelas'] ?? ($kelasOptions[0]['id_kelas'] ?? 1)));
$selectedMapel = (int)($_GET['mapel'] ?? ($_POST['filter_mapel'] ?? ($mapelOptions[0]['id_mapel'] ?? 8)));

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $cbt2IsStaff) {
    $action = (string)($_POST['cbt2_action'] ?? '');
    if ($action === 'save_log_nilai') {
        $idSiswa = (int)($_POST['id_siswa'] ?? 0);
        $idMateri = trim((string)($_POST['id_materi'] ?? ''));
        $idMapelPost = (int)($_POST['id_mapel'] ?? $selectedMapel);
        $nilaiRaw = trim((string)($_POST['nilai'] ?? ''));
        $logDesc = trim((string)($_POST['log_desc'] ?? 'Penilaian Harian'));
        $namaSiswa = trim((string)($_POST['nama_siswa'] ?? ''));
        if ($idSiswa > 0 && $nilaiRaw !== '') {
            $nilaiNum = max(0, min(100, (int)round((float)$nilaiRaw)));
            $rows = is_array($cbt2Db['log_materi'] ?? null) ? $cbt2Db['log_materi'] : [];
            $updated = false;
            $nowTs = date('Y-m-d H:i:s');
            for ($i = count($rows) - 1; $i >= 0; $i--) {
                $r = $rows[$i];
                if ((int)($r['id_siswa'] ?? 0) === $idSiswa && (int)($r['id_mapel'] ?? 0) === $idMapelPost) {
                    $rows[$i]['nilai'] = (string)$nilaiNum;
                    $rows[$i]['finish_time'] = $nowTs;
                    $updated = true;
                    break;
                }
            }
            if (!$updated) {
                $newId = cbt2NextId($rows, 'id_log');
                $rows[] = [
                    'id_log' => $newId,
                    'log_time' => $nowTs,
                    'id_siswa' => $idSiswa,
                    'jam_ke' => 1,
                    'id_materi' => $idMateri !== '' ? $idMateri : ('kjm-1-' . $selectedKelas),
                    'id_mapel' => $idMapelPost,
                    'log_type' => 1,
                    'log_desc' => $logDesc !== '' ? $logDesc : 'Penilaian Harian',
                    'text' => '',
                    'nilai' => (string)$nilaiNum,
                    'catatan' => '',
                    'finish_time' => $nowTs,
                ];
            }
            $cbt2Db['log_materi'] = $rows;
            cbt2SaveDb($cbt2Db);
            $cbt2FlashMsg = 'Nilai ' . ($namaSiswa !== '' ? $namaSiswa : 'siswa') . ' tersimpan.';
        }
    }
}

$activeTpId = (string)($cbt2ActiveTp['id_tp'] ?? '');
$studentIds = [];
foreach (($cbt2Db['kelas_siswa'] ?? []) as $ks) {
    if ((int)($ks['id_kelas'] ?? 0) === $selectedKelas && ($activeTpId === '' || (string)($ks['id_tp'] ?? '') === $activeTpId)) {
        $studentIds[(int)($ks['id_siswa'] ?? 0)] = true;
    }
}
if (count($studentIds) === 0) {
    foreach (($cbt2Db['kelas_siswa'] ?? []) as $ks) {
        if ((int)($ks['id_kelas'] ?? 0) === $selectedKelas) {
            $studentIds[(int)($ks['id_siswa'] ?? 0)] = true;
        }
    }
}

$rowsSiswa = [];
foreach (($cbt2Db['master_siswa'] ?? []) as $s) {
    if (isset($studentIds[(int)($s['id_siswa'] ?? 0)])) {
        $rowsSiswa[] = $s;
    }
}
usort($rowsSiswa, static fn(array $a, array $b): int => strnatcasecmp((string)($a['nama'] ?? ''), (string)($b['nama'] ?? '')));

$allLogs = array_values($cbt2Db['log_materi'] ?? []);
$totalAktivitas = 0;
$scoredValues = [];
$exportRows = [];

foreach ($rowsSiswa as $s) {
    $sid = (int)($s['id_siswa'] ?? 0);
    $logs = array_values(array_filter(
        $allLogs,
        static fn(array $l): bool => (int)($l['id_siswa'] ?? 0) === $sid && (int)($l['id_mapel'] ?? 0) === $selectedMapel
    ));
    $totalAktivitas += count($logs);
    $sumS = 0.0;
    foreach ($logs as $lg) {
        $nVal = (float)($lg['nilai'] ?? 0);
        if ($nVal > 0) {
            $scoredValues[] = $nVal;
        }
        $sumS += $nVal;
    }
    $avgS = count($logs) > 0 ? number_format($sumS / count($logs), 1) : '0';
    $exportRows[] = [
        'NIS' => (string)($s['nis'] ?? '-'),
        'Nama' => (string)($s['nama'] ?? '-'),
        'Aktivitas' => count($logs),
        'RataNilai' => $avgS,
    ];
}
$avgAllStr = count($scoredValues) > 0
    ? number_format(array_sum($scoredValues) / count($scoredValues), 1)
    : '-';

$heroStatsHtml = '<div class="grid grid-cols-3 gap-2">'
    . '<div class="rounded-xl bg-white/15 border border-white/25 px-3 py-1.5 text-center min-w-[72px]">'
    . '<div class="text-base font-extrabold tabular-nums">' . count($rowsSiswa) . '</div>'
    . '<div class="text-[10px] text-white/85">Peserta</div></div>'
    . '<div class="rounded-xl bg-white/15 border border-white/25 px-3 py-1.5 text-center min-w-[72px]">'
    . '<div class="text-base font-extrabold tabular-nums">' . $totalAktivitas . '</div>'
    . '<div class="text-[10px] text-white/85">Aktivitas</div></div>'
    . '<div class="rounded-xl bg-white/15 border border-white/25 px-3 py-1.5 text-center min-w-[72px]">'
    . '<div class="text-base font-extrabold tabular-nums">' . $avgAllStr . '</div>'
    . '<div class="text-[10px] text-white/85">Rata Nilai</div></div>'
    . '</div>';
?>
<div class="space-y-3">
  <?= cbt2RenderHero(
      'Rekap Nilai E-Learning',
      'Pantau aktivitas pembelajaran, presensi daring, dan penilaian tugas harian peserta didik.',
      'Hasil E-Learning · Pembelajaran Daring',
      'from-emerald-600 via-teal-600 to-green-600',
      $heroStatsHtml,
      'trophy'
  ) ?>
  <?= cbt2RenderFlash($cbt2FlashMsg, $cbt2FlashType) ?>

  <section class="bg-white border border-emerald-200/80 rounded-xl overflow-hidden shadow-xs cbt2-fade-up cbt2-stagger-1">
    <div class="h-1 w-full bg-gradient-to-r from-emerald-500 via-teal-500 to-cyan-500"></div>
    <div class="p-3 sm:p-3.5 space-y-3">
      <div class="flex flex-wrap items-center justify-between gap-2">
        <form method="get" class="flex flex-wrap items-center gap-2">
          <input type="hidden" name="menu" value="kelasnilai">
          <select name="kelas" onchange="this.form.submit()" class="px-3 py-1.5 text-xs font-semibold bg-slate-50 border border-slate-300 rounded-lg">
            <?php foreach ($kelasOptions as $kl): ?>
              <option value="<?= (int)($kl['id_kelas'] ?? 0) ?>" <?= (int)($kl['id_kelas'] ?? 0) === $selectedKelas ? 'selected' : '' ?>>
                Kelas <?= e((string)($kl['nama_kelas'] ?? '-')) ?>
              </option>
            <?php endforeach; ?>
          </select>
          <select name="mapel" onchange="this.form.submit()" class="px-3 py-1.5 text-xs font-semibold bg-slate-50 border border-slate-300 rounded-lg">
            <?php foreach ($mapelOptions as $mp): ?>
              <option value="<?= (int)($mp['id_mapel'] ?? 0) ?>" <?= (int)($mp['id_mapel'] ?? 0) === $selectedMapel ? 'selected' : '' ?>>
                <?= e((string)($mp['nama_mapel'] ?? '-')) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </form>
        <button type="button" id="cbt2-nilai-export-btn" class="px-3 py-1.5 text-xs font-semibold bg-emerald-50 text-emerald-800 border border-emerald-200 hover:bg-emerald-100 rounded-lg inline-flex items-center gap-1.5 cursor-pointer">
          <i data-lucide="download" class="w-3.5 h-3.5"></i>
          <span>Export Excel</span>
        </button>
      </div>

      <?php if (count($rowsSiswa) === 0): ?>
        <?= cbt2RenderEmptyState('Belum ada peserta didik di kelas ini', 'Pilih kelas lain atau tambahkan siswa ke rombongan belajar terlebih dahulu.', 'trophy') ?>
      <?php else: ?>
        <div class="overflow-x-auto">
          <table class="w-full text-xs">
            <thead>
              <tr class="border-b border-slate-200 text-slate-500 text-left">
                <th class="py-2 pr-3 font-semibold">NIS</th>
                <th class="py-2 pr-3 font-semibold">Nama Siswa</th>
                <th class="py-2 pr-3 font-semibold">Log Materi/Tugas</th>
                <th class="py-2 pr-3 font-semibold">Nilai</th>
                <th class="py-2 font-semibold">Catatan / Aksi</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
              <?php foreach ($rowsSiswa as $s):
                $sid = (int)($s['id_siswa'] ?? 0);
                $logs = array_values(array_filter(
                    $allLogs,
                    static fn(array $l): bool => (int)($l['id_siswa'] ?? 0) === $sid && (int)($l['id_mapel'] ?? 0) === $selectedMapel
                ));
                $latest = count($logs) > 0 ? $logs[count($logs) - 1] : null;
                $latestNilai = $latest !== null ? (string)($latest['nilai'] ?? '') : '';
                $latestDesc = $latest !== null ? (string)($latest['log_desc'] ?? '') : '';
                $sumS = 0.0;
                $cntScored = 0;
                foreach ($logs as $lg) {
                    $nVal = (float)($lg['nilai'] ?? 0);
                    if ($nVal > 0) {
                        $sumS += $nVal;
                        $cntScored++;
                    }
                }
                $avgS = $cntScored > 0 ? ($sumS / $cntScored) : 0.0;
                $barWidth = max(0, min(100, (int)round($avgS)));
              ?>
                <tr class="hover:bg-emerald-50/30 transition-colors">
                  <td class="py-2 pr-3 font-mono tabular-nums text-slate-600"><?= e((string)($s['nis'] ?? '-')) ?></td>
                  <td class="py-2 pr-3 font-semibold text-slate-900"><?= e((string)($s['nama'] ?? '-')) ?></td>
                  <td class="py-2 pr-3 text-slate-600 tabular-nums">
                    <?= count($logs) ?> aktivitas<?= $latestDesc !== '' ? ' · ' . e($latestDesc) : '' ?>
                  </td>
                  <td class="py-2 pr-3 font-mono font-bold text-emerald-700 tabular-nums">
                    <div class="inline-flex items-center gap-2">
                      <?php if ($cntScored > 0): ?>
                        <div class="w-12 h-1.5 rounded-full bg-slate-100 overflow-hidden hidden sm:block">
                          <div class="h-full bg-gradient-to-r from-teal-500 to-emerald-500" style="width: <?= $barWidth ?>%"></div>
                        </div>
                        <span><?= number_format($avgS, 1) ?></span>
                      <?php else: ?>
                        <span><?= $latestNilai !== '' ? e($latestNilai) : '-' ?></span>
                      <?php endif; ?>
                    </div>
                  </td>
                  <td class="py-1.5">
                    <?php if ($cbt2IsStaff): ?>
                      <form method="post" class="inline-flex items-center gap-1.5">
                        <input type="hidden" name="cbt2_action" value="save_log_nilai">
                        <input type="hidden" name="filter_kelas" value="<?= $selectedKelas ?>">
                        <input type="hidden" name="filter_mapel" value="<?= $selectedMapel ?>">
                        <input type="hidden" name="id_siswa" value="<?= $sid ?>">
                        <input type="hidden" name="nama_siswa" value="<?= e((string)($s['nama'] ?? '')) ?>">
                        <input type="hidden" name="id_mapel" value="<?= $selectedMapel ?>">
                        <input type="hidden" name="id_materi" value="<?= e((string)($latest['id_materi'] ?? ('kjm-1-' . $selectedKelas))) ?>">
                        <input type="hidden" name="log_desc" value="<?= e($latestDesc !== '' ? $latestDesc : 'Penilaian Harian') ?>">
                        <input type="number" name="nilai" min="0" max="100" value="<?= e($latestNilai) ?>" placeholder="Nilai" class="w-20 px-2 py-1 text-xs bg-white border border-slate-300 rounded-md font-mono tabular-nums">
                        <button type="submit" class="px-2.5 py-1 text-[11px] font-semibold bg-emerald-600 hover:bg-emerald-700 text-white rounded-md cursor-pointer">Simpan</button>
                      </form>
                    <?php else: ?>
                      <span class="font-medium text-teal-700"><?= e((string)($latest['catatan'] ?? 'Hadir / Aktif')) ?></span>
                    <?php endif; ?>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>
  </section>
</div>

<script>
(function () {
  var btn = document.getElementById('cbt2-nilai-export-btn');
  if (!btn) return;
  var rows = <?= json_encode($exportRows, JSON_UNESCAPED_UNICODE) ?>;
  btn.addEventListener('click', function () {
    var headers = ['NIS', 'Nama', 'Aktivitas', 'RataNilai'];
    var lines = [headers.join(',')];
    rows.forEach(function (r) {
      lines.push(headers.map(function (h) {
        var v = String(r[h] == null ? '' : r[h]).replace(/"/g, '""');
        return '"' + v + '"';
      }).join(','));
    });
    var blob = new Blob(['\uFEFF' + lines.join('\r\n')], { type: 'text/csv;charset=utf-8;' });
    var a = document.createElement('a');
    a.href = URL.createObjectURL(blob);
    a.download = 'rekap_elearning.csv';
    document.body.appendChild(a);
    a.click();
    document.body.removeChild(a);
    URL.revokeObjectURL(a.href);
  });
})();
</script>
