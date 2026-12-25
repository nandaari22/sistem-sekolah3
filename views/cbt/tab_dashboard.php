<?php
declare(strict_types=1);

$kelasList = $cbtAdminData['kelas'] ?? [];
$kelasCount = count($kelasList);
$mapelList = $cbtAdminData['mapel'] ?? [];
$mapelCount = count($mapelList);
$siswaList = $cbtAdminData['siswa'] ?? [];
$siswaCount = count($siswaList);
$paketList = $cbtAdminData['paketsoal'] ?? [];
$paketCount = count($paketList);
$filesCount = count($cbtAdminData['files'] ?? []);
$tugasCount = count($cbtAdminData['tugas'] ?? []);
$ujianList = $cbtAdminData['ujian'] ?? [];
$activeExams = array_values(array_filter($ujianList, static fn(array $u): bool => ($u['XStatusUjian'] ?? '0') === '1'));
$pesertaList = $cbtAdminData['peserta'] ?? [];
$activePeserta = array_values(array_filter($pesertaList, static function (array $p): bool {
    return ($p['XStatusUjian'] ?? '') === '1'
        && cbtIsValidParticipant((string)($p['XNomerUjian'] ?? ''), (string)($p['XNamaSiswa'] ?? ''));
}));
$finishedPesertaCount = count(array_filter($pesertaList, static function (array $p): bool {
    return ($p['XStatusUjian'] ?? '') === '9'
        && cbtIsValidParticipant((string)($p['XNomerUjian'] ?? ''), (string)($p['XNamaSiswa'] ?? ''));
}));
$nilaiList = $cbtAdminData['nilai'] ?? [];
$nilaiCount = count($nilaiList);

$totalSoalBank = 0;
foreach ($paketList as $pk) {
    $totalSoalBank += (int)($pk['XJumSoal'] ?? ((int)($pk['XPilGanda'] ?? 0) + (int)($pk['XEsai'] ?? 0)));
}
$siswaWithNomer = count(array_filter($siswaList, static fn(array $s): bool => trim((string)($s['XNomerUjian'] ?? '')) !== ''));
$readinessPct = $siswaCount > 0 ? (int)round(($siswaWithNomer / $siswaCount) * 100) : 0;
$sesiTotal = count($activePeserta) + $finishedPesertaCount;
$finishedPct = $sesiTotal > 0 ? (int)round(($finishedPesertaCount / $sesiTotal) * 100) : 0;
$avgNilai = 0.0;
if ($nilaiCount > 0) {
    $sumNilai = 0.0;
    foreach ($nilaiList as $nl) {
        $sumNilai += (float)($nl['XTotalNilai'] ?? ($nl['XNilai'] ?? 0));
    }
    $avgNilai = round($sumNilai / $nilaiCount, 1);
}

$mapelByKode = [];
foreach ($mapelList as $mp) {
    $mapelByKode[(string)($mp['XKodeMapel'] ?? '')] = (string)($mp['XNamaMapel'] ?? '');
}

$tokenThemes = [
    [
        'card' => 'from-indigo-50/90 via-blue-50/60 to-white border-indigo-200/80 hover:border-indigo-300',
        'badge' => 'bg-gradient-to-r from-indigo-600 to-blue-600 text-white',
        'code' => 'text-indigo-700',
        'clock' => 'text-indigo-500',
    ],
    [
        'card' => 'from-emerald-50/90 via-teal-50/60 to-white border-emerald-200/80 hover:border-emerald-300',
        'badge' => 'bg-gradient-to-r from-emerald-600 to-teal-600 text-white',
        'code' => 'text-emerald-700',
        'clock' => 'text-emerald-500',
    ],
    [
        'card' => 'from-rose-50/90 via-pink-50/50 to-white border-rose-200/80 hover:border-rose-300',
        'badge' => 'bg-gradient-to-r from-rose-600 to-pink-600 text-white',
        'code' => 'text-rose-700',
        'clock' => 'text-rose-500',
    ],
    [
        'card' => 'from-violet-50/90 via-purple-50/60 to-white border-violet-200/80 hover:border-violet-300',
        'badge' => 'bg-gradient-to-r from-violet-600 to-purple-600 text-white',
        'code' => 'text-violet-700',
        'clock' => 'text-violet-500',
    ],
];
?>
<div class="space-y-5">
  <div class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-indigo-600 via-violet-600 to-cyan-500 cbt-animated-gradient text-white p-5 md:p-6 shadow-md cbt-fade-up">
    <div aria-hidden="true" class="pointer-events-none absolute -top-12 -right-10 w-52 h-52 rounded-full bg-white/15 blur-2xl cbt-float-orb"></div>
    <div aria-hidden="true" class="pointer-events-none absolute -bottom-14 left-1/3 w-48 h-48 rounded-full bg-cyan-300/20 blur-2xl cbt-float-orb-reverse"></div>
    <div aria-hidden="true" class="pointer-events-none absolute inset-y-0 left-0 w-1/3 bg-gradient-to-r from-transparent via-white/10 to-transparent -skew-x-12 cbt-shimmer-sweep"></div>
    <div class="relative flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
      <div class="min-w-0 space-y-1.5">
        <div class="text-xs font-medium text-indigo-100/95 flex flex-wrap items-center gap-x-2 gap-y-0.5">
          <span class="font-semibold text-white"><?= e($cbtKopCtx['schoolName']) ?></span>
          <span aria-hidden="true">&middot;</span>
          <span class="tabular-nums">Tahun Ajaran <?= e($cbtKopCtx['academicYear']) ?></span>
        </div>
        <h3 class="text-xl md:text-2xl font-extrabold tracking-tight font-display text-white">Pusat Kendali Ujian CBT</h3>
        <p class="text-xs md:text-sm text-indigo-50/95 tabular-nums flex flex-wrap items-center gap-x-2 gap-y-0.5">
          <span><?= count($activeExams) ?> jadwal ujian aktif</span>
          <span aria-hidden="true">&middot;</span>
          <span><?= count($activePeserta) ?> peserta sedang mengerjakan</span>
          <span aria-hidden="true">&middot;</span>
          <span><?= $nilaiCount ?> nilai terekam</span>
        </p>
      </div>
      <div class="flex flex-wrap items-center gap-2.5 shrink-0">
        <button type="button" id="cbtDashSyncBtn" class="inline-flex items-center justify-center gap-1.5 bg-white/15 hover:bg-white/25 text-white border border-white/25 backdrop-blur-xs text-xs font-semibold px-3.5 py-2.5 rounded-xl transition-all duration-200 whitespace-nowrap shrink-0 cursor-pointer disabled:opacity-60">
          <i data-lucide="refresh-cw" class="w-3.5 h-3.5"></i><span>Sinkron Data</span>
        </button>
        <a href="index.php?menu=ujian-cbt-daftar-tesbaru" class="inline-flex items-center justify-center gap-1.5 bg-white hover:bg-indigo-50 text-indigo-700 text-xs font-bold px-4 py-2.5 rounded-xl shadow-sm transition-all duration-200 hover:-translate-y-0.5 whitespace-nowrap shrink-0 cursor-pointer">
          <i data-lucide="plus" class="w-4 h-4"></i><span>Buat Jadwal Tes</span>
        </a>
      </div>
    </div>
  </div>

  <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-3.5">
    <a href="index.php?menu=ujian-cbt-upl-siswa" class="group relative overflow-hidden block text-left bg-gradient-to-br from-indigo-50 via-blue-50 to-violet-100/80 hover:from-indigo-100/90 hover:to-violet-100 p-4 rounded-2xl border border-indigo-200/80 hover:border-indigo-300 shadow-xs hover:shadow-md transition-all duration-200 hover:-translate-y-1 cursor-pointer cbt-fade-up cbt-stagger-1">
      <div class="flex items-center justify-between mb-3">
        <span class="w-10 h-10 rounded-xl bg-gradient-to-br from-indigo-600 to-violet-600 text-white shadow-sm flex items-center justify-center transition-transform duration-200 group-hover:scale-110 group-hover:-rotate-3"><i data-lucide="users" class="w-4 h-4"></i></span>
        <i data-lucide="arrow-right" class="w-4 h-4 text-indigo-500 transition-transform duration-200 group-hover:translate-x-1"></i>
      </div>
      <div class="text-2xl font-extrabold text-indigo-950 font-display tabular-nums"><?= $siswaCount ?></div>
      <div class="text-xs font-bold text-indigo-800 mt-0.5">Daftar Peserta CBT</div>
      <div class="text-[11px] text-indigo-700/80 mt-0.5 tabular-nums"><?= $siswaWithNomer ?> memiliki nomor ujian</div>
      <div class="mt-3 h-1.5 w-full rounded-full bg-indigo-200/70 overflow-hidden"><div class="h-full rounded-full bg-gradient-to-r from-indigo-600 to-violet-500 cbt-bar-grow" style="width:<?= max(12, $readinessPct) ?>%"></div></div>
    </a>

    <a href="index.php?menu=ujian-cbt-upl-kelas" class="group relative overflow-hidden block text-left bg-gradient-to-br from-emerald-50 via-teal-50 to-cyan-100/80 hover:from-emerald-100/90 hover:to-cyan-100 p-4 rounded-2xl border border-emerald-200/80 hover:border-emerald-300 shadow-xs hover:shadow-md transition-all duration-200 hover:-translate-y-1 cursor-pointer cbt-fade-up cbt-stagger-2">
      <div class="flex items-center justify-between mb-3">
        <span class="w-10 h-10 rounded-xl bg-gradient-to-br from-emerald-500 to-teal-600 text-white shadow-sm flex items-center justify-center transition-transform duration-200 group-hover:scale-110 group-hover:-rotate-3"><i data-lucide="building-2" class="w-4 h-4"></i></span>
        <i data-lucide="arrow-right" class="w-4 h-4 text-emerald-500 transition-transform duration-200 group-hover:translate-x-1"></i>
      </div>
      <div class="text-2xl font-extrabold text-emerald-950 font-display tabular-nums"><?= $kelasCount ?> <span class="text-emerald-400 font-normal">/</span> <?= $mapelCount ?></div>
      <div class="text-xs font-bold text-emerald-800 mt-0.5">Kelas &amp; Mata Pelajaran</div>
      <div class="text-[11px] text-emerald-700/80 mt-0.5 tabular-nums"><?= $kelasCount ?> rombel &middot; <?= $mapelCount ?> mapel aktif</div>
      <div class="mt-3 h-1.5 w-full rounded-full bg-emerald-200/70 overflow-hidden"><div class="h-full rounded-full bg-gradient-to-r from-emerald-500 to-teal-500 cbt-bar-grow" style="width:<?= ($kelasCount > 0 && $mapelCount > 0) ? 100 : 35 ?>%"></div></div>
    </a>

    <a href="index.php?menu=ujian-cbt-daftar-soal" class="group relative overflow-hidden block text-left bg-gradient-to-br from-amber-50 via-orange-50 to-rose-100/70 hover:from-amber-100/90 hover:to-rose-100/80 p-4 rounded-2xl border border-amber-200/80 hover:border-amber-300 shadow-xs hover:shadow-md transition-all duration-200 hover:-translate-y-1 cursor-pointer cbt-fade-up cbt-stagger-3">
      <div class="flex items-center justify-between mb-3">
        <span class="w-10 h-10 rounded-xl bg-gradient-to-br from-amber-500 to-orange-600 text-white shadow-sm flex items-center justify-center transition-transform duration-200 group-hover:scale-110 group-hover:-rotate-3"><i data-lucide="briefcase" class="w-4 h-4"></i></span>
        <i data-lucide="arrow-right" class="w-4 h-4 text-amber-500 transition-transform duration-200 group-hover:translate-x-1"></i>
      </div>
      <div class="text-2xl font-extrabold text-amber-950 font-display tabular-nums"><?= $paketCount ?></div>
      <div class="text-xs font-bold text-amber-900 mt-0.5">Paket Bank Soal</div>
      <div class="text-[11px] text-amber-800/80 mt-0.5 tabular-nums"><?= $totalSoalBank ?> butir soal tersedia</div>
      <div class="mt-3 h-1.5 w-full rounded-full bg-amber-200/70 overflow-hidden"><div class="h-full rounded-full bg-gradient-to-r from-amber-500 to-orange-500 cbt-bar-grow" style="width:<?= $paketCount > 0 ? 100 : 20 ?>%"></div></div>
    </a>

    <a href="index.php?menu=ujian-cbt-daftar-tesbaru" class="group relative overflow-hidden block text-left bg-gradient-to-br from-sky-50 via-cyan-50 to-blue-100/80 hover:from-sky-100/90 hover:to-blue-100 p-4 rounded-2xl border border-sky-200/80 hover:border-sky-300 shadow-xs hover:shadow-md transition-all duration-200 hover:-translate-y-1 cursor-pointer cbt-fade-up cbt-stagger-4">
      <div class="flex items-center justify-between mb-3">
        <span class="w-10 h-10 rounded-xl bg-gradient-to-br from-sky-500 to-blue-600 text-white shadow-sm flex items-center justify-center transition-transform duration-200 group-hover:scale-110 group-hover:-rotate-3"><i data-lucide="key-round" class="w-4 h-4"></i></span>
        <i data-lucide="arrow-right" class="w-4 h-4 text-sky-500 transition-transform duration-200 group-hover:translate-x-1"></i>
      </div>
      <div class="text-2xl font-extrabold text-sky-950 font-display tabular-nums"><?= count($activeExams) ?></div>
      <div class="text-xs font-bold text-sky-800 mt-0.5">Ujian Aktif Saat Ini</div>
      <div class="text-[11px] text-sky-700/80 mt-0.5 tabular-nums"><?= count($activePeserta) ?> peserta aktif mengerjakan</div>
      <div class="mt-3 h-1.5 w-full rounded-full bg-sky-200/70 overflow-hidden"><div class="h-full rounded-full bg-gradient-to-r from-sky-500 to-cyan-500 cbt-bar-grow" style="width:<?= count($activeExams) > 0 ? 100 : 18 ?>%"></div></div>
    </a>
  </div>

  <div class="grid grid-cols-1 xl:grid-cols-12 gap-4 items-stretch cbt-fade-up cbt-stagger-2">
    <div class="xl:col-span-7 bg-slate-50/70 rounded-2xl border border-slate-200/80 p-4 md:p-5 flex flex-col justify-between">
      <div>
        <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
          <div>
            <h3 class="text-sm font-bold text-slate-900 font-display">Token Ujian Aktif</h3>
            <p class="text-xs text-slate-500">Bagikan atau salin token berikut kepada peserta didik saat sesi dimulai.</p>
          </div>
          <a href="index.php?menu=ujian-cbt-daftar-tesbaru" class="text-xs font-semibold text-indigo-600 hover:text-indigo-700 inline-flex items-center gap-1 cursor-pointer whitespace-nowrap shrink-0">Kelola Jadwal <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i></a>
        </div>
        <?php if (count($activeExams) === 0): ?>
          <div class="bg-gradient-to-br from-indigo-50/80 via-white to-cyan-50/80 rounded-xl px-5 py-8 text-center border border-indigo-100">
            <p class="text-sm font-semibold text-slate-800">Belum ada jadwal ujian yang aktif.</p>
            <p class="text-xs text-slate-500 mt-1">Buat jadwal baru untuk menghasilkan token ujian otomatis bagi peserta.</p>
            <a href="index.php?menu=ujian-cbt-daftar-tesbaru" class="inline-flex items-center justify-center gap-1.5 bg-gradient-to-r from-indigo-600 to-violet-600 hover:from-indigo-700 hover:to-violet-700 text-white font-semibold rounded-xl shadow-xs transition-all duration-200 hover:-translate-y-0.5 whitespace-nowrap shrink-0 cursor-pointer mt-3.5 text-xs py-2 px-4">
              <i data-lucide="plus" class="w-3.5 h-3.5"></i> Buat Jadwal Ujian
            </a>
          </div>
        <?php else: ?>
          <div class="space-y-2.5">
            <?php foreach ($activeExams as $idx => $u):
              $mpCode = (string)($u['XKodeMapel'] ?? '');
              $mapelName = $mapelByKode[$mpCode] ?? $mpCode;
              $theme = $tokenThemes[$idx % count($tokenThemes)];
              $cleanToken = trim((string)($u['XTokenUjian'] ?? ''));
              $startDate = (string)($u['XTglUjian'] ?? '');
              $endDate = trim((string)($u['XTglSelesai'] ?? '')) ?: $startDate;
            ?>
              <div class="px-4 py-3.5 bg-gradient-to-r <?= $theme['card'] ?> rounded-xl border flex flex-wrap items-center justify-between gap-3 transition-all duration-200 hover:-translate-y-0.5 hover:shadow-sm">
                <div class="min-w-0">
                  <div class="font-bold text-sm text-slate-900 flex items-center gap-2">
                    <span class="px-2 py-0.5 rounded-lg text-[10px] font-bold <?= $theme['badge'] ?>"><?= e((string)($u['XKodeUjian'] ?? '')) ?></span>
                    <span class="truncate"><?= e($mapelName) ?></span>
                  </div>
                  <div class="text-xs text-slate-600 mt-1 flex flex-wrap items-center gap-x-2 gap-y-0.5">
                    <span class="font-mono font-semibold <?= $theme['code'] ?>"><?= e((string)($u['XKodeSoal'] ?? '')) ?></span>
                    <span aria-hidden="true">&middot;</span>
                    <span>Kelas <?= e(cbtFormatTargetKelas($u['XKodeKelas'] ?? 'ALL', $kelasList)) ?></span>
                    <span aria-hidden="true">&middot;</span>
                    <span class="tabular-nums text-slate-700"><?= e(cbtFormatDateIdShort($startDate)) ?> <?= e(cbtToTimeInputVal($u['XJamUjian'] ?? '', '07:00')) ?> &ndash; <?= e(cbtFormatDateIdShort($endDate)) ?> <?= e(cbtToTimeInputVal($u['XBatasMasuk'] ?? '', '23:59')) ?></span>
                    <span aria-hidden="true">&middot;</span>
                    <span class="inline-flex items-center gap-1 tabular-nums text-slate-700"><i data-lucide="clock" class="w-3 h-3 <?= $theme['clock'] ?>"></i> <?= e((string)($u['XLamaUjian'] ?? '-')) ?></span>
                  </div>
                </div>
                <div class="flex items-center gap-2 shrink-0">
                  <div class="bg-gradient-to-r from-amber-100 via-yellow-50 to-orange-100 border border-amber-300 text-amber-950 font-mono font-black text-base px-3.5 py-1.5 rounded-xl tracking-widest tabular-nums shadow-xs"><?= e($cleanToken) ?></div>
                  <button type="button" data-copy-token="<?= e($cleanToken) ?>" class="inline-flex items-center gap-1 px-3 py-2 rounded-xl text-xs font-semibold border bg-white hover:bg-slate-50 border-slate-200 text-slate-700 transition-all duration-200 whitespace-nowrap shrink-0 cursor-pointer" title="Salin token ujian">
                    <i data-lucide="copy" class="w-3.5 h-3.5"></i><span>Salin</span>
                  </button>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>
    </div>

    <div class="xl:col-span-5 bg-gradient-to-br from-slate-50 via-indigo-50/40 to-cyan-50/50 rounded-2xl border border-slate-200/80 p-4 md:p-5 flex flex-col justify-between gap-4">
      <div class="space-y-4">
        <div class="flex items-center justify-between gap-2">
          <div>
            <h3 class="text-sm font-bold text-slate-900 font-display">Ringkasan Pelaksanaan</h3>
            <p class="text-xs text-slate-500">Progres kesiapan peserta dan capaian nilai real-time.</p>
          </div>
          <span class="w-8 h-8 rounded-xl bg-gradient-to-br from-indigo-600 to-cyan-500 text-white flex items-center justify-center shrink-0"><i data-lucide="activity" class="w-4 h-4"></i></span>
        </div>
        <div class="space-y-3.5">
          <div>
            <div class="flex items-center justify-between text-xs mb-1.5"><span class="font-semibold text-slate-700">Kesiapan Nomor Ujian</span><span class="font-mono font-bold text-indigo-700 tabular-nums"><?= $siswaWithNomer ?> / <?= $siswaCount ?> (<?= $readinessPct ?>%)</span></div>
            <div class="h-2.5 w-full rounded-full bg-slate-200/80 overflow-hidden"><div class="h-full rounded-full bg-gradient-to-r from-indigo-600 via-blue-500 to-cyan-400 cbt-bar-grow" style="width:<?= $readinessPct ?>%"></div></div>
          </div>
          <div>
            <div class="flex items-center justify-between text-xs mb-1.5"><span class="font-semibold text-slate-700">Penyelesaian Sesi Ujian</span><span class="font-mono font-bold text-emerald-700 tabular-nums"><?= $finishedPesertaCount ?> selesai &middot; <?= count($activePeserta) ?> aktif</span></div>
            <div class="h-2.5 w-full rounded-full bg-slate-200/80 overflow-hidden"><div class="h-full rounded-full bg-gradient-to-r from-emerald-500 to-teal-400 cbt-bar-grow" style="width:<?= $sesiTotal > 0 ? max(8, $finishedPct) : 0 ?>%"></div></div>
          </div>
          <div>
            <div class="flex items-center justify-between text-xs mb-1.5"><span class="font-semibold text-slate-700">Rata-rata Nilai Tersimpan</span><span class="font-mono font-bold text-amber-700 tabular-nums"><?= $avgNilai ?> (<?= $nilaiCount ?> nilai)</span></div>
            <div class="h-2.5 w-full rounded-full bg-slate-200/80 overflow-hidden"><div class="h-full rounded-full bg-gradient-to-r from-amber-500 via-orange-500 to-rose-500 cbt-bar-grow" style="width:<?= min(100, max(0, $avgNilai)) ?>%"></div></div>
          </div>
        </div>
      </div>
      <div class="pt-3 border-t border-slate-200/70 flex items-center justify-between gap-2">
        <span class="text-xs text-slate-600 tabular-nums"><?= $filesCount ?> file media &middot; <?= $tugasCount ?> nilai tugas</span>
        <a href="index.php?menu=ujian-cbt-hasil-peserta" class="inline-flex items-center gap-1 text-xs font-bold text-emerald-700 hover:text-emerald-800 whitespace-nowrap shrink-0">Buka Rekap Nilai <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i></a>
      </div>
    </div>
  </div>

  <div class="cbt-fade-up cbt-stagger-3">
    <div class="flex flex-wrap items-center justify-between gap-2 mb-2.5">
      <div>
        <h3 class="text-sm font-bold text-slate-900 font-display">Peserta Sedang Mengerjakan Ujian</h3>
        <p class="text-xs text-slate-500">Daftar real-time peserta yang aktif ujian (Sinkron dengan menu Status &amp; Reset Peserta).</p>
      </div>
      <div class="flex items-center gap-2">
        <?php if (count($activePeserta) > 0): ?>
          <button type="button" id="cbtDashClearBtn" class="text-xs font-semibold text-rose-600 hover:text-rose-700 bg-rose-50 hover:bg-rose-100 px-3 py-1.5 rounded-lg transition-colors cursor-pointer whitespace-nowrap shrink-0">Kosongkan Sesi</button>
        <?php endif; ?>
        <a href="index.php?menu=ujian-cbt-daftar-peserta" class="text-xs font-semibold text-indigo-600 hover:text-indigo-700 inline-flex items-center gap-1 cursor-pointer whitespace-nowrap shrink-0">Buka Status Peserta <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i></a>
      </div>
    </div>
    <?php if (count($activePeserta) === 0): ?>
      <div class="bg-gradient-to-r from-slate-50 via-sky-50/40 to-slate-50 rounded-2xl px-5 py-6 text-center border border-slate-200/70 text-xs text-slate-600">Belum ada peserta yang berstatus aktif mengerjakan ujian saat ini.</div>
    <?php else: ?>
      <div class="bg-white rounded-2xl border border-slate-200/80 overflow-x-auto shadow-2xs">
        <table class="w-full text-xs text-left">
          <thead class="bg-gradient-to-r from-slate-50 via-indigo-50/50 to-cyan-50/50 text-slate-600 font-semibold border-b border-slate-200/70">
            <tr><th class="px-4 py-3">No. Ujian</th><th class="px-4 py-3">Nama Peserta</th><th class="px-4 py-3">Kelas</th><th class="px-4 py-3">Token / Soal</th><th class="px-4 py-3 text-right">Progres Pengerjaan</th></tr>
          </thead>
          <tbody class="divide-y divide-slate-100">
            <?php foreach (array_slice($activePeserta, 0, 5) as $p):
              $answered = (int)($p['terjawab'] ?? 0);
              $totalQ = max(1, (int)($p['XJumSoal'] ?? 1));
              $pct = min(100, (int)round(($answered / $totalQ) * 100));
            ?>
              <tr class="hover:bg-indigo-50/30 transition-colors">
                <td class="px-4 py-3 font-mono font-semibold text-indigo-700 tabular-nums"><?= e((string)($p['XNomerUjian'] ?? '')) ?></td>
                <td class="px-4 py-3 font-semibold text-slate-900"><?= e((string)($p['XNamaSiswa'] ?? '')) ?></td>
                <td class="px-4 py-3 text-slate-600"><?= e((string)($p['XKodeKelas'] ?? '')) ?></td>
                <td class="px-4 py-3 font-mono text-slate-600"><?= e((string)($p['XTokenUjian'] ?? '')) ?> (<?= e((string)($p['XKodeSoal'] ?? '')) ?>)</td>
                <td class="px-4 py-3 text-right">
                  <div class="inline-flex items-center justify-end gap-2.5">
                    <div class="w-20 h-2 rounded-full bg-slate-200/80 overflow-hidden hidden sm:block"><div class="h-full rounded-full bg-gradient-to-r from-emerald-500 to-cyan-500 cbt-bar-grow" style="width:<?= $pct ?>%"></div></div>
                    <span class="font-bold text-emerald-700 tabular-nums"><?= $answered ?> / <?= e((string)($p['XJumSoal'] ?? 0)) ?></span>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>

  <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-3 pt-1 cbt-fade-up cbt-stagger-4">
    <a href="index.php?menu=ujian-cbt-daftar-soal" class="group block text-left p-4 rounded-2xl bg-gradient-to-br from-violet-50 via-purple-50/70 to-white hover:from-violet-100/80 hover:to-purple-50 border border-violet-200/80 hover:border-violet-300 transition-all duration-200 hover:-translate-y-0.5 hover:shadow-sm cursor-pointer">
      <div class="flex items-center justify-between gap-2"><span class="w-8 h-8 rounded-xl bg-gradient-to-br from-violet-600 to-purple-600 text-white flex items-center justify-center transition-transform duration-200 group-hover:scale-110"><i data-lucide="book-open" class="w-4 h-4"></i></span><i data-lucide="arrow-right" class="w-4 h-4 text-violet-500 transition-transform duration-200 group-hover:translate-x-1"></i></div>
      <div class="text-xs font-bold text-slate-900 group-hover:text-violet-800 mt-3">Kelola Bank Soal</div>
      <div class="text-xs text-slate-600 mt-0.5 tabular-nums"><?= $paketCount ?> paket &middot; <?= $totalSoalBank ?> soal</div>
    </a>

    <a href="index.php?menu=ujian-cbt-daftar-peserta" class="group block text-left p-4 rounded-2xl bg-gradient-to-br from-indigo-50 via-blue-50/70 to-white hover:from-indigo-100/80 hover:to-blue-50 border border-indigo-200/80 hover:border-indigo-300 transition-all duration-200 hover:-translate-y-0.5 hover:shadow-sm cursor-pointer">
      <div class="flex items-center justify-between gap-2"><span class="w-8 h-8 rounded-xl bg-gradient-to-br from-indigo-600 to-blue-600 text-white flex items-center justify-center transition-transform duration-200 group-hover:scale-110"><i data-lucide="users" class="w-4 h-4"></i></span><i data-lucide="arrow-right" class="w-4 h-4 text-indigo-500 transition-transform duration-200 group-hover:translate-x-1"></i></div>
      <div class="text-xs font-bold text-slate-900 group-hover:text-indigo-800 mt-3">Status &amp; Reset Peserta</div>
      <div class="text-xs text-slate-600 mt-0.5 tabular-nums"><?= count($pesertaList) ?> riwayat sesi tercatat</div>
    </a>

    <a href="index.php?menu=ujian-cbt-hasil-peserta" class="group block text-left p-4 rounded-2xl bg-gradient-to-br from-emerald-50 via-teal-50/70 to-white hover:from-emerald-100/80 hover:to-teal-50 border border-emerald-200/80 hover:border-emerald-300 transition-all duration-200 hover:-translate-y-0.5 hover:shadow-sm cursor-pointer">
      <div class="flex items-center justify-between gap-2"><span class="w-8 h-8 rounded-xl bg-gradient-to-br from-emerald-600 to-teal-600 text-white flex items-center justify-center transition-transform duration-200 group-hover:scale-110"><i data-lucide="award" class="w-4 h-4"></i></span><i data-lucide="arrow-right" class="w-4 h-4 text-emerald-500 transition-transform duration-200 group-hover:translate-x-1"></i></div>
      <div class="text-xs font-bold text-slate-900 group-hover:text-emerald-800 mt-3">Hasil &amp; Daftar Nilai</div>
      <div class="text-xs text-slate-600 mt-0.5 tabular-nums"><?= $nilaiCount ?> nilai ujian tersimpan</div>
    </a>

    <a href="index.php?menu=ujian-cbt-analisa" class="group block text-left p-4 rounded-2xl bg-gradient-to-br from-amber-50 via-orange-50/70 to-white hover:from-amber-100/80 hover:to-orange-50 border border-amber-200/80 hover:border-amber-300 transition-all duration-200 hover:-translate-y-0.5 hover:shadow-sm cursor-pointer">
      <div class="flex items-center justify-between gap-2"><span class="w-8 h-8 rounded-xl bg-gradient-to-br from-amber-500 to-rose-500 text-white flex items-center justify-center transition-transform duration-200 group-hover:scale-110"><i data-lucide="bar-chart-3" class="w-4 h-4"></i></span><i data-lucide="arrow-right" class="w-4 h-4 text-amber-500 transition-transform duration-200 group-hover:translate-x-1"></i></div>
      <div class="text-xs font-bold text-slate-900 group-hover:text-amber-800 mt-3">Analisa Butir Soal</div>
      <div class="text-xs text-slate-600 mt-0.5">Cek tingkat kesukaran tiap paket</div>
    </a>
  </div>
</div>

<script>
(function () {
  const C = window.CBT_APP;
  const activeCount = <?= count($activePeserta) ?>;

  const dashSyncBtn = document.getElementById('cbtDashSyncBtn');
  if (dashSyncBtn) {
    dashSyncBtn.onclick = async function () {
      dashSyncBtn.disabled = true;
      dashSyncBtn.innerHTML = '<i data-lucide="refresh-cw" class="w-3.5 h-3.5 animate-spin"></i><span>Menyinkronkan...</span>';
      C.refreshIcons();
      try {
        const res = await C.cbtApi('sync_master', { method: 'POST' });
        const counts = (res && res.counts) || {};
        C.cbtReloadWithFlash('Data tersinkron (' + (counts.kelas ?? 0) + ' kelas, ' + (counts.mapel ?? 0) + ' mapel, ' + (counts.siswa ?? 0) + ' siswa).');
      } catch (err) {
        C.cbtFlash((err && err.message) ? err.message : 'Gagal menyinkronkan data CBT.', 'error');
        dashSyncBtn.disabled = false;
        dashSyncBtn.innerHTML = '<i data-lucide="refresh-cw" class="w-3.5 h-3.5"></i><span>Sinkron Data</span>';
        C.refreshIcons();
      }
    };
  }

  document.querySelectorAll('[data-copy-token]').forEach(function (btn) {
    btn.onclick = async function () {
      const tok = btn.getAttribute('data-copy-token') || '';
      if (!tok) return;
      try { await C.copyText(tok); } catch (_) {}
      C.cbtFlash('Token ' + tok + ' berhasil disalin.');
      btn.className = 'inline-flex items-center gap-1 px-3 py-2 rounded-xl text-xs font-semibold border bg-emerald-600 border-emerald-600 text-white transition-all duration-200 whitespace-nowrap shrink-0 cursor-pointer';
      btn.innerHTML = '<i data-lucide="check" class="w-3.5 h-3.5"></i><span>Tersalin</span>';
      C.refreshIcons();
      setTimeout(function () {
        if (document.body.contains(btn)) {
          btn.className = 'inline-flex items-center gap-1 px-3 py-2 rounded-xl text-xs font-semibold border bg-white hover:bg-slate-50 border-slate-200 text-slate-700 transition-all duration-200 whitespace-nowrap shrink-0 cursor-pointer';
          btn.innerHTML = '<i data-lucide="copy" class="w-3.5 h-3.5"></i><span>Salin</span>';
          C.refreshIcons();
        }
      }, 1800);
    };
  });

  const dashClear = document.getElementById('cbtDashClearBtn');
  if (dashClear) {
    dashClear.onclick = function () {
      C.cbtShowConfirmModal({
        title: 'Kosongkan Sesi Peserta',
        itemName: activeCount + ' sesi peserta aktif',
        message: 'Apakah Anda yakin ingin mengosongkan seluruh sesi peserta ujian yang sedang berjalan?',
        warningText: 'Seluruh status pengerjaan peserta saat ini akan direset dan peserta harus masuk kembali jika ujian masih dibuka.',
        confirmLabel: 'Ya, Kosongkan',
        onConfirm: async function () {
          await C.cbtApi('clear_peserta', { method: 'POST' });
          C.cbtReloadWithFlash('Seluruh sesi peserta aktif berhasil dikosongkan.');
        }
      });
    };
  }
})();
</script>
