<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Penilaian_dummy: utilitas CLI untuk mereset data penilaian dan mengisi data
 * dummy lokal. Hanya dipakai oleh Tools (CLI); tidak dipakai halaman web.
 *
 * Tabel penilaian: kpi_realisasi, pengesahan, pengesahan_riwayat, feedback,
 * kpi_audit_log. Tabel master (jabatan, regu, karyawan, pengguna,
 * kpi_indikator) tidak pernah diubah.
 *
 * Nilai KPI tetap dihitung on-the-fly oleh Kpi_service; tidak ada tabel hasil
 * tersimpan yang perlu direset.
 */
class Penilaian_dummy
{
    /** Urutan hapus: anak/riwayat dulu, baru data utama. */
    protected $tabelPenilaian = [
        'kpi_audit_log',
        'pengesahan_riwayat',
        'pengesahan',
        'feedback',
        'kpi_realisasi',
    ];

    protected $tabelMaster = [
        'jabatan',
        'regu',
        'karyawan',
        'pengguna',
        'kpi_indikator',
    ];

    protected $periodeSeed = ['2026-09', '2026-10', '2026-11', '2026-12'];

    protected $CI;

    public function __construct()
    {
        $this->CI =& get_instance();
        $this->CI->load->database();
        $this->CI->load->model('Kpi_model');
        $this->CI->load->model('Pengesahan_model');
        $this->CI->load->library('Kpi_service');
    }

    public function tabelPenilaian()
    {
        return $this->tabelPenilaian;
    }

    public function tabelMaster()
    {
        return $this->tabelMaster;
    }

    public function periodeSeed()
    {
        return $this->periodeSeed;
    }

    /** @return array tabel => jumlah baris (urutan dipertahankan). */
    public function hitungBaris(array $tabel)
    {
        $hasil = [];
        foreach ($tabel as $t) {
            $hasil[$t] = (int)$this->CI->db->count_all($t);
        }
        return $hasil;
    }

    public function hitungMaster()
    {
        return $this->hitungBaris($this->tabelMaster);
    }

    /**
     * Kosongkan semua tabel penilaian dalam satu transaksi.
     * DELETE (bukan TRUNCATE) karena TRUNCATE memicu implicit commit di MySQL.
     *
     * @return array ['ok'=>bool, 'sebelum'=>array, 'sesudah'=>array|null]
     */
    public function resetSemua()
    {
        $sebelum = $this->hitungBaris($this->tabelPenilaian);

        if (!($this->CI->db->trans_begin())) {
            return ['ok' => false, 'sebelum' => $sebelum, 'sesudah' => null];
        }

        foreach ($this->tabelPenilaian as $tabel) {
            // Query Builder CI3 menolak DELETE tanpa WHERE; pakai kondisi selalu benar
            // agar tetap bisa dibungkus transaksi (TRUNCATE memicu implicit commit).
            $this->CI->db->where('1 = 1', null, false)->delete($tabel);
        }

        if ($this->CI->db->trans_status() === false) {
            $this->CI->db->trans_rollback();
            return ['ok' => false, 'sebelum' => $sebelum, 'sesudah' => null];
        }

        $this->CI->db->trans_commit();

        return [
            'ok' => true,
            'sebelum' => $sebelum,
            'sesudah' => $this->hitungBaris($this->tabelPenilaian),
        ];
    }

    /**
     * Isi data dummy 2026-09..2026-12. Deterministik (mt_srand(42)).
     * Periode yang di-seed dibersihkan lebih dulu agar aman dijalankan ulang.
     *
     * @return array
     */
    public function seedDummy()
    {
        mt_srand(42);

        $masterSebelum = $this->hitungMaster();

        $pemilik = $this->CI->db->select('id')
            ->from('pengguna')
            ->where('role', 'pemilik')
            ->order_by('id', 'ASC')
            ->limit(1)
            ->get()->row_array();
        if (!$pemilik) {
            return $this->gagal('Akun pemilik tidak ditemukan di tabel pengguna.', $masterSebelum);
        }

        $kepala = $this->CI->Kpi_model->getKepalaCabang();
        if (!$kepala) {
            return $this->gagal('Karyawan Kepala Cabang aktif tidak ditemukan.', $masterSebelum);
        }

        $kepalaPengguna = $this->CI->db->select('id')
            ->from('pengguna')
            ->where('karyawan_id', (int)$kepala['id'])
            ->limit(1)
            ->get()->row_array();
        if (!$kepalaPengguna) {
            return $this->gagal('Akun pengguna Kepala Cabang tidak ditemukan.', $masterSebelum);
        }

        $karyawanList = $this->CI->Kpi_model->getKaryawanAktif();
        $indikatorByJabatan = $this->CI->Kpi_model->getIndikatorGroupedByJabatan();
        $penggunaByKaryawan = $this->penggunaByKaryawan();

        // Rentang faktor sesuai tier. Sub-band bawah/atas dipilih agar hasil skor
        // tetap di pita tier yang dimaksud (batas skor Kpi_service: 100/90/80/70),
        // jadi keempat kategori konsisten muncul di periode lengkap.
        $tierPlan = [
            ['nama' => 'Sangat Baik', 'jumlah' => 4, 'min' => 1.00, 'max' => 1.08],
            ['nama' => 'Baik',        'jumlah' => 10, 'min' => 0.95, 'max' => 0.99],
            ['nama' => 'Cukup',       'jumlah' => 9, 'min' => 0.85, 'max' => 0.89],
            ['nama' => 'Kurang',      'jumlah' => 6, 'min' => 0.72, 'max' => 0.79],
        ];

        $nonKepala = [];
        foreach ($karyawanList as $k) {
            if (!$this->CI->kpi_service->isKepalaCabang($k)) {
                $nonKepala[] = $k;
            }
        }

        $tierPerKaryawan = [];
        $idx = 0;
        foreach ($tierPlan as $plan) {
            for ($i = 0; $i < (int)$plan['jumlah']; $i++) {
                if (!isset($nonKepala[$idx])) {
                    return $this->gagal('Jumlah karyawan non-Kepala Cabang kurang dari rencana tier.', $masterSebelum);
                }
                $tierPerKaryawan[(int)$nonKepala[$idx]['id']] = $plan;
                $idx++;
            }
        }
        // Kepala Cabang memakai tier Baik.
        $tierPerKaryawan[(int)$kepala['id']] = $tierPlan[1];

        // 2026-12: tiga karyawan parsial, satu karyawan tanpa data sama sekali.
        $lewatiKpiDesember = [
            'SI-002' => ['K1', 'K5'],
            'SI-010' => ['K2', 'K4'],
            'SI-020' => ['K2'],
        ];
        $tanpaDataDesember = ['SI-029'];

        $nikById = [];
        foreach ($karyawanList as $k) {
            $nikById[(int)$k['id']] = $k['nik'];
        }

        $contohNovember = $this->dataContohNovember();
        $diinputOleh = (int)$kepalaPengguna['id'];

        $rowsRealisasi = [];

        foreach (['2026-09', '2026-10'] as $periode) {
            foreach ($karyawanList as $k) {
                $jid = (int)$k['jabatan_id'];
                $plan = $tierPerKaryawan[(int)$k['id']];
                foreach ($indikatorByJabatan[$jid] ?? [] as $ind) {
                    if ($ind['sumber'] === 'otomatis') {
                        continue;
                    }
                    $faktor = $this->faktorAcak($plan['min'], $plan['max']);
                    $rowsRealisasi[] = $this->barisDummy((int)$k['id'], $ind, $periode, $faktor, $diinputOleh);
                }
            }
        }

        // 2026-11: angka dari realisasi-contoh.md (K4 Kepala Cabang otomatis, tidak diseed).
        foreach ($karyawanList as $k) {
            $nik = $k['nik'];
            if (!isset($contohNovember[$nik])) {
                continue;
            }
            $nilai = $contohNovember[$nik];
            $jid = (int)$k['jabatan_id'];
            foreach ($indikatorByJabatan[$jid] ?? [] as $ind) {
                if ($ind['sumber'] === 'otomatis') {
                    continue;
                }
                $pos = (int)substr($ind['kode'], 1) - 1;
                if (!array_key_exists($pos, $nilai)) {
                    continue;
                }
                $rowsRealisasi[] = $this->barisContoh(
                    (int)$k['id'],
                    $ind,
                    '2026-11',
                    $nilai[$pos],
                    $diinputOleh
                );
            }
        }

        // 2026-12: dummy parsial.
        foreach ($karyawanList as $k) {
            $nik = $k['nik'];
            if (in_array($nik, $tanpaDataDesember, true)) {
                continue;
            }
            $jid = (int)$k['jabatan_id'];
            $plan = $tierPerKaryawan[(int)$k['id']];
            $lewati = $lewatiKpiDesember[$nik] ?? [];
            foreach ($indikatorByJabatan[$jid] ?? [] as $ind) {
                if ($ind['sumber'] === 'otomatis') {
                    continue;
                }
                if (in_array($ind['kode'], $lewati, true)) {
                    continue;
                }
                $faktor = $this->faktorAcak($plan['min'], $plan['max']);
                $rowsRealisasi[] = $this->barisDummy((int)$k['id'], $ind, '2026-12', $faktor, $diinputOleh);
            }
        }

        // Pengesahan 2026-09 & 2026-10 (satu baris per periode untuk Kepala Cabang,
        // sama seperti alur Pengesahan controller) + riwayat.
        $rowsPengesahan = [];
        $rowsRiwayat = [];
        foreach (['2026-09', '2026-10'] as $periode) {
            $berikut = date('Y-m', strtotime($periode . '-01 +1 month'));
            $waktu = $berikut . '-02 09:00:00';
            $catatan = 'Pengesahan data dummy periode ' . $periode . '.';
            $rowsPengesahan[] = [
                'periode' => $periode,
                'karyawan_id' => (int)$kepala['id'],
                'disahkan_oleh' => (int)$pemilik['id'],
                'catatan' => $catatan,
                'status' => Pengesahan_model::STATUS_DISAHKAN,
                'disahkan_pada' => $waktu,
            ];
            $rowsRiwayat[] = [
                'periode' => $periode,
                'karyawan_id' => (int)$kepala['id'],
                'aksi' => 'sahkan',
                'pengguna_id' => (int)$pemilik['id'],
                'catatan' => $catatan,
                'dibuat_pada' => $waktu,
            ];
        }

        // 6 feedback periode 2026-10: 3 catatan Kepala Cabang + 3 tanggapan karyawan.
        $rowsFeedback = $this->feedbackOktober($penggunaByKaryawan, (int)$kepalaPengguna['id']);

        // Tulis dalam satu transaksi. Bersihkan hanya periode yang di-seed dulu.
        if (!($this->CI->db->trans_begin())) {
            return $this->gagal('Gagal memulai transaksi database.', $masterSebelum);
        }

        $this->hapusPeriodeSeed();

        if (!$this->CI->db->insert_batch('pengesahan', $rowsPengesahan)) {
            $this->CI->db->trans_rollback();
            return $this->gagal('Gagal menulis tabel pengesahan.', $masterSebelum);
        }
        if (!$this->CI->db->insert_batch('pengesahan_riwayat', $rowsRiwayat)) {
            $this->CI->db->trans_rollback();
            return $this->gagal('Gagal menulis tabel pengesahan_riwayat.', $masterSebelum);
        }
        if (!$this->CI->db->insert_batch('kpi_realisasi', $rowsRealisasi)) {
            $this->CI->db->trans_rollback();
            return $this->gagal('Gagal menulis tabel kpi_realisasi.', $masterSebelum);
        }
        if (!$this->CI->db->insert_batch('feedback', $rowsFeedback)) {
            $this->CI->db->trans_rollback();
            return $this->gagal('Gagal menulis tabel feedback.', $masterSebelum);
        }

        if ($this->CI->db->trans_status() === false) {
            $this->CI->db->trans_rollback();
            return $this->gagal('Transaksi seed gagal; semua perubahan dibatalkan.', $masterSebelum);
        }
        $this->CI->db->trans_commit();

        $masterSesudah = $this->hitungMaster();
        $verifikasi = $this->verifikasi();

        return [
            'ok' => true,
            'error' => null,
            'master_sebelum' => $masterSebelum,
            'master_sesudah' => $masterSesudah,
            'jumlah_realisasi' => count($rowsRealisasi),
            'jumlah_feedback' => count($rowsFeedback),
            'jumlah_pengesahan' => count($rowsPengesahan),
            'jumlah_riwayat' => count($rowsRiwayat),
            'verifikasi' => $verifikasi,
        ];
    }

    /**
     * Hasil hitung Kpi_service untuk verifikasi (tanpa mengubah rumus).
     */
    public function verifikasi()
    {
        $this->CI->kpi_service->resetCache();

        $kategoriUrut = ['Sangat Baik', 'Baik', 'Cukup', 'Kurang', 'Sangat Kurang'];
        $karyawanList = $this->CI->kpi_service->karyawanAktifList();
        $perPeriode = [];
        $allPerPeriode = [];

        foreach ($this->periodeSeed as $periode) {
            $all = $this->CI->kpi_service->hitungSemuaKaryawan($periode);
            $allPerPeriode[$periode] = $all;

            $kategori = array_fill_keys($kategoriUrut, 0);
            $belumLengkap = [];
            $belumAda = [];
            $lengkap = 0;

            foreach ($karyawanList as $k) {
                $h = $all['per_karyawan'][(int)$k['id']] ?? null;
                if (!$h) {
                    continue;
                }
                if (!empty($h['lengkap'])) {
                    $lengkap++;
                    $kategori[$h['kategori']] = ($kategori[$h['kategori']] ?? 0) + 1;
                } elseif (!empty($h['ada_data'])) {
                    $belumLengkap[] = [
                        'nik' => $k['nik'],
                        'nama' => $k['nama'],
                        'terisi' => (int)$h['kpi_terisi'],
                        'total' => (int)$h['kpi_total'],
                    ];
                } else {
                    $belumAda[] = ['nik' => $k['nik'], 'nama' => $k['nama']];
                }
            }

            $perPeriode[$periode] = [
                'kategori' => $kategori,
                'lengkap' => $lengkap,
                'jumlah_karyawan' => count($karyawanList),
                'belum_lengkap' => $belumLengkap,
                'belum_ada' => $belumAda,
            ];
        }

        // Acuan realisasi-contoh.md untuk 2026-11.
        $harapan = [
            'SI-001' => 3.25,
            'SI-005' => 4.45,
            'SI-017' => 3.75,
            'SI-024' => 4.45,
            'SI-029' => 3.75,
            'SI-030' => 4.10,
        ];
        $cekContoh = [];
        $idByNik = [];
        foreach ($karyawanList as $k) {
            $idByNik[$k['nik']] = (int)$k['id'];
        }
        foreach ($harapan as $nik => $nilaiHarapan) {
            $h = isset($idByNik[$nik])
                ? ($allPerPeriode['2026-11']['per_karyawan'][$idByNik[$nik]] ?? null)
                : null;
            $aktual = $h !== null ? $h['nilai_akhir_bulat'] : null;
            $cekContoh[$nik] = [
                'harapan' => $nilaiHarapan,
                'aktual' => $aktual,
                'ok' => $aktual !== null && abs((float)$aktual - $nilaiHarapan) < 0.005,
            ];
        }

        // Empat kategori wajib muncul pada periode lengkap 2026-09 & 2026-10.
        $kategoriWajib = ['Sangat Baik', 'Baik', 'Cukup', 'Kurang'];
        $kategoriHilang = [];
        foreach (['2026-09', '2026-10'] as $periode) {
            $hilang = [];
            foreach ($kategoriWajib as $label) {
                if (($perPeriode[$periode]['kategori'][$label] ?? 0) === 0) {
                    $hilang[] = $label;
                }
            }
            if (!empty($hilang)) {
                $kategoriHilang[$periode] = $hilang;
            }
        }

        $status = [];
        foreach ($this->periodeSeed as $periode) {
            $status[$periode] = $this->CI->Pengesahan_model->statusLabel($periode);
        }

        return [
            'per_periode' => $perPeriode,
            'cek_contoh_2026_11' => $cekContoh,
            'kategori_hilang' => $kategoriHilang,
            'status' => $status,
        ];
    }

    /** @return array [karyawan_id => pengguna_id] */
    protected function penggunaByKaryawan()
    {
        $rows = $this->CI->db->select('id, karyawan_id')
            ->from('pengguna')
            ->where('karyawan_id IS NOT NULL', null, false)
            ->get()->result_array();
        $map = [];
        foreach ($rows as $r) {
            $map[(int)$r['karyawan_id']] = (int)$r['id'];
        }
        return $map;
    }

    protected function faktorAcak($min, $max)
    {
        $r = mt_rand() / mt_getrandmax();
        return (float)$min + ($r * ((float)$max - (float)$min));
    }

    /**
     * Baris realisasi dummy sesuai arah/tipe_data indikator.
     * naik: target x faktor; turun: target x (2 - faktor) => capaian = faktor.
     */
    protected function barisDummy($karyawanId, array $ind, $periode, $faktor, $diinputOleh)
    {
        $target = (float)$ind['target'];
        $realisasi = $ind['arah'] === 'turun'
            ? $target * (2.0 - (float)$faktor)
            : $target * (float)$faktor;

        switch ($ind['tipe_data']) {
            case 'jumlah':
                $pembilang = (float)round($realisasi, 0);
                $penyebut = null;
                break;
            case 'langsung':
                $pembilang = round($realisasi, 1);
                $penyebut = null;
                break;
            case 'rata_rata':
                $pembilang = round($realisasi, 4);
                $penyebut = 1;
                break;
            case 'persen':
            default:
                $pembilang = round($realisasi, 4);
                $penyebut = 100;
                break;
        }

        return [
            'karyawan_id' => (int)$karyawanId,
            'indikator_id' => (int)$ind['id'],
            'tanggal' => $periode . '-01',
            'pembilang' => $pembilang,
            'penyebut' => $penyebut,
            'diinput_oleh' => (int)$diinputOleh,
        ];
    }

    /** Baris realisasi dari angka realisasi-contoh.md. */
    protected function barisContoh($karyawanId, array $ind, $periode, $nilai, $diinputOleh)
    {
        $pembilang = (float)$nilai;
        switch ($ind['tipe_data']) {
            case 'persen':
                $penyebut = 100;
                break;
            case 'rata_rata':
                $penyebut = 1;
                break;
            case 'jumlah':
            case 'langsung':
            default:
                $penyebut = null;
                break;
        }

        return [
            'karyawan_id' => (int)$karyawanId,
            'indikator_id' => (int)$ind['id'],
            'tanggal' => $periode . '-01',
            'pembilang' => $pembilang,
            'penyebut' => $penyebut,
            'diinput_oleh' => (int)$diinputOleh,
        ];
    }

    /**
     * Hapus hanya data empat periode seed agar seeder aman dijalankan ulang.
     * Tabel master tidak disentuh.
     */
    protected function hapusPeriodeSeed()
    {
        foreach ($this->periodeSeed as $periode) {
            $this->CI->db->where('periode', $periode)->delete('pengesahan_riwayat');
            $this->CI->db->where('periode', $periode)->delete('pengesahan');
            $this->CI->db->where('periode', $periode)->delete('feedback');
            $this->CI->db->where('periode', $periode)->delete('kpi_audit_log');

            $this->CI->db->where('tanggal >=', $periode . '-01')
                ->where('tanggal <=', date('Y-m-t', strtotime($periode . '-01')))
                ->delete('kpi_realisasi');
        }
    }

    protected function feedbackOktober(array $penggunaByKaryawan, $kepalaPenggunaId)
    {
        $topik = [
            ['nik' => 'SI-001', 'catatan' => 'Ketelitian transaksi sudah baik. Pertahankan pencatatan tutup kasir dan kehadiran tepat waktu.', 'tanggapan' => 'Terima kasih atas masukannya. Saya akan menjaga ketelitian transaksi dan ketepatan waktu.'],
            ['nik' => 'SI-005', 'catatan' => 'Penyajian pesanan konsisten. Tingkatkan koordinasi regu saat jam sibuk agar tetap di bawah 20 menit.', 'tanggapan' => 'Siap, saya akan memperbaiki koordinasi dengan anggota regu saat jam sibuk.'],
            ['nik' => 'SI-017', 'catatan' => 'Pelayanan pelanggan ramah. Perlu perbaikan pada ketepatan membersihkan meja agar sesuai standar lima menit.', 'tanggapan' => 'Baik, saya akan lebih cepat merespons meja yang selesai digunakan.'],
        ];

        $rows = [];
        $i = 0;
        foreach ($topik as $t) {
            $karyawan = $this->CI->db->select('id, nik')
                ->from('karyawan')
                ->where('nik', $t['nik'])
                ->limit(1)
                ->get()->row_array();
            if (!$karyawan) {
                continue;
            }
            $karyawanId = (int)$karyawan['id'];
            $pengirimKaryawan = isset($penggunaByKaryawan[$karyawanId]) ? (int)$penggunaByKaryawan[$karyawanId] : null;
            if ($pengirimKaryawan === null) {
                continue;
            }

            $waktuCatatan = '2026-11-03 09:0' . $i . ':00';
            $waktuTanggapan = '2026-11-03 14:0' . $i . ':00';

            $rows[] = [
                'karyawan_id' => $karyawanId,
                'periode' => '2026-10',
                'pengirim_id' => (int)$kepalaPenggunaId,
                'tipe' => 'catatan',
                'isi' => $t['catatan'],
                'dibuat_pada' => $waktuCatatan,
            ];
            $rows[] = [
                'karyawan_id' => $karyawanId,
                'periode' => '2026-10',
                'pengirim_id' => $pengirimKaryawan,
                'tipe' => 'tanggapan',
                'isi' => $t['tanggapan'],
                'dibuat_pada' => $waktuTanggapan,
            ];
            $i++;
        }

        return $rows;
    }

    /** Angka realisasi 2026-11 dari realisasi-contoh.md (urutan K1..K5). */
    protected function dataContohNovember()
    {
        return [
            'SI-001' => [85.4, 4, 91.9, 96.3, 100],
            'SI-002' => [99.8, 5, 86.2, 92, 94.9],
            'SI-003' => [95, 88.9, 88.7, 6.4, 92.4],
            'SI-004' => [79.8, 77, 85, 3.9, 84.2],
            'SI-005' => [95.9, 84, 85.5, 5, 90.6],
            'SI-006' => [97.8, 81.7, 86.6, 6.3, 96.1],
            'SI-007' => [92.9, 77.1, 89.5, 4.6, 86.7],
            'SI-008' => [91.4, 87.9, 85.4, 6.7, 91],
            'SI-009' => [88.1, 77.2, 95.9, 5.6, 100],
            'SI-010' => [87.5, 89.3, 95.4, 6.8, 91.6],
            'SI-011' => [89.3, 90, 90, 7.2, 93.7],
            'SI-012' => [94.3, 85.4, 93.6, 6.6, 100],
            'SI-013' => [89.2, 87.1, 92.7, 5.1, 86.7],
            'SI-014' => [95.8, 90.1, 82, 6.1, 96.8],
            'SI-015' => [87.8, 7, 4.4, 87.1, 100],
            'SI-016' => [4.3, 94.4, 87.5, 89.4, 91.6],
            'SI-017' => [4.2, 97.8, 75.8, 78.2, 100],
            'SI-018' => [4.6, 97.3, 91.5, 81.8, 87.8],
            'SI-019' => [4.4, 91, 88.7, 84.1, 92.3],
            'SI-020' => [4.4, 82.9, 80.6, 83.4, 99.4],
            'SI-021' => [4.3, 95.7, 92.1, 80, 100],
            'SI-022' => [4.1, 90.2, 88, 91.7, 96.3],
            'SI-023' => [4.5, 89.2, 78.9, 90.2, 86.8],
            'SI-024' => [4.5, 4, 75.6, 95, 100],
            'SI-025' => [81.3, 4, 79.8, 95.8],
            'SI-026' => [93.4, 4, 87, 96.1],
            'SI-027' => [82.6, 4, 87, 94.9],
            'SI-028' => [96.5, 5, 87.4, 100],
            'SI-029' => [92.5, 93, 16, 4.5, 97.2],
            'SI-030' => [94.4, 36, 4.3, 77.6, 1],
        ];
    }

    protected function gagal($pesan, array $masterSebelum)
    {
        return [
            'ok' => false,
            'error' => $pesan,
            'master_sebelum' => $masterSebelum,
            'master_sesudah' => $this->hitungMaster(),
        ];
    }
}
