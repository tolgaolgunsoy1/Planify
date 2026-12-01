<?php
// profile.php - Kullanıcı Profili ve Resim Yükleme (Upload)
require_once __DIR__ . '/config.php';

if (!isLoggedIn()) {
    setFlash('Lütfen profilinizi görüntülemek için giriş yapın.', 'warning');
    redirect(APP_URL . 'login.php');
}

$user_id = (int)$_SESSION['user_id'];
$errors = [];
$success = '';

// Mevcut kullanıcı bilgilerini getir
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = :id LIMIT 1");
$stmt->execute([':id' => $user_id]);
$user = $stmt->fetch();

if (!$user) {
    redirect(APP_URL . 'logout.php');
}

// Form gönderildiğinde (Profil Güncelleme + Dosya Yükleme)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $new_password = $_POST['new_password'] ?? '';

    // E-posta kontrolü
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Geçerli bir e-posta adresi giriniz.';
    } else {
        // E-posta başka birinde var mı?
        $emailStmt = $pdo->prepare("SELECT id FROM users WHERE email = :email AND id != :id LIMIT 1");
        $emailStmt->execute([':email' => $email, ':id' => $user_id]);
        if ($emailStmt->fetch()) {
            $errors[] = 'Bu e-posta adresi başka bir kullanıcı tarafından kullanılmaktadır.';
        }
    }

    // Dosya Yükleme Kontrolü (1 MB sınırı, uzantı ve MIME kontrolü)
    $uploaded_filename = $user['profile_image']; // Varsayılan mevcut resim

    if (isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] !== UPLOAD_ERR_NO_FILE) {
        $file = $_FILES['profile_image'];

        if ($file['error'] !== UPLOAD_ERR_OK) {
            $errors[] = 'Dosya yükleme hatası oluştu (Kod: ' . $file['error'] . ').';
        } else {
            // 1. Boyut kontrolü (Maksimum 1 MB = 1048576 bytes)
            if ($file['size'] > MAX_UPLOAD_SIZE) {
                $errors[] = 'Yüklenen dosya boyutu 1 MB sınırını aşıyor (Yüklenen: ' . round($file['size'] / 1024, 1) . ' KB).';
            }

            // 2. Uzantı kontrolü
            $original_ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            if (!in_array($original_ext, ALLOWED_EXTENSIONS)) {
                $errors[] = 'Geçersiz dosya formatı. İzin verilenler: ' . implode(', ', ALLOWED_EXTENSIONS);
            }

            // 3. Güvenlik: Gerçek resim olup olmadığını doğrula (getimagesize)
            $image_info = @getimagesize($file['tmp_name']);
            if ($image_info === false) {
                $errors[] = 'Yüklenen dosya geçerli bir resim formatında değil.';
            }

            // Hata yoksa dosyayı güvenli isimle kaydet
            if (empty($errors)) {
                $new_filename = 'avatar_' . $user_id . '_' . bin2hex(random_bytes(6)) . '.' . $original_ext;
                $target_path = UPLOAD_DIR . $new_filename;

                if (move_uploaded_file($file['tmp_name'], $target_path)) {
                    // Eski resmi sil (eğer varsa ve varsayılan değilse)
                    if (!empty($user['profile_image']) && file_exists(UPLOAD_DIR . $user['profile_image'])) {
                        @unlink(UPLOAD_DIR . $user['profile_image']);
                    }
                    $uploaded_filename = $new_filename;
                    $_SESSION['profile_image'] = $new_filename;
                } else {
                    $errors[] = 'Dosya sunucuya kaydedilirken bir hata oluştu.';
                }
            }
        }
    }

    // Parola değiştirilecek mi?
    $update_password = false;
    $hashed_pass = null;
    if (!empty($new_password)) {
        if (strlen($new_password) < 6) {
            $errors[] = 'Yeni parola en az 6 karakter olmalıdır.';
        } else {
            $update_password = true;
            $hashed_pass = password_hash($new_password, PASSWORD_DEFAULT);
        }
    }

    // Veritabanı güncelleme
    if (empty($errors)) {
        if ($update_password) {
            $upStmt = $pdo->prepare("UPDATE users SET email = :email, profile_image = :img, password = :pass WHERE id = :id");
            $upStmt->execute([
                ':email' => $email,
                ':img' => $uploaded_filename,
                ':pass' => $hashed_pass,
                ':id' => $user_id
            ]);
        } else {
            $upStmt = $pdo->prepare("UPDATE users SET email = :email, profile_image = :img WHERE id = :id");
            $upStmt->execute([
                ':email' => $email,
                ':img' => $uploaded_filename,
                ':id' => $user_id
            ]);
        }

        $_SESSION['user_email'] = $email;
        setFlash('Profil bilgileriniz başarıyla güncellendi.', 'success');
        redirect(APP_URL . 'profile.php');
    }
}

$page_title = 'Profilim';
require_once __DIR__ . '/includes/header.php';
?>

<div class="page-header">
    <div>
        <h1 class="page-title">Profil Ayarları</h1>
        <p class="page-subtitle">Hesap bilgilerinizi ve profil resminizi güncelleyin.</p>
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
    <!-- Sol Kolon: Avatar Görünümü -->
    <div class="avatar-preview-box">
        <?php 
        $avatarSrc = !empty($user['profile_image']) 
            ? APP_URL . 'uploads/' . $user['profile_image'] 
            : APP_URL . 'images/default-avatar.svg';
        ?>
        <img src="<?php echo $avatarSrc; ?>" alt="Profil Resmi" id="avatarPreview" class="avatar-large" onerror="this.src='<?php echo APP_URL; ?>images/default-avatar.svg'">
        <h3 style="color: #1f3864; margin-bottom: 0.25rem;"><?php echo sanitize($user['username']); ?></h3>
        <p style="font-size: 0.85rem; color: #64748b; margin-bottom: 0.75rem;"><?php echo sanitize($user['email']); ?></p>
        <span class="badge badge-<?php echo $user['role'] === 'admin' ? 'admin' : 'member'; ?>">
            <?php echo ucfirst($user['role']); ?>
        </span>
        <div style="margin-top: 1.25rem; font-size: 0.8rem; color: #94a3b8; text-align: left; border-top: 1px solid #f1f5f9; padding-top: 0.75rem;">
            <div><strong>Kayıt Tarihi:</strong> <?php echo date('d.m.Y H:i', strtotime($user['created_at'])); ?></div>
        </div>
    </div>

    <!-- Sağ Kolon: Profil Güncelleme Formu -->
    <div class="card-panel">
        <form action="<?php echo APP_URL; ?>profile.php" method="POST" enctype="multipart/form-data" class="js-validate-profile">
            <div class="form-group">
                <label class="form-label">Kullanıcı Adı</label>
                <input type="text" class="form-control" value="<?php echo sanitize($user['username']); ?>" disabled>
                <div class="form-text">Kullanıcı adı değiştirilemez.</div>
            </div>

            <div class="form-group">
                <label for="email" class="form-label">E-posta Adresi *</label>
                <input type="email" id="email" name="email" class="form-control" 
                       value="<?php echo sanitize($user['email']); ?>" required>
            </div>

            <div class="form-group">
                <label for="profile_image" class="form-label">Profil Resmi Yükle (Maksimum 1 MB)</label>
                <input type="file" id="profile_image" name="profile_image" class="form-control" 
                       accept="image/jpeg,image/png,image/webp,image/gif">
                <div class="form-text">İzin verilen formatlar: JPG, PNG, WEBP, GIF. Boyut: maks. 1 MB.</div>
                <div class="form-error js-error-file"></div>
            </div>

            <div class="form-group" style="margin-top: 1.5rem; padding-top: 1.5rem; border-top: 1px dashed #e2e8f0;">
                <label for="new_password" class="form-label">Yeni Parola (Değiştirmek istemiyorsanız boş bırakın)</label>
                <input type="password" id="new_password" name="new_password" class="form-control" minlength="6">
                <div class="form-text">En az 6 karakter olmalıdır.</div>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Değişiklikleri Kaydet</button>
                <a href="<?php echo APP_URL; ?>index.php" class="btn btn-secondary">İptal</a>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
