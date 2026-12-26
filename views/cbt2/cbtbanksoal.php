<?php
declare(strict_types=1);

/**
 * Modul: Bank Soal Ujian CBT 2
 * Data Pengajar disinkronkan langsung dari menu Data Wali Kelas aplikasi utama.
 * Mendukung 5 Tipe Soal AKM, Rumus Matematika (KaTeX), Gambar Soal/Opsi, & Impor Dokumen.
 * File: views/cbt2/cbtbanksoal.php
 */

if (!is_array($cbt2Db['cbt_bank_soal'] ?? null)) {
    $cbt2Db['cbt_bank_soal'] = [];
}
if (!is_array($cbt2Db['cbt_soal'] ?? null)) {
    $cbt2Db['cbt_soal'] = [];
}
if (!is_array($cbt2Db['master_guru'] ?? null)) {
    $cbt2Db['master_guru'] = [];
}

if (!function_exists('cbt2SanitizeQuestionHtml')) {
    function cbt2SanitizeQuestionHtml(string $html): string
    {
        $raw = trim($html);
        if ($raw === '') {
            return '';
        }
        $raw = preg_replace('#<(script|style|iframe|object|embed|svg|form|noscript)[^>]*>[\s\S]*?</\1>#i', '', $raw) ?? $raw;
        $raw = preg_replace('#<(script|style|iframe|object|embed|input|button|meta|link)[^>]*/?>#i', '', $raw) ?? $raw;
        $raw = preg_replace('#<a\b[^>]*>\s*</a>#i', '', $raw) ?? $raw;
        $raw = preg_replace('/\s+on[a-z]+\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $raw) ?? $raw;
        $raw = preg_replace('/(href|src)\s*=\s*(?:"\s*(?:javascript|vbscript):[^"]*"|\'\s*(?:javascript|vbscript):[^\']*\')/i', '$1=""', $raw) ?? $raw;
        $raw = preg_replace_callback('/<img\b([^>]*)>/i', static function (array $m): string {
            $attrs = $m[1] ?? '';
            if (preg_match('/src\s*=\s*(?:"([^"]*)"|\'([^\']*)\')/i', $attrs, $sm) !== 1) {
                return '';
            }
            $src = trim((string)(($sm[1] ?? '') !== '' ? $sm[1] : ($sm[2] ?? '')));
            if (function_exists('normalizeMediaUrl')) {
                $src = normalizeMediaUrl($src);
            }
            $isSafe = preg_match('#^data:image/(png|jpeg|jpg|gif|webp|bmp);base64,[A-Za-z0-9+/=\s]+$#i', $src) === 1
                || preg_match('#^https?://[^\s"\']+$#i', $src) === 1
                || preg_match('#^/(?:assets|cbt2|api/media-library|public)/[^\s"\']+$#i', $src) === 1
                || preg_match('#^(?:\.?/)?(?:sekolahku/)?api\.php\?action=media_drive_file&id=[A-Za-z0-9_-]+$#i', $src) === 1;
            if (!$isSafe) {
                return '';
            }
            $alt = '';
            if (preg_match('/alt\s*=\s*(?:"([^"]*)"|\'([^\']*)\')/i', $attrs, $am) === 1) {
                $altText = ($am[1] ?? '') !== '' ? $am[1] : ($am[2] ?? '');
                $alt = ' alt="' . htmlspecialchars($altText, ENT_QUOTES, 'UTF-8') . '"';
            }
            $cleanSrc = htmlspecialchars((string)preg_replace('/\s+/', '', $src), ENT_QUOTES, 'UTF-8');
            return '<img src="' . $cleanSrc . '"' . $alt . ' referrerpolicy="no-referrer" class="max-w-full h-auto rounded my-1" />';
        }, $raw) ?? $raw;

        return trim($raw);
    }
}

// =========================================================================
// 1. SINKRONISASI DATA PENGAJAR LANGSUNG DARI MENU DATA WALI KELAS
// =========================================================================
$mainWaliSource = (isset($state) && is_array($state) && is_array($state['homeroomTeachers'] ?? null) && count($state['homeroomTeachers']) > 0)
    ? $state
    : (class_exists('SchoolRepository') ? SchoolRepository::getStateForMenu('walikelas') : []);

if (
    (!is_array($mainWaliSource['homeroomTeachers'] ?? null) || count($mainWaliSource['homeroomTeachers']) === 0)
    && class_exists('Database')
    && Database::isJsonMode()
) {
    $masterShard = Database::readJsonShard('master');
    if (is_array($masterShard['homeroomTeachers'] ?? null) && count($masterShard['homeroomTeachers']) > 0) {
        $mainWaliSource['homeroomTeachers'] = $masterShard['homeroomTeachers'];
        if (!is_array($mainWaliSource['classes'] ?? null) || count($mainWaliSource['classes']) === 0) {
            $mainWaliSource['classes'] = is_array($masterShard['classes'] ?? null) ? $masterShard['classes'] : [];
        }
    }
}

$waliKelasGurus = [];
$hasMainHomeroomRows = is_array($mainWaliSource['homeroomTeachers'] ?? null) && count($mainWaliSource['homeroomTeachers']) > 0;

if ($hasMainHomeroomRows) {
    $mainClassesList = is_array($mainWaliSource['classes'] ?? null) ? $mainWaliSource['classes'] : [];
    $mainClassNameById = [];
    $mainClassNameByTeacher = [];
    foreach ($mainClassesList as $mc) {
        if (!is_array($mc)) {
            continue;
        }
        $mcId = trim((string)($mc['id'] ?? ''));
        $mcName = trim((string)($mc['name'] ?? ''));
        $mcHt = strtolower(trim((string)($mc['homeroomTeacher'] ?? '')));
        if ($mcId !== '' && $mcName !== '') {
            $mainClassNameById[$mcId] = $mcName;
        }
        if ($mcHt !== '' && $mcName !== '' && !isset($mainClassNameByTeacher[$mcHt])) {
            $mainClassNameByTeacher[$mcHt] = $mcName;
        }
    }

    $guruByNipMap = [];
    $guruByNameMap = [];
    $maxGuruId = 0;
    foreach ($cbt2Db['master_guru'] as $gr) {
        if (!is_array($gr)) {
            continue;
        }
        $gid = (int)($gr['id_guru'] ?? 0);
        if ($gid > $maxGuruId) {
            $maxGuruId = $gid;
        }
        $nipKey = strtolower(trim((string)($gr['nip'] ?? '')));
        $nameKey = strtolower(trim((string)($gr['nama_guru'] ?? '')));
        if ($nipKey !== '' && $nipKey !== '-') {
            $guruByNipMap[$nipKey] = $gr;
        }
        if ($nameKey !== '') {
            $guruByNameMap[$nameKey] = $gr;
        }
    }

    $addedNewGuru = false;
    $seenWaliIds = [];
    foreach ($mainWaliSource['homeroomTeachers'] as $ht) {
        if (!is_array($ht)) {
            continue;
        }
        $statusVal = trim((string)($ht['status'] ?? 'Aktif'));
        if ($statusVal !== '' && strcasecmp($statusVal, 'Aktif') !== 0) {
            continue;
        }
        $htName = trim((string)($ht['name'] ?? ''));
        if ($htName === '') {
            continue;
        }
        $htNip = trim((string)($ht['nip'] ?? ''));
        $htNipKey = strtolower($htNip);
        $htNameKey = strtolower($htName);

        $matchedGuru = ($htNipKey !== '' && $htNipKey !== '-') ? ($guruByNipMap[$htNipKey] ?? null) : null;
        if ($matchedGuru === null) {
            $matchedGuru = $guruByNameMap[$htNameKey] ?? null;
        }
        if ($matchedGuru === null) {
            $maxGuruId++;
            $newGid = $maxGuruId;
            $matchedGuru = [
                'id_guru' => $newGid,
                'id_user' => 0,
                'nip' => $htNip,
                'nama_guru' => $htName,
                'email' => trim((string)($ht['email'] ?? '')),
                'kode_guru' => sprintf('G%02d', $newGid),
                'username' => 'guru' . $newGid,
                'password' => '',
                'no_hp' => trim((string)($ht['phone'] ?? '')),
                'tgs_tambahan' => 'Wali Kelas',
                'status_aktif' => 'Aktif',
                'foto' => '/cbt2/img/guru.png',
            ];
            $cbt2Db['master_guru'][] = $matchedGuru;
            $cbt2GuruMap[(string)$newGid] = $matchedGuru;
            $guruByNameMap[$htNameKey] = $matchedGuru;
            if ($htNipKey !== '' && $htNipKey !== '-') {
                $guruByNipMap[$htNipKey] = $matchedGuru;
            }
            $addedNewGuru = true;
        }

        $gid = (int)($matchedGuru['id_guru'] ?? 0);
        if ($gid <= 0 || isset($seenWaliIds[$gid])) {
            continue;
        }
        $seenWaliIds[$gid] = true;

        $htClassId = trim((string)($ht['classId'] ?? ''));
        $kelasLabel = $htClassId !== ''
            ? ($mainClassNameById[$htClassId] ?? '')
            : ($mainClassNameByTeacher[$htNameKey] ?? '');
        $specialty = trim((string)($ht['subjectSpecialty'] ?? ''));

        $metaParts = [];
        if ($specialty !== '' && $specialty !== '-' && strcasecmp($specialty, 'Umum') !== 0) {
            $metaParts[] = 'Pengajar ' . $specialty;
        }
        if ($kelasLabel !== '') {
            $metaParts[] = 'Kelas ' . $kelasLabel;
        }
        $extraMeta = count($metaParts) > 0 ? implode(' · ', $metaParts) : 'Pengajar';

        $waliKelasGurus[] = [
            'id_guru' => $gid,
            'nama_guru' => $htName,
            'kelas_names' => $kelasLabel !== '' ? [$kelasLabel] : [],
            'label' => $htName . ' (' . $extraMeta . ')',
        ];
    }
    if ($addedNewGuru) {
        cbt2SaveDb($cbt2Db);
    }
}

// Fallback apabila Data Wali Kelas belum diisi sama sekali
if (count($waliKelasGurus) === 0) {
    $waliKelasMap = [];
    $activeTpId = (int)($cbt2ActiveTp['id_tp'] ?? 0);
    $kelasByIdMap = [];
    foreach (($cbt2Db['master_kelas'] ?? []) as $mk) {
        $kid = (int)($mk['id_kelas'] ?? 0);
        if ($kid > 0) {
            $kelasByIdMap[$kid] = $mk;
        }
        $gid = (int)($mk['guru_id'] ?? 0);
        $namaKelas = trim((string)($mk['nama_kelas'] ?? ''));
        if ($gid > 0) {
            if (!isset($waliKelasMap[$gid])) {
                $waliKelasMap[$gid] = [];
            }
            if ($namaKelas !== '' && !in_array($namaKelas, $waliKelasMap[$gid], true)) {
                $waliKelasMap[$gid][] = $namaKelas;
            }
        }
    }
    $jabatanList = is_array($cbt2Db['jabatan_guru'] ?? null) ? $cbt2Db['jabatan_guru'] : [];
    $waliJabatanActive = array_filter(
        $jabatanList,
        static fn($jg): bool => (int)($jg['id_jabatan'] ?? 0) === 4 && ($activeTpId === 0 || (int)($jg['id_tp'] ?? 0) === $activeTpId)
    );
    $waliJabatanSource = count($waliJabatanActive) > 0
        ? $waliJabatanActive
        : array_filter($jabatanList, static fn($jg): bool => (int)($jg['id_jabatan'] ?? 0) === 4);
    foreach ($waliJabatanSource as $jg) {
        $gid = (int)($jg['id_guru'] ?? 0);
        if ($gid <= 0) {
            continue;
        }
        if (!isset($waliKelasMap[$gid])) {
            $waliKelasMap[$gid] = [];
        }
        $kId = (int)($jg['id_kelas'] ?? 0);
        $namaKelas = isset($kelasByIdMap[$kId]) ? trim((string)($kelasByIdMap[$kId]['nama_kelas'] ?? '')) : '';
        if ($namaKelas !== '' && !in_array($namaKelas, $waliKelasMap[$gid], true)) {
            $waliKelasMap[$gid][] = $namaKelas;
        }
    }
    foreach ($cbt2Db['master_guru'] as $gr) {
        $gid = (int)($gr['id_guru'] ?? 0);
        if ($gid <= 0) {
            continue;
        }
        $hasTgs = stripos((string)($gr['tgs_tambahan'] ?? ''), 'wali kelas') !== false;
        if (!array_key_exists($gid, $waliKelasMap) && !$hasTgs) {
            continue;
        }
        $kelasNames = $waliKelasMap[$gid] ?? [];
        $namaGuru = trim((string)($gr['nama_guru'] ?? '-'));
        $waliKelasGurus[] = [
            'id_guru' => $gid,
            'nama_guru' => $namaGuru,
            'kelas_names' => $kelasNames,
            'label' => count($kelasNames) > 0
                ? ($namaGuru . ' (Pengajar · Kelas ' . implode(', ', $kelasNames) . ')')
                : ($namaGuru . ' (Pengajar)'),
        ];
    }
}

$waliGuruOptionIds = [];
foreach ($waliKelasGurus as $wkg) {
    $waliGuruOptionIds[(int)$wkg['id_guru']] = $wkg;
}

// =========================================================================
// 2. HANDLER POST (CREATE/EDIT BANK, DELETE BANK, CRUD SOAL, IMPOR DOKUMEN)
// =========================================================================
$cbt2PostManageBankId = 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $cbt2IsStaff) {
    $action = (string)($_POST['cbt2_action'] ?? '');

    if ($action === 'save_bank') {
        $editId = (int)($_POST['id_bank'] ?? 0);
        $kode = strtoupper(trim((string)($_POST['bank_kode'] ?? '')));
        $nama = trim((string)($_POST['bank_nama'] ?? ''));
        $mapelId = (int)($_POST['bank_mapel_id'] ?? 0);
        $jenisId = (int)($_POST['bank_jenis_id'] ?? 3);
        $postedGuruId = (int)($_POST['bank_guru_id'] ?? 0);
        $guruId = $postedGuruId > 0
            ? $postedGuruId
            : (count($waliKelasGurus) > 0 ? (int)$waliKelasGurus[0]['id_guru'] : 1);
        $level = trim((string)($_POST['bank_level'] ?? '7')) ?: '7';
        $opsi = max(3, min(5, (int)($_POST['opsi'] ?? 4)));
        $kkm = max(0, min(100, (int)($_POST['kkm'] ?? 75)));
        $status = (int)($_POST['status'] ?? 1) === 1 ? 1 : 0;

        $hasBobotInputs = isset($_POST['bobot_pg']) || isset($_POST['bobot_kompleks']) || isset($_POST['bobot_jodohkan']) || isset($_POST['bobot_isian']) || isset($_POST['bobot_esai']);
        $bPg = max(0, min(100, (int)($_POST['bobot_pg'] ?? 50)));
        $bKomp = max(0, min(100, (int)($_POST['bobot_kompleks'] ?? 15)));
        $bJodoh = max(0, min(100, (int)($_POST['bobot_jodohkan'] ?? 15)));
        $bIsian = max(0, min(100, (int)($_POST['bobot_isian'] ?? 10)));
        $bEsai = max(0, min(100, (int)($_POST['bobot_esai'] ?? 10)));

        $rawKelas = is_array($_POST['bank_kelas'] ?? null) ? $_POST['bank_kelas'] : [];
        $bankKelas = array_values(array_unique(array_filter(array_map('intval', $rawKelas), static fn(int $v): bool => $v > 0)));
        if (count($bankKelas) === 0) {
            $lvlKey = cbt2ParseLevelKey($level);
            foreach (($cbt2Db['master_kelas'] ?? []) as $mk) {
                if (cbt2ParseLevelKey((string)($mk['level_id'] ?? ($mk['nama_kelas'] ?? ''))) === $lvlKey) {
                    $bankKelas[] = (int)$mk['id_kelas'];
                }
            }
            if (count($bankKelas) === 0) {
                foreach (($cbt2Db['master_kelas'] ?? []) as $mk) {
                    if ((int)($mk['id_kelas'] ?? 0) > 0) {
                        $bankKelas[] = (int)$mk['id_kelas'];
                    }
                }
            }
        }

        $nowTs = date('Y-m-d H:i:s');
        if ($kode === '') {
            $kode = 'BANK-' . ($editId > 0 ? $editId : cbt2NextId($cbt2Db['cbt_bank_soal'], 'id_bank'));
        }
        if ($nama === '') {
            $nama = $kode;
        }

        if ($editId > 0) {
            foreach ($cbt2Db['cbt_bank_soal'] as &$bk) {
                if ((int)($bk['id_bank'] ?? 0) === $editId) {
                    $bk['bank_kode'] = $kode;
                    $bk['bank_nama'] = $nama;
                    $bk['bank_mapel_id'] = $mapelId;
                    $bk['bank_jenis_id'] = $jenisId;
                    $bk['bank_guru_id'] = $guruId;
                    $bk['bank_level'] = $level;
                    $bk['bank_kelas'] = $bankKelas;
                    $bk['opsi'] = $opsi;
                    $bk['kkm'] = $kkm;
                    $bk['status'] = $status;
                    if ($hasBobotInputs) {
                        $bk['bobot_pg'] = $bPg;
                        $bk['bobot_kompleks'] = $bKomp;
                        $bk['bobot_jodohkan'] = $bJodoh;
                        $bk['bobot_isian'] = $bIsian;
                        $bk['bobot_esai'] = $bEsai;
                    }
                    $bk['date'] = $nowTs;
                    break;
                }
            }
            unset($bk);
            $cbt2FlashMsg = 'Bank soal dan bobot nilai berhasil diperbarui.';
        } else {
            $newId = cbt2NextId($cbt2Db['cbt_bank_soal'], 'id_bank');
            $cbt2Db['cbt_bank_soal'][] = [
                'id_bank' => $newId,
                'bank_jenis_id' => $jenisId,
                'bank_kode' => $kode,
                'bank_level' => $level,
                'bank_kelas' => $bankKelas,
                'bank_mapel_id' => $mapelId,
                'bank_jurusan_id' => 0,
                'bank_guru_id' => $guruId,
                'bank_nama' => $nama,
                'kkm' => $kkm,
                'jml_soal' => 0,
                'jml_esai' => 0,
                'tampil_pg' => 0,
                'tampil_esai' => 0,
                'bobot_pg' => $hasBobotInputs ? $bPg : 50,
                'bobot_esai' => $hasBobotInputs ? $bEsai : 10,
                'opsi' => $opsi,
                'date' => $nowTs,
                'status' => $status,
                'soal_agama' => '-',
                'id_tp' => (int)($cbt2ActiveTp['id_tp'] ?? 3),
                'id_smt' => (int)($cbt2ActiveSmt['id_smt'] ?? 1),
                'deskripsi' => '',
                'jml_kompleks' => 0,
                'tampil_kompleks' => 0,
                'bobot_kompleks' => $hasBobotInputs ? $bKomp : 15,
                'jml_jodohkan' => 0,
                'tampil_jodohkan' => 0,
                'bobot_jodohkan' => $hasBobotInputs ? $bJodoh : 15,
                'jml_isian' => 0,
                'tampil_isian' => 0,
                'bobot_isian' => $hasBobotInputs ? $bIsian : 10,
                'status_soal' => 1,
            ];
            $cbt2FlashMsg = 'Bank soal dan bobot nilai berhasil disimpan.';
        }
        cbt2SaveDb($cbt2Db);
        $cbt2BankMap = cbt2IndexBy($cbt2Db['cbt_bank_soal'] ?? [], 'id_bank');
    } elseif ($action === 'delete_bank') {
        $idBank = (int)($_POST['id_bank'] ?? 0);
        $removedBank = array_values(array_filter(
            $cbt2Db['cbt_bank_soal'] ?? [],
            static fn($bk): bool => (int)($bk['id_bank'] ?? 0) === $idBank
        ));
        $removedSoals = array_values(array_filter(
            $cbt2Db['cbt_soal'] ?? [],
            static fn($s): bool => (int)($s['bank_id'] ?? 0) === $idBank
        ));
        if (count($removedBank) > 0 && function_exists('cbt2ArchiveDeleted')) {
            $bkTitle = trim((string)($removedBank[0]['bank_nama'] ?? ($removedBank[0]['bank_kode'] ?? ('Bank Soal #' . $idBank))));
            cbt2ArchiveDeleted(
                'CBT 2 - Bank Soal',
                $bkTitle,
                'Kode: ' . (string)($removedBank[0]['bank_kode'] ?? '-') . ' (' . count($removedSoals) . ' soal)',
                ['cbt_bank_soal' => $removedBank, 'cbt_soal' => $removedSoals],
                (string)($cbt2UserRole ?? 'admin')
            );
        }
        $cbt2Db['cbt_bank_soal'] = array_values(array_filter(
            $cbt2Db['cbt_bank_soal'],
            static fn($bk): bool => (int)($bk['id_bank'] ?? 0) !== $idBank
        ));
        $cbt2Db['cbt_soal'] = array_values(array_filter(
            $cbt2Db['cbt_soal'],
            static fn($s): bool => (int)($s['bank_id'] ?? 0) !== $idBank
        ));
        cbt2SaveDb($cbt2Db);
        $cbt2BankMap = cbt2IndexBy($cbt2Db['cbt_bank_soal'] ?? [], 'id_bank');
        $cbt2FlashMsg = 'Bank soal beserta butir soalnya berhasil dipindahkan ke Arsip Data Terhapus.';
    } elseif ($action === 'save_soal') {
        $bankId = (int)($_POST['bank_id'] ?? 0);
        $cbt2PostManageBankId = $bankId;
        $soalId = (int)($_POST['id_soal'] ?? 0);
        $jenis = max(1, min(5, (int)($_POST['jenis'] ?? 1)));
        $soalText = cbt2SanitizeQuestionHtml(trim((string)($_POST['soal'] ?? '')));

        $normalizeImg = static function (string $raw): ?string {
            $val = trim($raw);
            if ($val === '') {
                return null;
            }
            if (function_exists('normalizeMediaUrl')) {
                $val = normalizeMediaUrl($val);
            }
            if (
                preg_match('#^data:image/(png|jpe?g|gif|webp|bmp|svg\+xml);base64,#i', $val) === 1
                || preg_match('#^https?://#i', $val) === 1
                || preg_match('#^api\.php\?[^\#]*action=media_drive_file&id=[A-Za-z0-9_-]{10,120}$#i', $val) === 1
                || str_starts_with($val, 'assets/')
                || str_starts_with($val, '/')
            ) {
                return $val;
            }
            return null;
        };

        $fileImg = $normalizeImg((string)($_POST['file'] ?? ''));
        $fileA = $normalizeImg((string)($_POST['file_a'] ?? ''));
        $fileB = $normalizeImg((string)($_POST['file_b'] ?? ''));
        $fileC = $normalizeImg((string)($_POST['file_c'] ?? ''));
        $fileD = $normalizeImg((string)($_POST['file_d'] ?? ''));
        $fileE = $normalizeImg((string)($_POST['file_e'] ?? ''));
        $tipeFile = null;
        if ($fileImg !== null) {
            if (preg_match('#^data:(image/[a-zA-Z0-9+.\-]+);base64,#', $fileImg, $mm) === 1) {
                $tipeFile = strtolower($mm[1]);
            } elseif (preg_match('#\.(png|jpe?g|gif|webp|bmp|svg)(\?|$)#i', $fileImg, $mm) === 1) {
                $ext = strtolower($mm[1]);
                $tipeFile = 'image/' . ($ext === 'jpg' ? 'jpeg' : ($ext === 'svg' ? 'svg+xml' : $ext));
            }
        }

        if ($bankId > 0 && ($soalText !== '' || $fileImg !== null)) {
            $bankObj = $cbt2BankMap[(string)$bankId] ?? [];
            $mapelId = (int)($bankObj['bank_mapel_id'] ?? 0);
            $isOpsiJenis = in_array($jenis, [1, 2], true);
            $opsiA = $isOpsiJenis ? cbt2SanitizeQuestionHtml(trim((string)($_POST['opsi_a'] ?? ''))) : '';
            $opsiB = $isOpsiJenis ? cbt2SanitizeQuestionHtml(trim((string)($_POST['opsi_b'] ?? ''))) : '';
            $opsiC = $isOpsiJenis ? cbt2SanitizeQuestionHtml(trim((string)($_POST['opsi_c'] ?? ''))) : '';
            $opsiD = $isOpsiJenis ? cbt2SanitizeQuestionHtml(trim((string)($_POST['opsi_d'] ?? ''))) : '';
            $opsiE = $isOpsiJenis ? cbt2SanitizeQuestionHtml(trim((string)($_POST['opsi_e'] ?? ''))) : '';
            if (!$isOpsiJenis) {
                $fileA = null;
                $fileB = null;
                $fileC = null;
                $fileD = null;
                $fileE = null;
            }

            $jawaban = '';
            if ($jenis === 1) {
                $jawaban = strtoupper(trim((string)($_POST['jawaban_pg'] ?? 'A')));
            } elseif ($jenis === 2) {
                $rawK = is_array($_POST['jawaban_kompleks'] ?? null) ? $_POST['jawaban_kompleks'] : ['A'];
                $cleanK = array_values(array_unique(array_map(static fn($x): string => strtoupper(trim((string)$x)), $rawK)));
                $jawaban = (string)json_encode(count($cleanK) > 0 ? $cleanK : ['A']);
            } elseif ($jenis === 3) {
                $lefts = is_array($_POST['jodoh_left'] ?? null) ? array_values($_POST['jodoh_left']) : [];
                $rights = is_array($_POST['jodoh_right'] ?? null) ? array_values($_POST['jodoh_right']) : [];
                $kiriArr = [];
                $kananArr = [];
                $leftIndexMap = [];
                $rightIndexMap = [];
                foreach ($lefts as $oldIdx => $lVal) {
                    $lk = trim((string)$lVal);
                    if ($lk !== '') {
                        $leftIndexMap[(string)$oldIdx] = (string)count($kiriArr);
                        $kiriArr[] = $lk;
                    }
                }
                foreach ($rights as $oldIdx => $rVal) {
                    $rk = trim((string)$rVal);
                    if ($rk !== '') {
                        $rightIndexMap[(string)$oldIdx] = (string)count($kananArr);
                        $kananArr[] = $rk;
                    }
                }
                $jMap = [];
                $rawMapDecoded = json_decode((string)($_POST['jodoh_map_json'] ?? ''), true);
                if (is_array($rawMapDecoded)) {
                    foreach ($rawMapDecoded as $oldK => $targets) {
                        $newK = $leftIndexMap[(string)$oldK] ?? null;
                        if ($newK === null || !is_array($targets)) {
                            continue;
                        }
                        $mappedTargets = [];
                        foreach ($targets as $oldR) {
                            $newR = $rightIndexMap[(string)$oldR] ?? null;
                            if ($newR !== null && !in_array($newR, $mappedTargets, true)) {
                                $mappedTargets[] = $newR;
                            }
                        }
                        if (count($mappedTargets) > 0) {
                            $jMap[$newK] = $mappedTargets;
                        }
                    }
                } elseif (count($kiriArr) > 0 && count($kananArr) > 0) {
                    $pairCount = min(count($kiriArr), count($kananArr));
                    for ($idxP = 0; $idxP < $pairCount; $idxP++) {
                        $jMap[(string)$idxP] = [(string)$idxP];
                    }
                }
                $jawaban = (string)json_encode([
                    'model' => '1',
                    'type' => '1',
                    'kiri' => $kiriArr,
                    'kanan' => $kananArr,
                    'jawaban' => $jMap,
                ], JSON_UNESCAPED_UNICODE);
            } elseif ($jenis === 4) {
                $jawaban = trim((string)($_POST['jawaban_isian'] ?? ''));
            } else {
                $jawaban = trim((string)($_POST['jawaban_esai'] ?? ''));
            }

            $nowSec = time();
            if ($soalId > 0) {
                foreach ($cbt2Db['cbt_soal'] as &$so) {
                    if ((int)($so['id_soal'] ?? 0) === $soalId) {
                        $so['jenis'] = $jenis;
                        $so['soal'] = $soalText;
                        $so['file'] = $fileImg;
                        $so['tipe_file'] = $tipeFile;
                        $so['opsi_a'] = $opsiA;
                        $so['opsi_b'] = $opsiB;
                        $so['opsi_c'] = $opsiC;
                        $so['opsi_d'] = $opsiD;
                        $so['opsi_e'] = $opsiE;
                        $so['file_a'] = $fileA;
                        $so['file_b'] = $fileB;
                        $so['file_c'] = $fileC;
                        $so['file_d'] = $fileD;
                        $so['file_e'] = $fileE;
                        $so['jawaban'] = $jawaban;
                        $so['tampilkan'] = isset($_POST['tampilkan']) ? 1 : 0;
                        $so['updated_on'] = $nowSec;
                        break;
                    }
                }
                unset($so);
                $cbt2FlashMsg = 'Butir soal berhasil diperbarui.';
            } else {
                $sameCount = count(array_filter(
                    $cbt2Db['cbt_soal'],
                    static fn($s): bool => (int)($s['bank_id'] ?? 0) === $bankId && (int)($s['jenis'] ?? 0) === $jenis
                ));
                $cbt2Db['cbt_soal'][] = [
                    'id_soal' => cbt2NextId($cbt2Db['cbt_soal'], 'id_soal'),
                    'bank_id' => $bankId,
                    'mapel_id' => $mapelId,
                    'jenis' => $jenis,
                    'nomor_soal' => $sameCount + 1,
                    'file' => $fileImg,
                    'file1' => null,
                    'tipe_file' => $tipeFile,
                    'soal' => $soalText,
                    'opsi_a' => $opsiA,
                    'opsi_b' => $opsiB,
                    'opsi_c' => $opsiC,
                    'opsi_d' => $opsiD,
                    'opsi_e' => $opsiE,
                    'file_a' => $fileA,
                    'file_b' => $fileB,
                    'file_c' => $fileC,
                    'file_d' => $fileD,
                    'file_e' => $fileE,
                    'jawaban' => $jawaban,
                    'created_on' => $nowSec,
                    'updated_on' => $nowSec,
                    'tampilkan' => isset($_POST['tampilkan']) ? 1 : 0,
                    'deskripsi' => '',
                    'kesulitan' => 2,
                    'timer' => 0,
                    'timer_menit' => 0,
                ];
                $cbt2FlashMsg = 'Soal berhasil disimpan.';
            }
            cbt2SyncBankQuestionCounts($cbt2Db, $bankId);
            cbt2SaveDb($cbt2Db);
        } else {
            $cbt2FlashMsg = 'Pertanyaan soal atau gambar soal wajib diisi.';
            $cbt2FlashType = 'error';
        }
    } elseif ($action === 'delete_soal') {
        $soalId = (int)($_POST['id_soal'] ?? 0);
        $bankId = (int)($_POST['bank_id'] ?? 0);
        $cbt2PostManageBankId = $bankId;
        $removedSoal = array_values(array_filter(
            $cbt2Db['cbt_soal'] ?? [],
            static fn($s): bool => (int)($s['id_soal'] ?? 0) === $soalId
        ));
        if (count($removedSoal) > 0 && function_exists('cbt2ArchiveDeleted')) {
            cbt2ArchiveDeleted(
                'CBT 2 - Butir Soal',
                'Soal #' . (string)($removedSoal[0]['nomor_soal'] ?? $soalId) . ' (Bank #' . ($bankId ?: (int)($removedSoal[0]['bank_id'] ?? 0)) . ')',
                mb_substr(trim(strip_tags((string)($removedSoal[0]['soal'] ?? ''))), 0, 120),
                ['cbt_soal' => $removedSoal],
                (string)($cbt2UserRole ?? 'admin')
            );
        }
        $cbt2Db['cbt_soal'] = array_values(array_filter(
            $cbt2Db['cbt_soal'],
            static fn($s): bool => (int)($s['id_soal'] ?? 0) !== $soalId
        ));
        if ($bankId > 0) {
            cbt2SyncBankQuestionCounts($cbt2Db, $bankId);
        }
        cbt2SaveDb($cbt2Db);
        $cbt2FlashMsg = 'Butir soal berhasil dipindahkan ke Arsip Data Terhapus.';
    } elseif ($action === 'import_doc') {
        $bankId = (int)($_POST['bank_id'] ?? 0);
        $importMode = (string)($_POST['import_mode'] ?? 'append') === 'replace' ? 'replace' : 'append';
        $itemsDecoded = json_decode((string)($_POST['items_json'] ?? '[]'), true);
        if ($bankId > 0 && isset($cbt2BankMap[(string)$bankId]) && is_array($itemsDecoded) && count($itemsDecoded) > 0) {
            $cbt2PostManageBankId = $bankId;
            $bankObj = $cbt2BankMap[(string)$bankId];
            $mapelId = (int)($bankObj['bank_mapel_id'] ?? 0);
            if ($importMode === 'replace') {
                $replacedSoals = array_values(array_filter(
                    $cbt2Db['cbt_soal'] ?? [],
                    static fn($s): bool => (int)($s['bank_id'] ?? 0) === $bankId
                ));
                if (count($replacedSoals) > 0 && function_exists('cbt2ArchiveDeleted')) {
                    cbt2ArchiveDeleted(
                        'CBT 2 - Impor Soal (Ganti Semua)',
                        (string)($bankObj['bank_nama'] ?? ($bankObj['bank_kode'] ?? ('Bank #' . $bankId))),
                        count($replacedSoals) . ' butir soal diganti melalui Impor Dokumen',
                        ['cbt_soal' => $replacedSoals],
                        (string)($cbt2UserRole ?? 'admin')
                    );
                }
                $cbt2Db['cbt_soal'] = array_values(array_filter(
                    $cbt2Db['cbt_soal'],
                    static fn($s): bool => (int)($s['bank_id'] ?? 0) !== $bankId
                ));
            }
            $countsByJenis = [1 => 0, 2 => 0, 3 => 0, 4 => 0, 5 => 0];
            foreach ($cbt2Db['cbt_soal'] as $ex) {
                if ((int)($ex['bank_id'] ?? 0) === $bankId) {
                    $ej = max(1, min(5, (int)($ex['jenis'] ?? 1)));
                    $countsByJenis[$ej]++;
                }
            }
            $nextSoalId = cbt2NextId($cbt2Db['cbt_soal'], 'id_soal');
            $nowSec = time();
            $importedCount = 0;
            foreach ($itemsDecoded as $item) {
                if (!is_array($item)) {
                    continue;
                }
                $j = max(1, min(5, (int)($item['jenis'] ?? 1)));
                $soalClean = cbt2SanitizeQuestionHtml((string)($item['soal'] ?? ''));
                if ($soalClean === '') {
                    continue;
                }
                $countsByJenis[$j]++;
                $cbt2Db['cbt_soal'][] = [
                    'id_soal' => $nextSoalId++,
                    'bank_id' => $bankId,
                    'mapel_id' => $mapelId,
                    'jenis' => $j,
                    'nomor_soal' => $countsByJenis[$j],
                    'file' => null,
                    'file1' => null,
                    'tipe_file' => null,
                    'soal' => $soalClean,
                    'opsi_a' => cbt2SanitizeQuestionHtml((string)($item['opsi_a'] ?? '')),
                    'opsi_b' => cbt2SanitizeQuestionHtml((string)($item['opsi_b'] ?? '')),
                    'opsi_c' => cbt2SanitizeQuestionHtml((string)($item['opsi_c'] ?? '')),
                    'opsi_d' => cbt2SanitizeQuestionHtml((string)($item['opsi_d'] ?? '')),
                    'opsi_e' => cbt2SanitizeQuestionHtml((string)($item['opsi_e'] ?? '')),
                    'file_a' => null,
                    'file_b' => null,
                    'file_c' => null,
                    'file_d' => null,
                    'file_e' => null,
                    'jawaban' => (string)($item['jawaban'] ?? ($j === 1 ? 'A' : ($j === 2 ? '["A"]' : ''))),
                    'created_on' => $nowSec,
                    'updated_on' => $nowSec,
                    'tampilkan' => 1,
                    'deskripsi' => '',
                    'kesulitan' => 2,
                    'timer' => 0,
                    'timer_menit' => 0,
                ];
                $importedCount++;
            }
            cbt2SyncBankQuestionCounts($cbt2Db, $bankId);
            cbt2SaveDb($cbt2Db);
            $cbt2FlashMsg = $importedCount . ' butir soal berhasil diimpor dari dokumen.';
        } else {
            $cbt2FlashMsg = 'Tidak ada butir soal valid untuk diimpor.';
            $cbt2FlashType = 'error';
        }
    }
}

// =========================================================================
// 3. DATA PREPARATION & METADATA
// =========================================================================
$banks = array_values($cbt2Db['cbt_bank_soal'] ?? []);
$soalList = array_values($cbt2Db['cbt_soal'] ?? []);
$jadwals = array_values($cbt2Db['cbt_jadwal'] ?? []);

$jenisMeta = [
    1 => ['label' => 'Pilihan Ganda', 'short' => 'PG', 'bar' => 'from-sky-500 to-cyan-400', 'dot' => 'bg-sky-500', 'header' => 'bg-gradient-to-r from-sky-50 via-cyan-50/70 to-white border-sky-200/80', 'text' => 'text-sky-700'],
    2 => ['label' => 'PG Kompleks', 'short' => 'Komp', 'bar' => 'from-violet-500 to-purple-400', 'dot' => 'bg-violet-500', 'header' => 'bg-gradient-to-r from-violet-50 via-purple-50/70 to-white border-violet-200/80', 'text' => 'text-violet-700'],
    3 => ['label' => 'Menjodohkan', 'short' => 'Jodoh', 'bar' => 'from-amber-500 to-orange-400', 'dot' => 'bg-amber-500', 'header' => 'bg-gradient-to-r from-amber-50 via-orange-50/70 to-white border-amber-200/80', 'text' => 'text-amber-700'],
    4 => ['label' => 'Isian Singkat', 'short' => 'Isian', 'bar' => 'from-emerald-500 to-teal-400', 'dot' => 'bg-emerald-500', 'header' => 'bg-gradient-to-r from-emerald-50 via-teal-50/70 to-white border-emerald-200/80', 'text' => 'text-emerald-700'],
    5 => ['label' => 'Uraian / Esai', 'short' => 'Esai', 'bar' => 'from-rose-500 to-pink-400', 'dot' => 'bg-rose-500', 'header' => 'bg-gradient-to-r from-rose-50 via-pink-50/70 to-white border-rose-200/80', 'text' => 'text-rose-700'],
];

$bankStripGradients = [
    'from-teal-500 via-cyan-500 to-sky-500',
    'from-indigo-500 via-violet-500 to-purple-500',
    'from-emerald-500 via-teal-500 to-cyan-500',
    'from-amber-500 via-orange-500 to-rose-500',
    'from-sky-500 via-blue-500 to-indigo-500',
    'from-rose-500 via-pink-500 to-fuchsia-500',
];
$bankIconGradients = [
    'from-teal-500 to-cyan-600',
    'from-indigo-500 to-violet-600',
    'from-emerald-500 to-teal-600',
    'from-amber-500 to-orange-600',
    'from-sky-500 to-blue-600',
    'from-rose-500 to-pink-600',
];

$soalStatsByBank = [];
$globalTypeCounts = [1 => 0, 2 => 0, 3 => 0, 4 => 0, 5 => 0];
foreach ($soalList as $s) {
    $bid = (string)($s['bank_id'] ?? '');
    $j = max(1, min(5, (int)($s['jenis'] ?? 1)));
    $globalTypeCounts[$j]++;
    if (!isset($soalStatsByBank[$bid])) {
        $soalStatsByBank[$bid] = ['total' => 0, 'counts' => [1 => 0, 2 => 0, 3 => 0, 4 => 0, 5 => 0]];
    }
    $soalStatsByBank[$bid]['total']++;
    $soalStatsByBank[$bid]['counts'][$j]++;
}

$scheduledBankIds = [];
foreach ($jadwals as $jw) {
    if ((int)($jw['status'] ?? 0) === 1) {
        $scheduledBankIds[(string)($jw['id_bank'] ?? '')] = true;
    }
}

$manageBankId = $cbt2PostManageBankId > 0 ? $cbt2PostManageBankId : (int)($_GET['bank_id'] ?? 0);
$managedBank = null;
if ($manageBankId > 0) {
    foreach ($banks as $bk) {
        if ((int)($bk['id_bank'] ?? 0) === $manageBankId) {
            $managedBank = $bk;
            break;
        }
    }
}

$editBankId = (int)($_GET['edit_bank'] ?? 0);
$editingBank = null;
if ($editBankId > 0) {
    foreach ($banks as $bk) {
        if ((int)($bk['id_bank'] ?? 0) === $editBankId) {
            $editingBank = $bk;
            break;
        }
    }
}

$editSoalId = (int)($_GET['edit_soal'] ?? 0);
$editingSoal = null;
if ($editSoalId > 0) {
    foreach ($soalList as $so) {
        if ((int)($so['id_soal'] ?? 0) === $editSoalId) {
            $editingSoal = $so;
            break;
        }
    }
}

$availableLevelSet = [];
foreach (($cbt2Db['level_kelas'] ?? []) as $lv) {
    $lVal = trim((string)($lv['level'] ?? ''));
    if ($lVal !== '') {
        $availableLevelSet[$lVal] = $lVal;
    }
}
foreach ($banks as $bk) {
    $lVal = trim((string)($bk['bank_level'] ?? ''));
    if ($lVal !== '') {
        $availableLevelSet[$lVal] = $lVal;
    }
}
$availableLevels = array_values($availableLevelSet);
sort($availableLevels, SORT_NATURAL);
if (count($availableLevels) === 0) {
    $availableLevels = ['7', '8', '9'];
}

$resolveGuruName = static function (int $gid) use ($cbt2GuruMap, $waliGuruOptionIds): string {
    if ($gid > 0) {
        $grName = trim((string)($cbt2GuruMap[(string)$gid]['nama_guru'] ?? ''));
        if ($grName !== '') {
            return $grName;
        }
        if (isset($waliGuruOptionIds[$gid])) {
            return (string)$waliGuruOptionIds[$gid]['nama_guru'];
        }
    }
    return '-';
};
?>
<div class="space-y-3">
  <?= cbt2RenderFlash($cbt2FlashMsg, $cbt2FlashType) ?>

  <?php if ($managedBank !== null):
    $bankSoals = array_values(array_filter(
        $soalList,
        static fn(array $s): bool => (int)($s['bank_id'] ?? 0) === $manageBankId
    ));
    $mp = $cbt2MapelMap[(string)($managedBank['bank_mapel_id'] ?? '')] ?? [];
    $pengajarNama = $resolveGuruName((int)($managedBank['bank_guru_id'] ?? 0));
    $bankCounts = $soalStatsByBank[(string)$manageBankId]['counts'] ?? [1 => 0, 2 => 0, 3 => 0, 4 => 0, 5 => 0];
    $totalInBank = count($bankSoals);
  ?>
    <!-- Header Banner Kelola Soal -->
    <section class="relative overflow-hidden rounded-xl bg-gradient-to-br from-indigo-600 via-teal-600 to-emerald-600 cbt2-animated-gradient text-white px-4 py-3.5 shadow-md cbt2-fade-up">
      <span aria-hidden="true" class="pointer-events-none absolute -top-14 -right-12 w-52 h-52 rounded-full bg-white/15 blur-2xl cbt2-float-orb"></span>
      <span aria-hidden="true" class="pointer-events-none absolute -bottom-16 left-1/3 w-60 h-60 rounded-full bg-cyan-300/20 blur-2xl cbt2-float-orb-reverse"></span>
      <div aria-hidden="true" class="pointer-events-none absolute inset-y-0 w-1/3 bg-gradient-to-r from-transparent via-white/15 to-transparent cbt2-shimmer-sweep"></div>

      <div class="relative flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div class="flex items-start gap-3 min-w-0">
          <a href="index.php?menu=ujian-cbt-2-cbtbanksoal"
             class="p-2.5 rounded-xl bg-white/15 hover:bg-white/25 border border-white/25 text-white transition-colors shrink-0"
             title="Kembali ke Daftar Bank Soal">
            <i data-lucide="arrow-left" class="w-4 h-4"></i>
          </a>
          <div class="min-w-0">
            <div class="text-xs font-medium text-teal-100 flex flex-wrap items-center gap-x-2 gap-y-0.5 tabular-nums">
              <span class="font-mono font-bold text-white"><?= e((string)($managedBank['bank_kode'] ?? '-')) ?></span>
              <span>·</span>
              <span><?= e((string)($mp['nama_mapel'] ?? 'Mata Pelajaran')) ?></span>
              <span>·</span>
              <span>Tingkat <?= e((string)($managedBank['bank_level'] ?? '-')) ?></span>
              <span>·</span>
              <span>TP <?= e((string)($cbt2ActiveTp['tahun'] ?? '-')) ?> (<?= e((string)($cbt2ActiveSmt['nama_smt'] ?? $cbt2ActiveSmt['smt'] ?? '-')) ?>)</span>
            </div>
            <h2 class="font-display text-xl sm:text-2xl font-bold tracking-tight mt-0.5 truncate">
              <?= e((string)($managedBank['bank_nama'] ?? '-')) ?>
            </h2>
            <p class="text-xs text-white/85 mt-1 tabular-nums">
              Pengajar: <?= e($pengajarNama) ?> · KKM <?= (int)($managedBank['kkm'] ?? 75) ?> · <?= (int)($managedBank['opsi'] ?? 4) ?> Opsi PG ·
              <strong class="text-white"><?= $totalInBank ?> Butir Soal</strong>
            </p>
          </div>
        </div>

        <?php if ($cbt2IsStaff): ?>
          <div class="flex flex-wrap items-center gap-2 shrink-0">
            <button type="button" id="cbt2OpenCreateSoalBtn"
                    class="px-4 py-2.5 bg-white text-teal-700 hover:bg-teal-50 text-xs font-bold rounded-xl shadow-md inline-flex items-center gap-1.5 transition-all hover:-translate-y-0.5 whitespace-nowrap shrink-0 cursor-pointer">
              <i data-lucide="plus" class="w-4 h-4"></i> Buat Soal Baru
            </button>
          </div>
        <?php endif; ?>
      </div>
    </section>

    <!-- Komposisi & Filter Tipe Soal AKM -->
    <section class="bg-white border border-slate-200 rounded-xl p-3 sm:p-3.5 shadow-xs space-y-3 cbt2-fade-up cbt2-stagger-1">
      <div class="flex flex-col md:flex-row md:items-center justify-between gap-3">
        <div>
          <h3 class="font-display text-sm font-bold text-slate-900">Komposisi &amp; Filter Tipe Soal AKM</h3>
          <p class="text-xs text-slate-500 mt-0.5 tabular-nums">
            Menampilkan <span id="cbt2SoalVisibleCount"><?= $totalInBank ?></span> dari <?= $totalInBank ?> butir soal
          </p>
        </div>
        <div class="relative w-full md:w-72">
          <i data-lucide="search" class="w-3.5 h-3.5 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none"></i>
          <input type="text" id="cbt2SoalSearchInput" placeholder="Cari isi soal atau kunci jawaban..."
                 class="w-full pl-8 pr-8 py-2 text-xs bg-slate-50 focus:bg-white border border-slate-200 focus:border-teal-400 rounded-xl outline-none transition-colors">
          <button type="button" id="cbt2SoalSearchClear" class="hidden absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 cursor-pointer">
            <i data-lucide="x" class="w-3.5 h-3.5"></i>
          </button>
        </div>
      </div>

      <div class="h-3 w-full bg-slate-100 rounded-full overflow-hidden flex">
        <?php if ($totalInBank === 0): ?>
          <div class="h-full w-full bg-slate-200/70"></div>
        <?php else: ?>
          <?php foreach ([1, 2, 3, 4, 5] as $jType):
            $cnt = $bankCounts[$jType];
            if ($cnt === 0) {
                continue;
            }
            $pct = ($cnt / $totalInBank) * 100;
          ?>
            <div style="width: <?= number_format($pct, 2, '.', '') ?>%"
                 class="h-full bg-gradient-to-r <?= $jenisMeta[$jType]['bar'] ?> cbt2-bar-grow"
                 title="<?= e($jenisMeta[$jType]['label']) ?>: <?= $cnt ?> soal"></div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>

      <div class="flex flex-wrap items-center gap-2">
        <button type="button" data-type="0"
                class="cbt2-type-tab px-3 py-1.5 rounded-xl text-xs font-semibold transition-all whitespace-nowrap shrink-0 cursor-pointer bg-slate-900 text-white shadow-sm">
          Semua (<?= $totalInBank ?>)
        </button>
        <?php foreach ([1, 2, 3, 4, 5] as $jType):
          $jm = $jenisMeta[$jType];
        ?>
          <button type="button" data-type="<?= $jType ?>" data-active-grad="<?= e($jm['bar']) ?>" data-dot="<?= e($jm['dot']) ?>"
                  class="cbt2-type-tab px-3 py-1.5 rounded-xl text-xs font-semibold transition-all inline-flex items-center gap-1.5 whitespace-nowrap shrink-0 cursor-pointer bg-slate-100 text-slate-700 hover:bg-slate-200">
            <span class="cbt2-tab-dot w-2 h-2 rounded-full <?= $jm['dot'] ?>"></span>
            <span><?= e($jm['label']) ?> (<?= $bankCounts[$jType] ?>)</span>
          </button>
        <?php endforeach; ?>
      </div>
    </section>

    <?php if ($totalInBank === 0): ?>
      <div class="bg-white border border-slate-200 rounded-xl p-4 text-center space-y-2 cbt2-fade-up">
        <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-teal-500 to-cyan-500 text-white flex items-center justify-center mx-auto shadow-sm">
          <i data-lucide="book-open" class="w-5 h-5"></i>
        </div>
        <h4 class="font-display text-sm font-bold text-slate-900">Belum ada butir soal pada bank ini</h4>
        <p class="text-xs text-slate-500">Klik tombol Buat Soal Baru di kanan atas untuk menambahkan butir soal.</p>
      </div>
    <?php else: ?>
      <div id="cbt2SoalListWrap" class="space-y-3">
        <?php foreach ($bankSoals as $idx => $s):
          $sid = (int)($s['id_soal'] ?? 0);
          $j = max(1, min(5, (int)($s['jenis'] ?? 1)));
          $jm = $jenisMeta[$j];
          $soalSafeHtml = cbt2SanitizeQuestionHtml((string)($s['soal'] ?? ''));
          $fileImg = function_exists('normalizeMediaUrl') ? normalizeMediaUrl((string)($s['file'] ?? '')) : trim((string)($s['file'] ?? ''));
          $fileOptA = function_exists('normalizeMediaUrl') ? normalizeMediaUrl((string)($s['file_a'] ?? '')) : trim((string)($s['file_a'] ?? ''));
          $fileOptB = function_exists('normalizeMediaUrl') ? normalizeMediaUrl((string)($s['file_b'] ?? '')) : trim((string)($s['file_b'] ?? ''));
          $fileOptC = function_exists('normalizeMediaUrl') ? normalizeMediaUrl((string)($s['file_c'] ?? '')) : trim((string)($s['file_c'] ?? ''));
          $fileOptD = function_exists('normalizeMediaUrl') ? normalizeMediaUrl((string)($s['file_d'] ?? '')) : trim((string)($s['file_d'] ?? ''));
          $fileOptE = function_exists('normalizeMediaUrl') ? normalizeMediaUrl((string)($s['file_e'] ?? '')) : trim((string)($s['file_e'] ?? ''));
          $kompKeys = [];
          $jodohData = null;
          if ($j === 2) {
              $decodedK = json_decode((string)($s['jawaban'] ?? '[]'), true);
              if (is_array($decodedK)) {
                  $kompKeys = array_map(static fn($v): string => strtoupper(trim((string)$v)), $decodedK);
              }
          } elseif ($j === 3) {
              $decodedJ = json_decode((string)($s['jawaban'] ?? '{}'), true);
              if (is_array($decodedJ)) {
                  $jodohData = $decodedJ;
              }
          }
          $plainSearch = strtolower(trim(
              strip_tags($soalSafeHtml . ' ' . (string)($s['opsi_a'] ?? '') . ' ' . (string)($s['opsi_b'] ?? '') . ' ' . (string)($s['opsi_c'] ?? '') . ' ' . (string)($s['opsi_d'] ?? '') . ' ' . (string)($s['opsi_e'] ?? '') . ' ' . (string)($s['jawaban'] ?? ''))
          ));
          $soalJsonAttr = htmlspecialchars((string)json_encode([
              'id_soal' => $sid,
              'bank_id' => $manageBankId,
              'jenis' => $j,
              'soal' => (string)($s['soal'] ?? ''),
              'file' => $fileImg,
              'opsi_a' => (string)($s['opsi_a'] ?? ''),
              'opsi_b' => (string)($s['opsi_b'] ?? ''),
              'opsi_c' => (string)($s['opsi_c'] ?? ''),
              'opsi_d' => (string)($s['opsi_d'] ?? ''),
              'opsi_e' => (string)($s['opsi_e'] ?? ''),
              'file_a' => $fileOptA,
              'file_b' => $fileOptB,
              'file_c' => $fileOptC,
              'file_d' => $fileOptD,
              'file_e' => $fileOptE,
              'jawaban' => (string)($s['jawaban'] ?? ''),
              'tampilkan' => (int)($s['tampilkan'] ?? 1),
          ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), ENT_QUOTES, 'UTF-8');
        ?>
          <article class="cbt2-soal-card bg-white border border-slate-200/90 hover:border-teal-300 rounded-xl overflow-hidden shadow-xs transition-all duration-200 hover:shadow-md cbt2-fade-up"
                   data-jenis="<?= $j ?>"
                   data-search="<?= e($plainSearch) ?>">
            <div class="px-4 py-2.5 border-b flex items-center justify-between gap-2.5 <?= $jm['header'] ?>">
              <div class="flex items-center gap-2 text-xs">
                <span class="w-6 h-6 rounded-lg bg-gradient-to-br <?= $jm['bar'] ?> text-white font-mono font-bold text-[11px] flex items-center justify-center shadow-xs tabular-nums">
                  <?= $idx + 1 ?>
                </span>
                <span class="font-semibold <?= $jm['text'] ?>"><?= e($jm['label']) ?></span>
                <span class="text-slate-300">·</span>
                <span class="text-slate-500 font-mono tabular-nums">No. <?= (int)($s['nomor_soal'] ?? ($idx + 1)) ?></span>
              </div>

              <?php if ($cbt2IsStaff): ?>
                <div class="flex items-center gap-1 shrink-0">
                  <button type="button" onclick="cbt2OpenSoalEdit(this)" data-soal="<?= $soalJsonAttr ?>"
                          class="px-2.5 py-1.5 rounded-lg text-xs font-medium text-slate-700 hover:text-teal-700 hover:bg-white/80 inline-flex items-center gap-1 transition-colors cursor-pointer" title="Edit Soal">
                    <i data-lucide="edit-2" class="w-3.5 h-3.5"></i>
                    <span>Edit</span>
                  </button>
                  <button type="button" onclick="cbt2ShowDeleteConfirm(this)"
                          class="cbt2-del-trigger p-1.5 rounded-lg text-rose-600 hover:bg-rose-50 transition-colors cursor-pointer" title="Hapus Soal">
                    <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                  </button>
                  <form method="post" action="index.php?menu=ujian-cbt-2-cbtbanksoal&bank_id=<?= $manageBankId ?>" class="cbt2-del-confirm hidden items-center gap-1">
                    <input type="hidden" name="cbt2_action" value="delete_soal">
                    <input type="hidden" name="bank_id" value="<?= $manageBankId ?>">
                    <input type="hidden" name="id_soal" value="<?= $sid ?>">
                    <button type="submit" class="px-2 py-1 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-[11px] font-semibold cursor-pointer">Hapus</button>
                    <button type="button" onclick="cbt2CancelDeleteConfirm(this)" class="px-2 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-600 text-[11px] font-semibold cursor-pointer">Batal</button>
                  </form>
                </div>
              <?php endif; ?>
            </div>

            <div class="p-3 sm:p-3.5 space-y-2.5">
              <?php $soalHasHtml = preg_match('/<[a-z][\s\S]*>/i', $soalSafeHtml) === 1; ?>
              <div class="cbt2-math-render text-sm text-slate-900 leading-relaxed <?= $soalHasHtml ? '' : 'whitespace-pre-line ' ?>[&_img]:max-h-52 [&_img]:rounded-lg [&_img]:my-1.5">
                <?= $soalHasHtml ? $soalSafeHtml : e((string)($s['soal'] ?? '')) ?>
              </div>

              <?php if ($fileImg !== ''): ?>
                <div class="pt-1">
                  <img src="<?= e($fileImg) ?>" alt="Gambar Stimulus Soal" referrerpolicy="no-referrer"
                       class="max-h-60 rounded-xl border border-slate-200 bg-slate-50 object-contain">
                </div>
              <?php endif; ?>

              <?php
                $optsWithContent = [];
                foreach (['A', 'B', 'C', 'D', 'E'] as $optL) {
                    $low = strtolower($optL);
                    $ov = trim((string)($s['opsi_' . $low] ?? ''));
                    $oimg = normalizeMediaUrl((string)($s['file_' . $low] ?? ''));
                    if ($ov !== '' || $oimg !== '') {
                        $optsWithContent[] = ['letter' => $optL, 'val' => $ov, 'img' => $oimg];
                    }
                }
              ?>
              <?php if (count($optsWithContent) > 0): ?>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 text-xs text-slate-700 pt-1">
                  <?php foreach ($optsWithContent as $oc):
                    $optL = $oc['letter'];
                    $ov = $oc['val'];
                    $oimg = $oc['img'];
                    $isAns = $j === 1
                        ? (strtoupper(trim((string)($s['jawaban'] ?? ''))) === $optL)
                        : ($j === 2 && in_array($optL, $kompKeys, true));
                    $optHasHtml = $ov !== '' && preg_match('/<[a-z][\s\S]*>/i', $ov) === 1;
                  ?>
                    <div class="px-3 py-2 rounded-xl border flex items-start gap-2 transition-colors <?= $isAns ? 'border-emerald-400 bg-gradient-to-r from-emerald-50 to-teal-50/70 font-semibold text-emerald-950' : 'border-slate-200 bg-slate-50/60' ?>">
                      <span class="font-mono font-bold shrink-0 <?= $isAns ? 'text-emerald-700' : 'text-slate-600' ?>"><?= $optL ?>.</span>
                      <div class="min-w-0 flex-1 space-y-1.5">
                        <?php if ($ov !== ''): ?>
                          <div class="cbt2-math-render min-w-0 [&_p]:inline [&_img]:max-h-24 [&_img]:rounded <?= $optHasHtml ? '' : 'whitespace-pre-line' ?>">
                            <?= $optHasHtml ? cbt2SanitizeQuestionHtml($ov) : e($ov) ?>
                          </div>
                        <?php endif; ?>
                        <?php if ($oimg !== ''): ?>
                          <img src="<?= e($oimg) ?>" alt="Gambar opsi <?= $optL ?>" referrerpolicy="no-referrer"
                               class="max-h-28 rounded-lg border border-slate-200 bg-white object-contain">
                        <?php endif; ?>
                      </div>
                    </div>
                  <?php endforeach; ?>
                </div>
              <?php endif; ?>

              <?php if ($j === 3 && is_array($jodohData)): ?>
                <div class="text-xs text-slate-700 bg-amber-50/70 border border-amber-200/80 px-3.5 py-2.5 rounded-xl space-y-2">
                  <div class="text-[10px] font-bold uppercase tracking-wide text-amber-800">Pasangan Kunci Menjodohkan</div>
                  <?php
                    $kiriList = is_array($jodohData['kiri'] ?? null) ? $jodohData['kiri'] : [];
                    $kananList = is_array($jodohData['kanan'] ?? null) ? $jodohData['kanan'] : [];
                    $jAns = is_array($jodohData['jawaban'] ?? null) ? $jodohData['jawaban'] : [];
                    if (count($kiriList) > 0):
                        foreach ($kiriList as $kIdx => $kLabel):
                            $targetIndices = is_array($jAns[(string)$kIdx] ?? null) ? $jAns[(string)$kIdx] : [];
                            $targetLabels = [];
                            foreach ($targetIndices as $ri) {
                                if (isset($kananList[(int)$ri])) {
                                    $targetLabels[] = (string)$kananList[(int)$ri];
                                }
                            }
                  ?>
                      <div class="flex flex-wrap items-center gap-2 bg-white/80 border border-amber-200/70 rounded-lg px-2.5 py-1.5">
                        <span class="inline-flex items-center justify-center w-5 h-5 rounded-md bg-teal-600 text-white font-mono text-[10px] font-bold shrink-0"><?= (int)$kIdx + 1 ?></span>
                        <span class="font-medium text-slate-900 cbt2-math-render overflow-x-auto max-w-full"><?= e((string)$kLabel) ?></span>
                        <span class="text-amber-500 font-bold shrink-0">&#8594;</span>
                        <?php if (count($targetLabels) > 0): ?>
                          <?php foreach ($targetLabels as $tLbl): ?>
                            <span class="font-semibold text-amber-950 bg-amber-100/80 border border-amber-200 rounded-md px-2 py-0.5 cbt2-math-render overflow-x-auto max-w-full"><?= e($tLbl) ?></span>
                          <?php endforeach; ?>
                        <?php else: ?>
                          <span class="text-slate-400 italic">-</span>
                        <?php endif; ?>
                      </div>
                    <?php endforeach;
                    else:
                        foreach ($jAns as $kLeft => $vRight):
                    ?>
                      <div class="flex flex-wrap items-center gap-2 bg-white/80 border border-amber-200/70 rounded-lg px-2.5 py-1.5">
                        <span class="font-medium text-slate-900 cbt2-math-render overflow-x-auto max-w-full"><?= e((string)$kLeft) ?></span>
                        <span class="text-amber-500 font-bold shrink-0">&#8594;</span>
                        <span class="font-semibold text-amber-950 bg-amber-100/80 border border-amber-200 rounded-md px-2 py-0.5 cbt2-math-render overflow-x-auto max-w-full"><?= e(is_array($vRight) ? implode(', ', $vRight) : (string)$vRight) ?></span>
                      </div>
                    <?php endforeach; endif; ?>
                </div>
              <?php elseif ($j === 4 || $j === 5):
                $rawKunci = trim((string)($s['jawaban'] ?? ''));
                $kunciHasHtml = $rawKunci !== '' && preg_match('/<[a-z][\s\S]*>/i', $rawKunci) === 1;
              ?>
                <div class="text-xs text-emerald-900 bg-emerald-50/70 border border-emerald-200/70 px-3.5 py-2 rounded-xl flex items-start gap-1.5">
                  <span class="font-mono font-bold shrink-0">Kunci:</span>
                  <div class="cbt2-math-render min-w-0"><?= $rawKunci === '' ? '-' : ($kunciHasHtml ? cbt2SanitizeQuestionHtml($rawKunci) : e($rawKunci)) ?></div>
                </div>
              <?php endif; ?>
            </div>
          </article>
        <?php endforeach; ?>
      </div>

      <div id="cbt2SoalNoMatch" class="hidden bg-white border border-slate-200 rounded-xl p-4 text-center space-y-2">
        <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-teal-500 to-cyan-500 text-white flex items-center justify-center mx-auto shadow-sm">
          <i data-lucide="book-open" class="w-5 h-5"></i>
        </div>
        <h4 class="font-display text-sm font-bold text-slate-900">Tidak ada soal yang cocok dengan filter</h4>
        <p class="text-xs text-slate-500">Coba ubah kata kunci pencarian atau pilih tab Semua.</p>
      </div>
    <?php endif; ?>

    <?php if ($cbt2IsStaff): ?>
      <!-- Modal Create / Edit Butir Soal -->
      <div id="cbt2SoalModal" class="<?= $editingSoal !== null ? 'flex' : 'hidden' ?> fixed inset-0 bg-slate-900/55 backdrop-blur-xs z-50 items-center justify-center p-4 overflow-y-auto">
        <div class="bg-white rounded-2xl border border-slate-200 max-w-3xl w-full max-h-[92vh] flex flex-col overflow-hidden shadow-xl my-auto cbt2-fade-up">
          <div class="px-6 py-3.5 bg-gradient-to-r from-teal-600 to-indigo-600 text-white flex items-center justify-between shrink-0">
            <h3 class="font-display text-base font-bold" id="cbt2SoalModalTitle">
              <?= $editingSoal !== null ? 'Edit Butir Soal' : 'Tambah Butir Soal (5 Tipe AKM)' ?>
            </h3>
            <button type="button" onclick="cbt2CloseSoalModal()" class="p-1.5 rounded-lg bg-white/15 hover:bg-white/25 text-white cursor-pointer">
              <i data-lucide="x" class="w-4 h-4"></i>
            </button>
          </div>
          <form method="post" action="index.php?menu=ujian-cbt-2-cbtbanksoal&bank_id=<?= $manageBankId ?>" class="p-4 space-y-4 overflow-y-auto flex-1">
            <input type="hidden" name="cbt2_action" value="save_soal">
            <input type="hidden" name="bank_id" value="<?= $manageBankId ?>">
            <input type="hidden" name="id_soal" id="cbt2SoalIdInput" value="<?= (int)($editingSoal['id_soal'] ?? 0) ?>">
            <input type="hidden" name="tampilkan" id="cbt2SoalTampilInput" value="<?= (int)($editingSoal['tampilkan'] ?? 1) ?>">

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 items-end">
              <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Tipe Soal</label>
                <select name="jenis" id="cbt2SoalJenisSelect" class="w-full px-3 py-2 text-xs border border-slate-300 rounded-xl focus:border-teal-500 outline-none">
                  <?php $edJ = (int)($editingSoal['jenis'] ?? 1); ?>
                  <option value="1"<?= $edJ === 1 ? ' selected' : '' ?>>1. Pilihan Ganda</option>
                  <option value="2"<?= $edJ === 2 ? ' selected' : '' ?>>2. Pilihan Ganda Kompleks (Multi Jawaban)</option>
                  <option value="3"<?= $edJ === 3 ? ' selected' : '' ?>>3. Menjodohkan</option>
                  <option value="4"<?= $edJ === 4 ? ' selected' : '' ?>>4. Isian Singkat</option>
                  <option value="5"<?= $edJ === 5 ? ' selected' : '' ?>>5. Uraian / Esai</option>
                </select>
              </div>
              <div class="text-[11px] text-slate-500 bg-indigo-50/70 border border-indigo-200/70 rounded-xl px-3 py-2 leading-snug">
                Gunakan tombol <strong class="text-indigo-700">&#931; Rumus</strong> atau bungkus LaTeX dengan
                <code class="font-mono bg-white px-1 rounded">$...$</code> /
                <code class="font-mono bg-white px-1 rounded">$$...$$</code> agar tampil sebagai equation.
              </div>
            </div>

            <div class="space-y-2">
              <div class="flex flex-wrap items-center justify-between gap-2">
                <label class="block text-xs font-semibold text-slate-700">Pertanyaan / Stimulus Soal</label>
                <button type="button" onclick="cbt2OpenMathModal(document.getElementById('cbt2SoalTextInput'), 'Pertanyaan / Stimulus Soal', 'cbt2SoalPreview')"
                        class="px-2.5 py-1 text-[11px] font-bold bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-200 rounded-lg inline-flex items-center gap-1 cursor-pointer transition-colors">
                  <span class="font-serif font-bold">&#931;</span>
                  <span>Sisipkan Rumus Matematika</span>
                </button>
              </div>
              <textarea name="soal" id="cbt2SoalTextInput" rows="3" required
                        placeholder="Tuliskan pertanyaan... Contoh rumus: Tentukan nilai dari $\frac{a+b}{2}$ atau $$\sqrt{x^2+y^2}$$"
                        class="w-full px-3 py-2 text-xs border border-slate-300 rounded-xl focus:border-teal-500 outline-none"><?= e((string)($editingSoal['soal'] ?? '')) ?></textarea>
              <div id="cbt2SoalPreviewWrap" class="hidden bg-gradient-to-br from-indigo-50/60 to-sky-50/50 border border-indigo-200/80 rounded-xl px-3.5 py-2.5 space-y-1">
                <div class="text-[10px] font-bold text-indigo-700 uppercase tracking-wide">Pratinjau Equation Pertanyaan</div>
                <div id="cbt2SoalPreview" class="text-sm text-slate-900 leading-relaxed"></div>
              </div>
            </div>

            <div class="p-3 bg-slate-50/80 border border-slate-200 rounded-xl space-y-2">
              <div class="flex flex-wrap items-center justify-between gap-2">
                <label class="text-xs font-semibold text-slate-700 inline-flex items-center gap-1.5">
                  <i data-lucide="image-plus" class="w-3.5 h-3.5 text-teal-700"></i>
                  <span>Gambar Soal / Stimulus (Google Drive)</span>
                </label>
                <div class="flex flex-wrap items-center gap-1.5">
                  <button type="button" onclick="cbt2OpenDriveGallery('cbt2SoalFileInput', 'cbt2SoalFilePreviewWrap', 'cbt2SoalFilePreview', 'Gambar Soal / Stimulus')"
                          class="px-2.5 py-1 text-[11px] font-semibold bg-white hover:bg-indigo-50 text-indigo-700 border border-indigo-200 rounded-lg inline-flex items-center gap-1 cursor-pointer transition-colors">
                    <i data-lucide="folder-open" class="w-3 h-3"></i>
                    <span>Galeri Drive</span>
                  </button>
                  <label class="px-2.5 py-1 text-[11px] font-semibold bg-teal-600 hover:bg-teal-700 text-white border border-teal-600 rounded-lg inline-flex items-center gap-1 cursor-pointer transition-colors">
                    <i data-lucide="upload" class="w-3 h-3"></i>
                    <span class="cbt2-upload-btn-label">Upload ke Drive</span>
                    <input type="file" accept="image/png,image/jpeg,image/webp,image/gif" class="hidden" onchange="cbt2HandleImageUpload(this, 'cbt2SoalFileInput', 'cbt2SoalFilePreviewWrap', 'cbt2SoalFilePreview')">
                  </label>
                </div>
              </div>
              <div id="cbt2ImgUploadErr" class="hidden text-[11px] text-rose-700 bg-rose-50 border border-rose-200 rounded-lg px-2.5 py-1.5 font-medium"></div>
              <div class="flex items-center gap-2">
                <input type="text" name="file" id="cbt2SoalFileInput" value="<?= e((string)($editingSoal['file'] ?? '')) ?>"
                       oninput="cbt2SyncImagePreview('cbt2SoalFileInput', 'cbt2SoalFilePreviewWrap', 'cbt2SoalFilePreview')"
                       placeholder="URL gambar Google Drive atau tempel tautan https://..."
                       class="flex-1 px-3 py-1.5 text-xs bg-white border border-slate-300 rounded-lg focus:border-teal-500 outline-none">
                <button type="button" id="cbt2SoalFileRemoveBtn" onclick="cbt2ClearImageField('cbt2SoalFileInput', 'cbt2SoalFilePreviewWrap', 'cbt2SoalFilePreview')"
                        class="hidden px-2.5 py-1.5 text-[11px] font-semibold text-rose-600 hover:bg-rose-50 border border-rose-200 rounded-lg cursor-pointer shrink-0">Hapus</button>
              </div>
              <div id="cbt2SoalFilePreviewWrap" class="hidden pt-1 flex-wrap items-center gap-3">
                <img id="cbt2SoalFilePreview" src="" alt="Pratinjau Gambar Soal" class="max-h-44 rounded-lg border border-slate-200 bg-white object-contain" referrerpolicy="no-referrer">
                <div id="cbt2SoalFileDriveBadge" class="hidden flex-col gap-1 text-[11px]">
                  <span class="inline-flex items-center gap-1 font-medium text-emerald-700">
                    <i data-lucide="cloud" class="w-3.5 h-3.5 shrink-0"></i>
                    <span>Tersimpan di Google Drive</span>
                  </span>
                  <a id="cbt2SoalFileDriveLink" href="#" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1 text-indigo-600 hover:underline font-medium">
                    <span>Buka di Drive</span>
                    <i data-lucide="external-link" class="w-3 h-3"></i>
                  </a>
                </div>
              </div>
            </div>

            <div id="cbt2ModalOpsiWrap" class="<?= !in_array($edJ, [1, 2], true) ? 'hidden ' : '' ?>space-y-2.5 p-3.5 bg-slate-50/70 border border-slate-200 rounded-xl">
              <div class="flex flex-wrap items-center justify-between gap-1">
                <div id="cbt2ModalOpsiLabel" class="text-xs font-semibold text-slate-800">
                  <?= $edJ === 2 ? 'Opsi Pilihan A–E, Gambar &amp; Centang Semua Kunci Benar' : 'Opsi Pilihan A–E, Gambar &amp; Kunci Jawaban' ?>
                </div>
              </div>
              <?php foreach (['A', 'B', 'C', 'D', 'E'] as $optL):
                $low = strtolower($optL);
                $optVal = (string)($editingSoal['opsi_' . $low] ?? '');
                $optImg = (string)($editingSoal['file_' . $low] ?? '');
                $pgAns = strtoupper(trim((string)($editingSoal['jawaban'] ?? 'A')));
                $kompArr = json_decode((string)($editingSoal['jawaban'] ?? '["A"]'), true);
                if (!is_array($kompArr)) {
                    $kompArr = ['A'];
                }
                $kompChecked = in_array($optL, array_map('strtoupper', $kompArr), true);
              ?>
                <div class="p-2.5 bg-white border border-slate-200 rounded-xl space-y-2">
                  <div class="flex items-center gap-2">
                    <input type="radio" name="jawaban_pg" id="cbt2PgRadio<?= $optL ?>" value="<?= $optL ?>" class="cbt2-pg-radio"<?= $pgAns === $optL ? ' checked' : '' ?> title="Set <?= $optL ?> sebagai kunci">
                    <input type="checkbox" name="jawaban_kompleks[]" id="cbt2KompCheck<?= $optL ?>" value="<?= $optL ?>" class="cbt2-komp-check hidden"<?= $kompChecked ? ' checked' : '' ?> title="Centang jika <?= $optL ?> benar">
                    <span class="w-6 text-xs font-mono font-bold text-slate-700 shrink-0"><?= $optL ?>.</span>
                    <input type="text" name="opsi_<?= $low ?>" id="cbt2OpsiInput<?= $optL ?>" value="<?= e($optVal) ?>"
                           oninput="cbt2UpdatePreview('cbt2OpsiInput<?= $optL ?>', 'cbt2OpsiPreview<?= $optL ?>', 'cbt2OpsiPreview<?= $optL ?>Wrap')"
                           placeholder="Teks pilihan <?= $optL ?><?= $optL === 'E' ? ' (opsional)' : '' ?>"
                           class="cbt2-opsi-text flex-1 min-w-0 px-3 py-1.5 text-xs border border-slate-300 rounded-lg focus:border-teal-500 outline-none"
                           data-letter="<?= $optL ?>">
                    <button type="button" onclick="cbt2OpenMathModal(document.getElementById('cbt2OpsiInput<?= $optL ?>'), 'Opsi <?= $optL ?>', 'cbt2OpsiPreview<?= $optL ?>')"
                            class="px-2 py-1.5 text-[11px] font-bold bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-200 rounded-lg inline-flex items-center gap-1 cursor-pointer shrink-0" title="Sisipkan rumus ke Opsi <?= $optL ?>">
                      <span class="font-serif font-bold">&#931;</span>
                      <span class="hidden sm:inline">Rumus</span>
                    </button>
                    <button type="button" onclick="cbt2OpenDriveGallery('cbt2OpsiFileInput<?= $optL ?>', 'cbt2OpsiFileWrap<?= $optL ?>', 'cbt2OpsiFilePreview<?= $optL ?>', 'Gambar Opsi <?= $optL ?>')"
                            class="px-2 py-1.5 text-[11px] font-semibold bg-white hover:bg-indigo-50 text-indigo-700 border border-indigo-200 rounded-lg inline-flex items-center gap-1 cursor-pointer shrink-0" title="Pilih gambar Opsi <?= $optL ?> dari Google Drive">
                      <i data-lucide="folder-open" class="w-3.5 h-3.5"></i>
                      <span class="hidden md:inline">Galeri</span>
                    </button>
                    <label class="px-2 py-1.5 text-[11px] font-semibold bg-slate-50 hover:bg-teal-50 text-teal-700 border border-slate-300 hover:border-teal-300 rounded-lg inline-flex items-center gap-1 cursor-pointer shrink-0" title="Upload gambar Opsi <?= $optL ?> ke Google Drive">
                      <i data-lucide="image-plus" class="w-3.5 h-3.5"></i>
                      <span class="hidden sm:inline cbt2-upload-btn-label">Upload</span>
                      <input type="file" accept="image/png,image/jpeg,image/webp,image/gif" class="hidden" onchange="cbt2HandleImageUpload(this, 'cbt2OpsiFileInput<?= $optL ?>', 'cbt2OpsiFileWrap<?= $optL ?>', 'cbt2OpsiFilePreview<?= $optL ?>')">
                    </label>
                    <input type="hidden" name="file_<?= $low ?>" id="cbt2OpsiFileInput<?= $optL ?>" value="<?= e($optImg) ?>">
                  </div>

                  <div id="cbt2OpsiPreview<?= $optL ?>Wrap" class="hidden ml-6 px-2.5 py-1.5 bg-indigo-50/60 border border-indigo-200/80 rounded-lg text-xs text-slate-900">
                    <div id="cbt2OpsiPreview<?= $optL ?>"></div>
                  </div>

                  <div id="cbt2OpsiFileWrap<?= $optL ?>" class="hidden ml-6 flex-wrap items-center gap-2.5">
                    <img id="cbt2OpsiFilePreview<?= $optL ?>" src="" alt="Pratinjau Opsi <?= $optL ?>" class="max-h-24 rounded-lg border border-slate-200 bg-slate-50 object-contain" referrerpolicy="no-referrer">
                    <div class="flex flex-col gap-1">
                      <span id="cbt2OpsiFileDriveBadge<?= $optL ?>" class="hidden items-center gap-1 text-[10px] font-medium text-emerald-700">
                        <i data-lucide="cloud" class="w-3 h-3 shrink-0"></i>
                        <span>Google Drive</span>
                      </span>
                      <button type="button" onclick="cbt2ClearImageField('cbt2OpsiFileInput<?= $optL ?>', 'cbt2OpsiFileWrap<?= $optL ?>', 'cbt2OpsiFilePreview<?= $optL ?>')"
                              class="px-2 py-1 text-[11px] font-semibold text-rose-600 hover:bg-rose-50 border border-rose-200 rounded-lg cursor-pointer">Hapus Gambar</button>
                    </div>
                  </div>
                </div>
              <?php endforeach; ?>
            </div>

            <div id="cbt2ModalJodohWrap" class="<?= $edJ === 3 ? '' : 'hidden ' ?>p-3.5 bg-amber-50/70 border border-amber-200 rounded-xl space-y-3">
              <input type="hidden" name="jodoh_map_json" id="cbt2JodohMapInput" value="{}">
              <div class="flex flex-wrap items-center justify-between gap-2 pb-2 border-b border-amber-200/70">
                <div class="space-y-0.5 min-w-0">
                  <div class="text-xs font-bold text-amber-900 inline-flex items-center gap-1.5 flex-wrap">
                    <i data-lucide="link-2" class="w-3.5 h-3.5 text-teal-600 shrink-0"></i>
                    <span>Pasangan Pernyataan &amp; Tarik Garis Kunci Jawaban</span>
                    <span id="cbt2JodohCountBadge" class="inline-flex items-center px-1.5 py-0.5 rounded-md bg-white border border-amber-200 text-[10px] font-mono font-bold text-amber-800 tabular-nums">0 garis</span>
                  </div>
                  <p class="text-[11px] text-slate-600">
                    Tarik garis dari titik kiri ke kanan atau klik titik bergantian. Gunakan tombol <strong class="text-indigo-700">&#931; Rumus</strong> untuk equation.
                  </p>
                </div>
                <div class="flex flex-wrap items-center gap-1.5 shrink-0">
                  <button type="button" id="cbt2JodohStraightBtn" class="px-2.5 py-1 text-[11px] font-semibold bg-white hover:bg-amber-50 text-amber-800 border border-amber-300 rounded-lg inline-flex items-center gap-1 cursor-pointer transition-colors">
                    <i data-lucide="link-2" class="w-3 h-3"></i>
                    <span>Hubungkan 1&#8596;1</span>
                  </button>
                  <button type="button" id="cbt2JodohResetBtn" class="px-2.5 py-1 text-[11px] font-semibold bg-white hover:bg-rose-50 text-rose-700 border border-rose-200 rounded-lg inline-flex items-center gap-1 cursor-pointer transition-colors">
                    <i data-lucide="rotate-ccw" class="w-3 h-3"></i>
                    <span>Reset Garis</span>
                  </button>
                </div>
              </div>

              <div id="cbt2JodohBoard" data-init-jodoh="<?= e($edJ === 3 && $editingSoal !== null ? (string)($editingSoal['jawaban'] ?? '{}') : '') ?>" class="relative grid grid-cols-2 gap-x-8 sm:gap-x-20 items-start select-none">
                <svg id="cbt2JodohSvg" class="pointer-events-none absolute inset-0 w-full h-full overflow-visible z-10"></svg>

                <div class="space-y-2.5 z-20 min-w-0">
                  <div class="text-[11px] font-bold uppercase tracking-wide text-slate-600 px-1">Pernyataan Kiri</div>
                  <div id="cbt2JodohLeftRows" class="space-y-2.5"></div>
                  <button type="button" id="cbt2AddJodohLeftBtn" class="w-full py-1.5 text-xs font-semibold text-amber-800 hover:bg-amber-100/70 bg-white border border-dashed border-amber-300 rounded-xl inline-flex items-center justify-center gap-1 cursor-pointer transition-colors">
                    + Tambah Kiri
                  </button>
                </div>

                <div class="space-y-2.5 z-20 min-w-0">
                  <div class="text-[11px] font-bold uppercase tracking-wide text-slate-600 px-1 text-right">Pasangan Kanan</div>
                  <div id="cbt2JodohRightRows" class="space-y-2.5"></div>
                  <button type="button" id="cbt2AddJodohRightBtn" class="w-full py-1.5 text-xs font-semibold text-amber-800 hover:bg-amber-100/70 bg-white border border-dashed border-amber-300 rounded-xl inline-flex items-center justify-center gap-1 cursor-pointer transition-colors">
                    + Tambah Kanan
                  </button>
                </div>
              </div>

              <div id="cbt2JodohPickHint" class="hidden text-[11px] font-medium text-teal-800 bg-teal-50 border border-teal-200 rounded-lg px-2.5 py-1.5"></div>
            </div>

            <div id="cbt2ModalKeyWrap" class="hidden space-y-1.5">
              <div class="flex items-center justify-between gap-2">
                <label id="cbt2ModalKeyLabel" class="block text-xs font-semibold text-slate-700">Kunci Jawaban Singkat (Auto-grade)</label>
                <button type="button" onclick="cbt2OpenMathModal(document.getElementById('cbt2KeyTextInput'), document.getElementById('cbt2ModalKeyLabel').textContent, 'cbt2KeyPreview')"
                        class="px-2 py-1 text-[11px] font-bold bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-200 rounded-lg inline-flex items-center gap-1 cursor-pointer">
                  <span class="font-serif font-bold">&#931;</span>
                  <span>Rumus</span>
                </button>
              </div>
              <input type="text" id="cbt2KeyTextInput" name="jawaban_isian" value="<?= e((string)($editingSoal['jawaban'] ?? '')) ?>"
                     oninput="cbt2UpdatePreview('cbt2KeyTextInput', 'cbt2KeyPreview', 'cbt2KeyPreviewWrap')"
                     class="w-full px-3 py-2 text-xs border border-slate-300 rounded-xl focus:border-teal-500 outline-none">
              <div id="cbt2KeyPreviewWrap" class="hidden px-3 py-1.5 bg-indigo-50/60 border border-indigo-200/80 rounded-lg text-xs text-slate-900">
                <div id="cbt2KeyPreview"></div>
              </div>
            </div>

            <div class="flex justify-end gap-2 pt-3 border-t border-slate-200">
              <button type="button" onclick="cbt2CloseSoalModal()" class="px-4 py-2 text-xs font-medium border border-slate-200 hover:bg-slate-50 rounded-xl cursor-pointer">Batal</button>
              <button type="submit" class="px-4 py-2 text-xs font-bold bg-gradient-to-r from-teal-600 to-emerald-600 hover:from-teal-700 hover:to-emerald-700 text-white rounded-xl shadow-sm cursor-pointer">Simpan Soal</button>
            </div>
          </form>
        </div>
      </div>

      <!-- Galeri Folder Tersimpan (Google Drive) Modal -->
      <div id="cbt2DriveGalleryModal" class="hidden fixed inset-0 z-[70] bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4" onclick="if (event.target === this) cbt2CloseDriveGallery()">
        <div class="bg-white rounded-2xl shadow-2xl border border-slate-200 w-full max-w-3xl max-h-[85vh] flex flex-col overflow-hidden">
          <div class="px-5 py-3.5 bg-gradient-to-r from-indigo-600 via-blue-600 to-teal-600 text-white flex items-center justify-between gap-3 shrink-0">
            <div class="min-w-0">
              <h3 class="text-sm font-bold truncate">Galeri Folder Tersimpan (Google Drive)</h3>
              <p class="text-[11px] text-white/90 truncate font-mono">
                Folder ID: <span id="cbt2DriveFolderLabel">1pva09Oxkjqdni4xorx6DF5vox6Hv3XIf</span> &middot; <span id="cbt2DriveTargetLabel">Gambar Soal</span>
              </p>
            </div>
            <button type="button" onclick="cbt2CloseDriveGallery()" class="p-1.5 rounded-lg bg-white/15 hover:bg-white/25 text-white cursor-pointer shrink-0" aria-label="Tutup galeri">
              <i data-lucide="x" class="w-4 h-4"></i>
            </button>
          </div>
          <div class="px-5 py-3 bg-slate-50 border-b border-slate-200 flex flex-wrap items-center justify-between gap-2 shrink-0">
            <div class="flex flex-wrap items-center gap-2">
              <a id="cbt2DriveOpenLink" href="https://drive.google.com/drive/folders/1pva09Oxkjqdni4xorx6DF5vox6Hv3XIf" target="_blank" rel="noopener noreferrer"
                 class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold bg-white hover:bg-indigo-50 text-indigo-700 border border-indigo-200 rounded-lg transition-colors">
                <i data-lucide="external-link" class="w-3.5 h-3.5"></i>
                <span>Buka Drive</span>
              </a>
              <button type="button" onclick="cbt2LoadDriveGallery()"
                      class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold bg-white hover:bg-slate-100 text-slate-700 border border-slate-200 rounded-lg cursor-pointer">
                <i data-lucide="refresh-cw" class="w-3.5 h-3.5"></i>
                <span>Muat Ulang</span>
              </button>
            </div>
            <label id="cbt2DriveUploadBtnWrap" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold bg-teal-600 hover:bg-teal-700 text-white rounded-lg cursor-pointer transition-colors">
              <i data-lucide="upload" class="w-3.5 h-3.5"></i>
              <span id="cbt2DriveUploadBtnText">Upload Gambar Baru</span>
              <input type="file" accept="image/png,image/jpeg,image/webp,image/gif" class="hidden" onchange="cbt2HandleModalDriveUpload(this)">
            </label>
          </div>
          <div class="p-5 overflow-y-auto flex-1 space-y-3">
            <div id="cbt2DriveGalleryNotice" class="hidden px-3.5 py-2.5 rounded-xl bg-amber-50 border border-amber-200 text-xs text-amber-800"></div>
            <div id="cbt2DriveGalleryError" class="hidden px-3.5 py-2.5 rounded-xl bg-rose-50 border border-rose-200 text-xs text-rose-700 font-medium"></div>
            <div id="cbt2DriveGalleryStatus" class="hidden py-10 text-center text-xs text-slate-500"></div>
            <div id="cbt2DriveGalleryGrid" class="hidden grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-3"></div>
          </div>
        </div>
      </div>
    <?php endif; ?>

  <?php else:
    $totalBanks = count($banks);
    $totalQuestions = count($soalList);
    $activeBanksCount = count(array_filter($banks, static fn(array $b): bool => (int)($b['status'] ?? 0) === 1));
    $banksWithQuestions = count(array_filter(
        $banks,
        static fn(array $b): bool => (int)($soalStatsByBank[(string)($b['id_bank'] ?? '')]['total'] ?? 0) > 0
    ));
    $readinessPct = $totalBanks > 0 ? (int)round(($banksWithQuestions / $totalBanks) * 100) : 0;

    $distinctMapelIds = [];
    $distinctGuruIds = [];
    foreach ($banks as $bk) {
        $distinctMapelIds[(string)($bk['bank_mapel_id'] ?? '')] = true;
        $distinctGuruIds[(string)($bk['bank_guru_id'] ?? '')] = true;
    }
    $akmNonPgTotal = $globalTypeCounts[2] + $globalTypeCounts[3] + $globalTypeCounts[4] + $globalTypeCounts[5];
  ?>
    <!-- Vibrant Animated Hero Banner -->
    <section class="relative overflow-hidden rounded-xl bg-gradient-to-br from-teal-600 via-cyan-600 to-indigo-600 cbt2-animated-gradient text-white px-4 py-3.5 shadow-md cbt2-fade-up">
      <span aria-hidden="true" class="pointer-events-none absolute -top-16 -right-10 w-56 h-56 rounded-full bg-white/15 blur-2xl cbt2-float-orb"></span>
      <span aria-hidden="true" class="pointer-events-none absolute -bottom-16 left-1/3 w-64 h-64 rounded-full bg-emerald-300/20 blur-2xl cbt2-float-orb-reverse"></span>
      <div aria-hidden="true" class="pointer-events-none absolute inset-y-0 w-1/3 bg-gradient-to-r from-transparent via-white/15 to-transparent cbt2-shimmer-sweep"></div>

      <div class="relative flex flex-col lg:flex-row lg:items-center justify-between gap-3">
        <div class="space-y-1 min-w-0">
          <div class="inline-flex items-center gap-1.5 text-xs font-medium text-teal-100">
            <i data-lucide="sparkles" class="w-3.5 h-3.5 shrink-0"></i>
            <span class="tabular-nums">
              Tahun Pelajaran <?= e((string)($cbt2ActiveTp['tahun'] ?? '-')) ?> (<?= e((string)($cbt2ActiveSmt['nama_smt'] ?? $cbt2ActiveSmt['smt'] ?? '-')) ?>)
            </span>
          </div>
          <h2 class="font-display text-xl sm:text-2xl font-bold tracking-tight">Bank Soal Ujian</h2>
          <p class="text-xs sm:text-sm text-white/85 tabular-nums">
            <?= $totalBanks ?> Bank Soal · <?= $totalQuestions ?> Butir Soal Terhimpun ·
            <?= count($distinctMapelIds) ?> Mata Pelajaran · Kelola 5 Tipe Soal AKM &amp; Impor Dokumen
          </p>
        </div>

        <div class="flex flex-wrap items-center gap-3 shrink-0">
          <div class="px-4 py-2.5 rounded-xl bg-white/15 backdrop-blur-sm border border-white/25 text-right">
            <div class="font-mono text-lg font-bold leading-none tabular-nums" id="cbt2-live-clock-time"><?= date('H:i:s') ?></div>
            <div class="text-[11px] text-white/85 mt-1" id="cbt2-live-clock-date"><?= date('d M Y') ?></div>
          </div>
          <?php if ($cbt2IsStaff): ?>
            <button type="button" id="cbt2OpenCreateBankBtn"
                    class="px-4 py-3 bg-white text-teal-700 hover:bg-teal-50 text-xs font-bold rounded-xl shadow-md inline-flex items-center gap-2 transition-all hover:-translate-y-0.5 whitespace-nowrap shrink-0 cursor-pointer">
              <i data-lucide="plus" class="w-4 h-4"></i>
              <span>Buat Bank Soal</span>
            </button>
          <?php endif; ?>
        </div>
      </div>
    </section>

    <!-- Vibrant KPI Summary Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
      <div class="group relative overflow-hidden rounded-xl bg-gradient-to-br from-sky-500 to-blue-600 text-white p-3 sm:p-3.5 shadow-sm transition-all hover:-translate-y-0.5 hover:shadow-md cbt2-fade-up cbt2-stagger-1">
        <span aria-hidden="true" class="absolute -right-6 -bottom-6 w-20 h-20 rounded-full bg-white/10 transition-transform group-hover:scale-125"></span>
        <div class="flex items-center justify-between text-sky-100 text-xs font-semibold">
          <span>Total Bank Soal</span>
          <span class="w-8 h-8 rounded-lg bg-white/20 flex items-center justify-center">
            <i data-lucide="folder-open" class="w-4 h-4"></i>
          </span>
        </div>
        <div class="font-display text-2xl font-bold mt-1.5 tabular-nums"><?= $totalBanks ?></div>
        <div class="text-[11px] text-sky-100 mt-0.5 tabular-nums">
          <?= $activeBanksCount ?> aktif · <?= count($scheduledBankIds) ?> terjadwal ujian
        </div>
      </div>

      <div class="group relative overflow-hidden rounded-xl bg-gradient-to-br from-violet-500 to-purple-600 text-white p-3 sm:p-3.5 shadow-sm transition-all hover:-translate-y-0.5 hover:shadow-md cbt2-fade-up cbt2-stagger-2">
        <span aria-hidden="true" class="absolute -right-6 -bottom-6 w-20 h-20 rounded-full bg-white/10 transition-transform group-hover:scale-125"></span>
        <div class="flex items-center justify-between text-violet-100 text-xs font-semibold">
          <span>Total Butir Soal</span>
          <span class="w-8 h-8 rounded-lg bg-white/20 flex items-center justify-center">
            <i data-lucide="layers" class="w-4 h-4"></i>
          </span>
        </div>
        <div class="font-display text-2xl font-bold mt-1.5 tabular-nums"><?= $totalQuestions ?></div>
        <div class="text-[11px] text-violet-100 mt-0.5 tabular-nums">
          <?= $globalTypeCounts[1] ?> PG · <?= $akmNonPgTotal ?> AKM &amp; Esai
        </div>
      </div>

      <div class="group relative overflow-hidden rounded-xl bg-gradient-to-br from-emerald-500 to-teal-600 text-white p-3 sm:p-3.5 shadow-sm transition-all hover:-translate-y-0.5 hover:shadow-md cbt2-fade-up cbt2-stagger-3">
        <span aria-hidden="true" class="absolute -right-6 -bottom-6 w-20 h-20 rounded-full bg-white/10 transition-transform group-hover:scale-125"></span>
        <div class="flex items-center justify-between text-emerald-100 text-xs font-semibold">
          <span>Mapel &amp; Penyusun</span>
          <span class="w-8 h-8 rounded-lg bg-white/20 flex items-center justify-center">
            <i data-lucide="users" class="w-4 h-4"></i>
          </span>
        </div>
        <div class="font-display text-2xl font-bold mt-1.5 tabular-nums"><?= count($distinctMapelIds) ?></div>
        <div class="text-[11px] text-emerald-100 mt-0.5 tabular-nums">
          <?= count($distinctGuruIds) ?> Guru Penyusun · <?= count($availableLevels) ?> Tingkat
        </div>
      </div>

      <div class="group relative overflow-hidden rounded-xl bg-gradient-to-br from-amber-500 via-orange-500 to-rose-500 text-white p-3 sm:p-3.5 shadow-sm transition-all hover:-translate-y-0.5 hover:shadow-md cbt2-fade-up cbt2-stagger-4">
        <span aria-hidden="true" class="absolute -right-6 -bottom-6 w-20 h-20 rounded-full bg-white/10 transition-transform group-hover:scale-125"></span>
        <div class="flex items-center justify-between text-amber-50 text-xs font-semibold">
          <span>Kesiapan Bank Soal</span>
          <span class="w-8 h-8 rounded-lg bg-white/20 flex items-center justify-center">
            <i data-lucide="calendar-check" class="w-4 h-4"></i>
          </span>
        </div>
        <div class="font-display text-2xl font-bold mt-1.5 tabular-nums"><?= $readinessPct ?>%</div>
        <div class="text-[11px] text-amber-50 mt-0.5 tabular-nums">
          <?= $banksWithQuestions ?> dari <?= $totalBanks ?> bank berisi butir soal
        </div>
      </div>
    </div>

    <!-- Live 5-Type Composition & Filter Bar -->
    <section class="bg-white border border-slate-200 rounded-xl p-3 sm:p-3.5 shadow-xs space-y-3 cbt2-fade-up cbt2-stagger-2">
      <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3">
        <div>
          <h3 class="font-display text-sm font-bold text-slate-900">Sebaran 5 Tipe Soal AKM &amp; Pencarian</h3>
          <p class="text-xs text-slate-500 mt-0.5 tabular-nums">
            Menampilkan <span id="cbt2BankVisibleCount"><?= $totalBanks ?></span> dari <?= $totalBanks ?> bank soal aktif pada semester ini
          </p>
        </div>
        <div class="flex flex-wrap items-center gap-3 text-xs text-slate-600 tabular-nums">
          <?php foreach ([1, 2, 3, 4, 5] as $jType): ?>
            <span class="inline-flex items-center gap-1.5 font-medium">
              <span class="w-2.5 h-2.5 rounded-full <?= $jenisMeta[$jType]['dot'] ?>"></span>
              <span><?= e($jenisMeta[$jType]['short']) ?>: <strong class="text-slate-900"><?= $globalTypeCounts[$jType] ?></strong></span>
            </span>
          <?php endforeach; ?>
        </div>
      </div>

      <div class="h-3 w-full bg-slate-100 rounded-full overflow-hidden flex">
        <?php if ($totalQuestions === 0): ?>
          <div class="h-full w-full bg-slate-200/70"></div>
        <?php else: ?>
          <?php foreach ([1, 2, 3, 4, 5] as $jType):
            $cnt = $globalTypeCounts[$jType];
            if ($cnt === 0) {
                continue;
            }
            $pct = ($cnt / $totalQuestions) * 100;
          ?>
            <div style="width: <?= number_format($pct, 2, '.', '') ?>%"
                 class="h-full bg-gradient-to-r <?= $jenisMeta[$jType]['bar'] ?> cbt2-bar-grow"
                 title="<?= e($jenisMeta[$jType]['label']) ?>: <?= $cnt ?> soal"></div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>

      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-2.5 pt-1">
        <div class="relative lg:col-span-5">
          <i data-lucide="search" class="w-3.5 h-3.5 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none"></i>
          <input type="text" id="cbt2BankSearchInput" placeholder="Cari kode bank, nama bank, mapel, atau guru..."
                 class="w-full pl-8 pr-8 py-2 text-xs bg-slate-50 focus:bg-white border border-slate-200 focus:border-teal-400 rounded-xl outline-none transition-colors">
          <button type="button" id="cbt2BankSearchClear" class="hidden absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 cursor-pointer">
            <i data-lucide="x" class="w-3.5 h-3.5"></i>
          </button>
        </div>

        <div class="lg:col-span-3">
          <select id="cbt2BankMapelFilter" class="w-full px-3 py-2 text-xs bg-slate-50 focus:bg-white border border-slate-200 focus:border-teal-400 rounded-xl outline-none">
            <option value="all">Semua Mata Pelajaran</option>
            <?php foreach (($cbt2Db['master_mapel'] ?? []) as $mp):
              if ((int)($mp['status'] ?? 1) !== 1) {
                  continue;
              }
            ?>
              <option value="<?= (int)($mp['id_mapel'] ?? 0) ?>"><?= e((string)($mp['nama_mapel'] ?? '-')) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="lg:col-span-2">
          <select id="cbt2BankLevelFilter" class="w-full px-3 py-2 text-xs bg-slate-50 focus:bg-white border border-slate-200 focus:border-teal-400 rounded-xl outline-none">
            <option value="all">Semua Tingkat</option>
            <?php foreach ($availableLevels as $lvl): ?>
              <option value="<?= e($lvl) ?>">Tingkat <?= e($lvl) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="lg:col-span-2 flex items-center gap-1.5">
          <select id="cbt2BankStatusFilter" class="w-full px-3 py-2 text-xs bg-slate-50 focus:bg-white border border-slate-200 focus:border-teal-400 rounded-xl outline-none">
            <option value="all">Semua Status</option>
            <option value="scheduled">Terjadwal Ujian</option>
            <option value="ready">Sudah Ada Soal</option>
          </select>
          <button type="button" id="cbt2BankFilterReset" class="hidden p-2 text-slate-600 hover:text-rose-600 bg-slate-100 hover:bg-rose-50 rounded-xl shrink-0 cursor-pointer" title="Reset Filter">
            <i data-lucide="filter" class="w-3.5 h-3.5"></i>
          </button>
        </div>
      </div>
    </section>

    <!-- Bank Soal Cards Grid -->
    <?php if ($totalBanks === 0): ?>
      <section class="bg-white border border-slate-200 rounded-xl p-4 text-center space-y-2 cbt2-fade-up">
        <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-cyan-500 to-indigo-500 text-white flex items-center justify-center mx-auto shadow-sm">
          <i data-lucide="folder-open" class="w-5 h-5"></i>
        </div>
        <h3 class="font-display text-sm font-bold text-slate-900">Belum ada Bank Soal Ujian</h3>
        <p class="text-xs text-slate-500">Klik Buat Bank Soal untuk membuat bank soal baru pada tahun pelajaran aktif.</p>
      </section>
    <?php else: ?>
      <div id="cbt2BankCardsGrid" class="grid grid-cols-1 lg:grid-cols-2 gap-3">
        <?php foreach ($banks as $bIdx => $b):
          $bid = (int)($b['id_bank'] ?? 0);
          $mp = $cbt2MapelMap[(string)($b['bank_mapel_id'] ?? '')] ?? [];
          $bgid = (int)($b['bank_guru_id'] ?? 0);
          $pengajarNama = $resolveGuruName($bgid);
          $stats = $soalStatsByBank[(string)$bid] ?? ['total' => 0, 'counts' => [1 => 0, 2 => 0, 3 => 0, 4 => 0, 5 => 0]];
          $kelasIds = cbt2ExtractBankKelasIds($b);
          $targetLabel = count($kelasIds) > 0
              ? cbt2FormatKelasNames($kelasIds, $cbt2KelasMap)
              : ('Tingkat ' . (string)($b['bank_level'] ?? '-'));
          $isScheduled = isset($scheduledBankIds[(string)$bid]);
          $stripGrad = $bankStripGradients[$bIdx % count($bankStripGradients)];
          $iconGrad = $bankIconGradients[$bIdx % count($bankIconGradients)];
          $staggerClass = $bIdx === 0 ? 'cbt2-stagger-1' : ($bIdx === 1 ? 'cbt2-stagger-2' : ($bIdx === 2 ? 'cbt2-stagger-3' : 'cbt2-stagger-4'));
          $searchHay = strtolower(trim(
              (string)($b['bank_kode'] ?? '') . ' '
              . (string)($b['bank_nama'] ?? '') . ' '
              . (string)($mp['nama_mapel'] ?? '') . ' '
              . $pengajarNama
          ));
          $bBobots = [
              1 => (int)($b['bobot_pg'] ?? 0),
              2 => (int)($b['bobot_kompleks'] ?? 0),
              3 => (int)($b['bobot_jodohkan'] ?? 0),
              4 => (int)($b['bobot_isian'] ?? 0),
              5 => (int)($b['bobot_esai'] ?? 0),
          ];
          $bankPayloadJson = htmlspecialchars((string)json_encode([
              'id_bank' => $bid,
              'bank_kode' => (string)($b['bank_kode'] ?? ''),
              'bank_nama' => (string)($b['bank_nama'] ?? ''),
              'bank_mapel_id' => (int)($b['bank_mapel_id'] ?? 0),
              'bank_guru_id' => $bgid,
              'bank_guru_name' => $pengajarNama,
              'bank_level' => (string)($b['bank_level'] ?? '7'),
              'bank_kelas' => array_map('intval', $kelasIds),
              'opsi' => (int)($b['opsi'] ?? 4),
              'kkm' => (int)($b['kkm'] ?? 75),
              'status' => (int)($b['status'] ?? 1),
              'bobot_pg' => $bBobots[1],
              'bobot_kompleks' => $bBobots[2],
              'bobot_jodohkan' => $bBobots[3],
              'bobot_isian' => $bBobots[4],
              'bobot_esai' => $bBobots[5],
          ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), ENT_QUOTES, 'UTF-8');
        ?>
          <article class="cbt2-bank-card group bg-white border border-slate-200/90 hover:border-teal-300 rounded-xl overflow-hidden shadow-xs hover:shadow-md transition-all duration-200 hover:-translate-y-0.5 flex flex-col justify-between cbt2-fade-up <?= $staggerClass ?>"
                   data-search="<?= e($searchHay) ?>"
                   data-mapel="<?= (int)($b['bank_mapel_id'] ?? 0) ?>"
                   data-level="<?= e((string)($b['bank_level'] ?? '')) ?>"
                   data-scheduled="<?= $isScheduled ? '1' : '0' ?>"
                   data-has-soal="<?= $stats['total'] > 0 ? '1' : '0' ?>">
            <div>
              <div class="h-1 w-full bg-gradient-to-r <?= $stripGrad ?>"></div>
              <div class="p-3 sm:p-3.5 space-y-2.5">
                <div class="flex items-start justify-between gap-3">
                  <div class="flex items-start gap-3 min-w-0">
                    <span class="w-10 h-10 rounded-xl bg-gradient-to-br <?= $iconGrad ?> text-white flex items-center justify-center shrink-0 shadow-sm transition-transform duration-200 group-hover:scale-105">
                      <i data-lucide="book-open" class="w-5 h-5"></i>
                    </span>
                    <div class="min-w-0">
                      <div class="flex flex-wrap items-center gap-x-2 gap-y-0.5 text-[11px] text-slate-500 tabular-nums">
                        <span class="font-mono font-bold text-slate-800"><?= e((string)($b['bank_kode'] ?? '-')) ?></span>
                        <span>·</span>
                        <span class="font-medium text-teal-700"><?= e((string)($mp['nama_mapel'] ?? 'Mapel')) ?></span>
                        <span>·</span>
                        <span>Tingkat <?= e((string)($b['bank_level'] ?? '-')) ?></span>
                      </div>
                      <h3 class="font-display text-base font-bold text-slate-900 mt-0.5 truncate"><?= e((string)($b['bank_nama'] ?? '-')) ?></h3>
                      <p class="text-xs text-slate-500 mt-0.5 truncate">
                        Pengajar: <?= e($pengajarNama) ?> · KKM <?= (int)($b['kkm'] ?? 75) ?> · <?= (int)($b['opsi'] ?? 4) ?> Opsi PG
                      </p>
                      <p class="text-[11px] text-teal-700 font-medium mt-0.5 truncate">
                        Target: <?= e($targetLabel) ?>
                      </p>
                    </div>
                  </div>

                  <div class="text-right shrink-0">
                    <div class="font-display text-2xl font-bold text-slate-900 leading-none tabular-nums"><?= $stats['total'] ?></div>
                    <div class="text-[11px] text-slate-500 mt-1">Butir Soal</div>
                  </div>
                </div>

                <div class="space-y-2">
                  <div class="h-2 w-full bg-slate-100 rounded-full overflow-hidden flex">
                    <?php if ($stats['total'] === 0): ?>
                      <div class="h-full w-full bg-slate-200/70"></div>
                    <?php else: ?>
                      <?php foreach ([1, 2, 3, 4, 5] as $jType):
                        $c = $stats['counts'][$jType];
                        if ($c === 0) {
                            continue;
                        }
                        $pct = ($c / $stats['total']) * 100;
                      ?>
                        <div style="width: <?= number_format($pct, 2, '.', '') ?>%"
                             class="h-full bg-gradient-to-r <?= $jenisMeta[$jType]['bar'] ?> cbt2-bar-grow"></div>
                      <?php endforeach; ?>
                    <?php endif; ?>
                  </div>

                  <div class="grid grid-cols-5 gap-1.5 text-center">
                    <?php foreach ([1, 2, 3, 4, 5] as $jType):
                      $cnt = $stats['counts'][$jType];
                      $jm = $jenisMeta[$jType];
                    ?>
                      <div class="py-1.5 px-1 rounded-lg bg-slate-50/90 border border-slate-100">
                        <div class="text-[10px] font-medium text-slate-500"><?= e($jm['short']) ?></div>
                        <div class="font-mono text-xs font-bold tabular-nums mt-0.5 <?= $cnt > 0 ? $jm['text'] : 'text-slate-400' ?>"><?= $cnt ?></div>
                        <div class="text-[10px] font-mono text-slate-500 tabular-nums mt-0.5"><?= $bBobots[$jType] ?>%</div>
                      </div>
                    <?php endforeach; ?>
                  </div>
                </div>
              </div>
            </div>

            <div class="px-3.5 sm:px-4 py-2.5 bg-slate-50/70 border-t border-slate-100 flex flex-wrap items-center justify-between gap-2">
              <div class="text-[11px] font-medium tabular-nums">
                <?php if ($isScheduled): ?>
                  <span class="text-emerald-700 font-semibold">&#9679; Terjadwal di Ujian</span>
                <?php elseif ($stats['total'] > 0): ?>
                  <span class="text-sky-700 font-semibold">&#9679; Siap Dijadwalkan</span>
                <?php else: ?>
                  <span class="text-amber-700 font-semibold">&#9679; Belum Ada Butir Soal</span>
                <?php endif; ?>
              </div>

              <?php if ($cbt2IsStaff): ?>
                <div class="flex items-center gap-1.5 whitespace-nowrap shrink-0">
                  <button type="button" onclick="cbt2OpenDocImport(this)" data-bank="<?= $bankPayloadJson ?>"
                          class="px-2.5 py-1.5 bg-amber-50 text-amber-800 border border-amber-200 hover:bg-amber-100 text-xs font-semibold rounded-lg inline-flex items-center gap-1 transition-colors cursor-pointer">
                    <i data-lucide="upload" class="w-3.5 h-3.5"></i>
                    <span>Impor</span>
                  </button>
                  <a href="index.php?menu=ujian-cbt-2-cbtbanksoal&bank_id=<?= $bid ?>"
                     class="px-3 py-1.5 bg-gradient-to-r from-teal-600 to-emerald-600 hover:from-teal-700 hover:to-emerald-700 text-white text-xs font-semibold rounded-lg shadow-xs transition-all">
                    Kelola Soal
                  </a>
                  <button type="button" onclick="cbt2OpenBankEdit(this)" data-bank="<?= $bankPayloadJson ?>"
                          class="p-1.5 text-slate-600 hover:text-teal-700 hover:bg-white rounded-lg transition-colors cursor-pointer" title="Edit Bank Soal">
                    <i data-lucide="edit-2" class="w-3.5 h-3.5"></i>
                  </button>
                  <button type="button" onclick="cbt2ShowDeleteConfirm(this)"
                          class="cbt2-del-trigger p-1.5 text-rose-600 hover:bg-rose-50 rounded-lg transition-colors cursor-pointer" title="Hapus Bank Soal">
                    <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                  </button>
                  <form method="post" action="index.php?menu=ujian-cbt-2-cbtbanksoal" class="cbt2-del-confirm hidden items-center gap-1">
                    <input type="hidden" name="cbt2_action" value="delete_bank">
                    <input type="hidden" name="id_bank" value="<?= $bid ?>">
                    <button type="submit" class="px-2 py-1 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-[11px] font-semibold cursor-pointer">Hapus</button>
                    <button type="button" onclick="cbt2CancelDeleteConfirm(this)" class="px-2 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-600 text-[11px] font-semibold cursor-pointer">Batal</button>
                  </form>
                </div>
              <?php endif; ?>
            </div>
          </article>
        <?php endforeach; ?>
      </div>

      <section id="cbt2BankNoMatch" class="hidden bg-white border border-slate-200 rounded-xl p-4 text-center space-y-2">
        <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-cyan-500 to-indigo-500 text-white flex items-center justify-center mx-auto shadow-sm">
          <i data-lucide="folder-open" class="w-5 h-5"></i>
        </div>
        <h3 class="font-display text-sm font-bold text-slate-900">Tidak ada Bank Soal yang sesuai filter</h3>
        <p class="text-xs text-slate-500">Silakan ubah pencarian atau reset filter untuk melihat semua bank soal.</p>
      </section>
    <?php endif; ?>

    <?php if ($cbt2IsStaff):
      $editingKelasIds = $editingBank !== null ? cbt2ExtractBankKelasIds($editingBank) : [];
      $edPg = (int)($editingBank['bobot_pg'] ?? 50);
      $edKomp = (int)($editingBank['bobot_kompleks'] ?? 15);
      $edJodoh = (int)($editingBank['bobot_jodohkan'] ?? 15);
      $edIsian = (int)($editingBank['bobot_isian'] ?? 10);
      $edEsai = (int)($editingBank['bobot_esai'] ?? 10);
      $edTotal = $edPg + $edKomp + $edJodoh + $edIsian + $edEsai;
      $editingGuruId = (int)($editingBank['bank_guru_id'] ?? 0);
    ?>
      <!-- Modal Create / Edit Bank Soal -->
      <div id="cbt2BankModal" class="<?= $editingBank !== null ? 'flex' : 'hidden' ?> fixed inset-0 bg-slate-900/55 backdrop-blur-xs z-50 items-center justify-center p-4">
        <div class="bg-white rounded-2xl border border-slate-200 max-w-xl w-full max-h-[90vh] flex flex-col overflow-hidden shadow-xl cbt2-fade-up">
          <div class="px-5 py-3.5 bg-gradient-to-r from-teal-600 to-cyan-600 text-white flex items-center justify-between shrink-0">
            <h3 class="font-display text-base font-bold" id="cbt2BankModalTitle">
              <?= $editingBank !== null ? 'Edit Bank Soal' : 'Buat Bank Soal Baru' ?>
            </h3>
            <button type="button" onclick="cbt2CloseBankModal()" class="p-1.5 rounded-lg bg-white/15 hover:bg-white/25 text-white cursor-pointer">
              <i data-lucide="x" class="w-4 h-4"></i>
            </button>
          </div>
          <form method="post" action="index.php?menu=ujian-cbt-2-cbtbanksoal" class="p-3.5 space-y-3 overflow-y-auto">
            <input type="hidden" name="cbt2_action" value="save_bank">
            <input type="hidden" name="id_bank" id="cbt2BankIdInput" value="<?= (int)($editingBank['id_bank'] ?? 0) ?>">
            <input type="hidden" name="status" id="cbt2BankStatusInput" value="<?= (int)($editingBank['status'] ?? 1) ?>">
            <input type="hidden" name="kkm" id="cbt2BankKkmInput" value="<?= (int)($editingBank['kkm'] ?? 75) ?>">

            <div class="grid grid-cols-2 gap-3">
              <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Kode Bank Soal</label>
                <input type="text" name="bank_kode" id="cbt2BankKodeInput" required value="<?= e((string)($editingBank['bank_kode'] ?? '')) ?>" placeholder="MTK-7-PAS"
                       class="w-full px-3 py-2 text-xs font-mono border border-slate-300 rounded-xl focus:border-teal-500 outline-none">
              </div>
              <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Mata Pelajaran</label>
                <select name="bank_mapel_id" id="cbt2BankMapelInput" class="w-full px-3 py-2 text-xs border border-slate-300 rounded-xl focus:border-teal-500 outline-none">
                  <?php foreach (($cbt2Db['master_mapel'] ?? []) as $mp):
                    if ((int)($mp['status'] ?? 1) !== 1) {
                        continue;
                    }
                    $mid = (int)($mp['id_mapel'] ?? 0);
                  ?>
                    <option value="<?= $mid ?>"<?= (int)($editingBank['bank_mapel_id'] ?? 0) === $mid ? ' selected' : '' ?>><?= e((string)($mp['nama_mapel'] ?? '-')) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
            </div>

            <div>
              <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Bank Soal</label>
              <input type="text" name="bank_nama" id="cbt2BankNamaInput" required value="<?= e((string)($editingBank['bank_nama'] ?? '')) ?>" placeholder="Penilaian Akhir Semester..."
                     class="w-full px-3 py-2 text-xs border border-slate-300 rounded-xl focus:border-teal-500 outline-none">
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
              <div class="col-span-2">
                <label class="block text-xs font-semibold text-slate-700 mb-1">Data Pengajar <span class="text-[10px] font-normal text-teal-700">(Sinkron Data Wali Kelas)</span></label>
                <select name="bank_guru_id" id="cbt2BankGuruInput" class="w-full px-3 py-2 text-xs border border-slate-300 rounded-xl focus:border-teal-500 outline-none">
                  <?php if (count($waliKelasGurus) === 0): ?>
                    <option value="0">-- Belum ada data pengajar di menu Data Wali Kelas --</option>
                  <?php else: ?>
                    <?php foreach ($waliKelasGurus as $wkg):
                      $gid = (int)$wkg['id_guru'];
                    ?>
                      <option value="<?= $gid ?>"<?= $editingGuruId === $gid ? ' selected' : '' ?>><?= e((string)$wkg['label']) ?></option>
                    <?php endforeach; ?>
                  <?php endif; ?>
                  <?php if ($editingGuruId > 0 && !isset($waliGuruOptionIds[$editingGuruId])):
                    $legacyGuruName = $resolveGuruName($editingGuruId);
                  ?>
                    <option value="<?= $editingGuruId ?>" selected class="cbt2-legacy-guru-opt"><?= e($legacyGuruName !== '-' ? ($legacyGuruName . ' (Pengajar)') : ('Pengajar #' . $editingGuruId)) ?></option>
                  <?php endif; ?>
                </select>
              </div>
              <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Level Kelas</label>
                <select name="bank_level" id="cbt2BankLevelInput" class="w-full px-3 py-2 text-xs border border-slate-300 rounded-xl focus:border-teal-500 outline-none">
                  <?php foreach ($availableLevels as $lvl): ?>
                    <option value="<?= e($lvl) ?>"<?= (string)($editingBank['bank_level'] ?? '') === $lvl ? ' selected' : '' ?>>Tingkat <?= e($lvl) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Opsi PG</label>
                <select name="opsi" id="cbt2BankOpsiInput" class="w-full px-3 py-2 text-xs border border-slate-300 rounded-xl focus:border-teal-500 outline-none">
                  <?php $curOpsi = (int)($editingBank['opsi'] ?? 4); ?>
                  <option value="3"<?= $curOpsi === 3 ? ' selected' : '' ?>>3 Opsi (A-C)</option>
                  <option value="4"<?= $curOpsi === 4 ? ' selected' : '' ?>>4 Opsi (A-D)</option>
                  <option value="5"<?= $curOpsi === 5 ? ' selected' : '' ?>>5 Opsi (A-E)</option>
                </select>
              </div>
            </div>

            <?php if (count($cbt2Db['master_kelas'] ?? []) > 0): ?>
              <div class="space-y-2">
                <div class="flex flex-wrap items-center justify-between gap-2">
                  <label class="block text-xs font-semibold text-slate-700">
                    Target Kelas Peserta (<span id="cbt2SelectedKelasCount"><?= count($editingKelasIds) ?></span> dipilih)
                  </label>
                  <div class="flex items-center gap-2 text-[11px]">
                    <button type="button" id="cbt2SelectLevelKelasBtn" class="text-teal-700 hover:underline font-semibold cursor-pointer">
                      Semua Tingkat <span id="cbt2SelectLevelLabel"><?= e((string)($editingBank['bank_level'] ?? ($availableLevels[0] ?? '7'))) ?></span>
                    </button>
                    <span class="text-slate-300">·</span>
                    <button type="button" id="cbt2SelectAllKelasBtn" class="text-slate-600 hover:underline font-medium cursor-pointer">
                      Semua Kelas
                    </button>
                  </div>
                </div>
                <div class="grid grid-cols-2 sm:grid-cols-3 gap-2 max-h-32 overflow-y-auto p-2.5 bg-slate-50 border border-slate-200 rounded-xl" id="cbt2BankKelasChecks">
                  <?php foreach (($cbt2Db['master_kelas'] ?? []) as $mk):
                    $kidStr = (string)($mk['id_kelas'] ?? '');
                    $kLvl = cbt2ParseLevelKey((string)($mk['level_id'] ?? ($mk['nama_kelas'] ?? '')));
                    $checked = in_array($kidStr, $editingKelasIds, true);
                  ?>
                    <label class="cbt2-kelas-pill flex items-center gap-2 px-2.5 py-1.5 rounded-lg border text-xs cursor-pointer transition-colors <?= $checked ? 'bg-teal-50 border-teal-300 text-teal-900 font-semibold' : 'bg-white border-slate-200 text-slate-600 hover:border-slate-300' ?>">
                      <input type="checkbox" name="bank_kelas[]" value="<?= e($kidStr) ?>" data-level="<?= e($kLvl) ?>" class="cbt2-bank-kelas-cb"<?= $checked ? ' checked' : '' ?>>
                      <span class="truncate"><?= e((string)($mk['nama_kelas'] ?? '-')) ?></span>
                    </label>
                  <?php endforeach; ?>
                </div>
              </div>
            <?php endif; ?>

            <div class="rounded-xl border border-slate-200 bg-gradient-to-br from-slate-50/90 to-white p-3 space-y-2.5">
              <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                  <div class="text-xs font-bold text-slate-800">Bobot Nilai per Kategori Soal (%)</div>
                  <p class="text-[11px] text-slate-500">Atur persentase bobot nilai untuk setiap tipe soal (ideal total 100%).</p>
                </div>
                <span id="cbt2BobotTotalBadge" class="font-mono text-xs font-bold tabular-nums <?= $edTotal === 100 ? 'text-emerald-700' : 'text-amber-700' ?>">
                  Total: <?= $edTotal ?>%
                </span>
              </div>
              <div class="grid grid-cols-2 sm:grid-cols-5 gap-2">
                <?php
                  $bobotFields = [
                      ['name' => 'bobot_pg', 'label' => 'PG', 'text' => 'text-sky-700', 'focus' => 'focus:border-sky-500', 'val' => $edPg],
                      ['name' => 'bobot_kompleks', 'label' => 'PG Kompleks', 'text' => 'text-violet-700', 'focus' => 'focus:border-violet-500', 'val' => $edKomp],
                      ['name' => 'bobot_jodohkan', 'label' => 'Menjodohkan', 'text' => 'text-amber-700', 'focus' => 'focus:border-amber-500', 'val' => $edJodoh],
                      ['name' => 'bobot_isian', 'label' => 'Isian Singkat', 'text' => 'text-emerald-700', 'focus' => 'focus:border-emerald-500', 'val' => $edIsian],
                      ['name' => 'bobot_esai', 'label' => 'Uraian / Esai', 'text' => 'text-rose-700', 'focus' => 'focus:border-rose-500', 'val' => $edEsai],
                  ];
                  foreach ($bobotFields as $bf):
                ?>
                  <div class="space-y-1">
                    <label class="block text-[11px] font-semibold truncate <?= $bf['text'] ?>"><?= e($bf['label']) ?></label>
                    <div class="relative">
                      <input type="number" name="<?= e($bf['name']) ?>" id="cbt2_<?= e($bf['name']) ?>" min="0" max="100" step="1" value="<?= $bf['val'] ?>"
                             class="cbt2-bobot-input w-full pl-2.5 pr-6 py-1.5 text-xs font-mono font-bold tabular-nums bg-white border border-slate-300 rounded-lg outline-none <?= $bf['focus'] ?>">
                      <span class="absolute right-2 top-1/2 -translate-y-1/2 text-[10px] font-semibold text-slate-400 pointer-events-none">%</span>
                    </div>
                  </div>
                <?php endforeach; ?>
              </div>
              <div id="cbt2BobotWarn" class="<?= $edTotal === 100 ? 'hidden' : 'flex' ?> items-center justify-between gap-2 text-[11px] text-amber-700 bg-amber-50 border border-amber-200 rounded-lg px-2.5 py-1.5">
                <span>Total bobot saat ini <span id="cbt2BobotWarnNum"><?= $edTotal ?></span>%. Disarankan total = 100%.</span>
                <button type="button" id="cbt2BobotEqualizeBtn" class="font-semibold underline hover:text-amber-900 whitespace-nowrap cursor-pointer">Bagi Rata 20%</button>
              </div>
            </div>

            <div class="flex justify-end gap-2 pt-3 border-t border-slate-200">
              <button type="button" onclick="cbt2CloseBankModal()" class="px-4 py-2 text-xs font-medium border border-slate-200 hover:bg-slate-50 rounded-xl cursor-pointer">Batal</button>
              <button type="submit" class="px-4 py-2 text-xs font-bold bg-gradient-to-r from-teal-600 to-emerald-600 hover:from-teal-700 hover:to-emerald-700 text-white rounded-xl shadow-sm cursor-pointer">Simpan Bank Soal</button>
            </div>
          </form>
        </div>
      </div>
    <?php endif; ?>
  <?php endif; ?>
</div>
<?php if ($cbt2IsStaff): ?>
  <!-- Modal Impor Soal dari Dokumen -->
  <div id="cbt2DocImportModal" class="hidden fixed inset-0 bg-slate-900/50 z-50 items-center justify-center p-4 overflow-y-auto">
    <div class="bg-white rounded-xl border border-slate-200 max-w-3xl w-full p-4 space-y-4 my-6 max-h-[92vh] flex flex-col">
      <div class="flex items-start justify-between gap-4 shrink-0">
        <div>
          <h3 class="font-display text-base font-bold text-slate-900">Impor Soal dari Dokumen</h3>
          <p class="text-xs text-slate-500 mt-0.5">
            Target Bank: <span id="cbt2DocTargetLabel" class="font-semibold text-slate-700">-</span>
          </p>
        </div>
        <button type="button" onclick="cbt2CloseDocImport()" class="p-1.5 text-slate-400 hover:text-slate-700 rounded-lg hover:bg-slate-100 cursor-pointer" aria-label="Tutup modal impor">
          <i data-lucide="x" class="w-4 h-4"></i>
        </button>
      </div>

      <div class="p-3.5 bg-slate-50 border border-slate-200 rounded-lg flex flex-wrap items-center justify-between gap-3 shrink-0">
        <div class="text-xs text-slate-600 space-y-0.5">
          <div class="font-semibold text-slate-800">Format Dokumen Didukung:</div>
          <div>
            Template Word <span class="font-mono text-[11px]">Format AKM (.docx)</span>, dokumen teks bernomor (<span class="font-mono text-[11px]">1. Soal / A. Opsi / Kunci: A</span>), <span class="font-mono text-[11px]">.rtf</span>, atau <span class="font-mono text-[11px]">.txt</span>.
          </div>
        </div>
        <div class="flex flex-wrap gap-2">
          <button type="button" onclick="cbt2DownloadFormatAkm()"
                  class="px-2.5 py-1.5 text-[11px] font-medium bg-white border border-slate-300 rounded-md hover:bg-slate-100 text-slate-700 inline-flex items-center gap-1 cursor-pointer">
            <i data-lucide="download" class="w-3 h-3"></i> Format AKM (.docx)
          </button>
        </div>
      </div>

      <label id="cbt2DocDropzone"
             class="border-2 border-dashed border-slate-300 hover:border-teal-500 hover:bg-slate-50/70 rounded-xl p-3.5 text-center transition-colors cursor-pointer shrink-0">
        <input type="file" id="cbt2DocFileInput" accept=".docx,.doc,.rtf,.html,.htm,.txt,.md" class="hidden">
        <div id="cbt2DocDropIdle" class="flex flex-col items-center gap-1.5">
          <i data-lucide="upload" class="w-6 h-6 text-teal-700"></i>
          <div id="cbt2DocFileLabel" class="text-xs font-semibold text-slate-800">
            Pilih atau seret file dokumen (.docx, .rtf, .txt, .html) ke sini
          </div>
          <div class="text-[11px] text-slate-500">
            Mendukung teks berformat, gambar soal, pilihan ganda, kompleks, menjodohkan, isian, dan uraian
          </div>
        </div>
        <div id="cbt2DocDropLoading" class="hidden flex-col items-center gap-1.5">
          <i data-lucide="loader-2" class="w-6 h-6 text-teal-700 animate-spin"></i>
          <span id="cbt2DocLoadingText" class="text-xs font-medium text-slate-700">Membaca dokumen...</span>
        </div>
      </label>

      <div id="cbt2DocErrorBox" class="hidden px-3.5 py-2.5 bg-red-50 border border-red-200 text-red-700 text-xs rounded-lg items-start gap-2 shrink-0">
        <i data-lucide="alert-triangle" class="w-4 h-4 shrink-0 mt-0.5"></i>
        <span id="cbt2DocErrorText"></span>
      </div>

      <div id="cbt2DocPreviewWrap" class="hidden flex-1 min-h-0 flex-col space-y-3 overflow-hidden">
        <div class="flex flex-wrap items-center justify-between gap-2 bg-teal-50/70 border border-teal-200 rounded-lg px-3.5 py-2.5 shrink-0">
          <div class="flex flex-wrap items-center gap-2 text-xs text-teal-900">
            <i data-lucide="file-text" class="w-4 h-4 text-teal-700"></i>
            <span id="cbt2DocFormatTag" class="font-semibold">Dokumen</span>
            <span>·</span>
            <span id="cbt2DocSelCount" class="font-mono font-bold tabular-nums">0/0</span>
            <span>soal dipilih</span>
            <span id="cbt2DocTypeSummary" class="text-[11px] text-teal-700">(PG:0, Komp:0, Jodoh:0, Isian:0, Esai:0)</span>
          </div>
          <button type="button" id="cbt2DocToggleAllBtn" class="text-xs font-semibold text-teal-800 hover:underline cursor-pointer">
            Batal Pilih Semua
          </button>
        </div>

        <div id="cbt2DocWarningsBox" class="hidden px-3.5 py-2 bg-amber-50 border border-amber-200 text-amber-900 text-[11px] rounded-lg space-y-0.5 shrink-0 max-h-20 overflow-y-auto"></div>

        <div class="flex flex-wrap items-center gap-4 text-xs text-slate-700 shrink-0">
          <label class="flex items-center gap-1.5 cursor-pointer">
            <input type="radio" name="doc_import_mode_ui" value="append" checked>
            <span>Tambahkan ke soal yang sudah ada</span>
          </label>
          <label class="flex items-center gap-1.5 cursor-pointer">
            <input type="radio" name="doc_import_mode_ui" value="replace">
            <span class="text-red-700 font-medium">Ganti semua soal di bank ini</span>
          </label>
        </div>

        <div id="cbt2DocPreviewList" class="flex-1 min-h-0 overflow-y-auto space-y-2.5 pr-1"></div>
      </div>

      <form id="cbt2DocSubmitForm" method="post" action="index.php?menu=ujian-cbt-2-cbtbanksoal" class="flex justify-end gap-2 pt-3 border-t border-slate-200 shrink-0">
        <input type="hidden" name="cbt2_action" value="import_doc">
        <input type="hidden" name="bank_id" id="cbt2DocBankIdInput" value="0">
        <input type="hidden" name="import_mode" id="cbt2DocModeInput" value="append">
        <input type="hidden" name="items_json" id="cbt2DocItemsJsonInput" value="[]">
        <button type="button" onclick="cbt2CloseDocImport()" class="px-4 py-2 text-xs border border-slate-200 rounded-lg hover:bg-slate-50 cursor-pointer">Batal</button>
        <button type="submit" id="cbt2DocSubmitBtn" disabled
                class="px-4 py-2 text-xs font-semibold bg-teal-700 hover:bg-teal-800 disabled:opacity-50 text-white rounded-lg inline-flex items-center gap-1.5 cursor-pointer">
          <i data-lucide="upload" class="w-3.5 h-3.5"></i>
          <span id="cbt2DocSubmitLabel">Impor 0 Soal</span>
        </button>
      </form>
    </div>
  </div>

  <!-- Modal Editor Rumus Matematika -->
  <div id="cbt2MathModal" class="hidden fixed inset-0 bg-slate-900/55 backdrop-blur-[2px] items-center justify-center p-4 z-[80]">
    <div class="bg-white rounded-2xl shadow-2xl max-w-2xl w-full max-h-[90vh] flex flex-col overflow-hidden border border-indigo-100">
      <div class="px-5 py-4 border-b border-slate-100 bg-gradient-to-r from-indigo-600 to-sky-600 text-white flex items-center justify-between gap-3">
        <div class="flex items-center gap-2.5 min-w-0">
          <div class="w-8 h-8 rounded-lg bg-white/20 flex items-center justify-center shrink-0 font-serif font-bold text-base">&#931;</div>
          <div class="min-w-0">
            <h3 class="font-bold text-sm font-display truncate">Editor Rumus Matematika (Equation)</h3>
            <p class="text-[11px] text-sky-100 truncate">
              Sisipkan ke: <strong id="cbt2MathTargetLabel" class="text-white">Pertanyaan</strong>
            </p>
          </div>
        </div>
        <button type="button" onclick="cbt2CloseMathModal()" class="p-1.5 text-white/80 hover:text-white hover:bg-white/15 rounded-lg transition-colors cursor-pointer shrink-0" aria-label="Tutup editor rumus">
          <i data-lucide="x" class="w-4 h-4"></i>
        </button>
      </div>

      <div class="p-5 space-y-4 overflow-y-auto flex-1">
        <div id="cbt2MathCatTabs" class="flex flex-wrap gap-1.5 bg-slate-100/90 p-1 rounded-xl"></div>
        <div id="cbt2MathPalette" class="grid grid-cols-2 sm:grid-cols-4 md:grid-cols-5 gap-2"></div>

        <div class="space-y-2">
          <div class="flex flex-wrap items-center justify-between gap-2">
            <label class="text-xs font-semibold text-slate-700">Kode Rumus (LaTeX)</label>
            <div class="flex items-center gap-1.5 text-[11px]">
              <button type="button" id="cbt2MathModeInlineBtn"
                      class="px-2.5 py-1 rounded-lg font-semibold border transition-colors cursor-pointer bg-indigo-50 border-indigo-300 text-indigo-800">
                Sebaris ($...$)
              </button>
              <button type="button" id="cbt2MathModeDisplayBtn"
                      class="px-2.5 py-1 rounded-lg font-semibold border transition-colors cursor-pointer bg-white border-slate-200 text-slate-600 hover:bg-slate-50">
                Baris Baru ($$...$$)
              </button>
            </div>
          </div>
          <textarea id="cbt2MathLatexInput" rows="3"
                    placeholder="Contoh: \frac{-b \pm \sqrt{b^2 - 4ac}}{2a}"
                    class="w-full font-mono text-sm bg-slate-50 focus:bg-white border border-slate-200 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100 rounded-xl px-3.5 py-2.5 text-slate-900 outline-none">\frac{a}{b}</textarea>
        </div>

        <div class="bg-gradient-to-br from-indigo-50/60 via-white to-sky-50/60 border border-indigo-200/80 rounded-xl p-4 space-y-1.5">
          <div class="text-[11px] font-semibold text-indigo-700">Pratinjau Tampilan Equation</div>
          <div id="cbt2MathLivePreview" class="min-h-[52px] flex items-center justify-center text-lg md:text-xl text-slate-900 overflow-x-auto py-1"></div>
        </div>
      </div>

      <div class="px-5 py-3.5 bg-slate-50 border-t border-slate-100 flex items-center justify-between gap-2">
        <button type="button" id="cbt2MathClearBtn" class="text-xs font-medium text-slate-500 hover:text-rose-600 px-3 py-2 rounded-lg hover:bg-rose-50 transition-colors cursor-pointer">
          Kosongkan
        </button>
        <div class="flex items-center gap-2">
          <button type="button" onclick="cbt2CloseMathModal()" class="px-4 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-200/70 rounded-xl transition-colors cursor-pointer">Batal</button>
          <button type="button" id="cbt2MathInsertBtn" onclick="cbt2InsertMathFromModal()"
                  class="inline-flex items-center gap-1.5 px-4 py-2 text-xs font-bold bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl transition-colors cursor-pointer disabled:opacity-50">
            <i data-lucide="check" class="w-3.5 h-3.5"></i> Sisipkan Rumus
          </button>
        </div>
      </div>
    </div>
  </div>
<?php endif; ?>
<script>
(function () {
  'use strict';

  function refreshIcons() {
    if (window.lucide && typeof window.lucide.createIcons === 'function') {
      try {
        window.lucide.createIcons();
      } catch (e) {}
    }
  }

  // 1. Live clock in Bank Soal Hero Banner
  (function initClock() {
    var timeEl = document.getElementById('cbt2-live-clock-time');
    var dateEl = document.getElementById('cbt2-live-clock-date');
    if (!timeEl && !dateEl) return;
    function tick() {
      var now = new Date();
      if (timeEl) {
        try {
          timeEl.textContent = now.toLocaleTimeString('id-ID', {
            hour: '2-digit',
            minute: '2-digit',
            second: '2-digit',
            hour12: false
          });
        } catch (e) {
          timeEl.textContent = now.toTimeString().slice(0, 8);
        }
      }
      if (dateEl) {
        try {
          dateEl.textContent = now.toLocaleDateString('id-ID', {
            day: '2-digit',
            month: 'short',
            year: 'numeric'
          });
        } catch (e) {}
      }
    }
    tick();
    window.setInterval(tick, 1000);
  })();

  // 2. Inline Delete Confirm (no window.confirm)
  window.cbt2ShowDeleteConfirm = function (btn) {
    if (!btn || !btn.parentElement) return;
    var wrap = btn.parentElement;
    var form = wrap.querySelector('.cbt2-del-confirm');
    btn.classList.add('hidden');
    if (form) {
      form.classList.remove('hidden');
      form.classList.add('inline-flex');
    }
  };

  window.cbt2CancelDeleteConfirm = function (btn) {
    if (!btn) return;
    var form = btn.closest('.cbt2-del-confirm');
    if (!form || !form.parentElement) return;
    form.classList.add('hidden');
    form.classList.remove('inline-flex');
    var trig = form.parentElement.querySelector('.cbt2-del-trigger');
    if (trig) {
      trig.classList.remove('hidden');
    }
  };

  // 3. KaTeX Rich Math Renderer
  var MATH_DELIM_RE = /(\$\$[\s\S]+?\$\$|\\\[[\s\S]+?\\\]|\\\([\s\S]+?\\\)|\$(?:\\.|[^$\n\\])+?\$)/;
  var LATEX_CMD_RE = /\\(?:frac|dfrac|tfrac|sqrt|sum|prod|int|lim|sin|cos|tan|log|ln|times|div|cdot|pm|mp|le|ge|leq|geq|neq|approx|infty|alpha|beta|gamma|delta|theta|pi|sigma|Delta|Omega|angle|perp|parallel|triangle|vec|hat|bar|overline|underline|begin|left|right|rightarrow|Rightarrow|Leftrightarrow|in|cup|cap|emptyset|text|circ)\b/;

  function hasMathFormula(text) {
    if (!text) return false;
    return MATH_DELIM_RE.test(text) || LATEX_CMD_RE.test(text);
  }
  window.cbt2HasMathFormula = hasMathFormula;

  function renderMathToEl(latex, displayMode) {
    if (window.katex && typeof window.katex.renderToString === 'function') {
      try {
        var html = window.katex.renderToString(latex, {
          displayMode: !!displayMode,
          throwOnError: false,
          strict: false
        });
        var span = document.createElement('span');
        span.className = displayMode ? 'block my-1.5 overflow-x-auto' : 'inline-block align-middle mx-0.5';
        span.innerHTML = html;
        return span;
      } catch (e) {}
    }
    var fallback = document.createElement('code');
    fallback.className = 'font-mono text-indigo-700 bg-indigo-50 px-1 rounded';
    fallback.textContent = displayMode ? '$$' + latex + '$$' : '$' + latex + '$';
    return fallback;
  }

  function renderMathTextToFragment(raw) {
    var frag = document.createDocumentFragment();
    if (!raw) return frag;

    var tokens = [];
    var idx = 0;
    var n = raw.length;
    while (idx < n) {
      if (raw.slice(idx, idx + 2) === '$$') {
        var endDD = raw.indexOf('$$', idx + 2);
        if (endDD !== -1) {
          tokens.push({ type: 'math', display: true, val: raw.slice(idx + 2, endDD) });
          idx = endDD + 2;
          continue;
        }
      }
      if (raw.slice(idx, idx + 2) === '\\[') {
        var endBr = raw.indexOf('\\]', idx + 2);
        if (endBr !== -1) {
          tokens.push({ type: 'math', display: true, val: raw.slice(idx + 2, endBr) });
          idx = endBr + 2;
          continue;
        }
      }
      if (raw.slice(idx, idx + 2) === '\\(') {
        var endPr = raw.indexOf('\\)', idx + 2);
        if (endPr !== -1) {
          tokens.push({ type: 'math', display: false, val: raw.slice(idx + 2, endPr) });
          idx = endPr + 2;
          continue;
        }
      }
      if (raw[idx] === '$') {
        var nextChar = raw[idx + 1] || '';
        // Currency guard: skip e.g. $50 or $ 100
        if (nextChar !== '' && nextChar !== ' ' && nextChar !== '\n') {
          var scan = idx + 1;
          var foundEnd = -1;
          while (scan < n) {
            if (raw[scan] === '\n') break;
            if (raw[scan] === '\\' && scan + 1 < n) {
              scan += 2;
              continue;
            }
            if (raw[scan] === '$') {
              foundEnd = scan;
              break;
            }
            scan++;
          }
          if (foundEnd > idx + 1) {
            var inner = raw.slice(idx + 1, foundEnd);
            // Only treat as math if it doesn't start/end like pure money number followed by space
            if (!(/^\d+(?:[.,]\d+)?\s/.test(inner))) {
              tokens.push({ type: 'math', display: false, val: inner });
              idx = foundEnd + 1;
              continue;
            }
          }
        }
      }
      // Consume plain text until next $ or \[, \(
      var nextPos = n;
      var cDollar = raw.indexOf('$', idx + 1);
      if (cDollar !== -1 && cDollar < nextPos) nextPos = cDollar;
      var cBr = raw.indexOf('\\[', idx + 1);
      if (cBr !== -1 && cBr < nextPos) nextPos = cBr;
      var cPr = raw.indexOf('\\(', idx + 1);
      if (cPr !== -1 && cPr < nextPos) nextPos = cPr;

      tokens.push({ type: 'text', val: raw.slice(idx, nextPos) });
      idx = nextPos;
    }

    tokens.forEach(function (tk) {
      if (tk.type === 'math') {
        frag.appendChild(renderMathToEl(tk.val.trim(), tk.display));
      } else {
        frag.appendChild(document.createTextNode(tk.val));
      }
    });
    return frag;
  }

  function processMathInContainer(el) {
    if (!el) return;
    if (!window.katex) return;
    var walker = document.createTreeWalker(el, NodeFilter.SHOW_TEXT, null);
    var nodes = [];
    var cur;
    while ((cur = walker.nextNode())) {
      if (!cur.parentElement) continue;
      if (cur.parentElement.closest('.katex, code, pre, script, style, textarea, input')) continue;
      var txt = cur.nodeValue || '';
      if (hasMathFormula(txt)) {
        nodes.push(cur);
      }
    }
    nodes.forEach(function (textNode) {
      var val = textNode.nodeValue || '';
      if (MATH_DELIM_RE.test(val)) {
        var frag = renderMathTextToFragment(val);
        if (textNode.parentNode) {
          textNode.parentNode.replaceChild(frag, textNode);
        }
      } else if (LATEX_CMD_RE.test(val)) {
        var wrapped = renderMathToEl(val.trim(), false);
        if (textNode.parentNode) {
          textNode.parentNode.replaceChild(wrapped, textNode);
        }
      }
    });
  }

  var mathRetryCount = 0;
  function renderMathAll() {
    var els = document.querySelectorAll('.cbt2-math-render');
    if (!window.katex || typeof window.katex.renderToString !== 'function') {
      if (mathRetryCount < 20) {
        mathRetryCount++;
        window.setTimeout(renderMathAll, 250);
      }
      return;
    }
    mathRetryCount = 0;
    els.forEach(function (el) {
      processMathInContainer(el);
    });
    if (typeof window.cbt2RefreshMathPreviews === 'function') {
      window.cbt2RefreshMathPreviews();
    }
  }
  window.cbt2RenderMathAll = renderMathAll;

  function renderPreviewValue(val, prev, wrap) {
    if (!prev) return;
    var trimmed = (val || '').trim();
    if (!trimmed || !hasMathFormula(trimmed)) {
      prev.textContent = '';
      if (wrap) wrap.classList.add('hidden');
      return;
    }
    prev.innerHTML = '';
    if (MATH_DELIM_RE.test(trimmed)) {
      prev.appendChild(renderMathTextToFragment(trimmed));
    } else {
      prev.appendChild(renderMathToEl(trimmed, false));
    }
    if (wrap) wrap.classList.remove('hidden');
  }
  window.cbt2RenderPreviewValue = renderPreviewValue;

  window.cbt2UpdatePreview = function (inputId, previewId, wrapId) {
    var inp = document.getElementById(inputId);
    var prev = document.getElementById(previewId);
    var wrap = wrapId ? document.getElementById(wrapId) : null;
    if (!inp || !prev) return;
    renderPreviewValue(inp.value || '', prev, wrap);
  };

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', renderMathAll);
  } else {
    renderMathAll();
  }
  window.addEventListener('load', renderMathAll);

  // 4. Math Equation Modal
  var MATH_CATEGORIES = {
    dasar: {
      label: 'Pecahan & Akar',
      items: [
        { label: 'Pecahan', tex: '\\frac{a}{b}' },
        { label: 'Pecahan Campuran', tex: 'a\\frac{b}{c}' },
        { label: 'Akar Kuadrat', tex: '\\sqrt{x}' },
        { label: 'Akar Pangkat n', tex: '\\sqrt[n]{x}' },
        { label: 'Pangkat', tex: 'x^{n}' },
        { label: 'Indeks Bawah', tex: 'x_{i}' },
        { label: 'Pecahan & Akar', tex: '\\frac{-b \\pm \\sqrt{b^2 - 4ac}}{2a}' },
        { label: 'Nilai Mutlak', tex: '\\left| x \\right|' },
        { label: 'Kurung Besar', tex: '\\left( \\frac{a}{b} \\right)' },
        { label: 'Persen', tex: 'n\\%' }
      ]
    },
    operasi: {
      label: 'Operasi & Relasi',
      items: [
        { label: 'Kali', tex: '\\times' },
        { label: 'Bagi', tex: '\\div' },
        { label: 'Titik Kali', tex: '\\cdot' },
        { label: 'Plus Minus', tex: '\\pm' },
        { label: 'Kurang Dari =', tex: '\\leq' },
        { label: 'Lebih Dari =', tex: '\\geq' },
        { label: 'Tidak Sama', tex: '\\neq' },
        { label: 'Hampir Sama', tex: '\\approx' },
        { label: 'Derajat', tex: '90^{\\circ}' },
        { label: 'Sudut', tex: '\\angle ABC' }
      ]
    },
    aljabar: {
      label: 'Aljabar & Kalkulus',
      items: [
        { label: 'Sigma / Jumlah', tex: '\\sum_{i=1}^{n} x_i' },
        { label: 'Integral Tentu', tex: '\\int_{a}^{b} f(x)\\,dx' },
        { label: 'Limit', tex: '\\lim_{x \\to \\infty} f(x)' },
        { label: 'Logaritma', tex: '\\log_{a}(b)' },
        { label: 'Sinus / Cos', tex: '\\sin(\\theta) + \\cos(\\theta)' },
        { label: 'Vektor', tex: '\\vec{v}' },
        { label: 'Rata-rata', tex: '\\bar{x}' },
        { label: 'Matriks 2x2', tex: '\\begin{pmatrix} a & b \\\\ c & d \\end{pmatrix}' },
        { label: 'Tak Hingga', tex: '\\infty' },
        { label: 'Ekuivalen', tex: '\\Leftrightarrow' }
      ]
    },
    yunani: {
      label: 'Simbol Yunani & Kimia',
      items: [
        { label: 'Pi', tex: '\\pi' },
        { label: 'Alpha', tex: '\\alpha' },
        { label: 'Beta', tex: '\\beta' },
        { label: 'Gamma', tex: '\\gamma' },
        { label: 'Theta', tex: '\\theta' },
        { label: 'Delta', tex: '\\Delta' },
        { label: 'Sigma', tex: '\\sigma' },
        { label: 'Omega', tex: '\\Omega' },
        { label: 'Panah Kanan', tex: '\\rightarrow' },
        { label: 'H2O / Sub', tex: '\\text{H}_2\\text{O}' }
      ]
    }
  };

  var mathState = {
    targetEl: null,
    previewId: null,
    onAfterInsert: null,
    activeCat: 'dasar',
    displayMode: false
  };

  function updateMathLivePreview() {
    var latexEl = document.getElementById('cbt2MathLatexInput');
    var prevEl = document.getElementById('cbt2MathLivePreview');
    var insBtn = document.getElementById('cbt2MathInsertBtn');
    if (!latexEl || !prevEl) return;
    var val = (latexEl.value || '').trim();
    if (insBtn) insBtn.disabled = !val;
    prevEl.innerHTML = '';
    if (!val) {
      prevEl.innerHTML = '<span class="text-xs text-slate-400 italic">Masukkan atau pilih rumus di atas...</span>';
      return;
    }
    prevEl.appendChild(renderMathToEl(val, mathState.displayMode));
  }

  function renderMathTabs() {
    var tabsEl = document.getElementById('cbt2MathCatTabs');
    var palEl = document.getElementById('cbt2MathPalette');
    if (!tabsEl || !palEl) return;
    tabsEl.innerHTML = '';
    Object.keys(MATH_CATEGORIES).forEach(function (key) {
      var cat = MATH_CATEGORIES[key];
      var btn = document.createElement('button');
      btn.type = 'button';
      var active = mathState.activeCat === key;
      btn.className = 'px-3 py-1.5 rounded-lg text-xs font-semibold transition-all cursor-pointer ' +
        (active ? 'bg-white text-indigo-700 shadow-xs' : 'text-slate-600 hover:text-slate-900');
      btn.textContent = cat.label;
      btn.addEventListener('click', function () {
        mathState.activeCat = key;
        renderMathTabs();
      });
      tabsEl.appendChild(btn);
    });

    palEl.innerHTML = '';
    var list = (MATH_CATEGORIES[mathState.activeCat] || MATH_CATEGORIES.dasar).items;
    list.forEach(function (it) {
      var card = document.createElement('button');
      card.type = 'button';
      card.className = 'p-2.5 rounded-xl border border-slate-200 hover:border-indigo-400 hover:bg-indigo-50/60 bg-white flex flex-col items-center justify-center gap-1 transition-all cursor-pointer text-center min-h-[62px]';
      var previewBox = document.createElement('div');
      previewBox.className = 'text-sm text-slate-900 pointer-events-none';
      previewBox.appendChild(renderMathToEl(it.tex, false));
      var lbl = document.createElement('span');
      lbl.className = 'text-[10px] font-medium text-slate-500 truncate max-w-full';
      lbl.textContent = it.label;
      card.appendChild(previewBox);
      card.appendChild(lbl);
      card.addEventListener('click', function () {
        var inp = document.getElementById('cbt2MathLatexInput');
        if (inp) {
          var s = inp.selectionStart || 0;
          var e = inp.selectionEnd || 0;
          var cur = inp.value || '';
          var needsSpace = s > 0 && cur[s - 1] !== ' ' && cur[s - 1] !== '{';
          var ins = (needsSpace ? ' ' : '') + it.tex;
          inp.value = cur.slice(0, s) + ins + cur.slice(e);
          inp.focus();
          var pos = s + ins.length;
          inp.setSelectionRange(pos, pos);
          updateMathLivePreview();
        }
      });
      palEl.appendChild(card);
    });
  }

  function syncMathModeButtons() {
    var inlineBtn = document.getElementById('cbt2MathModeInlineBtn');
    var dispBtn = document.getElementById('cbt2MathModeDisplayBtn');
    if (inlineBtn && dispBtn) {
      inlineBtn.className = 'px-2.5 py-1 rounded-lg font-semibold border transition-colors cursor-pointer ' +
        (!mathState.displayMode ? 'bg-indigo-50 border-indigo-300 text-indigo-800' : 'bg-white border-slate-200 text-slate-600 hover:bg-slate-50');
      dispBtn.className = 'px-2.5 py-1 rounded-lg font-semibold border transition-colors cursor-pointer ' +
        (mathState.displayMode ? 'bg-indigo-50 border-indigo-300 text-indigo-800' : 'bg-white border-slate-200 text-slate-600 hover:bg-slate-50');
    }
    updateMathLivePreview();
  }

  window.cbt2OpenMathModal = function (targetEl, targetLabel, previewId, onAfterInsert) {
    var modal = document.getElementById('cbt2MathModal');
    if (!modal) return;
    mathState.targetEl = targetEl || null;
    mathState.previewId = previewId || null;
    mathState.onAfterInsert = typeof onAfterInsert === 'function' ? onAfterInsert : null;
    var lblEl = document.getElementById('cbt2MathTargetLabel');
    if (lblEl) lblEl.textContent = targetLabel || 'Pertanyaan';
    renderMathTabs();
    syncMathModeButtons();
    modal.classList.remove('hidden');
    modal.classList.add('flex');
    var inp = document.getElementById('cbt2MathLatexInput');
    if (inp) inp.focus();
    refreshIcons();
  };

  window.cbt2CloseMathModal = function () {
    var modal = document.getElementById('cbt2MathModal');
    if (!modal) return;
    modal.classList.add('hidden');
    modal.classList.remove('flex');
  };

  window.cbt2InsertMathFromModal = function () {
    var inp = document.getElementById('cbt2MathLatexInput');
    if (!inp) return;
    var tex = (inp.value || '').trim();
    if (!tex) return;
    var wrapped = mathState.displayMode ? '$$' + tex + '$$' : '$' + tex + '$';
    var target = mathState.targetEl;
    if (target) {
      var cur = target.value || '';
      var start = typeof target.selectionStart === 'number' ? target.selectionStart : cur.length;
      var end = typeof target.selectionEnd === 'number' ? target.selectionEnd : cur.length;
      var padLeft = start > 0 && cur[start - 1] !== ' ' && cur[start - 1] !== '\n' ? ' ' : '';
      var padRight = end < cur.length && cur[end] !== ' ' && cur[end] !== '\n' ? ' ' : '';
      var inserted = padLeft + wrapped + padRight;
      target.value = cur.slice(0, start) + inserted + cur.slice(end);
      var newPos = start + inserted.length;
      target.focus();
      if (typeof target.setSelectionRange === 'function') {
        target.setSelectionRange(newPos, newPos);
      }
      if (mathState.previewId && target.id) {
        var wrapId = mathState.previewId + 'Wrap';
        window.cbt2UpdatePreview(target.id, mathState.previewId, wrapId);
      }
      try {
        target.dispatchEvent(new Event('input', { bubbles: true }));
      } catch (e) {}
      if (typeof mathState.onAfterInsert === 'function') {
        mathState.onAfterInsert(target.value);
      }
    }
    window.cbt2CloseMathModal();
  };

  (function bindMathModalEvents() {
    var latexEl = document.getElementById('cbt2MathLatexInput');
    if (latexEl) latexEl.addEventListener('input', updateMathLivePreview);
    var inBtn = document.getElementById('cbt2MathModeInlineBtn');
    if (inBtn) {
      inBtn.addEventListener('click', function () {
        mathState.displayMode = false;
        syncMathModeButtons();
      });
    }
    var dispBtn = document.getElementById('cbt2MathModeDisplayBtn');
    if (dispBtn) {
      dispBtn.addEventListener('click', function () {
        mathState.displayMode = true;
        syncMathModeButtons();
      });
    }
    var clrBtn = document.getElementById('cbt2MathClearBtn');
    if (clrBtn && latexEl) {
      clrBtn.addEventListener('click', function () {
        latexEl.value = '';
        updateMathLivePreview();
        latexEl.focus();
      });
    }
  })();

  // 5. Image Upload & Preview Helpers (no window.alert)
  function showImgUploadError(msg) {
    var box = document.getElementById('cbt2ImgUploadErr');
    if (!box) return;
    if (!msg) {
      box.textContent = '';
      box.classList.add('hidden');
    } else {
      box.textContent = msg;
      box.classList.remove('hidden');
    }
  }

  function extractDriveFileId(raw) {
    var s = String(raw || '').trim();
    var m1 = s.match(/[?&]id=([A-Za-z0-9_-]{10,120})/i);
    if (m1 && m1[1] && s.indexOf('media_drive_file') !== -1) return m1[1];
    var m2 = s.match(/\/api\/media-library\/drive\/([A-Za-z0-9_-]{10,120})/i);
    if (m2 && m2[1]) return m2[1];
    var m3 = s.match(/^https?:\/\/(?:drive\.google\.com\/(?:file\/d\/|open\?id=|uc\?(?:[^#]*&)?id=|thumbnail\?(?:[^#]*&)?id=)|lh3\.googleusercontent\.com\/d\/)([A-Za-z0-9_-]{10,120})/i);
    if (m3 && m3[1]) return m3[1];
    return '';
  }

  function normalizeCbt2MediaPreviewUrl(raw) {
    var s = String(raw || '').trim();
    if (!s) return '';
    var dId = extractDriveFileId(s);
    if (dId) return 'api.php?action=media_drive_file&id=' + encodeURIComponent(dId);
    return s;
  }

  window.cbt2SyncImagePreview = function (inputId, wrapId, imgId) {
    var inp = document.getElementById(inputId);
    var wrap = document.getElementById(wrapId);
    var img = document.getElementById(imgId);
    var removeBtn = inputId === 'cbt2SoalFileInput' ? document.getElementById('cbt2SoalFileRemoveBtn') : null;
    if (!inp || !wrap || !img) return;
    var val = normalizeCbt2MediaPreviewUrl(inp.value || '');
    var driveId = extractDriveFileId(val);
    if (val) {
      img.src = val;
      wrap.classList.remove('hidden');
      wrap.classList.add('flex');
      if (removeBtn) removeBtn.classList.remove('hidden');
      if (inputId === 'cbt2SoalFileInput') {
        var badge = document.getElementById('cbt2SoalFileDriveBadge');
        var lnk = document.getElementById('cbt2SoalFileDriveLink');
        if (badge) {
          badge.classList.toggle('hidden', !driveId);
          badge.classList.toggle('flex', Boolean(driveId));
        }
        if (lnk && driveId) {
          lnk.href = 'https://drive.google.com/file/d/' + encodeURIComponent(driveId) + '/view';
        }
      } else if (inputId.indexOf('cbt2OpsiFileInput') === 0) {
        var optLetter = inputId.replace('cbt2OpsiFileInput', '');
        var optBadge = document.getElementById('cbt2OpsiFileDriveBadge' + optLetter);
        if (optBadge) {
          optBadge.classList.toggle('hidden', !driveId);
          optBadge.classList.toggle('inline-flex', Boolean(driveId));
        }
      }
    } else {
      img.src = '';
      wrap.classList.add('hidden');
      wrap.classList.remove('flex');
      if (removeBtn) removeBtn.classList.add('hidden');
      if (inputId === 'cbt2SoalFileInput') {
        var badgeOff = document.getElementById('cbt2SoalFileDriveBadge');
        if (badgeOff) { badgeOff.classList.add('hidden'); badgeOff.classList.remove('flex'); }
      } else if (inputId.indexOf('cbt2OpsiFileInput') === 0) {
        var optLetterOff = inputId.replace('cbt2OpsiFileInput', '');
        var optBadgeOff = document.getElementById('cbt2OpsiFileDriveBadge' + optLetterOff);
        if (optBadgeOff) { optBadgeOff.classList.add('hidden'); optBadgeOff.classList.remove('inline-flex'); }
      }
    }
    if (window.lucide && typeof window.lucide.createIcons === 'function') {
      try { window.lucide.createIcons(); } catch (_) {}
    }
  };

  window.cbt2ClearImageField = function (inputId, wrapId, imgId) {
    var inp = document.getElementById(inputId);
    if (inp) inp.value = '';
    showImgUploadError('');
    window.cbt2SyncImagePreview(inputId, wrapId, imgId);
  };

  function cbt2ReadFileAsDataUrl(file) {
    return new Promise(function (resolve, reject) {
      var reader = new FileReader();
      reader.onload = function (ev) {
        var res = ev && ev.target ? String(ev.target.result || '') : '';
        if (!res) reject(new Error('Gagal membaca file gambar.'));
        else resolve(res);
      };
      reader.onerror = function () {
        reject(new Error('Gagal membaca file gambar yang dipilih.'));
      };
      reader.readAsDataURL(file);
    });
  }

  async function cbt2UploadFileToDrive(file, prefix) {
    var allowed = /^image\/(png|jpeg|jpg|webp|gif)$/i;
    if (!allowed.test(file.type || '') && !/\.(png|jpe?g|webp|gif)$/i.test(file.name || '')) {
      throw new Error('Format gambar harus PNG, JPG, WEBP, atau GIF.');
    }
    if (file.size > 4.5 * 1024 * 1024) {
      throw new Error('Ukuran gambar maksimal 4,5 MB.');
    }
    var dataUrl = await cbt2ReadFileAsDataUrl(file);
    var safeName = (prefix + '_' + (file.name || 'gambar.png')).replace(/[^a-zA-Z0-9._-]+/g, '_');
    if (typeof SKSD === 'undefined' || !SKSD || typeof SKSD.post !== 'function') {
      throw new Error('Helper API upload Google Drive belum siap.');
    }
    var res = await SKSD.post('media_upload', {
      filename: safeName,
      dataUrl: dataUrl,
      category: 'cbt2',
    });
    if (!res || !res.ok || !res.item || !res.item.url) {
      throw new Error((res && res.error) || 'Gagal mengunggah gambar ke Google Drive.');
    }
    return res.item;
  }

  window.cbt2HandleImageUpload = async function (fileInput, targetInputId, wrapId, imgId) {
    showImgUploadError('');
    if (!fileInput || !fileInput.files || !fileInput.files[0]) return;
    var file = fileInput.files[0];
    fileInput.value = '';
    var lblWrap = fileInput.closest ? fileInput.closest('label') : null;
    var lblText = lblWrap ? lblWrap.querySelector('.cbt2-upload-btn-label') : null;
    var prevText = lblText ? lblText.textContent : '';
    if (lblWrap) lblWrap.classList.add('opacity-60', 'pointer-events-none');
    if (lblText) lblText.textContent = 'Mengunggah...';
    try {
      var prefix = targetInputId === 'cbt2SoalFileInput' ? 'cbt2_soal' : 'cbt2_opsi';
      var item = await cbt2UploadFileToDrive(file, prefix);
      var target = document.getElementById(targetInputId);
      if (target) target.value = item.url;
      window.cbt2SyncImagePreview(targetInputId, wrapId, imgId);
    } catch (err) {
      showImgUploadError((err && err.message) || 'Gagal mengunggah gambar ke Google Drive.');
    } finally {
      if (lblWrap) lblWrap.classList.remove('opacity-60', 'pointer-events-none');
      if (lblText) lblText.textContent = prevText;
    }
  };

  // 5b. Google Drive Gallery Picker Modal
  var cbt2DriveState = {
    inputId: '',
    wrapId: '',
    imgId: '',
    items: [],
  };

  function cbt2SetDriveBox(id, msg) {
    var el = document.getElementById(id);
    if (!el) return;
    if (!msg) {
      el.textContent = '';
      el.classList.add('hidden');
    } else {
      el.textContent = msg;
      el.classList.remove('hidden');
    }
  }

  function cbt2RenderDriveGalleryGrid() {
    var statusEl = document.getElementById('cbt2DriveGalleryStatus');
    var gridEl = document.getElementById('cbt2DriveGalleryGrid');
    if (!gridEl) return;
    var curInp = document.getElementById(cbt2DriveState.inputId);
    var curVal = curInp ? String(curInp.value || '').trim() : '';
    gridEl.innerHTML = '';
    if (!cbt2DriveState.items || cbt2DriveState.items.length === 0) {
      gridEl.classList.add('hidden');
      if (statusEl) {
        statusEl.textContent = 'Belum ada gambar tersimpan di folder Google Drive ini.';
        statusEl.classList.remove('hidden');
      }
      return;
    }
    if (statusEl) statusEl.classList.add('hidden');
    gridEl.classList.remove('hidden');
    cbt2DriveState.items.forEach(function (item) {
      var itemUrl = String(item.url || '');
      var isSelected = curVal !== '' && curVal === itemUrl;
      var card = document.createElement('div');
      card.className = 'rounded-xl border p-2 flex flex-col gap-2 bg-white transition-all ' + (
        isSelected ? 'border-emerald-500 ring-2 ring-emerald-200' : 'border-slate-200 hover:border-indigo-300'
      );
      var imgWrap = document.createElement('div');
      imgWrap.className = 'aspect-square rounded-lg bg-slate-50 border border-slate-100 overflow-hidden flex items-center justify-center';
      var img = document.createElement('img');
      img.src = itemUrl;
      img.alt = String(item.filename || 'Gambar Drive');
      img.loading = 'lazy';
      img.referrerPolicy = 'no-referrer';
      img.className = 'w-full h-full object-contain';
      imgWrap.appendChild(img);

      var nameEl = document.createElement('div');
      nameEl.className = 'text-[11px] font-medium text-slate-700 truncate';
      nameEl.title = String(item.filename || '');
      nameEl.textContent = String(item.filename || 'gambar');

      var btn = document.createElement('button');
      btn.type = 'button';
      btn.className = 'w-full px-2.5 py-1.5 text-[11px] font-semibold text-white rounded-lg cursor-pointer ' + (
        isSelected ? 'bg-emerald-600 hover:bg-emerald-700' : 'bg-indigo-600 hover:bg-indigo-700'
      );
      btn.textContent = isSelected ? 'Terpilih' : 'Pilih';
      btn.onclick = function () {
        var target = document.getElementById(cbt2DriveState.inputId);
        if (target) target.value = itemUrl;
        window.cbt2SyncImagePreview(cbt2DriveState.inputId, cbt2DriveState.wrapId, cbt2DriveState.imgId);
        window.cbt2CloseDriveGallery();
      };

      card.appendChild(imgWrap);
      card.appendChild(nameEl);
      card.appendChild(btn);
      gridEl.appendChild(card);
    });
  }

  window.cbt2LoadDriveGallery = async function () {
    var statusEl = document.getElementById('cbt2DriveGalleryStatus');
    var gridEl = document.getElementById('cbt2DriveGalleryGrid');
    if (statusEl) {
      statusEl.textContent = 'Memuat gambar dari Google Drive...';
      statusEl.classList.remove('hidden');
    }
    if (gridEl) gridEl.classList.add('hidden');
    cbt2SetDriveBox('cbt2DriveGalleryError', '');
    cbt2SetDriveBox('cbt2DriveGalleryNotice', '');
    try {
      var res;
      try {
        res = await SKSD.get('media_list', { _t: String(Date.now()) });
      } catch (getErr) {
        var errMsg = String((getErr && getErr.message) || '');
        if (/metode http|405|method not allowed/i.test(errMsg)) {
          res = await SKSD.post('media_list', {});
        } else {
          throw getErr;
        }
      }
      if (res && res.driveFolderId) {
        var fEl = document.getElementById('cbt2DriveFolderLabel');
        var lnkEl = document.getElementById('cbt2DriveOpenLink');
        if (fEl) fEl.textContent = res.driveFolderId;
        if (lnkEl) lnkEl.href = 'https://drive.google.com/drive/folders/' + encodeURIComponent(res.driveFolderId);
      }
      if (res && res.message) {
        cbt2SetDriveBox('cbt2DriveGalleryNotice', res.message);
      }
      cbt2DriveState.items = Array.isArray(res && res.items) ? res.items : [];
      cbt2RenderDriveGalleryGrid();
    } catch (err) {
      if (statusEl) statusEl.classList.add('hidden');
      cbt2SetDriveBox('cbt2DriveGalleryError', (err && err.message) || 'Gagal memuat galeri Google Drive.');
    }
  };

  window.cbt2OpenDriveGallery = function (inputId, wrapId, imgId, label) {
    cbt2DriveState.inputId = inputId;
    cbt2DriveState.wrapId = wrapId;
    cbt2DriveState.imgId = imgId;
    var lblEl = document.getElementById('cbt2DriveTargetLabel');
    if (lblEl) lblEl.textContent = label || 'Gambar Soal';
    var modal = document.getElementById('cbt2DriveGalleryModal');
    if (modal) modal.classList.remove('hidden');
    if (window.lucide && typeof window.lucide.createIcons === 'function') {
      try { window.lucide.createIcons(); } catch (_) {}
    }
    window.cbt2LoadDriveGallery();
  };

  window.cbt2CloseDriveGallery = function () {
    var modal = document.getElementById('cbt2DriveGalleryModal');
    if (modal) modal.classList.add('hidden');
  };

  window.cbt2HandleModalDriveUpload = async function (fileInput) {
    if (!fileInput || !fileInput.files || !fileInput.files[0]) return;
    var file = fileInput.files[0];
    fileInput.value = '';
    var btnWrap = document.getElementById('cbt2DriveUploadBtnWrap');
    var btnTxt = document.getElementById('cbt2DriveUploadBtnText');
    if (btnWrap) btnWrap.classList.add('opacity-60', 'pointer-events-none');
    if (btnTxt) btnTxt.textContent = 'Mengunggah...';
    cbt2SetDriveBox('cbt2DriveGalleryError', '');
    try {
      var item = await cbt2UploadFileToDrive(file, 'cbt2_soal');
      var target = document.getElementById(cbt2DriveState.inputId);
      if (target) target.value = item.url;
      window.cbt2SyncImagePreview(cbt2DriveState.inputId, cbt2DriveState.wrapId, cbt2DriveState.imgId);
      await window.cbt2LoadDriveGallery();
      window.cbt2CloseDriveGallery();
    } catch (err) {
      cbt2SetDriveBox('cbt2DriveGalleryError', (err && err.message) || 'Gagal mengunggah gambar ke Google Drive.');
    } finally {
      if (btnWrap) btnWrap.classList.remove('opacity-60', 'pointer-events-none');
      if (btnTxt) btnTxt.textContent = 'Upload Gambar Baru';
    }
  };

  // 6. Kelola Soal: Filters & Modal Create/Edit Soal
  (function initKelolaSoal() {
    var searchInp = document.getElementById('cbt2SoalSearchInput');
    var clearBtn = document.getElementById('cbt2SoalSearchClear');
    var typeTabs = document.querySelectorAll('.cbt2-type-tab');
    var cards = document.querySelectorAll('.cbt2-soal-card');
    var visibleEl = document.getElementById('cbt2SoalVisibleCount');
    var noMatchEl = document.getElementById('cbt2SoalNoMatch');
    var listWrap = document.getElementById('cbt2SoalListWrap');
    var activeType = 0;

    function applySoalFilter() {
      var q = searchInp ? (searchInp.value || '').trim().toLowerCase() : '';
      if (clearBtn) {
        clearBtn.classList.toggle('hidden', !q);
      }
      var shown = 0;
      cards.forEach(function (card) {
        var cj = parseInt(card.getAttribute('data-jenis') || '1', 10);
        var hay = (card.getAttribute('data-search') || '').toLowerCase();
        var okType = activeType === 0 || cj === activeType;
        var okQuery = !q || hay.indexOf(q) !== -1;
        var vis = okType && okQuery;
        card.classList.toggle('hidden', !vis);
        if (vis) shown++;
      });
      if (visibleEl) visibleEl.textContent = String(shown);
      if (noMatchEl && listWrap) {
        noMatchEl.classList.toggle('hidden', shown > 0 || cards.length === 0);
        listWrap.classList.toggle('hidden', shown === 0 && cards.length > 0);
      }
    }

    if (searchInp) searchInp.addEventListener('input', applySoalFilter);
    if (clearBtn && searchInp) {
      clearBtn.addEventListener('click', function () {
        searchInp.value = '';
        applySoalFilter();
        searchInp.focus();
      });
    }
    typeTabs.forEach(function (tab) {
      tab.addEventListener('click', function () {
        activeType = parseInt(tab.getAttribute('data-type') || '0', 10);
        typeTabs.forEach(function (t) {
          var tj = parseInt(t.getAttribute('data-type') || '0', 10);
          var isAct = tj === activeType;
          var dotEl = t.querySelector('.cbt2-tab-dot');
          var grad = t.getAttribute('data-active-grad') || '';
          var dotCls = t.getAttribute('data-dot') || '';
          // Reset base classes
          t.className = 'cbt2-type-tab px-3 py-1.5 rounded-xl text-xs font-semibold transition-all inline-flex items-center gap-1.5 whitespace-nowrap shrink-0 cursor-pointer';
          if (isAct) {
            if (tj === 0) {
              t.className += ' bg-slate-900 text-white shadow-sm';
            } else {
              t.className += ' bg-gradient-to-r ' + grad + ' text-white shadow-sm';
            }
            if (dotEl) {
              dotEl.className = 'cbt2-tab-dot w-2 h-2 rounded-full bg-white';
            }
          } else {
            t.className += ' bg-slate-100 text-slate-700 hover:bg-slate-200';
            if (dotEl) {
              dotEl.className = 'cbt2-tab-dot w-2 h-2 rounded-full ' + dotCls;
            }
          }
        });
        applySoalFilter();
      });
    });

    // Soal Create/Edit Modal helpers + Interactive Tarik Garis Menjodohkan Editor
    var soalModal = document.getElementById('cbt2SoalModal');
    var jenisSelect = document.getElementById('cbt2SoalJenisSelect');
    var openCreateBtn = document.getElementById('cbt2OpenCreateSoalBtn');
    var soalTextEl = document.getElementById('cbt2SoalTextInput');

    if (soalTextEl) {
      soalTextEl.addEventListener('input', function () {
        window.cbt2UpdatePreview('cbt2SoalTextInput', 'cbt2SoalPreview', 'cbt2SoalPreviewWrap');
      });
    }

    var JODOH_COLORS = ['#0d9488', '#4f46e5', '#d97706', '#e11d48', '#0284c7', '#7c3aed', '#059669', '#db2777'];
    var jodohBoardEl = document.getElementById('cbt2JodohBoard');
    var jodohSvgEl = document.getElementById('cbt2JodohSvg');
    var jodohLeftRowsEl = document.getElementById('cbt2JodohLeftRows');
    var jodohRightRowsEl = document.getElementById('cbt2JodohRightRows');
    var jodohMapInput = document.getElementById('cbt2JodohMapInput');
    var jodohCountBadgeEl = document.getElementById('cbt2JodohCountBadge');
    var jodohPickHintEl = document.getElementById('cbt2JodohPickHint');
    var addJodohLeftBtn = document.getElementById('cbt2AddJodohLeftBtn');
    var addJodohRightBtn = document.getElementById('cbt2AddJodohRightBtn');
    var straightJodohBtn = document.getElementById('cbt2JodohStraightBtn');
    var resetJodohBtn = document.getElementById('cbt2JodohResetBtn');
    var jodohResizeObserver = null;

    var jodohState = {
      kiri: ['Pernyataan 1', 'Pernyataan 2'],
      kanan: ['Pasangan A', 'Pasangan B'],
      map: { '0': ['0'], '1': ['1'] },
      activePick: null,
      drag: null
    };

    function countJodohLines() {
      var total = 0;
      Object.keys(jodohState.map || {}).forEach(function (k) {
        var arr = jodohState.map[k];
        if (Array.isArray(arr)) total += arr.length;
      });
      return total;
    }

    function syncJodohMapInput() {
      if (jodohMapInput) {
        jodohMapInput.value = JSON.stringify(jodohState.map || {});
      }
      if (jodohCountBadgeEl) {
        jodohCountBadgeEl.textContent = countJodohLines() + ' garis';
      }
      if (jodohPickHintEl) {
        if (jodohState.activePick) {
          jodohPickHintEl.textContent = jodohState.activePick.side === 'left'
            ? ('Pernyataan #' + (jodohState.activePick.idx + 1) + ' dipilih — klik pasangan kanan untuk menarik garis.')
            : ('Pasangan ' + String.fromCharCode(65 + (jodohState.activePick.idx % 26)) + ' dipilih — klik pernyataan kiri untuk menarik garis.');
          jodohPickHintEl.classList.remove('hidden');
        } else {
          jodohPickHintEl.classList.add('hidden');
        }
      }
    }

    function drawJodohSvg() {
      if (!jodohBoardEl || !jodohSvgEl) return;
      var br = jodohBoardEl.getBoundingClientRect();
      if (br.width <= 0 || br.height <= 0) return;
      jodohSvgEl.setAttribute('viewBox', '0 0 ' + br.width + ' ' + br.height);
      jodohSvgEl.setAttribute('width', String(br.width));
      jodohSvgEl.setAttribute('height', String(br.height));
      while (jodohSvgEl.firstChild) jodohSvgEl.removeChild(jodohSvgEl.firstChild);

      var ns = 'http://www.w3.org/2000/svg';
      var getDotByIdx = function (side, idx) {
        return jodohBoardEl.querySelector('[data-ed-dot="' + side + '"][data-ed-idx="' + idx + '"]');
      };

      Object.keys(jodohState.map || {}).forEach(function (kStr) {
        var kIdx = parseInt(kStr, 10);
        if (isNaN(kIdx)) return;
        var lDot = getDotByIdx('left', kIdx);
        if (!lDot) return;
        var lr = lDot.getBoundingClientRect();
        var x1 = lr.left + lr.width / 2 - br.left;
        var y1 = lr.top + lr.height / 2 - br.top;
        var targets = Array.isArray(jodohState.map[kStr]) ? jodohState.map[kStr] : [];
        var color = JODOH_COLORS[kIdx % JODOH_COLORS.length];

        targets.forEach(function (rStr) {
          var rIdx = parseInt(rStr, 10);
          if (isNaN(rIdx)) return;
          var rDot = getDotByIdx('right', rIdx);
          if (!rDot) return;
          var rr = rDot.getBoundingClientRect();
          var x2 = rr.left + rr.width / 2 - br.left;
          var y2 = rr.top + rr.height / 2 - br.top;
          var dx = Math.max(28, Math.abs(x2 - x1) * 0.5);
          var d = 'M ' + x1 + ' ' + y1 + ' C ' + (x1 + dx) + ' ' + y1 + ', ' + (x2 - dx) + ' ' + y2 + ', ' + x2 + ' ' + y2;

          var hit = document.createElementNS(ns, 'path');
          hit.setAttribute('d', d);
          hit.setAttribute('fill', 'none');
          hit.setAttribute('stroke', 'transparent');
          hit.setAttribute('stroke-width', '14');
          hit.setAttribute('stroke-linecap', 'round');
          hit.style.pointerEvents = jodohState.drag ? 'none' : 'stroke';
          hit.style.cursor = 'pointer';
          hit.addEventListener('click', function () {
            var filtered = (jodohState.map[kStr] || []).filter(function (v) { return String(v) !== String(rIdx); });
            if (filtered.length > 0) jodohState.map[kStr] = filtered;
            else delete jodohState.map[kStr];
            renderJodohBoard();
          });

          var vis = document.createElementNS(ns, 'path');
          vis.setAttribute('d', d);
          vis.setAttribute('fill', 'none');
          vis.setAttribute('stroke', color);
          vis.setAttribute('stroke-width', '3');
          vis.setAttribute('stroke-linecap', 'round');

          var c1 = document.createElementNS(ns, 'circle');
          c1.setAttribute('cx', String(x1));
          c1.setAttribute('cy', String(y1));
          c1.setAttribute('r', '4');
          c1.setAttribute('fill', color);

          var c2 = document.createElementNS(ns, 'circle');
          c2.setAttribute('cx', String(x2));
          c2.setAttribute('cy', String(y2));
          c2.setAttribute('r', '4');
          c2.setAttribute('fill', color);

          jodohSvgEl.appendChild(hit);
          jodohSvgEl.appendChild(vis);
          jodohSvgEl.appendChild(c1);
          jodohSvgEl.appendChild(c2);
        });
      });

      if (jodohState.drag && jodohState.drag.moved) {
        var ds = jodohState.drag;
        var dxP = Math.max(24, Math.abs(ds.curX - ds.startX) * 0.45);
        var dP = ds.fromSide === 'left'
          ? 'M ' + ds.startX + ' ' + ds.startY + ' C ' + (ds.startX + dxP) + ' ' + ds.startY + ', ' + (ds.curX - dxP) + ' ' + ds.curY + ', ' + ds.curX + ' ' + ds.curY
          : 'M ' + ds.startX + ' ' + ds.startY + ' C ' + (ds.startX - dxP) + ' ' + ds.startY + ', ' + (ds.curX + dxP) + ' ' + ds.curY + ', ' + ds.curX + ' ' + ds.curY;
        var prevPath = document.createElementNS(ns, 'path');
        prevPath.setAttribute('d', dP);
        prevPath.setAttribute('fill', 'none');
        prevPath.setAttribute('stroke', ds.fromSide === 'left' ? JODOH_COLORS[ds.fromIdx % JODOH_COLORS.length] : '#0d9488');
        prevPath.setAttribute('stroke-width', '3');
        prevPath.setAttribute('stroke-dasharray', '6 4');
        prevPath.setAttribute('stroke-linecap', 'round');
        jodohSvgEl.appendChild(prevPath);
      }
    }

    function scheduleDrawJodohSvg() {
      window.requestAnimationFrame(drawJodohSvg);
      window.setTimeout(drawJodohSvg, 160);
    }

    function observeJodohCards() {
      if (typeof ResizeObserver === 'undefined' || !jodohBoardEl) return;
      if (jodohResizeObserver) jodohResizeObserver.disconnect();
      jodohResizeObserver = new ResizeObserver(function () {
        window.requestAnimationFrame(drawJodohSvg);
      });
      jodohResizeObserver.observe(jodohBoardEl);
      jodohBoardEl.querySelectorAll('[data-ed-side]').forEach(function (card) {
        jodohResizeObserver.observe(card);
      });
    }

    function connectJodohPair(kIdx, rIdx) {
      var kKey = String(kIdx);
      var rKey = String(rIdx);
      var cur = jodohState.map[kKey];
      if (Array.isArray(cur) && cur.length === 1 && cur[0] === rKey) {
        delete jodohState.map[kKey];
      } else {
        jodohState.map[kKey] = [rKey];
      }
      jodohState.activePick = null;
      renderJodohBoard();
    }

    function startEditorJodohDrag(ev, side, idx, dotEl) {
      if (ev.button !== 0 && ev.pointerType === 'mouse') return;
      ev.preventDefault();
      if (!jodohBoardEl || !dotEl) return;
      var br = jodohBoardEl.getBoundingClientRect();
      var dr = dotEl.getBoundingClientRect();
      jodohState.drag = {
        fromSide: side,
        fromIdx: idx,
        startX: dr.left + dr.width / 2 - br.left,
        startY: dr.top + dr.height / 2 - br.top,
        curX: ev.clientX - br.left,
        curY: ev.clientY - br.top,
        moved: false
      };
    }

    window.addEventListener('pointermove', function (ev) {
      if (!jodohState.drag || !jodohBoardEl) return;
      var br = jodohBoardEl.getBoundingClientRect();
      var cx = ev.clientX - br.left;
      var cy = ev.clientY - br.top;
      var dist = Math.hypot(cx - jodohState.drag.startX, cy - jodohState.drag.startY);
      jodohState.drag.curX = cx;
      jodohState.drag.curY = cy;
      if (dist > 6) jodohState.drag.moved = true;
      drawJodohSvg();
    });

    window.addEventListener('pointercancel', function () {
      if (!jodohState.drag) return;
      jodohState.drag = null;
      drawJodohSvg();
    });

    window.addEventListener('pointerup', function (ev) {
      var ds = jodohState.drag;
      if (!ds) return;
      jodohState.drag = null;
      if (!ds.moved) {
        if (!jodohState.activePick) {
          jodohState.activePick = { side: ds.fromSide, idx: ds.fromIdx };
        } else if (jodohState.activePick.side === ds.fromSide && jodohState.activePick.idx === ds.fromIdx) {
          jodohState.activePick = null;
        } else if (jodohState.activePick.side === ds.fromSide) {
          jodohState.activePick = { side: ds.fromSide, idx: ds.fromIdx };
        } else {
          var kI = ds.fromSide === 'left' ? ds.fromIdx : jodohState.activePick.idx;
          var rI = ds.fromSide === 'right' ? ds.fromIdx : jodohState.activePick.idx;
          connectJodohPair(kI, rI);
          return;
        }
        renderJodohBoard();
        return;
      }
      var under = document.elementFromPoint(ev.clientX, ev.clientY);
      var targetEl = under && under.closest ? under.closest('[data-ed-side][data-ed-idx]') : null;
      if (targetEl) {
        var tSide = targetEl.getAttribute('data-ed-side');
        var tIdx = parseInt(targetEl.getAttribute('data-ed-idx') || '-1', 10);
        if (tSide && tSide !== ds.fromSide && tIdx >= 0) {
          var kIdx = ds.fromSide === 'left' ? ds.fromIdx : tIdx;
          var rIdx = ds.fromSide === 'right' ? ds.fromIdx : tIdx;
          jodohState.map[String(kIdx)] = [String(rIdx)];
          jodohState.activePick = null;
          renderJodohBoard();
          return;
        }
      }
      drawJodohSvg();
    });

    function createJodohPreviewEl(prefix, idx) {
      var wrap = document.createElement('div');
      wrap.id = prefix + 'Preview' + idx + 'Wrap';
      wrap.className = 'hidden px-2.5 py-1.5 bg-indigo-50/70 border border-indigo-200/80 rounded-lg text-xs text-slate-900 overflow-x-auto max-w-full';
      var title = document.createElement('div');
      title.className = 'text-[9px] font-bold uppercase tracking-wide text-indigo-600 mb-0.5';
      title.textContent = 'Pratinjau Equation';
      var body = document.createElement('div');
      body.id = prefix + 'Preview' + idx;
      body.className = 'leading-relaxed';
      wrap.appendChild(title);
      wrap.appendChild(body);
      return { wrap: wrap, body: body };
    }

    function createRumusMiniBtn(label, inputEl, previewId, onAfter) {
      var btn = document.createElement('button');
      btn.type = 'button';
      btn.title = 'Sisipkan rumus ke ' + label;
      btn.className = 'px-1.5 py-0.5 text-[10px] font-bold text-indigo-700 bg-indigo-50 hover:bg-indigo-100 border border-indigo-200 rounded-md inline-flex items-center gap-0.5 cursor-pointer transition-colors shrink-0';
      var sym = document.createElement('span');
      sym.className = 'font-serif font-bold text-xs leading-none';
      sym.innerHTML = '&#931;';
      var txt = document.createElement('span');
      txt.textContent = 'Rumus';
      btn.appendChild(sym);
      btn.appendChild(txt);
      btn.addEventListener('click', function (e) {
        e.stopPropagation();
        window.cbt2OpenMathModal(inputEl, label, previewId, onAfter);
      });
      return btn;
    }

    function refreshAllJodohPreviews() {
      jodohState.kiri.forEach(function (val, kIdx) {
        var p = document.getElementById('cbt2JodohLeftPreview' + kIdx);
        var w = document.getElementById('cbt2JodohLeftPreview' + kIdx + 'Wrap');
        if (p && w) window.cbt2RenderPreviewValue(val, p, w);
      });
      jodohState.kanan.forEach(function (val, rIdx) {
        var p = document.getElementById('cbt2JodohRightPreview' + rIdx);
        var w = document.getElementById('cbt2JodohRightPreview' + rIdx + 'Wrap');
        if (p && w) window.cbt2RenderPreviewValue(val, p, w);
      });
      scheduleDrawJodohSvg();
    }

    window.cbt2RefreshMathPreviews = function () {
      window.cbt2UpdatePreview('cbt2SoalTextInput', 'cbt2SoalPreview', 'cbt2SoalPreviewWrap');
      window.cbt2UpdatePreview('cbt2KeyTextInput', 'cbt2KeyPreview', 'cbt2KeyPreviewWrap');
      ['A', 'B', 'C', 'D', 'E'].forEach(function (l) {
        window.cbt2UpdatePreview('cbt2OpsiInput' + l, 'cbt2OpsiPreview' + l, 'cbt2OpsiPreview' + l + 'Wrap');
      });
      refreshAllJodohPreviews();
    };

    function renderJodohBoard() {
      if (!jodohLeftRowsEl || !jodohRightRowsEl) return;
      jodohLeftRowsEl.innerHTML = '';
      jodohRightRowsEl.innerHTML = '';

      var rightMatchColors = {};
      jodohState.kiri.forEach(function (_, kIdx) {
        var arr = Array.isArray(jodohState.map[String(kIdx)]) ? jodohState.map[String(kIdx)] : [];
        arr.forEach(function (rStr) {
          if (!rightMatchColors[rStr]) {
            rightMatchColors[rStr] = JODOH_COLORS[kIdx % JODOH_COLORS.length];
          }
        });
      });

      jodohState.kiri.forEach(function (val, kIdx) {
        var color = JODOH_COLORS[kIdx % JODOH_COLORS.length];
        var isLinked = Array.isArray(jodohState.map[String(kIdx)]) && jodohState.map[String(kIdx)].length > 0;
        var isPicked = jodohState.activePick && jodohState.activePick.side === 'left' && jodohState.activePick.idx === kIdx;

        var card = document.createElement('div');
        card.setAttribute('data-ed-side', 'left');
        card.setAttribute('data-ed-idx', String(kIdx));
        card.className = 'rounded-xl border bg-white p-2.5 shadow-xs flex items-center justify-between gap-2 transition-all min-w-0 ' + (isPicked ? 'ring-2 ring-teal-500/40 bg-teal-50/40' : '');
        card.style.borderColor = (isPicked || isLinked) ? color : '#e2e8f0';

        var body = document.createElement('div');
        body.className = 'min-w-0 flex-1 space-y-1.5';
        var topRow = document.createElement('div');
        topRow.className = 'flex flex-wrap items-center justify-between gap-1';
        var numBadge = document.createElement('span');
        numBadge.className = 'inline-flex items-center justify-center w-5 h-5 rounded-md text-[10px] font-mono font-bold text-white shrink-0';
        numBadge.style.backgroundColor = color;
        numBadge.textContent = String(kIdx + 1);
        topRow.appendChild(numBadge);

        var btns = document.createElement('div');
        btns.className = 'flex items-center gap-1 ml-auto';

        var inp = document.createElement('input');
        inp.type = 'text';
        inp.id = 'cbt2JodohLeftInput' + kIdx;
        inp.name = 'jodoh_left[]';
        inp.value = val || '';
        inp.placeholder = 'Pernyataan ' + (kIdx + 1) + '... ($...$ untuk rumus)';
        inp.className = 'w-full px-2.5 py-1.5 text-xs bg-slate-50 focus:bg-white border border-slate-200 focus:border-amber-400 rounded-lg outline-none';

        var preview = createJodohPreviewEl('cbt2JodohLeft', kIdx);
        var updateLeftVal = function () {
          jodohState.kiri[kIdx] = inp.value;
          window.cbt2RenderPreviewValue(inp.value, preview.body, preview.wrap);
          scheduleDrawJodohSvg();
        };
        inp.addEventListener('input', updateLeftVal);

        btns.appendChild(createRumusMiniBtn('Pernyataan Kiri #' + (kIdx + 1), inp, 'cbt2JodohLeftPreview' + kIdx, updateLeftVal));

        if (jodohState.kiri.length > 1) {
          var delBtn = document.createElement('button');
          delBtn.type = 'button';
          delBtn.className = 'px-1.5 py-0.5 text-[10px] font-bold text-rose-600 hover:bg-rose-50 rounded-md cursor-pointer';
          delBtn.textContent = 'Hapus';
          delBtn.addEventListener('click', function (e) {
            e.stopPropagation();
            jodohState.kiri.splice(kIdx, 1);
            var nextMap = {};
            Object.keys(jodohState.map).forEach(function (ks) {
              var kn = parseInt(ks, 10);
              if (kn === kIdx) return;
              var shifted = kn > kIdx ? kn - 1 : kn;
              nextMap[String(shifted)] = jodohState.map[ks];
            });
            jodohState.map = nextMap;
            jodohState.activePick = null;
            renderJodohBoard();
          });
          btns.appendChild(delBtn);
        }
        topRow.appendChild(btns);

        body.appendChild(topRow);
        body.appendChild(inp);
        body.appendChild(preview.wrap);
        window.cbt2RenderPreviewValue(val || '', preview.body, preview.wrap);

        var dot = document.createElement('button');
        dot.type = 'button';
        dot.setAttribute('data-ed-dot', 'left');
        dot.setAttribute('data-ed-side', 'left');
        dot.setAttribute('data-ed-idx', String(kIdx));
        dot.title = 'Tarik garis atau klik untuk menghubungkan';
        dot.style.touchAction = 'none';
        dot.style.borderColor = color;
        dot.style.backgroundColor = (isLinked || isPicked) ? color : '#ffffff';
        dot.className = 'w-5 h-5 sm:w-6 sm:h-6 rounded-full border-2 shrink-0 flex items-center justify-center shadow-xs hover:scale-110 transition-transform cursor-crosshair';
        var innerDot = document.createElement('span');
        innerDot.className = 'w-2 h-2 rounded-full ' + ((isLinked || isPicked) ? 'bg-white' : 'bg-slate-300');
        dot.appendChild(innerDot);
        dot.addEventListener('pointerdown', function (e) {
          e.stopPropagation();
          startEditorJodohDrag(e, 'left', kIdx, dot);
        });

        card.appendChild(body);
        card.appendChild(dot);
        jodohLeftRowsEl.appendChild(card);
      });

      jodohState.kanan.forEach(function (val, rIdx) {
        var matchedColor = rightMatchColors[String(rIdx)] || '';
        var isPicked = jodohState.activePick && jodohState.activePick.side === 'right' && jodohState.activePick.idx === rIdx;
        var letter = String.fromCharCode(65 + (rIdx % 26));

        var card = document.createElement('div');
        card.setAttribute('data-ed-side', 'right');
        card.setAttribute('data-ed-idx', String(rIdx));
        card.className = 'rounded-xl border bg-white p-2.5 shadow-xs flex items-center justify-between gap-2 transition-all min-w-0 ' + (isPicked ? 'ring-2 ring-teal-500/40 bg-teal-50/40' : '');
        card.style.borderColor = isPicked ? '#0d9488' : (matchedColor || '#e2e8f0');

        var dot = document.createElement('button');
        dot.type = 'button';
        dot.setAttribute('data-ed-dot', 'right');
        dot.setAttribute('data-ed-side', 'right');
        dot.setAttribute('data-ed-idx', String(rIdx));
        dot.title = 'Tarik atau klik untuk memasangkan';
        dot.style.touchAction = 'none';
        dot.style.borderColor = matchedColor || '#0d9488';
        dot.style.backgroundColor = (matchedColor || isPicked) ? (matchedColor || '#0d9488') : '#ffffff';
        dot.className = 'w-5 h-5 sm:w-6 sm:h-6 rounded-full border-2 shrink-0 flex items-center justify-center shadow-xs hover:scale-110 transition-transform cursor-crosshair';
        var innerDot = document.createElement('span');
        innerDot.className = 'w-2 h-2 rounded-full ' + ((matchedColor || isPicked) ? 'bg-white' : 'bg-slate-300');
        dot.appendChild(innerDot);
        dot.addEventListener('pointerdown', function (e) {
          e.stopPropagation();
          startEditorJodohDrag(e, 'right', rIdx, dot);
        });

        var body = document.createElement('div');
        body.className = 'min-w-0 flex-1 space-y-1.5';
        var topRow = document.createElement('div');
        topRow.className = 'flex flex-wrap items-center justify-between gap-1';
        var letterBadge = document.createElement('span');
        letterBadge.className = 'inline-flex items-center justify-center px-1.5 h-5 rounded-md text-[10px] font-mono font-bold bg-slate-100 text-slate-700 shrink-0';
        letterBadge.textContent = letter;
        topRow.appendChild(letterBadge);

        var btns = document.createElement('div');
        btns.className = 'flex items-center gap-1 ml-auto';

        var inp = document.createElement('input');
        inp.type = 'text';
        inp.id = 'cbt2JodohRightInput' + rIdx;
        inp.name = 'jodoh_right[]';
        inp.value = val || '';
        inp.placeholder = 'Pasangan ' + letter + '... ($...$ untuk rumus)';
        inp.className = 'w-full px-2.5 py-1.5 text-xs bg-slate-50 focus:bg-white border border-slate-200 focus:border-amber-400 rounded-lg outline-none';

        var preview = createJodohPreviewEl('cbt2JodohRight', rIdx);
        var updateRightVal = function () {
          jodohState.kanan[rIdx] = inp.value;
          window.cbt2RenderPreviewValue(inp.value, preview.body, preview.wrap);
          scheduleDrawJodohSvg();
        };
        inp.addEventListener('input', updateRightVal);

        btns.appendChild(createRumusMiniBtn('Pasangan Kanan ' + letter, inp, 'cbt2JodohRightPreview' + rIdx, updateRightVal));

        if (jodohState.kanan.length > 1) {
          var delBtn = document.createElement('button');
          delBtn.type = 'button';
          delBtn.className = 'px-1.5 py-0.5 text-[10px] font-bold text-rose-600 hover:bg-rose-50 rounded-md cursor-pointer';
          delBtn.textContent = 'Hapus';
          delBtn.addEventListener('click', function (e) {
            e.stopPropagation();
            jodohState.kanan.splice(rIdx, 1);
            var nextMap = {};
            Object.keys(jodohState.map).forEach(function (ks) {
              var arr = Array.isArray(jodohState.map[ks]) ? jodohState.map[ks] : [];
              var shifted = arr.map(function (rs) { return parseInt(rs, 10); })
                .filter(function (rn) { return !isNaN(rn) && rn !== rIdx; })
                .map(function (rn) { return String(rn > rIdx ? rn - 1 : rn); });
              if (shifted.length > 0) nextMap[ks] = shifted;
            });
            jodohState.map = nextMap;
            jodohState.activePick = null;
            renderJodohBoard();
          });
          btns.appendChild(delBtn);
        }
        topRow.appendChild(btns);

        body.appendChild(topRow);
        body.appendChild(inp);
        body.appendChild(preview.wrap);
        window.cbt2RenderPreviewValue(val || '', preview.body, preview.wrap);

        card.appendChild(dot);
        card.appendChild(body);
        jodohRightRowsEl.appendChild(card);
      });

      syncJodohMapInput();
      observeJodohCards();
      scheduleDrawJodohSvg();
    }

    function ensureJodohState(kiriArr, kananArr, mapObj) {
      jodohState.kiri = (Array.isArray(kiriArr) && kiriArr.length > 0) ? kiriArr.slice() : ['Pernyataan 1', 'Pernyataan 2'];
      jodohState.kanan = (Array.isArray(kananArr) && kananArr.length > 0) ? kananArr.slice() : ['Pasangan A', 'Pasangan B'];
      jodohState.map = (mapObj && typeof mapObj === 'object') ? JSON.parse(JSON.stringify(mapObj)) : { '0': ['0'], '1': ['1'] };
      jodohState.activePick = null;
      jodohState.drag = null;
      renderJodohBoard();
    }

    if (addJodohLeftBtn) {
      addJodohLeftBtn.addEventListener('click', function () {
        jodohState.kiri.push('Pernyataan ' + (jodohState.kiri.length + 1));
        renderJodohBoard();
      });
    }
    if (addJodohRightBtn) {
      addJodohRightBtn.addEventListener('click', function () {
        jodohState.kanan.push('Pasangan ' + String.fromCharCode(65 + (jodohState.kanan.length % 26)));
        renderJodohBoard();
      });
    }
    if (straightJodohBtn) {
      straightJodohBtn.addEventListener('click', function () {
        var nextMap = {};
        var count = Math.min(jodohState.kiri.length, jodohState.kanan.length);
        for (var i = 0; i < count; i++) {
          nextMap[String(i)] = [String(i)];
        }
        jodohState.map = nextMap;
        jodohState.activePick = null;
        renderJodohBoard();
      });
    }
    if (resetJodohBtn) {
      resetJodohBtn.addEventListener('click', function () {
        jodohState.map = {};
        jodohState.activePick = null;
        renderJodohBoard();
      });
    }
    window.addEventListener('resize', scheduleDrawJodohSvg);

    function syncModalJenisFields() {
      if (!jenisSelect) return;
      var j = parseInt(jenisSelect.value || '1', 10);
      var opsiWrap = document.getElementById('cbt2ModalOpsiWrap');
      var opsiLbl = document.getElementById('cbt2ModalOpsiLabel');
      var jodohWrap = document.getElementById('cbt2ModalJodohWrap');
      var keyWrap = document.getElementById('cbt2ModalKeyWrap');
      var keyLbl = document.getElementById('cbt2ModalKeyLabel');
      var keyInp = document.getElementById('cbt2KeyTextInput');

      var radios = document.querySelectorAll('.cbt2-pg-radio');
      var checks = document.querySelectorAll('.cbt2-komp-check');

      if (j === 1 || j === 2) {
        if (opsiWrap) opsiWrap.classList.remove('hidden');
        radios.forEach(function (r) { r.classList.toggle('hidden', j !== 1); });
        checks.forEach(function (c) { c.classList.toggle('hidden', j !== 2); });
        if (opsiLbl) {
          opsiLbl.textContent = j === 1
            ? 'Opsi Pilihan A-E, Gambar & Kunci Jawaban'
            : 'Opsi Pilihan A-E, Gambar & Centang Semua Kunci Benar';
        }
      } else {
        if (opsiWrap) opsiWrap.classList.add('hidden');
        radios.forEach(function (r) { r.classList.add('hidden'); });
        checks.forEach(function (c) { c.classList.add('hidden'); });
      }

      if (jodohWrap) jodohWrap.classList.toggle('hidden', j !== 3);
      if (keyWrap) keyWrap.classList.toggle('hidden', j !== 4 && j !== 5);
      if (keyLbl && keyInp) {
        if (j === 4) {
          keyLbl.textContent = 'Kunci Jawaban Singkat (Auto-grade)';
          keyInp.name = 'jawaban_isian';
          keyInp.placeholder = 'Contoh: Jakarta';
        } else if (j === 5) {
          keyLbl.textContent = 'Pedoman / Kunci Jawaban Uraian (Opsional)';
          keyInp.name = 'jawaban_esai';
          keyInp.placeholder = 'Poin-poin penilaian uraian...';
        }
      }
      if (j === 3) {
        scheduleDrawJodohSvg();
      }
    }

    if (jenisSelect) jenisSelect.addEventListener('change', syncModalJenisFields);

    window.cbt2OpenSoalCreate = function () {
      if (!soalModal) return;
      var titleEl = document.getElementById('cbt2SoalModalTitle');
      if (titleEl) titleEl.textContent = 'Tambah Butir Soal (5 Tipe AKM)';
      var idInp = document.getElementById('cbt2SoalIdInput');
      if (idInp) idInp.value = '0';
      var tampInp = document.getElementById('cbt2SoalTampilInput');
      if (tampInp) tampInp.value = '1';
      if (jenisSelect) jenisSelect.value = '1';
      if (soalTextEl) soalTextEl.value = '';
      var fileInp = document.getElementById('cbt2SoalFileInput');
      if (fileInp) fileInp.value = '';
      window.cbt2SyncImagePreview('cbt2SoalFileInput', 'cbt2SoalFilePreviewWrap', 'cbt2SoalFilePreview');

      ['A', 'B', 'C', 'D', 'E'].forEach(function (l) {
        var oi = document.getElementById('cbt2OpsiInput' + l);
        if (oi) oi.value = '';
        var ofi = document.getElementById('cbt2OpsiFileInput' + l);
        if (ofi) ofi.value = '';
        window.cbt2SyncImagePreview('cbt2OpsiFileInput' + l, 'cbt2OpsiFileWrap' + l, 'cbt2OpsiFilePreview' + l);
        window.cbt2UpdatePreview('cbt2OpsiInput' + l, 'cbt2OpsiPreview' + l, 'cbt2OpsiPreview' + l + 'Wrap');
        var pgR = document.getElementById('cbt2PgRadio' + l);
        if (pgR) pgR.checked = (l === 'A');
        var kC = document.getElementById('cbt2KompCheck' + l);
        if (kC) kC.checked = (l === 'A');
      });

      var keyInp = document.getElementById('cbt2KeyTextInput');
      if (keyInp) keyInp.value = '';
      ensureJodohState(['Pernyataan 1', 'Pernyataan 2'], ['Pasangan A', 'Pasangan B'], { '0': ['0'], '1': ['1'] });
      syncModalJenisFields();
      window.cbt2UpdatePreview('cbt2SoalTextInput', 'cbt2SoalPreview', 'cbt2SoalPreviewWrap');
      window.cbt2UpdatePreview('cbt2KeyTextInput', 'cbt2KeyPreview', 'cbt2KeyPreviewWrap');
      showImgUploadError('');

      soalModal.classList.remove('hidden');
      soalModal.classList.add('flex');
      refreshIcons();
    };

    window.cbt2OpenSoalEdit = function (btn) {
      if (!soalModal || !btn) return;
      var raw = btn.getAttribute('data-soal') || '{}';
      var data;
      try {
        data = JSON.parse(raw);
      } catch (e) {
        return;
      }
      var titleEl = document.getElementById('cbt2SoalModalTitle');
      if (titleEl) titleEl.textContent = 'Edit Butir Soal';
      var idInp = document.getElementById('cbt2SoalIdInput');
      if (idInp) idInp.value = String(data.id_soal || 0);
      var tampInp = document.getElementById('cbt2SoalTampilInput');
      if (tampInp) tampInp.value = String(typeof data.tampilkan === 'number' ? data.tampilkan : 1);

      var j = parseInt(String(data.jenis || 1), 10);
      if (jenisSelect) jenisSelect.value = String(j);
      if (soalTextEl) soalTextEl.value = data.soal || '';
      var fileInp = document.getElementById('cbt2SoalFileInput');
      if (fileInp) fileInp.value = data.file || '';
      window.cbt2SyncImagePreview('cbt2SoalFileInput', 'cbt2SoalFilePreviewWrap', 'cbt2SoalFilePreview');

      var jawStr = String(data.jawaban || '');
      var pgJaw = j === 1 ? (jawStr.trim().toUpperCase() || 'A') : 'A';
      var kompArr = ['A'];
      if (j === 2) {
        try {
          var parsedK = JSON.parse(jawStr);
          if (Array.isArray(parsedK) && parsedK.length > 0) {
            kompArr = parsedK.map(function (v) { return String(v).trim().toUpperCase(); });
          }
        } catch (e) {}
      }

      ['A', 'B', 'C', 'D', 'E'].forEach(function (l) {
        var low = l.toLowerCase();
        var oi = document.getElementById('cbt2OpsiInput' + l);
        if (oi) oi.value = data['opsi_' + low] || '';
        var ofi = document.getElementById('cbt2OpsiFileInput' + l);
        if (ofi) ofi.value = data['file_' + low] || '';
        window.cbt2SyncImagePreview('cbt2OpsiFileInput' + l, 'cbt2OpsiFileWrap' + l, 'cbt2OpsiFilePreview' + l);
        window.cbt2UpdatePreview('cbt2OpsiInput' + l, 'cbt2OpsiPreview' + l, 'cbt2OpsiPreview' + l + 'Wrap');
        var pgR = document.getElementById('cbt2PgRadio' + l);
        if (pgR) pgR.checked = (l === pgJaw);
        var kC = document.getElementById('cbt2KompCheck' + l);
        if (kC) kC.checked = kompArr.indexOf(l) !== -1;
      });

      var edKiri = ['Pernyataan 1', 'Pernyataan 2'];
      var edKanan = ['Pasangan A', 'Pasangan B'];
      var edMap = { '0': ['0'], '1': ['1'] };
      if (j === 3) {
        try {
          var pj = JSON.parse(jawStr);
          if (pj && Array.isArray(pj.kiri) && pj.kiri.length > 0) {
            edKiri = pj.kiri.map(function (x) { return String(x || ''); });
            edKanan = Array.isArray(pj.kanan) && pj.kanan.length > 0
              ? pj.kanan.map(function (x) { return String(x || ''); })
              : ['Pasangan A'];
            edMap = (pj.jawaban && typeof pj.jawaban === 'object') ? pj.jawaban : {};
          } else if (pj && pj.jawaban && typeof pj.jawaban === 'object') {
            var tmpK = [];
            var tmpR = [];
            var tmpM = {};
            Object.keys(pj.jawaban).forEach(function (kl, idxP) {
              var vr = pj.jawaban[kl];
              var rStr = Array.isArray(vr) ? String(vr[0] || '') : String(vr || '');
              tmpK.push(kl);
              tmpR.push(rStr);
              tmpM[String(idxP)] = [String(idxP)];
            });
            if (tmpK.length > 0) {
              edKiri = tmpK;
              edKanan = tmpR;
              edMap = tmpM;
            }
          }
        } catch (e) {}
      }
      ensureJodohState(edKiri, edKanan, edMap);

      var keyInp = document.getElementById('cbt2KeyTextInput');
      if (keyInp) keyInp.value = (j === 4 || j === 5) ? jawStr : '';

      syncModalJenisFields();
      window.cbt2UpdatePreview('cbt2SoalTextInput', 'cbt2SoalPreview', 'cbt2SoalPreviewWrap');
      window.cbt2UpdatePreview('cbt2KeyTextInput', 'cbt2KeyPreview', 'cbt2KeyPreviewWrap');
      showImgUploadError('');

      soalModal.classList.remove('hidden');
      soalModal.classList.add('flex');
      refreshIcons();
    };

    window.cbt2CloseSoalModal = function () {
      if (!soalModal) return;
      soalModal.classList.add('hidden');
      soalModal.classList.remove('flex');
    };

    if (openCreateBtn) {
      openCreateBtn.addEventListener('click', window.cbt2OpenSoalCreate);
    }

    // If modal opened via ?edit_soal=..., sync previews & jenis fields on load
    if (soalModal && !soalModal.classList.contains('hidden')) {
      var ssrJ = jenisSelect ? parseInt(jenisSelect.value || '1', 10) : 1;
      if (ssrJ === 3 && jodohBoardEl) {
        var initRaw = jodohBoardEl.getAttribute('data-init-jodoh') || '';
        var sKiri = ['Pernyataan 1', 'Pernyataan 2'];
        var sKanan = ['Pasangan A', 'Pasangan B'];
        var sMap = { '0': ['0'], '1': ['1'] };
        if (initRaw) {
          try {
            var spj = JSON.parse(initRaw);
            if (spj && Array.isArray(spj.kiri) && spj.kiri.length > 0) {
              sKiri = spj.kiri.map(function (x) { return String(x || ''); });
              sKanan = Array.isArray(spj.kanan) && spj.kanan.length > 0 ? spj.kanan.map(function (x) { return String(x || ''); }) : ['Pasangan A'];
              sMap = (spj.jawaban && typeof spj.jawaban === 'object') ? spj.jawaban : {};
            } else if (spj && spj.jawaban && typeof spj.jawaban === 'object') {
              var stk = [], str = [], stm = {};
              Object.keys(spj.jawaban).forEach(function (kl, idxP) {
                var vr = spj.jawaban[kl];
                stk.push(kl);
                str.push(Array.isArray(vr) ? String(vr[0] || '') : String(vr || ''));
                stm[String(idxP)] = [String(idxP)];
              });
              if (stk.length > 0) { sKiri = stk; sKanan = str; sMap = stm; }
            }
          } catch (e) {}
        }
        ensureJodohState(sKiri, sKanan, sMap);
      }
      syncModalJenisFields();
      window.cbt2SyncImagePreview('cbt2SoalFileInput', 'cbt2SoalFilePreviewWrap', 'cbt2SoalFilePreview');
      ['A', 'B', 'C', 'D', 'E'].forEach(function (l) {
        window.cbt2SyncImagePreview('cbt2OpsiFileInput' + l, 'cbt2OpsiFileWrap' + l, 'cbt2OpsiFilePreview' + l);
        window.cbt2UpdatePreview('cbt2OpsiInput' + l, 'cbt2OpsiPreview' + l, 'cbt2OpsiPreview' + l + 'Wrap');
      });
      window.cbt2UpdatePreview('cbt2SoalTextInput', 'cbt2SoalPreview', 'cbt2SoalPreviewWrap');
      window.cbt2UpdatePreview('cbt2KeyTextInput', 'cbt2KeyPreview', 'cbt2KeyPreviewWrap');
    }
  })();

  // 7. Bank Soal List Filters & Modal Create/Edit Bank Soal
  (function initBankListAndModal() {
    var searchInp = document.getElementById('cbt2BankSearchInput');
    var searchClr = document.getElementById('cbt2BankSearchClear');
    var mapelSel = document.getElementById('cbt2BankMapelFilter');
    var levelSel = document.getElementById('cbt2BankLevelFilter');
    var statusSel = document.getElementById('cbt2BankStatusFilter');
    var resetBtn = document.getElementById('cbt2BankFilterReset');
    var visibleEl = document.getElementById('cbt2BankVisibleCount');
    var gridEl = document.getElementById('cbt2BankCardsGrid');
    var noMatchEl = document.getElementById('cbt2BankNoMatch');
    var bankCards = document.querySelectorAll('.cbt2-bank-card');

    function applyBankFilter() {
      var q = searchInp ? (searchInp.value || '').trim().toLowerCase() : '';
      var mf = mapelSel ? mapelSel.value : 'all';
      var lf = levelSel ? levelSel.value : 'all';
      var sf = statusSel ? statusSel.value : 'all';
      var hasActive = Boolean(q || mf !== 'all' || lf !== 'all' || sf !== 'all');

      if (searchClr) searchClr.classList.toggle('hidden', !q);
      if (resetBtn) resetBtn.classList.toggle('hidden', !hasActive);

      var shown = 0;
      bankCards.forEach(function (card) {
        var hay = (card.getAttribute('data-search') || '').toLowerCase();
        var cm = card.getAttribute('data-mapel') || '0';
        var cl = card.getAttribute('data-level') || '';
        var cSched = card.getAttribute('data-scheduled') === '1';
        var cHasSoal = card.getAttribute('data-has-soal') === '1';

        var ok = (!q || hay.indexOf(q) !== -1)
          && (mf === 'all' || cm === mf)
          && (lf === 'all' || cl === lf)
          && (sf === 'all' || (sf === 'scheduled' ? cSched : cHasSoal));
        card.classList.toggle('hidden', !ok);
        if (ok) shown++;
      });

      if (visibleEl) visibleEl.textContent = String(shown);
      if (noMatchEl && gridEl) {
        noMatchEl.classList.toggle('hidden', shown > 0 || bankCards.length === 0);
        gridEl.classList.toggle('hidden', shown === 0 && bankCards.length > 0);
      }
    }

    if (searchInp) searchInp.addEventListener('input', applyBankFilter);
    if (searchClr && searchInp) {
      searchClr.addEventListener('click', function () {
        searchInp.value = '';
        applyBankFilter();
        searchInp.focus();
      });
    }
    if (mapelSel) mapelSel.addEventListener('change', applyBankFilter);
    if (levelSel) levelSel.addEventListener('change', applyBankFilter);
    if (statusSel) statusSel.addEventListener('change', applyBankFilter);
    if (resetBtn) {
      resetBtn.addEventListener('click', function () {
        if (searchInp) searchInp.value = '';
        if (mapelSel) mapelSel.value = 'all';
        if (levelSel) levelSel.value = 'all';
        if (statusSel) statusSel.value = 'all';
        applyBankFilter();
      });
    }

    // Create/Edit Bank Modal
    var bankModal = document.getElementById('cbt2BankModal');
    var openBankBtn = document.getElementById('cbt2OpenCreateBankBtn');
    var levelInp = document.getElementById('cbt2BankLevelInput');
    var selectLevelBtn = document.getElementById('cbt2SelectLevelKelasBtn');
    var selectAllBtn = document.getElementById('cbt2SelectAllKelasBtn');
    var bobotInputs = document.querySelectorAll('.cbt2-bobot-input');
    var equalizeBtn = document.getElementById('cbt2BobotEqualizeBtn');

    function syncKelasBadges() {
      var cbs = document.querySelectorAll('.cbt2-bank-kelas-cb');
      var cnt = 0;
      cbs.forEach(function (cb) {
        var pill = cb.closest('.cbt2-kelas-pill');
        if (cb.checked) {
          cnt++;
          if (pill) {
            pill.classList.remove('bg-white', 'border-slate-200', 'text-slate-600');
            pill.classList.add('bg-teal-50', 'border-teal-300', 'text-teal-900', 'font-semibold');
          }
        } else if (pill) {
          pill.classList.add('bg-white', 'border-slate-200', 'text-slate-600');
          pill.classList.remove('bg-teal-50', 'border-teal-300', 'text-teal-900', 'font-semibold');
        }
      });
      var cntEl = document.getElementById('cbt2SelectedKelasCount');
      if (cntEl) cntEl.textContent = String(cnt);
      var lblEl = document.getElementById('cbt2SelectLevelLabel');
      if (lblEl && levelInp) lblEl.textContent = levelInp.value || '7';
    }

    function syncBobotTotal() {
      var total = 0;
      bobotInputs.forEach(function (inp) {
        var v = parseInt(inp.value || '0', 10);
        if (!isNaN(v)) total += Math.max(0, v);
      });
      var badge = document.getElementById('cbt2BobotTotalBadge');
      var warn = document.getElementById('cbt2BobotWarn');
      var warnNum = document.getElementById('cbt2BobotWarnNum');
      if (badge) {
        badge.textContent = 'Total: ' + total + '%';
        badge.className = 'font-mono text-xs font-bold tabular-nums ' +
          (total === 100 ? 'text-emerald-700' : 'text-amber-700');
      }
      if (warnNum) warnNum.textContent = String(total);
      if (warn) {
        warn.classList.toggle('hidden', total === 100);
        warn.classList.toggle('flex', total !== 100);
      }
    }

    document.querySelectorAll('.cbt2-bank-kelas-cb').forEach(function (cb) {
      cb.addEventListener('change', syncKelasBadges);
    });
    if (levelInp) {
      levelInp.addEventListener('change', function () {
        var lblEl = document.getElementById('cbt2SelectLevelLabel');
        if (lblEl) lblEl.textContent = levelInp.value || '7';
      });
    }
    if (selectLevelBtn && levelInp) {
      selectLevelBtn.addEventListener('click', function () {
        var targetLvl = levelInp.value || '';
        document.querySelectorAll('.cbt2-bank-kelas-cb').forEach(function (cb) {
          cb.checked = (cb.getAttribute('data-level') || '') === targetLvl;
        });
        syncKelasBadges();
      });
    }
    if (selectAllBtn) {
      selectAllBtn.addEventListener('click', function () {
        var cbs = Array.prototype.slice.call(document.querySelectorAll('.cbt2-bank-kelas-cb'));
        var allChecked = cbs.length > 0 && cbs.every(function (cb) { return cb.checked; });
        cbs.forEach(function (cb) { cb.checked = !allChecked; });
        syncKelasBadges();
      });
    }
    bobotInputs.forEach(function (inp) {
      inp.addEventListener('input', syncBobotTotal);
    });
    if (equalizeBtn) {
      equalizeBtn.addEventListener('click', function () {
        bobotInputs.forEach(function (inp) { inp.value = '20'; });
        syncBobotTotal();
      });
    }

    function removeLegacyGuruOptions(guruSel) {
      if (!guruSel) return;
      var legacyOpts = guruSel.querySelectorAll('.cbt2-legacy-guru-opt');
      legacyOpts.forEach(function (opt) { opt.remove(); });
    }

    window.cbt2OpenBankCreate = function () {
      if (!bankModal) return;
      var titleEl = document.getElementById('cbt2BankModalTitle');
      if (titleEl) titleEl.textContent = 'Buat Bank Soal Baru';
      var idInp = document.getElementById('cbt2BankIdInput');
      if (idInp) idInp.value = '0';
      var statusInp = document.getElementById('cbt2BankStatusInput');
      if (statusInp) statusInp.value = '1';
      var kkmInp = document.getElementById('cbt2BankKkmInput');
      if (kkmInp) kkmInp.value = '75';
      var kodeInp = document.getElementById('cbt2BankKodeInput');
      if (kodeInp) kodeInp.value = '';
      var namaInp = document.getElementById('cbt2BankNamaInput');
      if (namaInp) namaInp.value = '';
      var mapelSelInp = document.getElementById('cbt2BankMapelInput');
      if (mapelSelInp && mapelSelInp.options.length > 0) mapelSelInp.selectedIndex = 0;

      var guruSel = document.getElementById('cbt2BankGuruInput');
      if (guruSel) {
        removeLegacyGuruOptions(guruSel);
        if (guruSel.options.length > 0) guruSel.selectedIndex = 0;
      }

      if (levelInp && levelInp.options.length > 0) levelInp.selectedIndex = 0;
      var opsiSel = document.getElementById('cbt2BankOpsiInput');
      if (opsiSel) opsiSel.value = '4';

      var defLvl = levelInp ? levelInp.value : '';
      document.querySelectorAll('.cbt2-bank-kelas-cb').forEach(function (cb) {
        cb.checked = defLvl ? (cb.getAttribute('data-level') || '') === defLvl : false;
      });

      var defaults = {
        cbt2_bobot_pg: 50,
        cbt2_bobot_kompleks: 15,
        cbt2_bobot_jodohkan: 15,
        cbt2_bobot_isian: 10,
        cbt2_bobot_esai: 10
      };
      Object.keys(defaults).forEach(function (id) {
        var el = document.getElementById(id);
        if (el) el.value = String(defaults[id]);
      });

      syncKelasBadges();
      syncBobotTotal();
      bankModal.classList.remove('hidden');
      bankModal.classList.add('flex');
      refreshIcons();
    };

    window.cbt2OpenBankEdit = function (btn) {
      if (!bankModal || !btn) return;
      var raw = btn.getAttribute('data-bank') || '{}';
      var data;
      try {
        data = JSON.parse(raw);
      } catch (e) {
        return;
      }

      var titleEl = document.getElementById('cbt2BankModalTitle');
      if (titleEl) titleEl.textContent = 'Edit Bank Soal';
      var idInp = document.getElementById('cbt2BankIdInput');
      if (idInp) idInp.value = String(data.id_bank || 0);
      var statusInp = document.getElementById('cbt2BankStatusInput');
      if (statusInp) statusInp.value = String(typeof data.status === 'number' ? data.status : 1);
      var kkmInp = document.getElementById('cbt2BankKkmInput');
      if (kkmInp) kkmInp.value = String(data.kkm || 75);
      var kodeInp = document.getElementById('cbt2BankKodeInput');
      if (kodeInp) kodeInp.value = data.bank_kode || '';
      var namaInp = document.getElementById('cbt2BankNamaInput');
      if (namaInp) namaInp.value = data.bank_nama || '';
      var mapelSelInp = document.getElementById('cbt2BankMapelInput');
      if (mapelSelInp && data.bank_mapel_id) mapelSelInp.value = String(data.bank_mapel_id);

      var guruSel = document.getElementById('cbt2BankGuruInput');
      if (guruSel) {
        removeLegacyGuruOptions(guruSel);
        var gidStr = String(data.bank_guru_id || 0);
        var foundOpt = false;
        for (var i = 0; i < guruSel.options.length; i++) {
          if (guruSel.options[i].value === gidStr) {
            foundOpt = true;
            break;
          }
        }
        if (!foundOpt && parseInt(gidStr, 10) > 0) {
          var legOpt = document.createElement('option');
          legOpt.value = gidStr;
          legOpt.className = 'cbt2-legacy-guru-opt';
          var gName = data.bank_guru_name && data.bank_guru_name !== '-'
            ? (data.bank_guru_name + ' (Pengajar)')
            : ('Pengajar #' + gidStr);
          legOpt.textContent = gName;
          guruSel.appendChild(legOpt);
        }
        if (parseInt(gidStr, 10) > 0) {
          guruSel.value = gidStr;
        } else if (guruSel.options.length > 0) {
          guruSel.selectedIndex = 0;
        }
      }

      if (levelInp && data.bank_level) levelInp.value = String(data.bank_level);
      var opsiSel = document.getElementById('cbt2BankOpsiInput');
      if (opsiSel && data.opsi) opsiSel.value = String(data.opsi);

      var kIds = Array.isArray(data.bank_kelas) ? data.bank_kelas.map(function (v) { return String(v); }) : [];
      document.querySelectorAll('.cbt2-bank-kelas-cb').forEach(function (cb) {
        cb.checked = kIds.indexOf(String(cb.value)) !== -1;
      });

      var bobots = {
        cbt2_bobot_pg: data.bobot_pg,
        cbt2_bobot_kompleks: data.bobot_kompleks,
        cbt2_bobot_jodohkan: data.bobot_jodohkan,
        cbt2_bobot_isian: data.bobot_isian,
        cbt2_bobot_esai: data.bobot_esai
      };
      Object.keys(bobots).forEach(function (id) {
        var el = document.getElementById(id);
        if (el) el.value = String(typeof bobots[id] === 'number' ? bobots[id] : 0);
      });

      syncKelasBadges();
      syncBobotTotal();
      bankModal.classList.remove('hidden');
      bankModal.classList.add('flex');
      refreshIcons();
    };

    window.cbt2CloseBankModal = function () {
      if (!bankModal) return;
      bankModal.classList.add('hidden');
      bankModal.classList.remove('flex');
    };

    if (openBankBtn) {
      openBankBtn.addEventListener('click', window.cbt2OpenBankCreate);
    }
  })();

  // 8. Impor Dokumen Soal (.docx, .rtf, .html, .txt)
  (function initDocImportModal() {
    var modal = document.getElementById('cbt2DocImportModal');
    if (!modal) return;

    var docState = {
      bankId: 0,
      items: [],
      selected: []
    };

    var fileInput = document.getElementById('cbt2DocFileInput');
    var dropzone = document.getElementById('cbt2DocDropzone');
    var idleBox = document.getElementById('cbt2DocDropIdle');
    var loadBox = document.getElementById('cbt2DocDropLoading');
    var fileLabel = document.getElementById('cbt2DocFileLabel');
    var errBox = document.getElementById('cbt2DocErrorBox');
    var errText = document.getElementById('cbt2DocErrorText');
    var prevWrap = document.getElementById('cbt2DocPreviewWrap');
    var fmtTag = document.getElementById('cbt2DocFormatTag');
    var selCountEl = document.getElementById('cbt2DocSelCount');
    var typeSummaryEl = document.getElementById('cbt2DocTypeSummary');
    var toggleAllBtn = document.getElementById('cbt2DocToggleAllBtn');
    var warnBox = document.getElementById('cbt2DocWarningsBox');
    var prevList = document.getElementById('cbt2DocPreviewList');
    var bankIdInp = document.getElementById('cbt2DocBankIdInput');
    var modeInp = document.getElementById('cbt2DocModeInput');
    var itemsJsonInp = document.getElementById('cbt2DocItemsJsonInput');
    var submitBtn = document.getElementById('cbt2DocSubmitBtn');
    var submitLabel = document.getElementById('cbt2DocSubmitLabel');

    function setDocError(msg) {
      if (!errBox || !errText) return;
      if (!msg) {
        errBox.classList.add('hidden');
        errBox.classList.remove('flex');
        errText.textContent = '';
      } else {
        errText.textContent = msg;
        errBox.classList.remove('hidden');
        errBox.classList.add('flex');
      }
    }

    function setDocLoading(flag) {
      if (idleBox) {
        idleBox.classList.toggle('hidden', flag);
        idleBox.classList.toggle('flex', !flag);
      }
      if (loadBox) {
        loadBox.classList.toggle('hidden', !flag);
        loadBox.classList.toggle('flex', flag);
      }
    }

    function syncDocSelection() {
      var total = docState.items.length;
      var selectedItems = [];
      var counts = { 1: 0, 2: 0, 3: 0, 4: 0, 5: 0 };
      docState.items.forEach(function (it, idx) {
        if (docState.selected[idx]) {
          selectedItems.push(it);
          var j = Math.max(1, Math.min(5, parseInt(it.jenis || 1, 10)));
          counts[j] = (counts[j] || 0) + 1;
        }
      });
      if (selCountEl) selCountEl.textContent = selectedItems.length + '/' + total;
      if (typeSummaryEl) {
        typeSummaryEl.textContent =
          '(PG:' + counts[1] + ', Komp:' + counts[2] + ', Jodoh:' + counts[3] + ', Isian:' + counts[4] + ', Esai:' + counts[5] + ')';
      }
      if (toggleAllBtn) {
        toggleAllBtn.textContent = selectedItems.length === total ? 'Batal Pilih Semua' : 'Pilih Semua';
      }
      if (itemsJsonInp) itemsJsonInp.value = JSON.stringify(selectedItems);
      if (submitBtn) submitBtn.disabled = selectedItems.length === 0;
      if (submitLabel) submitLabel.textContent = 'Impor ' + selectedItems.length + ' Soal';
    }

    function renderDocPreviewList() {
      if (!prevList) return;
      prevList.innerHTML = '';
      var labels = { 1: 'PG', 2: 'Kompleks', 3: 'Menjodohkan', 4: 'Isian', 5: 'Uraian' };
      docState.items.forEach(function (it, idx) {
        var card = document.createElement('div');
        card.className = 'p-3 rounded-xl border border-slate-200 bg-white flex items-start gap-2.5 text-xs';

        var cb = document.createElement('input');
        cb.type = 'checkbox';
        cb.checked = !!docState.selected[idx];
        cb.className = 'mt-1 cursor-pointer';
        cb.addEventListener('change', function () {
          docState.selected[idx] = cb.checked;
          syncDocSelection();
        });

        var body = document.createElement('div');
        body.className = 'min-w-0 flex-1 space-y-1';

        var head = document.createElement('div');
        head.className = 'flex items-center gap-2';
        var numSpan = document.createElement('span');
        numSpan.className = 'font-mono font-bold text-slate-800';
        numSpan.textContent = '#' + (idx + 1);
        var badge = document.createElement('span');
        badge.className = 'px-1.5 py-0.5 rounded bg-teal-50 text-teal-800 font-semibold text-[10px] border border-teal-200';
        badge.textContent = labels[it.jenis] || 'PG';
        head.appendChild(numSpan);
        head.appendChild(badge);

        var qText = document.createElement('div');
        qText.className = 'text-slate-800 line-clamp-3';
        var plainTmp = document.createElement('div');
        plainTmp.innerHTML = it.soal || '';
        qText.textContent = (plainTmp.textContent || plainTmp.innerText || '').trim() || '[Stimulus Gambar]';

        var keyLine = document.createElement('div');
        keyLine.className = 'text-[11px] text-emerald-700 font-medium';
        keyLine.textContent = 'Kunci: ' + (it.jawaban || '-');

        body.appendChild(head);
        body.appendChild(qText);
        body.appendChild(keyLine);

        card.appendChild(cb);
        card.appendChild(body);
        prevList.appendChild(card);
      });
      syncDocSelection();
    }

    function cellText(cell) {
      if (!cell) return '';
      return (cell.textContent || '').replace(/\s+/g, ' ').trim();
    }

    function cleanCellHtml(cell) {
      if (!cell) return '';
      var hasImg = cell.querySelector('img');
      var txt = (cell.textContent || '').trim();
      if (!hasImg) return txt;
      return cell.innerHTML.trim();
    }

    function stripRtfText(rtf) {
      var out = rtf
        .replace(/\\par[d]?/g, '\n')
        .replace(/\\tab/g, ' ')
        .replace(/\\'([0-9a-fA-F]{2})/g, function (_, hex) {
          return String.fromCharCode(parseInt(hex, 16));
        })
        .replace(/\{\\\*[^}]*\}/g, '')
        .replace(/\\[a-zA-Z]+-?\d* ?/g, '')
        .replace(/[{}]/g, '');
      return out.replace(/\r\n?/g, '\n');
    }

    function parseHtmlDocumentTables(htmlStr) {
      var doc = new DOMParser().parseFromString(htmlStr, 'text/html');
      var tables = Array.prototype.slice.call(doc.querySelectorAll('table'));
      var items = [];
      var warnings = [];

      tables.forEach(function (tbl) {
        var rows = Array.prototype.slice.call(tbl.querySelectorAll('tr'));
        if (rows.length < 2) return;
        var headCells = Array.prototype.slice.call(rows[0].querySelectorAll('th,td')).map(function (c) {
          return cellText(c).toUpperCase();
        });
        var joinedHead = headCells.join('|');

        // Layout 1: Nomor | Soal | Opsi A | Opsi B | Opsi C | Opsi D | Opsi E | Kunci
        if (joinedHead.indexOf('SOAL') !== -1 && joinedHead.indexOf('KUNCI') !== -1 && joinedHead.indexOf('JENIS') === -1) {
          for (var r1 = 1; r1 < rows.length; r1++) {
            var cols = Array.prototype.slice.call(rows[r1].querySelectorAll('th,td'));
            if (cols.length < 3) continue;
            var sHtml = cleanCellHtml(cols[1]);
            if (!sHtml) continue;
            var oA = cols[2] ? cleanCellHtml(cols[2]) : '';
            var oB = cols[3] ? cleanCellHtml(cols[3]) : '';
            var oC = cols[4] ? cleanCellHtml(cols[4]) : '';
            var oD = cols[5] ? cleanCellHtml(cols[5]) : '';
            var oE = cols.length >= 8 && cols[6] ? cleanCellHtml(cols[6]) : '';
            var kunciRaw = cols[cols.length - 1] ? cellText(cols[cols.length - 1]).toUpperCase() : 'A';
            var keyMatch = kunciRaw.match(/[A-E]/);
            items.push({
              jenis: 1,
              soal: sHtml,
              opsi_a: oA,
              opsi_b: oB,
              opsi_c: oC,
              opsi_d: oD,
              opsi_e: oE,
              jawaban: keyMatch ? keyMatch[0] : 'A'
            });
          }
          return;
        }

        // Layout 2: AKM Menjodohkan
        if (joinedHead.indexOf('KIRI') !== -1 || joinedHead.indexOf('PERNYATAAN') !== -1 || joinedHead.indexOf('PASANGAN') !== -1) {
          var qIdx = headCells.findIndex(function (h) { return h.indexOf('SOAL') !== -1; });
          var lIdx = headCells.findIndex(function (h) { return h.indexOf('KIRI') !== -1 || h.indexOf('PERNYATAAN') !== -1; });
          var rIdx = headCells.findIndex(function (h) { return h.indexOf('KANAN') !== -1 || h.indexOf('PASANGAN') !== -1; });
          if (lIdx !== -1 && rIdx !== -1) {
            for (var r2 = 1; r2 < rows.length; r2++) {
              var c2 = Array.prototype.slice.call(rows[r2].querySelectorAll('th,td'));
              var qStem = qIdx !== -1 && c2[qIdx] ? cleanCellHtml(c2[qIdx]) : 'Jodohkan pernyataan berikut dengan pasangan yang tepat.';
              var leftRaw = c2[lIdx] ? cellText(c2[lIdx]) : '';
              var rightRaw = c2[rIdx] ? cellText(c2[rIdx]) : '';
              if (!leftRaw && !rightRaw) continue;
              var leftArr = leftRaw.split(/[;\n|]+/).map(function (s) { return s.trim(); }).filter(Boolean);
              var rightArr = rightRaw.split(/[;\n|]+/).map(function (s) { return s.trim(); }).filter(Boolean);
              var mapJ = {};
              leftArr.forEach(function (_, idxL) { mapJ[String(idxL)] = [String(idxL)]; });
              items.push({
                jenis: 3,
                soal: qStem,
                opsi_a: '', opsi_b: '', opsi_c: '', opsi_d: '', opsi_e: '',
                jawaban: JSON.stringify({ model: '1', type: '1', kiri: leftArr, kanan: rightArr, jawaban: mapJ })
              });
            }
            return;
          }
        }

        // Layout 3/4: Universal AKM table (No | Jenis | Soal | Opsi/A..E | Kunci)
        var jIdx = headCells.findIndex(function (h) { return h.indexOf('JENIS') !== -1 || h.indexOf('TIPE') !== -1; });
        var sIdx = headCells.findIndex(function (h) { return h.indexOf('SOAL') !== -1 || h.indexOf('PERTANYAAN') !== -1; });
        var kIdx = headCells.findIndex(function (h) { return h.indexOf('KUNCI') !== -1 || h.indexOf('JAWABAN') !== -1; });
        if (sIdx !== -1) {
          for (var r3 = 1; r3 < rows.length; r3++) {
            var c3 = Array.prototype.slice.call(rows[r3].querySelectorAll('th,td'));
            var soalV = c3[sIdx] ? cleanCellHtml(c3[sIdx]) : '';
            if (!soalV) continue;
            var jRaw = jIdx !== -1 && c3[jIdx] ? cellText(c3[jIdx]).toUpperCase() : 'PG';
            var jenisNum = 1;
            if (jRaw.indexOf('KOMP') !== -1 || jRaw === '2') jenisNum = 2;
            else if (jRaw.indexOf('JODOH') !== -1 || jRaw === '3') jenisNum = 3;
            else if (jRaw.indexOf('ISIAN') !== -1 || jRaw === '4') jenisNum = 4;
            else if (jRaw.indexOf('ESAI') !== -1 || jRaw.indexOf('URAIAN') !== -1 || jRaw === '5') jenisNum = 5;

            var idxA = headCells.findIndex(function (h) { return h === 'A' || h === 'OPSI A' || h === 'PILIHAN A'; });
            var idxB = headCells.findIndex(function (h) { return h === 'B' || h === 'OPSI B' || h === 'PILIHAN B'; });
            var idxC = headCells.findIndex(function (h) { return h === 'C' || h === 'OPSI C' || h === 'PILIHAN C'; });
            var idxD = headCells.findIndex(function (h) { return h === 'D' || h === 'OPSI D' || h === 'PILIHAN D'; });
            var idxE = headCells.findIndex(function (h) { return h === 'E' || h === 'OPSI E' || h === 'PILIHAN E'; });
            var ansRaw = kIdx !== -1 && c3[kIdx] ? cellText(c3[kIdx]) : '';
            var jawOut = ansRaw;
            if (jenisNum === 1) {
              var m1 = ansRaw.toUpperCase().match(/[A-E]/);
              jawOut = m1 ? m1[0] : 'A';
            } else if (jenisNum === 2) {
              var m2 = ansRaw.toUpperCase().match(/[A-E]/g) || ['A'];
              jawOut = JSON.stringify(m2);
            }
            items.push({
              jenis: jenisNum,
              soal: soalV,
              opsi_a: idxA !== -1 && c3[idxA] ? cleanCellHtml(c3[idxA]) : '',
              opsi_b: idxB !== -1 && c3[idxB] ? cleanCellHtml(c3[idxB]) : '',
              opsi_c: idxC !== -1 && c3[idxC] ? cleanCellHtml(c3[idxC]) : '',
              opsi_d: idxD !== -1 && c3[idxD] ? cleanCellHtml(c3[idxD]) : '',
              opsi_e: idxE !== -1 && c3[idxE] ? cleanCellHtml(c3[idxE]) : '',
              jawaban: jawOut
            });
          }
        }
      });

      return { items: items, warnings: warnings, textFallback: (doc.body ? (doc.body.textContent || '') : '') };
    }

    function parseNumberedPlainText(rawText) {
      var lines = (rawText || '').replace(/\r\n?/g, '\n').split('\n');
      var items = [];
      var cur = null;
      var lastField = 'soal';

      function flushCur() {
        if (!cur) return;
        cur.soal = cur.soal.trim();
        if (!cur.soal) return;
        if (!cur.opsi_a && !cur.opsi_b && !cur.opsi_c) {
          cur.jenis = cur.jawaban && cur.jawaban.length > 40 ? 5 : 4;
        } else if (cur.jawaban && cur.jawaban.indexOf(',') !== -1) {
          var arr = cur.jawaban.toUpperCase().match(/[A-E]/g) || ['A'];
          cur.jenis = 2;
          cur.jawaban = JSON.stringify(arr);
        } else {
          cur.jenis = 1;
          var mm = (cur.jawaban || 'A').toUpperCase().match(/[A-E]/);
          cur.jawaban = mm ? mm[0] : 'A';
        }
        items.push(cur);
      }

      lines.forEach(function (rawLine) {
        var line = rawLine.trim();
        if (!line) return;
        var qMatch = line.match(/^(\d{1,3})[.)]\s+(.+)$/);
        if (qMatch && !/^[A-E][.)]/i.test(line)) {
          flushCur();
          cur = {
            jenis: 1,
            soal: qMatch[2],
            opsi_a: '', opsi_b: '', opsi_c: '', opsi_d: '', opsi_e: '',
            jawaban: ''
          };
          lastField = 'soal';
          return;
        }
        if (!cur) return;
        var optMatch = line.match(/^([A-Ea-e])[.)]\s+(.+)$/);
        if (optMatch) {
          var letter = optMatch[1].toLowerCase();
          cur['opsi_' + letter] = optMatch[2];
          lastField = 'opsi_' + letter;
          return;
        }
        var keyMatch = line.match(/^(?:KUNCI|JAWABAN|KEY|JWB)\s*[:=]\s*(.+)$/i);
        if (keyMatch) {
          cur.jawaban = keyMatch[1].trim();
          lastField = 'jawaban';
          return;
        }
        cur[lastField] = (cur[lastField] ? cur[lastField] + ' ' : '') + line;
      });
      flushCur();
      return items;
    }

    function processDocImportFile(file) {
      if (!file) return;
      setDocError('');
      if (warnBox) {
        warnBox.classList.add('hidden');
        warnBox.innerHTML = '';
      }
      if (prevWrap) {
        prevWrap.classList.add('hidden');
        prevWrap.classList.remove('flex');
      }
      if (fileLabel) fileLabel.textContent = file.name;
      setDocLoading(true);

      var ext = (file.name.split('.').pop() || '').toLowerCase();

      function finishParsed(resultItems, formatLabel, warnings) {
        setDocLoading(false);
        docState.items = resultItems || [];
        docState.selected = docState.items.map(function () { return true; });
        if (fmtTag) fmtTag.textContent = formatLabel || 'Dokumen';

        if (warnings && warnings.length > 0 && warnBox) {
          warnBox.innerHTML = warnings.map(function (w) {
            return '<div>&#9888; ' + w.replace(/</g, '&lt;') + '</div>';
          }).join('');
          warnBox.classList.remove('hidden');
        }

        if (docState.items.length === 0) {
          setDocError('Tidak ditemukan soal valid. Gunakan template Format AKM (.docx) atau format bernomor (1. Soal / A. Opsi / Kunci: A).');
          syncDocSelection();
          return;
        }
        if (prevWrap) {
          prevWrap.classList.remove('hidden');
          prevWrap.classList.add('flex');
        }
        renderDocPreviewList();
        refreshIcons();
      }

      if (ext === 'docx') {
        if (!window.mammoth || typeof window.mammoth.convertToHtml !== 'function') {
          setDocLoading(false);
          setDocError('Pustaka pembaca file .docx belum siap. Muat ulang halaman lalu coba kembali.');
          return;
        }
        file.arrayBuffer().then(function (buf) {
          return window.mammoth.convertToHtml({ arrayBuffer: buf });
        }).then(function (res) {
          var parsedTbl = parseHtmlDocumentTables(res.value || '');
          if (parsedTbl.items.length > 0) {
            finishParsed(parsedTbl.items, 'Word (.docx · Tabel)', parsedTbl.warnings);
          } else {
            var textItems = parseNumberedPlainText(parsedTbl.textFallback || '');
            finishParsed(textItems, 'Word (.docx · Teks Bernomor)', []);
          }
        }).catch(function () {
          setDocLoading(false);
          setDocError('Gagal membaca file .docx. Pastikan file tidak terproteksi password.');
        });
      } else {
        var reader = new FileReader();
        reader.onload = function (ev) {
          var raw = String((ev && ev.target ? ev.target.result : '') || '');
          if (ext === 'html' || ext === 'htm') {
            var pHtml = parseHtmlDocumentTables(raw);
            var hItems = pHtml.items.length > 0 ? pHtml.items : parseNumberedPlainText(pHtml.textFallback);
            finishParsed(hItems, 'Dokumen HTML', pHtml.warnings);
          } else if (ext === 'rtf') {
            var rtfTxt = stripRtfText(raw);
            finishParsed(parseNumberedPlainText(rtfTxt), 'Rich Text (.rtf)', []);
          } else {
            finishParsed(parseNumberedPlainText(raw), 'Teks (.txt)', []);
          }
        };
        reader.onerror = function () {
          setDocLoading(false);
          setDocError('Gagal membaca isi file dokumen.');
        };
        reader.readAsText(file);
      }
    }

    if (fileInput) {
      fileInput.addEventListener('change', function () {
        if (fileInput.files && fileInput.files[0]) {
          processDocImportFile(fileInput.files[0]);
          fileInput.value = '';
        }
      });
    }
    if (dropzone) {
      dropzone.addEventListener('dragover', function (e) {
        e.preventDefault();
        dropzone.classList.add('border-teal-500', 'bg-teal-50/40');
      });
      dropzone.addEventListener('dragleave', function () {
        dropzone.classList.remove('border-teal-500', 'bg-teal-50/40');
      });
      dropzone.addEventListener('drop', function (e) {
        e.preventDefault();
        dropzone.classList.remove('border-teal-500', 'bg-teal-50/40');
        if (e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files[0]) {
          processDocImportFile(e.dataTransfer.files[0]);
        }
      });
    }
    if (toggleAllBtn) {
      toggleAllBtn.addEventListener('click', function () {
        var allSel = docState.items.length > 0 && docState.selected.every(Boolean);
        docState.selected = docState.items.map(function () { return !allSel; });
        renderDocPreviewList();
      });
    }
    document.querySelectorAll('input[name="doc_import_mode_ui"]').forEach(function (radio) {
      radio.addEventListener('change', function () {
        if (radio.checked && modeInp) {
          modeInp.value = radio.value;
        }
      });
    });

    window.cbt2OpenDocImport = function (btn) {
      if (!btn) return;
      var raw = btn.getAttribute('data-bank') || '{}';
      var data;
      try {
        data = JSON.parse(raw);
      } catch (e) {
        return;
      }
      docState.bankId = parseInt(data.id_bank || 0, 10);
      docState.items = [];
      docState.selected = [];
      if (bankIdInp) bankIdInp.value = String(docState.bankId);
      var lblEl = document.getElementById('cbt2DocTargetLabel');
      if (lblEl) lblEl.textContent = (data.bank_kode ? data.bank_kode + ' · ' : '') + (data.bank_nama || 'Bank Soal');
      if (fileLabel) fileLabel.textContent = 'Pilih atau seret file dokumen (.docx, .rtf, .txt, .html) ke sini';
      if (prevWrap) {
        prevWrap.classList.add('hidden');
        prevWrap.classList.remove('flex');
      }
      if (prevList) prevList.innerHTML = '';
      setDocError('');
      setDocLoading(false);
      syncDocSelection();

      modal.classList.remove('hidden');
      modal.classList.add('flex');
      refreshIcons();
    };

    window.cbt2CloseDocImport = function () {
      modal.classList.add('hidden');
      modal.classList.remove('flex');
    };

    window.cbt2DownloadFormatAkm = function () {
      var htmlDoc =
        '<!DOCTYPE html><html><head><meta charset="utf-8"><title>Template Impor Soal AKM</title></head><body>' +
        '<h3>Template Tabel Impor Soal CBT (5 Tipe AKM)</h3>' +
        '<table border="1" cellspacing="0" cellpadding="6">' +
        '<tr><th>No</th><th>Jenis</th><th>Soal</th><th>Opsi A</th><th>Opsi B</th><th>Opsi C</th><th>Opsi D</th><th>Opsi E</th><th>Kunci</th></tr>' +
        '<tr><td>1</td><td>PG</td><td>Ibu kota Provinsi Jawa Tengah adalah ...</td><td>Bandung</td><td>Semarang</td><td>Surabaya</td><td>Yogyakarta</td><td></td><td>B</td></tr>' +
        '<tr><td>2</td><td>KOMPLEKS</td><td>Pilihlah dua bilangan prima berikut ini.</td><td>2</td><td>4</td><td>5</td><td>9</td><td></td><td>A,C</td></tr>' +
        '<tr><td>3</td><td>ISIAN</td><td>Hasil dari $12 \\times 5$ adalah ...</td><td></td><td></td><td></td><td></td><td></td><td>60</td></tr>' +
        '<tr><td>4</td><td>ESAI</td><td>Jelaskan secara singkat proses fotosintesis pada tumbuhan hijau!</td><td></td><td></td><td></td><td></td><td></td><td>Proses pembentukan glukosa dari CO2 dan air menggunakan cahaya matahari</td></tr>' +
        '</table></body></html>';
      var blob = new Blob([htmlDoc], { type: 'application/msword' });
      var url = URL.createObjectURL(blob);
      var a = document.createElement('a');
      a.href = url;
      a.download = 'Template_Soal_AKM_CBT2.doc';
      document.body.appendChild(a);
      a.click();
      document.body.removeChild(a);
      window.setTimeout(function () { URL.revokeObjectURL(url); }, 1000);
    };
  })();

  // Close top-most modal on Escape key
  document.addEventListener('keydown', function (ev) {
    if (ev.key !== 'Escape') return;
    var mathModal = document.getElementById('cbt2MathModal');
    if (mathModal && !mathModal.classList.contains('hidden')) {
      window.cbt2CloseMathModal();
      return;
    }
    var docModal = document.getElementById('cbt2DocImportModal');
    if (docModal && !docModal.classList.contains('hidden')) {
      window.cbt2CloseDocImport();
      return;
    }
    var soalModal = document.getElementById('cbt2SoalModal');
    if (soalModal && !soalModal.classList.contains('hidden')) {
      window.cbt2CloseSoalModal();
      return;
    }
    var bankModal = document.getElementById('cbt2BankModal');
    if (bankModal && !bankModal.classList.contains('hidden')) {
      window.cbt2CloseBankModal();
    }
  });

  refreshIcons();
})();
</script>
