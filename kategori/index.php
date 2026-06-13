<?php
/**
 * SiStok Pro - Manajemen Kategori
 */

require_once __DIR__ . '/../config.php';
Auth::check();
Auth::requireRole(Auth::ROLE_SUPER_ADMIN);

$kategoriModel = new Kategori();
$allKategori   = $kategoriModel->getAll();

$pageTitle   = 'Kategori Barang';
$breadcrumbs = [['label' => 'Kategori Barang']];

include ROOT_PATH . '/includes/header.php';
?>

<div class="d-flex">
    <?php include ROOT_PATH . '/includes/sidebar.php'; ?>
    <div class="main-content flex-fill">
        <?php include ROOT_PATH . '/includes/navbar.php'; ?>
        <main class="page-content">

            <div class="page-header">
                <div>
                    <h4><i class="fas fa-tags text-primary me-2"></i>Kategori Barang</h4>
                    <p class="text-muted-sm mb-0">Kelola kategori untuk pengelompokan barang inventori</p>
                </div>
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalTambah">
                    <i class="fas fa-plus me-1"></i> Tambah Kategori
                </button>
            </div>

            <div class="table-container">
                <div class="table-responsive">
                    <table id="tableKategori" class="table table-hover" style="width:100%">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Nama Kategori</th>
                                <th>Deskripsi</th>
                                <th class="text-center">Jumlah Barang</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($allKategori as $i => $kat): ?>
                            <tr>
                                <td><?= $i + 1 ?></td>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <div style="width:32px;height:32px;background:var(--primary-light);border-radius:8px;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                                            <i class="fas fa-tag text-primary" style="font-size:.75rem;"></i>
                                        </div>
                                        <span class="fw-medium"><?= htmlspecialchars($kat['nama']) ?></span>
                                    </div>
                                </td>
                                <td style="font-size:.8rem;color:#64748b;">
                                    <?= htmlspecialchars($kat['deskripsi'] ?? '—') ?>
                                </td>
                                <td class="text-center">
                                    <span class="badge bg-primary-subtle text-primary">
                                        <?= $kat['jumlah_barang'] ?> barang
                                    </span>
                                </td>
                                <td>
                                    <div class="d-flex gap-1">
                                        <button class="btn btn-action btn-sm btn-outline-primary"
                                                onclick="editKategori(<?= $kat['id'] ?>, '<?= addslashes(htmlspecialchars($kat['nama'])) ?>', '<?= addslashes(htmlspecialchars($kat['deskripsi'] ?? '')) ?>')">
                                            <i class="fas fa-pen-to-square"></i>
                                        </button>
                                        <button class="btn btn-action btn-sm btn-outline-danger"
                                                onclick="confirmDelete('<?= BASE_URL ?>/kategori/delete.php?id=<?= $kat['id'] ?>', '<?= addslashes(htmlspecialchars($kat['nama'])) ?>')">
                                            <i class="fas fa-trash-alt"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        </main>
    </div>
</div>

<!-- Modal Tambah -->
<div class="modal fade" id="modalTambah" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="border-radius:16px;border:none;">
            <form method="POST" action="<?= BASE_URL ?>/kategori/create.php">
                <input type="hidden" name="csrf_token" value="<?= Auth::generateCsrfToken() ?>">
                <div class="modal-header border-0 pb-0">
                    <h6 class="modal-title fw-bold"><i class="fas fa-plus text-primary me-2"></i>Tambah Kategori</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Nama Kategori <span class="text-danger">*</span></label>
                        <input type="text" name="nama" class="form-control" required placeholder="Nama kategori">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Deskripsi</label>
                        <textarea name="deskripsi" class="form-control" rows="2" placeholder="Keterangan (opsional)"></textarea>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save me-1"></i> Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Edit -->
<div class="modal fade" id="modalEdit" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="border-radius:16px;border:none;">
            <form method="POST" action="<?= BASE_URL ?>/kategori/update.php">
                <input type="hidden" name="csrf_token" value="<?= Auth::generateCsrfToken() ?>">
                <input type="hidden" name="id" id="editKatId">
                <div class="modal-header border-0 pb-0">
                    <h6 class="modal-title fw-bold"><i class="fas fa-pen text-primary me-2"></i>Edit Kategori</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Nama Kategori <span class="text-danger">*</span></label>
                        <input type="text" name="nama" id="editKatNama" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Deskripsi</label>
                        <textarea name="deskripsi" id="editKatDesc" class="form-control" rows="2"></textarea>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save me-1"></i> Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php
$extraScripts = '
<script>
$(document).ready(function() {
    $("#tableKategori").DataTable({
        language: { search: "🔍 Cari:", paginate: { next: "›", previous: "‹" } },
        columnDefs: [{ orderable: false, targets: [4] }]
    });
});
function editKategori(id, nama, deskripsi) {
    document.getElementById("editKatId").value = id;
    document.getElementById("editKatNama").value = nama;
    document.getElementById("editKatDesc").value = deskripsi;
    new bootstrap.Modal(document.getElementById("modalEdit")).show();
}
</script>';
?>

<?php include ROOT_PATH . '/includes/footer.php'; ?>
