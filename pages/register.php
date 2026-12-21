<?php
require_once __DIR__ . '/../includes/bootstrap.php';
if (current_user()) {
    redirect('index.php');
}
$pageTitle = 'Join the club';
$activePage = '';
$inlineFormNotice = true;
require __DIR__ . '/../includes/header.php';
?>
<section class="auth-layout">
  <div class="auth-story">
    <span class="eyebrow">Good coffee. Good moments. Great rewards.</span>
    <h1>Your coffee<br>has a comeback.</h1>
    <p>Join SIP &amp; SOUL Rewards, keep your card in your pocket, and earn a free drink after <?= (int) setting('card_goal', '9') ?> qualifying purchases.</p>
    <div class="stamp-preview" aria-hidden="true"><span>01</span><span>02</span><span>03</span><span>04</span><span class="stamp-gift">✳</span></div>
    <p class="small-note">Stamps are added after a staff-verified qualifying purchase.</p>
  </div>
  <form class="form-card" method="post" action="<?= e(url('actions/register.php')) ?>">
    <div class="form-heading"><span class="eyebrow">SIP &amp; SOUL Rewards</span><h2>Make your card</h2><p>It only takes a minute.</p></div>
    <?php if ($notice): ?><div class="form-notice notice-<?= e($noticeType) ?>" role="<?= e($noticeRole) ?>"><?= e($notice['message']) ?></div><?php endif; ?>
    <?= csrf_field() ?>
    <label class="field"><span>Your name</span><input name="name" autocomplete="name" required minlength="2" maxlength="80"></label>
    <div class="field-row">
      <label class="field"><span>Phone number</span><input name="phone" type="tel" inputmode="numeric" autocomplete="tel-national" placeholder="09XXXXXXXXX" maxlength="11" pattern="09[0-9]{9}" data-ph-mobile required><small>Enter 11 digits starting with 09.</small></label>
      <label class="field"><span>Email</span><input name="email" type="email" autocomplete="email" required></label>
    </div>
    <label class="field"><span>Password</span><input name="password" type="password" autocomplete="new-password" minlength="8" required><small>At least 8 characters.</small></label>
    <button class="button button-dark button-wide" type="submit">Create my card <span aria-hidden="true">→</span></button>
    <p class="form-footnote">Already have a card? <a href="<?= e(url('pages/login.php')) ?>">Sign in</a></p>
  </form>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
