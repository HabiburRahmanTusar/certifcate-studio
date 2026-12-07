<div class="space-y-6 max-w-4xl">
  <form action="<?= base_url('admin/settings') ?>" method="POST" class="space-y-6">
    <?= csrf_field() ?>

    <!-- Organization Defaults -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
      <div class="px-6 py-4 border-b border-slate-200">
        <h2 class="text-sm font-bold text-slate-900">Organization &amp; Default Email Copy</h2>
        <p class="text-xs text-slate-500">Used as defaults when creating new certificate programs.</p>
      </div>
      <div class="p-6 grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div>
          <label class="block text-xs font-bold uppercase tracking-wider text-slate-600">Organization Name</label>
          <input type="text" name="org_name" value="<?= esc($settings['org_name'] ?? '') ?>" class="mt-1.5 w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm">
        </div>
        <div>
          <label class="block text-xs font-bold uppercase tracking-wider text-slate-600">Support / Contact Email</label>
          <input type="email" name="org_email" value="<?= esc($settings['org_email'] ?? '') ?>" class="mt-1.5 w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm">
        </div>
        <div class="sm:col-span-2">
          <label class="block text-xs font-bold uppercase tracking-wider text-slate-600">Admin Recovery Gmail (for Forgot Password)</label>
          <input type="email" name="admin_recovery_email" value="<?= esc($adminEmail ?? '') ?>" placeholder="yourname@gmail.com" class="mt-1.5 w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm">
          <p class="mt-1 text-[11px] text-slate-500">Password reset links and 6-digit OTP codes from <strong>Forgot Password</strong> will be delivered to this Gmail address.</p>
        </div>
        <div class="sm:col-span-2">
          <label class="block text-xs font-bold uppercase tracking-wider text-slate-600">Website URL</label>
          <input type="text" name="org_website" value="<?= esc($settings['org_website'] ?? '') ?>" placeholder="https://example.org" class="mt-1.5 w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm">
        </div>
        <div class="sm:col-span-2">
          <label class="block text-xs font-bold uppercase tracking-wider text-slate-600">Default Email Subject</label>
          <input type="text" name="default_email_subject" value="<?= esc($settings['default_email_subject'] ?? '') ?>" class="mt-1.5 w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm">
        </div>
        <div class="sm:col-span-2">
          <label class="block text-xs font-bold uppercase tracking-wider text-slate-600">Default Email Body</label>
          <textarea name="default_email_body" rows="5" class="mt-1.5 w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm font-mono text-xs"><?= esc($settings['default_email_body'] ?? '') ?></textarea>
          <p class="mt-1 text-[11px] text-slate-500">Placeholders: <code>{{name}}</code>, <code>{{program}}</code>, <code>{{sl}}</code>, <code>{{verify_url}}</code>, <code>{{organizer}}</code>, <code>{{date}}</code>, <code>{{venue}}</code></p>
        </div>
      </div>
    </div>

    <!-- SMTP Configuration -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
      <div class="px-6 py-4 border-b border-slate-200 flex flex-wrap items-center justify-between gap-3">
        <div>
          <h2 class="text-sm font-bold text-slate-900">SMTP Mail Server Configuration</h2>
          <p class="text-xs text-slate-500">For Gmail: use <code>smtp.gmail.com</code>, Port <code>587</code> (TLS) + a 16-character Google App Password (Google Account → Security → 2-Step Verification → App Passwords).</p>
        </div>
        <button type="button" onclick="fillGmailPreset()" class="px-3.5 py-1.5 rounded-lg bg-blue-50 hover:bg-blue-100 border border-blue-200 text-blue-700 text-xs font-bold cursor-pointer transition">
          Fill Gmail SMTP Preset
        </button>
      </div>
      <div class="p-6 grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="sm:col-span-2">
          <label class="block text-xs font-bold uppercase tracking-wider text-slate-600">SMTP Host</label>
          <input id="inp-smtp-host" type="text" name="smtp_host" value="<?= esc($settings['smtp_host'] ?? '') ?>" placeholder="smtp.gmail.com or mail.yourdomain.com" class="mt-1.5 w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm">
        </div>
        <div>
          <label class="block text-xs font-bold uppercase tracking-wider text-slate-600">SMTP Port</label>
          <input id="inp-smtp-port" type="number" name="smtp_port" value="<?= esc($settings['smtp_port'] ?? '587') ?>" class="mt-1.5 w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm">
        </div>
        <div>
          <label class="block text-xs font-bold uppercase tracking-wider text-slate-600">Encryption</label>
          <select id="inp-smtp-encryption" name="smtp_encryption" class="mt-1.5 w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm bg-white">
            <?php $enc = $settings['smtp_encryption'] ?? 'tls'; ?>
            <option value="tls" <?= $enc === 'tls' ? 'selected' : '' ?>>TLS (STARTTLS - 587)</option>
            <option value="ssl" <?= $enc === 'ssl' ? 'selected' : '' ?>>SSL (465)</option>
            <option value="none" <?= $enc === 'none' ? 'selected' : '' ?>>None (25)</option>
          </select>
        </div>
        <div>
          <label class="block text-xs font-bold uppercase tracking-wider text-slate-600">SMTP Username</label>
          <input type="text" name="smtp_username" value="<?= esc($settings['smtp_username'] ?? '') ?>" class="mt-1.5 w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm">
        </div>
        <div>
          <label class="block text-xs font-bold uppercase tracking-wider text-slate-600">SMTP Password</label>
          <input type="password" name="smtp_password" value="" placeholder="<?= !empty($settings['smtp_password']) ? '•••••••• (saved)' : 'Enter SMTP password' ?>" class="mt-1.5 w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm">
        </div>
        <div class="sm:col-span-2">
          <label class="block text-xs font-bold uppercase tracking-wider text-slate-600">From Email</label>
          <input type="email" name="mail_from_email" value="<?= esc($settings['mail_from_email'] ?? '') ?>" placeholder="certificates@yourdomain.com" class="mt-1.5 w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm">
        </div>
        <div>
          <label class="block text-xs font-bold uppercase tracking-wider text-slate-600">From Name</label>
          <input type="text" name="mail_from_name" value="<?= esc($settings['mail_from_name'] ?? '') ?>" class="mt-1.5 w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm">
        </div>
      </div>

      <div class="px-6 py-4 bg-slate-50 border-t border-slate-200 flex justify-end">
        <button type="submit" class="px-6 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow cursor-pointer transition">
          Save Settings
        </button>
      </div>
    </div>
  </form>

  <!-- SMTP Test Form -->
  <div id="smtp-test" class="bg-white rounded-2xl border border-slate-200 shadow-xs p-6">
    <h2 class="text-sm font-bold text-slate-900">Send Test Email</h2>
    <p class="text-xs text-slate-500 mt-0.5">Verify your saved SMTP settings before bulk-sending participant certificates.</p>
    <form action="<?= base_url('admin/settings/test-mail') ?>" method="POST" class="mt-4 flex flex-col sm:flex-row gap-3">
      <?= csrf_field() ?>
      <input type="email" name="test_email" required placeholder="recipient@example.com" class="flex-1 px-3.5 py-2 rounded-xl border border-slate-300 text-sm">
      <button type="submit" class="px-5 py-2 rounded-xl bg-[#192244] hover:bg-slate-800 text-white text-xs font-bold shadow-xs cursor-pointer transition">
        Send Test Email
      </button>
    </form>
  </div>
</div>
<script>
  function fillGmailPreset() {
    var host = document.getElementById('inp-smtp-host');
    var port = document.getElementById('inp-smtp-port');
    var enc  = document.getElementById('inp-smtp-encryption');
    if (host) host.value = 'smtp.gmail.com';
    if (port) port.value = '587';
    if (enc) enc.value = 'tls';
  }
</script>
