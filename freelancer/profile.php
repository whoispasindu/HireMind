<?php
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';
require APP_ROOT . '/includes/data/accounts.php';

$user = require_role('FREELANCER');
$me = (int) $user['id'];

if (is_post()) {
    csrf_check();
    $data = [
        'full_name'        => post_str('full_name'),
        'phone'            => post_str('phone'),
        'headline'         => post_str('headline'),
        'bio'              => post_str('bio'),
        'hourly_rate'      => post_money('hourly_rate') ?? '0.00',
        'experience_years' => post_int('experience_years') ?? 0,
        'country'          => post_str('country'),
        'availability'     => post_str('availability'),
    ];
    if ($data['full_name'] === '' || $data['headline'] === '' || $data['country'] === '') {
        flash('error', 'Name, headline and country are required.');
    } else {
        try {
            update_freelancer_profile(db(), $me, $data);
            $_SESSION['user']['name'] = $data['full_name'];
            flash('success', 'Your profile was saved.');
        } catch (PDOException $e) {
            flash('error', db_error_message($e));
        }
    }
    redirect('freelancer/profile.php');
}

$profile = fetch_freelancer_profile(db(), $me);
$pageTitle = 'Profile';
$activeNav = 'profile';
require APP_ROOT . '/includes/layout_top.php';
?>
<header>
  <h1 class="<?= H1 ?>">Your profile</h1>
  <p class="mt-1 text-body">Clients see this when they review your proposals. Member since <?= e(date_fmt($profile['created_at'])) ?>.</p>
</header>

<form method="post" action="<?= e(url('freelancer/profile.php')) ?>" class="<?= CARD ?> flex flex-col gap-5 p-6">
  <?= csrf_field() ?>
  <div class="grid gap-4 sm:grid-cols-2">
    <div><label for="full_name" class="<?= LABEL ?>">Full name</label>
      <input id="full_name" name="full_name" required maxlength="100" value="<?= e($profile['full_name']) ?>" class="<?= INPUT ?>"></div>
    <div><label for="email" class="<?= LABEL ?>">Email <span class="font-normal text-muted">(used to sign in)</span></label>
      <input id="email" value="<?= e($profile['email']) ?>" disabled class="<?= INPUT ?> bg-subtle text-muted"></div>
    <div class="sm:col-span-2"><label for="headline" class="<?= LABEL ?>">Professional headline</label>
      <input id="headline" name="headline" required maxlength="150" value="<?= e($profile['headline']) ?>" class="<?= INPUT ?>"></div>
    <div class="sm:col-span-2"><label for="bio" class="<?= LABEL ?>">About you</label>
      <textarea id="bio" name="bio" rows="4" class="<?= TEXTAREA ?>"><?= e($profile['bio']) ?></textarea></div>
    <div><label for="hourly_rate" class="<?= LABEL ?>">Hourly rate (USD)</label>
      <input id="hourly_rate" name="hourly_rate" type="number" min="0" step="0.01" value="<?= e($profile['hourly_rate']) ?>" class="<?= INPUT ?>"></div>
    <div><label for="experience_years" class="<?= LABEL ?>">Years of experience</label>
      <input id="experience_years" name="experience_years" type="number" min="0" max="50" value="<?= e($profile['experience_years']) ?>" class="<?= INPUT ?>"></div>
    <div><label for="country" class="<?= LABEL ?>">Country</label>
      <input id="country" name="country" required maxlength="60" value="<?= e($profile['country']) ?>" class="<?= INPUT ?>"></div>
    <div><label for="availability" class="<?= LABEL ?>">Availability</label>
      <select id="availability" name="availability" class="<?= SELECT ?>">
        <?php foreach (['AVAILABLE' => 'Available for new work', 'BUSY' => 'Busy — limited time', 'UNAVAILABLE' => 'Not taking work'] as $value => $text): ?>
          <option value="<?= $value ?>" <?= $profile['availability'] === $value ? 'selected' : '' ?>><?= e($text) ?></option>
        <?php endforeach; ?>
      </select></div>
    <div><label for="phone" class="<?= LABEL ?>">Phone <span class="font-normal text-muted">(optional)</span></label>
      <input id="phone" name="phone" type="tel" maxlength="20" value="<?= e($profile['phone']) ?>" class="<?= INPUT ?>"></div>
  </div>
  <div class="flex flex-wrap justify-end gap-2.5">
    <a href="<?= e(url('freelancer/skills.php')) ?>" class="<?= BTN_SECONDARY ?>">Edit skills &amp; services</a>
    <button type="submit" class="<?= BTN_PRIMARY ?>">Save profile</button>
  </div>
</form>
<?php require APP_ROOT . '/includes/layout_bottom.php'; ?>
