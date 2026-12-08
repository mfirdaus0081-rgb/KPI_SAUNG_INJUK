<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Feedback_model extends CI_Model
{
    public function getByKaryawanPeriode($karyawanId, $periode)
    {
        return $this->db->select('feedback.*, pengguna.username as pengirim_username, pengguna.role as pengirim_role, karyawan.nama as pengirim_nama')
            ->from('feedback')
            ->join('pengguna', 'pengguna.id = feedback.pengirim_id')
            ->join('karyawan', 'karyawan.id = pengguna.karyawan_id', 'left')
            ->where('feedback.karyawan_id', (int)$karyawanId)
            ->where('feedback.periode', $periode)
            ->order_by('feedback.dibuat_pada', 'ASC')
            ->get()->result_array();
    }

    public function insert($data)
    {
        $this->db->insert('feedback', $data);
        return $this->db->insert_id();
    }
}
