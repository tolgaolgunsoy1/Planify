<?php
// project_edit.php - Proje Düzenleme ve Silme
require_once __DIR__ . '/config.php';

if (!isLoggedIn()) {
    redirect(APP_URL . 'login.php');
}

$user_id = (int)$_SESSION['user_id'];
$is_admin = isAdmin();
$project_id = isset($_GET['id']) ? (int)$_GET['id'] : (int)($_POST['id'] ?? 0);

if ($project_id <= 0) {
    setFlash('Geçersiz proje belirtildi.', 'danger');
    redirect(APP_URL . 'projects.php');
}

// Projeyi yetki kontrolüyle getir (Admin herkesinkini düzenleyebilir, member sadece kendisininkini)
if ($is_admin) {
    $stmt = $pdo->prepare("SELECT * FROM projects WHERE id = :id LIMIT 1");
    $stmt->execute([':id' => $project_id]);
} else {
    $stmt = $pdo->prepare("SELECT * FROM projects WHERE id = :id AND user_id = :user_id LIMIT 1");
    $stmt->execute([':id' => $project_id, ':user_id' => $user_id]);
}
$project = $stmt->fetch();

if (!$project) {
    setFlash('Proje bulunamadı veya bu projeye erişim yetkiniz yok.', 'danger');
    redirect(APP_URL . 'projects.php');
}

// Silme İşlemi (POST action=delete)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete') {
    $delStmt = $pdo->prepare("DELETE FROM projects WHERE id = :id");
    $delStmt->execute([':id' => $project_id]);

    setFlash('Proje ve ilgili tüm görevler başarıyla silindi.', 'success');
    redirect(APP_URL . 'projects.php');
}

$errors = [];

// Güncelleme İşlemi (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');

    if (strlen($title) < 3 || strlen($title) > 120) {
        $errors[] = 'Proje başlığı 3 ile 120 karakter arasında olmalıdır.';
    }

    if (empty($errors)) {
        $updateStmt = $pdo->prepare("UPDATE projects SET title = :title, description = :description WHERE id = :id");
        $result = $updateStmt->execute([
            ':title' => $title,
            ':description' => $description,
            ':id' => $project_id
        ]);

        if ($result) {
            setFlash('Proje başarıyla güncellendi.', 'success');
            redirect(APP_URL . 'projects.php');
        } else {
            $errors[] = 'Güncelleme sırasında bir hata oluştu.';
        }
    }
}

$page_title = 'Projeyi Düzenle: ' . $project['title'];
require_once __DIR__ . '/includes/header.php';
?>

<div class="page-header">
    <div>
        <h1 class="page-title">Projeyi Düzenle</h1>
        <p class="page-subtitle"><?php echo sanitize($project['title']); ?></p>
    </div>
    <div class="page-actions">
        <a href="<?php echo APP_URL; ?>projects.php" class="btn btn-secondary btn-sm">Geri Dön</a>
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
            <label for="projectTitle" class="form-label">Proje Başlığı *</label>
            <input type="text" id="projectTitle" name="title" class="form-control" 
                   value="<?php echo sanitize($project['title']); ?>" required minlength="3" maxlength="120">
            <div class="form-error js-error-title"></div>
        </div>

        <div class="form-group">
            <label for="projectDesc" class="form-label">Proje Açıklaması</label>
            <textarea id="projectDesc" name="description" class="form-control" 
                      maxlength="500"><?php echo sanitize($project['description'] ?? ''); ?></textarea>
            <div class="form-text">
                <span>İsteğe bağlı</span>
                <span class="char-counter">0 / 500</span>
            </div>
        </div>

        <div class="form-actions" style="justify-content: space-between;">
            <form action="<?php echo APP_URL; ?>project_edit.php" method="POST" style="display:inline;" onsubmit="return confirm('Bu projeyi ve ilişkili TÜM görevleri silmek istediğinizden emin misiniz?');">
                <input type="hidden" name="id" value="<?php echo $project['id']; ?>">
                <input type="hidden" name="action" value="delete">
                <button type="submit" class="btn btn-danger btn-sm">Projeyi Sil</button>
            </form>
            <div style="display: flex; gap: 0.5rem;">
                <a href="<?php echo APP_URL; ?>projects.php" class="btn btn-secondary">İptal</a>
                <button type="submit" class="btn btn-primary">Değişiklikleri Kaydet</button>
            </div>
        </div>
    </form>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
