<?php
declare(strict_types=1);

$mapelList = $cbtAdminData['mapel'] ?? [];
echo cbtRenderSyncBanner('Mata Pelajaran');
?>
<form id="cbtAddMapelForm" class="grid grid-cols-2 md:grid-cols-7 gap-3 items-end pb-5 mb-5 border-b border-slate-100">
  <div>
    <label class="block text-xs font-medium text-slate-600 mb-1.5">Kode</label>
    <input name="XKodeMapel" placeholder="MAT-01" required class="w-full bg-slate-50 border border-slate-200 focus:border-indigo-500 rounded-xl px-3 py-2 text-sm uppercase outline-none">
  </div>
  <div class="col-span-2">
    <label class="block text-xs font-medium text-slate-600 mb-1.5">Nama Mata Pelajaran</label>
    <input name="XNamaMapel" placeholder="Matematika" required class="w-full bg-slate-50 border border-slate-200 focus:border-indigo-500 rounded-xl px-3 py-2 text-sm outline-none">
  </div>
  <div>
    <label class="block text-xs font-medium text-slate-600 mb-1.5">Bobot UH (%)</label>
    <input name="XPersenUH" type="number" value="70" class="w-full bg-slate-50 border border-slate-200 focus:border-indigo-500 rounded-xl px-3 py-2 text-sm tabular-nums outline-none">
  </div>
  <div>
    <label class="block text-xs font-medium text-slate-600 mb-1.5">Bobot UTS (%)</label>
    <input name="XPersenUTS" type="number" value="10" class="w-full bg-slate-50 border border-slate-200 focus:border-indigo-500 rounded-xl px-3 py-2 text-sm tabular-nums outline-none">
  </div>
  <div>
    <label class="block text-xs font-medium text-slate-600 mb-1.5">KKM</label>
    <input name="XKKM" type="number" value="75" class="w-full bg-slate-50 border border-slate-200 focus:border-indigo-500 rounded-xl px-3 py-2 text-sm tabular-nums outline-none">
  </div>
  <button type="submit" class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold rounded-xl transition-colors cursor-pointer">+ Tambah</button>
</form>

<div class="overflow-x-auto">
  <table class="w-full text-sm text-left">
    <thead class="bg-slate-50/90 text-slate-500 text-xs font-semibold">
      <tr>
        <th class="px-4 py-3 rounded-l-xl">Kode</th>
        <th class="px-4 py-3">Mata Pelajaran</th>
        <th class="px-4 py-3 text-right">Bobot UH</th>
        <th class="px-4 py-3 text-right">Bobot UTS</th>
        <th class="px-4 py-3 text-right">Bobot UAS</th>
        <th class="px-4 py-3 text-right">KKM</th>
        <th class="px-4 py-3 text-right rounded-r-xl">Aksi</th>
      </tr>
    </thead>
    <tbody class="divide-y divide-slate-100">
      <?php if (count($mapelList) === 0): ?>
        <tr><td colspan="7" class="px-4 py-10 text-center text-sm text-slate-500">Belum ada data mata pelajaran CBT.</td></tr>
      <?php else: ?>
        <?php foreach ($mapelList as $m):
          $urut = (int)($m['Urut'] ?? 0);
          $kode = (string)($m['XKodeMapel'] ?? '');
          $nama = (string)($m['XNamaMapel'] ?? '');
          $uh = (int)($m['XPersenUH'] ?? 70);
          $uts = (int)($m['XPersenUTS'] ?? 10);
          $uas = (int)($m['XPersenUAS'] ?? 20);
          $kkm = (int)($m['XKKM'] ?? 75);
        ?>
          <tr class="hover:bg-slate-50/70 transition-colors">
            <td class="px-4 py-3.5 font-mono text-xs font-semibold text-indigo-700"><?= e($kode) ?></td>
            <td class="px-4 py-3.5 font-medium text-slate-900"><?= e($nama) ?></td>
            <td class="px-4 py-3.5 text-right text-slate-600 tabular-nums"><?= $uh ?>%</td>
            <td class="px-4 py-3.5 text-right text-slate-600 tabular-nums"><?= $uts ?>%</td>
            <td class="px-4 py-3.5 text-right text-slate-600 tabular-nums"><?= $uas ?>%</td>
            <td class="px-4 py-3.5 text-right font-semibold text-slate-900 tabular-nums"><?= $kkm ?></td>
            <td class="px-4 py-3.5 text-right whitespace-nowrap space-x-1">
              <button type="button" data-edit-mapel="<?= $urut ?>" data-kode="<?= e($kode) ?>" data-nama="<?= e($nama) ?>" data-uh="<?= $uh ?>" data-uts="<?= $uts ?>" data-kkm="<?= $kkm ?>" class="px-2.5 py-1.5 text-xs font-semibold text-indigo-700 hover:bg-indigo-50 rounded-lg transition-colors cursor-pointer">Edit</button>
              <button type="button" data-del-mapel="<?= $urut ?>" data-label="<?= e($kode . ' — ' . $nama) ?>" class="px-2.5 py-1.5 text-xs font-semibold text-rose-600 hover:bg-rose-50 rounded-lg transition-colors cursor-pointer">Hapus</button>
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

  const mapelForm = document.getElementById('cbtAddMapelForm');
  if (mapelForm) {
    mapelForm.onsubmit = async function (e) {
      e.preventDefault();
      try {
        const fd = new FormData(mapelForm);
        const payload = Object.fromEntries(fd.entries());
        payload.XKodeMapel = String(payload.XKodeMapel || '').toUpperCase().trim();
        payload.XPersenUH = Number(payload.XPersenUH || 70);
        payload.XPersenUTS = Number(payload.XPersenUTS || 10);
        payload.XPersenUAS = Math.max(0, 100 - payload.XPersenUH - payload.XPersenUTS);
        payload.XKKM = Number(payload.XKKM || 75);
        payload.XKodeKelas = 'ALL';
        await C.cbtApi('save_mapel', { method: 'POST', body: JSON.stringify(payload) });
        C.cbtReloadWithFlash('Mata pelajaran berhasil ditambahkan.');
      } catch (err) {
        C.cbtFlash((err && err.message) || 'Gagal menambah mata pelajaran.', 'error');
      }
    };
  }

  document.querySelectorAll('[data-edit-mapel]').forEach(function (btn) {
    btn.onclick = function () {
      const urut = Number(btn.getAttribute('data-edit-mapel'));
      const kode = btn.getAttribute('data-kode') || '';
      const nama = btn.getAttribute('data-nama') || '';
      const uh = btn.getAttribute('data-uh') || '70';
      const uts = btn.getAttribute('data-uts') || '10';
      const kkm = btn.getAttribute('data-kkm') || '75';

      const wrap = document.createElement('div');
      wrap.className = 'fixed inset-0 z-[110] bg-slate-900/45 backdrop-blur-[2px] flex items-center justify-center p-4';
      wrap.innerHTML =
        '<form class="bg-white rounded-2xl shadow-2xl border border-slate-200 max-w-md w-full p-6 space-y-4">' +
        '<h4 class="font-bold text-base text-slate-900">Edit Mata Pelajaran (' + C.esc(kode) + ')</h4>' +
        '<div><label class="block text-xs font-medium text-slate-600 mb-1">Nama Mata Pelajaran</label><input name="XNamaMapel" value="' + C.esc(nama) + '" required class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-sm outline-none"></div>' +
        '<div class="grid grid-cols-3 gap-2">' +
        '<div><label class="block text-xs font-medium text-slate-600 mb-1">UH (%)</label><input name="XPersenUH" type="number" value="' + C.esc(uh) + '" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-sm tabular-nums"></div>' +
        '<div><label class="block text-xs font-medium text-slate-600 mb-1">UTS (%)</label><input name="XPersenUTS" type="number" value="' + C.esc(uts) + '" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-sm tabular-nums"></div>' +
        '<div><label class="block text-xs font-medium text-slate-600 mb-1">KKM</label><input name="XKKM" type="number" value="' + C.esc(kkm) + '" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-sm tabular-nums"></div></div>' +
        '<div class="flex justify-end gap-2 pt-2 border-t border-slate-100">' +
        '<button type="button" data-close class="px-4 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-100 rounded-xl cursor-pointer">Batal</button>' +
        '<button type="submit" class="px-4 py-2 text-xs font-semibold text-white bg-indigo-600 hover:bg-indigo-700 rounded-xl cursor-pointer">Simpan</button></div></form>';
      document.body.appendChild(wrap);
      wrap.querySelectorAll('[data-close]').forEach(function (b) { b.onclick = function () { wrap.remove(); }; });
      wrap.onclick = function (ev) { if (ev.target === wrap) wrap.remove(); };
      wrap.querySelector('form').onsubmit = async function (ev) {
        ev.preventDefault();
        try {
          const fd = new FormData(ev.target);
          const p = Object.fromEntries(fd.entries());
          p.Urut = urut;
          p.XPersenUH = Number(p.XPersenUH || 70);
          p.XPersenUTS = Number(p.XPersenUTS || 10);
          p.XPersenUAS = Math.max(0, 100 - p.XPersenUH - p.XPersenUTS);
          p.XKKM = Number(p.XKKM || 75);
          await C.cbtApi('update_mapel', { method: 'POST', body: JSON.stringify(p) });
          wrap.remove();
          C.cbtReloadWithFlash('Mata pelajaran berhasil diperbarui.');
        } catch (err) {
          C.cbtFlash((err && err.message) || 'Gagal memperbarui mata pelajaran.', 'error');
        }
      };
    };
  });

  document.querySelectorAll('[data-del-mapel]').forEach(function (btn) {
    btn.onclick = function () {
      const urut = Number(btn.getAttribute('data-del-mapel'));
      const label = btn.getAttribute('data-label') || ('Mapel #' + urut);
      C.cbtShowConfirmModal({
        title: 'Hapus Mata Pelajaran CBT',
        itemName: label,
        message: 'Apakah Anda yakin ingin menghapus mata pelajaran CBT ini?',
        onConfirm: async function () {
          await C.cbtApi('delete_mapel', { method: 'POST', body: JSON.stringify({ Urut: urut }) });
          C.cbtReloadWithFlash('Mata pelajaran berhasil dihapus.');
        }
      });
    };
  });
})();
</script>
