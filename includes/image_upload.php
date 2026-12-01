<?php
// includes/image_upload.php - Image upload helper
require_once __DIR__ . '/../config.php';

function handleImageUpload($file, $subdir = '') {
    if (!isset($file) || $file['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'error' => 'Dosya yüklenemedi.'];
    }

    if ($file['size'] > MAX_UPLOAD_SIZE) {
        return ['success' => false, 'error' => 'Dosya boyutu 1 MB\'ı aşamaz.'];
    }

    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ALLOWED_EXTENSIONS)) {
        return ['success' => false, 'error' => 'Geçersiz dosya uzantısı. Izin verilenler: ' . implode(', ', ALLOWED_EXTENSIONS)];
    }

    $upload_path = UPLOAD_DIR . $subdir;
    if (!is_dir($upload_path)) {
        mkdir($upload_path, 0755, true);
    }

    $filename = uniqid() . '_' . time() . '.' . $ext;
    $full_path = $upload_path . $filename;

    if (move_uploaded_file($file['tmp_name'], $full_path)) {
        $relative = 'uploads/' . ($subdir ? $subdir . '/' : '') . $filename;
        return ['success' => true, 'path' => $relative];
    }

    return ['success' => false, 'error' => 'Dosya kaydedilemedi.'];
}