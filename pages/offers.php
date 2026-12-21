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

$selectedOffer = null;
if (!empty($showOfferDetail)) {
    $requestedId = (int) ($_GET['id'] ?? 0);
    foreach ($offers as $offer) {
        if ((int) $offer['promo']['id'] === $requestedId) {
            $selectedOffer = $offer;
            break;
        }
    }
    if (!$selectedOffer) {
        http_response_code(404);
    }
}
$pageTitle = $selectedOffer ? $selectedOffer['promo']['title'] : 'Promos';
$activePage = 'offers';
$navUser = $user;
$pageScripts = ['assets/vendor/qrcode.js', 'assets/js/offers.js'];
require __DIR__ . '/../includes/header.php';
?>
<?php if (!empty($showOfferDetail)): ?>
  <?php require __DIR__ . '/../includes/offer-detail.php'; ?>
  <?php require __DIR__ . '/../includes/footer.php'; ?>
  <?php return; ?>
<?php endif; ?>
<section class="welcome-row">
  <div><span class="eyebrow">Good things, just for you</span><h1>Your promos.</h1><p class="lede">Choose an offer to get a short-lived QR code. A staff member will scan and confirm it when your purchase is ready.</p></div>
  <a class="quiet-link" href="<?= e(url('pages/card.php')) ?>">Back to my card <span aria-hidden="true">↗</span></a>
</section>

<?php if ($issuedPromo): ?>
  <section class="panel promo-qr-card">
    <div><span class="eyebrow">Ready at the counter</span><h2><?= e($issuedPromo['title']) ?></h2><p><?= e(promo_offer_label($issuedPromo)) ?> · <?= e(promo_frequency_label($issuedPromo)) ?></p></div>
    <button class="button button-dark" type="button" data-dialog-open="promo-code-dialog">Show promo code</button>
  </section>
  <dialog class="code-dialog" id="promo-code-dialog" data-auto-open aria-labelledby="promo-code-title">
    <button class="code-dialog-close" type="button" data-dialog-close aria-label="Close code">×</button>
    <span class="eyebrow">Your selected offer</span>
    <h2 id="promo-code-title"><?= e($issuedPromo['title']) ?></h2>
    <p>Show this code to your barista before the offer is applied.</p>
    <div class="qr-frame" id="promo-qr" data-promo-token="<?= e($issuedToken) ?>"></div>
    <strong><?= e(promo_offer_label($issuedPromo)) ?></strong>
    <div class="promo-countdown" data-countdown="<?= max(0, strtotime($issuedPromo['expires_at'] . ' UTC') - time()) ?>">
      <span>Code expires in <b role="timer" aria-live="off"></b></span>
      <span class="countdown-track" aria-hidden="true"><i></i></span>
    </div>
  </dialog>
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
            <a class="offer-view-link" href="<?= e(url('pages/offer.php')) ?>?id=<?= (int) $promo['id'] ?>">View offer <span aria-hidden="true">→</span></a>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
