<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Login - KPI Saung Injuk</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <style>body{font-family:system-ui,-apple-system,Segoe UI,Roboto,sans-serif;}</style>
</head>
<body class="bg-stone-100 min-h-screen flex items-center justify-center px-4">
  <div class="w-full max-w-md">
    <div class="text-center mb-6">
      <div class="inline-flex items-center justify-center w-14 h-14 rounded-full bg-emerald-700 text-white text-xl font-bold mb-3">SI</div>
      <h1 class="text-2xl font-bold text-stone-800">KPI Saung Injuk</h1>
      <p class="text-stone-500 text-sm mt-1">Sistem Penilaian Kinerja Karyawan</p>
    </div>

    <div class="bg-white rounded-xl shadow-sm border border-stone-200 p-6">
      <h2 class="font-semibold text-lg mb-4 text-stone-800">Masuk</h2>

      <?php if (!empty($error)): ?>
        <div class="mb-4 p-3 rounded bg-red-50 border border-red-200 text-red-700 text-sm"><?php echo html_escape($error); ?></div>
      <?php endif; ?>
      <?php if (validation_errors()): ?>
        <div class="mb-4 p-3 rounded bg-red-50 border border-red-200 text-red-700 text-sm"><?php echo validation_errors('<div>','</div>'); ?></div>
      <?php endif; ?>

      <?php echo form_open('login', ['autocomplete' => 'on']); ?>
        <label class="block text-sm font-medium text-stone-700 mb-1">Username (NIK)</label>
        <input type="text" name="username" value="<?php echo html_escape(set_value('username')); ?>" required
          class="w-full border border-stone-300 rounded-lg px-3 py-3 text-base mb-4 focus:outline-none focus:ring-2 focus:ring-emerald-600"
          placeholder="Contoh: SI-001 atau pemilik" autocomplete="username" autofocus>

        <label class="block text-sm font-medium text-stone-700 mb-1">Password</label>
        <input type="password" name="password" required
          class="w-full border border-stone-300 rounded-lg px-3 py-3 text-base mb-5 focus:outline-none focus:ring-2 focus:ring-emerald-600"
          placeholder="Masukkan password" autocomplete="current-password">

        <button type="submit" class="w-full bg-emerald-700 hover:bg-emerald-800 text-white font-semibold py-3 rounded-lg text-base">Masuk</button>
      <?php echo form_close(); ?>
    </div>

    <p class="text-center text-xs text-stone-500 mt-4">Gunakan NIK Anda (mis. SI-001). Akun pemilik: <span class="font-medium">pemilik</span>.</p>
  </div>
</body>
</html>
