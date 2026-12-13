<?php
require_once __DIR__ . '/config.php';

if (!isLoggedIn()) {
    redirect(APP_URL . 'login.php');
}

$user_id = (int)$_SESSION['user_id'];
$is_admin = isAdmin();

if ($is_admin) {
    $projStmt = $pdo->query("SELECT p.id, p.title, u.username as owner FROM projects p JOIN users u ON p.user_id = u.id ORDER BY p.title ASC");
} else {
    $projStmt = $pdo->prepare("SELECT id, title, 'self' as owner FROM projects WHERE user_id = :user_id ORDER BY title ASC");
    $projStmt->execute([':user_id' => $user_id]);
}
$user_projects = $projStmt->fetchAll();

$selected_project_id = isset($_GET['project_id']) && is_numeric($_GET['project_id']) ? (int)$_GET['project_id'] : 0;
$selected_due = isset($_GET['due']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['due']) ? $_GET['due'] : '';

$sql = "
    SELECT t.*, p.title as project_title, p.user_id as project_owner_id, u.username as project_owner
    FROM tasks t
    JOIN projects p ON t.project_id = p.id
    JOIN users u ON p.user_id = u.id
    WHERE 1=1
";
$params = [];

if (!$is_admin) {
    $sql .= " AND p.user_id = :user_id";
    $params[':user_id'] = $user_id;
}

if ($selected_project_id > 0) {
    $sql .= " AND t.project_id = :project_id";
    $params[':project_id'] = $selected_project_id;
}

if ($selected_due !== '') {
    $sql .= " AND t.due_date = :due_date";
    $params[':due_date'] = $selected_due;
}

$sql .= " ORDER BY (t.due_date IS NULL), t.due_date ASC, t.created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$all_tasks = $stmt->fetchAll();

$columns = [
    'to_do' => [],
    'doing' => [],
    'done'  => []
];

$today = date('Y-m-d');
$overdue_count = 0;

foreach ($all_tasks as $task) {
    $status = $task['status'] ?? 'to_do';
    if (!isset($columns[$status])) {
        $status = 'to_do';
    }
    
    $is_overdue = false;
    if (!empty($task['due_date']) && $task['due_date'] < $today && $status !== 'done') {
        $is_overdue = true;
        $overdue_count++;
    }
    $task['is_overdue'] = $is_overdue;

    $columns[$status][] = $task;
}

$page_title = 'Task Board';
require_once __DIR__ . '/includes/header.php';
?>

<div class="page-header">
    <div>
        <h1 class="page-title">Task Board</h1>
        <p class="page-subtitle">
            <?php 
            if ($selected_project_id > 0) {
                $currentProjName = '';
                foreach ($user_projects as $p) {
                    if ($p['id'] == $selected_project_id) {
                        $currentProjName = $p['title'];
                        break;
                    }
                }
                echo 'Filtered Project: <strong>' . sanitize($currentProjName) . '</strong>';
            } else {
                echo 'All active tasks across your projects';
            }
            ?>
            <?php if ($overdue_count > 0): ?>
                &bull; <span class="overdue-warning"><?php echo $overdue_count; ?> overdue task(s)!</span>
            <?php endif; ?>
        </p>
    </div>
    <div class="page-actions">
    </div>
</div>

<?php
// Week strip data — fetch due dates for next 7 days
$strip_today = new DateTime();
$strip_end   = (new DateTime())->modify('+6 days');
$strip_start_str = $strip_today->format('Y-m-d');
$strip_end_str   = $strip_end->format('Y-m-d');

if ($is_admin) {
    $stripStmt = $pdo->prepare("SELECT due_date, COUNT(*) as cnt FROM tasks WHERE due_date BETWEEN :s AND :e GROUP BY due_date");
    $stripStmt->execute([':s' => $strip_start_str, ':e' => $strip_end_str]);
} else {
    $stripStmt = $pdo->prepare("SELECT t.due_date, COUNT(*) as cnt FROM tasks t JOIN projects p ON t.project_id = p.id WHERE p.user_id = :uid AND t.due_date BETWEEN :s AND :e GROUP BY t.due_date");
    $stripStmt->execute([':uid' => $user_id, ':s' => $strip_start_str, ':e' => $strip_end_str]);
}
$strip_counts = [];
foreach ($stripStmt->fetchAll() as $r) {
    $strip_counts[$r['due_date']] = (int)$r['cnt'];
}
$today_str = date('Y-m-d');
?>
<div class="card-panel" style="padding:0.75rem 1rem; margin-bottom:1.5rem;">
    <div id="planifyCalendar" class="week-grid">
        <?php
        $day_names = ['Sun','Mon','Tue','Wed','Thu','Fri','Sat'];
        for ($i = 0; $i < 7; $i++):
            $d   = new DateTime();
            $d->modify("+{$i} days");
            $key = $d->format('Y-m-d');
            $cnt = $strip_counts[$key] ?? 0;
            $cls = 'week-day';
            if ($cnt)              $cls .= ' has-task';
            if ($i === 0)          $cls .= ' is-today';
            if ($key === $selected_due) $cls .= ' is-active';
        ?>
            <div class="<?= $cls ?>" data-date="<?= $key ?>" style="cursor:pointer;">
                <?= $day_names[(int)$d->format('w')] ?><br>
                <?= $d->format('j') ?><br>
                <span class="week-dots"><?= $cnt > 0 ? str_repeat('●', min($cnt, 3)) : '' ?></span>
            </div>
        <?php endfor; ?>
    </div>
</div>

<div class="filter-bar">
    <form action="<?php echo APP_URL; ?>index.php" method="GET" class="filter-form" id="projectFilterForm">
        <label for="projectFilterSelect" class="filter-label">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="vertical-align: middle;"><polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"/></svg>
            Filter by Project:
        </label>
        <select name="project_id" id="projectFilterSelect" class="filter-select">
            <option value="0">All Projects</option>
            <?php foreach ($user_projects as $proj): ?>
                <option value="<?php echo $proj['id']; ?>" <?php echo $selected_project_id == $proj['id'] ? 'selected' : ''; ?>>
                    <?php echo sanitize($proj['title']); ?>
                    <?php echo ($is_admin && isset($proj['owner'])) ? ' (' . sanitize($proj['owner']) . ')' : ''; ?>
                </option>
            <?php endforeach; ?>
        </select>
        <?php if ($selected_project_id > 0 || $selected_due !== ''): ?>
            <a href="<?php echo APP_URL; ?>index.php" class="btn btn-secondary btn-sm" id="clearFilterBtn">Clear Filter</a>
        <?php endif; ?>
        <?php if ($selected_due !== ''): ?>
            <?php
                $due_ts = strtotime($selected_due);
                $due_label = date('j M', $due_ts);
            ?>
            <a href="<?php echo APP_URL; ?>index.php?open=task&due_date=<?php echo urlencode($selected_due); ?><?php echo $selected_project_id > 0 ? '&project_id='.$selected_project_id : ''; ?>" class="btn btn-primary btn-sm" id="addTaskForDayBtn">+ Add task for <?php echo $due_label; ?></a>
        <?php endif; ?>
    </form>

    <div style="font-size: 0.85rem; color: rgba(255,255,255,0.85);">
        Showing <strong><?php echo count($all_tasks); ?></strong> tasks
    </div>
</div>

<?php if (empty($user_projects)): ?>
    <div style="background-color: rgba(255,255,255,0.18); padding: 1rem 1.25rem; border-radius: 8px; border: 1px solid rgba(255,255,255,0.3); margin-bottom: 2rem; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 1rem;">
        <div>
            <p style="font-weight: 600; color: #ffffff; margin-bottom: 0.25rem;">You have no projects yet!</p>
            <p style="font-size: 0.88rem; color: rgba(255,255,255,0.8);">Create at least one project to start using the task board.</p>
        </div>
        <a href="<?php echo APP_URL; ?>projects.php?open=project" class="btn btn-primary">Create New Project</a>
    </div>
<?php else: ?>

</div>
<div class="board-wrapper">
<div class="container">

<!-- Mobile Tab Navigation -->
<div class="board-tabs" id="boardTabs">
    <button class="board-tab-btn active" data-col="col-todo">
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 14 14"/></svg>
        To Do <span>(<?php echo count($columns['to_do']); ?>)</span>
    </button>
    <button class="board-tab-btn" data-col="col-doing">
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polygon points="10 8 16 12 10 16 10 8"/></svg>
        Doing <span>(<?php echo count($columns['doing']); ?>)</span>
    </button>
    <button class="board-tab-btn" data-col="col-done">
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
        Done <span>(<?php echo count($columns['done']); ?>)</span>
    </button>
</div>

<div class="board-columns">

    <div class="board-column col-todo tab-active">
        <div class="column-header">
            <div class="column-title">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#94a3b8" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 14 14"/></svg>
                To Do
            </div>
            <span class="column-count"><?php echo count($columns['to_do']); ?></span>
        </div>

        <div class="task-list">
            <?php if (empty($columns['to_do'])): ?>
                <div class="empty-state" style="padding: 1.5rem 0.5rem;">No tasks</div>
            <?php else: ?>
                <?php foreach ($columns['to_do'] as $task): ?>
                    <?php renderTaskCard($task); ?>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <div class="board-column col-doing">
        <div class="column-header">
            <div class="column-title">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#60a5fa" stroke-width="2"><circle cx="12" cy="12" r="10"/><polygon points="10 8 16 12 10 16 10 8"/></svg>
                Doing
            </div>
            <span class="column-count"><?php echo count($columns['doing']); ?></span>
        </div>

        <div class="task-list">
            <?php if (empty($columns['doing'])): ?>
                <div class="empty-state" style="padding: 1.5rem 0.5rem;">No tasks</div>
            <?php else: ?>
                <?php foreach ($columns['doing'] as $task): ?>
                    <?php renderTaskCard($task); ?>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <div class="board-column col-done">
        <div class="column-header">
            <div class="column-title">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#34d399" stroke-width="2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                Done
            </div>
            <span class="column-count"><?php echo count($columns['done']); ?></span>
        </div>

        <div class="task-list">
            <?php if (empty($columns['done'])): ?>
                <div class="empty-state" style="padding: 1.5rem 0.5rem;">No tasks</div>
            <?php else: ?>
                <?php foreach ($columns['done'] as $task): ?>
                    <?php renderTaskCard($task); ?>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

</div><!-- board-columns -->
</div><!-- container -->
</div><!-- board-wrapper -->

<script>
(function() {
    var tabs = document.querySelectorAll('.board-tab-btn');
    var cols = document.querySelectorAll('.board-column');
    if (!tabs.length) return;
    tabs.forEach(function(btn) {
        btn.addEventListener('click', function() {
            tabs.forEach(function(t) { t.classList.remove('active'); });
            cols.forEach(function(c) { c.classList.remove('tab-active'); });
            btn.classList.add('active');
            var target = document.querySelector('.board-column.' + btn.dataset.col);
            if (target) target.classList.add('tab-active');
        });
    });
})();
</script>
<div class="container">

<?php endif; ?>

<div class="modal-overlay" id="addTaskModal">
    <div class="modal-card">
        <div class="modal-header">
            <h3 class="modal-title">Add New Task</h3>
            <button class="modal-close" data-modal-close aria-label="Close">&times;</button>
        </div>
        <div class="modal-body">
            <form action="<?php echo APP_URL; ?>task_add.php" method="POST" class="js-validate-task">
                <input type="hidden" name="redirect_to" value="<?php echo htmlspecialchars(strtok($_SERVER['REQUEST_URI'], '?')); ?>">

                <div class="form-group">
                    <label for="newTaskProject" class="form-label">Select Project *</label>
                    <select id="newTaskProject" name="project_id" class="form-control" required>
                        <?php foreach ($user_projects as $proj): ?>
                            <option value="<?php echo $proj['id']; ?>" <?php echo $selected_project_id == $proj['id'] ? 'selected' : ''; ?>>
                                <?php echo sanitize($proj['title']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <div class="form-error js-error-project"></div>
                </div>

                <div class="form-group">
                    <label for="newTaskTitle" class="form-label">Task Title *</label>
                    <input type="text" id="newTaskTitle" name="title" class="form-control" 
                           placeholder="e.g. Style navigation menu with Flexbox" required minlength="3" maxlength="160">
                    <div class="form-error js-error-title"></div>
                </div>

                <div class="form-group">
                    <label for="newTaskDesc" class="form-label">Task Description</label>
                    <textarea id="newTaskDesc" name="description" class="form-control" 
                              placeholder="Details, notes or checklist..." maxlength="500"></textarea>
                    <div class="form-text">
                        <span>Optional</span>
                        <span class="char-counter">0 / 500</span>
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 1rem;">
                    <div class="form-group">
                        <label for="newTaskStatus" class="form-label">Initial Status</label>
                        <select id="newTaskStatus" name="status" class="form-control">
                            <option value="to_do">To Do</option>
                            <option value="doing">Doing</option>
                            <option value="done">Done</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="newTaskDue" class="form-label">Due Date</label>
                        <input type="date" id="newTaskDue" name="due_date" class="form-control" value="<?php echo htmlspecialchars($_GET['due_date'] ?? ''); ?>">
                        <div class="form-error js-error-due"></div>
                    </div>

                    <div class="form-group">
                        <label for="newTaskDueTime" class="form-label">Due Time</label>
                        <input type="time" id="newTaskDueTime" name="due_time" class="form-control">
                    </div>
                </div>

                <div class="form-actions" style="justify-content: flex-end;">
                    <button type="button" class="btn btn-secondary" data-modal-close>Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Task</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php
function renderTaskCard($task) {
    $currentUri = htmlspecialchars($_SERVER['REQUEST_URI']);
    $isOverdue = $task['is_overdue'];
    $status = $task['status'];
    ?>
    <div class="task-card status-<?php echo $status; ?> <?php echo $isOverdue ? 'is-overdue' : ''; ?>">
        <div class="task-card-header">
            <span class="task-project-tag" title="<?php echo sanitize($task['project_title']); ?>">
                <?php echo sanitize($task['project_title']); ?>
            </span>
            <div class="task-actions">
                <a href="<?php echo APP_URL; ?>task_edit.php?id=<?php echo $task['id']; ?>" class="btn btn-secondary btn-icon btn-sm" title="Edit">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/></svg>
                </a>
            </div>
        </div>

        <div class="task-title">
            <?php echo sanitize($task['title']); ?>
        </div>

        <?php if (!empty($task['description'])): ?>
            <p class="task-description"><?php echo nl2br(sanitize($task['description'])); ?></p>
        <?php endif; ?>

        <?php if ($status === 'doing'): ?>
        <div class="task-pomodoro" data-task-id="<?php echo $task['id']; ?>" data-spent="<?php echo (int)($task['spent_seconds'] ?? 0); ?>">
            <span class="pomo-total">Total: <?php
                $s = (int)($task['spent_seconds'] ?? 0);
                echo $s >= 3600 ? floor($s/3600).'h '.str_pad(floor(($s%3600)/60),2,'0',STR_PAD_LEFT).'m' : floor($s/60).'m';
            ?></span>
            <div class="pomo-controls">
                <select class="pomo-len">
                    <option value="5">5 dk</option>
                    <option value="15">15 dk</option>
                    <option value="25" selected>25 dk</option>
                    <option value="50">50 dk</option>
                </select>
                <span class="pomo-display">25:00</span>
                <button class="pomo-btn pomo-start" type="button" title="Start">&#9654;</button>
            </div>
        </div>
        <?php elseif ($status === 'done'): ?>
        <div class="task-pomodoro" style="justify-content:flex-start;">
            <span class="pomo-total">Total: <?php
                $s = (int)($task['spent_seconds'] ?? 0);
                echo $s >= 3600 ? floor($s/3600).'h '.str_pad(floor(($s%3600)/60),2,'0',STR_PAD_LEFT).'m' : floor($s/60).'m';
            ?></span>
        </div>
        <?php endif; ?>

        <div class="task-meta">
            <div class="task-due-date">
                <?php if (!empty($task['due_date'])): ?>
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="18" y2="10"/></svg>
                    <span><?php echo date('d.m.Y', strtotime($task['due_date'])); ?><?php if (!empty($task['due_time'] ?? '')): ?>&nbsp;&nbsp;<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="vertical-align:middle"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg> <?php echo date('H:i', strtotime($task['due_time'])); ?><?php endif; ?></span>
                    <?php if ($isOverdue): ?>
                        <span class="badge badge-overdue badge-sm">Overdue!</span>
                    <?php endif; ?>
                <?php else: ?>
                    <span style="color: #94a3b8;">No date</span>
                <?php endif; ?>
            </div>

            <div class="task-quick-move">
                <?php if ($status !== 'to_do'): ?>
                    <form action="<?php echo APP_URL; ?>task_status.php" method="POST" style="display:inline;">
                        <input type="hidden" name="id" value="<?php echo $task['id']; ?>">
                        <input type="hidden" name="status" value="to_do">
                        <input type="hidden" name="redirect_to" value="<?php echo $currentUri; ?>">
                        <button type="submit" class="btn btn-sm" style="padding: 0.25rem 0.6rem; font-size: 0.75rem; background:#3b82f6; color:#fff; border:none; border-radius:4px;" title="Move to To Do">&larr; To Do</button>
                    </form>
                <?php endif; ?>
                <?php if ($status !== 'doing'): ?>
                    <form action="<?php echo APP_URL; ?>task_status.php" method="POST" style="display:inline;">
                        <input type="hidden" name="id" value="<?php echo $task['id']; ?>">
                        <input type="hidden" name="status" value="doing">
                        <input type="hidden" name="redirect_to" value="<?php echo $currentUri; ?>">
                        <button type="submit" class="btn btn-sm" style="padding: 0.25rem 0.6rem; font-size: 0.75rem; background:#2563eb; color:#fff; border:none; border-radius:4px;" title="Move to Doing">Doing</button>
                    </form>
                <?php endif; ?>
                <?php if ($status !== 'done'): ?>
                    <form action="<?php echo APP_URL; ?>task_status.php" method="POST" style="display:inline;">
                        <input type="hidden" name="id" value="<?php echo $task['id']; ?>">
                        <input type="hidden" name="status" value="done">
                        <input type="hidden" name="redirect_to" value="<?php echo $currentUri; ?>">
                        <button type="submit" class="btn btn-sm" style="padding: 0.25rem 0.6rem; font-size: 0.75rem; background:#047857; color:#fff; border:none; border-radius:4px;" title="Mark Complete">Done &rarr;</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <?php
}

require_once __DIR__ . '/includes/footer.php';
?>
