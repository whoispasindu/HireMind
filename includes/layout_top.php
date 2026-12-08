<?php
/**
 * HireMind — includes/layout_top.php
 * Purpose : Opens a signed-in page: <head>, the role sidebar, the top bar and flash messages.
 *           Server-side version of the prototype's proto.js shell.
 * Expects : $pageTitle (string), $activeNav (string key of the current menu item),
 *           optional $topAction (HTML for the button at the top right), optional $useCharts.
 * Owner   : Area A (shared). AI note: generated with Claude Code (Opus 5.5); reviewed by the team.
 */
declare(strict_types=1);

$user = current_user();
$role = $user['role'] ?? '';

// Small counters on the freelancer menu (pending proposals, open assignments).
$navCounts = [];
if ($role === 'FREELANCER') {
    $stmt = db()->prepare(
        "SELECT (SELECT COUNT(*) FROM proposals WHERE freelancer_id = :f1 AND status = 'PENDING') AS proposals,
                (SELECT COUNT(*) FROM assignments a JOIN proposals pr ON pr.proposal_id = a.proposal_id
                  WHERE pr.freelancer_id = :f2 AND a.status IN ('ACTIVE', 'SUBMITTED')) AS assignments"
    );
    $stmt->execute([':f1' => $user['id'], ':f2' => $user['id']]);
    $navCounts = $stmt->fetch() ?: [];
}

// [key, label, icon, page path, badge count]
$menus = [
    'FREELANCER' => [
        ['dashboard', 'Dashboard', 'home', 'freelancer/dashboard.php', 0],
        ['projects', 'Browse projects', 'search', 'freelancer/projects.php', 0],
        ['proposals', 'My proposals', 'send', 'freelancer/proposals.php', (int) ($navCounts['proposals'] ?? 0)],
        ['assignments', 'My assignments', 'brief', 'freelancer/assignments.php', (int) ($navCounts['assignments'] ?? 0)],
        ['skills', 'Skills & services', 'star', 'freelancer/skills.php', 0],
        ['payments', 'Payments', 'wallet', 'freelancer/payments.php', 0],
        ['profile', 'Profile', 'user', 'freelancer/profile.php', 0],
    ],
    'CLIENT' => [
        ['dashboard', 'Dashboard', 'home', 'client/dashboard.php', 0],
        ['post', 'Post a project', 'plus', 'client/post-project.php', 0],
        ['projects', 'My projects', 'folder', 'client/projects.php', 0],
        ['payments', 'Payments', 'wallet', 'client/payments.php', 0],
        ['profile', 'Profile', 'user', 'client/profile.php', 0],
    ],
    'ADMIN' => [
        ['dashboard', 'Dashboard', 'home', 'admin/dashboard.php', 0],
        ['users', 'Users', 'users', 'admin/users.php', 0],
        ['catalog', 'Skills & services', 'grid', 'admin/catalog.php', 0],
        ['projects', 'Projects', 'folder', 'admin/projects.php', 0],
        ['payments', 'Payments', 'wallet', 'admin/payments.php', 0],
        ['disputes', 'Disputes', 'flag', 'admin/disputes.php', 0],
        ['profile', 'Profile', 'user', 'profile.php', 0],
    ],
    'MANAGER' => [
        ['dashboard', 'Dashboard', 'home', 'manager/dashboard.php', 0],
        ['reports', 'Reports', 'chart', 'manager/reports.php', 0],
        ['profile', 'Profile', 'user', 'profile.php', 0],
    ],
];
$roleLabel = ['FREELANCER' => 'Freelancer', 'CLIENT' => 'Client', 'ADMIN' => 'Administrator', 'MANAGER' => 'Manager'][$role] ?? '';
// The top search goes to the most useful list for each role.
$searchTarget = ['FREELANCER' => 'freelancer/projects.php', 'CLIENT' => 'client/projects.php', 'ADMIN' => 'admin/users.php'][$role] ?? null;
?>
<!doctype html>
<html lang="en">
<head>
<?php require APP_ROOT . '/includes/head.php'; ?>
</head>
<body class="bg-page font-sans text-sm text-ink antialiased">
<div class="min-h-screen md:flex">
  <aside class="flex flex-col gap-7 bg-ink px-4 py-6 md:sticky md:top-0 md:h-screen md:w-60 md:shrink-0 md:overflow-y-auto">
    <a href="<?= e(url(home_path_for($role))) ?>" class="flex items-center gap-2.5 px-2 text-white">
      <?= logo_mark() ?>
      <span class="font-display text-xl font-extrabold tracking-tight">HireMind</span>
    </a>
    <nav aria-label="<?= e($roleLabel) ?> menu" class="grid grid-cols-2 gap-1 md:flex md:flex-col">
      <?php foreach ($menus[$role] ?? [] as [$key, $text, $iconName, $path, $count]):
          $href = page_url($path);
          $isActive = ($activeNav ?? '') === $key;
          $isReady = $href !== '#'; ?>
        <?php if ($isReady): ?>
        <a href="<?= e($href) ?>"<?= $isActive ? ' aria-current="page"' : '' ?>
           class="flex min-h-11 items-center justify-between rounded-xl px-3 font-medium <?= $isActive ? 'bg-page font-bold text-ink' : 'text-side-text hover:bg-ink-2 hover:text-white' ?>">
          <span class="flex items-center gap-2.5"><?= icon($iconName) ?><?= e($text) ?></span>
          <?php if ($count > 0): ?><span class="rounded-full bg-brand-glow px-2 text-xs font-bold text-ink"><?= $count ?></span><?php endif; ?>
        </a>
        <?php else: /* page arrives in a later phase */ ?>
        <span class="flex min-h-11 cursor-not-allowed items-center justify-between rounded-xl px-3 font-medium text-side-muted/60" title="Coming in a later build phase">
          <span class="flex items-center gap-2.5"><?= icon($iconName) ?><?= e($text) ?></span>
          <span class="text-[10px] font-semibold uppercase tracking-wide">Soon</span>
        </span>
        <?php endif; ?>
      <?php endforeach; ?>
    </nav>
    <div class="mt-auto hidden items-center gap-2.5 px-1.5 md:flex">
      <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-brand font-bold text-white"><?= e(initials($user['name'] ?? '')) ?></span>
      <span class="flex min-w-0 flex-col">
        <span class="truncate font-semibold text-white"><?= e($user['name'] ?? '') ?></span>
        <span class="truncate text-xs text-side-muted"><?= e($roleLabel) ?></span>
      </span>
      <form method="post" action="<?= e(url('logout.php')) ?>" class="ml-auto">
        <?= csrf_field() ?>
        <button type="submit" class="rounded-lg p-2 text-side-muted hover:bg-ink-2 hover:text-white" aria-label="Log out"><?= icon('logout') ?></button>
      </form>
    </div>
  </aside>

  <main class="flex min-w-0 flex-1 flex-col gap-6 px-4 pb-10 pt-6 sm:px-8">
    <div class="flex items-center gap-3">
      <?php if ($searchTarget !== null && page_url($searchTarget) !== '#'): ?>
      <form role="search" method="get" action="<?= e(url($searchTarget)) ?>" class="flex h-11 min-w-0 flex-1 items-center gap-2.5 rounded-full border border-line bg-card px-4 text-muted sm:max-w-sm">
        <?= icon('search') ?>
        <label for="global-search" class="sr-only">Search</label>
        <input id="global-search" name="q" type="search" placeholder="Search" value="<?= e(get_str('q')) ?>" class="min-w-0 flex-1 bg-transparent text-ink outline-none placeholder:text-muted">
      </form>
      <?php else: ?>
      <div class="flex-1"></div>
      <?php endif; ?>
      <form method="post" action="<?= e(url('logout.php')) ?>" class="md:hidden">
        <?= csrf_field() ?>
        <button type="submit" class="<?= BTN_SMALL ?>">Log out</button>
      </form>
      <?= $topAction ?? '' ?>
    </div>
    <?= render_flashes() ?>
