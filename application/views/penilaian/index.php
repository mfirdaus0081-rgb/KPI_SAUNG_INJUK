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

<div class="flex flex-wrap items-center gap-2 mb-4 text-sm">
  <span class="badge <?php echo $this->kpi_service->kelasBadge($this->kpi_service->labelPeriode(!empty($periodeDisahkan))); ?>"><?php echo html_escape($this->kpi_service->labelPeriode(!empty($periodeDisahkan))); ?></span>
  <span class="text-stone-500">Periode <?php echo html_escape($periode); ?></span>
</div>

<div class="bg-white border border-stone-200 rounded-xl p-4">
  <?php if (empty($adaData)): ?>
    <div class="py-8 text-center">
      <p class="text-sm text-stone-500"><strong>Belum ada data periode ini.</strong> Pilih periode lain atau minta Kepala Cabang mengisi realisasi.</p>
    </div>
  <?php else: ?>
    <!-- Kartu ringkas untuk HP (M-05) -->
    <div class="sm:hidden space-y-2">
      <?php $no=1; foreach ($rows as $r): $label = $r['lengkap'] ? $r['kategori'] : (!empty($r['ada_data']) ? 'Belum lengkap (' . (int)$r['kpi_terisi'] . ' dari ' . (int)$r['kpi_total'] . ' KPI)' : 'Belum ada data'); ?>
        <div class="border border-stone-200 rounded-lg p-3">
          <div class="flex items-start justify-between gap-2">
            <div class="min-w-0">
              <div class="font-medium truncate"><?php echo (int)$no; ?>. <?php echo html_escape($r['nama']); ?></div>
              <div class="text-xs text-stone-500"><?php echo html_escape($r['nik'].' · '.$r['jabatan'].($r['regu'] ? ' · '.$r['regu'] : '')); ?></div>
            </div>
            <div class="text-right whitespace-nowrap">
              <div class="font-semibold"><?php echo $r['lengkap'] ? $this->kpi_service->fmt($r['nilai_bulat'],2) : '-'; ?></div>
              <div class="text-xs text-stone-500"><?php echo $r['lengkap'] ? $this->kpi_service->fmt($r['skala100'],2).' / 100' : 'nilai 1-5'; ?></div>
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
        <thead><tr class="text-left text-stone-500 border-b">
          <th class="py-2 pr-2 sticky top-0 bg-white">Peringkat</th><th class="py-2 pr-2 sticky top-0 bg-white">NIK</th><th class="py-2 pr-2 sticky top-0 bg-white">Nama</th><th class="py-2 pr-2 sticky top-0 bg-white">Jabatan</th><th class="py-2 pr-2 sticky top-0 bg-white">Regu</th><th class="py-2 pr-2 sticky top-0 bg-white">Nilai (1-5)</th><th class="py-2 pr-2 sticky top-0 bg-white">Skala 100</th><th class="py-2 pr-2 sticky top-0 bg-white">Kategori / Status</th><th class="py-2 sticky top-0 bg-white">Aksi</th>
        </tr></thead>
        <tbody>
        <?php $no=1; foreach ($rows as $r): ?>
          <tr class="border-b last:border-0">
            <td class="py-2 pr-2 text-stone-500"><?php echo $no++; ?></td>
            <td class="py-2 pr-2 font-medium"><?php echo html_escape($r['nik']); ?></td>
            <td class="py-2 pr-2"><?php echo html_escape($r['nama']); ?></td>
            <td class="py-2 pr-2"><?php echo html_escape($r['jabatan']); ?></td>
            <td class="py-2 pr-2"><?php echo html_escape($r['regu'] ?: '-'); ?></td>
            <td class="py-2 pr-2 font-semibold"><?php echo $r['lengkap'] ? $this->kpi_service->fmt($r['nilai_bulat'],2) : '-'; ?></td>
            <td class="py-2 pr-2"><?php echo $r['lengkap'] ? $this->kpi_service->fmt($r['skala100'],2) : '-'; ?></td>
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
