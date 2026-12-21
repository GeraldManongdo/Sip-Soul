</main>
<?php if (!empty($adminWorkspace)): ?>
  <footer class="admin-footer"><span><?= e(setting('shop_name', 'SIP & SOUL')) ?> · Rewards Club</span><span>Make every visit count.</span></footer>
</div>
</div>
<?php elseif (($activePage ?? '') === 'home'): ?>
<?php
$shopAddress = trim(setting('shop_address'));
$shopPhone = trim(setting('shop_phone'));
$shopPhoneLink = preg_replace('/[^0-9+]/', '', $shopPhone);
$shopEmail = trim(setting('shop_email'));
$shopHours = trim(setting('shop_hours'));
$shopInstagram = trim(setting('shop_instagram_url'));
$shopFacebook = trim(setting('shop_facebook_url'));
$shopInstagram = valid_http_url($shopInstagram) ? $shopInstagram : '';
$shopFacebook = valid_http_url($shopFacebook) ? $shopFacebook : '';
?>
<footer class="public-footer" id="contact">
  <div class="public-footer-main">
    <div class="public-footer-brand"><a href="<?= e(url('pages/home.php')) ?>"><?= e($shopName) ?></a><p>Good coffee. Good moments. Great rewards.</p><small>Thoughtful cups and warm welcomes, one visit at a time.</small></div>
    <div><h2>Find your way</h2><a href="<?= e(url('pages/home.php')) ?>#coffee">Our Coffee</a><a href="<?= e(url('pages/home.php')) ?>#rewards">Rewards</a><a href="<?= e(url('pages/home.php')) ?>#story">Our Story</a><a href="<?= e(url('pages/login.php')) ?>">Member Log In</a></div>
    <div><h2>Come by</h2><p>Address<br><span><?= e($shopAddress ?: 'Add your café address in Settings') ?></span></p><p>Opening hours<br><span><?= $shopHours !== '' ? nl2br(e($shopHours)) : 'Add your café hours in Settings' ?></span></p></div>
    <div><h2>Say hello</h2><p>Phone<br><span><?= $shopPhone !== '' ? '<a href="tel:' . e($shopPhoneLink) . '">' . e($shopPhone) . '</a>' : 'Add your café phone in Settings' ?></span></p><p>Email<br><span><?= $shopEmail !== '' ? '<a href="mailto:' . e($shopEmail) . '">' . e($shopEmail) . '</a>' : 'Add your café email in Settings' ?></span></p>
      <?php if ($shopInstagram || $shopFacebook): ?><div class="footer-social-links"><?php if ($shopInstagram): ?><a href="<?= e($shopInstagram) ?>" target="_blank" rel="noopener noreferrer">Instagram</a><?php endif; ?><?php if ($shopFacebook): ?><a href="<?= e($shopFacebook) ?>" target="_blank" rel="noopener noreferrer">Facebook</a><?php endif; ?></div><?php else: ?><small>Add official social links in Settings when available.</small><?php endif; ?>
    </div>
  </div>
  <div class="public-footer-bottom"><span>© <?= date('Y') ?> <?= e(strtoupper($shopName)) ?></span><span>Good coffee. Good company. All the little moments in between.</span></div>
</footer>
<?php else: ?>
<footer class="site-footer">
  <span>Made for the regulars.</span>
  <span><?= e(setting('shop_name', 'SIP & SOUL')) ?> · Rewards Club</span>
</footer>
<?php endif; ?>
<script src="<?= e(url('assets/js/app.js')) ?>?v=<?= (int) filemtime(__DIR__ . '/../assets/js/app.js') ?>-<?= (int) filesize(__DIR__ . '/../assets/js/app.js') ?>" defer></script>
<?php if (!empty($adminWorkspace)): ?>
  <script src="<?= e(url('assets/js/admin.js')) ?>?v=<?= (int) filemtime(__DIR__ . '/../assets/js/admin.js') ?>-<?= (int) filesize(__DIR__ . '/../assets/js/admin.js') ?>" defer></script>
<?php endif; ?>
<?php if (!empty($pageScripts)): ?>
  <?php foreach ($pageScripts as $script): ?>
    <script src="<?= e(url($script)) ?>" defer></script>
  <?php endforeach; ?>
<?php endif; ?>
</body>
</html>
