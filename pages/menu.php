<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$admin = require_role(['admin']);
$items = db()->query('SELECT * FROM menu_items ORDER BY sort_order, name')->fetchAll();
$pageTitle = 'Coffee menu';
$activePage = 'menu';
$navUser = $admin;
require __DIR__ . '/../includes/header.php';
?>
<section class="admin-page-head">
  <div><span class="eyebrow">Public menu</span><h1>Coffee menu</h1><p>Keep the featured menu, prices, and qualifying items current.</p></div>
  <a class="button button-dark" href="<?= e(url('pages/menu-form.php')) ?>">Add menu item <span aria-hidden="true">+</span></a>
</section>
<?php if (!$items): ?>
  <div class="panel empty-state compact"><span class="empty-mark">✳</span><p>No menu items yet. Add the drinks customers can order.</p></div>
<?php else: ?>
  <div class="admin-menu-grid">
    <?php foreach ($items as $item): ?>
      <article class="admin-menu-card">
        <img src="<?= e(url($item['image_path'])) ?>" alt="" loading="lazy">
        <div class="admin-menu-card-copy">
          <div class="admin-menu-title"><span><small><?= e($item['category']) ?></small><b><?= e($item['name']) ?></b></span><strong><?= e($item['price_label']) ?></strong></div>
          <p><?= e($item['description']) ?></p>
          <div class="admin-menu-tags"><span class="promo-status <?= $item['available'] ? 'promo-on' : '' ?>"><?= $item['available'] ? 'Available' : 'Hidden' ?></span><span class="promo-status <?= $item['qualifies_for_stamp'] ? 'promo-on' : '' ?>"><?= $item['qualifies_for_stamp'] ? 'Qualifies for stamp' : 'No stamp' ?></span></div>
          <div class="record-actions"><a class="button button-outline button-small" href="<?= e(url('pages/record.php?type=menu&id=' . (int) $item['id'])) ?>">View details</a><a class="button button-dark button-small" href="<?= e(url('pages/menu-form.php?id=' . (int) $item['id'])) ?>">Edit item</a></div>
        </div>
      </article>
    <?php endforeach; ?>
  </div>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
