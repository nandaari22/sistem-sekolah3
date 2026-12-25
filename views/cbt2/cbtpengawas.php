<?php
declare(strict_types=1);

/**
 * Modul: Atur Pengawas Ruang Ujian (Sinkron dengan CbtSetupViews.tsx)
 * File: views/cbt2/cbtpengawas.php
 */

if (!is_array($cbt2Db['cbt_pengawas'] ?? null)) {
    $cbt2Db['cbt_pengawas'] = [];
}

$ruangList = array_values($cbt2Db['cbt_ruang'] ?? []);
$sesiList = array_values($cbt2Db['cbt_sesi'] ?? []);
$activeRuangId = isset($_GET['ruang']) ? (int)$_GET['ruang'] : (int)($ruangList[0]['id_ruang'] ?? 1);
$activeSesiId = isset($_GET['sesi']) ? (int)$_GET['sesi'] : (int)($sesiList[0]['id_sesi'] ?? 1);
if ($activeRuangId <= 0) $activeRuangId = (int)($ruangList[0]['id_ruang'] ?? 1);
if ($activeSesiId <= 0) $activeSesiId = (int)($sesiList[0]['id_sesi'] ?? 1);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $cbt2IsAdmin) {
    $action = (string)($_POST['cbt2_action'] ?? '');
    if ($action === 'save_pengawas_jadwal') {
        $idJadwal = (int)($_POST['id_jadwal'] ?? 0);
        $idRuang = max(1, (int)($_POST['id_ruang'] ?? $activeRuangId));
        $idSesi = max(1, (int)($_POST['id_sesi'] ?? $activeSesiId));
        $rawGurus = is_array($_POST['id_guru'] ?? null) ? $_POST['id_guru'] : [];
        $guruIds = array_values(array_unique(array_filter(array_map('intval', $rawGurus), static fn(int $v): bool => $v > 0)));
        if ($idJadwal > 0) {
            $activeRuangId = $idRuang;
            $activeSesiId = $idSesi;
            $idPw = $idJadwal . '-' . $idRuang . '-' . $idSesi;
            $item = [
                'id_pengawas' => $idPw,
                'id_jadwal' => $idJadwal,
                'id_tp' => (int)($cbt2ActiveTp['id_tp'] ?? 3),
                'id_smt' => (int)($cbt2ActiveSmt['id_smt'] ?? 1),
                'id_ruang' => $idRuang,
                'id_sesi' => $idSesi,
                'id_guru' => $guruIds,
            ];
            $found = false;
            foreach ($cbt2Db['cbt_pengawas'] as &$pw) {
                $matchKey = ((string)($pw['id_pengawas'] ?? '') === $idPw)
                    || ((int)($pw['id_jadwal'] ?? 0) === $idJadwal && (int)($pw['id_ruang'] ?? 1) === $idRuang && (int)($pw['id_sesi'] ?? 1) === $idSesi);
                if ($matchKey) {
                    $pw['id_pengawas'] = $idPw;
                    $pw['id_ruang'] = $idRuang;
                    $pw['id_sesi'] = $idSesi;
                    $pw['id_guru'] = $guruIds;
                    $pw['id_tp'] = $item['id_tp'];
                    $pw['id_smt'] = $item['id_smt'];
                    $found = true;
                    break;
                }
            }
            unset($pw);
            if (!$found) {
                $cbt2Db['cbt_pengawas'][] = $item;
            }
            cbt2SaveDb($cbt2Db);
            $cbt2FlashMsg = 'Pengawas ruang ujian berhasil disimpan.';
        }
    }
}

$selectedRuang = null;
foreach ($ruangList as $r) {
    if ((int)($r['id_ruang'] ?? 0) === $activeRuangId) { $selectedRuang = $r; break; }
}
$selectedSesi = null;
foreach ($sesiList as $s) {
    if ((int)($s['id_sesi'] ?? 0) === $activeSesiId) { $selectedSesi = $s; break; }
}

$jadwalList = array_values($cbt2Db['cbt_jadwal'] ?? []);
$guruList = array_values($cbt2Db['master_guru'] ?? []);
$guruNameMap = [];
foreach ($guruList as $g) {
    $guruNameMap[(int)($g['id_guru'] ?? 0)] = (string)($g['nama_guru'] ?? '-');
}

$pengawasByJadwal = [];
foreach (($cbt2Db['cbt_pengawas'] ?? []) as $pw) {
    $jid = (int)($pw['id_jadwal'] ?? 0);
    $rid = (int)($pw['id_ruang'] ?? 1);
    $sid = (int)($pw['id_sesi'] ?? 1);
    if ($jid <= 0) continue;
    $exactMatch = ($rid === $activeRuangId && $sid === $activeSesiId);
    $legacyFallback = ($activeRuangId === 1 && $activeSesiId === 1 && !isset($pengawasByJadwal[$jid]));
    if (!$exactMatch && !$legacyFallback) continue;
    $rawG = $pw['id_guru'] ?? [];
    $gids = is_array($rawG)
        ? array_map('intval', $rawG)
        : array_map('intval', array_filter(array_map('trim', explode(',', (string)$rawG))));
    $pengawasByJadwal[$jid] = array_values(array_unique(array_filter($gids, static fn(int $v): bool => $v > 0)));
}

$assignedCountTotal = 0;
foreach ($jadwalList as $j) {
    $jid = (int)($j['id_jadwal'] ?? 0);
    if (count($pengawasByJadwal[$jid] ?? []) > 0) $assignedCountTotal++;
}
$totalJadwal = count($jadwalList);
$unassignedCountTotal = $totalJadwal - $assignedCountTotal;
$assignedPct = $totalJadwal > 0 ? (int)round(($assignedCountTotal / $totalJadwal) * 100) : 0;
$ruangLabel = (string)($selectedRuang['nama_ruang'] ?? ('Ruang ' . $activeRuangId));
$sesiLabel = (string)($selectedSesi['nama_sesi'] ?? ('Sesi ' . $activeSesiId));

$pwAvatarPalette = [
    'bg-indigo-100 text-indigo-700',
    'bg-emerald-100 text-emerald-700',
    'bg-sky-100 text-sky-700',
    'bg-violet-100 text-violet-700',
    'bg-amber-100 text-amber-800',
    'bg-rose-100 text-rose-700',
];
$pwGetInitials = static function (string $name): string {
    $parts = preg_split('/\s+/', trim($name)) ?: [];
    $init = '';
    foreach (array_slice($parts, 0, 2) as $p) {
        if ($p !== '') {
            $init .= strtoupper(function_exists('mb_substr') ? mb_substr($p, 0, 1) : substr($p, 0, 1));
        }
    }
    return $init !== '' ? $init : 'G';
};
?>
<div class="space-y-3">
  <!-- Header Berwarna & Ringkas -->
  <section class="rounded-xl bg-gradient-to-r from-indigo-600 via-blue-600 to-cyan-600 text-white shadow-sm overflow-hidden">
    <div class="px-4 py-3 flex flex-col lg:flex-row lg:items-center justify-between gap-3">
      <div class="min-w-0 flex items-start gap-2.5">
        <div class="w-9 h-9 rounded-lg bg-white/15 backdrop-blur-sm flex items-center justify-center shrink-0 mt-0.5">
          <i data-lucide="shield" class="w-5 h-5 text-white"></i>
        </div>
        <div class="min-w-0">
          <div class="text-[11px] font-medium text-cyan-100 leading-tight">Data Ujian <span aria-hidden="true">·</span> Penugasan Pengawas</div>
          <h2 class="font-display text-lg font-bold tracking-tight text-white leading-tight mt-0.5">Atur Pengawas Ruang Ujian</h2>
          <p class="text-[11px] text-blue-100 leading-snug mt-0.5">
            Kelola penugasan guru pengawas per ruang dan sesi dengan cepat dan rapi.
          </p>
        </div>
      </div>

      <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 shrink-0">
        <div class="rounded-lg bg-white/15 backdrop-blur-sm px-3 py-1.5 min-w-[84px]">
          <div class="text-base font-bold text-white font-mono tabular-nums leading-tight"><?= $totalJadwal ?></div>
          <div class="text-[10px] font-medium text-blue-100 whitespace-nowrap">Total Jadwal</div>
        </div>
        <div class="rounded-lg bg-emerald-500/30 backdrop-blur-sm px-3 py-1.5 min-w-[84px]">
          <div class="text-base font-bold text-emerald-50 font-mono tabular-nums leading-tight"><?= $assignedCountTotal ?></div>
          <div class="text-[10px] font-medium text-emerald-100 whitespace-nowrap">Sudah Diatur</div>
        </div>
        <div class="rounded-lg bg-amber-400/30 backdrop-blur-sm px-3 py-1.5 min-w-[84px]">
          <div class="text-base font-bold text-amber-50 font-mono tabular-nums leading-tight"><?= $unassignedCountTotal ?></div>
          <div class="text-[10px] font-medium text-amber-100 whitespace-nowrap">Belum Diatur</div>
        </div>
        <div class="rounded-lg bg-cyan-400/25 backdrop-blur-sm px-3 py-1.5 min-w-[84px]">
          <div class="text-base font-bold text-cyan-50 font-mono tabular-nums leading-tight"><?= count($guruList) ?></div>
          <div class="text-[10px] font-medium text-cyan-100 whitespace-nowrap">Total Guru</div>
        </div>
      </div>
    </div>

    <div class="px-4 pb-2.5 flex items-center gap-2.5">
      <div class="flex-1 h-1.5 rounded-full bg-white/20 overflow-hidden">
        <div class="h-full rounded-full bg-gradient-to-r from-emerald-300 to-cyan-200 transition-all duration-300" style="width: <?= $assignedPct ?>%"></div>
      </div>
      <span class="text-[10px] font-mono font-semibold text-white/95 tabular-nums whitespace-nowrap"><?= $assignedPct ?>% selesai (<?= $assignedCountTotal ?>/<?= $totalJadwal ?>)</span>
    </div>
  </section>

  <?= cbt2RenderFlash($cbt2FlashMsg, $cbt2FlashType) ?>

  <!-- Toolbar Filter + Tabel Ringkas -->
  <section class="bg-white border border-indigo-100 rounded-xl shadow-sm overflow-hidden">
    <div class="px-3 py-2 bg-gradient-to-r from-slate-50 via-indigo-50/50 to-cyan-50/40 border-b border-indigo-100 flex flex-col xl:flex-row xl:items-center justify-between gap-2">
      <div class="flex flex-wrap items-center gap-2">
        <div class="relative w-full sm:w-56">
          <i data-lucide="search" class="w-3.5 h-3.5 text-indigo-400 absolute left-2.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
          <input type="text" id="pwSearchInput" oninput="cbt2FilterPengawasRows()" placeholder="Cari mapel, kode, atau guru..." class="w-full pl-8 pr-3 py-1.5 text-xs bg-white border border-indigo-200/80 rounded-lg text-slate-800 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-indigo-500/25 focus:border-indigo-400 transition-colors">
        </div>

        <?php if (count($ruangList) > 0): ?>
          <label class="flex items-center gap-1.5 text-xs bg-white border border-blue-200/80 rounded-lg pl-2.5 pr-1 py-0.5">
            <i data-lucide="door-open" class="w-3.5 h-3.5 text-blue-600 shrink-0"></i>
            <span class="font-semibold text-blue-800 text-[11px] whitespace-nowrap">Ruang</span>
            <select onchange="cbt2ChangePengawasSlot(this.value, <?= $activeSesiId ?>)" class="py-1 pl-1 pr-2 text-xs font-medium bg-transparent text-slate-800 focus:outline-none cursor-pointer">
              <?php foreach ($ruangList as $r): $rid = (int)($r['id_ruang'] ?? 0); ?>
                <option value="<?= $rid ?>"<?= $rid === $activeRuangId ? ' selected' : '' ?>><?= e((string)($r['nama_ruang'] ?? '-')) ?> (<?= e((string)($r['kode_ruang'] ?? '-')) ?>)</option>
              <?php endforeach; ?>
            </select>
          </label>
        <?php endif; ?>

        <?php if (count($sesiList) > 0): ?>
          <label class="flex items-center gap-1.5 text-xs bg-white border border-teal-200/80 rounded-lg pl-2.5 pr-1 py-0.5">
            <i data-lucide="clock" class="w-3.5 h-3.5 text-teal-600 shrink-0"></i>
            <span class="font-semibold text-teal-800 text-[11px] whitespace-nowrap">Sesi</span>
            <select onchange="cbt2ChangePengawasSlot(<?= $activeRuangId ?>, this.value)" class="py-1 pl-1 pr-2 text-xs font-medium bg-transparent text-slate-800 focus:outline-none cursor-pointer">
              <?php foreach ($sesiList as $s): $sid = (int)($s['id_sesi'] ?? 0); ?>
                <option value="<?= $sid ?>"<?= $sid === $activeSesiId ? ' selected' : '' ?>><?= e((string)($s['nama_sesi'] ?? '-')) ?> (<?= e(substr((string)($s['waktu_mulai'] ?? ''), 0, 5)) ?>–<?= e(substr((string)($s['waktu_akhir'] ?? ''), 0, 5)) ?>)</option>
              <?php endforeach; ?>
            </select>
          </label>
        <?php endif; ?>
      </div>

      <div class="inline-flex items-center gap-1 p-0.5 bg-white border border-slate-200 rounded-lg self-start xl:self-auto">
        <button type="button" data-pw-tab="all" onclick="cbt2SetPengawasTab('all')" class="pw-filter-tab px-2.5 py-1 text-[11px] font-semibold rounded-md transition-colors whitespace-nowrap shrink-0 cursor-pointer bg-indigo-600 text-white shadow-sm">Semua (<?= $totalJadwal ?>)</button>
        <button type="button" data-pw-tab="assigned" onclick="cbt2SetPengawasTab('assigned')" class="pw-filter-tab px-2.5 py-1 text-[11px] font-semibold rounded-md transition-colors whitespace-nowrap shrink-0 cursor-pointer text-slate-600 hover:bg-slate-100 hover:text-slate-900">Sudah Diatur (<?= $assignedCountTotal ?>)</button>
        <button type="button" data-pw-tab="unassigned" onclick="cbt2SetPengawasTab('unassigned')" class="pw-filter-tab px-2.5 py-1 text-[11px] font-semibold rounded-md transition-colors whitespace-nowrap shrink-0 cursor-pointer text-slate-600 hover:bg-slate-100 hover:text-slate-900">Belum Diatur (<?= $unassignedCountTotal ?>)</button>
      </div>
    </div>

    <?php if ($totalJadwal === 0): ?>
      <div class="px-4 py-10 text-center">
        <i data-lucide="shield" class="w-8 h-8 text-indigo-200 mx-auto mb-2"></i>
        <div class="text-sm font-semibold text-slate-800">Belum ada jadwal ujian</div>
        <p class="text-xs text-slate-500 mt-0.5 max-w-md mx-auto">Buat jadwal ujian terlebih dahulu agar dapat menugaskan pengawas ruang.</p>
      </div>
    <?php else: ?>
      <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse">
          <thead>
            <tr class="border-b border-indigo-100 bg-gradient-to-r from-indigo-50 via-blue-50 to-cyan-50 text-[11px] font-bold text-indigo-900">
              <th class="py-2 px-3 w-11 text-center">No</th>
              <th class="py-2 px-3 min-w-[220px]">Jadwal &amp; Mata Pelajaran</th>
              <th class="py-2 px-3 whitespace-nowrap">Ruang &amp; Sesi</th>
              <th class="py-2 px-3 min-w-[230px]">Pengawas Ditugaskan</th>
              <th class="py-2 px-3 whitespace-nowrap">Status</th>
              <th class="py-2 px-3 text-right whitespace-nowrap">Aksi</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100 text-xs" id="pwTableBody">
            <?php foreach ($jadwalList as $idx => $j):
              $jid = (int)($j['id_jadwal'] ?? 0);
              $bank = $cbt2BankMap[(string)($j['id_bank'] ?? '')] ?? [];
              $mapel = $cbt2MapelMap[(string)($bank['bank_mapel_id'] ?? '')] ?? [];
              $jenisCode = '';
              foreach (($cbt2Db['cbt_jenis'] ?? []) as $jn) {
                  if ((int)($jn['id_jenis'] ?? 0) === (int)($j['id_jenis'] ?? 0)) {
                      $jenisCode = (string)($jn['kode_jenis'] ?? '');
                      break;
                  }
              }
              $title = (string)($mapel['nama_mapel'] ?? $bank['bank_nama'] ?? ('Jadwal #' . $jid));
              $kode = (string)($bank['bank_kode'] ?? '-');
              $assignedIds = $pengawasByJadwal[$jid] ?? [];
              $assignedNames = array_values(array_filter(array_map(static fn(int $gid): string => $guruNameMap[$gid] ?? '', $assignedIds)));
              $hasAssigned = count($assignedIds) > 0;
              $searchHay = strtolower($title . ' ' . $kode . ' ' . $jenisCode . ' ' . implode(' ', $assignedNames));
            ?>
              <tr class="pw-row transition-colors <?= $hasAssigned ? 'hover:bg-emerald-50/40' : 'bg-amber-50/15 hover:bg-amber-50/50' ?>" data-status="<?= $hasAssigned ? 'assigned' : 'unassigned' ?>" data-search="<?= e($searchHay) ?>">
                <td class="py-2 px-3 text-center align-middle">
                  <span class="inline-flex items-center justify-center w-6 h-6 rounded-md font-mono font-bold text-[11px] tabular-nums <?= $hasAssigned ? 'bg-emerald-100 text-emerald-800' : 'bg-indigo-100 text-indigo-700' ?>"><?= $idx + 1 ?></span>
                </td>
                <td class="py-2 px-3 align-middle">
                  <div class="text-[13px] font-bold text-slate-900 leading-tight"><?= e($title) ?></div>
                  <div class="flex flex-wrap items-center gap-x-1.5 gap-y-0.5 mt-0.5 text-[11px] text-slate-500 tabular-nums">
                    <span class="font-mono font-bold text-indigo-600"><?= e($kode) ?></span>
                    <span aria-hidden="true">·</span>
                    <span><?= e((string)($j['tgl_mulai'] ?? '-')) ?> – <?= e((string)($j['tgl_selesai'] ?? '-')) ?></span>
                    <?php if ($jenisCode !== ''): ?>
                      <span aria-hidden="true">·</span>
                      <span class="font-semibold text-violet-700"><?= e($jenisCode) ?></span>
                    <?php endif; ?>
                    <span aria-hidden="true">·</span>
                    <span class="font-medium text-cyan-700"><?= (int)($j['durasi_ujian'] ?? 0) ?> mnt</span>
                  </div>
                </td>
                <td class="py-2 px-3 align-middle whitespace-nowrap">
                  <div class="font-semibold text-blue-800 leading-tight"><?= e($ruangLabel) ?></div>
                  <div class="text-[11px] font-medium text-teal-700 leading-tight mt-0.5"><?= e($sesiLabel) ?></div>
                </td>
                <td class="py-2 px-3 align-middle">
                  <?php if ($hasAssigned): ?>
                    <div class="space-y-1">
                      <div class="flex flex-wrap items-center gap-x-2.5 gap-y-1">
                        <?php $displayNames = count($assignedNames) > 0 ? $assignedNames : [count($assignedIds) . ' guru']; ?>
                        <?php foreach ($displayNames as $nameIdx => $name): ?>
                          <span class="inline-flex items-center gap-1.5 min-w-0">
                            <span class="w-5 h-5 rounded-full text-[9px] font-bold inline-flex items-center justify-center shrink-0 <?= $pwAvatarPalette[$nameIdx % count($pwAvatarPalette)] ?>"><?= e($pwGetInitials($name)) ?></span>
                            <span class="text-slate-800 font-semibold leading-tight truncate max-w-[180px]"><?= e($name) ?></span>
                          </span>
                        <?php endforeach; ?>
                      </div>
                      <div class="text-[10px] font-semibold text-emerald-700 tabular-nums"><?= count($assignedIds) ?> pengawas bertugas</div>
                    </div>
                  <?php else: ?>
                    <span class="text-[11px] text-amber-700/80 italic">Belum ada pengawas ditugaskan</span>
                  <?php endif; ?>
                </td>
                <td class="py-2 px-3 align-middle whitespace-nowrap">
                  <?php if ($hasAssigned): ?>
                    <span class="inline-flex items-center gap-1 text-[11px] font-bold text-emerald-700"><i data-lucide="check-circle-2" class="w-3.5 h-3.5 text-emerald-600"></i>Sudah diatur</span>
                  <?php else: ?>
                    <span class="inline-flex items-center gap-1 text-[11px] font-bold text-amber-700"><i data-lucide="clock" class="w-3.5 h-3.5 text-amber-600"></i>Belum diatur</span>
                  <?php endif; ?>
                </td>
                <td class="py-2 px-3 align-middle text-right whitespace-nowrap">
                  <?php if ($cbt2IsAdmin): ?>
                    <button type="button" onclick='cbt2OpenPengawasModal(<?= $jid ?>, <?= json_encode($title, JSON_UNESCAPED_UNICODE) ?>, <?= json_encode($kode, JSON_UNESCAPED_UNICODE) ?>, <?= json_encode($assignedIds) ?>)' class="inline-flex items-center gap-1 px-2.5 py-1.5 text-[11px] font-semibold text-white rounded-lg shadow-sm transition-all whitespace-nowrap shrink-0 cursor-pointer <?= $hasAssigned ? 'bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-700 hover:to-teal-700' : 'bg-gradient-to-r from-indigo-600 to-blue-600 hover:from-indigo-700 hover:to-blue-700' ?>">
                      <i data-lucide="<?= $hasAssigned ? 'user-check' : 'user-plus' ?>" class="w-3.5 h-3.5"></i>
                      <span><?= $hasAssigned ? 'Ubah' : 'Pilih Pengawas' ?></span>
                    </button>
                  <?php else: ?>
                    <span class="text-[11px] text-slate-400">Hanya Admin</span>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <div id="pwEmptyFilter" class="hidden px-4 py-8 text-center">
        <div class="text-sm font-semibold text-slate-800">Tidak ada jadwal sesuai filter</div>
        <p class="text-xs text-slate-500 mt-0.5">Ubah kata kunci pencarian atau filter status.</p>
        <button type="button" onclick="cbt2ResetPengawasFilter()" class="mt-2.5 px-3 py-1.5 text-xs font-semibold text-white bg-indigo-600 hover:bg-indigo-700 rounded-lg cursor-pointer">Reset Filter</button>
      </div>
    <?php endif; ?>
  </section>
</div>

<!-- Modal Pilih Pengawas (Berwarna & Ringkas) -->
<div id="cbt2PengawasModal" class="hidden fixed inset-0 z-50 flex items-center justify-center p-3 bg-slate-900/55 backdrop-blur-[1px]" onclick="if (event.target === this) cbt2ClosePengawasModal()">
  <form method="post" class="w-full max-w-2xl bg-white border border-indigo-100 rounded-xl shadow-2xl overflow-hidden flex flex-col max-h-[86vh]">
    <input type="hidden" name="cbt2_action" value="save_pengawas_jadwal">
    <input type="hidden" name="id_jadwal" id="pwModalJadwalId" value="">
    <input type="hidden" name="id_ruang" value="<?= $activeRuangId ?>">
    <input type="hidden" name="id_sesi" value="<?= $activeSesiId ?>">

    <div class="px-4 py-3 bg-gradient-to-r from-indigo-600 via-blue-600 to-cyan-600 text-white flex items-center justify-between gap-3">
      <div class="min-w-0 flex items-center gap-2.5">
        <div class="w-8 h-8 rounded-lg bg-white/15 flex items-center justify-center shrink-0">
          <i data-lucide="user-plus" class="w-4 h-4 text-white"></i>
        </div>
        <div class="min-w-0">
          <div class="text-[11px] font-medium text-cyan-100 truncate"><span id="pwModalKode">-</span> · <?= e($ruangLabel) ?> · <?= e($sesiLabel) ?></div>
          <h3 class="font-display text-sm sm:text-base font-bold text-white leading-tight truncate" id="pwModalTitle">Pengawas</h3>
        </div>
      </div>
      <button type="button" onclick="cbt2ClosePengawasModal()" class="p-1.5 text-white/80 hover:text-white rounded-lg hover:bg-white/15 cursor-pointer" aria-label="Tutup">
        <i data-lucide="x" class="w-4 h-4"></i>
      </button>
    </div>

    <div class="px-4 py-2 bg-indigo-50/60 border-b border-indigo-100 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
      <div class="relative flex-1">
        <i data-lucide="search" class="w-3.5 h-3.5 text-indigo-400 absolute left-2.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
        <input type="text" id="pwTeacherSearch" oninput="cbt2FilterPwTeachers()" placeholder="Cari nama atau NIP guru..." class="w-full pl-8 pr-3 py-1.5 text-xs bg-white border border-indigo-200 rounded-lg text-slate-800 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-indigo-500/25 focus:border-indigo-400">
      </div>
      <div class="flex items-center gap-2.5 text-[11px] shrink-0">
        <span class="text-slate-600 tabular-nums"><strong id="pwSelectedCount" class="text-indigo-700">0</strong> / <?= count($guruList) ?> dipilih</span>
        <span class="text-indigo-200">|</span>
        <button type="button" onclick="cbt2SelectAllPwTeachers(true)" class="font-bold text-indigo-600 hover:text-indigo-800 whitespace-nowrap cursor-pointer">Pilih Semua</button>
        <button type="button" onclick="cbt2SelectAllPwTeachers(false)" class="font-semibold text-rose-600 hover:text-rose-800 whitespace-nowrap cursor-pointer">Kosongkan</button>
      </div>
    </div>

    <div class="p-3.5 overflow-y-auto flex-1 bg-slate-50/40">
      <?php if (count($guruList) === 0): ?>
        <div class="py-8 text-center text-xs text-slate-500">Belum ada data guru tersedia.</div>
      <?php else: ?>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-1.5">
          <?php foreach ($guruList as $gIdx => $g):
            $gid = (int)($g['id_guru'] ?? 0);
            $gname = (string)($g['nama_guru'] ?? '-');
            $gnip = (string)($g['nip'] ?? '');
            $gkode = (string)($g['kode_guru'] ?? '');
            $gsub = $gnip !== '' ? ('NIP. ' . $gnip) : ($gkode !== '' ? ('Kode: ' . $gkode) : 'Pengajar');
            $avColor = $pwAvatarPalette[$gIdx % count($pwAvatarPalette)];
          ?>
            <label class="pw-teacher-card flex items-center gap-2 px-2.5 py-2 rounded-lg border border-slate-200 bg-white hover:border-indigo-200 hover:bg-indigo-50/20 transition-all cursor-pointer" data-teacher-search="<?= e(strtolower($gname . ' ' . $gnip . ' ' . $gkode)) ?>">
              <input type="checkbox" name="id_guru[]" value="<?= $gid ?>" onchange="cbt2SyncPwTeacherCard(this); cbt2UpdatePwSelectedCount();" class="pw-teacher-cb w-3.5 h-3.5 rounded text-indigo-600 border-slate-300 focus:ring-indigo-500 shrink-0 cursor-pointer">
              <span class="pw-teacher-av w-6 h-6 rounded-full text-[10px] font-bold inline-flex items-center justify-center shrink-0 <?= $avColor ?>" data-default-class="<?= e($avColor) ?>"><?= e($pwGetInitials($gname)) ?></span>
              <span class="min-w-0 flex-1">
                <span class="block text-xs font-semibold text-slate-800 leading-tight truncate"><?= e($gname) ?></span>
                <span class="block text-[10px] text-slate-500 font-mono tabular-nums truncate"><?= e($gsub) ?></span>
              </span>
            </label>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>

    <div class="px-4 py-2.5 border-t border-slate-200 bg-white flex items-center justify-between gap-2">
      <span id="pwFooterSummary" class="text-[11px] text-slate-500 tabular-nums">Belum ada guru dipilih</span>
      <div class="flex items-center gap-2">
        <button type="button" onclick="cbt2ClosePengawasModal()" class="px-3 py-1.5 text-xs font-semibold text-slate-700 bg-slate-100 hover:bg-slate-200 rounded-lg cursor-pointer">Batal</button>
        <button type="submit" class="px-3.5 py-1.5 text-xs font-semibold text-white bg-gradient-to-r from-indigo-600 to-blue-600 hover:from-indigo-700 hover:to-blue-700 rounded-lg shadow-sm cursor-pointer">Simpan Pengawas</button>
      </div>
    </div>
  </form>
</div>

<script>
let cbt2PwStatusTab = 'all';

function cbt2ChangePengawasSlot(ruangId, sesiId) {
  const url = new URL(window.location.href);
  url.searchParams.set('ruang', String(ruangId));
  url.searchParams.set('sesi', String(sesiId));
  window.location.href = url.toString();
}

function cbt2SetPengawasTab(tab) {
  cbt2PwStatusTab = tab;
  const activeMap = {
    all: ['bg-indigo-600', 'text-white', 'shadow-sm'],
    assigned: ['bg-emerald-600', 'text-white', 'shadow-sm'],
    unassigned: ['bg-amber-500', 'text-white', 'shadow-sm'],
  };
  document.querySelectorAll('.pw-filter-tab').forEach((btn) => {
    const id = btn.getAttribute('data-pw-tab') || 'all';
    const active = id === tab;
    btn.classList.remove('bg-indigo-600', 'bg-emerald-600', 'bg-amber-500', 'text-white', 'shadow-sm', 'text-slate-600', 'hover:bg-slate-100', 'hover:text-slate-900');
    if (active) {
      btn.classList.add(...(activeMap[id] || activeMap.all));
    } else {
      btn.classList.add('text-slate-600', 'hover:bg-slate-100', 'hover:text-slate-900');
    }
  });
  cbt2FilterPengawasRows();
}

function cbt2ResetPengawasFilter() {
  const input = document.getElementById('pwSearchInput');
  if (input) input.value = '';
  cbt2SetPengawasTab('all');
}

function cbt2FilterPengawasRows() {
  const q = (document.getElementById('pwSearchInput')?.value || '').trim().toLowerCase();
  const rows = document.querySelectorAll('.pw-row');
  let visible = 0;
  rows.forEach((tr) => {
    const st = tr.getAttribute('data-status') || '';
    const hay = tr.getAttribute('data-search') || '';
    const okStatus = cbt2PwStatusTab === 'all' || st === cbt2PwStatusTab;
    const okSearch = !q || hay.includes(q);
    const show = okStatus && okSearch;
    tr.classList.toggle('hidden', !show);
    if (show) visible++;
  });
  document.getElementById('pwEmptyFilter')?.classList.toggle('hidden', visible > 0 || rows.length === 0);
}

function cbt2SyncPwTeacherCard(cb) {
  const card = cb.closest('.pw-teacher-card');
  if (!card) return;
  card.classList.toggle('bg-gradient-to-r', cb.checked);
  card.classList.toggle('from-indigo-50', cb.checked);
  card.classList.toggle('to-cyan-50', cb.checked);
  card.classList.toggle('border-indigo-400', cb.checked);
  card.classList.toggle('ring-1', cb.checked);
  card.classList.toggle('ring-indigo-200', cb.checked);
  card.classList.toggle('bg-white', !cb.checked);
  card.classList.toggle('border-slate-200', !cb.checked);

  const av = card.querySelector('.pw-teacher-av');
  if (av) {
    const defaultClasses = (av.getAttribute('data-default-class') || '').split(/\s+/).filter(Boolean);
    if (cb.checked) {
      av.classList.remove(...defaultClasses);
      av.classList.add('bg-indigo-600', 'text-white');
    } else {
      av.classList.remove('bg-indigo-600', 'text-white');
      av.classList.add(...defaultClasses);
    }
  }
}

function cbt2UpdatePwSelectedCount() {
  const count = document.querySelectorAll('.pw-teacher-cb:checked').length;
  const el = document.getElementById('pwSelectedCount');
  if (el) el.textContent = String(count);
  const footer = document.getElementById('pwFooterSummary');
  if (footer) {
    footer.textContent = count > 0 ? (count + ' guru siap disimpan') : 'Belum ada guru dipilih';
  }
}

function cbt2FilterPwTeachers() {
  const q = (document.getElementById('pwTeacherSearch')?.value || '').trim().toLowerCase();
  document.querySelectorAll('.pw-teacher-card').forEach((card) => {
    const hay = card.getAttribute('data-teacher-search') || '';
    card.classList.toggle('hidden', Boolean(q && !hay.includes(q)));
  });
}

function cbt2SelectAllPwTeachers(select) {
  document.querySelectorAll('.pw-teacher-card').forEach((card) => {
    if (select && card.classList.contains('hidden')) return;
    const cb = card.querySelector('.pw-teacher-cb');
    if (cb) {
      cb.checked = select;
      cbt2SyncPwTeacherCard(cb);
    }
  });
  cbt2UpdatePwSelectedCount();
}

function cbt2OpenPengawasModal(idJadwal, title, kode, selectedIds) {
  const idSet = new Set((selectedIds || []).map(Number));
  document.getElementById('pwModalJadwalId').value = String(idJadwal);
  document.getElementById('pwModalTitle').textContent = 'Pengawas: ' + title;
  document.getElementById('pwModalKode').textContent = kode || '-';
  const searchEl = document.getElementById('pwTeacherSearch');
  if (searchEl) searchEl.value = '';
  cbt2FilterPwTeachers();
  document.querySelectorAll('.pw-teacher-cb').forEach((cb) => {
    cb.checked = idSet.has(Number(cb.value));
    cbt2SyncPwTeacherCard(cb);
  });
  cbt2UpdatePwSelectedCount();
  document.getElementById('cbt2PengawasModal')?.classList.remove('hidden');
  searchEl?.focus();
}

function cbt2ClosePengawasModal() {
  document.getElementById('cbt2PengawasModal')?.classList.add('hidden');
}
</script>
