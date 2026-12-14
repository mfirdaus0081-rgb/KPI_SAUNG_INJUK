<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Realisasi extends MY_Controller
{
    /** Batas atas nilai wajar untuk pembilang/penyebut (A-07). */
    const NILAI_MAKS = 1000000;
    /** Entri lebih lama dari ini dianggap tidak wajar (A-07). */
    const MAKS_MUNDUR_BULAN = 24;

    public function __construct()
    {
        parent::__construct();
        $this->requireRole(['kepala_cabang']);
        $this->load->model('Kpi_model');
        $this->load->model('Audit_model');
        $this->load->library('Kpi_service');
    }

    public function index()
    {
        $karyawanId = (int)$this->input->get('karyawan_id');
        $tanggal = $this->input->get('tanggal', true);
        if ($tanggal !== null && $tanggal !== '' && !$this->tanggalDiizinkan($tanggal)) {
            $this->session->set_flashdata('error', 'Tanggal tidak valid atau di luar rentang yang diizinkan (bukan masa depan, maksimal ' . self::MAKS_MUNDUR_BULAN . ' bulan lalu). Menampilkan tanggal hari ini.');
        }
        if (!$this->tanggalDiizinkan($tanggal)) {
            $tanggal = date('Y-m-d');
        }

        $karyawanList = $this->Kpi_model->getKaryawanAktif();
        // Kepala cabang boleh input semua karyawan (termasuk dirinya? K4 otomatis, tapi K1-K3,K5 manual)
        $selected = null;
        $tidakAktif = false;
        $indikator = [];
        $existing = [];
        $entriPeriode = [];
        $periodeTerkunci = false;

        if ($karyawanId) {
            $selected = $this->Kpi_model->getKaryawanById($karyawanId);
            if ($selected && (int)$selected['aktif'] !== 1) {
                // Karyawan nonaktif tidak boleh dibuka/diinput (A-08, A-14)
                $tidakAktif = true;
                $selected = null;
            }
            if ($selected) {
                $indikator = $this->Kpi_model->getIndikatorByJabatan($selected['jabatan_id']);
                foreach ($indikator as $ind) {
                    $row = $this->Kpi_model->findRealisasi($selected['id'], $ind['id'], $tanggal);
                    $existing[$ind['id']] = $row;
                }
                $periode = substr($tanggal, 0, 7);
                $entriPeriode = $this->Kpi_model->getRealisasiDetail($selected['id'], $periode);
                $periodeTerkunci = $this->Kpi_model->isPeriodeDisahkan($periode);
            }
        }

        $periode = substr($tanggal, 0, 7);
        $fieldErrors = $this->session->flashdata('realisasi_errors');
        $oldInput = $this->session->flashdata('realisasi_old');
        if (!is_array($fieldErrors)) { $fieldErrors = []; }
        if (!is_array($oldInput)) { $oldInput = []; }

        $this->render('realisasi/form', [
            'title' => 'Input Realisasi KPI',
            'karyawanList' => $karyawanList,
            'selected' => $selected,
            'tidakAktif' => $tidakAktif,
            'indikator' => $indikator,
            'existing' => $existing,
            'entriPeriode' => $entriPeriode,
            'periodeTerkunci' => $periodeTerkunci,
            'tanggal' => $tanggal,
            'fieldErrors' => $fieldErrors,
            'oldInput' => $oldInput,
        ]);
    }

    public function simpan()
    {
        $this->requireRole(['kepala_cabang']);
        $karyawanId = (int)$this->input->post('karyawan_id');
        $tanggal = trim((string)$this->input->post('tanggal', true));
        $back = 'realisasi?karyawan_id=' . $karyawanId . '&tanggal=' . urlencode($tanggal);

        if (!$this->tanggalDiizinkan($tanggal)) {
            $this->session->set_flashdata('error', 'Tanggal tidak valid. Pilih tanggal yang benar, tidak di masa depan, dan tidak lebih dari ' . self::MAKS_MUNDUR_BULAN . ' bulan lalu.');
            redirect('realisasi?karyawan_id=' . $karyawanId);
            return;
        }
        $karyawan = $this->Kpi_model->getKaryawanById($karyawanId);
        if (!$karyawan) {
            show_404(); return;
        }
        if ((int)$karyawan['aktif'] !== 1) {
            $this->session->set_flashdata('error', 'Karyawan ' . $karyawan['nik'] . ' - ' . $karyawan['nama'] . ' tidak aktif, realisasi tidak bisa disimpan.');
            redirect('realisasi');
            return;
        }

        // Periode yang sudah disahkan dikunci (A-16). Pemilik harus membuka kembali dulu.
        $periode = substr($tanggal, 0, 7);
        if ($this->Kpi_model->isPeriodeDisahkan($periode)) {
            $this->session->set_flashdata('error', 'Periode ' . $periode . ' sudah disahkan sehingga realisasi tidak bisa diubah. Minta Pemilik membuka kembali periode ini.');
            redirect($back);
            return;
        }

        $indikator = $this->Kpi_model->getIndikatorByJabatan($karyawan['jabatan_id']);
        $nilai = $this->input->post('nilai'); // array[indikator_id][pembilang|penyebut]
        if (!is_array($nilai)) {
            $nilai = [];
        }
        $errors = [];
        $fieldErrors = [];
        $rows = [];

        // Fase 1: validasi semua indikator. Tidak ada yang disimpan bila ada error (atomik, A-03/A-13).
        foreach ($indikator as $ind) {
            // Indikator otomatis tidak diinput
            if ($ind['sumber'] === 'otomatis') continue;

            $hasil = $this->validasiNilai($ind, $nilai);
            if ($hasil['error'] !== null) {
                $errors[] = $hasil['error'];
                $field = $hasil['field'] !== null ? $hasil['field'] : '_';
                $fieldErrors[(int)$ind['id']][$field] = $hasil['error'];
                continue;
            }
            if ($hasil['skip']) {
                continue;
            }
            $rows[] = [
                'karyawan_id' => $karyawanId,
                'indikator_id' => (int)$ind['id'],
                'tanggal' => $tanggal,
                'pembilang' => $hasil['pembilang'],
                'penyebut' => $hasil['penyebut'],
                'diinput_oleh' => (int)$this->currentUser['id'],
            ];
        }

        if (!empty($errors)) {
            // Simpan error per field + input lama agar form bisa menandai field yang salah (A-25).
            $this->session->set_flashdata('realisasi_errors', $fieldErrors);
            $this->session->set_flashdata('realisasi_old', $this->inputLama($nilai));
            $this->session->set_flashdata('error', implode(' ', $errors));
            redirect($back);
            return;
        }
        if (empty($rows)) {
            $this->session->set_flashdata('error', 'Tidak ada data yang diisi. Kosongkan kedua kolom bila data belum tersedia.');
            redirect($back);
            return;
        }

        // Fase 2: simpan dalam transaksi dengan upsert aman + audit trail (A-03/A-28).
        $sebelum = [];
        foreach ($rows as $row) {
            $sebelum[$row['indikator_id']] = $this->Kpi_model->findRealisasi($karyawanId, $row['indikator_id'], $tanggal);
        }

        $this->db->trans_begin();
        foreach ($rows as $row) {
            $this->Kpi_model->upsertRealisasi($row);
        }
        foreach ($rows as $row) {
            $lama = $sebelum[$row['indikator_id']] ?? null;
            $baru = $this->Kpi_model->findRealisasi($karyawanId, $row['indikator_id'], $tanggal);
            $this->Audit_model->catat([
                'entitas' => 'realisasi',
                'entitas_id' => $baru ? (int)$baru['id'] : null,
                'aksi' => $lama ? 'perbarui' : 'tambah',
                'periode' => $periode,
                'karyawan_id' => $karyawanId,
                'pengguna_id' => (int)$this->currentUser['id'],
                'alasan' => null,
                'data_lama' => $this->snapshotRealisasi($lama),
                'data_baru' => $this->snapshotRealisasi($baru),
            ]);
        }
        if ($this->db->trans_status() === false) {
            $this->db->trans_rollback();
            log_message('error', 'Gagal menyimpan realisasi: karyawan_id=' . $karyawanId . ' tanggal=' . $tanggal . ' oleh user_id=' . (int)$this->currentUser['id']);
            $this->session->set_flashdata('error', 'Realisasi gagal disimpan. Silakan coba lagi.');
        } else {
            $this->db->trans_commit();
            log_message('info', 'Realisasi disimpan: karyawan_id=' . $karyawanId . ' tanggal=' . $tanggal . ' jumlah=' . count($rows) . ' oleh user_id=' . (int)$this->currentUser['id']);
            $this->session->set_flashdata('success', 'Realisasi berhasil disimpan (' . count($rows) . ' indikator).');
        }

        redirect($back);
    }

    /** Hapus/koreksi entri realisasi yang salah (KC), dengan alasan + audit log (A-17). */
    public function hapus()
    {
        $this->requireRole(['kepala_cabang']);
        if ($this->input->method() !== 'post') {
            show_error('Aksi hapus harus melalui formulir.', 405, 'Metode tidak diizinkan');
            return;
        }

        $id = (int)$this->input->post('id');
        $alasan = trim((string)$this->input->post('alasan', true));
        $entry = $this->Kpi_model->getRealisasiDetailById($id);
        if (!$entry) {
            $this->session->set_flashdata('error', 'Entri realisasi tidak ditemukan.');
            redirect('realisasi');
            return;
        }

        $periode = substr($entry['tanggal'], 0, 7);
        $back = 'realisasi?karyawan_id=' . (int)$entry['karyawan_id'] . '&tanggal=' . urlencode($entry['tanggal']);

        if ($alasan === '') {
            $this->session->set_flashdata('error', 'Alasan koreksi wajib diisi sebelum menghapus entri.');
            redirect($back);
            return;
        }
        if (mb_strlen($alasan) > 500) {
            $this->session->set_flashdata('error', 'Alasan koreksi maksimal 500 karakter.');
            redirect($back);
            return;
        }
        if ($this->Kpi_model->isPeriodeDisahkan($periode)) {
            $this->session->set_flashdata('error', 'Periode ' . $periode . ' sudah disahkan sehingga entri tidak bisa dihapus.');
            redirect($back);
            return;
        }

        $dataLama = json_encode([
            'karyawan_id' => (int)$entry['karyawan_id'],
            'indikator_id' => (int)$entry['indikator_id'],
            'tanggal' => $entry['tanggal'],
            'pembilang' => $entry['pembilang'],
            'penyebut' => $entry['penyebut'],
            'diinput_oleh' => (int)$entry['diinput_oleh'],
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        $this->db->trans_begin();
        $this->Kpi_model->deleteRealisasi($id);
        $this->Audit_model->catat([
            'entitas' => 'realisasi',
            'entitas_id' => $id,
            'aksi' => 'hapus',
            'periode' => $periode,
            'karyawan_id' => (int)$entry['karyawan_id'],
            'pengguna_id' => (int)$this->currentUser['id'],
            'alasan' => $alasan,
            'data_lama' => $dataLama,
            'dibuat_pada' => date('Y-m-d H:i:s'),
        ]);

        if ($this->db->trans_status() === false) {
            $this->db->trans_rollback();
            log_message('error', 'Gagal menghapus realisasi id=' . $id . ' oleh user_id=' . (int)$this->currentUser['id']);
            $this->session->set_flashdata('error', 'Entri gagal dihapus. Silakan coba lagi.');
        } else {
            $this->db->trans_commit();
            log_message('info', 'Realisasi dihapus: id=' . $id . ' karyawan_id=' . (int)$entry['karyawan_id'] . ' tanggal=' . $entry['tanggal'] . ' oleh user_id=' . (int)$this->currentUser['id']);
            $this->session->set_flashdata('success', 'Entri ' . $entry['kode'] . ' tanggal ' . $entry['tanggal'] . ' berhasil dihapus.');
        }

        redirect($back);
    }

    /** Snapshot minimal satu entri realisasi untuk audit trail (tanpa data sensitif). */
    private function snapshotRealisasi($row)
    {
        if (!$row) return null;
        return json_encode([
            'pembilang' => $row['pembilang'],
            'penyebut' => $row['penyebut'],
            'tanggal' => $row['tanggal'],
            'diinput_oleh' => isset($row['diinput_oleh']) ? (int)$row['diinput_oleh'] : null,
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    /**
     * Validasi satu indikator. Return
     * ['skip'=>bool, 'error'=>string|null, 'field'=>'pembilang'|'penyebut'|null, 'pembilang'=>, 'penyebut'=>].
     * Kosong pada kedua kolom = belum ada data (bukan 0).
     */
    private function validasiNilai($ind, $nilai)
    {
        $label = $ind['kode'] . ' (' . $ind['nama'] . ')';
        $pembilangRaw = isset($nilai[$ind['id']]['pembilang']) ? trim((string)$nilai[$ind['id']]['pembilang']) : '';
        $penyebutRaw = isset($nilai[$ind['id']]['penyebut']) ? trim((string)$nilai[$ind['id']]['penyebut']) : '';

        if ($pembilangRaw === '' && $penyebutRaw === '') {
            return ['skip' => true, 'error' => null, 'field' => null];
        }
        if ($pembilangRaw === '') {
            return ['skip' => false, 'error' => $label . ' - pembilang: wajib diisi angka (kosongkan kedua kolom jika belum ada data).', 'field' => 'pembilang'];
        }
        if (!is_numeric($pembilangRaw) || !is_finite((float)$pembilangRaw)) {
            return ['skip' => false, 'error' => $label . ' - pembilang: harus berupa angka valid.', 'field' => 'pembilang'];
        }
        $pembilang = (float)$pembilangRaw;
        if ($pembilang < 0) {
            return ['skip' => false, 'error' => $label . ' - pembilang: tidak boleh negatif.', 'field' => 'pembilang'];
        }
        if ($pembilang > self::NILAI_MAKS) {
            return ['skip' => false, 'error' => $label . ' - pembilang: nilai tidak wajar (maksimal ' . number_format(self::NILAI_MAKS, 0, ',', '.') . ').', 'field' => 'pembilang'];
        }

        $penyebut = null;
        if (in_array($ind['tipe_data'], ['persen', 'rata_rata'], true)) {
            if ($penyebutRaw === '') {
                return ['skip' => false, 'error' => $label . ' - penyebut: wajib diisi angka (belum ada data jika kosong).', 'field' => 'penyebut'];
            }
            if (!is_numeric($penyebutRaw) || !is_finite((float)$penyebutRaw)) {
                return ['skip' => false, 'error' => $label . ' - penyebut: harus berupa angka valid.', 'field' => 'penyebut'];
            }
            $penyebut = (float)$penyebutRaw;
            if ($penyebut <= 0) {
                return ['skip' => false, 'error' => $label . ' - penyebut: harus lebih dari 0 (penyebut 0 berarti belum ada data).', 'field' => 'penyebut'];
            }
            if ($penyebut > self::NILAI_MAKS) {
                return ['skip' => false, 'error' => $label . ' - penyebut: nilai tidak wajar (maksimal ' . number_format(self::NILAI_MAKS, 0, ',', '.') . ').', 'field' => 'penyebut'];
            }
            if ($ind['tipe_data'] === 'persen' && $pembilang > $penyebut) {
                return ['skip' => false, 'error' => $label . ' - pembilang tidak boleh lebih besar dari penyebut untuk tipe persen.', 'field' => 'pembilang'];
            }
        }

        // Target turun harus > 0 (dijamin master, dijaga untuk data lama/rusak).
        if ($ind['arah'] === 'turun' && (float)$ind['target'] <= 0) {
            return ['skip' => false, 'error' => $label . ' - target KPI turun tidak valid.', 'field' => null];
        }

        return ['skip' => false, 'error' => null, 'field' => null, 'pembilang' => $pembilang, 'penyebut' => $penyebut];
    }

    /**
     * Ambil hanya input angka yang dikirim (string), untuk repopulasi form saat
     * validasi gagal (A-25). Nilai tetap di-escape saat ditampilkan.
     */
    private function inputLama($nilai)
    {
        if (!is_array($nilai)) return [];
        $bersih = [];
        foreach ($nilai as $indikatorId => $field) {
            if (!is_array($field)) continue;
            $id = (int)$indikatorId;
            foreach (['pembilang', 'penyebut'] as $key) {
                if (isset($field[$key]) && is_scalar($field[$key])) {
                    $bersih[$id][$key] = (string)$field[$key];
                }
            }
        }
        return $bersih;
    }

    /** Tanggal harus valid, bukan masa depan, dan tidak lebih lama dari batas kebijakan (A-07). */
    private function tanggalDiizinkan($tanggal)
    {
        if (!is_string($tanggal) || !preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $tanggal, $m)) {
            return false;
        }
        if (!checkdate((int)$m[2], (int)$m[3], (int)$m[1])) {
            return false;
        }
        $ts = strtotime($tanggal);
        $hariIni = strtotime(date('Y-m-d'));
        if ($ts === false || $ts > $hariIni) {
            return false; // tidak boleh masa depan
        }
        $batasMundur = strtotime('-' . self::MAKS_MUNDUR_BULAN . ' months', $hariIni);
        return $ts >= $batasMundur;
    }
}
