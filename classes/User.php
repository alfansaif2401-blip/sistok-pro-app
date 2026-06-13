<?php
/**
 * SiStok Pro - Kelas Manajemen User
 * ===================================
 * Menangani operasi CRUD untuk data pengguna sistem.
 * Hanya bisa diakses oleh Super Admin.
 */

class User
{
    private Database $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    /** Ambil semua user, diurutkan berdasarkan nama */
    public function getAll(): array
    {
        return $this->db->fetchAll(
            "SELECT id, nama, username, email, role, is_active, last_login, created_at
             FROM users ORDER BY nama ASC"
        );
    }

    /** Ambil user berdasarkan ID */
    public function getById(int $id): ?array
    {
        return $this->db->fetchOne(
            "SELECT id, nama, username, email, role, is_active, created_at FROM users WHERE id = ?",
            [$id]
        );
    }

    /** Total user aktif */
    public function getTotalUsers(): int
    {
        $r = $this->db->fetchOne("SELECT COUNT(*) AS total FROM users WHERE is_active = 1");
        return (int)($r['total'] ?? 0);
    }

    /**
     * Tambah user baru.
     */
    public function create(array $data): array
    {
        if (empty($data['nama']) || empty($data['username']) || empty($data['password'])) {
            return ['success' => false, 'message' => 'Nama, username, dan password wajib diisi.'];
        }

        // Cek username unik
        $exists = $this->db->fetchOne("SELECT id FROM users WHERE username = ?", [$data['username']]);
        if ($exists) {
            return ['success' => false, 'message' => 'Username sudah digunakan.'];
        }

        if (strlen($data['password']) < 6) {
            return ['success' => false, 'message' => 'Password minimal 6 karakter.'];
        }

        try {
            $this->db->execute(
                "INSERT INTO users (nama, username, password, email, role, is_active)
                 VALUES (?, ?, ?, ?, ?, 1)",
                [
                    $data['nama'],
                    $data['username'],
                    password_hash($data['password'], PASSWORD_DEFAULT),
                    $data['email'] ?? null,
                    $data['role'] ?? Auth::ROLE_STAFF_GUDANG,
                ]
            );
            return ['success' => true, 'message' => 'User berhasil ditambahkan!'];
        } catch (PDOException $e) {
            return ['success' => false, 'message' => 'Gagal menambahkan user.'];
        }
    }

    /**
     * Update data user. Password hanya diupdate jika diisi.
     */
    public function update(int $id, array $data): array
    {
        $existing = $this->getById($id);
        if (!$existing) {
            return ['success' => false, 'message' => 'User tidak ditemukan.'];
        }

        if (empty($data['nama'])) {
            return ['success' => false, 'message' => 'Nama wajib diisi.'];
        }

        // Cek username unik (kecuali milik user ini)
        if (!empty($data['username']) && $data['username'] !== $existing['username']) {
            $exists = $this->db->fetchOne(
                "SELECT id FROM users WHERE username = ? AND id != ?",
                [$data['username'], $id]
            );
            if ($exists) {
                return ['success' => false, 'message' => 'Username sudah digunakan user lain.'];
            }
        }

        try {
            if (!empty($data['password'])) {
                if (strlen($data['password']) < 6) {
                    return ['success' => false, 'message' => 'Password minimal 6 karakter.'];
                }
                $this->db->execute(
                    "UPDATE users SET nama=?, username=?, email=?, role=?, is_active=?, password=? WHERE id=?",
                    [
                        $data['nama'], $data['username'] ?? $existing['username'],
                        $data['email'] ?? null, $data['role'] ?? $existing['role'],
                        $data['is_active'] ?? 1,
                        password_hash($data['password'], PASSWORD_DEFAULT),
                        $id
                    ]
                );
            } else {
                $this->db->execute(
                    "UPDATE users SET nama=?, username=?, email=?, role=?, is_active=? WHERE id=?",
                    [
                        $data['nama'], $data['username'] ?? $existing['username'],
                        $data['email'] ?? null, $data['role'] ?? $existing['role'],
                        $data['is_active'] ?? 1, $id
                    ]
                );
            }
            return ['success' => true, 'message' => 'Data user berhasil diperbarui!'];
        } catch (PDOException $e) {
            return ['success' => false, 'message' => 'Gagal memperbarui user.'];
        }
    }

    /**
     * Hapus user (tidak bisa hapus diri sendiri / super admin terakhir).
     */
    public function delete(int $id, int $currentUserId): array
    {
        if ($id === $currentUserId) {
            return ['success' => false, 'message' => 'Anda tidak dapat menghapus akun Anda sendiri.'];
        }

        $user = $this->getById($id);
        if (!$user) {
            return ['success' => false, 'message' => 'User tidak ditemukan.'];
        }

        // Jangan hapus super admin terakhir
        if ($user['role'] === Auth::ROLE_SUPER_ADMIN) {
            $adminCount = $this->db->fetchOne(
                "SELECT COUNT(*) AS total FROM users WHERE role = 'super_admin' AND is_active = 1"
            );
            if ((int)($adminCount['total'] ?? 0) <= 1) {
                return ['success' => false, 'message' => 'Tidak dapat menghapus Super Admin terakhir.'];
            }
        }

        try {
            $this->db->execute("DELETE FROM users WHERE id = ?", [$id]);
            return ['success' => true, 'message' => 'User berhasil dihapus.'];
        } catch (PDOException $e) {
            return ['success' => false, 'message' => 'Gagal menghapus user.'];
        }
    }
}
