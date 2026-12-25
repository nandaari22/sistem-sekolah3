<?php
declare(strict_types=1);

$kelasList = $cbtAdminData['kelas'] ?? [];
echo cbtRenderSyncBanner('Data Kelas');
?>
<div class="overflow-x-auto">
  <table class="w-full text-sm text-left">
    <thead class="bg-slate-50/90 text-slate-500 text-xs font-semibold">
      <tr>
        <th class="px-4 py-3 rounded-l-xl">Kode Kelas</th>
        <th class="px-4 py-3">Tingkat</th>
        <th class="px-4 py-3">Nama Kelas</th>
        <th class="px-4 py-3 text-right rounded-r-xl">Aksi</th>
      </tr>
    </thead>
    <tbody class="divide-y divide-slate-100">
      <?php if (count($kelasList) === 0): ?>
        <tr><td colspan="4" class="px-4 py-10 text-center text-sm text-slate-500">Belum ada data kelas CBT. Klik Sinkronkan Sekarang untuk menarik data kelas.</td></tr>
      <?php else: ?>
        <?php foreach ($kelasList as $k):
          $urut = (int)($k['Urut'] ?? 0);
          $kode = (string)($k['XKodeKelas'] ?? '');
          $level = (string)($k['XKodeLevel'] ?? '');
          $nama = (string)($k['XNamaKelas'] ?? '');
          $itemLabel = $kode . ' — ' . ($nama !== '' ? $nama : $level);
        ?>
          <tr class="hover:bg-slate-50/70 transition-colors">
            <td class="px-4 py-3.5 font-mono text-xs font-semibold text-indigo-700"><?= e($kode) ?></td>
            <td class="px-4 py-3.5 text-slate-600"><?= e($level) ?></td>
            <td class="px-4 py-3.5 font-medium text-slate-900"><?= e($nama) ?></td>
            <td class="px-4 py-3.5 text-right">
              <button type="button" data-del-kelas="<?= $urut ?>" data-kelas-label="<?= e($itemLabel) ?>" class="p-2 text-slate-400 hover:text-rose-600 hover:bg-rose-50 rounded-lg transition-colors cursor-pointer" title="Hapus kelas" aria-label="Hapus kelas">
                <i data-lucide="trash-2" class="w-4 h-4"></i>
              </button>
            </td>
          </tr>
        <?php endforeach; ?>
      <?php endif; ?>
    </tbody>
  </table>
</div>

<script>
(function () {
  const C = window.CBT_APP;
  C.bindSyncBtn();
  document.querySelectorAll('[data-del-kelas]').forEach(function (btn) {
    btn.onclick = function () {
      const urut = Number(btn.getAttribute('data-del-kelas'));
      const label = btn.getAttribute('data-kelas-label') || ('Kelas #' + urut);
      C.cbtShowConfirmModal({
        title: 'Hapus Kelas CBT',
        itemName: label,
        message: 'Apakah Anda yakin ingin menghapus kelas ini dari daftar CBT?',
        onConfirm: async function () {
          await C.cbtApi('delete_kelas', { method: 'POST', body: JSON.stringify({ Urut: urut }) });
          C.cbtReloadWithFlash('Kelas berhasil dihapus.');
        }
      });
    };
  });
})();
</script>
