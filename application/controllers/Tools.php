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
}
