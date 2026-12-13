<?php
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

    try {
        $hasTime = true;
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
// GET: show add task form pre-filled with due_date
$prefill_due = isset($_GET['due_date']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['due_date']) ? $_GET['due_date'] : '';
$prefill_project = isset($_GET['project_id']) && is_numeric($_GET['project_id']) ? (int)$_GET['project_id'] : 0;

if ($is_admin) {
    $projStmt = $pdo->query("SELECT id, title FROM projects ORDER BY title ASC");
} else {
    $projStmt = $pdo->prepare("SELECT id, title FROM projects WHERE user_id = :uid ORDER BY title ASC");
    $projStmt->execute([':uid' => $user_id]);
}
$user_projects = $projStmt->fetchAll();

$page_title = 'Add Task';
require_once __DIR__ . '/includes/header.php';
?>
<div class="page-header">
    <h1 class="page-title">Add New Task</h1>
</div>
<div class="card-panel" style="max-width:600px;">
    <form action="<?= APP_URL ?>task_add.php" method="POST" class="js-validate-task">
        <input type="hidden" name="redirect_to" value="<?= htmlspecialchars($_SERVER['HTTP_REFERER'] ?? APP_URL . 'index.php') ?>">
        <div class="form-group">
            <label class="form-label">Project *</label>
            <select name="project_id" class="form-control" required>
                <?php foreach ($user_projects as $p): ?>
                    <option value="<?= $p['id'] ?>" <?= $prefill_project == $p['id'] ? 'selected' : '' ?>>
                        <?= sanitize($p['title']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <div class="form-error js-error-project"></div>
        </div>
        <div class="form-group">
            <label class="form-label">Task Title *</label>
            <input type="text" name="title" class="form-control" required minlength="3" maxlength="160">
            <div class="form-error js-error-title"></div>
        </div>
        <div class="form-group">
            <label class="form-label">Description</label>
            <textarea name="description" class="form-control" maxlength="500"></textarea>
            <div class="form-text"><span></span><span class="char-counter">0 / 500</span></div>
        </div>
        <div style="display:grid; grid-template-columns:1fr 1fr 1fr; gap:1rem;">
            <div class="form-group">
                <label class="form-label">Status</label>
                <select name="status" class="form-control">
                    <option value="to_do">To Do</option>
                    <option value="doing">Doing</option>
                    <option value="done">Done</option>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label">Due Date</label>
                <input type="date" name="due_date" class="form-control" value="<?= htmlspecialchars($prefill_due) ?>">
                <div class="form-error js-error-due"></div>
            </div>
            <div class="form-group">
                <label class="form-label">Due Time</label>
                <input type="time" name="due_time" class="form-control">
            </div>
        </div>
        <div class="form-actions">
            <a href="javascript:history.back()" class="btn btn-secondary">Cancel</a>
            <button type="submit" class="btn btn-primary">Save Task</button>
        </div>
    </form>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
