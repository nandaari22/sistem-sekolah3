<?php
declare(strict_types=1);

/**
 * Modul: Sesi Ujian CBT 2 (Sinkron dengan CbtSetupViews.tsx)
 * File: views/cbt2/cbtsesi.php
 */

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $cbt2IsAdmin) {
    $action = (string)($_POST['cbt2_action'] ?? '');
    if ($action === 'save_sesi') {
        $idEdit = (int)($_POST['id_sesi'] ?? 0);
        $nama = trim((string)($_POST['nama_sesi'] ?? ''));
        $kode = strtoupper(trim((string)($_POST['kode_sesi'] ?? '')));
        $wMulai = trim((string)($_POST['waktu_mulai'] ?? '07:30:00'));
        $wAkhir = trim((string)($_POST['waktu_akhir'] ?? '09:30:00'));
        if ($nama !== '' && $kode !== '') {
            $rows = is_array($cbt2Db['cbt_sesi'] ?? null) ? $cbt2Db['cbt_sesi'] : [];
            if ($idEdit > 0) {
                foreach ($rows as &$r) {
                    if ((int)($r['id_sesi'] ?? 0) === $idEdit) {
                        $r['nama_sesi'] = $nama;
                        $r['kode_sesi'] = $kode;
                        $r['waktu_mulai'] = $wMulai;
                        $r['waktu_akhir'] = $wAkhir;
                        break;
                    }
                }
                unset($r);
                $cbt2FlashMsg = 'Sesi ujian berhasil diperbarui.';
            } else {
                $rows[] = [
                    'id_sesi' => cbt2NextId($rows, 'id_sesi'),
                    'nama_sesi' => $nama,
                    'kode_sesi' => $kode,
                    'waktu_mulai' => $wMulai,
                    'waktu_akhir' => $wAkhir,
                    'aktif' => 1,
                ];
                $cbt2FlashMsg = 'Sesi ujian berhasil ditambahkan.';
            }
            $cbt2Db['cbt_sesi'] = $rows;
            cbt2SaveDb($cbt2Db);
        }
    } elseif ($action === 'delete_sesi') {
        $id = (int)($_POST['id_sesi'] ?? 0);
        $removed = array_values(array_filter(
            $cbt2Db['cbt_sesi'] ?? [],
            static fn(array $r): bool => (int)($r['id_sesi'] ?? 0) === $id
        ));
        if (count($removed) > 0 && function_exists('cbt2ArchiveDeleted')) {
            cbt2ArchiveDeleted(
                'CBT 2 - Sesi Ujian',
                (string)($removed[0]['nama_sesi'] ?? ($removed[0]['kode_sesi'] ?? ('Sesi #' . $id))),
                'Waktu: ' . (string)($removed[0]['waktu_mulai'] ?? '-') . ' - ' . (string)($removed[0]['waktu_akhir'] ?? '-'),
                ['cbt_sesi' => $removed],
                (string)($cbt2Role ?? 'admin')
            );
        }
        $cbt2Db['cbt_sesi'] = array_values(array_filter(
            $cbt2Db['cbt_sesi'] ?? [],
            static fn(array $r): bool => (int)($r['id_sesi'] ?? 0) !== $id
        ));
        cbt2SaveDb($cbt2Db);
        $cbt2FlashMsg = 'Sesi ujian dipindahkan ke Arsip Data Terhapus.';
    }
}

$sesiList = array_values($cbt2Db['cbt_sesi'] ?? []);
$totalSesi = count($sesiList);
$sesiSiswaList = array_values($cbt2Db['cbt_sesi_siswa'] ?? []);
$sesiGradients = [
    'from-indigo-500 to-blue-600',
    'from-cyan-500 to-teal-600',
    'from-amber-500 to-orange-600',
    'from-violet-500 to-purple-600',
];
$heroRight = '<div class="rounded-xl bg-white/15 border border-white/25 px-3.5 py-2 text-center min-w-[84px]">'
    . '<div class="text-lg font-extrabold tabular-nums">' . $totalSesi . '</div>'
    . '<div class="text-[11px] text-cyan-100">Total Sesi</div>'
    . '</div>';
?>
<div class="space-y-3">
  <?= cbt2RenderHero(
      'Sesi Pelaksanaan Ujian',
      'Atur pembagian jam mulai dan jam selesai untuk setiap gelombang sesi ujian.',
      'Data Ujian · Pengaturan Waktu',
      'from-indigo-600 via-blue-600 to-cyan-600',
      $heroRight,
      'clock'
  ) ?>
  <?= cbt2RenderFlash($cbt2FlashMsg, $cbt2FlashType) ?>

  <section class="bg-white border border-indigo-200/80 rounded-xl overflow-hidden shadow-xs cbt2-fade-up">
    <div class="h-1 w-full bg-gradient-to-r from-indigo-500 via-blue-500 to-cyan-500"></div>
    <div class="p-3 sm:p-3.5 space-y-3">
      <?php if ($cbt2IsAdmin): ?>
        <form method="post" class="grid grid-cols-1 sm:grid-cols-5 gap-2 p-3 bg-gradient-to-r from-indigo-50/70 via-sky-50/40 to-white border border-indigo-200/70 rounded-xl">
          <input type="hidden" name="cbt2_action" value="save_sesi">
          <input type="hidden" name="id_sesi" id="cbt2SesiId" value="">
          <input type="text" name="nama_sesi" id="cbt2SesiNama" required placeholder="Nama Sesi (Sesi 1)" class="px-3 py-1.5 text-xs bg-white border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500">
          <input type="text" name="kode_sesi" id="cbt2SesiKode" required placeholder="Kode (S1)" oninput="this.value=this.value.toUpperCase()" class="px-3 py-1.5 text-xs font-mono uppercase bg-white border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500">
          <input type="text" name="waktu_mulai" id="cbt2SesiMulai" required value="07:30:00" class="px-3 py-1.5 text-xs font-mono tabular-nums bg-white border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500">
          <input type="text" name="waktu_akhir" id="cbt2SesiAkhir" required value="09:30:00" class="px-3 py-1.5 text-xs font-mono tabular-nums bg-white border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500">
          <div class="flex items-center gap-1.5">
            <button type="submit" id="cbt2SesiSubmitTxt" class="flex-1 px-3 py-1.5 bg-gradient-to-r from-indigo-600 to-blue-600 hover:from-indigo-700 hover:to-blue-700 text-white text-xs font-semibold rounded-lg cursor-pointer shadow-xs">
              Simpan Sesi
            </button>
            <button type="button" id="cbt2SesiCancel" onclick="cbt2ResetSesiForm()" class="hidden p-1.5 text-slate-500 bg-white border border-slate-200 rounded-lg cursor-pointer">
              <i data-lucide="x" class="w-3.5 h-3.5"></i>
            </button>
          </div>
        </form>
      <?php endif; ?>

      <?php if ($totalSesi === 0): ?>
        <?= cbt2RenderEmptyState('Belum ada sesi ujian', 'Tambahkan sesi pelaksanaan baru melalui formulir di atas.', 'clock') ?>
      <?php else: ?>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3">
          <?php foreach ($sesiList as $idx => $s):
            $idS = (int)($s['id_sesi'] ?? 0);
            $kodeS = (string)($s['kode_sesi'] ?? '-');
            $namaS = (string)($s['nama_sesi'] ?? '-');
            $wMulai = (string)($s['waktu_mulai'] ?? '07:30:00');
            $wAkhir = (string)($s['waktu_akhir'] ?? '09:30:00');
            $grad = $sesiGradients[$idx % count($sesiGradients)];
            $pesertaCount = count(array_filter($sesiSiswaList, static fn(array $x): bool => (int)($x['sesi_id'] ?? 0) === $idS));
          ?>
            <div class="rounded-xl border border-slate-200 hover:border-indigo-300 bg-white overflow-hidden shadow-xs transition-colors">
              <div class="h-1 w-full bg-gradient-to-r <?= e($grad) ?>"></div>
              <div class="p-3.5 flex items-start justify-between gap-2">
                <div class="min-w-0 space-y-1">
                  <div class="flex items-center gap-2">
                    <span class="px-2 py-0.5 rounded-md bg-gradient-to-r <?= e($grad) ?> text-white font-mono text-[11px] font-bold"><?= e($kodeS) ?></span>
                    <span class="text-xs font-bold text-slate-900 truncate"><?= e($namaS) ?></span>
                  </div>
                  <div class="flex items-center gap-2 text-xs text-slate-600 font-mono tabular-nums">
                    <i data-lucide="clock" class="w-3.5 h-3.5 text-indigo-500 shrink-0"></i>
                    <span><?= e($wMulai) ?> – <?= e($wAkhir) ?></span>
                  </div>
                  <div class="text-[11px] text-slate-500 tabular-nums"><?= $pesertaCount ?> peserta terpetakan</div>
                </div>
                <?php if ($cbt2IsAdmin): ?>
                  <div class="flex items-center gap-1 shrink-0">
                    <button type="button" onclick="cbt2EditSesi(<?= $idS ?>, <?= e(json_encode($namaS)) ?>, <?= e(json_encode($kodeS)) ?>, <?= e(json_encode($wMulai)) ?>, <?= e(json_encode($wAkhir)) ?>)" class="p-1.5 text-slate-500 hover:text-indigo-700 hover:bg-indigo-50 rounded-lg cursor-pointer" title="Edit sesi">
                      <i data-lucide="edit-2" class="w-3.5 h-3.5"></i>
                    </button>
                    <button type="button" id="cbt2SesiDelBtn-<?= $idS ?>" onclick="cbt2ToggleSesiDel(<?= $idS ?>, true)" class="p-1.5 text-slate-500 hover:text-rose-600 hover:bg-rose-50 rounded-lg cursor-pointer" title="Hapus sesi">
                      <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                    </button>
                    <div id="cbt2SesiDelBox-<?= $idS ?>" class="hidden items-center gap-1">
                      <form method="post" class="inline">
                        <input type="hidden" name="cbt2_action" value="delete_sesi">
                        <input type="hidden" name="id_sesi" value="<?= $idS ?>">
                        <button type="submit" class="px-2 py-1 text-[11px] font-semibold bg-rose-600 text-white rounded-md cursor-pointer">Hapus</button>
                      </form>
                      <button type="button" onclick="cbt2ToggleSesiDel(<?= $idS ?>, false)" class="p-1 text-slate-500 hover:bg-slate-100 rounded-md cursor-pointer">
                        <i data-lucide="x" class="w-3.5 h-3.5"></i>
                      </button>
                    </div>
                  </div>
                <?php endif; ?>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </section>
</div>
<script>
  function cbt2EditSesi(id, nama, kode, mulai, akhir) {
    document.getElementById('cbt2SesiId').value = String(id);
    document.getElementById('cbt2SesiNama').value = nama;
    document.getElementById('cbt2SesiKode').value = kode;
    document.getElementById('cbt2SesiMulai').value = mulai;
    document.getElementById('cbt2SesiAkhir').value = akhir;
    document.getElementById('cbt2SesiSubmitTxt').textContent = 'Perbarui';
    document.getElementById('cbt2SesiCancel').classList.remove('hidden');
    document.getElementById('cbt2SesiNama').focus();
  }
  function cbt2ResetSesiForm() {
    document.getElementById('cbt2SesiId').value = '';
    document.getElementById('cbt2SesiNama').value = '';
    document.getElementById('cbt2SesiKode').value = '';
    document.getElementById('cbt2SesiMulai').value = '07:30:00';
    document.getElementById('cbt2SesiAkhir').value = '09:30:00';
    document.getElementById('cbt2SesiSubmitTxt').textContent = 'Simpan Sesi';
    document.getElementById('cbt2SesiCancel').classList.add('hidden');
  }
  function cbt2ToggleSesiDel(id, open) {
    var btn = document.getElementById('cbt2SesiDelBtn-' + id);
    var box = document.getElementById('cbt2SesiDelBox-' + id);
    if (btn) btn.classList.toggle('hidden', open);
    if (box) {
      box.classList.toggle('hidden', !open);
      box.classList.toggle('flex', open);
    }
  }
</script>
