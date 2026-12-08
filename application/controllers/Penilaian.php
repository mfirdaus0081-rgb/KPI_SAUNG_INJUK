<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Penilaian extends MY_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model('Kpi_model');
        $this->load->model('Feedback_model');
        $this->load->library('Kpi_service');
    }

    public function index()
    {
        $periode = $this->input->get('periode', true);
        $tersedia = $this->Kpi_model->getPeriodeTersedia();
        if (!$periode) $periode = !empty($tersedia) ? $tersedia[0] : date('Y-m');
        if (!preg_match('/^\d{4}-\d{2}$/', $periode)) $periode = date('Y-m');

        // Karyawan hanya boleh lihat nilainya sendiri -> redirect ke detail sendiri
        if ($this->isRole('karyawan')) {
            redirect('penilaian/detail/' . (int)$this->currentUser['karyawan_id'] . '?periode=' . urlencode($periode));
            return;
        }

        $all = $this->kpi_service->hitungSemuaKaryawan($periode, null);
        $karyawanList = $this->Kpi_model->getKaryawanAktif();
        $rows = [];
        foreach ($karyawanList as $k) {
            $h = $all['per_karyawan'][$k['id']] ?? null;
            $rows[] = [
                'id' => $k['id'],
                'nik' => $k['nik'],
                'nama' => $k['nama'],
                'jabatan' => $k['jabatan_nama'],
                'regu' => $k['regu_nama'],
                'nilai' => $h ? $h['nilai_akhir'] : null,
                'nilai_bulat' => $h ? $h['nilai_akhir_bulat'] : null,
                'skala100' => $h ? $h['nilai_skala_100'] : null,
                'kategori' => $h ? $h['kategori'] : '-',
                'ada_data' => $h ? $h['ada_data'] : false,
            ];
        }
        usort($rows, function($a, $b) {
            $na = $a['ada_data'] ? $a['nilai'] : -1;
            $nb = $b['ada_data'] ? $b['nilai'] : -1;
            return $nb <=> $na;
        });

        $this->render('penilaian/index', [
            'title' => 'Rekap Penilaian KPI',
            'periode' => $periode,
            'periodeTersedia' => $tersedia,
            'rows' => $rows,
        ]);
    }

    public function detail($karyawanId)
    {
        $karyawanId = (int)$karyawanId;
        if (!$this->canViewKaryawan($karyawanId)) {
            show_error('Anda tidak boleh melihat nilai karyawan lain.', 403, 'Akses ditolak');
            return;
        }

        $karyawan = $this->Kpi_model->getKaryawanById($karyawanId);
        if (!$karyawan) { show_404(); return; }

        $periode = $this->input->get('periode', true);
        $sampaiTanggal = $this->input->get('sampai_tanggal', true);
        $tersedia = $this->Kpi_model->getPeriodeTersedia();
        if (!$periode) $periode = !empty($tersedia) ? $tersedia[0] : date('Y-m');
        if (!preg_match('/^\d{4}-\d{2}$/', $periode)) $periode = date('Y-m');

        if ($sampaiTanggal && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $sampaiTanggal)) {
            $sampaiTanggal = null;
        }
        // sampaiTanggal harus berada dalam periode
        if ($sampaiTanggal && strpos($sampaiTanggal, $periode) !== 0) {
            $sampaiTanggal = null;
        }

        // Untuk hitung K4 Kepala Cabang butuh avg 29 karyawan lain
        $avgLainnya = null;
        if ((int)$karyawan['jabatan_id'] === 8) {
            $all = $this->kpi_service->hitungSemuaKaryawan($periode, $sampaiTanggal);
            $hasil = $all['per_karyawan'][$karyawanId] ?? $this->kpi_service->hitungKaryawanPeriode($karyawan, $periode, $sampaiTanggal, null);
            $avgLainnya = $all['avg_skala_100_lainnya'];
        } else {
            $hasil = $this->kpi_service->hitungKaryawanPeriode($karyawan, $periode, $sampaiTanggal, null);
        }

        $feedback = $this->Feedback_model->getByKaryawanPeriode($karyawanId, $periode);

        // rata-rata regu (untuk konteks karyawan)
        $rataRegu = null;
        if (!empty($karyawan['regu_id'])) {
            $rekapRegu = $this->kpi_service->rekapRegu($periode, $sampaiTanggal);
            $rataRegu = $rekapRegu['regu'][(int)$karyawan['regu_id']] ?? null;
        }

        $this->render('penilaian/detail', [
            'title' => 'Detail Penilaian',
            'karyawan' => $karyawan,
            'periode' => $periode,
            'sampaiTanggal' => $sampaiTanggal,
            'periodeTersedia' => $tersedia,
            'hasil' => $hasil,
            'feedback' => $feedback,
            'avgLainnya' => $avgLainnya,
            'rataRegu' => $rataRegu,
        ]);
    }

    public function feedback($karyawanId)
    {
        $karyawanId = (int)$karyawanId;
        $periode = $this->input->post('periode', true);
        if (!preg_match('/^\d{4}-\d{2}$/', (string)$periode)) $periode = date('Y-m');

        $karyawan = $this->Kpi_model->getKaryawanById($karyawanId);
        if (!$karyawan) { show_404(); return; }

        $this->form_validation->set_rules('isi', 'Isi', 'trim|required|max_length[2000]');
        $role = $this->currentUser['role'];

        // Kepala Cabang boleh memberi catatan ke siapa saja. Karyawan hanya tanggapan untuk dirinya sendiri.
        if ($role === 'kepala_cabang') {
            $tipe = 'catatan';
        } elseif ($role === 'karyawan' && (int)$this->currentUser['karyawan_id'] === $karyawanId) {
            $tipe = 'tanggapan';
        } else {
            show_error('Anda tidak boleh memberi feedback untuk karyawan ini.', 403, 'Akses ditolak');
            return;
        }

        if ($this->form_validation->run()) {
            $this->Feedback_model->insert([
                'karyawan_id' => $karyawanId,
                'periode' => $periode,
                'pengirim_id' => (int)$this->currentUser['id'],
                'tipe' => $tipe,
                'isi' => $this->input->post('isi', true),
                'dibuat_pada' => date('Y-m-d H:i:s'),
            ]);
            $this->session->set_flashdata('success', $tipe === 'catatan' ? 'Catatan terkirim.' : 'Tanggapan terkirim.');
        } else {
            $this->session->set_flashdata('error', 'Isi feedback tidak boleh kosong.');
        }

        redirect('penilaian/detail/' . $karyawanId . '?periode=' . urlencode($periode));
    }
}
