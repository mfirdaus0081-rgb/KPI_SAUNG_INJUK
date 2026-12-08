<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Pengesahan extends MY_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->requireRole(['pemilik']);
        $this->load->model('Kpi_model');
        $this->load->model('Pengesahan_model');
        $this->load->library('Kpi_service');
    }

    public function index()
    {
        $periode = $this->input->get('periode', true);
        $tersedia = $this->Kpi_model->getPeriodeTersedia();
        if (!$periode) $periode = !empty($tersedia) ? $tersedia[0] : date('Y-m');
        if (!preg_match('/^\d{4}-\d{2}$/', $periode)) $periode = date('Y-m');

        // Kepala Cabang = jabatan_id 8 (SI-030)
        $kepala = $this->db->select('karyawan.*, jabatan.nama as jabatan_nama')
            ->from('karyawan')->join('jabatan', 'jabatan.id=karyawan.jabatan_id')
            ->where('karyawan.jabatan_id', 8)->get()->row_array();
        if (!$kepala) { show_error('Data Kepala Cabang tidak ditemukan.', 500); return; }

        $all = $this->kpi_service->hitungSemuaKaryawan($periode, null);
        $hasil = $all['per_karyawan'][$kepala['id']] ?? null;
        $pengesahan = $this->Pengesahan_model->get($periode, $kepala['id']);

        $this->render('pengesahan/index', [
            'title' => 'Pengesahan Nilai Kepala Cabang',
            'periode' => $periode,
            'periodeTersedia' => $tersedia,
            'kepala' => $kepala,
            'hasil' => $hasil,
            'pengesahan' => $pengesahan,
            'avgLainnya' => $all['avg_skala_100_lainnya'],
        ]);
    }

    public function sahkan()
    {
        $this->requireRole(['pemilik']);
        $periode = $this->input->post('periode', true);
        $karyawanId = (int)$this->input->post('karyawan_id');
        if (!preg_match('/^\d{4}-\d{2}$/', (string)$periode)) {
            $this->session->set_flashdata('error', 'Periode tidak valid.');
            redirect('pengesahan'); return;
        }
        $karyawan = $this->Kpi_model->getKaryawanById($karyawanId);
        if (!$karyawan || (int)$karyawan['jabatan_id'] !== 8) {
            show_error('Hanya nilai Kepala Cabang yang dapat disahkan.', 403, 'Akses ditolak');
            return;
        }
        $catatan = $this->input->post('catatan', true);
        $this->Pengesahan_model->upsert([
            'periode' => $periode,
            'karyawan_id' => $karyawanId,
            'disahkan_oleh' => (int)$this->currentUser['id'],
            'catatan' => $catatan,
            'disahkan_pada' => date('Y-m-d H:i:s'),
        ]);
        $this->session->set_flashdata('success', 'Nilai Kepala Cabang periode ' . $periode . ' berhasil disahkan.');
        redirect('pengesahan?periode=' . urlencode($periode));
    }
}
