<?php
declare(strict_types=1);

if (!function_exists('cbt2StorePath')) {
    function cbt2StorePath(): string
    {
        return Database::getJsonDataDir() . '/cbt2-store.json';
    }

    function cbt2DefaultDb(): array
    {
        $now = date('Y-m-d H:i:s');
        $nowMs = (int)round(microtime(true) * 1000);
        return [
            'groups' => [
                ['id' => 1, 'name' => 'admin', 'description' => 'Administrator'],
                ['id' => 2, 'name' => 'guru', 'description' => 'Guru'],
                ['id' => 3, 'name' => 'siswa', 'description' => 'Siswa'],
            ],
            'users' => [],
            'users_groups' => [],
            'users_profile' => [],
            'setting' => [
                'id_setting' => 1,
                'kode_sekolah' => '001',
                'sekolah' => 'SMP NEGERI 4 TULUNGAGUNG',
                'npsn' => '20515482',
                'nss' => '',
                'jenjang' => 2,
                'kepsek' => 'Drs. Hendra Wijaya, M.Pd.',
                'nip' => '197108141998021003',
                'tanda_tangan' => '',
                'alamat' => 'JL. KH ABDUL FATAH IV/1 TLP. (0355)322519',
                'desa' => '',
                'kecamatan' => 'Tulungagung',
                'kota' => 'Tulungagung',
                'provinsi' => 'Jawa Timur',
                'kode_pos' => 66218,
                'telp' => '(0355)322519',
                'fax' => '',
                'web' => '',
                'email' => '',
                'nama_aplikasi' => 'Sistem Ujian CBT 2',
                'logo_kanan' => '',
                'logo_kiri' => '',
                'versi' => '2.0',
                'ip_server' => '',
                'waktu' => 'WIB',
                'server' => 'Lokal',
                'id_server' => '',
                'sekolah_id' => '',
                'db_versi' => '8.0',
                'satuan_pendidikan' => '2',
                'cbt_only' => 0,
            ],
            'api_setting' => [
                'id' => 1,
                'auto_sync' => 1,
                'edit_profile_siswa' => 1,
                'edit_profile_guru' => 1,
            ],
            'api_token' => [],
            'master_tp' => [
                ['id_tp' => 1, 'tahun' => '2024/2025', 'active' => 0],
                ['id_tp' => 2, 'tahun' => '2025/2026', 'active' => 0],
                ['id_tp' => 3, 'tahun' => '2026/2027', 'active' => 1],
            ],
            'master_smt' => [
                ['id_smt' => 1, 'nama_smt' => 'Ganjil', 'smt' => 'Ganjil', 'active' => 1],
                ['id_smt' => 2, 'nama_smt' => 'Genap', 'smt' => 'Genap', 'active' => 0],
            ],
            'master_hari_efektif' => [],
            'master_mapel' => [],
            'master_kelompok_mapel' => [],
            'master_jurusan' => [],
            'master_ekstra' => [],
            'level_guru' => [
                ['id_level' => 1, 'level' => 'Kepala Sekolah'],
                ['id_level' => 2, 'level' => 'Wakil Kepala'],
                ['id_level' => 3, 'level' => 'Koordinator'],
                ['id_level' => 4, 'level' => 'Wali Kelas'],
                ['id_level' => 5, 'level' => 'Guru Mata Pelajaran'],
            ],
            'level_kelas' => [
                ['id_level' => 1, 'level' => '7'],
                ['id_level' => 2, 'level' => '8'],
                ['id_level' => 3, 'level' => '9'],
            ],
            'master_kelas' => [],
            'master_guru' => [],
            'jabatan_guru' => [],
            'master_siswa' => [],
            'kelas_siswa' => [],
            'kelas_struktur' => [],
            'kelas_ekstra' => [],
            'buku_induk' => [],
            'cbt_jenis' => [
                ['id_jenis' => 1, 'nama_jenis' => 'Penilaian Harian', 'kode_jenis' => 'PH'],
                ['id_jenis' => 2, 'nama_jenis' => 'Penilaian Tengah Semester', 'kode_jenis' => 'PTS'],
                ['id_jenis' => 3, 'nama_jenis' => 'Penilaian Akhir Semester', 'kode_jenis' => 'PAS'],
                ['id_jenis' => 4, 'nama_jenis' => 'Penilaian Akhir Tahun', 'kode_jenis' => 'PAT'],
                ['id_jenis' => 5, 'nama_jenis' => 'Ujian Sekolah', 'kode_jenis' => 'US'],
            ],
            'cbt_ruang' => [
                ['id_ruang' => 1, 'nama_ruang' => 'Ruang Lab 1', 'kode_ruang' => 'R1'],
                ['id_ruang' => 2, 'nama_ruang' => 'Ruang Lab 2', 'kode_ruang' => 'R2'],
                ['id_ruang' => 3, 'nama_ruang' => 'Ruang Lab 3', 'kode_ruang' => 'R3'],
            ],
            'cbt_sesi' => [
                ['id_sesi' => 1, 'nama_sesi' => 'Sesi 1 (Pagi)', 'kode_sesi' => 'S1', 'waktu_mulai' => '07:30:00', 'waktu_akhir' => '09:30:00', 'aktif' => 1],
                ['id_sesi' => 2, 'nama_sesi' => 'Sesi 2 (Siang)', 'kode_sesi' => 'S2', 'waktu_mulai' => '10:00:00', 'waktu_akhir' => '12:00:00', 'aktif' => 1],
            ],
            'cbt_sesi_siswa' => [],
            'cbt_kelas_ruang' => [],
            'cbt_nomor_peserta' => [],
            'cbt_bank_soal' => [],
            'cbt_soal' => [],
            'cbt_jadwal' => [],
            'cbt_pengawas' => [],
            'cbt_token' => [
                'id_token' => 1,
                'token' => cbt2GenerateToken(6),
                'auto' => 0,
                'jarak' => 15,
                'updated' => $now,
                'updated_ms' => $nowMs,
            ],
            'cbt_kop_kartu' => [
                'id' => 1,
                'id_set_kartu' => 1,
                'jenis' => 'kartu',
                'header_1' => 'PEMERINTAH KABUPATEN TULUNGAGUNG',
                'header_2' => 'DINAS PENDIDIKAN',
                'header_3' => 'SMP NEGERI 4 TULUNGAGUNG',
                'header_4' => 'JL. KH ABDUL FATAH IV/1 TLP. (0355)322519',
                'tanggal' => date('Y-m-d'),
            ],
            'cbt_kop_absensi' => [
                'id' => 1,
                'id_kop' => 1,
                'jenis' => 'absensi',
                'header_1' => 'PEMERINTAH KABUPATEN TULUNGAGUNG',
                'header_2' => 'DINAS PENDIDIKAN',
                'header_3' => 'SMP NEGERI 4 TULUNGAGUNG',
                'header_4' => 'JL. KH ABDUL FATAH IV/1 TLP. (0355)322519',
                'proktor' => '',
                'pengawas_1' => '',
                'pengawas_2' => '',
            ],
            'cbt_kop_berita' => [
                'id' => 1,
                'id_kop' => 1,
                'jenis' => 'berita',
                'header_1' => 'PEMERINTAH KABUPATEN TULUNGAGUNG',
                'header_2' => 'DINAS PENDIDIKAN',
                'header_3' => 'SMP NEGERI 4 TULUNGAGUNG',
                'header_4' => 'JL. KH ABDUL FATAH IV/1 TLP. (0355)322519',
            ],
            'cbt_soal_siswa' => [],
            'cbt_durasi_siswa' => [],
            'cbt_nilai' => [],
            'cbt_rekap' => [],
            'cbt_rekap_nilai' => [],
            'kelas_materi' => [],
            'kelas_jadwal_materi' => [],
            'log_materi' => [],
            'kelas_catatan_mapel' => [],
            'kelas_catatan_wali' => [],
            'kelas_jadwal_kbm' => [],
            'kelas_jadwal_mapel' => [],
            'log_ujian' => [],
            'post' => [],
            'post_comments' => [],
            'post_reply' => [],
            'running_text' => [],
            'rapor_admin_setting' => [],
            'rapor_kkm' => [],
            'rapor_kikd' => [],
            'rapor_nilai_harian' => [],
            'rapor_nilai_pts' => [],
            'rapor_nilai_akhir' => [],
            'rapor_nilai_ekstra' => [],
            'rapor_data_sikap' => [],
            'rapor_nilai_sikap' => [],
            'rapor_prestasi' => [],
            'rapor_data_fisik' => [],
            'rapor_fisik' => [],
            'rapor_data_catatan' => [],
            'rapor_catatan_wali' => [],
            'rapor_naik' => [],
            'bulan' => [],
            'hari' => [],
            'log' => [],
        ];
    }

    function cbt2MergeDefaults(array $decoded): array
    {
        $defaults = cbt2DefaultDb();
        foreach ($defaults as $key => $defVal) {
            if (!array_key_exists($key, $decoded)) {
                $decoded[$key] = $defVal;
            } elseif (is_array($defVal)) {
                $isAssocDef = count($defVal) > 0 && array_keys($defVal) !== range(0, count($defVal) - 1);
                if ($isAssocDef) {
                    if (!is_array($decoded[$key])) {
                        $decoded[$key] = $defVal;
                    } else {
                        $decoded[$key] = array_merge($defVal, $decoded[$key]);
                    }
                } elseif (!is_array($decoded[$key])) {
                    $decoded[$key] = $defVal;
                }
            }
        }
        return $decoded;
    }

    function cbt2LoadDb(): array
    {
        if (class_exists('Database') && !Database::isJsonMode()) {
            try {
                if (!function_exists('sksdReadCbt2FromMysql') && is_file(__DIR__ . '/../../includes/trash_backup.php')) {
                    require_once __DIR__ . '/../../includes/trash_backup.php';
                }
                if (function_exists('sksdReadCbt2FromMysql')) {
                    $pdo = Database::getConnection();
                    $fromMysql = sksdReadCbt2FromMysql($pdo, true, cbt2StorePath());
                    $hasData = count($fromMysql['setting'] ?? []) > 0
                        || count($fromMysql['users'] ?? []) > 0
                        || count($fromMysql['master_mapel'] ?? []) > 0
                        || count($fromMysql['cbt_bank_soal'] ?? []) > 0;
                    if ($hasData) {
                        return cbt2MergeDefaults($fromMysql);
                    }
                    $fresh = cbt2DefaultDb();
                    cbt2SaveDb($fresh);
                    return $fresh;
                }
            } catch (Throwable $e) {
                // Fallback ke JSON bila koneksi MySQL gagal
            }
        }
        $path = cbt2StorePath();
        if (!is_file($path)) {
            $fresh = cbt2DefaultDb();
            cbt2SaveDb($fresh);
            return $fresh;
        }
        $raw = @file_get_contents($path);
        if ($raw === false || trim($raw) === '') {
            $fresh = cbt2DefaultDb();
            cbt2SaveDb($fresh);
            return $fresh;
        }
        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) {
            $fresh = cbt2DefaultDb();
            cbt2SaveDb($fresh);
            return $fresh;
        }
        return cbt2MergeDefaults($decoded);
    }

    function cbt2NormalizeUsername(string $raw, string $fallback): string
    {
        $cleaned = preg_replace('/[^a-z0-9._-]+/', '', strtolower(trim($raw)));
        $val = is_string($cleaned) ? $cleaned : '';
        return $val !== '' ? $val : $fallback;
    }

    function cbt2ParseGradeLevelNum(string $raw): int
    {
        $s = strtoupper(trim($raw));
        if (preg_match('/\b(XII|12)\b/', $s)) {
            return 12;
        }
        if (preg_match('/\b(XI|11)\b/', $s)) {
            return 11;
        }
        if (preg_match('/\b(X|10)\b/', $s)) {
            return 10;
        }
        if (preg_match('/\b(IX|9)\b/', $s)) {
            return 9;
        }
        if (preg_match('/\b(VIII|8)\b/', $s)) {
            return 8;
        }
        if (preg_match('/\b(VII|7)\b/', $s)) {
            return 7;
        }
        if (preg_match('/(\d+)/', $s, $m)) {
            return (int)$m[1];
        }
        return 7;
    }

    function cbt2SplitNameParts(string $fullName): array
    {
        $trimmed = trim($fullName);
        if ($trimmed === '') {
            return ['first' => 'User', 'last' => ''];
        }
        $parts = preg_split('/\s+/', $trimmed);
        if (!is_array($parts) || count($parts) === 0) {
            return ['first' => $trimmed, 'last' => ''];
        }
        $first = (string)$parts[0];
        $rest = count($parts) > 1 ? implode(' ', array_slice($parts, 1)) : '';
        return ['first' => $first, 'last' => $rest];
    }

    function cbt2SyncFromMainState(array &$db, array $state): bool
    {
        $mainClasses = is_array($state['classes'] ?? null) ? $state['classes'] : [];
        $mainStudents = array_values(array_filter(
            is_array($state['students'] ?? null) ? $state['students'] : [],
            static function ($s): bool {
                if (!is_array($s)) {
                    return false;
                }
                $st = trim((string)($s['status'] ?? 'Aktif'));
                return $st === '' || $st === 'Aktif';
            }
        ));
        $mainUsers = is_array($state['users'] ?? null) ? $state['users'] : [];
        $mainTeachers = array_values(array_filter(
            is_array($state['homeroomTeachers'] ?? null) ? $state['homeroomTeachers'] : [],
            static function ($t): bool {
                if (!is_array($t)) {
                    return false;
                }
                $st = trim((string)($t['status'] ?? 'Aktif'));
                return $st === '' || strcasecmp($st, 'Aktif') === 0;
            }
        ));

        $rawSubjectItems = array_values(array_filter(
            is_array($state['subjectItems'] ?? null) ? $state['subjectItems'] : [],
            static function ($s): bool {
                if (!is_array($s)) {
                    return false;
                }
                $st = trim((string)($s['status'] ?? 'Aktif'));
                return $st === '' || $st === 'Aktif';
            }
        ));
        $mainSubjects = [];
        if (count($rawSubjectItems) > 0) {
            foreach ($rawSubjectItems as $s) {
                $name = trim((string)($s['name'] ?? ''));
                if ($name === '') {
                    continue;
                }
                $mainSubjects[] = [
                    'name' => $name,
                    'code' => trim((string)($s['code'] ?? '')),
                    'group' => trim((string)($s['group'] ?? '')),
                ];
            }
        } elseif (is_array($state['subjects'] ?? null)) {
            foreach ($state['subjects'] as $idx => $nameVal) {
                $name = trim((string)$nameVal);
                if ($name === '') {
                    continue;
                }
                $mainSubjects[] = [
                    'name' => $name,
                    'code' => sprintf('MP-%02d', ((int)$idx) + 1),
                    'group' => 'Umum',
                ];
            }
        }

        if (
            count($mainClasses) === 0
            && count($mainStudents) === 0
            && count($mainUsers) === 0
            && count($mainTeachers) === 0
            && count($mainSubjects) === 0
        ) {
            return false;
        }

        $prevHash = md5((string)json_encode([
            $db['master_tp'] ?? [],
            $db['master_smt'] ?? [],
            $db['master_mapel'] ?? [],
            $db['master_kelas'] ?? [],
            $db['master_guru'] ?? [],
            $db['master_siswa'] ?? [],
            $db['kelas_siswa'] ?? [],
            $db['cbt_nomor_peserta'] ?? [],
            $db['cbt_sesi_siswa'] ?? [],
            $db['cbt_kop_kartu'] ?? [],
            $db['setting'] ?? [],
        ]));

        // 0. Sync master_tp & master_smt
        $mainYears = is_array($state['academicYears'] ?? null) ? $state['academicYears'] : [];
        $activePeriod = null;
        foreach ($mainYears as $yrItem) {
            if (is_array($yrItem) && !empty($yrItem['isActive'])) {
                $activePeriod = $yrItem;
                break;
            }
        }
        $targetYear = trim((string)($state['activeAcademicYear'] ?? ($activePeriod['year'] ?? '')));
        $rawSem = trim((string)($state['activeSemester'] ?? ($activePeriod['semester'] ?? '')));
        $targetSemester = ($rawSem === 'Genap' || $rawSem === 'Ganjil') ? $rawSem : '';

        $nextMasterTp = is_array($db['master_tp'] ?? null) ? $db['master_tp'] : [];
        $prevActiveTp = 3;
        $tpByYear = [];
        $maxTpId = 0;
        foreach ($nextMasterTp as $t) {
            if (!is_array($t)) {
                continue;
            }
            $tid = (int)($t['id_tp'] ?? 0);
            if ($tid > $maxTpId) {
                $maxTpId = $tid;
            }
            if ((int)($t['active'] ?? 0) === 1) {
                $prevActiveTp = $tid;
            }
            $yKey = strtolower(trim((string)($t['tahun'] ?? '')));
            if ($yKey !== '') {
                $tpByYear[$yKey] = $tid;
            }
        }
        $allYearNames = [];
        foreach ($mainYears as $p) {
            $yn = trim((string)($p['year'] ?? ''));
            if ($yn !== '') {
                $allYearNames[strtolower($yn)] = $yn;
            }
        }
        if ($targetYear !== '') {
            $allYearNames[strtolower($targetYear)] = $targetYear;
        }
        foreach ($allYearNames as $yKey => $yLabel) {
            if (!isset($tpByYear[$yKey])) {
                $maxTpId++;
                $nextMasterTp[] = ['id_tp' => $maxTpId, 'tahun' => $yLabel, 'active' => 0];
                $tpByYear[$yKey] = $maxTpId;
            }
        }
        if ($targetYear !== '') {
            $targetYearKey = strtolower($targetYear);
            foreach ($nextMasterTp as &$t) {
                $t['active'] = strtolower(trim((string)($t['tahun'] ?? ''))) === $targetYearKey ? 1 : 0;
            }
            unset($t);
        }

        $nextMasterSmt = is_array($db['master_smt'] ?? null) ? $db['master_smt'] : [];
        if ($targetSemester !== '') {
            foreach ($nextMasterSmt as &$s) {
                $smtName = strtolower(trim((string)($s['smt'] ?? '')));
                $match = $targetSemester === 'Genap'
                    ? (str_contains($smtName, 'genap') || (int)($s['id_smt'] ?? 0) === 2)
                    : (str_contains($smtName, 'ganjil') || (int)($s['id_smt'] ?? 0) === 1);
                $s['active'] = $match ? 1 : 0;
            }
            unset($s);
        }

        $activeTp = $prevActiveTp;
        foreach ($nextMasterTp as $t) {
            if ((int)($t['active'] ?? 0) === 1) {
                $activeTp = (int)($t['id_tp'] ?? $prevActiveTp);
                break;
            }
        }
        $activeSmt = 1;
        foreach ($nextMasterSmt as $s) {
            if ((int)($s['active'] ?? 0) === 1) {
                $activeSmt = (int)($s['id_smt'] ?? 1);
                break;
            }
        }

        $defaultRuangId = (int)($db['cbt_ruang'][0]['id_ruang'] ?? 1);
        $defaultSesiId = (int)($db['cbt_sesi'][0]['id_sesi'] ?? 1);

        $adminGroup = 1;
        $guruGroup = 2;
        $siswaGroup = 3;
        foreach (($db['groups'] ?? []) as $grp) {
            if (($grp['name'] ?? '') === 'admin') {
                $adminGroup = (int)($grp['id'] ?? 1);
            } elseif (($grp['name'] ?? '') === 'guru') {
                $guruGroup = (int)($grp['id'] ?? 2);
            } elseif (($grp['name'] ?? '') === 'siswa') {
                $siswaGroup = (int)($grp['id'] ?? 3);
            }
        }

        // 1. Sync master_mapel
        $oldMapel = is_array($db['master_mapel'] ?? null) ? $db['master_mapel'] : [];
        $byName = [];
        $byKode = [];
        $oldById = [];
        $maxMapelId = 0;
        foreach ($oldMapel as $mm) {
            if (!is_array($mm)) {
                continue;
            }
            $mid = (int)($mm['id_mapel'] ?? 0);
            if ($mid > $maxMapelId) {
                $maxMapelId = $mid;
            }
            $oldById[$mid] = $mm;
            $nk = strtolower(trim((string)($mm['nama_mapel'] ?? '')));
            $kk = strtolower(trim((string)($mm['kode'] ?? '')));
            if ($nk !== '') {
                $byName[$nk] = $mm;
            }
            if ($kk !== '') {
                $byKode[$kk] = $mm;
            }
        }
        $nextMapel = [];
        $usedMapelIds = [];
        if (count($mainSubjects) > 0) {
            foreach ($mainSubjects as $idx => $sub) {
                $nk = strtolower($sub['name']);
                $kk = strtolower($sub['code']);
                $existing = $byName[$nk] ?? ($kk !== '' ? ($byKode[$kk] ?? null) : null);
                $id = ($existing !== null && !isset($usedMapelIds[(int)($existing['id_mapel'] ?? 0)]))
                    ? (int)($existing['id_mapel'] ?? 0)
                    : 0;
                if ($id <= 0) {
                    $maxMapelId++;
                    $id = $maxMapelId;
                }
                $usedMapelIds[$id] = true;
                $kelompok = ($existing !== null && !empty($existing['kelompok']))
                    ? (string)$existing['kelompok']
                    : (str_contains($sub['group'], 'Bahasa') ? 'A' : (str_contains($sub['group'], 'MIPA') ? 'B' : 'A'));
                $nextMapel[] = [
                    'id_mapel' => $id,
                    'nama_mapel' => $sub['name'],
                    'kode' => $sub['code'] !== '' ? $sub['code'] : ((string)($existing['kode'] ?? strtoupper(substr($sub['name'], 0, 6)))),
                    'kelompok' => $kelompok,
                    'bobot_p' => (int)($existing['bobot_p'] ?? 60),
                    'bobot_k' => (int)($existing['bobot_k'] ?? 40),
                    'jenjang' => (int)($existing['jenjang'] ?? 0),
                    'urutan' => $idx + 1,
                    'status' => 1,
                    'deletable' => 1,
                    'urutan_tampil' => $idx + 1,
                ];
            }
        } else {
            $nextMapel = $oldMapel;
        }
        $validMapelIds = [];
        $mapelByName = [];
        foreach ($nextMapel as $nm) {
            $mid = (int)($nm['id_mapel'] ?? 0);
            $validMapelIds[$mid] = $nm;
            $mapelByName[strtolower(trim((string)($nm['nama_mapel'] ?? '')))] = $nm;
        }
        $resolveMapelId = static function (int $oldId) use ($validMapelIds, $oldById, $nextMapel): int {
            if (isset($validMapelIds[$oldId]) || count($nextMapel) === 0) {
                return $oldId;
            }
            $oldObj = $oldById[$oldId] ?? null;
            if (is_array($oldObj)) {
                $oldPrefix = explode('-', strtolower(trim((string)($oldObj['kode'] ?? ''))))[0];
                foreach ($nextMapel as $nm) {
                    $nk = strtolower(trim((string)($nm['kode'] ?? '')));
                    if ($oldPrefix !== '' && ($nk === $oldPrefix || str_starts_with($nk, $oldPrefix))) {
                        return (int)$nm['id_mapel'];
                    }
                }
            }
            return (int)($nextMapel[0]['id_mapel'] ?? $oldId);
        };

        // 2. Sync master_kelas
        $oldKelas = is_array($db['master_kelas'] ?? null) ? $db['master_kelas'] : [];
        $existingKelasByName = [];
        $maxKelasId = 0;
        foreach ($oldKelas as $mk) {
            if (!is_array($mk)) {
                continue;
            }
            $kid = (int)($mk['id_kelas'] ?? 0);
            if ($kid > $maxKelasId) {
                $maxKelasId = $kid;
            }
            $existingKelasByName[strtolower(trim((string)($mk['nama_kelas'] ?? '')))] = $mk;
        }
        $classIdMap = [];
        $usedKelasIds = [];
        $nextMasterKelas = [];
        if (count($mainClasses) > 0) {
            foreach ($mainClasses as $c) {
                $cname = trim((string)($c['name'] ?? ''));
                $cidStr = (string)($c['id'] ?? '');
                if ($cname === '' || $cidStr === '') {
                    continue;
                }
                $existing = $existingKelasByName[strtolower($cname)] ?? null;
                $numId = ($existing !== null && !isset($usedKelasIds[(int)($existing['id_kelas'] ?? 0)]))
                    ? (int)($existing['id_kelas'] ?? 0)
                    : 0;
                if ($numId <= 0) {
                    $maxKelasId++;
                    $numId = $maxKelasId;
                }
                $usedKelasIds[$numId] = true;
                $classIdMap[$cidStr] = $numId;
                $levelNum = cbt2ParseGradeLevelNum((string)($c['gradeLevel'] ?? $cname));
                $kodeKls = substr((string)preg_replace('/\s+/', '-', strtoupper($cname)), 0, 12);
                $nextMasterKelas[] = [
                    'id_kelas' => $numId,
                    'id_tp' => $activeTp,
                    'id_smt' => $activeSmt,
                    'nama_kelas' => $cname,
                    'kode_kelas' => $kodeKls,
                    'jurusan_id' => (int)($existing['jurusan_id'] ?? 0),
                    'level_id' => $levelNum,
                    'guru_id' => (int)($existing['guru_id'] ?? 1),
                    'siswa_id' => $existing['siswa_id'] ?? null,
                    'jumlah_siswa' => [],
                    'set_siswa' => '1',
                ];
            }
        } else {
            $nextMasterKelas = $oldKelas;
        }

        // Helpers for users / users_groups / users_profile
        $nextUsersById = [];
        $existingUsersByUsername = [];
        $maxUserId = 0;
        foreach (($db['users'] ?? []) as $u) {
            if (!is_array($u)) {
                continue;
            }
            $uid = (int)($u['id'] ?? 0);
            if ($uid > $maxUserId) {
                $maxUserId = $uid;
            }
            $nextUsersById[$uid] = $u;
            $unameKey = strtolower(trim((string)($u['username'] ?? '')));
            if ($unameKey !== '') {
                $existingUsersByUsername[$unameKey] = $u;
            }
        }
        $nextUgByUserId = [];
        $maxUgId = 0;
        foreach (($db['users_groups'] ?? []) as $ug) {
            if (!is_array($ug)) {
                continue;
            }
            $ugId = (int)($ug['id'] ?? 0);
            if ($ugId > $maxUgId) {
                $maxUgId = $ugId;
            }
            $nextUgByUserId[(int)($ug['user_id'] ?? 0)] = $ug;
        }
        $nextProfileByUserId = [];
        foreach (($db['users_profile'] ?? []) as $pf) {
            if (is_array($pf) && isset($pf['id_user'])) {
                $nextProfileByUserId[(int)$pf['id_user']] = $pf;
            }
        }

        $nowSec = time();
        $upsertUser = static function (
            string $username,
            string $fullName,
            string $role,
            string $email = '',
            string $phone = '',
            string $jabatanLabel = '',
            string $foto = ''
        ) use (
            &$nextUsersById,
            &$existingUsersByUsername,
            &$maxUserId,
            &$nextUgByUserId,
            &$maxUgId,
            &$nextProfileByUserId,
            $adminGroup,
            $guruGroup,
            $siswaGroup,
            $nowSec
        ): array {
            $uname = cbt2NormalizeUsername($username, $role . ($maxUserId + 1));
            $existing = $existingUsersByUsername[$uname] ?? null;
            $parts = cbt2SplitNameParts($fullName);
            $groupId = $role === 'admin' ? $adminGroup : ($role === 'guru' ? $guruGroup : $siswaGroup);
            $levelAccess = $role === 'admin' ? 1 : ($role === 'guru' ? 2 : 3);

            if ($existing !== null) {
                $uid = (int)$existing['id'];
                $account = array_merge($nextUsersById[$uid] ?? $existing, [
                    'username' => (string)$existing['username'],
                    'first_name' => $parts['first'],
                    'last_name' => $parts['last'],
                    'email' => $email !== '' ? $email : ((string)($existing['email'] ?? ($uname . '@sekolah.sch.id'))),
                    'phone' => $phone !== '' ? $phone : ((string)($existing['phone'] ?? '')),
                    'active' => 1,
                ]);
                $nextUsersById[$uid] = $account;
            } else {
                $maxUserId++;
                $uid = $maxUserId;
                $account = [
                    'id' => $uid,
                    'username' => $uname,
                    'email' => $email !== '' ? $email : ($uname . '@sekolah.sch.id'),
                    'password_hash' => '',
                    'first_name' => $parts['first'],
                    'last_name' => $parts['last'],
                    'company' => 'synced-main',
                    'phone' => $phone,
                    'active' => 1,
                    'created_on' => $nowSec,
                    'last_login' => null,
                ];
                $nextUsersById[$uid] = $account;
                $existingUsersByUsername[$uname] = $account;
            }

            if (isset($nextUgByUserId[$uid])) {
                $nextUgByUserId[$uid]['group_id'] = $groupId;
            } else {
                $maxUgId++;
                $nextUgByUserId[$uid] = ['id' => $maxUgId, 'user_id' => $uid, 'group_id' => $groupId];
            }

            $prevPf = $nextProfileByUserId[$uid] ?? [];
            $nextProfileByUserId[$uid] = [
                'id_user' => $uid,
                'nama_lengkap' => $fullName,
                'jabatan' => $jabatanLabel !== '' ? $jabatanLabel : (string)($prevPf['jabatan'] ?? ($role === 'admin' ? 'Administrator' : ($role === 'guru' ? 'Guru' : 'Siswa'))),
                'level_access' => $levelAccess,
                'foto' => (string)($prevPf['foto'] ?? ($foto !== '' ? $foto : ($role === 'siswa' ? '/cbt2/img/siswa.png' : '/cbt2/img/guru.png'))),
            ];
            return $account;
        };

        // 3. Admin users
        foreach ($mainUsers as $au) {
            if (($au['role'] ?? '') === 'admin') {
                $upsertUser((string)($au['username'] ?? ''), (string)($au['name'] ?? 'Admin'), 'admin', '', '', 'Administrator');
            }
        }

        // 4. Guru + homeroomTeachers
        $existingGuruByNip = [];
        $existingGuruByName = [];
        $existingGuruByUname = [];
        $maxGuruId = 0;
        foreach (($db['master_guru'] ?? []) as $g) {
            if (!is_array($g)) {
                continue;
            }
            $gid = (int)($g['id_guru'] ?? 0);
            if ($gid > $maxGuruId) {
                $maxGuruId = $gid;
            }
            $nk = strtolower(trim((string)($g['nip'] ?? '')));
            $mk = strtolower(trim((string)($g['nama_guru'] ?? '')));
            $uk = strtolower(trim((string)($g['username'] ?? '')));
            if ($nk !== '') {
                $existingGuruByNip[$nk] = $g;
            }
            if ($mk !== '') {
                $existingGuruByName[$mk] = $g;
            }
            if ($uk !== '') {
                $existingGuruByUname[$uk] = $g;
            }
        }

        $nextMasterGuru = [];
        $usedGuruIds = [];
        $usedGuruUsernames = [];
        $guruByName = [];
        $nextJabatanActive = [];
        $mainGuruUsers = array_values(array_filter($mainUsers, static fn($u): bool => ($u['role'] ?? '') === 'guru'));
        $matchedMainGuruUserIds = [];

        $classByHomeroomName = [];
        foreach ($mainClasses as $mc) {
            $htName = strtolower(trim((string)($mc['homeroomTeacher'] ?? '')));
            if ($htName !== '' && !isset($classByHomeroomName[$htName])) {
                $classByHomeroomName[$htName] = (string)($mc['id'] ?? '');
            }
        }

        $registerGuru = static function (
            string $name,
            string $nip = '',
            string $email = '',
            string $phone = '',
            string $specialty = '',
            string $classId = '',
            ?array $mainUser = null,
            bool $fromHomeroomMenu = false
        ) use (
            &$maxGuruId,
            &$usedGuruIds,
            &$usedGuruUsernames,
            &$nextMasterGuru,
            &$guruByName,
            &$nextJabatanActive,
            $existingGuruByNip,
            $existingGuruByName,
            $existingGuruByUname,
            $classIdMap,
            $classByHomeroomName,
            $mapelByName,
            $nextMapel,
            $nextMasterKelas,
            $activeTp,
            $activeSmt,
            $upsertUser
        ): void {
            $nipKey = strtolower(trim($nip));
            $nameKey = strtolower(trim($name));
            $mainUnameKey = $mainUser !== null ? cbt2NormalizeUsername((string)($mainUser['username'] ?? ''), '') : '';
            $existing = ($mainUnameKey !== '' ? ($existingGuruByUname[$mainUnameKey] ?? null) : null)
                ?? ($nipKey !== '' ? ($existingGuruByNip[$nipKey] ?? null) : null)
                ?? ($existingGuruByName[$nameKey] ?? null);

            $numId = ($existing !== null && !isset($usedGuruIds[(int)($existing['id_guru'] ?? 0)]))
                ? (int)($existing['id_guru'] ?? 0)
                : 0;
            if ($numId <= 0) {
                $maxGuruId++;
                $numId = $maxGuruId;
            }
            $usedGuruIds[$numId] = true;

            $fallbackUname = 'guru' . $numId;
            $desired = $mainUser !== null
                ? cbt2NormalizeUsername((string)($mainUser['username'] ?? ''), $fallbackUname)
                : (!empty($existing['username']) ? cbt2NormalizeUsername((string)$existing['username'], $fallbackUname) : $fallbackUname);
            $uname = isset($usedGuruUsernames[$desired]) ? $fallbackUname : $desired;
            $usedGuruUsernames[$uname] = true;

            $resolvedMainClassId = $classId !== '' ? $classId : (string)($classByHomeroomName[$nameKey] ?? '');
            $mappedKelasId = $resolvedMainClassId !== '' ? (int)($classIdMap[$resolvedMainClassId] ?? 0) : 0;
            $isWali = $fromHomeroomMenu || $mappedKelasId > 0;
            $acct = $upsertUser($uname, $name, 'guru', $email, $phone, $isWali ? 'Wali Kelas' : 'Guru Mata Pelajaran');

            $prevTugas = trim((string)($existing['tgs_tambahan'] ?? ''));
            $nextTugas = $isWali
                ? 'Wali Kelas'
                : (strtolower($prevTugas) === 'wali kelas' ? '' : $prevTugas);

            $rec = array_merge($existing ?? [], [
                'id_guru' => $numId,
                'id_user' => (int)$acct['id'],
                'nip' => $nip !== '' ? $nip : (string)($existing['nip'] ?? ''),
                'nama_guru' => $name,
                'email' => $email !== '' ? $email : (string)($existing['email'] ?? $acct['email']),
                'kode_guru' => (string)($existing['kode_guru'] ?? sprintf('G%02d', $numId)),
                'username' => (string)$acct['username'],
                'password' => '',
                'no_hp' => $phone !== '' ? $phone : (string)($existing['no_hp'] ?? ''),
                'tgs_tambahan' => $nextTugas,
                'status_aktif' => 'Aktif',
                'foto' => (string)($existing['foto'] ?? '/cbt2/img/guru.png'),
            ]);
            $nextMasterGuru[] = $rec;
            $guruByName[$nameKey] = $rec;

            $specKey = strtolower(trim($specialty));
            $matchedMapel = ($specKey !== '' && isset($mapelByName[$specKey])) ? $mapelByName[$specKey] : ($nextMapel[0] ?? null);
            $kelasList = $mappedKelasId > 0
                ? [$mappedKelasId]
                : array_values(array_map(static fn($k): int => (int)($k['id_kelas'] ?? 0), $nextMasterKelas));
            $nextJabatanActive[] = [
                'id_jabatan_guru' => $numId . '-' . $activeTp . '-' . $activeSmt,
                'id_guru' => $numId,
                'id_jabatan' => $isWali ? 4 : 5,
                'id_kelas' => $mappedKelasId,
                'mapel_kelas' => $matchedMapel !== null
                    ? [['id_mapel' => (int)$matchedMapel['id_mapel'], 'nama_mapel' => (string)$matchedMapel['nama_mapel'], 'kelas_id' => $kelasList]]
                    : [],
                'ekstra_kelas' => [],
                'id_tp' => $activeTp,
                'id_smt' => $activeSmt,
            ];
        };

        foreach ($mainTeachers as $t) {
            $tName = trim((string)($t['name'] ?? ''));
            if ($tName === '') {
                continue;
            }
            $nKey = strtolower($tName);
            $eKey = strtolower(trim((string)($t['email'] ?? '')));
            $matchedU = null;
            foreach ($mainGuruUsers as $gu) {
                $guName = strtolower(trim((string)($gu['name'] ?? '')));
                $guUname = strtolower(trim((string)($gu['username'] ?? '')));
                if ($guName === $nKey || ($eKey !== '' && $guUname !== '' && str_starts_with($eKey, $guUname))) {
                    $matchedU = $gu;
                    $matchedMainGuruUserIds[(string)($gu['id'] ?? '')] = true;
                    break;
                }
            }
            $registerGuru(
                $tName,
                trim((string)($t['nip'] ?? '')),
                trim((string)($t['email'] ?? '')),
                trim((string)($t['phone'] ?? '')),
                trim((string)($t['subjectSpecialty'] ?? '')),
                trim((string)($t['classId'] ?? '')),
                $matchedU,
                true
            );
        }
        foreach ($mainGuruUsers as $gu) {
            $gidStr = (string)($gu['id'] ?? '');
            if (isset($matchedMainGuruUserIds[$gidStr])) {
                continue;
            }
            $gName = trim((string)($gu['name'] ?? ''));
            if ($gName !== '') {
                $registerGuru($gName, '', '', '', '', '', $gu, false);
            }
        }

        // Link homeroom teachers to master_kelas
        $mainClassById = [];
        foreach ($mainClasses as $mc) {
            $mainClassById[(string)($mc['id'] ?? '')] = $mc;
        }
        $revClassId = array_flip($classIdMap);
        foreach ($nextMasterKelas as &$mk) {
            $origId = $revClassId[(int)($mk['id_kelas'] ?? 0)] ?? '';
            $orig = $mainClassById[$origId] ?? null;
            if (is_array($orig) && !empty($orig['homeroomTeacher'])) {
                $gMatch = $guruByName[strtolower(trim((string)$orig['homeroomTeacher']))] ?? null;
                if ($gMatch !== null) {
                    $mk['guru_id'] = (int)$gMatch['id_guru'];
                }
            }
        }
        unset($mk);

        // 5. Sync Siswa
        $mainSiswaUserByStudentId = [];
        foreach ($mainUsers as $su) {
            if (($su['role'] ?? '') === 'siswa' && !empty($su['studentId'])) {
                $mainSiswaUserByStudentId[(string)$su['studentId']] = $su;
            }
        }
        $existingSiswaByNis = [];
        $existingSiswaByName = [];
        $existingSiswaByUid = [];
        $maxSiswaId = 0;
        foreach (($db['master_siswa'] ?? []) as $ms) {
            if (!is_array($ms)) {
                continue;
            }
            $sid = (int)($ms['id_siswa'] ?? 0);
            if ($sid > $maxSiswaId) {
                $maxSiswaId = $sid;
            }
            $uidVal = trim((string)($ms['uid'] ?? ''));
            $nisVal = strtolower(trim((string)($ms['nis'] ?? '')));
            $namaVal = strtolower(trim((string)($ms['nama'] ?? '')));
            if ($uidVal !== '') {
                $existingSiswaByUid[$uidVal] = $ms;
            }
            if ($nisVal !== '') {
                $existingSiswaByNis[$nisVal] = $ms;
            }
            if ($namaVal !== '') {
                $existingSiswaByName[$namaVal] = $ms;
            }
        }

        $usedSiswaIds = [];
        $nextMasterSiswa = [];
        $nextKelasSiswaActive = [];
        $studentsByKelasId = [];
        $nextKsId = cbt2NextId($db['kelas_siswa'] ?? [], 'id_kelas_siswa');
        $fallbackKelasId = (int)($nextMasterKelas[0]['id_kelas'] ?? 1);

        if (count($mainStudents) > 0) {
            foreach ($mainStudents as $stu) {
                $stuMainId = (string)($stu['id'] ?? '');
                $stuName = trim((string)($stu['name'] ?? ''));
                if ($stuName === '') {
                    continue;
                }
                $nisKey = strtolower(trim((string)($stu['nis'] ?? '')));
                $nameKey = strtolower($stuName);
                $uidKey = $stuMainId !== '' ? ('uid-main-' . $stuMainId) : '';
                $existing = ($uidKey !== '' ? ($existingSiswaByUid[$uidKey] ?? null) : null)
                    ?? ($nisKey !== '' ? ($existingSiswaByNis[$nisKey] ?? null) : null)
                    ?? ($existingSiswaByName[$nameKey] ?? null);

                $numId = ($existing !== null && !isset($usedSiswaIds[(int)($existing['id_siswa'] ?? 0)]))
                    ? (int)($existing['id_siswa'] ?? 0)
                    : 0;
                if ($numId <= 0) {
                    $maxSiswaId++;
                    $numId = $maxSiswaId;
                }
                $usedSiswaIds[$numId] = true;

                $kelasId = (int)($classIdMap[(string)($stu['classId'] ?? '')] ?? $fallbackKelasId);
                $kelasObj = null;
                foreach ($nextMasterKelas as $mkItem) {
                    if ((int)($mkItem['id_kelas'] ?? 0) === $kelasId) {
                        $kelasObj = $mkItem;
                        break;
                    }
                }
                $gender = ((string)($stu['gender'] ?? '') === 'P') ? 'P' : 'L';
                $linkedMainUser = $stuMainId !== '' ? ($mainSiswaUserByStudentId[$stuMainId] ?? null) : null;
                $nisStr = trim((string)($stu['nis'] ?? ($existing['nis'] ?? (string)$numId)));
                $desiredUname = $linkedMainUser !== null
                    ? cbt2NormalizeUsername((string)($linkedMainUser['username'] ?? ''), 'siswa' . ($nisStr !== '' ? $nisStr : (string)$numId))
                    : ((string)($existing['username'] ?? ('siswa' . ($nisStr !== '' ? $nisStr : (string)$numId))));
                $foto = (string)($existing['foto'] ?? ($gender === 'P' ? '/cbt2/img/siswa-p.png' : '/cbt2/img/siswa-l.png'));

                $acct = $upsertUser(
                    $desiredUname,
                    $stuName,
                    'siswa',
                    '',
                    trim((string)($stu['parentPhone'] ?? '')),
                    trim('Siswa ' . (string)($kelasObj['nama_kelas'] ?? '')),
                    $foto
                );

                $nextMasterSiswa[] = array_merge($existing ?? [], [
                    'id_siswa' => $numId,
                    'nisn' => trim((string)($stu['nisn'] ?? ($existing['nisn'] ?? ''))),
                    'nis' => $nisStr,
                    'nama' => $stuName,
                    'jenis_kelamin' => $gender,
                    'username' => (string)$acct['username'],
                    'password' => '',
                    'kelas_awal' => (int)($kelasObj['level_id'] ?? ($existing['kelas_awal'] ?? 7)),
                    'hp' => trim((string)($stu['parentPhone'] ?? ($existing['hp'] ?? ''))),
                    'foto' => $foto,
                    'uid' => $uidKey !== '' ? $uidKey : (string)($existing['uid'] ?? ('uid-siswa-' . $numId)),
                    'active' => 1,
                ]);

                $nextKelasSiswaActive[] = [
                    'id_kelas_siswa' => $nextKsId++,
                    'id_tp' => $activeTp,
                    'id_smt' => $activeSmt,
                    'id_siswa' => $numId,
                    'id_kelas' => $kelasId,
                ];
                $studentsByKelasId[$kelasId][] = $numId;
            }
        } else {
            $nextMasterSiswa = is_array($db['master_siswa'] ?? null) ? $db['master_siswa'] : [];
        }

        foreach ($nextMasterKelas as &$mk) {
            $list = $studentsByKelasId[(int)($mk['id_kelas'] ?? 0)] ?? [];
            $mk['jumlah_siswa'] = $list;
            $mk['siswa_id'] = count($list) > 0 ? $list[0] : null;
        }
        unset($mk);

        // Keep nomor_peserta & cbt_sesi_siswa in sync for active TP
        $nextNomorPeserta = is_array($db['cbt_nomor_peserta'] ?? null) ? $db['cbt_nomor_peserta'] : [];
        $hasNomor = [];
        foreach ($nextNomorPeserta as $np) {
            if ((int)($np['id_tp'] ?? 0) === $activeTp) {
                $hasNomor[(int)($np['id_siswa'] ?? 0)] = true;
            }
        }
        $kelasByIdTmp = cbt2IndexBy($nextMasterKelas, 'id_kelas');
        $ksBySiswaTmp = [];
        foreach ($nextKelasSiswaActive as $ksItem) {
            $ksBySiswaTmp[(int)$ksItem['id_siswa']] = (int)$ksItem['id_kelas'];
        }
        foreach ($nextMasterSiswa as $ms) {
            $msId = (int)($ms['id_siswa'] ?? 0);
            if ($msId <= 0 || isset($hasNomor[$msId])) {
                continue;
            }
            $kId = $ksBySiswaTmp[$msId] ?? 0;
            $kCode = strtoupper(preg_replace('/[^A-Z0-9]/', '', (string)($kelasByIdTmp[(string)$kId]['kode_kelas'] ?? 'KLS')) ?? 'KLS');
            $kCode = substr($kCode !== '' ? $kCode : 'KLS', 0, 4);
            $nextNomorPeserta[] = [
                'id_nomor' => cbt2NextId($nextNomorPeserta, 'id_nomor'),
                'id_siswa' => $msId,
                'id_tp' => $activeTp,
                'id_smt' => $activeSmt,
                'nomor_peserta' => sprintf('CBT-%d-%s-%03d', $activeTp, $kCode, $msId),
            ];
            $hasNomor[$msId] = true;
        }

        $existingSesiBySiswa = [];
        foreach (($db['cbt_sesi_siswa'] ?? []) as $ss) {
            if ((int)($ss['tp_id'] ?? 0) === $activeTp) {
                $existingSesiBySiswa[(int)($ss['siswa_id'] ?? 0)] = [
                    'ruang_id' => (int)($ss['ruang_id'] ?? $defaultRuangId),
                    'sesi_id' => (int)($ss['sesi_id'] ?? $defaultSesiId),
                ];
            }
        }
        $otherTpSesi = array_values(array_filter(
            $db['cbt_sesi_siswa'] ?? [],
            static fn($ss): bool => (int)($ss['tp_id'] ?? 0) !== $activeTp
        ));
        $nextSesiActive = [];
        foreach ($nextMasterSiswa as $ms) {
            $msId = (int)($ms['id_siswa'] ?? 0);
            $prevS = $existingSesiBySiswa[$msId] ?? null;
            $nextSesiActive[] = [
                'siswa_id' => $msId,
                'kelas_id' => $ksBySiswaTmp[$msId] ?? $fallbackKelasId,
                'ruang_id' => $prevS !== null ? $prevS['ruang_id'] : $defaultRuangId,
                'sesi_id' => $prevS !== null ? $prevS['sesi_id'] : $defaultSesiId,
                'tp_id' => $activeTp,
                'smt_id' => $activeSmt,
            ];
        }

        // Sync level_kelas
        $lvlNums = [];
        foreach ($nextMasterKelas as $mk) {
            $ln = (int)($mk['level_id'] ?? 0);
            if ($ln > 0) {
                $lvlNums[$ln] = $ln;
            }
        }
        ksort($lvlNums);
        $nextLevelKelas = [];
        $idxLvl = 1;
        foreach ($lvlNums as $ln) {
            $nextLevelKelas[] = ['id_level' => $idxLvl++, 'level' => (string)$ln];
        }

        // Remap dangling mapel/kelas refs in bank, materi, jadwal, rekap
        $validKelasIds = [];
        foreach ($nextMasterKelas as $mk) {
            $validKelasIds[(int)($mk['id_kelas'] ?? 0)] = true;
        }
        foreach ($db['cbt_bank_soal'] as &$bank) {
            if (count($nextMapel) > 0 && !isset($validMapelIds[(int)($bank['bank_mapel_id'] ?? 0)])) {
                $bank['bank_mapel_id'] = $resolveMapelId((int)($bank['bank_mapel_id'] ?? 0));
            }
            $curKids = is_array($bank['bank_kelas'] ?? null) ? $bank['bank_kelas'] : [];
            $validCur = array_values(array_filter($curKids, static fn($id): bool => isset($validKelasIds[(int)$id])));
            if (count($validCur) === 0 && count($nextMasterKelas) > 0) {
                $lvlMatch = [];
                foreach ($nextMasterKelas as $mk) {
                    if ((string)($mk['level_id'] ?? '') === trim((string)($bank['bank_level'] ?? ''))) {
                        $lvlMatch[] = (int)$mk['id_kelas'];
                    }
                }
                $bank['bank_kelas'] = count($lvlMatch) > 0
                    ? $lvlMatch
                    : array_values(array_map(static fn($mk): int => (int)$mk['id_kelas'], $nextMasterKelas));
            } elseif (count($validCur) !== count($curKids)) {
                $bank['bank_kelas'] = $validCur;
            }
        }
        unset($bank);

        foreach (['kelas_materi' => 'id_mapel', 'kelas_jadwal_materi' => 'id_mapel', 'cbt_rekap' => 'id_mapel', 'cbt_rekap_nilai' => 'id_mapel'] as $tbl => $fld) {
            if (!is_array($db[$tbl] ?? null) || count($nextMapel) === 0) {
                continue;
            }
            foreach ($db[$tbl] as &$row) {
                $curMid = (int)($row[$fld] ?? 0);
                if (!isset($validMapelIds[$curMid])) {
                    $row[$fld] = $resolveMapelId($curMid);
                }
            }
            unset($row);
        }

        $otherJabatan = array_values(array_filter(
            $db['jabatan_guru'] ?? [],
            static fn($j): bool => !((int)($j['id_tp'] ?? 0) === $activeTp && (int)($j['id_smt'] ?? 0) === $activeSmt)
        ));
        $otherKs = array_values(array_filter(
            $db['kelas_siswa'] ?? [],
            static fn($k): bool => !((int)($k['id_tp'] ?? 0) === $activeTp && (int)($k['id_smt'] ?? 0) === $activeSmt)
        ));

        $db['master_tp'] = $nextMasterTp;
        $db['master_smt'] = $nextMasterSmt;
        $db['master_mapel'] = $nextMapel;
        $db['master_kelas'] = $nextMasterKelas;
        if (count($nextLevelKelas) > 0) {
            $db['level_kelas'] = $nextLevelKelas;
        }
        if (count($nextMasterGuru) > 0) {
            $db['master_guru'] = $nextMasterGuru;
        }
        $db['jabatan_guru'] = array_merge($otherJabatan, $nextJabatanActive);
        if (count($mainStudents) > 0) {
            $db['master_siswa'] = $nextMasterSiswa;
            $db['kelas_siswa'] = array_merge($otherKs, $nextKelasSiswaActive);
        }
        $db['cbt_nomor_peserta'] = $nextNomorPeserta;
        $db['cbt_sesi_siswa'] = array_merge($otherTpSesi, $nextSesiActive);
        $db['users'] = array_values($nextUsersById);
        $db['users_groups'] = array_values($nextUgByUserId);
        $db['users_profile'] = array_values($nextProfileByUserId);

        // 6. Sync Kop & setting from stsSettings / loginSettings
        if (is_array($state['stsSettings'] ?? null)) {
            $sts = $state['stsSettings'];
            $loginCfg = is_array($state['loginSettings'] ?? null) ? $state['loginSettings'] : [];
            $kop = is_array($sts['kopLines'] ?? null) ? $sts['kopLines'] : [];
            $l1 = trim((string)($kop['line1']['text'] ?? ''));
            $l2 = trim((string)($kop['line2']['text'] ?? ''));
            $l3 = trim((string)($kop['line3']['text'] ?? ''));
            $l5 = trim((string)($kop['line5']['text'] ?? ''));
            $l6 = trim((string)($kop['line6']['text'] ?? ''));
            $h1 = $l1 !== '' ? $l1 : ($l2 !== '' ? $l2 : 'PEMERINTAH KABUPATEN');
            $h2 = $l2 !== '' ? $l2 : trim((string)($sts['schoolName'] ?? ($l3 !== '' ? $l3 : (string)($db['setting']['sekolah'] ?? ''))));
            $h3 = $l3 !== '' ? $l3 : trim((string)($sts['schoolName'] ?? (string)($db['setting']['sekolah'] ?? '')));
            $h4Parts = array_values(array_filter([
                $l5 !== '' ? $l5 : trim((string)($sts['schoolAddress'] ?? '')),
                $l6 !== '' ? $l6 : trim((string)($sts['city'] ?? '')),
            ], static fn(string $v): bool => $v !== ''));
            $h4 = implode(' · ', $h4Parts);

            foreach (['cbt_kop_kartu', 'cbt_kop_absensi', 'cbt_kop_berita'] as $kopKey) {
                if (!is_array($db[$kopKey] ?? null)) {
                    $db[$kopKey] = [];
                }
                $db[$kopKey]['header_1'] = $h1;
                $db[$kopKey]['header_2'] = $h2;
                $db[$kopKey]['header_3'] = $h3;
                $db[$kopKey]['header_4'] = $h4;
            }
            $logoLeft = trim((string)($sts['logoLeft'] ?? ($loginCfg['logoUrl'] ?? ($loginCfg['websiteLogoUrl'] ?? ($db['setting']['logo_kiri'] ?? '')))));
            $logoRight = trim((string)($sts['logoRight'] ?? ($db['setting']['logo_kanan'] ?? '')));
            $db['setting']['sekolah'] = trim((string)($sts['schoolName'] ?? $h3)) ?: (string)($db['setting']['sekolah'] ?? '');
            $db['setting']['alamat'] = trim((string)($sts['schoolAddress'] ?? $l5)) ?: (string)($db['setting']['alamat'] ?? '');
            $db['setting']['kota'] = trim((string)($sts['city'] ?? ($db['setting']['kota'] ?? '')));
            $db['setting']['kepsek'] = trim((string)($sts['principalName'] ?? ($db['setting']['kepsek'] ?? '')));
            $db['setting']['nip'] = trim((string)($sts['principalNip'] ?? ($db['setting']['nip'] ?? '')));
            $db['setting']['logo_kiri'] = $logoLeft;
            $db['setting']['logo_kanan'] = $logoRight;
        }

        $nextHash = md5((string)json_encode([
            $db['master_tp'] ?? [],
            $db['master_smt'] ?? [],
            $db['master_mapel'] ?? [],
            $db['master_kelas'] ?? [],
            $db['master_guru'] ?? [],
            $db['master_siswa'] ?? [],
            $db['kelas_siswa'] ?? [],
            $db['cbt_nomor_peserta'] ?? [],
            $db['cbt_sesi_siswa'] ?? [],
            $db['cbt_kop_kartu'] ?? [],
            $db['setting'] ?? [],
        ]));

        if ($prevHash !== $nextHash) {
            cbt2SaveDb($db);
            return true;
        }
        return false;
    }

    function cbt2SyncMapelFromMain(array &$db): bool
    {
        if (class_exists('SchoolRepository')) {
            $state = SchoolRepository::getStateForMenu('ujian-cbt-2-dashboard');
            if (is_array($state)) {
                return cbt2SyncFromMainState($db, $state);
            }
        }
        return false;
    }

    function cbt2MaybeRotateToken(array &$db): bool
    {
        $tok = is_array($db['cbt_token'] ?? null) ? $db['cbt_token'] : null;
        if ($tok === null || (int)($tok['auto'] ?? 0) !== 1) {
            return false;
        }
        $intervalMinutes = (int)($tok['jarak'] ?? 0);
        if ($intervalMinutes <= 0) {
            return false;
        }
        $nowMs = (int)round(microtime(true) * 1000);
        $lastMs = (int)($tok['updated_ms'] ?? 0);
        if ($lastMs <= 0 && !empty($tok['updated'])) {
            $parsed = strtotime((string)$tok['updated']);
            $lastMs = $parsed !== false ? $parsed * 1000 : 0;
        }
        if ($lastMs > 0 && ($nowMs - $lastMs) < ($intervalMinutes * 60000)) {
            return false;
        }
        $db['cbt_token']['token'] = cbt2GenerateToken(6);
        $db['cbt_token']['updated'] = date('Y-m-d H:i:s');
        $db['cbt_token']['updated_ms'] = $nowMs;
        cbt2SaveDb($db);
        return true;
    }

    function cbt2SyncBankQuestionCounts(array &$db, int $bankId): void
    {
        $soals = array_values(array_filter(
            $db['cbt_soal'] ?? [],
            static fn($s): bool => (int)($s['bank_id'] ?? 0) === $bankId
        ));
        $c1 = count(array_filter($soals, static fn($s): bool => (int)($s['jenis'] ?? 0) === 1));
        $c2 = count(array_filter($soals, static fn($s): bool => (int)($s['jenis'] ?? 0) === 2));
        $c3 = count(array_filter($soals, static fn($s): bool => (int)($s['jenis'] ?? 0) === 3));
        $c4 = count(array_filter($soals, static fn($s): bool => (int)($s['jenis'] ?? 0) === 4));
        $c5 = count(array_filter($soals, static fn($s): bool => (int)($s['jenis'] ?? 0) === 5));

        $active = array_values(array_filter($soals, static fn($s): bool => (int)($s['tampilkan'] ?? 1) === 1));
        $a1 = count(array_filter($active, static fn($s): bool => (int)($s['jenis'] ?? 0) === 1));
        $a2 = count(array_filter($active, static fn($s): bool => (int)($s['jenis'] ?? 0) === 2));
        $a3 = count(array_filter($active, static fn($s): bool => (int)($s['jenis'] ?? 0) === 3));
        $a4 = count(array_filter($active, static fn($s): bool => (int)($s['jenis'] ?? 0) === 4));
        $a5 = count(array_filter($active, static fn($s): bool => (int)($s['jenis'] ?? 0) === 5));
        $syncTampil = static fn($cur, int $avail): int => ((int)$cur <= 0 || (int)$cur > $avail) ? $avail : (int)$cur;

        foreach ($db['cbt_bank_soal'] as &$bk) {
            if ((int)($bk['id_bank'] ?? 0) === $bankId) {
                $bk['jml_soal'] = $c1;
                $bk['jml_kompleks'] = $c2;
                $bk['jml_jodohkan'] = $c3;
                $bk['jml_isian'] = $c4;
                $bk['jml_esai'] = $c5;
                $bk['tampil_pg'] = $syncTampil($bk['tampil_pg'] ?? 0, $a1);
                $bk['tampil_kompleks'] = $syncTampil($bk['tampil_kompleks'] ?? 0, $a2);
                $bk['tampil_jodohkan'] = $syncTampil($bk['tampil_jodohkan'] ?? 0, $a3);
                $bk['tampil_isian'] = $syncTampil($bk['tampil_isian'] ?? 0, $a4);
                $bk['tampil_esai'] = $syncTampil($bk['tampil_esai'] ?? 0, $a5);
                break;
            }
        }
        unset($bk);
    }

    function cbt2TotalScore(array $nilai): float
    {
        return (float)($nilai['pg_nilai'] ?? 0)
            + (float)($nilai['kompleks_nilai'] ?? 0)
            + (float)($nilai['jodohkan_nilai'] ?? 0)
            + (float)($nilai['isian_nilai'] ?? 0)
            + (float)($nilai['essai_nilai'] ?? 0);
    }

    function cbt2RecalculateExamScore(array &$db, int $idSiswa, int $idJadwal): ?array
    {
        $jadwal = null;
        foreach (($db['cbt_jadwal'] ?? []) as $j) {
            if ((int)($j['id_jadwal'] ?? 0) === $idJadwal) {
                $jadwal = $j;
                break;
            }
        }
        if ($jadwal === null) {
            return null;
        }
        $bank = null;
        foreach (($db['cbt_bank_soal'] ?? []) as $b) {
            if ((int)($b['id_bank'] ?? 0) === (int)($jadwal['id_bank'] ?? 0)) {
                $bank = $b;
                break;
            }
        }
        if ($bank === null) {
            return null;
        }

        $allSoalMap = cbt2IndexBy($db['cbt_soal'] ?? [], 'id_soal');
        $pgBenar = 0;
        $pgTotal = 0;
        $kompleksEarned = 0.0;
        $kompleksTotal = 0;
        $jodohkanEarned = 0.0;
        $jodohkanTotal = 0;
        $isianBenar = 0;
        $isianTotal = 0;
        $essaiEarned = 0.0;
        $essaiNeedsCorrection = false;
        $hasCorrectedEssai = false;

        if (!is_array($db['cbt_soal_siswa'] ?? null)) {
            $db['cbt_soal_siswa'] = [];
        }

        foreach ($db['cbt_soal_siswa'] as &$ss) {
            if ((int)($ss['id_siswa'] ?? 0) !== $idSiswa || (int)($ss['id_jadwal'] ?? 0) !== $idJadwal) {
                continue;
            }
            $soal = $allSoalMap[(string)($ss['id_soal'] ?? '')] ?? null;
            if (!is_array($soal)) {
                continue;
            }
            $jenisSoal = (int)($ss['jenis_soal'] ?? ($soal['jenis'] ?? 1));
            if ($jenisSoal === 1) {
                $pgTotal++;
                $actual = strtoupper(trim((string)($ss['jawaban_siswa'] ?? '')));
                $expected = strtoupper(trim((string)($ss['jawaban_benar'] ?? ($soal['jawaban'] ?? ''))));
                if ($expected !== '' && $actual === $expected) {
                    $pgBenar++;
                    $ss['nilai_koreksi'] = '1';
                } else {
                    $ss['nilai_koreksi'] = '0';
                }
            } elseif ($jenisSoal === 2) {
                $kompleksTotal++;
                $expArr = json_decode((string)($soal['jawaban'] ?? '[]'), true);
                $actArr = json_decode((string)($ss['jawaban_siswa'] ?? '[]'), true);
                if (!is_array($expArr)) {
                    $expArr = [];
                }
                if (!is_array($actArr)) {
                    $actArr = [];
                }
                $expNorm = array_values(array_unique(array_filter(array_map(static fn($x): string => strtoupper(trim((string)$x)), $expArr))));
                $actNorm = array_values(array_unique(array_filter(array_map(static fn($x): string => strtoupper(trim((string)$x)), $actArr))));
                if (count($expNorm) > 0) {
                    $matches = count(array_intersect($actNorm, $expNorm));
                    $wrong = count(array_diff($actNorm, $expNorm));
                    $ratio = max(0.0, ($matches - $wrong * 0.5) / count($expNorm));
                    $kompleksEarned += $ratio;
                    $ss['nilai_koreksi'] = number_format($ratio, 2, '.', '');
                } else {
                    $ss['nilai_koreksi'] = '0';
                }
            } elseif ($jenisSoal === 3) {
                $jodohkanTotal++;
                $parsed = json_decode((string)($soal['jawaban'] ?? '{}'), true);
                $actualMap = json_decode((string)($ss['jawaban_siswa'] ?? '{}'), true);
                $expectedMap = (is_array($parsed) && is_array($parsed['jawaban'] ?? null)) ? $parsed['jawaban'] : [];
                if (!is_array($actualMap)) {
                    $actualMap = [];
                }
                $keys = array_keys($expectedMap);
                if (count($keys) > 0) {
                    $pairMatches = 0;
                    foreach ($keys as $k) {
                        $expList = is_array($expectedMap[$k] ?? null) ? array_map('strval', $expectedMap[$k]) : [];
                        $actList = is_array($actualMap[$k] ?? null) ? array_map('strval', $actualMap[$k]) : [];
                        sort($expList);
                        sort($actList);
                        $expStr = implode(',', $expList);
                        $actStr = implode(',', $actList);
                        if ($expStr !== '' && $expStr === $actStr) {
                            $pairMatches++;
                        }
                    }
                    $ratio = $pairMatches / count($keys);
                    $jodohkanEarned += $ratio;
                    $ss['nilai_koreksi'] = number_format($ratio, 2, '.', '');
                } else {
                    $ss['nilai_koreksi'] = '0';
                }
            } elseif ($jenisSoal === 4) {
                $isianTotal++;
                $exp = strtolower(trim((string)($soal['jawaban'] ?? '')));
                $act = strtolower(trim((string)($ss['jawaban_siswa'] ?? '')));
                if ($exp !== '' && $exp === $act) {
                    $isianBenar++;
                    $ss['nilai_koreksi'] = '1';
                } else {
                    $ss['nilai_koreksi'] = '0';
                }
            } elseif ($jenisSoal === 5) {
                if ((int)($ss['nilai_otomatis'] ?? 0) === 1) {
                    $essaiEarned += (float)($ss['nilai_koreksi'] ?? 0);
                    $hasCorrectedEssai = true;
                } else {
                    $essaiNeedsCorrection = true;
                }
            }
        }
        unset($ss);

        $pgNilai = $pgTotal > 0 ? ($pgBenar / $pgTotal) * (float)($bank['bobot_pg'] ?? 0) : 0.0;
        $kompleksNilai = $kompleksTotal > 0 ? ($kompleksEarned / $kompleksTotal) * (float)($bank['bobot_kompleks'] ?? 0) : 0.0;
        $jodohkanNilai = $jodohkanTotal > 0 ? ($jodohkanEarned / $jodohkanTotal) * (float)($bank['bobot_jodohkan'] ?? 0) : 0.0;
        $isianNilai = $isianTotal > 0 ? ($isianBenar / $isianTotal) * (float)($bank['bobot_isian'] ?? 0) : 0.0;

        if (!is_array($db['cbt_nilai'] ?? null)) {
            $db['cbt_nilai'] = [];
        }
        $existingIdx = -1;
        foreach ($db['cbt_nilai'] as $i => $n) {
            if ((int)($n['id_siswa'] ?? 0) === $idSiswa && (int)($n['id_jadwal'] ?? 0) === $idJadwal) {
                $existingIdx = (int)$i;
                break;
            }
        }

        $nowStr = date('Y-m-d H:i:s');
        if ($existingIdx < 0) {
            $newRow = [
                'id_nilai' => cbt2NextId($db['cbt_nilai'], 'id_nilai'),
                'pg_benar' => $pgBenar,
                'pg_nilai' => number_format($pgNilai, 2, '.', ''),
                'essai_nilai' => number_format($essaiEarned, 2, '.', ''),
                'id_siswa' => $idSiswa,
                'id_jadwal' => $idJadwal,
                'kompleks_nilai' => number_format($kompleksNilai, 2, '.', ''),
                'jodohkan_nilai' => number_format($jodohkanNilai, 2, '.', ''),
                'isian_nilai' => number_format($isianNilai, 2, '.', ''),
                'dikoreksi' => $essaiNeedsCorrection ? 0 : 1,
                'time_create' => $nowStr,
            ];
            $db['cbt_nilai'][] = $newRow;
            return $newRow;
        }

        $db['cbt_nilai'][$existingIdx]['pg_benar'] = $pgBenar;
        $db['cbt_nilai'][$existingIdx]['pg_nilai'] = number_format($pgNilai, 2, '.', '');
        $db['cbt_nilai'][$existingIdx]['kompleks_nilai'] = number_format($kompleksNilai, 2, '.', '');
        $db['cbt_nilai'][$existingIdx]['jodohkan_nilai'] = number_format($jodohkanNilai, 2, '.', '');
        $db['cbt_nilai'][$existingIdx]['isian_nilai'] = number_format($isianNilai, 2, '.', '');
        if ($hasCorrectedEssai) {
            $db['cbt_nilai'][$existingIdx]['essai_nilai'] = number_format($essaiEarned, 2, '.', '');
            $db['cbt_nilai'][$existingIdx]['dikoreksi'] = $essaiNeedsCorrection ? 0 : 1;
        }
        $db['cbt_nilai'][$existingIdx]['time_create'] = $nowStr;
        return $db['cbt_nilai'][$existingIdx];
    }

    function cbt2ClientIp(): string
    {
        return trim((string)($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1')) ?: '127.0.0.1';
    }

    function cbt2AutoFinishDurasi(array &$db, array &$dur, string $reason): array
    {
        $nowStr = date('Y-m-d H:i:s');
        $dur['status'] = 2;
        $dur['selesai'] = $nowStr;
        $dur['auto_finish_reason'] = $reason;
        $dur['exam_session_id'] = '';
        $dur['hidden_since_ms'] = null;
        $nilai = cbt2RecalculateExamScore($db, (int)($dur['id_siswa'] ?? 0), (int)($dur['id_jadwal'] ?? 0));
        if (!is_array($db['log_ujian'] ?? null)) {
            $db['log_ujian'] = [];
        }
        array_unshift($db['log_ujian'], [
            'id_log' => cbt2NextId($db['log_ujian'], 'id_log'),
            'log_time' => $nowStr,
            'id_siswa' => (int)($dur['id_siswa'] ?? 0),
            'id_jadwal' => (int)($dur['id_jadwal'] ?? 0),
            'log_type' => 2,
            'log_desc' => 'Ujian selesai otomatis: ' . $reason,
            'address' => cbt2ClientIp(),
            'agent' => 'Browser',
            'device' => 'Web',
            'reset' => 0,
            'finish_time' => $nowStr,
        ]);
        return ['durasi' => $dur, 'nilai' => $nilai, 'reason' => $reason];
    }

    function cbt2EnforceExamGuards(array &$db, int $idSiswa, string $tabId, int $targetJadwalId = 0): ?array
    {
        $triggered = null;
        if (!is_array($db['cbt_durasi_siswa'] ?? null)) {
            return null;
        }
        foreach ($db['cbt_durasi_siswa'] as &$d) {
            if ((int)($d['id_siswa'] ?? 0) !== $idSiswa || (int)($d['status'] ?? 0) !== 1 || (int)($d['reset'] ?? 0) !== 0) {
                continue;
            }
            $existingTab = trim((string)($d['exam_session_id'] ?? ''));
            if ($existingTab !== '' && $tabId !== '' && $existingTab !== $tabId) {
                $reason = 'Terdeteksi berpindah ke browser atau tab baru saat ujian berlangsung. Ujian dianggap selesai.';
                cbt2AutoFinishDurasi($db, $d, $reason);
                if ($targetJadwalId === 0 || (int)($d['id_jadwal'] ?? 0) === $targetJadwalId) {
                    $triggered = ['durasi' => $d, 'reason' => $reason];
                }
            }
        }
        unset($d);
        return $triggered;
    }

    function cbt2SaveDb(array $db): bool
    {
        $mysqlOk = true;
        if (class_exists('Database') && !Database::isJsonMode()) {
            try {
                if (!function_exists('sksdWriteCbt2ToMysql') && is_file(__DIR__ . '/../../includes/trash_backup.php')) {
                    require_once __DIR__ . '/../../includes/trash_backup.php';
                }
                if (function_exists('sksdWriteCbt2ToMysql')) {
                    $pdo = Database::getConnection();
                    sksdWriteCbt2ToMysql($pdo, $db);
                }
            } catch (Throwable $e) {
                $mysqlOk = false;
            }
        }
        $path = cbt2StorePath();
        $dir = dirname($path);
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        $json = json_encode($db, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($json === false) {
            return $mysqlOk;
        }
        $pid = function_exists('getmypid') ? (string)@getmypid() : (string)mt_rand(1000, 9999);
        $tmp = $path . '.tmp.' . $pid;
        if (@file_put_contents($tmp, $json, LOCK_EX) === false) {
            return $mysqlOk;
        }
        $jsonOk = @rename($tmp, $path);
        return $mysqlOk || $jsonOk;
    }

    function cbt2ActiveTp(array $db): array
    {
        foreach (($db['master_tp'] ?? []) as $tp) {
            if ((int)($tp['active'] ?? 0) === 1) {
                return $tp;
            }
        }
        return ['id_tp' => 3, 'tahun' => date('Y') . '/' . ((int)date('Y') + 1), 'active' => 1];
    }

    function cbt2ActiveSmt(array $db): array
    {
        foreach (($db['master_smt'] ?? []) as $smt) {
            if ((int)($smt['active'] ?? 0) === 1) {
                return $smt;
            }
        }
        return ['id_smt' => 1, 'nama_smt' => 'Ganjil', 'smt' => 'Ganjil', 'active' => 1];
    }

    function cbt2IndexBy(array $rows, string $idKey): array
    {
        $map = [];
        foreach ($rows as $row) {
            if (is_array($row) && isset($row[$idKey])) {
                $map[(string)$row[$idKey]] = $row;
            }
        }
        return $map;
    }

    function cbt2NextId(array $rows, string $idKey): int
    {
        $max = 0;
        foreach ($rows as $row) {
            $id = (int)($row[$idKey] ?? 0);
            if ($id > $max) {
                $max = $id;
            }
        }
        return $max + 1;
    }

    function cbt2ResolveStudentRecord(array $db, array $user): ?array
    {
        $studentId = trim((string)($user['studentId'] ?? ''));
        $username = strtolower(trim((string)($user['username'] ?? '')));
        foreach (($db['master_siswa'] ?? []) as $s) {
            if ($studentId !== '' && (string)($s['uid'] ?? '') === 'uid-main-' . $studentId) {
                return $s;
            }
            if ($username !== '' && strtolower((string)($s['username'] ?? '')) === $username) {
                return $s;
            }
            if ($username !== '' && strtolower((string)($s['nis'] ?? '')) === $username) {
                return $s;
            }
        }
        return null;
    }

    function cbt2ResolveStudentClassId(array $db, ?array $siswa, array $user): string
    {
        if ($siswa !== null) {
            $idSiswa = (string)($siswa['id_siswa'] ?? '');
            foreach (($db['kelas_siswa'] ?? []) as $ks) {
                if ((string)($ks['id_siswa'] ?? '') === $idSiswa && !empty($ks['id_kelas'])) {
                    return (string)$ks['id_kelas'];
                }
            }
        }
        return trim((string)($user['classId'] ?? ''));
    }

    /**
     * Kembalikan peta [id_kelas => true] milik siswa secara ketat (fail-closed jika tidak ditemukan).
     * @return array<int, bool>
     */
    function cbt2ResolveStudentClassIdSet(array $db, ?array $siswa, array $user): array
    {
        $result = [];
        $idSiswa = $siswa !== null ? (int)($siswa['id_siswa'] ?? 0) : 0;
        if ($idSiswa <= 0) {
            return $result;
        }
        $activeTp = cbt2ActiveTp($db);
        $activeSmt = cbt2ActiveSmt($db);
        $tpId = (int)($activeTp['id_tp'] ?? 0);
        $smtId = (int)($activeSmt['id_smt'] ?? 0);

        foreach (($db['kelas_siswa'] ?? []) as $ks) {
            if (
                (int)($ks['id_siswa'] ?? 0) === $idSiswa
                && (int)($ks['id_kelas'] ?? 0) > 0
                && ($tpId === 0 || (int)($ks['id_tp'] ?? 0) === $tpId)
                && ($smtId === 0 || (int)($ks['id_smt'] ?? 0) === $smtId)
            ) {
                $result[(int)$ks['id_kelas']] = true;
            }
        }
        if (count($result) === 0) {
            foreach (($db['kelas_siswa'] ?? []) as $ks) {
                if ((int)($ks['id_siswa'] ?? 0) === $idSiswa && (int)($ks['id_kelas'] ?? 0) > 0) {
                    $result[(int)$ks['id_kelas']] = true;
                }
            }
        }
        if (count($result) === 0) {
            foreach (($db['master_kelas'] ?? []) as $mk) {
                $kid = (int)($mk['id_kelas'] ?? 0);
                if ($kid <= 0 || !is_array($mk['jumlah_siswa'] ?? null)) {
                    continue;
                }
                foreach ($mk['jumlah_siswa'] as $sid) {
                    if ((int)$sid === $idSiswa) {
                        $result[$kid] = true;
                        break;
                    }
                }
            }
        }
        if (count($result) === 0) {
            $fallback = trim((string)($user['classId'] ?? ''));
            if ($fallback !== '' && ctype_digit($fallback)) {
                $kid = (int)$fallback;
                foreach (($db['master_kelas'] ?? []) as $mk) {
                    if ((int)($mk['id_kelas'] ?? 0) === $kid) {
                        $result[$kid] = true;
                        break;
                    }
                }
            }
        }
        return $result;
    }

    /**
     * Filter Catatan Guru/Wali secara ketat khusus untuk kelas siswa yang login.
     * Kelas lain tidak akan pernah dapat membaca catatan kelas berbeda.
     */
    function cbt2FilterCatatanForStudent(array $db, array $rows, ?array $siswa, array $user): array
    {
        $idSiswa = $siswa !== null ? (int)($siswa['id_siswa'] ?? 0) : 0;
        if ($idSiswa <= 0) {
            return [];
        }
        $kelasSet = cbt2ResolveStudentClassIdSet($db, $siswa, $user);
        if (count($kelasSet) === 0) {
            return [];
        }
        return array_values(array_filter(
            $rows,
            static function (array $c) use ($idSiswa, $kelasSet): bool {
                $noteKelasId = (int)($c['id_kelas'] ?? 0);
                $noteSiswaId = (int)($c['id_siswa'] ?? 0);
                $noteType = (int)($c['type'] ?? 0);
                if ($noteKelasId <= 0 || !isset($kelasSet[$noteKelasId])) {
                    return false;
                }
                if ($noteSiswaId > 0) {
                    return $noteSiswaId === $idSiswa;
                }
                return $noteType === 1 || $noteSiswaId === 0;
            }
        ));
    }

    function cbt2GenerateToken(int $len = 6): string
    {
        $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $max = strlen($chars) - 1;
        $out = '';
        for ($i = 0; $i < $len; $i++) {
            $out .= $chars[random_int(0, $max)];
        }
        return $out;
    }

    function cbt2JenisSoalLabel(int $jenis): string
    {
        $labels = [
            1 => 'Pilihan Ganda',
            2 => 'PG Kompleks',
            3 => 'Menjodohkan',
            4 => 'Isian Singkat',
            5 => 'Uraian / Esai',
        ];
        return $labels[$jenis] ?? 'Pilihan Ganda';
    }

    function cbt2IsJadwalBerlangsung(array $j, string $today = ''): bool
    {
        if ((int)($j['status'] ?? 0) !== 1) {
            return false;
        }
        if ($today === '') {
            $today = date('Y-m-d');
        }
        $mulai = substr((string)($j['tgl_mulai'] ?? ''), 0, 10);
        $selesai = substr((string)($j['tgl_selesai'] ?? ''), 0, 10);
        if ($mulai !== '' && $today < $mulai) {
            return false;
        }
        if ($selesai !== '' && $today > $selesai) {
            return false;
        }
        return true;
    }

    function cbt2ExtractBankKelasIds(array $bank): array
    {
        $raw = $bank['bank_kelas'] ?? [];
        if (is_string($raw)) {
            $decoded = json_decode($raw, true);
            $raw = is_array($decoded) ? $decoded : [];
        }
        $ids = [];
        if (is_array($raw)) {
            foreach ($raw as $item) {
                if (is_array($item) && isset($item['kelas_id'])) {
                    $ids[] = (string)$item['kelas_id'];
                } elseif (is_scalar($item)) {
                    $ids[] = (string)$item;
                }
            }
        }
        return array_values(array_unique(array_filter($ids, static fn(string $v): bool => $v !== '')));
    }

    function cbt2FormatKelasNames(array $kelasIds, array $kelasMap): string
    {
        if (count($kelasIds) === 0) {
            return 'Semua Kelas';
        }
        $names = [];
        foreach ($kelasIds as $kid) {
            $names[] = (string)($kelasMap[$kid]['nama_kelas'] ?? ('Kelas ' . $kid));
        }
        return implode(', ', $names);
    }

    function cbt2FormatDateId(?string $value): string
    {
        $raw = trim((string)($value ?? ''));
        if ($raw === '') {
            return '-';
        }
        $ts = strtotime($raw);
        if ($ts === false) {
            return $raw;
        }
        $bulan = [
            1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun',
            7 => 'Jul', 8 => 'Agu', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
        ];
        $m = (int)date('n', $ts);
        return date('d', $ts) . ' ' . ($bulan[$m] ?? date('M', $ts)) . ' ' . date('Y', $ts);
    }

    function cbt2RenderHero(string $title, string $subtitle, string $badge, string $gradientClass = 'from-teal-700 via-emerald-700 to-cyan-600', string $rightHtml = '', string $icon = ''): string
    {
        $iconHtml = $icon !== ''
            ? '<div class="w-10 h-10 rounded-xl bg-white/15 border border-white/25 backdrop-blur-xs flex items-center justify-center shrink-0 shadow-xs">'
                . '<i data-lucide="' . e($icon) . '" class="w-5 h-5 text-white"></i>'
                . '</div>'
            : '';
        return '<section class="relative overflow-hidden rounded-xl bg-gradient-to-br ' . e($gradientClass) . ' cbt2-animated-gradient text-white px-4 py-3.5 shadow-sm cbt2-fade-up">'
            . '<span aria-hidden="true" class="pointer-events-none absolute -top-12 -right-10 w-40 h-40 rounded-full bg-white/15 blur-2xl cbt2-float-orb"></span>'
            . '<span aria-hidden="true" class="pointer-events-none absolute -bottom-14 left-1/3 w-36 h-36 rounded-full bg-cyan-200/20 blur-2xl cbt2-float-orb-reverse"></span>'
            . '<div aria-hidden="true" class="pointer-events-none absolute inset-y-0 w-1/3 bg-gradient-to-r from-transparent via-white/15 to-transparent cbt2-shimmer-sweep"></div>'
            . '<div class="relative flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">'
            . '<div class="flex items-start sm:items-center gap-3 min-w-0">'
            . $iconHtml
            . '<div class="min-w-0 space-y-0.5">'
            . ($badge !== '' ? '<div class="text-[11px] font-medium text-white/85">' . e($badge) . '</div>' : '')
            . '<h2 class="font-display text-lg sm:text-xl font-bold tracking-tight leading-snug">' . e($title) . '</h2>'
            . '<p class="text-xs text-white/85 max-w-2xl leading-snug">' . e($subtitle) . '</p>'
            . '</div>'
            . '</div>'
            . ($rightHtml !== '' ? '<div class="shrink-0">' . $rightHtml . '</div>' : '')
            . '</div></section>';
    }

    function cbt2RenderFlash(?string $msg, string $type = 'success'): string
    {
        if (!$msg) {
            return '';
        }
        $cls = $type === 'error'
            ? 'bg-rose-50 border-rose-200 text-rose-800'
            : 'bg-emerald-50 border-emerald-200 text-emerald-800';
        return '<div class="border ' . $cls . ' rounded-xl px-4 py-2.5 text-xs font-medium flex items-center gap-2 cbt2-fade-up">'
            . '<i data-lucide="' . ($type === 'error' ? 'alert-circle' : 'check-circle-2') . '" class="w-4 h-4 shrink-0"></i>'
            . '<span>' . e($msg) . '</span></div>';
    }

    function cbt2MenuFiles(): array
    {
        return [
            'dashboard'         => 'dashboard.php',
            'pengumuman'        => 'pengumuman.php',
            'siswa-cbt'         => 'siswa_cbt.php',
            'siswa-materi'      => 'siswa_materi.php',
            'siswa-tugas'       => 'siswa_tugas.php',
            'siswa-nilai'       => 'siswa_nilai.php',
            'siswa-absensi'     => 'siswa_absensi.php',
            'siswa-catatan'     => 'siswa_catatan.php',
            'kelasmateri'       => 'kelasmateri.php',
            'kelastugas'        => 'kelastugas.php',
            'kelasmaterijadwal' => 'kelasmaterijadwal.php',
            'cbtjenis'          => 'cbtjenis.php',
            'cbtsesi'           => 'cbtsesi.php',
            'cbtruang'          => 'cbtruang.php',
            'cbtsesisiswa'      => 'cbtsesisiswa.php',
            'cbtnomorpeserta'   => 'cbtnomorpeserta.php',
            'cbtbanksoal'       => 'cbtbanksoal.php',
            'cbtjadwal'         => 'cbtjadwal.php',
            'cbtpengawas'       => 'cbtpengawas.php',
            'cbttoken'          => 'cbttoken.php',
            'kelasstatus'       => 'kelasstatus.php',
            'kelasnilai'        => 'kelasnilai.php',
            'cbtcetak'          => 'cbtcetak.php',
            'cbtstatus'         => 'cbtstatus.php',
            'cbtnilai'          => 'cbtnilai.php',
            'cbtanalisis'       => 'cbtanalisis.php',
            'cbtrekap'          => 'cbtrekap.php',
        ];
    }

    function cbt2MenuMeta(): array
    {
        return [
            'dashboard'         => ['title' => 'Dashboard CBT 2', 'group' => 'Utama', 'desc' => 'Ringkasan pelaksanaan ujian dan jadwal CBT 2 yang sedang berlangsung.'],
            'pengumuman'        => ['title' => 'Pengumuman', 'group' => 'Utama', 'desc' => 'Kelola informasi pengumuman dan running text portal ujian.'],
            'siswa-cbt'         => ['title' => 'Ujian CBT Siswa', 'group' => 'Portal Siswa', 'desc' => 'Konfirmasi tes dan mulai ujian CBT 2 dengan proteksi anti-kecurangan.'],
            'siswa-materi'      => ['title' => 'Materi Belajar', 'group' => 'Portal Siswa', 'desc' => 'Daftar materi pembelajaran yang tersedia untuk kelas Anda.'],
            'siswa-tugas'       => ['title' => 'Tugas Siswa', 'group' => 'Portal Siswa', 'desc' => 'Daftar tugas dan status pengumpulan tugas Anda.'],
            'siswa-nilai'       => ['title' => 'Nilai & Hasil', 'group' => 'Portal Siswa', 'desc' => 'Riwayat nilai ujian CBT 2 dan evaluasi hasil belajar.'],
            'siswa-absensi'     => ['title' => 'Kehadiran', 'group' => 'Portal Siswa', 'desc' => 'Rekap kehadiran peserta didik dari sistem sekolah.'],
            'siswa-catatan'     => ['title' => 'Catatan Guru & Wali', 'group' => 'Portal Siswa', 'desc' => 'Catatan khusus kelas Anda dari guru mata pelajaran dan wali kelas.'],
            'kelasmateri'       => ['title' => 'Materi E-Learning', 'group' => 'Data E-Learning', 'desc' => 'Kelola dan pantau materi pembelajaran daring untuk siswa.'],
            'kelastugas'        => ['title' => 'Tugas E-Learning', 'group' => 'Data E-Learning', 'desc' => 'Kelola penugasan siswa dan batas waktu pengumpulan.'],
            'kelasmaterijadwal' => ['title' => 'Jadwal Materi/Tugas', 'group' => 'Data E-Learning', 'desc' => 'Penjadwalan distribusi materi dan tugas ke kelas tujuan.'],
            'cbtjenis'          => ['title' => 'Jenis Ujian', 'group' => 'Data Ujian', 'desc' => 'Master jenis penilaian seperti PTS, PAS, PAT, dan Ujian Sekolah.'],
            'cbtsesi'           => ['title' => 'Sesi Ujian', 'group' => 'Data Ujian', 'desc' => 'Pengaturan jam mulai dan akhir setiap sesi pelaksanaan ujian.'],
            'cbtruang'          => ['title' => 'Ruang Ujian', 'group' => 'Data Ujian', 'desc' => 'Daftar ruang laboratorium atau kelas yang digunakan untuk ujian.'],
            'cbtsesisiswa'      => ['title' => 'Atur Ruang/Sesi', 'group' => 'Data Ujian', 'desc' => 'Penempatan ruang dan sesi untuk masing-masing peserta ujian.'],
            'cbtnomorpeserta'   => ['title' => 'Nomor Peserta', 'group' => 'Data Ujian', 'desc' => 'Daftar dan generator nomor peserta ujian CBT 2 per tingkat/kelas.'],
            'cbtbanksoal'       => ['title' => 'Bank Soal', 'group' => 'Data Ujian', 'desc' => 'Kelola bank soal dengan dukungan 5 tipe soal AKM.'],
            'cbtjadwal'         => ['title' => 'Jadwal & Alokasi', 'group' => 'Data Ujian', 'desc' => 'Atur jadwal ujian CBT 2 yang otomatis tersinkron ke akun siswa.'],
            'cbtpengawas'       => ['title' => 'Atur Pengawas', 'group' => 'Data Ujian', 'desc' => 'Penugasan guru pengawas pada setiap ruang dan sesi ujian.'],
            'cbttoken'          => ['title' => 'Token Ujian', 'group' => 'Data Ujian', 'desc' => 'Generate dan kelola token aktif untuk pengawas ujian.'],
            'kelasstatus'       => ['title' => 'Nilai Harian', 'group' => 'Hasil E-Learning', 'desc' => 'Monitoring pengerjaan dan nilai harian materi/tugas siswa.'],
            'kelasnilai'        => ['title' => 'Rekap Nilai', 'group' => 'Hasil E-Learning', 'desc' => 'Rekapitulasi nilai e-learning seluruh kelas.'],
            'cbtcetak'          => ['title' => 'Cetak & Kop', 'group' => 'Pelaksanaan Ujian', 'desc' => 'Format kartu peserta, daftar hadir, berita acara, dan kop dokumen.'],
            'cbtstatus'         => ['title' => 'Status Siswa', 'group' => 'Pelaksanaan Ujian', 'desc' => 'Pantau status pengerjaan peserta secara langsung dan reset sesi.'],
            'cbtnilai'          => ['title' => 'Hasil & Koreksi', 'group' => 'Pelaksanaan Ujian', 'desc' => 'Daftar hasil ujian peserta dan koreksi skor jawaban esai.'],
            'cbtanalisis'       => ['title' => 'Analisis Soal', 'group' => 'Pelaksanaan Ujian', 'desc' => 'Analisis tingkat kesukaran dan distribusi jawaban butir soal.'],
            'cbtrekap'          => ['title' => 'Rekap Nilai Ujian', 'group' => 'Pelaksanaan Ujian', 'desc' => 'Rekapitulasi dan arsip nilai akhir pelaksanaan ujian CBT 2.'],
        ];
    }

    function cbt2ParseLevelKey(string $raw): string
    {
        $s = strtoupper(trim($raw));
        if ($s === '') {
            return '';
        }
        if (preg_match('/^(XII|12)\b/', $s) || preg_match('/\b12\b/', $s)) {
            return '12';
        }
        if (preg_match('/^(XI|11)\b/', $s) || preg_match('/\b11\b/', $s)) {
            return '11';
        }
        if (preg_match('/^(X|10)\b/', $s) || preg_match('/\b10\b/', $s)) {
            return '10';
        }
        if (preg_match('/^(IX|9)\b/', $s) || preg_match('/\b9\b/', $s)) {
            return '9';
        }
        if (preg_match('/^(VIII|8)\b/', $s) || preg_match('/\b8\b/', $s)) {
            return '8';
        }
        if (preg_match('/^(VII|7)\b/', $s) || preg_match('/\b7\b/', $s)) {
            return '7';
        }
        return trim((string)preg_replace('/^TINGKAT\s*/i', '', $s));
    }

    function cbt2BuildLevelKelasFilter(array $db, array $activeTp, bool $allowAllKelas = false): array
    {
        $masterKelas = array_values($db['master_kelas'] ?? []);
        $rawLevels = [];
        if (count($masterKelas) > 0) {
            foreach ($masterKelas as $k) {
                $lvl = cbt2ParseLevelKey((string)($k['level_id'] ?? ($k['nama_kelas'] ?? '')));
                if ($lvl !== '') {
                    $rawLevels[$lvl] = $lvl;
                }
            }
        } else {
            foreach (($db['level_kelas'] ?? []) as $l) {
                $lvl = cbt2ParseLevelKey((string)($l['level'] ?? ''));
                if ($lvl !== '') {
                    $rawLevels[$lvl] = $lvl;
                }
            }
        }
        $levels = array_values($rawLevels);
        usort($levels, static function (string $a, string $b): int {
            if (is_numeric($a) && is_numeric($b)) {
                return (int)$a <=> (int)$b;
            }
            return strcmp($a, $b);
        });

        $reqLevel = trim((string)($_GET['tingkat'] ?? ''));
        $selectedLevel = in_array($reqLevel, $levels, true) ? $reqLevel : ($levels[0] ?? '');

        $kelasOptions = array_values(array_filter($masterKelas, static function (array $k) use ($selectedLevel): bool {
            return cbt2ParseLevelKey((string)($k['level_id'] ?? ($k['nama_kelas'] ?? ''))) === $selectedLevel;
        }));
        usort($kelasOptions, static function (array $a, array $b): int {
            return strnatcasecmp((string)($a['nama_kelas'] ?? ''), (string)($b['nama_kelas'] ?? ''));
        });

        $reqKelasId = (string)($_GET['kelas'] ?? '');
        $selectedKelas = null;
        $isAllKelas = $allowAllKelas && ($reqKelasId === '' || $reqKelasId === 'ALL');
        if (!$isAllKelas) {
            foreach ($kelasOptions as $k) {
                if ((string)($k['id_kelas'] ?? '') === $reqKelasId) {
                    $selectedKelas = $k;
                    break;
                }
            }
            if ($selectedKelas === null && count($kelasOptions) > 0) {
                $selectedKelas = $kelasOptions[0];
            }
        }
        $selectedKelasId = $isAllKelas
            ? 'ALL'
            : ($selectedKelas !== null ? (string)($selectedKelas['id_kelas'] ?? '') : '');

        $activeTpId = (string)($activeTp['id_tp'] ?? '');
        $studentSet = [];
        if ($isAllKelas) {
            foreach ($kelasOptions as $kObj) {
                $kid = (string)($kObj['id_kelas'] ?? '');
                if ($kid === '') continue;
                $tpMatches = [];
                $anyMatches = [];
                foreach (($db['kelas_siswa'] ?? []) as $ks) {
                    if ((string)($ks['id_kelas'] ?? '') === $kid && isset($ks['id_siswa'])) {
                        $sid = (string)$ks['id_siswa'];
                        $anyMatches[$sid] = true;
                        if ($activeTpId !== '' && (string)($ks['id_tp'] ?? '') === $activeTpId) {
                            $tpMatches[$sid] = true;
                        }
                    }
                }
                $kStudents = count($tpMatches) > 0 ? $tpMatches : $anyMatches;
                if (count($kStudents) === 0 && is_array($kObj['jumlah_siswa'] ?? null)) {
                    foreach ($kObj['jumlah_siswa'] as $sid) {
                        $kStudents[(string)$sid] = true;
                    }
                }
                foreach ($kStudents as $sid => $_) {
                    $studentSet[(string)$sid] = true;
                }
            }
        } elseif ($selectedKelasId !== '') {
            $tpMatches = [];
            $anyMatches = [];
            foreach (($db['kelas_siswa'] ?? []) as $ks) {
                if ((string)($ks['id_kelas'] ?? '') === $selectedKelasId && isset($ks['id_siswa'])) {
                    $sid = (string)$ks['id_siswa'];
                    $anyMatches[$sid] = true;
                    if ($activeTpId !== '' && (string)($ks['id_tp'] ?? '') === $activeTpId) {
                        $tpMatches[$sid] = true;
                    }
                }
            }
            $studentSet = count($tpMatches) > 0 ? $tpMatches : $anyMatches;
            if (count($studentSet) === 0 && is_array($selectedKelas['jumlah_siswa'] ?? null)) {
                foreach ($selectedKelas['jumlah_siswa'] as $sid) {
                    $studentSet[(string)$sid] = true;
                }
            }
        }

        return [
            'levels' => $levels,
            'selectedLevel' => $selectedLevel,
            'kelasOptions' => $kelasOptions,
            'selectedKelas' => $selectedKelas,
            'selectedKelasId' => $selectedKelasId,
            'selectedKelasName' => $isAllKelas
                ? 'Semua Kelas'
                : ($selectedKelas !== null ? (string)($selectedKelas['nama_kelas'] ?? '-') : '-'),
            'studentSet' => $studentSet,
        ];
    }

    function cbt2RenderLevelKelasFilterBar(array $filter, string $menuKey, string $extraControlsHtml = '', bool $allowAllKelas = false): string
    {
        $levels = $filter['levels'] ?? [];
        $selectedLevel = (string)($filter['selectedLevel'] ?? '');
        $kelasOptions = $filter['kelasOptions'] ?? [];
        $selectedKelasId = (string)($filter['selectedKelasId'] ?? '');

        $html = '<form method="get" class="flex flex-wrap items-center gap-2">'
            . '<input type="hidden" name="menu" value="' . e($menuKey) . '">';
        if (count($levels) > 0) {
            $html .= '<div class="flex items-center gap-1.5">'
                . '<label class="text-[11px] font-semibold text-slate-500 whitespace-nowrap">Tingkat</label>'
                . '<select name="tingkat" onchange="if(this.form.kelas){if(this.form.kelas.value!==\'ALL\'){this.form.kelas.value=\'\';}}this.form.submit()" class="px-2.5 py-1.5 text-xs font-semibold bg-slate-50 border border-slate-300 rounded-lg text-slate-800">';
            foreach ($levels as $lvl) {
                $sel = $lvl === $selectedLevel ? ' selected' : '';
                $html .= '<option value="' . e($lvl) . '"' . $sel . '>Tingkat ' . e($lvl) . '</option>';
            }
            $html .= '</select></div>';
        }
        if (count($kelasOptions) > 0) {
            $html .= '<div class="flex items-center gap-1.5">'
                . '<label class="text-[11px] font-semibold text-slate-500 whitespace-nowrap">Kelas</label>'
                . '<select name="kelas" onchange="this.form.submit()" class="px-2.5 py-1.5 text-xs font-semibold bg-slate-50 border border-slate-300 rounded-lg text-slate-800">';
            if ($allowAllKelas) {
                $allSel = $selectedKelasId === 'ALL' ? ' selected' : '';
                $html .= '<option value="ALL"' . $allSel . '>Semua Kelas</option>';
            }
            foreach ($kelasOptions as $k) {
                $kid = (string)($k['id_kelas'] ?? '');
                $sel = $kid === $selectedKelasId ? ' selected' : '';
                $html .= '<option value="' . e($kid) . '"' . $sel . '>' . e((string)($k['nama_kelas'] ?? ('Kelas ' . $kid))) . '</option>';
            }
            $html .= '</select></div>';
        }
        $html .= $extraControlsHtml . '</form>';
        return $html;
    }

    function cbt2RenderEmptyState(string $title, string $subtitle, string $icon = 'inbox'): string
    {
        return '<div class="rounded-xl border border-dashed border-slate-300 bg-gradient-to-br from-slate-50 to-white p-4 sm:p-5 text-center space-y-1.5">'
            . '<div class="w-9 h-9 rounded-lg bg-white border border-slate-200 text-slate-400 mx-auto flex items-center justify-center shadow-xs">'
            . '<i data-lucide="' . e($icon) . '" class="w-4.5 h-4.5"></i>'
            . '</div>'
            . '<div class="text-xs sm:text-sm font-semibold text-slate-700">' . e($title) . '</div>'
            . '<p class="text-xs text-slate-500 max-w-md mx-auto">' . e($subtitle) . '</p>'
            . '</div>';
    }

    function cbt2ArchiveDeleted(
        string $categoryLabel,
        string $title,
        string $detail,
        array $tables,
        string $deletedBy = 'admin'
    ): void {
        $cleanTables = [];
        $total = 0;
        foreach ($tables as $tblKey => $rows) {
            if (is_array($rows) && count($rows) > 0) {
                $cleanTables[$tblKey] = array_values($rows);
                $total += count($rows);
            }
        }
        if ($total === 0) {
            return;
        }
        if (!function_exists('sksdArchiveDeletedItem')) {
            $tbPath = __DIR__ . '/../../includes/trash_backup.php';
            if (is_file($tbPath)) {
                require_once $tbPath;
            }
        }
        if (!function_exists('sksdArchiveDeletedItem')) {
            return;
        }
        $actor = trim($deletedBy) !== '' ? trim($deletedBy) : 'admin';
        sksdArchiveDeletedItem(
            'cbt2_archive',
            $categoryLabel,
            $title,
            $detail,
            $total,
            $actor,
            ['tables' => $cleanTables]
        );
    }
}
