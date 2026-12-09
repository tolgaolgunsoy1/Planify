<?php
// logout.php - Session Logout
require_once __DIR__ . '/config.php';

// Clear session data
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

// Restart session to set flash message
session_start();
setFlash('You have been logged out successfully.', 'info');
redirect(APP_URL . 'login.php');
