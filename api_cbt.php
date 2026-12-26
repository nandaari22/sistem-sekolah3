<?php
declare(strict_types=1);

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/repository.php';
require_once __DIR__ . '/includes/cbt_helpers.php';

if (!headers_sent()) {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
}

function cbtReadBody(): array
{
    $raw = (string)file_get_contents('php://input');
    $decoded = json_decode($raw, true);
    return is_array($decoded) ? $decoded : [];
}

function cbtRespond(array $payload, int $status = 200): void
{
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function cbtVerifySameOriginForMutation(): void
{
    $method = strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET'));
    if (!in_array($method, ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
        return;
    }
    $origin = trim((string)($_SERVER['HTTP_ORIGIN'] ?? ''));
    if ($origin === '') {
        return;
    }
    $originHost = strtolower((string)(parse_url($origin, PHP_URL_HOST) ?? ''));
    $reqHostRaw = trim((string)($_SERVER['HTTP_X_FORWARDED_HOST'] ?? ($_SERVER['HTTP_HOST'] ?? '')));
    $reqHostParts = explode(',', $reqHostRaw);
    $reqHost = strtolower(trim((string)(parse_url('http://' . trim($reqHostParts[0]), PHP_URL_HOST) ?? '')));
    if ($originHost !== '' && $reqHost !== '' && $originHost !== $reqHost) {
        cbtRespond(['error' => 'Permintaan lintas domain (Origin) tidak diizinkan.'], 403);
    }
}

function cbtEnforceStudentOwnership(array $db, array $user, bool $isStaff, string $requestedNomer): string
{
    $cleanReq = trim($requestedNomer);
    if ($isStaff) {
        return $cleanReq;
    }
    $ownNomer = cbtResolveOwnStudentNomer($db, $user);
    if ($ownNomer === null || $ownNomer === '') {
        cbtRespond(['error' => 'Identitas peserta didik tidak ditemukan.'], 403);
    }
    if ($cleanReq !== '' && strcasecmp($cleanReq, $ownNomer) !== 0) {
        cbtRespond(['error' => 'Anda tidak diizinkan mengakses sesi peserta lain.'], 403);
    }
    return $ownNomer;
}

set_exception_handler(static function (Throwable $e): void {
    cbtRespond(['error' => $e->getMessage() ?: 'Terjadi kesalahan server CBT.'], 500);
});

cbtVerifySameOriginForMutation();

$user = currentUser();
if (!$user) {
    cbtRespond(['error' => 'Sesi login telah berakhir. Silakan login kembali.'], 401);
}

$userRole = (string)($user['role'] ?? 'siswa');
$isStaff = in_array($userRole, ['admin', 'guru'], true);
$cbtActorName = trim((string)($user['name'] ?? ($user['username'] ?? $userRole))) ?: 'Admin';
$cbtArchive = static function (string $categoryLabel, string $title, string $detail, array $tables) use ($cbtActorName): void {
    $cleanTables = [];
    $total = 0;
    foreach ($tables as $tblKey => $rows) {
        if (is_array($rows) && count($rows) > 0) {
            $cleanTables[$tblKey] = array_values($rows);
            $total += count($rows);
        }
    }
    if ($total === 0 || !function_exists('sksdArchiveDeletedItem')) {
        return;
    }
    sksdArchiveDeletedItem('cbt_archive', $categoryLabel, $title, $detail, $total, $cbtActorName, ['tables' => $cleanTables]);
};
$dbFile = Database::getJsonDataDir() . '/cbt_database.json';

$action = trim((string)($_GET['action'] ?? 'bootstrap'));
$db = cbtLoadDb($dbFile);
$body = cbtReadBody();

switch ($action) {
    case 'bootstrap':
        $school = $db['cbt_admin'][0] ?? null;
        $activeExams = [];
        foreach (($db['cbt_ujian'] ?? []) as $u) {
            if (($u['XStatusUjian'] ?? '0') === '1') {
                $mapelName = (string)($u['XKodeMapel'] ?? '');
                foreach (($db['cbt_mapel'] ?? []) as $m) {
                    if (($m['XKodeMapel'] ?? '') === ($u['XKodeMapel'] ?? '')) {
                        $mapelName = (string)$m['XNamaMapel'];
                        break;
                    }
                }
                $u['XNamaMapel'] = $mapelName;
                $activeExams[] = $u;
            }
        }
        $pesertaAktif = 0;
        $pesertaSelesai = 0;
        foreach (($db['cbt_siswa_ujian'] ?? []) as $suCnt) {
            if (($suCnt['XStatusUjian'] ?? '') === '1') $pesertaAktif++;
            if (($suCnt['XStatusUjian'] ?? '') === '9') $pesertaSelesai++;
        }
        cbtRespond([
            'school' => $school,
            'activeExams' => $activeExams,
            'counts' => [
                'siswa' => count($db['cbt_siswa'] ?? []),
                'kelas' => count($db['cbt_kelas'] ?? []),
                'mapel' => count($db['cbt_mapel'] ?? []),
                'paketsoal' => count($db['cbt_paketsoal'] ?? []),
                'soal' => count($db['cbt_soal'] ?? []),
                'ujian' => count($db['cbt_ujian'] ?? []),
                'ujianAktif' => count($activeExams),
                'pesertaAktif' => $pesertaAktif,
                'pesertaSelesai' => $pesertaSelesai,
                'jawaban' => count($db['cbt_jawaban'] ?? []),
                'nilai' => count($db['cbt_nilai'] ?? []),
                'tugas' => count($db['cbt_tugas'] ?? []),
                'uploadFile' => count($db['cbt_upload_file'] ?? []),
            ],
        ]);
        break;

    case 'auto_student':
        $payload = cbtBuildAutoStudentData($dbFile, $db, $user, $isStaff, $body);
        if (!$payload) {
            cbtRespond(['error' => 'Belum ada data peserta ujian CBT.'], 404);
        }
        cbtRespond([
            'student' => $payload['student'],
            'activeExam' => $payload['activeExam'],
            'activeExams' => $payload['activeExams'],
            'attemptStatus' => $payload['attemptStatus'],
            'students' => $payload['students'],
        ]);
        break;

    case 'exam_heartbeat':
        $nomerUjian = cbtEnforceStudentOwnership($db, $user, $isStaff, (string)($body['nomerUjian'] ?? ''));
        $token = strtoupper(trim((string)($body['token'] ?? '')));
        $sisaWaktu = trim((string)($body['sisaWaktu'] ?? ''));
        foreach ($db['cbt_siswa_ujian'] as &$su) {
            if (($su['XNomerUjian'] ?? '') === $nomerUjian && strtoupper((string)($su['XTokenUjian'] ?? '')) === $token && ($su['XStatusUjian'] ?? '') === '1') {
                if ($sisaWaktu !== '') {
                    $su['XSisaWaktu'] = substr($sisaWaktu, 0, 8);
                }
                $su['XLastUpdate'] = date('H:i:s');
                cbtSaveDb($dbFile, $db);
                cbtRespond(['ok' => true]);
            }
        }
        unset($su);
        cbtRespond(['ok' => false]);
        break;

    case 'exam_start':
        $nomerUjian = cbtEnforceStudentOwnership($db, $user, $isStaff, (string)($body['nomerUjian'] ?? ''));
        $token = strtoupper(trim((string)($body['token'] ?? '')));
        $exam = null;
        foreach ($db['cbt_ujian'] as $u) {
            if (strtoupper((string)($u['XTokenUjian'] ?? '')) === $token && ($u['XStatusUjian'] ?? '0') === '1') {
                $exam = $u;
                break;
            }
        }
        if (!$exam) {
            cbtRespond(['error' => 'Token ujian tidak valid atau tidak aktif.'], 400);
        }
        $student = null;
        foreach ($db['cbt_siswa'] as $s) {
            if (($s['XNomerUjian'] ?? '') === $nomerUjian) {
                $student = $s;
                break;
            }
        }
        if (!$student) {
            cbtRespond(['error' => 'Data peserta tidak ditemukan.'], 404);
        }
        $attemptIdx = -1;
        foreach ($db['cbt_siswa_ujian'] as $idx => $su) {
            if (($su['XNomerUjian'] ?? '') === $nomerUjian && strtoupper((string)($su['XTokenUjian'] ?? '')) === $token) {
                $attemptIdx = $idx;
                break;
            }
        }
        if ($attemptIdx >= 0 && ($db['cbt_siswa_ujian'][$attemptIdx]['XStatusUjian'] ?? '') === '9') {
            cbtRespond(['error' => 'Status Tes sudah SELESAI untuk token ini. Hubungi proktor/admin untuk reset login.'], 409);
        }
        $examSched = cbtEvaluateExamSchedule($exam);
        if ($examSched['state'] === 'upcoming' || $examSched['state'] === 'ended') {
            cbtRespond(['error' => $examSched['message']], 403);
        }
        if ($attemptIdx < 0) {
            $newAttempt = [
                'Urut' => cbtNextId($db['cbt_siswa_ujian']),
                'XNomerUjian' => $nomerUjian,
                'XNISN' => (string)($student['XNIK'] ?? $nomerUjian),
                'XKodeKelas' => $student['XKodeKelas'] ?? 'UMUM',
                'XKodeMapel' => $exam['XKodeMapel'] ?? '',
                'XKodeSoal' => $exam['XKodeSoal'] ?? '',
                'XPilGanda' => (int)($exam['XPilGanda'] ?? 0),
                'XEsai' => (int)($exam['XEsai'] ?? 0),
                'XJumSoal' => (int)($exam['XJumSoal'] ?? 0),
                'XTglUjian' => date('Y-m-d H:i:s'),
                'XJamUjian' => (string)($exam['XJamUjian'] ?? date('H:i:s')),
                'XMulaiUjian' => date('H:i:s'),
                'XLastUpdate' => date('H:i:s'),
                'XSisaWaktu' => (string)($exam['XLamaUjian'] ?? '01:00:00'),
                'XLamaUjian' => (string)($exam['XLamaUjian'] ?? '01:00:00'),
                'XTargetUjian' => (string)($exam['XBatasMasuk'] ?? '23:59:00'),
                'XTokenUjian' => $exam['XTokenUjian'] ?? $token,
                'XSelesaiUjian' => '',
                'XSetId' => (string)($exam['XSetId'] ?? '2026/2027'),
                'XKodeUjian' => (string)($exam['XKodeUjian'] ?? 'UH'),
                'XSesi' => (int)($student['XSesi'] ?? 1),
                'XStatusUjian' => '1',
                'XKodeSekolah' => (string)($student['XKodeSekolah'] ?? ''),
            ];
            $db['cbt_siswa_ujian'][] = $newAttempt;
            $attemptIdx = count($db['cbt_siswa_ujian']) - 1;

            $paketForExam = null;
            foreach (($db['cbt_paketsoal'] ?? []) as $pkRow) {
                if (($pkRow['XKodeSoal'] ?? '') === ($exam['XKodeSoal'] ?? '')) {
                    $paketForExam = $pkRow;
                    break;
                }
            }
            $limitPg = cbtNormalizeOptionalLimit($exam['XTampilPilGanda'] ?? ($paketForExam['XTampilPilGanda'] ?? null));
            $limitEsai = cbtNormalizeOptionalLimit($exam['XTampilEsai'] ?? ($paketForExam['XTampilEsai'] ?? null));

            $soalAll = array_values(array_filter($db['cbt_soal'], static fn($q) => ($q['XKodeSoal'] ?? '') === ($exam['XKodeSoal'] ?? '')));
            usort($soalAll, static fn($a, $b) => ((int)($a['XNomerSoal'] ?? 0)) <=> ((int)($b['XNomerSoal'] ?? 0)));

            $acakExam = strtoupper((string)($exam['XAcakSoal'] ?? 'Y')) === 'Y';
            $pgFixed = array_values(array_filter($soalAll, static fn($q) => (int)($q['XJenisSoal'] ?? 1) === 1 && ($q['XAcakSoal'] ?? 'A') === 'T'));
            $pgRand = array_values(array_filter($soalAll, static fn($q) => (int)($q['XJenisSoal'] ?? 1) === 1 && ($q['XAcakSoal'] ?? 'A') !== 'T'));
            $esaiFixed = array_values(array_filter($soalAll, static fn($q) => (int)($q['XJenisSoal'] ?? 1) === 2 && ($q['XAcakSoal'] ?? 'A') === 'T'));
            $esaiRand = array_values(array_filter($soalAll, static fn($q) => (int)($q['XJenisSoal'] ?? 1) === 2 && ($q['XAcakSoal'] ?? 'A') !== 'T'));
            if ($acakExam) {
                shuffle($pgRand);
                shuffle($esaiRand);
            }
            $orderedPg = $acakExam ? array_merge($pgFixed, $pgRand) : array_values(array_filter($soalAll, static fn($q) => (int)($q['XJenisSoal'] ?? 1) === 1));
            $orderedEsai = $acakExam ? array_merge($esaiFixed, $esaiRand) : array_values(array_filter($soalAll, static fn($q) => (int)($q['XJenisSoal'] ?? 1) === 2));
            if ($limitPg !== null) {
                $orderedPg = array_slice($orderedPg, 0, $limitPg);
            }
            if ($limitEsai !== null) {
                $orderedEsai = array_slice($orderedEsai, 0, $limitEsai);
            }
            $questions = array_merge($orderedPg, $orderedEsai);

            $db['cbt_siswa_ujian'][$attemptIdx]['XPilGanda'] = count($orderedPg);
            $db['cbt_siswa_ujian'][$attemptIdx]['XEsai'] = count($orderedEsai);
            $db['cbt_siswa_ujian'][$attemptIdx]['XJumSoal'] = count($questions);

            $optCount = max(2, min(5, (int)($exam['XJumPilihan'] ?? 5)));
            $urut = 1;
            $maxUrutan = cbtNextId($db['cbt_jawaban'], 'Urutan') - 1;
            foreach ($questions as $q) {
                $baseOpts = range(1, $optCount);
                $finalOpts = $baseOpts;
                if ((int)($q['XJenisSoal'] ?? 1) === 1 && strtoupper((string)($q['XAcakOpsi'] ?? 'Y')) === 'Y') {
                    shuffle($finalOpts);
                }
                $maxUrutan++;
                $db['cbt_jawaban'][] = [
                    'Urutan' => $maxUrutan,
                    'Urut' => $urut++,
                    'XNomerUjian' => $nomerUjian,
                    'XUserJawab' => $nomerUjian,
                    'XKodeUjian' => $exam['XKodeUjian'] ?? 'UH',
                    'XKodeKelas' => $student['XKodeKelas'] ?? 'UMUM',
                    'XKodeJurusan' => $student['XKodeJurusan'] ?? 'UMUM',
                    'XKodeSoal' => $exam['XKodeSoal'] ?? '',
                    'XKodeMapel' => $exam['XKodeMapel'] ?? '',
                    'XTokenUjian' => $exam['XTokenUjian'] ?? $token,
                    'XNomerSoal' => $q['XNomerSoal'] ?? $urut,
                    'XJenisSoal' => (int)($q['XJenisSoal'] ?? 1),
                    'XA' => $finalOpts[0] ?? 0,
                    'XB' => $finalOpts[1] ?? 0,
                    'XC' => $finalOpts[2] ?? 0,
                    'XD' => $finalOpts[3] ?? 0,
                    'XE' => $finalOpts[4] ?? 0,
                    'XJawaban' => '',
                    'XJawabanEsai' => '',
                    'XKunciJawaban' => (string)($q['XKunciJawaban'] ?? '1'),
                    'XRagu' => '0',
                    'XNilai' => 0,
                    'XNilaiEsai' => 0,
                    'XTglJawab' => date('Y-m-d'),
                    'XJamJawab' => date('H:i:s'),
                ];
            }
            cbtSaveDb($dbFile, $db);
        }

        $attempt = $db['cbt_siswa_ujian'][$attemptIdx] ?? null;
        $answers = array_values(array_filter(
            $db['cbt_jawaban'],
            static fn($j) => ((string)($j['XUserJawab'] ?? ($j['XNomerUjian'] ?? '')) === $nomerUjian)
                && strtoupper((string)($j['XTokenUjian'] ?? '')) === $token
        ));
        usort($answers, static fn($a, $b) => ((int)($a['Urut'] ?? 0)) <=> ((int)($b['Urut'] ?? 0)));

        $items = [];
        foreach ($answers as $ans) {
            $qFound = null;
            foreach ($db['cbt_soal'] as $q) {
                if (($q['XKodeSoal'] ?? '') === ($ans['XKodeSoal'] ?? '') && (int)($q['XNomerSoal'] ?? 0) === (int)($ans['XNomerSoal'] ?? 0)) {
                    $qFound = $q;
                    break;
                }
            }
            $options = [];
            if ($qFound && (int)($qFound['XJenisSoal'] ?? 1) === 1) {
                $slotMap = ['A' => (int)($ans['XA'] ?? 1), 'B' => (int)($ans['XB'] ?? 2), 'C' => (int)($ans['XC'] ?? 3), 'D' => (int)($ans['XD'] ?? 4), 'E' => (int)($ans['XE'] ?? 5)];
                foreach ($slotMap as $letter => $num) {
                    if ($num < 1 || $num > 5) {
                        continue;
                    }
                    $txt = trim((string)($qFound['XJawab' . $num] ?? ''));
                    $rawOptImg = trim((string)($qFound['XGambarJawab' . $num] ?? ''));
                    $img = $rawOptImg !== '' ? normalizeMediaUrl($rawOptImg) : '';
                    if ($txt !== '' || $img !== '') {
                        $options[] = ['letter' => $letter, 'num' => $num, 'text' => $txt, 'image' => $img];
                    }
                }
            }
            // Jangan kirim kunci jawaban atau nilai ke sisi peserta
            $safeAns = $ans;
            if (!$isStaff) {
                unset($safeAns['XKunciJawaban'], $safeAns['XNilai']);
            }
            $items[] = [
                'answer' => $safeAns,
                'question' => $qFound ? [
                    'Urut' => $qFound['Urut'] ?? 0,
                    'XNomerSoal' => $qFound['XNomerSoal'] ?? 1,
                    'XJenisSoal' => $qFound['XJenisSoal'] ?? 1,
                    'XTanya' => $qFound['XTanya'] ?? '',
                    'XGambarTanya' => !empty($qFound['XGambarTanya']) ? normalizeMediaUrl((string)$qFound['XGambarTanya']) : '',
                    'XAudioTanya' => !empty($qFound['XAudioTanya']) ? normalizeMediaUrl((string)$qFound['XAudioTanya']) : '',
                    'XVideoTanya' => !empty($qFound['XVideoTanya']) ? normalizeMediaUrl((string)$qFound['XVideoTanya']) : '',
                ] : null,
                'options' => $options,
            ];
        }
        $mapelName = (string)($exam['XKodeMapel'] ?? '');
        foreach ($db['cbt_mapel'] as $m) {
            if (($m['XKodeMapel'] ?? '') === ($exam['XKodeMapel'] ?? '')) {
                $mapelName = (string)$m['XNamaMapel'];
                break;
            }
        }
        $exam['XNamaMapel'] = $mapelName;
        cbtRespond(['attempt' => $attempt, 'exam' => $exam, 'items' => $items]);
        break;

    case 'save_answer':
        $nomerUjian = cbtEnforceStudentOwnership($db, $user, $isStaff, (string)($body['nomerUjian'] ?? ''));
        $token = strtoupper(trim((string)($body['token'] ?? '')));
        $urut = (int)($body['urut'] ?? 0);
        $jawaban = (string)($body['jawaban'] ?? '');
        foreach ($db['cbt_jawaban'] as &$ans) {
            $owner = (string)($ans['XUserJawab'] ?? ($ans['XNomerUjian'] ?? ''));
            if ($owner === $nomerUjian && strtoupper((string)($ans['XTokenUjian'] ?? '')) === $token && (int)($ans['Urut'] ?? 0) === $urut) {
                if ((int)($ans['XJenisSoal'] ?? 1) === 2) {
                    $ans['XJawabanEsai'] = $jawaban;
                } else {
                    $letter = strtoupper(trim($jawaban));
                    $ans['XJawaban'] = $letter;
                    $slotField = 'X' . $letter;
                    $mappedNum = (string)($ans[$slotField] ?? (['A' => '1', 'B' => '2', 'C' => '3', 'D' => '4', 'E' => '5'][$letter] ?? ''));
                    $ans['XKodeJawab'] = $slotField;
                    $ans['XNilaiJawab'] = $mappedNum;
                    $kunci = trim((string)($ans['XKunciJawaban'] ?? ''));
                    if ($kunci !== '') {
                        $ans['XNilai'] = ($mappedNum === $kunci || $letter === strtoupper($kunci)) ? 1 : 0;
                    }
                }
                $ans['XJamJawab'] = date('H:i:s');
                cbtSaveDb($dbFile, $db);
                $safeOut = $ans;
                if (!$isStaff) {
                    unset($safeOut['XKunciJawaban'], $safeOut['XNilai']);
                }
                cbtRespond(['ok' => true, 'answer' => $safeOut]);
            }
        }
        unset($ans);
        cbtRespond(['error' => 'Item jawaban tidak ditemukan.'], 404);
        break;

    case 'save_ragu':
        $nomerUjian = cbtEnforceStudentOwnership($db, $user, $isStaff, (string)($body['nomerUjian'] ?? ''));
        $token = strtoupper(trim((string)($body['token'] ?? '')));
        $urut = (int)($body['urut'] ?? 0);
        $ragu = !empty($body['ragu']) ? '1' : '0';
        foreach ($db['cbt_jawaban'] as &$ans) {
            $owner = (string)($ans['XUserJawab'] ?? ($ans['XNomerUjian'] ?? ''));
            if ($owner === $nomerUjian && strtoupper((string)($ans['XTokenUjian'] ?? '')) === $token && (int)($ans['Urut'] ?? 0) === $urut) {
                $ans['XRagu'] = $ragu;
                cbtSaveDb($dbFile, $db);
                cbtRespond(['ok' => true]);
            }
        }
        unset($ans);
        cbtRespond(['error' => 'Item jawaban tidak ditemukan.'], 404);
        break;

    case 'finish_exam':
        $nomerUjian = cbtEnforceStudentOwnership($db, $user, $isStaff, (string)($body['nomerUjian'] ?? ''));
        $token = strtoupper(trim((string)($body['token'] ?? '')));
        $benar = 0;
        $salah = 0;
        $totalPg = 0;
        $totalAns = 0;
        $esaiSum = 0.0;
        $totalEsai = 0;
        $kodeSoal = '';
        $kodeMapel = '';
        $kodeKelas = '';
        $kodeUjian = 'UH';
        $setId = '2026/2027';
        $nik = $nomerUjian;
        foreach ($db['cbt_siswa'] as $stRow) {
            if (($stRow['XNomerUjian'] ?? '') === $nomerUjian) {
                $nik = (string)($stRow['XNIK'] ?? $nomerUjian);
                $kodeKelas = (string)($stRow['XKodeKelas'] ?? '');
                break;
            }
        }
        foreach ($db['cbt_jawaban'] as &$ans) {
            $owner = (string)($ans['XUserJawab'] ?? ($ans['XNomerUjian'] ?? ''));
            if ($owner === $nomerUjian && strtoupper((string)($ans['XTokenUjian'] ?? '')) === $token) {
                $totalAns++;
                $kodeSoal = (string)($ans['XKodeSoal'] ?? $kodeSoal);
                $kodeMapel = (string)($ans['XKodeMapel'] ?? $kodeMapel);
                $kodeKelas = (string)($ans['XKodeKelas'] ?? $kodeKelas);
                $kodeUjian = (string)($ans['XKodeUjian'] ?? $kodeUjian);
                if ((int)($ans['XJenisSoal'] ?? 1) === 1) {
                    $totalPg++;
                    $qKey = '';
                    foreach ($db['cbt_soal'] as $q) {
                        if (($q['XKodeSoal'] ?? '') === $kodeSoal && (int)($q['XNomerSoal'] ?? 0) === (int)($ans['XNomerSoal'] ?? 0)) {
                            $qKey = trim((string)($q['XKunciJawaban'] ?? ''));
                            break;
                        }
                    }
                    $letter = strtoupper(trim((string)($ans['XJawaban'] ?? '')));
                    $slotField = 'X' . $letter;
                    $chosenNum = trim((string)($ans['XNilaiJawab'] ?? ($ans[$slotField] ?? '')));
                    $mapNum = ['1' => 'A', '2' => 'B', '3' => 'C', '4' => 'D', '5' => 'E'];
                    $qLetter = $mapNum[$qKey] ?? strtoupper($qKey);
                    if ($qKey !== '' && ($chosenNum === $qKey || ($letter !== '' && $letter === $qLetter))) {
                        $benar++;
                        $ans['XNilai'] = 1;
                    } else {
                        $salah++;
                        $ans['XNilai'] = 0;
                    }
                } else {
                    $totalEsai++;
                    $esaiSum += (float)($ans['XNilaiEsai'] ?? 0);
                }
            }
        }
        unset($ans);
        foreach ($db['cbt_siswa_ujian'] as &$su) {
            if (($su['XNomerUjian'] ?? '') === $nomerUjian && strtoupper((string)($su['XTokenUjian'] ?? '')) === $token) {
                $su['XStatusUjian'] = '9';
                $su['XSelesaiUjian'] = date('H:i:s');
                $su['XLastUpdate'] = date('Y-m-d H:i:s');
                $setId = (string)($su['XSetId'] ?? $setId);
            }
        }
        unset($su);
        $persenPil = 100;
        $persenEsai = 0;
        foreach ($db['cbt_paketsoal'] as $pk) {
            if (($pk['XKodeSoal'] ?? '') === $kodeSoal) {
                $persenPil = (float)($pk['XPersenPil'] ?? 100);
                $persenEsai = (float)($pk['XPersenEsai'] ?? 0);
                break;
            }
        }
        $scorePg = $totalPg > 0 ? round(($benar / $totalPg) * 100, 2) : 0;
        $scoreEsai = $totalEsai > 0 ? round($esaiSum / $totalEsai, 2) : 0;
        $totalNilai = ($totalEsai > 0 && $persenEsai > 0)
            ? round(($scorePg * $persenPil) / 100 + ($scoreEsai * $persenEsai) / 100, 2)
            : $scorePg;

        $foundNilaiIdx = -1;
        foreach ($db['cbt_nilai'] as $nIdx => $nRow) {
            if (($nRow['XNomerUjian'] ?? '') === $nomerUjian && strtoupper((string)($nRow['XTokenUjian'] ?? '')) === $token && ($nRow['XKodeSoal'] ?? '') === $kodeSoal) {
                $foundNilaiIdx = $nIdx;
                break;
            }
        }
        if ($foundNilaiIdx >= 0) {
            $db['cbt_nilai'][$foundNilaiIdx]['XJumSoal'] = $totalAns;
            $db['cbt_nilai'][$foundNilaiIdx]['XBenar'] = $benar;
            $db['cbt_nilai'][$foundNilaiIdx]['XSalah'] = $salah;
            $db['cbt_nilai'][$foundNilaiIdx]['XNilai'] = $scorePg;
            $db['cbt_nilai'][$foundNilaiIdx]['XPersenPil'] = $persenPil;
            $db['cbt_nilai'][$foundNilaiIdx]['XPersenEsai'] = $persenEsai;
            $db['cbt_nilai'][$foundNilaiIdx]['XEsai'] = $scoreEsai;
            $db['cbt_nilai'][$foundNilaiIdx]['XTotalNilai'] = $totalNilai;
            $nilai = $db['cbt_nilai'][$foundNilaiIdx];
        } else {
            $nilai = [
                'Urut' => cbtNextId($db['cbt_nilai']),
                'XNomerUjian' => $nomerUjian,
                'XNIK' => $nik,
                'XKodeUjian' => $kodeUjian,
                'XTokenUjian' => $token,
                'XTgl' => date('Y-m-d'),
                'XJumSoal' => $totalAns,
                'XBenar' => $benar,
                'XSalah' => $salah,
                'XNilai' => $scorePg,
                'XPersenPil' => $persenPil,
                'XPersenEsai' => $persenEsai,
                'XEsai' => $scoreEsai,
                'XTotalNilai' => $totalNilai,
                'XKodeMapel' => $kodeMapel,
                'XKodeKelas' => $kodeKelas,
                'XKodeSoal' => $kodeSoal,
                'XSetId' => $setId,
                'XSemester' => 1,
            ];
            $db['cbt_nilai'][] = $nilai;
        }
        cbtSaveDb($dbFile, $db);
        cbtRespond(['ok' => true, 'nilai' => $nilai]);
        break;

    case 'sync_master':
        if (!$isStaff) {
            cbtRespond(['error' => 'Akses ditolak.'], 403);
        }
        $counts = cbtSyncMaster($dbFile, $db, true);
        cbtRespond(['ok' => true, 'counts' => $counts]);
        break;

    case 'admin_overview':
        if (!$isStaff) {
            cbtRespond(['error' => 'Akses ditolak.'], 403);
        }
        cbtSyncMaster($dbFile, $db);
        cbtRespond(cbtBuildAdminOverviewData($db));
        break;

    case 'save_ujian':
        if (!$isStaff) {
            cbtRespond(['error' => 'Akses ditolak.'], 403);
        }
        $kodeSoal = trim((string)($body['XKodeSoal'] ?? ''));
        if ($kodeSoal === '') {
            cbtRespond(['error' => 'Paket soal wajib dipilih.'], 400);
        }
        $paket = null;
        foreach ($db['cbt_paketsoal'] as $p) {
            if (($p['XKodeSoal'] ?? '') === $kodeSoal) {
                $paket = $p;
                break;
            }
        }
        $token = cbtGenerateToken(5);
        $pgCount = (int)($paket['XPilGanda'] ?? 0);
        $esCount = (int)($paket['XEsai'] ?? 0);
        $tampilPg = cbtNormalizeOptionalLimit($body['XTampilPilGanda'] ?? ($paket['XTampilPilGanda'] ?? null));
        $tampilEsai = cbtNormalizeOptionalLimit($body['XTampilEsai'] ?? ($paket['XTampilEsai'] ?? null));
        $effectivePg = $tampilPg !== null ? min($pgCount, $tampilPg) : $pgCount;
        $effectiveEsai = $tampilEsai !== null ? min($esCount, $tampilEsai) : $esCount;
        $startDate = cbtNormalizeDateIso($body['XTglUjian'] ?? '', date('Y-m-d'));
        $startTime = cbtNormalizeTimeHms($body['XJamUjian'] ?? '', '07:00:00');
        $endDate = cbtNormalizeDateIso(($body['XTglSelesai'] ?? '') !== '' ? $body['XTglSelesai'] : $startDate, $startDate);
        $endTime = cbtNormalizeTimeHms($body['XBatasMasuk'] ?? '', '23:59:00');
        if ("{$endDate} {$endTime}" < "{$startDate} {$startTime}") {
            cbtRespond(['error' => 'Tanggal dan waktu akhir tidak boleh lebih awal dari tanggal dan waktu mulai.'], 400);
        }
        $row = [
            'Urut' => cbtNextId($db['cbt_ujian']),
            'XKodeUjian' => trim((string)($body['XKodeUjian'] ?? 'UH')),
            'XSemester' => max(1, (int)($body['XSemester'] ?? 1)),
            'XLevel' => trim((string)($body['XLevel'] ?? '')) !== '' ? trim((string)$body['XLevel']) : (string)($paket['XLevel'] ?? 'ALL'),
            'XKodeSoal' => $kodeSoal,
            'XKodeMapel' => (string)($paket['XKodeMapel'] ?? 'UMUM'),
            'XKodeKelas' => cbtNormalizeTargetKelas($body['XKodeKelas'] ?? 'ALL'),
            'XKodeJurusan' => 'ALL',
            'XJumPilihan' => max(2, min(5, (int)($body['XJumPilihan'] ?? ($paket['XJumPilihan'] ?? 4)))),
            'XJumSoal' => $effectivePg + $effectiveEsai,
            'XPilGanda' => $effectivePg,
            'XEsai' => $effectiveEsai,
            'XTampilPilGanda' => $tampilPg,
            'XTampilEsai' => $tampilEsai,
            'XAcakSoal' => strtoupper((string)($body['XAcakSoal'] ?? 'Y')) === 'T' ? 'T' : 'Y',
            'XTglUjian' => $startDate,
            'XJamUjian' => $startTime,
            'XTglSelesai' => $endDate,
            'XBatasMasuk' => $endTime,
            'XLamaUjian' => trim((string)($body['XLamaUjian'] ?? '01:00:00')),
            'XSesi' => max(1, (int)($body['XSesi'] ?? 1)),
            'XTokenUjian' => $token,
            'XSetId' => (string)($paket['XSetId'] ?? ($db['cbt_setid'][0]['XKodeAY'] ?? '2026/2027')),
            'XPengawas' => trim((string)($body['XPengawas'] ?? ($db['cbt_admin'][0]['XPengawas'] ?? ''))),
            'XNIPPengawas' => trim((string)($body['XNIPPengawas'] ?? ($db['cbt_admin'][0]['XNIPPengawas'] ?? ''))),
            'XStatusUjian' => '1',
            'XKodeSekolah' => (string)($db['cbt_admin'][0]['XKodeSekolah'] ?? 'SMP'),
            'XTglBuat' => date('Y-m-d'),
        ];
        $db['cbt_ujian'][] = $row;
        cbtSaveDb($dbFile, $db);
        cbtRespond(['ok' => true, 'ujian' => $row]);
        break;

    case 'toggle_ujian':
        if (!$isStaff) {
            cbtRespond(['error' => 'Akses ditolak.'], 403);
        }
        $urut = (int)($body['Urut'] ?? 0);
        foreach ($db['cbt_ujian'] as &$u) {
            if ((int)($u['Urut'] ?? 0) === $urut) {
                $u['XStatusUjian'] = ($u['XStatusUjian'] ?? '0') === '1' ? '0' : '1';
                break;
            }
        }
        unset($u);
        cbtSaveDb($dbFile, $db);
        cbtRespond(['ok' => true]);
        break;

    case 'reset_peserta':
        if (!$isStaff) {
            cbtRespond(['error' => 'Akses ditolak.'], 403);
        }
        $nomer = trim((string)($body['XNomerUjian'] ?? ''));
        $token = strtoupper(trim((string)($body['XTokenUjian'] ?? '')));
        $removedPeserta = array_values(array_filter(
            $db['cbt_siswa_ujian'] ?? [],
            static fn($su) => ($su['XNomerUjian'] ?? '') === $nomer && strtoupper((string)($su['XTokenUjian'] ?? '')) === $token
        ));
        if (count($removedPeserta) > 0) {
            $cbtArchive('CBT 1 - Reset Peserta', $nomer . ' (' . $token . ')', count($removedPeserta) . ' sesi ujian direset', ['cbt_siswa_ujian' => $removedPeserta]);
        }
        $db['cbt_siswa_ujian'] = array_values(array_filter(
            $db['cbt_siswa_ujian'],
            static fn($su) => !(($su['XNomerUjian'] ?? '') === $nomer && strtoupper((string)($su['XTokenUjian'] ?? '')) === $token)
        ));
        cbtSaveDb($dbFile, $db);
        cbtRespond(['ok' => true]);
        break;

    case 'get_soal':
        if (!$isStaff) {
            cbtRespond(['error' => 'Akses ditolak.'], 403);
        }
        $kodeSoal = trim((string)($_GET['kodeSoal'] ?? ($_GET['XKodeSoal'] ?? '')));
        $kodeUpper = strtoupper($kodeSoal);
        $list = array_values(array_filter(
            $db['cbt_soal'] ?? [],
            static fn($q) => $kodeUpper === '' || strtoupper(trim((string)($q['XKodeSoal'] ?? ''))) === $kodeUpper
        ));
        usort($list, static fn($a, $b) => ((int)($a['XNomerSoal'] ?? 0)) <=> ((int)($b['XNomerSoal'] ?? 0)));
        cbtRespond(['soal' => $list]);
        break;

    case 'save_paketsoal':
        if (!$isStaff) {
            cbtRespond(['error' => 'Akses ditolak.'], 403);
        }
        $kodeSoal = strtoupper(trim((string)($body['XKodeSoal'] ?? '')));
        if ($kodeSoal === '') {
            cbtRespond(['error' => 'Kode bank soal wajib diisi.'], 400);
        }
        foreach (($db['cbt_paketsoal'] ?? []) as $pkExist) {
            if (strtoupper((string)($pkExist['XKodeSoal'] ?? '')) === $kodeSoal) {
                cbtRespond(['error' => 'Kode bank soal sudah digunakan.'], 409);
            }
        }
        $kodeKelasNorm = cbtNormalizeTargetKelas((string)($body['XKodeKelas'] ?? ''));
        if ($kodeKelasNorm === '') {
            cbtRespond(['error' => 'Pilih minimal satu kelas sasaran.'], 400);
        }
        $newPaket = [
            'Urut' => cbtNextId($db['cbt_paketsoal']),
            'XKodeSoal' => $kodeSoal,
            'XPaketSoal' => trim((string)($body['XPaketSoal'] ?? $kodeSoal)),
            'XKodeMapel' => trim((string)($body['XKodeMapel'] ?? '')),
            'XKodeKelas' => $kodeKelasNorm,
            'XLevel' => trim((string)($body['XLevel'] ?? 'ALL')),
            'XKodeJurusan' => trim((string)($body['XKodeJurusan'] ?? 'ALL')) ?: 'ALL',
            'XJumPilihan' => max(2, min(5, (int)($body['XJumPilihan'] ?? 4))),
            'XPersenPil' => max(0, min(100, (int)($body['XPersenPil'] ?? 70))),
            'XPersenEsai' => max(0, min(100, (int)($body['XPersenEsai'] ?? 30))),
            'XAcakSoal' => ($body['XAcakSoal'] ?? 'Y') === 'T' ? 'T' : 'Y',
            'XPilGanda' => 0,
            'XEsai' => 0,
            'XBatasPilGanda' => cbtNormalizeOptionalLimit($body['XBatasPilGanda'] ?? null),
            'XBatasEsai' => cbtNormalizeOptionalLimit($body['XBatasEsai'] ?? null),
            'XTampilPilGanda' => cbtNormalizeOptionalLimit($body['XTampilPilGanda'] ?? null),
            'XTampilEsai' => cbtNormalizeOptionalLimit($body['XTampilEsai'] ?? null),
            'XJumSoal' => 0,
            'JumUjian' => 0,
            'XSetId' => '2026/2027',
            'XTglBuat' => date('Y-m-d'),
            'XKodeSekolah' => (string)($db['cbt_admin'][0]['XKodeSekolah'] ?? 'SMP'),
            'XStatusSoal' => (($body['XStatusSoal'] ?? 'Y') === 'T' || ($body['XStatusSoal'] ?? 'Y') === 'N') ? 'N' : 'Y',
        ];
        $db['cbt_paketsoal'][] = $newPaket;
        cbtSaveDb($dbFile, $db);
        cbtRespond(['ok' => true, 'paket' => $newPaket]);
        break;

    case 'delete_paketsoal':
        if (!$isStaff) {
            cbtRespond(['error' => 'Akses ditolak.'], 403);
        }
        $urut = (int)($body['Urut'] ?? 0);
        $removedPaket = [];
        $targetKode = '';
        foreach (($db['cbt_paketsoal'] ?? []) as $pkItem) {
            if ((int)($pkItem['Urut'] ?? 0) === $urut) {
                $removedPaket[] = $pkItem;
                $targetKode = (string)($pkItem['XKodeSoal'] ?? '');
                break;
            }
        }
        $removedSoal = $targetKode !== ''
            ? array_values(array_filter($db['cbt_soal'] ?? [], static fn($s) => (string)($s['XKodeSoal'] ?? '') === $targetKode))
            : [];
        if (count($removedPaket) > 0) {
            $pkTitle = trim((string)($removedPaket[0]['XPaketSoal'] ?? ($targetKode !== '' ? $targetKode : 'Paket #' . $urut)));
            $cbtArchive(
                'CBT 1 - Paket Soal',
                $pkTitle,
                'Kode: ' . $targetKode . ' (' . count($removedSoal) . ' butir soal)',
                ['cbt_paketsoal' => $removedPaket, 'cbt_soal' => $removedSoal]
            );
        }
        $db['cbt_paketsoal'] = array_values(array_filter(
            $db['cbt_paketsoal'] ?? [],
            static fn($p) => (int)($p['Urut'] ?? 0) !== $urut
        ));
        if ($targetKode !== '') {
            $db['cbt_soal'] = array_values(array_filter(
                $db['cbt_soal'] ?? [],
                static fn($s) => (string)($s['XKodeSoal'] ?? '') !== $targetKode
            ));
        }
        cbtSaveDb($dbFile, $db);
        cbtRespond(['ok' => true]);
        break;

    case 'save_soal':
        if (!$isStaff) {
            cbtRespond(['error' => 'Akses ditolak.'], 403);
        }
        $urut = (int)($body['Urut'] ?? 0);
        $kodeSoal = trim((string)($body['XKodeSoal'] ?? ''));
        $tanya = trim((string)($body['XTanya'] ?? ''));
        if ($kodeSoal === '' || $tanya === '') {
            cbtRespond(['error' => 'Paket soal dan teks pertanyaan wajib diisi.'], 400);
        }
        $gambarTanya = normalizeMediaUrl((string)($body['XGambarTanya'] ?? ''));
        $audioTanya = normalizeMediaUrl((string)($body['XAudioTanya'] ?? ''));
        $videoTanya = normalizeMediaUrl((string)($body['XVideoTanya'] ?? ''));
        if (!cbtIsSafeMediaUrl($gambarTanya) || !cbtIsSafeMediaUrl($audioTanya) || !cbtIsSafeMediaUrl($videoTanya)) {
            cbtRespond(['error' => 'URL media tidak valid atau tidak aman.'], 400);
        }
        $imgOpts = [];
        for ($oi = 1; $oi <= 5; $oi++) {
            $optImgVal = normalizeMediaUrl((string)($body['XGambarJawab' . $oi] ?? ''));
            if (!cbtIsSafeMediaUrl($optImgVal)) {
                cbtRespond(['error' => 'URL gambar pilihan jawaban tidak valid.'], 400);
            }
            $imgOpts[$oi] = $optImgVal;
        }
        $jenis = (int)($body['XJenisSoal'] ?? 1) === 2 ? 2 : 1;
        $savedRow = null;
        if ($urut > 0) {
            foreach ($db['cbt_soal'] as &$sRow) {
                if ((int)($sRow['Urut'] ?? 0) === $urut) {
                    $oldJenis = (int)($sRow['XJenisSoal'] ?? 1) === 2 ? 2 : 1;
                    $kodeTarget = (string)($sRow['XKodeSoal'] ?? $kodeSoal);
                    if ($jenis !== $oldJenis) {
                        $paketCheck = null;
                        foreach (($db['cbt_paketsoal'] ?? []) as $pkChk) {
                            if (strtoupper(trim((string)($pkChk['XKodeSoal'] ?? ''))) === strtoupper(trim($kodeTarget))) {
                                $paketCheck = $pkChk;
                                break;
                            }
                        }
                        if ($paketCheck) {
                            $cntSame = 0;
                            foreach (($db['cbt_soal'] ?? []) as $sChk) {
                                if ((int)($sChk['Urut'] ?? 0) !== $urut && strtoupper(trim((string)($sChk['XKodeSoal'] ?? ''))) === strtoupper(trim($kodeTarget))) {
                                    $jChk = (int)($sChk['XJenisSoal'] ?? 1) === 2 ? 2 : 1;
                                    if ($jChk === $jenis) $cntSame++;
                                }
                            }
                            if ($jenis === 1) {
                                $lim = cbtNormalizeOptionalLimit($paketCheck['XBatasPilGanda'] ?? null);
                                if ($lim !== null && $cntSame >= $lim) {
                                    cbtRespond(['error' => 'Batas soal Pilihan Ganda yang terbuat sudah tercapai (maksimal ' . $lim . ' soal).'], 400);
                                }
                            } else {
                                $lim = cbtNormalizeOptionalLimit($paketCheck['XBatasEsai'] ?? null);
                                if ($lim !== null && $cntSame >= $lim) {
                                    cbtRespond(['error' => 'Batas soal Isian / Esai yang terbuat sudah tercapai (maksimal ' . $lim . ' soal).'], 400);
                                }
                            }
                        }
                    }
                    $sRow['XJenisSoal'] = $jenis;
                    $sRow['XTanya'] = $tanya;
                    $sRow['XJawab1'] = $jenis === 1 ? (string)($body['XJawab1'] ?? '') : '';
                    $sRow['XJawab2'] = $jenis === 1 ? (string)($body['XJawab2'] ?? '') : '';
                    $sRow['XJawab3'] = $jenis === 1 ? (string)($body['XJawab3'] ?? '') : '';
                    $sRow['XJawab4'] = $jenis === 1 ? (string)($body['XJawab4'] ?? '') : '';
                    $sRow['XJawab5'] = $jenis === 1 ? (string)($body['XJawab5'] ?? '') : '';
                    for ($oi = 1; $oi <= 5; $oi++) {
                        $sRow['XGambarJawab' . $oi] = $jenis === 1 ? $imgOpts[$oi] : '';
                    }
                    $sRow['XKunciJawaban'] = $jenis === 1 ? (string)($body['XKunciJawaban'] ?? '1') : '';
                    $sRow['XAcakSoal'] = ($body['XAcakSoal'] ?? 'A') === 'T' ? 'T' : 'A';
                    $sRow['XAcakOpsi'] = ($body['XAcakOpsi'] ?? 'Y') === 'T' ? 'T' : 'Y';
                    $sRow['XGambarTanya'] = $gambarTanya;
                    $sRow['XAudioTanya'] = $audioTanya;
                    $sRow['XVideoTanya'] = $videoTanya;
                    $kodeSoal = $kodeTarget;
                    $savedRow = $sRow;
                    break;
                }
            }
            unset($sRow);
        }
        if ($savedRow === null) {
            $maxNo = 0;
            $cntPg = 0;
            $cntEsai = 0;
            foreach (($db['cbt_soal'] ?? []) as $sExisting) {
                if (strtoupper(trim((string)($sExisting['XKodeSoal'] ?? ''))) === strtoupper(trim($kodeSoal))) {
                    $maxNo = max($maxNo, (int)($sExisting['XNomerSoal'] ?? 0));
                    if ((int)($sExisting['XJenisSoal'] ?? 1) === 2) $cntEsai++; else $cntPg++;
                }
            }
            $paketFound = null;
            foreach (($db['cbt_paketsoal'] ?? []) as $pkItem) {
                if (strtoupper(trim((string)($pkItem['XKodeSoal'] ?? ''))) === strtoupper(trim($kodeSoal))) {
                    $paketFound = $pkItem;
                    break;
                }
            }
            if ($paketFound) {
                if ($jenis === 1) {
                    $limPg = cbtNormalizeOptionalLimit($paketFound['XBatasPilGanda'] ?? null);
                    if ($limPg !== null && $cntPg >= $limPg) {
                        cbtRespond(['error' => 'Batas soal Pilihan Ganda yang terbuat untuk paket ini sudah tercapai (maksimal ' . $limPg . ' soal).'], 400);
                    }
                } else {
                    $limEs = cbtNormalizeOptionalLimit($paketFound['XBatasEsai'] ?? null);
                    if ($limEs !== null && $cntEsai >= $limEs) {
                        cbtRespond(['error' => 'Batas soal Isian / Esai yang terbuat untuk paket ini sudah tercapai (maksimal ' . $limEs . ' soal).'], 400);
                    }
                }
            }
            $savedRow = [
                'Urut' => cbtNextId($db['cbt_soal']),
                'XKodeMapel' => (string)($body['XKodeMapel'] ?? ($paketFound['XKodeMapel'] ?? '')),
                'XKodeSoal' => $kodeSoal,
                'XJenisSoal' => $jenis,
                'XKodeKelas' => (string)($body['XKodeKelas'] ?? ($paketFound['XKodeKelas'] ?? 'ALL')),
                'XLevel' => (string)($body['XLevel'] ?? ($paketFound['XLevel'] ?? 'ALL')),
                'XNomerSoal' => (int)($body['XNomerSoal'] ?? ($maxNo + 1)),
                'XRagu' => '',
                'XTanya' => $tanya,
                'XAudioTanya' => $audioTanya,
                'XVideoTanya' => $videoTanya,
                'XGambarTanya' => $gambarTanya,
                'XJawab1' => $jenis === 1 ? (string)($body['XJawab1'] ?? '') : '',
                'XJawab2' => $jenis === 1 ? (string)($body['XJawab2'] ?? '') : '',
                'XJawab3' => $jenis === 1 ? (string)($body['XJawab3'] ?? '') : '',
                'XJawab4' => $jenis === 1 ? (string)($body['XJawab4'] ?? '') : '',
                'XJawab5' => $jenis === 1 ? (string)($body['XJawab5'] ?? '') : '',
                'XGambarJawab1' => $jenis === 1 ? $imgOpts[1] : '',
                'XGambarJawab2' => $jenis === 1 ? $imgOpts[2] : '',
                'XGambarJawab3' => $jenis === 1 ? $imgOpts[3] : '',
                'XGambarJawab4' => $jenis === 1 ? $imgOpts[4] : '',
                'XGambarJawab5' => $jenis === 1 ? $imgOpts[5] : '',
                'XKunciJawaban' => $jenis === 1 ? (string)($body['XKunciJawaban'] ?? '1') : '',
                'XKategori' => (int)($body['XKategori'] ?? 1),
                'XAcakSoal' => ($body['XAcakSoal'] ?? 'A') === 'T' ? 'T' : 'A',
                'XAcakOpsi' => ($body['XAcakOpsi'] ?? 'Y') === 'T' ? 'T' : 'Y',
                'XKodeSekolah' => (string)($db['cbt_admin'][0]['XKodeSekolah'] ?? 'SMP'),
            ];
            $db['cbt_soal'][] = $savedRow;
        }
        cbtRecalcPaketCounts($db, $kodeSoal);
        cbtSaveDb($dbFile, $db);
        cbtRespond(['ok' => true, 'soal' => $savedRow]);
        break;

    case 'delete_soal':
        if (!$isStaff) {
            cbtRespond(['error' => 'Akses ditolak.'], 403);
        }
        $urut = (int)($body['Urut'] ?? 0);
        $targetKode = '';
        $removedSoal = [];
        foreach (($db['cbt_soal'] ?? []) as $sItem) {
            if ((int)($sItem['Urut'] ?? 0) === $urut) {
                $removedSoal[] = $sItem;
                $targetKode = (string)($sItem['XKodeSoal'] ?? '');
                break;
            }
        }
        if (count($removedSoal) > 0) {
            $cbtArchive(
                'CBT 1 - Butir Soal',
                'Soal #' . ($removedSoal[0]['XNomerSoal'] ?? $urut) . ' (' . $targetKode . ')',
                mb_substr(trim(strip_tags((string)($removedSoal[0]['XTanya'] ?? ''))), 0, 120),
                ['cbt_soal' => $removedSoal]
            );
        }
        $db['cbt_soal'] = array_values(array_filter(
            $db['cbt_soal'] ?? [],
            static fn($s) => (int)($s['Urut'] ?? 0) !== $urut
        ));
        if ($targetKode !== '') {
            cbtRecalcPaketCounts($db, $targetKode);
        }
        cbtSaveDb($dbFile, $db);
        cbtRespond(['ok' => true]);
        break;

    case 'import_soal':
        if (!$isStaff) {
            cbtRespond(['error' => 'Akses ditolak.'], 403);
        }
        $kodeSoal = trim((string)($body['XKodeSoal'] ?? ''));
        $items = is_array($body['items'] ?? null) ? $body['items'] : [];
        if ($kodeSoal === '' || count($items) === 0) {
            cbtRespond(['error' => 'Kode paket soal dan data butir soal wajib diisi.'], 400);
        }
        $paketFound = null;
        foreach (($db['cbt_paketsoal'] ?? []) as $pkItem) {
            if (($pkItem['XKodeSoal'] ?? '') === $kodeSoal) {
                $paketFound = $pkItem;
                break;
            }
        }
        $nextNo = 1;
        $cntPgImp = 0;
        $cntEsaiImp = 0;
        foreach (($db['cbt_soal'] ?? []) as $sExisting) {
            if (strtoupper(trim((string)($sExisting['XKodeSoal'] ?? ''))) === strtoupper(trim($kodeSoal))) {
                $nextNo = max($nextNo, ((int)($sExisting['XNomerSoal'] ?? 0)) + 1);
                if ((int)($sExisting['XJenisSoal'] ?? 1) === 2) $cntEsaiImp++; else $cntPgImp++;
            }
        }
        $limitPgImp = $paketFound ? cbtNormalizeOptionalLimit($paketFound['XBatasPilGanda'] ?? null) : null;
        $limitEsaiImp = $paketFound ? cbtNormalizeOptionalLimit($paketFound['XBatasEsai'] ?? null) : null;
        $pgRem = $limitPgImp !== null ? max(0, $limitPgImp - $cntPgImp) : null;
        $esaiRem = $limitEsaiImp !== null ? max(0, $limitEsaiImp - $cntEsaiImp) : null;
        $sanitizeMedia = static function ($val): string {
            $u = normalizeMediaUrl(trim((string)$val));
            return ($u !== '' && cbtIsSafeMediaUrl($u)) ? $u : '';
        };
        $insertedCount = 0;
        $skippedByLimit = 0;
        foreach ($items as $it) {
            if (!is_array($it)) {
                continue;
            }
            $tanya = trim((string)($it['XTanya'] ?? ''));
            if ($tanya === '') {
                continue;
            }
            $jenis = (int)($it['XJenisSoal'] ?? 1) === 2 ? 2 : 1;
            if ($jenis === 1 && $pgRem !== null) {
                if ($pgRem <= 0) {
                    $skippedByLimit++;
                    continue;
                }
                $pgRem--;
            } elseif ($jenis === 2 && $esaiRem !== null) {
                if ($esaiRem <= 0) {
                    $skippedByLimit++;
                    continue;
                }
                $esaiRem--;
            }
            $reqNo = (int)($it['XNomerSoal'] ?? 0);
            $nomer = $reqNo > 0 ? $reqNo : $nextNo;
            $nextNo = max($nextNo, $nomer) + 1;
            $db['cbt_soal'][] = [
                'Urut' => cbtNextId($db['cbt_soal']),
                'XKodeMapel' => (string)($it['XKodeMapel'] ?? ($paketFound['XKodeMapel'] ?? '')),
                'XKodeSoal' => $kodeSoal,
                'XJenisSoal' => $jenis,
                'XKodeKelas' => (string)($it['XKodeKelas'] ?? ($paketFound['XKodeKelas'] ?? 'ALL')),
                'XLevel' => (string)($it['XLevel'] ?? ($paketFound['XLevel'] ?? 'ALL')),
                'XNomerSoal' => $nomer,
                'XRagu' => '',
                'XTanya' => $tanya,
                'XAudioTanya' => $sanitizeMedia($it['XAudioTanya'] ?? ''),
                'XVideoTanya' => $sanitizeMedia($it['XVideoTanya'] ?? ''),
                'XGambarTanya' => $sanitizeMedia($it['XGambarTanya'] ?? ''),
                'XJawab1' => $jenis === 1 ? (string)($it['XJawab1'] ?? '') : '',
                'XJawab2' => $jenis === 1 ? (string)($it['XJawab2'] ?? '') : '',
                'XJawab3' => $jenis === 1 ? (string)($it['XJawab3'] ?? '') : '',
                'XJawab4' => $jenis === 1 ? (string)($it['XJawab4'] ?? '') : '',
                'XJawab5' => $jenis === 1 ? (string)($it['XJawab5'] ?? '') : '',
                'XGambarJawab1' => $jenis === 1 ? $sanitizeMedia($it['XGambarJawab1'] ?? '') : '',
                'XGambarJawab2' => $jenis === 1 ? $sanitizeMedia($it['XGambarJawab2'] ?? '') : '',
                'XGambarJawab3' => $jenis === 1 ? $sanitizeMedia($it['XGambarJawab3'] ?? '') : '',
                'XGambarJawab4' => $jenis === 1 ? $sanitizeMedia($it['XGambarJawab4'] ?? '') : '',
                'XGambarJawab5' => $jenis === 1 ? $sanitizeMedia($it['XGambarJawab5'] ?? '') : '',
                'XKunciJawaban' => $jenis === 1 ? (string)($it['XKunciJawaban'] ?? '1') : '',
                'XKategori' => (int)($it['XKategori'] ?? 1),
                'XAcakSoal' => ($it['XAcakSoal'] ?? 'A') === 'T' ? 'T' : 'A',
                'XAcakOpsi' => ($it['XAcakOpsi'] ?? 'Y') === 'T' ? 'T' : 'Y',
                'XKodeSekolah' => (string)($db['cbt_admin'][0]['XKodeSekolah'] ?? 'SMP'),
            ];
            $insertedCount++;
        }
        if ($insertedCount === 0 && $skippedByLimit > 0) {
            cbtRespond(['error' => 'Batas soal terbuat pada paket ' . $kodeSoal . ' sudah penuh (PG maks: ' . ($limitPgImp ?? 'tanpa batas') . ', Isian maks: ' . ($limitEsaiImp ?? 'tanpa batas') . ').'], 400);
        }
        cbtRecalcPaketCounts($db, $kodeSoal);
        cbtSaveDb($dbFile, $db);
        cbtRespond(['ok' => true, 'insertedCount' => $insertedCount, 'skippedByLimit' => $skippedByLimit]);
        break;

    case 'analisa':
        if (!$isStaff) {
            cbtRespond(['error' => 'Akses ditolak.'], 403);
        }
        $kodeSoal = trim((string)($_GET['kodeSoal'] ?? ''));
        $kodeKelas = trim((string)($_GET['kodeKelas'] ?? ''));
        cbtRespond(['rows' => cbtBuildAnalisaRows($db, $kodeSoal, $kodeKelas)]);
        break;

    case 'save_berita_acara_petugas':
        if (!$isStaff) {
            cbtRespond(['error' => 'Akses ditolak.'], 403);
        }
        $proktorName = trim((string)($body['proktorName'] ?? ''));
        $proktorNip = trim((string)($body['proktorNip'] ?? ''));
        $pengawasName = trim((string)($body['pengawasName'] ?? ''));
        $pengawasNip = trim((string)($body['pengawasNip'] ?? ''));
        $ujianUrut = isset($body['ujianUrut']) ? (int)$body['ujianUrut'] : 0;

        if (isset($db['cbt_admin'][0]) && is_array($db['cbt_admin'][0])) {
            $db['cbt_admin'][0]['XAdmin'] = $proktorName;
            $db['cbt_admin'][0]['XNIPAdmin'] = $proktorNip;
            $db['cbt_admin'][0]['XPengawas'] = $pengawasName;
            $db['cbt_admin'][0]['XNIPPengawas'] = $pengawasNip;
        }
        $updatedUjian = null;
        if ($ujianUrut > 0) {
            foreach ($db['cbt_ujian'] as &$u) {
                if ((int)($u['Urut'] ?? 0) === $ujianUrut) {
                    $u['XPengawas'] = $pengawasName;
                    $u['XNIPPengawas'] = $pengawasNip;
                    $updatedUjian = $u;
                    break;
                }
            }
            unset($u);
        }
        cbtSaveDb($dbFile, $db);
        cbtRespond([
            'ok' => true,
            'school' => $db['cbt_admin'][0] ?? null,
            'ujian' => $updatedUjian,
        ]);
        break;

    case 'delete_kelas':
        if (!$isStaff) cbtRespond(['error' => 'Akses ditolak.'], 403);
        $urut = (int)($body['Urut'] ?? 0);
        $removed = array_values(array_filter($db['cbt_kelas'] ?? [], static fn($k) => (int)($k['Urut'] ?? 0) === $urut));
        if (count($removed) > 0) {
            $cbtArchive('CBT 1 - Kelas', (string)($removed[0]['XNamaKelas'] ?? ($removed[0]['XKodeKelas'] ?? 'Kelas #' . $urut)), 'Kode: ' . (string)($removed[0]['XKodeKelas'] ?? '-'), ['cbt_kelas' => $removed]);
        }
        $db['cbt_kelas'] = array_values(array_filter($db['cbt_kelas'] ?? [], static fn($k) => (int)($k['Urut'] ?? 0) !== $urut));
        cbtSaveDb($dbFile, $db);
        cbtRespond(['ok' => true]);
        break;

    case 'save_mapel':
        if (!$isStaff) cbtRespond(['error' => 'Akses ditolak.'], 403);
        $kode = strtoupper(trim((string)($body['XKodeMapel'] ?? '')));
        $nama = trim((string)($body['XNamaMapel'] ?? ''));
        if ($kode === '' || $nama === '') cbtRespond(['error' => 'Kode dan nama mata pelajaran wajib diisi.'], 400);
        $row = [
            'Urut' => cbtNextId($db['cbt_mapel']),
            'XKodeKelas' => trim((string)($body['XKodeKelas'] ?? 'ALL')),
            'XKodeMapel' => $kode,
            'XNamaMapel' => $nama,
            'XPersenUH' => (int)($body['XPersenUH'] ?? 70),
            'XPersenUTS' => (int)($body['XPersenUTS'] ?? 10),
            'XPersenUAS' => (int)($body['XPersenUAS'] ?? 20),
            'XKKM' => (int)($body['XKKM'] ?? 75),
            'XMapelAgama' => ((string)($body['XMapelAgama'] ?? 'N')) === 'Y' ? 'Y' : 'N',
            'XKodeSekolah' => (string)($db['cbt_admin'][0]['XKodeSekolah'] ?? 'SMP'),
        ];
        $db['cbt_mapel'][] = $row;
        cbtSaveDb($dbFile, $db);
        cbtRespond(['ok' => true, 'mapel' => $row]);
        break;

    case 'delete_mapel':
        if (!$isStaff) cbtRespond(['error' => 'Akses ditolak.'], 403);
        $urut = (int)($body['Urut'] ?? 0);
        $removed = array_values(array_filter($db['cbt_mapel'] ?? [], static fn($m) => (int)($m['Urut'] ?? 0) === $urut));
        if (count($removed) > 0) {
            $cbtArchive('CBT 1 - Mapel', (string)($removed[0]['XNamaMapel'] ?? ($removed[0]['XKodeMapel'] ?? 'Mapel #' . $urut)), 'Kode: ' . (string)($removed[0]['XKodeMapel'] ?? '-'), ['cbt_mapel' => $removed]);
        }
        $db['cbt_mapel'] = array_values(array_filter($db['cbt_mapel'] ?? [], static fn($m) => (int)($m['Urut'] ?? 0) !== $urut));
        cbtSaveDb($dbFile, $db);
        cbtRespond(['ok' => true]);
        break;

    case 'delete_siswa':
        if (!$isStaff) cbtRespond(['error' => 'Akses ditolak.'], 403);
        $urut = (int)($body['Urut'] ?? 0);
        $removed = array_values(array_filter($db['cbt_siswa'] ?? [], static fn($s) => (int)($s['Urut'] ?? 0) === $urut));
        if (count($removed) > 0) {
            $cbtArchive('CBT 1 - Siswa', (string)($removed[0]['XNamaSiswa'] ?? ($removed[0]['XNomerUjian'] ?? 'Siswa #' . $urut)), 'No. Ujian: ' . (string)($removed[0]['XNomerUjian'] ?? '-'), ['cbt_siswa' => $removed]);
        }
        $db['cbt_siswa'] = array_values(array_filter($db['cbt_siswa'] ?? [], static fn($s) => (int)($s['Urut'] ?? 0) !== $urut));
        cbtSaveDb($dbFile, $db);
        cbtRespond(['ok' => true]);
        break;

    case 'generate_nomer_siswa':
        if (!$isStaff) cbtRespond(['error' => 'Akses ditolak.'], 403);
        $prefix = strtoupper(trim((string)($body['prefix'] ?? 'U-26-')));
        $startNumber = max(1, min(99999, (int)($body['startNumber'] ?? 1)));
        $digits = max(2, min(6, (int)($body['digits'] ?? 3)));
        $mode = ((string)($body['mode'] ?? 'global')) === 'per_kelas' ? 'per_kelas' : 'global';
        $sortByRaw = (string)($body['sortBy'] ?? 'kelas_nama');
        $sortBy = in_array($sortByRaw, ['nama', 'nis', 'kelas_nama'], true) ? $sortByRaw : 'kelas_nama';
        $targetKelas = trim((string)($body['targetKelas'] ?? 'ALL'));

        $compactClassCode = static function (string $rawKelas): string {
            $cleaned = strtoupper(trim($rawKelas !== '' ? $rawKelas : 'UMUM'));
            $cleaned = preg_replace('/\b(MERDEKA|KELAS|KLS|REGULER|UNGGULAN)\b/u', '', $cleaned);
            $cleaned = preg_replace('/[^A-Z0-9]/', '', (string)$cleaned);
            return $cleaned !== '' ? $cleaned : 'UMUM';
        };

        $isTarget = static function (array $s) use ($targetKelas): bool {
            if ($targetKelas === '' || strtoupper($targetKelas) === 'ALL') {
                return true;
            }
            return strtoupper(trim((string)($s['XKodeKelas'] ?? ''))) === strtoupper($targetKelas);
        };

        $allSiswa = is_array($db['cbt_siswa'] ?? null) ? $db['cbt_siswa'] : [];
        $targets = array_values(array_filter($allSiswa, $isTarget));
        if (count($targets) === 0) {
            cbtRespond(['error' => 'Tidak ada peserta yang sesuai dengan kelas pilihan.'], 400);
        }

        usort($targets, static function (array $a, array $b) use ($sortBy): int {
            if ($sortBy === 'nama') {
                return strnatcasecmp((string)($a['XNamaSiswa'] ?? ''), (string)($b['XNamaSiswa'] ?? ''));
            }
            if ($sortBy === 'nis') {
                return strnatcasecmp((string)($a['XNIK'] ?? ''), (string)($b['XNIK'] ?? ''));
            }
            $cmpKelas = strnatcasecmp((string)($a['XKodeKelas'] ?? ''), (string)($b['XKodeKelas'] ?? ''));
            if ($cmpKelas !== 0) return $cmpKelas;
            return strnatcasecmp((string)($a['XNamaSiswa'] ?? ''), (string)($b['XNamaSiswa'] ?? ''));
        });

        $usedNumbers = [];
        foreach ($allSiswa as $sRow) {
            if (!$isTarget($sRow)) {
                $existingNo = strtoupper(trim((string)($sRow['XNomerUjian'] ?? '')));
                if ($existingNo !== '') {
                    $usedNumbers[$existingNo] = true;
                }
            }
        }

        $classCounters = [];
        $globalSeq = $startNumber;
        $renameMap = [];
        $newNomerByUrut = [];

        foreach ($targets as $stu) {
            $clsKey = strtoupper(trim((string)($stu['XKodeKelas'] ?? 'UMUM')));
            $candidate = '';
            if ($mode === 'per_kelas') {
                $slug = $compactClassCode((string)($stu['XKodeKelas'] ?? 'UMUM'));
                $seq = $classCounters[$clsKey] ?? $startNumber;
                do {
                    $candidate = $prefix . $slug . '-' . str_pad((string)$seq, $digits, '0', STR_PAD_LEFT);
                    $seq++;
                } while (isset($usedNumbers[strtoupper($candidate)]));
                $classCounters[$clsKey] = $seq;
            } else {
                do {
                    $candidate = $prefix . str_pad((string)$globalSeq, $digits, '0', STR_PAD_LEFT);
                    $globalSeq++;
                } while (isset($usedNumbers[strtoupper($candidate)]));
            }
            $usedNumbers[strtoupper($candidate)] = true;
            $urutKey = (int)($stu['Urut'] ?? 0);
            $newNomerByUrut[$urutKey] = $candidate;
            $oldNomer = trim((string)($stu['XNomerUjian'] ?? ''));
            if ($oldNomer !== '' && $oldNomer !== $candidate) {
                $renameMap[$oldNomer] = $candidate;
            }
        }

        foreach ($db['cbt_siswa'] as &$sRef) {
            $uKey = (int)($sRef['Urut'] ?? 0);
            if (isset($newNomerByUrut[$uKey])) {
                $sRef['XNomerUjian'] = $newNomerByUrut[$uKey];
            }
        }
        unset($sRef);

        if (count($renameMap) > 0) {
            foreach ($db['cbt_siswa_ujian'] as &$suRef) {
                $old = trim((string)($suRef['XNomerUjian'] ?? ''));
                if ($old !== '' && isset($renameMap[$old])) {
                    $suRef['XNomerUjian'] = $renameMap[$old];
                }
            }
            unset($suRef);

            foreach ($db['cbt_jawaban'] as &$jRef) {
                $oldN = trim((string)($jRef['XNomerUjian'] ?? ''));
                $oldU = trim((string)($jRef['XUserJawab'] ?? ''));
                if ($oldN !== '' && isset($renameMap[$oldN])) {
                    $jRef['XNomerUjian'] = $renameMap[$oldN];
                }
                if ($oldU !== '' && isset($renameMap[$oldU])) {
                    $jRef['XUserJawab'] = $renameMap[$oldU];
                }
            }
            unset($jRef);

            foreach ($db['cbt_nilai'] as &$nRef) {
                $old = trim((string)($nRef['XNomerUjian'] ?? ''));
                if ($old !== '' && isset($renameMap[$old])) {
                    $nRef['XNomerUjian'] = $renameMap[$old];
                }
            }
            unset($nRef);
        }

        cbtSaveDb($dbFile, $db);
        cbtRespond(['ok' => true, 'updatedCount' => count($newNomerByUrut), 'siswa' => $db['cbt_siswa']]);
        break;

    case 'save_file':
        if (!$isStaff) cbtRespond(['error' => 'Akses ditolak.'], 403);
        $namaFile = trim((string)($body['XNamaFile'] ?? ''));
        if ($namaFile === '') cbtRespond(['error' => 'Nama file wajib diisi.'], 400);
        $row = [
            'Urut' => cbtNextId($db['cbt_upload_file']),
            'XNamaFile' => $namaFile,
            'XFolder' => trim((string)($body['XFolder'] ?? 'pictures')) ?: 'pictures',
            'XCreated' => date('Y-m-d'),
        ];
        $db['cbt_upload_file'][] = $row;
        cbtSaveDb($dbFile, $db);
        cbtRespond(['ok' => true, 'file' => $row]);
        break;

    case 'update_file':
        if (!$isStaff) cbtRespond(['error' => 'Akses ditolak.'], 403);
        $urut = (int)($body['Urut'] ?? 0);
        $namaFile = trim((string)($body['XNamaFile'] ?? ''));
        if ($urut <= 0 || $namaFile === '') cbtRespond(['error' => 'Data file pengganti tidak valid.'], 400);
        $folder = trim((string)($body['XFolder'] ?? 'pictures')) ?: 'pictures';
        $found = null;
        foreach ($db['cbt_upload_file'] as &$fItem) {
            if ((int)($fItem['Urut'] ?? 0) === $urut) {
                $fItem['XNamaFile'] = $namaFile;
                $fItem['XFolder'] = $folder;
                $fItem['XCreated'] = date('Y-m-d');
                $found = $fItem;
                break;
            }
        }
        unset($fItem);
        if ($found === null) cbtRespond(['error' => 'File pendukung tidak ditemukan.'], 404);
        cbtSaveDb($dbFile, $db);
        cbtRespond(['ok' => true, 'file' => $found]);
        break;

    case 'delete_file':
        if (!$isStaff) cbtRespond(['error' => 'Akses ditolak.'], 403);
        $urut = (int)($body['Urut'] ?? 0);
        $removed = array_values(array_filter($db['cbt_upload_file'] ?? [], static fn($f) => (int)($f['Urut'] ?? 0) === $urut));
        if (count($removed) > 0) {
            $cbtArchive('CBT 1 - File Soal', (string)($removed[0]['XNamaFile'] ?? 'File #' . $urut), 'Kategori: ' . (string)($removed[0]['XKategori'] ?? '-'), ['cbt_upload_file' => $removed]);
        }
        $db['cbt_upload_file'] = array_values(array_filter($db['cbt_upload_file'] ?? [], static fn($f) => (int)($f['Urut'] ?? 0) !== $urut));
        cbtSaveDb($dbFile, $db);
        cbtRespond(['ok' => true]);
        break;

    case 'save_tugas':
        if (!$isStaff) cbtRespond(['error' => 'Akses ditolak.'], 403);
        $nik = trim((string)($body['XNIK'] ?? ''));
        if ($nik === '') cbtRespond(['error' => 'NIS / Nomor induk wajib diisi.'], 400);
        $kodeKelas = trim((string)($body['XKodeKelas'] ?? 'ALL'));
        $level = 'ALL';
        foreach (($db['cbt_kelas'] ?? []) as $kItem) {
            if (($kItem['XKodeKelas'] ?? '') === $kodeKelas) {
                $level = (string)($kItem['XKodeLevel'] ?? 'ALL');
                break;
            }
        }
        $row = [
            'Urut' => cbtNextId($db['cbt_tugas']),
            'XLevel' => $level,
            'XNIK' => $nik,
            'XKodeMapel' => trim((string)($body['XKodeMapel'] ?? '')),
            'XKodeKelas' => $kodeKelas,
            'XKodeJurusan' => 'UMUM',
            'XSemester' => max(1, (int)($body['XSemester'] ?? 1)),
            'XSetId' => (string)($db['cbt_setid'][0]['XKodeAY'] ?? '2026/2027'),
            'XNilaiTugas' => (float)($body['XNilaiTugas'] ?? 0),
        ];
        $db['cbt_tugas'][] = $row;
        cbtSaveDb($dbFile, $db);
        cbtRespond(['ok' => true, 'tugas' => $row]);
        break;

    case 'delete_tugas':
        if (!$isStaff) cbtRespond(['error' => 'Akses ditolak.'], 403);
        $urut = (int)($body['Urut'] ?? 0);
        $removed = array_values(array_filter($db['cbt_tugas'] ?? [], static fn($t) => (int)($t['Urut'] ?? 0) === $urut));
        if (count($removed) > 0) {
            $cbtArchive('CBT 1 - Tugas', 'Tugas ' . (string)($removed[0]['XKodeMapel'] ?? '') . ' (' . (string)($removed[0]['XNIK'] ?? $urut) . ')', 'Kelas: ' . (string)($removed[0]['XKodeKelas'] ?? '-'), ['cbt_tugas' => $removed]);
        }
        $db['cbt_tugas'] = array_values(array_filter($db['cbt_tugas'] ?? [], static fn($t) => (int)($t['Urut'] ?? 0) !== $urut));
        cbtSaveDb($dbFile, $db);
        cbtRespond(['ok' => true]);
        break;

    case 'delete_ujian':
        if (!$isStaff) cbtRespond(['error' => 'Akses ditolak.'], 403);
        $urut = (int)($body['Urut'] ?? 0);
        $removed = array_values(array_filter($db['cbt_ujian'] ?? [], static fn($u) => (int)($u['Urut'] ?? 0) === $urut));
        if (count($removed) > 0) {
            $cbtArchive('CBT 1 - Jadwal Ujian', (string)($removed[0]['XKodeSoal'] ?? 'Ujian #' . $urut), 'Token: ' . (string)($removed[0]['XTokenUjian'] ?? '-'), ['cbt_ujian' => $removed]);
        }
        $db['cbt_ujian'] = array_values(array_filter($db['cbt_ujian'] ?? [], static fn($u) => (int)($u['Urut'] ?? 0) !== $urut));
        cbtSaveDb($dbFile, $db);
        cbtRespond(['ok' => true]);
        break;

    case 'regenerate_token':
        if (!$isStaff) cbtRespond(['error' => 'Akses ditolak.'], 403);
        $urut = (int)($body['Urut'] ?? 0);
        $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ';
        $token = '';
        for ($i = 0; $i < 5; $i++) {
            $token .= $chars[random_int(0, strlen($chars) - 1)];
        }
        foreach ($db['cbt_ujian'] as &$u) {
            if ((int)($u['Urut'] ?? 0) === $urut) {
                $u['XTokenUjian'] = $token;
                break;
            }
        }
        unset($u);
        cbtSaveDb($dbFile, $db);
        cbtRespond(['ok' => true, 'token' => $token]);
        break;

    case 'clear_peserta':
        if (!$isStaff) cbtRespond(['error' => 'Akses ditolak.'], 403);
        $removedPeserta = array_values($db['cbt_siswa_ujian'] ?? []);
        if (count($removedPeserta) > 0) {
            $cbtArchive('CBT 1 - Status Peserta', 'Kosongkan Status Peserta (' . count($removedPeserta) . ' peserta)', count($removedPeserta) . ' sesi ujian dikosongkan', ['cbt_siswa_ujian' => $removedPeserta]);
        }
        $db['cbt_siswa_ujian'] = [];
        cbtSaveDb($dbFile, $db);
        cbtRespond(['ok' => true]);
        break;

    case 'finish_peserta':
        if (!$isStaff) cbtRespond(['error' => 'Akses ditolak.'], 403);
        $nomer = trim((string)($body['XNomerUjian'] ?? ''));
        $token = strtoupper(trim((string)($body['XTokenUjian'] ?? '')));
        foreach ($db['cbt_siswa_ujian'] as &$su) {
            if (($su['XNomerUjian'] ?? '') === $nomer && strtoupper((string)($su['XTokenUjian'] ?? '')) === $token) {
                $su['XStatusUjian'] = '9';
                $su['XSelesaiUjian'] = date('H:i:s');
                $su['XLastUpdate'] = date('Y-m-d H:i:s');
            }
        }
        unset($su);
        cbtSaveDb($dbFile, $db);
        cbtRespond(['ok' => true]);
        break;

    case 'get_jawaban':
        if (!$isStaff) cbtRespond(['error' => 'Akses ditolak.'], 403);
        $nomer = trim((string)($_GET['nomerUjian'] ?? ''));
        $token = strtoupper(trim((string)($_GET['token'] ?? '')));
        $rows = [];
        foreach (($db['cbt_jawaban'] ?? []) as $j) {
            $owner = (string)($j['XUserJawab'] ?? ($j['XNomerUjian'] ?? ''));
            if ($owner === $nomer && strtoupper((string)($j['XTokenUjian'] ?? '')) === $token) {
                $soalObj = null;
                foreach (($db['cbt_soal'] ?? []) as $q) {
                    if (($q['XKodeSoal'] ?? '') === ($j['XKodeSoal'] ?? '') && (int)($q['XNomerSoal'] ?? 0) === (int)($j['XNomerSoal'] ?? 0)) {
                        $soalObj = $q;
                        break;
                    }
                }
                $j['soal'] = $soalObj;
                $rows[] = $j;
            }
        }
        usort($rows, static fn($a, $b) => ((int)($a['Urut'] ?? 0)) <=> ((int)($b['Urut'] ?? 0)));
        cbtRespond(['rows' => $rows]);
        break;

    case 'save_nilai_esai':
        if (!$isStaff) cbtRespond(['error' => 'Akses ditolak.'], 403);
        $urutan = (int)($body['Urutan'] ?? 0);
        $nilaiEsai = max(0, min(100, (float)($body['nilaiEsai'] ?? 0)));
        $targetOwner = '';
        $targetToken = '';
        $targetKodeSoal = '';
        foreach ($db['cbt_jawaban'] as &$j) {
            if ((int)($j['Urutan'] ?? 0) === $urutan) {
                $j['XNilaiEsai'] = $nilaiEsai;
                $targetOwner = (string)($j['XUserJawab'] ?? ($j['XNomerUjian'] ?? ''));
                $targetToken = strtoupper((string)($j['XTokenUjian'] ?? ''));
                $targetKodeSoal = (string)($j['XKodeSoal'] ?? '');
                break;
            }
        }
        unset($j);
        if ($targetOwner !== '' && $targetToken !== '') {
            $esaiSum = 0.0;
            $esaiCount = 0;
            foreach (($db['cbt_jawaban'] ?? []) as $jCheck) {
                $owner = (string)($jCheck['XUserJawab'] ?? ($jCheck['XNomerUjian'] ?? ''));
                if ($owner === $targetOwner && strtoupper((string)($jCheck['XTokenUjian'] ?? '')) === $targetToken && (int)($jCheck['XJenisSoal'] ?? 1) === 2) {
                    $esaiSum += (float)($jCheck['XNilaiEsai'] ?? 0);
                    $esaiCount++;
                }
            }
            $avgEsai = $esaiCount > 0 ? round($esaiSum / $esaiCount, 2) : 0;
            $persenPil = 100;
            $persenEsai = 0;
            foreach (($db['cbt_paketsoal'] ?? []) as $pk) {
                if (($pk['XKodeSoal'] ?? '') === $targetKodeSoal) {
                    $persenPil = (float)($pk['XPersenPil'] ?? 100);
                    $persenEsai = (float)($pk['XPersenEsai'] ?? 0);
                    break;
                }
            }
            foreach ($db['cbt_nilai'] as &$nlRow) {
                if (($nlRow['XNomerUjian'] ?? '') === $targetOwner && strtoupper((string)($nlRow['XTokenUjian'] ?? '')) === $targetToken) {
                    $scorePg = (float)($nlRow['XNilai'] ?? 0);
                    $nlRow['XEsai'] = $avgEsai;
                    $nlRow['XTotalNilai'] = $esaiCount > 0 && $persenEsai > 0
                        ? round(($scorePg * $persenPil) / 100 + ($avgEsai * $persenEsai) / 100, 2)
                        : ($esaiCount > 0 ? round(($scorePg + $avgEsai) / 2, 2) : $scorePg);
                    break;
                }
            }
            unset($nlRow);
        }
        cbtSaveDb($dbFile, $db);
        cbtRespond(['ok' => true]);
        break;

    case 'save_kelas':
        if (!$isStaff) cbtRespond(['error' => 'Akses ditolak.'], 403);
        $kode = trim((string)($body['XKodeKelas'] ?? ''));
        $nama = trim((string)($body['XNamaKelas'] ?? $kode));
        if ($kode === '') cbtRespond(['error' => 'Kode kelas wajib diisi.'], 400);
        $row = [
            'Urut' => cbtNextId($db['cbt_kelas']),
            'XKodeLevel' => trim((string)($body['XKodeLevel'] ?? 'ALL')) ?: 'ALL',
            'XNamaKelas' => $nama,
            'XKodeJurusan' => trim((string)($body['XKodeJurusan'] ?? 'UMUM')) ?: 'UMUM',
            'XKodeKelas' => $kode,
            'XStatusKelas' => '1',
            'XKodeSekolah' => (string)($db['cbt_admin'][0]['XKodeSekolah'] ?? 'SMP'),
        ];
        $db['cbt_kelas'][] = $row;
        cbtSaveDb($dbFile, $db);
        cbtRespond(['ok' => true, 'kelas' => $row]);
        break;

    case 'update_mapel':
        if (!$isStaff) cbtRespond(['error' => 'Akses ditolak.'], 403);
        $urut = (int)($body['Urut'] ?? 0);
        $updated = null;
        foreach ($db['cbt_mapel'] as &$m) {
            if ((int)($m['Urut'] ?? 0) === $urut) {
                if (isset($body['XNamaMapel'])) $m['XNamaMapel'] = trim((string)$body['XNamaMapel']);
                if (isset($body['XPersenUH'])) $m['XPersenUH'] = max(0, min(100, (int)$body['XPersenUH']));
                if (isset($body['XPersenUTS'])) $m['XPersenUTS'] = max(0, min(100, (int)$body['XPersenUTS']));
                if (isset($body['XPersenUAS'])) $m['XPersenUAS'] = max(0, min(100, (int)$body['XPersenUAS']));
                if (isset($body['XKKM'])) $m['XKKM'] = max(0, min(100, (int)$body['XKKM']));
                $updated = $m;
                break;
            }
        }
        unset($m);
        if (!$updated) cbtRespond(['error' => 'Mata pelajaran tidak ditemukan.'], 404);
        cbtSaveDb($dbFile, $db);
        cbtRespond(['ok' => true, 'mapel' => $updated]);
        break;

    case 'save_siswa':
        if (!$isStaff) cbtRespond(['error' => 'Akses ditolak.'], 403);
        $urut = (int)($body['Urut'] ?? 0);
        if ($urut > 0) {
            $updated = null;
            foreach ($db['cbt_siswa'] as &$sw) {
                if ((int)($sw['Urut'] ?? 0) === $urut) {
                    if (isset($body['XNamaSiswa']) && trim((string)$body['XNamaSiswa']) !== '') {
                        $sw['XNamaSiswa'] = trim((string)$body['XNamaSiswa']);
                    }
                    if (isset($body['XPassword']) && trim((string)$body['XPassword']) !== '') {
                        $sw['XPassword'] = trim((string)$body['XPassword']);
                    }
                    if (isset($body['XSesi'])) $sw['XSesi'] = max(1, (int)$body['XSesi']);
                    if (isset($body['XRuang'])) $sw['XRuang'] = trim((string)$body['XRuang']) ?: 'RUANG-1';
                    $updated = $sw;
                    break;
                }
            }
            unset($sw);
            if (!$updated) cbtRespond(['error' => 'Peserta tidak ditemukan.'], 404);
            cbtSaveDb($dbFile, $db);
            cbtRespond(['ok' => true, 'siswa' => $updated]);
        }
        $nomer = trim((string)($body['XNomerUjian'] ?? ''));
        $nama = trim((string)($body['XNamaSiswa'] ?? ''));
        if ($nomer === '' || $nama === '') cbtRespond(['error' => 'Nomor ujian dan nama siswa wajib diisi.'], 400);
        $row = [
            'Urut' => cbtNextId($db['cbt_siswa']),
            'XNomerUjian' => $nomer,
            'XNIK' => trim((string)($body['XNIK'] ?? $nomer)) ?: $nomer,
            'XKodeJurusan' => 'UMUM',
            'XNamaSiswa' => $nama,
            'XKodeKelas' => trim((string)($body['XKodeKelas'] ?? 'UMUM')) ?: 'UMUM',
            'XKodeLevel' => trim((string)($body['XKodeLevel'] ?? 'ALL')) ?: 'ALL',
            'XJenisKelamin' => strtoupper((string)($body['XJenisKelamin'] ?? 'L')) === 'P' ? 'P' : 'L',
            'XPassword' => trim((string)($body['XPassword'] ?? '123456')) ?: '123456',
            'XFoto' => 'nouser.png',
            'XAgama' => trim((string)($body['XAgama'] ?? 'ISLAM')) ?: 'ISLAM',
            'XSetId' => (string)($db['cbt_setid'][0]['XKodeAY'] ?? '2026/2027'),
            'XSesi' => max(1, (int)($body['XSesi'] ?? 1)),
            'XRuang' => trim((string)($body['XRuang'] ?? 'RUANG-1')) ?: 'RUANG-1',
            'XKodeSekolah' => (string)($db['cbt_admin'][0]['XKodeSekolah'] ?? 'SMP'),
            'XPilihan' => '',
        ];
        $db['cbt_siswa'][] = $row;
        cbtSaveDb($dbFile, $db);
        cbtRespond(['ok' => true, 'siswa' => $row]);
        break;

    case 'update_paketsoal':
        if (!$isStaff) cbtRespond(['error' => 'Akses ditolak.'], 403);
        $urut = (int)($body['Urut'] ?? 0);
        $updated = null;
        foreach ($db['cbt_paketsoal'] as &$pk) {
            if ((int)($pk['Urut'] ?? 0) === $urut) {
                if (isset($body['XPaketSoal'])) $pk['XPaketSoal'] = trim((string)$body['XPaketSoal']);
                if (isset($body['XKodeMapel'])) $pk['XKodeMapel'] = trim((string)$body['XKodeMapel']);
                if (isset($body['XKodeKelas'])) {
                    $kodeKelasNorm = cbtNormalizeTargetKelas((string)$body['XKodeKelas']);
                    if ($kodeKelasNorm === '') {
                        cbtRespond(['error' => 'Pilih minimal satu kelas sasaran.'], 400);
                    }
                    $pk['XKodeKelas'] = $kodeKelasNorm;
                }
                if (isset($body['XLevel'])) $pk['XLevel'] = trim((string)$body['XLevel']);
                if (array_key_exists('XBatasPilGanda', $body)) $pk['XBatasPilGanda'] = cbtNormalizeOptionalLimit($body['XBatasPilGanda']);
                if (array_key_exists('XBatasEsai', $body)) $pk['XBatasEsai'] = cbtNormalizeOptionalLimit($body['XBatasEsai']);
                if (array_key_exists('XTampilPilGanda', $body)) $pk['XTampilPilGanda'] = cbtNormalizeOptionalLimit($body['XTampilPilGanda']);
                if (array_key_exists('XTampilEsai', $body)) $pk['XTampilEsai'] = cbtNormalizeOptionalLimit($body['XTampilEsai']);
                if (isset($body['XPersenPil'])) $pk['XPersenPil'] = max(0, min(100, (int)$body['XPersenPil']));
                if (isset($body['XPersenEsai'])) $pk['XPersenEsai'] = max(0, min(100, (int)$body['XPersenEsai']));
                if (isset($body['XJumPilihan'])) $pk['XJumPilihan'] = max(2, min(5, (int)$body['XJumPilihan']));
                if (isset($body['XAcakSoal'])) $pk['XAcakSoal'] = ($body['XAcakSoal'] === 'T') ? 'T' : 'Y';
                if (isset($body['XStatusSoal'])) $pk['XStatusSoal'] = ($body['XStatusSoal'] === 'T' || $body['XStatusSoal'] === 'N') ? 'N' : 'Y';
                if (isset($body['XKodeJurusan'])) $pk['XKodeJurusan'] = trim((string)$body['XKodeJurusan']) ?: 'ALL';
                $updated = $pk;
                break;
            }
        }
        unset($pk);
        if (!$updated) cbtRespond(['error' => 'Paket soal tidak ditemukan.'], 404);
        cbtSaveDb($dbFile, $db);
        cbtRespond(['ok' => true, 'paket' => $updated]);
        break;

    case 'update_ujian':
        if (!$isStaff) cbtRespond(['error' => 'Akses ditolak.'], 403);
        $urut = (int)($body['Urut'] ?? 0);
        $updated = null;
        foreach ($db['cbt_ujian'] as &$u) {
            if ((int)($u['Urut'] ?? 0) === $urut) {
                if (isset($body['XKodeUjian'])) $u['XKodeUjian'] = trim((string)$body['XKodeUjian']);
                if (isset($body['XLevel']) && trim((string)$body['XLevel']) !== '') $u['XLevel'] = trim((string)$body['XLevel']);
                if (array_key_exists('XKodeKelas', $body)) $u['XKodeKelas'] = cbtNormalizeTargetKelas($body['XKodeKelas'], (string)($u['XKodeKelas'] ?? 'ALL'));
                $hasSchedUpdate = isset($body['XTglUjian']) || isset($body['XJamUjian']) || isset($body['XTglSelesai']) || isset($body['XBatasMasuk']);
                if ($hasSchedUpdate) {
                    $startDate = cbtNormalizeDateIso($body['XTglUjian'] ?? ($u['XTglUjian'] ?? ''), date('Y-m-d'));
                    $startTime = cbtNormalizeTimeHms($body['XJamUjian'] ?? ($u['XJamUjian'] ?? ''), '07:00:00');
                    $endDateRaw = isset($body['XTglSelesai']) && trim((string)$body['XTglSelesai']) !== ''
                        ? $body['XTglSelesai']
                        : (($u['XTglSelesai'] ?? '') !== '' ? $u['XTglSelesai'] : $startDate);
                    $endDate = cbtNormalizeDateIso($endDateRaw, $startDate);
                    $endTime = cbtNormalizeTimeHms($body['XBatasMasuk'] ?? ($u['XBatasMasuk'] ?? ''), '23:59:00');
                    if ("{$endDate} {$endTime}" < "{$startDate} {$startTime}") {
                        cbtRespond(['error' => 'Tanggal dan waktu akhir tidak boleh lebih awal dari tanggal dan waktu mulai.'], 400);
                    }
                    $u['XTglUjian'] = $startDate;
                    $u['XJamUjian'] = $startTime;
                    $u['XTglSelesai'] = $endDate;
                    $u['XBatasMasuk'] = $endTime;
                }
                if (isset($body['XLamaUjian'])) $u['XLamaUjian'] = trim((string)$body['XLamaUjian']);
                if (isset($body['XSesi'])) $u['XSesi'] = max(1, (int)$body['XSesi']);
                if (isset($body['XJumPilihan'])) $u['XJumPilihan'] = max(2, min(5, (int)$body['XJumPilihan']));
                if (isset($body['XAcakSoal'])) $u['XAcakSoal'] = strtoupper((string)$body['XAcakSoal']) === 'T' ? 'T' : 'Y';
                if (isset($body['XStatusUjian'])) $u['XStatusUjian'] = ((string)$body['XStatusUjian'] === '1') ? '1' : '0';
                $updated = $u;
                break;
            }
        }
        unset($u);
        if (!$updated) cbtRespond(['error' => 'Jadwal ujian tidak ditemukan.'], 404);
        cbtSaveDb($dbFile, $db);
        cbtRespond(['ok' => true, 'ujian' => $updated]);
        break;

    case 'delete_nilai':
        if (!$isStaff) cbtRespond(['error' => 'Akses ditolak.'], 403);
        $urut = (int)($body['Urut'] ?? 0);
        $removed = array_values(array_filter(
            $db['cbt_nilai'] ?? [],
            static fn($n) => (int)($n['Urut'] ?? 0) === $urut
        ));
        if (count($removed) > 0) {
            $cbtArchive('CBT 1 - Hasil Nilai', (string)($removed[0]['XNomerUjian'] ?? 'Nilai #' . $urut) . ' (' . (string)($removed[0]['XKodeMapel'] ?? '-') . ')', 'Kelas: ' . (string)($removed[0]['XKodeKelas'] ?? '-'), ['cbt_nilai' => $removed]);
        }
        $db['cbt_nilai'] = array_values(array_filter(
            $db['cbt_nilai'] ?? [],
            static fn($n) => (int)($n['Urut'] ?? 0) !== $urut
        ));
        cbtSaveDb($dbFile, $db);
        cbtRespond(['ok' => true]);
        break;

    case 'delete_all_nilai':
        if (!$isStaff) cbtRespond(['error' => 'Akses ditolak.'], 403);
        $kodeKelas = trim((string)($body['kodeKelas'] ?? ''));
        $existingNilai = is_array($db['cbt_nilai'] ?? null) ? $db['cbt_nilai'] : [];
        $before = count($existingNilai);
        if ($kodeKelas !== '') {
            $targetUpper = strtoupper($kodeKelas);
            $removedNilai = array_values(array_filter(
                $existingNilai,
                static fn($n) => strtoupper(trim((string)($n['XKodeKelas'] ?? ''))) === $targetUpper
            ));
            if (count($removedNilai) > 0) {
                $cbtArchive('CBT 1 - Hasil Nilai', 'Hapus Nilai Kelas ' . $kodeKelas . ' (' . count($removedNilai) . ' data)', 'Kelas: ' . $kodeKelas, ['cbt_nilai' => $removedNilai]);
            }
            $db['cbt_nilai'] = array_values(array_filter(
                $existingNilai,
                static fn($n) => strtoupper(trim((string)($n['XKodeKelas'] ?? ''))) !== $targetUpper
            ));
        } else {
            if (count($existingNilai) > 0) {
                $cbtArchive('CBT 1 - Hasil Nilai', 'Hapus Semua Nilai (' . count($existingNilai) . ' data)', 'Seluruh hasil ujian CBT 1', ['cbt_nilai' => $existingNilai]);
            }
            $db['cbt_nilai'] = [];
        }
        $deletedCount = $before - count($db['cbt_nilai']);
        cbtSaveDb($dbFile, $db);
        cbtRespond(['ok' => true, 'deletedCount' => $deletedCount]);
        break;

    case 'upload_media':
        if (!$isStaff) cbtRespond(['error' => 'Akses ditolak.'], 403);
        if (empty($_FILES['file']) || !is_array($_FILES['file'])) {
            cbtRespond(['error' => 'Berkas media tidak ditemukan.'], 400);
        }
        $up = $_FILES['file'];
        if (($up['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            cbtRespond(['error' => 'Gagal mengunggah berkas (kode error: ' . (int)$up['error'] . ').'], 400);
        }
        $tmpPath = (string)($up['tmp_name'] ?? '');
        $origName = (string)($up['name'] ?? 'media');
        $fileSize = (int)($up['size'] ?? 0);
        $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
        $allowedExt = [
            'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png',
            'webp' => 'image/webp', 'gif' => 'image/gif',
            'mp3' => 'audio/mpeg', 'wav' => 'audio/wav', 'ogg' => 'audio/ogg',
            'mp4' => 'video/mp4', 'webm' => 'video/webm',
        ];
        if (!isset($allowedExt[$ext])) {
            cbtRespond(['error' => 'Format file tidak didukung. Gunakan JPG, PNG, WEBP, GIF, MP3, WAV, OGG, MP4, atau WEBM.'], 400);
        }
        $maxBytes = in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true) ? 5 * 1024 * 1024 : 15 * 1024 * 1024;
        if ($fileSize <= 0 || $fileSize > $maxBytes) {
            cbtRespond(['error' => 'Ukuran file melebihi batas maksimal (' . ($maxBytes / (1024 * 1024)) . ' MB).'], 400);
        }
        $mime = function_exists('mime_content_type') ? (string)@mime_content_type($tmpPath) : $allowedExt[$ext];
        if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true) && stripos($mime, 'image/') !== 0) {
            cbtRespond(['error' => 'Isi berkas bukan gambar yang valid.'], 400);
        }
        $folder = in_array($ext, ['mp3', 'wav', 'ogg'], true) ? 'audio' : (in_array($ext, ['mp4', 'webm'], true) ? 'video' : 'pictures');
        $targetDir = __DIR__ . '/assets/cbt_media/' . $folder;
        if (!is_dir($targetDir) && !@mkdir($targetDir, 0755, true) && !is_dir($targetDir)) {
            cbtRespond(['error' => 'Gagal membuat folder penyimpanan media CBT.'], 500);
        }
        $htFile = __DIR__ . '/assets/cbt_media/.htaccess';
        if (!is_file($htFile)) {
            @file_put_contents($htFile, "Options -Indexes\n<FilesMatch \"\\.(php|phtml|php5|php7|phar|htaccess)$\">\n  Require all denied\n</FilesMatch>\n");
        }
        $safeBase = preg_replace('/[^a-zA-Z0-9_-]+/', '_', pathinfo($origName, PATHINFO_FILENAME));
        $safeBase = trim((string)$safeBase, '_');
        if ($safeBase === '') $safeBase = 'cbt';
        $finalName = substr($safeBase, 0, 40) . '_' . bin2hex(random_bytes(5)) . '.' . $ext;
        $destPath = $targetDir . '/' . $finalName;
        if (!move_uploaded_file($tmpPath, $destPath)) {
            cbtRespond(['error' => 'Gagal menyimpan berkas media ke server.'], 500);
        }
        $relUrl = 'assets/cbt_media/' . $folder . '/' . $finalName;
        $db['cbt_upload_file'][] = [
            'Urut' => cbtNextId($db['cbt_upload_file']),
            'XNamaFile' => $relUrl,
            'XFolder' => $folder,
            'XCreated' => date('Y-m-d'),
        ];
        cbtSaveDb($dbFile, $db);
        cbtRespond(['ok' => true, 'url' => $relUrl, 'filename' => $finalName, 'folder' => $folder]);
        break;

    case 'export_cbt':
        if (!$isStaff) cbtRespond(['error' => 'Akses ditolak.'], 403);
        header('Content-Disposition: attachment; filename="backup_cbt_' . date('Y-m-d') . '.json"');
        echo json_encode($db, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;

    default:
        cbtRespond(['error' => 'Aksi tidak dikenali.'], 400);
}
