<?php
declare(strict_types=1);

/**
 * Modul: Nilai & Hasil Ujian Siswa
 * File: views/cbt2/siswa_nilai.php
 */

$idSiswa = (string)($cbt2CurrentSiswa['id_siswa'] ?? '');
$siswaNama = (string)($cbt2CurrentSiswa['nama'] ?? $user['name'] ?? 'Peserta Didik');
$jadwalMap = cbt2IndexBy($cbt2Db['cbt_jadwal'] ?? [], 'id_jadwal');
$myNilai = array_values(array_filter(
    $cbt2Db['cbt_nilai'] ?? [],
    static fn(array $n): bool => $idSiswa === '' || (string)($n['id_siswa'] ?? '') === $idSiswa
));
$myLogs = array_values(array_filter(
    $cbt2Db['log_materi'] ?? [],
    static fn(array $l): bool => ($idSiswa === '' || (string)($l['id_siswa'] ?? '') === $idSiswa) && trim((string)($l['nilai'] ?? '')) !== ''
));

$visibleTotals = [];
foreach ($myNilai as $n) {
    $j = $jadwalMap[(string)($n['id_jadwal'] ?? '')] ?? [];
    if ((int)($j['hasil_tampil'] ?? 1) !== 1) {
        continue;
    }
    $visibleTotals[] = cbt2TotalScore($n);
}
$avgCbt = count($visibleTotals) > 0 ? number_format(array_sum($visibleTotals) / count($visibleTotals), 1) : '-';
$maxCbt = count($visibleTotals) > 0 ? number_format(max($visibleTotals), 1) : '-';

$heroStatsHtml = '<div class="grid grid-cols-3 gap-2">'
    . '<div class="rounded-xl bg-white/15 border border-white/25 px-3 py-1.5 text-center min-w-[72px]">'
    . '<div class="text-base font-extrabold tabular-nums">' . e($avgCbt) . '</div>'
    . '<div class="text-[10px] text-amber-100">Rata CBT</div></div>'
    . '<div class="rounded-xl bg-white/15 border border-white/25 px-3 py-1.5 text-center min-w-[72px]">'
    . '<div class="text-base font-extrabold tabular-nums">' . e($maxCbt) . '</div>'
    . '<div class="text-[10px] text-amber-100">Tertinggi</div></div>'
    . '<div class="rounded-xl bg-white/15 border border-white/25 px-3 py-1.5 text-center min-w-[72px]">'
    . '<div class="text-base font-extrabold tabular-nums">' . count($myLogs) . '</div>'
    . '<div class="text-[10px] text-amber-100">Tugas</div></div>'
    . '</div>';
?>
<div class="space-y-3">
  <?= cbt2RenderHero(
      'Nilai & Hasil Ujian Saya',
      'Rangkuman nilai ujian CBT 2 dan evaluasi tugas harian ' . $siswaNama . '.',
      'Portal Siswa · Capaian Belajar',
      'from-amber-500 via-orange-500 to-rose-600',
      $heroStatsHtml,
      'trophy'
  ) ?>

  <section class="bg-white border border-amber-200/80 rounded-xl overflow-hidden shadow-xs cbt2-fade-up">
    <div class="h-1 w-full bg-gradient-to-r from-amber-500 via-orange-500 to-rose-500"></div>
    <div class="p-3 sm:p-3.5 space-y-2.5">
      <div class="flex items-center justify-between">
        <h3 class="font-display text-sm font-bold text-slate-900 flex items-center gap-1.5">
          <i data-lucide="award" class="w-4 h-4 text-amber-600"></i>
          <span>Nilai Ujian CBT Saya</span>
        </h3>
        <span class="text-[11px] font-medium text-slate-500 tabular-nums"><?= count($myNilai) ?> ujian</span>
      </div>
      <div class="overflow-x-auto">
        <table class="w-full text-xs">
          <thead>
            <tr class="border-b border-slate-200 text-slate-500 text-left">
              <th class="py-2 pr-3 font-semibold">Mata Pelajaran / Ujian</th>
              <th class="py-2 pr-3 font-semibold text-right">PG</th>
              <th class="py-2 pr-3 font-semibold text-right">Kompleks</th>
              <th class="py-2 pr-3 font-semibold text-right">Jodohkan</th>
              <th class="py-2 pr-3 font-semibold text-right">Isian</th>
              <th class="py-2 pr-3 font-semibold text-right">Esai</th>
              <th class="py-2 font-semibold text-right">Total Nilai</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100">
            <?php if (count($myNilai) === 0): ?>
              <tr>
                <td colspan="7" class="py-6 text-center text-xs text-slate-500">
                  Belum ada hasil ujian yang dipublikasikan.
                </td>
              </tr>
            <?php else: ?>
              <?php foreach ($myNilai as $n):
                $j = $jadwalMap[(string)($n['id_jadwal'] ?? '')] ?? [];
                $bank = $cbt2BankMap[(string)($j['id_bank'] ?? '')] ?? [];
                $mapel = $cbt2MapelMap[(string)($bank['bank_mapel_id'] ?? '')] ?? [];
                $showScore = ((int)($j['hasil_tampil'] ?? 1) === 1);
                $total = cbt2TotalScore($n);
              ?>
                <tr class="hover:bg-amber-50/30 transition-colors">
                  <td class="py-2 pr-3 font-semibold text-slate-900">
                    <?= e((string)($mapel['nama_mapel'] ?? ('Jadwal #' . ($n['id_jadwal'] ?? '-')))) ?>
                    <?php if (!empty($bank['bank_kode'])): ?>
                      <span class="font-mono text-slate-500">(<?= e((string)$bank['bank_kode']) ?>)</span>
                    <?php endif; ?>
                  </td>
                  <td class="py-2 pr-3 text-right font-mono tabular-nums"><?= e((string)($n['pg_nilai'] ?? 0)) ?></td>
                  <td class="py-2 pr-3 text-right font-mono tabular-nums"><?= e((string)($n['kompleks_nilai'] ?? 0)) ?></td>
                  <td class="py-2 pr-3 text-right font-mono tabular-nums"><?= e((string)($n['jodohkan_nilai'] ?? 0)) ?></td>
                  <td class="py-2 pr-3 text-right font-mono tabular-nums"><?= e((string)($n['isian_nilai'] ?? 0)) ?></td>
                  <td class="py-2 pr-3 text-right font-mono tabular-nums"><?= e((string)($n['essai_nilai'] ?? 0)) ?></td>
                  <td class="py-2 text-right font-mono font-bold text-orange-700 tabular-nums">
                    <?= $showScore ? number_format($total, 2) : 'Disembunyikan' ?>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </section>

  <section class="bg-white border border-teal-200/80 rounded-xl overflow-hidden shadow-xs cbt2-fade-up cbt2-stagger-1">
    <div class="h-1 w-full bg-gradient-to-r from-teal-500 via-emerald-500 to-cyan-500"></div>
    <div class="p-3 sm:p-3.5 space-y-2.5">
      <h3 class="font-display text-sm font-bold text-slate-900">Nilai Tugas Harian E-Learning</h3>
      <div class="overflow-x-auto">
        <table class="w-full text-xs">
          <thead>
            <tr class="border-b border-slate-200 text-slate-500 text-left">
              <th class="py-2 pr-3 font-semibold">Aktivitas</th>
              <th class="py-2 pr-3 font-semibold">Catatan Guru</th>
              <th class="py-2 font-semibold text-right">Nilai</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100">
            <?php if (count($myLogs) === 0): ?>
              <tr>
                <td colspan="3" class="py-5 text-center text-xs text-slate-500">
                  Belum ada nilai tugas harian yang tercatat.
                </td>
              </tr>
            <?php else: ?>
              <?php foreach ($myLogs as $l): ?>
                <tr class="hover:bg-teal-50/30 transition-colors">
                  <td class="py-2 pr-3 font-semibold text-slate-900"><?= e((string)($l['log_desc'] ?? 'Aktivitas E-Learning')) ?></td>
                  <td class="py-2 pr-3 text-slate-600"><?= e(trim((string)($l['catatan'] ?? '')) !== '' ? (string)$l['catatan'] : '-') ?></td>
                  <td class="py-2 text-right font-mono font-bold text-emerald-700 tabular-nums"><?= e((string)($l['nilai'] ?? '-')) ?></td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </section>
</div>
