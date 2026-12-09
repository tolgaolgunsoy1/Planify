<?php
// project_edit.php - Edit and Delete Project
require_once __DIR__ . '/config.php';

if (!isLoggedIn()) {
    redirect(APP_URL . 'login.php');
}

$user_id = (int)$_SESSION['user_id'];
$is_admin = isAdmin();
$project_id = isset($_GET['id']) ? (int)$_GET['id'] : (int)($_POST['id'] ?? 0);

if ($project_id <= 0) {
    setFlash('Invalid project specified.', 'danger');
    redirect(APP_URL . 'projects.php');
}

if ($is_admin) {
    $stmt = $pdo->prepare("SELECT * FROM projects WHERE id = :id LIMIT 1");
    $stmt->execute([':id' => $project_id]);
} else {
    $stmt = $pdo->prepare("SELECT * FROM projects WHERE id = :id AND user_id = :user_id LIMIT 1");
    $stmt->execute([':id' => $project_id, ':user_id' => $user_id]);
}
$project = $stmt->fetch();

if (!$project) {
    setFlash('Project not found or you do not have permission to access it.', 'danger');
    redirect(APP_URL . 'projects.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete') {
    $delStmt = $pdo->prepare("DELETE FROM projects WHERE id = :id");
    $delStmt->execute([':id' => $project_id]);

    setFlash('Project and all related tasks deleted successfully.', 'success');
    redirect(APP_URL . 'projects.php');
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');

    if (strlen($title) < 3 || strlen($title) > 120) {
        $errors[] = 'Project title must be between 3 and 120 characters.';
    }

    if (empty($errors)) {
        $updateStmt = $pdo->prepare("UPDATE projects SET title = :title, description = :description WHERE id = :id");
        $result = $updateStmt->execute([':title' => $title, ':description' => $description, ':id' => $project_id]);

        if ($result) {
            setFlash('Project updated successfully.', 'success');
            redirect(APP_URL . 'projects.php');
        } else {
            $errors[] = 'An error occurred while updating the project.';
        }
    }
}

$page_title = 'Edit Project: ' . $project['title'];
require_once __DIR__ . '/includes/header.php';
?>

<div class="page-header">
    <div>
        <h1 class="page-title">Edit Project</h1>
        <p class="page-subtitle"><?php echo sanitize($project['title']); ?></p>
    </div>
    <div class="page-actions">
        <a href="<?php echo APP_URL; ?>projects.php" class="btn btn-secondary btn-sm">Back</a>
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
    <form action="<?php echo APP_URL; ?>project_edit.php" method="POST" class="js-validate-project">
        <input type="hidden" name="id" value="<?php echo $project['id']; ?>">

        <div class="form-group">
            <label for="projectTitle" class="form-label">Project Title *</label>
            <input type="text" id="projectTitle" name="title" class="form-control"
                   value="<?php echo sanitize($project['title']); ?>" required minlength="3" maxlength="120">
            <div class="form-error js-error-title"></div>
        </div>

        <div class="form-group">
            <label for="projectDesc" class="form-label">Project Description</label>
            <textarea id="projectDesc" name="description" class="form-control"
                      maxlength="500"><?php echo sanitize($project['description'] ?? ''); ?></textarea>
            <div class="form-text">
                <span>Optional</span>
                <span class="char-counter">0 / 500</span>
            </div>
        </div>

        <div class="form-actions" style="justify-content: space-between;">
            <form action="<?php echo APP_URL; ?>project_edit.php" method="POST" style="display:inline;" onsubmit="return confirm('Delete this project and ALL its tasks?');">
                <input type="hidden" name="id" value="<?php echo $project['id']; ?>">
                <input type="hidden" name="action" value="delete">
                <button type="submit" class="btn btn-danger btn-sm">Delete Project</button>
            </form>
            <div style="display: flex; gap: 0.5rem;">
                <a href="<?php echo APP_URL; ?>projects.php" class="btn btn-secondary">Cancel</a>
                <button type="submit" class="btn btn-primary">Save Changes</button>
            </div>
        </div>
    </form>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
