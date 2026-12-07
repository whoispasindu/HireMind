<?php
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';
require APP_ROOT . '/includes/data/payments.php';

$user = require_role('FREELANCER');
$me = (int) $user['id'];
$db = db();
$summaries = fetch_payment_summaries($db, 'freelancer', $me);
$history = fetch_payment_history($db, 'freelancer', $me);

$net = array_sum(array_map(fn($s) => (float) $s['freelancer_net'], $summaries));
$fees = array_sum(array_map(fn($s) => (float) $s['total_fees'], $summaries));
$owed = array_sum(array_map(fn($s) => $s['assignment_status'] === 'CANCELLED' ? 0 : (float) $s['outstanding'], $summaries));

$pageTitle = 'Payments';
$activeNav = 'payments';
require APP_ROOT . '/includes/layout_top.php';
?>
<header>
  <h1 class="<?= H1 ?>">Payments</h1>
  <p class="mt-1 text-body">Payments are simulated in this demo. The platform fee depends on the contract value: 10% up to $1,000, 8% up to $5,000, 5% above.</p>
</header>

<section aria-label="Totals" class="grid grid-cols-[repeat(auto-fit,minmax(190px,1fr))] gap-4">
  <?= stat_card('Received (after fees)', money($net), 'completed payments only', 'wallet') ?>
  <?= stat_card('Platform fees', money($fees), 'kept by HireMind', 'chart', 'bg-line') ?>
  <?= stat_card('Still to be paid', money($owed), 'on active and completed work', 'clock', 'bg-line') ?>
</section>

<section class="<?= CARD ?>">
  <div class="px-6 py-4"><h2 class="<?= H2 ?>">By assignment</h2></div>
  <?php if ($summaries === []): ?>
    <div class="px-4 pb-4"><?= empty_state('wallet', 'No paid work yet', 'Payments appear here once a client pays for an assignment.') ?></div>
  <?php else: ?>
  <div class="<?= TABLE_WRAP ?>">
    <table class="<?= TABLE ?> min-w-[760px]">
      <thead><tr class="<?= THEAD_ROW ?>"><th class="<?= TH_FIRST ?>">Project</th><th class="<?= TH ?> text-right">Agreed</th><th class="<?= TH ?> text-right">Paid</th><th class="<?= TH ?> text-right">Fees</th><th class="<?= TH ?> text-right">You received</th><th class="<?= TH ?> text-right">Outstanding</th><th class="<?= TH_FIRST ?>">Status</th></tr></thead>
      <tbody class="tabular-nums">
      <?php foreach ($summaries as $s): ?>
        <tr class="<?= TR ?>">
          <td class="<?= TD_FIRST ?>"><a href="<?= e(url('freelancer/assignments.php#a' . $s['assignment_id'])) ?>" class="font-semibold hover:text-brand"><?= e($s['project_title']) ?></a><div class="text-xs text-muted"><?= e($s['client_name']) ?></div></td>
          <td class="<?= TD ?> text-right"><?= e(money($s['agreed_amount'])) ?></td>
          <td class="<?= TD ?> text-right"><?= e(money($s['amount_paid'])) ?></td>
          <td class="<?= TD ?> text-right text-body"><?= e(money($s['total_fees'])) ?></td>
          <td class="<?= TD ?> text-right font-semibold text-brand"><?= e(money($s['freelancer_net'])) ?></td>
          <td class="<?= TD ?> text-right"><?= $s['assignment_status'] === 'CANCELLED' ? '—' : e(money($s['outstanding'])) ?></td>
          <td class="<?= TD_FIRST ?>"><?= badge($s['payment_status']) ?><?= $s['assignment_status'] === 'CANCELLED' ? ' ' . badge('CANCELLED') : '' ?></td>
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
    <table class="<?= TABLE ?> min-w-[760px]">
      <thead><tr class="<?= THEAD_ROW ?>"><th class="<?= TH_FIRST ?>">Date</th><th class="<?= TH ?>">Project</th><th class="<?= TH ?>">Reference</th><th class="<?= TH ?> text-right">Amount</th><th class="<?= TH ?> text-right">Fee</th><th class="<?= TH ?> text-right">Net</th><th class="<?= TH_FIRST ?>">Status</th></tr></thead>
      <tbody class="tabular-nums">
      <?php foreach ($history as $p): ?>
        <tr class="<?= TR ?>">
          <td class="<?= TD_FIRST ?> whitespace-nowrap"><?= e(date_fmt($p['paid_at'])) ?></td>
          <td class="<?= TD ?>"><?= e($p['title']) ?></td>
          <td class="<?= TD ?> font-mono text-xs"><?= e($p['transaction_ref']) ?></td>
          <td class="<?= TD ?> text-right"><?= e(money($p['amount'])) ?></td>
          <td class="<?= TD ?> text-right text-body"><?= e(money($p['platform_fee'])) ?></td>
          <td class="<?= TD ?> text-right font-semibold"><?= $p['payment_status'] === 'COMPLETED' ? e(money($p['net'])) : '—' ?></td>
          <td class="<?= TD_FIRST ?>"><?= badge($p['payment_status'] === 'PENDING' ? 'PENDING' : $p['payment_status']) ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>
<?php endif; ?>
<?php require APP_ROOT . '/includes/layout_bottom.php'; ?>
