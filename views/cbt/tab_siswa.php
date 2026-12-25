<?php
declare(strict_types=1);

$allSiswa = $cbtAdminData['siswa'] ?? [];
$kelasList = $cbtAdminData['kelas'] ?? [];
$searchQuery = trim((string)($_GET['q'] ?? ''));
$filteredSiswa = $searchQuery === ''
    ? $allSiswa
    : array_values(array_filter($allSiswa, static function (array $s) use ($searchQuery): bool {
        $q = strtolower($searchQuery);
        return str_contains(strtolower((string)($s['XNamaSiswa'] ?? '')), $q)
            || str_contains(strtolower((string)($s['XNomerUjian'] ?? '')), $q)
            || str_contains(strtolower((string)($s['XKodeKelas'] ?? '')), $q);
    }));

echo cbtRenderSyncBanner('Data Siswa');
?>
<div class="flex flex-wrap items-center justify-between gap-3 mb-5">
  <p id="cbtSiswaCount" class="text-xs font-medium text-slate-500 tabular-nums">
    Menampilkan <strong class="text-slate-800"><?= count($filteredSiswa) ?></strong> dari <?= count($allSiswa) ?> peserta
  </p>
  <div class="flex flex-wrap items-center gap-2.5 w-full sm:w-auto">
    <button type="button" id="cbtOpenGenNomerBtn" <?= count($allSiswa) === 0 ? 'disabled' : '' ?> class="inline-flex items-center gap-1.5 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold px-3.5 py-2 rounded-xl shadow-xs transition-colors whitespace-nowrap shrink-0 cursor-pointer disabled:opacity-50">
      <i data-lucide="wand-2" class="w-3.5 h-3.5"></i><span>Generate No. Ujian</span>
    </button>
    <div class="relative flex-1 sm:w-72">
      <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none"></i>
      <input id="cbtSiswaSearchInput" type="text" value="<?= e($searchQuery) ?>" placeholder="Cari nama, no. ujian, atau kelas..." class="w-full bg-slate-50 focus:bg-white border border-slate-200 focus:border-indigo-500 rounded-xl pl-9 pr-3.5 py-2 text-xs outline-none transition-colors">
    </div>
  </div>
</div>

<div id="cbtSiswaTableWrap" class="overflow-x-auto max-h-[540px] overflow-y-auto portal-online-scroll">
  <table class="w-full text-sm text-left">
    <thead class="bg-slate-50/95 backdrop-blur-xs text-slate-500 text-xs font-semibold sticky top-0">
      <tr>
        <th class="px-4 py-3 rounded-l-xl">No. Ujian</th>
        <th class="px-4 py-3">NIS</th>
        <th class="px-4 py-3">Nama Peserta</th>
        <th class="px-4 py-3">L/P</th>
        <th class="px-4 py-3">Kelas</th>
        <th class="px-4 py-3 text-right rounded-r-xl">Aksi</th>
      </tr>
    </thead>
    <tbody id="cbtSiswaTbody" class="divide-y divide-slate-100">
      <?php if (count($filteredSiswa) === 0): ?>
        <tr><td colspan="6" class="px-4 py-10 text-center text-sm text-slate-500">Tidak ada peserta yang sesuai dengan pencarian.</td></tr>
      <?php else: ?>
        <?php foreach ($filteredSiswa as $sw):
          $urut = (int)($sw['Urut'] ?? 0);
          $nomer = (string)($sw['XNomerUjian'] ?? '');
          $nik = (string)($sw['XNIK'] ?? '');
          $nama = (string)($sw['XNamaSiswa'] ?? '');
          $jk = (string)($sw['XJenisKelamin'] ?? '');
          $kls = (string)($sw['XKodeKelas'] ?? '');
          $searchText = strtolower($nama . ' ' . $nomer . ' ' . $kls);
        ?>
          <tr class="hover:bg-slate-50/70 transition-colors" data-siswa-row="<?= e($searchText) ?>">
            <td class="px-4 py-3 font-mono text-xs font-semibold text-indigo-700 tabular-nums"><?= e($nomer) ?></td>
            <td class="px-4 py-3 font-mono text-xs text-slate-600 tabular-nums"><?= e($nik) ?></td>
            <td class="px-4 py-3 font-medium text-slate-900"><?= e($nama) ?></td>
            <td class="px-4 py-3 text-slate-600"><?= e($jk) ?></td>
            <td class="px-4 py-3 text-slate-700"><?= e($kls) ?></td>
            <td class="px-4 py-3 text-right">
              <button type="button" data-del-siswa="<?= $urut ?>" data-siswa-label="<?= e($nama . ' (' . $nomer . ' · ' . $kls . ')') ?>" class="p-1.5 text-slate-400 hover:text-rose-600 hover:bg-rose-50 rounded-lg transition-colors cursor-pointer" title="Hapus peserta" aria-label="Hapus peserta">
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

  const allSiswa = <?= json_encode(array_values($allSiswa), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
  const kelasList = <?= json_encode(array_values($kelasList), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;

  document.querySelectorAll('[data-del-siswa]').forEach(function (btn) {
    btn.onclick = function () {
      const urut = Number(btn.getAttribute('data-del-siswa'));
      const label = btn.getAttribute('data-siswa-label') || ('Peserta #' + urut);
      C.cbtShowConfirmModal({
        title: 'Hapus Peserta CBT',
        itemName: label,
        message: 'Apakah Anda yakin ingin menghapus data peserta ujian ini?',
        onConfirm: async function () {
          await C.cbtApi('delete_siswa', { method: 'POST', body: JSON.stringify({ Urut: urut }) });
          C.cbtReloadWithFlash('Peserta berhasil dihapus.');
        }
      });
    };
  });

  const searchEl = document.getElementById('cbtSiswaSearchInput');
  const cntEl = document.getElementById('cbtSiswaCount');
  if (searchEl) {
    searchEl.oninput = function () {
      const q = searchEl.value.trim().toLowerCase();
      let visibleCount = 0;
      document.querySelectorAll('[data-siswa-row]').forEach(function (tr) {
        const hay = tr.getAttribute('data-siswa-row') || '';
        const show = !q || hay.includes(q);
        tr.classList.toggle('hidden', !show);
        if (show) visibleCount++;
      });
      if (cntEl) {
        cntEl.innerHTML = 'Menampilkan <strong class="text-slate-800">' + visibleCount + '</strong> dari ' + allSiswa.length + ' peserta';
      }
    };
  }

  const genBtn = document.getElementById('cbtOpenGenNomerBtn');
  if (genBtn) {
    genBtn.onclick = function () {
      const kelasOptionsHtml =
        '<option value="ALL">Semua Kelas (' + allSiswa.length + ' peserta)</option>' +
        kelasList.map(function (k) {
          const cnt = allSiswa.filter(function (s) { return s.XKodeKelas === k.XKodeKelas; }).length;
          return '<option value="' + C.esc(k.XKodeKelas) + '">' + C.esc(k.XNamaKelas || k.XKodeKelas) + ' (' + cnt + ' peserta)</option>';
        }).join('');

      const modal = document.createElement('div');
      modal.className = 'fixed inset-0 z-[110] bg-slate-900/45 backdrop-blur-[2px] flex items-center justify-center p-4';
      modal.innerHTML =
        '<form id="cbtGenNomerForm" class="w-full max-w-lg bg-white rounded-2xl shadow-2xl border border-slate-200 overflow-hidden">' +
        '<div class="px-6 py-4 border-b border-slate-100 flex items-start justify-between gap-3">' +
        '<div><h3 class="text-base font-bold text-slate-900">Generate Nomor Ujian Peserta</h3>' +
        '<p class="text-xs text-slate-500 mt-0.5">Buat nomor ujian otomatis secara seragam untuk seluruh peserta atau per kelas.</p></div>' +
        '<button type="button" data-close class="p-1 text-slate-400 hover:text-slate-700 rounded-lg cursor-pointer"><i data-lucide="x" class="w-4 h-4"></i></button></div>' +
        '<div class="p-6 space-y-4">' +
        '<div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">' +
        '<div><label class="block text-xs font-semibold text-slate-600 mb-1.5">Kelas Sasaran</label>' +
        '<select name="targetKelas" class="w-full bg-slate-50 border border-slate-200 focus:border-indigo-500 rounded-xl px-3 py-2 text-sm text-slate-800 outline-none">' + kelasOptionsHtml + '</select></div>' +
        '<div><label class="block text-xs font-semibold text-slate-600 mb-1.5">Mode Penomoran</label>' +
        '<select name="mode" class="w-full bg-slate-50 border border-slate-200 focus:border-indigo-500 rounded-xl px-3 py-2 text-sm text-slate-800 outline-none">' +
        '<option value="global">Urut Global (Prefix + No. Urut)</option>' +
        '<option value="per_kelas">Per Kelas (Reset tiap kelas)</option></select></div>' +
        '<div><label class="block text-xs font-semibold text-slate-600 mb-1.5">Awalan / Prefix</label>' +
        '<input name="prefix" type="text" value="U-26-" placeholder="U-26-" class="w-full bg-slate-50 border border-slate-200 focus:border-indigo-500 rounded-xl px-3 py-2 text-sm font-mono uppercase outline-none"></div>' +
        '<div><label class="block text-xs font-semibold text-slate-600 mb-1.5">Urutan Peserta</label>' +
        '<select name="sortBy" class="w-full bg-slate-50 border border-slate-200 focus:border-indigo-500 rounded-xl px-3 py-2 text-sm text-slate-800 outline-none">' +
        '<option value="kelas_nama">Kelas lalu Nama</option>' +
        '<option value="nama">Nama Peserta (A-Z)</option>' +
        '<option value="nis">NIS</option></select></div>' +
        '<div><label class="block text-xs font-semibold text-slate-600 mb-1.5">Nomor Awal</label>' +
        '<input name="startNumber" type="number" min="1" max="99999" value="1" class="w-full bg-slate-50 border border-slate-200 focus:border-indigo-500 rounded-xl px-3 py-2 text-sm tabular-nums outline-none"></div>' +
        '<div><label class="block text-xs font-semibold text-slate-600 mb-1.5">Jumlah Digit Urut</label>' +
        '<select name="digits" class="w-full bg-slate-50 border border-slate-200 focus:border-indigo-500 rounded-xl px-3 py-2 text-sm text-slate-800 outline-none">' +
        '<option value="2">2 Digit (01, 02)</option>' +
        '<option value="3" selected>3 Digit (001, 002)</option>' +
        '<option value="4">4 Digit (0001, 0002)</option></select></div></div>' +
        '<div id="cbtGenNomerPreview" class="bg-slate-50 border border-slate-200/80 rounded-xl p-3.5 space-y-2"></div>' +
        '</div>' +
        '<div class="px-6 py-4 bg-slate-50 border-t border-slate-100 flex items-center justify-end gap-2.5">' +
        '<button type="button" data-close class="px-4 py-2 text-xs font-semibold text-slate-700 bg-white hover:bg-slate-100 border border-slate-300 rounded-xl cursor-pointer">Batal</button>' +
        '<button type="submit" id="cbtGenNomerSubmit" class="inline-flex items-center gap-1.5 px-4 py-2 text-xs font-semibold text-white bg-indigo-600 hover:bg-indigo-700 rounded-xl shadow-xs cursor-pointer disabled:opacity-50">' +
        '<i data-lucide="wand-2" class="w-3.5 h-3.5"></i><span>Generate Sekarang</span></button></div></form>';
      document.body.appendChild(modal);
      C.refreshIcons();

      const formEl = modal.querySelector('#cbtGenNomerForm');
      const previewEl = modal.querySelector('#cbtGenNomerPreview');
      const submitBtn = modal.querySelector('#cbtGenNomerSubmit');
      let isBusy = false;

      function compactCls(raw) {
        return String(raw || 'UMUM')
          .toUpperCase()
          .replace(/\b(MERDEKA|KELAS|KLS|REGULER|UNGGULAN)\b/g, '')
          .replace(/[^A-Z0-9]/g, '') || 'UMUM';
      }

      function updateGenPreview() {
        const fd = new FormData(formEl);
        const targetKelas = String(fd.get('targetKelas') || 'ALL');
        const mode = fd.get('mode') === 'per_kelas' ? 'per_kelas' : 'global';
        const prefix = String(fd.get('prefix') || '').trim().toUpperCase();
        const sortBy = String(fd.get('sortBy') || 'kelas_nama');
        const startNumber = Math.max(1, Number(fd.get('startNumber')) || 1);
        const digits = Math.max(2, Math.min(6, Number(fd.get('digits')) || 3));

        const targetList = allSiswa
          .filter(function (s) {
            return targetKelas === 'ALL' || String(s.XKodeKelas || '').trim().toUpperCase() === targetKelas.toUpperCase();
          })
          .slice()
          .sort(function (a, b) {
            if (sortBy === 'nama') return String(a.XNamaSiswa || '').localeCompare(String(b.XNamaSiswa || ''), 'id', { numeric: true });
            if (sortBy === 'nis') return String(a.XNIK || '').localeCompare(String(b.XNIK || ''), 'id', { numeric: true });
            const ck = String(a.XKodeKelas || '').localeCompare(String(b.XKodeKelas || ''), 'id', { numeric: true });
            return ck !== 0 ? ck : String(a.XNamaSiswa || '').localeCompare(String(b.XNamaSiswa || ''), 'id', { numeric: true });
          });

        const clsCounters = new Map();
        let gSeq = startNumber;
        const rowsHtml = targetList.slice(0, 3).map(function (stu) {
          let code = '';
          if (mode === 'per_kelas') {
            const kKey = String(stu.XKodeKelas || 'UMUM').trim().toUpperCase();
            const seq = clsCounters.has(kKey) ? clsCounters.get(kKey) : startNumber;
            code = prefix + compactCls(stu.XKodeKelas || 'UMUM') + '-' + String(seq).padStart(digits, '0');
            clsCounters.set(kKey, seq + 1);
          } else {
            code = prefix + String(gSeq).padStart(digits, '0');
            gSeq++;
          }
          return '<div class="flex items-center justify-between gap-2 text-xs">' +
            '<span class="text-slate-700 truncate">' + C.esc(stu.XNamaSiswa) + ' <span class="text-slate-400">(' + C.esc(stu.XKodeKelas) + ')</span></span>' +
            '<span class="font-mono font-semibold text-indigo-700 bg-indigo-50 px-2 py-0.5 rounded-md shrink-0 tabular-nums">' + C.esc(code) + '</span>' +
            '</div>';
        }).join('');

        previewEl.innerHTML =
          '<div class="flex items-center justify-between text-xs">' +
          '<span class="font-semibold text-slate-700">Pratinjau Nomor Ujian</span>' +
          '<span class="text-indigo-700 font-semibold tabular-nums">' + targetList.length + ' peserta akan diperbarui</span></div>' +
          (rowsHtml ? '<div class="space-y-1.5">' + rowsHtml + '</div>' : '<p class="text-xs text-slate-400">Tidak ada peserta pada kelas sasaran ini.</p>');
        if (submitBtn && !isBusy) submitBtn.disabled = targetList.length === 0;
      }

      formEl.oninput = updateGenPreview;
      formEl.onchange = updateGenPreview;
      updateGenPreview();

      modal.querySelectorAll('[data-close]').forEach(function (b) {
        b.onclick = function () { if (!isBusy) modal.remove(); };
      });
      modal.onclick = function (ev) { if (ev.target === modal && !isBusy) modal.remove(); };

      formEl.onsubmit = async function (ev) {
        ev.preventDefault();
        if (isBusy) return;
        isBusy = true;
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<i data-lucide="loader-2" class="w-3.5 h-3.5 animate-spin"></i><span>Memproses...</span>';
        C.refreshIcons();
        try {
          const fd = new FormData(formEl);
          const payload = {
            targetKelas: String(fd.get('targetKelas') || 'ALL'),
            mode: fd.get('mode') === 'per_kelas' ? 'per_kelas' : 'global',
            prefix: String(fd.get('prefix') || '').trim().toUpperCase(),
            sortBy: String(fd.get('sortBy') || 'kelas_nama'),
            startNumber: Math.max(1, Number(fd.get('startNumber')) || 1),
            digits: Math.max(2, Math.min(6, Number(fd.get('digits')) || 3))
          };
          const res = await C.cbtApi('generate_nomer_siswa', { method: 'POST', body: JSON.stringify(payload) });
          modal.remove();
          C.cbtReloadWithFlash('Nomor ujian berhasil dibuat untuk ' + ((res && res.updatedCount) || 0) + ' peserta.');
        } catch (err) {
          isBusy = false;
          submitBtn.disabled = false;
          submitBtn.innerHTML = '<i data-lucide="wand-2" class="w-3.5 h-3.5"></i><span>Generate Sekarang</span>';
          C.refreshIcons();
          C.cbtFlash((err && err.message) ? err.message : 'Gagal membuat nomor ujian.', 'error');
        }
      };
    };
  }
})();
</script>
