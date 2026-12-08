<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-3 mb-5">
  <div>
    <h1 class="text-xl font-bold text-stone-800">Dashboard KPI Cabang</h1>
    <p class="text-sm text-stone-500">Ringkasan kinerja Saung Injuk &middot; periode <?php echo html_escape($periode); ?></p>
  </div>
  <form method="get" action="<?php echo site_url('dashboard'); ?>" class="flex items-center gap-2">
    <label class="text-sm text-stone-600">Periode</label>
    <input type="month" name="periode" value="<?php echo html_escape($periode); ?>" class="border border-stone-300 rounded-lg px-3 py-2 text-sm">
    <button class="bg-emerald-700 text-white px-4 py-2 rounded-lg text-sm font-medium">Tampilkan</button>
  </form>
</div>

<div class="grid grid-cols-2 sm:grid-cols-4 gap-4 mb-5">
  <div class="bg-white border border-stone-200 rounded-xl p-4">
    <div class="text-xs text-stone-500 mb-1">Rata-rata Cabang (1-5)</div>
    <div class="text-2xl font-bold text-stone-800"><?php echo $avgCabang !== null ? number_format($avgCabang, 2, ',', '.') : '-'; ?></div>
  </div>
  <div class="bg-white border border-stone-200 rounded-xl p-4">
    <div class="text-xs text-stone-500 mb-1">Karyawan Dinilai</div>
    <div class="text-2xl font-bold text-stone-800"><?php echo (int)$countCabang; ?> <span class="text-sm font-normal text-stone-500">/ 30</span></div>
  </div>
  <div class="bg-white border border-stone-200 rounded-xl p-4">
    <div class="text-xs text-stone-500 mb-1">Rata-rata 29 Karyawan (skala 100)</div>
    <div class="text-2xl font-bold text-stone-800"><?php echo $avgSkala100Lainnya !== null ? number_format($avgSkala100Lainnya, 2, ',', '.') : '-'; ?></div>
    <div class="text-xs text-stone-400 mt-1">Dasar K4 Kepala Cabang</div>
  </div>
  <div class="bg-white border border-stone-200 rounded-xl p-4">
    <div class="text-xs text-stone-500 mb-1">Periode</div>
    <div class="text-2xl font-bold text-stone-800"><?php echo html_escape($periode); ?></div>
  </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-5 mb-5">
  <div class="bg-white border border-stone-200 rounded-xl p-4">
    <h2 class="font-semibold text-stone-800 mb-3">Rata-rata Nilai per Regu</h2>
    <canvas id="chartRegu" height="180"></canvas>
  </div>
  <div class="bg-white border border-stone-200 rounded-xl p-4">
    <h2 class="font-semibold text-stone-800 mb-3">Rata-rata Nilai per Jabatan</h2>
    <canvas id="chartJabatan" height="180"></canvas>
  </div>
</div>

<div class="bg-white border border-stone-200 rounded-xl p-4 mb-5">
  <h2 class="font-semibold text-stone-800 mb-3">Nilai per Karyawan</h2>
  <canvas id="chartKaryawan" height="120"></canvas>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-5 mb-5">
  <div class="bg-white border border-stone-200 rounded-xl p-4">
    <h2 class="font-semibold text-stone-800 mb-3">Rekap per Regu</h2>
    <div class="overflow-x-auto">
      <table class="w-full text-sm">
        <thead><tr class="text-left text-stone-500 border-b"><th class="py-2 pr-2">Regu</th><th class="py-2 pr-2">Anggota</th><th class="py-2 pr-2">Rata-rata</th><th class="py-2">Kategori</th></tr></thead>
        <tbody>
        <?php foreach ($rekapRegu as $r): ?>
          <tr class="border-b last:border-0">
            <td class="py-2 pr-2 font-medium"><?php echo html_escape($r['nama']); ?></td>
            <td class="py-2 pr-2"><?php echo count($r['anggota']); ?></td>
            <td class="py-2 pr-2"><?php echo $r['rata_rata_bulat']!==null?number_format($r['rata_rata_bulat'],2,',','.'):'-'; ?></td>
            <td class="py-2"><?php echo html_escape($r['kategori']); ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
  <div class="bg-white border border-stone-200 rounded-xl p-4">
    <h2 class="font-semibold text-stone-800 mb-3">Rekap per Jabatan</h2>
    <div class="overflow-x-auto">
      <table class="w-full text-sm">
        <thead><tr class="text-left text-stone-500 border-b"><th class="py-2 pr-2">Jabatan</th><th class="py-2 pr-2">Dinilai</th><th class="py-2 pr-2">Rata-rata</th><th class="py-2">Kategori</th></tr></thead>
        <tbody>
        <?php foreach ($rekapJabatan as $j): ?>
          <tr class="border-b last:border-0">
            <td class="py-2 pr-2 font-medium"><?php echo html_escape($j['nama']); ?></td>
            <td class="py-2 pr-2"><?php echo (int)$j['count']; ?></td>
            <td class="py-2 pr-2"><?php echo $j['rata_rata_bulat']!==null?number_format($j['rata_rata_bulat'],2,',','.'):'-'; ?></td>
            <td class="py-2"><?php echo html_escape($j['kategori']); ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<div class="bg-white border border-stone-200 rounded-xl p-4">
  <div class="flex items-center justify-between gap-2 mb-3">
    <h2 class="font-semibold text-stone-800">Peringkat Karyawan (periode <?php echo html_escape($periode); ?>)</h2>
    <a class="text-sm text-emerald-700 underline" href="<?php echo site_url('penilaian?periode='.urlencode($periode)); ?>">Buka rekap lengkap</a>
  </div>
  <div class="overflow-x-auto">
    <table class="w-full text-sm">
      <thead><tr class="text-left text-stone-500 border-b"><th class="py-2 pr-2">#</th><th class="py-2 pr-2">NIK</th><th class="py-2 pr-2">Nama</th><th class="py-2 pr-2">Jabatan</th><th class="py-2 pr-2">Nilai</th><th class="py-2 pr-2">Kategori</th><th class="py-2">Aksi</th></tr></thead>
      <tbody>
      <?php $no=1; foreach ($rows as $r): ?>
        <tr class="border-b last:border-0">
          <td class="py-2 pr-2 text-stone-500"><?php echo $no++; ?></td>
          <td class="py-2 pr-2 font-medium"><?php echo html_escape($r['nik']); ?></td>
          <td class="py-2 pr-2"><?php echo html_escape($r['nama']); ?></td>
          <td class="py-2 pr-2 text-stone-600"><?php echo html_escape($r['jabatan']); ?></td>
          <td class="py-2 pr-2 font-semibold"><?php echo $r['nilai']!==null?number_format($r['nilai'],2,',','.'):'-'; ?></td>
          <td class="py-2 pr-2"><?php echo html_escape($r['kategori']); ?></td>
          <td class="py-2"><a class="text-emerald-700 underline" href="<?php echo site_url('penilaian/detail/'.$r['id'].'?periode='.urlencode($periode)); ?>">Detail</a></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<script>
(function(){
  const opt = { responsive:true, scales:{ y:{ min:0, max:5, ticks:{stepSize:1} } }, plugins:{ legend:{display:false} } };
  new Chart(document.getElementById('chartRegu'), { type:'bar', data:{ labels: <?php echo json_encode($chartReguLabels); ?>, datasets:[{ data: <?php echo json_encode($chartReguValues); ?>, backgroundColor:'#059669' }] }, options: opt });
  new Chart(document.getElementById('chartJabatan'), { type:'bar', data:{ labels: <?php echo json_encode($chartJabatanLabels); ?>, datasets:[{ data: <?php echo json_encode($chartJabatanValues); ?>, backgroundColor:'#0f766e' }] }, options: opt });
  new Chart(document.getElementById('chartKaryawan'), { type:'bar', data:{ labels: <?php echo json_encode($chartKaryawanLabels); ?>, datasets:[{ label:'Nilai', data: <?php echo json_encode($chartKaryawanValues); ?>, backgroundColor:'#047857' }] }, options:{ responsive:true, scales:{ y:{ min:0, max:5, ticks:{stepSize:1} } }, plugins:{ legend:{display:false} } } });
})();
</script>
