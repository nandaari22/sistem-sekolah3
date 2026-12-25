<?php
declare(strict_types=1);

/**
 * Modul: Pengumuman & Running Text (Tampilan Berwarna & Sinkron dengan cbt2-store.json)
 * File: views/cbt2/pengumuman.php
 */

$cbt2ResolveUserNumericId = static function (array $db, array $sessionUser, bool $isAdmin, bool $isStudent): int {
    $uname = strtolower(trim((string)($sessionUser['username'] ?? '')));
    if ($uname !== '') {
        foreach (($db['users'] ?? []) as $u) {
            if (strtolower(trim((string)($u['username'] ?? ''))) === $uname) {
                return (int)($u['id'] ?? 1);
            }
        }
    }
    if (isset($sessionUser['id']) && is_numeric($sessionUser['id'])) {
        return (int)$sessionUser['id'];
    }
    return $isAdmin ? 1 : ($isStudent ? 3 : 2);
};

$cbt2NormalizeKepada = static function (?string $raw): string {
    $val = strtolower(trim((string)($raw ?? '')));
    if (strpos($val, 'guru') !== false) {
        return 'guru';
    }
    if (strpos($val, 'siswa') !== false || strpos($val, 'peserta') !== false) {
        return 'siswa';
    }
    return 'all';
};

$cbt2AudienceTheme = static function (string $key): array {
    if ($key === 'guru') {
        return [
            'key' => 'guru',
            'label' => 'Khusus Guru & Pengawas',
            'topBar' => 'from-emerald-500 via-teal-500 to-cyan-500',
            'avatarBg' => 'from-emerald-600 to-teal-600',
            'cardBorder' => 'border-emerald-200 hover:border-emerald-300',
            'metaAccent' => 'text-emerald-700',
            'softBg' => 'bg-emerald-50/40',
        ];
    }
    if ($key === 'siswa') {
        return [
            'key' => 'siswa',
            'label' => 'Khusus Peserta Didik',
            'topBar' => 'from-amber-500 via-orange-500 to-rose-500',
            'avatarBg' => 'from-amber-500 to-rose-500',
            'cardBorder' => 'border-amber-200 hover:border-amber-300',
            'metaAccent' => 'text-amber-700',
            'softBg' => 'bg-amber-50/40',
        ];
    }
    return [
        'key' => 'all',
        'label' => 'Semua Pengguna (Guru & Siswa)',
        'topBar' => 'from-indigo-500 via-blue-500 to-cyan-500',
        'avatarBg' => 'from-indigo-600 to-blue-600',
        'cardBorder' => 'border-indigo-200 hover:border-indigo-300',
        'metaAccent' => 'text-indigo-700',
        'softBg' => 'bg-indigo-50/35',
    ];
};

$cbt2ActorId = $cbt2ResolveUserNumericId($cbt2Db, $user, $cbt2IsAdmin, $cbt2IsStudent);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string)($_POST['cbt2_action'] ?? '');
    if ($action === 'add_post' && $cbt2IsStaff) {
        $text = trim((string)($_POST['text'] ?? ''));
        $kepada = $cbt2NormalizeKepada((string)($_POST['kepada'] ?? 'all'));
        if ($text !== '') {
            $posts = is_array($cbt2Db['post'] ?? null) ? $cbt2Db['post'] : [];
            $ts = date('Y-m-d H:i:s');
            array_unshift($posts, [
                'id_post' => cbt2NextId($posts, 'id_post'),
                'dari' => $cbt2ActorId,
                'dari_group' => $cbt2IsAdmin ? 1 : 2,
                'kepada' => $kepada,
                'text' => $text,
                'tanggal' => $ts,
                'updated' => $ts,
            ]);
            $cbt2Db['post'] = $posts;
            cbt2SaveDb($cbt2Db);
            $cbt2FlashMsg = 'Pengumuman baru berhasil dipublikasikan.';
        } else {
            $cbt2FlashMsg = 'Isi pengumuman tidak boleh kosong.';
            $cbt2FlashType = 'error';
        }
    } elseif ($action === 'edit_post' && $cbt2IsStaff) {
        $idPost = (int)($_POST['id_post'] ?? 0);
        $text = trim((string)($_POST['text'] ?? ''));
        $kepada = $cbt2NormalizeKepada((string)($_POST['kepada'] ?? 'all'));
        if ($text !== '' && $idPost > 0) {
            $posts = is_array($cbt2Db['post'] ?? null) ? $cbt2Db['post'] : [];
            foreach ($posts as &$pItem) {
                if ((int)($pItem['id_post'] ?? 0) === $idPost) {
                    $pItem['text'] = $text;
                    $pItem['kepada'] = $kepada;
                    $pItem['updated'] = date('Y-m-d H:i:s');
                }
            }
            unset($pItem);
            $cbt2Db['post'] = $posts;
            cbt2SaveDb($cbt2Db);
            $cbt2FlashMsg = 'Perubahan pengumuman berhasil disimpan.';
        } else {
            $cbt2FlashMsg = 'Isi pengumuman tidak boleh kosong.';
            $cbt2FlashType = 'error';
        }
    } elseif ($action === 'delete_post' && $cbt2IsStaff) {
        $idPost = (int)($_POST['id_post'] ?? 0);
        $removedPost = array_values(array_filter(
            $cbt2Db['post'] ?? [],
            static fn(array $p): bool => (int)($p['id_post'] ?? 0) === $idPost
        ));
        $removedComments = array_values(array_filter(
            $cbt2Db['post_comments'] ?? [],
            static fn(array $c): bool => (int)($c['id_post'] ?? 0) === $idPost
        ));
        if (count($removedPost) > 0 && function_exists('cbt2ArchiveDeleted')) {
            cbt2ArchiveDeleted(
                'CBT 2 - Pengumuman',
                mb_substr(trim(strip_tags((string)($removedPost[0]['text'] ?? ''))), 0, 80) ?: ('Pengumuman #' . $idPost),
                count($removedComments) . ' tanggapan terkait',
                ['post' => $removedPost, 'post_comments' => $removedComments],
                (string)($cbt2Role ?? 'admin')
            );
        }
        $cbt2Db['post'] = array_values(array_filter(
            $cbt2Db['post'] ?? [],
            static fn(array $p): bool => (int)($p['id_post'] ?? 0) !== $idPost
        ));
        $cbt2Db['post_comments'] = array_values(array_filter(
            $cbt2Db['post_comments'] ?? [],
            static fn(array $c): bool => (int)($c['id_post'] ?? 0) !== $idPost
        ));
        cbt2SaveDb($cbt2Db);
        $cbt2FlashMsg = 'Pengumuman telah dipindahkan ke Arsip Data Terhapus.';
    } elseif ($action === 'add_comment') {
        $idPost = (int)($_POST['id_post'] ?? 0);
        $text = trim((string)($_POST['text'] ?? ''));
        if ($idPost > 0 && $text !== '') {
            $comments = is_array($cbt2Db['post_comments'] ?? null) ? $cbt2Db['post_comments'] : [];
            $comments[] = [
                'id_comment' => cbt2NextId($comments, 'id_comment'),
                'id_post' => $idPost,
                'dari' => $cbt2ActorId,
                'dari_group' => $cbt2IsAdmin ? 1 : ($cbt2IsStudent ? 3 : 2),
                'text' => $text,
                'tanggal' => date('Y-m-d H:i:s'),
                'type' => '1',
            ];
            $cbt2Db['post_comments'] = $comments;
            cbt2SaveDb($cbt2Db);
            $cbt2FlashMsg = 'Tanggapan berhasil dikirim.';
        }
    } elseif ($action === 'delete_comment') {
        $idComment = (int)($_POST['id_comment'] ?? 0);
        $comments = is_array($cbt2Db['post_comments'] ?? null) ? $cbt2Db['post_comments'] : [];
        $removedComments = array_values(array_filter(
            $comments,
            static fn(array $c): bool => (int)($c['id_comment'] ?? 0) === $idComment
                && ($cbt2IsStaff || (int)($c['dari'] ?? 0) === $cbt2ActorId)
        ));
        if (count($removedComments) > 0 && function_exists('cbt2ArchiveDeleted')) {
            cbt2ArchiveDeleted(
                'CBT 2 - Komentar Pengumuman',
                'Komentar #' . $idComment,
                mb_substr(trim(strip_tags((string)($removedComments[0]['text'] ?? ''))), 0, 120),
                ['post_comments' => $removedComments],
                (string)($cbt2Role ?? 'admin')
            );
        }
        $cbt2Db['post_comments'] = array_values(array_filter(
            $comments,
            static function (array $c) use ($idComment, $cbt2IsStaff, $cbt2ActorId): bool {
                if ((int)($c['id_comment'] ?? 0) !== $idComment) {
                    return true;
                }
                if ($cbt2IsStaff || (int)($c['dari'] ?? 0) === $cbt2ActorId) {
                    return false;
                }
                return true;
            }
        ));
        cbt2SaveDb($cbt2Db);
        $cbt2FlashMsg = 'Tanggapan telah dipindahkan ke Arsip Data Terhapus.';
    } elseif ($action === 'save_running' && $cbt2IsAdmin) {
        $rt = trim((string)($_POST['running_text'] ?? ''));
        if ($rt === '' && !empty($cbt2Db['running_text']) && function_exists('cbt2ArchiveDeleted')) {
            cbt2ArchiveDeleted(
                'CBT 2 - Running Text',
                'Running Text Dikosongkan',
                (string)($cbt2Db['running_text'][0]['text'] ?? ''),
                ['running_text' => $cbt2Db['running_text']],
                (string)($cbt2Role ?? 'admin')
            );
        }
        $cbt2Db['running_text'] = $rt !== '' ? [['id_text' => 1, 'text' => $rt]] : [];
        cbt2SaveDb($cbt2Db);
        $cbt2FlashMsg = $rt !== '' ? 'Teks berjalan portal CBT 2 berhasil diperbarui.' : 'Teks berjalan berhasil dikosongkan dan diarsipkan.';
    } elseif ($action === 'clear_running' && $cbt2IsAdmin) {
        if (!empty($cbt2Db['running_text']) && function_exists('cbt2ArchiveDeleted')) {
            cbt2ArchiveDeleted(
                'CBT 2 - Running Text',
                'Running Text Dikosongkan',
                (string)($cbt2Db['running_text'][0]['text'] ?? ''),
                ['running_text' => $cbt2Db['running_text']],
                (string)($cbt2Role ?? 'admin')
            );
        }
        $cbt2Db['running_text'] = [];
        cbt2SaveDb($cbt2Db);
        $cbt2FlashMsg = 'Teks berjalan berhasil dikosongkan dan diarsipkan.';
    }
}

$rawPosts = array_values($cbt2Db['post'] ?? []);
usort($rawPosts, static function (array $a, array $b): int {
    $cmp = strcmp((string)($b['tanggal'] ?? ''), (string)($a['tanggal'] ?? ''));
    if ($cmp !== 0) {
        return $cmp;
    }
    return ((int)($b['id_post'] ?? 0)) <=> ((int)($a['id_post'] ?? 0));
});
$allComments = array_values($cbt2Db['post_comments'] ?? []);
$runningText = trim((string)($cbt2Db['running_text'][0]['text'] ?? ''));

$profileById = [];
foreach (($cbt2Db['users_profile'] ?? []) as $prof) {
    if (isset($prof['id_user'])) {
        $profileById[(string)$prof['id_user']] = $prof;
    }
}
$userById = [];
foreach (($cbt2Db['users'] ?? []) as $uItem) {
    if (isset($uItem['id'])) {
        $userById[(string)$uItem['id']] = $uItem;
    }
}

$resolveAuthor = static function (int $userId, int $groupId) use ($profileById, $userById): array {
    $prof = $profileById[(string)$userId] ?? null;
    $usr = $userById[(string)$userId] ?? null;
    $name = trim((string)($prof['nama_lengkap'] ?? ''));
    if ($name === '' && is_array($usr)) {
        $name = trim((string)($usr['first_name'] ?? '') . ' ' . (string)($usr['last_name'] ?? ''));
    }
    if ($name === '') {
        $name = $groupId === 2 ? 'Guru' : ($groupId === 3 ? 'Siswa' : 'Administrator');
    }
    $roleLabel = trim((string)($prof['jabatan'] ?? ''));
    if ($roleLabel === '') {
        $roleLabel = $groupId === 1 ? 'Administrator' : ($groupId === 2 ? 'Guru / Pengawas' : 'Peserta Didik');
    }
    $words = preg_split('/\s+/', $name) ?: ['AD'];
    $initials = count($words) === 1
        ? strtoupper(substr($words[0], 0, 2))
        : strtoupper(substr($words[0], 0, 1) . substr($words[1], 0, 1));
    return ['name' => $name, 'role' => $roleLabel, 'initials' => $initials !== '' ? $initials : 'AD'];
};

$countAll = 0;
$countGuru = 0;
$countSiswa = 0;
foreach ($rawPosts as $pRow) {
    $k = $cbt2NormalizeKepada((string)($pRow['kepada'] ?? 'all'));
    if ($k === 'guru') {
        $countGuru++;
    } elseif ($k === 'siswa') {
        $countSiswa++;
    } else {
        $countAll++;
    }
}

$heroStatsRight = '<div class="grid grid-cols-3 gap-2">'
    . '<div class="rounded-xl bg-white/15 backdrop-blur-xs border border-white/25 px-3 py-2 text-center min-w-[78px]">'
    . '<div class="text-lg sm:text-xl font-extrabold tabular-nums text-white">' . count($rawPosts) . '</div>'
    . '<div class="text-[11px] font-medium text-amber-100">Pengumuman</div></div>'
    . '<div class="rounded-xl bg-white/15 backdrop-blur-xs border border-white/25 px-3 py-2 text-center min-w-[78px]">'
    . '<div class="text-lg sm:text-xl font-extrabold tabular-nums text-white">' . count($allComments) . '</div>'
    . '<div class="text-[11px] font-medium text-amber-100">Tanggapan</div></div>'
    . '<div class="rounded-xl bg-white/15 backdrop-blur-xs border border-white/25 px-3 py-2 text-center min-w-[78px]">'
    . '<div class="text-lg sm:text-xl font-extrabold text-white">' . ($runningText !== '' ? 'Aktif' : 'Kosong') . '</div>'
    . '<div class="text-[11px] font-medium text-amber-100">Running Text</div></div>'
    . '</div>';
?>
<div class="space-y-3">
  <?= cbt2RenderHero(
      'Pusat Pengumuman Ujian CBT 2',
      'Sampaikan informasi jadwal, tata tertib, koordinasi pengawas, serta teks berjalan langsung ke dasbor guru dan peserta didik.',
      'Ujian CBT 2 · Papan Informasi Portal',
      'from-amber-500 via-orange-500 to-rose-600',
      $heroStatsRight,
      'megaphone'
  ) ?>

  <?= cbt2RenderFlash($cbt2FlashMsg, $cbt2FlashType) ?>

  <!-- Running Text Preview + Editor -->
  <section class="rounded-xl border border-indigo-200 bg-white overflow-hidden shadow-xs cbt2-fade-up">
    <div class="bg-gradient-to-r from-slate-900 via-indigo-950 to-slate-900 px-4 py-3 text-white flex items-center gap-3">
      <div class="w-8 h-8 rounded-lg bg-amber-400/20 border border-amber-300/30 text-amber-300 flex items-center justify-center shrink-0">
        <i data-lucide="radio" class="w-4 h-4"></i>
      </div>
      <div class="min-w-0 flex-1">
        <div class="text-[11px] font-semibold text-indigo-200">
          Pratinjau Teks Berjalan Portal · <?= $runningText !== '' ? 'Aktif di Dasbor' : 'Belum Diatur' ?>
        </div>
        <p class="text-xs sm:text-sm font-medium text-white truncate mt-0.5">
          <?= $runningText !== '' ? e($runningText) : 'Belum ada teks berjalan. Tambahkan informasi singkat agar tampil di dasbor peserta.' ?>
        </p>
      </div>
    </div>

    <?php if ($cbt2IsAdmin): ?>
      <div class="p-3 sm:p-3.5 bg-gradient-to-r from-indigo-50/40 via-white to-sky-50/40 flex flex-col sm:flex-row gap-2 items-stretch sm:items-center">
        <form method="post" class="flex-1 flex flex-col sm:flex-row gap-2 items-stretch sm:items-center">
          <input type="hidden" name="cbt2_action" value="save_running">
          <input type="text" name="running_text" value="<?= e($runningText) ?>" placeholder="Contoh: Harap login 15 menit sebelum ujian dimulai dan siapkan kartu peserta..." class="flex-1 px-3 py-2 text-xs sm:text-sm bg-white border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-indigo-500">
          <button type="submit" class="px-3.5 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold rounded-xl inline-flex items-center justify-center gap-1.5 transition-colors cursor-pointer whitespace-nowrap shrink-0">
            <i data-lucide="check" class="w-3.5 h-3.5"></i>
            <span>Simpan Running Text</span>
          </button>
        </form>
        <?php if ($runningText !== ''): ?>
          <form method="post" class="shrink-0">
            <input type="hidden" name="cbt2_action" value="clear_running">
            <button type="submit" class="w-full sm:w-auto px-3 py-2 text-xs font-semibold text-slate-700 bg-slate-100 hover:bg-slate-200 rounded-xl transition-colors cursor-pointer whitespace-nowrap shrink-0">
              Kosongkan
            </button>
          </form>
        <?php endif; ?>
      </div>
    <?php endif; ?>
  </section>

  <!-- Grid Utama: Composer + Feed -->
  <div class="grid grid-cols-1 <?= $cbt2IsStaff ? 'lg:grid-cols-12' : '' ?> gap-3 items-start">
    <?php if ($cbt2IsStaff): ?>
      <section class="lg:col-span-5 bg-white border border-teal-200 rounded-xl overflow-hidden shadow-xs cbt2-fade-up">
        <div class="bg-gradient-to-r from-teal-600 via-emerald-600 to-cyan-600 px-4 py-3 text-white flex items-center gap-2.5">
          <div class="w-8 h-8 rounded-lg bg-white/15 border border-white/25 flex items-center justify-center shrink-0">
            <i data-lucide="send" class="w-4 h-4 text-white"></i>
          </div>
          <div>
            <h3 class="font-display text-sm font-bold text-white">Tulis Pengumuman Baru</h3>
            <p class="text-[11px] text-emerald-50">Pilih sasaran penerima dan publikasikan ke portal</p>
          </div>
        </div>

        <form method="post" id="cbt2ComposeForm" class="p-3 sm:p-3.5 space-y-3">
          <input type="hidden" name="cbt2_action" value="add_post">
          <input type="hidden" name="kepada" id="cbt2ComposeKepada" value="all">

          <div class="space-y-2">
            <label class="block text-xs font-semibold text-slate-700">Sasaran Pengumuman</label>
            <div class="grid grid-cols-3 gap-2">
              <button type="button" data-cbt2-audience-btn="all" onclick="cbt2SetAudience('all')" class="px-3 py-2 text-xs font-semibold rounded-xl border inline-flex items-center justify-center gap-1.5 transition-all cursor-pointer whitespace-nowrap shrink-0 bg-indigo-600 text-white border-indigo-600 shadow-xs">
                <i data-lucide="users" class="w-3.5 h-3.5 shrink-0"></i>
                <span>Semua</span>
              </button>
              <button type="button" data-cbt2-audience-btn="guru" onclick="cbt2SetAudience('guru')" class="px-3 py-2 text-xs font-semibold rounded-xl border inline-flex items-center justify-center gap-1.5 transition-all cursor-pointer whitespace-nowrap shrink-0 bg-emerald-50/60 text-emerald-800 border-emerald-200 hover:bg-emerald-100/70">
                <i data-lucide="user-check" class="w-3.5 h-3.5 shrink-0"></i>
                <span>Guru</span>
              </button>
              <button type="button" data-cbt2-audience-btn="siswa" onclick="cbt2SetAudience('siswa')" class="px-3 py-2 text-xs font-semibold rounded-xl border inline-flex items-center justify-center gap-1.5 transition-all cursor-pointer whitespace-nowrap shrink-0 bg-amber-50/60 text-amber-800 border-amber-200 hover:bg-amber-100/70">
                <i data-lucide="graduation-cap" class="w-3.5 h-3.5 shrink-0"></i>
                <span>Siswa</span>
              </button>
            </div>
          </div>

          <div class="space-y-1.5">
            <label class="block text-xs font-semibold text-slate-700">Template Cepat</label>
            <div class="flex flex-wrap gap-1.5">
              <button type="button" onclick="cbt2ApplyTemplate('siswa', 'Peserta ujian diharapkan masuk portal CBT 2 minimal 15 menit sebelum sesi dimulai. Token ujian akan dibagikan pengawas ruang tepat sebelum sesi dibuka.')" class="px-2.5 py-1.5 text-[11px] font-medium text-slate-700 bg-slate-100 hover:bg-amber-50 hover:text-amber-800 border border-slate-200 hover:border-amber-200 rounded-lg transition-colors cursor-pointer whitespace-nowrap shrink-0">
                Jadwal &amp; Token Ujian
              </button>
              <button type="button" onclick="cbt2ApplyTemplate('siswa', 'Selama ujian berlangsung, peserta dilarang berpindah tab, membuka jendela lain, atau menggunakan split-screen. Pastikan koneksi internet dan baterai perangkat dalam kondisi stabil.')" class="px-2.5 py-1.5 text-[11px] font-medium text-slate-700 bg-slate-100 hover:bg-amber-50 hover:text-amber-800 border border-slate-200 hover:border-amber-200 rounded-lg transition-colors cursor-pointer whitespace-nowrap shrink-0">
                Tata Tertib CBT
              </button>
              <button type="button" onclick="cbt2ApplyTemplate('guru', 'Mohon Bapak/Ibu Guru dan Pengawas memeriksa daftar ruang, sesi, serta memastikan status siswa pada panel Status Siswa sebelum mengaktifkan jadwal ujian hari ini.')" class="px-2.5 py-1.5 text-[11px] font-medium text-slate-700 bg-slate-100 hover:bg-amber-50 hover:text-amber-800 border border-slate-200 hover:border-amber-200 rounded-lg transition-colors cursor-pointer whitespace-nowrap shrink-0">
                Koordinasi Pengawas
              </button>
            </div>
          </div>

          <div class="space-y-1.5">
            <label class="block text-xs font-semibold text-slate-700">Isi Pengumuman</label>
            <textarea name="text" id="cbt2ComposeText" required rows="4" placeholder="Tulis pengumuman jadwal ujian, informasi ruang, atau himbauan penting..." class="w-full px-3.5 py-2.5 text-sm bg-slate-50/70 focus:bg-white border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-teal-500 leading-relaxed"></textarea>
          </div>

          <div class="flex items-center justify-between gap-3 pt-1">
            <span class="text-[11px] text-slate-500">Target: <strong id="cbt2ComposeTargetLabel" class="text-slate-700">Semua Pengguna (Guru &amp; Siswa)</strong></span>
            <button type="submit" class="px-4 py-2.5 bg-gradient-to-r from-teal-600 to-emerald-600 hover:from-teal-700 hover:to-emerald-700 text-white text-xs font-semibold rounded-xl inline-flex items-center gap-2 shadow-xs transition-all cursor-pointer whitespace-nowrap shrink-0">
              <i data-lucide="send" class="w-3.5 h-3.5"></i>
              <span>Publikasikan</span>
            </button>
          </div>
        </form>
      </section>
    <?php endif; ?>

    <section class="<?= $cbt2IsStaff ? 'lg:col-span-7' : '' ?> space-y-3 cbt2-fade-up">
      <!-- Filter & Search -->
      <div class="bg-white border border-slate-200 rounded-xl p-3 shadow-xs">
        <div class="flex flex-wrap items-center justify-between gap-2.5">
          <div class="flex flex-wrap items-center gap-1 p-1 bg-slate-100 rounded-xl">
            <button type="button" data-cbt2-filter="semua" onclick="cbt2SetFilter('semua')" class="px-3 py-1.5 text-xs font-semibold rounded-lg transition-all cursor-pointer whitespace-nowrap shrink-0 tabular-nums bg-white text-slate-900 shadow-xs">
              Semua (<?= count($rawPosts) ?>)
            </button>
            <button type="button" data-cbt2-filter="all" onclick="cbt2SetFilter('all')" class="px-3 py-1.5 text-xs font-semibold rounded-lg transition-all cursor-pointer whitespace-nowrap shrink-0 tabular-nums text-slate-600 hover:text-slate-900">
              Umum (<?= $countAll ?>)
            </button>
            <button type="button" data-cbt2-filter="guru" onclick="cbt2SetFilter('guru')" class="px-3 py-1.5 text-xs font-semibold rounded-lg transition-all cursor-pointer whitespace-nowrap shrink-0 tabular-nums text-slate-600 hover:text-slate-900">
              Guru (<?= $countGuru ?>)
            </button>
            <button type="button" data-cbt2-filter="siswa" onclick="cbt2SetFilter('siswa')" class="px-3 py-1.5 text-xs font-semibold rounded-lg transition-all cursor-pointer whitespace-nowrap shrink-0 tabular-nums text-slate-600 hover:text-slate-900">
              Siswa (<?= $countSiswa ?>)
            </button>
          </div>

          <div class="relative flex-1 min-w-[200px]">
            <i data-lucide="search" class="w-3.5 h-3.5 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none"></i>
            <input type="text" id="cbt2PostSearch" oninput="cbt2ApplyFilters()" placeholder="Cari pengumuman atau pengirim..." class="w-full pl-8 pr-3 py-2 text-xs bg-slate-50 focus:bg-white border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-amber-500">
          </div>
        </div>
      </div>

      <?php if (count($rawPosts) === 0): ?>
        <div class="bg-white border border-dashed border-amber-300 rounded-xl p-4 text-center space-y-2">
          <div class="w-11 h-11 rounded-xl bg-gradient-to-br from-amber-500 to-orange-500 text-white mx-auto flex items-center justify-center shadow-xs">
            <i data-lucide="megaphone" class="w-5 h-5"></i>
          </div>
          <h3 class="font-display text-sm font-bold text-slate-900">Belum Ada Pengumuman</h3>
          <p class="text-xs text-slate-500 max-w-md mx-auto leading-relaxed">
            Publikasikan pengumuman pertama Anda melalui formulir di samping agar langsung terbaca oleh guru dan peserta ujian.
          </p>
        </div>
      <?php else: ?>
        <div id="cbt2FilterEmpty" class="hidden bg-white border border-slate-200 rounded-xl p-4 text-center space-y-2.5">
          <p class="text-xs text-slate-600">Tidak ada pengumuman yang cocok dengan pencarian atau filter sasaran saat ini.</p>
          <button type="button" onclick="cbt2ResetFilters()" class="px-3.5 py-1.5 text-xs font-semibold text-amber-800 bg-amber-50 hover:bg-amber-100 border border-amber-200 rounded-xl inline-flex items-center gap-1.5 cursor-pointer">
            <i data-lucide="rotate-ccw" class="w-3.5 h-3.5"></i>
            <span>Reset Filter</span>
          </button>
        </div>

        <div id="cbt2PostsList" class="space-y-3">
          <?php foreach ($rawPosts as $p):
            $idPost = (int)($p['id_post'] ?? 0);
            $targetKey = $cbt2NormalizeKepada((string)($p['kepada'] ?? 'all'));
            $theme = $cbt2AudienceTheme($targetKey);
            $author = $resolveAuthor((int)($p['dari'] ?? 1), (int)($p['dari_group'] ?? 1));
            $postComments = array_values(array_filter($allComments, static fn(array $c): bool => (int)($c['id_post'] ?? 0) === $idPost));
            $postTextVal = (string)($p['text'] ?? '');
            $searchBlob = strtolower($postTextVal . ' ' . $author['name'] . ' ' . $theme['label']);
          ?>
            <article class="cbt2-post-card bg-white border <?= e($theme['cardBorder']) ?> rounded-xl overflow-hidden shadow-xs transition-colors" data-audience="<?= e($targetKey) ?>" data-search="<?= e($searchBlob) ?>">
              <div class="h-1 w-full bg-gradient-to-r <?= e($theme['topBar']) ?>"></div>
              <div class="p-3 sm:p-3.5 space-y-3">
                <div class="flex items-start justify-between gap-3">
                  <div class="flex items-center gap-3 min-w-0">
                    <div class="w-10 h-10 rounded-xl bg-gradient-to-br <?= e($theme['avatarBg']) ?> text-white text-xs font-bold flex items-center justify-center shrink-0 shadow-xs">
                      <?= e($author['initials']) ?>
                    </div>
                    <div class="min-w-0">
                      <div class="font-display text-sm font-bold text-slate-900 truncate"><?= e($author['name']) ?></div>
                      <div class="flex flex-wrap items-center gap-x-2 gap-y-0.5 text-xs text-slate-500 mt-0.5 tabular-nums">
                        <span class="font-semibold <?= e($theme['metaAccent']) ?>"><?= e($theme['label']) ?></span>
                        <span aria-hidden="true">·</span>
                        <span><?= e((string)($p['tanggal'] ?? '-')) ?></span>
                        <span aria-hidden="true">·</span>
                        <span><?= count($postComments) ?> tanggapan</span>
                      </div>
                    </div>
                  </div>

                  <?php if ($cbt2IsStaff): ?>
                    <div class="flex items-center gap-1 shrink-0">
                      <button type="button" onclick="cbt2ToggleEdit(<?= $idPost ?>, true)" title="Edit pengumuman" class="p-2 text-slate-500 hover:text-indigo-700 hover:bg-indigo-50 rounded-lg transition-colors cursor-pointer">
                        <i data-lucide="edit-3" class="w-4 h-4"></i>
                      </button>
                      <button type="button" id="cbt2DelTrig-<?= $idPost ?>" onclick="cbt2ToggleDeleteConfirm(<?= $idPost ?>, true)" title="Hapus pengumuman" class="p-2 text-slate-500 hover:text-rose-600 hover:bg-rose-50 rounded-lg transition-colors cursor-pointer">
                        <i data-lucide="trash-2" class="w-4 h-4"></i>
                      </button>
                      <div id="cbt2DelBox-<?= $idPost ?>" class="hidden items-center gap-1 pl-1">
                        <form method="post">
                          <input type="hidden" name="cbt2_action" value="delete_post">
                          <input type="hidden" name="id_post" value="<?= $idPost ?>">
                          <button type="submit" class="px-2.5 py-1.5 text-[11px] font-semibold bg-rose-600 hover:bg-rose-700 text-white rounded-lg cursor-pointer whitespace-nowrap shrink-0">Hapus</button>
                        </form>
                        <button type="button" onclick="cbt2ToggleDeleteConfirm(<?= $idPost ?>, false)" class="px-2 py-1.5 text-[11px] font-medium text-slate-600 hover:bg-slate-100 rounded-lg cursor-pointer">Batal</button>
                      </div>
                    </div>
                  <?php endif; ?>
                </div>

                <p id="cbt2BodyView-<?= $idPost ?>" class="text-sm text-slate-800 leading-relaxed"><?= nl2br(e($postTextVal)) ?></p>

                <?php if ($cbt2IsStaff): ?>
                  <form method="post" id="cbt2EditForm-<?= $idPost ?>" class="hidden p-4 rounded-xl border border-slate-200 <?= e($theme['softBg']) ?> space-y-3">
                    <input type="hidden" name="cbt2_action" value="edit_post">
                    <input type="hidden" name="id_post" value="<?= $idPost ?>">
                    <div class="flex flex-wrap items-center gap-2 text-xs">
                      <span class="font-semibold text-slate-700">Sasaran:</span>
                      <label class="inline-flex items-center gap-1.5 px-2.5 py-1 bg-white border border-slate-200 rounded-lg cursor-pointer">
                        <input type="radio" name="kepada" value="all"<?= $targetKey === 'all' ? ' checked' : '' ?>>
                        <span>Semua Pengguna</span>
                      </label>
                      <label class="inline-flex items-center gap-1.5 px-2.5 py-1 bg-white border border-slate-200 rounded-lg cursor-pointer">
                        <input type="radio" name="kepada" value="guru"<?= $targetKey === 'guru' ? ' checked' : '' ?>>
                        <span>Khusus Guru</span>
                      </label>
                      <label class="inline-flex items-center gap-1.5 px-2.5 py-1 bg-white border border-slate-200 rounded-lg cursor-pointer">
                        <input type="radio" name="kepada" value="siswa"<?= $targetKey === 'siswa' ? ' checked' : '' ?>>
                        <span>Khusus Siswa</span>
                      </label>
                    </div>
                    <textarea name="text" required rows="3" class="w-full px-3 py-2 text-sm bg-white border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-indigo-500"><?= e($postTextVal) ?></textarea>
                    <div class="flex items-center justify-end gap-2">
                      <button type="button" onclick="cbt2ToggleEdit(<?= $idPost ?>, false)" class="px-3.5 py-1.5 text-xs font-semibold text-slate-700 bg-white border border-slate-200 hover:bg-slate-50 rounded-lg cursor-pointer">Batal</button>
                      <button type="submit" class="px-3.5 py-1.5 text-xs font-semibold text-white bg-indigo-600 hover:bg-indigo-700 rounded-lg cursor-pointer">Simpan Perubahan</button>
                    </div>
                  </form>
                <?php endif; ?>

                <div class="pt-3.5 border-t border-slate-100 space-y-3">
                  <?php if (count($postComments) > 0): ?>
                    <div class="space-y-2">
                      <?php foreach ($postComments as $cm):
                        $idCm = (int)($cm['id_comment'] ?? 0);
                        $cmAuthor = $resolveAuthor((int)($cm['dari'] ?? 1), (int)($cm['dari_group'] ?? 1));
                        $canDelCm = $cbt2IsStaff || ((int)($cm['dari'] ?? 0) === $cbt2ActorId);
                      ?>
                        <div class="px-3.5 py-2.5 bg-slate-50/90 border border-slate-200/70 rounded-xl flex items-start justify-between gap-2 text-xs">
                          <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-x-1.5 gap-y-0.5 text-slate-500">
                              <span class="font-semibold text-slate-900"><?= e($cmAuthor['name']) ?></span>
                              <span aria-hidden="true">·</span>
                              <span><?= e($cmAuthor['role']) ?></span>
                              <span aria-hidden="true">·</span>
                              <span class="tabular-nums"><?= e((string)($cm['tanggal'] ?? '-')) ?></span>
                            </div>
                            <p class="text-slate-700 mt-1 leading-relaxed"><?= nl2br(e((string)($cm['text'] ?? ''))) ?></p>
                          </div>
                          <?php if ($canDelCm): ?>
                            <form method="post" class="shrink-0">
                              <input type="hidden" name="cbt2_action" value="delete_comment">
                              <input type="hidden" name="id_comment" value="<?= $idCm ?>">
                              <button type="submit" title="Hapus tanggapan" class="p-1 text-slate-400 hover:text-rose-600 rounded cursor-pointer">
                                <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                              </button>
                            </form>
                          <?php endif; ?>
                        </div>
                      <?php endforeach; ?>
                    </div>
                  <?php endif; ?>

                  <form method="post" class="flex items-center gap-2">
                    <input type="hidden" name="cbt2_action" value="add_comment">
                    <input type="hidden" name="id_post" value="<?= $idPost ?>">
                    <div class="relative flex-1">
                      <i data-lucide="message-square" class="w-3.5 h-3.5 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                      <input type="text" name="text" required placeholder="Tulis tanggapan atau balasan..." class="w-full pl-8 pr-3 py-2 text-xs bg-slate-50 focus:bg-white border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-teal-500">
                    </div>
                    <button type="submit" class="px-3.5 py-2 text-xs font-semibold bg-slate-900 hover:bg-slate-800 text-white rounded-xl inline-flex items-center gap-1.5 transition-colors cursor-pointer whitespace-nowrap shrink-0">
                      <i data-lucide="send" class="w-3.5 h-3.5"></i>
                      <span>Kirim</span>
                    </button>
                  </form>
                </div>
              </div>
            </article>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </section>
  </div>
</div>

<script>
  (function () {
    var activeFilter = 'semua';
    var audienceStyles = {
      all: {
        active: 'bg-indigo-600 text-white border-indigo-600 shadow-xs',
        idle: 'bg-indigo-50/60 text-indigo-800 border-indigo-200 hover:bg-indigo-100/70',
        label: 'Semua Pengguna (Guru & Siswa)'
      },
      guru: {
        active: 'bg-emerald-600 text-white border-emerald-600 shadow-xs',
        idle: 'bg-emerald-50/60 text-emerald-800 border-emerald-200 hover:bg-emerald-100/70',
        label: 'Khusus Guru & Pengawas'
      },
      siswa: {
        active: 'bg-amber-500 text-white border-amber-500 shadow-xs',
        idle: 'bg-amber-50/60 text-amber-800 border-amber-200 hover:bg-amber-100/70',
        label: 'Khusus Peserta Didik'
      }
    };

    window.cbt2SetAudience = function (val) {
      var input = document.getElementById('cbt2ComposeKepada');
      var lbl = document.getElementById('cbt2ComposeTargetLabel');
      if (input) input.value = val;
      if (lbl && audienceStyles[val]) lbl.textContent = audienceStyles[val].label;
      document.querySelectorAll('[data-cbt2-audience-btn]').forEach(function (btn) {
        var key = btn.getAttribute('data-cbt2-audience-btn');
        var cfg = audienceStyles[key];
        if (!cfg) return;
        btn.className = 'px-3 py-2 text-xs font-semibold rounded-xl border inline-flex items-center justify-center gap-1.5 transition-all cursor-pointer whitespace-nowrap shrink-0 ' + (key === val ? cfg.active : cfg.idle);
      });
    };

    window.cbt2ApplyTemplate = function (kepada, text) {
      window.cbt2SetAudience(kepada);
      var ta = document.getElementById('cbt2ComposeText');
      if (ta) {
        ta.value = text;
        ta.focus();
      }
    };

    window.cbt2SetFilter = function (val) {
      activeFilter = val;
      document.querySelectorAll('[data-cbt2-filter]').forEach(function (btn) {
        var key = btn.getAttribute('data-cbt2-filter');
        btn.className = 'px-3 py-1.5 text-xs font-semibold rounded-lg transition-all cursor-pointer whitespace-nowrap shrink-0 tabular-nums ' +
          (key === val ? 'bg-white text-slate-900 shadow-xs' : 'text-slate-600 hover:text-slate-900');
      });
      window.cbt2ApplyFilters();
    };

    window.cbt2ApplyFilters = function () {
      var searchEl = document.getElementById('cbt2PostSearch');
      var q = searchEl ? String(searchEl.value || '').trim().toLowerCase() : '';
      var cards = document.querySelectorAll('.cbt2-post-card');
      var visible = 0;
      cards.forEach(function (card) {
        var aud = card.getAttribute('data-audience') || 'all';
        var blob = card.getAttribute('data-search') || '';
        var matchAud = activeFilter === 'semua' || aud === activeFilter;
        var matchQ = q === '' || blob.indexOf(q) !== -1;
        if (matchAud && matchQ) {
          card.classList.remove('hidden');
          visible++;
        } else {
          card.classList.add('hidden');
        }
      });
      var emptyEl = document.getElementById('cbt2FilterEmpty');
      if (emptyEl) {
        emptyEl.classList.toggle('hidden', visible > 0 || cards.length === 0);
      }
    };

    window.cbt2ResetFilters = function () {
      var searchEl = document.getElementById('cbt2PostSearch');
      if (searchEl) searchEl.value = '';
      window.cbt2SetFilter('semua');
    };

    window.cbt2ToggleEdit = function (idPost, open) {
      var body = document.getElementById('cbt2BodyView-' + idPost);
      var form = document.getElementById('cbt2EditForm-' + idPost);
      if (body) body.classList.toggle('hidden', open);
      if (form) form.classList.toggle('hidden', !open);
    };

    window.cbt2ToggleDeleteConfirm = function (idPost, open) {
      var trig = document.getElementById('cbt2DelTrig-' + idPost);
      var box = document.getElementById('cbt2DelBox-' + idPost);
      if (trig) trig.classList.toggle('hidden', open);
      if (box) {
        box.classList.toggle('hidden', !open);
        box.classList.toggle('flex', open);
      }
    };
  })();
</script>
