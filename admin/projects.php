<?php
/**
 * HireMind — admin/projects.php  (optional ?id= for one project)
 * Purpose : Admin monitors projects and their proposals (AD-3): list with status filter and search;
 *           the detail view shows every proposal and the status history (audit trail).
 * DB      : projects, proposals (+ fn_freelancer_rating, fn_skill_match_percent), project_status_log
 *           (written only by trg_projects_au).
 * Owner   : Area B (projects) · C (proposals). AI note: generated with Claude Code (Opus 5.5); reviewed by the team.
 */
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';
require APP_ROOT . '/includes/data/projects.php';
require APP_ROOT . '/includes/data/proposals.php';

require_role('ADMIN');
$db = db();
$statuses = ['OPEN' => 'Open', 'IN_PROGRESS' => 'In progress', 'COMPLETED' => 'Completed', 'CANCELLED' => 'Cancelled'];
$projectId = get_int('id');

if ($projectId !== null) {
    $project = fetch_project($db, $projectId);
    if ($project === null) {
        not_found('admin/projects.php');
    }
    $proposals = fetch_project_proposals($db, $projectId);
    $log = fetch_project_status_log($db, $projectId);
    $requirements = fetch_project_requirements($db, $projectId);
    $skills = fetch_project_skills($db, $projectId);
} else {
    $status = array_key_exists(get_str('status'), $statuses) ? get_str('status') : '';
    $q = get_str('q');
    $projects = fetch_all_projects($db, $q, $status);
    $counts = count_projects_by_status($db);
}

$pageTitle = $projectId !== null ? $project['title'] : 'Projects';
$activeNav = 'projects';
require APP_ROOT . '/includes/layout_top.php';
?>
<?php if ($projectId === null): ?>
<header>
  <h1 class="<?= H1 ?>">Projects</h1>
  <p class="mt-1 text-body">Every project on HireMind with its proposals and latest status change.</p>
</header>

<section aria-label="Projects by status" class="grid grid-cols-[repeat(auto-fit,minmax(150px,1fr))] gap-4">
  <?php foreach ($statuses as $key => $text): ?><?= stat_card($text, (string) $counts[$key]) ?><?php endforeach; ?>
</section>

<section class="<?= CARD ?>">
  <form method="get" action="<?= e(url('admin/projects.php')) ?>" class="flex flex-wrap items-end gap-3 border-b border-line p-4">
    <div class="min-w-[200px] flex-1"><label for="pq" class="<?= LABEL ?>">Search title or client</label><input id="pq" name="q" type="search" value="<?= e($q) ?>" class="<?= INPUT ?>"></div>
    <div><label for="pst" class="<?= LABEL ?>">Status</label>
      <select id="pst" name="status" class="<?= SELECT ?> w-auto"><option value="">All statuses</option>
        <?php foreach ($statuses as $key => $text): ?><option value="<?= $key ?>" <?= $status === $key ? 'selected' : '' ?>><?= e($text) ?></option><?php endforeach; ?></select></div>
    <button type="submit" class="<?= BTN_PRIMARY ?>">Filter</button>
    <?php if ($q !== '' || $status !== ''): ?><a href="<?= e(url('admin/projects.php')) ?>" class="inline-flex h-11 items-center px-2 font-semibold text-body hover:text-ink">Reset</a><?php endif; ?>
  </form>
  <?php if ($projects === []): ?>
    <div class="p-4"><?= empty_state('folder', 'No projects found', 'Try another search or status.') ?></div>
  <?php else: ?>
  <div class="<?= TABLE_WRAP ?>">
    <table class="<?= TABLE ?> min-w-[860px]">
      <thead><tr class="<?= THEAD_ROW ?>"><th class="<?= TH_FIRST ?>">Project</th><th class="<?= TH ?>">Client</th><th class="<?= TH ?>">Status</th><th class="<?= TH ?> text-right">Budget</th><th class="<?= TH ?>">Proposals</th><th class="<?= TH ?>">Freelancer</th><th class="<?= TH_FIRST ?>">Last change</th></tr></thead>
      <tbody>
      <?php foreach ($projects as $p): ?>
        <tr class="<?= TR ?>">
          <td class="<?= TD_FIRST ?>"><a href="<?= e(url('admin/projects.php?id=' . $p['project_id'])) ?>" class="font-semibold hover:text-brand"><?= e($p['title']) ?></a><div class="text-xs text-muted"><?= e($p['service_name']) ?> · posted <?= e(date_fmt($p['posted_at'])) ?></div></td>
          <td class="<?= TD ?>"><?= e($p['client_name']) ?></td>
          <td class="<?= TD ?>"><?= badge($p['status']) ?></td>
          <td class="<?= TD ?> text-right font-semibold tabular-nums"><?= e(money0($p['budget'])) ?></td>
          <td class="<?= TD ?>"><?= (int) $p['proposals_total'] ?><?= (int) $p['proposals_pending'] ? ' <span class="text-xs text-muted">(' . (int) $p['proposals_pending'] . ' pending)</span>' : '' ?></td>
          <td class="<?= TD ?>"><?= $p['freelancer_name'] ? e($p['freelancer_name']) : '<span class="text-muted">—</span>' ?></td>
          <td class="<?= TD_FIRST ?> text-body"><?= e(date_fmt($p['last_change'])) ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php endif; ?>
</section>

<?php else: ?>
<nav aria-label="Breadcrumb" class="text-[13px] text-muted"><a href="<?= e(url('admin/projects.php')) ?>" class="<?= LINK ?>">Projects</a> / <?= e($project['title']) ?></nav>
<section class="<?= CARD ?> p-6">
  <div class="flex flex-wrap items-center gap-2"><?= badge($project['status']) ?><span class="<?= CHIP ?>"><?= e($project['category_name']) ?> · <?= e($project['service_name']) ?></span></div>
  <h1 class="mt-3 <?= H1 ?>"><?= e($project['title']) ?></h1>
  <p class="mt-1 text-body"><?= e($project['client_name']) ?> · budget <?= e(money0($project['budget'])) ?> · posted <?= e(date_fmt($project['posted_at'])) ?> · deadline <?= e(date_fmt($project['deadline'])) ?></p>
  <p class="mt-3 max-w-[70ch] whitespace-pre-line text-body"><?= e($project['description']) ?></p>
  <p class="mt-3 text-[13px] text-body"><span class="font-semibold text-ink">Skills:</span> <?= e(implode(', ', array_column($skills, 'skill_name')) ?: '—') ?>
    · <span class="font-semibold text-ink">Requirements:</span> <?= count($requirements) ?></p>
</section>

<div class="flex flex-wrap items-start gap-6">
  <section class="min-w-0 flex-[999_1_520px] <?= CARD ?>">
    <div class="px-6 py-4"><h2 class="<?= H2 ?>">Proposals (<?= count($proposals) ?>)</h2></div>
    <?php if ($proposals === []): ?><div class="px-4 pb-4"><?= empty_state('send', 'No proposals', 'No freelancer has proposed yet.') ?></div><?php else: ?>
    <div class="<?= TABLE_WRAP ?>">
      <table class="<?= TABLE ?>">
        <thead><tr class="<?= THEAD_ROW ?>"><th class="<?= TH_FIRST ?>">Freelancer</th><th class="<?= TH ?> text-right">Bid</th><th class="<?= TH ?>">Days</th><th class="<?= TH ?>">Match</th><th class="<?= TH ?>">Sent</th><th class="<?= TH_FIRST ?>">Status</th></tr></thead>
        <tbody>
        <?php foreach ($proposals as $p): ?>
          <tr class="<?= TR ?>"><td class="<?= TD_FIRST ?>"><span class="font-semibold"><?= e($p['full_name']) ?></span><div class="text-xs text-muted"><?= $p['rating'] !== null ? '★ ' . e($p['rating']) : 'no reviews' ?><?= $p['account_status'] === 'SUSPENDED' ? ' · suspended' : '' ?></div></td>
            <td class="<?= TD ?> text-right tabular-nums"><?= e(money($p['bid_amount'])) ?></td><td class="<?= TD ?>"><?= (int) $p['estimated_days'] ?></td>
            <td class="<?= TD ?> tabular-nums"><?= e(rtrim(rtrim($p['match_percent'], '0'), '.')) ?>%</td><td class="<?= TD ?> text-body"><?= e(date_fmt($p['submitted_at'])) ?></td><td class="<?= TD_FIRST ?>"><?= badge($p['status']) ?></td></tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php endif; ?>
  </section>

  <section class="min-w-0 flex-[1_1_280px] <?= CARD ?> p-5">
    <h2 class="<?= H2 ?>">Status history</h2>
    <p class="mt-1 text-[13px] text-body">Written automatically by the database (trg_projects_au).</p>
    <ol class="mt-4 flex flex-col gap-3 border-l-2 border-line pl-4">
      <li class="text-[13px]"><span class="font-semibold">Posted</span> as <?= badge('OPEN') ?><br><span class="text-muted"><?= e(date_fmt($project['posted_at'])) ?></span></li>
      <?php foreach ($log as $entry): ?>
      <li class="text-[13px]"><?= badge($entry['old_status']) ?> → <?= badge($entry['new_status']) ?><br><span class="text-muted"><?= e(date('j M Y, H:i', strtotime($entry['changed_at']))) ?></span></li>
      <?php endforeach; ?>
    </ol>
  </section>
</div>
<?php endif; ?>
<?php require APP_ROOT . '/includes/layout_bottom.php'; ?>
