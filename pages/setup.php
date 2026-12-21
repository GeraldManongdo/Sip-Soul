<?php
require_once __DIR__ . '/../includes/bootstrap.php';

$admins = (int) db()->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn();
if ($admins > 0) {
    redirect('pages/login.php');
}

$pageTitle = 'Set up the shop';
$activePage = '';
require __DIR__ . '/../includes/header.php';
?>
<section class="auth-layout">
  <div class="auth-story">
    <span class="eyebrow">A good place to start</span>
    <h1>Make the first cup yours.</h1>
    <p>Set up the shop owner account. You can add your counter team once you’re in.</p>
    <div class="paper-note"><span class="note-mark">01</span><span>Your customer cards and rewards will live in your own MySQL database.</span></div>
  </div>
  <form class="form-card" method="post" action="<?= e(url('actions/setup.php')) ?>">
    <div class="form-heading"><span class="eyebrow">One-time setup</span><h2>Shop owner</h2></div>
    <?= csrf_field() ?>
    <label class="field"><span>Your name</span><input name="name" autocomplete="name" required minlength="2" maxlength="80"></label>
    <label class="field"><span>Phone number</span><input name="phone" type="tel" autocomplete="tel" required></label>
    <label class="field"><span>Email <i>optional</i></span><input name="email" type="email" autocomplete="email"></label>
    <label class="field"><span>Password</span><input name="password" type="password" autocomplete="new-password" minlength="8" required></label>
    <button class="button button-dark button-wide" type="submit">Create owner account <span aria-hidden="true">→</span></button>
    <p class="form-footnote">This page closes automatically after the first owner account is created.</p>
  </form>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
