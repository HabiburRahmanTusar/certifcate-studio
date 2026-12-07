<div class="space-y-6 max-w-lg">
  <!-- Recovery Gmail Card -->
  <div class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
    <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between gap-2.5">
      <div class="flex items-center gap-2.5">
        <span class="size-8 rounded-lg bg-blue-50 text-blue-700 grid place-items-center">
          <?= svg_icon('mail', 'w-4 h-4') ?>
        </span>
        <div>
          <h2 class="text-sm font-bold text-slate-900">Recovery Gmail Address</h2>
          <p class="text-xs text-slate-500">Used when resetting a forgotten admin password via Gmail.</p>
        </div>
      </div>
      <a href="<?= base_url('admin/settings') ?>" class="text-[11px] font-bold text-blue-600 hover:underline whitespace-nowrap">
        Gmail SMTP Settings
      </a>
    </div>

    <form action="<?= base_url('admin/account-email') ?>" method="POST" class="p-6 space-y-4">
      <?= csrf_field() ?>
      <div>
        <label class="block text-xs font-bold uppercase tracking-wider text-slate-600">Recovery Gmail</label>
        <input
          type="email"
          name="email"
          value="<?= esc($account['email'] ?? '') ?>"
          placeholder="yourname@gmail.com"
          class="mt-1.5 w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm focus:outline-none focus:border-emerald-600"
        >
        <p class="mt-1.5 text-[11px] text-slate-500">
          Make sure Gmail SMTP (<code>smtp.gmail.com</code> + App Password) is also configured under <a href="<?= base_url('admin/settings') ?>" class="text-blue-600 font-semibold hover:underline">Settings</a>.
        </p>
      </div>
      <button type="submit" class="px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow cursor-pointer transition">
        Save Recovery Gmail
      </button>
    </form>
  </div>

  <!-- Change Password Card -->
  <div class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
    <div class="px-6 py-4 border-b border-slate-200 flex items-center gap-2.5">
      <span class="size-8 rounded-lg bg-slate-100 text-slate-700 grid place-items-center">
        <?= svg_icon('key', 'w-4 h-4') ?>
      </span>
      <div>
        <h2 class="text-sm font-bold text-slate-900">Change Admin Password</h2>
        <p class="text-xs text-slate-500">Keep your certificate studio account secure.</p>
      </div>
    </div>

    <form action="<?= base_url('admin/password') ?>" method="POST" class="p-6 space-y-4">
      <?= csrf_field() ?>

      <div>
        <label class="block text-xs font-bold uppercase tracking-wider text-slate-600">Current Password</label>
        <input type="password" name="current_password" required class="mt-1.5 w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm focus:outline-none focus:border-emerald-600">
      </div>

      <div>
        <label class="block text-xs font-bold uppercase tracking-wider text-slate-600">New Password (min 6 chars)</label>
        <input type="password" name="new_password" required minlength="6" class="mt-1.5 w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm focus:outline-none focus:border-emerald-600">
      </div>

      <div>
        <label class="block text-xs font-bold uppercase tracking-wider text-slate-600">Confirm New Password</label>
        <input type="password" name="confirm_password" required minlength="6" class="mt-1.5 w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm focus:outline-none focus:border-emerald-600">
      </div>

      <button type="submit" class="px-5 py-2.5 rounded-xl bg-[#192244] hover:bg-slate-800 text-white text-xs font-bold shadow cursor-pointer transition">
        Update Password
      </button>
    </form>
  </div>
</div>
