<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>404 — Page Not Found</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-50 text-slate-900 min-h-screen flex items-center justify-center p-4">
  <div class="max-w-md w-full bg-white rounded-2xl border border-slate-200 p-8 text-center shadow-sm">
    <p class="text-xs font-bold uppercase tracking-widest text-red-600">404 Not Found</p>
    <h1 class="mt-2 text-2xl font-extrabold text-slate-900"><?= esc($title ?? 'Page Not Found') ?></h1>
    <p class="mt-2 text-xs text-slate-500">Requested path: <code><?= esc($path ?? '') ?></code></p>
    <a href="<?= base_url() ?>" class="mt-6 inline-block px-5 py-2.5 rounded-xl bg-[#192244] text-white text-xs font-bold">
      Go Home
    </a>
  </div>
</body>
</html>
