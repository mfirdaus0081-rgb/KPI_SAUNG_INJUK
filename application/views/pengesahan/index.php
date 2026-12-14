<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<?php $lengkap = $hasil && !empty($hasil['lengkap']); $statusLabel = $hasil ? $this->kpi_service->labelKelengkapan($hasil) : 'Belum ada data'; ?>
<div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-3 mb-5">
  <div>
    <h1 class="text-xl font-bold text-stone-800">Pengesahan Nilai Kepala Cabang</h1>
    <p class="text-sm text-stone-500">Pemilik meninjau dan mengesahkan nilai Kepala Cabang per periode. Pengesahan mengunci input realisasi periode tersebut.</p>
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
    <div class="flex flex-wrap items-center gap-2">
      <?php if ($statusPeriode === 'Disahkan'): ?>
        <span class="badge <?php echo $this->kpi_service->kelasBadge('Disahkan'); ?>">Disahkan</span>
        <?php if ($pengesahan): ?>
          <span class="text-xs text-stone-500">pada <?php echo html_escape($pengesahan['disahkan_pada']); ?></span>
        <?php endif; ?>
      <?php else: ?>
        <span class="badge <?php echo $this->kpi_service->kelasBadge('Terbuka'); ?>">Terbuka</span>
        <?php if ($pengesahan && isset($pengesahan['status']) && $pengesahan['status'] === 'dibuka'): ?>
          <span class="text-xs text-stone-500">dibuka kembali</span>
        <?php endif; ?>
      <?php endif; ?>
      <?php if ($hasil): ?>
        <span class="badge <?php echo $this->kpi_service->kelasBadge($statusLabel); ?>"><?php echo html_escape($statusLabel); ?></span>
      <?php endif; ?>
    </div>
  </div>

  <?php if ($hasil): ?>
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 mb-4">
      <div class="bg-stone-50 border border-stone-200 rounded-lg p-3">
        <div class="text-xs text-stone-500">Nilai Akhir</div>
        <div class="text-xl font-bold"><?php echo $lengkap ? $this->kpi_service->fmt($hasil['nilai_akhir_bulat'],2) : '-'; ?></div>
      </div>
      <div class="bg-stone-50 border border-stone-200 rounded-lg p-3">
        <div class="text-xs text-stone-500">Skala 100</div>
        <div class="text-xl font-bold"><?php echo $lengkap ? $this->kpi_service->fmt($hasil['nilai_skala_100'],2) : '-'; ?></div>
      </div>
      <div class="bg-stone-50 border border-stone-200 rounded-lg p-3">
        <div class="text-xs text-stone-500">Kategori</div>
        <div class="text-lg font-semibold"><?php echo html_escape($lengkap ? $hasil['kategori'] : '-'); ?></div>
      </div>
      <div class="bg-stone-50 border border-stone-200 rounded-lg p-3">
        <div class="text-xs text-stone-500">K4 (rata-rata <?php echo (int)$avgLainnyaTotal; ?> karyawan)</div>
        <div class="text-xl font-bold"><?php echo $this->kpi_service->fmt($avgLainnya,2); ?></div>
        <div class="text-xs text-stone-500"><?php echo (int)$avgLainnyaCount; ?> dari <?php echo (int)$avgLainnyaTotal; ?> karyawan lengkap</div>
      </div>
    </div>

    <div class="overflow-x-auto max-h-[60vh] overflow-y-auto mb-4">
      <table class="w-full text-sm">
        <thead><tr class="text-left text-stone-500 border-b"><th class="py-2 pr-2 sticky top-0 bg-white">KPI</th><th class="py-2 pr-2 sticky top-0 bg-white">Target</th><th class="py-2 pr-2 sticky top-0 bg-white">Realisasi</th><th class="py-2 pr-2 sticky top-0 bg-white">Capaian</th><th class="py-2 pr-2 sticky top-0 bg-white">Skor</th><th class="py-2 sticky top-0 bg-white">Kontribusi</th></tr></thead>
        <tbody>
        <?php foreach ($hasil['indikator'] as $ind): ?>
          <tr class="border-b last:border-0">
            <td class="py-2 pr-2"><span class="font-medium"><?php echo html_escape($ind['kode']); ?></span> <?php echo html_escape($ind['nama']); ?><?php if($ind['sumber']==='otomatis') echo ' <span class="text-xs text-stone-400">(otomatis)</span>'; ?></td>
            <td class="py-2 pr-2"><?php echo $this->kpi_service->fmt($ind['target'],2); ?> <?php echo html_escape($ind['satuan']); ?></td>
            <td class="py-2 pr-2"><?php echo $ind['realisasi']===null?'<span class="text-amber-700">belum ada</span>':$this->kpi_service->fmt($ind['realisasi'],2); ?></td>
            <td class="py-2 pr-2"><?php echo $ind['capaian']===null?'-':$this->kpi_service->fmt($ind['capaian'],2).'%'; ?></td>
            <td class="py-2 pr-2"><?php echo $ind['realisasi']===null?'-':(int)$ind['skor']; ?></td>
            <td class="py-2"><?php echo $ind['realisasi']===null?'-':$this->kpi_service->fmt($ind['kontribusi'],4); ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php else: ?>
    <p class="text-sm text-stone-500 mb-4">Data nilai belum tersedia.</p>
  <?php endif; ?>

  <div class="border-t border-stone-200 pt-4">
    <?php if ($statusPeriode === 'Disahkan'): ?>
      <h2 class="font-semibold text-stone-800 mb-2">Buka Kembali Periode</h2>
      <p class="text-sm text-stone-500 mb-3">Pembukaan kembali membuka kunci input realisasi periode <?php echo html_escape($periode); ?>. Wajib beri catatan alasan; semua aksi tercatat di riwayat.</p>
      <?php echo form_open('pengesahan/buka_kembali'); ?>
        <input type="hidden" name="periode" value="<?php echo html_escape($periode); ?>">
        <input type="hidden" name="karyawan_id" value="<?php echo (int)$kepala['id']; ?>">
        <label class="block text-sm text-stone-700 mb-1">Catatan buka kembali (wajib)</label>
        <textarea name="catatan" rows="3" required maxlength="2000" class="w-full border border-stone-300 rounded-lg px-3 py-3 text-base mb-3" placeholder="Contoh: koreksi data realisasi K2 tanggal 20."></textarea>
        <button type="submit" class="bg-amber-700 hover:bg-amber-800 text-white font-semibold px-6 py-3 rounded-lg" onclick="return confirm('Buka kembali periode <?php echo html_escape($periode); ?>? Input realisasi akan terbuka lagi.');">Buka Kembali</button>
      <?php echo form_close(); ?>
    <?php elseif ($bolehSahkan): ?>
      <h2 class="font-semibold text-stone-800 mb-2">Sahkan Nilai</h2>
      <p class="text-sm text-stone-500 mb-3">Periode sudah berakhir dan data Kepala Cabang lengkap. Setelah disahkan, input realisasi periode ini dikunci.</p>
      <?php echo form_open('pengesahan/sahkan'); ?>
        <input type="hidden" name="periode" value="<?php echo html_escape($periode); ?>">
        <input type="hidden" name="karyawan_id" value="<?php echo (int)$kepala['id']; ?>">
        <label class="block text-sm text-stone-700 mb-1">Catatan (opsional)</label>
        <textarea name="catatan" rows="3" maxlength="2000" class="w-full border border-stone-300 rounded-lg px-3 py-3 text-base mb-3" placeholder="Catatan pengesahan..."><?php echo $pengesahan && isset($pengesahan['status']) && $pengesahan['status']==='disahkan' ? html_escape($pengesahan['catatan']) : ''; ?></textarea>
        <button type="submit" class="bg-emerald-700 hover:bg-emerald-800 text-white font-semibold px-6 py-3 rounded-lg" onclick="return confirm('Sahkan nilai Kepala Cabang periode <?php echo html_escape($periode); ?>?');">Sahkan Nilai Kepala Cabang</button>
      <?php echo form_close(); ?>
    <?php else: ?>
      <div class="p-3 rounded bg-stone-100 border border-stone-200 text-stone-700 text-sm">
        Belum bisa disahkan: <?php echo html_escape($alasanTidakBoleh); ?>
      </div>
    <?php endif; ?>
  </div>
</div>

<div class="bg-white border border-stone-200 rounded-xl p-4">
  <h2 class="font-semibold text-stone-800 mb-3">Riwayat Pengesahan Periode <?php echo html_escape($periode); ?></h2>
  <?php if (empty($riwayat)): ?>
    <p class="text-sm text-stone-500 italic">Belum ada riwayat pengesahan untuk periode ini.</p>
  <?php else: ?>
    <div class="overflow-x-auto">
      <table class="w-full text-sm">
        <thead><tr class="text-left text-stone-500 border-b"><th class="py-2 pr-3">Waktu</th><th class="py-2 pr-3">Aksi</th><th class="py-2 pr-3">Oleh</th><th class="py-2">Catatan</th></tr></thead>
        <tbody>
        <?php foreach ($riwayat as $rw): ?>
          <tr class="border-b last:border-0 align-top">
            <td class="py-2 pr-3 whitespace-nowrap"><?php echo html_escape($rw['dibuat_pada']); ?></td>
            <td class="py-2 pr-3">
              <span class="badge <?php echo $rw['aksi']==='sahkan' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800'; ?>"><?php echo $rw['aksi']==='sahkan' ? 'Sahkan' : 'Buka kembali'; ?></span>
            </td>
            <td class="py-2 pr-3"><?php echo html_escape($rw['pengguna_username'] ?: '-'); ?></td>
            <td class="py-2"><?php echo $rw['catatan'] ? nl2br(html_escape($rw['catatan'])) : '-'; ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>
