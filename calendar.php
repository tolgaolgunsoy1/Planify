<?php
require_once __DIR__ . '/config.php';

if (isset($_GET['json'])) {
    if (!isLoggedIn()) { http_response_code(401); exit; }
    $uid = (int)$_SESSION['user_id'];
    if (isAdmin()) {
        $s = $pdo->query("SELECT t.id, t.title, t.due_date, t.status FROM tasks t JOIN projects p ON t.project_id = p.id WHERE t.due_date IS NOT NULL ORDER BY t.due_date ASC");
    } else {
        $s = $pdo->prepare("SELECT t.id, t.title, t.due_date, t.status FROM tasks t JOIN projects p ON t.project_id = p.id WHERE p.user_id = :uid AND t.due_date IS NOT NULL ORDER BY t.due_date ASC");
        $s->execute([':uid' => $uid]);
    }
    $events = [];
    foreach ($s->fetchAll() as $row) {
        $color = $row['status'] === 'done' ? '#047857' : ($row['status'] === 'doing' ? '#2563eb' : '#475569');
        $events[] = ['id' => $row['id'], 'title' => $row['title'], 'start' => $row['due_date'], 'color' => $color, 'url' => APP_URL . 'task_edit.php?id=' . $row['id']];
    }
    header('Content-Type: application/json');
    echo json_encode($events);
    exit;
}

if (!isLoggedIn()) {
    redirect(APP_URL . 'login.php');
}

$user_id  = (int)$_SESSION['user_id'];
$is_admin = isAdmin();

// Month / year
$today     = new DateTime();
$year      = isset($_GET['y']) && ctype_digit($_GET['y']) ? (int)$_GET['y'] : (int)$today->format('Y');
$month     = isset($_GET['m']) && ctype_digit($_GET['m']) ? (int)$_GET['m'] : (int)$today->format('n');
$month     = max(1, min(12, $month));
$selected_project_id = isset($_GET['project_id']) && is_numeric($_GET['project_id']) ? (int)$_GET['project_id'] : 0;
$selected_day = isset($_GET['day']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['day']) ? $_GET['day'] : $today->format('Y-m-d');

// Projects for filter
if ($is_admin) {
    $projStmt = $pdo->query("SELECT id, title FROM projects ORDER BY title ASC");
} else {
    $projStmt = $pdo->prepare("SELECT id, title FROM projects WHERE user_id = :uid ORDER BY title ASC");
    $projStmt->execute([':uid' => $user_id]);
}
$user_projects = $projStmt->fetchAll();

// Tasks for this month
$month_start = sprintf('%04d-%02d-01', $year, $month);
$month_end   = sprintf('%04d-%02d-%02d', $year, $month, (int)(new DateTime($month_start))->format('t'));

$sql = "SELECT t.id, t.title, t.status, t.due_date, p.title AS project_title
        FROM tasks t
        JOIN projects p ON t.project_id = p.id
        WHERE t.due_date BETWEEN :start AND :end";
$params = [':start' => $month_start, ':end' => $month_end];

if (!$is_admin) {
    $sql .= " AND p.user_id = :uid";
    $params[':uid'] = $user_id;
}
if ($selected_project_id > 0) {
    $sql .= " AND t.project_id = :pid";
    $params[':pid'] = $selected_project_id;
}
$sql .= " ORDER BY t.due_date ASC, t.title ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$all_tasks = $stmt->fetchAll();

// Group by date
$tasks_by_date = [];
foreach ($all_tasks as $t) {
    $tasks_by_date[$t['due_date']][] = $t;
}

// Calendar grid: weeks starting Monday
$first_day   = new DateTime($month_start);
$dow         = (int)$first_day->format('N'); // 1=Mon … 7=Sun
$grid_start  = clone $first_day;
$grid_start->modify('-' . ($dow - 1) . ' days');

$last_day    = new DateTime($month_end);
$dow_last    = (int)$last_day->format('N');
$grid_end    = clone $last_day;
$grid_end->modify('+' . (7 - $dow_last) . ' days');

// Prev / next month
$prev = new DateTime($month_start);
$prev->modify('-1 month');
$next = new DateTime($month_start);
$next->modify('+1 month');

$today_str = $today->format('Y-m-d');

$page_title = 'Calendar';
require_once __DIR__ . '/includes/header.php';
?>

<div class="page-header">
    <div>
        <h1 class="page-title">Calendar</h1>
        <p class="page-subtitle">All tasks across your projects, month by month</p>
    </div>
</div>

<!-- Controls bar -->
<div class="filter-bar" style="justify-content:space-between; flex-wrap:wrap; gap:0.75rem;">
    <div style="display:flex; align-items:center; gap:0.75rem; flex-wrap:wrap;">
        <select class="filter-select" id="calProjectFilter" style="min-width:160px;"
                onchange="applyFilter(this.value)">
            <option value="0">All Projects</option>
            <?php foreach ($user_projects as $p): ?>
                <option value="<?= $p['id'] ?>" <?= $selected_project_id == $p['id'] ? 'selected' : '' ?>>
                    <?= sanitize($p['title']) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <?php if ($selected_project_id > 0): ?>
            <a href="<?= APP_URL ?>calendar.php?y=<?= $year ?>&m=<?= $month ?>"
               class="btn btn-secondary btn-sm">Clear Filter</a>
        <?php endif; ?>
    </div>
    <div style="display:flex; align-items:center; gap:0.5rem;">
        <a href="<?= APP_URL ?>calendar.php?y=<?= $prev->format('Y') ?>&m=<?= $prev->format('n') ?><?= $selected_project_id > 0 ? '&project_id='.$selected_project_id : '' ?>"
           class="btn btn-secondary btn-sm" style="padding:0.35rem 0.6rem;">&#8249;</a>
        <strong style="color:#fff; min-width:130px; text-align:center; font-size:1rem;">
            <?= $first_day->format('F Y') ?>
        </strong>
        <a href="<?= APP_URL ?>calendar.php?y=<?= $next->format('Y') ?>&m=<?= $next->format('n') ?><?= $selected_project_id > 0 ? '&project_id='.$selected_project_id : '' ?>"
           class="btn btn-secondary btn-sm" style="padding:0.35rem 0.6rem;">&#8250;</a>
        <a href="<?= APP_URL ?>calendar.php?y=<?= $today->format('Y') ?>&m=<?= $today->format('n') ?><?= $selected_project_id > 0 ? '&project_id='.$selected_project_id : '' ?>"
           class="btn btn-secondary btn-sm">Today</a>
    </div>
</div>

<!-- Calendar + sidebar layout -->
<div class="cal-layout">

    <!-- Grid -->
    <div class="cal-grid-wrap">
        <!-- Day headers -->
        <div class="cal-grid cal-header-row">
            <?php foreach (['Mon','Tue','Wed','Thu','Fri','Sat','Sun'] as $dh): ?>
                <div class="cal-header-cell"><?= $dh ?></div>
            <?php endforeach; ?>
        </div>

        <!-- Weeks -->
        <div class="cal-grid">
            <?php
            $cursor = clone $grid_start;
            while ($cursor <= $grid_end):
                $key        = $cursor->format('Y-m-d');
                $day_num    = $cursor->format('j');
                $in_month   = (int)$cursor->format('n') === $month;
                $is_today   = $key === $today_str;
                $is_selected = $key === $selected_day;
                $count      = isset($tasks_by_date[$key]) ? count($tasks_by_date[$key]) : 0;

                $cls = 'cal-cell';
                if (!$in_month)   $cls .= ' cal-cell--out';
                if ($is_today)    $cls .= ' cal-cell--today';
                if ($is_selected) $cls .= ' cal-cell--selected';

                $href = APP_URL . 'calendar.php?y=' . $year . '&m=' . $month . '&day=' . $key
                      . ($selected_project_id > 0 ? '&project_id=' . $selected_project_id : '');
            ?>
                <a href="<?= $href ?>" class="<?= $cls ?>">
                    <span class="cal-day-num <?= $is_today ? 'cal-today-badge' : '' ?>"><?= $day_num ?></span>
                    <?php if ($count > 0): ?>
                        <span class="cal-task-badge"><?= $count ?> task<?= $count > 1 ? 's' : '' ?></span>
                    <?php endif; ?>
                </a>
            <?php
                $cursor->modify('+1 day');
            endwhile;
            ?>
        </div>
    </div>

    <!-- Day panel -->
    <div class="cal-panel">
        <?php if ($selected_day !== ''): ?>
            <?php
                $sd      = new DateTime($selected_day);
                $day_tasks = $tasks_by_date[$selected_day] ?? [];
            ?>
            <div class="cal-panel-header">
                <div style="font-size:1.1rem; font-weight:700; color:#fff;">
                    <?= $sd->format('l j F') ?>
                </div>
                <div style="font-size:0.85rem; color:#94a3b8; margin-top:2px;">
                    Showing <strong><?= count($day_tasks) ?></strong> task<?= count($day_tasks) !== 1 ? 's' : '' ?>
                </div>
            </div>
            <a href="<?= APP_URL ?>task_add.php?due_date=<?= urlencode($selected_day) ?><?= $selected_project_id > 0 ? '&project_id='.$selected_project_id : '' ?>"
               class="btn btn-primary" style="width:100%; justify-content:center; margin-bottom:0.75rem;">
                + Add task for <?= $sd->format('j M') ?>
            </a>
            <?php if (empty($day_tasks)): ?>
                <div class="empty-state">No tasks</div>
            <?php else: ?>
                <?php foreach ($day_tasks as $t): ?>
                    <a href="<?= APP_URL ?>task_edit.php?id=<?= $t['id'] ?>" class="cal-task-item status-<?= $t['status'] ?>">
                        <span class="task-project-tag" style="display:inline-block;width:auto;"><?= sanitize($t['project_title']) ?></span>
                        <span class="cal-task-title"><?= sanitize($t['title']) ?></span>
                        <span class="badge badge-<?= $t['status'] === 'to_do' ? 'todo' : $t['status'] ?> badge-sm" style="display:inline-block;width:auto;align-self:flex-start;">
                            <?= $t['status'] === 'to_do' ? 'To Do' : ucfirst($t['status']) ?>
                        </span>
                    </a>
                <?php endforeach; ?>
            <?php endif; ?>
        <?php else: ?>
            <div class="cal-panel-header">
                <div style="font-size:1rem; color:#94a3b8;">Select a day to see tasks</div>
            </div>
        <?php endif; ?>
    </div>

</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

<script>
function applyFilter(pid) {
    var p = new URLSearchParams(window.location.search);
    if (pid > 0) { p.set('project_id', pid); } else { p.delete('project_id'); }
    p.delete('day');
    window.location.search = p.toString();
}
</script>
