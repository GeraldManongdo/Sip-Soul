<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$staff = require_role(['cashier', 'admin']);
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('pages/counter.php');
}
verify_csrf();
if ($staff['role'] !== 'admin' && !$staff['perm_redeem']) {
    flash('Your account does not have permission to redeem promos.', 'error');
    redirect('pages/counter.php');
}

$payload = trim((string) ($_POST['token'] ?? ''));
if (!preg_match('/\APROMO:([a-f0-9]{64})\z/i', $payload, $matches)) {
    flash('That is not a valid promo QR. Ask the member to reopen their promo code.', 'error');
    redirect('pages/counter.php');
}
$tokenHash = hash('sha256', strtolower($matches[1]));
$query = db()->prepare(
    "SELECT r.id, r.user_id, r.token_hash, r.expires_at
     FROM promo_redemptions r
     JOIN promos p ON p.id = r.promo_id
     JOIN users u ON u.id = r.user_id
     WHERE r.token_hash = ? AND r.status = 'pending' AND p.active = 1 AND u.active = 1"
);
$query->execute([$tokenHash]);
$redemption = $query->fetch();
if (!$redemption || strtotime($redemption['expires_at'] . ' UTC') <= time()) {
    flash('That promo QR has expired or was already used. Ask the member to generate a new one.', 'error');
    redirect('pages/counter.php');
}

$_SESSION['promo_scan'] = ['id' => (int) $redemption['id'], 'token_hash' => $tokenHash];
redirect('pages/counter.php?customer=' . (int) $redemption['user_id'] . '&promo_redemption=' . (int) $redemption['id']);
