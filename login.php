<?php
/**
 * HireMind — login.php
 * Purpose : Sign in with email and password. Suspended accounts are refused.
 * DB      : users (password_verify against password_hash).
 * Design  : design/prototype/login.html (approved P2).
 * Owner   : Area A. AI note: generated with Claude Code (Opus 5.5); reviewed by the team.
 */
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/data/accounts.php';

if (current_user() !== null) {
    redirect(home_path_for(current_user()['role']));
}

if (is_post()) {
    csrf_check();
    $email = post_str('email');
    $user = find_user_by_email(db(), $email);

    // Same message for "no such email" and "wrong password", so attackers cannot test which emails exist.
    if ($user === null || !password_verify((string) ($_POST['password'] ?? ''), $user['password_hash'])) {
        remember_input(['email' => $email]);
        flash('error', 'The email or password is incorrect. Please try again.');
        redirect('login.php');
    }
    if ($user['account_status'] !== 'ACTIVE') {
        remember_input(['email' => $email]);
        flash('error', 'This account is suspended. Please contact the HireMind team.');
        redirect('login.php');
    }

    login_user($user);
    redirect(home_path_for($user['role']));
}

$pageTitle = 'Sign in';
?>
<!doctype html>
<html lang="en">
<head>
<?php require __DIR__ . '/includes/head.php'; ?>
</head>
<body class="bg-page font-sans text-sm text-ink antialiased">
<div class="grid min-h-screen lg:grid-cols-[minmax(0,1fr)_minmax(0,1.1fr)]">
  <section class="relative hidden overflow-hidden bg-ink px-12 py-12 text-side-text lg:flex lg:flex-col">
    <svg class="pointer-events-none absolute -bottom-24 -right-24" width="460" height="460" viewBox="0 0 460 460" aria-hidden="true"><circle cx="260" cy="240" r="200" fill="#134E4A"/><circle cx="120" cy="360" r="90" fill="#1E293B"/></svg>
    <div class="relative flex items-center gap-2.5 text-white">
      <?= logo_mark('size-10 bg-brand-glow') ?>
      <span class="font-display text-2xl font-extrabold tracking-tight">HireMind</span>
    </div>
    <div class="relative mt-auto max-w-md">
      <h1 class="text-4xl font-extrabold leading-tight text-white">Where AI projects meet the people who can build them.</h1>
      <p class="mt-4 text-base leading-relaxed">Post a machine learning, NLP or computer vision project, compare proposals from skilled freelancers, and pay in stages as the work is delivered.</p>
      <ul class="mt-8 flex flex-col gap-3">
        <?php foreach (['Freelancers matched to your required skills', 'Milestone payments with a clear platform fee', 'Two-way reviews after every completed job'] as $point): ?>
        <li class="flex items-center gap-3"><span class="flex size-8 items-center justify-center rounded-lg bg-ink-2 text-brand-glow"><?= icon('check', 'size-4') ?></span><?= e($point) ?></li>
        <?php endforeach; ?>
      </ul>
    </div>
  </section>

  <main class="flex items-center justify-center px-4 py-12 sm:px-8">
    <div class="w-full max-w-md">
      <div class="mb-8 flex items-center gap-2.5 lg:hidden">
        <?= logo_mark('size-9 bg-ink', '#5EEAD4') ?>
        <span class="font-display text-xl font-extrabold">HireMind</span>
      </div>
      <h2 class="text-3xl font-extrabold">Welcome back</h2>
      <p class="mt-2 text-body">Sign in to manage your projects, proposals and payments.</p>

      <div class="mt-6"><?= render_flashes() ?></div>

      <form method="post" action="<?= e(url('login.php')) ?>" class="mt-6 flex flex-col gap-4" novalidate>
        <?= csrf_field() ?>
        <div>
          <label for="email" class="<?= LABEL ?>">Email</label>
          <input id="email" name="email" type="email" autocomplete="email" required value="<?= e(old('email')) ?>" class="<?= INPUT ?>">
        </div>
        <div>
          <label for="password" class="<?= LABEL ?>">Password</label>
          <input id="password" name="password" type="password" autocomplete="current-password" required class="<?= INPUT ?>">
        </div>
        <button type="submit" class="<?= BTN_PRIMARY ?>">Sign in</button>
      </form>
      <p class="mt-6 text-center text-body">New to HireMind? <a href="<?= e(url('register.php')) ?>" class="<?= LINK ?>">Create an account</a></p>

      <div class="mt-8 rounded-2xl border border-dashed border-line bg-card p-4 text-[13px] text-body">
        <p class="font-semibold text-ink">Demo accounts (local only)</p>
        <p class="mt-1">freelancer1@ · client1@ · admin1@ · manager1@hiremind.test — the password is in the group report.</p>
      </div>
    </div>
  </main>
</div>
</body>
</html>
