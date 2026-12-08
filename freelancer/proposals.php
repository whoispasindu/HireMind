<?php
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';
require APP_ROOT . '/includes/data/proposals.php';

$user = require_role('FREELANCER');
$me = (int) $user['id'];
$db = db();

if (is_post()) {
    csrf_check();
    if (withdraw_proposal($db, $me, (int) post_int('proposal_id'))) {
        flash('success', 'Your proposal was withdrawn.');
    } else {
        flash('error', 'Only your own pending proposals can be withdrawn.');
    }
    redirect('freelancer/proposals.php');
}

$proposals = fetch_freelancer_proposals($db, $me);
$counts = array_count_values(array_column($proposals, 'status'));

$pageTitle = 'My proposals';
$activeNav = 'proposals';
require APP_ROOT . '/includes/layout_top.php';
?>
<header>
  <h1 class="<?= H1 ?>">My proposals</h1>
  <p class="mt-1 text-body"><?= (int) ($counts['PENDING'] ?? 0) ?> pending · <?= (int) ($counts['ACCEPTED'] ?? 0) ?> accepted · <?= (int) ($counts['REJECTED'] ?? 0) ?> not chosen · <?= (int) ($counts['WITHDRAWN'] ?? 0) ?> withdrawn</p>
</header>

<?php if ($proposals === []): ?>
  <?= empty_state('send', 'No proposals yet', 'Browse open projects and send your first proposal.', 'Browse projects', url('freelancer/projects.php')) ?>
<?php else: ?>
<section class="<?= CARD ?>">
  <div class="<?= TABLE_WRAP ?>">
    <table class="<?= TABLE ?> min-w-[760px]">
      <thead><tr class="<?= THEAD_ROW ?>"><th class="<?= TH_FIRST ?>">Project</th><th class="<?= TH ?> text-right">Your bid</th><th class="<?= TH ?>">Days</th><th class="<?= TH ?>">Sent</th><th class="<?= TH ?>">Status</th><th class="<?= TH_FIRST ?> text-right"><span class="sr-only">Actions</span></th></tr></thead>
      <tbody>
      <?php foreach ($proposals as $p): ?>
        <tr class="<?= TR ?>">
          <td class="<?= TD_FIRST ?>"><a href="<?= e(url('freelancer/project.php?id=' . $p['project_id'])) ?>" class="font-semibold hover:text-brand"><?= e($p['title']) ?></a>
            <div class="text-xs text-muted"><?= e($p['client_name']) ?> · budget <?= e(money0($p['budget'])) ?></div></td>
          <td class="<?= TD ?> text-right font-semibold tabular-nums"><?= e(money($p['bid_amount'])) ?></td>
          <td class="<?= TD ?>"><?= (int) $p['estimated_days'] ?></td>
          <td class="<?= TD ?> text-body"><?= e(date_fmt($p['submitted_at'])) ?></td>
          <td class="<?= TD ?>"><?= badge($p['status'], $p['status'] === 'REJECTED' ? 'Not chosen' : null) ?></td>
          <td class="<?= TD_FIRST ?> whitespace-nowrap text-right">
            <?php if ($p['status'] === 'PENDING'): ?>
              <?= post_button(url('freelancer/proposals.php'), ['proposal_id' => $p['proposal_id']], 'Withdraw', BTN_LINK_DANGER, 'Withdraw your proposal for "' . $p['title'] . '"? You cannot send another one for this project.') ?>
            <?php elseif ($p['assignment_id']): ?>
              <a href="<?= e(url('freelancer/assignments.php#a' . $p['assignment_id'])) ?>" class="<?= BTN_LINK ?>">Open assignment</a>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>
<?php endif; ?>
<?php require APP_ROOT . '/includes/layout_bottom.php'; ?>
