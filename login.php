<?php
// login.php - User Login Page
require_once __DIR__ . '/config.php';

if (isLoggedIn()) {
    redirect(APP_URL . 'index.php');
}

$error = '';
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($username) || empty($password)) {
        $error = 'Please enter your username and password.';
    } else {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE username = :username OR email = :email LIMIT 1");
        $stmt->execute([':username' => $username, ':email' => $username]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = (int)$user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['user_email'] = $user['email'];
            $_SESSION['user_role'] = $user['role'];
            $_SESSION['profile_image'] = $user['profile_image'];

            setFlash('Welcome back, ' . $user['username'] . '!', 'success');
            redirect(APP_URL . 'index.php');
        } else {
            $error = 'Invalid username or password.';
        }
    }
}

$page_title = 'Login';
require_once __DIR__ . '/includes/header.php';
?>

<div class="auth-container">
    <div class="auth-card">
        <div class="auth-header">
            <h1 class="auth-title">Sign in to Planify</h1>
            <p class="page-subtitle">Manage your tasks and projects efficiently.</p>
        </div>

        <?php if (!empty($error)): ?>
            <div class="flash danger">
                <?php echo sanitize($error); ?>
            </div>
        <?php endif; ?>

        <form action="<?php echo APP_URL; ?>login.php" method="POST">
            <div class="form-group">
                <label for="username" class="form-label">Username or Email</label>
                <input type="text" id="username" name="username" class="form-control"
                       value="<?php echo sanitize($username); ?>" required autofocus>
            </div>

            <div class="form-group">
                <label for="password" class="form-label">Password</label>
                <input type="password" id="password" name="password" class="form-control" required>
            </div>

            <div class="form-actions" style="margin-top: 1.5rem;">
                <button type="submit" class="btn btn-primary" style="width: 100%;">Sign In</button>
            </div>
        </form>

        <div class="auth-footer">
            Don't have an account? <a href="<?php echo APP_URL; ?>register.php">Register now</a>
            <div style="margin-top: 1rem; padding-top: 1rem; border-top: 1px solid rgba(255,255,255,0.08); font-size: 0.8rem; color: rgba(255,255,255,0.4);">
                <strong style="color: rgba(255,255,255,0.6);">Test Accounts:</strong><br>
                Admin: <code>admin</code> / <code>password</code><br>
                Member: <code>tolga</code> / <code>password</code>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
