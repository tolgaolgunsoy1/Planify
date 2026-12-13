<?php
require_once __DIR__ . '/config.php';

if (!isLoggedIn()) {
    http_response_code(401);
    exit;
}

$user_id  = (int)$_SESSION['user_id'];
$is_admin = isAdmin();

if ($is_admin) {
    $stmt = $pdo->query(
        "SELECT t.id, t.title, t.due_date, t.status
         FROM tasks t
         JOIN projects p ON t.project_id = p.id
         WHERE t.due_date IS NOT NULL
         ORDER BY t.due_date ASC"
    );
} else {
    $stmt = $pdo->prepare(
        "SELECT t.id, t.title, t.due_date, t.status
         FROM tasks t
         JOIN projects p ON t.project_id = p.id
         WHERE p.user_id = :uid AND t.due_date IS NOT NULL
         ORDER BY t.due_date ASC"
    );
    $stmt->execute([':uid' => $user_id]);
}

$events = [];
foreach ($stmt->fetchAll() as $row) {
    $color = $row['status'] === 'done' ? '#047857'
           : ($row['status'] === 'doing' ? '#2563eb' : '#475569');
    $events[] = [
        'id'    => $row['id'],
        'title' => $row['title'],
        'start' => $row['due_date'],
        'color' => $color,
        'url'   => APP_URL . 'task_edit.php?id=' . $row['id'],
    ];
}

header('Content-Type: application/json');
echo json_encode($events);
