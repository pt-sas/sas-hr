<?= $this->extend('backend/_partials/overview') ?>

<?= $this->section('content'); ?>
<?= $this->include('Views/masterdata/appraisal-reusable/modal_score_comparison') ?>
<?= $this->include('Views/masterdata/appraisal-reusable/modal_attendance_summary') ?>


<?php
    $hasActiveCycle = !empty($active_cycle);
    $cycId      = is_object($active_cycle) ? ($active_cycle->md_appraisal_cycle_id ?? '') : ($active_cycle['md_appraisal_cycle_id'] ?? '');
    $cycTitle   = is_object($active_cycle) ? ($active_cycle->title ?? '') : ($active_cycle['title'] ?? '');
    $cycStart   = is_object($active_cycle) ? ($active_cycle->start_date ?? '') : ($active_cycle['start_date'] ?? '');
    $cycEnd     = is_object($active_cycle) ? ($active_cycle->end_date ?? '') : ($active_cycle['end_date'] ?? '');
    $cycDlFill  = is_object($active_cycle) ? ($active_cycle->deadline_filling ?? '') : ($active_cycle['deadline_filling'] ?? '');
    $cycDlRev   = is_object($active_cycle) ? ($active_cycle->deadline_review ?? '') : ($active_cycle['deadline_review'] ?? '');
    $cycDlRead  = is_object($active_cycle) ? ($active_cycle->deadline_reading ?? '') : ($active_cycle['deadline_reading'] ?? '');
    $cycDlOver  = is_object($active_cycle) ? ($active_cycle->deadline_override ?? '') : ($active_cycle['deadline_override'] ?? '');
    $cycStatus  = is_object($active_cycle) ? ($active_cycle->status ?? 'OPEN') : ($active_cycle['status'] ?? 'OPEN');

    $activeDate = !empty($current_date) ? $current_date : date('Y-m-d');

    // Workflow stages
    if (!empty($active_cycle) && (method_exists($active_cycle, 'getStageDeadlines') || method_exists($active_cycle, 'getStagedDeadlines') || method_exists($active_cycle, 'getStagedDeadline'))) {
        $stages = method_exists($active_cycle, 'getStageDeadlines') ? $active_cycle->getStageDeadlines() : (method_exists($active_cycle, 'getStagedDeadlines') ? $active_cycle->getStagedDeadlines() : $active_cycle->getStagedDeadline());
    } else {
        $stages = [
            1 => ['name' => 'Penugasan & Perencanaan', 'sub' => 'HR memulai siklus',           'date' => null, 'date_fmt' => '-'],
            2 => ['name' => 'Pengisian Evaluasi',      'sub' => 'Penilaian form',         'date' => null, 'date_fmt' => '-'],
            3 => ['name' => 'Pemeriksaan Atasan',      'sub' => 'Peninjauan form',    'date' => null, 'date_fmt' => '-'],
            4 => ['name' => 'Persetujuan Karyawan',    'sub' => 'Karyawan membaca & menyetujui','date' => null, 'date_fmt' => '-'],
            5 => ['name' => 'Masa Tenggang HR',        'sub' => 'Intervensi HR',     'date' => null, 'date_fmt' => '-'],
            6 => ['name' => 'Finalisasi',              'sub' => 'Penetapan hasil akhir',        'date' => null, 'date_fmt' => '-'],
        ];
    }

    // Active stage resolution based on active date
    $currentStage = isset($current_stage)
        ? (int) $current_stage
        : (($active_cycle && method_exists($active_cycle, 'getCurrentStage')) ? $active_cycle->getCurrentStage($activeDate) : 2);

    // Global hero status based purely on the active cycle's current stage
    $cycCode       = $cycId !== '' ? '#' . $cycId : '-';
    $cycStatusNorm = strtoupper((string) $cycStatus);
    $periodStr     = (!empty($cycStart) && !empty($cycEnd))
        ? date('d M Y', strtotime($cycStart)) . ' – ' . date('d M Y', strtotime($cycEnd))
        : '';

    $heroLabel   = 'Deadline Siklus';
    $heroRawDate = '';
    $dlState     = 'none';
    $dlText      = 'Tanpa batas waktu';
    $dlIcon      = 'far fa-clock';
    $deadlineStr = '-';

    if ($cycStatusNorm === 'CLOSED' || $currentStage >= 6) {
        $heroLabel   = 'Status Siklus';
        $deadlineStr = !empty($cycEnd) ? date('d M Y', strtotime($cycEnd)) : 'Finalisasi';
        $dlState     = 'ok';
        $dlText      = 'Siklus Selesai';
        $dlIcon      = 'fas fa-check-circle text-success';
    } elseif ($currentStage === 1) {
        $heroLabel   = 'Mulai Siklus';
        $heroRawDate = $cycStart;
        $ts          = $heroRawDate !== '' ? strtotime($heroRawDate) : false;
        $deadlineStr = $ts ? date('d M Y', $ts) : '-';
        if ($ts) {
            $daysLeft = (int) floor(($ts - strtotime($activeDate)) / 86400);
            if ($daysLeft > 0) {
                $dlState = 'ok';
                $dlText  = 'Dimulai ' . $daysLeft . ' hari lagi';
            } elseif ($daysLeft === 0) {
                $dlState = 'soon';
                $dlText  = 'Dimulai hari ini';
                $dlIcon  = 'fas fa-hourglass-half';
            } else {
                $dlState = 'none';
                $dlText  = 'Menunggu mulai';
            }
        }
    } else {
        $stageMap = [
            2 => [$cycDlFill ?: $cycEnd, 'Deadline Pengisian'],
            3 => [$cycDlRev  ?: $cycEnd, 'Deadline Peninjauan'],
            4 => [$cycDlRead ?: $cycEnd, 'Deadline Pembacaan'],
            5 => [$cycDlOver ?: $cycEnd, 'Batas Intervensi HR'],
        ];
        [$heroRawDate, $heroLabel] = $stageMap[$currentStage] ?? [$cycEnd, 'Deadline Siklus'];

        $ts          = $heroRawDate !== '' ? strtotime($heroRawDate) : false;
        $deadlineStr = $ts ? date('d M Y', $ts) : '-';
        if ($ts) {
            $daysLeft = (int) floor(($ts - strtotime($activeDate)) / 86400);
            if ($daysLeft < 0) {
                $dlState = 'late';
                $dlText  = 'Terlambat ' . abs($daysLeft) . ' hari';
                $dlIcon  = 'fas fa-exclamation-circle';
            } elseif ($daysLeft === 0) {
                $dlState = 'soon';
                $dlText  = 'Berakhir hari ini';
                $dlIcon  = 'fas fa-hourglass-half';
            } else {
                $dlState = $daysLeft <= 3 ? 'soon' : 'ok';
                $dlText  = $daysLeft . ' hari lagi';
                $dlIcon  = $daysLeft <= 3 ? 'fas fa-hourglass-half' : 'far fa-clock';
            }
        }
    }
?>

<link rel="stylesheet" href="<?= base_url('form_appraisal_filling_style.css') ?>">

<style>
    /* Hide template Add New button for Task List since appraisals are cycle-generated */
    .card-header .new_form { display: none !important; }

    /* Scoped styles for the appraisal task list (Atlantis Pro tokens) */
    .atl-page { --atl-primary:#1572E8; --atl-success:#31CE36; --atl-warning:#FFAD46; --atl-info:#48ABF7; --atl-danger:#F25961;
                --atl-ink:#1f2937; --atl-sub:#4b5563; --atl-line:#e5e9f0; --atl-soft:#f6f8fb; }
    .atl-page .atl-card { background:#fff; border:1px solid var(--atl-line); border-radius:12px; margin-bottom:20px; box-shadow:0 1px 2px rgba(16,24,40,.04); }

    /* Hero */
    .atl-hero { padding:22px 24px; display:flex; flex-wrap:wrap; gap:20px; align-items:center; justify-content:space-between;
                border-left:4px solid var(--atl-primary); }
    .atl-eyebrow { font-size:12px; letter-spacing:.06em; text-transform:uppercase; color:var(--atl-sub); font-weight:700; margin:0 0 4px; }
    .atl-hero-title { font-size:22px; font-weight:800; color:var(--atl-ink); margin:0 0 10px; line-height:1.25; }
    .atl-chips { display:flex; flex-wrap:wrap; gap:8px; }
    .atl-chip { display:inline-flex; align-items:center; gap:6px; font-size:13px; color:var(--atl-ink); background:var(--atl-soft);
                border:1px solid var(--atl-line); border-radius:999px; padding:4px 12px; }
    .atl-chip i { color:var(--atl-sub); }
    .atl-hero-side { display:flex; align-items:stretch; gap:12px; flex-wrap:wrap; }
    .atl-deadline { min-width:190px; border-radius:10px; padding:12px 16px; border:1px solid var(--atl-line); background:var(--atl-soft); }
    .atl-deadline small { display:block; font-size:12px; color:var(--atl-sub); font-weight:600; text-transform:uppercase; letter-spacing:.05em; }
    .atl-deadline strong { display:block; font-size:18px; color:var(--atl-ink); margin:2px 0; }
    .atl-deadline span { font-size:13px; font-weight:700; }
    .atl-deadline--ok span { color:#1a7f1f; }
    .atl-deadline--soon { background:#fff7ea; border-color:#ffd9a3; } .atl-deadline--soon span { color:#8a4b00; }
    .atl-deadline--late { background:#fdecee; border-color:#f7b9bd; } .atl-deadline--late span { color:#a5262e; }
    .atl-deadline--none span { color:var(--atl-sub); }

    /* Pills (never color-only: always icon + text) */
    .atl-pill { display:inline-flex; align-items:center; gap:6px; font-size:12px; font-weight:700; border-radius:999px; padding:4px 10px; white-space:nowrap; border:1px solid transparent; }
    .atl-pill--ok      { background:#e8f8e9; color:#1a7f1f; border-color:#bfe9c1; }
    .atl-pill--warning { background:#fff3e0; color:#8a4b00; border-color:#ffd9a3; }
    .atl-pill--danger  { background:#fdecee; color:#a5262e; border-color:#f7b9bd; }
    .atl-pill--info    { background:#e6f3fe; color:#0b5c9e; border-color:#b8dcfa; }
    .atl-pill--primary { background:#e7f0fd; color:#0d4fb3; border-color:#b5cff7; }
    .atl-pill--muted   { background:#eef0f4; color:#374151; border-color:#d9dde5; }

    /* Stepper */
    .atl-stepper { list-style:none; margin:0; padding:20px 24px; display:flex; gap:0; position:relative; }
    .atl-step { flex:1; position:relative; text-align:center; padding:0 8px; }
    .atl-step-connector { position:absolute; top:16px; left:-50%; width:100%; height:2px; background:var(--atl-line); z-index:0; }
    .atl-step:first-child .atl-step-connector { display:none; }
    .atl-step-connector.is-done { background:var(--atl-success); }
    .atl-step-connector.is-active-leading { background:linear-gradient(90deg, var(--atl-success) 0%, var(--atl-primary) 100%); }
    .atl-dot { position:relative; z-index:1; width:34px; height:34px; margin:0 auto 10px; border-radius:50%; display:flex; align-items:center; justify-content:center;
               font-size:13px; font-weight:800; background:#fff; border:2px solid var(--atl-line); color:var(--atl-sub); transition:all .2s ease; }
    .atl-step.is-done .atl-dot { background:var(--atl-success); border-color:var(--atl-success); color:#fff; box-shadow:0 2px 6px rgba(49,206,54,.25); }
    .atl-step.is-current .atl-dot { background:var(--atl-primary); border-color:var(--atl-primary); color:#fff; box-shadow:0 0 0 4px rgba(21,114,232,.18), 0 2px 8px rgba(21,114,232,.25); }
    .atl-step-content { display:flex; flex-direction:column; align-items:center; }
    .atl-step-name { font-size:13.5px; font-weight:700; color:var(--atl-ink); margin:0 0 2px; line-height:1.3; }
    .atl-step-sub { font-size:11.5px; color:var(--atl-sub); margin:0 0 4px; line-height:1.3; }
    .atl-step:not(.is-done):not(.is-current) .atl-step-name { color:var(--atl-sub); font-weight:600; }
    .atl-step-date { display:inline-flex; align-items:center; gap:4px; font-size:11px; font-weight:600; color:var(--atl-sub); padding:2px 8px; border-radius:999px; background:var(--atl-soft); border:1px solid var(--atl-line); }
    .atl-step-date--done { color:#1a7f1f; background:#e8f8e9; border-color:#bfe9c1; }
    .atl-step-date--active { color:#0b5c9e; background:#e6f3fe; border-color:#b8dcfa; font-weight:700; box-shadow:0 1px 3px rgba(21,114,232,.1); }
    .atl-step-date--active i { color:var(--atl-primary); }
    .atl-step-clickable { cursor: pointer; transition: transform .15s ease; }
    .atl-step-clickable:hover { transform: translateY(-2px); }
    .atl-step-clickable:hover .atl-dot { border-color: var(--atl-primary); color: var(--atl-primary); box-shadow: 0 0 0 3px rgba(21,114,232,.15); }
    .atl-debug-bar { border-left: 4px solid var(--atl-warning); background: #fffdf8; }

    /* Task panel */
    .atl-panel-head { padding:20px 24px 0; }
    .atl-panel-title { font-size:18px; font-weight:800; color:var(--atl-ink); margin:0; }
    .atl-panel-sub { font-size:13px; color:var(--atl-sub); margin:2px 0 0; }
    .atl-tabs { display:flex; gap:4px; flex-wrap:wrap; margin:16px 0 0; padding:0 24px; border-bottom:1px solid var(--atl-line); list-style:none; }
    .atl-tab { display:inline-flex; align-items:center; gap:8px; padding:10px 14px; font-size:14px; font-weight:700; color:var(--atl-sub);
               border:0; background:transparent; border-bottom:3px solid transparent; margin-bottom:-1px; cursor:pointer; min-height:44px; }
    .atl-tab:hover { color:var(--atl-ink); }
    .atl-tab[aria-selected="true"] { color:var(--atl-primary); border-bottom-color:var(--atl-primary); }
    .atl-count { min-width:24px; padding:1px 8px; border-radius:999px; font-size:12px; font-weight:800; background:#eef0f4; color:#374151; text-align:center; }
    .atl-tab[aria-selected="true"] .atl-count { background:var(--atl-primary); color:#fff; }
    .atl-toolbar { display:flex; flex-wrap:wrap; gap:10px; align-items:center; justify-content:space-between; padding:14px 24px; }
    .atl-segment { display:flex; flex-wrap:wrap; gap:6px; }
    .atl-seg { border:1px solid var(--atl-line); background:#fff; color:var(--atl-ink); font-size:13px; font-weight:600; border-radius:999px; padding:6px 14px; min-height:36px; cursor:pointer; }
    .atl-seg:hover { background:var(--atl-soft); }
    .atl-seg[aria-pressed="true"] { background:var(--atl-ink); color:#fff; border-color:var(--atl-ink); }
    .atl-reload { width:40px; height:40px; border-radius:50%; border:1px solid var(--atl-line); background:#fff; color:var(--atl-sub); cursor:pointer; }
    .atl-reload:hover { background:var(--atl-soft); color:var(--atl-primary); }
    .atl-reload.is-spinning i { animation:atl-spin .8s linear infinite; }
    @keyframes atl-spin { to { transform:rotate(360deg); } }
    .atl-page :focus-visible { outline:3px solid rgba(21,114,232,.55); outline-offset:2px; border-radius:6px; }

    /* Informational Notice Box */
    .atl-notice-box {
        margin: 16px 24px 12px;
        padding: 14px 18px;
        border-radius: 10px;
        border: 1px solid #b8dcfa;
        background: #e6f3fe;
        color: #0b5c9e;
        display: none;
    }
    .atl-notice-box.is-visible { display: block; }
    .atl-alert { margin:0 24px 16px; border-radius:10px; border:1px solid #f7b9bd; background:#fdecee; color:#a5262e; padding:12px 16px; display:none; align-items:center; justify-content:space-between; gap:12px; flex-wrap:wrap; }
    .atl-alert.is-visible { display:flex; }
    .atl-vh { position:absolute !important; width:1px; height:1px; overflow:hidden; clip:rect(0 0 0 0); white-space:nowrap; }

    /* Empty cycle */
    .atl-nocycle { text-align:center; padding:56px 20px; color:var(--atl-sub); }
    .atl-nocycle i { font-size:44px; color:#9aa4b5; margin-bottom:12px; display:block; }
    .atl-nocycle h4 { color:var(--atl-ink); font-weight:800; }

    /* Audit timeline */
    .atl-tl { list-style:none; margin:0; padding:0 0 0 22px; border-left:2px solid var(--atl-line); }
    .atl-tl-item { position:relative; padding:0 0 18px 18px; }
    .atl-tl-item::before { content:""; position:absolute; left:-30px; top:4px; width:14px; height:14px; border-radius:50%; background:#fff; border:3px solid var(--atl-primary); }
    .atl-tl-head { display:flex; justify-content:space-between; gap:8px; flex-wrap:wrap; align-items:center; margin-bottom:4px; }
    .atl-tl-time { font-size:12.5px; color:var(--atl-sub); }
    .atl-tl-line { font-size:13px; color:var(--atl-sub); margin:2px 0; }
    .atl-tl-note { font-size:13px; color:var(--atl-ink); background:var(--atl-soft); border:1px solid var(--atl-line); border-radius:8px; padding:8px 10px; margin-top:6px; }

    /* Draft row highlight (overrides Bootstrap .table-striped) */
    .atl-page .tb_display tbody tr.atl-row-draft,
    .atl-page .tb_display tbody tr.atl-row-draft:nth-of-type(odd),
    .atl-page .tb_display tbody tr:has([data-draft="1"]),
    .atl-page .tb_display tbody tr:has([data-draft="1"]):nth-of-type(odd) {
        background-color: #fffbeb !important;
    }
    .atl-page .tb_display tbody tr.atl-row-draft:hover,
    .atl-page .tb_display tbody tr:has([data-draft="1"]):hover {
        background-color: #fef3c7 !important;
    }
    .atl-page .tb_display tbody tr.atl-row-draft td:first-child,
    .atl-page .tb_display tbody tr:has([data-draft="1"]) td:first-child {
        border-left: 3px solid #f59e0b;
    }
    .atl-draft-pill {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        margin-left: 6px;
        padding: 2px 8px;
        font-size: 11px;
        font-weight: 700;
        border-radius: 3px;
        border-width: 1.5px;
        border-style: solid;
        vertical-align: middle;

        /* Opsi A: Amber */
        background: #FFF1D6;
        border-color: #F0B44C;
        color: #8A4B08;
    }

    /* Mobile: stepper vertical */
    @media (max-width: 767.98px) {
        .atl-hero, .atl-stepper, .atl-panel-head, .atl-toolbar { padding-left:16px; padding-right:16px; }
        .atl-tabs { padding:0 8px; }
        .atl-stepper { flex-direction:column; gap:0; padding:16px 18px; }
        .atl-step { display:flex; align-items:flex-start; gap:14px; text-align:left; padding:0 0 18px 0; }
        .atl-step-connector { top:34px; left:16px; width:2px; height:calc(100% - 18px); transform:none; }
        .atl-step-connector.is-active-leading { background:linear-gradient(180deg, var(--atl-success) 0%, var(--atl-primary) 100%); }
        .atl-dot { margin:0; flex:0 0 34px; }
        .atl-step-content { align-items:flex-start; text-align:left; }
        .atl-step-name { font-size:14px; margin-top:2px; }
        .atl-step-sub { font-size:12px; margin-bottom:6px; }
    }
    @media (prefers-reduced-motion: reduce) {
        .atl-reload.is-spinning i, .fa-spin { animation:none !important; }
    }
</style>

<!-- CARD FORM (Action T standard: hidden by default in custom.css) -->
<div class="card-body card-form" id="card_form_container"></div>

<div class="card-body card-main atl-page">

    <?php if (!$hasActiveCycle && empty($count_history) && empty($count_employee)): ?>
    <!-- =================================================================== -->
    <!-- EMPTY STATE: NO ACTIVE CYCLE & NO HISTORY                           -->
    <!-- =================================================================== -->
    <div class="atl-card">
        <div class="atl-nocycle">
            <i class="far fa-calendar-times" aria-hidden="true"></i>
            <h4>Belum ada siklus penilaian aktif</h4>
            <p class="mb-0">Tugas evaluasi akan muncul di sini setelah HR membuka siklus penilaian.</p>
        </div>
    </div>
    <?php else: ?>

    <?php if ($hasActiveCycle): ?>
    <!-- =================================================================== -->
    <!-- 1. SIKLUS AKTIF (HERO)                                              -->
    <!-- =================================================================== -->
    <section class="atl-card atl-hero" aria-label="Siklus aktif">
        <div>
            <p class="atl-eyebrow">Siklus penilaian aktif</p>
            <h1 class="atl-hero-title"><?= esc($cycTitle ?: 'Performance Review ' . date('Y')) ?></h1>
            <div class="atl-chips">
                <!-- TODO : Need to clean this up -->
                <!-- <span class="atl-chip"><i class="fas fa-hashtag" aria-hidden="true"></i>Kode <strong><?= esc($cycCode) ?></strong></span> -->
                <?php if ($periodStr !== ''): ?>
                <span class="atl-chip"><i class="far fa-calendar-alt" aria-hidden="true"></i>Periode <strong><?= esc($periodStr) ?></strong></span>
                <?php endif; ?>
            </div>
        </div>
        <div class="atl-hero-side">
            <div id="hero_deadline_box" class="atl-deadline atl-deadline--<?= $dlState ?>">
                <small id="hero_deadline_label"><?= esc($heroLabel) ?></small>
                <strong id="hero_deadline_date"><?= esc($deadlineStr) ?></strong>
                <span id="hero_deadline_desc">
                    <i class="<?= esc($dlIcon) ?> mr-1" aria-hidden="true"></i><?= esc($dlText) ?>
                </span>
            </div>
            <div class="d-flex align-items-start">
                <!-- <span class="atl-pill atl-pill--ok">
                    <i class="fas fa-play-circle" aria-hidden="true"></i><?= esc($cycStatus === 'OPEN' ? 'IN PROGRESS' : $cycStatus) ?>
                </span> -->
            </div>
        </div>
    </section>

    <!-- =================================================================== -->
    <!-- 2. TAHAPAN WORKFLOW (STEPPER)                                       -->
    <!-- =================================================================== -->
    <nav class="atl-card" aria-label="Tahapan alur penilaian kinerja">
        <ol class="atl-stepper">
            <?php foreach ($stages as $n => $st):
                $isDone    = $n < $currentStage;
                $isCurrent = $n === $currentStage;
                $statusCls = $isDone ? 'is-done' : ($isCurrent ? 'is-current' : 'is-upcoming');
                
                // Connector logic leading into this node (from node n-1)
                $connectorCls = '';
                if ($n > 1) {
                    if ($n <= $currentStage) {
                        $connectorCls = 'is-done';
                    } elseif ($n === $currentStage + 1) {
                        $connectorCls = 'is-active-leading';
                    }
                }
            ?>
            <li class="atl-step <?= $statusCls ?>" <?= $isCurrent ? 'aria-current="step"' : '' ?>>
                <?php if ($n > 1): ?>
                    <span class="atl-step-connector <?= $connectorCls ?>" aria-hidden="true"></span>
                <?php endif; ?>

                <div class="atl-dot">
                    <?php if ($isDone): ?>
                        <i class="fas fa-check" aria-hidden="true"></i>
                    <?php else: ?>
                        <?= $n ?>
                    <?php endif; ?>
                </div>

                <div class="atl-step-content">
                    <p class="atl-step-name"><?= esc($st['name']) ?></p>
                    <p class="atl-step-sub"><?= esc($st['sub']) ?></p>
                    
                    <?php if (!empty($st['date_fmt']) && $st['date_fmt'] !== '-'): ?>
                        <?php if ($isDone): ?>
                            <span class="atl-step-date atl-step-date--done" title="Selesai pada <?= esc($st['date_fmt']) ?>">
                                <i class="fas fa-check-circle" aria-hidden="true"></i>
                                <span><?= esc($st['date_fmt']) ?></span>
                            </span>
                        <?php elseif ($isCurrent): ?>
                            <span class="atl-step-date atl-step-date--active" title="Tenggat waktu: <?= esc($st['date_fmt']) ?>">
                                <i class="fas fa-hourglass-half" aria-hidden="true"></i>
                                <span><?= esc($st['date_fmt']) ?></span>
                            </span>
                        <?php else: ?>
                            <span class="atl-step-date" title="Tenggat waktu: <?= esc($st['date_fmt']) ?>">
                                <i class="far fa-calendar-alt" aria-hidden="true"></i>
                                <span><?= esc($st['date_fmt']) ?></span>
                            </span>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </li>
            <?php endforeach; ?>
        </ol>
    </nav>
    <?php endif; ?>

    <!-- =================================================================== -->
    <!-- 3. DAFTAR TUGAS EVALUASI KARYAWAN                                   -->
    <!-- =================================================================== -->
    <section class="atl-card" aria-label="Daftar tugas evaluasi karyawan">

        <!-- Role Tabs Navigation -->
        <ul class="atl-tabs" id="appraisal_role_tabs" role="tablist" aria-label="Peran penilaian">
            <?php if (!empty($can_all)): ?>
            <li role="presentation">
                <button type="button" class="atl-tab" id="tab_all" role="tab" aria-selected="<?= ($default_tab ?? 'EVALUATOR') === 'ALL' ? 'true' : 'false' ?>" tabindex="<?= ($default_tab ?? 'EVALUATOR') === 'ALL' ? '0' : '-1' ?>" data-role="ALL">
                    <i class="fas fa-layer-group" aria-hidden="true"></i> Penilaian Berjalan
                    <span class="atl-count ml-1"><?= (int) ($count_all ?? 0) ?></span>
                </button>
            </li>
            <?php endif; ?>
            <?php if (!empty($can_evaluator)): ?>
            <li role="presentation">
                <button type="button" class="atl-tab" id="tab_evaluator" role="tab" aria-selected="<?= ($default_tab ?? 'EVALUATOR') === 'EVALUATOR' ? 'true' : 'false' ?>" tabindex="<?= ($default_tab ?? 'EVALUATOR') === 'EVALUATOR' ? '0' : '-1' ?>" data-role="EVALUATOR">
                    <i class="fas fa-edit" aria-hidden="true"></i> Sebagai Penilai
                    <span class="atl-count ml-1"><?= (int) ($count_evaluator ?? 0) ?></span>
                </button>
            </li>
            <?php endif; ?>
            <?php if (!empty($can_reviewer)): ?>
            <li role="presentation">
                <button type="button" class="atl-tab" id="tab_reviewer" role="tab" aria-selected="<?= ($default_tab ?? 'EVALUATOR') === 'REVIEWER' ? 'true' : 'false' ?>" tabindex="<?= ($default_tab ?? 'EVALUATOR') === 'REVIEWER' ? '0' : '-1' ?>" data-role="REVIEWER">
                    <i class="fas fa-user-tie" aria-hidden="true"></i> Sebagai Peninjau
                    <span class="atl-count ml-1"><?= (int) ($count_reviewer ?? 0) ?></span>
                </button>
            </li>
            <?php endif; ?>
            <?php if (!empty($can_employee)): ?>
            <li role="presentation">
                <button type="button" class="atl-tab" id="tab_employee" role="tab" aria-selected="<?= ($default_tab ?? 'EVALUATOR') === 'EMPLOYEE' ? 'true' : 'false' ?>" tabindex="<?= ($default_tab ?? 'EVALUATOR') === 'EMPLOYEE' ? '0' : '-1' ?>" data-role="EMPLOYEE">
                    <i class="fas fa-user-check" aria-hidden="true"></i> <?= !empty($has_delegated_emp) ? 'Penilaian Saya &amp; Delegasi Duta' : 'Penilaian Saya' ?>
                    <span class="atl-count ml-1"><?= (int) ($count_employee ?? 0) ?></span>
                </button>
            </li>
            <?php endif; ?>
            <?php if (!empty($can_history)): ?>
            <li role="presentation">
                <button type="button" class="atl-tab" id="tab_history" role="tab" aria-selected="<?= ($default_tab ?? 'EVALUATOR') === 'HISTORY' ? 'true' : 'false' ?>" tabindex="<?= ($default_tab ?? 'EVALUATOR') === 'HISTORY' ? '0' : '-1' ?>" data-role="HISTORY">
                    <i class="fas fa-history" aria-hidden="true"></i> Riwayat Penilaian
                    <span class="atl-count ml-1"><?= (int) ($count_history ?? 0) ?></span>
                </button>
            </li>
            <?php endif; ?>
        </ul>

        <!-- Informational banner when employee is in Stages 1-3 (Reading phase not reached) -->
        <div id="notice_reading_not_started" class="atl-notice-box <?= (($default_tab ?? 'EVALUATOR') === 'EMPLOYEE' && ($currentStage < 4)) ? 'is-visible' : '' ?>">
            <div class="d-flex align-items-center">
                <i class="fas fa-info-circle fa-2x text-info mr-3"></i>
                <div>
                    <h6 class="font-weight-bold mb-1 text-dark">Tahap Pembacaan Karyawan Belum Dimulai</h6>
                    <p class="mb-0 text-muted small">
                        Siklus penilaian saat ini berada pada tahap pengisian / review atasan. Formulir evaluasi kinerja Anda akan dapat diakses secara otomatis saat tahap pembacaan karyawan dimulai (Jadwal: <strong><?= esc($cycDlRead ? date('d M Y', strtotime($cycDlRead)) : '-') ?></strong>).
                    </p>
                </div>
            </div>
        </div>

        <!-- Main Datatables Overview Section -->
        <table class="table table-striped table-hover tb_display" style="width: 100%;">
            <thead>
                <tr>
                    <th>ID</th>
                    <th class="text-center" style="width: 40px;">No</th>
                    <th>Karyawan</th>
                    <th>Jabatan</th>
                    <th>Level</th>
                    <th>Cabang</th>
                    <th>Divisi</th>
                    <th class="text-center">Siklus Penilaian</th>
                    <th class="text-center">Nilai</th>
                    <th class="text-center" style="width: 150px;">Tahapan</th>
                    <th class="text-center" style="width: 90px;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <!-- Populated via Server-Side DataTables -->
            </tbody>
        </table>
    </section>

    <?php endif; ?>

</div>

<!-- =================================================================== -->
<!-- AUDIT LOG MODAL                                                     -->
<!-- =================================================================== -->
<div class="modal fade" id="modal_audit_log" modal-type="not-main" tabindex="-1" role="dialog" aria-labelledby="modal_audit_title" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title font-weight-bold" id="modal_audit_title">
                    <i class="fas fa-history mr-2 text-primary" aria-hidden="true"></i>Riwayat Alur Penilaian (Audit Trail)
                </h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Tutup">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body" style="max-height: 70vh; overflow-y: auto;">
                <div id="audit_timeline_container" aria-live="polite">
                    <div class="text-center py-4 text-muted">
                        <i class="fas fa-spinner fa-spin fa-2x" aria-hidden="true"></i>
                        <p class="mt-2 mb-0 small">Memuat riwayat log...</p>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<?= $this->include('Views/masterdata/appraisal-reusable/modal_attachment') ?>

<script src="<?= base_url('custom/js/appraisal-attachment-modal.js') ?>"></script>
<script src="<?= base_url('custom/js/appraisal-filling.js') ?>"></script>
<script>
(function () {
    function initTaskList() {
        if (typeof window.jQuery === 'undefined') {
            setTimeout(initTaskList, 30);
            return;
        }
        var $ = window.jQuery;
        var activeRole = $('#filter_role_tab').val() || 'EVALUATOR';
        var currentStage = <?= (int) $currentStage ?>;
        var allStatusOptions = <?= json_encode(\App\Models\M_Appraisal::getStatusLabels(), JSON_UNESCAPED_UNICODE) ?>;
        var isAdminUser = <?= !empty($is_admin) ? 'true' : 'false' ?>;
        var hasEvalTab  = <?= !empty($can_evaluator) ? 'true' : 'false' ?>;
        var hasRevTab   = <?= !empty($can_reviewer) ? 'true' : 'false' ?>;
        var auditTrigger = null;

        function syncStatusFilterForTab(roleTab) {
            var $col = $('#filter_status_col');
            var $sel = $('#filter_status');
            if (!$col.length || !$sel.length) return;

            var allowed = null;
            if (roleTab === 'ALL') {
                allowed = ['PENILAIAN', 'SUBMIT_PENILAIAN', 'REVIEW', 'SUBMIT_REVIEW'];
            } else if (roleTab === 'HISTORY' && !isAdminUser) {
                if (hasEvalTab) {
                    allowed = ['SUBMIT_PENILAIAN', 'REVIEW', 'SUBMIT_REVIEW', 'FINAL'];
                } else if (hasRevTab) {
                    allowed = ['SUBMIT_REVIEW', 'FINAL'];
                }
            }

            if (!allowed) {
                $sel.val('').trigger('change.select2');
                $col.addClass('d-none');
                return;
            }

            var currentVal = $sel.val();
            $sel.empty().append('<option value="">Semua Status</option>');
            allowed.forEach(function (code) {
                if (allStatusOptions[code]) {
                    $sel.append($('<option>', { value: code, text: allStatusOptions[code] }));
                }
            });
            $sel.val(allowed.indexOf(currentVal) !== -1 ? currentVal : '').trigger('change.select2');
            $col.removeClass('d-none');
        }

        if (window.AppraisalForm) {
            window.AppraisalForm.bindHostActions({
                formSelector: '#card_form_container #form_appraisal_evaluation',
                isStandalone: false,
                saveUrl: '<?= site_url("sas/penilaian/create") ?>',
                redirectUrl: '<?= site_url("sas/penilaian") ?>',
                onClose: function () {
                    setTimeout(function () {
                        $('#card_form_container').empty();
                    }, 0);
                }
            });
        }

        function esc(v) {
            return String(v === null || v === undefined ? '' : v)
                .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;').replace(/'/g, '&#39;');
        }

        // Show redirected guard errors via standard SweetAlert2 Toast popup
        <?php if ($toastErr = session()->getFlashdata('appraisal_toast_error')) : ?>
        setTimeout(function () {
            if (typeof Toast !== 'undefined' && Toast && typeof Toast.fire === 'function') {
                Toast.fire({
                    type: 'error',
                    title: <?= json_encode($toastErr, JSON_UNESCAPED_UNICODE) ?>
                });
            } else if (typeof Swal !== 'undefined') {
                Swal.fire({
                    type: 'error',
                    title: <?= json_encode($toastErr, JSON_UNESCAPED_UNICODE) ?>,
                    toast: true,
                    position: 'top',
                    showConfirmButton: false,
                    timer: 4000
                });
            }
        }, 150);
        <?php endif; ?>

        // Standard Action T Dynamic Form Population (matching v_appraisal_template.php:414-426)
        $(document).ajaxSuccess(function (event, xhr, settings) {
            if (settings.url && settings.url.indexOf('penilaian/show/') !== -1) {
                try {
                    var res = xhr.responseJSON || JSON.parse(xhr.responseText);
                    var r = Array.isArray(res) ? res[0] : res;
                    if (r && r.success && r.message && r.message.html) {
                        $('#card_form_container').html(r.message.html);
                        var evalForm = document.querySelector('#card_form_container [data-appraisal-form]');
                        if (evalForm && window.AppraisalForm) {
                            window.AppraisalForm.mount(evalForm);
                        }
                        var formMode = evalForm ? (evalForm.getAttribute('data-mode') || '').toLowerCase() : '';
                        var isViewOnly = (formMode === 'view');
                        $('.save_form')
                            .toggleClass('d-none', isViewOnly)
                            .prop('disabled', isViewOnly);
                    } else if (r && !r.success) {
                        // Return to table view if show() rejected access (Process.js already fires Toast error)
                        $('#card_form_container').empty().hide();
                        $('.card-main').show();
                        $('.card-button').hide();
                        $('.card-header button, .card-header a').show();
                        if ($('.filter_page').length && !$('.filter_page').hasClass('d-none')) {
                            $('.filter_page').show();
                        }
                    }
                } catch (e) {}
            }
        });

        // Role Tab Switch (ARIA tabs update filter and query showAll via .btn_requery)
        function selectTab($tab) {
            $('#appraisal_role_tabs .atl-tab').attr({ 'aria-selected': 'false', tabindex: '-1' });
            $tab.attr({ 'aria-selected': 'true', tabindex: '0' });
            activeRole = $tab.data('role') || 'EVALUATOR';
            $('#filter_role_tab').val(activeRole);
            syncStatusFilterForTab(activeRole);
            if (activeRole === 'EMPLOYEE' && currentStage < 4) {
                $('#notice_reading_not_started').addClass('is-visible');
            } else {
                $('#notice_reading_not_started').removeClass('is-visible');
            }
            if ($('.btn_requery').length) {
                $('.btn_requery').trigger('click');
            } else if (typeof reloadTable === 'function') {
                reloadTable();
            }
        }

        syncStatusFilterForTab(activeRole);

        if (activeRole === 'EMPLOYEE' && currentStage < 4) {
            $('#notice_reading_not_started').addClass('is-visible');
        } else {
            $('#notice_reading_not_started').removeClass('is-visible');
        }

        $('#appraisal_role_tabs').on('click', '.atl-tab', function () { selectTab($(this)); });

        // Highlight draft rows on every DataTable redraw
        $('.tb_display').on('draw.dt', function () {
            $(this).find('tbody tr').each(function () {
                var $tr = $(this);
                $tr.toggleClass('atl-row-draft', $tr.find('[data-draft="1"]').length > 0);
            });
        });
        $('#appraisal_role_tabs').on('keydown', '.atl-tab', function (e) {
            var $tabs = $('#appraisal_role_tabs .atl-tab'), i = $tabs.index(this);
            if (e.key === 'ArrowRight') { e.preventDefault(); selectTab($tabs.eq((i + 1) % $tabs.length)); }
            if (e.key === 'ArrowLeft')  { e.preventDefault(); selectTab($tabs.eq((i - 1 + $tabs.length) % $tabs.length)); }
        });

        // View Audit Logs Modal Handler
        window.showAuditLogModal = function (appraisalId) {
            if (!appraisalId) return;

            auditTrigger = document.activeElement;
            $('#modal_audit_log').modal('show');
            $('#audit_timeline_container').html(`
                <div class="text-center py-4 text-muted">
                    <i class="fas fa-spinner fa-spin fa-2x" aria-hidden="true"></i>
                    <p class="mt-2 mb-0 small">Memuat riwayat log...</p>
                </div>
            `);

            $.ajax({
                url: '<?= base_url('sas/penilaian/auditLogs') ?>/' + appraisalId,
                type: 'GET',
                dataType: 'JSON',
                success: function (res) {
                    var logs = [];
                    if (res && res[0] && res[0].data) {
                        logs = res[0].data;
                    } else if (res && res.data) {
                        logs = res.data;
                    }

                    if (!logs || logs.length === 0) {
                        $('#audit_timeline_container').html(`
                            <div class="atl-empty">
                                <i class="fas fa-info-circle" aria-hidden="true"></i>
                                <p class="mb-0 small">Belum ada riwayat aktivitas untuk form penilaian ini.</p>
                            </div>
                        `);
                        return;
                    }

                    var html = '<ol class="atl-tl">';
                    $.each(logs, function (i, log) {
                        var actionTitle = log.action || '-';
                        var timeStr = log.created_at ? log.created_at : '-';
                        var actor = log.actor_name ? (log.actor_name + (log.actor_username ? ' (' + log.actor_username + ')' : '')) : ('User ID: ' + (log.actor_id || '-'));
                        var notes = log.notes || '-';

                        var pillTone = 'primary';
                        if (actionTitle === 'HR_INTERVENTION') pillTone = 'warning';
                        else if (actionTitle === 'SUBMIT_EVALUATOR' || actionTitle === 'REVIEW') pillTone = 'info';
                        else if (actionTitle === 'ACKNOWLEDGE_EMPLOYEE' || actionTitle === 'ACKNOWLEDGE_DUTA') pillTone = 'ok';

                        var detailsHtml = '';
                        if (log.from_status || log.to_status) {
                            detailsHtml += `
                                <div class="atl-tl-line"><strong>Transisi Status:</strong>
                                    <span class="atl-pill atl-pill--muted">${esc(log.from_status || '-')}</span>
                                    <i class="fas fa-long-arrow-alt-right mx-1" aria-hidden="true"></i>
                                    <span class="atl-pill atl-pill--info">${esc(log.to_status || '-')}</span>
                                </div>
                            `;
                        }

                        html += `
                            <li class="atl-tl-item">
                                <div class="atl-tl-head">
                                    <span class="atl-pill atl-pill--${pillTone} text-uppercase">${esc(actionTitle)}</span>
                                    <span class="atl-tl-time"><i class="far fa-clock mr-1" aria-hidden="true"></i>${esc(timeStr)}</span>
                                </div>
                                <div class="atl-tl-line"><strong>Aktor:</strong> ${esc(actor)}</div>
                                ${detailsHtml}
                                <div class="atl-tl-note">${esc(notes)}</div>
                            </li>
                        `;
                    });
                    html += '</ol>';

                    $('#audit_timeline_container').html(html);
                },
                error: function () {
                    $('#audit_timeline_container').html(`
                        <div class="atl-error">
                            <i class="fas fa-exclamation-triangle" aria-hidden="true"></i>
                            <p class="mb-0 small">Gagal memuat log riwayat aktivitas.</p>
                        </div>
                    `);
                }
            });
        };

        // Return focus to the trigger when the modal closes
        $('#modal_audit_log').on('hidden.bs.modal', function () {
            if (auditTrigger && document.body.contains(auditTrigger)) { $(auditTrigger).trigger('focus'); }
            auditTrigger = null;
        });
    }

    initTaskList();
})();
</script>
<?= $this->endSection() ?>
