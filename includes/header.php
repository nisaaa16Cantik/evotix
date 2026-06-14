<?php ?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($pageTitle) ? $pageTitle . ' — ' . SITE_NAME : SITE_NAME ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=DM+Sans:wght@400;500;700&family=DM+Mono&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= SITE_URL ?>/css/style.css">
</head>
<body>
<nav class="navbar">
    <div class="nav-inner">
        <a href="<?= SITE_URL ?>" class="logo">
            <span class="logo-evo">EVO</span><span class="logo-tix">TIX</span><span class="logo-dot">.ID</span>
        </a>
        <div class="nav-links">
            <a href="<?= SITE_URL ?>">Beranda</a>
            <a href="<?= SITE_URL ?>/pages/films.php">Film</a>
            <a href="<?= SITE_URL ?>/pages/cari.php">🔍 Cari</a>
            <a href="<?= SITE_URL ?>/pages/wilayah.php">📍 Bioskop</a>
            <a href="<?= SITE_URL ?>/pages/makanan.php">🍿 Makanan</a>
            <?php if (isLogin()): ?>
                <a href="<?= SITE_URL ?>/pages/riwayat.php">Tiket Saya</a>
                <a href="<?= SITE_URL ?>/pages/profil.php">👤 Profil</a>
                <?php if (isAdmin()): ?>
                    <a href="<?= SITE_URL ?>/pages/admin/dashboard.php" class="btn-admin">⚙️ Admin</a>
                <?php endif; ?>
                <a href="<?= SITE_URL ?>/pages/logout.php" class="btn-outline">Keluar</a>
            <?php else: ?>
                <a href="<?= SITE_URL ?>/pages/login.php" class="btn-outline">Masuk</a>
                <a href="<?= SITE_URL ?>/pages/register.php" class="btn-primary">Daftar</a>
            <?php endif; ?>
        </div>
        <button class="hamburger" onclick="toggleMenu()">☰</button>
    </div>
</nav>
<div class="mobile-menu" id="mobileMenu">
    <a href="<?= SITE_URL ?>">Beranda</a>
    <a href="<?= SITE_URL ?>/pages/films.php">Film</a>
    <a href="<?= SITE_URL ?>/pages/cari.php">🔍 Cari Film</a>
    <a href="<?= SITE_URL ?>/pages/wilayah.php">📍 Bioskop</a>
    <a href="<?= SITE_URL ?>/pages/makanan.php">🍿 Makanan</a>
    <?php if (isLogin()): ?>
        <a href="<?= SITE_URL ?>/pages/riwayat.php">Tiket Saya</a>
        <a href="<?= SITE_URL ?>/pages/profil.php">👤 Profil</a>
        <?php if (isAdmin()): ?><a href="<?= SITE_URL ?>/pages/admin/dashboard.php">⚙️ Admin</a><?php endif; ?>
        <a href="<?= SITE_URL ?>/pages/logout.php">Keluar</a>
    <?php else: ?>
        <a href="<?= SITE_URL ?>/pages/login.php">Masuk</a>
        <a href="<?= SITE_URL ?>/pages/register.php">Daftar</a>
    <?php endif; ?>
</div>
