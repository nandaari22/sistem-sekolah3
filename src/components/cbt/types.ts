export interface CbtAdmin {
  Urut: number;
  XSekolah: string;
  XTingkat: string;
  XIp: string;
  XAlamat: string;
  XTelp: string;
  XFax: string;
  XEmail: string;
  XWeb: string;
  XLogo: string;
  XBanner: string;
  XKepSek: string;
  XAdmin: string;
  XPicAdmin: string;
  XWarna: string;
  XStatus: string;
  XKodeSekolah: string;
  XNIPKepsek: string;
  XNIPAdmin: string;
  XPengawas?: string;
  XNIPPengawas?: string;
}

export interface CbtUser {
  Urut: number;
  Username: string;
  Password: string;
  NIP: string;
  Nama: string;
  HP: string;
  FacebookID: string;
  login: number; // 1 = admin, 0 = guru
  Status: '0' | '1';
}

export interface CbtSetId {
  Urut: number;
  XKodeAY: string;
  XNamaAY: string;
  XStatus: '0' | '1';
}

export interface CbtTes {
  Urut: number;
  XKodeUjian: string;
  XNamaUjian: string;
}

export interface ServerSekolah {
  Urut: number;
  XServerId: string;
  XServerName: string;
  XSekolah: string;
  XIPSekolah: string;
  XStatus: '0' | '1';
  XSN: string;
}

export interface CbtKelas {
  Urut: number;
  XKodeLevel: string;
  XNamaKelas: string;
  XKodeJurusan: string;
  XKodeKelas: string;
  XStatusKelas: string;
  XKodeSekolah: string;
}

export interface CbtMapel {
  Urut: number;
  XKodeKelas: string;
  XKodeMapel: string;
  XNamaMapel: string;
  XTglBuat: string;
  XPersenUH: number;
  XPersenUTS: number;
  XPersenUAS: number;
  XKKM: number;
  XMapelAgama: string; // N, Y, A
  XKodeSekolah: string;
}

export interface CbtSiswa {
  Urut: number;
  XNomerUjian: string;
  XNIK: string;
  XKodeJurusan: string;
  XNamaSiswa: string;
  XKodeKelas: string;
  XKodeLevel: string;
  XJenisKelamin: string;
  XPassword: string;
  XFoto: string;
  XAgama: string;
  XSetId: string;
  XSesi: number;
  XRuang: string;
  XKodeSekolah: string;
  XPilihan: string;
}

export interface CbtPaketSoal {
  Urut: number;
  XKodeKelas: string;
  XLevel: string;
  XKodeJurusan: string;
  XKodeMapel: string;
  XPaketSoal: string;
  XSesi: number;
  XJenisSoal: number;
  XPilGanda: number;
  XEsai: number;
  XBatasPilGanda?: number | null;
  XBatasEsai?: number | null;
  XTampilPilGanda?: number | null;
  XTampilEsai?: number | null;
  XPersenPil: number;
  XPersenEsai: number;
  XKodeSoal: string;
  XJumPilihan: number;
  XJumSoal: number;
  JumUjian: number;
  XAcakSoal: string;
  XGuru: string;
  XSetId: string;
  XSemua: 'Y' | 'T';
  XStatusSoal: string; // N = Nonaktif, Y = Aktif
  XTglBuat: string;
  XKodeSekolah: string;
}

export interface CbtSoal {
  Urut: number;
  XKodeMapel: string;
  XKodeSoal: string;
  XJenisSoal: number; // 1 = Pil Ganda, 2 = Esai
  XKodeKelas: string;
  XLevel: string;
  XNomerSoal: number;
  XRagu: string;
  XTanya: string;
  XAudioTanya: string;
  XVideoTanya: string;
  XGambarTanya: string;
  XJawab1: string;
  XJawab2: string;
  XJawab3: string;
  XJawab4: string;
  XJawab5: string;
  XGambarJawab1: string;
  XGambarJawab2: string;
  XGambarJawab3: string;
  XGambarJawab4: string;
  XGambarJawab5: string;
  XKunciJawaban: string; // '1'..'5'
  XKategori: number; // 1 Mudah, 2 Sedang, 3 Sulit
  XAcakSoal: 'A' | 'T';
  XAcakOpsi: string; // Y or T
  XAgama: string;
  XKodeSekolah: string;
}

export interface CbtTugas {
  Urut: number;
  XLevel: string;
  XNIK: string;
  XKodeMapel: string;
  XKodeKelas: string;
  XKodeJurusan: string;
  XSemester: number;
  XSetId: string;
  XNilaiTugas: number;
}

export interface CbtUjian {
  Urut: number;
  XKodeUjian: string;
  XSemester: number;
  XLevel: string;
  XKodeKelas: string;
  XKodeJurusan: string;
  XKodeMapel: string;
  XKodeSoal: string;
  XLambat: '0' | '1';
  XJumPilihan: number;
  XJumSoal: number;
  XPilGanda: number;
  XEsai: number;
  XTampilPilGanda?: number | null;
  XTampilEsai?: number | null;
  XAcakSoal: string;
  XTglUjian: string;
  XJamUjian: string;
  XTglSelesai?: string;
  XBatasMasuk: string;
  XSisaWaktu: string;
  XLamaUjian: string;
  XIdleTime: number;
  XTokenUjian: string;
  XGuru: string;
  XTglBuat: string;
  XSetId: string;
  XStatusUjian: string; // 0 = Nonaktif, 1 = Aktif, 9 = Selesai
  XPengawas: string;
  XNIPPengawas: string;
  XSesi: number;
  XKodeSekolah: string;
}

export interface CbtSiswaUjian {
  Urut: number;
  XNomerUjian: string;
  XNISN: string;
  XKodeKelas: string;
  XKodeMapel: string;
  XKodeSoal: string;
  XPilGanda: number;
  XEsai: number;
  XJumSoal: number;
  XTglUjian: string;
  XJamUjian: string;
  XMulaiUjian: string;
  XLastUpdate: string;
  XSisaWaktu: string;
  XLamaUjian: string;
  XTargetUjian: string;
  XTokenUjian: string;
  XSelesaiUjian: string;
  XSetId: string;
  XKodeUjian: string;
  XSesi: number;
  XStatusUjian: string; // 1 = Sedang mengerjakan, 9 = Selesai
  XKodeSekolah: string;
  XGetIP: string;
}

export interface CbtJawaban {
  Urutan: number;
  Urut: number; // nomer urut tampil
  XNomerSoal: number;
  XKodeUjian: string;
  XKodeKelas: string;
  XKodeJurusan: string;
  XKodeMapel: string;
  XKodeSoal: string;
  XJenisSoal: number;
  XTokenUjian: string;
  XA: number;
  XB: number;
  XC: number;
  XD: number;
  XE: number;
  XJawaban: string; // A..E
  XTemp: string;
  XJawabanEsai: string;
  XKodeJawab: string;
  XNilaiJawab: string; // '1'..'5'
  XNilai: number; // 1 or 0
  XNilaiEsai: number;
  XRagu: string; // '1' or '0'
  XMulai: number;
  XPutar: number;
  XMulaiV: number;
  XPutarV: number;
  XTglJawab: string;
  XJamJawab: string;
  XKunciJawaban: string;
  XUserJawab: string;
  Campur: string;
  XSetId: string;
  XSemester: number;
  XUserPeriksa: string;
  XTglPeriksa: string;
  XJamPeriksa: string;
}

export interface CbtNilai {
  Urut: number;
  XNomerUjian: string;
  XNIK: string;
  XKodeUjian: string;
  XTokenUjian: string;
  XTgl: string;
  XJumSoal: number;
  XBenar: number;
  XSalah: number;
  XNilai: number;
  XPersenPil: number;
  XPersenEsai: number;
  XEsai: number;
  XTotalNilai: number;
  XKodeMapel: string;
  XKodeKelas: string;
  XKodeSoal: string;
  XSetId: string;
  XSemester: number;
}

export interface CbtUploadFile {
  Urut: number;
  XNamaFile: string;
  XFolder: string;
  XCreated: string;
}

export interface BeeSmartDatabase {
  cbt_admin: CbtAdmin[];
  cbt_user: CbtUser[];
  cbt_setid: CbtSetId[];
  cbt_tes: CbtTes[];
  server_sekolah: ServerSekolah[];
  cbt_kelas: CbtKelas[];
  cbt_mapel: CbtMapel[];
  cbt_siswa: CbtSiswa[];
  cbt_paketsoal: CbtPaketSoal[];
  cbt_soal: CbtSoal[];
  cbt_tugas: CbtTugas[];
  cbt_ujian: CbtUjian[];
  cbt_siswa_ujian: CbtSiswaUjian[];
  cbt_jawaban: CbtJawaban[];
  cbt_nilai: CbtNilai[];
  cbt_upload_file: CbtUploadFile[];
}

export type AppMode = 'portal' | 'student_login' | 'student_confirm' | 'student_exam' | 'student_done' | 'admin_login' | 'admin_panel';
