<?php
// task_add.php - Add New Task (POST Handler)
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
    $due_time = !empty($_POST['due_time']) ? $_POST['due_time'] : null;
    $redirect_to = $_POST['redirect_to'] ?? (APP_URL . 'index.php');

    $allowed_statuses = ['to_do', 'doing', 'done'];
    if (!in_array($status, $allowed_statuses)) {
        $status = 'to_do';
    }

    if ($is_admin) {
        $pStmt = $pdo->prepare("SELECT id FROM projects WHERE id = :id LIMIT 1");
        $pStmt->execute([':id' => $project_id]);
    } else {
        $pStmt = $pdo->prepare("SELECT id FROM projects WHERE id = :id AND user_id = :user_id LIMIT 1");
        $pStmt->execute([':id' => $project_id, ':user_id' => $user_id]);
    }

    if (!$pStmt->fetch()) {
        setFlash('Invalid or unauthorised project selected.', 'danger');
        redirect($redirect_to);
    }

    if (strlen($title) < 3 || strlen($title) > 160) {
        setFlash('Task title must be between 3 and 160 characters.', 'danger');
        redirect($redirect_to);
    }

    if ($due_date !== null && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $due_date)) {
        $due_date = null;
    }
    if ($due_time !== null && !preg_match('/^\d{2}:\d{2}$/', $due_time)) {
        $due_time = null;
    }

    // Check if due_time column exists
    try {
        $hasTime = $pdo->query("SHOW COLUMNS FROM tasks LIKE 'due_time'")->rowCount() > 0;
    } catch (Exception $e) {
        $hasTime = false;
    }

    if ($hasTime) {
        $stmt = $pdo->prepare("INSERT INTO tasks (project_id, title, description, status, due_date, due_time) VALUES (:proj_id, :title, :desc, :status, :due, :due_time)");
        $result = $stmt->execute([':proj_id'=>$project_id,':title'=>$title,':desc'=>$description,':status'=>$status,':due'=>$due_date,':due_time'=>$due_time]);
    } else {
        $stmt = $pdo->prepare("INSERT INTO tasks (project_id, title, description, status, due_date) VALUES (:proj_id, :title, :desc, :status, :due)");
        $result = $stmt->execute([':proj_id'=>$project_id,':title'=>$title,':desc'=>$description,':status'=>$status,':due'=>$due_date]);
    }

    if ($result) {
        setFlash('Task added successfully.', 'success');
    } else {
        setFlash('An error occurred while adding the task.', 'danger');
    }

    redirect($redirect_to);
}

redirect(APP_URL . 'index.php');
