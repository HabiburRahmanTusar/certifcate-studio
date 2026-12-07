<?php
$token = trim((string)($token ?? ''));
$tokenValid = !empty($tokenValid);
$email = trim((string)($email ?? ''));
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= esc($metaTitle ?? 'Reset Password — Certificate Studio') ?></title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="stylesheet" href="<?= base_url('assets/app.css') ?>">
</head>
<body class="bg-slate-100 min-h-screen flex items-center justify-center p-4 antialiased">
  <div class="w-full max-w-md bg-white rounded-2xl border border-slate-200 shadow-xl overflow-hidden">
    <div class="bg-[#192244] px-6 py-7 text-white text-center">
      <div class="mx-auto size-12 rounded-2xl bg-emerald-500/20 text-emerald-300 grid place-items-center border border-emerald-400/30">
        <?= svg_icon('lock', 'w-6 h-6') ?>
      </div>
      <h1 class="mt-3 text-xl font-bold font-display">Reset Admin Password</h1>
      <p class="mt-1 text-xs text-slate-300">Verify with your Gmail link or 6-digit OTP code</p>
    </div>

    <div class="p-6 sm:p-7 space-y-5">
      <?php if ($token !== '' && !$tokenValid): ?>
        <div class="rounded-xl bg-red-50 border border-red-200 px-3.5 py-2.5 text-xs font-semibold text-red-700">
          This reset link is invalid or has expired. Please request a new reset email or enter your 6-digit code below.
        </div>
      <?php elseif ($token !== '' && $tokenValid): ?>
        <div class="rounded-xl bg-emerald-50 border border-emerald-200 px-3.5 py-2.5 text-xs font-semibold text-emerald-700">
          Reset link verified<?= $email !== '' ? ' for ' . esc($email) : '' ?>. Enter your new password below.
        </div>
      <?php endif; ?>

      <?php if (!empty($error)): ?>
        <div class="rounded-xl bg-red-50 border border-red-200 px-3.5 py-2.5 text-xs font-semibold text-red-700">
          <?= esc($error) ?>
        </div>
      <?php endif; ?>

      <?php if (!empty($success)): ?>
        <div class="rounded-xl bg-emerald-50 border border-emerald-200 px-3.5 py-2.5 text-xs font-semibold text-emerald-700">
          <?= esc($success) ?>
        </div>
      <?php endif; ?>

      <form action="<?= base_url('reset-password') ?>" method="POST" class="space-y-4">
        <?= csrf_field() ?>
        <?php if ($token !== '' && $tokenValid): ?>
          <input type="hidden" name="token" value="<?= esc($token) ?>">
        <?php else: ?>
          <div>
            <label for="email" class="block text-xs font-bold uppercase tracking-wider text-slate-600">Recovery Gmail Address</label>
            <input
              type="email"
              id="email"
              name="email"
              value="<?= esc($email) ?>"
              required
              placeholder="yourname@gmail.com"
              class="mt-1.5 w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm focus:outline-none focus:border-emerald-600 focus:ring-1 focus:ring-emerald-600"
            >
          </div>

          <div>
            <label for="code" class="block text-xs font-bold uppercase tracking-wider text-slate-600">6-Digit Gmail Code</label>
            <input
              type="text"
              id="code"
              name="code"
              inputmode="numeric"
              maxlength="6"
              required
              placeholder="123456"
              class="mt-1.5 w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm font-mono font-bold tracking-widest text-center focus:outline-none focus:border-emerald-600 focus:ring-1 focus:ring-emerald-600"
            >
          </div>
        <?php endif; ?>

        <div>
          <label for="new_password" class="block text-xs font-bold uppercase tracking-wider text-slate-600">New Password (min 6 chars)</label>
          <input
            type="password"
            id="new_password"
            name="new_password"
            required
            minlength="6"
            placeholder="••••••••"
            class="mt-1.5 w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm focus:outline-none focus:border-emerald-600 focus:ring-1 focus:ring-emerald-600"
          >
        </div>

        <div>
          <label for="confirm_password" class="block text-xs font-bold uppercase tracking-wider text-slate-600">Confirm New Password</label>
          <input
            type="password"
            id="confirm_password"
            name="confirm_password"
            required
            minlength="6"
            placeholder="••••••••"
            class="mt-1.5 w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm focus:outline-none focus:border-emerald-600 focus:ring-1 focus:ring-emerald-600"
          >
        </div>

        <button
          type="submit"
          class="w-full py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-bold shadow transition cursor-pointer"
        >
          Reset Password
        </button>
      </form>

      <div class="pt-3 border-t border-slate-100 flex items-center justify-between text-xs text-slate-500">
        <a href="<?= base_url('forgot-password') ?>" class="text-blue-600 font-semibold hover:underline">
          Resend Gmail code
        </a>
        <a href="<?= base_url('login') ?>" class="text-slate-600 font-semibold hover:underline inline-flex items-center gap-1">
          <?= svg_icon('arrow-left', 'w-3.5 h-3.5') ?> Back to Sign In
        </a>
      </div>
    </div>
  </div>
</body>
</html>
