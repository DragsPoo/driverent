<?php
// admin/promo.php
// CRUD Promo - Admin Access Only

require_once '../config/koneksi.php';

// Proteksi Tambahan: Hanya Admin (role_id = 1) yang boleh akses
if (!isset($_SESSION['role_id']) || $_SESSION['role_id'] != 1) {
    $_SESSION['error'] = 'Anda tidak memiliki hak akses ke modul manajemen Promo!';
    header("Location: dashboard.php");
    exit;
}

// 1. PROSES TAMBAH PROMO
if (isset($_POST['tambah'])) {
    $nama_promo = escape($_POST['nama_promo']);
    $kode_promo = escape($_POST['kode_promo']);
    $deskripsi = escape($_POST['deskripsi']);
    $diskon = intval($_POST['diskon']);
    $tanggal_mulai = escape($_POST['tanggal_mulai']);
    $tanggal_selesai = escape($_POST['tanggal_selesai']);

    // Handle Upload Banner
    $banner_name = 'promo_default.jpg';
    if (isset($_FILES['banner']) && $_FILES['banner']['error'] === 0) {
        $img_name = $_FILES['banner']['name'];
        $img_size = $_FILES['banner']['size'];
        $tmp_name = $_FILES['banner']['tmp_name'];
        
        $img_explode = explode('.', $img_name);
        $img_ext = strtolower(end($img_explode));
        $allowed_ext = ['png', 'jpg', 'jpeg'];

        if (in_array($img_ext, $allowed_ext)) {
            if ($img_size <= 2097152) { // Max 2MB
                $banner_name = 'promo_' . time() . '.' . $img_ext;
                if (!file_exists('../assets/img')) {
                    mkdir('../assets/img', 0777, true);
                }
                move_uploaded_file($tmp_name, "../assets/img/" . $banner_name);
            } else {
                $_SESSION['error'] = 'Ukuran file banner maksimal 2MB!';
            }
        } else {
            $_SESSION['error'] = 'Format banner harus PNG, JPG, atau JPEG!';
        }
    }

    if (empty($nama_promo) || empty($kode_promo) || empty($deskripsi) || empty($diskon) || empty($tanggal_mulai) || empty($tanggal_selesai)) {
        $_SESSION['error'] = 'Semua field wajib diisi!';
    } else {
        $sql = "INSERT INTO promo (nama_promo, kode_promo, banner, deskripsi, diskon, tanggal_mulai, tanggal_selesai) 
                VALUES ('$nama_promo', '$kode_promo', '$banner_name', '$deskripsi', $diskon, '$tanggal_mulai', '$tanggal_selesai')";
        
        if (mysqli_query($koneksi, $sql)) {
            log_activity($_SESSION['user_id'], 'Add Promo', "Menambahkan promo baru: $nama_promo ($diskon%)");
            $_SESSION['swal_success'] = 'Promo baru berhasil disimpan!';
            header("Location: promo.php");
            exit;
        } else {
            $_SESSION['error'] = 'Gagal menyimpan promo baru.';
        }
    }
}

// 2. PROSES EDIT PROMO
if (isset($_POST['edit'])) {
    $id = intval($_POST['id']);
    $nama_promo = escape($_POST['nama_promo']);
    $kode_promo = escape($_POST['kode_promo']);
    $deskripsi = escape($_POST['deskripsi']);
    $diskon = intval($_POST['diskon']);
    $tanggal_mulai = escape($_POST['tanggal_mulai']);
    $tanggal_selesai = escape($_POST['tanggal_selesai']);

    // Ambil data banner lama
    $old_data = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT banner FROM promo WHERE id = $id"));
    $banner_name = $old_data['banner'];

    // Handle Upload Banner Baru
    if (isset($_FILES['banner']) && $_FILES['banner']['error'] === 0) {
        $img_name = $_FILES['banner']['name'];
        $img_size = $_FILES['banner']['size'];
        $tmp_name = $_FILES['banner']['tmp_name'];
        
        $img_explode = explode('.', $img_name);
        $img_ext = strtolower(end($img_explode));
        $allowed_ext = ['png', 'jpg', 'jpeg'];

        if (in_array($img_ext, $allowed_ext)) {
            if ($img_size <= 2097152) { // Max 2MB
                $new_banner_name = 'promo_' . time() . '.' . $img_ext;
                if (!file_exists('../assets/img')) {
                    mkdir('../assets/img', 0777, true);
                }
                if (move_uploaded_file($tmp_name, "../assets/img/" . $new_banner_name)) {
                    // Hapus banner lama
                    if ($banner_name != 'promo_default.jpg' && file_exists("../assets/img/" . $banner_name)) {
                        unlink("../assets/img/" . $banner_name);
                    }
                    $banner_name = $new_banner_name;
                }
            } else {
                $_SESSION['error'] = 'Ukuran file banner maksimal 2MB!';
            }
        } else {
            $_SESSION['error'] = 'Format banner harus PNG, JPG, atau JPEG!';
        }
    }

    $sql = "UPDATE promo SET 
                nama_promo = '$nama_promo', 
                kode_promo = '$kode_promo', 
                banner = '$banner_name', 
                deskripsi = '$deskripsi', 
                diskon = $diskon, 
                tanggal_mulai = '$tanggal_mulai', 
                tanggal_selesai = '$tanggal_selesai' 
            WHERE id = $id";

    if (mysqli_query($koneksi, $sql)) {
        log_activity($_SESSION['user_id'], 'Update Promo', "Memperbarui promo ID $id: $nama_promo");
        $_SESSION['swal_success'] = 'Data promo berhasil diperbarui!';
        header("Location: promo.php");
        exit;
    } else {
        $_SESSION['error'] = 'Gagal menyimpan perubahan promo.';
    }
}

// 3. PROSES HAPUS PROMO
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    
    $promo = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT nama_promo, banner FROM promo WHERE id = $id"));
    if ($promo) {
        if ($promo['banner'] != 'promo_default.jpg' && file_exists("../assets/img/" . $promo['banner'])) {
            unlink("../assets/img/" . $promo['banner']);
        }

        $sql = "DELETE FROM promo WHERE id = $id";
        if (mysqli_query($koneksi, $sql)) {
            log_activity($_SESSION['user_id'], 'Delete Promo', "Menghapus promo: " . $promo['nama_promo']);
            $_SESSION['swal_success'] = 'Promo berhasil dihapus!';
            header("Location: promo.php");
            exit;
        } else {
            $_SESSION['error'] = 'Gagal menghapus promo.';
        }
    }
}

// 4. AMBIL SEMUA PROMO
$promos = query("SELECT * FROM promo ORDER BY id DESC");
// Sekarang kita sertakan header.php untuk merender HTML & Navigasi
require_once 'header.php';
?>

<div class="row mb-4 no-print">
    <div class="col-12 text-end">
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalTambah"><i class="fa-solid fa-plus me-2"></i> Tambah Promo</button>
    </div>
</div>

<div class="card border-0 shadow-sm p-4">
    <div class="table-responsive">
        <table class="table datatable">
            <thead>
                <tr>
                    <th>Banner</th>
                    <th>Nama Promo</th>
                    <th>Kode Promo</th>
                    <th>Diskon</th>
                    <th>Deskripsi</th>
                    <th>Tgl Mulai</th>
                    <th>Tgl Selesai</th>
                    <th class="no-print" style="width: 150px;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($promos as $p): ?>
                    <tr>
                        <td>
                            <i class="fa-solid fa-ticket text-primary fs-3"></i>
                        </td>
                        <td><strong><?= htmlspecialchars($p['nama_promo']); ?></strong></td>
                        <td><strong class="text-primary font-monospace" style="letter-spacing: 0.5px;"><?= htmlspecialchars($p['kode_promo'] ?? '-'); ?></strong></td>
                        <td><span class="badge bg-success"><?= $p['diskon']; ?>% OFF</span></td>
                        <td><?= htmlspecialchars($p['deskripsi']); ?></td>
                        <td><?= date('d-m-Y', strtotime($p['tanggal_mulai'])); ?></td>
                        <td><?= date('d-m-Y', strtotime($p['tanggal_selesai'])); ?></td>
                        <td class="no-print">
                            <button class="btn btn-sm btn-warning text-white btn-edit" data-bs-toggle="modal" data-bs-target="#modalEdit<?= $p['id']; ?>"><i class="fa-solid fa-pen-to-square"></i></button>
                            <a href="promo.php?delete=<?= $p['id']; ?>" class="btn btn-sm btn-danger btn-delete" data-type="promo"><i class="fa-solid fa-trash"></i></a>
                        </td>
                    </tr>

                    <!-- MODAL EDIT PROMO -->
                    <div class="modal fade" id="modalEdit<?= $p['id']; ?>" tabindex="-1" aria-hidden="true">
                        <div class="modal-dialog">
                            <div class="modal-content" style="border-radius: var(--radius-lg);">
                                <div class="modal-header border-0 pb-0">
                                    <h5 class="modal-title font-weight-bold">Edit Campaign Promo</h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                </div>
                                <form action="" method="POST" enctype="multipart/form-data">
                                    <div class="modal-body">
                                        <input type="hidden" name="id" value="<?= $p['id']; ?>">
                                        <div class="mb-3">
                                            <label class="form-label" style="font-size: 13px; font-weight: 500;">Nama Promo</label>
                                            <input type="text" name="nama_promo" class="form-control" value="<?= htmlspecialchars($p['nama_promo']); ?>" required>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label" style="font-size: 13px; font-weight: 500;">Kode Promo / Voucher</label>
                                            <input type="text" name="kode_promo" class="form-control text-uppercase font-monospace" value="<?= htmlspecialchars($p['kode_promo'] ?? ''); ?>" placeholder="Contoh: MUDIK15" required style="letter-spacing: 1px;">
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label" style="font-size: 13px; font-weight: 500;">Diskon (%)</label>
                                            <input type="number" name="diskon" class="form-control" value="<?= $p['diskon']; ?>" required>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label" style="font-size: 13px; font-weight: 500;">Tanggal Mulai</label>
                                            <input type="date" name="tanggal_mulai" class="form-control" value="<?= $p['tanggal_mulai']; ?>" required>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label" style="font-size: 13px; font-weight: 500;">Tanggal Selesai</label>
                                            <input type="date" name="tanggal_selesai" class="form-control" value="<?= $p['tanggal_selesai']; ?>" required>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label" style="font-size: 13px; font-weight: 500;">Foto Banner Promo</label>
                                            <input type="file" name="banner" class="form-control">
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label" style="font-size: 13px; font-weight: 500;">Deskripsi Promo</label>
                                            <textarea name="deskripsi" class="form-control" rows="3" required><?= htmlspecialchars($p['deskripsi']); ?></textarea>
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

<!-- MODAL TAMBAH PROMO -->
<div class="modal fade" id="modalTambah" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content" style="border-radius: var(--radius-lg);">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title font-weight-bold">Tambah Promo Baru</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="" method="POST" enctype="multipart/form-data">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label" style="font-size: 13px; font-weight: 500;">Nama Promo</label>
                        <input type="text" name="nama_promo" class="form-control" placeholder="Contoh: Diskon Mudik Lebaran" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" style="font-size: 13px; font-weight: 500;">Kode Promo / Voucher</label>
                        <input type="text" name="kode_promo" class="form-control text-uppercase font-monospace" placeholder="Contoh: MUDIK15" required style="letter-spacing: 1px;">
                    </div>
                    <div class="mb-3">
                        <label class="form-label" style="font-size: 13px; font-weight: 500;">Diskon (%)</label>
                        <input type="number" name="diskon" class="form-control" placeholder="Contoh: 15" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" style="font-size: 13px; font-weight: 500;">Tanggal Mulai</label>
                        <input type="date" name="tanggal_mulai" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" style="font-size: 13px; font-weight: 500;">Tanggal Selesai</label>
                        <input type="date" name="tanggal_selesai" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" style="font-size: 13px; font-weight: 500;">Banner Promo</label>
                        <input type="file" name="banner" class="form-control">
                    </div>
                    <div class="mb-3">
                        <label class="form-label" style="font-size: 13px; font-weight: 500;">Deskripsi Promo</label>
                        <textarea name="deskripsi" class="form-control" rows="3" placeholder="Tuliskan syarat dan ketentuan promo..." required></textarea>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" name="tambah" class="btn btn-primary">Simpan Promo</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php
require_once 'footer.php';
?>
