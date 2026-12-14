<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Auth extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model('Auth_model');
    }

    public function login()
    {
        if ($this->session->userdata('user')) {
            redirect('dashboard');
            return;
        }

        $data = ['error' => null];
        if ($this->input->method() === 'post') {
            $this->form_validation->set_rules('username', 'Username/NIK', 'trim|required|max_length[50]');
            $this->form_validation->set_rules('password', 'Password', 'required');

            if ($this->form_validation->run()) {
                $username = trim((string)$this->input->post('username', true));
                $password = (string)$this->input->post('password');
                $ip = $this->input->ip_address();

                // Rate limit: 5 kali gagal -> tunggu 15 menit (kunci per kombinasi username + IP)
                $attempts = $this->Auth_model->countRecentAttempts($username, $ip, 15);
                if ($attempts >= 5) {
                    $wait = $this->Auth_model->minutesUntilUnlock($username, $ip, 15);
                    $data['error'] = 'Terlalu banyak percobaan. Coba lagi ' . $wait . ' menit.';
                } else {
                    $user = $this->Auth_model->getByUsername($username);
                    $passwordOk = $user && !empty($user['password_hash']) && password_verify($password, $user['password_hash']);
                    if ($passwordOk) {
                        $this->Auth_model->clearAttempts($username, $ip);
                        // Regenerasi session saat login
                        $this->session->sess_regenerate(true);
                        $this->session->set_userdata('user', [
                            'id' => (int)$user['id'],
                            'username' => $user['username'],
                            'role' => $user['role'],
                            'karyawan_id' => $user['karyawan_id'] ? (int)$user['karyawan_id'] : null,
                            'nama' => $user['nama'] ?: 'Pemilik',
                            'nik' => $user['nik'] ?: 'pemilik',
                            'regu_id' => isset($user['regu_id']) && $user['regu_id'] !== null ? (int)$user['regu_id'] : null,
                            'jabatan_id' => isset($user['jabatan_id']) && $user['jabatan_id'] !== null ? (int)$user['jabatan_id'] : null,
                        ]);
                        log_message('info', 'Login berhasil untuk username ' . $username . ' dari IP ' . $ip);
                        redirect('dashboard');
                        return;
                    }

                    // Catat gagal HANYA jika username memang ada (hindari kunci akun karena salah ketik username)
                    if ($user) {
                        $this->Auth_model->recordAttempt($username, $ip);
                        $attemptsNow = $attempts + 1;
                        log_message('info', 'Login gagal untuk username ' . $username . ' dari IP ' . $ip);
                        if ($attemptsNow >= 5) {
                            $data['error'] = 'Terlalu banyak percobaan. Coba lagi 15 menit.';
                        } else {
                            $data['error'] = 'NIK atau password salah.';
                        }
                    } else {
                        // Username tidak dikenal: tetap pesan generik, jangan catat untuk hindari enumerasi/lock tak sengaja
                        log_message('info', 'Login gagal (username tidak dikenal) dari IP ' . $ip);
                        $data['error'] = 'NIK atau password salah.';
                    }
                }
            }
        }

        $this->load->view('auth/login', $data);
    }

    public function logout()
    {
        // Logout hanya via POST + CSRF untuk mencegah logout CSRF
        if (strtolower($this->input->method()) !== 'post') {
            show_error('Metode tidak diizinkan.', 405);
            return;
        }

        $user = $this->session->userdata('user');
        $username = $user && isset($user['username']) ? $user['username'] : 'unknown';
        log_message('info', 'Logout username ' . $username);

        // Hancurkan session saat logout
        $this->session->sess_destroy();
        redirect('login');
    }

    public function gantiPassword()
    {
        $user = $this->session->userdata('user');
        if (!$user) {
            redirect('login');
            return;
        }

        $data = ['error' => null, 'success' => null, 'currentUser' => $user, 'contentView' => 'auth/ganti_password'];
        if ($this->input->method() === 'post') {
            $this->form_validation->set_rules('password_lama', 'Password lama', 'required');
            $this->form_validation->set_rules('password_baru', 'Password baru', 'required|min_length[6]');
            $this->form_validation->set_rules('password_konfirmasi', 'Konfirmasi password', 'required|matches[password_baru]');

            if ($this->form_validation->run()) {
                $row = $this->Auth_model->getById($user['id']);
                if (!$row || !password_verify((string)$this->input->post('password_lama'), $row['password_hash'])) {
                    $data['error'] = 'Password lama tidak benar.';
                } else {
                    $hash = password_hash((string)$this->input->post('password_baru'), PASSWORD_DEFAULT);
                    $this->Auth_model->updatePassword($user['id'], $hash);
                    // Regenerasi session setelah ganti password (invalidasi ID sesi lama)
                    $this->session->sess_regenerate(true);
                    $this->session->set_userdata('user', $user);
                    log_message('info', 'Password diubah untuk user_id ' . (int)$user['id'] . ' (' . $user['username'] . ')');
                    $data['success'] = 'Password berhasil diubah.';
                }
            }
        }

        $this->load->view('layout/main', $data);
    }
}
