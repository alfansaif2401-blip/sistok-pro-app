<?php
/**
 * SiStok Pro - Kelas Autentikasi & Otorisasi
 * ============================================
 * Menangani seluruh proses login, logout, session management,
 * dan role-based access control (RBAC).
 */

class Auth
{
    private Database $db;

    // Definisi Role yang tersedia di sistem
    const ROLE_SUPER_ADMIN  = 'super_admin';
    const ROLE_STAFF_GUDANG = 'staff_gudang';
    const ROLE_MANAGER      = 'manager';

    // Label tampilan untuk setiap role
    const ROLE_LABELS = [
        'super_admin'  => 'Super Admin',
        'staff_gudang' => 'Staff Gudang',
        'manager'      => 'Manager',
    ];

    // Badge warna Bootstrap untuk setiap role
    const ROLE_BADGES = [
        'super_admin'  => 'danger',
        'staff_gudang' => 'primary',
        'manager'      => 'success',
    ];

    /**
     * Normalisasi role agar konsisten meskipun data di DB punya variasi (spasi/huruf besar-kecil).
     */
    private static function normalizeRole(string $role): string
    {
        $role = trim($role);
        $role = strtolower($role);

        // Normalisasi alias umum (jika DB menyimpan variasi)
        $aliases = [
            'superadmin'      => self::ROLE_SUPER_ADMIN,
            'super_admin'    => self::ROLE_SUPER_ADMIN,
            'staff gudang'   => self::ROLE_STAFF_GUDANG,
            'staff_gudang'   => self::ROLE_STAFF_GUDANG,
            'staffgudang'    => self::ROLE_STAFF_GUDANG,
            'manager'        => self::ROLE_MANAGER,
        ];

        return $aliases[$role] ?? $role;
    }


    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    /**
     * Proses login: verifikasi username & password.
     * Menggunakan password_verify() untuk keamanan bcrypt.
     *
     * @return array ['success' => bool, 'message' => string]
     */
    public function login(string $username, string $password): array
    {
        // Sanitasi input dasar
        $username = trim($username);

        if (empty($username) || empty($password)) {
            return ['success' => false, 'message' => 'Username dan password wajib diisi.'];
        }

        // Cek rate limiting sederhana (max 5 percobaan per 15 menit)
        if (isset($_SESSION['login_attempts']) && $_SESSION['login_attempts'] >= 5) {
            $lockUntil = $_SESSION['login_lock_until'] ?? 0;
            if (time() < $lockUntil) {
                $remaining = ceil(($lockUntil - time()) / 60);
                return ['success' => false, 'message' => "Terlalu banyak percobaan login. Coba lagi dalam {$remaining} menit."];
            } else {
                // Reset setelah lock berakhir
                unset($_SESSION['login_attempts'], $_SESSION['login_lock_until']);
            }
        }

        // Ambil user dari database berdasarkan username
        $user = $this->db->fetchOne(
            "SELECT * FROM users WHERE username = ? AND is_active = 1 LIMIT 1",
            [$username]
        );

        if (!$user || !password_verify($password, $user['password'])) {
            // Catat percobaan gagal
            $_SESSION['login_attempts'] = ($_SESSION['login_attempts'] ?? 0) + 1;
            if ($_SESSION['login_attempts'] >= 5) {
                $_SESSION['login_lock_until'] = time() + (15 * 60); // Lock 15 menit
            }
            return ['success' => false, 'message' => 'Username atau password salah.'];
        }

        // Login berhasil — regenerate session ID untuk keamanan
        session_regenerate_id(true);
        unset($_SESSION['login_attempts'], $_SESSION['login_lock_until']);

        // Simpan data user di session (role dinormalisasi agar konsisten dengan konstanta RBAC)
        $_SESSION['user_id']    = $user['id'];
        $_SESSION['user_nama']  = $user['nama'];
        $_SESSION['user_uname'] = $user['username'];
        $_SESSION['user_role']  = self::normalizeRole($user['role'] ?? '');
        $_SESSION['user_email'] = $user['email'];
        $_SESSION['logged_in']  = true;

        // Catat waktu login terakhir
        $this->db->execute(
            "UPDATE users SET last_login = NOW() WHERE id = ?",
            [$user['id']]
        );

        return ['success' => true, 'message' => 'Login berhasil! Selamat datang, ' . $user['nama'] . '.'];
    }

    /**
     * Logout: hancurkan semua data session dan redirect ke login.
     */
    public static function logout(): void
    {
        session_unset();
        session_destroy();
        // Hapus cookie session
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(), '', time() - 42000,
                $params['path'], $params['domain'],
                $params['secure'], $params['httponly']
            );
        }
        header('Location: ' . BASE_URL . '/login.php?logout=1');
        exit;
    }

    /**
     * Guard: Pastikan user sudah login. Jika tidak, redirect ke halaman login.
     * Panggil di setiap halaman yang memerlukan autentikasi.
     */
    public static function check(): void
    {
        if (empty($_SESSION['logged_in'])) {
            $currentUrl = urlencode($_SERVER['REQUEST_URI'] ?? '');
            header('Location: ' . BASE_URL . '/login.php?redirect=' . $currentUrl);
            exit;
        }
    }

    /**
     * Guard Role: Pastikan user memiliki role yang diizinkan.
     * Jika tidak, tampilkan halaman 403.
     *
     * @param array|string $roles Role yang diizinkan (bisa array atau string)
     */
    public static function requireRole($roles): void
    {
        self::check();

        // Normalisasi role referensi yang diizinkan
        $roles = (array) $roles;
        $roles = array_map(fn($r) => self::normalizeRole((string)$r), $roles);

        // Pastikan session role juga dinormalisasi (jaga-jaga jika login lama/siapapun mengubah session)
        $currentRole = self::normalizeRole((string)($_SESSION['user_role'] ?? ''));

        if (!in_array($currentRole, $roles, true)) {
            http_response_code(403);
            include ROOT_PATH . '/includes/403.php';
            exit;
        }
    }

    /**
     * Cek apakah user yang sedang login memiliki role tertentu.
     */
    public static function hasRole(string $role): bool
    {
        $currentRole = self::normalizeRole((string)($_SESSION['user_role'] ?? ''));
        $targetRole  = self::normalizeRole($role);
        return $currentRole === $targetRole;
    }

    /**
     * Cek apakah user memiliki salah satu dari beberapa role.
     */
    public static function hasAnyRole(array $roles): bool
    {
        $currentRole = self::normalizeRole((string)($_SESSION['user_role'] ?? ''));
        $roles = array_map(fn($r) => self::normalizeRole((string)$r), $roles);
        return in_array($currentRole, $roles, true);
    }

    /**
     * Ambil data user yang sedang login dari session.
     */
    public static function user(): array
    {
        return [
            'id'       => $_SESSION['user_id']    ?? 0,
            'nama'     => $_SESSION['user_nama']   ?? 'Unknown',
            'username' => $_SESSION['user_uname']  ?? '',
            'role'     => $_SESSION['user_role']   ?? '',
            'email'    => $_SESSION['user_email']  ?? '',
        ];
    }

    /**
     * Mendapatkan label yang ramah untuk tampilan role.
     */
    public static function getRoleLabel(string $role): string
    {
        return self::ROLE_LABELS[$role] ?? $role;
    }

    /**
     * Mendapatkan warna badge Bootstrap untuk role.
     */
    public static function getRoleBadge(string $role): string
    {
        return self::ROLE_BADGES[$role] ?? 'secondary';
    }

    /**
     * Generate CSRF token dan simpan di session.
     */
    public static function generateCsrfToken(): string
    {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    /**
     * Verifikasi CSRF token dari form submission.
     */
    public static function verifyCsrf(string $token): bool
    {
        return isset($_SESSION['csrf_token']) &&
               hash_equals($_SESSION['csrf_token'], $token);
    }

    /**
     * Ambil inisial nama untuk avatar placeholder.
     */
    public static function getInitials(string $nama): string
    {
        $words = explode(' ', trim($nama));
        $initials = '';
        foreach (array_slice($words, 0, 2) as $word) {
            $initials .= strtoupper(mb_substr($word, 0, 1));
        }
        return $initials ?: 'U';
    }
}
