<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Realisasi extends MY_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->requireRole(['kepala_cabang']);
        $this->load->model('Kpi_model');
        $this->load->library('Kpi_service');
    }

    public function index()
    {
        $karyawanId = (int)$this->input->get('karyawan_id');
        $tanggal = $this->input->get('tanggal', true);
        if (!$tanggal || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal)) {
            $tanggal = date('Y-m-d');
        }

        $karyawanList = $this->Kpi_model->getKaryawanAktif();
        // Kepala cabang boleh input semua karyawan (termasuk dirinya? K4 otomatis, tapi K1-K3,K5 manual) - spec says "input realisasi KPI semua karyawan"
        $selected = null;
        $indikator = [];
        $existing = [];
        if ($karyawanId) {
            $selected = $this->Kpi_model->getKaryawanById($karyawanId);
            if ($selected) {
                $indikator = $this->Kpi_model->getIndikatorByJabatan($selected['jabatan_id']);
                foreach ($indikator as $ind) {
                    $row = $this->Kpi_model->findRealisasi($karyawanId, $ind['id'], $tanggal);
                    $existing[$ind['id']] = $row;
                }
            }
        }

        $this->render('realisasi/form', [
            'title' => 'Input Realisasi KPI',
            'karyawanList' => $karyawanList,
            'selected' => $selected,
            'indikator' => $indikator,
            'existing' => $existing,
            'tanggal' => $tanggal,
        ]);
    }

    public function simpan()
    {
        $this->requireRole(['kepala_cabang']);
        $karyawanId = (int)$this->input->post('karyawan_id');
        $tanggal = $this->input->post('tanggal', true);
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$tanggal)) {
            $this->session->set_flashdata('error', 'Tanggal tidak valid.');
            redirect('realisasi');
            return;
        }
        $karyawan = $this->Kpi_model->getKaryawanById($karyawanId);
        if (!$karyawan) {
            show_404(); return;
        }

        $indikator = $this->Kpi_model->getIndikatorByJabatan($karyawan['jabatan_id']);
        $nilai = $this->input->post('nilai'); // array[indikator_id][pembilang|penyebut]
        $errors = [];
        $saved = 0;

        foreach ($indikator as $ind) {
            // Indikator otomatis tidak diinput
            if ($ind['sumber'] === 'otomatis') continue;

            $pembilangRaw = isset($nilai[$ind['id']]['pembilang']) ? trim((string)$nilai[$ind['id']]['pembilang']) : '';
            $penyebutRaw = isset($nilai[$ind['id']]['penyebut']) ? trim((string)$nilai[$ind['id']]['penyebut']) : '';

            // Lewati jika kosong semua (tidak diisi)
            if ($pembilangRaw === '' && $penyebutRaw === '') {
                continue;
            }

            // Validasi angka
            if ($pembilangRaw === '' || !is_numeric($pembilangRaw)) {
                $errors[] = $ind['kode'] . ': nilai/pembilang harus diisi angka.';
                continue;
            }
            $pembilang = (float)$pembilangRaw;
            if ($pembilang < 0) {
                $errors[] = $ind['kode'] . ': nilai tidak boleh negatif.';
                continue;
            }

            $penyebut = null;
            if (in_array($ind['tipe_data'], ['persen', 'rata_rata'], true)) {
                if ($penyebutRaw === '' || !is_numeric($penyebutRaw)) {
                    $errors[] = $ind['kode'] . ': penyebut/jumlah total harus diisi angka.';
                    continue;
                }
                $penyebut = (float)$penyebutRaw;
                if ($penyebut <= 0) {
                    $errors[] = $ind['kode'] . ': penyebut harus lebih dari 0.';
                    continue;
                }
            } else {
                // jumlah / langsung: penyebut NULL
                $penyebut = null;
            }

            // Validasi target turun > 0 (master) - sudah dijamin, tapi jaga-jaga
            if ($ind['arah'] === 'turun' && (float)$ind['target'] <= 0) {
                $errors[] = $ind['kode'] . ': target KPI turun tidak valid.';
                continue;
            }

            $data = [
                'karyawan_id' => $karyawanId,
                'indikator_id' => (int)$ind['id'],
                'tanggal' => $tanggal,
                'pembilang' => $pembilang,
                'penyebut' => $penyebut,
                'diinput_oleh' => (int)$this->currentUser['id'],
            ];

            $existing = $this->Kpi_model->findRealisasi($karyawanId, $ind['id'], $tanggal);
            if ($existing) {
                $this->Kpi_model->updateRealisasi($existing['id'], $data);
            } else {
                $this->Kpi_model->insertRealisasi($data);
            }
            $saved++;
        }

        if (!empty($errors)) {
            $this->session->set_flashdata('error', implode(' ', $errors));
        } else if ($saved === 0) {
            $this->session->set_flashdata('error', 'Tidak ada data yang diisi.');
        } else {
            $this->session->set_flashdata('success', 'Realisasi berhasil disimpan (' . $saved . ' indikator).');
        }

        redirect('realisasi?karyawan_id=' . $karyawanId . '&tanggal=' . urlencode($tanggal));
    }
}
