<?php
declare(strict_types=1);

$kelasList = $cbtAdminData['kelas'] ?? [];
$ujianList = $cbtAdminData['ujian'] ?? [];
$mapelList = $cbtAdminData['mapel'] ?? [];
$siswaList = $cbtAdminData['siswa'] ?? [];

$filterCtx = cbtBuildFilterContext($kelasList, $_GET['tingkat'] ?? null, $_GET['kelas'] ?? null);
$activeKelas = (string)$filterCtx['activeKelas'];
$selectedKelasLabel = (string)$filterCtx['selectedKelasLabel'];

$reqUjianUrut = isset($_GET['ujian']) ? (int)$_GET['ujian'] : 0;
$uj = $ujianList[0] ?? [];
if ($reqUjianUrut > 0) {
    foreach ($ujianList as $candUj) {
        if ((int)($candUj['Urut'] ?? 0) === $reqUjianUrut) {
            $uj = $candUj;
            break;
        }
    }
}
$activeUjianUrut = (int)($uj['Urut'] ?? 0);

$mapelName = (string)($uj['XKodeMapel'] ?? '-');
foreach ($mapelList as $m) {
    if ((string)($m['XKodeMapel'] ?? '') === (string)($uj['XKodeMapel'] ?? '')) {
        $mapelName = trim((string)($m['XNamaMapel'] ?? '')) ?: $mapelName;
        break;
    }
}

$stuCount = $activeKelas !== ''
    ? count(array_filter($siswaList, static fn(array $s): bool => (string)($s['XKodeKelas'] ?? '') === $activeKelas))
    : 0;

$school = is_array($cbtAdminData['school'] ?? null) ? $cbtAdminData['school'] : [];
$proktorName = (string)($school['XAdmin'] ?? '');
$proktorNip = (string)($school['XNIPAdmin'] ?? '');
$pengawasName = (string)($uj['XPengawas'] ?? ($school['XPengawas'] ?? ''));
$pengawasNip = (string)($uj['XNIPPengawas'] ?? ($school['XNIPPengawas'] ?? ''));

$ctx = $cbtKopCtx;
$jamMulai = substr((string)($uj['XJamUjian'] ?? ''), 0, 5);
$jamBatas = substr((string)($uj['XBatasMasuk'] ?? ''), 0, 5);
$jamRange = ($jamMulai !== '' ? $jamMulai : '-') . ($jamBatas !== '' ? ' - ' . $jamBatas : '');
$tglMulai = (string)($uj['XTglUjian'] ?? '-');
$tglSelesai = (string)($uj['XTglSelesai'] ?? '');
?>
<div class="mb-4 pb-4 border-b border-slate-100 flex flex-wrap items-center justify-between gap-3 no-print">
  <div class="flex flex-wrap items-center gap-3">
    <?= cbtRenderTingkatKelasControls($filterCtx, 'Tingkat Kelas') ?>
    <div class="flex items-center gap-2">
      <label for="cbtBeritaUjianSelect" class="text-xs font-semibold text-slate-600">Jadwal Ujian</label>
      <select id="cbtBeritaUjianSelect" class="bg-slate-50 border border-slate-200 focus:border-indigo-500 rounded-xl px-3 py-2 text-sm text-slate-800 outline-none">
        <?php if (count($ujianList) === 0): ?>
          <option value="">Belum ada jadwal</option>
        <?php else: ?>
          <?php foreach ($ujianList as $u):
            $uUrut = (int)($u['Urut'] ?? 0);
          ?>
            <option value="<?= $uUrut ?>"<?= $uUrut === $activeUjianUrut ? ' selected' : '' ?>>
              <?= e((string)($u['XKodeUjian'] ?? '') . ' - ' . (string)($u['XKodeSoal'] ?? '') . ' (' . (string)($u['XTokenUjian'] ?? '') . ')') ?>
            </option>
          <?php endforeach; ?>
        <?php endif; ?>
      </select>
    </div>
  </div>
  <div class="flex flex-wrap items-center gap-2">
    <button type="button" id="cbtTogglePetugas" class="px-3.5 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold rounded-xl transition-colors cursor-pointer">
      Setingan Proktor &amp; Pengawas
    </button>
    <button type="button" onclick="window.print()" class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold rounded-xl transition-colors cursor-pointer">
      Cetak Berita Acara
    </button>
  </div>
</div>

<form id="cbtPetugasForm" class="hidden no-print mb-5 bg-slate-50/80 border border-slate-200/80 rounded-2xl p-5 space-y-4">
  <div class="flex flex-wrap items-center justify-between gap-2">
    <div>
      <h4 class="text-sm font-bold text-slate-900">Setingan Mandiri Proktor &amp; Pengawas Ruang</h4>
      <p class="text-xs text-slate-500 mt-0.5">Data disimpan mandiri untuk dokumen Berita Acara Ujian dan langsung tampil pada pratinjau.</p>
    </div>
    <button type="submit" id="cbtSavePetugasBtn" class="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold rounded-xl transition-colors cursor-pointer">
      Simpan Setingan
    </button>
  </div>
  <div class="grid md:grid-cols-3 gap-4">
    <div class="bg-white rounded-xl p-4 border border-slate-200/70 space-y-3">
      <div class="text-xs font-bold text-indigo-700 uppercase tracking-wide">Data Proktor</div>
      <div>
        <label class="block text-xs font-medium text-slate-600 mb-1">Nama Proktor</label>
        <input id="cbtProktorName" type="text" value="<?= e($proktorName) ?>" placeholder="Masukkan nama proktor" class="w-full bg-slate-50 focus:bg-white border border-slate-200 focus:border-indigo-500 rounded-xl px-3 py-2 text-sm outline-none">
      </div>
      <div>
        <label class="block text-xs font-medium text-slate-600 mb-1">NIP Proktor</label>
        <input id="cbtProktorNip" type="text" value="<?= e($proktorNip) ?>" placeholder="Masukkan NIP proktor (atau -)" class="w-full bg-slate-50 focus:bg-white border border-slate-200 focus:border-indigo-500 rounded-xl px-3 py-2 text-sm tabular-nums outline-none">
      </div>
    </div>
    <div class="bg-white rounded-xl p-4 border border-slate-200/70 space-y-3">
      <div class="text-xs font-bold text-indigo-700 uppercase tracking-wide">Data Pengawas Ruang</div>
      <div>
        <label class="block text-xs font-medium text-slate-600 mb-1">Nama Pengawas Ruang</label>
        <input id="cbtPengawasName" type="text" value="<?= e($pengawasName) ?>" placeholder="Masukkan nama pengawas ruang" class="w-full bg-slate-50 focus:bg-white border border-slate-200 focus:border-indigo-500 rounded-xl px-3 py-2 text-sm outline-none">
      </div>
      <div>
        <label class="block text-xs font-medium text-slate-600 mb-1">NIP Pengawas Ruang</label>
        <input id="cbtPengawasNip" type="text" value="<?= e($pengawasNip) ?>" placeholder="Masukkan NIP pengawas (atau -)" class="w-full bg-slate-50 focus:bg-white border border-slate-200 focus:border-indigo-500 rounded-xl px-3 py-2 text-sm tabular-nums outline-none">
      </div>
    </div>
    <div class="bg-slate-100/80 rounded-xl p-4 border border-slate-200/80 space-y-3">
      <div class="flex items-center justify-between gap-2">
        <span class="text-xs font-bold text-slate-600 uppercase tracking-wide">Kepala Sekolah</span>
        <span class="text-[11px] font-semibold text-amber-700">Terkunci</span>
      </div>
      <div>
        <label class="block text-xs font-medium text-slate-500 mb-1">Nama Kepala Sekolah</label>
        <input type="text" value="<?= e((string)($ctx['principalName'] ?? '-')) ?>" readonly disabled class="w-full bg-white/70 border border-slate-200 rounded-xl px-3 py-2 text-sm text-slate-600 cursor-not-allowed">
      </div>
      <div>
        <label class="block text-xs font-medium text-slate-500 mb-1">NIP Kepala Sekolah</label>
        <input type="text" value="<?= e((string)($ctx['principalNip'] ?? '-')) ?>" readonly disabled class="w-full bg-white/70 border border-slate-200 rounded-xl px-3 py-2 text-sm text-slate-600 tabular-nums cursor-not-allowed">
      </div>
      <p class="text-[11px] text-slate-500 leading-snug">Terkunci otomatis mengikuti data aplikasi saat ini (Cetak Rapor STS).</p>
    </div>
  </div>
  <div id="cbtPetugasMsg" class="text-xs font-semibold"></div>
</form>

<div class="max-w-4xl mx-auto space-y-6">
  <?= cbtRenderFullKop($ctx) ?>
  <div class="text-center">
    <h3 class="font-bold text-base text-slate-900 uppercase">Berita Acara Pelaksanaan Ujian CBT</h3>
    <p class="text-xs text-slate-600 mt-1 tabular-nums">Tahun Pelajaran <?= e((string)($ctx['academicYear'] ?? '2026/2027')) ?></p>
  </div>

  <p class="text-sm text-slate-700 leading-relaxed">
    Pada hari ini tanggal <strong><?= e($tglMulai) ?></strong><?php if ($tglSelesai !== '' && $tglSelesai !== $tglMulai): ?> s/d <strong><?= e($tglSelesai) ?></strong><?php endif; ?>, bertempat di <strong><?= e((string)($ctx['schoolName'] ?? '')) ?></strong> (<?= e((string)($ctx['schoolCity'] ?? 'Tulungagung')) ?>), telah diselenggarakan Ujian Berbasis Komputer (CBT) untuk mata pelajaran <strong><?= e($mapelName) ?></strong> kelas <strong><?= e($selectedKelasLabel) ?></strong> (Kode Soal: <span class="font-mono"><?= e((string)($uj['XKodeSoal'] ?? '-')) ?></span>) pada pukul <strong><?= e($jamRange) ?></strong> dengan alokasi waktu <strong><?= e((string)($uj['XLamaUjian'] ?? '-')) ?></strong>.
  </p>

  <dl class="divide-y divide-slate-100 bg-slate-50/70 rounded-2xl px-5 py-2 text-sm">
    <div class="py-3 grid sm:grid-cols-3 gap-2">
      <dt class="text-slate-500 font-medium">Nama Sekolah</dt>
      <dd class="sm:col-span-2 font-semibold text-slate-900"><?= e((string)($ctx['schoolName'] ?? '')) ?></dd>
    </div>
    <div class="py-3 grid sm:grid-cols-3 gap-2">
      <dt class="text-slate-500 font-medium">Alamat Sekolah</dt>
      <dd class="sm:col-span-2 text-slate-800"><?= e((string)($ctx['schoolAddress'] ?? '') ?: '-') ?></dd>
    </div>
    <div class="py-3 grid sm:grid-cols-3 gap-2">
      <dt class="text-slate-500 font-medium">NPSN / NSS</dt>
      <dd class="sm:col-span-2 text-slate-800 tabular-nums"><?= e((string)($ctx['npsnLabel'] ?? '-')) ?></dd>
    </div>
    <div class="py-3 grid sm:grid-cols-3 gap-2">
      <dt class="text-slate-500 font-medium">Token Ujian</dt>
      <dd class="sm:col-span-2 font-mono font-bold text-amber-800 tracking-widest"><?= e((string)($uj['XTokenUjian'] ?? '-')) ?></dd>
    </div>
    <div class="py-3 grid sm:grid-cols-3 gap-2">
      <dt class="text-slate-500 font-medium">Sesi / Kelas</dt>
      <dd class="sm:col-span-2 text-slate-800 tabular-nums">Sesi <?= e((string)($uj['XSesi'] ?? 1)) ?> &middot; <?= e($selectedKelasLabel) ?></dd>
    </div>
    <div class="py-3 grid sm:grid-cols-3 gap-2">
      <dt class="text-slate-500 font-medium">Peserta Terdaftar</dt>
      <dd class="sm:col-span-2 text-slate-800 tabular-nums"><?= $stuCount ?> peserta</dd>
    </div>
  </dl>

  <div>
    <label for="cbtCatatanBerita" class="block text-xs font-semibold text-slate-600 mb-2">Catatan Selama Pelaksanaan Ujian</label>
    <textarea id="cbtCatatanBerita" rows="3" class="w-full bg-slate-50/70 focus:bg-white border border-slate-200 focus:border-indigo-500 rounded-xl p-3 text-sm text-slate-800 outline-none">Pelaksanaan ujian berjalan tertib, aman, dan lancar.</textarea>
  </div>

  <div class="pt-6 space-y-8 text-center text-xs text-slate-600">
    <div class="grid grid-cols-2 gap-8">
      <div>
        <div>Proktor</div>
        <div class="h-14"></div>
        <div id="cbtPreviewProktorName" class="font-semibold text-slate-900 underline"><?= e(trim($proktorName) !== '' ? trim($proktorName) : '( ................................ )') ?></div>
        <div id="cbtPreviewProktorNip" class="tabular-nums">NIP. <?= e(trim($proktorNip) !== '' ? trim($proktorNip) : '-') ?></div>
      </div>
      <div>
        <div>Pengawas Ruang</div>
        <div class="h-14"></div>
        <div id="cbtPreviewPengawasName" class="font-semibold text-slate-900 underline"><?= e(trim($pengawasName) !== '' ? trim($pengawasName) : '( ................................ )') ?></div>
        <div id="cbtPreviewPengawasNip" class="tabular-nums">NIP. <?= e(trim($pengawasNip) !== '' ? trim($pengawasNip) : '-') ?></div>
      </div>
    </div>
    <div class="flex justify-center">
      <div class="min-w-[220px]">
        <div>Mengetahui,</div>
        <div>Kepala Sekolah</div>
        <div class="h-14"></div>
        <div class="font-semibold text-slate-900 underline"><?= e((string)($ctx['principalName'] ?? '-')) ?></div>
        <div class="tabular-nums">NIP. <?= e((string)($ctx['principalNip'] ?? '-')) ?></div>
      </div>
    </div>
  </div>
</div>

<script>
(function () {
  const C = window.CBT_APP;
  const activeUjianUrut = <?= json_encode($activeUjianUrut > 0 ? $activeUjianUrut : null) ?>;
  C.bindTingkatKelasNav();

  const beritaUjSel = document.getElementById('cbtBeritaUjianSelect');
  if (beritaUjSel) {
    beritaUjSel.onchange = function () {
      const url = new URL(window.location.href);
      if (beritaUjSel.value) url.searchParams.set('ujian', beritaUjSel.value);
      else url.searchParams.delete('ujian');
      window.location.href = url.toString();
    };
  }

  const catEl = document.getElementById('cbtCatatanBerita');
  const noteKey = 'sksd_cbt_berita_catatan_' + String(activeUjianUrut || 'default');
  if (catEl) {
    try {
      const savedNote = sessionStorage.getItem(noteKey);
      if (savedNote !== null) catEl.value = savedNote;
    } catch (_) {}
    catEl.oninput = function () {
      try { sessionStorage.setItem(noteKey, catEl.value); } catch (_) {}
    };
  }

  const form = document.getElementById('cbtPetugasForm');
  const toggleBtn = document.getElementById('cbtTogglePetugas');
  const pNameEl = document.getElementById('cbtProktorName');
  const pNipEl = document.getElementById('cbtProktorNip');
  const gNameEl = document.getElementById('cbtPengawasName');
  const gNipEl = document.getElementById('cbtPengawasNip');
  const msgEl = document.getElementById('cbtPetugasMsg');

  function syncPreview() {
    const pvP = document.getElementById('cbtPreviewProktorName');
    const pvPN = document.getElementById('cbtPreviewProktorNip');
    const pvG = document.getElementById('cbtPreviewPengawasName');
    const pvGN = document.getElementById('cbtPreviewPengawasNip');
    if (pvP && pNameEl) pvP.textContent = (pNameEl.value || '').trim() || '( ................................ )';
    if (pvPN && pNipEl) pvPN.textContent = 'NIP. ' + ((pNipEl.value || '').trim() || '-');
    if (pvG && gNameEl) pvG.textContent = (gNameEl.value || '').trim() || '( ................................ )';
    if (pvGN && gNipEl) pvGN.textContent = 'NIP. ' + ((gNipEl.value || '').trim() || '-');
    if (msgEl) msgEl.textContent = '';
  }
  [pNameEl, pNipEl, gNameEl, gNipEl].forEach(function (el) {
    if (el) el.oninput = syncPreview;
  });

  if (toggleBtn && form) {
    toggleBtn.onclick = function () {
      const hidden = form.classList.toggle('hidden');
      toggleBtn.textContent = hidden ? 'Setingan Proktor & Pengawas' : 'Tutup Setingan Petugas';
    };
  }

  if (form) {
    form.onsubmit = async function (e) {
      e.preventDefault();
      const saveBtn = document.getElementById('cbtSavePetugasBtn');
      if (saveBtn) { saveBtn.disabled = true; saveBtn.textContent = 'Menyimpan...'; }
      try {
        await C.cbtApi('save_berita_acara_petugas', {
          method: 'POST',
          body: JSON.stringify({
            proktorName: pNameEl ? pNameEl.value.trim() : '',
            proktorNip: pNipEl ? pNipEl.value.trim() : '',
            pengawasName: gNameEl ? gNameEl.value.trim() : '',
            pengawasNip: gNipEl ? gNipEl.value.trim() : '',
            ujianUrut: activeUjianUrut
          })
        });
        if (msgEl) {
          msgEl.className = 'text-xs font-semibold text-emerald-700';
          msgEl.textContent = 'Data Proktor & Pengawas Ruang berhasil disimpan.';
        }
        C.cbtFlash('Data Proktor & Pengawas Ruang berhasil disimpan.');
      } catch (err) {
        const msg = (err && err.message) ? err.message : 'Gagal menyimpan setingan.';
        if (msgEl) {
          msgEl.className = 'text-xs font-semibold text-rose-600';
          msgEl.textContent = msg;
        }
        C.cbtFlash(msg, 'error');
      } finally {
        if (saveBtn) { saveBtn.disabled = false; saveBtn.textContent = 'Simpan Setingan'; }
      }
    };
  }
})();
</script>
