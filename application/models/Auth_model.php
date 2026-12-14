<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Auth_model extends CI_Model
{
    public function getByUsername($username)
    {
        return $this->db->select('pengguna.*, karyawan.nama as nama, karyawan.nik as nik, karyawan.regu_id, karyawan.jabatan_id')
            ->from('pengguna')
            ->join('karyawan', 'karyawan.id = pengguna.karyawan_id', 'left')
            ->where('pengguna.username', $username)
            ->get()->row_array();
    }

    public function getById($id)
    {
        return $this->db->get_where('pengguna', ['id' => (int)$id])->row_array();
    }

    public function updatePassword($userId, $passwordHash)
    {
        $this->db->where('id', (int)$userId)->update('pengguna', ['password_hash' => $passwordHash]);
    }

    // --- Rate limit login: 5 gagal / 15 menit (dikunci per kombinasi username + IP) ---
    public function countRecentAttempts($username, $ip, $minutes = 15)
    {
        $since = date('Y-m-d H:i:s', time() - ($minutes * 60));
        return (int)$this->db->from('login_attempts')
            ->where('username', $username)
            ->where('ip_address', $ip)
            ->where('attempted_at >=', $since)
            ->count_all_results();
    }

    public function recordAttempt($username, $ip)
    {
        $this->db->insert('login_attempts', [
            'username' => $username,
            'ip_address' => $ip,
            'attempted_at' => date('Y-m-d H:i:s'),
        ]);
    }

    public function clearAttempts($username, $ip)
    {
        $this->db->where('username', $username)
            ->where('ip_address', $ip)
            ->delete('login_attempts');
    }

    /** Sisa menit sampai kunci login terbuka (berdasarkan percobaan gagal tertua dalam window). */
    public function minutesUntilUnlock($username, $ip, $minutes = 15)
    {
        $since = date('Y-m-d H:i:s', time() - ($minutes * 60));
        $row = $this->db->select_min('attempted_at', 'oldest')
            ->from('login_attempts')
            ->where('username', $username)
            ->where('ip_address', $ip)
            ->where('attempted_at >=', $since)
            ->get()->row_array();
        if (!$row || empty($row['oldest'])) {
            return $minutes;
        }
        $unlockAt = strtotime($row['oldest']) + ($minutes * 60);
        $remaining = (int)ceil(($unlockAt - time()) / 60);
        return $remaining > 0 ? $remaining : 1;
    }

    public function clearAllAttempts()
    {
        $this->db->empty_table('login_attempts');
    }

    public function resetAllPasswords($passwordHash)
    {
        $this->db->update('pengguna', ['password_hash' => $passwordHash]);
        return $this->db->affected_rows();
    }
}
