# Planify - Task Board

**IMS207 / IMS301 Web Design and Internet Programming Course Project**
- **Project Topic:** D2 - Task Board
- **Tech Stack:** Plain PHP 8, MySQL (PDO), Semantic HTML5, CSS3 (Flexbox & Responsive), Vanilla JavaScript
- **Live Site:** https://planify.freedev.app

---

## Table of Contents

1. [Requirements](#requirements)
2. [Local Setup (XAMPP)](#local-setup-xampp)
3. [Database Setup](#database-setup)
4. [Test Users](#test-users)
5. [Live Server Deployment (InfinityFree + WinSCP)](#live-server-deployment)
6. [Project Structure](#project-structure)
7. [Features](#features)

---

## Requirements

- **XAMPP** (Apache + MySQL + PHP 8) — for local development
- **WinSCP** — for uploading files via FTP to server
- **InfinityFree** account — free PHP 8 + MySQL hosting

---

## Local Setup (XAMPP)

1. Download and install XAMPP from [https://www.apachefriends.org](https://www.apachefriends.org).
2. Open XAMPP Control Panel (`C:\xampp\xampp-control.exe`).
3. Start **Apache** and **MySQL** services by clicking **Start**.
4. Copy project folder to `C:\xampp\htdocs\Planify`.
5. Open `http://localhost/Planify` in browser.

---

## Database Setup

### Local (XAMPP)

1. Open `http://localhost/phpmyadmin` in browser.
2. Click **New** (top left) and create a database named `planify`.
3. Select the created database, click **SQL** tab.
4. Copy and paste contents of `sql/schema.sql` and click **Go**.
5. Check connection info in `config.php`:

```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'planify');
define('DB_USER', 'root');
define('DB_PASS', '');
```

### Live Server (InfinityFree)

1. Create a new database in InfinityFree panel under **MySQL Databases**.
2. Enter phpMyAdmin, select your database.
3. Paste `sql/schema.sql` content into **SQL** tab and execute.
4. Update `config.php` with server details:

```php
define('DB_HOST', 'sql211.infinityfree.com');
define('DB_NAME', 'if0_XXXXXXX_planify');
define('DB_USER', 'if0_XXXXXXX');
define('DB_PASS', '***');
```

---

## Test Users

| Role | Username | Password |
|------|----------|----------|
| Admin | `admin` | `password` |
| Member | `tolga` | `password` |

> Use profile page to change passwords.

---

## Live Server Deployment

### Step 1 — InfinityFree Account

1. Go to [https://infinityfree.com](https://infinityfree.com) and create free account.
2. From **Hosting Accounts**, create a new hosting account.
3. Choose a domain (free subdomain: `sitename.infinityfreeapp.com`).
4. After account creation, note FTP and MySQL details:
   - FTP Host: `ftpupload.net`
   - MySQL Host: `sql2XX.infinityfree.com`

### Step 2 — Create Database

1. In InfinityFree panel, go to **MySQL Databases**.
2. Create new database (e.g., `if0_XXXXXXX_planify`).
3. Click **phpMyAdmin** button.
4. Select your database from left, paste `sql/schema.sql` into **SQL** tab and run.

### Step 3 — Update config.php

Update database info in `config.php` with InfinityFree details (see example above).

### Step 4 — Upload Files with WinSCP

1. Download and install WinSCP from [https://winscp.net](https://winscp.net).
2. Open WinSCP and enter:
   - **File Protocol:** FTP
   - **Host:** `ftpupload.net`
   - **Port:** 21
   - **Username:** `if0_XXXXXXX`
   - **Password:** Your InfinityFree password
3. Click **Login**.
4. In right panel, navigate to `htdocs` folder.
5. In left panel, go to `C:\Users\...\Planify` folder.
6. Select all files (Ctrl+A) and drag to right panel.
7. After upload completes, open your site in browser.

---

## Project Structure

```
Planify/
├── css/
│   └── style.css          # All custom CSS styles
├── images/
│   └── default-avatar.svg # Default profile image
├── includes/
│   ├── header.php         # Common header (nav, logo)
│   ├── footer.php         # Common footer
│   ├── middleware.php     # Session check helper
│   └── image_upload.php   # File upload helper
├── js/
│   └── app.js             # Vanilla JavaScript (modal, validation, counter)
├── sql/
│   └── schema.sql         # Database schema and sample data
├── uploads/               # Uploaded profile images
├── config.php             # Database connection and settings
├── index.php              # Kanban task board (main page)
├── login.php              # Login page
├── register.php           # Registration page
├── logout.php             # Logout process
├── projects.php           # Project list and creation
├── project_edit.php       # Project edit and delete
├── task_add.php           # Task creation (POST handler)
├── task_edit.php          # Task edit and delete
├── task_status.php        # Task status update (POST handler)
├── profile.php            # Profile and image upload
└── admin.php              # Admin panel
```

---

## Features

### Signature Features

1. **Kanban Task Board** — Tasks listed in "To Do", "Doing" and "Done" columns. Single-click status update via card buttons.
2. **Overdue Task Highlight** — Tasks past due date and not "done" highlighted with red border and "Overdue!" badge.
3. **Filter by Project** — Select project from dropdown to show only that project's tasks.
4. **Profile Image Upload** — Max 1 MB, JPG/PNG/WEBP/GIF formats.
5. **Vanilla JS** — Modal windows, live character counter, form validation, image preview.

### Technical Features

- Pure PHP 8, pure CSS3, pure JavaScript (no frameworks)
- PDO + Prepared Statements (SQL injection protection)
- `htmlspecialchars()` for XSS protection
- `password_hash()` / `password_verify()` for secure passwords
- Session-based authentication
- 2 user roles: `admin` and `member`
- Flexbox-based responsive design (`@media max-width: 768px`)
- Semantic HTML5 (`header`, `nav`, `main`, `footer`)

---

## AI Statement

This project received code development, debugging and setup assistance from Amazon Q Developer (AWS) AI tool.