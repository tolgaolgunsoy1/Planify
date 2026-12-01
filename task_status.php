<?php
// task_status.php - Görev Durumunu Hızlı Güncelleme (To Do -> Doing -> Done)
require_once __DIR__ . '/config.php';

if (!isLoggedIn()) {
    redirect(APP_URL . 'login.php');
}

$user_id = (int)$_SESSION['user_id'];
$is_admin = isAdmin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(APP_URL . 'index.php');
}

$task_id = (int)($_POST['id'] ?? 0);
$new_status = $_POST['status'] ?? '';
$redirect_to = $_POST['redirect_to'] ?? (APP_URL . 'index.php');

$allowed = ['to_do', 'doing', 'done'];
if (!in_array($new_status, $allowed) || $task_id <= 0) {
    setFlash('Geçersiz görev veya durum belirtildi.', 'danger');
    redirect($redirect_to);
}

// Görevin ait olduğu projenin sahipliğini kontrol et
if ($is_admin) {
    $stmt = $pdo->prepare("
        SELECT t.id, t.title 
        FROM tasks t 
        JOIN projects p ON t.project_id = p.id 
        WHERE t.id = :id 
        LIMIT 1
    ");
    $stmt->execute([':id' => $task_id]);
} else {
    $stmt = $pdo->prepare("
        SELECT t.id, t.title 
        FROM tasks t 
        JOIN projects p ON t.project_id = p.id 
        WHERE t.id = :id AND p.user_id = :user_id 
        LIMIT 1
    ");
    $stmt->execute([':id' => $task_id, ':user_id' => $user_id]);
}
$task = $stmt->fetch();

if (!$task) {
    setFlash('Görev bulunamadı veya işlem yapma yetkiniz yok.', 'danger');
    redirect($redirect_to);
}

// Durumu güncelle
$upStmt = $pdo->prepare("UPDATE tasks SET status = :status WHERE id = :id");
$upStmt->execute([':status' => $new_status, ':id' => $task_id]);

$statusNames = [
    'to_do' => 'Yapılacaklar',
    'doing' => 'Yapılıyor',
    'done'  => 'Tamamlandı'
];

setFlash('"' . $task['title'] . '" görevi "' . ($statusNames[$new_status] ?? $new_status) . '" durumuna taşındı.', 'success');
redirect($redirect_to);
