<?php
/**
 * SiStok Pro - Kelas Database (Singleton Pattern)
 * =================================================
 * Menggunakan Singleton Pattern untuk memastikan hanya ada
 * satu koneksi database aktif selama runtime aplikasi.
 * Menggunakan PDO dengan prepared statements untuk keamanan.
 */

class Database
{
    /** @var Database|null Instance tunggal kelas ini */
    private static ?Database $instance = null;

    /** @var PDO Objek koneksi PDO */
    private PDO $pdo;

    /**
     * Constructor private — mencegah instansiasi langsung dari luar kelas.
     * Membuat koneksi PDO dengan error mode EXCEPTION.
     */
    private function __construct()
    {
        $dsn = sprintf(
            'mysql:host=%s;dbname=%s;charset=%s',
            DB_HOST,
            DB_NAME,
            DB_CHARSET
        );

        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci"
        ];

        try {
            $this->pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            // Tampilkan pesan error yang ramah pengguna, bukan detail teknis
            die('<div style="font-family:sans-serif;padding:40px;text-align:center;">
                <h2 style="color:#dc3545;">⚠️ Koneksi Database Gagal</h2>
                <p>Pastikan MySQL berjalan dan konfigurasi di <code>config.php</code> sudah benar.</p>
                <p style="color:#666;font-size:12px;">' . htmlspecialchars($e->getMessage()) . '</p>
            </div>');
        }
    }

    /**
     * Mendapatkan instance tunggal Database (Singleton).
     * Membuat instance baru jika belum ada.
     */
    public static function getInstance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Mengembalikan objek PDO untuk digunakan dalam query.
     */
    public function getConnection(): PDO
    {
        return $this->pdo;
    }

    /**
     * Helper: Jalankan query dengan prepared statement, kembalikan semua baris.
     */
    public function fetchAll(string $sql, array $params = []): array
    {
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Helper: Jalankan query, kembalikan satu baris saja.
     */
    public function fetchOne(string $sql, array $params = []): ?array
    {
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $result = $stmt->fetch();
        return $result ?: null;
    }

    /**
     * Helper: Jalankan INSERT/UPDATE/DELETE, kembalikan jumlah baris terpengaruh.
     */
    public function execute(string $sql, array $params = []): int
    {
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->rowCount();
    }

    /**
     * Kembalikan ID terakhir yang di-INSERT.
     */
    public function lastInsertId(): string
    {
        return $this->pdo->lastInsertId();
    }

    /** Cegah cloning instance */
    private function __clone() {}

    /** Cegah unserialize instance */
    public function __wakeup() {}
}
