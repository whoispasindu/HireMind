<?php
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';
require APP_ROOT . '/includes/data/projects.php';
require APP_ROOT . '/includes/data/proposals.php';

$user = require_role('FREELANCER');
$me = (int) $user['id'];
$db = db();
$projectId = get_int('id') ?? post_int('project_id') ?? 0;
$project = fetch_project($db, $projectId);
if ($project === null) {
    not_found('freelancer/projects.php');
}

if (is_post()) {
    csrf_check();
    $bid = post_money('bid_amount');
    $days = post_int('estimated_days');
    $letter = post_str('cover_letter');
    if ($bid === null || $days === null || $letter === '') {
        flash('error', 'Please enter your bid, the number of days and a cover letter.');
    } else {
        try {
            submit_proposal($db, $me, $projectId, $bid, $days, $letter);
            flash('success', 'Your proposal was sent. The client will see it straight away.');
        } catch (PDOException $e) {
            flash('error', db_error_message($e));   // trigger and UNIQUE messages
        }
    }
    remember_input($_POST);
    redirect('freelancer/project.php?id=' . $projectId);
}

$requirements = fetch_project_requirements($db, $projectId);
$skills = fetch_project_skills($db, $projectId, $me);
$held = count(array_filter($skills, fn($s) => $s['proficiency'] !== null));
$matchPercent = $skills === [] ? 100 : (int) round($held * 100 / count($skills));
$mine = fetch_freelancer_proposal_for_project($db, $me, $projectId);
$canPropose = $mine === null && $project['status'] === 'OPEN' && (int) $project['days_left'] >= 0;

$pageTitle = $project['title'];
$activeNav = 'projects';
require APP_ROOT . '/includes/layout_top.php';
?>
<nav aria-label="Breadcrumb" class="text-[13px] text-muted"><a href="<?= e(url('freelancer/projects.php')) ?>" class="<?= LINK ?>">Browse projects</a> / <?= e($project['title']) ?></nav>

<div class="flex flex-wrap items-start gap-6">
  <section class="min-w-0 flex-[999_1_520px] <?= CARD ?> p-6">
    <div class="flex flex-wrap items-center gap-2"><?= badge($project['status']) ?><span class="<?= CHIP ?>"><?= e($project['category_name']) ?> · <?= e($project['service_name']) ?></span></div>
    <h1 class="mt-3 <?= H1 ?>"><?= e($project['title']) ?></h1>
    <p class="mt-1 text-body">Posted by <span class="font-semibold text-ink"><?= e($project['client_name']) ?></span> on <?= e(date_fmt($project['posted_at'])) ?>
      <?php if ($project['client_rating'] !== null): ?> · client rating <?= e($project['client_rating']) ?> ★<?php endif; ?></p>
    <dl class="mt-5 grid grid-cols-2 gap-4 border-t border-page pt-5 sm:grid-cols-4">
      <div><dt class="text-xs font-semibold uppercase tracking-wide text-muted">Budget</dt><dd class="mt-1 font-display text-lg font-extrabold tabular-nums"><?= e(money0($project['budget'])) ?></dd></div>
      <div><dt class="text-xs font-semibold uppercase tracking-wide text-muted">Deadline</dt><dd class="mt-1 font-semibold"><?= e(date_fmt($project['deadline'])) ?></dd></div>
      <div><dt class="text-xs font-semibold uppercase tracking-wide text-muted">Time left</dt><dd class="mt-1 font-semibold"><?= (int) $project['days_left'] >= 0 ? (int) $project['days_left'] . ' days' : 'Passed' ?></dd></div>
      <div><dt class="text-xs font-semibold uppercase tracking-wide text-muted">Proposals</dt><dd class="mt-1 font-semibold"><?= (int) $project['proposal_count'] ?></dd></div>
    </dl>
    <h2 class="mt-6 <?= H2 ?>">About the project</h2>
    <p class="mt-2 max-w-[65ch] whitespace-pre-line leading-relaxed text-body"><?= e($project['description']) ?></p>
    <h2 class="mt-6 <?= H2 ?>">Requirements</h2>
    <?php if ($requirements === []): ?><p class="mt-2 text-body">No numbered requirements were given.</p><?php endif; ?>
    <ol class="mt-3 flex flex-col gap-2.5">
      <?php foreach ($requirements as $r): ?>
      <li class="flex gap-3"><span class="flex size-6 shrink-0 items-center justify-center rounded-full bg-ink text-xs font-bold text-white"><?= (int) $r['req_no'] ?></span><span class="flex-1"><?= e($r['requirement_text']) ?></span>
        <?= (int) $r['is_mandatory'] === 1 ? badge('REJECTED', 'Must') : badge('CANCELLED', 'Nice to have') ?></li>
      <?php endforeach; ?>
    </ol>
  </section>

  <aside class="flex min-w-0 flex-[1_1_320px] flex-col gap-5">
    <section class="<?= CARD_DARK ?> p-5">
      <h2 class="text-[17px] font-bold text-white">Your skill match</h2>
      <p class="mt-1 font-display text-4xl font-extrabold text-white"><?= $matchPercent ?>%</p>
      <div class="mt-2 h-2 rounded-full bg-ink-3"><div class="h-2 rounded-full bg-brand-glow" style="width: <?= $matchPercent ?>%"></div></div>
      <ul class="mt-4 flex flex-col gap-2 text-[13px]">
        <?php foreach ($skills as $s): ?>
          <?php if ($s['proficiency'] !== null): ?>
          <li class="flex items-center gap-2"><span class="text-brand-glow"><?= icon('check', 'size-4') ?></span><?= e($s['skill_name']) ?> <span class="text-side-muted">· you: <?= e(label($s['proficiency'])) ?></span></li>
          <?php else: ?>
          <li class="flex items-center gap-2 text-side-muted"><?= icon('x', 'size-4') ?><?= e($s['skill_name']) ?> <span>· not on your profile</span></li>
          <?php endif; ?>
        <?php endforeach; ?>
        <?php if ($skills === []): ?><li>No specific skills required.</li><?php endif; ?>
      </ul>
    </section>

    <section class="<?= CARD ?> p-5">
      <?php if ($mine !== null): ?>
        <h2 class="<?= H2 ?>">Your proposal</h2>
        <div class="mt-3 flex flex-wrap items-center gap-2"><?= badge($mine['status']) ?><span class="text-[13px] text-body">sent <?= e(date_fmt($mine['submitted_at'])) ?></span></div>
        <p class="mt-3 text-[13px]"><span class="text-muted">Bid</span> <span class="font-bold tabular-nums"><?= e(money($mine['bid_amount'])) ?></span> · <span class="text-muted">Time</span> <span class="font-bold"><?= (int) $mine['estimated_days'] ?> days</span></p>
        <p class="mt-2 whitespace-pre-line text-body"><?= e($mine['cover_letter']) ?></p>
        <a href="<?= e(url('freelancer/proposals.php')) ?>" class="mt-4 inline-block text-[13px] <?= LINK ?>">Manage my proposals</a>
      <?php elseif ($canPropose): ?>
        <h2 class="<?= H2 ?>">Send a proposal</h2>
        <p class="mt-1 text-[13px] text-body">One proposal per project. You can withdraw it while it is pending.</p>
        <form method="post" action="<?= e(url('freelancer/project.php?id=' . $projectId)) ?>" class="mt-4 flex flex-col gap-4">
          <?= csrf_field() ?><input type="hidden" name="project_id" value="<?= $projectId ?>">
          <div class="grid grid-cols-2 gap-3">
            <div><label for="bid_amount" class="<?= LABEL ?>">Your bid (USD)</label>
              <input id="bid_amount" name="bid_amount" type="number" min="1" step="0.01" required value="<?= e(old('bid_amount', $project['budget'])) ?>" class="<?= INPUT ?> tabular-nums"></div>
            <div><label for="estimated_days" class="<?= LABEL ?>">Days needed</label>
              <input id="estimated_days" name="estimated_days" type="number" min="1" required value="<?= e(old('estimated_days')) ?>" class="<?= INPUT ?>"></div>
          </div>
          <div><label for="cover_letter" class="<?= LABEL ?>">Cover letter</label>
            <textarea id="cover_letter" name="cover_letter" rows="6" required placeholder="Why are you a good fit? How will you approach the work?" class="<?= TEXTAREA ?>"><?= e(old('cover_letter')) ?></textarea></div>
          <button type="submit" class="<?= BTN_PRIMARY ?>">Send proposal</button>
        </form>
      <?php else: ?>
        <h2 class="<?= H2 ?>">Proposals closed</h2>
        <p class="mt-2 text-body">This project is no longer accepting proposals.</p>
      <?php endif; ?>
    </section>
  </aside>
</div>
<?php require APP_ROOT . '/includes/layout_bottom.php'; ?>
