<?php
declare(strict_types=1);

/**
 * Modul: Portal Ujian CBT Siswa (Full Exam Runner PHP 8.0)
 * File: views/cbt2/siswa_cbt.php
 */

$today = date('Y-m-d');
$idSiswaInt = (int)($cbt2CurrentSiswa['id_siswa'] ?? 0);
$liveJadwal = array_values(array_filter(
    $cbt2Db['cbt_jadwal'] ?? [],
    static function (array $j) use ($today, $cbt2BankMap, $cbt2CurrentKelasId): bool {
        if (!cbt2IsJadwalBerlangsung($j, $today)) {
            return false;
        }
        if ($cbt2CurrentKelasId !== '') {
            $bank = $cbt2BankMap[(string)($j['id_bank'] ?? '')] ?? [];
            $kelasIds = cbt2ExtractBankKelasIds($bank);
            return count($kelasIds) === 0 || in_array($cbt2CurrentKelasId, $kelasIds, true);
        }
        return true;
    }
));

$durasiByJadwal = [];
foreach (($cbt2Db['cbt_durasi_siswa'] ?? []) as $d) {
    if ($idSiswaInt > 0 && (int)($d['id_siswa'] ?? 0) === $idSiswaInt) {
        $durasiByJadwal[(int)($d['id_jadwal'] ?? 0)] = $d;
    }
}
$nilaiByJadwal = [];
foreach (($cbt2Db['cbt_nilai'] ?? []) as $n) {
    if ($idSiswaInt > 0 && (int)($n['id_siswa'] ?? 0) === $idSiswaInt) {
        $nilaiByJadwal[(int)($n['id_jadwal'] ?? 0)] = $n;
    }
}

$selectedId = (int)($_GET['jadwal'] ?? 0);
$selectedJadwal = null;
foreach ($liveJadwal as $j) {
    if ((int)($j['id_jadwal'] ?? 0) === $selectedId) {
        $selectedJadwal = $j;
        break;
    }
}

$cbt2StudentExamQuestionCount = static function (array $jadwal, array $bank, ?array $dur) use ($cbt2Db, $idSiswaInt): int {
    $jid = (int)($jadwal['id_jadwal'] ?? 0);
    $bid = (int)($bank['id_bank'] ?? 0);
    $isRetake = $dur !== null && (int)($dur['status'] ?? 0) === 2 && (int)($jadwal['ulang'] ?? 0) === 1;
    if ($idSiswaInt > 0 && $jid > 0 && !$isRetake) {
        $assigned = 0;
        foreach (($cbt2Db['cbt_soal_siswa'] ?? []) as $ss) {
            if ((int)($ss['id_siswa'] ?? 0) === $idSiswaInt && (int)($ss['id_jadwal'] ?? 0) === $jid) {
                $assigned++;
            }
        }
        if ($assigned > 0) {
            return $assigned;
        }
    }
    if ($bid <= 0) {
        return 0;
    }
    $counts = [1 => 0, 2 => 0, 3 => 0, 4 => 0, 5 => 0];
    foreach (($cbt2Db['cbt_soal'] ?? []) as $so) {
        if ((int)($so['bank_id'] ?? 0) === $bid && (int)($so['tampilkan'] ?? 1) === 1) {
            $jt = max(1, min(5, (int)($so['jenis'] ?? 1)));
            $counts[$jt]++;
        }
    }
    $pickCount = static fn(int $avail, int $limit): int => $limit > 0 ? min($limit, $avail) : $avail;
    return $pickCount($counts[1], (int)($bank['tampil_pg'] ?? 0))
        + $pickCount($counts[2], (int)($bank['tampil_kompleks'] ?? 0))
        + $pickCount($counts[3], (int)($bank['tampil_jodohkan'] ?? 0))
        + $pickCount($counts[4], (int)($bank['tampil_isian'] ?? 0))
        + $pickCount($counts[5], (int)($bank['tampil_esai'] ?? 0));
};

$hariIndo = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
$bulanIndo = [
    1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
    5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
    9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
];
$nowDateLabel = ($hariIndo[(int)date('w')] ?? 'Hari') . ', ' . date('j') . ' ' . ($bulanIndo[(int)date('n')] ?? '') . ' ' . date('Y');

$heroRightHtml = $selectedJadwal === null
    ? '<a href="index.php?menu=ujian-cbt-2-siswa-cbt" class="px-3.5 py-2 text-xs font-bold text-teal-800 bg-white hover:bg-teal-50 rounded-lg shadow-sm inline-flex items-center gap-1.5 whitespace-nowrap shrink-0 transition-all">'
        . '<i data-lucide="refresh-cw" class="w-3.5 h-3.5"></i>'
        . '<span>Sinkronkan Jadwal</span></a>'
    : '<a href="index.php?menu=ujian-cbt-2-siswa-cbt" class="px-3.5 py-2 text-xs font-bold text-teal-800 bg-white hover:bg-teal-50 rounded-lg shadow-sm inline-flex items-center gap-1.5 whitespace-nowrap shrink-0 transition-all">'
        . '<i data-lucide="arrow-left" class="w-3.5 h-3.5"></i>'
        . '<span>Daftar Ujian</span></a>';

$cardGradients = [
    'from-teal-500 via-emerald-500 to-cyan-500',
    'from-indigo-500 via-violet-500 to-purple-500',
    'from-sky-500 via-blue-500 to-cyan-500',
    'from-amber-500 via-orange-500 to-rose-500',
];
?>
<div class="space-y-3" id="cbt2ExamPageRoot">
  <div id="cbt2HeroWrap" class="cbt2-exam-hide-on-lock">
  <?= cbt2RenderHero(
      'Jadwal Ujian CBT Berlangsung',
      'Kelas ' . $cbt2CurrentKelasName . ' · ' . count($liveJadwal) . ' jadwal ujian aktif tersedia saat ini.',
      $nowDateLabel . ' · Tersinkron Real-time',
      'from-teal-600 via-cyan-600 to-indigo-600',
      $heroRightHtml,
      'sparkles'
  ) ?>
  </div>

  <?php if ($selectedJadwal !== null):
    $bank = $cbt2BankMap[(string)($selectedJadwal['id_bank'] ?? '')] ?? [];
    $mapel = $cbt2MapelMap[(string)($bank['bank_mapel_id'] ?? '')] ?? [];
    $jenis = $cbt2JenisMap[(string)($selectedJadwal['id_jenis'] ?? '')] ?? [];
    $useToken = (int)($selectedJadwal['token'] ?? 0) === 1;
    $existingDur = $durasiByJadwal[$selectedId] ?? null;
    $existingNilai = $nilaiByJadwal[$selectedId] ?? null;
    $isDone = $existingDur !== null && (int)($existingDur['status'] ?? 0) === 2 && (int)($selectedJadwal['ulang'] ?? 0) === 0;
    $isResuming = $existingDur !== null && (int)($existingDur['status'] ?? 0) === 1;
    $totalButir = $cbt2StudentExamQuestionCount($selectedJadwal, $bank, $existingDur);
  ?>
    <section id="cbt2ConfirmBox" class="bg-white border border-slate-200 rounded-xl overflow-hidden max-w-md mx-auto shadow-sm cbt2-fade-up">
      <div class="h-1 bg-gradient-to-r from-teal-500 via-emerald-500 to-cyan-500"></div>
      <div class="px-4 py-3.5 space-y-3">
        <h3 class="font-display text-lg font-bold text-slate-900 text-center">Konfirmasi Tes</h3>
        <dl class="divide-y divide-slate-100 text-xs">
          <div class="py-2 flex justify-between gap-2">
            <dt class="text-slate-500">Peserta</dt>
            <dd class="font-semibold text-slate-900 text-right"><?= e((string)($cbt2CurrentSiswa['nama'] ?? $user['name'] ?? '-')) ?></dd>
          </div>
          <div class="py-2 flex justify-between gap-2">
            <dt class="text-slate-500">Mata Pelajaran</dt>
            <dd class="font-semibold text-slate-900 text-right"><?= e((string)($mapel['nama_mapel'] ?? $bank['bank_kode'] ?? 'Ujian')) ?></dd>
          </div>
          <div class="py-2 flex justify-between gap-2">
            <dt class="text-slate-500">Jenis Ujian</dt>
            <dd class="font-semibold text-teal-700 text-right"><?= e((string)($jenis['nama_jenis'] ?? '-')) ?></dd>
          </div>
          <div class="py-2 flex justify-between gap-2">
            <dt class="text-slate-500">Durasi Ujian</dt>
            <dd class="font-mono tabular-nums text-slate-900"><?= (int)($selectedJadwal['durasi_ujian'] ?? 60) ?> Menit</dd>
          </div>
          <div class="py-2 flex justify-between gap-2">
            <dt class="text-slate-500">Jumlah Soal</dt>
            <dd class="font-mono tabular-nums text-slate-900"><?= $totalButir ?> Butir</dd>
          </div>
        </dl>

        <?php if ($isDone): ?>
          <div class="rounded-xl bg-emerald-50 border border-emerald-200 p-4 text-xs text-emerald-900 space-y-2 text-center">
            <div class="font-bold text-sm">Ujian Ini Telah Anda Selesaikan</div>
            <?php if (!empty($existingDur['auto_finish_reason'])): ?>
              <p class="text-rose-700"><?= e((string)$existingDur['auto_finish_reason']) ?></p>
            <?php endif; ?>
            <?php if ($existingNilai !== null && (int)($selectedJadwal['hasil_tampil'] ?? 0) === 1): ?>
              <div class="text-base font-bold text-emerald-800 tabular-nums">Nilai Akhir: <?= number_format(cbt2TotalScore($existingNilai), 2) ?></div>
            <?php endif; ?>
            <div class="pt-1">
              <a href="index.php?menu=ujian-cbt-2-siswa-nilai" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold">Lihat Nilai &amp; Hasil</a>
            </div>
          </div>
        <?php else: ?>
          <?php if ($useToken): ?>
            <div>
              <label for="cbt2TokenInput" class="flex items-center gap-1.5 text-xs font-medium text-slate-700 mb-1">
                <i data-lucide="key-round" class="w-3.5 h-3.5 text-teal-700"></i> Token Ujian
              </label>
              <input type="text" id="cbt2TokenInput" maxlength="10" placeholder="Masukkan 6 karakter token" class="w-full px-3 py-2 font-mono text-sm uppercase text-center tracking-widest border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-teal-500">
            </div>
          <?php endif; ?>

          <div class="px-3 py-2.5 bg-amber-50 border border-amber-200 text-amber-900 text-[11px] rounded-lg leading-relaxed">
            <strong>Perhatian:</strong> Setelah ujian dimulai, ujian otomatis dianggap <strong>selesai</strong> jika pindah browser/tab baru atau membuka layar HP terbagi 2 (split-screen). Layar HP sleep/nonaktif tidak akan menutup soal selama waktu ujian masih tersedia.
          </div>

          <div id="cbt2StartError" class="hidden px-3 py-2 bg-red-50 border border-red-200 text-red-700 text-xs rounded-lg"></div>

          <div class="flex gap-2 pt-1">
            <a href="index.php?menu=ujian-cbt-2-siswa-cbt" class="flex-1 py-2 text-xs font-medium text-center text-slate-700 border border-slate-200 hover:bg-slate-50 rounded-lg">Batal</a>
            <button type="button" id="cbt2StartBtn" class="flex-1 py-2 text-xs font-semibold bg-teal-700 hover:bg-teal-800 text-white rounded-lg cursor-pointer transition-colors">
              <?= $isResuming ? 'Lanjutkan Ujian' : 'Mulai Ujian' ?>
            </button>
          </div>
        <?php endif; ?>
      </div>
    </section>

    <!-- Active Exam Runner (Layar Terkunci Rapi) -->
    <div id="cbt2RunnerBox" class="hidden fixed inset-0 z-[120] min-h-[100dvh] bg-slate-100 overflow-y-auto overscroll-none select-none">
      <div class="cbt-exam-frame max-w-5xl mx-auto p-4 sm:p-6 md:p-8 lg:p-10 space-y-4 sm:space-y-5">
      <div class="bg-gradient-to-r from-slate-900 via-teal-950 to-indigo-950 text-slate-100 rounded-2xl px-4 py-2.5 sm:px-5 flex flex-wrap items-center justify-between gap-2 text-xs shadow-sm">
        <div class="flex items-center gap-2 min-w-0">
          <i data-lucide="lock" class="w-3.5 h-3.5 text-amber-400 shrink-0"></i>
          <span class="font-semibold text-amber-300 whitespace-nowrap">Mode Ujian Terkunci</span>
          <span class="text-slate-300 hidden sm:inline truncate">&middot; Jangan pindah tab/browser atau split-screen HP. Sleep HP tidak menutup soal.</span>
        </div>
      </div>
      <div id="cbt2GuardBanner" class="hidden bg-amber-50 border border-amber-300 text-amber-900 rounded-2xl px-4 py-3 text-xs font-medium items-center justify-between gap-3 shadow-xs">
        <div class="flex items-start gap-2">
          <i data-lucide="shield-alert" class="w-4 h-4 text-amber-600 shrink-0 mt-0.5"></i>
          <span id="cbt2GuardBannerText"></span>
        </div>
        <button type="button" id="cbt2GuardClose" class="p-0.5 text-amber-700 hover:text-amber-900 font-bold cursor-pointer">&times;</button>
      </div>

      <div class="bg-white border border-slate-200/90 rounded-2xl shadow-sm px-4 py-3 sm:px-5 sm:py-3.5 flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-2.5 flex-wrap min-w-0">
          <span id="cbt2SoalCounter" class="px-2.5 py-1 bg-teal-700 text-white font-mono text-xs font-bold rounded-lg tabular-nums shrink-0">Soal 1 / 1</span>
          <span id="cbt2JenisBadge" class="px-2 py-0.5 bg-indigo-50 text-indigo-700 border border-indigo-200 text-[11px] font-semibold rounded-md shrink-0">PG</span>
          <span id="cbt2BankTitle" class="text-sm font-semibold text-slate-900 truncate"><?= e((string)($bank['bank_nama'] ?? $mapel['nama_mapel'] ?? 'Ujian')) ?></span>
        </div>
        <div class="flex items-center gap-2 sm:gap-2.5 flex-wrap">
          <div class="flex items-center gap-1 border border-slate-200 rounded-xl p-1 bg-slate-50/70">
            <button type="button" id="cbt2FontDown" class="p-1.5 text-slate-600 hover:bg-white hover:shadow-xs rounded-lg cursor-pointer transition-all" aria-label="Perkecil teks">
              <i data-lucide="zoom-out" class="w-3.5 h-3.5"></i>
            </button>
            <button type="button" id="cbt2FontUp" class="p-1.5 text-slate-600 hover:bg-white hover:shadow-xs rounded-lg cursor-pointer transition-all" aria-label="Perbesar teks">
              <i data-lucide="zoom-in" class="w-3.5 h-3.5"></i>
            </button>
          </div>
          <div class="px-3 py-1.5 bg-red-50 border border-red-200 text-red-700 rounded-xl flex items-center gap-1.5 font-mono text-xs font-bold tabular-nums">
            <i data-lucide="clock" class="w-3.5 h-3.5"></i>
            <span id="cbt2TimerText">00:00</span>
          </div>
          <button type="button" id="cbt2ToggleNavBtn" class="px-3 py-1.5 border border-slate-300 bg-white text-slate-700 hover:bg-slate-50 rounded-xl text-xs font-semibold inline-flex items-center gap-1.5 cursor-pointer transition-colors">
            <i data-lucide="grid" class="w-3.5 h-3.5"></i>
            <span id="cbt2ProgressBadge">Daftar Soal (0/0)</span>
          </button>
        </div>
      </div>

      <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 sm:gap-5 items-start">
        <div id="cbt2QuestionCol" class="lg:col-span-12 bg-white border border-slate-200/90 rounded-2xl shadow-sm p-5 sm:p-6 md:p-7 space-y-5">
          <div id="cbt2QuestionStem" class="text-slate-900 leading-relaxed select-none prose prose-sm max-w-none"></div>
          <div id="cbt2AnswerArea" class="space-y-3"></div>

          <div class="pt-5 border-t border-slate-100 flex flex-wrap items-center justify-between gap-3">
            <button type="button" id="cbt2PrevBtn" class="px-4 py-2 text-xs font-semibold border border-slate-300 rounded-xl disabled:opacity-40 inline-flex items-center gap-1.5 cursor-pointer">
              <i data-lucide="arrow-left" class="w-4 h-4"></i> Soal Sebelumnya
            </button>
            <label id="cbt2RaguLabel" class="px-4 py-2 text-xs font-semibold rounded-xl border border-slate-300 text-slate-700 inline-flex items-center gap-1.5 cursor-pointer select-none transition-colors">
              <input type="checkbox" id="cbt2RaguCheck" class="rounded border-amber-400 text-amber-600">
              <i data-lucide="flag" class="w-3.5 h-3.5 text-amber-600"></i> <span id="cbt2RaguText">Tandai Ragu-ragu</span>
            </label>
            <div class="flex items-center gap-2">
              <button type="button" id="cbt2NextBtn" class="px-4 py-2 text-xs font-semibold bg-teal-700 hover:bg-teal-800 text-white rounded-xl inline-flex items-center gap-1.5 cursor-pointer">
                Soal Berikutnya <i data-lucide="arrow-right" class="w-4 h-4"></i>
              </button>
              <button type="button" id="cbt2FinishBtn" class="hidden px-4 py-2 text-xs font-semibold bg-emerald-700 hover:bg-emerald-800 text-white rounded-xl inline-flex items-center gap-1.5 cursor-pointer">
                <i data-lucide="check-circle" class="w-4 h-4"></i> Selesai Ujian
              </button>
            </div>
          </div>
        </div>

        <aside id="cbt2NavPanel" class="hidden lg:col-span-4 bg-white border border-slate-200/90 rounded-2xl shadow-sm p-4 sm:p-5 space-y-4">
          <div class="flex items-center justify-between gap-2">
            <h4 class="text-xs font-bold uppercase tracking-wide text-slate-700">Navigasi Nomor Soal</h4>
            <span id="cbt2ProgressLabel" class="text-[11px] font-medium text-teal-700 tabular-nums">0 / 0</span>
          </div>
          <div class="flex flex-wrap gap-2 text-[11px] text-slate-600">
            <span class="inline-flex items-center gap-1"><span class="w-3 h-3 rounded bg-teal-600 inline-block"></span> Dijawab</span>
            <span class="inline-flex items-center gap-1"><span class="w-3 h-3 rounded bg-amber-400 inline-block"></span> Ragu-ragu</span>
            <span class="inline-flex items-center gap-1"><span class="w-3 h-3 rounded bg-slate-200 inline-block"></span> Belum</span>
          </div>
          <div id="cbt2NavGrid" class="grid grid-cols-5 sm:grid-cols-6 lg:grid-cols-5 gap-1.5"></div>
          <button type="button" id="cbt2FinishSidebarBtn" class="w-full py-2.5 text-xs font-semibold bg-emerald-700 hover:bg-emerald-800 text-white rounded-xl inline-flex items-center justify-center gap-1.5 cursor-pointer">
            <i data-lucide="check-circle" class="w-4 h-4"></i> Selesai &amp; Kumpulkan Ujian
          </button>
        </aside>
      </div>
      </div>
    </div>

    <!-- In-UI Confirm Finish Modal (replaces window.confirm) -->
    <div id="cbt2FinishConfirmModal" class="hidden fixed inset-0 z-[140] bg-slate-900/55 backdrop-blur-[2px] items-center justify-center p-4">
      <div class="bg-white rounded-2xl border border-slate-200 max-w-sm w-full overflow-hidden shadow-xl">
        <div class="h-1 bg-gradient-to-r from-emerald-500 via-teal-500 to-cyan-500"></div>
        <div class="p-4 space-y-3">
          <div class="flex items-start gap-3">
            <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-700 flex items-center justify-center shrink-0">
              <i data-lucide="check-circle-2" class="w-5 h-5"></i>
            </div>
            <div>
              <h4 class="font-display text-sm font-bold text-slate-900">Akhiri &amp; Kumpulkan Ujian?</h4>
              <p class="text-xs text-slate-600 mt-1 leading-relaxed" id="cbt2FinishConfirmStats">
                Semua jawaban yang telah Anda pilih akan dikirimkan ke server.
              </p>
            </div>
          </div>
          <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
            <button type="button" id="cbt2FinishCancelBtn" class="px-3.5 py-2 text-xs font-semibold text-slate-700 bg-slate-100 hover:bg-slate-200 rounded-xl cursor-pointer">Kembali Mengerjakan</button>
            <button type="button" id="cbt2FinishConfirmBtn" class="px-4 py-2 text-xs font-bold text-white bg-emerald-600 hover:bg-emerald-700 rounded-xl cursor-pointer">Ya, Selesai Ujian</button>
          </div>
        </div>
      </div>
    </div>

    <!-- Finished Summary Box -->
    <div id="cbt2FinishedBox" class="hidden bg-white border border-emerald-200 rounded-xl overflow-hidden max-w-xl mx-auto shadow-sm">
      <div class="h-1 bg-gradient-to-r from-emerald-500 via-teal-500 to-cyan-500"></div>
      <div class="p-6 text-center space-y-3">
        <div class="w-12 h-12 rounded-2xl bg-emerald-50 text-emerald-600 mx-auto flex items-center justify-center">
          <i data-lucide="check-circle-2" class="w-7 h-7"></i>
        </div>
        <h3 class="text-lg font-bold text-slate-900" id="cbt2FinishTitle">Ujian Selesai</h3>
        <p class="text-xs text-slate-600" id="cbt2FinishSubtitle">Terima kasih telah mengerjakan ujian dengan jujur.</p>
        <div id="cbt2FinishScoreWrap" class="hidden rounded-xl bg-emerald-50 border border-emerald-200 py-3 px-4 inline-block">
          <div class="text-[11px] font-semibold uppercase text-emerald-700">Nilai Akhir Anda</div>
          <div class="text-2xl font-extrabold text-emerald-800 tabular-nums" id="cbt2FinishScoreVal">0</div>
        </div>
        <div class="pt-2 flex flex-wrap justify-center gap-2">
          <a href="index.php?menu=ujian-cbt-2-siswa-cbt" class="px-4 py-2 rounded-xl border border-slate-300 text-xs font-semibold text-slate-700 hover:bg-slate-50">Daftar Ujian</a>
          <a href="index.php?menu=ujian-cbt-2-siswa-nilai" class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold">Lihat Nilai &amp; Hasil</a>
        </div>
      </div>
    </div>

    <script>
      (function () {
        var btn = document.getElementById('cbt2StartBtn');
        if (!btn) return;

        var jadwalId = <?= (int)$selectedId ?>;
        var siswaId = <?= (int)$idSiswaInt ?>;
        var tabId = 'tab-' + Date.now() + '-' + Math.random().toString(36).slice(2, 8);
        var activeExam = null;
        var items = [];
        var curIdx = 0;
        var fontScale = 1.0;
        var navVisible = false;
        var timerHandle = null;
        var totalDurationSec = 0;
        var examEndMs = 0;
        var examArmedAtMs = 0;
        var elapsedSec = 0;
        var remainingSec = 0;
        var started = false;
        var hiddenAt = null;
        var baselineW = window.innerWidth;
        var JODOH_COLORS = ['#0d9488', '#4f46e5', '#d97706', '#e11d48', '#0284c7', '#7c3aed', '#059669', '#db2777'];
        var jodohRuntime = null;
        var EXAM_CHANNEL_NAME = 'cbt2_exam_channel';
        var EXAM_TAB_LOCK_KEY = 'cbt2.activeExamLock';
        var sleepStorageKey = 'cbt2.mobileSleep.' + String(siswaId) + '.' + String(jadwalId);
        var pageInstanceId = 'cbt2-page-' + Date.now() + '-' + Math.random().toString(36).slice(2, 8);
        var guardBannerTimer = null;
        var wakeLockSentinel = null;
        var lockChannel = null;
        var lockListenersAttached = false;
        var prevOverflow = '';
        var prevOverscroll = '';
        var blurTimer = null;

        function formatSleepDurationLabel(sec) {
          var s = Math.max(1, Math.floor(sec));
          if (s < 60) return s + ' detik';
          var m = Math.floor(s / 60);
          var rem = s % 60;
          return rem > 0 ? (m + ' menit ' + rem + ' detik (' + s + ' detik)') : (m + ' menit (' + s + ' detik)');
        }

        function requestCbt2WakeLock() {
          try {
            if (navigator.wakeLock && typeof navigator.wakeLock.request === 'function' && !document.hidden) {
              navigator.wakeLock.request('screen').then(function (s) {
                wakeLockSentinel = s;
              }).catch(function () {});
            }
          } catch (_) {}
        }

        function releaseCbt2WakeLock() {
          if (wakeLockSentinel) {
            try { wakeLockSentinel.release(); } catch (_) {}
            wakeLockSentinel = null;
          }
        }

        function showGuardNotice(msg, autoHideMs) {
          var banner = document.getElementById('cbt2GuardBanner');
          var textEl = document.getElementById('cbt2GuardBannerText');
          if (guardBannerTimer) {
            clearTimeout(guardBannerTimer);
            guardBannerTimer = null;
          }
          if (banner && textEl) {
            textEl.textContent = msg;
            banner.classList.remove('hidden');
            banner.classList.add('flex');
            if (autoHideMs && autoHideMs > 0) {
              guardBannerTimer = setTimeout(function () {
                guardBannerTimer = null;
                banner.classList.add('hidden');
                banner.classList.remove('flex');
              }, autoHideMs);
            }
          }
        }

        function onExamPopState() {
          if (!started) return;
          try {
            window.history.pushState({ cbt2ExamLock: true }, '', window.location.href);
          } catch (_) {}
          showGuardNotice('Layar ujian terkunci. Kirimkan jawaban terlebih dahulu melalui tombol Selesai Ujian untuk kembali normal.');
        }

        function onExamBeforeUnload(e) {
          if (!started) return;
          e.preventDefault();
          e.returnValue = 'Keluar dari halaman ujian akan menganggap ujian selesai.';
        }

        function onExamKeyDown(e) {
          if (!started) return;
          var target = e.target;
          var tag = target && target.tagName ? target.tagName.toUpperCase() : '';
          var isEditable = tag === 'INPUT' || tag === 'TEXTAREA' || Boolean(target && target.isContentEditable);
          var key = String(e.key || '').toLowerCase();
          if (
            e.key === 'Escape' ||
            e.key === 'F5' ||
            e.key === 'F11' ||
            e.key === 'F12' ||
            e.key === 'PrintScreen' ||
            (e.altKey && (e.key === 'ArrowLeft' || e.key === 'ArrowRight')) ||
            ((e.ctrlKey || e.metaKey) && ['r', 'w', 't', 'n', 'p', 'u', 's'].includes(key)) ||
            ((e.ctrlKey || e.metaKey) && e.shiftKey && ['i', 'j', 'c'].includes(key)) ||
            (!isEditable && (e.ctrlKey || e.metaKey) && ['c', 'v', 'x', 'a'].includes(key))
          ) {
            e.preventDefault();
            e.stopPropagation();
          }
        }

        function onExamContextMenu(e) {
          if (!started) return;
          var target = e.target;
          var tag = target && target.tagName ? target.tagName.toUpperCase() : '';
          if (tag === 'INPUT' || tag === 'TEXTAREA' || (target && target.isContentEditable)) return;
          e.preventDefault();
        }

        function onExamStoragePing(e) {
          if (!started || !e || e.key !== EXAM_TAB_LOCK_KEY || !e.newValue) return;
          try {
            var parsed = JSON.parse(e.newValue);
            if (parsed && Number(parsed.id_siswa) === Number(siswaId) && parsed.pageInstanceId !== pageInstanceId) {
              submitFinishExam('Terdeteksi membuka tab atau browser baru saat ujian berlangsung. Ujian dianggap selesai.');
            }
          } catch (_) {}
        }

        function onExamBlur() {
          if (!started) return;
          if (Date.now() < examArmedAtMs) return;
          if (isMobileDevice()) return;
          if (blurTimer) clearTimeout(blurTimer);
          blurTimer = setTimeout(function () {
            if (!started) return;
            var ae = document.activeElement;
            var tag = ae && ae.tagName ? ae.tagName.toUpperCase() : '';
            if (tag === 'SELECT') return;
            if (!document.hasFocus()) {
              submitFinishExam('Terdeteksi berpindah ke jendela atau browser baru saat ujian berlangsung. Ujian dianggap selesai.');
            }
          }, 500);
        }

        function recordMobileSleepStart() {
          if (hiddenAt) return;
          var now = Date.now();
          hiddenAt = now;
          try { localStorage.setItem(sleepStorageKey, String(now)); } catch (_) {}
        }

        function handleMobileResume() {
          if (!started) return;
          var sleepStart = hiddenAt;
          if (!sleepStart) {
            try {
              var saved = localStorage.getItem(sleepStorageKey);
              if (saved) {
                var parsed = Number(saved);
                if (isFinite(parsed) && parsed > 0) sleepStart = parsed;
              }
            } catch (_) {}
          }
          hiddenAt = null;
          try { localStorage.removeItem(sleepStorageKey); } catch (_) {}
          syncWallClock();
          if (sleepStart && remainingSec > 0) {
            var elapsedMs = Math.max(0, Date.now() - sleepStart);
            if (elapsedMs >= 800) {
              var sleepSec = Math.max(1, Math.floor(elapsedMs / 1000));
              showGuardNotice('Layar HP sempat nonaktif/sleep selama ' + formatSleepDurationLabel(sleepSec) + '. Ujian tetap dilanjutkan selama waktu masih tersedia.', 7000);
            }
            apiCall('cbt2_exam_sleep', {
              id_siswa: siswaId,
              id_jadwal: jadwalId,
              hidden_since_ms: null
            }).catch(function () {});
          }
          requestCbt2WakeLock();
        }

        function onExamPageHide(e) {
          if (isMobileDevice()) {
            if (started && Date.now() >= examArmedAtMs) {
              recordMobileSleepStart();
            }
            return;
          }
          if ((e && e.persisted) || !started) return;
          try {
            fetch('api.php?action=cbt2_exam_finish', {
              method: 'POST',
              credentials: 'same-origin',
              headers: { 'Content-Type': 'application/json', 'X-CBT2-Tab-Id': tabId },
              body: JSON.stringify({
                id_siswa: siswaId,
                id_jadwal: jadwalId,
                lama_ujian: formatLama(elapsedSec),
                reason: 'Terdeteksi menutup atau meninggalkan halaman ujian.'
              }),
              keepalive: true
            });
          } catch (_) {}
        }

        function attachExamLockListeners() {
          document.documentElement.classList.add('cbt-exam-locked');
          document.body.classList.add('cbt-exam-locked');
          if (typeof toggleSidebar === 'function') {
            try { toggleSidebar(false); } catch (_) {}
          }
          if (lockListenersAttached) return;
          lockListenersAttached = true;
          prevOverflow = document.body.style.overflow || '';
          prevOverscroll = document.documentElement.style.overscrollBehavior || '';
          document.body.style.overflow = 'hidden';
          document.documentElement.style.overscrollBehavior = 'none';
          requestCbt2WakeLock();
          try {
            window.history.pushState({ cbt2ExamLock: true }, '', window.location.href);
          } catch (_) {}
          try {
            localStorage.setItem(EXAM_TAB_LOCK_KEY, JSON.stringify({
              id_siswa: siswaId,
              id_jadwal: jadwalId,
              pageInstanceId: pageInstanceId,
              tabId: tabId,
              ts: Date.now()
            }));
          } catch (_) {}
          try {
            if (typeof BroadcastChannel !== 'undefined') {
              lockChannel = new BroadcastChannel(EXAM_CHANNEL_NAME);
              lockChannel.postMessage({
                type: 'EXAM_ACTIVE',
                id_siswa: siswaId,
                id_jadwal: jadwalId,
                pageInstanceId: pageInstanceId,
                tabId: tabId
              });
              lockChannel.onmessage = function (ev) {
                if (!started) return;
                var data = (ev && ev.data) || {};
                if (Number(data.id_siswa) !== Number(siswaId)) return;
                if ((data.pageInstanceId && data.pageInstanceId !== pageInstanceId) || (data.tabId && data.tabId !== tabId)) {
                  submitFinishExam('Terdeteksi berpindah ke tab atau browser baru saat ujian berlangsung. Ujian dianggap selesai.');
                }
              };
            }
          } catch (_) {}
          window.addEventListener('popstate', onExamPopState);
          window.addEventListener('beforeunload', onExamBeforeUnload);
          window.addEventListener('keydown', onExamKeyDown, true);
          document.addEventListener('contextmenu', onExamContextMenu);
          window.addEventListener('storage', onExamStoragePing);
          window.addEventListener('blur', onExamBlur);
          window.addEventListener('pagehide', onExamPageHide);
        }

        function detachExamLockListeners() {
          if (blurTimer) {
            clearTimeout(blurTimer);
            blurTimer = null;
          }
          if (guardBannerTimer) {
            clearTimeout(guardBannerTimer);
            guardBannerTimer = null;
          }
          hiddenAt = null;
          try { localStorage.removeItem(sleepStorageKey); } catch (_) {}
          releaseCbt2WakeLock();
          if (lockChannel) {
            try { lockChannel.close(); } catch (_) {}
            lockChannel = null;
          }
          try {
            var cur = localStorage.getItem(EXAM_TAB_LOCK_KEY);
            if (cur && cur.indexOf(pageInstanceId) !== -1) {
              localStorage.removeItem(EXAM_TAB_LOCK_KEY);
            }
          } catch (_) {}
          document.documentElement.classList.remove('cbt-exam-locked');
          document.body.classList.remove('cbt-exam-locked');
          if (lockListenersAttached) {
            lockListenersAttached = false;
            document.body.style.overflow = prevOverflow || '';
            document.documentElement.style.overscrollBehavior = prevOverscroll || '';
            window.removeEventListener('popstate', onExamPopState);
            window.removeEventListener('beforeunload', onExamBeforeUnload);
            window.removeEventListener('keydown', onExamKeyDown, true);
            document.removeEventListener('contextmenu', onExamContextMenu);
            window.removeEventListener('storage', onExamStoragePing);
            window.removeEventListener('blur', onExamBlur);
            window.removeEventListener('pagehide', onExamPageHide);
          }
        }

        function isMobileDevice() {
          var ua = (navigator && navigator.userAgent) ? navigator.userAgent : '';
          if (/Android|webOS|iPhone|iPad|iPod|BlackBerry|IEMobile|Opera Mini/i.test(ua)) return true;
          if (/Macintosh/i.test(ua) && (navigator.maxTouchPoints || 0) > 1) return true;
          var coarse = window.matchMedia ? window.matchMedia('(pointer: coarse)').matches : false;
          var minDim = Math.min(window.innerWidth || 0, (window.screen && window.screen.width) || 9999);
          return coarse && (navigator.maxTouchPoints || 0) > 0 && minDim <= 1024;
        }

        function isSplitScreenMobile() {
          if (!isMobileDevice()) return false;
          var availW = (window.screen && (window.screen.availWidth || window.screen.width)) || 0;
          var availH = (window.screen && (window.screen.availHeight || window.screen.height)) || 0;
          if (availW <= 0 || availH <= 0) return false;
          var innerW = window.innerWidth;
          var innerH = window.innerHeight;
          var outerW = window.outerWidth || innerW;
          var outerH = window.outerHeight || innerH;
          if (innerW < availW * 0.78 || outerW < availW * 0.78) return true;
          var ae = document.activeElement;
          var tag = ae && ae.tagName ? ae.tagName.toUpperCase() : '';
          var typing = tag === 'INPUT' || tag === 'TEXTAREA' || Boolean(ae && ae.isContentEditable);
          if (!typing && (innerH < availH * 0.64 || outerH < availH * 0.68)) return true;
          return false;
        }

        function redrawExamJodohSvg() {
          var jr = jodohRuntime;
          if (!jr || !jr.boardEl || !jr.svgEl || !document.body.contains(jr.boardEl)) return;
          var br = jr.boardEl.getBoundingClientRect();
          if (br.width <= 0 || br.height <= 0) return;
          jr.svgEl.setAttribute('viewBox', '0 0 ' + br.width + ' ' + br.height);
          jr.svgEl.setAttribute('width', String(br.width));
          jr.svgEl.setAttribute('height', String(br.height));
          while (jr.svgEl.firstChild) jr.svgEl.removeChild(jr.svgEl.firstChild);

          var ns = 'http://www.w3.org/2000/svg';
          var leftDots = jr.boardEl.querySelectorAll('[data-exam-dot="left"]');
          var rightDots = jr.boardEl.querySelectorAll('[data-exam-dot="right"]');

          Object.keys(jr.idxMap || {}).forEach(function (kStr) {
            var kIdx = parseInt(kStr, 10);
            var lDot = leftDots[kIdx];
            if (!lDot) return;
            var lr = lDot.getBoundingClientRect();
            var x1 = lr.left + lr.width / 2 - br.left;
            var y1 = lr.top + lr.height / 2 - br.top;
            var targets = Array.isArray(jr.idxMap[kStr]) ? jr.idxMap[kStr] : [];
            var color = JODOH_COLORS[kIdx % JODOH_COLORS.length];

            targets.forEach(function (rStr) {
              var rIdx = parseInt(rStr, 10);
              var rDot = rightDots[rIdx];
              if (!rDot) return;
              var rr = rDot.getBoundingClientRect();
              var x2 = rr.left + rr.width / 2 - br.left;
              var y2 = rr.top + rr.height / 2 - br.top;
              var dx = Math.max(28, Math.abs(x2 - x1) * 0.5);
              var d = 'M ' + x1 + ' ' + y1 + ' C ' + (x1 + dx) + ' ' + y1 + ', ' + (x2 - dx) + ' ' + y2 + ', ' + x2 + ' ' + y2;

              var hit = document.createElementNS(ns, 'path');
              hit.setAttribute('d', d);
              hit.setAttribute('fill', 'none');
              hit.setAttribute('stroke', 'transparent');
              hit.setAttribute('stroke-width', '14');
              hit.setAttribute('stroke-linecap', 'round');
              hit.style.pointerEvents = jr.drag ? 'none' : 'stroke';
              hit.style.cursor = 'pointer';
              hit.addEventListener('click', function () {
                var arr = Array.isArray(jr.idxMap[kStr]) ? jr.idxMap[kStr] : [];
                var filtered = arr.filter(function (v) { return v !== rStr; });
                if (filtered.length > 0) jr.idxMap[kStr] = filtered;
                else delete jr.idxMap[kStr];
                jr.commit();
              });

              var vis = document.createElementNS(ns, 'path');
              vis.setAttribute('d', d);
              vis.setAttribute('fill', 'none');
              vis.setAttribute('stroke', color);
              vis.setAttribute('stroke-width', '3');
              vis.setAttribute('stroke-linecap', 'round');

              var c1 = document.createElementNS(ns, 'circle');
              c1.setAttribute('cx', String(x1));
              c1.setAttribute('cy', String(y1));
              c1.setAttribute('r', '4');
              c1.setAttribute('fill', color);

              var c2 = document.createElementNS(ns, 'circle');
              c2.setAttribute('cx', String(x2));
              c2.setAttribute('cy', String(y2));
              c2.setAttribute('r', '4');
              c2.setAttribute('fill', color);

              jr.svgEl.appendChild(hit);
              jr.svgEl.appendChild(vis);
              jr.svgEl.appendChild(c1);
              jr.svgEl.appendChild(c2);
            });
          });

          if (jr.drag && jr.drag.moved) {
            var ds = jr.drag;
            var dxP = Math.max(24, Math.abs(ds.curX - ds.startX) * 0.45);
            var dP = ds.fromSide === 'left'
              ? 'M ' + ds.startX + ' ' + ds.startY + ' C ' + (ds.startX + dxP) + ' ' + ds.startY + ', ' + (ds.curX - dxP) + ' ' + ds.curY + ', ' + ds.curX + ' ' + ds.curY
              : 'M ' + ds.startX + ' ' + ds.startY + ' C ' + (ds.startX - dxP) + ' ' + ds.startY + ', ' + (ds.curX + dxP) + ' ' + ds.curY + ', ' + ds.curX + ' ' + ds.curY;
            var prev = document.createElementNS(ns, 'path');
            prev.setAttribute('d', dP);
            prev.setAttribute('fill', 'none');
            prev.setAttribute('stroke', ds.fromSide === 'left' ? JODOH_COLORS[ds.fromIdx % JODOH_COLORS.length] : '#0d9488');
            prev.setAttribute('stroke-width', '3');
            prev.setAttribute('stroke-dasharray', '6 4');
            prev.setAttribute('stroke-linecap', 'round');
            jr.svgEl.appendChild(prev);
          }
        }

        window.addEventListener('pointermove', function (ev) {
          var jr = jodohRuntime;
          if (!jr || !jr.drag || !jr.boardEl) return;
          var br = jr.boardEl.getBoundingClientRect();
          var cx = ev.clientX - br.left;
          var cy = ev.clientY - br.top;
          var dist = Math.hypot(cx - jr.drag.startX, cy - jr.drag.startY);
          jr.drag.curX = cx;
          jr.drag.curY = cy;
          if (dist > 6) jr.drag.moved = true;
          redrawExamJodohSvg();
        });

        window.addEventListener('pointerup', function (ev) {
          var jr = jodohRuntime;
          if (!jr || !jr.drag) return;
          var ds = jr.drag;
          jr.drag = null;

          if (!ds.moved) {
            if (!jr.activePick) {
              jr.activePick = { side: ds.fromSide, idx: ds.fromIdx };
            } else if (jr.activePick.side === ds.fromSide && jr.activePick.idx === ds.fromIdx) {
              jr.activePick = null;
            } else if (jr.activePick.side === ds.fromSide) {
              jr.activePick = { side: ds.fromSide, idx: ds.fromIdx };
            } else {
              var kI = ds.fromSide === 'left' ? ds.fromIdx : jr.activePick.idx;
              var rI = ds.fromSide === 'right' ? ds.fromIdx : jr.activePick.idx;
              jr.connect(kI, rI, true);
              return;
            }
            jr.rerender();
            return;
          }

          var under = document.elementFromPoint(ev.clientX, ev.clientY);
          var targetEl = under && under.closest ? under.closest('[data-exam-side][data-exam-idx]') : null;
          if (targetEl) {
            var tSide = targetEl.getAttribute('data-exam-side');
            var tIdx = parseInt(targetEl.getAttribute('data-exam-idx') || '-1', 10);
            if (tSide && tSide !== ds.fromSide && tIdx >= 0) {
              var kIdx = ds.fromSide === 'left' ? ds.fromIdx : tIdx;
              var rIdx = ds.fromSide === 'right' ? ds.fromIdx : tIdx;
              jr.connect(kIdx, rIdx, false);
              return;
            }
          }
          redrawExamJodohSvg();
        });

        window.addEventListener('resize', redrawExamJodohSvg);


        var heroWrap = document.getElementById('cbt2HeroWrap');
        var confirmBox = document.getElementById('cbt2ConfirmBox');
        var runnerBox = document.getElementById('cbt2RunnerBox');
        var finishedBox = document.getElementById('cbt2FinishedBox');
        var finishModal = document.getElementById('cbt2FinishConfirmModal');
        var startErr = document.getElementById('cbt2StartError');
        var guardBanner = document.getElementById('cbt2GuardBanner');
        var navPanel = document.getElementById('cbt2NavPanel');
        var questionCol = document.getElementById('cbt2QuestionCol');

        function jenisLabel(j) {
          if (j === 1) return 'Pilihan Ganda';
          if (j === 2) return 'PG Kompleks';
          if (j === 3) return 'Menjodohkan';
          if (j === 4) return 'Isian Singkat';
          if (j === 5) return 'Uraian / Esai';
          return 'Soal';
        }

        function formatClock(sec) {
          var s = Math.max(0, Math.floor(sec));
          var h = Math.floor(s / 3600);
          var m = Math.floor((s % 3600) / 60);
          var r = s % 60;
          var pad = function (n) { return String(n).padStart(2, '0'); };
          return h > 0 ? pad(h) + ':' + pad(m) + ':' + pad(r) : pad(m) + ':' + pad(r);
        }

        function formatLama(sec) {
          var s = Math.max(0, Math.floor(sec));
          var h = Math.floor(s / 3600);
          var m = Math.floor((s % 3600) / 60);
          var r = s % 60;
          var pad = function (n) { return String(n).padStart(2, '0'); };
          return pad(h) + ':' + pad(m) + ':' + pad(r);
        }

        function apiCall(action, payload) {
          return fetch('api.php?action=' + encodeURIComponent(action), {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
              'Content-Type': 'application/json',
              'X-CBT2-Tab-Id': tabId
            },
            body: JSON.stringify(payload)
          }).then(function (res) {
            return res.json().then(function (data) {
              if (!res.ok) {
                var err = new Error((data && data.error) ? data.error : 'Terjadi kesalahan server.');
                err.payload = data;
                err.status = res.status;
                throw err;
              }
              return data;
            });
          });
        }

        function isAnswered(it) {
          if (!it || !it.jawaban_siswa) return false;
          var v = String(it.jawaban_siswa).trim();
          return v !== '' && v !== '[]' && v !== '{}';
        }

        function saveAnswer(it, extra) {
          return apiCall('cbt2_exam_answer', Object.assign({
            id_soal_siswa: it.id_soal_siswa,
            id_siswa: siswaId,
            id_jadwal: jadwalId,
            jawaban_siswa: it.jawaban_siswa,
            jawaban_alias: it.jawaban_alias || '',
            soal_end: it.soal_end || 0,
            lama_ujian: formatLama(elapsedSec)
          }, extra || {})).catch(function (err) {
            if (err && err.payload && err.payload.autoFinished) {
              handleExamEnded({
                reason: err.message,
                nilai: err.payload.nilai || null
              });
            }
          });
        }

        function renderNav() {
          var grid = document.getElementById('cbt2NavGrid');
          var prog = document.getElementById('cbt2ProgressLabel');
          var badge = document.getElementById('cbt2ProgressBadge');
          var answered = items.filter(isAnswered).length;
          if (prog) prog.textContent = answered + ' / ' + items.length + ' terjawab';
          if (badge) badge.textContent = 'Daftar Soal (' + answered + '/' + items.length + ')';
          if (!grid) return;
          grid.innerHTML = '';
          items.forEach(function (it, idx) {
            var b = document.createElement('button');
            b.type = 'button';
            var ans = isAnswered(it);
            var ragu = Number(it.soal_end || 0) === 1;
            var cls = 'h-9 rounded-lg text-xs font-bold font-mono border transition-all cursor-pointer ';
            if (idx === curIdx) cls += 'ring-2 ring-teal-700 ring-offset-1 ';
            if (ragu) cls += 'bg-amber-400 border-amber-500 text-slate-900';
            else if (ans) cls += 'bg-teal-600 border-teal-700 text-white';
            else cls += 'bg-slate-50 border-slate-300 text-slate-700 hover:bg-slate-100';
            b.className = cls;
            b.textContent = String(idx + 1);
            b.addEventListener('click', function () {
              curIdx = idx;
              renderQuestion();
            });
            grid.appendChild(b);
          });
        }

        function cbt2ResolveImgSrc(src) {
          if (!src || typeof src !== 'string') return '';
          var s = src.trim();
          if (!s) return '';
          var mExpress = s.match(/^(?:\.?\/)?(?:sekolahku\/)?api\/media-library\/drive\/([A-Za-z0-9_-]{10,120})$/i);
          if (mExpress && mExpress[1]) return 'api.php?action=media_drive_file&id=' + encodeURIComponent(mExpress[1]);
          var mPhp = s.match(/^(?:\.?\/)?(?:sekolahku\/)?api\.php\?[^#]*action=media_drive_file&id=([A-Za-z0-9_-]{10,120})$/i);
          if (mPhp && mPhp[1]) return 'api.php?action=media_drive_file&id=' + encodeURIComponent(mPhp[1]);
          var mDrive = s.match(/^https?:\/\/(?:drive\.google\.com\/(?:file\/d\/|open\?id=|uc\?(?:[^#]*&)?id=|thumbnail\?(?:[^#]*&)?id=)|lh3\.googleusercontent\.com\/d\/)([A-Za-z0-9_-]{10,120})/i);
          if (mDrive && mDrive[1]) return 'api.php?action=media_drive_file&id=' + encodeURIComponent(mDrive[1]);
          return s;
        }

        function isSafeImgSrc(src) {
          var s = cbt2ResolveImgSrc(src);
          if (!s) return false;
          return /^data:image\/(png|jpe?g|gif|webp|bmp|svg\+xml);base64,/i.test(s)
            || /^https?:\/\//i.test(s)
            || /^api\.php\?[^#]*action=media_drive_file&id=[A-Za-z0-9_-]{10,120}$/i.test(s)
            || s.charAt(0) === '/';
        }

        var CBT2_BARE_LATEX_RE = /\\(?:frac|dfrac|tfrac|sqrt|sum|prod|int|lim|sin|cos|tan|log|ln|times|div|cdot|pm|mp|le|ge|leq|geq|neq|approx|infty|alpha|beta|gamma|delta|theta|pi|sigma|Delta|Omega|angle|perp|parallel|triangle|vec|hat|bar|overline|underline|begin|left|right|rightarrow|Rightarrow|Leftrightarrow|in|cup|cap|emptyset|text|circ)\b/;

        function cbt2RenderMathTextToFragment(text) {
          var frag = document.createDocumentFragment();
          var src = String(text || '');
          var re = /\$\$([\s\S]+?)\$\$|\\\[([\s\S]+?)\\\]|\\\(([\s\S]+?)\\\)|\$([^\$\n]+?)\$/g;
          var last = 0;
          var foundDelim = false;
          var m;
          while ((m = re.exec(src)) !== null) {
            foundDelim = true;
            if (m.index > last) {
              frag.appendChild(document.createTextNode(src.slice(last, m.index)));
            }
            var isDisplay = m[1] !== undefined || m[2] !== undefined;
            var expr = (m[1] !== undefined ? m[1] : (m[2] !== undefined ? m[2] : (m[3] !== undefined ? m[3] : m[4]))) || '';
            if (window.katex && typeof window.katex.renderToString === 'function') {
              var span = document.createElement(isDisplay ? 'div' : 'span');
              span.className = isDisplay ? 'my-1.5 overflow-x-auto text-center' : 'inline-block align-middle';
              try {
                span.innerHTML = window.katex.renderToString(expr.trim(), {
                  displayMode: isDisplay,
                  throwOnError: false,
                  trust: false
                });
              } catch (e) {
                span.textContent = m[0];
              }
              frag.appendChild(span);
            } else {
              frag.appendChild(document.createTextNode(m[0]));
            }
            last = re.lastIndex;
          }
          if (foundDelim) {
            if (last < src.length) {
              frag.appendChild(document.createTextNode(src.slice(last)));
            }
            return frag;
          }
          if (CBT2_BARE_LATEX_RE.test(src) && window.katex && typeof window.katex.renderToString === 'function') {
            var bareSpan = document.createElement('span');
            bareSpan.className = 'inline-block align-middle';
            try {
              bareSpan.innerHTML = window.katex.renderToString(src.trim(), {
                displayMode: false,
                throwOnError: false,
                trust: false
              });
              frag.appendChild(bareSpan);
              return frag;
            } catch (e) {}
          }
          frag.appendChild(document.createTextNode(src));
          return frag;
        }

        function cbt2RenderMathInEl(root) {
          if (!root || !window.katex || typeof window.katex.renderToString !== 'function') return;
          var walker = document.createTreeWalker(root, NodeFilter.SHOW_TEXT, null);
          var nodes = [];
          var n;
          while ((n = walker.nextNode())) {
            if (!n.nodeValue || !/[\$\\]/.test(n.nodeValue)) continue;
            var p = n.parentElement;
            if (p && (p.closest('.katex') || p.tagName === 'SCRIPT' || p.tagName === 'STYLE' || p.tagName === 'TEXTAREA' || p.tagName === 'OPTION')) continue;
            nodes.push(n);
          }
          nodes.forEach(function (tn) {
            var val = tn.nodeValue || '';
            if (!/\$\$[\s\S]+?\$\$|\\\[[\s\S]+?\\\]|\\\([\s\S]+?\\\)|\$[^\$\n]+?\$/.test(val) && !CBT2_BARE_LATEX_RE.test(val)) return;
            var frag = cbt2RenderMathTextToFragment(val);
            if (tn.parentNode) tn.parentNode.replaceChild(frag, tn);
          });
        }

        function renderQuestion() {
          if (!items.length) return;
          var it = items[curIdx];
          document.getElementById('cbt2SoalCounter').textContent = 'Soal ' + (curIdx + 1) + ' / ' + items.length;
          document.getElementById('cbt2JenisBadge').textContent = jenisLabel(Number(it.jenis_soal));
          var stem = document.getElementById('cbt2QuestionStem');
          stem.style.fontSize = Math.round(fontScale * 14) + 'px';
          stem.innerHTML = it.soal_html || '<em class="text-slate-400">(Teks soal kosong)</em>';
          if (isSafeImgSrc(it.file)) {
            var stemImgWrap = document.createElement('div');
            stemImgWrap.className = 'mt-3';
            var stemImg = document.createElement('img');
            stemImg.src = cbt2ResolveImgSrc(it.file);
            stemImg.alt = 'Gambar soal';
            stemImg.referrerPolicy = 'no-referrer';
            stemImg.className = 'max-h-72 max-w-full rounded-xl border border-slate-200 object-contain bg-slate-50';
            stemImgWrap.appendChild(stemImg);
            stem.appendChild(stemImgWrap);
          }

          var ragu = document.getElementById('cbt2RaguCheck');
          var isRaguNow = Number(it.soal_end) === 1;
          ragu.checked = isRaguNow;
          var raguLabel = document.getElementById('cbt2RaguLabel');
          var raguText = document.getElementById('cbt2RaguText');
          if (raguLabel) {
            raguLabel.className = 'px-4 py-2 text-xs font-semibold rounded-xl border inline-flex items-center gap-1.5 cursor-pointer select-none transition-colors ' + (isRaguNow ? 'bg-amber-100 border-amber-400 text-amber-900' : 'border-slate-300 text-slate-700');
          }
          if (raguText) {
            raguText.textContent = isRaguNow ? 'Ragu-ragu (Aktif)' : 'Tandai Ragu-ragu';
          }

          document.getElementById('cbt2PrevBtn').disabled = curIdx === 0;
          var isLastQ = curIdx >= items.length - 1;
          document.getElementById('cbt2NextBtn').classList.toggle('hidden', isLastQ);
          document.getElementById('cbt2FinishBtn').classList.toggle('hidden', !isLastQ);

          var area = document.getElementById('cbt2AnswerArea');
          area.innerHTML = '';
          area.style.fontSize = Math.round(fontScale * 13) + 'px';

          var allOpts = [
            { key: 'A', alias: it.opsi_alias_a || 'A', text: it.opsi_a || '', image: it.file_a || '' },
            { key: 'B', alias: it.opsi_alias_b || 'B', text: it.opsi_b || '', image: it.file_b || '' },
            { key: 'C', alias: it.opsi_alias_c || 'C', text: it.opsi_c || '', image: it.file_c || '' },
            { key: 'D', alias: it.opsi_alias_d || 'D', text: it.opsi_d || '', image: it.file_d || '' },
            { key: 'E', alias: it.opsi_alias_e || 'E', text: it.opsi_e || '', image: it.file_e || '' }
          ].filter(function (o) {
            return (o.text && String(o.text).trim() !== '') || isSafeImgSrc(o.image);
          });

          var jType = Number(it.jenis_soal || 1);
          if (jType === 1) {
            allOpts.forEach(function (o, optIdx) {
              var displayLetter = String.fromCharCode(65 + optIdx);
              var active = String(it.jawaban_siswa || '').toUpperCase() === o.key;
              var lbl = document.createElement('label');
              lbl.className = 'w-full text-left p-3.5 rounded-lg border flex items-start gap-3 transition-colors cursor-pointer ' + (active ? 'border-teal-700 bg-teal-50 text-teal-950 font-medium' : 'border-slate-200 hover:bg-slate-50 text-slate-800');
              var radio = document.createElement('input');
              radio.type = 'radio';
              radio.name = 'cbt2_pg_' + it.id_soal_siswa;
              radio.value = o.key;
              radio.checked = active;
              radio.className = 'sr-only';
              radio.addEventListener('change', function () {
                it.jawaban_siswa = o.key;
                it.jawaban_alias = displayLetter;
                renderQuestion();
                saveAnswer(it);
              });
              var badge = document.createElement('span');
              badge.className = 'w-7 h-7 rounded-full flex items-center justify-center font-mono text-xs font-bold shrink-0 ' + (active ? 'bg-teal-700 text-white' : 'bg-slate-100 text-slate-700');
              badge.textContent = displayLetter;
              var body = document.createElement('div');
              body.className = 'min-w-0 flex-1 space-y-2';
              if (o.text && String(o.text).trim() !== '') {
                var txt = document.createElement('div');
                txt.className = 'text-sm leading-relaxed';
                txt.innerHTML = o.text;
                body.appendChild(txt);
              }
              if (isSafeImgSrc(o.image)) {
                var oImg = document.createElement('img');
                oImg.src = cbt2ResolveImgSrc(o.image);
                oImg.alt = 'Gambar opsi ' + displayLetter;
                oImg.referrerPolicy = 'no-referrer';
                oImg.className = 'max-h-40 max-w-full rounded-lg border border-slate-200 object-contain bg-white';
                body.appendChild(oImg);
              }
              lbl.appendChild(radio);
              lbl.appendChild(badge);
              lbl.appendChild(body);
              area.appendChild(lbl);
            });
          } else if (jType === 2) {
            var selectedArr = [];
            try { selectedArr = JSON.parse(it.jawaban_siswa || '[]'); } catch (e) { selectedArr = []; }
            if (!Array.isArray(selectedArr)) selectedArr = [];
            allOpts.forEach(function (o) {
              var checked = selectedArr.indexOf(o.key) >= 0;
              var lbl = document.createElement('label');
              lbl.className = 'w-full p-3.5 rounded-lg border flex items-start gap-3 cursor-pointer ' + (checked ? 'border-teal-700 bg-teal-50' : 'border-slate-200 hover:bg-slate-50');
              var cb = document.createElement('input');
              cb.type = 'checkbox';
              cb.checked = checked;
              cb.className = 'rounded text-teal-700 mt-1 shrink-0';
              cb.addEventListener('change', function () {
                var next = selectedArr.slice();
                if (cb.checked && next.indexOf(o.key) < 0) next.push(o.key);
                if (!cb.checked) next = next.filter(function (x) { return x !== o.key; });
                it.jawaban_siswa = JSON.stringify(next);
                renderQuestion();
                saveAnswer(it);
              });
              var body = document.createElement('div');
              body.className = 'min-w-0 flex-1 space-y-2';
              var txt = document.createElement('div');
              txt.className = 'text-sm text-slate-800 leading-relaxed';
              txt.innerHTML = '<strong>' + o.key + '.</strong> ' + (o.text || '');
              body.appendChild(txt);
              if (isSafeImgSrc(o.image)) {
                var oImg2 = document.createElement('img');
                oImg2.src = cbt2ResolveImgSrc(o.image);
                oImg2.alt = 'Gambar opsi ' + o.key;
                oImg2.referrerPolicy = 'no-referrer';
                oImg2.className = 'max-h-40 max-w-full rounded-lg border border-slate-200 object-contain bg-white';
                body.appendChild(oImg2);
              }
              lbl.appendChild(cb);
              lbl.appendChild(body);
              area.appendChild(lbl);
            });
          } else {
            if (allOpts.length > 0) {
              var refGrid = document.createElement('div');
              refGrid.className = 'grid grid-cols-1 sm:grid-cols-2 gap-2 pb-2';
              allOpts.forEach(function (o) {
                var card = document.createElement('div');
                card.className = 'p-2.5 rounded-lg border border-slate-200 bg-slate-50/80 flex items-start gap-2.5 text-xs text-slate-700';
                var badge = document.createElement('span');
                badge.className = 'w-6 h-6 rounded-md bg-white border border-slate-200 flex items-center justify-center font-mono font-bold text-slate-600 shrink-0';
                badge.textContent = o.key;
                var body = document.createElement('div');
                body.className = 'min-w-0 flex-1 space-y-1.5';
                if (o.text && String(o.text).trim() !== '') {
                  var tx = document.createElement('div');
                  tx.className = 'leading-relaxed';
                  tx.innerHTML = o.text;
                  body.appendChild(tx);
                }
                if (isSafeImgSrc(o.image)) {
                  var im = document.createElement('img');
                  im.src = cbt2ResolveImgSrc(o.image);
                  im.alt = 'Gambar opsi ' + o.key;
                  im.referrerPolicy = 'no-referrer';
                  im.className = 'max-h-32 max-w-full rounded-lg border border-slate-200 object-contain bg-white';
                  body.appendChild(im);
                }
                card.appendChild(badge);
                card.appendChild(body);
                refGrid.appendChild(card);
              });
              area.appendChild(refGrid);
            }

            if (jType === 3) {
              var jod = it.jodohkan_data || { jawaban: {} };
              var rawKiri = Array.isArray(jod.kiri) ? jod.kiri : [];
              var rawKanan = Array.isArray(jod.kanan) ? jod.kanan : [];
              var rowsMap = jod.jawaban || {};
              var hasArrays = rawKiri.length > 0 && rawKanan.length > 0;
              var legacyKeys = !hasArrays ? Object.keys(rowsMap) : [];
              var legacyRights = [];
              if (!hasArrays) {
                legacyKeys.forEach(function (rk) {
                  (rowsMap[rk] || []).forEach(function (rv) {
                    if (legacyRights.indexOf(rv) < 0) legacyRights.push(rv);
                  });
                });
              }

              var kiriList = hasArrays ? rawKiri : legacyKeys;
              var kananList = hasArrays ? rawKanan : legacyRights;

              var rawActualMap = {};
              try { rawActualMap = JSON.parse(it.jawaban_siswa || '{}'); } catch (e) { rawActualMap = {}; }
              if (!rawActualMap || typeof rawActualMap !== 'object' || Array.isArray(rawActualMap)) rawActualMap = {};

              if (kiriList.length === 0 || kananList.length === 0) {
                jodohRuntime = null;
                var emptyMsg = document.createElement('div');
                emptyMsg.className = 'text-xs text-slate-500 p-3 rounded-lg border border-slate-200 bg-slate-50';
                emptyMsg.textContent = 'Data pasangan menjodohkan belum tersedia.';
                area.appendChild(emptyMsg);
              } else {
                var initIdxMap = {};
                if (hasArrays) {
                  initIdxMap = rawActualMap;
                } else {
                  legacyKeys.forEach(function (kl, kIdx) {
                    var vals = Array.isArray(rawActualMap[kl]) ? rawActualMap[kl] : [];
                    var mapped = vals.map(function (v) { return String(legacyRights.indexOf(v)); }).filter(function (s) { return s !== '-1'; });
                    if (mapped.length > 0) initIdxMap[String(kIdx)] = mapped;
                  });
                }

                var allowMultiJ = String(jod.type || '1') === '2';
                var jodohWrap = document.createElement('div');
                jodohWrap.className = 'space-y-3';

                var headerBar = document.createElement('div');
                headerBar.className = 'flex flex-wrap items-center justify-between gap-2 bg-slate-50/90 border border-slate-200 rounded-xl px-3 py-2';
                var instr = document.createElement('div');
                instr.className = 'text-xs text-slate-700 font-medium inline-flex items-center gap-1.5';
                instr.textContent = allowMultiJ
                  ? 'Tarik garis dari titik kiri ke titik kanan (bisa lebih dari satu garis) atau klik titik bergantian. Klik garis untuk memutus.'
                  : 'Tarik garis dari titik kiri ke titik kanan atau klik titik bergantian. Klik garis untuk memutus.';
                var resetBtn = document.createElement('button');
                resetBtn.type = 'button';
                resetBtn.className = 'px-2.5 py-1 text-[11px] font-semibold bg-white hover:bg-rose-50 text-rose-700 border border-rose-200 rounded-lg cursor-pointer shrink-0';
                resetBtn.textContent = 'Reset Garis';
                headerBar.appendChild(instr);
                headerBar.appendChild(resetBtn);
                jodohWrap.appendChild(headerBar);

                var boardEl = document.createElement('div');
                boardEl.className = 'relative grid grid-cols-2 gap-x-10 sm:gap-x-20 items-start select-none';
                var svgEl = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
                svgEl.setAttribute('class', 'pointer-events-none absolute inset-0 w-full h-full overflow-visible z-10');
                boardEl.appendChild(svgEl);

                var leftCol = document.createElement('div');
                leftCol.className = 'space-y-2.5 z-20';
                var leftHdr = document.createElement('div');
                leftHdr.className = 'text-[11px] font-bold uppercase tracking-wide text-slate-500 px-1';
                leftHdr.textContent = 'Pernyataan';
                leftCol.appendChild(leftHdr);
                var leftRows = document.createElement('div');
                leftRows.className = 'space-y-2.5';
                leftCol.appendChild(leftRows);

                var rightCol = document.createElement('div');
                rightCol.className = 'space-y-2.5 z-20';
                var rightHdr = document.createElement('div');
                rightHdr.className = 'text-[11px] font-bold uppercase tracking-wide text-slate-500 px-1 text-right';
                rightHdr.textContent = 'Pasangan';
                rightCol.appendChild(rightHdr);
                var rightRows = document.createElement('div');
                rightRows.className = 'space-y-2.5';
                rightCol.appendChild(rightRows);

                boardEl.appendChild(leftCol);
                boardEl.appendChild(rightCol);
                jodohWrap.appendChild(boardEl);

                var pickHint = document.createElement('div');
                pickHint.className = 'hidden text-[11px] font-medium text-teal-800 bg-teal-50 border border-teal-200 rounded-lg px-2.5 py-1.5';
                jodohWrap.appendChild(pickHint);

                area.appendChild(jodohWrap);

                var stateObj = {
                  boardEl: boardEl,
                  svgEl: svgEl,
                  idxMap: initIdxMap,
                  drag: null,
                  activePick: null,
                  connect: function (kIdx, rIdx, isToggleClick) {
                    var kKey = String(kIdx);
                    var rKey = String(rIdx);
                    var prev = Array.isArray(stateObj.idxMap[kKey]) ? stateObj.idxMap[kKey] : [];
                    if (allowMultiJ) {
                      if (isToggleClick && prev.indexOf(rKey) >= 0) {
                        var flt = prev.filter(function (v) { return v !== rKey; });
                        if (flt.length > 0) stateObj.idxMap[kKey] = flt;
                        else delete stateObj.idxMap[kKey];
                      } else if (prev.indexOf(rKey) < 0) {
                        stateObj.idxMap[kKey] = prev.concat([rKey]);
                      }
                    } else {
                      if (isToggleClick && prev.length === 1 && prev[0] === rKey) {
                        delete stateObj.idxMap[kKey];
                      } else {
                        stateObj.idxMap[kKey] = [rKey];
                      }
                    }
                    stateObj.activePick = null;
                    stateObj.commit();
                  },
                  commit: function () {
                    var saveObj = {};
                    if (hasArrays) {
                      saveObj = stateObj.idxMap;
                    } else {
                      Object.keys(stateObj.idxMap).forEach(function (kIdxStr) {
                        var kl = legacyKeys[parseInt(kIdxStr, 10)];
                        if (!kl) return;
                        var vals = (stateObj.idxMap[kIdxStr] || [])
                          .map(function (rIdxStr) { return legacyRights[parseInt(rIdxStr, 10)]; })
                          .filter(function (v) { return typeof v === 'string'; });
                        if (vals.length > 0) saveObj[kl] = vals;
                      });
                    }
                    it.jawaban_siswa = JSON.stringify(saveObj);
                    stateObj.rerender();
                    renderNav();
                    saveAnswer(it);
                  },
                  rerender: function () {
                    leftRows.innerHTML = '';
                    rightRows.innerHTML = '';

                    if (stateObj.activePick) {
                      pickHint.textContent = stateObj.activePick.side === 'left'
                        ? ('Pernyataan #' + (stateObj.activePick.idx + 1) + ' dipilih — klik item pasangan di sisi kanan untuk menarik garis.')
                        : ('Pasangan ' + String.fromCharCode(65 + (stateObj.activePick.idx % 26)) + ' dipilih — klik pernyataan di sisi kiri untuk menarik garis.');
                      pickHint.classList.remove('hidden');
                    } else {
                      pickHint.classList.add('hidden');
                    }

                    var rightColors = {};
                    kiriList.forEach(function (_, kIdx) {
                      var arr = Array.isArray(stateObj.idxMap[String(kIdx)]) ? stateObj.idxMap[String(kIdx)] : [];
                      arr.forEach(function (rStr) {
                        if (!rightColors[rStr]) rightColors[rStr] = JODOH_COLORS[kIdx % JODOH_COLORS.length];
                      });
                    });

                    function startDragDot(ev, side, idx, dotBtn) {
                      if (ev.button !== 0 && ev.pointerType === 'mouse') return;
                      ev.preventDefault();
                      var br = boardEl.getBoundingClientRect();
                      var dr = dotBtn.getBoundingClientRect();
                      stateObj.drag = {
                        fromSide: side,
                        fromIdx: idx,
                        startX: dr.left + dr.width / 2 - br.left,
                        startY: dr.top + dr.height / 2 - br.top,
                        curX: ev.clientX - br.left,
                        curY: ev.clientY - br.top,
                        moved: false
                      };
                    }

                    kiriList.forEach(function (kLabel, kIdx) {
                      var color = JODOH_COLORS[kIdx % JODOH_COLORS.length];
                      var isLinked = Array.isArray(stateObj.idxMap[String(kIdx)]) && stateObj.idxMap[String(kIdx)].length > 0;
                      var isPicked = stateObj.activePick && stateObj.activePick.side === 'left' && stateObj.activePick.idx === kIdx;

                      var card = document.createElement('div');
                      card.setAttribute('data-exam-side', 'left');
                      card.setAttribute('data-exam-idx', String(kIdx));
                      card.style.touchAction = 'none';
                      card.style.borderColor = (isPicked || isLinked) ? color : '#e2e8f0';
                      card.className = 'rounded-xl border bg-white p-2.5 sm:p-3 shadow-xs flex items-center justify-between gap-2 transition-all ' + (isPicked ? 'ring-2 ring-teal-500/40' : 'hover:border-slate-300');

                      var body = document.createElement('div');
                      body.className = 'min-w-0 flex-1 space-y-1';
                      var topRow = document.createElement('div');
                      topRow.className = 'flex items-center justify-between gap-1';
                      var badge = document.createElement('span');
                      badge.className = 'inline-flex items-center justify-center w-5 h-5 rounded-md text-[10px] font-mono font-bold text-white shrink-0';
                      badge.style.backgroundColor = color;
                      badge.textContent = String(kIdx + 1);
                      topRow.appendChild(badge);
                      if (isLinked) {
                        var cutBtn = document.createElement('button');
                        cutBtn.type = 'button';
                        cutBtn.className = 'px-1.5 py-0.5 text-[10px] font-semibold text-rose-600 hover:bg-rose-50 rounded cursor-pointer';
                        cutBtn.textContent = 'Putus';
                        cutBtn.addEventListener('pointerdown', function (e) { e.stopPropagation(); });
                        cutBtn.addEventListener('click', function (e) {
                          e.stopPropagation();
                          delete stateObj.idxMap[String(kIdx)];
                          stateObj.commit();
                        });
                        topRow.appendChild(cutBtn);
                      }
                      var lbl = document.createElement('div');
                      lbl.className = 'text-xs sm:text-sm font-medium text-slate-900 leading-snug break-words overflow-x-auto max-w-full';
                      lbl.appendChild(cbt2RenderMathTextToFragment(String(kLabel || '')));
                      body.appendChild(topRow);
                      body.appendChild(lbl);

                      var dot = document.createElement('button');
                      dot.type = 'button';
                      dot.setAttribute('data-exam-dot', 'left');
                      dot.setAttribute('data-exam-side', 'left');
                      dot.setAttribute('data-exam-idx', String(kIdx));
                      dot.style.touchAction = 'none';
                      dot.style.borderColor = color;
                      dot.style.backgroundColor = (isLinked || isPicked) ? color : '#ffffff';
                      dot.className = 'w-5 h-5 rounded-full border-2 shrink-0 flex items-center justify-center shadow-xs hover:scale-110 transition-transform cursor-crosshair';
                      var inner = document.createElement('span');
                      inner.className = 'w-2 h-2 rounded-full ' + ((isLinked || isPicked) ? 'bg-white' : 'bg-slate-300');
                      dot.appendChild(inner);

                      dot.addEventListener('pointerdown', function (e) {
                        e.stopPropagation();
                        startDragDot(e, 'left', kIdx, dot);
                      });
                      card.addEventListener('pointerdown', function (e) {
                        startDragDot(e, 'left', kIdx, dot);
                      });

                      card.appendChild(body);
                      card.appendChild(dot);
                      leftRows.appendChild(card);
                    });

                    kananList.forEach(function (rLabel, rIdx) {
                      var matchedColor = rightColors[String(rIdx)] || '';
                      var isPicked = stateObj.activePick && stateObj.activePick.side === 'right' && stateObj.activePick.idx === rIdx;

                      var card = document.createElement('div');
                      card.setAttribute('data-exam-side', 'right');
                      card.setAttribute('data-exam-idx', String(rIdx));
                      card.style.touchAction = 'none';
                      card.style.borderColor = isPicked ? '#0d9488' : (matchedColor || '#e2e8f0');
                      card.className = 'rounded-xl border bg-white p-2.5 sm:p-3 shadow-xs flex items-center justify-between gap-2 transition-all ' + (isPicked ? 'ring-2 ring-teal-500/40' : 'hover:border-slate-300');

                      var dot = document.createElement('button');
                      dot.type = 'button';
                      dot.setAttribute('data-exam-dot', 'right');
                      dot.setAttribute('data-exam-side', 'right');
                      dot.setAttribute('data-exam-idx', String(rIdx));
                      dot.style.touchAction = 'none';
                      dot.style.borderColor = matchedColor || '#0d9488';
                      dot.style.backgroundColor = (matchedColor || isPicked) ? (matchedColor || '#0d9488') : '#ffffff';
                      dot.className = 'w-5 h-5 rounded-full border-2 shrink-0 flex items-center justify-center shadow-xs hover:scale-110 transition-transform cursor-crosshair';
                      var inner = document.createElement('span');
                      inner.className = 'w-2 h-2 rounded-full ' + ((matchedColor || isPicked) ? 'bg-white' : 'bg-slate-300');
                      dot.appendChild(inner);

                      var body = document.createElement('div');
                      body.className = 'min-w-0 flex-1 space-y-1';
                      var badge = document.createElement('span');
                      badge.className = 'inline-flex items-center justify-center px-1.5 h-5 rounded-md text-[10px] font-mono font-bold bg-slate-100 text-slate-700';
                      badge.textContent = String.fromCharCode(65 + (rIdx % 26));
                      var lbl = document.createElement('div');
                      lbl.className = 'text-xs sm:text-sm font-medium text-slate-900 leading-snug break-words overflow-x-auto max-w-full';
                      lbl.appendChild(cbt2RenderMathTextToFragment(String(rLabel || '')));
                      body.appendChild(badge);
                      body.appendChild(lbl);

                      dot.addEventListener('pointerdown', function (e) {
                        e.stopPropagation();
                        startDragDot(e, 'right', rIdx, dot);
                      });
                      card.addEventListener('pointerdown', function (e) {
                        startDragDot(e, 'right', rIdx, dot);
                      });

                      card.appendChild(dot);
                      card.appendChild(body);
                      rightRows.appendChild(card);
                    });

                    cbt2RenderMathInEl(boardEl);
                    window.requestAnimationFrame(redrawExamJodohSvg);
                  }
                };

                resetBtn.addEventListener('click', function () {
                  stateObj.idxMap = {};
                  stateObj.activePick = null;
                  stateObj.commit();
                });

                jodohRuntime = stateObj;
                stateObj.rerender();
              }
            } else if (jType === 4) {
              var inp = document.createElement('input');
              inp.type = 'text';
              inp.value = it.jawaban_siswa || '';
              inp.placeholder = 'Tulis jawaban singkat di sini...';
              inp.className = 'w-full max-w-md px-3.5 py-2.5 text-sm border border-slate-300 rounded-lg focus:ring-2 focus:ring-teal-600 focus:outline-none';
              inp.addEventListener('input', function () {
                it.jawaban_siswa = inp.value;
              });
              inp.addEventListener('change', function () {
                renderNav();
                saveAnswer(it);
              });
              area.appendChild(inp);
            } else {
              var ta = document.createElement('textarea');
              ta.rows = 5;
              ta.value = it.jawaban_siswa || '';
              ta.placeholder = 'Tuliskan langkah penyelesaian dan jawaban uraian Anda...';
              ta.className = 'w-full px-3.5 py-2.5 text-sm border border-slate-300 rounded-lg focus:ring-2 focus:ring-teal-600 focus:outline-none';
              ta.addEventListener('input', function () {
                it.jawaban_siswa = ta.value;
              });
              ta.addEventListener('change', function () {
                renderNav();
                saveAnswer(it);
              });
              area.appendChild(ta);
            }
          }

          renderNav();
          cbt2RenderMathInEl(stem);
          cbt2RenderMathInEl(area);
        }

        function closeFinishConfirm() {
          finishModal.classList.add('hidden');
          finishModal.classList.remove('flex');
        }

        function handleExamEnded(info) {
          started = false;
          closeFinishConfirm();
          detachExamLockListeners();
          if (timerHandle) {
            clearInterval(timerHandle);
            timerHandle = null;
          }
          runnerBox.classList.add('hidden');
          confirmBox.classList.add('hidden');
          if (heroWrap) heroWrap.classList.remove('hidden');
          finishedBox.classList.remove('hidden');
          var finConfirmBtn = document.getElementById('cbt2FinishConfirmBtn');
          if (finConfirmBtn) {
            finConfirmBtn.disabled = false;
            finConfirmBtn.textContent = 'Ya, Selesai Ujian';
          }
          try { window.scrollTo(0, 0); } catch (_) {}

          var title = document.getElementById('cbt2FinishTitle');
          var sub = document.getElementById('cbt2FinishSubtitle');
          var scoreWrap = document.getElementById('cbt2FinishScoreWrap');
          var scoreVal = document.getElementById('cbt2FinishScoreVal');
          if (info && info.reason) {
            title.textContent = 'Ujian Berakhir Otomatis';
            sub.textContent = info.reason;
          } else {
            title.textContent = 'Ujian Berhasil Diselesaikan';
            sub.textContent = 'Seluruh jawaban Anda telah tersimpan ke server.';
          }
          if (activeExam && Number(activeExam.jadwal.hasil_tampil) === 1 && info && info.total_nilai !== undefined) {
            scoreWrap.classList.remove('hidden');
            scoreVal.textContent = Number(info.total_nilai || 0).toFixed(2);
          }
        }

        function submitFinishExam(reason) {
          if (!started && !reason) return;
          started = false;
          return apiCall('cbt2_exam_finish', {
            id_siswa: siswaId,
            id_jadwal: jadwalId,
            lama_ujian: formatLama(elapsedSec),
            reason: reason || ''
          }).then(function (data) {
            handleExamEnded(data);
          }).catch(function () {
            handleExamEnded({ reason: reason || '' });
          });
        }

        function requestFinishConfirm() {
          if (!started) return;
          var answered = items.filter(isAnswered).length;
          var statsEl = document.getElementById('cbt2FinishConfirmStats');
          if (statsEl) {
            statsEl.textContent = 'Anda telah menjawab ' + answered + ' dari ' + items.length + ' soal. Pastikan semua jawaban sudah terisi sebelum mengakhiri ujian.';
          }
          finishModal.classList.remove('hidden');
          finishModal.classList.add('flex');
        }

        document.getElementById('cbt2PrevBtn').addEventListener('click', function () {
          if (curIdx > 0) {
            curIdx--;
            renderQuestion();
            if (runnerBox) runnerBox.scrollTop = 0;
          }
        });
        document.getElementById('cbt2NextBtn').addEventListener('click', function () {
          if (curIdx < items.length - 1) {
            curIdx++;
            renderQuestion();
            if (runnerBox) runnerBox.scrollTop = 0;
          }
        });
        document.getElementById('cbt2RaguCheck').addEventListener('change', function (e) {
          if (!items.length) return;
          var checked = !!e.target.checked;
          items[curIdx].soal_end = checked ? 1 : 0;
          var raguLabel = document.getElementById('cbt2RaguLabel');
          var raguText = document.getElementById('cbt2RaguText');
          if (raguLabel) {
            raguLabel.className = 'px-4 py-2 text-xs font-semibold rounded-xl border inline-flex items-center gap-1.5 cursor-pointer select-none transition-colors ' + (checked ? 'bg-amber-100 border-amber-400 text-amber-900' : 'border-slate-300 text-slate-700');
          }
          if (raguText) {
            raguText.textContent = checked ? 'Ragu-ragu (Aktif)' : 'Tandai Ragu-ragu';
          }
          renderNav();
          saveAnswer(items[curIdx]);
        });
        document.getElementById('cbt2FontDown').addEventListener('click', function () {
          fontScale = Math.max(0.85, fontScale - 0.1);
          renderQuestion();
        });
        document.getElementById('cbt2FontUp').addEventListener('click', function () {
          fontScale = Math.min(1.4, fontScale + 0.1);
          renderQuestion();
        });
        function applyNavPanelState() {
          if (navPanel) {
            navPanel.classList.toggle('hidden', !navVisible);
          }
          if (questionCol) {
            questionCol.className = (navVisible ? 'lg:col-span-8' : 'lg:col-span-12') + ' bg-white border border-slate-200/90 rounded-2xl shadow-sm p-5 sm:p-6 md:p-7 space-y-5';
          }
        }
        applyNavPanelState();
        var toggleNavBtn = document.getElementById('cbt2ToggleNavBtn');
        if (toggleNavBtn) {
          toggleNavBtn.addEventListener('click', function () {
            navVisible = !navVisible;
            applyNavPanelState();
          });
        }
        var finishSidebarBtn = document.getElementById('cbt2FinishSidebarBtn');
        if (finishSidebarBtn) {
          finishSidebarBtn.addEventListener('click', requestFinishConfirm);
        }
        document.getElementById('cbt2FinishBtn').addEventListener('click', requestFinishConfirm);
        document.getElementById('cbt2FinishCancelBtn').addEventListener('click', closeFinishConfirm);
        document.getElementById('cbt2FinishConfirmBtn').addEventListener('click', function () {
          var btnConfirm = document.getElementById('cbt2FinishConfirmBtn');
          if (btnConfirm) {
            btnConfirm.disabled = true;
            btnConfirm.textContent = 'Menyimpan...';
          }
          submitFinishExam('');
        });
        document.getElementById('cbt2GuardClose').addEventListener('click', function () {
          if (guardBannerTimer) {
            clearTimeout(guardBannerTimer);
            guardBannerTimer = null;
          }
          guardBanner.classList.add('hidden');
          guardBanner.classList.remove('flex');
        });

        function syncWallClock() {
          if (!started || !examEndMs) return;
          remainingSec = Math.max(0, Math.ceil((examEndMs - Date.now()) / 1000));
          elapsedSec = Math.max(0, totalDurationSec - remainingSec);
          var clockEl = document.getElementById('cbt2TimerText');
          if (clockEl) clockEl.textContent = formatClock(remainingSec);
          if (remainingSec <= 0) {
            submitFinishExam('Waktu ujian telah habis.');
          }
        }

        btn.addEventListener('click', function () {
          startErr.classList.add('hidden');
          btn.disabled = true;
          var oldText = btn.textContent;
          btn.textContent = 'Memuat Soal Ujian...';
          var tokInput = document.getElementById('cbt2TokenInput');
          var tokenVal = tokInput ? tokInput.value.trim() : '';

          apiCall('cbt2_exam_start', {
            id_siswa: siswaId,
            id_jadwal: jadwalId,
            token: tokenVal
          }).then(function (data) {
            activeExam = data;
            items = Array.isArray(data.items) ? data.items : [];
            if (items.length === 0) {
              throw new Error('Belum ada butir soal aktif di bank soal ujian ini.');
            }
            curIdx = 0;
            started = true;
            navVisible = false;
            applyNavPanelState();
            baselineW = window.innerWidth;
            var totalMins = Number(data.jadwal.durasi_ujian || 60);
            totalDurationSec = Math.max(60, totalMins * 60);
            elapsedSec = 0;
            if (data.durasi && data.durasi.lama_ujian) {
              var parts = String(data.durasi.lama_ujian).split(':').map(Number);
              if (parts.length === 3) {
                elapsedSec = Math.min(totalDurationSec - 1, Math.max(0, (parts[0] * 3600) + (parts[1] * 60) + parts[2]));
              }
            }
            remainingSec = Math.max(1, totalDurationSec - elapsedSec);
            examEndMs = Date.now() + (remainingSec * 1000);
            examArmedAtMs = Date.now() + 1200;
            if (heroWrap) heroWrap.classList.add('hidden');
            confirmBox.classList.add('hidden');
            runnerBox.classList.remove('hidden');
            runnerBox.scrollTop = 0;
            try { window.scrollTo(0, 0); } catch (_) {}
            attachExamLockListeners();
            renderQuestion();

            document.getElementById('cbt2TimerText').textContent = formatClock(remainingSec);
            if (timerHandle) clearInterval(timerHandle);
            timerHandle = setInterval(syncWallClock, 1000);
          }).catch(function (err) {
            detachExamLockListeners();
            if (heroWrap) heroWrap.classList.remove('hidden');
            btn.disabled = false;
            btn.textContent = oldText;
            startErr.classList.remove('hidden');
            startErr.textContent = err && err.message ? err.message : 'Gagal memulai ujian.';
          });
        });

        document.addEventListener('visibilitychange', function () {
          if (!started) return;
          if (Date.now() < examArmedAtMs) return;
          var mobile = isMobileDevice();
          if (document.hidden) {
            if (!mobile) {
              submitFinishExam('Terdeteksi berpindah ke tab atau browser baru saat ujian berlangsung. Ujian dianggap selesai.');
              return;
            }
            recordMobileSleepStart();
          } else if (mobile) {
            handleMobileResume();
          } else {
            syncWallClock();
          }
        });

        function onExamResumeFocus() {
          if (blurTimer) {
            clearTimeout(blurTimer);
            blurTimer = null;
          }
          if (!started) return;
          if (isMobileDevice() && !document.hidden) {
            handleMobileResume();
          } else {
            syncWallClock();
          }
        }

        window.addEventListener('focus', onExamResumeFocus);
        window.addEventListener('pageshow', onExamResumeFocus);

        window.addEventListener('resize', function () {
          if (!started) return;
          if (isMobileDevice()) {
            if (isSplitScreenMobile()) {
              submitFinishExam('Terdeteksi mode layar terbagi (split-screen).');
            }
          } else if (baselineW > 0 && window.innerWidth < baselineW * 0.72) {
            submitFinishExam('Terdeteksi mode layar terbagi (split-screen).');
          }
        });
      })();
    </script>
  <?php else: ?>
    <section class="space-y-3 cbt2-fade-up">
      <?php if (count($liveJadwal) === 0): ?>
        <div class="bg-white border border-dashed border-slate-200 rounded-xl p-4 text-center space-y-2">
          <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-teal-500 to-indigo-500 text-white flex items-center justify-center mx-auto shadow-sm">
            <i data-lucide="calendar" class="w-5 h-5"></i>
          </div>
          <div class="font-display text-sm font-bold text-slate-900">Belum Ada Jadwal Ujian Berlangsung</div>
          <p class="text-xs text-slate-500">Belum ada Jadwal Ujian CBT Berlangsung untuk kelas <?= e($cbt2CurrentKelasName) ?> saat ini.</p>
        </div>
      <?php else: ?>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
          <?php foreach ($liveJadwal as $idx => $j):
            $jid = (int)($j['id_jadwal'] ?? 0);
            $bank = $cbt2BankMap[(string)($j['id_bank'] ?? '')] ?? [];
            $mapel = $cbt2MapelMap[(string)($bank['bank_mapel_id'] ?? '')] ?? [];
            $jenis = $cbt2JenisMap[(string)($j['id_jenis'] ?? '')] ?? [];
            $dur = $durasiByJadwal[$jid] ?? null;
            $done = $dur !== null && (int)($dur['status'] ?? 0) === 2 && (int)($j['ulang'] ?? 0) === 0;
            $totalQ = $cbt2StudentExamQuestionCount($j, $bank, $dur);
            $stripGrad = $cardGradients[$idx % count($cardGradients)];
            $staggerCls = 'cbt2-stagger-' . min(4, $idx + 1);
          ?>
            <article class="group bg-white border border-slate-200/90 hover:border-teal-300 rounded-xl overflow-hidden shadow-sm hover:shadow-md transition-all duration-200 hover:-translate-y-0.5 flex flex-col justify-between cbt2-fade-up <?= $staggerCls ?>">
              <div>
                <div class="h-1 w-full bg-gradient-to-r <?= $stripGrad ?>"></div>
                <div class="p-3 sm:p-3.5 space-y-2.5">
                  <div class="flex items-start justify-between gap-3">
                    <div class="flex items-start gap-3 min-w-0">
                      <span class="w-11 h-11 rounded-xl bg-gradient-to-br <?= $stripGrad ?> text-white flex items-center justify-center shrink-0 shadow-sm">
                        <i data-lucide="book-open" class="w-5 h-5"></i>
                      </span>
                      <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-x-2 gap-y-0.5 text-[11px] text-slate-500 tabular-nums">
                          <span class="font-bold text-teal-700"><?= e((string)($jenis['nama_jenis'] ?? 'Ujian')) ?></span>
                          <span aria-hidden="true">·</span>
                          <span class="inline-flex items-center gap-1 font-semibold text-emerald-700">
                            <i data-lucide="calendar-check" class="w-3 h-3"></i>
                            Berlangsung Saat Ini
                          </span>
                        </div>
                        <h3 class="font-display text-base font-bold text-slate-900 mt-0.5 truncate"><?= e((string)($mapel['nama_mapel'] ?? $bank['bank_nama'] ?? 'Mata Pelajaran')) ?></h3>
                        <p class="text-xs text-slate-600 truncate"><?= e((string)($bank['bank_nama'] ?? $bank['bank_kode'] ?? '-')) ?></p>
                      </div>
                    </div>
                    <div class="text-right shrink-0 tabular-nums">
                      <div class="font-mono text-sm font-bold text-teal-700"><?= (int)($j['durasi_ujian'] ?? 60) ?> mnt</div>
                      <div class="text-[11px] text-slate-500"><?= $totalQ ?> Soal</div>
                    </div>
                  </div>

                  <div class="px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-200/80 flex flex-wrap items-center justify-between gap-2 text-xs text-slate-600 tabular-nums">
                    <span class="inline-flex items-center gap-1.5 font-medium">
                      <i data-lucide="clock" class="w-3.5 h-3.5 text-teal-600"></i>
                      <?= e(cbt2FormatDateId((string)($j['tgl_mulai'] ?? ''))) ?> s/d <?= e(cbt2FormatDateId((string)($j['tgl_selesai'] ?? ''))) ?>
                    </span>
                    <span class="inline-flex items-center gap-1 font-semibold text-slate-700">
                      <i data-lucide="key-round" class="w-3.5 h-3.5 text-amber-600"></i>
                      <?= (int)($j['token'] ?? 0) === 1 ? 'Memerlukan Token' : 'Tanpa Token' ?>
                    </span>
                  </div>
                </div>
              </div>

              <div class="px-3.5 sm:px-4 pb-3.5">
                <?php if ($done): ?>
                  <div class="px-3 py-2 bg-slate-100 border border-slate-200 text-slate-700 text-xs font-semibold rounded-xl text-center space-y-0.5">
                    <div>Ujian Sudah Diselesaikan (<?= e((string)($dur['lama_ujian'] ?? '-')) ?>)</div>
                    <?php if (!empty($dur['auto_finish_reason'])): ?>
                      <div class="text-[11px] text-rose-700"><?= e((string)$dur['auto_finish_reason']) ?></div>
                    <?php endif; ?>
                  </div>
                <?php else: ?>
                  <a href="index.php?menu=ujian-cbt-2-siswa-cbt&jadwal=<?= $jid ?>" class="w-full py-2 bg-gradient-to-r <?= $stripGrad ?> hover:opacity-95 text-white text-xs font-bold rounded-xl shadow-sm flex items-center justify-center gap-1.5 transition-all">
                    <i data-lucide="play" class="w-3.5 h-3.5"></i>
                    <span><?= ($dur !== null && (int)($dur['status'] ?? 0) === 1) ? 'Lanjutkan Ujian' : 'Kerjakan Ujian' ?></span>
                  </a>
                <?php endif; ?>
              </div>
            </article>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </section>
  <?php endif; ?>
</div>
