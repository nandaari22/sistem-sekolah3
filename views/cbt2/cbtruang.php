<?php
declare(strict_types=1);

/**
 * Modul: Ruang Ujian CBT 2 (Sinkron dengan CbtSetupViews.tsx)
 * File: views/cbt2/cbtruang.php
 */

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $cbt2IsAdmin) {
    $action = (string)($_POST['cbt2_action'] ?? '');
    if ($action === 'save_ruang') {
        $idEdit = (int)($_POST['id_ruang'] ?? 0);
        $nama = trim((string)($_POST['nama_ruang'] ?? ''));
        $kode = strtoupper(trim((string)($_POST['kode_ruang'] ?? '')));
        if ($nama !== '' && $kode !== '') {
            $rows = is_array($cbt2Db['cbt_ruang'] ?? null) ? $cbt2Db['cbt_ruang'] : [];
            if ($idEdit > 0) {
                foreach ($rows as &$r) {
                    if ((int)($r['id_ruang'] ?? 0) === $idEdit) {
                        $r['nama_ruang'] = $nama;
                        $r['kode_ruang'] = $kode;
                        break;
                    }
                }
                unset($r);
                $cbt2FlashMsg = 'Ruang ujian berhasil diperbarui.';
            } else {
                $rows[] = [
                    'id_ruang' => cbt2NextId($rows, 'id_ruang'),
                    'nama_ruang' => $nama,
                    'kode_ruang' => $kode,
                ];
                $cbt2FlashMsg = 'Ruang ujian berhasil ditambahkan.';
            }
            $cbt2Db['cbt_ruang'] = $rows;
            cbt2SaveDb($cbt2Db);
        }
    } elseif ($action === 'delete_ruang') {
        $id = (int)($_POST['id_ruang'] ?? 0);
        $removed = array_values(array_filter(
            $cbt2Db['cbt_ruang'] ?? [],
            static fn(array $r): bool => (int)($r['id_ruang'] ?? 0) === $id
        ));
        if (count($removed) > 0 && function_exists('cbt2ArchiveDeleted')) {
            cbt2ArchiveDeleted(
                'CBT 2 - Ruang Ujian',
                (string)($removed[0]['nama_ruang'] ?? ($removed[0]['kode_ruang'] ?? ('Ruang #' . $id))),
                'Kode: ' . (string)($removed[0]['kode_ruang'] ?? '-'),
                ['cbt_ruang' => $removed],
                (string)($cbt2Role ?? 'admin')
            );
        }
        $cbt2Db['cbt_ruang'] = array_values(array_filter(
            $cbt2Db['cbt_ruang'] ?? [],
            static fn(array $r): bool => (int)($r['id_ruang'] ?? 0) !== $id
        ));
        cbt2SaveDb($cbt2Db);
        $cbt2FlashMsg = 'Ruang ujian dipindahkan ke Arsip Data Terhapus.';
    }
}

$ruangList = array_values($cbt2Db['cbt_ruang'] ?? []);
$totalRuang = count($ruangList);
$sesiSiswaList = array_values($cbt2Db['cbt_sesi_siswa'] ?? []);
$roomGradients = [
    'from-purple-500 to-fuchsia-600',
    'from-teal-500 to-emerald-600',
    'from-sky-500 to-indigo-600',
    'from-amber-500 to-orange-600',
];
$heroRight = '<div class="rounded-xl bg-white/15 border border-white/25 px-3.5 py-2 text-center min-w-[84px]">'
    . '<div class="text-lg font-extrabold tabular-nums">' . $totalRuang . '</div>'
    . '<div class="text-[11px] text-fuchsia-100">Ruang Aktif</div>'
    . '</div>';
?>
<div class="space-y-3">
  <?= cbt2RenderHero(
      'Ruang Ujian CBT 2',
      'Kelola daftar ruang laboratorium komputer atau ruang kelas ujian.',
      'Data Ujian · Lokasi Pelaksanaan',
      'from-purple-600 via-violet-600 to-fuchsia-600',
      $heroRight,
      'door-open'
  ) ?>
  <?= cbt2RenderFlash($cbt2FlashMsg, $cbt2FlashType) ?>

  <section class="bg-white border border-purple-200/80 rounded-xl overflow-hidden shadow-xs cbt2-fade-up">
    <div class="h-1 w-full bg-gradient-to-r from-purple-500 via-violet-500 to-fuchsia-500"></div>
    <div class="p-3 sm:p-3.5 space-y-3">
      <?php if ($cbt2IsAdmin): ?>
        <form method="post" class="flex flex-wrap items-center gap-2 p-3 bg-gradient-to-r from-purple-50/70 via-fuchsia-50/40 to-white border border-purple-200/70 rounded-xl">
          <input type="hidden" name="cbt2_action" value="save_ruang">
          <input type="hidden" name="id_ruang" id="cbt2RuangId" value="">
          <input type="text" name="nama_ruang" id="cbt2RuangNama" required placeholder="Nama Ruang (mis. Lab Komputer 1)" class="flex-1 min-w-[200px] px-3 py-1.5 text-xs bg-white border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-500">
          <input type="text" name="kode_ruang" id="cbt2RuangKode" required placeholder="Kode (LAB-1)" oninput="this.value=this.value.toUpperCase()" class="w-36 px-3 py-1.5 text-xs font-mono uppercase bg-white border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-500">
          <button type="button" id="cbt2RuangCancel" onclick="cbt2ResetRuangForm()" class="hidden px-3 py-1.5 text-xs font-medium text-slate-600 bg-white border border-slate-200 rounded-lg cursor-pointer">
            Batal
          </button>
          <button type="submit" class="px-3.5 py-1.5 bg-gradient-to-r from-purple-600 to-fuchsia-600 hover:from-purple-700 hover:to-fuchsia-700 text-white text-xs font-semibold rounded-lg inline-flex items-center gap-1.5 cursor-pointer shadow-xs">
            <i data-lucide="plus" class="w-3.5 h-3.5"></i>
            <span id="cbt2RuangSubmitTxt">Simpan Ruang</span>
          </button>
        </form>
      <?php endif; ?>

      <?php if ($totalRuang === 0): ?>
        <?= cbt2RenderEmptyState('Belum ada ruang ujian', 'Tambahkan ruang laboratorium atau kelas ujian melalui formulir di atas.', 'door-open') ?>
      <?php else: ?>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
          <?php foreach ($ruangList as $idx => $r):
            $idR = (int)($r['id_ruang'] ?? 0);
            $kodeR = (string)($r['kode_ruang'] ?? '-');
            $namaR = (string)($r['nama_ruang'] ?? '-');
            $grad = $roomGradients[$idx % count($roomGradients)];
            $totalMapped = count(array_filter($sesiSiswaList, static fn(array $x): bool => (int)($x['ruang_id'] ?? 0) === $idR));
          ?>
            <div class="rounded-xl border border-slate-200 hover:border-purple-300 bg-white overflow-hidden shadow-xs transition-colors">
              <div class="h-1 w-full bg-gradient-to-r <?= e($grad) ?>"></div>
              <div class="p-3.5 flex items-center justify-between gap-2">
                <div class="flex items-center gap-2.5 min-w-0">
                  <div class="w-9 h-9 rounded-lg bg-gradient-to-br <?= e($grad) ?> text-white flex items-center justify-center shrink-0">
                    <i data-lucide="door-open" class="w-4 h-4"></i>
                  </div>
                  <div class="min-w-0">
                    <div class="font-mono text-[11px] font-bold text-purple-700"><?= e($kodeR) ?></div>
                    <div class="text-xs font-bold text-slate-900 truncate"><?= e($namaR) ?></div>
                    <div class="text-[11px] text-slate-500 tabular-nums"><?= $totalMapped ?> peserta terjadwal</div>
                  </div>
                </div>
                <?php if ($cbt2IsAdmin): ?>
                  <div class="flex items-center gap-1 shrink-0">
                    <button type="button" onclick="cbt2EditRuang(<?= $idR ?>, <?= e(json_encode($namaR)) ?>, <?= e(json_encode($kodeR)) ?>)" class="p-1.5 text-slate-500 hover:text-indigo-700 hover:bg-indigo-50 rounded-lg cursor-pointer" title="Edit ruang">
                      <i data-lucide="edit-2" class="w-3.5 h-3.5"></i>
                    </button>
                    <button type="button" id="cbt2RuangDelBtn-<?= $idR ?>" onclick="cbt2ToggleRuangDel(<?= $idR ?>, true)" class="p-1.5 text-slate-500 hover:text-rose-600 hover:bg-rose-50 rounded-lg cursor-pointer" title="Hapus ruang">
                      <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                    </button>
                    <div id="cbt2RuangDelBox-<?= $idR ?>" class="hidden items-center gap-1">
                      <form method="post" class="inline">
                        <input type="hidden" name="cbt2_action" value="delete_ruang">
                        <input type="hidden" name="id_ruang" value="<?= $idR ?>">
                        <button type="submit" class="px-2 py-1 text-[11px] font-semibold bg-rose-600 text-white rounded-md cursor-pointer">Hapus</button>
                      </form>
                      <button type="button" onclick="cbt2ToggleRuangDel(<?= $idR ?>, false)" class="p-1 text-slate-500 hover:bg-slate-100 rounded-md cursor-pointer">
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
  function cbt2EditRuang(id, nama, kode) {
    document.getElementById('cbt2RuangId').value = String(id);
    document.getElementById('cbt2RuangNama').value = nama;
    document.getElementById('cbt2RuangKode').value = kode;
    document.getElementById('cbt2RuangSubmitTxt').textContent = 'Perbarui';
    document.getElementById('cbt2RuangCancel').classList.remove('hidden');
    document.getElementById('cbt2RuangNama').focus();
  }
  function cbt2ResetRuangForm() {
    document.getElementById('cbt2RuangId').value = '';
    document.getElementById('cbt2RuangNama').value = '';
    document.getElementById('cbt2RuangKode').value = '';
    document.getElementById('cbt2RuangSubmitTxt').textContent = 'Simpan Ruang';
    document.getElementById('cbt2RuangCancel').classList.add('hidden');
  }
  function cbt2ToggleRuangDel(id, open) {
    var btn = document.getElementById('cbt2RuangDelBtn-' + id);
    var box = document.getElementById('cbt2RuangDelBox-' + id);
    if (btn) btn.classList.toggle('hidden', open);
    if (box) {
      box.classList.toggle('hidden', !open);
      box.classList.toggle('flex', open);
    }
  }
</script>
