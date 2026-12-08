<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Kpi_model extends CI_Model
{
    public function getKaryawanAktif()
    {
        return $this->db->select('karyawan.*, jabatan.nama as jabatan_nama, regu.nama as regu_nama')
            ->from('karyawan')
            ->join('jabatan', 'jabatan.id = karyawan.jabatan_id')
            ->join('regu', 'regu.id = karyawan.regu_id', 'left')
            ->where('karyawan.aktif', 1)
            ->order_by('karyawan.id', 'ASC')
            ->get()->result_array();
    }

    public function getKaryawanById($id)
    {
        return $this->db->select('karyawan.*, jabatan.nama as jabatan_nama, regu.nama as regu_nama')
            ->from('karyawan')
            ->join('jabatan', 'jabatan.id = karyawan.jabatan_id')
            ->join('regu', 'regu.id = karyawan.regu_id', 'left')
            ->where('karyawan.id', (int)$id)
            ->get()->row_array();
    }

    public function getIndikatorByJabatan($jabatanId)
    {
        return $this->db->from('kpi_indikator')
            ->where('jabatan_id', (int)$jabatanId)
            ->order_by('kode', 'ASC')
            ->get()->result_array();
    }

    public function getIndikatorById($id)
    {
        return $this->db->get_where('kpi_indikator', ['id' => (int)$id])->row_array();
    }

    /** Ambil baris realisasi untuk karyawan+indikator dalam periode (opsional sampai tanggal). */
    public function getRealisasiRows($karyawanId, $indikatorId, $periode, $sampaiTanggal = null)
    {
        $start = $periode . '-01';
        $end = $sampaiTanggal ? $sampaiTanggal : date('Y-m-t', strtotime($start));
        return $this->db->select('pembilang, penyebut, tanggal')
            ->from('kpi_realisasi')
            ->where('karyawan_id', (int)$karyawanId)
            ->where('indikator_id', (int)$indikatorId)
            ->where('tanggal >=', $start)
            ->where('tanggal <=', $end)
            ->get()->result_array();
    }

    public function getRegu()
    {
        return $this->db->order_by('id', 'ASC')->get('regu')->result_array();
    }

    public function getJabatan()
    {
        return $this->db->order_by('id', 'ASC')->get('jabatan')->result_array();
    }

    /** Simpan satu entri realisasi. */
    public function insertRealisasi($data)
    {
        $this->db->insert('kpi_realisasi', $data);
        return $this->db->insert_id();
    }

    /** Cek apakah sudah ada entri untuk karyawan+indikator+tanggal (hindari duplikat tak sengaja). */
    public function findRealisasi($karyawanId, $indikatorId, $tanggal)
    {
        return $this->db->get_where('kpi_realisasi', [
            'karyawan_id' => (int)$karyawanId,
            'indikator_id' => (int)$indikatorId,
            'tanggal' => $tanggal,
        ])->row_array();
    }

    public function updateRealisasi($id, $data)
    {
        $this->db->where('id', (int)$id)->update('kpi_realisasi', $data);
    }

    /** Daftar periode yang punya data (untuk filter). */
    public function getPeriodeTersedia()
    {
        $rows = $this->db->select("DISTINCT DATE_FORMAT(tanggal, '%Y-%m') as periode", false)
            ->from('kpi_realisasi')
            ->order_by('periode', 'DESC')
            ->get()->result_array();
        return array_column($rows, 'periode');
    }

    /** Ringkasan nilai per karyawan per bulan untuk tren (karyawan). */
    public function getPeriodeListForKaryawan($karyawanId)
    {
        $rows = $this->db->select("DISTINCT DATE_FORMAT(tanggal, '%Y-%m') as periode", false)
            ->from('kpi_realisasi')
            ->where('karyawan_id', (int)$karyawanId)
            ->order_by('periode', 'ASC')
            ->get()->result_array();
        return array_column($rows, 'periode');
    }
}
