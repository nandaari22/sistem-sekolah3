<?php if ($absSection === 'rekap' || $absSection === 'rekap-bulanan'):
  $activeStudents = array_values(array_filter($students, static fn (array $s): bool => strcasecmp(trim((string)($s['status'] ?? '')), 'Aktif') === 0 && $matchesTiered((string)$s['classId'])));
  $scopedAbs = $absSection === 'rekap-bulanan' ? $summaryAbsences : $filteredAbsences;
  $recapRows = [];
  $totSk = 0; $totIz = 0; $totAl = 0; $totAll = 0;
  foreach ($activeStudents as $stu) {
      $clsName = $classMap[$stu['classId']]['name'] ?? '—';
      $sk = 0; $iz = 0; $al = 0;
      foreach ($scopedAbs as $a) {
          if ($a['studentId'] !== $stu['id']) continue;
          if ($a['status'] === 'Sakit') $sk++;
          elseif ($a['status'] === 'Izin') $iz++;
          elseif ($a['status'] === 'Alpha') $al++;
      }
      $tot = $sk + $iz + $al;
      $totSk += $sk; $totIz += $iz; $totAl += $al; $totAll += $tot;
      $recapRows[] = ['student' => $stu, 'className' => $clsName, 'sakit' => $sk, 'izin' => $iz, 'alpha' => $al, 'total' => $tot];
  }
  $isBulanan = ($absSection === 'rekap-bulanan');
?>
  <div class="space-y-2.5">
    <?php if (!$isBulanan && $isAdmin): ?>
      <div id="confirm-delete-all-abs-banner" class="hidden bg-rose-50 border border-rose-200 rounded-xl p-4 sm:px-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 shadow-xs">
        <div class="text-xs text-rose-900">
          <span class="font-bold">Konfirmasi Hapus Semua Data Absensi: </span>
          Seluruh <?= count($absences) ?> catatan ketidakhadiran siswa (Sakit, Izin, Alpha) akan dihapus sehingga rekapitulasi kembali ke 0. Data tetap tersimpan sementara di Backup, Restore &amp; Arsip Terhapus.
        </div>
        <div class="flex items-center gap-2 shrink-0">
          <button type="button" onclick="toggleDeleteAllAbsBanner(false)" class="px-3 py-1.5 text-xs font-semibold text-slate-700 bg-white hover:bg-slate-100 border border-slate-300 rounded-lg cursor-pointer">Batal</button>
          <button type="button" id="btn-confirm-delete-all-abs" onclick="executeDeleteAllAbsences()" class="inline-flex items-center gap-1.5 px-3.5 py-1.5 text-xs font-semibold text-white bg-rose-600 hover:bg-rose-700 disabled:opacity-50 rounded-lg cursor-pointer">
            <i data-lucide="trash-2" class="w-3.5 h-3.5"></i> Ya, Hapus Semua
          </button>
        </div>
      </div>
    <?php endif; ?>

    <div class="bg-white border <?= $isBulanan ? 'border-sky-100' : 'border-indigo-100' ?> rounded-xl overflow-hidden shadow-xs">
      <div class="h-1 bg-gradient-to-r <?= $isBulanan ? 'from-sky-500 via-cyan-500 to-indigo-500' : 'from-indigo-500 via-blue-500 to-sky-500' ?>"></div>
      <div class="px-3.5 py-2.5 bg-gradient-to-r <?= $isBulanan ? 'from-sky-50/70 via-white to-cyan-50/50 border-sky-100' : 'from-indigo-50/70 via-white to-blue-50/50 border-indigo-100' ?> border-b flex flex-wrap items-center justify-between gap-3">
        <div>
          <h3 class="text-base font-semibold text-slate-900">
            <?= $isBulanan ? e('Rekap Absensi Bulanan — ' . $formatMonthLabel($selectedMonth)) : 'Rekapitulasi Sakit, Izin & Alpha Per Siswa' ?>
          </h3>
          <p id="recap-count-subtitle" class="text-xs text-slate-500 mt-0.5">
            <?= $isBulanan ? ('Ringkasan ketidakhadiran (Sakit, Izin, Alpha) untuk ' . count($recapRows) . ' siswa aktif') : ('Akumulasi total ketidakhadiran ' . count($recapRows) . ' siswa aktif') ?>
          </p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
          <?php if ($isBulanan): ?>
            <button type="button" onclick="exportMonthlyCsv()" class="inline-flex items-center gap-1.5 px-3.5 py-2 text-xs font-semibold text-sky-800 bg-sky-50 hover:bg-sky-100 border border-sky-200 rounded-xl transition-colors whitespace-nowrap shrink-0 cursor-pointer">
              <i data-lucide="download" class="w-3.5 h-3.5"></i> Unduh CSV Bulanan
            </button>
          <?php else: ?>
            <button type="button" onclick="exportRecapExcelXlsx()" <?= count($recapRows) === 0 ? 'disabled' : '' ?> class="inline-flex items-center gap-1.5 px-3.5 py-2 text-xs font-semibold text-emerald-900 bg-emerald-50 hover:bg-emerald-100 border border-emerald-300 disabled:opacity-50 rounded-xl shadow-xs transition-colors whitespace-nowrap shrink-0 cursor-pointer">
              <i data-lucide="file-spreadsheet" class="w-4 h-4 text-emerald-700"></i> Unduh Excel
            </button>
            <?php if ($isAdmin): ?>
              <button type="button" onclick="toggleDeleteAllAbsBanner(true)" <?= count($absences) === 0 ? 'disabled' : '' ?> class="inline-flex items-center gap-1.5 px-3.5 py-2 text-xs font-semibold text-rose-700 bg-rose-50 hover:bg-rose-100 border border-rose-200 disabled:opacity-50 rounded-xl shadow-xs transition-colors whitespace-nowrap shrink-0 cursor-pointer">
                <i data-lucide="trash-2" class="w-3.5 h-3.5"></i> Hapus Semua
              </button>
            <?php endif; ?>
          <?php endif; ?>
        </div>
      </div>

      <div class="overflow-x-auto max-h-[560px] overflow-y-auto">
        <table class="w-full text-sm">
          <thead class="sticky top-0 z-10">
            <tr class="border-b <?= $isBulanan ? 'border-sky-100 bg-gradient-to-r from-sky-50 via-white to-cyan-50 text-sky-950' : 'border-indigo-100 bg-gradient-to-r from-indigo-50 via-white to-sky-50 text-indigo-950' ?> text-left text-xs font-semibold">
              <th class="py-2 px-3 w-14">No</th>
              <th class="py-2 px-2.5">NIS</th>
              <th class="py-2 px-2.5">Nama Siswa</th>
              <th class="py-2 px-2.5">Kelas</th>
              <th class="py-2 px-2.5 text-right text-sky-700">Sakit</th>
              <th class="py-2 px-2.5 text-right text-amber-700">Izin</th>
              <th class="py-2 px-2.5 text-right text-rose-700">Alpha</th>
              <th class="py-2 px-3 text-right <?= $isBulanan ? 'text-sky-900' : 'text-indigo-900' ?>">Total Tidak Hadir</th>
            </tr>
          </thead>
          <tbody id="recap-table-body" class="divide-y divide-slate-100">
            <?php foreach ($recapRows as $idx => $row): ?>
              <tr class="recap-student-row <?= $isBulanan ? 'hover:bg-sky-50/35' : 'hover:bg-indigo-50/35' ?> transition-colors"
                  data-search="<?= e(mb_strtolower($row['student']['name'] . ' ' . $row['student']['nis'] . ' ' . $row['className'])) ?>"
                  data-nis="<?= e($row['student']['nis']) ?>"
                  data-name="<?= e($row['student']['name']) ?>"
                  data-class="<?= e($row['className']) ?>"
                  data-s="<?= (int)$row['sakit'] ?>"
                  data-i="<?= (int)$row['izin'] ?>"
                  data-a="<?= (int)$row['alpha'] ?>"
                  data-t="<?= (int)$row['total'] ?>">
                <td class="py-2 px-3 font-mono tabular-nums text-slate-500 recap-no"><?= $idx + 1 ?></td>
                <td class="py-2 px-2.5 font-mono tabular-nums text-slate-600"><?= e($row['student']['nis']) ?></td>
                <td class="py-2 px-2.5 font-semibold text-slate-900"><?= e($row['student']['name']) ?></td>
                <td class="py-2 px-2.5 text-slate-600"><?= e($row['className']) ?></td>
                <td class="py-2 px-2.5 text-right font-mono tabular-nums text-sky-700 font-medium"><?= (int)$row['sakit'] ?></td>
                <td class="py-2 px-2.5 text-right font-mono tabular-nums text-amber-700 font-medium"><?= (int)$row['izin'] ?></td>
                <td class="py-2 px-2.5 text-right font-mono tabular-nums text-rose-700 font-medium"><?= (int)$row['alpha'] ?></td>
                <td class="py-2 px-3 text-right font-mono tabular-nums font-bold <?= $isBulanan ? 'text-sky-950' : 'text-indigo-900' ?>"><?= (int)$row['total'] ?></td>
              </tr>
            <?php endforeach; ?>
            <tr id="recap-empty-row" class="<?= count($recapRows) > 0 ? 'hidden' : '' ?>"><td colspan="8" class="py-12 text-center text-sm text-slate-500">Tidak ada data siswa yang sesuai dengan filter.</td></tr>
          </tbody>
          <?php if (count($recapRows) > 0): ?>
            <tfoot>
              <tr class="border-t <?= $isBulanan ? 'border-sky-100 bg-sky-50/60' : 'border-indigo-100 bg-indigo-50/60' ?> font-semibold text-xs text-slate-800">
                <td colspan="4" class="py-2 px-3 text-right">
                  <?= $isBulanan ? e('Total Bulan ' . $formatMonthLabel($selectedMonth)) : 'Total Keseluruhan' ?>
                </td>
                <td id="recap-tot-s" class="py-2 px-2.5 text-right font-mono tabular-nums text-sky-700"><?= $totSk ?></td>
                <td id="recap-tot-i" class="py-2 px-2.5 text-right font-mono tabular-nums text-amber-700"><?= $totIz ?></td>
                <td id="recap-tot-a" class="py-2 px-2.5 text-right font-mono tabular-nums text-rose-700"><?= $totAl ?></td>
                <td id="recap-tot-all" class="py-2 px-3 text-right font-mono tabular-nums <?= $isBulanan ? 'text-sky-950' : 'text-indigo-950' ?>"><?= $totAll ?></td>
              </tr>
            </tfoot>
          <?php endif; ?>
        </table>
      </div>
    </div>

    <?php if ($isBulanan): ?>
      <div class="bg-white border border-emerald-100 rounded-xl overflow-hidden shadow-xs">
        <div class="h-1 bg-gradient-to-r from-emerald-500 to-teal-500"></div>
        <div class="px-3.5 py-2.5 bg-gradient-to-r from-emerald-50/70 via-white to-teal-50/50 border-b border-emerald-100 flex items-center justify-between">
          <div>
            <h3 class="text-base font-semibold text-slate-900">Arsip Kelas Masuk Semua — <?= e($formatMonthLabel($selectedMonth)) ?></h3>
            <p class="text-xs text-slate-500 mt-0.5">Catatan hari dengan kehadiran 100% pada bulan terpilih</p>
          </div>
          <span class="text-xs font-mono tabular-nums font-semibold text-emerald-700"><?= count($summaryFull) ?> catatan</span>
        </div>
        <div class="overflow-x-auto max-h-[420px] overflow-y-auto">
          <table class="w-full text-sm">
            <thead class="sticky top-0 z-10">
              <tr class="border-b border-emerald-100 bg-gradient-to-r from-emerald-50 via-white to-teal-50 text-left text-xs font-semibold text-emerald-950">
                <th class="py-2 px-3">Tanggal</th>
                <th class="py-2 px-2.5">Kelas</th>
                <th class="py-2 px-2.5 text-right">Total Hadir</th>
                <th class="py-2 px-3">Keterangan</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
              <?php foreach ($summaryFull as $mf): ?>
                <tr class="hover:bg-emerald-50/35 transition-colors">
                  <td class="py-2 px-3 font-mono tabular-nums text-xs text-slate-600 whitespace-nowrap"><?= e($mf['date']) ?></td>
                  <td class="py-2 px-2.5 font-semibold text-slate-900 whitespace-nowrap"><?= e($classMap[$mf['classId']]['name'] ?? '—') ?></td>
                  <td class="py-2 px-2.5 text-right font-mono tabular-nums font-semibold text-emerald-700 whitespace-nowrap"><?= (int)$mf['totalStudents'] ?> / <?= (int)$mf['totalStudents'] ?> (100%)</td>
                  <td class="py-2 px-3 text-xs text-slate-600"><?= e($mf['note']) ?></td>
                </tr>
              <?php endforeach; ?>
              <?php if (count($summaryFull) === 0): ?>
                <tr><td colspan="4" class="py-10 text-center text-sm text-slate-500">Belum ada catatan kelas masuk semua pada <?= e($formatMonthLabel($selectedMonth)) ?>.</td></tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    <?php endif; ?>
  </div>

<?php elseif ($absSection === 'rekap-tahunan'):
  $activeStudents = array_values(array_filter($students, static fn (array $s): bool => strcasecmp(trim((string)($s['status'] ?? '')), 'Aktif') === 0 && $matchesTiered((string)$s['classId'])));
  $absSem1 = array_values(array_filter($absences, static fn (array $a): bool => $matchesTiered((string)$a['classId']) && $a['date'] >= $rangeSem1['start'] && $a['date'] <= $rangeSem1['end']));
  $absSem2 = array_values(array_filter($absences, static fn (array $a): bool => $matchesTiered((string)$a['classId']) && $a['date'] >= $rangeSem2['start'] && $a['date'] <= $rangeSem2['end']));
  $fullSem1 = array_values(array_filter($fullAttendance, static fn (array $f): bool => $matchesTiered((string)$f['classId']) && $f['date'] >= $rangeSem1['start'] && $f['date'] <= $rangeSem1['end']));
  $fullSem2 = array_values(array_filter($fullAttendance, static fn (array $f): bool => $matchesTiered((string)$f['classId']) && $f['date'] >= $rangeSem2['start'] && $f['date'] <= $rangeSem2['end']));

  $yearlyRows = [];
  $yt = ['s1s' => 0, 's1i' => 0, 's1a' => 0, 's1t' => 0, 's2s' => 0, 's2i' => 0, 's2a' => 0, 's2t' => 0, 'ts' => 0, 'ti' => 0, 'ta' => 0, 'tt' => 0];
  foreach ($activeStudents as $stu) {
      $clsName = $classMap[$stu['classId']]['name'] ?? '—';
      $s1s = 0; $s1i = 0; $s1a = 0;
      foreach ($absSem1 as $a) {
          if ($a['studentId'] !== $stu['id']) continue;
          if ($a['status'] === 'Sakit') $s1s++; elseif ($a['status'] === 'Izin') $s1i++; elseif ($a['status'] === 'Alpha') $s1a++;
      }
      $s1t = $s1s + $s1i + $s1a;
      $s2s = 0; $s2i = 0; $s2a = 0;
      foreach ($absSem2 as $a) {
          if ($a['studentId'] !== $stu['id']) continue;
          if ($a['status'] === 'Sakit') $s2s++; elseif ($a['status'] === 'Izin') $s2i++; elseif ($a['status'] === 'Alpha') $s2a++;
      }
      $s2t = $s2s + $s2i + $s2a;
      $ts = $s1s + $s2s; $ti = $s1i + $s2i; $ta = $s1a + $s2a; $tt = $s1t + $s2t;
      $yt['s1s'] += $s1s; $yt['s1i'] += $s1i; $yt['s1a'] += $s1a; $yt['s1t'] += $s1t;
      $yt['s2s'] += $s2s; $yt['s2i'] += $s2i; $yt['s2a'] += $s2a; $yt['s2t'] += $s2t;
      $yt['ts'] += $ts; $yt['ti'] += $ti; $yt['ta'] += $ta; $yt['tt'] += $tt;
      $yearlyRows[] = ['student' => $stu, 'className' => $clsName, 's1s' => $s1s, 's1i' => $s1i, 's1a' => $s1a, 's1t' => $s1t, 's2s' => $s2s, 's2i' => $s2i, 's2a' => $s2a, 's2t' => $s2t, 'ts' => $ts, 'ti' => $ti, 'ta' => $ta, 'tt' => $tt];
  }

  $sem1S = count(array_filter($absSem1, static fn (array $a): bool => $a['status'] === 'Sakit'));
  $sem1I = count(array_filter($absSem1, static fn (array $a): bool => $a['status'] === 'Izin'));
  $sem1A = count(array_filter($absSem1, static fn (array $a): bool => $a['status'] === 'Alpha'));
  $sem2S = count(array_filter($absSem2, static fn (array $a): bool => $a['status'] === 'Sakit'));
  $sem2I = count(array_filter($absSem2, static fn (array $a): bool => $a['status'] === 'Izin'));
  $sem2A = count(array_filter($absSem2, static fn (array $a): bool => $a['status'] === 'Alpha'));
?>
  <div class="space-y-2.5">
    <div class="grid grid-cols-1 md:grid-cols-2 gap-2.5">
      <div class="bg-gradient-to-br from-blue-50/90 via-white to-indigo-50/60 border border-blue-200/80 rounded-xl overflow-hidden shadow-xs">
        <div class="h-1 bg-gradient-to-r from-blue-500 to-indigo-500"></div>
        <div class="p-3">
          <div class="flex items-center justify-between gap-2 pb-3 border-b border-blue-100">
            <div>
              <h4 class="text-sm font-bold text-slate-900">Semester 1 (Juli – Desember <?= $semStartYear ?>)</h4>
              <p class="text-xs text-slate-500 mt-0.5">Periode <?= e($rangeSem1['start']) ?> s/d <?= e($rangeSem1['end']) ?></p>
            </div>
            <span class="text-xs font-mono tabular-nums font-semibold text-emerald-700 whitespace-nowrap"><?= count($fullSem1) ?>x Masuk Semua</span>
          </div>
          <div class="grid grid-cols-4 gap-3 pt-3">
            <div><div class="text-xs text-sky-700 font-semibold">Sakit</div><div class="text-lg font-bold font-mono tabular-nums text-slate-900"><?= $sem1S ?></div></div>
            <div><div class="text-xs text-amber-700 font-semibold">Izin</div><div class="text-lg font-bold font-mono tabular-nums text-slate-900"><?= $sem1I ?></div></div>
            <div><div class="text-xs text-rose-700 font-semibold">Alpha</div><div class="text-lg font-bold font-mono tabular-nums text-slate-900"><?= $sem1A ?></div></div>
            <div><div class="text-xs text-indigo-700 font-semibold">Total</div><div class="text-lg font-bold font-mono tabular-nums text-indigo-950"><?= count($absSem1) ?></div></div>
          </div>
        </div>
      </div>

      <div class="bg-gradient-to-br from-emerald-50/90 via-white to-teal-50/60 border border-emerald-200/80 rounded-xl overflow-hidden shadow-xs">
        <div class="h-1 bg-gradient-to-r from-emerald-500 to-teal-500"></div>
        <div class="p-3">
          <div class="flex items-center justify-between gap-2 pb-3 border-b border-emerald-100">
            <div>
              <h4 class="text-sm font-bold text-slate-900">Semester 2 (Januari – Juni <?= $semEndYear ?>)</h4>
              <p class="text-xs text-slate-500 mt-0.5">Periode <?= e($rangeSem2['start']) ?> s/d <?= e($rangeSem2['end']) ?></p>
            </div>
            <span class="text-xs font-mono tabular-nums font-semibold text-emerald-700 whitespace-nowrap"><?= count($fullSem2) ?>x Masuk Semua</span>
          </div>
          <div class="grid grid-cols-4 gap-3 pt-3">
            <div><div class="text-xs text-sky-700 font-semibold">Sakit</div><div class="text-lg font-bold font-mono tabular-nums text-slate-900"><?= $sem2S ?></div></div>
            <div><div class="text-xs text-amber-700 font-semibold">Izin</div><div class="text-lg font-bold font-mono tabular-nums text-slate-900"><?= $sem2I ?></div></div>
            <div><div class="text-xs text-rose-700 font-semibold">Alpha</div><div class="text-lg font-bold font-mono tabular-nums text-slate-900"><?= $sem2A ?></div></div>
            <div><div class="text-xs text-emerald-700 font-semibold">Total</div><div class="text-lg font-bold font-mono tabular-nums text-emerald-950"><?= count($absSem2) ?></div></div>
          </div>
        </div>
      </div>
    </div>

    <div class="bg-white border border-violet-100 rounded-xl overflow-hidden shadow-xs">
      <div class="h-1 bg-gradient-to-r from-violet-500 via-indigo-500 to-emerald-500"></div>
      <div class="px-3.5 py-2.5 bg-gradient-to-r from-violet-50/70 via-white to-indigo-50/50 border-b border-violet-100 flex flex-wrap items-center justify-between gap-3">
        <div>
          <h3 class="text-base font-semibold text-slate-900">Rekap Absensi Tahunan — Tahun Ajaran <?= e($selectedAy) ?></h3>
          <p id="recap-count-subtitle" class="text-xs text-slate-500 mt-0.5">Semester 1 (Juli–Desember <?= $semStartYear ?>) &amp; Semester 2 (Januari–Juni <?= $semEndYear ?>) &bull; <?= count($yearlyRows) ?> siswa aktif</p>
        </div>
        <button type="button" onclick="exportYearlyCsv()" class="inline-flex items-center gap-1.5 px-3.5 py-2 text-xs font-semibold text-violet-800 bg-violet-50 hover:bg-violet-100 border border-violet-200 rounded-xl transition-colors whitespace-nowrap shrink-0 cursor-pointer">
          <i data-lucide="download" class="w-3.5 h-3.5"></i> Unduh CSV Tahunan
        </button>
      </div>

      <div class="overflow-x-auto max-h-[560px] overflow-y-auto">
        <table class="w-full text-sm">
          <thead class="sticky top-0 z-10">
            <tr class="border-b border-violet-100 bg-slate-50 text-xs font-semibold text-slate-700">
              <th rowspan="2" class="py-2.5 px-4 text-left border-r border-slate-200 w-12 bg-slate-50">No</th>
              <th rowspan="2" class="py-2.5 px-4 text-left border-r border-slate-200 bg-slate-50">NIS</th>
              <th rowspan="2" class="py-2.5 px-4 text-left border-r border-slate-200 bg-slate-50">Nama Siswa</th>
              <th rowspan="2" class="py-2.5 px-4 text-left border-r border-slate-200 bg-slate-50">Kelas</th>
              <?php if ($semesterFilter !== 'sem2'): ?>
                <th colspan="4" class="py-2 px-3 text-center border-r border-slate-200 bg-blue-100 text-blue-950">Semester 1 (Jul–Des <?= $semStartYear ?>)</th>
              <?php endif; ?>
              <?php if ($semesterFilter !== 'sem1'): ?>
                <th colspan="4" class="py-2 px-3 text-center border-r border-slate-200 bg-emerald-100 text-emerald-950">Semester 2 (Jan–Jun <?= $semEndYear ?>)</th>
              <?php endif; ?>
              <?php if ($semesterFilter === 'all'): ?>
                <th colspan="4" class="py-2 px-3 text-center bg-indigo-600 text-white">Total Tahunan (<?= e($selectedAy) ?>)</th>
              <?php endif; ?>
            </tr>
            <tr class="border-b border-slate-200 bg-slate-50 text-xs font-semibold text-slate-600">
              <?php if ($semesterFilter !== 'sem2'): ?>
                <th class="py-2 px-2.5 text-right bg-blue-50 text-sky-700">S</th>
                <th class="py-2 px-2.5 text-right bg-blue-50 text-amber-700">I</th>
                <th class="py-2 px-2.5 text-right bg-blue-50 text-rose-700">A</th>
                <th class="py-2 px-3 text-right border-r border-slate-200 bg-blue-100/70 text-blue-950">Jml</th>
              <?php endif; ?>
              <?php if ($semesterFilter !== 'sem1'): ?>
                <th class="py-2 px-2.5 text-right bg-emerald-50 text-sky-700">S</th>
                <th class="py-2 px-2.5 text-right bg-emerald-50 text-amber-700">I</th>
                <th class="py-2 px-2.5 text-right bg-emerald-50 text-rose-700">A</th>
                <th class="py-2 px-3 text-right border-r border-slate-200 bg-emerald-100/70 text-emerald-950">Jml</th>
              <?php endif; ?>
              <?php if ($semesterFilter === 'all'): ?>
                <th class="py-2 px-2.5 text-right bg-indigo-50 text-sky-700">S</th>
                <th class="py-2 px-2.5 text-right bg-indigo-50 text-amber-700">I</th>
                <th class="py-2 px-2.5 text-right bg-indigo-50 text-rose-700">A</th>
                <th class="py-2 px-4 text-right bg-indigo-100 text-indigo-950">Total</th>
              <?php endif; ?>
            </tr>
          </thead>
          <tbody id="recap-table-body" class="divide-y divide-slate-100">
            <?php foreach ($yearlyRows as $idx => $row): ?>
              <tr class="recap-student-row hover:bg-violet-50/30 transition-colors"
                  data-search="<?= e(mb_strtolower($row['student']['name'] . ' ' . $row['student']['nis'] . ' ' . $row['className'])) ?>"
                  data-yearly='<?= e(json_encode([$row['student']['nis'], $row['student']['name'], $row['className'], $row['s1s'], $row['s1i'], $row['s1a'], $row['s1t'], $row['s2s'], $row['s2i'], $row['s2a'], $row['s2t'], $row['ts'], $row['ti'], $row['ta'], $row['tt']], JSON_UNESCAPED_UNICODE)) ?>'>
                <td class="py-2 px-2.5 font-mono tabular-nums text-slate-500 border-r border-slate-100 recap-no"><?= $idx + 1 ?></td>
                <td class="py-2 px-2.5 font-mono tabular-nums text-slate-600 border-r border-slate-100"><?= e($row['student']['nis']) ?></td>
                <td class="py-2 px-2.5 font-semibold text-slate-900 border-r border-slate-100 whitespace-nowrap"><?= e($row['student']['name']) ?></td>
                <td class="py-2 px-2.5 text-slate-600 border-r border-slate-100 whitespace-nowrap"><?= e($row['className']) ?></td>
                <?php if ($semesterFilter !== 'sem2'): ?>
                  <td class="py-3 px-2.5 text-right font-mono tabular-nums text-sky-700"><?= $row['s1s'] ?></td>
                  <td class="py-3 px-2.5 text-right font-mono tabular-nums text-amber-700"><?= $row['s1i'] ?></td>
                  <td class="py-3 px-2.5 text-right font-mono tabular-nums text-rose-700"><?= $row['s1a'] ?></td>
                  <td class="py-3 px-3 text-right font-mono tabular-nums font-semibold text-blue-900 bg-blue-50/30 border-r border-slate-100"><?= $row['s1t'] ?></td>
                <?php endif; ?>
                <?php if ($semesterFilter !== 'sem1'): ?>
                  <td class="py-3 px-2.5 text-right font-mono tabular-nums text-sky-700"><?= $row['s2s'] ?></td>
                  <td class="py-3 px-2.5 text-right font-mono tabular-nums text-amber-700"><?= $row['s2i'] ?></td>
                  <td class="py-3 px-2.5 text-right font-mono tabular-nums text-rose-700"><?= $row['s2a'] ?></td>
                  <td class="py-3 px-3 text-right font-mono tabular-nums font-semibold text-emerald-900 bg-emerald-50/30 border-r border-slate-100"><?= $row['s2t'] ?></td>
                <?php endif; ?>
                <?php if ($semesterFilter === 'all'): ?>
                  <td class="py-3 px-2.5 text-right font-mono tabular-nums text-sky-700 font-medium"><?= $row['ts'] ?></td>
                  <td class="py-3 px-2.5 text-right font-mono tabular-nums text-amber-700 font-medium"><?= $row['ti'] ?></td>
                  <td class="py-3 px-2.5 text-right font-mono tabular-nums text-rose-700 font-medium"><?= $row['ta'] ?></td>
                  <td class="py-2 px-2.5 text-right font-mono tabular-nums font-bold text-indigo-950 bg-indigo-50/40"><?= $row['tt'] ?></td>
                <?php endif; ?>
              </tr>
            <?php endforeach; ?>
            <tr id="recap-empty-row" class="<?= count($yearlyRows) > 0 ? 'hidden' : '' ?>"><td colspan="<?= $semesterFilter === 'all' ? 16 : 8 ?>" class="py-12 text-center text-sm text-slate-500">Tidak ada data siswa yang sesuai dengan filter.</td></tr>
          </tbody>
          <?php if (count($yearlyRows) > 0): ?>
            <tfoot>
              <tr class="border-t border-violet-200 bg-violet-50/50 font-semibold text-xs text-slate-800">
                <td colspan="4" class="py-2 px-2.5 text-right border-r border-slate-200">Total Keseluruhan</td>
                <?php if ($semesterFilter !== 'sem2'): ?>
                  <td class="py-3 px-2.5 text-right font-mono tabular-nums text-sky-700"><?= $yt['s1s'] ?></td>
                  <td class="py-3 px-2.5 text-right font-mono tabular-nums text-amber-700"><?= $yt['s1i'] ?></td>
                  <td class="py-3 px-2.5 text-right font-mono tabular-nums text-rose-700"><?= $yt['s1a'] ?></td>
                  <td class="py-3 px-3 text-right font-mono tabular-nums text-blue-950 border-r border-slate-200"><?= $yt['s1t'] ?></td>
                <?php endif; ?>
                <?php if ($semesterFilter !== 'sem1'): ?>
                  <td class="py-3 px-2.5 text-right font-mono tabular-nums text-sky-700"><?= $yt['s2s'] ?></td>
                  <td class="py-3 px-2.5 text-right font-mono tabular-nums text-amber-700"><?= $yt['s2i'] ?></td>
                  <td class="py-3 px-2.5 text-right font-mono tabular-nums text-rose-700"><?= $yt['s2a'] ?></td>
                  <td class="py-3 px-3 text-right font-mono tabular-nums text-emerald-950 border-r border-slate-200"><?= $yt['s2t'] ?></td>
                <?php endif; ?>
                <?php if ($semesterFilter === 'all'): ?>
                  <td class="py-3 px-2.5 text-right font-mono tabular-nums text-sky-700"><?= $yt['ts'] ?></td>
                  <td class="py-3 px-2.5 text-right font-mono tabular-nums text-amber-700"><?= $yt['ti'] ?></td>
                  <td class="py-3 px-2.5 text-right font-mono tabular-nums text-rose-700"><?= $yt['ta'] ?></td>
                  <td class="py-2 px-2.5 text-right font-mono tabular-nums font-bold text-indigo-950"><?= $yt['tt'] ?></td>
                <?php endif; ?>
              </tr>
            </tfoot>
          <?php endif; ?>
        </table>
      </div>
    </div>

    <div class="bg-white border border-emerald-100 rounded-xl overflow-hidden shadow-xs">
      <div class="h-1 bg-gradient-to-r from-blue-500 to-emerald-500"></div>
      <div class="px-3.5 py-2.5 bg-gradient-to-r from-blue-50/60 via-white to-emerald-50/60 border-b border-emerald-100">
        <h3 class="text-base font-semibold text-slate-900">Rekap Kelas Masuk Semua Per Semester — Tahun Ajaran <?= e($selectedAy) ?></h3>
        <p class="text-xs text-slate-500 mt-0.5">Jumlah hari kelas tercatat hadir 100% pada Semester 1 dan Semester 2</p>
      </div>
      <div class="overflow-x-auto">
        <table class="w-full text-sm">
          <thead>
            <tr class="border-b border-emerald-100 bg-gradient-to-r from-blue-50/60 via-white to-emerald-50/60 text-left text-xs font-semibold text-slate-700">
              <th class="py-2 px-3">Kelas</th>
              <th class="py-2 px-2.5 text-right text-blue-900">Semester 1 (Jul–Des <?= $semStartYear ?>)</th>
              <th class="py-2 px-2.5 text-right text-emerald-900">Semester 2 (Jan–Jun <?= $semEndYear ?>)</th>
              <th class="py-2 px-3 text-right text-indigo-950">Total Setahun</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100">
            <?php foreach ($classesByGrade as $c):
              if ($filterClassId !== 'ALL' && $c['id'] !== $filterClassId) continue;
              $c1 = count(array_filter($fullSem1, static fn (array $f): bool => $f['classId'] === $c['id']));
              $c2 = count(array_filter($fullSem2, static fn (array $f): bool => $f['classId'] === $c['id']));
            ?>
              <tr class="hover:bg-emerald-50/30 transition-colors">
                <td class="py-2 px-3 font-semibold text-slate-900"><?= e($c['name']) ?></td>
                <td class="py-2 px-2.5 text-right font-mono tabular-nums text-blue-700 font-medium"><?= $c1 ?> hari</td>
                <td class="py-2 px-2.5 text-right font-mono tabular-nums text-emerald-700 font-medium"><?= $c2 ?> hari</td>
                <td class="py-2 px-3 text-right font-mono tabular-nums font-bold text-indigo-950"><?= $c1 + $c2 ?> hari</td>
              </tr>
            <?php endforeach; ?>
            <?php if (count($classesByGrade) === 0): ?>
              <tr><td colspan="4" class="py-10 text-center text-sm text-slate-500">Belum ada data kelas.</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
<?php endif; ?>
