# Planify - Görev Tahtası (Task Board)

**IMS207 / IMS301 Web Tasarımı ve İnternet Programlama Dersi Dönem Projesi**
- **Proje Konusu:** D2 - Task Board (Görev Tahtası)
- **Teknoloji Yığını:** Plain PHP 8, MySQL (PDO), Semantik HTML5, CSS3 (Flexbox & Responsive), Vanilla JavaScript
- **Canlı Site:** https://planify.freedev.app

---

## 📋 İçindekiler

1. [Gereksinimler](#gereksinimler)
2. [Yerel Kurulum (XAMPP)](#yerel-kurulum-xampp)
3. [Veritabanı Kurulumu](#veritabanı-kurulumu)
4. [Test Kullanıcıları](#test-kullanıcıları)
5. [Canlı Sunucuya Yükleme (InfinityFree + WinSCP)](#canlı-sunucuya-yükleme)
6. [Proje Yapısı](#proje-yapısı)
7. [Özellikler](#özellikler)

---

## Gereksinimler

- **XAMPP** (Apache + MySQL + PHP 8) — yerel geliştirme için
- **WinSCP** — dosyaları FTP ile sunucuya yüklemek için
- **InfinityFree** hesabı — ücretsiz PHP 8 + MySQL hosting

---

## Yerel Kurulum (XAMPP)

1. [https://www.apachefriends.org](https://www.apachefriends.org) adresinden XAMPP'ı indirip kurun.
2. XAMPP Control Panel'i açın (`C:\xampp\xampp-control.exe`).
3. **Apache** ve **MySQL** servislerini **Start** butonuna basarak başlatın.
4. Proje klasörünü `C:\xampp\htdocs\Planify` konumuna kopyalayın.
5. Tarayıcıda `http://localhost/Planify` adresini açın.

---

## Veritabanı Kurulumu

### Yerel (XAMPP)

1. Tarayıcıda `http://localhost/phpmyadmin` adresini açın.
2. Sol üstten **Yeni** (New) butonuna tıklayıp `planify` adında bir veritabanı oluşturun.
3. Oluşturulan veritabanını seçin, üstten **SQL** sekmesine tıklayın.
4. `sql/schema.sql` dosyasının içeriğini kopyalayıp yapıştırın ve **Git** butonuna basın.
5. `config.php` dosyasındaki bağlantı bilgilerini kontrol edin:

```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'planify');
define('DB_USER', 'root');
define('DB_PASS', '');
```

### Canlı Sunucu (InfinityFree)

1. InfinityFree panelinde **MySQL Databases** bölümünden yeni bir veritabanı oluşturun.
2. phpMyAdmin'e girin, oluşturduğunuz veritabanını seçin.
3. **SQL** sekmesine `sql/schema.sql` içeriğini yapıştırıp çalıştırın.
4. `config.php` dosyasını sunucu bilgileriyle güncelleyin:

```php
define('DB_HOST', 'sql211.infinityfree.com');
define('DB_NAME', 'if0_XXXXXXX_planify');
define('DB_USER', 'if0_XXXXXXX');
define('DB_PASS', '***');
```

---

## Test Kullanıcıları

| Rol | Kullanıcı Adı | Şifre |
|-----|--------------|-------|
| Admin | `admin` | `password` |
| Üye | `tolga` | `password` |

> Şifreleri değiştirmek için profil sayfasını kullanabilirsiniz.

---

## Canlı Sunucuya Yükleme

### Adım 1 — InfinityFree Hesabı

1. [https://infinityfree.com](https://infinityfree.com) adresine gidip ücretsiz hesap oluşturun.
2. **Hosting Accounts** bölümünden yeni bir hosting hesabı açın.
3. Bir domain seçin (ücretsiz subdomain: `siteadi.infinityfreeapp.com`).
4. Hesap oluşturulduktan sonra FTP ve MySQL bilgilerini not alın:
   - FTP Host: `ftpupload.net`
   - MySQL Host: `sql2XX.infinityfree.com`

### Adım 2 — Veritabanını Oluştur

1. InfinityFree panelinde **MySQL Databases** bölümüne girin.
2. Yeni bir veritabanı oluşturun (örn: `if0_XXXXXXX_planify`).
3. **phpMyAdmin** butonuna tıklayın.
4. Sol taraftan veritabanınızı seçin, **SQL** sekmesine `sql/schema.sql` içeriğini yapıştırın ve çalıştırın.

### Adım 3 — config.php Güncelle

`config.php` dosyasındaki veritabanı bilgilerini InfinityFree bilgileriyle güncelleyin (yukarıdaki örneğe bakın).

### Adım 4 — WinSCP ile Dosyaları Yükle

1. [https://winscp.net](https://winscp.net) adresinden WinSCP'yi indirip kurun.
2. WinSCP'yi açın ve şu bilgileri girin:
   - **File Protocol:** FTP
   - **Host:** `ftpupload.net`
   - **Port:** 21
   - **Username:** `if0_XXXXXXX`
   - **Password:** InfinityFree şifreniz
3. **Login** butonuna tıklayın.
4. Sağ panelde `htdocs` klasörüne girin.
5. Sol panelde `C:\Users\...\Planify` klasörüne gidin.
6. Tüm dosyaları seçin (Ctrl+A) ve sağ panele sürükleyip bırakın.
7. Yükleme tamamlandıktan sonra sitenizi tarayıcıda açın.

---

## Proje Yapısı

```
Planify/
├── css/
│   └── style.css          # Tüm özgün CSS stilleri
├── images/
│   └── default-avatar.svg # Varsayılan profil resmi
├── includes/
│   ├── header.php         # Ortak üst kısım (nav, logo)
│   ├── footer.php         # Ortak alt kısım
│   ├── middleware.php     # Oturum kontrol yardımcısı
│   └── image_upload.php   # Dosya yükleme yardımcısı
├── js/
│   └── app.js             # Vanilla JavaScript (modal, doğrulama, sayaç)
├── sql/
│   └── schema.sql         # Veritabanı şeması ve örnek veriler
├── uploads/               # Yüklenen profil resimleri
├── config.php             # Veritabanı bağlantısı ve ayarlar
├── index.php              # Kanban görev tahtası (ana sayfa)
├── login.php              # Giriş sayfası
├── register.php           # Kayıt sayfası
├── logout.php             # Çıkış işlemi
├── projects.php           # Proje listesi ve ekleme
├── project_edit.php       # Proje düzenleme ve silme
├── task_add.php           # Görev ekleme (POST handler)
├── task_edit.php          # Görev düzenleme ve silme
├── task_status.php        # Görev durumu güncelleme (POST handler)
├── profile.php            # Profil ve resim yükleme
└── admin.php              # Yönetici paneli
```

---

## Özellikler

### İmza Özellikler (Signature Features)

1. **Kanban Görev Tahtası** — Görevler "Yapılacaklar", "Yapılıyor" ve "Tamamlandı" sütunlarında listelenir. Kartlar üzerindeki butonlarla tek tıkla durum güncellenir.
2. **Geciken Görev Vurgusu** — Teslim tarihi geçmiş ve "done" olmayan görevler kırmızı kenarlık ve "Gecikmiş!" rozeti ile vurgulanır.
3. **Projeye Göre Filtreleme** — Açılır listeden proje seçildiğinde yalnızca o projeye ait görevler listelenir.
4. **Profil Resmi Yükleme** — Maksimum 1 MB, JPG/PNG/WEBP/GIF formatlarında resim yüklenebilir.
5. **Vanilla JS** — Modal pencereler, canlı karakter sayacı, form doğrulama, resim önizleme.

### Teknik Özellikler

- Saf PHP 8, saf CSS3, saf JavaScript (framework yok)
- PDO + Prepared Statements (SQL injection koruması)
- `htmlspecialchars()` ile XSS koruması
- `password_hash()` / `password_verify()` ile güvenli şifreleme
- Session tabanlı oturum yönetimi
- 2 kullanıcı rolü: `admin` ve `member`
- Flexbox tabanlı responsive tasarım (`@media max-width: 768px`)
- Semantik HTML5 (`header`, `nav`, `main`, `footer`)

---

## 🤖 Yapay Zeka Beyanı

Bu projede Amazon Q Developer (AWS) yapay zeka aracından kod geliştirme, hata ayıklama ve kurulum süreçlerinde yardım alınmıştır.
