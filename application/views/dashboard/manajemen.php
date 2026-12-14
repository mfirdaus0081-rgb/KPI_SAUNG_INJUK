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

<div class="flex flex-wrap items-center gap-2 mb-4 text-sm">
  <span class="badge <?php echo $this->kpi_service->kelasBadge($this->kpi_service->labelPeriode(!empty($periodeDisahkan))); ?>"><?php echo html_escape($this->kpi_service->labelPeriode(!empty($periodeDisahkan))); ?></span>
  <span class="text-stone-500">Periode <?php echo html_escape($periode); ?></span>
</div>

<?php if (empty($adaData)): ?>
  <div class="mb-5 p-4 rounded bg-stone-100 border border-stone-200 text-stone-700 text-sm">
    <strong>Belum ada data periode ini.</strong> Pilih periode lain atau minta Kepala Cabang mengisi realisasi.
  </div>
<?php endif; ?>

<div class="grid grid-cols-2 sm:grid-cols-4 gap-4 mb-5">
  <div class="bg-white border border-stone-200 rounded-xl p-4">
    <div class="text-xs text-stone-500 mb-1">Rata-rata Cabang (1-5)</div>
    <div class="text-2xl font-bold text-stone-800"><?php echo $avgCabang !== null ? number_format($avgCabang, 2, ',', '.') : '-'; ?></div>
    <div class="text-xs text-stone-400 mt-1"><?php echo (int)$countCabang; ?> dari <?php echo (int)$countTotal; ?> karyawan lengkap</div>
  </div>
  <div class="bg-white border border-stone-200 rounded-xl p-4">
    <div class="text-xs text-stone-500 mb-1">Karyawan Dinilai (lengkap)</div>
    <div class="text-2xl font-bold text-stone-800"><?php echo (int)$countCabang; ?> <span class="text-sm font-normal text-stone-500">/ <?php echo (int)$countTotal; ?></span></div>
    <div class="text-xs text-stone-400 mt-1"><?php echo (int)$countCabang; ?> dari <?php echo (int)$countTotal; ?> karyawan lengkap</div>
  </div>
  <div class="bg-white border border-stone-200 rounded-xl p-4">
    <div class="text-xs text-stone-500 mb-1">Rata-rata <?php echo (int)$avgSkala100Total; ?> Karyawan (skala 100)</div>
    <div class="text-2xl font-bold text-stone-800"><?php echo $avgSkala100Lainnya !== null ? number_format($avgSkala100Lainnya, 2, ',', '.') : '-'; ?></div>
    <div class="text-xs text-stone-400 mt-1">Dasar K4 Kepala Cabang &middot; <?php echo (int)$avgSkala100Count; ?> dari <?php echo (int)$avgSkala100Total; ?> karyawan lengkap</div>
  </div>
  <div class="bg-white border border-stone-200 rounded-xl p-4">
    <div class="text-xs text-stone-500 mb-1">Periode</div>
    <div class="text-2xl font-bold text-stone-800"><?php echo html_escape($periode); ?></div>
  </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-5 mb-5">
  <div class="bg-white border border-stone-200 rounded-xl p-4">
    <h2 class="font-semibold text-stone-800 mb-3">Rata-rata Nilai per Regu</h2>
    <?php if (empty($adaChartRegu)): ?><p class="text-sm text-stone-500 italic mb-2">Belum ada data periode ini.</p><?php endif; ?>
    <canvas id="chartRegu" height="180"></canvas>
    <p data-chart-fallback class="hidden text-sm text-stone-500 italic">Grafik tidak tersedia karena aset grafik gagal dimuat. Lihat tabel rekap di bawah.</p>
  </div>
  <div class="bg-white border border-stone-200 rounded-xl p-4">
    <h2 class="font-semibold text-stone-800 mb-3">Rata-rata Nilai per Jabatan</h2>
    <?php if (empty($adaChartJabatan)): ?><p class="text-sm text-stone-500 italic mb-2">Belum ada data periode ini.</p><?php endif; ?>
    <canvas id="chartJabatan" height="180"></canvas>
    <p data-chart-fallback class="hidden text-sm text-stone-500 italic">Grafik tidak tersedia karena aset grafik gagal dimuat. Lihat tabel rekap di bawah.</p>
  </div>
</div>

<div class="bg-white border border-stone-200 rounded-xl p-4 mb-5">
  <h2 class="font-semibold text-stone-800 mb-3">Nilai per Karyawan</h2>
  <?php if (empty($adaChartKaryawan)): ?><p class="text-sm text-stone-500 italic mb-2">Belum ada data periode ini.</p><?php endif; ?>
  <canvas id="chartKaryawan" height="120"></canvas>
  <p data-chart-fallback class="hidden text-sm text-stone-500 italic">Grafik tidak tersedia karena aset grafik gagal dimuat. Lihat tabel peringkat di bawah.</p>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-5 mb-5">
  <div class="bg-white border border-stone-200 rounded-xl p-4">
    <h2 class="font-semibold text-stone-800 mb-3">Rekap per Regu</h2>
    <div class="overflow-x-auto max-h-[60vh] overflow-y-auto">
      <table class="w-full text-sm">
        <thead><tr class="text-left text-stone-500 border-b"><th class="py-2 pr-2 sticky top-0 bg-white">Regu</th><th class="py-2 pr-2 sticky top-0 bg-white">Lengkap</th><th class="py-2 pr-2 sticky top-0 bg-white">Rata-rata</th><th class="py-2 sticky top-0 bg-white">Kategori</th></tr></thead>
        <tbody>
        <?php foreach ($rekapRegu as $r): ?>
          <tr class="border-b last:border-0">
            <td class="py-2 pr-2 font-medium"><?php echo html_escape($r['nama']); ?></td>
            <td class="py-2 pr-2"><?php echo (int)$r['count']; ?> / <?php echo (int)$r['jumlah_anggota']; ?></td>
            <td class="py-2 pr-2"><?php echo $this->kpi_service->fmt($r['rata_rata_bulat'],2); ?></td>
            <td class="py-2"><?php echo html_escape($r['kategori']); ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
  <div class="bg-white border border-stone-200 rounded-xl p-4">
    <h2 class="font-semibold text-stone-800 mb-3">Rekap per Jabatan</h2>
    <div class="overflow-x-auto max-h-[60vh] overflow-y-auto">
      <table class="w-full text-sm">
        <thead><tr class="text-left text-stone-500 border-b"><th class="py-2 pr-2 sticky top-0 bg-white">Jabatan</th><th class="py-2 pr-2 sticky top-0 bg-white">Dinilai</th><th class="py-2 pr-2 sticky top-0 bg-white">Rata-rata</th><th class="py-2 sticky top-0 bg-white">Kategori</th></tr></thead>
        <tbody>
        <?php foreach ($rekapJabatan as $j): ?>
          <tr class="border-b last:border-0">
            <td class="py-2 pr-2 font-medium"><?php echo html_escape($j['nama']); ?></td>
            <td class="py-2 pr-2"><?php echo (int)$j['count']; ?> / <?php echo (int)$j['jumlah']; ?></td>
            <td class="py-2 pr-2"><?php echo $this->kpi_service->fmt($j['rata_rata_bulat'],2); ?></td>
            <td class="py-2"><?php echo html_escape($j['kategori']); ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<div class="bg-white border border-stone-200 rounded-xl p-4">
  <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
      <h2 class="font-semibold text-stone-800">Peringkat Karyawan (periode <?php echo html_escape($periode); ?>)</h2>
    <a class="text-sm text-emerald-700 underline" href="<?php echo site_url('penilaian?periode='.urlencode($periode)); ?>">Buka rekap lengkap</a>
  </div>

  <?php if (empty($adaData)): ?>
    <p class="text-sm text-stone-500 italic">Belum ada data periode ini.</p>
  <?php else: ?>
    <!-- Kartu ringkas untuk HP (M-05) -->
    <div class="sm:hidden space-y-2">
      <?php $no=1; foreach ($rows as $r): $label = $r['lengkap'] ? $r['kategori'] : (!empty($r['ada_data']) ? 'Belum lengkap (' . (int)$r['kpi_terisi'] . ' dari ' . (int)$r['kpi_total'] . ' KPI)' : 'Belum ada data'); ?>
        <div class="border border-stone-200 rounded-lg p-3">
          <div class="flex items-start justify-between gap-2">
            <div class="min-w-0">
              <div class="font-medium truncate"><?php echo (int)$no; ?>. <?php echo html_escape($r['nama']); ?></div>
              <div class="text-xs text-stone-500"><?php echo html_escape($r['nik'].' · '.$r['jabatan']); ?></div>
            </div>
            <div class="text-right">
              <div class="font-semibold"><?php echo $r['nilai']!==null?$this->kpi_service->fmt($r['nilai'],2):'-'; ?></div>
              <div class="text-xs text-stone-500">nilai 1-5</div>
            </div>
          </div>
          <div class="flex items-center justify-between gap-2 mt-2">
            <span class="badge <?php echo $this->kpi_service->kelasBadge($label); ?>"><?php echo html_escape($label); ?></span>
            <a class="text-emerald-700 underline text-sm" href="<?php echo site_url('penilaian/detail/'.$r['id'].'?periode='.urlencode($periode)); ?>">Detail</a>
          </div>
        </div>
      <?php $no++; endforeach; ?>
    </div>

    <div class="hidden sm:block overflow-x-auto max-h-[70vh] overflow-y-auto">
      <table class="w-full text-sm">
        <thead><tr class="text-left text-stone-500 border-b"><th class="py-2 pr-2 sticky top-0 bg-white">#</th><th class="py-2 pr-2 sticky top-0 bg-white">NIK</th><th class="py-2 pr-2 sticky top-0 bg-white">Nama</th><th class="py-2 pr-2 sticky top-0 bg-white">Jabatan</th><th class="py-2 pr-2 sticky top-0 bg-white">Nilai</th><th class="py-2 pr-2 sticky top-0 bg-white">Kategori / Status</th><th class="py-2 sticky top-0 bg-white">Aksi</th></tr></thead>
        <tbody>
        <?php $no=1; foreach ($rows as $r): ?>
          <tr class="border-b last:border-0">
            <td class="py-2 pr-2 text-stone-500"><?php echo $no++; ?></td>
            <td class="py-2 pr-2 font-medium"><?php echo html_escape($r['nik']); ?></td>
            <td class="py-2 pr-2"><?php echo html_escape($r['nama']); ?></td>
            <td class="py-2 pr-2 text-stone-600"><?php echo html_escape($r['jabatan']); ?></td>
            <td class="py-2 pr-2 font-semibold"><?php echo $r['nilai']!==null?$this->kpi_service->fmt($r['nilai'],2):'-'; ?></td>
            <td class="py-2 pr-2">
              <?php
                if ($r['lengkap']) {
                    $kat = $r['kategori'];
                } elseif ($r['ada_data']) {
                    $kat = 'Belum lengkap (' . (int)$r['kpi_terisi'] . ' dari ' . (int)$r['kpi_total'] . ' KPI)';
                } else {
                    $kat = 'Belum ada data';
                }
              ?>
              <span class="badge <?php echo $this->kpi_service->kelasBadge($kat); ?>"><?php echo html_escape($kat); ?></span>
            </td>
            <td class="py-2"><a class="text-emerald-700 underline" href="<?php echo site_url('penilaian/detail/'.$r['id'].'?periode='.urlencode($periode)); ?>">Detail</a></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<script>
(function(){
  const opt = { responsive:true, scales:{ y:{ min:0, max:5, ticks:{stepSize:1} } }, plugins:{ legend:{display:false} } };
  renderChart('chartRegu', { type:'bar', data:{ labels: <?php echo json_encode($chartReguLabels); ?>, datasets:[{ data: <?php echo json_encode($chartReguValues); ?>, backgroundColor:'#059669' }] }, options: opt });
  renderChart('chartJabatan', { type:'bar', data:{ labels: <?php echo json_encode($chartJabatanLabels); ?>, datasets:[{ data: <?php echo json_encode($chartJabatanValues); ?>, backgroundColor:'#0f766e' }] }, options: opt });
  renderChart('chartKaryawan', { type:'bar', data:{ labels: <?php echo json_encode($chartKaryawanLabels); ?>, datasets:[{ label:'Nilai', data: <?php echo json_encode($chartKaryawanValues); ?>, backgroundColor:'#047857' }] }, options:{ responsive:true, scales:{ y:{ min:0, max:5, ticks:{stepSize:1} } }, plugins:{ legend:{display:false} } } });
})();
</script>
