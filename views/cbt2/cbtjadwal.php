<?php
declare(strict_types=1);

/**
 * Modul: Jadwal & Alokasi Ujian CBT 2
 * File: views/cbt2/cbtjadwal.php
 */

if (!is_array($cbt2Db['cbt_jadwal'] ?? null)) {
    $cbt2Db['cbt_jadwal'] = [];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $cbt2IsStaff) {
    $action = (string)($_POST['cbt2_action'] ?? '');
    if ($action === 'toggle_status') {
        $id = (int)($_POST['id_jadwal'] ?? 0);
        $nextSt = 0;
        $bankKodeLabel = '';
        foreach ($cbt2Db['cbt_jadwal'] as &$j) {
            if ((int)($j['id_jadwal'] ?? 0) === $id) {
                $nextSt = ((int)($j['status'] ?? 0) === 1) ? 0 : 1;
                $j['status'] = $nextSt;
                $bk = $cbt2BankMap[(string)($j['id_bank'] ?? '')] ?? [];
                $bankKodeLabel = (string)($bk['bank_kode'] ?? '');
                break;
            }
        }
        unset($j);
        cbt2SaveDb($cbt2Db);
        $cbt2FlashMsg = $nextSt === 1
            ? trim("Jadwal {$bankKodeLabel} diaktifkan & disinkronkan ke akun siswa.")
            : trim("Jadwal {$bankKodeLabel} dinonaktifkan.");
    } elseif ($action === 'save_jadwal') {
        $editId = (int)($_POST['id_jadwal'] ?? 0);
        $idBank = (int)($_POST['id_bank'] ?? 0);
        $idJenis = (int)($_POST['id_jenis'] ?? 3);
        $tglMulai = trim((string)($_POST['tgl_mulai'] ?? date('Y-m-d')));
        $tglSelesai = trim((string)($_POST['tgl_selesai'] ?? $tglMulai));
        $durasi = max(10, min(360, (int)($_POST['durasi_ujian'] ?? 90)));
        $jamKe = max(1, (int)($_POST['jam_ke'] ?? 1));
        $token = isset($_POST['token']) ? 1 : 0;
        $acakSoal = isset($_POST['acak_soal']) ? 1 : 0;
        $acakOpsi = isset($_POST['acak_opsi']) ? 1 : 0;
        $hasilTampil = isset($_POST['hasil_tampil']) ? 1 : 0;
        $ulang = isset($_POST['ulang']) ? 1 : 0;
        $resetLogin = isset($_POST['reset_login']) ? 1 : 0;
        $status = isset($_POST['status']) ? 1 : 0;

        if ($idBank <= 0 || $tglMulai === '') {
            $cbt2FlashMsg = 'Pilih bank soal dan tanggal mulai ujian.';
            $cbt2FlashType = 'error';
        } elseif ($editId > 0) {
            foreach ($cbt2Db['cbt_jadwal'] as &$j) {
                if ((int)($j['id_jadwal'] ?? 0) === $editId) {
                    $j['id_bank'] = $idBank;
                    $j['id_jenis'] = $idJenis;
                    $j['tgl_mulai'] = $tglMulai;
                    $j['tgl_selesai'] = $tglSelesai !== '' ? $tglSelesai : $tglMulai;
                    $j['durasi_ujian'] = $durasi;
                    $j['jam_ke'] = $jamKe;
                    $j['token'] = $token;
                    $j['acak_soal'] = $acakSoal;
                    $j['acak_opsi'] = $acakOpsi;
                    $j['hasil_tampil'] = $hasilTampil;
                    $j['ulang'] = $ulang;
                    $j['reset_login'] = $resetLogin;
                    $j['status'] = $status;
                    break;
                }
            }
            unset($j);
            cbt2SaveDb($cbt2Db);
            $cbt2FlashMsg = 'Jadwal ujian disimpan & disinkronkan ke akun siswa.';
        } else {
            $cbt2Db['cbt_jadwal'][] = [
                'id_jadwal' => cbt2NextId($cbt2Db['cbt_jadwal'], 'id_jadwal'),
                'id_tp' => (int)($cbt2ActiveTp['id_tp'] ?? 3),
                'id_smt' => (int)($cbt2ActiveSmt['id_smt'] ?? 1),
                'id_bank' => $idBank,
                'id_jenis' => $idJenis,
                'tgl_mulai' => $tglMulai,
                'tgl_selesai' => $tglSelesai !== '' ? $tglSelesai : $tglMulai,
                'durasi_ujian' => $durasi,
                'pengawas' => [],
                'acak_soal' => $acakSoal,
                'acak_opsi' => $acakOpsi,
                'hasil_tampil' => $hasilTampil,
                'token' => $token,
                'status' => $status,
                'ulang' => $ulang,
                'reset_login' => $resetLogin,
                'rekap' => 0,
                'jam_ke' => $jamKe,
                'jarak' => 0,
                'time_create' => date('Y-m-d H:i:s'),
            ];
            cbt2SaveDb($cbt2Db);
            $cbt2FlashMsg = 'Jadwal ujian disimpan & disinkronkan ke akun siswa.';
        }
    } elseif ($action === 'delete_jadwal') {
        $id = (int)($_POST['id_jadwal'] ?? 0);
        $removed = array_values(array_filter(
            $cbt2Db['cbt_jadwal'] ?? [],
            static fn($j): bool => (int)($j['id_jadwal'] ?? 0) === $id
        ));
        if (count($removed) > 0 && function_exists('cbt2ArchiveDeleted')) {
            cbt2ArchiveDeleted(
                'CBT 2 - Jadwal Ujian',
                'Jadwal Ujian #' . $id,
                'Bank ID: ' . (string)($removed[0]['id_bank'] ?? '-') . ' (' . (string)($removed[0]['tgl_mulai'] ?? '') . ' s.d. ' . (string)($removed[0]['tgl_selesai'] ?? '') . ')',
                ['cbt_jadwal' => $removed],
                (string)($cbt2Role ?? 'admin')
            );
        }
        $cbt2Db['cbt_jadwal'] = array_values(array_filter(
            $cbt2Db['cbt_jadwal'],
            static fn($j): bool => (int)($j['id_jadwal'] ?? 0) !== $id
        ));
        cbt2SaveDb($cbt2Db);
        $cbt2FlashMsg = 'Jadwal ujian berhasil dipindahkan ke Arsip Data Terhapus.';
    }
}

$jadwals = array_values($cbt2Db['cbt_jadwal'] ?? []);
$editId = (int)($_GET['edit'] ?? 0);
$editingJadwal = null;
if ($editId > 0) {
    foreach ($jadwals as $j) {
        if ((int)($j['id_jadwal'] ?? 0) === $editId) {
            $editingJadwal = $j;
            break;
        }
    }
}

$today = date('Y-m-d');
$defaultEndDate = date('Y-m-d', strtotime('+14 days'));

$phaseMeta = [
    'berlangsung' => [
        'label' => 'Berlangsung Saat Ini',
        'short' => 'Berlangsung',
        'stripGrad' => 'from-emerald-500 via-teal-500 to-cyan-500',
        'iconGrad' => 'from-emerald-500 to-teal-600',
        'barClass' => 'from-emerald-500 to-teal-400',
        'dotClass' => 'bg-emerald-500',
        'textClass' => 'text-emerald-700',
        'surfaceClass' => 'bg-emerald-50/70 border-emerald-200/80 text-emerald-900',
        'icon' => 'calendar-check',
        'order' => 0,
    ],
    'akan_datang' => [
        'label' => 'Akan Datang',
        'short' => 'Akan Datang',
        'stripGrad' => 'from-sky-500 via-blue-500 to-indigo-500',
        'iconGrad' => 'from-sky-500 to-indigo-600',
        'barClass' => 'from-sky-500 to-indigo-400',
        'dotClass' => 'bg-sky-500',
        'textClass' => 'text-sky-700',
        'surfaceClass' => 'bg-sky-50/70 border-sky-200/80 text-sky-900',
        'icon' => 'clock',
        'order' => 1,
    ],
    'nonaktif' => [
        'label' => 'Nonaktif (Draft)',
        'short' => 'Nonaktif',
        'stripGrad' => 'from-slate-400 via-slate-500 to-slate-600',
        'iconGrad' => 'from-slate-500 to-slate-600',
        'barClass' => 'from-slate-400 to-slate-500',
        'dotClass' => 'bg-slate-400',
        'textClass' => 'text-slate-600',
        'surfaceClass' => 'bg-slate-100/80 border-slate-200 text-slate-700',
        'icon' => 'pause-circle',
        'order' => 2,
    ],
    'berakhir' => [
        'label' => 'Sudah Berakhir',
        'short' => 'Berakhir',
        'stripGrad' => 'from-amber-500 via-orange-500 to-rose-500',
        'iconGrad' => 'from-amber-500 to-orange-600',
        'barClass' => 'from-amber-500 to-orange-400',
        'dotClass' => 'bg-amber-500',
        'textClass' => 'text-amber-700',
        'surfaceClass' => 'bg-amber-50/70 border-amber-200/80 text-amber-900',
        'icon' => 'check-circle-2',
        'order' => 3,
    ],
];

$cardStripAccents = [
    'from-teal-500 via-emerald-500 to-cyan-500',
    'from-indigo-500 via-violet-500 to-purple-500',
    'from-sky-500 via-blue-500 to-cyan-500',
    'from-amber-500 via-orange-500 to-rose-500',
    'from-fuchsia-500 via-pink-500 to-rose-500',
];

$soalCountByBank = [];
foreach (($cbt2Db['cbt_soal'] ?? []) as $so) {
    $bidKey = (string)($so['bank_id'] ?? '');
    $soalCountByBank[$bidKey] = ($soalCountByBank[$bidKey] ?? 0) + 1;
}

$durasiByJadwal = [];
$runningExamStudents = 0;
$finishedExamStudents = 0;
foreach (($cbt2Db['cbt_durasi_siswa'] ?? []) as $d) {
    $jidKey = (string)($d['id_jadwal'] ?? '');
    $st = (int)($d['status'] ?? 0);
    if (!isset($durasiByJadwal[$jidKey])) {
        $durasiByJadwal[$jidKey] = ['running' => 0, 'done' => 0];
    }
    if ($st === 1) {
        $durasiByJadwal[$jidKey]['running']++;
        $runningExamStudents++;
    } elseif ($st === 2) {
        $durasiByJadwal[$jidKey]['done']++;
        $finishedExamStudents++;
    }
}

$phaseCounts = [
    'berlangsung' => 0,
    'akan_datang' => 0,
    'berakhir' => 0,
    'nonaktif' => 0,
];

$enrichedJadwal = [];
$activeSyncedCount = 0;
$todayTs = strtotime($today);

foreach ($jadwals as $j) {
    $jid = (int)($j['id_jadwal'] ?? 0);
    $st = (int)($j['status'] ?? 0);
    if ($st === 1) {
        $activeSyncedCount++;
    }
    $mulai = substr((string)($j['tgl_mulai'] ?? ''), 0, 10);
    $selesai = substr((string)($j['tgl_selesai'] ?? ''), 0, 10);
    if ($st !== 1) {
        $phase = 'nonaktif';
    } elseif ($mulai !== '' && $today < $mulai) {
        $phase = 'akan_datang';
    } elseif ($selesai !== '' && $today > $selesai) {
        $phase = 'berakhir';
    } else {
        $phase = 'berlangsung';
    }
    $phaseCounts[$phase]++;

    $bank = $cbt2BankMap[(string)($j['id_bank'] ?? '')] ?? [];
    $mp = $cbt2MapelMap[(string)($bank['bank_mapel_id'] ?? '')] ?? [];
    $gr = $cbt2GuruMap[(string)($bank['bank_guru_id'] ?? '')] ?? [];
    $jenis = $cbt2JenisMap[(string)($j['id_jenis'] ?? '')] ?? [];
    $kelasIds = cbt2ExtractBankKelasIds($bank);

    $targetStudentIds = [];
    foreach ($kelasIds as $kid) {
        $kObj = $cbt2KelasMap[(string)$kid] ?? null;
        if (is_array($kObj) && is_array($kObj['jumlah_siswa'] ?? null)) {
            foreach ($kObj['jumlah_siswa'] as $sidVal) {
                $targetStudentIds[(string)$sidVal] = true;
            }
        }
    }
    $totalTargetSiswa = count($targetStudentIds) > 0
        ? count($targetStudentIds)
        : max(1, count($cbt2Db['master_siswa'] ?? []));

    $dStat = $durasiByJadwal[(string)$jid] ?? ['running' => 0, 'done' => 0];
    $totalQ = (int)($soalCountByBank[(string)($j['id_bank'] ?? '')] ?? 0);
    if ($totalQ === 0 && is_array($bank)) {
        $totalQ = (int)($bank['tampil_pg'] ?? 0)
            + (int)($bank['tampil_kompleks'] ?? 0)
            + (int)($bank['tampil_jodohkan'] ?? 0)
            + (int)($bank['tampil_isian'] ?? 0)
            + (int)($bank['tampil_esai'] ?? 0);
    }

    if ($phase === 'nonaktif') {
        $relLabel = 'Belum ditayangkan ke akun siswa';
    } elseif ($phase === 'akan_datang' && $mulai !== '') {
        $diff = max(1, (int)round((strtotime($mulai) - $todayTs) / 86400));
        $relLabel = "Dimulai {$diff} hari lagi";
    } elseif ($phase === 'berakhir' && $selesai !== '') {
        $diff = max(1, (int)round(($todayTs - strtotime($selesai)) / 86400));
        $relLabel = "Selesai {$diff} hari yang lalu";
    } elseif ($selesai !== '') {
        $rem = (int)round((strtotime($selesai) - $todayTs) / 86400);
        $relLabel = $rem === 0 ? 'Berakhir hari ini' : "Aktif berlangsung · Sisa {$rem} hari";
    } else {
        $relLabel = 'Sedang berlangsung saat ini';
    }

    $enrichedJadwal[] = [
        'jadwal' => $j,
        'bank' => $bank,
        'mapel' => $mp,
        'guru' => $gr,
        'jenis' => $jenis,
        'kelasIds' => $kelasIds,
        'phase' => $phase,
        'relLabel' => $relLabel,
        'totalTargetSiswa' => $totalTargetSiswa,
        'sedangUjian' => $dStat['running'],
        'selesaiUjian' => $dStat['done'],
        'totalQ' => $totalQ,
    ];
}

usort($enrichedJadwal, static function (array $a, array $b) use ($phaseMeta): int {
    $oa = $phaseMeta[$a['phase']]['order'] ?? 9;
    $ob = $phaseMeta[$b['phase']]['order'] ?? 9;
    if ($oa !== $ob) {
        return $oa <=> $ob;
    }
    return (int)($b['jadwal']['id_jadwal'] ?? 0) <=> (int)($a['jadwal']['id_jadwal'] ?? 0);
});

$totalJadwal = count($jadwals);
?>
<div class="space-y-3">
  <?= cbt2RenderFlash($cbt2FlashMsg, $cbt2FlashType) ?>

  <!-- Vibrant Animated Hero Banner -->
  <section class="relative overflow-hidden rounded-xl bg-gradient-to-br from-indigo-600 via-sky-600 to-teal-500 cbt2-animated-gradient text-white px-4 py-3.5 shadow-md cbt2-fade-up">
    <span aria-hidden="true" class="pointer-events-none absolute -top-16 -right-10 w-56 h-56 rounded-full bg-white/15 blur-2xl cbt2-float-orb"></span>
    <span aria-hidden="true" class="pointer-events-none absolute -bottom-16 left-1/3 w-64 h-64 rounded-full bg-emerald-300/20 blur-2xl cbt2-float-orb-reverse"></span>
    <div aria-hidden="true" class="pointer-events-none absolute inset-y-0 w-1/3 bg-gradient-to-r from-transparent via-white/15 to-transparent cbt2-shimmer-sweep"></div>

    <div class="relative flex flex-col lg:flex-row lg:items-center justify-between gap-3">
      <div class="space-y-1 min-w-0">
        <div class="inline-flex items-center gap-1.5 text-xs font-medium text-sky-100">
          <i data-lucide="sparkles" class="w-3.5 h-3.5 shrink-0"></i>
          <span class="tabular-nums">
            Tahun Pelajaran <?= e((string)($cbt2ActiveTp['tahun'] ?? '-')) ?> (<?= e((string)($cbt2ActiveSmt['nama_smt'] ?? $cbt2ActiveSmt['smt'] ?? '-')) ?>) · Waktu Aktual
          </span>
        </div>
        <h2 class="font-display text-xl sm:text-2xl font-bold tracking-tight">Jadwal Ujian CBT Berlangsung</h2>
        <p class="text-xs sm:text-sm text-white/85 tabular-nums">
          <?= $phaseCounts['berlangsung'] ?> Berlangsung Saat Ini · <?= $activeSyncedCount ?> Tersinkron ke Akun Siswa ·
          <?= count($cbt2Db['cbt_sesi'] ?? []) ?> Sesi Pelaksanaan · <?= $runningExamStudents ?> Siswa Sedang Ujian
        </p>
      </div>

      <div class="flex flex-wrap items-center gap-3 shrink-0">
        <div class="px-4 py-2.5 rounded-xl bg-white/15 backdrop-blur-sm border border-white/25 text-right">
          <div class="font-mono text-lg font-bold leading-none tabular-nums" id="cbt2-live-clock-time"><?= date('H:i:s') ?></div>
          <div class="text-[11px] text-white/85 mt-1" id="cbt2-live-clock-date"><?= date('d M Y') ?></div>
        </div>
        <a href="index.php?menu=ujian-cbt-2-cbtjadwal"
           class="px-3.5 py-3 bg-white/15 hover:bg-white/25 border border-white/30 text-white text-xs font-bold rounded-xl backdrop-blur-sm inline-flex items-center gap-1.5 transition-all whitespace-nowrap shrink-0">
          <i data-lucide="refresh-cw" class="w-4 h-4"></i>
          <span>Sinkronkan</span>
        </a>
        <?php if ($cbt2IsStaff): ?>
          <button type="button" id="cbt2OpenCreateJadwalBtn"
                  class="px-4 py-3 bg-white text-teal-700 hover:bg-teal-50 text-xs font-bold rounded-xl shadow-md inline-flex items-center gap-2 transition-all hover:-translate-y-0.5 whitespace-nowrap shrink-0 cursor-pointer">
            <i data-lucide="plus" class="w-4 h-4"></i>
            <span>Tambah Jadwal</span>
          </button>
        <?php endif; ?>
      </div>
    </div>
  </section>

  <!-- 4 Vibrant KPI Summary Cards -->
  <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
    <div class="group relative overflow-hidden rounded-xl bg-gradient-to-br from-emerald-500 to-teal-600 text-white p-3 sm:p-3.5 shadow-sm transition-all hover:-translate-y-0.5 hover:shadow-md cbt2-fade-up cbt2-stagger-1">
      <span aria-hidden="true" class="absolute -right-6 -bottom-6 w-20 h-20 rounded-full bg-white/10 transition-transform group-hover:scale-125"></span>
      <div class="flex items-center justify-between text-emerald-100 text-xs font-semibold">
        <span>Berlangsung Saat Ini</span>
        <span class="w-8 h-8 rounded-lg bg-white/20 flex items-center justify-center">
          <i data-lucide="calendar-check" class="w-4 h-4"></i>
        </span>
      </div>
      <div class="font-display text-2xl font-bold mt-1.5 tabular-nums"><?= $phaseCounts['berlangsung'] ?></div>
      <div class="text-[11px] text-emerald-100 mt-0.5 tabular-nums">
        Aktif untuk tanggal <?= e(cbt2FormatDateId($today)) ?>
      </div>
    </div>

    <div class="group relative overflow-hidden rounded-xl bg-gradient-to-br from-sky-500 to-blue-600 text-white p-3 sm:p-3.5 shadow-sm transition-all hover:-translate-y-0.5 hover:shadow-md cbt2-fade-up cbt2-stagger-2">
      <span aria-hidden="true" class="absolute -right-6 -bottom-6 w-20 h-20 rounded-full bg-white/10 transition-transform group-hover:scale-125"></span>
      <div class="flex items-center justify-between text-sky-100 text-xs font-semibold">
        <span>Tersinkron ke Siswa</span>
        <span class="w-8 h-8 rounded-lg bg-white/20 flex items-center justify-center">
          <i data-lucide="users" class="w-4 h-4"></i>
        </span>
      </div>
      <div class="font-display text-2xl font-bold mt-1.5 tabular-nums"><?= $activeSyncedCount ?></div>
      <div class="text-[11px] text-sky-100 mt-0.5 tabular-nums">
        Dari <?= $totalJadwal ?> total jadwal ujian · <?= count($cbt2Db['master_kelas'] ?? []) ?> kelas
      </div>
    </div>

    <div class="group relative overflow-hidden rounded-xl bg-gradient-to-br from-violet-500 to-purple-600 text-white p-3 sm:p-3.5 shadow-sm transition-all hover:-translate-y-0.5 hover:shadow-md cbt2-fade-up cbt2-stagger-3">
      <span aria-hidden="true" class="absolute -right-6 -bottom-6 w-20 h-20 rounded-full bg-white/10 transition-transform group-hover:scale-125"></span>
      <div class="flex items-center justify-between text-violet-100 text-xs font-semibold">
        <span>Aktivitas Peserta Live</span>
        <span class="w-8 h-8 rounded-lg bg-white/20 flex items-center justify-center">
          <i data-lucide="activity" class="w-4 h-4"></i>
        </span>
      </div>
      <div class="font-display text-2xl font-bold mt-1.5 tabular-nums"><?= $runningExamStudents ?></div>
      <div class="text-[11px] text-violet-100 mt-0.5 tabular-nums">
        Sedang mengerjakan · <?= $finishedExamStudents ?> selesai
      </div>
    </div>

    <div class="group relative overflow-hidden rounded-xl bg-gradient-to-br from-amber-500 via-orange-500 to-rose-500 text-white p-3 sm:p-3.5 shadow-sm transition-all hover:-translate-y-0.5 hover:shadow-md cbt2-fade-up cbt2-stagger-4">
      <span aria-hidden="true" class="absolute -right-6 -bottom-6 w-20 h-20 rounded-full bg-white/10 transition-transform group-hover:scale-125"></span>
      <div class="flex items-center justify-between text-amber-50 text-xs font-semibold">
        <span>Mendatang &amp; Selesai</span>
        <span class="w-8 h-8 rounded-lg bg-white/20 flex items-center justify-center">
          <i data-lucide="clock" class="w-4 h-4"></i>
        </span>
      </div>
      <div class="font-display text-2xl font-bold mt-1.5 tabular-nums"><?= $phaseCounts['akan_datang'] + $phaseCounts['berakhir'] ?></div>
      <div class="text-[11px] text-amber-50 mt-0.5 tabular-nums">
        <?= $phaseCounts['akan_datang'] ?> akan datang · <?= $phaseCounts['nonaktif'] ?> nonaktif
      </div>
    </div>
  </div>

  <!-- Phase Distribution & Search Filter Bar -->
  <section class="bg-white border border-slate-200 rounded-xl p-3 sm:p-3.5 shadow-xs space-y-3 cbt2-fade-up cbt2-stagger-2">
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3">
      <div>
        <h3 class="font-display text-sm font-bold text-slate-900">Distribusi Status Jadwal &amp; Pencarian Cepat</h3>
        <p class="text-xs text-slate-500 mt-0.5 tabular-nums">
          Menampilkan <span id="cbt2JadwalVisibleCount"><?= $totalJadwal ?></span> dari <?= $totalJadwal ?> jadwal ujian · Status dihitung otomatis sesuai tanggal hari ini
        </p>
      </div>
      <div class="flex flex-wrap items-center gap-3 text-xs text-slate-600 tabular-nums">
        <?php foreach (['berlangsung', 'akan_datang', 'berakhir', 'nonaktif'] as $ph):
          $pm = $phaseMeta[$ph];
        ?>
          <span class="inline-flex items-center gap-1.5 font-medium">
            <span class="w-2.5 h-2.5 rounded-full <?= $pm['dotClass'] ?>"></span>
            <span><?= e($pm['short']) ?>: <strong class="text-slate-900"><?= $phaseCounts[$ph] ?></strong></span>
          </span>
        <?php endforeach; ?>
      </div>
    </div>

    <div class="h-3 w-full bg-slate-100 rounded-full overflow-hidden flex">
      <?php if ($totalJadwal === 0): ?>
        <div class="h-full w-full bg-slate-200/70"></div>
      <?php else: ?>
        <?php foreach (['berlangsung', 'akan_datang', 'berakhir', 'nonaktif'] as $ph):
          $cnt = $phaseCounts[$ph];
          if ($cnt === 0) {
              continue;
          }
          $pct = ($cnt / $totalJadwal) * 100;
        ?>
          <div style="width: <?= number_format($pct, 2, '.', '') ?>%"
               class="h-full bg-gradient-to-r <?= $phaseMeta[$ph]['barClass'] ?> cbt2-bar-grow"
               title="<?= e($phaseMeta[$ph]['label']) ?>: <?= $cnt ?> jadwal"></div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-2.5 pt-1">
      <div class="relative lg:col-span-6">
        <i data-lucide="search" class="w-3.5 h-3.5 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none"></i>
        <input type="text" id="cbt2JadwalSearchInput" placeholder="Cari kode bank, mata pelajaran, guru, atau kelas target..."
               class="w-full pl-8 pr-8 py-2 text-xs bg-slate-50 focus:bg-white border border-slate-200 focus:border-teal-400 rounded-xl outline-none transition-colors">
        <button type="button" id="cbt2JadwalSearchClear" class="hidden absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 cursor-pointer">
          <i data-lucide="x" class="w-3.5 h-3.5"></i>
        </button>
      </div>

      <div class="lg:col-span-3">
        <select id="cbt2JadwalPhaseFilter" class="w-full px-3 py-2 text-xs bg-slate-50 focus:bg-white border border-slate-200 focus:border-teal-400 rounded-xl outline-none">
          <option value="all">Semua Status Jadwal</option>
          <option value="berlangsung">Berlangsung Saat Ini</option>
          <option value="akan_datang">Akan Datang</option>
          <option value="berakhir">Sudah Berakhir</option>
          <option value="nonaktif">Nonaktif (Draft)</option>
        </select>
      </div>

      <div class="lg:col-span-3 flex items-center gap-1.5">
        <select id="cbt2JadwalJenisFilter" class="w-full px-3 py-2 text-xs bg-slate-50 focus:bg-white border border-slate-200 focus:border-teal-400 rounded-xl outline-none">
          <option value="all">Semua Jenis Ujian</option>
          <?php foreach (($cbt2Db['cbt_jenis'] ?? []) as $jn): ?>
            <option value="<?= (int)($jn['id_jenis'] ?? 0) ?>"><?= e((string)($jn['kode_jenis'] ?? '') . ' - ' . (string)($jn['nama_jenis'] ?? '')) ?></option>
          <?php endforeach; ?>
        </select>
        <button type="button" id="cbt2JadwalFilterReset" class="hidden p-2 text-slate-600 hover:text-rose-600 bg-slate-100 hover:bg-rose-50 rounded-xl shrink-0 cursor-pointer" title="Reset Filter">
          <i data-lucide="filter" class="w-3.5 h-3.5"></i>
        </button>
      </div>
    </div>
  </section>

  <!-- Jadwal Cards Grid -->
  <?php if ($totalJadwal === 0): ?>
    <section class="bg-white border border-slate-200 rounded-xl p-5 text-center space-y-2.5 cbt2-fade-up">
      <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-sky-500 to-teal-500 text-white flex items-center justify-center mx-auto shadow-sm">
        <i data-lucide="calendar" class="w-5 h-5"></i>
      </div>
      <h3 class="font-display text-sm font-bold text-slate-900">Belum Ada Jadwal Ujian CBT</h3>
      <p class="text-xs text-slate-500 max-w-md mx-auto">
        Klik Tambah Jadwal untuk menjadwalkan bank soal agar langsung tampil dan tersinkron di akun siswa.
      </p>
    </section>
  <?php else: ?>
    <div id="cbt2JadwalCardsGrid" class="grid grid-cols-1 lg:grid-cols-2 gap-3">
      <?php foreach ($enrichedJadwal as $idx => $item):
        $j = $item['jadwal'];
        $jid = (int)($j['id_jadwal'] ?? 0);
        $bank = $item['bank'];
        $mp = $item['mapel'];
        $gr = $item['guru'];
        $jenis = $item['jenis'];
        $kelasIds = $item['kelasIds'];
        $phase = $item['phase'];
        $meta = $phaseMeta[$phase];
        $stripGrad = $phase === 'berlangsung'
            ? $cardStripAccents[$idx % count($cardStripAccents)]
            : $meta['stripGrad'];
        $targetLabel = count($kelasIds) > 0
            ? cbt2FormatKelasNames($kelasIds, $cbt2KelasMap)
            : ('Tingkat ' . (string)($bank['bank_level'] ?? '-'));
        $runningPct = min(100, (int)round(($item['sedangUjian'] / $item['totalTargetSiswa']) * 100));
        $donePct = min(100, (int)round(($item['selesaiUjian'] / $item['totalTargetSiswa']) * 100));
        $totalProgressPct = min(100, $runningPct + $donePct);
        $staggerClass = $idx === 0 ? 'cbt2-stagger-1' : ($idx === 1 ? 'cbt2-stagger-2' : ($idx === 2 ? 'cbt2-stagger-3' : 'cbt2-stagger-4'));
        $searchHay = strtolower(trim(
            (string)($bank['bank_kode'] ?? '') . ' '
            . (string)($bank['bank_nama'] ?? '') . ' '
            . (string)($mp['nama_mapel'] ?? '') . ' '
            . (string)($gr['nama_guru'] ?? '') . ' '
            . (string)($jenis['kode_jenis'] ?? '') . ' '
            . (string)($jenis['nama_jenis'] ?? '') . ' '
            . $targetLabel
        ));
        $jadwalPayloadJson = htmlspecialchars((string)json_encode([
            'id_jadwal' => $jid,
            'id_bank' => (int)($j['id_bank'] ?? 0),
            'id_jenis' => (int)($j['id_jenis'] ?? 3),
            'tgl_mulai' => substr((string)($j['tgl_mulai'] ?? $today), 0, 10),
            'tgl_selesai' => substr((string)($j['tgl_selesai'] ?? $defaultEndDate), 0, 10),
            'durasi_ujian' => (int)($j['durasi_ujian'] ?? 90),
            'status' => (int)($j['status'] ?? 1),
            'token' => (int)($j['token'] ?? 1),
            'acak_soal' => (int)($j['acak_soal'] ?? 1),
            'acak_opsi' => (int)($j['acak_opsi'] ?? 1),
            'hasil_tampil' => (int)($j['hasil_tampil'] ?? 1),
            'ulang' => (int)($j['ulang'] ?? 0),
            'reset_login' => (int)($j['reset_login'] ?? 1),
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), ENT_QUOTES, 'UTF-8');
      ?>
        <article class="cbt2-jadwal-card group bg-white border border-slate-200/90 hover:border-teal-300 rounded-xl overflow-hidden shadow-xs hover:shadow-md transition-all duration-200 hover:-translate-y-0.5 flex flex-col justify-between cbt2-fade-up <?= $staggerClass ?>"
                 data-search="<?= e($searchHay) ?>"
                 data-phase="<?= e($phase) ?>"
                 data-jenis="<?= (int)($j['id_jenis'] ?? 0) ?>">
          <div>
            <div class="h-1 w-full bg-gradient-to-r <?= $stripGrad ?>"></div>
            <div class="p-3 sm:p-3.5 space-y-2.5">
              <!-- Card Header -->
              <div class="flex items-start justify-between gap-3">
                <div class="flex items-start gap-3 min-w-0">
                  <span class="w-11 h-11 rounded-xl bg-gradient-to-br <?= $meta['iconGrad'] ?> text-white flex items-center justify-center shrink-0 shadow-sm transition-transform duration-200 group-hover:scale-105">
                    <i data-lucide="calendar" class="w-5 h-5"></i>
                  </span>
                  <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-x-2 gap-y-0.5 text-[11px] text-slate-500 tabular-nums">
                      <span class="font-mono font-bold text-slate-800"><?= e((string)($jenis['kode_jenis'] ?? 'CBT')) ?></span>
                      <span>·</span>
                      <span class="font-mono font-semibold text-teal-700"><?= e((string)($bank['bank_kode'] ?? '-')) ?></span>
                      <span>·</span>
                      <span><?= $item['totalQ'] ?> Butir</span>
                      <span>·</span>
                      <span class="font-semibold text-slate-700"><?= (int)($j['durasi_ujian'] ?? 90) ?> Menit</span>
                    </div>
                    <h3 class="font-display text-base font-bold text-slate-900 mt-0.5 truncate">
                      <?= e((string)($mp['nama_mapel'] ?? $bank['bank_nama'] ?? 'Ujian CBT')) ?>
                    </h3>
                    <p class="text-xs text-slate-600 truncate">
                      <?= e((string)($bank['bank_nama'] ?? '-')) ?> · <?= e((string)($gr['nama_guru'] ?? 'Guru Pengampu')) ?>
                    </p>
                    <p class="text-[11px] text-teal-700 font-medium mt-0.5 truncate">
                      Kelas Target: <?= e($targetLabel) ?>
                    </p>
                  </div>
                </div>

                <div class="text-right shrink-0">
                  <div class="inline-flex items-center gap-1 text-xs font-bold <?= $meta['textClass'] ?>">
                    <i data-lucide="<?= e($meta['icon']) ?>" class="w-3.5 h-3.5"></i>
                    <span><?= e($meta['short']) ?></span>
                  </div>
                  <div class="text-[11px] text-slate-500 mt-0.5 tabular-nums"><?= (int)($j['durasi_ujian'] ?? 90) ?> mnt</div>
                </div>
              </div>

              <!-- Period & Countdown Strip -->
              <div class="px-3.5 py-2.5 rounded-xl border flex flex-wrap items-center justify-between gap-2 text-xs <?= $meta['surfaceClass'] ?>">
                <div class="font-medium tabular-nums inline-flex items-center gap-1.5">
                  <i data-lucide="clock" class="w-3.5 h-3.5 shrink-0"></i>
                  <span><?= e(cbt2FormatDateId((string)($j['tgl_mulai'] ?? ''))) ?> s/d <?= e(cbt2FormatDateId((string)($j['tgl_selesai'] ?? ''))) ?></span>
                </div>
                <span class="text-[11px] font-semibold tabular-nums"><?= e($item['relLabel']) ?></span>
              </div>

              <!-- Live Participation Progress Bar -->
              <div class="space-y-1.5">
                <div class="flex items-center justify-between text-[11px] text-slate-600 tabular-nums">
                  <span class="font-medium inline-flex items-center gap-1">
                    <i data-lucide="layers" class="w-3.5 h-3.5 text-teal-600"></i>
                    Progres Peserta (<?= $item['sedangUjian'] ?> mengerjakan · <?= $item['selesaiUjian'] ?> selesai / <?= $item['totalTargetSiswa'] ?> target)
                  </span>
                  <span class="font-mono font-bold text-slate-800"><?= $totalProgressPct ?>%</span>
                </div>
                <div class="h-2 w-full rounded-full bg-slate-100 overflow-hidden flex">
                  <?php if ($donePct > 0): ?>
                    <div style="width: <?= $donePct ?>%" class="h-full bg-gradient-to-r from-emerald-500 to-teal-500 cbt2-bar-grow" title="Selesai: <?= $item['selesaiUjian'] ?> siswa"></div>
                  <?php endif; ?>
                  <?php if ($runningPct > 0): ?>
                    <div style="width: <?= $runningPct ?>%" class="h-full bg-gradient-to-r from-amber-400 to-orange-500 cbt2-bar-grow" title="Sedang mengerjakan: <?= $item['sedangUjian'] ?> siswa"></div>
                  <?php endif; ?>
                </div>
              </div>

              <!-- Security / Exam Configuration Meta -->
              <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-[11px] text-slate-600">
                <span class="inline-flex items-center gap-1 font-medium">
                  <i data-lucide="key-round" class="w-3 h-3 text-amber-600"></i>
                  <?= ((int)($j['token'] ?? 0) === 1) ? 'Wajib Token' : 'Tanpa Token' ?>
                </span>
                <span>·</span>
                <span><?= ((int)($j['acak_soal'] ?? 0) === 1) ? 'Acak Soal' : 'Soal Urut' ?></span>
                <span>·</span>
                <span><?= ((int)($j['acak_opsi'] ?? 0) === 1) ? 'Acak Opsi' : 'Opsi Tetap' ?></span>
                <?php if ((int)($j['reset_login'] ?? 0) === 1): ?>
                  <span>·</span>
                  <span class="inline-flex items-center gap-1 text-indigo-700 font-medium">
                    <i data-lucide="shield-check" class="w-3 h-3"></i>
                    Anti-Pindah Tab
                  </span>
                <?php endif; ?>
              </div>
            </div>
          </div>

          <!-- Action Footer -->
          <?php if ($cbt2IsStaff): ?>
            <div class="px-3.5 sm:px-4 py-2.5 bg-slate-50/75 border-t border-slate-100 flex flex-wrap items-center justify-between gap-2">
              <form method="post" action="index.php?menu=ujian-cbt-2-cbtjadwal">
                <input type="hidden" name="cbt2_action" value="toggle_status">
                <input type="hidden" name="id_jadwal" value="<?= $jid ?>">
                <button type="submit" class="px-3 py-1.5 rounded-lg text-xs font-semibold border transition-colors whitespace-nowrap shrink-0 cursor-pointer <?= ((int)($j['status'] ?? 0) === 1) ? 'bg-emerald-50 text-emerald-700 border-emerald-200 hover:bg-emerald-100' : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-100' ?>">
                  <?= ((int)($j['status'] ?? 0) === 1) ? '&#9679; Aktif di Siswa' : '&#9675; Nonaktif' ?>
                </button>
              </form>

              <div class="flex items-center gap-1.5 whitespace-nowrap shrink-0">
                <button type="button" onclick="cbt2OpenJadwalEdit(this)" data-jadwal="<?= $jadwalPayloadJson ?>"
                        class="px-3 py-1.5 bg-white border border-slate-200 hover:border-teal-300 text-slate-700 hover:text-teal-700 text-xs font-semibold rounded-lg inline-flex items-center gap-1.5 transition-colors cursor-pointer">
                  <i data-lucide="edit-2" class="w-3.5 h-3.5"></i>
                  <span>Edit</span>
                </button>
                <button type="button" onclick="cbt2ShowDeleteConfirm(this)"
                        class="cbt2-del-trigger p-1.5 text-rose-600 hover:bg-rose-50 rounded-lg transition-colors cursor-pointer" title="Hapus Jadwal">
                  <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                </button>
                <form method="post" action="index.php?menu=ujian-cbt-2-cbtjadwal" class="cbt2-del-confirm hidden items-center gap-1">
                  <input type="hidden" name="cbt2_action" value="delete_jadwal">
                  <input type="hidden" name="id_jadwal" value="<?= $jid ?>">
                  <button type="submit" class="px-2 py-1 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-[11px] font-semibold cursor-pointer">Hapus</button>
                  <button type="button" onclick="cbt2CancelDeleteConfirm(this)" class="px-2 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-600 text-[11px] font-semibold cursor-pointer">Batal</button>
                </form>
              </div>
            </div>
          <?php endif; ?>
        </article>
      <?php endforeach; ?>
    </div>

    <section id="cbt2JadwalNoMatch" class="hidden bg-white border border-slate-200 rounded-xl p-5 text-center space-y-2.5">
      <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-sky-500 to-teal-500 text-white flex items-center justify-center mx-auto shadow-sm">
        <i data-lucide="calendar" class="w-5 h-5"></i>
      </div>
      <h3 class="font-display text-sm font-bold text-slate-900">Tidak Ada Jadwal yang Cocok dengan Filter</h3>
      <p class="text-xs text-slate-500 max-w-md mx-auto">Ubah kata kunci pencarian atau reset filter untuk melihat jadwal lainnya.</p>
    </section>
  <?php endif; ?>

  <?php if ($cbt2IsStaff): ?>
    <!-- Modal Tambah / Edit Jadwal -->
    <div id="cbt2JadwalModal" class="<?= $editingJadwal !== null ? 'flex' : 'hidden' ?> fixed inset-0 bg-slate-900/55 backdrop-blur-xs z-50 items-center justify-center p-4">
      <div class="bg-white rounded-2xl border border-slate-200 max-w-lg w-full overflow-hidden shadow-xl cbt2-fade-up">
        <div class="px-6 py-4 bg-gradient-to-r from-indigo-600 via-sky-600 to-teal-500 text-white flex items-center justify-between">
          <div class="flex items-center gap-2">
            <i data-lucide="calendar" class="w-4 h-4"></i>
            <h3 class="font-display text-base font-bold" id="cbt2JadwalModalTitle">
              <?= $editingJadwal !== null ? 'Edit Jadwal Ujian CBT' : 'Tambah Jadwal Ujian CBT' ?>
            </h3>
          </div>
          <button type="button" onclick="cbt2CloseJadwalModal()" class="p-1.5 rounded-lg bg-white/15 hover:bg-white/25 text-white cursor-pointer">
            <i data-lucide="x" class="w-4 h-4"></i>
          </button>
        </div>
        <form method="post" action="index.php?menu=ujian-cbt-2-cbtjadwal" class="p-4 space-y-4">
          <input type="hidden" name="cbt2_action" value="save_jadwal">
          <input type="hidden" name="id_jadwal" id="cbt2JadwalIdInput" value="<?= (int)($editingJadwal['id_jadwal'] ?? 0) ?>">

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
              <label class="block text-xs font-semibold text-slate-700 mb-1">Bank Soal</label>
              <select name="id_bank" id="cbt2JadwalBankInput" required class="w-full px-3 py-2 text-xs border border-slate-300 rounded-xl focus:border-teal-500 outline-none">
                <?php foreach (($cbt2Db['cbt_bank_soal'] ?? []) as $bk):
                  $bid = (int)($bk['id_bank'] ?? 0);
                ?>
                  <option value="<?= $bid ?>"<?= (int)($editingJadwal['id_bank'] ?? 0) === $bid ? ' selected' : '' ?>>
                    <?= e((string)($bk['bank_kode'] ?? '-') . ' - ' . (string)($bk['bank_nama'] ?? '')) ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
            <div>
              <label class="block text-xs font-semibold text-slate-700 mb-1">Jenis Ujian</label>
              <select name="id_jenis" id="cbt2JadwalJenisInput" class="w-full px-3 py-2 text-xs border border-slate-300 rounded-xl focus:border-teal-500 outline-none">
                <?php foreach (($cbt2Db['cbt_jenis'] ?? []) as $jn):
                  $jidOpt = (int)($jn['id_jenis'] ?? 0);
                ?>
                  <option value="<?= $jidOpt ?>"<?= (int)($editingJadwal['id_jenis'] ?? 3) === $jidOpt ? ' selected' : '' ?>>
                    <?= e((string)($jn['kode_jenis'] ?? '') . ' - ' . (string)($jn['nama_jenis'] ?? '')) ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
            <div>
              <label class="block text-xs font-semibold text-slate-700 mb-1">Tgl Mulai</label>
              <input type="date" name="tgl_mulai" id="cbt2JadwalMulaiInput" required value="<?= e(substr((string)($editingJadwal['tgl_mulai'] ?? $today), 0, 10)) ?>"
                     class="w-full px-2.5 py-2 text-xs border border-slate-300 rounded-xl focus:border-teal-500 outline-none">
            </div>
            <div>
              <label class="block text-xs font-semibold text-slate-700 mb-1">Tgl Selesai</label>
              <input type="date" name="tgl_selesai" id="cbt2JadwalSelesaiInput" required value="<?= e(substr((string)($editingJadwal['tgl_selesai'] ?? $defaultEndDate), 0, 10)) ?>"
                     class="w-full px-2.5 py-2 text-xs border border-slate-300 rounded-xl focus:border-teal-500 outline-none">
            </div>
            <div>
              <label class="block text-xs font-semibold text-slate-700 mb-1">Durasi (menit)</label>
              <input type="number" name="durasi_ujian" id="cbt2JadwalDurasiInput" min="10" max="360" required value="<?= (int)($editingJadwal['durasi_ujian'] ?? 90) ?>"
                     class="w-full px-2.5 py-2 text-xs border border-slate-300 rounded-xl focus:border-teal-500 outline-none">
            </div>
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 text-xs pt-1 bg-slate-50 p-3.5 rounded-xl border border-slate-200/80">
            <?php
              $flagFields = [
                  ['status', 'Aktifkan Jadwal (Tampil di Siswa)', 1],
                  ['token', 'Wajib Token', 1],
                  ['acak_soal', 'Acak Urutan Soal', 1],
                  ['acak_opsi', 'Acak Opsi Jawaban', 1],
                  ['hasil_tampil', 'Tampilkan Nilai ke Siswa', 1],
                  ['ulang', 'Izinkan Ujian Ulang', 0],
                  ['reset_login', 'Deteksi Pindah Tab / Split-Screen', 1],
              ];
              foreach ($flagFields as [$fk, $flbl, $fdef]):
                $checked = (int)($editingJadwal[$fk] ?? $fdef) === 1;
            ?>
              <label class="flex items-center gap-2 cursor-pointer text-slate-700">
                <input type="checkbox" name="<?= e($fk) ?>" id="cbt2JadwalFlag_<?= e($fk) ?>" value="1"<?= $checked ? ' checked' : '' ?>>
                <span><?= e($flbl) ?></span>
              </label>
            <?php endforeach; ?>
          </div>

          <div class="flex justify-end gap-2 pt-3 border-t border-slate-200">
            <button type="button" onclick="cbt2CloseJadwalModal()" class="px-4 py-2 text-xs font-medium border border-slate-200 hover:bg-slate-50 rounded-xl cursor-pointer">Batal</button>
            <button type="submit" class="px-4 py-2 text-xs font-bold bg-gradient-to-r from-teal-600 to-cyan-600 hover:from-teal-700 hover:to-cyan-700 text-white rounded-xl shadow-xs cursor-pointer">Simpan Jadwal</button>
          </div>
        </form>
      </div>
    </div>
  <?php endif; ?>
</div>

<script>
  function cbt2ShowDeleteConfirm(btn) {
    var parent = btn.parentElement;
    if (!parent) return;
    btn.classList.add('hidden');
    var form = parent.querySelector('.cbt2-del-confirm');
    if (form) {
      form.classList.remove('hidden');
      form.classList.add('inline-flex');
    }
  }
  function cbt2CancelDeleteConfirm(btn) {
    var form = btn.closest('.cbt2-del-confirm');
    if (!form || !form.parentElement) return;
    form.classList.add('hidden');
    form.classList.remove('inline-flex');
    var trigger = form.parentElement.querySelector('.cbt2-del-trigger');
    if (trigger) trigger.classList.remove('hidden');
  }
  (function () {
    var searchInput = document.getElementById('cbt2JadwalSearchInput');
    var searchClear = document.getElementById('cbt2JadwalSearchClear');
    var phaseFilter = document.getElementById('cbt2JadwalPhaseFilter');
    var jenisFilter = document.getElementById('cbt2JadwalJenisFilter');
    var resetBtn = document.getElementById('cbt2JadwalFilterReset');
    var cards = document.querySelectorAll('.cbt2-jadwal-card');
    var countEl = document.getElementById('cbt2JadwalVisibleCount');
    var noMatchEl = document.getElementById('cbt2JadwalNoMatch');

    function applyJadwalFilters() {
      var q = searchInput ? searchInput.value.trim().toLowerCase() : '';
      var ph = phaseFilter ? phaseFilter.value : 'all';
      var jn = jenisFilter ? jenisFilter.value : 'all';
      var hasFilter = (q !== '' || ph !== 'all' || jn !== 'all');
      if (searchClear) searchClear.classList.toggle('hidden', q === '');
      if (resetBtn) resetBtn.classList.toggle('hidden', !hasFilter);

      var visible = 0;
      cards.forEach(function (card) {
        var cSearch = card.getAttribute('data-search') || '';
        var cPhase = card.getAttribute('data-phase') || '';
        var cJenis = card.getAttribute('data-jenis') || '';
        var ok = (!q || cSearch.indexOf(q) !== -1)
          && (ph === 'all' || cPhase === ph)
          && (jn === 'all' || cJenis === jn);
        card.classList.toggle('hidden', !ok);
        if (ok) visible++;
      });
      if (countEl) countEl.textContent = String(visible);
      if (noMatchEl) noMatchEl.classList.toggle('hidden', visible > 0 || cards.length === 0);
    }

    [searchInput, phaseFilter, jenisFilter].forEach(function (el) {
      if (el) el.addEventListener(el.tagName === 'INPUT' ? 'input' : 'change', applyJadwalFilters);
    });
    if (searchClear) {
      searchClear.addEventListener('click', function () {
        if (searchInput) searchInput.value = '';
        applyJadwalFilters();
      });
    }
    if (resetBtn) {
      resetBtn.addEventListener('click', function () {
        if (searchInput) searchInput.value = '';
        if (phaseFilter) phaseFilter.value = 'all';
        if (jenisFilter) jenisFilter.value = 'all';
        applyJadwalFilters();
      });
    }

    var flags = ['status', 'token', 'acak_soal', 'acak_opsi', 'hasil_tampil', 'ulang', 'reset_login'];
    window.cbt2OpenJadwalCreate = function () {
      var modal = document.getElementById('cbt2JadwalModal');
      if (!modal) return;
      document.getElementById('cbt2JadwalModalTitle').textContent = 'Tambah Jadwal Ujian CBT';
      document.getElementById('cbt2JadwalIdInput').value = '0';
      document.getElementById('cbt2JadwalMulaiInput').value = <?= json_encode($today) ?>;
      document.getElementById('cbt2JadwalSelesaiInput').value = <?= json_encode($defaultEndDate) ?>;
      document.getElementById('cbt2JadwalDurasiInput').value = '90';
      var defs = { status: true, token: true, acak_soal: true, acak_opsi: true, hasil_tampil: true, ulang: false, reset_login: true };
      flags.forEach(function (fk) {
        var el = document.getElementById('cbt2JadwalFlag_' + fk);
        if (el) el.checked = !!defs[fk];
      });
      modal.classList.remove('hidden');
      modal.classList.add('flex');
    };

    window.cbt2OpenJadwalEdit = function (btn) {
      var raw = btn.getAttribute('data-jadwal');
      if (!raw) return;
      var data = JSON.parse(raw);
      var modal = document.getElementById('cbt2JadwalModal');
      if (!modal) return;
      document.getElementById('cbt2JadwalModalTitle').textContent = 'Edit Jadwal Ujian CBT';
      document.getElementById('cbt2JadwalIdInput').value = String(data.id_jadwal || 0);
      document.getElementById('cbt2JadwalBankInput').value = String(data.id_bank || '');
      document.getElementById('cbt2JadwalJenisInput').value = String(data.id_jenis || '');
      document.getElementById('cbt2JadwalMulaiInput').value = data.tgl_mulai || <?= json_encode($today) ?>;
      document.getElementById('cbt2JadwalSelesaiInput').value = data.tgl_selesai || <?= json_encode($defaultEndDate) ?>;
      document.getElementById('cbt2JadwalDurasiInput').value = String(data.durasi_ujian || 90);
      flags.forEach(function (fk) {
        var el = document.getElementById('cbt2JadwalFlag_' + fk);
        if (el) el.checked = Number(data[fk] ?? 0) === 1;
      });
      modal.classList.remove('hidden');
      modal.classList.add('flex');
    };

    window.cbt2CloseJadwalModal = function () {
      var modal = document.getElementById('cbt2JadwalModal');
      if (!modal) return;
      modal.classList.add('hidden');
      modal.classList.remove('flex');
    };

    var openBtn = document.getElementById('cbt2OpenCreateJadwalBtn');
    if (openBtn) openBtn.addEventListener('click', window.cbt2OpenJadwalCreate);

    function tickClock() {
      var timeEl = document.getElementById('cbt2-live-clock-time');
      var dateEl = document.getElementById('cbt2-live-clock-date');
      if (!timeEl && !dateEl) return;
      var now = new Date();
      if (timeEl) {
        timeEl.textContent = now.toLocaleTimeString('id-ID', {
          hour: '2-digit',
          minute: '2-digit',
          second: '2-digit',
        });
      }
      if (dateEl) {
        dateEl.textContent = now.toLocaleDateString('id-ID', {
          weekday: 'long',
          day: 'numeric',
          month: 'long',
          year: 'numeric',
        });
      }
    }
    tickClock();
    setInterval(tickClock, 1000);
  })();
</script>
