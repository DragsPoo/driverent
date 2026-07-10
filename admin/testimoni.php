<?php
// admin/testimoni.php
// Moderasi Testimoni Pelanggan - Admin Access Only

require_once '../config/koneksi.php';

// Proteksi Tambahan: Hanya Admin (role_id = 1) yang boleh akses
if (!isset($_SESSION['role_id']) || $_SESSION['role_id'] != 1) {
    $_SESSION['error'] = 'Anda tidak memiliki hak akses ke modul moderasi Testimoni!';
    header("Location: dashboard.php");
    exit;
}

// 1. UPDATE STATUS & EDIT TESTIMONI
if (isset($_POST['update_status'])) {
    $id = intval($_POST['id']);
    $rating = intval($_POST['rating']);
    $komentar = escape($_POST['komentar']);
    $status = escape($_POST['status']);
    $tampilkan_di_home = escape($_POST['tampilkan_di_home']);

    $sql = "UPDATE testimoni SET 
                rating = $rating, 
                komentar = '$komentar', 
                status = '$status', 
                tampilkan_di_home = '$tampilkan_di_home' 
            WHERE id = $id";
    if (mysqli_query($koneksi, $sql)) {
        log_activity($_SESSION['user_id'], 'Update Testimonial', "Mengupdate testimoni ID $id (Status: $status, Home: $tampilkan_di_home)");
        $_SESSION['swal_success'] = 'Testimoni berhasil diperbarui!';
        header("Location: testimoni.php");
        exit;
    } else {
        $_SESSION['error'] = 'Gagal memperbarui testimoni.';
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

// 3. AMBIL SEMUA DATA TESTIMONI (LEFT JOIN untuk menampilkan info mobil yang diulas)
$testimonis = query("SELECT t.*, k.nama_kendaraan FROM testimoni t LEFT JOIN kendaraan k ON t.kendaraan_id = k.id ORDER BY t.id DESC");

// Sekarang kita sertakan header.php untuk merender HTML & Navigasi
require_once 'header.php';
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
                    <th>Tampil di Beranda</th>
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
                        <td>
                            <?php if (!empty($t['nama_kendaraan'])): ?>
                                <span class="badge bg-light text-dark border mb-1 d-inline-block" style="font-size: 10px; font-weight: 500;">
                                    <i class="fa-solid fa-car text-primary me-1"></i> Mobil: <?= htmlspecialchars($t['nama_kendaraan']); ?>
                                </span>
                            <?php else: ?>
                                <span class="badge bg-light text-muted border mb-1 d-inline-block" style="font-size: 10px; font-weight: 500;">
                                    <i class="fa-solid fa-building me-1"></i> Umum
                                </span>
                            <?php endif; ?>
                            <div class="mt-1">"<?= htmlspecialchars($t['komentar']); ?>"</div>
                        </td>
                        <td>
                            <span class="badge-status badge-<?= $t['status'] == 'Aktif' ? 'tersedia' : 'nonaktif'; ?>"><?= $t['status'] == 'Aktif' ? 'Aktif' : 'Nonaktif'; ?></span>
                        </td>
                        <td>
                            <span class="badge bg-<?= $t['tampilkan_di_home'] == 'Ya' ? 'success' : 'secondary'; ?> text-white font-weight-bold px-2.5 py-1" style="font-size: 10px; border-radius: 4px;">
                                <?= $t['tampilkan_di_home'] == 'Ya' ? 'YA' : 'TIDAK'; ?>
                            </span>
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
                                            <label class="form-label" style="font-size: 13px; font-weight: 500;">Bintang (Rating)</label>
                                            <select name="rating" class="form-select" required>
                                                <option value="5" <?= ($t['rating'] == 5) ? 'selected' : ''; ?>>⭐⭐⭐⭐⭐ (5)</option>
                                                <option value="4" <?= ($t['rating'] == 4) ? 'selected' : ''; ?>>⭐⭐⭐⭐ (4)</option>
                                                <option value="3" <?= ($t['rating'] == 3) ? 'selected' : ''; ?>>⭐⭐⭐ (3)</option>
                                                <option value="2" <?= ($t['rating'] == 2) ? 'selected' : ''; ?>>⭐⭐ (2)</option>
                                                <option value="1" <?= ($t['rating'] == 1) ? 'selected' : ''; ?>>⭐ (1)</option>
                                            </select>
                                        </div>

                                        <div class="mb-3">
                                            <label class="form-label" style="font-size: 13px; font-weight: 500;">Isi Ulasan / Komentar</label>
                                            <textarea name="komentar" class="form-control" rows="3" required style="font-size: 13px;"><?= htmlspecialchars($t['komentar']); ?></textarea>
                                        </div>

                                        <div class="mb-3">
                                            <label class="form-label" style="font-size: 13px; font-weight: 500;">Status Moderasi</label>
                                            <select name="status" class="form-select" required>
                                                <option value="Aktif" <?= ($t['status'] == 'Aktif') ? 'selected' : ''; ?>>Aktif (Tampilkan di Halaman Mobil/Umum)</option>
                                                <option value="Nonaktif" <?= ($t['status'] == 'Nonaktif') ? 'selected' : ''; ?>>Nonaktif (Sembunyikan)</option>
                                            </select>
                                        </div>

                                        <div class="mb-3">
                                            <label class="form-label" style="font-size: 13px; font-weight: 500; color: #1e3a8a;">Tampilkan di Beranda (Home Page)?</label>
                                            <select name="tampilkan_di_home" class="form-select border-primary" required>
                                                <option value="Ya" <?= ($t['tampilkan_di_home'] == 'Ya') ? 'selected' : ''; ?>>Ya (Tampilkan di Beranda)</option>
                                                <option value="Tidak" <?= ($t['tampilkan_di_home'] == 'Tidak') ? 'selected' : ''; ?>>Tidak (Sembunyikan dari Beranda)</option>
                                            </select>
                                            <small class="text-muted d-block mt-1" style="font-size: 11px;">Agar beranda depan tetap rapi, Admin dapat menyeleksi ulasan terbaik saja untuk ditampilkan di Home.</small>
                                        </div>
                                    </div>
                                    <div class="modal-footer border-0 pt-0">
                                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                                        <button type="submit" name="update_status" class="btn btn-primary">Simpan Perubahan</button>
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
