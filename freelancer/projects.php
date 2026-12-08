<?php
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';
require APP_ROOT . '/includes/data/projects.php';
require APP_ROOT . '/includes/data/catalog.php';

$user = require_role('FREELANCER');
$db = db();
$perPage = 10;

$filters = [
    'q'        => get_str('q'),
    'category' => get_int('category'),
    'skill'    => get_int('skill'),
    'budget'   => array_key_exists(get_str('budget'), BUDGET_BANDS) ? get_str('budget') : '',
    'sort'     => array_key_exists(get_str('sort'), PROJECT_SORTS) ? get_str('sort') : 'match',
];
$page = max(1, get_int('page') ?? 1);
$result = fetch_open_projects($db, $filters, (int) $user['id'], $perPage, ($page - 1) * $perPage);
$rows = $result['rows'];
$total = $result['total'];
$pages = max(1, (int) ceil($total / $perPage));
$skillsByProject = fetch_skill_names_for_projects($db, array_column($rows, 'project_id'));
$categories = fetch_categories($db);
$skillGroups = group_by_category(fetch_skills($db));
$filtered = $filters['q'] !== '' || $filters['category'] !== null || $filters['skill'] !== null || $filters['budget'] !== '';

function browse_url(array $filters, array $change): string
{
    return url('freelancer/projects.php?' . http_build_query(array_filter($change + $filters, fn($v) => $v !== null && $v !== '')));
}

$pageTitle = 'Browse projects';
$activeNav = 'projects';
require APP_ROOT . '/includes/layout_top.php';
?>
<header>
  <h1 class="<?= H1 ?>">Browse open projects</h1>
  <p class="mt-1 text-body"><?= $total ?> open <?= $total === 1 ? 'project' : 'projects' ?><?= $filtered ? ' match your filters' : '' ?> · only projects whose deadline has not passed.</p>
</header>

<form method="get" action="<?= e(url('freelancer/projects.php')) ?>" class="grid gap-3 <?= CARD ?> p-4 sm:grid-cols-2 lg:grid-cols-[minmax(0,1.6fr)_repeat(4,minmax(0,1fr))_auto]">
  <div><label for="q" class="<?= LABEL ?>">Keyword</label>
    <input id="q" name="q" type="search" value="<?= e($filters['q']) ?>" placeholder="e.g. chatbot, forecasting" class="<?= INPUT ?>"></div>
  <div><label for="category" class="<?= LABEL ?>">Category</label>
    <select id="category" name="category" class="<?= SELECT ?>">
      <option value="">All categories</option>
      <?php foreach ($categories as $c): ?><option value="<?= (int) $c['category_id'] ?>" <?= $filters['category'] === (int) $c['category_id'] ? 'selected' : '' ?>><?= e($c['category_name']) ?></option><?php endforeach; ?>
    </select></div>
  <div><label for="skill" class="<?= LABEL ?>">Skill</label>
    <select id="skill" name="skill" class="<?= SELECT ?>">
      <option value="">Any skill</option>
      <?php foreach ($skillGroups as $group => $list): ?>
        <optgroup label="<?= e($group) ?>"><?php foreach ($list as $s): ?><option value="<?= (int) $s['skill_id'] ?>" <?= $filters['skill'] === (int) $s['skill_id'] ? 'selected' : '' ?>><?= e($s['skill_name']) ?></option><?php endforeach; ?></optgroup>
      <?php endforeach; ?>
    </select></div>
  <div><label for="budget" class="<?= LABEL ?>">Budget</label>
    <select id="budget" name="budget" class="<?= SELECT ?>">
      <option value="">Any budget</option>
      <?php foreach (BUDGET_BANDS as $key => [$text]): ?><option value="<?= $key ?>" <?= $filters['budget'] === $key ? 'selected' : '' ?>><?= e($text) ?></option><?php endforeach; ?>
    </select></div>
  <div><label for="sort" class="<?= LABEL ?>">Sort by</label>
    <select id="sort" name="sort" class="<?= SELECT ?>">
      <?php foreach (PROJECT_SORTS as $key => [$text]): ?><option value="<?= $key ?>" <?= $filters['sort'] === $key ? 'selected' : '' ?>><?= e($text) ?></option><?php endforeach; ?>
    </select></div>
  <div class="flex items-end gap-2">
    <button type="submit" class="<?= BTN_PRIMARY ?>">Filter</button>
    <?php if ($filtered): ?><a href="<?= e(url('freelancer/projects.php')) ?>" class="inline-flex h-11 items-center px-2 font-semibold text-body hover:text-ink">Reset</a><?php endif; ?>
  </div>
</form>

<?php if ($rows === []): ?>
  <?= empty_state('search', 'No open projects match', $filtered ? 'Try fewer filters or a different keyword.' : 'There are no open projects right now. Check back soon.') ?>
<?php else: ?>
<div class="flex flex-col gap-3.5">
  <?php foreach ($rows as $p):
      $match = (float) $p['match_percent'];
      $matchClass = $match >= 75 ? 'bg-brand-soft text-brand-ink' : ($match > 0 ? 'bg-amber-100 text-amber-800' : 'bg-page text-body'); ?>
  <article class="flex flex-wrap gap-5 <?= CARD ?> p-5 hover:border-brand-mid">
    <div class="min-w-0 flex-[999_1_420px]">
      <div class="flex flex-wrap items-center gap-2"><span class="<?= CHIP ?>"><?= e($p['category_name']) ?></span><span class="text-xs text-muted"><?= e($p['service_name']) ?> · <?= e($p['client_name']) ?></span></div>
      <h2 class="mt-2 text-lg font-bold"><a href="<?= e(url('freelancer/project.php?id=' . $p['project_id'])) ?>" class="hover:text-brand"><?= e($p['title']) ?></a></h2>
      <p class="mt-1 line-clamp-2 text-body"><?= e($p['description']) ?></p>
      <div class="mt-3 flex flex-wrap gap-1.5"><?php foreach ($skillsByProject[(int) $p['project_id']] ?? [] as $skill): ?><span class="<?= SKILL_TAG ?>"><?= e($skill) ?></span><?php endforeach; ?></div>
    </div>
    <div class="flex flex-[1_1_180px] flex-col items-start gap-1 sm:items-end">
      <span class="font-display text-xl font-extrabold tabular-nums"><?= e(money0($p['budget'])) ?></span>
      <span class="text-[13px] text-body">Deadline <?= e(date_fmt($p['deadline'])) ?> · <?= (int) $p['days_left'] ?> days left</span>
      <span class="text-[13px] text-body"><?= (int) $p['proposal_count'] ?> <?= (int) $p['proposal_count'] === 1 ? 'proposal' : 'proposals' ?></span>
      <span class="mt-1 rounded-full px-2.5 py-0.5 text-xs font-bold <?= $matchClass ?>"><?= e(rtrim(rtrim($p['match_percent'], '0'), '.')) ?>% skill match</span>
    </div>
  </article>
  <?php endforeach; ?>
</div>

<nav aria-label="Pagination" class="flex flex-wrap items-center justify-between gap-3 text-body">
  <span>Showing <?= ($page - 1) * $perPage + 1 ?>–<?= min($page * $perPage, $total) ?> of <?= $total ?></span>
  <span class="flex gap-2">
    <?php if ($page > 1): ?><a href="<?= e(browse_url($filters, ['page' => $page - 1])) ?>" class="<?= BTN_SMALL ?>">Previous</a><?php endif; ?>
    <?php if ($page < $pages): ?><a href="<?= e(browse_url($filters, ['page' => $page + 1])) ?>" class="<?= BTN_SMALL ?>">Next</a><?php endif; ?>
  </span>
</nav>
<?php endif; ?>
<?php require APP_ROOT . '/includes/layout_bottom.php'; ?>
