<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/uploads.php';
require_role(['admin']);
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('pages/promos.php');
}
verify_csrf();

$title = trim((string) ($_POST['title'] ?? ''));
$description = trim((string) ($_POST['description'] ?? ''));
$type = (string) ($_POST['type'] ?? 'announcement');
$multiplier = filter_var($_POST['multiplier'] ?? 2, FILTER_VALIDATE_INT);
$offerType = (string) ($_POST['offer_type'] ?? '');
$frequency = (string) ($_POST['frequency'] ?? '');
$offerValueInput = trim((string) ($_POST['offer_value'] ?? ''));
$offerValue = null;
$offerDetails = trim((string) ($_POST['offer_details'] ?? ''));
$id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
$formUrl = $id ? 'pages/promo-form.php?id=' . $id : 'pages/promo-form.php';
$start = trim((string) ($_POST['start_date'] ?? '')) ?: null;
$end = trim((string) ($_POST['end_date'] ?? '')) ?: null;
$weekdays = array_values(array_unique(array_filter(
    array_map('strval', $_POST['weekdays'] ?? []),
    static fn (string $day): bool => in_array($day, ['0','1','2','3','4','5','6'], true)
)));
sort($weekdays);
$validDate = static function (?string $value): bool {
    if ($value === null) return true;
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
    return $date && $date->format('Y-m-d') === $value;
};

if ($title === '' || mb_strlen($title) > 80 || !in_array($type, ['announcement', 'multiplier', 'redeemable'], true)
    || ($type === 'multiplier' && ($multiplier === false || $multiplier < 2 || $multiplier > 5))
    || !$validDate($start) || !$validDate($end) || ($start && $end && $end < $start)) {
    flash('Check the promo title, dates, and multiplier.', 'error');
    redirect($formUrl);
}

if ($type === 'redeemable') {
    $validOfferTypes = ['bogo', 'percentage', 'fixed', 'free_item', 'custom'];
    $validFrequencies = ['daily', 'weekly', 'monthly', 'birthday_month', 'once'];
    $requiresDetails = in_array($offerType, ['bogo', 'free_item', 'custom'], true);
    if (!in_array($offerType, $validOfferTypes, true) || !in_array($frequency, $validFrequencies, true)
        || mb_strlen($offerDetails) > 255 || ($requiresDetails && $offerDetails === '')) {
        flash('Choose a valid offer and redemption schedule, and add the required offer details.', 'error');
        redirect($formUrl);
    }
    if (in_array($offerType, ['percentage', 'fixed'], true)) {
        if (!preg_match('/\A\d{1,8}(?:\.\d{1,2})?\z/', $offerValueInput)) {
            flash('Enter a valid discount value.', 'error');
            redirect($formUrl);
        }
        $offerValue = (float) $offerValueInput;
        if ($offerValue <= 0 || ($offerType === 'percentage' && $offerValue > 100) || ($offerType === 'fixed' && $offerValue > 1000000)) {
            flash('The discount value is outside the allowed range.', 'error');
            redirect($formUrl);
        }
    }
} else {
    $offerType = '';
    $frequency = '';
    $offerDetails = '';
}

try {
    $imagePath = store_uploaded_image('promo_image', 'promos');
} catch (RuntimeException $error) {
    flash($error->getMessage(), 'error');
    redirect($formUrl);
}

$active = $id
    ? (((string) ($_POST['active'] ?? '0') === '1') ? 1 : 0)
    : (isset($_POST['active']) ? 1 : 0);
$params = [
    $title,
    $description ?: null,
    $type,
    $type === 'multiplier' ? $multiplier : 1,
    $type === 'redeemable' ? $offerType : null,
    $type === 'redeemable' ? $offerValue : null,
    $type === 'redeemable' ? ($offerDetails ?: null) : null,
    $type === 'redeemable' ? $frequency : null,
    implode(',', $weekdays),
    $start,
    $end,
    $active,
];
if ($id) {
    if ($imagePath === null) {
        $save = db()->prepare('UPDATE promos SET title = ?, description = ?, type = ?, multiplier = ?, offer_type = ?, offer_value = ?, offer_details = ?, frequency = ?, weekdays = ?, start_date = ?, end_date = ?, active = ? WHERE id = ?');
        $save->execute([...$params, $id]);
        flash('Promo updated.', 'success');
    } else {
        $save = db()->prepare('UPDATE promos SET title = ?, description = ?, type = ?, multiplier = ?, offer_type = ?, offer_value = ?, offer_details = ?, frequency = ?, weekdays = ?, start_date = ?, end_date = ?, active = ?, image_path = ? WHERE id = ?');
        $save->execute([...$params, $imagePath, $id]);
        flash('Promotion artwork saved.', 'success');
    }
} else {
    $save = db()->prepare('INSERT INTO promos (title, description, type, multiplier, offer_type, offer_value, offer_details, frequency, weekdays, start_date, end_date, active, image_path) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
    $save->execute([...$params, $imagePath]);
    if (isset($_POST['notify'])) {
        $notice = db()->prepare(
            "INSERT INTO notifications (user_id, title, body)
             SELECT id, ?, ? FROM users WHERE role = 'customer' AND active = 1"
        );
        $notice->execute([$title, $description ?: 'A new offer is waiting at the shop.']);
    }
    flash('Promo added to the calendar.', 'success');
}
redirect('pages/promos.php');
