<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/cbt_helpers.php';

$cbtIsStudent = ($user['role'] ?? '') === 'siswa';
$cbtActiveSection = isset($cbtSection) && is_string($cbtSection) && $cbtSection !== ''
    ? $cbtSection
    : ($cbtIsStudent ? 'peserta' : 'dashboard');
if ($cbtIsStudent) {
    $cbtActiveSection = 'peserta';
}

$cbtTabFiles = [
    'dashboard' => __DIR__ . '/cbt/tab_dashboard.php',
    'peserta' => __DIR__ . '/cbt/tab_peserta.php',
    'upl-kelas' => __DIR__ . '/cbt/tab_kelas.php',
    'upl-mapel' => __DIR__ . '/cbt/tab_mapel.php',
    'upl-siswa' => __DIR__ . '/cbt/tab_siswa.php',
    'daftar-soal' => __DIR__ . '/cbt/tab_bank_soal.php',
    'upl-filesoal' => __DIR__ . '/cbt/tab_filesoal.php',
    'cetak-kartu' => __DIR__ . '/cbt/tab_cetak_kartu.php',
    'cetak-absen' => __DIR__ . '/cbt/tab_cetak_absen.php',
    'berita-acara' => __DIR__ . '/cbt/tab_berita_acara.php',
    'hasil-peserta' => __DIR__ . '/cbt/tab_hasil_peserta.php',
    'daftar-tesbaru' => __DIR__ . '/cbt/tab_setting_ujian.php',
    'daftar-peserta' => __DIR__ . '/cbt/tab_status_peserta.php',
    'analisa' => __DIR__ . '/cbt/tab_analisa.php',
];

if (!isset($cbtTabFiles[$cbtActiveSection])) {
    $cbtActiveSection = $cbtIsStudent ? 'peserta' : 'dashboard';
}
$cbtIsStudentMode = $cbtIsStudent || $cbtActiveSection === 'peserta';

$cbtUserName = (string)($user['name'] ?? 'Pengguna');
$cbtUserRole = (string)($user['role'] ?? 'guru');
$cbtIsStaff = in_array($cbtUserRole, ['admin', 'guru'], true);
$cbtUserNis = (string)($user['username'] ?? '');
$cbtStudentId = (string)($user['studentId'] ?? '');
$cbtClassId = (string)($user['classId'] ?? '');
$cbtIsClassAccount = ($cbtUserRole === 'siswa' && $cbtStudentId === '') || $cbtUserRole === 'sekretaris';

$cbtStudentsList = is_array($state['students'] ?? null) ? $state['students'] : (isset($students) && is_array($students) ? $students : []);
$cbtClassesList = is_array($state['classes'] ?? null) ? $state['classes'] : (isset($classes) && is_array($classes) ? $classes : []);
if ($cbtStudentId !== '') {
    foreach ($cbtStudentsList as $st) {
        if ((string)($st['id'] ?? '') === $cbtStudentId) {
            $cbtUserNis = (string)($st['nis'] ?? $cbtUserNis);
            $cbtUserName = (string)($st['name'] ?? $cbtUserName);
            $cbtClassId = (string)($st['classId'] ?? $cbtClassId);
            break;
        }
    }
}
$cbtClassName = '';
foreach ($cbtClassesList as $cl) {
    if ((string)($cl['id'] ?? '') === $cbtClassId) {
        $cbtClassName = (string)($cl['name'] ?? '');
        break;
    }
}

$cbtSectionTitles = [
    'dashboard' => 'Dashboard CBT',
    'peserta' => 'Portal Ujian Siswa',
    'upl-kelas' => 'Daftar Kelas CBT',
    'upl-mapel' => 'Mata Pelajaran CBT',
    'upl-siswa' => 'Daftar Siswa CBT',
    'daftar-soal' => 'Bank Soal',
    'upl-filesoal' => 'File Pendukung Soal',
    'cetak-kartu' => 'Cetak Kartu Ujian',
    'cetak-absen' => 'Cetak Daftar Hadir',
    'berita-acara' => 'Berita Acara Ujian',
    'hasil-peserta' => 'Hasil Peserta & Daftar Nilai',
    'daftar-tesbaru' => 'Setting Ujian & Token',
    'daftar-peserta' => 'Status & Reset Peserta',
    'analisa' => 'Analisa Butir Soal',
];

$cbtSectionDescriptions = [
    'dashboard' => '',
    'peserta' => 'Konfirmasi identitas dan mulai sesi ujian CBT Anda.',
    'upl-kelas' => 'Daftar rombongan belajar yang tersinkronisasi dari data kelas aplikasi utama.',
    'upl-mapel' => 'Daftar mata pelajaran beserta bobot penilaian dan standar KKM.',
    'upl-siswa' => 'Data peserta ujian yang tersinkronisasi langsung dengan data siswa aktif.',
    'daftar-soal' => '',
    'upl-filesoal' => 'Daftar file media pendukung soal ujian.',
    'cetak-kartu' => 'Pratinjau dan cetak kartu login peserta ujian.',
    'cetak-absen' => 'Format daftar hadir peserta ujian siap cetak.',
    'berita-acara' => 'Dokumen berita acara pelaksanaan ujian CBT.',
    'hasil-peserta' => 'Rekap hasil pengerjaan dan nilai akhir peserta.',
    'daftar-tesbaru' => 'Atur jadwal pelaksanaan tes, kelas sasaran, dan token ujian.',
    'daftar-peserta' => 'Pantau progres peserta dan lakukan reset login bila diperlukan.',
    'analisa' => 'Evaluasi ringkasan butir soal per paket ujian.',
];

$cbtStsSettings = is_array($state['stsSettings'] ?? null) ? $state['stsSettings'] : SchoolRepository::defaultStsSettings();
$cbtLoginSettings = is_array($state['loginSettings'] ?? null) ? $state['loginSettings'] : [];
$cbtAcademicYear = (string)($state['activeAcademicYear'] ?? '2026/2027');
$cbtPortalSchoolLogo = trim((string)($cbtLoginSettings['logoUrl'] ?? ''));
if ($cbtPortalSchoolLogo === '') {
    $cbtPortalSchoolLogo = trim((string)($cbtLoginSettings['websiteLogoUrl'] ?? ''));
}
if ($cbtPortalSchoolLogo === '') {
    $cbtPortalSchoolLogo = trim((string)($cbtStsSettings['logoRight'] ?? ''));
}
if ($cbtPortalSchoolLogo === '') {
    $cbtPortalSchoolLogo = trim((string)($cbtStsSettings['logoLeft'] ?? ''));
}
if ($cbtPortalSchoolLogo === '') {
    $cbtPortalSchoolLogo = 'assets/images/school_logo_1796660079827.jpg';
}
$cbtFallbackLogo = trim((string)($cbtStsSettings['logoLeft'] ?? ''));
if ($cbtFallbackLogo === '') {
    $cbtFallbackLogo = $cbtPortalSchoolLogo;
}

$cbtTitle = $cbtSectionTitles[$cbtActiveSection] ?? 'Dashboard CBT';
$cbtDesc = $cbtSectionDescriptions[$cbtActiveSection] ?? '';

$cbtDbFile = Database::getJsonDataDir() . '/cbt_database.json';
$cbtDb = cbtLoadDb($cbtDbFile);
cbtSyncMaster($cbtDbFile, $cbtDb);

$cbtAdminData = null;
$cbtKopCtx = [];
if (!$cbtIsStudentMode && $cbtIsStaff) {
    $cbtAdminData = cbtBuildAdminOverviewData($cbtDb);
    $cbtKopCtx = cbtGetKopContext($cbtAdminData, $cbtStsSettings, $cbtFallbackLogo, $cbtAcademicYear);
}

$cbtTabFilePath = $cbtTabFiles[$cbtActiveSection];
require_once __DIR__ . '/cbt/shared_helpers.php';
?>
<style>
  @keyframes cbtFadeUp {
    from { opacity: 0; transform: translate3d(0, 14px, 0) scale(0.985); }
    to { opacity: 1; transform: translate3d(0, 0, 0) scale(1); }
  }
  @keyframes cbtGradientShift {
    0% { background-position: 0% 50%; }
    50% { background-position: 100% 50%; }
    100% { background-position: 0% 50%; }
  }
  @keyframes cbtFloatOrb {
    from { transform: translate3d(0, 0, 0) scale(1); }
    to { transform: translate3d(12px, -10px, 0) scale(1.06); }
  }
  @keyframes cbtBarGrow {
    from { transform: scaleX(0); }
    to { transform: scaleX(1); }
  }
  @keyframes cbtShimmerSweep {
    0% { transform: translate3d(-120%, 0, 0); }
    60%, 100% { transform: translate3d(220%, 0, 0); }
  }
  .cbt-fade-up { animation: cbtFadeUp 0.42s cubic-bezier(0.16, 1, 0.3, 1) both; }
  .cbt-stagger-1 { animation-delay: 45ms; }
  .cbt-stagger-2 { animation-delay: 105ms; }
  .cbt-stagger-3 { animation-delay: 165ms; }
  .cbt-stagger-4 { animation-delay: 225ms; }
  .cbt-animated-gradient { background-size: 200% 200%; animation: cbtGradientShift 12s ease infinite; }
  .cbt-float-orb { animation: cbtFloatOrb 7s ease-in-out infinite alternate; }
  .cbt-float-orb-reverse { animation: cbtFloatOrb 9s ease-in-out infinite alternate-reverse; }
  .cbt-bar-grow { transform-origin: left center; animation: cbtBarGrow 0.65s cubic-bezier(0.16, 1, 0.3, 1) both; }
  .cbt-shimmer-sweep { animation: cbtShimmerSweep 4.2s ease-in-out infinite; }
  @media (prefers-reduced-motion: reduce) {
    .cbt-fade-up, .cbt-animated-gradient, .cbt-float-orb, .cbt-float-orb-reverse, .cbt-bar-grow, .cbt-shimmer-sweep {
      animation: none !important;
    }
  }
</style>
<div class="space-y-5" id="cbt-root">
  <?php if (!$cbtIsStudentMode): ?>
    <?php $cbtUsesCustomHero = ($cbtIsStaff && in_array($cbtActiveSection, ['daftar-tesbaru', 'daftar-peserta', 'analisa', 'hasil-peserta'], true)); ?>
    <?php $cbtHideTopHeader = ($cbtActiveSection === 'dashboard' || $cbtActiveSection === 'daftar-soal' || $cbtActiveSection === 'upl-filesoal' || $cbtUsesCustomHero); ?>
    <?php if (!$cbtHideTopHeader): ?>
      <div class="no-print bg-white rounded-2xl shadow-sm px-5 py-4 md:px-6 md:py-5 flex flex-wrap items-center justify-between gap-4">
        <div class="min-w-0">
          <h2 class="text-xl md:text-2xl font-bold text-slate-900 tracking-tight"><?= e($cbtTitle) ?></h2>
          <p class="text-sm text-slate-500 mt-0.5"><?= e($cbtDesc) ?></p>
        </div>
      </div>
    <?php endif; ?>

    <div id="cbtAdminContent" class="<?= $cbtUsesCustomHero ? 'min-h-[400px] text-sm text-slate-800' : 'bg-white rounded-2xl shadow-sm p-5 md:p-6 min-h-[400px] text-sm text-slate-800' ?>">
      <?php if (!$cbtIsStaff): ?>
        <div class="bg-white border border-rose-200 rounded-2xl p-6 text-center space-y-3 max-w-lg mx-auto my-8">
          <div class="w-12 h-12 rounded-2xl bg-rose-50 text-rose-600 mx-auto flex items-center justify-center">
            <i data-lucide="shield-alert" class="w-6 h-6"></i>
          </div>
          <h3 class="font-bold text-base text-slate-900">Akses Dibatasi</h3>
          <p class="text-xs text-slate-600 leading-relaxed">Halaman pengelolaan Ujian CBT hanya dapat diakses oleh akun Admin atau Guru.</p>
          <a href="index.php?menu=dashboard" class="inline-flex items-center gap-2 px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold rounded-xl transition-colors">
            <i data-lucide="arrow-left" class="w-4 h-4"></i> Kembali ke Dashboard
          </a>
        </div>
      <?php elseif (is_file($cbtTabFilePath)): ?>
        <?php require $cbtTabFilePath; ?>
      <?php endif; ?>
    </div>
  <?php else: ?>
    <div id="cbtPanelStudent" class="space-y-4">
      <div id="cbtStudentContent" class="min-h-[420px]">
        <?php if (is_file($cbtTabFilePath)): ?>
          <?php require $cbtTabFilePath; ?>
        <?php endif; ?>
      </div>
    </div>
  <?php endif; ?>
</div>
