<?php
// index.php - Planify Ana Görev Tahtası (Kanban Task Board)
require_once __DIR__ . '/config.php';

// Ziyaretçi ise giriş sayfasına yönlendir
if (!isLoggedIn()) {
    redirect(APP_URL . 'login.php');
}

$user_id = (int)$_SESSION['user_id'];
$is_admin = isAdmin();

// 1. Kullanıcının erişebileceği projeleri getir (Filtre açılır menüsü için)
if ($is_admin) {
    $projStmt = $pdo->query("SELECT p.id, p.title, u.username as owner FROM projects p JOIN users u ON p.user_id = u.id ORDER BY p.title ASC");
} else {
    $projStmt = $pdo->prepare("SELECT id, title, 'self' as owner FROM projects WHERE user_id = :user_id ORDER BY title ASC");
    $projStmt->execute([':user_id' => $user_id]);
}
$user_projects = $projStmt->fetchAll();

// 2. Proje Filtreleme Parametresi (GET ?project_id=X)
$selected_project_id = isset($_GET['project_id']) && is_numeric($_GET['project_id']) ? (int)$_GET['project_id'] : 0;

// 3. Görevleri Çek (Duruma göre gruplanacak)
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

$sql .= " ORDER BY (t.due_date IS NULL), t.due_date ASC, t.created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$all_tasks = $stmt->fetchAll();

// Görevleri 3 sütuna ayır (To Do, Doing, Done)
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
    
    // İmza Özellik: Günü Geçen Görev (Overdue Highlight)
    // Teslim tarihi geçmiş ve Done olmamış görevler
    $is_overdue = false;
    if (!empty($task['due_date']) && $task['due_date'] < $today && $status !== 'done') {
        $is_overdue = true;
        $overdue_count++;
    }
    $task['is_overdue'] = $is_overdue;

    $columns[$status][] = $task;
}

$page_title = 'Görev Tahtası';
require_once __DIR__ . '/includes/header.php';
?>

<!-- Üst Başlık & Eylemler -->
<div class="page-header">
    <div>
        <h1 class="page-title">Görev Tahtası</h1>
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
                echo 'Filtrelenen Proje: <strong>' . sanitize($currentProjName) . '</strong>';
            } else {
                echo 'Tüm projelerinize ait aktif görevler';
            }
            ?>
            <?php if ($overdue_count > 0): ?>
                &bull; <span style="color: #dc2626; font-weight: 700;"><?php echo $overdue_count; ?> gecikmiş görev var!</span>
            <?php endif; ?>
        </p>
    </div>
    <div class="page-actions">
        <?php if (!empty($user_projects)): ?>
            <button class="btn btn-primary" data-modal-target="#addTaskModal">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                Yeni Görev Ekle
            </button>
        <?php else: ?>
            <a href="<?php echo APP_URL; ?>projects.php" class="btn btn-primary">
                Önce Proje Oluşturun
            </a>
        <?php endif; ?>
    </div>
</div>

<!-- Projeye Göre Filtreleme Barı (Signature Feature) -->
<div class="filter-bar">
    <form action="<?php echo APP_URL; ?>index.php" method="GET" class="filter-form" id="projectFilterForm">
        <label for="projectFilterSelect" class="filter-label">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="vertical-align: middle;"><polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"/></svg>
            Projeye Göre Filtrele:
        </label>
        <select name="project_id" id="projectFilterSelect" class="filter-select">
            <option value="0">Tüm Projeler (Hepsi)</option>
            <?php foreach ($user_projects as $proj): ?>
                <option value="<?php echo $proj['id']; ?>" <?php echo $selected_project_id == $proj['id'] ? 'selected' : ''; ?>>
                    <?php echo sanitize($proj['title']); ?>
                    <?php echo ($is_admin && isset($proj['owner'])) ? ' (' . sanitize($proj['owner']) . ')' : ''; ?>
                </option>
            <?php endforeach; ?>
        </select>
        <?php if ($selected_project_id > 0): ?>
            <a href="<?php echo APP_URL; ?>index.php" class="btn btn-secondary btn-sm">Filtreyi Temizle</a>
        <?php endif; ?>
    </form>

    <div style="font-size: 0.85rem; color: #64748b;">
        Toplam <strong><?php echo count($all_tasks); ?></strong> görev listeleniyor
    </div>
</div>

<?php if (empty($user_projects)): ?>
    <div class="empty-state">
        <h3>Henüz hiçbir projeniz yok!</h3>
        <p>Görev tahtasını kullanabilmek için öncelikle en az bir proje oluşturmalısınız.</p>
        <a href="<?php echo APP_URL; ?>projects.php" class="btn btn-primary" style="margin-top: 1rem;">Yeni Proje Oluştur</a>
    </div>
<?php else: ?>

<!-- Kanban Görev Tahtası (Flexbox 3 Sütunlu Yapı) -->
<div class="board-columns">

    <!-- 1. SÜTUN: To Do (Yapılacaklar) -->
    <div class="board-column col-todo">
        <div class="column-header">
            <div class="column-title">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 14 14"/></svg>
                Yapılacaklar
            </div>
            <span class="column-count"><?php echo count($columns['to_do']); ?></span>
        </div>

        <div class="task-list">
            <?php if (empty($columns['to_do'])): ?>
                <div class="empty-state" style="padding: 1.5rem 0.5rem;">Görev yok</div>
            <?php else: ?>
                <?php foreach ($columns['to_do'] as $task): ?>
                    <?php renderTaskCard($task); ?>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- 2. SÜTUN: Doing (Yapılıyor) -->
    <div class="board-column col-doing">
        <div class="column-header">
            <div class="column-title">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polygon points="10 8 16 12 10 16 10 8"/></svg>
                Yapılıyor
            </div>
            <span class="column-count"><?php echo count($columns['doing']); ?></span>
        </div>

        <div class="task-list">
            <?php if (empty($columns['doing'])): ?>
                <div class="empty-state" style="padding: 1.5rem 0.5rem;">Görev yok</div>
            <?php else: ?>
                <?php foreach ($columns['doing'] as $task): ?>
                    <?php renderTaskCard($task); ?>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- 3. SÜTUN: Done (Tamamlandı) -->
    <div class="board-column col-done">
        <div class="column-header">
            <div class="column-title">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                Tamamlandı
            </div>
            <span class="column-count"><?php echo count($columns['done']); ?></span>
        </div>

        <div class="task-list">
            <?php if (empty($columns['done'])): ?>
                <div class="empty-state" style="padding: 1.5rem 0.5rem;">Görev yok</div>
            <?php else: ?>
                <?php foreach ($columns['done'] as $task): ?>
                    <?php renderTaskCard($task); ?>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

</div>

<?php endif; ?>

<!-- Modal: Yeni Görev Ekleme (DOM Etkileşimi) -->
<div class="modal-overlay" id="addTaskModal">
    <div class="modal-card">
        <div class="modal-header">
            <h3 class="modal-title">Yeni Görev Ekle</h3>
            <button class="modal-close" data-modal-close aria-label="Kapat">&times;</button>
        </div>
        <div class="modal-body">
            <form action="<?php echo APP_URL; ?>task_add.php" method="POST" class="js-validate-task">
                <input type="hidden" name="redirect_to" value="<?php echo htmlspecialchars($_SERVER['REQUEST_URI']); ?>">

                <div class="form-group">
                    <label for="newTaskProject" class="form-label">Proje Seçin *</label>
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
                    <label for="newTaskTitle" class="form-label">Görev Başlığı *</label>
                    <input type="text" id="newTaskTitle" name="title" class="form-control" 
                           placeholder="Örn: Navigasyon Menüsünü Flexbox ile Düzenle" required minlength="3" maxlength="160">
                    <div class="form-error js-error-title"></div>
                </div>

                <div class="form-group">
                    <label for="newTaskDesc" class="form-label">Görev Açıklaması</label>
                    <textarea id="newTaskDesc" name="description" class="form-control" 
                              placeholder="Detaylar, notlar veya kontrol listesi..." maxlength="500"></textarea>
                    <div class="form-text">
                        <span>İsteğe bağlı</span>
                        <span class="char-counter">0 / 500</span>
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                    <div class="form-group">
                        <label for="newTaskStatus" class="form-label">Başlangıç Durumu</label>
                        <select id="newTaskStatus" name="status" class="form-control">
                            <option value="to_do">Yapılacaklar (To Do)</option>
                            <option value="doing">Yapılıyor (Doing)</option>
                            <option value="done">Tamamlandı (Done)</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="newTaskDue" class="form-label">Teslim Tarihi (Due Date)</label>
                        <input type="date" id="newTaskDue" name="due_date" class="form-control">
                        <div class="form-error js-error-due"></div>
                    </div>
                </div>

                <div class="form-actions" style="justify-content: flex-end;">
                    <button type="button" class="btn btn-secondary" data-modal-close>Vazgeç</button>
                    <button type="submit" class="btn btn-primary">Görevi Kaydet</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php
/**
 * Yardımcı Kart Render Fonksiyonu
 */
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
                <a href="<?php echo APP_URL; ?>task_edit.php?id=<?php echo $task['id']; ?>" class="btn btn-secondary btn-icon btn-sm" title="Düzenle">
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

        <div class="task-meta">
            <div class="task-due-date">
                <?php if (!empty($task['due_date'])): ?>
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="18" y2="10"/></svg>
                    <span><?php echo date('d.m.Y', strtotime($task['due_date'])); ?></span>
                    <?php if ($isOverdue): ?>
                        <span class="badge badge-overdue badge-sm">Gecikmiş!</span>
                    <?php endif; ?>
                <?php else: ?>
                    <span style="color: #94a3b8;">Tarih yok</span>
                <?php endif; ?>
            </div>

            <!-- Hızlı Durum Taşıma Butonları (To Do / Doing / Done) -->
            <div class="task-quick-move">
                <?php if ($status !== 'to_do'): ?>
                    <form action="<?php echo APP_URL; ?>task_status.php" method="POST" style="display:inline;">
                        <input type="hidden" name="id" value="<?php echo $task['id']; ?>">
                        <input type="hidden" name="status" value="to_do">
                        <input type="hidden" name="redirect_to" value="<?php echo $currentUri; ?>">
                        <button type="submit" class="btn btn-secondary btn-sm" style="padding: 0.15rem 0.4rem; font-size: 0.75rem;" title="Yapılacaklar'a Taşı">&larr; To Do</button>
                    </form>
                <?php endif; ?>
                <?php if ($status !== 'doing'): ?>
                    <form action="<?php echo APP_URL; ?>task_status.php" method="POST" style="display:inline;">
                        <input type="hidden" name="id" value="<?php echo $task['id']; ?>">
                        <input type="hidden" name="status" value="doing">
                        <input type="hidden" name="redirect_to" value="<?php echo $currentUri; ?>">
                        <button type="submit" class="btn btn-accent btn-sm" style="padding: 0.15rem 0.4rem; font-size: 0.75rem;" title="Yapılıyor'a Taşı">Doing</button>
                    </form>
                <?php endif; ?>
                <?php if ($status !== 'done'): ?>
                    <form action="<?php echo APP_URL; ?>task_status.php" method="POST" style="display:inline;">
                        <input type="hidden" name="id" value="<?php echo $task['id']; ?>">
                        <input type="hidden" name="status" value="done">
                        <input type="hidden" name="redirect_to" value="<?php echo $currentUri; ?>">
                        <button type="submit" class="btn btn-secondary btn-sm" style="padding: 0.15rem 0.4rem; font-size: 0.75rem; color: #10b981; border-color: #10b981;" title="Tamamla">Done &rarr;</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <?php
}

require_once __DIR__ . '/includes/footer.php';
?>
