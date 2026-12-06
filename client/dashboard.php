<?php

declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';
require APP_ROOT . '/includes/data/reports.php';
require APP_ROOT . '/includes/data/projects.php';
require APP_ROOT . '/includes/data/proposals.php';
require APP_ROOT . '/includes/data/payments.php';

$user = require_role('CLIENT');
$db = db();
$me = (int) $user['id'];

$summary     = fetch_client_summary($db, $me);
$projects    = fetch_client_projects($db, $me, 6);
$attention   = fetch_client_attention($db, $me);
$outstanding = fetch_client_outstanding($db, $me);
$latestReview = fetch_latest_review_about($db, 'CLIENT', $me);

$hour = (int) date('G');
$greeting = $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening');
$newProposals = array_sum(array_map(fn($r) => $r['kind'] === 'proposals' ? (int) $r['n'] : 0, $attention));
$toApprove = count(array_filter($attention, fn($r) => $r['kind'] === 'submitted'));
$bits = [];
if ($newProposals > 0) { $bits[] = $newProposals . ' new ' . ($newProposals === 1 ? 'proposal is' : 'proposals are') . ' waiting for you'; }
if ($toApprove > 0)    { $bits[] = $toApprove . ' ' . ($toApprove === 1 ? 'delivery needs' : 'deliveries need') . ' your approval'; }
$bannerText = $bits ? ucfirst(implode(', and ', $bits)) . '.' : 'Post a project to start receiving proposals from AI specialists.';

$pageTitle = 'Dashboard';
$activeNav = 'dashboard';
$topAction = '<a href="' . e(page_url('client/post-project.php')) . '" class="ml-auto shrink-0 ' . BTN_PRIMARY . '">' . icon('plus', 'size-4') . 'Post a project</a>';
require APP_ROOT . '/includes/layout_top.php';
?>
<section class="relative flex flex-wrap items-center justify-between gap-5 overflow-hidden rounded-3xl bg-brand-soft px-6 py-7 sm:px-8">
  <svg class="pointer-events-none absolute -right-10 -top-8" width="320" height="220" viewBox="0 0 320 220" aria-hidden="true"><circle cx="200" cy="90" r="110" fill="#99F6E4"/><circle cx="90" cy="170" r="60" fill="#E2E8F0"/></svg>
  <div class="relative max-w-xl">
    <p class="text-[13px] font-semibold text-brand-hover"><?= e($summary['display_name']) ?></p>
    <h1 class="mt-1.5 text-3xl font-extrabold"><?= e($greeting . ', ' . explode(' ', $user['name'])[0]) ?></h1>
    <p class="mt-2 text-[15px] leading-relaxed text-brand-ink"><?= e($bannerText) ?></p>
  </div>
  <div class="relative flex flex-wrap gap-2.5">
    <a href="<?= e(page_url('client/projects.php')) ?>" class="<?= BTN_DARK ?>">My projects</a>
    <a href="<?= e(page_url('client/post-project.php')) ?>" class="inline-flex h-11 items-center rounded-full bg-card px-5 font-semibold text-ink hover:bg-subtle">Post a project</a>
  </div>
</section>

<section aria-label="Key figures" class="grid grid-cols-[repeat(auto-fit,minmax(170px,1fr))] gap-4">
  <?= stat_card('Open projects', (string) $summary['projects_open'], 'receiving proposals', 'folder') ?>
  <?= stat_card('In progress', (string) $summary['projects_in_progress'], 'being worked on', 'brief') ?>
  <?= stat_card('Completed', (string) $summary['projects_completed'], $summary['projects_cancelled'] . ' cancelled', 'check') ?>
  <?= stat_card('Total spent', money0($summary['total_spent']), money0($outstanding) . ' still outstanding', 'wallet', 'bg-line') ?>
</section>

<div class="flex flex-wrap items-start gap-[22px]">
  <section class="min-w-0 flex-[999_1_520px] <?= CARD ?>">
    <div class="flex items-center justify-between px-6 py-4"><h2 class="<?= H2 ?>">My projects</h2><a href="<?= e(page_url('client/projects.php')) ?>" class="text-[13px] <?= LINK ?>">View all</a></div>
    <?php if ($projects === []): ?>
      <div class="px-4 pb-4"><?= empty_state('folder', 'No projects yet', 'Describe the AI work you need and freelancers will send proposals.', 'Post a project', page_url('client/post-project.php')) ?></div>
    <?php else: ?>
    <div class="<?= TABLE_WRAP ?>">
      <table class="<?= TABLE ?>">
        <thead><tr class="<?= THEAD_ROW ?>"><th class="<?= TH_FIRST ?>">Project</th><th class="<?= TH ?>">Status</th><th class="<?= TH ?> text-right">Budget</th><th class="<?= TH_FIRST ?>">Proposals / freelancer</th></tr></thead>
        <tbody>
          <?php foreach ($projects as $p): ?>
          <tr class="<?= TR ?>">
            <td class="<?= TD_FIRST ?>"><a href="<?= e(page_url('client/project.php?id=' . $p['project_id'])) ?>" class="font-semibold hover:text-brand"><?= e($p['title']) ?></a>
              <div class="text-xs text-muted"><?= e($p['service_name']) ?> · deadline <?= e(date_fmt($p['deadline'])) ?></div></td>
            <td class="<?= TD ?>"><?= badge($p['status']) ?></td>
            <td class="<?= TD ?> text-right font-semibold tabular-nums"><?= e(money0($p['budget'])) ?></td>
            <td class="<?= TD_FIRST ?>">
              <?php if ($p['freelancer_name']): ?><?= e($p['freelancer_name']) ?>
              <?php elseif ($p['status'] === 'OPEN'): ?><span class="font-semibold"><?= (int) $p['pending_proposals'] ?></span> <span class="text-xs text-muted">pending</span>
              <?php else: ?><span class="text-muted">—</span><?php endif; ?>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php endif; ?>
  </section>

  <section class="flex min-w-0 flex-[1_1_290px] flex-col gap-[18px]">
    <div class="<?= CARD_DARK ?> px-[22px] py-5">
      <h2 class="text-[17px] font-bold text-white">Needs your attention</h2>
      <?php if ($attention === [] && (float) $outstanding <= 0): ?>
        <p class="mt-2">You are all caught up.</p>
      <?php endif; ?>
      <ul class="mt-3 flex flex-col gap-3">
        <?php foreach ($attention as $item): ?>
        <li class="flex gap-3"><span class="mt-1.5 size-2 shrink-0 rounded-full bg-brand-glow"></span>
          <?php if ($item['kind'] === 'submitted'): ?>
            <span><a href="<?= e(page_url('client/assignment.php?id=' . $item['ref_id'])) ?>" class="font-semibold text-white hover:text-brand-glow">Approve the delivery for "<?= e($item['title']) ?>"</a><br><span class="text-side-muted">Submitted by <?= e($item['person']) ?></span></span>
          <?php else: ?>
            <span><a href="<?= e(page_url('client/project.php?id=' . $item['project_id'])) ?>" class="font-semibold text-white hover:text-brand-glow"><?= (int) $item['n'] ?> pending <?= (int) $item['n'] === 1 ? 'proposal' : 'proposals' ?> for "<?= e($item['title']) ?>"</a></span>
          <?php endif; ?>
        </li>
        <?php endforeach; ?>
        <?php if ((float) $outstanding > 0): ?>
        <li class="flex gap-3"><span class="mt-1.5 size-2 shrink-0 rounded-full bg-amber-400"></span><span><a href="<?= e(page_url('client/payments.php')) ?>" class="font-semibold text-white hover:text-brand-glow"><?= e(money($outstanding)) ?> outstanding</a><br><span class="text-side-muted">on your active assignments</span></span></li>
        <?php endif; ?>
      </ul>
    </div>
    <div class="<?= CARD ?> px-[22px] py-[18px]">
      <h2 class="<?= H2 ?>">Your rating from freelancers</h2>
      <?php if ($summary['rating_received'] === null): ?>
        <p class="mt-2 text-[13px] text-body">No reviews yet.</p>
      <?php else: ?>
        <div class="mt-2 flex items-baseline gap-2"><span class="font-display text-4xl font-extrabold"><?= e(number_format((float) $summary['rating_received'], 2)) ?></span><span class="text-muted">from <?= (int) $summary['reviews_count'] ?> reviews</span></div>
        <?php if ($latestReview): ?><p class="mt-2 text-[13px] text-body">"<?= e($latestReview['comment']) ?>" — <?= e($latestReview['author']) ?></p><?php endif; ?>
      <?php endif; ?>
    </div>
  </section>
</div>
<?php require APP_ROOT . '/includes/layout_bottom.php'; ?>
