    <!-- ── JavaScript Libraries ─────────────────────────────── -->

    <!-- jQuery (DataTables dependency) -->
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>

    <!-- Bootstrap 5 Bundle (includes Popper) -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

    <!-- DataTables + Bootstrap 5 -->
    <script src="https://cdn.datatables.net/1.13.7/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.7/js/dataTables.bootstrap5.min.js"></script>

    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.all.min.js"></script>

    <!-- Chart.js (untuk Dashboard) -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>

    <!-- ── Global App Scripts ────────────────────────────────── -->
    <script>
    // ── SweetAlert2: Tampilkan pesan Flash dari PHP session ───
    <?php if (!empty($_SESSION['flash_success'])): ?>
    document.addEventListener('DOMContentLoaded', function() {
        Swal.fire({
            icon: 'success',
            title: 'Berhasil!',
            text: <?= json_encode($_SESSION['flash_success']) ?>,
            timer: 3000,
            timerProgressBar: true,
            showConfirmButton: false,
            toast: true,
            position: 'top-end',
            customClass: { popup: 'rounded-3' }
        });
    });
    <?php unset($_SESSION['flash_success']); endif; ?>

    <?php if (!empty($_SESSION['flash_error'])): ?>
    document.addEventListener('DOMContentLoaded', function() {
        Swal.fire({
            icon: 'error',
            title: 'Gagal!',
            text: <?= json_encode($_SESSION['flash_error']) ?>,
            timer: 4000,
            timerProgressBar: true,
            showConfirmButton: false,
            toast: true,
            position: 'top-end',
            customClass: { popup: 'rounded-3' }
        });
    });
    <?php unset($_SESSION['flash_error']); endif; ?>

    // ── Sidebar Toggle (Mobile) ───────────────────────────────
    function toggleSidebar() {
        document.getElementById('sidebar').classList.toggle('show');
    }

    // Tutup sidebar saat klik di luar (mobile)
    document.addEventListener('click', function(e) {
        const sidebar  = document.getElementById('sidebar');
        const toggler  = document.getElementById('sidebarToggle');
        if (sidebar && toggler && !sidebar.contains(e.target) && !toggler.contains(e.target)) {
            sidebar.classList.remove('show');
        }
    });

    // ── Format Rupiah ─────────────────────────────────────────
    function formatRupiah(angka) {
        return 'Rp ' + parseInt(angka).toLocaleString('id-ID');
    }

    // ── Konfirmasi Hapus Global ───────────────────────────────
    function confirmDelete(url, itemName = 'data ini') {
        Swal.fire({
            title: 'Hapus Data?',
            html: `Apakah Anda yakin ingin menghapus <strong>${itemName}</strong>?<br><small class="text-muted">Tindakan ini tidak dapat dibatalkan.</small>`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#ef4444',
            cancelButtonColor: '#64748b',
            confirmButtonText: '<i class="fas fa-trash-alt me-1"></i> Ya, Hapus',
            cancelButtonText: '<i class="fas fa-times me-1"></i> Batal',
            customClass: { popup: 'rounded-3', confirmButton: 'rounded-2', cancelButton: 'rounded-2' }
        }).then((result) => {
            if (result.isConfirmed) {
                window.location.href = url;
            }
        });
    }
    </script>

    <?php if (isset($extraScripts)) echo $extraScripts; ?>
</body>
</html>
