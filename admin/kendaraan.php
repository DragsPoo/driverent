<?php
// admin/kendaraan.php
// CRUD Kendaraan (Hanya Admin)

require_once '../config/koneksi.php';

// Proteksi Tambahan: Hanya Admin (role_id = 1) yang boleh akses
if (!isset($_SESSION['role_id']) || $_SESSION['role_id'] != 1) {
    $_SESSION['error'] = 'Anda tidak memiliki hak akses ke modul master Kendaraan!';
    header("Location: dashboard.php");
    exit;
}

// 1. PROSES TAMBAH KENDARAAN
if (isset($_POST['tambah'])) {
    $nama_kendaraan = escape($_POST['nama_kendaraan']);
    $merk = escape($_POST['merk']);
    $kategori_id = intval($_POST['kategori_id']);
    $tahun = intval($_POST['tahun']);
    $plat_nomor = escape($_POST['plat_nomor']);
    $transmisi = escape($_POST['transmisi']);
    $bahan_bakar = escape($_POST['bahan_bakar']);
    $kapasitas = intval($_POST['kapasitas']);
    $harga = floatval($_POST['harga']);
    $status = escape($_POST['status']);
    $deskripsi = escape($_POST['deskripsi']);

    // Handle Upload Foto
    $foto_name = 'default.png';
    if (isset($_FILES['foto']) && $_FILES['foto']['name'] !== '') {
        if ($_FILES['foto']['error'] === 0) {
            $img_name = $_FILES['foto']['name'];
            $img_size = $_FILES['foto']['size'];
            $tmp_name = $_FILES['foto']['tmp_name'];
            
            $img_explode = explode('.', $img_name);
            $img_ext = strtolower(end($img_explode));
            $allowed_ext = ['png', 'jpg', 'jpeg'];
 
            if (in_array($img_ext, $allowed_ext)) {
                if ($img_size <= 10485760) { // Max 10MB
                    $foto_name = time() . '_' . rand(100, 999) . '.' . $img_ext;
                    if (!file_exists('../assets/img')) {
                        mkdir('../assets/img', 0777, true);
                    }
                    move_uploaded_file($tmp_name, "../assets/img/" . $foto_name);
                } else {
                    $_SESSION['error'] = 'Ukuran file gambar maksimal 10MB!';
                }
            } else {
                $_SESSION['error'] = 'Format gambar harus PNG, JPG, atau JPEG!';
            }
        } else {
            $upload_err = $_FILES['foto']['error'];
            if ($upload_err === 1 || $upload_err === 2) {
                $_SESSION['error'] = 'Ukuran file gambar terlalu besar (Melebihi batas server PHP)!';
            } else if ($upload_err !== 4) {
                $_SESSION['error'] = 'Gagal mengunggah gambar. Kode error: ' . $upload_err;
            }
        }
    }

    if (empty($nama_kendaraan) || empty($merk) || empty($kategori_id) || empty($plat_nomor) || empty($harga)) {
        $_SESSION['error'] = 'Nama kendaraan, Merk, Kategori, Plat nomor, dan Tarif wajib diisi!';
    } else {
        // Cek plat nomor unik
        $check_plat = mysqli_query($koneksi, "SELECT id FROM kendaraan WHERE plat_nomor = '$plat_nomor'");
        if (mysqli_num_rows($check_plat) > 0) {
            $_SESSION['error'] = 'Plat nomor ini sudah terdaftar!';
        } else {
            $sql = "INSERT INTO kendaraan (nama_kendaraan, merk, kategori_id, tahun, plat_nomor, transmisi, bahan_bakar, kapasitas, harga, status, deskripsi, foto) 
                    VALUES ('$nama_kendaraan', '$merk', $kategori_id, $tahun, '$plat_nomor', '$transmisi', '$bahan_bakar', $kapasitas, $harga, '$status', '$deskripsi', '$foto_name')";
            
            if (mysqli_query($koneksi, $sql)) {
                log_activity($_SESSION['user_id'], 'Add Vehicle', "Menambahkan kendaraan: $nama_kendaraan ($plat_nomor)");
                $_SESSION['swal_success'] = 'Unit kendaraan baru berhasil disimpan!';
                header("Location: kendaraan.php");
                exit;
            } else {
                $_SESSION['error'] = 'Gagal menyimpan data kendaraan.';
            }
        }
    }
}

// 2. PROSES EDIT KENDARAAN
if (isset($_POST['edit'])) {
    $id = intval($_POST['id']);
    $nama_kendaraan = escape($_POST['nama_kendaraan']);
    $merk = escape($_POST['merk']);
    $kategori_id = intval($_POST['kategori_id']);
    $tahun = intval($_POST['tahun']);
    $plat_nomor = escape($_POST['plat_nomor']);
    $transmisi = escape($_POST['transmisi']);
    $bahan_bakar = escape($_POST['bahan_bakar']);
    $kapasitas = intval($_POST['kapasitas']);
    $harga = floatval($_POST['harga']);
    $status = escape($_POST['status']);
    $deskripsi = escape($_POST['deskripsi']);

    // Cek plat nomor duplikat
    $check_plat = mysqli_query($koneksi, "SELECT id FROM kendaraan WHERE plat_nomor = '$plat_nomor' AND id != $id");
    if (mysqli_num_rows($check_plat) > 0) {
        $_SESSION['error'] = 'Plat nomor sudah terdaftar di unit lain!';
    } else {
        // Ambil data lama
        $old_data = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT foto FROM kendaraan WHERE id = $id"));
        $foto_name = $old_data['foto'];

        // Handle upload foto baru
        if (isset($_FILES['foto']) && $_FILES['foto']['name'] !== '') {
            if ($_FILES['foto']['error'] === 0) {
                $img_name = $_FILES['foto']['name'];
                $img_size = $_FILES['foto']['size'];
                $tmp_name = $_FILES['foto']['tmp_name'];
                
                $img_explode = explode('.', $img_name);
                $img_ext = strtolower(end($img_explode));
                $allowed_ext = ['png', 'jpg', 'jpeg'];
 
                if (in_array($img_ext, $allowed_ext)) {
                    if ($img_size <= 10485760) { // Max 10MB
                        $new_foto_name = time() . '_' . rand(100, 999) . '.' . $img_ext;
                        if (!file_exists('../assets/img')) {
                            mkdir('../assets/img', 0777, true);
                        }
                        if (move_uploaded_file($tmp_name, "../assets/img/" . $new_foto_name)) {
                            // Hapus foto lama
                            if ($foto_name != 'default.png' && file_exists("../assets/img/" . $foto_name)) {
                                unlink("../assets/img/" . $foto_name);
                            }
                            $foto_name = $new_foto_name;
                        }
                    } else {
                        $_SESSION['error'] = 'Ukuran file gambar maksimal 10MB!';
                    }
                } else {
                    $_SESSION['error'] = 'Format gambar harus PNG, JPG, atau JPEG!';
                }
            } else {
                $upload_err = $_FILES['foto']['error'];
                if ($upload_err === 1 || $upload_err === 2) {
                    $_SESSION['error'] = 'Ukuran file gambar terlalu besar (Melebihi batas server PHP)!';
                } else if ($upload_err !== 4) {
                    $_SESSION['error'] = 'Gagal mengunggah gambar. Kode error: ' . $upload_err;
                }
            }
        }

        $sql = "UPDATE kendaraan SET 
                    nama_kendaraan = '$nama_kendaraan', 
                    merk = '$merk', 
                    kategori_id = $kategori_id, 
                    tahun = $tahun, 
                    plat_nomor = '$plat_nomor', 
                    transmisi = '$transmisi', 
                    bahan_bakar = '$bahan_bakar', 
                    kapasitas = $kapasitas, 
                    harga = $harga, 
                    status = '$status', 
                    deskripsi = '$deskripsi', 
                    foto = '$foto_name' 
                WHERE id = $id";

        if (mysqli_query($koneksi, $sql)) {
            log_activity($_SESSION['user_id'], 'Update Vehicle', "Mengubah data kendaraan ID $id: $nama_kendaraan ($plat_nomor)");
            $_SESSION['swal_success'] = 'Data kendaraan berhasil diperbarui!';
            header("Location: kendaraan.php");
            exit;
        } else {
            $_SESSION['error'] = 'Gagal menyimpan perubahan kendaraan.';
        }
    }
}

// 3. PROSES HAPUS KENDARAAN
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);

    // Cek apakah kendaraan sedang dipinjam
    $check_rental = mysqli_query($koneksi, "SELECT id FROM rental WHERE kendaraan_id = $id AND status IN ('Booking', 'Diproses', 'Berjalan')");
    if (mysqli_num_rows($check_rental) > 0) {
        $_SESSION['error'] = 'Kendaraan tidak dapat dihapus karena sedang dalam proses transaksi rental!';
    } else {
        // Ambil info foto
        $car = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT nama_kendaraan, plat_nomor, foto FROM kendaraan WHERE id = $id"));
        
        // Hapus foto
        if ($car['foto'] != 'default.png' && file_exists("../assets/img/" . $car['foto'])) {
            unlink("../assets/img/" . $car['foto']);
        }

        $sql = "DELETE FROM kendaraan WHERE id = $id";
        if (mysqli_query($koneksi, $sql)) {
            log_activity($_SESSION['user_id'], 'Delete Vehicle', "Menghapus kendaraan: " . $car['nama_kendaraan'] . " (" . $car['plat_nomor'] . ")");
            $_SESSION['swal_success'] = 'Unit kendaraan berhasil dihapus!';
            header("Location: kendaraan.php");
            exit;
        } else {
            $_SESSION['error'] = 'Gagal menghapus kendaraan.';
        }
    }
}

// 4. AMBIL DATA KENDARAAN & KATEGORI
$kendaraan = query("SELECT k.*, cat.nama_kategori FROM kendaraan k JOIN kategori cat ON k.kategori_id = cat.id ORDER BY k.id DESC");
$categories = query("SELECT * FROM kategori");
// Sekarang kita sertakan header.php untuk merender HTML & Navigasi
require_once 'header.php';
?>

<div class="row mb-4 no-print">
    <div class="col-12 text-end">
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalTambah"><i class="fa-solid fa-plus me-2"></i> Tambah Unit Mobil</button>
    </div>
</div>

<div class="card border-0 shadow-sm p-4">
    <div class="table-responsive">
        <table class="table datatable">
            <thead>
                <tr>
                    <th>Foto</th>
                    <th>Nama Kendaraan</th>
                    <th>Merk</th>
                    <th>Kategori</th>
                    <th>Tahun</th>
                    <th>Plat Nomor</th>
                    <th>Transmisi</th>
                    <th>Tarif / Hari</th>
                    <th>Status</th>
                    <th class="no-print" style="width: 130px;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($kendaraan as $k): ?>
                    <tr>
                        <td>
                            <img src="../assets/img/<?= htmlspecialchars($k['foto']); ?>" class="img-thumbnail" style="width: 80px; height: 50px; object-fit: contain;" alt="mobil">
                        </td>
                        <td><strong><?= htmlspecialchars($k['nama_kendaraan']); ?></strong></td>
                        <td><?= htmlspecialchars($k['merk']); ?></td>
                        <td><span class="badge bg-light text-dark border"><?= $k['nama_kategori']; ?></span></td>
                        <td><?= $k['tahun']; ?></td>
                        <td><span class="font-monospace text-uppercase"><?= $k['plat_nomor']; ?></span></td>
                        <td><?= $k['transmisi']; ?></td>
                        <td><strong class="text-primary"><?= rupiah($k['harga']); ?></strong></td>
                        <td>
                            <span class="badge-status badge-<?= strtolower($k['status']); ?>"><?= $k['status']; ?></span>
                        </td>
                        <td class="no-print">
                            <button class="btn btn-sm btn-warning text-white btn-edit" data-bs-toggle="modal" data-bs-target="#modalEdit<?= $k['id']; ?>"><i class="fa-solid fa-pen-to-square"></i></button>
                            <a href="kendaraan.php?delete=<?= $k['id']; ?>" class="btn btn-sm btn-danger btn-delete" data-type="kendaraan"><i class="fa-solid fa-trash"></i></a>
                        </td>
                    </tr>

                    <!-- MODAL EDIT KENDARAAN -->
                    <div class="modal fade" id="modalEdit<?= $k['id']; ?>" tabindex="-1" aria-hidden="true">
                        <div class="modal-dialog modal-lg">
                            <div class="modal-content" style="border-radius: var(--radius-lg);">
                                <div class="modal-header border-0 pb-0">
                                    <h5 class="modal-title font-weight-bold">Edit Unit Kendaraan</h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                </div>
                                <form action="" method="POST" enctype="multipart/form-data">
                                    <div class="modal-body">
                                        <input type="hidden" name="id" value="<?= $k['id']; ?>">
                                        <div class="row g-3">
                                            <div class="col-md-6 mb-3">
                                                <label class="form-label" style="font-size: 13px; font-weight: 500;">Nama Kendaraan</label>
                                                <input type="text" name="nama_kendaraan" class="form-control" value="<?= htmlspecialchars($k['nama_kendaraan']); ?>" required>
                                            </div>
                                            <div class="col-md-6 mb-3">
                                                <label class="form-label" style="font-size: 13px; font-weight: 500;">Merk</label>
                                                <input type="text" name="merk" class="form-control" value="<?= htmlspecialchars($k['merk']); ?>" required>
                                            </div>
                                        </div>
                                        <div class="row g-3">
                                            <div class="col-md-6 mb-3">
                                                <label class="form-label" style="font-size: 13px; font-weight: 500;">Kategori</label>
                                                <select name="kategori_id" class="form-select" required>
                                                    <?php foreach($categories as $c): ?>
                                                        <option value="<?= $c['id']; ?>" <?= ($k['kategori_id'] == $c['id']) ? 'selected' : ''; ?>><?= $c['nama_kategori']; ?></option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </div>
                                            <div class="col-md-6 mb-3">
                                                <label class="form-label" style="font-size: 13px; font-weight: 500;">Tahun Pembuatan</label>
                                                <input type="number" name="tahun" class="form-control" value="<?= $k['tahun']; ?>" required>
                                            </div>
                                        </div>
                                        <div class="row g-3">
                                            <div class="col-md-6 mb-3">
                                                <label class="form-label" style="font-size: 13px; font-weight: 500;">Plat Nomor</label>
                                                <input type="text" name="plat_nomor" class="form-control text-uppercase" value="<?= htmlspecialchars($k['plat_nomor']); ?>" required>
                                            </div>
                                            <div class="col-md-6 mb-3">
                                                <label class="form-label" style="font-size: 13px; font-weight: 500;">Transmisi</label>
                                                <select name="transmisi" class="form-select" required>
                                                    <option value="Manual" <?= ($k['transmisi'] == 'Manual') ? 'selected' : ''; ?>>Manual</option>
                                                    <option value="Automatic" <?= ($k['transmisi'] == 'Automatic') ? 'selected' : ''; ?>>Automatic</option>
                                                </select>
                                            </div>
                                        </div>
                                        <div class="row g-3">
                                            <div class="col-md-6 mb-3">
                                                <label class="form-label" style="font-size: 13px; font-weight: 500;">Bahan Bakar</label>
                                                <input type="text" name="bahan_bakar" class="form-control" value="<?= htmlspecialchars($k['bahan_bakar']); ?>" required>
                                            </div>
                                            <div class="col-md-6 mb-3">
                                                <label class="form-label" style="font-size: 13px; font-weight: 500;">Kapasitas (Penumpang)</label>
                                                <input type="number" name="kapasitas" class="form-control" value="<?= $k['kapasitas']; ?>" required>
                                            </div>
                                        </div>
                                        <div class="row g-3">
                                            <div class="col-md-6 mb-3">
                                                <label class="form-label" style="font-size: 13px; font-weight: 500;">Tarif Sewa / Hari (Rupiah)</label>
                                                <input type="number" name="harga" class="form-control" value="<?= intval($k['harga']); ?>" required>
                                            </div>
                                            <div class="col-md-6 mb-3">
                                                <label class="form-label" style="font-size: 13px; font-weight: 500;">Status</label>
                                                <select name="status" class="form-select" required>
                                                    <option value="Tersedia" <?= ($k['status'] == 'Tersedia') ? 'selected' : ''; ?>>Tersedia</option>
                                                    <option value="Disewa" <?= ($k['status'] == 'Disewa') ? 'selected' : ''; ?>>Disewa</option>
                                                    <option value="Maintenance" <?= ($k['status'] == 'Maintenance') ? 'selected' : ''; ?>>Maintenance</option>
                                                    <option value="Nonaktif" <?= ($k['status'] == 'Nonaktif') ? 'selected' : ''; ?>>Nonaktif</option>
                                                </select>
                                            </div>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label" style="font-size: 13px; font-weight: 500;">Foto Kendaraan (Biarkan kosong jika tidak diubah)</label>
                                            <input type="file" name="foto" class="form-control">
                                            <small class="text-muted">Format: PNG, JPG, JPEG (Maks. 2MB)</small>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label" style="font-size: 13px; font-weight: 500;">Deskripsi</label>
                                            <textarea name="deskripsi" class="form-control" rows="3"><?= htmlspecialchars($k['deskripsi']); ?></textarea>
                                        </div>
                                    </div>
                                    <div class="modal-footer border-0 pt-0">
                                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                                        <button type="submit" name="edit" class="btn btn-primary">Simpan Perubahan</button>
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

<!-- MODAL TAMBAH KENDARAAN -->
<div class="modal fade" id="modalTambah" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content" style="border-radius: var(--radius-lg);">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title font-weight-bold">Tambah Unit Kendaraan Baru</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="" method="POST" enctype="multipart/form-data">
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-6 mb-3">
                            <label class="form-label" style="font-size: 13px; font-weight: 500;">Nama Kendaraan</label>
                            <input type="text" name="nama_kendaraan" class="form-control" placeholder="Contoh: Avanza Veloz" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label" style="font-size: 13px; font-weight: 500;">Merk</label>
                            <input type="text" name="merk" class="form-control" placeholder="Contoh: Toyota" required>
                        </div>
                    </div>
                    <div class="row g-3">
                        <div class="col-md-6 mb-3">
                            <label class="form-label" style="font-size: 13px; font-weight: 500;">Kategori</label>
                            <select name="kategori_id" class="form-select" required>
                                <option value="">Pilih Kategori</option>
                                <?php foreach($categories as $c): ?>
                                    <option value="<?= $c['id']; ?>"><?= $c['nama_kategori']; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label" style="font-size: 13px; font-weight: 500;">Tahun Pembuatan</label>
                            <input type="number" name="tahun" class="form-control" placeholder="Contoh: 2022" required>
                        </div>
                    </div>
                    <div class="row g-3">
                        <div class="col-md-6 mb-3">
                            <label class="form-label" style="font-size: 13px; font-weight: 500;">Plat Nomor</label>
                            <input type="text" name="plat_nomor" class="form-control text-uppercase" placeholder="Contoh: BM 1234 XX" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label" style="font-size: 13px; font-weight: 500;">Transmisi</label>
                            <select name="transmisi" class="form-select" required>
                                <option value="Manual">Manual</option>
                                <option value="Automatic">Automatic</option>
                            </select>
                        </div>
                    </div>
                    <div class="row g-3">
                        <div class="col-md-6 mb-3">
                            <label class="form-label" style="font-size: 13px; font-weight: 500;">Bahan Bakar</label>
                            <input type="text" name="bahan_bakar" class="form-control" placeholder="Contoh: Bensin" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label" style="font-size: 13px; font-weight: 500;">Kapasitas (Penumpang)</label>
                            <input type="number" name="kapasitas" class="form-control" placeholder="Contoh: 7" required>
                        </div>
                    </div>
                    <div class="row g-3">
                        <div class="col-md-6 mb-3">
                            <label class="form-label" style="font-size: 13px; font-weight: 500;">Tarif Sewa / Hari (Rupiah)</label>
                            <input type="number" name="harga" class="form-control" placeholder="Contoh: 350000" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label" style="font-size: 13px; font-weight: 500;">Status</label>
                            <select name="status" class="form-select" required>
                                <option value="Tersedia">Tersedia</option>
                                <option value="Disewa">Disewa</option>
                                <option value="Maintenance">Maintenance</option>
                                <option value="Nonaktif">Nonaktif</option>
                            </select>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" style="font-size: 13px; font-weight: 500;">Foto Kendaraan</label>
                        <input type="file" name="foto" class="form-control">
                        <small class="text-muted">Format: PNG, JPG, JPEG (Maks. 2MB)</small>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" style="font-size: 13px; font-weight: 500;">Deskripsi</label>
                        <textarea name="deskripsi" class="form-control" rows="3" placeholder="Tuliskan spesifikasi tambahan / deskripsi mobil..."></textarea>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" name="tambah" class="btn btn-primary">Simpan Kendaraan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php
require_once 'footer.php';
?>
