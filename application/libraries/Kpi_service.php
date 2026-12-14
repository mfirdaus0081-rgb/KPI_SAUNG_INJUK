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

    /** Cache per request: hindari hitung/query berulang (A-19/A-20/A-21). */
    private $cacheKaryawanAktif = null;
    private $cacheRegu = null;
    private $cacheJabatan = null;
    private $cacheIndikator = null;
    private $cacheRealisasi = [];
    private $cacheHasil = [];
    private $cacheSemua = [];
    private $cacheRekapRegu = [];
    private $cacheRekapJabatan = [];

    public function __construct()
    {
        $this->CI =& get_instance();
        $this->CI->load->model('Kpi_model');
    }

    /** Kosongkan cache (dipakai bila data berubah dalam satu request). */
    public function resetCache()
    {
        $this->cacheKaryawanAktif = null;
        $this->cacheRegu = null;
        $this->cacheJabatan = null;
        $this->cacheIndikator = null;
        $this->cacheRealisasi = [];
        $this->cacheHasil = [];
        $this->cacheSemua = [];
        $this->cacheRekapRegu = [];
        $this->cacheRekapJabatan = [];
    }

    private function karyawanAktif()
    {
        if ($this->cacheKaryawanAktif === null) {
            $this->cacheKaryawanAktif = $this->CI->Kpi_model->getKaryawanAktif();
        }
        return $this->cacheKaryawanAktif;
    }

    /** Daftar karyawan aktif (di-cache per request) untuk controller/view. */
    public function karyawanAktifList()
    {
        return $this->karyawanAktif();
    }

    private function indikatorPerJabatan()
    {
        if ($this->cacheIndikator === null) {
            $this->cacheIndikator = $this->CI->Kpi_model->getIndikatorGroupedByJabatan();
        }
        return $this->cacheIndikator;
    }

    /** @return array [karyawan_id][indikator_id][] baris realisasi (satu query per periode). */
    private function realisasiPeriode($periode, $sampaiTanggal = null)
    {
        $key = $periode . '|' . ($sampaiTanggal !== null ? $sampaiTanggal : '');
        if (!isset($this->cacheRealisasi[$key])) {
            $this->cacheRealisasi[$key] = $this->CI->Kpi_model->getRealisasiBatch($periode, $sampaiTanggal);
        }
        return $this->cacheRealisasi[$key];
    }

    /**
     * Cek apakah karyawan adalah Kepala Cabang. Memakai nama jabatan (konstanta
     * JABATAN_KEPALA_CABANG) supaya tidak bergantung pada id auto increment.
     */
    public function isKepalaCabang($karyawan)
    {
        return is_array($karyawan)
            && isset($karyawan['jabatan_nama'])
            && $karyawan['jabatan_nama'] === JABATAN_KEPALA_CABANG;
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
     * $rows: array of ['pembilang'=>, 'penyebut'=>, 'tanggal'?, 'id'?]
     */
    public function hitungRealisasi($tipeData, $rows)
    {
        $sumPembilang = 0.0;
        $sumPenyebut = 0.0;
        $count = 0;
        foreach ($rows as $r) {
            $sumPembilang += (float)$r['pembilang'];
            $sumPenyebut += (float)$r['penyebut'];
            $count++;
        }
        if ($count === 0) return null; // belum ada data

        switch ($tipeData) {
            case 'persen':
                // SUM(pembilang) / SUM(penyebut) * 100. Penyebut 0 = belum ada data (A-11).
                return $sumPenyebut > 0 ? ($sumPembilang / $sumPenyebut) * 100.0 : null;
            case 'jumlah':
                return $sumPembilang;
            case 'rata_rata':
                // SUM(pembilang) / SUM(penyebut) (penyebut = jumlah responden/hari).
                // Penyebut 0 = belum ada data (A-11).
                return $sumPenyebut > 0 ? ($sumPembilang / $sumPenyebut) : null;
            case 'langsung':
                // Nilai bulanan = entri tanggal terbaru (tanggal DESC, id DESC).
                // Diurutkan di sini agar deterministik walau $rows tidak terurut (A-12).
                $terbaru = null;
                foreach ($rows as $r) {
                    $tgl = isset($r['tanggal']) ? (string)$r['tanggal'] : '';
                    $id = isset($r['id']) ? (int)$r['id'] : 0;
                    if ($terbaru === null
                        || $tgl > $terbaru['tanggal']
                        || ($tgl === $terbaru['tanggal'] && $id > $terbaru['id'])) {
                        $terbaru = ['tanggal' => $tgl, 'id' => $id, 'nilai' => (float)$r['pembilang']];
                    }
                }
                return $terbaru !== null ? $terbaru['nilai'] : null;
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
     *
     * Aturan kelengkapan (A-09): nilai akhir hanya dihitung jika SEMUA indikator
     * sudah punya realisasi. Jika belum lengkap, nilai_akhir/kategori = null dan
     * status "Belum lengkap (x dari y KPI)" ditampilkan oleh view. Perbedaan
     * "belum diisi" (realisasi null) vs nilai 0 tetap dijaga.
     *
     * Return: ['indikator'=>[...], 'nilai_akhir'=>, 'nilai_skala_100'=>, 'kategori'=>,
     *          'sementara'=>bool, 'ada_data'=>bool, 'lengkap'=>bool,
     *          'kpi_terisi'=>int, 'kpi_total'=>int]
     */
    public function hitungKaryawanPeriode($karyawan, $periode, $sampaiTanggal = null, $avgSkala100Lainnya = null)
    {
        $karyawanId = (int)$karyawan['id'];
        $cacheKey = $karyawanId . '|' . $periode . '|' . ($sampaiTanggal !== null ? $sampaiTanggal : '')
            . '|' . ($avgSkala100Lainnya !== null ? sprintf('%.6f', (float)$avgSkala100Lainnya) : '-');
        if (isset($this->cacheHasil[$cacheKey])) {
            return $this->cacheHasil[$cacheKey];
        }

        $indikator = $this->indikatorPerJabatan()[(int)$karyawan['jabatan_id']] ?? [];
        $realisasiKaryawan = $this->realisasiPeriode($periode, $sampaiTanggal)[$karyawanId] ?? [];

        $hasil = [];
        $totalNilai = 0.0;
        $adaData = false;
        $sementara = false;
        $terisi = 0;

        // Tentukan mode sementara: jika sampaiTanggal diisi dan bukan hari terakhir bulan tsb
        if ($sampaiTanggal) {
            $lastDay = date('Y-m-t', strtotime($periode . '-01'));
            if ($sampaiTanggal < $lastDay) {
                $sementara = true;
            }
        }

        foreach ($indikator as $ind) {
            $rows = $realisasiKaryawan[(int)$ind['id']] ?? [];
            $row = $this->hitungSatuIndikator($ind, $rows, $avgSkala100Lainnya);
            if ($row['realisasi'] !== null) {
                $adaData = true;
                $terisi++;
            }
            $totalNilai += $row['kontribusi'];
            $hasil[] = $row;
        }

        $totalKpi = count($indikator);
        $lengkap = ($totalKpi > 0 && $terisi === $totalKpi);
        $nilaiAkhir = $lengkap ? $totalNilai : null; // skala 1-5, hanya jika lengkap

        $out = [
            'indikator' => $hasil,
            'nilai_akhir' => $nilaiAkhir,
            'nilai_akhir_bulat' => $nilaiAkhir !== null ? round($nilaiAkhir, 2) : null,
            'nilai_skala_100' => $nilaiAkhir !== null ? ($nilaiAkhir / 5.0) * 100.0 : null,
            'kategori' => $nilaiAkhir !== null ? $this->kategori($nilaiAkhir) : null,
            'sementara' => $sementara,
            'ada_data' => $adaData,
            'lengkap' => $lengkap,
            'kpi_terisi' => $terisi,
            'kpi_total' => $totalKpi,
        ];
        $this->cacheHasil[$cacheKey] = $out;
        return $out;
    }

    /** Hitung satu indikator dari baris realisasi yang sudah di-batch. */
    protected function hitungSatuIndikator($ind, $rows, $avgSkala100Lainnya)
    {
        $realisasi = null;

        // K4 Kepala Cabang: otomatis dari rata-rata nilai skala 100 29 karyawan lain
        if ($ind['sumber'] === 'otomatis') {
            $realisasi = $avgSkala100Lainnya; // bisa null jika belum dihitung
        } else {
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
     *
     * Hanya karyawan yang KPI-nya LENGKAP yang masuk rata-rata (A-10). Karyawan
     * belum lengkap tetap dikembalikan agar bisa ditampilkan statusnya, tetapi
     * tidak memengaruhi agregat. Hitungan "n dari m karyawan" disertakan.
     *
     * Return array keyed by karyawan_id.
     */
    public function hitungSemuaKaryawan($periode, $sampaiTanggal = null)
    {
        $cacheKey = $periode . '|' . ($sampaiTanggal !== null ? $sampaiTanggal : '');
        if (isset($this->cacheSemua[$cacheKey])) {
            return $this->cacheSemua[$cacheKey];
        }

        $karyawanList = $this->karyawanAktif();
        $nonKepala = [];
        $kepala = null;
        foreach ($karyawanList as $k) {
            if ($this->isKepalaCabang($k)) {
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
            if ($h['lengkap']) {
                $sumSkala100 += $h['nilai_skala_100'];
                $countSkala++;
            }
        }
        $avgSkala100Lainnya = $countSkala > 0 ? ($sumSkala100 / $countSkala) : null;

        if ($kepala) {
            $result[$kepala['id']] = $this->hitungKaryawanPeriode($kepala, $periode, $sampaiTanggal, $avgSkala100Lainnya);
        }

        $out = [
            'per_karyawan' => $result,
            'avg_skala_100_lainnya' => $avgSkala100Lainnya,
            'avg_skala_100_count' => $countSkala,
            'avg_skala_100_total' => count($nonKepala),
            'karyawan_total' => count($karyawanList),
        ];
        $this->cacheSemua[$cacheKey] = $out;
        return $out;
    }

    /**
     * Rekap per regu (rata-rata nilai akhir anggota yang LENGKAP, termasuk ketua).
     * $all boleh dioper dari hitungSemuaKaryawan() agar tidak dihitung ulang.
     */
    public function rekapRegu($periode, $sampaiTanggal = null, $all = null)
    {
        $cacheKey = $periode . '|' . ($sampaiTanggal !== null ? $sampaiTanggal : '') . '|' . ($all === null ? 'auto' : 'given');
        if ($all === null && isset($this->cacheRekapRegu[$cacheKey])) {
            return $this->cacheRekapRegu[$cacheKey];
        }

        if ($all === null) {
            $all = $this->hitungSemuaKaryawan($periode, $sampaiTanggal);
        }
        $karyawanList = $this->karyawanAktif();
        if ($this->cacheRegu === null) {
            $this->cacheRegu = $this->CI->Kpi_model->getRegu();
        }
        $regu = $this->cacheRegu;
        $byRegu = [];
        foreach ($regu as $r) {
            $byRegu[$r['id']] = [
                'id' => $r['id'],
                'nama' => $r['nama'],
                'total' => 0.0,
                'count' => 0,
                'jumlah_anggota' => 0,
                'anggota' => [],
            ];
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
                'lengkap' => $h['lengkap'],
                'kpi_terisi' => $h['kpi_terisi'],
                'kpi_total' => $h['kpi_total'],
            ];
            $byRegu[$rid]['jumlah_anggota']++;
            if ($h['lengkap']) {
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
        $out = [
            'regu' => $byRegu,
            'per_karyawan' => $all['per_karyawan'],
            'avg_skala_100_lainnya' => $all['avg_skala_100_lainnya'],
            'avg_skala_100_count' => $all['avg_skala_100_count'],
            'avg_skala_100_total' => $all['avg_skala_100_total'],
            'karyawan_total' => $all['karyawan_total'],
        ];
        if ($all !== null) {
            $this->cacheRekapRegu[$cacheKey] = $out;
        }
        return $out;
    }

    /** Rekap per jabatan (rata-rata nilai akhir karyawan lengkap). $all opsional. */
    public function rekapJabatan($periode, $sampaiTanggal = null, $all = null)
    {
        $cacheKey = $periode . '|' . ($sampaiTanggal !== null ? $sampaiTanggal : '') . '|' . ($all === null ? 'auto' : 'given');
        if ($all === null && isset($this->cacheRekapJabatan[$cacheKey])) {
            return $this->cacheRekapJabatan[$cacheKey];
        }

        if ($all === null) {
            $all = $this->hitungSemuaKaryawan($periode, $sampaiTanggal);
        }
        $karyawanList = $this->karyawanAktif();
        if ($this->cacheJabatan === null) {
            $this->cacheJabatan = $this->CI->Kpi_model->getJabatan();
        }
        $jabatan = $this->cacheJabatan;
        $by = [];
        foreach ($jabatan as $j) {
            $by[$j['id']] = ['id'=>$j['id'],'nama'=>$j['nama'],'total'=>0.0,'count'=>0,'jumlah'=>0];
        }
        foreach ($karyawanList as $k) {
            $h = $all['per_karyawan'][$k['id']] ?? null;
            if (!$h) continue;
            $jid = (int)$k['jabatan_id'];
            $by[$jid]['jumlah']++;
            if (!$h['lengkap']) continue;
            $by[$jid]['total'] += $h['nilai_akhir'];
            $by[$jid]['count']++;
        }
        foreach ($by as &$j) {
            $j['rata_rata'] = $j['count'] > 0 ? ($j['total'] / $j['count']) : null;
            $j['rata_rata_bulat'] = $j['rata_rata'] !== null ? round($j['rata_rata'], 2) : null;
            $j['kategori'] = $j['rata_rata'] !== null ? $this->kategori($j['rata_rata']) : '-';
        }
        unset($j);
        if ($all !== null) {
            $this->cacheRekapJabatan[$cacheKey] = $by;
        }
        return $by;
    }

    /**
     * Label status konsisten untuk dashboard/rekap/detail/pengesahan (A-09/A-33).
     * Karyawan lengkap memakai kategori; belum lengkap menyebut x dari y KPI.
     */
    public function labelKelengkapan($hasil)
    {
        if (!empty($hasil['lengkap'])) {
            return $hasil['kategori'] !== null ? $hasil['kategori'] : 'Lengkap';
        }
        if (!empty($hasil['ada_data'])) {
            return 'Belum lengkap (' . (int)$hasil['kpi_terisi'] . ' dari ' . (int)$hasil['kpi_total'] . ' KPI)';
        }
        return 'Belum ada data';
    }

    /** Format angka tampil: bulatkan wajar. */
    public function fmt($num, $dec = 2)
    {
        if ($num === null) return '-';
        return number_format((float)$num, $dec, ',', '.');
    }

    /** Label status periode yang konsisten di seluruh halaman (A-33). */
    public function labelPeriode($disahkan)
    {
        return $disahkan ? 'Disahkan' : 'Terbuka';
    }

    /** Kelas badge Tailwind untuk label status/kategori (A-33, satu sumber). */
    public function kelasBadge($label)
    {
        switch ($label) {
            case 'Sangat Baik':
                return 'bg-emerald-100 text-emerald-800';
            case 'Baik':
                return 'bg-green-100 text-green-800';
            case 'Cukup':
                return 'bg-amber-100 text-amber-800';
            case 'Kurang':
                return 'bg-orange-100 text-orange-800';
            case 'Sangat Kurang':
                return 'bg-red-100 text-red-800';
            case 'Disahkan':
                return 'bg-emerald-100 text-emerald-800';
            case 'Terbuka':
                return 'bg-amber-100 text-amber-800';
            case 'Sementara':
                return 'bg-blue-100 text-blue-800';
            case 'Belum ada data':
                return 'bg-stone-100 text-stone-700';
            default:
                if (strpos((string)$label, 'Belum lengkap') === 0) {
                    return 'bg-amber-100 text-amber-800';
                }
                return 'bg-stone-100 text-stone-700';
        }
    }
}
