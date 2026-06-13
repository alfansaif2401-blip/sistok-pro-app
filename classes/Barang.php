<?php
/**
 * SiStok Pro - Kelas Manajemen Barang
 * =====================================
 * Menangani semua operasi CRUD untuk data barang/inventori,
 * termasuk generasi SKU otomatis dan manajemen stok.
 */

class Barang
{
    private Database $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    /**
     * Ambil semua data barang beserta nama kategorinya (JOIN).
     * Diurutkan berdasarkan tanggal dibuat terbaru.
     */
    public function getAll(): array
    {
        return $this->db->fetchAll(
            "SELECT b.*, k.nama AS kategori_nama
             FROM barang b
             LEFT JOIN kategori k ON b.kategori_id = k.id
             ORDER BY b.created_at DESC"
        );
    }

    /**
     * Ambil satu data barang berdasarkan ID.
     */
    public function getById(int $id): ?array
    {
        return $this->db->fetchOne(
            "SELECT b.*, k.nama AS kategori_nama
             FROM barang b
             LEFT JOIN kategori k ON b.kategori_id = k.id
             WHERE b.id = ?",
            [$id]
        );
    }

    /**
     * Tambah data barang baru.
     * SKU akan di-generate otomatis jika tidak diisi.
     *
     * @return array ['success' => bool, 'message' => string, 'id' => int]
     */
    public function create(array $data): array
    {
        // Validasi field wajib
        if (empty($data['nama'])) {
            return ['success' => false, 'message' => 'Nama barang wajib diisi.'];
        }

        // Generate SKU otomatis jika tidak ada
        if (empty($data['sku'])) {
            $data['sku'] = $this->generateSku($data['kategori_id'] ?? null);
        } else {
            // Cek duplikat SKU
            if ($this->isSKUExist($data['sku'])) {
                return ['success' => false, 'message' => 'SKU sudah digunakan. Gunakan SKU lain.'];
            }
        }

        try {
            $this->db->execute(
                "INSERT INTO barang (sku, nama, kategori_id, harga, stok, stok_minimum, lokasi_rak, deskripsi, satuan, created_by)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
                [
                    $data['sku'],
                    $data['nama'],
                    $data['kategori_id'] ?: null,
                    $data['harga'] ?? 0,
                    $data['stok'] ?? 0,
                    $data['stok_minimum'] ?? STOK_MINIMUM,
                    $data['lokasi_rak'] ?? null,
                    $data['deskripsi'] ?? null,
                    $data['satuan'] ?? 'pcs',
                    $data['created_by'] ?? null,
                ]
            );

            $id = (int)$this->db->lastInsertId();

            // Catat history stok awal jika stok > 0
            if (($data['stok'] ?? 0) > 0) {
                $this->addStockHistory($id, $data['created_by'] ?? null, 'masuk', $data['stok'], 0, $data['stok'], 'Stok awal saat penambahan barang');
            }

            return ['success' => true, 'message' => 'Barang berhasil ditambahkan!', 'id' => $id, 'sku' => $data['sku']];
        } catch (PDOException $e) {
            return ['success' => false, 'message' => 'Gagal menambahkan barang: ' . $e->getMessage()];
        }
    }

    /**
     * Update data barang yang sudah ada.
     */
    public function update(int $id, array $data): array
    {
        $existing = $this->getById($id);
        if (!$existing) {
            return ['success' => false, 'message' => 'Barang tidak ditemukan.'];
        }

        if (empty($data['nama'])) {
            return ['success' => false, 'message' => 'Nama barang wajib diisi.'];
        }

        // Cek duplikat SKU (kecuali SKU milik barang ini sendiri)
        if (!empty($data['sku']) && $data['sku'] !== $existing['sku']) {
            if ($this->isSKUExist($data['sku'], $id)) {
                return ['success' => false, 'message' => 'SKU sudah digunakan barang lain.'];
            }
        }

        try {
            $stokLama = (int)$existing['stok'];
            $stokBaru = (int)($data['stok'] ?? $stokLama);

            $this->db->execute(
                "UPDATE barang SET
                    sku = ?, nama = ?, kategori_id = ?, harga = ?, stok = ?,
                    stok_minimum = ?, lokasi_rak = ?, deskripsi = ?, satuan = ?, updated_by = ?, updated_at = NOW()
                 WHERE id = ?",
                [
                    $data['sku'] ?? $existing['sku'],
                    $data['nama'],
                    $data['kategori_id'] ?: null,
                    $data['harga'] ?? 0,
                    $stokBaru,
                    $data['stok_minimum'] ?? STOK_MINIMUM,
                    $data['lokasi_rak'] ?? null,
                    $data['deskripsi'] ?? null,
                    $data['satuan'] ?? 'pcs',
                    $data['updated_by'] ?? null,
                    $id,
                ]
            );

            // Catat perubahan stok di history jika ada perubahan
            if ($stokLama !== $stokBaru) {
                $selisih = abs($stokBaru - $stokLama);
                $jenis   = $stokBaru > $stokLama ? 'masuk' : 'keluar';
                $this->addStockHistory($id, $data['updated_by'] ?? null, 'adjustment', $selisih, $stokLama, $stokBaru, 'Penyesuaian stok melalui edit barang');
            }

            return ['success' => true, 'message' => 'Data barang berhasil diperbarui!'];
        } catch (PDOException $e) {
            return ['success' => false, 'message' => 'Gagal memperbarui barang: ' . $e->getMessage()];
        }
    }

    /**
     * Hapus barang berdasarkan ID.
     * History stok akan terhapus otomatis (CASCADE).
     */
    public function delete(int $id): array
    {
        if (!$this->getById($id)) {
            return ['success' => false, 'message' => 'Barang tidak ditemukan.'];
        }
        try {
            $this->db->execute("DELETE FROM barang WHERE id = ?", [$id]);
            return ['success' => true, 'message' => 'Barang berhasil dihapus.'];
        } catch (PDOException $e) {
            return ['success' => false, 'message' => 'Gagal menghapus barang.'];
        }
    }

    /**
     * Update stok barang (masuk/keluar) dengan mencatat history.
     */
    public function updateStock(int $id, string $jenis, int $jumlah, string $keterangan = '', int $userId = 0): array
    {
        $barang = $this->getById($id);
        if (!$barang) {
            return ['success' => false, 'message' => 'Barang tidak ditemukan.'];
        }

        $stokLama = (int)$barang['stok'];
        $stokBaru = $jenis === 'masuk' ? $stokLama + $jumlah : $stokLama - $jumlah;

        if ($stokBaru < 0) {
            return ['success' => false, 'message' => 'Stok tidak mencukupi. Stok saat ini: ' . $stokLama];
        }

        $this->db->execute(
            "UPDATE barang SET stok = ?, updated_at = NOW() WHERE id = ?",
            [$stokBaru, $id]
        );

        $this->addStockHistory($id, $userId, $jenis, $jumlah, $stokLama, $stokBaru, $keterangan);

        return ['success' => true, 'message' => "Stok berhasil di-update. Stok baru: {$stokBaru}"];
    }

    /**
     * Catat riwayat perubahan stok ke tabel stock_history.
     */
    private function addStockHistory(int $barangId, ?int $userId, string $jenis, int $jumlah, int $stokSebelum, int $stokSesudah, string $keterangan = ''): void
    {
        $this->db->execute(
            "INSERT INTO stock_history (barang_id, user_id, jenis, jumlah, stok_sebelum, stok_sesudah, keterangan)
             VALUES (?, ?, ?, ?, ?, ?, ?)",
            [$barangId, $userId ?: null, $jenis, $jumlah, $stokSebelum, $stokSesudah, $keterangan]
        );
    }

    /**
     * Generate SKU otomatis dengan format: BRG-[KAT]-[TAHUN][BULAN][SEQUENCE]
     * Contoh: BRG-ELK-2401-0042
     */
    private function generateSku(?int $kategoriId = null): string
    {
        // Ambil kode kategori (3 huruf pertama)
        $katCode = 'GEN';
        if ($kategoriId) {
            $kat = $this->db->fetchOne("SELECT nama FROM kategori WHERE id = ?", [$kategoriId]);
            if ($kat) {
                $katCode = strtoupper(substr(preg_replace('/[^A-Za-z]/', '', $kat['nama']), 0, 3));
            }
        }

        $prefix = 'BRG-' . $katCode . '-' . date('ym');

        // Ambil sequence terakhir untuk prefix ini
        $last = $this->db->fetchOne(
            "SELECT sku FROM barang WHERE sku LIKE ? ORDER BY id DESC LIMIT 1",
            [$prefix . '%']
        );

        $sequence = 1;
        if ($last) {
            $parts    = explode('-', $last['sku']);
            $lastSeq  = (int)end($parts);
            $sequence = $lastSeq + 1;
        }

        return $prefix . '-' . str_pad($sequence, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Cek apakah SKU sudah ada (untuk validasi duplikat).
     */
    private function isSKUExist(string $sku, int $excludeId = 0): bool
    {
        $result = $this->db->fetchOne(
            "SELECT id FROM barang WHERE sku = ? AND id != ?",
            [$sku, $excludeId]
        );
        return !empty($result);
    }

    // ── Statistik untuk Dashboard ───────────────────────────────

    /** Total jumlah barang */
    public function getTotalBarang(): int
    {
        $r = $this->db->fetchOne("SELECT COUNT(*) AS total FROM barang");
        return (int)($r['total'] ?? 0);
    }

    /** Jumlah barang dengan stok di bawah minimum */
    public function getStokRendahCount(): int
    {
        $r = $this->db->fetchOne("SELECT COUNT(*) AS total FROM barang WHERE stok <= stok_minimum");
        return (int)($r['total'] ?? 0);
    }

    /** Total nilai stok (harga x stok) */
    public function getTotalNilaiStok(): float
    {
        $r = $this->db->fetchOne("SELECT SUM(harga * stok) AS total FROM barang");
        return (float)($r['total'] ?? 0);
    }

    /** Barang-barang dengan stok rendah */
    public function getBarangStokRendah(int $limit = 10): array
    {
        return $this->db->fetchAll(
            "SELECT b.*, k.nama AS kategori_nama
             FROM barang b
             LEFT JOIN kategori k ON b.kategori_id = k.id
             WHERE b.stok <= b.stok_minimum
             ORDER BY b.stok ASC
             LIMIT ?",
            [$limit]
        );
    }

    /** Data stok per kategori untuk chart */
    public function getStokPerKategori(): array
    {
        return $this->db->fetchAll(
            "SELECT k.nama AS kategori, SUM(b.stok) AS total_stok, COUNT(b.id) AS jumlah_barang
             FROM barang b
             LEFT JOIN kategori k ON b.kategori_id = k.id
             GROUP BY k.id, k.nama
             ORDER BY total_stok DESC"
        );
    }

    /** Riwayat stok terbaru */
    public function getRecentHistory(int $limit = 15): array
    {
        return $this->db->fetchAll(
            "SELECT sh.*, b.nama AS barang_nama, b.sku, u.nama AS user_nama
             FROM stock_history sh
             LEFT JOIN barang b ON sh.barang_id = b.id
             LEFT JOIN users u ON sh.user_id = u.id
             ORDER BY sh.created_at DESC
             LIMIT ?",
            [$limit]
        );
    }
}
