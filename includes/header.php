<?php
// includes/header.php - Shared header for all pages
require_once __DIR__ . '/../config.php';
$current_page = basename($_SERVER['PHP_SELF'], '.php');
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($page_title) ? $page_title . ' - ' : ''; ?>Planify</title>
    <link rel="stylesheet" href="<?php echo APP_URL; ?>/css/style.css">
</head>
<body>
    <header class="site-header">
        <div class="container">
            <div class="header-inner">
                <a href="<?php echo APP_URL; ?>index.php" class="logo">
                    Planify
                </a>
                <nav class="main-nav" id="mainNav">
                    <?php if (isLoggedIn()): ?>
                        <a href="<?php echo APP_URL; ?>index.php" class="nav-link <?php echo $current_page == 'index' ? 'active' : ''; ?>">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="9"/><rect x="14" y="3" width="7" height="5"/><rect x="14" y="12" width="7" height="9"/><rect x="3" y="16" width="7" height="5"/></svg>
                            Dashboard
                        </a>
                        <a href="<?php echo APP_URL; ?>projects.php" class="nav-link <?php echo $current_page == 'projects' ? 'active' : ''; ?>">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 7h18M3 12h18M3 17h18"/></svg>
                            Projeler
                        </a>
                        <a href="<?php echo APP_URL; ?>profile.php" class="nav-link <?php echo $current_page == 'profile' ? 'active' : ''; ?>">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="8" r="4"/><path d="M4 20c0-4 4-6 8-6s8 2 8 6"/></svg>
                            Profil
                        </a>
                        <?php if (isAdmin()): ?>
                            <a href="<?php echo APP_URL; ?>admin.php" class="nav-link <?php echo $current_page == 'admin' ? 'active' : ''; ?>">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 1l9 5-9 5-9-5 9-5z"/><path d="M3 12l9 5 9-5"/><path d="M3 17l9 5 9-5"/><path d="M12 22V12"/></svg>
                                Admin
                            </a>
                        <?php endif; ?>
                    <?php endif; ?>
                </nav>
                <div class="header-actions">
                    <?php if (isLoggedIn()): ?>
                        <div class="user-menu">
                            <?php 
                            $avatarSrc = !empty($_SESSION['profile_image']) 
                                ? APP_URL . 'uploads/' . $_SESSION['profile_image'] 
                                : APP_URL . 'images/default-avatar.svg';
                            ?>
                            <a href="<?php echo APP_URL; ?>profile.php" class="user-profile-link" title="Profil Ayarları">
                                <img src="<?php echo $avatarSrc; ?>" alt="Profil" class="user-avatar" onerror="this.src='<?php echo APP_URL; ?>images/default-avatar.svg'">
                                <span class="user-name"><?php echo sanitize($_SESSION['username']); ?></span>
                                <span class="badge badge-sm badge-<?php echo $_SESSION['user_role'] === 'admin' ? 'admin' : 'member'; ?>">
                                    <?php echo ucfirst($_SESSION['user_role']); ?>
                                </span>
                            </a>
                            <a href="<?php echo APP_URL; ?>logout.php" class="btn btn-ghost btn-sm">Çıkış</a>
                        </div>
                    <?php else: ?>
                        <a href="<?php echo APP_URL; ?>login.php" class="btn btn-ghost btn-sm">Giriş</a>
                        <a href="<?php echo APP_URL; ?>register.php" class="btn btn-primary btn-sm">Kayıt</a>
                    <?php endif; ?>
                    <?php if (isLoggedIn()): ?>
                    <button class="menu-toggle" id="menuToggle" aria-label="Menü">
                        <span></span><span></span><span></span>
                    </button>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </header>

    <main class="site-main">
        <div class="container">
            <?php
            $flash = getFlash();
            if ($flash): ?>
                <div class="flash <?php echo $flash['type']; ?>">
                    <?php echo sanitize($flash['message']); ?>
                </div>
            <?php endif; ?>