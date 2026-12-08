<?php
/**
 * HireMind — admin/users.php
 * Purpose : Admin searches accounts and suspends or reactivates freelancers and clients (AD-1).
 *           Accounts are never deleted (assumption A4); staff accounts cannot be changed here.
 * DB      : users (+ clients for organisation names).
 * Design  : design/prototype/admin-users.html (approved P2).
 * Owner   : Area A. AI note: generated with Claude Code (Opus 5.5); reviewed by the team.
 */
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';
require APP_ROOT . '/includes/data/accounts.php';

require_role('ADMIN');
$db = db();

if (is_post()) {
    csrf_check();
    $userId = (int) post_int('user_id');
    $status = post_str('status') === 'SUSPENDED' ? 'SUSPENDED' : 'ACTIVE';
    if (set_account_status($db, $userId, $status)) {
        flash('success', $status === 'SUSPENDED' ? 'The account was suspended. The user is signed out at their next click.' : 'The account was reactivated.');
    } else {
        flash('error', 'Only freelancer and client accounts can be changed here.');
    }
    // Keep the current filters after the redirect.
    redirect('admin/users.php?' . http_build_query(['q' => post_str('q'), 'role' => post_str('role_filter'), 'status' => post_str('status_filter')]));
}

$q      = get_str('q');
$role   = in_array(get_str('role'), ['FREELANCER', 'CLIENT', 'ADMIN', 'MANAGER'], true) ? get_str('role') : '';
$status = in_array(get_str('status'), ['ACTIVE', 'SUSPENDED'], true) ? get_str('status') : '';
$users  = fetch_users($db, $q, $role, $status);
$counts = count_users($db);

$pageTitle = 'Users';
$activeNav = 'users';
require APP_ROOT . '/includes/layout_top.php';
?>
<header>
  <h1 class="<?= H1 ?>">Users</h1>
  <p class="mt-1 text-body">Suspend accounts that break the rules. Suspended users cannot sign in, and their history is kept.</p>
</header>

<section aria-label="Account counts" class="grid grid-cols-[repeat(auto-fit,minmax(150px,1fr))] gap-4">
  <?= stat_card('Freelancers', (string) $counts['freelancers']) ?>
  <?= stat_card('Clients', (string) $counts['clients']) ?>
  <?= stat_card('Staff', (string) $counts['staff']) ?>
  <?= stat_card('Suspended', (string) $counts['suspended']) ?>
</section>

<section class="<?= CARD ?>">
  <form method="get" action="<?= e(url('admin/users.php')) ?>" class="flex flex-wrap items-end gap-3 border-b border-line p-4">
    <div class="min-w-[200px] flex-1"><label for="uq" class="<?= LABEL ?>">Search name, email or organisation</label>
      <input id="uq" name="q" type="search" value="<?= e($q) ?>" class="<?= INPUT ?>"></div>
    <div><label for="urole" class="<?= LABEL ?>">Role</label>
      <select id="urole" name="role" class="<?= SELECT ?> w-auto">
        <option value="">All roles</option>
        <?php foreach (['FREELANCER', 'CLIENT', 'ADMIN', 'MANAGER'] as $r): ?><option value="<?= $r ?>" <?= $role === $r ? 'selected' : '' ?>><?= e(label($r)) ?></option><?php endforeach; ?>
      </select></div>
    <div><label for="ustatus" class="<?= LABEL ?>">Status</label>
      <select id="ustatus" name="status" class="<?= SELECT ?> w-auto">
        <option value="">Any status</option>
        <?php foreach (['ACTIVE', 'SUSPENDED'] as $s): ?><option value="<?= $s ?>" <?= $status === $s ? 'selected' : '' ?>><?= e(label($s)) ?></option><?php endforeach; ?>
      </select></div>
    <button type="submit" class="<?= BTN_PRIMARY ?>">Search</button>
    <?php if ($q !== '' || $role !== '' || $status !== ''): ?><a href="<?= e(url('admin/users.php')) ?>" class="inline-flex h-11 items-center px-2 font-semibold text-body hover:text-ink">Reset</a><?php endif; ?>
  </form>
  <?php if ($users === []): ?>
    <div class="p-4"><?= empty_state('users', 'No accounts found', 'Try a different name or clear the filters.') ?></div>
  <?php else: ?>
  <div class="<?= TABLE_WRAP ?>">
    <table class="<?= TABLE ?> min-w-[720px]">
      <thead><tr class="<?= THEAD_ROW ?>"><th class="<?= TH_FIRST ?>">User</th><th class="<?= TH ?>">Role</th><th class="<?= TH ?>">Status</th><th class="<?= TH ?>">Joined</th><th class="<?= TH_FIRST ?> text-right">Action</th></tr></thead>
      <tbody>
      <?php foreach ($users as $u):
          $suspended = $u['account_status'] === 'SUSPENDED';
          $isStaff = in_array($u['role'], ['ADMIN', 'MANAGER'], true);
          $keep = ['user_id' => $u['user_id'], 'q' => $q, 'role_filter' => $role, 'status_filter' => $status]; ?>
        <tr class="<?= TR ?><?= $suspended ? ' bg-rose-50/40' : '' ?>">
          <td class="<?= TD_FIRST ?>"><p class="font-semibold"><?= e($u['full_name']) ?></p><p class="text-xs text-muted"><?= e($u['email']) ?><?= $u['organization_name'] ? ' · ' . e($u['organization_name']) : '' ?></p></td>
          <td class="<?= TD ?>"><?= e(label($u['role'])) ?></td>
          <td class="<?= TD ?>"><?= account_badge($u['account_status']) ?></td>
          <td class="<?= TD ?> text-body"><?= e(date_fmt($u['created_at'])) ?></td>
          <td class="<?= TD_FIRST ?> text-right">
            <?php if ($isStaff): ?><span class="text-xs text-muted">Staff account</span>
            <?php elseif ($suspended): ?><?= post_button(url('admin/users.php'), $keep + ['status' => 'ACTIVE'], 'Reactivate', BTN_SMALL . ' text-brand') ?>
            <?php else: ?><?= post_button(url('admin/users.php'), $keep + ['status' => 'SUSPENDED'], 'Suspend', BTN_SMALL . ' text-rose-700', 'Suspend ' . $u['full_name'] . '? They will not be able to sign in.') ?>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php endif; ?>
</section>
<?php require APP_ROOT . '/includes/layout_bottom.php'; ?>
