<?php
// projects.php - Project List and Add New Project (CRUD)
require_once __DIR__ . '/config.php';

if (!isLoggedIn()) {
    setFlash('Please log in to manage your projects.', 'warning');
    redirect(APP_URL . 'login.php');
}

$user_id = (int)$_SESSION['user_id'];
$is_admin = isAdmin();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete_project') {
    $del_id = (int)($_POST['id'] ?? 0);
    if ($del_id > 0) {
        $chk = $pdo->prepare($is_admin ? "SELECT id FROM projects WHERE id=:id" : "SELECT id FROM projects WHERE id=:id AND user_id=:uid");
        $chk->execute($is_admin ? [':id'=>$del_id] : [':id'=>$del_id,':uid'=>$user_id]);
        if ($chk->fetch()) {
            $pdo->prepare("DELETE FROM projects WHERE id=:id")->execute([':id'=>$del_id]);
            setFlash('Project deleted.', 'success');
        }
    }
    redirect(APP_URL . 'projects.php?deleted=1');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'create_project') {
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');

    if (strlen($title) < 3 || strlen($title) > 120) {
        $errors[] = 'Project title must be between 3 and 120 characters.';
    }

    if (empty($errors)) {
        $stmt = $pdo->prepare("INSERT INTO projects (user_id, title, description) VALUES (:user_id, :title, :description)");
        $result = $stmt->execute([':user_id' => $user_id, ':title' => $title, ':description' => $description]);

        if ($result) {
            setFlash('New project created successfully.', 'success');
            redirect(APP_URL . 'projects.php');
        } else {
            $errors[] = 'An error occurred while creating the project.';
        }
    }
}

if ($is_admin) {
    $stmt = $pdo->query("
        SELECT p.*, u.username as owner_username,
               (SELECT COUNT(*) FROM tasks t WHERE t.project_id = p.id) as total_tasks,
               (SELECT COUNT(*) FROM tasks t WHERE t.project_id = p.id AND t.status = 'done') as completed_tasks
        FROM projects p
        JOIN users u ON p.user_id = u.id
        ORDER BY p.created_at DESC
    ");
} else {
    $stmt = $pdo->prepare("
        SELECT p.*, u.username as owner_username,
               (SELECT COUNT(*) FROM tasks t WHERE t.project_id = p.id) as total_tasks,
               (SELECT COUNT(*) FROM tasks t WHERE t.project_id = p.id AND t.status = 'done') as completed_tasks
        FROM projects p
        JOIN users u ON p.user_id = u.id
        WHERE p.user_id = :user_id
        ORDER BY p.created_at DESC
    ");
    $stmt->execute([':user_id' => $user_id]);
}
$projects = $stmt->fetchAll();

$page_title = 'Projects';
require_once __DIR__ . '/includes/header.php';
?>

<div class="page-header">
    <div>
        <h1 class="page-title">Projects</h1>
        <p class="page-subtitle">
            <?php echo $is_admin ? 'All user projects (Admin View)' : 'Manage and organise your projects'; ?>
        </p>
    </div>
    <div class="page-actions">
        <button class="btn btn-primary" data-modal-target="#newProjectModal">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
            New Project
        </button>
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

<?php if (empty($projects)): ?>
    <div class="empty-state">
        <p>You have no projects yet. Create a project first to start adding tasks.</p>
    </div>
<?php else: ?>
    <div class="grid-cards">
        <?php foreach ($projects as $proj): ?>
            <?php
                $total = (int)$proj['total_tasks'];
                $done  = (int)$proj['completed_tasks'];
                $pct   = $total > 0 ? round($done / $total * 100) : 0;
            ?>
            <div class="project-card" onclick="window.location='<?php echo APP_URL; ?>index.php?project_id=<?php echo $proj['id']; ?>'" style="cursor:pointer;">
                <div>
                    <div class="project-card-header">
                        <h2 class="project-title"><?php echo sanitize($proj['title']); ?></h2>
                        <?php if ($is_admin): ?>
                            <span class="badge badge-sm badge-admin"><?php echo sanitize($proj['owner_username']); ?></span>
                        <?php endif; ?>
                    </div>
                    <p class="task-description" style="margin-top: 0.5rem; color: rgba(255,255,255,0.5);">
                        <?php echo !empty($proj['description']) ? nl2br(sanitize($proj['description'])) : '<em style="color:rgba(255,255,255,0.25)">No description.</em>'; ?>
                    </p>
                </div>

                <div>
                    <div class="project-stats">
                        <span><strong><?php echo $total; ?></strong> Tasks</span>
                        <span>•</span>
                        <span><strong><?php echo $done; ?></strong> Done</span>
                        <span>•</span>
                        <span style="color: #10b981;"><strong><?php echo $pct; ?>%</strong></span>
                    </div>
                    <div style="margin-top: 0.5rem; height: 4px; background: rgba(255,255,255,0.1); border-radius: 4px; overflow:hidden;">
                        <div style="height:100%; width:<?php echo $pct; ?>%; background: #10b981; border-radius:4px; transition: width 0.3s;"></div>
                    </div>
                    <div class="form-actions" style="margin-top: 1rem; justify-content: space-between;">
                        <a href="<?php echo APP_URL; ?>index.php?project_id=<?php echo $proj['id']; ?>&open=task" class="btn btn-primary btn-sm" onclick="event.stopPropagation()">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                            Add Task
                        </a>
                        <div style="display:flex; gap:0.4rem;">
                            <a href="<?php echo APP_URL; ?>project_edit.php?id=<?php echo $proj['id']; ?>" class="btn btn-secondary btn-sm" onclick="event.stopPropagation()">Edit</a>
                            <form action="<?php echo APP_URL; ?>projects.php" method="POST" style="display:inline;" onsubmit="event.stopPropagation();" id="delForm<?php echo $proj['id']; ?>">
                                <input type="hidden" name="id" value="<?php echo $proj['id']; ?>">
                                <input type="hidden" name="action" value="delete_project">
                                <button type="button" class="btn btn-danger btn-sm" onclick="event.stopPropagation(); confirmDelete(<?php echo $proj['id']; ?>, '<?php echo addslashes(sanitize($proj['title'])); ?>')">Delete</button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<div class="modal-overlay" id="newProjectModal">
    <div class="modal-card">
        <div class="modal-header">
            <h3 class="modal-title">Create New Project</h3>
            <button class="modal-close" data-modal-close aria-label="Close">&times;</button>
        </div>
        <div class="modal-body">
            <form action="<?php echo APP_URL; ?>projects.php" method="POST" class="js-validate-project">
                <input type="hidden" name="action" value="create_project">

                <div class="form-group">
                    <label for="projectTitle" class="form-label">Project Title *</label>
                    <input type="text" id="projectTitle" name="title" class="form-control"
                           placeholder="e.g. Web Design Course Project" required minlength="3" maxlength="120">
                    <div class="form-error js-error-title"></div>
                </div>

                <div class="form-group">
                    <label for="projectDesc" class="form-label">Project Description</label>
                    <textarea id="projectDesc" name="description" class="form-control"
                              placeholder="Short notes and goals about the project..." maxlength="500"></textarea>
                    <div class="form-text">
                        <span>Optional</span>
                        <span class="char-counter">0 / 500</span>
                    </div>
                </div>

                <div class="form-actions" style="justify-content: flex-end;">
                    <button type="button" class="btn btn-secondary" data-modal-close>Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Project</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Delete Confirm Modal -->
<div class="modal-overlay" id="deleteConfirmModal">
    <div class="modal-card" style="max-width: 420px;">
        <div class="modal-header" style="background:#7f1d1d;">
            <h3 class="modal-title">Delete Project</h3>
            <button class="modal-close" onclick="document.getElementById('deleteConfirmModal').classList.remove('is-active')">&times;</button>
        </div>
        <div class="modal-body">
            <p style="color:rgba(255,255,255,0.85); margin-bottom:1.25rem;">Are you sure you want to delete <strong id="deleteProjectName"></strong>? This will also delete all its tasks. This action cannot be undone.</p>
            <label style="display:flex; align-items:center; gap:0.5rem; font-size:0.85rem; color:rgba(255,255,255,0.5); cursor:pointer;">
                <input type="checkbox" id="dontAskAgain" style="width:16px;height:16px;cursor:pointer;"> Don't ask me again
            </label>
            <div class="form-actions" style="justify-content:flex-end; margin-top:1.25rem;">
                <button class="btn btn-secondary" onclick="document.getElementById('deleteConfirmModal').classList.remove('is-active')">Cancel</button>
                <button class="btn btn-danger" id="confirmDeleteBtn">Delete</button>
            </div>
        </div>
    </div>
</div>

<script>
function confirmDelete(id, name) {
    if (localStorage.getItem('skipDeleteConfirm') === '1') {
        document.getElementById('delForm' + id).submit();
        return;
    }
    document.getElementById('deleteProjectName').textContent = '"' + name + '"';
    document.getElementById('confirmDeleteBtn').onclick = function() {
        if (document.getElementById('dontAskAgain').checked) {
            localStorage.setItem('skipDeleteConfirm', '1');
        }
        document.getElementById('delForm' + id).submit();
    };
    document.getElementById('deleteConfirmModal').classList.add('is-active');
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
