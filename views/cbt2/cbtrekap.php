<?php
declare(strict_types=1);

/**
 * Modul: Rekap Nilai Ujian CBT 2
 * File: views/cbt2/cbtrekap.php
 */

if (!is_array($cbt2Db['cbt_rekap'] ?? null)) {
    $cbt2Db['cbt_rekap'] = [];
}
if (!is_array($cbt2Db['cbt_rekap_nilai'] ?? null)) {
    $cbt2Db['cbt_rekap_nilai'] = [];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $cbt2IsStaff) {
    $action = (string)($_POST['cbt2_action'] ?? '');
    if ($action === 'buat_rekap') {
        $idJadwal = (int)($_POST['id_jadwal'] ?? 0);
        $jadwal = null;
        foreach (($cbt2Db['cbt_jadwal'] ?? []) as $j) {
            if ((int)($j['id_jadwal'] ?? 0) === $idJadwal) {
                $jadwal = $j;
                break;
            }
        }
        $bank = $jadwal !== null ? ($cbt2BankMap[(string)($jadwal['id_bank'] ?? '')] ?? null) : null;
        if ($jadwal !== null && is_array($bank)) {
            $tpId = (int)($jadwal['id_tp'] ?? ($cbt2ActiveTp['id_tp'] ?? 3));
            $smtId = (int)($jadwal['id_smt'] ?? ($cbt2ActiveSmt['id_smt'] ?? 1));
            $tpStr = (string)($cbt2ActiveTp['tahun'] ?? '2026/2027');
            foreach (($cbt2Db['master_tp'] ?? []) as $tRow) {
                if ((int)($tRow['id_tp'] ?? 0) === $tpId) {
                    $tpStr = (string)($tRow['tahun'] ?? $tpStr);
                    break;
                }
            }
            $smtStr = (string)($cbt2ActiveSmt['smt'] ?? 'Ganjil');
            foreach (($cbt2Db['master_smt'] ?? []) as $sRow) {
                if ((int)($sRow['id_smt'] ?? 0) === $smtId) {
                    $smtStr = (string)($sRow['smt'] ?? $smtStr);
                    break;
                }
            }
            $jenis = $cbt2JenisMap[(string)($jadwal['id_jenis'] ?? '')] ?? [];
            $mapel = $cbt2MapelMap[(string)($bank['bank_mapel_id'] ?? '')] ?? [];
            $guru = $cbt2GuruMap[(string)($bank['bank_guru_id'] ?? '')] ?? [];
            $kelasIds = cbt2ExtractBankKelasIds($bank);
            $kelasNames = cbt2FormatKelasNames($kelasIds, $cbt2KelasMap);

            $replacedRekap = array_values(array_filter(
                $cbt2Db['cbt_rekap'] ?? [],
                static fn($r): bool => (int)($r['id_jadwal'] ?? 0) === $idJadwal
            ));
            $replacedRekapNilai = array_values(array_filter(
                $cbt2Db['cbt_rekap_nilai'] ?? [],
                static fn($rn): bool => (int)($rn['id_jadwal'] ?? 0) === $idJadwal
            ));
            if ((count($replacedRekap) > 0 || count($replacedRekapNilai) > 0) && function_exists('cbt2ArchiveDeleted')) {
                $bkLbl = (string)($bank['bank_kode'] ?? ('Jadwal #' . $idJadwal));
                cbt2ArchiveDeleted(
                    'CBT 2 - Rekap Nilai (Diganti)',
                    'Perbarui Rekap ' . $bkLbl,
                    count($replacedRekap) . ' rekap & ' . count($replacedRekapNilai) . ' nilai lama disimpan',
                    ['cbt_rekap' => $replacedRekap, 'cbt_rekap_nilai' => $replacedRekapNilai],
                    (string)($cbt2Role ?? 'admin')
                );
            }

            $cbt2Db['cbt_rekap'] = array_values(array_filter(
                $cbt2Db['cbt_rekap'],
                static fn($r): bool => (int)($r['id_jadwal'] ?? 0) !== $idJadwal
            ));
            $cbt2Db['cbt_rekap'][] = [
                'id_rekap' => cbt2NextId($cbt2Db['cbt_rekap'], 'id_rekap'),
                'id_tp' => $tpId,
                'tp' => $tpStr,
                'id_smt' => $smtId,
                'smt' => $smtStr,
                'id_jadwal' => $idJadwal,
                'id_jenis' => (int)($jadwal['id_jenis'] ?? 0),
                'kode_jenis' => (string)($jenis['kode_jenis'] ?? 'PAS'),
                'id_bank' => (int)($bank['id_bank'] ?? 0),
                'bank_kelas' => array_map('intval', $kelasIds),
                'bank_kode' => (string)($bank['bank_kode'] ?? ''),
                'bank_level' => (int)($bank['bank_level'] ?? 7),
                'id_mapel' => (int)($bank['bank_mapel_id'] ?? 0),
                'nama_mapel' => (string)($mapel['nama_mapel'] ?? ''),
                'kode' => (string)($mapel['kode'] ?? ''),
                'tgl_mulai' => (string)($jadwal['tgl_mulai'] ?? ''),
                'tgl_selesai' => (string)($jadwal['tgl_selesai'] ?? ''),
                'tampil_pg' => (int)($bank['tampil_pg'] ?? 0),
                'tampil_esai' => (int)($bank['tampil_esai'] ?? 0),
                'bobot_pg' => (int)($bank['bobot_pg'] ?? 0),
                'bobot_esai' => (int)($bank['bobot_esai'] ?? 0),
                'id_guru' => (int)($bank['bank_guru_id'] ?? 0),
                'nama_guru' => (string)($guru['nama_guru'] ?? ''),
                'nama_kelas' => $kelasNames,
            ];

            $cbt2Db['cbt_rekap_nilai'] = array_values(array_filter(
                $cbt2Db['cbt_rekap_nilai'],
                static fn($rn): bool => (int)($rn['id_jadwal'] ?? 0) !== $idJadwal
            ));
            $ksBySiswa = [];
            foreach (($cbt2Db['kelas_siswa'] ?? []) as $ks) {
                if ((int)($ks['id_tp'] ?? $tpId) === $tpId) {
                    $ksBySiswa[(int)($ks['id_siswa'] ?? 0)] = (int)($ks['id_kelas'] ?? 0);
                }
            }
            $durBySiswa = [];
            foreach (($cbt2Db['cbt_durasi_siswa'] ?? []) as $d) {
                if ((int)($d['id_jadwal'] ?? 0) === $idJadwal) {
                    $durBySiswa[(int)($d['id_siswa'] ?? 0)] = $d;
                }
            }
            $nopBySiswa = [];
            foreach (($cbt2Db['cbt_nomor_peserta'] ?? []) as $np) {
                if ((int)($np['id_tp'] ?? $tpId) === $tpId) {
                    $nopBySiswa[(int)($np['id_siswa'] ?? 0)] = (string)($np['nomor_peserta'] ?? '-');
                }
            }

            $nowStr = date('Y-m-d H:i:s');
            foreach (($cbt2Db['cbt_nilai'] ?? []) as $n) {
                if ((int)($n['id_jadwal'] ?? 0) !== $idJadwal) {
                    continue;
                }
                $sid = (int)($n['id_siswa'] ?? 0);
                $siswa = $cbt2SiswaMap[(string)$sid] ?? [];
                $kid = $ksBySiswa[$sid] ?? 0;
                $kName = (string)($cbt2KelasMap[(string)$kid]['nama_kelas'] ?? '-');
                $dur = $durBySiswa[$sid] ?? [];
                $total = cbt2TotalScore($n);
                $cbt2Db['cbt_rekap_nilai'][] = [
                    'id_rekap_nilai' => cbt2NextId($cbt2Db['cbt_rekap_nilai'], 'id_rekap_nilai'),
                    'id_jadwal' => $idJadwal,
                    'id_tp' => $tpId,
                    'tp' => $tpStr,
                    'id_smt' => $smtId,
                    'smt' => $smtStr,
                    'id_jenis' => (int)($jadwal['id_jenis'] ?? 0),
                    'kode_jenis' => (string)($jenis['kode_jenis'] ?? 'PAS'),
                    'id_bank' => (int)($bank['id_bank'] ?? 0),
                    'id_mapel' => (int)($bank['bank_mapel_id'] ?? 0),
                    'id_siswa' => $sid,
                    'id_kelas' => $kid,
                    'kelas' => $kName,
                    'mulai' => (string)($dur['mulai'] ?? ''),
                    'selesai' => (string)($dur['selesai'] ?? ''),
                    'durasi' => (string)($dur['lama_ujian'] ?? '00:00:00'),
                    'bobot_pg' => (int)($bank['bobot_pg'] ?? 0),
                    'nilai_pg' => (string)($n['pg_nilai'] ?? '0'),
                    'bobot_esai' => (int)($bank['bobot_esai'] ?? 0),
                    'nilai_esai' => (string)($n['essai_nilai'] ?? '0'),
                    'kompleks_nilai' => (string)($n['kompleks_nilai'] ?? '0'),
                    'jodohkan_nilai' => (string)($n['jodohkan_nilai'] ?? '0'),
                    'isian_nilai' => (string)($n['isian_nilai'] ?? '0'),
                    'total_nilai' => number_format($total, 2, '.', ''),
                    'id_guru' => (int)($bank['bank_guru_id'] ?? 0),
                    'nama_siswa' => (string)($siswa['nama'] ?? ('Siswa #' . $sid)),
                    'no_peserta' => $nopBySiswa[$sid] ?? '-',
                    'time_create' => $nowStr,
                ];
            }

            foreach ($cbt2Db['cbt_jadwal'] as &$jw) {
                if ((int)($jw['id_jadwal'] ?? 0) === $idJadwal) {
                    $jw['rekap'] = 1;
                    break;
                }
            }
            unset($jw);
            cbt2SaveDb($cbt2Db);
            $cbt2FlashMsg = 'Nilai ujian berhasil direkap ke arsip.';
        } else {
            $cbt2FlashMsg = 'Jadwal ujian atau bank soal tidak ditemukan.';
            $cbt2FlashType = 'error';
        }
    } elseif ($action === 'delete_rekap') {
        $idJadwal = (int)($_POST['id_jadwal'] ?? 0);
        $removedRekap = array_values(array_filter(
            $cbt2Db['cbt_rekap'] ?? [],
            static fn($r): bool => (int)($r['id_jadwal'] ?? 0) === $idJadwal
        ));
        $removedRekapNilai = array_values(array_filter(
            $cbt2Db['cbt_rekap_nilai'] ?? [],
            static fn($rn): bool => (int)($rn['id_jadwal'] ?? 0) === $idJadwal
        ));
        if ((count($removedRekap) > 0 || count($removedRekapNilai) > 0) && function_exists('cbt2ArchiveDeleted')) {
            $bkTitle = (string)($removedRekap[0]['bank_kode'] ?? ('Jadwal #' . $idJadwal));
            cbt2ArchiveDeleted(
                'CBT 2 - Rekap Nilai',
                'Rekap ' . $bkTitle,
                count($removedRekap) . ' rekap & ' . count($removedRekapNilai) . ' nilai siswa',
                ['cbt_rekap' => $removedRekap, 'cbt_rekap_nilai' => $removedRekapNilai],
                (string)($cbt2Role ?? 'admin')
            );
        }
        $cbt2Db['cbt_rekap'] = array_values(array_filter(
            $cbt2Db['cbt_rekap'],
            static fn($r): bool => (int)($r['id_jadwal'] ?? 0) !== $idJadwal
        ));
        $cbt2Db['cbt_rekap_nilai'] = array_values(array_filter(
            $cbt2Db['cbt_rekap_nilai'],
            static fn($rn): bool => (int)($rn['id_jadwal'] ?? 0) !== $idJadwal
        ));
        cbt2SaveDb($cbt2Db);
        $cbt2FlashMsg = 'Arsip rekap nilai berhasil dipindahkan ke Arsip Data Terhapus.';
    }
}

$lkFilter = cbt2BuildLevelKelasFilter($cbt2Db, $cbt2ActiveTp);
$selectedKelasId = $lkFilter['selectedKelasId'];
$selectedKelasName = $lkFilter['selectedKelasName'];
$studentSet = $lkFilter['studentSet'];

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

$rekapNilaiList = array_values($cbt2Db['cbt_rekap_nilai'] ?? []);
$rekapList = array_values(array_filter($cbt2Db['cbt_rekap'] ?? [], static function (array $rk) use ($selectedKelasId, $studentSet, $rekapNilaiList, $cbt2BankMap): bool {
    if ($selectedKelasId === '') {
        return true;
    }
    $rkKelas = $rk['bank_kelas'] ?? [];
    if (is_string($rkKelas)) {
        $decoded = json_decode($rkKelas, true);
        $rkKelas = is_array($decoded) ? $decoded : [];
    }
    if (is_array($rkKelas) && in_array($selectedKelasId, array_map('strval', $rkKelas), true)) {
        return true;
    }
    $bank = $cbt2BankMap[(string)($rk['id_bank'] ?? '')] ?? [];
    if (count($bank) > 0 && in_array($selectedKelasId, cbt2ExtractBankKelasIds($bank), true)) {
        return true;
    }
    $jadwalId = (string)($rk['id_jadwal'] ?? '');
    foreach ($rekapNilaiList as $rn) {
        if ((string)($rn['id_jadwal'] ?? '') === $jadwalId && ((string)($rn['id_kelas'] ?? '') === $selectedKelasId || isset($studentSet[(string)($rn['id_siswa'] ?? '')]))) {
            return true;
        }
    }
    return false;
}));
$nilaiList = array_values(array_filter($cbt2Db['cbt_nilai'] ?? [], static function (array $n) use ($selectedKelasId, $studentSet): bool {
    if ($selectedKelasId === '') {
        return true;
    }
    return isset($studentSet[(string)($n['id_siswa'] ?? '')]);
}));
$detailJadwalId = (int)($_GET['detail_jadwal'] ?? 0);
$filteredRekapNilai = array_values(array_filter($rekapNilaiList, static function (array $rn) use ($selectedKelasId, $studentSet, $detailJadwalId): bool {
    if ($detailJadwalId > 0 && (int)($rn['id_jadwal'] ?? 0) !== $detailJadwalId) {
        return false;
    }
    if ($selectedKelasId !== '' && (string)($rn['id_kelas'] ?? '') !== $selectedKelasId && !isset($studentSet[(string)($rn['id_siswa'] ?? '')])) {
        return false;
    }
    return true;
}));

$heroStatsHtml = '<div class="grid grid-cols-2 gap-2">'
    . '<div class="rounded-xl bg-white/15 border border-white/25 px-3 py-1.5 text-center min-w-[78px]">'
    . '<div class="text-base font-extrabold tabular-nums">' . count($rekapList) . '</div>'
    . '<div class="text-[10px] text-amber-100">Arsip Rekap</div></div>'
    . '<div class="rounded-xl bg-white/15 border border-white/25 px-3 py-1.5 text-center min-w-[78px]">'
    . '<div class="text-base font-extrabold tabular-nums">' . count($nilaiList) . '</div>'
    . '<div class="text-[10px] text-amber-100">Nilai Kelas</div></div>'
    . '</div>';

$jadwalSelectOptions = '';
foreach ($validJadwals as $vj) {
    $jid = (int)($vj['jadwal']['id_jadwal'] ?? 0);
    $sel = $jid === $filterJadwal ? ' selected' : '';
    $jadwalSelectOptions .= '<option value="' . $jid . '"' . $sel . '>' . e($vj['label']) . '</option>';
}
$baseUrl = 'index.php?menu=ujian-cbt-2-cbtrekap&tingkat=' . urlencode((string)($lkFilter['selectedLevel'] ?? '')) . '&kelas=' . urlencode($selectedKelasId);
?>
<div class="space-y-3">
  <?= cbt2RenderHero(
      'Rekap Nilai Ujian CBT 2',
      'Arsipkan nilai jadwal ujian yang selesai ke tabel rekapitulasi permanen.',
      'Pelaksanaan Ujian · Arsip Penilaian',
      'from-amber-600 via-rose-600 to-purple-700',
      $heroStatsHtml,
      'trophy'
  ) ?>
  <?= cbt2RenderFlash($cbt2FlashMsg, $cbt2FlashType) ?>

  <section class="bg-white border border-rose-200/80 rounded-xl overflow-hidden shadow-xs cbt2-fade-up cbt2-stagger-1">
    <div class="h-1 w-full bg-gradient-to-r from-amber-500 via-rose-500 to-purple-600"></div>
    <div class="p-3 sm:p-3.5 space-y-3">
      <div class="flex flex-wrap items-center justify-between gap-2.5">
        <div class="flex flex-wrap items-center gap-2">
          <?= cbt2RenderLevelKelasFilterBar($lkFilter, 'ujian-cbt-2-cbtrekap') ?>
        </div>
        <?php if ($cbt2IsStaff): ?>
          <form method="post" class="flex flex-wrap items-center gap-2">
            <input type="hidden" name="cbt2_action" value="buat_rekap">
            <select name="id_jadwal" required class="px-3 py-1.5 text-xs font-semibold bg-slate-50 border border-slate-300 rounded-lg text-slate-800">
              <?php if ($jadwalSelectOptions === ''): ?>
                <option value="">-- Belum ada jadwal ujian --</option>
              <?php else: ?>
                <?= $jadwalSelectOptions ?>
              <?php endif; ?>
            </select>
            <button type="submit" <?= $firstJadwalId === 0 ? 'disabled' : '' ?> class="px-3.5 py-1.5 bg-gradient-to-r from-amber-600 to-rose-600 hover:from-amber-700 hover:to-rose-700 text-white text-xs font-semibold rounded-lg inline-flex items-center gap-1.5 cursor-pointer shadow-xs disabled:opacity-50 disabled:cursor-not-allowed">
              <i data-lucide="check-circle-2" class="w-3.5 h-3.5"></i>
              <span>Rekap Nilai Sekarang</span>
            </button>
          </form>
        <?php endif; ?>
      </div>

      <?php if (count($rekapList) === 0): ?>
        <div class="py-8 text-center text-xs text-slate-500 border border-dashed border-amber-300 bg-amber-50/40 rounded-xl">
          <i data-lucide="file-text" class="w-6 h-6 text-amber-500 mx-auto mb-1.5"></i>
          Belum ada rekap nilai untuk kelas <?= e($selectedKelasName) ?>. Klik "Rekap Nilai Sekarang" di atas.
        </div>
      <?php else: ?>
        <div class="overflow-x-auto">
          <table class="w-full text-xs">
            <thead>
              <tr class="border-b border-slate-200 text-slate-500 text-left">
                <th class="py-2 pr-3 font-semibold">Kode</th>
                <th class="py-2 pr-3 font-semibold">Mata Pelajaran</th>
                <th class="py-2 pr-3 font-semibold">Jenis / Periode</th>
                <th class="py-2 pr-3 font-semibold">Kelas</th>
                <th class="py-2 pr-3 font-semibold text-right">Peserta</th>
                <th class="py-2 font-semibold text-right">Aksi</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
              <?php foreach ($rekapList as $rk):
                $rkJid = (int)($rk['id_jadwal'] ?? 0);
                $pesertaCount = 0;
                foreach ($rekapNilaiList as $rnItem) {
                    if ((int)($rnItem['id_jadwal'] ?? 0) === $rkJid && ($selectedKelasId === '' || (string)($rnItem['id_kelas'] ?? '') === $selectedKelasId || isset($studentSet[(string)($rnItem['id_siswa'] ?? '')]))) {
                        $pesertaCount++;
                    }
                }
              ?>
                <tr class="hover:bg-amber-50/30 transition-colors">
                  <td class="py-2 pr-3 font-mono font-bold text-rose-700"><?= e((string)($rk['kode_bank'] ?? ($rk['bank_kode'] ?? '-'))) ?></td>
                  <td class="py-2 pr-3 text-slate-900 font-semibold"><?= e((string)($rk['nama_mapel'] ?? '-')) ?></td>
                  <td class="py-2 pr-3 text-slate-600 tabular-nums"><?= e((string)($rk['kode_jenis'] ?? '-')) ?> · <?= e((string)($rk['tp'] ?? '-')) ?> (<?= e((string)($rk['smt'] ?? '-')) ?>)</td>
                  <td class="py-2 pr-3 text-slate-700"><?= e($selectedKelasName !== '-' ? $selectedKelasName : (string)($rk['nama_kelas'] ?? '-')) ?></td>
                  <td class="py-2 pr-3 text-right font-mono font-bold text-indigo-700 tabular-nums"><?= $pesertaCount ?> siswa</td>
                  <td class="py-2 text-right whitespace-nowrap space-x-1">
                    <a href="<?= e($baseUrl . '&detail_jadwal=' . $rkJid) ?>" class="px-2.5 py-1 rounded-lg border border-indigo-200 text-indigo-700 hover:bg-indigo-50 text-[11px] font-semibold">Detail</a>
                    <?php if ($cbt2IsStaff): ?>
                      <button type="button" class="cbt2-rk-del-trigger px-2.5 py-1 rounded-lg border border-rose-200 text-rose-600 hover:bg-rose-50 text-[11px] font-semibold cursor-pointer" data-target="del-rk-<?= $rkJid ?>">Hapus</button>
                      <span id="del-rk-<?= $rkJid ?>" class="hidden items-center gap-1">
                        <form method="post" class="inline">
                          <input type="hidden" name="cbt2_action" value="delete_rekap">
                          <input type="hidden" name="id_jadwal" value="<?= $rkJid ?>">
                          <button type="submit" class="px-2 py-1 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-[11px] font-semibold cursor-pointer">Ya, Hapus</button>
                        </form>
                        <button type="button" class="cbt2-rk-del-cancel px-2 py-1 rounded-lg text-slate-600 hover:bg-slate-100 text-[11px] font-medium cursor-pointer" data-target="del-rk-<?= $rkJid ?>">Batal</button>
                      </span>
                    <?php endif; ?>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>

      <?php if (count($filteredRekapNilai) > 0): ?>
        <div class="pt-3 border-t border-slate-200 space-y-2">
          <div class="flex items-center justify-between">
            <h4 class="text-xs font-bold text-slate-900">Detail Nilai Peserta Dalam Rekap (<?= count($filteredRekapNilai) ?>)</h4>
            <?php if ($detailJadwalId > 0): ?>
              <a href="<?= e($baseUrl) ?>" class="text-xs text-indigo-600 font-semibold">Tampilkan Semua</a>
            <?php endif; ?>
          </div>
          <div class="overflow-x-auto">
            <table class="w-full text-xs">
              <thead>
                <tr class="border-b border-slate-200 text-slate-500 text-left">
                  <th class="py-1.5 pr-3 font-semibold">No Peserta</th>
                  <th class="py-1.5 pr-3 font-semibold">Nama Siswa</th>
                  <th class="py-1.5 pr-3 font-semibold">Kelas</th>
                  <th class="py-1.5 pr-3 font-semibold text-center">PG</th>
                  <th class="py-1.5 pr-3 font-semibold text-center">Esai</th>
                  <th class="py-1.5 text-right font-semibold">Total Nilai</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-slate-100">
                <?php foreach (array_slice($filteredRekapNilai, 0, 150) as $rn): ?>
                  <tr>
                    <td class="py-1.5 pr-3 font-mono text-indigo-700"><?= e((string)($rn['no_peserta'] ?? '-')) ?></td>
                    <td class="py-1.5 pr-3 font-semibold text-slate-900"><?= e((string)($rn['nama_siswa'] ?? '-')) ?></td>
                    <td class="py-1.5 pr-3 text-slate-600"><?= e((string)($rn['kelas'] ?? '-')) ?></td>
                    <td class="py-1.5 pr-3 text-center tabular-nums"><?= number_format((float)($rn['nilai_pg'] ?? 0), 1) ?></td>
                    <td class="py-1.5 pr-3 text-center tabular-nums"><?= number_format((float)($rn['nilai_esai'] ?? 0), 1) ?></td>
                    <td class="py-1.5 text-right font-bold text-emerald-700 tabular-nums"><?= number_format((float)($rn['total_nilai'] ?? 0), 2) ?></td>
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

<script>
(function () {
  document.querySelectorAll('.cbt2-rk-del-trigger').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var box = document.getElementById(btn.getAttribute('data-target') || '');
      if (box) {
        btn.classList.add('hidden');
        box.classList.remove('hidden');
        box.classList.add('inline-flex');
      }
    });
  });

  document.querySelectorAll('.cbt2-rk-del-cancel').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var id = btn.getAttribute('data-target') || '';
      var box = document.getElementById(id);
      var trig = document.querySelector('.cbt2-rk-del-trigger[data-target="' + id + '"]');
      if (box) {
        box.classList.add('hidden');
        box.classList.remove('inline-flex');
      }
      if (trig) trig.classList.remove('hidden');
    });
  });
})();
</script>
