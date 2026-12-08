<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-3 mb-5">
  <div>
    <h1 class="text-xl font-bold text-stone-800">Dashboard Saya</h1>
    <p class="text-sm text-stone-500"><?php echo html_escape($karyawan['nama']); ?> (<?php echo html_escape($karyawan['nik']); ?>) &middot; <?php echo html_escape($karyawan['jabatan_nama']); ?></p>
  </div>
  <form method="get" action="<?php echo site_url('dashboard'); ?>" class="flex items-center gap-2">
    <label class="text-sm text-stone-600">Periode</label>
    <input type="month" name="periode" value="<?php echo html_escape($periode); ?>" class="border border-stone-300 rounded-lg px-3 py-2 text-sm">
    <button class="bg-emerald-700 text-white px-4 py-2 rounded-lg text-sm font-medium">Tampilkan</button>
  </form>
</div>

<div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-5">
  <div class="bg-white border border-stone-200 rounded-xl p-4">
    <div class="text-xs text-stone-500 mb-1">Nilai Akhir (1-5)</div>
    <div class="text-2xl font-bold text-stone-800"><?php echo $hasil['ada_data'] ? number_format($hasil['nilai_akhir_bulat'], 2, ',', '.') : '-'; ?></div>
    <div class="text-sm mt-1"><?php echo html_escape($hasil['ada_data'] ? $hasil['kategori'] : 'Belum ada data'); ?></div>
  </div>
  <div class="bg-white border border-stone-200 rounded-xl p-4">
    <div class="text-xs text-stone-500 mb-1">Nilai Skala 100</div>
    <div class="text-2xl font-bold text-stone-800"><?php echo $hasil['ada_data'] ? number_format($hasil['nilai_skala_100'], 2, ',', '.') : '-'; ?></div>
    <div class="text-sm text-stone-500 mt-1">Periode <?php echo html_escape($periode); ?></div>
  </div>
  <div class="bg-white border border-stone-200 rounded-xl p-4">
    <div class="text-xs text-stone-500 mb-1">Rata-rata Regu</div>
    <?php if ($rataRegu): ?>
      <div class="text-2xl font-bold text-stone-800"><?php echo $rataRegu['rata_rata_bulat'] !== null ? number_format($rataRegu['rata_rata_bulat'], 2, ',', '.') : '-'; ?></div>
      <div class="text-sm text-stone-500 mt-1"><?php echo html_escape($rataRegu['nama']); ?><?php if($rataRegu['rata_rata_bulat']!==null) echo ' &middot; '.html_escape($rataRegu['kategori']); ?></div>
    <?php else: ?>
      <div class="text-2xl font-bold text-stone-800">-</div>
      <div class="text-sm text-stone-500 mt-1">Tidak masuk regu</div>
    <?php endif; ?>
  </div>
</div>

<?php if ($hasil['sementara']): ?>
  <div class="mb-4 p-3 rounded bg-amber-50 border border-amber-200 text-amber-800 text-sm">Nilai bersifat <strong>Sementara</strong> (dihitung dari data awal bulan sampai tanggal yang dipilih). Di awal bulan, KPI komplain/selisih kas bisa terlihat terlalu bagus.</div>
<?php endif; ?>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
  <div class="bg-white border border-stone-200 rounded-xl p-4">
    <h2 class="font-semibold text-stone-800 mb-3">Tren Nilai per Bulan</h2>
    <canvas id="trenChart" height="180"></canvas>
  </div>
  <div class="bg-white border border-stone-200 rounded-xl p-4">
    <h2 class="font-semibold text-stone-800 mb-3">Rincian KPI (<?php echo html_escape($periode); ?>)</h2>
    <div class="overflow-x-auto">
      <table class="w-full text-sm">
        <thead><tr class="text-left text-stone-500 border-b">
          <th class="py-2 pr-2">KPI</th><th class="py-2 pr-2">Realisasi</th><th class="py-2 pr-2">Capaian</th><th class="py-2 pr-2">Skor</th><th class="py-2">Bobot</th>
        </tr></thead>
        <tbody>
        <?php foreach ($hasil['indikator'] as $ind): ?>
          <tr class="border-b last:border-0">
            <td class="py-2 pr-2"><div class="font-medium text-stone-800"><?php echo html_escape($ind['kode']); ?></div><div class="text-xs text-stone-500"><?php echo html_escape($ind['nama']); ?></div></td>
            <td class="py-2 pr-2"><?php echo $ind['realisasi']===null?'-':number_format($ind['realisasi'],2,',','.'); ?> <span class="text-xs text-stone-400"><?php echo html_escape($ind['satuan']); ?></span></td>
            <td class="py-2 pr-2"><?php echo $ind['capaian']===null?'-':number_format($ind['capaian'],2,',','.').'%'; ?></td>
            <td class="py-2 pr-2"><?php echo $ind['realisasi']===null?'-':html_escape($ind['skor']); ?></td>
            <td class="py-2"><?php echo number_format($ind['bobot'],0); ?>%</td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <div class="mt-3 text-sm"><a class="text-emerald-700 underline" href="<?php echo site_url('penilaian/detail/'.$karyawan['id'].'?periode='.urlencode($periode)); ?>">Lihat detail &amp; feedback</a></div>
  </div>
</div>

<script>
(function(){
  const labels = <?php echo json_encode(array_column($tren, 'periode')); ?>;
  const values = <?php echo json_encode(array_map(function($t){ return $t['nilai']; }, $tren)); ?>;
  new Chart(document.getElementById('trenChart'), {
    type: 'line',
    data: { labels: labels, datasets: [{ label: 'Nilai Akhir (1-5)', data: values, borderColor: '#047857', backgroundColor: 'rgba(4,120,87,0.1)', tension: 0.2, spanGaps: true }] },
    options: { responsive: true, scales: { y: { min: 0, max: 5, ticks: { stepSize: 1 } } } }
  });
})();
</script>
