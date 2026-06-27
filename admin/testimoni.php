<?php
// admin/testimoni.php
// Moderasi Testimoni Pelanggan - Admin Access Only

require_once 'header.php';

// Proteksi Tambahan: Hanya Admin (role_id = 1) yang boleh akses
if ($_SESSION['role_id'] != 1) {
    $_SESSION['error'] = 'Anda tidak memiliki hak akses ke modul moderasi Testimoni!';
    header("Location: dashboard.php");
    exit;
}

// 1. UPDATE STATUS TESTIMONI
if (isset($_POST['update_status'])) {
    $id = intval($_POST['id']);
    $status = escape($_POST['status']);

    $sql = "UPDATE testimoni SET status = '$status' WHERE id = $id";
    if (mysqli_query($koneksi, $sql)) {
        log_activity($_SESSION['user_id'], 'Update Testimonial', "Mengubah status testimoni ID $id menjadi: $status");
        $_SESSION['swal_success'] = 'Status testimoni berhasil diperbarui!';
        header("Location: testimoni.php");
        exit;
    } else {
        $_SESSION['error'] = 'Gagal mengubah status testimoni.';
    }
}

// 2. PROSES HAPUS TESTIMONI
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);

    $sql = "DELETE FROM testimoni WHERE id = $id";
    if (mysqli_query($koneksi, $sql)) {
        log_activity($_SESSION['user_id'], 'Delete Testimonial', "Menghapus testimoni ID $id");
        $_SESSION['swal_success'] = 'Testimoni berhasil dihapus!';
        header("Location: testimoni.php");
        exit;
    } else {
        $_SESSION['error'] = 'Gagal menghapus testimoni.';
    }
}

// 3. AMBIL SEMUA DATA TESTIMONI
$testimonis = query("SELECT * FROM testimoni ORDER BY id DESC");
?>

<div class="card border-0 shadow-sm p-4">
    <div class="table-responsive">
        <table class="table datatable">
            <thead>
                <tr>
                    <th>No</th>
                    <th>Customer</th>
                    <th>Rating</th>
                    <th>Komentar</th>
                    <th>Status Tampil</th>
                    <th class="no-print" style="width: 180px;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($testimonis as $index => $t): ?>
                    <tr>
                        <td><?= $index + 1; ?></td>
                        <td>
                            <div class="d-flex align-items-center">
                                <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center me-3 font-weight-bold" style="width: 35px; height: 35px; font-size: 13px;">
                                    <?= strtoupper(substr($t['nama_customer'], 0, 1)); ?>
                                </div>
                                <strong><?= htmlspecialchars($t['nama_customer']); ?></strong>
                            </div>
                        </td>
                        <td>
                            <div class="text-warning">
                                <?php for($i=1; $i<=5; $i++): ?>
                                    <i class="fa-<?= $i <= $t['rating'] ? 'solid' : 'regular'; ?> fa-star" style="font-size: 12px;"></i>
                                <?php endfor; ?>
                            </div>
                        </td>
                        <td>"<?= htmlspecialchars($t['komentar']); ?>"</td>
                        <td>
                            <span class="badge-status badge-<?= $t['status'] == 'Aktif' ? 'tersedia' : 'nonaktif'; ?>"><?= $t['status']; ?></span>
                        </td>
                        <td class="no-print">
                            <!-- Tombol Moderasi Status -->
                            <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#modalStatus<?= $t['id']; ?>"><i class="fa-solid fa-circle-check me-1"></i> Moderasi</button>
                            
                            <!-- Tombol Hapus -->
                            <a href="testimoni.php?delete=<?= $t['id']; ?>" class="btn btn-sm btn-danger btn-delete" data-type="testimoni"><i class="fa-solid fa-trash"></i></a>
                        </td>
                    </tr>

                    <!-- MODAL MODERASI TESTIMONI -->
                    <div class="modal fade" id="modalStatus<?= $t['id']; ?>" tabindex="-1" aria-hidden="true">
                        <div class="modal-dialog">
                            <div class="modal-content" style="border-radius: var(--radius-lg);">
                                <div class="modal-header border-0 pb-0">
                                    <h5 class="modal-title font-weight-bold">Moderasi Testimoni</h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                </div>
                                <form action="" method="POST">
                                    <div class="modal-body">
                                        <input type="hidden" name="id" value="<?= $t['id']; ?>">
                                        <div class="mb-3">
                                            <p class="text-muted" style="font-size: 13px;">Tentukan apakah testimoni dari <strong><?= htmlspecialchars($t['nama_customer']); ?></strong> akan ditampilkan di halaman beranda depan website.</p>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label" style="font-size: 13px; font-weight: 500;">Status Tampil</label>
                                            <select name="status" class="form-select" required>
                                                <option value="Aktif" <?= ($t['status'] == 'Aktif') ? 'selected' : ''; ?>>Aktif (Tampilkan)</option>
                                                <option value="Nonaktif" <?= ($t['status'] == 'Nonaktif') ? 'selected' : ''; ?>>Nonaktif (Sembunyikan)</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="modal-footer border-0 pt-0">
                                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                                        <button type="submit" name="update_status" class="btn btn-primary">Simpan</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php
require_once 'footer.php';
?>
