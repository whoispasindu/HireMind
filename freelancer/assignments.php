<?php
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';
require APP_ROOT . '/includes/data/proposals.php';
require APP_ROOT . '/includes/data/reports.php';
require APP_ROOT . '/includes/data/accounts.php';

$user = require_role('FREELANCER');
$me = (int) $user['id'];
$db = db();

if (is_post()) {
    csrf_check();
    $assignmentId = (int) post_int('assignment_id');
    $a = fetch_assignment($db, $assignmentId);
    if ($a === null || (int) $a['freelancer_id'] !== $me) {
        not_found('freelancer/assignments.php');
    }
    try {
        switch (post_str('action')) {
            case 'progress':
                $submit = post_str('submit') === '1';
                $progress = max(0, min(100, post_int('progress_percent') ?? 0));
                $error = update_assignment_progress($db, $me, $assignmentId, $progress, $submit);
                flash($error ? 'error' : 'success', $error ?? ($submit ? 'Work submitted. The client has been asked to review and approve it.' : "Progress saved ($progress%)."));
                break;
            case 'review':
                add_review($db, $assignmentId, 'FREELANCER', (int) post_int('rating'), post_str('comment'));
                flash('success', 'Thank you — your review of the client was posted.');
                break;
            case 'dispute':
                $reason = post_str('reason');
                if (!array_key_exists($reason, DISPUTE_REASONS) || post_str('description') === '') {
                    flash('error', 'Please choose a reason and describe the problem.');
                    break;
                }
                raise_dispute($db, $assignmentId, $me, $reason, post_str('description'));
                flash('success', 'Your dispute was sent to the HireMind team.');
                break;
        }
    } catch (PDOException $e) {
        flash('error', db_error_message($e));
    }
    redirect('freelancer/assignments.php#a' . $assignmentId);
}

$assignments = fetch_freelancer_assignments($db, $me);

$pageTitle = 'My assignments';
$activeNav = 'assignments';
require APP_ROOT . '/includes/layout_top.php';
?>
<header>
  <h1 class="<?= H1 ?>">My assignments</h1>
  <p class="mt-1 text-body">Update your progress, submit finished work for approval, and review your clients.</p>
</header>

<?php if ($assignments === []): ?>
  <?= empty_state('brief', 'No assignments yet', 'When a client accepts one of your proposals, the work appears here.', 'Browse projects', url('freelancer/projects.php')) ?>
<?php endif; ?>

<?php foreach ($assignments as $a):
    $id = (int) $a['assignment_id'];
    $open = in_array($a['status'], ['ACTIVE', 'SUBMITTED'], true);
    $reviews = fetch_assignment_reviews($db, $id);
    $disputes = fetch_assignment_disputes($db, $id); ?>
<section id="a<?= $id ?>" class="<?= CARD ?> scroll-mt-6 p-6">
  <div class="flex flex-wrap items-start justify-between gap-3">
    <div class="min-w-0">
      <h2 class="text-lg font-bold"><?= e($a['title']) ?></h2>
      <p class="mt-0.5 text-[13px] text-body"><?= e($a['client_name']) ?> · started <?= e(date_fmt($a['start_date'])) ?> · due <?= e(date_fmt($a['due_date'])) ?>
        <?= $a['completed_at'] ? ' · completed ' . e(date_fmt($a['completed_at'])) : '' ?></p>
    </div>
    <div class="flex gap-1.5"><?= badge($a['status']) ?><?= badge($a['payment_status']) ?></div>
  </div>

  <div class="mt-4 grid gap-4 lg:grid-cols-[minmax(0,1.4fr)_minmax(0,1fr)]">
    <div class="flex flex-col gap-3">
      <?= progress_bar((int) $a['progress_percent']) ?>
      <p class="text-[13px] text-body">Paid <span class="font-semibold text-ink"><?= e(money($a['amount_paid'])) ?></span> of <?= e(money($a['agreed_amount'])) ?>
        · <a href="<?= e(url('freelancer/payments.php')) ?>" class="<?= LINK ?>">payment history</a></p>

      <?php if ($open): ?>
      <form method="post" action="<?= e(url('freelancer/assignments.php')) ?>" class="flex flex-wrap items-end gap-3 rounded-2xl bg-subtle p-4">
        <?= csrf_field() ?><input type="hidden" name="action" value="progress"><input type="hidden" name="assignment_id" value="<?= $id ?>">
        <div><label for="progress<?= $id ?>" class="<?= LABEL ?>">Progress (%)</label>
          <input id="progress<?= $id ?>" name="progress_percent" type="number" min="0" max="100" step="5" value="<?= (int) $a['progress_percent'] ?>" class="<?= INPUT ?> w-28"></div>
        <button type="submit" class="<?= BTN_SECONDARY ?>">Save progress</button>
        <?php if ($a['status'] === 'ACTIVE'): ?>
        <button type="submit" name="submit" value="1" class="<?= BTN_PRIMARY ?>">Submit work for approval</button>
        <?php else: ?>
        <p class="basis-full text-[13px] text-violet-800">Submitted — waiting for the client to approve. Saving progress moves it back to active.</p>
        <?php endif; ?>
      </form>
      <?php endif; ?>

      <?php if ($disputes): ?>
      <div class="rounded-2xl border border-line p-4">
        <p class="text-[13px] font-semibold">Disputes</p>
        <?php foreach ($disputes as $d): ?>
          <p class="mt-2 text-[13px] text-body"><?= dispute_badge($d['status']) ?> <?= e(label($d['reason'])) ?> · raised by <?= e($d['raised_by_name']) ?> on <?= e(date_fmt($d['raised_at'])) ?>
            <?php if ($d['resolution']): ?><br><span class="text-ink">Decision: <?= e($d['resolution']) ?></span><?php endif; ?></p>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
    </div>

    <div class="flex flex-col gap-3">
      <?php if ($a['status'] === 'COMPLETED'): ?>
        <?php if (isset($reviews['CLIENT'])): ?>
          <div class="rounded-2xl bg-brand-soft/50 p-4 text-[13px]"><p class="font-semibold">The client rated you <?= (int) $reviews['CLIENT']['rating'] ?>/5</p>
            <?php if ($reviews['CLIENT']['comment']): ?><p class="mt-1 text-body">"<?= e($reviews['CLIENT']['comment']) ?>"</p><?php endif; ?></div>
        <?php endif; ?>
        <?php if (isset($reviews['FREELANCER'])): ?>
          <div class="rounded-2xl bg-subtle p-4 text-[13px]"><p class="font-semibold">You rated the client <?= (int) $reviews['FREELANCER']['rating'] ?>/5</p>
            <?php if ($reviews['FREELANCER']['comment']): ?><p class="mt-1 text-body">"<?= e($reviews['FREELANCER']['comment']) ?>"</p><?php endif; ?></div>
        <?php else: ?>
          <form method="post" action="<?= e(url('freelancer/assignments.php')) ?>" class="flex flex-col gap-3 rounded-2xl border border-line p-4">
            <?= csrf_field() ?><input type="hidden" name="action" value="review"><input type="hidden" name="assignment_id" value="<?= $id ?>">
            <fieldset><legend class="<?= LABEL ?>">Rate the client</legend>
              <div class="flex gap-1.5">
                <?php for ($i = 1; $i <= 5; $i++): ?>
                <label class="cursor-pointer rounded-lg border border-line px-3 py-1.5 font-bold has-[:checked]:border-brand has-[:checked]:bg-brand-soft"><input type="radio" name="rating" value="<?= $i ?>" class="sr-only" <?= $i === 5 ? 'checked' : '' ?>><?= $i ?></label>
                <?php endfor; ?>
              </div></fieldset>
            <div><label for="comment<?= $id ?>" class="<?= LABEL ?>">Comment <span class="font-normal text-muted">(optional)</span></label>
              <textarea id="comment<?= $id ?>" name="comment" rows="2" maxlength="500" class="<?= TEXTAREA ?>"></textarea></div>
            <button type="submit" class="<?= BTN_PRIMARY ?>">Post review</button>
          </form>
        <?php endif; ?>
      <?php elseif ($open): ?>
        <div class="flex items-start gap-3 rounded-2xl bg-subtle p-4 text-[13px] text-body"><?= icon('clock') ?>You can review the client once they approve the work.</div>
      <?php endif; ?>

      <details class="rounded-2xl border border-line p-4">
        <summary class="cursor-pointer text-[13px] font-semibold text-brand">Report a problem</summary>
        <form method="post" action="<?= e(url('freelancer/assignments.php')) ?>" class="mt-3 flex flex-col gap-3">
          <?= csrf_field() ?><input type="hidden" name="action" value="dispute"><input type="hidden" name="assignment_id" value="<?= $id ?>">
          <div><label for="reason<?= $id ?>" class="<?= LABEL ?>">Reason</label>
            <select id="reason<?= $id ?>" name="reason" class="<?= SELECT ?>"><?php foreach (DISPUTE_REASONS as $k => $t): ?><option value="<?= $k ?>"><?= e($t) ?></option><?php endforeach; ?></select></div>
          <div><label for="desc<?= $id ?>" class="<?= LABEL ?>">What happened?</label>
            <textarea id="desc<?= $id ?>" name="description" rows="3" required class="<?= TEXTAREA ?>"></textarea></div>
          <button type="submit" class="<?= BTN_DANGER ?>">Raise dispute</button>
        </form>
      </details>
    </div>
  </div>
</section>
<?php endforeach; ?>
<?php require APP_ROOT . '/includes/layout_bottom.php'; ?>
