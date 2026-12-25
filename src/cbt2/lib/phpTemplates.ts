export interface PhpModuleItem {
  key: string;
  filename: string;
  title: string;
  liveRoute: string;
  description: string;
  code: string;
}

export const PHP_CBT2_FOLDER_NAME = 'views/cbt2';

export const ALL_PHP_MODULES: PhpModuleItem[] = [
  {
    key: 'bank_soal',
    filename: 'Cbt_bank_soal.php',
    title: 'Bank Soal Ujian (5 Tipe AKM)',
    liveRoute: 'cbtbanksoal',
    description: 'Controller manajemen bank soal CBT dengan dukungan 5 jenis soal (PG, Kompleks, Jodohkan, Isian, Esai).',
    code: `<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Controller Cbt_bank_soal
 * Folder: views/cbt2/
 * Bagian dari sistem Ujian CBT 2 (CBT2)
 */
class Cbt_bank_soal extends CI_Controller {

    public function __construct() {
        parent::__construct();
        if (!$this->ion_auth->logged_in()) {
            redirect('auth/login', 'refresh');
        }
        $this->load->model('Cbt_model');
        $this->load->library(['form_validation', 'upload']);
    }

    public function index() {
        $data['title'] = 'Kelola Bank Soal Ujian CBT';
        $data['user'] = $this->ion_auth->user()->row();
        $data['bank_soal'] = $this->Cbt_model->get_bank_soal_aktif();
        $data['mapel'] = $this->Cbt_model->get_master_mapel();
        $data['kelas'] = $this->Cbt_model->get_master_kelas();

        $this->load->view('_templates/dashboard/_header', $data);
        $this->load->view('cbt2/Cbt_bank_soal', $data);
        $this->load->view('_templates/dashboard/_footer');
    }

    public function simpan() {
        $this->form_validation->set_rules('bank_kode', 'Kode Bank', 'required|trim');
        $this->form_validation->set_rules('bank_nama', 'Nama Bank', 'required|trim');

        if ($this->form_validation->run() === FALSE) {
            echo json_encode(['status' => false, 'message' => validation_errors()]);
            return;
        }

        $payload = $this->input->post(NULL, TRUE);
        $saved = $this->Cbt_model->save_bank_soal($payload);
        echo json_encode([
            'status' => (bool)$saved,
            'message' => $saved ? 'Bank soal berhasil disimpan' : 'Gagal menyimpan bank soal'
        ]);
    }

    public function hapus($id_bank) {
        $deleted = $this->Cbt_model->delete_bank_soal((int)$id_bank);
        echo json_encode(['status' => (bool)$deleted]);
    }
}
/* End of file Cbt_bank_soal.php */
/* Location: ./views/cbt2/Cbt_bank_soal.php */`,
  },
  {
    key: 'jadwal',
    filename: 'Cbt_jadwal.php',
    title: 'Jadwal Ujian CBT Berlangsung',
    liveRoute: 'cbtjadwal',
    description: 'Controller manajemen alokasi waktu dan aktivasi sinkronisasi jadwal ke akun siswa secara real-time.',
    code: `<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Controller Cbt_jadwal
 * Folder: views/cbt2/
 * Bagian dari sistem Ujian CBT 2 (CBT2)
 */
class Cbt_jadwal extends CI_Controller {

    public function __construct() {
        parent::__construct();
        if (!$this->ion_auth->logged_in()) {
            redirect('auth/login');
        }
        $this->load->model('Cbt_model');
    }

    public function index() {
        $data['title'] = 'Jadwal Ujian CBT Berlangsung';
        $data['today'] = date('Y-m-d');
        $data['jadwal'] = $this->Cbt_model->get_jadwal_berlangsung();
        $data['bank_list'] = $this->Cbt_model->get_bank_soal_aktif();
        $data['jenis_list'] = $this->Cbt_model->get_jenis_ujian();

        $this->load->view('_templates/dashboard/_header', $data);
        $this->load->view('cbt2/Cbt_jadwal', $data);
        $this->load->view('_templates/dashboard/_footer');
    }

    public function simpan() {
        $payload = $this->input->post(NULL, TRUE);
        $saved = $this->Cbt_model->save_jadwal_ujian($payload);
        echo json_encode([
            'status' => (bool)$saved,
            'message' => 'Jadwal ujian berhasil disimpan dan disinkronkan ke siswa.'
        ]);
    }

    public function toggle_status($id_jadwal) {
        $status = (int)$this->input->post('status');
        $update = $this->Cbt_model->set_status_jadwal((int)$id_jadwal, $status);
        echo json_encode(['status' => (bool)$update]);
    }

    public function hapus($id_jadwal) {
        $deleted = $this->Cbt_model->delete_jadwal((int)$id_jadwal);
        echo json_encode(['status' => (bool)$deleted]);
    }
}
/* End of file Cbt_jadwal.php */
/* Location: ./views/cbt2/Cbt_jadwal.php */`,
  },
  {
    key: 'cbtjenis',
    filename: 'Cbt_jenis.php',
    title: 'Jenis Ujian CBT',
    liveRoute: 'cbtjenis',
    description: 'Controller master jenis ujian (PTS, PAS, PAT, US, Tryout) di lingkungan CBT 2.',
    code: `<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Controller Cbt_jenis
 * Folder: views/cbt2/
 * Bagian dari sistem Ujian CBT 2 (CBT2)
 */
class Cbt_jenis extends CI_Controller {

    public function __construct() {
        parent::__construct();
        $this->load->model('Cbt_model');
    }

    public function index() {
        $data['title'] = 'Jenis Ujian CBT';
        $data['jenis'] = $this->Cbt_model->get_jenis_ujian();

        $this->load->view('_templates/dashboard/_header', $data);
        $this->load->view('cbt2/Cbt_jenis', $data);
        $this->load->view('_templates/dashboard/_footer');
    }

    public function simpan() {
        $nama_jenis = $this->input->post('nama_jenis', TRUE);
        $kode_jenis = strtoupper($this->input->post('kode_jenis', TRUE));
        $res = $this->Cbt_model->save_jenis_ujian($nama_jenis, $kode_jenis);
        echo json_encode(['status' => (bool)$res]);
    }

    public function hapus($id) {
        $res = $this->Cbt_model->delete_jenis_ujian((int)$id);
        echo json_encode(['status' => (bool)$res]);
    }
}
/* End of file Cbt_jenis.php */
/* Location: ./views/cbt2/Cbt_jenis.php */`,
  },
  {
    key: 'cbtsesi',
    filename: 'Cbt_sesi.php',
    title: 'Sesi Pelaksanaan Ujian',
    liveRoute: 'cbtsesi',
    description: 'Controller konfigurasi sesi waktu ujian (Sesi 1, 2, 3) beserta rentang jam mulai dan selesai.',
    code: `<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Controller Cbt_sesi
 * Folder: views/cbt2/
 * Bagian dari sistem Ujian CBT 2 (CBT2)
 */
class Cbt_sesi extends CI_Controller {

    public function __construct() {
        parent::__construct();
        $this->load->model('Cbt_model');
    }

    public function index() {
        $data['title'] = 'Sesi Pelaksanaan Ujian';
        $data['sesi'] = $this->Cbt_model->get_sesi_ujian();

        $this->load->view('_templates/dashboard/_header', $data);
        $this->load->view('cbt2/Cbt_sesi', $data);
        $this->load->view('_templates/dashboard/_footer');
    }

    public function simpan() {
        $data = $this->input->post(NULL, TRUE);
        $saved = $this->Cbt_model->save_sesi_ujian($data);
        echo json_encode(['status' => (bool)$saved]);
    }

    public function hapus($id_sesi) {
        $del = $this->Cbt_model->delete_sesi((int)$id_sesi);
        echo json_encode(['status' => (bool)$del]);
    }
}
/* End of file Cbt_sesi.php */
/* Location: ./views/cbt2/Cbt_sesi.php */`,
  },
  {
    key: 'cbtruang',
    filename: 'Cbt_ruang.php',
    title: 'Ruang Ujian CBT',
    liveRoute: 'cbtruang',
    description: 'Controller pengelolaan ruang laboratorium dan kelas ujian komputer.',
    code: `<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Controller Cbt_ruang
 * Folder: views/cbt2/
 * Bagian dari sistem Ujian CBT 2 (CBT2)
 */
class Cbt_ruang extends CI_Controller {

    public function __construct() {
        parent::__construct();
        $this->load->model('Cbt_model');
    }

    public function index() {
        $data['title'] = 'Ruang Ujian CBT';
        $data['ruang'] = $this->Cbt_model->get_ruang_ujian();

        $this->load->view('_templates/dashboard/_header', $data);
        $this->load->view('cbt2/Cbt_ruang', $data);
        $this->load->view('_templates/dashboard/_footer');
    }

    public function simpan() {
        $nama_ruang = $this->input->post('nama_ruang', TRUE);
        $kode_ruang = strtoupper($this->input->post('kode_ruang', TRUE));
        $res = $this->Cbt_model->save_ruang($nama_ruang, $kode_ruang);
        echo json_encode(['status' => (bool)$res]);
    }

    public function hapus($id_ruang) {
        $del = $this->Cbt_model->delete_ruang((int)$id_ruang);
        echo json_encode(['status' => (bool)$del]);
    }
}
/* End of file Cbt_ruang.php */
/* Location: ./views/cbt2/Cbt_ruang.php */`,
  },
  {
    key: 'cbtsesisiswa',
    filename: 'Cbt_sesi_siswa.php',
    title: 'Atur Ruang & Sesi Siswa',
    liveRoute: 'cbtsesisiswa',
    description: 'Controller penempatan ruang dan sesi untuk setiap siswa per kelas secara individual maupun massal.',
    code: `<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Controller Cbt_sesi_siswa
 * Folder: views/cbt2/
 * Bagian dari sistem Ujian CBT 2 (CBT2)
 */
class Cbt_sesi_siswa extends CI_Controller {

    public function __construct() {
        parent::__construct();
        $this->load->model('Cbt_model');
    }

    public function index() {
        $data['title'] = 'Atur Ruang & Sesi Peserta';
        $data['kelas'] = $this->Cbt_model->get_master_kelas();
        $data['ruang'] = $this->Cbt_model->get_ruang_ujian();
        $data['sesi'] = $this->Cbt_model->get_sesi_ujian();

        $this->load->view('_templates/dashboard/_header', $data);
        $this->load->view('cbt2/Cbt_sesi_siswa', $data);
        $this->load->view('_templates/dashboard/_footer');
    }

    public function simpan_bulk() {
        $items = $this->input->post('items');
        $success = $this->Cbt_model->update_sesi_siswa_batch($items);
        echo json_encode(['status' => (bool)$success]);
    }
}
/* End of file Cbt_sesi_siswa.php */
/* Location: ./views/cbt2/Cbt_sesi_siswa.php */`,
  },
  {
    key: 'cbtnomorpeserta',
    filename: 'Cbt_nomor_peserta.php',
    title: 'Nomor Peserta Ujian',
    liveRoute: 'cbtnomorpeserta',
    description: 'Controller generator otomatis dan manual untuk nomor peserta ujian format standar.',
    code: `<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Controller Cbt_nomor_peserta
 * Folder: views/cbt2/
 * Bagian dari sistem Ujian CBT 2 (CBT2)
 */
class Cbt_nomor_peserta extends CI_Controller {

    public function __construct() {
        parent::__construct();
        $this->load->model('Cbt_model');
    }

    public function index() {
        $data['title'] = 'Nomor Peserta Ujian';
        $data['kelas'] = $this->Cbt_model->get_master_kelas();

        $this->load->view('_templates/dashboard/_header', $data);
        $this->load->view('cbt2/Cbt_nomor_peserta', $data);
        $this->load->view('_templates/dashboard/_footer');
    }

    public function generate_otomatis() {
        $id_kelas = $this->input->post('id_kelas');
        $generated = $this->Cbt_model->generate_nomor_peserta_kelas($id_kelas);
        echo json_encode(['status' => true, 'count' => count($generated)]);
    }
}
/* End of file Cbt_nomor_peserta.php */
/* Location: ./views/cbt2/Cbt_nomor_peserta.php */`,
  },
  {
    key: 'cbtpengawas',
    filename: 'Cbt_pengawas.php',
    title: 'Atur Pengawas Ruang',
    liveRoute: 'cbtpengawas',
    description: 'Controller penugasan guru pengawas pada masing-masing jadwal dan ruang ujian.',
    code: `<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Controller Cbt_pengawas
 * Folder: views/cbt2/
 * Bagian dari sistem Ujian CBT 2 (CBT2)
 */
class Cbt_pengawas extends CI_Controller {

    public function __construct() {
        parent::__construct();
        $this->load->model('Cbt_model');
    }

    public function index() {
        $data['title'] = 'Atur Pengawas Ruang Ujian';
        $data['jadwal'] = $this->Cbt_model->get_jadwal_berlangsung();
        $data['guru'] = $this->Cbt_model->get_master_guru();

        $this->load->view('_templates/dashboard/_header', $data);
        $this->load->view('cbt2/Cbt_pengawas', $data);
        $this->load->view('_templates/dashboard/_footer');
    }

    public function simpan() {
        $payload = $this->input->post(NULL, TRUE);
        $res = $this->Cbt_model->assign_pengawas($payload);
        echo json_encode(['status' => (bool)$res]);
    }
}
/* End of file Cbt_pengawas.php */
/* Location: ./views/cbt2/Cbt_pengawas.php */`,
  },
  {
    key: 'cbttoken',
    filename: 'Cbt_token.php',
    title: 'Token Ujian CBT',
    liveRoute: 'cbttoken',
    description: 'Controller enkripsi dan acak token ujian otomatis berkala (5/10/15 menit) atau manual.',
    code: `<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Controller Cbt_token
 * Folder: views/cbt2/
 * Bagian dari sistem Ujian CBT 2 (CBT2)
 */
class Cbt_token extends CI_Controller {

    public function __construct() {
        parent::__construct();
        $this->load->model('Cbt_model');
    }

    public function index() {
        $data['title'] = 'Token Ujian CBT';
        $data['token'] = $this->Cbt_model->get_active_token();

        $this->load->view('_templates/dashboard/_header', $data);
        $this->load->view('cbt2/Cbt_token', $data);
        $this->load->view('_templates/dashboard/_footer');
    }

    public function regenerate() {
        $newToken = strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));
        $this->Cbt_model->set_new_token($newToken);
        echo json_encode(['status' => true, 'token' => $newToken]);
    }
}
/* End of file Cbt_token.php */
/* Location: ./views/cbt2/Cbt_token.php */`,
  },
  {
    key: 'cbtcetak',
    filename: 'Cbt_cetak.php',
    title: 'Cetak Dokumen Ujian',
    liveRoute: 'cbtcetak',
    description: 'Controller cetak kartu peserta, daftar hadir, berita acara ujian, dan kustomisasi kop surat.',
    code: `<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Controller Cbt_cetak
 * Folder: views/cbt2/
 * Bagian dari sistem Ujian CBT 2 (CBT2)
 */
class Cbt_cetak extends CI_Controller {

    public function __construct() {
        parent::__construct();
        $this->load->model('Cbt_model');
    }

    public function index() {
        $data['title'] = 'Cetak Kartu, Absen & Berita Acara';
        $data['setting_kop'] = $this->Cbt_model->get_cbt_kop();

        $this->load->view('_templates/dashboard/_header', $data);
        $this->load->view('cbt2/Cbt_cetak', $data);
        $this->load->view('_templates/dashboard/_footer');
    }

    public function kartu_pdf() {
        $this->load->library('pdf');
        $data['siswa'] = $this->Cbt_model->get_siswa_cbt();
        $this->pdf->load_view('cbt2/pdf/kartu_peserta', $data);
    }
}
/* End of file Cbt_cetak.php */
/* Location: ./views/cbt2/Cbt_cetak.php */`,
  },
  {
    key: 'cbtstatus',
    filename: 'Cbt_status.php',
    title: 'Status Siswa Real-time',
    liveRoute: 'cbtstatus',
    description: 'Controller monitoring live status pengerjaan, durasi siswa, dan tindakan reset izin/ulang ujian.',
    code: `<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Controller Cbt_status
 * Folder: views/cbt2/
 * Bagian dari sistem Ujian CBT 2 (CBT2)
 */
class Cbt_status extends CI_Controller {

    public function __construct() {
        parent::__construct();
        $this->load->model('Cbt_model');
    }

    public function index() {
        $data['title'] = 'Status Peserta Ujian CBT';
        $data['jadwal_list'] = $this->Cbt_model->get_jadwal_berlangsung();

        $this->load->view('_templates/dashboard/_header', $data);
        $this->load->view('cbt2/Cbt_status', $data);
        $this->load->view('_templates/dashboard/_footer');
    }

    public function reset_siswa() {
        $id_siswa = (int)$this->input->post('id_siswa');
        $id_jadwal = (int)$this->input->post('id_jadwal');
        $mode = $this->input->post('mode'); // 'izinkan' | 'ulangi'
        $res = $this->Cbt_model->reset_durasi_siswa($id_siswa, $id_jadwal, $mode);
        echo json_encode(['status' => (bool)$res, 'mode' => $mode]);
    }
}
/* End of file Cbt_status.php */
/* Location: ./views/cbt2/Cbt_status.php */`,
  },
  {
    key: 'cbtnilai',
    filename: 'Cbt_nilai.php',
    title: 'Hasil Nilai & Koreksi Esai',
    liveRoute: 'cbtnilai',
    description: 'Controller penilaian otomatis butir objektif dan antarmuka koreksi penskoran jawaban esai.',
    code: `<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Controller Cbt_nilai
 * Folder: views/cbt2/
 * Bagian dari sistem Ujian CBT 2 (CBT2)
 */
class Cbt_nilai extends CI_Controller {

    public function __construct() {
        parent::__construct();
        $this->load->model('Cbt_model');
    }

    public function index() {
        $data['title'] = 'Hasil & Koreksi Nilai CBT';
        $data['jadwal_list'] = $this->Cbt_model->get_jadwal_berlangsung();

        $this->load->view('_templates/dashboard/_header', $data);
        $this->load->view('cbt2/Cbt_nilai', $data);
        $this->load->view('_templates/dashboard/_footer');
    }

    public function simpan_koreksi() {
        $updates = $this->input->post('updates');
        $id_siswa = $this->input->post('id_siswa');
        $id_jadwal = $this->input->post('id_jadwal');
        $res = $this->Cbt_model->save_koreksi_esai($id_siswa, $id_jadwal, $updates);
        echo json_encode(['status' => (bool)$res]);
    }
}
/* End of file Cbt_nilai.php */
/* Location: ./views/cbt2/Cbt_nilai.php */`,
  },
  {
    key: 'cbtanalisis',
    filename: 'Cbt_analisis.php',
    title: 'Analisis Butir Soal',
    liveRoute: 'cbtanalisis',
    description: 'Controller perhitungan statistik butir soal, tingkat kesukaran, dan daya pembeda butir tes.',
    code: `<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Controller Cbt_analisis
 * Folder: views/cbt2/
 * Bagian dari sistem Ujian CBT 2 (CBT2)
 */
class Cbt_analisis extends CI_Controller {

    public function __construct() {
        parent::__construct();
        $this->load->model('Cbt_model');
    }

    public function index() {
        $data['title'] = 'Analisis Butir Soal';
        $data['jadwal_list'] = $this->Cbt_model->get_jadwal_berlangsung();

        $this->load->view('_templates/dashboard/_header', $data);
        $this->load->view('cbt2/Cbt_analisis', $data);
        $this->load->view('_templates/dashboard/_footer');
    }
}
/* End of file Cbt_analisis.php */
/* Location: ./views/cbt2/Cbt_analisis.php */`,
  },
  {
    key: 'cbtrekap',
    filename: 'Cbt_rekap.php',
    title: 'Rekapitulasi Nilai Ujian',
    liveRoute: 'cbtrekap',
    description: 'Controller pengarsipan permanen dan ekspor rekapitulasi nilai akhir ujian per jadwal dan kelas.',
    code: `<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Controller Cbt_rekap
 * Folder: views/cbt2/
 * Bagian dari sistem Ujian CBT 2 (CBT2)
 */
class Cbt_rekap extends CI_Controller {

    public function __construct() {
        parent::__construct();
        $this->load->model('Cbt_model');
    }

    public function index() {
        $data['title'] = 'Rekap Nilai Ujian CBT';
        $data['rekap'] = $this->Cbt_model->get_all_rekap_nilai();

        $this->load->view('_templates/dashboard/_header', $data);
        $this->load->view('cbt2/Cbt_rekap', $data);
        $this->load->view('_templates/dashboard/_footer');
    }

    public function proses_rekap($id_jadwal) {
        $saved = $this->Cbt_model->arsipkan_rekap_nilai((int)$id_jadwal);
        echo json_encode(['status' => (bool)$saved]);
    }
}
/* End of file Cbt_rekap.php */
/* Location: ./views/cbt2/Cbt_rekap.php */`,
  },
];

export function getPhpTemplateForMenu(menuKey: string, menuTitle?: string): { filename: string; code: string; liveRoute: string; title: string } {
  const found = ALL_PHP_MODULES.find((m) => m.key === menuKey);
  if (found) {
    return {
      filename: found.filename,
      code: found.code,
      liveRoute: found.liveRoute,
      title: found.title,
    };
  }
  return {
    filename: `${menuKey || 'cbt_menu'}.php`,
    code: `<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Controller ${menuKey}
 * Folder: views/cbt2/
 */
class ${menuKey ? menuKey.charAt(0).toUpperCase() + menuKey.slice(1) : 'Cbt_controller'} extends CI_Controller {
    public function __construct() {
        parent::__construct();
        $this->load->model('Cbt_model');
    }
    public function index() {
        $data['title'] = '${menuTitle || 'Ujian CBT 2'}';
        $this->load->view('cbt2/${menuKey || 'index'}', $data);
    }
}
/* End of file ${menuKey || 'cbt_menu'}.php */`,
    liveRoute: 'dashboard',
    title: menuTitle || 'Ujian CBT 2',
  };
}
