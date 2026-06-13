<?php
/**
 * SiStok Pro - Tambah Barang Baru
 */

require_once __DIR__ . '/../config.php';
Auth::check();
Auth::requireRole([Auth::ROLE_SUPER_ADMIN, Auth::ROLE_STAFF_GUDANG]);

$kategoriModel = new Kategori();
$kategoriList  = $kategoriModel->getAllSimple();
$barangModel   = new Barang();
$currentUser   = Auth::user();

$errors = [];
$input  = [];

// ── Proses Form POST ──────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verifikasi CSRF token
    if (!Auth::verifyCsrf($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Token keamanan tidak valid. Silakan muat ulang halaman.';
    } else {
        $input = [
            'sku'           => trim($_POST['sku'] ?? ''),
            'nama'          => trim($_POST['nama'] ?? ''),
            'kategori_id'   => (int)($_POST['kategori_id'] ?? 0),
            'harga'         => (float)str_replace(['.', ','], ['', '.'], $_POST['harga'] ?? '0'),
            'stok'          => (int)($_POST['stok'] ?? 0),
            'stok_minimum'  => (int)($_POST['stok_minimum'] ?? STOK_MINIMUM),
            'lokasi_rak'    => trim($_POST['lokasi_rak'] ?? ''),
            'deskripsi'     => trim($_POST['deskripsi'] ?? ''),
            'satuan'        => trim($_POST['satuan'] ?? 'pcs'),
            'created_by'    => $currentUser['id'],
        ];

        $result = $barangModel->create($input);

        if ($result['success']) {
            $_SESSION['flash_success'] = $result['message'] . ' SKU: ' . ($result['sku'] ?? '');
            header('Location: ' . BASE_URL . '/barang/index.php');
            exit;
        } else {
            $errors[] = $result['message'];
        }
    }
}

$pageTitle   = 'Tambah Barang';
$breadcrumbs = [
    ['label' => 'Data Barang', 'url' => BASE_URL . '/barang/index.php'],
    ['label' => 'Tambah Barang']
];

include ROOT_PATH . '/includes/header.php';
?>

<div class="d-flex">
    <?php include ROOT_PATH . '/includes/sidebar.php'; ?>

    <div class="main-content flex-fill">
        <?php include ROOT_PATH . '/includes/navbar.php'; ?>

        <main class="page-content">
            <div class="page-header">
                <div>
                    <h4><i class="fas fa-plus-circle text-primary me-2"></i>Tambah Barang Baru</h4>
                    <p class="text-muted-sm mb-0">Isi formulir di bawah untuk menambahkan barang ke inventori</p>
                </div>
                <a href="<?= BASE_URL ?>/barang/index.php" class="btn btn-outline-secondary">
                    <i class="fas fa-arrow-left me-1"></i> Kembali
                </a>
            </div>

            <?php if (!empty($errors)): ?>
            <div class="alert alert-danger mb-4">
                <i class="fas fa-circle-xmark me-2"></i>
                <?php foreach ($errors as $e): ?>
                    <div><?= htmlspecialchars($e) ?></div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>

            <form method="POST" action="" id="formTambahBarang">
                <input type="hidden" name="csrf_token" value="<?= Auth::generateCsrfToken() ?>">

                <div class="row g-4">
                    <!-- ── Kolom Kiri: Info Utama ─────────────────── -->
                    <div class="col-lg-8">
                        <div class="card">
                            <div class="card-header">
                                <h6 class="card-title">
                                    <i class="fas fa-info-circle text-primary me-2"></i>
                                    Informasi Dasar Barang
                                </h6>
                            </div>
                            <div class="card-body">
                                <div class="row g-3">

                                    <!-- SKU -->
                                    <div class="col-md-5">
                                        <label class="form-label">
                                            SKU
                                            <span class="badge bg-info-subtle text-info ms-1" style="font-size:.65rem;">
                                                Auto-generate jika kosong
                                            </span>
                                        </label>
                                        <div class="input-group">
                                            <span class="input-group-text">
                                                <i class="fas fa-barcode"></i>
                                            </span>
                                            <input type="text" name="sku" class="form-control text-uppercase"
                                                   placeholder="Kosongkan untuk auto-generate"
                                                   value="<?= htmlspecialchars($input['sku'] ?? '') ?>"
                                                   maxlength="50">
                                        </div>
                                    </div>

                                    <!-- Satuan -->
                                    <div class="col-md-3">
                                        <label class="form-label">Satuan <span class="text-danger">*</span></label>
                                        <select name="satuan" class="form-select" required>
                                            <?php
                                            $satuanOptions = ['pcs','unit','kg','gram','liter','ml','box','karton','lusin','meter','cm','roll','lembar','buah','set','pasang'];
                                            $selectedSatuan = $input['satuan'] ?? 'pcs';
                                            foreach ($satuanOptions as $s):
                                            ?>
                                            <option value="<?= $s ?>" <?= $selectedSatuan === $s ? 'selected' : '' ?>>
                                                <?= $s ?>
                                            </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>

                                    <!-- Kategori -->
                                    <div class="col-md-4">
                                        <label class="form-label">Kategori</label>
                                        <select name="kategori_id" class="form-select">
                                            <option value="">— Pilih Kategori —</option>
                                            <?php foreach ($kategoriList as $kat): ?>
                                            <option value="<?= $kat['id'] ?>"
                                                <?= ($input['kategori_id'] ?? 0) == $kat['id'] ? 'selected' : '' ?>>
                                                <?= htmlspecialchars($kat['nama']) ?>
                                            </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>

                                    <!-- Nama Barang -->
                                    <div class="col-12">
                                        <label class="form-label">Nama Barang <span class="text-danger">*</span></label>
                                        <input type="text" name="nama" class="form-control"
                                               placeholder="Masukkan nama barang secara lengkap"
                                               value="<?= htmlspecialchars($input['nama'] ?? '') ?>"
                                               required maxlength="200">
                                    </div>

                                    <!-- Deskripsi -->
                                    <div class="col-12">
                                        <label class="form-label">Deskripsi</label>
                                        <textarea name="deskripsi" class="form-control" rows="3"
                                                  placeholder="Keterangan tambahan tentang barang (opsional)"><?= htmlspecialchars($input['deskripsi'] ?? '') ?></textarea>
                                    </div>

                                </div>
                            </div>
                        </div>

                        <!-- Lokasi Rak -->
                        <div class="card mt-4">
                            <div class="card-header">
                                <h6 class="card-title">
                                    <i class="fas fa-location-dot text-warning me-2"></i>
                                    Lokasi Penyimpanan
                                </h6>
                            </div>
                            <div class="card-body">
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label class="form-label">Lokasi / Kode Rak</label>
                                        <div class="input-group">
                                            <span class="input-group-text"><i class="fas fa-warehouse"></i></span>
                                            <input type="text" name="lokasi_rak" class="form-control"
                                                   placeholder="Contoh: A-01, Rak-B2, Lantai-1"
                                                   value="<?= htmlspecialchars($input['lokasi_rak'] ?? '') ?>"
                                                   maxlength="100">
                                        </div>
                                        <div class="form-text">Kode atau nama lokasi penyimpanan di gudang.</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- ── Kolom Kanan: Harga & Stok ─────────────── -->
                    <div class="col-lg-4">
                        <div class="card">
                            <div class="card-header">
                                <h6 class="card-title">
                                    <i class="fas fa-coins text-success me-2"></i>
                                    Harga & Stok
                                </h6>
                            </div>
                            <div class="card-body">
                                <div class="mb-3">
                                    <label class="form-label">Harga Satuan (Rp)</label>
                                    <div class="input-group">
                                        <span class="input-group-text">Rp</span>
                                        <input type="number" name="harga" class="form-control"
                                               placeholder="0"
                                               value="<?= htmlspecialchars($input['harga'] ?? '0') ?>"
                                               min="0" step="1">
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Stok Awal</label>
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="fas fa-cubes"></i></span>
                                        <input type="number" name="stok" class="form-control"
                                               placeholder="0"
                                               value="<?= htmlspecialchars($input['stok'] ?? '0') ?>"
                                               min="0" required>
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">
                                        Stok Minimum
                                        <i class="fas fa-circle-info text-muted ms-1"
                                           data-bs-toggle="tooltip"
                                           title="Stok di bawah nilai ini akan menampilkan peringatan kritis"></i>
                                    </label>
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="fas fa-triangle-exclamation text-warning"></i></span>
                                        <input type="number" name="stok_minimum" class="form-control"
                                               value="<?= htmlspecialchars($input['stok_minimum'] ?? STOK_MINIMUM) ?>"
                                               min="0" required>
                                    </div>
                                    <div class="form-text">Alert muncul jika stok ≤ nilai ini.</div>
                                </div>
                            </div>
                        </div>

                        <!-- Info Panel -->
                        <div class="alert alert-info mt-3" style="font-size:.78rem;">
                            <i class="fas fa-lightbulb me-2"></i>
                            <strong>Tips:</strong> Kosongkan kolom SKU agar sistem membuat SKU otomatis berdasarkan kategori.
                        </div>
                    </div>

                </div><!-- /.row -->

                <!-- ── Submit Buttons ──────────────────────────────── -->
                <div class="d-flex gap-2 justify-content-end mt-4 pt-3 border-top">
                    <a href="<?= BASE_URL ?>/barang/index.php" class="btn btn-outline-secondary">
                        <i class="fas fa-times me-1"></i> Batal
                    </a>
                    <button type="submit" class="btn btn-primary px-4">
                        <i class="fas fa-save me-1"></i> Simpan Barang
                    </button>
                </div>

            </form>

        </main>
    </div>
</div>

<?php
$extraScripts = '
<script>
// Inisialisasi Bootstrap Tooltips
document.addEventListener("DOMContentLoaded", function() {
    document.querySelectorAll("[data-bs-toggle=\'tooltip\']").forEach(el => {
        new bootstrap.Tooltip(el);
    });
});
</script>';
?>

<?php include ROOT_PATH . '/includes/footer.php'; ?>
