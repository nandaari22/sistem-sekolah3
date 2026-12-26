<?php
declare(strict_types=1);

/**
 * Modul: Catatan Guru & Wali Kelas
 * File: views/cbt2/siswa_catatan.php
 */

$cgwKelasMap = cbt2IndexBy($cbt2Db['master_kelas'] ?? [], 'id_kelas');
$studentKelasSet = cbt2ResolveStudentClassIdSet($cbt2Db, $cbt2CurrentSiswa, $user);
$studentKelasNames = [];
foreach (array_keys($studentKelasSet) as $kid) {
    if (isset($cgwKelasMap[(string)$kid])) {
        $studentKelasNames[] = (string)($cgwKelasMap[(string)$kid]['nama_kelas'] ?? '');
    }
}
$studentKelasNames = array_values(array_filter($studentKelasNames, static fn (string $n): bool => trim($n) !== ''));

$catMapel = cbt2FilterCatatanForStudent($cbt2Db, $cbt2Db['kelas_catatan_mapel'] ?? [], $cbt2CurrentSiswa, $user);
$catWali = cbt2FilterCatatanForStudent($cbt2Db, $cbt2Db['kelas_catatan_wali'] ?? [], $cbt2CurrentSiswa, $user);
$totalCatatan = count($catMapel) + count($catWali);

$levelLabels = [
    '1' => ['label' => 'Saran / Motivasi', 'color' => 'text-sky-700'],
    '2' => ['label' => 'Teguran', 'color' => 'text-amber-700'],
    '3' => ['label' => 'Peringatan', 'color' => 'text-rose-700'],
    '4' => ['label' => 'Prestasi / Apresiasi', 'color' => 'text-emerald-700'],
];

$heroRight = '<div class="rounded-xl bg-white/15 border border-white/25 px-3.5 py-2 text-center min-w-[82px] shrink-0">'
    . '<div class="text-lg font-extrabold tabular-nums">' . $totalCatatan . '</div>'
    . '<div class="text-[11px] text-pink-100">Catatan</div>'
    . '</div>';
?>
<div class="space-y-3">
  <?= cbt2RenderHero(
      'Catatan Guru & Wali',
      'Catatan khusus kelas ' . (count($studentKelasNames) > 0 ? implode(', ', $studentKelasNames) : '-') . ' — kelas lain tidak dapat membaca catatan ini.',
      'Portal Siswa · Catatan',
      'from-rose-600 via-pink-600 to-fuchsia-600',
      $heroRight,
      'message-square'
  ) ?>

  <div class="grid grid-cols-1 lg:grid-cols-2 gap-3 cbt2-fade-up">
    <section class="bg-white border border-rose-200/80 rounded-xl overflow-hidden shadow-xs">
      <div class="h-1 bg-gradient-to-r from-rose-500 via-pink-500 to-fuchsia-500"></div>
      <div class="p-3 sm:p-3.5 space-y-2.5">
        <div class="flex items-center justify-between gap-2">
          <h3 class="text-sm font-bold text-slate-900">Catatan Guru Mapel</h3>
          <span class="text-xs font-bold text-rose-600 tabular-nums"><?= count($catMapel) ?> catatan</span>
        </div>
        <?php if (count($catMapel) === 0): ?>
          <div class="py-6 text-center text-xs text-slate-500 border border-dashed border-slate-200 bg-slate-50/50 rounded-xl">
            Belum ada catatan dari guru mata pelajaran.
          </div>
        <?php else: ?>
          <div class="divide-y divide-slate-100">
            <?php foreach ($catMapel as $c):
              $sObj = !empty($c['id_siswa']) ? ($cbt2SiswaMap[(string)$c['id_siswa']] ?? null) : null;
              $kObj = !empty($c['id_kelas']) ? ($cgwKelasMap[(string)$c['id_kelas']] ?? null) : null;
              $kName = $kObj ? (string)($kObj['nama_kelas'] ?? '') : '';
              $lvl = $levelLabels[(string)($c['level'] ?? '1')] ?? $levelLabels['1'];
            ?>
              <div class="py-2.5 text-xs space-y-1">
                <div class="flex items-start justify-between gap-2">
                  <div class="min-w-0">
                    <div class="font-bold text-slate-900 truncate"><?= e($sObj ? (string)($sObj['nama'] ?? 'Siswa') : 'Seluruh Siswa Kelas') ?><?php if ($kName !== ''): ?> <span class="font-normal text-slate-500">· <?= e($kName) ?></span><?php endif; ?></div>
                    <div class="text-[11px] font-semibold <?= e($lvl['color']) ?>"><?= e($lvl['label']) ?></div>
                  </div>
                  <span class="text-[11px] font-medium tabular-nums text-rose-700 shrink-0"><?= e((string)($c['tgl'] ?? '-')) ?></span>
                </div>
                <p class="text-slate-700 text-xs leading-relaxed"><?= e((string)($c['text'] ?? '-')) ?></p>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>
    </section>

    <section class="bg-white border border-indigo-200/80 rounded-xl overflow-hidden shadow-xs">
      <div class="h-1 bg-gradient-to-r from-indigo-500 via-violet-500 to-purple-500"></div>
      <div class="p-3 sm:p-3.5 space-y-2.5">
        <div class="flex items-center justify-between gap-2">
          <h3 class="text-sm font-bold text-slate-900">Catatan Wali Kelas</h3>
          <span class="text-xs font-bold text-indigo-600 tabular-nums"><?= count($catWali) ?> catatan</span>
        </div>
        <?php if (count($catWali) === 0): ?>
          <div class="py-6 text-center text-xs text-slate-500 border border-dashed border-slate-200 bg-slate-50/50 rounded-xl">
            Belum ada catatan dari wali kelas.
          </div>
        <?php else: ?>
          <div class="divide-y divide-slate-100">
            <?php foreach ($catWali as $c):
              $sObj = !empty($c['id_siswa']) ? ($cbt2SiswaMap[(string)$c['id_siswa']] ?? null) : null;
              $kObj = !empty($c['id_kelas']) ? ($cgwKelasMap[(string)$c['id_kelas']] ?? null) : null;
              $kName = $kObj ? (string)($kObj['nama_kelas'] ?? '') : '';
              $lvl = $levelLabels[(string)($c['level'] ?? '1')] ?? $levelLabels['1'];
            ?>
              <div class="py-2.5 text-xs space-y-1">
                <div class="flex items-start justify-between gap-2">
                  <div class="min-w-0">
                    <div class="font-bold text-slate-900 truncate"><?= e($sObj ? (string)($sObj['nama'] ?? 'Siswa') : 'Seluruh Siswa Kelas') ?><?php if ($kName !== ''): ?> <span class="font-normal text-slate-500">· <?= e($kName) ?></span><?php endif; ?></div>
                    <div class="text-[11px] font-semibold <?= e($lvl['color']) ?>"><?= e($lvl['label']) ?></div>
                  </div>
                  <span class="text-[11px] font-medium tabular-nums text-indigo-700 shrink-0"><?= e((string)($c['tgl'] ?? '-')) ?></span>
                </div>
                <p class="text-slate-700 text-xs leading-relaxed"><?= e((string)($c['text'] ?? '-')) ?></p>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>
    </section>
  </div>
</div>
