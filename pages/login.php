<?php
require_once __DIR__ . '/../includes/bootstrap.php';
if (current_user()) {
    redirect('index.php');
}
$pageTitle = 'Sign in';
$activePage = '';
$inlineFormNotice = true;
require __DIR__ . '/../includes/header.php';
?>
<section class="auth-layout">
  <div class="auth-story">
    <span class="eyebrow">SIP &amp; SOUL Rewards</span>
    <h1>Good to see<br>you again.</h1>
    <p>Sign in to find your card, see what you’ve earned, and pick up where you left off.</p>
    <div class="coffee-quote"><span>“</span><p>There’s always time for one more good cup.</p></div>
  </div>
  <form class="form-card" method="post" action="<?= e(url('actions/login.php')) ?>">
    <div class="form-heading"><span class="eyebrow">Welcome back</span><h2>Log in</h2><p>Use the Philippine mobile number connected to your account.</p></div>
    <?php if ($notice): ?><div class="form-notice notice-<?= e($noticeType) ?>" role="<?= e($noticeRole) ?>"><?= e($notice['message']) ?></div><?php endif; ?>
    <?= csrf_field() ?>
    <label class="field"><span>Mobile number</span><input name="identity" type="tel" inputmode="numeric" autocomplete="username" placeholder="09XXXXXXXXX" maxlength="11" pattern="09[0-9]{9}" data-ph-mobile required><small>Enter 11 digits starting with 09.</small></label>
    <label class="field"><span>Password</span><input name="password" type="password" autocomplete="current-password" required></label>
    <button class="button button-dark button-wide" type="submit">Log in <span aria-hidden="true">→</span></button>
    <p class="form-footnote">New to the club? <a href="<?= e(url('pages/register.php')) ?>">Make a loyalty card</a></p>
  </form>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
