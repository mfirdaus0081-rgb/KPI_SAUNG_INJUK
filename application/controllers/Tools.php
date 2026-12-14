<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Tools CLI: utilitas maintenance yang hanya boleh dijalankan dari command line.
 */
class Tools extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        if (!$this->input->is_cli_request()) {
            show_404();
            return;
        }
        $this->load->model('Auth_model');
    }

    /**
     * Reset password SEMUA akun (SI-001..SI-030 + pemilik) ke "SaungInjuk123"
     * dan bersihkan semua data percobaan login gagal / kunci rate limiting.
     *
     * Jalankan setelah import database.sql:
     *   php index.php tools resetPassword
     */
    public function resetPassword()
    {
        $password = 'SaungInjuk123';
        $hash = password_hash($password, PASSWORD_DEFAULT);
        if ($hash === false) {
            echo "GAGAL: password_hash() tidak tersedia.\n";
            return;
        }

        // Update semua akun agar hash pasti dibuat oleh PHP runtime yang aktif
        $affected = $this->Auth_model->resetAllPasswords($hash);
        $this->Auth_model->clearAllAttempts();

        $total = (int)$this->db->count_all('pengguna');
        echo "OK: password direset untuk {$affected} akun (total akun: {$total}).\n";
        echo "Password awal: {$password}\n";
        echo "Percobaan login gagal / kunci rate limiting dibersihkan.\n";
    }

    /**
     * Kosongkan tabel penilaian (kpi_realisasi, feedback, pengesahan,
     * pengesahan_riwayat, kpi_audit_log). Tabel master tidak disentuh.
     *
     * Tanpa --confirm hanya menampilkan jumlah baris.
     *   php index.php tools resetPenilaian
     *   php index.php tools resetPenilaian --confirm
     */
    public function resetPenilaian($arg = null)
    {
        if (!is_cli()) {
            show_404();
            return;
        }

        $this->load->library('penilaian_dummy');

        $tabelPenilaian = $this->penilaian_dummy->tabelPenilaian();
        $tabelMaster = $this->penilaian_dummy->tabelMaster();
        $sebelum = $this->penilaian_dummy->hitungBaris($tabelPenilaian);
        $masterSebelum = $this->penilaian_dummy->hitungBaris($tabelMaster);

        echo "== RESET DATA PENILAIAN ==\n";
        echo "Tabel penilaian (urutan hapus aman untuk foreign key):\n";
        foreach ($sebelum as $tabel => $jumlah) {
            echo '  ' . str_pad($tabel, 22, ' ') . ': ' . $jumlah . " baris\n";
        }
        echo "Tabel master (TIDAK disentuh):\n";
        foreach ($masterSebelum as $tabel => $jumlah) {
            echo '  ' . str_pad($tabel, 22, ' ') . ': ' . $jumlah . " baris\n";
        }
        echo "Catatan: nilai KPI dihitung on-the-fly oleh Kpi_service; tidak ada tabel hasil tersimpan.\n";

        if (!$this->adaFlag('--confirm', $arg)) {
            echo "\nTidak ada data yang dihapus. Jalankan ulang dengan --confirm:\n";
            echo "  php index.php tools resetPenilaian --confirm\n";
            return;
        }

        echo "\nMenghapus dalam satu transaksi...\n";
        $hasil = $this->penilaian_dummy->resetSemua();
        if (empty($hasil['ok'])) {
            echo "GAGAL: reset dibatalkan (transaksi rollback). Tidak ada data yang berubah.\n";
            return;
        }

        echo "OK: reset selesai.\n";
        echo "Jumlah baris sebelum -> sesudah:\n";
        foreach ($sebelum as $tabel => $jumlah) {
            $sesudah = (int)$hasil['sesudah'][$tabel];
            echo '  ' . str_pad($tabel, 22, ' ') . ': ' . $jumlah . ' -> ' . $sesudah . "\n";
        }

        $masterSesudah = $this->penilaian_dummy->hitungBaris($tabelMaster);
        echo "Tabel master sebelum -> sesudah (harus sama):\n";
        foreach ($masterSebelum as $tabel => $jumlah) {
            echo '  ' . str_pad($tabel, 22, ' ') . ': ' . $jumlah . ' -> ' . (int)$masterSesudah[$tabel] . "\n";
        }
    }

    /**
     * Isi data dummy deterministik untuk 2026-09..2026-12, lalu tampilkan
     * verifikasi hasil hitung Kpi_service.
     *
     *   php index.php tools seedDummy
     */
    public function seedDummy()
    {
        if (!is_cli()) {
            show_404();
            return;
        }

        $this->load->library('penilaian_dummy');
        $hasil = $this->penilaian_dummy->seedDummy();

        if (empty($hasil['ok'])) {
            echo "GAGAL: " . $hasil['error'] . "\n";
            return;
        }

        echo "== SEED DATA DUMMY ==\n";
        echo "OK: 2026-09 & 2026-10 lengkap + disahkan; 2026-11 dari realisasi-contoh.md;\n";
        echo "    2026-12 parsial + terbuka; 6 feedback periode 2026-10.\n";
        echo 'Baris ditulis: kpi_realisasi=' . (int)$hasil['jumlah_realisasi']
            . ', feedback=' . (int)$hasil['jumlah_feedback']
            . ', pengesahan=' . (int)$hasil['jumlah_pengesahan']
            . ', pengesahan_riwayat=' . (int)$hasil['jumlah_riwayat'] . "\n";

        $v = $hasil['verifikasi'];

        echo "\n== JUMLAH KARYAWAN PER KATEGORI ==\n";
        $kategoriUrut = ['Sangat Baik', 'Baik', 'Cukup', 'Kurang', 'Sangat Kurang'];
        foreach ($v['per_periode'] as $periode => $data) {
            echo $periode . ': lengkap ' . $data['lengkap'] . '/' . $data['jumlah_karyawan']
                . ', status ' . $v['status'][$periode] . "\n";
            foreach ($kategoriUrut as $label) {
                echo '  ' . str_pad($label, 14, ' ') . ': ' . (int)$data['kategori'][$label] . "\n";
            }
        }

        echo "\n== CEK 2026-11 TERHADAP realisasi-contoh.md ==\n";
        $semuaCocok = true;
        foreach ($v['cek_contoh_2026_11'] as $nik => $cek) {
            $aktual = $cek['aktual'] !== null ? number_format((float)$cek['aktual'], 2, '.', '') : '-';
            $harapan = number_format((float)$cek['harapan'], 2, '.', '');
            $status = $cek['ok'] ? 'COCOK' : 'TIDAK COCOK';
            if (!$cek['ok']) {
                $semuaCocok = false;
            }
            echo '  ' . $nik . ': ' . $aktual . ' (harapan ' . $harapan . ') ' . $status . "\n";
        }
        echo '  Hasil: ' . ($semuaCocok ? 'SEMUA COCOK' : 'ADA YANG TIDAK COCOK') . "\n";

        echo "\n== 2026-12: BELUM LENGKAP / BELUM DINILAI ==\n";
        $data12 = $v['per_periode']['2026-12'];
        if (empty($data12['belum_lengkap']) && empty($data12['belum_ada'])) {
            echo "  (tidak ada)\n";
        }
        foreach ($data12['belum_lengkap'] as $row) {
            echo '  Belum lengkap: ' . $row['nik'] . ' ' . $row['nama']
                . ' (' . $row['terisi'] . ' dari ' . $row['total'] . " KPI)\n";
        }
        foreach ($data12['belum_ada'] as $row) {
            echo '  Belum ada data: ' . $row['nik'] . ' ' . $row['nama'] . "\n";
        }

        echo "\n== KATEGORI WAJIB (2026-09 & 2026-10) ==\n";
        if (empty($v['kategori_hilang'])) {
            echo "  Semua kategori muncul: Sangat Baik, Baik, Cukup, Kurang.\n";
        } else {
            foreach ($v['kategori_hilang'] as $periode => $hilang) {
                echo '  PERINGATAN ' . $periode . ': tidak muncul ' . implode(', ', $hilang) . "\n";
            }
        }

        echo "\n== STATUS PERIODE ==\n";
        foreach ($v['status'] as $periode => $label) {
            echo '  ' . $periode . ': ' . $label . "\n";
        }

        echo "\n== TABEL MASTER SEBELUM -> SESUDAH (harus sama) ==\n";
        $semuaSama = true;
        foreach ($hasil['master_sebelum'] as $tabel => $jumlah) {
            $sesudah = (int)$hasil['master_sesudah'][$tabel];
            if ($sesudah !== (int)$jumlah) {
                $semuaSama = false;
            }
            echo '  ' . str_pad($tabel, 22, ' ') . ': ' . $jumlah . ' -> ' . $sesudah . "\n";
        }
        echo '  Hasil: ' . ($semuaSama ? 'SAMA' : 'BERUBAH') . "\n";
    }

    /** True bila flag CLI dikirim sebagai segmen URI atau argumen argv. */
    private function adaFlag($flag, $arg = null)
    {
        if ($arg === $flag) {
            return true;
        }
        $argv = isset($_SERVER['argv']) ? (array)$_SERVER['argv'] : [];
        return in_array($flag, $argv, true);
    }
}
