<?php
declare(strict_types=1);

$portalSchoolLabel = trim((string)($cbtStsSettings['schoolName'] ?? ''));
if ($portalSchoolLabel === '' && !empty($cbtDb['cbt_admin'][0]['XSekolah'])) {
    $portalSchoolLabel = trim((string)$cbtDb['cbt_admin'][0]['XSekolah']);
}
$rawPortalSchoolLogo = trim((string)($cbtPortalSchoolLogo ?? ''));
if ($rawPortalSchoolLogo === '' && isset($cbtLoginSettings) && is_array($cbtLoginSettings)) {
    $rawPortalSchoolLogo = trim((string)($cbtLoginSettings['logoUrl'] ?? ''));
    if ($rawPortalSchoolLogo === '') {
        $rawPortalSchoolLogo = trim((string)($cbtLoginSettings['websiteLogoUrl'] ?? ''));
    }
}
if ($rawPortalSchoolLogo === '' && isset($cbtStsSettings) && is_array($cbtStsSettings)) {
    $rawPortalSchoolLogo = trim((string)($cbtStsSettings['logoRight'] ?? ''));
}
if ($rawPortalSchoolLogo === '') {
    $rawPortalSchoolLogo = trim((string)($cbtDb['cbt_admin'][0]['XLogo'] ?? ''));
}
if ($rawPortalSchoolLogo === '') {
    $rawPortalSchoolLogo = trim((string)($cbtFallbackLogo ?? ''));
}
if ($rawPortalSchoolLogo === '') {
    $rawPortalSchoolLogo = 'assets/images/school_logo_1796660079827.jpg';
}
$portalSchoolLogoUrl = function_exists('normalizeMediaUrl')
    ? normalizeMediaUrl($rawPortalSchoolLogo)
    : $rawPortalSchoolLogo;
$portalDefaultSchoolLogoUrl = 'assets/images/school_logo_1796660079827.jpg';

if ($cbtIsClassAccount):
    $toastSchool = $portalSchoolLabel !== '' ? $portalSchoolLabel : 'Portal Ujian Siswa';
?>
  <div class="max-w-4xl mx-auto py-3 md:py-6 space-y-5 relative">
    <div id="cbtClassToast" role="alert" aria-live="assertive" class="fixed top-4 right-4 z-[130] max-w-sm w-[calc(100vw-2rem)] bg-white rounded-2xl shadow-xl border border-amber-300 overflow-hidden">
      <div class="h-1 bg-gradient-to-r from-rose-500 via-amber-500 to-orange-500"></div>
      <div class="p-4 flex items-start gap-3">
        <div class="w-9 h-9 rounded-xl bg-gradient-to-br from-rose-500 to-amber-500 text-white flex items-center justify-center shrink-0">
          <i data-lucide="bell-ring" class="w-4 h-4"></i>
        </div>
        <div class="min-w-0 flex-1">
          <div class="font-bold text-sm text-slate-900 font-display">Akun Kelas Tidak Bisa Masuk Ujian</div>
          <p class="text-xs text-slate-600 mt-0.5 leading-relaxed">Untuk bisa mengikuti ujian, silakan login menggunakan <strong class="text-slate-900">Akun Siswa</strong>.</p>
        </div>
        <button type="button" id="cbtClassToastClose" class="p-1 text-slate-400 hover:text-slate-700 rounded-lg cursor-pointer shrink-0" aria-label="Tutup notifikasi">
          <i data-lucide="x" class="w-4 h-4"></i>
        </button>
      </div>
    </div>

    <section class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-rose-600 via-amber-500 to-indigo-600 text-white shadow-md p-6 md:p-8">
      <div class="flex flex-col sm:flex-row sm:items-center gap-4">
        <div class="w-14 h-14 rounded-2xl bg-white p-1.5 border border-white/60 shadow-md flex items-center justify-center shrink-0 overflow-hidden">
          <?php if ($portalSchoolLogoUrl !== ''): ?>
            <img src="<?= e($portalSchoolLogoUrl) ?>" data-fallback-logo="<?= e($portalDefaultSchoolLogoUrl) ?>" alt="Logo <?= e($toastSchool) ?>" referrerpolicy="no-referrer" class="w-full h-full object-contain rounded-lg" onerror="if(!this.dataset.triedFallback&&this.dataset.fallbackLogo){this.dataset.triedFallback='1';this.src=this.dataset.fallbackLogo;return;}this.style.display='none';if(this.nextElementSibling)this.nextElementSibling.style.display='flex';">
            <div class="w-full h-full rounded-xl bg-gradient-to-br from-rose-500 to-amber-500 items-center justify-center" style="display:none">
              <i data-lucide="user-x" class="w-7 h-7 text-white"></i>
            </div>
          <?php else: ?>
            <div class="w-full h-full rounded-xl bg-gradient-to-br from-rose-500 to-amber-500 flex items-center justify-center">
              <i data-lucide="user-x" class="w-7 h-7 text-white"></i>
            </div>
          <?php endif; ?>
        </div>
        <div class="min-w-0">
          <div class="text-xs font-medium text-amber-100"><?= e($toastSchool) ?></div>
          <h1 class="font-display font-extrabold text-xl md:text-2xl leading-tight text-white mt-0.5">Akses Ujian Memerlukan Akun Siswa</h1>
          <p class="text-xs md:text-sm text-white/90 mt-1">Akun kelas tidak dapat digunakan untuk mengikuti sesi ujian CBT.</p>
        </div>
      </div>
    </section>

    <div class="bg-white rounded-2xl shadow-sm border border-rose-100 overflow-hidden">
      <div class="h-1.5 bg-gradient-to-r from-rose-500 via-amber-500 to-sky-500"></div>
      <div class="p-6 md:p-8 space-y-6">
        <div class="bg-gradient-to-r from-rose-50 via-amber-50 to-orange-50 border border-amber-200/90 rounded-xl p-4 md:p-5 flex items-start gap-3.5">
          <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-rose-500 to-orange-500 text-white flex items-center justify-center shrink-0 shadow-xs">
            <i data-lucide="shield-alert" class="w-5 h-5"></i>
          </div>
          <div class="space-y-1 text-sm">
            <div class="font-bold text-rose-950 font-display">Akun kelas tidak bisa masuk ujian</div>
            <p class="text-xs md:text-sm text-slate-700 leading-relaxed">Saat ini Anda login menggunakan akun kelas <strong class="text-slate-900">(<?= e($cbtUserName !== '' ? $cbtUserName : 'Akun Kelas') ?>)</strong>. Supaya bisa ikut ujian dan nilai tersimpan atas nama peserta yang benar, Anda wajib login menggunakan <strong class="text-indigo-700">Akun Siswa</strong> masing-masing.</p>
          </div>
        </div>

        <div class="grid sm:grid-cols-3 gap-3.5">
          <div class="bg-indigo-50/70 border border-indigo-100 rounded-xl p-4 space-y-1.5">
            <div class="w-7 h-7 rounded-lg bg-gradient-to-br from-indigo-500 to-indigo-600 text-white text-xs font-extrabold flex items-center justify-center tabular-nums">1</div>
            <div class="font-bold text-sm text-indigo-950">Keluar dari Akun Kelas</div>
            <p class="text-xs text-slate-600 leading-relaxed">Klik tombol <strong>Keluar &amp; Login Akun Siswa</strong> di bawah ini untuk kembali ke halaman masuk.</p>
          </div>
          <div class="bg-sky-50/70 border border-sky-100 rounded-xl p-4 space-y-1.5">
            <div class="w-7 h-7 rounded-lg bg-gradient-to-br from-sky-500 to-cyan-500 text-white text-xs font-extrabold flex items-center justify-center tabular-nums">2</div>
            <div class="font-bold text-sm text-sky-950">Pilih Nama Siswa</div>
            <p class="text-xs text-slate-600 leading-relaxed">Di Portal Peserta Didik, pilih kelas lalu pilih <strong>nama siswa Anda</strong> (jangan gunakan akun kelas bersama).</p>
          </div>
          <div class="bg-emerald-50/70 border border-emerald-100 rounded-xl p-4 space-y-1.5">
            <div class="w-7 h-7 rounded-lg bg-gradient-to-br from-emerald-500 to-teal-500 text-white text-xs font-extrabold flex items-center justify-center tabular-nums">3</div>
            <div class="font-bold text-sm text-emerald-950">Masuk &amp; Ikut Ujian</div>
            <p class="text-xs text-slate-600 leading-relaxed">Buka menu <strong>Portal Ujian Siswa</strong>, masukkan token dari pengawas, lalu mulai mengerjakan soal.</p>
          </div>
        </div>

        <div class="flex flex-wrap items-center gap-3 pt-2 border-t border-slate-100">
          <a href="api.php?action=auth_logout" class="bg-gradient-to-r from-indigo-600 via-sky-600 to-teal-500 hover:from-indigo-700 hover:via-sky-700 hover:to-teal-600 text-white font-bold text-sm px-6 py-2.5 rounded-xl flex items-center gap-2 transition-all shadow-sm whitespace-nowrap">
            <i data-lucide="log-out" class="w-4 h-4"></i> Keluar &amp; Login Akun Siswa
          </a>
          <a href="index.php?menu=dashboard" class="bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold text-sm px-5 py-2.5 rounded-xl flex items-center gap-2 transition-colors whitespace-nowrap">
            <i data-lucide="arrow-left" class="w-4 h-4"></i> Kembali ke Dashboard
          </a>
        </div>
      </div>
    </div>
  </div>
  <script>
  (function () {
    const closeBtn = document.getElementById('cbtClassToastClose');
    if (closeBtn) {
      closeBtn.onclick = function () {
        const toast = document.getElementById('cbtClassToast');
        if (toast) toast.remove();
      };
    }
    if (window.CBT_APP) window.CBT_APP.refreshIcons();
  })();
  </script>
<?php
    return;
endif;

$reqNomer = $cbtIsStaff ? trim((string)($_GET['nomer'] ?? '')) : '';
$stuInput = $reqNomer !== ''
    ? ['nomerUjian' => $reqNomer]
    : ['nis' => $cbtUserNis, 'name' => $cbtUserName, 'className' => $cbtClassName];
$cbtStudentPayload = cbtBuildAutoStudentData($cbtDbFile, $cbtDb, $user, $cbtIsStaff, $stuInput);

if (!$cbtStudentPayload || empty($cbtStudentPayload['student'])):
?>
  <div class="bg-white p-8 rounded-2xl shadow-sm text-center text-sm text-slate-500">
    Data peserta tidak ditemukan.
  </div>
<?php
    return;
endif;

$s = $cbtStudentPayload['student'];
$exams = $cbtStudentPayload['activeExams'] ?? (!empty($cbtStudentPayload['activeExam']) ? [$cbtStudentPayload['activeExam']] : []);
$inProgressEx = null;
foreach ($exams as $cand) {
    if ((string)($cand['attemptStatus'] ?? '0') === '1') {
        $inProgressEx = $cand;
        break;
    }
}

$reqToken = strtoupper(trim((string)($_GET['token'] ?? '')));
$selectedEx = null;
if ($reqToken !== '') {
    foreach ($exams as $cand) {
        if (strtoupper((string)($cand['XTokenUjian'] ?? '')) === $reqToken) {
            $selectedEx = $cand;
            break;
        }
    }
}
if (!$selectedEx) {
    $selectedEx = $inProgressEx ?: ($cbtStudentPayload['activeExam'] ?? ($exams[0] ?? null));
}

$st = (string)($selectedEx['attemptStatus'] ?? ($cbtStudentPayload['attemptStatus'] ?? '0'));
$schedInfo = $selectedEx
    ? cbtEvaluateExamSchedule($selectedEx)
    : ['state' => 'inactive', 'startDate' => '', 'startTime' => '', 'endDate' => '', 'endTime' => '', 'message' => ''];
$rangeLabel = $selectedEx
    ? (cbtFormatDateIdShort((string)$schedInfo['startDate']) . ' ' . substr((string)$schedInfo['startTime'], 0, 5)
        . ' – ' . cbtFormatDateIdShort((string)$schedInfo['endDate']) . ' ' . substr((string)$schedInfo['endTime'], 0, 5))
    : '-';
$isScheduleBlocked = in_array($schedInfo['state'], ['upcoming', 'ended'], true);

$masterMatched = null;
$normNis = strtolower(trim((string)($s['XNIK'] ?? '')));
$normNo = strtolower(trim((string)($s['XNomerUjian'] ?? '')));
$normName = strtolower(trim((string)($s['XNamaSiswa'] ?? '')));
foreach ($cbtStudentsList as $ms) {
    $msNis = strtolower(trim((string)($ms['nis'] ?? '')));
    if (($normNis !== '' && $msNis === $normNis) || ($normNo !== '' && $msNis === $normNo)) {
        $masterMatched = $ms;
        break;
    }
}
if (!$masterMatched && $normName !== '') {
    foreach ($cbtStudentsList as $ms) {
        if (strtolower(trim((string)($ms['name'] ?? ''))) === $normName) {
            $masterMatched = $ms;
            break;
        }
    }
}

$resolvedClassName = '';
if ($masterMatched) {
    $matchedCid = (string)($masterMatched['classId'] ?? '');
    foreach ($cbtClassesList as $cl) {
        if ((string)($cl['id'] ?? '') === $matchedCid) {
            $cname = trim((string)($cl['name'] ?? ''));
            if ($cname !== '' && strtoupper($cname) !== 'UMUM') {
                $resolvedClassName = $cname;
            }
            break;
        }
    }
}
if ($resolvedClassName === '') {
    $rawClass = trim((string)($s['XKodeKelas'] ?? ''));
    if ($rawClass !== '' && strtoupper($rawClass) !== 'UMUM') {
        $resolvedClassName = $rawClass;
    }
}

$rawGender = strtoupper(trim((string)($masterMatched['gender'] ?? ($s['XJenisKelamin'] ?? ''))));
$resolvedGenderLabel = ($rawGender === 'L' || $rawGender === 'LAKI-LAKI')
    ? 'Laki-laki'
    : (($rawGender === 'P' || $rawGender === 'PEREMPUAN') ? 'Perempuan' : '-');

$cleanStudentName = trim((string)($s['XNamaSiswa'] ?? ''));
$studentInitials = 'PS';
if ($cleanStudentName !== '') {
    $parts = preg_split('/\s+/', $cleanStudentName) ?: [];
    if (count($parts) === 1) {
        $studentInitials = strtoupper(substr($parts[0], 0, 2));
    } elseif (count($parts) > 1) {
        $studentInitials = strtoupper(substr($parts[0], 0, 1) . substr($parts[1], 0, 1));
    }
}

$schoolNameLabel = $portalSchoolLabel !== '' ? $portalSchoolLabel : 'Sistem Ujian Berbasis Komputer';

if ($st === '9') {
    $statusCardStyle = [
        'box' => 'bg-slate-50 border-slate-200/80',
        'label' => 'text-slate-500',
        'value' => 'text-slate-700',
        'iconWrap' => 'bg-slate-200 text-slate-600',
        'text' => 'Selesai',
    ];
} elseif ($st === '1') {
    $statusCardStyle = [
        'box' => 'bg-gradient-to-br from-amber-50 to-orange-50 border-amber-200/80',
        'label' => 'text-amber-700',
        'value' => 'text-amber-900',
        'iconWrap' => 'bg-gradient-to-br from-amber-500 to-orange-500 text-white',
        'text' => 'Sedang Mengerjakan',
    ];
} else {
    $statusCardStyle = [
        'box' => 'bg-gradient-to-br from-emerald-50 to-teal-50 border-emerald-200/80',
        'label' => 'text-emerald-700',
        'value' => 'text-emerald-900',
        'iconWrap' => 'bg-gradient-to-br from-emerald-500 to-teal-500 text-white',
        'text' => 'Siap Ujian',
    ];
}

if ($resolvedGenderLabel === 'Perempuan') {
    $genderCardCls = 'bg-rose-50/70 border border-rose-100 rounded-xl p-4 flex items-start gap-3';
    $genderIconCls = 'w-9 h-9 rounded-lg bg-gradient-to-br from-rose-500 to-pink-500 text-white flex items-center justify-center shrink-0';
    $genderLabelCls = 'text-xs font-medium text-rose-700';
} elseif ($resolvedGenderLabel === 'Laki-laki') {
    $genderCardCls = 'bg-cyan-50/70 border border-cyan-100 rounded-xl p-4 flex items-start gap-3';
    $genderIconCls = 'w-9 h-9 rounded-lg bg-gradient-to-br from-cyan-500 to-blue-500 text-white flex items-center justify-center shrink-0';
    $genderLabelCls = 'text-xs font-medium text-cyan-700';
} else {
    $genderCardCls = 'bg-slate-50/80 border border-slate-200 rounded-xl p-4 flex items-start gap-3';
    $genderIconCls = 'w-9 h-9 rounded-lg bg-gradient-to-br from-slate-400 to-slate-500 text-white flex items-center justify-center shrink-0';
    $genderLabelCls = 'text-xs font-medium text-slate-600';
}

$inProgressOpen = false;
if ($inProgressEx) {
    $inProgSched = cbtEvaluateExamSchedule($inProgressEx);
    $inProgressOpen = ($inProgSched['state'] === 'open');
}

$staffStudentsPicker = $cbtStudentPayload['students'] ?? [];
?>
<div class="max-w-5xl mx-auto py-2 md:py-4 space-y-5">
  <section class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-indigo-700 via-sky-600 to-teal-500 text-white shadow-md">
    <div class="grid md:grid-cols-12 items-stretch">
      <div class="md:col-span-7 p-6 md:p-7 flex flex-col justify-center gap-4 relative z-10">
        <div class="flex items-center gap-3.5">
          <div class="w-14 h-14 rounded-2xl bg-white p-1.5 border border-white/60 shadow-md flex items-center justify-center shrink-0 overflow-hidden">
            <?php if ($portalSchoolLogoUrl !== ''): ?>
              <img src="<?= e($portalSchoolLogoUrl) ?>" data-fallback-logo="<?= e($portalDefaultSchoolLogoUrl) ?>" alt="Logo <?= e($schoolNameLabel) ?>" referrerpolicy="no-referrer" class="w-full h-full object-contain rounded-xl" onerror="if(!this.dataset.triedFallback&&this.dataset.fallbackLogo){this.dataset.triedFallback='1';this.src=this.dataset.fallbackLogo;return;}this.style.display='none';if(this.nextElementSibling)this.nextElementSibling.style.display='flex';">
              <div class="w-full h-full rounded-xl bg-gradient-to-br from-indigo-600 to-sky-500 items-center justify-center font-display font-extrabold text-base tracking-wide text-white" style="display:none"><?= e($studentInitials) ?></div>
            <?php else: ?>
              <div class="w-full h-full rounded-xl bg-gradient-to-br from-indigo-600 to-sky-500 flex items-center justify-center font-display font-extrabold text-base tracking-wide text-white"><?= e($studentInitials) ?></div>
            <?php endif; ?>
          </div>
          <div class="min-w-0">
            <div class="text-xs font-semibold text-sky-100 tracking-wide truncate"><?= e($schoolNameLabel) ?></div>
            <h1 class="font-display font-extrabold text-xl md:text-2xl leading-tight text-white truncate">
              <?= $cleanStudentName !== '' ? 'Halo, ' . e($cleanStudentName) : 'Portal Ujian Siswa' ?>
            </h1>
          </div>
        </div>
        <div class="flex flex-wrap items-center gap-x-2.5 gap-y-1 text-xs md:text-sm text-sky-50/95">
          <span>Portal Ujian Siswa</span>
          <?php if ($resolvedClassName !== ''): ?>
            <span aria-hidden="true" class="text-sky-200/70">&middot;</span>
            <span class="tabular-nums font-medium"><?= e($resolvedClassName) ?></span>
          <?php endif; ?>
        </div>
        <?php if (!$cbtIsStudent && count($staffStudentsPicker) > 0): ?>
          <div class="pt-1">
            <select id="cbtHeroStudentPicker" title="Pilih peserta uji coba" class="w-full max-w-sm text-xs bg-white/15 hover:bg-white/20 text-white border border-white/30 rounded-xl px-3.5 py-2 outline-none focus:bg-white focus:text-slate-900 transition-colors cursor-pointer">
              <?php foreach ($staffStudentsPicker as $stItem):
                $stNo = (string)($stItem['XNomerUjian'] ?? '');
                $stKls = trim((string)($stItem['XKodeKelas'] ?? ''));
                $clsLabel = ($stKls !== '' && strtoupper($stKls) !== 'UMUM') ? ' (' . $stKls . ')' : '';
              ?>
                <option value="<?= e($stNo) ?>" class="text-slate-900"<?= $stNo === (string)($s['XNomerUjian'] ?? '') ? ' selected' : '' ?>>
                  <?= e($stNo . ' — ' . (string)($stItem['XNamaSiswa'] ?? '') . $clsLabel) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
        <?php endif; ?>
      </div>
      <div class="hidden md:block md:col-span-5 relative overflow-hidden bg-gradient-to-br from-sky-400/30 to-teal-300/30">
        <img src="assets/images/exam_portal_banner_1797768114201.jpg" alt="Ilustrasi Portal Ujian Siswa" referrerpolicy="no-referrer" class="w-full h-full object-cover object-center" onerror="this.style.display='none';if(this.nextElementSibling)this.nextElementSibling.style.display='none';if(this.parentElement&&this.parentElement.querySelector('.cbt-banner-fallback'))this.parentElement.querySelector('.cbt-banner-fallback').style.display='flex';">
        <div class="absolute inset-0 bg-gradient-to-r from-sky-600/80 via-sky-600/15 to-transparent pointer-events-none"></div>
        <div class="cbt-banner-fallback w-full h-full items-center justify-center p-6" style="display:none">
          <i data-lucide="graduation-cap" class="w-24 h-24 text-white/80"></i>
        </div>
      </div>
    </div>
  </section>

  <?php if ($inProgressOpen && $inProgressEx): ?>
    <div class="bg-gradient-to-r from-amber-50 via-orange-50 to-amber-100/90 border border-amber-300/80 rounded-2xl px-5 py-4 flex flex-wrap items-center justify-between gap-4 shadow-sm">
      <div class="flex items-start gap-3.5 min-w-0">
        <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-amber-500 to-orange-500 text-white flex items-center justify-center shrink-0 shadow-xs">
          <i data-lucide="play" class="w-5 h-5"></i>
        </div>
        <div class="min-w-0">
          <div class="font-bold text-sm text-amber-950 font-display">
            Sesi Ujian Sedang Berlangsung &mdash; <?= e((string)($inProgressEx['XNamaMapel'] ?? ($inProgressEx['XKodeMapel'] ?? ''))) ?>
          </div>
          <p class="text-xs text-amber-800 mt-0.5 leading-relaxed">
            Anda memiliki ujian yang belum diselesaikan (<?= e((string)($inProgressEx['XKodeUjian'] ?? '') . ' · ' . (string)($inProgressEx['XKodeSoal'] ?? '')) ?>). Klik Lanjutkan Ujian untuk masuk kembali ke sesi ujian terkunci.
          </p>
        </div>
      </div>
      <button type="button" id="cbtQuickResumeBtn" class="bg-gradient-to-r from-amber-500 to-orange-600 hover:from-amber-600 hover:to-orange-700 text-white font-semibold text-xs md:text-sm px-5 py-2.5 rounded-xl transition-all cursor-pointer disabled:opacity-60 shrink-0 shadow-xs whitespace-nowrap">
        Lanjutkan Ujian
      </button>
    </div>
  <?php endif; ?>

  <div class="grid lg:grid-cols-3 gap-5 items-stretch">
    <form id="cbtStartForm" class="lg:col-span-2 bg-white rounded-2xl shadow-sm overflow-hidden flex flex-col border border-indigo-100/80">
      <div class="h-1.5 bg-gradient-to-r from-indigo-500 via-sky-500 to-emerald-500"></div>
      <div class="px-6 py-5 border-b border-slate-100 flex flex-wrap items-center justify-between gap-3">
        <div>
          <h2 class="font-bold text-lg text-slate-900 font-display">Konfirmasi Data Peserta</h2>
          <p class="text-xs text-slate-500 mt-0.5">Periksa identitas dan jadwal ujian aktif sebelum mulai mengerjakan.</p>
        </div>
        <?php if ($selectedEx): ?>
          <div class="text-xs font-semibold text-indigo-700 whitespace-nowrap shrink-0">
            <?= e((string)($selectedEx['XKodeUjian'] ?? '') . ' · ' . (string)($selectedEx['XKodeSoal'] ?? '')) ?>
          </div>
        <?php endif; ?>
      </div>

      <div class="p-6 space-y-5 flex-1">
        <div id="cbtStuErr" class="hidden bg-rose-50 border border-rose-200 text-rose-700 text-xs font-medium px-4 py-3 rounded-xl flex items-center gap-2"></div>

        <div class="grid sm:grid-cols-2 gap-3.5">
          <div class="bg-indigo-50/70 border border-indigo-100 rounded-xl p-4 flex items-start gap-3">
            <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-indigo-500 to-indigo-600 text-white flex items-center justify-center shrink-0">
              <i data-lucide="id-card" class="w-4 h-4"></i>
            </div>
            <div class="min-w-0">
              <div class="text-xs font-medium text-indigo-700">NIS / Nomor Ujian</div>
              <div class="font-mono font-bold text-sm text-slate-900 tabular-nums mt-0.5 truncate">
                <?= e((string)($s['XNIK'] ?? '-')) ?> <span class="text-indigo-300 mx-1">/</span> <?= e((string)($s['XNomerUjian'] ?? '-')) ?>
              </div>
            </div>
          </div>

          <div class="bg-sky-50/70 border border-sky-100 rounded-xl p-4 flex items-start gap-3">
            <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-sky-500 to-cyan-500 text-white flex items-center justify-center shrink-0">
              <i data-lucide="user-check" class="w-4 h-4"></i>
            </div>
            <div class="min-w-0">
              <div class="text-xs font-medium text-sky-700">Nama Peserta</div>
              <div class="font-bold text-sm text-slate-900 mt-0.5 truncate"><?= e((string)($s['XNamaSiswa'] ?? '-')) ?></div>
            </div>
          </div>

          <div class="bg-emerald-50/70 border border-emerald-100 rounded-xl p-4 flex items-start gap-3">
            <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-emerald-500 to-teal-500 text-white flex items-center justify-center shrink-0">
              <i data-lucide="users" class="w-4 h-4"></i>
            </div>
            <div class="min-w-0">
              <div class="text-xs font-medium text-emerald-700">Kelas</div>
              <div class="font-bold text-sm text-slate-900 mt-0.5 truncate"><?= e($resolvedClassName !== '' ? $resolvedClassName : '-') ?></div>
            </div>
          </div>

          <div class="<?= e($genderCardCls) ?>">
            <div class="<?= e($genderIconCls) ?>">
              <i data-lucide="user" class="w-4 h-4"></i>
            </div>
            <div class="min-w-0">
              <div class="<?= e($genderLabelCls) ?>">Jenis Kelamin</div>
              <div class="font-bold text-sm text-slate-900 mt-0.5"><?= e($resolvedGenderLabel) ?></div>
            </div>
          </div>

          <div class="sm:col-span-2 bg-violet-50/70 border border-violet-100 rounded-xl p-4 flex items-start gap-3">
            <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-violet-500 to-purple-600 text-white flex items-center justify-center shrink-0">
              <i data-lucide="book-open-check" class="w-4 h-4"></i>
            </div>
            <div class="min-w-0 flex-1">
              <div class="text-xs font-medium text-violet-700">Mata Pelajaran Aktif</div>
              <?php if (count($exams) > 1): ?>
                <select id="cbtExamSelect" class="mt-1 w-full bg-white border border-violet-200 focus:border-violet-500 rounded-lg px-2.5 py-1.5 text-xs font-bold text-violet-800 outline-none cursor-pointer">
                  <?php foreach ($exams as $exOpt):
                    $exTok = (string)($exOpt['XTokenUjian'] ?? '');
                    $exSel = ($selectedEx && (string)($selectedEx['XTokenUjian'] ?? '') === $exTok);
                  ?>
                    <option value="<?= e($exTok) ?>"<?= $exSel ? ' selected' : '' ?>>
                      <?= e((string)($exOpt['XKodeUjian'] ?? '') . ' — ' . (string)($exOpt['XNamaMapel'] ?? ($exOpt['XKodeMapel'] ?? '')) . ' (' . (string)($exOpt['XKodeSoal'] ?? '') . ')') ?>
                    </option>
                  <?php endforeach; ?>
                </select>
              <?php else: ?>
                <div class="font-bold text-sm text-violet-900 mt-0.5 truncate">
                  <?= $selectedEx ? e((string)($selectedEx['XNamaMapel'] ?? ($selectedEx['XKodeMapel'] ?? '')) . ' (' . (string)($selectedEx['XKodeSoal'] ?? '') . ')') : 'Belum ada jadwal ujian aktif' ?>
                </div>
              <?php endif; ?>

              <?php if ($selectedEx):
                $schedBadgeColor = $schedInfo['state'] === 'open'
                    ? 'text-emerald-700'
                    : ($schedInfo['state'] === 'upcoming' ? 'text-amber-700' : 'text-rose-600');
                $schedBadgeLabel = $schedInfo['state'] === 'open'
                    ? 'Jadwal Dibuka'
                    : ($schedInfo['state'] === 'upcoming' ? 'Belum Dimulai' : 'Jadwal Berakhir');
              ?>
                <div class="mt-2 flex flex-wrap items-center gap-x-2 gap-y-1 text-xs text-violet-800/90 tabular-nums">
                  <span>Jadwal: <?= e($rangeLabel) ?></span>
                  <span aria-hidden="true">&middot;</span>
                  <span class="font-semibold <?= e($schedBadgeColor) ?>"><?= e($schedBadgeLabel) ?></span>
                </div>
              <?php endif; ?>
            </div>
          </div>
        </div>

        <?php if ($st === '9'): ?>
          <div class="bg-rose-50 border border-rose-200 rounded-xl p-4 text-sm text-rose-800 font-medium flex items-start gap-3">
            <i data-lucide="shield-alert" class="w-5 h-5 text-rose-600 shrink-0 mt-0.5"></i>
            <span>Status tes sudah selesai untuk token ini. Hubungi proktor atau admin untuk melakukan reset login.</span>
          </div>
        <?php elseif ($isScheduleBlocked): ?>
          <div class="border rounded-xl p-4 text-sm font-medium flex items-start gap-3 <?= $schedInfo['state'] === 'upcoming' ? 'bg-amber-50 border-amber-200 text-amber-900' : 'bg-rose-50 border-rose-200 text-rose-800' ?>">
            <i data-lucide="clock" class="w-5 h-5 shrink-0 mt-0.5 <?= $schedInfo['state'] === 'upcoming' ? 'text-amber-600' : 'text-rose-600' ?>"></i>
            <span><?= e((string)$schedInfo['message']) ?></span>
          </div>
        <?php else: ?>
          <div class="bg-gradient-to-r from-indigo-50/90 via-sky-50/80 to-teal-50/70 border border-indigo-200/80 rounded-xl p-5 space-y-2.5">
            <label for="cbtTokenInput" class="flex items-center gap-2 text-xs font-bold text-indigo-900">
              <i data-lucide="key-round" class="w-4 h-4 text-indigo-600 shrink-0"></i>
              Token Ujian <?= $st === '1' ? '(Opsional saat melanjutkan sesi aktif)' : '' ?>
            </label>
            <input id="cbtTokenInput" name="token" value="" maxlength="20" placeholder="<?= $st === '1' ? 'Kosongkan untuk lanjut atau ketik token' : 'MASUKKAN TOKEN' ?>" autocomplete="off" class="w-full max-w-xs bg-white border border-indigo-200 focus:border-indigo-600 focus:ring-2 focus:ring-indigo-200 rounded-xl px-4 py-2.5 text-base font-mono font-bold uppercase tracking-widest text-indigo-950 outline-none transition-all shadow-xs"<?= $st === '1' ? '' : ' required' ?>>
            <p class="text-xs text-indigo-700/80">
              <?= $st === '1' ? 'Klik Lanjutkan Ujian untuk langsung membuka kembali soal dalam mode ujian terkunci.' : 'Ketik token ujian secara manual sesuai informasi pengawas ruang.' ?>
            </p>
          </div>
        <?php endif; ?>
      </div>

      <?php if ($st !== '9' && $selectedEx && !$isScheduleBlocked): ?>
        <div class="px-6 py-4 bg-gradient-to-r from-slate-50 via-indigo-50/40 to-sky-50/50 border-t border-slate-100 flex flex-wrap items-center justify-between gap-3">
          <span class="text-xs font-medium text-slate-700 flex items-center gap-2">
            <span class="w-7 h-7 rounded-lg bg-amber-100 text-amber-700 flex items-center justify-center shrink-0">
              <i data-lucide="lock" class="w-3.5 h-3.5"></i>
            </span>
            Setelah ujian dimulai, ujian otomatis dianggap selesai jika pindah tab/browser baru atau membuka layar HP terbagi 2 (split-screen). Layar HP sleep/nonaktif tidak akan menutup soal selama waktu ujian masih tersedia.
          </span>
          <button id="cbtStartBtn" class="bg-gradient-to-r from-indigo-600 via-sky-600 to-teal-500 hover:from-indigo-700 hover:via-sky-700 hover:to-teal-600 text-white font-bold text-sm px-6 py-2.5 rounded-xl transition-all cursor-pointer disabled:opacity-60 ml-auto shadow-sm whitespace-nowrap shrink-0">
            <?= $st === '1' ? 'Lanjutkan Ujian' : 'Mulai Ujian' ?>
          </button>
        </div>
      <?php endif; ?>
    </form>

    <aside class="bg-white rounded-2xl shadow-sm overflow-hidden border border-amber-100/80 flex flex-col">
      <div class="h-1.5 bg-gradient-to-r from-amber-400 via-orange-500 to-rose-500"></div>
      <div class="p-6 space-y-4 flex-1 flex flex-col">
        <div class="pb-3 border-b border-slate-100 flex items-center justify-between">
          <h3 class="font-bold text-base text-slate-900 font-display">Ringkasan Tes</h3>
          <i data-lucide="sparkles" class="w-4 h-4 text-amber-500 shrink-0"></i>
        </div>
        <dl class="space-y-3 text-sm">
          <div class="bg-sky-50/80 border border-sky-100 rounded-xl p-3.5 flex items-center gap-3">
            <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-sky-500 to-blue-600 text-white flex items-center justify-center shrink-0">
              <i data-lucide="clipboard-list" class="w-4 h-4"></i>
            </div>
            <div class="min-w-0">
              <dt class="text-xs font-medium text-sky-700">Kode Ujian / Paket</dt>
              <dd class="font-bold text-slate-900 mt-0.5 truncate">
                <?= $selectedEx ? e((string)($selectedEx['XKodeUjian'] ?? '') . ' — ' . (string)($selectedEx['XPaketSoal'] ?? ($selectedEx['XKodeSoal'] ?? ''))) : '-' ?>
              </dd>
            </div>
          </div>

          <div class="bg-amber-50/80 border border-amber-100 rounded-xl p-3.5 flex items-center gap-3">
            <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-amber-500 to-orange-500 text-white flex items-center justify-center shrink-0">
              <i data-lucide="clock" class="w-4 h-4"></i>
            </div>
            <div class="min-w-0">
              <dt class="text-xs font-medium text-amber-700">Jadwal &amp; Alokasi Waktu</dt>
              <dd class="font-mono font-bold text-slate-900 mt-0.5 tabular-nums"><?= e((string)($selectedEx['XLamaUjian'] ?? '-')) ?></dd>
              <?php if ($selectedEx): ?>
                <div class="text-[11px] text-amber-800/80 mt-0.5 tabular-nums"><?= e($rangeLabel) ?></div>
              <?php endif; ?>
            </div>
          </div>

          <div class="bg-emerald-50/80 border border-emerald-100 rounded-xl p-3.5 flex items-center gap-3">
            <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-emerald-500 to-teal-500 text-white flex items-center justify-center shrink-0">
              <i data-lucide="list-checks" class="w-4 h-4"></i>
            </div>
            <div class="min-w-0">
              <dt class="text-xs font-medium text-emerald-700">Jumlah Soal</dt>
              <dd class="font-bold text-slate-900 mt-0.5 tabular-nums">
                <?= $selectedEx ? e(((int)($selectedEx['XPilGanda'] ?? 0)) . ' PG · ' . ((int)($selectedEx['XEsai'] ?? 0)) . ' Esai') : '-' ?>
              </dd>
            </div>
          </div>

          <div class="border rounded-xl p-3.5 flex items-center gap-3 <?= e($statusCardStyle['box']) ?>">
            <div class="w-9 h-9 rounded-lg flex items-center justify-center shrink-0 <?= e($statusCardStyle['iconWrap']) ?>">
              <i data-lucide="check-circle-2" class="w-4 h-4"></i>
            </div>
            <div class="min-w-0">
              <dt class="text-xs font-medium <?= e($statusCardStyle['label']) ?>">Status Peserta</dt>
              <dd class="font-bold mt-0.5 <?= e($statusCardStyle['value']) ?>"><?= e($statusCardStyle['text']) ?></dd>
            </div>
          </div>
        </dl>

        <div class="mt-auto bg-gradient-to-br from-amber-50 to-orange-50 border border-amber-200/70 text-amber-950 p-3.5 rounded-xl text-xs leading-relaxed">
          Pastikan nama, nomor ujian, dan mata pelajaran sudah benar sebelum menekan tombol mulai. Tetap fokus dan selamat mengerjakan!
        </div>
      </div>
    </aside>
  </div>
</div>

<script>
(function () {
  const C = window.CBT_APP;
  const studentObj = <?= json_encode($s, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
  const selectedExObj = <?= json_encode($selectedEx, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
  const inProgressExObj = <?= json_encode($inProgressEx, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
  const resolvedClassName = <?= json_encode($resolvedClassName, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
  const schoolNameLabel = <?= json_encode($schoolNameLabel, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
  const schoolLogoUrl = <?= json_encode($portalSchoolLogoUrl, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
  const defaultSchoolLogoUrl = <?= json_encode($portalDefaultSchoolLogoUrl, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
  const isStudentAccount = <?= json_encode($cbtIsStudent) ?>;
  const attemptStatusInit = <?= json_encode($st) ?>;

  const EXAM_LOCK_CHANNEL_NAME = 'sksd_cbt_exam_lock';
  const EXAM_TAB_PING_KEY = 'sksd_cbt_tab_ping';
  const EXAM_SLEEP_STORAGE_KEY = 'sksd_cbt_mobile_sleep_at';
  const EXAM_TAB_ID = 'cbt_tab_' + Math.random().toString(36).slice(2) + '_' + Date.now();

  function formatSleepDurationLabel(sec) {
    const s = Math.max(1, Math.floor(sec));
    if (s < 60) return s + ' detik';
    const m = Math.floor(s / 60);
    const rem = s % 60;
    return rem > 0 ? (m + ' menit ' + rem + ' detik (' + s + ' detik)') : (m + ' menit (' + s + ' detik)');
  }

  const examState = {
    exam: null,
    items: [],
    idx: 0,
    showGrid: false,
    fontScale: 'md',
    remainingSec: 3600,
    isExamActive: false,
    finishing: false,
    armed: false,
    hiddenAt: null,
    mobileNotice: '',
    mobileNoticeTimer: null,
    blurCheckTimer: null,
    blurSecondaryTimer: null,
    armTimer: null,
    wakeLockSentinel: null,
    lockChannel: null,
    listenersAttached: false,
    isMobileDevice: false,
    initialViewport: { w: 0, h: 0 },
    prevOverflow: '',
    prevOverscroll: ''
  };
  let examTimerId = null;

  function isMobileExamDevice() {
    const ua = navigator.userAgent || '';
    if (/Android|webOS|iPhone|iPad|iPod|BlackBerry|IEMobile|Opera Mini/i.test(ua)) return true;
    if (/Macintosh/i.test(ua) && (navigator.maxTouchPoints || 0) > 1) return true;
    const isCoarse = window.matchMedia && window.matchMedia('(pointer: coarse)').matches;
    const minDim = Math.min(window.innerWidth || 0, (window.screen && window.screen.width) || 9999);
    return !!(isCoarse && minDim <= 1024);
  }

  function broadcastExamTabPing() {
    const payload = { type: 'CBT_PORTAL_TAB_PING', tabId: EXAM_TAB_ID, ts: Date.now() };
    try {
      if (typeof BroadcastChannel !== 'undefined') {
        const ch = new BroadcastChannel(EXAM_LOCK_CHANNEL_NAME);
        ch.postMessage(payload);
        ch.close();
      }
    } catch (_) {}
    try {
      localStorage.setItem(EXAM_TAB_PING_KEY, JSON.stringify(payload));
    } catch (_) {}
  }

  function parseDurationToSeconds(hms) {
    const parts = String(hms || '01:00:00').split(':').map((p) => Number(p) || 0);
    if (parts.length === 3) return parts[0] * 3600 + parts[1] * 60 + parts[2];
    if (parts.length === 2) return parts[0] * 60 + parts[1];
    return 3600;
  }

  function formatSeconds(sec) {
    const s = Math.max(0, Number(sec) || 0);
    const h = Math.floor(s / 3600);
    const m = Math.floor((s % 3600) / 60);
    const rem = s % 60;
    return [h, m, rem].map((v) => String(v).padStart(2, '0')).join(':');
  }

  function stopExamTimer() {
    if (examTimerId) {
      clearInterval(examTimerId);
      examTimerId = null;
    }
  }

  function getTimerBadgeClass(sec) {
    if (sec <= 300) return 'bg-gradient-to-r from-rose-600 to-red-600 text-white shadow-sm';
    if (sec <= 600) return 'bg-gradient-to-r from-amber-500 to-orange-500 text-white shadow-sm';
    return 'bg-gradient-to-r from-sky-500 to-indigo-600 text-white shadow-sm';
  }

  function syncExamTimerDom() {
    const timerWrap = document.getElementById('cbtTimerVal');
    const timerText = document.getElementById('cbtTimerText');
    if (timerWrap) {
      timerWrap.className = 'px-3.5 py-2 rounded-xl flex items-center gap-2 transition-colors ' + getTimerBadgeClass(examState.remainingSec);
    }
    if (timerText) {
      timerText.textContent = formatSeconds(examState.remainingSec);
    } else if (timerWrap) {
      timerWrap.textContent = formatSeconds(examState.remainingSec);
    }
  }

  function showMobileResumeBannerPhp(msg) {
    examState.mobileNotice = msg || '';
    if (examState.mobileNoticeTimer) {
      clearTimeout(examState.mobileNoticeTimer);
      examState.mobileNoticeTimer = null;
    }
    const banner = document.getElementById('cbtMobileResumeBanner');
    const textEl = document.getElementById('cbtMobileResumeText');
    if (banner && textEl) {
      if (msg) {
        textEl.textContent = msg;
        banner.classList.remove('hidden');
      } else {
        banner.classList.add('hidden');
      }
    }
    if (msg) {
      examState.mobileNoticeTimer = setTimeout(() => {
        examState.mobileNoticeTimer = null;
        examState.mobileNotice = '';
        const b = document.getElementById('cbtMobileResumeBanner');
        if (b) b.classList.add('hidden');
      }, 7000);
    }
  }

  async function requestExamWakeLockPhp() {
    try {
      if (navigator.wakeLock && typeof navigator.wakeLock.request === 'function' && !document.hidden) {
        examState.wakeLockSentinel = await navigator.wakeLock.request('screen');
      }
    } catch (_) {}
  }

  function releaseExamWakeLockPhp() {
    if (examState.wakeLockSentinel) {
      try { void examState.wakeLockSentinel.release(); } catch (_) {}
      examState.wakeLockSentinel = null;
    }
  }

  function triggerForcedExitPhp(reason) {
    if (!examState.isExamActive || !examState.armed || examState.finishing) return;
    void submitFinishExam(reason);
  }

  function recordMobileSleepStartPhp() {
    if (examState.hiddenAt) return;
    const now = Date.now();
    examState.hiddenAt = now;
    try { localStorage.setItem(EXAM_SLEEP_STORAGE_KEY, String(now)); } catch (_) {}
  }

  function handleMobileResumePhp() {
    if (!examState.isExamActive || examState.finishing) return;
    if (examState.blurCheckTimer) {
      clearTimeout(examState.blurCheckTimer);
      examState.blurCheckTimer = null;
    }
    if (examState.blurSecondaryTimer) {
      clearTimeout(examState.blurSecondaryTimer);
      examState.blurSecondaryTimer = null;
    }
    let sleepStart = examState.hiddenAt;
    if (!sleepStart) {
      try {
        const saved = localStorage.getItem(EXAM_SLEEP_STORAGE_KEY);
        if (saved) {
          const parsed = Number(saved);
          if (Number.isFinite(parsed) && parsed > 0) sleepStart = parsed;
        }
      } catch (_) {}
    }
    examState.hiddenAt = null;
    try { localStorage.removeItem(EXAM_SLEEP_STORAGE_KEY); } catch (_) {}
    void requestExamWakeLockPhp();

    if (!sleepStart) return;
    const elapsedMs = Math.max(0, Date.now() - sleepStart);
    if (elapsedMs >= 800) {
      const lostSec = Math.floor(elapsedMs / 1000);
      if (lostSec > 0) {
        examState.remainingSec = Math.max(0, (examState.remainingSec || 0) - lostSec);
        syncExamTimerDom();
        if (examState.remainingSec <= 0) {
          void submitFinishExam('Waktu ujian telah habis.');
          return;
        }
      }
      showMobileResumeBannerPhp('Layar HP sempat nonaktif/sleep selama ' + formatSleepDurationLabel(Math.max(1, lostSec)) + '. Ujian tetap dilanjutkan selama waktu masih tersedia.');
    }
  }

  function onExamVisibilityChange() {
    if (!examState.isExamActive || !examState.armed || examState.finishing) return;

    if (!examState.isMobileDevice) {
      if (document.hidden) {
        triggerForcedExitPhp('Anda terdeteksi membuka tab baru, berpindah jendela, atau meminimalkan browser ujian. Sesi ujian otomatis dianggap selesai.');
      }
      return;
    }

    if (document.hidden) {
      recordMobileSleepStartPhp();
    } else {
      handleMobileResumePhp();
    }
  }

  function onExamFocus() {
    if (examState.blurCheckTimer) {
      clearTimeout(examState.blurCheckTimer);
      examState.blurCheckTimer = null;
    }
    if (examState.isMobileDevice && !document.hidden) {
      handleMobileResumePhp();
    }
  }

  function onExamBlur() {
    if (!examState.isExamActive || !examState.armed || examState.finishing) return;
    if (examState.blurCheckTimer) clearTimeout(examState.blurCheckTimer);
    if (examState.blurSecondaryTimer) clearTimeout(examState.blurSecondaryTimer);

    // Mobile sleep/lock-screen/notification shade can fire blur briefly; split-screen & new tab are guarded separately
    if (examState.isMobileDevice) return;

    examState.blurCheckTimer = setTimeout(() => {
      examState.blurCheckTimer = null;
      if (examState.isExamActive && examState.armed && !examState.finishing && (!document.hasFocus() || document.hidden)) {
        triggerForcedExitPhp('Anda terdeteksi membuka tab baru, berpindah aplikasi, atau meminimalkan jendela ujian. Sesi ujian otomatis dianggap selesai.');
      }
    }, 350);
  }

  function onExamResize() {
    if (!examState.isExamActive || !examState.armed || examState.finishing) return;
    if (!examState.isMobileDevice) {
      if (window.outerHeight < 120 || window.outerWidth < 120) {
        triggerForcedExitPhp('Anda terdeteksi meminimalkan jendela browser ujian. Sesi ujian otomatis dianggap selesai.');
      }
      return;
    }
    const initVp = examState.initialViewport || { w: 0, h: 0 };
    const vw = (window.visualViewport && window.visualViewport.width) || window.innerWidth;
    const vh = (window.visualViewport && window.visualViewport.height) || window.innerHeight;
    if (initVp.w > 0 && vw < initVp.w * 0.72) {
      triggerForcedExitPhp('Terdeteksi membuat layar HP menjadi 2 (split-screen) saat ujian berlangsung. Sesi ujian otomatis dianggap selesai.');
      return;
    }
    const activeTag = document.activeElement && document.activeElement.tagName;
    if (activeTag === 'INPUT' || activeTag === 'TEXTAREA') return;
    if (initVp.h > 0 && vh < initVp.h * 0.55) {
      triggerForcedExitPhp('Terdeteksi membuat layar HP menjadi 2 (split-screen) saat ujian berlangsung. Sesi ujian otomatis dianggap selesai.');
    }
  }

  function handleExamTabSignalPhp(raw) {
    if (!raw || typeof raw !== 'object') return;
    if (raw.type === 'CBT_PORTAL_TAB_PING' && raw.tabId && raw.tabId !== EXAM_TAB_ID) {
      if (typeof raw.ts === 'number' && Date.now() - raw.ts > 10000) return;
      triggerForcedExitPhp('Anda terdeteksi membuka tab browser baru saat ujian berlangsung. Sesi ujian otomatis dianggap selesai.');
    }
  }

  function onExamStoragePing(e) {
    if (!e || e.key !== EXAM_TAB_PING_KEY || !e.newValue) return;
    try {
      handleExamTabSignalPhp(JSON.parse(e.newValue));
    } catch (_) {}
  }

  function onExamPopState() {
    if (!examState.isExamActive) return;
    try {
      window.history.pushState({ cbtExamLock: true }, '', window.location.href);
    } catch (_) {}
    triggerForcedExitPhp('Anda mencoba kembali/keluar dari halaman ujian. Sesi ujian otomatis dianggap selesai.');
  }

  function onExamBeforeUnload(e) {
    if (!examState.isExamActive || examState.finishing) return;
    e.preventDefault();
    e.returnValue = 'Keluar dari halaman ujian akan menganggap ujian selesai.';
  }

  function onExamPageHide(e) {
    if (examState.isMobileDevice) {
      if (examState.isExamActive && examState.armed && !examState.finishing) {
        recordMobileSleepStartPhp();
      }
      return;
    }
    if ((e && e.persisted) || !examState.isExamActive || examState.finishing) return;
    if (!studentObj || !examState.exam) return;
    examState.finishing = true;
    try {
      void fetch('api_cbt.php?action=finish_exam', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
          nomerUjian: studentObj.XNomerUjian,
          token: examState.exam.XTokenUjian
        }),
        keepalive: true
      });
    } catch (_) {}
  }

  function onExamKeyDown(e) {
    if (!examState.isExamActive) return;
    const target = e.target;
    const isTextArea = target && target.tagName === 'TEXTAREA';
    const key = String(e.key || '').toLowerCase();
    if (
      e.key === 'Escape' ||
      e.key === 'F5' ||
      e.key === 'F11' ||
      e.key === 'F12' ||
      e.key === 'PrintScreen' ||
      (e.altKey && (e.key === 'ArrowLeft' || e.key === 'ArrowRight')) ||
      ((e.ctrlKey || e.metaKey) && ['r', 'w', 't', 'n', 'p', 'u', 's'].includes(key)) ||
      ((e.ctrlKey || e.metaKey) && e.shiftKey && ['i', 'j', 'c'].includes(key)) ||
      (!isTextArea && (e.ctrlKey || e.metaKey) && ['c', 'v', 'x', 'a'].includes(key))
    ) {
      e.preventDefault();
      e.stopPropagation();
    }
  }

  function onExamContextMenu(e) {
    if (examState.isExamActive) {
      e.preventDefault();
    }
  }

  function attachExamLockListeners() {
    document.documentElement.classList.add('cbt-exam-locked');
    document.body.classList.add('cbt-exam-locked');
    if (typeof toggleSidebar === 'function') {
      try { toggleSidebar(false); } catch (_) {}
    }
    if (examState.listenersAttached) return;
    examState.listenersAttached = true;
    examState.prevOverflow = document.body.style.overflow || '';
    examState.prevOverscroll = document.documentElement.style.overscrollBehavior || '';
    document.body.style.overflow = 'hidden';
    document.documentElement.style.overscrollBehavior = 'none';
    examState.isExamActive = true;
    examState.finishing = false;
    examState.armed = false;
    examState.hiddenAt = null;
    examState.mobileNotice = '';
    examState.isMobileDevice = isMobileExamDevice();
    examState.initialViewport = { w: window.innerWidth || 0, h: window.innerHeight || 0 };
    void requestExamWakeLockPhp();

    if (examState.armTimer) clearTimeout(examState.armTimer);
    examState.armTimer = setTimeout(() => {
      examState.armed = true;
    }, 1200);
    try {
      window.history.pushState({ cbtExamLock: true }, '', window.location.href);
    } catch (_) {}

    try {
      if (typeof BroadcastChannel !== 'undefined') {
        examState.lockChannel = new BroadcastChannel(EXAM_LOCK_CHANNEL_NAME);
        examState.lockChannel.onmessage = (event) => {
          handleExamTabSignalPhp(event.data);
        };
      }
    } catch (_) {}

    document.addEventListener('visibilitychange', onExamVisibilityChange);
    window.addEventListener('blur', onExamBlur);
    window.addEventListener('focus', onExamFocus);
    window.addEventListener('pageshow', onExamFocus);
    window.addEventListener('resize', onExamResize);
    if (window.visualViewport) window.visualViewport.addEventListener('resize', onExamResize);
    window.addEventListener('storage', onExamStoragePing);
    window.addEventListener('popstate', onExamPopState);
    window.addEventListener('beforeunload', onExamBeforeUnload);
    window.addEventListener('pagehide', onExamPageHide);
    window.addEventListener('keydown', onExamKeyDown, true);
    document.addEventListener('contextmenu', onExamContextMenu);
  }

  function detachExamLockListeners() {
    document.documentElement.classList.remove('cbt-exam-locked');
    document.body.classList.remove('cbt-exam-locked');
    if (examState.armTimer) {
      clearTimeout(examState.armTimer);
      examState.armTimer = null;
    }
    if (examState.mobileNoticeTimer) {
      clearTimeout(examState.mobileNoticeTimer);
      examState.mobileNoticeTimer = null;
    }
    if (examState.blurCheckTimer) {
      clearTimeout(examState.blurCheckTimer);
      examState.blurCheckTimer = null;
    }
    if (examState.blurSecondaryTimer) {
      clearTimeout(examState.blurSecondaryTimer);
      examState.blurSecondaryTimer = null;
    }
    examState.hiddenAt = null;
    examState.mobileNotice = '';
    try { localStorage.removeItem(EXAM_SLEEP_STORAGE_KEY); } catch (_) {}
    releaseExamWakeLockPhp();
    if (examState.lockChannel) {
      try { examState.lockChannel.close(); } catch (_) {}
      examState.lockChannel = null;
    }
    examState.isExamActive = false;
    examState.armed = false;
    if (examState.listenersAttached) {
      examState.listenersAttached = false;
      document.body.style.overflow = examState.prevOverflow || '';
      document.documentElement.style.overscrollBehavior = examState.prevOverscroll || '';
      document.removeEventListener('visibilitychange', onExamVisibilityChange);
      window.removeEventListener('blur', onExamBlur);
      window.removeEventListener('focus', onExamFocus);
      window.removeEventListener('pageshow', onExamFocus);
      window.removeEventListener('resize', onExamResize);
      if (window.visualViewport) window.visualViewport.removeEventListener('resize', onExamResize);
      window.removeEventListener('storage', onExamStoragePing);
      window.removeEventListener('popstate', onExamPopState);
      window.removeEventListener('beforeunload', onExamBeforeUnload);
      window.removeEventListener('pagehide', onExamPageHide);
      window.removeEventListener('keydown', onExamKeyDown, true);
      document.removeEventListener('contextmenu', onExamContextMenu);
    }
  }

  function getExamStats() {
    const items = examState.items || [];
    const answered = items.filter((it) => {
      const a = it.answer || {};
      return String(a.XJawaban || '') !== '' || String(a.XJawabanEsai || '').trim() !== '';
    }).length;
    const ragu = items.filter((it) => (it.answer || {}).XRagu === '1').length;
    return { answered, ragu, total: items.length };
  }

  function saveCurrentQuestionIdx() {
    try {
      if (studentObj && examState.exam) {
        sessionStorage.setItem('cbt_idx_' + studentObj.XNomerUjian + '_' + examState.exam.XTokenUjian, String(examState.idx || 0));
      }
    } catch (_) {}
  }

  async function submitFinishExam(forcedReason) {
    if (examState.finishing) return;
    examState.finishing = true;
    stopExamTimer();

    try {
      if (studentObj && examState.exam) {
        sessionStorage.removeItem('cbt_idx_' + studentObj.XNomerUjian + '_' + examState.exam.XTokenUjian);
      }
    } catch (_) {}

    let n = null;
    try {
      const res = await C.cbtApi('finish_exam', {
        method: 'POST',
        body: JSON.stringify({ nomerUjian: studentObj.XNomerUjian, token: examState.exam.XTokenUjian })
      });
      n = res.nilai || null;
    } catch (err) {
      if (!forcedReason) {
        examState.finishing = false;
        startExamTimer();
        throw err;
      }
    }

    detachExamLockListeners();

    const box = document.getElementById('cbtStudentContent');
    if (!box) return;
    const reasonText = typeof forcedReason === 'string' ? forcedReason : '';
    const mapelLabel = (examState.exam && (examState.exam.XNamaMapel || examState.exam.XKodeSoal)) || 'Evaluasi Pembelajaran';

    box.innerHTML =
      '<div class="max-w-xl mx-auto py-6 md:py-10">' +
      '<div class="bg-white rounded-2xl shadow-md overflow-hidden border border-slate-100">' +
      '<div class="px-6 py-8 text-center text-white ' + (reasonText ? 'bg-gradient-to-r from-rose-600 via-red-600 to-amber-500' : 'bg-gradient-to-r from-emerald-600 via-teal-600 to-sky-600') + '">' +
      '<div class="flex items-center justify-center gap-3 mb-4">' +
      (schoolLogoUrl
        ? '<div class="w-14 h-14 rounded-2xl bg-white p-1.5 border border-white/60 shadow-md flex items-center justify-center overflow-hidden">' +
          '<img src="' + C.esc(schoolLogoUrl) + '" data-fallback-logo="' + C.esc(defaultSchoolLogoUrl) + '" alt="Logo ' + C.esc(schoolNameLabel) + '" referrerpolicy="no-referrer" class="w-full h-full object-contain rounded-xl" onerror="if(!this.dataset.triedFallback&&this.dataset.fallbackLogo){this.dataset.triedFallback=\'1\';this.src=this.dataset.fallbackLogo;return;}this.parentElement.remove();"></div>'
        : '') +
      '<div class="w-14 h-14 rounded-2xl bg-white/20 border border-white/30 flex items-center justify-center">' +
      '<i data-lucide="' + (reasonText ? 'shield-alert' : 'award') + '" class="w-8 h-8 text-white"></i>' +
      '</div></div>' +
      '<h2 class="font-extrabold text-2xl font-display">' + (reasonText ? 'Ujian Dianggap Selesai' : 'Ujian Telah Selesai!') + '</h2>' +
      '<p class="text-xs md:text-sm text-white/90 mt-1.5">' + C.esc(mapelLabel) + (schoolNameLabel ? ' &middot; ' + C.esc(schoolNameLabel) : '') + '</p>' +
      '</div>' +
      '<div class="p-6 md:p-8 text-center space-y-6">' +
      (reasonText
        ? '<div class="bg-rose-50 border border-rose-200 text-rose-800 text-xs font-medium px-4 py-3.5 rounded-xl text-left leading-relaxed flex items-start gap-2.5">' +
          '<i data-lucide="shield-alert" class="w-4 h-4 text-rose-600 shrink-0 mt-0.5"></i><span>' + C.esc(reasonText) + '</span></div>'
        : '') +
      '<p class="text-sm text-slate-600 leading-relaxed">Terima kasih <strong class="text-slate-900">' + C.esc(studentObj.XNamaSiswa) + '</strong> (' + C.esc(studentObj.XNomerUjian) + '). Seluruh jawaban terakhir Anda untuk <strong class="text-slate-900">' + C.esc(mapelLabel) + '</strong> telah tersimpan dengan aman.</p>' +
      (n
        ? '<div class="grid grid-cols-2 sm:grid-cols-4 gap-3">' +
          '<div class="bg-emerald-50 border border-emerald-200/80 rounded-xl p-4"><div class="text-xs font-medium text-emerald-700">Benar</div><div class="text-2xl font-extrabold text-emerald-700 tabular-nums mt-1">' + C.esc(n.XBenar ?? 0) + '</div></div>' +
          '<div class="bg-rose-50 border border-rose-200/80 rounded-xl p-4"><div class="text-xs font-medium text-rose-700">Salah</div><div class="text-2xl font-extrabold text-rose-700 tabular-nums mt-1">' + C.esc(n.XSalah ?? 0) + '</div></div>' +
          '<div class="bg-indigo-50 border border-indigo-200/80 rounded-xl p-4"><div class="text-xs font-medium text-indigo-700">Nilai PG</div><div class="text-2xl font-extrabold text-indigo-700 tabular-nums mt-1">' + C.esc(n.XNilai ?? 0) + '</div></div>' +
          '<div class="bg-gradient-to-br from-sky-500 to-indigo-600 rounded-xl p-4 text-white shadow-xs"><div class="text-xs font-medium text-sky-100">Total</div><div class="text-2xl font-extrabold tabular-nums mt-1">' + C.esc(n.XTotalNilai ?? 0) + '</div></div>' +
          '</div>'
        : '') +
      '<p class="text-xs text-slate-500">Nilai soal esai (jika tersedia) akan dikoreksi oleh guru pengampu.</p>' +
      '<div class="flex flex-wrap gap-3 pt-1">' +
      '<button type="button" id="cbtBackConfirm" class="flex-1 bg-gradient-to-r from-indigo-600 via-sky-600 to-teal-500 hover:from-indigo-700 hover:via-sky-700 hover:to-teal-600 text-white font-bold py-2.5 px-5 rounded-xl text-sm transition-all cursor-pointer shadow-sm whitespace-nowrap">Kembali ke Konfirmasi</button>' +
      (!isStudentAccount
        ? '<a href="index.php?menu=ujian-cbt-dashboard" class="px-5 bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold py-2.5 rounded-xl text-sm transition-colors whitespace-nowrap inline-flex items-center justify-center">Panel CBT</a>'
        : '') +
      '</div></div></div></div>';
    C.refreshIcons();
    const backBtn = document.getElementById('cbtBackConfirm');
    if (backBtn) backBtn.onclick = () => { window.location.reload(); };
  }

  function startExamTimer() {
    stopExamTimer();
    examTimerId = setInterval(() => {
      examState.remainingSec = Math.max(0, (examState.remainingSec || 0) - 1);
      syncExamTimerDom();
      if (examState.remainingSec <= 0) {
        void submitFinishExam('');
        return;
      }
      if (examState.remainingSec % 15 === 0 && studentObj && examState.exam) {
        C.cbtApi('exam_heartbeat', {
          method: 'POST',
          body: JSON.stringify({
            nomerUjian: studentObj.XNomerUjian,
            token: examState.exam.XTokenUjian,
            sisaWaktu: formatSeconds(examState.remainingSec)
          })
        }).catch(() => {});
      }
    }, 1000);
  }

  function renderExamItem(preserveScroll) {
    const box = document.getElementById('cbtStudentContent');
    if (!box) return;
    const prevOverlay = document.getElementById('cbtLockedOverlay');
    const savedScrollTop = preserveScroll && prevOverlay ? prevOverlay.scrollTop : 0;
    const it = examState.items[examState.idx];
    if (!it) {
      box.innerHTML = '<div class="bg-white p-8 rounded-2xl shadow-sm text-center text-sm text-slate-500">Belum ada soal dalam paket ini.</div>';
      return;
    }
    saveCurrentQuestionIdx();
    const q = it.question || {};
    const ans = it.answer || {};
    const stats = getExamStats();
    const progressPct = stats.total > 0 ? Math.round((stats.answered / stats.total) * 100) : 0;
    const fontScale = examState.fontScale || 'md';
    const fontCls = fontScale === 'sm' ? 'text-sm' : (fontScale === 'lg' ? 'text-xl' : 'text-base');

    const mediaParts = [];
    if (q.XGambarTanya) {
      if (C.isSafeMediaUrl(q.XGambarTanya)) {
        mediaParts.push(C.renderMediaBlock(q.XGambarTanya, 'image', 'max-h-72 max-w-full rounded-xl border border-slate-200 bg-white object-contain'));
      } else {
        mediaParts.push('<div class="inline-flex items-center gap-1.5 bg-sky-50 border border-sky-200/80 text-sky-800 px-3 py-2 rounded-xl"><i data-lucide="image" class="w-3.5 h-3.5 text-sky-600"></i>Lampiran Gambar: <span class="font-mono">' + C.esc(q.XGambarTanya) + '</span></div>');
      }
    }
    if (q.XAudioTanya) {
      if (C.isSafeMediaUrl(q.XAudioTanya)) {
        mediaParts.push(C.renderMediaBlock(q.XAudioTanya, 'audio'));
      } else {
        mediaParts.push('<div class="inline-flex items-center gap-1.5 bg-emerald-50 border border-emerald-200/80 text-emerald-800 px-3 py-2 rounded-xl mr-2"><i data-lucide="volume-2" class="w-3.5 h-3.5 text-emerald-600"></i>Lampiran Audio: <span class="font-mono">' + C.esc(q.XAudioTanya) + '</span></div>');
      }
    }
    if (q.XVideoTanya) {
      if (C.isSafeMediaUrl(q.XVideoTanya)) {
        mediaParts.push(C.renderMediaBlock(q.XVideoTanya, 'video'));
      } else {
        mediaParts.push('<div class="inline-flex items-center gap-1.5 bg-rose-50 border border-rose-200/80 text-rose-800 px-3 py-2 rounded-xl"><i data-lucide="video" class="w-3.5 h-3.5 text-rose-600"></i>Lampiran Video: <span class="font-mono">' + C.esc(q.XVideoTanya) + '</span></div>');
      }
    }
    const mediaHtml = mediaParts.length > 0 ? '<div class="mb-6 space-y-3 text-xs text-slate-600">' + mediaParts.join('') + '</div>' : '';

    const bodyHtml = Number(ans.XJenisSoal) === 2
      ? '<div><label class="block text-xs font-semibold text-indigo-800 mb-2">Ketik jawaban esai Anda di bawah ini</label>' +
        '<textarea id="cbtEssay" rows="7" class="w-full select-text bg-sky-50/40 focus:bg-white border border-slate-200 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100 rounded-xl p-4 text-sm text-slate-900 outline-none transition-all" placeholder="Tuliskan jawaban uraian Anda secara lengkap...">' + C.esc(ans.XJawabanEsai || '') + '</textarea></div>'
      : '<div class="space-y-2.5">' + (it.options || []).map((o) => {
          const selected = ans.XJawaban === o.letter;
          return '<button type="button" data-opt="' + C.esc(o.letter) + '" class="w-full text-left flex items-start gap-3.5 p-3.5 rounded-xl border transition-all duration-150 cursor-pointer ' +
            (selected ? 'bg-gradient-to-r from-indigo-50 via-sky-50 to-indigo-50/70 border-indigo-500 ring-1 ring-indigo-300 text-slate-900 shadow-xs' : 'bg-white border-slate-200/90 hover:bg-sky-50/50 hover:border-sky-300 text-slate-800') + '">' +
            '<span class="w-8 h-8 rounded-lg flex items-center justify-center font-bold text-xs shrink-0 transition-all duration-150 ' + (selected ? 'bg-gradient-to-br from-indigo-600 to-sky-500 text-white shadow-xs' : 'bg-slate-100 text-slate-600') + '">' + C.esc(o.letter) + '</span>' +
            '<span class="flex-1 min-w-0 flex flex-col gap-2">' +
            (o.text ? '<span class="pt-1 leading-snug">' + C.renderMathText(o.text) + '</span>' : '') +
            (o.image
              ? (C.isSafeMediaUrl(o.image)
                ? C.renderMediaBlock(o.image, 'image', 'max-h-48 max-w-full rounded-xl border border-slate-200 bg-white object-contain self-start')
                : '<span class="inline-flex items-center gap-1.5 text-xs bg-sky-50 border border-sky-200/80 text-sky-800 px-2.5 py-1.5 rounded-lg self-start"><i data-lucide="image" class="w-3.5 h-3.5 text-sky-600 shrink-0"></i><span class="font-mono truncate max-w-xs">' + C.esc(o.image) + '</span></span>')
              : '') +
            '</span></button>';
        }).join('') + '</div>';

    const gridHtml = examState.showGrid
      ? '<aside class="w-full lg:w-68 shrink-0 bg-white rounded-2xl shadow-sm overflow-hidden border border-indigo-100/80">' +
        '<div class="h-1.5 bg-gradient-to-r from-sky-500 via-indigo-500 to-violet-500"></div>' +
        '<div class="p-5">' +
        '<div class="flex items-center justify-between mb-4 pb-3 border-b border-slate-100"><h3 class="font-bold text-sm text-slate-900 font-display">Navigasi Soal</h3>' +
        '<button type="button" id="cbtCloseGrid" class="p-1 text-slate-400 hover:text-slate-700 rounded-lg cursor-pointer" aria-label="Tutup navigasi soal"><i data-lucide="x" class="w-4 h-4"></i></button></div>' +
        '<div class="grid grid-cols-5 gap-2">' +
        examState.items.map((gIt, gIdx) => {
          const ga = gIt.answer || {};
          const isAnswered = String(ga.XJawaban || '') !== '' || String(ga.XJawabanEsai || '').trim() !== '';
          const isRagu = ga.XRagu === '1';
          const isCurr = gIdx === examState.idx;
          const bCls = isRagu
            ? 'bg-gradient-to-br from-amber-400 to-orange-500 text-white shadow-xs'
            : (isAnswered ? 'bg-gradient-to-br from-emerald-500 to-teal-600 text-white shadow-xs' : 'bg-slate-100 text-slate-700 hover:bg-sky-50 hover:text-sky-700');
          return '<button type="button" data-jump="' + gIdx + '" class="relative h-10 rounded-xl font-bold text-xs flex items-center justify-center transition-all cursor-pointer tabular-nums ' + bCls + (isCurr ? ' ring-2 ring-indigo-500 ring-offset-2' : '') + '">' + C.esc(ga.Urut) +
            (ga.XJawaban ? '<span class="absolute -top-1 -right-1 w-4 h-4 rounded-full bg-white text-teal-700 text-[9px] font-extrabold flex items-center justify-center shadow-xs border border-teal-200">' + C.esc(ga.XJawaban) + '</span>' : '') +
            '</button>';
        }).join('') +
        '</div>' +
        '<div class="mt-4 pt-3 border-t border-slate-100 text-xs space-y-2 text-slate-600 tabular-nums">' +
        '<div class="flex justify-between items-center"><span>Sudah dijawab</span><strong class="text-emerald-700">' + stats.answered + '</strong></div>' +
        '<div class="flex justify-between items-center"><span>Ragu-ragu</span><strong class="text-amber-700">' + stats.ragu + '</strong></div>' +
        '<div class="flex justify-between items-center"><span>Belum dijawab</span><strong class="text-slate-700">' + (stats.total - stats.answered) + '</strong></div>' +
        '</div>' +
        '<button type="button" id="cbtOpenFinishSide" class="mt-4 w-full bg-gradient-to-r from-emerald-500 to-teal-600 hover:from-emerald-600 hover:to-teal-700 text-white font-bold text-xs py-2.5 rounded-xl transition-all cursor-pointer shadow-xs">Selesai &amp; Kumpulkan</button>' +
        '</div></aside>'
      : '';

    const isCurrRagu = ans.XRagu === '1';

    box.innerHTML =
      '<div id="cbtLockedOverlay" class="fixed inset-0 z-[120] min-h-[100dvh] bg-slate-100 overflow-y-auto overscroll-none select-none">' +
      '<div class="cbt-exam-frame max-w-5xl mx-auto p-4 sm:p-6 md:p-8 lg:p-10 space-y-4 sm:space-y-5">' +
      '<div class="bg-gradient-to-r from-indigo-950 via-slate-900 to-teal-950 text-slate-100 rounded-2xl px-4 py-2.5 flex flex-wrap items-center justify-between gap-2 text-xs shadow-sm">' +
      '<div class="flex items-center gap-2 min-w-0"><i data-lucide="lock" class="w-3.5 h-3.5 text-amber-400 shrink-0"></i><span class="font-semibold text-amber-300 whitespace-nowrap">Mode Ujian Terkunci</span>' +
      '<span class="text-slate-300 hidden sm:inline truncate">&middot; Jangan pindah tab/browser atau split-screen HP. Sleep HP tidak menutup soal.</span></div></div>' +
      '<div id="cbtMobileResumeBanner" role="status" aria-live="polite" class="' + (examState.mobileNotice ? '' : 'hidden ') + 'bg-amber-50 border border-amber-300 text-amber-950 rounded-2xl px-4 py-3 flex items-center justify-between gap-3 text-xs font-medium shadow-xs">' +
      '<div class="flex items-center gap-2.5 min-w-0"><i data-lucide="bell-ring" class="w-4 h-4 text-amber-600 shrink-0"></i><span id="cbtMobileResumeText">' + C.esc(examState.mobileNotice || '') + '</span></div>' +
      '<button type="button" id="cbtCloseMobileResume" class="p-1 text-amber-700 hover:text-amber-950 rounded-lg cursor-pointer shrink-0" aria-label="Tutup pemberitahuan"><i data-lucide="x" class="w-3.5 h-3.5"></i></button></div>' +
      '<div class="bg-white rounded-2xl shadow-sm border border-indigo-100/80 px-5 py-3.5 flex flex-wrap items-center justify-between gap-4">' +
      '<div class="flex items-center gap-3 min-w-0">' +
      '<div class="w-10 h-10 rounded-xl bg-white p-1 border border-slate-200/90 shadow-xs flex items-center justify-center shrink-0 overflow-hidden">' +
      (schoolLogoUrl
        ? '<img src="' + C.esc(schoolLogoUrl) + '" data-fallback-logo="' + C.esc(defaultSchoolLogoUrl) + '" alt="Logo ' + C.esc(schoolNameLabel) + '" referrerpolicy="no-referrer" class="w-full h-full object-contain rounded-lg" onerror="if(!this.dataset.triedFallback&&this.dataset.fallbackLogo){this.dataset.triedFallback=\'1\';this.src=this.dataset.fallbackLogo;return;}this.style.display=\'none\';if(this.nextElementSibling)this.nextElementSibling.style.display=\'flex\';">' +
          '<div class="w-full h-full rounded-lg bg-gradient-to-br from-indigo-600 to-sky-500 text-white items-center justify-center" style="display:none"><i data-lucide="book-open-check" class="w-5 h-5"></i></div>'
        : '<div class="w-full h-full rounded-lg bg-gradient-to-br from-indigo-600 to-sky-500 text-white flex items-center justify-center"><i data-lucide="book-open-check" class="w-5 h-5"></i></div>') +
      '</div>' +
      '<div class="min-w-0"><div class="font-bold text-base text-slate-900 font-display truncate">' + C.esc(examState.exam.XNamaMapel || examState.exam.XKodeSoal || 'Ujian Online') + '</div>' +
      '<div class="text-xs text-slate-500 mt-0.5 truncate">' + C.esc(studentObj.XNamaSiswa) + ' <span class="mx-1 text-slate-300">&middot;</span> ' + C.esc(studentObj.XNomerUjian) +
      (resolvedClassName ? ' <span class="mx-1 text-slate-300">&middot;</span> ' + C.esc(resolvedClassName) : '') + '</div></div></div>' +
      '<div class="flex items-center gap-3 shrink-0 ml-auto">' +
      '<div class="hidden md:flex flex-col items-end gap-1 w-32">' +
      '<div class="text-[11px] font-semibold text-slate-600 tabular-nums">Progres ' + progressPct + '%</div>' +
      '<div class="w-full h-2 bg-slate-100 rounded-full overflow-hidden"><div class="h-full bg-gradient-to-r from-emerald-500 via-teal-500 to-sky-500 transition-all duration-300" style="width:' + progressPct + '%"></div></div></div>' +
      '<div id="cbtTimerVal" class="px-3.5 py-2 rounded-xl flex items-center gap-2 transition-colors ' + getTimerBadgeClass(examState.remainingSec) + '">' +
      '<i data-lucide="clock" class="w-4 h-4 shrink-0"></i><span id="cbtTimerText" class="font-mono font-bold text-sm tracking-wider tabular-nums">' + C.esc(formatSeconds(examState.remainingSec)) + '</span></div>' +
      '<button type="button" id="cbtToggleGrid" class="bg-indigo-50 hover:bg-indigo-100 border border-indigo-200/80 text-indigo-800 text-xs font-bold px-3.5 py-2 rounded-xl flex items-center gap-1.5 transition-colors whitespace-nowrap shrink-0 cursor-pointer tabular-nums">' +
      '<i data-lucide="layout-grid" class="w-4 h-4"></i> Soal (' + stats.answered + '/' + stats.total + ')</button>' +
      '</div></div>' +
      '<div class="flex flex-col lg:flex-row gap-5 items-start">' +
      '<div class="flex-1 w-full space-y-4">' +
      '<div class="bg-white rounded-2xl shadow-sm overflow-hidden border border-slate-200/70">' +
      '<div class="h-1.5 bg-gradient-to-r from-indigo-500 via-sky-500 to-emerald-500"></div>' +
      '<div class="px-6 py-4 border-b border-slate-100 bg-gradient-to-r from-slate-50/80 to-indigo-50/30 flex flex-wrap items-center justify-between gap-2">' +
      '<div class="flex items-center gap-2.5 text-sm">' +
      '<span class="inline-flex items-center justify-center bg-gradient-to-br from-indigo-600 to-sky-600 text-white font-bold text-xs px-3 py-1 rounded-lg tabular-nums">Soal No. ' + C.esc(ans.Urut) + '</span>' +
      '<span class="text-slate-300" aria-hidden="true">&middot;</span>' +
      '<span class="text-xs font-semibold text-slate-600">' + (Number(ans.XJenisSoal) === 2 ? 'Esai' : 'Pilihan Ganda') + '</span>' +
      (isCurrRagu ? '<span class="text-slate-300" aria-hidden="true">&middot;</span><span class="text-xs font-bold text-amber-700">Ditandai ragu-ragu</span>' : '') +
      '</div>' +
      '<div class="flex items-center gap-1 bg-slate-100 p-1 rounded-xl text-xs">' +
      '<button type="button" data-fscale="sm" class="px-2.5 py-1 rounded-lg font-semibold transition-colors cursor-pointer ' + (fontScale === 'sm' ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-600 hover:text-slate-900') + '">A-</button>' +
      '<button type="button" data-fscale="md" class="px-2.5 py-1 rounded-lg font-semibold transition-colors cursor-pointer ' + (fontScale === 'md' ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-600 hover:text-slate-900') + '">A</button>' +
      '<button type="button" data-fscale="lg" class="px-2.5 py-1 rounded-lg font-semibold transition-colors cursor-pointer ' + (fontScale === 'lg' ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-600 hover:text-slate-900') + '">A+</button>' +
      '</div></div>' +
      '<div class="p-6 md:p-7 ' + fontCls + '"><div class="text-slate-900 leading-relaxed mb-6 whitespace-pre-wrap">' + C.renderMathText(q.XTanya || 'Soal tidak tersedia.') + '</div>' + mediaHtml + bodyHtml + '</div></div>' +
      '<div class="flex flex-wrap items-center justify-between gap-3">' +
      '<button type="button" id="cbtPrev" ' + (examState.idx === 0 ? 'disabled' : '') + ' class="bg-white hover:bg-slate-50 disabled:opacity-40 text-slate-700 border border-slate-200 shadow-xs font-semibold text-xs md:text-sm px-4 py-2.5 rounded-xl flex items-center gap-1.5 transition-colors cursor-pointer whitespace-nowrap"><i data-lucide="chevron-left" class="w-4 h-4"></i> Sebelumnya</button>' +
      '<label class="cursor-pointer font-bold text-xs md:text-sm px-4 py-2.5 rounded-xl flex items-center gap-2 select-none transition-all border ' + (isCurrRagu ? 'bg-gradient-to-r from-amber-400 to-orange-500 border-amber-500 text-white shadow-xs' : 'bg-amber-50 hover:bg-amber-100 border-amber-200 text-amber-800') + '">' +
      '<input type="checkbox" id="cbtRaguCheck" class="w-4 h-4 accent-amber-600"' + (isCurrRagu ? ' checked' : '') + '>' +
      '<i data-lucide="flag" class="w-3.5 h-3.5"></i> Ragu-ragu</label>' +
      (examState.idx < examState.items.length - 1
        ? '<button type="button" id="cbtNext" class="bg-gradient-to-r from-indigo-600 to-sky-600 hover:from-indigo-700 hover:to-sky-700 text-white font-bold text-xs md:text-sm px-5 py-2.5 rounded-xl flex items-center gap-1.5 transition-all cursor-pointer shadow-xs whitespace-nowrap">Berikutnya <i data-lucide="chevron-right" class="w-4 h-4"></i></button>'
        : '<button type="button" id="cbtFinish" class="bg-gradient-to-r from-emerald-500 to-teal-600 hover:from-emerald-600 hover:to-teal-700 text-white font-bold text-xs md:text-sm px-6 py-2.5 rounded-xl flex items-center gap-1.5 transition-all cursor-pointer shadow-xs whitespace-nowrap"><i data-lucide="check-circle-2" class="w-4 h-4"></i> Selesai Ujian</button>') +
      '</div></div>' + gridHtml + '</div>' +
      '<div id="cbtConfirmFinishModal" class="hidden fixed inset-0 bg-slate-900/55 backdrop-blur-[2px] flex items-center justify-center p-4 z-[140]">' +
      '<div class="bg-white rounded-2xl shadow-xl max-w-md w-full overflow-hidden border border-slate-100">' +
      '<div class="px-6 py-4 bg-gradient-to-r from-emerald-600 via-teal-600 to-sky-600 text-white font-bold text-base font-display flex items-center gap-2"><i data-lucide="check-circle-2" class="w-5 h-5 shrink-0"></i>Konfirmasi Mengakhiri Ujian</div>' +
      '<div class="p-6 text-sm space-y-4 text-slate-600"><p>Apakah Anda yakin ingin mengakhiri ujian <strong class="text-slate-900">' + C.esc(examState.exam.XNamaMapel || examState.exam.XKodeSoal) + '</strong>?</p>' +
      '<div class="grid grid-cols-2 gap-2.5 text-xs tabular-nums">' +
      '<div class="bg-sky-50 border border-sky-100 p-3 rounded-xl flex justify-between items-center"><span class="text-sky-700">Total Soal</span><strong class="text-sky-900 text-sm">' + stats.total + '</strong></div>' +
      '<div class="bg-emerald-50 border border-emerald-100 p-3 rounded-xl flex justify-between items-center"><span class="text-emerald-700">Dijawab</span><strong class="text-emerald-900 text-sm">' + stats.answered + '</strong></div>' +
      '<div class="bg-amber-50 border border-amber-100 p-3 rounded-xl flex justify-between items-center"><span class="text-amber-700">Ragu-ragu</span><strong class="text-amber-900 text-sm">' + stats.ragu + '</strong></div>' +
      '<div class="bg-slate-50 border border-slate-200 p-3 rounded-xl flex justify-between items-center"><span class="text-slate-600">Belum</span><strong class="text-slate-900 text-sm">' + (stats.total - stats.answered) + '</strong></div>' +
      '</div>' +
      (stats.ragu > 0 ? '<div class="text-xs text-amber-900 bg-amber-50 border border-amber-200 p-3 rounded-xl font-medium">Masih ada ' + stats.ragu + ' soal yang ditandai ragu-ragu.</div>' : '') +
      '</div>' +
      '<div class="px-6 py-4 bg-slate-50/80 border-t border-slate-100 flex justify-end gap-2.5">' +
      '<button type="button" id="cbtCancelFinish" class="px-4 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-200/70 rounded-xl transition-colors cursor-pointer">Batal</button>' +
      '<button type="button" id="cbtConfirmFinishBtn" class="px-5 py-2 text-xs font-bold bg-gradient-to-r from-emerald-500 to-teal-600 hover:from-emerald-600 hover:to-teal-700 text-white rounded-xl transition-all cursor-pointer disabled:opacity-60 shadow-xs">Ya, Selesai</button>' +
      '</div></div></div></div></div>';

    const newOverlay = document.getElementById('cbtLockedOverlay');
    if (newOverlay) newOverlay.scrollTop = savedScrollTop;

    C.refreshIcons();

    box.querySelectorAll('[data-opt]').forEach((btn) => {
      btn.onclick = async () => {
        const letter = btn.dataset.opt;
        ans.XJawaban = letter;
        renderExamItem(true);
        try {
          await C.cbtApi('save_answer', {
            method: 'POST',
            body: JSON.stringify({ nomerUjian: studentObj.XNomerUjian, token: examState.exam.XTokenUjian, urut: ans.Urut, jawaban: letter })
          });
        } catch (err) {
          C.cbtFlash((err && err.message) ? err.message : 'Gagal menyimpan jawaban.', 'error');
        }
      };
    });

    const essay = document.getElementById('cbtEssay');
    if (essay) {
      essay.oninput = () => { ans.XJawabanEsai = essay.value; };
      essay.onblur = async () => {
        ans.XJawabanEsai = essay.value;
        try {
          await C.cbtApi('save_answer', {
            method: 'POST',
            body: JSON.stringify({ nomerUjian: studentObj.XNomerUjian, token: examState.exam.XTokenUjian, urut: ans.Urut, jawaban: essay.value })
          });
        } catch (err) {
          C.cbtFlash((err && err.message) ? err.message : 'Gagal menyimpan jawaban esai.', 'error');
        }
      };
    }

    const prev = document.getElementById('cbtPrev');
    if (prev) prev.onclick = () => { if (examState.idx > 0) { examState.idx--; renderExamItem(); } };
    const next = document.getElementById('cbtNext');
    if (next) next.onclick = () => { if (examState.idx < examState.items.length - 1) { examState.idx++; renderExamItem(); } };

    const raguCheck = document.getElementById('cbtRaguCheck');
    if (raguCheck) raguCheck.onchange = async () => {
      ans.XRagu = raguCheck.checked ? '1' : '0';
      renderExamItem(true);
      try {
        await C.cbtApi('save_ragu', {
          method: 'POST',
          body: JSON.stringify({ nomerUjian: studentObj.XNomerUjian, token: examState.exam.XTokenUjian, urut: ans.Urut, ragu: ans.XRagu === '1' })
        });
      } catch (err) {
        C.cbtFlash((err && err.message) ? err.message : 'Gagal menyimpan status ragu-ragu.', 'error');
      }
    };

    const closeMobileResume = document.getElementById('cbtCloseMobileResume');
    if (closeMobileResume) closeMobileResume.onclick = () => { showMobileResumeBannerPhp(''); };
    const tg = document.getElementById('cbtToggleGrid');
    if (tg) tg.onclick = () => { examState.showGrid = !examState.showGrid; renderExamItem(true); };
    const cg = document.getElementById('cbtCloseGrid');
    if (cg) cg.onclick = () => { examState.showGrid = false; renderExamItem(true); };

    box.querySelectorAll('[data-jump]').forEach((btn) => {
      btn.onclick = () => { examState.idx = Number(btn.dataset.jump) || 0; renderExamItem(false); };
    });
    box.querySelectorAll('[data-fscale]').forEach((btn) => {
      btn.onclick = () => { examState.fontScale = btn.dataset.fscale; renderExamItem(true); };
    });

    const openFinish = () => {
      const m = document.getElementById('cbtConfirmFinishModal');
      if (m) m.classList.remove('hidden');
    };
    const fin = document.getElementById('cbtFinish');
    if (fin) fin.onclick = openFinish;
    const finSide = document.getElementById('cbtOpenFinishSide');
    if (finSide) finSide.onclick = openFinish;
    const cancelFin = document.getElementById('cbtCancelFinish');
    if (cancelFin) cancelFin.onclick = () => {
      const m = document.getElementById('cbtConfirmFinishModal');
      if (m) m.classList.add('hidden');
    };
    const confirmFin = document.getElementById('cbtConfirmFinishBtn');
    if (confirmFin) confirmFin.onclick = () => {
      confirmFin.disabled = true;
      confirmFin.textContent = 'Menyimpan...';
      void submitFinishExam('');
    };
  }

  async function launchOrResumeExam(s, targetExam, typedToken) {
    const st = (targetExam && targetExam.attemptStatus) || '0';
    const token = String(typedToken || '').trim().toUpperCase() || (st === '1' && targetExam ? String(targetExam.XTokenUjian || '').toUpperCase() : '');
    if (!token) {
      throw new Error('Token ujian wajib diisi.');
    }
    try {
      const started = await C.cbtApi('exam_start', {
        method: 'POST',
        body: JSON.stringify({ nomerUjian: s.XNomerUjian, token })
      });
      const baseSec = parseDurationToSeconds((started.exam && started.exam.XLamaUjian) || '01:00:00');
      const savedSec = started.attempt && started.attempt.XSisaWaktu ? parseDurationToSeconds(started.attempt.XSisaWaktu) : baseSec;
      const loadedItems = started.items || [];
      let resumeIdx = 0;
      try {
        const storedIdx = Number(sessionStorage.getItem('cbt_idx_' + s.XNomerUjian + '_' + started.exam.XTokenUjian) || '0');
        if (!Number.isNaN(storedIdx) && storedIdx >= 0 && storedIdx < loadedItems.length) {
          resumeIdx = storedIdx;
        }
      } catch (_) {}

      examState.exam = started.exam;
      examState.items = loadedItems;
      examState.idx = resumeIdx;
      examState.showGrid = false;
      examState.fontScale = examState.fontScale || 'md';
      examState.remainingSec = (savedSec > 0 && savedSec <= baseSec) ? savedSec : baseSec;
      attachExamLockListeners();
      renderExamItem();
      startExamTimer();
    } catch (err) {
      detachExamLockListeners();
      throw err;
    }
  }

  broadcastExamTabPing();

  const heroPicker = document.getElementById('cbtHeroStudentPicker');
  if (heroPicker) {
    heroPicker.onchange = () => {
      const url = new URL(window.location.href);
      if (heroPicker.value) url.searchParams.set('nomer', heroPicker.value);
      else url.searchParams.delete('nomer');
      url.searchParams.delete('token');
      window.location.href = url.toString();
    };
  }

  const sel = document.getElementById('cbtExamSelect');
  if (sel) {
    sel.onchange = () => {
      const url = new URL(window.location.href);
      if (sel.value) url.searchParams.set('token', sel.value);
      else url.searchParams.delete('token');
      window.location.href = url.toString();
    };
  }

  const tokenInput = document.getElementById('cbtTokenInput');
  if (tokenInput) {
    tokenInput.oninput = () => { tokenInput.value = tokenInput.value.toUpperCase(); };
  }

  const showStuErr = (msg) => {
    const errBox = document.getElementById('cbtStuErr');
    if (errBox) {
      errBox.classList.remove('hidden');
      errBox.innerHTML = '<i data-lucide="shield-alert" class="w-4 h-4 shrink-0"></i><span>' + C.esc(msg) + '</span>';
      C.refreshIcons();
    }
  };

  const quickResume = document.getElementById('cbtQuickResumeBtn');
  if (quickResume && inProgressExObj) {
    quickResume.onclick = async () => {
      quickResume.disabled = true;
      quickResume.textContent = 'Menyiapkan...';
      try {
        await launchOrResumeExam(studentObj, inProgressExObj, '');
      } catch (err) {
        showStuErr(err.message);
        quickResume.disabled = false;
        quickResume.textContent = 'Lanjutkan Ujian';
      }
    };
  }

  const form = document.getElementById('cbtStartForm');
  if (form) {
    form.onsubmit = async (e) => {
      e.preventDefault();
      const btn = document.getElementById('cbtStartBtn');
      if (btn) { btn.disabled = true; btn.textContent = 'Menyiapkan Soal...'; }
      try {
        const tokenVal = String(new FormData(form).get('token') || '').trim().toUpperCase();
        await launchOrResumeExam(studentObj, selectedExObj, tokenVal);
      } catch (err) {
        showStuErr(err.message);
        if (btn) {
          btn.disabled = false;
          btn.textContent = attemptStatusInit === '1' ? 'Lanjutkan Ujian' : 'Mulai Ujian';
        }
      }
    };
  }

  C.refreshIcons();
})();
</script>
