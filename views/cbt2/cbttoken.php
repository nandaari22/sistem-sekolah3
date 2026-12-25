<?php
declare(strict_types=1);

/**
 * Modul: Token Ujian CBT 2 (Sinkron dengan CbtTokenView.tsx)
 * File: views/cbt2/cbttoken.php
 */

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $cbt2IsStaff) {
    $action = (string)($_POST['cbt2_action'] ?? '');
    $tok = is_array($cbt2Db['cbt_token'] ?? null) ? $cbt2Db['cbt_token'] : ['id_token' => 1, 'auto' => 0, 'jarak' => 15];
    if ($action === 'generate_token') {
        $tok['token'] = cbt2GenerateToken(6);
        $tok['updated'] = date('Y-m-d H:i:s');
        $tok['updated_ms'] = (int)round(microtime(true) * 1000);
        $cbt2Db['cbt_token'] = $tok;
        cbt2SaveDb($cbt2Db);
        $cbt2FlashMsg = 'Token baru ' . $tok['token'] . ' berhasil dibuat.';
    } elseif ($action === 'toggle_auto') {
        $nextAuto = ((int)($tok['auto'] ?? 0) === 1) ? 0 : 1;
        $tok['auto'] = $nextAuto;
        $tok['jarak'] = max(1, min(240, (int)($tok['jarak'] ?? 15)));
        $tok['updated'] = date('Y-m-d H:i:s');
        $tok['updated_ms'] = (int)round(microtime(true) * 1000);
        $cbt2Db['cbt_token'] = $tok;
        cbt2SaveDb($cbt2Db);
        $cbt2FlashMsg = $nextAuto === 1
            ? 'Acak token otomatis aktif setiap ' . $tok['jarak'] . ' menit.'
            : 'Acak token otomatis dinonaktifkan.';
    } elseif ($action === 'set_interval') {
        $minutes = max(1, min(240, (int)($_POST['jarak'] ?? 15)));
        $tok['auto'] = 1;
        $tok['jarak'] = $minutes;
        $tok['updated'] = date('Y-m-d H:i:s');
        $tok['updated_ms'] = (int)round(microtime(true) * 1000);
        $cbt2Db['cbt_token'] = $tok;
        cbt2SaveDb($cbt2Db);
        $cbt2FlashMsg = 'Interval acak otomatis diatur setiap ' . $minutes . ' menit.';
    } elseif ($action === 'save_custom_token') {
        $custom = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string)($_POST['token'] ?? '')) ?? '');
        if (strlen($custom) < 4) {
            $cbt2FlashMsg = 'Token kustom minimal terdiri dari 4 karakter huruf/angka.';
            $cbt2FlashType = 'error';
        } else {
            $tok['token'] = substr($custom, 0, 6);
            $tok['updated'] = date('Y-m-d H:i:s');
            $tok['updated_ms'] = (int)round(microtime(true) * 1000);
            $cbt2Db['cbt_token'] = $tok;
            cbt2SaveDb($cbt2Db);
            $cbt2FlashMsg = 'Token manual ' . $tok['token'] . ' berhasil diterapkan.';
        }
    }
}

$tokenInfo = is_array($cbt2Db['cbt_token'] ?? null) ? $cbt2Db['cbt_token'] : [];
$tokenCode = strtoupper((string)($tokenInfo['token'] ?? '------'));
$tokenChars = str_split($tokenCode !== '' ? $tokenCode : '------');
$isAuto = (int)($tokenInfo['auto'] ?? 0) === 1;
$jarak = max(1, (int)($tokenInfo['jarak'] ?? 15));
$updatedAt = (string)($tokenInfo['updated'] ?? '-');
$updatedMs = (int)($tokenInfo['updated_ms'] ?? 0);
if ($updatedMs <= 0 && $updatedAt !== '-') {
    $parsedTs = strtotime($updatedAt);
    $updatedMs = $parsedTs ? $parsedTs * 1000 : 0;
}
$tokenJadwals = array_values(array_filter($cbt2Db['cbt_jadwal'] ?? [], static fn(array $j): bool => (int)($j['token'] ?? 0) === 1));
$intervalPresets = [5, 10, 15, 30, 60];
?>
<div class="space-y-3.5">
  <?= cbt2RenderFlash($cbt2FlashMsg, $cbt2FlashType) ?>

  <!-- Hero Colorful Token Showcase -->
  <section class="relative overflow-hidden rounded-xl bg-gradient-to-br from-indigo-600 via-blue-600 to-teal-500 cbt2-animated-gradient text-white px-4 py-3.5 shadow-sm cbt2-fade-up">
    <span aria-hidden="true" class="pointer-events-none absolute -top-16 -right-12 w-56 h-56 rounded-full bg-amber-300/20 blur-2xl cbt2-float-orb"></span>
    <span aria-hidden="true" class="pointer-events-none absolute -bottom-20 -left-12 w-56 h-56 rounded-full bg-cyan-300/20 blur-2xl cbt2-float-orb-reverse"></span>

    <div class="relative z-10 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
      <div class="space-y-2">
        <div class="flex items-center gap-2.5">
          <div class="w-9 h-9 rounded-lg bg-white/15 border border-white/25 flex items-center justify-center shrink-0">
            <i data-lucide="key-round" class="w-4.5 h-4.5 text-amber-200"></i>
          </div>
          <div>
            <h2 class="font-display text-lg sm:text-xl font-bold tracking-tight text-white">Token Ujian CBT</h2>
            <p class="text-xs text-blue-50/90">Bagikan token aktif ini kepada pengawas atau peserta ujian yang sedang berlangsung.</p>
          </div>
        </div>

        <div class="flex flex-wrap items-center gap-1.5 sm:gap-2 pt-0.5">
          <?php foreach ($tokenChars as $ch): ?>
            <div class="w-10 h-12 sm:w-12 sm:h-14 rounded-lg bg-white text-indigo-950 font-mono text-2xl sm:text-3xl font-extrabold flex items-center justify-center shadow-sm tabular-nums select-all">
              <?= e($ch) ?>
            </div>
          <?php endforeach; ?>
        </div>

        <div class="flex flex-wrap items-center gap-x-2.5 gap-y-1 text-xs text-blue-50 tabular-nums">
          <span>Diperbarui: <?= e($updatedAt) ?></span>
          <span aria-hidden="true">·</span>
          <span>Mode: <?= $isAuto ? 'Acak Otomatis (' . $jarak . ' Menit)' : 'Manual' ?></span>
        </div>

        <?php if ($isAuto): ?>
          <div class="max-w-md space-y-1.5 pt-1">
            <div class="flex items-center justify-between text-xs text-blue-50 tabular-nums">
              <span class="inline-flex items-center gap-1.5 font-medium">
                <i data-lucide="clock" class="w-3.5 h-3.5 text-amber-200"></i>
                Rotasi token berikutnya
              </span>
              <span id="cbt2PhpCountdown" class="font-mono font-bold text-amber-200">--:--</span>
            </div>
            <div class="h-2 w-full rounded-full bg-white/20 overflow-hidden">
              <div id="cbt2PhpProgress" class="h-full rounded-full bg-gradient-to-r from-amber-300 to-emerald-300" style="width: 100%"></div>
            </div>
          </div>
        <?php endif; ?>
      </div>

      <div class="flex flex-wrap lg:flex-col items-stretch sm:items-center lg:items-end gap-2.5 shrink-0">
        <?php if ($cbt2IsStaff): ?>
          <form method="post">
            <input type="hidden" name="cbt2_action" value="generate_token">
            <button type="submit" class="px-5 py-2.5 bg-amber-400 hover:bg-amber-300 text-slate-950 text-xs font-bold rounded-xl inline-flex items-center justify-center gap-2 transition-colors whitespace-nowrap shrink-0 cursor-pointer">
              <i data-lucide="refresh-cw" class="w-4 h-4"></i>
              <span>Acak Token Baru</span>
            </button>
          </form>
        <?php endif; ?>
        <button type="button" onclick="cbt2CopyHostToken('<?= e($tokenCode) ?>')" class="px-4 py-2.5 bg-white/15 hover:bg-white/25 border border-white/25 text-white text-xs font-semibold rounded-xl inline-flex items-center justify-center gap-2 transition-colors whitespace-nowrap shrink-0 cursor-pointer">
          <i data-lucide="copy" class="w-4 h-4"></i>
          <span id="cbt2CopyLabel">Salin Token</span>
        </button>
      </div>
    </div>
  </section>

  <!-- Main 2-Column Workspace -->
  <div class="grid grid-cols-1 lg:grid-cols-12 gap-3 items-start cbt2-fade-up cbt2-stagger-1">
    <div class="lg:col-span-7 space-y-3">
      <!-- Rotasi Token Otomatis -->
      <section class="bg-white border border-amber-200/80 rounded-xl overflow-hidden shadow-xs">
        <div class="h-1 bg-gradient-to-r from-amber-500 via-orange-500 to-rose-500"></div>
        <div class="p-3 sm:p-3.5 space-y-2.5">
          <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-2.5">
              <div class="w-9 h-9 rounded-lg bg-amber-50 border border-amber-200 text-amber-600 flex items-center justify-center shrink-0">
                <i data-lucide="sliders" class="w-4 h-4"></i>
              </div>
              <div>
                <h3 class="font-display text-sm font-bold text-slate-900">Rotasi Token Otomatis</h3>
                <p class="text-xs text-slate-500">Perbarui token secara berkala untuk mencegah kebocoran akses ujian</p>
              </div>
            </div>
            <form method="post">
              <input type="hidden" name="cbt2_action" value="toggle_auto">
              <button type="submit" class="px-3.5 py-1.5 text-xs font-semibold rounded-lg transition-colors whitespace-nowrap shrink-0 cursor-pointer <?= $isAuto ? 'bg-emerald-600 hover:bg-emerald-700 text-white' : 'bg-slate-100 hover:bg-slate-200 text-slate-700 border border-slate-300' ?>">
                <?= $isAuto ? 'Otomatis Aktif' : 'Mode Manual' ?>
              </button>
            </form>
          </div>

          <div class="pt-3 border-t border-slate-100 space-y-2.5">
            <div class="text-xs font-semibold text-slate-700">Pilih Interval Pergantian Token</div>
            <div class="flex flex-wrap items-center gap-2">
              <?php foreach ($intervalPresets as $min):
                $sel = $isAuto && $jarak === $min;
              ?>
                <form method="post" class="inline">
                  <input type="hidden" name="cbt2_action" value="set_interval">
                  <input type="hidden" name="jarak" value="<?= $min ?>">
                  <button type="submit" class="px-3 py-1.5 text-xs font-semibold rounded-lg border transition-colors whitespace-nowrap shrink-0 cursor-pointer tabular-nums <?= $sel ? 'bg-indigo-600 border-indigo-600 text-white' : 'bg-slate-50 hover:bg-indigo-50 border-slate-200 text-slate-700 hover:text-indigo-700 hover:border-indigo-200' ?>">
                    <?= $min ?> Menit
                  </button>
                </form>
              <?php endforeach; ?>
              <form method="post" class="flex items-center gap-1.5">
                <input type="hidden" name="cbt2_action" value="set_interval">
                <input type="number" name="jarak" min="1" max="240" value="<?= $jarak ?>" aria-label="Interval menit kustom" class="w-16 px-2.5 py-1.5 text-xs font-mono tabular-nums bg-white border border-slate-300 rounded-lg text-slate-800 focus:outline-none focus:ring-2 focus:ring-indigo-500/30">
                <button type="submit" class="px-3 py-1.5 text-xs font-semibold bg-slate-900 hover:bg-slate-800 text-white rounded-lg whitespace-nowrap shrink-0 cursor-pointer">
                  Terapkan
                </button>
              </form>
            </div>
          </div>
        </div>
      </section>

      <!-- Atur Token Kustom -->
      <section class="bg-white border border-violet-200/80 rounded-xl overflow-hidden shadow-xs">
        <div class="h-1 bg-gradient-to-r from-violet-500 via-purple-500 to-indigo-500"></div>
        <div class="p-3 sm:p-3.5 space-y-2.5">
          <div class="flex items-center gap-2.5">
            <div class="w-9 h-9 rounded-lg bg-violet-50 border border-violet-200 text-violet-600 flex items-center justify-center shrink-0">
              <i data-lucide="shuffle" class="w-4 h-4"></i>
            </div>
            <div>
              <h3 class="font-display text-sm font-bold text-slate-900">Atur Token Kustom (Manual)</h3>
              <p class="text-xs text-slate-500">Gunakan 4 sampai 6 karakter huruf kapital atau angka yang mudah dibaca siswa</p>
            </div>
          </div>

          <form method="post" class="flex flex-wrap sm:flex-nowrap items-center gap-2">
            <input type="hidden" name="cbt2_action" value="save_custom_token">
            <input type="text" name="token" maxlength="6" value="<?= e($tokenCode) ?>" oninput="this.value=this.value.toUpperCase().replace(/[^A-Z0-9]/g,'')" placeholder="Contoh: UJIAN1" class="flex-1 min-w-[180px] px-3.5 py-2 font-mono text-sm font-bold tracking-[0.25em] uppercase bg-slate-50 border border-slate-300 rounded-lg text-slate-900 focus:bg-white focus:outline-none focus:ring-2 focus:ring-violet-500/30">
            <button type="submit" class="px-4 py-2 bg-violet-600 hover:bg-violet-700 text-white text-xs font-semibold rounded-lg whitespace-nowrap shrink-0 cursor-pointer">
              Simpan Token Manual
            </button>
          </form>
        </div>
      </section>
    </div>

    <!-- Right Column: Daftar Jadwal Wajib Token -->
    <div class="lg:col-span-5">
      <section class="bg-white border border-teal-200 rounded-xl overflow-hidden shadow-xs">
        <div class="bg-gradient-to-r from-teal-600 via-cyan-600 to-sky-600 px-4 py-3 text-white flex items-center justify-between gap-2.5">
          <div class="flex items-center gap-2.5">
            <div class="w-8 h-8 rounded-lg bg-white/15 flex items-center justify-center shrink-0">
              <i data-lucide="calendar" class="w-4 h-4 text-white"></i>
            </div>
            <div>
              <h3 class="font-display text-sm font-bold">Jadwal Wajib Token</h3>
              <p class="text-[11px] text-teal-50/90">Ujian yang memvalidasi token ini saat dibuka siswa</p>
            </div>
          </div>
          <span class="text-xs font-mono font-bold tabular-nums"><?= count($tokenJadwals) ?> Jadwal</span>
        </div>

        <div class="p-3.5">
          <?php if (count($tokenJadwals) === 0): ?>
            <div class="p-5 bg-slate-50 border border-dashed border-slate-200 rounded-xl text-center space-y-1">
              <div class="text-xs font-semibold text-slate-700">Belum ada jadwal ujian yang mengaktifkan verifikasi token</div>
              <p class="text-[11px] text-slate-500">Aktifkan opsi Wajib Token pada menu Jadwal Ujian agar peserta diminta memasukkan token ini.</p>
            </div>
          <?php else: ?>
            <div class="divide-y divide-slate-100 border border-slate-200 rounded-xl overflow-hidden">
              <?php foreach ($tokenJadwals as $tj):
                $tBank = $cbt2BankMap[(string)($tj['id_bank'] ?? '')] ?? [];
                $tMapel = $cbt2MapelMap[(string)($tBank['bank_mapel_id'] ?? '')] ?? [];
                $tJenis = $cbt2JenisMap[(string)($tj['id_jenis'] ?? '')] ?? [];
                $isAktif = (int)($tj['status'] ?? 0) === 1;
              ?>
                <div class="px-4 py-3 flex items-center justify-between gap-3 bg-white hover:bg-slate-50/70 transition-colors">
                  <div class="min-w-0">
                    <div class="text-xs font-semibold text-slate-900 truncate"><?= e((string)($tMapel['nama_mapel'] ?? 'Mata Pelajaran')) ?></div>
                    <div class="text-[11px] text-slate-500 tabular-nums">
                      <?= e((string)($tJenis['kode_jenis'] ?? 'CBT')) ?> · Bank <?= e((string)($tBank['bank_kode'] ?? '-')) ?> · <?= e((string)($tj['tgl_mulai'] ?? '-')) ?>
                    </div>
                  </div>
                  <div class="flex items-center gap-2.5 text-xs shrink-0">
                    <span class="font-mono text-slate-600 tabular-nums"><?= (int)($tj['durasi_ujian'] ?? 0) ?> mnt</span>
                    <span class="font-semibold <?= $isAktif ? 'text-emerald-700' : 'text-slate-500' ?>">
                      <?= $isAktif ? 'Aktif' : 'Nonaktif' ?>
                    </span>
                  </div>
                </div>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </div>
      </section>
    </div>
  </div>
</div>
<script>
function cbt2CopyHostToken(tok) {
  if (!navigator.clipboard) return;
  navigator.clipboard.writeText(tok).then(function() {
    var el = document.getElementById('cbt2CopyLabel');
    if (el) {
      el.textContent = 'Tersalin';
      setTimeout(function() { el.textContent = 'Salin Token'; }, 2000);
    }
  });
}
<?php if ($isAuto && $updatedMs > 0): ?>
(function() {
  var updatedMs = <?= (int)$updatedMs ?>;
  var totalMs = <?= (int)($jarak * 60000) ?>;
  function tick() {
    var rem = Math.max(0, Math.ceil((updatedMs + totalMs - Date.now()) / 1000));
    var mm = String(Math.floor(rem / 60)).padStart(2, '0');
    var ss = String(rem % 60).padStart(2, '0');
    var label = document.getElementById('cbt2PhpCountdown');
    var bar = document.getElementById('cbt2PhpProgress');
    if (label) label.textContent = mm + ':' + ss;
    if (bar) bar.style.width = Math.max(0, Math.min(100, (rem * 1000 / totalMs) * 100)) + '%';
  }
  tick();
  setInterval(tick, 1000);
})();
<?php endif; ?>
</script>
