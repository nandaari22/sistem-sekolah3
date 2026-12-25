<?php
declare(strict_types=1);

require_once __DIR__ . '/cbt2/shared_helpers.php';

$cbt2UserRole = (string)($user['role'] ?? 'guru');
$cbt2StudentId = trim((string)($user['studentId'] ?? ''));
$cbt2IsStudent = $cbt2UserRole === 'siswa';
$cbt2IsAdmin = $cbt2UserRole === 'admin';
$cbt2IsStaff = in_array($cbt2UserRole, ['admin', 'guru'], true);
$cbt2IsClassAccount = ($cbt2IsStudent && $cbt2StudentId === '') || $cbt2UserRole === 'sekretaris';

$cbt2MenuFiles = cbt2MenuFiles();
$cbt2MenuMeta = cbt2MenuMeta();

$cbt2ActiveSection = isset($cbt2Section) && is_string($cbt2Section) && $cbt2Section !== ''
    ? $cbt2Section
    : 'dashboard';

if ($cbt2IsClassAccount) {
    $cbt2ActiveSection = 'dashboard';
} elseif (!isset($cbt2MenuFiles[$cbt2ActiveSection])) {
    $cbt2ActiveSection = 'dashboard';
}

$cbt2AdminOnlySections = ['cbtjenis', 'cbtsesi', 'cbtruang', 'cbtsesisiswa', 'cbtnomorpeserta', 'cbtpengawas'];
$cbt2StudentOnlySections = ['siswa-cbt', 'siswa-materi', 'siswa-tugas', 'siswa-nilai', 'siswa-absensi', 'siswa-catatan'];

$cbt2Db = cbt2LoadDb();
if (is_array($state ?? null)) {
    cbt2SyncFromMainState($cbt2Db, $state);
} else {
    cbt2SyncMapelFromMain($cbt2Db);
}
cbt2MaybeRotateToken($cbt2Db);
$cbt2ActiveTp = cbt2ActiveTp($cbt2Db);
$cbt2ActiveSmt = cbt2ActiveSmt($cbt2Db);
$cbt2MapelMap = cbt2IndexBy($cbt2Db['master_mapel'] ?? [], 'id_mapel');
$cbt2KelasMap = cbt2IndexBy($cbt2Db['master_kelas'] ?? [], 'id_kelas');
$cbt2GuruMap = cbt2IndexBy($cbt2Db['master_guru'] ?? [], 'id_guru');
$cbt2JenisMap = cbt2IndexBy($cbt2Db['cbt_jenis'] ?? [], 'id_jenis');
$cbt2BankMap = cbt2IndexBy($cbt2Db['cbt_bank_soal'] ?? [], 'id_bank');
$cbt2SesiMap = cbt2IndexBy($cbt2Db['cbt_sesi'] ?? [], 'id_sesi');
$cbt2RuangMap = cbt2IndexBy($cbt2Db['cbt_ruang'] ?? [], 'id_ruang');
$cbt2SiswaMap = cbt2IndexBy($cbt2Db['master_siswa'] ?? [], 'id_siswa');

$cbt2CurrentSiswa = cbt2ResolveStudentRecord($cbt2Db, $user);
$cbt2CurrentKelasId = cbt2ResolveStudentClassId($cbt2Db, $cbt2CurrentSiswa, $user);
$cbt2CurrentKelasName = $cbt2CurrentKelasId !== ''
    ? (string)($cbt2KelasMap[$cbt2CurrentKelasId]['nama_kelas'] ?? ('Kelas ' . $cbt2CurrentKelasId))
    : '-';

$cbt2StsSettings = is_array($state['stsSettings'] ?? null)
    ? $state['stsSettings']
    : (class_exists('SchoolRepository') ? SchoolRepository::defaultStsSettings() : []);
$cbt2LoginSettings = is_array($state['loginSettings'] ?? null) ? $state['loginSettings'] : [];
$cbt2AcademicYear = trim((string)($state['activeAcademicYear'] ?? ($cbt2ActiveTp['tahun'] ?? '2026/2027'))) ?: '2026/2027';

$cbt2FlashMsg = null;
$cbt2FlashType = 'success';

$cbt2ViewFile = __DIR__ . '/cbt2/' . $cbt2MenuFiles[$cbt2ActiveSection];
$cbt2Meta = $cbt2MenuMeta[$cbt2ActiveSection] ?? ['title' => 'Ujian CBT 2', 'group' => 'Utama', 'desc' => ''];

$cbt2AccessDenied = false;
$cbt2AccessReason = '';
if ($cbt2IsClassAccount && $cbt2ActiveSection !== 'dashboard') {
    $cbt2AccessDenied = true;
    $cbt2AccessReason = 'Akun kelas hanya memiliki akses ke menu Dashboard.';
} elseif (in_array($cbt2ActiveSection, $cbt2AdminOnlySections, true) && !$cbt2IsAdmin) {
    $cbt2AccessDenied = true;
    $cbt2AccessReason = 'Menu ini hanya dapat diakses oleh akun Admin.';
} elseif (!$cbt2IsStudent && in_array($cbt2ActiveSection, $cbt2StudentOnlySections, true)) {
    $cbt2AccessDenied = true;
    $cbt2AccessReason = 'Menu Portal Siswa hanya diperuntukkan bagi akun peserta didik.';
} elseif ($cbt2IsStudent && $cbt2ActiveSection !== 'dashboard' && !in_array($cbt2ActiveSection, $cbt2StudentOnlySections, true)) {
    $cbt2AccessDenied = true;
    $cbt2AccessReason = 'Halaman pengelolaan Ujian CBT 2 hanya dapat diakses oleh Admin atau Guru.';
}
?>
<style>
  @keyframes cbt2FadeUp {
    from { opacity: 0; transform: translate3d(0, 12px, 0) scale(0.99); }
    to { opacity: 1; transform: translate3d(0, 0, 0) scale(1); }
  }
  @keyframes cbt2GradientShift {
    0% { background-position: 0% 50%; }
    50% { background-position: 100% 50%; }
    100% { background-position: 0% 50%; }
  }
  @keyframes cbt2FloatOrb {
    from { transform: translate3d(0, 0, 0) scale(1); }
    to { transform: translate3d(10px, -8px, 0) scale(1.06); }
  }
  @keyframes cbt2ShimmerSweep {
    0% { transform: translateX(-120%) skewX(-18deg); }
    100% { transform: translateX(340%) skewX(-18deg); }
  }
  @keyframes cbt2BarGrow {
    from { transform: scaleX(0); transform-origin: left; }
    to { transform: scaleX(1); transform-origin: left; }
  }
  .cbt2-fade-up { animation: cbt2FadeUp 0.38s cubic-bezier(0.16, 1, 0.3, 1) both; }
  .cbt2-stagger-1 { animation-delay: 0.04s; }
  .cbt2-stagger-2 { animation-delay: 0.09s; }
  .cbt2-stagger-3 { animation-delay: 0.14s; }
  .cbt2-stagger-4 { animation-delay: 0.19s; }
  .cbt2-animated-gradient { background-size: 200% 200%; animation: cbt2GradientShift 12s ease infinite; }
  .cbt2-float-orb { animation: cbt2FloatOrb 7s ease-in-out infinite alternate; }
  .cbt2-float-orb-reverse { animation: cbt2FloatOrb 9s ease-in-out infinite alternate-reverse; }
  .cbt2-shimmer-sweep { animation: cbt2ShimmerSweep 5.5s ease-in-out infinite; }
  .cbt2-bar-grow { animation: cbt2BarGrow 0.6s cubic-bezier(0.16, 1, 0.3, 1) both; }
  @media (prefers-reduced-motion: reduce) {
    .cbt2-fade-up, .cbt2-stagger-1, .cbt2-stagger-2, .cbt2-stagger-3, .cbt2-stagger-4, .cbt2-animated-gradient, .cbt2-float-orb, .cbt2-float-orb-reverse, .cbt2-shimmer-sweep, .cbt2-bar-grow { animation: none !important; }
  }
</style>
<div class="space-y-3" id="cbt2-root" data-cbt2-module="<?= e($cbt2MenuFiles[$cbt2ActiveSection]) ?>">
  <?php if ($cbt2AccessDenied): ?>
    <div class="bg-white border border-rose-200 rounded-xl overflow-hidden max-w-lg mx-auto my-5 cbt2-fade-up shadow-xs">
      <div class="h-1 bg-gradient-to-r from-rose-500 via-pink-500 to-orange-500"></div>
      <div class="p-6 text-center space-y-2.5">
        <div class="w-11 h-11 rounded-xl bg-rose-50 text-rose-600 mx-auto flex items-center justify-center">
          <i data-lucide="shield-alert" class="w-5 h-5"></i>
        </div>
        <h3 class="font-bold text-base text-slate-900">Akses Dibatasi</h3>
        <p class="text-xs text-slate-600 leading-relaxed"><?= e($cbt2AccessReason) ?></p>
        <a href="index.php?menu=ujian-cbt-2-dashboard" class="inline-flex items-center gap-2 px-4 py-2 bg-gradient-to-r from-teal-600 to-emerald-600 hover:from-teal-700 hover:to-emerald-700 text-white text-xs font-semibold rounded-xl transition-all">
          <i data-lucide="arrow-left" class="w-4 h-4"></i> Kembali ke Dashboard CBT 2
        </a>
      </div>
    </div>
  <?php elseif (is_file($cbt2ViewFile)): ?>
    <?php require $cbt2ViewFile; ?>
  <?php else: ?>
    <?= cbt2RenderEmptyState('Modul belum ditemukan', 'Berkas ' . $cbt2MenuFiles[$cbt2ActiveSection] . ' belum tersedia.', 'file-warning') ?>
  <?php endif; ?>
</div>
