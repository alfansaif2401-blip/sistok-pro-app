<?php
/**
 * SiStok Pro - Update Stok (Masuk / Keluar)
 */

require_once __DIR__ . '/../config.php';
Auth::check();
Auth::requireRole([Auth::ROLE_SUPER_ADMIN, Auth::ROLE_STAFF_GUDANG]);

$barangModel = new Barang();
$currentUser = Auth::user();

// Jika ada ID dari parameter, preselect barang tersebut
$preselectedId = (int)($_GET['id'] ?? 0);
$allBarang = $barangModel->getAll();

$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!Auth::verifyCsrf($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Token keamanan tidak valid.';
    } else {
        $barangId    = (int)($_POST['barang_id'] ?? 0);
        $jenis       = $_POST['jenis'] ?? '';
        $jumlah      = (int)($_POST['jumlah'] ?? 0);
        $keterangan  = trim($_POST['keterangan'] ?? '');

        if (!$barangId || !in_array($jenis, ['masuk', 'keluar']) || $jumlah <= 0) {
            $errors[] = 'Lengkapi semua field dengan benar. Jumlah harus lebih dari 0.';
        } else {
            $result = $barangModel->updateStock($barangId, $jenis, $jumlah, $keterangan, $currentUser['id']);
            if ($result['success']) {
                $_SESSION['flash_success'] = $result['message'];
                header('Location: ' . BASE_URL . '/barang/stock_update.php');
                exit;
            } else {
                $errors[] = $result['message'];
            }
        }
    }
}

$pageTitle   = 'Update Stok';
$breadcrumbs = [
    ['label' => 'Data Barang', 'url' => BASE_URL . '/barang/index.php'],
    ['label' => 'Update Stok']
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
                    <h4><i class="fas fa-arrows-rotate text-success me-2"></i>Update Stok</h4>
                    <p class="text-muted-sm mb-0">Catat transaksi barang masuk atau keluar dari gudang</p>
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

            <div class="row g-4 justify-content-center">
                <div class="col-lg-7">
                    <div class="card">
                        <div class="card-header">
                            <h6 class="card-title"><i class="fas fa-clipboard-list text-success me-2"></i>Form Transaksi Stok</h6>
                        </div>
                        <div class="card-body">
                            <form method="POST" action="">
                                <input type="hidden" name="csrf_token" value="<?= Auth::generateCsrfToken() ?>">

                                <!-- Jenis Transaksi -->
                                <div class="mb-4">
                                    <label class="form-label fw-medium">Jenis Transaksi <span class="text-danger">*</span></label>
                                    <div class="row g-3">
                                        <div class="col-6">
                                            <label class="d-block cursor-pointer">
                                                <input type="radio" name="jenis" value="masuk" class="d-none" id="jenismasuk"
                                                    <?= ($_POST['jenis'] ?? '') === 'keluar' ? '' : 'checked' ?>>
                                                <div class="p-3 border rounded-3 text-center transition jenis-card" id="cardMasuk"
                                                     style="cursor:pointer;border-color:#10b981 !important;background:#f0fdf4;">
                                                    <i class="fas fa-arrow-down fa-2x text-success mb-2 d-block"></i>
                                                    <div class="fw-600 text-success">Barang Masuk</div>
                                                    <small class="text-muted">Penerimaan / restock</small>
                                                </div>
                                            </label>
                                        </div>
                                        <div class="col-6">
                                            <label class="d-block cursor-pointer">
                                                <input type="radio" name="jenis" value="keluar" class="d-none" id="jeniskeluar"
                                                    <?= ($_POST['jenis'] ?? '') === 'keluar' ? 'checked' : '' ?>>
                                                <div class="p-3 border rounded-3 text-center jenis-card" id="cardKeluar"
                                                     style="cursor:pointer;">
                                                    <i class="fas fa-arrow-up fa-2x text-danger mb-2 d-block"></i>
                                                    <div class="fw-600 text-danger">Barang Keluar</div>
                                                    <small class="text-muted">Penggunaan / pengiriman</small>
                                                </div>
                                            </label>
                                        </div>
                                    </div>
                                </div>

                                <!-- Pilih Barang -->
                                <div class="mb-3">
                                    <label class="form-label">Pilih Barang <span class="text-danger">*</span></label>
                                    <select name="barang_id" class="form-select" id="selectBarang" required>
                                        <option value="">— Pilih Barang —</option>
                                        <?php foreach ($allBarang as $b): ?>
                                        <option value="<?= $b['id'] ?>"
                                            data-stok="<?= $b['stok'] ?>"
                                            data-satuan="<?= htmlspecialchars($b['satuan']) ?>"
                                            <?= $b['id'] == $preselectedId || $b['id'] == ($_POST['barang_id'] ?? 0) ? 'selected' : '' ?>>
                                            [<?= htmlspecialchars($b['sku']) ?>] <?= htmlspecialchars($b['nama']) ?>
                                            — Stok: <?= $b['stok'] ?> <?= htmlspecialchars($b['satuan']) ?>
                                        </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <!-- Info stok dinamis -->
                                <div id="stokInfo" class="alert alert-info mb-3 d-none" style="font-size:.8rem;">
                                    <i class="fas fa-info-circle me-2"></i>
                                    Stok saat ini: <strong id="stokSaatIni">—</strong>
                                </div>

                                <!-- Jumlah -->
                                <div class="mb-3">
                                    <label class="form-label">Jumlah <span class="text-danger">*</span></label>
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="fas fa-hashtag"></i></span>
                                        <input type="number" name="jumlah" class="form-control"
                                               placeholder="0"
                                               value="<?= (int)($_POST['jumlah'] ?? '') ?: '' ?>"
                                               min="1" required>
                                        <span class="input-group-text" id="satuanLabel">unit</span>
                                    </div>
                                </div>

                                <!-- Keterangan -->
                                <div class="mb-4">
                                    <label class="form-label">Keterangan</label>
                                    <textarea name="keterangan" class="form-control" rows="2"
                                              placeholder="Contoh: PO-2024-001, Pengeluaran ke divisi marketing..."><?= htmlspecialchars($_POST['keterangan'] ?? '') ?></textarea>
                                </div>

                                <div class="d-flex gap-2 justify-content-end">
                                    <a href="<?= BASE_URL ?>/barang/index.php" class="btn btn-outline-secondary">
                                        <i class="fas fa-times me-1"></i> Batal
                                    </a>
                                    <button type="submit" class="btn btn-success px-4">
                                        <i class="fas fa-check me-1"></i> Simpan Transaksi
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
</div>

<?php
$extraScripts = '
<script>
// Update info stok saat barang dipilih
document.getElementById("selectBarang").addEventListener("change", function() {
    const opt = this.options[this.selectedIndex];
    const stok = opt.dataset.stok;
    const satuan = opt.dataset.satuan || "unit";
    const info = document.getElementById("stokInfo");
    const label = document.getElementById("satuanLabel");
    if (stok !== undefined) {
        document.getElementById("stokSaatIni").textContent = stok + " " + satuan;
        label.textContent = satuan;
        info.classList.remove("d-none");
    } else {
        info.classList.add("d-none");
    }
});

// Toggle card visual untuk jenis transaksi
document.querySelectorAll("input[name=jenis]").forEach(function(radio) {
    radio.addEventListener("change", updateJenisCards);
});

function updateJenisCards() {
    const isMasuk = document.getElementById("jenismasuk").checked;
    document.getElementById("cardMasuk").style.cssText = isMasuk
        ? "cursor:pointer;border-color:#10b981 !important;background:#f0fdf4;"
        : "cursor:pointer;";
    document.getElementById("cardKeluar").style.cssText = !isMasuk
        ? "cursor:pointer;border-color:#ef4444 !important;background:#fef2f2;"
        : "cursor:pointer;";
}

// Trigger change on load untuk preselected
document.getElementById("selectBarang").dispatchEvent(new Event("change"));
updateJenisCards();
</script>';
?>

<?php include ROOT_PATH . '/includes/footer.php'; ?>
