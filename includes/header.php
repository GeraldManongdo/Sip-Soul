<?php
$pageTitle = $pageTitle ?? 'SIP & SOUL Coffee';
$activePage = $activePage ?? '';
$currentPublicPage = basename((string) ($_SERVER['SCRIPT_NAME'] ?? ''));
$navUser = $navUser ?? current_user();
$shopName = setting('shop_name', 'SIP & SOUL');
$notice = take_flash();
$adminWorkspace = $navUser && $navUser['role'] === 'admin' && !in_array($activePage, ['counter', 'home'], true);
$noticeType = $notice['type'] ?? 'info';
$noticeIcon = match ($noticeType) {
    'success' => '✓',
    'error' => '!',
    'warning' => '!',
    default => 'i',
};
$noticeRole = in_array($noticeType, ['error', 'warning'], true) ? 'alert' : 'status';
$adminSectionNames = [
    'admin' => 'Dashboard',
    'rewards' => 'Rewards',
    'promos' => 'Promos',
    'staff' => 'Branch employees',
    'menu' => 'Coffee menu',
    'transactions' => 'Activity',
    'settings' => 'Settings',
];
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#f5f0e8">
  <title><?= e($pageTitle) ?> · <?= e($shopName) ?></title>
  <link rel="icon" href="<?= e(url('assets/images/bean-mark.svg')) ?>" type="image/svg+xml">
  <link rel="stylesheet" href="<?= e(url('assets/css/app.css')) ?>?v=<?= (int) filemtime(__DIR__ . '/../assets/css/app.css') ?>-<?= (int) filesize(__DIR__ . '/../assets/css/app.css') ?>">
  <link rel="stylesheet" href="<?= e(url('assets/css/cafe-theme.css')) ?>?v=<?= (int) filemtime(__DIR__ . '/../assets/css/cafe-theme.css') ?>">
</head>
<body<?= $adminWorkspace ? ' class="admin-body"' : '' ?> style="--theme-accent: <?= e(theme_color()) ?>;">
<?php if ($notice && empty($inlineFormNotice)): ?>
  <div class="notice notice-<?= e($noticeType) ?> toast" id="flash-toast" role="<?= e($noticeRole) ?>" aria-live="<?= $noticeRole === 'alert' ? 'assertive' : 'polite' ?>">
    <span class="toast-icon" aria-hidden="true"><?= e($noticeIcon) ?></span>
    <span class="toast-message"><?= e($notice['message']) ?></span>
    <button class="toast-close" type="button" aria-label="Dismiss notification">×</button>
  </div>
<?php endif; ?>
<?php if ($adminWorkspace): ?>
<div class="admin-shell">
  <aside class="admin-sidebar" id="admin-sidebar" aria-label="Admin navigation">
    <a class="admin-brand" href="<?= e(url('pages/admin.php')) ?>">
      <img src="<?= e(url('assets/images/bean-mark.svg')) ?>" alt="" width="38" height="38">
      <span><b><?= e($shopName) ?></b><small>Loyalty operations</small></span>
    </a>
    <nav class="admin-side-nav" aria-label="Admin sections">
      <span class="side-nav-label">Workspace</span>
      <a class="<?= $activePage === 'admin' ? 'current' : '' ?>" href="<?= e(url('pages/admin.php')) ?>"<?= $activePage === 'admin' ? ' aria-current="page"' : '' ?>><span class="side-nav-icon">▦</span>Dashboard</a>
      <a class="<?= $activePage === 'rewards' ? 'current' : '' ?>" href="<?= e(url('pages/rewards.php')) ?>"<?= $activePage === 'rewards' ? ' aria-current="page"' : '' ?>><span class="side-nav-icon">✦</span>Rewards</a>
      <a class="<?= $activePage === 'promos' ? 'current' : '' ?>" href="<?= e(url('pages/promos.php')) ?>"<?= $activePage === 'promos' ? ' aria-current="page"' : '' ?>><span class="side-nav-icon">▣</span>Promos</a>
      <a class="<?= $activePage === 'staff' ? 'current' : '' ?>" href="<?= e(url('pages/staff.php')) ?>"<?= $activePage === 'staff' ? ' aria-current="page"' : '' ?>><span class="side-nav-icon">♙</span>Branch employees</a>
      <a class="<?= $activePage === 'menu' ? 'current' : '' ?>" href="<?= e(url('pages/menu.php')) ?>"<?= $activePage === 'menu' ? ' aria-current="page"' : '' ?>><span class="side-nav-icon">☕</span>Coffee menu</a>
      <a class="<?= $activePage === 'transactions' ? 'current' : '' ?>" href="<?= e(url('pages/transactions.php')) ?>"<?= $activePage === 'transactions' ? ' aria-current="page"' : '' ?>><span class="side-nav-icon">↗</span>Activity</a>
      <a href="<?= e(url('pages/counter.php')) ?>"><span class="side-nav-icon">⌕</span>Counter</a>
      <a class="<?= $activePage === 'settings' ? 'current' : '' ?>" href="<?= e(url('pages/settings.php')) ?>"<?= $activePage === 'settings' ? ' aria-current="page"' : '' ?>><span class="side-nav-icon">⚙</span>Settings</a>
    </nav>
    <div class="sidebar-bottom">
      <span>Make every visit count.</span>
      <small>SIP &amp; SOUL · REWARDS CLUB</small>
    </div>
    <div class="admin-account-bottom">
      <div class="admin-profile">
        <span class="admin-avatar"><?= e(strtoupper(substr($navUser['name'], 0, 1))) ?></span>
        <span><b><?= e($navUser['name']) ?></b><small>Shop administrator</small></span>
      </div>
      <form method="post" action="<?= e(url('actions/logout.php')) ?>">
        <?= csrf_field() ?>
        <button class="sidebar-signout" type="submit">Sign out</button>
      </form>
    </div>
  </aside>
  <div class="admin-workspace">
    <header class="admin-topbar">
      <button class="sidebar-toggle" id="sidebar-toggle" type="button" aria-controls="admin-sidebar" aria-expanded="false" aria-label="Open admin navigation"><span></span><span></span><span></span></button>
      <div class="admin-breadcrumb"><span><?= e($shopName) ?></span><b>/</b><strong><?= e($adminSectionNames[$activePage] ?? $pageTitle) ?></strong></div>
      <nav class="admin-site-links" aria-label="Coffee shop website">
        <?php foreach (['home' => 'Home', 'coffee' => 'Our Coffee', 'rewards' => 'Rewards', 'story' => 'Our Story', 'visit' => 'Contact'] as $section => $label): ?>
          <a href="<?= e(url('pages/home.php')) ?>#<?= e($section) ?>"><?= e($label) ?></a>
        <?php endforeach; ?>
      </nav>
    </header>
    <main class="page-shell admin-main">
<?php else: ?>
<header class="site-header<?= $activePage === 'home' ? ' home-site-header' : '' ?><?= $navUser && $navUser['role'] === 'customer' ? ' member-site-header' : '' ?>">
  <a class="brand" href="<?= e(url('pages/home.php')) ?>">
    <img src="<?= e(url('assets/images/bean-mark.svg')) ?>" alt="" width="34" height="34">
    <span><b><?= e($shopName) ?></b><small>COFFEE · REWARDS</small></span>
  </a>
  <button class="site-menu-toggle" type="button" aria-controls="site-navigation" aria-expanded="false" aria-label="Open navigation">
    <span></span><span></span><span></span>
  </button>
  <?php if (!$navUser || $activePage === 'home'): ?>
    <nav class="main-nav public-nav" id="site-navigation" aria-label="Main navigation">
      <div class="public-nav-links">
        <a href="<?= e(url('pages/home.php')) ?>#home">Home</a>
        <a href="<?= e(url('pages/home.php')) ?>#coffee">Our Coffee</a>
        <a href="<?= e(url('pages/home.php')) ?>#rewards">Rewards</a>
        <a href="<?= e(url('pages/home.php')) ?>#story">Our Story</a>
        <a href="<?= e(url('pages/home.php')) ?>#visit">Contact</a>
      </div>
      <div class="public-header-actions">
        <?php if ($navUser): ?>
          <a class="public-login-link" href="<?= e(url('index.php')) ?>"><?= $navUser['role'] === 'customer' ? 'My card' : 'Dashboard' ?></a>
          <form method="post" action="<?= e(url('actions/logout.php')) ?>"><?= csrf_field() ?><button class="public-join-link" type="submit">Sign out</button></form>
        <?php else: ?>
        <a class="public-login-link<?= $currentPublicPage === 'login.php' ? ' current' : '' ?>" href="<?= e(url('pages/login.php')) ?>"<?= $currentPublicPage === 'login.php' ? ' aria-current="page"' : '' ?>>Log in</a>
        <a class="public-join-link<?= $currentPublicPage === 'register.php' ? ' current' : '' ?>" href="<?= e(url('pages/register.php')) ?>"<?= $currentPublicPage === 'register.php' ? ' aria-current="page"' : '' ?>>Join Rewards</a>
        <?php endif; ?>
      </div>
    </nav>
  <?php else: ?>
    <nav class="main-nav<?= $navUser['role'] === 'customer' ? ' member-main-nav' : '' ?>" id="site-navigation" aria-label="Main navigation">
      <?php if ($navUser['role'] === 'customer'): ?>
        <div class="member-nav">
          <?php foreach (['card' => 'My card', 'offers' => 'Promos'] as $key => $label): ?>
            <a class="<?= $activePage === $key ? 'current' : '' ?>" href="<?= e(url('pages/' . $key . '.php')) ?>"<?= $activePage === $key ? ' aria-current="page"' : '' ?>><?= e($label) ?></a>
          <?php endforeach; ?>
        </div>
      <?php elseif ($navUser['role'] === 'cashier'): ?>
        <a class="<?= $activePage === 'counter' ? 'current' : '' ?>" href="<?= e(url('pages/counter.php')) ?>"<?= $activePage === 'counter' ? ' aria-current="page"' : '' ?>>Counter</a>
      <?php elseif ($activePage === 'counter'): ?>
        <a href="<?= e(url('pages/admin.php')) ?>">Dashboard</a>
        <a class="current" href="<?= e(url('pages/counter.php')) ?>" aria-current="page">Counter</a>
      <?php endif; ?>
      <?php if ($navUser['role'] === 'customer'): ?>
        <details class="member-dropdown">
          <summary><?= e($navUser['name']) ?><span class="dropdown-chevron" aria-hidden="true"></span></summary>
          <div class="member-dropdown-links">
            <a class="<?= $activePage === 'profile' ? 'current' : '' ?>" href="<?= e(url('pages/profile.php')) ?>"<?= $activePage === 'profile' ? ' aria-current="page"' : '' ?>>Account</a>
            <a class="<?= $activePage === 'history' ? 'current' : '' ?>" href="<?= e(url('pages/history.php')) ?>"<?= $activePage === 'history' ? ' aria-current="page"' : '' ?>>Activity</a>
            <form method="post" action="<?= e(url('actions/logout.php')) ?>"><?= csrf_field() ?><button class="text-button" type="submit">Sign out</button></form>
          </div>
        </details>
      <?php else: ?>
      <div class="header-user">
        <span class="user-name"><?= e($navUser['name']) ?></span>
        <form method="post" action="<?= e(url('actions/logout.php')) ?>">
          <?= csrf_field() ?>
          <button class="text-button" type="submit">Sign out</button>
        </form>
      </div>
      <?php endif; ?>
    </nav>
  <?php endif; ?>
</header>
<main class="page-shell<?= $activePage === 'home' ? ' home-main' : '' ?><?= $navUser && $navUser['role'] === 'customer' ? ' member-main' : '' ?>">
<?php endif; ?>
