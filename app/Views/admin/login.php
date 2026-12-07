<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= esc($metaTitle ?? 'Sign In — Certificate Studio') ?></title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="stylesheet" href="<?= base_url('assets/app.css') ?>">
</head>
<body class="bg-slate-100 min-h-screen flex items-center justify-center p-4 antialiased">
  <div class="w-full max-w-md bg-white rounded-2xl border border-slate-200 shadow-xl overflow-hidden">
    <div class="bg-[#192244] px-6 py-7 text-white text-center">
      <div class="mx-auto size-12 rounded-2xl bg-emerald-500/20 text-emerald-300 grid place-items-center border border-emerald-400/30">
        <?= svg_icon('award', 'w-6 h-6') ?>
      </div>
      <h1 class="mt-3 text-xl font-bold font-display"><?= esc($settings['org_name'] ?? 'Certificate Studio') ?></h1>
      <p class="mt-1 text-xs text-slate-300">Multi-Program Certificate Generation &amp; Distribution</p>
    </div>

    <div class="p-6 sm:p-7 space-y-5">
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

      <form action="<?= base_url('login') ?>" method="POST" class="space-y-4">
        <?= csrf_field() ?>
        <div>
          <label for="username" class="block text-xs font-bold uppercase tracking-wider text-slate-600">Username</label>
          <input
            type="text"
            id="username"
            name="username"
            required
            autofocus
            placeholder="Enter username"
            class="mt-1.5 w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm focus:outline-none focus:border-emerald-600 focus:ring-1 focus:ring-emerald-600"
          >
        </div>

        <div>
          <div class="flex items-center justify-between">
            <label for="password" class="block text-xs font-bold uppercase tracking-wider text-slate-600">Password</label>
            <a href="<?= base_url('forgot-password') ?>" class="text-xs font-semibold text-blue-600 hover:underline">Forgot password?</a>
          </div>
          <input
            type="password"
            id="password"
            name="password"
            required
            placeholder="••••••••"
            class="mt-1.5 w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm focus:outline-none focus:border-emerald-600 focus:ring-1 focus:ring-emerald-600"
          >
        </div>

        <button
          type="submit"
          class="w-full py-2.5 rounded-xl bg-[#192244] hover:bg-slate-800 text-white text-sm font-bold shadow transition cursor-pointer"
        >
          Sign In to Admin Studio
        </button>
      </form>

      <div class="pt-3 border-t border-slate-100 flex items-center justify-center text-xs text-slate-500">
        <a href="<?= base_url() ?>" class="text-blue-600 font-semibold hover:underline inline-flex items-center gap-1">
          <?= svg_icon('shield', 'w-3.5 h-3.5') ?> Public Verification
        </a>
      </div>
    </div>
  </div>
</body>
</html>
