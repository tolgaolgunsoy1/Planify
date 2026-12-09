-- Planify Database Schema
-- Created for IMS207 / IMS301 Web Design and Internet Programming Course Project
-- D2: Task Board

-- 1. Users Table
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('member', 'admin') DEFAULT 'member',
    profile_image VARCHAR(255) DEFAULT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Projects Table
CREATE TABLE IF NOT EXISTS projects (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    title VARCHAR(120) NOT NULL,
    description TEXT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Tasks Table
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

-- Indexes for Performance
CREATE INDEX idx_projects_user ON projects(user_id);
CREATE INDEX idx_tasks_project ON tasks(project_id);
CREATE INDEX idx_tasks_status ON tasks(status);
CREATE INDEX idx_tasks_due_date ON tasks(due_date);

-- ============================================
-- Sample Seed Data
-- Admin: admin / admin123
-- Member: tolga / password123
-- ============================================
INSERT INTO users (id, username, email, password, role, profile_image) VALUES
(1, 'admin', 'admin@planify.local', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', NULL),
(2, 'tolga', 'tolga@planify.local', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'member', NULL)
ON DUPLICATE KEY UPDATE id=id;

-- Sample Projects
INSERT INTO projects (id, user_id, title, description) VALUES
(1, 2, 'Web Programming Term Project', 'Planify task board development for IMS207 / IMS301.'),
(2, 2, 'Mobile App Interface', 'New mobile kanban panel design and UX prototypes.'),
(3, 1, 'System Infrastructure Improvements', 'Server and security configurations managed by admin.')
ON DUPLICATE KEY UPDATE id=id;

-- Sample Tasks (Overdue tasks for highlight testing)
INSERT INTO tasks (id, project_id, title, description, status, due_date) VALUES
(1, 1, 'Prepare Database Schema', 'Set up users, projects and tasks tables relationally.', 'done', '2025-01-10'),
(2, 1, 'Code Login and Register Pages', 'Complete session management and password hashing.', 'done', '2025-01-15'),
(3, 1, 'Design Kanban Board', 'Flexbox CSS rules for To Do, Doing and Done columns.', 'doing', '2026-11-01'),
(4, 1, 'Add Overdue Task Highlight', 'Highlight overdue tasks with red border.', 'doing', '2025-02-01'),
(5, 1, 'Write Project Report', 'Document system architecture and test scenarios.', 'to_do', '2025-01-20'),
(6, 1, 'JavaScript Form Validation', 'Add client-side validation and modal window.', 'to_do', '2026-12-31'),
(7, 2, 'Draw Wireframe Drafts', 'Define mobile user flows in Figma.', 'done', '2025-01-05'),
(8, 2, 'Define Color Palette and Typography', 'Theme selection for dark blue and gray tones.', 'doing', '2026-11-15'),
(9, 2, 'Conduct User Tests', 'Test UI prototype with 5 users.', 'to_do', '2025-01-01')
ON DUPLICATE KEY UPDATE id=id;