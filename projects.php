<?php
// projects.php - Proje Listesi ve Yeni Proje Ekleme (CRUD)
require_once __DIR__ . '/config.php';

if (!isLoggedIn()) {
    setFlash('Lütfen projelerinizi yönetmek için giriş yapın.', 'warning');
    redirect(APP_URL . 'login.php');
}

$user_id = (int)$_SESSION['user_id'];
$is_admin = isAdmin();
$errors = [];

// Yeni Proje Ekleme (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'create_project') {
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');

    if (strlen($title) < 3 || strlen($title) > 120) {
        $errors[] = 'Proje başlığı 3 ile 120 karakter arasında olmalıdır.';
    }

    if (empty($errors)) {
        $stmt = $pdo->prepare("INSERT INTO projects (user_id, title, description) VALUES (:user_id, :title, :description)");
        $result = $stmt->execute([
            ':user_id' => $user_id,
            ':title' => $title,
            ':description' => $description
        ]);

        if ($result) {
            setFlash('Yeni proje başarıyla oluşturuldu.', 'success');
            redirect(APP_URL . 'projects.php');
        } else {
            $errors[] = 'Proje eklenirken bir hata meydana geldi.';
        }
    }
}

// Projeleri Listele (Admin tüm projeleri, üye sadece kendininkileri görür)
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

$page_title = 'Projeler';
require_once __DIR__ . '/includes/header.php';
?>

<div class="page-header">
    <div>
        <h1 class="page-title">Projeler</h1>
        <p class="page-subtitle">
            <?php echo $is_admin ? 'Tüm kullanıcı projeleri (Yönetici Görünümü)' : 'Kendi projelerinizi yönetin ve organize edin'; ?>
        </p>
    </div>
    <div class="page-actions">
        <button class="btn btn-primary" data-modal-target="#newProjectModal">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
            Yeni Proje Ekle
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

<!-- Projeler Kart Grid -->
<?php if (empty($projects)): ?>
    <div class="empty-state">
        <p>Henüz bir projeniz bulunmuyor. Görev eklemek için önce bir proje oluşturun.</p>
        <button class="btn btn-primary btn-sm" style="margin-top: 1rem;" data-modal-target="#newProjectModal">
            İlk Projenizi Oluşturun
        </button>
    </div>
<?php else: ?>
    <div class="grid-cards">
        <?php foreach ($projects as $proj): ?>
            <div class="project-card">
                <div>
                    <div class="project-card-header">
                        <h2 class="project-title"><?php echo sanitize($proj['title']); ?></h2>
                        <?php if ($is_admin): ?>
                            <span class="badge badge-sm badge-admin"><?php echo sanitize($proj['owner_username']); ?></span>
                        <?php endif; ?>
                    </div>
                    <p class="task-description" style="margin-top: 0.5rem;">
                        <?php echo !empty($proj['description']) ? nl2br(sanitize($proj['description'])) : '<em>Açıklama girilmedi.</em>'; ?>
                    </p>
                </div>

                <div>
                    <div class="project-stats">
                        <span><strong><?php echo (int)$proj['total_tasks']; ?></strong> Görev</span>
                        <span>•</span>
                        <span><strong><?php echo (int)$proj['completed_tasks']; ?></strong> Tamamlandı</span>
                    </div>

                    <div class="form-actions" style="margin-top: 1rem; justify-content: space-between;">
                        <a href="<?php echo APP_URL; ?>index.php?project_id=<?php echo $proj['id']; ?>" class="btn btn-secondary btn-sm">
                            Görevleri Gör
                        </a>
                        <div style="display: flex; gap: 0.4rem;">
                            <a href="<?php echo APP_URL; ?>project_edit.php?id=<?php echo $proj['id']; ?>" class="btn btn-secondary btn-sm" title="Düzenle">
                                Düzenle
                            </a>
                            <form action="<?php echo APP_URL; ?>project_edit.php" method="POST" style="display:inline;" onsubmit="return confirm('Bu projeyi ve ilişkili TÜM görevleri silmek istediğinizden emin misiniz?');">
                                <input type="hidden" name="id" value="<?php echo $proj['id']; ?>">
                                <input type="hidden" name="action" value="delete">
                                <button type="submit" class="btn btn-danger btn-sm" title="Sil">Sil</button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<!-- Modal: Yeni Proje Ekle (DOM Etkileşimi) -->
<div class="modal-overlay" id="newProjectModal">
    <div class="modal-card">
        <div class="modal-header">
            <h3 class="modal-title">Yeni Proje Oluştur</h3>
            <button class="modal-close" data-modal-close aria-label="Kapat">&times;</button>
        </div>
        <div class="modal-body">
            <form action="<?php echo APP_URL; ?>projects.php" method="POST" class="js-validate-project">
                <input type="hidden" name="action" value="create_project">

                <div class="form-group">
                    <label for="projectTitle" class="form-label">Proje Başlığı *</label>
                    <input type="text" id="projectTitle" name="title" class="form-control" 
                           placeholder="Örn: Web Tasarımı Dersi Dönem Ödevi" required minlength="3" maxlength="120">
                    <div class="form-error js-error-title"></div>
                </div>

                <div class="form-group">
                    <label for="projectDesc" class="form-label">Proje Açıklaması</label>
                    <textarea id="projectDesc" name="description" class="form-control" 
                              placeholder="Proje hakkında kısa notlar ve hedefler..." maxlength="500"></textarea>
                    <div class="form-text">
                        <span>İsteğe bağlı</span>
                        <span class="char-counter">0 / 500</span>
                    </div>
                </div>

                <div class="form-actions" style="justify-content: flex-end;">
                    <button type="button" class="btn btn-secondary" data-modal-close>Vazgeç</button>
                    <button type="submit" class="btn btn-primary">Projeyi Kaydet</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
