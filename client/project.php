<?php

declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';
require APP_ROOT . '/includes/data/projects.php';
require APP_ROOT . '/includes/data/proposals.php';

$user = require_role('CLIENT');
$me = (int) $user['id'];
$db = db();
$projectId = get_int('id') ?? post_int('project_id') ?? 0;
$project = fetch_project($db, $projectId);
if ($project === null || (int) $project['client_id'] !== $me) {
    not_found('client/projects.php');
}

if (is_post()) {
    csrf_check();
    if (post_str('action') === 'cancel') {
        if (cancel_open_project($db, $me, $projectId)) {
            flash('success', 'The project was cancelled. Pending proposals were declined.');
        } else {
            flash('error', 'Only open projects can be cancelled.');
        }
        redirect('client/project.php?id=' . $projectId);
    }
    $amount = post_money('agreed_amount');
    $start = post_str('start_date');
    $due = post_str('due_date');
    if ($amount === null || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $start) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $due)) {
        flash('error', 'Please enter the agreed amount, start date and due date.');
        redirect('client/project.php?id=' . $projectId);
    }
    try {
        accept_proposal($db, (int) post_int('proposal_id'), $me, $start, $due, $amount);
        flash('success', 'Proposal accepted. The assignment has started and the other proposals were declined.');
        redirect('client/assignment.php?id=' . assignment_id_for_proposal($db, (int) post_int('proposal_id')));
    } catch (PDOException $e) {
        flash('error', db_error_message($e));   
        redirect('client/project.php?id=' . $projectId);
    }
}

$requirements = fetch_project_requirements($db, $projectId);
$skills = fetch_project_skills($db, $projectId);
$proposals = fetch_project_proposals($db, $projectId);
$suggestions = $project['status'] === 'OPEN' ? fetch_suggested_freelancers($db, $projectId) : [];
$pending = count(array_filter($proposals, fn($p) => $p['status'] === 'PENDING'));
$assignmentId = null;
foreach ($proposals as $p) {
    if ($p['status'] === 'ACCEPTED') {
        $assignmentId = assignment_id_for_proposal($db, (int) $p['proposal_id']);
    }
}

$pageTitle = $project['title'];
$activeNav = 'projects';
require APP_ROOT . '/includes/layout_top.php';
?>
<nav aria-label="Breadcrumb" class="text-[13px] text-muted"><a href="<?= e(url('client/projects.php')) ?>" class="<?= LINK ?>">My projects</a> / <?= e($project['title']) ?></nav>

<section class="flex flex-wrap items-start justify-between gap-4 <?= CARD ?> p-6">
  <div class="min-w-0 max-w-2xl">
    <div class="flex flex-wrap items-center gap-2"><?= badge($project['status']) ?><span class="<?= CHIP ?>"><?= e($project['category_name']) ?> · <?= e($project['service_name']) ?></span></div>
    <h1 class="mt-3 <?= H1 ?>"><?= e($project['title']) ?></h1>
    <p class="mt-1 text-body">Posted <?= e(date_fmt($project['posted_at'])) ?> · deadline <?= e(date_fmt($project['deadline'])) ?><?= $skills ? ' · skills: ' . e(implode(', ', array_column($skills, 'skill_name'))) : '' ?></p>
    <details class="mt-3">
      <summary class="cursor-pointer text-[13px] font-semibold text-brand">Show description and <?= count($requirements) ?> requirements</summary>
      <p class="mt-3 whitespace-pre-line text-body"><?= e($project['description']) ?></p>
      <ol class="mt-3 flex flex-col gap-2">
        <?php foreach ($requirements as $r): ?><li class="flex gap-2.5"><span class="font-bold"><?= (int) $r['req_no'] ?>.</span><span class="flex-1"><?= e($r['requirement_text']) ?></span><?= (int) $r['is_mandatory'] === 1 ? badge('REJECTED', 'Must') : badge('CANCELLED', 'Nice to have') ?></li><?php endforeach; ?>
      </ol>
    </details>
  </div>
  <div class="flex flex-col items-end gap-3">
    <div class="flex gap-6">
      <div><p class="text-xs font-semibold uppercase tracking-wide text-muted">Budget</p><p class="mt-1 font-display text-xl font-extrabold tabular-nums"><?= e(money0($project['budget'])) ?></p></div>
      <div><p class="text-xs font-semibold uppercase tracking-wide text-muted">Proposals</p><p class="mt-1 font-display text-xl font-extrabold"><?= (int) $project['proposal_count'] ?></p></div>
    </div>
    <?php if ($assignmentId): ?><a href="<?= e(url('client/assignment.php?id=' . $assignmentId)) ?>" class="<?= BTN_PRIMARY ?>">Open assignment</a><?php endif; ?>
    <?php if ($project['status'] === 'OPEN'): ?>
      <?= post_button(url('client/project.php?id=' . $projectId), ['action' => 'cancel', 'project_id' => $projectId], 'Cancel project', BTN_LINK_DANGER, 'Cancel this project? Pending proposals will be declined. This cannot be undone.') ?>
    <?php endif; ?>
  </div>
</section>

<div class="flex flex-wrap items-start gap-6">
  <section class="flex min-w-0 flex-[999_1_540px] flex-col gap-3.5">
    <h2 class="<?= H2 ?>">Proposals <?php if ($pending): ?><span class="text-sm font-semibold text-muted"><?= $pending ?> pending</span><?php endif; ?></h2>
    <?php if ($proposals === []): ?>
      <?= empty_state('send', 'No proposals yet', 'Freelancers usually respond within a day or two. Suggested freelancers are listed on the right.') ?>
    <?php endif; ?>
    <?php foreach ($proposals as $p):
        $isPending = $p['status'] === 'PENDING' && $project['status'] === 'OPEN';
        $closed = in_array($p['status'], ['REJECTED', 'WITHDRAWN'], true); ?>
    <article class="<?= CARD ?> p-5<?= $closed ? ' opacity-75' : '' ?>">
      <div class="flex flex-wrap items-start justify-between gap-3">
        <div class="flex items-center gap-3"><span class="flex size-11 shrink-0 items-center justify-center rounded-full <?= $p['status'] === 'ACCEPTED' ? 'bg-brand' : 'bg-ink-3' ?> font-bold text-white"><?= e(initials($p['full_name'])) ?></span>
          <div><p class="font-semibold"><?= e($p['full_name']) ?></p><p class="text-xs text-muted"><?= e($p['headline']) ?> · <?= $p['rating'] !== null ? '★ ' . e($p['rating']) . ' (' . (int) $p['reviews_count'] . ')' : 'no reviews yet' ?></p></div></div>
        <div class="flex items-center gap-2"><span class="rounded-full bg-brand-soft px-2.5 py-0.5 text-xs font-bold text-brand-ink"><?= e(rtrim(rtrim($p['match_percent'], '0'), '.')) ?>% match</span><?= badge($p['status'], $p['status'] === 'REJECTED' ? 'Declined' : null) ?></div>
      </div>
      <?php if (!$closed): ?><p class="mt-3 max-w-[70ch] whitespace-pre-line leading-relaxed text-body"><?= e($p['cover_letter']) ?></p><?php endif; ?>
      <div class="mt-4 flex flex-wrap items-center justify-between gap-3 border-t border-page pt-4">
        <div class="flex flex-wrap gap-6 text-[13px]"><span><span class="text-muted">Bid</span> <span class="font-bold tabular-nums"><?= e(money($p['bid_amount'])) ?></span></span><span><span class="text-muted">Time</span> <span class="font-bold"><?= (int) $p['estimated_days'] ?> days</span></span><span class="text-muted">Sent <?= e(date_fmt($p['submitted_at'])) ?></span></div>
        <?php if ($isPending): ?>
        <details class="w-full sm:w-auto">
          <summary class="inline-flex h-10 cursor-pointer items-center rounded-full bg-brand px-5 font-semibold text-white hover:bg-brand-hover">Accept proposal</summary>
          <form method="post" action="<?= e(url('client/project.php?id=' . $projectId)) ?>" class="mt-3 grid gap-3 rounded-2xl bg-subtle p-4 sm:w-[440px] sm:grid-cols-3">
            <?= csrf_field() ?><input type="hidden" name="proposal_id" value="<?= (int) $p['proposal_id'] ?>"><input type="hidden" name="project_id" value="<?= $projectId ?>">
            <div><label for="amt<?= (int) $p['proposal_id'] ?>" class="mb-1 block text-xs font-semibold text-ink-3">Agreed amount</label>
              <input id="amt<?= (int) $p['proposal_id'] ?>" name="agreed_amount" type="number" min="1" step="0.01" required value="<?= e($p['bid_amount']) ?>" class="h-10 w-full rounded-lg border border-line bg-card px-2.5 tabular-nums focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand-soft"></div>
            <div><label for="st<?= (int) $p['proposal_id'] ?>" class="mb-1 block text-xs font-semibold text-ink-3">Start</label>
              <input id="st<?= (int) $p['proposal_id'] ?>" name="start_date" type="date" required value="<?= e(date('Y-m-d')) ?>" class="h-10 w-full rounded-lg border border-line bg-card px-2 focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand-soft"></div>
            <div><label for="du<?= (int) $p['proposal_id'] ?>" class="mb-1 block text-xs font-semibold text-ink-3">Due</label>
              <input id="du<?= (int) $p['proposal_id'] ?>" name="due_date" type="date" required value="<?= e(date('Y-m-d', strtotime('+' . (int) $p['estimated_days'] . ' days'))) ?>" class="h-10 w-full rounded-lg border border-line bg-card px-2 focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand-soft"></div>
            <p class="text-xs text-body sm:col-span-3"><?= $pending > 1 ? 'The other ' . ($pending - 1) . ' pending ' . ($pending - 1 === 1 ? 'proposal' : 'proposals') . ' will be declined automatically.' : 'The project moves to "in progress".' ?></p>
            <button type="submit" class="<?= BTN_DARK ?> h-10 sm:col-span-3">Confirm and start the assignment</button>
          </form>
        </details>
        <?php endif; ?>
      </div>
    </article>
    <?php endforeach; ?>
  </section>

  <?php if ($project['status'] === 'OPEN'): ?>
  <aside class="min-w-0 flex-[1_1_300px] <?= CARD ?> p-5">
    <h2 class="<?= H2 ?>">Suggested freelancers</h2>
    <p class="mt-1 text-[13px] text-body">Ranked by skill match, then rating.</p>
    <?php if ($suggestions === []): ?><p class="mt-4 text-[13px] text-body">No freelancers have these skills yet.</p><?php endif; ?>
    <ol class="mt-4 flex flex-col gap-4">
      <?php foreach ($suggestions as $s): $pct = (int) round((float) $s['match_percent']); ?>
      <li><div class="flex items-center justify-between gap-2"><span class="font-semibold"><?= e($s['full_name']) ?></span><span class="text-[13px] font-bold tabular-nums"><?= $pct ?>%</span></div>
        <div class="mt-1.5 h-1.5 rounded-full bg-page"><div class="h-1.5 rounded-full bg-brand" style="width: <?= $pct ?>%"></div></div>
        <p class="mt-1 text-xs text-muted"><?= $s['rating'] !== null ? '★ ' . e($s['rating']) : 'No reviews yet' ?> · <?= e(label($s['availability'])) ?><?= (int) $s['has_proposed'] === 1 ? ' · <span class="font-semibold text-brand">has sent a proposal</span>' : '' ?></p></li>
      <?php endforeach; ?>
    </ol>
  </aside>
  <?php endif; ?>
</div>
<?php require APP_ROOT . '/includes/layout_bottom.php'; ?>
