<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Status periode (Terbuka -> Disahkan) + riwayat pengesahan/buka kembali.
 * Satu baris `pengesahan` menyimpan status aktif per periode+karyawan (Kepala
 * Cabang); setiap aksi juga dicatat di `pengesahan_riwayat` (A-15/A-16/A-26).
 */
class Pengesahan_model extends CI_Model
{
    const STATUS_DISAHKAN = 'disahkan';
    const STATUS_DIBUKA = 'dibuka';

    public function get($periode, $karyawanId)
    {
        return $this->db->select('pengesahan.*, pengguna.username as disahkan_oleh_username')
            ->from('pengesahan')
            ->join('pengguna', 'pengguna.id = pengesahan.disahkan_oleh')
            ->where('pengesahan.periode', $periode)
            ->where('pengesahan.karyawan_id', (int)$karyawanId)
            ->get()->row_array();
    }

    public function getByPeriode($periode)
    {
        return $this->db->where('periode', (string)$periode)
            ->order_by('id', 'DESC')
            ->get('pengesahan')->row_array();
    }

    /** True bila status aktif periode = Disahkan (mengunci input realisasi). */
    public function isDisahkan($periode)
    {
        $row = $this->getByPeriode($periode);
        return $row && isset($row['status']) && $row['status'] === self::STATUS_DISAHKAN;
    }

    /** Label status periode untuk tampilan: 'Disahkan' atau 'Terbuka'. */
    public function statusLabel($periode)
    {
        return $this->isDisahkan($periode) ? 'Disahkan' : 'Terbuka';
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

    /** Ubah status aktif tanpa menghapus catatan pengesahan asli. */
    public function setStatus($periode, $karyawanId, $status)
    {
        return $this->db->where('periode', (string)$periode)
            ->where('karyawan_id', (int)$karyawanId)
            ->update('pengesahan', ['status' => $status]);
    }

    public function catatRiwayat($data)
    {
        $row = [
            'periode' => $data['periode'],
            'karyawan_id' => (int)$data['karyawan_id'],
            'aksi' => $data['aksi'],
            'pengguna_id' => (int)$data['pengguna_id'],
            'catatan' => isset($data['catatan']) ? $data['catatan'] : null,
            'dibuat_pada' => isset($data['dibuat_pada']) ? $data['dibuat_pada'] : date('Y-m-d H:i:s'),
        ];
        $this->db->insert('pengesahan_riwayat', $row);
        return $this->db->insert_id();
    }

    /** Riwayat aksi pengesahan/buka kembali, terbaru di atas. */
    public function getRiwayat($periode)
    {
        return $this->db->select('pengesahan_riwayat.*, pengguna.username as pengguna_username')
            ->from('pengesahan_riwayat')
            ->join('pengguna', 'pengguna.id = pengesahan_riwayat.pengguna_id', 'left')
            ->where('pengesahan_riwayat.periode', (string)$periode)
            ->order_by('pengesahan_riwayat.id', 'DESC')
            ->get()->result_array();
    }
}
