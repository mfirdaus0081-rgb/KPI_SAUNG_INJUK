<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?php echo html_escape(isset($title) ? $title.' - KPI Saung Injuk' : 'KPI Saung Injuk'); ?></title>
  <script src="https://cdn.tailwindcss.com" onload="document.documentElement.classList.add('tw-ready')"></script>
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
  <script>
  // Render chart dengan fallback bila CDN Chart.js gagal dimuat (M-08/A-34).
  window.renderChart = function (canvasId, config) {
    var el = document.getElementById(canvasId);
    if (!el) return;
    if (typeof Chart === 'undefined') {
      el.style.display = 'none';
      var fallback = el.parentNode.querySelector('[data-chart-fallback]');
      if (fallback) fallback.classList.remove('hidden');
      return;
    }
    new Chart(el, config);
  };
  </script>
  <style>
    body { font-family: system-ui, -apple-system, Segoe UI, Roboto, sans-serif; }
    .badge { display:inline-block; padding:2px 10px; border-radius:9999px; font-size:12px; font-weight:600; }
    /* Fallback minimal bila CDN Tailwind gagal dimuat (M-08): halaman tetap terbaca. */
    html:not(.tw-ready) body { margin:0; background:#fafaf9; color:#292524; }
    html:not(.tw-ready) nav { background:#065f46; color:#fff; }
    html:not(.tw-ready) nav a, html:not(.tw-ready) nav button { color:#fff; }
    html:not(.tw-ready) main, html:not(.tw-ready) nav > div { max-width:72rem; margin:0 auto; padding:12px 16px; }
    html:not(.tw-ready) table { width:100%; border-collapse:collapse; }
    html:not(.tw-ready) th, html:not(.tw-ready) td { padding:6px 8px; text-align:left; border-bottom:1px solid #e7e5e4; }
    html:not(.tw-ready) input, html:not(.tw-ready) select, html:not(.tw-ready) textarea, html:not(.tw-ready) button { font:inherit; padding:6px; }
    html:not(.tw-ready) canvas { display:none; }
    [data-chart-fallback].hidden { display:none; }
  </style>
</head>
<body class="bg-stone-50 text-stone-800 min-h-screen">
<?php
  $role = $currentUser['role'];
  $nama = $currentUser['nama'];
  $seg1 = $this->uri->segment(1);
  $navBase = 'block rounded-md px-2 py-1 hover:bg-emerald-700/60 focus:outline-none focus:ring-2 focus:ring-emerald-300';
  $navAktif = 'bg-emerald-700/70 font-semibold';
  $navClass = function ($aktif) use ($navBase, $navAktif) {
      return $navBase . ($aktif ? ' ' . $navAktif : '');
  };
?>
  <nav class="bg-emerald-800 text-white">
    <div class="max-w-6xl mx-auto px-4 py-3 flex items-center justify-between gap-3">
      <div>
        <a href="<?php echo site_url('dashboard'); ?>" class="font-bold text-lg leading-tight">KPI Saung Injuk</a>
        <div class="text-emerald-200 text-xs">Penilaian Kinerja Karyawan</div>
      </div>
      <div class="flex items-center gap-3">
        <div class="text-right text-sm">
          <div class="font-medium"><?php echo html_escape($nama); ?></div>
          <div class="text-emerald-200 text-xs"><?php echo html_escape(ucwords(str_replace('_',' ', $role))); ?></div>
        </div>
        <button type="button" id="navToggle" class="sm:hidden border border-emerald-500 rounded-md px-3 py-2 text-lg leading-none"
          aria-controls="navMenu" aria-expanded="false" aria-label="Buka menu navigasi">&#9776;</button>
      </div>
    </div>
    <div id="navMenu" class="hidden sm:block bg-emerald-900/40 border-t border-emerald-700">
      <div class="max-w-6xl mx-auto px-4 py-2 flex flex-col sm:flex-row sm:flex-wrap items-stretch sm:items-center gap-x-4 gap-y-1 text-sm">
        <a class="<?php echo $navClass($seg1 === 'dashboard'); ?>" href="<?php echo site_url('dashboard'); ?>"<?php echo $seg1 === 'dashboard' ? ' aria-current="page"' : ''; ?>>Dashboard</a>
        <?php if ($role === 'kepala_cabang'): ?>
          <a class="<?php echo $navClass($seg1 === 'realisasi'); ?>" href="<?php echo site_url('realisasi'); ?>"<?php echo $seg1 === 'realisasi' ? ' aria-current="page"' : ''; ?>>Input Realisasi</a>
          <a class="<?php echo $navClass($seg1 === 'penilaian'); ?>" href="<?php echo site_url('penilaian'); ?>"<?php echo $seg1 === 'penilaian' ? ' aria-current="page"' : ''; ?>>Rekap Penilaian</a>
        <?php elseif ($role === 'pemilik'): ?>
          <a class="<?php echo $navClass($seg1 === 'penilaian'); ?>" href="<?php echo site_url('penilaian'); ?>"<?php echo $seg1 === 'penilaian' ? ' aria-current="page"' : ''; ?>>Rekap Penilaian</a>
          <a class="<?php echo $navClass($seg1 === 'pengesahan'); ?>" href="<?php echo site_url('pengesahan'); ?>"<?php echo $seg1 === 'pengesahan' ? ' aria-current="page"' : ''; ?>>Pengesahan</a>
        <?php else: ?>
          <a class="<?php echo $navClass($seg1 === 'penilaian'); ?>" href="<?php echo site_url('penilaian/detail/'.(int)$currentUser['karyawan_id']); ?>"<?php echo $seg1 === 'penilaian' ? ' aria-current="page"' : ''; ?>>Nilai Saya</a>
        <?php endif; ?>
        <a class="<?php echo $navClass($seg1 === 'ganti-password'); ?>" href="<?php echo site_url('ganti-password'); ?>"<?php echo $seg1 === 'ganti-password' ? ' aria-current="page"' : ''; ?>>Ganti Password</a>
        <?php echo form_open('logout', ['class' => 'sm:ml-auto']); ?>
          <button type="submit" class="<?php echo $navBase; ?> text-emerald-200 bg-transparent border-0 cursor-pointer w-full sm:w-auto text-left" aria-label="Keluar dari aplikasi">Keluar</button>
        <?php echo form_close(); ?>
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

  <script>
  (function () {
    var btn = document.getElementById('navToggle');
    var menu = document.getElementById('navMenu');
    if (btn && menu) {
      btn.addEventListener('click', function () {
        var terbuka = menu.classList.toggle('hidden');
        btn.setAttribute('aria-expanded', terbuka ? 'false' : 'true');
      });
    }
  })();
  </script>
<?php if (ENVIRONMENT === 'development' && $this->input->get('perf')): ?>
  <!-- PERF queries=<?php echo (int)$this->db->query_count; ?> render_ms=<?php echo number_format((microtime(true) - (float)$_SERVER['REQUEST_TIME_FLOAT']) * 1000, 1, '.', ''); ?> -->
<?php endif; ?>
</body>
</html>
