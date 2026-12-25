<?php
declare(strict_types=1);

/**
 * Modul: Jenis Ujian CBT 2 (Sinkron dengan CbtSetupViews.tsx)
 * File: views/cbt2/cbtjenis.php
 */

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $cbt2IsAdmin) {
    $action = (string)($_POST['cbt2_action'] ?? '');
    if ($action === 'save_jenis') {
        $idEdit = (int)($_POST['id_jenis'] ?? 0);
        $nama = trim((string)($_POST['nama_jenis'] ?? ''));
        $kode = strtoupper(trim((string)($_POST['kode_jenis'] ?? '')));
        if ($nama !== '' && $kode !== '') {
            $rows = is_array($cbt2Db['cbt_jenis'] ?? null) ? $cbt2Db['cbt_jenis'] : [];
            if ($idEdit > 0) {
                foreach ($rows as &$r) {
                    if ((int)($r['id_jenis'] ?? 0) === $idEdit) {
                        $r['nama_jenis'] = $nama;
                        $r['kode_jenis'] = $kode;
                        break;
                    }
                }
                unset($r);
                $cbt2FlashMsg = 'Jenis ujian berhasil diperbarui.';
            } else {
                $rows[] = [
                    'id_jenis' => cbt2NextId($rows, 'id_jenis'),
                    'nama_jenis' => $nama,
                    'kode_jenis' => $kode,
                ];
                $cbt2FlashMsg = 'Jenis ujian berhasil ditambahkan.';
            }
            $cbt2Db['cbt_jenis'] = $rows;
            cbt2SaveDb($cbt2Db);
        }
    } elseif ($action === 'delete_jenis') {
        $id = (int)($_POST['id_jenis'] ?? 0);
        $removed = array_values(array_filter(
            $cbt2Db['cbt_jenis'] ?? [],
            static fn(array $r): bool => (int)($r['id_jenis'] ?? 0) === $id
        ));
        if (count($removed) > 0 && function_exists('cbt2ArchiveDeleted')) {
            cbt2ArchiveDeleted(
                'CBT 2 - Jenis Ujian',
                (string)($removed[0]['nama_jenis'] ?? ($removed[0]['kode_jenis'] ?? ('Jenis #' . $id))),
                'Kode: ' . (string)($removed[0]['kode_jenis'] ?? '-'),
                ['cbt_jenis' => $removed],
                (string)($cbt2Role ?? 'admin')
            );
        }
        $cbt2Db['cbt_jenis'] = array_values(array_filter(
            $cbt2Db['cbt_jenis'] ?? [],
            static fn(array $r): bool => (int)($r['id_jenis'] ?? 0) !== $id
        ));
        cbt2SaveDb($cbt2Db);
        $cbt2FlashMsg = 'Jenis ujian dipindahkan ke Arsip Data Terhapus.';
    }
}

$jenisList = array_values($cbt2Db['cbt_jenis'] ?? []);
$totalJenis = count($jenisList);
$jadwalList = array_values($cbt2Db['cbt_jadwal'] ?? []);
$accentBars = [
    'from-violet-500 to-indigo-500',
    'from-cyan-500 to-blue-500',
    'from-emerald-500 to-teal-500',
    'from-amber-500 to-orange-500',
];
$heroRight = '<div class="rounded-xl bg-white/15 border border-white/25 px-3.5 py-2 text-center min-w-[84px]">'
    . '<div class="text-lg font-extrabold tabular-nums">' . $totalJenis . '</div>'
    . '<div class="text-[11px] text-violet-100">Kategori</div>'
    . '</div>';
?>
<div class="space-y-3">
  <?= cbt2RenderHero(
      'Jenis Ujian CBT 2',
      'Kelola kategori ujian seperti PTS, PAS, PAT, Try Out, atau Ujian Sekolah.',
      'Data Ujian · Jenis Penilaian',
      'from-violet-600 via-purple-600 to-indigo-600',
      $heroRight,
      'layers'
  ) ?>
  <?= cbt2RenderFlash($cbt2FlashMsg, $cbt2FlashType) ?>

  <section class="bg-white border border-violet-200/80 rounded-xl overflow-hidden shadow-xs cbt2-fade-up">
    <div class="h-1 w-full bg-gradient-to-r from-violet-500 via-purple-500 to-indigo-500"></div>
    <div class="p-3 sm:p-3.5 space-y-3">
      <?php if ($cbt2IsAdmin): ?>
        <form method="post" id="cbt2JenisForm" class="flex flex-wrap items-center gap-2 p-3 bg-gradient-to-r from-violet-50/70 via-indigo-50/40 to-white border border-violet-200/70 rounded-xl">
          <input type="hidden" name="cbt2_action" value="save_jenis">
          <input type="hidden" name="id_jenis" id="cbt2JenisId" value="">
          <input type="text" name="nama_jenis" id="cbt2JenisNama" required placeholder="Nama Jenis (mis. Penilaian Tengah Semester)" class="flex-1 min-w-[200px] px-3 py-1.5 text-xs bg-white border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-violet-500">
          <input type="text" name="kode_jenis" id="cbt2JenisKode" required placeholder="Kode (PTS)" oninput="this.value=this.value.toUpperCase()" class="w-32 px-3 py-1.5 text-xs font-mono uppercase bg-white border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-violet-500">
          <button type="button" id="cbt2JenisCancel" onclick="cbt2ResetJenisForm()" class="hidden px-3 py-1.5 text-xs font-medium text-slate-600 bg-white border border-slate-200 hover:bg-slate-50 rounded-lg cursor-pointer">
            Batal
          </button>
          <button type="submit" class="px-3.5 py-1.5 bg-gradient-to-r from-violet-600 to-indigo-600 hover:from-violet-700 hover:to-indigo-700 text-white text-xs font-semibold rounded-lg inline-flex items-center gap-1.5 cursor-pointer shadow-xs">
            <i data-lucide="plus" class="w-3.5 h-3.5"></i>
            <span id="cbt2JenisSubmitTxt">Simpan Jenis</span>
          </button>
        </form>
      <?php endif; ?>

      <?php if ($totalJenis === 0): ?>
        <?= cbt2RenderEmptyState('Belum ada jenis ujian', 'Tambahkan kategori ujian baru melalui formulir di atas.', 'layers') ?>
      <?php else: ?>
        <div class="overflow-x-auto">
          <table class="w-full text-xs">
            <thead>
              <tr class="border-b border-slate-200 text-slate-500 text-left">
                <th class="py-2 pr-3 font-semibold">Kode</th>
                <th class="py-2 pr-3 font-semibold">Nama Jenis Ujian</th>
                <th class="py-2 pr-3 font-semibold text-center">Jadwal Terkait</th>
                <th class="py-2 font-semibold text-right">Aksi</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
              <?php foreach ($jenisList as $idx => $j):
                $idJ = (int)($j['id_jenis'] ?? 0);
                $kodeJ = (string)($j['kode_jenis'] ?? '-');
                $namaJ = (string)($j['nama_jenis'] ?? '-');
                $countJadwal = count(array_filter($jadwalList, static fn(array $jd): bool => (int)($jd['id_jenis'] ?? 0) === $idJ));
                $bar = $accentBars[$idx % count($accentBars)];
              ?>
                <tr class="hover:bg-violet-50/30 transition-colors">
                  <td class="py-2 pr-3">
                    <span class="inline-block px-2 py-0.5 rounded-md bg-gradient-to-r <?= e($bar) ?> text-white font-mono font-bold text-[11px]">
                      <?= e($kodeJ) ?>
                    </span>
                  </td>
                  <td class="py-2 pr-3 font-semibold text-slate-900"><?= e($namaJ) ?></td>
                  <td class="py-2 pr-3 text-center font-mono text-slate-600 tabular-nums"><?= $countJadwal ?></td>
                  <td class="py-2 text-right">
                    <?php if ($cbt2IsAdmin): ?>
                      <div class="inline-flex items-center gap-1">
                        <button type="button" onclick="cbt2EditJenis(<?= $idJ ?>, <?= e(json_encode($namaJ)) ?>, <?= e(json_encode($kodeJ)) ?>)" class="p-1.5 text-slate-500 hover:text-indigo-700 hover:bg-indigo-50 rounded-lg cursor-pointer" title="Edit jenis">
                          <i data-lucide="edit-2" class="w-3.5 h-3.5"></i>
                        </button>
                        <button type="button" id="cbt2JenisDelBtn-<?= $idJ ?>" onclick="cbt2ToggleJenisDel(<?= $idJ ?>, true)" class="p-1.5 text-slate-500 hover:text-rose-600 hover:bg-rose-50 rounded-lg cursor-pointer" title="Hapus jenis">
                          <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                        </button>
                        <div id="cbt2JenisDelBox-<?= $idJ ?>" class="hidden items-center gap-1">
                          <form method="post" class="inline">
                            <input type="hidden" name="cbt2_action" value="delete_jenis">
                            <input type="hidden" name="id_jenis" value="<?= $idJ ?>">
                            <button type="submit" class="px-2 py-1 text-[11px] font-semibold bg-rose-600 text-white rounded-md cursor-pointer">Hapus</button>
                          </form>
                          <button type="button" onclick="cbt2ToggleJenisDel(<?= $idJ ?>, false)" class="p-1 text-slate-500 hover:bg-slate-100 rounded-md cursor-pointer">
                            <i data-lucide="x" class="w-3.5 h-3.5"></i>
                          </button>
                        </div>
                      </div>
                    <?php endif; ?>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>
  </section>
</div>
<script>
  function cbt2EditJenis(id, nama, kode) {
    document.getElementById('cbt2JenisId').value = String(id);
    document.getElementById('cbt2JenisNama').value = nama;
    document.getElementById('cbt2JenisKode').value = kode;
    document.getElementById('cbt2JenisSubmitTxt').textContent = 'Perbarui';
    document.getElementById('cbt2JenisCancel').classList.remove('hidden');
    document.getElementById('cbt2JenisNama').focus();
  }
  function cbt2ResetJenisForm() {
    document.getElementById('cbt2JenisId').value = '';
    document.getElementById('cbt2JenisNama').value = '';
    document.getElementById('cbt2JenisKode').value = '';
    document.getElementById('cbt2JenisSubmitTxt').textContent = 'Simpan Jenis';
    document.getElementById('cbt2JenisCancel').classList.add('hidden');
  }
  function cbt2ToggleJenisDel(id, open) {
    var btn = document.getElementById('cbt2JenisDelBtn-' + id);
    var box = document.getElementById('cbt2JenisDelBox-' + id);
    if (btn) btn.classList.toggle('hidden', open);
    if (box) {
      box.classList.toggle('hidden', !open);
      box.classList.toggle('inline-flex', open);
    }
  }
</script>
