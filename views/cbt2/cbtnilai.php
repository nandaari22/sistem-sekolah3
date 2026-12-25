<?php
declare(strict_types=1);

/**
 * Modul: Hasil & Koreksi Ujian CBT 2
 * File: views/cbt2/cbtnilai.php
 */

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $cbt2IsStaff) {
    $action = (string)($_POST['cbt2_action'] ?? '');
    if ($action === 'save_koreksi') {
        $idSiswa = (int)($_POST['id_siswa'] ?? 0);
        $idJadwal = (int)($_POST['id_jadwal'] ?? 0);
        $scores = is_array($_POST['skor_esai'] ?? null) ? $_POST['skor_esai'] : [];
        if ($idSiswa > 0 && $idJadwal > 0) {
            foreach ($cbt2Db['cbt_soal_siswa'] as &$ss) {
                $ssId = (string)($ss['id_soal_siswa'] ?? '');
                if ($ssId !== '' && array_key_exists($ssId, $scores) && (int)($ss['id_siswa'] ?? 0) === $idSiswa && (int)($ss['id_jadwal'] ?? 0) === $idJadwal) {
                    $val = max(0.0, (float)$scores[$ssId]);
                    $ss['nilai_koreksi'] = number_format($val, 2, '.', '');
                    $ss['nilai_otomatis'] = 1;
                }
            }
            unset($ss);
            cbt2RecalculateExamScore($cbt2Db, $idSiswa, $idJadwal);
            cbt2SaveDb($cbt2Db);
            $cbt2FlashMsg = 'Koreksi esai disimpan & total nilai diperbarui.';
        }
    } elseif ($action === 'recalc_all') {
        $countRecalc = 0;
        foreach (($cbt2Db['cbt_nilai'] ?? []) as $nRow) {
            cbt2RecalculateExamScore($cbt2Db, (int)($nRow['id_siswa'] ?? 0), (int)($nRow['id_jadwal'] ?? 0));
            $countRecalc++;
        }
        cbt2SaveDb($cbt2Db);
        $cbt2FlashMsg = 'Skor berhasil dihitung ulang untuk ' . $countRecalc . ' hasil ujian.';
    }
}

$lkFilter = cbt2BuildLevelKelasFilter($cbt2Db, $cbt2ActiveTp);
$selectedKelasId = $lkFilter['selectedKelasId'];
$selectedKelasName = $lkFilter['selectedKelasName'];
$studentSet = $lkFilter['studentSet'];

$jadwalMap = cbt2IndexBy($cbt2Db['cbt_jadwal'] ?? [], 'id_jadwal');
$soalMap = cbt2IndexBy($cbt2Db['cbt_soal'] ?? [], 'id_soal');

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

$selectedJadwal = $jadwalMap[(string)$filterJadwal] ?? null;
$selectedBank = $selectedJadwal !== null ? ($cbt2BankMap[(string)($selectedJadwal['id_bank'] ?? '')] ?? []) : [];

$nilaiList = array_values(array_filter($cbt2Db['cbt_nilai'] ?? [], static function (array $n) use ($selectedKelasId, $studentSet, $filterJadwal): bool {
    if ($filterJadwal > 0 && (int)($n['id_jadwal'] ?? 0) !== $filterJadwal) {
        return false;
    }
    if ($selectedKelasId === '') {
        return true;
    }
    return isset($studentSet[(string)($n['id_siswa'] ?? '')]);
}));

$totalHasil = count($nilaiList);
$sumSkor = 0.0;
foreach ($nilaiList as $n) {
    $sumSkor += cbt2TotalScore($n);
}
$avgSkorStr = $totalHasil > 0 ? number_format($sumSkor / $totalHasil, 1) : '-';

$koreksiSiswaId = (int)($_GET['koreksi_siswa'] ?? 0);
$koreksiJadwalId = (int)($_GET['koreksi_jadwal'] ?? 0);
$koreksiItems = [];
if ($koreksiSiswaId > 0 && $koreksiJadwalId > 0) {
    $koreksiItems = array_values(array_filter(
        $cbt2Db['cbt_soal_siswa'] ?? [],
        static fn(array $ss): bool => (int)($ss['id_siswa'] ?? 0) === $koreksiSiswaId
            && (int)($ss['id_jadwal'] ?? 0) === $koreksiJadwalId
            && (int)($ss['jenis_soal'] ?? 0) === 5
    ));
}

$jadwalControlHtml = '';
if (count($validJadwals) > 0) {
    $jadwalControlHtml = '<select name="jadwal" onchange="this.form.submit()" class="px-3 py-1.5 text-xs font-semibold bg-slate-50 border border-slate-300 rounded-lg text-slate-800">'
        . '<option value="0"' . ($filterJadwal === 0 ? ' selected' : '') . '>Semua Jadwal</option>';
    foreach ($validJadwals as $vj) {
        $jid = (int)($vj['jadwal']['id_jadwal'] ?? 0);
        $sel = $jid === $filterJadwal ? ' selected' : '';
        $jadwalControlHtml .= '<option value="' . $jid . '"' . $sel . '>' . e($vj['label']) . '</option>';
    }
    $jadwalControlHtml .= '</select>';
}

$bobotSubtitle = 'Bobot: PG ' . (int)($selectedBank['bobot_pg'] ?? 0) . '%'
    . ' · Kompleks ' . (int)($selectedBank['bobot_kompleks'] ?? 0) . '%'
    . ' · Jodoh ' . (int)($selectedBank['bobot_jodohkan'] ?? 0) . '%'
    . ' · Isian ' . (int)($selectedBank['bobot_isian'] ?? 0) . '%'
    . ' · Esai ' . (int)($selectedBank['bobot_esai'] ?? 0) . '%';

$heroStatsHtml = '<div class="grid grid-cols-2 gap-2">'
    . '<div class="rounded-xl bg-white/15 border border-white/25 px-3 py-1.5 text-center min-w-[78px]">'
    . '<div class="text-base font-extrabold tabular-nums">' . $totalHasil . '</div>'
    . '<div class="text-[10px] text-violet-100">Nilai Masuk</div></div>'
    . '<div class="rounded-xl bg-white/15 border border-white/25 px-3 py-1.5 text-center min-w-[78px]">'
    . '<div class="text-base font-extrabold tabular-nums">' . $avgSkorStr . '</div>'
    . '<div class="text-[10px] text-violet-100">Rata-rata</div></div>'
    . '</div>';

$exportRows = [];
foreach ($nilaiList as $n) {
    $sid = (int)($n['id_siswa'] ?? 0);
    $s = $cbt2SiswaMap[(string)$sid] ?? [];
    $exportRows[] = [
        'NIS' => (string)($s['nis'] ?? '-'),
        'Nama' => (string)($s['nama'] ?? ('Siswa #' . $sid)),
        'Kelas' => $selectedKelasName,
        'PG' => (string)($n['pg_nilai'] ?? '0'),
        'Kompleks' => (string)($n['kompleks_nilai'] ?? '0'),
        'Jodohkan' => (string)($n['jodohkan_nilai'] ?? '0'),
        'Isian' => (string)($n['isian_nilai'] ?? '0'),
        'Esai' => (string)($n['essai_nilai'] ?? '0'),
        'Total' => number_format(cbt2TotalScore($n), 2, '.', ''),
    ];
}
$baseMenuUrl = 'index.php?menu=ujian-cbt-2-cbtnilai&tingkat=' . urlencode((string)($lkFilter['selectedLevel'] ?? '')) . '&kelas=' . urlencode($selectedKelasId) . '&jadwal=' . $filterJadwal;
?>
<div class="space-y-3">
  <?= cbt2RenderHero(
      'Hasil Ujian & Koreksi Jawaban',
      $bobotSubtitle,
      'Pelaksanaan Ujian · Penilaian',
      'from-indigo-700 via-violet-600 to-rose-600',
      $heroStatsHtml,
      'file-text'
  ) ?>
  <?= cbt2RenderFlash($cbt2FlashMsg, $cbt2FlashType) ?>

  <section class="bg-white border border-violet-200/80 rounded-xl overflow-hidden shadow-xs cbt2-fade-up cbt2-stagger-1">
    <div class="h-1 w-full bg-gradient-to-r from-indigo-500 via-violet-500 to-rose-500"></div>
    <div class="p-3 sm:p-3.5 space-y-3">
      <div class="flex flex-wrap items-center justify-between gap-2.5">
        <div class="flex flex-wrap items-center gap-2">
          <?= cbt2RenderLevelKelasFilterBar($lkFilter, 'ujian-cbt-2-cbtnilai', $jadwalControlHtml) ?>
        </div>
        <div class="flex flex-wrap items-center gap-2">
          <?php if ($cbt2IsStaff && $totalHasil > 0): ?>
            <form method="post" class="inline">
              <input type="hidden" name="cbt2_action" value="recalc_all">
              <button type="submit" class="px-3 py-1.5 rounded-lg border border-indigo-200 text-indigo-700 hover:bg-indigo-50 text-xs font-semibold cursor-pointer">Hitung Ulang</button>
            </form>
          <?php endif; ?>
          <button type="button" id="cbt2ExportNilaiCsvBtn" class="px-3 py-1.5 text-xs font-semibold bg-emerald-50 text-emerald-800 border border-emerald-200 hover:bg-emerald-100 rounded-lg inline-flex items-center gap-1.5 cursor-pointer">
            <i data-lucide="download" class="w-3.5 h-3.5"></i>
            <span>Export Excel</span>
          </button>
        </div>
      </div>

      <div class="overflow-x-auto">
        <table class="w-full text-xs">
          <thead>
            <tr class="border-b border-slate-200 text-slate-500 text-left">
              <th class="py-2 pr-3 font-semibold">Siswa</th>
              <th class="py-2 pr-3 font-semibold text-right">PG</th>
              <th class="py-2 pr-3 font-semibold text-right">Kompleks</th>
              <th class="py-2 pr-3 font-semibold text-right">Jodohkan</th>
              <th class="py-2 pr-3 font-semibold text-right">Isian</th>
              <th class="py-2 pr-3 font-semibold text-right">Esai</th>
              <th class="py-2 pr-3 font-semibold text-right">Total</th>
              <?php if ($cbt2IsStaff): ?>
                <th class="py-2 font-semibold text-right">Koreksi</th>
              <?php endif; ?>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100">
            <?php if ($totalHasil === 0): ?>
              <tr>
                <td colspan="<?= $cbt2IsStaff ? 8 : 7 ?>" class="py-6 text-center text-xs text-slate-500">
                  Belum ada hasil ujian untuk kelas <?= e($selectedKelasName) ?> pada jadwal ini.
                </td>
              </tr>
            <?php else: ?>
              <?php foreach ($nilaiList as $n):
                $sid = (int)($n['id_siswa'] ?? 0);
                $jid = (int)($n['id_jadwal'] ?? 0);
                $s = $cbt2SiswaMap[(string)$sid] ?? [];
                $total = cbt2TotalScore($n);
              ?>
                <tr class="hover:bg-violet-50/30 transition-colors">
                  <td class="py-2 pr-3 font-semibold text-slate-900"><?= e((string)($s['nama'] ?? ('Siswa #' . $sid))) ?></td>
                  <td class="py-2 pr-3 text-right font-mono tabular-nums"><?= e((string)($n['pg_nilai'] ?? '0')) ?></td>
                  <td class="py-2 pr-3 text-right font-mono tabular-nums"><?= e((string)($n['kompleks_nilai'] ?? '0')) ?></td>
                  <td class="py-2 pr-3 text-right font-mono tabular-nums"><?= e((string)($n['jodohkan_nilai'] ?? '0')) ?></td>
                  <td class="py-2 pr-3 text-right font-mono tabular-nums"><?= e((string)($n['isian_nilai'] ?? '0')) ?></td>
                  <td class="py-2 pr-3 text-right font-mono tabular-nums"><?= e((string)($n['essai_nilai'] ?? '0')) ?></td>
                  <td class="py-2 pr-3 text-right font-mono font-bold text-indigo-700 tabular-nums"><?= number_format($total, 2) ?></td>
                  <?php if ($cbt2IsStaff): ?>
                    <td class="py-2 text-right">
                      <a href="<?= e($baseMenuUrl . '&koreksi_siswa=' . $sid . '&koreksi_jadwal=' . $jid) ?>" class="px-2.5 py-1 text-[11px] font-semibold bg-gradient-to-r from-violet-600 to-indigo-600 text-white hover:from-violet-700 hover:to-indigo-700 rounded-md inline-block">
                        Koreksi Esai
                      </a>
                    </td>
                  <?php endif; ?>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </section>
</div>

<?php if ($koreksiSiswaId > 0 && $koreksiJadwalId > 0 && $cbt2IsStaff):
  $kJadwal = $jadwalMap[(string)$koreksiJadwalId] ?? [];
  $kBank = $cbt2BankMap[(string)($kJadwal['id_bank'] ?? '')] ?? [];
  $maxEsai = (int)($kBank['bobot_esai'] ?? 20);
?>
  <div class="fixed inset-0 bg-slate-900/55 z-50 flex items-center justify-center p-4">
    <div class="bg-white rounded-xl border border-slate-200 max-w-xl w-full overflow-hidden shadow-xl">
      <div class="bg-gradient-to-r from-indigo-600 via-violet-600 to-rose-600 px-4 py-3 text-white flex items-center justify-between">
        <h3 class="font-display text-sm font-bold">Koreksi Jawaban Esai</h3>
        <a href="<?= e($baseMenuUrl) ?>" class="p-1 rounded-lg bg-white/15 hover:bg-white/25 text-white" title="Tutup">
          <i data-lucide="x" class="w-4 h-4"></i>
        </a>
      </div>
      <form method="post" action="<?= e($baseMenuUrl) ?>" class="p-4 space-y-3">
        <input type="hidden" name="cbt2_action" value="save_koreksi">
        <input type="hidden" name="id_siswa" value="<?= $koreksiSiswaId ?>">
        <input type="hidden" name="id_jadwal" value="<?= $koreksiJadwalId ?>">
        <div class="space-y-2.5 max-h-80 overflow-y-auto">
          <?php if (count($koreksiItems) === 0): ?>
            <p class="text-xs text-slate-500 py-4 text-center">Tidak ada butir soal uraian/esai pada pengerjaan siswa ini.</p>
          <?php else: ?>
            <?php foreach ($koreksiItems as $kIdx => $ki):
              $so = $soalMap[(string)($ki['id_soal'] ?? '')] ?? [];
              $kiId = (string)($ki['id_soal_siswa'] ?? '');
            ?>
              <div class="p-3 border border-slate-200 rounded-lg space-y-1.5 text-xs">
                <div class="font-bold text-indigo-800">Soal Esai #<?= $kIdx + 1 ?></div>
                <div class="text-slate-700"><?= e(strip_tags((string)($so['soal'] ?? '-'))) ?></div>
                <div class="p-2 bg-slate-50 rounded border border-slate-200">
                  <span class="font-semibold">Jawaban Siswa:</span> <?= e(trim((string)($ki['jawaban_siswa'] ?? '')) ?: '(Kosong)') ?>
                </div>
                <div class="flex items-center justify-between gap-2">
                  <span class="text-slate-500">Pedoman: <?= e((string)($so['jawaban'] ?? '-')) ?></span>
                  <div class="flex items-center gap-1.5">
                    <label class="font-medium">Skor (maks <?= $maxEsai ?>):</label>
                    <input type="number" step="0.5" min="0" max="<?= $maxEsai > 0 ? $maxEsai : 100 ?>" name="skor_esai[<?= e($kiId) ?>]" value="<?= e((string)($ki['nilai_koreksi'] ?? '0')) ?>" class="w-20 px-2 py-1 border border-slate-300 rounded font-mono tabular-nums">
                  </div>
                </div>
              </div>
            <?php endforeach; ?>
          <?php endif; ?>
        </div>
        <div class="flex justify-end gap-2 pt-2.5 border-t border-slate-200">
          <a href="<?= e($baseMenuUrl) ?>" class="px-3.5 py-1.5 text-xs border border-slate-200 rounded-lg text-slate-700 hover:bg-slate-50">Tutup</a>
          <?php if (count($koreksiItems) > 0): ?>
            <button type="submit" class="px-3.5 py-1.5 text-xs font-semibold bg-gradient-to-r from-indigo-600 to-violet-600 text-white rounded-lg cursor-pointer">
              Simpan Koreksi
            </button>
          <?php endif; ?>
        </div>
      </form>
    </div>
  </div>
<?php endif; ?>

<script>
(function () {
  var btn = document.getElementById('cbt2ExportNilaiCsvBtn');
  if (!btn) return;
  var rows = <?= json_encode($exportRows, JSON_UNESCAPED_UNICODE) ?>;
  btn.addEventListener('click', function () {
    var headers = ['NIS', 'Nama', 'Kelas', 'PG', 'Kompleks', 'Jodohkan', 'Isian', 'Esai', 'Total'];
    var lines = [headers.join(',')];
    rows.forEach(function (r) {
      lines.push(headers.map(function (h) {
        var v = String(r[h] == null ? '' : r[h]).replace(/"/g, '""');
        return '"' + v + '"';
      }).join(','));
    });
    var blob = new Blob(['\uFEFF' + lines.join('\r\n')], { type: 'text/csv;charset=utf-8;' });
    var a = document.createElement('a');
    a.href = URL.createObjectURL(blob);
    a.download = 'hasil_ujian_cbt.csv';
    document.body.appendChild(a);
    a.click();
    document.body.removeChild(a);
    URL.revokeObjectURL(a.href);
  });
})();
</script>
