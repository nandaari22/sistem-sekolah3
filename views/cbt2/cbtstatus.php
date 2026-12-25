<?php
declare(strict_types=1);

/**
 * Modul: Status Pelaksanaan Ujian Siswa CBT 2
 * Menggantikan tampilan lama di hosting agar sinkron dengan tampilan saat ini.
 * File: views/cbt2/cbtstatus.php
 */

if (!is_array($cbt2Db['cbt_durasi_siswa'] ?? null)) {
    $cbt2Db['cbt_durasi_siswa'] = [];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $cbt2IsStaff) {
    $action = (string)($_POST['cbt2_action'] ?? '');
    $idSiswa = (int)($_POST['id_siswa'] ?? 0);
    $idJadwal = (int)($_POST['id_jadwal'] ?? 0);
    $mode = (string)($_POST['mode'] ?? '');

    if ($action === 'reset_siswa' && $idSiswa > 0 && $idJadwal > 0) {
        $targetNama = 'Siswa #' . $idSiswa;
        foreach (($cbt2Db['master_siswa'] ?? []) as $ms) {
            if ((int)($ms['id_siswa'] ?? 0) === $idSiswa) {
                $targetNama = trim((string)($ms['nama'] ?? '')) ?: $targetNama;
                break;
            }
        }

        if ($mode === 'ulangi') {
            $removedDurasi = array_values(array_filter(
                $cbt2Db['cbt_durasi_siswa'],
                static fn($d): bool => (int)($d['id_siswa'] ?? 0) === $idSiswa && (int)($d['id_jadwal'] ?? 0) === $idJadwal
            ));
            $removedSoalSiswa = array_values(array_filter(
                $cbt2Db['cbt_soal_siswa'] ?? [],
                static fn($s): bool => (int)($s['id_siswa'] ?? 0) === $idSiswa && (int)($s['id_jadwal'] ?? 0) === $idJadwal
            ));
            $removedNilai = array_values(array_filter(
                $cbt2Db['cbt_nilai'] ?? [],
                static fn($n): bool => (int)($n['id_siswa'] ?? 0) === $idSiswa && (int)($n['id_jadwal'] ?? 0) === $idJadwal
            ));

            $totalRemoved = count($removedDurasi) + count($removedSoalSiswa) + count($removedNilai);
            if ($totalRemoved > 0 && function_exists('sksdArchiveDeletedItem')) {
                $actorRole = (string)($cbt2Role ?? 'admin');
                sksdArchiveDeletedItem(
                    'cbt2_archive',
                    'CBT 2 - Reset Peserta',
                    $targetNama . ' (Jadwal #' . $idJadwal . ')',
                    count($removedSoalSiswa) . ' jawaban & ' . count($removedNilai) . ' nilai',
                    $totalRemoved,
                    $actorRole,
                    [
                        'tables' => [
                            'cbt_durasi_siswa' => $removedDurasi,
                            'cbt_soal_siswa' => $removedSoalSiswa,
                            'cbt_nilai' => $removedNilai,
                        ],
                    ]
                );
            }

            $cbt2Db['cbt_durasi_siswa'] = array_values(array_filter(
                $cbt2Db['cbt_durasi_siswa'],
                static fn($d): bool => !((int)($d['id_siswa'] ?? 0) === $idSiswa && (int)($d['id_jadwal'] ?? 0) === $idJadwal)
            ));
            $cbt2Db['cbt_soal_siswa'] = array_values(array_filter(
                $cbt2Db['cbt_soal_siswa'] ?? [],
                static fn($s): bool => !((int)($s['id_siswa'] ?? 0) === $idSiswa && (int)($s['id_jadwal'] ?? 0) === $idJadwal)
            ));
            $cbt2Db['cbt_nilai'] = array_values(array_filter(
                $cbt2Db['cbt_nilai'] ?? [],
                static fn($n): bool => !((int)($n['id_siswa'] ?? 0) === $idSiswa && (int)($n['id_jadwal'] ?? 0) === $idJadwal)
            ));
            $cbt2FlashMsg = 'Ujian ' . $targetNama . ' direset untuk ulang.';
        } else {
            foreach ($cbt2Db['cbt_durasi_siswa'] as &$d) {
                if ((int)($d['id_siswa'] ?? 0) === $idSiswa && (int)($d['id_jadwal'] ?? 0) === $idJadwal) {
                    $d['status'] = 1;
                    $d['reset'] = ($mode === 'reset_waktu') ? 1 : 2;
                    if ($mode === 'reset_waktu') {
                        $d['lama_ujian'] = '00:00:00';
                    }
                    $d['selesai'] = '';
                    $d['exam_session_id'] = '';
                    $d['hidden_since_ms'] = null;
                    $d['auto_finish_reason'] = '';
                    break;
                }
            }
            unset($d);
            $cbt2FlashMsg = $mode === 'reset_waktu'
                ? 'Waktu ujian ' . $targetNama . ' direset.'
                : 'Siswa ' . $targetNama . ' diizinkan melanjutkan ujian.';
        }

        if (!is_array($cbt2Db['log_ujian'] ?? null)) {
            $cbt2Db['log_ujian'] = [];
        }
        array_unshift($cbt2Db['log_ujian'], [
            'id_log' => cbt2NextId($cbt2Db['log_ujian'], 'id_log'),
            'log_time' => date('Y-m-d H:i:s'),
            'id_siswa' => $idSiswa,
            'id_jadwal' => $idJadwal,
            'log_type' => 3,
            'log_desc' => 'Pengawas/Admin melakukan ' . $mode,
            'address' => cbt2ClientIp(),
            'agent' => 'Admin',
            'device' => 'Web',
            'reset' => 1,
            'finish_time' => '',
        ]);
        cbt2SaveDb($cbt2Db);
        $cbt2FlashType = 'success';
    }
}

$lkFilter = cbt2BuildLevelKelasFilter($cbt2Db, $cbt2ActiveTp);
$selectedKelasId = $lkFilter['selectedKelasId'];
$selectedKelasName = $lkFilter['selectedKelasName'];
$studentSet = $lkFilter['studentSet'];

$validJadwals = [];
foreach (($cbt2Db['cbt_jadwal'] ?? []) as $jOpt) {
    $bkOpt = $cbt2BankMap[(string)($jOpt['id_bank'] ?? '')] ?? [];
    $parts = array_filter([
        trim((string)($bkOpt['bank_kode'] ?? '')),
        trim((string)($bkOpt['bank_nama'] ?? '')),
    ], static fn(string $v): bool => $v !== '');
    if (count($parts) > 0) {
        $validJadwals[] = ['jadwal' => $jOpt, 'label' => implode(' - ', $parts)];
    }
}

$reqJadwal = isset($_GET['jadwal']) ? (int)$_GET['jadwal'] : 0;
$hasReqJadwal = false;
foreach ($validJadwals as $vj) {
    if ((int)($vj['jadwal']['id_jadwal'] ?? 0) === $reqJadwal) {
        $hasReqJadwal = true;
        break;
    }
}
$effectiveJadwalId = $hasReqJadwal
    ? $reqJadwal
    : (int)($validJadwals[0]['jadwal']['id_jadwal'] ?? 0);

$classStudents = array_values(array_filter($cbt2Db['master_siswa'] ?? [], static function (array $s) use ($selectedKelasId, $studentSet): bool {
    if ($selectedKelasId === '') {
        return true;
    }
    return isset($studentSet[(string)($s['id_siswa'] ?? '')]);
}));

$durasiBySiswa = [];
$runningCount = 0;
$doneCount = 0;
foreach (($cbt2Db['cbt_durasi_siswa'] ?? []) as $d) {
    if ((int)($d['id_jadwal'] ?? 0) !== $effectiveJadwalId) {
        continue;
    }
    $sid = (string)($d['id_siswa'] ?? '');
    if ($selectedKelasId !== '' && !isset($studentSet[$sid])) {
        continue;
    }
    if (!isset($durasiBySiswa[$sid])) {
        $durasiBySiswa[$sid] = $d;
        $stVal = (int)($d['status'] ?? 0);
        if ($stVal === 1) {
            $runningCount++;
        } elseif ($stVal === 2) {
            $doneCount++;
        }
    }
}
$idleCount = max(0, count($classStudents) - $runningCount - $doneCount);

$jadwalControlHtml = '';
if (count($validJadwals) > 0) {
    $jadwalControlHtml = '<select name="jadwal" onchange="this.form.submit()" class="px-3 py-1.5 text-xs font-semibold bg-slate-50 border border-slate-300 rounded-lg text-slate-800">';
    foreach ($validJadwals as $vj) {
        $jid = (int)($vj['jadwal']['id_jadwal'] ?? 0);
        $sel = $jid === $effectiveJadwalId ? ' selected' : '';
        $jadwalControlHtml .= '<option value="' . $jid . '"' . $sel . '>' . e($vj['label']) . '</option>';
    }
    $jadwalControlHtml .= '</select>';
}

$heroStatsHtml = '<div class="grid grid-cols-3 gap-2 shrink-0">'
    . '<div class="rounded-xl bg-white/15 border border-white/25 px-3 py-1.5 text-center min-w-[74px]">'
    . '<div class="text-base font-extrabold tabular-nums">' . $runningCount . '</div>'
    . '<div class="text-[10px] text-amber-100">Ujian</div></div>'
    . '<div class="rounded-xl bg-white/15 border border-white/25 px-3 py-1.5 text-center min-w-[74px]">'
    . '<div class="text-base font-extrabold tabular-nums">' . $doneCount . '</div>'
    . '<div class="text-[10px] text-emerald-100">Selesai</div></div>'
    . '<div class="rounded-xl bg-white/15 border border-white/25 px-3 py-1.5 text-center min-w-[74px]">'
    . '<div class="text-base font-extrabold tabular-nums">' . $idleCount . '</div>'
    . '<div class="text-[10px] text-rose-100">Belum</div></div>'
    . '</div>';
?>
<div class="space-y-3">
  <?= cbt2RenderHero(
      'Status Pelaksanaan Ujian Siswa',
      'Pantau peserta yang sedang mengerjakan atau selesai serta lakukan reset sesi bila diperlukan.',
      'Pelaksanaan Ujian · Monitoring Langsung',
      'from-rose-600 via-pink-600 to-indigo-700',
      $heroStatsHtml,
      'activity'
  ) ?>

  <?= cbt2RenderFlash($cbt2FlashMsg, $cbt2FlashType) ?>

  <section class="bg-white border border-rose-200/80 rounded-xl overflow-hidden shadow-xs cbt2-fade-up cbt2-stagger-1">
    <div class="h-1 w-full bg-gradient-to-r from-rose-500 via-pink-500 to-indigo-600"></div>
    <div class="p-3 sm:p-3.5 space-y-3">
      <div class="flex flex-wrap items-center justify-between gap-2.5">
        <div class="flex flex-wrap items-center gap-2">
          <?= cbt2RenderLevelKelasFilterBar($lkFilter, 'ujian-cbt-2-cbtstatus', $jadwalControlHtml) ?>
        </div>
        <div class="relative min-w-[200px]">
          <i data-lucide="search" class="w-3.5 h-3.5 text-slate-400 absolute left-2.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
          <input
            type="text"
            id="cbt2-status-search"
            placeholder="Cari nama / NIS siswa..."
            class="w-full pl-8 pr-3 py-1.5 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-rose-500"
          >
        </div>
      </div>

      <div class="overflow-x-auto">
        <table class="w-full text-xs">
          <thead>
            <tr class="border-b border-slate-200 text-slate-500 text-left">
              <th class="py-2 pr-3 font-semibold">Siswa</th>
              <th class="py-2 pr-3 font-semibold">Status</th>
              <th class="py-2 pr-3 font-semibold">Mulai</th>
              <th class="py-2 pr-3 font-semibold">Lama Ujian</th>
              <th class="py-2 font-semibold text-right">Tindakan Pengawas</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100">
            <?php if (count($classStudents) === 0): ?>
              <tr>
                <td colspan="5" class="py-6 text-center text-xs text-slate-500">
                  Tidak ada data siswa untuk kelas <?= e($selectedKelasName) ?>.
                </td>
              </tr>
            <?php else: ?>
              <?php foreach ($classStudents as $s):
                $sid = (int)($s['id_siswa'] ?? 0);
                $dur = $durasiBySiswa[(string)$sid] ?? null;
                $st = $dur !== null ? (int)($dur['status'] ?? 0) : 0;
                $statusTxt = $dur === null ? 'Belum Mulai' : ($st === 1 ? 'Sedang Ujian' : 'Selesai');
                $stCls = $dur !== null && $st === 2 ? 'text-emerald-700' : ($dur !== null && $st === 1 ? 'text-amber-700' : 'text-slate-400');
                $searchStr = strtolower((string)($s['nama'] ?? '') . ' ' . (string)($s['nis'] ?? ''));
              ?>
                <tr class="cbt2-status-row hover:bg-rose-50/30 transition-colors" data-search="<?= e($searchStr) ?>">
                  <td class="py-2 pr-3 font-medium text-slate-900">
                    <?= e((string)($s['nama'] ?? '-')) ?> <span class="text-slate-400 font-mono tabular-nums">(<?= e((string)($s['nis'] ?? '-')) ?>)</span>
                  </td>
                  <td class="py-2 pr-3">
                    <span class="font-semibold <?= $stCls ?>"><?= e($statusTxt) ?></span>
                  </td>
                  <td class="py-2 pr-3 font-mono tabular-nums text-slate-600"><?= e((string)($dur['mulai'] ?? '-')) ?></td>
                  <td class="py-2 pr-3 font-mono tabular-nums text-slate-800"><?= e((string)($dur['lama_ujian'] ?? '00:00:00')) ?></td>
                  <td class="py-2 text-right space-x-1.5">
                    <?php if ($cbt2IsStaff && $dur !== null && $effectiveJadwalId > 0): ?>
                      <form method="post" class="inline">
                        <input type="hidden" name="cbt2_action" value="reset_siswa">
                        <input type="hidden" name="id_siswa" value="<?= $sid ?>">
                        <input type="hidden" name="id_jadwal" value="<?= $effectiveJadwalId ?>">
                        <input type="hidden" name="mode" value="izinkan">
                        <button
                          type="submit"
                          class="px-2.5 py-1 text-[11px] font-semibold border border-emerald-200 bg-emerald-50 text-emerald-800 hover:bg-emerald-100 rounded-md cursor-pointer"
                        >
                          Izinkan Lanjut
                        </button>
                      </form>
                      <form method="post" class="inline">
                        <input type="hidden" name="cbt2_action" value="reset_siswa">
                        <input type="hidden" name="id_siswa" value="<?= $sid ?>">
                        <input type="hidden" name="id_jadwal" value="<?= $effectiveJadwalId ?>">
                        <input type="hidden" name="mode" value="ulangi">
                        <button
                          type="submit"
                          class="px-2.5 py-1 text-[11px] font-semibold border border-rose-200 bg-rose-50 text-rose-700 hover:bg-rose-100 rounded-md cursor-pointer inline-flex items-center gap-1"
                        >
                          <i data-lucide="rotate-ccw" class="w-3 h-3"></i> Reset Ulang
                        </button>
                      </form>
                    <?php endif; ?>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </section>
</div>

<script>
(function () {
  var searchEl = document.getElementById('cbt2-status-search');
  var rows = document.querySelectorAll('.cbt2-status-row');
  if (searchEl) {
    searchEl.addEventListener('input', function () {
      var q = searchEl.value.trim().toLowerCase();
      rows.forEach(function (tr) {
        tr.style.display = !q || (tr.getAttribute('data-search') || '').indexOf(q) !== -1 ? '' : 'none';
      });
    });
  }
})();
</script>
