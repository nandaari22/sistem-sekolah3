<?php
declare(strict_types=1);

/**
 * Modul: Analisis Butir Soal Ujian CBT 2
 * File: views/cbt2/cbtanalisis.php
 */

$lkFilter = cbt2BuildLevelKelasFilter($cbt2Db, $cbt2ActiveTp);
$selectedKelasId = $lkFilter['selectedKelasId'];
$selectedKelasName = $lkFilter['selectedKelasName'];
$studentSet = $lkFilter['studentSet'];

$jadwalMap = cbt2IndexBy($cbt2Db['cbt_jadwal'] ?? [], 'id_jadwal');
$validJadwals = [];
foreach (($cbt2Db['cbt_jadwal'] ?? []) as $jOpt) {
    $bkOpt = $cbt2BankMap[(string)($jOpt['id_bank'] ?? '')] ?? [];
    $parts = array_filter([
        trim((string)($bkOpt['bank_kode'] ?? '')),
        trim((string)($bkOpt['bank_nama'] ?? '')),
    ], static fn(string $v): bool => $v !== '');
    $label = count($parts) > 0 ? implode(' - ', $parts) : ('Jadwal #' . (int)($jOpt['id_jadwal'] ?? 0));
    $validJadwals[] = ['jadwal' => $jOpt, 'label' => $label];
}
$firstJadwalId = (int)($validJadwals[0]['jadwal']['id_jadwal'] ?? 0);
$filterJadwal = isset($_GET['jadwal']) ? (int)$_GET['jadwal'] : $firstJadwalId;
$selectedJadwal = $jadwalMap[(string)$filterJadwal] ?? null;
$targetBankId = isset($_GET['bank_id']) && (int)$_GET['bank_id'] > 0
    ? (int)$_GET['bank_id']
    : ($selectedJadwal !== null ? (int)($selectedJadwal['id_bank'] ?? 0) : 0);

$soalList = array_values(array_filter($cbt2Db['cbt_soal'] ?? [], static function (array $s) use ($targetBankId): bool {
    return $targetBankId <= 0 || (int)($s['bank_id'] ?? 0) === $targetBankId;
}));
$jawabanList = array_values(array_filter($cbt2Db['cbt_soal_siswa'] ?? [], static function (array $jw) use ($selectedKelasId, $studentSet, $filterJadwal, $targetBankId): bool {
    if ($filterJadwal > 0 && (int)($jw['id_jadwal'] ?? 0) !== $filterJadwal) {
        return false;
    }
    if ($targetBankId > 0 && (int)($jw['id_bank'] ?? 0) !== $targetBankId) {
        return false;
    }
    if ($selectedKelasId === '') {
        return true;
    }
    return isset($studentSet[(string)($jw['id_siswa'] ?? '')]);
}));

$stats = [];
foreach ($jawabanList as $jw) {
    $sid = (string)($jw['id_soal'] ?? '');
    if ($sid === '') {
        continue;
    }
    if (!isset($stats[$sid])) {
        $stats[$sid] = ['total' => 0, 'benar' => 0];
    }
    $stats[$sid]['total']++;
    if ((float)($jw['nilai_koreksi'] ?? 0) > 0) {
        $stats[$sid]['benar']++;
    }
}

$cntMudah = 0;
$cntSedang = 0;
$cntSukar = 0;
foreach ($soalList as $so) {
    $sid = (string)($so['id_soal'] ?? '');
    $st = $stats[$sid] ?? ['total' => 0, 'benar' => 0];
    if ($st['total'] > 0) {
        $p = (int)round(($st['benar'] / $st['total']) * 100);
        if ($p >= 70) {
            $cntMudah++;
        } elseif ($p >= 35) {
            $cntSedang++;
        } else {
            $cntSukar++;
        }
    }
}

$jadwalControlHtml = '';
if (count($validJadwals) > 0) {
    $jadwalControlHtml = '<select name="jadwal" onchange="this.form.submit()" class="px-3 py-1.5 text-xs font-semibold bg-slate-50 border border-slate-300 rounded-lg text-slate-800">';
    foreach ($validJadwals as $vj) {
        $jid = (int)($vj['jadwal']['id_jadwal'] ?? 0);
        $sel = $jid === $filterJadwal ? ' selected' : '';
        $jadwalControlHtml .= '<option value="' . $jid . '"' . $sel . '>' . e($vj['label']) . '</option>';
    }
    $jadwalControlHtml .= '</select>';
}

$heroStatsHtml = '<div class="grid grid-cols-3 gap-2">'
    . '<div class="rounded-xl bg-white/15 border border-white/25 px-3 py-1.5 text-center min-w-[70px]">'
    . '<div class="text-base font-extrabold tabular-nums">' . $cntMudah . '</div>'
    . '<div class="text-[10px] text-emerald-100">Mudah</div></div>'
    . '<div class="rounded-xl bg-white/15 border border-white/25 px-3 py-1.5 text-center min-w-[70px]">'
    . '<div class="text-base font-extrabold tabular-nums">' . $cntSedang . '</div>'
    . '<div class="text-[10px] text-amber-100">Sedang</div></div>'
    . '<div class="rounded-xl bg-white/15 border border-white/25 px-3 py-1.5 text-center min-w-[70px]">'
    . '<div class="text-base font-extrabold tabular-nums">' . $cntSukar . '</div>'
    . '<div class="text-[10px] text-rose-100">Sukar</div></div>'
    . '</div>';
?>
<div class="space-y-3">
  <?= cbt2RenderHero(
      'Analisis Butir Soal',
      'Distribusi ketepatan jawaban peserta dan tingkat kesukaran setiap butir soal.',
      'Pelaksanaan Ujian · Evaluasi Soal',
      'from-cyan-700 via-teal-700 to-emerald-600',
      $heroStatsHtml,
      'bar-chart-3'
  ) ?>

  <section class="bg-white border border-teal-200/80 rounded-xl overflow-hidden shadow-xs cbt2-fade-up cbt2-stagger-1">
    <div class="h-1 w-full bg-gradient-to-r from-cyan-500 via-teal-500 to-emerald-500"></div>
    <div class="p-3 sm:p-3.5 space-y-3">
      <div class="flex flex-wrap items-center justify-between gap-2.5">
        <div class="flex flex-wrap items-center gap-2">
          <?= cbt2RenderLevelKelasFilterBar($lkFilter, 'ujian-cbt-2-cbtanalisis', $jadwalControlHtml) ?>
        </div>
        <span class="text-xs font-semibold text-slate-700 tabular-nums"><?= count($soalList) ?> butir soal · <?= e($selectedKelasName) ?></span>
      </div>

      <?php if (count($soalList) === 0): ?>
        <?= cbt2RenderEmptyState('Belum ada data analisis soal', 'Analisis otomatis tersedia setelah terdapat butir soal pada bank soal jadwal terpilih.', 'bar-chart-3') ?>
      <?php else: ?>
        <div class="overflow-x-auto">
          <table class="w-full text-xs">
            <thead>
              <tr class="border-b border-slate-200 text-slate-500 text-left">
                <th class="py-2 pr-3 font-semibold">No</th>
                <th class="py-2 pr-3 font-semibold">Tipe Soal</th>
                <th class="py-2 pr-3 font-semibold text-center">Dijawab</th>
                <th class="py-2 pr-3 font-semibold text-center">Benar</th>
                <th class="py-2 pr-3 font-semibold w-44">Rasio Benar</th>
                <th class="py-2 font-semibold text-right">Kategori</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
              <?php foreach ($soalList as $idx => $so):
                $sid = (string)($so['id_soal'] ?? '');
                $st = $stats[$sid] ?? ['total' => 0, 'benar' => 0];
                $pct = $st['total'] > 0 ? (int)round(($st['benar'] / $st['total']) * 100) : 0;
                $kat = $st['total'] === 0 ? 'Belum ada data' : ($pct >= 70 ? 'Mudah' : ($pct >= 35 ? 'Sedang' : 'Sukar'));
                $barColor = $pct >= 70 ? 'from-emerald-500 to-teal-500' : ($pct >= 35 ? 'from-amber-500 to-orange-500' : 'from-rose-500 to-pink-500');
                $txtColor = $st['total'] === 0 ? 'text-slate-400' : ($pct >= 70 ? 'text-emerald-700' : ($pct >= 35 ? 'text-amber-700' : 'text-rose-700'));
              ?>
                <tr class="hover:bg-teal-50/30 transition-colors">
                  <td class="py-2 pr-3 font-mono font-bold text-slate-700 tabular-nums">#<?= $idx + 1 ?></td>
                  <td class="py-2 pr-3 font-medium text-slate-800"><?= e(cbt2JenisSoalLabel((int)($so['jenis'] ?? 1))) ?></td>
                  <td class="py-2 pr-3 text-center font-mono tabular-nums"><?= (int)$st['total'] ?></td>
                  <td class="py-2 pr-3 text-center font-mono font-semibold text-emerald-700 tabular-nums"><?= (int)$st['benar'] ?></td>
                  <td class="py-2 pr-3">
                    <div class="flex items-center gap-2">
                      <div class="flex-1 h-2 bg-slate-100 rounded-full overflow-hidden">
                        <div class="h-full rounded-full bg-gradient-to-r <?= $barColor ?>" style="width: <?= $pct ?>%"></div>
                      </div>
                      <span class="font-mono font-semibold tabular-nums w-9 text-right"><?= $pct ?>%</span>
                    </div>
                  </td>
                  <td class="py-2 text-right font-bold <?= $txtColor ?>"><?= e($kat) ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>
  </section>
</div>
