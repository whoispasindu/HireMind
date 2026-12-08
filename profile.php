<?php
/**
 * HireMind — profile.php
 * Purpose : Admins and managers view and edit their own account (name, phone).
 *           Staff have no subtype table (D-011), so one shared page serves both roles; freelancers
 *           and clients have their own profile pages because of their extra fields.
 *           Email and role are read-only: staff accounts are created by the platform (assumption A2).
 * DB      : users; disputes.resolved_by (RESOLVES) for the admin's "disputes decided" count.
 * Owner   : Area A. AI note: generated with Claude Code (Opus 5.5); reviewed by the team.
 */
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';
require APP_ROOT . '/includes/data/accounts.php';

$user = require_role('ADMIN', 'MANAGER');
$me = (int) $user['id'];

if (is_post()) {
    csrf_check();
    $fullName = post_str('full_name');
    $phone = post_str('phone');
    if ($fullName === '') {
        flash('error', 'Please enter your name.');
    } else {
        try {
            update_staff_profile(db(), $me, $fullName, $phone);
            $_SESSION['user']['name'] = $fullName;
            flash('success', 'Your profile was saved.');
        } catch (PDOException $e) {
            flash('error', db_error_message($e));
        }
    }
    redirect('profile.php');
}

$profile = fetch_staff_profile(db(), $me);
$isAdmin = $profile['role'] === 'ADMIN';
$pageTitle = 'Profile';
$activeNav = 'profile';
require APP_ROOT . '/includes/layout_top.php';
?>
<header>
  <h1 class="<?= H1 ?>">Your profile</h1>
  <p class="mt-1 text-body"><?= $isAdmin ? 'Administrator' : 'Manager' ?> account · member since <?= e(date_fmt($profile['created_at'])) ?>.</p>
</header>

<div class="grid gap-6 lg:grid-cols-3">
  <form method="post" action="<?= e(url('profile.php')) ?>" class="<?= CARD ?> flex flex-col gap-5 p-6 lg:col-span-2">
    <?= csrf_field() ?>
    <div class="grid gap-4 sm:grid-cols-2">
      <div><label for="full_name" class="<?= LABEL ?>">Your full name</label>
        <input id="full_name" name="full_name" required maxlength="100" value="<?= e($profile['full_name']) ?>" class="<?= INPUT ?>"></div>
      <div><label for="phone" class="<?= LABEL ?>">Phone <span class="font-normal text-muted">(optional)</span></label>
        <input id="phone" name="phone" type="tel" maxlength="20" value="<?= e($profile['phone']) ?>" class="<?= INPUT ?>"></div>
      <div class="sm:col-span-2"><label for="email" class="<?= LABEL ?>">Email <span class="font-normal text-muted">(used to sign in)</span></label>
        <input id="email" value="<?= e($profile['email']) ?>" disabled class="<?= INPUT ?> bg-subtle text-muted">
        <p class="<?= HINT ?>">Staff email addresses are set by the platform and can't be changed here.</p></div>
    </div>
    <div class="flex justify-end"><button type="submit" class="<?= BTN_PRIMARY ?>">Save profile</button></div>
  </form>

  <section class="<?= CARD ?> flex flex-col gap-4 p-6" aria-labelledby="account-heading">
    <h2 id="account-heading" class="<?= H2 ?>">Account</h2>
    <dl class="flex flex-col gap-3">
      <div class="flex items-center justify-between gap-3"><dt class="text-muted">Role</dt><dd class="font-semibold"><?= $isAdmin ? 'Administrator' : 'Manager' ?></dd></div>
      <div class="flex items-center justify-between gap-3"><dt class="text-muted">Status</dt><dd><?= account_badge($profile['account_status']) ?></dd></div>
      <div class="flex items-center justify-between gap-3"><dt class="text-muted">Member since</dt><dd class="font-semibold"><?= e(date_fmt($profile['created_at'])) ?></dd></div>
      <?php if ($isAdmin): ?>
      <div class="flex items-center justify-between gap-3"><dt class="text-muted">Disputes you decided</dt><dd class="font-semibold"><?= (int) $profile['disputes_decided'] ?></dd></div>
      <?php endif; ?>
    </dl>
  </section>
</div>
<?php require APP_ROOT . '/includes/layout_bottom.php'; ?>
