<?php
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';
require APP_ROOT . '/includes/data/reports.php';
require APP_ROOT . '/includes/data/projects.php';
require APP_ROOT . '/includes/data/proposals.php';
require APP_ROOT . '/includes/data/payments.php';

$user = require_role('FREELANCER');
$db = db();
$me = (int) $user['id'];

$summary     = fetch_freelancer_summary($db, $me);
$assignments = fetch_freelancer_open_assignments($db, $me);
$pending     = fetch_pending_proposal_totals($db, $me);
$payments    = fetch_freelancer_recent_payments($db, $me, 3);
$matches     = fetch_matching_open_projects($db, $me, 3);
$skillsByProject = fetch_skill_names_for_projects($db, array_column($matches, 'project_id'));
$latestReview = fetch_latest_review_about($db, 'FREELANCER', $me);
$openCount   = count_open_projects($db);

$submitted = count(array_filter($assignments, fn($a) => $a['status'] === 'SUBMITTED'));
$hour = (int) date('G');
$greeting = $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening');
$firstName = explode(' ', $user['name'])[0];
$rating = $summary['rating'] !== null ? (float) $summary['rating'] : null;

$news = [];
if ($submitted > 0) {
    $news[] = $submitted === 1 ? 'one delivery is waiting for client approval' : "$submitted deliveries are waiting for client approval";
}
if (count($matches) > 0) {
    $news[] = count($matches) . ' open ' . (count($matches) === 1 ? 'project matches' : 'projects match') . ' your skills';
}
$bannerText = $news ? ucfirst(implode(', and ', $news)) . '.' : 'Keep your skills up to date so we can match you with new projects.';

$pageTitle = 'Dashboard';
$activeNav = 'dashboard';
$topAction = '<a href="' . e(page_url('freelancer/projects.php')) . '" class="ml-auto shrink-0 ' . BTN_PRIMARY . '">Browse projects</a>';
require APP_ROOT . '/includes/layout_top.php';
?>
<section class="relative flex flex-wrap items-center justify-between gap-5 overflow-hidden rounded-3xl bg-brand-soft px-6 py-7 sm:px-8">
  <svg class="pointer-events-none absolute -right-10 -top-8" width="320" height="220" viewBox="0 0 320 220" aria-hidden="true"><circle cx="200" cy="90" r="110" fill="#99F6E4"/><circle cx="90" cy="170" r="60" fill="#E2E8F0"/></svg>
  <div class="relative max-w-xl">
    <p class="text-[13px] font-semibold text-brand-hover"><?= e(date('l, j F Y')) ?></p>
    <h1 class="mt-1.5 text-3xl font-extrabold"><?= e($greeting . ', ' . $firstName) ?></h1>
    <p class="mt-2 text-[15px] leading-relaxed text-brand-ink"><?= e($bannerText) ?></p>
  </div>
  <div class="relative flex flex-wrap gap-2.5">
    <a href="<?= e(page_url('freelancer/projects.php')) ?>" class="<?= BTN_DARK ?>">View matches</a>
    <a href="<?= e(url('freelancer/skills.php')) ?>" class="inline-flex h-11 items-center rounded-full bg-card px-5 font-semibold text-ink hover:bg-subtle">Update skills</a>
  </div>
</section>

<section aria-label="Key figures" class="grid grid-cols-[repeat(auto-fit,minmax(190px,1fr))] gap-4">
  <?= stat_card('Active jobs', (string) $summary['active_jobs'], $submitted ? "$submitted waiting for client approval" : 'in progress now', 'brief') ?>
  <?= stat_card('Completed jobs', (string) $summary['completed_jobs'], $summary['reviews_count'] . ' client reviews', 'check') ?>
  <?= stat_card('Total earned', money0($summary['total_earned']), 'after platform fees', 'wallet', 'bg-line') ?>
  <?= stat_card('Pending proposals', (string) $pending['n'], money0($pending['total']) . ' in bids', 'clock', 'bg-line') ?>
</section>

<div class="flex flex-wrap items-start gap-[22px]">
  <section class="min-w-0 flex-[999_1_520px] <?= CARD ?> py-1.5">
    <div class="flex items-center justify-between px-[22px] py-3.5">
      <h2 class="<?= H2 ?>">Active assignments</h2>
      <a href="<?= e(page_url('freelancer/assignments.php')) ?>" class="text-[13px] <?= LINK ?>">View all</a>
    </div>
    <?php if ($assignments === []): ?>
      <div class="px-3 pb-3"><?= empty_state('brief', 'No active work right now', 'When a client accepts one of your proposals, the assignment appears here.', 'Browse projects', page_url('freelancer/projects.php')) ?></div>
    <?php endif; ?>
    <?php foreach ($assignments as $a): ?>
    <div class="mx-3 mb-3 flex flex-col gap-3 rounded-2xl bg-subtle p-4">
      <div class="flex flex-wrap justify-between gap-2.5">
        <div class="min-w-0">
          <div class="text-[15px] font-semibold"><?= e($a['title']) ?></div>
          <div class="mt-0.5 text-xs text-muted"><?= e($a['client_name']) ?> · due <?= e(date_fmt($a['due_date'])) ?></div>
        </div>
        <div class="flex items-start gap-1.5"><?= badge($a['status']) ?><?= badge($a['payment_status']) ?></div>
      </div>
      <?= progress_bar((int) $a['progress_percent']) ?>
      <div class="flex justify-between text-xs text-body">
        <span>Paid <?= e(money0($a['amount_paid'])) ?> of <?= e(money0($a['agreed_amount'])) ?></span>
        <a href="<?= e(page_url('freelancer/assignments.php')) ?>" class="<?= LINK ?>"><?= $a['status'] === 'ACTIVE' ? 'Update progress' : 'Open assignment' ?></a>
      </div>
    </div>
    <?php endforeach; ?>
  </section>

  <section class="flex min-w-0 flex-[1_1_290px] flex-col gap-[18px]">
    <div class="<?= CARD_DARK ?> px-[22px] py-5">
      <h2 class="text-[17px] font-bold text-white">Your rating</h2>
      <?php if ($rating === null): ?>
        <p class="mt-2 text-side-text">No reviews yet. Your rating appears after your first completed job.</p>
      <?php else: ?>
        <div class="mt-2 flex items-baseline gap-2"><span class="font-display text-[42px] font-extrabold text-white"><?= e(number_format($rating, 2)) ?></span><span class="text-side-muted">from <?= (int) $summary['reviews_count'] ?> reviews</span></div>
        <div class="mt-1.5"><?= stars($rating) ?></div>
        <?php if ($latestReview): ?>
        <p class="mt-3.5 border-t border-ink-3 pt-3.5 text-[13px] leading-relaxed">"<?= e($latestReview['comment']) ?>"<br><span class="text-side-muted"><?= e($latestReview['author']) ?></span></p>
        <?php endif; ?>
      <?php endif; ?>
    </div>
    <div class="<?= CARD ?> px-[22px] py-[18px]">
      <h2 class="mb-1.5 <?= H2 ?>">Recent payments</h2>
      <?php if ($payments === []): ?><p class="text-[13px] text-body">No payments received yet.</p><?php endif; ?>
      <?php foreach ($payments as $p): ?>
      <div class="flex items-center justify-between gap-3 border-t border-page py-[11px]">
        <span class="min-w-0"><span class="block font-medium"><?= e($p['title']) ?></span><span class="block text-xs text-muted"><?= e(date_fmt($p['paid_at'])) ?> · fee <?= e(money($p['platform_fee'])) ?></span></span>
        <span class="whitespace-nowrap font-bold tabular-nums text-brand">+<?= e(money($p['net'])) ?></span>
      </div>
      <?php endforeach; ?>
    </div>
  </section>
</div>

<section>
  <div class="mb-3.5 flex items-center justify-between">
    <h2 class="<?= H2 ?>">Open projects that match your skills</h2>
    <a href="<?= e(page_url('freelancer/projects.php')) ?>" class="text-[13px] <?= LINK ?>">See all <?= $openCount ?></a>
  </div>
  <?php if ($matches === []): ?>
    <?= empty_state('search', 'No matching projects yet', 'Add more skills to your profile to see projects that fit you.', 'Add skills', url('freelancer/skills.php')) ?>
  <?php else: ?>
  <div class="grid grid-cols-[repeat(auto-fit,minmax(260px,1fr))] gap-4">
    <?php foreach ($matches as $m): ?>
    <a href="<?= e(page_url('freelancer/project.php?id=' . $m['project_id'])) ?>" class="flex flex-col gap-3 rounded-[18px] border border-line bg-card p-[18px] hover:border-brand-mid">
      <span class="flex items-center justify-between gap-2"><span class="<?= CHIP ?>"><?= e($m['category_name']) ?></span><span class="text-xs font-bold text-brand-hover"><?= e(rtrim(rtrim($m['match_percent'], '0'), '.')) ?>% match</span></span>
      <span class="font-display text-base font-bold leading-snug"><?= e($m['title']) ?></span>
      <span class="flex flex-wrap gap-1.5">
        <?php foreach ($skillsByProject[(int) $m['project_id']] ?? [] as $skill): ?><span class="<?= SKILL_TAG ?>"><?= e($skill) ?></span><?php endforeach; ?>
      </span>
      <span class="mt-auto flex items-center justify-between border-t border-page pt-3 text-[13px] text-body">
        <span class="font-display text-base font-extrabold text-ink"><?= e(money0($m['budget'])) ?></span>
        <span><?= (int) $m['days_left'] ?> days left · <?= (int) $m['proposal_count'] ?> proposals</span>
      </span>
    </a>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</section>
<?php require APP_ROOT . '/includes/layout_bottom.php'; ?>
