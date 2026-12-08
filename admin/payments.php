<?php
/**
 * HireMind — admin/payments.php
 * Purpose : Admin sees every payment and can mark one REFUNDED or FAILED (AD-4). The database then
 *           recalculates the assignment's balance: trg_payments_au → sp_refresh_assignment_balance.
 * DB      : payments, assignments, vw-style joins; trg_payments_au.
 * Owner   : Area D. AI note: generated with Claude Code (Opus 5.5); reviewed by the team.
 */
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';
require APP_ROOT . '/includes/data/payments.php';
require APP_ROOT . '/includes/data/reports.php';

require_role('ADMIN');
$db = db();
$statuses = ['COMPLETED' => 'Completed', 'PENDING' => 'Pending', 'FAILED' => 'Failed', 'REFUNDED' => 'Refunded'];

if (is_post()) {
    csrf_check();
    $newStatus = post_str('new_status');
    try {
        if (admin_set_payment_status($db, (int) post_int('payment_id'), $newStatus)) {
            flash('success', 'The payment is now ' . strtolower($newStatus) . '. The assignment balance was recalculated by the database.');
        } else {
            flash('error', 'That change is not allowed for this payment.');
        }
    } catch (PDOException $e) {
        flash('error', db_error_message($e));
    }
    redirect('admin/payments.php?' . http_build_query(['q' => post_str('q'), 'status' => post_str('status_filter')]));
}

$status = array_key_exists(get_str('status'), $statuses) ? get_str('status') : '';
$q = get_str('q');
$payments = fetch_all_payments($db, $q, $status);
$totals = fetch_platform_totals($db);

$pageTitle = 'Payments';
$activeNav = 'payments';
require APP_ROOT . '/includes/layout_top.php';
?>
<header>
  <h1 class="<?= H1 ?>">Payments</h1>
  <p class="mt-1 text-body">All simulated payments. Refunding or failing a payment removes it from the assignment's paid amount automatically.</p>
</header>

<section aria-label="Totals" class="grid grid-cols-[repeat(auto-fit,minmax(180px,1fr))] gap-4">
  <?= stat_card('Gross volume', money0($totals['gross_volume']), $totals['payment_count'] . ' completed payments', 'wallet') ?>
  <?= stat_card('Platform revenue', money($totals['platform_revenue']), 'fees on completed payments', 'chart') ?>
</section>

<section class="<?= CARD ?>">
  <form method="get" action="<?= e(url('admin/payments.php')) ?>" class="flex flex-wrap items-end gap-3 border-b border-line p-4">
    <div class="min-w-[200px] flex-1"><label for="payq" class="<?= LABEL ?>">Search project, person or reference</label><input id="payq" name="q" type="search" value="<?= e($q) ?>" class="<?= INPUT ?>"></div>
    <div><label for="payst" class="<?= LABEL ?>">Status</label>
      <select id="payst" name="status" class="<?= SELECT ?> w-auto"><option value="">All statuses</option>
        <?php foreach ($statuses as $key => $text): ?><option value="<?= $key ?>" <?= $status === $key ? 'selected' : '' ?>><?= e($text) ?></option><?php endforeach; ?></select></div>
    <button type="submit" class="<?= BTN_PRIMARY ?>">Filter</button>
    <?php if ($q !== '' || $status !== ''): ?><a href="<?= e(url('admin/payments.php')) ?>" class="inline-flex h-11 items-center px-2 font-semibold text-body hover:text-ink">Reset</a><?php endif; ?>
  </form>
  <?php if ($payments === []): ?>
    <div class="p-4"><?= empty_state('wallet', 'No payments found', 'Try another search or status.') ?></div>
  <?php else: ?>
  <div class="<?= TABLE_WRAP ?>">
    <table class="<?= TABLE ?> min-w-[980px]">
      <thead><tr class="<?= THEAD_ROW ?>"><th class="<?= TH_FIRST ?>">Date</th><th class="<?= TH ?>">Project · people</th><th class="<?= TH ?>">Reference</th><th class="<?= TH ?> text-right">Amount</th><th class="<?= TH ?> text-right">Fee</th><th class="<?= TH ?>">Status</th><th class="<?= TH ?>">Assignment balance</th><th class="<?= TH_FIRST ?> text-right"><span class="sr-only">Actions</span></th></tr></thead>
      <tbody class="tabular-nums">
      <?php foreach ($payments as $p):
          $keep = ['payment_id' => $p['payment_id'], 'q' => $q, 'status_filter' => $status]; ?>
        <tr class="<?= TR ?>">
          <td class="<?= TD_FIRST ?> whitespace-nowrap"><?= e(date_fmt($p['paid_at'])) ?></td>
          <td class="<?= TD ?>"><span class="font-semibold"><?= e($p['title']) ?></span><div class="text-xs text-muted"><?= e($p['client_name']) ?> → <?= e($p['freelancer_name']) ?></div></td>
          <td class="<?= TD ?> font-mono text-xs"><?= e($p['transaction_ref']) ?></td>
          <td class="<?= TD ?> text-right font-semibold"><?= e(money($p['amount'])) ?></td>
          <td class="<?= TD ?> text-right text-body"><?= e(money($p['platform_fee'])) ?></td>
          <td class="<?= TD ?>"><?= badge($p['payment_status']) ?></td>
          <td class="<?= TD ?> text-[13px]"><?= e(money0($p['amount_paid'])) ?> / <?= e(money0($p['agreed_amount'])) ?> <?= badge($p['balance_status']) ?></td>
          <td class="<?= TD_FIRST ?> whitespace-nowrap text-right">
            <?php if ($p['payment_status'] === 'COMPLETED'): ?>
              <?= post_button(url('admin/payments.php'), $keep + ['new_status' => 'REFUNDED'], 'Refund', BTN_LINK_DANGER, 'Mark ' . $p['transaction_ref'] . ' (' . money($p['amount']) . ') as refunded? The assignment balance goes down by this amount.') ?>
              <?= post_button(url('admin/payments.php'), $keep + ['new_status' => 'FAILED'], 'Failed', BTN_LINK, 'Mark ' . $p['transaction_ref'] . ' as failed?') ?>
            <?php elseif ($p['payment_status'] === 'PENDING'): ?>
              <?= post_button(url('admin/payments.php'), $keep + ['new_status' => 'FAILED'], 'Failed', BTN_LINK, 'Mark ' . $p['transaction_ref'] . ' as failed?') ?>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php endif; ?>
</section>
<?php require APP_ROOT . '/includes/layout_bottom.php'; ?>
