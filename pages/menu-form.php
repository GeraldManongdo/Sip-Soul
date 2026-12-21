<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$admin = require_role(['admin']);
$id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
$item = null;
if ($id !== false && $id !== null) {
    $select = db()->prepare('SELECT * FROM menu_items WHERE id = ?');
    $select->execute([$id]);
    $item = $select->fetch() ?: null;
    if (!$item) {
        flash('That menu item could not be found.', 'error');
        redirect('pages/menu.php');
    }
}
$images = [
    'assets/images/sip-soul-brown-sugar.jpg' => 'Brown sugar iced latte',
    'assets/images/sip-soul-cold-brew.jpg' => 'Cold brew',
    'assets/images/sip-soul-spanish-latte.jpg' => 'Spanish latte',
    'assets/images/coffee-americano-alt.jpg' => 'Americano',
];
$categories = ['Espresso', 'Iced coffee', 'Cold brew', 'Non-coffee', 'Pastry'];
$pageTitle = $item ? 'Edit menu item' : 'Add menu item';
$activePage = 'menu';
$navUser = $admin;
require __DIR__ . '/../includes/header.php';
?>
<section class="admin-page-head">
  <div><span class="eyebrow">Public menu</span><h1><?= $item ? 'Edit menu item' : 'Add a menu item' ?></h1><p>Prices start as placeholders so no unconfirmed prices are published.</p></div>
  <a class="button button-outline" href="<?= e(url('pages/menu.php')) ?>">Back to menu</a>
</section>
<section class="panel admin-form-panel">
  <form method="post" action="<?= e(url('actions/save-menu-item.php')) ?>">
    <?= csrf_field() ?>
    <?php if ($item): ?><input type="hidden" name="id" value="<?= (int) $item['id'] ?>"><?php endif; ?>
    <div class="detail-form-grid">
      <label class="field"><span>Drink or item name</span><input name="name" maxlength="100" value="<?= e($item['name'] ?? '') ?>" required></label>
      <label class="field"><span>Category</span><select name="category"><?php foreach ($categories as $category): ?><option value="<?= e($category) ?>" <?= ($item['category'] ?? 'Espresso') === $category ? 'selected' : '' ?>><?= e($category) ?></option><?php endforeach; ?></select></label>
      <label class="field detail-form-wide"><span>Description</span><textarea name="description" rows="3" maxlength="255" required><?= e($item['description'] ?? '') ?></textarea></label>
      <label class="field"><span>Price display</span><input name="price_label" maxlength="32" value="<?= e($item['price_label'] ?? '₱___') ?>" required><small>Keep ₱___ until the café confirms a price.</small></label>
      <label class="field"><span>Menu photo</span><select name="image_path"><?php foreach ($images as $path => $label): ?><option value="<?= e($path) ?>" <?= ($item['image_path'] ?? $path) === $path ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select></label>
      <label class="check-line detail-form-wide"><input type="checkbox" name="available" <?= !$item || $item['available'] ? 'checked' : '' ?>> Show as available on the public menu</label>
      <label class="check-line detail-form-wide"><input type="checkbox" name="qualifies_for_stamp" <?= !$item || $item['qualifies_for_stamp'] ? 'checked' : '' ?>> This item qualifies for purchase stamps</label>
      <label class="field"><span>Display order</span><input name="sort_order" type="number" min="0" max="999" value="<?= (int) ($item['sort_order'] ?? 10) ?>" required></label>
    </div>
    <?php if ($item): ?><div class="form-art-preview"><img src="<?= e(url($item['image_path'])) ?>" alt=""><span>Current menu photo</span></div><?php endif; ?>
    <div class="form-actions"><a class="button button-outline" href="<?= e(url('pages/menu.php')) ?>">Cancel</a><button class="button button-dark" type="submit"><?= $item ? 'Save menu item' : 'Create menu item' ?></button></div>
  </form>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
