<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$user = require_role(['customer']);
$today = shop_today();
$query = db()->query("SELECT * FROM promos WHERE type = 'redeemable' AND active = 1 ORDER BY id DESC");
$promos = $query->fetchAll();
$offers = [];

foreach ($promos as $promo) {
    $periodKey = promo_period_key($promo, $user);
    $status = 'Available to redeem';
    $canRedeem = true;
    if ($promo['start_date'] && $today < $promo['start_date']) {
        $status = 'Starts ' . date('M j, Y', strtotime($promo['start_date']));
        $canRedeem = false;
    } elseif ($promo['end_date'] && $today > $promo['end_date']) {
        $status = 'Offer ended';
        $canRedeem = false;
    } elseif (($promo['frequency'] ?? '') === 'birthday_month' && empty($user['birthday'])) {
        $status = 'Add your birthday in Account to unlock this offer';
        $canRedeem = false;
    } elseif (($promo['frequency'] ?? '') === 'birthday_month'
        && substr((string) $user['birthday'], 5, 2) !== substr($today, 5, 2)) {
        $status = 'Available during your birthday month';
        $canRedeem = false;
    } elseif ($periodKey === null) {
        $status = 'Not available right now';
        $canRedeem = false;
    } else {
        $redemptionQuery = db()->prepare(
            'SELECT status, expires_at FROM promo_redemptions WHERE promo_id = ? AND user_id = ? AND period_key = ?'
        );
        $redemptionQuery->execute([(int) $promo['id'], (int) $user['id'], $periodKey]);
        $redemption = $redemptionQuery->fetch();
        if ($redemption && $redemption['status'] === 'redeemed') {
            $status = match ($promo['frequency']) {
                'daily' => 'Already redeemed today',
                'weekly' => 'Already redeemed this week',
                'monthly', 'birthday_month' => 'Already redeemed this month',
                default => 'Already redeemed by this account',
            };
            $canRedeem = false;
        } elseif ($redemption && $redemption['status'] === 'pending'
            && strtotime($redemption['expires_at'] . ' UTC') > time()) {
            $status = 'QR ready to show at the counter';
        } elseif ($redemption) {
            $status = 'Your previous QR expired — generate a new one';
        }
    }
    $offers[] = ['promo' => $promo, 'status' => $status, 'can_redeem' => $canRedeem];
}

$issuedPromo = null;
$issuedToken = '';
$issued = $_SESSION['promo_qr'] ?? null;
if (is_array($issued) && !empty($issued['id']) && !empty($issued['token'])) {
    $issuedQuery = db()->prepare(
        "SELECT r.id, r.token_hash, r.expires_at, p.*
         FROM promo_redemptions r JOIN promos p ON p.id = r.promo_id
         WHERE r.id = ? AND r.user_id = ? AND r.status = 'pending'"
    );
    $issuedQuery->execute([(int) $issued['id'], (int) $user['id']]);
    $candidate = $issuedQuery->fetch();
    $periodKey = $candidate ? promo_period_key($candidate, $user) : null;
    if ($candidate && $periodKey !== null
        && hash_equals((string) $candidate['token_hash'], hash('sha256', (string) $issued['token']))
        && strtotime($candidate['expires_at'] . ' UTC') > time()) {
        $issuedPromo = $candidate;
        $issuedToken = 'PROMO:' . $issued['token'];
    } else {
        unset($_SESSION['promo_qr']);
    }
}

$pageTitle = 'Promos';
$activePage = 'offers';
$navUser = $user;
$pageScripts = ['assets/vendor/qrcode.js', 'assets/js/offers.js'];
require __DIR__ . '/../includes/header.php';
?>
<section class="welcome-row">
  <div><span class="eyebrow">Good things, just for you</span><h1>Your promos.</h1><p class="lede">Choose an offer to get a short-lived QR code. A staff member will scan and confirm it when your purchase is ready.</p></div>
  <a class="quiet-link" href="<?= e(url('pages/card.php')) ?>">Back to my card <span aria-hidden="true">↗</span></a>
</section>

<?php if ($issuedPromo): ?>
  <section class="panel promo-qr-card">
    <div><span class="eyebrow">Ready at the counter</span><h2><?= e($issuedPromo['title']) ?></h2><p><?= e(promo_offer_label($issuedPromo)) ?> · <?= e(promo_frequency_label($issuedPromo)) ?></p><p class="muted">Show this code to staff before the offer is applied. It expires in 15 minutes and can only be used once.</p></div>
    <div class="promo-qr-content"><div class="qr-frame" id="promo-qr" data-promo-token="<?= e($issuedToken) ?>"></div><strong><?= e(promo_offer_label($issuedPromo)) ?></strong><small>Account-linked promo code</small></div>
  </section>
<?php endif; ?>

<section class="section-block member-offers">
  <div class="section-heading"><div><span class="eyebrow">Made for this moment</span><h2>Available offers</h2></div><span class="section-note">One use per account for each time period</span></div>
  <?php if (!$offers): ?>
    <div class="panel empty-state compact"><span class="empty-mark">✳</span><p>There are no redeemable promos right now. Check back soon.</p></div>
  <?php else: ?>
    <div class="member-offer-grid">
      <?php foreach ($offers as $offer): $promo = $offer['promo']; ?>
        <article class="member-offer-card">
          <div class="member-offer-art"><img src="<?= e(url($promo['image_path'] ?: 'assets/images/promo-cover.svg')) ?>" alt=""><span><?= e(promo_offer_label($promo)) ?></span></div>
          <div class="member-offer-body">
            <div class="promo-titleline"><h3><?= e($promo['title']) ?></h3><span class="member-offer-status"><?= e($offer['status']) ?></span></div>
            <p><?= e($promo['description'] ?: 'A little something from the coffee club.') ?></p>
            <?php if ($promo['offer_details']): ?><p class="member-offer-terms"><?= e($promo['offer_details']) ?></p><?php endif; ?>
            <small><?= e(promo_frequency_label($promo)) ?> · <?= e($promo['start_date'] ?: 'Available now') ?><?= $promo['end_date'] ? ' — ' . e($promo['end_date']) : '' ?></small>
            <?php if (str_starts_with($offer['status'], 'Add your birthday')): ?><a class="button button-outline button-small" href="<?= e(url('pages/profile.php')) ?>">Add birthday</a>
            <?php elseif ($offer['can_redeem']): ?>
              <form method="post" action="<?= e(url('actions/issue-promo-qr.php')) ?>" data-confirm="Generate a promo QR? This replaces any other promo QR you have open.">
                <?= csrf_field() ?><input type="hidden" name="promo_id" value="<?= (int) $promo['id'] ?>">
                <button class="button button-dark button-small" type="submit">Generate promo QR</button>
              </form>
            <?php endif; ?>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
