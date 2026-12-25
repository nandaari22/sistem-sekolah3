<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/repository.php';
require_once __DIR__ . '/trash_backup.php';

function cbtNormalizeDb(array $raw): array
{
    return sksdNormalizeCbtDatabase($raw);
}

function cbtIsValidParticipant(string $nomer, string $nama): bool
{
    $n = strtolower(trim($nomer));
    $nm = strtolower(trim($nama));
    if ($n === '' || $n === 'admin' || $nm === 'admin') {
        return false;
    }
    if (preg_match('/^u01[35]$/', $n) || preg_match('/^u01[35]$/', $nm)) {
        return false;
    }
    return true;
}

function cbtNormalizeTargetKelas($raw, string $fallback = 'ALL'): string
{
    $parts = is_array($raw)
        ? array_map(static fn($x) => trim((string)$x), $raw)
        : array_map('trim', preg_split('/[,;]+/', (string)$raw) ?: []);
    $cleaned = [];
    $seen = [];
    foreach ($parts as $part) {
        if ($part === '') {
            continue;
        }
        $upper = strtoupper($part);
        if ($upper === 'ALL' || $upper === 'SEMUA') {
            return 'ALL';
        }
        if (!isset($seen[$upper])) {
            $seen[$upper] = true;
            $cleaned[] = $part;
        }
    }
    return count($cleaned) > 0 ? implode(', ', $cleaned) : $fallback;
}

function cbtExamMatchesStudentKelas(string $examKelas, string $studentKelas): bool
{
    $raw = trim($examKelas);
    if ($raw === '') {
        return true;
    }
    $student = strtoupper(trim($studentKelas));
    $tokens = array_filter(array_map(static fn($x) => strtoupper(trim($x)), preg_split('/[,;]+/', $raw) ?: []));
    if (count($tokens) === 0 || in_array('ALL', $tokens, true) || in_array('SEMUA', $tokens, true)) {
        return true;
    }
    return $student !== '' && in_array($student, $tokens, true);
}

function cbtLoadDb(string $path): array
{
    return sksdReadCbtDatabaseFile($path);
}

function cbtSaveDb(string $path, array $db): void
{
    sksdWriteCbtDatabaseFile($db, $path);
}

function cbtNextId(array $rows, string $field = 'Urut'): int
{
    $max = 0;
    foreach ($rows as $r) {
        $u = (int)($r[$field] ?? 0);
        if ($u > $max) {
            $max = $u;
        }
    }
    return $max + 1;
}

function cbtIsSafeMediaUrl(string $raw): bool
{
    $s = trim($raw);
    if ($s === '') {
        return true;
    }
    if (preg_match('/^(javascript|vbscript|file):/i', $s)) {
        return false;
    }
    if (stripos($s, 'data:') === 0) {
        return (bool)preg_match('/^data:(image\/(png|jpeg|jpg|webp|gif)|audio\/(mpeg|mp3|wav|ogg)|video\/(mp4|webm|ogg));base64,/i', $s);
    }
    return true;
}

function cbtSlugMapelCode(string $name, int $idx): string
{
    $cleaned = substr((string)preg_replace('/[^A-Z0-9]+/', '', strtoupper($name)), 0, 6);
    return ($cleaned !== '' ? $cleaned : 'MAPEL') . str_pad((string)($idx + 1), 2, '0', STR_PAD_LEFT);
}

function cbtGenerateToken(int $len = 5): string
{
    $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ';
    $maxIdx = strlen($chars) - 1;
    $token = '';
    for ($i = 0; $i < $len; $i++) {
        $token .= $chars[random_int(0, $maxIdx)];
    }
    return $token;
}

function cbtResolveOwnStudentNomer(array $db, array $user): ?string
{
    $studentId = trim((string)($user['studentId'] ?? ''));
    $nisCandidate = trim((string)($user['username'] ?? ''));
    $nameCandidate = trim((string)($user['name'] ?? ''));

    if ($studentId !== '') {
        try {
            $master = SchoolRepository::getStateForSections(['students']);
            foreach (($master['students'] ?? []) as $st) {
                if ((string)($st['id'] ?? '') === $studentId) {
                    $nisCandidate = trim((string)($st['nis'] ?? $nisCandidate));
                    $nameCandidate = trim((string)($st['name'] ?? $nameCandidate));
                    break;
                }
            }
        } catch (Throwable $e) {
            // Fallback ke data sesi
        }
    }

    $nisLower = strtolower($nisCandidate);
    $nameLower = strtolower($nameCandidate);
    if ($nisLower !== '') {
        foreach (($db['cbt_siswa'] ?? []) as $s) {
            if (
                strtolower(trim((string)($s['XNomerUjian'] ?? ''))) === $nisLower
                || strtolower(trim((string)($s['XNIK'] ?? ''))) === $nisLower
            ) {
                return (string)$s['XNomerUjian'];
            }
        }
    }
    if ($nameLower !== '') {
        foreach (($db['cbt_siswa'] ?? []) as $s) {
            if (strtolower(trim((string)($s['XNamaSiswa'] ?? ''))) === $nameLower) {
                return (string)$s['XNomerUjian'];
            }
        }
    }
    return $nisCandidate !== '' ? $nisCandidate : null;
}

function cbtNormalizeOptionalLimit($raw): ?int
{
    if ($raw === null || $raw === '') {
        return null;
    }
    if (!is_numeric($raw)) {
        return null;
    }
    $num = (int)floor((float)$raw);
    return $num >= 0 ? $num : null;
}

function cbtNormalizeDateIso($raw, string $fallback = ''): string
{
    $s = trim((string)($raw ?? ''));
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $s)) {
        return $s;
    }
    return $fallback !== '' ? $fallback : date('Y-m-d');
}

function cbtNormalizeTimeHms($raw, string $fallback = '07:00:00'): string
{
    $s = trim((string)$raw);
    if ($s === '') {
        return $fallback;
    }
    if (!preg_match('/^(\d{1,2}):(\d{2})(?::(\d{2}))?$/', $s, $m)) {
        return $fallback;
    }
    $hh = str_pad((string)min(23, max(0, (int)$m[1])), 2, '0', STR_PAD_LEFT);
    $mm = str_pad((string)min(59, max(0, (int)$m[2])), 2, '0', STR_PAD_LEFT);
    $ss = str_pad((string)min(59, max(0, isset($m[3]) ? (int)$m[3] : 0)), 2, '0', STR_PAD_LEFT);
    return "{$hh}:{$mm}:{$ss}";
}

function cbtToTimeInputVal($raw, string $fallback = '07:00'): string
{
    if (preg_match('/^(\d{1,2}):(\d{2})/', trim((string)$raw), $m)) {
        return str_pad((string)min(23, max(0, (int)$m[1])), 2, '0', STR_PAD_LEFT)
            . ':' . str_pad((string)min(59, max(0, (int)$m[2])), 2, '0', STR_PAD_LEFT);
    }
    return $fallback;
}

function cbtFormatDateIdShort(string $iso): string
{
    if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', trim($iso), $m)) {
        return "{$m[3]}/{$m[2]}/{$m[1]}";
    }
    return $iso;
}

function cbtEvaluateExamSchedule(array $exam): array
{
    $today = date('Y-m-d');
    $startDate = cbtNormalizeDateIso($exam['XTglUjian'] ?? '', $today);
    $startTime = cbtNormalizeTimeHms($exam['XJamUjian'] ?? '', '00:00:00');
    $endDate = cbtNormalizeDateIso(($exam['XTglSelesai'] ?? '') !== '' ? $exam['XTglSelesai'] : $startDate, $startDate);
    $endTime = cbtNormalizeTimeHms($exam['XBatasMasuk'] ?? '', '23:59:00');

    if (($exam['XStatusUjian'] ?? '0') !== '1') {
        return [
            'state' => 'inactive',
            'startDate' => $startDate,
            'startTime' => $startTime,
            'endDate' => $endDate,
            'endTime' => $endTime,
            'message' => 'Jadwal ujian belum diaktifkan.',
        ];
    }

    $nowKey = date('Y-m-d H:i:s');
    $startKey = "{$startDate} {$startTime}";
    $endKey = "{$endDate} {$endTime}";

    if ($nowKey < $startKey) {
        return [
            'state' => 'upcoming',
            'startDate' => $startDate,
            'startTime' => $startTime,
            'endDate' => $endDate,
            'endTime' => $endTime,
            'message' => 'Ujian belum dimulai. Jadwal dibuka mulai ' . cbtFormatDateIdShort($startDate) . ' pukul ' . substr($startTime, 0, 5) . '.',
        ];
    }
    if ($nowKey > $endKey) {
        return [
            'state' => 'ended',
            'startDate' => $startDate,
            'startTime' => $startTime,
            'endDate' => $endDate,
            'endTime' => $endTime,
            'message' => 'Waktu jadwal ujian telah berakhir pada ' . cbtFormatDateIdShort($endDate) . ' pukul ' . substr($endTime, 0, 5) . '.',
        ];
    }

    return [
        'state' => 'open',
        'startDate' => $startDate,
        'startTime' => $startTime,
        'endDate' => $endDate,
        'endTime' => $endTime,
        'message' => '',
    ];
}

function cbtGetUjianScheduleBadge(array $u): array
{
    if (($u['XStatusUjian'] ?? '0') !== '1') {
        return ['label' => 'Selesai / Nonaktif', 'cls' => 'text-slate-400', 'state' => 'inactive'];
    }
    $sched = cbtEvaluateExamSchedule($u);
    if ($sched['state'] === 'upcoming') {
        return ['label' => 'Aktif · Belum Mulai', 'cls' => 'text-amber-700', 'state' => 'upcoming'];
    }
    if ($sched['state'] === 'ended') {
        return ['label' => 'Aktif · Jadwal Berakhir', 'cls' => 'text-rose-600', 'state' => 'ended'];
    }
    return ['label' => 'Aktif · Dibuka', 'cls' => 'text-emerald-700', 'state' => 'open'];
}

function cbtRecalcPaketCounts(array &$db, string $kodeSoal): void
{
    $targetUpper = strtoupper(trim($kodeSoal));
    if ($targetUpper === '') {
        return;
    }
    $pgCount = 0;
    $esCount = 0;
    foreach (($db['cbt_soal'] ?? []) as $sCountRow) {
        if (strtoupper(trim((string)($sCountRow['XKodeSoal'] ?? ''))) === $targetUpper) {
            if ((int)($sCountRow['XJenisSoal'] ?? 1) === 2) {
                $esCount++;
            } else {
                $pgCount++;
            }
        }
    }
    foreach ($db['cbt_paketsoal'] as &$pkItem) {
        if (strtoupper(trim((string)($pkItem['XKodeSoal'] ?? ''))) === $targetUpper) {
            $pkItem['XPilGanda'] = $pgCount;
            $pkItem['XEsai'] = $esCount;
            $pkItem['XJumSoal'] = $pgCount + $esCount;
            $pkItem['JumUjian'] = $pgCount + $esCount;
            break;
        }
    }
    unset($pkItem);
}

function cbtSyncMaster(string $dbFile, array &$db, bool $forceSave = false): array
{
    try {
        $master = SchoolRepository::getStateForSections(['classes', 'students', 'subjectItems', 'subjects', 'stsSettings', 'loginSettings', 'academicYears']);
    } catch (Throwable $e) {
        return [
            'kelas' => count($db['cbt_kelas'] ?? []),
            'mapel' => count($db['cbt_mapel'] ?? []),
            'siswa' => count($db['cbt_siswa'] ?? []),
        ];
    }
    $stsSettings = is_array($master['stsSettings'] ?? null) ? $master['stsSettings'] : SchoolRepository::defaultStsSettings();
    $loginSettings = is_array($master['loginSettings'] ?? null) ? $master['loginSettings'] : [];
    $kopLines = is_array($stsSettings['kopLines'] ?? null) ? $stsSettings['kopLines'] : [];
    $line4Text = (string)($kopLines['line4']['text'] ?? '');
    $npsn = '';
    if (preg_match('/[0-9]{6,12}/', $line4Text, $m)) {
        $npsn = $m[0];
    }
    $schoolCode = $npsn !== '' ? $npsn : (string)($db['cbt_admin'][0]['XKodeSekolah'] ?? 'SMP');
    $activeSetId = (string)($master['activeAcademicYear'] ?? '2026/2027');
    $today = date('Y-m-d');

    $adminChanged = false;
    if (isset($db['cbt_admin'][0]) && is_array($db['cbt_admin'][0])) {
        $adm = $db['cbt_admin'][0];
        $schoolName = trim((string)($stsSettings['schoolName'] ?? ($loginSettings['schoolName'] ?? ($adm['XSekolah'] ?? 'SMP NEGERI 4 TULUNGAGUNG'))));
        $schoolAddr = trim((string)($stsSettings['schoolAddress'] ?? ($kopLines['line5']['text'] ?? ($adm['XAlamat'] ?? ''))));
        $schoolLogo = trim((string)($loginSettings['logoUrl'] ?? ''));
        if ($schoolLogo === '') {
            $schoolLogo = trim((string)($loginSettings['websiteLogoUrl'] ?? ''));
        }
        if ($schoolLogo === '') {
            $schoolLogo = trim((string)($stsSettings['logoRight'] ?? ''));
        }
        if ($schoolLogo === '') {
            $schoolLogo = trim((string)($stsSettings['logoLeft'] ?? ''));
        }
        $nextAdm = $adm;
        $nextAdm['XSekolah'] = $schoolName !== '' ? $schoolName : $adm['XSekolah'];
        $nextAdm['XAlamat'] = $schoolAddr;
        $nextAdm['XKepSek'] = trim((string)($stsSettings['principalName'] ?? ($adm['XKepSek'] ?? '')));
        $nextAdm['XNIPKepsek'] = trim((string)($stsSettings['principalNip'] ?? ($adm['XNIPKepsek'] ?? '')));
        $nextAdm['XKodeSekolah'] = $schoolCode;
        if ($schoolLogo !== '') {
            $nextAdm['XLogo'] = $schoolLogo;
        }
        if ($nextAdm !== $adm) {
            $db['cbt_admin'][0] = $nextAdm;
            $adminChanged = true;
        }
    }

    $classes = is_array($master['classes'] ?? null) ? $master['classes'] : [];
    $students = is_array($master['students'] ?? null) ? $master['students'] : [];
    $subjectItems = is_array($master['subjectItems'] ?? null) ? $master['subjectItems'] : [];
    $subjects = is_array($master['subjects'] ?? null) ? $master['subjects'] : [];

    $classById = [];
    $nextKelas = [];
    foreach ($classes as $idx => $c) {
        $cid = (string)($c['id'] ?? '');
        $cname = trim((string)($c['name'] ?? ''));
        if ($cid !== '') {
            $classById[$cid] = $c;
        }
        $nextKelas[] = [
            'Urut' => $idx + 1,
            'XKodeLevel' => trim((string)($c['gradeLevel'] ?? 'ALL')) ?: 'ALL',
            'XNamaKelas' => $cname,
            'XKodeJurusan' => 'UMUM',
            'XKodeKelas' => $cname,
            'XStatusKelas' => '1',
            'XKodeSekolah' => $schoolCode,
        ];
    }

    $nextMapel = [];
    if (count($subjectItems) > 0) {
        foreach ($subjectItems as $idx => $s) {
            $sname = trim((string)($s['name'] ?? ''));
            $scode = strtoupper(trim((string)($s['code'] ?? '')));
            if ($scode === '') {
                $scode = cbtSlugMapelCode($sname, $idx);
            }
            $nextMapel[] = [
                'Urut' => $idx + 1,
                'XKodeKelas' => 'ALL',
                'XKodeMapel' => $scode,
                'XNamaMapel' => $sname,
                'XPersenUH' => 70,
                'XPersenUTS' => 10,
                'XPersenUAS' => 20,
                'XKKM' => (int)($s['kkm'] ?? 75),
                'XMapelAgama' => 'N',
                'XKodeSekolah' => $schoolCode,
                'XTglBuat' => $today,
            ];
        }
    } elseif (count($subjects) > 0) {
        foreach ($subjects as $idx => $name) {
            $sname = trim((string)$name);
            $nextMapel[] = [
                'Urut' => $idx + 1,
                'XKodeKelas' => 'ALL',
                'XKodeMapel' => cbtSlugMapelCode($sname, $idx),
                'XNamaMapel' => $sname,
                'XPersenUH' => 70,
                'XPersenUTS' => 10,
                'XPersenUAS' => 20,
                'XKKM' => 75,
                'XMapelAgama' => 'N',
                'XKodeSekolah' => $schoolCode,
                'XTglBuat' => $today,
            ];
        }
    }

    $prevByKey = [];
    foreach (($db['cbt_siswa'] ?? []) as $es) {
        $prevByKey[strtolower((string)($es['XNomerUjian'] ?? ''))] = $es;
        $prevByKey[strtolower((string)($es['XNIK'] ?? ''))] = $es;
    }

    $nextSiswa = [];
    foreach ($students as $idx => $s) {
        $nis = trim((string)($s['nis'] ?? ($s['id'] ?? '')));
        $prev = $prevByKey[strtolower($nis)] ?? null;
        $prevNomer = trim((string)($prev['XNomerUjian'] ?? ''));
        $cls = $classById[(string)($s['classId'] ?? '')] ?? null;
        $nextSiswa[] = [
            'Urut' => $idx + 1,
            'XNomerUjian' => $prevNomer !== '' ? $prevNomer : $nis,
            'XNIK' => $nis,
            'XKodeJurusan' => 'UMUM',
            'XNamaSiswa' => trim((string)($s['name'] ?? '')),
            'XKodeKelas' => trim((string)($cls['name'] ?? ($prev['XKodeKelas'] ?? 'UMUM'))),
            'XKodeLevel' => trim((string)($cls['gradeLevel'] ?? ($prev['XKodeLevel'] ?? 'ALL'))),
            'XJenisKelamin' => strtoupper((string)($s['gender'] ?? 'L')) === 'P' ? 'P' : 'L',
            'XPassword' => (string)(($prev['XPassword'] ?? '') !== '' && ($prev['XPassword'] ?? '') !== 'AUTO' ? $prev['XPassword'] : '123456'),
            'XFoto' => (string)($prev['XFoto'] ?? 'nouser.png'),
            'XAgama' => (string)($prev['XAgama'] ?? 'ISLAM'),
            'XSetId' => $activeSetId,
            'XSesi' => (int)($prev['XSesi'] ?? 1),
            'XRuang' => (string)($prev['XRuang'] ?? 'RUANG-1'),
            'XKodeSekolah' => $schoolCode,
            'XPilihan' => (string)($prev['XPilihan'] ?? ''),
        ];
    }

    $changed = $forceSave
        || $adminChanged
        || ($nextKelas !== ($db['cbt_kelas'] ?? []))
        || count($nextMapel) !== count($db['cbt_mapel'] ?? [])
        || count($nextSiswa) !== count($db['cbt_siswa'] ?? []);

    if (count($nextKelas) > 0) {
        $db['cbt_kelas'] = $nextKelas;
    }
    if (count($nextMapel) > 0) {
        $db['cbt_mapel'] = $nextMapel;
    }
    if (count($nextSiswa) > 0) {
        $db['cbt_siswa'] = $nextSiswa;
    }
    if ($changed) {
        cbtSaveDb($dbFile, $db);
    }

    return [
        'kelas' => count($db['cbt_kelas'] ?? []),
        'mapel' => count($db['cbt_mapel'] ?? []),
        'siswa' => count($db['cbt_siswa'] ?? []),
    ];
}

function cbtBuildAdminOverviewData(array $db): array
{
    $schoolState = [];
    try {
        $schoolState = SchoolRepository::getStateForSections(['stsSettings', 'loginSettings', 'academicYears']);
    } catch (Throwable $e) {
        $schoolState = [];
    }
    $stsOut = is_array($schoolState['stsSettings'] ?? null) ? $schoolState['stsSettings'] : SchoolRepository::defaultStsSettings();
    $loginOut = is_array($schoolState['loginSettings'] ?? null) ? $schoolState['loginSettings'] : [];
    $siswaMap = [];
    foreach (($db['cbt_siswa'] ?? []) as $swItem) {
        $siswaMap[(string)($swItem['XNomerUjian'] ?? '')] = $swItem;
    }
    $mapelMap = [];
    foreach (($db['cbt_mapel'] ?? []) as $mpItem) {
        $mapelMap[(string)($mpItem['XKodeMapel'] ?? '')] = $mpItem;
    }
    $pesertaOut = array_map(static function (array $su) use ($siswaMap, $db): array {
        $nom = (string)($su['XNomerUjian'] ?? '');
        $tok = (string)($su['XTokenUjian'] ?? '');
        $sis = $siswaMap[$nom] ?? null;
        $terjawab = 0;
        foreach (($db['cbt_jawaban'] ?? []) as $j) {
            if ((string)($j['XUserJawab'] ?? '') === $nom && (string)($j['XTokenUjian'] ?? '') === $tok) {
                if (trim((string)($j['XJawaban'] ?? '')) !== '' || trim((string)($j['XJawabanEsai'] ?? '')) !== '') {
                    $terjawab++;
                }
            }
        }
        $su['XNamaSiswa'] = $sis['XNamaSiswa'] ?? $nom;
        $su['XRuang'] = $sis['XRuang'] ?? '-';
        $su['XKodeKelas'] = ($su['XKodeKelas'] ?? '') !== '' ? $su['XKodeKelas'] : ($sis['XKodeKelas'] ?? '');
        $su['terjawab'] = $terjawab;
        return $su;
    }, $db['cbt_siswa_ujian'] ?? []);

    $nilaiOut = array_map(static function (array $nl) use ($siswaMap, $mapelMap): array {
        $nom = (string)($nl['XNomerUjian'] ?? '');
        $mpk = (string)($nl['XKodeMapel'] ?? '');
        $sis = $siswaMap[$nom] ?? null;
        $mp = $mapelMap[$mpk] ?? null;
        $nl['XNamaSiswa'] = $sis['XNamaSiswa'] ?? $nom;
        $nl['XKodeKelas'] = ($nl['XKodeKelas'] ?? '') !== '' ? $nl['XKodeKelas'] : ($sis['XKodeKelas'] ?? '');
        $nl['XNamaMapel'] = $mp['XNamaMapel'] ?? $mpk;
        $nl['XKKM'] = $mp['XKKM'] ?? 75;
        return $nl;
    }, $db['cbt_nilai'] ?? []);

    $siswaOut = array_values(array_filter($db['cbt_siswa'] ?? [], static function ($s): bool {
        return cbtIsValidParticipant((string)($s['XNomerUjian'] ?? ''), (string)($s['XNamaSiswa'] ?? ''));
    }));
    $pesertaOut = array_values(array_filter($pesertaOut, static function ($p): bool {
        return cbtIsValidParticipant((string)($p['XNomerUjian'] ?? ''), (string)($p['XNamaSiswa'] ?? ''));
    }));

    $tesTypes = $db['cbt_tes'] ?? [];
    if (!is_array($tesTypes) || count($tesTypes) === 0) {
        $tesTypes = [
            ['XKodeUjian' => 'UH', 'XNamaUjian' => 'Ulangan Harian'],
            ['XKodeUjian' => 'UTS', 'XNamaUjian' => 'Ujian Tengah Semester'],
            ['XKodeUjian' => 'UAS', 'XNamaUjian' => 'Ujian Akhir Semester'],
        ];
    }

    return [
        'school' => $db['cbt_admin'][0] ?? null,
        'stsSettings' => $stsOut,
        'loginLogoUrl' => trim((string)($loginOut['logoUrl'] ?? '')) !== ''
            ? trim((string)$loginOut['logoUrl'])
            : trim((string)($loginOut['websiteLogoUrl'] ?? '')),
        'activeAcademicYear' => (string)($schoolState['activeAcademicYear'] ?? '2026/2027'),
        'kelas' => $db['cbt_kelas'] ?? [],
        'mapel' => $db['cbt_mapel'] ?? [],
        'siswa' => $siswaOut,
        'paketsoal' => $db['cbt_paketsoal'] ?? [],
        'tugas' => $db['cbt_tugas'] ?? [],
        'files' => $db['cbt_upload_file'] ?? [],
        'ujian' => $db['cbt_ujian'] ?? [],
        'peserta' => $pesertaOut,
        'nilai' => $nilaiOut,
        'tesTypes' => $tesTypes,
    ];
}

function cbtBuildAutoStudentData(string $dbFile, array &$db, array $user, bool $isStaff, array $input = []): ?array
{
    $nomerUjian = strtolower(trim((string)($input['nomerUjian'] ?? '')));
    $nis = strtolower(trim((string)($input['nis'] ?? ($user['username'] ?? ''))));
    $name = strtolower(trim((string)($input['name'] ?? ($user['name'] ?? ''))));
    $className = trim((string)($input['className'] ?? 'UMUM'));
    $gender = strtoupper(trim((string)($input['gender'] ?? 'L'))) === 'P' ? 'P' : 'L';

    $student = null;
    if ($nomerUjian !== '') {
        foreach (($db['cbt_siswa'] ?? []) as $s) {
            if (strtolower((string)($s['XNomerUjian'] ?? '')) === $nomerUjian) {
                $student = $s;
                break;
            }
        }
    }
    if (!$student && $nis !== '') {
        foreach (($db['cbt_siswa'] ?? []) as $s) {
            if (strtolower((string)($s['XNIK'] ?? '')) === $nis || strtolower((string)($s['XNomerUjian'] ?? '')) === $nis) {
                $student = $s;
                break;
            }
        }
    }
    if (!$student && $name !== '') {
        foreach (($db['cbt_siswa'] ?? []) as $s) {
            if (strtolower(trim((string)($s['XNamaSiswa'] ?? ''))) === $name) {
                $student = $s;
                break;
            }
        }
    }
    if (!$student && !$isStaff) {
        $newId = cbtNextId($db['cbt_siswa'] ?? []);
        $student = [
            'Urut' => $newId,
            'XNomerUjian' => (string)($input['nis'] ?? ($user['username'] ?? ('CBT-' . str_pad((string)$newId, 3, '0', STR_PAD_LEFT)))),
            'XNIK' => (string)($input['nis'] ?? ($user['username'] ?? ('NIS-' . $newId))),
            'XSesi' => 1,
            'XRuang' => 'RUANG-1',
            'XKodeLevel' => 'ALL',
            'XKodeKelas' => $className !== '' ? $className : 'UMUM',
            'XNamaSiswa' => (string)($input['name'] ?? ($user['name'] ?? 'Peserta Didik')),
            'XPassword' => 'AUTO',
            'XJenisKelamin' => $gender,
            'XFoto' => 'nouser.png',
            'XKodeJurusan' => 'ALL',
            'XAgama' => 'ISLAM',
            'XKodeSekolah' => (string)($db['cbt_admin'][0]['XKodeSekolah'] ?? 'SMP'),
            'XSetId' => '2026/2027',
            'XPilihan' => '',
        ];
        $db['cbt_siswa'][] = $student;
        cbtSaveDb($dbFile, $db);
    }
    if (!$student && count($db['cbt_siswa'] ?? []) > 0) {
        $student = $db['cbt_siswa'][0];
    }
    if (!$student) {
        return null;
    }

    $matchingExams = [];
    foreach (($db['cbt_ujian'] ?? []) as $u) {
        if (($u['XStatusUjian'] ?? '0') === '1') {
            $ukls = (string)($u['XKodeKelas'] ?? 'ALL');
            $ujur = trim((string)($u['XKodeJurusan'] ?? 'ALL'));
            $skls = trim((string)($student['XKodeKelas'] ?? ''));
            $sjur = trim((string)($student['XKodeJurusan'] ?? 'UMUM'));
            if (
                cbtExamMatchesStudentKelas($ukls, $skls)
                && ($ujur === '' || $ujur === 'ALL' || $ujur === 'UMUM' || $ujur === $sjur)
            ) {
                $matchingExams[] = $u;
            }
        }
    }
    if (count($matchingExams) === 0) {
        foreach (($db['cbt_ujian'] ?? []) as $u) {
            if (($u['XStatusUjian'] ?? '0') === '1') {
                $matchingExams[] = $u;
            }
        }
    }

    $enrichedExams = [];
    foreach ($matchingExams as $ex) {
        $mapelName = (string)($ex['XKodeMapel'] ?? '');
        foreach (($db['cbt_mapel'] ?? []) as $m) {
            if (($m['XKodeMapel'] ?? '') === ($ex['XKodeMapel'] ?? '')) {
                $mapelName = (string)$m['XNamaMapel'];
                break;
            }
        }
        $paketName = (string)($ex['XKodeSoal'] ?? '');
        $matchedPaket = null;
        foreach (($db['cbt_paketsoal'] ?? []) as $p) {
            if (($p['XKodeSoal'] ?? '') === ($ex['XKodeSoal'] ?? '')) {
                $matchedPaket = $p;
                $paketName = (string)($p['XPaketSoal'] ?? $paketName);
                break;
            }
        }
        $exStatus = '0';
        foreach (($db['cbt_siswa_ujian'] ?? []) as $su) {
            if (($su['XNomerUjian'] ?? '') === ($student['XNomerUjian'] ?? '') && ($su['XTokenUjian'] ?? '') === ($ex['XTokenUjian'] ?? '')) {
                $exStatus = (string)($su['XStatusUjian'] ?? '0');
                break;
            }
        }
        $limitPg = cbtNormalizeOptionalLimit($ex['XTampilPilGanda'] ?? ($matchedPaket['XTampilPilGanda'] ?? null));
        $limitEsai = cbtNormalizeOptionalLimit($ex['XTampilEsai'] ?? ($matchedPaket['XTampilEsai'] ?? null));
        $rawPg = (int)($matchedPaket['XPilGanda'] ?? ($ex['XPilGanda'] ?? 0));
        $rawEsai = (int)($matchedPaket['XEsai'] ?? ($ex['XEsai'] ?? 0));
        $effPg = $limitPg !== null ? min($rawPg, $limitPg) : $rawPg;
        $effEsai = $limitEsai !== null ? min($rawEsai, $limitEsai) : $rawEsai;
        $sched = cbtEvaluateExamSchedule($ex);
        $ex['XTglSelesai'] = $sched['endDate'];
        $ex['XPilGanda'] = $effPg;
        $ex['XEsai'] = $effEsai;
        $ex['XJumSoal'] = $effPg + $effEsai;
        $ex['XNamaMapel'] = $mapelName;
        $ex['XPaketSoal'] = $paketName;
        $ex['attemptStatus'] = $exStatus;
        $ex['scheduleStatus'] = $sched['state'];
        $enrichedExams[] = $ex;
    }

    $activeExam = null;
    foreach ($enrichedExams as $candEx) {
        if (($candEx['attemptStatus'] ?? '0') === '1') {
            $activeExam = $candEx;
            break;
        }
    }
    if (!$activeExam) {
        foreach ($enrichedExams as $candEx) {
            if (($candEx['scheduleStatus'] ?? 'open') === 'open') {
                $activeExam = $candEx;
                break;
            }
        }
    }
    if (!$activeExam) {
        $activeExam = $enrichedExams[0] ?? null;
    }
    $attemptStatus = $activeExam ? (string)($activeExam['attemptStatus'] ?? '0') : '0';

    $studentOut = $student;
    if (!$isStaff) {
        unset($studentOut['XPassword']);
    }
    $studentsOut = [];
    if ($isStaff) {
        $studentsOut = array_values(array_filter($db['cbt_siswa'] ?? [], static function ($s): bool {
            return cbtIsValidParticipant((string)($s['XNomerUjian'] ?? ''), (string)($s['XNamaSiswa'] ?? ''));
        }));
    }

    return [
        'school' => $db['cbt_admin'][0] ?? null,
        'student' => $studentOut,
        'activeExam' => $activeExam,
        'activeExams' => $enrichedExams,
        'attemptStatus' => $attemptStatus,
        'students' => $studentsOut,
    ];
}

function cbtBuildAnalisaRows(array $db, string $kodeSoal, string $kodeKelas = ''): array
{
    $kodeSoal = trim($kodeSoal);
    $kodeKelas = trim($kodeKelas);
    if ($kodeSoal === '') {
        return [];
    }
    $stuClassMap = [];
    foreach (($db['cbt_siswa'] ?? []) as $swItem) {
        $stuClassMap[(string)($swItem['XNomerUjian'] ?? '')] = (string)($swItem['XKodeKelas'] ?? '');
    }
    $soalList = array_values(array_filter(
        $db['cbt_soal'] ?? [],
        static fn($q) => (string)($q['XKodeSoal'] ?? '') === $kodeSoal
    ));
    usort($soalList, static fn($a, $b) => ((int)($a['XNomerSoal'] ?? 0)) <=> ((int)($b['XNomerSoal'] ?? 0)));

    $analysis = [];
    foreach ($soalList as $q) {
        $responses = array_values(array_filter(
            $db['cbt_jawaban'] ?? [],
            static function ($j) use ($kodeSoal, $kodeKelas, $stuClassMap, $q): bool {
                if ((string)($j['XKodeSoal'] ?? '') !== $kodeSoal || (int)($j['XNomerSoal'] ?? 0) !== (int)($q['XNomerSoal'] ?? 0)) {
                    return false;
                }
                if ($kodeKelas === '' || $kodeKelas === 'ALL') {
                    return true;
                }
                $cls = trim((string)(($j['XKodeKelas'] ?? '') !== '' ? $j['XKodeKelas'] : ($stuClassMap[(string)($j['XUserJawab'] ?? '')] ?? '')));
                return $cls === $kodeKelas;
            }
        ));
        $total = count($responses);
        $benar = 0;
        $salah = 0;
        $kosong = 0;
        foreach ($responses as $r) {
            $jaw = trim((string)($r['XJawaban'] ?? ''));
            $esai = trim((string)($r['XJawabanEsai'] ?? ''));
            if ((int)($r['XNilai'] ?? 0) === 1) {
                $benar++;
            } elseif ($jaw !== '') {
                $salah++;
            }
            if ($jaw === '' && $esai === '') {
                $kosong++;
            }
        }
        $tingkatKesukaran = $total > 0 ? round($benar / $total, 2) : 0;
        $kategoriOtomatis = $total === 0
            ? 'Belum Ada Data'
            : ($tingkatKesukaran >= 0.7 ? 'Mudah' : ($tingkatKesukaran >= 0.3 ? 'Sedang' : 'Sukar'));
        $analysis[] = [
            'Urut' => (int)($q['Urut'] ?? 0),
            'XNomerSoal' => (int)($q['XNomerSoal'] ?? 0),
            'XJenisSoal' => (int)($q['XJenisSoal'] ?? 1),
            'XTanya' => (string)($q['XTanya'] ?? ''),
            'XKunciJawaban' => (string)($q['XKunciJawaban'] ?? ''),
            'totalRespon' => $total,
            'benar' => $benar,
            'salah' => $salah,
            'kosong' => $kosong,
            'tingkatKesukaran' => $tingkatKesukaran,
            'kategoriOtomatis' => $kategoriOtomatis,
        ];
    }
    return $analysis;
}

function cbtGetClassTingkat(array $k): string
{
    $raw = trim((string)($k['XKodeLevel'] ?? ''));
    if ($raw !== '' && strtoupper($raw) !== 'ALL') {
        return $raw;
    }
    $name = trim((string)($k['XNamaKelas'] ?? ($k['XKodeKelas'] ?? '')));
    if (preg_match('/^(?:Kelas\s*)?(\d+|VII|VIII|IX|X|XI|XII)\b/i', $name, $m)) {
        return strtoupper($m[1]);
    }
    return $name !== '' ? $name : 'Umum';
}

function cbtParseTargetKelas($raw): array
{
    $s = trim((string)$raw);
    if ($s === '') {
        return [];
    }
    $upper = strtoupper($s);
    if ($upper === 'ALL' || $upper === 'SEMUA') {
        return ['ALL'];
    }
    $seen = [];
    $out = [];
    foreach (preg_split('/[,;]+/', $s) ?: [] as $part) {
        $t = trim((string)$part);
        if ($t === '') {
            continue;
        }
        $k = strtoupper($t);
        if (!isset($seen[$k])) {
            $seen[$k] = true;
            $out[] = $t;
        }
    }
    return $out;
}

function cbtGetKelasName(string $kode, array $kelasList): string
{
    $k = trim($kode);
    if (strtoupper($k) === 'ALL' || strtoupper($k) === 'SEMUA') {
        return 'Semua Kelas';
    }
    foreach ($kelasList as $row) {
        if ((string)($row['XKodeKelas'] ?? '') === $k) {
            return trim((string)($row['XNamaKelas'] ?? '')) ?: $k;
        }
    }
    return $k;
}

function cbtFormatTargetKelas($raw, array $kelasList): string
{
    $list = cbtParseTargetKelas($raw);
    if (count($list) === 0) {
        return '-';
    }
    if (in_array('ALL', $list, true)) {
        return 'Semua Kelas';
    }
    return implode(', ', array_map(static fn($c) => cbtGetKelasName($c, $kelasList), $list));
}

function cbtResolveLogoUrl($raw): string
{
    $s = trim((string)$raw);
    if ($s === '') {
        return '';
    }
    if (preg_match('/^(data:|blob:|https?:\/\/)/i', $s)) {
        return $s;
    }
    return ltrim($s, '/');
}

function cbtGetKopContext(array $adminData, array $fallbackSts = [], string $fallbackLogo = '', string $fallbackAy = '2026/2027'): array
{
    $sts = is_array($adminData['stsSettings'] ?? null) ? $adminData['stsSettings'] : $fallbackSts;
    $kop = is_array($sts['kopLines'] ?? null) ? $sts['kopLines'] : [];
    $logoLeft = cbtResolveLogoUrl($sts['logoLeft'] ?? ($adminData['loginLogoUrl'] ?? $fallbackLogo));
    $logoRight = cbtResolveLogoUrl($sts['logoRight'] ?? '');
    $school = is_array($adminData['school'] ?? null) ? $adminData['school'] : [];
    $schoolName = trim((string)($sts['schoolName'] ?? ($kop['line3']['text'] ?? ($school['XSekolah'] ?? 'SMP NEGERI 4 TULUNGAGUNG')))) ?: 'SMP NEGERI 4 TULUNGAGUNG';
    $schoolAddress = trim((string)($sts['schoolAddress'] ?? ($kop['line5']['text'] ?? ($school['XAlamat'] ?? ''))));
    $schoolCity = trim((string)($sts['city'] ?? 'Tulungagung')) ?: 'Tulungagung';
    $principalName = trim((string)($sts['principalName'] ?? ($school['XKepSek'] ?? '-'))) ?: '-';
    $principalNip = trim((string)($sts['principalNip'] ?? ($school['XNIPKepsek'] ?? '-'))) ?: '-';
    $academicYear = trim((string)($adminData['activeAcademicYear'] ?? $fallbackAy)) ?: '2026/2027';
    $npsnParts = [];
    if (!empty($kop['line4']['text'])) {
        $npsnParts[] = (string)$kop['line4']['text'];
    }
    if (!empty($kop['line4']['secondaryText'])) {
        $npsnParts[] = (string)$kop['line4']['secondaryText'];
    }
    $fallbackSchoolCode = (string)($school['XKodeSekolah'] ?? '-');

    return [
        'kop' => $kop,
        'logoLeft' => $logoLeft,
        'logoRight' => $logoRight,
        'schoolName' => $schoolName,
        'schoolAddress' => $schoolAddress,
        'schoolCity' => $schoolCity,
        'principalName' => $principalName,
        'principalNip' => $principalNip,
        'academicYear' => $academicYear,
        'npsnLabel' => count($npsnParts) > 0 ? implode(' · ', $npsnParts) : $fallbackSchoolCode,
    ];
}

function cbtHasMathFormula(?string $raw): bool
{
    $s = (string)($raw ?? '');
    if ($s === '') {
        return false;
    }
    return (bool)preg_match('/\$\$[\s\S]+?\$\$|\$[^$\n]+?\$|\\\([\s\S]+?\\\)|\\\[[\s\S]+?\\\]/', $s);
}
