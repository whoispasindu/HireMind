<?php
/**
 * HireMind — register.php
 * Purpose : Create a freelancer or client account (users + subtype row in one transaction).
 *           Staff accounts (admin/manager) are created by the platform, not here (assumption A2).
 * DB      : users, freelancers, clients (composite subtype FK, chk_clients_org_name, uq_users_email).
 * Design  : design/prototype/register.html (approved P2).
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
    $role = post_str('role') === 'CLIENT' ? 'CLIENT' : 'FREELANCER';
    $data = [
        'full_name'         => post_str('full_name'),
        'email'             => post_str('email'),
        'phone'             => post_str('phone'),
        'country'           => post_str('country'),
        'password'          => (string) ($_POST['password'] ?? ''),
        'headline'          => post_str('headline'),
        'hourly_rate'       => post_money('hourly_rate') ?? '0.00',
        'experience_years'  => post_int('experience_years') ?? 0,
        'client_type'       => post_str('client_type') === 'ORGANIZATION' ? 'ORGANIZATION' : 'INDIVIDUAL',
        'organization_name' => post_str('organization_name'),
        'industry'          => post_str('industry'),
    ];

    // Form-level checks only; the database enforces the data rules (email format, org name, …).
    $error = null;
    if ($data['full_name'] === '' || $data['email'] === '' || $data['country'] === '') {
        $error = 'Please fill in your name, email and country.';
    } elseif (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif (strlen($data['password']) < 8) {
        $error = 'Your password must be at least 8 characters long.';
    } elseif ($data['password'] !== (string) ($_POST['password_confirm'] ?? '')) {
        $error = 'The two passwords do not match.';
    } elseif ($role === 'FREELANCER' && $data['headline'] === '') {
        $error = 'Please add a short professional headline.';
    }

    if ($error === null) {
        try {
            $userId = register_account(db(), $role, $data);
            login_user(['user_id' => $userId, 'full_name' => $data['full_name'], 'email' => $data['email'], 'role' => $role]);
            flash('success', 'Welcome to HireMind! Your account is ready.');
            redirect(home_path_for($role));
        } catch (PDOException $e) {
            $error = db_error_message($e);
        }
    }
    remember_input($_POST);
    flash('error', $error);
    redirect('register.php');
}

$role = old('role', 'FREELANCER');
$pageTitle = 'Create account';
?>
<!doctype html>
<html lang="en">
<head>
<?php require __DIR__ . '/includes/head.php'; ?>
</head>
<body class="bg-page font-sans text-sm text-ink antialiased">
<main class="mx-auto w-full max-w-2xl px-4 py-10 sm:px-8">
  <a href="<?= e(url('login.php')) ?>" class="mb-8 flex items-center gap-2.5">
    <?= logo_mark('size-9 bg-ink', '#5EEAD4') ?>
    <span class="font-display text-xl font-extrabold">HireMind</span>
  </a>
  <div class="<?= CARD ?> p-6 sm:p-8">
    <h1 class="text-2xl font-extrabold">Create your account</h1>
    <p class="mt-1.5 text-body">Already registered? <a href="<?= e(url('login.php')) ?>" class="<?= LINK ?>">Sign in</a></p>

    <div class="mt-5"><?= render_flashes() ?></div>

    <form method="post" action="<?= e(url('register.php')) ?>" class="mt-6 flex flex-col gap-5">
      <?= csrf_field() ?>
      <fieldset>
        <legend class="mb-2 text-[13px] font-semibold text-ink-3">I want to</legend>
        <div class="grid gap-3 sm:grid-cols-2">
          <label class="flex cursor-pointer gap-3 rounded-2xl border-2 border-line p-4 has-[:checked]:border-brand has-[:checked]:bg-brand-soft/40">
            <input type="radio" name="role" value="FREELANCER" data-toggle-role <?= $role !== 'CLIENT' ? 'checked' : '' ?> class="mt-1 size-4 accent-[#0F766E]">
            <span><span class="block font-semibold">Work on AI projects</span><span class="mt-0.5 block text-[13px] text-body">Register as a freelancer and send proposals.</span></span>
          </label>
          <label class="flex cursor-pointer gap-3 rounded-2xl border-2 border-line p-4 has-[:checked]:border-brand has-[:checked]:bg-brand-soft/40">
            <input type="radio" name="role" value="CLIENT" data-toggle-role <?= $role === 'CLIENT' ? 'checked' : '' ?> class="mt-1 size-4 accent-[#0F766E]">
            <span><span class="block font-semibold">Hire AI talent</span><span class="mt-0.5 block text-[13px] text-body">Register as a client and post projects.</span></span>
          </label>
        </div>
      </fieldset>

      <div class="grid gap-4 sm:grid-cols-2">
        <div><label for="full_name" class="<?= LABEL ?>">Full name</label>
          <input id="full_name" name="full_name" required maxlength="100" value="<?= e(old('full_name')) ?>" class="<?= INPUT ?>"></div>
        <div><label for="email" class="<?= LABEL ?>">Email</label>
          <input id="email" name="email" type="email" required maxlength="150" autocomplete="email" value="<?= e(old('email')) ?>" class="<?= INPUT ?>"></div>
        <div><label for="phone" class="<?= LABEL ?>">Phone <span class="font-normal text-muted">(optional)</span></label>
          <input id="phone" name="phone" type="tel" maxlength="20" value="<?= e(old('phone')) ?>" class="<?= INPUT ?>"></div>
        <div><label for="country" class="<?= LABEL ?>">Country</label>
          <input id="country" name="country" required maxlength="60" value="<?= e(old('country', 'Sri Lanka')) ?>" class="<?= INPUT ?>"></div>
        <div><label for="password" class="<?= LABEL ?>">Password</label>
          <input id="password" name="password" type="password" minlength="8" required autocomplete="new-password" aria-describedby="pw-hint" class="<?= INPUT ?>">
          <p id="pw-hint" class="<?= HINT ?>">At least 8 characters.</p></div>
        <div><label for="password_confirm" class="<?= LABEL ?>">Confirm password</label>
          <input id="password_confirm" name="password_confirm" type="password" required autocomplete="new-password" class="<?= INPUT ?>"></div>
      </div>

      <div data-role-fields="FREELANCER" class="grid gap-4 rounded-2xl bg-subtle p-4 sm:grid-cols-2">
        <div class="sm:col-span-2"><label for="headline" class="<?= LABEL ?>">Professional headline</label>
          <input id="headline" name="headline" maxlength="150" data-required placeholder="e.g. NLP engineer for Sinhala and Tamil text" value="<?= e(old('headline')) ?>" class="<?= INPUT ?>"></div>
        <div><label for="hourly_rate" class="<?= LABEL ?>">Hourly rate (USD)</label>
          <input id="hourly_rate" name="hourly_rate" type="number" min="0" step="0.01" value="<?= e(old('hourly_rate')) ?>" class="<?= INPUT ?>"></div>
        <div><label for="experience_years" class="<?= LABEL ?>">Years of experience</label>
          <input id="experience_years" name="experience_years" type="number" min="0" max="50" value="<?= e(old('experience_years')) ?>" class="<?= INPUT ?>"></div>
      </div>

      <div data-role-fields="CLIENT" class="grid gap-4 rounded-2xl bg-subtle p-4 sm:grid-cols-2">
        <div><label for="client_type" class="<?= LABEL ?>">Client type</label>
          <select id="client_type" name="client_type" class="<?= SELECT ?>">
            <option value="INDIVIDUAL" <?= old('client_type') === 'INDIVIDUAL' ? 'selected' : '' ?>>Individual</option>
            <option value="ORGANIZATION" <?= old('client_type', 'ORGANIZATION') === 'ORGANIZATION' ? 'selected' : '' ?>>Organisation</option>
          </select></div>
        <div><label for="organization_name" class="<?= LABEL ?>">Organisation name</label>
          <input id="organization_name" name="organization_name" maxlength="150" value="<?= e(old('organization_name')) ?>" class="<?= INPUT ?>"></div>
        <div class="sm:col-span-2"><label for="industry" class="<?= LABEL ?>">Industry <span class="font-normal text-muted">(optional)</span></label>
          <input id="industry" name="industry" maxlength="80" placeholder="e.g. Retail, Agriculture, Education" value="<?= e(old('industry')) ?>" class="<?= INPUT ?>"></div>
      </div>

      <button type="submit" class="<?= BTN_PRIMARY ?>">Create account</button>
    </form>
  </div>
</main>
</body>
</html>
