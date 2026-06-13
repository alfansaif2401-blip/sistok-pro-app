<?php
/**
 * SiStok Pro - Edit Barang
 */

require_once __DIR__ . '/../config.php';
Auth::check();
Auth::requireRole([Auth::ROLE_SUPER_ADMIN, Auth::ROLE_STAFF_GUDANG]);

$barangModel   = new Barang();
$kategoriModel = new Kategori();
$currentUser   = Auth::user();

$id = (int)($_GET['id'] ?? 0);
if (!$id) {
    header('Location: ' . BASE_URL . '/barang/index.php');
    exit;
}

$barang = $barangModel->getById($id);
if (!$barang) {
    $_SESSION['flash_error'] = 'Barang tidak ditemukan.';
    header('Location: ' . BASE_URL . '/barang/index.php');
    exit;
}

$kategoriList = $kategoriModel->getAllSimple();
$errors = [];

// ── Proses POST ───────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!Auth::verifyCsrf($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Token keamanan tidak valid.';
    } else {
        $input = [
            'sku'          => trim($_POST['sku'] ?? ''),
            'nama'         => trim($_POST['nama'] ?? ''),
            'kategori_id'  => (int)($_POST['kategori_id'] ?? 0),
            'harga'        => (float)str_replace(['.', ','], ['', '.'], $_POST['harga'] ?? '0'),
            'stok'         => (int)($_POST['stok'] ?? 0),
            'stok_minimum' => (int)($_POST['stok_minimum'] ?? STOK_MINIMUM),
            'lokasi_rak'   => trim($_POST['lokasi_rak'] ?? ''),
            'deskripsi'    => trim($_POST['deskripsi'] ?? ''),
            'satuan'       => trim($_POST['satuan'] ?? 'pcs'),
            'updated_by'   => $currentUser['id'],
        ];

        $result = $barangModel->update($id, $input);

        if ($result['success']) {
            $_SESSION['flash_success'] = $result['message'];
            header('Location: ' . BASE_URL . '/barang/index.php');
            exit;
        } else {
            $errors[] = $result['message'];
            $barang = array_merge($barang, $input);
        }
    }
}

$pageTitle   = 'Edit Barang';
$breadcrumbs = [
    ['label' => 'Data Barang', 'url' => BASE_URL . '/barang/index.php'],
    ['label' => 'Edit: ' . $barang['nama']]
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
                    <h4><i class="fas fa-pen-to-square text-primary me-2"></i>Edit Barang</h4>
                    <p class="text-muted-sm mb-0">
                        Mengedit: <strong><?= htmlspecialchars($barang['nama']) ?></strong>
                        <span class="sku-badge ms-2"><?= htmlspecialchars($barang['sku']) ?></span>
                    </p>
                </div>
                <a href="<?= BASE_URL ?>/barang/index.php" class="btn btn-outline-secondary">
                    <i class="fas fa-arrow-left me-1"></i> Kembali
                </a>
            </div>

            <?php if (!empty($errors)): ?>
            <div class="alert alert-danger mb-4">
                <i class="fas fa-circle-xmark me-2"></i>
                <?php foreach ($errors as $e) echo htmlspecialchars($e) . '<br>'; ?>
            </div>
            <?php endif; ?>

            <form method="POST" action="">
                <input type="hidden" name="csrf_token" value="<?= Auth::generateCsrfToken() ?>">

                <div class="row g-4">
                    <div class="col-lg-8">
                        <div class="card">
                            <div class="card-header">
                                <h6 class="card-title"><i class="fas fa-info-circle text-primary me-2"></i>Informasi Dasar</h6>
                            </div>
                            <div class="card-body">
                                <div class="row g-3">
                                    <div class="col-md-5">
                                        <label class="form-label">SKU</label>
                                        <div class="input-group">
                                            <span class="input-group-text"><i class="fas fa-barcode"></i></span>
                                            <input type="text" name="sku" class="form-control text-uppercase"
                                                   value="<?= htmlspecialchars($barang['sku']) ?>"
                                                   maxlength="50">
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label">Satuan <span class="text-danger">*</span></label>
                                        <select name="satuan" class="form-select" required>
                                            <?php
                                            $satuanOptions = ['pcs','unit','kg','gram','liter','ml','box','karton','lusin','meter','cm','roll','lembar','buah','set','pasang'];
                                            foreach ($satuanOptions as $s):
                                            ?>
                                            <option value="<?= $s ?>" <?= $barang['satuan'] === $s ? 'selected' : '' ?>><?= $s ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label">Kategori</label>
                                        <select name="kategori_id" class="form-select">
                                            <option value="">— Pilih Kategori —</option>
                                            <?php foreach ($kategoriList as $kat): ?>
                                            <option value="<?= $kat['id'] ?>"
                                                <?= $barang['kategori_id'] == $kat['id'] ? 'selected' : '' ?>>
                                                <?= htmlspecialchars($kat['nama']) ?>
                                            </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label">Nama Barang <span class="text-danger">*</span></label>
                                        <input type="text" name="nama" class="form-control"
                                               value="<?= htmlspecialchars($barang['nama']) ?>"
                                               required maxlength="200">
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label">Deskripsi</label>
                                        <textarea name="deskripsi" class="form-control" rows="3"><?= htmlspecialchars($barang['deskripsi'] ?? '') ?></textarea>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="card mt-4">
                            <div class="card-header">
                                <h6 class="card-title"><i class="fas fa-location-dot text-warning me-2"></i>Lokasi Penyimpanan</h6>
                            </div>
                            <div class="card-body">
                                <div class="col-md-6">
                                    <label class="form-label">Lokasi / Kode Rak</label>
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="fas fa-warehouse"></i></span>
                                        <input type="text" name="lokasi_rak" class="form-control"
                                               placeholder="Contoh: A-01, Rak-B2"
                                               value="<?= htmlspecialchars($barang['lokasi_rak'] ?? '') ?>"
                                               maxlength="100">
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-4">
                        <div class="card">
                            <div class="card-header">
                                <h6 class="card-title"><i class="fas fa-coins text-success me-2"></i>Harga & Stok</h6>
                            </div>
                            <div class="card-body">
                                <div class="mb-3">
                                    <label class="form-label">Harga Satuan (Rp)</label>
                                    <div class="input-group">
                                        <span class="input-group-text">Rp</span>
                                        <input type="number" name="harga" class="form-control"
                                               value="<?= htmlspecialchars($barang['harga']) ?>"
                                               min="0" step="1">
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Stok Saat Ini</label>
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="fas fa-cubes"></i></span>
                                        <input type="number" name="stok" class="form-control"
                                               value="<?= htmlspecialchars($barang['stok']) ?>"
                                               min="0" required>
                                    </div>
                                    <div class="form-text">Perubahan stok akan dicatat sebagai adjustment.</div>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Stok Minimum</label>
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="fas fa-triangle-exclamation text-warning"></i></span>
                                        <input type="number" name="stok_minimum" class="form-control"
                                               value="<?= htmlspecialchars($barang['stok_minimum']) ?>"
                                               min="0" required>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Info terakhir diupdate -->
                        <div class="card mt-3" style="font-size:.78rem;">
                            <div class="card-body py-3">
                                <div class="text-muted mb-1"><i class="fas fa-clock me-1"></i> Dibuat:
                                    <?= date('d M Y H:i', strtotime($barang['created_at'])) ?>
                                </div>
                                <?php if ($barang['updated_at']): ?>
                                <div class="text-muted"><i class="fas fa-pen me-1"></i> Diperbarui:
                                    <?= date('d M Y H:i', strtotime($barang['updated_at'])) ?>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="d-flex gap-2 justify-content-end mt-4 pt-3 border-top">
                    <a href="<?= BASE_URL ?>/barang/index.php" class="btn btn-outline-secondary">
                        <i class="fas fa-times me-1"></i> Batal
                    </a>
                    <button type="submit" class="btn btn-primary px-4">
                        <i class="fas fa-save me-1"></i> Simpan Perubahan
                    </button>
                </div>
            </form>
        </main>
    </div>
</div>

<?php include ROOT_PATH . '/includes/footer.php'; ?>
