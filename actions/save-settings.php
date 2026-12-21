<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_role(['admin']);
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('pages/settings.php');
}
verify_csrf();

$shop = trim((string) ($_POST['shop_name'] ?? ''));
$shopAddress = trim((string) ($_POST['shop_address'] ?? ''));
$shopPhone = trim((string) ($_POST['shop_phone'] ?? ''));
$shopEmail = strtolower(trim((string) ($_POST['shop_email'] ?? '')));
$shopHours = trim((string) ($_POST['shop_hours'] ?? ''));
$shopInstagram = trim((string) ($_POST['shop_instagram_url'] ?? ''));
$shopFacebook = trim((string) ($_POST['shop_facebook_url'] ?? ''));
$goal = filter_var($_POST['card_goal'] ?? null, FILTER_VALIDATE_INT);
$perVisit = filter_var($_POST['max_stamps_per_visit'] ?? null, FILTER_VALIDATE_INT);
$perDay = filter_var($_POST['max_stamps_per_day'] ?? null, FILTER_VALIDATE_INT);
$silver = filter_var($_POST['tier_silver'] ?? null, FILTER_VALIDATE_INT);
$gold = filter_var($_POST['tier_gold'] ?? null, FILTER_VALIDATE_INT);
$silverBonus = filter_var($_POST['tier_silver_bonus'] ?? null, FILTER_VALIDATE_INT);
$goldBonus = filter_var($_POST['tier_gold_bonus'] ?? null, FILTER_VALIDATE_INT);
$referralBonus = filter_var($_POST['referral_bonus_stamps'] ?? null, FILTER_VALIDATE_INT);
$birthdayName = trim((string) ($_POST['birthday_reward_name'] ?? ''));
$themeColor = trim((string) ($_POST['theme_color'] ?? ''));
$rolloverMode = (string) ($_POST['reward_rollover_mode'] ?? '');
$campaignStart = trim((string) ($_POST['campaign_start_date'] ?? ''));
$campaignEnd = trim((string) ($_POST['campaign_end_date'] ?? ''));
$eligibilityNote = trim((string) ($_POST['reward_eligibility_note'] ?? ''));
$maxActiveReward = (int) db()->query('SELECT COALESCE(MAX(stamps_required), 0) FROM rewards WHERE active = 1')->fetchColumn();
$validDate = static function (string $value): bool {
    if ($value === '') return true;
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
    return $date && $date->format('Y-m-d') === $value;
};

if ($shop === '' || mb_strlen($shop) > 80 || !$goal || $goal > 30
    || mb_strlen($shopAddress) > 200 || mb_strlen($shopPhone) > 40
    || ($shopEmail !== '' && (!filter_var($shopEmail, FILTER_VALIDATE_EMAIL) || mb_strlen($shopEmail) > 254))
    || mb_strlen($shopHours) > 500
    || ($shopInstagram !== '' && (mb_strlen($shopInstagram) > 255 || !valid_http_url($shopInstagram)))
    || ($shopFacebook !== '' && (mb_strlen($shopFacebook) > 255 || !valid_http_url($shopFacebook)))
    || !$perVisit || $perVisit > 20 || !$perDay || $perDay > 50
    || !$silver || !$gold || $gold <= $silver
    || $silverBonus === false || $silverBonus < 0 || $silverBonus > 20
    || $goldBonus === false || $goldBonus < 0 || $goldBonus > 20
    || $referralBonus === false || $referralBonus < 0 || $referralBonus > 20
    || $birthdayName === '' || mb_strlen($birthdayName) > 100
    || !$goal || $goal < $maxActiveReward
    || !in_array($rolloverMode, ['rollover', 'reset'], true)
    || !$validDate($campaignStart) || !$validDate($campaignEnd)
    || ($campaignStart !== '' && $campaignEnd !== '' && $campaignEnd < $campaignStart)
    || mb_strlen($eligibilityNote) > 200
    || !preg_match('/\A#[0-9a-fA-F]{6}\z/', $themeColor)) {
    flash('Check the shop name and settings. The card goal must cover every active reward cost.', 'error');
    redirect('pages/settings.php');
}

foreach ([
    'shop_name' => $shop,
    'shop_address' => $shopAddress,
    'shop_phone' => $shopPhone,
    'shop_email' => $shopEmail,
    'shop_hours' => $shopHours,
    'shop_instagram_url' => $shopInstagram,
    'shop_facebook_url' => $shopFacebook,
    'card_goal' => $goal,
    'max_stamps_per_visit' => $perVisit,
    'max_stamps_per_day' => $perDay,
    'tier_silver' => $silver,
    'tier_gold' => $gold,
    'tier_silver_bonus' => $silverBonus,
    'tier_gold_bonus' => $goldBonus,
    'referral_bonus_stamps' => $referralBonus,
    'birthday_reward_name' => $birthdayName,
    'theme_color' => $themeColor,
    'reward_rollover_mode' => $rolloverMode,
    'campaign_start_date' => $campaignStart,
    'campaign_end_date' => $campaignEnd,
    'reward_eligibility_note' => $eligibilityNote,
] as $key => $value) {
    save_setting($key, $value);
}
flash('Your shop settings have been saved.', 'success');
redirect('pages/settings.php');
