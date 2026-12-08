<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<div class="max-w-lg">
  <h1 class="text-xl font-bold text-stone-800 mb-1">Ganti Password</h1>
  <p class="text-sm text-stone-500 mb-4">Ubah password akun Anda.</p>

  <?php if (!empty($error)): ?>
    <div class="mb-4 p-3 rounded bg-red-50 border border-red-200 text-red-700 text-sm"><?php echo html_escape($error); ?></div>
  <?php endif; ?>
  <?php if (!empty($success)): ?>
    <div class="mb-4 p-3 rounded bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm"><?php echo html_escape($success); ?></div>
  <?php endif; ?>

  <div class="bg-white border border-stone-200 rounded-xl p-5">
    <?php echo form_open('ganti-password'); ?>
      <label class="block text-sm font-medium text-stone-700 mb-1">Password lama</label>
      <input type="password" name="password_lama" required class="w-full border border-stone-300 rounded-lg px-3 py-3 text-base mb-4 focus:outline-none focus:ring-2 focus:ring-emerald-600" autocomplete="current-password">

      <label class="block text-sm font-medium text-stone-700 mb-1">Password baru</label>
      <input type="password" name="password_baru" required minlength="6" class="w-full border border-stone-300 rounded-lg px-3 py-3 text-base mb-4 focus:outline-none focus:ring-2 focus:ring-emerald-600" autocomplete="new-password">
      <p class="text-xs text-stone-500 -mt-3 mb-4">Minimal 6 karakter.</p>

      <label class="block text-sm font-medium text-stone-700 mb-1">Konfirmasi password baru</label>
      <input type="password" name="password_konfirmasi" required class="w-full border border-stone-300 rounded-lg px-3 py-3 text-base mb-5 focus:outline-none focus:ring-2 focus:ring-emerald-600" autocomplete="new-password">

      <button type="submit" class="w-full sm:w-auto bg-emerald-700 hover:bg-emerald-800 text-white font-semibold px-6 py-3 rounded-lg">Simpan Password</button>
    <?php echo form_close(); ?>
  </div>
</div>
