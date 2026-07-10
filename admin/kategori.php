<?php
// admin/kategori.php
// CRUD Kategori (Hanya Admin)

require_once '../config/koneksi.php';

// Proteksi Tambahan: Hanya Admin (role_id = 1) yang boleh akses
if (!isset($_SESSION['role_id']) || $_SESSION['role_id'] != 1) {
    $_SESSION['error'] = 'Anda tidak memiliki hak akses ke modul master Kategori!';
    header("Location: dashboard.php");
    exit;
}

// 1. PROSES TAMBAH KATEGORI
if (isset($_POST['tambah'])) {
    $nama_kategori = escape($_POST['nama_kategori']);

    if (empty($nama_kategori)) {
        $_SESSION['error'] = 'Nama kategori wajib diisi!';
    } else {
        $sql = "INSERT INTO kategori (nama_kategori) VALUES ('$nama_kategori')";
        if (mysqli_query($koneksi, $sql)) {
            log_activity($_SESSION['user_id'], 'Add Category', "Menambahkan kategori: $nama_kategori");
            $_SESSION['swal_success'] = 'Kategori baru berhasil ditambahkan!';
            header("Location: kategori.php");
            exit;
        } else {
            $_SESSION['error'] = 'Gagal menyimpan kategori baru.';
        }
    }
}

// 2. PROSES EDIT KATEGORI
if (isset($_POST['edit'])) {
    $id = intval($_POST['id']);
    $nama_kategori = escape($_POST['nama_kategori']);

    if (empty($nama_kategori)) {
        $_SESSION['error'] = 'Nama kategori wajib diisi!';
    } else {
        $sql = "UPDATE kategori SET nama_kategori = '$nama_kategori' WHERE id = $id";
        if (mysqli_query($koneksi, $sql)) {
            log_activity($_SESSION['user_id'], 'Update Category', "Memperbarui kategori id $id menjadi: $nama_kategori");
            $_SESSION['swal_success'] = 'Kategori berhasil diperbarui!';
            header("Location: kategori.php");
            exit;
        } else {
            $_SESSION['error'] = 'Gagal memperbarui kategori.';
        }
    }
}

// 3. PROSES HAPUS KATEGORI
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);

    // Cek apakah ada kendaraan yang masih menggunakan kategori ini
    $check_vehicle = mysqli_query($koneksi, "SELECT id FROM kendaraan WHERE kategori_id = $id");
    if (mysqli_num_rows($check_vehicle) > 0) {
        $_SESSION['error'] = 'Kategori tidak dapat dihapus karena masih digunakan oleh data kendaraan!';
    } else {
        $sql = "DELETE FROM kategori WHERE id = $id";
        if (mysqli_query($koneksi, $sql)) {
            log_activity($_SESSION['user_id'], 'Delete Category', "Menghapus kategori ID: $id");
            $_SESSION['swal_success'] = 'Kategori berhasil dihapus!';
            header("Location: kategori.php");
            exit;
        } else {
            $_SESSION['error'] = 'Gagal menghapus kategori.';
        }
    }
}

// 4. AMBIL SEMUA KATEGORI
$kategori = query("SELECT * FROM kategori ORDER BY id DESC");

// Sekarang kita sertakan header.php untuk merender HTML & Navigasi
require_once 'header.php';
?>

<div class="row mb-4 no-print">
    <div class="col-12 text-end">
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalTambah"><i class="fa-solid fa-plus me-2"></i> Tambah Kategori</button>
    </div>
</div>

<div class="card border-0 shadow-sm p-4">
    <div class="table-responsive" style="max-width: 600px; margin: 0 auto;">
        <table class="table datatable">
            <thead>
                <tr>
                    <th>No</th>
                    <th>Nama Kategori</th>
                    <th class="no-print" style="width: 150px;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($kategori as $index => $k): ?>
                    <tr>
                        <td><?= $index + 1; ?></td>
                        <td><strong><?= htmlspecialchars($k['nama_kategori']); ?></strong></td>
                        <td class="no-print">
                            <button class="btn btn-sm btn-warning text-white btn-edit" data-bs-toggle="modal" data-bs-target="#modalEdit<?= $k['id']; ?>"><i class="fa-solid fa-pen-to-square"></i></button>
                            <a href="kategori.php?delete=<?= $k['id']; ?>" class="btn btn-sm btn-danger btn-delete" data-type="kategori"><i class="fa-solid fa-trash"></i></a>
                        </td>
                    </tr>

                    <!-- MODAL EDIT KATEGORI -->
                    <div class="modal fade" id="modalEdit<?= $k['id']; ?>" tabindex="-1" aria-hidden="true">
                        <div class="modal-dialog">
                            <div class="modal-content" style="border-radius: var(--radius-lg);">
                                <div class="modal-header border-0 pb-0">
                                    <h5 class="modal-title font-weight-bold">Edit Kategori</h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                </div>
                                <form action="" method="POST">
                                    <div class="modal-body">
                                        <input type="hidden" name="id" value="<?= $k['id']; ?>">
                                        <div class="mb-3">
                                            <label class="form-label" style="font-size: 13px; font-weight: 500;">Nama Kategori</label>
                                            <input type="text" name="nama_kategori" class="form-control" value="<?= htmlspecialchars($k['nama_kategori']); ?>" required>
                                        </div>
                                    </div>
                                    <div class="modal-footer border-0 pt-0">
                                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                                        <button type="submit" name="edit" class="btn btn-primary">Simpan</button>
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

<!-- MODAL TAMBAH KATEGORI -->
<div class="modal fade" id="modalTambah" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content" style="border-radius: var(--radius-lg);">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title font-weight-bold">Tambah Kategori Baru</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="" method="POST">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label" style="font-size: 13px; font-weight: 500;">Nama Kategori</label>
                        <input type="text" name="nama_kategori" class="form-control" placeholder="Contoh: SUV, MPV, Sedan" required>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" name="tambah" class="btn btn-primary">Simpan Kategori</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php
require_once 'footer.php';
?>
