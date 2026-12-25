<?php
declare(strict_types=1);

/**
 * Modul: Nilai Harian & Status Tugas E-Learning
 * File: views/cbt2/kelasstatus.php
 */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_GET['tingkat']) && isset($_POST['filter_tingkat']) && $_POST['filter_tingkat'] !== '') {
        $_GET['tingkat'] = (string)$_POST['filter_tingkat'];
    }
    if (!isset($_GET['kelas']) && isset($_POST['filter_kelas']) && $_POST['filter_kelas'] !== '') {
        $_GET['kelas'] = (string)$_POST['filter_kelas'];
    }
}

$lkFilter = cbt2BuildLevelKelasFilter($cbt2Db, $cbt2ActiveTp);
$selectedLevel = (string)($lkFilter['selectedLevel'] ?? '');
$selectedKelasId = (string)($lkFilter['selectedKelasId'] ?? '');
$selectedKelas = (int)$selectedKelasId;
$selectedKelasName = (string)($lkFilter['selectedKelasName'] ?? '-');
$studentIds = is_array($lkFilter['studentSet'] ?? null) ? $lkFilter['studentSet'] : [];

$mapelOptions = array_values(array_filter(
    $cbt2Db['master_mapel'] ?? [],
    static fn(array $m): bool => (int)($m['status'] ?? 1) === 1
));

$reqMapel = (int)($_GET['mapel'] ?? ($_POST['filter_mapel'] ?? 0));
$selectedMapel = 0;
$selectedMapelObj = null;
foreach ($mapelOptions as $mp) {
    if ((int)($mp['id_mapel'] ?? 0) === $reqMapel) {
        $selectedMapel = $reqMapel;
        $selectedMapelObj = $mp;
        break;
    }
}
if ($selectedMapel === 0 && count($mapelOptions) > 0) {
    $selectedMapel = (int)($mapelOptions[0]['id_mapel'] ?? 8);
    $selectedMapelObj = $mapelOptions[0];
} elseif ($selectedMapel === 0) {
    $selectedMapel = 8;
}
$selectedMapelName = (string)($selectedMapelObj['nama_mapel'] ?? 'Mapel Terpilih');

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
                $newId = 'log-' . $idSiswa . '-' . time();
                $rows[] = [
                    'id_log' => $newId,
                    'log_time' => $nowTs,
                    'id_siswa' => $idSiswa,
                    'jam_ke' => 1,
                    'id_materi' => $idMateri !== '' ? $idMateri : ('kjm-1-' . max(1, $selectedKelas)),
                    'id_mapel' => $idMapelPost,
                    'log_type' => 1,
                    'log_desc' => $logDesc !== '' ? $logDesc : 'Penilaian Harian',
                    'text' => '',
                    'file' => [],
                    'nilai' => (string)$nilaiNum,
                    'catatan' => '',
                    'finish_time' => $nowTs,
                ];
            }
            $cbt2Db['log_materi'] = $rows;
            cbt2SaveDb($cbt2Db);
            $cbt2FlashMsg = 'Nilai ' . ($namaSiswa !== '' ? $namaSiswa : 'siswa') . ' tersimpan.';
        }
    } elseif ($action === 'reset_nilai_mapel' || $action === 'reset_nilai_matematika') {
        $resetScope = (string)($_POST['reset_scope'] ?? 'all') === 'kelas' ? 'kelas' : 'all';
        $targetMapelId = (int)($_POST['id_mapel'] ?? $selectedMapel);
        if ($targetMapelId <= 0) {
            $targetMapelId = $selectedMapel;
        }
        $targetMapelName = $selectedMapelName;
        foreach ($mapelOptions as $mp) {
            if ((int)($mp['id_mapel'] ?? 0) === $targetMapelId) {
                $targetMapelName = (string)($mp['nama_mapel'] ?? $selectedMapelName);
                break;
            }
        }

        $allExisting = is_array($cbt2Db['log_materi'] ?? null) ? $cbt2Db['log_materi'] : [];
        $removedLogs = [];
        $keptLogs = [];

        foreach ($allExisting as $lg) {
            $lgMapel = (int)($lg['id_mapel'] ?? 0);
            $lgSiswa = (string)(int)($lg['id_siswa'] ?? 0);
            $isTargetMapel = $lgMapel === $targetMapelId;
            $inScope = $resetScope === 'all' || isset($studentIds[$lgSiswa]);
            if ($isTargetMapel && $inScope) {
                $removedLogs[] = $lg;
            } else {
                $keptLogs[] = $lg;
            }
        }

        if (count($removedLogs) > 0) {
            if (function_exists('cbt2ArchiveDeleted')) {
                $scopeTitle = $resetScope === 'kelas'
                    ? ('Kelas ' . $selectedKelasName)
                    : 'Semua Kelas';
                cbt2ArchiveDeleted(
                    'CBT 2 - Reset Nilai Harian',
                    'Nilai Harian ' . $targetMapelName . ' (' . $scopeTitle . ')',
                    count($removedLogs) . ' data nilai harian direset',
                    ['log_materi' => $removedLogs],
                    (string)($cbt2Role ?? 'admin')
                );
            }
            $cbt2Db['log_materi'] = $keptLogs;
            cbt2SaveDb($cbt2Db);
            $cbt2FlashMsg = 'Nilai harian ' . $targetMapelName . ' (' . count($removedLogs) . ' data) berhasil direset & disimpan ke Arsip Data Terhapus.';
        } else {
            $cbt2FlashMsg = 'Nilai harian ' . $targetMapelName . ' sudah kosong.';
        }
    }
}

$rowsSiswa = [];
foreach (($cbt2Db['master_siswa'] ?? []) as $s) {
    $sidStr = (string)(int)($s['id_siswa'] ?? 0);
    if (isset($studentIds[$sidStr])) {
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

$mapelControlHtml = '<div class="flex items-center gap-1.5">'
    . '<label class="text-[11px] font-semibold text-slate-500 whitespace-nowrap">Mapel</label>'
    . '<select name="mapel" onchange="this.form.submit()" class="px-3 py-1.5 text-xs font-semibold bg-slate-50 border border-slate-300 rounded-lg text-slate-800">';
foreach ($mapelOptions as $mp) {
    $mid = (int)($mp['id_mapel'] ?? 0);
    $sel = $mid === $selectedMapel ? ' selected' : '';
    $mapelControlHtml .= '<option value="' . $mid . '"' . $sel . '>' . e((string)($mp['nama_mapel'] ?? '-')) . '</option>';
}
$mapelControlHtml .= '</select></div>';

$postActionUrl = 'index.php?menu=ujian-cbt-2-kelasstatus'
    . '&tingkat=' . urlencode($selectedLevel)
    . '&kelas=' . urlencode($selectedKelasId)
    . '&mapel=' . $selectedMapel;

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
      'Nilai Harian & Status Tugas',
      'Pantau aktivitas pembelajaran, presensi daring, dan penilaian tugas harian peserta didik.',
      'Hasil E-Learning · Pembelajaran Daring',
      'from-emerald-600 via-green-600 to-teal-600',
      $heroStatsHtml,
      'clipboard-check'
  ) ?>
  <?= cbt2RenderFlash($cbt2FlashMsg, $cbt2FlashType) ?>

  <section class="bg-white border border-emerald-200/80 rounded-xl overflow-hidden shadow-xs cbt2-fade-up cbt2-stagger-1">
    <div class="h-1 w-full bg-gradient-to-r from-emerald-500 via-teal-500 to-cyan-500"></div>
    <div class="p-3 sm:p-3.5 space-y-3">
      <div class="space-y-2">
        <div class="flex flex-wrap items-center justify-between gap-2">
          <div class="flex flex-wrap items-center gap-2">
            <?= cbt2RenderLevelKelasFilterBar($lkFilter, 'ujian-cbt-2-kelasstatus', $mapelControlHtml) ?>
          </div>
          <div class="flex flex-wrap items-center gap-2">
            <?php if ($cbt2IsStaff): ?>
              <button type="button" id="cbt2-status-reset-mtk-toggle" class="px-3 py-1.5 text-xs font-semibold bg-rose-50 text-rose-700 border border-rose-200 hover:bg-rose-100 rounded-lg inline-flex items-center gap-1.5 cursor-pointer">
                <i data-lucide="rotate-ccw" class="w-3.5 h-3.5"></i>
                <span>Reset Nilai <?= e($selectedMapelName) ?></span>
              </button>
            <?php endif; ?>
            <button type="button" id="cbt2-status-export-btn" class="px-3 py-1.5 text-xs font-semibold bg-emerald-50 text-emerald-800 border border-emerald-200 hover:bg-emerald-100 rounded-lg inline-flex items-center gap-1.5 cursor-pointer">
              <i data-lucide="download" class="w-3.5 h-3.5"></i>
              <span>Export Excel</span>
            </button>
          </div>
        </div>

        <?php if ($cbt2IsStaff): ?>
          <div id="cbt2-status-reset-mtk-box" class="hidden px-3 py-2.5 bg-rose-50/90 border border-rose-200 rounded-xl flex-wrap items-center justify-between gap-2">
            <div class="text-xs text-rose-900 font-medium">
              Reset ulang nilai harian mapel <span class="font-bold"><?= e($selectedMapelName) ?></span>? Data lama tetap diamankan di Arsip Data Terhapus.
            </div>
            <div class="flex flex-wrap items-center gap-1.5">
              <form method="post" action="<?= e($postActionUrl) ?>" class="inline">
                <input type="hidden" name="cbt2_action" value="reset_nilai_mapel">
                <input type="hidden" name="reset_scope" value="kelas">
                <input type="hidden" name="id_mapel" value="<?= $selectedMapel ?>">
                <input type="hidden" name="filter_tingkat" value="<?= e($selectedLevel) ?>">
                <input type="hidden" name="filter_kelas" value="<?= e($selectedKelasId) ?>">
                <input type="hidden" name="filter_mapel" value="<?= $selectedMapel ?>">
                <button type="submit" class="px-2.5 py-1 text-[11px] font-semibold bg-amber-600 hover:bg-amber-700 text-white rounded-md cursor-pointer">
                  Reset Kelas <?= e($selectedKelasName) ?>
                </button>
              </form>
              <form method="post" action="<?= e($postActionUrl) ?>" class="inline">
                <input type="hidden" name="cbt2_action" value="reset_nilai_mapel">
                <input type="hidden" name="reset_scope" value="all">
                <input type="hidden" name="id_mapel" value="<?= $selectedMapel ?>">
                <input type="hidden" name="filter_tingkat" value="<?= e($selectedLevel) ?>">
                <input type="hidden" name="filter_kelas" value="<?= e($selectedKelasId) ?>">
                <input type="hidden" name="filter_mapel" value="<?= $selectedMapel ?>">
                <button type="submit" class="px-2.5 py-1 text-[11px] font-semibold bg-rose-600 hover:bg-rose-700 text-white rounded-md cursor-pointer">
                  Reset Semua Kelas
                </button>
              </form>
              <button type="button" id="cbt2-status-reset-mtk-cancel" class="px-2 py-1 text-[11px] font-semibold bg-white border border-slate-300 text-slate-700 hover:bg-slate-50 rounded-md inline-flex items-center gap-1 cursor-pointer">
                <span>Batal</span>
              </button>
            </div>
          </div>
        <?php endif; ?>
      </div>

      <?php if (count($rowsSiswa) === 0): ?>
        <?= cbt2RenderEmptyState('Belum ada peserta didik di kelas ini', 'Pilih tingkat atau kelas lain, atau tambahkan siswa ke rombongan belajar terlebih dahulu.', 'clipboard-check') ?>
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
              ?>
                <tr class="hover:bg-emerald-50/30 transition-colors">
                  <td class="py-2 pr-3 font-mono tabular-nums text-slate-600"><?= e((string)($s['nis'] ?? '-')) ?></td>
                  <td class="py-2 pr-3 font-semibold text-slate-900"><?= e((string)($s['nama'] ?? '-')) ?></td>
                  <td class="py-2 pr-3 text-slate-600 tabular-nums">
                    <?= count($logs) ?> aktivitas<?= $latestDesc !== '' ? ' · ' . e($latestDesc) : '' ?>
                  </td>
                  <td class="py-2 pr-3 font-mono font-bold text-emerald-700 tabular-nums">
                    <?= $latestNilai !== '' ? e($latestNilai) : '-' ?>
                  </td>
                  <td class="py-1.5">
                    <?php if ($cbt2IsStaff): ?>
                      <form method="post" action="<?= e($postActionUrl) ?>" class="inline-flex items-center gap-1.5">
                        <input type="hidden" name="cbt2_action" value="save_log_nilai">
                        <input type="hidden" name="filter_tingkat" value="<?= e($selectedLevel) ?>">
                        <input type="hidden" name="filter_kelas" value="<?= e($selectedKelasId) ?>">
                        <input type="hidden" name="filter_mapel" value="<?= $selectedMapel ?>">
                        <input type="hidden" name="id_siswa" value="<?= $sid ?>">
                        <input type="hidden" name="nama_siswa" value="<?= e((string)($s['nama'] ?? '')) ?>">
                        <input type="hidden" name="id_mapel" value="<?= $selectedMapel ?>">
                        <input type="hidden" name="id_materi" value="<?= e((string)($latest['id_materi'] ?? ('kjm-1-' . max(1, $selectedKelas)))) ?>">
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
  var toggleBtn = document.getElementById('cbt2-status-reset-mtk-toggle');
  var resetBox = document.getElementById('cbt2-status-reset-mtk-box');
  var cancelBtn = document.getElementById('cbt2-status-reset-mtk-cancel');
  if (toggleBtn && resetBox) {
    toggleBtn.addEventListener('click', function () {
      if (resetBox.classList.contains('hidden')) {
        resetBox.classList.remove('hidden');
        resetBox.classList.add('flex');
      } else {
        resetBox.classList.add('hidden');
        resetBox.classList.remove('flex');
      }
    });
  }
  if (cancelBtn && resetBox) {
    cancelBtn.addEventListener('click', function () {
      resetBox.classList.add('hidden');
      resetBox.classList.remove('flex');
    });
  }

  var btn = document.getElementById('cbt2-status-export-btn');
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
