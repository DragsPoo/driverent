<?php
// admin/customer.php
// CRUD Customer (Hanya Admin)

require_once '../config/koneksi.php';

// Proteksi Tambahan: Hanya Admin (role_id = 1) yang boleh akses
if (!isset($_SESSION['role_id']) || $_SESSION['role_id'] != 1) {
    $_SESSION['error'] = 'Anda tidak memiliki hak akses ke modul manajemen Customer!';
    header("Location: dashboard.php");
    exit;
}

// 1. PROSES TAMBAH CUSTOMER
if (isset($_POST['tambah'])) {
    $nama = escape($_POST['nama']);
    $email = escape($_POST['email']);
    $hp = escape($_POST['hp']);
    $alamat = escape($_POST['alamat']);
    $status = escape($_POST['status']);

    if (empty($nama) || empty($email) || empty($hp) || empty($alamat)) {
        $_SESSION['error'] = 'Semua field wajib diisi!';
    } else {
        // Cek email
        $check_email = mysqli_query($koneksi, "SELECT id FROM users WHERE email = '$email'");
        if (mysqli_num_rows($check_email) > 0) {
            $_SESSION['error'] = 'Email ini sudah terdaftar!';
        } else {
            mysqli_begin_transaction($koneksi);
            try {
                // 1. Buat User Account untuk customer (password default: customer123)
                $default_pass = password_hash('customer123', PASSWORD_DEFAULT);
                $query_user = "INSERT INTO users (nama, email, password, role_id, status) VALUES ('$nama', '$email', '$default_pass', 3, '$status')";
                mysqli_query($koneksi, $query_user);
                $user_id = mysqli_insert_id($koneksi);

                // 2. Simpan Customer
                $query_cust = "INSERT INTO customers (user_id, nama, email, hp, alamat, status) VALUES ($user_id, '$nama', '$email', '$hp', '$alamat', '$status')";
                mysqli_query($koneksi, $query_cust);

                mysqli_commit($koneksi);
                log_activity($_SESSION['user_id'], 'Add Customer', "Menambahkan customer baru: $nama ($email)");
                $_SESSION['swal_success'] = 'Customer baru berhasil disimpan! Akun login otomatis dibuat (password default: customer123).';
                header("Location: customer.php");
                exit;
            } catch (Exception $e) {
                mysqli_rollback($koneksi);
                $_SESSION['error'] = 'Terjadi kesalahan, gagal menyimpan data.';
            }
        }
    }
}

// 2. PROSES EDIT CUSTOMER
if (isset($_POST['edit'])) {
    $id = intval($_POST['id']);
    $nama = escape($_POST['nama']);
    $email = escape($_POST['email']);
    $hp = escape($_POST['hp']);
    $alamat = escape($_POST['alamat']);
    $status = escape($_POST['status']);

    if (empty($nama) || empty($email) || empty($hp) || empty($alamat)) {
        $_SESSION['error'] = 'Semua field wajib diisi!';
    } else {
        // Cek email duplikat
        $check_email = mysqli_query($koneksi, "SELECT id FROM users WHERE email = '$email' AND id != (SELECT user_id FROM customers WHERE id = $id)");
        if (mysqli_num_rows($check_email) > 0) {
            $_SESSION['error'] = 'Email sudah digunakan oleh akun lain!';
        } else {
            mysqli_begin_transaction($koneksi);
            try {
                // Ambil user_id dari customer
                $cust_info = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT user_id FROM customers WHERE id = $id"));
                $user_id = $cust_info['user_id'];

                // 1. Update customers
                mysqli_query($koneksi, "UPDATE customers SET nama = '$nama', email = '$email', hp = '$hp', alamat = '$alamat', status = '$status' WHERE id = $id");

                // 2. Update users
                if ($user_id) {
                    mysqli_query($koneksi, "UPDATE users SET nama = '$nama', email = '$email', status = '$status' WHERE id = $user_id");
                }

                mysqli_commit($koneksi);
                log_activity($_SESSION['user_id'], 'Update Customer', "Memperbarui customer: $nama ($email)");
                $_SESSION['swal_success'] = 'Data customer berhasil diperbarui!';
                header("Location: customer.php");
                exit;
            } catch (Exception $e) {
                mysqli_rollback($koneksi);
                $_SESSION['error'] = 'Gagal menyimpan pembaruan customer.';
            }
        }
    }
}

// 3. PROSES HAPUS CUSTOMER
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);

    mysqli_begin_transaction($koneksi);
    try {
        $cust_info = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT nama, email, user_id FROM customers WHERE id = $id"));
        
        // Hapus customer
        mysqli_query($koneksi, "DELETE FROM customers WHERE id = $id");

        // Hapus user terkait
        if ($cust_info['user_id']) {
            mysqli_query($koneksi, "DELETE FROM users WHERE id = " . $cust_info['user_id']);
        }

        mysqli_commit($koneksi);
        log_activity($_SESSION['user_id'], 'Delete Customer', "Menghapus customer: " . $cust_info['nama'] . " (" . $cust_info['email'] . ")");
        $_SESSION['swal_success'] = 'Customer berhasil dihapus!';
        header("Location: customer.php");
        exit;
    } catch (Exception $e) {
        mysqli_rollback($koneksi);
        $_SESSION['error'] = 'Gagal menghapus customer karena data terhubung dengan transaksi lain.';
    }
}

// 4. AMBIL SEMUA CUSTOMER
$customers = query("SELECT * FROM customers ORDER BY id DESC");

require_once 'header.php';
?>

<div class="row mb-4 no-print">
    <div class="col-12 text-end">
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalTambah"><i class="fa-solid fa-plus me-2"></i> Tambah Customer</button>
    </div>
</div>

<div class="card border-0 shadow-sm p-4">
    <div class="table-responsive">
        <table class="table datatable">
            <thead>
                <tr>
                    <th>No</th>
                    <th>Nama</th>
                    <th>Email</th>
                    <th>No. HP</th>
                    <th>Alamat</th>
                    <th>Status</th>
                    <th class="no-print" style="width: 150px;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($customers as $index => $c): ?>
                    <tr>
                        <td><?= $index + 1; ?></td>
                        <td>
                            <div class="d-flex align-items-center">
                                <div class="bg-success text-white rounded-circle d-flex align-items-center justify-content-center me-3 font-weight-bold" style="width: 35px; height: 35px; font-size: 13px; background-color: var(--success) !important;">
                                    <?= strtoupper(substr($c['nama'], 0, 1)); ?>
                                </div>
                                <strong><?= htmlspecialchars($c['nama']); ?></strong>
                            </div>
                        </td>
                        <td><?= htmlspecialchars($c['email']); ?></td>
                        <td><?= htmlspecialchars($c['hp']); ?></td>
                        <td><?= htmlspecialchars($c['alamat']); ?></td>
                        <td>
                            <span class="badge-status badge-<?= $c['status'] == 'Aktif' ? 'tersedia' : 'nonaktif'; ?>"><?= $c['status']; ?></span>
                        </td>
                        <td class="no-print">
                            <button class="btn btn-sm btn-warning text-white btn-edit" data-bs-toggle="modal" data-bs-target="#modalEdit<?= $c['id']; ?>"><i class="fa-solid fa-pen-to-square"></i></button>
                            <a href="customer.php?delete=<?= $c['id']; ?>" class="btn btn-sm btn-danger btn-delete" data-type="customer"><i class="fa-solid fa-trash"></i></a>
                        </td>
                    </tr>

                    <!-- MODAL EDIT CUSTOMER -->
                    <div class="modal fade" id="modalEdit<?= $c['id']; ?>" tabindex="-1" aria-hidden="true">
                        <div class="modal-dialog">
                            <div class="modal-content" style="border-radius: var(--radius-lg);">
                                <div class="modal-header border-0 pb-0">
                                    <h5 class="modal-title font-weight-bold">Edit Data Customer</h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                </div>
                                <form action="" method="POST">
                                    <div class="modal-body">
                                        <input type="hidden" name="id" value="<?= $c['id']; ?>">
                                        <div class="mb-3">
                                            <label class="form-label" style="font-size: 13px; font-weight: 500;">Nama Lengkap</label>
                                            <input type="text" name="nama" class="form-control" value="<?= htmlspecialchars($c['nama']); ?>" required>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label" style="font-size: 13px; font-weight: 500;">Email</label>
                                            <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($c['email']); ?>" required>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label" style="font-size: 13px; font-weight: 500;">Nomor HP</label>
                                            <input type="text" name="hp" class="form-control" value="<?= htmlspecialchars($c['hp']); ?>" required>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label" style="font-size: 13px; font-weight: 500;">Alamat Lengkap</label>
                                            <textarea name="alamat" class="form-control" rows="3" required><?= htmlspecialchars($c['alamat']); ?></textarea>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label" style="font-size: 13px; font-weight: 500;">Status</label>
                                            <select name="status" class="form-select" required>
                                                <option value="Aktif" <?= ($c['status'] == 'Aktif') ? 'selected' : ''; ?>>Aktif</option>
                                                <option value="Nonaktif" <?= ($c['status'] == 'Nonaktif') ? 'selected' : ''; ?>>Nonaktif</option>
                                            </select>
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

<!-- MODAL TAMBAH CUSTOMER -->
<div class="modal fade" id="modalTambah" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content" style="border-radius: var(--radius-lg);">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title font-weight-bold">Tambah Customer Baru</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="" method="POST">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label" style="font-size: 13px; font-weight: 500;">Nama Lengkap</label>
                        <input type="text" name="nama" class="form-control" placeholder="Nama lengkap customer" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" style="font-size: 13px; font-weight: 500;">Email</label>
                        <input type="email" name="email" class="form-control" placeholder="nama@email.com" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" style="font-size: 13px; font-weight: 500;">Nomor HP</label>
                        <input type="text" name="hp" class="form-control" placeholder="Contoh: 0812XXXXXXXX" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" style="font-size: 13px; font-weight: 500;">Alamat Lengkap</label>
                        <textarea name="alamat" class="form-control" rows="3" placeholder="Alamat lengkap rumah" required></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" style="font-size: 13px; font-weight: 500;">Status</label>
                        <select name="status" class="form-select" required>
                            <option value="Aktif">Aktif</option>
                            <option value="Nonaktif">Nonaktif</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" name="tambah" class="btn btn-primary">Simpan Customer</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php
require_once 'footer.php';
?>
