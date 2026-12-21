<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$admin = require_role(['admin']);
$id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
$promo = null;
if ($id !== false && $id !== null) {
    $select = db()->prepare('SELECT * FROM promos WHERE id = ?');
    $select->execute([$id]);
    $promo = $select->fetch() ?: null;
    if (!$promo) {
        flash('That promotion could not be found.', 'error');
        redirect('pages/promos.php');
    }
}
$days = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];
$selectedDays = $promo ? array_filter(explode(',', (string) $promo['weekdays']), 'strlen') : [];
$pageTitle = $promo ? 'Edit promotion' : 'Create promotion';
$activePage = 'promos';
$navUser = $admin;
$pageScripts = ['assets/js/promo-form.js'];
require __DIR__ . '/../includes/header.php';
?>
<section class="admin-page-head">
  <div><span class="eyebrow">Shop updates</span><h1><?= $promo ? 'Edit promotion' : 'Create a promotion' ?></h1><p>Publish an announcement, stamp offer, or account-redeemable deal.</p></div>
  <a class="button button-outline" href="<?= e(url('pages/promos.php')) ?>">Back to promotions</a>
</section>
<section class="panel admin-form-panel">
  <form method="post" enctype="multipart/form-data" action="<?= e(url('actions/save-promo.php')) ?>">
    <?= csrf_field() ?>
    <?php if ($promo): ?><input type="hidden" name="id" value="<?= (int) $promo['id'] ?>"><?php endif; ?>
    <div class="detail-form-grid">
      <label class="field detail-form-wide"><span>Headline</span><input name="title" maxlength="80" value="<?= e($promo['title'] ?? '') ?>" placeholder="A little something for Wednesday" required></label>
      <label class="field detail-form-wide"><span>Post copy</span><textarea name="description" rows="4" maxlength="255" placeholder="Tell people what’s happening."><?= e($promo['description'] ?? '') ?></textarea></label>
      <label class="field"><span>Promotion type</span><select id="promo-type" name="type"><option value="announcement" <?= ($promo['type'] ?? 'announcement') === 'announcement' ? 'selected' : '' ?>>Shop announcement</option><option value="multiplier" <?= ($promo['type'] ?? '') === 'multiplier' ? 'selected' : '' ?>>Extra purchase stamps</option><option value="redeemable" <?= ($promo['type'] ?? '') === 'redeemable' ? 'selected' : '' ?>>Redeemable customer offer</option></select></label>
      <label class="field" id="stamp-multiplier-field" <?= ($promo['type'] ?? 'announcement') !== 'multiplier' ? 'hidden' : '' ?>><span>Stamp multiplier</span><select name="multiplier"><?php for ($multiplier = 2; $multiplier <= 5; $multiplier++): ?><option value="<?= $multiplier ?>" <?= (int) ($promo['multiplier'] ?? 2) === $multiplier ? 'selected' : '' ?>><?= $multiplier === 2 ? 'Double' : ($multiplier === 3 ? 'Triple' : $multiplier . '×') ?> stamps</option><?php endfor; ?></select></label>
      <fieldset class="offer-config detail-form-wide" id="offer-fields" <?= ($promo['type'] ?? '') !== 'redeemable' ? 'hidden' : '' ?>>
        <legend>Customer offer</legend>
        <div class="detail-form-grid">
          <label class="field"><span>Offer</span><select id="offer-type" name="offer_type">
            <option value="bogo" <?= ($promo['offer_type'] ?? '') === 'bogo' ? 'selected' : '' ?>>Buy one, get one</option>
            <option value="percentage" <?= ($promo['offer_type'] ?? '') === 'percentage' ? 'selected' : '' ?>>Percentage off</option>
            <option value="fixed" <?= ($promo['offer_type'] ?? '') === 'fixed' ? 'selected' : '' ?>>Fixed amount off</option>
            <option value="free_item" <?= ($promo['offer_type'] ?? '') === 'free_item' ? 'selected' : '' ?>>Free item</option>
            <option value="custom" <?= ($promo['offer_type'] ?? '') === 'custom' ? 'selected' : '' ?>>Custom offer</option>
          </select></label>
          <label class="field" id="offer-value-field" <?= !in_array(($promo['offer_type'] ?? ''), ['percentage', 'fixed'], true) ? 'hidden' : '' ?>><span id="offer-value-label">Discount value</span><input id="offer-value" name="offer_value" type="number" step="0.01" min="0.01" max="<?= ($promo['offer_type'] ?? '') === 'percentage' ? '100' : '1000000' ?>" value="<?= e($promo['offer_value'] ?? '') ?>"></label>
          <label class="field"><span>How often can each account redeem?</span><select name="frequency">
            <option value="daily" <?= ($promo['frequency'] ?? 'daily') === 'daily' ? 'selected' : '' ?>>Once per day</option>
            <option value="weekly" <?= ($promo['frequency'] ?? '') === 'weekly' ? 'selected' : '' ?>>Once per week</option>
            <option value="monthly" <?= ($promo['frequency'] ?? '') === 'monthly' ? 'selected' : '' ?>>Once per month</option>
            <option value="birthday_month" <?= ($promo['frequency'] ?? '') === 'birthday_month' ? 'selected' : '' ?>>Once during birthday month</option>
            <option value="once" <?= ($promo['frequency'] ?? '') === 'once' ? 'selected' : '' ?>>Once per account</option>
          </select></label>
          <label class="field detail-form-wide"><span>Offer details / terms</span><textarea name="offer_details" rows="2" maxlength="255" placeholder="e.g. Applies to regular-size lattes; one free drink of equal or lower value."><?= e($promo['offer_details'] ?? '') ?></textarea><small>Required for Buy 1 Get 1, free-item, and custom offers.</small></label>
        </div>
      </fieldset>
      <fieldset class="days-field detail-form-wide" id="weekdays-field" <?= ($promo['type'] ?? '') === 'redeemable' ? 'hidden' : '' ?>><legend>Days of the week <small>Leave clear for every day</small></legend><div class="days-grid"><?php foreach ($days as $index => $day): ?><label><input type="checkbox" name="weekdays[]" value="<?= $index ?>" <?= in_array((string) $index, $selectedDays, true) ? 'checked' : '' ?>><span><?= e($day) ?></span></label><?php endforeach; ?></div></fieldset>
      <label class="field"><span>Starts</span><input type="date" name="start_date" value="<?= e($promo['start_date'] ?? '') ?>"></label>
      <label class="field"><span>Ends</span><input type="date" name="end_date" value="<?= e($promo['end_date'] ?? '') ?>"></label>
      <label class="field upload-field detail-form-wide"><span>Promotion artwork</span><input name="promo_image" type="file" accept="image/jpeg,image/png,image/webp"><small class="upload-hint"><?= $promo && $promo['image_path'] ? 'Choose a new image or leave empty to keep the current one.' : 'JPG, PNG, or WebP · up to 5 MB' ?></small></label>
      <label class="check-line detail-form-wide"><input type="checkbox" name="active" <?= !$promo || $promo['active'] ? 'checked' : '' ?>> Promotion is active</label>
      <?php if (!$promo): ?><label class="permission-option detail-form-wide"><input type="checkbox" name="notify"> Send a note to customer inboxes now</label><?php endif; ?>
    </div>
    <?php if ($promo): ?>
      <div class="form-art-preview"><img src="<?= e(url($promo['image_path'] ?: 'assets/images/promo-cover.svg')) ?>" alt="Current promotion artwork"><span>Current artwork preview</span></div>
    <?php endif; ?>
    <div class="form-actions"><a class="button button-outline" href="<?= e(url('pages/promos.php')) ?>">Cancel</a><button class="button button-dark" type="submit"><?= $promo ? 'Save changes' : 'Publish promotion' ?></button></div>
  </form>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
