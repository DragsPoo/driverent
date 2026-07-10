<?php
// admin/user.php
// CRUD User (Hanya Admin)

require_once '../config/koneksi.php';

// Proteksi Tambahan: Hanya Admin (role_id = 1) yang boleh akses
if (!isset($_SESSION['role_id']) || $_SESSION['role_id'] != 1) {
    $_SESSION['error'] = 'Anda tidak memiliki hak akses ke modul manajemen User!';
    header("Location: dashboard.php");
    exit;
}

// 1. PROSES SIMPAN / TAMBAH USER
if (isset($_POST['tambah'])) {
    $nama = escape($_POST['nama']);
    $email = escape($_POST['email']);
    $password = $_POST['password'];
    $role_id = intval($_POST['role_id']);
    $status = escape($_POST['status']);

    // Validasi
    if (empty($nama) || empty($email) || empty($password) || empty($role_id)) {
        $_SESSION['error'] = 'Semua field wajib diisi!';
    } else {
        // Cek email
        $check_email = mysqli_query($koneksi, "SELECT id FROM users WHERE email = '$email'");
        if (mysqli_num_rows($check_email) > 0) {
            $_SESSION['error'] = 'Email ini sudah terdaftar!';
        } else {
            $hashed_pass = password_hash($password, PASSWORD_DEFAULT);
            
            mysqli_begin_transaction($koneksi);
            try {
                // A. Insert users table
                $sql = "INSERT INTO users (nama, email, password, role_id, status) VALUES ('$nama', '$email', '$hashed_pass', $role_id, '$status')";
                mysqli_query($koneksi, $sql);
                $new_user_id = mysqli_insert_id($koneksi);

                // B. Jika role adalah Customer (role_id = 3), insert juga ke tabel customers
                if ($role_id == 3) {
                    $query_cust = "INSERT INTO customers (user_id, nama, email, status) VALUES ($new_user_id, '$nama', '$email', '$status')";
                    mysqli_query($koneksi, $query_cust);
                }

                mysqli_commit($koneksi);
                log_activity($_SESSION['user_id'], 'Add User', "Menambahkan user baru: $nama ($email)");
                $_SESSION['swal_success'] = 'User baru berhasil disimpan!';
                header("Location: user.php");
                exit;
            } catch (Exception $e) {
                mysqli_rollback($koneksi);
                $_SESSION['error'] = 'Gagal menyimpan user baru.';
            }
        }
    }
}

// 2. PROSES EDIT USER
if (isset($_POST['edit'])) {
    $id = intval($_POST['id']);
    $nama = escape($_POST['nama']);
    $email = escape($_POST['email']);
    $password = $_POST['password'];
    $role_id = intval($_POST['role_id']);
    $status = escape($_POST['status']);

    if (empty($nama) || empty($email) || empty($role_id)) {
        $_SESSION['error'] = 'Semua field wajib diisi!';
    } else {
        // Cek email duplikat
        $check_email = mysqli_query($koneksi, "SELECT id FROM users WHERE email = '$email' AND id != $id");
        if (mysqli_num_rows($check_email) > 0) {
            $_SESSION['error'] = 'Email sudah terdaftar oleh pengguna lain!';
        } else {
            mysqli_begin_transaction($koneksi);
            try {
                // A. Update user
                if (!empty($password)) {
                    $hashed_pass = password_hash($password, PASSWORD_DEFAULT);
                    $sql = "UPDATE users SET nama = '$nama', email = '$email', password = '$hashed_pass', role_id = $role_id, status = '$status' WHERE id = $id";
                } else {
                    $sql = "UPDATE users SET nama = '$nama', email = '$email', role_id = $role_id, status = '$status' WHERE id = $id";
                }
                mysqli_query($koneksi, $sql);

                // B. Jika customer, sinkronkan tabel customers
                if ($role_id == 3) {
                    // Cek apakah ada record customer
                    $check_cust = mysqli_query($koneksi, "SELECT id FROM customers WHERE user_id = $id");
                    if (mysqli_num_rows($check_cust) > 0) {
                        mysqli_query($koneksi, "UPDATE customers SET nama = '$nama', email = '$email', status = '$status' WHERE user_id = $id");
                    } else {
                        mysqli_query($koneksi, "INSERT INTO customers (user_id, nama, email, status) VALUES ($id, '$nama', '$email', '$status')");
                    }
                }

                mysqli_commit($koneksi);
                log_activity($_SESSION['user_id'], 'Update User', "Memperbarui akun user ID $id: $nama ($email)");
                $_SESSION['swal_success'] = 'User berhasil diperbarui!';
                header("Location: user.php");
                exit;
            } catch (Exception $e) {
                mysqli_rollback($koneksi);
                $_SESSION['error'] = 'Gagal memperbarui data user.';
            }
        }
    }
}

// 3. PROSES HAPUS USER
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);

    // Cegah admin menghapus dirinya sendiri
    if ($id == $_SESSION['user_id']) {
        $_SESSION['error'] = 'Anda tidak dapat menghapus akun Anda sendiri!';
    } else {
        mysqli_begin_transaction($koneksi);
        try {
            $user_info = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT nama, email FROM users WHERE id = $id"));
            
            // Hapus di tabel customer jika ada
            mysqli_query($koneksi, "DELETE FROM customers WHERE user_id = $id");
            
            // Delete user
            $sql = "DELETE FROM users WHERE id = $id";
            mysqli_query($koneksi, $sql);

            mysqli_commit($koneksi);
            log_activity($_SESSION['user_id'], 'Delete User', "Menghapus akun user: " . $user_info['nama'] . " (" . $user_info['email'] . ")");
            $_SESSION['swal_success'] = 'User berhasil dihapus!';
            header("Location: user.php");
            exit;
        } catch (Exception $e) {
            mysqli_rollback($koneksi);
            $_SESSION['error'] = 'Gagal menghapus user.';
        }
    }
}

// 4. AMBIL SEMUA USER
$users = query("SELECT u.*, r.nama_role FROM users u JOIN roles r ON u.role_id = r.id ORDER BY u.id DESC");
$roles = query("SELECT * FROM roles");

// Sekarang kita sertakan header.php untuk merender HTML & Navigasi
require_once 'header.php';
?>

<div class="row mb-4 no-print">
    <div class="col-12 text-end">
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalTambah"><i class="fa-solid fa-plus me-2"></i> Tambah User</button>
    </div>
</div>

<div class="card border-0 shadow-sm p-4">
    <div class="table-responsive">
        <table class="table datatable">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Nama</th>
                    <th>Email</th>
                    <th>Role</th>
                    <th>Status</th>
                    <th class="no-print" style="width: 150px;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($users as $index => $u): ?>
                    <tr>
                        <td><?= $index + 1; ?></td>
                        <td>
                            <div class="d-flex align-items-center">
                                <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center me-3 font-weight-bold" style="width: 35px; height: 35px; font-size: 13px;">
                                    <?= strtoupper(substr($u['nama'], 0, 1)); ?>
                                </div>
                                <strong><?= htmlspecialchars($u['nama']); ?></strong>
                            </div>
                        </td>
                        <td><?= htmlspecialchars($u['email']); ?></td>
                        <td>
                            <span class="badge bg-secondary"><?= $u['nama_role']; ?></span>
                        </td>
                        <td>
                            <span class="badge-status badge-<?= $u['status'] == 'Aktif' ? 'tersedia' : 'nonaktif'; ?>"><?= $u['status']; ?></span>
                        </td>
                        <td class="no-print">
                            <button class="btn btn-sm btn-warning text-white btn-edit" data-bs-toggle="modal" data-bs-target="#modalEdit<?= $u['id']; ?>"><i class="fa-solid fa-pen-to-square"></i></button>
                            <a href="user.php?delete=<?= $u['id']; ?>" class="btn btn-sm btn-danger btn-delete" data-type="user"><i class="fa-solid fa-trash"></i></a>
                        </td>
                    </tr>

                    <!-- MODAL EDIT USER -->
                    <div class="modal fade" id="modalEdit<?= $u['id']; ?>" tabindex="-1" aria-hidden="true">
                        <div class="modal-dialog">
                            <div class="modal-content" style="border-radius: var(--radius-lg);">
                                <div class="modal-header border-0 pb-0">
                                    <h5 class="modal-title font-weight-bold">Edit Akun User</h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                </div>
                                <form action="" method="POST">
                                    <div class="modal-body">
                                        <input type="hidden" name="id" value="<?= $u['id']; ?>">
                                        <div class="mb-3">
                                            <label class="form-label" style="font-size: 13px; font-weight: 500;">Nama Lengkap</label>
                                            <input type="text" name="nama" class="form-control" value="<?= htmlspecialchars($u['nama']); ?>" required>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label" style="font-size: 13px; font-weight: 500;">Email</label>
                                            <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($u['email']); ?>" required>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label" style="font-size: 13px; font-weight: 500;">Password Baru (Kosongkan jika tidak diubah)</label>
                                            <input type="password" name="password" class="form-control" placeholder="Password Baru">
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label" style="font-size: 13px; font-weight: 500;">Role Akses</label>
                                            <select name="role_id" class="form-select" required>
                                                <?php foreach($roles as $r): ?>
                                                    <option value="<?= $r['id']; ?>" <?= ($u['role_id'] == $r['id']) ? 'selected' : ''; ?>><?= $r['nama_role']; ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label" style="font-size: 13px; font-weight: 500;">Status</label>
                                            <select name="status" class="form-select" required>
                                                <option value="Aktif" <?= ($u['status'] == 'Aktif') ? 'selected' : ''; ?>>Aktif</option>
                                                <option value="Nonaktif" <?= ($u['status'] == 'Nonaktif') ? 'selected' : ''; ?>>Nonaktif</option>
                                            </select>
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

<!-- MODAL TAMBAH USER -->
<div class="modal fade" id="modalTambah" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content" style="border-radius: var(--radius-lg);">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title font-weight-bold">Tambah Akun User Baru</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="" method="POST">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label" style="font-size: 13px; font-weight: 500;">Nama Lengkap</label>
                        <input type="text" name="nama" class="form-control" placeholder="Nama lengkap user" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" style="font-size: 13px; font-weight: 500;">Email</label>
                        <input type="email" name="email" class="form-control" placeholder="nama@email.com" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" style="font-size: 13px; font-weight: 500;">Password</label>
                        <input type="password" name="password" class="form-control" placeholder="Password minimal 6 karakter" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" style="font-size: 13px; font-weight: 500;">Role Akses</label>
                        <select name="role_id" class="form-select" required>
                            <option value="">Pilih Role</option>
                            <?php foreach($roles as $r): ?>
                                <option value="<?= $r['id']; ?>"><?= $r['nama_role']; ?></option>
                            <?php endforeach; ?>
                        </select>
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
                    <button type="submit" name="tambah" class="btn btn-primary">Simpan User</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php
require_once 'footer.php';
?>
