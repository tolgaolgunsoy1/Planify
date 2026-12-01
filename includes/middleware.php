<?php
// includes/middleware.php - Auth checks
require_once __DIR__ . '/../config.php';

function requireLogin() {
    if (!isLoggedIn()) {
        $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'];
        redirect(APP_URL . 'login.php');
    }
}

function requireAdmin() {
    requireLogin();
    if (!isAdmin()) {
        setFlash('Bu sayfaya erişim yetkiniz yok.', 'error');
        redirect(APP_URL . 'index.php');
    }
}