<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Audit trail perubahan data (realisasi/pengesahan).
 * Hanya menyimpan field yang diizinkan; data sensitif tidak boleh dimasukkan.
 */
class Audit_model extends CI_Model
{
    protected $fields = [
        'entitas', 'entitas_id', 'aksi', 'periode', 'karyawan_id',
        'pengguna_id', 'alasan', 'data_lama', 'data_baru',
    ];

    public function catat($data)
    {
        $row = array_intersect_key($data, array_flip($this->fields));
        $row['dibuat_pada'] = isset($data['dibuat_pada']) ? $data['dibuat_pada'] : date('Y-m-d H:i:s');
        return $this->db->insert('kpi_audit_log', $row);
    }

    public function getByEntitas($entitas, $entitasId)
    {
        return $this->db->where('entitas', (string)$entitas)
            ->where('entitas_id', (int)$entitasId)
            ->order_by('id', 'DESC')
            ->get('kpi_audit_log')->result_array();
    }
}
