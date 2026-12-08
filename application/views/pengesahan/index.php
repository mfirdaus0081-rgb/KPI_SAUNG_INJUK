<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-3 mb-5">
  <div>
    <h1 class="text-xl font-bold text-stone-800">Pengesahan Nilai Kepala Cabang</h1>
    <p class="text-sm text-stone-500">Pemilik meninjau dan mengesahkan nilai Kepala Cabang per periode.</p>
  </div>
  <form method="get" action="<?php echo site_url('pengesahan'); ?>" class="flex items-center gap-2">
    <label class="text-sm text-stone-600">Periode</label>
    <input type="month" name="periode" value="<?php echo html_escape($periode); ?>" class="border border-stone-300 rounded-lg px-3 py-2 text-sm">
    <button class="bg-emerald-700 text-white px-4 py-2 rounded-lg text-sm font-medium">Tampilkan</button>
  </form>
</div>

<div class="bg-white border border-stone-200 rounded-xl p-4 mb-5">
  <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 mb-4">
    <div>
      <div class="font-semibold text-stone-800"><?php echo html_escape($kepala['nama']); ?> (<?php echo html_escape($kepala['nik']); ?>)</div>
      <div class="text-sm text-stone-500">Jabatan: <?php echo html_escape($kepala['jabatan_nama']); ?> &middot; Periode <?php echo html_escape($periode); ?></div>
    </div>
    <div>
      <?php if ($pengesahan): ?>
        <span class="badge bg-emerald-100 text-emerald-800">Sudah disahkan</span>
        <div class="text-xs text-stone-500 mt-1">pada <?php echo html_escape($pengesahan['disahkan_pada']); ?></div>
      <?php else: ?>
        <span class="badge bg-amber-100 text-amber-800">Belum disahkan</span>
      <?php endif; ?>
    </div>
  </div>

  <?php if ($hasil): ?>
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 mb-4">
      <div class="bg-stone-50 border border-stone-200 rounded-lg p-3">
        <div class="text-xs text-stone-500">Nilai Akhir</div>
        <div class="text-xl font-bold"><?php echo $hasil['ada_data'] ? number_format($hasil['nilai_akhir_bulat'],2,',','.') : '-'; ?></div>
      </div>
      <div class="bg-stone-50 border border-stone-200 rounded-lg p-3">
        <div class="text-xs text-stone-500">Skala 100</div>
        <div class="text-xl font-bold"><?php echo $hasil['ada_data'] ? number_format($hasil['nilai_skala_100'],2,',','.') : '-'; ?></div>
      </div>
      <div class="bg-stone-50 border border-stone-200 rounded-lg p-3">
        <div class="text-xs text-stone-500">Kategori</div>
        <div class="text-lg font-semibold"><?php echo html_escape($hasil['ada_data'] ? $hasil['kategori'] : '-'); ?></div>
      </div>
      <div class="bg-stone-50 border border-stone-200 rounded-lg p-3">
        <div class="text-xs text-stone-500">K4 (rata-rata 29 karyawan)</div>
        <div class="text-xl font-bold"><?php echo $avgLainnya!==null ? number_format($avgLainnya,2,',','.') : '-'; ?></div>
      </div>
    </div>

    <div class="overflow-x-auto mb-4">
      <table class="w-full text-sm">
        <thead><tr class="text-left text-stone-500 border-b"><th class="py-2 pr-2">KPI</th><th class="py-2 pr-2">Target</th><th class="py-2 pr-2">Realisasi</th><th class="py-2 pr-2">Capaian</th><th class="py-2 pr-2">Skor</th><th class="py-2">Kontribusi</th></tr></thead>
        <tbody>
        <?php foreach ($hasil['indikator'] as $ind): ?>
          <tr class="border-b last:border-0">
            <td class="py-2 pr-2"><span class="font-medium"><?php echo html_escape($ind['kode']); ?></span> <?php echo html_escape($ind['nama']); ?><?php if($ind['sumber']==='otomatis') echo ' <span class="text-xs text-stone-400">(otomatis)</span>'; ?></td>
            <td class="py-2 pr-2"><?php echo number_format($ind['target'],2,',','.'); ?> <?php echo html_escape($ind['satuan']); ?></td>
            <td class="py-2 pr-2"><?php echo $ind['realisasi']===null?'-':number_format($ind['realisasi'],2,',','.'); ?></td>
            <td class="py-2 pr-2"><?php echo $ind['capaian']===null?'-':number_format($ind['capaian'],2,',','.').'%'; ?></td>
            <td class="py-2 pr-2"><?php echo $ind['realisasi']===null?'-':(int)$ind['skor']; ?></td>
            <td class="py-2"><?php echo $ind['realisasi']===null?'-':number_format($ind['kontribusi'],4,',','.'); ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php else: ?>
    <p class="text-sm text-stone-500 mb-4">Data nilai belum tersedia.</p>
  <?php endif; ?>

  <div class="border-t border-stone-200 pt-4">
    <h2 class="font-semibold text-stone-800 mb-2"><?php echo $pengesahan ? 'Perbarui Pengesahan' : 'Sahkan Nilai'; ?></h2>
    <?php echo form_open('pengesahan/sahkan'); ?>
      <input type="hidden" name="periode" value="<?php echo html_escape($periode); ?>">
      <input type="hidden" name="karyawan_id" value="<?php echo (int)$kepala['id']; ?>">
      <label class="block text-sm text-stone-700 mb-1">Catatan (opsional)</label>
      <textarea name="catatan" rows="3" class="w-full border border-stone-300 rounded-lg px-3 py-3 text-base mb-3" placeholder="Catatan pengesahan..."><?php echo $pengesahan ? html_escape($pengesahan['catatan']) : ''; ?></textarea>
      <button type="submit" class="bg-emerald-700 hover:bg-emerald-800 text-white font-semibold px-6 py-3 rounded-lg" onclick="return confirm('Sahkan nilai Kepala Cabang periode <?php echo html_escape($periode); ?>?');">Sahkan Nilai Kepala Cabang</button>
    <?php echo form_close(); ?>
  </div>
</div>
