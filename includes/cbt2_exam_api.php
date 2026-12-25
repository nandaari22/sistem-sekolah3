<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/views/cbt2/shared_helpers.php';

function cbt2ApiResolveSiswaId(array $db, array $user, int $requestedId = 0): int
{
    $role = (string)($user['role'] ?? '');
    if ($role === 'siswa') {
        $stu = cbt2ResolveStudentRecord($db, $user);
        return $stu !== null ? (int)($stu['id_siswa'] ?? 0) : 0;
    }
    if ($requestedId > 0) {
        return $requestedId;
    }
    $first = $db['master_siswa'][0] ?? null;
    return is_array($first) ? (int)($first['id_siswa'] ?? 0) : 0;
}

function handleCbt2ExamApi(string $action, string $method): bool
{
    $examActions = ['cbt2_exam_start', 'cbt2_exam_answer', 'cbt2_exam_sleep', 'cbt2_exam_finish'];
    if (!in_array($action, $examActions, true) || $method !== 'POST') {
        return false;
    }

    $me = currentUser();
    if (!$me) {
        jsonResponse(['error' => 'Sesi login telah berakhir. Silakan masuk kembali.'], 401);
    }

    $role = (string)($me['role'] ?? '');
    $studentIdStr = trim((string)($me['studentId'] ?? ''));
    $isClassAccount = ($role === 'siswa' && $studentIdStr === '') || $role === 'sekretaris';
    if ($isClassAccount || trim((string)($_SERVER['HTTP_X_CBT2_CLASS_ACCOUNT'] ?? '')) === '1') {
        jsonResponse(['error' => 'Akun kelas dikunci dan tidak dapat mengikuti ujian. Silakan login menggunakan Akun Siswa pribadi.'], 403);
    }

    $body = getJsonBody();
    $db = cbt2LoadDb();
    if (class_exists('SchoolRepository')) {
        $mainState = SchoolRepository::getStateForMenu('ujian-cbt-2-siswa-cbt');
        if (is_array($mainState)) {
            cbt2SyncFromMainState($db, $mainState);
        }
    }

    $tabId = trim((string)($_SERVER['HTTP_X_CBT2_TAB_ID'] ?? ($body['tab_id'] ?? '')));
    $nowStr = date('Y-m-d H:i:s');

    if ($action === 'cbt2_exam_start') {
        $idJadwal = (int)($body['id_jadwal'] ?? 0);
        $reqSiswaId = (int)($body['id_siswa'] ?? 0);
        $tokenInput = strtoupper(trim((string)($body['token'] ?? '')));
        $idSiswa = cbt2ApiResolveSiswaId($db, $me, $reqSiswaId);
        if ($idSiswa <= 0) {
            jsonResponse(['error' => 'Data peserta ujian tidak ditemukan atau akun belum terhubung ke profil siswa.'], 403);
        }

        $jadwal = null;
        foreach (($db['cbt_jadwal'] ?? []) as $j) {
            if ((int)($j['id_jadwal'] ?? 0) === $idJadwal) {
                $jadwal = $j;
                break;
            }
        }
        if ($jadwal === null) {
            jsonResponse(['error' => 'Jadwal ujian tidak ditemukan.'], 404);
        }

        $bank = null;
        foreach (($db['cbt_bank_soal'] ?? []) as $b) {
            if ((int)($b['id_bank'] ?? 0) === (int)($jadwal['id_bank'] ?? 0)) {
                $bank = $b;
                break;
            }
        }
        if ($bank === null) {
            jsonResponse(['error' => 'Bank soal ujian tidak ditemukan.'], 404);
        }

        if ((int)($jadwal['token'] ?? 0) === 1) {
            cbt2MaybeRotateToken($db);
            $activeToken = strtoupper(trim((string)($db['cbt_token']['token'] ?? '')));
            if ($tokenInput === '' || $tokenInput !== $activeToken) {
                jsonResponse(['error' => 'Token ujian tidak valid. Periksa kembali token dari pengawas ujian.'], 400);
            }
        }

        $guardHit = cbt2EnforceExamGuards($db, $idSiswa, $tabId, $idJadwal);
        if ($guardHit !== null) {
            cbt2SaveDb($db);
            jsonResponse([
                'error' => $guardHit['reason'],
                'autoFinished' => true,
                'durasi' => $guardHit['durasi'],
            ], 409);
        }

        if (!is_array($db['cbt_durasi_siswa'] ?? null)) {
            $db['cbt_durasi_siswa'] = [];
        }
        $durIdx = -1;
        foreach ($db['cbt_durasi_siswa'] as $i => $d) {
            if ((int)($d['id_siswa'] ?? 0) === $idSiswa && (int)($d['id_jadwal'] ?? 0) === $idJadwal) {
                $durIdx = (int)$i;
                break;
            }
        }

        if ($durIdx >= 0 && (int)($db['cbt_durasi_siswa'][$durIdx]['status'] ?? 0) === 2 && (int)($jadwal['ulang'] ?? 0) === 0) {
            $doneReason = trim((string)($db['cbt_durasi_siswa'][$durIdx]['auto_finish_reason'] ?? ''));
            jsonResponse(['error' => $doneReason !== '' ? $doneReason : 'Anda sudah menyelesaikan ujian ini.'], 400);
        }

        if ($durIdx < 0 || ((int)($db['cbt_durasi_siswa'][$durIdx]['status'] ?? 0) === 2 && (int)($jadwal['ulang'] ?? 0) === 1)) {
            if ($durIdx >= 0 && (int)($jadwal['ulang'] ?? 0) === 1) {
                $oldDurasi = array_values(array_filter(
                    $db['cbt_durasi_siswa'],
                    static fn($d): bool => (int)($d['id_siswa'] ?? 0) === $idSiswa && (int)($d['id_jadwal'] ?? 0) === $idJadwal
                ));
                $oldSoalSiswa = array_values(array_filter(
                    $db['cbt_soal_siswa'] ?? [],
                    static fn($s): bool => (int)($s['id_siswa'] ?? 0) === $idSiswa && (int)($s['id_jadwal'] ?? 0) === $idJadwal
                ));
                if ((count($oldDurasi) > 0 || count($oldSoalSiswa) > 0) && function_exists('cbt2ArchiveDeleted')) {
                    cbt2ArchiveDeleted(
                        'CBT 2 - Ulang Ujian',
                        'Siswa #' . $idSiswa . ' (Jadwal #' . $idJadwal . ')',
                        count($oldSoalSiswa) . ' jawaban sebelumnya diarsipkan saat mengulang ujian',
                        ['cbt_durasi_siswa' => $oldDurasi, 'cbt_soal_siswa' => $oldSoalSiswa],
                        'siswa'
                    );
                }
                $db['cbt_durasi_siswa'] = array_values(array_filter(
                    $db['cbt_durasi_siswa'],
                    static fn($d): bool => !((int)($d['id_siswa'] ?? 0) === $idSiswa && (int)($d['id_jadwal'] ?? 0) === $idJadwal)
                ));
                $db['cbt_soal_siswa'] = array_values(array_filter(
                    $db['cbt_soal_siswa'] ?? [],
                    static fn($s): bool => !((int)($s['id_siswa'] ?? 0) === $idSiswa && (int)($s['id_jadwal'] ?? 0) === $idJadwal)
                ));
            }
            $durasi = [
                'id_durasi' => cbt2NextId($db['cbt_durasi_siswa'], 'id_durasi'),
                'id_siswa' => $idSiswa,
                'id_jadwal' => $idJadwal,
                'status' => 1,
                'lama_ujian' => '00:00:00',
                'mulai' => $nowStr,
                'selesai' => '',
                'reset' => 0,
                'time_create' => $nowStr,
                'exam_session_id' => $tabId,
                'hidden_since_ms' => null,
                'auto_finish_reason' => '',
            ];
            $db['cbt_durasi_siswa'][] = $durasi;
        } else {
            if ((int)($db['cbt_durasi_siswa'][$durIdx]['status'] ?? 0) === 0) {
                $db['cbt_durasi_siswa'][$durIdx]['status'] = 1;
                if (trim((string)($db['cbt_durasi_siswa'][$durIdx]['mulai'] ?? '')) === '') {
                    $db['cbt_durasi_siswa'][$durIdx]['mulai'] = $nowStr;
                }
            }
            $db['cbt_durasi_siswa'][$durIdx]['exam_session_id'] = $tabId;
            $db['cbt_durasi_siswa'][$durIdx]['hidden_since_ms'] = null;
            $db['cbt_durasi_siswa'][$durIdx]['auto_finish_reason'] = '';
            $db['cbt_durasi_siswa'][$durIdx]['reset'] = 0;
            $durasi = $db['cbt_durasi_siswa'][$durIdx];
        }

        if (!is_array($db['cbt_soal_siswa'] ?? null)) {
            $db['cbt_soal_siswa'] = [];
        }
        $soalSiswa = array_values(array_filter(
            $db['cbt_soal_siswa'],
            static fn($s): bool => (int)($s['id_siswa'] ?? 0) === $idSiswa && (int)($s['id_jadwal'] ?? 0) === $idJadwal
        ));

        if (count($soalSiswa) === 0) {
            $bankSoals = array_values(array_filter(
                $db['cbt_soal'] ?? [],
                static fn($s): bool => (int)($s['bank_id'] ?? 0) === (int)$bank['id_bank'] && (int)($s['tampilkan'] ?? 1) === 1
            ));
            $pickByType = static function (int $jenis, int $limit) use ($bankSoals, $jadwal): array {
                $list = array_values(array_filter($bankSoals, static fn($s): bool => (int)($s['jenis'] ?? 1) === $jenis));
                if ((int)($jadwal['acak_soal'] ?? 0) === 1 && count($list) > 1) {
                    shuffle($list);
                } else {
                    usort($list, static fn($a, $b): int => ((int)($a['nomor_soal'] ?? 0)) <=> ((int)($b['nomor_soal'] ?? 0)));
                }
                return $limit > 0 ? array_slice($list, 0, $limit) : $list;
            };

            $ordered = array_merge(
                $pickByType(1, (int)($bank['tampil_pg'] ?? 0)),
                $pickByType(2, (int)($bank['tampil_kompleks'] ?? 0)),
                $pickByType(3, (int)($bank['tampil_jodohkan'] ?? 0)),
                $pickByType(4, (int)($bank['tampil_isian'] ?? 0)),
                $pickByType(5, (int)($bank['tampil_esai'] ?? 0))
            );

            $opsiCount = (int)($bank['opsi'] ?? 4);
            $baseLetters = $opsiCount === 5 ? ['A', 'B', 'C', 'D', 'E'] : ($opsiCount === 3 ? ['A', 'B', 'C'] : ['A', 'B', 'C', 'D']);

            foreach ($ordered as $idx => $soal) {
                $letters = $baseLetters;
                if ((int)($jadwal['acak_opsi'] ?? 0) === 1 && (int)($soal['jenis'] ?? 1) === 1) {
                    shuffle($letters);
                }
                $ssItem = [
                    'id_soal_siswa' => $idSiswa . '-' . $idJadwal . '-' . (int)$soal['id_soal'],
                    'id_bank' => (int)$bank['id_bank'],
                    'id_jadwal' => $idJadwal,
                    'id_soal' => (int)$soal['id_soal'],
                    'id_siswa' => $idSiswa,
                    'jenis_soal' => (int)($soal['jenis'] ?? 1),
                    'no_soal_alias' => $idx + 1,
                    'opsi_alias_a' => $letters[0] ?? '',
                    'opsi_alias_b' => $letters[1] ?? '',
                    'opsi_alias_c' => $letters[2] ?? '',
                    'opsi_alias_d' => $letters[3] ?? '',
                    'opsi_alias_e' => $letters[4] ?? '',
                    'jawaban_alias' => '',
                    'jawaban_siswa' => '',
                    'jawaban_benar' => (string)($soal['jawaban'] ?? ''),
                    'point_essai' => 0,
                    'soal_end' => 0,
                    'point_soal' => '0',
                    'nilai_koreksi' => '0',
                    'nilai_otomatis' => 0,
                    'time_create' => $nowStr,
                ];
                $db['cbt_soal_siswa'][] = $ssItem;
                $soalSiswa[] = $ssItem;
            }
        }

        if (!is_array($db['log_ujian'] ?? null)) {
            $db['log_ujian'] = [];
        }
        array_unshift($db['log_ujian'], [
            'id_log' => cbt2NextId($db['log_ujian'], 'id_log'),
            'log_time' => $nowStr,
            'id_siswa' => $idSiswa,
            'id_jadwal' => $idJadwal,
            'log_type' => 1,
            'log_desc' => 'Memulai ujian ' . (string)($bank['bank_kode'] ?? ''),
            'address' => cbt2ClientIp(),
            'agent' => 'Browser',
            'device' => 'Web',
            'reset' => 0,
            'finish_time' => '',
        ]);
        cbt2SaveDb($db);

        usort($soalSiswa, static fn($a, $b): int => ((int)($a['no_soal_alias'] ?? 0)) <=> ((int)($b['no_soal_alias'] ?? 0)));
        $soalMap = cbt2IndexBy($db['cbt_soal'] ?? [], 'id_soal');
        $items = [];
        foreach ($soalSiswa as $ss) {
            $s = $soalMap[(string)($ss['id_soal'] ?? '')] ?? [];
            $jodData = null;
            if ((int)($ss['jenis_soal'] ?? 1) === 3) {
                $decodedJod = json_decode((string)($s['jawaban'] ?? '{}'), true);
                if (is_array($decodedJod)) {
                    $jodData = [
                        'model' => (string)($decodedJod['model'] ?? '1'),
                        'type' => (string)($decodedJod['type'] ?? '2'),
                        'kiri' => is_array($decodedJod['kiri'] ?? null) ? array_values($decodedJod['kiri']) : [],
                        'kanan' => is_array($decodedJod['kanan'] ?? null) ? array_values($decodedJod['kanan']) : [],
                        'jawaban' => is_array($decodedJod['jawaban'] ?? null) ? $decodedJod['jawaban'] : [],
                    ];
                }
            }
            $items[] = [
                'id_soal_siswa' => (string)$ss['id_soal_siswa'],
                'id_soal' => (int)$ss['id_soal'],
                'jenis_soal' => (int)$ss['jenis_soal'],
                'no_soal_alias' => (int)$ss['no_soal_alias'],
                'opsi_alias_a' => (string)($ss['opsi_alias_a'] ?? 'A'),
                'opsi_alias_b' => (string)($ss['opsi_alias_b'] ?? 'B'),
                'opsi_alias_c' => (string)($ss['opsi_alias_c'] ?? 'C'),
                'opsi_alias_d' => (string)($ss['opsi_alias_d'] ?? 'D'),
                'opsi_alias_e' => (string)($ss['opsi_alias_e'] ?? ''),
                'jawaban_alias' => (string)($ss['jawaban_alias'] ?? ''),
                'jawaban_siswa' => (string)($ss['jawaban_siswa'] ?? ''),
                'soal_end' => (int)($ss['soal_end'] ?? 0),
                'soal_html' => (string)($s['soal'] ?? ''),
                'file' => !empty($s['file']) ? (string)$s['file'] : null,
                'opsi_a' => (string)($s['opsi_a'] ?? ''),
                'opsi_b' => (string)($s['opsi_b'] ?? ''),
                'opsi_c' => (string)($s['opsi_c'] ?? ''),
                'opsi_d' => (string)($s['opsi_d'] ?? ''),
                'opsi_e' => (string)($s['opsi_e'] ?? ''),
                'file_a' => !empty($s['file_a']) ? (string)$s['file_a'] : null,
                'file_b' => !empty($s['file_b']) ? (string)$s['file_b'] : null,
                'file_c' => !empty($s['file_c']) ? (string)$s['file_c'] : null,
                'file_d' => !empty($s['file_d']) ? (string)$s['file_d'] : null,
                'file_e' => !empty($s['file_e']) ? (string)$s['file_e'] : null,
                'jodohkan_data' => $jodData,
            ];
        }

        jsonResponse([
            'ok' => true,
            'durasi' => $durasi,
            'jadwal' => $jadwal,
            'bank' => $bank,
            'items' => $items,
        ]);
    }

    if ($action === 'cbt2_exam_answer') {
        $idSoalSiswa = trim((string)($body['id_soal_siswa'] ?? ''));
        $idJadwal = (int)($body['id_jadwal'] ?? 0);
        $reqSiswaId = (int)($body['id_siswa'] ?? 0);
        $idSiswa = cbt2ApiResolveSiswaId($db, $me, $reqSiswaId);
        if ($role === 'siswa' && $idSiswa <= 0) {
            jsonResponse(['error' => 'Akses peserta ujian tidak valid.'], 403);
        }

        if ($idSiswa > 0) {
            $guardHit = cbt2EnforceExamGuards($db, $idSiswa, $tabId, $idJadwal);
            if ($guardHit !== null) {
                cbt2SaveDb($db);
                jsonResponse([
                    'error' => $guardHit['reason'],
                    'autoFinished' => true,
                    'durasi' => $guardHit['durasi'],
                ], 409);
            }
        }

        $updatedSs = null;
        foreach ($db['cbt_soal_siswa'] as &$ss) {
            if ((string)($ss['id_soal_siswa'] ?? '') === $idSoalSiswa) {
                if ($role === 'siswa' && (int)($ss['id_siswa'] ?? 0) !== $idSiswa) {
                    jsonResponse(['error' => 'Tidak dapat mengubah jawaban peserta lain.'], 403);
                }
                if (array_key_exists('jawaban_siswa', $body)) {
                    $ss['jawaban_siswa'] = is_string($body['jawaban_siswa']) ? $body['jawaban_siswa'] : (string)json_encode($body['jawaban_siswa']);
                }
                if (array_key_exists('jawaban_alias', $body)) {
                    $ss['jawaban_alias'] = (string)$body['jawaban_alias'];
                }
                if (array_key_exists('soal_end', $body)) {
                    $ss['soal_end'] = (int)$body['soal_end'];
                }
                $ss['time_create'] = $nowStr;
                $updatedSs = $ss;
                break;
            }
        }
        unset($ss);

        $lamaUjian = trim((string)($body['lama_ujian'] ?? ''));
        if ($lamaUjian !== '' && $idSiswa > 0 && $idJadwal > 0) {
            foreach ($db['cbt_durasi_siswa'] as &$d) {
                if ((int)($d['id_siswa'] ?? 0) === $idSiswa && (int)($d['id_jadwal'] ?? 0) === $idJadwal) {
                    $d['lama_ujian'] = $lamaUjian;
                    break;
                }
            }
            unset($d);
        }
        cbt2SaveDb($db);
        jsonResponse(['ok' => true, 'ss' => $updatedSs]);
    }

    if ($action === 'cbt2_exam_sleep') {
        $idJadwal = (int)($body['id_jadwal'] ?? 0);
        $reqSiswaId = (int)($body['id_siswa'] ?? 0);
        $idSiswa = cbt2ApiResolveSiswaId($db, $me, $reqSiswaId);
        if ($idSiswa <= 0) {
            jsonResponse(['error' => 'Akses peserta ujian tidak valid.'], 403);
        }

        $durIdx = -1;
        foreach ($db['cbt_durasi_siswa'] as $i => $d) {
            if ((int)($d['id_siswa'] ?? 0) === $idSiswa && (int)($d['id_jadwal'] ?? 0) === $idJadwal) {
                $durIdx = (int)$i;
                break;
            }
        }
        if ($durIdx < 0 || (int)($db['cbt_durasi_siswa'][$durIdx]['status'] ?? 0) !== 1) {
            $curStatus = $durIdx >= 0 ? (int)($db['cbt_durasi_siswa'][$durIdx]['status'] ?? 0) : 0;
            $curReason = $durIdx >= 0 ? (string)($db['cbt_durasi_siswa'][$durIdx]['auto_finish_reason'] ?? '') : '';
            jsonResponse(['ok' => true, 'autoFinished' => $curStatus === 2, 'reason' => $curReason]);
        }

        $nowMs = (int)round(microtime(true) * 1000);
        $hiddenParam = $body['hidden_since_ms'] ?? null;
        if ($hiddenParam === null || $hiddenParam === '') {
            $prevHidden = isset($db['cbt_durasi_siswa'][$durIdx]['hidden_since_ms']) && is_numeric($db['cbt_durasi_siswa'][$durIdx]['hidden_since_ms'])
                ? (int)$db['cbt_durasi_siswa'][$durIdx]['hidden_since_ms']
                : 0;
            if ($prevHidden > 0 && ($nowMs - $prevHidden) > 120000) {
                $reason = 'HP sleep / layar nonaktif melebihi batas waktu 2 menit. Ujian dianggap selesai.';
                $finished = cbt2AutoFinishDurasi($db, $db['cbt_durasi_siswa'][$durIdx], $reason);
                cbt2SaveDb($db);
                jsonResponse(array_merge(['ok' => true, 'autoFinished' => true], $finished));
            }
            $db['cbt_durasi_siswa'][$durIdx]['hidden_since_ms'] = null;
        } elseif (empty($db['cbt_durasi_siswa'][$durIdx]['hidden_since_ms'])) {
            $clientMs = is_numeric($hiddenParam) ? (int)$hiddenParam : $nowMs;
            $db['cbt_durasi_siswa'][$durIdx]['hidden_since_ms'] = min($clientMs, $nowMs);
        }
        cbt2SaveDb($db);
        jsonResponse(['ok' => true, 'autoFinished' => false]);
    }

    if ($action === 'cbt2_exam_finish') {
        $idJadwal = (int)($body['id_jadwal'] ?? 0);
        $reqSiswaId = (int)($body['id_siswa'] ?? 0);
        $lamaUjian = trim((string)($body['lama_ujian'] ?? ''));
        $reason = trim((string)($body['reason'] ?? ''));
        $idSiswa = cbt2ApiResolveSiswaId($db, $me, $reqSiswaId);
        if ($idSiswa <= 0) {
            jsonResponse(['error' => 'Akses peserta ujian tidak valid.'], 403);
        }

        $durRes = null;
        foreach ($db['cbt_durasi_siswa'] as &$d) {
            if ((int)($d['id_siswa'] ?? 0) === $idSiswa && (int)($d['id_jadwal'] ?? 0) === $idJadwal) {
                $d['status'] = 2;
                $d['selesai'] = $nowStr;
                $d['exam_session_id'] = '';
                $d['hidden_since_ms'] = null;
                if ($reason !== '') {
                    $d['auto_finish_reason'] = $reason;
                }
                if ($lamaUjian !== '') {
                    $d['lama_ujian'] = $lamaUjian;
                }
                $durRes = $d;
                break;
            }
        }
        unset($d);

        $nilai = cbt2RecalculateExamScore($db, $idSiswa, $idJadwal);
        if (!is_array($db['log_ujian'] ?? null)) {
            $db['log_ujian'] = [];
        }
        array_unshift($db['log_ujian'], [
            'id_log' => cbt2NextId($db['log_ujian'], 'id_log'),
            'log_time' => $nowStr,
            'id_siswa' => $idSiswa,
            'id_jadwal' => $idJadwal,
            'log_type' => 2,
            'log_desc' => $reason !== '' ? ('Ujian selesai otomatis: ' . $reason) : 'Menyelesaikan ujian',
            'address' => cbt2ClientIp(),
            'agent' => 'Browser',
            'device' => 'Web',
            'reset' => 0,
            'finish_time' => $nowStr,
        ]);
        cbt2SaveDb($db);
        jsonResponse([
            'ok' => true,
            'durasi' => $durRes,
            'nilai' => $nilai,
            'total_nilai' => is_array($nilai) ? cbt2TotalScore($nilai) : 0,
        ]);
    }

    return true;
}
