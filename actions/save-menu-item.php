<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$admin = require_role(['admin']);
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('pages/menu.php');
}
verify_csrf();

$id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
$formUrl = $id ? 'pages/menu-form.php?id=' . $id : 'pages/menu-form.php';
$name = trim((string) ($_POST['name'] ?? ''));
$description = trim((string) ($_POST['description'] ?? ''));
$category = (string) ($_POST['category'] ?? '');
$priceLabel = trim((string) ($_POST['price_label'] ?? ''));
$imagePath = (string) ($_POST['image_path'] ?? '');
$sortOrder = filter_var($_POST['sort_order'] ?? null, FILTER_VALIDATE_INT);
$validCategories = ['Espresso', 'Iced coffee', 'Cold brew', 'Non-coffee', 'Pastry'];
$validImages = [
    'assets/images/sip-soul-brown-sugar.jpg',
    'assets/images/sip-soul-cold-brew.jpg',
    'assets/images/sip-soul-spanish-latte.jpg',
    'assets/images/coffee-americano-alt.jpg',
];

if ($name === '' || mb_strlen($name) > 100 || $description === '' || mb_strlen($description) > 255
    || !in_array($category, $validCategories, true) || $priceLabel === '' || mb_strlen($priceLabel) > 32
    || !in_array($imagePath, $validImages, true) || $sortOrder === false || $sortOrder < 0 || $sortOrder > 999) {
    flash('Check the menu item name, description, category, price, and display order.', 'error');
    redirect($formUrl);
}

try {
    if ($id) {
        $save = db()->prepare(
            'UPDATE menu_items SET name = ?, description = ?, category = ?, price_label = ?, image_path = ?, available = ?, qualifies_for_stamp = ?, sort_order = ? WHERE id = ?'
        );
        $save->execute([
            $name, $description, $category, $priceLabel, $imagePath,
            isset($_POST['available']) ? 1 : 0,
            isset($_POST['qualifies_for_stamp']) ? 1 : 0,
            $sortOrder, $id,
        ]);
        if ($save->rowCount() === 0) {
            $check = db()->prepare('SELECT 1 FROM menu_items WHERE id = ?');
            $check->execute([$id]);
            if (!$check->fetchColumn()) {
                flash('That menu item could not be found.', 'error');
                redirect('pages/menu.php');
            }
        }
        flash('Menu item saved.', 'success');
    } else {
        $save = db()->prepare(
            'INSERT INTO menu_items (name, description, category, price_label, image_path, available, qualifies_for_stamp, sort_order) VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $save->execute([
            $name, $description, $category, $priceLabel, $imagePath,
            isset($_POST['available']) ? 1 : 0,
            isset($_POST['qualifies_for_stamp']) ? 1 : 0,
            $sortOrder,
        ]);
        flash('Menu item added.', 'success');
    }
} catch (PDOException $error) {
    if (($error->errorInfo[1] ?? null) === 1062) {
        flash('A menu item with that name already exists.', 'error');
    } else {
        error_log('Menu item save failed: ' . $error->getMessage());
        flash('The menu item could not be saved.', 'error');
    }
    redirect($formUrl);
}
redirect('pages/menu.php');
