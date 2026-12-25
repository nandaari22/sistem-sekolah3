<?php
declare(strict_types=1);

$filesList = $cbtAdminData['files'] ?? [];
$normalizeFolder = static function (string $raw): string {
    $f = strtolower(trim($raw));
    if ($f === 'audio') return 'audio';
    if ($f === 'video') return 'video';
    return 'pictures';
};

$totalFiles = count($filesList);
$countPictures = 0;
$countAudio = 0;
$countVideo = 0;
foreach ($filesList as $fItem) {
    $nf = $normalizeFolder((string)($fItem['XFolder'] ?? 'pictures'));
    if ($nf === 'audio') $countAudio++;
    elseif ($nf === 'video') $countVideo++;
    else $countPictures++;
}

$pctOf = static function (int $count) use ($totalFiles): int {
    if ($totalFiles <= 0) return 12;
    return max($count > 0 ? 12 : 4, (int)round(($count / $totalFiles) * 100));
};

$isPreviewableImg = static function (string $raw): bool {
    $s = trim($raw);
    return (bool)preg_match('/^(data:image\/|blob:|https?:\/\/|\/|assets\/)/i', $s);
};
?>
<div class="space-y-5" id="cbtFileSoalRoot">
  <!-- Colorful Animated Hero Banner -->
  <div class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-fuchsia-600 via-violet-600 to-cyan-500 cbt-animated-gradient text-white p-5 md:p-6 shadow-md cbt-fade-up">
    <div aria-hidden="true" class="pointer-events-none absolute -top-14 -right-10 w-56 h-56 rounded-full bg-white/15 blur-2xl cbt-float-orb"></div>
    <div aria-hidden="true" class="pointer-events-none absolute -bottom-16 left-1/4 w-48 h-48 rounded-full bg-cyan-300/25 blur-2xl cbt-float-orb-reverse"></div>
    <div aria-hidden="true" class="pointer-events-none absolute inset-y-0 left-0 w-1/3 bg-gradient-to-r from-transparent via-white/10 to-transparent -skew-x-12 cbt-shimmer-sweep"></div>
    <div class="relative flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
      <div class="min-w-0 space-y-1">
        <h3 class="text-xl md:text-2xl font-extrabold tracking-tight font-display text-white">File Pendukung Soal</h3>
        <p class="text-xs md:text-sm text-fuchsia-50/95 tabular-nums flex flex-wrap items-center gap-x-2 gap-y-0.5">
          <span><?= $totalFiles ?> total file</span>
          <span aria-hidden="true">&middot;</span><span><?= $countPictures ?> gambar</span>
          <span aria-hidden="true">&middot;</span><span><?= $countAudio ?> audio</span>
          <span aria-hidden="true">&middot;</span><span><?= $countVideo ?> video</span>
        </p>
      </div>
      <div class="flex flex-wrap items-center gap-2.5 shrink-0">
        <button type="button" id="cbtFileOpenCreateBtn" class="inline-flex items-center justify-center gap-1.5 bg-white hover:bg-fuchsia-50 text-violet-700 text-xs font-bold px-4 py-2.5 rounded-xl shadow-sm transition-all duration-200 hover:-translate-y-0.5 whitespace-nowrap shrink-0 cursor-pointer">
          <i data-lucide="plus" class="w-4 h-4"></i>
          <span>Tambah File Baru</span>
        </button>
      </div>
    </div>
  </div>

  <!-- 4-Column Jewel-Toned Interactive Summary Strip -->
  <div class="grid grid-cols-2 xl:grid-cols-4 gap-3.5">
    <button type="button" data-file-filter="all" class="cbt-file-kpi group text-left bg-gradient-to-br from-violet-50 via-purple-50 to-indigo-100/80 border-violet-200/80 hover:border-violet-300 ring-2 ring-violet-500 border-violet-400 p-4 rounded-2xl border shadow-xs hover:shadow-md transition-all duration-200 hover:-translate-y-0.5 cursor-pointer cbt-fade-up cbt-stagger-1">
      <div class="flex items-center justify-between mb-2.5">
        <span class="w-9 h-9 rounded-xl bg-gradient-to-br from-violet-600 to-indigo-600 text-white shadow-sm flex items-center justify-center transition-transform duration-200 group-hover:scale-110 group-hover:-rotate-3"><i data-lucide="folder-open" class="w-4 h-4"></i></span>
        <span class="text-2xl font-extrabold font-display tabular-nums text-violet-950"><?= $totalFiles ?></span>
      </div>
      <div class="text-xs font-bold text-violet-900">Semua File</div>
      <div class="text-[11px] text-violet-700/85 mt-0.5">Total referensi aktif</div>
      <div class="mt-3 h-1.5 w-full rounded-full bg-violet-200/70 overflow-hidden"><div class="h-full rounded-full bg-gradient-to-r from-violet-600 to-indigo-500 cbt-bar-grow" style="width:<?= $totalFiles > 0 ? 100 : 12 ?>%"></div></div>
    </button>

    <button type="button" data-file-filter="pictures" class="cbt-file-kpi group text-left bg-gradient-to-br from-emerald-50 via-teal-50 to-cyan-100/75 border-emerald-200/80 hover:border-emerald-300 p-4 rounded-2xl border shadow-xs hover:shadow-md transition-all duration-200 hover:-translate-y-0.5 cursor-pointer cbt-fade-up cbt-stagger-2">
      <div class="flex items-center justify-between mb-2.5">
        <span class="w-9 h-9 rounded-xl bg-gradient-to-br from-emerald-500 to-teal-600 text-white shadow-sm flex items-center justify-center transition-transform duration-200 group-hover:scale-110 group-hover:-rotate-3"><i data-lucide="image" class="w-4 h-4"></i></span>
        <span class="text-2xl font-extrabold font-display tabular-nums text-emerald-950"><?= $countPictures ?></span>
      </div>
      <div class="text-xs font-bold text-emerald-900">Gambar</div>
      <div class="text-[11px] text-emerald-700/85 mt-0.5">Folder pictures</div>
      <div class="mt-3 h-1.5 w-full rounded-full bg-emerald-200/70 overflow-hidden"><div class="h-full rounded-full bg-gradient-to-r from-emerald-500 to-teal-500 cbt-bar-grow" style="width:<?= $pctOf($countPictures) ?>%"></div></div>
    </button>

    <button type="button" data-file-filter="audio" class="cbt-file-kpi group text-left bg-gradient-to-br from-amber-50 via-orange-50 to-yellow-100/75 border-amber-200/80 hover:border-amber-300 p-4 rounded-2xl border shadow-xs hover:shadow-md transition-all duration-200 hover:-translate-y-0.5 cursor-pointer cbt-fade-up cbt-stagger-3">
      <div class="flex items-center justify-between mb-2.5">
        <span class="w-9 h-9 rounded-xl bg-gradient-to-br from-amber-500 to-orange-600 text-white shadow-sm flex items-center justify-center transition-transform duration-200 group-hover:scale-110 group-hover:-rotate-3"><i data-lucide="file-audio" class="w-4 h-4"></i></span>
        <span class="text-2xl font-extrabold font-display tabular-nums text-amber-950"><?= $countAudio ?></span>
      </div>
      <div class="text-xs font-bold text-amber-900">Audio</div>
      <div class="text-[11px] text-amber-800/85 mt-0.5">Folder audio</div>
      <div class="mt-3 h-1.5 w-full rounded-full bg-amber-200/70 overflow-hidden"><div class="h-full rounded-full bg-gradient-to-r from-amber-500 to-orange-500 cbt-bar-grow" style="width:<?= $pctOf($countAudio) ?>%"></div></div>
    </button>

    <button type="button" data-file-filter="video" class="cbt-file-kpi group text-left bg-gradient-to-br from-rose-50 via-pink-50 to-fuchsia-100/75 border-rose-200/80 hover:border-rose-300 p-4 rounded-2xl border shadow-xs hover:shadow-md transition-all duration-200 hover:-translate-y-0.5 cursor-pointer cbt-fade-up cbt-stagger-4">
      <div class="flex items-center justify-between mb-2.5">
        <span class="w-9 h-9 rounded-xl bg-gradient-to-br from-rose-500 to-pink-600 text-white shadow-sm flex items-center justify-center transition-transform duration-200 group-hover:scale-110 group-hover:-rotate-3"><i data-lucide="film" class="w-4 h-4"></i></span>
        <span class="text-2xl font-extrabold font-display tabular-nums text-rose-950"><?= $countVideo ?></span>
      </div>
      <div class="text-xs font-bold text-rose-900">Video</div>
      <div class="text-[11px] text-rose-700/85 mt-0.5">Folder video</div>
      <div class="mt-3 h-1.5 w-full rounded-full bg-rose-200/70 overflow-hidden"><div class="h-full rounded-full bg-gradient-to-r from-rose-500 to-pink-500 cbt-bar-grow" style="width:<?= $pctOf($countVideo) ?>%"></div></div>
    </button>
  </div>

  <!-- Add / Replace File Form -->
  <div id="cbtFileFormCard" class="hidden bg-gradient-to-br from-violet-50/70 via-white to-cyan-50/70 border border-violet-200/80 rounded-2xl p-4 md:p-5 shadow-xs space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-2">
      <div>
        <h4 id="cbtFileFormTitle" class="text-sm font-bold text-slate-900 font-display">Tambah File Pendukung Baru</h4>
        <p id="cbtFileFormSub" class="text-xs text-slate-500 mt-0.5">Daftarkan nama file, URL media, atau unggah berkas baru ke server.</p>
      </div>
      <button type="button" id="cbtFileCloseFormBtn" class="p-1.5 text-slate-400 hover:text-slate-700 hover:bg-slate-100 rounded-lg transition-colors cursor-pointer" title="Tutup formulir">
        <i data-lucide="x" class="w-4 h-4"></i>
      </button>
    </div>

    <form id="cbtAddFileForm" class="grid grid-cols-1 md:grid-cols-12 gap-3 items-end">
      <input type="hidden" id="cbtFileEditUrut" value="">
      <div class="md:col-span-6">
        <label class="block text-xs font-medium text-slate-600 mb-1.5">Nama File atau URL Media</label>
        <input id="cbtFileNameInput" name="XNamaFile" placeholder="Contoh: diagram_sel.jpg, listening_1.mp3, atau https://..." required class="w-full bg-white border border-slate-200 focus:border-violet-500 focus:ring-2 focus:ring-violet-100 rounded-xl px-3 py-2 text-xs outline-none">
      </div>
      <div class="md:col-span-3">
        <label class="block text-xs font-medium text-slate-600 mb-1.5">Kategori Folder</label>
        <select id="cbtFileFolderInput" name="XFolder" class="w-full bg-white border border-slate-200 focus:border-violet-500 focus:ring-2 focus:ring-violet-100 rounded-xl px-3 py-2 text-xs outline-none">
          <option value="pictures">Gambar (pictures)</option>
          <option value="audio">Audio (audio)</option>
          <option value="video">Video (video)</option>
        </select>
      </div>
      <div class="md:col-span-3 flex gap-2">
        <button type="submit" id="cbtFileSubmitBtn" class="flex-1 inline-flex items-center justify-center gap-1.5 bg-gradient-to-r from-violet-600 to-fuchsia-600 hover:from-violet-700 hover:to-fuchsia-700 text-white text-xs font-bold px-4 py-2.5 rounded-xl shadow-sm transition-all whitespace-nowrap cursor-pointer">
          <i data-lucide="upload" class="w-3.5 h-3.5"></i>
          <span id="cbtFileSubmitLabel">Simpan File</span>
        </button>
      </div>
    </form>

    <div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-violet-100">
      <span class="text-[11px] text-slate-500">Atau unggah langsung berkas gambar, audio, maupun video ke folder server.</span>
      <input type="file" id="cbtFileUploadRaw" accept=".jpg,.jpeg,.png,.webp,.gif,.mp3,.wav,.ogg,.mp4,.webm" class="hidden">
      <button type="button" id="cbtFileUploadBtn" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-teal-700 bg-teal-50 hover:bg-teal-100 border border-teal-200 rounded-xl transition-colors whitespace-nowrap shrink-0 cursor-pointer">
        <i data-lucide="cloud-upload" class="w-3.5 h-3.5"></i>
        <span>Upload Berkas Baru</span>
      </button>
    </div>
  </div>

  <!-- Toolbar -->
  <div class="flex flex-col md:flex-row md:items-center justify-between gap-3">
    <div class="relative flex-1 max-w-md">
      <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
      <input type="text" id="cbtFileSearchInput" placeholder="Cari nama file, folder, atau tanggal..." class="w-full bg-slate-50/80 focus:bg-white border border-slate-200 focus:border-violet-500 focus:ring-2 focus:ring-violet-100 rounded-xl pl-10 pr-4 py-2 text-xs text-slate-800 placeholder:text-slate-400 outline-none transition-all">
    </div>
    <div class="flex flex-wrap items-center gap-2 shrink-0">
      <div class="inline-flex items-center gap-1 p-1 bg-slate-100 rounded-xl">
        <button type="button" data-file-tab="all" class="cbt-file-tab px-3 py-1.5 text-xs font-semibold rounded-lg bg-white text-violet-700 shadow-xs cursor-pointer">Semua</button>
        <button type="button" data-file-tab="pictures" class="cbt-file-tab px-3 py-1.5 text-xs font-semibold rounded-lg text-slate-600 hover:text-slate-900 cursor-pointer">Gambar</button>
        <button type="button" data-file-tab="audio" class="cbt-file-tab px-3 py-1.5 text-xs font-semibold rounded-lg text-slate-600 hover:text-slate-900 cursor-pointer">Audio</button>
        <button type="button" data-file-tab="video" class="cbt-file-tab px-3 py-1.5 text-xs font-semibold rounded-lg text-slate-600 hover:text-slate-900 cursor-pointer">Video</button>
      </div>
      <div class="inline-flex items-center gap-1 p-1 bg-slate-100 rounded-xl">
        <button type="button" id="cbtFileViewGridBtn" class="p-1.5 rounded-lg bg-white text-violet-700 shadow-xs cursor-pointer" title="Tampilan Kartu"><i data-lucide="layout-grid" class="w-4 h-4"></i></button>
        <button type="button" id="cbtFileViewTableBtn" class="p-1.5 rounded-lg text-slate-500 hover:text-slate-800 cursor-pointer" title="Tampilan Tabel"><i data-lucide="list" class="w-4 h-4"></i></button>
      </div>
    </div>
  </div>

  <?php if ($totalFiles === 0): ?>
    <div class="bg-gradient-to-br from-slate-50 via-white to-violet-50/50 border border-dashed border-violet-200 rounded-2xl p-8 md:p-10 text-center space-y-3">
      <div class="w-12 h-12 rounded-2xl bg-gradient-to-br from-violet-500 to-fuchsia-500 text-white shadow-sm flex items-center justify-center mx-auto">
        <i data-lucide="folder-open" class="w-6 h-6"></i>
      </div>
      <h4 class="text-sm font-bold text-slate-900 font-display">Belum ada file pendukung soal</h4>
      <p class="text-xs text-slate-500 max-w-md mx-auto">Tambahkan gambar, audio listening, atau video soal agar siap digunakan saat menyusun paket ujian.</p>
    </div>
  <?php else: ?>
    <!-- Grid View -->
    <div id="cbtFileGridView" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4">
      <?php foreach ($filesList as $f):
        $urut = (int)($f['Urut'] ?? 0);
        $nama = (string)($f['XNamaFile'] ?? '');
        $folder = $normalizeFolder((string)($f['XFolder'] ?? 'pictures'));
        $created = (string)($f['XCreated'] ?? '-') ?: '-';
        $searchKey = strtolower($nama . ' ' . $folder . ' ' . $created);
        if ($folder === 'audio') {
            $cardBg = 'from-amber-50/90 via-white to-orange-50/80 border-amber-200/80 hover:border-amber-300';
            $thumbBg = 'from-amber-400 via-orange-500 to-rose-500';
            $accentText = 'text-amber-700';
            $replaceBtn = 'text-amber-700 hover:bg-amber-50 border-amber-200';
            $labelFolder = 'Audio';
            $iconName = 'file-audio';
        } elseif ($folder === 'video') {
            $cardBg = 'from-rose-50/90 via-white to-pink-50/80 border-rose-200/80 hover:border-rose-300';
            $thumbBg = 'from-rose-500 via-pink-500 to-fuchsia-600';
            $accentText = 'text-rose-700';
            $replaceBtn = 'text-rose-700 hover:bg-rose-50 border-rose-200';
            $labelFolder = 'Video';
            $iconName = 'film';
        } else {
            $cardBg = 'from-emerald-50/90 via-white to-teal-50/80 border-emerald-200/80 hover:border-emerald-300';
            $thumbBg = 'from-emerald-500 via-teal-500 to-cyan-600';
            $accentText = 'text-emerald-700';
            $replaceBtn = 'text-emerald-700 hover:bg-emerald-50 border-emerald-200';
            $labelFolder = 'Gambar';
            $iconName = 'image';
        }
      ?>
        <div class="cbt-file-item group flex flex-col justify-between overflow-hidden rounded-2xl border bg-gradient-to-br <?= $cardBg ?> shadow-xs hover:shadow-md transition-all duration-200 hover:-translate-y-0.5" data-folder="<?= e($folder) ?>" data-search="<?= e($searchKey) ?>">
          <div>
            <div class="relative h-28 bg-gradient-to-br <?= $thumbBg ?> flex items-center justify-center overflow-hidden">
              <?php if ($folder === 'pictures' && $isPreviewableImg($nama)): ?>
                <img src="<?= e($nama) ?>" alt="<?= e($nama) ?>" class="w-full h-full object-cover" onerror="this.style.display='none'">
              <?php else: ?>
                <div class="flex flex-col items-center justify-center gap-1.5 text-white">
                  <div class="w-11 h-11 rounded-2xl bg-white/20 backdrop-blur-xs flex items-center justify-center shadow-inner">
                    <i data-lucide="<?= $iconName ?>" class="w-5 h-5"></i>
                  </div>
                  <span class="text-[11px] font-semibold tracking-wide text-white/95"><?= $labelFolder ?></span>
                </div>
              <?php endif; ?>
            </div>
            <div class="p-3.5 space-y-1.5">
              <div class="font-mono text-xs font-semibold text-slate-900 truncate" title="<?= e($nama) ?>"><?= e($nama) ?></div>
              <div class="flex items-center gap-1.5 text-[11px] text-slate-500 tabular-nums">
                <span class="font-semibold <?= $accentText ?>"><?= e($folder) ?></span>
                <span aria-hidden="true">&middot;</span>
                <span><?= e($created) ?></span>
              </div>
            </div>
          </div>
          <div class="px-3.5 pb-3.5 pt-2 border-t border-slate-100/90 flex items-center gap-1.5">
            <button type="button" data-copy-file="<?= e($nama) ?>" class="inline-flex items-center justify-center gap-1 px-2.5 py-1.5 text-[11px] font-semibold text-slate-700 bg-white hover:bg-slate-50 border border-slate-200 rounded-lg transition-colors whitespace-nowrap shrink-0 cursor-pointer">
              <i data-lucide="copy" class="w-3.5 h-3.5 text-slate-500"></i><span>Salin</span>
            </button>
            <button type="button" data-edit-file="<?= $urut ?>" data-edit-name="<?= e($nama) ?>" data-edit-folder="<?= e($folder) ?>" class="flex-1 inline-flex items-center justify-center gap-1 px-2.5 py-1.5 text-[11px] font-semibold bg-white border rounded-lg transition-colors whitespace-nowrap shrink-0 cursor-pointer <?= $replaceBtn ?>">
              <i data-lucide="refresh-cw" class="w-3.5 h-3.5"></i><span>Ganti</span>
            </button>
            <button type="button" data-del-file="<?= $urut ?>" data-file-label="<?= e($nama . ' (' . $folder . ')') ?>" class="p-1.5 text-rose-500 hover:text-rose-700 hover:bg-rose-50 bg-white border border-rose-200/80 rounded-lg transition-colors shrink-0 cursor-pointer" title="Hapus file">
              <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
            </button>
          </div>
        </div>
      <?php endforeach; ?>
    </div>

    <!-- Table View -->
    <div id="cbtFileTableView" class="hidden overflow-x-auto rounded-2xl border border-slate-200/80 bg-white">
      <table class="w-full text-sm text-left">
        <thead class="bg-gradient-to-r from-violet-50 via-fuchsia-50/60 to-cyan-50 text-slate-600 text-xs font-semibold">
          <tr>
            <th class="px-4 py-3 w-14">No</th>
            <th class="px-4 py-3">Nama File</th>
            <th class="px-4 py-3">Folder</th>
            <th class="px-4 py-3">Tanggal</th>
            <th class="px-4 py-3 text-right">Aksi</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
          <?php foreach ($filesList as $idx => $f):
            $urut = (int)($f['Urut'] ?? 0);
            $nama = (string)($f['XNamaFile'] ?? '');
            $folder = $normalizeFolder((string)($f['XFolder'] ?? 'pictures'));
            $created = (string)($f['XCreated'] ?? '-') ?: '-';
            $searchKey = strtolower($nama . ' ' . $folder . ' ' . $created);
            $rowColor = $folder === 'audio' ? 'text-amber-700' : ($folder === 'video' ? 'text-rose-700' : 'text-emerald-700');
          ?>
            <tr class="cbt-file-row hover:bg-violet-50/40 transition-colors" data-folder="<?= e($folder) ?>" data-search="<?= e($searchKey) ?>">
              <td class="px-4 py-3 text-slate-400 tabular-nums text-xs"><?= $idx + 1 ?></td>
              <td class="px-4 py-3 font-mono text-xs text-slate-900"><?= e($nama) ?></td>
              <td class="px-4 py-3 text-xs"><span class="font-semibold <?= $rowColor ?>"><?= e($folder) ?></span></td>
              <td class="px-4 py-3 text-xs text-slate-500 tabular-nums"><?= e($created) ?></td>
              <td class="px-4 py-3 text-right">
                <div class="inline-flex items-center gap-1.5">
                  <button type="button" data-copy-file="<?= e($nama) ?>" class="px-2.5 py-1.5 text-xs font-semibold text-slate-600 hover:bg-slate-100 rounded-lg cursor-pointer">Salin</button>
                  <button type="button" data-edit-file="<?= $urut ?>" data-edit-name="<?= e($nama) ?>" data-edit-folder="<?= e($folder) ?>" class="px-2.5 py-1.5 text-xs font-semibold text-violet-700 hover:bg-violet-50 rounded-lg cursor-pointer">Ganti</button>
                  <button type="button" data-del-file="<?= $urut ?>" data-file-label="<?= e($nama . ' (' . $folder . ')') ?>" class="px-2.5 py-1.5 text-xs font-semibold text-rose-600 hover:bg-rose-50 rounded-lg cursor-pointer">Hapus</button>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<script>
(function () {
  const C = window.CBT_APP;
  const formCard = document.getElementById('cbtFileFormCard');
  const formTitle = document.getElementById('cbtFileFormTitle');
  const formSub = document.getElementById('cbtFileFormSub');
  const submitLabel = document.getElementById('cbtFileSubmitLabel');
  const editUrutInput = document.getElementById('cbtFileEditUrut');
  const nameInput = document.getElementById('cbtFileNameInput');
  const folderInput = document.getElementById('cbtFileFolderInput');
  const fileForm = document.getElementById('cbtAddFileForm');
  const searchInput = document.getElementById('cbtFileSearchInput');
  const gridView = document.getElementById('cbtFileGridView');
  const tableView = document.getElementById('cbtFileTableView');
  const viewGridBtn = document.getElementById('cbtFileViewGridBtn');
  const viewTableBtn = document.getElementById('cbtFileViewTableBtn');
  const uploadRaw = document.getElementById('cbtFileUploadRaw');
  const uploadBtn = document.getElementById('cbtFileUploadBtn');

  let activeFolder = 'all';

  function applyFilter() {
    const q = (searchInput && searchInput.value ? searchInput.value : '').trim().toLowerCase();
    document.querySelectorAll('.cbt-file-item, .cbt-file-row').forEach(function (el) {
      const f = el.getAttribute('data-folder') || '';
      const s = el.getAttribute('data-search') || '';
      const matchFolder = activeFolder === 'all' || f === activeFolder;
      const matchSearch = !q || s.indexOf(q) !== -1;
      el.classList.toggle('hidden', !(matchFolder && matchSearch));
    });
    document.querySelectorAll('.cbt-file-tab').forEach(function (btn) {
      const isAct = btn.getAttribute('data-file-tab') === activeFolder;
      btn.classList.toggle('bg-white', isAct);
      btn.classList.toggle('text-violet-700', isAct);
      btn.classList.toggle('shadow-xs', isAct);
      btn.classList.toggle('text-slate-600', !isAct);
    });
    document.querySelectorAll('.cbt-file-kpi').forEach(function (btn) {
      const isAct = btn.getAttribute('data-file-filter') === activeFolder;
      btn.classList.toggle('ring-2', isAct);
      btn.classList.toggle('ring-violet-500', isAct);
    });
  }

  document.querySelectorAll('[data-file-filter]').forEach(function (btn) {
    btn.onclick = function () {
      activeFolder = btn.getAttribute('data-file-filter') || 'all';
      applyFilter();
    };
  });
  document.querySelectorAll('[data-file-tab]').forEach(function (btn) {
    btn.onclick = function () {
      activeFolder = btn.getAttribute('data-file-tab') || 'all';
      applyFilter();
    };
  });
  if (searchInput) searchInput.oninput = applyFilter;

  if (viewGridBtn && viewTableBtn && gridView && tableView) {
    viewGridBtn.onclick = function () {
      gridView.classList.remove('hidden');
      tableView.classList.add('hidden');
      viewGridBtn.classList.add('bg-white', 'text-violet-700', 'shadow-xs');
      viewTableBtn.classList.remove('bg-white', 'text-violet-700', 'shadow-xs');
    };
    viewTableBtn.onclick = function () {
      tableView.classList.remove('hidden');
      gridView.classList.add('hidden');
      viewTableBtn.classList.add('bg-white', 'text-violet-700', 'shadow-xs');
      viewGridBtn.classList.remove('bg-white', 'text-violet-700', 'shadow-xs');
    };
  }

  const openCreateBtn = document.getElementById('cbtFileOpenCreateBtn');
  const closeFormBtn = document.getElementById('cbtFileCloseFormBtn');
  if (openCreateBtn) {
    openCreateBtn.onclick = function () {
      editUrutInput.value = '';
      nameInput.value = '';
      folderInput.value = activeFolder === 'all' ? 'pictures' : activeFolder;
      formTitle.textContent = 'Tambah File Pendukung Baru';
      formSub.textContent = 'Daftarkan nama file, URL media, atau unggah berkas baru ke server.';
      submitLabel.textContent = 'Simpan File';
      formCard.classList.remove('hidden');
      nameInput.focus();
    };
  }
  if (closeFormBtn) {
    closeFormBtn.onclick = function () {
      formCard.classList.add('hidden');
    };
  }

  document.querySelectorAll('[data-edit-file]').forEach(function (btn) {
    btn.onclick = function () {
      const urut = btn.getAttribute('data-edit-file') || '';
      const name = btn.getAttribute('data-edit-name') || '';
      const folder = btn.getAttribute('data-edit-folder') || 'pictures';
      editUrutInput.value = urut;
      nameInput.value = name;
      folderInput.value = folder;
      formTitle.textContent = 'Ganti File Pendukung Soal';
      formSub.textContent = 'Mengganti: ' + name;
      submitLabel.textContent = 'Simpan Pengganti';
      formCard.classList.remove('hidden');
      nameInput.focus();
      nameInput.select();
    };
  });

  if (fileForm) {
    fileForm.onsubmit = async function (e) {
      e.preventDefault();
      try {
        const payload = {
          XNamaFile: nameInput.value.trim(),
          XFolder: folderInput.value,
        };
        const urut = Number(editUrutInput.value || 0);
        if (urut > 0) {
          payload.Urut = urut;
          await C.cbtApi('update_file', { method: 'POST', body: JSON.stringify(payload) });
          C.cbtReloadWithFlash('File pendukung berhasil diganti.');
        } else {
          await C.cbtApi('save_file', { method: 'POST', body: JSON.stringify(payload) });
          C.cbtReloadWithFlash('File pendukung berhasil ditambahkan.');
        }
      } catch (err) {
        C.cbtFlash((err && err.message) || 'Gagal menyimpan file pendukung.', 'error');
      }
    };
  }

  if (uploadBtn && uploadRaw) {
    uploadBtn.onclick = function () { uploadRaw.click(); };
    uploadRaw.onchange = async function () {
      if (!uploadRaw.files || !uploadRaw.files[0]) return;
      const fd = new FormData();
      fd.append('file', uploadRaw.files[0]);
      try {
        const res = await fetch('api_cbt.php?action=upload_media', { method: 'POST', body: fd });
        const data = await res.json();
        if (!res.ok || !data.ok) throw new Error(data.error || 'Gagal mengunggah berkas.');
        C.cbtReloadWithFlash('Berkas media berhasil diunggah.');
      } catch (err) {
        C.cbtFlash((err && err.message) || 'Gagal mengunggah berkas.', 'error');
      }
    };
  }

  document.querySelectorAll('[data-copy-file]').forEach(function (btn) {
    btn.onclick = async function () {
      const val = btn.getAttribute('data-copy-file') || '';
      try {
        await navigator.clipboard.writeText(val);
        C.cbtFlash('Nama file disalin: ' + val, 'success');
      } catch (e) {
        C.cbtFlash('Browser menolak salin otomatis.', 'error');
      }
    };
  });

  document.querySelectorAll('[data-del-file]').forEach(function (btn) {
    btn.onclick = function () {
      const urut = Number(btn.getAttribute('data-del-file'));
      const label = btn.getAttribute('data-file-label') || ('File #' + urut);
      C.cbtShowConfirmModal({
        title: 'Hapus File Pendukung Soal',
        itemName: label,
        message: 'Apakah Anda yakin ingin menghapus referensi file pendukung soal ini?',
        onConfirm: async function () {
          await C.cbtApi('delete_file', { method: 'POST', body: JSON.stringify({ Urut: urut }) });
          C.cbtReloadWithFlash('File pendukung berhasil dihapus.');
        }
      });
    };
  });
})();
</script>
