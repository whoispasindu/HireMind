<?php

declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';
require APP_ROOT . '/includes/data/projects.php';

$user = require_role('CLIENT');
$me = (int) $user['id'];
$db = db();
$statuses = ['OPEN' => 'Open', 'IN_PROGRESS' => 'In progress', 'COMPLETED' => 'Completed', 'CANCELLED' => 'Cancelled'];

if (is_post()) {
    csrf_check();
    if (cancel_open_project($db, $me, (int) post_int('project_id'))) {
        flash('success', 'The project was cancelled. Pending proposals were declined automatically.');
    } else {
        flash('error', 'Only your own open projects can be cancelled.');
    }
    redirect('client/projects.php');
}

$status = array_key_exists(get_str('status'), $statuses) ? get_str('status') : '';
$q = get_str('q');
$projects = fetch_client_projects($db, $me, 500, $status);
if ($q !== '') {
    $projects = array_values(array_filter($projects, fn($p) => stripos($p['title'], $q) !== false));
}

$pageTitle = 'My projects';
$activeNav = 'projects';
$topAction = '<a href="' . e(url('client/post-project.php')) . '" class="ml-auto shrink-0 ' . BTN_PRIMARY . '">' . icon('plus', 'size-4') . 'Post a project</a>';
require APP_ROOT . '/includes/layout_top.php';
?>
<header>
  <h1 class="<?= H1 ?>">My projects</h1>
  <p class="mt-1 text-body">Open a project to review proposals, or an assignment to track work and pay.</p>
</header>

<nav aria-label="Filter by status" class="flex w-fit flex-wrap gap-1 rounded-full border border-line bg-card p-1">
  <?php foreach (['' => 'All'] + $statuses as $key => $text): ?>
    <a href="<?= e(url('client/projects.php' . ($key !== '' ? '?status=' . $key : ''))) ?>"<?= $status === $key ? ' aria-current="page"' : '' ?>
       class="inline-flex h-10 items-center rounded-full px-4 font-semibold <?= $status === $key ? 'bg-ink text-white' : 'text-body hover:text-ink' ?>"><?= e($text) ?></a>
  <?php endforeach; ?>
</nav>

<?php if ($projects === []): ?>
  <?= empty_state('folder', $status || $q ? 'No projects here' : 'No projects yet', $status || $q ? 'Try another filter.' : 'Describe the AI work you need and freelancers will send proposals.', 'Post a project', url('client/post-project.php')) ?>
<?php else: ?>
<section class="<?= CARD ?>">
  <div class="<?= TABLE_WRAP ?>">
    <table class="<?= TABLE ?> min-w-[760px]">
      <thead><tr class="<?= THEAD_ROW ?>"><th class="<?= TH_FIRST ?>">Project</th><th class="<?= TH ?>">Status</th><th class="<?= TH ?> text-right">Budget</th><th class="<?= TH ?>">Deadline</th><th class="<?= TH ?>">Proposals / freelancer</th><th class="<?= TH_FIRST ?> text-right"><span class="sr-only">Actions</span></th></tr></thead>
      <tbody>
      <?php foreach ($projects as $p): ?>
        <tr class="<?= TR ?>">
          <td class="<?= TD_FIRST ?>"><a href="<?= e(url('client/project.php?id=' . $p['project_id'])) ?>" class="font-semibold hover:text-brand"><?= e($p['title']) ?></a><div class="text-xs text-muted"><?= e($p['service_name']) ?> · posted <?= e(date_fmt($p['posted_at'])) ?></div></td>
          <td class="<?= TD ?>"><?= badge($p['status']) ?></td>
          <td class="<?= TD ?> text-right font-semibold tabular-nums"><?= e(money0($p['budget'])) ?></td>
          <td class="<?= TD ?> text-body"><?= e(date_fmt($p['deadline'])) ?></td>
          <td class="<?= TD ?>"><?php if ($p['freelancer_name']): ?><?= e($p['freelancer_name']) ?><?php elseif ($p['status'] === 'OPEN'): ?><span class="font-semibold"><?= (int) $p['pending_proposals'] ?></span> <span class="text-xs text-muted">pending</span><?php else: ?><span class="text-muted">—</span><?php endif; ?></td>
          <td class="<?= TD_FIRST ?> whitespace-nowrap text-right">
            <?php if ($p['assignment_id']): ?><a href="<?= e(url('client/assignment.php?id=' . $p['assignment_id'])) ?>" class="<?= BTN_LINK ?>">Assignment</a><?php endif; ?>
            <?php if ($p['status'] === 'OPEN'): ?>
              <a href="<?= e(url('client/project.php?id=' . $p['project_id'])) ?>" class="<?= BTN_LINK ?>">Proposals</a>
              <?= post_button(url('client/projects.php'), ['project_id' => $p['project_id']], 'Cancel', BTN_LINK_DANGER, 'Cancel "' . $p['title'] . '"? Pending proposals will be declined. This cannot be undone.') ?>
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
