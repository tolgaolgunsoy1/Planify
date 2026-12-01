<?php
// task_add.php - Yeni Görev Ekleme (POST & Modal Handler)
require_once __DIR__ . '/config.php';

if (!isLoggedIn()) {
    redirect(APP_URL . 'login.php');
}

$user_id = (int)$_SESSION['user_id'];
$is_admin = isAdmin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $project_id = (int)($_POST['project_id'] ?? 0);
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $status = $_POST['status'] ?? 'to_do';
    $due_date = !empty($_POST['due_date']) ? $_POST['due_date'] : null;
    $redirect_to = $_POST['redirect_to'] ?? (APP_URL . 'index.php');

    // Durum kontrolü
    $allowed_statuses = ['to_do', 'doing', 'done'];
    if (!in_array($status, $allowed_statuses)) {
        $status = 'to_do';
    }

    // Yetki kontrolü: Proje bu kullanıcıya mı ait veya admin mi?
    if ($is_admin) {
        $pStmt = $pdo->prepare("SELECT id FROM projects WHERE id = :id LIMIT 1");
        $pStmt->execute([':id' => $project_id]);
    } else {
        $pStmt = $pdo->prepare("SELECT id FROM projects WHERE id = :id AND user_id = :user_id LIMIT 1");
        $pStmt->execute([':id' => $project_id, ':user_id' => $user_id]);
    }

    if (!$pStmt->fetch()) {
        setFlash('Geçersiz veya yetkisiz proje seçildi.', 'danger');
        redirect($redirect_to);
    }

    // Başlık doğrulaması
    if (strlen($title) < 3 || strlen($title) > 160) {
        setFlash('Görev başlığı 3 ile 160 karakter arasında olmalıdır.', 'danger');
        redirect($redirect_to);
    }

    // Teslim tarihi format kontrolü
    if ($due_date !== null && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $due_date)) {
        $due_date = null;
    }

    // Görevi Ekle (PDO Prepared Statement)
    $stmt = $pdo->prepare("INSERT INTO tasks (project_id, title, description, status, due_date) VALUES (:proj_id, :title, :desc, :status, :due)");
    $result = $stmt->execute([
        ':proj_id' => $project_id,
        ':title' => $title,
        ':desc' => $description,
        ':status' => $status,
        ':due' => $due_date
    ]);

    if ($result) {
        setFlash('Görev başarıyla eklendi.', 'success');
    } else {
        setFlash('Görev eklenirken bir hata oluştu.', 'danger');
    }

    redirect($redirect_to);
}

// GET ile gelinirse ana sayfaya yönlendir
redirect(APP_URL . 'index.php');
