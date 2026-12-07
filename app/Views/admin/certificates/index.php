<?php
$pid = (int)$program['id'];
$currentFilter = $currentFilter ?? 'all';
?>
<div class="space-y-5">
  <!-- Header Card -->
  <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs space-y-4">
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
      <div>
        <a href="<?= base_url('admin/programs') ?>" class="inline-flex items-center gap-1 text-xs font-bold text-slate-500 hover:text-slate-900">
          <?= svg_icon('arrow-left', 'w-3.5 h-3.5') ?> Programs
        </a>
        <div class="flex flex-wrap items-center gap-2.5 mt-1">
          <h2 class="text-lg font-extrabold text-slate-900 font-display"><?= esc($program['name']) ?> — Certificate Studio</h2>
          <?php if (!empty($sampleSizeStr)): ?>
            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-mono font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
              PDF Size: ~<?= esc($sampleSizeStr) ?>
            </span>
          <?php endif; ?>
        </div>
        <p class="text-xs text-slate-500 mt-1">
          Total: <strong><?= (int)$counts['all'] ?></strong>
          &bull; Approved: <strong class="text-emerald-700"><?= (int)$counts['approved'] ?></strong>
          &bull; Pending: <strong class="text-amber-700"><?= (int)$counts['pending'] ?></strong>
          &bull; Emailed: <strong class="text-blue-700"><?= (int)$counts['emailed'] ?></strong>
        </p>
      </div>

      <div class="flex flex-wrap items-center gap-2">
        <a href="<?= base_url("admin/programs/{$pid}/participants") ?>" class="px-3.5 py-2 rounded-xl border border-slate-300 bg-white hover:bg-slate-50 text-xs font-bold text-slate-700 inline-flex items-center gap-1.5">
          <?= svg_icon('users', 'w-3.5 h-3.5') ?> Participants
        </a>
        <a href="<?= base_url("admin/programs/{$pid}/edit") ?>" class="px-3.5 py-2 rounded-xl border border-slate-300 bg-white hover:bg-slate-50 text-xs font-bold text-slate-700 inline-flex items-center gap-1.5">
          <?= svg_icon('edit', 'w-3.5 h-3.5') ?> Edit Design
        </a>
        <?php if ($counts['pending'] > 0): ?>
          <form action="<?= base_url("admin/programs/{$pid}/certificates/approve-all") ?>" method="POST" onsubmit="return confirm('Approve all <?= (int)$counts['pending'] ?> pending certificates?');">
            <?= csrf_field() ?>
            <input type="hidden" name="filter" value="<?= esc($currentFilter) ?>">
            <button type="submit" class="px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-xs inline-flex items-center gap-1.5 cursor-pointer">
              <?= svg_icon('check', 'w-3.5 h-3.5') ?> Approve All (<?= (int)$counts['pending'] ?>)
            </button>
          </form>
        <?php endif; ?>
        <?php if ($counts['approved'] > 0): ?>
          <a href="<?= base_url("admin/programs/{$pid}/certificates/download-zip") ?>" class="px-3.5 py-2 rounded-xl bg-[#192244] hover:bg-slate-800 text-white text-xs font-bold inline-flex items-center gap-1.5">
            <?= svg_icon('zip', 'w-3.5 h-3.5') ?> Download All ZIP
          </a>
          <button type="button" id="bulk-mail-toggle-btn" onclick="toggleBulkMode()" class="px-3.5 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold inline-flex items-center gap-1.5 cursor-pointer">
            <?= svg_icon('mail', 'w-3.5 h-3.5') ?> <span id="bulk-mail-toggle-lbl">Bulk Send Email</span>
          </button>
        <?php endif; ?>
      </div>
    </div>

    <!-- Filter Pills & Search -->
    <div class="pt-3 border-t border-slate-100 flex flex-col md:flex-row md:items-center justify-between gap-3">
      <div class="inline-flex flex-wrap items-center gap-1 p-1 bg-slate-100 rounded-xl border border-slate-200">
        <?php
        $tabs = [
            'all'      => 'All (' . $counts['all'] . ')',
            'approved' => 'Approved (' . $counts['approved'] . ')',
            'pending'  => 'Pending (' . $counts['pending'] . ')',
            'unsent'   => 'Unsent (' . $counts['unsent'] . ')',
            'emailed'  => 'Emailed (' . $counts['emailed'] . ')',
        ];
        foreach ($tabs as $tKey => $tLabel):
            $active = ($currentFilter === $tKey);
        ?>
          <a href="<?= base_url("admin/programs/{$pid}/certificates" . ($tKey === 'all' ? '' : "?filter={$tKey}")) ?>" class="px-3 py-1.5 rounded-lg text-xs font-bold transition <?= $active ? 'bg-slate-900 text-white' : 'text-slate-600 hover:text-slate-900' ?>">
            <?= esc($tLabel) ?>
          </a>
        <?php endforeach; ?>
      </div>

      <input type="text" id="cert-search" oninput="filterCertRows()" placeholder="Filter by SL, name, email, org..." class="w-full md:w-72 px-3.5 py-2 rounded-xl border border-slate-300 text-xs">
    </div>
  </div>

  <!-- Bulk Mail Toolbar -->
  <div id="bulk-mail-bar" class="hidden bg-blue-50 border border-blue-200 rounded-2xl px-5 py-3.5 flex flex-wrap items-center justify-between gap-3 text-xs">
    <div class="flex flex-wrap items-center gap-2.5">
      <span id="bulk-selected-pill" class="px-2.5 py-1 rounded-full bg-blue-600 text-white font-bold">0 selected</span>
      <button type="button" onclick="selectUnsentRows()" class="px-3 py-1.5 rounded-lg border border-blue-200 bg-white text-blue-700 font-semibold cursor-pointer">Select Unsent Approved</button>
      <button type="button" onclick="clearBulkRows()" class="px-3 py-1.5 rounded-lg border border-slate-200 bg-white text-slate-600 font-semibold cursor-pointer">Clear</button>
    </div>
    <div class="flex items-center gap-2">
      <button type="button" id="bulk-execute-btn" disabled onclick="executeBulkSend()" class="px-4 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 disabled:opacity-50 text-white font-bold inline-flex items-center gap-1.5 cursor-pointer">
        <?= svg_icon('send', 'w-3.5 h-3.5') ?> <span id="bulk-execute-lbl">Send Selected (0)</span>
      </button>
      <button type="button" onclick="toggleBulkMode(false)" class="px-3 py-2 rounded-lg border border-slate-300 bg-white text-slate-700 font-semibold cursor-pointer">Cancel</button>
    </div>
  </div>

  <!-- Live Mail Status Banner -->
  <div id="mail-status-banner" class="hidden rounded-2xl p-4 text-xs font-semibold"></div>

  <!-- Table -->
  <div class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
    <div class="overflow-x-auto">
      <table class="w-full text-left border-collapse text-xs">
        <thead>
          <tr class="border-b border-slate-200 bg-slate-50 text-[11px] font-bold uppercase tracking-wider text-slate-500">
            <th class="bulk-col hidden py-3.5 px-4 w-10">
              <input type="checkbox" id="bulk-select-all" onchange="toggleSelectAll(this.checked)" class="rounded">
            </th>
            <th class="py-3.5 px-4">SL Code</th>
            <th class="py-3.5 px-4">Participant &amp; Certificate Name</th>
            <th class="py-3.5 px-4">Email &amp; Org</th>
            <th class="py-3.5 px-4">Status</th>
            <th class="py-3.5 px-4 text-right">Actions</th>
          </tr>
        </thead>
        <tbody id="cert-tbody" class="divide-y divide-slate-100">
          <?php if (empty($participants)): ?>
            <tr><td colspan="6" class="py-10 text-center text-slate-500">No participants match this filter.</td></tr>
          <?php else: ?>
            <?php foreach ($participants as $r): ?>
              <?php
              $isApproved = !empty($r['approved']);
              $isSent = !empty($r['emailed_at']);
              $certName = trim((string)($r['certificate_name'] !== '' ? $r['certificate_name'] : $r['full_name']));
              $searchHay = strtolower($r['sl_code'] . ' ' . $r['full_name'] . ' ' . $certName . ' ' . $r['email'] . ' ' . $r['organization']);
              ?>
              <tr class="cert-row hover:bg-slate-50/70" data-id="<?= (int)$r['id'] ?>" data-search="<?= esc($searchHay) ?>">
                <td class="bulk-col hidden py-3.5 px-4">
                  <?php if ($isApproved && !empty($r['email'])): ?>
                    <input type="checkbox" class="bulk-cb rounded" value="<?= (int)$r['id'] ?>" data-sent="<?= $isSent ? '1' : '0' ?>" onchange="updateBulkUi()">
                  <?php endif; ?>
                </td>
                <td class="py-3.5 px-4 whitespace-nowrap">
                  <span data-sl-cell="<?= (int)$r['id'] ?>" class="px-2.5 py-1 rounded-md bg-slate-100 border border-slate-200 font-mono font-bold text-slate-800">
                    <?= esc($r['sl_code']) ?>
                  </span>
                </td>
                <td class="py-3.5 px-4">
                  <p data-name-cell="<?= (int)$r['id'] ?>" class="font-bold text-slate-900"><?= esc($certName) ?></p>
                  <?php if ($certName !== $r['full_name']): ?>
                    <p class="text-[11px] text-slate-400">Reg: <?= esc($r['full_name']) ?></p>
                  <?php endif; ?>
                </td>
                <td class="py-3.5 px-4">
                  <p class="text-slate-700"><?= esc($r['email'] ?: '—') ?></p>
                  <p class="text-[11px] text-slate-500"><?= esc($r['organization'] ?: '—') ?></p>
                </td>
                <td class="py-3.5 px-4 whitespace-nowrap">
                  <?php if ($isApproved): ?>
                    <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">Approved</span>
                    <div data-mail-badge="<?= (int)$r['id'] ?>" class="mt-1">
                      <?php if ($isSent): ?>
                        <span class="text-[10px] font-semibold text-blue-700">Sent <?= esc($r['emailed_at']) ?></span>
                      <?php elseif (!empty($r['last_mail_error'])): ?>
                        <span class="text-[10px] font-semibold text-red-600" title="<?= esc($r['last_mail_error']) ?>">Last send failed</span>
                      <?php endif; ?>
                    </div>
                  <?php else: ?>
                    <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-amber-50 text-amber-800 border border-amber-200">Pending</span>
                  <?php endif; ?>
                </td>
                <td class="py-3.5 px-4 text-right whitespace-nowrap">
                  <div class="inline-flex items-center gap-1.5">
                    <?php if (!$isApproved): ?>
                      <form action="<?= base_url("admin/programs/{$pid}/certificates/approve/{$r['id']}") ?>" method="POST" class="inline">
                        <?= csrf_field() ?>
                        <input type="hidden" name="filter" value="<?= esc($currentFilter) ?>">
                        <button type="submit" class="px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-bold cursor-pointer">
                          Approve
                        </button>
                      </form>
                    <?php else: ?>
                      <button
                        type="button"
                        onclick='openPreviewModal(<?= (int)$r["id"] ?>, <?= json_encode($certName) ?>, <?= json_encode($r["sl_code"]) ?>)'
                        class="px-2.5 py-1.5 rounded-lg bg-[#192244] hover:bg-slate-800 text-white font-bold inline-flex items-center gap-1 cursor-pointer"
                      >
                        <?= svg_icon('eye', 'w-3.5 h-3.5') ?> Preview / Edit
                      </button>
                      <a
                        href="<?= base_url("admin/programs/{$pid}/certificates/download/{$r['id']}") ?>"
                        class="px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 font-semibold inline-flex items-center gap-1"
                        title="Download PDF"
                      >
                        <?= svg_icon('download', 'w-3.5 h-3.5') ?> PDF
                      </a>
                      <?php if (!empty($r['email'])): ?>
                        <button
                          type="button"
                          data-send-btn="<?= (int)$r['id'] ?>"
                          onclick="sendSingleMail(<?= (int)$r['id'] ?>, this)"
                          class="px-2.5 py-1.5 rounded-lg <?= $isSent ? 'border border-blue-200 bg-blue-50 text-blue-700' : 'bg-blue-600 hover:bg-blue-700 text-white' ?> font-bold inline-flex items-center gap-1 cursor-pointer"
                        >
                          <?= svg_icon('mail', 'w-3.5 h-3.5') ?> <?= $isSent ? 'Resend' : 'Send' ?>
                        </button>
                      <?php endif; ?>
                      <form action="<?= base_url("admin/programs/{$pid}/certificates/revoke/{$r['id']}") ?>" method="POST" class="inline" onsubmit="return confirm('Revoke approval for <?= esc($certName) ?>?');">
                        <?= csrf_field() ?>
                        <input type="hidden" name="filter" value="<?= esc($currentFilter) ?>">
                        <button type="submit" class="px-2 py-1.5 rounded-lg border border-slate-200 bg-white hover:bg-red-50 hover:text-red-700 text-slate-500 font-semibold cursor-pointer">
                          Revoke
                        </button>
                      </form>
                    <?php endif; ?>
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

<!-- Preview & Edit Certificate Dialog -->
<dialog id="cert-preview-dialog" class="m-auto w-full max-w-5xl rounded-2xl bg-white border border-slate-200 p-0 shadow-2xl overflow-hidden">
  <div class="px-6 py-4 bg-[#192244] text-white flex items-center justify-between">
    <div>
      <h3 class="text-sm font-bold">Certificate PDF Preview &amp; Quick Edit</h3>
      <p class="text-[11px] text-slate-300">Server-rendered lightweight vector PDF</p>
    </div>
    <div class="flex items-center gap-3">
      <span id="modal-pdf-size" class="px-2.5 py-1 rounded-full bg-emerald-500/20 border border-emerald-400/30 text-emerald-200 text-[11px] font-mono font-bold">...</span>
      <button type="button" onclick="this.closest('dialog').close()" class="text-slate-300 hover:text-white cursor-pointer"><?= svg_icon('x', 'w-4 h-4') ?></button>
    </div>
  </div>

  <div class="p-6 grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
    <div class="lg:col-span-2 pdf-preview-frame rounded-xl border border-slate-200 p-2">
      <iframe id="modal-pdf-frame" class="w-full h-[420px] rounded-lg bg-white"></iframe>
    </div>

    <div class="space-y-4 text-xs">
      <div>
        <label class="block font-bold text-slate-700">Name on Certificate</label>
        <input type="text" id="modal-cert-name" class="mt-1.5 w-full px-3 py-2 rounded-xl border border-slate-300 text-sm font-semibold">
      </div>
      <div>
        <label class="block font-bold text-slate-700">Serial Number (SL)</label>
        <input type="text" id="modal-cert-sl" class="mt-1.5 w-full px-3 py-2 rounded-xl border border-slate-300 text-sm font-mono font-bold uppercase">
      </div>
      <div id="modal-feedback" class="hidden rounded-xl p-3 font-semibold"></div>
      <div class="flex flex-col gap-2 pt-1">
        <button type="button" onclick="saveModalInfo()" class="w-full py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold cursor-pointer">
          Save &amp; Refresh Preview
        </button>
        <a id="modal-download-link" href="#" class="w-full py-2.5 rounded-xl bg-[#192244] hover:bg-slate-800 text-white font-bold text-center inline-flex items-center justify-center gap-1.5">
          <?= svg_icon('download', 'w-4 h-4') ?> Download PDF
        </a>
        <a id="modal-verify-link" href="#" target="_blank" class="w-full py-2 rounded-xl border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 font-semibold text-center">
          Open Public Verify Page
        </a>
      </div>
    </div>
  </div>
</dialog>

<script>
  var csrfToken = <?= json_encode(csrf_token()) ?>;
  var progId = <?= (int)$pid ?>;
  var baseUrl = <?= json_encode(base_url()) ?>;
  var activeParticipantId = null;

  function filterCertRows() {
    var q = (document.getElementById('cert-search').value || '').trim().toLowerCase();
    document.querySelectorAll('#cert-tbody .cert-row').forEach(function (tr) {
      var hay = tr.getAttribute('data-search') || '';
      tr.style.display = (!q || hay.indexOf(q) !== -1) ? '' : 'none';
    });
  }

  function openPreviewModal(pid, certName, slCode) {
    activeParticipantId = pid;
    document.getElementById('modal-cert-name').value = certName || '';
    document.getElementById('modal-cert-sl').value = slCode || '';
    document.getElementById('modal-feedback').classList.add('hidden');
    loadModalPdf(pid, slCode);
    document.getElementById('cert-preview-dialog').showModal();
  }

  function loadModalPdf(pid, slCode) {
    var inlineUrl = baseUrl + 'admin/programs/' + progId + '/certificates/download/' + pid + '?inline=1&t=' + Date.now();
    var dlUrl = baseUrl + 'admin/programs/' + progId + '/certificates/download/' + pid;
    document.getElementById('modal-pdf-frame').src = inlineUrl;
    document.getElementById('modal-download-link').href = dlUrl;
    document.getElementById('modal-verify-link').href = baseUrl + 'verify/' + encodeURIComponent(slCode || '');
    var sizeBadge = document.getElementById('modal-pdf-size');
    sizeBadge.textContent = '...';
    fetch(inlineUrl, { method: 'HEAD' }).then(function (r) {
      var bytes = parseInt(r.headers.get('X-Certificate-Size-Bytes') || r.headers.get('Content-Length') || '0', 10);
      sizeBadge.textContent = bytes > 0 ? ((bytes / 1024).toFixed(1) + ' KB') : 'KB PDF';
    }).catch(function () {});
  }

  async function saveModalInfo() {
    if (!activeParticipantId) return;
    var fd = new FormData();
    fd.append('_csrf', csrfToken);
    fd.append('certificate_name', document.getElementById('modal-cert-name').value.trim());
    fd.append('sl_code', document.getElementById('modal-cert-sl').value.trim());
    var fb = document.getElementById('modal-feedback');
    try {
      var res = await fetch(baseUrl + 'admin/programs/' + progId + '/certificates/update-info/' + activeParticipantId, {
        method: 'POST',
        headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
        body: fd
      });
      var data = await res.json();
      if (!res.ok || !data.success) {
        fb.className = 'rounded-xl p-3 font-semibold bg-red-50 border border-red-200 text-red-700';
        fb.textContent = (data && data.message) || 'Save failed.';
        fb.classList.remove('hidden');
        return;
      }
      fb.className = 'rounded-xl p-3 font-semibold bg-emerald-50 border border-emerald-200 text-emerald-800';
      fb.textContent = 'Saved! Refreshing preview...';
      fb.classList.remove('hidden');

      var nameEl = document.querySelector('[data-name-cell="' + activeParticipantId + '"]');
      if (nameEl) nameEl.textContent = data.certificate_name;
      var slEl = document.querySelector('[data-sl-cell="' + activeParticipantId + '"]');
      if (slEl) slEl.textContent = data.sl_code;

      loadModalPdf(activeParticipantId, data.sl_code);
    } catch (e) {
      fb.className = 'rounded-xl p-3 font-semibold bg-red-50 border border-red-200 text-red-700';
      fb.textContent = 'Network error while saving.';
      fb.classList.remove('hidden');
    }
  }

  function showMailBanner(msg, isError) {
    var b = document.getElementById('mail-status-banner');
    b.className = isError
      ? 'rounded-2xl p-4 text-xs font-semibold bg-red-50 border border-red-200 text-red-800'
      : 'rounded-2xl p-4 text-xs font-semibold bg-emerald-50 border border-emerald-200 text-emerald-800';
    b.textContent = msg;
    b.classList.remove('hidden');
  }

  async function sendSingleMail(pid, btn) {
    var orig = btn ? btn.innerHTML : '';
    if (btn) {
      btn.disabled = true;
      btn.textContent = 'Sending...';
    }
    try {
      var fd = new FormData();
      fd.append('_csrf', csrfToken);
      var res = await fetch(baseUrl + 'admin/programs/' + progId + '/certificates/send-mail/' + pid, {
        method: 'POST',
        headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
        body: fd
      });
      var data = await res.json();
      if (!res.ok || !data.success) {
        showMailBanner((data && data.message) || 'Email failed.', true);
        if (btn) { btn.disabled = false; btn.innerHTML = orig; }
        return false;
      }
      var badgeSlot = document.querySelector('[data-mail-badge="' + pid + '"]');
      if (badgeSlot) {
        badgeSlot.innerHTML = '<span class="text-[10px] font-semibold text-blue-700">Sent ' + data.sent_at + '</span>';
      }
      if (btn) {
        btn.disabled = false;
        btn.className = 'px-2.5 py-1.5 rounded-lg border border-blue-200 bg-blue-50 text-blue-700 font-bold inline-flex items-center gap-1 cursor-pointer';
        btn.textContent = 'Resend';
      }
      showMailBanner(data.message, false);
      return true;
    } catch (e) {
      showMailBanner('Network error sending email.', true);
      if (btn) { btn.disabled = false; btn.innerHTML = orig; }
      return false;
    }
  }

  var bulkOpen = false;
  function toggleBulkMode(force) {
    bulkOpen = (typeof force === 'boolean') ? force : !bulkOpen;
    document.getElementById('bulk-mail-bar').classList.toggle('hidden', !bulkOpen);
    document.querySelectorAll('.bulk-col').forEach(function (el) {
      el.classList.toggle('hidden', !bulkOpen);
    });
    if (!bulkOpen) clearBulkRows();
    updateBulkUi();
  }

  function toggleSelectAll(checked) {
    document.querySelectorAll('.bulk-cb').forEach(function (cb) {
      var tr = cb.closest('tr');
      if (!tr || tr.style.display !== 'none') cb.checked = checked;
    });
    updateBulkUi();
  }

  function selectUnsentRows() {
    document.querySelectorAll('.bulk-cb').forEach(function (cb) {
      var tr = cb.closest('tr');
      var visible = !tr || tr.style.display !== 'none';
      cb.checked = visible && cb.getAttribute('data-sent') === '0';
    });
    updateBulkUi();
  }

  function clearBulkRows() {
    document.querySelectorAll('.bulk-cb').forEach(function (cb) { cb.checked = false; });
    var allCb = document.getElementById('bulk-select-all');
    if (allCb) allCb.checked = false;
    updateBulkUi();
  }

  function updateBulkUi() {
    var checked = document.querySelectorAll('.bulk-cb:checked').length;
    document.getElementById('bulk-selected-pill').textContent = checked + ' selected';
    document.getElementById('bulk-execute-lbl').textContent = 'Send Selected (' + checked + ')';
    document.getElementById('bulk-execute-btn').disabled = checked === 0;
  }

  async function executeBulkSend() {
    var cbs = Array.from(document.querySelectorAll('.bulk-cb:checked'));
    if (!cbs.length) return;
    if (!confirm('Send lightweight certificate PDF emails to ' + cbs.length + ' selected participant(s)?')) return;

    var btn = document.getElementById('bulk-execute-btn');
    btn.disabled = true;
    var okCount = 0, failCount = 0;

    for (var i = 0; i < cbs.length; i++) {
      var pid = cbs[i].value;
      document.getElementById('bulk-execute-lbl').textContent = 'Sending ' + (i + 1) + '/' + cbs.length + '...';
      var rowBtn = document.querySelector('[data-send-btn="' + pid + '"]');
      var ok = await sendSingleMail(pid, rowBtn);
      if (ok) {
        okCount++;
        cbs[i].setAttribute('data-sent', '1');
        cbs[i].checked = false;
      } else {
        failCount++;
      }
    }

    updateBulkUi();
    showMailBanner('Bulk send completed: ' + okCount + ' sent, ' + failCount + ' failed.', failCount > 0);
  }
</script>
