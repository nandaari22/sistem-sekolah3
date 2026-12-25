<?php
declare(strict_types=1);

$kelasList = $cbtAdminData['kelas'] ?? [];
$siswaAll = $cbtAdminData['siswa'] ?? [];
$filterCtx = cbtBuildFilterContext($kelasList, $_GET['tingkat'] ?? null, $_GET['kelas'] ?? null);
$activeKelas = (string)$filterCtx['activeKelas'];

$filteredSiswa = $activeKelas !== ''
    ? array_values(array_filter($siswaAll, static fn(array $sw): bool => (string)($sw['XKodeKelas'] ?? '') === $activeKelas))
    : [];

$ctx = $cbtKopCtx;
$kop = is_array($ctx['kop'] ?? null) ? $ctx['kop'] : [];
$line1Text = trim((string)($kop['line1']['text'] ?? ''));
$line2Text = trim((string)($kop['line2']['text'] ?? '')) ?: 'DINAS PENDIDIKAN';
?>
<div class="mb-5 pb-4 border-b border-slate-100 flex flex-wrap items-center justify-between gap-3 no-print">
  <div class="flex flex-wrap items-center gap-3">
    <?= cbtRenderTingkatKelasControls($filterCtx, 'Tingkat Kelas') ?>
  </div>
  <button type="button" onclick="window.print()" <?= count($filteredSiswa) === 0 ? 'disabled' : '' ?> class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 disabled:opacity-50 text-white text-xs font-semibold rounded-xl transition-colors cursor-pointer">Cetak Kartu Ujian</button>
</div>

<div class="grid sm:grid-cols-2 gap-4">
  <?php if (count($filteredSiswa) === 0): ?>
    <div class="sm:col-span-2 bg-slate-50/70 border border-slate-200/80 rounded-2xl px-6 py-10 text-center text-sm text-slate-500">
      Belum ada peserta ujian pada kelas yang dipilih.
    </div>
  <?php else: ?>
    <?php foreach ($filteredSiswa as $sw):
      $jkRaw = strtoupper(trim((string)($sw['XJenisKelamin'] ?? '')));
      $jkLabel = ($jkRaw === 'P' || $jkRaw === 'PEREMPUAN')
          ? 'Perempuan'
          : (($jkRaw === 'L' || $jkRaw === 'LAKI-LAKI') ? 'Laki-laki' : '-');
      $ta = trim((string)($sw['XSetId'] ?? '')) ?: (string)($ctx['academicYear'] ?? '2026/2027');
    ?>
      <div class="bg-slate-50/50 rounded-2xl p-5 break-inside-avoid border border-slate-200/80">
        <div class="pb-2 mb-2.5">
          <div class="flex items-center gap-3">
            <?php if (!empty($ctx['logoLeft'])): ?>
              <img src="<?= e((string)$ctx['logoLeft']) ?>" alt="Logo" class="w-12 h-12 object-contain shrink-0">
            <?php endif; ?>
            <div class="flex-1 text-center leading-tight min-w-0">
              <?php if ($line1Text !== ''): ?>
                <div class="text-[9px] font-bold text-slate-700 truncate"><?= e($line1Text) ?></div>
              <?php endif; ?>
              <div class="text-[10px] font-bold text-slate-800 truncate"><?= e($line2Text) ?></div>
              <div class="font-bold text-xs text-slate-900 truncate"><?= e((string)($ctx['schoolName'] ?? '')) ?></div>
              <?php if (!empty($ctx['schoolAddress'])): ?>
                <div class="text-[9.5px] text-slate-600 truncate"><?= e((string)$ctx['schoolAddress']) ?></div>
              <?php endif; ?>
              <?php if (!empty($ctx['schoolCity'])): ?>
                <div class="text-[9.5px] font-semibold text-slate-700 truncate"><?= e((string)$ctx['schoolCity']) ?></div>
              <?php endif; ?>
            </div>
            <?php if (!empty($ctx['logoRight'])): ?>
              <img src="<?= e((string)$ctx['logoRight']) ?>" alt="Logo Kanan" class="w-12 h-12 object-contain shrink-0">
            <?php else: ?>
              <div class="w-8 shrink-0"></div>
            <?php endif; ?>
          </div>
          <div class="mt-2">
            <div class="border-t-2 border-slate-800"></div>
            <div class="mt-[2px] border-t border-slate-600"></div>
          </div>
          <div class="text-center text-[10px] font-bold text-slate-800 uppercase tracking-wide mt-1.5">
            Kartu Peserta Ujian CBT &middot; TA <?= e($ta) ?>
          </div>
        </div>

        <div class="grid grid-cols-[105px_1fr] gap-y-1.5 text-xs pt-1">
          <span class="text-slate-500">Nama Peserta</span>
          <span class="font-semibold text-slate-900"><?= e((string)($sw['XNamaSiswa'] ?? '')) ?></span>

          <span class="text-slate-500">NIS / Kelas</span>
          <span class="text-slate-700 tabular-nums"><?= e((string)($sw['XNIK'] ?? '')) ?> &middot; <?= e((string)($sw['XKodeKelas'] ?? '')) ?></span>

          <span class="text-slate-500">Jenis Kelamin</span>
          <span class="text-slate-700"><?= e($jkLabel) ?></span>

          <span class="text-slate-500">Username / No.</span>
          <span class="font-mono font-bold text-indigo-700 tabular-nums"><?= e((string)($sw['XNomerUjian'] ?? '')) ?></span>

          <span class="text-slate-500">Password</span>
          <span class="font-mono font-bold text-slate-900 tabular-nums"><?= e((string)($sw['XPassword'] ?? '')) ?></span>
        </div>

        <div class="mt-4 pt-3 border-t border-slate-200/70 flex items-end justify-end text-[10px] text-slate-500">
          <div class="text-center shrink-0">
            <div><?= e((string)($ctx['schoolCity'] ?? 'Tulungagung')) ?>, ....................</div>
            <div>Kepala Sekolah</div>
            <div class="h-6"></div>
            <div class="font-semibold text-slate-800 underline"><?= e((string)($ctx['principalName'] ?? '-')) ?></div>
            <div class="tabular-nums">NIP. <?= e((string)($ctx['principalNip'] ?? '-')) ?></div>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
  <?php endif; ?>
</div>

<script>
(function () {
  window.CBT_APP.bindTingkatKelasNav();
})();
</script>
