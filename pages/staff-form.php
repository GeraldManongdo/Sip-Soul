<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$admin = require_role(['admin']);
$id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
$member = null;
if ($id !== false && $id !== null) {
    $select = db()->prepare("SELECT id, name, phone, active, perm_stamp, perm_redeem FROM users WHERE id = ? AND role = 'cashier'");
    $select->execute([$id]);
    $member = $select->fetch() ?: null;
    if (!$member) {
        flash('That branch employee could not be found.', 'error');
        redirect('pages/staff.php');
    }
}
$pageTitle = $member ? 'Edit employee' : 'Add employee';
$activePage = 'staff';
$navUser = $admin;
require __DIR__ . '/../includes/header.php';
?>
<section class="admin-page-head">
  <div><span class="eyebrow">Branch employees</span><h1><?= $member ? 'Edit employee' : 'Add an employee' ?></h1><p>Set up a counter login and choose what the employee can do.</p></div>
  <a class="button button-outline" href="<?= e(url('pages/staff.php')) ?>">Back to employees</a>
</section>
<section class="panel admin-form-panel">
  <form method="post" action="<?= e(url($member ? 'actions/update-staff.php' : 'actions/create-staff.php')) ?>">
    <?= csrf_field() ?>
    <?php if ($member): ?><input type="hidden" name="id" value="<?= (int) $member['id'] ?>"><?php endif; ?>
    <div class="detail-form-grid">
      <label class="field"><span>Employee name</span><input name="name" minlength="2" maxlength="80" value="<?= e($member['name'] ?? '') ?>" required></label>
      <label class="field"><span>Phone number</span><input name="phone" type="tel" value="<?= e($member['phone'] ?? '') ?>" required></label>
      <label class="field detail-form-wide"><span><?= $member ? 'New password (optional)' : 'Temporary password' ?></span><input name="password" type="password" minlength="8" <?= $member ? '' : 'required' ?> autocomplete="new-password"><small><?= $member ? 'Leave blank to keep the current password.' : 'Use at least 8 characters and share it privately.' ?></small></label>
      <label class="check-line detail-form-wide"><input type="checkbox" name="active" <?= !$member || $member['active'] ? 'checked' : '' ?>> Employee can sign in</label>
      <div class="permission-list detail-form-wide">
        <label><input type="checkbox" name="perm_stamp" <?= !$member || $member['perm_stamp'] ? 'checked' : '' ?>> Add purchase stamps</label>
        <label><input type="checkbox" name="perm_redeem" <?= !$member || $member['perm_redeem'] ? 'checked' : '' ?>> Redeem rewards</label>
      </div>
    </div>
    <div class="form-actions"><a class="button button-outline" href="<?= e(url('pages/staff.php')) ?>">Cancel</a><button class="button button-dark" type="submit"><?= $member ? 'Save employee' : 'Create employee' ?></button></div>
  </form>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
