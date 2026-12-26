import React, { useState } from 'react';
import {
  Calendar,
  CheckCircle2,
  ClipboardCheck,
  Download,
  Layers,
  MessageSquare,
  RotateCcw,
  Send,
  Trash2,
  Trophy,
  User,
  UserCheck,
  Users,
  X,
} from 'lucide-react';
import type { AuthSession, Cbt2Database } from '../../types/cbt2';
import { apiFetch, exportRowsToExcel } from '../../lib/api';
import { PengumumanView } from './PengumumanView';
import { MateriTugasView } from './MateriTugasView';
import { JadwalMateriView } from './JadwalMateriView';

interface ELearningViewProps {
  route: string;
  session: AuthSession;
  db: Cbt2Database;
  onRefresh: () => Promise<void>;
}

const ROW_TOP_BARS = [
  'from-emerald-500 to-teal-500',
  'from-sky-500 to-indigo-500',
  'from-amber-500 to-orange-500',
  'from-rose-500 to-pink-500',
  'from-violet-500 to-purple-500',
];

const parseKelasTingkat = (raw: string | number | undefined): string => {
  const s = String(raw ?? '').trim().toUpperCase();
  if (!s) return '';
  if (/^(XII|12)\b/.test(s) || /\b12\b/.test(s)) return '12';
  if (/^(XI|11)\b/.test(s) || /\b11\b/.test(s)) return '11';
  if (/^(X|10)\b/.test(s) || /\b10\b/.test(s)) return '10';
  if (/^(IX|9)\b/.test(s) || /\b9\b/.test(s)) return '9';
  if (/^(VIII|8)\b/.test(s) || /\b8\b/.test(s)) return '8';
  if (/^(VII|7)\b/.test(s) || /\b7\b/.test(s)) return '7';
  return s.replace(/^TINGKAT\s*/i, '').trim();
};

export const ELearningView: React.FC<ELearningViewProps> = ({ route, session, db, onRefresh }) => {
  const activeTp = db.master_tp.find((t) => t.active === 1)?.id_tp ?? 3;
  const activeSmt = db.master_smt.find((s) => s.active === 1)?.id_smt ?? 1;

  const [selectedTingkat, setSelectedTingkat] = useState<string>('');
  const [selectedKelas, setSelectedKelas] = useState<number>(
    session.siswa?.id_kelas || session.guru?.jabatan?.id_kelas || db.master_kelas[0]?.id_kelas || 1
  );
  const [selectedMapel, setSelectedMapel] = useState<number>(
    db.master_mapel.find((m) => m.status === 1)?.id_mapel || 8
  );
  const [resetConfirmOpen, setResetConfirmOpen] = useState<boolean>(false);
  const [isResettingNilai, setIsResettingNilai] = useState<boolean>(false);
  const [nilaiVersion, setNilaiVersion] = useState<number>(0);
  const [msg, setMsg] = useState('');
  const [errMsg, setErrMsg] = useState('');
  const [catatanTingkat, setCatatanTingkat] = useState<string>('');
  const [catatanKelasId, setCatatanKelasId] = useState<string>('');
  const [catatanSiswaId, setCatatanSiswaId] = useState<string>('');
  const [catatanForm, setCatatanForm] = useState<{
    scope: 'mapel' | 'wali';
    id_siswa: string;
    level: string;
    text: string;
  }>({ scope: 'mapel', id_siswa: '', level: '1', text: '' });

  const notify = (m: string) => {
    setErrMsg('');
    setMsg(m);
    window.setTimeout(() => setMsg((prev) => (prev === m ? '' : prev)), 3000);
  };

  const notifyError = (m: string) => {
    setMsg('');
    setErrMsg(m);
    window.setTimeout(() => setErrMsg((prev) => (prev === m ? '' : prev)), 4500);
  };

  // --- PENGUMUMAN ---
  if (route === 'pengumuman') {
    return <PengumumanView session={session} db={db} onRefresh={onRefresh} />;
  }

  // --- GURU PROFILE ---
  if (route === 'guruview') {
    const guru = session.guru || db.master_guru[0];
    return (
      <div className="space-y-3">
        <section className="relative overflow-hidden rounded-xl bg-gradient-to-br from-indigo-600 via-teal-600 to-emerald-600 cbt-animated-gradient text-white px-4 py-3.5 shadow-md cbt-fade-up">
          <span
            aria-hidden="true"
            className="pointer-events-none absolute -top-12 -right-10 w-44 h-44 rounded-full bg-white/15 blur-2xl cbt-float-orb"
          />
          <div className="relative flex flex-col sm:flex-row sm:items-center gap-3">
            <img
              src={guru?.foto || '/cbt2/img/guru.png'}
              alt={guru?.nama_guru}
              className="w-14 h-14 rounded-xl object-cover ring-2 ring-white/60 shadow-sm bg-white/20 shrink-0"
              referrerPolicy="no-referrer"
            />
            <div className="min-w-0">
              <div className="text-[11px] font-semibold text-teal-100 flex items-center gap-1.5">
                <User className="w-3.5 h-3.5" />
                <span>Profil Pendidik · Ujian CBT 2</span>
              </div>
              <h2 className="font-display text-lg sm:text-xl font-bold tracking-tight truncate">
                {guru?.nama_guru || session.profile.nama_lengkap}
              </h2>
              <p className="text-xs text-white/90 mt-0.5 tabular-nums">
                NIP {guru?.nip || '-'} · Kode {guru?.kode_guru || '-'} · {guru?.tgs_tambahan || 'Guru Mata Pelajaran'}
              </p>
            </div>
          </div>
        </section>

        <div className="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
          <section className="bg-white border border-indigo-200/80 rounded-xl overflow-hidden shadow-xs">
            <div className="h-1 w-full bg-gradient-to-r from-indigo-500 to-blue-500" />
            <div className="p-3 sm:p-3.5 space-y-2">
              <div className="font-display text-sm font-bold text-slate-900">Identitas Kepegawaian</div>
              <div className="divide-y divide-slate-100">
                <div className="py-1.5 flex justify-between">
                  <span className="text-slate-500">NUPTK</span>
                  <span className="font-mono font-semibold text-slate-800">{guru?.nuptk || '-'}</span>
                </div>
                <div className="py-1.5 flex justify-between">
                  <span className="text-slate-500">Status Pegawai</span>
                  <span className="font-medium text-slate-800">{guru?.status_pegawai || '-'}</span>
                </div>
                <div className="py-1.5 flex justify-between">
                  <span className="text-slate-500">Jenis PTK</span>
                  <span className="font-medium text-slate-800">{guru?.jenis_ptk || '-'}</span>
                </div>
                <div className="py-1.5 flex justify-between">
                  <span className="text-slate-500">Email</span>
                  <span className="font-medium text-indigo-700">{guru?.email || '-'}</span>
                </div>
              </div>
            </div>
          </section>

          <section className="bg-white border border-teal-200/80 rounded-xl overflow-hidden shadow-xs">
            <div className="h-1 w-full bg-gradient-to-r from-teal-500 to-emerald-500" />
            <div className="p-3 sm:p-3.5 space-y-2">
              <div className="font-display text-sm font-bold text-slate-900">Alamat &amp; Kontak</div>
              <div className="divide-y divide-slate-100">
                <div className="py-1.5 flex justify-between">
                  <span className="text-slate-500">No. HP</span>
                  <span className="font-mono font-semibold text-slate-800">{guru?.no_hp || '-'}</span>
                </div>
                <div className="py-1.5 flex justify-between">
                  <span className="text-slate-500">Alamat</span>
                  <span className="font-medium text-slate-800 text-right">{guru?.alamat_jalan || '-'}</span>
                </div>
                <div className="py-1.5 flex justify-between">
                  <span className="text-slate-500">Kecamatan / Kab</span>
                  <span className="font-medium text-slate-800 text-right">
                    {guru?.kecamatan || '-'}, {guru?.kabupaten || '-'}
                  </span>
                </div>
              </div>
            </div>
          </section>
        </div>
      </div>
    );
  }

  // --- JADWAL PELAJARAN (ADMIN/GURU/SISWA) ---
  if (route === 'kelasjadwal' || route === 'siswa/jadwal') {
    const kelasId = session.role === 'siswa' ? session.siswa?.id_kelas || 1 : selectedKelas;
    const kbm = db.kelas_jadwal_kbm.find((k) => k.id_kelas === kelasId && k.id_tp === activeTp && k.id_smt === activeSmt) || {
      id_kbm: 0,
      id_tp: activeTp,
      id_smt: activeSmt,
      id_kelas: kelasId,
      kbm_jam_pel: 40,
      kbm_jam_mulai: '07:00',
      kbm_jml_mapel_hari: 7,
      istirahat: [{ ist: 4, dur: 20 }],
    };
    const days = db.hari.slice(0, 6);
    const jamList = Array.from({ length: kbm.kbm_jml_mapel_hari || 7 }, (_, i) => i + 1);

    return (
      <div className="space-y-3">
        <section className="relative overflow-hidden rounded-xl bg-gradient-to-br from-sky-600 via-blue-600 to-indigo-600 cbt-animated-gradient text-white px-4 py-3.5 shadow-md cbt-fade-up">
          <div className="relative flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div className="flex items-start gap-3">
              <div className="w-10 h-10 rounded-xl bg-white/15 border border-white/25 flex items-center justify-center shrink-0">
                <Calendar className="w-5 h-5 text-sky-100" />
              </div>
              <div>
                <div className="text-[11px] font-semibold text-sky-100">E-Learning · Jadwal KBM</div>
                <h2 className="font-display text-lg sm:text-xl font-bold tracking-tight">Jadwal Pelajaran Mingguan</h2>
                <p className="text-xs text-sky-50/90 mt-0.5 tabular-nums">
                  Mulai KBM {kbm.kbm_jam_mulai} · Durasi {kbm.kbm_jam_pel} menit/jam pelajaran
                </p>
              </div>
            </div>
            {session.role !== 'siswa' && (
              <select
                value={selectedKelas}
                onChange={(e) => setSelectedKelas(Number(e.target.value))}
                className="px-3 py-1.5 text-xs font-semibold text-slate-900 bg-white rounded-lg shadow-xs"
              >
                {db.master_kelas.map((k) => (
                  <option key={k.id_kelas} value={k.id_kelas}>
                    Kelas {k.nama_kelas}
                  </option>
                ))}
              </select>
            )}
          </div>
        </section>

        {msg && (
          <div className="px-3.5 py-2 bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-medium rounded-xl flex items-center gap-2">
            <CheckCircle2 className="w-4 h-4 shrink-0" />
            <span>{msg}</span>
          </div>
        )}

        <section className="bg-white border border-sky-200/80 rounded-xl overflow-hidden shadow-xs">
          <div className="h-1 w-full bg-gradient-to-r from-sky-500 via-blue-500 to-indigo-500" />
          <div className="p-3 sm:p-3.5 overflow-x-auto">
            <table className="w-full text-xs border-collapse">
              <thead>
                <tr className="border-b border-slate-200 text-slate-500 text-left">
                  <th className="py-2 pr-3 font-semibold">Jam Ke</th>
                  {days.map((d) => (
                    <th key={d.id_hri} className="py-2 px-2 font-semibold">
                      {d.nama_hri}
                    </th>
                  ))}
                </tr>
              </thead>
              <tbody className="divide-y divide-slate-100">
                {jamList.map((jam) => {
                  const isIst = kbm.istirahat?.some((i) => i.ist === jam);
                  return (
                    <tr key={jam} className={isIst ? 'bg-amber-50/60' : 'hover:bg-sky-50/30'}>
                      <td className="py-2 pr-3 font-mono font-bold text-indigo-700 tabular-nums">Jam {jam}</td>
                      {days.map((d) => {
                        if (isIst) {
                          return (
                            <td key={d.id_hri} className="py-2 px-2 text-amber-700 font-semibold">
                              ISTIRAHAT
                            </td>
                          );
                        }
                        const slot = db.kelas_jadwal_mapel.find(
                          (s) => s.id_kelas === kelasId && s.id_hari === d.id_hri && s.jam_ke === jam
                        );
                        const mapel = db.master_mapel.find((m) => m.id_mapel === slot?.id_mapel);
                        if (session.role === 'siswa') {
                          return (
                            <td key={d.id_hri} className="py-2 px-2 font-semibold text-slate-800">
                              {mapel?.kode || '-'}
                            </td>
                          );
                        }
                        return (
                          <td key={d.id_hri} className="py-1 px-1">
                            <select
                              value={slot?.id_mapel || 0}
                              onChange={async (e) => {
                                await apiFetch('/api/kelas/jadwal', {
                                  method: 'POST',
                                  body: JSON.stringify({
                                    slots: [
                                      {
                                        id_tp: activeTp,
                                        id_smt: activeSmt,
                                        id_kelas: kelasId,
                                        id_hari: d.id_hri,
                                        jam_ke: jam,
                                        id_mapel: Number(e.target.value),
                                      },
                                    ],
                                  }),
                                });
                                await onRefresh();
                                notify('Jadwal diperbarui.');
                              }}
                              className="w-full px-2 py-1 text-xs border border-slate-200 rounded-md bg-white"
                            >
                              <option value={0}>--</option>
                              {db.master_mapel
                                .filter((m) => m.status === 1)
                                .map((m) => (
                                  <option key={m.id_mapel} value={m.id_mapel}>
                                    {m.kode} - {m.nama_mapel}
                                  </option>
                                ))}
                            </select>
                          </td>
                        );
                      })}
                    </tr>
                  );
                })}
              </tbody>
            </table>
          </div>
        </section>
      </div>
    );
  }

  // --- MATERI & TUGAS (ADMIN / GURU / SISWA) ---
  if (
    route === 'kelasmateri/materi' ||
    route === 'kelasmateri/tugas' ||
    route === 'siswa/materi' ||
    route === 'siswa/tugas'
  ) {
    return (
      <MateriTugasView
        mode={route.endsWith('tugas') ? 'tugas' : 'materi'}
        session={session}
        db={db}
        onRefresh={onRefresh}
      />
    );
  }

  // --- JADWAL MATERI / TUGAS ---
  if (route === 'kelasmaterijadwal') {
    return <JadwalMateriView session={session} db={db} onRefresh={onRefresh} />;
  }

  // --- NILAI HARIAN / STATUS E-LEARNING / REKAP / ABSENSI ---
  if (
    route === 'kelasstatus' ||
    route === 'kelasabsensiharian' ||
    route === 'kelasabsensibulanan' ||
    route === 'kelasnilai' ||
    route === 'siswa/absensi'
  ) {
    // Pilihan Tingkat (tanpa "Semua Tingkat") -> Pilih Kelas terfilter
    const statusTingkatOptions = Array.from(
      new Set(
        (db.master_kelas.length > 0
          ? db.master_kelas.map((k) => parseKelasTingkat(k.level_id || k.nama_kelas))
          : (db.level_kelas || []).map((l) => parseKelasTingkat(l.level))
        ).filter((lvl) => lvl !== '')
      )
    ).sort((a, b) => a.localeCompare(b, 'id', { numeric: true }));

    const currentKelasObj = db.master_kelas.find((k) => k.id_kelas === selectedKelas);
    const currentKelasTingkat = currentKelasObj
      ? parseKelasTingkat(currentKelasObj.level_id || currentKelasObj.nama_kelas)
      : '';

    const effectiveStatusTingkat =
      selectedTingkat && statusTingkatOptions.includes(selectedTingkat)
        ? selectedTingkat
        : currentKelasTingkat && statusTingkatOptions.includes(currentKelasTingkat)
        ? currentKelasTingkat
        : (statusTingkatOptions[0] ?? '');

    const kelasInStatusTingkat = db.master_kelas
      .filter((k) => !effectiveStatusTingkat || parseKelasTingkat(k.level_id || k.nama_kelas) === effectiveStatusTingkat)
      .sort((a, b) => a.nama_kelas.localeCompare(b.nama_kelas, 'id', { numeric: true }));

    const effectiveStatusKelasId =
      kelasInStatusTingkat.some((k) => k.id_kelas === selectedKelas)
        ? selectedKelas
        : (kelasInStatusTingkat[0]?.id_kelas ?? selectedKelas);

    const effectiveStatusKelasObj = db.master_kelas.find((k) => k.id_kelas === effectiveStatusKelasId);

    const activeMapelList = db.master_mapel.filter((m) => m.status === 1);
    const effectiveStatusMapelId = activeMapelList.some((m) => m.id_mapel === selectedMapel)
      ? selectedMapel
      : (activeMapelList[0]?.id_mapel ?? selectedMapel);

    const selectedMapelObj =
      activeMapelList.find((m) => m.id_mapel === effectiveStatusMapelId) ||
      db.master_mapel.find((m) => m.id_mapel === effectiveStatusMapelId);
    const selectedMapelName = selectedMapelObj?.nama_mapel || 'Mapel Terpilih';

    const statusStudentIdSet = new Set<number>();
    const tpMatches = db.kelas_siswa.filter(
      (ks) => ks.id_kelas === effectiveStatusKelasId && ks.id_tp === activeTp
    );
    const ksSource =
      tpMatches.length > 0
        ? tpMatches
        : db.kelas_siswa.filter((ks) => ks.id_kelas === effectiveStatusKelasId);
    for (const ks of ksSource) {
      if (Number(ks.id_siswa) > 0) statusStudentIdSet.add(Number(ks.id_siswa));
    }
    if (statusStudentIdSet.size === 0 && Array.isArray(effectiveStatusKelasObj?.jumlah_siswa)) {
      for (const sid of effectiveStatusKelasObj.jumlah_siswa) {
        if (Number(sid) > 0) statusStudentIdSet.add(Number(sid));
      }
    }

    const siswaInKelas = db.master_siswa
      .filter((s) => statusStudentIdSet.has(s.id_siswa))
      .sort((a, b) => a.nama.localeCompare(b.nama, 'id'));

    const rows = session.role === 'siswa' && session.siswa ? [session.siswa] : siswaInKelas;
    const isAbsensi =
      route === 'kelasabsensiharian' || route === 'kelasabsensibulanan' || route === 'siswa/absensi';
    const isRekap = route === 'kelasnilai';
    const isNilaiHarian = route === 'kelasstatus';

    const heroTheme = isAbsensi
      ? 'from-teal-600 via-cyan-600 to-sky-600'
      : isRekap
      ? 'from-emerald-600 via-teal-600 to-green-600'
      : 'from-emerald-600 via-green-600 to-teal-600';

    const totalAktivitas = rows.reduce((acc, s) => {
      if (!s) return acc;
      return (
        acc +
        db.log_materi.filter(
          (l) => l.id_siswa === s.id_siswa && (session.role === 'siswa' ? true : l.id_mapel === effectiveStatusMapelId)
        ).length
      );
    }, 0);

    const rowStudentIds = new Set(rows.map((r) => r?.id_siswa).filter(Boolean));
    const avgAll = (() => {
      const scored = db.log_materi.filter(
        (l) =>
          (session.role === 'siswa'
            ? l.id_siswa === session.siswa?.id_siswa
            : rowStudentIds.has(l.id_siswa) && l.id_mapel === effectiveStatusMapelId) &&
          Number(l.nilai || 0) > 0
      );
      if (!scored.length) return '-';
      return (scored.reduce((a, b) => a + Number(b.nilai || 0), 0) / scored.length).toFixed(1);
    })();

    const handleResetNilaiMapel = async (scope: 'kelas' | 'all') => {
      if (isResettingNilai) return;
      setIsResettingNilai(true);
      try {
        const res = await apiFetch<{ resetCount?: number }>('/api/kelas/log-materi/reset', {
          method: 'POST',
          body: JSON.stringify({
            id_mapel: effectiveStatusMapelId,
            id_kelas: effectiveStatusKelasId,
            scope,
          }),
        });
        setResetConfirmOpen(false);
        setNilaiVersion((v) => v + 1);
        await onRefresh();
        const cnt = Number(res?.resetCount || 0);
        notify(
          cnt > 0
            ? `Nilai harian ${selectedMapelName} (${cnt} data) berhasil direset & disimpan ke Arsip Data Terhapus.`
            : `Nilai harian ${selectedMapelName} sudah kosong.`
        );
      } finally {
        setIsResettingNilai(false);
      }
    };

    return (
      <div className="space-y-3">
        <section
          className={`relative overflow-hidden rounded-xl bg-gradient-to-br ${heroTheme} cbt-animated-gradient text-white px-4 py-3.5 shadow-md cbt-fade-up`}
        >
          <span
            aria-hidden="true"
            className="pointer-events-none absolute -top-12 -right-10 w-44 h-44 rounded-full bg-white/15 blur-2xl cbt-float-orb"
          />
          <div className="relative flex flex-col lg:flex-row lg:items-center justify-between gap-3">
            <div className="flex items-start gap-3">
              <div className="w-10 h-10 rounded-xl bg-white/15 border border-white/25 flex items-center justify-center shrink-0">
                {isAbsensi ? (
                  <UserCheck className="w-5 h-5 text-cyan-100" />
                ) : isRekap ? (
                  <Trophy className="w-5 h-5 text-emerald-100" />
                ) : (
                  <ClipboardCheck className="w-5 h-5 text-emerald-100" />
                )}
              </div>
              <div>
                <div className="text-[11px] font-semibold text-white/85">
                  {session.role === 'siswa' ? 'Portal Siswa' : 'Hasil E-Learning'} · Pembelajaran Daring
                </div>
                <h2 className="font-display text-lg sm:text-xl font-bold tracking-tight">
                  {route === 'kelasabsensiharian'
                    ? 'Kehadiran Harian Siswa'
                    : isAbsensi
                    ? 'Kehadiran E-Learning'
                    : isRekap
                    ? 'Rekap Nilai E-Learning'
                    : 'Nilai Harian & Status Tugas'}
                </h2>
                <p className="text-xs text-white/90 mt-0.5">
                  Pantau aktivitas pembelajaran, presensi daring, dan penilaian tugas harian peserta didik.
                </p>
              </div>
            </div>
            <div className="grid grid-cols-3 gap-2 shrink-0">
              <div className="rounded-xl bg-white/15 border border-white/25 px-3 py-1.5 text-center min-w-[72px]">
                <div className="text-base font-extrabold tabular-nums">{rows.length}</div>
                <div className="text-[10px] text-white/85">Peserta</div>
              </div>
              <div className="rounded-xl bg-white/15 border border-white/25 px-3 py-1.5 text-center min-w-[72px]">
                <div className="text-base font-extrabold tabular-nums">{totalAktivitas}</div>
                <div className="text-[10px] text-white/85">Aktivitas</div>
              </div>
              <div className="rounded-xl bg-white/15 border border-white/25 px-3 py-1.5 text-center min-w-[72px]">
                <div className="text-base font-extrabold tabular-nums">{avgAll}</div>
                <div className="text-[10px] text-white/85">Rata Nilai</div>
              </div>
            </div>
          </div>
        </section>

        {msg && (
          <div className="px-3.5 py-2 bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-medium rounded-xl flex items-center gap-2">
            <CheckCircle2 className="w-4 h-4 shrink-0" />
            <span>{msg}</span>
          </div>
        )}

        <section className="bg-white border border-emerald-200/80 rounded-xl overflow-hidden shadow-xs">
          <div className="h-1 w-full bg-gradient-to-r from-emerald-500 via-teal-500 to-cyan-500" />
          <div className="p-3 sm:p-3.5 space-y-3">
            {session.role !== 'siswa' && (
              <div className="space-y-2">
                <div className="flex flex-wrap items-center justify-between gap-2">
                  <div className="flex flex-wrap items-center gap-2">
                    <div className="flex items-center gap-1.5">
                      <label className="text-[11px] font-semibold text-slate-500 whitespace-nowrap">
                        Tingkat
                      </label>
                      <select
                        value={effectiveStatusTingkat}
                        onChange={(e) => {
                          const nextTingkat = e.target.value;
                          setSelectedTingkat(nextTingkat);
                          setResetConfirmOpen(false);
                          const firstKelas = db.master_kelas
                            .filter((k) => parseKelasTingkat(k.level_id || k.nama_kelas) === nextTingkat)
                            .sort((a, b) => a.nama_kelas.localeCompare(b.nama_kelas, 'id', { numeric: true }))[0];
                          if (firstKelas) {
                            setSelectedKelas(firstKelas.id_kelas);
                          }
                        }}
                        className="px-2.5 py-1.5 text-xs font-semibold bg-slate-50 border border-slate-300 rounded-lg text-slate-800"
                      >
                        {statusTingkatOptions.length === 0 ? (
                          <option value="">Belum ada tingkat</option>
                        ) : (
                          statusTingkatOptions.map((lvl) => (
                            <option key={lvl} value={lvl}>
                              Tingkat {lvl}
                            </option>
                          ))
                        )}
                      </select>
                    </div>
                    <div className="flex items-center gap-1.5">
                      <label className="text-[11px] font-semibold text-slate-500 whitespace-nowrap">
                        Kelas
                      </label>
                      <select
                        value={effectiveStatusKelasId}
                        onChange={(e) => {
                          setSelectedKelas(Number(e.target.value));
                          setResetConfirmOpen(false);
                        }}
                        className="px-3 py-1.5 text-xs font-semibold bg-slate-50 border border-slate-300 rounded-lg text-slate-800"
                      >
                        {kelasInStatusTingkat.length === 0 ? (
                          <option value="">Belum ada kelas</option>
                        ) : (
                          kelasInStatusTingkat.map((k) => (
                            <option key={k.id_kelas} value={k.id_kelas}>
                              Kelas {k.nama_kelas}
                            </option>
                          ))
                        )}
                      </select>
                    </div>
                    <div className="flex items-center gap-1.5">
                      <label className="text-[11px] font-semibold text-slate-500 whitespace-nowrap">
                        Mapel
                      </label>
                      <select
                        value={effectiveStatusMapelId}
                        onChange={(e) => {
                          setSelectedMapel(Number(e.target.value));
                          setResetConfirmOpen(false);
                        }}
                        className="px-3 py-1.5 text-xs font-semibold bg-slate-50 border border-slate-300 rounded-lg text-slate-800"
                      >
                        {activeMapelList.map((m) => (
                          <option key={m.id_mapel} value={m.id_mapel}>
                            {m.nama_mapel}
                          </option>
                        ))}
                      </select>
                    </div>
                  </div>
                  <div className="flex flex-wrap items-center gap-2">
                    {isNilaiHarian && (
                      <button
                        type="button"
                        onClick={() => setResetConfirmOpen((prev) => !prev)}
                        className="px-3 py-1.5 text-xs font-semibold bg-rose-50 text-rose-700 border border-rose-200 hover:bg-rose-100 rounded-lg inline-flex items-center gap-1.5 cursor-pointer"
                      >
                        <RotateCcw className="w-3.5 h-3.5" /> Reset Nilai {selectedMapelName}
                      </button>
                    )}
                    <button
                      type="button"
                      onClick={() =>
                        exportRowsToExcel(
                          'rekap_elearning.xlsx',
                          'E-Learning',
                          rows.map((s) => {
                            const logs = db.log_materi.filter(
                              (l) => l.id_siswa === s!.id_siswa && l.id_mapel === effectiveStatusMapelId
                            );
                            const avg = logs.length
                              ? (logs.reduce((a, b) => a + Number(b.nilai || 0), 0) / logs.length).toFixed(1)
                              : '0';
                            return { NIS: s!.nis, Nama: s!.nama, Aktivitas: logs.length, RataNilai: avg };
                          })
                        )
                      }
                      className="px-3 py-1.5 text-xs font-semibold bg-emerald-50 text-emerald-800 border border-emerald-200 hover:bg-emerald-100 rounded-lg inline-flex items-center gap-1.5 cursor-pointer"
                    >
                      <Download className="w-3.5 h-3.5" /> Export Excel
                    </button>
                  </div>
                </div>

                {isNilaiHarian && resetConfirmOpen && (
                  <div className="px-3 py-2.5 bg-rose-50/90 border border-rose-200 rounded-xl flex flex-wrap items-center justify-between gap-2">
                    <div className="text-xs text-rose-900 font-medium">
                      Reset ulang nilai harian mapel{' '}
                      <span className="font-bold">{selectedMapelName}</span>? Data lama tetap diamankan di Arsip Data Terhapus.
                    </div>
                    <div className="flex flex-wrap items-center gap-1.5">
                      <button
                        type="button"
                        disabled={isResettingNilai}
                        onClick={() => void handleResetNilaiMapel('kelas')}
                        className="px-2.5 py-1 text-[11px] font-semibold bg-amber-600 hover:bg-amber-700 disabled:opacity-50 text-white rounded-md cursor-pointer"
                      >
                        Reset Kelas {effectiveStatusKelasObj?.nama_kelas || 'Ini'}
                      </button>
                      <button
                        type="button"
                        disabled={isResettingNilai}
                        onClick={() => void handleResetNilaiMapel('all')}
                        className="px-2.5 py-1 text-[11px] font-semibold bg-rose-600 hover:bg-rose-700 disabled:opacity-50 text-white rounded-md cursor-pointer"
                      >
                        Reset Semua Kelas
                      </button>
                      <button
                        type="button"
                        disabled={isResettingNilai}
                        onClick={() => setResetConfirmOpen(false)}
                        className="px-2 py-1 text-[11px] font-semibold bg-white border border-slate-300 text-slate-700 hover:bg-slate-50 rounded-md inline-flex items-center gap-1 cursor-pointer"
                      >
                        <X className="w-3 h-3" /> Batal
                      </button>
                    </div>
                  </div>
                )}
              </div>
            )}

            <div className="overflow-x-auto">
              <table className="w-full text-xs">
                <thead>
                  <tr className="border-b border-slate-200 text-slate-500 text-left">
                    <th className="py-2 pr-3 font-semibold">NIS</th>
                    <th className="py-2 pr-3 font-semibold">Nama Siswa</th>
                    <th className="py-2 pr-3 font-semibold">Log Materi/Tugas</th>
                    <th className="py-2 pr-3 font-semibold">Nilai</th>
                    <th className="py-2 font-semibold">Catatan / Aksi</th>
                  </tr>
                </thead>
                <tbody className="divide-y divide-slate-100">
                  {rows.length === 0 ? (
                    <tr>
                      <td colSpan={5} className="py-8 text-center text-xs text-slate-500">
                        Belum ada peserta didik di kelas ini.
                      </td>
                    </tr>
                  ) : (
                    rows.map((s) => {
                      if (!s) return null;
                      const logs = db.log_materi.filter(
                        (l) =>
                          l.id_siswa === s.id_siswa && (session.role === 'siswa' ? true : l.id_mapel === effectiveStatusMapelId)
                      );
                      const latest = logs[logs.length - 1];
                      return (
                        <tr key={s.id_siswa} className="hover:bg-emerald-50/30 transition-colors">
                          <td className="py-2 pr-3 font-mono tabular-nums text-slate-600">{s.nis}</td>
                          <td className="py-2 pr-3 font-semibold text-slate-900">{s.nama}</td>
                          <td className="py-2 pr-3 text-slate-600 tabular-nums">
                            {logs.length} aktivitas {latest ? `· ${latest.log_desc}` : ''}
                          </td>
                          <td className="py-2 pr-3 font-mono font-bold text-emerald-700 tabular-nums">
                            {latest?.nilai || '-'}
                          </td>
                          <td className="py-1.5">
                            {session.role === 'siswa' ? (
                              <span className="font-medium text-teal-700">{latest?.catatan || 'Hadir / Aktif'}</span>
                            ) : (
                              <input
                                key={`nilai-${s.id_siswa}-${effectiveStatusKelasId}-${effectiveStatusMapelId}-${nilaiVersion}`}
                                type="number"
                                min={0}
                                max={100}
                                defaultValue={latest?.nilai || ''}
                                placeholder="Nilai"
                                className="w-20 px-2 py-1 text-xs bg-white border border-slate-300 rounded-md font-mono tabular-nums"
                                onBlur={async (e) => {
                                  if (!e.target.value) return;
                                  await apiFetch('/api/kelas/log-materi', {
                                    method: 'POST',
                                    body: JSON.stringify({
                                      id_siswa: s.id_siswa,
                                      id_materi: latest?.id_materi || `kjm-1-${effectiveStatusKelasId}`,
                                      id_mapel: effectiveStatusMapelId,
                                      nilai: e.target.value,
                                      log_desc: latest?.log_desc || 'Penilaian Harian',
                                    }),
                                  });
                                  await onRefresh();
                                  notify(`Nilai ${s.nama} tersimpan.`);
                                }}
                              />
                            )}
                          </td>
                        </tr>
                      );
                    })
                  )}
                </tbody>
              </table>
            </div>
          </div>
        </section>
      </div>
    );
  }

  // --- WALI KELAS: SISWA ---
  if (route === 'walisiswa') {
    const siswaList = db.kelas_siswa
      .filter((ks) => ks.id_kelas === selectedKelas && ks.id_tp === activeTp)
      .map((ks) => db.master_siswa.find((s) => s.id_siswa === ks.id_siswa))
      .filter(Boolean);
    return (
      <div className="space-y-3">
        <section className="relative overflow-hidden rounded-xl bg-gradient-to-br from-blue-600 via-indigo-600 to-teal-600 cbt-animated-gradient text-white px-4 py-3.5 shadow-md cbt-fade-up">
          <div className="relative flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div className="flex items-start gap-3">
              <div className="w-10 h-10 rounded-xl bg-white/15 border border-white/25 flex items-center justify-center shrink-0">
                <Users className="w-5 h-5 text-blue-100" />
              </div>
              <div>
                <div className="text-[11px] font-semibold text-blue-100">Wali Kelas · Rombongan Belajar</div>
                <h2 className="font-display text-lg sm:text-xl font-bold tracking-tight">Daftar Siswa Kelas Perwalian</h2>
                <p className="text-xs text-blue-50/90 mt-0.5 tabular-nums">{siswaList.length} peserta didik terdaftar</p>
              </div>
            </div>
            <select
              value={selectedKelas}
              onChange={(e) => setSelectedKelas(Number(e.target.value))}
              className="px-3 py-1.5 text-xs font-semibold text-slate-900 bg-white rounded-lg shadow-xs"
            >
              {db.master_kelas.map((k) => (
                <option key={k.id_kelas} value={k.id_kelas}>
                  Kelas {k.nama_kelas}
                </option>
              ))}
            </select>
          </div>
        </section>

        <section className="bg-white border border-indigo-200/80 rounded-xl overflow-hidden shadow-xs">
          <div className="h-1 w-full bg-gradient-to-r from-blue-500 via-indigo-500 to-teal-500" />
          <div className="p-3 sm:p-3.5 overflow-x-auto">
            <table className="w-full text-xs">
              <thead>
                <tr className="border-b border-slate-200 text-slate-500 text-left">
                  <th className="py-2 pr-3 font-semibold">NIS / NISN</th>
                  <th className="py-2 pr-3 font-semibold">Nama</th>
                  <th className="py-2 pr-3 font-semibold">L/P</th>
                  <th className="py-2 pr-3 font-semibold">No. HP</th>
                  <th className="py-2 font-semibold">Orang Tua</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-slate-100">
                {siswaList.map(
                  (s) =>
                    s && (
                      <tr key={s.id_siswa} className="hover:bg-blue-50/30 transition-colors">
                        <td className="py-2 pr-3 font-mono tabular-nums text-slate-600">
                          {s.nis} / {s.nisn}
                        </td>
                        <td className="py-2 pr-3 font-semibold text-slate-900">{s.nama}</td>
                        <td className="py-2 pr-3 font-semibold text-indigo-700">{s.jenis_kelamin}</td>
                        <td className="py-2 pr-3 font-mono tabular-nums">{s.hp || '-'}</td>
                        <td className="py-2 text-slate-600">
                          {s.nama_ayah || '-'} / {s.nama_ibu || '-'}
                        </td>
                      </tr>
                    )
                )}
              </tbody>
            </table>
          </div>
        </section>
      </div>
    );
  }

  // --- WALI KELAS: STRUKTUR ORGANISASI ---
  if (route === 'walistruktur') {
    const siswaList = db.kelas_siswa
      .filter((ks) => ks.id_kelas === selectedKelas && ks.id_tp === activeTp)
      .map((ks) => db.master_siswa.find((s) => s.id_siswa === ks.id_siswa))
      .filter(Boolean);
    const struktur = db.kelas_struktur.find((st) => st.id_kelas === selectedKelas) || {
      id_kelas: selectedKelas,
      ketua: null,
      wakil_ketua: null,
      sekretaris_1: null,
      sekretaris_2: null,
      bendahara_1: null,
      bendahara_2: null,
      sie_ekstrakurikuler: null,
      sie_upacara: null,
      sie_olahraga: null,
      sie_keagamaan: null,
      sie_keamanan: null,
      sie_ketertiban: null,
      sie_kebersihan: null,
      sie_keindahan: null,
      sie_kesehatan: null,
      sie_kekeluargaan: null,
      sie_humas: null,
    };
    const fields: Array<[keyof typeof struktur, string]> = [
      ['ketua', 'Ketua Kelas'],
      ['wakil_ketua', 'Wakil Ketua'],
      ['sekretaris_1', 'Sekretaris 1'],
      ['bendahara_1', 'Bendahara 1'],
      ['sie_kebersihan', 'Seksi Kebersihan'],
      ['sie_keamanan', 'Seksi Keamanan'],
      ['sie_keagamaan', 'Seksi Keagamaan'],
      ['sie_olahraga', 'Seksi Olahraga'],
    ];
    return (
      <div className="space-y-3">
        <section className="relative overflow-hidden rounded-xl bg-gradient-to-br from-violet-600 via-purple-600 to-indigo-600 cbt-animated-gradient text-white px-4 py-3.5 shadow-md cbt-fade-up">
          <div className="relative flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div className="flex items-start gap-3">
              <div className="w-10 h-10 rounded-xl bg-white/15 border border-white/25 flex items-center justify-center shrink-0">
                <Layers className="w-5 h-5 text-violet-100" />
              </div>
              <div>
                <div className="text-[11px] font-semibold text-violet-100">Wali Kelas · Kepengurusan</div>
                <h2 className="font-display text-lg sm:text-xl font-bold tracking-tight">Struktur Organisasi Kelas</h2>
                <p className="text-xs text-purple-100/90 mt-0.5">Tetapkan perangkat dan seksi kepengurusan kelas.</p>
              </div>
            </div>
            <select
              value={selectedKelas}
              onChange={(e) => setSelectedKelas(Number(e.target.value))}
              className="px-3 py-1.5 text-xs font-semibold text-slate-900 bg-white rounded-lg shadow-xs"
            >
              {db.master_kelas.map((k) => (
                <option key={k.id_kelas} value={k.id_kelas}>
                  Kelas {k.nama_kelas}
                </option>
              ))}
            </select>
          </div>
        </section>

        {msg && (
          <div className="px-3.5 py-2 bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-medium rounded-xl flex items-center gap-2">
            <CheckCircle2 className="w-4 h-4 shrink-0" />
            <span>{msg}</span>
          </div>
        )}

        <div className="grid grid-cols-1 md:grid-cols-2 gap-3">
          {fields.map(([key, label], idx) => {
            const bar = ROW_TOP_BARS[idx % ROW_TOP_BARS.length];
            return (
              <div
                key={key}
                className="bg-white border border-slate-200 rounded-xl overflow-hidden shadow-xs"
              >
                <div className={`h-1 w-full bg-gradient-to-r ${bar}`} />
                <div className="p-3 flex items-center justify-between gap-3">
                  <span className="text-xs font-bold text-slate-800">{label}</span>
                  <select
                    value={struktur[key] ?? ''}
                    onChange={async (e) => {
                      await apiFetch('/api/kelas/struktur', {
                        method: 'POST',
                        body: JSON.stringify({ ...struktur, [key]: e.target.value ? Number(e.target.value) : null }),
                      });
                      await onRefresh();
                      notify('Struktur kelas disimpan.');
                    }}
                    className="px-2.5 py-1.5 text-xs bg-slate-50 border border-slate-300 rounded-lg"
                  >
                    <option value="">-- Belum dipilih --</option>
                    {siswaList.map(
                      (s) =>
                        s && (
                          <option key={s.id_siswa} value={s.id_siswa}>
                            {s.nama}
                          </option>
                        )
                    )}
                  </select>
                </div>
              </div>
            );
          })}
        </div>
      </div>
    );
  }

  // --- CATATAN GURU / WALI / SISWA ---
  const isCombinedRoute = route === 'catatan-guru-wali';
  const isWaliScope = route === 'walicatatan';
  const isSiswaView = session.role === 'siswa';

  // Susun daftar Tingkat Kelas (tanpa opsi "Semua")
  const tingkatOptions = Array.from(
    new Set(
      db.master_kelas
        .map((k) => Number(k.level_id || 0))
        .filter((lvl) => lvl > 0)
    )
  ).sort((a, b) => a - b);

  const effectiveTingkat =
    catatanTingkat && tingkatOptions.includes(Number(catatanTingkat))
      ? Number(catatanTingkat)
      : (tingkatOptions[0] ?? 0);

  // Susun daftar Kelas sesuai Tingkat terpilih (tanpa opsi "Semua")
  const kelasInTingkat = db.master_kelas
    .filter((k) => effectiveTingkat === 0 || Number(k.level_id || 0) === effectiveTingkat)
    .sort((a, b) => a.nama_kelas.localeCompare(b.nama_kelas, 'id'));

  const effectiveKelasId =
    catatanKelasId && kelasInTingkat.some((k) => String(k.id_kelas) === catatanKelasId)
      ? Number(catatanKelasId)
      : (kelasInTingkat[0]?.id_kelas ?? selectedKelas);

  const effectiveKelasObj = db.master_kelas.find((k) => k.id_kelas === effectiveKelasId);

  // Susun daftar Siswa sesuai Kelas terpilih
  const studentIdSetForKelas = new Set<number>();
  if (effectiveKelasObj && Array.isArray(effectiveKelasObj.jumlah_siswa)) {
    for (const sid of effectiveKelasObj.jumlah_siswa) {
      if (Number(sid) > 0) studentIdSetForKelas.add(Number(sid));
    }
  }
  for (const ks of db.kelas_siswa || []) {
    if (Number(ks.id_kelas) === effectiveKelasId && Number(ks.id_siswa) > 0) {
      studentIdSetForKelas.add(Number(ks.id_siswa));
    }
  }
  const siswaInKelas = db.master_siswa
    .filter((s) => studentIdSetForKelas.has(Number(s.id_siswa)))
    .sort((a, b) => a.nama.localeCompare(b.nama, 'id'));

  const effectiveSiswaId =
    catatanSiswaId && siswaInKelas.some((s) => String(s.id_siswa) === catatanSiswaId)
      ? Number(catatanSiswaId)
      : null;

  const currentSiswaId = Number(session.siswa?.id_siswa || 0);
  const studentKelasIdSet = new Set<number>();
  if (isSiswaView && currentSiswaId > 0) {
    for (const ks of db.kelas_siswa || []) {
      if (
        Number(ks.id_siswa) === currentSiswaId &&
        Number(ks.id_kelas) > 0 &&
        Number(ks.id_tp) === activeTp &&
        Number(ks.id_smt) === activeSmt
      ) {
        studentKelasIdSet.add(Number(ks.id_kelas));
      }
    }
    if (studentKelasIdSet.size === 0) {
      for (const ks of db.kelas_siswa || []) {
        if (Number(ks.id_siswa) === currentSiswaId && Number(ks.id_kelas) > 0) {
          studentKelasIdSet.add(Number(ks.id_kelas));
        }
      }
    }
    if (studentKelasIdSet.size === 0) {
      for (const mk of db.master_kelas || []) {
        if (Array.isArray(mk.jumlah_siswa) && mk.jumlah_siswa.map(Number).includes(currentSiswaId)) {
          studentKelasIdSet.add(Number(mk.id_kelas));
        }
      }
    }
    if (studentKelasIdSet.size === 0 && Number(session.siswa?.id_kelas || 0) > 0) {
      studentKelasIdSet.add(Number(session.siswa?.id_kelas));
    }
  }
  const studentKelasNames = Array.from(studentKelasIdSet)
    .map((kid) => db.master_kelas.find((k) => Number(k.id_kelas) === kid)?.nama_kelas)
    .filter((n): n is string => Boolean(n && n.trim() !== ''));

  const filterCatatanRows = <T extends { id_siswa?: number | null; id_kelas?: number | null; type?: number }>(list: T[]) => {
    if (isSiswaView) {
      if (currentSiswaId <= 0 || studentKelasIdSet.size === 0) return [];
      return list.filter((c) => {
        const noteKelasId = Number(c.id_kelas || 0);
        const noteSiswaId = Number(c.id_siswa || 0);
        const noteType = Number(c.type || 0);
        if (noteKelasId <= 0 || !studentKelasIdSet.has(noteKelasId)) return false;
        if (noteSiswaId > 0) return noteSiswaId === currentSiswaId;
        return noteType === 1 || noteSiswaId === 0;
      });
    }
    if (isCombinedRoute || route === 'kelascatatan' || route === 'walicatatan') {
      if (!effectiveKelasId || effectiveKelasId <= 0) return [];
      return list.filter((c) => {
        const noteKelasId = Number(c.id_kelas || 0);
        const noteSiswaId = Number(c.id_siswa || 0);
        // Strictly match the selected class; only allow legacy id_kelas===0 rows if student is in this class.
        const matchKelas =
          noteKelasId > 0
            ? noteKelasId === effectiveKelasId
            : noteSiswaId > 0 && studentIdSetForKelas.has(noteSiswaId);
        if (!matchKelas) return false;
        if (effectiveSiswaId !== null) {
          return noteSiswaId === effectiveSiswaId;
        }
        return true;
      });
    }
    return list;
  };

  const mapelNotes = filterCatatanRows(db.kelas_catatan_mapel);
  const waliNotes = filterCatatanRows(db.kelas_catatan_wali);
  const catatanList = isCombinedRoute || route === 'siswa/catatan'
    ? [...mapelNotes, ...waliNotes]
    : isWaliScope
    ? waliNotes
    : mapelNotes;

  const levelLabels: Record<string, { label: string; color: string }> = {
    '1': { label: 'Saran / Motivasi', color: 'text-sky-700' },
    '2': { label: 'Teguran', color: 'text-amber-700' },
    '3': { label: 'Peringatan', color: 'text-rose-700' },
    '4': { label: 'Prestasi / Apresiasi', color: 'text-emerald-700' },
  };

  const handleDeleteCatatan = async (scope: 'mapel' | 'wali', idCatatan: number) => {
    try {
      await apiFetch(`/api/kelas/catatan/${scope}/${idCatatan}`, {
        method: 'DELETE',
      });
      await onRefresh();
      notify('Catatan berhasil dihapus.');
    } catch (err) {
      notifyError(err instanceof Error ? err.message : 'Gagal menghapus catatan.');
    }
  };

  const renderCatatanItems = (
    items: Array<{ id_catatan?: number; id_kelas?: number | null; id_siswa?: number | null; level?: string | number; tgl?: string; text?: string }>,
    scope: 'mapel' | 'wali',
    accentColor: string,
    emptyText: string
  ) => {
    if (items.length === 0) {
      return (
        <div className="py-6 text-center text-xs text-slate-500 border border-dashed border-slate-200 bg-slate-50/50 rounded-xl">
          {emptyText}
        </div>
      );
    }
    return (
      <div className="divide-y divide-slate-100">
        {items.map((c, idx) => {
          const s = c.id_siswa ? db.master_siswa.find((x) => x.id_siswa === c.id_siswa) : null;
          const k = c.id_kelas ? db.master_kelas.find((x) => Number(x.id_kelas) === Number(c.id_kelas)) : null;
          const lvl = levelLabels[String(c.level || '1')] || levelLabels['1'];
          return (
            <div key={`${scope}-${c.id_catatan ?? idx}`} className="py-2.5 text-xs space-y-1">
              <div className="flex items-start justify-between gap-2">
                <div className="min-w-0">
                  <div className="font-bold text-slate-900 truncate">
                    {s ? s.nama : 'Seluruh Siswa Kelas'}
                    {k ? <span className="font-normal text-slate-500"> · {k.nama_kelas}</span> : null}
                  </div>
                  <div className={`text-[11px] font-semibold ${lvl.color}`}>
                    {lvl.label}
                  </div>
                </div>
                <div className="flex items-center gap-2 shrink-0">
                  <span className={`text-[11px] font-medium tabular-nums ${accentColor}`}>
                    {c.tgl || '-'}
                  </span>
                  {!isSiswaView && c.id_catatan ? (
                    <button
                      type="button"
                      onClick={() => void handleDeleteCatatan(scope, c.id_catatan as number)}
                      title="Hapus catatan"
                      className="p-1 rounded-md text-slate-400 hover:text-rose-600 hover:bg-rose-50 cursor-pointer"
                    >
                      <Trash2 className="w-3.5 h-3.5" />
                    </button>
                  ) : null}
                </div>
              </div>
              <p className="text-slate-700 text-xs leading-relaxed">{c.text}</p>
            </div>
          );
        })}
      </div>
    );
  };

  return (
    <div className="space-y-3">
      <section className="relative overflow-hidden rounded-xl bg-gradient-to-br from-rose-600 via-pink-600 to-fuchsia-600 cbt-animated-gradient text-white px-4 py-3.5 shadow-md cbt-fade-up">
        <span
          aria-hidden="true"
          className="pointer-events-none absolute -top-12 -right-10 w-44 h-44 rounded-full bg-white/15 blur-2xl cbt-float-orb"
        />
        <div className="relative flex flex-col sm:flex-row sm:items-center justify-between gap-3">
          <div className="flex items-start gap-3">
            <div className="w-10 h-10 rounded-xl bg-white/15 border border-white/25 flex items-center justify-center shrink-0">
              <MessageSquare className="w-5 h-5 text-pink-100" />
            </div>
            <div>
              <div className="text-[11px] font-semibold text-pink-100">
                {isSiswaView ? 'Portal Siswa' : 'Pembinaan Peserta Didik'} · Catatan
              </div>
              <h2 className="font-display text-lg sm:text-xl font-bold tracking-tight">
                {isWaliScope ? 'Catatan Wali Kelas' : 'Catatan Guru & Wali'}
              </h2>
              <p className="text-xs text-rose-50/90 mt-0.5">
                {isSiswaView
                  ? `Catatan khusus kelas ${studentKelasNames.length > 0 ? studentKelasNames.join(', ') : '-'} — kelas lain tidak dapat membaca catatan ini.`
                  : 'Catatan dikirim khusus untuk kelas yang dipilih saja; siswa dari kelas lain tidak dapat membacanya.'}
              </p>
            </div>
          </div>
          <div className="rounded-xl bg-white/15 border border-white/25 px-3.5 py-2 text-center min-w-[82px] shrink-0">
            <div className="text-lg font-extrabold tabular-nums">{catatanList.length}</div>
            <div className="text-[11px] text-pink-100">Catatan</div>
          </div>
        </div>
      </section>

      {msg && (
        <div className="px-3.5 py-2 bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-medium rounded-xl flex items-center gap-2">
          <CheckCircle2 className="w-4 h-4 shrink-0" />
          <span>{msg}</span>
        </div>
      )}

      {errMsg && (
        <div className="px-3.5 py-2 bg-rose-50 border border-rose-200 text-rose-800 text-xs font-medium rounded-xl flex items-center justify-between gap-2">
          <span>{errMsg}</span>
          <button type="button" onClick={() => setErrMsg('')} className="p-0.5 text-rose-600 hover:text-rose-900 cursor-pointer">
            <X className="w-3.5 h-3.5" />
          </button>
        </div>
      )}

      {!isSiswaView && (
        <section className="bg-white border border-rose-200/80 rounded-xl overflow-hidden shadow-xs">
          <div className="h-1 w-full bg-gradient-to-r from-rose-500 via-pink-500 to-fuchsia-500" />
          <div className="p-3 sm:p-3.5 space-y-2.5">
            <div className="grid grid-cols-1 sm:grid-cols-3 gap-2">
              <div>
                <label className="block text-[11px] font-semibold text-slate-600 mb-1">
                  Tingkat Kelas
                </label>
                <select
                  value={effectiveTingkat ? String(effectiveTingkat) : ''}
                  onChange={(e) => {
                    const nextLvl = Number(e.target.value);
                    setCatatanTingkat(String(nextLvl));
                    const firstKelas = db.master_kelas
                      .filter((k) => Number(k.level_id || 0) === nextLvl)
                      .sort((a, b) => a.nama_kelas.localeCompare(b.nama_kelas, 'id'))[0];
                    setCatatanKelasId(firstKelas ? String(firstKelas.id_kelas) : '');
                    setCatatanSiswaId('');
                  }}
                  className="w-full px-3 py-1.5 text-xs bg-white border border-slate-300 rounded-lg font-medium text-slate-800"
                >
                  {tingkatOptions.length === 0 ? (
                    <option value="">Belum ada tingkat kelas</option>
                  ) : (
                    tingkatOptions.map((lvl) => (
                      <option key={lvl} value={String(lvl)}>
                        Tingkat {lvl}
                      </option>
                    ))
                  )}
                </select>
              </div>
              <div>
                <label className="block text-[11px] font-semibold text-slate-600 mb-1">
                  Kelas
                </label>
                <select
                  value={effectiveKelasId ? String(effectiveKelasId) : ''}
                  onChange={(e) => {
                    setCatatanKelasId(e.target.value);
                    setCatatanSiswaId('');
                  }}
                  className="w-full px-3 py-1.5 text-xs bg-white border border-slate-300 rounded-lg font-medium text-slate-800"
                >
                  {kelasInTingkat.length === 0 ? (
                    <option value="">Belum ada kelas</option>
                  ) : (
                    kelasInTingkat.map((k) => (
                      <option key={k.id_kelas} value={String(k.id_kelas)}>
                        {k.nama_kelas}
                      </option>
                    ))
                  )}
                </select>
              </div>
              <div>
                <label className="block text-[11px] font-semibold text-slate-600 mb-1">
                  Nama Siswa
                </label>
                <select
                  value={effectiveSiswaId !== null ? String(effectiveSiswaId) : ''}
                  onChange={(e) => setCatatanSiswaId(e.target.value)}
                  className="w-full px-3 py-1.5 text-xs bg-white border border-slate-300 rounded-lg font-medium text-slate-800"
                >
                  <option value="">Seluruh Siswa Kelas</option>
                  {siswaInKelas.map((s) => (
                    <option key={s.id_siswa} value={String(s.id_siswa)}>
                      {s.nama}
                    </option>
                  ))}
                </select>
              </div>
            </div>

            <form
              onSubmit={async (e) => {
                e.preventDefault();
                if (!effectiveKelasId || !effectiveKelasObj) {
                  notifyError('Silakan pilih kelas tujuan terlebih dahulu.');
                  return;
                }
                if (!catatanForm.text.trim()) {
                  notifyError('Isi catatan tidak boleh kosong.');
                  return;
                }
                const targetScope = isCombinedRoute ? catatanForm.scope : (isWaliScope ? 'wali' : 'mapel');
                try {
                  await apiFetch('/api/kelas/catatan', {
                    method: 'POST',
                    body: JSON.stringify({
                      scope: targetScope,
                      id_kelas: effectiveKelasId,
                      id_mapel: selectedMapel,
                      id_guru: session.guru?.id_guru || 1,
                      id_siswa: effectiveSiswaId,
                      type: effectiveSiswaId ? 2 : 1,
                      level: catatanForm.level,
                      text: catatanForm.text.trim(),
                    }),
                  });
                  setCatatanForm((prev) => ({ ...prev, level: '1', text: '' }));
                  await onRefresh();
                  notify(`Catatan berhasil dikirim khusus ke kelas ${effectiveKelasObj.nama_kelas}.`);
                } catch (err) {
                  notifyError(err instanceof Error ? err.message : 'Gagal mengirim catatan.');
                }
              }}
              className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-2 pt-2 border-t border-rose-100"
            >
              {isCombinedRoute && (
                <select
                  value={catatanForm.scope}
                  onChange={(e) => setCatatanForm({ ...catatanForm, scope: e.target.value as 'mapel' | 'wali' })}
                  className="lg:col-span-2 px-3 py-1.5 text-xs bg-white border border-slate-300 rounded-lg"
                >
                  <option value="mapel">Guru Mapel</option>
                  <option value="wali">Wali Kelas</option>
                </select>
              )}
              <select
                value={catatanForm.level}
                onChange={(e) => setCatatanForm({ ...catatanForm, level: e.target.value })}
                className="lg:col-span-2 px-3 py-1.5 text-xs bg-white border border-slate-300 rounded-lg"
              >
                <option value="1">Saran / Motivasi</option>
                <option value="2">Teguran</option>
                <option value="3">Peringatan</option>
                <option value="4">Prestasi / Apresiasi</option>
              </select>
              <input
                type="text"
                required
                placeholder={
                  effectiveSiswaId !== null
                    ? `Tulis catatan untuk ${siswaInKelas.find((s) => s.id_siswa === effectiveSiswaId)?.nama || 'siswa'} (${effectiveKelasObj?.nama_kelas || ''})...`
                    : `Tulis catatan khusus kelas ${effectiveKelasObj?.nama_kelas || ''}...`
                }
                value={catatanForm.text}
                onChange={(e) => setCatatanForm({ ...catatanForm, text: e.target.value })}
                className={`${isCombinedRoute ? 'lg:col-span-6' : 'lg:col-span-8'} px-3 py-1.5 text-xs bg-white border border-slate-300 rounded-lg`}
              />
              <button
                type="submit"
                disabled={!effectiveKelasObj}
                className="lg:col-span-2 px-3.5 py-1.5 bg-gradient-to-r from-rose-600 to-pink-600 hover:from-rose-700 hover:to-pink-700 disabled:opacity-50 text-white text-xs font-semibold rounded-lg inline-flex items-center justify-center gap-1.5 cursor-pointer"
              >
                <Send className="w-3.5 h-3.5" />
                <span>Kirim</span>
              </button>
            </form>
            {effectiveKelasObj && (
              <div className="text-[11px] text-slate-500">
                Penerima: <strong className="text-slate-700">{effectiveSiswaId !== null ? (siswaInKelas.find((s) => s.id_siswa === effectiveSiswaId)?.nama || 'Siswa terpilih') : 'Seluruh siswa'}</strong> · Kelas <strong className="text-rose-700">{effectiveKelasObj.nama_kelas}</strong> saja (kelas lain tidak dapat membaca).
              </div>
            )}
          </div>
        </section>
      )}

      {isCombinedRoute || route === 'siswa/catatan' ? (
        <div className="grid grid-cols-1 lg:grid-cols-2 gap-3 cbt-fade-up">
          <section className="bg-white border border-rose-200/80 rounded-xl overflow-hidden shadow-xs">
            <div className="h-1 bg-gradient-to-r from-rose-500 via-pink-500 to-fuchsia-500" />
            <div className="p-3 sm:p-3.5 space-y-2.5">
              <div className="flex items-center justify-between gap-2">
                <h3 className="text-sm font-bold text-slate-900">Catatan Guru Mapel</h3>
                <span className="text-xs font-bold text-rose-600 tabular-nums">{mapelNotes.length} catatan</span>
              </div>
              {renderCatatanItems(
                mapelNotes,
                'mapel',
                'text-rose-700',
                'Belum ada catatan dari guru mata pelajaran.'
              )}
            </div>
          </section>

          <section className="bg-white border border-indigo-200/80 rounded-xl overflow-hidden shadow-xs">
            <div className="h-1 bg-gradient-to-r from-indigo-500 via-violet-500 to-purple-500" />
            <div className="p-3 sm:p-3.5 space-y-2.5">
              <div className="flex items-center justify-between gap-2">
                <h3 className="text-sm font-bold text-slate-900">Catatan Wali Kelas</h3>
                <span className="text-xs font-bold text-indigo-600 tabular-nums">{waliNotes.length} catatan</span>
              </div>
              {renderCatatanItems(
                waliNotes,
                'wali',
                'text-indigo-700',
                'Belum ada catatan dari wali kelas.'
              )}
            </div>
          </section>
        </div>
      ) : (
        <section className="bg-white border border-rose-200/80 rounded-xl overflow-hidden shadow-xs">
          <div className="h-1 w-full bg-gradient-to-r from-rose-500 via-pink-500 to-fuchsia-500" />
          <div className="p-3 sm:p-3.5 space-y-2.5">
            {catatanList.length === 0 ? (
              <div className="py-8 text-center text-xs text-slate-500 border border-dashed border-rose-200 bg-rose-50/30 rounded-xl">
                Belum ada catatan pembinaan untuk ditampilkan.
              </div>
            ) : (
              <div className="grid grid-cols-1 md:grid-cols-2 gap-3">
                {catatanList.map((c, idx) => {
                  const s = c.id_siswa ? db.master_siswa.find((x) => x.id_siswa === c.id_siswa) : null;
                  const k = c.id_kelas ? db.master_kelas.find((x) => Number(x.id_kelas) === Number(c.id_kelas)) : null;
                  const bar = ROW_TOP_BARS[idx % ROW_TOP_BARS.length];
                  const lvl = levelLabels[String(c.level || '1')] || levelLabels['1'];
                  return (
                    <div
                      key={c.id_catatan ?? idx}
                      className="bg-white border border-slate-200 rounded-xl overflow-hidden shadow-xs"
                    >
                      <div className={`h-1 w-full bg-gradient-to-r ${bar}`} />
                      <div className="p-3.5 text-xs space-y-1.5">
                        <div className="flex items-center justify-between gap-2 text-slate-500">
                          <span className="font-bold text-slate-900 truncate">
                            {s ? s.nama : 'Seluruh Siswa Kelas'}
                            {k ? <span className="font-normal text-slate-500"> · {k.nama_kelas}</span> : null}
                          </span>
                          <div className="flex items-center gap-1.5 shrink-0">
                            <span className="tabular-nums">{c.tgl}</span>
                            {!isSiswaView && c.id_catatan ? (
                              <button
                                type="button"
                                onClick={() => void handleDeleteCatatan(isWaliScope ? 'wali' : 'mapel', c.id_catatan)}
                                title="Hapus catatan"
                                className="p-1 rounded-md text-slate-400 hover:text-rose-600 hover:bg-rose-50 cursor-pointer"
                              >
                                <Trash2 className="w-3.5 h-3.5" />
                              </button>
                            ) : null}
                          </div>
                        </div>
                        <div className={`text-[11px] font-semibold ${lvl.color}`}>{lvl.label}</div>
                        <p className="text-slate-700 text-xs leading-relaxed">{c.text}</p>
                      </div>
                    </div>
                  );
                })}
              </div>
            )}
          </div>
        </section>
      )}
    </div>
  );
};
