<?php
/**
 * SiStok Pro - Konfigurasi Utama Aplikasi
 * ========================================
 */

// ── Konfigurasi Database ──────────────────────────────────────
define('DB_HOST', 'localhost');
define('DB_NAME', 'db_sistok'); // <-- PASTIKAN ini sesuai dengan nama database di phpMyAdmin Anda
define('DB_USER', 'root');
define('DB_PASS', '');              // Password MySQL (XAMPP default: kosong)
define('DB_CHARSET', 'utf8mb4');    // Karakter set untuk mendukung emoji/simbol modern

// ── Konfigurasi Aplikasi ──────────────────────────────────────
define('APP_NAME', 'SiStok Pro');
define('APP_TAGLINE', 'Integrated Inventory & Logistics System');
define('APP_VERSION', '1.0.0');

// ── Base URL ─────────────────────────────────────────────────
// Jika folder Anda htdocs/sistok-pro, gunakan '/sistok-pro'
define('BASE_URL', '/sistok-pro');

// ── Root Path ─────────────────────────────────────────────────
define('ROOT_PATH', __DIR__);

// ── Pengaturan Stok ──────────────────────────────────────────
define('STOK_MINIMUM', 10);

// ── Timezone ──────────────────────────────────────────────────
date_default_timezone_set('Asia/Jakarta');

// ── Manajemen Session ────────────────────────────────────────
if (session_status() === PHP_SESSION_NONE) {
    session_name('SISTOK_SESSION');
    session_set_cookie_params([
        'lifetime' => 7200,        // 2 jam
        'path'     => '/',
        'secure'   => false,       // Set ke true jika sudah pakai HTTPS
        'httponly' => true,        // Keamanan: Cegah XSS
        'samesite' => 'Lax'
    ]);
    session_start();
}

// ── Autoload Classes ──────────────────────────────────────────
// Ini otomatis memanggil file di folder 'classes' tanpa perlu require manual satu per satu
spl_autoload_register(function ($className) {
    $file = ROOT_PATH . '/classes/' . $className . '.php';
    if (file_exists($file)) {
        require_once $file;
    }
});