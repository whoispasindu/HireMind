<?php
/**
 * HireMind — admin/dashboard.php
 * Purpose : Admin home: account and project counts, disputes waiting for a decision, newest users.
 * DB      : users, projects, payments, disputes (fetch_platform_totals, fetch_active_disputes).
 * Owner   : Area A. AI note: generated with Claude Code (Opus 5.5); reviewed by the team.
 */
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';
require APP_ROOT . '/includes/data/accounts.php';
require APP_ROOT . '/includes/data/reports.php';

require_role('ADMIN');
$db = db();
$users    = count_users($db);
$totals   = fetch_platform_totals($db);
$disputes = fetch_active_disputes($db, 6);
$recent   = fetch_recent_users($db, 5);

$pageTitle = 'Admin dashboard';
$activeNav = 'dashboard';
require APP_ROOT . '/includes/layout_top.php';
?>
<header>
  <h1 class="<?= H1 ?>">Platform overview</h1>
  <p class="mt-1 text-body">Accounts, projects and disputes across HireMind.</p>
</header>

<section aria-label="Key figures" class="grid grid-cols-[repeat(auto-fit,minmax(170px,1fr))] gap-4">
  <?= stat_card('Freelancers', (string) $users['freelancers'], $users['suspended'] . ' suspended account(s) in total', 'users') ?>
  <?= stat_card('Clients', (string) $users['clients'], (string) $users['staff'] . ' staff accounts', 'user') ?>
  <?= stat_card('Open projects', (string) $totals['projects_open'], $totals['projects_in_progress'] . ' in progress', 'folder') ?>
  <?= stat_card('Active disputes', (string) $totals['disputes_active'], 'open or under review', 'flag', 'bg-amber-100') ?>
</section>

<div class="flex flex-wrap items-start gap-[22px]">
  <section class="min-w-0 flex-[999_1_520px] <?= CARD ?>">
    <div class="flex items-center justify-between px-6 py-4"><h2 class="<?= H2 ?>">Disputes waiting for a decision</h2><a href="<?= e(page_url('admin/disputes.php')) ?>" class="text-[13px] <?= LINK ?>">All disputes</a></div>
    <?php if ($disputes === []): ?>
      <div class="px-4 pb-4"><?= empty_state('flag', 'No open disputes', 'When a client or freelancer reports a problem, it appears here.') ?></div>
    <?php else: ?>
    <div class="<?= TABLE_WRAP ?>">
      <table class="<?= TABLE ?>">
        <thead><tr class="<?= THEAD_ROW ?>"><th class="<?= TH_FIRST ?>">Dispute</th><th class="<?= TH ?>">Raised by</th><th class="<?= TH ?>">Status</th><th class="<?= TH_FIRST ?>">Raised</th></tr></thead>
        <tbody>
        <?php foreach ($disputes as $d): ?>
          <tr class="<?= TR ?>">
            <td class="<?= TD_FIRST ?>"><span class="font-semibold">#<?= (int) $d['dispute_id'] ?> · <?= e(label($d['reason'])) ?></span><div class="text-xs text-muted"><?= e($d['project_title']) ?></div></td>
            <td class="<?= TD ?>"><?= e($d['raised_by_name']) ?></td>
            <td class="<?= TD ?>"><?= dispute_badge($d['status']) ?></td>
            <td class="<?= TD_FIRST ?> text-body"><?= e(date_fmt($d['raised_at'])) ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php endif; ?>
  </section>

  <section class="min-w-0 flex-[1_1_290px] <?= CARD ?> px-[22px] py-[18px]">
    <div class="mb-1.5 flex items-center justify-between"><h2 class="<?= H2 ?>">Newest accounts</h2><a href="<?= e(url('admin/users.php')) ?>" class="text-[13px] <?= LINK ?>">Manage</a></div>
    <?php foreach ($recent as $u): ?>
    <div class="flex items-center justify-between gap-3 border-t border-page py-[11px]">
      <span class="min-w-0"><span class="block truncate font-medium"><?= e($u['full_name']) ?></span><span class="block text-xs text-muted"><?= e(label($u['role'])) ?> · joined <?= e(date_fmt($u['created_at'])) ?></span></span>
      <?= account_badge($u['account_status']) ?>
    </div>
    <?php endforeach; ?>
  </section>
</div>
<?php require APP_ROOT . '/includes/layout_bottom.php'; ?>
