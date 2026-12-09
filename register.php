<?php
// register.php - User Registration Page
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

    if (strlen($username) < 3 || strlen($username) > 50) {
        $errors[] = 'Username must be between 3 and 50 characters.';
    } elseif (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
        $errors[] = 'Username can only contain letters, numbers and underscores.';
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }

    if (strlen($password) < 12 || !preg_match('/[A-Z]/', $password) || !preg_match('/[a-z]/', $password) || !preg_match('/[0-9]/', $password) || !preg_match('/[^A-Za-z0-9]/', $password)) {
        $errors[] = 'Password must be at least 12 characters and include uppercase, lowercase, number, and a special character.';
    } elseif ($password !== $password_confirm) {
        $errors[] = 'Passwords do not match.';
    }

    if (empty($errors)) {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE username = :username OR email = :email LIMIT 1");
        $stmt->execute([':username' => $username, ':email' => $email]);
        if ($stmt->fetch()) {
            $errors[] = 'This username or email address is already in use.';
        }
    }

    if (empty($errors)) {
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        $role = 'member';

        $stmt = $pdo->prepare("INSERT INTO users (username, email, password, role) VALUES (:username, :email, :password, :role)");
        $result = $stmt->execute([
            ':username' => $username,
            ':email' => $email,
            ':password' => $hashed_password,
            ':role' => $role
        ]);

        if ($result) {
            $new_user_id = (int)$pdo->lastInsertId();

            $projStmt = $pdo->prepare("INSERT INTO projects (user_id, title, description) VALUES (:user_id, :title, :description)");
            $projStmt->execute([
                ':user_id' => $new_user_id,
                ':title' => 'My First Project',
                ':description' => 'My first project board on Planify.'
            ]);
            $proj_id = (int)$pdo->lastInsertId();

            $taskStmt = $pdo->prepare("INSERT INTO tasks (project_id, title, description, status, due_date) VALUES (:proj_id, :title, :desc, :status, :due)");
            $taskStmt->execute([
                ':proj_id' => $proj_id,
                ':title' => 'Get Started with Planify',
                ':desc' => 'Add new tasks, change their status and track due dates.',
                ':status' => 'to_do',
                ':due' => date('Y-m-d', strtotime('+3 days'))
            ]);

            $_SESSION['user_id'] = $new_user_id;
            $_SESSION['username'] = $username;
            $_SESSION['user_email'] = $email;
            $_SESSION['user_role'] = $role;
            $_SESSION['profile_image'] = null;

            setFlash('Registration successful! Welcome to Planify.', 'success');
            redirect(APP_URL . 'index.php');
        } else {
            $errors[] = 'An error occurred during registration. Please try again.';
        }
    }
}

$page_title = 'Register';
require_once __DIR__ . '/includes/header.php';
?>

<div class="auth-container">
    <div class="auth-card">
        <div class="auth-header">
            <h1 class="auth-title">Create an Account</h1>
            <p class="page-subtitle">Plan your projects and tasks with ease.</p>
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
                <label for="username" class="form-label">Username</label>
                <div class="input-icon-wrap">
                    <input type="text" id="username" name="username" class="form-control"
                           value="<?php echo sanitize($username); ?>" required autofocus minlength="3" maxlength="50"
                           placeholder="e.g. tolga_olgunsoy">
                    <span class="input-status" id="usernameIcon"></span>
                </div>
                <div id="usernameValidation" class="field-hint"></div>
            </div>

            <div class="form-group">
                <label for="email" class="form-label">Email Address</label>
                <div class="input-icon-wrap">
                    <input type="email" id="email" name="email" class="form-control"
                           value="<?php echo sanitize($email); ?>" required placeholder="you@planify.com">
                    <span class="input-status" id="emailIcon"></span>
                </div>
                <div id="emailValidation" class="field-hint"></div>
            </div>

            <div class="form-group">
                <label for="password" class="form-label">Password</label>
                <div class="password-wrap">
                    <input type="password" id="password" name="password" class="form-control" required minlength="12" autocomplete="new-password" placeholder="Min. 12 characters">
                    <button type="button" class="toggle-eye" data-target="password" aria-label="Show password">
                        <svg class="eye-open" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>
                        <svg class="eye-closed" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="display:none"><path d="M17.94 17.94A10.9 10.9 0 0 1 12 19c-6.5 0-10-7-10-7a18.5 18.5 0 0 1 5.06-5.94M9.9 4.24A9.1 9.1 0 0 1 12 5c6.5 0 10 7 10 7a18.5 18.5 0 0 1-2.16 3.19M1 1l22 22"/></svg>
                    </button>
                </div>
                <div class="pwd-strength-bar"><div id="strengthFill"></div></div>
                <div id="strengthLabel" class="field-hint"></div>
                <ul class="rules" id="rules">
                    <li data-rule="length">At least 12 characters</li>
                    <li data-rule="upper">One uppercase letter</li>
                    <li data-rule="lower">One lowercase letter</li>
                    <li data-rule="number">One number</li>
                    <li data-rule="special">One special character</li>
                </ul>
            </div>

            <div class="form-group">
                <label for="password_confirm" class="form-label">Confirm Password</label>
                <div class="password-wrap">
                    <input type="password" id="password_confirm" name="password_confirm" class="form-control" required minlength="12" autocomplete="new-password" placeholder="Re-enter your password">
                    <button type="button" class="toggle-eye" data-target="password_confirm" aria-label="Show password">
                        <svg class="eye-open" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>
                        <svg class="eye-closed" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="display:none"><path d="M17.94 17.94A10.9 10.9 0 0 1 12 19c-6.5 0-10-7-10-7a18.5 18.5 0 0 1 5.06-5.94M9.9 4.24A9.1 9.1 0 0 1 12 5c6.5 0 10 7 10 7a18.5 18.5 0 0 1-2.16 3.19M1 1l22 22"/></svg>
                    </button>
                </div>
                <div id="pwdMatch" class="field-hint"></div>
            </div>

            <div class="form-actions" style="margin-top: 1.5rem;">
                <button type="submit" id="submitBtn" class="btn btn-primary btn-register" disabled>Create Account</button>
            </div>
        </form>

        <div class="auth-footer">
            Already have an account? <a href="<?php echo APP_URL; ?>login.php">Sign In</a>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
