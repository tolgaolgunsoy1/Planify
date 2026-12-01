-- Planify Database Schema
-- Created for IMS207 / IMS301 Web Design and Internet Programming Course Project
-- D2: Task Board (Görev Tahtası)

-- 1. Users Tablosu
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('member', 'admin') DEFAULT 'member',
    profile_image VARCHAR(255) DEFAULT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Projects Tablosu
CREATE TABLE IF NOT EXISTS projects (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    title VARCHAR(120) NOT NULL,
    description TEXT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Tasks Tablosu
CREATE TABLE IF NOT EXISTS tasks (
    id INT AUTO_INCREMENT PRIMARY KEY,
    project_id INT NOT NULL,
    title VARCHAR(160) NOT NULL,
    description TEXT NULL,
    status ENUM('to_do', 'doing', 'done') DEFAULT 'to_do',
    due_date DATE NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Performans için İndeksler
CREATE INDEX idx_projects_user ON projects(user_id);
CREATE INDEX idx_tasks_project ON tasks(project_id);
CREATE INDEX idx_tasks_status ON tasks(status);
CREATE INDEX idx_tasks_due_date ON tasks(due_date);

-- ============================================
-- Örnek Başlangıç Verileri (Seed Data)
-- Admin: admin / admin123
-- Member: tolga / password123
-- ============================================
INSERT INTO users (id, username, email, password, role, profile_image) VALUES
(1, 'admin', 'admin@planify.local', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', NULL),
(2, 'tolga', 'tolga@planify.local', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'member', NULL)
ON DUPLICATE KEY UPDATE id=id;

-- Örnek Projeler
INSERT INTO projects (id, user_id, title, description) VALUES
(1, 2, 'Web Programlama Dönem Projesi', 'IMS207 / IMS301 için Planify görev tahtası geliştirme çalışması.'),
(2, 2, 'Mobil Uygulama Arayüzü', 'Yeni mobil kanban paneli tasarımı ve kullanıcı deneyimi prototipleri.'),
(3, 1, 'Sistem Altyapı İyileştirmesi', 'Admin tarafından yönetilen sunucu ve güvenlik yapılandırmaları.')
ON DUPLICATE KEY UPDATE id=id;

-- Örnek Görevler (Teslim tarihi geçmiş görevler overdue vurgusu içindir)
INSERT INTO tasks (id, project_id, title, description, status, due_date) VALUES
(1, 1, 'Veritabanı Şemasını Hazırla', 'users, projects ve tasks tablolarını ilişkisel olarak kur.', 'done', '2025-01-10'),
(2, 1, 'Giriş ve Kayıt Sayfalarını Kodla', 'Oturum yönetimi ve parola hashleme işlemlerini tamamla.', 'done', '2025-01-15'),
(3, 1, 'Kanban Tahtası Tasarımını Çiz', 'To Do, Doing ve Done sütunları için Flexbox CSS kuralları hazırla.', 'doing', '2026-11-01'),
(4, 1, 'Günü Geçen Görev Vurgusunu Ekle', 'Teslim tarihi geçmiş görevleri kırmızı kenarlık ile vurgula.', 'doing', '2025-02-01'),
(5, 1, 'Proje Raporunu Yaz', 'Sistem mimarisi ve test senaryolarını dokümante et.', 'to_do', '2025-01-20'),
(6, 1, 'JavaScript Form Doğrulama', 'Client-side kontrolleri ve modal pencereyi ekle.', 'to_do', '2026-12-31'),
(7, 2, 'Wireframe Taslakları Çiz', 'Figma üzerinde mobil kullanıcı akışlarını belirle.', 'done', '2025-01-05'),
(8, 2, 'Renk Paleti ve Tipografi Belirle', 'Koyu mavi ve gri tonlarına uygun tema seçimi.', 'doing', '2026-11-15'),
(9, 2, 'Kullanıcı Testleri Yap', 'Arayüz prototipini 5 kullanıcı ile test et.', 'to_do', '2025-01-01')
ON DUPLICATE KEY UPDATE id=id;