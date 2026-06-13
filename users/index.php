<?php
/**
 * SiStok Pro - Manajemen User
 * Hanya bisa diakses oleh Super Admin.
 */

require_once __DIR__ . '/../config.php';
Auth::check();
Auth::requireRole(Auth::ROLE_SUPER_ADMIN);

$userModel   = new User();
$allUsers    = $userModel->getAll();
$currentUser = Auth::user();

$pageTitle   = 'Manajemen User';
$breadcrumbs = [
    ['label' => 'Manajemen User']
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
                    <h4><i class="fas fa-users-gear text-primary me-2"></i>Manajemen User</h4>
                    <p class="text-muted-sm mb-0">Kelola akun pengguna sistem SiStok Pro</p>
                </div>
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalTambahUser">
                    <i class="fas fa-user-plus me-1"></i> Tambah User
                </button>
            </div>

            <div class="table-container">
                <div class="p-3 border-bottom">
                    <h6 class="mb-0 fw-600">Daftar Semua Pengguna (<?= count($allUsers) ?>)</h6>
                </div>
                <div class="table-responsive">
                    <table id="tableUsers" class="table table-hover" style="width:100%">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Nama</th>
                                <th>Username</th>
                                <th>Email</th>
                                <th>Role</th>
                                <th>Status</th>
                                <th>Login Terakhir</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($allUsers as $i => $user): ?>
                            <tr>
                                <td><?= $i + 1 ?></td>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="user-avatar" style="width:32px;height:32px;font-size:.65rem;flex-shrink:0;">
                                            <?= Auth::getInitials($user['nama']) ?>
                                        </div>
                                        <div>
                                            <div class="fw-medium"><?= htmlspecialchars($user['nama']) ?></div>
                                            <?php if ($user['id'] == $currentUser['id']): ?>
                                            <small class="text-muted">(Anda)</small>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <code style="font-size:.78rem;">@<?= htmlspecialchars($user['username']) ?></code>
                                </td>
                                <td style="font-size:.8rem;"><?= htmlspecialchars($user['email'] ?? '—') ?></td>
                                <td>
                                    <span class="badge bg-<?= Auth::getRoleBadge($user['role']) ?>" style="font-size:.7rem;">
                                        <?= Auth::getRoleLabel($user['role']) ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($user['is_active']): ?>
                                    <span class="badge bg-success-subtle text-success" style="font-size:.7rem;">
                                        <i class="fas fa-circle me-1" style="font-size:.5rem;"></i> Aktif
                                    </span>
                                    <?php else: ?>
                                    <span class="badge bg-danger-subtle text-danger" style="font-size:.7rem;">
                                        <i class="fas fa-circle me-1" style="font-size:.5rem;"></i> Non-aktif
                                    </span>
                                    <?php endif; ?>
                                </td>
                                <td style="font-size:.75rem;color:#64748b;">
                                    <?= $user['last_login'] ? date('d M Y H:i', strtotime($user['last_login'])) : 'Belum pernah' ?>
                                </td>
                                <td>
                                    <div class="d-flex gap-1">
                                        <button class="btn btn-action btn-sm btn-outline-primary"
                                                title="Edit"
                                                onclick="editUser(<?= htmlspecialchars(json_encode($user)) ?>)">
                                            <i class="fas fa-pen-to-square"></i>
                                        </button>
                                        <?php if ($user['id'] != $currentUser['id']): ?>
                                        <button class="btn btn-action btn-sm btn-outline-danger"
                                                title="Hapus"
                                                onclick="confirmDelete('<?= BASE_URL ?>/users/delete.php?id=<?= $user['id'] ?>', '<?= addslashes(htmlspecialchars($user['nama'])) ?>')">
                                            <i class="fas fa-trash-alt"></i>
                                        </button>
                                        <?php endif; ?>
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

<!-- ── Modal Tambah User ─────────────────────────────────────── -->
<div class="modal fade" id="modalTambahUser" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="border-radius:16px;border:none;">
            <form method="POST" action="<?= BASE_URL ?>/users/create.php">
                <input type="hidden" name="csrf_token" value="<?= Auth::generateCsrfToken() ?>">
                <div class="modal-header border-0 pb-0">
                    <h6 class="modal-title fw-bold">
                        <i class="fas fa-user-plus text-primary me-2"></i>Tambah User Baru
                    </h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Nama Lengkap <span class="text-danger">*</span></label>
                        <input type="text" name="nama" class="form-control" required maxlength="100" placeholder="Nama lengkap pengguna">
                    </div>
                    <div class="row g-3">
                        <div class="col-6">
                            <label class="form-label">Username <span class="text-danger">*</span></label>
                            <input type="text" name="username" class="form-control" required maxlength="50" placeholder="username">
                        </div>
                        <div class="col-6">
                            <label class="form-label">Role <span class="text-danger">*</span></label>
                            <select name="role" class="form-select" required>
                                <option value="staff_gudang">Staff Gudang</option>
                                <option value="manager">Manager</option>
                                <option value="super_admin">Super Admin</option>
                            </select>
                        </div>
                    </div>
                    <div class="mb-3 mt-3">
                        <label class="form-label">Email</label>
                        <input type="email" name="email" class="form-control" placeholder="email@contoh.com">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Password <span class="text-danger">*</span></label>
                        <input type="password" name="password" class="form-control" required minlength="6" placeholder="Min. 6 karakter">
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save me-1"></i> Simpan User
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ── Modal Edit User ───────────────────────────────────────── -->
<div class="modal fade" id="modalEditUser" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="border-radius:16px;border:none;">
            <form method="POST" action="<?= BASE_URL ?>/users/update.php">
                <input type="hidden" name="csrf_token" value="<?= Auth::generateCsrfToken() ?>">
                <input type="hidden" name="id" id="editUserId">
                <div class="modal-header border-0 pb-0">
                    <h6 class="modal-title fw-bold">
                        <i class="fas fa-user-pen text-primary me-2"></i>Edit User
                    </h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Nama Lengkap <span class="text-danger">*</span></label>
                        <input type="text" name="nama" id="editNama" class="form-control" required>
                    </div>
                    <div class="row g-3">
                        <div class="col-6">
                            <label class="form-label">Username <span class="text-danger">*</span></label>
                            <input type="text" name="username" id="editUsername" class="form-control" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label">Role <span class="text-danger">*</span></label>
                            <select name="role" id="editRole" class="form-select" required>
                                <option value="staff_gudang">Staff Gudang</option>
                                <option value="manager">Manager</option>
                                <option value="super_admin">Super Admin</option>
                            </select>
                        </div>
                    </div>
                    <div class="mb-3 mt-3">
                        <label class="form-label">Email</label>
                        <input type="email" name="email" id="editEmail" class="form-control">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Status</label>
                        <select name="is_active" id="editStatus" class="form-select">
                            <option value="1">Aktif</option>
                            <option value="0">Non-aktif</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Password Baru <small class="text-muted">(kosongkan jika tidak diubah)</small></label>
                        <input type="password" name="password" class="form-control" minlength="6" placeholder="Password baru...">
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save me-1"></i> Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php
$extraScripts = '
<script>
$(document).ready(function() {
    $("#tableUsers").DataTable({
        language: {
            search: "🔍 Cari:",
            lengthMenu: "Tampilkan _MENU_ baris",
            info: "Menampilkan _START_ - _END_ dari _TOTAL_ user",
            zeroRecords: "Tidak ada user yang cocok",
            paginate: { next: "›", previous: "‹" }
        },
        pageLength: 15,
        columnDefs: [{ orderable: false, targets: [7] }]
    });
});

function editUser(user) {
    document.getElementById("editUserId").value = user.id;
    document.getElementById("editNama").value = user.nama;
    document.getElementById("editUsername").value = user.username;
    document.getElementById("editEmail").value = user.email || "";
    document.getElementById("editRole").value = user.role;
    document.getElementById("editStatus").value = user.is_active;
    new bootstrap.Modal(document.getElementById("modalEditUser")).show();
}
</script>';
?>

<?php include ROOT_PATH . '/includes/footer.php'; ?>
