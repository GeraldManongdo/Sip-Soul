<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$staff = require_role(['cashier', 'admin']);
$search = trim((string) ($_GET['q'] ?? ''));
$maxPerVisit = max(1, (int) setting('max_stamps_per_visit', '5'));
$maxPerDay = max(1, (int) setting('max_stamps_per_day', '5'));
$customerId = filter_var($_GET['customer'] ?? null, FILTER_VALIDATE_INT);
$customer = null;
$results = [];
$menuItems = [];
$customerTransactions = [];
$promoRedemptionId = filter_var($_GET['promo_redemption'] ?? null, FILTER_VALIDATE_INT);
$promoRedemption = null;
$promoScanValid = false;
if ($customerId) {
    $select = db()->prepare("SELECT * FROM users WHERE id = ? AND role = 'customer'");
    $select->execute([$customerId]);
    $customer = $select->fetch() ?: null;
} elseif ($search !== '') {
    $select = db()->prepare(
        "SELECT * FROM users WHERE role = 'customer' AND active = 1
         AND (member_code = ? OR phone LIKE ? OR email LIKE ? OR name LIKE ?) ORDER BY (member_code = ?) DESC, name LIMIT 8"
    );
    $needle = '%' . $search . '%';
    $select->execute([strtoupper($search), $needle, $needle, $needle, strtoupper($search)]);
    $results = $select->fetchAll();
    if (count($results) === 1) {
        $customer = $results[0];
    }
}

$rewards = [];
$stampsToday = 0;
$birthdayReady = false;
if ($customer) {
    $rewardQuery = db()->query('SELECT * FROM rewards WHERE active = 1 ORDER BY stamps_required');
    $rewards = $rewardQuery->fetchAll();
    $menuItems = db()->query('SELECT id, name FROM menu_items WHERE available = 1 AND qualifies_for_stamp = 1 ORDER BY sort_order, name')->fetchAll();
    [$dayStart, $dayEnd] = local_day_range();
    $daily = db()->prepare("SELECT COALESCE(SUM(amount), 0) FROM transactions WHERE user_id = ? AND type = 'stamp' AND created_at >= ? AND created_at < ?");
    $daily->execute([(int) $customer['id'], $dayStart, $dayEnd]);
    $stampsToday = (int) $daily->fetchColumn();
    $remainingToday = max(0, $maxPerDay - $stampsToday);
    $activityQuery = db()->prepare(
        'SELECT t.type, t.amount, t.purchase_ref, t.reward_name, t.note, t.created_at,
                s.name AS staff_name, m.name AS menu_item_name
         FROM transactions t LEFT JOIN users s ON s.id = t.staff_id
         LEFT JOIN menu_items m ON m.id = t.menu_item_id
         WHERE t.user_id = ? ORDER BY t.id DESC LIMIT 8'
    );
    $activityQuery->execute([(int) $customer['id']]);
    $customerTransactions = $activityQuery->fetchAll();
    $remainingStamps = max(0, (int) setting('card_goal', '9') - (int) $customer['stamps']);
    $birthdayReady = $customer['birthday']
        && substr((string) $customer['birthday'], 5, 2) === substr(shop_today(), 5, 2)
        && (int) ($customer['birthday_claimed_year'] ?? 0) !== (int) substr(shop_today(), 0, 4);
}
$promoScan = $_SESSION['promo_scan'] ?? null;
if ($promoRedemptionId && $customer && is_array($promoScan)
    && (int) ($promoScan['id'] ?? 0) === $promoRedemptionId) {
    $promoQuery = db()->prepare(
        "SELECT r.id, r.user_id, r.token_hash, r.status, r.period_key, r.expires_at,
                p.title, p.active, p.active AS promo_active, p.type, p.offer_type, p.offer_value, p.offer_details, p.frequency, p.start_date, p.end_date,
                u.birthday
         FROM promo_redemptions r
         JOIN promos p ON p.id = r.promo_id
         JOIN users u ON u.id = r.user_id
         WHERE r.id = ? AND r.user_id = ?"
    );
    $promoQuery->execute([$promoRedemptionId, (int) $customer['id']]);
    $promoRedemption = $promoQuery->fetch() ?: null;
    if ($promoRedemption && hash_equals((string) ($promoScan['token_hash'] ?? ''), (string) $promoRedemption['token_hash'])) {
        $promoScanValid = $promoRedemption['status'] === 'pending'
            && strtotime($promoRedemption['expires_at'] . ' UTC') > time()
            && $promoRedemption['promo_active']
            && promo_period_key($promoRedemption, $promoRedemption) === $promoRedemption['period_key'];
    }
}
$recentQuery = db()->prepare(
    "SELECT t.*, u.name AS customer_name, u.member_code FROM transactions t
     JOIN users u ON u.id = t.user_id WHERE t.staff_id = ? AND t.type <> 'bonus'
     ORDER BY t.id DESC LIMIT 8"
);
$recentQuery->execute([(int) $staff['id']]);
$recent = $recentQuery->fetchAll();
$pageTitle = 'The counter';
$activePage = 'counter';
$navUser = $staff;
$pageScripts = ['assets/vendor/html5-qrcode.min.js', 'assets/js/counter.js'];
require __DIR__ . '/../includes/header.php';
?>
<section class="welcome-row counter-welcome"><div><span class="eyebrow">Front of house</span><h1>At the counter.</h1><p class="lede">Find a regular, add a visit, make their day.</p></div><span class="open-badge"><i></i> Ready for the next one</span></section>

<div class="counter-layout">
  <section class="panel lookup-panel">
    <div class="section-heading"><div><span class="eyebrow">Member lookup</span><h2>Who’s here?</h2></div><button class="button button-outline button-small" id="scan-toggle" type="button">Scan code</button></div>
    <form class="lookup-form" method="get" action="<?= e(url('pages/counter.php')) ?>">
      <input name="q" value="<?= e($search) ?>" placeholder="Name, email, phone, or member code" autocomplete="off" aria-label="Find a member">
      <button class="button button-dark" type="submit">Find member</button>
    </form>
    <p class="counter-scan-help">Scan a member card to open their account, or a promo QR to review and confirm its offer.</p>
    <div id="scanner-panel" class="scanner-panel" hidden><div id="qr-reader"></div><button id="scan-close" class="text-button" type="button">Close camera</button></div>
    <form id="promo-token-form" method="post" action="<?= e(url('actions/lookup-promo.php')) ?>" hidden><?= csrf_field() ?><input name="token" type="hidden"></form>
    <?php if ($search !== '' && !$customer && !$results): ?><p class="search-hint">No active member matched “<?= e($search) ?>”. Check the spelling or code.</p><?php endif; ?>
    <?php if (count($results) > 1): ?>
      <div class="member-results">
        <?php foreach ($results as $result): ?><a href="<?= e(url('pages/counter.php?customer=' . (int) $result['id'])) ?>"><span><b><?= e($result['name']) ?></b><small><?= e($result['email'] ?: $result['phone']) ?> · <?= e($result['member_code']) ?></small></span><span class="arrow">→</span></a><?php endforeach; ?>
      </div>
    <?php endif; ?>

    <?php if ($customer): ?>
      <div class="customer-panel">
        <div class="customer-heading"><div><span class="eyebrow">Member since <?= e(date('M Y', strtotime($customer['created_at']))) ?></span><h2><?= e($customer['name']) ?></h2><p><?= e($customer['phone']) ?> <span class="dot-sep">·</span> <?= e($customer['member_code']) ?></p></div><span class="tier-tag tier-<?= e($customer['tier']) ?>"><?= e(tier_label($customer['tier'])) ?></span></div>
        <div class="counter-stamp-count"><strong><?= (int) $customer['stamps'] ?></strong><span>stamps on their card</span></div>
        <div class="limit-line"><?= $stampsToday ?> of <?= $maxPerDay ?> purchase stamps today <span>·</span> up to <?= $maxPerVisit ?> per visit</div>
        <?php if ($staff['role'] === 'admin' || $staff['perm_stamp']): ?>
          <?php if ((int) $customer['stamps'] >= (int) setting('card_goal', '9')): ?>
            <p class="reward-ready-note">Reward available. Redeem a reward before adding more purchase stamps.</p>
          <?php elseif (!$menuItems): ?>
            <p class="reward-ready-note">No qualifying menu items are available. Update Coffee menu before adding stamps.</p>
          <?php elseif ($remainingToday === 0): ?>
            <p class="reward-ready-note">This member has reached today's purchase-stamp limit.</p>
          <?php else: ?>
            <form class="stamp-actions" method="post" action="<?= e(url('actions/stamp.php')) ?>">
              <?= csrf_field() ?><input type="hidden" name="customer_id" value="<?= (int) $customer['id'] ?>">
              <span class="action-label">Confirm qualifying purchase</span>
              <div class="purchase-detail-fields">
                <label class="field"><span>Receipt / transaction reference</span><input name="purchase_ref" minlength="3" maxlength="64" autocomplete="off" placeholder="Receipt number" required></label>
                <label class="field"><span>Qualifying item</span><select name="menu_item_id" required><?php foreach ($menuItems as $menuItem): ?><option value="<?= (int) $menuItem['id'] ?>"><?= e($menuItem['name']) ?></option><?php endforeach; ?></select></label>
              </div>
              <div class="stamp-confirm-row"><span class="action-label">Staff-confirmed stamps (<?= min($maxPerVisit, $remainingStamps, $remainingToday) ?> available for this visit)</span>
                <div class="stamp-buttons"><?php for ($i = 1; $i <= min($maxPerVisit, $remainingStamps, $remainingToday); $i++): ?><button class="stamp-button" name="amount" value="<?= $i ?>" type="submit">+<?= $i ?></button><?php endfor; ?></div>
              </div>
            </form>
          <?php endif; ?>
        <?php endif; ?>
        <?php if ($birthdayReady && ($staff['role'] === 'admin' || $staff['perm_redeem'])): ?>
          <form class="birthday-action" method="post" action="<?= e(url('actions/birthday.php')) ?>" data-confirm="Give this member their birthday treat?">
            <?= csrf_field() ?><input type="hidden" name="customer_id" value="<?= (int) $customer['id'] ?>"><span>Birthday month treat · <?= e(setting('birthday_reward_name', 'Free birthday drink')) ?></span><button class="button button-warm button-small" type="submit">Give treat</button>
          </form>
        <?php endif; ?>
        <?php if ($promoRedemptionId): ?>
          <section class="promo-confirm-panel">
            <?php if ($promoRedemption && $promoScanValid && ($staff['role'] === 'admin' || $staff['perm_redeem'])): ?>
              <span class="eyebrow">Account-linked offer</span><h3><?= e($promoRedemption['title']) ?></h3>
              <p><b><?= e(promo_offer_label($promoRedemption)) ?></b> · <?= e($promoRedemption['offer_details'] ?: 'See offer terms with the member.') ?></p>
              <p class="muted">Confirm only after applying this offer to the member’s current purchase. This QR can be used once.</p>
              <form method="post" action="<?= e(url('actions/redeem-promo.php')) ?>" data-confirm="Confirm that this promo has been applied to the purchase?">
                <?= csrf_field() ?><input type="hidden" name="redemption_id" value="<?= (int) $promoRedemption['id'] ?>">
                <button class="button button-dark button-small" type="submit">Confirm promo applied</button>
              </form>
            <?php elseif ($staff['role'] !== 'admin' && !$staff['perm_redeem']): ?>
              <p class="reward-ready-note">Your account does not have permission to redeem promos.</p>
            <?php else: ?>
              <p class="reward-ready-note">This promo QR is expired, used, or no longer eligible. Scan the member’s current promo code again.</p>
            <?php endif; ?>
          </section>
        <?php endif; ?>
        <div class="counter-rewards">
          <span class="action-label">Redeem a reward</span>
          <?php foreach ($rewards as $reward): $ready = (int) $customer['stamps'] >= (int) $reward['stamps_required']; ?>
            <form method="post" action="<?= e(url('actions/redeem.php')) ?>" data-confirm="Redeem <?= e($reward['name']) ?> for <?= (int) $reward['stamps_required'] ?> stamps?">
              <?= csrf_field() ?><input type="hidden" name="customer_id" value="<?= (int) $customer['id'] ?>"><input type="hidden" name="reward_id" value="<?= (int) $reward['id'] ?>">
              <span><b><?= e($reward['name']) ?></b><small><?= (int) $reward['stamps_required'] ?> stamps</small></span>
              <button class="button <?= $ready ? 'button-dark' : 'button-outline' ?> button-small" type="submit" <?= (!$ready || ($staff['role'] !== 'admin' && !$staff['perm_redeem'])) ? 'disabled' : '' ?>><?= $ready ? 'Redeem' : 'Not yet' ?></button>
            </form>
          <?php endforeach; ?>
          <?php if (!$rewards): ?><p class="muted">There are no active rewards yet.</p><?php endif; ?>
        </div>
        <div class="counter-member-history">
          <div class="section-heading"><div><span class="eyebrow">Member record</span><h2>Recent activity</h2></div><a class="quiet-link" href="<?= e(url('pages/transactions.php?q=' . rawurlencode($customer['member_code']))) ?>">Full audit trail ↗</a></div>
          <?php if (!$customerTransactions): ?><p class="muted">No activity recorded yet.</p><?php else: ?>
            <?php foreach ($customerTransactions as $activity): ?>
              <article><span><?= $activity['type'] === 'stamp' ? '+' . (int) $activity['amount'] : ($activity['type'] === 'redeem' ? 'Redeemed' : ($activity['type'] === 'bonus' ? '+' . (int) $activity['amount'] : 'Update')) ?></span><div><b><?= e($activity['menu_item_name'] ?: $activity['reward_name'] ?: $activity['note'] ?: ucfirst($activity['type'])) ?></b><small><?= e($activity['purchase_ref'] ? 'Ref ' . $activity['purchase_ref'] . ' · ' : '') ?><?= e($activity['staff_name'] ?: 'Shop') ?> · <?= e(date('M j, g:i a', strtotime($activity['created_at'] . ' UTC'))) ?></small></div></article>
            <?php endforeach; ?>
          <?php endif; ?>
        </div>
      </div>
    <?php endif; ?>
  </section>

  <aside class="panel recent-panel"><span class="eyebrow">Your shift</span><h2>Recent visits</h2>
    <?php if (!$recent): ?><p class="muted">Your first visit will appear here.</p><?php else: ?>
      <div class="recent-list"><?php foreach ($recent as $visit): ?><article><span class="recent-marker"><?= $visit['type'] === 'stamp' ? '＋' : '✳' ?></span><div><b><?= e($visit['customer_name']) ?></b><small><?= e($visit['type'] === 'stamp' ? 'Purchase stamps' : ($visit['reward_name'] ?: 'Reward redeemed')) ?> · <?= e(date('g:i a', strtotime($visit['created_at'] . ' UTC'))) ?></small></div><strong><?= (int) $visit['amount'] === 0 ? 'Free' : ((int) $visit['amount'] > 0 ? '+' : '') . (int) $visit['amount'] ?></strong></article><?php endforeach; ?></div>
    <?php endif; ?>
  </aside>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
