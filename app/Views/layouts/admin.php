<?php
$user = App\Core\Auth::user();
$successMsg = get_flash('success');
$errorMsg   = get_flash('error');
$activeNav  = $activeNav ?? 'dashboard';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= esc($metaTitle ?? 'Certificate Studio Admin') ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Sora:wght@600;700;800&display=swap" rel="stylesheet">
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="stylesheet" href="<?= base_url('assets/app.css') ?>">
</head>
<body class="bg-slate-50 text-slate-900 min-h-screen flex antialiased">

  <!-- Mobile Sidebar Backdrop -->
  <div id="sidebar-backdrop" class="fixed inset-0 bg-slate-900/60 z-40 hidden lg:hidden" onclick="toggleAdminSidebar(false)"></div>

  <!-- Sidebar -->
  <aside id="admin-sidebar" class="fixed inset-y-0 left-0 z-50 w-64 bg-[#192244] text-white flex flex-col transform -translate-x-full lg:translate-x-0 lg:static lg:shrink-0 transition-transform duration-200">
    <div class="h-16 px-5 flex items-center justify-between border-b border-slate-700/60 bg-[#0f152d]">
      <a href="<?= base_url('admin') ?>" class="flex items-center gap-2.5">
        <span class="size-9 rounded-xl bg-emerald-500/20 text-emerald-300 grid place-items-center border border-emerald-400/30">
          <?= svg_icon('award', 'w-5 h-5') ?>
        </span>
        <div>
          <span class="block text-sm font-bold tracking-tight text-white leading-tight font-display">CertStudio</span>
          <span class="block text-[10px] text-slate-400 font-medium">Multi-Program Platform</span>
        </div>
      </a>
      <button type="button" class="lg:hidden p-1.5 text-slate-400 hover:text-white" onclick="toggleAdminSidebar(false)">
        <?= svg_icon('x', 'w-4 h-4') ?>
      </button>
    </div>

    <nav class="p-4 space-y-1.5 flex-1 overflow-y-auto">
      <?php
      $navItems = [
          ['id' => 'dashboard', 'label' => 'Dashboard', 'url' => 'admin', 'icon' => 'dashboard'],
          ['id' => 'programs',  'label' => 'Programs & Certs', 'url' => 'admin/programs', 'icon' => 'layers'],
          ['id' => 'settings',  'label' => 'Global & SMTP', 'url' => 'admin/settings', 'icon' => 'settings'],
          ['id' => 'password',  'label' => 'Change Password', 'url' => 'admin/password', 'icon' => 'key'],
      ];
      foreach ($navItems as $item):
          $isActive = ($activeNav === $item['id']);
      ?>
        <a
          href="<?= base_url($item['url']) ?>"
          class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-medium transition <?= $isActive ? 'bg-emerald-600 text-white shadow-sm font-semibold' : 'text-slate-300 hover:bg-slate-800/80 hover:text-white' ?>"
        >
          <?= svg_icon($item['icon'], 'w-4 h-4 shrink-0') ?>
          <span><?= esc($item['label']) ?></span>
        </a>
      <?php endforeach; ?>
    </nav>

    <div class="p-4 border-t border-slate-700/60 bg-[#0f152d]/70 space-y-2">
      <a
        href="<?= base_url() ?>"
        target="_blank"
        class="flex items-center justify-between px-3 py-2 text-xs font-semibold rounded-lg bg-slate-800 text-slate-200 hover:bg-slate-700 transition"
      >
        <span>Public Verify Portal</span>
        <?= svg_icon('external-link', 'w-3.5 h-3.5') ?>
      </a>
      <form action="<?= base_url('logout') ?>" method="POST">
        <?= csrf_field() ?>
        <button
          type="submit"
          class="w-full flex items-center gap-2 px-3 py-2 text-xs font-semibold rounded-lg text-red-300 hover:bg-red-500/15 hover:text-red-200 transition cursor-pointer text-left"
        >
          <?= svg_icon('lock', 'w-3.5 h-3.5') ?>
          <span>Sign Out</span>
        </button>
      </form>
    </div>
  </aside>

  <!-- Main Content -->
  <div class="flex-1 flex flex-col min-w-0">
    <header class="h-16 bg-white border-b border-slate-200 px-4 sm:px-6 flex items-center justify-between sticky top-0 z-30 shadow-xs">
      <div class="flex items-center gap-3 min-w-0">
        <button type="button" onclick="toggleAdminSidebar(true)" class="lg:hidden p-2 rounded-lg border border-slate-200 text-slate-600 hover:bg-slate-50">
          <?= svg_icon('menu', 'w-4 h-4') ?>
        </button>
        <h1 class="text-sm sm:text-base font-bold text-slate-900 truncate font-display"><?= esc($metaTitle ?? 'Certificate Studio') ?></h1>
      </div>

      <div class="flex items-center gap-3">
        <a
          href="<?= base_url('admin/programs/create') ?>"
          class="hidden sm:inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-[#192244] hover:bg-slate-800 text-white text-xs font-bold shadow-xs transition"
        >
          <?= svg_icon('plus', 'w-3.5 h-3.5') ?> New Program
        </a>
        <div class="flex items-center gap-2 pl-3 border-l border-slate-200">
          <span class="size-8 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-700 grid place-items-center text-xs font-bold">
            <?= esc(strtoupper(substr($user['username'] ?? 'A', 0, 1))) ?>
          </span>
          <span class="hidden sm:inline text-xs font-semibold text-slate-700"><?= esc($user['display_name'] ?? 'Admin') ?></span>
        </div>
      </div>
    </header>

    <main class="p-4 sm:p-6 flex-1 space-y-5 max-w-7xl w-full mx-auto">
      <?php if (!empty($successMsg)): ?>
        <div class="rounded-xl bg-emerald-50 border border-emerald-200 px-4 py-3 text-xs sm:text-sm font-semibold text-emerald-800 flex items-center gap-2">
          <?= svg_icon('check', 'w-4 h-4 text-emerald-600 shrink-0') ?>
          <span><?= esc($successMsg) ?></span>
        </div>
      <?php endif; ?>

      <?php if (!empty($errorMsg)): ?>
        <div class="rounded-xl bg-red-50 border border-red-200 px-4 py-3 text-xs sm:text-sm font-semibold text-red-800 flex items-center gap-2">
          <?= svg_icon('x', 'w-4 h-4 text-red-600 shrink-0') ?>
          <span><?= esc($errorMsg) ?></span>
        </div>
      <?php endif; ?>

      <?= $content ?>
    </main>
  </div>

  <script>
    function toggleAdminSidebar(open) {
      var sidebar = document.getElementById('admin-sidebar');
      var backdrop = document.getElementById('sidebar-backdrop');
      if (!sidebar || !backdrop) return;
      if (open) {
        sidebar.classList.remove('-translate-x-full');
        backdrop.classList.remove('hidden');
      } else {
        sidebar.classList.add('-translate-x-full');
        backdrop.classList.add('hidden');
      }
    }
  </script>
</body>
</html>
