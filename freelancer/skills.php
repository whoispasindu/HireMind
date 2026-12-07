<?php
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';
require APP_ROOT . '/includes/data/catalog.php';

$user = require_role('FREELANCER');
$me = (int) $user['id'];
$db = db();

if (is_post()) {
    csrf_check();
    $action = post_str('action');
    try {
        switch ($action) {
            case 'add_skill':
                $skillId = post_int('skill_id');
                $level = post_str('proficiency');
                if ($skillId === null || !in_array($level, ['BEGINNER', 'INTERMEDIATE', 'EXPERT'], true)) {
                    flash('error', 'Please choose a skill and a level.');
                    break;
                }
                add_freelancer_skill($db, $me, $skillId, $level, post_int('years_experience') ?? 0);
                flash('success', 'The skill was added to your profile.');
                break;
            case 'remove_skill':
                remove_freelancer_skill($db, $me, (int) post_int('skill_id'));
                flash('success', 'The skill was removed.');
                break;
            case 'add_service':
                $serviceId = post_int('service_id');
                $price = post_money('starting_price');
                $days = post_int('delivery_days');
                if ($serviceId === null || $price === null || $days === null) {
                    flash('error', 'Please choose a service and enter a starting price and delivery time.');
                    break;
                }
                add_freelancer_service($db, $me, $serviceId, $price, $days, post_str('description'));
                flash('success', 'The service was added to your profile.');
                break;
            case 'remove_service':
                remove_freelancer_service($db, $me, (int) post_int('service_id'));
                flash('success', 'The service was removed.');
                break;
        }
    } catch (PDOException $e) {
        if (is_duplicate_key($e)) {
            flash('error', $action === 'add_skill' ? 'This skill is already on your profile.' : 'You already offer this service.');
        } else {
            flash('error', db_error_message($e));
        }
    }
    redirect('freelancer/skills.php');
}

$skills    = fetch_freelancer_skills($db, $me);
$services  = fetch_freelancer_services($db, $me);
$newSkills = group_by_category(fetch_skills_not_held($db, $me));
$newServices = group_by_category(fetch_services_not_offered($db, $me));

$pageTitle = 'Skills & services';
$activeNav = 'skills';
require APP_ROOT . '/includes/layout_top.php';
?>
<header>
  <h1 class="<?= H1 ?>">Skills &amp; services</h1>
  <p class="mt-1 text-body">Clients see these on your profile, and HireMind uses your skills to match you with projects.</p>
</header>

<section class="<?= CARD ?>">
  <div class="px-6 py-4"><h2 class="<?= H2 ?>">My skills <span class="ml-1 text-sm font-semibold text-muted"><?= count($skills) ?></span></h2></div>
  <?php if ($skills === []): ?>
    <div class="px-4 pb-4"><?= empty_state('star', 'No skills yet', 'Add the AI skills you use so we can match you with projects.') ?></div>
  <?php else: ?>
  <div class="<?= TABLE_WRAP ?>">
    <table class="<?= TABLE ?>">
      <thead><tr class="<?= THEAD_ROW ?>"><th class="<?= TH_FIRST ?>">Skill</th><th class="<?= TH ?>">Category</th><th class="<?= TH ?>">Level</th><th class="<?= TH ?>">Years</th><th class="<?= TH_FIRST ?> text-right"><span class="sr-only">Actions</span></th></tr></thead>
      <tbody>
      <?php foreach ($skills as $s): ?>
        <tr class="<?= TR ?>">
          <td class="<?= TD_FIRST ?> font-semibold"><?= e($s['skill_name']) ?></td>
          <td class="<?= TD ?> text-body"><?= e($s['category_name']) ?></td>
          <td class="<?= TD ?>"><?= badge($s['proficiency']) ?></td>
          <td class="<?= TD ?> tabular-nums"><?= (int) $s['years_experience'] ?></td>
          <td class="<?= TD_FIRST ?> text-right"><?= post_button(url('freelancer/skills.php'), ['action' => 'remove_skill', 'skill_id' => $s['skill_id']], 'Remove', BTN_LINK_DANGER, 'Remove ' . $s['skill_name'] . ' from your skills?') ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php endif; ?>
  <?php if ($newSkills !== []): ?>
  <form method="post" action="<?= e(url('freelancer/skills.php')) ?>" class="grid gap-3 rounded-b-card border-t border-line bg-subtle px-6 py-4 sm:grid-cols-[minmax(0,2fr)_minmax(0,1fr)_minmax(0,0.7fr)_auto]">
    <?= csrf_field() ?><input type="hidden" name="action" value="add_skill">
    <div><label for="skill_id" class="<?= LABEL ?>">Add a skill</label>
      <select id="skill_id" name="skill_id" required class="<?= SELECT ?>">
        <?php foreach ($newSkills as $category => $rows): ?>
          <optgroup label="<?= e($category) ?>"><?php foreach ($rows as $r): ?><option value="<?= (int) $r['skill_id'] ?>"><?= e($r['skill_name']) ?></option><?php endforeach; ?></optgroup>
        <?php endforeach; ?>
      </select></div>
    <div><label for="proficiency" class="<?= LABEL ?>">Level</label>
      <select id="proficiency" name="proficiency" class="<?= SELECT ?>"><option value="BEGINNER">Beginner</option><option value="INTERMEDIATE" selected>Intermediate</option><option value="EXPERT">Expert</option></select></div>
    <div><label for="years_experience" class="<?= LABEL ?>">Years</label>
      <input id="years_experience" name="years_experience" type="number" min="0" max="50" value="1" class="<?= INPUT ?>"></div>
    <div class="flex items-end"><button type="submit" class="<?= BTN_PRIMARY ?>">Add skill</button></div>
  </form>
  <?php endif; ?>
</section>

<section class="<?= CARD ?> p-6">
  <h2 class="<?= H2 ?>">Services I offer</h2>
  <?php if ($services === []): ?>
    <div class="mt-4"><?= empty_state('wallet', 'No services yet', 'Add a service with a starting price so clients know what you offer.') ?></div>
  <?php else: ?>
  <div class="mt-4 grid grid-cols-[repeat(auto-fit,minmax(260px,1fr))] gap-4">
    <?php foreach ($services as $s): ?>
    <div class="flex flex-col gap-2 rounded-2xl bg-subtle p-4">
      <div class="flex items-start justify-between gap-2">
        <span class="font-display text-base font-bold"><?= e($s['service_name']) ?></span>
        <?= post_button(url('freelancer/skills.php'), ['action' => 'remove_service', 'service_id' => $s['service_id']], 'Remove', BTN_LINK_DANGER, 'Stop offering ' . $s['service_name'] . '?') ?>
      </div>
      <span class="text-xs text-muted"><?= e($s['category_name']) ?><?= (int) $s['is_active'] === 0 ? ' · no longer offered on HireMind' : '' ?></span>
      <?php if ($s['description']): ?><p class="text-body"><?= e($s['description']) ?></p><?php endif; ?>
      <div class="mt-1 flex gap-4 text-[13px]"><span><span class="text-muted">From</span> <span class="font-bold tabular-nums"><?= e(money0($s['starting_price'])) ?></span></span><span><span class="text-muted">Delivery</span> <span class="font-bold"><?= (int) $s['delivery_days'] ?> days</span></span></div>
    </div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
  <?php if ($newServices !== []): ?>
  <form method="post" action="<?= e(url('freelancer/skills.php')) ?>" class="mt-5 grid gap-3 border-t border-page pt-5 sm:grid-cols-2 lg:grid-cols-[minmax(0,1.4fr)_minmax(0,0.8fr)_minmax(0,0.8fr)]">
    <?= csrf_field() ?><input type="hidden" name="action" value="add_service">
    <div><label for="service_id" class="<?= LABEL ?>">Add a service</label>
      <select id="service_id" name="service_id" required class="<?= SELECT ?>">
        <?php foreach ($newServices as $category => $rows): ?>
          <optgroup label="<?= e($category) ?>"><?php foreach ($rows as $r): ?><option value="<?= (int) $r['service_id'] ?>"><?= e($r['service_name']) ?></option><?php endforeach; ?></optgroup>
        <?php endforeach; ?>
      </select></div>
    <div><label for="starting_price" class="<?= LABEL ?>">Starting price (USD)</label>
      <input id="starting_price" name="starting_price" type="number" min="1" step="0.01" required class="<?= INPUT ?>"></div>
    <div><label for="delivery_days" class="<?= LABEL ?>">Delivery (days)</label>
      <input id="delivery_days" name="delivery_days" type="number" min="1" required class="<?= INPUT ?>"></div>
    <div class="sm:col-span-2 lg:col-span-3"><label for="description" class="<?= LABEL ?>">What is included <span class="font-normal text-muted">(optional)</span></label>
      <input id="description" name="description" maxlength="255" class="<?= INPUT ?>"></div>
    <div><button type="submit" class="<?= BTN_PRIMARY ?>">Add service</button></div>
  </form>
  <?php endif; ?>
</section>
<?php require APP_ROOT . '/includes/layout_bottom.php'; ?>
