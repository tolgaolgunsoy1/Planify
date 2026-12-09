<?php
// task_edit.php - Edit and Delete Task
require_once __DIR__ . '/config.php';

if (!isLoggedIn()) {
    redirect(APP_URL . 'login.php');
}

$user_id = (int)$_SESSION['user_id'];
$is_admin = isAdmin();
$task_id = isset($_GET['id']) ? (int)$_GET['id'] : (int)($_POST['id'] ?? 0);

if ($task_id <= 0) {
    setFlash('Invalid task specified.', 'danger');
    redirect(APP_URL . 'index.php');
}

if ($is_admin) {
    $stmt = $pdo->prepare("
        SELECT t.*, p.title as project_title, p.user_id as project_owner_id
        FROM tasks t
        JOIN projects p ON t.project_id = p.id
        WHERE t.id = :id
        LIMIT 1
    ");
    $stmt->execute([':id' => $task_id]);
} else {
    $stmt = $pdo->prepare("
        SELECT t.*, p.title as project_title, p.user_id as project_owner_id
        FROM tasks t
        JOIN projects p ON t.project_id = p.id
        WHERE t.id = :id AND p.user_id = :user_id
        LIMIT 1
    ");
    $stmt->execute([':id' => $task_id, ':user_id' => $user_id]);
}
$task = $stmt->fetch();

if (!$task) {
    setFlash('Task not found or you do not have permission to access it.', 'danger');
    redirect(APP_URL . 'index.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete') {
    $delStmt = $pdo->prepare("DELETE FROM tasks WHERE id = :id");
    $delStmt->execute([':id' => $task_id]);

    setFlash('Task deleted successfully.', 'success');
    redirect(APP_URL . 'index.php?project_id=' . $task['project_id']);
}

if ($is_admin) {
    $projStmt = $pdo->query("SELECT id, title FROM projects ORDER BY title ASC");
} else {
    $projStmt = $pdo->prepare("SELECT id, title FROM projects WHERE user_id = :user_id ORDER BY title ASC");
    $projStmt->execute([':user_id' => $user_id]);
}
$available_projects = $projStmt->fetchAll();

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $project_id = (int)($_POST['project_id'] ?? 0);
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $status = $_POST['status'] ?? 'to_do';
    $due_date = !empty($_POST['due_date']) ? $_POST['due_date'] : null;
    $due_time = !empty($_POST['due_time']) ? $_POST['due_time'] : null;

    $allowed_statuses = ['to_do', 'doing', 'done'];
    if (!in_array($status, $allowed_statuses)) {
        $status = 'to_do';
    }

    if (strlen($title) < 3 || strlen($title) > 160) {
        $errors[] = 'Task title must be between 3 and 160 characters.';
    }

    if ($due_date !== null && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $due_date)) {
        $due_date = null;
    }

    if (empty($errors)) {
        $hasTime = $pdo->query("SHOW COLUMNS FROM tasks LIKE 'due_time'")->rowCount() > 0;
        if ($hasTime) {
            $upStmt = $pdo->prepare("UPDATE tasks SET project_id=:project_id, title=:title, description=:description, status=:status, due_date=:due_date, due_time=:due_time WHERE id=:id");
            $result = $upStmt->execute([':project_id'=>$project_id,':title'=>$title,':description'=>$description,':status'=>$status,':due_date'=>$due_date,':due_time'=>$due_time,':id'=>$task_id]);
        } else {
            $upStmt = $pdo->prepare("UPDATE tasks SET project_id=:project_id, title=:title, description=:description, status=:status, due_date=:due_date WHERE id=:id");
            $result = $upStmt->execute([':project_id'=>$project_id,':title'=>$title,':description'=>$description,':status'=>$status,':due_date'=>$due_date,':id'=>$task_id]);
        }

        if ($result) {
            setFlash('Task updated successfully.', 'success');
            redirect(APP_URL . 'index.php?project_id=' . $project_id);
        } else {
            $errors[] = 'An error occurred while updating the task.';
        }
    }
}

$page_title = 'Edit Task: ' . $task['title'];
require_once __DIR__ . '/includes/header.php';
?>

<div class="page-header">
    <div>
        <h1 class="page-title">Edit Task</h1>
        <p class="page-subtitle"><?php echo sanitize($task['project_title']); ?> &bull; #<?php echo $task['id']; ?></p>
    </div>
    <div class="page-actions">
        <a href="<?php echo APP_URL; ?>index.php?project_id=<?php echo $task['project_id']; ?>" class="btn btn-secondary btn-sm">Back</a>
    </div>
</div>

<?php if (!empty($errors)): ?>
    <div class="flash danger">
        <ul style="margin: 0; padding-left: 1.2rem;">
            <?php foreach ($errors as $err): ?>
                <li><?php echo sanitize($err); ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<div class="card-panel" style="max-width: 650px; margin: 0 auto;">
    <form action="<?php echo APP_URL; ?>task_edit.php" method="POST" class="js-validate-task">
        <input type="hidden" name="id" value="<?php echo $task['id']; ?>">

        <div class="form-group">
            <label for="taskProject" class="form-label">Project *</label>
            <select id="taskProject" name="project_id" class="form-control" required>
                <?php foreach ($available_projects as $p): ?>
                    <option value="<?php echo $p['id']; ?>" <?php echo $p['id'] == $task['project_id'] ? 'selected' : ''; ?>>
                        <?php echo sanitize($p['title']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <div class="form-error js-error-project"></div>
        </div>

        <div class="form-group">
            <label for="taskTitle" class="form-label">Task Title *</label>
            <input type="text" id="taskTitle" name="title" class="form-control"
                   value="<?php echo sanitize($task['title']); ?>" required minlength="3" maxlength="160">
            <div class="form-error js-error-title"></div>
        </div>

        <div class="form-group">
            <label for="taskDesc" class="form-label">Description</label>
            <textarea id="taskDesc" name="description" class="form-control"
                      maxlength="500"><?php echo sanitize($task['description'] ?? ''); ?></textarea>
            <div class="form-text">
                <span>Optional</span>
                <span class="char-counter">0 / 500</span>
            </div>
        </div>

        <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 1rem;">
            <div class="form-group">
                <label for="taskStatus" class="form-label">Status *</label>
                <select id="taskStatus" name="status" class="form-control" required>
                    <option value="to_do" <?php echo $task['status'] === 'to_do' ? 'selected' : ''; ?>>To Do</option>
                    <option value="doing" <?php echo $task['status'] === 'doing' ? 'selected' : ''; ?>>Doing</option>
                    <option value="done" <?php echo $task['status'] === 'done' ? 'selected' : ''; ?>>Done</option>
                </select>
            </div>

            <div class="form-group">
                <label for="taskDue" class="form-label">Due Date</label>
                <input type="date" id="taskDue" name="due_date" class="form-control"
                       value="<?php echo $task['due_date'] ? sanitize($task['due_date']) : ''; ?>">
                <div class="form-error js-error-due"></div>
            </div>

            <div class="form-group">
                <label for="taskDueTime" class="form-label">Due Time</label>
                <input type="time" id="taskDueTime" name="due_time" class="form-control"
                       value="<?php echo !empty($task['due_time']) ? sanitize(substr($task['due_time'], 0, 5)) : ''; ?>">
            </div>
        </div>

        <div class="form-actions" style="justify-content: space-between; margin-top: 1.5rem;">
            <form action="<?php echo APP_URL; ?>task_edit.php" method="POST" style="display:inline;" onsubmit="return confirm('Are you sure you want to delete this task?');">
                <input type="hidden" name="id" value="<?php echo $task['id']; ?>">
                <input type="hidden" name="action" value="delete">
                <button type="submit" class="btn btn-danger btn-sm">Delete Task</button>
            </form>
            <div style="display: flex; gap: 0.5rem;">
                <a href="<?php echo APP_URL; ?>index.php?project_id=<?php echo $task['project_id']; ?>" class="btn btn-secondary">Cancel</a>
                <button type="submit" class="btn btn-primary">Save Changes</button>
            </div>
        </div>
    </form>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
