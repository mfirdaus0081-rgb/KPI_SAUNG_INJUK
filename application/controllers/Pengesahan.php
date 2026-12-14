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
        $this->load->model('Audit_model');
        $this->load->library('Kpi_service');
    }

    public function index()
    {
        $periode = $this->input->get('periode', true);
        $tersedia = $this->Kpi_model->getPeriodeTersedia();
        if (!$periode) $periode = !empty($tersedia) ? $tersedia[0] : date('Y-m');
        if (!$this->periodeValid($periode)) $periode = date('Y-m');

        $kepala = $this->Kpi_model->getKepalaCabang();
        if (!$kepala) { show_error('Data Kepala Cabang tidak ditemukan.', 500); return; }

        $all = $this->kpi_service->hitungSemuaKaryawan($periode, null);
        $hasil = $all['per_karyawan'][$kepala['id']] ?? null;
        $pengesahan = $this->Pengesahan_model->get($periode, $kepala['id']);
        $statusPeriode = $this->Pengesahan_model->statusLabel($periode);
        $riwayat = $this->Pengesahan_model->getRiwayat($periode);

        $akhirBulan = date('Y-m-t', strtotime($periode . '-01'));
        $bulanBerakhir = strtotime($akhirBulan) < strtotime(date('Y-m-d'));
        $lengkap = $hasil && !empty($hasil['lengkap']);
        $sudahDisahkan = ($statusPeriode === 'Disahkan');
        $bolehSahkan = !$sudahDisahkan && $bulanBerakhir && $lengkap;

        $alasanTidakBoleh = '';
        if ($sudahDisahkan) {
            $alasanTidakBoleh = 'Periode sudah disahkan. Gunakan "Buka kembali" bila perlu koreksi.';
        } elseif (!$bulanBerakhir) {
            $alasanTidakBoleh = 'Pengesahan hanya untuk bulan yang sudah berakhir.';
        } elseif (!$lengkap) {
            $alasanTidakBoleh = 'Data Kepala Cabang belum lengkap (' . ($hasil ? (int)$hasil['kpi_terisi'] . ' dari ' . (int)$hasil['kpi_total'] . ' KPI' : '0 dari 0 KPI') . ').';
        }

        $this->render('pengesahan/index', [
            'title' => 'Pengesahan Nilai Kepala Cabang',
            'periode' => $periode,
            'periodeTersedia' => $tersedia,
            'kepala' => $kepala,
            'hasil' => $hasil,
            'pengesahan' => $pengesahan,
            'statusPeriode' => $statusPeriode,
            'riwayat' => $riwayat,
            'bulanBerakhir' => $bulanBerakhir,
            'bolehSahkan' => $bolehSahkan,
            'alasanTidakBoleh' => $alasanTidakBoleh,
            'avgLainnya' => $all['avg_skala_100_lainnya'],
            'avgLainnyaCount' => $all['avg_skala_100_count'],
            'avgLainnyaTotal' => $all['avg_skala_100_total'],
        ]);
    }

    public function sahkan()
    {
        $this->requireRole(['pemilik']);
        if ($this->input->method() !== 'post') {
            show_error('Pengesahan harus melalui formulir.', 405, 'Metode tidak diizinkan');
            return;
        }

        $periode = $this->input->post('periode', true);
        $karyawanId = (int)$this->input->post('karyawan_id');
        if (!$this->periodeValid($periode)) {
            $this->session->set_flashdata('error', 'Periode tidak valid.');
            redirect('pengesahan'); return;
        }

        $karyawan = $this->Kpi_model->getKaryawanById($karyawanId);
        if (!$karyawan || !$this->kpi_service->isKepalaCabang($karyawan)) {
            show_error('Hanya nilai Kepala Cabang yang dapat disahkan.', 403, 'Akses ditolak');
            return;
        }

        // Hanya bulan yang sudah berakhir yang boleh disahkan (A-15).
        $akhirBulan = date('Y-m-t', strtotime($periode . '-01'));
        if (strtotime($akhirBulan) >= strtotime(date('Y-m-d'))) {
            $this->session->set_flashdata('error', 'Pengesahan hanya untuk bulan yang sudah berakhir. Periode ' . $periode . ' belum berakhir.');
            redirect('pengesahan?periode=' . urlencode($periode));
            return;
        }

        if ($this->Pengesahan_model->isDisahkan($periode)) {
            $this->session->set_flashdata('error', 'Periode ' . $periode . ' sudah disahkan. Buka kembali terlebih dahulu bila perlu mengesahkan ulang.');
            redirect('pengesahan?periode=' . urlencode($periode));
            return;
        }

        // Data Kepala Cabang (termasuk K4 otomatis) harus lengkap (A-09/A-15).
        $all = $this->kpi_service->hitungSemuaKaryawan($periode, null);
        $hasil = $all['per_karyawan'][$karyawanId] ?? null;
        if (!$hasil || empty($hasil['lengkap'])) {
            $label = $hasil ? (int)$hasil['kpi_terisi'] . ' dari ' . (int)$hasil['kpi_total'] . ' KPI' : '0 dari 0 KPI';
            $this->session->set_flashdata('error', 'Nilai Kepala Cabang belum lengkap (' . $label . ') sehingga belum bisa disahkan.');
            redirect('pengesahan?periode=' . urlencode($periode));
            return;
        }

        $catatan = trim((string)$this->input->post('catatan', true));
        if (mb_strlen($catatan) > 2000) {
            $this->session->set_flashdata('error', 'Catatan pengesahan maksimal 2000 karakter.');
            redirect('pengesahan?periode=' . urlencode($periode));
            return;
        }

        $sebelum = $this->Pengesahan_model->getByPeriode($periode);
        $dataLama = $sebelum ? json_encode([
            'status' => $sebelum['status'],
            'catatan' => $sebelum['catatan'],
            'disahkan_pada' => $sebelum['disahkan_pada'],
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null;

        $this->db->trans_begin();
        $this->Pengesahan_model->upsert([
            'periode' => $periode,
            'karyawan_id' => $karyawanId,
            'disahkan_oleh' => (int)$this->currentUser['id'],
            'catatan' => $catatan !== '' ? $catatan : null,
            'status' => Pengesahan_model::STATUS_DISAHKAN,
            'disahkan_pada' => date('Y-m-d H:i:s'),
        ]);
        $this->Pengesahan_model->catatRiwayat([
            'periode' => $periode,
            'karyawan_id' => $karyawanId,
            'aksi' => 'sahkan',
            'pengguna_id' => (int)$this->currentUser['id'],
            'catatan' => $catatan !== '' ? $catatan : null,
        ]);
        $this->Audit_model->catat([
            'entitas' => 'pengesahan',
            'entitas_id' => $karyawanId,
            'aksi' => 'sahkan',
            'periode' => $periode,
            'karyawan_id' => $karyawanId,
            'pengguna_id' => (int)$this->currentUser['id'],
            'alasan' => $catatan !== '' ? $catatan : null,
            'data_lama' => $dataLama,
            'data_baru' => json_encode([
                'status' => Pengesahan_model::STATUS_DISAHKAN,
                'nilai_akhir' => $hasil['nilai_akhir'],
                'kategori' => $hasil['kategori'],
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        ]);

        if ($this->db->trans_status() === false) {
            $this->db->trans_rollback();
            log_message('error', 'Gagal mengesahkan KPI Kepala Cabang periode ' . $periode . ' oleh user_id ' . (int)$this->currentUser['id']);
            $this->session->set_flashdata('error', 'Pengesahan gagal disimpan. Silakan coba lagi.');
        } else {
            $this->db->trans_commit();
            log_message('info', 'Pengesahan KPI Kepala Cabang periode ' . $periode . ' oleh user_id ' . (int)$this->currentUser['id']);
            $this->session->set_flashdata('success', 'Nilai Kepala Cabang periode ' . $periode . ' berhasil disahkan.');
        }

        redirect('pengesahan?periode=' . urlencode($periode));
    }

    /** Pemilik membuka kembali periode yang sudah disahkan (wajib catatan). */
    public function bukaKembali()
    {
        $this->requireRole(['pemilik']);
        if ($this->input->method() !== 'post') {
            show_error('Buka kembali harus melalui formulir.', 405, 'Metode tidak diizinkan');
            return;
        }

        $periode = $this->input->post('periode', true);
        $karyawanId = (int)$this->input->post('karyawan_id');
        if (!$this->periodeValid($periode)) {
            $this->session->set_flashdata('error', 'Periode tidak valid.');
            redirect('pengesahan'); return;
        }

        $karyawan = $this->Kpi_model->getKaryawanById($karyawanId);
        if (!$karyawan || !$this->kpi_service->isKepalaCabang($karyawan)) {
            show_error('Hanya pengesahan Kepala Cabang yang dapat dibuka kembali.', 403, 'Akses ditolak');
            return;
        }

        if (!$this->Pengesahan_model->isDisahkan($periode)) {
            $this->session->set_flashdata('error', 'Periode ' . $periode . ' belum disahkan sehingga tidak perlu dibuka kembali.');
            redirect('pengesahan?periode=' . urlencode($periode));
            return;
        }

        $catatan = trim((string)$this->input->post('catatan', true));
        if ($catatan === '') {
            $this->session->set_flashdata('error', 'Catatan wajib diisi saat membuka kembali periode yang sudah disahkan.');
            redirect('pengesahan?periode=' . urlencode($periode));
            return;
        }
        if (mb_strlen($catatan) > 2000) {
            $this->session->set_flashdata('error', 'Catatan buka kembali maksimal 2000 karakter.');
            redirect('pengesahan?periode=' . urlencode($periode));
            return;
        }

        $sebelum = $this->Pengesahan_model->getByPeriode($periode);
        $dataLama = $sebelum ? json_encode([
            'status' => $sebelum['status'],
            'catatan' => $sebelum['catatan'],
            'disahkan_pada' => $sebelum['disahkan_pada'],
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null;

        $this->db->trans_begin();
        $this->Pengesahan_model->setStatus($periode, $karyawanId, Pengesahan_model::STATUS_DIBUKA);
        $this->Pengesahan_model->catatRiwayat([
            'periode' => $periode,
            'karyawan_id' => $karyawanId,
            'aksi' => 'buka_kembali',
            'pengguna_id' => (int)$this->currentUser['id'],
            'catatan' => $catatan,
        ]);
        $this->Audit_model->catat([
            'entitas' => 'pengesahan',
            'entitas_id' => $karyawanId,
            'aksi' => 'buka_kembali',
            'periode' => $periode,
            'karyawan_id' => $karyawanId,
            'pengguna_id' => (int)$this->currentUser['id'],
            'alasan' => $catatan,
            'data_lama' => $dataLama,
            'data_baru' => json_encode(['status' => Pengesahan_model::STATUS_DIBUKA], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        ]);

        if ($this->db->trans_status() === false) {
            $this->db->trans_rollback();
            log_message('error', 'Gagal membuka kembali periode ' . $periode . ' oleh user_id ' . (int)$this->currentUser['id']);
            $this->session->set_flashdata('error', 'Buka kembali gagal disimpan. Silakan coba lagi.');
        } else {
            $this->db->trans_commit();
            log_message('info', 'Periode ' . $periode . ' dibuka kembali oleh user_id ' . (int)$this->currentUser['id']);
            $this->session->set_flashdata('success', 'Periode ' . $periode . ' berhasil dibuka kembali. Input realisasi dapat diubah lagi.');
        }

        redirect('pengesahan?periode=' . urlencode($periode));
    }

    /** Periode harus berformat YYYY-MM dan bulan 01-12 (A-15). */
    private function periodeValid($periode)
    {
        if (!preg_match('/^(\d{4})-(\d{2})$/', (string)$periode, $m)) {
            return false;
        }
        return (int)$m[2] >= 1 && (int)$m[2] <= 12;
    }
}
