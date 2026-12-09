<?php
require_once __DIR__ . '/config.php';
try {
    $check = $pdo->query("SHOW COLUMNS FROM tasks LIKE 'due_time'");
    if ($check->rowCount() === 0) {
        $pdo->exec("ALTER TABLE tasks ADD COLUMN due_time TIME NULL DEFAULT NULL AFTER due_date");
        echo "OK: due_time column added.";
    } else {
        echo "Already exists.";
    }
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
