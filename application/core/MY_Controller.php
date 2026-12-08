<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Base controller: auth guard + helper akses per peran.
 * Semua controller aplikasi (kecuali Auth) extend class ini.
 */
class MY_Controller extends CI_Controller
{
    protected $currentUser;

    public function __construct()
    {
        parent::__construct();
        $this->currentUser = $this->session->userdata('user');
        if (!$this->currentUser) {
            redirect('login');
            return;
        }
    }

    protected function requireRole($roles)
    {
        $roles = is_array($roles) ? $roles : [$roles];
        if (!in_array($this->currentUser['role'], $roles, true)) {
            show_error('Anda tidak memiliki akses ke halaman ini.', 403, 'Akses ditolak');
        }
    }

    protected function isRole($role)
    {
        return $this->currentUser['role'] === $role;
    }

    /** Cek akses ke data karyawan tertentu. */
    protected function canViewKaryawan($karyawanId)
    {
        if ($this->isRole('kepala_cabang') || $this->isRole('pemilik')) {
            return true;
        }
        // karyawan hanya boleh lihat dirinya sendiri
        return (int)$this->currentUser['karyawan_id'] === (int)$karyawanId;
    }

    protected function render($view, $data = [])
    {
        $data['currentUser'] = $this->currentUser;
        $data['contentView'] = $view;
        $this->load->view('layout/main', $data);
    }
}
