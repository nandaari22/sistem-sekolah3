<?php
declare(strict_types=1);

/**
 * Modul Standalone: Catatan Guru & Wali
 * File: views/catatan_guru_wali.php
 * Sisipan menu tepat di bawah Raport-STS (sinkron dengan React ELearningView).
 */

require_once __DIR__ . '/cbt2/shared_helpers.php';

$cgwUserRole = (string)($user['role'] ?? 'guru');
$cgwIsSiswa = $cgwUserRole === 'siswa';
$cgwIsStaff = in_array($cgwUserRole, ['admin', 'guru'], true);
$cgwFlashMsg = null;
$cgwFlashType = 'success';

$cbt2Db = cbt2LoadDb();
if (is_array($state ?? null)) {
    cbt2SyncFromMainState($cbt2Db, $state);
} else {
    cbt2SyncMapelFromMain($cbt2Db);
}

$cgwActiveTp = cbt2ActiveTp($cbt2Db);
$cgwActiveSmt = cbt2ActiveSmt($cbt2Db);
$cgwSiswaMap = cbt2IndexBy($cbt2Db['master_siswa'] ?? [], 'id_siswa');
$cgwCurrentSiswa = cbt2ResolveStudentRecord($cbt2Db, $user);
$cgwCurrentSiswaId = (int)($cgwCurrentSiswa['id_siswa'] ?? 0);
$cgwDefaultMapelId = (int)($cbt2Db['master_mapel'][0]['id_mapel'] ?? 8);

$cgwAllKelas = array_values($cbt2Db['master_kelas'] ?? []);
$cgwTingkatSet = [];
foreach ($cgwAllKelas as $k) {
    $lvl = (int)($k['level_id'] ?? 0);
    if ($lvl > 0) {
        $cgwTingkatSet[$lvl] = $lvl;
    }
}
ksort($cgwTingkatSet);
$cgwTingkatOptions = array_values($cgwTingkatSet);

$reqTingkat = (int)($_POST['tingkat'] ?? $_GET['tingkat'] ?? 0);
$cgwSelectedTingkat = in_array($reqTingkat, $cgwTingkatOptions, true)
    ? $reqTingkat
    : (int)($cgwTingkatOptions[0] ?? 0);

$cgwKelasInTingkat = array_values(array_filter(
    $cgwAllKelas,
    static fn (array $k): bool => $cgwSelectedTingkat === 0 || (int)($k['level_id'] ?? 0) === $cgwSelectedTingkat
));
usort(
    $cgwKelasInTingkat,
    static fn (array $a, array $b): int => strcmp((string)($a['nama_kelas'] ?? ''), (string)($b['nama_kelas'] ?? ''))
);

$reqKelasId = (int)($_POST['id_kelas'] ?? $_GET['kelas'] ?? 0);
$cgwSelectedKelasObj = null;
foreach ($cgwKelasInTingkat as $k) {
    if ((int)($k['id_kelas'] ?? 0) === $reqKelasId) {
        $cgwSelectedKelasObj = $k;
        break;
    }
}
if ($cgwSelectedKelasObj === null && count($cgwKelasInTingkat) > 0) {
    $cgwSelectedKelasObj = $cgwKelasInTingkat[0];
}
$cgwSelectedKelasId = (int)($cgwSelectedKelasObj['id_kelas'] ?? (cbt2ResolveStudentClassId($cbt2Db, $cgwCurrentSiswa, $user) ?: ($cgwAllKelas[0]['id_kelas'] ?? 1)));

$cgwStudentIdSet = [];
if (is_array($cgwSelectedKelasObj['jumlah_siswa'] ?? null)) {
    foreach ($cgwSelectedKelasObj['jumlah_siswa'] as $sid) {
        $sidInt = (int)$sid;
        if ($sidInt > 0) {
            $cgwStudentIdSet[$sidInt] = true;
        }
    }
}
foreach (($cbt2Db['kelas_siswa'] ?? []) as $ks) {
    if ((int)($ks['id_kelas'] ?? 0) === $cgwSelectedKelasId) {
        $sidInt = (int)($ks['id_siswa'] ?? 0);
        if ($sidInt > 0) {
            $cgwStudentIdSet[$sidInt] = true;
        }
    }
}

$cgwSiswaInKelas = array_values(array_filter(
    $cbt2Db['master_siswa'] ?? [],
    static fn (array $s): bool => isset($cgwStudentIdSet[(int)($s['id_siswa'] ?? 0)])
));
usort(
    $cgwSiswaInKelas,
    static fn (array $a, array $b): int => strcmp((string)($a['nama'] ?? ''), (string)($b['nama'] ?? ''))
);

$reqSiswaRaw = trim((string)($_POST['id_siswa'] ?? $_GET['siswa'] ?? ''));
$cgwSelectedSiswaId = 0;
if ($reqSiswaRaw !== '') {
    $candSid = (int)$reqSiswaRaw;
    foreach ($cgwSiswaInKelas as $s) {
        if ((int)($s['id_siswa'] ?? 0) === $candSid) {
            $cgwSelectedSiswaId = $candSid;
            break;
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $cgwIsStaff) {
    $cgwAction = trim((string)($_POST['cgw_action'] ?? ''));
    if ($cgwAction === 'create') {
        $scope = ($_POST['scope'] ?? 'mapel') === 'wali' ? 'wali' : 'mapel';
        $text = trim((string)($_POST['text'] ?? ''));
        $level = (string)($_POST['level'] ?? '1');
        if (!in_array($level, ['1', '2', '3', '4'], true)) {
            $level = '1';
        }
        $targetSiswaId = $cgwSelectedSiswaId > 0 ? $cgwSelectedSiswaId : null;
        $type = $targetSiswaId ? 2 : 1;
        $now = date('Y-m-d H:i:s');
        $activeTpId = (int)($cgwActiveTp['id_tp'] ?? 3);
        $activeSmtId = (int)($cgwActiveSmt['id_smt'] ?? 1);

        $rawPostSiswa = trim((string)($_POST['id_siswa'] ?? ''));
        $invalidPostSiswa = false;
        if ($rawPostSiswa !== '') {
            $postSiswaInt = (int)$rawPostSiswa;
            if ($postSiswaInt <= 0 || !isset($cgwStudentIdSet[$postSiswaInt])) {
                $invalidPostSiswa = true;
            }
        }

        if ($cgwSelectedKelasObj === null || $cgwSelectedKelasId <= 0) {
            $cgwFlashMsg = 'Kelas tujuan wajib dipilih dengan benar.';
            $cgwFlashType = 'error';
        } elseif ($invalidPostSiswa) {
            $cgwFlashMsg = 'Siswa yang dipilih tidak terdaftar di kelas tujuan tersebut.';
            $cgwFlashType = 'error';
        } elseif ($text !== '') {
            if ($scope === 'wali') {
                if (!isset($cbt2Db['kelas_catatan_wali']) || !is_array($cbt2Db['kelas_catatan_wali'])) {
                    $cbt2Db['kelas_catatan_wali'] = [];
                }
                array_unshift($cbt2Db['kelas_catatan_wali'], [
                    'id_catatan' => cbt2NextId($cbt2Db['kelas_catatan_wali'], 'id_catatan'),
                    'id_tp' => $activeTpId,
                    'id_smt' => $activeSmtId,
                    'type' => $type,
                    'level' => $level,
                    'tgl' => $now,
                    'id_siswa' => $targetSiswaId,
                    'id_kelas' => $cgwSelectedKelasId,
                    'text' => $text,
                    'readed' => '0',
                    'reading' => [],
                    'jml' => 0,
                ]);
            } else {
                if (!isset($cbt2Db['kelas_catatan_mapel']) || !is_array($cbt2Db['kelas_catatan_mapel'])) {
                    $cbt2Db['kelas_catatan_mapel'] = [];
                }
                array_unshift($cbt2Db['kelas_catatan_mapel'], [
                    'id_catatan' => cbt2NextId($cbt2Db['kelas_catatan_mapel'], 'id_catatan'),
                    'id_tp' => $activeTpId,
                    'id_smt' => $activeSmtId,
                    'type' => $type,
                    'id_siswa' => $targetSiswaId,
                    'id_mapel' => $cgwDefaultMapelId,
                    'id_kelas' => $cgwSelectedKelasId,
                    'id_guru' => 1,
                    'level' => $level,
                    'tgl' => $now,
                    'text' => $text,
                    'readed' => '0',
                    'reading' => [],
                    'jml' => 0,
                ]);
            }
            cbt2SaveDb($cbt2Db);
            $cgwFlashMsg = 'Catatan berhasil dikirim khusus ke kelas ' . (string)($cgwSelectedKelasObj['nama_kelas'] ?? '') . '.';
            $cgwFlashType = 'success';
        } else {
            $cgwFlashMsg = 'Isi catatan tidak boleh kosong.';
            $cgwFlashType = 'error';
        }
    } elseif ($cgwAction === 'delete') {
        $scope = ($_POST['scope'] ?? 'mapel') === 'wali' ? 'wali' : 'mapel';
        $delId = (int)($_POST['id_catatan'] ?? 0);
        $tableKey = $scope === 'wali' ? 'kelas_catatan_wali' : 'kelas_catatan_mapel';
        if ($delId > 0 && isset($cbt2Db[$tableKey]) && is_array($cbt2Db[$tableKey])) {
            $cbt2Db[$tableKey] = array_values(array_filter(
                $cbt2Db[$tableKey],
                static fn (array $row): bool => (int)($row['id_catatan'] ?? 0) !== $delId
            ));
            cbt2SaveDb($cbt2Db);
            $cgwFlashMsg = 'Catatan berhasil dihapus.';
            $cgwFlashType = 'success';
        }
    }
}

$cgwKelasMap = cbt2IndexBy($cgwAllKelas, 'id_kelas');
$cgwStudentKelasSet = $cgwIsSiswa ? cbt2ResolveStudentClassIdSet($cbt2Db, $cgwCurrentSiswa, $user) : [];
$cgwStudentKelasNames = [];
foreach (array_keys($cgwStudentKelasSet) as $kid) {
    if (isset($cgwKelasMap[(string)$kid])) {
        $cgwStudentKelasNames[] = (string)($cgwKelasMap[(string)$kid]['nama_kelas'] ?? '');
    }
}
$cgwStudentKelasNames = array_values(array_filter($cgwStudentKelasNames, static fn (string $n): bool => trim($n) !== ''));

$filterCatatan = static function (array $rows) use ($cbt2Db, $cgwCurrentSiswa, $user, $cgwIsSiswa, $cgwSelectedKelasId, $cgwSelectedSiswaId, $cgwStudentIdSet): array {
    $clean = array_values($rows);
    if ($cgwIsSiswa) {
        return cbt2FilterCatatanForStudent($cbt2Db, $clean, $cgwCurrentSiswa, $user);
    }
    if ($cgwSelectedKelasId <= 0) {
        return [];
    }
    return array_values(array_filter($clean, static function (array $c) use ($cgwSelectedKelasId, $cgwSelectedSiswaId, $cgwStudentIdSet): bool {
        $cid = (int)($c['id_kelas'] ?? 0);
        $sid = (int)($c['id_siswa'] ?? 0);
        $matchKelas = $cid > 0
            ? $cid === $cgwSelectedKelasId
            : ($sid > 0 && isset($cgwStudentIdSet[$sid]));
        if (!$matchKelas) {
            return false;
        }
        if ($cgwSelectedSiswaId > 0) {
            return $sid === $cgwSelectedSiswaId;
        }
        return true;
    }));
};

$catMapel = $filterCatatan($cbt2Db['kelas_catatan_mapel'] ?? []);
$catWali = $filterCatatan($cbt2Db['kelas_catatan_wali'] ?? []);
$totalCatatan = count($catMapel) + count($catWali);

$cgwSelectedSiswaName = '';
if ($cgwSelectedSiswaId > 0 && isset($cgwSiswaMap[(string)$cgwSelectedSiswaId])) {
    $cgwSelectedSiswaName = (string)($cgwSiswaMap[(string)$cgwSelectedSiswaId]['nama'] ?? '');
}
$cgwSelectedKelasName = (string)($cgwSelectedKelasObj['nama_kelas'] ?? '');

$cgwFilterQuery = http_build_query(array_filter([
    'menu' => 'catatan-guru-wali',
    'tingkat' => $cgwSelectedTingkat > 0 ? $cgwSelectedTingkat : null,
    'kelas' => $cgwSelectedKelasId > 0 ? $cgwSelectedKelasId : null,
    'siswa' => $cgwSelectedSiswaId > 0 ? $cgwSelectedSiswaId : null,
], static fn ($v) => $v !== null));
$cgwActionUrl = 'index.php?' . $cgwFilterQuery;

$levelMeta = [
    '1' => ['label' => 'Saran / Motivasi', 'color' => 'text-sky-700'],
    '2' => ['label' => 'Teguran', 'color' => 'text-amber-700'],
    '3' => ['label' => 'Peringatan', 'color' => 'text-rose-700'],
    '4' => ['label' => 'Prestasi / Apresiasi', 'color' => 'text-emerald-700'],
];

$rightStat = '<div class="rounded-xl bg-white/15 border border-white/25 px-3.5 py-2 text-center min-w-[82px]">'
    . '<div class="text-lg font-extrabold tabular-nums">' . $totalCatatan . '</div>'
    . '<div class="text-[11px] text-pink-100">Catatan</div>'
    . '</div>';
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
  .cbt2-fade-up { animation: cbt2FadeUp 0.38s cubic-bezier(0.16, 1, 0.3, 1) both; }
  .cbt2-animated-gradient { background-size: 200% 200%; animation: cbt2GradientShift 12s ease infinite; }
  .cbt2-float-orb { animation: cbt2FloatOrb 7s ease-in-out infinite alternate; }
  .cbt2-float-orb-reverse { animation: cbt2FloatOrb 9s ease-in-out infinite alternate-reverse; }
  @media (prefers-reduced-motion: reduce) {
    .cbt2-fade-up, .cbt2-animated-gradient, .cbt2-float-orb, .cbt2-float-orb-reverse { animation: none !important; }
  }
</style>

<div class="space-y-3">
  <?= cbt2RenderHero(
      'Catatan Guru & Wali',
      $cgwIsSiswa
          ? ('Catatan khusus kelas ' . (count($cgwStudentKelasNames) > 0 ? implode(', ', $cgwStudentKelasNames) : '-') . ' — kelas lain tidak dapat membaca catatan ini.')
          : 'Catatan dikirim khusus untuk kelas yang dipilih saja; siswa dari kelas lain tidak dapat membacanya.',
      ($cgwIsSiswa ? 'Portal Siswa' : 'Pembinaan Peserta Didik') . ' · Catatan',
      'from-rose-600 via-pink-600 to-fuchsia-600',
      $rightStat,
      'message-square'
  ) ?>

  <?= cbt2RenderFlash($cgwFlashMsg, $cgwFlashType) ?>

  <?php if ($cgwIsStaff): ?>
    <section class="bg-white border border-rose-200/80 rounded-xl overflow-hidden shadow-xs cbt2-fade-up">
      <div class="h-1 w-full bg-gradient-to-r from-rose-500 via-pink-500 to-fuchsia-500"></div>
      <div class="p-3 sm:p-3.5 space-y-2.5">
        <form method="get" action="index.php" class="grid grid-cols-1 sm:grid-cols-3 gap-2">
          <input type="hidden" name="menu" value="catatan-guru-wali">
          <div>
            <label for="cgw-tingkat" class="block text-[11px] font-semibold text-slate-600 mb-1">Tingkat Kelas</label>
            <select id="cgw-tingkat" name="tingkat" onchange="this.form.kelas.value=''; this.form.siswa.value=''; this.form.submit();" class="w-full px-3 py-1.5 text-xs bg-white border border-slate-300 rounded-lg font-medium text-slate-800">
              <?php if (count($cgwTingkatOptions) === 0): ?>
                <option value="">Belum ada tingkat kelas</option>
              <?php else: ?>
                <?php foreach ($cgwTingkatOptions as $lvl): ?>
                  <option value="<?= (int)$lvl ?>" <?= $lvl === $cgwSelectedTingkat ? 'selected' : '' ?>>Tingkat <?= (int)$lvl ?></option>
                <?php endforeach; ?>
              <?php endif; ?>
            </select>
          </div>
          <div>
            <label for="cgw-kelas" class="block text-[11px] font-semibold text-slate-600 mb-1">Kelas</label>
            <select id="cgw-kelas" name="kelas" onchange="this.form.siswa.value=''; this.form.submit();" class="w-full px-3 py-1.5 text-xs bg-white border border-slate-300 rounded-lg font-medium text-slate-800">
              <?php if (count($cgwKelasInTingkat) === 0): ?>
                <option value="">Belum ada kelas</option>
              <?php else: ?>
                <?php foreach ($cgwKelasInTingkat as $k): ?>
                  <option value="<?= (int)($k['id_kelas'] ?? 0) ?>" <?= (int)($k['id_kelas'] ?? 0) === $cgwSelectedKelasId ? 'selected' : '' ?>><?= e((string)($k['nama_kelas'] ?? '-')) ?></option>
                <?php endforeach; ?>
              <?php endif; ?>
            </select>
          </div>
          <div>
            <label for="cgw-siswa" class="block text-[11px] font-semibold text-slate-600 mb-1">Nama Siswa</label>
            <select id="cgw-siswa" name="siswa" onchange="this.form.submit();" class="w-full px-3 py-1.5 text-xs bg-white border border-slate-300 rounded-lg font-medium text-slate-800">
              <option value="">Seluruh Siswa Kelas</option>
              <?php foreach ($cgwSiswaInKelas as $s): ?>
                <option value="<?= (int)($s['id_siswa'] ?? 0) ?>" <?= (int)($s['id_siswa'] ?? 0) === $cgwSelectedSiswaId ? 'selected' : '' ?>><?= e((string)($s['nama'] ?? '-')) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </form>

        <form method="post" action="<?= e($cgwActionUrl) ?>" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-2 pt-2 border-t border-rose-100">
          <input type="hidden" name="cgw_action" value="create">
          <input type="hidden" name="tingkat" value="<?= (int)$cgwSelectedTingkat ?>">
          <input type="hidden" name="id_kelas" value="<?= (int)$cgwSelectedKelasId ?>">
          <input type="hidden" name="id_siswa" value="<?= $cgwSelectedSiswaId > 0 ? (int)$cgwSelectedSiswaId : '' ?>">
          <select name="scope" class="lg:col-span-2 px-3 py-1.5 text-xs bg-white border border-slate-300 rounded-lg">
            <option value="mapel">Guru Mapel</option>
            <option value="wali">Wali Kelas</option>
          </select>
          <select name="level" class="lg:col-span-2 px-3 py-1.5 text-xs bg-white border border-slate-300 rounded-lg">
            <option value="1">Saran / Motivasi</option>
            <option value="2">Teguran</option>
            <option value="3">Peringatan</option>
            <option value="4">Prestasi / Apresiasi</option>
          </select>
          <input type="text" name="text" required placeholder="<?= e($cgwSelectedSiswaName !== '' ? ('Tulis catatan untuk ' . $cgwSelectedSiswaName . ' (' . $cgwSelectedKelasName . ')...') : ('Tulis catatan khusus kelas ' . $cgwSelectedKelasName . '...')) ?>" class="lg:col-span-6 px-3 py-1.5 text-xs bg-white border border-slate-300 rounded-lg">
          <button type="submit" <?= $cgwSelectedKelasObj === null ? 'disabled' : '' ?> class="lg:col-span-2 px-3.5 py-1.5 bg-gradient-to-r from-rose-600 to-pink-600 hover:from-rose-700 hover:to-pink-700 disabled:opacity-50 text-white text-xs font-semibold rounded-lg inline-flex items-center justify-center gap-1.5 cursor-pointer">
            <i data-lucide="send" class="w-3.5 h-3.5"></i>
            <span>Kirim</span>
          </button>
        </form>
        <?php if ($cgwSelectedKelasObj !== null): ?>
          <div class="text-[11px] text-slate-500">
            Penerima: <strong class="text-slate-700"><?= e($cgwSelectedSiswaName !== '' ? $cgwSelectedSiswaName : 'Seluruh siswa') ?></strong> · Kelas <strong class="text-rose-700"><?= e($cgwSelectedKelasName) ?></strong> saja (kelas lain tidak dapat membaca).
          </div>
        <?php endif; ?>
      </div>
    </section>
  <?php endif; ?>

  <div class="grid grid-cols-1 lg:grid-cols-2 gap-3 cbt2-fade-up">
    <section class="bg-white border border-rose-200/80 rounded-xl overflow-hidden shadow-xs">
      <div class="h-1 bg-gradient-to-r from-rose-500 via-pink-500 to-fuchsia-500"></div>
      <div class="p-3 sm:p-3.5 space-y-2.5">
        <div class="flex items-center justify-between gap-2">
          <h3 class="text-sm font-bold text-slate-900">Catatan Guru Mapel</h3>
          <span class="text-xs font-bold text-rose-600 tabular-nums"><?= count($catMapel) ?> catatan</span>
        </div>
        <?php if (count($catMapel) === 0): ?>
          <div class="py-6 text-center text-xs text-slate-500 border border-dashed border-slate-200 bg-slate-50/50 rounded-xl">
            Belum ada catatan dari guru mata pelajaran.
          </div>
        <?php else: ?>
          <div class="divide-y divide-slate-100">
            <?php foreach ($catMapel as $c):
              $sid = (string)($c['id_siswa'] ?? '');
              $kid = (string)($c['id_kelas'] ?? '');
              $sName = $sid !== '' && isset($cgwSiswaMap[$sid]) ? (string)($cgwSiswaMap[$sid]['nama'] ?? 'Seluruh Siswa Kelas') : 'Seluruh Siswa Kelas';
              $kName = $kid !== '' && isset($cgwKelasMap[$kid]) ? (string)($cgwKelasMap[$kid]['nama_kelas'] ?? '') : '';
              $lvl = $levelMeta[(string)($c['level'] ?? '1')] ?? $levelMeta['1'];
              $cid = (int)($c['id_catatan'] ?? 0);
            ?>
              <div class="py-2.5 text-xs space-y-1">
                <div class="flex items-start justify-between gap-2">
                  <div class="min-w-0">
                    <div class="font-bold text-slate-900 truncate"><?= e($sName) ?><?php if ($kName !== ''): ?> <span class="font-normal text-slate-500">· <?= e($kName) ?></span><?php endif; ?></div>
                    <div class="text-[11px] font-semibold <?= e($lvl['color']) ?>"><?= e($lvl['label']) ?></div>
                  </div>
                  <div class="flex items-center gap-2 shrink-0">
                    <span class="text-[11px] font-medium text-rose-700 tabular-nums"><?= e((string)($c['tgl'] ?? '-')) ?></span>
                    <?php if ($cgwIsStaff && $cid > 0): ?>
                      <form method="post" action="<?= e($cgwActionUrl) ?>" class="inline">
                        <input type="hidden" name="cgw_action" value="delete">
                        <input type="hidden" name="scope" value="mapel">
                        <input type="hidden" name="id_catatan" value="<?= $cid ?>">
                        <input type="hidden" name="tingkat" value="<?= (int)$cgwSelectedTingkat ?>">
                        <input type="hidden" name="id_kelas" value="<?= (int)$cgwSelectedKelasId ?>">
                        <input type="hidden" name="id_siswa" value="<?= $cgwSelectedSiswaId > 0 ? (int)$cgwSelectedSiswaId : '' ?>">
                        <button type="submit" title="Hapus catatan" class="p-1 rounded-md text-slate-400 hover:text-rose-600 hover:bg-rose-50 cursor-pointer">
                          <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                        </button>
                      </form>
                    <?php endif; ?>
                  </div>
                </div>
                <p class="text-slate-700 leading-relaxed"><?= e((string)($c['text'] ?? '-')) ?></p>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>
    </section>

    <section class="bg-white border border-indigo-200/80 rounded-xl overflow-hidden shadow-xs">
      <div class="h-1 bg-gradient-to-r from-indigo-500 via-violet-500 to-purple-500"></div>
      <div class="p-3 sm:p-3.5 space-y-2.5">
        <div class="flex items-center justify-between gap-2">
          <h3 class="text-sm font-bold text-slate-900">Catatan Wali Kelas</h3>
          <span class="text-xs font-bold text-indigo-600 tabular-nums"><?= count($catWali) ?> catatan</span>
        </div>
        <?php if (count($catWali) === 0): ?>
          <div class="py-6 text-center text-xs text-slate-500 border border-dashed border-slate-200 bg-slate-50/50 rounded-xl">
            Belum ada catatan dari wali kelas.
          </div>
        <?php else: ?>
          <div class="divide-y divide-slate-100">
            <?php foreach ($catWali as $c):
              $sid = (string)($c['id_siswa'] ?? '');
              $kid = (string)($c['id_kelas'] ?? '');
              $sName = $sid !== '' && isset($cgwSiswaMap[$sid]) ? (string)($cgwSiswaMap[$sid]['nama'] ?? 'Seluruh Siswa Kelas') : 'Seluruh Siswa Kelas';
              $kName = $kid !== '' && isset($cgwKelasMap[$kid]) ? (string)($cgwKelasMap[$kid]['nama_kelas'] ?? '') : '';
              $lvl = $levelMeta[(string)($c['level'] ?? '1')] ?? $levelMeta['1'];
              $cid = (int)($c['id_catatan'] ?? 0);
            ?>
              <div class="py-2.5 text-xs space-y-1">
                <div class="flex items-start justify-between gap-2">
                  <div class="min-w-0">
                    <div class="font-bold text-slate-900 truncate"><?= e($sName) ?><?php if ($kName !== ''): ?> <span class="font-normal text-slate-500">· <?= e($kName) ?></span><?php endif; ?></div>
                    <div class="text-[11px] font-semibold <?= e($lvl['color']) ?>"><?= e($lvl['label']) ?></div>
                  </div>
                  <div class="flex items-center gap-2 shrink-0">
                    <span class="text-[11px] font-medium text-indigo-700 tabular-nums"><?= e((string)($c['tgl'] ?? '-')) ?></span>
                    <?php if ($cgwIsStaff && $cid > 0): ?>
                      <form method="post" action="<?= e($cgwActionUrl) ?>" class="inline">
                        <input type="hidden" name="cgw_action" value="delete">
                        <input type="hidden" name="scope" value="wali">
                        <input type="hidden" name="id_catatan" value="<?= $cid ?>">
                        <input type="hidden" name="tingkat" value="<?= (int)$cgwSelectedTingkat ?>">
                        <input type="hidden" name="id_kelas" value="<?= (int)$cgwSelectedKelasId ?>">
                        <input type="hidden" name="id_siswa" value="<?= $cgwSelectedSiswaId > 0 ? (int)$cgwSelectedSiswaId : '' ?>">
                        <button type="submit" title="Hapus catatan" class="p-1 rounded-md text-slate-400 hover:text-rose-600 hover:bg-rose-50 cursor-pointer">
                          <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                        </button>
                      </form>
                    <?php endif; ?>
                  </div>
                </div>
                <p class="text-slate-700 leading-relaxed"><?= e((string)($c['text'] ?? '-')) ?></p>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>
    </section>
  </div>
</div>
