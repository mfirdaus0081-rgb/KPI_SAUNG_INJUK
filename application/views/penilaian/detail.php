<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-3 mb-5">
  <div>
    <h1 class="text-xl font-bold text-stone-800">Detail Penilaian</h1>
    <p class="text-sm text-stone-500"><?php echo html_escape($karyawan['nama']); ?> (<?php echo html_escape($karyawan['nik']); ?>) &middot; <?php echo html_escape($karyawan['jabatan_nama']); ?><?php if($karyawan['regu_nama']) echo ' &middot; '.html_escape($karyawan['regu_nama']); ?></p>
  </div>
  <form method="get" action="<?php echo site_url('penilaian/detail/'.$karyawan['id']); ?>" class="flex flex-wrap items-end gap-2">
    <div>
      <label class="block text-xs text-stone-500 mb-1">Periode</label>
      <input type="month" name="periode" value="<?php echo html_escape($periode); ?>" class="border border-stone-300 rounded-lg px-3 py-2 text-sm">
    </div>
    <div>
      <label class="block text-xs text-stone-500 mb-1">Sampai tanggal (opsional, harian)</label>
      <input type="date" name="sampai_tanggal" value="<?php echo html_escape($sampaiTanggal ?: ''); ?>" class="border border-stone-300 rounded-lg px-3 py-2 text-sm">
    </div>
    <button class="bg-emerald-700 text-white px-4 py-2 rounded-lg text-sm font-medium">Tampilkan</button>
  </form>
</div>

<?php if ($hasil['sementara']): ?>
  <div class="mb-4 p-3 rounded bg-amber-50 border border-amber-200 text-amber-800 text-sm">
    <strong>Nilai Sementara.</strong> Dihitung dari data awal bulan sampai <?php echo html_escape($sampaiTanggal); ?> (kumulatif). Di awal bulan, KPI komplain/selisih kas bisa terlihat terlalu bagus karena datanya masih sedikit.
  </div>
<?php endif; ?>

<?php $lengkap = !empty($hasil['lengkap']); $statusLabel = $this->kpi_service->labelKelengkapan($hasil); ?>
<div class="flex flex-wrap items-center gap-2 mb-4 text-sm">
  <span class="badge <?php echo $this->kpi_service->kelasBadge($this->kpi_service->labelPeriode(!empty($periodeDisahkan))); ?>"><?php echo html_escape($this->kpi_service->labelPeriode(!empty($periodeDisahkan))); ?></span>
  <?php if ($hasil['sementara']): ?>
    <span class="badge <?php echo $this->kpi_service->kelasBadge('Sementara'); ?>">Sementara</span>
  <?php endif; ?>
</div>
<?php if (!$lengkap && !empty($hasil['ada_data'])): ?>
  <div class="mb-4 p-3 rounded bg-amber-50 border border-amber-200 text-amber-900 text-sm">
    <strong>Belum lengkap (<?php echo (int)$hasil['kpi_terisi']; ?> dari <?php echo (int)$hasil['kpi_total']; ?> KPI).</strong>
    Nilai akhir dan kategori belum dihitung sampai semua KPI terisi. Karyawan belum lengkap tidak ikut rata-rata regu/K4.
  </div>
<?php endif; ?>

<div class="grid grid-cols-2 sm:grid-cols-4 gap-4 mb-5">
  <div class="bg-white border border-stone-200 rounded-xl p-4">
    <div class="text-xs text-stone-500 mb-1">Nilai Akhir (1-5)</div>
    <div class="text-2xl font-bold"><?php echo $lengkap ? $this->kpi_service->fmt($hasil['nilai_akhir_bulat'],2) : '-'; ?></div>
  </div>
  <div class="bg-white border border-stone-200 rounded-xl p-4">
    <div class="text-xs text-stone-500 mb-1">Skala 100</div>
    <div class="text-2xl font-bold"><?php echo $lengkap ? $this->kpi_service->fmt($hasil['nilai_skala_100'],2) : '-'; ?></div>
  </div>
  <div class="bg-white border border-stone-200 rounded-xl p-4">
    <div class="text-xs text-stone-500 mb-1">Kategori / Status</div>
    <div class="mt-1"><span class="badge <?php echo $this->kpi_service->kelasBadge($statusLabel); ?>"><?php echo html_escape($statusLabel); ?></span></div>
  </div>
  <div class="bg-white border border-stone-200 rounded-xl p-4">
    <div class="text-xs text-stone-500 mb-1">Rata-rata Regu</div>
    <div class="text-2xl font-bold"><?php echo ($rataRegu && $rataRegu['rata_rata_bulat']!==null) ? $this->kpi_service->fmt($rataRegu['rata_rata_bulat'],2) : '-'; ?></div>
    <div class="text-xs text-stone-500 mt-1"><?php echo $rataRegu ? html_escape($rataRegu['nama']).' &middot; '.(int)$rataRegu['count'].' dari '.(int)$rataRegu['jumlah_anggota'].' karyawan' : 'Tidak masuk regu'; ?></div>
  </div>
</div>

<?php if (!empty($isKepalaCabang)): ?>
  <div class="mb-4 p-3 rounded bg-blue-50 border border-blue-200 text-blue-800 text-sm">
    K4 (Rata-rata nilai KPI karyawan) dihitung otomatis dari <?php echo (int)$avgLainnyaTotal; ?> karyawan lain:
    <strong><?php echo $this->kpi_service->fmt($avgLainnya,2); ?></strong> (skala 100)
    &middot; <?php echo (int)$avgLainnyaCount; ?> dari <?php echo (int)$avgLainnyaTotal; ?> karyawan lengkap.
    K4 tidak diinput manual.
  </div>
<?php endif; ?>

<div class="bg-white border border-stone-200 rounded-xl p-4 mb-5">
  <h2 class="font-semibold text-stone-800 mb-3">Rincian per KPI</h2>
  <div class="overflow-x-auto max-h-[70vh] overflow-y-auto">
    <table class="w-full text-sm">
      <thead><tr class="text-left text-stone-500 border-b">
        <th class="py-2 pr-2 sticky top-0 bg-white">Kode</th><th class="py-2 pr-2 sticky top-0 bg-white">Indikator</th><th class="py-2 pr-2 sticky top-0 bg-white">Arah</th><th class="py-2 pr-2 sticky top-0 bg-white">Target</th><th class="py-2 pr-2 sticky top-0 bg-white">Realisasi</th><th class="py-2 pr-2 sticky top-0 bg-white">Capaian</th><th class="py-2 pr-2 sticky top-0 bg-white">Skor</th><th class="py-2 pr-2 sticky top-0 bg-white">Bobot</th><th class="py-2 sticky top-0 bg-white">Kontribusi</th>
      </tr></thead>
      <tbody>
      <?php foreach ($hasil['indikator'] as $ind): ?>
        <tr class="border-b last:border-0 align-top">
          <td class="py-2 pr-2 font-medium"><?php echo html_escape($ind['kode']); ?></td>
          <td class="py-2 pr-2">
            <div><?php echo html_escape($ind['nama']); ?></div>
            <div class="text-xs text-stone-400"><?php echo html_escape($ind['tipe_data']); ?><?php echo $ind['sumber']==='otomatis'?' · otomatis':''; ?></div>
          </td>
          <td class="py-2 pr-2"><?php echo $ind['arah']==='naik' ? 'Naik ↑' : 'Turun ↓'; ?></td>
          <td class="py-2 pr-2"><?php echo $this->kpi_service->fmt($ind['target'],2); ?> <span class="text-xs text-stone-400"><?php echo html_escape($ind['satuan']); ?></span></td>
          <td class="py-2 pr-2"><?php echo $ind['realisasi']===null ? '<span class="text-stone-400">belum ada</span>' : $this->kpi_service->fmt($ind['realisasi'],2); ?></td>
          <td class="py-2 pr-2"><?php echo $ind['capaian']===null ? '-' : $this->kpi_service->fmt($ind['capaian'],2).' %'; ?></td>
          <td class="py-2 pr-2 font-semibold"><?php echo $ind['realisasi']===null ? '-' : (int)$ind['skor']; ?></td>
          <td class="py-2 pr-2"><?php echo number_format($ind['bobot'],0,',','.'); ?>%</td>
          <td class="py-2"><?php echo $ind['realisasi']===null ? '-' : $this->kpi_service->fmt($ind['kontribusi'],4); ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
      <tfoot>
        <tr class="border-t font-semibold bg-stone-50">
          <td class="py-2 pr-2" colspan="8">Nilai Akhir (jumlah bobot x skor)<?php echo $lengkap ? '' : ' &mdash; belum dihitung'; ?></td>
          <td class="py-2"><?php echo $lengkap ? $this->kpi_service->fmt($hasil['nilai_akhir'],4) : '-'; ?></td>
        </tr>
      </tfoot>
    </table>
  </div>
  <p class="text-xs text-stone-500 mt-3">Nilai akhir dibulatkan ke 2 desimal untuk kategori: <strong><?php echo $lengkap ? $this->kpi_service->fmt($hasil['nilai_akhir_bulat'],2) : '-'; ?></strong> (<?php echo html_escape($statusLabel); ?>). Nilai skala 100 = nilai akhir / 5 x 100. KPI tanpa realisasi ditampilkan "belum ada" dan berbeda dari nilai 0.</p>
</div>

<div class="bg-white border border-stone-200 rounded-xl p-4">
  <h2 class="font-semibold text-stone-800 mb-1">Feedback / Catatan</h2>
  <p class="text-xs text-stone-500 mb-4">Feedback tidak mengubah skor. Kepala Cabang memberi catatan; karyawan dapat menanggapi.</p>

  <div class="space-y-3 mb-5">
    <?php if (empty($feedback)): ?>
      <p class="text-sm text-stone-500">Belum ada feedback untuk periode ini.</p>
    <?php else: foreach ($feedback as $f): ?>
      <div class="border border-stone-200 rounded-lg p-3 <?php echo $f['tipe']==='catatan' ? 'bg-stone-50' : 'bg-emerald-50/40'; ?>">
        <div class="flex flex-wrap items-center gap-2 text-xs text-stone-500 mb-1">
          <span class="font-semibold text-stone-700"><?php echo html_escape($f['pengirim_nama'] ?: $f['pengirim_username']); ?></span>
          <span class="badge <?php echo $f['tipe']==='catatan' ? 'bg-stone-200 text-stone-700':'bg-emerald-100 text-emerald-800'; ?>"><?php echo html_escape(ucfirst($f['tipe'])); ?></span>
          <span><?php echo html_escape($f['dibuat_pada']); ?></span>
        </div>
        <div class="text-sm text-stone-800 whitespace-pre-line"><?php echo html_escape($f['isi']); ?></div>
      </div>
    <?php endforeach; endif; ?>
  </div>

  <?php $canFeedback = ($currentUser['role']==='kepala_cabang') || ($currentUser['role']==='karyawan' && (int)$currentUser['karyawan_id']===(int)$karyawan['id']); ?>
  <?php if ($canFeedback): ?>
    <div class="border-t border-stone-200 pt-4">
      <h3 class="text-sm font-semibold text-stone-800 mb-2"><?php echo $currentUser['role']==='kepala_cabang' ? 'Tulis catatan untuk karyawan' : 'Tulis tanggapan'; ?></h3>
      <?php echo form_open('penilaian/feedback/'.$karyawan['id']); ?>
        <input type="hidden" name="periode" value="<?php echo html_escape($periode); ?>">
        <textarea name="isi" rows="3" required maxlength="2000" class="w-full border border-stone-300 rounded-lg px-3 py-3 text-base mb-3" placeholder="<?php echo $currentUser['role']==='kepala_cabang' ? 'Tulis catatan/umpan balik...' : 'Tulis tanggapan Anda...'; ?>"></textarea>
        <button type="submit" class="bg-emerald-700 hover:bg-emerald-800 text-white font-semibold px-5 py-3 rounded-lg">Kirim</button>
      <?php echo form_close(); ?>
    </div>
  <?php endif; ?>
</div>
