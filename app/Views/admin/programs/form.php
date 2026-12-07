<?php
$isNew = !empty($isNew);
$progId = (int)($program['id'] ?? 0);
$sigCount = max(1, count($signatories ?? []));
$layout = App\Libraries\CertificatePdf::parseLayout($program, $sigCount);
$tpl = $program['template_style'] ?? 'sqat';
$nameFont = $program['name_font'] ?? 'script';
$bgOpacity = isset($program['bg_opacity']) ? (int)$program['bg_opacity'] : 100;
$showWaves = isset($program['show_waves']) ? !empty($program['show_waves']) : true;
$slPrefixSample = strtoupper(trim((string)($program['sl_prefix'] ?? 'CERT'))) . '-' . str_pad('1', max(2, (int)($program['sl_padding'] ?? 4)), '0', STR_PAD_LEFT);
?>
<style>
  @font-face {
    font-family: 'Great Vibes';
    src: url('<?= base_url('assets/fonts/GreatVibes-Regular.ttf') ?>') format('truetype');
    font-weight: 400;
    font-style: normal;
  }
  .studio-handle {
    touch-action: none;
    user-select: none;
    cursor: grab;
    transition: box-shadow 0.12s ease;
  }
  .studio-handle:active {
    cursor: grabbing;
  }
  .studio-handle:hover {
    outline: 1.5px dashed rgba(59, 130, 246, 0.7);
    outline-offset: 3px;
  }
  .studio-handle.is-selected {
    outline: 2px solid #10b981;
    outline-offset: 4px;
    background: rgba(255, 255, 255, 0.55);
    border-radius: 6px;
    z-index: 30;
  }
</style>

<div class="space-y-6">
  <!-- Top Breadcrumb & Quick Actions -->
  <div class="flex flex-wrap items-center justify-between gap-3">
    <a href="<?= base_url('admin/programs') ?>" class="inline-flex items-center gap-1.5 text-xs font-bold text-slate-600 hover:text-slate-900">
      <?= svg_icon('arrow-left', 'w-4 h-4') ?> Back to Programs
    </a>
    <?php if (!$isNew && $progId > 0): ?>
      <div class="flex flex-wrap items-center gap-2">
        <a href="<?= base_url('admin/programs/' . $progId . '/participants') ?>" class="px-3.5 py-2 rounded-xl border border-slate-300 bg-white hover:bg-slate-50 text-xs font-bold text-slate-700 inline-flex items-center gap-1.5">
          <?= svg_icon('users', 'w-3.5 h-3.5') ?> Manage Participants
        </a>
        <a href="<?= base_url('admin/programs/' . $progId . '/certificates') ?>" class="px-3.5 py-2 rounded-xl bg-[#192244] hover:bg-slate-800 text-white text-xs font-bold inline-flex items-center gap-1.5">
          <?= svg_icon('award', 'w-3.5 h-3.5') ?> Certificate Studio
        </a>
      </div>
    <?php endif; ?>
  </div>

  <form id="program-builder-form" action="<?= base_url('admin/programs/save') ?>" method="POST" enctype="multipart/form-data" class="space-y-6">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= esc((string)$progId) ?>">
    <input type="hidden" id="layout-json-input" name="layout_json" value="<?= esc(json_encode($layout, JSON_UNESCAPED_SLASHES)) ?>">
    <input type="hidden" id="inp-apply-template-bg" name="apply_template_bg" value="">
    <input type="hidden" id="inp-apply-template-logo-left" name="apply_template_logo_left" value="">
    <input type="hidden" id="inp-apply-template-logo-center" name="apply_template_logo_center" value="">
    <input type="hidden" id="inp-apply-template-logo-right" name="apply_template_logo_right" value="">

    <!-- ================================================================== -->
    <!-- INTERACTIVE VISUAL CERTIFICATE STUDIO (DRAG, RESIZE & TOGGLE ALL)  -->
    <!-- ================================================================== -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
      <div class="px-5 py-4 bg-[#192244] text-white flex flex-wrap items-center justify-between gap-3">
        <div>
          <h2 class="text-sm sm:text-base font-bold font-display">Visual Certificate Designer — Drag &amp; Customize Every Component</h2>
          <p class="text-[11px] text-slate-300">Click or drag any component (Name, SL, QR, Heading, Body, Logos, Signatories) to move, resize, or toggle visibility.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
          <button type="button" onclick="applyPresetNameSlQrOnly()" class="px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-500 text-white text-[11px] font-bold cursor-pointer transition">
            Name + SL + QR Only
          </button>
          <button type="button" onclick="saveCurrentAsTemplate()" class="px-3 py-1.5 rounded-lg bg-blue-600 hover:bg-blue-500 text-white text-[11px] font-bold cursor-pointer transition">
            Save as Template
          </button>
          <button type="button" onclick="resetCurrentTemplateLayout()" class="px-3 py-1.5 rounded-lg bg-white/10 hover:bg-white/20 text-white text-[11px] font-semibold cursor-pointer transition">
            Reset Positions
          </button>
          <button type="submit" class="px-4 py-1.5 rounded-lg bg-amber-500 hover:bg-amber-400 text-slate-950 text-[11px] font-extrabold cursor-pointer transition shadow">
            <?= $isNew ? 'Save Program' : 'Save Changes' ?>
          </button>
        </div>
      </div>

      <!-- 10 Built-in Template Gallery Strip -->
      <div class="px-5 py-3.5 bg-slate-50 border-b border-slate-200 space-y-3">
        <div class="flex flex-wrap items-center justify-between gap-2">
          <span class="text-[11px] font-bold uppercase tracking-wider text-slate-600">Choose Certificate Template (10 Vector Styles + Blank Demo Mode)</span>
          <span class="text-[11px] text-slate-400">Switching style applies recommended colors &amp; positions</span>
        </div>
        <div class="grid grid-cols-2 sm:grid-cols-5 gap-2">
          <?php
          $styles = [
              'sqat'      => ['Symposium Classic', '#142b72', '#d49e2a', 'Waves & notched seal'],
              'royal'     => ['Royal Seal',        '#4c1d95', '#d97706', 'Ribbon & gold rosette'],
              'geometric' => ['Geometric Pro',     '#0f172a', '#0ea5e9', 'Diagonal corner facets'],
              'emerald'   => ['Emerald Wave',      '#065f46', '#d97706', 'Sweeping wave header'],
              'academic'  => ['Academic Crest',    '#7f1d1d', '#b45309', 'Parchment & dotted frame'],
              'minimal'   => ['Minimalist Swiss',  '#111827', '#10b981', 'Crisp bars & L-brackets'],
              'classic'   => ['Classic Ivory',     '#1e3a8a', '#c9a227', 'Warm triple frame'],
              'modern'    => ['Modern Clean',      '#0f766e', '#f59e0b', 'Bold left accent bar'],
              'executive' => ['Executive Band',    '#1e293b', '#eab308', 'Dark top header band'],
              'custom'    => ['Full Demo Template', '#142b72', '#d49e2a', 'Name + SL + QR only'],
          ];
          foreach ($styles as $sKey => $sMeta):
              $sLabel = $sMeta[0];
              $sPrim  = $sMeta[1];
              $sAcc   = $sMeta[2];
              $sSub   = $sMeta[3];
              $isActive = ($tpl === $sKey);
          ?>
            <label class="tpl-radio-card cursor-pointer rounded-xl border p-2.5 transition flex flex-col gap-1 <?= $isActive ? 'border-emerald-600 bg-emerald-50 text-emerald-900 ring-1 ring-emerald-600' : 'border-slate-200 bg-white text-slate-700 hover:bg-slate-100' ?>">
              <div class="flex items-center justify-between gap-1.5">
                <span class="inline-flex items-center gap-1.5 text-xs font-bold leading-tight">
                  <input type="radio" name="template_style" value="<?= $sKey ?>" <?= $isActive ? 'checked' : '' ?> onchange="onTemplateStyleChange(this.value)" class="text-emerald-600">
                  <span><?= esc($sLabel) ?></span>
                </span>
                <span class="inline-flex items-center shrink-0">
                  <span class="w-2.5 h-2.5 rounded-full border border-black/10" style="background: <?= esc($sPrim) ?>"></span>
                  <span class="w-2.5 h-2.5 rounded-full border border-black/10 -ml-1" style="background: <?= esc($sAcc) ?>"></span>
                </span>
              </div>
              <span class="text-[10px] text-slate-500 pl-4 leading-tight"><?= esc($sSub) ?></span>
            </label>
          <?php endforeach; ?>
        </div>

        <!-- Saved Custom Templates Shelf -->
        <div class="pt-2 border-t border-slate-200/80 flex flex-wrap items-center gap-2">
          <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500 mr-1">My Saved Templates:</span>
          <div id="saved-templates-shelf" class="flex flex-wrap items-center gap-2"></div>
        </div>
      </div>

      <!-- Component Visibility & Selection Bar -->
      <div class="px-5 py-2.5 bg-white border-b border-slate-200 flex flex-wrap items-center gap-1.5 text-[11px]">
        <span class="font-bold text-slate-500 uppercase tracking-wider mr-1">Layers:</span>
        <button type="button" id="chip-border" onclick="toggleLayerBool('show_border')" class="px-2.5 py-1 rounded-lg border font-semibold cursor-pointer transition">Border</button>
        <label class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg border border-slate-200 bg-slate-50 font-semibold text-slate-700 cursor-pointer">
          <input type="checkbox" id="chk-show-waves" name="show_waves" value="1" <?= $showWaves ? 'checked' : '' ?> onchange="refreshStudio()" class="rounded text-emerald-600">
          Waves
        </label>
        <?php
        $layerChips = [
            ['key' => 'show_logo_left',   'comp' => 'logo_left',   'label' => 'Left Logo'],
            ['key' => 'show_logo_center', 'comp' => 'logo_center', 'label' => 'Center Logo'],
            ['key' => 'show_logo_right',  'comp' => 'logo_right',  'label' => 'Right Logo'],
            ['key' => 'show_organizer',   'comp' => 'organizer',   'label' => 'Organizer'],
            ['key' => 'show_title',       'comp' => 'title',       'label' => 'Heading'],
            ['key' => 'show_divider',     'comp' => null,          'label' => 'Divider'],
            ['key' => 'show_subtitle',    'comp' => 'subtitle',    'label' => 'Subtitle'],
            ['key' => 'show_name',        'comp' => 'name',        'label' => 'Name'],
            ['key' => 'show_name_line',   'comp' => null,          'label' => 'Name Line'],
            ['key' => 'show_body',        'comp' => 'body',        'label' => 'Body'],
            ['key' => 'show_sl',          'comp' => 'sl',          'label' => 'SL'],
            ['key' => 'show_qr',          'comp' => 'qr',          'label' => 'QR'],
            ['key' => 'show_signatures',  'comp' => 'sig1',        'label' => 'Signatories'],
        ];
        foreach ($layerChips as $lc):
        ?>
          <div class="inline-flex items-center rounded-lg border border-slate-200 bg-slate-50 overflow-hidden">
            <button
              type="button"
              data-layer-toggle="<?= esc($lc['key']) ?>"
              onclick="toggleLayerBool('<?= esc($lc['key']) ?>')"
              class="px-2 py-1 font-bold cursor-pointer border-r border-slate-200 transition"
              title="Toggle visibility"
            >●</button>
            <button
              type="button"
              <?php if ($lc['comp']): ?>
                onclick="selectComponent('<?= esc($lc['comp']) ?>')"
              <?php else: ?>
                onclick="toggleLayerBool('<?= esc($lc['key']) ?>')"
              <?php endif; ?>
              class="px-2 py-1 font-semibold text-slate-700 hover:bg-slate-100 cursor-pointer"
            ><?= esc($lc['label']) ?></button>
          </div>
        <?php endforeach; ?>
      </div>

      <!-- Interactive Canvas Area -->
      <div class="p-4 sm:p-6 bg-slate-100/90 flex justify-center">
        <div
          id="cert-studio-stage"
          class="relative w-full max-w-[920px] bg-white shadow-xl rounded-lg overflow-hidden border border-slate-300"
          style="aspect-ratio: 841.89 / 595.28;"
        >
          <!-- Background Image -->
          <img
            id="stage-bg-img"
            src="<?= !empty($program['background_image']) ? base_url($program['background_image']) : '' ?>"
            alt="Certificate Background"
            class="absolute inset-0 w-full h-full object-fill pointer-events-none <?= !empty($program['background_image']) ? '' : 'hidden' ?>"
            style="opacity: <?= $bgOpacity / 100 ?>;"
          >

          <!-- Vector Waves + Border Backdrop SVG -->
          <svg id="stage-backdrop-svg" viewBox="0 0 841.89 595.28" preserveAspectRatio="none" class="absolute inset-0 w-full h-full pointer-events-none"></svg>

          <!-- Snap Guides -->
          <div id="snap-v" class="hidden absolute top-0 bottom-0 left-1/2 w-px bg-emerald-500/80 pointer-events-none z-40"></div>
          <div id="snap-h" class="hidden absolute left-0 right-0 top-1/2 h-px bg-emerald-500/80 pointer-events-none z-40"></div>

          <!-- Draggable: Left Logo -->
          <div id="el-logo_left" data-comp="logo_left" title="Drag to move · Double-click to upload logo" class="studio-handle absolute -translate-x-1/2 -translate-y-1/2 flex items-center justify-center">
            <img id="stage-img-logo_left" src="<?= !empty($program['logo_left']) ? base_url($program['logo_left']) : '' ?>" class="max-h-full w-auto object-contain pointer-events-none <?= !empty($program['logo_left']) ? '' : 'hidden' ?>" alt="">
            <span id="stage-ph-logo_left" class="px-2 py-1 rounded border border-dashed border-slate-400 bg-white/80 text-[10px] font-bold text-slate-500 whitespace-nowrap <?= !empty($program['logo_left']) ? 'hidden' : '' ?>">Left Logo (2× click)</span>
          </div>

          <!-- Draggable: Center Logo -->
          <div id="el-logo_center" data-comp="logo_center" title="Drag to move · Double-click to upload logo" class="studio-handle absolute -translate-x-1/2 -translate-y-1/2 flex items-center justify-center">
            <img id="stage-img-logo_center" src="<?= !empty($program['logo_center']) ? base_url($program['logo_center']) : '' ?>" class="max-h-full w-auto object-contain pointer-events-none <?= !empty($program['logo_center']) ? '' : 'hidden' ?>" alt="">
            <span id="stage-ph-logo_center" class="px-2 py-1 rounded border border-dashed border-slate-400 bg-white/80 text-[10px] font-bold text-slate-500 whitespace-nowrap <?= !empty($program['logo_center']) ? 'hidden' : '' ?>">Center Logo (2× click)</span>
          </div>

          <!-- Draggable: Right Logo -->
          <div id="el-logo_right" data-comp="logo_right" title="Drag to move · Double-click to upload logo" class="studio-handle absolute -translate-x-1/2 -translate-y-1/2 flex items-center justify-center">
            <img id="stage-img-logo_right" src="<?= !empty($program['logo_right']) ? base_url($program['logo_right']) : '' ?>" class="max-h-full w-auto object-contain pointer-events-none <?= !empty($program['logo_right']) ? '' : 'hidden' ?>" alt="">
            <span id="stage-ph-logo_right" class="px-2 py-1 rounded border border-dashed border-slate-400 bg-white/80 text-[10px] font-bold text-slate-500 whitespace-nowrap <?= !empty($program['logo_right']) ? 'hidden' : '' ?>">Right Logo (2× click)</span>
          </div>

          <!-- Draggable: SL Number -->
          <div id="el-sl" data-comp="sl" class="studio-handle absolute -translate-x-1/2 -translate-y-1/2 font-bold whitespace-nowrap px-1.5 py-0.5 rounded"></div>

          <!-- Draggable: Organizer -->
          <div id="el-organizer" data-comp="organizer" class="studio-handle absolute -translate-x-1/2 -translate-y-1/2 font-bold tracking-wide uppercase whitespace-nowrap text-center px-2"></div>

          <!-- Draggable: Heading + Divider -->
          <div id="el-title" data-comp="title" class="studio-handle absolute -translate-x-1/2 -translate-y-1/2 flex flex-col items-center text-center whitespace-nowrap px-2">
            <span id="stage-title-text" class="font-bold leading-tight"></span>
            <div id="stage-title-divider" class="mt-1 flex items-center justify-center gap-1.5">
              <span class="h-px w-16 bg-current opacity-80"></span>
              <span class="text-[10px] leading-none">◆</span>
              <span class="h-px w-16 bg-current opacity-80"></span>
            </div>
          </div>

          <!-- Draggable: Subtitle -->
          <div id="el-subtitle" data-comp="subtitle" class="studio-handle absolute -translate-x-1/2 -translate-y-1/2 uppercase whitespace-nowrap text-center px-2"></div>

          <!-- Draggable: Participant Name + Underline -->
          <div id="el-name" data-comp="name" class="studio-handle absolute -translate-x-1/2 -translate-y-1/2 flex flex-col items-center text-center whitespace-nowrap px-2">
            <span id="stage-name-text" class="leading-none">Parama Saha</span>
            <span id="stage-name-line" class="mt-1.5 h-px block"></span>
          </div>

          <!-- Draggable: Body Copy (top-anchored at body_y, centered horizontally at body_x) -->
          <div id="el-body" data-comp="body" class="studio-handle absolute -translate-x-1/2 text-center leading-snug px-2"></div>

          <!-- Draggable: QR Code -->
          <div id="el-qr" data-comp="qr" class="studio-handle absolute -translate-x-1/2 -translate-y-1/2 flex flex-col items-center">
            <div id="stage-qr-box" class="bg-white border border-slate-300 p-1 grid grid-cols-3 gap-0.5 shadow-2xs">
              <span class="bg-slate-800"></span><span class="bg-transparent"></span><span class="bg-slate-800"></span>
              <span class="bg-transparent"></span><span class="bg-slate-800"></span><span class="bg-transparent"></span>
              <span class="bg-slate-800"></span><span class="bg-transparent"></span><span class="bg-slate-800"></span>
            </div>
            <span class="text-[8px] font-semibold text-slate-500 mt-0.5 whitespace-nowrap">Scan to Verify</span>
          </div>

          <!-- Draggable: Signatories 1, 2, 3 -->
          <?php for ($sSlot = 1; $sSlot <= 3; $sSlot++): ?>
            <div id="el-sig<?= $sSlot ?>" data-comp="sig<?= $sSlot ?>" class="studio-handle absolute -translate-x-1/2 -translate-y-1/2 flex flex-col items-center text-center px-1.5">
              <img id="stage-sig-img-<?= $sSlot ?>" src="" alt="" class="object-contain pointer-events-none hidden">
              <span id="stage-sig-line-<?= $sSlot ?>" class="block h-px bg-slate-700 mt-0.5"></span>
              <span id="stage-sig-name-<?= $sSlot ?>" class="font-bold leading-tight mt-0.5 whitespace-nowrap"></span>
              <span id="stage-sig-title-<?= $sSlot ?>" class="text-slate-500 leading-tight whitespace-nowrap"></span>
            </div>
          <?php endfor; ?>
        </div>
      </div>

      <!-- Selected Component Inspector Bar -->
      <div class="px-5 py-3.5 bg-slate-50 border-t border-slate-200 flex flex-wrap items-center justify-between gap-4 text-xs">
        <div class="flex flex-wrap items-center gap-3">
          <span class="px-2.5 py-1 rounded-lg bg-emerald-600 text-white font-bold" id="insp-label">Selected: Participant Name</span>
          <label class="inline-flex items-center gap-1.5 font-semibold text-slate-700">
            X %
            <input type="number" id="insp-x" step="0.5" min="4" max="96" oninput="onInspectorChange()" class="w-16 px-2 py-1 rounded-lg border border-slate-300 bg-white font-mono">
          </label>
          <label class="inline-flex items-center gap-1.5 font-semibold text-slate-700">
            Y %
            <input type="number" id="insp-y" step="0.5" min="3" max="96" oninput="onInspectorChange()" class="w-16 px-2 py-1 rounded-lg border border-slate-300 bg-white font-mono">
          </label>
          <label class="inline-flex items-center gap-2 font-semibold text-slate-700" id="insp-size-wrap">
            <span id="insp-size-lbl">Size</span>
            <input type="range" id="insp-size" min="7" max="110" step="1" oninput="onInspectorChange()" class="w-24 accent-emerald-600">
            <span id="insp-size-val" class="font-mono text-slate-600 w-10">42</span>
          </label>
          <label class="hidden inline-flex items-center gap-2 font-semibold text-slate-700" id="insp-width-wrap">
            <span>Width</span>
            <input type="range" id="insp-width" min="140" max="740" step="10" oninput="onInspectorChange()" class="w-24 accent-emerald-600">
            <span id="insp-width-val" class="font-mono text-slate-600 w-10">456</span>
          </label>
        </div>

        <div class="flex items-center gap-2">
          <button type="button" id="insp-upload-logo-btn" onclick="triggerSelectedLogoUpload()" class="hidden px-3 py-1.5 rounded-lg bg-blue-600 hover:bg-blue-700 text-white font-semibold cursor-pointer">
            Upload Logo
          </button>
          <button type="button" onclick="centerSelectedX()" class="px-3 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-100 font-semibold text-slate-700 cursor-pointer">
            Center X (50%)
          </button>
          <button type="button" onclick="hideSelectedComponent()" class="px-3 py-1.5 rounded-lg border border-red-200 bg-red-50 hover:bg-red-100 font-semibold text-red-700 cursor-pointer">
            Hide Element
          </button>
        </div>
      </div>
    </div>

    <!-- ================================================================== -->
    <!-- CONFIGURATION FORMS & LIVE SERVER PDF PREVIEW                      -->
    <!-- ================================================================== -->
    <div class="grid grid-cols-1 xl:grid-cols-3 gap-6 items-start">
      <div class="xl:col-span-2 space-y-6">

        <!-- 1. Program Details & Certificate Copy -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
          <div class="px-6 py-4 border-b border-slate-200">
            <h2 class="text-sm font-bold text-slate-900">1. Program Content &amp; Dynamic Text</h2>
            <p class="text-xs text-slate-500">Typing here updates the interactive canvas immediately.</p>
          </div>
          <div class="p-6 grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div class="sm:col-span-2">
              <label class="block text-xs font-bold uppercase tracking-wider text-slate-600">Program Name <span class="text-red-500">*</span></label>
              <input type="text" id="inp-name" name="name" required value="<?= esc($program['name'] ?? '') ?>" oninput="refreshStudio()" class="mt-1.5 w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm font-semibold">
            </div>

            <div>
              <label class="block text-xs font-bold uppercase tracking-wider text-slate-600">Program Code</label>
              <input type="text" name="code" value="<?= esc($program['code'] ?? '') ?>" placeholder="Auto-generated if empty" class="mt-1.5 w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm font-mono uppercase">
            </div>

            <div>
              <label class="block text-xs font-bold uppercase tracking-wider text-slate-600">Organizer / Issuing Body</label>
              <input type="text" id="inp-organizer" name="organizer_name" value="<?= esc($program['organizer_name'] ?? '') ?>" oninput="refreshStudio()" class="mt-1.5 w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm">
            </div>

            <div>
              <label class="block text-xs font-bold uppercase tracking-wider text-slate-600">Event Date</label>
              <input type="text" id="inp-date" name="event_date" value="<?= esc($program['event_date'] ?? '') ?>" oninput="refreshStudio()" class="mt-1.5 w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm">
            </div>

            <div>
              <label class="block text-xs font-bold uppercase tracking-wider text-slate-600">Venue / Mode</label>
              <input type="text" id="inp-venue" name="venue" value="<?= esc($program['venue'] ?? '') ?>" oninput="refreshStudio()" class="mt-1.5 w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm">
            </div>

            <div>
              <label class="block text-xs font-bold uppercase tracking-wider text-slate-600">Serial Prefix (SL)</label>
              <input type="text" id="inp-sl-prefix" name="sl_prefix" value="<?= esc($program['sl_prefix'] ?? 'CERT') ?>" oninput="refreshStudio()" class="mt-1.5 w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm font-mono uppercase">
            </div>

            <div>
              <label class="block text-xs font-bold uppercase tracking-wider text-slate-600">Serial Number Digits</label>
              <select id="inp-sl-padding" name="sl_padding" onchange="refreshStudio()" class="mt-1.5 w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm bg-white">
                <?php $pad = (int)($program['sl_padding'] ?? 4); ?>
                <option value="3" <?= $pad === 3 ? 'selected' : '' ?>>3 digits (001)</option>
                <option value="4" <?= $pad === 4 ? 'selected' : '' ?>>4 digits (0001)</option>
                <option value="5" <?= $pad === 5 ? 'selected' : '' ?>>5 digits (00001)</option>
              </select>
            </div>

            <div>
              <label class="block text-xs font-bold uppercase tracking-wider text-slate-600">Certificate Heading</label>
              <input type="text" id="inp-title" name="certificate_title" value="<?= esc($program['certificate_title'] ?? 'Certificate of Participation') ?>" oninput="refreshStudio()" class="mt-1.5 w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm">
            </div>

            <div>
              <label class="block text-xs font-bold uppercase tracking-wider text-slate-600">Presented To Label</label>
              <input type="text" id="inp-subtitle" name="certificate_subtitle" value="<?= esc($program['certificate_subtitle'] ?? 'THIS IS TO CERTIFY THAT') ?>" oninput="refreshStudio()" class="mt-1.5 w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm">
            </div>

            <div class="sm:col-span-2">
              <label class="block text-xs font-bold uppercase tracking-wider text-slate-600">Program Subtitle (verification page)</label>
              <input type="text" name="subtitle" value="<?= esc($program['subtitle'] ?? '') ?>" class="mt-1.5 w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm">
            </div>

            <div class="sm:col-span-2">
              <div class="flex flex-wrap items-center justify-between gap-2">
                <label for="body_text_input" class="block text-xs font-bold uppercase tracking-wider text-slate-600">Certificate Body Text</label>
                <span class="text-[11px] text-slate-400">Supports <code>**bold**</code> &amp; blank lines</span>
              </div>
              <div class="mt-1.5 flex flex-wrap gap-1.5">
                <?php foreach (['{{name}}', '{{program}}', '{{organization}}', '{{designation}}', '{{role}}', '{{date}}', '{{venue}}', '{{sl}}', '**bold**'] as $chip): ?>
                  <button type="button" onclick="insertToken('body_text_input', '<?= $chip ?>')" class="placeholder-chip px-2 py-0.5 rounded-md bg-slate-100 hover:bg-emerald-50 border border-slate-200 hover:border-emerald-300 text-[11px] font-mono font-semibold text-slate-700 cursor-pointer">
                    <?= $chip ?>
                  </button>
                <?php endforeach; ?>
              </div>
              <textarea id="body_text_input" name="body_text" rows="4" oninput="refreshStudio()" class="mt-2 w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm"><?= esc($program['body_text'] ?? '') ?></textarea>
            </div>
          </div>
        </div>

        <!-- 2. Colors, Logos & Background / Demo Certificate Upload -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
          <div class="px-6 py-4 border-b border-slate-200">
            <h2 class="text-sm font-bold text-slate-900">2. Colors, Logos &amp; Background / Demo Certificate</h2>
            <p class="text-xs text-slate-500">All uploaded images are compressed automatically so final PDFs stay in KB.</p>
          </div>
          <div class="p-6 space-y-5">
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
              <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-600">Primary Color</label>
                <div class="mt-1.5 flex items-center gap-2">
                  <input type="color" id="inp-primary-color" name="primary_color" value="<?= esc($program['primary_color'] ?? '#142b72') ?>" oninput="refreshStudio()" class="swatch-input h-10 w-14 rounded-lg border border-slate-300 cursor-pointer bg-white">
                  <span id="lbl-primary-color" class="text-xs font-mono text-slate-500"><?= esc($program['primary_color'] ?? '#142b72') ?></span>
                </div>
              </div>
              <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-600">Accent Color</label>
                <div class="mt-1.5 flex items-center gap-2">
                  <input type="color" id="inp-accent-color" name="accent_color" value="<?= esc($program['accent_color'] ?? '#d49e2a') ?>" oninput="refreshStudio()" class="swatch-input h-10 w-14 rounded-lg border border-slate-300 cursor-pointer bg-white">
                  <span id="lbl-accent-color" class="text-xs font-mono text-slate-500"><?= esc($program['accent_color'] ?? '#d49e2a') ?></span>
                </div>
              </div>
              <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-600">Name Font</label>
                <select id="inp-name-font" name="name_font" onchange="refreshStudio()" class="mt-1.5 w-full h-10 px-3 rounded-xl border border-slate-300 text-xs font-semibold bg-white">
                  <option value="script" <?= $nameFont === 'script' ? 'selected' : '' ?>>Great Vibes Script</option>
                  <option value="serif" <?= $nameFont === 'serif' ? 'selected' : '' ?>>Formal Serif Italic</option>
                  <option value="sans" <?= $nameFont === 'sans' ? 'selected' : '' ?>>Clean Bold Sans</option>
                </select>
              </div>
            </div>

            <!-- 3 Logos -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
              <?php foreach (['left' => 'Left Logo', 'center' => 'Center Logo', 'right' => 'Right Logo'] as $lPos => $lTitle): ?>
                <?php $colName = 'logo_' . $lPos; ?>
                <div class="rounded-xl border border-slate-200 p-3.5 bg-slate-50/50 space-y-2">
                  <label class="block text-xs font-bold text-slate-700"><?= $lTitle ?></label>
                  <?php if (!empty($program[$colName])): ?>
                    <div class="flex items-center justify-between gap-2 bg-white p-2 rounded-lg border border-slate-200">
                      <img src="<?= base_url($program[$colName]) ?>" alt="<?= $lTitle ?>" class="h-9 w-auto object-contain">
                      <label class="text-[11px] text-red-600 font-semibold inline-flex items-center gap-1 cursor-pointer">
                        <input type="checkbox" name="remove_<?= $colName ?>" value="1" onchange="if(this.checked) clearStageLogo('<?= $lPos ?>')"> Clear
                      </label>
                    </div>
                  <?php endif; ?>
                  <input type="file" id="inp-file-<?= $colName ?>" name="<?= $colName ?>_file" accept="image/png,image/jpeg,image/webp" onchange="previewStageLogo(this, '<?= $lPos ?>')" class="w-full text-xs text-slate-600">
                </div>
              <?php endforeach; ?>
            </div>

            <!-- Background / Full Demo Template Upload -->
            <div class="rounded-xl border border-blue-200/80 p-4 bg-blue-50/30 space-y-3">
              <div class="flex flex-wrap items-center justify-between gap-2">
                <label class="block text-xs font-bold text-slate-800">Background Image / Full Demo Certificate Template</label>
                <span class="text-[11px] font-semibold text-blue-700">Auto-compressed &lt; 160 KB</span>
              </div>
              <?php if (!empty($program['background_image'])): ?>
                <div class="flex items-center justify-between gap-3 bg-white p-2.5 rounded-lg border border-slate-200">
                  <img src="<?= base_url($program['background_image']) ?>" alt="Background" class="h-14 w-auto rounded object-cover border border-slate-100">
                  <label class="text-xs text-red-600 font-semibold inline-flex items-center gap-1 cursor-pointer">
                    <input type="checkbox" name="remove_background_image" value="1" onchange="if(this.checked) clearStageBackground()"> Remove Image
                  </label>
                </div>
              <?php endif; ?>
              <input id="background-file-input" type="file" name="background_image_file" accept="image/png,image/jpeg,image/webp" onchange="previewStageBackground(this)" class="w-full text-xs text-slate-700">

              <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-1">
                <div>
                  <div class="flex items-center justify-between text-xs">
                    <label for="bg-opacity-range" class="font-bold text-slate-700">Background Opacity</label>
                    <span id="bg-opacity-val" class="font-mono font-bold text-blue-700"><?= $bgOpacity ?>%</span>
                  </div>
                  <input id="bg-opacity-range" type="range" name="bg_opacity" min="10" max="100" step="5" value="<?= $bgOpacity ?>" oninput="document.getElementById('bg-opacity-val').textContent = this.value + '%'; refreshStudio();" class="mt-1.5 w-full accent-emerald-600">
                </div>
                <div class="flex items-center">
                  <label class="inline-flex items-center gap-2 text-xs font-semibold text-slate-700 cursor-pointer">
                    <input type="checkbox" name="allow_public_download" value="1" <?= !empty($program['allow_public_download']) ? 'checked' : '' ?> class="rounded text-emerald-600">
                    Allow Public PDF Download on Verify Page
                  </label>
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- 3. Dynamic Signatories Builder (1..3) -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
          <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between">
            <div>
              <h2 class="text-sm font-bold text-slate-900">3. Signatories &amp; Signatures (1 to 3)</h2>
              <p class="text-xs text-slate-500">Each signatory can be dragged independently on the Visual Studio above.</p>
            </div>
            <button type="button" onclick="addSignatoryRow()" class="px-3 py-1.5 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold inline-flex items-center gap-1 cursor-pointer">
              <?= svg_icon('plus', 'w-3.5 h-3.5') ?> Add Signatory
            </button>
          </div>

          <div id="signatories-container" class="p-6 space-y-4">
            <?php foreach ($signatories as $idx => $sig): ?>
              <div class="sig-row rounded-xl border border-slate-200 p-4 bg-slate-50/50 space-y-3">
                <div class="flex items-center justify-between">
                  <span class="text-xs font-bold text-slate-700 sig-label">Signatory #<?= $idx + 1 ?></span>
                  <button type="button" onclick="removeSignatoryRow(this)" class="text-xs font-semibold text-red-600 hover:underline cursor-pointer">Remove</button>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                  <div>
                    <label class="block text-[11px] font-bold text-slate-600">Name</label>
                    <input type="text" name="sig_name[]" value="<?= esc($sig['name'] ?? '') ?>" oninput="refreshStudio()" placeholder="Dr. Mohammad NuruzZaman" class="mt-1 w-full px-3 py-2 rounded-lg border border-slate-300 bg-white text-xs">
                  </div>
                  <div>
                    <label class="block text-[11px] font-bold text-slate-600">Designation / Title</label>
                    <input type="text" name="sig_title[]" value="<?= esc($sig['title'] ?? '') ?>" oninput="refreshStudio()" placeholder="President" class="mt-1 w-full px-3 py-2 rounded-lg border border-slate-300 bg-white text-xs">
                  </div>
                  <div>
                    <label class="block text-[11px] font-bold text-slate-600">Organization</label>
                    <input type="text" name="sig_org[]" value="<?= esc($sig['organization'] ?? '') ?>" oninput="refreshStudio()" placeholder="BSTB" class="mt-1 w-full px-3 py-2 rounded-lg border border-slate-300 bg-white text-xs">
                  </div>
                </div>
                <div class="flex flex-wrap items-center gap-4 pt-1">
                  <input type="hidden" name="sig_existing_image[]" value="<?= esc($sig['signature_image'] ?? '') ?>">
                  <?php if (!empty($sig['signature_image'])): ?>
                    <div class="flex items-center gap-2 bg-white px-2.5 py-1.5 rounded-lg border border-slate-200">
                      <img src="<?= base_url($sig['signature_image']) ?>" alt="Signature" class="h-8 w-auto object-contain sig-preview-thumb">
                      <label class="text-[11px] text-red-600 font-semibold inline-flex items-center gap-1 cursor-pointer">
                        <input type="checkbox" name="sig_remove_image[<?= $idx ?>]" value="1" onchange="refreshStudio()"> Clear
                      </label>
                    </div>
                  <?php endif; ?>
                  <div class="flex-1 min-w-[200px]">
                    <input type="file" name="sig_image[]" accept="image/png,image/jpeg,image/webp" onchange="previewSigRowImage(this)" class="w-full text-xs text-slate-600">
                  </div>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        </div>

        <!-- 4. Email Template -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
          <div class="px-6 py-4 border-b border-slate-200">
            <h2 class="text-sm font-bold text-slate-900">4. Email Distribution Template</h2>
          </div>
          <div class="p-6 space-y-4">
            <div>
              <label class="block text-xs font-bold uppercase tracking-wider text-slate-600">Email Subject</label>
              <input type="text" name="email_subject" value="<?= esc($program['email_subject'] ?? '') ?>" class="mt-1.5 w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm">
            </div>
            <div>
              <label class="block text-xs font-bold uppercase tracking-wider text-slate-600">Email Body</label>
              <textarea name="email_body" rows="4" class="mt-1.5 w-full px-3.5 py-2 rounded-xl border border-slate-300 text-xs font-mono"><?= esc($program['email_body'] ?? '') ?></textarea>
            </div>
          </div>
        </div>

        <div class="flex justify-end">
          <button type="submit" class="px-6 py-3 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-bold shadow cursor-pointer transition">
            <?= $isNew ? 'Create Program & Generate PDF' : 'Save All Changes & Refresh PDF' ?>
          </button>
        </div>
      </div>

      <!-- Right Sidebar: Live Server PDF Output -->
      <div class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden sticky top-20">
        <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between gap-2">
          <div>
            <h3 class="text-sm font-bold text-slate-900">Server PDF Output</h3>
            <p class="text-[11px] text-slate-500">Exact generated KB-sized PDF</p>
          </div>
          <span id="preview-size-badge" class="px-2.5 py-1 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-800 text-[11px] font-mono font-bold">
            <?= $isNew ? 'Save to preview' : '...' ?>
          </span>
        </div>

        <?php if (!$isNew && $progId > 0): ?>
          <?php $previewUrl = base_url('admin/programs/' . $progId . '/preview-pdf?t=' . time()); ?>
          <div class="p-3 bg-slate-100">
            <iframe src="<?= $previewUrl ?>" class="w-full h-72 rounded-xl border border-slate-200 bg-white"></iframe>
          </div>
          <div class="p-4 flex items-center justify-between gap-2 border-t border-slate-100 text-xs">
            <span class="text-slate-500">Click Save to update server PDF.</span>
            <a href="<?= $previewUrl ?>" target="_blank" class="px-3 py-1.5 rounded-lg bg-[#192244] text-white font-bold inline-flex items-center gap-1">
              <?= svg_icon('external-link', 'w-3.5 h-3.5') ?> Open PDF
            </a>
          </div>
          <script>
            (function () {
              fetch(<?= json_encode($previewUrl) ?>, { method: 'HEAD' }).then(function (r) {
                var bytes = parseInt(r.headers.get('X-Certificate-Size-Bytes') || r.headers.get('Content-Length') || '0', 10);
                var el = document.getElementById('preview-size-badge');
                if (el && bytes > 0) el.textContent = (bytes / 1024).toFixed(1) + ' KB';
              }).catch(function () {});
            })();
          </script>
        <?php else: ?>
          <div class="p-8 text-center text-xs text-slate-500">
            Save this program first to inspect the live server-rendered PDF and KB file size.
          </div>
        <?php endif; ?>
      </div>
    </div>
  </form>
</div>

<script>
  var layoutState = <?= json_encode($layout, JSON_UNESCAPED_SLASHES) ?>;
  var selectedComp = 'name';
  var sigUploadDataUrls = {};

  var COMP_META = {
    logo_left:   { label: 'Left Logo',        xKey: 'logo_left_x',   yKey: 'logo_left_y',   sKey: 'logo_left_size',   minS: 20, maxS: 110, stepS: 1, showKey: 'show_logo_left' },
    logo_center: { label: 'Center Logo',      xKey: 'logo_center_x', yKey: 'logo_center_y', sKey: 'logo_center_size', minS: 20, maxS: 110, stepS: 1, showKey: 'show_logo_center' },
    logo_right:  { label: 'Right Logo',       xKey: 'logo_right_x',  yKey: 'logo_right_y',  sKey: 'logo_right_size',  minS: 20, maxS: 110, stepS: 1, showKey: 'show_logo_right' },
    organizer:   { label: 'Organizer Text',   xKey: 'org_x',         yKey: 'org_y',         sKey: 'org_size',         minS: 7,  maxS: 24,  stepS: 0.5, showKey: 'show_organizer' },
    title:       { label: 'Heading / Title',  xKey: 'title_x',       yKey: 'title_y',       sKey: 'title_size',       minS: 14, maxS: 48,  stepS: 1, showKey: 'show_title' },
    subtitle:    { label: 'Subtitle',         xKey: 'subtitle_x',    yKey: 'subtitle_y',    sKey: 'subtitle_size',    minS: 7,  maxS: 22,  stepS: 0.5, showKey: 'show_subtitle' },
    name:        { label: 'Participant Name', xKey: 'name_x',        yKey: 'name_y',        sKey: 'name_size',        minS: 18, maxS: 76,  stepS: 1, showKey: 'show_name', wKey: 'name_line_width', minW: 120, maxW: 680 },
    body:        { label: 'Body Text',        xKey: 'body_x',        yKey: 'body_y',        sKey: 'body_size',        minS: 8,  maxS: 22,  stepS: 0.5, showKey: 'show_body', wKey: 'body_width', minW: 220, maxW: 740 },
    sl:          { label: 'Serial (SL)',      xKey: 'sl_x',          yKey: 'sl_y',          sKey: 'sl_size',          minS: 7,  maxS: 20,  stepS: 0.5, showKey: 'show_sl' },
    qr:          { label: 'Verification QR',  xKey: 'qr_x',          yKey: 'qr_y',          sKey: 'qr_size',          minS: 36, maxS: 120, stepS: 2, showKey: 'show_qr' },
    sig1:        { label: 'Signatory #1',     xKey: 'sig1_x',        yKey: 'sig1_y',        sKey: 'sig_scale',        minS: 55, maxS: 145, stepS: 5, showKey: 'show_signatures' },
    sig2:        { label: 'Signatory #2',     xKey: 'sig2_x',        yKey: 'sig2_y',        sKey: 'sig_scale',        minS: 55, maxS: 145, stepS: 5, showKey: 'show_signatures' },
    sig3:        { label: 'Signatory #3',     xKey: 'sig3_x',        yKey: 'sig3_y',        sKey: 'sig_scale',        minS: 55, maxS: 145, stepS: 5, showKey: 'show_signatures' }
  };

  function getTemplateStyle() {
    var checked = document.querySelector('input[name="template_style"]:checked');
    return checked ? checked.value : 'sqat';
  }

  function syncHiddenLayout() {
    var el = document.getElementById('layout-json-input');
    if (el) el.value = JSON.stringify(layoutState);
  }

  function applyPresetNameSlQrOnly() {
    ['show_border', 'show_divider', 'show_logo_left', 'show_logo_center', 'show_logo_right', 'show_organizer', 'show_title', 'show_subtitle', 'show_name_line', 'show_body', 'show_signatures'].forEach(function (k) {
      layoutState[k] = false;
    });
    layoutState.show_name = true;
    layoutState.show_sl = true;
    layoutState.show_qr = true;

    var customRadio = document.querySelector('input[name="template_style"][value="custom"]');
    if (customRadio) {
      customRadio.checked = true;
      updateTemplateRadioCards();
    }
    var opRange = document.getElementById('bg-opacity-range');
    if (opRange) {
      opRange.value = '100';
      document.getElementById('bg-opacity-val').textContent = '100%';
    }
    selectComponent('name');
    refreshStudio();
  }

  var SAVED_CUSTOM_TEMPLATES = <?= json_encode($customTemplates ?? [], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES) ?>;
  var STUDIO_BASE_URL = <?= json_encode(base_url(''), JSON_UNESCAPED_SLASHES) ?>;
  var TEMPLATE_COLORS = {
    sqat:      ['#142b72', '#d49e2a'],
    royal:     ['#4c1d95', '#d97706'],
    geometric: ['#0f172a', '#0ea5e9'],
    emerald:   ['#065f46', '#d97706'],
    academic:  ['#7f1d1d', '#b45309'],
    minimal:   ['#111827', '#10b981'],
    classic:   ['#1e3a8a', '#c9a227'],
    modern:    ['#0f766e', '#f59e0b'],
    executive: ['#1e293b', '#eab308']
  };

  function getDefaultPositions(style, sigCount) {
    var isCustom = (style === 'custom');
    var isExec = (style === 'executive');
    var isEmerald = (style === 'emerald');
    var isRoyal = (style === 'royal');
    var sig1X = 27, sig2X = 73, sig3X = 74, qrX = 50;
    if (sigCount === 1) {
      sig1X = isCustom ? 50 : 30;
      qrX = isCustom ? 50 : 72;
    } else if (sigCount >= 3) {
      sig1X = 19; sig2X = 46; sig3X = 73; qrX = 89;
    }
    return {
      show_border: !isCustom, show_divider: !isCustom,
      show_logo_left: !isCustom, logo_left_x: isRoyal ? 24 : 18, logo_left_y: isExec ? 11 : (isEmerald ? 19 : 17), logo_left_size: 52,
      show_logo_center: !isCustom, logo_center_x: 50, logo_center_y: isExec ? 11 : (isEmerald ? 19 : 17), logo_center_size: 54,
      show_logo_right: !isCustom, logo_right_x: 82, logo_right_y: isExec ? 11 : (isEmerald ? 19 : 17), logo_right_size: 52,
      show_organizer: !isCustom, org_x: 50, org_y: isExec ? 9.5 : (isEmerald ? 26.5 : 25), org_size: 11,
      show_title: !isCustom, title_x: 50, title_y: isExec ? 15.5 : (isEmerald ? 34.5 : 33.5), title_size: isExec ? 25 : 29,
      show_subtitle: !isCustom, subtitle_x: 50, subtitle_y: isExec ? 28 : (isEmerald ? 43 : 42), subtitle_size: 10.5,
      show_name: true, name_x: 50, name_y: isCustom ? 49.5 : (isExec ? 37.5 : (isEmerald ? 50.5 : 50)), name_size: 42,
      show_name_line: !isCustom, name_line_width: 456,
      show_body: !isCustom, body_x: 50, body_y: isExec ? 48 : (isEmerald ? 61 : 60.5), body_size: 12.2, body_width: 620,
      show_sl: true, sl_x: 89, sl_y: (isExec || isEmerald) ? 5.5 : 7.8, sl_size: 9.5,
      show_qr: true, qr_x: qrX, qr_y: 84.5, qr_size: 64,
      show_signatures: !isCustom, sig_scale: 100,
      sig1_x: sig1X, sig1_y: 84.5, sig2_x: sig2X, sig2_y: 84.5, sig3_x: sig3X, sig3_y: 84.5
    };
  }

  function resetCurrentTemplateLayout() {
    var sigRows = document.querySelectorAll('#signatories-container .sig-row').length;
    layoutState = getDefaultPositions(getTemplateStyle(), sigRows);
    refreshStudio();
    selectComponent(selectedComp);
  }

  function updateTemplateRadioCards() {
    document.querySelectorAll('input[name="template_style"]').forEach(function (r) {
      var lbl = r.closest('label.tpl-radio-card');
      if (!lbl) return;
      if (r.checked) {
        lbl.className = 'tpl-radio-card cursor-pointer rounded-xl border p-2.5 transition flex flex-col gap-1 border-emerald-600 bg-emerald-50 text-emerald-900 ring-1 ring-emerald-600';
      } else {
        lbl.className = 'tpl-radio-card cursor-pointer rounded-xl border p-2.5 transition flex flex-col gap-1 border-slate-200 bg-white text-slate-700 hover:bg-slate-100';
      }
    });
  }

  function onTemplateStyleChange(val) {
    updateTemplateRadioCards();
    var sigRows = document.querySelectorAll('#signatories-container .sig-row').length;
    layoutState = getDefaultPositions(val, sigRows);
    if (TEMPLATE_COLORS[val]) {
      var pEl = document.getElementById('inp-primary-color');
      var aEl = document.getElementById('inp-accent-color');
      if (pEl) pEl.value = TEMPLATE_COLORS[val][0];
      if (aEl) aEl.value = TEMPLATE_COLORS[val][1];
    }
    if (val === 'custom') {
      var opRange = document.getElementById('bg-opacity-range');
      if (opRange) {
        opRange.value = '100';
        document.getElementById('bg-opacity-val').textContent = '100%';
      }
    }
    refreshStudio();
    selectComponent(selectedComp);
  }

  function toggleLayerBool(key) {
    layoutState[key] = !layoutState[key];
    refreshStudio();
  }

  function selectComponent(comp) {
    if (!COMP_META[comp]) return;
    selectedComp = comp;
    document.querySelectorAll('.studio-handle').forEach(function (el) {
      el.classList.toggle('is-selected', el.getAttribute('data-comp') === comp);
    });
    updateInspector();
  }

  function updateInspector() {
    var meta = COMP_META[selectedComp];
    if (!meta) return;
    document.getElementById('insp-label').textContent = 'Selected: ' + meta.label;
    document.getElementById('insp-x').value = Number(layoutState[meta.xKey]).toFixed(1);
    document.getElementById('insp-y').value = Number(layoutState[meta.yKey]).toFixed(1);

    var sInput = document.getElementById('insp-size');
    sInput.min = meta.minS;
    sInput.max = meta.maxS;
    sInput.step = meta.stepS;
    sInput.value = layoutState[meta.sKey];
    document.getElementById('insp-size-lbl').textContent = (meta.sKey === 'sig_scale') ? 'Scale %' : 'Size';
    document.getElementById('insp-size-val').textContent = layoutState[meta.sKey];

    var wWrap = document.getElementById('insp-width-wrap');
    if (meta.wKey) {
      wWrap.classList.remove('hidden');
      var wInput = document.getElementById('insp-width');
      wInput.min = meta.minW;
      wInput.max = meta.maxW;
      wInput.value = layoutState[meta.wKey];
      document.getElementById('insp-width-val').textContent = layoutState[meta.wKey];
    } else {
      wWrap.classList.add('hidden');
    }

    var uploadLogoBtn = document.getElementById('insp-upload-logo-btn');
    if (uploadLogoBtn) {
      if (selectedComp === 'logo_left' || selectedComp === 'logo_center' || selectedComp === 'logo_right') {
        uploadLogoBtn.classList.remove('hidden');
      } else {
        uploadLogoBtn.classList.add('hidden');
      }
    }
  }

  function onInspectorChange() {
    var meta = COMP_META[selectedComp];
    if (!meta) return;
    var xv = parseFloat(document.getElementById('insp-x').value);
    var yv = parseFloat(document.getElementById('insp-y').value);
    var sv = parseFloat(document.getElementById('insp-size').value);
    if (!isNaN(xv)) layoutState[meta.xKey] = Math.max(4, Math.min(96, xv));
    if (!isNaN(yv)) layoutState[meta.yKey] = Math.max(3, Math.min(96, yv));
    if (!isNaN(sv)) {
      layoutState[meta.sKey] = sv;
      document.getElementById('insp-size-val').textContent = sv;
    }
    if (meta.wKey) {
      var wv = parseFloat(document.getElementById('insp-width').value);
      if (!isNaN(wv)) {
        layoutState[meta.wKey] = wv;
        document.getElementById('insp-width-val').textContent = wv;
      }
    }
    refreshStudio();
  }

  function centerSelectedX() {
    var meta = COMP_META[selectedComp];
    if (!meta) return;
    layoutState[meta.xKey] = 50;
    updateInspector();
    refreshStudio();
  }

  function hideSelectedComponent() {
    var meta = COMP_META[selectedComp];
    if (!meta) return;
    layoutState[meta.showKey] = false;
    refreshStudio();
  }

  function escHtml(str) {
    return String(str || '').replace(/[&<>"']/g, function (m) {
      return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[m];
    });
  }

  function renderRichPreviewHtml(text, programName, dateStr, venueStr, slSample) {
    var out = String(text || '')
      .replace(/\{\{name\}\}/g, 'Parama Saha')
      .replace(/\{\{program\}\}/g, programName || 'Program')
      .replace(/\{\{date\}\}/g, dateStr || '')
      .replace(/\{\{venue\}\}/g, venueStr || '')
      .replace(/\{\{organization\}\}/g, 'Sample Organization')
      .replace(/\{\{designation\}\}/g, 'Senior Engineer')
      .replace(/\{\{role\}\}/g, 'Participant')
      .replace(/\{\{sl\}\}/g, slSample);
    var paras = out.trim().split(/\r?\n\s*\r?\n/);
    return paras.map(function (p) {
      var html = escHtml(p).replace(/\*\*(.+?)\*\*/g, '<strong>$1</strong>').replace(/\r?\n/g, '<br>');
      return '<p class="mb-1.5 last:mb-0">' + html + '</p>';
    }).join('');
  }

  function renderBackdropSvg(style, primary, accent, showBorder, showWaves) {
    var svg = document.getElementById('stage-backdrop-svg');
    if (!svg) return;
    var parts = [];
    if (style === 'sqat' && showWaves) {
      parts.push('<path d="M0,0 L150,0 C58,226 120,446 215,595.28 L0,595.28 Z" fill="#eef6fd" />');
      parts.push('<path d="M0,48 C20,238 105,452 168,595.28 L0,595.28 Z" fill="#e5f1fc" />');
      parts.push('<path d="M0,130 C12,327 75,500 122,595.28 L0,595.28 Z" fill="#dbeafa" />');
      parts.push('<path d="M841.89,0 L691.89,0 C783.89,226 721.89,446 626.89,595.28 L841.89,595.28 Z" fill="#eef6fd" />');
      parts.push('<path d="M841.89,48 C821.89,238 736.89,452 673.89,595.28 L841.89,595.28 Z" fill="#e5f1fc" />');
      parts.push('<path d="M841.89,130 C829.89,327 766.89,500 719.89,595.28 L841.89,595.28 Z" fill="#dbeafa" />');
    }
    if (showBorder) {
      if (style === 'sqat' || style === 'custom') {
        parts.push('<path d="M32,18 H809.89 V32 H823.89 V563.28 H809.89 V577.28 H32 V563.28 H18 V32 H32 Z" fill="none" stroke="' + primary + '" stroke-width="2.4" />');
        parts.push('<path d="M36,25 H805.89 V36 H816.89 V559.28 H805.89 V570.28 H36 V559.28 H25 V36 H36 Z" fill="none" stroke="' + accent + '" stroke-width="1.2" />');
        parts.push('<rect x="18" y="18" width="9" height="9" fill="' + accent + '" />');
        parts.push('<rect x="814.89" y="18" width="9" height="9" fill="' + accent + '" />');
        parts.push('<rect x="18" y="568.28" width="9" height="9" fill="' + accent + '" />');
        parts.push('<rect x="814.89" y="568.28" width="9" height="9" fill="' + accent + '" />');
      } else if (style === 'royal') {
        parts.push('<rect x="0" y="0" width="841.89" height="595.28" fill="#fdfaf5" />');
        parts.push('<rect x="18" y="18" width="805.89" height="559.28" fill="none" stroke="' + accent + '" stroke-width="0.9" />');
        parts.push('<rect x="26" y="26" width="789.89" height="543.28" fill="none" stroke="' + primary + '" stroke-width="3.2" />');
        parts.push('<rect x="33" y="33" width="775.89" height="529.28" fill="none" stroke="' + accent + '" stroke-width="1.0" />');
        parts.push('<polygon points="52,0 96,0 96,120 74,102 52,120" fill="' + primary + '" />');
        parts.push('<polyline points="56,0 56,112 74,97 92,112 92,0" fill="none" stroke="' + accent + '" stroke-width="1.1" />');
        parts.push('<circle cx="74" cy="98" r="20" fill="' + accent + '" />');
        parts.push('<circle cx="74" cy="98" r="14" fill="' + primary + '" />');
        parts.push('<circle cx="74" cy="98" r="11" fill="none" stroke="' + accent + '" stroke-width="1.2" />');
      } else if (style === 'geometric') {
        parts.push('<polygon points="0,0 155,0 0,155" fill="' + primary + '" />');
        parts.push('<polygon points="155,0 185,0 0,185 0,155" fill="' + accent + '" />');
        parts.push('<polygon points="841.89,595.28 686.89,595.28 841.89,440.28" fill="' + primary + '" />');
        parts.push('<polygon points="686.89,595.28 656.89,595.28 841.89,410.28 841.89,440.28" fill="' + accent + '" />');
        parts.push('<rect x="24" y="24" width="793.89" height="547.28" fill="none" stroke="' + primary + '" stroke-width="1.1" />');
      } else if (style === 'emerald') {
        parts.push('<path d="M0,0 L841.89,0 L841.89,54 C547.23,92 252.57,32 0,68 Z" fill="' + primary + '" />');
        parts.push('<path d="M0,70 C252.57,34 547.23,94 841.89,56" fill="none" stroke="' + accent + '" stroke-width="3" />');
        parts.push('<path d="M0,595.28 L841.89,595.28 L841.89,569.28 C572.48,543.28 269.40,581.28 0,559.28 Z" fill="' + primary + '" />');
        parts.push('<path d="M0,557.28 C269.40,579.28 572.48,541.28 841.89,567.28" fill="none" stroke="' + accent + '" stroke-width="2.2" />');
        parts.push('<rect x="20" y="20" width="801.89" height="555.28" fill="none" stroke="' + primary + '" stroke-width="0.8" />');
      } else if (style === 'academic') {
        parts.push('<rect x="0" y="0" width="841.89" height="595.28" fill="#fdfaf1" />');
        parts.push('<rect x="20" y="20" width="801.89" height="555.28" fill="none" stroke="' + primary + '" stroke-width="3.2" />');
        parts.push('<rect x="30" y="30" width="781.89" height="535.28" fill="none" stroke="' + accent + '" stroke-width="1.1" stroke-dasharray="4 3" />');
        parts.push('<rect x="36" y="36" width="769.89" height="523.28" fill="none" stroke="' + primary + '" stroke-width="0.6" />');
        [[30, 30], [811.89, 30], [30, 565.28], [811.89, 565.28]].forEach(function (pt) {
          parts.push('<polygon points="' + pt[0] + ',' + (pt[1] - 9) + ' ' + (pt[0] + 9) + ',' + pt[1] + ' ' + pt[0] + ',' + (pt[1] + 9) + ' ' + (pt[0] - 9) + ',' + pt[1] + '" fill="' + primary + '" />');
          parts.push('<polygon points="' + pt[0] + ',' + (pt[1] - 5) + ' ' + (pt[0] + 5) + ',' + pt[1] + ' ' + pt[0] + ',' + (pt[1] + 5) + ' ' + (pt[0] - 5) + ',' + pt[1] + '" fill="' + accent + '" />');
        });
      } else if (style === 'minimal') {
        parts.push('<rect x="48" y="20.5" width="745.89" height="3.5" fill="' + primary + '" />');
        parts.push('<rect x="48" y="571.78" width="745.89" height="3.5" fill="' + primary + '" />');
        parts.push('<polyline points="24,56 24,22 58,22" fill="none" stroke="' + accent + '" stroke-width="2.2" />');
        parts.push('<polyline points="783.89,22 817.89,22 817.89,56" fill="none" stroke="' + accent + '" stroke-width="2.2" />');
        parts.push('<polyline points="24,539.28 24,573.28 58,573.28" fill="none" stroke="' + accent + '" stroke-width="2.2" />');
        parts.push('<polyline points="783.89,573.28 817.89,573.28 817.89,539.28" fill="none" stroke="' + accent + '" stroke-width="2.2" />');
      } else if (style === 'modern') {
        parts.push('<rect x="0" y="0" width="24" height="595.28" fill="' + primary + '" />');
        parts.push('<rect x="24" y="0" width="6" height="595.28" fill="' + accent + '" />');
        parts.push('<rect x="42" y="22" width="777.89" height="551.28" fill="none" stroke="' + primary + '" stroke-width="1.2" />');
      } else if (style === 'executive') {
        parts.push('<rect x="0" y="0" width="841.89" height="128" fill="' + primary + '" />');
        parts.push('<rect x="0" y="128" width="841.89" height="4" fill="' + accent + '" />');
        parts.push('<rect x="24" y="22" width="793.89" height="551.28" fill="none" stroke="' + primary + '" stroke-width="1" />');
      } else {
        parts.push('<rect x="22" y="22" width="797.89" height="551.28" fill="none" stroke="' + primary + '" stroke-width="3" />');
        parts.push('<rect x="30" y="30" width="781.89" height="535.28" fill="none" stroke="' + accent + '" stroke-width="1" />');
      }
    }
    svg.innerHTML = parts.join('');
  }

  function refreshStudio() {
    syncHiddenLayout();

    var stage = document.getElementById('cert-studio-stage');
    if (!stage) return;
    var stageW = stage.clientWidth || 720;
    var sc = stageW / 841.89;

    var style = getTemplateStyle();
    var primary = document.getElementById('inp-primary-color').value || '#142b72';
    var accent  = document.getElementById('inp-accent-color').value || '#d49e2a';
    document.getElementById('lbl-primary-color').textContent = primary;
    document.getElementById('lbl-accent-color').textContent = accent;

    var bgOp = (parseFloat(document.getElementById('bg-opacity-range').value || '100') / 100);
    var bgImg = document.getElementById('stage-bg-img');
    if (bgImg) bgImg.style.opacity = bgOp;

    var wavesChk = document.getElementById('chk-show-waves');
    var showWaves = wavesChk ? wavesChk.checked : true;
    renderBackdropSvg(style, primary, accent, layoutState.show_border, showWaves && (bgImg.classList.contains('hidden') || bgOp < 0.85));

    // Update Layer Chips
    var borderChip = document.getElementById('chip-border');
    if (borderChip) {
      borderChip.className = layoutState.show_border
        ? 'px-2.5 py-1 rounded-lg border font-semibold cursor-pointer bg-emerald-50 border-emerald-400 text-emerald-800'
        : 'px-2.5 py-1 rounded-lg border font-semibold cursor-pointer bg-slate-50 border-slate-200 text-slate-400';
    }
    document.querySelectorAll('[data-layer-toggle]').forEach(function (btn) {
      var k = btn.getAttribute('data-layer-toggle');
      var on = !!layoutState[k];
      btn.className = on
        ? 'px-2 py-1 font-bold cursor-pointer border-r border-slate-200 text-emerald-600 bg-emerald-50'
        : 'px-2 py-1 font-bold cursor-pointer border-r border-slate-200 text-slate-300 bg-white';
    });

    // Logos
    ['left', 'center', 'right'].forEach(function (pos) {
      var el = document.getElementById('el-logo_' + pos);
      var on = !!layoutState['show_logo_' + pos];
      el.style.display = on ? '' : 'none';
      el.style.left = layoutState['logo_' + pos + '_x'] + '%';
      el.style.top  = layoutState['logo_' + pos + '_y'] + '%';
      var pxH = Math.max(18, Math.round(layoutState['logo_' + pos + '_size'] * sc));
      el.style.height = pxH + 'px';
    });

    // SL Number
    var slPrefix = (document.getElementById('inp-sl-prefix').value || 'CERT').trim().toUpperCase();
    var slPad = parseInt(document.getElementById('inp-sl-padding').value || '4', 10);
    var slSample = slPrefix + '-' + '000001'.slice(-slPad);
    var slEl = document.getElementById('el-sl');
    slEl.style.display = layoutState.show_sl ? '' : 'none';
    slEl.style.left = layoutState.sl_x + '%';
    slEl.style.top = layoutState.sl_y + '%';
    slEl.style.fontSize = Math.max(8, layoutState.sl_size * sc) + 'px';
    slEl.textContent = 'SL: ' + slSample;
    if (style === 'classic' || style === 'modern' || style === 'geometric' || style === 'minimal') {
      slEl.style.background = primary;
      slEl.style.color = '#ffffff';
    } else if (
      (style === 'executive' && layoutState.show_border && layoutState.sl_y < 20) ||
      (style === 'emerald' && layoutState.show_border && layoutState.sl_y < 10)
    ) {
      slEl.style.background = 'transparent';
      slEl.style.color = '#ffffff';
    } else {
      slEl.style.background = 'transparent';
      slEl.style.color = '#1e293b';
    }

    // Organizer
    var orgEl = document.getElementById('el-organizer');
    var orgText = (document.getElementById('inp-organizer').value || '').trim();
    orgEl.style.display = (layoutState.show_organizer && orgText !== '') ? '' : 'none';
    orgEl.style.left = layoutState.org_x + '%';
    orgEl.style.top = layoutState.org_y + '%';
    orgEl.style.fontSize = Math.max(7, layoutState.org_size * sc) + 'px';
    orgEl.style.color = accent;
    orgEl.textContent = orgText.toUpperCase();

    // Title + Divider
    var titleEl = document.getElementById('el-title');
    var titleText = (document.getElementById('inp-title').value || 'Certificate of Participation').trim();
    titleEl.style.display = layoutState.show_title ? '' : 'none';
    titleEl.style.left = layoutState.title_x + '%';
    titleEl.style.top = layoutState.title_y + '%';
    var titleTxtEl = document.getElementById('stage-title-text');
    var upperTitleStyles = ['classic', 'modern', 'executive', 'royal', 'academic'];
    titleTxtEl.textContent = upperTitleStyles.indexOf(style) !== -1 ? titleText.toUpperCase() : titleText;
    titleTxtEl.style.fontSize = Math.max(11, layoutState.title_size * sc) + 'px';
    titleTxtEl.style.color = (style === 'executive' && layoutState.show_border && layoutState.title_y < 21) ? '#ffffff' : primary;
    var divEl = document.getElementById('stage-title-divider');
    divEl.style.display = layoutState.show_divider ? 'flex' : 'none';
    divEl.style.color = accent;

    // Subtitle
    var subEl = document.getElementById('el-subtitle');
    var subText = (document.getElementById('inp-subtitle').value || '').trim().toUpperCase();
    subEl.style.display = (layoutState.show_subtitle && subText !== '') ? '' : 'none';
    subEl.style.left = layoutState.subtitle_x + '%';
    subEl.style.top = layoutState.subtitle_y + '%';
    subEl.style.fontSize = Math.max(7, layoutState.subtitle_size * sc) + 'px';
    subEl.style.letterSpacing = (style === 'sqat' || style === 'custom') ? '0.25em' : '0.08em';
    subEl.style.color = '#334155';
    subEl.textContent = subText;

    // Participant Name + Underline
    var nameEl = document.getElementById('el-name');
    nameEl.style.display = layoutState.show_name ? '' : 'none';
    nameEl.style.left = layoutState.name_x + '%';
    nameEl.style.top = layoutState.name_y + '%';
    var nameTxt = document.getElementById('stage-name-text');
    var fontType = document.getElementById('inp-name-font').value;
    nameTxt.style.fontFamily = (fontType === 'script') ? '"Great Vibes", Georgia, serif' : ((fontType === 'serif') ? 'Georgia, serif' : 'inherit');
    nameTxt.style.fontStyle = (fontType === 'serif') ? 'italic' : 'normal';
    nameTxt.style.fontWeight = (fontType === 'sans') ? '700' : '400';
    nameTxt.style.fontSize = Math.max(14, layoutState.name_size * sc) + 'px';
    nameTxt.style.color = primary;
    var nameLine = document.getElementById('stage-name-line');
    nameLine.style.display = layoutState.show_name_line ? 'block' : 'none';
    nameLine.style.width = Math.max(60, Math.round(layoutState.name_line_width * sc)) + 'px';
    nameLine.style.backgroundColor = (style === 'sqat' || style === 'custom') ? '#263d7a' : accent;

    // Body Copy
    var bodyEl = document.getElementById('el-body');
    bodyEl.style.display = layoutState.show_body ? '' : 'none';
    bodyEl.style.left = layoutState.body_x + '%';
    bodyEl.style.top = layoutState.body_y + '%';
    bodyEl.style.width = Math.max(150, Math.round(layoutState.body_width * sc)) + 'px';
    bodyEl.style.fontSize = Math.max(7, layoutState.body_size * sc) + 'px';
    bodyEl.style.color = '#1e293b';
    bodyEl.innerHTML = renderRichPreviewHtml(
      document.getElementById('body_text_input').value,
      document.getElementById('inp-name').value,
      document.getElementById('inp-date').value,
      document.getElementById('inp-venue').value,
      slSample
    );

    // QR Code
    var qrEl = document.getElementById('el-qr');
    qrEl.style.display = layoutState.show_qr ? '' : 'none';
    qrEl.style.left = layoutState.qr_x + '%';
    qrEl.style.top = layoutState.qr_y + '%';
    var qrBox = document.getElementById('stage-qr-box');
    var qrPx = Math.max(22, Math.round(layoutState.qr_size * sc));
    qrBox.style.width = qrPx + 'px';
    qrBox.style.height = qrPx + 'px';

    // Signatories 1..3
    var sigRows = Array.from(document.querySelectorAll('#signatories-container .sig-row'));
    var sigScale = (layoutState.sig_scale || 100) / 100;
    for (var s = 1; s <= 3; s++) {
      var sEl = document.getElementById('el-sig' + s);
      var row = sigRows[s - 1];
      if (!row || !layoutState.show_signatures) {
        sEl.style.display = 'none';
        continue;
      }
      sEl.style.display = '';
      sEl.style.left = layoutState['sig' + s + '_x'] + '%';
      sEl.style.top = layoutState['sig' + s + '_y'] + '%';

      var sName = (row.querySelector('input[name="sig_name[]"]').value || '').trim();
      var sTitle = (row.querySelector('input[name="sig_title[]"]').value || '').trim();
      var sOrg = (row.querySelector('input[name="sig_org[]"]').value || '').trim();
      var clearChk = row.querySelector('input[type="checkbox"]');
      var thumbImg = row.querySelector('.sig-preview-thumb');
      var imgSrc = sigUploadDataUrls[s - 1] || ((!clearChk || !clearChk.checked) && thumbImg ? thumbImg.src : '');

      var sImgEl = document.getElementById('stage-sig-img-' + s);
      if (imgSrc) {
        sImgEl.src = imgSrc;
        sImgEl.style.height = Math.max(16, Math.round(38 * sc * sigScale)) + 'px';
        sImgEl.classList.remove('hidden');
      } else {
        sImgEl.classList.add('hidden');
      }

      document.getElementById('stage-sig-line-' + s).style.width = Math.max(60, Math.round(180 * sc * sigScale)) + 'px';
      var snEl = document.getElementById('stage-sig-name-' + s);
      snEl.textContent = sName || ('Signatory #' + s);
      snEl.style.color = primary;
      snEl.style.fontSize = Math.max(7, 10.5 * sc * sigScale) + 'px';

      var stEl = document.getElementById('stage-sig-title-' + s);
      stEl.textContent = [sTitle, sOrg].filter(Boolean).join(', ');
      stEl.style.fontSize = Math.max(6, 9 * sc * sigScale) + 'px';
    }
  }

  function previewStageBackground(input) {
    if (!input || !input.files || !input.files[0]) return;
    var applyBg = document.getElementById('inp-apply-template-bg');
    if (applyBg) applyBg.value = '';
    var r = new FileReader();
    r.onload = function (e) {
      var img = document.getElementById('stage-bg-img');
      img.src = e.target.result;
      img.classList.remove('hidden');
      refreshStudio();
    };
    r.readAsDataURL(input.files[0]);
  }

  function clearStageBackground() {
    var applyBg = document.getElementById('inp-apply-template-bg');
    if (applyBg) applyBg.value = '';
    var img = document.getElementById('stage-bg-img');
    img.src = '';
    img.classList.add('hidden');
    refreshStudio();
  }

  function triggerLogoUpload(pos) {
    var inp = document.getElementById('inp-file-logo_' + pos);
    if (inp) {
      inp.click();
    }
  }

  function triggerSelectedLogoUpload() {
    if (selectedComp === 'logo_left' || selectedComp === 'logo_center' || selectedComp === 'logo_right') {
      triggerLogoUpload(selectedComp.replace('logo_', ''));
    }
  }

  function previewStageLogo(input, pos) {
    if (!input || !input.files || !input.files[0]) return;
    var applyLogo = document.getElementById('inp-apply-template-logo-' + pos);
    if (applyLogo) applyLogo.value = '';
    var rmChk = document.querySelector('input[name="remove_logo_' + pos + '"]');
    if (rmChk) rmChk.checked = false;
    layoutState['show_logo_' + pos] = true;
    var r = new FileReader();
    r.onload = function (e) {
      var img = document.getElementById('stage-img-logo_' + pos);
      var ph = document.getElementById('stage-ph-logo_' + pos);
      img.src = e.target.result;
      img.classList.remove('hidden');
      if (ph) ph.classList.add('hidden');
      refreshStudio();
    };
    r.readAsDataURL(input.files[0]);
  }

  function clearStageLogo(pos) {
    var applyLogo = document.getElementById('inp-apply-template-logo-' + pos);
    if (applyLogo) applyLogo.value = '';
    var img = document.getElementById('stage-img-logo_' + pos);
    var ph = document.getElementById('stage-ph-logo_' + pos);
    img.src = '';
    img.classList.add('hidden');
    if (ph) ph.classList.remove('hidden');
  }

  function renderSavedTemplatesShelf() {
    var shelf = document.getElementById('saved-templates-shelf');
    if (!shelf) return;
    if (!SAVED_CUSTOM_TEMPLATES || SAVED_CUSTOM_TEMPLATES.length === 0) {
      shelf.innerHTML = '<span class="text-[11px] text-slate-400 italic">No saved templates yet — design any layout or upload a demo blank and click "Save as Template".</span>';
      return;
    }
    var html = [];
    SAVED_CUSTOM_TEMPLATES.forEach(function (tpl) {
      var escName = String(tpl.name || 'Saved Template').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
      var escStyle = String(tpl.template_style || 'custom').replace(/[^a-z0-9_-]/gi, '');
      var prim = String(tpl.primary_color || '#142b72');
      var acc = String(tpl.accent_color || '#d49e2a');
      html.push(
        '<div class="inline-flex items-center rounded-lg border border-blue-200 bg-white shadow-2xs overflow-hidden">' +
          '<button type="button" onclick="applySavedTemplate(' + parseInt(tpl.id, 10) + ')" class="px-2.5 py-1 text-[11px] font-bold text-slate-700 hover:bg-blue-50 hover:text-blue-800 inline-flex items-center gap-1.5 cursor-pointer">' +
            '<span class="w-2 h-2 rounded-full" style="background:' + prim + '"></span>' +
            '<span class="w-2 h-2 rounded-full -ml-1" style="background:' + acc + '"></span>' +
            '<span>' + escName + '</span>' +
            '<span class="text-[10px] font-mono uppercase text-slate-400">(' + escStyle + ')</span>' +
          '</button>' +
          '<button type="button" onclick="deleteSavedTemplate(' + parseInt(tpl.id, 10) + ')" title="Delete saved template" class="px-1.5 py-1 text-[11px] font-bold text-slate-400 hover:text-red-600 hover:bg-red-50 border-l border-slate-200 cursor-pointer">&times;</button>' +
        '</div>'
      );
    });
    shelf.innerHTML = html.join('');
  }

  function applySavedTemplate(tplId) {
    var tpl = null;
    for (var i = 0; i < SAVED_CUSTOM_TEMPLATES.length; i++) {
      if (parseInt(SAVED_CUSTOM_TEMPLATES[i].id, 10) === parseInt(tplId, 10)) {
        tpl = SAVED_CUSTOM_TEMPLATES[i];
        break;
      }
    }
    if (!tpl) return;

    var style = tpl.template_style || 'custom';
    var radio = document.querySelector('input[name="template_style"][value="' + style + '"]');
    if (radio) {
      radio.checked = true;
      updateTemplateRadioCards();
    }

    var pEl = document.getElementById('inp-primary-color');
    var aEl = document.getElementById('inp-accent-color');
    if (pEl && tpl.primary_color) pEl.value = tpl.primary_color;
    if (aEl && tpl.accent_color) aEl.value = tpl.accent_color;

    var fontEl = document.getElementById('inp-name-font');
    if (fontEl && tpl.name_font) fontEl.value = tpl.name_font;

    var wavesChk = document.getElementById('chk-show-waves');
    if (wavesChk) wavesChk.checked = !!parseInt(tpl.show_waves, 10);

    var opRange = document.getElementById('bg-opacity-range');
    if (opRange && typeof tpl.bg_opacity !== 'undefined') {
      opRange.value = String(tpl.bg_opacity);
      var opVal = document.getElementById('bg-opacity-val');
      if (opVal) opVal.textContent = tpl.bg_opacity + '%';
    }

    var titleEl = document.getElementById('inp-title');
    if (titleEl && tpl.certificate_title) titleEl.value = tpl.certificate_title;
    var subEl = document.getElementById('inp-subtitle');
    if (subEl && tpl.certificate_subtitle) subEl.value = tpl.certificate_subtitle;
    var bodyEl = document.getElementById('body_text_input');
    if (bodyEl && tpl.body_text) bodyEl.value = tpl.body_text;

    var sigRows = document.querySelectorAll('#signatories-container .sig-row').length;
    var defaults = getDefaultPositions(style, sigRows);
    try {
      var parsed = tpl.layout_json ? JSON.parse(tpl.layout_json) : {};
      if (parsed && typeof parsed === 'object') {
        Object.keys(defaults).forEach(function (k) {
          if (typeof parsed[k] !== 'undefined') {
            defaults[k] = parsed[k];
          }
        });
      }
    } catch (e) {}
    layoutState = defaults;

    // Apply background & logo assets from saved template
    var bgRel = tpl.background_image || '';
    var applyBg = document.getElementById('inp-apply-template-bg');
    if (applyBg) applyBg.value = bgRel;
    var bgImg = document.getElementById('stage-bg-img');
    var bgInput = document.getElementById('background-file-input');
    if (bgInput) bgInput.value = '';
    var rmBg = document.querySelector('input[name="remove_background_image"]');
    if (rmBg) rmBg.checked = false;
    if (bgRel && bgImg) {
      bgImg.src = STUDIO_BASE_URL + bgRel.replace(/^\/+/, '');
      bgImg.classList.remove('hidden');
    } else if (bgImg) {
      bgImg.src = '';
      bgImg.classList.add('hidden');
    }

    ['left', 'center', 'right'].forEach(function (pos) {
      var rel = tpl['logo_' + pos] || '';
      var applyInp = document.getElementById('inp-apply-template-logo-' + pos);
      if (applyInp) applyInp.value = rel;
      var rmChk = document.querySelector('input[name="remove_logo_' + pos + '"]');
      if (rmChk) rmChk.checked = false;
      var fileInp = document.querySelector('input[name="logo_' + pos + '_file"]');
      if (fileInp) fileInp.value = '';
      var img = document.getElementById('stage-img-logo_' + pos);
      var ph = document.getElementById('stage-ph-logo_' + pos);
      if (rel && img) {
        img.src = STUDIO_BASE_URL + rel.replace(/^\/+/, '');
        img.classList.remove('hidden');
        if (ph) ph.classList.add('hidden');
      } else if (img) {
        img.src = '';
        img.classList.add('hidden');
        if (ph) ph.classList.remove('hidden');
      }
    });

    refreshStudio();
    selectComponent(selectedComp);
  }

  function saveCurrentAsTemplate() {
    var progTitle = (document.getElementById('inp-name').value || '').trim();
    var suggested = progTitle ? (progTitle + ' Template') : 'My Custom Template';
    var name = window.prompt('Save current design (layout, colors, background & logos) as reusable template:', suggested);
    if (!name || !name.trim()) return;

    syncHiddenLayout();
    var form = document.getElementById('program-builder-form');
    var fd = new FormData(form);
    fd.set('template_name', name.trim());

    fetch(STUDIO_BASE_URL + 'admin/templates/save', {
      method: 'POST',
      body: fd,
      credentials: 'same-origin'
    })
      .then(function (r) { return r.json(); })
      .then(function (data) {
        if (!data || !data.success) {
          alert((data && data.message) ? data.message : 'Failed to save template.');
          return;
        }
        SAVED_CUSTOM_TEMPLATES.unshift(data.template);
        renderSavedTemplatesShelf();
        alert(data.message || 'Template saved!');
      })
      .catch(function () {
        alert('Error saving template.');
      });
  }

  function deleteSavedTemplate(tplId) {
    if (!window.confirm('Delete this saved custom template? Existing programs using its copied assets are unaffected.')) return;
    var csrfEl = document.querySelector('#program-builder-form input[name="_csrf"]');
    var fd = new FormData();
    if (csrfEl) fd.append('_csrf', csrfEl.value);

    fetch(STUDIO_BASE_URL + 'admin/templates/' + parseInt(tplId, 10) + '/delete', {
      method: 'POST',
      body: fd,
      credentials: 'same-origin'
    })
      .then(function (r) { return r.json(); })
      .then(function (data) {
        if (!data || !data.success) {
          alert('Could not delete template.');
          return;
        }
        SAVED_CUSTOM_TEMPLATES = SAVED_CUSTOM_TEMPLATES.filter(function (t) {
          return parseInt(t.id, 10) !== parseInt(tplId, 10);
        });
        renderSavedTemplatesShelf();
      })
      .catch(function () {
        alert('Error deleting template.');
      });
  }

  function previewSigRowImage(input) {
    if (!input || !input.files || !input.files[0]) return;
    var row = input.closest('.sig-row');
    var rows = Array.from(document.querySelectorAll('#signatories-container .sig-row'));
    var idx = rows.indexOf(row);
    if (idx < 0) return;
    var r = new FileReader();
    r.onload = function (e) {
      sigUploadDataUrls[idx] = e.target.result;
      refreshStudio();
    };
    r.readAsDataURL(input.files[0]);
  }

  (function initVisualStudio() {
    var stage = document.getElementById('cert-studio-stage');
    if (!stage) return;

    document.querySelectorAll('.studio-handle').forEach(function (handle) {
      handle.addEventListener('dblclick', function (e) {
        var comp = handle.getAttribute('data-comp') || '';
        if (comp === 'logo_left' || comp === 'logo_center' || comp === 'logo_right') {
          e.stopPropagation();
          selectComponent(comp);
          triggerLogoUpload(comp.replace('logo_', ''));
        }
      });

      handle.addEventListener('pointerdown', function (e) {
        var comp = handle.getAttribute('data-comp');
        var meta = COMP_META[comp];
        if (!meta) return;
        selectComponent(comp);

        var startX = e.clientX;
        var startY = e.clientY;
        var hasDragged = false;
        handle.setPointerCapture(e.pointerId);

        var snapV = document.getElementById('snap-v');
        var snapH = document.getElementById('snap-h');

        function onMove(ev) {
          if (!hasDragged) {
            if (Math.hypot(ev.clientX - startX, ev.clientY - startY) < 3) return;
            hasDragged = true;
          }
          var rect = stage.getBoundingClientRect();
          if (!rect.width || !rect.height) return;
          var px = Math.max(4, Math.min(96, ((ev.clientX - rect.left) / rect.width) * 100));
          var py = Math.max(3, Math.min(96, ((ev.clientY - rect.top) / rect.height) * 100));

          if (Math.abs(px - 50) <= 1.2) {
            px = 50;
            snapV.classList.remove('hidden');
          } else {
            snapV.classList.add('hidden');
          }
          if (Math.abs(py - 50) <= 1.2) {
            py = 50;
            snapH.classList.remove('hidden');
          } else {
            snapH.classList.add('hidden');
          }

          px = Math.round(px * 2) / 2;
          py = Math.round(py * 2) / 2;
          layoutState[meta.xKey] = px;
          layoutState[meta.yKey] = py;
          handle.style.left = px + '%';
          handle.style.top = py + '%';
          syncHiddenLayout();
          updateInspector();
        }

        function onUp() {
          snapV.classList.add('hidden');
          snapH.classList.add('hidden');
          handle.removeEventListener('pointermove', onMove);
          handle.removeEventListener('pointerup', onUp);
          handle.removeEventListener('pointercancel', onUp);
        }

        handle.addEventListener('pointermove', onMove);
        handle.addEventListener('pointerup', onUp);
        handle.addEventListener('pointercancel', onUp);
      });
    });

    window.addEventListener('resize', refreshStudio);
    renderSavedTemplatesShelf();
    refreshStudio();
    selectComponent('name');
  })();

  function insertToken(textareaId, token) {
    var el = document.getElementById(textareaId);
    if (!el) return;
    var start = el.selectionStart || 0;
    var end = el.selectionEnd || 0;
    el.value = el.value.substring(0, start) + token + el.value.substring(end);
    el.focus();
    el.selectionStart = el.selectionEnd = start + token.length;
    refreshStudio();
  }

  function refreshSigLabels() {
    var rows = document.querySelectorAll('#signatories-container .sig-row');
    rows.forEach(function (row, idx) {
      var lbl = row.querySelector('.sig-label');
      if (lbl) lbl.textContent = 'Signatory #' + (idx + 1);
    });
    refreshStudio();
  }

  function addSignatoryRow() {
    var container = document.getElementById('signatories-container');
    if (!container) return;
    var count = container.querySelectorAll('.sig-row').length;
    if (count >= 3) {
      alert('Maximum of 3 signatories per certificate.');
      return;
    }
    var div = document.createElement('div');
    div.className = 'sig-row rounded-xl border border-slate-200 p-4 bg-slate-50/50 space-y-3';
    div.innerHTML =
      '<div class="flex items-center justify-between">' +
        '<span class="text-xs font-bold text-slate-700 sig-label">Signatory #' + (count + 1) + '</span>' +
        '<button type="button" onclick="removeSignatoryRow(this)" class="text-xs font-semibold text-red-600 hover:underline cursor-pointer">Remove</button>' +
      '</div>' +
      '<div class="grid grid-cols-1 sm:grid-cols-3 gap-3">' +
        '<div><label class="block text-[11px] font-bold text-slate-600">Name</label><input type="text" name="sig_name[]" oninput="refreshStudio()" placeholder="Name" class="mt-1 w-full px-3 py-2 rounded-lg border border-slate-300 bg-white text-xs"></div>' +
        '<div><label class="block text-[11px] font-bold text-slate-600">Designation / Title</label><input type="text" name="sig_title[]" oninput="refreshStudio()" placeholder="Title" class="mt-1 w-full px-3 py-2 rounded-lg border border-slate-300 bg-white text-xs"></div>' +
        '<div><label class="block text-[11px] font-bold text-slate-600">Organization</label><input type="text" name="sig_org[]" oninput="refreshStudio()" placeholder="Organization" class="mt-1 w-full px-3 py-2 rounded-lg border border-slate-300 bg-white text-xs"></div>' +
      '</div>' +
      '<div class="pt-1">' +
        '<input type="hidden" name="sig_existing_image[]" value="">' +
        '<input type="file" name="sig_image[]" accept="image/png,image/jpeg,image/webp" onchange="previewSigRowImage(this)" class="w-full text-xs text-slate-600">' +
      '</div>';
    container.appendChild(div);
    refreshSigLabels();
  }

  function removeSignatoryRow(btn) {
    var container = document.getElementById('signatories-container');
    if (!container) return;
    var rows = container.querySelectorAll('.sig-row');
    if (rows.length <= 1) {
      alert('At least 1 signatory row is kept (or hide Signatories in the studio).');
      return;
    }
    var row = btn.closest('.sig-row');
    if (row) row.remove();
    refreshSigLabels();
  }
</script>
