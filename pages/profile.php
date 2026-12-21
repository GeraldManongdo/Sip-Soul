<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$user = require_role(['customer']);
$pageTitle = 'Account';
$activePage = 'profile';
$navUser = $user;
require __DIR__ . '/../includes/header.php';
?>
<section class="welcome-row"><div><span class="eyebrow">The details behind your card</span><h1>Your account.</h1><p class="lede">Keep your contact details current. Your phone number is your sign-in.</p></div></section>
<form class="panel profile-form" method="post" action="<?= e(url('actions/save-profile.php')) ?>">
  <?= csrf_field() ?>
  <div class="settings-section"><span class="eyebrow">Your details</span><h2>About you</h2>
    <div class="field-row">
      <label class="field"><span>Name</span><input name="name" value="<?= e($user['name']) ?>" minlength="2" maxlength="80" required></label>
      <label class="field"><span>Phone number</span><input value="<?= e($user['phone']) ?>" disabled><small>Ask the shop if you need to change your number.</small></label>
    </div>
    <div class="field-row">
      <label class="field"><span>Email</span><input name="email" type="email" value="<?= e($user['email']) ?>"></label>
      <label class="field"><span>Birthday <i>one-time entry</i></span><?php if ($user['birthday']): ?><input type="hidden" name="birthday" value="<?= e($user['birthday']) ?>"><input type="date" value="<?= e($user['birthday']) ?>" disabled><?php else: ?><input name="birthday" type="date" max="<?= e(shop_today()) ?>"><?php endif; ?><small><?= $user['birthday'] ? 'Saved for your birthday treat.' : 'It cannot be changed once saved.' ?></small></label>
    </div>
  </div>
  <div class="settings-section"><span class="eyebrow">Keep your card yours</span><h2>Change password</h2><div class="field-row">
    <label class="field"><span>Current password</span><input name="current_password" type="password" autocomplete="current-password"></label>
    <label class="field"><span>New password <i>optional</i></span><input name="new_password" type="password" minlength="8" autocomplete="new-password"><small>Leave blank to keep your current password.</small></label>
  </div></div>
  <div class="settings-save"><button class="button button-dark" type="submit">Save account</button></div>
</form>
<?php require __DIR__ . '/../includes/footer.php'; ?>
