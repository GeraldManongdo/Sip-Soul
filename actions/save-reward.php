<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/uploads.php';
require_role(['admin']);
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('pages/rewards.php');
}
verify_csrf();

$id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
$formUrl = $id ? 'pages/reward-form.php?id=' . $id : 'pages/reward-form.php';
$name = trim((string) ($_POST['name'] ?? ''));
$description = trim((string) ($_POST['description'] ?? ''));
$stamps = filter_var($_POST['stamps_required'] ?? null, FILTER_VALIDATE_INT);
$active = isset($_POST['active']) ? 1 : 0;
$cardGoal = max(1, (int) setting('card_goal', '9'));
if ($name === '' || mb_strlen($name) > 100 || !$stamps || $stamps < 1 || $stamps > $cardGoal) {
    flash('Add a reward name and a stamp cost from 1 to ' . $cardGoal . '.', 'error');
    redirect($formUrl);
}

try {
    $imagePath = store_uploaded_image('reward_image', 'rewards');
} catch (RuntimeException $error) {
    flash($error->getMessage(), 'error');
    redirect($formUrl);
}

if ($id) {
    if ($imagePath === null) {
        $save = db()->prepare('UPDATE rewards SET name = ?, description = ?, stamps_required = ?, active = ? WHERE id = ?');
        $save->execute([$name, $description ?: null, $stamps, $active, $id]);
    } else {
        $save = db()->prepare('UPDATE rewards SET name = ?, description = ?, stamps_required = ?, active = ?, image_path = ? WHERE id = ?');
        $save->execute([$name, $description ?: null, $stamps, $active, $imagePath, $id]);
    }
    flash('Reward details saved.', 'success');
} else {
    $save = db()->prepare('INSERT INTO rewards (name, description, stamps_required, active, image_path) VALUES (?, ?, ?, ?, ?)');
    $save->execute([$name, $description ?: null, $stamps, $active, $imagePath]);
    flash('Reward added to the menu.', 'success');
}
redirect('pages/rewards.php');
