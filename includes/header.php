<?php
// includes/header.php - Shared header for all pages
require_once __DIR__ . '/../config.php';
$current_page = basename($_SERVER['PHP_SELF'], '.php');
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($page_title) ? $page_title . ' - ' : ''; ?>Planify</title>
    <link rel="stylesheet" href="<?php echo APP_URL; ?>css/style.css?v=<?php echo time(); ?>">
</head>
<body>
<div class="app-layout <?php echo !isLoggedIn() ? 'no-sidebar' : ''; ?>">

    <?php if (isLoggedIn()): ?>
    <!-- Sidebar -->
    <aside class="sidebar" id="sidebar">
        <a href="<?php echo APP_URL; ?>index.php" class="sidebar-logo" aria-label="Planify">
            <div class="board-icon" aria-hidden="true">
                <div class="col col-1"><span></span><span></span></div>
                <div class="col col-2"><span></span><span></span></div>
                <div class="col col-3"><span></span><span></span><span></span></div>
                <div class="checkmark"></div>
            </div>
        </a>

        <nav class="sidebar-nav">
            <a href="<?php echo APP_URL; ?>index.php" class="sidebar-link <?php echo $current_page == 'index' ? 'active' : ''; ?>" title="Dashboard">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="9"/><rect x="14" y="3" width="7" height="5"/><rect x="14" y="12" width="7" height="9"/><rect x="3" y="16" width="7" height="5"/></svg>
            </a>
            <a href="<?php echo APP_URL; ?>projects.php" class="sidebar-link <?php echo $current_page == 'projects' ? 'active' : ''; ?>" title="Projects">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 7h18M3 12h18M3 17h18"/></svg>
            </a>
            <?php if (isAdmin()): ?>
            <a href="<?php echo APP_URL; ?>admin.php" class="sidebar-link <?php echo $current_page == 'admin' ? 'active' : ''; ?>" title="Admin">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 1l9 5-9 5-9-5 9-5z"/><path d="M3 12l9 5 9-5"/><path d="M3 17l9 5 9-5"/></svg>
            </a>
            <?php endif; ?>
        </nav>

        <div class="sidebar-bottom">
            <?php
            $avatarSrc = !empty($_SESSION['profile_image'])
                ? APP_URL . 'uploads/' . $_SESSION['profile_image']
                : APP_URL . 'images/default-avatar.svg';
            ?>
        <a href="<?php echo APP_URL; ?>profile.php" class="sidebar-link <?php echo $current_page == 'profile' ? 'active' : ''; ?>" title="<?php echo sanitize($_SESSION['username']); ?>">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="8" r="4"/><path d="M4 20c0-4 4-6 8-6s8 2 8 6"/></svg>
            </a>
            <a href="<?php echo APP_URL; ?>logout.php" class="sidebar-link" title="Logout">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
            </a>
        </div>
    </aside>
    <?php endif; ?>

    <!-- Top bar (login/register için) -->
    <?php if (!isLoggedIn()): ?>
    <header class="site-header">
        <div class="container">
            <div class="header-inner">
                <a href="<?php echo APP_URL; ?>index.php" class="logo" aria-label="Planify">
                    <div class="board-icon" aria-hidden="true">
                        <div class="col col-1"><span></span><span></span></div>
                        <div class="col col-2"><span></span><span></span></div>
                        <div class="col col-3"><span></span><span></span><span></span></div>
                        <div class="checkmark"></div>
                    </div>
                    <span class="logo-text">Planify</span>
                </a>
                <div class="auth-links">
                    <a href="<?php echo APP_URL; ?>login.php" class="auth-link <?php echo $current_page == 'login' ? 'active' : ''; ?>">Login</a>
                    <span class="auth-divider"></span>
                    <a href="<?php echo APP_URL; ?>register.php" class="auth-link <?php echo $current_page == 'register' ? 'active' : ''; ?>">Register</a>
                </div>
            </div>
        </div>
    </header>
    <?php endif; ?>

    <div class="main-content <?php echo !isLoggedIn() ? 'no-sidebar' : ''; ?>">
        <?php if (isLoggedIn()): ?>
        <!-- Topbar -->
        <div class="topbar">
            <div class="topbar-left">
                <button class="drawer-toggle" id="drawerToggle" aria-label="Menu">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
                </button>
                <a href="<?php echo APP_URL; ?>index.php" class="topbar-logo">
                    <div class="board-icon" aria-hidden="true">
                        <div class="col col-1"><span></span><span></span></div>
                        <div class="col col-2"><span></span><span></span></div>
                        <div class="col col-3"><span></span><span></span><span></span></div>
                        <div class="checkmark"></div>
                    </div>
                    <span class="topbar-title">Planify</span>
                </a>
            </div>
            <div class="topbar-right">
                <a href="<?php echo APP_URL; ?>profile.php" class="topbar-icon-btn <?php echo $current_page == 'profile' ? 'active' : ''; ?>" title="Profile">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="8" r="4"/><path d="M4 20c0-4 4-6 8-6s8 2 8 6"/></svg>
                </a>
                <a href="<?php echo APP_URL; ?>logout.php" class="topbar-icon-btn" title="Logout">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                </a>
            </div>
        </div>

        <!-- Mobile Drawer -->
        <div class="drawer-overlay" id="drawerOverlay"></div>
        <nav class="drawer" id="drawer">
            <div class="drawer-header">
                <span class="drawer-title">Menu</span>
                <button class="drawer-close" id="drawerClose">&times;</button>
            </div>
            <div class="drawer-nav">
                <a href="<?php echo APP_URL; ?>index.php" class="drawer-link <?php echo $current_page == 'index' ? 'active' : ''; ?>">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="9"/><rect x="14" y="3" width="7" height="5"/><rect x="14" y="12" width="7" height="9"/><rect x="3" y="16" width="7" height="5"/></svg>
                    Dashboard
                </a>
                <a href="<?php echo APP_URL; ?>projects.php" class="drawer-link <?php echo $current_page == 'projects' ? 'active' : ''; ?>">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 7h18M3 12h18M3 17h18"/></svg>
                    Projects
                </a>
                <?php if (isAdmin()): ?>
                <a href="<?php echo APP_URL; ?>admin.php" class="drawer-link <?php echo $current_page == 'admin' ? 'active' : ''; ?>">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 1l9 5-9 5-9-5 9-5z"/><path d="M3 12l9 5 9-5"/><path d="M3 17l9 5 9-5"/></svg>
                    Admin
                </a>
                <?php endif; ?>
            </div>
            <div class="drawer-bottom">
                <a href="<?php echo APP_URL; ?>profile.php" class="drawer-link <?php echo $current_page == 'profile' ? 'active' : ''; ?>">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="8" r="4"/><path d="M4 20c0-4 4-6 8-6s8 2 8 6"/></svg>
                    Profile
                </a>
                <a href="<?php echo APP_URL; ?>logout.php" class="drawer-link">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                    Logout
                </a>
            </div>
        </nav>
        <?php endif; ?>

        <main class="site-main">
            <div class="container">
                <?php
                $flash = getFlash();
                if ($flash): ?>
                    <div class="flash <?php echo htmlspecialchars($flash['type']); ?>">
                        <?php echo sanitize($flash['message']); ?>
                    </div>
                <?php endif; ?>
