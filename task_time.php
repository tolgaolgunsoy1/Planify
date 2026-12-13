<?php
require_once __DIR__ . '/config.php';

if (!isLoggedIn()) {
    http_response_code(401);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$task_id = isset($data['task_id']) ? (int)$data['task_id'] : 0;
$seconds  = isset($data['seconds'])  ? (int)$data['seconds']  : 0;

if ($task_id <= 0 || $seconds <= 0) {
    http_response_code(400);
    exit;
}

$user_id  = (int)$_SESSION['user_id'];
$is_admin = isAdmin();

// Kullanıcının bu göreve erişimi var mı?
if ($is_admin) {
    $check = $pdo->prepare("SELECT id FROM tasks WHERE id = :id");
    $check->execute([':id' => $task_id]);
} else {
    $check = $pdo->prepare(
        "SELECT t.id FROM tasks t
         JOIN projects p ON t.project_id = p.id
         WHERE t.id = :id AND p.user_id = :uid"
    );
    $check->execute([':id' => $task_id, ':uid' => $user_id]);
}

if (!$check->fetch()) {
    http_response_code(403);
    exit;
}

$stmt = $pdo->prepare("UPDATE tasks SET spent_seconds = spent_seconds + :s WHERE id = :id");
$stmt->execute([':s' => $seconds, ':id' => $task_id]);

header('Content-Type: application/json');
echo json_encode(['ok' => true]);
