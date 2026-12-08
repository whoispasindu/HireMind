<?php
/**
 * HireMind — 403.php
 * Purpose : Shown (with HTTP 403) when a signed-in user opens a page for another role.
 *           Included by require_role(); can also be opened directly.
 * Owner   : Area A. AI note: generated with Claude Code (Opus 5.5); reviewed by the team.
 */
declare(strict_types=1);
if (!defined('APP_ROOT')) {
    require __DIR__ . '/includes/bootstrap.php';
    http_response_code(403);
}
$pageTitle = 'Access denied';
$home = current_user() ? home_path_for(current_user()['role']) : 'login.php';
?>
<!doctype html>
<html lang="en">
<head>
<?php require APP_ROOT . '/includes/head.php'; ?>
</head>
<body class="bg-page font-sans text-sm text-ink antialiased">
<main class="mx-auto flex min-h-screen max-w-lg flex-col items-center justify-center gap-4 px-4 text-center">
  <span class="flex size-14 items-center justify-center rounded-2xl bg-rose-100 text-rose-700"><?= icon('alert', 'size-7') ?></span>
  <p class="text-sm font-semibold uppercase tracking-wide text-muted">Error 403</p>
  <h1 class="text-2xl font-extrabold">You don't have access to this page</h1>
  <p class="text-body">This page belongs to a different type of account. Go back to your own dashboard to continue.</p>
  <a href="<?= e(url($home)) ?>" class="<?= BTN_PRIMARY ?>">Go to my dashboard</a>
</main>
</body>
</html>
