<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$admin = require_role(['admin']);
$id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
$reward = null;
if ($id !== false && $id !== null) {
    $select = db()->prepare('SELECT * FROM rewards WHERE id = ?');
    $select->execute([$id]);
    $reward = $select->fetch() ?: null;
    if (!$reward) {
        flash('That reward could not be found.', 'error');
        redirect('pages/rewards.php');
    }
}
$pageTitle = $reward ? 'Edit reward' : 'Add reward';
$activePage = 'rewards';
$navUser = $admin;
require __DIR__ . '/../includes/header.php';
?>
<section class="admin-page-head">
  <div><span class="eyebrow">Member treats</span><h1><?= $reward ? 'Edit reward' : 'Add a reward' ?></h1><p>Set the reward details, stamp cost, availability, and card artwork.</p></div>
  <a class="button button-outline" href="<?= e(url('pages/rewards.php')) ?>">Back to rewards</a>
</section>
<section class="panel admin-form-panel">
  <form method="post" enctype="multipart/form-data" action="<?= e(url('actions/save-reward.php')) ?>">
    <?= csrf_field() ?>
    <?php if ($reward): ?><input type="hidden" name="id" value="<?= (int) $reward['id'] ?>"><?php endif; ?>
    <div class="detail-form-grid">
      <label class="field"><span>Reward name</span><input name="name" maxlength="100" value="<?= e($reward['name'] ?? '') ?>" placeholder="A free pastry" required></label>
      <label class="field"><span>Stamps to redeem</span><input name="stamps_required" type="number" min="1" max="<?= max(1, (int) setting('card_goal', '9')) ?>" value="<?= (int) ($reward['stamps_required'] ?? 5) ?>" required><small>Reward costs cannot exceed the <?= (int) setting('card_goal', '9') ?>-stamp card goal.</small></label>
      <label class="field detail-form-wide"><span>Description</span><textarea name="description" rows="3" maxlength="255" placeholder="Any pastry from the counter"><?= e($reward['description'] ?? '') ?></textarea></label>
      <label class="field upload-field detail-form-wide"><span>Reward background image</span><input name="reward_image" type="file" accept="image/jpeg,image/png,image/webp"><small class="upload-hint"><?= $reward && $reward['image_path'] ? 'Choose a new image or leave empty to keep the current one.' : 'JPG, PNG, or WebP · up to 5 MB' ?></small></label>
      <?php if ($reward): ?>
        <label class="check-line detail-form-wide"><input type="checkbox" name="active" <?= $reward['active'] ? 'checked' : '' ?>> Available to customers</label>
      <?php else: ?>
        <label class="check-line detail-form-wide"><input type="checkbox" name="active" checked> Available to customers</label>
      <?php endif; ?>
    </div>
    <?php if ($reward): ?>
      <div class="form-art-preview"><img src="<?= e(url($reward['image_path'] ?: 'assets/images/reward-cover.svg')) ?>" alt="Current reward artwork"><span>Current artwork preview</span></div>
    <?php endif; ?>
    <div class="form-actions"><a class="button button-outline" href="<?= e(url('pages/rewards.php')) ?>">Cancel</a><button class="button button-dark" type="submit"><?= $reward ? 'Save changes' : 'Create reward' ?></button></div>
  </form>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
