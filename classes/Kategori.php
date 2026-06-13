<?php
/**
 * SiStok Pro - Kelas Kategori Barang
 */

class Kategori
{
    private Database $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    public function getAll(): array
    {
        return $this->db->fetchAll(
            "SELECT k.*, COUNT(b.id) AS jumlah_barang
             FROM kategori k
             LEFT JOIN barang b ON k.id = b.kategori_id
             GROUP BY k.id
             ORDER BY k.nama ASC"
        );
    }

    public function getAllSimple(): array
    {
        return $this->db->fetchAll("SELECT id, nama FROM kategori ORDER BY nama ASC");
    }

    public function getById(int $id): ?array
    {
        return $this->db->fetchOne("SELECT * FROM kategori WHERE id = ?", [$id]);
    }

    public function getTotalKategori(): int
    {
        $r = $this->db->fetchOne("SELECT COUNT(*) AS total FROM kategori");
        return (int)($r['total'] ?? 0);
    }

    public function create(array $data): array
    {
        if (empty($data['nama'])) {
            return ['success' => false, 'message' => 'Nama kategori wajib diisi.'];
        }
        $this->db->execute(
            "INSERT INTO kategori (nama, deskripsi) VALUES (?, ?)",
            [$data['nama'], $data['deskripsi'] ?? null]
        );
        return ['success' => true, 'message' => 'Kategori berhasil ditambahkan!'];
    }

    public function update(int $id, array $data): array
    {
        if (empty($data['nama'])) {
            return ['success' => false, 'message' => 'Nama kategori wajib diisi.'];
        }
        $this->db->execute(
            "UPDATE kategori SET nama = ?, deskripsi = ? WHERE id = ?",
            [$data['nama'], $data['deskripsi'] ?? null, $id]
        );
        return ['success' => true, 'message' => 'Kategori berhasil diperbarui!'];
    }

    public function delete(int $id): array
    {
        $used = $this->db->fetchOne("SELECT COUNT(*) AS total FROM barang WHERE kategori_id = ?", [$id]);
        if ((int)($used['total'] ?? 0) > 0) {
            return ['success' => false, 'message' => 'Kategori tidak dapat dihapus karena masih digunakan barang.'];
        }
        $this->db->execute("DELETE FROM kategori WHERE id = ?", [$id]);
        return ['success' => true, 'message' => 'Kategori berhasil dihapus.'];
    }
}
