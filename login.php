<?php
// login.php - Kullanıcı Giriş Sayfası
require_once __DIR__ . '/config.php';

// Zaten giriş yapmışsa panoya yönlendir
if (isLoggedIn()) {
    redirect(APP_URL . 'index.php');
}

$error = '';
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($username) || empty($password)) {
        $error = 'Lütfen kullanıcı adı ve parolanızı girin.';
    } else {
        // Kullanıcıyı veritabanında ara (PDO Prepared Statement)
        $stmt = $pdo->prepare("SELECT * FROM users WHERE username = :username OR email = :email LIMIT 1");
        $stmt->execute([
            ':username' => $username,
            ':email' => $username
        ]);
        $user = $stmt->fetch();

        // Parola doğrulaması (password_verify)
        if ($user && password_verify($password, $user['password'])) {
            // Oturumu başlat ve kullanıcı bilgilerini session'a kaydet
            $_SESSION['user_id'] = (int)$user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['user_email'] = $user['email'];
            $_SESSION['user_role'] = $user['role'];
            $_SESSION['profile_image'] = $user['profile_image'];

            setFlash('Hoş geldiniz, ' . $user['username'] . '!', 'success');
            redirect(APP_URL . 'index.php');
        } else {
            $error = 'Geçersiz kullanıcı adı veya parola.';
        }
    }
}

$page_title = 'Giriş Yap';
require_once __DIR__ . '/includes/header.php';
?>

<div class="auth-container">
    <div class="auth-card">
        <div class="auth-header">
            <h1 class="auth-title">Planify'a Giriş Yap</h1>
            <p class="page-subtitle">Görevlerinizi ve projelerinizi düzenlemeye başlayın.</p>
        </div>

        <?php if (!empty($error)): ?>
            <div class="flash danger">
                <?php echo sanitize($error); ?>
            </div>
        <?php endif; ?>

        <form action="<?php echo APP_URL; ?>login.php" method="POST">
            <div class="form-group">
                <label for="username" class="form-label">Kullanıcı Adı veya E-posta</label>
                <input type="text" id="username" name="username" class="form-control" 
                       value="<?php echo sanitize($username); ?>" required autofocus>
            </div>

            <div class="form-group">
                <label for="password" class="form-label">Parola</label>
                <input type="password" id="password" name="password" class="form-control" required>
            </div>

            <div class="form-actions" style="margin-top: 1.5rem;">
                <button type="submit" class="btn btn-primary" style="width: 100%;">Giriş Yap</button>
            </div>
        </form>

        <div class="auth-footer">
            Hesabınız yok mu? <a href="<?php echo APP_URL; ?>register.php">Hemen Kaydolun</a>
            <div style="margin-top: 1rem; padding-top: 1rem; border-top: 1px dashed #e2e8f0; font-size: 0.8rem; color: #64748b;">
                <strong>Test Giriş Bilgileri:</strong><br>
                Yönetici: <code>admin</code> / <code>password</code><br>
                Üye: <code>tolga</code> / <code>password</code>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
