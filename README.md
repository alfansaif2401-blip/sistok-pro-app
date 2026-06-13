# 🏭 SiStok Pro — Panduan Instalasi

**Integrated Inventory & Logistics System**
Versi 1.0.0 | PHP Native OOP + MySQL (PDO)

---

## ✅ Persyaratan Sistem

| Komponen | Minimum |
|----------|---------|
| PHP      | 8.0+    |
| MySQL    | 5.7+ / MariaDB 10.3+ |
| Web Server | Apache / Nginx |
| Browser  | Chrome, Firefox, Edge (versi terbaru) |

> 💡 **Rekomendasi**: Gunakan **XAMPP** (Windows) atau **Laragon** untuk development lokal.

---

## 🚀 Langkah Instalasi (5 Menit)

### Langkah 1 — Letakkan Folder Proyek

Salin folder `sistok-pro` ke direktori web server Anda:

```
XAMPP   → C:\xampp\htdocs\sistok-pro\
Laragon → C:\laragon\www\sistok-pro\
```

### Langkah 2 — Import Database

1. Buka **phpMyAdmin** di browser: `http://localhost/phpmyadmin`
2. Klik tab **"Import"** (bukan buat database dulu, sudah otomatis)
3. Klik tombol **"Choose File"** → pilih file `database.sql`
4. Klik tombol **"Go"** / **"Import"**
5. Pastikan muncul pesan **"Import has been successfully finished"**

### Langkah 3 — Konfigurasi (Jika Perlu)

Buka file `config.php` dan sesuaikan jika diperlukan:

```php
define('DB_HOST', 'localhost');  // Host database (default: localhost)
define('DB_NAME', 'sistok_pro'); // Nama database (sudah dibuat otomatis)
define('DB_USER', 'root');       // Username MySQL (XAMPP default: root)
define('DB_PASS', '');           // Password MySQL (XAMPP default: kosong)

// Sesuaikan dengan nama folder Anda
define('BASE_URL', '/sistok-pro');
```

### Langkah 4 — Fix Password (WAJIB!)

1. Buka browser, akses: `http://localhost/sistok-pro/generate_password.php`
2. Halaman akan otomatis memperbaiki hash password semua user
3. **Setelah selesai, hapus file `generate_password.php`!**

### Langkah 5 — Akses Aplikasi

Buka browser dan akses: `http://localhost/sistok-pro`

---

## 🔑 Akun Demo

| Username     | Password     | Role         |
|--------------|--------------|--------------|
| `superadmin` | `admin123`   | Super Admin  |
| `staff1`     | `staff123`   | Staff Gudang |
| `manager1`   | `manager123` | Manager      |

---

## 📁 Struktur Direktori

```
sistok-pro/
├── config.php              ← Konfigurasi utama & session
├── index.php               ← Entry point (redirect otomatis)
├── login.php               ← Halaman login
├── logout.php              ← Handler logout
├── dashboard.php           ← Dashboard utama
├── generate_password.php   ← Fix password (hapus setelah pakai!)
├── database.sql            ← Schema & dummy data
│
├── classes/                ← OOP Classes
│   ├── Database.php        ← Singleton PDO connection
│   ├── Auth.php            ← Autentikasi & RBAC
│   ├── Barang.php          ← Model inventori
│   ├── Kategori.php        ← Model kategori
│   └── User.php            ← Model manajemen user
│
├── includes/               ← Komponen reusable
│   ├── header.php          ← HTML head + CSS
│   ├── sidebar.php         ← Navigasi sidebar
│   ├── navbar.php          ← Top navigation bar
│   ├── footer.php          ← JS libraries + scripts
│   └── 403.php             ← Halaman akses ditolak
│
├── assets/
│   └── css/
│       └── custom.css      ← Stylesheet utama SiStok Pro
│
├── barang/                 ← Modul inventori
│   ├── index.php           ← Daftar semua barang
│   ├── create.php          ← Tambah barang baru
│   ├── edit.php            ← Edit data barang
│   ├── detail.php          ← Detail & history stok
│   ├── delete.php          ← Hapus barang
│   └── stock_update.php    ← Transaksi masuk/keluar stok
│
├── users/                  ← Modul manajemen user
│   ├── index.php           ← Daftar user
│   ├── create.php          ← Tambah user
│   ├── update.php          ← Update user
│   └── delete.php          ← Hapus user
│
├── kategori/               ← Modul kategori
│   ├── index.php
│   ├── create.php
│   ├── update.php
│   └── delete.php
│
└── laporan/                ← Modul laporan
    ├── index.php           ← Laporan stok + charts
    ├── history.php         ← Riwayat mutasi stok
    └── export.php          ← Export CSV
```

---

## 🔐 Hak Akses Per Role

| Fitur              | Super Admin | Staff Gudang | Manager |
|--------------------|:-----------:|:------------:|:-------:|
| Dashboard          | ✅          | ❌ (redirect) | ✅     |
| Lihat Data Barang  | ✅          | ✅           | ✅     |
| Tambah/Edit Barang | ✅          | ✅           | ❌     |
| Hapus Barang       | ✅          | ❌           | ❌     |
| Update Stok        | ✅          | ✅           | ❌     |
| Manajemen User     | ✅          | ❌           | ❌     |
| Manajemen Kategori | ✅          | ❌           | ❌     |
| Laporan Stok       | ✅          | ❌           | ✅     |
| Riwayat Stok       | ✅          | ❌           | ✅     |
| Export CSV         | ✅          | ❌           | ✅     |

---

## ⚠️ Troubleshooting

**Error: "Koneksi Database Gagal"**
→ Pastikan MySQL/MariaDB sudah running di XAMPP
→ Periksa konfigurasi DB_USER dan DB_PASS di `config.php`

**Halaman 404 setelah login**
→ Pastikan BASE_URL di `config.php` sesuai dengan nama folder
→ Contoh: folder `sistok-pro` → `define('BASE_URL', '/sistok-pro');`

**Login gagal meski password benar**
→ Jalankan ulang `generate_password.php` untuk fix hash

**Tampilan CSS tidak muncul**
→ Periksa koneksi internet (CSS/JS diload dari CDN)
→ Atau tambahkan `AllowOverride All` di httpd.conf Apache

---

*SiStok Pro v1.0.0 — Enterprise Inventory Management System*
