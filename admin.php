<?php
// admin.php - Admin Panel
require_once __DIR__ . '/config.php';

if (!isLoggedIn()) {
    setFlash('Please log in.', 'warning');
    redirect(APP_URL . 'login.php');
}

if (!isAdmin()) {
    setFlash('You must have admin privileges to view this page.', 'danger');
    redirect(APP_URL . 'index.php');
}

// Delete user
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete_user') {
    $del_uid = (int)($_POST['user_id'] ?? 0);
    if ($del_uid > 0 && $del_uid !== (int)$_SESSION['user_id']) {
        $pdo->prepare("DELETE FROM users WHERE id = :id")->execute([':id' => $del_uid]);
        setFlash('User deleted.', 'success');
    }
    redirect(APP_URL . 'admin.php');
}
// 1. General Statistics
$userCount = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
$projectCount = $pdo->query("SELECT COUNT(*) FROM projects")->fetchColumn();
$taskCount = $pdo->query("SELECT COUNT(*) FROM tasks")->fetchColumn();
$doneCount = $pdo->query("SELECT COUNT(*) FROM tasks WHERE status = 'done'")->fetchColumn();
$overdueCount = $pdo->query("SELECT COUNT(*) FROM tasks WHERE due_date < CURDATE() AND status != 'done'")->fetchColumn();

// 2. User List and Statistics
$users = $pdo->query("
    SELECT u.*,
           (SELECT COUNT(*) FROM projects p WHERE p.user_id = u.id) as total_projects,
           (SELECT COUNT(*) FROM tasks t JOIN projects p2 ON t.project_id = p2.id WHERE p2.user_id = u.id) as total_tasks
    FROM users u
    ORDER BY u.created_at DESC
")->fetchAll();

// 3. Latest Tasks (All System)
$latestTasks = $pdo->query("
    SELECT t.*, p.title as project_title, u.username as owner_username
    FROM tasks t
    JOIN projects p ON t.project_id = p.id
    JOIN users u ON p.user_id = u.id
    ORDER BY t.created_at DESC
    LIMIT 10
")->fetchAll();

$page_title = 'Admin Panel';
require_once __DIR__ . '/includes/header.php';
?>

<div class="page-header">
    <div>
        <h1 class="page-title">Admin Panel</h1>
        <p class="page-subtitle">Overview of all users, projects and tasks across the system.</p>
    </div>
    <div class="page-actions">
        <a href="<?php echo APP_URL; ?>index.php" class="btn btn-secondary btn-sm">Back to Task Board</a>
    </div>
</div>

<!-- Statistics Cards -->
<div class="grid-cards" style="grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); margin-bottom: 2rem;">
    <div class="card-panel" style="margin-bottom: 0; text-align: center;">
        <div style="font-size: 2rem; font-weight: 800; color: #ffffff;"><?php echo $userCount; ?></div>
        <div style="font-size: 0.85rem; color: rgba(255,255,255,0.5); font-weight: 600;">Total Users</div>
    </div>
    <div class="card-panel" style="margin-bottom: 0; text-align: center;">
        <div style="font-size: 2rem; font-weight: 800; color: #ffffff;"><?php echo $projectCount; ?></div>
        <div style="font-size: 0.85rem; color: rgba(255,255,255,0.5); font-weight: 600;">Total Projects</div>
    </div>
    <div class="card-panel" style="margin-bottom: 0; text-align: center;">
        <div style="font-size: 2rem; font-weight: 800; color: #3b82f6;"><?php echo $taskCount; ?></div>
        <div style="font-size: 0.85rem; color: rgba(255,255,255,0.5); font-weight: 600;">Total Tasks</div>
    </div>
    <div class="card-panel" style="margin-bottom: 0; text-align: center;">
        <div style="font-size: 2rem; font-weight: 800; color: #10b981;"><?php echo $doneCount; ?></div>
        <div style="font-size: 0.85rem; color: rgba(255,255,255,0.5); font-weight: 600;">Completed Tasks</div>
    </div>
    <div class="card-panel" style="margin-bottom: 0; text-align: center; border-left: 4px solid #e74c3c;">
        <div style="font-size: 2rem; font-weight: 800; color: #e74c3c;"><?php echo $overdueCount; ?></div>
        <div style="font-size: 0.85rem; color: #e74c3c; font-weight: 600;">Overdue Tasks</div>
    </div>
</div>

<!-- Users Table -->
<div class="card-panel">
    <h2 style="font-size: 1.25rem; font-weight: 700; color: rgba(255,255,255,0.8); margin-bottom: 1rem;">Registered Users</h2>
    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Profile</th>
                    <th>Username</th>
                    <th>Email</th>
                    <th>Role</th>
                    <th>Projects</th>
                    <th>Tasks</th>
                    <th>Registered At</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($users as $u): ?>
                    <tr>
                        <td>#<?php echo $u['id']; ?></td>
                        <td>
                            <?php 
                            $avatarSrc = !empty($u['profile_image']) 
                                ? APP_URL . 'uploads/' . $u['profile_image'] 
                                : APP_URL . 'images/default-avatar.svg';
                            ?>
                            <img src="<?php echo $avatarSrc; ?>" alt="" style="width: 28px; height: 28px; border-radius: 50%; object-fit: cover;">
                        </td>
                        <td><strong><?php echo sanitize($u['username']); ?></strong></td>
                        <td><?php echo sanitize($u['email']); ?></td>
                        <td>
                            <span class="badge badge-sm badge-<?php echo $u['role'] === 'admin' ? 'admin' : 'member'; ?>">
                                <?php echo ucfirst($u['role']); ?>
                            </span>
                        </td>
                        <td><?php echo (int)$u['total_projects']; ?></td>
                        <td><?php echo (int)$u['total_tasks']; ?></td>
                        <td><?php echo date('d.m.Y H:i', strtotime($u['created_at'])); ?></td>
                        <td>
                            <?php if ($u['id'] !== (int)$_SESSION['user_id']): ?>
                                <form method="POST" action="<?php echo APP_URL; ?>admin.php" style="display:inline;" onsubmit="return confirmUserDelete(event, '<?php echo addslashes(sanitize($u['username'])); ?>')">
                                    <input type="hidden" name="action" value="delete_user">
                                    <input type="hidden" name="user_id" value="<?php echo $u['id']; ?>">
                                    <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                                </form>
                            <?php else: ?>
                                <span style="color:rgba(255,255,255,0.3); font-size:0.8rem;">You</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Latest Tasks Table -->
<div class="card-panel">
    <h2 style="font-size: 1.25rem; font-weight: 700; color: rgba(255,255,255,0.8); margin-bottom: 1rem;">Latest Tasks in System</h2>
    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Task Title</th>
                    <th>Project</th>
                    <th>User</th>
                    <th>Status</th>
                    <th>Due Date</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($latestTasks as $t): ?>
                    <?php 
                    $isOverdue = (!empty($t['due_date']) && $t['due_date'] < date('Y-m-d') && $t['status'] !== 'done');
                    ?>
                    <tr style="<?php echo $isOverdue ? 'background-color: #fff5f5;' : ''; ?>">
                        <td>#<?php echo $t['id']; ?></td>
                        <td>
                            <strong><?php echo sanitize($t['title']); ?></strong>
                            <?php if ($isOverdue): ?>
                                <span class="badge badge-overdue badge-sm">Overdue!</span>
                            <?php endif; ?>
                        </td>
                        <td><?php echo sanitize($t['project_title']); ?></td>
                        <td><?php echo sanitize($t['owner_username']); ?></td>
                        <td>
                            <span class="badge badge-sm badge-<?php echo $t['status'] === 'to_do' ? 'todo' : ($t['status'] === 'doing' ? 'doing' : 'done'); ?>">
                                <?php 
                                echo $t['status'] === 'to_do' ? 'To Do' : ($t['status'] === 'doing' ? 'Doing' : 'Done'); 
                                ?>
                            </span>
                        </td>
                        <td>
                            <?php echo $t['due_date'] ? date('d.m.Y', strtotime($t['due_date'])) : '-'; ?>
                        </td>
                        <td>
                            <a href="<?php echo APP_URL; ?>task_edit.php?id=<?php echo $t['id']; ?>" class="btn btn-secondary btn-sm">Edit</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- User Delete Confirm Modal -->
<div class="modal-overlay" id="userDeleteModal">
    <div class="modal-card" style="max-width:420px;">
        <div class="modal-header" style="background:#7f1d1d;">
            <h3 class="modal-title">Delete User</h3>
            <button class="modal-close" onclick="document.getElementById('userDeleteModal').classList.remove('is-active')">&times;</button>
        </div>
        <div class="modal-body">
            <p style="color:rgba(255,255,255,0.85); margin-bottom:1.25rem;">Are you sure you want to delete <strong id="deleteUserName"></strong>? All their projects and tasks will also be deleted.</p>
            <div class="form-actions" style="justify-content:flex-end;">
                <button class="btn btn-secondary" onclick="document.getElementById('userDeleteModal').classList.remove('is-active')">Cancel</button>
                <button class="btn btn-danger" id="confirmUserDeleteBtn">Delete</button>
            </div>
        </div>
    </div>
</div>
<script>
function confirmUserDelete(e, username) {
    e.preventDefault();
    var form = e.target;
    document.getElementById('deleteUserName').textContent = '"' + username + '"';
    document.getElementById('confirmUserDeleteBtn').onclick = function() { form.submit(); };
    document.getElementById('userDeleteModal').classList.add('is-active');
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
