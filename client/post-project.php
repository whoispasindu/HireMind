<?php
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';
require APP_ROOT . '/includes/data/projects.php';
require APP_ROOT . '/includes/data/catalog.php';

$user = require_role('CLIENT');
$db = db();
const MAX_REQUIREMENTS = 10;

if (is_post()) {
    csrf_check();
    $data = [
        'title'       => post_str('title'),
        'description' => post_str('description'),
        'service_id'  => post_int('service_id'),
        'budget'      => post_money('budget'),
        'deadline'    => post_str('deadline'),
    ];
    $skillIds = array_values(array_filter(array_map('intval', (array) ($_POST['skills'] ?? []))));
    $texts = (array) ($_POST['req_text'] ?? []);
    $mandatory = (array) ($_POST['req_mandatory'] ?? []);
    $requirements = [];
    foreach (array_slice($texts, 0, MAX_REQUIREMENTS, true) as $i => $text) {
        $text = trim((string) $text);
        if ($text !== '') {
            $requirements[] = ['text' => mb_substr($text, 0, 255), 'mandatory' => isset($mandatory[$i])];
        }
    }

    $error = null;
    if ($data['description'] === '' || $data['service_id'] === null || $data['budget'] === null
        || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $data['deadline'])) {
        $error = 'Please fill in the description, service, budget and deadline.';
    } else {
        try {
            $projectId = create_project($db, (int) $user['id'], $data, $skillIds, $requirements);
            flash('success', 'Your project is live. Freelancers can now send proposals.');
            redirect('client/project.php?id=' . $projectId);
        } catch (PDOException $e) {
            $error = db_error_message($e);   
        }
    }
    $_SESSION['post_project_draft'] = ['skills' => $skillIds, 'requirements' => $requirements];
    remember_input($_POST);
    flash('error', $error);
    redirect('client/post-project.php');
}

$draft = $_SESSION['post_project_draft'] ?? ['skills' => [], 'requirements' => []];
unset($_SESSION['post_project_draft']);
$services = group_by_category(fetch_services($db, true));
$skillGroups = group_by_category(fetch_skills($db));
$rows = $draft['requirements'] ?: [['text' => '', 'mandatory' => true], ['text' => '', 'mandatory' => true], ['text' => '', 'mandatory' => false]];

$pageTitle = 'Post a project';
$activeNav = 'post';
require APP_ROOT . '/includes/layout_top.php';
?>
<header>
  <h1 class="<?= H1 ?>">Post a project</h1>
  <p class="mt-1 text-body">Describe the work, pick the skills you need, and freelancers can start sending proposals right away.</p>
</header>

<div class="flex flex-wrap items-start gap-6">
  <form method="post" action="<?= e(url('client/post-project.php')) ?>" class="flex min-w-0 flex-[999_1_560px] flex-col gap-5">
    <?= csrf_field() ?>
    <section class="<?= CARD ?> p-6">
      <h2 class="<?= H2 ?>">1. The basics</h2>
      <div class="mt-4 flex flex-col gap-4">
        <div><label for="title" class="<?= LABEL ?>">Project title</label>
          <input id="title" name="title" required maxlength="150" value="<?= e(old('title')) ?>" placeholder="e.g. Customer support chatbot in Sinhala and English" class="<?= INPUT ?>"></div>
        <div><label for="service_id" class="<?= LABEL ?>">Type of AI service</label>
          <select id="service_id" name="service_id" required class="<?= SELECT ?>">
            <option value="">Choose a service</option>
            <?php foreach ($services as $category => $list): ?>
              <optgroup label="<?= e($category) ?>"><?php foreach ($list as $s): ?><option value="<?= (int) $s['service_id'] ?>" <?= old('service_id') === (string) $s['service_id'] ? 'selected' : '' ?>><?= e($s['service_name']) ?></option><?php endforeach; ?></optgroup>
            <?php endforeach; ?>
          </select></div>
        <div><label for="description" class="<?= LABEL ?>">Description</label>
          <textarea id="description" name="description" rows="5" required class="<?= TEXTAREA ?>" placeholder="What problem should the AI solve? What data do you have? What should be delivered?"><?= e(old('description')) ?></textarea></div>
      </div>
    </section>

    <section class="<?= CARD ?> p-6">
      <h2 class="<?= H2 ?>">2. Budget and deadline</h2>
      <div class="mt-4 grid gap-4 sm:grid-cols-2">
        <div><label for="budget" class="<?= LABEL ?>">Fixed budget (USD)</label>
          <div class="relative"><span class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-muted">$</span>
          <input id="budget" name="budget" type="number" min="1" step="0.01" required value="<?= e(old('budget')) ?>" class="<?= INPUT ?> pl-7 tabular-nums"></div></div>
        <div><label for="deadline" class="<?= LABEL ?>">Deadline</label>
          <input id="deadline" name="deadline" type="date" required min="<?= e(date('Y-m-d', strtotime('+1 day'))) ?>" value="<?= e(old('deadline')) ?>" aria-describedby="deadline-hint" class="<?= INPUT ?>">
          <p id="deadline-hint" class="<?= HINT ?>">Must be a future date.</p></div>
      </div>
    </section>

    <section class="<?= CARD ?> p-6">
      <h2 class="<?= H2 ?>">3. Required skills</h2>
      <p class="mt-1 text-[13px] text-body">We use these to suggest freelancers and show each one's skill match.</p>
      <fieldset class="mt-4 flex flex-col gap-4">
        <legend class="sr-only">Required skills</legend>
        <?php foreach ($skillGroups as $category => $list): ?>
        <div><p class="mb-2 text-xs font-semibold uppercase tracking-wide text-muted"><?= e($category) ?></p>
          <div class="flex flex-wrap gap-2">
            <?php foreach ($list as $s): ?>
            <label class="cursor-pointer rounded-full border border-line px-3.5 py-2 font-medium has-[:checked]:border-brand has-[:checked]:bg-brand-soft has-[:checked]:text-brand-ink has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-brand">
              <input type="checkbox" name="skills[]" value="<?= (int) $s['skill_id'] ?>" class="sr-only" <?= in_array((int) $s['skill_id'], $draft['skills'], true) ? 'checked' : '' ?>><?= e($s['skill_name']) ?></label>
            <?php endforeach; ?>
          </div></div>
        <?php endforeach; ?>
      </fieldset>
    </section>

    <section class="<?= CARD ?> p-6">
      <h2 class="<?= H2 ?>">4. Requirements</h2>
      <p class="mt-1 text-[13px] text-body">List what the delivered work must do. Untick "Must have" for nice-to-haves. Empty rows are ignored.</p>
      <div class="mt-4 flex flex-col gap-3" data-requirements>
        <?php foreach ($rows as $i => $r): ?>
        <div class="flex flex-wrap items-center gap-3" data-requirement-row>
          <span class="flex size-7 shrink-0 items-center justify-center rounded-full bg-ink text-xs font-bold text-white" data-number><?= $i + 1 ?></span>
          <label for="req<?= $i ?>" class="sr-only">Requirement <?= $i + 1 ?></label>
          <input id="req<?= $i ?>" name="req_text[<?= $i ?>]" maxlength="255" value="<?= e($r['text']) ?>" class="<?= INPUT ?> min-w-0 flex-1">
          <label class="flex items-center gap-2 text-[13px] font-medium"><input type="checkbox" name="req_mandatory[<?= $i ?>]" value="1" <?= $r['mandatory'] ? 'checked' : '' ?> class="size-4 accent-[#0F766E]">Must have</label>
        </div>
        <?php endforeach; ?>
      </div>
      <button type="button" data-add-requirement data-max="<?= MAX_REQUIREMENTS ?>" class="mt-3 inline-flex h-10 items-center gap-2 rounded-full border border-dashed border-line px-4 font-semibold text-brand hover:border-brand"><?= icon('plus', 'size-4') ?>Add requirement</button>
    </section>

    <div class="flex flex-wrap justify-end gap-2.5">
      <a href="<?= e(url('client/dashboard.php')) ?>" class="<?= BTN_SECONDARY ?>">Cancel</a>
      <button type="submit" class="<?= BTN_PRIMARY ?>">Post project</button>
    </div>
  </form>

  <aside class="flex min-w-0 flex-[1_1_280px] flex-col gap-4">
    <section class="<?= CARD_DARK ?> p-5">
      <h2 class="text-[17px] font-bold text-white">What happens next</h2>
      <ol class="mt-3 flex flex-col gap-3 text-[13px]">
        <li class="flex gap-3"><span class="flex size-6 shrink-0 items-center justify-center rounded-full bg-brand-glow text-xs font-bold text-ink">1</span>Your project appears in Browse projects straight away.</li>
        <li class="flex gap-3"><span class="flex size-6 shrink-0 items-center justify-center rounded-full bg-brand-glow text-xs font-bold text-ink">2</span>Freelancers send proposals; we rank suggested freelancers by skill match and rating.</li>
        <li class="flex gap-3"><span class="flex size-6 shrink-0 items-center justify-center rounded-full bg-brand-glow text-xs font-bold text-ink">3</span>Accept one proposal. The others are declined automatically.</li>
      </ol>
    </section>
    <section class="<?= CARD ?> p-5">
      <h2 class="text-[15px] font-bold">Platform fee</h2>
      <p class="mt-1 text-[13px] leading-relaxed text-body">Taken from each payment to the freelancer: 10% for contracts up to $1,000, 8% up to $5,000 and 5% above. You pay the agreed amount only.</p>
    </section>
  </aside>
</div>
<?php require APP_ROOT . '/includes/layout_bottom.php'; ?>
