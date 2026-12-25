<?php
declare(strict_types=1);

$tugasList = $cbtAdminData['tugas'] ?? [];
$mapelList = $cbtAdminData['mapel'] ?? [];
$kelasList = $cbtAdminData['kelas'] ?? [];

$mapelByKode = [];
foreach ($mapelList as $m) {
    $mapelByKode[(string)($m['XKodeMapel'] ?? '')] = (string)($m['XNamaMapel'] ?? ($m['XKodeMapel'] ?? '-'));
}
?>
<form id="cbtAddTugasForm" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3 items-end pb-5 mb-5 border-b border-slate-100">
  <div>
    <label class="block text-xs font-medium text-slate-600 mb-1.5">NIS / Nomor Induk</label>
    <input name="XNIK" placeholder="20261001" required class="w-full bg-slate-50 border border-slate-200 focus:border-indigo-500 rounded-xl px-3 py-2 text-sm outline-none">
  </div>
  <div>
    <label class="block text-xs font-medium text-slate-600 mb-1.5">Mata Pelajaran</label>
    <select name="XKodeMapel" class="w-full bg-slate-50 border border-slate-200 focus:border-indigo-500 rounded-xl px-3 py-2 text-sm outline-none">
      <?php if (count($mapelList) === 0): ?>
        <option value="">Belum ada mapel</option>
      <?php else: ?>
        <?php foreach ($mapelList as $m): ?>
          <option value="<?= e((string)($m['XKodeMapel'] ?? '')) ?>"><?= e((string)($m['XNamaMapel'] ?? ($m['XKodeMapel'] ?? ''))) ?></option>
        <?php endforeach; ?>
      <?php endif; ?>
    </select>
  </div>
  <div>
    <label class="block text-xs font-medium text-slate-600 mb-1.5">Kelas</label>
    <select name="XKodeKelas" class="w-full bg-slate-50 border border-slate-200 focus:border-indigo-500 rounded-xl px-3 py-2 text-sm outline-none">
      <?php if (count($kelasList) === 0): ?>
        <option value="ALL">ALL</option>
      <?php else: ?>
        <?php foreach ($kelasList as $k): ?>
          <option value="<?= e((string)($k['XKodeKelas'] ?? '')) ?>"><?= e((string)($k['XNamaKelas'] ?? ($k['XKodeKelas'] ?? ''))) ?></option>
        <?php endforeach; ?>
      <?php endif; ?>
    </select>
  </div>
  <div>
    <label class="block text-xs font-medium text-slate-600 mb-1.5">Semester</label>
    <input name="XSemester" type="number" min="1" max="2" value="1" class="w-full bg-slate-50 border border-slate-200 focus:border-indigo-500 rounded-xl px-3 py-2 text-sm tabular-nums outline-none">
  </div>
  <div>
    <label class="block text-xs font-medium text-slate-600 mb-1.5">Nilai Tugas</label>
    <input name="XNilaiTugas" type="number" min="0" max="100" value="80" class="w-full bg-slate-50 border border-slate-200 focus:border-indigo-500 rounded-xl px-3 py-2 text-sm tabular-nums outline-none">
  </div>
  <button type="submit" class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold rounded-xl transition-colors cursor-pointer">+ Simpan</button>
</form>

<div class="overflow-x-auto">
  <table class="w-full text-sm text-left">
    <thead class="bg-slate-50/90 text-slate-500 text-xs font-semibold">
      <tr>
        <th class="px-4 py-3 rounded-l-xl">NIS</th>
        <th class="px-4 py-3">Mapel</th>
        <th class="px-4 py-3">Kelas</th>
        <th class="px-4 py-3">Tingkat / Jurusan</th>
        <th class="px-4 py-3">Semester</th>
        <th class="px-4 py-3">Nilai Tugas</th>
        <th class="px-4 py-3 text-right rounded-r-xl">Aksi</th>
      </tr>
    </thead>
    <tbody class="divide-y divide-slate-100">
      <?php if (count($tugasList) === 0): ?>
        <tr><td colspan="7" class="px-4 py-10 text-center text-sm text-slate-500">Belum ada nilai tugas tersimpan.</td></tr>
      <?php else: ?>
        <?php foreach ($tugasList as $t):
          $urut = (int)($t['Urut'] ?? 0);
          $nik = (string)($t['XNIK'] ?? '');
          $mpKode = (string)($t['XKodeMapel'] ?? '');
          $mName = $mapelByKode[$mpKode] ?? ($mpKode !== '' ? $mpKode : '-');
          $nilai = $t['XNilaiTugas'] ?? 0;
        ?>
          <tr class="hover:bg-slate-50/70 transition-colors">
            <td class="px-4 py-3.5 font-mono text-xs font-semibold text-indigo-700 tabular-nums"><?= e($nik) ?></td>
            <td class="px-4 py-3.5 text-slate-800"><?= e($mName) ?></td>
            <td class="px-4 py-3.5 text-slate-600"><?= e((string)($t['XKodeKelas'] ?? '')) ?></td>
            <td class="px-4 py-3.5 text-slate-500 text-xs"><?= e((string)($t['XLevel'] ?? 'ALL')) ?> &middot; <?= e((string)($t['XKodeJurusan'] ?? 'UMUM')) ?></td>
            <td class="px-4 py-3.5 text-slate-600 tabular-nums"><?= e((string)($t['XSemester'] ?? 1)) ?></td>
            <td class="px-4 py-3.5 font-bold text-slate-900 tabular-nums"><?= e((string)$nilai) ?></td>
            <td class="px-4 py-3.5 text-right">
              <button type="button" data-del-tugas="<?= $urut ?>" data-tugas-label="<?= e($nik . ' · ' . $mName . ' (Nilai: ' . $nilai . ')') ?>" class="px-2.5 py-1.5 text-xs font-semibold text-rose-600 hover:bg-rose-50 rounded-lg transition-colors cursor-pointer">Hapus</button>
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
  const tugasForm = document.getElementById('cbtAddTugasForm');
  if (tugasForm) {
    tugasForm.onsubmit = async function (e) {
      e.preventDefault();
      try {
        const fd = new FormData(tugasForm);
        const payload = Object.fromEntries(fd.entries());
        payload.XSemester = Number(payload.XSemester || 1);
        payload.XNilaiTugas = Number(payload.XNilaiTugas || 0);
        await C.cbtApi('save_tugas', { method: 'POST', body: JSON.stringify(payload) });
        C.cbtReloadWithFlash('Nilai tugas berhasil disimpan.');
      } catch (err) {
        C.cbtFlash((err && err.message) || 'Gagal menyimpan nilai tugas.', 'error');
      }
    };
  }
  document.querySelectorAll('[data-del-tugas]').forEach(function (btn) {
    btn.onclick = function () {
      const urut = Number(btn.getAttribute('data-del-tugas'));
      const label = btn.getAttribute('data-tugas-label') || ('Tugas #' + urut);
      C.cbtShowConfirmModal({
        title: 'Hapus Nilai Tugas CBT',
        itemName: label,
        message: 'Apakah Anda yakin ingin menghapus catatan nilai tugas ini?',
        onConfirm: async function () {
          await C.cbtApi('delete_tugas', { method: 'POST', body: JSON.stringify({ Urut: urut }) });
          C.cbtReloadWithFlash('Nilai tugas berhasil dihapus.');
        }
      });
    };
  });
})();
</script>
