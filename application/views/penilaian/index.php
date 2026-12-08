<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-3 mb-5">
  <div>
    <h1 class="text-xl font-bold text-stone-800">Rekap Penilaian KPI</h1>
    <p class="text-sm text-stone-500">Semua karyawan, diurutkan dari nilai tertinggi.</p>
  </div>
  <form method="get" action="<?php echo site_url('penilaian'); ?>" class="flex items-center gap-2">
    <label class="text-sm text-stone-600">Periode</label>
    <input type="month" name="periode" value="<?php echo html_escape($periode); ?>" class="border border-stone-300 rounded-lg px-3 py-2 text-sm">
    <button class="bg-emerald-700 text-white px-4 py-2 rounded-lg text-sm font-medium">Tampilkan</button>
  </form>
</div>

<div class="bg-white border border-stone-200 rounded-xl p-4">
  <div class="overflow-x-auto">
    <table class="w-full text-sm">
      <thead><tr class="text-left text-stone-500 border-b">
        <th class="py-2 pr-2">Peringkat</th><th class="py-2 pr-2">NIK</th><th class="py-2 pr-2">Nama</th><th class="py-2 pr-2">Jabatan</th><th class="py-2 pr-2">Regu</th><th class="py-2 pr-2">Nilai (1-5)</th><th class="py-2 pr-2">Skala 100</th><th class="py-2 pr-2">Kategori</th><th class="py-2">Aksi</th>
      </tr></thead>
      <tbody>
      <?php $no=1; foreach ($rows as $r): ?>
        <tr class="border-b last:border-0">
          <td class="py-2 pr-2 text-stone-500"><?php echo $no++; ?></td>
          <td class="py-2 pr-2 font-medium"><?php echo html_escape($r['nik']); ?></td>
          <td class="py-2 pr-2"><?php echo html_escape($r['nama']); ?></td>
          <td class="py-2 pr-2"><?php echo html_escape($r['jabatan']); ?></td>
          <td class="py-2 pr-2"><?php echo html_escape($r['regu'] ?: '-'); ?></td>
          <td class="py-2 pr-2 font-semibold"><?php echo $r['ada_data'] ? number_format($r['nilai_bulat'],2,',','.') : '-'; ?></td>
          <td class="py-2 pr-2"><?php echo $r['ada_data'] ? number_format($r['skala100'],2,',','.') : '-'; ?></td>
          <td class="py-2 pr-2">
            <?php
              $kat = $r['ada_data'] ? $r['kategori'] : 'Belum ada data';
              $cls = 'bg-stone-100 text-stone-700';
              if ($kat==='Sangat Baik') $cls='bg-emerald-100 text-emerald-800';
              elseif ($kat==='Baik') $cls='bg-green-100 text-green-800';
              elseif ($kat==='Cukup') $cls='bg-amber-100 text-amber-800';
              elseif ($kat==='Kurang') $cls='bg-orange-100 text-orange-800';
              elseif ($kat==='Sangat Kurang') $cls='bg-red-100 text-red-800';
            ?>
            <span class="badge <?php echo $cls; ?>"><?php echo html_escape($kat); ?></span>
          </td>
          <td class="py-2"><a class="text-emerald-700 underline" href="<?php echo site_url('penilaian/detail/'.$r['id'].'?periode='.urlencode($periode)); ?>">Detail</a></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
