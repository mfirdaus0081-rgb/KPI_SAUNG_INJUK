<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?php echo html_escape(isset($title) ? $title.' - KPI Saung Injuk' : 'KPI Saung Injuk'); ?></title>
  <script src="https://cdn.tailwindcss.com"></script>
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
  <style>
    body { font-family: system-ui, -apple-system, Segoe UI, Roboto, sans-serif; }
    .badge { display:inline-block; padding:2px 10px; border-radius:9999px; font-size:12px; font-weight:600; }
  </style>
</head>
<body class="bg-stone-50 text-stone-800 min-h-screen">
<?php $role = $currentUser['role']; $nama = $currentUser['nama']; ?>
  <nav class="bg-emerald-800 text-white">
    <div class="max-w-6xl mx-auto px-4 py-3 flex items-center justify-between gap-3">
      <div>
        <a href="<?php echo site_url('dashboard'); ?>" class="font-bold text-lg leading-tight">KPI Saung Injuk</a>
        <div class="text-emerald-200 text-xs">Penilaian Kinerja Karyawan</div>
      </div>
      <div class="text-right text-sm">
        <div class="font-medium"><?php echo html_escape($nama); ?></div>
        <div class="text-emerald-200 text-xs"><?php echo html_escape(ucwords(str_replace('_',' ', $role))); ?></div>
      </div>
    </div>
    <div class="bg-emerald-900/40 border-t border-emerald-700">
      <div class="max-w-6xl mx-auto px-4 py-2 flex flex-wrap gap-x-4 gap-y-1 text-sm">
        <a class="hover:underline py-1" href="<?php echo site_url('dashboard'); ?>">Dashboard</a>
        <?php if ($role === 'kepala_cabang'): ?>
          <a class="hover:underline py-1" href="<?php echo site_url('realisasi'); ?>">Input Realisasi</a>
          <a class="hover:underline py-1" href="<?php echo site_url('penilaian'); ?>">Rekap Penilaian</a>
        <?php elseif ($role === 'pemilik'): ?>
          <a class="hover:underline py-1" href="<?php echo site_url('penilaian'); ?>">Rekap Penilaian</a>
          <a class="hover:underline py-1" href="<?php echo site_url('pengesahan'); ?>">Pengesahan</a>
        <?php else: ?>
          <a class="hover:underline py-1" href="<?php echo site_url('penilaian/detail/'.(int)$currentUser['karyawan_id']); ?>">Nilai Saya</a>
        <?php endif; ?>
        <a class="hover:underline py-1" href="<?php echo site_url('ganti-password'); ?>">Ganti Password</a>
        <a class="hover:underline py-1 ml-auto text-emerald-200" href="<?php echo site_url('logout'); ?>">Keluar</a>
      </div>
    </div>
  </nav>

  <main class="max-w-6xl mx-auto px-4 py-5">
    <?php if ($this->session->flashdata('success')): ?>
      <div class="mb-4 p-3 rounded bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm"><?php echo html_escape($this->session->flashdata('success')); ?></div>
    <?php endif; ?>
    <?php if ($this->session->flashdata('error')): ?>
      <div class="mb-4 p-3 rounded bg-red-50 border border-red-200 text-red-800 text-sm"><?php echo html_escape($this->session->flashdata('error')); ?></div>
    <?php endif; ?>
    <?php if (validation_errors()): ?>
      <div class="mb-4 p-3 rounded bg-red-50 border border-red-200 text-red-800 text-sm"><?php echo validation_errors('<div>','</div>'); ?></div>
    <?php endif; ?>

    <?php $this->load->view($contentView); ?>
  </main>

  <footer class="max-w-6xl mx-auto px-4 py-6 text-xs text-stone-500">
    &copy; <?php echo date('Y'); ?> Rumah Makan Saung Injuk &middot; Sistem KPI
  </footer>
</body>
</html>
