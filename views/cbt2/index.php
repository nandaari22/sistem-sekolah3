<?php
declare(strict_types=1);

/**
 * Ujian CBT 2 - Registry File PHP Terpisah per Menu & Sub-Menu
 * Folder: /views/cbt2/
 *
 * Seluruh 27 menu & sub-menu Ujian CBT 2 berada dalam file PHP terpisah
 * namun tetap terintegrasi dalam satu aplikasi utama melalui views/ujian_cbt_2.php.
 */

if (!defined('SKSD_APP') && basename((string)($_SERVER['SCRIPT_FILENAME'] ?? '')) === 'index.php') {
    http_response_code(403);
    exit('Forbidden');
}

return [
    'folder' => 'views/cbt2',
    'router' => 'views/ujian_cbt_2.php',
    'system' => 'Ujian CBT 2',
    'total_modules' => 27,
    'modules' => [
        // Utama (2)
        'dashboard'         => 'dashboard.php',
        'pengumuman'        => 'pengumuman.php',
        // Portal Siswa (6)
        'siswa-cbt'         => 'siswa_cbt.php',
        'siswa-materi'      => 'siswa_materi.php',
        'siswa-tugas'       => 'siswa_tugas.php',
        'siswa-nilai'       => 'siswa_nilai.php',
        'siswa-absensi'     => 'siswa_absensi.php',
        'siswa-catatan'     => 'siswa_catatan.php',
        // Data E-Learning (3)
        'kelasmateri'       => 'kelasmateri.php',
        'kelastugas'        => 'kelastugas.php',
        'kelasmaterijadwal' => 'kelasmaterijadwal.php',
        // Data Ujian (9)
        'cbtjenis'          => 'cbtjenis.php',
        'cbtsesi'           => 'cbtsesi.php',
        'cbtruang'          => 'cbtruang.php',
        'cbtsesisiswa'      => 'cbtsesisiswa.php',
        'cbtnomorpeserta'   => 'cbtnomorpeserta.php',
        'cbtbanksoal'       => 'cbtbanksoal.php',
        'cbtjadwal'         => 'cbtjadwal.php',
        'cbtpengawas'       => 'cbtpengawas.php',
        'cbttoken'          => 'cbttoken.php',
        // Hasil E-Learning (2)
        'kelasstatus'       => 'kelasstatus.php',
        'kelasnilai'        => 'kelasnilai.php',
        // Pelaksanaan Ujian (5)
        'cbtcetak'          => 'cbtcetak.php',
        'cbtstatus'         => 'cbtstatus.php',
        'cbtnilai'          => 'cbtnilai.php',
        'cbtanalisis'       => 'cbtanalisis.php',
        'cbtrekap'          => 'cbtrekap.php',
    ],
];
