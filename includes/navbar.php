<?php
$navTitle    = $navTitle ?? 'Lost &amp; Found Portal';
$activeNav   = $activeNav ?? '';
$unreadCount = (int)($unreadCount ?? 0);
?>
<div class="navbar">
    <div class="logo-area">
        <div class="logo-icon"><i class="fas fa-search-location"></i></div>
        <h3><?= $navTitle ?></h3>
    </div>
    <div class="nav-links">
        <a href="index.php"><i class="fas fa-home"></i> Home</a>
        <a href="dashboard.php"<?= $activeNav === 'dashboard' ? ' class="active"' : '' ?>><i class="fas fa-tachometer-alt"></i> Dashboard</a>
        <a href="add_item.php"<?= $activeNav === 'add_item' ? ' class="active"' : '' ?>><i class="fas fa-plus-circle"></i> Add Item</a>
        <a href="browse.php"<?= $activeNav === 'browse' ? ' class="active"' : '' ?>><i class="fas fa-search"></i> Browse</a>
        <a href="my_items.php"<?= $activeNav === 'my_items' ? ' class="active"' : '' ?>><i class="fas fa-box"></i> My Items</a>
        <a href="notifications.php" class="nb<?= $activeNav === 'notifications' ? ' active' : '' ?>">
            <i class="fas fa-bell"></i> Alerts
            <?php if ($unreadCount > 0): ?><span class="bc"><?= $unreadCount ?></span><?php endif; ?>
        </a>
        <a href="logout.php" class="logout-link"><i class="fas fa-sign-out-alt"></i> Logout</a>
    </div>
</div>