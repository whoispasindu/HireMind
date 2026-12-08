<?php
/**
 * HireMind — manager/reports.php   (?tab=projects|freelancers|clients|services|payments, ?from=, ?to=, ?print=1)
 * Purpose : Platform reports (MG-2, MG-3, DB-15) in five tabs with a date filter. The print view
 *           (?print=1) shows all five sections on one clean page for printing or saving as PDF.
 *           The date range applies to projects (posted date) and payments; freelancer, client and
 *           category summaries are all-time figures from the views.
 * DB      : sp_revenue_report, vw_freelancer_summary, vw_client_summary, vw_category_report, projects,
 *           payments, ai_services.
 * Owner   : Area D. AI note: generated with Claude Code (Opus 5.5); reviewed by the team.
 */
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';
require APP_ROOT . '/includes/data/reports.php';
require APP_ROOT . '/includes/data/catalog.php';

require_role('MANAGER');
$db = db();
$tabs = ['projects' => 'Projects', 'freelancers' => 'Freelancers', 'clients' => 'Clients', 'services' => 'Services & categories', 'payments' => 'Payments'];
$tab = array_key_exists(get_str('tab'), $tabs) ? get_str('tab') : 'projects';
$print = get_str('print') === '1';

// Date range: valid YYYY-MM-DD values only; default = last 12 months.
$isDate = fn(string $d) => (bool) preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) && strtotime($d) !== false;
$to   = $isDate(get_str('to')) ? get_str('to') : date('Y-m-d');
$from = $isDate(get_str('from')) ? get_str('from') : date('Y-m-d', strtotime($to . ' -12 months'));
try {
    $revenue = fetch_revenue_report($db, $from, $to);
} catch (PDOException $e) {
    flash('error', db_error_message($e));   // "The start date must be before the end date."
    redirect('manager/reports.php?tab=' . $tab);
}
$projects    = fetch_projects_report($db, $from, $to);
$payments    = fetch_payments_in_period($db, $from, $to);
$freelancers = fetch_freelancer_report($db);
$clients     = fetch_client_report($db);
$categories  = fetch_category_report($db);
$services    = fetch_services($db);

$period = [
    'payments' => array_sum(array_column($revenue, 'payment_count')),
    'gross'    => array_sum(array_map('floatval', array_column($revenue, 'gross_volume'))),
    'fees'     => array_sum(array_map('floatval', array_column($revenue, 'platform_revenue'))),
    'earnings' => array_sum(array_map('floatval', array_column($revenue, 'freelancer_earnings'))),
];
$projectStatus = array_count_values(array_column($projects, 'status'));
$range = date_fmt($from) . ' – ' . date_fmt($to);
$query = fn(array $extra) => url('manager/reports.php?' . http_build_query($extra + ['tab' => $tab, 'from' => $from, 'to' => $to]));

// ---------------------------------------------------------------- one function per report section
function section_projects(array $projects, array $projectStatus): void { ?>
  <section class="<?= CARD ?>">
    <div class="flex flex-wrap items-center justify-between gap-2 px-6 py-4"><h2 class="<?= H2 ?>">Projects posted in the period (<?= count($projects) ?>)</h2>
      <p class="text-[13px] text-body"><?php foreach (['OPEN', 'IN_PROGRESS', 'COMPLETED', 'CANCELLED'] as $s): ?><?= e(label($s)) ?> <span class="font-semibold text-ink"><?= (int) ($projectStatus[$s] ?? 0) ?></span> &nbsp;<?php endforeach; ?></p></div>
    <?php if ($projects === []): ?><div class="px-4 pb-4"><?= empty_state('folder', 'No projects in this period', 'Choose a wider date range.') ?></div><?php else: ?>
    <div class="<?= TABLE_WRAP ?>"><table class="<?= TABLE ?> min-w-[860px]">
      <thead><tr class="<?= THEAD_ROW ?>"><th class="<?= TH_FIRST ?>">Project</th><th class="<?= TH ?>">Client</th><th class="<?= TH ?>">Category</th><th class="<?= TH ?>">Status</th><th class="<?= TH ?> text-right">Proposals</th><th class="<?= TH ?>">Freelancer</th><th class="<?= TH_FIRST ?> text-right">Budget</th></tr></thead>
      <tbody>
      <?php foreach ($projects as $p): ?>
        <tr class="<?= TR ?>"><td class="<?= TD_FIRST ?>"><span class="font-semibold"><?= e($p['title']) ?></span><div class="text-xs text-muted">posted <?= e(date_fmt($p['posted_at'])) ?></div></td>
          <td class="<?= TD ?>"><?= e($p['client_name']) ?></td><td class="<?= TD ?> text-body"><?= e($p['category_name']) ?></td><td class="<?= TD ?>"><?= badge($p['status']) ?></td>
          <td class="<?= TD ?> text-right tabular-nums"><?= (int) $p['proposals'] ?></td><td class="<?= TD ?>"><?= $p['freelancer_name'] ? e($p['freelancer_name']) : '—' ?></td>
          <td class="<?= TD_FIRST ?> text-right font-semibold tabular-nums"><?= e(money0($p['budget'])) ?></td></tr>
      <?php endforeach; ?>
      </tbody></table></div>
    <?php endif; ?>
  </section>
<?php }

function section_freelancers(array $rows): void { ?>
  <section class="<?= CARD ?>">
    <div class="px-6 py-4"><h2 class="<?= H2 ?>">Freelancers (all time)</h2><p class="text-[13px] text-body">From vw_freelancer_summary; rating from fn_freelancer_rating.</p></div>
    <div class="<?= TABLE_WRAP ?>"><table class="<?= TABLE ?> min-w-[860px]">
      <thead><tr class="<?= THEAD_ROW ?>"><th class="<?= TH_FIRST ?>">Freelancer</th><th class="<?= TH ?>">Status</th><th class="<?= TH ?> text-right">Skills</th><th class="<?= TH ?> text-right">Services</th><th class="<?= TH ?> text-right">Active</th><th class="<?= TH ?> text-right">Completed</th><th class="<?= TH ?> text-right">Earned (net)</th><th class="<?= TH_FIRST ?> text-right">Rating</th></tr></thead>
      <tbody class="tabular-nums">
      <?php foreach ($rows as $f): ?>
        <tr class="<?= TR ?>"><td class="<?= TD_FIRST ?>"><span class="font-semibold"><?= e($f['full_name']) ?></span><div class="text-xs text-muted"><?= e($f['headline']) ?></div></td>
          <td class="<?= TD ?>"><?= account_badge($f['account_status']) ?></td><td class="<?= TD ?> text-right"><?= (int) $f['skills_count'] ?></td><td class="<?= TD ?> text-right"><?= (int) $f['services_count'] ?></td>
          <td class="<?= TD ?> text-right"><?= (int) $f['active_jobs'] ?></td><td class="<?= TD ?> text-right"><?= (int) $f['completed_jobs'] ?></td>
          <td class="<?= TD ?> text-right font-semibold"><?= e(money($f['total_earned'])) ?></td><td class="<?= TD_FIRST ?> text-right"><?= $f['rating'] !== null ? e($f['rating']) . ' (' . (int) $f['reviews_count'] . ')' : '—' ?></td></tr>
      <?php endforeach; ?>
      </tbody></table></div>
  </section>
<?php }

function section_clients(array $rows): void { ?>
  <section class="<?= CARD ?>">
    <div class="px-6 py-4"><h2 class="<?= H2 ?>">Clients (all time)</h2><p class="text-[13px] text-body">From vw_client_summary.</p></div>
    <div class="<?= TABLE_WRAP ?>"><table class="<?= TABLE ?> min-w-[860px]">
      <thead><tr class="<?= THEAD_ROW ?>"><th class="<?= TH_FIRST ?>">Client</th><th class="<?= TH ?>">Type</th><th class="<?= TH ?> text-right">Projects</th><th class="<?= TH ?> text-right">Open</th><th class="<?= TH ?> text-right">In progress</th><th class="<?= TH ?> text-right">Completed</th><th class="<?= TH ?> text-right">Spent</th><th class="<?= TH_FIRST ?> text-right">Rating</th></tr></thead>
      <tbody class="tabular-nums">
      <?php foreach ($rows as $c): ?>
        <tr class="<?= TR ?>"><td class="<?= TD_FIRST ?>"><span class="font-semibold"><?= e($c['display_name']) ?></span><?php if ($c['organization_name']): ?><div class="text-xs text-muted"><?= e($c['full_name']) ?></div><?php endif; ?></td>
          <td class="<?= TD ?>"><?= e(label($c['client_type'])) ?></td><td class="<?= TD ?> text-right"><?= (int) $c['projects_total'] ?></td><td class="<?= TD ?> text-right"><?= (int) $c['projects_open'] ?></td>
          <td class="<?= TD ?> text-right"><?= (int) $c['projects_in_progress'] ?></td><td class="<?= TD ?> text-right"><?= (int) $c['projects_completed'] ?></td>
          <td class="<?= TD ?> text-right font-semibold"><?= e(money($c['total_spent'])) ?></td><td class="<?= TD_FIRST ?> text-right"><?= $c['rating_received'] !== null ? e($c['rating_received']) : '—' ?></td></tr>
      <?php endforeach; ?>
      </tbody></table></div>
  </section>
<?php }

function section_services(array $categories, array $services): void { ?>
  <section class="<?= CARD ?>">
    <div class="px-6 py-4"><h2 class="<?= H2 ?>">AI categories (all time)</h2><p class="text-[13px] text-body">From vw_category_report.</p></div>
    <div class="<?= TABLE_WRAP ?>"><table class="<?= TABLE ?> min-w-[860px]">
      <thead><tr class="<?= THEAD_ROW ?>"><th class="<?= TH_FIRST ?>">Category</th><th class="<?= TH ?> text-right">Services</th><th class="<?= TH ?> text-right">Skills</th><th class="<?= TH ?> text-right">Freelancers</th><th class="<?= TH ?> text-right">Projects</th><th class="<?= TH ?> text-right">Completed</th><th class="<?= TH ?> text-right">Project value</th><th class="<?= TH_FIRST ?> text-right">Platform revenue</th></tr></thead>
      <tbody class="tabular-nums">
      <?php foreach ($categories as $c): ?>
        <tr class="<?= TR ?>"><td class="<?= TD_FIRST ?> font-semibold"><?= e($c['category_name']) ?></td><td class="<?= TD ?> text-right"><?= (int) $c['services_count'] ?></td><td class="<?= TD ?> text-right"><?= (int) $c['skills_count'] ?></td>
          <td class="<?= TD ?> text-right"><?= (int) $c['freelancers_count'] ?></td><td class="<?= TD ?> text-right"><?= (int) $c['projects_count'] ?></td><td class="<?= TD ?> text-right"><?= (int) $c['projects_completed'] ?></td>
          <td class="<?= TD ?> text-right"><?= e(money0($c['project_value'])) ?></td><td class="<?= TD_FIRST ?> text-right font-semibold"><?= e(money($c['platform_revenue'])) ?></td></tr>
      <?php endforeach; ?>
      </tbody></table></div>
  </section>
  <section class="<?= CARD ?>">
    <div class="px-6 py-4"><h2 class="<?= H2 ?>">AI services</h2></div>
    <div class="<?= TABLE_WRAP ?>"><table class="<?= TABLE ?>">
      <thead><tr class="<?= THEAD_ROW ?>"><th class="<?= TH_FIRST ?>">Service</th><th class="<?= TH ?>">Category</th><th class="<?= TH ?>">Status</th><th class="<?= TH ?> text-right">Offered by</th><th class="<?= TH_FIRST ?> text-right">Projects</th></tr></thead>
      <tbody class="tabular-nums">
      <?php foreach ($services as $s): ?>
        <tr class="<?= TR ?>"><td class="<?= TD_FIRST ?> font-semibold"><?= e($s['service_name']) ?></td><td class="<?= TD ?> text-body"><?= e($s['category_name']) ?></td>
          <td class="<?= TD ?>"><?= (int) $s['is_active'] === 1 ? badge('COMPLETED', 'Active') : badge('CANCELLED', 'Hidden') ?></td>
          <td class="<?= TD ?> text-right"><?= (int) $s['freelancer_count'] ?></td><td class="<?= TD_FIRST ?> text-right"><?= (int) $s['project_count'] ?></td></tr>
      <?php endforeach; ?>
      </tbody></table></div>
  </section>
<?php }

function section_payments(array $revenue, array $payments): void { ?>
  <section class="<?= CARD ?>">
    <div class="px-6 py-4"><h2 class="<?= H2 ?>">Revenue by month</h2><p class="text-[13px] text-body">From sp_revenue_report · completed payments only.</p></div>
    <?php if ($revenue === []): ?><div class="px-4 pb-4"><?= empty_state('wallet', 'No payments in this period', 'Choose a wider date range.') ?></div><?php else: ?>
    <div class="<?= TABLE_WRAP ?>"><table class="<?= TABLE ?>">
      <thead><tr class="<?= THEAD_ROW ?>"><th class="<?= TH_FIRST ?>">Month</th><th class="<?= TH ?> text-right">Payments</th><th class="<?= TH ?> text-right">Gross volume</th><th class="<?= TH ?> text-right">Platform revenue</th><th class="<?= TH_FIRST ?> text-right">Freelancer earnings</th></tr></thead>
      <tbody class="tabular-nums">
      <?php foreach ($revenue as $r): ?>
        <tr class="<?= TR ?>"><td class="<?= TD_FIRST ?> font-semibold"><?= e(date('F Y', strtotime($r['month'] . '-01'))) ?></td><td class="<?= TD ?> text-right"><?= (int) $r['payment_count'] ?></td>
          <td class="<?= TD ?> text-right"><?= e(money($r['gross_volume'])) ?></td><td class="<?= TD ?> text-right font-semibold"><?= e(money($r['platform_revenue'])) ?></td><td class="<?= TD_FIRST ?> text-right"><?= e(money($r['freelancer_earnings'])) ?></td></tr>
      <?php endforeach; ?>
      </tbody></table></div>
    <?php endif; ?>
  </section>
  <?php if ($payments): ?>
  <section class="<?= CARD ?>">
    <div class="px-6 py-4"><h2 class="<?= H2 ?>">Payments in the period (<?= count($payments) ?>)</h2></div>
    <div class="<?= TABLE_WRAP ?>"><table class="<?= TABLE ?> min-w-[760px]">
      <thead><tr class="<?= THEAD_ROW ?>"><th class="<?= TH_FIRST ?>">Date</th><th class="<?= TH ?>">Project</th><th class="<?= TH ?>">Freelancer</th><th class="<?= TH ?>">Method</th><th class="<?= TH ?> text-right">Amount</th><th class="<?= TH_FIRST ?> text-right">Fee</th></tr></thead>
      <tbody class="tabular-nums">
      <?php foreach ($payments as $p): ?>
        <tr class="<?= TR ?>"><td class="<?= TD_FIRST ?> whitespace-nowrap"><?= e(date_fmt($p['paid_at'])) ?></td><td class="<?= TD ?>"><?= e($p['title']) ?></td><td class="<?= TD ?>"><?= e($p['freelancer_name']) ?></td>
          <td class="<?= TD ?>"><?= e(label($p['payment_method'])) ?></td><td class="<?= TD ?> text-right font-semibold"><?= e(money($p['amount'])) ?></td><td class="<?= TD_FIRST ?> text-right"><?= e(money($p['platform_fee'])) ?></td></tr>
      <?php endforeach; ?>
      </tbody></table></div>
  </section>
  <?php endif; ?>
<?php }

$kpis = stat_card('Projects posted', (string) count($projects), 'in the period', 'folder')
      . stat_card('Gross payment volume', money0($period['gross']), $period['payments'] . ' completed payments', 'wallet')
      . stat_card('Platform revenue', money($period['fees']), 'fees kept by HireMind', 'chart')
      . stat_card('Freelancer earnings', money0($period['earnings']), 'paid out after fees', 'users', 'bg-line');

$pageTitle = 'Reports';
$activeNav = 'reports';

if ($print): ?>
<!doctype html>
<html lang="en">
<head><?php require APP_ROOT . '/includes/head.php'; ?></head>
<body class="bg-card font-sans text-sm text-ink antialiased">
<main class="mx-auto flex max-w-6xl flex-col gap-6 px-6 py-8">
  <header class="flex flex-wrap items-start justify-between gap-4 border-b border-line pb-5">
    <div class="flex items-center gap-3"><?= logo_mark('size-10 bg-ink', '#5EEAD4') ?><div><h1 class="text-2xl font-extrabold">HireMind platform report</h1><p class="text-body"><?= e($range) ?> · generated <?= e(date('j M Y, H:i')) ?></p></div></div>
    <div class="flex gap-2" data-no-print>
      <button type="button" onclick="window.print()" class="<?= BTN_PRIMARY ?>">Print / save as PDF</button>
      <a href="<?= e($query([])) ?>" class="<?= BTN_SECONDARY ?>">Back to reports</a>
    </div>
  </header>
  <section class="grid grid-cols-4 gap-4"><?= $kpis ?></section>
  <?php section_projects($projects, $projectStatus); section_freelancers($freelancers); section_clients($clients); section_services($categories, $services); section_payments($revenue, $payments); ?>
</main>
</body>
</html>
<?php exit; endif;

require APP_ROOT . '/includes/layout_top.php';
?>
<header class="flex flex-wrap items-end justify-between gap-4">
  <div>
    <h1 class="<?= H1 ?>">Platform reports</h1>
    <p class="mt-1 text-body"><?= e($range) ?> · projects by posted date, payments by payment date (completed only)</p>
  </div>
  <form method="get" action="<?= e(url('manager/reports.php')) ?>" class="flex flex-wrap items-end gap-2.5">
    <input type="hidden" name="tab" value="<?= e($tab) ?>">
    <div><label for="from" class="mb-1 block text-xs font-semibold text-ink-3">From</label><input id="from" name="from" type="date" value="<?= e($from) ?>" class="<?= INPUT ?> w-auto"></div>
    <div><label for="to" class="mb-1 block text-xs font-semibold text-ink-3">To</label><input id="to" name="to" type="date" value="<?= e($to) ?>" class="<?= INPUT ?> w-auto"></div>
    <button type="submit" class="<?= BTN_PRIMARY ?>">Apply</button>
    <a href="<?= e($query(['print' => '1'])) ?>" class="<?= BTN_SECONDARY ?>"><svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 9V3h12v6M6 18H4v-7h16v7h-2M8 14h8v7H8z"/></svg>Print view</a>
  </form>
</header>

<section aria-label="Period totals" class="grid grid-cols-[repeat(auto-fit,minmax(180px,1fr))] gap-4"><?= $kpis ?></section>

<nav aria-label="Report sections" class="flex w-fit flex-wrap gap-1 rounded-full border border-line bg-card p-1">
  <?php foreach ($tabs as $key => $text): ?>
    <a href="<?= e(url('manager/reports.php?' . http_build_query(['tab' => $key, 'from' => $from, 'to' => $to]))) ?>"<?= $tab === $key ? ' aria-current="page"' : '' ?>
       class="inline-flex h-10 items-center rounded-full px-4 font-semibold <?= $tab === $key ? 'bg-ink text-white' : 'text-body hover:text-ink' ?>"><?= e($text) ?></a>
  <?php endforeach; ?>
</nav>

<?php
match ($tab) {
    'projects'    => section_projects($projects, $projectStatus),
    'freelancers' => section_freelancers($freelancers),
    'clients'     => section_clients($clients),
    'services'    => section_services($categories, $services),
    'payments'    => section_payments($revenue, $payments),
};
require APP_ROOT . '/includes/layout_bottom.php';
