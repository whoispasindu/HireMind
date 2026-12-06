<?php

declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';
require APP_ROOT . '/includes/data/accounts.php';

$user = require_role('CLIENT');
$me = (int) $user['id'];

if (is_post()) {
    csrf_check();
    $data = [
        'full_name'         => post_str('full_name'),
        'phone'             => post_str('phone'),
        'client_type'       => post_str('client_type') === 'ORGANIZATION' ? 'ORGANIZATION' : 'INDIVIDUAL',
        'organization_name' => post_str('organization_name'),
        'industry'          => post_str('industry'),
        'website'           => post_str('website'),
        'country'           => post_str('country'),
    ];
    if ($data['full_name'] === '' || $data['country'] === '') {
        flash('error', 'Name and country are required.');
    } elseif ($data['website'] !== '' && !filter_var($data['website'], FILTER_VALIDATE_URL)) {
        flash('error', 'Please enter the website as a full address, e.g. https://example.com');
    } else {
        try {
            update_client_profile(db(), $me, $data);
            $_SESSION['user']['name'] = $data['full_name'];
            flash('success', 'Your profile was saved.');
        } catch (PDOException $e) {
            flash('error', db_error_message($e));   
        }
    }
    redirect('client/profile.php');
}

$profile = fetch_client_profile(db(), $me);
$pageTitle = 'Profile';
$activeNav = 'profile';
require APP_ROOT . '/includes/layout_top.php';
?>
<header>
  <h1 class="<?= H1 ?>">Your profile</h1>
  <p class="mt-1 text-body">Freelancers see your name or organisation on your projects. Member since <?= e(date_fmt($profile['created_at'])) ?>.</p>
</header>

<form method="post" action="<?= e(url('client/profile.php')) ?>" class="<?= CARD ?> flex flex-col gap-5 p-6">
  <?= csrf_field() ?>
  <div class="grid gap-4 sm:grid-cols-2">
    <div><label for="full_name" class="<?= LABEL ?>">Your full name</label>
      <input id="full_name" name="full_name" required maxlength="100" value="<?= e($profile['full_name']) ?>" class="<?= INPUT ?>"></div>
    <div><label for="email" class="<?= LABEL ?>">Email <span class="font-normal text-muted">(used to sign in)</span></label>
      <input id="email" value="<?= e($profile['email']) ?>" disabled class="<?= INPUT ?> bg-subtle text-muted"></div>
    <div><label for="client_type" class="<?= LABEL ?>">Client type</label>
      <select id="client_type" name="client_type" class="<?= SELECT ?>">
        <option value="INDIVIDUAL" <?= $profile['client_type'] === 'INDIVIDUAL' ? 'selected' : '' ?>>Individual</option>
        <option value="ORGANIZATION" <?= $profile['client_type'] === 'ORGANIZATION' ? 'selected' : '' ?>>Organisation</option>
      </select></div>
    <div><label for="organization_name" class="<?= LABEL ?>">Organisation name <span class="font-normal text-muted">(required for organisations)</span></label>
      <input id="organization_name" name="organization_name" maxlength="150" value="<?= e($profile['organization_name']) ?>" class="<?= INPUT ?>"></div>
    <div><label for="industry" class="<?= LABEL ?>">Industry</label>
      <input id="industry" name="industry" maxlength="80" value="<?= e($profile['industry']) ?>" class="<?= INPUT ?>"></div>
    <div><label for="website" class="<?= LABEL ?>">Website</label>
      <input id="website" name="website" type="url" maxlength="200" placeholder="https://" value="<?= e($profile['website']) ?>" class="<?= INPUT ?>"></div>
    <div><label for="country" class="<?= LABEL ?>">Country</label>
      <input id="country" name="country" required maxlength="60" value="<?= e($profile['country']) ?>" class="<?= INPUT ?>"></div>
    <div><label for="phone" class="<?= LABEL ?>">Phone <span class="font-normal text-muted">(optional)</span></label>
      <input id="phone" name="phone" type="tel" maxlength="20" value="<?= e($profile['phone']) ?>" class="<?= INPUT ?>"></div>
  </div>
  <div class="flex justify-end"><button type="submit" class="<?= BTN_PRIMARY ?>">Save profile</button></div>
</form>
<?php require APP_ROOT . '/includes/layout_bottom.php'; ?>
