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

    /**
     * Ambil karyawan aktif dengan jabatan Kepala Cabang berdasarkan NAMA jabatan
     * (bukan id hardcode). Satu sumber kebenaran: konstanta JABATAN_KEPALA_CABANG.
     */
    public function getKepalaCabang()
    {
        return $this->db->select('karyawan.*, jabatan.nama as jabatan_nama, regu.nama as regu_nama')
            ->from('karyawan')
            ->join('jabatan', 'jabatan.id = karyawan.jabatan_id')
            ->join('regu', 'regu.id = karyawan.regu_id', 'left')
            ->where('jabatan.nama', JABATAN_KEPALA_CABANG)
            ->where('karyawan.aktif', 1)
            ->order_by('karyawan.id', 'ASC')
            ->get()->row_array();
    }

    public function getIndikatorByJabatan($jabatanId)
    {
        return $this->db->from('kpi_indikator')
            ->where('jabatan_id', (int)$jabatanId)
            ->order_by('kode', 'ASC')
            ->get()->result_array();
    }

    /**
     * Semua indikator dikelompokkan per jabatan_id. Dipakai Kpi_service agar
     * satu request cukup sekali query master indikator (A-20).
     */
    public function getIndikatorGroupedByJabatan()
    {
        $rows = $this->db->from('kpi_indikator')
            ->order_by('jabatan_id', 'ASC')
            ->order_by('kode', 'ASC')
            ->get()->result_array();
        $by = [];
        foreach ($rows as $r) {
            $by[(int)$r['jabatan_id']][] = $r;
        }
        return $by;
    }

    public function getIndikatorById($id)
    {
        return $this->db->get_where('kpi_indikator', ['id' => (int)$id])->row_array();
    }

    /**
     * Ambil baris realisasi untuk karyawan+indikator dalam periode (opsional sampai tanggal).
     * Urutan tanggal terbaru dulu agar tipe `langsung` deterministik (A-12).
     */
    public function getRealisasiRows($karyawanId, $indikatorId, $periode, $sampaiTanggal = null)
    {
        $start = $periode . '-01';
        $end = $sampaiTanggal ? $sampaiTanggal : date('Y-m-t', strtotime($start));
        return $this->db->select('id, pembilang, penyebut, tanggal')
            ->from('kpi_realisasi')
            ->where('karyawan_id', (int)$karyawanId)
            ->where('indikator_id', (int)$indikatorId)
            ->where('tanggal >=', $start)
            ->where('tanggal <=', $end)
            ->order_by('tanggal', 'DESC')
            ->order_by('id', 'DESC')
            ->get()->result_array();
    }

    /**
     * Semua baris realisasi satu periode sekaligus, dikelompokkan
     * [karyawan_id][indikator_id][] agar Kpi_service tidak query per indikator (A-20).
     * Urutan tanggal terbaru dulu -> tipe `langsung` deterministik (A-12).
     */
    public function getRealisasiBatch($periode, $sampaiTanggal = null)
    {
        $start = $periode . '-01';
        $end = $sampaiTanggal ? $sampaiTanggal : date('Y-m-t', strtotime($start));
        $rows = $this->db->select('karyawan_id, indikator_id, id, pembilang, penyebut, tanggal')
            ->from('kpi_realisasi')
            ->where('tanggal >=', $start)
            ->where('tanggal <=', $end)
            ->order_by('tanggal', 'DESC')
            ->order_by('id', 'DESC')
            ->get()->result_array();
        $by = [];
        foreach ($rows as $r) {
            $by[(int)$r['karyawan_id']][(int)$r['indikator_id']][] = $r;
        }
        return $by;
    }

    /** Detail satu entri realisasi (untuk audit/koreksi). */
    public function getRealisasiDetailById($id)
    {
        return $this->db->select('kpi_realisasi.*, karyawan.nik, karyawan.nama as karyawan_nama, kpi_indikator.kode, kpi_indikator.nama as indikator_nama, kpi_indikator.tipe_data')
            ->from('kpi_realisasi')
            ->join('karyawan', 'karyawan.id = kpi_realisasi.karyawan_id')
            ->join('kpi_indikator', 'kpi_indikator.id = kpi_realisasi.indikator_id')
            ->where('kpi_realisasi.id', (int)$id)
            ->get()->row_array();
    }

    /** Semua entri realisasi karyawan dalam satu periode (untuk daftar koreksi/hapus KC). */
    public function getRealisasiDetail($karyawanId, $periode)
    {
        $start = $periode . '-01';
        $end = date('Y-m-t', strtotime($start));
        return $this->db->select('kpi_realisasi.id, kpi_realisasi.tanggal, kpi_realisasi.pembilang, kpi_realisasi.penyebut, kpi_indikator.kode, kpi_indikator.nama as indikator_nama, kpi_indikator.tipe_data, pengguna.username as diinput_oleh_username')
            ->from('kpi_realisasi')
            ->join('kpi_indikator', 'kpi_indikator.id = kpi_realisasi.indikator_id')
            ->join('pengguna', 'pengguna.id = kpi_realisasi.diinput_oleh', 'left')
            ->where('kpi_realisasi.karyawan_id', (int)$karyawanId)
            ->where('kpi_realisasi.tanggal >=', $start)
            ->where('kpi_realisasi.tanggal <=', $end)
            ->order_by('kpi_realisasi.tanggal', 'DESC')
            ->order_by('kpi_indikator.kode', 'ASC')
            ->order_by('kpi_realisasi.id', 'DESC')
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

    /**
     * Simpan satu entri realisasi secara aman: INSERT ... ON DUPLICATE KEY UPDATE.
     * Wajib didukung UNIQUE KEY (karyawan_id, indikator_id, tanggal) dari
     * database_patch_tahap9.sql agar double-submit tidak membuat duplikat (A-03).
     */
    public function upsertRealisasi($data)
    {
        $sql = "INSERT INTO kpi_realisasi (karyawan_id, indikator_id, tanggal, pembilang, penyebut, diinput_oleh)
                VALUES (?, ?, ?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE
                    pembilang = VALUES(pembilang),
                    penyebut = VALUES(penyebut),
                    diinput_oleh = VALUES(diinput_oleh)";
        return $this->db->query($sql, [
            (int)$data['karyawan_id'],
            (int)$data['indikator_id'],
            $data['tanggal'],
            $data['pembilang'],
            $data['penyebut'],
            (int)$data['diinput_oleh'],
        ]);
    }

    /** Cek apakah sudah ada entri untuk karyawan+indikator+tanggal. */
    public function findRealisasi($karyawanId, $indikatorId, $tanggal)
    {
        return $this->db->get_where('kpi_realisasi', [
            'karyawan_id' => (int)$karyawanId,
            'indikator_id' => (int)$indikatorId,
            'tanggal' => $tanggal,
        ])->row_array();
    }

    /** Hapus satu entri realisasi (koreksi data). */
    public function deleteRealisasi($id)
    {
        $this->db->where('id', (int)$id)->delete('kpi_realisasi');
        return $this->db->affected_rows() > 0;
    }

    /**
     * Periode terkunci bila pengesahan aktif berstatus 'disahkan'.
     * Pengesahan yang sudah "dibuka kembali" (status='dibuka') tidak mengunci (A-15/A-16).
     */
    public function isPeriodeDisahkan($periode)
    {
        return (int)$this->db
            ->where('periode', (string)$periode)
            ->where('status', 'disahkan')
            ->count_all_results('pengesahan') > 0;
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
