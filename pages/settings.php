<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$admin = require_role(['admin']);
$pageTitle = 'System settings';
$activePage = 'settings';
$navUser = $admin;
require __DIR__ . '/../includes/header.php';
?>
<section class="admin-page-head">
  <div><span class="eyebrow">System configuration</span><h1>Settings</h1><p>Manage your coffee-club rules, workspace appearance, and public shop details.</p></div>
</section>
<form class="panel settings-form" method="post" action="<?= e(url('actions/save-settings.php')) ?>">
  <?= csrf_field() ?>
  <section class="settings-section">
    <span class="eyebrow">System design</span><h2>Workspace appearance</h2>
    <label class="field"><span>Primary accent color</span><div class="theme-color-field"><input type="color" name="theme_color" value="<?= e(theme_color()) ?>" aria-label="Primary accent color"><small>Defaults to SIP &amp; SOUL caramel. The rest of the coffee palette stays consistent.</small></div></label>
  </section>
  <section class="settings-section">
    <span class="eyebrow">Your place</span><h2>Shop identity</h2>
    <label class="field"><span>Shop name</span><input name="shop_name" value="<?= e(setting('shop_name', 'SIP & SOUL')) ?>" maxlength="80" required></label>
  </section>
  <section class="settings-section">
    <span class="eyebrow">Public website</span><h2>Shop contact details</h2>
    <div class="field-row">
      <label class="field"><span>Address</span><input name="shop_address" value="<?= e(setting('shop_address')) ?>" maxlength="200" placeholder="Street address and city"></label>
      <label class="field"><span>Public phone</span><input name="shop_phone" type="tel" value="<?= e(setting('shop_phone')) ?>" maxlength="40" placeholder="+63 ..."></label>
      <label class="field"><span>Public email</span><input name="shop_email" type="email" value="<?= e(setting('shop_email')) ?>" maxlength="254" placeholder="hello@example.com"></label>
    </div>
    <label class="field"><span>Opening hours</span><textarea name="shop_hours" rows="3" maxlength="500" placeholder="Add one opening-hours line per day or schedule."><?= e(setting('shop_hours')) ?></textarea><small>These details appear in the public website footer. Leave unknown details blank.</small></label>
    <div class="field-row">
      <label class="field"><span>Instagram page URL</span><input name="shop_instagram_url" type="url" value="<?= e(setting('shop_instagram_url')) ?>" maxlength="255" placeholder="https://instagram.com/your-shop"></label>
      <label class="field"><span>Facebook page URL</span><input name="shop_facebook_url" type="url" value="<?= e(setting('shop_facebook_url')) ?>" maxlength="255" placeholder="https://facebook.com/your-shop"></label>
    </div>
  </section>
  <section class="settings-section">
    <span class="eyebrow">Keep it fair</span><h2>Stamp limits</h2>
    <div class="field-row">
      <label class="field"><span>Qualifying stamps for a free drink</span><input name="card_goal" type="number" min="1" max="30" value="<?= (int) setting('card_goal', '9') ?>" required></label>
      <label class="field"><span>Max purchase stamps per visit</span><input name="max_stamps_per_visit" type="number" min="1" max="20" value="<?= (int) setting('max_stamps_per_visit', '5') ?>" required></label>
      <label class="field"><span>Max purchase stamps per day</span><input name="max_stamps_per_day" type="number" min="1" max="50" value="<?= (int) setting('max_stamps_per_day', '5') ?>" required></label>
    </div>
    <p class="micro-copy">The daily limit counts purchase stamps, not promo or milestone bonuses.</p>
  </section>
  <section class="settings-section">
    <span class="eyebrow">Reward rules</span><h2>Progress after redemption</h2>
    <div class="field-row">
      <label class="field"><span>What happens to stamps after a reward?</span><select name="reward_rollover_mode"><option value="rollover" <?= setting('reward_rollover_mode', 'rollover') === 'rollover' ? 'selected' : '' ?>>Keep stamps left after the reward cost</option><option value="reset" <?= setting('reward_rollover_mode', 'rollover') === 'reset' ? 'selected' : '' ?>>Reset progress to zero</option></select><small>Rollover keeps stamps left after redemption; reset clears the card.</small></label>
      <label class="field"><span>Campaign starts</span><input type="date" name="campaign_start_date" value="<?= e(setting('campaign_start_date')) ?>"><small>Leave blank for no start date.</small></label>
      <label class="field"><span>Campaign ends</span><input type="date" name="campaign_end_date" value="<?= e(setting('campaign_end_date')) ?>"><small>Leave blank for no end date.</small></label>
    </div>
    <label class="field"><span>Public eligibility note</span><textarea name="reward_eligibility_note" rows="2" maxlength="200"><?= e(setting('reward_eligibility_note', 'Stamps are added after a staff-verified purchase of a qualifying drink.')) ?></textarea><small>Set qualifying drinks in Coffee menu. The counter records a receipt reference for each qualifying purchase.</small></label>
  </section>
  <section class="settings-section">
    <span class="eyebrow">For the familiar faces</span><h2>Levels &amp; little extras</h2>
    <div class="field-row">
      <label class="field"><span>Silver at (lifetime purchase stamps)</span><input name="tier_silver" type="number" min="1" value="<?= (int) setting('tier_silver', '25') ?>" required></label>
      <label class="field"><span>Gold at (lifetime purchase stamps)</span><input name="tier_gold" type="number" min="2" value="<?= (int) setting('tier_gold', '60') ?>" required></label>
    </div>
    <div class="field-row">
      <label class="field"><span>Silver level-up bonus</span><input name="tier_silver_bonus" type="number" min="0" max="20" value="<?= (int) setting('tier_silver_bonus', '2') ?>" required></label>
      <label class="field"><span>Gold level-up bonus</span><input name="tier_gold_bonus" type="number" min="0" max="20" value="<?= (int) setting('tier_gold_bonus', '3') ?>" required></label>
      <label class="field"><span>Referral bonus (each friend)</span><input name="referral_bonus_stamps" type="number" min="0" max="20" value="<?= (int) setting('referral_bonus_stamps', '1') ?>" required></label>
    </div>
    <label class="field"><span>Birthday treat name</span><input name="birthday_reward_name" value="<?= e(setting('birthday_reward_name', 'Free birthday drink')) ?>" maxlength="100" required></label>
  </section>
  <div class="settings-save"><button class="button button-dark" type="submit">Save shop settings</button></div>
</form>
<?php require __DIR__ . '/../includes/footer.php'; ?>
