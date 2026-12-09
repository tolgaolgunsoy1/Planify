<?php
// profile.php - User Profile and Image Upload
require_once __DIR__ . '/config.php';

if (!isLoggedIn()) {
    setFlash('Please log in to view your profile.', 'warning');
    redirect(APP_URL . 'login.php');
}

$user_id = (int)$_SESSION['user_id'];
$errors = [];

$stmt = $pdo->prepare("SELECT * FROM users WHERE id = :id LIMIT 1");
$stmt->execute([':id' => $user_id]);
$user = $stmt->fetch();

if (!$user) {
    redirect(APP_URL . 'logout.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Remove photo action
    if (isset($_POST['action']) && $_POST['action'] === 'remove_photo') {
        if (!empty($user['profile_image']) && file_exists(UPLOAD_DIR . $user['profile_image'])) {
            @unlink(UPLOAD_DIR . $user['profile_image']);
        }
        $pdo->prepare("UPDATE users SET profile_image = NULL WHERE id = :id")->execute([':id' => $user_id]);
        $_SESSION['profile_image'] = null;
        setFlash('Profile photo removed.', 'success');
        redirect(APP_URL . 'profile.php');
    }

    $email = trim($_POST['email'] ?? '');
    $new_password = $_POST['new_password'] ?? '';

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    } else {
        $emailStmt = $pdo->prepare("SELECT id FROM users WHERE email = :email AND id != :id LIMIT 1");
        $emailStmt->execute([':email' => $email, ':id' => $user_id]);
        if ($emailStmt->fetch()) {
            $errors[] = 'This email address is already in use by another account.';
        }
    }

    $uploaded_filename = $user['profile_image'];

    if (isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] !== UPLOAD_ERR_NO_FILE) {
        $file = $_FILES['profile_image'];

        if ($file['error'] !== UPLOAD_ERR_OK) {
            $errors[] = 'File upload error (Code: ' . $file['error'] . ').';
        } else {
            if ($file['size'] > MAX_UPLOAD_SIZE) {
                $errors[] = 'File size exceeds the 1 MB limit (Uploaded: ' . round($file['size'] / 1024, 1) . ' KB).';
            }

            $original_ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            if (!in_array($original_ext, ALLOWED_EXTENSIONS)) {
                $errors[] = 'Invalid file format. Allowed: ' . implode(', ', ALLOWED_EXTENSIONS);
            }

            $image_info = @getimagesize($file['tmp_name']);
            if ($image_info === false) {
                $errors[] = 'The uploaded file is not a valid image.';
            }

            if (empty($errors)) {
                $new_filename = 'avatar_' . $user_id . '_' . bin2hex(random_bytes(6)) . '.' . $original_ext;
                $target_path = UPLOAD_DIR . $new_filename;

                if (move_uploaded_file($file['tmp_name'], $target_path)) {
                    if (!empty($user['profile_image']) && file_exists(UPLOAD_DIR . $user['profile_image'])) {
                        @unlink(UPLOAD_DIR . $user['profile_image']);
                    }
                    $uploaded_filename = $new_filename;
                    $_SESSION['profile_image'] = $new_filename;
                } else {
                    $errors[] = 'An error occurred while saving the file to the server.';
                }
            }
        }
    }

    $update_password = false;
    $hashed_pass = null;
    if (!empty($new_password)) {
        if (strlen($new_password) < 12 || !preg_match('/[A-Z]/', $new_password) || !preg_match('/[a-z]/', $new_password) || !preg_match('/[^A-Za-z0-9]/', $new_password)) {
            $errors[] = 'New password must be at least 12 characters and include uppercase, lowercase, and a special character.';
        } else {
            $update_password = true;
            $hashed_pass = password_hash($new_password, PASSWORD_DEFAULT);
        }
    }

    if (empty($errors)) {
        if ($update_password) {
            $upStmt = $pdo->prepare("UPDATE users SET email = :email, profile_image = :img, password = :pass WHERE id = :id");
            $upStmt->execute([':email' => $email, ':img' => $uploaded_filename, ':pass' => $hashed_pass, ':id' => $user_id]);
        } else {
            $upStmt = $pdo->prepare("UPDATE users SET email = :email, profile_image = :img WHERE id = :id");
            $upStmt->execute([':email' => $email, ':img' => $uploaded_filename, ':id' => $user_id]);
        }

        $_SESSION['user_email'] = $email;
        setFlash('Profile updated successfully.', 'success');
        redirect(APP_URL . 'profile.php');
    }
}

$page_title = 'My Profile';
require_once __DIR__ . '/includes/header.php';
?>

<div class="page-header">
    <div>
        <h1 class="page-title">Profile Settings</h1>
        <p class="page-subtitle">Update your account information and profile picture.</p>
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

<div class="profile-layout">
    <div class="avatar-preview-box">
        <?php
        $avatarSrc = !empty($user['profile_image'])
            ? APP_URL . 'uploads/' . $user['profile_image']
            : APP_URL . 'images/default-avatar.svg';
        ?>
        <img src="<?php echo $avatarSrc; ?>" alt="Profile Picture" id="avatarPreview" class="avatar-large" onerror="this.src='<?php echo APP_URL; ?>images/default-avatar.svg'">
        <h3 style="color: #1f3864; margin-bottom: 0.25rem;"><?php echo sanitize($user['username']); ?></h3>
        <p style="font-size: 0.85rem; color: #64748b; margin-bottom: 0.75rem;"><?php echo sanitize($user['email']); ?></p>
        <span class="badge badge-<?php echo $user['role'] === 'admin' ? 'admin' : 'member'; ?>">
            <?php echo ucfirst($user['role']); ?>
        </span>
        <div style="margin-top: 1.25rem; font-size: 0.8rem; color: #94a3b8; text-align: left; border-top: 1px solid #f1f5f9; padding-top: 0.75rem;">
            <div><strong>Registered:</strong> <?php echo date('d.m.Y H:i', strtotime($user['created_at'])); ?></div>
        </div>
    </div>

    <div class="card-panel">
        <form action="<?php echo APP_URL; ?>profile.php" method="POST" enctype="multipart/form-data" class="js-validate-profile">
            <div class="form-group">
                <label class="form-label">Username</label>
                <input type="text" class="form-control" value="<?php echo sanitize($user['username']); ?>" disabled>
                <div class="form-text">Username cannot be changed.</div>
            </div>

            <div class="form-group">
                <label for="email" class="form-label">Email Address *</label>
                <input type="email" id="email" name="email" class="form-control"
                       value="<?php echo sanitize($user['email']); ?>" required>
            </div>

            <div class="form-group">
                <label for="profile_image" class="form-label">Upload Profile Picture (Max 1 MB)</label>
                <input type="file" id="profile_image" name="profile_image" class="form-control"
                       accept="image/jpeg,image/png,image/webp,image/gif">
                <div class="form-text">Allowed formats: JPG, PNG, WEBP, GIF. Max size: 1 MB.</div>
                <div class="form-error js-error-file"></div>
            </div>
            <?php if (!empty($user['profile_image'])): ?>
            <div class="form-group">
                <form action="<?php echo APP_URL; ?>profile.php" method="POST" style="display:inline;" onsubmit="return confirm('Remove profile photo?');">
                    <input type="hidden" name="action" value="remove_photo">
                    <button type="submit" class="btn btn-danger btn-sm">Remove Photo</button>
                </form>
            </div>
            <?php endif; ?>

            <div class="form-group" style="margin-top: 1.5rem; padding-top: 1.5rem; border-top: 1px dashed #e2e8f0;">
                <label for="new_password" class="form-label">New Password (leave blank to keep current)</label>
                <input type="password" id="new_password" name="new_password" class="form-control" minlength="12">
                <div class="form-text">At least 12 characters, with uppercase, lowercase, and a special character.</div>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Save Changes</button>
                <a href="<?php echo APP_URL; ?>index.php" class="btn btn-secondary">Cancel</a>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
