<?php
/**
 * HireMind — client/assignment.php?id=
 * Purpose : The client tracks an assignment: progress, approve (complete) or request changes,
 *           pay (in parts), review the freelancer and raise a dispute (CL-6, CL-7, DB-10…DB-14).
 * DB      : sp_complete_assignment → trg_assignments_au (project COMPLETED, status log);
 *           payments → trg_payments_bi (fee, overpay / cancelled checks) + trg_payments_ai (balance);
 *           fn_platform_fee (fee preview rate); reviews → trg_reviews_bi; disputes.
 * Design  : design/prototype/client-assignment.html (approved P2) without the prototype state switcher.
 * Owner   : Area C (complete) · D (payments, review) · A (dispute).
 * AI note : generated with Claude Code (Opus 5.5); reviewed by the team.
 */
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';
require APP_ROOT . '/includes/data/proposals.php';
require APP_ROOT . '/includes/data/payments.php';
require APP_ROOT . '/includes/data/reports.php';
require APP_ROOT . '/includes/data/accounts.php';

$user = require_role('CLIENT');
$me = (int) $user['id'];
$db = db();
$id = get_int('id') ?? post_int('assignment_id') ?? 0;
$a = fetch_assignment($db, $id);
if ($a === null || (int) $a['client_id'] !== $me) {
    not_found('client/projects.php');
}

if (is_post()) {
    csrf_check();
    try {
        switch (post_str('action')) {
            case 'complete':
                complete_assignment($db, $id, $me);
                flash('success', 'The work is approved and the project is completed. You can now review the freelancer.');
                break;
            case 'changes':
                flash(request_changes($db, $me, $id) ? 'success' : 'error',
                      request_changes_message($a['status']));
                break;
            case 'pay':
                $amount = post_money('amount');
                $method = post_str('payment_method');
                if ($amount === null || !array_key_exists($method, PAYMENT_METHODS)) {
                    flash('error', 'Please enter an amount and choose a payment method.');
                    break;
                }
                $ref = make_payment($db, $me, $id, $amount, $method);
                flash('success', 'Payment of ' . money($amount) . ' recorded (reference ' . $ref . ').');
                break;
            case 'review':
                add_review($db, $id, 'CLIENT', (int) post_int('rating'), post_str('comment'));
                flash('success', 'Thank you — your review was posted and the freelancer\'s rating is updated.');
                break;
            case 'dispute':
                $reason = post_str('reason');
                if (!array_key_exists($reason, DISPUTE_REASONS) || post_str('description') === '') {
                    flash('error', 'Please choose a reason and describe the problem.');
                    break;
                }
                raise_dispute($db, $id, $me, $reason, post_str('description'));
                flash('success', 'Your dispute was sent to the HireMind team.');
                break;
        }
    } catch (PDOException $e) {
        flash('error', db_error_message($e));   // trigger / procedure / constraint messages
    }
    redirect('client/assignment.php?id=' . $id);
}

/** Message for the "request changes" action, chosen by the status the page was showing. */
function request_changes_message(string $status): string
{
    return $status === 'SUBMITTED' ? 'The work was sent back to the freelancer for changes.' : 'Only submitted work can be sent back for changes.';
}

$payments = fetch_assignment_payments($db, $id);
$reviews  = fetch_assignment_reviews($db, $id);
$disputes = fetch_assignment_disputes($db, $id);
$feeRate  = platform_fee_rate($db, $a['agreed_amount']);
$outstanding = (float) $a['agreed_amount'] - (float) $a['amount_paid'];
$canPay = $a['status'] !== 'CANCELLED' && $outstanding > 0;
$steps = [
    ['Accepted', date_fmt($a['start_date']), true],
    ['Active', $a['status'] === 'ACTIVE' ? 'Work under way' : 'Done', true],
    ['Submitted', in_array($a['status'], ['SUBMITTED', 'COMPLETED'], true) ? 'Delivered' : 'Waiting for delivery', in_array($a['status'], ['SUBMITTED', 'COMPLETED'], true)],
    ['Completed', $a['completed_at'] ? date_fmt($a['completed_at']) : 'Approved by you', $a['status'] === 'COMPLETED'],
];

$pageTitle = $a['title'];
$activeNav = 'projects';
require APP_ROOT . '/includes/layout_top.php';
?>
<nav aria-label="Breadcrumb" class="text-[13px] text-muted"><a href="<?= e(url('client/projects.php')) ?>" class="<?= LINK ?>">My projects</a> / <a href="<?= e(url('client/project.php?id=' . $a['project_id'])) ?>" class="<?= LINK ?>"><?= e($a['title']) ?></a> / Assignment</nav>

<section class="flex flex-wrap items-start justify-between gap-4 <?= CARD ?> p-6">
  <div class="min-w-0 max-w-2xl">
    <div class="flex flex-wrap items-center gap-2"><?= badge($a['status']) ?><?= badge($a['payment_status']) ?></div>
    <h1 class="mt-3 <?= H1 ?>"><?= e($a['title']) ?></h1>
    <p class="mt-1 text-body">With <span class="font-semibold text-ink"><?= e($a['freelancer_name']) ?></span> · started <?= e(date_fmt($a['start_date'])) ?> · due <?= e(date_fmt($a['due_date'])) ?></p>
  </div>
  <div class="flex flex-col items-end gap-2">
    <?php if ($a['status'] === 'SUBMITTED'): ?>
      <?= post_button(url('client/assignment.php?id=' . $id), ['action' => 'complete', 'assignment_id' => $id], 'Approve and mark as completed', BTN_PRIMARY, 'Approve the delivered work and complete this assignment?') ?>
      <?= post_button(url('client/assignment.php?id=' . $id), ['action' => 'changes', 'assignment_id' => $id], 'Request changes', BTN_LINK) ?>
    <?php elseif ($a['status'] === 'ACTIVE'): ?>
      <button type="button" disabled aria-describedby="complete-hint" class="inline-flex h-11 cursor-not-allowed items-center rounded-full bg-line px-5 font-semibold text-muted">Mark as completed</button>
      <p id="complete-hint" class="max-w-[230px] text-right text-xs text-muted">Available once <?= e(explode(' ', $a['freelancer_name'])[0]) ?> submits the work.</p>
    <?php elseif ($a['status'] === 'COMPLETED'): ?>
      <p class="rounded-xl bg-emerald-50 px-3 py-2 font-semibold text-emerald-800">Completed on <?= e(date_fmt($a['completed_at'])) ?></p>
    <?php else: ?>
      <p class="rounded-xl bg-slate-100 px-3 py-2 font-semibold text-slate-700">This assignment was cancelled</p>
    <?php endif; ?>
  </div>
</section>

<div class="flex flex-wrap items-start gap-6">
  <div class="flex min-w-0 flex-[999_1_540px] flex-col gap-5">
    <section class="<?= CARD ?> p-6">
      <h2 class="<?= H2 ?>">Progress</h2>
      <div class="mt-3"><?= progress_bar((int) $a['progress_percent']) ?></div>
      <ol class="mt-5 grid grid-cols-2 gap-3 sm:grid-cols-4">
        <?php foreach ($steps as [$name, $text, $done]): ?>
        <li class="rounded-2xl p-3 <?= $done ? 'bg-brand-soft text-brand-ink' : 'bg-page text-muted' ?>"><p class="text-xs font-bold uppercase tracking-wide"><?= e($name) ?></p><p class="mt-0.5 text-[13px]"><?= e($text) ?></p></li>
        <?php endforeach; ?>
      </ol>
    </section>

    <section class="<?= CARD ?>">
      <div class="grid gap-4 border-b border-line p-6 sm:grid-cols-3">
        <div><p class="text-xs font-semibold uppercase tracking-wide text-muted">Agreed amount</p><p class="mt-1 font-display text-xl font-extrabold tabular-nums"><?= e(money($a['agreed_amount'])) ?></p></div>
        <div><p class="text-xs font-semibold uppercase tracking-wide text-muted">Paid so far</p><p class="mt-1 font-display text-xl font-extrabold tabular-nums text-brand"><?= e(money($a['amount_paid'])) ?></p></div>
        <div><p class="text-xs font-semibold uppercase tracking-wide text-muted">Outstanding</p><p class="mt-1 font-display text-xl font-extrabold tabular-nums"><?= $a['status'] === 'CANCELLED' ? '—' : e(money($outstanding)) ?></p></div>
        <div class="h-2 rounded-full bg-line sm:col-span-3"><div class="h-2 rounded-full bg-brand" style="width: <?= (int) round((float) $a['amount_paid'] * 100 / (float) $a['agreed_amount']) ?>%"></div></div>
      </div>
      <?php if ($canPay): ?>
      <form method="post" action="<?= e(url('client/assignment.php?id=' . $id)) ?>" class="grid gap-3 p-6 sm:grid-cols-[minmax(0,1fr)_minmax(0,1fr)_auto]">
        <?= csrf_field() ?><input type="hidden" name="action" value="pay"><input type="hidden" name="assignment_id" value="<?= $id ?>">
        <h2 class="<?= H2 ?> sm:col-span-3">Make a payment</h2>
        <div><label for="amount" class="<?= LABEL ?>">Amount (USD)</label>
          <input id="amount" name="amount" type="number" min="0.01" step="0.01" required value="<?= e(number_format($outstanding, 2, '.', '')) ?>" data-fee-rate="<?= e((string) $feeRate) ?>" class="<?= INPUT ?> tabular-nums"></div>
        <div><label for="payment_method" class="<?= LABEL ?>">Method</label>
          <select id="payment_method" name="payment_method" class="<?= SELECT ?>"><?php foreach (PAYMENT_METHODS as $k => $t): ?><option value="<?= $k ?>"><?= e($t) ?></option><?php endforeach; ?></select></div>
        <div class="flex items-end"><button type="submit" class="<?= BTN_PRIMARY ?>" data-pay-label>Pay <?= e(money($outstanding)) ?></button></div>
        <p class="rounded-xl bg-subtle px-3.5 py-2.5 text-[13px] text-body sm:col-span-3">Platform fee <?= e(rtrim(rtrim(number_format($feeRate * 100, 1), '0'), '.')) ?>% (set by the contract value):
          <span class="font-semibold text-ink" data-fee-out></span> · <?= e(explode(' ', $a['freelancer_name'])[0]) ?> receives <span class="font-semibold text-ink" data-net-out></span>. Payments are simulated in this demo.</p>
      </form>
      <?php elseif ($a['status'] !== 'CANCELLED'): ?>
        <p class="p-6 text-body">This assignment is fully paid.</p>
      <?php endif; ?>
      <?php if ($payments): ?>
      <div class="<?= TABLE_WRAP ?> border-t border-line">
        <table class="<?= TABLE ?>">
          <thead><tr class="<?= THEAD_ROW ?>"><th class="<?= TH_FIRST ?>">Date</th><th class="<?= TH ?>">Reference</th><th class="<?= TH ?>">Method</th><th class="<?= TH ?> text-right">Amount</th><th class="<?= TH ?> text-right">Fee</th><th class="<?= TH_FIRST ?>">Status</th></tr></thead>
          <tbody class="tabular-nums">
          <?php foreach ($payments as $p): ?>
            <tr class="<?= TR ?>"><td class="<?= TD_FIRST ?> whitespace-nowrap"><?= e(date_fmt($p['paid_at'])) ?></td><td class="<?= TD ?> font-mono text-xs"><?= e($p['transaction_ref']) ?></td>
              <td class="<?= TD ?>"><?= e(PAYMENT_METHODS[$p['payment_method']] ?? $p['payment_method']) ?></td><td class="<?= TD ?> text-right font-semibold"><?= e(money($p['amount'])) ?></td>
              <td class="<?= TD ?> text-right text-body"><?= e(money($p['platform_fee'])) ?></td><td class="<?= TD_FIRST ?>"><?= badge($p['payment_status']) ?></td></tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <?php endif; ?>
    </section>
  </div>

  <aside class="flex min-w-0 flex-[1_1_300px] flex-col gap-5">
    <section class="<?= CARD ?> p-5">
      <h2 class="<?= H2 ?>">Review <?= e(explode(' ', $a['freelancer_name'])[0]) ?></h2>
      <?php if (isset($reviews['CLIENT'])): ?>
        <div class="mt-3 rounded-xl bg-brand-soft/50 p-3.5 text-[13px]"><p class="font-semibold">You gave <?= (int) $reviews['CLIENT']['rating'] ?>/5</p><?php if ($reviews['CLIENT']['comment']): ?><p class="mt-1 text-body">"<?= e($reviews['CLIENT']['comment']) ?>"</p><?php endif; ?></div>
      <?php elseif ($a['status'] === 'COMPLETED'): ?>
        <form method="post" action="<?= e(url('client/assignment.php?id=' . $id)) ?>" class="mt-3 flex flex-col gap-3">
          <?= csrf_field() ?><input type="hidden" name="action" value="review"><input type="hidden" name="assignment_id" value="<?= $id ?>">
          <fieldset><legend class="<?= LABEL ?>">Rating</legend>
            <div class="flex gap-1.5">
              <?php for ($i = 1; $i <= 5; $i++): ?>
              <label class="cursor-pointer rounded-lg border border-line px-3 py-1.5 font-bold has-[:checked]:border-brand has-[:checked]:bg-brand-soft"><input type="radio" name="rating" value="<?= $i ?>" class="sr-only" <?= $i === 5 ? 'checked' : '' ?>><?= $i ?></label>
              <?php endfor; ?>
            </div></fieldset>
          <div><label for="comment" class="<?= LABEL ?>">Comment <span class="font-normal text-muted">(optional)</span></label>
            <textarea id="comment" name="comment" rows="3" maxlength="500" class="<?= TEXTAREA ?>"></textarea></div>
          <button type="submit" class="<?= BTN_PRIMARY ?>">Post review</button>
        </form>
      <?php else: ?>
        <div class="mt-3 flex items-start gap-3 rounded-xl bg-subtle p-3.5 text-[13px] text-body"><?= icon('clock') ?>Reviews open after the assignment is completed.</div>
      <?php endif; ?>
      <?php if (isset($reviews['FREELANCER'])): ?>
        <p class="mt-3 text-[13px] text-body"><?= e(explode(' ', $a['freelancer_name'])[0]) ?> rated you <?= (int) $reviews['FREELANCER']['rating'] ?>/5<?= $reviews['FREELANCER']['comment'] ? ': "' . e($reviews['FREELANCER']['comment']) . '"' : '' ?></p>
      <?php endif; ?>
    </section>

    <section class="<?= CARD ?> p-5">
      <?php foreach ($disputes as $d): ?>
        <div class="mb-4 border-b border-page pb-4 text-[13px]"><div class="flex items-center gap-2"><?= dispute_badge($d['status']) ?><span class="font-semibold"><?= e(label($d['reason'])) ?></span></div>
          <p class="mt-1 text-body">Raised by <?= e($d['raised_by_name']) ?> on <?= e(date_fmt($d['raised_at'])) ?></p>
          <?php if ($d['resolution']): ?><p class="mt-1">Decision: <?= e($d['resolution']) ?></p><?php endif; ?></div>
      <?php endforeach; ?>
      <details>
        <summary class="flex cursor-pointer items-center justify-between gap-2"><span class="font-display text-[17px] font-bold">Report a problem</span><span class="text-[13px] font-semibold text-brand">Open form</span></summary>
        <form method="post" action="<?= e(url('client/assignment.php?id=' . $id)) ?>" class="mt-4 flex flex-col gap-3">
          <?= csrf_field() ?><input type="hidden" name="action" value="dispute"><input type="hidden" name="assignment_id" value="<?= $id ?>">
          <p class="text-[13px] text-body">An administrator reviews every dispute and replies with a decision.</p>
          <div><label for="reason" class="<?= LABEL ?>">Reason</label>
            <select id="reason" name="reason" class="<?= SELECT ?>"><?php foreach (DISPUTE_REASONS as $k => $t): ?><option value="<?= $k ?>"><?= e($t) ?></option><?php endforeach; ?></select></div>
          <div><label for="description" class="<?= LABEL ?>">What happened?</label>
            <textarea id="description" name="description" rows="3" required class="<?= TEXTAREA ?>"></textarea></div>
          <button type="submit" class="<?= BTN_DANGER ?>">Raise dispute</button>
        </form>
      </details>
    </section>
  </aside>
</div>
<?php require APP_ROOT . '/includes/layout_bottom.php'; ?>
