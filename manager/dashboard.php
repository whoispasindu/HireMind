<?php
/**
 * HireMind — manager/dashboard.php
 * Purpose : Manager home (MG-1, MG-3): platform totals, three charts — monthly revenue for the last
 *           12 months, project status mix, projects per AI category — and two summary tables.
 * DB      : sp_revenue_report, vw_category_report, vw_freelancer_summary, projects, payments, users.
 * Design  : design/prototype/manager-reports.html (approved P2).
 * Owner   : Area D. AI note: generated with Claude Code (Opus 5.5); reviewed by the team.
 */
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';
require APP_ROOT . '/includes/data/reports.php';

require_role('MANAGER');
$db = db();
$to = date('Y-m-d');
$from = date('Y-m-d', strtotime('-12 months'));
$totals     = fetch_platform_totals($db);
$charts     = fetch_chart_data($db, $from, $to);
$top        = fetch_top_freelancers($db, 5);
$categories = fetch_category_report($db);
$yearRevenue = array_sum($charts['revenue']['fees']);

$pageTitle = 'Manager dashboard';
$activeNav = 'dashboard';
$useCharts = true;
$topAction = '<a href="' . e(url('manager/reports.php')) . '" class="ml-auto shrink-0 ' . BTN_PRIMARY . '">' . icon('chart', 'size-4') . 'Open reports</a>';
require APP_ROOT . '/includes/layout_top.php';
?>
<header>
  <h1 class="<?= H1 ?>">Platform activity</h1>
  <p class="mt-1 text-body">All-time totals · charts cover the last 12 months · completed payments only</p>
</header>

<section aria-label="Key figures" class="grid grid-cols-[repeat(auto-fit,minmax(180px,1fr))] gap-4">
  <?= stat_card('Gross payment volume', money0($totals['gross_volume']), $totals['payment_count'] . ' payments', 'wallet') ?>
  <div class="flex flex-col gap-2.5 rounded-[18px] bg-ink px-5 py-[18px] text-side-text">
    <span class="text-[13px] font-semibold">Platform revenue</span>
    <span class="font-display text-[28px] font-extrabold tabular-nums text-white"><?= e(money0($totals['platform_revenue'])) ?></span>
    <span class="text-xs text-brand-glow"><?= e(money0($yearRevenue)) ?> in the last 12 months</span>
  </div>
  <?= stat_card('Projects posted', (string) $totals['projects_total'], $totals['projects_completed'] . ' completed · ' . $totals['projects_open'] . ' open', 'folder') ?>
  <?= stat_card('Active freelancers', (string) $totals['active_freelancers'], 'of ' . $totals['all_freelancers'] . ' registered', 'users') ?>
</section>

<div class="grid gap-5 xl:grid-cols-[minmax(0,1.6fr)_minmax(0,1fr)]">
  <section class="<?= CARD ?> p-5">
    <h2 class="<?= H2 ?>">Monthly revenue</h2>
    <p class="text-[13px] text-body">Gross volume (bars) and platform revenue (line) — from sp_revenue_report</p>
    <div class="relative mt-3 h-72"><canvas id="revenueChart" role="img" aria-label="Monthly gross volume and platform revenue for the last 12 months"></canvas></div>
  </section>
  <section class="<?= CARD ?> p-5">
    <h2 class="<?= H2 ?>">Project status</h2>
    <p class="text-[13px] text-body">All <?= (int) $totals['projects_total'] ?> projects</p>
    <div class="relative mt-3 h-72"><canvas id="statusChart" role="img" aria-label="Projects by status: <?= e(implode(', ', array_map(fn($l, $v) => "$v $l", $charts['status']['labels'], $charts['status']['values']))) ?>"></canvas></div>
  </section>
</div>
<section class="<?= CARD ?> p-5">
  <h2 class="<?= H2 ?>">Projects by AI category</h2>
  <div class="relative mt-3 h-64"><canvas id="categoryChart" role="img" aria-label="Number of projects in each AI category"></canvas></div>
</section>

<div class="grid gap-5 xl:grid-cols-2">
  <section class="min-w-0 <?= CARD ?>">
    <div class="px-6 py-4"><h2 class="<?= H2 ?>">Top freelancers by earnings</h2></div>
    <div class="<?= TABLE_WRAP ?>">
      <table class="w-full min-w-[420px] border-collapse">
        <thead><tr class="<?= THEAD_ROW ?>"><th class="<?= TH_FIRST ?>">Freelancer</th><th class="<?= TH ?> text-right">Completed</th><th class="<?= TH ?> text-right">Earned (net)</th><th class="<?= TH_FIRST ?> text-right">Rating</th></tr></thead>
        <tbody class="tabular-nums">
        <?php foreach ($top as $f): ?>
          <tr class="<?= TR ?>"><td class="<?= TD_FIRST ?> font-semibold"><?= e($f['full_name']) ?></td><td class="<?= TD ?> text-right"><?= (int) $f['completed_jobs'] ?></td>
            <td class="<?= TD ?> text-right"><?= e(money($f['total_earned'])) ?></td><td class="<?= TD_FIRST ?> text-right"><?= $f['rating'] !== null ? e($f['rating']) : '—' ?></td></tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </section>
  <section class="min-w-0 <?= CARD ?>">
    <div class="px-6 py-4"><h2 class="<?= H2 ?>">AI categories</h2></div>
    <div class="<?= TABLE_WRAP ?>">
      <table class="w-full min-w-[420px] border-collapse">
        <thead><tr class="<?= THEAD_ROW ?>"><th class="<?= TH_FIRST ?>">Category</th><th class="<?= TH ?> text-right">Projects</th><th class="<?= TH ?> text-right">Freelancers</th><th class="<?= TH_FIRST ?> text-right">Platform revenue</th></tr></thead>
        <tbody class="tabular-nums">
        <?php foreach ($categories as $c): ?>
          <tr class="<?= TR ?>"><td class="<?= TD_FIRST ?> font-semibold"><?= e($c['category_name']) ?></td><td class="<?= TD ?> text-right"><?= (int) $c['projects_count'] ?></td>
            <td class="<?= TD ?> text-right"><?= (int) $c['freelancers_count'] ?></td><td class="<?= TD_FIRST ?> text-right"><?= e(money($c['platform_revenue'])) ?></td></tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </section>
</div>
<?= chart_json($charts) ?>
<?php require APP_ROOT . '/includes/layout_bottom.php'; ?>
