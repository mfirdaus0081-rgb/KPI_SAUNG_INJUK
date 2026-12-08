<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Pengesahan_model extends CI_Model
{
    public function get($periode, $karyawanId)
    {
        return $this->db->select('pengesahan.*, pengguna.username as disahkan_oleh_username')
            ->from('pengesahan')
            ->join('pengguna', 'pengguna.id = pengesahan.disahkan_oleh')
            ->where('pengesahan.periode', $periode)
            ->where('pengesahan.karyawan_id', (int)$karyawanId)
            ->get()->row_array();
    }

    public function upsert($data)
    {
        $existing = $this->get($data['periode'], $data['karyawan_id']);
        if ($existing) {
            $this->db->where('id', $existing['id'])->update('pengesahan', $data);
            return $existing['id'];
        }
        $this->db->insert('pengesahan', $data);
        return $this->db->insert_id();
    }
}
