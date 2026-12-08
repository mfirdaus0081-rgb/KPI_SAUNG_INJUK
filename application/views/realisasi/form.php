<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<div class="mb-5">
  <h1 class="text-xl font-bold text-stone-800">Input Realisasi KPI</h1>
  <p class="text-sm text-stone-500">Pilih karyawan dan tanggal, lalu isi realisasi sesuai KPI jabatannya. Bisa diisi harian atau satu entri ringkasan per bulan.</p>
</div>

<div class="bg-white border border-stone-200 rounded-xl p-4 mb-5">
  <form method="get" action="<?php echo site_url('realisasi'); ?>" class="grid grid-cols-1 sm:grid-cols-3 gap-3 items-end">
    <div>
      <label class="block text-sm font-medium text-stone-700 mb-1">Karyawan</label>
      <select name="karyawan_id" class="w-full border border-stone-300 rounded-lg px-3 py-3 text-base" required>
        <option value="">-- Pilih karyawan --</option>
        <?php foreach ($karyawanList as $k): ?>
          <option value="<?php echo (int)$k['id']; ?>" <?php echo ($selected && (int)$selected['id']===(int)$k['id'])?'selected':''; ?>>
            <?php echo html_escape($k['nik'].' - '.$k['nama'].' ('.$k['jabatan_nama'].')'); ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>
    <div>
      <label class="block text-sm font-medium text-stone-700 mb-1">Tanggal</label>
      <input type="date" name="tanggal" value="<?php echo html_escape($tanggal); ?>" class="w-full border border-stone-300 rounded-lg px-3 py-3 text-base" required>
    </div>
    <div>
      <button class="w-full bg-stone-800 hover:bg-stone-900 text-white font-semibold px-4 py-3 rounded-lg">Tampilkan Form KPI</button>
    </div>
  </form>
</div>

<?php if ($selected): ?>
<div class="bg-white border border-stone-200 rounded-xl p-4">
  <div class="mb-4">
    <div class="font-semibold text-stone-800"><?php echo html_escape($selected['nama']); ?> (<?php echo html_escape($selected['nik']); ?>)</div>
    <div class="text-sm text-stone-500">Jabatan: <?php echo html_escape($selected['jabatan_nama']); ?> &middot; Tanggal: <?php echo html_escape($tanggal); ?></div>
  </div>

  <?php echo form_open('realisasi/simpan'); ?>
    <input type="hidden" name="karyawan_id" value="<?php echo (int)$selected['id']; ?>">
    <input type="hidden" name="tanggal" value="<?php echo html_escape($tanggal); ?>">

    <div class="space-y-4">
      <?php foreach ($indikator as $ind): $ex = $existing[$ind['id']] ?? null; ?>
        <div class="border border-stone-200 rounded-lg p-4 <?php echo $ind['sumber']==='otomatis' ? 'bg-stone-50' : ''; ?>">
          <div class="flex items-start justify-between gap-2 mb-2">
            <div>
              <div class="font-medium text-stone-800"><?php echo html_escape($ind['kode'].' - '.$ind['nama']); ?></div>
              <div class="text-xs text-stone-500 mt-1">
                Arah: <span class="font-medium"><?php echo $ind['arah']==='naik' ? 'Naik ↑' : 'Turun ↓'; ?></span>
                &middot; Bobot: <?php echo number_format((float)$ind['bobot'],0); ?>%
                &middot; Target: <?php echo number_format((float)$ind['target'],2,',','.'); ?> <?php echo html_escape($ind['satuan']); ?>
                &middot; Tipe: <?php echo html_escape($ind['tipe_data']); ?>
              </div>
            </div>
            <?php if ($ind['sumber']==='otomatis'): ?>
              <span class="text-xs bg-stone-200 text-stone-700 px-2 py-1 rounded">Otomatis</span>
            <?php endif; ?>
          </div>

          <?php if ($ind['sumber']==='otomatis'): ?>
            <p class="text-sm text-stone-600">Dihitung otomatis oleh sistem (rata-rata nilai skala 100 dari 29 karyawan lain). Tidak perlu diinput.</p>
          <?php else: ?>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
              <div>
                <label class="block text-sm text-stone-700 mb-1">
                  <?php
                    if ($ind['tipe_data']==='persen') echo 'Pembilang (jumlah tercapai/tepat waktu)';
                    elseif ($ind['tipe_data']==='rata_rata') echo 'Total skor (jumlah nilai)';
                    elseif ($ind['tipe_data']==='jumlah') echo 'Jumlah (nilai)';
                    else echo 'Nilai realisasi';
                  ?>
                </label>
                <input type="number" step="any" min="0" name="nilai[<?php echo (int)$ind['id']; ?>][pembilang]"
                  value="<?php echo $ex ? html_escape((float)$ex['pembilang']) : ''; ?>"
                  class="w-full border border-stone-300 rounded-lg px-3 py-3 text-base" placeholder="Masukkan angka">
              </div>
              <div>
                <?php if (in_array($ind['tipe_data'], ['persen','rata_rata'], true)): ?>
                  <label class="block text-sm text-stone-700 mb-1">
                    <?php echo $ind['tipe_data']==='persen' ? 'Penyebut (jumlah total)' : 'Penyebut (jumlah responden/hari)'; ?>
                  </label>
                  <input type="number" step="any" min="0" name="nilai[<?php echo (int)$ind['id']; ?>][penyebut]"
                    value="<?php echo $ex && $ex['penyebut'] !== null ? html_escape((float)$ex['penyebut']) : ''; ?>"
                    class="w-full border border-stone-300 rounded-lg px-3 py-3 text-base" placeholder="Masukkan angka">
                <?php else: ?>
                  <label class="block text-sm text-stone-400 mb-1">Penyebut</label>
                  <input type="text" disabled class="w-full border border-stone-200 bg-stone-50 rounded-lg px-3 py-3 text-base text-stone-400" value="Tidak dipakai">
                <?php endif; ?>
              </div>
            </div>
            <p class="text-xs text-stone-500 mt-2">
              <?php if ($ind['tipe_data']==='persen'): ?>
                Contoh: 47 tepat waktu dari 52 hari &rarr; pembilang 47, penyebut 52.
              <?php elseif ($ind['tipe_data']==='rata_rata'): ?>
                Contoh: total skor kepuasan 225 dari 50 responden &rarr; pembilang 225, penyebut 50 (rata-rata 4,5).
              <?php elseif ($ind['tipe_data']==='jumlah'): ?>
                Contoh: 4 kali komplain / 16 konten.
              <?php else: ?>
                Nilai bulanan diisi apa adanya (contoh: omzet 94,4; food cost 36; pergantian 1).
              <?php endif; ?>
            </p>
            <?php if ($ex): ?>
              <p class="text-xs text-emerald-700 mt-1">Data tanggal ini sudah ada dan akan diperbarui jika disimpan.</p>
            <?php endif; ?>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>
    </div>

    <div class="mt-5 flex flex-col sm:flex-row gap-3">
      <button type="submit" class="bg-emerald-700 hover:bg-emerald-800 text-white font-semibold px-6 py-3 rounded-lg">Simpan Realisasi</button>
      <a href="<?php echo site_url('penilaian/detail/'.$selected['id'].'?periode='.urlencode(substr($tanggal,0,7))); ?>" class="px-6 py-3 rounded-lg border border-stone-300 text-stone-700 text-center">Lihat Hasil Penilaian</a>
    </div>
  <?php echo form_close(); ?>
</div>
<?php endif; ?>
