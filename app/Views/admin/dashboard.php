<div class="space-y-6">
  <!-- KPI Cards -->
  <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
    <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs">
      <div class="flex items-center justify-between">
        <span class="text-xs font-bold uppercase tracking-wider text-slate-500">Programs</span>
        <span class="size-9 rounded-xl bg-indigo-50 text-indigo-600 grid place-items-center"><?= svg_icon('layers', 'w-4 h-4') ?></span>
      </div>
      <p class="mt-3 text-3xl font-extrabold text-slate-900 font-display"><?= (int)$stats['programs'] ?></p>
      <p class="mt-1 text-xs text-slate-500">Configured certificate programs</p>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs">
      <div class="flex items-center justify-between">
        <span class="text-xs font-bold uppercase tracking-wider text-slate-500">Participants</span>
        <span class="size-9 rounded-xl bg-blue-50 text-blue-600 grid place-items-center"><?= svg_icon('users', 'w-4 h-4') ?></span>
      </div>
      <p class="mt-3 text-3xl font-extrabold text-slate-900 font-display"><?= (int)$stats['participants'] ?></p>
      <p class="mt-1 text-xs text-slate-500">Across all programs</p>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs">
      <div class="flex items-center justify-between">
        <span class="text-xs font-bold uppercase tracking-wider text-slate-500">Approved Certs</span>
        <span class="size-9 rounded-xl bg-emerald-50 text-emerald-600 grid place-items-center"><?= svg_icon('award', 'w-4 h-4') ?></span>
      </div>
      <p class="mt-3 text-3xl font-extrabold text-emerald-700 font-display"><?= (int)$stats['approved'] ?></p>
      <p class="mt-1 text-xs text-slate-500">Ready for download &amp; QR verify</p>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs">
      <div class="flex items-center justify-between">
        <span class="text-xs font-bold uppercase tracking-wider text-slate-500">Emailed</span>
        <span class="size-9 rounded-xl bg-amber-50 text-amber-600 grid place-items-center"><?= svg_icon('mail', 'w-4 h-4') ?></span>
      </div>
      <p class="mt-3 text-3xl font-extrabold text-slate-900 font-display"><?= (int)$stats['emailed'] ?></p>
      <p class="mt-1 text-xs text-slate-500">Delivered via email</p>
    </div>
  </div>

  <!-- Programs & Recent Activity -->
  <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="lg:col-span-2 bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
      <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between">
        <div>
          <h2 class="text-sm font-bold text-slate-900">Your Programs</h2>
          <p class="text-xs text-slate-500">Select a program to manage participants, design, or issue certificates.</p>
        </div>
        <a href="<?= base_url('admin/programs/create') ?>" class="px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-xs inline-flex items-center gap-1.5 transition">
          <?= svg_icon('plus', 'w-3.5 h-3.5') ?> Create Program
        </a>
      </div>

      <div class="divide-y divide-slate-100">
        <?php if (empty($programs)): ?>
          <div class="p-8 text-center text-xs text-slate-500">No programs created yet.</div>
        <?php else: ?>
          <?php foreach ($programs as $p): ?>
            <div class="p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4 hover:bg-slate-50/70 transition">
              <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-2">
                  <span class="px-2 py-0.5 rounded-md bg-slate-100 border border-slate-200 text-[10px] font-mono font-bold text-slate-700">
                    <?= esc($p['code']) ?>
                  </span>
                  <h3 class="text-sm font-bold text-slate-900 truncate"><?= esc($p['name']) ?></h3>
                </div>
                <p class="mt-1 text-xs text-slate-500">
                  <?= esc($p['event_date'] ?: 'Date TBA') ?>
                  <?php if (!empty($p['venue'])): ?> &bull; <?= esc($p['venue']) ?><?php endif; ?>
                </p>
                <div class="mt-2 flex flex-wrap items-center gap-3 text-[11px] font-semibold">
                  <span class="text-slate-600"><?= (int)$p['total_participants'] ?> Participants</span>
                  <span class="text-emerald-700"><?= (int)$p['approved_count'] ?> Approved</span>
                  <span class="text-blue-700"><?= (int)$p['emailed_count'] ?> Emailed</span>
                </div>
              </div>
              <div class="flex flex-wrap items-center gap-2 shrink-0">
                <a href="<?= base_url('admin/programs/' . $p['id'] . '/participants') ?>" class="px-3 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-700">
                  Participants
                </a>
                <a href="<?= base_url('admin/programs/' . $p['id'] . '/certificates') ?>" class="px-3 py-1.5 rounded-lg bg-[#192244] hover:bg-slate-800 text-white text-xs font-bold">
                  Certificates
                </a>
                <a href="<?= base_url('admin/programs/' . $p['id'] . '/edit') ?>" class="px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-600" title="Edit Program">
                  <?= svg_icon('edit', 'w-3.5 h-3.5') ?>
                </a>
              </div>
            </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
      <div class="px-5 py-4 border-b border-slate-200">
        <h2 class="text-sm font-bold text-slate-900">Recently Approved</h2>
        <p class="text-xs text-slate-500">Latest issued KB-sized certificates</p>
      </div>
      <div class="divide-y divide-slate-100">
        <?php if (empty($recentCerts)): ?>
          <div class="p-6 text-center text-xs text-slate-500">No approved certificates yet.</div>
        <?php else: ?>
          <?php foreach ($recentCerts as $rc): ?>
            <div class="px-5 py-3.5 flex items-center justify-between gap-2 text-xs">
              <div class="min-w-0">
                <p class="font-bold text-slate-900 truncate"><?= esc($rc['certificate_name'] ?: $rc['full_name']) ?></p>
                <p class="text-[11px] text-slate-500 truncate"><?= esc($rc['program_name']) ?></p>
                <p class="text-[10px] font-mono text-emerald-700 font-semibold mt-0.5"><?= esc($rc['sl_code']) ?></p>
              </div>
              <a
                href="<?= base_url('admin/programs/' . $rc['program_id'] . '/certificates/download/' . $rc['id']) ?>"
                class="p-2 rounded-lg border border-slate-200 hover:bg-slate-50 text-slate-600 shrink-0"
                title="Download PDF"
              >
                <?= svg_icon('download', 'w-3.5 h-3.5') ?>
              </a>
            </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>
