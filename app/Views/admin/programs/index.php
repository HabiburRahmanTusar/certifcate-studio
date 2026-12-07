<div class="space-y-5">
  <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-white rounded-2xl border border-slate-200 p-5 shadow-xs">
    <div>
      <h2 class="text-base font-bold text-slate-900 font-display">All Certificate Programs</h2>
      <p class="text-xs text-slate-500 mt-0.5">Each program has its own certificate template, signatures, serial prefix, participants, and email copy.</p>
    </div>
    <a href="<?= base_url('admin/programs/create') ?>" class="px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-xs inline-flex items-center gap-1.5 transition shrink-0">
      <?= svg_icon('plus', 'w-4 h-4') ?> New Program
    </a>
  </div>

  <?php if (empty($programs)): ?>
    <div class="bg-white rounded-2xl border border-slate-200 p-10 text-center text-sm text-slate-500">
      No programs yet. Click <strong>New Program</strong> to create your first certificate program.
    </div>
  <?php else: ?>
    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
      <?php foreach ($programs as $p): ?>
        <div class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden flex flex-col">
          <div class="p-5 border-b border-slate-100 flex items-start justify-between gap-3">
            <div class="min-w-0">
              <div class="flex flex-wrap items-center gap-2">
                <span class="px-2 py-0.5 rounded-md bg-slate-100 border border-slate-200 text-[10px] font-mono font-bold text-slate-700"><?= esc($p['code']) ?></span>
                <span class="px-2 py-0.5 rounded-md text-[10px] font-bold uppercase tracking-wider bg-indigo-50 text-indigo-700 border border-indigo-200">
                  <?= esc($p['template_style']) ?>
                </span>
                <span class="size-3.5 rounded-full border border-slate-300" style="background: <?= esc($p['primary_color']) ?>" title="Primary"></span>
                <span class="size-3.5 rounded-full border border-slate-300" style="background: <?= esc($p['accent_color']) ?>" title="Accent"></span>
              </div>
              <h3 class="mt-2 text-base font-bold text-slate-900 font-display"><?= esc($p['name']) ?></h3>
              <p class="mt-0.5 text-xs text-slate-500">
                <?= esc($p['organizer_name'] ?: 'Organizer TBA') ?>
                <?php if (!empty($p['event_date'])): ?> &bull; <?= esc($p['event_date']) ?><?php endif; ?>
              </p>
            </div>
            <form action="<?= base_url('admin/programs/' . $p['id'] . '/delete') ?>" method="POST" onsubmit="return confirm('Delete program &quot;<?= esc($p['name']) ?>&quot; and all its participants?');">
              <?= csrf_field() ?>
              <button type="submit" class="p-1.5 rounded-lg text-slate-400 hover:text-red-600 hover:bg-red-50 transition cursor-pointer" title="Delete Program">
                <?= svg_icon('trash', 'w-4 h-4') ?>
              </button>
            </form>
          </div>

          <div class="px-5 py-3 bg-slate-50/70 grid grid-cols-4 gap-2 text-center text-xs border-b border-slate-100">
            <div>
              <span class="block text-sm font-extrabold text-slate-900"><?= (int)$p['total_participants'] ?></span>
              <span class="text-[10px] font-semibold text-slate-500">Participants</span>
            </div>
            <div>
              <span class="block text-sm font-extrabold text-emerald-700"><?= (int)$p['approved_count'] ?></span>
              <span class="text-[10px] font-semibold text-slate-500">Approved</span>
            </div>
            <div>
              <span class="block text-sm font-extrabold text-blue-700"><?= (int)$p['emailed_count'] ?></span>
              <span class="text-[10px] font-semibold text-slate-500">Emailed</span>
            </div>
            <div>
              <span class="block text-sm font-extrabold text-slate-700"><?= (int)$p['sig_count'] ?></span>
              <span class="text-[10px] font-semibold text-slate-500">Signatories</span>
            </div>
          </div>

          <div class="p-4 flex flex-wrap items-center gap-2 mt-auto">
            <a href="<?= base_url('admin/programs/' . $p['id'] . '/participants') ?>" class="px-3 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-700 inline-flex items-center gap-1.5">
              <?= svg_icon('users', 'w-3.5 h-3.5') ?> Participants
            </a>
            <a href="<?= base_url('admin/programs/' . $p['id'] . '/certificates') ?>" class="px-3 py-1.5 rounded-lg bg-[#192244] hover:bg-slate-800 text-white text-xs font-bold inline-flex items-center gap-1.5">
              <?= svg_icon('award', 'w-3.5 h-3.5') ?> Certificates
            </a>
            <a href="<?= base_url('admin/programs/' . $p['id'] . '/edit') ?>" class="px-3 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-700 inline-flex items-center gap-1.5">
              <?= svg_icon('edit', 'w-3.5 h-3.5') ?> Edit Design
            </a>
            <a href="<?= base_url('admin/programs/' . $p['id'] . '/preview-pdf') ?>" target="_blank" class="ml-auto px-3 py-1.5 rounded-lg bg-emerald-50 hover:bg-emerald-100 border border-emerald-200 text-emerald-800 text-xs font-bold inline-flex items-center gap-1">
              <?= svg_icon('eye', 'w-3.5 h-3.5') ?> Sample PDF
            </a>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>
