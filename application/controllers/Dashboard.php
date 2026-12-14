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

        // Tren per bulan: batasi 12 periode terakhir agar tidak menghitung seluruh histori (A-21).
        $periodeList = $this->Kpi_model->getPeriodeListForKaryawan($karyawanId);
        if (empty($periodeList)) { $periodeList = [$periode]; }
        $periodeList = array_slice($periodeList, -12);
        $tren = [];
        foreach ($periodeList as $p) {
            $h = $this->kpi_service->hitungKaryawanPeriode($karyawan, $p, null, null);
            $tren[] = [
                'periode' => $p,
                'nilai' => $h['lengkap'] ? round($h['nilai_akhir'], 2) : null,
                'kategori' => $h['lengkap'] ? $h['kategori'] : '-',
            ];
        }
        $adaTren = false;
        foreach ($tren as $t) {
            if ($t['nilai'] !== null) { $adaTren = true; break; }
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
        $data['adaTren'] = $adaTren;
        $data['rataRegu'] = $rataRegu;
        $data['periodeDisahkan'] = $this->Kpi_model->isPeriodeDisahkan($periode);
        $this->render('dashboard/karyawan', $data);
    }

    private function dashboardManajemen($data, $periode)
    {
        $rekap = $this->kpi_service->rekapRegu($periode);
        $perKaryawan = $rekap['per_karyawan'];
        $karyawanList = $this->kpi_service->karyawanAktifList();
        // Pakai hasil yang sama -> tidak menghitung ulang semua karyawan (A-19/A-20).
        $jabatan = $this->kpi_service->rekapJabatan($periode, null, $rekap);

        // Susun data per karyawan untuk chart & tabel ringkas
        $rows = [];
        $sumCabang = 0.0; $countCabang = 0; $adaData = false;
        foreach ($karyawanList as $k) {
            $h = $perKaryawan[$k['id']] ?? null;
            $lengkap = $h && !empty($h['lengkap']);
            $nilai = $lengkap ? round($h['nilai_akhir'], 2) : null;
            if ($h && $h['ada_data']) { $adaData = true; }
            $rows[] = [
                'id' => $k['id'],
                'nik' => $k['nik'],
                'nama' => $k['nama'],
                'jabatan' => $k['jabatan_nama'],
                'jabatan_id' => $k['jabatan_id'],
                'regu' => $k['regu_nama'],
                'nilai' => $nilai,
                'kategori' => $lengkap ? $h['kategori'] : null,
                'lengkap' => $lengkap,
                'ada_data' => $h ? $h['ada_data'] : false,
                'kpi_terisi' => $h ? $h['kpi_terisi'] : 0,
                'kpi_total' => $h ? $h['kpi_total'] : 0,
            ];
            if ($nilai !== null) { $sumCabang += $nilai; $countCabang++; }
        }
        usort($rows, function($a, $b) {
            // Karyawan lengkap di atas, lalu nilai tertinggi; belum lengkap di bawah.
            if ($a['lengkap'] !== $b['lengkap']) return $a['lengkap'] ? -1 : 1;
            return ($b['nilai'] ?? -1) <=> ($a['nilai'] ?? -1);
        });

        // Data chart per regu (null = belum ada karyawan lengkap di regu tsb)
        $chartReguLabels = []; $chartReguValues = [];
        foreach ($rekap['regu'] as $r) {
            $chartReguLabels[] = $r['nama'];
            $chartReguValues[] = $r['rata_rata'] !== null ? round($r['rata_rata'], 2) : null;
        }

        // Data chart per jabatan
        $chartJabatanLabels = []; $chartJabatanValues = [];
        foreach ($jabatan as $j) {
            $chartJabatanLabels[] = $j['nama'];
            $chartJabatanValues[] = $j['rata_rata'] !== null ? round($j['rata_rata'], 2) : null;
        }

        // Chart per karyawan (urut nilai desc, sudah)
        $chartKaryawanLabels = []; $chartKaryawanValues = [];
        foreach ($rows as $r) {
            $chartKaryawanLabels[] = $r['nik'];
            $chartKaryawanValues[] = $r['nilai'];
        }

        $data['rows'] = $rows;
        $data['avgCabang'] = $countCabang > 0 ? round($sumCabang / $countCabang, 2) : null;
        $data['countCabang'] = $countCabang;
        $data['countTotal'] = count($karyawanList);
        $data['rekapRegu'] = $rekap['regu'];
        $data['rekapJabatan'] = $jabatan;
        $data['avgSkala100Lainnya'] = $rekap['avg_skala_100_lainnya'];
        $data['avgSkala100Count'] = $rekap['avg_skala_100_count'];
        $data['avgSkala100Total'] = $rekap['avg_skala_100_total'];
        $data['chartReguLabels'] = $chartReguLabels;
        $data['chartReguValues'] = $chartReguValues;
        $data['chartJabatanLabels'] = $chartJabatanLabels;
        $data['chartJabatanValues'] = $chartJabatanValues;
        $data['chartKaryawanLabels'] = $chartKaryawanLabels;
        $data['chartKaryawanValues'] = $chartKaryawanValues;
        $data['adaData'] = $adaData;
        $data['adaChartRegu'] = count(array_filter($chartReguValues, function($v){ return $v !== null; })) > 0;
        $data['adaChartJabatan'] = count(array_filter($chartJabatanValues, function($v){ return $v !== null; })) > 0;
        $data['adaChartKaryawan'] = count(array_filter($chartKaryawanValues, function($v){ return $v !== null; })) > 0;
        $data['periodeDisahkan'] = $this->Kpi_model->isPeriodeDisahkan($periode);
        $this->render('dashboard/manajemen', $data);
    }
}
