<?php
declare(strict_types=1);

/**
 * Modul: Kehadiran Siswa
 * File: views/cbt2/siswa_absensi.php
 */

$idSiswa = (string)($cbt2CurrentSiswa['id_siswa'] ?? '');
$nisSiswa = (string)($cbt2CurrentSiswa['nis'] ?? '-');
$namaSiswa = (string)($cbt2CurrentSiswa['nama'] ?? $user['name'] ?? 'Peserta Didik');

$logs = array_values(array_filter(
    $cbt2Db['log_materi'] ?? [],
    static fn(array $l): bool => $idSiswa === '' || (string)($l['id_siswa'] ?? '') === $idSiswa
));
$totalHadir = count($logs);
$latestLog = $totalHadir > 0 ? $logs[$totalHadir - 1] : null;

$scoredValues = [];
foreach ($logs as $lg) {
    $val = (float)($lg['nilai'] ?? 0);
    if ($val > 0) {
        $scoredValues[] = $val;
    }
}
$avgNilai = count($scoredValues) > 0 ? number_format(array_sum($scoredValues) / count($scoredValues), 1) : '-';

$heroRight = '<div class="grid grid-cols-3 gap-2">'
    . '<div class="rounded-xl bg-white/15 border border-white/25 px-3 py-1.5 text-center min-w-[72px]">'
    . '<div class="text-base font-extrabold tabular-nums">1</div>'
    . '<div class="text-[10px] text-white/85">Peserta</div></div>'
    . '<div class="rounded-xl bg-white/15 border border-white/25 px-3 py-1.5 text-center min-w-[72px]">'
    . '<div class="text-base font-extrabold tabular-nums">' . $totalHadir . '</div>'
    . '<div class="text-[10px] text-white/85">Aktivitas</div></div>'
    . '<div class="rounded-xl bg-white/15 border border-white/25 px-3 py-1.5 text-center min-w-[72px]">'
    . '<div class="text-base font-extrabold tabular-nums">' . e($avgNilai) . '</div>'
    . '<div class="text-[10px] text-white/85">Rata Nilai</div></div>'
    . '</div>';
?>
<div class="space-y-3">
  <?= cbt2RenderHero(
      'Kehadiran E-Learning',
      'Pantau aktivitas pembelajaran, presensi daring, dan penilaian tugas harian peserta didik.',
      'Portal Siswa · Pembelajaran Daring',
      'from-teal-600 via-cyan-600 to-sky-600',
      $heroRight,
      'user-check'
  ) ?>

  <section class="bg-white border border-emerald-200/80 rounded-xl overflow-hidden shadow-xs cbt2-fade-up">
    <div class="h-1 w-full bg-gradient-to-r from-emerald-500 via-teal-500 to-cyan-500"></div>
    <div class="p-3 sm:p-3.5 space-y-3">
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
            <tr class="hover:bg-emerald-50/30 transition-colors">
              <td class="py-2 pr-3 font-mono tabular-nums text-slate-600"><?= e($nisSiswa) ?></td>
              <td class="py-2 pr-3 font-semibold text-slate-900"><?= e($namaSiswa) ?></td>
              <td class="py-2 pr-3 text-slate-600 tabular-nums">
                <?= $totalHadir ?> aktivitas<?= $latestLog !== null ? (' · ' . e((string)($latestLog['log_desc'] ?? ''))) : '' ?>
              </td>
              <td class="py-2 pr-3 font-mono font-bold text-emerald-700 tabular-nums">
                <?= e($latestLog !== null && trim((string)($latestLog['nilai'] ?? '')) !== '' ? (string)$latestLog['nilai'] : '-') ?>
              </td>
              <td class="py-2 font-medium text-teal-700">
                <?= e($latestLog !== null && trim((string)($latestLog['catatan'] ?? '')) !== '' ? (string)$latestLog['catatan'] : 'Hadir / Aktif') ?>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <?php if ($totalHadir > 0): ?>
        <div class="pt-2 border-t border-slate-100 space-y-2">
          <h3 class="font-display text-xs font-bold text-slate-800">Riwayat Aktivitas Terakhir</h3>
          <div class="overflow-x-auto">
            <table class="w-full text-xs">
              <thead>
                <tr class="border-b border-slate-200 text-slate-500 text-left">
                  <th class="py-1.5 pr-3 font-semibold">Waktu</th>
                  <th class="py-1.5 pr-3 font-semibold">Aktivitas</th>
                  <th class="py-1.5 font-semibold">Status</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-slate-100">
                <?php foreach (array_reverse($logs) as $l):
                  $done = ((int)($l['finish_time'] ?? 0) > 0 || !empty($l['finish_time']));
                ?>
                  <tr class="hover:bg-cyan-50/35 transition-colors">
                    <td class="py-1.5 pr-3 text-slate-600 tabular-nums"><?= e((string)($l['log_time'] ?? '-')) ?></td>
                    <td class="py-1.5 pr-3 text-slate-700"><?= e((string)($l['log_desc'] ?? ($l['text'] ?? 'Mengakses materi/tugas'))) ?></td>
                    <td class="py-1.5 font-bold <?= $done ? 'text-emerald-700' : 'text-cyan-700' ?>"><?= $done ? 'Selesai' : 'Hadir' ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>
      <?php endif; ?>
    </div>
  </section>
</div>
