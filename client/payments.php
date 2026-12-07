<?php

declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';
require APP_ROOT . '/includes/data/payments.php';

$user = require_role('CLIENT');
$me = (int) $user['id'];
$db = db();
$summaries = fetch_payment_summaries($db, 'client', $me);
$history = fetch_payment_history($db, 'client', $me);

$paid = array_sum(array_map(fn($s) => (float) $s['amount_paid'], $summaries));
$owed = array_sum(array_map(fn($s) => $s['assignment_status'] === 'CANCELLED' ? 0 : (float) $s['outstanding'], $summaries));

$pageTitle = 'Payments';
$activeNav = 'payments';
require APP_ROOT . '/includes/layout_top.php';
?>
<header>
  <h1 class="<?= H1 ?>">Payments</h1>
  <p class="mt-1 text-body">Pay from an assignment page, in one payment or several. Payments are simulated in this demo.</p>
</header>

<section aria-label="Totals" class="grid grid-cols-[repeat(auto-fit,minmax(190px,1fr))] gap-4">
  <?= stat_card('Paid so far', money($paid), count($history) . ' payments', 'wallet') ?>
  <?= stat_card('Outstanding', money($owed), 'on active and completed work', 'clock', $owed > 0 ? 'bg-amber-100' : 'bg-line') ?>
</section>

<section class="<?= CARD ?>">
  <div class="px-6 py-4"><h2 class="<?= H2 ?>">By assignment</h2></div>
  <?php if ($summaries === []): ?>
    <div class="px-4 pb-4"><?= empty_state('wallet', 'Nothing to pay yet', 'Once you accept a proposal, the assignment and its balance appear here.', 'My projects', url('client/projects.php')) ?></div>
  <?php else: ?>
  <div class="<?= TABLE_WRAP ?>">
    <table class="<?= TABLE ?> min-w-[760px]">
      <thead><tr class="<?= THEAD_ROW ?>"><th class="<?= TH_FIRST ?>">Project</th><th class="<?= TH ?> text-right">Agreed</th><th class="<?= TH ?> text-right">Paid</th><th class="<?= TH ?> text-right">Outstanding</th><th class="<?= TH ?>">Status</th><th class="<?= TH_FIRST ?> text-right"><span class="sr-only">Actions</span></th></tr></thead>
      <tbody class="tabular-nums">
      <?php foreach ($summaries as $s): ?>
        <tr class="<?= TR ?>">
          <td class="<?= TD_FIRST ?>"><span class="font-semibold"><?= e($s['project_title']) ?></span><div class="text-xs text-muted"><?= e($s['freelancer_name']) ?></div></td>
          <td class="<?= TD ?> text-right"><?= e(money($s['agreed_amount'])) ?></td>
          <td class="<?= TD ?> text-right"><?= e(money($s['amount_paid'])) ?></td>
          <td class="<?= TD ?> text-right font-semibold"><?= $s['assignment_status'] === 'CANCELLED' ? '—' : e(money($s['outstanding'])) ?></td>
          <td class="<?= TD ?>"><?= badge($s['payment_status']) ?><?= $s['assignment_status'] === 'CANCELLED' ? ' ' . badge('CANCELLED') : '' ?></td>
          <td class="<?= TD_FIRST ?> text-right"><a href="<?= e(url('client/assignment.php?id=' . $s['assignment_id'])) ?>" class="<?= BTN_LINK ?>"><?= (float) $s['outstanding'] > 0 && $s['assignment_status'] !== 'CANCELLED' ? 'Pay' : 'Open' ?></a></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php endif; ?>
</section>

<?php if ($history): ?>
<section class="<?= CARD ?>">
  <div class="px-6 py-4"><h2 class="<?= H2 ?>">Payment history</h2></div>
  <div class="<?= TABLE_WRAP ?>">
    <table class="<?= TABLE ?> min-w-[720px]">
      <thead><tr class="<?= THEAD_ROW ?>"><th class="<?= TH_FIRST ?>">Date</th><th class="<?= TH ?>">Project</th><th class="<?= TH ?>">Reference</th><th class="<?= TH ?>">Method</th><th class="<?= TH ?> text-right">Amount</th><th class="<?= TH_FIRST ?>">Status</th></tr></thead>
      <tbody class="tabular-nums">
      <?php foreach ($history as $p): ?>
        <tr class="<?= TR ?>"><td class="<?= TD_FIRST ?> whitespace-nowrap"><?= e(date_fmt($p['paid_at'])) ?></td><td class="<?= TD ?>"><?= e($p['title']) ?></td>
          <td class="<?= TD ?> font-mono text-xs"><?= e($p['transaction_ref']) ?></td><td class="<?= TD ?>"><?= e(PAYMENT_METHODS[$p['payment_method']] ?? $p['payment_method']) ?></td>
          <td class="<?= TD ?> text-right font-semibold"><?= e(money($p['amount'])) ?></td><td class="<?= TD_FIRST ?>"><?= badge($p['payment_status']) ?></td></tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>
<?php endif; ?>
<?php require APP_ROOT . '/includes/layout_bottom.php'; ?>
