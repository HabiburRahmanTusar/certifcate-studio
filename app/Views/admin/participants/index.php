<?php $pid = (int)$program['id']; ?>
<div class="space-y-5">
  <!-- Header -->
  <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs flex flex-col lg:flex-row lg:items-center justify-between gap-4">
    <div>
      <a href="<?= base_url('admin/programs') ?>" class="inline-flex items-center gap-1 text-xs font-bold text-slate-500 hover:text-slate-900">
        <?= svg_icon('arrow-left', 'w-3.5 h-3.5') ?> Programs
      </a>
      <h2 class="mt-1 text-lg font-extrabold text-slate-900 font-display"><?= esc($program['name']) ?> — Participants</h2>
      <p class="text-xs text-slate-500">Serial Prefix: <code class="font-mono font-bold"><?= esc($program['sl_prefix']) ?></code> &bull; Total: <strong><?= count($participants) ?></strong></p>
    </div>

    <div class="flex flex-wrap items-center gap-2">
      <button type="button" onclick="document.getElementById('add-participant-dialog').showModal()" class="px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold inline-flex items-center gap-1.5 cursor-pointer">
        <?= svg_icon('plus', 'w-3.5 h-3.5') ?> Add Participant
      </button>
      <button type="button" onclick="document.getElementById('import-csv-dialog').showModal()" class="px-3.5 py-2 rounded-xl border border-slate-300 bg-white hover:bg-slate-50 text-slate-800 text-xs font-bold inline-flex items-center gap-1.5 cursor-pointer">
        <?= svg_icon('upload', 'w-3.5 h-3.5') ?> Import CSV
      </button>
      <a href="<?= base_url("admin/programs/{$pid}/participants/export") ?>" class="px-3.5 py-2 rounded-xl border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold inline-flex items-center gap-1.5">
        <?= svg_icon('download', 'w-3.5 h-3.5') ?> Export CSV
      </a>
      <a href="<?= base_url("admin/programs/{$pid}/certificates") ?>" class="px-3.5 py-2 rounded-xl bg-[#192244] hover:bg-slate-800 text-white text-xs font-bold inline-flex items-center gap-1.5">
        <?= svg_icon('award', 'w-3.5 h-3.5') ?> Go to Certificates
      </a>
    </div>
  </div>

  <!-- Search Toolbar -->
  <form action="<?= base_url("admin/programs/{$pid}/participants") ?>" method="GET" class="flex flex-col sm:flex-row gap-2">
    <input type="text" name="q" value="<?= esc($search ?? '') ?>" placeholder="Search by name, email, organization, or SL code..." class="flex-1 px-4 py-2 rounded-xl border border-slate-300 bg-white text-xs">
    <button type="submit" class="px-4 py-2 rounded-xl bg-slate-900 text-white text-xs font-bold cursor-pointer">Search</button>
    <?php if (!empty($search)): ?>
      <a href="<?= base_url("admin/programs/{$pid}/participants") ?>" class="px-4 py-2 rounded-xl border border-slate-300 bg-white text-xs font-semibold text-slate-700 text-center">Reset</a>
    <?php endif; ?>
  </form>

  <!-- Participants Table -->
  <div class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
    <div class="overflow-x-auto">
      <table class="w-full text-left border-collapse text-xs">
        <thead>
          <tr class="border-b border-slate-200 bg-slate-50 text-[11px] font-bold uppercase tracking-wider text-slate-500">
            <th class="py-3.5 px-4">SL Code</th>
            <th class="py-3.5 px-4">Participant</th>
            <th class="py-3.5 px-4">Organization &amp; Role</th>
            <th class="py-3.5 px-4">Contact</th>
            <th class="py-3.5 px-4">Status</th>
            <th class="py-3.5 px-4 text-right">Actions</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
          <?php if (empty($participants)): ?>
            <tr><td colspan="6" class="py-10 text-center text-slate-500">No participants found. Add manually or import a CSV file.</td></tr>
          <?php else: ?>
            <?php foreach ($participants as $r): ?>
              <tr class="hover:bg-slate-50/70">
                <td class="py-3.5 px-4 font-mono font-bold text-slate-800 whitespace-nowrap"><?= esc($r['sl_code']) ?></td>
                <td class="py-3.5 px-4">
                  <p class="font-bold text-slate-900"><?= esc($r['full_name']) ?></p>
                  <?php if ($r['certificate_name'] !== '' && $r['certificate_name'] !== $r['full_name']): ?>
                    <p class="text-[11px] text-blue-700 font-semibold">Cert: <?= esc($r['certificate_name']) ?></p>
                  <?php endif; ?>
                  <?php if (!empty($r['designation'])): ?>
                    <p class="text-[11px] text-slate-500"><?= esc($r['designation']) ?></p>
                  <?php endif; ?>
                </td>
                <td class="py-3.5 px-4">
                  <p class="font-semibold text-slate-800"><?= esc($r['organization'] ?: '—') ?></p>
                  <p class="text-[11px] text-indigo-700 font-semibold"><?= esc($r['role'] ?: 'Participant') ?></p>
                </td>
                <td class="py-3.5 px-4">
                  <p class="text-slate-700"><?= esc($r['email'] ?: '—') ?></p>
                  <p class="text-[11px] text-slate-500 font-mono"><?= esc($r['phone']) ?></p>
                </td>
                <td class="py-3.5 px-4 whitespace-nowrap">
                  <?php if (!empty($r['approved'])): ?>
                    <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">Approved</span>
                  <?php else: ?>
                    <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-amber-50 text-amber-800 border border-amber-200">Pending</span>
                  <?php endif; ?>
                </td>
                <td class="py-3.5 px-4 text-right whitespace-nowrap">
                  <div class="inline-flex items-center gap-1.5">
                    <button
                      type="button"
                      onclick='openEditParticipant(<?= json_encode($r, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'
                      class="px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 font-semibold cursor-pointer"
                    >
                      Edit
                    </button>
                    <form action="<?= base_url("admin/programs/{$pid}/participants/{$r['id']}/delete") ?>" method="POST" class="inline" onsubmit="return confirm('Delete participant &quot;<?= esc($r['full_name']) ?>&quot;?');">
                      <?= csrf_field() ?>
                      <button type="submit" class="px-2.5 py-1.5 rounded-lg border border-red-200 bg-red-50 hover:bg-red-100 text-red-700 font-semibold cursor-pointer">
                        Delete
                      </button>
                    </form>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- Add Participant Dialog -->
<dialog id="add-participant-dialog" class="m-auto w-full max-w-xl rounded-2xl bg-white border border-slate-200 p-0 shadow-2xl">
  <div class="px-6 py-4 bg-[#192244] text-white flex items-center justify-between">
    <h3 class="text-sm font-bold">Add Participant</h3>
    <button type="button" onclick="this.closest('dialog').close()" class="text-slate-300 hover:text-white cursor-pointer"><?= svg_icon('x', 'w-4 h-4') ?></button>
  </div>
  <form action="<?= base_url("admin/programs/{$pid}/participants/store") ?>" method="POST" class="p-6 space-y-4 text-xs">
    <?= csrf_field() ?>
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
      <div>
        <label class="block font-bold text-slate-700">Full Name <span class="text-red-500">*</span></label>
        <input type="text" name="full_name" required class="mt-1 w-full px-3 py-2 rounded-lg border border-slate-300">
      </div>
      <div>
        <label class="block font-bold text-slate-700">Name on Certificate</label>
        <input type="text" name="certificate_name" placeholder="Same as full name if empty" class="mt-1 w-full px-3 py-2 rounded-lg border border-slate-300">
      </div>
      <div>
        <label class="block font-bold text-slate-700">Email</label>
        <input type="email" name="email" class="mt-1 w-full px-3 py-2 rounded-lg border border-slate-300">
      </div>
      <div>
        <label class="block font-bold text-slate-700">Phone</label>
        <input type="text" name="phone" class="mt-1 w-full px-3 py-2 rounded-lg border border-slate-300">
      </div>
      <div>
        <label class="block font-bold text-slate-700">Organization / Institution</label>
        <input type="text" name="organization" class="mt-1 w-full px-3 py-2 rounded-lg border border-slate-300">
      </div>
      <div>
        <label class="block font-bold text-slate-700">Designation</label>
        <input type="text" name="designation" class="mt-1 w-full px-3 py-2 rounded-lg border border-slate-300">
      </div>
      <div>
        <label class="block font-bold text-slate-700">Role</label>
        <input type="text" name="role" value="Participant" class="mt-1 w-full px-3 py-2 rounded-lg border border-slate-300">
      </div>
      <div>
        <label class="block font-bold text-slate-700">Custom SL Code (Optional)</label>
        <input type="text" name="sl_code" placeholder="Auto-generated if blank" class="mt-1 w-full px-3 py-2 rounded-lg border border-slate-300 font-mono uppercase">
      </div>
    </div>
    <label class="inline-flex items-center gap-2 font-semibold text-slate-700 cursor-pointer">
      <input type="checkbox" name="approved" value="1" checked class="rounded text-emerald-600">
      Auto-approve certificate immediately
    </label>
    <div class="pt-2 flex justify-end gap-2">
      <button type="button" onclick="this.closest('dialog').close()" class="px-4 py-2 rounded-lg border border-slate-300 font-semibold cursor-pointer">Cancel</button>
      <button type="submit" class="px-5 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-bold cursor-pointer">Save Participant</button>
    </div>
  </form>
</dialog>

<!-- Edit Participant Dialog -->
<dialog id="edit-participant-dialog" class="m-auto w-full max-w-xl rounded-2xl bg-white border border-slate-200 p-0 shadow-2xl">
  <div class="px-6 py-4 bg-[#192244] text-white flex items-center justify-between">
    <h3 class="text-sm font-bold">Edit Participant</h3>
    <button type="button" onclick="this.closest('dialog').close()" class="text-slate-300 hover:text-white cursor-pointer"><?= svg_icon('x', 'w-4 h-4') ?></button>
  </div>
  <form id="edit-participant-form" method="POST" class="p-6 space-y-4 text-xs">
    <?= csrf_field() ?>
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
      <div>
        <label class="block font-bold text-slate-700">Full Name <span class="text-red-500">*</span></label>
        <input type="text" id="ep-full-name" name="full_name" required class="mt-1 w-full px-3 py-2 rounded-lg border border-slate-300">
      </div>
      <div>
        <label class="block font-bold text-slate-700">Name on Certificate</label>
        <input type="text" id="ep-cert-name" name="certificate_name" class="mt-1 w-full px-3 py-2 rounded-lg border border-slate-300">
      </div>
      <div>
        <label class="block font-bold text-slate-700">Email</label>
        <input type="email" id="ep-email" name="email" class="mt-1 w-full px-3 py-2 rounded-lg border border-slate-300">
      </div>
      <div>
        <label class="block font-bold text-slate-700">Phone</label>
        <input type="text" id="ep-phone" name="phone" class="mt-1 w-full px-3 py-2 rounded-lg border border-slate-300">
      </div>
      <div>
        <label class="block font-bold text-slate-700">Organization</label>
        <input type="text" id="ep-org" name="organization" class="mt-1 w-full px-3 py-2 rounded-lg border border-slate-300">
      </div>
      <div>
        <label class="block font-bold text-slate-700">Designation</label>
        <input type="text" id="ep-desig" name="designation" class="mt-1 w-full px-3 py-2 rounded-lg border border-slate-300">
      </div>
      <div>
        <label class="block font-bold text-slate-700">Role</label>
        <input type="text" id="ep-role" name="role" class="mt-1 w-full px-3 py-2 rounded-lg border border-slate-300">
      </div>
      <div>
        <label class="block font-bold text-slate-700">SL Code</label>
        <input type="text" id="ep-sl" name="sl_code" required class="mt-1 w-full px-3 py-2 rounded-lg border border-slate-300 font-mono uppercase">
      </div>
    </div>
    <div class="pt-2 flex justify-end gap-2">
      <button type="button" onclick="this.closest('dialog').close()" class="px-4 py-2 rounded-lg border border-slate-300 font-semibold cursor-pointer">Cancel</button>
      <button type="submit" class="px-5 py-2 rounded-lg bg-[#192244] text-white font-bold cursor-pointer">Update</button>
    </div>
  </form>
</dialog>

<!-- CSV Import Dialog -->
<dialog id="import-csv-dialog" class="m-auto w-full max-w-lg rounded-2xl bg-white border border-slate-200 p-0 shadow-2xl">
  <div class="px-6 py-4 bg-[#192244] text-white flex items-center justify-between">
    <h3 class="text-sm font-bold">Bulk Import Participants (CSV)</h3>
    <button type="button" onclick="this.closest('dialog').close()" class="text-slate-300 hover:text-white cursor-pointer"><?= svg_icon('x', 'w-4 h-4') ?></button>
  </div>
  <form action="<?= base_url("admin/programs/{$pid}/participants/import") ?>" method="POST" enctype="multipart/form-data" class="p-6 space-y-4 text-xs">
    <?= csrf_field() ?>
    <div class="rounded-xl bg-slate-50 border border-slate-200 p-3.5 space-y-1.5">
      <p class="font-bold text-slate-800">Supported CSV Columns:</p>
      <p class="text-slate-600 font-mono text-[11px]">full_name, certificate_name, email, phone, organization, designation, role, extra_info, sl_code</p>
      <a href="<?= base_url("admin/programs/{$pid}/participants/sample-csv") ?>" class="inline-flex items-center gap-1 text-blue-600 font-bold hover:underline pt-1">
        <?= svg_icon('download', 'w-3.5 h-3.5') ?> Download Sample CSV Template
      </a>
    </div>
    <div>
      <label class="block font-bold text-slate-700">Select CSV File <span class="text-red-500">*</span></label>
      <input type="file" name="csv_file" accept=".csv,text/csv" required class="mt-1.5 w-full text-xs">
    </div>
    <label class="inline-flex items-center gap-2 font-semibold text-slate-700 cursor-pointer">
      <input type="checkbox" name="auto_approve" value="1" checked class="rounded text-emerald-600">
      Automatically approve imported certificates
    </label>
    <div class="pt-2 flex justify-end gap-2">
      <button type="button" onclick="this.closest('dialog').close()" class="px-4 py-2 rounded-lg border border-slate-300 font-semibold cursor-pointer">Cancel</button>
      <button type="submit" class="px-5 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-bold cursor-pointer">Import CSV</button>
    </div>
  </form>
</dialog>

<script>
  function openEditParticipant(row) {
    var form = document.getElementById('edit-participant-form');
    form.action = <?= json_encode(base_url("admin/programs/{$pid}/participants/")) ?> + row.id + '/update';
    document.getElementById('ep-full-name').value = row.full_name || '';
    document.getElementById('ep-cert-name').value = row.certificate_name || '';
    document.getElementById('ep-email').value = row.email || '';
    document.getElementById('ep-phone').value = row.phone || '';
    document.getElementById('ep-org').value = row.organization || '';
    document.getElementById('ep-desig').value = row.designation || '';
    document.getElementById('ep-role').value = row.role || 'Participant';
    document.getElementById('ep-sl').value = row.sl_code || '';
    document.getElementById('edit-participant-dialog').showModal();
  }
</script>
