<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Kpi_service: satu-satunya tempat logika hitung KPI.
 * Dipakai semua halaman agar hasil konsisten.
 *
 * Aturan (wajib): capaian naik = real/target*100; turun = (2*target-real)/target*100 (negatif -> 0).
 * Skor: >=100->5, 90-<100->4, 80-<90->3, 70-<80->2, <70->1.
 * Nilai akhir = sum(bobot*skor) dengan bobot dalam persen (30 => 0.30). Skala 100 = nilai/5*100.
 * Kategori ditentukan dari nilai akhir yang DIBULATKAN 2 desimal (hindari floating point).
 * Bulanan = gabungan data sebulan (bukan rata-rata harian). Harian = kumulatif awal bulan s.d. tanggal.
 */
class Kpi_service
{
    protected $CI;

    public function __construct()
    {
        $this->CI =& get_instance();
        $this->CI->load->model('Kpi_model');
    }

    /** Konversi capaian (%) ke skor 1-5. */
    public function skorDariCapaian($capaian)
    {
        if ($capaian >= 100) return 5;
        if ($capaian >= 90) return 4;
        if ($capaian >= 80) return 3;
        if ($capaian >= 70) return 2;
        return 1;
    }

    /** Kategori dari nilai akhir (1-5). Nilai dibulatkan 2 desimal dulu. */
    public function kategori($nilaiAkhir)
    {
        $n = round((float)$nilaiAkhir, 2);
        if ($n >= 4.50) return 'Sangat Baik';
        if ($n >= 3.75) return 'Baik';
        if ($n >= 3.00) return 'Cukup';
        if ($n >= 2.00) return 'Kurang';
        return 'Sangat Kurang';
    }

    /**
     * Hitung realisasi gabungan dari sekumpulan baris kpi_realisasi untuk satu indikator.
     * $rows: array of ['pembilang'=>, 'penyebut'=>]
     */
    public function hitungRealisasi($tipeData, $rows)
    {
        $sumPembilang = 0.0;
        $sumPenyebut = 0.0;
        $count = 0;
        $last = null;
        foreach ($rows as $r) {
            $sumPembilang += (float)$r['pembilang'];
            $sumPenyebut += (float)$r['penyebut'];
            $count++;
            $last = (float)$r['pembilang'];
        }
        if ($count === 0) return null; // belum ada data

        switch ($tipeData) {
            case 'persen':
                // SUM(pembilang) / SUM(penyebut) * 100
                return $sumPenyebut > 0 ? ($sumPembilang / $sumPenyebut) * 100.0 : 0.0;
            case 'jumlah':
                return $sumPembilang;
            case 'rata_rata':
                // SUM(pembilang) / SUM(penyebut) (penyebut = jumlah responden/hari)
                return $sumPenyebut > 0 ? ($sumPembilang / $sumPenyebut) : 0.0;
            case 'langsung':
                // nilai bulanan apa adanya; jika ada beberapa entri pakai yang terakhir (atau satu-satunya)
                return $last;
            default:
                return $sumPembilang;
        }
    }

    /** Hitung capaian (%) berdasarkan arah. Target turun harus > 0. */
    public function hitungCapaian($arah, $realisasi, $target)
    {
        $target = (float)$target;
        $realisasi = (float)$realisasi;
        if ($target <= 0.0) {
            return 0.0; // guard; validasi input harus mencegah ini
        }
        if ($arah === 'turun') {
            $c = ((2 * $target - $realisasi) / $target) * 100.0;
            return $c < 0 ? 0.0 : $c; // negatif dianggap 0%
        }
        // arah naik
        return ($realisasi / $target) * 100.0;
    }

    /**
     * Ambil indikator untuk karyawan (berdasarkan jabatan) + realisasi teragregasi untuk periode.
     * $periode: 'YYYY-MM'. $sampaiTanggal: 'YYYY-MM-DD' atau null (seluruh bulan).
     * Return: ['indikator'=>[...], 'nilai_akhir'=>, 'nilai_skala_100'=>, 'kategori'=>, 'sementara'=>bool, 'ada_data'=>bool]
     */
    public function hitungKaryawanPeriode($karyawan, $periode, $sampaiTanggal = null, $avgSkala100Lainnya = null)
    {
        $indikator = $this->CI->Kpi_model->getIndikatorByJabatan($karyawan['jabatan_id']);
        $hasil = [];
        $totalNilai = 0.0;
        $adaData = false;
        $sementara = false;

        // Tentukan mode sementara: jika sampaiTanggal diisi dan bukan hari terakhir bulan tsb
        if ($sampaiTanggal) {
            $lastDay = date('Y-m-t', strtotime($periode . '-01'));
            if ($sampaiTanggal < $lastDay) {
                $sementara = true;
            }
        }

        foreach ($indikator as $ind) {
            $row = $this->hitungSatuIndikator($karyawan, $ind, $periode, $sampaiTanggal, $avgSkala100Lainnya);
            if ($row['realisasi'] !== null) $adaData = true;
            $totalNilai += $row['kontribusi'];
            $hasil[] = $row;
        }

        $nilaiAkhir = $totalNilai; // skala 1-5
        $nilaiBulat = round($nilaiAkhir, 2);
        return [
            'indikator' => $hasil,
            'nilai_akhir' => $nilaiAkhir,
            'nilai_akhir_bulat' => $nilaiBulat,
            'nilai_skala_100' => ($nilaiAkhir / 5.0) * 100.0,
            'kategori' => $this->kategori($nilaiAkhir),
            'sementara' => $sementara,
            'ada_data' => $adaData,
        ];
    }

    /** Hitung satu indikator. $avgSkala100Lainnya dipakai khusus K4 Kepala Cabang (otomatis). */
    protected function hitungSatuIndikator($karyawan, $ind, $periode, $sampaiTanggal, $avgSkala100Lainnya)
    {
        $realisasi = null;

        // K4 Kepala Cabang: otomatis dari rata-rata nilai skala 100 29 karyawan lain
        if ($ind['sumber'] === 'otomatis') {
            $realisasi = $avgSkala100Lainnya; // bisa null jika belum dihitung
        } else {
            $rows = $this->CI->Kpi_model->getRealisasiRows($karyawan['id'], $ind['id'], $periode, $sampaiTanggal);
            $realisasi = $this->hitungRealisasi($ind['tipe_data'], $rows);
        }

        $capaian = null;
        $skor = 0;
        $kontribusi = 0.0;
        if ($realisasi !== null) {
            $capaian = $this->hitungCapaian($ind['arah'], $realisasi, $ind['target']);
            $skor = $this->skorDariCapaian($capaian);
            $kontribusi = ((float)$ind['bobot'] / 100.0) * $skor;
        }

        return [
            'id' => $ind['id'],
            'kode' => $ind['kode'],
            'nama' => $ind['nama'],
            'arah' => $ind['arah'],
            'bobot' => (float)$ind['bobot'],
            'target' => (float)$ind['target'],
            'satuan' => $ind['satuan'],
            'tipe_data' => $ind['tipe_data'],
            'sumber' => $ind['sumber'],
            'realisasi' => $realisasi,
            'capaian' => $capaian,
            'skor' => $skor,
            'kontribusi' => $kontribusi,
        ];
    }

    /**
     * Hitung nilai semua karyawan aktif untuk periode. Kepala Cabang dihitung PALING AKHIR
     * karena K4-nya bergantung pada rata-rata 29 karyawan lain.
     * Return array keyed by karyawan_id.
     */
    public function hitungSemuaKaryawan($periode, $sampaiTanggal = null)
    {
        $karyawanList = $this->CI->Kpi_model->getKaryawanAktif();
        $nonKepala = [];
        $kepala = null;
        foreach ($karyawanList as $k) {
            if ((int)$k['jabatan_id'] === 8) { // Kepala Cabang
                $kepala = $k;
            } else {
                $nonKepala[] = $k;
            }
        }

        $result = [];
        $sumSkala100 = 0.0;
        $countSkala = 0;
        foreach ($nonKepala as $k) {
            $h = $this->hitungKaryawanPeriode($k, $periode, $sampaiTanggal, null);
            $result[$k['id']] = $h;
            if ($h['ada_data']) {
                $sumSkala100 += $h['nilai_skala_100'];
                $countSkala++;
            }
        }
        $avgSkala100Lainnya = $countSkala > 0 ? ($sumSkala100 / $countSkala) : null;

        if ($kepala) {
            $result[$kepala['id']] = $this->hitungKaryawanPeriode($kepala, $periode, $sampaiTanggal, $avgSkala100Lainnya);
        }

        return ['per_karyawan' => $result, 'avg_skala_100_lainnya' => $avgSkala100Lainnya];
    }

    /** Rekap per regu (rata-rata nilai akhir anggota, termasuk ketua). */
    public function rekapRegu($periode, $sampaiTanggal = null)
    {
        $all = $this->hitungSemuaKaryawan($periode, $sampaiTanggal);
        $karyawanList = $this->CI->Kpi_model->getKaryawanAktif();
        $regu = $this->CI->Kpi_model->getRegu();
        $byRegu = [];
        foreach ($regu as $r) {
            $byRegu[$r['id']] = ['id' => $r['id'], 'nama' => $r['nama'], 'total' => 0.0, 'count' => 0, 'anggota' => []];
        }
        foreach ($karyawanList as $k) {
            if (empty($k['regu_id'])) continue; // Admin & Kepala Cabang tidak masuk regu
            $h = $all['per_karyawan'][$k['id']] ?? null;
            if (!$h) continue;
            $rid = (int)$k['regu_id'];
            $byRegu[$rid]['anggota'][] = [
                'karyawan' => $k,
                'nilai' => $h['nilai_akhir'],
                'nilai_bulat' => $h['nilai_akhir_bulat'],
                'kategori' => $h['kategori'],
                'ada_data' => $h['ada_data'],
            ];
            if ($h['ada_data']) {
                $byRegu[$rid]['total'] += $h['nilai_akhir'];
                $byRegu[$rid]['count']++;
            }
        }
        foreach ($byRegu as &$r) {
            $r['rata_rata'] = $r['count'] > 0 ? ($r['total'] / $r['count']) : null;
            $r['rata_rata_bulat'] = $r['rata_rata'] !== null ? round($r['rata_rata'], 2) : null;
            $r['kategori'] = $r['rata_rata'] !== null ? $this->kategori($r['rata_rata']) : '-';
        }
        unset($r);
        return ['regu' => $byRegu, 'per_karyawan' => $all['per_karyawan'], 'avg_skala_100_lainnya' => $all['avg_skala_100_lainnya']];
    }

    /** Rekap per jabatan (rata-rata nilai akhir). */
    public function rekapJabatan($periode, $sampaiTanggal = null)
    {
        $all = $this->hitungSemuaKaryawan($periode, $sampaiTanggal);
        $karyawanList = $this->CI->Kpi_model->getKaryawanAktif();
        $jabatan = $this->CI->Kpi_model->getJabatan();
        $by = [];
        foreach ($jabatan as $j) {
            $by[$j['id']] = ['id'=>$j['id'],'nama'=>$j['nama'],'total'=>0.0,'count'=>0];
        }
        foreach ($karyawanList as $k) {
            $h = $all['per_karyawan'][$k['id']] ?? null;
            if (!$h || !$h['ada_data']) continue;
            $jid = (int)$k['jabatan_id'];
            $by[$jid]['total'] += $h['nilai_akhir'];
            $by[$jid]['count']++;
        }
        foreach ($by as &$j) {
            $j['rata_rata'] = $j['count'] > 0 ? ($j['total'] / $j['count']) : null;
            $j['rata_rata_bulat'] = $j['rata_rata'] !== null ? round($j['rata_rata'], 2) : null;
            $j['kategori'] = $j['rata_rata'] !== null ? $this->kategori($j['rata_rata']) : '-';
        }
        unset($j);
        return $by;
    }

    /** Format angka tampil: bulatkan wajar. */
    public function fmt($num, $dec = 2)
    {
        if ($num === null) return '-';
        return number_format((float)$num, $dec, ',', '.');
    }
}
