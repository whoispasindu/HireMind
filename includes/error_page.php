<?php
/**
 * HireMind — includes/error_page.php
 * Purpose : Minimal friendly error page (expired form, unexpected error). Uses no database,
 *           so it still works when the database is down.
 * Expects : $message (string).
 * Owner   : Area A. AI note: generated with Claude Code (Opus 5.5); reviewed by the team.
 */
declare(strict_types=1);
$pageTitle = 'Something went wrong';
?>
<!doctype html>
<html lang="en">
<head>
<?php require APP_ROOT . '/includes/head.php'; ?>
</head>
<body class="bg-page font-sans text-sm text-ink antialiased">
<main class="mx-auto flex min-h-screen max-w-lg flex-col items-center justify-center gap-4 px-4 text-center">
  <?= logo_mark('size-12 bg-ink', '#5EEAD4') ?>
  <h1 class="text-2xl font-extrabold">Something went wrong</h1>
  <p class="text-body"><?= e($message ?? 'Please try again.') ?></p>
  <a href="<?= e(url('index.php')) ?>" class="<?= BTN_PRIMARY ?>">Back to HireMind</a>
</main>
</body>
</html>
