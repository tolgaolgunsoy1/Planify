<?php
// register.php - Yeni Kullanıcı Kayıt Sayfası
require_once __DIR__ . '/config.php';

if (isLoggedIn()) {
    redirect(APP_URL . 'index.php');
}

$errors = [];
$username = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $password_confirm = $_POST['password_confirm'] ?? '';

    // Validasyonlar
    if (strlen($username) < 3 || strlen($username) > 50) {
        $errors[] = 'Kullanıcı adı 3 ile 50 karakter arasında olmalıdır.';
    } elseif (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
        $errors[] = 'Kullanıcı adı sadece harf, rakam ve alt çizgi içerebilir.';
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Geçerli bir e-posta adresi giriniz.';
    }

    if (strlen($password) < 6) {
        $errors[] = 'Parola en az 6 karakter uzunluğunda olmalıdır.';
    } elseif ($password !== $password_confirm) {
        $errors[] = 'Parolalar birbiriyle eşleşmiyor.';
    }

    // Benzersizlik kontrolü (PDO Prepared Statement)
    if (empty($errors)) {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE username = :username OR email = :email LIMIT 1");
        $stmt->execute([
            ':username' => $username,
            ':email' => $email
        ]);
        if ($stmt->fetch()) {
            $errors[] = 'Bu kullanıcı adı veya e-posta adresi zaten kullanımda.';
        }
    }

    // Kayıt oluşturma (password_hash kullanımı - Güvenli)
    if (empty($errors)) {
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        $role = 'member'; // Varsayılan rol: Member

        $stmt = $pdo->prepare("INSERT INTO users (username, email, password, role) VALUES (:username, :email, :password, :role)");
        $result = $stmt->execute([
            ':username' => $username,
            ':email' => $email,
            ':password' => $hashed_password,
            ':role' => $role
        ]);

        if ($result) {
            $new_user_id = (int)$pdo->lastInsertId();

            // Yeni kullanıcı için örnek bir karşılama projesi ve görevi oluştur
            $projStmt = $pdo->prepare("INSERT INTO projects (user_id, title, description) VALUES (:user_id, :title, :description)");
            $projStmt->execute([
                ':user_id' => $new_user_id,
                ':title' => 'İlk Projem',
                ':description' => 'Planify üzerinde oluşturulan ilk proje panom.'
            ]);
            $proj_id = (int)$pdo->lastInsertId();

            $taskStmt = $pdo->prepare("INSERT INTO tasks (project_id, title, description, status, due_date) VALUES (:proj_id, :title, :desc, :status, :due)");
            $taskStmt->execute([
                ':proj_id' => $proj_id,
                ':title' => 'Planify ile Tanış',
                ':desc' => 'Yeni görevler ekle, durumlarını değiştir ve teslim tarihlerini takip et.',
                ':status' => 'to_do',
                ':due' => date('Y-m-d', strtotime('+3 days'))
            ]);

            // Oturumu otomatik aç
            $_SESSION['user_id'] = $new_user_id;
            $_SESSION['username'] = $username;
            $_SESSION['user_email'] = $email;
            $_SESSION['user_role'] = $role;
            $_SESSION['profile_image'] = null;

            setFlash('Kaydınız başarıyla tamamlandı! Planify\'a hoş geldiniz.', 'success');
            redirect(APP_URL . 'index.php');
        } else {
            $errors[] = 'Kayıt sırasında bir hata oluştu. Lütfen tekrar deneyin.';
        }
    }
}

$page_title = 'Kayıt Ol';
require_once __DIR__ . '/includes/header.php';
?>

<div class="auth-container">
    <div class="auth-card">
        <div class="auth-header">
            <h1 class="auth-title">Yeni Hesap Oluştur</h1>
            <p class="page-subtitle">Projelerinizi ve görevlerinizi kolayca planlayın.</p>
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

        <form action="<?php echo APP_URL; ?>register.php" method="POST">
            <div class="form-group">
                <label for="username" class="form-label">Kullanıcı Adı</label>
                <input type="text" id="username" name="username" class="form-control" 
                       value="<?php echo sanitize($username); ?>" required autofocus>
                <div class="form-text">Harf, rakam ve alt çizgi içerebilir (en az 3 karakter).</div>
            </div>

            <div class="form-group">
                <label for="email" class="form-label">E-posta Adresi</label>
                <input type="email" id="email" name="email" class="form-control" 
                       value="<?php echo sanitize($email); ?>" required>
            </div>

            <div class="form-group">
                <label for="password" class="form-label">Parola</label>
                <input type="password" id="password" name="password" class="form-control" required minlength="6">
                <div class="form-text">En az 6 karakter olmalıdır.</div>
            </div>

            <div class="form-group">
                <label for="password_confirm" class="form-label">Parola Tekrarı</label>
                <input type="password" id="password_confirm" name="password_confirm" class="form-control" required minlength="6">
            </div>

            <div class="form-actions" style="margin-top: 1.5rem;">
                <button type="submit" class="btn btn-primary" style="width: 100%;">Hesap Oluştur</button>
            </div>
        </form>

        <div class="auth-footer">
            Zaten bir hesabınız var mı? <a href="<?php echo APP_URL; ?>login.php">Giriş Yap</a>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
