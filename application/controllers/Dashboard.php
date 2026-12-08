<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Dashboard extends MY_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model('Kpi_model');
        $this->load->library('Kpi_service');
    }

    public function index()
    {
        $periode = $this->input->get('periode', true);
        $tersedia = $this->Kpi_model->getPeriodeTersedia();
        if (!$periode) {
            $periode = !empty($tersedia) ? $tersedia[0] : date('Y-m');
        }
        if (!preg_match('/^\d{4}-\d{2}$/', $periode)) {
            $periode = date('Y-m');
        }

        $data = [
            'title' => 'Dashboard',
            'periode' => $periode,
            'periodeTersedia' => $tersedia,
        ];

        if ($this->isRole('karyawan')) {
            $this->dashboardKaryawan($data, $periode);
        } else {
            $this->dashboardManajemen($data, $periode);
        }
    }

    private function dashboardKaryawan($data, $periode)
    {
        $karyawanId = (int)$this->currentUser['karyawan_id'];
        $karyawan = $this->Kpi_model->getKaryawanById($karyawanId);
        if (!$karyawan) show_404();

        $hasil = $this->kpi_service->hitungKaryawanPeriode($karyawan, $periode, null, null);
        // Jika kepala cabang lihat diri sendiri (tidak terjadi di role ini), abaikan. Karyawan biasa tidak punya K4 otomatis.

        // Tren per bulan
        $periodeList = $this->Kpi_model->getPeriodeListForKaryawan($karyawanId);
        if (empty($periodeList)) { $periodeList = [$periode]; }
        $tren = [];
        foreach ($periodeList as $p) {
            $h = $this->kpi_service->hitungKaryawanPeriode($karyawan, $p, null, null);
            $tren[] = [
                'periode' => $p,
                'nilai' => $h['ada_data'] ? round($h['nilai_akhir'], 2) : null,
                'kategori' => $h['ada_data'] ? $h['kategori'] : '-',
            ];
        }

        // Rata-rata regu
        $rataRegu = null;
        $namaRegu = $karyawan['regu_nama'];
        if (!empty($karyawan['regu_id'])) {
            $rekapRegu = $this->kpi_service->rekapRegu($periode);
            $r = $rekapRegu['regu'][(int)$karyawan['regu_id']] ?? null;
            if ($r) $rataRegu = $r;
        }

        $data['karyawan'] = $karyawan;
        $data['hasil'] = $hasil;
        $data['tren'] = $tren;
        $data['rataRegu'] = $rataRegu;
        $this->render('dashboard/karyawan', $data);
    }

    private function dashboardManajemen($data, $periode)
    {
        $rekap = $this->kpi_service->rekapRegu($periode);
        $perKaryawan = $rekap['per_karyawan'];
        $karyawanList = $this->Kpi_model->getKaryawanAktif();
        $jabatan = $this->kpi_service->rekapJabatan($periode);

        // Susun data per karyawan untuk chart & tabel ringkas
        $rows = [];
        $sumCabang = 0.0; $countCabang = 0;
        foreach ($karyawanList as $k) {
            $h = $perKaryawan[$k['id']] ?? null;
            $nilai = ($h && $h['ada_data']) ? round($h['nilai_akhir'], 2) : null;
            $rows[] = [
                'id' => $k['id'],
                'nik' => $k['nik'],
                'nama' => $k['nama'],
                'jabatan' => $k['jabatan_nama'],
                'jabatan_id' => $k['jabatan_id'],
                'regu' => $k['regu_nama'],
                'nilai' => $nilai,
                'kategori' => ($h && $h['ada_data']) ? $h['kategori'] : '-',
            ];
            if ($nilai !== null) { $sumCabang += $nilai; $countCabang++; }
        }
        usort($rows, function($a, $b) {
            return ($b['nilai'] ?? -1) <=> ($a['nilai'] ?? -1);
        });

        // Data chart per regu
        $chartReguLabels = []; $chartReguValues = [];
        foreach ($rekap['regu'] as $r) {
            $chartReguLabels[] = $r['nama'];
            $chartReguValues[] = $r['rata_rata'] !== null ? round($r['rata_rata'], 2) : 0;
        }

        // Data chart per jabatan
        $chartJabatanLabels = []; $chartJabatanValues = [];
        foreach ($jabatan as $j) {
            $chartJabatanLabels[] = $j['nama'];
            $chartJabatanValues[] = $j['rata_rata'] !== null ? round($j['rata_rata'], 2) : 0;
        }

        // Chart per karyawan (urut nilai desc, sudah)
        $chartKaryawanLabels = []; $chartKaryawanValues = [];
        foreach ($rows as $r) {
            $chartKaryawanLabels[] = $r['nik'];
            $chartKaryawanValues[] = $r['nilai'] !== null ? $r['nilai'] : 0;
        }

        $data['rows'] = $rows;
        $data['avgCabang'] = $countCabang > 0 ? round($sumCabang / $countCabang, 2) : null;
        $data['countCabang'] = $countCabang;
        $data['rekapRegu'] = $rekap['regu'];
        $data['rekapJabatan'] = $jabatan;
        $data['avgSkala100Lainnya'] = $rekap['avg_skala_100_lainnya'];
        $data['chartReguLabels'] = $chartReguLabels;
        $data['chartReguValues'] = $chartReguValues;
        $data['chartJabatanLabels'] = $chartJabatanLabels;
        $data['chartJabatanValues'] = $chartJabatanValues;
        $data['chartKaryawanLabels'] = $chartKaryawanLabels;
        $data['chartKaryawanValues'] = $chartKaryawanValues;
        $this->render('dashboard/manajemen', $data);
    }
}
