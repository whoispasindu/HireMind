<?php
/**
 * HireMind — admin/disputes.php  (optional ?id= for one dispute)
 * Purpose : Admin reviews and decides disputes (AD-5): mark under review, resolve or reject with a
 *           written resolution, and optionally cancel the assignment (D-015).
 * DB      : disputes (chk_disputes_resolution needs resolution + resolved_by + resolved_at to close);
 *           cancelling: assignments → trg_assignments_au (project CANCELLED) → trg_projects_au (log).
 * Design  : design/prototype/admin-disputes.html (approved P2).
 * Owner   : Area A. AI note: generated with Claude Code (Opus 5.5); reviewed by the team.
 */
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';
require APP_ROOT . '/includes/data/accounts.php';

$admin = require_role('ADMIN');
$db = db();
$statuses = ['OPEN' => 'Open', 'UNDER_REVIEW' => 'Under review', 'RESOLVED' => 'Resolved', 'REJECTED' => 'Rejected'];
$filter = array_key_exists(get_str('status'), $statuses) ? get_str('status') : '';
$disputes = fetch_disputes($db, $filter);
$selectedId = get_int('id') ?? post_int('dispute_id') ?? ($disputes[0]['dispute_id'] ?? null);
$dispute = $selectedId !== null ? fetch_dispute($db, (int) $selectedId) : null;

if (is_post()) {
    csrf_check();
    if ($dispute === null) {
        not_found('admin/disputes.php');
    }
    $newStatus = post_str('new_status');
    $resolution = post_str('resolution');
    $cancel = post_str('cancel_assignment') === '1' && in_array($dispute['assignment_status'], ['ACTIVE', 'SUBMITTED'], true);
    if (!in_array($dispute['status'], ['OPEN', 'UNDER_REVIEW'], true)) {
        flash('error', 'This dispute is already closed.');
    } elseif (!in_array($newStatus, ['UNDER_REVIEW', 'RESOLVED', 'REJECTED'], true)) {
        flash('error', 'Please choose a new status.');
    } else {
        try {
            resolve_dispute($db, (int) $dispute['dispute_id'], (int) $admin['id'], $newStatus, $resolution, $cancel);
            flash('success', 'Dispute #' . $dispute['dispute_id'] . ' is now ' . strtolower(label($newStatus)) . '.'
                  . ($cancel ? ' The assignment and its project were cancelled.' : ''));
        } catch (PDOException $e) {
            flash('error', db_error_message($e));   // chk_disputes_resolution: "Please write a resolution…"
        }
    }
    redirect('admin/disputes.php?id=' . $dispute['dispute_id'] . ($filter !== '' ? '&status=' . $filter : ''));
}

$counts = array_count_values(array_column(fetch_disputes($db, ''), 'status'));

$pageTitle = 'Disputes';
$activeNav = 'disputes';
require APP_ROOT . '/includes/layout_top.php';
?>
<header>
  <h1 class="<?= H1 ?>">Disputes</h1>
  <p class="mt-1 text-body"><?= (int) ($counts['OPEN'] ?? 0) ?> open · <?= (int) ($counts['UNDER_REVIEW'] ?? 0) ?> under review · <?= (int) ($counts['RESOLVED'] ?? 0) ?> resolved · <?= (int) ($counts['REJECTED'] ?? 0) ?> rejected</p>
</header>

<nav aria-label="Filter by status" class="flex w-fit flex-wrap gap-1 rounded-full border border-line bg-card p-1">
  <?php foreach (['' => 'All'] + $statuses as $key => $text): ?>
    <a href="<?= e(url('admin/disputes.php' . ($key !== '' ? '?status=' . $key : ''))) ?>"<?= $filter === $key ? ' aria-current="page"' : '' ?>
       class="inline-flex h-10 items-center rounded-full px-4 font-semibold <?= $filter === $key ? 'bg-ink text-white' : 'text-body hover:text-ink' ?>"><?= e($text) ?></a>
  <?php endforeach; ?>
</nav>

<?php if ($disputes === []): ?>
  <?= empty_state('flag', 'No disputes here', 'When a client or freelancer reports a problem, it appears in this list.') ?>
<?php else: ?>
<div class="flex flex-wrap items-start gap-6">
  <section class="min-w-0 flex-[1_1_300px] <?= CARD ?> p-2" aria-label="Dispute list">
    <?php foreach ($disputes as $d): $current = $dispute && (int) $d['dispute_id'] === (int) $dispute['dispute_id']; ?>
    <a href="<?= e(url('admin/disputes.php?id=' . $d['dispute_id'] . ($filter !== '' ? '&status=' . $filter : ''))) ?>"<?= $current ? ' aria-current="true"' : '' ?>
       class="flex flex-col gap-1 rounded-2xl p-3.5 <?= $current ? 'bg-brand-soft/50 ring-1 ring-brand-mid' : 'hover:bg-subtle' ?>">
      <span class="flex items-center justify-between gap-2"><span class="font-semibold">#<?= (int) $d['dispute_id'] ?> · <?= e(label($d['reason'])) ?></span><?= dispute_badge($d['status']) ?></span>
      <span class="text-[13px] text-body"><?= e($d['project_title']) ?></span>
      <span class="text-xs text-muted">Raised by the <?= e(strtolower(label($d['raised_by_role']))) ?> · <?= e(date_fmt($d['raised_at'])) ?></span>
    </a>
    <?php endforeach; ?>
  </section>

  <?php if ($dispute !== null): $open = in_array($dispute['status'], ['OPEN', 'UNDER_REVIEW'], true); ?>
  <section class="flex min-w-0 flex-[999_1_520px] flex-col gap-5">
    <div class="<?= CARD ?> p-6">
      <div class="flex flex-wrap items-center gap-2"><?= dispute_badge($dispute['status']) ?><span class="<?= CHIP ?>">Reason: <?= e(label($dispute['reason'])) ?></span></div>
      <h2 class="mt-3 text-xl font-extrabold">Dispute #<?= (int) $dispute['dispute_id'] ?> — <?= e($dispute['project_title']) ?></h2>
      <dl class="mt-4 grid gap-4 border-t border-page pt-4 sm:grid-cols-3">
        <div><dt class="text-xs font-semibold uppercase tracking-wide text-muted">Raised by</dt><dd class="mt-1 font-semibold"><?= e($dispute['raised_by_name']) ?> <span class="font-normal text-muted">(<?= e(strtolower(label($dispute['raised_by_role']))) ?>)</span></dd></div>
        <div><dt class="text-xs font-semibold uppercase tracking-wide text-muted">Client · freelancer</dt><dd class="mt-1 font-semibold"><?= e($dispute['client_name']) ?> · <?= e($dispute['freelancer_name']) ?></dd></div>
        <div><dt class="text-xs font-semibold uppercase tracking-wide text-muted">Assignment</dt><dd class="mt-1 font-semibold"><?= e(label($dispute['assignment_status'])) ?> · <?= (int) $dispute['progress_percent'] ?>% · <?= e(money0($dispute['amount_paid'])) ?> of <?= e(money0($dispute['agreed_amount'])) ?> paid</dd></div>
      </dl>
      <p class="mt-4 max-w-[70ch] whitespace-pre-line rounded-2xl bg-subtle p-4 leading-relaxed text-body"><?= e($dispute['description']) ?></p>
      <p class="mt-3 text-xs text-muted">Raised <?= e(date('j M Y, H:i', strtotime($dispute['raised_at']))) ?> · <a href="<?= e(url('admin/projects.php?id=' . $dispute['project_id'])) ?>" class="<?= LINK ?>">open the project</a></p>
      <?php if (!$open): ?>
        <div class="mt-4 rounded-2xl border border-line p-4"><p class="font-semibold">Decision</p><p class="mt-1 text-body"><?= e($dispute['resolution']) ?></p>
          <p class="mt-2 text-xs text-muted">By <?= e($dispute['resolved_by_name']) ?> on <?= e(date_fmt($dispute['resolved_at'])) ?></p></div>
      <?php endif; ?>
    </div>

    <?php if ($open): ?>
    <form method="post" action="<?= e(url('admin/disputes.php?id=' . $dispute['dispute_id'] . ($filter !== '' ? '&status=' . $filter : ''))) ?>" class="flex flex-col gap-4 <?= CARD ?> p-6">
      <?= csrf_field() ?><input type="hidden" name="dispute_id" value="<?= (int) $dispute['dispute_id'] ?>">
      <h2 class="<?= H2 ?>">Decision</h2>
      <div class="grid gap-4 sm:grid-cols-2">
        <div><label for="new_status" class="<?= LABEL ?>">New status</label>
          <select id="new_status" name="new_status" class="<?= SELECT ?>">
            <?php if ($dispute['status'] === 'OPEN'): ?><option value="UNDER_REVIEW">Under review</option><?php endif; ?>
            <option value="RESOLVED">Resolved</option><option value="REJECTED">Rejected</option>
          </select></div>
      </div>
      <div><label for="resolution" class="<?= LABEL ?>">Resolution <span class="font-normal text-muted">(required to resolve or reject)</span></label>
        <textarea id="resolution" name="resolution" rows="4" class="<?= TEXTAREA ?>"></textarea></div>
      <?php if (in_array($dispute['assignment_status'], ['ACTIVE', 'SUBMITTED'], true)): ?>
      <label class="flex items-start gap-3 rounded-2xl border border-rose-200 bg-rose-50 p-4 text-rose-900">
        <input type="checkbox" name="cancel_assignment" value="1" class="mt-0.5 size-4 accent-[#BE123C]">
        <span><span class="block font-semibold">Cancel the assignment</span><span class="mt-0.5 block text-[13px]">The project will also be cancelled and no further payments can be made. Payments already made stay. This cannot be undone.</span></span>
      </label>
      <?php endif; ?>
      <div class="flex justify-end"><button type="submit" class="<?= BTN_DARK ?>">Save decision</button></div>
    </form>
    <?php endif; ?>
  </section>
  <?php endif; ?>
</div>
<?php endif; ?>
<?php require APP_ROOT . '/includes/layout_bottom.php'; ?>
