<?php
/**
 * HireMind — admin/catalog.php
 * Purpose : Admin manages AI categories, skills and services (AD-2). Tabs are plain links
 *           (?tab=…) so they also work without JavaScript and survive the POST redirect.
 *           Deleting something still in use is refused by the FK (RESTRICT) and shown politely.
 * DB      : ai_categories, skills, ai_services (uq_* names, FK RESTRICT, is_active flag).
 * Design  : design/prototype/admin-catalog.html (approved P2).
 * Owner   : Area B. AI note: generated with Claude Code (Opus 5.5); reviewed by the team.
 */
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';
require APP_ROOT . '/includes/data/catalog.php';

require_role('ADMIN');
$db = db();
$tabs = ['categories' => 'Categories', 'skills' => 'Skills', 'services' => 'Services'];
$tab = array_key_exists(get_str('tab'), $tabs) ? get_str('tab') : 'categories';

if (is_post()) {
    csrf_check();
    $tab = array_key_exists(post_str('tab'), $tabs) ? post_str('tab') : 'categories';
    $id = post_int('id');                     // null = create, number = edit
    $name = post_str('name');
    try {
        switch (post_str('action')) {
            case 'save_category':
                if ($name === '') { flash('error', 'Please enter a category name.'); break; }
                save_category($db, $id, $name, post_str('description'));
                flash('success', $id ? 'Category updated.' : 'Category added.');
                break;
            case 'delete_category':
                delete_category($db, (int) $id);
                flash('success', 'Category deleted.');
                break;
            case 'save_skill':
                if ($name === '' || post_int('category_id') === null) { flash('error', 'Please enter a skill name and choose a category.'); break; }
                save_skill($db, $id, $name, (int) post_int('category_id'));
                flash('success', $id ? 'Skill updated.' : 'Skill added.');
                break;
            case 'delete_skill':
                delete_skill($db, (int) $id);
                flash('success', 'Skill deleted.');
                break;
            case 'save_service':
                if ($name === '' || post_int('category_id') === null) { flash('error', 'Please enter a service name and choose a category.'); break; }
                save_service($db, $id, $name, (int) post_int('category_id'), post_str('description'));
                flash('success', $id ? 'Service updated.' : 'Service added.');
                break;
            case 'toggle_service':
                set_service_active($db, (int) $id, post_str('active') === '1');
                flash('success', post_str('active') === '1' ? 'The service is visible again.' : 'The service is hidden from new projects and offers.');
                break;
        }
    } catch (PDOException $e) {
        flash('error', db_error_message($e));     // duplicate names, "in use" (FK 1451)
    }
    redirect('admin/catalog.php?tab=' . $tab);
}

$categories = fetch_categories($db);
$skills     = $tab === 'skills' ? fetch_skills($db) : [];
$services   = $tab === 'services' ? fetch_services($db) : [];
$editId     = get_int('edit');

/** Finds the row being edited in a list, or null. */
function find_row(array $rows, string $key, ?int $id): ?array
{
    foreach ($rows as $row) {
        if ($id !== null && (int) $row[$key] === $id) {
            return $row;
        }
    }
    return null;
}

/** <select> of categories for the skill and service forms. */
function category_select(array $categories, ?int $selected, string $id): string
{
    $html = '<select id="' . e($id) . '" name="category_id" required class="' . SELECT . '">';
    foreach ($categories as $c) {
        $html .= '<option value="' . (int) $c['category_id'] . '"' . ((int) $c['category_id'] === $selected ? ' selected' : '') . '>' . e($c['category_name']) . '</option>';
    }
    return $html . '</select>';
}

$pageTitle = 'Skills & services catalogue';
$activeNav = 'catalog';
require APP_ROOT . '/includes/layout_top.php';
?>
<header>
  <h1 class="<?= H1 ?>">Skills &amp; services catalogue</h1>
  <p class="mt-1 text-body">AI categories group the skills freelancers list and the services clients choose when they post a project.</p>
</header>

<nav aria-label="Catalogue sections" class="flex w-fit flex-wrap gap-1 rounded-full border border-line bg-card p-1">
  <?php foreach ($tabs as $key => $text): ?>
    <a href="<?= e(url('admin/catalog.php?tab=' . $key)) ?>"<?= $tab === $key ? ' aria-current="page"' : '' ?>
       class="inline-flex h-10 items-center rounded-full px-4 font-semibold <?= $tab === $key ? 'bg-ink text-white' : 'text-body hover:text-ink' ?>"><?= e($text) ?></a>
  <?php endforeach; ?>
</nav>

<?php if ($tab === 'categories'):
    $editing = find_row($categories, 'category_id', $editId); ?>
<section class="<?= CARD ?>">
  <div class="<?= TABLE_WRAP ?>">
    <table class="<?= TABLE ?>">
      <thead><tr class="<?= THEAD_ROW ?>"><th class="<?= TH_FIRST ?>">Category</th><th class="<?= TH ?>">Description</th><th class="<?= TH ?> text-right">Skills</th><th class="<?= TH ?> text-right">Services</th><th class="<?= TH_FIRST ?> text-right"><span class="sr-only">Actions</span></th></tr></thead>
      <tbody>
      <?php foreach ($categories as $c): ?>
        <tr class="<?= TR ?>">
          <td class="<?= TD_FIRST ?> font-semibold"><?= e($c['category_name']) ?></td>
          <td class="<?= TD ?> text-body"><?= e($c['description'] ?? '') ?></td>
          <td class="<?= TD ?> text-right tabular-nums"><?= (int) $c['skills_count'] ?></td>
          <td class="<?= TD ?> text-right tabular-nums"><?= (int) $c['services_count'] ?></td>
          <td class="<?= TD_FIRST ?> whitespace-nowrap text-right">
            <a href="<?= e(url('admin/catalog.php?tab=categories&edit=' . $c['category_id'])) ?>" class="<?= BTN_LINK ?>">Edit</a>
            <?= post_button(url('admin/catalog.php'), ['action' => 'delete_category', 'id' => $c['category_id'], 'tab' => 'categories'], 'Delete', BTN_LINK_DANGER, 'Delete the category ' . $c['category_name'] . '?') ?>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <form method="post" action="<?= e(url('admin/catalog.php')) ?>" class="grid gap-3 rounded-b-card border-t border-line bg-subtle px-6 py-4 sm:grid-cols-[minmax(0,1fr)_minmax(0,2fr)_auto]">
    <?= csrf_field() ?><input type="hidden" name="action" value="save_category"><input type="hidden" name="tab" value="categories">
    <?php if ($editing): ?><input type="hidden" name="id" value="<?= (int) $editing['category_id'] ?>"><?php endif; ?>
    <div><label for="cname" class="<?= LABEL ?>"><?= $editing ? 'Edit category' : 'New category' ?></label><input id="cname" name="name" required maxlength="80" value="<?= e($editing['category_name'] ?? '') ?>" class="<?= INPUT ?>"></div>
    <div><label for="cdesc" class="<?= LABEL ?>">Description</label><input id="cdesc" name="description" maxlength="255" value="<?= e($editing['description'] ?? '') ?>" class="<?= INPUT ?>"></div>
    <div class="flex items-end gap-2"><button type="submit" class="<?= BTN_PRIMARY ?>"><?= $editing ? 'Save' : 'Add category' ?></button>
      <?php if ($editing): ?><a href="<?= e(url('admin/catalog.php?tab=categories')) ?>" class="inline-flex h-11 items-center px-2 font-semibold text-body">Cancel</a><?php endif; ?></div>
  </form>
</section>

<?php elseif ($tab === 'skills'):
    $editing = find_row($skills, 'skill_id', $editId); ?>
<section class="<?= CARD ?>">
  <div class="<?= TABLE_WRAP ?>">
    <table class="<?= TABLE ?>">
      <thead><tr class="<?= THEAD_ROW ?>"><th class="<?= TH_FIRST ?>">Skill</th><th class="<?= TH ?>">Category</th><th class="<?= TH ?> text-right">Freelancers</th><th class="<?= TH ?> text-right">Projects</th><th class="<?= TH_FIRST ?> text-right"><span class="sr-only">Actions</span></th></tr></thead>
      <tbody>
      <?php foreach ($skills as $s): ?>
        <tr class="<?= TR ?>">
          <td class="<?= TD_FIRST ?> font-semibold"><?= e($s['skill_name']) ?></td>
          <td class="<?= TD ?> text-body"><?= e($s['category_name']) ?></td>
          <td class="<?= TD ?> text-right tabular-nums"><?= (int) $s['freelancer_count'] ?></td>
          <td class="<?= TD ?> text-right tabular-nums"><?= (int) $s['project_count'] ?></td>
          <td class="<?= TD_FIRST ?> whitespace-nowrap text-right">
            <a href="<?= e(url('admin/catalog.php?tab=skills&edit=' . $s['skill_id'])) ?>" class="<?= BTN_LINK ?>">Edit</a>
            <?= post_button(url('admin/catalog.php'), ['action' => 'delete_skill', 'id' => $s['skill_id'], 'tab' => 'skills'], 'Delete', BTN_LINK_DANGER, 'Delete the skill ' . $s['skill_name'] . '?') ?>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <form method="post" action="<?= e(url('admin/catalog.php')) ?>" class="grid gap-3 rounded-b-card border-t border-line bg-subtle px-6 py-4 sm:grid-cols-[minmax(0,1fr)_minmax(0,1fr)_auto]">
    <?= csrf_field() ?><input type="hidden" name="action" value="save_skill"><input type="hidden" name="tab" value="skills">
    <?php if ($editing): ?><input type="hidden" name="id" value="<?= (int) $editing['skill_id'] ?>"><?php endif; ?>
    <div><label for="sname" class="<?= LABEL ?>"><?= $editing ? 'Edit skill' : 'New skill' ?></label><input id="sname" name="name" required maxlength="80" value="<?= e($editing['skill_name'] ?? '') ?>" class="<?= INPUT ?>"></div>
    <div><label for="scat" class="<?= LABEL ?>">Category</label><?= category_select($categories, isset($editing) ? (int) $editing['category_id'] : null, 'scat') ?></div>
    <div class="flex items-end gap-2"><button type="submit" class="<?= BTN_PRIMARY ?>"><?= $editing ? 'Save' : 'Add skill' ?></button>
      <?php if ($editing): ?><a href="<?= e(url('admin/catalog.php?tab=skills')) ?>" class="inline-flex h-11 items-center px-2 font-semibold text-body">Cancel</a><?php endif; ?></div>
  </form>
</section>

<?php else:
    $editing = find_row($services, 'service_id', $editId); ?>
<section class="<?= CARD ?>">
  <div class="<?= TABLE_WRAP ?>">
    <table class="<?= TABLE ?> min-w-[720px]">
      <thead><tr class="<?= THEAD_ROW ?>"><th class="<?= TH_FIRST ?>">Service</th><th class="<?= TH ?>">Category</th><th class="<?= TH ?> text-right">Offered by</th><th class="<?= TH ?> text-right">Projects</th><th class="<?= TH ?>">Status</th><th class="<?= TH_FIRST ?> text-right"><span class="sr-only">Actions</span></th></tr></thead>
      <tbody>
      <?php foreach ($services as $s): $active = (int) $s['is_active'] === 1; ?>
        <tr class="<?= TR ?>">
          <td class="<?= TD_FIRST ?>"><span class="font-semibold"><?= e($s['service_name']) ?></span><?php if ($s['description']): ?><div class="text-xs text-muted"><?= e($s['description']) ?></div><?php endif; ?></td>
          <td class="<?= TD ?> text-body"><?= e($s['category_name']) ?></td>
          <td class="<?= TD ?> text-right tabular-nums"><?= (int) $s['freelancer_count'] ?></td>
          <td class="<?= TD ?> text-right tabular-nums"><?= (int) $s['project_count'] ?></td>
          <td class="<?= TD ?>"><?= $active ? badge('COMPLETED', 'Active') : badge('CANCELLED', 'Hidden') ?></td>
          <td class="<?= TD_FIRST ?> whitespace-nowrap text-right">
            <a href="<?= e(url('admin/catalog.php?tab=services&edit=' . $s['service_id'])) ?>" class="<?= BTN_LINK ?>">Edit</a>
            <?= post_button(url('admin/catalog.php'), ['action' => 'toggle_service', 'id' => $s['service_id'], 'active' => $active ? '0' : '1', 'tab' => 'services'], $active ? 'Hide' : 'Show', $active ? BTN_LINK_DANGER : BTN_LINK) ?>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <form method="post" action="<?= e(url('admin/catalog.php')) ?>" class="grid gap-3 rounded-b-card border-t border-line bg-subtle px-6 py-4 sm:grid-cols-2 lg:grid-cols-[minmax(0,1fr)_minmax(0,1fr)_minmax(0,1.4fr)_auto]">
    <?= csrf_field() ?><input type="hidden" name="action" value="save_service"><input type="hidden" name="tab" value="services">
    <?php if ($editing): ?><input type="hidden" name="id" value="<?= (int) $editing['service_id'] ?>"><?php endif; ?>
    <div><label for="vname" class="<?= LABEL ?>"><?= $editing ? 'Edit service' : 'New service' ?></label><input id="vname" name="name" required maxlength="100" value="<?= e($editing['service_name'] ?? '') ?>" class="<?= INPUT ?>"></div>
    <div><label for="vcat" class="<?= LABEL ?>">Category</label><?= category_select($categories, isset($editing) ? (int) $editing['category_id'] : null, 'vcat') ?></div>
    <div><label for="vdesc" class="<?= LABEL ?>">Description</label><input id="vdesc" name="description" maxlength="255" value="<?= e($editing['description'] ?? '') ?>" class="<?= INPUT ?>"></div>
    <div class="flex items-end gap-2"><button type="submit" class="<?= BTN_PRIMARY ?>"><?= $editing ? 'Save' : 'Add service' ?></button>
      <?php if ($editing): ?><a href="<?= e(url('admin/catalog.php?tab=services')) ?>" class="inline-flex h-11 items-center px-2 font-semibold text-body">Cancel</a><?php endif; ?></div>
  </form>
</section>
<?php endif; ?>
<?php require APP_ROOT . '/includes/layout_bottom.php'; ?>
