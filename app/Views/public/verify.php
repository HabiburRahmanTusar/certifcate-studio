<?php
$queriedCode = trim((string)($queriedCode ?? ''));
$hasRecord = !empty($record);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= esc($metaTitle ?? 'Certificate Verification') ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Sora:wght@600;700;800&display=swap" rel="stylesheet">
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="stylesheet" href="<?= base_url('assets/app.css') ?>">
</head>
<body class="bg-gradient-to-br from-slate-100 via-white to-emerald-50/60 text-slate-900 min-h-screen flex flex-col antialiased">

  <main class="flex-1 flex items-center justify-center py-12 px-4">
    <div class="<?= $hasRecord ? 'max-w-2xl' : 'max-w-lg' ?> w-full space-y-6">

      <?php if ($hasRecord): ?>
        <?php
          $displayName = trim((string)($record['certificate_name'] !== '' ? $record['certificate_name'] : $record['full_name']));
        ?>
        <div class="bg-white rounded-2xl border border-emerald-200 shadow-lg overflow-hidden">
          <div class="bg-gradient-to-r from-[#0f152d] via-[#192244] to-emerald-800 p-8 text-white text-center">
            <div class="mx-auto size-14 rounded-2xl bg-emerald-500/20 text-emerald-300 grid place-items-center ring-4 ring-emerald-400/20">
              <?= svg_icon('shield', 'w-8 h-8') ?>
            </div>
            <p class="mt-3 text-[11px] font-bold uppercase tracking-widest text-emerald-300">Official Certificate Verified</p>
            <h1 class="mt-1 text-2xl sm:text-3xl font-extrabold font-display">Authentic Credential Record</h1>
            <div class="mt-4 inline-flex items-center gap-2 rounded-full bg-white/15 px-4 py-1.5 text-xs font-mono font-bold border border-white/20">
              <span>Serial:</span>
              <span class="text-emerald-200 select-all"><?= esc($record['sl_code']) ?></span>
            </div>
          </div>

          <div class="p-6 sm:p-8 space-y-6">
            <div class="rounded-xl border border-emerald-200 bg-emerald-50/60 p-5 text-center">
              <span class="text-[11px] font-bold uppercase tracking-wider text-emerald-800 block">Awarded To</span>
              <p class="mt-1 text-2xl sm:text-3xl font-extrabold text-slate-900 font-display"><?= esc($displayName) ?></p>
              <?php if (!empty($record['designation']) || !empty($record['organization'])): ?>
                <p class="mt-1 text-xs sm:text-sm text-slate-600">
                  <?= esc(trim(($record['designation'] ?? '') . (!empty($record['designation']) && !empty($record['organization']) ? ' • ' : '') . ($record['organization'] ?? ''))) ?>
                </p>
              <?php endif; ?>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
              <div class="rounded-xl border border-slate-200 p-4">
                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500 block">Program</span>
                <p class="mt-1 text-sm font-bold text-slate-900"><?= esc($record['program_name']) ?></p>
                <?php if (!empty($record['program_subtitle'])): ?>
                  <p class="text-xs text-slate-500 mt-0.5"><?= esc($record['program_subtitle']) ?></p>
                <?php endif; ?>
              </div>

              <div class="rounded-xl border border-slate-200 p-4">
                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500 block">Role &amp; Organization</span>
                <p class="mt-1 text-sm font-bold text-emerald-700"><?= esc($record['role'] ?: 'Participant') ?></p>
                <p class="text-xs text-slate-600 mt-0.5"><?= esc($record['organization'] ?: '—') ?></p>
              </div>

              <div class="rounded-xl border border-slate-200 p-4">
                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500 block">Event Date &amp; Venue</span>
                <p class="mt-1 text-xs font-semibold text-slate-800">
                  <?= esc($record['event_date'] ?: '—') ?>
                  <?php if (!empty($record['venue'])): ?> &bull; <?= esc($record['venue']) ?><?php endif; ?>
                </p>
              </div>

              <div class="rounded-xl border border-slate-200 p-4">
                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500 block">Issued By</span>
                <p class="mt-1 text-xs font-bold text-slate-800"><?= esc($record['organizer_name'] ?: ($settings['org_name'] ?? 'Certificate Studio')) ?></p>
                <?php if (!empty($record['approved_at'])): ?>
                  <p class="text-[11px] font-mono text-slate-500 mt-0.5">Approved: <?= esc($record['approved_at']) ?></p>
                <?php endif; ?>
              </div>
            </div>

            <?php if (!empty($record['allow_public_download'])): ?>
              <div class="pt-2 flex flex-wrap items-center justify-between gap-3 border-t border-slate-100">
                <span class="text-xs text-slate-500">
                  Lightweight Official PDF<?= $pdfSizeKb ? ' (' . esc($pdfSizeKb) . ')' : '' ?>
                </span>
                <a
                  href="<?= base_url('certificate/download/' . rawurlencode($record['sl_code'])) ?>"
                  class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow transition"
                >
                  <?= svg_icon('download', 'w-4 h-4') ?> Download Certificate PDF<?= $pdfSizeKb ? ' (' . esc($pdfSizeKb) . ')' : '' ?>
                </a>
              </div>
            <?php endif; ?>
          </div>
        </div>

      <?php elseif ($queriedCode !== ''): ?>
        <div class="bg-white rounded-2xl border border-red-200 p-8 text-center shadow-xs">
          <div class="mx-auto size-14 rounded-2xl bg-red-100 text-red-600 grid place-items-center">
            <?= svg_icon('x', 'w-7 h-7') ?>
          </div>
          <h1 class="mt-4 text-xl font-extrabold text-slate-900 font-display">Certificate Not Found or Pending Approval</h1>
          <p class="mt-2 text-xs sm:text-sm text-slate-600">
            No approved certificate matched serial number <code class="px-2 py-0.5 rounded bg-slate-100 font-mono font-bold"><?= esc($queriedCode) ?></code>.
          </p>
        </div>
      <?php endif; ?>

      <!-- Lookup Form -->
      <div class="bg-white rounded-3xl border border-slate-200/90 shadow-xl shadow-slate-200/60 overflow-hidden">
        <div class="h-1.5 bg-gradient-to-r from-[#192244] via-blue-700 to-emerald-600"></div>
        <div class="p-7 sm:p-10 text-center">
          <div class="mx-auto size-14 rounded-2xl bg-[#192244] text-emerald-300 grid place-items-center shadow-md">
            <?= svg_icon('shield', 'w-7 h-7') ?>
          </div>
          <h2 class="mt-4 text-2xl sm:text-3xl font-extrabold text-slate-900 font-display tracking-tight">Verify a Certificate</h2>
          <p class="mt-2 text-xs sm:text-sm text-slate-500 max-w-md mx-auto">
            Enter the certificate serial number or scan the QR code printed on the certificate.
          </p>

          <form action="<?= base_url('verify') ?>" method="GET" class="mt-6 space-y-3 text-left">
            <input
              type="text"
              name="code"
              value="<?= esc($queriedCode) ?>"
              placeholder="Enter Serial Number"
              required
              class="w-full px-4 py-3.5 rounded-xl border border-slate-300 bg-slate-50/70 text-center text-sm sm:text-base font-mono font-bold uppercase tracking-wider focus:bg-white focus:outline-none focus:border-emerald-600 focus:ring-2 focus:ring-emerald-500/20 transition"
            >
            <button
              type="submit"
              class="w-full px-6 py-3.5 rounded-xl bg-[#192244] hover:bg-emerald-700 text-white text-sm font-bold shadow-md hover:shadow-lg transition inline-flex items-center justify-center gap-2 cursor-pointer"
            >
              <?= svg_icon('search', 'w-4 h-4') ?> Verify Certificate
            </button>
          </form>
        </div>
      </div>

    </div>
  </main>
</body>
</html>
