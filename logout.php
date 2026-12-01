<?php
// logout.php - Oturum Kapatma
require_once __DIR__ . '/config.php';

// Session temizliği
$_SESSION = [];
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params["path"],
        $params["domain"],
        $params["secure"],
        $params["httponly"]
    );
}
session_destroy();

// Yeniden oturum başlatıp flash mesaj ekleyelim
session_start();
setFlash('Başarıyla çıkış yaptınız.', 'info');
redirect(APP_URL . 'login.php');
